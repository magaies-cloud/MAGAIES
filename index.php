<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

if (file_exists(__DIR__ . '/api/tenant_subdomain_guard.php')) {
    require_once __DIR__ . '/api/tenant_subdomain_guard.php';
    $__idxHostSub = magaiesExtractTenantSubdomainFromHost();
    if ($__idxHostSub !== '') {
        if (!defined('ALLOW_OFFLINE_DB_FALLBACK')) { define('ALLOW_OFFLINE_DB_FALLBACK', true); }
        $__idxPdo = null;
        if (!in_array($__idxHostSub, magaiesGetRetiredSubdomains(), true) && file_exists(__DIR__ . '/db_bridge.php')) {
            require_once __DIR__ . '/db_bridge.php';
            $__idxPdo = function_exists('getDBConnection') ? getDBConnection() : null;
        }
        magaiesEnforceActiveSubdomain($__idxPdo);
    }
}

$qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';

if (isset($_GET['logout']) || isset($_GET['login']) || isset($_GET['force_login'])) {
    if (isset($_GET['logout'])) {
        @setcookie('session_active', '', time() - 3600, '/');
        @setcookie('saas_token', '', time() - 3600, '/');
        @setcookie('authToken', '', time() - 3600, '/');
        @setcookie('mg_device_auth', '', time() - 3600, '/');
        @setcookie('currentTenantId', '', time() - 3600, '/');
        @setcookie('currentSubdomain', '', time() - 3600, '/');
    }
    header("Location: login.php{$qs}");
    exit;
}

if (isset($_GET['voucher']) || (isset($_GET['screen']) && $_GET['screen'] === 'voucher') || (isset($_GET['page']) && $_GET['page'] === 'voucher')) {
    header("Location: mobile-voucher.php{$qs}");
    exit;
}

$reqSubdomain = strtolower(trim((string)($_GET['tenant'] ?? $_GET['subdomain'] ?? '')));
if ($reqSubdomain === '') {
    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    if ($host !== '' && !preg_match('/^[0-9.]+$/', $host) && $host !== 'localhost') {
        $parts = explode('.', $host);
        if (substr($host, -10) === '.localhost' && count($parts) >= 2 && $parts[0] !== 'www') {
            $reqSubdomain = $parts[0];
        } elseif (count($parts) > 2 && $parts[0] !== 'www') {
            $reqSubdomain = $parts[0];
        }
    }
}

if ($reqSubdomain !== '' && !in_array($reqSubdomain, ['www', 'app', 'portal'], true) && !isset($_GET['landing'])) {
    header("Location: login.php{$qs}");
    exit;
}

// Sovereign Dynamic Main-Link Router: honors saved permanent user choice FIRST, auto-detects device if unset
if (!isset($_GET['landing']) && file_exists(__DIR__ . '/includes/sovereign_device_router.php')) {
    require_once __DIR__ . '/includes/sovereign_device_router.php';
    mg_emit_device_client_hints();
    if (mg_is_authenticated_cookie_present()) {
        $resolvedMode = mg_resolve_target_ui_mode();
        $target = ($resolvedMode === 'mobile') ? 'mobile-dashboard.php' : 'magaiees_unified_dashboard.php';
        header("Location: {$target}{$qs}");
        exit;
    }
}

$page_title = 'السيطرة ERP — رصدٌ دقيق لأصغر التفاصيل، وسيطرةٌ كاملة على حسابات شركتك';
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <script>window.addEventListener('beforeinstallprompt',function(e){e.preventDefault();window.__magaiesDeferredPwaPrompt=e;});</script>
    <link rel="manifest" href="manifest-live.php?v=2027_24k_v13">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="السيطرة">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/logo_obsidian_24k_192.png?v=2027_24k_v13">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/logo_obsidian_24k_192.png?v=2027_24k_v13">
    <link rel="icon" type="image/png" sizes="256x256" href="assets/logo_obsidian_24k_256.png?v=2027_24k_v13">
    <link rel="icon" type="image/png" sizes="512x512" href="assets/logo_obsidian_24k.png?v=2027_24k_v13">
    <link rel="icon" type="image/x-icon" href="assets/logo_obsidian_24k.ico?v=2027_24k_v13">
    <link rel="shortcut icon" href="assets/logo_obsidian_24k.ico?v=2027_24k_v13">
    <meta name="theme-color" content="#000000">
    <script src="js/saytara-auto-install-2027.js?v=2027_01_01_v231c" defer></script>
    <title><?php echo $page_title; ?></title>
    <style>
        :root {
            --bg-color: #030816;
            --bg-secondary: #071128;
            --surface-color: rgba(13, 24, 48, 0.78);
            --primary-accent: #38bdf8;
            --primary-deep: #0284c7;
            --secondary-accent: #a855f7;
            --gold-accent: #fbbf24;
            --gold-deep: #f59e0b;
            --emerald-accent: #10b981;
            --rose-accent: #fb7185;
            --text-primary: #f8fafc;
            --text-secondary: #cbd5e1;
            --glass-border: rgba(148, 163, 184, 0.18);
            --success-color: #10b981;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Tajawal', sans-serif; }
        html { scroll-behavior: smooth; }

        body {
            background-color: var(--bg-color);
            color: var(--text-primary);
            overflow-x: hidden;
            background-image:
                radial-gradient(circle at 12% 10%, rgba(56, 189, 248, 0.18), transparent 40%),
                radial-gradient(circle at 86% 16%, rgba(168, 85, 247, 0.17), transparent 42%),
                radial-gradient(circle at 50% 55%, rgba(16, 185, 129, 0.10), transparent 46%),
                radial-gradient(circle at 82% 88%, rgba(251, 191, 36, 0.13), transparent 40%);
            background-attachment: fixed;
        }

        /* Ambient Kinetic Orbs (GPU-Composited 60fps) */
        .aurora-canvas {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: -1;
            overflow: hidden;
        }
        .aurora-canvas::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(56, 189, 248, 0.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(56, 189, 248, 0.035) 1px, transparent 1px);
            background-size: 64px 64px;
            mask-image: radial-gradient(circle at 50% 30%, black 35%, transparent 88%);
            -webkit-mask-image: radial-gradient(circle at 50% 30%, black 35%, transparent 88%);
        }
        .aurora-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(14px);
            opacity: 0.34;
            will-change: transform;
            animation: auroraFloat 16s ease-in-out infinite alternate;
        }
        .aurora-orb.orb-cyan { width: 540px; height: 540px; background: radial-gradient(circle, #38bdf8 0%, #0284c7 65%, transparent 100%); top: -140px; right: -110px; }
        .aurora-orb.orb-violet { width: 500px; height: 500px; background: radial-gradient(circle, #a855f7 0%, #6366f1 65%, transparent 100%); bottom: -150px; left: -110px; animation-delay: -5s; animation-duration: 19s; }
        .aurora-orb.orb-gold { width: 420px; height: 420px; background: radial-gradient(circle, #fbbf24 0%, #ea580c 60%, transparent 100%); top: 38%; left: 36%; opacity: 0.18; animation-delay: -9s; animation-duration: 21s; }
        .aurora-orb.orb-emerald { width: 380px; height: 380px; background: radial-gradient(circle, #34d399 0%, #059669 65%, transparent 100%); top: 62%; right: 8%; opacity: 0.20; animation-delay: -12s; animation-duration: 18s; }

        @keyframes auroraFloat {
            0% { transform: translate3d(0, 0, 0) scale(1); }
            50% { transform: translate3d(-42px, 28px, 0) scale(1.09); }
            100% { transform: translate3d(32px, -34px, 0) scale(0.95); }
        }
        @keyframes heroFadeUp {
            from { opacity: 0; transform: translate3d(0, 26px, 0); }
            to { opacity: 1; transform: translate3d(0, 0, 0); }
        }
        @keyframes gradientFlow {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        @keyframes btnShineSweep {
            0% { transform: translateX(140%) skewX(-22deg); }
            35%, 100% { transform: translateX(-220%) skewX(-22deg); }
        }
        @keyframes iconPedestalFloat {
            0%, 100% { transform: translate3d(0, 0, 0) rotateX(10deg) rotateY(-10deg); }
            50% { transform: translate3d(0, -8px, 0) rotateX(-4deg) rotateY(8deg); }
        }
        @keyframes iconHaloPulse {
            0%, 100% { opacity: 0.55; transform: scale(0.96); }
            50% { opacity: 0.95; transform: scale(1.08); }
        }
        @keyframes orbitSpinFast {
            0% { transform: rotateX(68deg) rotateZ(0deg); }
            100% { transform: rotateX(68deg) rotateZ(360deg); }
        }
        @keyframes iconSweepGlint {
            0% { transform: translateX(130%) rotate(25deg); opacity: 0; }
            20% { opacity: 0.65; }
            45%, 100% { transform: translateX(-160%) rotate(25deg); opacity: 0; }
        }
        @keyframes radarRipple {
            0% { transform: scale(1); opacity: 0.8; }
            100% { transform: scale(2.6); opacity: 0; }
        }

        /* Scroll-Reveal Choreography */
        .reveal-item {
            opacity: 0;
            transform: translate3d(0, 28px, 0);
            transition: opacity 0.65s cubic-bezier(0.16, 1, 0.3, 1), transform 0.65s cubic-bezier(0.16, 1, 0.3, 1);
            will-change: opacity, transform;
        }
        .reveal-item.is-visible {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }

        /* Full-Bleed Top Executive Ads & Featured Partners Banner */
        .ads-banner-shell {
            width: 100%;
            margin: 0;
            padding: 0;
            display: none;
            position: relative;
            z-index: 950;
            background: #020617;
            border-bottom: 1px solid rgba(56, 189, 248, 0.32);
            box-shadow: 0 14px 36px rgba(0, 0, 0, 0.55);
        }
        .ads-banner-overlay-bar {
            position: absolute;
            top: 14px;
            right: 20px;
            left: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 10;
            pointer-events: none;
        }
        .ads-banner-title {
            pointer-events: auto;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.82rem;
            font-weight: 800;
            color: #fde047;
            background: rgba(2, 6, 23, 0.78);
            /* gpu-opt */
            /* gpu-opt */
            border: 1px solid rgba(250, 204, 21, 0.4);
            padding: 5px 14px;
            border-radius: 999px;
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.5);
        }
        .ads-dots {
            pointer-events: auto;
            display: flex;
            gap: 6px;
            align-items: center;
            background: rgba(2, 6, 23, 0.65);
            /* gpu-opt */
            padding: 6px 10px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .ads-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.35);
            cursor: pointer;
            transition: transform 0.3s ease, opacity 0.3s ease, background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
        }
        .ads-dot.active {
            width: 26px;
            background: linear-gradient(90deg, #38bdf8, #f59e0b);
            box-shadow: 0 0 12px rgba(56, 189, 248, 0.75);
        }
        .ads-banner {
            width: 100%;
            min-height: 175px;
            max-height: 360px;
            aspect-ratio: 10 / 1;
            position: relative;
            overflow: hidden;
            display: none;
            border-radius: 0;
            background: linear-gradient(135deg, #0b132b, #020617);
            z-index: 900;
        }
        .ad-slide {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transform: scale(1.03);
            transition: opacity 0.9s ease-in-out, transform 1.2s ease;
            display: block;
        }
        .ad-slide.active {
            opacity: 1;
            transform: scale(1);
            z-index: 2;
        }
        .ad-badge {
            position: absolute;
            bottom: 14px;
            right: 20px;
            background: rgba(2, 6, 23, 0.85);
            /* gpu-opt */
            color: #f8fafc;
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 0.86rem;
            font-weight: 800;
            border: 1px solid rgba(56, 189, 248, 0.45);
            z-index: 5;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.55);
        }
        .ad-badge::before {
            content: '★';
            color: #fbbf24;
        }
        .ad-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            display: block;
            image-rendering: -webkit-optimize-contrast;
        }

        /* Executive Promotional Highlights Showcase (Replaces Top Scrolling Ticker) */
        .exec-promo-showcase {
            max-width: 1380px;
            margin: 0 auto 30px;
            padding: 0 5%;
            position: relative;
            z-index: 12;
        }
        .exec-promo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(275px, 1fr));
            gap: 18px;
            padding: 18px;
            border-radius: 26px;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.85), rgba(7, 13, 30, 0.92));
            border: 1px solid rgba(56, 189, 248, 0.22);
            box-shadow: 0 22px 50px rgba(0, 0, 0, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.08);
            /* gpu-opt */
        }
        .exec-promo-card {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 18px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.025);
            border: 1px solid rgba(255, 255, 255, 0.07);
            transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.35s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.35s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.35s cubic-bezier(0.16, 1, 0.3, 1), color 0.35s cubic-bezier(0.16, 1, 0.3, 1);
            text-align: right;
            position: relative;
            overflow: hidden;
        }
        .exec-promo-card:hover {
            transform: translateY(-4px);
            background: rgba(56, 189, 248, 0.06);
            border-color: rgba(56, 189, 248, 0.35);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35);
        }
        .exec-promo-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            position: relative;
            overflow: hidden;
            border: 1.5px solid rgba(255, 255, 255, 0.45);
            background: var(--ep-bg, linear-gradient(135deg, #38bdf8, #0284c7));
            box-shadow: 0 12px 28px var(--ep-glow, rgba(56, 189, 248, 0.55)), inset 0 2px 4px rgba(255, 255, 255, 0.65);
            transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.35s ease;
        }
        .exec-promo-icon::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -20%;
            width: 45%;
            height: 200%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.55), transparent);
            animation: iconSweepGlint 5.5s ease-in-out infinite;
            pointer-events: none;
        }
        .exec-promo-card:hover .exec-promo-icon {
            transform: translateY(-4px) scale(1.1) rotate(-4deg);
            box-shadow: 0 16px 36px var(--ep-glow, rgba(56, 189, 248, 0.78)), inset 0 2px 6px rgba(255, 255, 255, 0.8);
        }
        .exec-promo-tag {
            display: inline-block;
            font-size: 0.7rem;
            font-weight: 800;
            padding: 2px 9px;
            border-radius: 999px;
            margin-bottom: 4px;
            background: rgba(56, 189, 248, 0.14);
            color: #7dd3fc;
            border: 1px solid rgba(56, 189, 248, 0.28);
        }
        .exec-promo-text {
            font-size: 0.9rem;
            font-weight: 700;
            color: #f1f5f9;
            line-height: 1.5;
        }

        /* Glass Panel & Navbar */
        .glass-panel {
            background: var(--surface-color);
            /* gpu-opt */
            /* gpu-opt */
            border: 1px solid var(--glass-border);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.25);
        }

        nav {
            position: sticky;
            top: 0;
            width: 100%;
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 5%;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            transition: transform 0.35s ease, opacity 0.35s ease, background-color 0.35s ease, border-color 0.35s ease, color 0.35s ease;
        }
        .logo {
            font-size: 1.7rem;
            font-weight: 900;
            display: flex;
            align-items: center;
            gap: 14px;
            color: #fff;
            text-decoration: none;
            letter-spacing: -0.5px;
        }
        .logo-3d-cube {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: linear-gradient(135deg, #38bdf8 0%, #2563eb 50%, #7c3aed 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            box-shadow:
                0 8px 22px rgba(56, 189, 248, 0.45),
                inset 0 2px 3px rgba(255, 255, 255, 0.55),
                inset 0 -3px 6px rgba(0, 0, 0, 0.35);
            transform: perspective(300px) rotateY(-8deg) rotateX(6deg);
            transition: transform 0.4s ease, box-shadow 0.4s ease;
        }
        .logo:hover .logo-3d-cube {
            transform: perspective(300px) rotateY(0deg) rotateX(0deg) scale(1.06);
            box-shadow: 0 12px 28px rgba(56, 189, 248, 0.65), inset 0 2px 4px rgba(255,255,255,0.7);
        }
        .logo-sub {
            display: block;
            font-size: 0.72rem;
            font-weight: 700;
            color: #38bdf8;
            letter-spacing: 1.5px;
            margin-top: -4px;
            font-family: 'Inter', sans-serif;
        }

        .nav-center-links {
            display: flex;
            align-items: center;
            gap: 28px;
        }
        .nav-center-links a {
            color: #cbd5e1;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.98rem;
            transition: color 0.25s, transform 0.25s;
            position: relative;
        }
        .nav-center-links a:hover {
            color: #38bdf8;
            transform: translateY(-1px);
        }

        .btn-nav {
            background: rgba(255, 255, 255, 0.06);
            color: #fff;
            padding: 0.68rem 1.6rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 800;
            border: 1px solid rgba(255, 255, 255, 0.14);
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.3s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.3s cubic-bezier(0.16, 1, 0.3, 1), color 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-nav.active {
            background: linear-gradient(135deg, #0ea5e9 0%, #2563eb 50%, #7c3aed 100%);
            border: 1px solid rgba(255, 255, 255, 0.25);
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.5), inset 0 1px 1px rgba(255, 255, 255, 0.4);
        }
        .btn-nav:hover {
            transform: translateY(-2px);
            border-color: #38bdf8;
            box-shadow: 0 8px 20px rgba(56, 189, 248, 0.25);
        }

        /* Hero Section */
        .hero {
            position: relative;
            min-height: 88vh;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 50px;
            padding: 65px 5% 60px;
            overflow: hidden;
        }
        .hero-bg-img {
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 70% 30%, rgba(56, 189, 248, 0.16) 0%, transparent 55%),
                radial-gradient(circle at 25% 70%, rgba(139, 92, 246, 0.15) 0%, transparent 55%);
            z-index: -1;
        }

        .hero-content {
            flex: 1.15;
            max-width: 680px;
            z-index: 2;
            text-align: right;
        }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 9px 22px;
            background: linear-gradient(90deg, rgba(251, 191, 36, 0.16), rgba(56, 189, 248, 0.16), rgba(16, 185, 129, 0.16));
            border: 1.5px solid rgba(251, 191, 36, 0.48);
            border-radius: 999px;
            color: #fde68a;
            font-weight: 800;
            margin-bottom: 22px;
            font-size: 0.94rem;
            box-shadow: 0 0 28px rgba(251, 191, 36, 0.22);
            animation: heroFadeUp 0.6s ease both, badgePulse 3.2s ease-in-out infinite alternate;
        }
        .hero-badge-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #34d399;
            box-shadow: 0 0 12px #34d399;
            position: relative;
            flex-shrink: 0;
        }
        .hero-badge-dot::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 2px solid #34d399;
            animation: radarRipple 2s ease-out infinite;
        }
        @keyframes badgePulse {
            0% { box-shadow: 0 0 16px rgba(251, 191, 36, 0.18), 0 0 6px rgba(56, 189, 248, 0.15); }
            100% { box-shadow: 0 0 32px rgba(56, 189, 248, 0.36), 0 0 18px rgba(251, 191, 36, 0.28); }
        }

        .hero h1 {
            font-size: 3.45rem;
            font-weight: 900;
            line-height: 1.24;
            margin-bottom: 20px;
            color: #ffffff;
            letter-spacing: -0.4px;
            text-shadow: 0 8px 32px rgba(2, 6, 23, 0.55);
            animation: heroFadeUp 0.75s 0.08s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .hero h1 .slogan-lead {
            display: block;
            color: #f8fafc;
        }
        .hero h1 .gradient-highlight {
            background: linear-gradient(120deg, #38bdf8 0%, #34d399 30%, #fbbf24 62%, #c084fc 85%, #38bdf8 100%);
            background-size: 240% 240%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
            animation: gradientFlow 6s ease infinite;
            filter: drop-shadow(0 4px 20px rgba(56, 189, 248, 0.28));
        }
        .hero-slogan-ribbon {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 8px 16px;
            margin-bottom: 18px;
            border-radius: 14px;
            background: linear-gradient(90deg, rgba(16, 185, 129, 0.14), rgba(56, 189, 248, 0.10));
            border-right: 3.5px solid #fbbf24;
            border-top: 1px solid rgba(251, 191, 36, 0.24);
            border-bottom: 1px solid rgba(56, 189, 248, 0.2);
            border-left: 1px solid rgba(56, 189, 248, 0.2);
            color: #e2e8f0;
            font-size: 0.96rem;
            font-weight: 800;
            animation: heroFadeUp 0.8s 0.16s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .hero p {
            font-size: 1.16rem;
            color: #cbd5e1;
            margin-bottom: 30px;
            line-height: 1.85;
            font-weight: 500;
            animation: heroFadeUp 0.85s 0.22s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        .hero-cta-group {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            align-items: center;
            margin-bottom: 34px;
            animation: heroFadeUp 0.9s 0.28s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0ea5e9 0%, #2563eb 42%, #0d9488 80%, #10b981 100%);
            background-size: 200% 200%;
            color: #fff;
            padding: 1.08rem 2.45rem;
            border-radius: 16px;
            text-decoration: none;
            font-weight: 900;
            font-size: 1.14rem;
            border: 1.5px solid rgba(251, 191, 36, 0.55);
            cursor: pointer;
            box-shadow: 0 14px 34px rgba(14, 165, 233, 0.42), 0 0 24px rgba(16, 185, 129, 0.24), inset 0 1px 2px rgba(255, 255, 255, 0.5);
            transition: transform 0.32s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.32s ease, filter 0.32s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            position: relative;
            overflow: hidden;
            animation: gradientFlow 7s ease infinite;
        }
        .btn-primary::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 45%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.42), transparent);
            animation: btnShineSweep 4.2s ease-in-out infinite;
            pointer-events: none;
        }
        .btn-primary:hover {
            transform: translateY(-4px) scale(1.03);
            box-shadow: 0 22px 46px rgba(14, 165, 233, 0.58), 0 0 32px rgba(251, 191, 36, 0.32);
            filter: brightness(1.08);
        }
        .btn-primary:hover svg {
            transform: translateX(-5px);
        }
        .btn-primary svg {
            transition: transform 0.28s ease;
        }

        .btn-secondary-hero {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.86), rgba(30, 41, 59, 0.72));
            color: #f8fafc;
            padding: 1.08rem 2rem;
            border-radius: 16px;
            text-decoration: none;
            font-weight: 800;
            font-size: 1.06rem;
            border: 1.5px solid rgba(56, 189, 248, 0.42);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 26px rgba(0, 0, 0, 0.32);
            transition: transform 0.3s ease, background-color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-secondary-hero:hover {
            background: rgba(56, 189, 248, 0.16);
            border-color: #fbbf24;
            transform: translateY(-3px);
            box-shadow: 0 14px 32px rgba(56, 189, 248, 0.28);
        }

        /* Hero Live Enterprise Metrics Bar */
        .hero-metrics-bar {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            padding: 16px;
            border-radius: 20px;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.82), rgba(7, 17, 40, 0.88));
            border: 1px solid rgba(56, 189, 248, 0.24);
            box-shadow: 0 14px 34px rgba(0, 0, 0, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.08);
            animation: heroFadeUp 0.95s 0.36s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .hero-metric-item {
            text-align: center;
            padding: 6px 8px;
            border-left: 1px solid rgba(148, 163, 184, 0.14);
            transition: transform 0.28s ease;
        }
        .hero-metric-item:hover { transform: translateY(-3px); }
        .hero-metric-item:last-child { border-left: none; }
        .hero-metric-num {
            font-family: 'Inter', sans-serif;
            font-size: 1.42rem;
            font-weight: 900;
            background: linear-gradient(135deg, #38bdf8, #34d399, #fbbf24);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: block;
        }
        .hero-metric-label {
            font-size: 0.8rem;
            color: #cbd5e1;
            font-weight: 700;
            margin-top: 3px;
            display: block;
        }

        /* 3D Interactive Dashboard Showcase */
        .hero-visual {
            flex: 1;
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 630px;
            margin: 0 auto;
            perspective: 1200px;
        }
        .dash-mockup {
            background: rgba(255, 255, 255, 0.96);
            /* gpu-opt */
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 24px;
            overflow: hidden;
            display: flex;
            height: 410px;
            direction: rtl;
            position: relative;
            transform: rotateY(-8deg) rotateX(4deg);
            transition: transform 0.55s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.55s ease;
            box-shadow:
                -25px 30px 65px rgba(0, 0, 0, 0.65),
                0 0 45px rgba(56, 189, 248, 0.22),
                inset 0 0 20px rgba(255, 255, 255, 0.7);
        }
        .hero-visual:hover .dash-mockup {
            transform: rotateY(0deg) rotateX(0deg) translateY(-6px);
            box-shadow:
                0 35px 75px rgba(0, 0, 0, 0.7),
                0 0 60px rgba(56, 189, 248, 0.35);
        }
        .dash-mockup::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 4px;
            background: linear-gradient(90deg, #38bdf8, #8b5cf6, #f59e0b, #10b981);
        }

        .dash-sidebar {
            width: 64px;
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
            padding: 20px 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
        }
        .dash-icon {
            width: 38px;
            height: 38px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            cursor: pointer;
            transition: transform 0.3s ease, opacity 0.3s ease, background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.25);
        }
        .dash-icon:hover, .dash-icon.active-3d {
            background: linear-gradient(135deg, #38bdf8, #6366f1);
            border-color: rgba(255,255,255,0.4);
            transform: translateY(-2px) scale(1.08);
            box-shadow: 0 8px 16px rgba(56, 189, 248, 0.4);
            color: #fff;
        }

        .dash-main {
            flex: 1;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            min-width: 0;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        }
        .dash-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(15, 23, 42, 0.08);
            padding-bottom: 12px;
        }
        .dash-user {
            width: 34px;
            height: 34px;
            background: linear-gradient(135deg, #38bdf8, #8b5cf6, #fbbf24);
            border-radius: 50%;
            box-shadow: 0 0 14px rgba(56, 189, 248, 0.55);
            animation: pulseGlow 2.4s ease-in-out infinite alternate;
        }

        .dash-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }
        .dash-stat-card {
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.07);
            border-radius: 16px;
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            gap: 5px;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.04);
            transition: transform 0.3s ease, opacity 0.3s ease, background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
        }
        .dash-stat-card:hover {
            border-color: #38bdf8;
            transform: translateY(-3px);
            box-shadow: 0 10px 22px rgba(56, 189, 248, 0.12);
        }
        .stat-label-text { font-size: 0.78rem; color: #475569; font-weight: 700; }
        .stat-value {
            font-size: 1.28rem;
            font-weight: 900;
            color: #0f172a;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .stat-change { font-size: 0.74rem; color: #10b981; font-weight: 800; }

        .dash-content-area {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 14px;
            flex: 1;
            min-height: 0;
        }
        .dash-chart-container {
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.07);
            border-radius: 16px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.04);
        }
        .dash-chart {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            flex: 1;
            height: 120px;
        }
        .chart-bar-wrapper { flex: 1; height: 100%; display: flex; align-items: flex-end; }
        .chart-bar {
            width: 100%;
            background: linear-gradient(0deg, #2563eb, #38bdf8, #8b5cf6);
            border-radius: 6px;
            transition: height 0.8s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 12px;
            box-shadow: 0 4px 12px rgba(56, 189, 248, 0.25);
        }

        .dash-ai-logs {
            background: #0f172a;
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 16px;
            padding: 14px;
            font-size: 0.76rem;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: inset 0 0 20px rgba(56, 189, 248, 0.08);
        }
        .logs-wrapper {
            display: flex;
            flex-direction: column;
            gap: 9px;
            overflow: hidden;
            flex: 1;
        }
        .log-line {
            color: #38bdf8;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-weight: 600;
            padding: 4px 8px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.04);
        }

        .dash-status-dot {
            width: 10px;
            height: 10px;
            background-color: var(--success-color);
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 12px var(--success-color);
            animation: statusPulse 1.5s ease-in-out infinite alternate;
        }

        /* 3D Floating Cards around Dashboard */
        .floating-card {
            position: absolute;
            background: linear-gradient(145deg, rgba(13, 24, 48, 0.94), rgba(5, 11, 26, 0.96));
            border: 1.5px solid rgba(56, 189, 248, 0.42);
            border-radius: 18px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 20px 44px rgba(0, 0, 0, 0.52), 0 0 26px rgba(56, 189, 248, 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.14);
            z-index: 10;
            pointer-events: none;
            will-change: transform;
        }
        .floating-3d-badge {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            border: 1.5px solid rgba(255, 255, 255, 0.48);
            box-shadow: inset 0 2px 4px rgba(255,255,255,0.6), 0 10px 22px rgba(0,0,0,0.4);
            flex-shrink: 0;
            position: relative;
            overflow: hidden;
        }
        .floating-3d-badge::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -20%;
            width: 45%;
            height: 200%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.55), transparent);
            animation: iconSweepGlint 4.8s ease-in-out infinite;
        }
        .card-left { bottom: 32px; right: -42px; border-color: rgba(192, 132, 252, 0.52); animation: floatLeft 4.4s ease-in-out infinite alternate; }
        .card-right { top: 52px; left: -42px; border-color: rgba(52, 211, 153, 0.52); animation: floatRight 4.8s ease-in-out infinite alternate; }
        .card-whatsapp { top: -26px; right: 32px; border-color: rgba(74, 222, 128, 0.52); animation: floatTop 5.2s ease-in-out infinite alternate; }
        .card-users { bottom: -24px; left: 22px; border-color: rgba(251, 191, 36, 0.52); animation: floatBottom 4.6s ease-in-out infinite alternate; }

        @keyframes floatLeft { 0% { transform: translateY(0px) scale(1); } 100% { transform: translateY(-12px) scale(1.03); } }
        @keyframes floatRight { 0% { transform: translateY(0px) scale(1); } 100% { transform: translateY(12px) scale(1.03); } }
        @keyframes floatTop { 0% { transform: translateX(0px) translateY(0px); } 100% { transform: translateX(8px) translateY(-10px); } }
        @keyframes floatBottom { 0% { transform: translateX(0px) translateY(0px); } 100% { transform: translateX(-8px) translateY(10px); } }
        @keyframes statusPulse { 0% { opacity: 0.5; box-shadow: 0 0 4px var(--success-color); } 100% { opacity: 1; box-shadow: 0 0 12px var(--success-color); } }
        @keyframes pulseGlow { 0% { box-shadow: 0 0 8px rgba(59,130,246,0.3); } 100% { box-shadow: 0 0 18px rgba(59,130,246,0.6); } }

        /* Marquee Partners */
        .partners {
            padding: 50px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.07);
            border-bottom: 1px solid rgba(255, 255, 255, 0.07);
            background: linear-gradient(90deg, rgba(2,6,23,0.9), rgba(15,23,42,0.7), rgba(2,6,23,0.9));
            overflow: hidden;
            position: relative;
        }
        .partners p {
            text-align: center;
            color: #94a3b8;
            font-size: 1.05rem;
            font-weight: 800;
            margin-bottom: 28px;
            letter-spacing: 0.5px;
        }
        .marquee-wrapper { display: flex; width: 200%; animation: scroll 28s linear infinite; gap: 45px; align-items: center; will-change: transform; }
        .marquee-wrapper:hover { animation-play-state: paused; }
        .partner-logo {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 10px 22px;
            border-radius: 16px;
            transition: transform 0.35s ease, opacity 0.35s ease, background-color 0.35s ease, border-color 0.35s ease, color 0.35s ease;
            display: flex;
            align-items: center;
            gap: 14px;
            color: #f8fafc;
            text-decoration: none;
            font-size: 1.1rem;
            font-weight: 800;
            white-space: nowrap;
        }
        .partner-logo img { height: 42px; border-radius: 10px; }
        .partner-logo:hover {
            border-color: #38bdf8;
            background: rgba(56, 189, 248, 0.1);
            transform: translateY(-4px) scale(1.04);
            box-shadow: 0 10px 25px rgba(56, 189, 248, 0.2);
        }
        @keyframes scroll { 0% { transform: translateX(0); } 100% { transform: translateX(50%); } }

        /* Features Section with 3D Isometric Icons */
        .features {
            padding: 110px 5%;
            position: relative;
            background-color: #04091a;
            overflow: hidden;
            background-image:
                radial-gradient(circle at 15% 25%, rgba(56, 189, 248, 0.12) 0%, transparent 45%),
                radial-gradient(circle at 85% 75%, rgba(139, 92, 246, 0.12) 0%, transparent 45%);
        }
        .features-grid-overlay {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
            background-size: 60px 60px;
            mask-image: radial-gradient(circle at center, black 40%, transparent 95%);
            -webkit-mask-image: radial-gradient(circle at center, black 40%, transparent 95%);
            z-index: 1;
            pointer-events: none;
        }

        .section-eyebrow {
            text-align: center;
            display: table;
            margin: 0 auto 14px;
            padding: 6px 18px;
            border-radius: 999px;
            background: rgba(56, 189, 248, 0.12);
            border: 1px solid rgba(56, 189, 248, 0.3);
            color: #38bdf8;
            font-weight: 800;
            font-size: 0.9rem;
            position: relative;
            z-index: 2;
        }
        .section-title {
            text-align: center;
            font-size: 3.1rem;
            font-weight: 900;
            margin-bottom: 18px;
            color: #fff;
            z-index: 2;
            position: relative;
        }
        .section-subtitle {
            text-align: center;
            color: var(--text-secondary);
            font-size: 1.2rem;
            max-width: 720px;
            margin: 0 auto 65px;
            line-height: 1.75;
            z-index: 2;
            position: relative;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
            gap: 28px;
            max-width: 1360px;
            margin: 0 auto;
            z-index: 3;
            position: relative;
        }
        .feature-card {
            padding: 38px 30px;
            border-radius: 26px;
            transition: transform 0.45s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.45s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.45s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.45s cubic-bezier(0.16, 1, 0.3, 1), color 0.45s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
            background: linear-gradient(165deg, rgba(30, 41, 59, 0.72), rgba(10, 17, 36, 0.92));
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.35);
        }
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0; right: 0; width: 100%; height: 3px;
            background: linear-gradient(90deg, transparent, var(--card-accent, #38bdf8), transparent);
            opacity: 0.7;
            transition: opacity 0.3s;
        }
        .feature-card:hover {
            transform: translateY(-12px);
            border-color: var(--card-accent, #38bdf8);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.6), 0 0 35px rgba(56, 189, 248, 0.14);
        }
        .feature-card:hover::before { opacity: 1; }

        /* Luminous 3D Kinetic Icon Pedestal */
        .icon-3d-stage {
            width: 88px;
            height: 88px;
            margin-bottom: 24px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            perspective: 520px;
        }
        .icon-3d-stage::before {
            content: '';
            position: absolute;
            inset: -6px;
            border-radius: 50%;
            background: radial-gradient(circle, var(--card-accent, #38bdf8) 0%, transparent 68%);
            opacity: 0.34;
            filter: blur(12px);
            animation: iconHaloPulse 3.6s ease-in-out infinite;
            pointer-events: none;
        }
        .icon-3d-stage::after {
            content: '';
            position: absolute;
            width: 84px;
            height: 84px;
            border-radius: 50%;
            border: 1.5px dashed var(--card-accent, #38bdf8);
            opacity: 0.42;
            animation: orbitSpinFast 12s linear infinite;
            pointer-events: none;
        }
        .icon-3d-pedestal {
            width: 76px;
            height: 76px;
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            z-index: 2;
            transform-style: preserve-3d;
            animation: iconPedestalFloat 4.6s ease-in-out infinite;
            transition: transform 0.45s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.45s ease;
            box-shadow:
                -6px 14px 28px rgba(0, 0, 0, 0.52),
                0 0 32px var(--icon-glow, rgba(56, 189, 248, 0.65)),
                inset 0 2px 5px rgba(255, 255, 255, 0.72),
                inset 0 -4px 10px rgba(0, 0, 0, 0.32);
            border: 1.5px solid rgba(255, 255, 255, 0.52);
        }
        .icon-3d-pedestal::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -25%;
            width: 48%;
            height: 200%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.52), transparent);
            animation: iconSweepGlint 5.4s ease-in-out infinite;
            pointer-events: none;
        }
        .icon-3d-pedestal::after {
            content: '';
            position: absolute;
            inset: 4px;
            border-radius: 17px;
            border: 1px solid rgba(255, 255, 255, 0.28);
            background: linear-gradient(135deg, rgba(255,255,255,0.34) 0%, transparent 58%);
            pointer-events: none;
        }
        .feature-card:nth-child(2n) .icon-3d-pedestal { animation-delay: -1.4s; }
        .feature-card:nth-child(3n) .icon-3d-pedestal { animation-delay: -2.6s; }
        .feature-card:hover .icon-3d-pedestal {
            animation-play-state: paused;
            transform: rotateX(0deg) rotateY(0deg) translateY(-9px) scale(1.12);
            box-shadow:
                0 20px 38px rgba(0, 0, 0, 0.65),
                0 0 46px var(--icon-glow, rgba(56, 189, 248, 0.92)),
                inset 0 2px 8px rgba(255, 255, 255, 0.85);
        }
        .icon-3d-svg {
            width: 46px;
            height: 46px;
            filter: drop-shadow(0 6px 10px rgba(0, 0, 0, 0.42));
            transform: translateZ(14px);
            position: relative;
            z-index: 3;
        }

        .feature-card h3 {
            font-size: 1.45rem;
            font-weight: 900;
            margin-bottom: 14px;
            color: #ffffff;
        }
        .feature-card p {
            color: #cbd5e1;
            line-height: 1.82;
            font-size: 1.02rem;
        }
        .feature-tag {
            display: inline-block;
            margin-top: 16px;
            font-size: 0.8rem;
            font-weight: 800;
            padding: 5px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.06);
            color: #e2e8f0;
            border: 1px solid var(--card-accent, rgba(255, 255, 255, 0.16));
        }

        /* Executive Capabilities Banner with Antigravity 3D Levitating Icons */
        .capabilities-showcase {
            padding: 95px 5%;
            background: linear-gradient(180deg, #04091a 0%, #071026 100%);
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            position: relative;
            overflow: hidden;
        }
        .cap-grid {
            max-width: 1340px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(295px, 1fr));
            gap: 28px;
        }
        .cap-box {
            background: linear-gradient(160deg, rgba(15, 23, 42, 0.88), rgba(7, 13, 30, 0.95));
            border: 1px solid rgba(56, 189, 248, 0.22);
            border-radius: 26px;
            padding: 32px 26px;
            display: flex;
            align-items: flex-start;
            gap: 22px;
            transition: transform 0.45s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.45s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.45s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.45s cubic-bezier(0.16, 1, 0.3, 1), color 0.45s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.38);
        }
        .cap-box::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 140px;
            height: 140px;
            background: radial-gradient(circle, var(--ag-glow, rgba(56, 189, 248, 0.18)), transparent 70%);
            pointer-events: none;
        }
        .cap-box:hover {
            transform: translateY(-10px);
            border-color: var(--ag-accent, #38bdf8);
            box-shadow: 0 28px 55px rgba(0, 0, 0, 0.6), 0 0 32px var(--ag-glow, rgba(56, 189, 248, 0.28));
        }
        .antigravity-3d-stage {
            width: 78px;
            height: 86px;
            position: relative;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            perspective: 700px;
        }
        .antigravity-orbit-ring {
            position: absolute;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 1.8px dashed var(--ag-accent, #38bdf8);
            opacity: 0.68;
            transform: rotateX(68deg) rotateZ(0deg);
            animation: agRingSpin 8.5s linear infinite;
            pointer-events: none;
        }
        .antigravity-orb {
            width: 70px;
            height: 70px;
            border-radius: 22px;
            background: var(--ag-bg, linear-gradient(135deg, #38bdf8 0%, #2563eb 60%, #0ea5e9 100%));
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            z-index: 2;
            transform-style: preserve-3d;
            animation: antigravityLevitating 4.2s ease-in-out infinite;
            box-shadow:
                0 16px 32px -4px rgba(0, 0, 0, 0.65),
                0 0 34px var(--ag-glow, rgba(56, 189, 248, 0.72)),
                inset 0 2px 5px rgba(255, 255, 255, 0.72),
                inset 0 -4px 8px rgba(0, 0, 0, 0.35);
            border: 1.5px solid rgba(255, 255, 255, 0.52);
            transition: transform 0.45s ease, box-shadow 0.45s ease;
        }
        .antigravity-orb::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -25%;
            width: 48%;
            height: 200%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.55), transparent);
            animation: iconSweepGlint 5s ease-in-out infinite;
            pointer-events: none;
        }
        .antigravity-orb::after {
            content: '';
            position: absolute;
            inset: 4px;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.34) 0%, transparent 55%);
            pointer-events: none;
        }
        .antigravity-orb svg {
            width: 42px;
            height: 42px;
            filter: drop-shadow(0 6px 10px rgba(0, 0, 0, 0.42));
            transform: translateZ(18px);
            position: relative;
            z-index: 3;
        }
        .antigravity-floor-shadow {
            position: absolute;
            bottom: 0;
            width: 52px;
            height: 11px;
            border-radius: 50%;
            background: radial-gradient(ellipse at center, var(--ag-accent, #38bdf8) 0%, rgba(0, 0, 0, 0.8) 58%, transparent 78%);
            filter: blur(4px);
            opacity: 0.85;
            animation: antigravityShadowPulse 4.2s ease-in-out infinite;
        }
        .cap-box:hover .antigravity-orb {
            animation-play-state: paused;
            transform: translateY(-12px) rotateY(-12deg) rotateX(10deg) scale(1.12);
            box-shadow: 0 24px 42px rgba(0, 0, 0, 0.72), 0 0 48px var(--ag-glow, rgba(56, 189, 248, 0.92)), inset 0 2px 7px rgba(255, 255, 255, 0.85);
        }
        @keyframes antigravityLevitating {
            0%, 100% { transform: translateY(0px) rotateX(6deg) rotateY(-6deg); }
            50% { transform: translateY(-11px) rotateX(-6deg) rotateY(8deg); }
        }
        @keyframes antigravityShadowPulse {
            0%, 100% { transform: scale(1); opacity: 0.78; }
            50% { transform: scale(0.68); opacity: 0.38; }
        }
        @keyframes agRingSpin {
            0% { transform: rotateX(68deg) rotateZ(0deg); }
            100% { transform: rotateX(68deg) rotateZ(360deg); }
        }
        .cap-box h4 { color: #fff; font-size: 1.24rem; font-weight: 800; margin-bottom: 8px; }
        .cap-box p { color: #94a3b8; font-size: 0.96rem; line-height: 1.7; }

        /* Pricing Section */
        .pricing {
            padding: 110px 5%;
            position: relative;
            background-color: #050b1c;
            overflow: hidden;
            background-image:
                radial-gradient(circle at 80% 20%, rgba(56, 189, 248, 0.12) 0%, transparent 45%),
                radial-gradient(circle at 20% 80%, rgba(139, 92, 246, 0.12) 0%, transparent 45%);
        }
        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(285px, 1fr));
            gap: 30px;
            max-width: 1400px;
            margin: 0 auto;
            z-index: 3;
            position: relative;
        }
        .plan-card {
            padding: 50px 38px;
            border-radius: 30px;
            text-align: center;
            transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.4s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.4s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.4s cubic-bezier(0.16, 1, 0.3, 1), color 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            background: linear-gradient(180deg, rgba(30, 41, 59, 0.72), rgba(15, 23, 42, 0.9));
            border: 2px solid var(--glass-border);
            display: flex;
            flex-direction: column;
            z-index: 2;
        }
        .plan-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 60px rgba(0,0,0,0.55);
            border-color: var(--primary-accent);
        }
        .plan-name { font-size: 1.65rem; font-weight: 900; color: #fff; margin-bottom: 10px; }
        .plan-price {
            font-size: 3.5rem;
            font-weight: 900;
            color: var(--primary-accent);
            margin-bottom: 5px;
            font-family: 'Inter', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .plan-price span { font-size: 1.2rem; color: var(--text-secondary); font-weight: 600; margin-top: 15px; margin-right: 5px; }
        .plan-features { list-style: none; margin: 30px 0; padding: 0; text-align: right; flex-grow: 1; }
        .plan-features li { margin-bottom: 15px; color: #cbd5e1; font-size: 1.05rem; display: flex; align-items: center; gap: 10px; }
        .plan-features li::before { content: '✓'; color: var(--success-color); font-weight: 900; font-size: 1.2rem; }
        .plan-card.recommended {
            background: linear-gradient(180deg, rgba(30, 41, 59, 0.96), rgba(15, 23, 42, 0.99));
            border: 2px solid var(--primary-accent);
            transform: scale(1.04);
            box-shadow: 0 25px 60px rgba(37, 99, 235, 0.25);
        }
        .plan-card.recommended:hover { transform: scale(1.04) translateY(-10px); }
        .plan-badge {
            position: absolute;
            top: -15px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #0ea5e9, #7c3aed);
            color: #fff;
            padding: 6px 22px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 800;
            box-shadow: 0 6px 18px rgba(56, 189, 248, 0.4);
        }

        /* Footer */
        footer {
            padding: 80px 5% 40px;
            background: linear-gradient(180deg, #020617 0%, #050914 100%);
            border-top: 1px solid var(--glass-border);
            color: var(--text-primary);
        }
        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 40px;
            max-width: 1300px;
            margin: 0 auto 60px;
            text-align: right;
        }
        .footer-col h4 {
            font-size: 1.2rem;
            font-weight: 800;
            margin-bottom: 25px;
            color: #fff;
            position: relative;
            padding-bottom: 10px;
        }
        .footer-col h4::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 40px;
            height: 2px;
            background: linear-gradient(90deg, var(--primary-accent), var(--secondary-accent));
        }
        .footer-col p { color: var(--text-secondary); font-size: 1rem; line-height: 1.8; margin-bottom: 15px; }
        .footer-links { list-style: none; padding: 0; margin: 0; }
        .footer-links li { margin-bottom: 12px; }
        .footer-links a { color: var(--text-secondary); text-decoration: none; font-size: 1rem; transition: transform 0.3s, opacity 0.3s, background-color 0.3s, border-color 0.3s, color 0.3s; display: inline-block; }
        .footer-links a:hover { color: var(--primary-accent); transform: translateX(-5px); }
        .footer-contact { list-style: none; padding: 0; margin: 0; }
        .footer-contact li { display: flex; align-items: center; gap: 10px; color: var(--text-secondary); font-size: 1rem; margin-bottom: 15px; }
        .footer-contact a { color: var(--text-secondary); text-decoration: none; transition: color 0.3s; font-family: 'Inter', 'Tajawal', sans-serif; direction: ltr; display: inline-block; }
        .footer-contact a:hover { color: var(--primary-accent); }
        .footer-contact svg { color: var(--primary-accent); flex-shrink: 0; }
        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            padding-top: 30px;
            max-width: 1300px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        .footer-bottom p { color: var(--text-secondary); font-size: 0.95rem; }
        .footer-bottom-links { display: flex; gap: 25px; }
        .footer-bottom-links a { color: var(--text-secondary); text-decoration: none; font-size: 0.9rem; transition: color 0.3s; }
        .footer-bottom-links a:hover { color: var(--primary-accent); }

        /* Modals */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0; top: 0; width: 100%; height: 100%;
            overflow: auto;
            background-color: rgba(3, 7, 18, 0.85);
            /* gpu-opt */
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
            padding: 20px;
        }
        .modal.show { display: flex; opacity: 1; }
        .modal-content {
            background: #0f172a;
            border: 1px solid var(--glass-border);
            padding: 40px;
            border-radius: 24px;
            max-width: 700px;
            width: 100%;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            position: relative;
            transform: translateY(-20px);
            transition: transform 0.3s ease;
            color: var(--text-primary);
            text-align: right;
        }
        .modal.show .modal-content { transform: translateY(0); }
        .close-modal {
            position: absolute;
            top: 20px; left: 20px;
            font-size: 30px; font-weight: bold;
            color: var(--text-secondary);
            cursor: pointer;
            transition: color 0.3s;
            line-height: 1;
        }
        .close-modal:hover { color: #fff; }
        .modal-content h3 {
            font-size: 1.8rem;
            font-weight: 800;
            margin-bottom: 25px;
            background: linear-gradient(to left, #fff, #93c5fd);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .modal-body { max-height: 400px; overflow-y: auto; padding-left: 10px; }
        .modal-body p { color: var(--text-secondary); line-height: 1.8; margin-bottom: 15px; font-size: 1rem; }
        .modal-body h4 { color: #fff; margin: 20px 0 10px; font-weight: 700; }

        @media (max-width: 992px) {
            .nav-center-links { display: none; }
            .hero { flex-direction: column; text-align: center; padding-top: 40px; }
            .hero-content { text-align: center; }
            .hero-cta-group { justify-content: center; }
            .hero-metrics-bar { grid-template-columns: repeat(2, 1fr); }
            .hero-visual { margin-top: 20px; perspective: none; }
            .dash-mockup { transform: none; }
            .hero h1 { font-size: 2.6rem; }
            .section-title { font-size: 2.3rem; }
            .plan-card.recommended { transform: scale(1); }
            .card-left, .card-right { display: none; }
        }
        @media (max-width: 768px) {
            html, body { max-width: 100vw !important; overflow-x: hidden !important; }
            .aurora-canvas, .hero-bg-img { max-width: 100vw !important; overflow: hidden !important; }
            /* 1. Top Ads Banner — Clean Responsive Mobile Card */
            .ads-banner-shell { padding: 8px 10px 4px !important; background: #020617 !important; overflow: hidden !important; }
            .ads-banner { width: 100% !important; min-height: 155px !important; max-height: 215px !important; aspect-ratio: 16 / 9 !important; border-radius: 16px !important; overflow: hidden !important; border: 1px solid rgba(56,189,248,0.28) !important; }
            .ads-banner-overlay-bar { top: 14px !important; right: 16px !important; left: 16px !important; gap: 6px !important; }
            .ads-banner-title { font-size: 0.72rem !important; padding: 4px 10px !important; }
            .ads-dots { padding: 4px 8px !important; gap: 5px !important; }
            .ad-slide img { width: 100% !important; height: 100% !important; object-fit: cover !important; object-position: center !important; }
            .ad-badge { bottom: 10px !important; right: 12px !important; font-size: 0.74rem !important; padding: 4px 10px !important; }
            /* 2. Navbar — Centered Brand + Centered Auth Buttons */
            nav#navbar, nav.glass-panel { position: relative !important; top: 0 !important; left: 0 !important; right: 0 !important; width: 100% !important; max-width: 100% !important; margin: 0 !important; border-radius: 0 0 18px 18px !important; padding: 12px 14px !important; flex-direction: column !important; align-items: center !important; justify-content: center !important; gap: 10px !important; box-sizing: border-box !important; }
            nav#navbar .logo { justify-content: center !important; margin: 0 auto !important; }
            nav#navbar .nav-auth-actions { width: 100% !important; display: flex !important; flex-wrap: wrap !important; justify-content: center !important; align-items: center !important; gap: 10px !important; }
            nav#navbar .nav-auth-actions .btn-nav { flex: 1 1 140px !important; max-width: 200px !important; text-align: center !important; justify-content: center !important; display: inline-flex !important; align-items: center !important; padding: 10px 12px !important; font-size: 0.9rem !important; white-space: nowrap !important; }
            /* 3. Hero Section — Strictly Centered, Zero Horizontal Drift */
            .hero { width: 100% !important; max-width: 100% !important; padding: 22px 16px 28px !important; margin: 0 !important; flex-direction: column !important; align-items: center !important; justify-content: center !important; text-align: center !important; gap: 20px !important; box-sizing: border-box !important; overflow: hidden !important; }
            .hero-content { width: 100% !important; max-width: 100% !important; text-align: center !important; padding: 0 !important; }
            .hero-badge { margin: 0 auto 14px !important; font-size: 0.78rem !important; padding: 6px 12px !important; max-width: 100% !important; }
            .hero h1 { font-size: 1.85rem !important; line-height: 1.35 !important; text-align: center !important; }
            .hero p { font-size: 0.95rem !important; line-height: 1.7 !important; text-align: center !important; margin: 0 auto 18px !important; max-width: 100% !important; }
            .hero-cta-group { width: 100% !important; display: flex !important; flex-direction: column !important; align-items: center !important; justify-content: center !important; gap: 10px !important; margin: 0 auto 20px !important; }
            .hero-cta-group a, .hero-cta-group .btn-primary, .hero-cta-group .btn-secondary-hero { width: 100% !important; max-width: 330px !important; margin: 0 auto !important; justify-content: center !important; text-align: center !important; padding: 13px 18px !important; font-size: 0.98rem !important; box-sizing: border-box !important; }
            .hero-metrics-bar { width: 100% !important; grid-template-columns: repeat(2, 1fr) !important; gap: 10px !important; }
            .hero-metric-item { padding: 10px 8px !important; }
            .hero-metric-num { font-size: 1.25rem !important; }
            /* 4. Hero 3D Mockup & Promo Ads Cards — Contained Inside Screen */
            .hero-visual { width: 100% !important; max-width: 100% !important; margin: 4px auto 0 !important; padding: 0 !important; overflow: hidden !important; }
            .dash-mockup { width: 100% !important; max-width: 100% !important; min-width: 0 !important; transform: none !important; grid-template-columns: 1fr !important; padding: 12px !important; box-sizing: border-box !important; overflow: hidden !important; }
            .dash-sidebar { display: none !important; }
            .dash-main { width: 100% !important; min-width: 0 !important; }
            .dash-stats-row, .dash-kpi-grid { grid-template-columns: 1fr !important; gap: 8px !important; }
            .exec-promo-showcase { padding: 0 12px !important; margin: 0 auto 22px !important; width: 100% !important; box-sizing: border-box !important; }
            .exec-promo-grid { grid-template-columns: 1fr !important; padding: 12px !important; gap: 12px !important; border-radius: 18px !important; }
            .features-section, .capabilities-section, .pricing-section, section { padding-left: 14px !important; padding-right: 14px !important; max-width: 100vw !important; overflow-x: hidden !important; box-sizing: border-box !important; }
            .features-grid, .pricing-grid, .cap-grid { grid-template-columns: 1fr !important; gap: 14px !important; }
            .section-title { font-size: 1.65rem !important; text-align: center !important; }
            .hero-slogan-ribbon { justify-content: center !important; text-align: center !important; font-size: 0.86rem !important; padding: 8px 12px !important; }
            .cta-spotlight-section { padding: 48px 14px 60px !important; }
            .cta-spotlight-box { padding: 34px 18px !important; border-radius: 22px !important; }
            .cta-spotlight-box h2 { font-size: 1.65rem !important; }
            .cta-spotlight-box p { font-size: 0.96rem !important; }
            .footer-bottom { flex-direction: column; text-align: center; }
            .footer-bottom-links { justify-content: center; }
        }
        /* Smart UA Mobile Device Auto-Detection (applies even if mobile browser uses wide viewport) */
        body.mg-mobile-view { max-width: 100vw !important; overflow-x: hidden !important; }
        body.mg-mobile-view .nav-center-links, body.mg-mobile-view .dash-sidebar, body.mg-mobile-view .card-left, body.mg-mobile-view .card-right { display: none !important; }
        body.mg-mobile-view .ads-banner-shell { padding: 8px 10px 4px !important; background: #020617 !important; overflow: hidden !important; }
        body.mg-mobile-view .ads-banner { width: 100% !important; min-height: 155px !important; max-height: 220px !important; aspect-ratio: 16 / 9 !important; border-radius: 16px !important; overflow: hidden !important; }
        body.mg-mobile-view nav#navbar { position: relative !important; top: 0 !important; width: 100% !important; max-width: 100% !important; margin: 0 !important; border-radius: 0 0 18px 18px !important; padding: 12px 14px !important; flex-direction: column !important; align-items: center !important; justify-content: center !important; gap: 10px !important; box-sizing: border-box !important; }
        body.mg-mobile-view nav#navbar .logo { justify-content: center !important; margin: 0 auto !important; }
        body.mg-mobile-view nav#navbar .nav-auth-actions { width: 100% !important; justify-content: center !important; flex-wrap: wrap !important; }
        body.mg-mobile-view nav#navbar .nav-auth-actions .btn-nav { flex: 1 1 140px !important; max-width: 210px !important; justify-content: center !important; text-align: center !important; display: inline-flex !important; }
        body.mg-mobile-view .hero { flex-direction: column !important; text-align: center !important; padding: 22px 16px 28px !important; width: 100% !important; max-width: 100% !important; box-sizing: border-box !important; }
        body.mg-mobile-view .hero-content { text-align: center !important; width: 100% !important; }
        body.mg-mobile-view .hero-cta-group { flex-direction: column !important; align-items: center !important; justify-content: center !important; width: 100% !important; gap: 10px !important; }
        body.mg-mobile-view .hero-cta-group a { width: 100% !important; max-width: 330px !important; margin: 0 auto !important; justify-content: center !important; text-align: center !important; }
        body.mg-mobile-view .dash-mockup { width: 100% !important; max-width: 100% !important; transform: none !important; grid-template-columns: 1fr !important; }
        body.mg-mobile-view .exec-promo-grid, body.mg-mobile-view .features-grid, body.mg-mobile-view .pricing-grid { grid-template-columns: 1fr !important; }
        /* High-Conversion Sovereign Spotlight CTA Banner */
        .cta-spotlight-section {
            padding: 85px 5% 95px;
            background: linear-gradient(180deg, #050b1c 0%, #030816 100%);
            position: relative;
            overflow: hidden;
        }
        .cta-spotlight-box {
            max-width: 1220px;
            margin: 0 auto;
            padding: 58px 42px;
            border-radius: 32px;
            text-align: center;
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 18% 20%, rgba(56, 189, 248, 0.22), transparent 46%),
                radial-gradient(circle at 84% 80%, rgba(251, 191, 36, 0.18), transparent 46%),
                radial-gradient(circle at 50% 0%, rgba(16, 185, 129, 0.18), transparent 52%),
                linear-gradient(155deg, rgba(15, 29, 58, 0.96), rgba(6, 13, 30, 0.98));
            border: 1.5px solid rgba(251, 191, 36, 0.42);
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.65), 0 0 50px rgba(56, 189, 248, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.16);
        }
        .cta-spotlight-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #38bdf8, #10b981, #fbbf24, #a855f7, #38bdf8);
            background-size: 200% 100%;
            animation: gradientFlow 5s linear infinite;
        }
        .cta-slogan-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 9px 22px;
            border-radius: 999px;
            background: rgba(251, 191, 36, 0.14);
            border: 1px solid rgba(251, 191, 36, 0.45);
            color: #fde68a;
            font-weight: 900;
            font-size: 1rem;
            margin-bottom: 22px;
        }
        .cta-spotlight-box h2 {
            font-size: 2.75rem;
            font-weight: 900;
            color: #ffffff;
            margin-bottom: 16px;
            line-height: 1.3;
        }
        .cta-spotlight-box p {
            color: #cbd5e1;
            font-size: 1.15rem;
            max-width: 720px;
            margin: 0 auto 30px;
            line-height: 1.8;
        }
        .cta-trust-pills {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 34px;
        }
        .cta-trust-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(148, 163, 184, 0.22);
            color: #e2e8f0;
            font-size: 0.9rem;
            font-weight: 800;
        }

        /* Respect user reduced-motion accessibility preference */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; animation-iteration-count: 1 !important; transition-duration: 0.01ms !important; }
            .reveal-item { opacity: 1 !important; transform: none !important; }
        }
    </style>
    <style id="landing-smooth-motion-css">button,a,input,select,[role="button"]{touch-action:manipulation;-webkit-tap-highlight-color:transparent}</style>
    <link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=2027_gold_v8">
    <script src="js/lang.js?v=2027"></script>
</head>
<?php $__isMobUa = (bool)preg_match('/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Mobile/i', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')); ?>
<body class="<?= $__isMobUa ? 'mg-mobile-view' : '' ?>">
<script>(function(){if(/Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent||'')||window.innerWidth<=820){document.body.classList.add('mg-mobile-view');}})();</script>

    <!-- Ambient Kinetic Aurora Background -->
    <div class="aurora-canvas">
        <div class="aurora-orb orb-cyan"></div>
        <div class="aurora-orb orb-violet"></div>
        <div class="aurora-orb orb-gold"></div>
        <div class="aurora-orb orb-emerald"></div>
    </div>

    <!-- Full-Bleed Top Executive Ads & Featured Partners Banner -->
    <div class="ads-banner-shell" id="ads-banner-shell">
        <div class="ads-banner-overlay-bar">
            <div class="ads-banner-title">✨ مساحات إعلانية وشركاء متميزون</div>
            <div class="ads-dots" id="ads-dots"></div>
        </div>
        <div class="ads-banner" id="ads-banner">
            <!-- Ads will be injected here -->
        </div>
    </div>

    <!-- Navbar -->
    <nav class="glass-panel" id="navbar">
        <a href="#" class="logo">
            <div class="logo-3d-cube" style="background:transparent !important; box-shadow:none !important; padding:0;">
                <img src="assets/logo.png?v=saytara_gold_v4" alt="شعار السيطرة" style="width:42px; height:42px; object-fit:contain; filter:drop-shadow(0 4px 10px rgba(0,0,0,0.6));">
            </div>
            <div>
                السيطرة
                <span class="logo-sub">منظومة السيطرة السحابية</span>
            </div>
        </a>

        <div class="nav-center-links">
            <a href="#features">المميزات الثلاثية الأبعاد</a>
            <a href="#capabilities">قدرات المنظومة</a>
            <a href="#pricing">باقات الاشتراك</a>
            <a href="#" id="open-about-nav" onclick="document.getElementById('open-about').click(); return false;">الذكاء المحاسبي</a>
        </div>

        <div class="nav-auth-actions" style="display:grid;grid-template-columns:repeat(2,164px);gap:6px;">
            <a href="login.php" class="btn-nav" style="width:100%;height:38px;padding:0 10px;border-radius:10px;font-size:0.86rem;font-weight:900;display:inline-flex;align-items:center;justify-content:center;gap:6px;box-sizing:border-box;white-space:nowrap;">🔐 تسجيل الدخول</a>
            <a href="register.php" class="btn-nav active" style="width:100%;height:38px;padding:0 10px;border-radius:10px;font-size:0.86rem;font-weight:900;display:inline-flex;align-items:center;justify-content:center;gap:6px;box-sizing:border-box;white-space:nowrap;">✨ إنشاء حساب</a>
            <button type="button" data-expert-scope="register_account_guide" data-expert-label="شرح إنشاء الحساب" title="اضغط لسماع شرح إنشاء الحساب" style="width:100%;height:38px;padding:0 10px;border-radius:10px;border:1.5px solid #fbbf24;background:linear-gradient(135deg,#d97706,#78350f);color:#fef08a;font-family:inherit;font-size:0.86rem;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;user-select:none;box-sizing:border-box;white-space:nowrap;box-shadow:0 4px 14px rgba(217,119,6,0.35);">🎙️ شرح إنشاء الحساب</button>
            <div data-exp-soc-wrap="register_account_guide" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:5px;width:100%;height:38px;box-sizing:border-box;">
                <button type="button" data-exp-soc-plat="yt" title="YouTube" style="width:100%;height:38px;padding:0;border-radius:9px;border:1.5px solid rgba(255,255,255,0.24);background:linear-gradient(145deg,#ff0033,#b91c1c);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;box-sizing:border-box;"><svg width="17" height="17" viewBox="0 0 24 24" fill="#fff"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/></svg></button>
                <button type="button" data-exp-soc-plat="fb" title="Facebook" style="width:100%;height:38px;padding:0;border-radius:9px;border:1.5px solid rgba(255,255,255,0.24);background:linear-gradient(145deg,#1877f2,#0c5dc7);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;box-sizing:border-box;"><svg width="17" height="17" viewBox="0 0 24 24" fill="#fff"><path d="M15.12 5.32H17V2.14A26.11 26.11 0 0 0 14.26 2c-2.72 0-4.58 1.66-4.58 4.7v2.62H6.61v3.56h3.07V22h3.68v-9.12h3.06l.46-3.56h-3.52V6.95c0-1.05.29-1.63 1.76-1.63z"/></svg></button>
                <button type="button" data-exp-soc-plat="ig" title="Instagram" style="width:100%;height:38px;padding:0;border-radius:9px;border:1.5px solid rgba(255,255,255,0.25);background:radial-gradient(circle at 30% 107%,#fdf497 0%,#fdf497 5%,#fd5949 45%,#d6249f 60%,#285AEB 90%);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;box-sizing:border-box;"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></button>
                <button type="button" data-exp-soc-plat="tt" title="TikTok" style="width:100%;height:38px;padding:0;border-radius:9px;border:1.5px solid rgba(37,244,238,0.55);background:linear-gradient(145deg,#0f172a,#000000);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;box-sizing:border-box;"><svg width="17" height="17" viewBox="0 0 24 24" fill="none"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.3 0 .6.05.88.13V9.4a6.33 6.33 0 0 0-1-.08A6.34 6.34 0 0 0 3 15.66 6.34 6.34 0 0 0 9.34 22a6.34 6.34 0 0 0 6.34-6.34V9.05a8.16 8.16 0 0 0 4.76 1.52V7.12c-.29 0-.58-.15-.85-.43z" fill="#25F4EE" transform="translate(-0.7,-0.5)"/><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.3 0 .6.05.88.13V9.4a6.33 6.33 0 0 0-1-.08A6.34 6.34 0 0 0 3 15.66 6.34 6.34 0 0 0 9.34 22a6.34 6.34 0 0 0 6.34-6.34V9.05a8.16 8.16 0 0 0 4.76 1.52V7.12c-.29 0-.58-.15-.85-.43z" fill="#FE2C55" transform="translate(0.7,0.5)"/><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.3 0 .6.05.88.13V9.4a6.33 6.33 0 0 0-1-.08A6.34 6.34 0 0 0 3 15.66 6.34 6.34 0 0 0 9.34 22a6.34 6.34 0 0 0 6.34-6.34V9.05a8.16 8.16 0 0 0 4.76 1.52V7.12c-.29 0-.58-.15-.85-.43z" fill="#ffffff"/></svg></button>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-bg-img"></div>

        <div class="hero-content">
            <div class="hero-badge">
                <span class="hero-badge-dot"></span>
                <span>منظومة السيطرة — النظام المحاسبي المتكامل بالذكاء الاصطناعي</span>
            </div>
            <h1>
                <span class="slogan-lead">رصدٌ دقيق لأصغر التفاصيل،</span>
                <span class="gradient-highlight">وسيطرةٌ كاملة</span>
                على حسابات شركتك.
            </h1>
            <div class="hero-slogan-ribbon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fbbf24" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4" stroke="#34d399"/></svg>
                <span>محاسبة معتمدة، مخازن متعددة، نقاط بيع (POS)، وتأكيدات واتساب وSMS في سحابة واحدة</span>
            </div>
            <p>
                مع منظومة <strong>السيطرة (AL-SAYTARA ERP)</strong> تتحول بيانات مؤسستك إلى قرارات فورية دقيقة — قيود محاسبية آلية، رقابة صارمة على الخزائن والمخازن، ومطابقة ذكية للإشعارات البنكية عبر الذكاء الاصطناعي بأمان سيادي فائق صُمم للشركات التي تطلب القمة.
            </p>

            <div class="hero-cta-group" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;width:100%;max-width:500px;">
                <a href="login.php" class="btn-secondary-hero" style="width:100%;height:52px;padding:0 16px;border-radius:14px;font-size:1.02rem;font-weight:900;display:inline-flex;align-items:center;justify-content:center;gap:8px;box-sizing:border-box;white-space:nowrap;">
                    <span>🔐 تسجيل الدخول</span>
                </a>
                <a href="register.php" class="btn-primary" style="width:100%;height:52px;padding:0 16px;border-radius:14px;font-size:1.02rem;font-weight:900;display:inline-flex;align-items:center;justify-content:center;gap:8px;box-sizing:border-box;white-space:nowrap;">
                    <span>✨ إنشاء حساب</span>
                </a>
                <button type="button" data-expert-scope="register_account_guide" data-expert-label="شرح إنشاء الحساب" title="اضغط لسماع شرح إنشاء الحساب" style="width:100%;height:52px;padding:0 16px;border-radius:14px;border:2px solid #fbbf24;background:linear-gradient(135deg,#d97706,#78350f);color:#fff;font-family:inherit;font-size:1.02rem;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:8px;user-select:none;box-sizing:border-box;white-space:nowrap;box-shadow:0 8px 22px rgba(217,119,6,0.4);">🎙️ شرح إنشاء الحساب</button>
                <div data-exp-soc-wrap="register_account_guide" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:7px;width:100%;height:52px;box-sizing:border-box;">
                    <button type="button" data-exp-soc-plat="yt" title="YouTube" style="width:100%;height:52px;padding:0;border-radius:13px;border:1.8px solid rgba(255,255,255,0.26);background:linear-gradient(145deg,#ff0033,#b91c1c);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;box-sizing:border-box;box-shadow:0 6px 16px rgba(220,38,38,0.35),inset 0 1px 0 rgba(255,255,255,0.3);"><svg width="22" height="22" viewBox="0 0 24 24" fill="#fff"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/></svg></button>
                    <button type="button" data-exp-soc-plat="fb" title="Facebook" style="width:100%;height:52px;padding:0;border-radius:13px;border:1.8px solid rgba(255,255,255,0.26);background:linear-gradient(145deg,#1877f2,#0c5dc7);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;box-sizing:border-box;box-shadow:0 6px 16px rgba(24,119,242,0.35),inset 0 1px 0 rgba(255,255,255,0.3);"><svg width="22" height="22" viewBox="0 0 24 24" fill="#fff"><path d="M15.12 5.32H17V2.14A26.11 26.11 0 0 0 14.26 2c-2.72 0-4.58 1.66-4.58 4.7v2.62H6.61v3.56h3.07V22h3.68v-9.12h3.06l.46-3.56h-3.52V6.95c0-1.05.29-1.63 1.76-1.63z"/></svg></button>
                    <button type="button" data-exp-soc-plat="ig" title="Instagram" style="width:100%;height:52px;padding:0;border-radius:13px;border:1.8px solid rgba(255,255,255,0.28);background:radial-gradient(circle at 30% 107%,#fdf497 0%,#fdf497 5%,#fd5949 45%,#d6249f 60%,#285AEB 90%);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;box-sizing:border-box;box-shadow:0 6px 16px rgba(214,36,159,0.35),inset 0 1px 0 rgba(255,255,255,0.3);"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></button>
                    <button type="button" data-exp-soc-plat="tt" title="TikTok" style="width:100%;height:52px;padding:0;border-radius:13px;border:1.8px solid rgba(37,244,238,0.58);background:linear-gradient(145deg,#0f172a,#000000);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;box-sizing:border-box;box-shadow:0 6px 16px rgba(0,0,0,0.45),inset 0 1px 0 rgba(255,255,255,0.2);"><svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.3 0 .6.05.88.13V9.4a6.33 6.33 0 0 0-1-.08A6.34 6.34 0 0 0 3 15.66 6.34 6.34 0 0 0 9.34 22a6.34 6.34 0 0 0 6.34-6.34V9.05a8.16 8.16 0 0 0 4.76 1.52V7.12c-.29 0-.58-.15-.85-.43z" fill="#25F4EE" transform="translate(-0.7,-0.5)"/><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.3 0 .6.05.88.13V9.4a6.33 6.33 0 0 0-1-.08A6.34 6.34 0 0 0 3 15.66 6.34 6.34 0 0 0 9.34 22a6.34 6.34 0 0 0 6.34-6.34V9.05a8.16 8.16 0 0 0 4.76 1.52V7.12c-.29 0-.58-.15-.85-.43z" fill="#FE2C55" transform="translate(0.7,0.5)"/><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.3 0 .6.05.88.13V9.4a6.33 6.33 0 0 0-1-.08A6.34 6.34 0 0 0 3 15.66 6.34 6.34 0 0 0 9.34 22a6.34 6.34 0 0 0 6.34-6.34V9.05a8.16 8.16 0 0 0 4.76 1.52V7.12c-.29 0-.58-.15-.85-.43z" fill="#ffffff"/></svg></button>
                </div>
            </div>

            <!-- Live Enterprise Trust Metrics -->
            <div class="hero-metrics-bar">
                <div class="hero-metric-item">
                    <span class="hero-metric-num">99.99%</span>
                    <span class="hero-metric-label">استقرار وأمان سحابي</span>
                </div>
                <div class="hero-metric-item">
                    <span class="hero-metric-num">&lt; 0.02s</span>
                    <span class="hero-metric-label">سرعة ترحيل القيود</span>
                </div>
                <div class="hero-metric-item">
                    <span class="hero-metric-num">100%</span>
                    <span class="hero-metric-label">عزل بيانات كل شركة</span>
                </div>
                <div class="hero-metric-item">
                    <span class="hero-metric-num">24/7</span>
                    <span class="hero-metric-label">يعمل Online &amp; Offline</span>
                </div>
            </div>
        </div>

        <!-- 3D Interactive Dashboard Mockup -->
        <div class="hero-visual" id="hero-3d-tilt">
            <div class="dash-mockup" id="dash-mockup-card">
                <!-- Sidebar (Interactive Vivid SVG Icons) -->
                <div class="dash-sidebar">
                    <div class="dash-icon active-3d" data-dash-tab="finance" title="اللوحة المالية">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fde047" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    </div>
                    <div class="dash-icon" data-dash-tab="inventory" title="المخازن الذكية">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                    </div>
                    <div class="dash-icon" data-dash-tab="sales" title="المبيعات والفواتير">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#34d399" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    </div>
                    <div class="dash-icon" data-dash-tab="hr" title="الموارد البشرية">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fb7185" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                    <div class="dash-icon" data-dash-tab="ai" title="الذكاء الاصطناعي">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#c084fc" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a4 4 0 0 1 4 4v1a3 3 0 0 1 3 3v2a3 3 0 0 1-3 3h-1v4a3 3 0 0 1-6 0v-4H8a3 3 0 0 1-3-3v-2a3 3 0 0 1 3-3V6a4 4 0 0 1 4-4z"/><circle cx="10" cy="10" r="1" fill="#fde047"/><circle cx="14" cy="10" r="1" fill="#38bdf8"/></svg>
                    </div>
                </div>

                <!-- Main Panel -->
                <div class="dash-main">
                    <!-- Top Bar -->
                    <div class="dash-header">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span class="dash-status-dot"></span>
                            <span id="dash-live-title" style="font-size: 0.86rem; color: #0f172a; font-weight: 800;">المحاسب الآلي والمدقق الذكي (نشط الآن)</span>
                        </div>
                        <div class="dash-user"></div>
                    </div>

                    <!-- Stats Grid -->
                    <div class="dash-stats">
                        <div class="dash-stat-card">
                            <span class="stat-label-text">صافي التدفقات اللحظية</span>
                            <div class="stat-value" style="color: #0f172a;"><span id="anim-val-1">15,820</span> $</div>
                            <span class="stat-change">▲ +18.6% نمو مباشر</span>
                        </div>
                        <div class="dash-stat-card">
                            <span class="stat-label-text">العمليات المرحلة آلياً</span>
                            <div class="stat-value" style="color: #0f172a;"><span id="anim-val-2">342</span></div>
                            <span class="stat-change" style="color: #2563eb;">مطابقة فورية 100%</span>
                        </div>
                        <div class="dash-stat-card">
                            <span class="stat-label-text">دقة التدقيق الذكي</span>
                            <div class="stat-value" style="color: #0f172a;"><span id="anim-val-3">99.9</span>%</div>
                            <span class="stat-change" style="color: #7c3aed;">محرك AI الرقابي</span>
                        </div>
                    </div>

                    <!-- Live Activity & Chart -->
                    <div class="dash-content-area">
                        <!-- Chart Container -->
                        <div class="dash-chart-container">
                            <span class="stat-label-text" style="margin-bottom: 10px; display: block; color: #334155;">مؤشر الأداء المالي والمبيعات (مباشر)</span>
                            <div class="dash-chart">
                                <div class="chart-bar-wrapper"><div class="chart-bar" id="bar-1" style="height:55%;"></div></div>
                                <div class="chart-bar-wrapper"><div class="chart-bar" id="bar-2" style="height:75%;"></div></div>
                                <div class="chart-bar-wrapper"><div class="chart-bar" id="bar-3" style="height:48%;"></div></div>
                                <div class="chart-bar-wrapper"><div class="chart-bar" id="bar-4" style="height:84%;"></div></div>
                                <div class="chart-bar-wrapper"><div class="chart-bar" id="bar-5" style="height:64%;"></div></div>
                                <div class="chart-bar-wrapper"><div class="chart-bar" id="bar-6" style="height:92%;"></div></div>
                                <div class="chart-bar-wrapper"><div class="chart-bar" id="bar-7" style="height:88%;"></div></div>
                            </div>
                        </div>

                        <!-- AI Terminal Logs -->
                        <div class="dash-ai-logs">
                            <span class="stat-label-text" style="margin-bottom: 8px; display: block; color: #a78bfa;">⚡ سجل محرك الذكاء الاصطناعي</span>
                            <div class="logs-wrapper" id="logs-container">
                                <div class="log-line">🤖 تحليل المبيعات وتوقع فائض الأرباح...</div>
                                <div class="log-line">🏦 مطابقة إشعار بنكي وارد عبر الواتساب.</div>
                                <div class="log-line">🧾 ترحيل فاتورة المبيعات #10928 لدفتر الأستاذ.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3D Floating Glass Cards with Luminous Vector Icons -->
            <div class="floating-card card-left">
                <div class="floating-3d-badge" style="background: linear-gradient(135deg, #c084fc, #7c3aed); box-shadow: 0 10px 24px rgba(168, 85, 247, 0.55), inset 0 2px 4px rgba(255,255,255,0.6);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L15 8.5L22 9.3L17 14L18.5 21L12 17.5L5.5 21L7 14L2 9.3L9 8.5L12 2Z" fill="#fde047" stroke="#ffffff"/></svg>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.74rem; color: #c4b5fd; font-weight:800;">توصية الذكاء الاصطناعي</div>
                    <div style="font-size: 0.88rem; font-weight: 900; color: #ffffff;">فائض سيولة +24% هذا الشهر</div>
                </div>
            </div>
            <div class="floating-card card-right">
                <div class="floating-3d-badge" style="background: linear-gradient(135deg, #34d399, #059669); box-shadow: 0 10px 24px rgba(16, 185, 129, 0.55), inset 0 2px 4px rgba(255,255,255,0.6);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4" stroke="#fde047"/></svg>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.74rem; color: #6ee7b7; font-weight:800;">فحص الإشعارات البنكية</div>
                    <div style="font-size: 0.88rem; font-weight: 900; color: #ffffff;">مطابقة وقيد محاسبي فوري</div>
                </div>
            </div>
            <div class="floating-card card-whatsapp">
                <div class="floating-3d-badge" style="background: linear-gradient(135deg, #4ade80, #16a34a); box-shadow: 0 10px 24px rgba(34, 197, 94, 0.55), inset 0 2px 4px rgba(255,255,255,0.6);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.74rem; color: #86efac; font-weight:800;">ربط واتساب وSMS الفوري</div>
                    <div style="font-size: 0.88rem; font-weight: 900; color: #ffffff;">إرسال الفواتير والكشوف تلقائياً</div>
                </div>
            </div>
            <div class="floating-card card-users">
                <div class="floating-3d-badge" style="background: linear-gradient(135deg, #fbbf24, #ea580c); box-shadow: 0 10px 24px rgba(245, 158, 11, 0.55), inset 0 2px 4px rgba(255,255,255,0.6);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.74rem; color: #fde68a; font-weight:800;">فروع ومستخدمون متصلون</div>
                    <div style="font-size: 0.88rem; font-weight: 900; color: #ffffff;"><span id="active-users-count">18</span> مستخدم نشط لحظياً</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Executive Promotional Highlights Showcase (Structured & High-Impact) -->
    <section class="exec-promo-showcase" aria-label="أبرز ركائز المنظومة">
        <div class="exec-promo-grid">
            <div class="exec-promo-card" style="--ep-bg: linear-gradient(135deg, #38bdf8, #2563eb); --ep-glow: rgba(56, 189, 248, 0.4);">
                <div class="exec-promo-icon">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                </div>
                <div>
                    <span class="exec-promo-tag">AI ERP 2026</span>
                    <div class="exec-promo-text">المحاسب الآلي الأول المدعوم بالذكاء الاصطناعي للشركات والمؤسسات</div>
                </div>
            </div>

            <div class="exec-promo-card" style="--ep-bg: linear-gradient(135deg, #a855f7, #6366f1); --ep-glow: rgba(168, 85, 247, 0.4);">
                <div class="exec-promo-icon">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <div>
                    <span class="exec-promo-tag" style="color:#d8b4fe; border-color:rgba(168,85,247,0.35); background:rgba(168,85,247,0.14);">حماية مطلقة</span>
                    <div class="exec-promo-text">عزل سحابي مشفر 100% ونطاق فرعي رسمي مستقل لكل شركة</div>
                </div>
            </div>

            <div class="exec-promo-card" style="--ep-bg: linear-gradient(135deg, #10b981, #059669); --ep-glow: rgba(16, 185, 129, 0.4);">
                <div class="exec-promo-icon">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                </div>
                <div>
                    <span class="exec-promo-tag" style="color:#6ee7b7; border-color:rgba(16,185,129,0.35); background:rgba(16,185,129,0.14);">ربط مصرفي وواتساب</span>
                    <div class="exec-promo-text">فحص ومطابقة الإشعارات البنكية وإرسال الفواتير والكشوف تلقائياً</div>
                </div>
            </div>

            <div class="exec-promo-card" style="--ep-bg: linear-gradient(135deg, #f59e0b, #ea580c); --ep-glow: rgba(245, 158, 11, 0.4);">
                <div class="exec-promo-icon">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                </div>
                <div>
                    <span class="exec-promo-tag" style="color:#fde68a; border-color:rgba(245,158,11,0.35); background:rgba(245,158,11,0.14);">استمرارية بلا انقطاع</span>
                    <div class="exec-promo-text">تقنية العمل المزدوج (Online &amp; Offline) بسرعة استجابة صفرية التأخير</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Partners Marquee -->
    <section class="partners">
        <p>🏆 يثق بمنظومة السيطرة نخبة الشركات والمصانع والمؤسسات المالية</p>
        <div class="marquee-wrapper" id="partners-marquee">
            <a href="#" class="partner-logo"><img src="assets/logo_maqayis.png?v=saytara_gold_v4" alt="السيطرة" loading="lazy"> السيطرة</a>
            <a href="#" class="partner-logo"><img src="assets/logo_alasaad.png" alt="مصنع الأسعد" loading="lazy"> مصنع الأسعد</a>
            <a href="#" class="partner-logo"><img src="assets/logo_omega.png" alt="أوميغا" loading="lazy"> أوميغا</a>
            <a href="#" class="partner-logo"><img src="assets/logo_bok.png" alt="بنك الخرطوم" loading="lazy"> بنك الخرطوم</a>
            <a href="#" class="partner-logo"><img src="assets/logo_fcb.png" alt="بنك المزارع" loading="lazy"> بنك المزارع</a>
            <a href="#" class="partner-logo"><img src="assets/logo_maqayis.png?v=saytara_gold_v4" alt="السيطرة" loading="lazy"> السيطرة</a>
            <a href="#" class="partner-logo"><img src="assets/logo_alasaad.png" alt="مصنع الأسعد" loading="lazy"> مصنع الأسعد</a>
            <a href="#" class="partner-logo"><img src="assets/logo_omega.png" alt="أوميغا" loading="lazy"> أوميغا</a>
            <a href="#" class="partner-logo"><img src="assets/logo_bok.png" alt="بنك الخرطوم" loading="lazy"> بنك الخرطوم</a>
            <a href="#" class="partner-logo"><img src="assets/logo_fcb.png" alt="بنك المزارع" loading="lazy"> بنك المزارع</a>
        </div>
    </section>

    <!-- Features Section with 3D Layered Isometric Icons -->
    <section class="features" id="features">
        <div class="features-grid-overlay"></div>

        <span class="section-eyebrow">🌟 هندسة برمجية بمواصفات عالمية</span>
        <h2 class="section-title">إمكانيات جبارة تغنيك عن عشرات البرامج</h2>
        <p class="section-subtitle">صممنا كل وحدة في نظام السيطرة بأيقونات وواجهات ثلاثية الأبعاد فائقة الوضوح، لتنجز أعقد العمليات المالية والمخزنية والرقابية في أجزاء من الثانية.</p>

        <div class="features-grid">
            <!-- Feature 1: 3D Financial Ledger Cube -->
            <div class="feature-card" style="--card-accent: #38bdf8;">
                <div class="icon-3d-stage">
                    <div class="icon-3d-pedestal" style="background: linear-gradient(135deg, #38bdf8 0%, #0284c7 52%, #1d4ed8 100%); --icon-glow: rgba(56, 189, 248, 0.78);">
                        <svg class="icon-3d-svg" viewBox="0 0 64 64" fill="none">
                            <polygon points="32,6 56,18 32,30 8,18" fill="#e0f2fe"/>
                            <polygon points="8,18 32,30 32,56 8,44" fill="#38bdf8"/>
                            <polygon points="56,18 32,30 32,56 56,44" fill="#1d4ed8"/>
                            <rect x="19" y="25" width="7" height="17" rx="3" fill="#fde047"/>
                            <rect x="29" y="18" width="7" height="24" rx="3" fill="#4ade80"/>
                            <rect x="39" y="11" width="7" height="31" rx="3" fill="#ffffff"/>
                        </svg>
                    </div>
                </div>
                <h3>إدارة مالية وشجرة حسابات ذكية</h3>
                <p>قيود يومية آلية، مراكز تكلفة، تعدد عملات وأسعار صرف حية، مع قوائم دخل وميزانيات عمومية وكشوف حساب تفصيلية تُبنى لحظياً بدقة 100%.</p>
                <span class="feature-tag">📊 دقة محاسبية دولية IFRS</span>
            </div>

            <!-- Feature 2: 3D AI Auditor & Bank Receipt Scanner -->
            <div class="feature-card" style="--card-accent: #c084fc; border-color: rgba(192, 132, 252, 0.42);">
                <div class="icon-3d-stage">
                    <div class="icon-3d-pedestal" style="background: linear-gradient(135deg, #d8b4fe 0%, #9333ea 52%, #4f46e5 100%); --icon-glow: rgba(192, 132, 252, 0.82);">
                        <svg class="icon-3d-svg" viewBox="0 0 64 64" fill="none">
                            <path d="M32 6L54 16V32C54 46 44 55 32 60C20 55 10 46 10 32V16L32 6Z" fill="url(#aiShield3d)" stroke="#ffffff" stroke-width="2.4"/>
                            <circle cx="32" cy="31" r="11" fill="#2e1065" stroke="#38bdf8" stroke-width="2.6"/>
                            <path d="M27 31L30.5 34.5L37.5 27.5" stroke="#4ade80" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/>
                            <line x1="14" y1="24" x2="50" y2="24" stroke="#fde047" stroke-width="2.2" stroke-dasharray="4 3"/>
                            <defs>
                                <linearGradient id="aiShield3d" x1="10" y1="6" x2="54" y2="60" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#f0abfc"/>
                                    <stop offset="1" stop-color="#6366f1"/>
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>
                </div>
                <h3 style="background: linear-gradient(135deg, #ffffff, #e9d5ff, #38bdf8); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">المدقق الذكي وفحص الإشعارات بالـ AI</h3>
                <p>يقرأ الإشعارات البنكية المرسلة بالواتساب، يتحقق من رقم العملية والمبلغ، يكتشف التزوير أو التكرار، ويقيد السند المالي في حساب العميل تلقائياً.</p>
                <span class="feature-tag" style="color:#e9d5ff; border-color:rgba(192,132,252,0.5);">🤖 حصرياً في السيطرة AI</span>
            </div>

            <!-- Feature 3: 3D Isometric Smart Warehouse -->
            <div class="feature-card" style="--card-accent: #fbbf24;">
                <div class="icon-3d-stage">
                    <div class="icon-3d-pedestal" style="background: linear-gradient(135deg, #fde047 0%, #f59e0b 52%, #ea580c 100%); --icon-glow: rgba(251, 191, 36, 0.80);">
                        <svg class="icon-3d-svg" viewBox="0 0 64 64" fill="none">
                            <polygon points="32,8 56,20 32,32 8,20" fill="#fef9c3"/>
                            <polygon points="8,20 32,32 32,56 8,44" fill="#fbbf24"/>
                            <polygon points="56,20 32,32 32,56 56,44" fill="#c2410c"/>
                            <polygon points="24,14 40,22 32,26 16,18" fill="#ffffff" opacity="0.92"/>
                            <line x1="32" y1="32" x2="32" y2="56" stroke="#ffffff" stroke-width="2.2"/>
                        </svg>
                    </div>
                </div>
                <h3>هندسة مخازن ومستودعات متعددة</h3>
                <p>رقابة لحظية على الأرصدة الفعلية والمحجوزة والمتاحة، جرد ذكي بالباركود، أوامر استلام وتسليم مخزني (GRN/GDN)، وتنبيهات استباقية للنواقص.</p>
                <span class="feature-tag">📦 جرد ومطابقة صفرية الأخطاء</span>
            </div>

            <!-- Feature 4: 3D Cloud POS & Instant Invoicing -->
            <div class="feature-card" style="--card-accent: #34d399;">
                <div class="icon-3d-stage">
                    <div class="icon-3d-pedestal" style="background: linear-gradient(135deg, #6ee7b7 0%, #10b981 52%, #047857 100%); --icon-glow: rgba(52, 211, 153, 0.78);">
                        <svg class="icon-3d-svg" viewBox="0 0 64 64" fill="none">
                            <rect x="10" y="14" width="44" height="34" rx="7" fill="#065f46" stroke="#ffffff" stroke-width="2.5"/>
                            <rect x="16" y="20" width="20" height="14" rx="3" fill="#6ee7b7"/>
                            <rect x="40" y="20" width="8" height="6" rx="2" fill="#fde047"/>
                            <rect x="40" y="29" width="8" height="5" rx="2" fill="#ffffff"/>
                            <path d="M20 48H44L48 56H16L20 48Z" fill="#a7f3d0"/>
                        </svg>
                    </div>
                </div>
                <h3>مبيعات ونقاط بيع (POS) فائقة السرعة</h3>
                <p>شاشة مبيعات وكاشير تدعم الباركود واللمس والبيع النقدي والآجل وتجزئة الفواتير وحجوزات البضاعة، مع طباعة حرارية وA4 ومشاركة فورية.</p>
                <span class="feature-tag">⚡ إصدار الفاتورة في أقل من ثانية</span>
            </div>

            <!-- Feature 5: 3D Holographic BI Analytics -->
            <div class="feature-card" style="--card-accent: #22d3ee;">
                <div class="icon-3d-stage">
                    <div class="icon-3d-pedestal" style="background: linear-gradient(135deg, #67e8f9 0%, #06b6d4 52%, #0284c7 100%); --icon-glow: rgba(34, 211, 238, 0.80);">
                        <svg class="icon-3d-svg" viewBox="0 0 64 64" fill="none">
                            <circle cx="30" cy="34" r="20" fill="#0369a1" stroke="#e0f2fe" stroke-width="2.6"/>
                            <path d="M30 14A20 20 0 0 1 50 34H30V14Z" fill="#fde047"/>
                            <path d="M34 10A20 20 0 0 1 54 30H34V10Z" fill="#67e8f9" stroke="#ffffff" stroke-width="2"/>
                            <circle cx="24" cy="38" r="4.5" fill="#ffffff"/>
                        </svg>
                    </div>
                </div>
                <h3>ذكاء أعمال وتقارير تنفيذية تفاعلية</h3>
                <p>لوحات قيادة حية للمدير العام تعرض صافي الأرباح، أعمار الديون، الأصناف الأكثر ربحية، والتدفقات النقدية المتوقعة لاتخاذ قرارات استراتيجية واثقة.</p>
                <span class="feature-tag">📈 رؤية تنفيذية شاملة 360°</span>
            </div>

            <!-- Feature 6: 3D WhatsApp & SMS Automation -->
            <div class="feature-card" style="--card-accent: #4ade80;">
                <div class="icon-3d-stage">
                    <div class="icon-3d-pedestal" style="background: linear-gradient(135deg, #86efac 0%, #22c55e 52%, #15803d 100%); --icon-glow: rgba(74, 222, 128, 0.80);">
                        <svg class="icon-3d-svg" viewBox="0 0 64 64" fill="none">
                            <path d="M32 10C19.8 10 10 19.3 10 30.8C10 35.4 11.6 39.7 14.3 43.2L11.5 53L21.8 50.3C24.9 51.8 28.3 52.6 32 52.6C44.2 52.6 54 43.3 54 31.8C54 20.3 44.2 10 32 10Z" fill="#dcfce7" stroke="#ffffff" stroke-width="2.5"/>
                            <path d="M25 23C24 23 22 24.5 22 27.5C22 32 27 38.5 34.5 41.5C37.5 42.5 40 41.5 41 39.5L37.5 36.5L34.5 38C31.5 36.5 28.5 33.5 27 30.5L28.5 27.5L25 23Z" fill="#15803d"/>
                        </svg>
                    </div>
                </div>
                <h3>منظومة واتساب وSMS مستقلة لكل شركة</h3>
                <p>اربط رقم واتساب شركتك بمسح QR واحد لإرسال الفواتير وسندات القبض والصرف وكشوف الحساب تلقائياً، مع دعم إرسال رموز التحقق OTP عبر واتساب وSMS والبريد.</p>
                <span class="feature-tag">💬 تواصل آلي فوري مع العملاء</span>
            </div>

            <!-- Feature 7: 3D HR & Payroll Engine -->
            <div class="feature-card" style="--card-accent: #fb7185;">
                <div class="icon-3d-stage">
                    <div class="icon-3d-pedestal" style="background: linear-gradient(135deg, #fda4af 0%, #f43f5e 52%, #be123c 100%); --icon-glow: rgba(251, 113, 133, 0.80);">
                        <svg class="icon-3d-svg" viewBox="0 0 64 64" fill="none">
                            <circle cx="26" cy="22" r="9" fill="#ffe4e6" stroke="#ffffff" stroke-width="2.2"/>
                            <path d="M12 48C12 39.5 18.2 34 26 34C33.8 34 40 39.5 40 48" fill="#fda4af" stroke="#ffffff" stroke-width="2.2"/>
                            <rect x="34" y="24" width="20" height="26" rx="5" fill="#fde047" stroke="#ffffff" stroke-width="2.2"/>
                            <line x1="39" y1="32" x2="49" y2="32" stroke="#881337" stroke-width="2.8" stroke-linecap="round"/>
                            <line x1="39" y1="39" x2="46" y2="39" stroke="#881337" stroke-width="2.8" stroke-linecap="round"/>
                        </svg>
                    </div>
                </div>
                <h3>شؤون الموظفين ومسير الرواتب الآلي</h3>
                <p>إدارة متكاملة لملفات الموظفين، العقود، الحضور والانصراف، السلف، البدلات، والاستقطاعات، مع صرف وترحيل الرواتب للخزينة أو البنك بضغطة زر.</p>
                <span class="feature-tag">👥 أتمتة كاملة للموارد البشرية</span>
            </div>

            <!-- Feature 8: 3D Cyber Vault & Multi-Tenant Isolation -->
            <div class="feature-card" style="--card-accent: #818cf8;">
                <div class="icon-3d-stage">
                    <div class="icon-3d-pedestal" style="background: linear-gradient(135deg, #a5b4fc 0%, #6366f1 52%, #4338ca 100%); --icon-glow: rgba(129, 140, 248, 0.82);">
                        <svg class="icon-3d-svg" viewBox="0 0 64 64" fill="none">
                            <rect x="14" y="26" width="36" height="28" rx="7" fill="#c7d2fe" stroke="#ffffff" stroke-width="2.6"/>
                            <path d="M22 26V19C22 13.5 26.5 9 32 9C37.5 9 42 13.5 42 19V26" stroke="#fde047" stroke-width="4.2" stroke-linecap="round"/>
                            <circle cx="32" cy="38" r="4.5" fill="#312e81"/>
                            <path d="M32 42V48" stroke="#312e81" stroke-width="3.2" stroke-linecap="round"/>
                        </svg>
                    </div>
                </div>
                <h3>أمان سيبراني وعزل سحابي للشركات</h3>
                <p>تشفير متقدم، حماية ببصمة الجهاز المعتمدة (Device Trust)، صلاحيات دقيقة لكل موظف وشاشة، ونسخ احتياطي سحابي يومي يضمن أمان بياناتك 100%.</p>
                <span class="feature-tag">🔒 درع حماية مؤسسي متكامل</span>
            </div>
        </div>
    </section>

    <!-- Why Enterprises Choose Magaiees Section (Antigravity 3D Icons) -->
    <section class="capabilities-showcase" id="capabilities">
        <span class="section-eyebrow">💎 لماذا تختار الشركات الكبرى منظومة السيطرة؟</span>
        <h2 class="section-title" style="font-size: 2.5rem; margin-bottom: 50px;">مصمم ليمنح مؤسستك التفوق التنافسي المطلق</h2>
        <div class="cap-grid">
            <!-- Antigravity 3D Icon 1: Dedicated Cloud Subdomain & SSL Shield -->
            <div class="cap-box" style="--ag-accent: #38bdf8; --ag-glow: rgba(56, 189, 248, 0.72); --ag-bg: linear-gradient(135deg, #38bdf8 0%, #0284c7 52%, #1d4ed8 100%);">
                <div class="antigravity-3d-stage">
                    <div class="antigravity-orbit-ring"></div>
                    <div class="antigravity-orb">
                        <svg viewBox="0 0 64 64" fill="none">
                            <ellipse cx="32" cy="30" rx="20" ry="20" fill="url(#agGlobe1)" stroke="#e0f2fe" stroke-width="2"/>
                            <ellipse cx="32" cy="30" rx="10" ry="20" stroke="#7dd3fc" stroke-width="1.6" stroke-dasharray="3 2"/>
                            <line x1="12" y1="30" x2="52" y2="30" stroke="#7dd3fc" stroke-width="1.6"/>
                            <path d="M44 34L54 38V46C54 52 49.5 56 44 58C38.5 56 34 52 34 46V38L44 34Z" fill="#fde047" stroke="#ffffff" stroke-width="2"/>
                            <path d="M40.5 46L43 48.5L48 43.5" stroke="#0f172a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <defs>
                                <linearGradient id="agGlobe1" x1="12" y1="10" x2="52" y2="50" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#38bdf8"/>
                                    <stop offset="1" stop-color="#1e3a8a"/>
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>
                    <div class="antigravity-floor-shadow"></div>
                </div>
                <div>
                    <h4>رابط ونطاق سحابي خاص بشركتك</h4>
                    <p>تحصل كل شركة فور اشتراكها على نطاق فرعي رسمي مستقل بشهادة أمان SSL خاصة، مع عزل تام لقاعدة بياناتها ومستخدميها.</p>
                </div>
            </div>

            <!-- Antigravity 3D Icon 2: Multi-Device 3D Constellation -->
            <div class="cap-box" style="--ag-accent: #c084fc; --ag-glow: rgba(192, 132, 252, 0.72); --ag-bg: linear-gradient(135deg, #d8b4fe 0%, #9333ea 52%, #4f46e5 100%);">
                <div class="antigravity-3d-stage">
                    <div class="antigravity-orbit-ring"></div>
                    <div class="antigravity-orb" style="animation-delay: -1.1s;">
                        <svg viewBox="0 0 64 64" fill="none">
                            <rect x="8" y="12" width="38" height="26" rx="5" fill="#312e81" stroke="#e9d5ff" stroke-width="2"/>
                            <rect x="13" y="17" width="16" height="10" rx="2" fill="#38bdf8"/>
                            <rect x="36" y="24" width="18" height="28" rx="4" fill="url(#agPhone2)" stroke="#ffffff" stroke-width="2"/>
                            <circle cx="45" cy="47" r="2" fill="#fde047"/>
                            <path d="M20 38H34L37 44H17L20 38Z" fill="#c084fc"/>
                            <defs>
                                <linearGradient id="agPhone2" x1="36" y1="24" x2="54" y2="52" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#f472b6"/>
                                    <stop offset="1" stop-color="#7e22ce"/>
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>
                    <div class="antigravity-floor-shadow" style="animation-delay: -1.1s;"></div>
                </div>
                <div>
                    <h4>يعمل على الحاسوب والآيباد والهاتف</h4>
                    <p>واجهات مخصصة للمحاسبين على الشاشات الكبيرة، وتطبيق ميداني فائق السرعة للمديرين والمندوبين على الهواتف الذكية.</p>
                </div>
            </div>

            <!-- Antigravity 3D Icon 3: Offline-First Quantum Sync Core -->
            <div class="cap-box" style="--ag-accent: #34d399; --ag-glow: rgba(52, 211, 153, 0.72); --ag-bg: linear-gradient(135deg, #6ee7b7 0%, #10b981 52%, #047857 100%);">
                <div class="antigravity-3d-stage">
                    <div class="antigravity-orbit-ring"></div>
                    <div class="antigravity-orb" style="animation-delay: -2.2s;">
                        <svg viewBox="0 0 64 64" fill="none">
                            <path d="M20 42H46C51.5 42 56 37.5 56 32C56 26.8 52 22.5 46.8 22C44.8 14.5 38 9 30 9C20.6 9 13 16.6 13 26C13 26.8 13.1 27.6 13.2 28.3C9.6 30 7 33.7 7 38C7 43.5 11.5 48 17 48" fill="url(#agCloud3)" stroke="#d1fae5" stroke-width="2"/>
                            <circle cx="32" cy="36" r="12" fill="#064e3b" stroke="#fde047" stroke-width="2.2"/>
                            <path d="M33 28L26 37H32L31 44L38 35H32L33 28Z" fill="#fde047"/>
                            <defs>
                                <linearGradient id="agCloud3" x1="7" y1="9" x2="56" y2="48" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#34d399"/>
                                    <stop offset="1" stop-color="#047857"/>
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>
                    <div class="antigravity-floor-shadow" style="animation-delay: -2.2s;"></div>
                </div>
                <div>
                    <h4>تقنية Offline-First لا تتوقف أبداً</h4>
                    <p>حتى عند انقطاع الإنترنت، يواصل النظام إصدار الفواتير والسندات وحفظها محلياً ثم يزامنها تلقائياً مع السحابة فور عودة الاتصال.</p>
                </div>
            </div>

            <!-- Antigravity 3D Icon 4: 60-Second Antigravity Warp Rocket -->
            <div class="cap-box" style="--ag-accent: #fbbf24; --ag-glow: rgba(251, 191, 36, 0.72); --ag-bg: linear-gradient(135deg, #fde047 0%, #f59e0b 52%, #ea580c 100%);">
                <div class="antigravity-3d-stage">
                    <div class="antigravity-orbit-ring"></div>
                    <div class="antigravity-orb" style="animation-delay: -3.1s;">
                        <svg viewBox="0 0 64 64" fill="none">
                            <path d="M32 8C39 14 43 24 43 35L32 42L21 35C21 24 25 14 32 8Z" fill="url(#agRocket4)" stroke="#ffffff" stroke-width="2"/>
                            <circle cx="32" cy="25" r="5" fill="#0f172a" stroke="#38bdf8" stroke-width="2"/>
                            <path d="M21 31L13 39L21 41V31Z" fill="#fde047"/>
                            <path d="M43 31L51 39L43 41V31Z" fill="#fde047"/>
                            <path d="M27 42L32 56L37 42H27Z" fill="#38bdf8"/>
                            <defs>
                                <linearGradient id="agRocket4" x1="21" y1="8" x2="43" y2="42" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#fef08a"/>
                                    <stop offset="1" stop-color="#f97316"/>
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>
                    <div class="antigravity-floor-shadow" style="animation-delay: -3.1s;"></div>
                </div>
                <div>
                    <h4>جاهزية فورية خلال 60 ثانية</h4>
                    <p>بدون خوادم معقدة أو تكاليف تأسيس باهظة؛ اختر باقتك، أنشئ حساب شركتك، وابدأ العمل الفوري بكافة الوحدات المحاسبية والمخزنية.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Pricing Section -->
    <section class="pricing" id="pricing">
        <div class="features-grid-overlay"></div>

        <span class="section-eyebrow">🚀 استثمر في مستقبل شركتك</span>
        <h2 class="section-title">اختر الباقة المناسبة لطموح مؤسستك</h2>
        <p class="section-subtitle">خطط اشتراك مرنة ومدروسة تناسب الشركات الناشئة، المصانع، والمؤسسات الكبرى. جميع الباقات تشمل التحديثات المجانية والدعم الفني.</p>

        <div class="pricing-grid" id="pricing-grid">
            <div class="plan-card">
                <h3 class="plan-name">باقة الأساسية</h3>
                <div class="plan-price">50<span>$</span><span>/شهرياً</span></div>
                <ul class="plan-features">
                    <li>حتى 5 مستخدمين</li>
                    <li>مساحة تخزينية 10 GB</li>
                    <li>دعم فني وتحديثات مستمرة</li>
                    <li>نسخ احتياطي يومي تلقائي</li>
                </ul>
                <a href="register.php?plan=1" class="btn-nav" style="width:100%; justify-content:center; background:rgba(255,255,255,0.05);">اختيار الباقة</a>
            </div>
            <div class="plan-card recommended">
                <div class="plan-badge">الأكثر شيوعاً</div>
                <h3 class="plan-name">باقة المتقدمة</h3>
                <div class="plan-price">120<span>$</span><span>/شهرياً</span></div>
                <ul class="plan-features">
                    <li>حتى 20 مستخدمين</li>
                    <li>مساحة تخزينية 50 GB</li>
                    <li>دعم فني وتحديثات مستمرة</li>
                    <li>نسخ احتياطي يومي تلقائي</li>
                </ul>
                <a href="register.php?plan=2" class="btn-primary" style="width:100%; border-radius:12px;">اختيار الباقة</a>
            </div>
            <div class="plan-card">
                <h3 class="plan-name">باقة الشركات (VIP)</h3>
                <div class="plan-price">300<span>$</span><span>/شهرياً</span></div>
                <ul class="plan-features">
                    <li>حتى 100 مستخدمين</li>
                    <li>مساحة تخزينية 200 GB</li>
                    <li>دعم فني وتحديثات مستمرة</li>
                    <li>نسخ احتياطي يومي تلقائي</li>
                </ul>
                <a href="register.php?plan=3" class="btn-nav" style="width:100%; justify-content:center; background:rgba(255,255,255,0.05);">اختيار الباقة</a>
            </div>
        </div>
    </section>

    <!-- Sovereign Final Conversion CTA Spotlight -->
    <section class="cta-spotlight-section">
        <div class="cta-spotlight-box reveal-item">
            <div class="cta-slogan-pill">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fde047" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4" stroke="#34d399"/></svg>
                <span>«رصدٌ دقيق لأصغر التفاصيل، وسيطرةٌ كاملة على حسابات شركتك.»</span>
            </div>
            <h2>اجعل شركتك تعمل بدقة المؤسسات الكبرى اليوم</h2>
            <p>
                ابدأ الآن بدون خوادم أو تعقيدات تأسيس؛ أنشئ مساحة شركتك السحابية المستقلة في أقل من دقيقة وتمتع برقابة مالية ومخزنية شاملة مدعومة بالذكاء الاصطناعي.
            </p>
            <div class="cta-trust-pills">
                <span class="cta-trust-pill"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#34d399" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg> تفعيل فوري خلال 60 ثانية</span>
                <span class="cta-trust-pill"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2.4"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> عزل وتشفير سيادي 100%</span>
                <span class="cta-trust-pill"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#fbbf24" stroke-width="2.4"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg> تحقق وإشعارات عبر SMS والواتساب</span>
            </div>
            <div class="hero-cta-group" style="justify-content:center; margin-bottom:0;">
                <a href="register.php" class="btn-primary" style="padding: 1.15rem 2.8rem; font-size: 1.18rem;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fde047" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                    <span>اشترك الآن وابدأ تجربتك فوراً</span>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                </a>
                <a href="login.php" class="btn-secondary-hero">
                    <span>🔐 بوابة دخول المشتركين</span>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="footer-grid">
            <!-- Column 1: About -->
            <div class="footer-col">
                <a href="#" class="logo" style="margin-bottom: 20px;">
                    <div class="logo-3d-cube" style="width:42px; height:42px; background:transparent !important; box-shadow:none !important; padding:0;">
                        <img src="assets/logo.png?v=saytara_gold_v4" alt="شعار السيطرة" style="width:40px; height:40px; object-fit:contain; filter:drop-shadow(0 4px 10px rgba(56,189,248,0.45));">
                    </div>
                    السيطرة
                </a>
                <p>نظام السيطرة (AL-SAYTARA) هو منصة سحابية عالمية متكاملة لإدارة موارد المؤسسات (ERP)، صُمم خصيصاً لتمكين الشركات من أتمتة حساباتها، مخازنها، ومبيعاتها بالذكاء الاصطناعي لتحقيق نمو ذكي ومستدام.</p>
            </div>

            <!-- Column 2: Our Company -->
            <div class="footer-col">
                <h4>شركتنا</h4>
                <ul class="footer-links">
                    <li><a href="#features">مميزات النظام</a></li>
                    <li><a href="#pricing">باقات الاشتراك</a></li>
                    <li><a href="#" id="open-about">من نحن</a></li>
                    <li><a href="#" id="open-vision">رؤيتنا وقيمنا</a></li>
                </ul>
            </div>

            <!-- Column 3: Brand Assets -->
            <div class="footer-col">
                <h4>الهوية البصرية</h4>
                <ul class="footer-links">
                    <li><a href="#" id="open-brand-assets">أصول العلامة التجارية</a></li>
                    <li><a href="#" id="open-logo-guide">دليل استخدام الشعار</a></li>
                    <li><a href="#" id="open-colors">مجموعة الألوان المعتمدة</a></li>
                    <li><a href="assets/logo_maqayis.png" download id="open-brand-pack">تحميل حزمة الهوية الرسمية</a></li>
                </ul>
            </div>

            <!-- Column 4: Contact Us -->
            <div class="footer-col">
                <h4>اتصل بنا</h4>
                <ul class="footer-contact">
                    <li>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <a href="tel:0096894700105">+968 9470 0105</a>
                    </li>
                    <li>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        <a href="mailto:magaiees00105@gmail.com">magaiees00105@gmail.com</a>
                    </li>
                    <li>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>سلطنة عمان</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; 2026 مؤسسة السيطرة التجارية. جميع الحقوق محفوظة.</p>
            <div class="footer-bottom-links">
                <a href="#" id="open-privacy">سياسة الخصوصية</a>
                <a href="magaiees-privacy.html" target="_blank">وثيقة الخصوصية الكاملة</a>
                <a href="#">شروط الخدمة</a>
            </div>
        </div>
    </footer>

    <!-- Privacy Policy Modal -->
    <div class="modal" id="privacy-modal">
        <div class="modal-content">
            <span class="close-modal" id="close-privacy">&times;</span>
            <h3>قانون حماية الخصوصية</h3>
            <div class="modal-body">
                <p>مرحباً بكم في منصة <strong>السيطرة (AL-SAYTARA)</strong>. نحن نولي أقصى درجات الأهمية لحماية خصوصية بياناتكم وأمن معلوماتكم الشخصية والمالية.</p>
                <h4>1. جمع المعلومات واستخدامها</h4>
                <p>نقوم بجمع البيانات اللازمة لتقديم وإدارة الخدمات السحابية بفعالية، ويشمل ذلك معلومات الاتصال، بيانات الحساب الشخصي، وتفضيلات النظام. نضمن استخدام هذه البيانات فقط للأغراض التشغيلية وتحسين تجربة المستخدم.</p>
                <h4>2. حماية البيانات وأمنها</h4>
                <p>نطبق بروتوكولات أمان متطورة وتشفير كامل للبيانات (End-to-End Encryption) لمنع أي وصول غير مصرح به أو تسريب للمعلومات. بياناتكم تُخزن في مراكز بيانات سحابية آمنة ومحمية بصفة مستمرة.</p>
                <h4>3. مشاركة البيانات مع أطراف ثالثة</h4>
                <p>نحن لا نقوم ببيع، تأجير، أو مشاركة بياناتكم الخاصة أو التجارية مع أي جهة خارجية أو أطراف ثالثة لأغراض تسويقية مطلقاً، إلا في الحالات التي يتطلبها القانون أو بموافقتكم الصريحة.</p>
                <h4>4. التحديثات والتعديلات</h4>
                <p>قد نقوم بتحديث سياسة الخصوصية هذه من وقت لآخر لتعكس التغييرات في ممارساتنا أو المتطلبات القانونية. سيتم إشعاركم بأي تغييرات جوهرية عبر المنصة.</p>
                <h4>5. التواصل معنا</h4>
                <p>إذا كانت لديكم أي استفسارات أو مخاوف بشأن سياسة الخصوصية أو معالجة بياناتكم، يسعدنا تواصلكم معنا مباشرة عبر البريد الإلكتروني <a href="mailto:magaiees00105@gmail.com" style="color:var(--primary-accent); text-decoration:none;">magaiees00105@gmail.com</a>.</p>
            </div>
        </div>
    </div>

    <!-- About Us & Innovations Modal -->
    <div class="modal" id="about-modal">
        <div class="modal-content">
            <span class="close-modal" id="close-about">&times;</span>
            <h3>من نحن وابتكارات السيطرة</h3>
            <div class="modal-body">
                <p>تأسست <strong>مؤسسة السيطرة التجارية</strong> برؤية طموحة تهدف لتمكين قطاع الأعمال في سلطنة عُمان والوطن العربي من خلال ابتكار حلول برمجية سحابية ذكية وموثوقة بالكامل. نحن لا نقدم مجرد برمجيات، بل نبني بيئات عمل متكاملة تقود المستقبل.</p>
                <h4>⚡ المحاسب الآلي (Automated Accountant)</h4>
                <p>يمثل المحاسب الآلي في السيطرة ثورة في طريقة إدارة الدفاتر المحاسبية. يقوم النظام تلقائياً وبشكل مستقل بـ:</p>
                <ul style="margin-right:20px; color:var(--text-secondary); margin-bottom:15px; list-style-type:square; line-height:1.7;">
                    <li>تحليل الفواتير والمستندات واستخراج البيانات آلياً دون تدخل بشري.</li>
                    <li>توليد قيود اليومية المتوازنة فورياً وترحيلها لدفاتر الأستاذ والميزانية.</li>
                    <li>اكتشاف وتصحيح الأخطاء الحسابية وتطابق ميزان المراجعة بنسبة دقة تصل إلى 99.9%.</li>
                </ul>
                <h4>🧠 تقنيات الذكاء الاصطناعي (AI Core)</h4>
                <p>تم دمج الذكاء الاصطناعي في صميم نظام السيطرة ليقدم للشركات تحليلات تنبؤية فائقة الذكاء:</p>
                <ul style="margin-right:20px; color:var(--text-secondary); margin-bottom:15px; list-style-type:square; line-height:1.7;">
                    <li><strong>التنبؤ بالتدفقات النقدية:</strong> تحليل سلوك الإيرادات والمصروفات للتنبؤ بالفترات المالية القادمة.</li>
                    <li><strong>توصيات خفض التكاليف:</strong> خوارزميات ذكية تقارن المصروفات وتقترح حلولاً ذكية لزيادة الهوامش الربحية.</li>
                    <li><strong>تحليل المبيعات:</strong> التعرف على سلوك العملاء وتوقع ذروة الطلب على المنتجات.</li>
                </ul>
                <h4>📦 نظام المستودعات والمخازن الذكي</h4>
                <p>نقدم لك حلاً متطوراً للمخازن يمنع تكدس البضائع أو نفادها:</p>
                <ul style="margin-right:20px; color:var(--text-secondary); margin-bottom:15px; list-style-type:square; line-height:1.7;">
                    <li>مراقبة لحظية وتنبيهات أوتوماتيكية عند وصول الأصناف لـ "حد الطلب".</li>
                    <li>إدارة مرنة للتحويلات بين الفروع والمخازن المتعددة مع تتبع الباركود.</li>
                    <li>تحليل معدلات ركود ودوران البضائع لرفع كفاءة رأس المال المستثمر.</li>
                </ul>
                <h4>📊 التقارير المالية والإدارية الفورية</h4>
                <p>لا مزيد من الانتظار لنهاية الشهر أو العام المالي. بضغطة زر واحدة، يصدر النظام تقارير متوافقة مع المعايير الدولية (IFRS) وقوانين الضرائب المحلية، بما يشمل: قوائم الدخل، الميزانية العمومية، تقارير أداء المبيعات، والإقرارات الضريبية الجاهزة للتقديم.</p>
            </div>
        </div>
    </div>

    <!-- Our Vision & Values Modal -->
    <div class="modal" id="vision-modal">
        <div class="modal-content">
            <span class="close-modal" id="close-vision">&times;</span>
            <h3>رؤيتنا وقيمنا ومميزات السيطرة</h3>
            <div class="modal-body">
                <h4>🎯 رؤيتنا</h4>
                <p>أن نصبح الشريك الرقمي السحابي الأول والأكثر وثوقاً لكافة الشركات والمؤسسات في الشرق الأوسط، والمحرك الأساسي الذي يقود الأعمال التجارية نحو الكفاءة والنمو الذكي باستخدام الذكاء الاصطناعي دون تعقيد.</p>
                <h4>💎 قيمنا الراسخة</h4>
                <ul style="margin-right:20px; color:var(--text-secondary); margin-bottom:15px; list-style-type:square; line-height:1.7;">
                    <li><strong>الدقة المتناهية:</strong> صفر أخطاء محاسبية بفضل الأتمتة المتقدمة.</li>
                    <li><strong>الأمن السيبراني:</strong> تشفير كامل لبياناتك وحساباتك وفق أعلى المعايير العالمية.</li>
                    <li><strong>الابتكار المستمر:</strong> مواكبة متواصلة للتحديثات والتكنولوجيا.</li>
                    <li><strong>الشفافية وسهولة الاستخدام:</strong> نظام محاسبي قوي بواجهات تفاعلية يفهمها الجميع.</li>
                </ul>
                <div style="text-align:center; margin-top:25px; padding:15px; background:rgba(59,130,246,0.1); border-radius:12px; border:1px solid rgba(59,130,246,0.2);">
                    <p style="color:#fff; font-weight:700; margin-bottom:10px;">انضم إلى مئات الشركات التي تدير أعمالها بذكاء مع السيطرة!</p>
                    <a href="#pricing" class="btn-primary" style="padding:8px 20px; font-size:1rem; border-radius:8px;" onclick="document.getElementById('vision-modal').classList.remove('show'); document.body.style.overflow='auto';">ابدأ تجربتك المجانية الآن</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Brand Assets & Logo Guidelines Modal -->
    <div class="modal" id="brand-modal">
        <div class="modal-content">
            <span class="close-modal" id="close-brand">&times;</span>
            <h3>الهوية البصرية وأصول العلامة التجارية</h3>
            <div class="modal-body">
                <p>تعبّر الهوية البصرية لنظام <strong>السيطرة (AL-SAYTARA)</strong> عن الاحترافية، السرعة، والابتكار التقني.</p>
                <h4>⚡ الشعار الرسمي ودلالاته</h4>
                <p>يمثل شعار الصاعقة ⚡ الكفاءة والذكاء في معالجة البيانات، ويعبر عن السرعة الفائقة والربط التقني المتكامل.</p>
                <h4>🎨 الألوان المعتمدة (Brand Colors)</h4>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(130px, 1fr)); gap:15px; margin:20px 0;">
                    <div style="background:#38bdf8; border-radius:12px; padding:15px; text-align:center; color:#020617; font-weight:bold;">
                        الأزرق السيبراني
                        <div style="font-size:0.85rem; font-weight:normal; margin-top:5px; font-family:monospace;">#38BDF8</div>
                    </div>
                    <div style="background:#8b5cf6; border-radius:12px; padding:15px; text-align:center; color:#fff; font-weight:bold;">
                        البنفسجي الذكي
                        <div style="font-size:0.85rem; font-weight:normal; margin-top:5px; font-family:monospace;">#8B5CF6</div>
                    </div>
                    <div style="background:#020617; border-radius:12px; padding:15px; text-align:center; color:#fff; font-weight:bold; border:1px solid rgba(255,255,255,0.1);">
                        الأسود الملكي
                        <div style="font-size:0.85rem; font-weight:normal; margin-top:5px; font-family:monospace;">#020617</div>
                    </div>
                </div>
                <div style="text-align:center; margin-top:20px;">
                    <a href="assets/logo_maqayis.png" download class="btn-primary" style="padding:10px 25px; font-size:1.1rem; border-radius:10px; display:inline-flex; align-items:center; gap:8px; text-decoration:none;">
                        تحميل حزمة الهوية والشعار
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Navbar blur & elevation on scroll
        window.addEventListener('scroll', () => {
            const nav = document.getElementById('navbar');
            if (!nav) return;
            if (window.scrollY > 40) {
                nav.style.background = 'rgba(2, 6, 23, 0.92)';
                nav.style.boxShadow = '0 10px 30px rgba(0, 0, 0, 0.5)';
            } else {
                nav.style.background = 'rgba(15, 23, 42, 0.72)';
                nav.style.boxShadow = '0 8px 32px rgba(0, 0, 0, 0.25)';
            }
        });

        // Subtle 3D Mouse Parallax on Hero Dashboard Mockup
        (function initHero3DTilt() {
            const wrap = document.getElementById('hero-3d-tilt');
            const card = document.getElementById('dash-mockup-card');
            if (!wrap || !card) return;
            wrap.addEventListener('mousemove', (e) => {
                if (window.innerWidth <= 992) return;
                const rect = wrap.getBoundingClientRect();
                const x = (e.clientX - rect.left) / rect.width - 0.5;
                const y = (e.clientY - rect.top) / rect.height - 0.5;
                card.style.transform = `rotateY(${(-x * 10).toFixed(2)}deg) rotateX(${(y * 8).toFixed(2)}deg) translateY(-4px)`;
            });
            wrap.addEventListener('mouseleave', () => {
                if (window.innerWidth <= 992) return;
                card.style.transform = 'rotateY(-8deg) rotateX(4deg)';
            });
        })();

        // Load Public Data (Ads, Partners, Pricing Plans)
        async function loadPublicData() {
            try {
                let data;
                try {
                    const res = await fetch('api_index.php?r=public&_=' + Date.now());
                    if (!res.ok) throw new Error('HTTP error ' + res.status);
                    const text = await res.text();
                    data = JSON.parse(text);
                } catch (fetchError) {
                    console.warn("Failed to fetch live public data, using default fallback data:", fetchError);
                    data = {
                        plans: [
                            {id: 4, name: "باقة تجريبية (مجانية)", price: "0", status: "active", isTrial: true, storage: "5", duration: "128", maxUsers: "3"},
                            {id: 1, name: "باقة الأساسية", price: "20", status: "active", isTrial: false, storage: "10", duration: "360", maxUsers: "5"},
                            {id: 2, name: "باقة المتقدمة", price: "80", status: "active", isTrial: false, storage: "50", duration: "360", maxUsers: "20"},
                            {id: 3, name: "باقة الشركات (VIP)", price: "100", status: "active", isTrial: false, storage: "200", duration: "360", maxUsers: "100"}
                        ],
                        partners: [
                            {id: 1, name: "السيطرة", logo: "https://ui-avatars.com/api/?name=%D8%A7%D9%84%D8%B3%D9%8A%D8%B7%D8%B1%D8%A9&background=38bdf8&color=fff&size=100", link: "#"},
                            {id: 2, name: "مصنع الأسعد", logo: "https://ui-avatars.com/api/?name=%D9%85%D8%B5%D9%86%D8%B9+%D8%A7%D9%84%D8%A3%D8%B3%D8%B9%D8%AF&background=818cf8&color=fff&size=100", link: "#"},
                            {id: 3, name: "أوميغا", logo: "https://ui-avatars.com/api/?name=%D8%A3%D9%88%D9%85%D9%8A%D8%BA%D8%A7&background=10b981&color=fff&size=100", link: "#"},
                            {id: 4, name: "بنك الخرطوم", logo: "https://ui-avatars.com/api/?name=%D8%A8%D9%86%D9%83+%D8%A7%D9%84%D8%AE%D8%B1%D8%B7%D9%88%D9%85&background=f59e0b&color=fff&size=100", link: "#"},
                            {id: 5, name: "بنك المزارع", logo: "https://ui-avatars.com/api/?name=%D8%A8%D9%86%D9%83+%D8%A7%D9%84%D9%85%D8%B2%D8%A7%D8%B1%D8%B9&background=ef4444&color=fff&size=100", link: "#"}
                        ],
                        ads: [],
                        partners_enabled: true
                    };
                }

                // Ads Logic (Filtered by Active status and Validity timeframe)
                if (data && data.ads && data.ads.length > 0) {
                    const todayStr = new Date().toISOString().split('T')[0];
                    const activeAds = data.ads.filter(ad => {
                        if (!ad.active) return false;
                        if (ad.start_date && ad.start_date > todayStr) return false;
                        if (ad.end_date && ad.end_date < todayStr) return false;
                        return true;
                    });

                    if (activeAds.length > 0) {
                        const shell = document.getElementById('ads-banner-shell');
                        const banner = document.getElementById('ads-banner');
                        const dotsWrap = document.getElementById('ads-dots');
                        if (banner) {
                            if (shell) shell.style.display = 'block';
                            banner.style.display = 'block';
                            banner.innerHTML = '';
                            if (dotsWrap) {
                                dotsWrap.innerHTML = '';
                                dotsWrap.style.display = activeAds.length > 1 ? 'flex' : 'none';
                            }

                            activeAds.forEach((ad, index) => {
                                const slide = document.createElement('div');
                                slide.className = 'ad-slide' + (index === 0 ? ' active' : '');
                                const safeCompanyName = (ad.companyName || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                                const detailsHtml = safeCompanyName ? `<div class="ad-badge">شريك معلن: ${safeCompanyName}</div>` : '';
                                const imgHtml = `<img src="${ad.image}" alt="${safeCompanyName || 'إعلان'}" loading="lazy">${detailsHtml}`;
                                slide.innerHTML = ad.link ? `<a href="${ad.link}" target="_blank" rel="noopener noreferrer" style="display:block; width:100%; height:100%; text-decoration:none;">${imgHtml}</a>` : imgHtml;
                                banner.appendChild(slide);

                                if (dotsWrap && activeAds.length > 1) {
                                    const dot = document.createElement('span');
                                    dot.className = 'ads-dot' + (index === 0 ? ' active' : '');
                                    dot.onclick = () => switchAdSlide(index);
                                    dotsWrap.appendChild(dot);
                                }
                            });

                            let currentAdIndex = 0;
                            const slides = banner.querySelectorAll('.ad-slide');
                            const dots = dotsWrap ? dotsWrap.querySelectorAll('.ads-dot') : [];

                            function switchAdSlide(nextIdx) {
                                if (!slides.length) return;
                                slides[currentAdIndex].classList.remove('active');
                                if (dots[currentAdIndex]) dots[currentAdIndex].classList.remove('active');
                                currentAdIndex = nextIdx % slides.length;
                                slides[currentAdIndex].classList.add('active');
                                if (dots[currentAdIndex]) dots[currentAdIndex].classList.add('active');
                            }

                            if (activeAds.length > 1) {
                                setInterval(() => {
                                    switchAdSlide(currentAdIndex + 1);
                                }, 5000);
                            }
                        }
                    }
                }

                // Render Partners
                const pWrapper = document.getElementById('partners-marquee');
                if (data && data.partners_enabled !== false && data.partners && data.partners.length > 0) {
                    let html = '';
                    const renderLogos = () => {
                        data.partners.forEach(p => {
                            if (p.active === false) return;
                            html += `<div class="partner-logo" title="${p.name}">
                                <img src="${p.logo}" alt="${p.name}" style="height:36px; border-radius:6px;"> ${p.name}
                            </div>`;
                        });
                    };
                    renderLogos();
                    renderLogos();
                    pWrapper.innerHTML = html;
                    pWrapper.parentElement.style.display = 'block';
                } else {
                    if (pWrapper) pWrapper.parentElement.style.display = 'none';
                }

                // Render Plans
                const grid = document.getElementById('pricing-grid');
                if (data && data.plans && data.plans.length > 0) {
                    grid.innerHTML = '';
                    const activePlans = data.plans.filter(p => p.status !== 'suspended');
                    const normalPlans = activePlans.filter(p => !(p.isTrial || p.name.includes('تجريب')));
                    const trialPlans = activePlans.filter(p => p.isTrial || p.name.includes('تجريب'));
                    const sortedPlans = [...trialPlans, ...normalPlans];

                    if (sortedPlans.length === 1) {
                        grid.style.display = 'flex';
                        grid.style.justifyContent = 'center';
                    } else {
                        grid.style.display = 'grid';
                    }

                    sortedPlans.forEach((plan) => {
                        const isRecommended = plan.name.includes('متقدمة') || sortedPlans.length === 1;
                        const isTrialPlan = plan.isTrial || plan.name.includes('تجريب');

                        let badgeText = 'باقة مؤسسية';
                        if (isRecommended) badgeText = '⭐ الأكثر اختياراً للشركات';
                        if (isTrialPlan) badgeText = '🎁 تجربة مجانية فورية';

                        const badgeHtml = `<div class="plan-badge" style="${isTrialPlan ? 'background:linear-gradient(135deg,#10b981,#059669);' : ''}">${badgeText}</div>`;
                        const btnClass = isRecommended ? 'btn-primary' : 'btn-nav';
                        const btnStyle = isRecommended ? 'width: 100%; border-radius: 14px;' : 'width: 100%; justify-content:center; background:rgba(255,255,255,0.06);';

                        const featuresList = [
                            `نطاق فرعي مستقل خاص بشركتك (.elsajana.com)`,
                            `حتى ${plan.maxUsers} مستخدمين نشطين بصلاحيات مستقلة`,
                            `مساحة تخزينية سحابية مشفرة ${plan.storage} GB`,
                            `المحاسب الآلي والمدقق الذكي بالـ AI مفعل بالكامل`,
                            `ربط مباشر بالواتساب وفحص الإشعارات البنكية`,
                            `حفظ نسخ احتياطي يومي آمن ومشفر تلقائياً`,
                            `دعم فني وتحديثات مستمرة 24/7 مجاناً`
                        ];

                        const featuresHtml = featuresList.map(f => `<li>${f}</li>`).join('');

                        grid.innerHTML += `
                            <div class="plan-card ${isRecommended ? 'recommended' : ''}" style="${sortedPlans.length === 1 ? 'max-width: 440px; width: 100%;' : ''}">
                                ${badgeHtml}
                                <h3 class="plan-name" style="font-size: 1.8rem; margin-bottom:15px;">${plan.name}</h3>
                                <div class="plan-price" style="font-size: 3.8rem;">${isTrialPlan ? 'مجاناً' : plan.price + '<span>$</span>'}<span style="font-size:0.95rem;opacity:0.85;display:block;margin-right:10px;">${plan.duration ? 'لمدة ' + plan.duration + ' يوماً' : 'شهرياً'}</span></div>
                                <ul class="plan-features" style="margin: 32px 0;">
                                    ${featuresHtml}
                                </ul>
                                <a href="register.php?plan=${plan.id}" class="${btnClass}" style="${btnStyle}">اشترك الآن وانطلق بقوة 🚀</a>
                            </div>
                        `;
                    });
                } else {
                    if (grid) grid.innerHTML = '<div style="text-align:center; width:100%;">لا توجد باقات متاحة حالياً.</div>';
                }
            } catch (e) {
                console.error("Failed to load public data", e);
            }
        }

        loadPublicData();

        // Register PWA service worker (unified with sw-live.php v230)
        if ('serviceWorker' in navigator) {
            (window.__mgSwRegPromise = window.__mgSwRegPromise || navigator.serviceWorker.register('./sw-live.php?v=2027_01_01_v231', { scope: './', updateViaCache: 'none' }))
                .then(reg => { try { reg.update(); } catch (_) {} })
                .catch(err => console.error('Service Worker registration failed:', err));
        }

        // Live Dashboard Simulation
        function runLiveDashboard() {
            let sales = 15820;
            let invoices = 342;
            let activeUsers = 18;

            const salesEl = document.getElementById('anim-val-1');
            const invoicesEl = document.getElementById('anim-val-2');
            const efficiencyEl = document.getElementById('anim-val-3');
            const usersEl = document.getElementById('active-users-count');
            const logsContainer = document.getElementById('logs-container');

            if (salesEl) salesEl.innerText = sales.toLocaleString('en-US');
            if (invoicesEl) invoicesEl.innerText = invoices;
            if (efficiencyEl) efficiencyEl.innerText = "99.9";
            if (usersEl) usersEl.innerText = activeUsers;

            setInterval(() => {
                const change = Math.floor(Math.random() * 140) - 25;
                sales += change;
                if (salesEl) {
                    salesEl.innerText = sales.toLocaleString('en-US');
                    salesEl.style.color = change >= 0 ? '#10b981' : '#f43f5e';
                    setTimeout(() => salesEl.style.color = '#0f172a', 500);
                }

                if (Math.random() > 0.35) {
                    invoices += 1;
                    if (invoicesEl) {
                        invoicesEl.innerText = invoices;
                        invoicesEl.style.color = '#2563eb';
                        setTimeout(() => invoicesEl.style.color = '#0f172a', 500);
                    }
                }

                if (Math.random() > 0.6 && usersEl) {
                    const userChange = Math.floor(Math.random() * 3) - 1;
                    activeUsers = Math.max(12, Math.min(32, activeUsers + userChange));
                    usersEl.innerText = activeUsers;
                }

                if (efficiencyEl) {
                    const eff = (99.8 + Math.random() * 0.19).toFixed(1);
                    efficiencyEl.innerText = Math.min(eff, 100);
                }

                for (let i = 1; i <= 7; i++) {
                    const bar = document.getElementById(`bar-${i}`);
                    if (bar) {
                        const newHeight = Math.floor(Math.random() * 58) + 35;
                        bar.style.height = `${newHeight}%`;
                    }
                }

                if (Math.random() > 0.5 && logsContainer) {
                    const aiLogs = [
                        "🤖 تحليل التدفقات النقدية: وضع السيولة ممتاز.",
                        "🏦 مطابقة إشعار بنك الخرطوم #984122 تلقائياً.",
                        "🧾 قيد آلي: ترحيل فاتورة مبيعات لميزان المراجعة.",
                        "📦 جرد ذكي: رصيد المستودع الرئيسي مطابق 100%.",
                        "💬 واتساب: تم إرسال كشف الحساب للعميل بصيغة PDF.",
                        "🛡️ درع الأمان: النسخ الاحتياطي المشفر مكتمل."
                    ];
                    const randomLog = aiLogs[Math.floor(Math.random() * aiLogs.length)];
                    const logLine = document.createElement('div');
                    logLine.className = 'log-line';
                    logLine.innerText = randomLog;
                    logsContainer.appendChild(logLine);

                    if (logsContainer.children.length > 3) {
                        logsContainer.removeChild(logsContainer.firstElementChild);
                    }
                }
            }, 2400);
        }

        document.addEventListener('DOMContentLoaded', runLiveDashboard);

        // Interactive 3D Dashboard Sidebar Switcher
        (function initInteractiveDashSidebar() {
            const tabInfo = {
                finance: 'المحاسب الآلي والمدقق الذكي (نشط الآن)',
                inventory: 'مراقبة المخازن والأرصدة اللحظية (متصل 100%)',
                sales: 'محرك المبيعات ونقاط البيع POS (ترحيل فوري)',
                hr: 'مسير الرواتب وشؤون الموظفين (تحديث مباشر)',
                ai: 'رادار الذكاء الاصطناعي ومطابقة الإشعارات البنكية'
            };
            const icons = document.querySelectorAll('.dash-sidebar .dash-icon[data-dash-tab]');
            const titleEl = document.getElementById('dash-live-title');
            icons.forEach(icon => {
                icon.addEventListener('click', () => {
                    icons.forEach(i => i.classList.remove('active-3d'));
                    icon.classList.add('active-3d');
                    const key = icon.getAttribute('data-dash-tab');
                    if (titleEl && tabInfo[key]) titleEl.innerText = tabInfo[key];
                });
            });
        })();

        // Staggered Scroll-Reveal Choreography (Smooth 60fps)
        (function initScrollReveal() {
            const targets = document.querySelectorAll('.exec-promo-card, .feature-card, .cap-box, .reveal-item');
            if (!targets.length) return;
            targets.forEach((el, idx) => {
                el.classList.add('reveal-item');
                el.style.transitionDelay = ((idx % 4) * 75) + 'ms';
            });
            if (!('IntersectionObserver' in window)) {
                targets.forEach(el => el.classList.add('is-visible'));
                return;
            }
            const io = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });
            targets.forEach(el => io.observe(el));
        })();

        // Modal Toggle Helper
        function setupModal(modalId, triggerIds, closeId) {
            const modal = document.getElementById(modalId);
            const closeBtn = document.getElementById(closeId);
            if (!modal || !closeBtn) return;

            triggerIds.forEach(id => {
                const btn = document.getElementById(id);
                if (btn) {
                    btn.addEventListener('click', (e) => {
                        e.preventDefault();
                        modal.classList.add('show');
                        document.body.style.overflow = 'hidden';
                    });
                }
            });

            const closeModalFunc = () => {
                modal.classList.remove('show');
                document.body.style.overflow = 'auto';
            };

            closeBtn.addEventListener('click', closeModalFunc);
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModalFunc();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal.classList.contains('show')) closeModalFunc();
            });
        }

        setupModal('privacy-modal', ['open-privacy'], 'close-privacy');
        setupModal('about-modal', ['open-about'], 'close-about');
        setupModal('vision-modal', ['open-vision'], 'close-vision');
        setupModal('brand-modal', ['open-brand-assets', 'open-logo-guide', 'open-colors'], 'close-brand');
    </script>
<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh)(?:;|$)/),lg=localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar';if(lg!=='ar'){document.documentElement.setAttribute('dir','ltr');document.documentElement.setAttribute('lang',lg);var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v6_oxford';document.head.appendChild(s);}})();</script>
<script src="js/expert-explanation-studio.js?v=<?php echo @filemtime(__DIR__ . '/js/expert-explanation-studio.js'); ?>" defer></script>
</body>
</html>
