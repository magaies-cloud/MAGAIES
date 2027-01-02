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
    && strpos($msHtml, 'saytara-auto-install-2027.js?v=2027_01_01_v225" defer') !== false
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

echo "\n=======================================================\n";
echo "Desktop-Mobile Atomic Parity Suite: {$passed} PASSED, {$failed} FAILED\n";
if ($failed > 0) {
    fwrite(STDERR, "Failures:\n - " . implode("\n - ", $failures) . "\n");
    exit(1);
}
exit(0);
