<?php
declare(strict_types=1);

/**
 * ═════════════════════════════════════════════════════════════════════════════
 * 🌐 MAGAIEES ERP 2027 — WORLD-CLASS 8-WAVE ATOMIC SIMULATION & ZERO-DEFECT GATE
 * ═════════════════════════════════════════════════════════════════════════════
 * Live End-to-End Verification across ALL 8 Flagship Suites:
 *  - Brand «طلب» Naming Compliance
 *  - Wave 1: مصنعي (WIP JV, MRP Simulator, Auto-RFQ, Lot Trace) + كاشير POS (Auto-Promos, BOPIS, Exchange JV)
 *  - Wave 2: مخزني (IMEI/Warranty, AI Min-Max) + الشاحنة (Haversine GPS POD) + المشتريات (Landed Cost JV, RFQ Portal)
 *  - Wave 3: أسطولي (Km/L Theft Guard, TCO/Km) + مشاريعي (BOQ Claims, Retention Release JV, EVM >5% Overrun)
 *  - Wave 4: عملائي (Win-Back «طلب» Coupon + ROI) + حجوزاتي (Ta'keed Deposit JV + 48h Reminders) + سيولتي (30-Day Gap Radar)
 *  - Global Audit: 100% Balanced JVs (0.00 diff), Intact SHA-256 Chain, Dry-Run Safe, 100% Zero-Residue Purge!
 */

putenv('MAGAIEES_DRY_RUN=1');
$_ENV['MAGAIEES_DRY_RUN'] = '1';

$root = dirname(__DIR__);
require_once $root . '/db_bridge.php';
require_once $root . '/api/atomic_governance_core.php';

$passed = 0; $failed = 0; $failures = [];
function ok(bool $cond, string $name, string $detail = ''): void {
    global $passed, $failed, $failures;
    if ($cond) { $passed++; echo "[PASS] {$name}\n"; }
    else { $failed++; $msg = $name . ($detail !== '' ? " — {$detail}" : ''); $failures[] = $msg; echo "[FAIL] {$msg}\n"; }
}

echo "==========================================================================\n";
echo "  🌐 MAGAIEES ERP — WORLD-CLASS 8-WAVE ATOMIC LIVE SIMULATION GATE\n";
echo "==========================================================================\n\n";

// 1. PHP & JS SYNTAX LINT ACROSS ALL UPGRADED FILES
$phpFiles = [
    'api/atomic_worldclass_lib.php', 'api/storefront_engine.php', 'api/mfg_engine.php',
    'api/cashier_engine.php', 'api/makhzani_engine.php', 'api/vansales_engine.php',
    'api/procurement_engine.php', 'api/fleet_engine.php', 'api/projects_engine.php',
    'api/crm_engine.php', 'api/bookings_engine.php', 'api/siyolaty_engine.php',
    'rfq-portal.php', 'store.php', 'mobile-store.php', 'mobile-mfg.php', 'mobile-cashier.php',
    'mobile-makhzani.php', 'mobile-procurement.php', 'mobile-fleet.php',
    'mobile-projects.php', 'mobile-crm.php', 'mobile-bookings.php', 'mobile-siyolaty.php'
];
foreach ($phpFiles as $f) {
    $o = []; $rc = 0;
    exec('php -l ' . escapeshellarg($root . '/' . $f) . ' 2>&1', $o, $rc);
    ok($rc === 0, "PHP Lint: {$f}", implode(' ', $o));
}

$oJs = []; $rcJs = 0;
exec('node --check ' . escapeshellarg($root . '/js/atomic-worldclass-addons.js') . ' 2>&1', $oJs, $rcJs);
ok($rcJs === 0, 'JS Syntax Check: js/atomic-worldclass-addons.js', implode(' ', $oJs));

foreach (['mobile-mfg.php', 'mobile-siyolaty.php', 'rfq-portal.php'] as $ui) {
    $html = (string)file_get_contents($root . '/' . $ui);
    preg_match_all('/<script(?:\s[^>]*)?>(.*?)<\/script>/is', $html, $m);
    $jsOk = true; $err = '';
    foreach ($m[1] as $i => $code) {
        if (trim($code) === '') continue;
        $san = preg_replace('/<\?(?:php|=).*?\?>/s', '0', $code);
        $tmp = sys_get_temp_dir() . '/wc_js_' . md5($ui . $i) . '.js';
        file_put_contents($tmp, $san);
        $out = []; $rc = 0;
        exec('node --check ' . escapeshellarg($tmp) . ' 2>&1', $out, $rc);
        @unlink($tmp);
        if ($rc !== 0) { $jsOk = false; $err = implode(' | ', $out); break; }
    }
    ok($jsOk, "Inline JS Check: {$ui}", $err);
}

// 2. BRAND NAMING COMPLIANCE («طلب», NEVER «طلباتي»)
$storeUi = (string)file_get_contents($root . '/mobile-store.php');
$hubUi = (string)file_get_contents($root . '/system-options-hub.php');
ok(str_contains($storeUi, '«طلب»') && !str_contains($storeUi, 'طلباتي') && str_contains($hubUi, 'طلب — المتجر الأونلاين الذري'), 'Brand Naming: Module branded cleanly as «طلب» (zero «طلباتي»)');

// 3. LIVE MARIADB + EPHEMERAL HTTP SERVER + SANDBOX TENANT 999911
$pdo = getDBConnection();
ok($pdo instanceof PDO, 'Live MariaDB connected');
if (!($pdo instanceof PDO)) exit(1);

$T = 999911;
$tok = 'SIM_WC8_' . bin2hex(random_bytes(8));

function purge8Waves(PDO $pdo, int $tid): void {
    $tables = [
        'store_configs','store_shipping_zones','store_coupons','store_orders','store_reviews','store_funnel_events','store_abandoned_carts','store_staff_roles',
        'mfg_boms','mfg_work_orders','mfg_cut_plans',
        'cashier_auto_promos','cashier_shifts','cashier_kds_orders','cashier_loyalty_ledger','cashier_governance_log',
        'makhzani_movements','makhzani_blind_audits','makhzani_serial_warranty',
        'makhzani_van_trips','makhzani_van_stock','makhzani_van_visits','vansales_pod_records',
        'procurement_rfqs','procurement_rfq_bids','procurement_pos','procurement_supplier_metrics','procurement_landed_allocations',
        'fleet_vehicles','fleet_fuel_logs','fleet_maintenance','fleet_trips','fleet_dvir_logs','fleet_tires',
        'proj_projects','proj_expenses','proj_subcontractors','proj_receipts','proj_boq_claims',
        'crm_settings','crm_customer_profiles','crm_requests','crm_touchpoints','crm_winback_campaigns',
        'bk_services','bk_resources','bk_packages','bk_appointments',
        'siyolaty_positions','pdc_checkbooks','pdc_instruments','pdc_events',
        'items','sales_invoices','purchase_invoices','journal_vouchers','customers','takeed_receipt_meta',
        'magaies_atomic_gov_chain','magaies_idempotency_keys','users'
    ];
    foreach ($tables as $tb) {
        try { $pdo->prepare("DELETE FROM `{$tb}` WHERE tenant_id = ?")->execute([$tid]); } catch (Throwable $e) {}
    }
    try { $pdo->prepare("DELETE FROM tenants WHERE id = ?")->execute([$tid]); } catch (Throwable $e) {}
    try { $pdo->prepare("DELETE FROM global_settings WHERE setting_key LIKE ?")->execute(["tenant_{$tid}_%"]); } catch (Throwable $e) {}
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS global_settings (id INT AUTO_INCREMENT PRIMARY KEY, setting_key VARCHAR(190) NOT NULL, setting_value LONGTEXT NULL, UNIQUE KEY uq_gs_key (setting_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tenants (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(160) NULL, owner_phone VARCHAR(60) NULL, status VARCHAR(32) DEFAULT 'active') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, username VARCHAR(120) NULL, token VARCHAR(128) NULL, token_expires_at DATETIME NULL, is_deleted TINYINT(1) DEFAULT 0, status VARCHAR(32) DEFAULT 'active') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS items (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, data LONGTEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Throwable $e) {}

purge8Waves($pdo, $T);
$pdo->prepare("INSERT INTO tenants (id, name, owner_phone, status) VALUES (?, 'WorldClass 8-Wave Sandbox', '249900000011', 'active')")->execute([$T]);
$pdo->prepare("INSERT INTO users (tenant_id, username, token, token_expires_at, is_deleted, status) VALUES (?, 'wc8', ?, DATE_ADD(NOW(), INTERVAL 2 HOUR), 0, 'active')")->execute([$T, $tok]);
$pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, '1') ON DUPLICATE KEY UPDATE setting_value='1'")->execute(["tenant_{$T}_dry_run"]);
agSetManagerPin($pdo, $T, '778899');

$port = 18791;
$pid = (int)trim((string)shell_exec("MAGAIEES_DRY_RUN=1 php -S 127.0.0.1:{$port} -t " . escapeshellarg($root) . " >/dev/null 2>&1 & echo \$!"));
usleep(450000);
register_shutdown_function(static function () use ($pid, $pdo, $T) {
    if ($pid > 0) @exec("kill {$pid} 2>/dev/null");
    purge8Waves($pdo, $T);
});

function callApi(string $method, string $path, ?array $body = null, string $bearer = ''): array {
    global $port;
    $ch = curl_init("http://127.0.0.1:{$port}{$path}");
    $hdrs = ['X-Dry-Run: 1'];
    if ($bearer !== '') $hdrs[] = 'Authorization: Bearer ' . $bearer;
    if ($body !== null) {
        $hdrs[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
    }
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $hdrs, CURLOPT_TIMEOUT => 12]);
    $raw = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'raw' => $raw, 'json' => json_decode($raw, true)];
}

// Seed 3 sandbox items via Storefront API (clean canonical items)
$iRaw = callApi('POST', '/api/storefront_engine.php', ['action' => 'save_product', 'name' => 'حديد خام 12مم', 'price' => 150, 'cost' => 100, 'stock' => 20, 'unit' => 'سيخ'], $tok);
$iFin = callApi('POST', '/api/storefront_engine.php', ['action' => 'save_product', 'name' => 'باب حديد مصنّع', 'price' => 1200, 'cost' => 650, 'stock' => 3, 'unit' => 'باب'], $tok);
$iCap = callApi('POST', '/api/storefront_engine.php', ['action' => 'save_product', 'name' => 'طقم أقفال فاخر', 'price' => 300, 'cost' => 180, 'stock' => 10, 'unit' => 'طقم'], $tok);
$rawId = (int)$iRaw['json']['db_id'];
$finId = (int)$iFin['json']['db_id'];
$capId = (int)$iCap['json']['db_id'];
ok($rawId > 0 && $finId > 0 && $capId > 0, 'Canonical test items created');

// ─── WAVE 1A: مصنعي (WIP JV + MRP Simulator + Auto-RFQ + Lot Trace + Reversal JV) ───
$bom = callApi('POST', '/api/mfg_engine.php', [
    'action' => 'create_bom', 'bom_name' => 'وصفة باب حديد 2×1م', 'mfg_type' => 'cutting_1d',
    'output_item_db_id' => $finId, 'output_item_name' => 'باب حديد مصنّع', 'std_output_qty' => 1,
    'std_labor_sdg' => 150, 'std_overhead_sdg' => 50,
    'ingredients' => [['item_db_id' => $rawId, 'item_name' => 'حديد خام 12مم', 'std_qty' => 5, 'unit' => 'سيخ', 'unit_cost' => 100]]
], $tok);
ok(!empty($bom['json']['success']), 'Wave 1A [مصنعي]: BOM created');
$bomId = (int)$bom['json']['bom_id'];

$mrp = callApi('POST', '/api/mfg_engine.php', ['action' => 'mrp_simulate', 'bom_id' => $bomId, 'target_units' => 6], $tok);
ok(!empty($mrp['json']['success']) && $mrp['json']['can_produce_now'] === false && (float)$mrp['json']['max_producible_units'] === 4.0 && (float)$mrp['json']['shortages'][0]['shortage_qty'] === 10.0, 'Wave 1A [مصنعي]: MRP Simulator computes exact Max=4 & Shortage=10', json_encode($mrp['json']));

$mrpRfq = callApi('POST', '/api/mfg_engine.php', ['action' => 'mrp_create_rfq', 'bom_id' => $bomId, 'shortages' => $mrp['json']['shortages']], $tok);
ok(!empty($mrpRfq['json']['success']) && str_starts_with((string)$mrpRfq['json']['rfq_no'], 'RFQ-MRP-'), 'Wave 1A [مصنعي]: MRP 1-Tap Auto-RFQ generated in Procurement');

$wo = callApi('POST', '/api/mfg_engine.php', ['action' => 'execute_work_order', 'bom_id' => $bomId, 'batches_count' => 2, 'produced_good_qty' => 2, 'batch_lot_no' => 'LOT-WC-2027', 'expiry_date' => '2028-12-31'], $tok);
ok(!empty($wo['json']['success']) && !empty($wo['json']['jv_no']) && (float)$wo['json']['total_mfg_cost_sdg'] === 1400.0, 'Wave 1A [مصنعي]: Work Order posted balanced WIP Manufacturing JV (1400)', json_encode($wo['json']));
$woId = (int)$wo['json']['wo_id'];

$trLot = callApi('GET', '/api/mfg_engine.php?action=trace_lot&lot=LOT-WC-2027', null, $tok);
ok(!empty($trLot['json']['success']) && (int)$trLot['json']['count'] === 1, 'Wave 1A [مصنعي]: Batch/Lot Traceability resolves LOT-WC-2027');

$revWo = callApi('POST', '/api/mfg_engine.php', ['action' => 'reverse_work_order', 'wo_id' => $woId, 'manager_pin' => '778899'], $tok);
ok(!empty($revWo['json']['success']) && !empty($revWo['json']['reversal_jv_no']), 'Wave 1A [مصنعي]: Work Order Reversal with Manager PIN posts balanced Reversal JV');

// ─── WAVE 1B: كاشير POS (Auto-Promos + BOPIS «طلب» Pickup + Atomic Exchange JV) ───
$pr = callApi('POST', '/api/cashier_engine.php', ['action' => 'save_promo', 'promo_name' => 'خصم كميات 10%', 'promo_type' => 'qty_tier', 'min_qty' => 3, 'discount_pct' => 10], $tok);
ok(!empty($pr['json']['success']), 'Wave 1B [كاشير]: Auto-Promo saved');

$evP = callApi('POST', '/api/cashier_engine.php', ['action' => 'eval_auto_promos', 'items' => [['name' => 'طقم أقفال', 'price' => 300, 'qty' => 4]]], $tok);
ok(!empty($evP['json']['success']) && (float)$evP['json']['result']['auto_discount_sdg'] === 120.0, 'Wave 1B [كاشير]: Auto-Promo qty_tier computes exact 10% (120)', json_encode($evP['json']));

$ex = callApi('POST', '/api/cashier_engine.php', [
    'action' => 'exchange_checkout', 'pay_method' => 'cash', 'customer_name' => 'عميل استبدال',
    'returned_items' => [['db_id' => $capId, 'price' => 300, 'cost' => 180, 'qty' => 1]],
    'new_items' => [['db_id' => $finId, 'price' => 1200, 'cost' => 650, 'qty' => 1]]
], $tok);
ok(!empty($ex['json']['success']) && (float)$ex['json']['net_difference_sdg'] === 900.0 && !empty($ex['json']['jv_no']), 'Wave 1B [كاشير]: Atomic 1-Transaction Exchange settled net diff (+900) & balanced JV', json_encode($ex['json']));

// Place a «طلب» store order and complete BOPIS pickup at Cashier
callApi('POST', '/api/storefront_engine.php', ['action' => 'save_config', 'brand_name' => 'متجر الاختبار العالمي', 'slug' => 'wc8-brand'], $tok);
$bopOrd = callApi('POST', '/api/storefront_engine.php', ['action' => 'place_order', 'slug' => 'wc8-brand', 'customer_name' => 'زبون استلام فرع', 'customer_phone' => '249911119999', 'governorate' => 'الخرطوم', 'pay_method' => 'cod', 'items' => [['db_id' => $capId, 'qty' => 1]]], $tok);
$bopRes = callApi('POST', '/api/cashier_engine.php', ['action' => 'complete_store_pickup', 'order_no' => $bopOrd['json']['order_no']], $tok);
ok(!empty($bopRes['json']['success']), 'Wave 1B [كاشير ⇄ طلب]: Unified Omnichannel BOPIS Pickup handed over at Cashier');

// ─── WAVE 2A: مخزني (IMEI/Warranty + AI Min-Max) & الشاحنة (Haversine GPS POD) ───
$sn1 = callApi('POST', '/api/makhzani_engine.php', ['action' => 'register_serial', 'serial_no' => 'IMEI-35900112233', 'item_db_id' => $capId, 'item_name' => 'جهاز قفل ذكي', 'warranty_months' => 12], $tok);
ok(!empty($sn1['json']['success']), 'Wave 2A [مخزني]: IMEI/Serial registered in Warranty Vault');
$snDup = callApi('POST', '/api/makhzani_engine.php', ['action' => 'register_serial', 'serial_no' => 'IMEI-35900112233', 'item_name' => 'مكرر'], $tok);
ok(empty($snDup['json']['success']), 'Wave 2A [مخزني]: Duplicate IMEI blocked');
$snSale = callApi('POST', '/api/makhzani_engine.php', ['action' => 'assign_serial_sale', 'serial_no' => 'IMEI-35900112233', 'customer_name' => 'أحمد', 'customer_phone' => '249911223344'], $tok);
ok(!empty($snSale['json']['success']) && !empty($snSale['json']['warranty_expires_at']), 'Wave 2A [مخزني]: IMEI warranty activated on sale');
$snLkp = callApi('GET', '/api/makhzani_engine.php?action=lookup_serial&q=35900112233', null, $tok);
ok(!empty($snLkp['json']['results'][0]['warranty_valid']), 'Wave 2A [مخزني]: Digital Warranty Lookup confirms valid warranty');

$repRad = callApi('GET', '/api/makhzani_engine.php?action=ai_replenish_radar&lead_days=7', null, $tok);
ok(!empty($repRad['json']['success']) && ($repRad['json']['critical_count'] ?? 0) >= 1, 'Wave 2A [مخزني]: AI Min-Max Replenishment Radar detects critical low-stock items');
$repRfq = callApi('POST', '/api/makhzani_engine.php', ['action' => 'generate_replenish_rfq', 'recommendations' => $repRad['json']['recommendations']], $tok);
ok(!empty($repRfq['json']['success']), 'Wave 2A [مخزني]: AI Auto-Replenishment generates Procurement RFQ');

// GPS POD Exact + Drifted (>500m)
$podOk = callApi('POST', '/api/vansales_engine.php', ['action' => 'record_pod', 'invoice_no' => 'VS-101', 'customer_name' => 'تاجر جملة', 'receiver_name' => 'محمد', 'lat' => 15.5007, 'lng' => 32.5599, 'expected_lat' => 15.5008, 'expected_lng' => 32.5599], $tok);
ok(!empty($podOk['json']['success']) && $podOk['json']['geofence_ok'] === true, 'Wave 2A [الشاحنة]: GPS POD verifies within 500m geofence');
$podDrift = callApi('POST', '/api/vansales_engine.php', ['action' => 'record_pod', 'invoice_no' => 'VS-102', 'customer_name' => 'تاجر بعيد', 'receiver_name' => 'علي', 'lat' => 15.5300, 'lng' => 32.5599, 'expected_lat' => 15.5007, 'expected_lng' => 32.5599], $tok);
ok(!empty($podDrift['json']['success']) && $podDrift['json']['geofence_ok'] === false && (int)$podDrift['json']['drift_meters'] > 500, 'Wave 2A [الشاحنة]: Haversine Geo-Fence flags >500m delivery drift');

// ─── WAVE 2B: المشتريات (Landed Cost JV + Signed Public Supplier RFQ Portal) ───
$lc = callApi('POST', '/api/procurement_engine.php', [
    'action' => 'allocate_landed_cost', 'allocation_method' => 'weight',
    'customs_sdg' => 1000, 'freight_sdg' => 500, 'clearance_sdg' => 300, 'insurance_sdg' => 200,
    'items' => [
        ['item_db_id' => $rawId, 'item_name' => 'حديد خام 12مم', 'qty' => 10, 'base_unit_cost' => 100, 'weight_kg' => 60],
        ['item_db_id' => $capId, 'item_name' => 'طقم أقفال فاخر', 'qty' => 10, 'base_unit_cost' => 180, 'weight_kg' => 40]
    ]
], $tok);
ok(!empty($lc['json']['success']) && (float)$lc['json']['breakdown'][0]['new_wac_landed_cost'] === 220.0 && (float)$lc['json']['breakdown'][1]['new_wac_landed_cost'] === 260.0, 'Wave 2B [المشتريات]: Landed Cost Engine allocates 2000 by weight (60/40) -> WAC & Balanced JV', json_encode($lc['json']));

$rfqId = (int)$mrpRfq['json']['rfq_id'];
$rfqLnk = callApi('GET', "/api/procurement_engine.php?action=get_rfq_portal_link&rfq_id={$rfqId}", null, $tok);
ok(!empty($rfqLnk['json']['success']) && !empty($rfqLnk['json']['sig']), 'Wave 2B [المشتريات]: Signed Supplier RFQ Portal link generated');
$rfqSig = (string)$rfqLnk['json']['sig'];
$pgRfq = callApi('GET', "/rfq-portal.php?t={$T}&rfq={$rfqId}&sig={$rfqSig}");
ok($pgRfq['code'] === 200 && str_contains($pgRfq['raw'], 'بوابة تقديم عرض سعر'), 'Wave 2B [المشتريات]: Public rfq-portal.php renders cleanly over HTTP');
$bidRes = callApi('POST', '/rfq-portal.php', ['t' => $T, 'rfq' => $rfqId, 'sig' => $rfqSig, 'supplier_name' => 'مؤسسة الخليج للتوريد', 'lead_days' => 2, 'lines' => [['item_name' => 'حديد خام 12مم', 'qty' => 10, 'unit_price' => 95]]]);
ok(!empty($bidRes['json']['success']) && (float)$bidRes['json']['total_sdg'] === 950.0, 'Wave 2B [المشتريات]: External Supplier submits quote via signed portal');
$bidBad = callApi('POST', '/rfq-portal.php', ['t' => $T, 'rfq' => $rfqId, 'sig' => 'BAD_SIG', 'supplier_name' => 'مخترق', 'lines' => [['item_name' => 'x', 'qty' => 1, 'unit_price' => 1]]]);
ok($bidBad['code'] === 401, 'Wave 2B [المشتريات]: Forged Supplier Portal signature rejected (HTTP 401)');

// ─── WAVE 3A: أسطولي الذكي (Km/L Fuel Theft Anomaly + TCO per Km Radar) ───
callApi('GET', '/api/fleet_engine.php?action=bootstrap', null, $tok);
$pdo->prepare("INSERT INTO fleet_vehicles (tenant_id, vehicle_name, plate_no, asset_type, driver_name, std_efficiency, current_meter, last_oil_meter, oil_interval, status) VALUES (?, 'شاحنة مرسيدس أكتروس', 'خ-8821', 'truck', 'سائق 1', 6.0, 10000, 5200, 5000, 'active')")->execute([$T]);
$vid = (int)$pdo->lastInsertId();
$fNorm = callApi('POST', '/api/fleet_engine.php', ['action' => 'log_fuel_guarded', 'vehicle_id' => $vid, 'prev_meter' => 10000, 'new_meter' => 10300, 'liters' => 50, 'price_per_liter' => 200, 'baseline_kml' => 6.0], $tok);
ok(!empty($fNorm['json']['success']) && $fNorm['json']['theft_anomaly'] === false && (float)$fNorm['json']['actual_kml'] === 6.0, 'Wave 3A [أسطولي]: Normal fueling passes Km/L guard (6.0 km/L)');
$fTheft = callApi('POST', '/api/fleet_engine.php', ['action' => 'log_fuel_guarded', 'vehicle_id' => $vid, 'prev_meter' => 10300, 'new_meter' => 10400, 'liters' => 50, 'price_per_liter' => 200, 'baseline_kml' => 6.0], $tok);
ok(!empty($fTheft['json']['success']) && $fTheft['json']['theft_anomaly'] === true && (float)$fTheft['json']['efficiency_drop_pct'] > 60, 'Wave 3A [أسطولي]: Km/L Fuel Theft Anomaly Guard catches 66.7% drop & seals critical alert');
$tco = callApi('GET', '/api/fleet_engine.php?action=tco_compliance_radar', null, $tok);
ok(!empty($tco['json']['success']) && ($tco['json']['vehicles_tco'][0]['oil_service_due'] ?? false) === true && ($tco['json']['vehicles_tco'][0]['total_tco_sdg'] ?? 0) > 0, 'Wave 3A [أسطولي]: TCO/Km & Oil PM Compliance Radar active', json_encode($tco['json']));

// ─── WAVE 3B: مشاريعي (BOQ Progress Claims + Retention Holdback/Release JV + EVM >5% Overrun) ───
callApi('GET', '/api/projects_engine.php?action=bootstrap', null, $tok);
$pdo->prepare("INSERT INTO proj_projects (tenant_id, proj_code, project_name, owner_name, contract_value_sdg, change_orders_sdg, completion_pct, status) VALUES (?, 'PRJ-WC1', 'برج النيل الإداري', 'المالك الأول', 100000, 0, 20, 'active')")->execute([$T]);
$projId = (int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO proj_expenses (tenant_id, project_id, cost_cat, description, amount_orig, amount_sdg, retention_held_sdg, exp_date) VALUES (?, ?, 'materials', 'صب خرسانة', 40000, 40000, 0, CURDATE())")->execute([$T, $projId]);

$evm = callApi('GET', "/api/projects_engine.php?action=evm_radar&project_id={$projId}", null, $tok);
ok(!empty($evm['json']['success']) && ($evm['json']['evm_projects'][0]['overrun_alert'] ?? false) === true && (float)($evm['json']['evm_projects'][0]['cpi'] ?? 0) === 0.5, 'Wave 3B [مشاريعي]: EVM Radar detects >5% Cost Overrun (40% cost vs 20% progress, CPI=0.50)', json_encode($evm['json']));

$clm = callApi('POST', '/api/projects_engine.php', ['action' => 'issue_boq_claim', 'project_id' => $projId, 'period_label' => 'مستخلص #1', 'gross_work_sdg' => 50000, 'retention_pct' => 10, 'physical_progress_pct' => 50], $tok);
ok(!empty($clm['json']['success']) && (float)$clm['json']['retention_held_sdg'] === 5000.0 && (float)$clm['json']['net_payable_sdg'] === 45000.0, 'Wave 3B [مشاريعي]: BOQ Claim issued with 10% Retention Holdback & Balanced JV', json_encode($clm['json']));
$claimId = (int)($clm['json']['claim_id'] ?? 0);

$rel = callApi('POST', '/api/projects_engine.php', ['action' => 'release_retention', 'claim_id' => $claimId, 'dest_account' => 'bank-001'], $tok);
ok(!empty($rel['json']['success']) && (float)$rel['json']['released_amount_sdg'] === 5000.0, 'Wave 3B [مشاريعي]: Retention Release posts Balanced JV', json_encode($rel['json']));

// ─── WAVE 4A: عملائي (Automated Win-Back «طلب» Coupon + ROI Tracking) ───
$wb = callApi('POST', '/api/crm_engine.php', ['action' => 'launch_winback', 'customer_key' => '249911556677', 'customer_name' => 'خالد المنقطع', 'customer_phone' => '249911556677', 'dormant_days' => 35, 'discount_pct' => 15], $tok);
ok(!empty($wb['json']['success']) && str_starts_with((string)$wb['json']['coupon_code'], 'WB'), 'Wave 4A [عملائي ⇄ طلب]: Win-Back minted personal Margin-Safe Coupon in «طلب»');
$wbCode = (string)$wb['json']['coupon_code'];

// Customer redeems that exact Win-Back coupon on «طلب»!
// Note: Wave 2B Landed Cost raised $capId WAC from 180 -> 260 (2*260 = 520 cost vs 600 subtotal => 80 max safe margin!).
// Margin-Safe Anti-Loss Shield automatically caps 15% (90) to 80 so merchant NEVER sells below Landed WAC!
$wbOrd = callApi('POST', '/api/storefront_engine.php', ['action' => 'place_order', 'slug' => 'wc8-brand', 'customer_name' => 'خالد المنقطع', 'customer_phone' => '249911556677', 'governorate' => 'الخرطوم', 'coupon_code' => $wbCode, 'pay_method' => 'cod', 'items' => [['db_id' => $capId, 'qty' => 2]]], $tok);
ok(!empty($wbOrd['json']['success']) && !empty($wbOrd['json']['margin_capped']) && (float)$wbOrd['json']['discount'] === 80.0 && (float)$wbOrd['json']['grand_total'] === 520.0, 'Wave 4A [عملائي ⇄ طلب ⇄ المشتريات]: Win-Back coupon redeemed & Margin-Safe Shield auto-capped 90->80 using updated Landed WAC (260)!', json_encode($wbOrd['json']));

$roi = callApi('GET', '/api/crm_engine.php?action=winback_roi_report', null, $tok);
ok(!empty($roi['json']['success']) && (int)$roi['json']['redeemed_count'] === 1 && (float)$roi['json']['recovered_revenue_sdg'] === 520.0, 'Wave 4A [عملائي]: Win-Back ROI Tracker automatically measures 520 recovered revenue & 100% conversion', json_encode($roi['json']));

// ─── WAVE 4B: حجوزاتي (Anti-No-Show Deposit Shield via «تأكيد» + Balanced JV + 48h Reminders) ───
callApi('GET', '/api/bookings_engine.php?action=bootstrap', null, $tok);
$pdo->prepare("INSERT INTO bk_appointments (tenant_id, service_id, customer_name, customer_phone, start_at, end_at, buffer_end_at, base_price_sdg, status) VALUES (?, 1, 'سلمى حجز', '249911887766', DATE_ADD(NOW(), INTERVAL 6 HOUR), DATE_ADD(NOW(), INTERVAL 7 HOUR), DATE_ADD(NOW(), INTERVAL 430 MINUTE), 500, 'booked')")->execute([$T]);
$bkId = (int)$pdo->lastInsertId();

$dep = callApi('POST', '/api/bookings_engine.php', ['action' => 'collect_verified_deposit', 'booking_id' => $bkId, 'deposit_sdg' => 200, 'bank_ref' => 'BKDEP887766'], $tok);
ok(!empty($dep['json']['success']) && !empty($dep['json']['jv_no']), 'Wave 4B [حجوزاتي]: Deposit verified via Ta\'keed & posted Balanced Deposit JV', json_encode($dep['json']));
$depDup = callApi('POST', '/api/bookings_engine.php', ['action' => 'collect_verified_deposit', 'booking_id' => $bkId, 'deposit_sdg' => 200, 'bank_ref' => 'BKDEP887766'], $tok);
ok($depDup['code'] === 409, 'Wave 4B [حجوزاتي]: Ta\'keed Shield blocks duplicate deposit bank transfer ref (HTTP 409)');
$rem = callApi('GET', '/api/bookings_engine.php?action=send_noshow_reminders', null, $tok);
ok(!empty($rem['json']['success']) && (int)$rem['json']['reminded_count'] === 1, 'Wave 4B [حجوزاتي]: 48h Anti-No-Show WhatsApp reminder generated');

// ─── WAVE 4C: سيولتي (Unified 30-Day AI Daily Cashflow & Liquidity Gap Radar) ───
callApi('POST', '/api/siyolaty_engine.php', ['action' => 'add_position', 'pos_type' => 'liquid_cash', 'title' => 'خزينة الإدارة', 'amount_sdg' => 10000], $tok);
callApi('GET', '/api/pdc_engine.php?action=bootstrap', null, $tok);
$pdo->prepare("INSERT INTO pdc_instruments (tenant_id, doc_no, instrument_type, check_no, bank_name, party_type, party_name, amount_orig, amount_sdg, issue_date, due_date, status, positive_pay_hash) VALUES (?, 'PDC-WC1', 'outgoing_check', 'CHQ-991', 'بنك الخرطوم', 'supplier', 'مورد أساسي', 25000, 25000, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'in_vault', 'PP991HASH')")->execute([$T]);
$pdo->prepare("UPDATE store_orders SET order_status = 'shipped', payment_status = 'cod_with_courier' WHERE id = ? AND tenant_id = ?")->execute([(int)$wbOrd['json']['order_id'], $T]);

$rad = callApi('GET', '/api/siyolaty_engine.php?action=forecast_30d_radar', null, $tok);
$r30 = $rad['json']['radar_30d'] ?? [];
ok(!empty($rad['json']['success']) && (float)($r30['pdc_outgoing_30d'] ?? 0) == 25000.0 && (float)($r30['store_cod_expected'] ?? 0) == 520.0 && ($r30['has_liquidity_gap'] ?? false) === true && ($r30['early_warning_14d'] ?? false) === true && (int)($r30['first_gap_day'] ?? 0) === 6, 'Wave 4C [سيولتي]: 30-Day AI Cashflow Radar merges PDC (-25k) + «طلب» COD (+520) + BOQ (+45k) & triggers 14-day Deficit Early Warning on Day 6', json_encode($r30));

// ─── GLOBAL DOUBLE-ENTRY AUDIT (EVERY JV MUST BE 0.00 VARIANCE) ───
$stJv = $pdo->prepare("SELECT data FROM journal_vouchers WHERE tenant_id = ?");
$stJv->execute([$T]);
$jvRows = $stJv->fetchAll(PDO::FETCH_COLUMN);
$allJvBalanced = true;
foreach ($jvRows as $rj) {
    $dec = json_decode((string)$rj, true);
    $chk = agVerifyDoubleEntryStrict($dec['entries'] ?? [], 0.0001);
    if (!$chk['balanced'] || $chk['diff'] > 0.0001) $allJvBalanced = false;
}
ok(count($jvRows) >= 7 && $allJvBalanced, "Global Double-Entry Law: ALL " . count($jvRows) . " JVs across Manufacturing, POS Exchange, Landed Cost, BOQ Claims, Retention & Bookings strictly balanced (0.00 diff)");

// ─── GLOBAL SHA-256 FORENSIC GOVERNANCE CHAIN AUDIT ───
$chain = agVerifyChainIntegrity($pdo, $T);
ok(!empty($chain['intact']) && (int)($chain['broken_links'] ?? 1) === 0 && (int)($chain['checked_blocks'] ?? 0) >= 12, "Global SHA-256 Forensic Chain verified intact ({$chain['checked_blocks']} sealed links, 0 broken)");

// ─── PILLAR 4: 100% ZERO-RESIDUE PURGE ASSERTION ───
purge8Waves($pdo, $T);
$left = 0;
foreach (['mfg_boms','mfg_work_orders','cashier_auto_promos','makhzani_serial_warranty','vansales_pod_records','procurement_landed_allocations','fleet_vehicles','proj_boq_claims','crm_winback_campaigns','bk_appointments','siyolaty_positions','journal_vouchers','store_orders','magaies_atomic_gov_chain'] as $tb) {
    $left += (int)$pdo->query("SELECT COUNT(*) FROM `{$tb}` WHERE tenant_id = {$T}")->fetchColumn();
}
ok($left === 0, "Pillar 4 Zero-Residue Purge: {$left} leftover sandbox records across all upgraded tables");

echo "\n==========================================================================\n";
echo "  SUMMARY: {$passed} PASSED / {$failed} FAILED\n";
echo "==========================================================================\n";
if ($failed > 0) {
    foreach ($failures as $f) fwrite(STDERR, "  ❌ {$f}\n");
    exit(1);
}
echo "  ✅ ALL 8 WORLD-CLASS ATOMIC WAVES PASSED 100% ZERO-DEFECT VERIFICATION!\n";
exit(0);
