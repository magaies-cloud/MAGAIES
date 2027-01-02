<?php
@ini_set('display_errors', '0');
/**
 * ═════════════════════════════════════════════════════════════════════
 * 📱 MAGAIEES ERP 2026 - ULTRA-FAST 2G POCKET EXECUTIVE GATEWAY
 * ═════════════════════════════════════════════════════════════════════
 * بوابة الجوال السريعة والخفيفة (تدعم ضغط Gzip الفوري وإغلاق الجلسة لمنع التعليق)
 */

// 1. Instant zero-overhead heartbeat probe response (before DB or session)
if ((isset($_GET['action']) && $_GET['action'] === 'heartbeat_ping') || (isset($_POST['action']) && $_POST['action'] === 'heartbeat_ping')) {
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Magaiees-Heartbeat: 1');
    echo '1';
    exit;
}

// 2. Sovereign Atomic Device Routing (Phone -> Mobile, Laptop -> Desktop automatically; manual switch honored per session)
if (file_exists(__DIR__ . '/includes/sovereign_device_router.php')) {
    require_once __DIR__ . '/includes/sovereign_device_router.php';
    mg_emit_device_client_hints();
    $isPublicPortal = (isset($_GET['mode']) && strtolower((string)$_GET['mode']) === 'catalog')
        || (isset($_GET['customer_qr']) && (string)$_GET['customer_qr'] === '1');
    $forceDesktop = isset($_GET['force_desktop']) && $_GET['force_desktop'] === '1';
    $forceMobile  = isset($_GET['force_mobile']) && $_GET['force_mobile'] === '1';

    if ($forceDesktop) {
        mg_set_session_ui_mode('desktop');
        $dq = mg_build_clean_query(['force_desktop' => '1'], ['force_mobile']);
        header("Location: magaiees_unified_dashboard.php{$dq}");
        exit;
    }
    if ($forceMobile) {
        mg_set_session_ui_mode('mobile');
    } elseif (!$isPublicPortal) {
        $devCls = mg_detect_device_class();
        $sessM  = mg_get_session_ui_mode();
        if ($sessM === 'desktop') {
            $dq = mg_build_clean_query([], ['force_mobile', 'force_desktop']);
            header("Location: magaiees_unified_dashboard.php{$dq}");
            exit;
        } elseif ($sessM === '' && $devCls === 'desktop' && !empty($_SERVER['HTTP_USER_AGENT'])) {
            $dq = mg_build_clean_query([], ['force_mobile', 'force_desktop']);
            header("Location: magaiees_unified_dashboard.php{$dq}");
            exit;
        }
    }
} elseif (isset($_GET['force_desktop']) && $_GET['force_desktop'] === '1') {
    header('Location: magaiees_unified_dashboard.php?force_desktop=1');
    exit;
}

// 3. Database & Mobile Auth Guard (Resilient Offline-Capable)
if (!defined('ALLOW_OFFLINE_DB_FALLBACK')) {
    define('ALLOW_OFFLINE_DB_FALLBACK', true);
}
if (file_exists(__DIR__ . '/db_bridge.php')) {
    require_once __DIR__ . '/db_bridge.php';
} elseif (file_exists(__DIR__ . '/ELSAJANA2/magaies/db_bridge.php')) {
    require_once __DIR__ . '/ELSAJANA2/magaies/db_bridge.php';
}

if (file_exists(__DIR__ . '/mobile_auth_guard.php')) {
    require_once __DIR__ . '/mobile_auth_guard.php';
} elseif (file_exists(__DIR__ . '/ELSAJANA2/magaies/mobile_auth_guard.php')) {
    require_once __DIR__ . '/ELSAJANA2/magaies/mobile_auth_guard.php';
}

$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
$authUser = function_exists('requireMobileAuth') ? requireMobileAuth($pdo, false) : [];

// Release session lock immediately so parallel AJAX calls never block on 2G
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

// 4. Serve the Mobile Suite cleanly with strict UTF-8 & zero double-gzip risk
$suiteFile = __DIR__ . '/mobile-suite.html';
if (!file_exists($suiteFile)) {
    $suiteFile = __DIR__ . '/mobile_erp_global_suite.html';
}

if (file_exists($suiteFile)) {
    // Discard any stray buffered warnings/whitespace before streaming UTF-8 HTML
    while (ob_get_level() > 0 && !in_array('ob_gzhandler', ob_list_handlers(), true)) {
        @ob_end_clean();
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(self), microphone=(self), geolocation=(self)');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        if (empty($_COOKIE['mg_csd_v230']) || isset($_GET['purge_cache'])) {
            header('Clear-Site-Data: "cache"');
            @setcookie('mg_csd_v230', '1', [
                'expires' => time() + 31536000,
                'path' => '/',
                'samesite' => 'Lax'
            ]);
        }
    }

    // Wave-2 Server Boot Injection: SaaS Package Matrix & Role parity with Desktop header.php (0 extra 2G roundtrips)
    $mobPkgMatrix = ['device_access' => 'both', 'reports_level' => 3, 'reports_ai' => 1, 'ops_level' => 3, 'ops_ai' => 1, 'alerts_level' => 3, 'alerts_ai' => 1];
    $mobTid = (int)($authUser['tenant_id'] ?? ($_SESSION['tenant_id'] ?? 0));
    $mobRole = strtolower(trim((string)($authUser['role'] ?? ($_SESSION['role'] ?? 'admin'))));
    $isSuperBypass = in_array($mobRole, ['super_admin', 'superadmin', 'saas_owner'], true);
    if ($pdo && $mobTid > 0) {
        try {
            if (!function_exists('getTenantPackageMatrix') && is_file(__DIR__ . '/includes/package_matrix_lib.php')) {
                @require_once __DIR__ . '/includes/package_matrix_lib.php';
            }
            if (function_exists('getTenantPackageMatrix')) {
                $resPkg = getTenantPackageMatrix($pdo, $mobTid);
                if (is_array($resPkg)) $mobPkgMatrix = array_merge($mobPkgMatrix, $resPkg);
            }
        } catch (Throwable $ePkg) {}
    }
    $bootScript = '<script id="mg-mobile-wave2-boot">'
        . 'window.MAGAIES_TENANT_PACKAGE=' . json_encode($mobPkgMatrix, JSON_UNESCAPED_UNICODE) . ';'
        . 'window.__MG_MOBILE_BOOT_META=' . json_encode(['tenantId' => $mobTid, 'role' => $mobRole, 'username' => (string)($authUser['username'] ?? ''), 'isSuper' => $isSuperBypass, 'ver' => 'v230'], JSON_UNESCAPED_UNICODE) . ';'
        . '</script>';
    $suiteHtml = @file_get_contents($suiteFile);
    if (is_string($suiteHtml) && $suiteHtml !== '') {
        $posHead = stripos($suiteHtml, '</head>');
        echo ($posHead !== false)
            ? (substr($suiteHtml, 0, $posHead) . $bootScript . substr($suiteHtml, $posHead))
            : ($suiteHtml . $bootScript);
    } else {
        readfile($suiteFile);
    }
    exit;
}

http_response_code(404);
echo 'Mobile suite file not found.';
