<?php
// MAGAIEES ERP 2027 - Unified Atomic Mobile Truck Warehouse & Van Sales Engine (10x1: SAP DSD + Pepperi + Ivy + Bizom + BeatRoute + Odoo + GoFrugal + SimplyDepo + Repsly + VisitBasis)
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
if (function_exists("agEnforcePanicLockOnPost")) { agEnforcePanicLockOnPost($pdo, $activeTid, $method, $action, [], [], ["bootstrap", "status", "summary"]); }
agEnsureTables($pdo);

// Zero-Clean Van Sales Tables (Strictly tenant-isolated, zero hardcoded demo rows!)
$stamp = sys_get_temp_dir() . '/magaies_vansales_v1.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS makhzani_van_trips (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            trip_no VARCHAR(60) NOT NULL,
            van_code VARCHAR(80) NOT NULL DEFAULT 'شاحنة توزيع 1',
            rep_name VARCHAR(120) NOT NULL DEFAULT 'مندوب التوزيع',
            route_name VARCHAR(160) NOT NULL DEFAULT 'خط السوق الرئيسي',
            opening_odometer DECIMAL(12,1) NOT NULL DEFAULT 0.0,
            closing_odometer DECIMAL(12,1) NULL,
            status ENUM('loaded_active','settled_closed') NOT NULL DEFAULT 'loaded_active',
            cash_collected DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            bank_collected DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            credit_sold DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            returns_val DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            eod_counted_cash DECIMAL(15,2) NULL,
            cash_variance DECIMAL(15,2) NULL,
            stock_variance_val DECIMAL(15,2) NULL,
            seal_hash VARCHAR(32) NULL,
            started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            settled_at DATETIME NULL,
            INDEX idx_vt_tenant (tenant_id, status, started_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS makhzani_van_stock (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            trip_id INT NOT NULL,
            item_db_id INT NOT NULL,
            item_fid VARCHAR(100) NOT NULL,
            item_name VARCHAR(200) NOT NULL,
            unit_name VARCHAR(60) NOT NULL DEFAULT 'قطعة',
            loaded_qty DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            sold_qty DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            returned_good_qty DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            returned_damaged_qty DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            remaining_qty DECIMAL(15,3) NOT NULL DEFAULT 0.000,
            unit_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            unit_cost DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            UNIQUE KEY uq_vs_trip_item (tenant_id, trip_id, item_db_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS makhzani_van_visits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            trip_id INT NOT NULL,
            customer_id VARCHAR(100) NULL,
            customer_name VARCHAR(180) NOT NULL DEFAULT 'تاجر سوق',
            visit_type ENUM('sale','collection','return','no_order') NOT NULL DEFAULT 'sale',
            invoice_no VARCHAR(80) NULL,
            amount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            pay_method VARCHAR(40) NULL,
            bank_ref VARCHAR(80) NULL,
            no_order_reason VARCHAR(200) NULL,
            gps_lat DECIMAL(10,6) NULL,
            gps_lng DECIMAL(10,6) NULL,
            customer_sig VARCHAR(120) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_vv_trip (tenant_id, trip_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

function vsAdjustMainStock($pdo, $tid, $dbId, $deltaQty) {
    $st = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$dbId, $tid]);
    $raw = $st->fetchColumn();
    if (!$raw) return null;
    $d = json_decode((string)$raw, true) ?: [];
    $oldQty = isset($d['quantity']) && is_numeric($d['quantity']) ? (float)$d['quantity'] : (float)($d['stock'][0]['qty'] ?? $d['stock'][0]['quantity'] ?? 0);
    $newQty = round($oldQty + $deltaQty, 3);
    if ($deltaQty < 0 && $newQty < -0.0001) {
        throw new RuntimeException('📦 حوكمة المخزن الرئيسي: رصيد (' . ($d['name'] ?? $dbId) . ') المتاح (' . $oldQty . ') لا يكفي لتحميل (' . abs($deltaQty) . ')!');
    }
    $d['quantity'] = $newQty;
    if (!empty($d['stock']) && is_array($d['stock']) && isset($d['stock'][0])) {
        $k = isset($d['stock'][0]['qty']) ? 'qty' : 'quantity';
        $d['stock'][0][$k] = $newQty;
    }
    $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $dbId, $tid]);
    return [
        'name' => (string)($d['name'] ?? 'صنف'),
        'fid' => (string)($d['id'] ?? ('ITM-' . $dbId)),
        'unit' => (string)($d['unit'] ?? 'قطعة'),
        'price' => (float)($d['sellPrice'] ?? $d['sellingPrice'] ?? $d['price'] ?? 0),
        'cost' => (float)($d['avgCost'] ?? $d['costPrice'] ?? $d['buyPrice'] ?? 0),
        'old_qty' => $oldQty,
        'new_qty' => $newQty
    ];
}

// 1. MORNING CHECK-OUT / LOAD TRUCK FROM MAIN WAREHOUSE (SAP DSD + Odoo Mobile Warehouse)
if ($action === 'van_load_out') {
    $txUuid = (string)($jsonBody['tx_uuid'] ?? '');
    if ($rep = agCheckIdempotency($pdo, $activeTid, 'vansales', $txUuid)) { echo json_encode($rep, JSON_UNESCAPED_UNICODE); exit; }
    $vanCode = trim((string)($jsonBody['van_code'] ?? 'شاحنة 1')) ?: 'شاحنة 1';
    $repName = trim((string)($jsonBody['rep_name'] ?? 'مندوب 1')) ?: 'مندوب 1';
    $routeName = trim((string)($jsonBody['route_name'] ?? 'خط السوق الرئيسي')) ?: 'خط السوق الرئيسي';
    $odo = max(0.0, (float)($jsonBody['opening_odometer'] ?? 0));
    $tripId = (int)($jsonBody['trip_id'] ?? 0);
    $lines = isset($jsonBody['items']) && is_array($jsonBody['items']) ? $jsonBody['items'] : [];
    if (empty($lines)) { echo json_encode(['success' => false, 'error' => 'أضف صنفاً واحداً على الأقل لتحميل الشاحنة'], JSON_UNESCAPED_UNICODE); exit; }

    try {
        $res = agRunAtomic($pdo, function() use ($pdo, $activeTid, $vanCode, $repName, $routeName, $odo, $tripId, $lines) {
            if ($tripId <= 0) {
                $tripNo = 'VAN-' . date('ymd-His') . '-' . mt_rand(10, 99);
                $pdo->prepare("INSERT INTO makhzani_van_trips (tenant_id, trip_no, van_code, rep_name, route_name, opening_odometer, status) VALUES (?, ?, ?, ?, ?, ?, 'loaded_active')")
                    ->execute([$activeTid, $tripNo, $vanCode, $repName, $routeName, $odo]);
                $tripId = (int)$pdo->lastInsertId();
            } else {
                $stChk = $pdo->prepare("SELECT trip_no FROM makhzani_van_trips WHERE id = ? AND tenant_id = ? AND status = 'loaded_active' LIMIT 1");
                $stChk->execute([$tripId, $activeTid]);
                $tripNo = (string)$stChk->fetchColumn();
                if ($tripNo === '') throw new RuntimeException('الرحلة غير موجودة أو تمت تصفيتها بالفعل');
            }
            $totVal = 0.0;
            foreach ($lines as $ln) {
                $dbId = (int)($ln['item_db_id'] ?? 0);
                $qty = round((float)($ln['qty'] ?? 0), 3);
                if ($dbId <= 0 || $qty <= 0) continue;
                $adj = vsAdjustMainStock($pdo, $activeTid, $dbId, -$qty);
                if (!$adj) throw new RuntimeException('الصنف غير موجود في المخزن الرئيسي');
                $pdo->prepare("INSERT INTO makhzani_van_stock (tenant_id, trip_id, item_db_id, item_fid, item_name, unit_name, loaded_qty, remaining_qty, unit_price, unit_cost) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE loaded_qty = loaded_qty + VALUES(loaded_qty), remaining_qty = remaining_qty + VALUES(remaining_qty)")
                    ->execute([$activeTid, $tripId, $dbId, $adj['fid'], $adj['name'], $adj['unit'], $qty, $qty, $adj['price'], $adj['cost']]);
                try {
                    $pdo->prepare("INSERT INTO makhzani_movements (tenant_id, item_db_id, item_name, move_type, qty_delta, unit_name, warehouse_from, warehouse_to, actor_name, notes) VALUES (?, ?, ?, 'out', ?, ?, 'المستودع الرئيسي', ?, ?, ?)")
                        ->execute([$activeTid, $dbId, $adj['name'], -$qty, $adj['unit'], 'عهدة ' . $vanCode, $repName, 'إذن تحميل شاحنة #' . $tripNo]);
                } catch (Throwable $e) {}
                $totVal += ($qty * $adj['price']);
            }
            $seal = agSealEvent($pdo, $activeTid, 'vansales', 'van_load_out', 'info', $repName, 'إذن تحميل شاحنة [' . $vanCode . '] رحلة #' . $tripNo . ' على خط ' . $routeName, $totVal);
            return ['success' => true, 'trip_id' => $tripId, 'trip_no' => $tripNo, 'loaded_value_sdg' => round($totVal, 2), 'governance_seal' => $seal];
        });
        agSaveIdempotency($pdo, $activeTid, 'vansales', $txUuid, $res);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        agSealEvent($pdo, $activeTid, 'vansales', 'van_load_blocked', 'critical', $repName, $e->getMessage(), 0);
        echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// 2. FIELD VAN SALE / NO-ORDER GPS VISIT / RETURN (Pepperi + Bizom + Ta'keed + Desktop GL)
if ($action === 'van_visit_action') {
    $txUuid = (string)($jsonBody['tx_uuid'] ?? '');
    if ($rep = agCheckIdempotency($pdo, $activeTid, 'vansales', $txUuid)) { echo json_encode($rep, JSON_UNESCAPED_UNICODE); exit; }
    $tripId = (int)($jsonBody['trip_id'] ?? 0);
    $vType = in_array($jsonBody['visit_type'] ?? '', ['sale','no_order','return_good','return_damaged'], true) ? $jsonBody['visit_type'] : 'sale';
    $custId = trim((string)($jsonBody['customer_id'] ?? 'CASH-CUST'));
    $custName = trim((string)($jsonBody['customer_name'] ?? 'تاجر سوق')) ?: 'تاجر سوق';
    $gpsLat = isset($jsonBody['gps_lat']) && is_numeric($jsonBody['gps_lat']) ? (float)$jsonBody['gps_lat'] : null;
    $gpsLng = isset($jsonBody['gps_lng']) && is_numeric($jsonBody['gps_lng']) ? (float)$jsonBody['gps_lng'] : null;
    $sig = trim((string)($jsonBody['customer_sig'] ?? ''));

    $stTr = $pdo->prepare("SELECT * FROM makhzani_van_trips WHERE id = ? AND tenant_id = ? AND status = 'loaded_active' LIMIT 1");
    $stTr->execute([$tripId, $activeTid]);
    $trip = $stTr->fetch(PDO::FETCH_ASSOC);
    if (!$trip) { echo json_encode(['success' => false, 'error' => 'لا توجد رحلة شاحنة نشطة لهذا المندوب'], JSON_UNESCAPED_UNICODE); exit; }

    // 2A. Bizom Mandatory No-Order Visit Log with GPS
    if ($vType === 'no_order') {
        $reason = trim((string)($jsonBody['no_order_reason'] ?? ''));
        if ($reason === '') { echo json_encode(['success' => false, 'error' => 'حوكمة خط السير: يجب تحديد سبب عدم الشراء'], JSON_UNESCAPED_UNICODE); exit; }
        $res = agRunAtomic($pdo, function() use ($pdo, $activeTid, $tripId, $trip, $custId, $custName, $reason, $gpsLat, $gpsLng) {
            $pdo->prepare("INSERT INTO makhzani_van_visits (tenant_id, trip_id, customer_id, customer_name, visit_type, no_order_reason, gps_lat, gps_lng) VALUES (?, ?, ?, ?, 'no_order', ?, ?, ?)")
                ->execute([$activeTid, $tripId, $custId, $custName, $reason, $gpsLat, $gpsLng]);
            $seal = agSealEvent($pdo, $activeTid, 'vansales', 'visit_no_order', 'info', $trip['rep_name'], 'زيارة بدون بيع للعميل [' . $custName . '] — السبب: ' . $reason, 0);
            return ['success' => true, 'visit_id' => (int)$pdo->lastInsertId(), 'governance_seal' => $seal];
        });
        agSaveIdempotency($pdo, $activeTid, 'vansales', $txUuid, $res);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2B. Field Return (Good vs Damaged separated inside Truck)
    if ($vType === 'return_good' || $vType === 'return_damaged') {
        $dbId = (int)($jsonBody['item_db_id'] ?? 0);
        $qty = round((float)($jsonBody['qty'] ?? 0), 3);
        if ($dbId <= 0 || $qty <= 0) { echo json_encode(['success' => false, 'error' => 'حدد الصنف وكمية المرتجع'], JSON_UNESCAPED_UNICODE); exit; }
        try {
            $res = agRunAtomic($pdo, function() use ($pdo, $activeTid, $tripId, $trip, $vType, $dbId, $qty, $custId, $custName, $gpsLat, $gpsLng) {
                $stVs = $pdo->prepare("SELECT * FROM makhzani_van_stock WHERE tenant_id = ? AND trip_id = ? AND item_db_id = ? LIMIT 1");
                $stVs->execute([$activeTid, $tripId, $dbId]);
                $vs = $stVs->fetch(PDO::FETCH_ASSOC);
                if (!$vs) throw new RuntimeException('الصنف غير مدرج في حمولة هذه الشاحنة');
                $val = round($qty * (float)$vs['unit_price'], 2);
                if ($vType === 'return_good') {
                    $pdo->prepare("UPDATE makhzani_van_stock SET returned_good_qty = returned_good_qty + ?, remaining_qty = remaining_qty + ? WHERE id = ?")->execute([$qty, $qty, (int)$vs['id']]);
                } else {
                    $pdo->prepare("UPDATE makhzani_van_stock SET returned_damaged_qty = returned_damaged_qty + ? WHERE id = ?")->execute([$qty, (int)$vs['id']]);
                }
                $pdo->prepare("UPDATE makhzani_van_trips SET returns_val = returns_val + ? WHERE id = ?")->execute([$val, $tripId]);
                $pdo->prepare("INSERT INTO makhzani_van_visits (tenant_id, trip_id, customer_id, customer_name, visit_type, amount_sdg, no_order_reason, gps_lat, gps_lng) VALUES (?, ?, ?, ?, 'return', ?, ?, ?, ?)")
                    ->execute([$activeTid, $tripId, $custId, $custName, $val, $vType === 'return_damaged' ? 'مرتجع تالف' : 'مرتجع سليم', $gpsLat, $gpsLng]);
                $seal = agSealEvent($pdo, $activeTid, 'vansales', $vType, $vType === 'return_damaged' ? 'critical' : 'warn', $trip['rep_name'], ($vType === 'return_damaged' ? 'مرتجع تالف من السوق: ' : 'مرتجع سليم: ') . $vs['item_name'] . ' x' . $qty, $val);
                return ['success' => true, 'return_value' => $val, 'governance_seal' => $seal];
            });
            agSaveIdempotency($pdo, $activeTid, 'vansales', $txUuid, $res);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) { echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE); }
        exit;
    }

    // 2C. ATOMIC VAN FIELD SALE + TA'KEED DUPLICATE CHECK + DESKTOP ERP & GL POSTING
    $items = isset($jsonBody['items']) && is_array($jsonBody['items']) ? $jsonBody['items'] : [];
    if (empty($items)) { echo json_encode(['success' => false, 'error' => 'أضف أصناف الفاتورة من حمولة الشاحنة'], JSON_UNESCAPED_UNICODE); exit; }
    $payMethod = (string)($jsonBody['pay_method'] ?? 'cash'); // cash | bank | split | credit
    $cashPaid = max(0.0, round((float)($jsonBody['cash_paid'] ?? 0), 2));
    $bankPaid = max(0.0, round((float)($jsonBody['bank_paid'] ?? 0), 2));
    $bankKey = (string)($jsonBody['bank_key'] ?? 'bankak');
    $bankRef = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($jsonBody['bank_ref'] ?? '')));

    try {
        $res = agRunAtomic($pdo, function() use ($pdo, $activeTid, $tripId, $trip, $items, $custId, $custName, $payMethod, &$cashPaid, &$bankPaid, $bankKey, $bankRef, $gpsLat, $gpsLng, $sig) {
            $grand = 0.0; $cogs = 0.0; $invLines = [];
            foreach ($items as $it) {
                $dbId = (int)($it['item_db_id'] ?? 0);
                $qty = round((float)($it['qty'] ?? 0), 3);
                if ($dbId <= 0 || $qty <= 0) continue;
                $stVs = $pdo->prepare("SELECT * FROM makhzani_van_stock WHERE tenant_id = ? AND trip_id = ? AND item_db_id = ? LIMIT 1");
                $stVs->execute([$activeTid, $tripId, $dbId]);
                $vs = $stVs->fetch(PDO::FETCH_ASSOC);
                if (!$vs || (float)$vs['remaining_qty'] < $qty - 0.0001) {
                    throw new RuntimeException('🚚 حوكمة الشاحنة: الكمية المطلوبة (' . $qty . ') تتجاوز المتبقي الفعلي في الشاحنة (' . ($vs ? $vs['remaining_qty'] : 0) . ')!');
                }
                $uPrice = isset($it['price']) && (float)$it['price'] > 0 ? (float)$it['price'] : (float)$vs['unit_price'];
                $uCost = (float)$vs['unit_cost'];
                if ($uCost > 0 && $uPrice < $uCost) {
                    throw new RuntimeException('🔒 حوكمة السعر الميداني: ممنوع بيع (' . $vs['item_name'] . ') أقل من التكلفة!');
                }
                $lineTot = round($uPrice * $qty, 2);
                $grand += $lineTot;
                $cogs += round($uCost * $qty, 2);
                $pdo->prepare("UPDATE makhzani_van_stock SET sold_qty = sold_qty + ?, remaining_qty = remaining_qty - ? WHERE id = ?")->execute([$qty, $qty, (int)$vs['id']]);
                $invLines[] = ['db_id' => $dbId, 'id' => $vs['item_fid'], 'name' => $vs['item_name'], 'unit' => $vs['unit_name'], 'qty' => $qty, 'price_sdg' => $uPrice, 'cost_sdg' => $uCost, 'line_total_sdg' => $lineTot];
            }
            if ($grand <= 0) throw new RuntimeException('إجمالي الفاتورة غير صالح');
            if ($payMethod === 'cash' && $cashPaid <= 0) $cashPaid = $grand;
            if ($payMethod === 'bank' && $bankPaid <= 0) $bankPaid = $grand;
            if ($payMethod === 'credit') { $cashPaid = 0; $bankPaid = 0; }

            // Ta'keed Duplicate Guard on Van Bankak/Fawry Transfers
            if ($bankPaid > 0) {
                if (strlen($bankRef) < 8) throw new RuntimeException('رفض «تأكيد»: رقم عملية التحويل يجب ألا يقل عن 8 خانات');
                $stDup = $pdo->prepare("SELECT branch_name, cashier_name FROM takeed_receipt_meta WHERE tenant_id = ? AND transfer_no = ? AND verify_state != 'duplicate_blocked' LIMIT 1");
                $stDup->execute([$activeTid, $bankRef]);
                if ($dup = $stDup->fetch(PDO::FETCH_ASSOC)) {
                    throw new RuntimeException('🚨 رفض فوري من «تأكيد»: رقم العملية (' . $bankRef . ') مكرر ومستخدم مسبقاً في [' . $dup['branch_name'] . ']!');
                }
                $pdo->prepare("INSERT INTO takeed_receipt_meta (tenant_id, transfer_no, bank_key, bank_label, amount, currency, branch_name, cashier_name, shift_name, capture_mode, verify_state, customer_name, notes) VALUES (?, ?, ?, ?, ?, 'SDG', ?, ?, 'ميداني', 'cashier_pos', 'pending_bank', ?, ?)")
                    ->execute([$activeTid, $bankRef, $bankKey, $bankKey === 'fawry' ? 'مصرف فيصل (فوري)' : 'بنك الخرطوم (بنكك)', $bankPaid, $trip['van_code'], $trip['rep_name'], $custName, 'تحصيل مندوب شاحنة #' . $trip['trip_no']]);
            }

            $creditRem = max(0.0, round($grand - min($grand, $cashPaid + $bankPaid), 2));
            if ($creditRem > 0 && $custId !== '' && $custId !== 'CASH-CUST') {
                $stCu = $pdo->prepare("SELECT id, data FROM customers WHERE tenant_id = ? AND (customer_id = ? OR frontend_id = ?) AND is_deleted = 0 LIMIT 1");
                $stCu->execute([$activeTid, $custId, $custId]);
                if ($cuRow = $stCu->fetch(PDO::FETCH_ASSOC)) {
                    $cuD = json_decode((string)$cuRow['data'], true) ?: [];
                    $lim = (float)($cuD['creditLimit'] ?? 0);
                    $bal = (float)($cuD['currentBalance'] ?? 0);
                    if ($lim > 0 && ($bal + $creditRem) > $lim) throw new RuntimeException('🚨 حوكمة الائتمان: تتجاوز سقف ائتمان العميل (' . number_format($lim - $bal, 0) . ' ج.س)');
                    $cuD['currentBalance'] = round($bal + $creditRem, 2);
                    $pdo->prepare("UPDATE customers SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($cuD, JSON_UNESCAPED_UNICODE), (int)$cuRow['id'], $activeTid]);
                }
            } elseif ($creditRem > 0 && ($custId === '' || $custId === 'CASH-CUST')) {
                throw new RuntimeException('🚨 حوكمة الائتمان: اختر تاجراً مسجلاً للبيع الآجل من الشاحنة');
            }

            // Post Official Desktop ERP Sales Invoice (Auto Double-Entry GL via Canonical Engine!)
            $invNo = 'VAN-INV-' . date('ymd-His') . '-' . mt_rand(10, 99);
            $invData = [
                'id' => $invNo, 'invoiceNo' => $invNo, 'date' => date('Y-m-d'), 'time' => date('H:i'), 'isPosted' => true,
                'source' => 'vansales_10x1', 'vanCode' => $trip['van_code'], 'repName' => $trip['rep_name'], 'routeName' => $trip['route_name'],
                'customerId' => $custId, 'customerName' => $custName, 'currency' => 'SDG', 'exchangeRate' => 1,
                'items' => $invLines, 'grandTotal' => $grand, 'netTotal' => $grand, 'totalAmount' => $grand,
                'cashAmount' => round(min($grand, $cashPaid), 2),
                'bankTransfers' => $bankPaid > 0 ? [['amount' => $bankPaid, 'amountLocal' => $bankPaid, 'transferNo' => $bankRef, 'bankName' => $bankKey]] : [],
                'paidAmount' => round(min($grand, $cashPaid + $bankPaid), 2), 'remainingAmount' => $creditRem,
                'paymentMethod' => $payMethod, 'bankRef' => $bankRef, 'cogsAmount' => $cogs, 'profitAmount' => round($grand - $cogs, 2),
                'status' => $creditRem > 0 ? 'partial' : 'paid', 'deleted' => false, 'gps' => ['lat' => $gpsLat, 'lng' => $gpsLng], 'signature' => $sig
            ];
            $pdo->prepare("INSERT INTO sales_invoices (tenant_id, invoice_no, data) VALUES (?, ?, ?)")->execute([$activeTid, $invNo, json_encode($invData, JSON_UNESCAPED_UNICODE)]);
            $pdo->prepare("UPDATE makhzani_van_trips SET cash_collected = cash_collected + ?, bank_collected = bank_collected + ?, credit_sold = credit_sold + ? WHERE id = ?")
                ->execute([round(min($grand, $cashPaid), 2), $bankPaid, $creditRem, $tripId]);
            $pdo->prepare("INSERT INTO makhzani_van_visits (tenant_id, trip_id, customer_id, customer_name, visit_type, invoice_no, amount_sdg, pay_method, bank_ref, gps_lat, gps_lng, customer_sig) VALUES (?, ?, ?, ?, 'sale', ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$activeTid, $tripId, $custId, $custName, $invNo, $grand, $payMethod, $bankRef ?: null, $gpsLat, $gpsLng, $sig ?: null]);
            $seal = agSealEvent($pdo, $activeTid, 'vansales', 'van_sale_posted', 'info', $trip['rep_name'], 'فاتورة شاحنة #' . $invNo . ' للعميل [' . $custName . '] (' . $payMethod . ')', $grand);
            return ['success' => true, 'invoice_no' => $invNo, 'grand_sdg' => $grand, 'credit_rem' => $creditRem, 'governance_seal' => $seal];
        });
        agSaveIdempotency($pdo, $activeTid, 'vansales', $txUuid, $res);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        agSealEvent($pdo, $activeTid, 'vansales', 'van_sale_blocked', 'critical', $trip['rep_name'], $e->getMessage(), 0);
        echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// 3. BEATROUTE AI CUSTOMER SUGGESTED ORDER (Historical Buying Pattern Analyzer)
if ($action === 'van_ai_suggest') {
    $custId = trim((string)($_GET['customer_id'] ?? $jsonBody['customer_id'] ?? ''));
    $freq = [];
    if ($custId !== '' && $custId !== 'CASH-CUST') {
        try {
            $stH = $pdo->prepare("SELECT data FROM sales_invoices WHERE tenant_id = ? AND customer_id_val = ? AND is_deleted = 0 ORDER BY id DESC LIMIT 20");
            $stH->execute([$activeTid, $custId]);
            while ($raw = $stH->fetchColumn()) {
                $d = json_decode((string)$raw, true) ?: [];
                foreach (($d['items'] ?? []) as $it) {
                    $nm = (string)($it['name'] ?? '');
                    if ($nm === '') continue;
                    if (!isset($freq[$nm])) $freq[$nm] = ['name' => $nm, 'db_id' => (int)($it['db_id'] ?? 0), 'total_qty' => 0.0, 'orders' => 0];
                    $freq[$nm]['total_qty'] += (float)($it['qty'] ?? 1);
                    $freq[$nm]['orders']++;
                }
            }
        } catch (Throwable $e) {}
    }
    $sugs = array_values($freq);
    usort($sugs, function($a, $b) { return $b['orders'] <=> $a['orders']; });
    foreach ($sugs as &$sg) $sg['suggested_qty'] = max(1, round($sg['total_qty'] / max(1, $sg['orders']), 1));
    echo json_encode(['success' => true, 'suggestions' => array_slice($sugs, 0, 5)], JSON_UNESCAPED_UNICODE);
    exit;
}

// 4. BLIND END-OF-DAY (EOD) VAN SETTLEMENT & SHORTAGE GOVERNANCE SEAL (Ivy + SAP DSD)
if ($action === 'van_blind_settle') {
    $tripId = (int)($jsonBody['trip_id'] ?? 0);
    $countedCash = max(0.0, round((float)($jsonBody['counted_cash'] ?? 0), 2));
    $closingOdo = max(0.0, (float)($jsonBody['closing_odometer'] ?? 0));
    $physReturns = isset($jsonBody['physical_returns']) && is_array($jsonBody['physical_returns']) ? $jsonBody['physical_returns'] : []; // [item_db_id => qty]

    $stTr = $pdo->prepare("SELECT * FROM makhzani_van_trips WHERE id = ? AND tenant_id = ? AND status = 'loaded_active' LIMIT 1");
    $stTr->execute([$tripId, $activeTid]);
    $trip = $stTr->fetch(PDO::FETCH_ASSOC);
    if (!$trip) { echo json_encode(['success' => false, 'error' => 'الرحلة غير موجودة أو مصفّاة مسبقاً'], JSON_UNESCAPED_UNICODE); exit; }

    $res = agRunAtomic($pdo, function() use ($pdo, $activeTid, $tripId, $trip, $countedCash, $closingOdo, $physReturns) {
        $stSt = $pdo->prepare("SELECT * FROM makhzani_van_stock WHERE tenant_id = ? AND trip_id = ?");
        $stSt->execute([$activeTid, $tripId]);
        $vanItems = $stSt->fetchAll(PDO::FETCH_ASSOC);
        $stockVarVal = 0.0; $shortLines = [];
        foreach ($vanItems as $vi) {
            $dbId = (int)$vi['item_db_id'];
            $expRem = (float)$vi['remaining_qty'];
            $physQty = array_key_exists((string)$dbId, $physReturns) ? max(0.0, round((float)$physReturns[(string)$dbId], 3)) : $expRem;
            if ($physQty > 0) {
                vsAdjustMainStock($pdo, $activeTid, $dbId, $physQty);
                try {
                    $pdo->prepare("INSERT INTO makhzani_movements (tenant_id, item_db_id, item_name, move_type, qty_delta, unit_name, warehouse_from, warehouse_to, actor_name, notes) VALUES (?, ?, ?, 'in', ?, ?, ?, 'المستودع الرئيسي', ?, ?)")
                        ->execute([$activeTid, $dbId, $vi['item_name'], $physQty, $vi['unit_name'], 'عهدة ' . $trip['van_code'], $trip['rep_name'], 'مرتجع تصفية نهاية اليوم #' . $trip['trip_no']]);
                } catch (Throwable $e) {}
            }
            $diffQty = round($physQty - $expRem, 3);
            if (abs($diffQty) > 0.0001) {
                $valDiff = round($diffQty * (float)$vi['unit_price'], 2);
                $stockVarVal += $valDiff;
                $shortLines[] = $vi['item_name'] . ' (فارق ' . $diffQty . ')';
            }
            $pdo->prepare("UPDATE makhzani_van_stock SET remaining_qty = 0 WHERE id = ?")->execute([(int)$vi['id']]);
        }
        $expCash = (float)$trip['cash_collected'];
        $cashVar = round($countedCash - $expCash, 2);
        $hasShortage = ($cashVar < -0.01 || $stockVarVal < -0.01);
        $det = 'تصفية شاحنة [' . $trip['van_code'] . '] #' . $trip['trip_no'] . ' • نقد متوقع ' . number_format($expCash, 0) . ' / مستلم ' . number_format($countedCash, 0) . ' (فارق ' . number_format($cashVar, 0) . ')' . (!empty($shortLines) ? ' • فارق بضاعة: ' . implode('، ', $shortLines) : ' • البضاعة مطابقة 100%');
        $seal = agSealEvent($pdo, $activeTid, 'vansales', $hasShortage ? 'eod_shortage_alert' : 'eod_settled_clean', $hasShortage ? 'critical' : 'info', $trip['rep_name'], $det, abs($cashVar) + abs($stockVarVal));
        $pdo->prepare("UPDATE makhzani_van_trips SET status = 'settled_closed', closing_odometer = ?, eod_counted_cash = ?, cash_variance = ?, stock_variance_val = ?, seal_hash = ?, settled_at = NOW() WHERE id = ? AND tenant_id = ?")
            ->execute([$closingOdo ?: null, $countedCash, $cashVar, round($stockVarVal, 2), $seal, $tripId, $activeTid]);
        return ['success' => true, 'expected_cash' => $expCash, 'counted_cash' => $countedCash, 'cash_variance' => $cashVar, 'stock_variance_val' => round($stockVarVal, 2), 'has_shortage' => $hasShortage, 'seal_hash' => $seal];
    });
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

// 5. GEO-FENCED PROOF OF DELIVERY (GPS + CUSTOMER SIGNATURE + HAVERSINE DRIFT GUARD)
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS vansales_pod_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL,
        trip_id INT NOT NULL DEFAULT 0,
        invoice_no VARCHAR(80) NOT NULL,
        customer_name VARCHAR(160) NOT NULL,
        customer_phone VARCHAR(50) NULL,
        receiver_name VARCHAR(140) NOT NULL,
        lat DECIMAL(10,7) NULL,
        lng DECIMAL(10,7) NULL,
        expected_lat DECIMAL(10,7) NULL,
        expected_lng DECIMAL(10,7) NULL,
        drift_meters INT NOT NULL DEFAULT 0,
        geofence_ok TINYINT(1) NOT NULL DEFAULT 1,
        signature_hash VARCHAR(64) NOT NULL,
        notes VARCHAR(300) NULL,
        seal_hash VARCHAR(32) NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_vpod_t (tenant_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Throwable $e) {}

if ($action === 'record_pod') {
    $tripId = (int)($jsonBody['trip_id'] ?? 0);
    $invNo = trim((string)($jsonBody['invoice_no'] ?? ('POD-' . date('ymd-His'))));
    $cName = trim((string)($jsonBody['customer_name'] ?? ''));
    $cPhone = preg_replace('/[^0-9+]/', '', (string)($jsonBody['customer_phone'] ?? ''));
    $recvName = trim((string)($jsonBody['receiver_name'] ?? $cName));
    $lat = isset($jsonBody['lat']) && is_numeric($jsonBody['lat']) ? (float)$jsonBody['lat'] : null;
    $lng = isset($jsonBody['lng']) && is_numeric($jsonBody['lng']) ? (float)$jsonBody['lng'] : null;
    $expLat = isset($jsonBody['expected_lat']) && is_numeric($jsonBody['expected_lat']) ? (float)$jsonBody['expected_lat'] : null;
    $expLng = isset($jsonBody['expected_lng']) && is_numeric($jsonBody['expected_lng']) ? (float)$jsonBody['expected_lng'] : null;
    $sigData = (string)($jsonBody['signature_data'] ?? ($recvName . '|' . $invNo));
    if ($cName === '' || $recvName === '') { echo json_encode(['success' => false, 'error' => 'أدخل اسم العميل والمستلم لتوثيق التسليم'], JSON_UNESCAPED_UNICODE); exit; }

    $driftM = 0; $geoOk = 1;
    if ($lat !== null && $lng !== null && $expLat !== null && $expLng !== null) {
        // Real Haversine spherical distance in meters
        $R = 6371000.0;
        $dLat = deg2rad($lat - $expLat);
        $dLng = deg2rad($lng - $expLng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($expLat)) * cos(deg2rad($lat)) * (sin($dLng / 2) ** 2);
        $driftM = (int)round(2 * $R * asin(min(1.0, sqrt($a))));
        if ($driftM > 500) $geoOk = 0;
    }
    $sigHash = hash('sha256', $activeTid . '|' . $invNo . '|' . $recvName . '|' . $sigData);
    $sev = $geoOk ? 'info' : 'warn';
    $det = "إثبات تسليم ميداني POD للفاتورة #{$invNo} للعميل {$cName} (المستلم: {$recvName})" . ($geoOk ? " • GPS مطابق ({$driftM}م)" : " • ⚠️ انحراف جغرافي {$driftM}م خارج نطاق 500م!");
    $seal = agSealEvent($pdo, $activeTid, 'vansales', $geoOk ? 'pod_verified' : 'pod_geofence_drift', $sev, $recvName, $det, 0);
    $pdo->prepare("INSERT INTO vansales_pod_records (tenant_id, trip_id, invoice_no, customer_name, customer_phone, receiver_name, lat, lng, expected_lat, expected_lng, drift_meters, geofence_ok, signature_hash, notes, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $tripId, $invNo, $cName, $cPhone ?: null, $recvName, $lat, $lng, $expLat, $expLng, $driftM, $geoOk, $sigHash, trim((string)($jsonBody['notes'] ?? '')) ?: null, $seal]);
    echo json_encode(['success' => true, 'pod_id' => (int)$pdo->lastInsertId(), 'drift_meters' => $driftM, 'geofence_ok' => (bool)$geoOk, 'signature_hash' => substr($sigHash, 0, 16), 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'list_pods') {
    $st = $pdo->prepare("SELECT * FROM vansales_pod_records WHERE tenant_id = ? ORDER BY id DESC LIMIT 40");
    $st->execute([$activeTid]);
    echo json_encode(['success' => true, 'pods' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
    exit;
}

// BOOTSTRAP: Active Trips + Truck Stock + Recent Visits + Customers for Route Selector
$stTr = $pdo->prepare("SELECT * FROM makhzani_van_trips WHERE tenant_id = ? ORDER BY FIELD(status,'loaded_active','settled_closed'), id DESC LIMIT 20");
$stTr->execute([$activeTid]);
$trips = $stTr->fetchAll(PDO::FETCH_ASSOC);
$activeTrip = null; $vanStock = []; $visits = [];
foreach ($trips as $tr) { if ($tr['status'] === 'loaded_active') { $activeTrip = $tr; break; } }
if ($activeTrip) {
    $stS = $pdo->prepare("SELECT * FROM makhzani_van_stock WHERE tenant_id = ? AND trip_id = ? ORDER BY id ASC");
    $stS->execute([$activeTid, (int)$activeTrip['id']]);
    $vanStock = $stS->fetchAll(PDO::FETCH_ASSOC);
    $stV = $pdo->prepare("SELECT * FROM makhzani_van_visits WHERE tenant_id = ? AND trip_id = ? ORDER BY id DESC LIMIT 50");
    $stV->execute([$activeTid, (int)$activeTrip['id']]);
    $visits = $stV->fetchAll(PDO::FETCH_ASSOC);
}
$custs = [];
try {
    $stC = $pdo->prepare("SELECT customer_id, data, search_name, search_phone FROM customers WHERE tenant_id = ? AND is_deleted = 0 ORDER BY id DESC LIMIT 200");
    $stC->execute([$activeTid]);
    while ($rc = $stC->fetch(PDO::FETCH_ASSOC)) {
        $dc = json_decode((string)$rc['data'], true) ?: [];
        $cn = trim((string)($dc['name'] ?? $rc['search_name'] ?? ''));
        if ($cn !== '') $custs[] = ['id' => (string)($dc['id'] ?? $rc['customer_id']), 'name' => $cn, 'phone' => (string)($dc['phone'] ?? $rc['search_phone'] ?? ''), 'balance' => (float)($dc['currentBalance'] ?? 0), 'credit_limit' => (float)($dc['creditLimit'] ?? 0)];
    }
} catch (Throwable $e) {}

echo json_encode([
    'success' => true,
    'active_trip' => $activeTrip,
    'van_stock' => $vanStock,
    'visits' => $visits,
    'recent_trips' => $trips,
    'customers' => $custs
], JSON_UNESCAPED_UNICODE);
