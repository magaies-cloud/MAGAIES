<?php
/**
 * Magaies ERP 2027 — Global Supply Chain & Warehouse Engine (#7–#13):
 * #7  FEFO Batches & Expiry Alerts (30/60/90 days)
 * #8  Dual Valuation (FIFO vs Moving Weighted Average + Landed Cost)
 * #9  Frozen Snapshot Stocktake with auto Shortage (5207) / Surplus (4202) COA Journal
 * #10 2-Stage Stock Transfers (in_transit -> confirmed)
 * #11 PO -> LC -> Landed Cost -> GRN Vendor Lead-Time Reliability
 * #12 Barcode & Bin Location Registry
 * #13 Unified Inventory & Current Assets Zakat (2.5%) Calculator
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if (session_status() === PHP_SESSION_NONE) @session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/erp_governance_lib.php';

$pdo = getDBConnection();
$tenantId = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : (int)$GLOBAL_TENANT_ID;
if ($tenantId <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized: tenant required'], JSON_UNESCAPED_UNICODE); exit; }
$auth = resolveAuthenticatedErpActor($pdo, $tenantId);
if (empty($auth['authenticated'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}
$actor = (string)$auth['actor'];

// Auto-create supply chain tables safely
foreach ([
    "CREATE TABLE IF NOT EXISTS item_batches_fefo (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL,
        item_id VARCHAR(64) NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        warehouse_id VARCHAR(64) DEFAULT '',
        batch_no VARCHAR(64) NOT NULL,
        bin_location VARCHAR(64) DEFAULT '',
        qty DECIMAL(18,3) NOT NULL DEFAULT 0,
        unit_cost DECIMAL(18,2) NOT NULL DEFAULT 0,
        expiry_date DATE NOT NULL,
        status ENUM('active','depleted','expired') NOT NULL DEFAULT 'active',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_fefo_exp (tenant_id, status, expiry_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS stock_transfers_v2 (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL,
        transfer_no VARCHAR(32) NOT NULL,
        from_wh VARCHAR(120) NOT NULL,
        to_wh VARCHAR(120) NOT NULL,
        item_id VARCHAR(64) NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        qty DECIMAL(18,3) NOT NULL,
        status ENUM('in_transit','confirmed','cancelled') NOT NULL DEFAULT 'in_transit',
        dispatched_by VARCHAR(120) DEFAULT '',
        dispatched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        received_by VARCHAR(120) DEFAULT NULL,
        received_at DATETIME DEFAULT NULL,
        notes VARCHAR(255) DEFAULT '',
        UNIQUE KEY uq_trf_no (tenant_id, transfer_no),
        KEY idx_trf_st (tenant_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS frozen_stocktakes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL,
        stocktake_no VARCHAR(32) NOT NULL,
        warehouse_name VARCHAR(120) DEFAULT 'الكل',
        snapshot_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        status ENUM('open','posted') NOT NULL DEFAULT 'open',
        lines_json LONGTEXT NOT NULL,
        shortage_value DECIMAL(18,2) DEFAULT 0,
        surplus_value DECIMAL(18,2) DEFAULT 0,
        posted_by VARCHAR(120) DEFAULT NULL,
        posted_at DATETIME DEFAULT NULL,
        UNIQUE KEY uq_stk_no (tenant_id, stocktake_no)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
] as $ddl) { try { $pdo->exec($ddl); } catch (Throwable $e) {} }

$raw = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') ? file_get_contents('php://input') : '';
$body = $raw ? (json_decode($raw, true) ?: $_POST) : $_POST;
$action = $_GET['action'] ?? ($body['action'] ?? 'dashboard');

function loadTenantRows(PDO $pdo, int $tid, string $tbl): array {
    try {
        $st = $pdo->prepare("SELECT id, data FROM `$tbl` WHERE tenant_id = ?");
        $st->execute([$tid]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $d = json_decode((string)$r['data'], true);
            if (!is_array($d) || !empty($d['deleted'])) continue;
            $d['_rowId'] = $r['id'];
            $out[] = $d;
        }
        return $out;
    } catch (Throwable $e) { return []; }
}

try {
    switch ($action) {
        case 'dashboard':
            $items = loadTenantRows($pdo, $tenantId, 'items');
            $purchases = loadTenantRows($pdo, $tenantId, 'purchases');
            $safes = loadTenantRows($pdo, $tenantId, 'safes');
            $banks = loadTenantRows($pdo, $tenantId, 'banks');
            $custs = loadTenantRows($pdo, $tenantId, 'customers');
            $supps = loadTenantRows($pdo, $tenantId, 'suppliers');

            // #7 FEFO batches sorted by earliest expiry
            $bf = $pdo->prepare("SELECT * FROM item_batches_fefo WHERE tenant_id = ? AND status = 'active' ORDER BY expiry_date ASC LIMIT 200");
            $bf->execute([$tenantId]);
            $batches = $bf->fetchAll(PDO::FETCH_ASSOC);
            $today = date('Y-m-d'); $d30 = date('Y-m-d', strtotime('+30 days')); $d60 = date('Y-m-d', strtotime('+60 days')); $d90 = date('Y-m-d', strtotime('+90 days'));
            foreach ($batches as &$b) {
                $exp = $b['expiry_date'];
                $b['bucket'] = ($exp < $today) ? 'expired' : (($exp <= $d30) ? '30d' : (($exp <= $d60) ? '60d' : (($exp <= $d90) ? '90d' : 'safe')));
            }
            unset($b);

            // #8 Dual Valuation: Moving Weighted Avg vs FIFO (latest purchase layers) + Landed Cost
            $purLayers = [];
            foreach ($purchases as $p) {
                $pDate = substr((string)($p['date'] ?? '2026-01-01'), 0, 10);
                $extraCost = (float)($p['transportCost'] ?? 0) + (float)($p['laborCost'] ?? 0) + (float)($p['customsCost'] ?? 0) + (float)($p['otherExpenses'] ?? 0);
                $lines = is_array($p['items'] ?? null) ? $p['items'] : [];
                $totQty = 0.0; foreach ($lines as $l) $totQty += max(0, (float)($l['qty'] ?? $l['quantity'] ?? 0));
                $landedPerUnit = $totQty > 0 ? ($extraCost / $totQty) : 0.0;
                foreach ($lines as $l) {
                    $iid = (string)($l['itemId'] ?? $l['id'] ?? $l['name'] ?? '');
                    $q = max(0, (float)($l['qty'] ?? $l['quantity'] ?? 0));
                    $uCost = (float)($l['price'] ?? $l['unitPrice'] ?? $l['cost'] ?? 0) + $landedPerUnit;
                    if ($iid !== '' && $q > 0) $purLayers[$iid][] = ['date' => $pDate, 'qty' => $q, 'cost' => $uCost];
                }
            }
            $valuation = []; $totWac = 0.0; $totFifo = 0.0; $totMarket = 0.0;
            foreach ($items as $it) {
                $id = (string)($it['id'] ?? $it['_rowId']);
                $nm = (string)($it['name'] ?? 'صنف');
                $stk = max(0, (float)($it['stock'] ?? $it['quantity'] ?? 0));
                $wac = max(0, (float)($it['costPrice'] ?? $it['purchasePrice'] ?? 0));
                $sell = max(0, (float)($it['sellPrice'] ?? $it['price'] ?? $wac));
                $wacVal = $stk * $wac;
                // FIFO remaining inventory = most recent purchase layers covering $stk
                $fifoVal = 0.0; $rem = $stk;
                $layers = $purLayers[$id] ?? ($purLayers[$nm] ?? []);
                usort($layers, fn($a, $b) => strcmp($b['date'], $a['date']));
                foreach ($layers as $ly) {
                    if ($rem <= 0) break;
                    $take = min($rem, $ly['qty']);
                    $fifoVal += $take * $ly['cost'];
                    $rem -= $take;
                }
                if ($rem > 0) $fifoVal += $rem * $wac;
                $mktVal = $stk * $sell;
                $totWac += $wacVal; $totFifo += $fifoVal; $totMarket += $mktVal;
                $valuation[] = [
                    'id' => $id, 'name' => $nm, 'sku' => (string)($it['barcode'] ?? $it['code'] ?? ('MG-' . $id)),
                    'bin' => (string)($it['binLocation'] ?? $it['shelf'] ?? 'A-01'),
                    'stock' => round($stk, 3), 'wac_unit' => round($wac, 2), 'wac_total' => round($wacVal, 2),
                    'fifo_total' => round($fifoVal, 2), 'diff' => round($fifoVal - $wacVal, 2), 'market_total' => round($mktVal, 2)
                ];
            }

            // #10 2-Stage Transfers
            $tr = $pdo->prepare("SELECT * FROM stock_transfers_v2 WHERE tenant_id = ? ORDER BY id DESC LIMIT 60");
            $tr->execute([$tenantId]);
            $transfers = $tr->fetchAll(PDO::FETCH_ASSOC);

            // #9 Frozen Stocktakes
            $stks = $pdo->prepare("SELECT id, stocktake_no, warehouse_name, snapshot_at, status, shortage_value, surplus_value, posted_by, posted_at FROM frozen_stocktakes WHERE tenant_id = ? ORDER BY id DESC LIMIT 20");
            $stks->execute([$tenantId]);
            $stocktakes = $stks->fetchAll(PDO::FETCH_ASSOC);

            // #11 Vendor Lead Time & Reliability (PO -> LC -> GRN)
            $vendorStats = [];
            foreach ($purchases as $p) {
                $vn = trim((string)($p['supplierName'] ?? $p['supplier'] ?? 'مورد عام'));
                if (!isset($vendorStats[$vn])) $vendorStats[$vn] = ['vendor' => $vn, 'orders' => 0, 'completed' => 0, 'total_value' => 0.0, 'landed_costs' => 0.0, 'lead_days_sum' => 0];
                $vendorStats[$vn]['orders']++;
                $vendorStats[$vn]['total_value'] += (float)($p['totalLocal'] ?? $p['total'] ?? 0);
                $vendorStats[$vn]['landed_costs'] += (float)($p['transportCost'] ?? 0) + (float)($p['laborCost'] ?? 0) + (float)($p['customsCost'] ?? 0);
                $stStr = strtolower((string)($p['status'] ?? ''));
                if (in_array($stStr, ['completed', 'received', 'مكتمل', 'مستلم'], true)) $vendorStats[$vn]['completed']++;
                $d1 = strtotime((string)($p['date'] ?? '')); $d2 = strtotime((string)($p['receivedDate'] ?? $p['updatedAt'] ?? $p['date'] ?? ''));
                if ($d1 && $d2 && $d2 >= $d1) $vendorStats[$vn]['lead_days_sum'] += min(90, (int)(($d2 - $d1) / 86400));
            }
            $vendors = [];
            foreach ($vendorStats as $v) {
                $v['on_time_pct'] = $v['orders'] > 0 ? round(($v['completed'] / $v['orders']) * 100, 1) : 100;
                $v['avg_lead_days'] = $v['orders'] > 0 ? round($v['lead_days_sum'] / $v['orders'], 1) : 0;
                $vendors[] = $v;
            }

            // #13 Unified Inventory & Current Assets Zakat (2.5%)
            $cash = 0.0; foreach ($safes as $s) $cash += max(0, (float)($s['currentBalance'] ?? $s['balance'] ?? 0));
            $bank = 0.0; foreach ($banks as $b) $bank += max(0, (float)($b['currentBalance'] ?? $b['balance'] ?? 0));
            $ar = 0.0; foreach ($custs as $c) { $bal = (float)($c['currentBalance'] ?? $c['balance'] ?? 0); if ($bal > 0) $ar += $bal; }
            $ap = 0.0; foreach ($supps as $s) { $bal = (float)($s['currentBalance'] ?? $s['balance'] ?? 0); if ($bal > 0) $ap += $bal; }
            $zakatPoolCost = max(0, $cash + $bank + $totWac + $ar - $ap);
            $zakatPoolMarket = max(0, $cash + $bank + $totMarket + $ar - $ap);
            $zakat = [
                'cash_and_banks' => round($cash + $bank, 2),
                'inventory_cost' => round($totWac, 2),
                'inventory_market' => round($totMarket, 2),
                'receivables_ar' => round($ar, 2),
                'payables_ap' => round($ap, 2),
                'net_zakatable_cost' => round($zakatPoolCost, 2),
                'net_zakatable_market' => round($zakatPoolMarket, 2),
                'zakat_due_cost_2_5' => round($zakatPoolCost * 0.025, 2),
                'zakat_due_market_2_5' => round($zakatPoolMarket * 0.025, 2)
            ];

            echo json_encode([
                'success' => true,
                'batches_fefo' => $batches,
                'valuation' => array_slice($valuation, 0, 150),
                'valuation_totals' => ['wac' => round($totWac, 2), 'fifo' => round($totFifo, 2), 'market' => round($totMarket, 2), 'diff' => round($totFifo - $totWac, 2)],
                'transfers_2stage' => $transfers,
                'frozen_stocktakes' => $stocktakes,
                'vendor_reliability' => array_slice($vendors, 0, 50),
                'zakat' => $zakat
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'add_batch_fefo':
            $itemId = trim((string)($body['item_id'] ?? ''));
            $itemName = trim((string)($body['item_name'] ?? 'صنف'));
            $batchNo = trim((string)($body['batch_no'] ?? ('LOT-' . date('ymd'))));
            $exp = substr(trim((string)($body['expiry_date'] ?? '')), 0, 10);
            $qty = (float)($body['qty'] ?? 0);
            $cost = (float)($body['unit_cost'] ?? 0);
            $bin = trim((string)($body['bin_location'] ?? 'A-01'));
            if (!$itemId || !$exp || $qty <= 0) throw new InvalidArgumentException('الصنف وتاريخ الصلاحية والكمية مطلوبة.');
            $ins = $pdo->prepare("INSERT INTO item_batches_fefo (tenant_id, item_id, item_name, warehouse_id, batch_no, bin_location, qty, unit_cost, expiry_date) VALUES (?,?,?,?,?,?,?,?,?)");
            $ins->execute([$tenantId, $itemId, $itemName, (string)($body['warehouse_id'] ?? ''), $batchNo, $bin, $qty, $cost, $exp]);
            logForensicAudit($pdo, $tenantId, (string)$actor, 'add_batch_fefo', 'item_batches_fefo', $batchNo, null, ['item' => $itemName, 'qty' => $qty, 'expiry' => $exp]);
            echo json_encode(['success' => true, 'batch_no' => $batchNo], JSON_UNESCAPED_UNICODE);
            break;

        case 'dispatch_transfer':
            $fromWh = trim((string)($body['from_wh'] ?? ''));
            $toWh = trim((string)($body['to_wh'] ?? ''));
            $itemId = trim((string)($body['item_id'] ?? ''));
            $itemName = trim((string)($body['item_name'] ?? 'صنف'));
            $qty = (float)($body['qty'] ?? 0);
            if (!$fromWh || !$toWh || $fromWh === $toWh || $qty <= 0) throw new InvalidArgumentException('يرجى تحديد مخزنين مختلفين وكمية صالحة.');
            $no = nextAtomicDocNumber($pdo, $tenantId, 'transfer');
            $ins = $pdo->prepare("INSERT INTO stock_transfers_v2 (tenant_id, transfer_no, from_wh, to_wh, item_id, item_name, qty, status, dispatched_by, notes) VALUES (?,?,?,?,?,?,?,'in_transit',?,?)");
            $ins->execute([$tenantId, $no, $fromWh, $toWh, $itemId, $itemName, $qty, (string)$actor, (string)($body['notes'] ?? '')]);
            logForensicAudit($pdo, $tenantId, (string)$actor, 'dispatch_transfer_2stage', 'stock_transfers_v2', $no, null, ['from' => $fromWh, 'to' => $toWh, 'qty' => $qty]);
            echo json_encode(['success' => true, 'transfer_no' => $no, 'status' => 'in_transit'], JSON_UNESCAPED_UNICODE);
            break;

        case 'confirm_transfer':
            $no = trim((string)($body['transfer_no'] ?? ''));
            $upd = $pdo->prepare("UPDATE stock_transfers_v2 SET status = 'confirmed', received_by = ?, received_at = NOW() WHERE tenant_id = ? AND transfer_no = ? AND status = 'in_transit'");
            $upd->execute([(string)$actor, $tenantId, $no]);
            if ($upd->rowCount() < 1) throw new RuntimeException('لم يتم العثور على تحويل قيد الطريق بهذا الرقم.');
            logForensicAudit($pdo, $tenantId, (string)$actor, 'confirm_transfer_2stage', 'stock_transfers_v2', $no, ['status' => 'in_transit'], ['status' => 'confirmed']);
            echo json_encode(['success' => true, 'transfer_no' => $no, 'status' => 'confirmed'], JSON_UNESCAPED_UNICODE);
            break;

        case 'create_frozen_stocktake':
            $wh = trim((string)($body['warehouse_name'] ?? 'الكل'));
            $items = loadTenantRows($pdo, $tenantId, 'items');
            $lines = [];
            foreach ($items as $it) {
                $lines[] = [
                    'item_id' => (string)($it['id'] ?? $it['_rowId']),
                    'name' => (string)($it['name'] ?? 'صنف'),
                    'frozen_qty' => (float)($it['stock'] ?? 0),
                    'counted_qty' => (float)($it['stock'] ?? 0),
                    'unit_cost' => (float)($it['costPrice'] ?? 0)
                ];
            }
            $no = nextAtomicDocNumber($pdo, $tenantId, 'stocktake');
            $ins = $pdo->prepare("INSERT INTO frozen_stocktakes (tenant_id, stocktake_no, warehouse_name, lines_json) VALUES (?,?,?,?)");
            $ins->execute([$tenantId, $no, $wh, json_encode($lines, JSON_UNESCAPED_UNICODE)]);
            logForensicAudit($pdo, $tenantId, (string)$actor, 'create_frozen_stocktake', 'frozen_stocktakes', $no, null, ['items' => count($lines), 'warehouse' => $wh]);
            echo json_encode(['success' => true, 'stocktake_no' => $no, 'items_count' => count($lines), 'lines' => $lines], JSON_UNESCAPED_UNICODE);
            break;

        case 'post_frozen_stocktake':
            $no = trim((string)($body['stocktake_no'] ?? ''));
            $countedMap = is_array($body['counted'] ?? null) ? $body['counted'] : [];
            $st = $pdo->prepare("SELECT * FROM frozen_stocktakes WHERE tenant_id = ? AND stocktake_no = ? AND status = 'open' LIMIT 1");
            $st->execute([$tenantId, $no]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new RuntimeException('لقطة الجرد غير موجودة أو تم ترحيلها مسبقاً.');
            $lines = json_decode((string)$row['lines_json'], true) ?: [];
            $shortageVal = 0.0; $surplusVal = 0.0;
            foreach ($lines as &$ln) {
                $iid = (string)$ln['item_id'];
                if (array_key_exists($iid, $countedMap)) $ln['counted_qty'] = (float)$countedMap[$iid];
                $diff = $ln['counted_qty'] - $ln['frozen_qty'];
                $val = abs($diff) * (float)$ln['unit_cost'];
                if ($diff < 0) $shortageVal += $val; elseif ($diff > 0) $surplusVal += $val;
            }
            unset($ln);
            $upd = $pdo->prepare("UPDATE frozen_stocktakes SET status='posted', lines_json=?, shortage_value=?, surplus_value=?, posted_by=?, posted_at=NOW() WHERE id=?");
            $upd->execute([json_encode($lines, JSON_UNESCAPED_UNICODE), round($shortageVal, 2), round($surplusVal, 2), (string)$actor, $row['id']]);
            // Post clean balanced Shortage (5207) / Surplus (4202) COA Journal Entry into journal_entries
            if ($shortageVal > 0.01 || $surplusVal > 0.01) {
                $jvLines = [];
                if ($shortageVal > 0.01) {
                    $jvLines[] = ['accountId' => '5207', 'accountName' => '5207 خسائر وعجز الجرد المخزني', 'debit' => round($shortageVal, 2), 'credit' => 0];
                    $jvLines[] = ['accountId' => '1105', 'accountName' => '1105 المخزون والبضاعة', 'debit' => 0, 'credit' => round($shortageVal, 2)];
                }
                if ($surplusVal > 0.01) {
                    $jvLines[] = ['accountId' => '1105', 'accountName' => '1105 المخزون والبضاعة', 'debit' => round($surplusVal, 2), 'credit' => 0];
                    $jvLines[] = ['accountId' => '4202', 'accountName' => '4202 فائض وزيادة الجرد المخزني', 'debit' => 0, 'credit' => round($surplusVal, 2)];
                }
                $jvDoc = ['id' => 'JV-' . $no, 'voucherNo' => 'JV-' . $no, 'date' => date('Y-m-d'), 'description' => "تسوية جرد باللقطة المجمدة {$no} (عجز 5207 / زيادة 4202)", 'lines' => $jvLines, 'currency' => 'SDG', 'exchangeRate' => 1, 'isPosted' => true];
                try {
                    $pdo->prepare("INSERT INTO journal_entries (tenant_id, data) VALUES (?, ?)")->execute([$tenantId, json_encode($jvDoc, JSON_UNESCAPED_UNICODE)]);
                } catch (Throwable $e) {}
            }
            logForensicAudit($pdo, $tenantId, (string)$actor, 'post_frozen_stocktake', 'frozen_stocktakes', $no, ['status' => 'open'], ['status' => 'posted', 'shortage' => $shortageVal, 'surplus' => $surplusVal]);
            echo json_encode(['success' => true, 'stocktake_no' => $no, 'shortage_value' => round($shortageVal, 2), 'surplus_value' => round($surplusVal, 2), 'coa_codes' => ['shortage' => '5207', 'surplus' => '4202', 'inventory' => '1105']], JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
