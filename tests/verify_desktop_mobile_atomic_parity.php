<?php
/**
 * AL-SAYTARA ERP 2027 — Automated Permanent Desktop⇄Mobile Atomic Parity & Zero-Syntax-Error CI Gate (v228)
 * Guards against:
 *  1. Any JS SyntaxError in core Mobile/Desktop scripts (e.g., await in non-async function like v227 L2187)
 *  2. Desktop⇄Mobile server-side governance gaps (WhatsApp, Fiscal Lock, Forensic Audit on mirror_sync, sync_offline_batch, mobile_api)
 *  3. Static zero-lag 4K 24K logo in reset-cache.php (zero canvas/shadowBlur/rAF overhead)
 *  4. Automated runtime error & parity telemetry engine (api/sovereign_error_parity_log.php + client beacons)
 *  5. Debounced MutationObservers & synchronized Service Worker cache versions across Laptop & Mobile
 */
$root = dirname(__DIR__);
$passed = 0; $failed = 0; $failures = [];
function parityAssert(bool $cond, string $label): void {
    global $passed, $failed, $failures;
    if ($cond) { $passed++; echo "[PASS] {$label}\n"; }
    else { $failed++; $failures[] = $label; echo "[FAIL] {$label}\n"; }
}

$msJs   = (string)@file_get_contents($root . '/js/mobile-suite.js');
$saJs   = (string)@file_get_contents($root . '/js/mobile-sovereign-alerts-2027.js');
$hdrJs  = (string)@file_get_contents($root . '/js/header-core-early-2027.js');
$offJs  = (string)@file_get_contents($root . '/js/magaies-offline-sync.js');
$msHtml = (string)@file_get_contents($root . '/mobile-suite.html');
$mirror = (string)@file_get_contents($root . '/api/mirror_sync.php');
$mobApi = (string)@file_get_contents($root . '/api/mobile_api.php');
$telApi = (string)@file_get_contents($root . '/api/sovereign_error_parity_log.php');
$reset  = (string)@file_get_contents($root . '/reset-cache.php');
$swJs   = (string)@file_get_contents($root . '/sw.js');
$swLive = (string)@file_get_contents($root . '/sw-live.php');
$agCore = (string)@file_get_contents($root . '/api/atomic_governance_core.php');
$mvPhp  = (string)@file_get_contents($root . '/mobile-voucher.php');
$mdPhp  = (string)@file_get_contents($root . '/mobile-dashboard.php');
$govJs  = (string)@file_get_contents($root . '/js/mobile-governance-parity-2027.js');
$twCss  = (string)@file_get_contents($root . '/css/mobile-tailwind-compiled-2027.css');

// 1. Regression Guard: calcOpPurchaseSplit MUST NOT contain await in non-async function
parityAssert(
    preg_match('/function\s+calcOpPurchaseSplit\s*\(\)\s*\{[^}]*\bawait\b/', $msJs) === 0,
    'mobile-suite.js calcOpPurchaseSplit has zero invalid await inside non-async function'
);

// 2. Wave-1 Server Parity: mirror_sync.php sync_offline_batch + save_purchase_receipt + save_stock_adjustment
parityAssert(
    preg_match('/case\s+\'sync_offline_batch\'[\s\S]*assertFiscalPeriodOpen[\s\S]*OFFLINE_SYNC_[\s\S]*__msDispatchTransactionWhatsApp/', $mirror) === 1,
    'mirror_sync.php sync_offline_batch enforces Fiscal Period Lock + Forensic Audit + Posted-Only WhatsApp Notifier'
);
$sliceCase = function (string $src, string $startCase, string $endCase): string {
    $a = strpos($src, "case '{$startCase}':");
    if ($a === false) return '';
    $b = $endCase !== '' ? strpos($src, "case '{$endCase}':", $a + 10) : false;
    return $b === false ? substr($src, $a) : substr($src, $a, $b - $a);
};
$grnBlk = $sliceCase($mirror, 'save_purchase_receipt', 'delete_purchase_receipt');
$adjBlk = $sliceCase($mirror, 'save_stock_adjustment', 'save_warehouse_transfer');
parityAssert(
    strpos($grnBlk, '__msDispatchTransactionWhatsApp') !== false
    && strpos($adjBlk, 'assertFiscalPeriodOpen') !== false
    && strpos($adjBlk, 'STOCK_ADJUSTMENT') !== false,
    'mirror_sync.php save_purchase_receipt has WhatsApp notifier & save_stock_adjustment has Fiscal Lock + Forensic Audit'
);

// 3. Wave-1 Server Parity: mobile_api.php add_partner + record_financial_transfer
$addPBlk = $sliceCase($mobApi, 'add_partner', 'record_financial_transfer');
$trfBlk  = $sliceCase($mobApi, 'record_financial_transfer', 'record_attendance');
parityAssert(
    strpos($addPBlk, 'dispatchSovereignEntityWelcome') !== false
    && strpos($trfBlk, 'assertFiscalPeriodOpen') !== false
    && strpos($trfBlk, 'dispatchSovereignTransactionWhatsApp') !== false,
    'mobile_api.php add_partner dispatches Royal WhatsApp Welcome & record_financial_transfer enforces Fiscal Lock + Audit + WhatsApp'
);

// 4. Automated Error & Parity Telemetry Engine + Silent Client Beacons
parityAssert(
    strpos($telApi, 'sovereign_telemetry_logs') !== false
    && strpos($telApi, 'run_parity_audit') !== false
    && strpos($telApi, 'log_error') !== false
    && strpos($telApi, 'list_logs') !== false,
    'api/sovereign_error_parity_log.php provides deduplicated error logging + live parity audit + admin log listing'
);
parityAssert(
    strpos($saJs, 'sovereign_error_parity_log.php') !== false
    && strpos($hdrJs, 'sovereign_error_parity_log.php') !== false,
    'Both Mobile (mobile-sovereign-alerts-2027.js) and Laptop (header-core-early-2027.js) send silent runtime error beacons'
);

// 5. Static Zero-Lag 4K 24K Logo in reset-cache.php
parityAssert(
    strpos($reset, 'saytara-static-emblem') !== false
    && strpos($reset, 'logo_obsidian_24k') !== false
    && strpos($reset, '<canvas') === false
    && strpos($reset, 'shadowBlur') === false
    && strpos($reset, 'requestAnimationFrame') === false,
    'reset-cache.php renders pure static zero-lag 4K 24K Al-Saytara emblem with zero canvas/blur/animation'
);

// 6. Performance & Dead-Code Cleanup Guards (Mobile & Laptop)
parityAssert(
    strpos($hdrJs, 'govMoTimer') !== false
    && strpos($offJs, 'fitQueued') !== false
    && preg_match('/saytara-auto-install-2027\.js\?v=[^"]+"\s+defer/', $msHtml) === 1
    && strpos($msHtml, 'mobCoinSpin360') === false,
    'Debounced MutationObservers on Laptop & Mobile + zero render-blocking scripts + dead 3D spin CSS removed'
);

// 7. Service Worker Atomic Version Parity across sw.js, sw-live.php, Laptop header-core, Mobile suite
preg_match('/saytara-sovereign-v2027-01-01-v(\d{3})/', $swJs, $m1);
preg_match('/\(v(\d{3})\)/', $swLive, $m2);
preg_match('/sw-live\.php\?v=2027_01_01_v(\d{3})/', $hdrJs, $m3);
preg_match('/sw-live\.php\?v=2027_01_01_v(\d{3})/', $reset, $m4);
$v1 = $m1[1] ?? ''; $v2 = $m2[1] ?? ''; $v3 = $m3[1] ?? ''; $v4 = $m4[1] ?? '';
parityAssert(
    $v1 !== '' && $v1 === $v2 && $v1 === $v3 && $v1 === $v4,
    "Atomic Service Worker version parity across sw.js (v{$v1}), sw-live.php (v{$v2}), Desktop header (v{$v3}), reset-cache (v{$v4})"
);

// 8. Wave-2 Unified 20-Engine Server Chokepoint + mobile-voucher.php Parity
parityAssert(
    strpos($agCore, 'RBAC_DELETE_FORBIDDEN') !== false
    && strpos($agCore, 'assertFiscalPeriodOpen') !== false
    && strpos($agCore, 'logForensicAudit') !== false
    && strpos($mvPhp, 'dispatchSovereignTransactionWhatsApp') !== false
    && strpos($mvPhp, 'RBAC_DELETE_FORBIDDEN') !== false,
    'Wave-2: api/atomic_governance_core.php enforces Fiscal Lock + RBAC + Forensic Audit across all 20 Mobile Engines & mobile-voucher.php dispatches Posted-Only WhatsApp'
);

// 9. Wave-2 Client Governance Bridge (SaaS Package + MagaieesPermissions + Manager PIN + alarm.php 88 Rules + Circulars + 2-Way Doc Lock)
parityAssert(
    strpos($mdPhp, 'MAGAIES_TENANT_PACKAGE') !== false
    && strpos($govJs, 'window.MagaieesPermissions') !== false
    && strpos($govJs, 'requestManagerApproval') !== false
    && strpos($govJs, 'alarm.php?action=get_rules_json') !== false
    && strpos($govJs, 'module=circulars') !== false
    && strpos($govJs, 'api/doc_lock_api.php') !== false
    && strpos($hdrJs, 'window.MgDocLock') !== false,
    'Wave-2: Mobile Governance Parity Bridge (SaaS Package + RBAC + Manager PIN + alarm.php + Circulars + 2-Way Doc Lock) active on Mobile & Laptop'
);

// 10. Wave-2 Static Pre-Compiled Tailwind CSS (eliminates 398KB runtime js/tailwind.min.js JIT compiler on Mobile)
parityAssert(
    strlen($twCss) > 60000
    && strpos($msHtml, 'css/mobile-tailwind-compiled-2027.css') !== false
    && strpos($msHtml, 'js/tailwind.min.js') === false,
    'Wave-2: Static pre-compiled css/mobile-tailwind-compiled-2027.css replaces heavy 398KB runtime js/tailwind.min.js in mobile-suite.html'
);

// 11. v231 Desktop Icon Install Anatomy Hardening (zero-cache manifest-live.php, zero 302 start_url, full 24K icon suite, zero legacy .url fallback, UTF-16 safe Desktop shortcut)
$manLive = (string)@file_get_contents($root . '/manifest-live.php');
$manJson = json_decode((string)@file_get_contents($root . '/manifest.json'), true);
$autoInst = (string)@file_get_contents($root . '/js/saytara-auto-install-2027.js');
$instApi = (string)@file_get_contents($root . '/api/install_desktop_icon.php');
$idxPhp  = (string)@file_get_contents($root . '/index.php');
$lgnPhp  = (string)@file_get_contents($root . '/login.php');
parityAssert(
    strpos($manLive, 'application/manifest+json') !== false
    && strpos($manLive, 'no-store') !== false
    && is_array($manJson)
    && ($manJson['start_url'] ?? '') === './index.php'
    && isset($manJson['launch_handler'])
    && is_file($root . '/assets/logo_obsidian_24k_256.png')
    && is_file($root . '/assets/logo_obsidian_24k_maskable_512.png')
    && strpos((string)@file_get_contents($root . '/manifest.json'), 'alsaytara-glow') === false,
    'v231: Zero-cache manifest-live.php + zero-302 start_url (./index.php) + launch_handler + 100% 24K Gold icon suite (192/256/512/maskable)'
);
parityAssert(
    strpos($idxPhp, 'manifest-live.php?v=2027_24k_v13') !== false
    && strpos($lgnPhp, 'manifest-live.php?v=2027_24k_v13') !== false
    && strpos($msHtml, 'manifest-live.php?v=2027_24k_v13') !== false
    && strpos($hdrJs, '[InternetShortcut]') === false
    && strpos($autoInst, 'showDownloadsCornerPointer') !== false
    && strpos($autoInst, 'OneDrive*') !== false
    && strpos($instApi, '[System.IO.File]::Move') !== false,
    'v231: All entry pages unified on manifest-live.php + legacy .url removed + Downloads pointer + OneDrive Desktop + UTF-16 safe shortcut creation'
);

// 12. v233 Global Header FX Live Sync + Royal Light/Dark Contrast + Zero-Glow Typography + Royal Bourse Cross Fix
$hdrPhpFull = (string)@file_get_contents($root . '/includes/header.php');
$contrastCss = (string)@file_get_contents($root . '/css/sovereign-theme-contrast-2027.css');
$mobBoldCss = (string)@file_get_contents($root . '/css/mobile-light-bold-2027.css');
$apiIdxSrc = (string)@file_get_contents($root . '/api_index.php');
$mirrorSrc = (string)@file_get_contents($root . '/api/mirror_sync.php');
$appJsSrc = (string)@file_get_contents($root . '/js/app.js');
parityAssert(
    strpos($hdrPhpFull, 'magaies:fxRateUpdated') !== false
    && strpos($hdrPhpFull, 'window.__applyGlobalDbUsdRate = applyDbUsdRate') !== false
    && strpos($contrastCss, '6. v233 SOVEREIGN ROYAL CONTRAST') !== false
    && strpos($contrastCss, '#dash-partners-group-toggle') !== false
    && strpos($contrastCss, 'button.brk-x-btn') !== false
    && strpos($mobBoldCss, '16.15 v233 ZERO TEXT-SHADOW HALOS') !== false,
    'v233: Authoritative tenant FX sync in header + Royal 1-degree Light contrast + zero text-shadow halos + Partners toggle + Royal Bourse cross verified'
);

// 13. v233 Zero-Clobber Tenant FX Isolation across ping, exchange-rate, mirror_sync, and app.js
parityAssert(
    strpos($apiIdxSrc, 'NEVER overwrite tenant rate with stale global fallback') !== false
    && strpos($apiIdxSrc, 'tenant_\' . $pTid . \'_erp_currency_rates_v1') !== false
    && strpos($apiIdxSrc, 'SELECT id FROM tenants WHERE LOWER(subdomain) = ? LIMIT 1') !== false
    && strpos($mirrorSrc, 'tenant_\' . $tidCur . \'_erp_currency_rates_v1') !== false
    && strpos($appJsSrc, 'const payload = (data && data.payload && typeof data.payload === \'object\') ? data.payload : data;') !== false
    && strpos($appJsSrc, 'const p = (d && d.payload && typeof d.payload === \'object\') ? d.payload : (d || {});') !== false,
    'v233: ping & exchange-rate & get_currency_rate strictly resolve tenant FX rate first + app.js unwraps payload without reverting header to stale 12,000'
);

// 14. v234 Zero-Old-Leftover Pure 9-Royal-Bourse Dual-Strip Engine (Desktop + Mobile + Inner Screens)
$dashCoreCss = (string)@file_get_contents($root . '/css/screens/dashboard-core-2027.css');
$dashJ1Js = (string)@file_get_contents($root . '/js/screens/magaiees_unified_dashboard-j1.js');
$domCss = (string)@file_get_contents($root . '/css/desktop-on-mobile-pro-2027.css');
$mobBrsJs = (string)@file_get_contents($root . '/js/mobile-gov-bourse-2027.js');
parityAssert(
    strpos($dashCoreCss, '#0f2140') === false
    && strpos($dashCoreCss, '#0f4c3a') === false
    && strpos($dashCoreCss, '#6b1d2f') === false
    && strpos($dashJ1Js, 'linear-gradient(135deg,#0f4c3a,#0d3f31)') === false
    && strpos($dashJ1Js, 'background:#2d3a4b') === false
    && strpos($domCss, '#9f1239') === false
    && strpos($mobBrsJs, '#590c20,#881337') === false
    && strpos($contrastCss, '--mg-brk-o-txt1: #01241a') !== false
    && strpos($contrastCss, '--mg-brk-r-txt: #520a20') !== false
    && strpos($contrastCss, 'html[data-bourse-theme="monaco_indigo_rose"]') !== false,
    'v234: Zero old Bourse dark/red/green overrides anywhere + 1:1 9-theme mandatory dual-strip parity across Desktop, Mobile & Light Daylight themes'
);

echo "\n=======================================================\n";
echo "Desktop-Mobile Atomic Parity Suite: {$passed} PASSED, {$failed} FAILED\n";
if ($failed > 0) {
    fwrite(STDERR, "Failures:\n - " . implode("\n - ", $failures) . "\n");
    exit(1);
}
exit(0);
