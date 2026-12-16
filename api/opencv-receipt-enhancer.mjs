/**
 * MAGAIEES ERP - OpenCV 4.x Receipt Computer-Vision Preprocessor (100% Free / Apache-2.0)
 * محرك OpenCV لمعالجة وتحسين صور الإشعارات البنكية قبل قراءتها بواسطة Gemini 4 Hydrogen و Tesseract
 *
 * Capabilities:
 *  1. Optical blur / sharpness scoring via Laplacian variance
 *  2. Automatic tilt / skew detection & deskewing via Canny + Probabilistic Hough Transform + WarpAffine
 *  3. Color-preserving CLAHE (Contrast Limited Adaptive Histogram Equalization) in CIE-Lab luminance channel
 *  4. Adaptive unsharp masking for crisp Arabic/English digits (0/5/6/8/3)
 *  5. Shadow-resistant Adaptive Gaussian Thresholding for Tesseract OCR
 *  6. Strict WASM Mat memory cleanup (zero memory leaks across high-volume bursts)
 */

import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import { createRequire } from 'module';
import sharp from 'sharp';

const __cvFilename = fileURLToPath(import.meta.url);
const __cvDirname = path.dirname(__cvFilename);
const __cvRootDir = path.resolve(__cvDirname, '..');

let _cvPromise = null;

export async function loadOpenCV() {
    if (!_cvPromise) {
        _cvPromise = (async () => {
            let mod = null;
            try {
                mod = await import('@techstark/opencv-js');
            } catch (e) {
                const altPkg = path.join(__cvRootDir, 'uploads', '.ocr_engine', 'node_modules', '@techstark', 'opencv-js', 'package.json');
                if (fs.existsSync(altPkg)) {
                    const reqAlt = createRequire(altPkg);
                    mod = reqAlt('@techstark/opencv-js');
                } else {
                    throw e;
                }
            }
            const cv = mod.default || mod;
            if (cv && typeof cv.Mat === 'function') {
                return cv;
            }
            if (cv && typeof cv.then === 'function') {
                return await cv;
            }
            if (cv) {
                await new Promise((resolve, reject) => {
                    const timer = setTimeout(() => reject(new Error('OpenCV WASM init timeout')), 10000);
                    const prev = cv.onRuntimeInitialized;
                    cv.onRuntimeInitialized = () => {
                        clearTimeout(timer);
                        if (typeof prev === 'function') prev();
                        resolve();
                    };
                });
                return cv;
            }
            throw new Error('OpenCV module unavailable');
        })().catch((err) => {
            _cvPromise = null;
            throw err;
        });
    }
    return _cvPromise;
}

/**
 * Computes median skew angle (in degrees) of dominant near-horizontal text/table lines.
 * Runs on a fast downscaled copy so blurred paper lines are detected reliably in <20ms.
 * Returns 0 if lines are already straight or no reliable skew angle is found.
 */
function detectSkewAngleDeg(cv, grayMat) {
    const small = new cv.Mat();
    const edges = new cv.Mat();
    const lines = new cv.Mat();
    try {
        const targetW = Math.min(grayMat.cols, 640);
        const scale = targetW / Math.max(1, grayMat.cols);
        const targetH = Math.max(1, Math.round(grayMat.rows * scale));
        cv.resize(grayMat, small, new cv.Size(targetW, targetH), 0, 0, cv.INTER_AREA);
        cv.Canny(small, edges, 28, 90, 3, false);
        const minLineLen = Math.max(30, Math.round(small.cols * 0.14));
        const maxLineGap = Math.max(8, Math.round(small.cols * 0.03));
        cv.HoughLinesP(edges, lines, 1, Math.PI / 180, 38, minLineLen, maxLineGap);

        const angles = [];
        const lineCount = lines.rows * lines.cols;
        for (let i = 0; i < lineCount; i++) {
            const x1 = lines.data32S[i * 4];
            const y1 = lines.data32S[i * 4 + 1];
            const x2 = lines.data32S[i * 4 + 2];
            const y2 = lines.data32S[i * 4 + 3];
            const dx = x2 - x1;
            const dy = y2 - y1;
            if (Math.abs(dx) < 20) continue;
            const deg = (Math.atan2(dy, dx) * 180) / Math.PI;
            // Only consider plausible receipt tilt angles (between -18 and +18 deg)
            if (Math.abs(deg) <= 18) {
                angles.push(deg);
            }
        }
        if (angles.length < 3) return 0;
        angles.sort((a, b) => a - b);
        const median = angles[Math.floor(angles.length / 2)];
        // Ignore tiny noise (< 0.85 deg) so clean digital screenshots stay pixel-untouched
        return Math.abs(median) >= 0.85 ? Number(median.toFixed(2)) : 0;
    } finally {
        small.delete();
        edges.delete();
        lines.delete();
    }
}

/**
 * Measures sharpness using variance of Laplacian on active edge pixels so flat-color digital screenshots
 * (like Bankak's solid green screen) are NOT falsely flagged as blurry.
 */
function measureLaplacianSharpness(cv, grayMat) {
    const lap = new cv.Mat();
    const absLap = new cv.Mat();
    const mask = new cv.Mat();
    const mean = new cv.Mat();
    const stddev = new cv.Mat();
    try {
        cv.Laplacian(grayMat, lap, cv.CV_64F);
        cv.convertScaleAbs(lap, absLap);
        // Evaluate sharpness over non-flat regions (gradient > 12) so solid green/white backgrounds don't dilute the score
        cv.threshold(absLap, mask, 12, 255, cv.THRESH_BINARY);
        const activeCount = cv.countNonZero(mask);
        if (activeCount >= 200) {
            cv.meanStdDev(lap, mean, stddev, mask);
        } else {
            cv.meanStdDev(lap, mean, stddev);
        }
        const sd = stddev.doubleAt(0, 0);
        return Number((sd * sd).toFixed(1));
    } finally {
        lap.delete();
        absLap.delete();
        mask.delete();
        mean.delete();
        stddev.delete();
    }
}

/**
 * Estimates whether the image is a camera-photographed paper receipt (uneven illumination / higher texture)
 * versus a clean digital banking screenshot.
 */
function estimateBackgroundVariance(cv, grayMat) {
    const mean = new cv.Mat();
    const stddev = new cv.Mat();
    try {
        cv.meanStdDev(grayMat, mean, stddev);
        return {
            meanLum: Number(mean.doubleAt(0, 0).toFixed(1)),
            stdLum: Number(stddev.doubleAt(0, 0).toFixed(1))
        };
    } finally {
        mean.delete();
        stddev.delete();
    }
}

/**
 * Color-preserving OpenCV enhancement pipeline for Gemini Vision (Gemini 4 Hydrogen / Flash):
 * - Auto-EXIF rotate + intelligent scaling via Sharp
 * - Deskew tilted paper receipts via OpenCV HoughLinesP + WarpAffine
 * - Lab-space CLAHE luminance contrast enhancement (fixes dark shadows & washed-out thermal ink)
 * - Adaptive Unsharp Mask sharpening for razor-sharp digits & Arabic text
 *
 * @param {string|Buffer} input - Path to image file or image Buffer
 * @returns {Promise<{ dataUrl: string, buffer: Buffer, metrics: object }>}
 */
export async function enhanceReceiptWithOpenCV(input) {
    const t0 = Date.now();
    const rawBuf = Buffer.isBuffer(input) ? input : fs.readFileSync(input);

    // Stage 1: Fast EXIF orientation & sane resolution window via Sharp (don't bloat crisp 580-1000px screenshots!)
    const meta = await sharp(rawBuf).metadata();
    const origW = meta.width || 0;
    let prepPipe = sharp(rawBuf).rotate();
    if (origW > 0 && origW < 520) {
        prepPipe = prepPipe.resize({ width: Math.min(origW * 2, 1000), withoutEnlargement: false });
    } else if (origW > 1800) {
        prepPipe = prepPipe.resize({ width: 1650, withoutEnlargement: true });
    }

    const { data: rawRgba, info } = await prepPipe
        .ensureAlpha()
        .raw()
        .toBuffer({ resolveWithObject: true });

    let cv = null;
    try {
        cv = await loadOpenCV();
    } catch (_) {
        // Graceful fallback to Sharp if OpenCV WASM fails to load
        const fallbackBuf = await sharp(rawBuf)
            .rotate()
            .normalize()
            .sharpen({ sigma: 1.1 })
            .jpeg({ quality: 92, chromaSubsampling: '4:4:4' })
            .toBuffer();
        return {
            dataUrl: 'data:image/jpeg;base64,' + fallbackBuf.toString('base64'),
            buffer: fallbackBuf,
            metrics: {
                opencv_applied: false,
                fallback: 'sharp',
                elapsed_ms: Date.now() - t0
            }
        };
    }

    const matsToFree = [];
    const track = (m) => { matsToFree.push(m); return m; };

    try {
        const srcRgba = track(cv.matFromArray(info.height, info.width, cv.CV_8UC4, rawRgba));
        const rgb = track(new cv.Mat());
        cv.cvtColor(srcRgba, rgb, cv.COLOR_RGBA2RGB);

        const gray = track(new cv.Mat());
        cv.cvtColor(rgb, gray, cv.COLOR_RGB2GRAY);

        const blurScoreBefore = measureLaplacianSharpness(cv, gray);
        const lumStats = estimateBackgroundVariance(cv, gray);
        const skewDeg = detectSkewAngleDeg(cv, gray);

        // Stage 2: Automatic Deskew if receipt is tilted (>= 0.85 deg)
        let workingRgb = rgb;
        if (Math.abs(skewDeg) >= 0.85) {
            const center = new cv.Point(rgb.cols / 2, rgb.rows / 2);
            const rotMat = track(cv.getRotationMatrix2D(center, skewDeg, 1.0));
            const deskewed = track(new cv.Mat());
            cv.warpAffine(
                rgb,
                deskewed,
                rotMat,
                new cv.Size(rgb.cols, rgb.rows),
                cv.INTER_CUBIC,
                cv.BORDER_REPLICATE,
                new cv.Scalar()
            );
            workingRgb = deskewed;
        }

        // Stage 3: CIE-Lab CLAHE on L-channel ONLY (enhances shadowed/faint ink while keeping bank logo colors intact!)
        const isTrulyBlurry = blurScoreBefore < 220;
        const isLowContrastOrDark = lumStats.stdLum < 38 || lumStats.meanLum < 95 || isTrulyBlurry;
        const claheClip = isLowContrastOrDark ? 2.1 : 1.3;

        const lab = track(new cv.Mat());
        cv.cvtColor(workingRgb, lab, cv.COLOR_RGB2Lab);
        const labPlanes = track(new cv.MatVector());
        cv.split(lab, labPlanes);

        const lChan = labPlanes.get(0);
        const lEnhanced = track(new cv.Mat());
        const clahe = new cv.CLAHE(claheClip, new cv.Size(8, 8));
        try {
            clahe.apply(lChan, lEnhanced);
        } finally {
            clahe.delete();
            lChan.delete();
        }
        labPlanes.set(0, lEnhanced);
        cv.merge(labPlanes, lab);

        const claheRgb = track(new cv.Mat());
        cv.cvtColor(lab, claheRgb, cv.COLOR_Lab2RGB);

        // Stage 4: Adaptive Unsharp Mask (sharpens digit edges cleanly without ringing artifacts)
        const blurred = track(new cv.Mat());
        cv.GaussianBlur(claheRgb, blurred, new cv.Size(0, 0), isLowContrastOrDark ? 1.4 : 1.0);
        const sharpWeight = isLowContrastOrDark ? 1.55 : 1.32;
        const sharpenedRgb = track(new cv.Mat());
        cv.addWeighted(claheRgb, sharpWeight, blurred, -(sharpWeight - 1.0), 0, sharpenedRgb);

        // Measure post-enhancement sharpness
        const postGray = track(new cv.Mat());
        cv.cvtColor(sharpenedRgb, postGray, cv.COLOR_RGB2GRAY);
        const blurScoreAfter = measureLaplacianSharpness(cv, postGray);

        // Encode back to high-quality JPEG via Sharp (RGB 3-channel buffer)
        const outRaw = Buffer.from(sharpenedRgb.data);
        const outJpeg = await sharp(outRaw, {
            raw: {
                width: sharpenedRgb.cols,
                height: sharpenedRgb.rows,
                channels: 3
            }
        })
            .jpeg({ quality: 92, chromaSubsampling: '4:4:4' })
            .toBuffer();

        return {
            dataUrl: 'data:image/jpeg;base64,' + outJpeg.toString('base64'),
            buffer: outJpeg,
            metrics: {
                opencv_applied: true,
                width: sharpenedRgb.cols,
                height: sharpenedRgb.rows,
                blur_score_before: blurScoreBefore,
                blur_score_after: blurScoreAfter,
                is_blurry: isTrulyBlurry,
                skew_corrected_deg: skewDeg,
                is_tilted: Math.abs(skewDeg) >= 1.2,
                mean_luminance: lumStats.meanLum,
                contrast_std: lumStats.stdLum,
                clahe_clip: claheClip,
                elapsed_ms: Date.now() - t0
            }
        };
    } finally {
        for (const m of matsToFree) {
            try { m.delete(); } catch (_) {}
        }
    }
}

/**
 * Shadow-resistant OpenCV binary PNG preprocessor specifically for Tesseract OCR (`api/node-ocr.mjs`).
 * Automatically detects colored/dark-background white-text receipts (like Bankak's green screen)
 * and inverts them so Tesseract ALWAYS receives solid BLACK text on a pure WHITE background!
 */
export async function buildOpenCvOcrBinaryBuffer(imagePath, targetW = 1400) {
    const { data: rawRgba, info } = await sharp(imagePath)
        .rotate()
        .resize({ width: targetW, withoutEnlargement: false })
        .ensureAlpha()
        .raw()
        .toBuffer({ resolveWithObject: true });

    const cv = await loadOpenCV();
    const matsToFree = [];
    const track = (m) => { matsToFree.push(m); return m; };

    try {
        const src = track(cv.matFromArray(info.height, info.width, cv.CV_8UC4, rawRgba));
        let gray = track(new cv.Mat());
        cv.cvtColor(src, gray, cv.COLOR_RGBA2GRAY);

        const skewDeg = detectSkewAngleDeg(cv, gray);
        if (Math.abs(skewDeg) >= 0.85) {
            const center = new cv.Point(gray.cols / 2, gray.rows / 2);
            const rotMat = track(cv.getRotationMatrix2D(center, skewDeg, 1.0));
            const deskewed = track(new cv.Mat());
            cv.warpAffine(gray, deskewed, rotMat, new cv.Size(gray.cols, gray.rows), cv.INTER_CUBIC, cv.BORDER_REPLICATE, new cv.Scalar());
            gray = deskewed;
        }

        // Detect white-text-on-colored/dark-background screenshots (e.g. Bankak green theme meanLum ~100-145, dark mode <120)
        // by sampling the dominant background brightness across the image
        const lum = estimateBackgroundVariance(cv, gray);
        const isDarkOrColoredBg = lum.meanLum < 168;

        const binary = track(new cv.Mat());
        if (isDarkOrColoredBg) {
            // White text on dark/green background: invert so white text becomes solid DARK ink on bright background, then Otsu/binary threshold!
            const inverted = track(new cv.Mat());
            cv.bitwise_not(gray, inverted);
            const claheOut = track(new cv.Mat());
            const clahe = new cv.CLAHE(2.0, new cv.Size(8, 8));
            try {
                clahe.apply(inverted, claheOut);
            } finally {
                clahe.delete();
            }
            // Threshold bright background to pure white (255) and dark text strokes to solid black (0)
            cv.threshold(claheOut, binary, 0, 255, cv.THRESH_BINARY | cv.THRESH_OTSU);
        } else {
            // Classic dark-text-on-white paper or white-theme screenshot: CLAHE + Adaptive Gaussian Threshold
            const claheOut = track(new cv.Mat());
            const clahe = new cv.CLAHE(2.0, new cv.Size(8, 8));
            try {
                clahe.apply(gray, claheOut);
            } finally {
                clahe.delete();
            }
            const denoised = track(new cv.Mat());
            cv.GaussianBlur(claheOut, denoised, new cv.Size(3, 3), 0);
            cv.adaptiveThreshold(denoised, binary, 255, cv.ADAPTIVE_THRESH_GAUSSIAN_C, cv.THRESH_BINARY, 31, 11);
        }

        const outRaw = Buffer.from(binary.data);
        return await sharp(outRaw, {
            raw: { width: binary.cols, height: binary.rows, channels: 1 }
        })
            .png()
            .toBuffer();
    } finally {
        for (const m of matsToFree) {
            try { m.delete(); } catch (_) {}
        }
    }
}
