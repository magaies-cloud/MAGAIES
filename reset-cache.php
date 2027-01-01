<?php
/**
 * AL-SAYTARA ERP 2027 — Silent Background Cache & Service Worker Cleaner (v225)
 * Visual: Dramatic Al-Jazeera-inspired Ocean Moonrise & Luminous Sparkling Al-Saytara Emblem.
 * Zero technical text displayed on screen; preserves auth cookies/tokens and IndexedDB 100% intact.
 */
@ini_set('display_errors', '0');
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Clear-Site-Data: "cache"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
    @setcookie('mg_csd_v225', '1', time() + 31536000, '/');
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#020817">
  <title>السيطرة</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html, body {
      width: 100%;
      height: 100%;
      overflow: hidden;
      background: #020817;
      -webkit-user-select: none;
      user-select: none;
    }

    /* Full-bleed Midnight Royal Sky & Horizon Stage */
    .saytara-ocean-stage {
      position: fixed;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      background:
        radial-gradient(ellipse 85% 55% at 50% 56%, rgba(14, 74, 148, 0.34) 0%, rgba(4, 18, 44, 0.92) 56%, #01040c 100%),
        linear-gradient(180deg, #01040e 0%, #041029 48%, #071e42 62%, #020a1b 100%);
      overflow: hidden;
      transition: opacity 0.42s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .saytara-ocean-stage.is-fading-out {
      opacity: 0;
    }

    /* Starry Night Dust */
    .sky-stars {
      position: absolute;
      inset: 0 0 42% 0;
      background-image:
        radial-gradient(1.5px 1.5px at 14% 22%, rgba(255,255,255,0.85), transparent),
        radial-gradient(1.2px 1.2px at 28% 12%, rgba(186,230,253,0.75), transparent),
        radial-gradient(1.8px 1.8px at 42% 28%, rgba(254,240,138,0.85), transparent),
        radial-gradient(1.2px 1.2px at 64% 16%, rgba(255,255,255,0.8), transparent),
        radial-gradient(1.6px 1.6px at 78% 26%, rgba(125,211,252,0.85), transparent),
        radial-gradient(1.3px 1.3px at 88% 14%, rgba(254,240,138,0.75), transparent),
        radial-gradient(1.4px 1.4px at 21% 42%, rgba(255,255,255,0.6), transparent),
        radial-gradient(1.4px 1.4px at 72% 40%, rgba(254,249,195,0.7), transparent);
      animation: starTwinkle 3.2s ease-in-out infinite alternate;
      pointer-events: none;
    }

    /* Luminous Moon Rising Behind the Horizon */
    .moon-halo {
      position: absolute;
      left: 50%;
      top: 56%;
      width: 240px;
      height: 240px;
      margin-left: -120px;
      margin-top: -120px;
      border-radius: 50%;
      background:
        radial-gradient(circle at 50% 48%,
          rgba(255, 251, 235, 0.96) 0%,
          rgba(253, 224, 71, 0.56) 24%,
          rgba(56, 189, 248, 0.28) 52%,
          rgba(14, 165, 233, 0.06) 74%,
          transparent 100%);
      filter: blur(2px);
      transform: translateY(88px) scale(0.55);
      opacity: 0;
      animation: moonAscend 1.85s cubic-bezier(0.16, 1, 0.3, 1) forwards;
      pointer-events: none;
    }
    .moon-orb {
      position: absolute;
      left: 50%;
      top: 56%;
      width: 146px;
      height: 146px;
      margin-left: -73px;
      margin-top: -73px;
      border-radius: 50%;
      background: radial-gradient(circle at 38% 34%, #ffffff 0%, #fef9c3 38%, #fde047 68%, rgba(250,204,21,0.18) 100%);
      box-shadow:
        0 0 42px rgba(254, 240, 138, 0.65),
        0 0 96px rgba(56, 189, 248, 0.38);
      transform: translateY(108px) scale(0.68);
      opacity: 0;
      animation: moonOrbRise 1.75s cubic-bezier(0.16, 1, 0.3, 1) 0.1s forwards;
      pointer-events: none;
    }

    /* Upper Horizon Clip Container so Emblem Physically Emerges Out of the Sea */
    .emblem-sky-clip {
      position: absolute;
      left: 0;
      right: 0;
      top: 0;
      height: 58%;
      overflow: hidden;
      display: flex;
      align-items: flex-end;
      justify-content: center;
      pointer-events: none;
      z-index: 4;
    }

    .saytara-emblem-wrap {
      position: relative;
      width: 152px;
      height: 152px;
      margin-bottom: -18px;
      display: flex;
      align-items: center;
      justify-content: center;
      transform: translateY(128px) scale(0.76);
      opacity: 0.05;
      animation:
        emblemOceanRise 1.55s cubic-bezier(0.16, 1, 0.3, 1) 0.08s forwards,
        emblemFloatGlow 2.8s ease-in-out 1.63s infinite;
    }

    /* Rotating Diamond Corona Ring */
    .emblem-corona {
      position: absolute;
      inset: -22px;
      border-radius: 50%;
      background: conic-gradient(
        from 0deg,
        transparent 0deg,
        rgba(254, 240, 138, 0.68) 42deg,
        transparent 92deg,
        rgba(56, 189, 248, 0.65) 168deg,
        transparent 225deg,
        rgba(255, 255, 255, 0.6) 290deg,
        transparent 360deg
      );
      filter: blur(8px);
      opacity: 0.72;
      animation: coronaSpin 7s linear infinite;
    }

    .emblem-core {
      position: relative;
      width: 128px;
      height: 128px;
      border-radius: 30px;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow:
        0 0 28px rgba(250, 204, 21, 0.62),
        0 0 68px rgba(56, 189, 248, 0.55),
        inset 0 1px 2px rgba(255, 255, 255, 0.7);
      background: radial-gradient(circle at 30% 25%, rgba(30, 58, 138, 0.9), rgba(2, 12, 34, 0.96));
    }

    .emblem-core img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
      filter: drop-shadow(0 0 14px rgba(254, 240, 138, 0.65)) saturate(1.18) contrast(1.08);
    }

    /* Crystal Diamond Sheen Sweep Across the Emblem */
    .emblem-core::after {
      content: "";
      position: absolute;
      inset: -35%;
      background: linear-gradient(
        118deg,
        transparent 34%,
        rgba(255, 255, 255, 0.14) 44%,
        rgba(255, 253, 232, 0.88) 50%,
        rgba(125, 211, 252, 0.35) 55%,
        transparent 66%
      );
      transform: translateX(-140%) rotate(8deg);
      animation: diamondSheen 2.1s cubic-bezier(0.25, 0.8, 0.25, 1) 0.55s infinite;
    }

    /* 4-Point Sparkle Glints Around the Shield */
    .sparkle-star {
      position: absolute;
      width: 16px;
      height: 16px;
      pointer-events: none;
      opacity: 0;
      animation: sparkleBurst 1.8s ease-in-out infinite;
    }
    .sparkle-star::before,
    .sparkle-star::after {
      content: "";
      position: absolute;
      left: 50%;
      top: 50%;
      background: linear-gradient(180deg, transparent, #fffbeb 48%, #fde047 52%, transparent);
      transform: translate(-50%, -50%);
      border-radius: 99px;
      box-shadow: 0 0 10px rgba(254, 240, 138, 0.95);
    }
    .sparkle-star::before { width: 2.4px; height: 100%; }
    .sparkle-star::after  { width: 100%; height: 2.4px; }
    .sp-1 { top: -8px; right: 6px; width: 22px; height: 22px; animation-delay: 0.45s; }
    .sp-2 { top: 18px; left: -12px; width: 15px; height: 15px; animation-delay: 0.9s; }
    .sp-3 { bottom: 26px; right: -10px; width: 14px; height: 14px; animation-delay: 1.25s; }
    .sp-4 { top: -16px; left: 26px; width: 12px; height: 12px; animation-delay: 1.55s; }

    /* Glowing Sea Horizon Line & Water Break Ripple */
    .horizon-glint {
      position: absolute;
      left: 50%;
      top: 58%;
      width: min(86vw, 440px);
      height: 2px;
      transform: translate(-50%, -50%);
      background: linear-gradient(90deg, transparent 0%, rgba(56,189,248,0.45) 20%, rgba(254,240,138,0.95) 50%, rgba(56,189,248,0.45) 80%, transparent 100%);
      box-shadow: 0 0 18px rgba(254, 240, 138, 0.7), 0 0 34px rgba(56, 189, 248, 0.6);
      z-index: 6;
      pointer-events: none;
      animation: horizonPulse 2.2s ease-in-out infinite alternate;
    }

    .water-ripple-ring {
      position: absolute;
      left: 50%;
      top: 58%;
      width: 140px;
      height: 26px;
      margin-left: -70px;
      margin-top: -13px;
      border-radius: 50%;
      border: 1.8px solid rgba(254, 240, 138, 0.75);
      box-shadow: 0 0 16px rgba(56, 189, 248, 0.6);
      opacity: 0;
      z-index: 5;
      pointer-events: none;
      animation: waterBreakRipple 2.0s cubic-bezier(0.16, 1, 0.3, 1) 0.25s infinite;
    }
    .water-ripple-ring.r2 {
      animation-delay: 0.95s;
      border-color: rgba(125, 211, 252, 0.65);
    }

    /* Deep Shimmering Ocean Surface (Bottom 42%) */
    .ocean-surface {
      position: absolute;
      left: 0;
      right: 0;
      top: 58%;
      bottom: 0;
      background:
        radial-gradient(ellipse 58% 36% at 50% 0%, rgba(253, 224, 71, 0.34) 0%, rgba(14, 165, 233, 0.24) 36%, rgba(3, 17, 42, 0.94) 76%, #010510 100%),
        linear-gradient(180deg, #07224b 0%, #04132e 38%, #020817 100%);
      overflow: hidden;
      z-index: 5;
      pointer-events: none;
    }

    /* Mirrored Water Reflection of the Rising Emblem */
    .emblem-reflection {
      position: absolute;
      left: 50%;
      top: -12px;
      width: 126px;
      height: 126px;
      margin-left: -63px;
      border-radius: 28px;
      overflow: hidden;
      transform: scaleY(-0.78) scaleX(1.06);
      opacity: 0;
      filter: blur(5px) brightness(0.95) saturate(1.3);
      -webkit-mask-image: linear-gradient(180deg, rgba(0,0,0,0.62) 0%, rgba(0,0,0,0.18) 52%, transparent 92%);
      mask-image: linear-gradient(180deg, rgba(0,0,0,0.62) 0%, rgba(0,0,0,0.18) 52%, transparent 92%);
      animation:
        reflectionFadeIn 1.55s cubic-bezier(0.16, 1, 0.3, 1) 0.2s forwards,
        reflectionWave 2.4s ease-in-out 1.4s infinite alternate;
    }
    .emblem-reflection img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    /* Moonlight Shimmer Bands on the Sea */
    .water-shimmer {
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      border-radius: 999px;
      background: linear-gradient(90deg, transparent, rgba(254, 240, 138, 0.62), rgba(186, 230, 253, 0.72), transparent);
      filter: blur(1.4px);
      animation: waveShimmer 2.4s ease-in-out infinite alternate;
    }
    .ws-1 { top: 10px; width: 170px; height: 3px; opacity: 0.75; animation-delay: 0s; }
    .ws-2 { top: 26px; width: 220px; height: 2.5px; opacity: 0.55; animation-delay: 0.35s; }
    .ws-3 { top: 46px; width: 145px; height: 2px; opacity: 0.42; animation-delay: 0.7s; }
    .ws-4 { top: 70px; width: 190px; height: 2px; opacity: 0.28; animation-delay: 1.05s; }
    .ws-5 { top: 98px; width: 110px; height: 1.6px; opacity: 0.18; animation-delay: 1.35s; }

    /* Gentle Ocean Wave Drift Overlay */
    .ocean-waves {
      position: absolute;
      inset: 0;
      background: repeating-linear-gradient(
        180deg,
        rgba(125, 211, 252, 0.05) 0px,
        rgba(125, 211, 252, 0.05) 2px,
        transparent 2px,
        transparent 14px
      );
      animation: oceanDrift 3.6s linear infinite;
      opacity: 0.7;
    }

    @keyframes starTwinkle {
      0% { opacity: 0.55; }
      100% { opacity: 1; }
    }
    @keyframes moonAscend {
      0%   { transform: translateY(96px) scale(0.5); opacity: 0; }
      60%  { opacity: 0.92; }
      100% { transform: translateY(-38px) scale(1.04); opacity: 0.95; }
    }
    @keyframes moonOrbRise {
      0%   { transform: translateY(112px) scale(0.65); opacity: 0; }
      100% { transform: translateY(-56px) scale(0.96); opacity: 0.52; }
    }
    @keyframes emblemOceanRise {
      0%   { transform: translateY(128px) scale(0.74); opacity: 0.05; }
      55%  { opacity: 1; }
      100% { transform: translateY(-28px) scale(1); opacity: 1; }
    }
    @keyframes emblemFloatGlow {
      0%, 100% { transform: translateY(-28px) scale(1); filter: brightness(1.02); }
      50%      { transform: translateY(-36px) scale(1.03); filter: brightness(1.16); }
    }
    @keyframes coronaSpin {
      from { transform: rotate(0deg); }
      to   { transform: rotate(360deg); }
    }
    @keyframes diamondSheen {
      0%   { transform: translateX(-145%) rotate(8deg); }
      55%  { transform: translateX(145%) rotate(8deg); }
      100% { transform: translateX(145%) rotate(8deg); }
    }
    @keyframes sparkleBurst {
      0%, 100% { opacity: 0; transform: scale(0.35) rotate(0deg); }
      45%      { opacity: 1; transform: scale(1.15) rotate(45deg); }
      70%      { opacity: 0.25; transform: scale(0.7) rotate(90deg); }
    }
    @keyframes horizonPulse {
      0%   { opacity: 0.72; width: min(76vw, 370px); }
      100% { opacity: 1; width: min(90vw, 480px); }
    }
    @keyframes waterBreakRipple {
      0%   { transform: scale(0.45); opacity: 0.92; }
      100% { transform: scale(2.55); opacity: 0; }
    }
    @keyframes reflectionFadeIn {
      0%   { opacity: 0; transform: translateY(-26px) scaleY(-0.55) scaleX(0.9); }
      100% { opacity: 0.56; transform: translateY(4px) scaleY(-0.78) scaleX(1.06); }
    }
    @keyframes reflectionWave {
      0%   { transform: translateY(4px) scaleY(-0.76) scaleX(1.04) skewX(-2deg); }
      100% { transform: translateY(7px) scaleY(-0.82) scaleX(1.1) skewX(2deg); }
    }
    @keyframes waveShimmer {
      0%   { transform: translateX(-54%) scaleX(0.86); opacity: 0.32; }
      100% { transform: translateX(-46%) scaleX(1.14); opacity: 0.85; }
    }
    @keyframes oceanDrift {
      from { background-position: 0 0; }
      to   { background-position: 0 28px; }
    }
  </style>
</head>
<body>
  <div class="saytara-ocean-stage" id="mgOceanStage" aria-busy="true">
    <div class="sky-stars"></div>
    <div class="moon-halo"></div>
    <div class="moon-orb"></div>

    <div class="emblem-sky-clip">
      <div class="saytara-emblem-wrap">
        <div class="emblem-corona"></div>
        <div class="emblem-core">
          <img src="./assets/alsaytara-glow-512.png" alt="السيطرة" decoding="async" fetchpriority="high">
        </div>
        <span class="sparkle-star sp-1"></span>
        <span class="sparkle-star sp-2"></span>
        <span class="sparkle-star sp-3"></span>
        <span class="sparkle-star sp-4"></span>
      </div>
    </div>

    <div class="horizon-glint"></div>
    <div class="water-ripple-ring"></div>
    <div class="water-ripple-ring r2"></div>

    <div class="ocean-surface">
      <div class="emblem-reflection">
        <img src="./assets/alsaytara-glow-512.png" alt="" aria-hidden="true">
      </div>
      <div class="water-shimmer ws-1"></div>
      <div class="water-shimmer ws-2"></div>
      <div class="water-shimmer ws-3"></div>
      <div class="water-shimmer ws-4"></div>
      <div class="water-shimmer ws-5"></div>
      <div class="ocean-waves"></div>
    </div>
  </div>

  <script>
    (async function () {
      const startedAt = Date.now();
      const MIN_SHOW_MS = 1650;
      const MAX_WAIT_MS = 2900;
      let redirected = false;

      const isDesktopBrowser = Boolean(
        window.matchMedia && window.matchMedia('(min-width: 1024px)').matches &&
        !/Mobi|Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '')
      );
      const targetUrl = isDesktopBrowser
        ? ('magaiees_unified_dashboard.php?_fresh=v225_' + Date.now())
        : ('mobile-dashboard.php?force_mobile=1&_fresh=v225_' + Date.now());

      const finish = function () {
        if (redirected) return;
        redirected = true;
        try { localStorage.setItem('mg_ui_cache_ver', 'v225'); } catch (_) {}
        const stage = document.getElementById('mgOceanStage');
        if (stage) stage.classList.add('is-fading-out');
        setTimeout(function () {
          window.location.replace(targetUrl);
        }, 320);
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
          await navigator.serviceWorker.register('./sw-live.php?v=2027_01_01_v225', { scope: './', updateViaCache: 'none' });
        }
      } catch (_) {}

      const elapsed = Date.now() - startedAt;
      const remain = Math.max(0, MIN_SHOW_MS - elapsed);
      clearTimeout(hardCapTimer);
      setTimeout(finish, remain);
    })();
  </script>
</body>
</html>
