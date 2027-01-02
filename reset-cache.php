<?php
/**
 * AL-SAYTARA ERP 2027 — Instant Zero-Lag Silent Cache & Service Worker Cleaner (v235)
 * Visual: Static, razor-sharp HiDPI/4K 24K Golden Al-Saytara Icon (ZERO canvas, ZERO animations, ZERO blur, ZERO CPU/GPU drain).
 * Redirects immediately the millisecond caches & service worker finish refreshing — zero artificial wait.
 */
@ini_set('display_errors', '0');
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Clear-Site-Data: "cache"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
    @setcookie('mg_csd_v235', '1', time() + 31536000, '/');
}

// Inline Base64 of the full-resolution crisp 512x512 24K Golden Al-Saytara Icon (0ms static render, zero glare)
$inlineLogoUri = './assets/logo_obsidian_24k.png?v=24k_v6';
foreach ([__DIR__ . '/assets/logo_obsidian_24k.png', __DIR__ . '/assets/logo_obsidian_24k_192.png'] as $candLogo) {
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
  <meta name="theme-color" content="#050811">
  <title>السيطرة</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html, body {
      width: 100%;
      height: 100%;
      overflow: hidden;
      background: #050811;
      -webkit-user-select: none;
      user-select: none;
    }
    .saytara-static-stage {
      position: fixed;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #050811;
    }
    .saytara-static-emblem {
      width: clamp(132px, 34vw, 220px);
      height: clamp(132px, 34vw, 220px);
      object-fit: contain;
      display: block;
      image-rendering: -webkit-optimize-contrast;
      image-rendering: high-quality;
    }
  </style>
</head>
<body>
  <div class="saytara-static-stage" id="mgStaticStage" aria-busy="true">
    <img class="saytara-static-emblem" src="<?php echo htmlspecialchars($inlineLogoUri, ENT_QUOTES, 'UTF-8'); ?>" alt="السيطرة" decoding="sync" fetchpriority="high" />
  </div>

  <script>
    (function () {
      if (/[?&]preview=1\b/i.test(window.location.search || '')) return;

      (async function runInstantClean() {
        const MAX_WAIT_MS = 1200;
        let redirected = false;

        const isDesktopBrowser = Boolean(
          window.matchMedia && window.matchMedia('(min-width: 1024px)').matches &&
          !/Mobi|Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '')
        );
        const targetUrl = isDesktopBrowser
          ? ('magaiees_unified_dashboard.php?_fresh=v235_' + Date.now())
          : ('mobile-dashboard.php?force_mobile=1&_fresh=v235_' + Date.now());

        const finish = function () {
          if (redirected) return;
          redirected = true;
          try { localStorage.setItem('mg_ui_cache_ver', 'v235'); localStorage.removeItem('saytara_pwa_installed_v4'); } catch (_) {}
          window.location.replace(targetUrl);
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
            await navigator.serviceWorker.register('./sw-live.php?v=2027_01_01_v235', { scope: './', updateViaCache: 'none' });
          }
        } catch (_) {}

        clearTimeout(hardCapTimer);
        finish();
      })();
    })();
  </script>
</body>
</html>
