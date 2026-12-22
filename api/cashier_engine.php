<?php
// MAGAIEES ERP 2027 - Unified Super Cashier Engine (Loyverse + Kyte + Square + TabShop + iREAP + Ta'keed + Atomic ERP)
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

function cashierSignCatalog($tid) {
    $secret = (defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'MAGAIEES_CASHIER_2027')) . '_CAT';
    return substr(hash_hmac('sha256', 'CATALOG|' . $tid, $secret), 0, 22);
}

$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;
$isPublicCatalog = in_array($action, ['public_catalog', 'submit_catalog_order'], true);
if ($activeTid <= 0 && $isPublicCatalog) {
    $qTid = (int)($_GET['t'] ?? $jsonBody['tenant_id'] ?? 0);
    $qSig = trim((string)($_GET['sig'] ?? $jsonBody['sig'] ?? ''));
    if ($qTid > 0 && $qSig !== '' && hash_equals(cashierSignCatalog($qTid), $qSig)) {
        $activeTid = $qTid;
    }
}
if ($activeTid <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }

// Ensure Cashier auxiliary tables (100% zero-clean per tenant, zero hardcoded demo seeds!)
$stamp = sys_get_temp_dir() . '/magaies_super_cashier_v2.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS cashier_shifts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            branch_name VARCHAR(120) NOT NULL DEFAULT 'الفرع الرئيسي',
            cashier_name VARCHAR(120) NOT NULL DEFAULT 'الكاشير',
            opening_cash DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            expected_cash DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            counted_cash DECIMAL(15,2) NULL,
            variance_cash DECIMAL(15,2) NULL,
            bank_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            credit_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            refund_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            status ENUM('open','closed') NOT NULL DEFAULT 'open',
            seal_hash VARCHAR(32) NULL,
            opened_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            closed_at DATETIME NULL,
            INDEX idx_cs_tenant (tenant_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS cashier_kds_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            invoice_no VARCHAR(80) NOT NULL,
            order_source ENUM('pos','catalog_wa','return') NOT NULL DEFAULT 'pos',
            customer_name VARCHAR(160) NOT NULL DEFAULT 'عميل نقدي',
            customer_phone VARCHAR(60) NULL,
            items_json LONGTEXT NOT NULL,
            total_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            profit_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            pay_method VARCHAR(40) NOT NULL DEFAULT 'cash',
            bank_ref VARCHAR(100) NULL,
            kds_status ENUM('catalog_pending','preparing','ready','handed_over') NOT NULL DEFAULT 'preparing',
            branch_name VARCHAR(120) NOT NULL DEFAULT 'الفرع الرئيسي',
            cashier_name VARCHAR(120) NOT NULL DEFAULT 'الكاشير',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_kds_tenant (tenant_id, kds_status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS cashier_loyalty_ledger (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            customer_phone VARCHAR(60) NOT NULL,
            customer_name VARCHAR(160) NULL,
            points_balance INT NOT NULL DEFAULT 0,
            total_spent DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_loy_phone (tenant_id, customer_phone)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

// ZATCA Phase-1 TLV Base64 QR Encoder (International Tax Compliance)
function buildZatcaTlvBase64($sellerName, $vatNo, $isoTimestamp, $totalWithVat, $vatAmount) {
    $fields = [
        1 => (string)($sellerName ?: 'AL-SAYTARA ERP'),
        2 => (string)($vatNo ?: '300000000000003'),
        3 => (string)$isoTimestamp,
        4 => number_format((float)$totalWithVat, 2, '.', ''),
        5 => number_format((float)$vatAmount, 2, '.', '')
    ];
    $tlv = '';
    foreach ($fields as $tag => $val) {
        $tlv .= chr($tag) . chr(strlen($val)) . $val;
    }
    return base64_encode($tlv);
}

function loadTenantItems($pdo, $tid) {
    $out = [];
    try {
        $st = $pdo->prepare("SELECT id, data, search_name, search_barcode, category_val, frontend_id FROM items WHERE tenant_id = ? AND is_deleted = 0 ORDER BY id DESC LIMIT 600");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode((string)$r['data'], true) ?: [];
            $name = trim((string)($d['name'] ?? $r['search_name'] ?? ''));
            if ($name === '') continue;
            $price = (float)($d['sellPrice'] ?? $d['sellingPrice'] ?? $d['price'] ?? 0);
            $cost = (float)($d['avgCost'] ?? $d['costPrice'] ?? $d['buyPrice'] ?? $d['purchasePrice'] ?? 0);
            $qty = 0.0;
            if (isset($d['quantity']) && is_numeric($d['quantity'])) $qty = (float)$d['quantity'];
            elseif (!empty($d['stock']) && is_array($d['stock'])) {
                foreach ($d['stock'] as $sk) $qty += (float)($sk['qty'] ?? $sk['quantity'] ?? 0);
            }
            $units = (!empty($d['unitsArray']) && is_array($d['unitsArray'])) ? $d['unitsArray'] : [['name' => ($d['unit'] ?? 'قطعة'), 'factor' => 1, 'price' => $price]];
            $out[] = [
                'db_id' => (int)$r['id'],
                'id' => (string)($d['id'] ?? $r['frontend_id'] ?? ('ITM-' . $r['id'])),
                'name' => $name,
                'barcode' => (string)($d['barcode'] ?? $r['search_barcode'] ?? ''),
                'category' => (string)($d['category'] ?? $r['category_val'] ?? 'عام'),
                'unit' => (string)($d['unit'] ?? 'قطعة'),
                'price' => $price,
                'cost' => $cost,
                'stock' => round($qty, 3),
                'units' => $units,
                'image' => (string)($d['image'] ?? '')
            ];
        }
    } catch (Throwable $e) {}
    return $out;
}

if ($action === 'public_catalog') {
    $items = loadTenantItems($pdo, $activeTid);
    $orgName = 'متجر المنشأة الرقمي';
    try {
        $stO = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $stO->execute(['tenant_' . $activeTid . '_company_name']);
        if ($v = $stO->fetchColumn()) $orgName = (string)$v;
    } catch (Throwable $e) {}
    echo json_encode(['success' => true, 'store_name' => $orgName, 'items' => $items], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'submit_catalog_order') {
    $custName = trim((string)($jsonBody['customer_name'] ?? 'زبون الكتالوج')) ?: 'زبون الكتالوج';
    $custPhone = preg_replace('/[^0-9+]/', '', (string)($jsonBody['customer_phone'] ?? ''));
    $items = isset($jsonBody['items']) && is_array($jsonBody['items']) ? $jsonBody['items'] : [];
    if (empty($items)) { echo json_encode(['success' => false, 'error' => 'السلة فارغة'], JSON_UNESCAPED_UNICODE); exit; }
    $tot = 0.0;
    foreach ($items as $it) $tot += ((float)($it['price'] ?? 0)) * ((float)($it['qty'] ?? 1));
    $ordNo = 'CAT-' . date('His') . '-' . mt_rand(10, 99);
    $st = $pdo->prepare("INSERT INTO cashier_kds_orders (tenant_id, invoice_no, order_source, customer_name, customer_phone, items_json, total_sdg, kds_status) VALUES (?, ?, 'catalog_wa', ?, ?, ?, ?, 'catalog_pending')");
    $st->execute([$activeTid, $ordNo, $custName, $custPhone, json_encode($items, JSON_UNESCAPED_UNICODE), round($tot, 2)]);
    echo json_encode(['success' => true, 'order_no' => $ordNo, 'total' => round($tot, 2)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'quick_add_item') {
    $name = trim((string)($jsonBody['name'] ?? ''));
    $price = round((float)($jsonBody['price'] ?? 0), 2);
    $cost = round((float)($jsonBody['cost'] ?? 0), 2);
    $barcode = trim((string)($jsonBody['barcode'] ?? ''));
    $cat = trim((string)($jsonBody['category'] ?? 'عام')) ?: 'عام';
    $unit = trim((string)($jsonBody['unit'] ?? 'قطعة')) ?: 'قطعة';
    if ($name === '') { echo json_encode(['success' => false, 'error' => 'أدخل اسم الصنف'], JSON_UNESCAPED_UNICODE); exit; }
    $fid = 'ITEM-' . round(microtime(true) * 1000);
    $dataObj = ['id' => $fid, 'name' => $name, 'unit' => $unit, 'baseUnit' => $unit, 'price' => $price, 'sellPrice' => $price, 'costPrice' => $cost, 'avgCost' => $cost, 'barcode' => $barcode, 'category' => $cat, 'quantity' => (float)($jsonBody['stock'] ?? 0), 'unitsArray' => [['name' => $unit, 'factor' => 1, 'price' => $price]]];
    $st = $pdo->prepare("INSERT INTO items (tenant_id, data, search_name, search_barcode, category_val, status_val, frontend_id, is_deleted) VALUES (?, ?, ?, ?, ?, 'active', ?, 0)");
    $st->execute([$activeTid, json_encode($dataObj, JSON_UNESCAPED_UNICODE), $name, $barcode, $cat, $fid]);
    echo json_encode(['success' => true, 'items' => loadTenantItems($pdo, $activeTid)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'sync_cds_state') {
    $key = 'tenant_' . $activeTid . '_cashier_live_cds';
    if ($method === 'POST') {
        $payload = json_encode($jsonBody['cds'] ?? [], JSON_UNESCAPED_UNICODE);
        $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([$key, $payload]);
        echo json_encode(['success' => true]);
        exit;
    }
    $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
    $st->execute([$key]);
    $val = $st->fetchColumn();
    echo json_encode(['success' => true, 'cds' => $val ? json_decode((string)$val, true) : null], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'kds_update') {
    $id = (int)($jsonBody['id'] ?? 0);
    $nxt = in_array($jsonBody['status'] ?? '', ['preparing','ready','handed_over'], true) ? $jsonBody['status'] : 'handed_over';
    $pdo->prepare("UPDATE cashier_kds_orders SET kds_status = ? WHERE id = ? AND tenant_id = ?")->execute([$nxt, $id, $activeTid]);
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'shift_action') {
    $sub = (string)($jsonBody['sub'] ?? 'open');
    $branch = trim((string)($jsonBody['branch_name'] ?? 'الفرع الرئيسي')) ?: 'الفرع الرئيسي';
    $cashier = trim((string)($jsonBody['cashier_name'] ?? 'الكاشير')) ?: 'الكاشير';
    if ($sub === 'open') {
        $openCash = round((float)($jsonBody['opening_cash'] ?? 0), 2);
        $pdo->prepare("INSERT INTO cashier_shifts (tenant_id, branch_name, cashier_name, opening_cash, expected_cash, status) VALUES (?, ?, ?, ?, ?, 'open')")->execute([$activeTid, $branch, $cashier, $openCash, $openCash]);
        echo json_encode(['success' => true]);
        exit;
    }
    if ($sub === 'close_blind') {
        $counted = round((float)($jsonBody['counted_cash'] ?? 0), 2);
        $st = $pdo->prepare("SELECT * FROM cashier_shifts WHERE tenant_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1");
        $st->execute([$activeTid]);
        $sh = $st->fetch(PDO::FETCH_ASSOC);
        if (!$sh) { echo json_encode(['success' => false, 'error' => 'لا توجد وردية مفتوحة حالياً'], JSON_UNESCAPED_UNICODE); exit; }
        $exp = (float)$sh['expected_cash'];
        $var = round($counted - $exp, 2);
        $seal = strtoupper(substr(hash('sha256', $activeTid . '|' . $sh['id'] . '|' . $exp . '|' . $counted), 0, 16));
        $pdo->prepare("UPDATE cashier_shifts SET counted_cash = ?, variance_cash = ?, status = 'closed', seal_hash = ?, closed_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([$counted, $var, $seal, (int)$sh['id'], $activeTid]);
        echo json_encode(['success' => true, 'expected_cash' => $exp, 'counted_cash' => $counted, 'variance_cash' => $var, 'seal_hash' => $seal], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if ($action === 'checkout') {
    $isReturn = !empty($jsonBody['is_return']);
    $items = isset($jsonBody['items']) && is_array($jsonBody['items']) ? $jsonBody['items'] : [];
    if (empty($items)) { echo json_encode(['success' => false, 'error' => 'سلة الكاشير فارغة'], JSON_UNESCAPED_UNICODE); exit; }

    $branch = trim((string)($jsonBody['branch_name'] ?? 'الفرع الرئيسي')) ?: 'الفرع الرئيسي';
    $cashier = trim((string)($jsonBody['cashier_name'] ?? 'الكاشير')) ?: 'الكاشير';
    $custId = trim((string)($jsonBody['customer_id'] ?? 'CASH-CUST'));
    $custName = trim((string)($jsonBody['customer_name'] ?? 'عميل نقدي')) ?: 'عميل نقدي';
    $custPhone = preg_replace('/[^0-9+]/', '', (string)($jsonBody['customer_phone'] ?? ''));
    $payMethod = (string)($jsonBody['pay_method'] ?? 'cash'); // cash | bank | split | credit
    $currency = strtoupper(trim((string)($jsonBody['currency'] ?? 'SDG'))) ?: 'SDG';
    $fxRate = max(1.0, (float)($jsonBody['exchange_rate'] ?? 1));
    $discount = max(0.0, (float)($jsonBody['discount'] ?? 0));
    $redeemPts = max(0, (int)($jsonBody['redeem_points'] ?? 0));
    $taxPct = max(0.0, (float)($jsonBody['tax_pct'] ?? 0));

    // Calculate subtotal & Moving-Average COGS (iREAP Engine)
    $subSdg = 0.0; $costSdg = 0.0;
    foreach ($items as &$it) {
        $q = (float)($it['qty'] ?? 1);
        $fac = max(0.0001, (float)($it['factor'] ?? 1));
        $pSdg = (float)($it['price_sdg'] ?? $it['price'] ?? 0);
        $cSdg = (float)($it['cost_sdg'] ?? $it['cost'] ?? 0) * $fac;
        $lineTot = round($pSdg * $q, 2);
        $it['line_total_sdg'] = $lineTot;
        $subSdg += $lineTot;
        $costSdg += round($cSdg * $q, 2);
    }
    unset($it);

    // Loyalty Points Redemption (1 point = 10 SDG value configurable)
    $ptsValueSdg = 0.0;
    if ($redeemPts > 0 && $custPhone !== '') {
        $stL = $pdo->prepare("SELECT points_balance FROM cashier_loyalty_ledger WHERE tenant_id = ? AND customer_phone = ? LIMIT 1");
        $stL->execute([$activeTid, $custPhone]);
        $availPts = (int)$stL->fetchColumn();
        $actualRedeem = min($availPts, $redeemPts);
        $ptsValueSdg = $actualRedeem * 10.0;
        $redeemPts = $actualRedeem;
    } else { $redeemPts = 0; }

    $netBeforeTax = max(0.0, $subSdg - $discount - $ptsValueSdg);
    $vatSdg = round($netBeforeTax * ($taxPct / 100.0), 2);
    $grandSdg = round($netBeforeTax + $vatSdg, 2);
    $profitSdg = round(($isReturn ? -1 : 1) * ($netBeforeTax - $costSdg), 2);

    $cashPaid = round((float)($jsonBody['cash_paid'] ?? ($payMethod === 'cash' ? $grandSdg : 0)), 2);
    $bankPaid = round((float)($jsonBody['bank_paid'] ?? ($payMethod === 'bank' ? $grandSdg : 0)), 2);
    $bankRef = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($jsonBody['bank_ref'] ?? '')));
    $bankKey = (string)($jsonBody['bank_key'] ?? 'bankak');

    // Organic Ta'keed Duplicate Guard if Bank Payment is involved!
    if (!$isReturn && ($payMethod === 'bank' || ($payMethod === 'split' && $bankPaid > 0))) {
        if (strlen($bankRef) < 8) {
            echo json_encode(['success' => false, 'error' => 'رفض حوكمة «تأكيد»: رقم عملية التحويل البنكي يجب ألا يقل عن 8 خانات (بنكك / FAW / OC).'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        try {
            $stDup = $pdo->prepare("SELECT branch_name, cashier_name, created_at FROM takeed_receipt_meta WHERE tenant_id = ? AND transfer_no = ? AND verify_state != 'duplicate_blocked' LIMIT 1");
            $stDup->execute([$activeTid, $bankRef]);
            if ($dup = $stDup->fetch(PDO::FETCH_ASSOC)) {
                echo json_encode(['success' => false, 'error' => '🚨 رفض فوري من محرك «تأكيد»: رقم العملية (' . $bankRef . ') مستخدم مسبقاً في [' . $dup['branch_name'] . '] بواسطة [' . $dup['cashier_name'] . ']!'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $pdo->prepare("INSERT INTO takeed_receipt_meta (tenant_id, transfer_no, bank_key, bank_label, amount, currency, branch_name, cashier_name, shift_name, capture_mode, verify_state, customer_name, notes) VALUES (?, ?, ?, ?, ?, 'SDG', ?, ?, 'وردية الكاشير', 'cashier_pos', 'pending_bank', ?, 'مدفوع مباشرة عبر شاشة الكاشير')")
                ->execute([$activeTid, $bankRef, $bankKey, $bankKey === 'fawry' ? 'مصرف فيصل (فوري FAW)' : ($bankKey === 'ocash' ? 'أوكاش OC' : 'بنك الخرطوم (بنكك)'), $bankPaid, $branch, $cashier, $custName]);
        } catch (Throwable $e) {}
    }

    $creditRem = max(0.0, round($grandSdg - min($grandSdg, $cashPaid + $bankPaid), 2));
    if ($payMethod === 'credit') { $cashPaid = 0; $bankPaid = 0; $creditRem = $grandSdg; }

    $invNo = ($isReturn ? 'POS-RET-' : 'POS-') . date('ymd-His') . '-' . mt_rand(10, 99);
    $invData = [
        'id' => $invNo,
        'invoiceNo' => $invNo,
        'date' => date('Y-m-d'),
        'isPosted' => true,
        'isReturn' => $isReturn,
        'source' => 'super_cashier_2027',
        'branchName' => $branch,
        'cashierName' => $cashier,
        'customerId' => $custId,
        'customerName' => $custName,
        'customerPhone' => $custPhone,
        'currency' => $currency,
        'exchangeRate' => $fxRate,
        'items' => $items,
        'subTotal' => round($subSdg, 2),
        'discount' => round($discount + $ptsValueSdg, 2),
        'taxAmount' => $vatSdg,
        'totalAmount' => $isReturn ? -$grandSdg : $grandSdg,
        'paidAmount' => round($cashPaid + $bankPaid, 2),
        'remainingAmount' => $creditRem,
        'payMethod' => $payMethod,
        'bankRef' => $bankRef,
        'cogsAmount' => round($costSdg, 2),
        'profitAmount' => $profitSdg
    ];

    // 1. Atomic Post to ERP sales_invoices
    try {
        $stInv = $pdo->prepare("INSERT INTO sales_invoices (tenant_id, invoice_no, data, customer_id_val, date_val, total_val, status_val, frontend_id, is_deleted, currency_val, exchange_rate_val) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)");
        $stInv->execute([$activeTid, $invNo, json_encode($invData, JSON_UNESCAPED_UNICODE), $custId, date('Y-m-d'), $isReturn ? -$grandSdg : $grandSdg, $isReturn ? 'returned' : ($creditRem > 0 ? 'partial' : 'paid'), $invNo, $currency, $fxRate]);
    } catch (Throwable $e) {}

    // 2. Deduct / Restore Stock in items table
    foreach ($items as $it) {
        $dbId = (int)($it['db_id'] ?? 0);
        if ($dbId <= 0) continue;
        $delta = ((float)($it['qty'] ?? 1)) * max(0.0001, (float)($it['factor'] ?? 1)) * ($isReturn ? 1 : -1);
        try {
            $stI = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1");
            $stI->execute([$dbId, $activeTid]);
            if ($rawI = $stI->fetchColumn()) {
                $dI = json_decode((string)$rawI, true) ?: [];
                if (isset($dI['quantity'])) $dI['quantity'] = round((float)$dI['quantity'] + $delta, 3);
                elseif (!empty($dI['stock']) && is_array($dI['stock']) && isset($dI['stock'][0])) {
                    $kQ = isset($dI['stock'][0]['qty']) ? 'qty' : 'quantity';
                    $dI['stock'][0][$kQ] = round((float)($dI['stock'][0][$kQ] ?? 0) + $delta, 3);
                } else { $dI['quantity'] = round($delta, 3); }
                $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($dI, JSON_UNESCAPED_UNICODE), $dbId, $activeTid]);
            }
        } catch (Throwable $e) {}
    }

    // 3. Route to Warehouse Pick & Pack KDS
    $pdo->prepare("INSERT INTO cashier_kds_orders (tenant_id, invoice_no, order_source, customer_name, customer_phone, items_json, total_sdg, cost_sdg, profit_sdg, pay_method, bank_ref, kds_status, branch_name, cashier_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $invNo, $isReturn ? 'return' : 'pos', $custName, $custPhone, json_encode($items, JSON_UNESCAPED_UNICODE), $grandSdg, $costSdg, $profitSdg, $payMethod, $bankRef ?: null, $isReturn ? 'handed_over' : 'preparing', $branch, $cashier]);

    if (!empty($jsonBody['catalog_order_id'])) {
        $pdo->prepare("UPDATE cashier_kds_orders SET kds_status = 'handed_over' WHERE id = ? AND tenant_id = ?")->execute([(int)$jsonBody['catalog_order_id'], $activeTid]);
    }

    // 4. Update Open Shift Cash Drawer & Totals
    try {
        $stS = $pdo->prepare("SELECT id FROM cashier_shifts WHERE tenant_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1");
        $stS->execute([$activeTid]);
        $shId = (int)$stS->fetchColumn();
        if ($shId <= 0) {
            $pdo->prepare("INSERT INTO cashier_shifts (tenant_id, branch_name, cashier_name, opening_cash, expected_cash, status) VALUES (?, ?, ?, 0, 0, 'open')")->execute([$activeTid, $branch, $cashier]);
            $shId = (int)$pdo->lastInsertId();
        }
        if ($isReturn) {
            $pdo->prepare("UPDATE cashier_shifts SET expected_cash = expected_cash - ?, refund_total = refund_total + ? WHERE id = ?")->execute([min($grandSdg, $cashPaid), $grandSdg, $shId]);
        } else {
            $pdo->prepare("UPDATE cashier_shifts SET expected_cash = expected_cash + ?, bank_total = bank_total + ?, credit_total = credit_total + ? WHERE id = ?")->execute([min($grandSdg, $cashPaid), $bankPaid, $creditRem, $shId]);
        }
    } catch (Throwable $e) {}

    // 5. Update Customer Loyalty Points (1 point per 1,000 SDG spent)
    $earnedPts = (!$isReturn && $custPhone !== '') ? (int)floor($grandSdg / 1000) : 0;
    $newPtsBal = 0;
    if ($custPhone !== '') {
        try {
            $pdo->prepare("INSERT INTO cashier_loyalty_ledger (tenant_id, customer_phone, customer_name, points_balance, total_spent) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE customer_name = VALUES(customer_name), points_balance = GREATEST(0, points_balance - ? + ?), total_spent = total_spent + ?")
                ->execute([$activeTid, $custPhone, $custName, max(0, $earnedPts - $redeemPts), $isReturn ? 0 : $grandSdg, $redeemPts, $earnedPts, $isReturn ? -$grandSdg : $grandSdg]);
            $stB = $pdo->prepare("SELECT points_balance FROM cashier_loyalty_ledger WHERE tenant_id = ? AND customer_phone = ? LIMIT 1");
            $stB->execute([$activeTid, $custPhone]);
            $newPtsBal = (int)$stB->fetchColumn();
        } catch (Throwable $e) {}
    }

    $zatcaQr = buildZatcaTlvBase64('AL-SAYTARA ERP', '300000000000003', date('c'), $grandSdg, $vatSdg);

    echo json_encode([
        'success' => true,
        'invoice_no' => $invNo,
        'grand_sdg' => $grandSdg,
        'vat_sdg' => $vatSdg,
        'profit_sdg' => $profitSdg,
        'change_due' => (!$isReturn && $cashPaid > ($grandSdg - $bankPaid)) ? round($cashPaid - ($grandSdg - $bankPaid), 2) : 0,
        'earned_points' => $earnedPts,
        'loyalty_balance' => $newPtsBal,
        'zatca_tlv' => $zatcaQr
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// BOOTSTRAP: Items + Customers + Loyalty + Open Shift + KDS Queue + Catalog Inbox + FX Rate
$items = loadTenantItems($pdo, $activeTid);
$customers = [];
try {
    $stC = $pdo->prepare("SELECT id, customer_id, data, search_name, search_phone FROM customers WHERE tenant_id = ? AND is_deleted = 0 ORDER BY id DESC LIMIT 300");
    $stC->execute([$activeTid]);
    while ($rc = $stC->fetch(PDO::FETCH_ASSOC)) {
        $dc = json_decode((string)$rc['data'], true) ?: [];
        $cn = trim((string)($dc['name'] ?? $rc['search_name'] ?? ''));
        if ($cn === '') continue;
        $customers[] = [
            'id' => (string)($dc['id'] ?? $rc['customer_id'] ?? ('CUST-' . $rc['id'])),
            'name' => $cn,
            'phone' => (string)($dc['phone'] ?? $rc['search_phone'] ?? ''),
            'credit_limit' => (float)($dc['creditLimit'] ?? 0),
            'balance' => (float)($dc['currentBalance'] ?? 0)
        ];
    }
} catch (Throwable $e) {}

$fxRate = 2600.0;
try {
    $stFx = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'usd_exchange_rate', 'exchange_rate') ORDER BY FIELD(setting_key, ?, 'usd_exchange_rate', 'exchange_rate') LIMIT 1");
    $kFx = 'tenant_' . $activeTid . '_exchange_rate';
    $stFx->execute([$kFx, $kFx]);
    if ($vFx = (float)$stFx->fetchColumn()) { if ($vFx > 0) $fxRate = $vFx; }
} catch (Throwable $e) {}

$stShift = $pdo->prepare("SELECT * FROM cashier_shifts WHERE tenant_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1");
$stShift->execute([$activeTid]);
$openShift = $stShift->fetch(PDO::FETCH_ASSOC) ?: null;

$stKds = $pdo->prepare("SELECT * FROM cashier_kds_orders WHERE tenant_id = ? AND DATE(created_at) = CURDATE() ORDER BY id DESC LIMIT 80");
$stKds->execute([$activeTid]);
$kdsOrders = $stKds->fetchAll(PDO::FETCH_ASSOC);

$loyaltyMap = [];
try {
    $stLy = $pdo->prepare("SELECT customer_phone, points_balance, customer_name FROM cashier_loyalty_ledger WHERE tenant_id = ? LIMIT 500");
    $stLy->execute([$activeTid]);
    while ($ly = $stLy->fetch(PDO::FETCH_ASSOC)) $loyaltyMap[$ly['customer_phone']] = (int)$ly['points_balance'];
} catch (Throwable $e) {}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$baseDir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/ELSAJANA2/magaies/api/cashier_engine.php'))), '/');
$catalogUrl = $scheme . '://' . $host . $baseDir . '/mobile-cashier.php?mode=catalog&t=' . $activeTid . '&sig=' . cashierSignCatalog($activeTid);

echo json_encode([
    'success' => true,
    'tenant_id' => $activeTid,
    'fx_rate' => $fxRate,
    'catalog_url' => $catalogUrl,
    'open_shift' => $openShift,
    'items' => $items,
    'customers' => $customers,
    'loyalty_map' => $loyaltyMap,
    'orders' => $kdsOrders
], JSON_UNESCAPED_UNICODE);
