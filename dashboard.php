<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

/**
 * ═════════════════════════════════════════════════════════════════════
 * 🌐 ELSAJANA ERP 2026 - UNIFIED PWA SMART ROUTER (الرابط الموحد الذكي)
 * ═════════════════════════════════════════════════════════════════════
 * Single Canonical Web Link & PWA Gateway:
 * - Desktop/Laptop (Screen width >= 1024px): Renders Full-Scale ERP Layout
 * - Mobile/Tablet (Screen width < 1024px): Serves Ultra-Fast Pocket Dashboard
 * - PWA Ready: Manifest v3, Standalone Mode, Offline Service Worker
 * - Manual Overrides: ?force_desktop=1 | ?force_mobile=1
 */

require_once __DIR__ . '/includes/sovereign_device_router.php';
mg_emit_device_client_hints();

$forceDesktop = isset($_GET['force_desktop']) && $_GET['force_desktop'] === '1';
$forceMobile = isset($_GET['force_mobile']) && $_GET['force_mobile'] === '1';
$autoDevice = isset($_GET['auto_device']) && $_GET['auto_device'] === '1';

// Preserve incoming query parameters cleanly
$cleanQs = mg_build_clean_query([], ['auto_device']);

// 1. Explicit 1-tap switch persists choice permanently (until user explicitly switches back)
if ($forceDesktop) {
    mg_set_session_ui_mode('desktop');
    header("Location: magaiees_unified_dashboard.php{$cleanQs}");
    exit;
}

if ($forceMobile) {
    mg_set_session_ui_mode('mobile');
    header("Location: mobile-dashboard.php{$cleanQs}");
    exit;
}

if ($autoDevice) {
    mg_set_session_ui_mode('');
}

// 2. Honor permanently saved user preference FIRST; auto-detect hardware only when no choice is stored
$savedMode = mg_get_session_ui_mode();
if ($savedMode === 'desktop') {
    $deskQs = mg_build_clean_query([], ['auto_device', 'force_desktop', 'force_mobile']);
    header("Location: magaiees_unified_dashboard.php{$deskQs}");
    exit;
}
if ($savedMode === 'mobile') {
    $mobQs = mg_build_clean_query([], ['auto_device', 'force_desktop', 'force_mobile']);
    header("Location: mobile-dashboard.php{$mobQs}");
    exit;
}

$deviceClass = mg_detect_device_class();

if ($deviceClass === 'tablet') {
    $tabQs = mg_build_clean_query(['device' => 'tablet'], ['auto_device', 'force_desktop', 'force_mobile']);
    header("Location: mobile-dashboard.php{$tabQs}");
    exit;
}

if ($deviceClass === 'mobile') {
    $mobQs = mg_build_clean_query([], ['auto_device', 'force_desktop', 'force_mobile']);
    header("Location: mobile-dashboard.php{$mobQs}");
    exit;
}

if ($deviceClass === 'desktop' && !empty($_SERVER['HTTP_USER_AGENT'])) {
    $deskQs = mg_build_clean_query([], ['auto_device', 'force_desktop', 'force_mobile']);
    header("Location: magaiees_unified_dashboard.php{$deskQs}");
    exit;
}

// 3. Client-Side 0ms Dynamic Viewport Fallback (Handles Unknown UAs & Hybrid Devices)
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    
    <!-- PWA & Standalone Native Configuration -->
    <link rel="manifest" href="manifest-live.php?v=2027_24k_v13">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="السيطرة ERP">
    <link rel="apple-touch-icon" href="assets/apple-touch-icon.png?v=2026_m_v6">
    <link rel="icon" type="image/svg+xml" href="assets/icon.svg?v=2026_m_v6">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/icon-192.png?v=2026_m_v6">
    <link rel="icon" type="image/png" sizes="256x256" href="assets/icon-256.png?v=2026_m_v6">
    <link rel="icon" type="image/png" sizes="384x384" href="assets/icon-384.png?v=2026_m_v6">
    <link rel="icon" type="image/png" sizes="512x512" href="assets/icon-512.png?v=2026_m_v6">
    <link rel="icon" type="image/x-icon" href="favicon.ico?v=2026_m_v6">
    <link rel="shortcut icon" href="assets/favicon.ico?v=2026_m_v6">
    <meta name="theme-color" content="#0F172A">

    <title>السيطرة ERP (AL-SAYTARA) | جاري التحويل للواجهة المثالية...</title>
    
    <script>
    (function() {
        var width = window.innerWidth || document.documentElement.clientWidth || screen.width;
        var height = window.innerHeight || document.documentElement.clientHeight || screen.height;
        var ua = navigator.userAgent || '';
        var isTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0) || (navigator.msMaxTouchPoints > 0);
        
        var isAppleTablet = /iPad/i.test(ua) || (isTouch && /Macintosh/i.test(ua));
        var isAndroidTablet = (/Android/i.test(ua) && !/Mobile/i.test(ua)) || /Tablet/i.test(ua);
        var isTouchTabletSize = isTouch && (Math.min(width, height) >= 600 && Math.max(width, height) <= 1366);
        var isTablet = isAppleTablet || isAndroidTablet || (isTouch && isTouchTabletSize && !/iPhone|Mobile/i.test(ua));
        
        var isLaptop = !isTouch && (/Windows NT|Macintosh|X11; Linux x86_64|CrOS/i.test(ua) || width >= 1024);

        var params = new URLSearchParams(window.location.search);
        var qs = window.location.search;
        var savedPref = '';
        try {
            localStorage.removeItem('magaiees_view_preference');
            document.cookie = 'magaiees_view_preference=; path=/; max-age=0; SameSite=Lax';
            if (params.get('auto_device') === '1') {
                localStorage.removeItem('mg_ui_mode_pref');
                document.cookie = 'mg_session_ui_mode=; path=/; max-age=0; SameSite=Lax';
            } else {
                var cm = document.cookie.match(/(?:^|;\s*)mg_session_ui_mode=(desktop|mobile)(?:;|$)/);
                savedPref = (cm ? cm[1] : '') || localStorage.getItem('mg_ui_mode_pref') || '';
            }
        } catch(_) {}

        if (params.get('force_desktop') === '1' || savedPref === 'desktop') {
            document.cookie = 'mg_session_ui_mode=desktop; path=/; max-age=31536000; SameSite=Lax';
            try { localStorage.setItem('mg_ui_mode_pref', 'desktop'); sessionStorage.setItem('mg_session_ui_mode', 'desktop'); } catch(_) {}
            window.location.replace('magaiees_unified_dashboard.php' + qs);
        } else if (params.get('force_mobile') === '1' || savedPref === 'mobile') {
            document.cookie = 'mg_session_ui_mode=mobile; path=/; max-age=31536000; SameSite=Lax';
            try { localStorage.setItem('mg_ui_mode_pref', 'mobile'); sessionStorage.setItem('mg_session_ui_mode', 'mobile'); } catch(_) {}
            window.location.replace('mobile-dashboard.php' + qs);
        } else if (isTablet) {
            window.location.replace('mobile-dashboard.php?device=tablet' + (qs ? '&' + qs.replace(/^\?/, '') : ''));
        } else if (isLaptop) {
            window.location.replace('magaiees_unified_dashboard.php' + qs);
        } else {
            window.location.replace('mobile-dashboard.php' + qs);
        }
    })();
    </script>
    
    <noscript>
        <meta http-equiv="refresh" content="0;url=magaiees_unified_dashboard.php">
    </noscript>

    <style>
        body {
            background: #000000;
            color: #38bdf8;
            font-family: system-ui, -apple-system, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
            overflow: hidden;
        }
        .gateway-card {
            text-align: center;
            padding: 30px 24px;
            background: #0f172a;
            border: 1.5px solid rgba(56, 189, 248, 0.3);
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.8);
            max-width: 320px;
        }
        .gateway-logo {
            width: 56px;
            height: 56px;
            margin: 0 auto 16px;
            border-radius: 14px;
            background: linear-gradient(135deg, #0ea5e9, #10b981);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: #fff;
            box-shadow: 0 0 25px rgba(14, 165, 233, 0.4);
        }
        .spinner {
            width: 32px;
            height: 32px;
            border: 3px solid rgba(56, 189, 248, 0.2);
            border-top-color: #38bdf8;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 14px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
    <style id="global-zero-lag-css">.ambient-bg,.ambient-bg .orb,.preset-ribbon-btn::after,.preset-btn::after,.btn-action-hero::after,.btn-run::after,.action-tab.active::before,.sticky-footer::before{display:none!important;content:none!important}*,*::before,*::after{backdrop-filter:none!important;-webkit-backdrop-filter:none!important;animation:none!important}button,a,input,select,[role="button"]{touch-action:manipulation;-webkit-tap-highlight-color:transparent}button,.btn,.modern-btn,.preset-ribbon-btn,.preset-btn,.btn-action-hero,.btn-run,.action-tab,.fin-card,.pos-grid tbody tr{transition:background-color .08s ease,border-color .08s ease,opacity .08s ease!important}button:hover,.btn:hover,.modern-btn:hover,.preset-ribbon-btn:hover,.preset-btn:hover,.btn-action-hero:hover,.del-btn:hover,.modal-close:hover{transform:none!important}</style>
    <link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=2027_gold_v3">
    <script src="js/lang.js?v=2027"></script>
</head>
<body>
    <div class="gateway-card">
        <div class="gateway-logo">⚡</div>
        <div class="spinner"></div>
        <strong style="display:block; font-size:1rem; color:#fff; margin-bottom:6px;">السيطرة ERP الذكي</strong>
        <span style="font-size:0.8rem; color:rgba(255,255,255,0.7);">جاري فحص دقة الشاشة وتوجيهك فوراً...</span>
    </div>
<script>(function(){var l=0;window.loadMagaiesSmartGuide=function(c){if(l){if(c)c();return;}l=1;var s=document.createElement('script');s.src='js/magaies-smart-guide.js?v=<?= @filemtime(__DIR__."/js/magaies-smart-guide.js")?:2027 ?>';s.onload=function(){if(c)c();};document.body.appendChild(s);};window.addEventListener('keydown',function(e){if(e.key==='F1'){e.preventDefault();window.loadMagaiesSmartGuide();}});})();</script>
<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh)(?:;|$)/),lg=localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar';if(lg!=='ar'){document.documentElement.setAttribute('dir','ltr');document.documentElement.setAttribute('lang',lg);var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v6_oxford';document.head.appendChild(s);}})();</script>
</body>
</html>
