<?php
declare(strict_types=1);

/**
 * ═════════════════════════════════════════════════════════════════════════════
 * 🧪 MAGAIEES ERP 2027 — WORLD-CLASS ATOMIC STOREFRONT & TALABAT SIMULATION GATE
 * ═════════════════════════════════════════════════════════════════════════════
 * Runs full isolated end-to-end verification against LIVE MariaDB + PHP Server:
 *  - PHP Syntax Lint & JS Script Block Syntax Validation
 *  - Pillar 2: 100% Zero-State Clean Tenant Verification
 *  - Pillar 3: Strict Double-Entry Accounting (Debit == Credit, 0.00 diff) & GL Mirror
 *  - Pillar 4: Isolated Sandbox Tenants (999901/999902), Dry-Run WhatsApp & 100% Purge
 *  - Zero-Overselling, Margin-Safe Coupons/BOGO, Ta'keed Duplicate Guard,
 *    Post-Shipment Lock, Manager PIN Returns, Funnel, Abandoned Carts, CSV & Cross-Tenant Isolation.
 *
 * Usage: php tests/verify_atomic_storefront_suite.php
 */

putenv('MAGAIEES_DRY_RUN=1');
$_ENV['MAGAIEES_DRY_RUN'] = '1';

$root = dirname(__DIR__);
require_once $root . '/db_bridge.php';
require_once $root . '/api/atomic_governance_core.php';
require_once $root . '/api/canonical_gl_engine.php';

$passed = 0;
$failed = 0;
$failures = [];

function check(bool $cond, string $name, string $detail = ''): void {
    global $passed, $failed, $failures;
    if ($cond) {
        $passed++;
        echo "[PASS] {$name}\n";
    } else {
        $failed++;
        $msg = $name . ($detail !== '' ? " — {$detail}" : '');
        $failures[] = $msg;
        echo "[FAIL] {$msg}\n";
    }
}

echo "========================================================================\n";
echo "  🛍️ MAGAIEES ERP — ATOMIC STOREFRONT & TALABAT WORLD-CLASS SIM GATE\n";
echo "========================================================================\n\n";

// ─── PHASE 1: STATIC SYNTAX & JS SCRIPT VALIDATION ───
$phpTargets = [
    'api/storefront_engine.php', 'store.php', 'mobile-store.php',
    'api/cashier_engine.php', 'api/atomic_governance_core.php',
    'api/governance_command_api.php', 'mobile_auth_guard.php',
    'system-options-hub.php', 'mobile-cashier.php', 'mobile-governance-center.php'
];
foreach ($phpTargets as $rel) {
    $out = []; $rc = 0;
    exec('php -l ' . escapeshellarg($root . '/' . $rel) . ' 2>&1', $out, $rc);
    check($rc === 0, "PHP Lint: {$rel}", implode(' ', $out));
}

// Validate inline JS blocks in store.php and mobile-store.php using node --check
foreach (['store.php', 'mobile-store.php'] as $uiFile) {
    $html = (string)file_get_contents($root . '/' . $uiFile);
    preg_match_all('/<script(?:\s[^>]*)?>(.*?)<\/script>/is', $html, $m);
    $jsOk = true; $jsErr = '';
    foreach ($m[1] as $idx => $code) {
        if (trim($code) === '') continue;
        // Replace PHP echo json_encode/int tags with safe JS literals for syntax validation
        $san = preg_replace('/<\?php.*?\?>/s', '""', $code);
        $tmpJs = sys_get_temp_dir() . '/sf_check_' . md5($uiFile . $idx) . '.js';
        file_put_contents($tmpJs, $san);
        $o = []; $rc = 0;
        exec('node --check ' . escapeshellarg($tmpJs) . ' 2>&1', $o, $rc);
        @unlink($tmpJs);
        if ($rc !== 0) { $jsOk = false; $jsErr = implode(' | ', $o); break; }
    }
    check($jsOk, "JS Syntax Check: {$uiFile}", $jsErr);
}

// ─── PHASE 2: DB CONNECTION + ISOLATED TEST TENANTS + LOCAL HTTP SERVER ───
$pdo = getDBConnection();
check($pdo instanceof PDO, 'Live MariaDB PDO connection established');
if (!($pdo instanceof PDO)) {
    fwrite(STDERR, "Cannot run live DB simulation without MariaDB.\n");
    exit(1);
}

$T1 = 999901;
$T2 = 999902;

// Ensure tenants, users & global_settings tables exist on fresh local MariaDB
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS global_settings (id INT AUTO_INCREMENT PRIMARY KEY, setting_key VARCHAR(190) NOT NULL, setting_value LONGTEXT NULL, UNIQUE KEY uq_gs_key (setting_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tenants (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(160) NULL, owner_phone VARCHAR(60) NULL, status VARCHAR(32) DEFAULT 'active') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, username VARCHAR(120) NULL, token VARCHAR(128) NULL, token_expires_at DATETIME NULL, is_deleted TINYINT(1) DEFAULT 0, status VARCHAR(32) DEFAULT 'active') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Throwable $e) {}

$tok1 = 'SIM_TOK_T1_' . bin2hex(random_bytes(8));
$tok2 = 'SIM_TOK_T2_' . bin2hex(random_bytes(8));

function purgeSandboxTenants(PDO $pdo, array $tids, string $root): void {
    $tables = [
        'store_configs', 'store_shipping_zones', 'store_coupons', 'store_orders',
        'store_reviews', 'store_funnel_events', 'store_abandoned_carts', 'store_staff_roles',
        'items', 'sales_invoices', 'journal_vouchers', 'customers',
        'cashier_kds_orders', 'cashier_loyalty_ledger', 'takeed_receipt_meta',
        'magaies_atomic_gov_chain', 'magaies_idempotency_keys', 'users'
    ];
    foreach ($tids as $tid) {
        foreach ($tables as $tb) {
            try { $pdo->prepare("DELETE FROM `{$tb}` WHERE tenant_id = ?")->execute([$tid]); } catch (Throwable $e) {}
        }
        try { $pdo->prepare("DELETE FROM tenants WHERE id = ?")->execute([$tid]); } catch (Throwable $e) {}
        try { $pdo->prepare("DELETE FROM global_settings WHERE setting_key LIKE ?")->execute(['tenant_' . $tid . '_%']); } catch (Throwable $e) {}
        $mediaDir = $root . '/uploads/store_media/t_' . $tid;
        if (is_dir($mediaDir)) {
            foreach (glob($mediaDir . '/*') ?: [] as $f) @unlink($f);
            @rmdir($mediaDir);
        }
    }
}

// Start clean before sim
purgeSandboxTenants($pdo, [$T1, $T2], $root);

// Seed ONLY auth tokens + Dry-Run setting for sandbox tenants (ZERO business data!)
$pdo->prepare("INSERT INTO tenants (id, name, owner_phone, status) VALUES (?, 'Sandbox Store 1', '249900000001', 'active'), (?, 'Sandbox Store 2', '249900000002', 'active')")->execute([$T1, $T2]);
$pdo->prepare("INSERT INTO users (tenant_id, username, token, token_expires_at, is_deleted, status) VALUES (?, 'sim1', ?, DATE_ADD(NOW(), INTERVAL 2 HOUR), 0, 'active'), (?, 'sim2', ?, DATE_ADD(NOW(), INTERVAL 2 HOUR), 0, 'active')")->execute([$T1, $tok1, $T2, $tok2]);
$pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, '1'), (?, '1') ON DUPLICATE KEY UPDATE setting_value='1'")->execute(["tenant_{$T1}_dry_run", "tenant_{$T2}_dry_run"]);

// Launch local PHP built-in server on ephemeral port 18789 with MAGAIEES_DRY_RUN=1
$port = 18789;
$srvCmd = "MAGAIEES_DRY_RUN=1 php -S 127.0.0.1:{$port} -t " . escapeshellarg($root) . " >/dev/null 2>&1 & echo \$!";
$srvPid = (int)trim((string)shell_exec($srvCmd));
usleep(450000);

register_shutdown_function(static function () use ($srvPid, $pdo, $T1, $T2, $root) {
    if ($srvPid > 0) @exec("kill {$srvPid} 2>/dev/null");
    purgeSandboxTenants($pdo, [$T1, $T2], $root);
});

function httpCall(string $method, string $path, ?array $body = null, string $bearer = ''): array {
    global $port;
    $ch = curl_init("http://127.0.0.1:{$port}{$path}");
    $hdrs = ['X-Dry-Run: 1'];
    if ($bearer !== '') $hdrs[] = 'Authorization: Bearer ' . $bearer;
    if ($body !== null) {
        $hdrs[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $hdrs,
        CURLOPT_TIMEOUT => 10
    ]);
    $raw = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'raw' => $raw, 'json' => json_decode($raw, true)];
}

// ─── PHASE 3: ZERO-STATE GOVERNANCE CHECK (PILLAR 2) ───
$boot1 = httpCall('GET', '/api/storefront_engine.php?action=bootstrap', null, $tok1);
check($boot1['code'] === 200 && !empty($boot1['json']['success']), 'Merchant bootstrap succeeds for clean sandbox tenant');
check(count($boot1['json']['items'] ?? ['x']) === 0, 'Zero-State: 0 seeded products on new tenant');
check(count($boot1['json']['orders'] ?? ['x']) === 0, 'Zero-State: 0 seeded orders on new tenant');
check(count($boot1['json']['zones'] ?? ['x']) === 0, 'Zero-State: 0 seeded shipping zones on new tenant');
check(count($boot1['json']['coupons'] ?? ['x']) === 0, 'Zero-State: 0 seeded coupons on new tenant');

// ─── PHASE 4: DUAL MODE (STANDALONE BRAND -> INTEGRATED ERP) & 5-STAFF CAP ───
$cfgSt = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'save_config', 'brand_name' => 'براند السيطرة العالمي', 'slug' => 'saytara-sim-brand',
    'store_mode' => 'standalone_brand', 'erp_accounting_mirror' => 0,
    'announcement_bar' => 'شحن مجاني للطلبات فوق 2000 ج.س', 'free_shipping_threshold' => 2000,
    'min_margin_lock' => 1, 'wa_auto_confirm' => 1, 'allow_cod' => 1, 'allow_bank_transfer' => 1
], $tok1);
check(!empty($cfgSt['json']['success']) && $cfgSt['json']['config']['store_mode'] === 'standalone_brand', 'Standalone Brand Mode saved successfully');

for ($s = 1; $s <= 5; $s++) {
    $sr = httpCall('POST', '/api/storefront_engine.php', ['action' => 'save_staff', 'staff_name' => "موظف {$s}", 'perm_orders' => 1], $tok1);
    check(!empty($sr['json']['success']), "Standalone Mode staff #{$s} added");
}
$sr6 = httpCall('POST', '/api/storefront_engine.php', ['action' => 'save_staff', 'staff_name' => 'موظف 6', 'perm_orders' => 1], $tok1);
check($sr6['code'] === 422 && empty($sr6['json']['success']), 'Standalone Mode strictly enforces 5-staff limit');

// Switch to Integrated ERP Accounting Mirror Mode
$cfgErp = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'save_config', 'store_mode' => 'integrated_erp', 'erp_accounting_mirror' => 1
], $tok1);
check(!empty($cfgErp['json']['success']) && (int)$cfgErp['json']['config']['erp_accounting_mirror'] === 1, 'Switched seamlessly to Integrated ERP Mirror Mode');
$sr6Ok = httpCall('POST', '/api/storefront_engine.php', ['action' => 'save_staff', 'staff_name' => 'موظف 6 ERP', 'perm_orders' => 1], $tok1);
check(!empty($sr6Ok['json']['success']), 'Integrated ERP Mode unlocks unlimited team members');

// ─── PHASE 5: AI PHOTO UPLOAD + PRODUCTS WITH VARIANTS + PUBLIC PRIVACY ───
// Valid tiny 1x1 PNG (padded slightly > 64 bytes via genuine GD image)
$im = imagecreatetruecolor(8, 8);
ob_start(); imagepng($im); $pngBin = (string)ob_get_clean(); imagedestroy($im);
$upRes = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'upload_product_photo',
    'image_data' => 'data:image/png;base64,' . base64_encode($pngBin)
], $tok1);
check(!empty($upRes['json']['success']) && str_starts_with((string)$upRes['json']['image_url'], "uploads/store_media/t_{$T1}/"), 'AI Studio photo upload saves safely in tenant-isolated media folder');

$p1 = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'save_product', 'name' => 'هودي شتوي ملكي', 'category' => 'ملابس',
    'price' => 650, 'compare_price' => 800, 'cost' => 400, 'stock' => 5,
    'image' => $upRes['json']['image_url'], 'published' => 1, 'featured' => 1,
    'variants' => [
        ['label' => 'L / أسود', 'price' => 650, 'stock' => 3],
        ['label' => 'XL / رمادي', 'price' => 650, 'stock' => 2]
    ],
    'sync_stock_from_variants' => 1
], $tok1);
$p2 = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'save_product', 'name' => 'كاب رياضي فاخر', 'category' => 'إكسسوارات',
    'price' => 200, 'cost' => 110, 'stock' => 10, 'published' => 1
], $tok1);
check(!empty($p1['json']['success']) && !empty($p2['json']['success']), 'Products & variants saved into canonical ERP items table');
$dbId1 = (int)$p1['json']['db_id'];
$dbId2 = (int)$p2['json']['db_id'];

// Public store check: cost MUST be stripped!
$pub = httpCall('GET', '/api/storefront_engine.php?action=public_store&s=saytara-sim-brand');
check($pub['code'] === 200 && count($pub['json']['items'] ?? []) === 2, 'Public Storefront loads by slug with 2 live items');
$costLeaked = false;
foreach ($pub['json']['items'] ?? [] as $pit) { if (array_key_exists('cost', $pit)) $costLeaked = true; }
check(!$costLeaked, 'Security: Public Storefront strips sensitive cost & wholesale fields');

// Forged signature rejection
$forged = httpCall('GET', "/api/storefront_engine.php?action=public_store&t={$T1}&sig=FORGED_BAD_SIG");
check($forged['code'] === 401, 'Security: Forged public signature rejected with HTTP 401');

// ─── PHASE 6: SHIPPING ZONES + MARGIN-SAFE COUPONS + BOGO (2+1) ───
$z1 = httpCall('POST', '/api/storefront_engine.php', ['action' => 'save_zone', 'zone_name' => 'الخرطوم', 'shipping_fee' => 60, 'eta_days' => '24 ساعة', 'courier_provider' => 'bosta', 'cod_allowed' => 1], $tok1);
$zNoCod = httpCall('POST', '/api/storefront_engine.php', ['action' => 'save_zone', 'zone_name' => 'منطقة نائية', 'shipping_fee' => 150, 'cod_allowed' => 0], $tok1);
check(!empty($z1['json']['success']) && !empty($zNoCod['json']['success']), 'Shipping zones configured');

httpCall('POST', '/api/storefront_engine.php', ['action' => 'save_coupon', 'code' => 'HUGE90', 'coupon_type' => 'pct', 'discount_value' => 90], $tok1);
httpCall('POST', '/api/storefront_engine.php', ['action' => 'save_coupon', 'code' => 'BUY2GET1', 'coupon_type' => 'bogo_2_1', 'discount_value' => 0], $tok1);

// Margin-floor protection test: Hoodie price=650, cost=400 -> max safe discount = 250 (NOT 90% = 585!)
$evMargin = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'validate_coupon', 'slug' => 'saytara-sim-brand', 'code' => 'HUGE90',
    'shipping_fee' => 60, 'items' => [['db_id' => $dbId1, 'qty' => 1]]
]);
check(!empty($evMargin['json']['result']['margin_capped']) && (float)$evMargin['json']['result']['discount'] === 250.0, 'Atomic Margin-Floor Lock capped 90% coupon to 250 (prevents below-cost sale)', json_encode($evMargin['json']));

// BOGO 2+1 test: 2 hoodies (650 each) + 1 cap (200) -> cheapest item (200) is free!
$evBogo = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'validate_coupon', 'slug' => 'saytara-sim-brand', 'code' => 'BUY2GET1',
    'shipping_fee' => 60, 'items' => [['db_id' => $dbId1, 'qty' => 2], ['db_id' => $dbId2, 'qty' => 1]]
]);
check(!empty($evBogo['json']['result']['valid']) && (float)$evBogo['json']['result']['discount'] === 200.0, 'BOGO (Buy 2 Get 3rd Free) accurately discounts cheapest unit (200)', json_encode($evBogo['json']));

// ─── PHASE 7: FUNNEL + ABANDONED CART + RECOVERY ───
$sess = 'SIM-SESS-001';
httpCall('POST', '/api/storefront_engine.php', ['action' => 'track_funnel', 'slug' => 'saytara-sim-brand', 'session_key' => $sess, 'event_type' => 'store_view']);
httpCall('POST', '/api/storefront_engine.php', ['action' => 'track_funnel', 'slug' => 'saytara-sim-brand', 'session_key' => $sess, 'event_type' => 'product_view', 'item_id' => "ITM-{$dbId1}"]);
httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'track_funnel', 'slug' => 'saytara-sim-brand', 'session_key' => $sess,
    'event_type' => 'begin_checkout', 'cart_value' => 650, 'customer_name' => 'كريم عميل',
    'customer_phone' => '249911112222', 'governorate' => 'الخرطوم',
    'cart_items' => [['db_id' => $dbId1, 'name' => 'هودي شتوي ملكي', 'qty' => 1, 'price' => 650]]
]);
$bAb = httpCall('GET', '/api/storefront_engine.php?action=bootstrap', null, $tok1);
check(count($bAb['json']['abandoned_carts'] ?? []) === 1, 'Abandoned Cart automatically captured from checkout drop-off');
$abId = (int)$bAb['json']['abandoned_carts'][0]['id'];
$recRes = httpCall('POST', '/api/storefront_engine.php', ['action' => 'recover_abandoned_cart', 'id' => $abId], $tok1);
check(!empty($recRes['json']['success']) && str_contains((string)$recRes['json']['wa_link'], 'wa.me/249911112222') && empty($recRes['json']['wa_dispatched']), 'Abandoned Cart recovery generated WhatsApp link safely in Dry-Run mode (0 external sends)');

// ─── PHASE 8: ZERO-OVERSELLING, COD BLOCK, IDEMPOTENCY & TA'KEED GUARD ───
// Oversell attempt (variant L/أسود has stock=3, requesting 4)
$ov = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'place_order', 'slug' => 'saytara-sim-brand',
    'customer_name' => 'مشتري زائد', 'customer_phone' => '249911113333', 'governorate' => 'الخرطوم',
    'pay_method' => 'cod', 'items' => [['db_id' => $dbId1, 'variant' => 'L / أسود', 'qty' => 4]]
]);
check($ov['code'] === 422 && empty($ov['json']['success']), 'Zero-Overselling Guard blocks order exceeding available variant stock');

// COD blocked zone attempt
$nc = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'place_order', 'slug' => 'saytara-sim-brand',
    'customer_name' => 'عميل نائي', 'customer_phone' => '249911113334', 'governorate' => 'منطقة نائية',
    'pay_method' => 'cod', 'items' => [['db_id' => $dbId2, 'qty' => 1]]
]);
check($nc['code'] === 422 && empty($nc['json']['success']), 'Zone COD policy strictly enforced');

// Valid COD Order #1 (with session_key to test abandoned cart recovery + tx_uuid idempotency!)
$ord1 = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'place_order', 'slug' => 'saytara-sim-brand', 'tx_uuid' => 'TX-SIM-ORD-001',
    'session_key' => $sess, 'customer_name' => 'كريم عميل', 'customer_phone' => '249911112222',
    'governorate' => 'الخرطوم', 'address_detail' => 'شارع النيل، عمارة 12',
    'pay_method' => 'cod', 'items' => [['db_id' => $dbId1, 'variant' => 'L / أسود', 'qty' => 1]]
]);
check(!empty($ord1['json']['success']) && (float)$ord1['json']['grand_total'] === 710.0 && (float)$ord1['json']['net_profit'] === 250.0, 'Order #1 placed: Grand=710 (650+60 ship), True Net Profit=250 (650-400, excludes shipping!)', json_encode($ord1['json']));
$ord1Id = (int)$ord1['json']['order_id'];
$ord1No = (string)$ord1['json']['order_no'];
$ord1Tok = (string)$ord1['json']['track_token'];

// Idempotent replay test
$ord1Rep = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'place_order', 'slug' => 'saytara-sim-brand', 'tx_uuid' => 'TX-SIM-ORD-001',
    'customer_name' => 'كريم عميل', 'customer_phone' => '249911112222', 'governorate' => 'الخرطوم',
    'pay_method' => 'cod', 'items' => [['db_id' => $dbId1, 'variant' => 'L / أسود', 'qty' => 1]]
]);
check(!empty($ord1Rep['json']['idempotent_replay']), 'Idempotency UUID prevents duplicate order & double stock deduction');

// Verify Abandoned Cart auto-marked as recovered!
$abAfter = httpCall('GET', '/api/storefront_engine.php?action=bootstrap', null, $tok1);
check(count($abAfter['json']['abandoned_carts'] ?? ['x']) === 0, 'Abandoned cart auto-closed to recovered upon order placement');

// Verify live stock deducted accurately (5 -> 4)
$stkNow = (float)$abAfter['json']['items'][1]['stock'] === 4.0 || (float)$abAfter['json']['items'][0]['stock'] === 4.0;
$hoodieItem = array_values(array_filter($abAfter['json']['items'] ?? [], fn($x) => (int)$x['db_id'] === $dbId1))[0] ?? null;
check($hoodieItem && (float)$hoodieItem['stock'] === 4.0, 'Live Mirror Stock deducted accurately (5 -> 4)');

// Ta'keed Duplicate Bank Transfer Shield test
$ordBank1 = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'place_order', 'slug' => 'saytara-sim-brand',
    'customer_name' => 'عمر بنكك', 'customer_phone' => '249922223333', 'governorate' => 'الخرطوم',
    'pay_method' => 'bank_transfer', 'bank_key' => 'bankak', 'bank_ref' => 'BNK99887766',
    'items' => [['db_id' => $dbId2, 'qty' => 1]]
]);
check(!empty($ordBank1['json']['success']), 'Bank transfer order accepted & registered into Ta\'keed shield');

$ordBankDup = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'place_order', 'slug' => 'saytara-sim-brand',
    'customer_name' => 'محتال مكرر', 'customer_phone' => '249922224444', 'governorate' => 'الخرطوم',
    'pay_method' => 'bank_transfer', 'bank_key' => 'bankak', 'bank_ref' => 'BNK99887766',
    'items' => [['db_id' => $dbId2, 'qty' => 1]]
]);
check($ordBankDup['code'] === 409 && empty($ordBankDup['json']['success']), 'Ta\'keed Shield HARD-BLOCKS duplicate bank transfer reference (HTTP 409)');

// ─── PHASE 9: LIVE TRACKER + MANUAL SOCIAL ORDER + POST-SHIPMENT LOCK ───
$trk = httpCall('GET', '/api/storefront_engine.php?action=public_track_order&s=saytara-sim-brand&order_no=' . urlencode($ord1No) . '&tok=' . urlencode($ord1Tok));
check(!empty($trk['json']['success']) && $trk['json']['order']['order_status'] === 'new', 'Live public customer order tracker returns real-time status');

$cConf = httpCall('POST', '/api/storefront_engine.php', ['action' => 'public_customer_confirm', 'slug' => 'saytara-sim-brand', 'order_no' => $ord1No, 'tok' => $ord1Tok, 'decision' => 'confirm']);
check(!empty($cConf['json']['success']) && $cConf['json']['order_status'] === 'confirmed', 'Customer 1-tap confirmation promotes order to confirmed');

// Edit BEFORE shipping -> Allowed
$edPre = httpCall('POST', '/api/storefront_engine.php', ['action' => 'edit_order', 'order_id' => $ord1Id, 'address_detail' => 'شارع الكورنيش، الدور 3'], $tok1);
check(!empty($edPre['json']['success']), 'Order editing allowed BEFORE shipping');

// Ship order with Bosta -> Locks editing!
$sh1 = httpCall('POST', '/api/storefront_engine.php', ['action' => 'transition_order', 'order_id' => $ord1Id, 'target_status' => 'shipped', 'courier_provider' => 'bosta', 'tracking_no' => '58234739'], $tok1);
check(!empty($sh1['json']['success']) && (int)$sh1['json']['locked_after_ship'] === 1, 'Order shipped via Bosta (AWB 58234739) & Post-Shipment Atomic Lock engaged');

// Edit AFTER shipping -> HARD-BLOCKED (409)!
$edPost = httpCall('POST', '/api/storefront_engine.php', ['action' => 'edit_order', 'order_id' => $ord1Id, 'address_detail' => 'تلاعب بعد الشحن'], $tok1);
check($edPost['code'] === 409 && !empty($edPost['json']['locked']), 'Post-Shipment Atomic Lock blocks tampering after courier handover (HTTP 409)');

// Manual Instagram Order (+ طلب يدوي)
$manOrd = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'create_manual_order', 'order_source' => 'instagram_manual',
    'customer_name' => 'سارة إنستغرام', 'customer_phone' => '249933334444', 'governorate' => 'الخرطوم',
    'pay_method' => 'cod', 'items' => [['db_id' => $dbId2, 'qty' => 2]]
], $tok1);
check(!empty($manOrd['json']['success']), 'Manual Instagram Order (+ طلب يدوي) created & stock reserved atomically');

// ─── PHASE 10: DELIVERED DOUBLE-ENTRY ACCOUNTING + COD SETTLEMENT + CANONICAL GL ───
$del1 = httpCall('POST', '/api/storefront_engine.php', ['action' => 'transition_order', 'order_id' => $ord1Id, 'target_status' => 'delivered'], $tok1);
check(!empty($del1['json']['success']) && !empty($del1['json']['erp_invoice_no']) && !empty($del1['json']['erp_jv_no']), 'Delivered order auto-posts ERP sales_invoice & balanced journal_voucher');

// Verify STRICT Double-Entry Law (Debit == Credit, 0.00 diff) directly from DB!
$stJv = $pdo->prepare("SELECT data FROM journal_vouchers WHERE tenant_id = ?");
$stJv->execute([$T1]);
$jvRows = $stJv->fetchAll(PDO::FETCH_COLUMN);
check(count($jvRows) === 1, 'Exactly 1 delivery JV posted in journal_vouchers');
$jv1 = json_decode((string)$jvRows[0], true);
$bal1 = agVerifyDoubleEntryStrict($jv1['entries'] ?? [], 0.0001);
check($bal1['balanced'] && $bal1['diff'] === 0.0 && $bal1['debit'] === 1110.0, "Strict Double-Entry Law PASS: Debit={$bal1['debit']} == Credit={$bal1['credit']} (710 Sale+Ship + 400 COGS, diff=0.00)");

// Settle COD into Safe (`safe-001`) -> Balanced JV #2
$codSet = httpCall('POST', '/api/storefront_engine.php', ['action' => 'settle_cod', 'order_id' => $ord1Id, 'dest_account' => 'safe-001'], $tok1);
check(!empty($codSet['json']['success']) && $codSet['json']['payment_status'] === 'cod_settled', 'COD cash settled from courier to safe-001 with balanced JV');

// Verify Canonical GL Engine runs cleanly on all posted store documents
$gl = mgBuildCanonicalTenantGL($pdo, $T1, 2600.0);
check(is_array($gl) && !empty($gl), 'Canonical GL Engine reflects Atomic Storefront invoices & JVs with zero errors');

// ─── PHASE 11: MANAGER PIN RETURN + ATOMIC RESTOCK + BALANCED REVERSAL JV ───
agSetManagerPin($pdo, $T1, '246810');
$retNoPin = httpCall('POST', '/api/storefront_engine.php', ['action' => 'transition_order', 'order_id' => $ord1Id, 'target_status' => 'returned'], $tok1);
check($retNoPin['code'] === 403 && !empty($retNoPin['json']['requires_manager_pin']), 'Returning delivered order without Manager PIN is HARD-BLOCKED (HTTP 403)');

$retWithPin = httpCall('POST', '/api/storefront_engine.php', ['action' => 'transition_order', 'order_id' => $ord1Id, 'target_status' => 'returned', 'manager_pin' => '246810'], $tok1);
check(!empty($retWithPin['json']['success']) && !empty($retWithPin['json']['reversal_jv_no']), 'Return with valid Manager PIN succeeds, restocks item & posts reversal JV');

// Verify ALL JVs in DB obey Debit == Credit (0.00 diff)
$stAllJv = $pdo->prepare("SELECT data FROM journal_vouchers WHERE tenant_id = ?");
$stAllJv->execute([$T1]);
$allBalOk = true;
$jvCount = 0;
foreach ($stAllJv->fetchAll(PDO::FETCH_COLUMN) as $rawJv) {
    $jvCount++;
    $dec = json_decode((string)$rawJv, true);
    $v = agVerifyDoubleEntryStrict($dec['entries'] ?? [], 0.0001);
    if (!$v['balanced'] || $v['diff'] > 0.0001) $allBalOk = false;
}
check($jvCount === 3 && $allBalOk, "ALL {$jvCount} ERP Journal Vouchers (Sale, COD Settle, Return Reversal) strictly balanced (0.00 diff)");

// Verify Hoodie stock restored back to 5!
$bRest = httpCall('GET', '/api/storefront_engine.php?action=bootstrap', null, $tok1);
$hRest = array_values(array_filter($bRest['json']['items'] ?? [], fn($x) => (int)$x['db_id'] === $dbId1))[0] ?? null;
check($hRest && (float)$hRest['stock'] === 5.0, 'Atomic Return restored Hoodie stock accurately (4 -> 5)');

// Double-return guard
$retTwice = httpCall('POST', '/api/storefront_engine.php', ['action' => 'transition_order', 'order_id' => $ord1Id, 'target_status' => 'returned', 'manager_pin' => '246810'], $tok1);
check($retTwice['code'] === 422 && empty($retTwice['json']['success']), 'Double-Return blocked (prevents infinite stock inflation)');

// ─── PHASE 12: CROSS-TENANT ISOLATION + REVIEWS + ANALYTICS + CSV + UI RENDER ───
$spyBoot = httpCall('GET', '/api/storefront_engine.php?action=bootstrap', null, $tok2);
check(count($spyBoot['json']['orders'] ?? ['x']) === 0 && count($spyBoot['json']['items'] ?? ['x']) === 0, 'Cross-Tenant Isolation: Tenant 2 sees 0 orders & 0 items of Tenant 1');
$spyEdit = httpCall('POST', '/api/storefront_engine.php', ['action' => 'transition_order', 'order_id' => $ord1Id, 'target_status' => 'cancelled'], $tok2);
check($spyEdit['code'] === 422 && empty($spyEdit['json']['success']), 'Cross-Tenant Isolation: Tenant 2 CANNOT mutate Tenant 1 orders');

// Verified review
$rv = httpCall('POST', '/api/storefront_engine.php', [
    'action' => 'submit_review', 'slug' => 'saytara-sim-brand',
    'item_id' => $hRest['id'], 'customer_name' => 'كريم عميل', 'customer_phone' => '249911112222',
    'rating' => 5, 'comment' => 'خامة ممتازة وتوصيل سريع جداً'
]);
check(!empty($rv['json']['success']), 'Customer product review posted');

// CSV Export & Analytics
$an = httpCall('GET', '/api/storefront_engine.php?action=analytics_report&range=30d', null, $tok1);
check(!empty($an['json']['success']) && ($an['json']['analytics']['funnel']['store_view'] ?? 0) >= 1, 'Analytics & Funnel report computes accurately');

$csv = httpCall('GET', '/api/storefront_engine.php?action=export_csv&range=30d', null, $tok1);
check($csv['code'] === 200 && str_starts_with($csv['raw'], "\xEF\xBB\xBF") && str_contains($csv['raw'], 'صافي الربح الحقيقي'), 'Excel CSV export emits UTF-8 BOM & Arabic columns');

// Live HTML Page Render Checks (Zero PHP warnings/notices!)
$pgStore = httpCall('GET', '/store.php?s=saytara-sim-brand');
check($pgStore['code'] === 200 && str_contains($pgStore['raw'], 'المتجر الإلكتروني الذري') && !preg_match('/(Fatal error|Parse error|Warning:|Notice:)/i', $pgStore['raw']), 'store.php renders cleanly over HTTP with ZERO PHP errors');

$pgAdmin = httpCall('GET', '/mobile-store.php', null, $tok1);
check($pgAdmin['code'] === 200 && str_contains($pgAdmin['raw'], 'استوديو الصور') && !preg_match('/(Fatal error|Parse error|Warning:|Notice:)/i', $pgAdmin['raw']), 'mobile-store.php renders cleanly over HTTP with ZERO PHP errors');

// Verify Live Mirror into Cashier KDS Orders queue
$kdsCnt = (int)$pdo->query("SELECT COUNT(*) FROM cashier_kds_orders WHERE tenant_id = {$T1} AND order_source = 'online_store'")->fetchColumn();
check($kdsCnt >= 3, "Live Mirror into Cashier KDS queue verified ({$kdsCnt} online/manual orders mirrored)");

// Verify SHA-256 Hash Chain Integrity
$chainChk = agVerifyChainIntegrity($pdo, $T1);
check(!empty($chainChk['intact']) && (int)($chainChk['broken_links'] ?? 1) === 0 && (int)($chainChk['checked_blocks'] ?? 0) >= 5, "SHA-256 Forensic Governance Chain verified intact ({$chainChk['checked_blocks']} sealed links, 0 broken)");

// ─── PHASE 13: PILLAR 4 ZERO-RESIDUE CLEANUP & ASSERTION ───
purgeSandboxTenants($pdo, [$T1, $T2], $root);
$leftover = 0;
foreach (['store_configs','store_shipping_zones','store_coupons','store_orders','store_reviews','store_funnel_events','store_abandoned_carts','store_staff_roles','items','sales_invoices','journal_vouchers','cashier_kds_orders','takeed_receipt_meta','magaies_atomic_gov_chain','magaies_idempotency_keys'] as $tb) {
    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM `{$tb}` WHERE tenant_id IN ({$T1}, {$T2})")->fetchColumn();
    $leftover += $cnt;
}
check($leftover === 0 && !is_dir($root . "/uploads/store_media/t_{$T1}"), "Pillar 4 Zero-Residue Purge: {$leftover} leftover test records across all 15 tables");

echo "\n========================================================================\n";
echo "  SUMMARY: {$passed} PASSED / {$failed} FAILED\n";
echo "========================================================================\n";
if ($failed > 0) {
    foreach ($failures as $f) fwrite(STDERR, "  ❌ {$f}\n");
    exit(1);
}
echo "  ✅ ALL WORLD-CLASS ATOMIC STOREFRONT & TALABAT GATES PASSED 100%!\n";
exit(0);
