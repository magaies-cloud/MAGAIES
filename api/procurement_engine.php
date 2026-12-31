<?php
// MAGAIEES ERP 2027 - Unified Atomic Procurement & Supplier Price Intelligence Engine (10x1)
// Synthesizes: SAP Ariba + Coupa + GEP SMART + JAGGAER + Zip + Precoro + Procurify + Kissflow + Odoo Purchase + Zoho Auto-PO
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';

$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (!$pdo) { http_response_code(500); echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE); exit; }

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = ($method === 'POST') ? file_get_contents('php://input') : '';
$jsonBody = (!empty($rawBody)) ? (json_decode($rawBody, true) ?: []) : [];
$action = (string)($_GET['action'] ?? $_POST['action'] ?? $jsonBody['action'] ?? 'bootstrap');

$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;
if ($activeTid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE); exit; }
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
agEnsureTables($pdo);
agEnforcePanicLockOnPost($pdo, $activeTid, $method, $action, ['award_po', 'approve_po'], [], ['bootstrap', 'price_radar']);

// Zero-Clean Procurement Tables (Strictly tenant-isolated, zero hardcoded demo rows!)
$stamp = sys_get_temp_dir() . '/magaies_procurement_v1.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS procurement_rfqs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            rfq_no VARCHAR(60) NOT NULL,
            title VARCHAR(200) NOT NULL,
            source_type ENUM('manual','auto_shortage') NOT NULL DEFAULT 'manual',
            status ENUM('open','awarded','closed') NOT NULL DEFAULT 'open',
            currency VARCHAR(10) NOT NULL DEFAULT 'SDG',
            usd_rate DECIMAL(15,4) NOT NULL DEFAULT 2500.0000,
            items_json LONGTEXT NOT NULL,
            weights_json TEXT NULL,
            created_by VARCHAR(120) NOT NULL DEFAULT 'مسؤول المشتريات',
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_prfq_t (tenant_id, status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS procurement_rfq_bids (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            rfq_id INT NOT NULL,
            supplier_id VARCHAR(100) NOT NULL,
            supplier_name VARCHAR(180) NOT NULL,
            supplier_phone VARCHAR(40) NULL,
            currency VARCHAR(10) NOT NULL DEFAULT 'SDG',
            fx_rate DECIMAL(15,4) NOT NULL DEFAULT 1.0000,
            freight_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            customs_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            credit_days INT NOT NULL DEFAULT 0,
            delivery_days INT NOT NULL DEFAULT 2,
            quality_score DECIMAL(5,2) NOT NULL DEFAULT 90.00,
            lines_json LONGTEXT NOT NULL,
            total_base_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            total_landed_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            weighted_score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            is_winner TINYINT(1) NOT NULL DEFAULT 0,
            notes VARCHAR(255) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_pbid_rfq_sup (tenant_id, rfq_id, supplier_id),
            INDEX idx_pbid_rfq (tenant_id, rfq_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS procurement_pos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            po_no VARCHAR(60) NOT NULL,
            rfq_id INT NULL,
            supplier_id VARCHAR(100) NOT NULL,
            supplier_name VARCHAR(180) NOT NULL,
            supplier_phone VARCHAR(40) NULL,
            currency VARCHAR(10) NOT NULL DEFAULT 'SDG',
            fx_rate DECIMAL(15,4) NOT NULL DEFAULT 1.0000,
            lines_json LONGTEXT NOT NULL,
            subtotal_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            freight_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            customs_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            total_landed_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            credit_days INT NOT NULL DEFAULT 0,
            expected_days INT NOT NULL DEFAULT 2,
            status ENUM('pending_approval','approved_open','grn_received','matched_closed','blocked_variance') NOT NULL DEFAULT 'approved_open',
            approval_by VARCHAR(120) NULL,
            grn_qty_total DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            grn_lines_json LONGTEXT NULL,
            invoice_no VARCHAR(80) NULL,
            invoice_amount_sdg DECIMAL(15,2) NULL,
            match_status ENUM('unmatched','matched_ok','blocked_variance','pin_overridden') NOT NULL DEFAULT 'unmatched',
            match_variance_pct DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            match_notes TEXT NULL,
            split_guard_flagged TINYINT(1) NOT NULL DEFAULT 0,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            approved_at DATETIME NULL,
            matched_at DATETIME NULL,
            INDEX idx_ppo_t (tenant_id, status, created_at),
            INDEX idx_ppo_sup (tenant_id, supplier_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS procurement_supplier_metrics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            supplier_id VARCHAR(100) NOT NULL,
            supplier_name VARCHAR(180) NOT NULL,
            orders_count INT NOT NULL DEFAULT 0,
            on_time_count INT NOT NULL DEFAULT 0,
            total_qty_ordered DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            total_qty_damaged DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            price_variance_sum DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            total_spend_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            last_delivery_at DATETIME NULL,
            tier ENUM('gold','trusted','warning','blocked') NOT NULL DEFAULT 'trusted',
            UNIQUE KEY uq_psm_t_sup (tenant_id, supplier_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

function prGetSetting($pdo, $tid, $key, $default = '') {
    try {
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?) LIMIT 1");
        $st->execute(['tenant_' . $tid . '_' . $key, $key]);
        $v = $st->fetchColumn();
        return ($v !== false && $v !== null && $v !== '') ? $v : $default;
    } catch (Throwable $e) { return $default; }
}

function prLoadUsdRate($pdo, $tid) {
    $v = (float)prGetSetting($pdo, $tid, 'usd_rate', prGetSetting($pdo, $tid, 'exchange_rate', 2500));
    return ($v > 1) ? $v : 2500.0;
}

function prLoadPoLimit($pdo, $tid) {
    $v = (float)prGetSetting($pdo, $tid, 'procurement_po_limit', 0);
    return max(0.0, $v);
}

function prLoadItems($pdo, $tid) {
    $list = [];
    $st = $pdo->prepare("SELECT id, frontend_id, data, search_name, search_barcode, category_val FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 700");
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
        $minStock = (float)($d['minStock'] ?? $d['reorderPoint'] ?? 5);
        $list[] = [
            'db_id' => (int)$r['id'],
            'id' => (string)($d['id'] ?? $r['frontend_id'] ?? ('ITM-' . $r['id'])),
            'name' => $name,
            'barcode' => (string)($d['barcode'] ?? $r['search_barcode'] ?? ''),
            'category' => (string)($d['category'] ?? $r['category_val'] ?? 'عام'),
            'unit' => (string)($d['unit'] ?? 'قطعة'),
            'stock' => round($qty, 3),
            'min_stock' => $minStock,
            'cost' => round($cost, 2),
            'needs_reorder' => ($qty <= $minStock),
            'suggested_po_qty' => ($qty <= $minStock) ? max(1, ceil(($minStock * 2) - $qty)) : 0
        ];
    }
    return $list;
}

function prLoadSuppliers($pdo, $tid) {
    $list = [];
    $st = $pdo->prepare("SELECT id, frontend_id, supplier_id, data FROM suppliers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 500");
    $st->execute([$tid]);
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $d = json_decode((string)$r['data'], true) ?: [];
        $name = trim((string)($d['name'] ?? ''));
        if ($name === '') continue;
        $sid = (string)($d['id'] ?? $r['frontend_id'] ?? $r['supplier_id'] ?? ('SUP-' . $r['id']));
        $phone = preg_replace('/[^\d]/', '', (string)($d['phone'] ?? $d['whatsapp'] ?? $d['mobile'] ?? ''));
        $bal = (float)($d['balance_sdg'] ?? $d['balance'] ?? 0);
        $list[] = [
            'db_id' => (int)$r['id'],
            'id' => $sid,
            'name' => $name,
            'phone' => $phone,
            'balance_sdg' => round($bal, 2),
            'credit_limit' => (float)($d['creditLimit'] ?? 0),
            'payment_terms_days' => (int)($d['paymentTermsDays'] ?? 0)
        ];
    }
    return $list;
}

// Historical Price Radar: Mines real tenant purchase_invoices + awarded POs (Zero fake history!)
function prMineHistoricalPrices($pdo, $tid, $usdRate) {
    $byItemKey = [];
    $supStats = [];
    try {
        $st = $pdo->prepare("SELECT invoice_no, date_val, data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (invoice_no IS NULL OR (invoice_no NOT LIKE 'GRN%' AND invoice_no NOT LIKE 'Z%')) ORDER BY id DESC LIMIT 500");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode((string)$r['data'], true) ?: [];
            if (!empty($d['isGRN']) || !empty($d['isDeleted']) || !empty($d['deleted'])) continue;
            $supName = trim((string)($d['supplierName'] ?? $d['supplier'] ?? 'مورد'));
            $supId = (string)($d['supplierId'] ?? $supName);
            $cur = strtoupper((string)($d['currency'] ?? 'SDG'));
            $fx = (float)($d['exchangeRate'] ?? ($cur === 'USD' ? $usdRate : 1));
            if ($fx <= 0) $fx = 1.0;
            $invNo = (string)($r['invoice_no'] ?? $d['invoiceNo'] ?? $d['id'] ?? '');
            $dt = (string)($r['date_val'] ?? $d['date'] ?? date('Y-m-d'));
            $lines = $d['items'] ?? $d['rows'] ?? [];
            if (!is_array($lines)) continue;
            $invSpend = 0.0;
            foreach ($lines as $ln) {
                if (!is_array($ln)) continue;
                $nm = trim((string)($ln['name'] ?? $ln['itemName'] ?? ''));
                if ($nm === '') continue;
                $iid = (string)($ln['itemId'] ?? $ln['id'] ?? '');
                $qty = max(0.001, (float)($ln['qty'] ?? $ln['quantity'] ?? 1));
                $rawP = (float)($ln['landedUnitCost'] ?? $ln['unitCost'] ?? $ln['price'] ?? $ln['cost'] ?? 0);
                if ($rawP <= 0) continue;
                $pSdg = ($cur === 'USD') ? round($rawP * $fx, 2) : round($rawP, 2);
                $invSpend += ($pSdg * $qty);
                $key = mb_strtolower($nm, 'UTF-8');
                $entry = ['supplier_id' => $supId, 'supplier_name' => $supName, 'price_sdg' => $pSdg, 'qty' => $qty, 'date' => $dt, 'doc' => $invNo, 'source' => 'invoice'];
                $byItemKey[$key][] = $entry;
                if ($iid !== '') $byItemKey['id:' . $iid][] = $entry;
            }
            if (!isset($supStats[$supId])) $supStats[$supId] = ['supplier_id' => $supId, 'supplier_name' => $supName, 'inv_count' => 0, 'total_spend_sdg' => 0.0];
            $supStats[$supId]['inv_count']++;
            $supStats[$supId]['total_spend_sdg'] += $invSpend;
        }
    } catch (Throwable $e) {}

    // Also incorporate closed/approved procurement POs
    try {
        $stP = $pdo->prepare("SELECT po_no, supplier_id, supplier_name, lines_json, created_at FROM procurement_pos WHERE tenant_id = ? ORDER BY id DESC LIMIT 300");
        $stP->execute([$tid]);
        while ($r = $stP->fetch(PDO::FETCH_ASSOC)) {
            $lines = json_decode((string)$r['lines_json'], true) ?: [];
            foreach ($lines as $ln) {
                $nm = trim((string)($ln['item_name'] ?? ''));
                $pSdg = (float)($ln['landed_unit_sdg'] ?? $ln['unit_price_sdg'] ?? 0);
                if ($nm === '' || $pSdg <= 0) continue;
                $key = mb_strtolower($nm, 'UTF-8');
                $entry = ['supplier_id' => $r['supplier_id'], 'supplier_name' => $r['supplier_name'], 'price_sdg' => round($pSdg, 2), 'qty' => (float)($ln['qty'] ?? 1), 'date' => substr((string)$r['created_at'], 0, 10), 'doc' => $r['po_no'], 'source' => 'po'];
                $byItemKey[$key][] = $entry;
                if (!empty($ln['item_id'])) $byItemKey['id:' . $ln['item_id']][] = $entry;
            }
        }
    } catch (Throwable $e) {}
    return ['items' => $byItemKey, 'suppliers' => $supStats];
}

function prSummarizeHistory($entries) {
    if (empty($entries)) return ['count' => 0, 'min_price' => 0, 'max_price' => 0, 'avg_price' => 0, 'last_price' => 0, 'cheapest_supplier' => '', 'last_supplier' => '', 'trend_pct' => 0, 'records' => []];
    $minP = PHP_FLOAT_MAX; $maxP = 0.0; $sum = 0.0; $cheapSup = '';
    foreach ($entries as $e) {
        $p = (float)$e['price_sdg'];
        $sum += $p;
        if ($p < $minP) { $minP = $p; $cheapSup = $e['supplier_name']; }
        if ($p > $maxP) $maxP = $p;
    }
    $cnt = count($entries);
    $avg = round($sum / $cnt, 2);
    $last = (float)$entries[0]['price_sdg'];
    $trend = ($avg > 0) ? round((($last - $avg) / $avg) * 100, 1) : 0.0;
    return [
        'count' => $cnt,
        'min_price' => round($minP, 2),
        'max_price' => round($maxP, 2),
        'avg_price' => $avg,
        'last_price' => round($last, 2),
        'cheapest_supplier' => $cheapSup,
        'last_supplier' => $entries[0]['supplier_name'],
        'trend_pct' => $trend,
        'records' => array_slice($entries, 0, 20)
    ];
}

// Recompute JAGGAER Weighted Scoring + Odoo Per-Item Cheapest Matrix across all bids of an RFQ
function prEvaluateRfqMatrix($pdo, $tid, $rfqRow, $bids) {
    $rfqItems = json_decode((string)$rfqRow['items_json'], true) ?: [];
    $weights = json_decode((string)($rfqRow['weights_json'] ?? ''), true) ?: ['price' => 50, 'credit' => 20, 'delivery' => 20, 'quality' => 10];
    $wSum = max(1, (float)($weights['price'] ?? 50) + (float)($weights['credit'] ?? 20) + (float)($weights['delivery'] ?? 20) + (float)($weights['quality'] ?? 10));

    $minTotalLanded = PHP_FLOAT_MAX;
    $maxCredit = 1;
    $minDelivery = PHP_FLOAT_MAX;
    $itemMinMap = []; // idx => ['price' => min, 'bid_id' => id, 'supplier_name' => name]

    $parsedBids = [];
    foreach ($bids as $b) {
        $bLines = json_decode((string)$b['lines_json'], true) ?: [];
        $totL = (float)$b['total_landed_sdg'];
        if ($totL > 0 && $totL < $minTotalLanded) $minTotalLanded = $totL;
        if ((int)$b['credit_days'] > $maxCredit) $maxCredit = (int)$b['credit_days'];
        $dd = max(1, (int)$b['delivery_days']);
        if ($dd < $minDelivery) $minDelivery = $dd;
        foreach ($bLines as $idx => $ln) {
            $lu = (float)($ln['landed_unit_sdg'] ?? 0);
            if ($lu <= 0) continue;
            $k = (string)($ln['item_key'] ?? $idx);
            if (!isset($itemMinMap[$k]) || $lu < $itemMinMap[$k]['price']) {
                $itemMinMap[$k] = ['price' => $lu, 'bid_id' => (int)$b['id'], 'supplier_id' => $b['supplier_id'], 'supplier_name' => $b['supplier_name']];
            }
        }
        $b['lines'] = $bLines;
        $parsedBids[] = $b;
    }

    $bestBidId = 0; $bestScore = -1.0;
    foreach ($parsedBids as &$b) {
        $totL = max(1.0, (float)$b['total_landed_sdg']);
        $pScore = ($minTotalLanded < PHP_FLOAT_MAX) ? min(100.0, ($minTotalLanded / $totL) * 100.0) : 100.0;
        $cScore = ($maxCredit > 0) ? min(100.0, ((int)$b['credit_days'] / $maxCredit) * 100.0) : 0.0;
        $dScore = ($minDelivery < PHP_FLOAT_MAX) ? min(100.0, ($minDelivery / max(1, (int)$b['delivery_days'])) * 100.0) : 100.0;
        $qScore = min(100.0, max(0.0, (float)$b['quality_score']));
        $wScore = round((($pScore * ($weights['price'] ?? 50)) + ($cScore * ($weights['credit'] ?? 20)) + ($dScore * ($weights['delivery'] ?? 20)) + ($qScore * ($weights['quality'] ?? 10))) / $wSum, 1);
        $b['weighted_score'] = $wScore;
        $b['score_breakdown'] = ['price' => round($pScore, 1), 'credit' => round($cScore, 1), 'delivery' => round($dScore, 1), 'quality' => round($qScore, 1)];
        if ($wScore > $bestScore) { $bestScore = $wScore; $bestBidId = (int)$b['id']; }
        try {
            $pdo->prepare("UPDATE procurement_rfq_bids SET weighted_score = ? WHERE id = ? AND tenant_id = ?")->execute([$wScore, $b['id'], $tid]);
        } catch (Throwable $e) {}
    }
    unset($b);

    // Split-award total savings calculation (Odoo Best-per-Item vs Worst Bid)
    $splitTotal = 0.0; $maxBidTotal = 0.0;
    foreach ($parsedBids as $b) { if ((float)$b['total_landed_sdg'] > $maxBidTotal) $maxBidTotal = (float)$b['total_landed_sdg']; }
    foreach ($rfqItems as $idx => $it) {
        $k = (string)($it['item_key'] ?? $idx);
        if (isset($itemMinMap[$k])) $splitTotal += ($itemMinMap[$k]['price'] * max(1, (float)($it['qty'] ?? 1)));
    }
    return [
        'rfq' => array_merge($rfqRow, ['items' => $rfqItems, 'weights' => $weights]),
        'bids' => $parsedBids,
        'cheapest_per_item' => $itemMinMap,
        'recommended_bid_id' => $bestBidId,
        'split_award_total_sdg' => round($splitTotal, 2),
        'estimated_savings_sdg' => ($maxBidTotal > 0 && $splitTotal > 0) ? round(max(0, $maxBidTotal - $splitTotal), 2) : 0.0
    ];
}

function prUpdateSupplierMetric($pdo, $tid, $supId, $supName, $onTime, $orderedQty, $damagedQty, $varPct, $spendSdg) {
    $st = $pdo->prepare("SELECT * FROM procurement_supplier_metrics WHERE tenant_id = ? AND supplier_id = ? LIMIT 1");
    $st->execute([$tid, $supId]);
    $cur = $st->fetch(PDO::FETCH_ASSOC);
    if (!$cur) {
        $orders = 1; $ot = $onTime ? 1 : 0; $oq = $orderedQty; $dq = $damagedQty; $vs = $varPct; $sp = $spendSdg;
    } else {
        $orders = (int)$cur['orders_count'] + 1;
        $ot = (int)$cur['on_time_count'] + ($onTime ? 1 : 0);
        $oq = (float)$cur['total_qty_ordered'] + $orderedQty;
        $dq = (float)$cur['total_qty_damaged'] + $damagedQty;
        $vs = (float)$cur['price_variance_sum'] + $varPct;
        $sp = (float)$cur['total_spend_sdg'] + $spendSdg;
    }
    $otif = ($orders > 0) ? ($ot / $orders) * 100.0 : 100.0;
    $defRate = ($oq > 0) ? ($dq / $oq) * 100.0 : 0.0;
    $avgVar = ($orders > 0) ? ($vs / $orders) : 0.0;
    $tier = 'trusted';
    if ($defRate >= 10.0 || $otif < 55.0 || $avgVar > 12.0) $tier = 'blocked';
    elseif ($defRate >= 4.0 || $otif < 75.0 || $avgVar > 5.0) $tier = 'warning';
    elseif ($orders >= 2 && $otif >= 90.0 && $defRate <= 1.5 && $avgVar <= 2.0) $tier = 'gold';

    $pdo->prepare("INSERT INTO procurement_supplier_metrics (tenant_id, supplier_id, supplier_name, orders_count, on_time_count, total_qty_ordered, total_qty_damaged, price_variance_sum, total_spend_sdg, last_delivery_at, tier)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
        ON DUPLICATE KEY UPDATE supplier_name=VALUES(supplier_name), orders_count=VALUES(orders_count), on_time_count=VALUES(on_time_count), total_qty_ordered=VALUES(total_qty_ordered), total_qty_damaged=VALUES(total_qty_damaged), price_variance_sum=VALUES(price_variance_sum), total_spend_sdg=VALUES(total_spend_sdg), last_delivery_at=NOW(), tier=VALUES(tier)")
        ->execute([$tid, $supId, $supName, $orders, $ot, round($oq, 3), round($dq, 3), round($vs, 2), round($sp, 2), $tier]);
    return ['tier' => $tier, 'otif_pct' => round($otif, 1), 'defect_pct' => round($defRate, 2), 'avg_price_var_pct' => round($avgVar, 2)];
}

// ============================================================================
// 1. BOOTSTRAP — Full 10x1 Tenant Procurement Dashboard
// ============================================================================
if ($action === 'bootstrap') {
    $usdRate = prLoadUsdRate($pdo, $activeTid);
    $poLimit = prLoadPoLimit($pdo, $activeTid);
    $items = prLoadItems($pdo, $activeTid);
    $suppliers = prLoadSuppliers($pdo, $activeTid);
    $hist = prMineHistoricalPrices($pdo, $activeTid, $usdRate);

    // Enrich shortage items with historical cheapest supplier (Zoho Auto-PO)
    $shortages = [];
    foreach ($items as $it) {
        if (!$it['needs_reorder']) continue;
        $k1 = 'id:' . $it['id'];
        $k2 = mb_strtolower($it['name'], 'UTF-8');
        $entries = $hist['items'][$k1] ?? $hist['items'][$k2] ?? [];
        $sum = prSummarizeHistory($entries);
        $it['hist_cheapest_price'] = $sum['min_price'] ?: $it['cost'];
        $it['hist_cheapest_supplier'] = $sum['cheapest_supplier'];
        $it['hist_avg_price'] = $sum['avg_price'] ?: $it['cost'];
        $shortages[] = $it;
    }

    // Load RFQs + evaluated matrices
    $rfqsOut = [];
    $stR = $pdo->prepare("SELECT * FROM procurement_rfqs WHERE tenant_id = ? ORDER BY id DESC LIMIT 30");
    $stR->execute([$activeTid]);
    $rfqRows = $stR->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rfqRows as $rfq) {
        $stB = $pdo->prepare("SELECT * FROM procurement_rfq_bids WHERE tenant_id = ? AND rfq_id = ? ORDER BY weighted_score DESC, total_landed_sdg ASC");
        $stB->execute([$activeTid, $rfq['id']]);
        $rfqsOut[] = prEvaluateRfqMatrix($pdo, $activeTid, $rfq, $stB->fetchAll(PDO::FETCH_ASSOC));
    }

    // Load POs
    $stP = $pdo->prepare("SELECT * FROM procurement_pos WHERE tenant_id = ? ORDER BY id DESC LIMIT 60");
    $stP->execute([$activeTid]);
    $pos = [];
    $pendingApproval = 0; $blockedMatches = 0; $splitGuardHits = 0; $totalPoVal = 0.0;
    while ($p = $stP->fetch(PDO::FETCH_ASSOC)) {
        $p['lines'] = json_decode((string)$p['lines_json'], true) ?: [];
        $p['grn_lines'] = json_decode((string)($p['grn_lines_json'] ?? ''), true) ?: [];
        if ($p['status'] === 'pending_approval') $pendingApproval++;
        if ($p['match_status'] === 'blocked_variance' || $p['status'] === 'blocked_variance') $blockedMatches++;
        if (!empty($p['split_guard_flagged'])) $splitGuardHits++;
        $totalPoVal += (float)$p['total_landed_sdg'];
        $pos[] = $p;
    }

    // Kissflow Supplier Scorecard (Merge metrics table + real purchase_invoices spend)
    $scorecard = [];
    $stM = $pdo->prepare("SELECT * FROM procurement_supplier_metrics WHERE tenant_id = ? ORDER BY total_spend_sdg DESC");
    $stM->execute([$activeTid]);
    $seenSup = [];
    while ($m = $stM->fetch(PDO::FETCH_ASSOC)) {
        $orders = max(1, (int)$m['orders_count']);
        $otif = round(((int)$m['on_time_count'] / $orders) * 100, 1);
        $def = ((float)$m['total_qty_ordered'] > 0) ? round(((float)$m['total_qty_damaged'] / (float)$m['total_qty_ordered']) * 100, 2) : 0.0;
        $avgVar = round((float)$m['price_variance_sum'] / $orders, 2);
        $histSpend = (float)($hist['suppliers'][$m['supplier_id']]['total_spend_sdg'] ?? 0);
        $scorecard[] = [
            'supplier_id' => $m['supplier_id'],
            'supplier_name' => $m['supplier_name'],
            'orders_count' => (int)$m['orders_count'] + (int)($hist['suppliers'][$m['supplier_id']]['inv_count'] ?? 0),
            'otif_pct' => $otif,
            'defect_pct' => $def,
            'avg_price_var_pct' => $avgVar,
            'total_spend_sdg' => round((float)$m['total_spend_sdg'] + $histSpend, 2),
            'tier' => $m['tier']
        ];
        $seenSup[$m['supplier_id']] = true;
    }
    foreach ($hist['suppliers'] as $sid => $hs) {
        if (isset($seenSup[$sid])) continue;
        $scorecard[] = [
            'supplier_id' => $sid,
            'supplier_name' => $hs['supplier_name'],
            'orders_count' => (int)$hs['inv_count'],
            'otif_pct' => 100.0,
            'defect_pct' => 0.0,
            'avg_price_var_pct' => 0.0,
            'total_spend_sdg' => round((float)$hs['total_spend_sdg'], 2),
            'tier' => 'trusted'
        ];
    }

    // Recent Coupa / Precoro Governance Alerts for Procurement
    $alerts = [];
    try {
        $stA = $pdo->prepare("SELECT event_type, severity, actor_name, amount_sdg, details, seal_hash, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND module_name = 'procurement' ORDER BY id DESC LIMIT 20");
        $stA->execute([$activeTid]);
        $alerts = $stA->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}

    echo json_encode([
        'success' => true,
        'usd_rate' => $usdRate,
        'po_approval_limit' => $poLimit,
        'kpis' => [
            'open_rfqs' => count(array_filter($rfqRows, fn($x) => $x['status'] === 'open')),
            'pending_approvals' => $pendingApproval,
            'blocked_3way' => $blockedMatches,
            'shortage_items' => count($shortages),
            'split_guard_alerts' => $splitGuardHits,
            'total_po_sdg' => round($totalPoVal, 2)
        ],
        'items' => $items,
        'suppliers' => $suppliers,
        'shortages' => $shortages,
        'rfqs' => $rfqsOut,
        'pos' => $pos,
        'scorecard' => $scorecard,
        'gov_alerts' => $alerts
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 2. HISTORICAL PRICE RADAR & SHOULD-COST (GEP SMART + Coupa + Zoho)
// ============================================================================
if ($action === 'price_radar') {
    $usdRate = prLoadUsdRate($pdo, $activeTid);
    $itemId = trim((string)($_GET['item_id'] ?? $jsonBody['item_id'] ?? ''));
    $itemName = trim((string)($_GET['item_name'] ?? $jsonBody['item_name'] ?? ''));
    $hist = prMineHistoricalPrices($pdo, $activeTid, $usdRate);
    $entries = [];
    if ($itemId !== '' && !empty($hist['items']['id:' . $itemId])) $entries = $hist['items']['id:' . $itemId];
    elseif ($itemName !== '' && !empty($hist['items'][mb_strtolower($itemName, 'UTF-8')])) $entries = $hist['items'][mb_strtolower($itemName, 'UTF-8')];
    $summary = prSummarizeHistory($entries);
    echo json_encode(['success' => true, 'item_id' => $itemId, 'item_name' => $itemName, 'usd_rate' => $usdRate, 'radar' => $summary], JSON_UNESCAPED_UNICODE);
    exit;
}

// Idempotency guard for POST mutations
$txUuid = trim((string)($jsonBody['tx_uuid'] ?? ''));
if ($method === 'POST' && $txUuid !== '') {
    $cached = agCheckIdempotency($pdo, $activeTid, 'procurement', $txUuid);
    if ($cached) { echo json_encode($cached, JSON_UNESCAPED_UNICODE); exit; }
}

// ============================================================================
// 3. SAVE GOVERNANCE SETTINGS (PO Approval Limit for Zip/Procurify + Split Guard)
// ============================================================================
if ($action === 'save_settings') {
    $limit = max(0, (float)($jsonBody['po_approval_limit'] ?? 0));
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    $check = agVerifyManagerPin($pdo, $activeTid, $pin);
    if (empty($check['valid'])) { echo json_encode(['success' => false, 'error' => '🔐 رمز المدير السري (Manager PIN) غير صحيح — يلزم الرمز المعتمد لإتمام العملية', 'need_pin' => true], JSON_UNESCAPED_UNICODE); exit; }
    $k = 'tenant_' . $activeTid . '_procurement_po_limit';
    $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([$k, (string)$limit]);
    $seal = agSealEvent($pdo, $activeTid, 'procurement', 'po_limit_updated', 'info', 'المدير المالي', "تحديث سقف اعتماد أوامر الشراء التلقائي إلى " . number_format($limit, 2) . " ج.س", $limit);
    $resp = ['success' => true, 'po_approval_limit' => $limit, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'procurement', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 4. CREATE RFQ (Manual OR 1-Click Auto-RFQ from Makhzani Reorder Shortages)
// ============================================================================
if ($action === 'create_rfq') {
    $usdRate = prLoadUsdRate($pdo, $activeTid);
    $title = trim((string)($jsonBody['title'] ?? ''));
    $sourceType = !empty($jsonBody['auto_from_shortages']) ? 'auto_shortage' : 'manual';
    $currency = strtoupper(trim((string)($jsonBody['currency'] ?? 'SDG')));
    if (!in_array($currency, ['SDG', 'USD'], true)) $currency = 'SDG';
    $weights = $jsonBody['weights'] ?? ['price' => 50, 'credit' => 20, 'delivery' => 20, 'quality' => 10];
    $rawItems = $jsonBody['items'] ?? [];

    if ($sourceType === 'auto_shortage' && empty($rawItems)) {
        $allItems = prLoadItems($pdo, $activeTid);
        foreach ($allItems as $it) {
            if ($it['needs_reorder']) {
                $rawItems[] = ['item_db_id' => $it['db_id'], 'item_id' => $it['id'], 'item_name' => $it['name'], 'unit' => $it['unit'], 'qty' => $it['suggested_po_qty'], 'ref_cost' => $it['cost']];
            }
        }
    }
    $cleanItems = [];
    foreach ($rawItems as $idx => $it) {
        $nm = trim((string)($it['item_name'] ?? $it['name'] ?? ''));
        $qty = max(0.001, (float)($it['qty'] ?? 0));
        if ($nm === '' || $qty <= 0) continue;
        $cleanItems[] = [
            'item_key' => 'L' . ($idx + 1),
            'item_db_id' => (int)($it['item_db_id'] ?? $it['db_id'] ?? 0),
            'item_id' => (string)($it['item_id'] ?? $it['id'] ?? ''),
            'item_name' => $nm,
            'unit' => (string)($it['unit'] ?? 'قطعة'),
            'qty' => round($qty, 3),
            'ref_cost' => round((float)($it['ref_cost'] ?? $it['cost'] ?? 0), 2)
        ];
    }
    if (empty($cleanItems)) { echo json_encode(['success' => false, 'error' => 'أضف صنفاً واحداً على الأقل لفتح طلب عرض السعر (RFQ)'], JSON_UNESCAPED_UNICODE); exit; }

    $rfqNo = 'RFQ-' . date('ymd-His');
    if ($title === '') $title = ($sourceType === 'auto_shortage') ? ('مناقصة نواقص مخزني التلقائية ' . date('Y-m-d')) : ('طلب عرض سعر موردين ' . $rfqNo);
    $actor = trim((string)($jsonBody['actor'] ?? 'مسؤول المشتريات'));
    $seal = agSealEvent($pdo, $activeTid, 'procurement', 'rfq_created', 'info', $actor, "فتح طلب عرض سعر {$rfqNo} ({$title}) بعدد " . count($cleanItems) . " أصناف", 0);

    $st = $pdo->prepare("INSERT INTO procurement_rfqs (tenant_id, rfq_no, title, source_type, currency, usd_rate, items_json, weights_json, created_by, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $st->execute([$activeTid, $rfqNo, $title, $sourceType, $currency, $usdRate, json_encode($cleanItems, JSON_UNESCAPED_UNICODE), json_encode($weights, JSON_UNESCAPED_UNICODE), $actor, $seal]);
    $rfqId = (int)$pdo->lastInsertId();

    // Build SAP Ariba / Zoho WhatsApp Tender Broadcast message
    $waText = "📋 *طلب عرض سعر رسمي ({$rfqNo})*\n*{$title}*\nالأصناف المطلوبة:\n";
    foreach ($cleanItems as $i => $ci) {
        $waText .= ($i + 1) . ". {$ci['item_name']} — الكمية: {$ci['qty']} {$ci['unit']}\n";
    }
    $waText .= "\nيرجى تزويدنا بأفضل سعر، مدة السداد، ومدة التوريد.";

    $resp = ['success' => true, 'rfq_id' => $rfqId, 'rfq_no' => $rfqNo, 'wa_text' => $waText, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'procurement', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 5. SUBMIT SUPPLIER BID (JAGGAER Weighted + GEP Landed Cost + Coupa Price Spike Guard)
// ============================================================================
if ($action === 'submit_bid') {
    $rfqId = (int)($jsonBody['rfq_id'] ?? 0);
    $stR = $pdo->prepare("SELECT * FROM procurement_rfqs WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stR->execute([$rfqId, $activeTid]);
    $rfq = $stR->fetch(PDO::FETCH_ASSOC);
    if (!$rfq) { echo json_encode(['success' => false, 'error' => 'طلب عرض السعر غير موجود'], JSON_UNESCAPED_UNICODE); exit; }

    $supId = trim((string)($jsonBody['supplier_id'] ?? ''));
    $supName = trim((string)($jsonBody['supplier_name'] ?? ''));
    $supPhone = preg_replace('/[^\d]/', '', (string)($jsonBody['supplier_phone'] ?? ''));
    if ($supName === '') { echo json_encode(['success' => false, 'error' => 'اختر المورد أولاً'], JSON_UNESCAPED_UNICODE); exit; }
    if ($supId === '') $supId = 'SUP-' . substr(md5($supName), 0, 8);

    $usdRate = prLoadUsdRate($pdo, $activeTid);
    $cur = strtoupper(trim((string)($jsonBody['currency'] ?? 'SDG')));
    $fx = ($cur === 'USD') ? max(1.0, (float)($jsonBody['fx_rate'] ?? $usdRate)) : 1.0;
    $freightSdg = max(0.0, (float)($jsonBody['freight_sdg'] ?? 0));
    $customsSdg = max(0.0, (float)($jsonBody['customs_sdg'] ?? 0));
    $creditDays = max(0, (int)($jsonBody['credit_days'] ?? 0));
    $deliveryDays = max(1, (int)($jsonBody['delivery_days'] ?? 2));
    $qualityScore = min(100, max(10, (float)($jsonBody['quality_score'] ?? 90)));
    $notes = trim((string)($jsonBody['notes'] ?? ''));

    $rfqItems = json_decode((string)$rfq['items_json'], true) ?: [];
    $rawPrices = $jsonBody['prices'] ?? []; // map item_key => unit_price
    $totalBaseSdg = 0.0;
    $lines = [];
    foreach ($rfqItems as $idx => $it) {
        $k = (string)($it['item_key'] ?? ('L' . ($idx + 1)));
        $qty = max(0.001, (float)($it['qty'] ?? 1));
        $unitOrig = max(0.0, (float)($rawPrices[$k] ?? 0));
        $unitSdg = round($unitOrig * $fx, 2);
        $lineBase = round($unitSdg * $qty, 2);
        $totalBaseSdg += $lineBase;
        $lines[] = [
            'item_key' => $k,
            'item_db_id' => (int)($it['item_db_id'] ?? 0),
            'item_id' => (string)($it['item_id'] ?? ''),
            'item_name' => (string)$it['item_name'],
            'unit' => (string)($it['unit'] ?? 'قطعة'),
            'qty' => $qty,
            'unit_price_orig' => $unitOrig,
            'unit_price_sdg' => $unitSdg,
            'line_base_sdg' => $lineBase,
            'landed_unit_sdg' => $unitSdg,
            'hist_avg_sdg' => 0.0,
            'spike_pct' => 0.0
        ];
    }
    if ($totalBaseSdg <= 0) { echo json_encode(['success' => false, 'error' => 'أدخل أسعار المورد للأصناف المطلوبة'], JSON_UNESCAPED_UNICODE); exit; }

    // Allocate GEP SMART Landed Cost (Freight + Customs) proportionally by line value + Coupa Spend Guard check
    $extraSdg = $freightSdg + $customsSdg;
    $hist = prMineHistoricalPrices($pdo, $activeTid, $usdRate);
    $spikeAlerts = [];
    foreach ($lines as &$ln) {
        $share = ($totalBaseSdg > 0) ? ($ln['line_base_sdg'] / $totalBaseSdg) : 0;
        $lineLanded = $ln['line_base_sdg'] + ($extraSdg * $share);
        $ln['landed_unit_sdg'] = round($lineLanded / max(0.001, $ln['qty']), 2);
        $hEntries = $hist['items']['id:' . $ln['item_id']] ?? $hist['items'][mb_strtolower($ln['item_name'], 'UTF-8')] ?? [];
        $hSum = prSummarizeHistory($hEntries);
        $refAvg = ($hSum['avg_price'] > 0) ? $hSum['avg_price'] : 0.0;
        $ln['hist_avg_sdg'] = $refAvg;
        if ($refAvg > 0) {
            $pct = round((($ln['landed_unit_sdg'] - $refAvg) / $refAvg) * 100, 1);
            $ln['spike_pct'] = $pct;
            if ($pct > 10.0) $spikeAlerts[] = "{$ln['item_name']} (+{$pct}% فوق المتوسط)";
        }
    }
    unset($ln);
    $totalLandedSdg = round($totalBaseSdg + $extraSdg, 2);

    $pdo->prepare("INSERT INTO procurement_rfq_bids (tenant_id, rfq_id, supplier_id, supplier_name, supplier_phone, currency, fx_rate, freight_sdg, customs_sdg, credit_days, delivery_days, quality_score, lines_json, total_base_sdg, total_landed_sdg, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE supplier_name=VALUES(supplier_name), supplier_phone=VALUES(supplier_phone), currency=VALUES(currency), fx_rate=VALUES(fx_rate), freight_sdg=VALUES(freight_sdg), customs_sdg=VALUES(customs_sdg), credit_days=VALUES(credit_days), delivery_days=VALUES(delivery_days), quality_score=VALUES(quality_score), lines_json=VALUES(lines_json), total_base_sdg=VALUES(total_base_sdg), total_landed_sdg=VALUES(total_landed_sdg), notes=VALUES(notes)")
        ->execute([$activeTid, $rfqId, $supId, $supName, $supPhone, $cur, $fx, $freightSdg, $customsSdg, $creditDays, $deliveryDays, $qualityScore, json_encode($lines, JSON_UNESCAPED_UNICODE), round($totalBaseSdg, 2), $totalLandedSdg, $notes]);

    // Coupa Spend Guard Alert if price spike > 10%
    $seal = '';
    if (!empty($spikeAlerts)) {
        $seal = agSealEvent($pdo, $activeTid, 'procurement', 'coupa_price_spike_alert', 'critical', $supName, "🚨 رادار Coupa: عرض المورد ({$supName}) في {$rfq['rfq_no']} يرتفع فوق 10% عن المتوسط التاريخي: " . implode('، ', $spikeAlerts), $totalLandedSdg);
    }

    // Re-score full matrix
    $stB = $pdo->prepare("SELECT * FROM procurement_rfq_bids WHERE tenant_id = ? AND rfq_id = ? ORDER BY total_landed_sdg ASC");
    $stB->execute([$activeTid, $rfqId]);
    $matrix = prEvaluateRfqMatrix($pdo, $activeTid, $rfq, $stB->fetchAll(PDO::FETCH_ASSOC));

    $resp = ['success' => true, 'matrix' => $matrix, 'spike_alerts' => $spikeAlerts, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'procurement', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 6. AWARD RFQ -> SPLIT PO OR SINGLE WINNER (Odoo + JAGGAER + Zip + Coupa Split-PO Guard)
// ============================================================================
if ($action === 'award_po') {
    $rfqId = (int)($jsonBody['rfq_id'] ?? 0);
    $mode = (string)($jsonBody['mode'] ?? 'auto_cheapest_split'); // auto_cheapest_split | best_weighted | single_bid
    $selectedBidId = (int)($jsonBody['bid_id'] ?? 0);
    $actor = trim((string)($jsonBody['actor'] ?? 'مسؤول المشتريات'));

    $stR = $pdo->prepare("SELECT * FROM procurement_rfqs WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stR->execute([$rfqId, $activeTid]);
    $rfq = $stR->fetch(PDO::FETCH_ASSOC);
    if (!$rfq) { echo json_encode(['success' => false, 'error' => 'طلب عرض السعر غير موجود'], JSON_UNESCAPED_UNICODE); exit; }

    $stB = $pdo->prepare("SELECT * FROM procurement_rfq_bids WHERE tenant_id = ? AND rfq_id = ?");
    $stB->execute([$activeTid, $rfqId]);
    $bids = $stB->fetchAll(PDO::FETCH_ASSOC);
    if (empty($bids)) { echo json_encode(['success' => false, 'error' => 'لا توجد عروض موردين مسجلة للترسية بعد'], JSON_UNESCAPED_UNICODE); exit; }

    $matrix = prEvaluateRfqMatrix($pdo, $activeTid, $rfq, $bids);
    $bidsById = [];
    foreach ($matrix['bids'] as $mb) $bidsById[(int)$mb['id']] = $mb;

    // Group awarded lines by winning supplier
    $poBuckets = []; // supplier_id => ['bid' => bid, 'lines' => []]
    if ($mode === 'auto_cheapest_split') {
        foreach ($matrix['rfq']['items'] as $idx => $it) {
            $k = (string)($it['item_key'] ?? ('L' . ($idx + 1)));
            $win = $matrix['cheapest_per_item'][$k] ?? null;
            if (!$win || !isset($bidsById[$win['bid_id']])) continue;
            $wb = $bidsById[$win['bid_id']];
            $matchedLine = null;
            foreach ($wb['lines'] as $bl) { if (($bl['item_key'] ?? '') === $k) { $matchedLine = $bl; break; } }
            if (!$matchedLine) continue;
            $sid = $wb['supplier_id'];
            if (!isset($poBuckets[$sid])) $poBuckets[$sid] = ['bid' => $wb, 'lines' => []];
            $poBuckets[$sid]['lines'][] = $matchedLine;
        }
    } else {
        $winBidId = ($mode === 'single_bid' && isset($bidsById[$selectedBidId])) ? $selectedBidId : (int)$matrix['recommended_bid_id'];
        $wb = $bidsById[$winBidId] ?? reset($bidsById);
        $poBuckets[$wb['supplier_id']] = ['bid' => $wb, 'lines' => $wb['lines']];
    }
    if (empty($poBuckets)) { echo json_encode(['success' => false, 'error' => 'تعذر تحديد الفائزين بالترسية'], JSON_UNESCAPED_UNICODE); exit; }

    $poLimit = prLoadPoLimit($pdo, $activeTid);
    $createdPos = [];
    $splitWarnings = [];
    $seq = 1;
    foreach ($poBuckets as $sid => $bk) {
        $wb = $bk['bid'];
        $lines = $bk['lines'];
        $sub = 0.0; $landed = 0.0;
        foreach ($lines as $ln) {
            $sub += (float)$ln['line_base_sdg'];
            $landed += ((float)$ln['landed_unit_sdg'] * (float)$ln['qty']);
        }
        $sub = round($sub, 2);
        $landed = round($landed, 2);
        $extraAlloc = max(0.0, round($landed - $sub, 2));

        // Coupa Split-PO Fraud Guard: Same supplier receiving multiple POs within 24 hours!
        $stCnt = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(total_landed_sdg),0) FROM procurement_pos WHERE tenant_id = ? AND supplier_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        $stCnt->execute([$activeTid, $sid]);
        [$todayCnt, $todaySum] = $stCnt->fetch(PDO::FETCH_NUM);
        $splitFlag = 0;
        if ((int)$todayCnt >= 1 && ($poLimit > 0 ? (($todaySum + $landed) > $poLimit) : ((int)$todayCnt >= 2))) {
            $splitFlag = 1;
            $splitWarnings[] = "⚠️ حارس Coupa: تكرار أوامر شراء للمورد ({$wb['supplier_name']}) خلال 24 ساعة (" . ((int)$todayCnt + 1) . " أوامر بإجمالي " . number_format($todaySum + $landed, 2) . " ج.س)";
        }

        $needsApproval = ($poLimit > 0 && $landed > $poLimit) || ($splitFlag === 1);
        $status = $needsApproval ? 'pending_approval' : 'approved_open';
        $poNo = 'PO-' . date('ymd-His') . '-' . $seq++;

        $sev = $splitFlag ? 'critical' : ($needsApproval ? 'warn' : 'info');
        $evDetails = $splitFlag
            ? ("🚨 كشف تقسيم أوامر شراء (Coupa Split-PO): أمر {$poNo} للمورد {$wb['supplier_name']} بقيمة " . number_format($landed, 2) . " ج.س — معلّق لاعتماد المدير")
            : ("إصدار أمر شراء {$poNo} للمورد {$wb['supplier_name']} من {$rfq['rfq_no']} (" . count($lines) . " أصناف) — الحالة: {$status}");
        $seal = agSealEvent($pdo, $activeTid, 'procurement', $splitFlag ? 'coupa_split_po_fraud' : 'po_awarded', $sev, $actor, $evDetails, $landed);

        $pdo->prepare("INSERT INTO procurement_pos (tenant_id, po_no, rfq_id, supplier_id, supplier_name, supplier_phone, currency, fx_rate, lines_json, subtotal_sdg, freight_sdg, customs_sdg, total_landed_sdg, credit_days, expected_days, status, split_guard_flagged, seal_hash)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $poNo, $rfqId, $sid, $wb['supplier_name'], $wb['supplier_phone'], $wb['currency'], $wb['fx_rate'], json_encode($lines, JSON_UNESCAPED_UNICODE), $sub, $extraAlloc, 0, $landed, (int)$wb['credit_days'], (int)$wb['delivery_days'], $status, $splitFlag, $seal]);
        $poId = (int)$pdo->lastInsertId();
        $pdo->prepare("UPDATE procurement_rfq_bids SET is_winner = 1 WHERE id = ? AND tenant_id = ?")->execute([$wb['id'], $activeTid]);

        $waPo = "✅ *أمر شراء معتمد ({$poNo})*\nالمورد: {$wb['supplier_name']}\n";
        foreach ($lines as $i => $ln) $waPo .= ($i + 1) . ". {$ln['item_name']} × {$ln['qty']} بسعر واصل " . number_format($ln['landed_unit_sdg'], 2) . " ج.س\n";
        $waPo .= "الإجمالي الواصل: *" . number_format($landed, 2) . " ج.س*\nمدة السداد: {$wb['credit_days']} يوم | التوريد: {$wb['delivery_days']} يوم";
        $createdPos[] = [
            'po_id' => $poId, 'po_no' => $poNo, 'supplier_name' => $wb['supplier_name'],
            'total_landed_sdg' => $landed, 'status' => $status, 'split_guard_flagged' => $splitFlag,
            'wa_link' => ($wb['supplier_phone'] ? ('https://wa.me/' . $wb['supplier_phone'] . '?text=' . rawurlencode($waPo)) : ('https://wa.me/?text=' . rawurlencode($waPo))),
            'seal' => $seal
        ];
    }

    $pdo->prepare("UPDATE procurement_rfqs SET status = 'awarded' WHERE id = ? AND tenant_id = ?")->execute([$rfqId, $activeTid]);
    $resp = ['success' => true, 'created_pos' => $createdPos, 'split_warnings' => $splitWarnings];
    agSaveIdempotency($pdo, $activeTid, 'procurement', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 7. APPROVE PENDING PO (Zip Parallel + Procurify 1-Thumb Mobile Approval)
// ============================================================================
if ($action === 'approve_po') {
    $poId = (int)($jsonBody['po_id'] ?? 0);
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    $actor = trim((string)($jsonBody['actor'] ?? 'المدير التنفيذي'));
    $stP = $pdo->prepare("SELECT * FROM procurement_pos WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stP->execute([$poId, $activeTid]);
    $po = $stP->fetch(PDO::FETCH_ASSOC);
    if (!$po) { echo json_encode(['success' => false, 'error' => 'أمر الشراء غير موجود'], JSON_UNESCAPED_UNICODE); exit; }

    $check = agVerifyManagerPin($pdo, $activeTid, $pin);
    if (empty($check['valid'])) { echo json_encode(['success' => false, 'error' => '🔐 رمز المدير السري (Manager PIN) غير صحيح — يلزم الرمز المعتمد لإتمام العملية', 'need_pin' => true], JSON_UNESCAPED_UNICODE); exit; }

    $seal = agSealEvent($pdo, $activeTid, 'procurement', 'po_approved', 'info', $actor, "اعتماد أمر الشراء {$po['po_no']} للمورد {$po['supplier_name']} بقيمة " . number_format((float)$po['total_landed_sdg'], 2) . " ج.س", (float)$po['total_landed_sdg']);
    $pdo->prepare("UPDATE procurement_pos SET status = 'approved_open', approval_by = ?, approved_at = NOW(), seal_hash = ? WHERE id = ? AND tenant_id = ?")
        ->execute([$actor, $seal, $poId, $activeTid]);
    $resp = ['success' => true, 'po_no' => $po['po_no'], 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'procurement', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 8. ATOMIC 3-WAY MATCH: PO == GRN (Makhzani) == SUPPLIER INVOICE (Precoro + SAP Ariba)
// ============================================================================
if ($action === 'verify_3way_match') {
    $poId = (int)($jsonBody['po_id'] ?? 0);
    $invNo = trim((string)($jsonBody['invoice_no'] ?? ''));
    $invAmount = (float)($jsonBody['invoice_amount_sdg'] ?? 0);
    $receivedQty = (float)($jsonBody['grn_received_qty'] ?? 0);
    $damagedQty = max(0.0, (float)($jsonBody['damaged_qty'] ?? 0));
    $onTime = isset($jsonBody['on_time']) ? (bool)$jsonBody['on_time'] : true;
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    $actor = trim((string)($jsonBody['actor'] ?? 'مراجع المشتريات'));
    $postToStock = !empty($jsonBody['post_to_makhzani']);

    $stP = $pdo->prepare("SELECT * FROM procurement_pos WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stP->execute([$poId, $activeTid]);
    $po = $stP->fetch(PDO::FETCH_ASSOC);
    if (!$po) { echo json_encode(['success' => false, 'error' => 'أمر الشراء غير موجود'], JSON_UNESCAPED_UNICODE); exit; }
    if ($po['status'] === 'pending_approval') { echo json_encode(['success' => false, 'error' => 'يلزم اعتماد أمر الشراء أولاً قبل المطابقة الثلاثية'], JSON_UNESCAPED_UNICODE); exit; }
    if ($invNo === '' || $invAmount <= 0) { echo json_encode(['success' => false, 'error' => 'أدخل رقم فاتورة المورد وقيمتها الفعلية'], JSON_UNESCAPED_UNICODE); exit; }

    $lines = json_decode((string)$po['lines_json'], true) ?: [];
    $poQtyTotal = 0.0;
    foreach ($lines as $ln) $poQtyTotal += (float)($ln['qty'] ?? 0);
    if ($receivedQty <= 0) $receivedQty = $poQtyTotal;

    $poTotal = max(1.0, (float)$po['total_landed_sdg']);
    $priceVarPct = round((($invAmount - $poTotal) / $poTotal) * 100, 2);
    $qtyDiff = round($receivedQty - $poQtyTotal, 3);
    $hasPriceBreach = ($priceVarPct > 1.0); // Precoro strict 1% upper tolerance
    $hasQtyBreach = ($receivedQty < $poQtyTotal && ($invAmount > ($poTotal * ($receivedQty / max(0.001, $poQtyTotal)) * 1.01)));
    $isBreach = $hasPriceBreach || $hasQtyBreach;

    $matchStatus = 'matched_ok';
    $matchNotes = "مطابقة ثلاثية سليمة 100%: أمر {$po['po_no']} = استلام {$receivedQty}/{$poQtyTotal} = فاتورة {$invNo} (" . number_format($invAmount, 2) . " ج.س)";

    if ($isBreach) {
        $reasonParts = [];
        if ($hasPriceBreach) $reasonParts[] = "زيادة سعر الفاتورة +{$priceVarPct}% عن أمر الشراء";
        if ($hasQtyBreach) $reasonParts[] = "الفاتورة تحاسب على كمية أكبر من المستلم فعلياً ({$receivedQty} من {$poQtyTotal})";
        $breachText = implode(' + ', $reasonParts);
        if ($pin === '') {
            $seal = agSealEvent($pdo, $activeTid, 'procurement', '3way_match_blocked', 'critical', $actor, "🛑 حظر مطابقة ثلاثية (Precoro): {$po['po_no']} / فاتورة {$invNo} ({$po['supplier_name']}) — {$breachText}", $invAmount);
            $pdo->prepare("UPDATE procurement_pos SET status = 'blocked_variance', grn_qty_total = ?, invoice_no = ?, invoice_amount_sdg = ?, match_status = 'blocked_variance', match_variance_pct = ?, match_notes = ?, seal_hash = ? WHERE id = ? AND tenant_id = ?")
                ->execute([$receivedQty, $invNo, $invAmount, $priceVarPct, $breachText, $seal, $poId, $activeTid]);
            echo json_encode(['success' => false, 'blocked' => true, 'need_pin' => true, 'variance_pct' => $priceVarPct, 'error' => "🛑 توقّف القيد بالمطابقة الثلاثية: {$breachText}. يلزم رمز المدير السري (Manager PIN) للتجاوز!", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $check = agVerifyManagerPin($pdo, $activeTid, $pin);
        if (empty($check['valid'])) { echo json_encode(['success' => false, 'blocked' => true, 'need_pin' => true, 'error' => '🔐 رمز المدير السري (Manager PIN) غير صحيح — يظل القيد محظوراً بالمطابقة الثلاثية!'], JSON_UNESCAPED_UNICODE); exit; }
        $matchStatus = 'pin_overridden';
        $matchNotes = "تجاوز معتمد برمز المدير السري (PIN): {$breachText}";
    }

    // Atomic ACID Transaction: PO 3-Way Close + Makhzani Stock/AvgCost + Kissflow Scorecard (Zero Partial State!)
    $stockedCount = 0; $scoreRes = []; $seal = '';
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $po, $poId, $receivedQty, $damagedQty, $invNo, $invAmount, $matchStatus, $priceVarPct, $matchNotes, $actor, $postToStock, $poQtyTotal, $lines, $onTime, &$stockedCount, &$scoreRes, &$seal) {
        $seal = agSealEvent($pdo, $activeTid, 'procurement', $matchStatus === 'pin_overridden' ? '3way_match_pin_override' : '3way_match_passed', $matchStatus === 'pin_overridden' ? 'warn' : 'info', $actor, $matchNotes, $invAmount);
        $pdo->prepare("UPDATE procurement_pos SET status = 'matched_closed', grn_qty_total = ?, invoice_no = ?, invoice_amount_sdg = ?, match_status = ?, match_variance_pct = ?, match_notes = ?, seal_hash = ?, matched_at = NOW() WHERE id = ? AND tenant_id = ?")
            ->execute([$receivedQty, $invNo, $invAmount, $matchStatus, $priceVarPct, $matchNotes, $seal, $poId, $activeTid]);

        if ($postToStock && $po['match_status'] !== 'matched_ok' && $po['match_status'] !== 'pin_overridden') {
            $ratio = ($poQtyTotal > 0) ? min(1.0, max(0.0, ($receivedQty - $damagedQty) / $poQtyTotal)) : 1.0;
            foreach ($lines as $ln) {
                $dbId = (int)($ln['item_db_id'] ?? 0);
                if ($dbId <= 0) continue;
                $addQty = round((float)$ln['qty'] * $ratio, 3);
                if ($addQty <= 0) continue;
                $stI = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
                $stI->execute([$dbId, $activeTid]);
                $raw = $stI->fetchColumn();
                if (!$raw) continue;
                $d = json_decode((string)$raw, true) ?: [];
                $oldQ = isset($d['quantity']) && is_numeric($d['quantity']) ? (float)$d['quantity'] : (float)($d['stock'][0]['qty'] ?? $d['stock'][0]['quantity'] ?? 0);
                $oldCost = (float)($d['avgCost'] ?? $d['costPrice'] ?? 0);
                $newQ = round($oldQ + $addQty, 3);
                $unitLanded = (float)($ln['landed_unit_sdg'] ?? $oldCost);
                $newAvg = ($newQ > 0) ? round((($oldQ * $oldCost) + ($addQty * $unitLanded)) / $newQ, 2) : $unitLanded;
                $d['quantity'] = $newQ;
                if (!empty($d['stock']) && is_array($d['stock']) && isset($d['stock'][0])) {
                    $k = isset($d['stock'][0]['qty']) ? 'qty' : 'quantity';
                    $d['stock'][0][$k] = $newQ;
                }
                $d['avgCost'] = $newAvg;
                $d['costPrice'] = $newAvg;
                $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $dbId, $activeTid]);
                $stockedCount++;
            }
        }
        $scoreRes = prUpdateSupplierMetric($pdo, $activeTid, $po['supplier_id'], $po['supplier_name'], $onTime, $poQtyTotal, $damagedQty, max(0, $priceVarPct), $invAmount);
    });
    $resp = ['success' => true, 'match_status' => $matchStatus, 'variance_pct' => $priceVarPct, 'stocked_items' => $stockedCount, 'supplier_score' => $scoreRes, 'notes' => $matchNotes, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'procurement', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 9. ATOMIC LANDED COST ENGINE (Customs + Freight + Clearance + Insurance -> WAC + Balanced JV!)
// ============================================================================
require_once __DIR__ . '/atomic_worldclass_lib.php';

if ($action === 'allocate_landed_cost') {
    $poId = (int)($jsonBody['po_id'] ?? 0);
    $method = in_array($jsonBody['allocation_method'] ?? '', ['value', 'weight', 'volume'], true) ? (string)$jsonBody['allocation_method'] : 'value';
    $customs = max(0.0, round((float)($jsonBody['customs_sdg'] ?? 0), 2));
    $freight = max(0.0, round((float)($jsonBody['freight_sdg'] ?? 0), 2));
    $clearance = max(0.0, round((float)($jsonBody['clearance_sdg'] ?? 0), 2));
    $insurance = max(0.0, round((float)($jsonBody['insurance_sdg'] ?? 0), 2));
    $totalExtra = round($customs + $freight + $clearance + $insurance, 2);
    $items = is_array($jsonBody['items'] ?? null) ? $jsonBody['items'] : [];
    if ($totalExtra <= 0 || empty($items)) {
        echo json_encode(['success' => false, 'error' => 'أدخل مصاريف الوصول (جمارك/شحن/تخليص/تأمين) والأصناف المستوردة'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS procurement_landed_allocations (
        id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, alloc_no VARCHAR(60) NOT NULL,
        po_id INT NOT NULL DEFAULT 0, allocation_method VARCHAR(20) NOT NULL,
        customs_sdg DECIMAL(15,2) DEFAULT 0, freight_sdg DECIMAL(15,2) DEFAULT 0,
        clearance_sdg DECIMAL(15,2) DEFAULT 0, insurance_sdg DECIMAL(15,2) DEFAULT 0,
        total_extra_sdg DECIMAL(15,2) DEFAULT 0, breakdown_json LONGTEXT NOT NULL,
        jv_no VARCHAR(80) NULL, seal_hash VARCHAR(32) NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_pla_t (tenant_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $baseSum = 0.0;
    foreach ($items as &$it) {
        $q = max(0.001, (float)($it['qty'] ?? 1));
        $uCost = max(0.0, (float)($it['base_unit_cost'] ?? $it['unit_cost'] ?? 0));
        $w = ($method === 'weight') ? max(0.001, (float)($it['weight_kg'] ?? 1) * $q)
            : (($method === 'volume') ? max(0.001, (float)($it['volume_cbm'] ?? 1) * $q) : max(0.01, $uCost * $q));
        $it['_basis'] = $w;
        $baseSum += $w;
    }
    unset($it);

    $allocNo = 'LC-' . date('ymd-His');
    $jvNo = 'JV-' . $allocNo;
    $breakdown = []; $allocRunning = 0.0;

    agRunAtomic($pdo, function() use ($pdo, $activeTid, $poId, $method, $customs, $freight, $clearance, $insurance, $totalExtra, $items, $baseSum, $allocNo, $jvNo, &$breakdown, &$allocRunning) {
        $n = count($items);
        foreach ($items as $idx => $it) {
            $share = ($idx === $n - 1) ? round($totalExtra - $allocRunning, 2) : round($totalExtra * ($it['_basis'] / max(0.0001, $baseSum)), 2);
            $allocRunning = round($allocRunning + $share, 2);
            $q = max(0.001, (float)($it['qty'] ?? 1));
            $baseU = round((float)($it['base_unit_cost'] ?? $it['unit_cost'] ?? 0), 2);
            $extraPerUnit = round($share / $q, 2);
            $landedUnit = round($baseU + $extraPerUnit, 2);
            $dbId = (int)($it['item_db_id'] ?? $it['db_id'] ?? 0);
            if ($dbId > 0) {
                $stI = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
                $stI->execute([$dbId, $activeTid]);
                if ($raw = $stI->fetchColumn()) {
                    $d = json_decode((string)$raw, true) ?: [];
                    $d['avgCost'] = $landedUnit;
                    $d['costPrice'] = $landedUnit;
                    $d['lastLandedCost'] = $landedUnit;
                    $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $dbId, $activeTid]);
                }
            }
            $breakdown[] = ['item_db_id' => $dbId, 'item_name' => (string)($it['item_name'] ?? 'صنف'), 'qty' => $q, 'base_unit_cost' => $baseU, 'allocated_extra_sdg' => $share, 'extra_per_unit' => $extraPerUnit, 'new_wac_landed_cost' => $landedUnit];
        }
        // Strict Balanced Double-Entry Landed Cost Capitalization JV (Debit == Credit, 0.00 diff!)
        $jvEntries = [
            ['accountId' => 'asset-inventory', 'accountName' => 'رسملة تكلفة الوصول بالمخزون', 'debit' => $totalExtra, 'credit' => 0, 'description' => "توزيع تكاليف وصول {$allocNo} ({$method})"]
        ];
        if ($customs > 0) $jvEntries[] = ['accountId' => 'exp-customs-clearing', 'accountName' => 'ذمة الجمارك والرسوم', 'debit' => 0, 'credit' => $customs];
        if ($freight > 0) $jvEntries[] = ['accountId' => 'exp-freight-clearing', 'accountName' => 'ذمة الشحن والنولون', 'debit' => 0, 'credit' => $freight];
        if ($clearance > 0) $jvEntries[] = ['accountId' => 'exp-clearance-clearing', 'accountName' => 'ذمة التخليص الجمركي', 'debit' => 0, 'credit' => $clearance];
        if ($insurance > 0) $jvEntries[] = ['accountId' => 'exp-insurance-clearing', 'accountName' => 'ذمة التأمين البحري/البري', 'debit' => 0, 'credit' => $insurance];
        awPostBalancedJv($pdo, $activeTid, $jvNo, 'atomic_landed_cost_2027', $jvEntries, "قيد رسملة تكاليف الوصول الذري {$allocNo}");

        $seal = agSealEvent($pdo, $activeTid, 'procurement', 'landed_cost_capitalized', 'info', 'إدارة الاستيراد', "توزيع تكلفة وصول {$allocNo} بطريقة ({$method}) بإجمالي " . number_format($totalExtra, 2) . " ج.س وتحديث متوسط التكلفة WAC", $totalExtra);
        $pdo->prepare("INSERT INTO procurement_landed_allocations (tenant_id, alloc_no, po_id, allocation_method, customs_sdg, freight_sdg, clearance_sdg, insurance_sdg, total_extra_sdg, breakdown_json, jv_no, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $allocNo, $poId, $method, $customs, $freight, $clearance, $insurance, $totalExtra, json_encode($breakdown, JSON_UNESCAPED_UNICODE), $jvNo, $seal]);
    });

    echo json_encode(['success' => true, 'alloc_no' => $allocNo, 'jv_no' => $jvNo, 'allocation_method' => $method, 'total_extra_sdg' => $totalExtra, 'breakdown' => $breakdown], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'get_rfq_portal_link') {
    $rfqId = (int)($_GET['rfq_id'] ?? $jsonBody['rfq_id'] ?? 0);
    $st = $pdo->prepare("SELECT id, rfq_no, title FROM procurement_rfqs WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$rfqId, $activeTid]);
    $rfq = $st->fetch(PDO::FETCH_ASSOC);
    if (!$rfq) { echo json_encode(['success' => false, 'error' => 'طلب التسعير RFQ غير موجود'], JSON_UNESCAPED_UNICODE); exit; }
    $secret = (defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'MAGAIEES_RFQ_2027')) . '_RFQ';
    $sig = substr(hash_hmac('sha256', "RFQ|{$activeTid}|{$rfqId}", $secret), 0, 22);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    $baseDir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/api/procurement_engine.php'))), '/');
    if ($baseDir === '.' || $baseDir === '/') $baseDir = '';
    $url = "{$scheme}://{$host}{$baseDir}/rfq-portal.php?t={$activeTid}&rfq={$rfqId}&sig={$sig}";
    echo json_encode(['success' => true, 'rfq_id' => $rfqId, 'rfq_no' => $rfq['rfq_no'], 'sig' => $sig, 'portal_url' => $url], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف في محرك المشتريات الذكية'], JSON_UNESCAPED_UNICODE);
