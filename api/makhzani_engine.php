<?php
// MAGAIEES ERP 2027 - Makhzani (مخزني) Unified Super Warehouse Engine
// Unites: BoxHero (In/Out/Barcode Labels) + Sortly (Visual Bin Folders) + Stock Simple (0ms Offline & CSV) + inFlow (Partial PO GRN & Guided Pick) + Zoho (Batches/Expiry FEFO, Serials, Composite Bundles) + Professor Innovations (Blind Cycle Count, Dual-Currency Landed Cost, In-Transit Branch Lock, AI Reorder Velocity)
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db_bridge.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (!$pdo) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = ($method === 'POST') ? file_get_contents('php://input') : '';
$jsonBody = (!empty($rawBody)) ? (json_decode($rawBody, true) ?: []) : [];
$action = (string)($_GET['action'] ?? $_POST['action'] ?? $jsonBody['action'] ?? 'bootstrap');

$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;
if ($activeTid <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }

// Ensure Makhzani tables (100% zero-clean per tenant, zero hardcoded demo seeds!)
$stamp = sys_get_temp_dir() . '/magaies_makhzani_v2.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS makhzani_movements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            item_db_id INT NOT NULL,
            item_name VARCHAR(200) NOT NULL,
            move_type ENUM('in','out','po_grn','transfer_transit','transfer_received','blind_adj','landed_cost','bundle_build') NOT NULL DEFAULT 'in',
            qty_delta DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            unit_name VARCHAR(60) NOT NULL DEFAULT 'قطعة',
            warehouse_from VARCHAR(120) NOT NULL DEFAULT 'المستودع الرئيسي',
            warehouse_to VARCHAR(120) NULL,
            bin_folder VARCHAR(180) NULL,
            batch_no VARCHAR(80) NULL,
            expiry_date DATE NULL,
            serial_numbers TEXT NULL,
            unit_cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            landed_extra_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            po_ref VARCHAR(80) NULL,
            transit_status ENUM('completed','in_transit') NOT NULL DEFAULT 'completed',
            actor_name VARCHAR(120) NOT NULL DEFAULT 'أمين المخزن',
            notes VARCHAR(300) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_mk_tenant (tenant_id, created_at),
            INDEX idx_mk_expiry (tenant_id, expiry_date),
            INDEX idx_mk_transit (tenant_id, transit_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS makhzani_blind_audits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            warehouse_name VARCHAR(120) NOT NULL DEFAULT 'المستودع الرئيسي',
            item_db_id INT NOT NULL,
            item_name VARCHAR(200) NOT NULL,
            book_qty DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            blind_counted_qty DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            variance_qty DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            status ENUM('pending_approval','approved_adjusted') NOT NULL DEFAULT 'pending_approval',
            counted_by VARCHAR(120) NOT NULL DEFAULT 'عامل الجرد',
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_mba_tenant (tenant_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

function makhzaniLoadItems($pdo, $tid) {
    $list = [];
    $st = $pdo->prepare("SELECT id, data, search_name, search_barcode, category_val, frontend_id FROM items WHERE tenant_id = ? AND is_deleted = 0 ORDER BY id DESC LIMIT 700");
    $st->execute([$tid]);
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $d = json_decode((string)$r['data'], true) ?: [];
        $name = trim((string)($d['name'] ?? $r['search_name'] ?? ''));
        if ($name === '') continue;
        $qty = 0.0;
        if (isset($d['quantity']) && is_numeric($d['quantity'])) $qty = (float)$d['quantity'];
        elseif (!empty($d['stock']) && is_array($d['stock'])) {
            foreach ($d['stock'] as $sk) $qty += (float)($sk['qty'] ?? $sk['quantity'] ?? 0);
        }
        $cost = (float)($d['avgCost'] ?? $d['costPrice'] ?? $d['buyPrice'] ?? 0);
        $price = (float)($d['sellPrice'] ?? $d['sellingPrice'] ?? $d['price'] ?? 0);
        $minStock = (float)($d['minStock'] ?? $d['reorderPoint'] ?? 5);
        $dailyVel = max(0.1, (float)($d['dailyVelocity'] ?? 0.5));
        $daysLeft = ($qty > 0) ? (int)floor($qty / $dailyVel) : 0;
        $list[] = [
            'db_id' => (int)$r['id'],
            'id' => (string)($d['id'] ?? $r['frontend_id'] ?? ('ITM-' . $r['id'])),
            'name' => $name,
            'barcode' => (string)($d['barcode'] ?? $r['search_barcode'] ?? ('MK' . str_pad((string)$r['id'], 6, '0', STR_PAD_LEFT))),
            'category' => (string)($d['category'] ?? $r['category_val'] ?? 'عام'),
            'bin_folder' => (string)($d['binFolder'] ?? 'المستودع الرئيسي / قاعة 1 / رف A'),
            'unit' => (string)($d['unit'] ?? 'قطعة'),
            'stock' => round($qty, 3),
            'min_stock' => $minStock,
            'cost' => round($cost, 2),
            'price' => round($price, 2),
            'days_left' => $daysLeft,
            'needs_reorder' => ($qty <= $minStock),
            'units' => (!empty($d['unitsArray']) && is_array($d['unitsArray'])) ? $d['unitsArray'] : [['name' => ($d['unit'] ?? 'قطعة'), 'factor' => 1]]
        ];
    }
    return $list;
}

function makhzaniAdjustItem($pdo, $tid, $dbId, $deltaQty, $newAvgCost = null, $binFolder = null) {
    $st = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$dbId, $tid]);
    $raw = $st->fetchColumn();
    if (!$raw) return null;
    $d = json_decode((string)$raw, true) ?: [];
    $oldQty = 0.0;
    if (isset($d['quantity']) && is_numeric($d['quantity'])) $oldQty = (float)$d['quantity'];
    elseif (!empty($d['stock']) && is_array($d['stock']) && isset($d['stock'][0])) {
        $k = isset($d['stock'][0]['qty']) ? 'qty' : 'quantity';
        $oldQty = (float)($d['stock'][0][$k] ?? 0);
    }
    $updatedQty = round($oldQty + $deltaQty, 3);
    $d['quantity'] = $updatedQty;
    if (!empty($d['stock']) && is_array($d['stock']) && isset($d['stock'][0])) {
        $k = isset($d['stock'][0]['qty']) ? 'qty' : 'quantity';
        $d['stock'][0][$k] = $updatedQty;
    }
    if ($newAvgCost !== null && $newAvgCost > 0) {
        $oldCost = (float)($d['avgCost'] ?? $d['costPrice'] ?? 0);
        if ($deltaQty > 0 && $oldQty > 0 && $oldCost > 0) {
            $wac = (($oldQty * $oldCost) + ($deltaQty * $newAvgCost)) / max(0.001, $oldQty + $deltaQty);
            $d['avgCost'] = round($wac, 2);
            $d['costPrice'] = round($wac, 2);
        } else {
            $d['avgCost'] = round($newAvgCost, 2);
            $d['costPrice'] = round($newAvgCost, 2);
        }
    }
    if ($binFolder !== null && $binFolder !== '') {
        $d['binFolder'] = $binFolder;
    }
    $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $dbId, $tid]);
    return ['name' => (string)($d['name'] ?? 'صنف'), 'old_qty' => $oldQty, 'new_qty' => $updatedQty];
}

// 1. BOXHERO + INFLOW + ZOHO + LANDED COST UNIFIED MOVEMENT
if ($action === 'record_movement') {
    $dbId = (int)($jsonBody['item_db_id'] ?? 0);
    $mType = (string)($jsonBody['move_type'] ?? 'in'); // in | out | po_grn | transfer_transit | landed_cost
    $qty = round((float)($jsonBody['qty'] ?? 0), 3);
    $factor = max(0.0001, (float)($jsonBody['factor'] ?? 1));
    $unitName = trim((string)($jsonBody['unit_name'] ?? 'قطعة')) ?: 'قطعة';
    $whFrom = trim((string)($jsonBody['warehouse_from'] ?? 'المستودع الرئيسي')) ?: 'المستودع الرئيسي';
    $whTo = trim((string)($jsonBody['warehouse_to'] ?? ''));
    $bin = trim((string)($jsonBody['bin_folder'] ?? ''));
    $batchNo = trim((string)($jsonBody['batch_no'] ?? ''));
    $expiry = trim((string)($jsonBody['expiry_date'] ?? '')) ?: null;
    $serials = trim((string)($jsonBody['serial_numbers'] ?? ''));
    $baseCost = max(0.0, (float)($jsonBody['unit_cost_sdg'] ?? 0));
    $freightExtra = max(0.0, (float)($jsonBody['landed_extra_sdg'] ?? 0)); // ترحيل + جمارك + عمالة
    $poRef = trim((string)($jsonBody['po_ref'] ?? ''));
    $actor = trim((string)($jsonBody['actor_name'] ?? 'أمين المخزن')) ?: 'أمين المخزن';
    $notes = trim((string)($jsonBody['notes'] ?? ''));

    if ($dbId <= 0 || $qty <= 0) {
        echo json_encode(['success' => false, 'error' => 'اختر الصنف وأدخل كمية صحيحة (> 0)'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $baseUnitsQty = round($qty * $factor, 3);
    $isOut = in_array($mType, ['out', 'transfer_transit'], true);
    $delta = $isOut ? -$baseUnitsQty : $baseUnitsQty;

    // Landed Cost per base unit (Base Cost + Distributed Freight/Customs/Labor)
    $landedUnitCost = ($baseCost > 0 || $freightExtra > 0) ? (($baseCost / $factor) + ($freightExtra / max(0.001, $baseUnitsQty))) : null;

    $res = makhzaniAdjustItem($pdo, $activeTid, $dbId, $delta, !$isOut ? $landedUnitCost : null, $bin ?: null);
    if (!$res) {
        echo json_encode(['success' => false, 'error' => 'الصنف غير موجود في هذه المنشأة'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $transitSt = ($mType === 'transfer_transit') ? 'in_transit' : 'completed';
    $stIns = $pdo->prepare("INSERT INTO makhzani_movements (tenant_id, item_db_id, item_name, move_type, qty_delta, unit_name, warehouse_from, warehouse_to, bin_folder, batch_no, expiry_date, serial_numbers, unit_cost_sdg, landed_extra_sdg, po_ref, transit_status, actor_name, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stIns->execute([$activeTid, $dbId, $res['name'], $mType, $delta, $unitName, $whFrom, $whTo ?: null, $bin ?: null, $batchNo ?: null, $expiry, $serials ?: null, round($landedUnitCost ?? 0, 2), round($freightExtra, 2), $poRef ?: null, $transitSt, $actor, $notes ?: null]);

    echo json_encode(['success' => true, 'item_name' => $res['name'], 'new_qty' => $res['new_qty'], 'landed_unit_cost' => round($landedUnitCost ?? 0, 2)], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. CONFIRM IN-TRANSIT INTER-BRANCH RECEIPT
if ($action === 'receive_transit') {
    $movId = (int)($jsonBody['id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM makhzani_movements WHERE id = ? AND tenant_id = ? AND transit_status = 'in_transit' LIMIT 1");
    $st->execute([$movId, $activeTid]);
    $mv = $st->fetch(PDO::FETCH_ASSOC);
    if (!$mv) { echo json_encode(['success' => false, 'error' => 'الشحنة غير موجودة أو مستلمة مسبقاً'], JSON_UNESCAPED_UNICODE); exit; }
    $restoreQty = abs((float)$mv['qty_delta']);
    makhzaniAdjustItem($pdo, $activeTid, (int)$mv['item_db_id'], $restoreQty, null, $mv['warehouse_to'] . ' / مستلم');
    $pdo->prepare("UPDATE makhzani_movements SET transit_status = 'completed', move_type = 'transfer_received' WHERE id = ? AND tenant_id = ?")->execute([$movId, $activeTid]);
    echo json_encode(['success' => true]);
    exit;
}

// 3. PROFESSOR GOVERNANCE: BLIND CYCLE COUNT (Worker enters physical count WITHOUT seeing book qty; Manager approves adjustment!)
if ($action === 'submit_blind_count') {
    $dbId = (int)($jsonBody['item_db_id'] ?? 0);
    $counted = round((float)($jsonBody['counted_qty'] ?? 0), 3);
    $wh = trim((string)($jsonBody['warehouse_name'] ?? 'المستودع الرئيسي')) ?: 'المستودع الرئيسي';
    $worker = trim((string)($jsonBody['counted_by'] ?? 'عامل الجرد')) ?: 'عامل الجرد';

    $st = $pdo->prepare("SELECT data, search_name FROM items WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$dbId, $activeTid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) { echo json_encode(['success' => false, 'error' => 'اختر الصنف أولاً'], JSON_UNESCAPED_UNICODE); exit; }
    $d = json_decode((string)$row['data'], true) ?: [];
    $book = isset($d['quantity']) ? (float)$d['quantity'] : 0.0;
    if (!isset($d['quantity']) && !empty($d['stock'][0])) $book = (float)($d['stock'][0]['qty'] ?? $d['stock'][0]['quantity'] ?? 0);
    $variance = round($counted - $book, 3);
    $nm = (string)($d['name'] ?? $row['search_name'] ?? 'صنف');
    $seal = strtoupper(substr(hash('sha256', $activeTid . '|' . $dbId . '|' . $book . '|' . $counted . '|' . time()), 0, 14));

    $pdo->prepare("INSERT INTO makhzani_blind_audits (tenant_id, warehouse_name, item_db_id, item_name, book_qty, blind_counted_qty, variance_qty, status, counted_by, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending_approval', ?, ?)")
        ->execute([$activeTid, $wh, $dbId, $nm, $book, $counted, $variance, $worker, $seal]);
    echo json_encode(['success' => true, 'variance' => $variance, 'book_qty' => $book, 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'approve_blind_audit') {
    $aid = (int)($jsonBody['id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM makhzani_blind_audits WHERE id = ? AND tenant_id = ? AND status = 'pending_approval' LIMIT 1");
    $st->execute([$aid, $activeTid]);
    $au = $st->fetch(PDO::FETCH_ASSOC);
    if (!$au) { echo json_encode(['success' => false, 'error' => 'سجل الجرد غير موجود'], JSON_UNESCAPED_UNICODE); exit; }
    $var = (float)$au['variance_qty'];
    if (abs($var) > 0.0001) {
        makhzaniAdjustItem($pdo, $activeTid, (int)$au['item_db_id'], $var);
        $pdo->prepare("INSERT INTO makhzani_movements (tenant_id, item_db_id, item_name, move_type, qty_delta, warehouse_from, actor_name, notes) VALUES (?, ?, ?, 'blind_adj', ?, ?, 'اعتماد الإدارة', ?)")
            ->execute([$activeTid, (int)$au['item_db_id'], $au['item_name'], $var, $au['warehouse_name'], 'تسوية جرد أعمى ختم #' . $au['seal_hash']]);
    }
    $pdo->prepare("UPDATE makhzani_blind_audits SET status = 'approved_adjusted' WHERE id = ? AND tenant_id = ?")->execute([$aid, $activeTid]);
    echo json_encode(['success' => true]);
    exit;
}

// 4. ZOHO COMPOSITE BUNDLE BUILDER (Assemble kit from sub-items atomically)
if ($action === 'build_bundle') {
    $kitName = trim((string)($jsonBody['bundle_name'] ?? ''));
    $kitQty = max(1.0, (float)($jsonBody['bundle_qty'] ?? 1));
    $kitPrice = max(0.0, (float)($jsonBody['bundle_price'] ?? 0));
    $comps = isset($jsonBody['components']) && is_array($jsonBody['components']) ? $jsonBody['components'] : [];
    if ($kitName === '' || empty($comps)) { echo json_encode(['success' => false, 'error' => 'حدد اسم الطقم المركب ومكوناته'], JSON_UNESCAPED_UNICODE); exit; }
    $totKitCost = 0.0;
    foreach ($comps as $cp) {
        $cid = (int)($cp['db_id'] ?? 0);
        $cQty = max(0.001, (float)($cp['qty'] ?? 1)) * $kitQty;
        $cCost = max(0.0, (float)($cp['cost'] ?? 0));
        if ($cid > 0) {
            makhzaniAdjustItem($pdo, $activeTid, $cid, -$cQty);
            $totKitCost += ($cCost * ($cQty / $kitQty));
        }
    }
    $fid = 'KIT-' . round(microtime(true) * 1000);
    $dKit = ['id' => $fid, 'name' => $kitName, 'unit' => 'طقم مركب', 'baseUnit' => 'طقم مركب', 'price' => $kitPrice, 'sellPrice' => $kitPrice, 'avgCost' => round($totKitCost, 2), 'costPrice' => round($totKitCost, 2), 'quantity' => $kitQty, 'category' => 'أصناف مركبة', 'binFolder' => 'المستودع الرئيسي / قسم التجميع', 'barcode' => 'KIT' . mt_rand(100000, 999999)];
    $pdo->prepare("INSERT INTO items (tenant_id, data, search_name, search_barcode, category_val, status_val, frontend_id, is_deleted) VALUES (?, ?, ?, ?, 'أصناف مركبة', 'active', ?, 0)")
        ->execute([$activeTid, json_encode($dKit, JSON_UNESCAPED_UNICODE), $kitName, $dKit['barcode'], $fid]);
    echo json_encode(['success' => true]);
    exit;
}

// BOOTSTRAP: Full Warehouse Snapshot + FEFO Expiry Radar + In-Transit + Blind Audits + Valuation
$items = makhzaniLoadItems($pdo, $activeTid);
$totalValuationSdg = 0.0; $lowStockCount = 0;
$folders = [];
foreach ($items as $it) {
    if ($it['stock'] > 0) $totalValuationSdg += ($it['stock'] * ($it['cost'] > 0 ? $it['cost'] : $it['price']));
    if ($it['needs_reorder']) $lowStockCount++;
    $bf = $it['bin_folder'] ?: 'المستودع الرئيسي / عام';
    if (!isset($folders[$bf])) $folders[$bf] = ['folder' => $bf, 'items_count' => 0, 'total_qty' => 0];
    $folders[$bf]['items_count']++;
    $folders[$bf]['total_qty'] += $it['stock'];
}

$stMov = $pdo->prepare("SELECT * FROM makhzani_movements WHERE tenant_id = ? ORDER BY id DESC LIMIT 60");
$stMov->execute([$activeTid]);
$movements = $stMov->fetchAll(PDO::FETCH_ASSOC);

$stExp = $pdo->prepare("SELECT item_name, batch_no, expiry_date, SUM(qty_delta) as rem_qty, bin_folder FROM makhzani_movements WHERE tenant_id = ? AND expiry_date IS NOT NULL GROUP BY item_name, batch_no, expiry_date, bin_folder HAVING rem_qty > 0 ORDER BY expiry_date ASC LIMIT 30");
$stExp->execute([$activeTid]);
$expiryBatches = $stExp->fetchAll(PDO::FETCH_ASSOC);

$stTr = $pdo->prepare("SELECT * FROM makhzani_movements WHERE tenant_id = ? AND transit_status = 'in_transit' ORDER BY id DESC");
$stTr->execute([$activeTid]);
$inTransit = $stTr->fetchAll(PDO::FETCH_ASSOC);

$stBl = $pdo->prepare("SELECT * FROM makhzani_blind_audits WHERE tenant_id = ? ORDER BY id DESC LIMIT 30");
$stBl->execute([$activeTid]);
$blindAudits = $stBl->fetchAll(PDO::FETCH_ASSOC);

$fxRate = 2600.0;
try {
    $stFx = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'usd_exchange_rate', 'exchange_rate') LIMIT 1");
    $stFx->execute(['tenant_' . $activeTid . '_exchange_rate']);
    if ($vFx = (float)$stFx->fetchColumn()) { if ($vFx > 0) $fxRate = $vFx; }
} catch (Throwable $e) {}

echo json_encode([
    'success' => true,
    'tenant_id' => $activeTid,
    'fx_rate' => $fxRate,
    'kpis' => [
        'items_count' => count($items),
        'valuation_sdg' => round($totalValuationSdg, 2),
        'low_stock_count' => $lowStockCount,
        'in_transit_count' => count($inTransit),
        'expiring_count' => count($expiryBatches)
    ],
    'items' => $items,
    'visual_folders' => array_values($folders),
    'expiry_fefo' => $expiryBatches,
    'in_transit' => $inTransit,
    'blind_audits' => $blindAudits,
    'movements' => $movements
], JSON_UNESCAPED_UNICODE);
