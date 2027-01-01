<?php
/**
 * AL-SAYTARA ERP 2027 — Silent Background Cache & Service Worker Cleaner (v227)
 * Visual: Dramatic Al-Jazeera-inspired Ocean Plunge -> Ripples -> Underwater Moonlight -> Moonrise -> Sparkling Al-Saytara Shield.
 * Zero technical text displayed on screen; embeds shield emblem inline (0ms render during Clear-Site-Data);
 * preserves authentication cookies/tokens and IndexedDB offline outbox 100% intact across Mobile & Desktop.
 */
@ini_set('display_errors', '0');
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Clear-Site-Data: "cache"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
    @setcookie('mg_csd_v227', '1', time() + 31536000, '/');
}

// Inline Base64 of the EXACT Golden 24K Al-Saytara Icon (assets/logo_obsidian_24k.png) so Frame 1 renders in 0ms with true transparency!
$inlineLogoUri = './assets/logo_obsidian_24k.png?v=24k_v6';
foreach ([__DIR__ . '/assets/logo_obsidian_24k_192.png', __DIR__ . '/assets/logo_obsidian_24k.png', __DIR__ . '/assets/alsaytara-glow-192.png'] as $candLogo) {
    if (is_file($candLogo) && filesize($candLogo) > 500) {
        $rawLogo = @file_get_contents($candLogo);
        if ($rawLogo !== false && strlen($rawLogo) > 500) {
            $inlineLogoUri = 'data:image/png;base64,' . base64_encode($rawLogo);
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#010510">
  <title>السيطرة</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html, body {
      width: 100%;
      height: 100%;
      overflow: hidden;
      background: #010510;
      -webkit-user-select: none;
      user-select: none;
    }
    .saytara-ocean-stage {
      position: fixed;
      inset: 0;
      width: 100%;
      height: 100%;
      background: #010510;
      overflow: hidden;
      transition: opacity 0.45s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .saytara-ocean-stage.is-fading-out {
      opacity: 0;
    }
    #mgOceanCanvas {
      display: block;
      width: 100%;
      height: 100%;
    }
    @keyframes moonAscend { 0% { opacity: 0; } 100% { opacity: 1; } }
    @keyframes emblemOceanRise { 0% { opacity: 0; } 100% { opacity: 1; } }
  </style>
</head>
<body>
  <div class="saytara-ocean-stage" id="mgOceanStage" aria-busy="true">
    <canvas id="mgOceanCanvas"></canvas>
  </div>

  <script>
    (function () {
      // ── 1. Dramatic 60fps Al-Jazeera Plunge -> Underwater Moonlight -> Moonrise -> Sparkling Al-Saytara Shield ──
      const canvas = document.getElementById('mgOceanCanvas');
      const ctx = canvas.getContext('2d');
      const INLINE_PNG_URI = <?php echo json_encode($inlineLogoUri, JSON_UNESCAPED_SLASHES); ?>;

      // Clean vector fallback + primary inline PNG (screen-blended so black backdrop vanishes seamlessly)
      const shieldImg = new Image();
      let imgReady = false;
      shieldImg.onload = function () { imgReady = true; };
      shieldImg.src = INLINE_PNG_URI;

      let W = window.innerWidth || 400;
      let H = window.innerHeight || 720;
      let dpr = Math.min(window.devicePixelRatio || 1, 2);
      function resize() {
        W = window.innerWidth || document.documentElement.clientWidth || 400;
        H = window.innerHeight || document.documentElement.clientHeight || 720;
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.floor(W * dpr);
        canvas.height = Math.floor(H * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      }
      resize();
      window.addEventListener('resize', resize);

      const stars = Array.from({ length: 56 }, (_, i) => ({
        x: ((i * 73 + 17) % 100) / 100,
        y: ((i * 43 + 9) % 54) / 100,
        r: 0.7 + (i % 4) * 0.45,
        ph: i * 0.9,
        gold: i % 3 === 0
      }));

      let droplets = [];
      let sparkles = [];
      let impactSpawned = false;
      function spawnImpact(cx, hy) {
        droplets = [];
        for (let i = 0; i < 32; i++) {
          const ang = -Math.PI * 0.12 - Math.random() * Math.PI * 0.76;
          const spd = 2.6 + Math.random() * 5.4;
          droplets.push({
            x: cx + (Math.random() - 0.5) * 28,
            y: hy,
            vx: Math.cos(ang) * spd * 1.15,
            vy: Math.sin(ang) * spd * 1.32,
            r: 1.6 + Math.random() * 2.8,
            life: 0,
            maxLife: 0.6 + Math.random() * 0.55,
            gold: Math.random() > 0.35
          });
        }
        sparkles = [];
        for (let i = 0; i < 22; i++) {
          sparkles.push({
            angle: (i / 22) * Math.PI * 2 + Math.random() * 0.3,
            dist: 48 + Math.random() * 68,
            size: 6 + Math.random() * 10,
            phase: Math.random() * Math.PI * 2,
            speed: 2.0 + Math.random() * 2.2
          });
        }
      }

      const clamp01 = (v) => Math.max(0, Math.min(1, v));
      const easeOutCubic = (x) => 1 - Math.pow(1 - x, 3);
      const easeInQuad = (x) => x * x;
      const easeOutBack = (x) => {
        const c1 = 1.35, c3 = c1 + 1;
        return 1 + c3 * Math.pow(x - 1, 3) + c1 * Math.pow(x - 1, 2);
      };

      function drawFourPointStar(x, y, size, alpha, color) {
        if (alpha <= 0.01) return;
        ctx.save();
        ctx.translate(x, y);
        ctx.globalAlpha = alpha;
        ctx.fillStyle = color;
        ctx.shadowColor = color;
        ctx.shadowBlur = size * 1.25;
        ctx.beginPath();
        const inner = size * 0.18;
        ctx.moveTo(0, -size);
        ctx.lineTo(inner, -inner);
        ctx.lineTo(size, 0);
        ctx.lineTo(inner, inner);
        ctx.lineTo(0, size);
        ctx.lineTo(-inner, inner);
        ctx.lineTo(-size, 0);
        ctx.lineTo(-inner, -inner);
        ctx.closePath();
        ctx.fill();
        ctx.restore();
      }

      function drawShieldEmblem(cx, cy, sz, sheenProgress) {
        ctx.save();
        // Rich dark hexagonal shield core behind the PNG so inner royal-blue stays vivid over bright moonlight
        ctx.beginPath();
        ctx.moveTo(cx, cy - sz * 0.44);
        ctx.lineTo(cx + sz * 0.37, cy - sz * 0.26);
        ctx.lineTo(cx + sz * 0.37, cy + sz * 0.08);
        ctx.quadraticCurveTo(cx + sz * 0.35, cy + sz * 0.34, cx, cy + sz * 0.46);
        ctx.quadraticCurveTo(cx - sz * 0.35, cy + sz * 0.34, cx - sz * 0.37, cy + sz * 0.08);
        ctx.lineTo(cx - sz * 0.37, cy - sz * 0.26);
        ctx.closePath();
        const coreBg = ctx.createRadialGradient(cx, cy, sz * 0.05, cx, cy, sz * 0.48);
        coreBg.addColorStop(0, 'rgba(12, 34, 84, 0.92)');
        coreBg.addColorStop(1, 'rgba(3, 12, 34, 0.96)');
        ctx.fillStyle = coreBg;
        ctx.fill();

        if (imgReady && shieldImg.naturalWidth > 0) {
          ctx.globalCompositeOperation = 'source-over';
          ctx.shadowColor = 'rgba(250, 204, 21, 0.90)';
          ctx.shadowBlur = 24;
          ctx.drawImage(shieldImg, cx - sz / 2, cy - sz / 2, sz, sz);
        } else {
          // Ultra-fast fallback golden hexagon if PNG still decoding
          ctx.strokeStyle = '#fde047';
          ctx.lineWidth = Math.max(4, sz * 0.05);
          ctx.shadowColor = 'rgba(250, 204, 21, 0.9)';
          ctx.shadowBlur = 22;
          ctx.stroke();
        }

        // Diagonal diamond crystal sheen sweep
        if (sheenProgress > 0 && sheenProgress < 1) {
          ctx.globalCompositeOperation = 'lighter';
          const sx = (cx - sz) + sheenProgress * (sz * 2.2);
          const sGrad = ctx.createLinearGradient(sx - 26, cy - sz * 0.6, sx + 26, cy + sz * 0.6);
          sGrad.addColorStop(0, 'rgba(255,255,255,0)');
          sGrad.addColorStop(0.5, 'rgba(255,253,230,0.52)');
          sGrad.addColorStop(1, 'rgba(255,255,255,0)');
          ctx.fillStyle = sGrad;
          ctx.beginPath();
          ctx.arc(cx, cy, sz * 0.45, 0, Math.PI * 2);
          ctx.fill();
        }
        ctx.restore();
      }

      const isPreviewOnly = /[?&]preview=1\b/i.test(window.location.search || '');
      const animSpeed = isPreviewOnly ? 1.0 : 1.55;
      const animStart = performance.now();
      let lastTs = animStart;

      function frame(now) {
        const dt = Math.min(0.05, (now - lastTs) / 1000) * animSpeed;
        lastTs = now;
        const t = ((now - animStart) / 1000) * animSpeed;
        const cx = W * 0.5;
        const hy = H * 0.60;
        const baseDim = Math.min(W, H, 540);
        const shieldSize = Math.max(118, Math.min(184, baseDim * 0.34));

        if (t >= 0.70 && !impactSpawned) {
          impactSpawned = true;
          spawnImpact(cx, hy);
        }

        // Sky
        const skyGrad = ctx.createLinearGradient(0, 0, 0, hy);
        skyGrad.addColorStop(0, '#01040d');
        skyGrad.addColorStop(0.55, '#041129');
        skyGrad.addColorStop(1, '#0a254d');
        ctx.fillStyle = skyGrad;
        ctx.fillRect(0, 0, W, hy + 2);

        stars.forEach((s) => {
          const tw = 0.35 + 0.65 * Math.sin(now * 0.0026 + s.ph);
          ctx.fillStyle = s.gold ? `rgba(254,240,138,${tw * 0.85})` : `rgba(224,242,254,${tw * 0.75})`;
          ctx.beginPath();
          ctx.arc(s.x * W, s.y * H, s.r, 0, Math.PI * 2);
          ctx.fill();
        });

        // Underwater Moonlight -> Moonrise from below the water
        const underGlowP = easeOutCubic(clamp01((t - 0.68) / 0.78));
        const moonRiseP = easeOutCubic(clamp01((t - 0.88) / 1.22));
        const moonR = Math.max(54, Math.min(92, baseDim * 0.165));
        const moonY = (hy + moonR * 1.15) - moonRiseP * (moonR * 2.55);

        if (underGlowP > 0.01) {
          ctx.save();
          ctx.beginPath();
          ctx.rect(0, 0, W, hy);
          ctx.clip();

          const haloRad = moonR * (2.8 + moonRiseP * 1.3);
          const haloG = ctx.createRadialGradient(cx, moonY, moonR * 0.2, cx, moonY, haloRad);
          haloG.addColorStop(0, `rgba(255, 251, 230, ${0.44 * underGlowP})`);
          haloG.addColorStop(0.32, `rgba(253, 224, 71, ${0.30 * underGlowP})`);
          haloG.addColorStop(0.64, `rgba(56, 189, 248, ${0.18 * underGlowP})`);
          haloG.addColorStop(1, 'rgba(14, 165, 233, 0)');
          ctx.fillStyle = haloG;
          ctx.fillRect(0, 0, W, hy);

          if (moonRiseP > 0.01) {
            const mGrad = ctx.createRadialGradient(cx - moonR * 0.22, moonY - moonR * 0.22, moonR * 0.08, cx, moonY, moonR);
            mGrad.addColorStop(0, '#ffffff');
            mGrad.addColorStop(0.42, '#fef9c3');
            mGrad.addColorStop(0.78, '#fde047');
            mGrad.addColorStop(1, 'rgba(250, 204, 21, 0.22)');
            ctx.save();
            ctx.globalAlpha = Math.min(0.92, moonRiseP * 1.15);
            ctx.shadowColor = 'rgba(254, 240, 138, 0.88)';
            ctx.shadowBlur = 40;
            ctx.fillStyle = mGrad;
            ctx.beginPath();
            ctx.arc(cx, moonY, moonR, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
          }
          ctx.restore();
        }

        // Shield Motion above Horizon (Plunge 0..0.78s -> Rise Sparkling 1.16s+)
        ctx.save();
        ctx.beginPath();
        ctx.rect(0, 0, W, hy);
        ctx.clip();

        if (t <= 0.78) {
          const fallP = easeInQuad(clamp01(t / 0.72));
          const startY = -shieldSize * 0.55;
          const endY = hy + shieldSize * 0.52;
          const curY = startY + (endY - startY) * fallP;
          const sz = shieldSize * (0.68 + 0.14 * fallP);

          const trGrad = ctx.createLinearGradient(cx, curY - sz * 1.6, cx, curY);
          trGrad.addColorStop(0, 'rgba(254, 240, 138, 0)');
          trGrad.addColorStop(1, 'rgba(254, 240, 138, 0.58)');
          ctx.strokeStyle = trGrad;
          ctx.lineWidth = 4;
          ctx.beginPath();
          ctx.moveTo(cx, Math.max(0, curY - sz * 1.5));
          ctx.lineTo(cx, curY);
          ctx.stroke();

          drawShieldEmblem(cx, curY, sz, -1);
        } else if (t >= 1.16) {
          const riseP = clamp01((t - 1.16) / 0.98);
          const easedRise = easeOutBack(riseP);
          const floatWave = riseP >= 1 ? Math.sin((t - 2.14) * 2.8) * 5 : 0;
          const startY = hy + shieldSize * 0.58;
          const targetY = hy - shieldSize * 0.66;
          const curY = startY + (targetY - startY) * easedRise + floatWave;
          const sz = shieldSize * (0.74 + 0.26 * Math.min(1, riseP * 1.15));

          const auraG = ctx.createRadialGradient(cx, curY, sz * 0.1, cx, curY, sz * 0.95);
          auraG.addColorStop(0, `rgba(255, 253, 232, ${0.58 * riseP})`);
          auraG.addColorStop(0.45, `rgba(250, 204, 21, ${0.34 * riseP})`);
          auraG.addColorStop(0.75, `rgba(56, 189, 248, ${0.22 * riseP})`);
          auraG.addColorStop(1, 'rgba(56, 189, 248, 0)');
          ctx.fillStyle = auraG;
          ctx.beginPath();
          ctx.arc(cx, curY, sz * 0.95, 0, Math.PI * 2);
          ctx.fill();

          const sheenP = t > 1.48 ? (((t - 1.48) % 1.45) / 0.95) : -1;
          drawShieldEmblem(cx, curY, sz, sheenP);

          if (riseP > 0.3) {
            const spBase = clamp01((riseP - 0.3) / 0.45);
            sparkles.forEach((sp) => {
              const pulse = Math.pow(Math.max(0, Math.sin(t * sp.speed + sp.phase)), 3);
              const sx = cx + Math.cos(sp.angle + t * 0.2) * (sp.dist * (sz / 135));
              const sy = curY + Math.sin(sp.angle + t * 0.2) * (sp.dist * 0.85 * (sz / 135));
              if (sy < hy - 4) {
                drawFourPointStar(sx, sy, sp.size * (0.65 + 0.5 * pulse), pulse * spBase, '#fffbeb');
              }
            });
          }
        }
        ctx.restore();

        // Ocean Surface
        const seaGrad = ctx.createLinearGradient(0, hy, 0, H);
        seaGrad.addColorStop(0, '#07224b');
        seaGrad.addColorStop(0.35, '#041430');
        seaGrad.addColorStop(1, '#010510');
        ctx.fillStyle = seaGrad;
        ctx.fillRect(0, hy, W, H - hy);

        if (underGlowP > 0.01) {
          ctx.save();
          ctx.beginPath();
          ctx.rect(0, hy, W, H - hy);
          ctx.clip();

          // Underwater Moonlight Core & Upward Light Shafts ("ضوء القمر من أسفل")
          const depthY = hy + 42 - moonRiseP * 18;
          const subGrad = ctx.createRadialGradient(cx, depthY, 4, cx, depthY, baseDim * 0.58);
          subGrad.addColorStop(0, `rgba(255, 252, 232, ${0.90 * underGlowP})`);
          subGrad.addColorStop(0.24, `rgba(253, 224, 71, ${0.60 * underGlowP})`);
          subGrad.addColorStop(0.55, `rgba(56, 189, 248, ${0.34 * underGlowP})`);
          subGrad.addColorStop(1, 'rgba(3, 18, 46, 0)');
          ctx.fillStyle = subGrad;
          ctx.fillRect(0, hy, W, H - hy);

          for (let i = -3; i <= 3; i++) {
            const rayAlpha = (0.17 - Math.abs(i) * 0.028) * underGlowP;
            const spread = i * 38 + Math.sin(t * 2.2 + i) * 7;
            const rGrad = ctx.createLinearGradient(cx, H, cx + spread, hy);
            rGrad.addColorStop(0, 'rgba(254, 240, 138, 0)');
            rGrad.addColorStop(0.6, `rgba(254, 240, 138, ${rayAlpha})`);
            rGrad.addColorStop(1, `rgba(186, 230, 253, ${rayAlpha * 1.4})`);
            ctx.fillStyle = rGrad;
            ctx.beginPath();
            ctx.moveTo(cx - 12, H);
            ctx.lineTo(cx + 12, H);
            ctx.lineTo(cx + spread + 32, hy);
            ctx.lineTo(cx + spread - 32, hy);
            ctx.closePath();
            ctx.fill();
          }

          // Mirrored shimmering water reflection
          if (t >= 1.28 && imgReady && shieldImg.naturalWidth > 0) {
            const refAlpha = clamp01((t - 1.28) / 0.75) * 0.40;
            const refSz = shieldSize * 0.92;
            ctx.save();
            ctx.globalCompositeOperation = 'screen';
            ctx.globalAlpha = refAlpha;
            ctx.translate(cx, hy + 18);
            ctx.scale(1.06 + Math.sin(t * 3.1) * 0.03, -0.58);
            ctx.drawImage(shieldImg, -refSz / 2, -refSz * 0.88, refSz, refSz);
            ctx.restore();
          }

          // Shimmering moonlight bands across sea waves
          for (let b = 0; b < 13; b++) {
            const yOff = hy + 6 + b * 14;
            const waveW = (200 - b * 11) * (0.75 + 0.25 * underGlowP) + Math.sin(t * 3.4 + b * 1.1) * 20;
            const shiftX = Math.sin(t * 2.6 + b * 0.9) * (7 + b * 1.3);
            const bandAlpha = Math.max(0.05, (0.70 - b * 0.048) * underGlowP);
            const bGrad = ctx.createLinearGradient(cx + shiftX - waveW / 2, yOff, cx + shiftX + waveW / 2, yOff);
            bGrad.addColorStop(0, 'rgba(254,240,138,0)');
            bGrad.addColorStop(0.5, `rgba(254, 249, 195, ${bandAlpha})`);
            bGrad.addColorStop(1, 'rgba(125,211,252,0)');
            ctx.fillStyle = bGrad;
            ctx.fillRect(cx + shiftX - waveW / 2, yOff, Math.max(12, waveW), 2.5);
          }

          // Concentric 3D Water Ripples from Plunge
          if (t >= 0.70) {
            for (let rIdx = 0; rIdx < 5; rIdx++) {
              const rAge = (t - 0.70) - rIdx * 0.17;
              if (rAge <= 0 || rAge > 2.2) continue;
              const rp = rAge / 2.2;
              const rx = 20 + easeOutCubic(rp) * (Math.min(W, 680) * 0.45);
              const ry = rx * 0.19;
              const rAlpha = (1 - rp) * (rIdx === 0 ? 0.94 : 0.65);
              ctx.save();
              ctx.strokeStyle = rIdx % 2 === 0
                ? `rgba(254, 240, 138, ${rAlpha})`
                : `rgba(125, 211, 252, ${rAlpha * 0.85})`;
              ctx.lineWidth = Math.max(0.9, 3.0 * (1 - rp));
              ctx.shadowColor = 'rgba(254, 240, 138, 0.78)';
              ctx.shadowBlur = 10;
              ctx.beginPath();
              ctx.ellipse(cx, hy + 8 + rp * 22, rx, ry, 0, 0, Math.PI * 2);
              ctx.stroke();
              ctx.restore();
            }
          }
          ctx.restore();
        }

        // Horizon Glint
        const hGrad = ctx.createLinearGradient(cx - W * 0.45, hy, cx + W * 0.45, hy);
        hGrad.addColorStop(0, 'rgba(56,189,248,0)');
        hGrad.addColorStop(0.25, `rgba(56,189,248,${0.32 + 0.36 * underGlowP})`);
        hGrad.addColorStop(0.5, `rgba(254,249,195,${0.50 + 0.50 * underGlowP})`);
        hGrad.addColorStop(0.75, `rgba(56,189,248,${0.32 + 0.36 * underGlowP})`);
        hGrad.addColorStop(1, 'rgba(56,189,248,0)');
        ctx.fillStyle = hGrad;
        ctx.fillRect(0, hy - 1, W, 2.2);

        // Splash Droplets
        if (t >= 0.70 && droplets.length) {
          droplets.forEach((d) => {
            d.life += dt;
            if (d.life > d.maxLife) return;
            d.x += d.vx * (dt * 60);
            d.y += d.vy * (dt * 60);
            d.vy += 0.16 * (dt * 60);
            const a = 1 - (d.life / d.maxLife);
            ctx.save();
            ctx.globalAlpha = a;
            ctx.fillStyle = d.gold ? '#fef08a' : '#bae6fd';
            ctx.shadowColor = d.gold ? '#facc15' : '#38bdf8';
            ctx.shadowBlur = 9;
            ctx.beginPath();
            ctx.arc(d.x, d.y, d.r * a, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
          });
        }

        requestAnimationFrame(frame);
      }
      requestAnimationFrame(frame);

      // ── 2. Silent Background Cache, Memory & Service Worker Cleaner (ZERO visible text, zero wasted delay) ──
      if (isPreviewOnly) return;

      (async function runSilentClean() {
        const startedAt = Date.now();
        const MIN_SHOW_MS = 1350;
        const MAX_WAIT_MS = 2200;
        let redirected = false;

        const isDesktopBrowser = Boolean(
          window.matchMedia && window.matchMedia('(min-width: 1024px)').matches &&
          !/Mobi|Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '')
        );
        const targetUrl = isDesktopBrowser
          ? ('magaiees_unified_dashboard.php?_fresh=v227_' + Date.now())
          : ('mobile-dashboard.php?force_mobile=1&_fresh=v227_' + Date.now());

        const finish = function () {
          if (redirected) return;
          redirected = true;
          try { localStorage.setItem('mg_ui_cache_ver', 'v227'); } catch (_) {}
          const stage = document.getElementById('mgOceanStage');
          if (stage) stage.classList.add('is-fading-out');
          setTimeout(function () {
            window.location.replace(targetUrl);
          }, 380);
        };

        const hardCapTimer = setTimeout(finish, MAX_WAIT_MS);

        try {
          try { sessionStorage.clear(); } catch (_) {}
          if ('caches' in window) {
            const keys = await caches.keys();
            await Promise.allSettled(keys.map((k) => caches.delete(k)));
          }
          if ('serviceWorker' in navigator) {
            const regs = await navigator.serviceWorker.getRegistrations();
            await Promise.allSettled(regs.map((r) => r.unregister()));
            await navigator.serviceWorker.register('./sw-live.php?v=2027_01_01_v227', { scope: './', updateViaCache: 'none' });
          }
        } catch (_) {}

        const elapsed = Date.now() - startedAt;
        const remain = Math.max(0, MIN_SHOW_MS - elapsed);
        clearTimeout(hardCapTimer);
        setTimeout(finish, remain);
      })();
    })();
  </script>
</body>
</html>
