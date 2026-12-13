const sharp = require('sharp');
const fs = require('fs');
const path = require('path');

const uploadedSource = 'C:\\Users\\amar0\\.gemini\\antigravity\\brain\\9a1ceb6b-3e3e-4b40-b390-89e3a79242df\\.user_uploaded\\media_1797196904502_5be32c47.webp';
const assetsDir = path.resolve(__dirname, 'assets');

async function extractCleanTransparentLogo() {
    // Extract ONLY the pure Golden & Royal Blue 3D Shield Emblem (excluding text lines below y=508 & stray edge speckles)
    const { data, info } = await sharp(uploadedSource)
        .extract({ left: 345, top: 118, width: 374, height: 386 })
        .ensureAlpha()
        .raw()
        .toBuffer({ resolveWithObject: true });

    const w = info.width;
    const h = info.height;

    // Connected-component filter: keep ONLY the main shield segments (>= 500 px), zero stray dots/noise!
    const vis = new Uint8Array(w * h);
    const keep = new Uint8Array(w * h);
    const queue = new Int32Array(w * h);
    for (let y = 0; y < h; y++) {
        for (let x = 0; x < w; x++) {
            const p = y * w + x;
            if (vis[p] || data[p * 4 + 3] <= 12) continue;
            let head = 0, tail = 0;
            vis[p] = 1;
            queue[tail++] = p;
            while (head < tail) {
                const cur = queue[head++];
                const cx = cur % w, cy = (cur - cx) / w;
                const nbrs = [[cx + 1, cy], [cx - 1, cy], [cx, cy + 1], [cx, cy - 1]];
                for (const [nx, ny] of nbrs) {
                    if (nx < 0 || nx >= w || ny < 0 || ny >= h) continue;
                    const np = ny * w + nx;
                    if (!vis[np] && data[np * 4 + 3] > 12) {
                        vis[np] = 1;
                        queue[tail++] = np;
                    }
                }
            }
            if (tail >= 500) {
                for (let k = 0; k < tail; k++) keep[queue[k]] = 1;
            }
        }
    }

    for (let p = 0; p < w * h; p++) {
        if (!keep[p]) {
            data[p * 4] = 0;
            data[p * 4 + 1] = 0;
            data[p * 4 + 2] = 0;
            data[p * 4 + 3] = 0;
        }
    }

    const cleanBuf = await sharp(data, { raw: { width: w, height: h, channels: 4 } })
        .trim()
        .png()
        .toBuffer();

    const resizedInner = await sharp(cleanBuf)
        .resize(478, 478, { fit: 'contain', kernel: sharp.kernel.lanczos3, background: { r: 0, g: 0, b: 0, alpha: 0 } })
        .sharpen({ sigma: 0.65 })
        .toBuffer();

    const final512 = await sharp({
        create: {
            width: 512,
            height: 512,
            channels: 4,
            background: { r: 0, g: 0, b: 0, alpha: 0 }
        }
    })
    .composite([{ input: resizedInner, gravity: 'center' }])
    .png({ compressionLevel: 9 })
    .toBuffer();

    return final512;
}

async function generateIcons() {
    console.log('Extracting and applying user-uploaded Al-Saytara logo across the entire system...');
    const logo512 = await extractCleanTransparentLogo();

    // 1. Overwrite all primary transparent logo files across the workspace
    const primaryLogoFiles = [
        'assets/logo.png',
        'assets/logo_maqayis.png',
        'assets/logo_transparent.png',
        'assets/new_logo_m.png',
        'assets/new_logo_transparent.png',
        'assets/images/logo_final.png',
        'logo_transparent.png',
        'new logo.png',
        'pwa_dist/assets/logo.png'
    ];

    for (const rel of primaryLogoFiles) {
        const full = path.resolve(__dirname, rel);
        const dir = path.dirname(full);
        if (fs.existsSync(dir)) {
            fs.writeFileSync(full, logo512);
            console.log('Updated logo:', rel);
        }
    }

    // Helper: create icon of any size with optional background & padding
    async function makeIcon(size, paddingRatio = 0.08, bgColor = null) {
        const innerSize = Math.max(1, Math.round(size * (1 - paddingRatio * 2)));
        const resizedLogo = await sharp(logo512)
            .resize(innerSize, innerSize, { fit: 'contain', background: { r: 0, g: 0, b: 0, alpha: 0 } })
            .toBuffer();

        return await sharp({
            create: {
                width: size,
                height: size,
                channels: 4,
                background: bgColor || { r: 0, g: 0, b: 0, alpha: 0 }
            }
        })
        .composite([{ input: resizedLogo, gravity: 'center' }])
        .png({ quality: 95 })
        .toBuffer();
    }

    const darkBg = { r: 9, g: 16, b: 32, alpha: 1 };

    const icon192 = await makeIcon(192, 0.08, darkBg);
    const icon256 = await makeIcon(256, 0.08, darkBg);
    const icon384 = await makeIcon(384, 0.08, darkBg);
    const icon512 = await makeIcon(512, 0.08, darkBg);
    const iconMaskable192 = await makeIcon(192, 0.16, darkBg);
    const iconMaskable512 = await makeIcon(512, 0.16, darkBg);
    const apple180 = await makeIcon(180, 0.08, darkBg);
    const fav32 = await makeIcon(32, 0.04, null);

    // 2. Write PWA & Favicon files in root, assets/, pwa_dist/assets/, magaiees_app/, web/
    const iconMap = [
        ['assets/icon-192.png', icon192],
        ['assets/icon-256.png', icon256],
        ['assets/icon-384.png', icon384],
        ['assets/icon-512.png', icon512],
        ['assets/icon-maskable-512.png', iconMaskable512],
        ['assets/apple-touch-icon.png', apple180],
        ['assets/favicon-32x32.png', fav32],
        ['assets/favicon.png', fav32],
        ['assets/favicon.ico', fav32],
        ['favicon.ico', fav32],
        ['pwa_dist/assets/icon-192.png', icon192],
        ['pwa_dist/assets/icon-512.png', icon512],
        ['pwa_dist/assets/icon-maskable-512.png', iconMaskable512],
        ['pwa_dist/assets/apple-touch-icon.png', apple180],
        ['pwa_dist/assets/favicon.ico', fav32],
        ['magaiees_app/favicon.png', fav32],
        ['magaiees_app/icons/Icon-192.png', icon192],
        ['magaiees_app/icons/Icon-512.png', icon512],
        ['magaiees_app/icons/Icon-maskable-192.png', iconMaskable192],
        ['magaiees_app/icons/Icon-maskable-512.png', iconMaskable512],
        ['web/favicon.png', fav32],
        ['web/icons/Icon-192.png', icon192],
        ['web/icons/Icon-512.png', icon512],
        ['web/icons/Icon-maskable-192.png', iconMaskable192],
        ['web/icons/Icon-maskable-512.png', iconMaskable512]
    ];

    for (const [rel, buf] of iconMap) {
        const full = path.resolve(__dirname, rel);
        try {
            if (fs.existsSync(path.dirname(full))) {
                fs.writeFileSync(full, buf);
                console.log('Updated icon:', rel);
            }
        } catch (e) {
            console.warn('Skipped locked file:', rel);
        }
    }

    // 3. Update SVG wrapper icons (assets/icon.svg & pwa_dist/assets/icon.svg)
    const b64 = logo512.toString('base64');
    const svgContent = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="512" height="512">
  <image href="data:image/png;base64,${b64}" width="512" height="512" preserveAspectRatio="xMidYMid meet"/>
</svg>`;
    fs.writeFileSync(path.resolve(__dirname, 'assets/icon.svg'), svgContent, 'utf8');
    if (fs.existsSync(path.resolve(__dirname, 'pwa_dist/assets'))) {
        fs.writeFileSync(path.resolve(__dirname, 'pwa_dist/assets/icon.svg'), svgContent, 'utf8');
    }

    console.log('✅ User-uploaded Al-Saytara shield & rising arrow logo applied everywhere!');
}

generateIcons().catch(err => {
    console.error(err);
    process.exit(1);
});
