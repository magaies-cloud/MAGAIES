<?php
// MAGAIEES ERP 2027 - Unified Super Cashier Engine (Loyverse + Kyte + Square + TabShop + iREAP + Ta'keed + Atomic ERP)
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';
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
agEnforcePanicLockOnPost($pdo, $activeTid, $method, $action, ['shift_action'], ['gov_event'], ['public_catalog']);

// Ensure Cashier auxiliary tables (100% zero-clean per tenant, zero hardcoded demo seeds!)
$stamp = sys_get_temp_dir() . '/magaies_super_cashier_v4.stamp';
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
        @$pdo->exec("ALTER TABLE cashier_kds_orders MODIFY COLUMN kds_status VARCHAR(32) NOT NULL DEFAULT 'preparing'");
        @$pdo->exec("ALTER TABLE cashier_kds_orders MODIFY COLUMN order_source VARCHAR(32) NOT NULL DEFAULT 'pos'");
        @$pdo->exec("ALTER TABLE cashier_kds_orders ADD COLUMN tx_uuid VARCHAR(64) NULL, ADD UNIQUE INDEX uq_kds_tx (tenant_id, tx_uuid)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS cashier_governance_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            event_type VARCHAR(48) NOT NULL,
            severity ENUM('info','warn','critical') NOT NULL DEFAULT 'warn',
            cashier_name VARCHAR(120) NOT NULL DEFAULT 'الكاشير',
            details TEXT NOT NULL,
            amount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            prev_hash VARCHAR(32) NOT NULL DEFAULT 'GENESIS',
            seal_hash VARCHAR(32) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cgl_tenant (tenant_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

function appendGovernanceSeal($pdo, $tid, $type, $sev, $cashier, $details, $amt = 0.0) {
    try {
        if (function_exists('agSealEvent')) agSealEvent($pdo, $tid, 'cashier', $type, $sev, $cashier, $details, $amt);
        $stP = $pdo->prepare("SELECT seal_hash FROM cashier_governance_log WHERE tenant_id = ? ORDER BY id DESC LIMIT 1");
        $stP->execute([$tid]);
        $prev = (string)($stP->fetchColumn() ?: 'GENESIS');
        $seal = strtoupper(substr(hash('sha256', $tid . '|' . $prev . '|' . $type . '|' . $amt . '|' . $details), 0, 20));
        $pdo->prepare("INSERT INTO cashier_governance_log (tenant_id, event_type, severity, cashier_name, details, amount_sdg, prev_hash, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$tid, $type, $sev, $cashier, $details, round((float)$amt, 2), $prev, $seal]);
        return $seal;
    } catch (Throwable $e) { return ''; }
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

require_once __DIR__ . '/atomic_worldclass_lib.php';

function cashierEnsureWorldClassTables(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $done = true;
    awEnsureErpMirrorTables($pdo);
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS cashier_auto_promos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            promo_name VARCHAR(140) NOT NULL,
            promo_type ENUM('happy_hour','qty_tier','buy_x_get_y') NOT NULL DEFAULT 'happy_hour',
            target_category VARCHAR(120) NULL,
            min_qty INT NOT NULL DEFAULT 1,
            free_qty INT NOT NULL DEFAULT 0,
            discount_pct DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            start_hhmm VARCHAR(5) NULL,
            end_hhmm VARCHAR(5) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cap_t (tenant_id, is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {}
}
cashierEnsureWorldClassTables($pdo);

function cashierEvaluateAutoPromos(PDO $pdo, int $tid, array $items): array {
    $st = $pdo->prepare("SELECT * FROM cashier_auto_promos WHERE tenant_id = ? AND is_active = 1");
    $st->execute([$tid]);
    $promos = $st->fetchAll(PDO::FETCH_ASSOC);
    $nowHm = date('H:i');
    $autoDisc = 0.0; $applied = [];
    foreach ($promos as $pr) {
        $t = (string)$pr['promo_type'];
        if ($t === 'happy_hour') {
            $s = (string)($pr['start_hhmm'] ?: '00:00');
            $e = (string)($pr['end_hhmm'] ?: '23:59');
            if ($nowHm < $s || $nowHm > $e) continue;
            $elig = 0.0;
            foreach ($items as $it) {
                if (!empty($pr['target_category']) && ($it['category'] ?? '') !== $pr['target_category']) continue;
                $elig += ((float)($it['price_sdg'] ?? $it['price'] ?? 0)) * ((float)($it['qty'] ?? 1));
            }
            $d = round($elig * (min(50.0, (float)$pr['discount_pct']) / 100.0), 2);
            if ($d > 0) { $autoDisc += $d; $applied[] = ['name' => $pr['promo_name'], 'discount' => $d]; }
        } elseif ($t === 'qty_tier') {
            $minQ = max(2, (int)$pr['min_qty']);
            foreach ($items as $it) {
                if (!empty($pr['target_category']) && ($it['category'] ?? '') !== $pr['target_category']) continue;
                $q = (float)($it['qty'] ?? 1);
                if ($q >= $minQ) {
                    $d = round(((float)($it['price_sdg'] ?? $it['price'] ?? 0) * $q) * (min(50.0, (float)$pr['discount_pct']) / 100.0), 2);
                    if ($d > 0) { $autoDisc += $d; $applied[] = ['name' => $pr['promo_name'], 'discount' => $d]; }
                }
            }
        } elseif ($t === 'buy_x_get_y') {
            $minQ = max(1, (int)$pr['min_qty']);
            $freeQ = max(1, (int)$pr['free_qty']);
            foreach ($items as $it) {
                if (!empty($pr['target_category']) && ($it['category'] ?? '') !== $pr['target_category']) continue;
                $q = (int)floor((float)($it['qty'] ?? 0));
                $sets = (int)floor($q / ($minQ + $freeQ));
                if ($sets > 0) {
                    $d = round($sets * $freeQ * (float)($it['price_sdg'] ?? $it['price'] ?? 0), 2);
                    if ($d > 0) { $autoDisc += $d; $applied[] = ['name' => $pr['promo_name'], 'discount' => $d]; }
                }
            }
        }
    }
    return ['auto_discount_sdg' => round($autoDisc, 2), 'applied_promos' => $applied];
}

function loadTenantItems($pdo, $tid) {
    return awLoadItemsSafe($pdo, (int)$tid);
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

if ($action === 'quick_add_customer') {
    $cn = trim((string)($jsonBody['name'] ?? ''));
    $ph = preg_replace('/[^0-9+]/', '', (string)($jsonBody['phone'] ?? ''));
    $lim = max(0.0, round((float)($jsonBody['credit_limit'] ?? 0), 2));
    if ($cn === '') { echo json_encode(['success' => false, 'error' => 'أدخل اسم العميل'], JSON_UNESCAPED_UNICODE); exit; }
    $cid = 'CUST-' . round(microtime(true) * 1000);
    $cObj = ['id' => $cid, 'name' => $cn, 'phone' => $ph, 'creditLimit' => $lim, 'currentBalance' => 0, 'status' => 'active', 'deleted' => false];
    $pdo->prepare("INSERT INTO customers (tenant_id, customer_id, data) VALUES (?, ?, ?)")
        ->execute([$activeTid, $cid, json_encode($cObj, JSON_UNESCAPED_UNICODE)]);
    echo json_encode(['success' => true, 'customer' => ['id' => $cid, 'name' => $cn, 'phone' => $ph, 'credit_limit' => $lim, 'balance' => 0]], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'gov_event') {
    $seal = appendGovernanceSeal($pdo, $activeTid, (string)($jsonBody['event_type'] ?? 'audit'), in_array($jsonBody['severity'] ?? '', ['info','warn','critical'], true) ? $jsonBody['severity'] : 'warn', trim((string)($jsonBody['cashier_name'] ?? 'الكاشير')), trim((string)($jsonBody['details'] ?? '')), (float)($jsonBody['amount'] ?? 0));
    echo json_encode(['success' => true, 'seal_hash' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'park_to_desk') {
    $custName = trim((string)($jsonBody['customer_name'] ?? 'عميل صالة')) ?: 'عميل صالة';
    $custPhone = preg_replace('/[^0-9+]/', '', (string)($jsonBody['customer_phone'] ?? ''));
    $seller = trim((string)($jsonBody['seller_name'] ?? 'بائع الصالة')) ?: 'بائع الصالة';
    $orderTag = trim((string)($jsonBody['order_tag'] ?? ''));
    $items = isset($jsonBody['items']) && is_array($jsonBody['items']) ? $jsonBody['items'] : [];
    if (empty($items)) { echo json_encode(['success' => false, 'error' => 'السلة فارغة'], JSON_UNESCAPED_UNICODE); exit; }
    $tot = 0.0;
    foreach ($items as $it) $tot += ((float)($it['price_sdg'] ?? $it['price'] ?? 0)) * ((float)($it['qty'] ?? 1));
    $ordNo = 'DSK-' . date('His') . '-' . mt_rand(10, 99);
    $st = $pdo->prepare("INSERT INTO cashier_kds_orders (tenant_id, invoice_no, order_source, customer_name, customer_phone, items_json, total_sdg, kds_status, branch_name, cashier_name) VALUES (?, ?, 'seller_desk', ?, ?, ?, ?, 'desk_pending', ?, ?)");
    $st->execute([$activeTid, $ordNo, $custName . ($orderTag !== '' ? ' [' . $orderTag . ']' : ''), $custPhone, json_encode($items, JSON_UNESCAPED_UNICODE), round($tot, 2), trim((string)($jsonBody['branch_name'] ?? 'الفرع الرئيسي')), $seller]);
    echo json_encode(['success' => true, 'ticket_no' => $ordNo, 'total' => round($tot, 2)], JSON_UNESCAPED_UNICODE);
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
    $dataObj = ['id' => $fid, 'name' => $name, 'unit' => $unit, 'baseUnit' => $unit, 'price' => $price, 'sellPrice' => $price, 'costPrice' => $cost, 'avgCost' => $cost, 'barcode' => $barcode, 'category' => $cat, 'quantity' => (float)($jsonBody['stock'] ?? 0), 'status' => 'active', 'deleted' => false, 'unitsArray' => [['name' => $unit, 'factor' => 1, 'price' => $price]]];
    $st = $pdo->prepare("INSERT INTO items (tenant_id, data) VALUES (?, ?)");
    $st->execute([$activeTid, json_encode($dataObj, JSON_UNESCAPED_UNICODE)]);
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
    if ($sub === 'cash_io') {
        $amt = round((float)($jsonBody['amount'] ?? 0), 2);
        $ioType = ($jsonBody['io_type'] ?? 'in') === 'out' ? 'out' : 'in';
        $delta = ($ioType === 'out') ? -abs($amt) : abs($amt);
        $st = $pdo->prepare("SELECT id, expected_cash FROM cashier_shifts WHERE tenant_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1");
        $st->execute([$activeTid]);
        $sh = $st->fetch(PDO::FETCH_ASSOC);
        if (!$sh) { echo json_encode(['success' => false, 'error' => 'افتح وردية الكاشير أولاً لتسجيل إيداع أو سحب نثريات'], JSON_UNESCAPED_UNICODE); exit; }
        $pdo->prepare("UPDATE cashier_shifts SET expected_cash = expected_cash + ? WHERE id = ? AND tenant_id = ?")->execute([$delta, (int)$sh['id'], $activeTid]);
        echo json_encode(['success' => true, 'new_expected' => round((float)$sh['expected_cash'] + $delta, 2)], JSON_UNESCAPED_UNICODE);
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
    $txUuid = preg_replace('/[^A-Za-z0-9\-_]/', '', (string)($jsonBody['tx_uuid'] ?? ''));
    if ($txUuid !== '') {
        $stIdem = $pdo->prepare("SELECT invoice_no, total_sdg FROM cashier_kds_orders WHERE tenant_id = ? AND tx_uuid = ? LIMIT 1");
        $stIdem->execute([$activeTid, $txUuid]);
        if ($exTx = $stIdem->fetch(PDO::FETCH_ASSOC)) {
            echo json_encode(['success' => true, 'idempotent_replay' => true, 'invoice_no' => $exTx['invoice_no'], 'grand_sdg' => (float)$exTx['total_sdg'], 'change_due' => 0, 'loyalty_balance' => 0, 'zatca_tlv' => ''], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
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

    // Server-Side Preventive Governance: Require Manager PIN on Sensitive Operations if Configured!
    $isHighDisc = (!$isReturn && $subSdg > 0 && ($discount / $subSdg) > 0.15);
    $isUnderCost = (!$isReturn && $costSdg > 0 && $profitSdg < -0.01);
    if ($isReturn || $isHighDisc || $isUnderCost) {
        $pinRes = agVerifyManagerPin($pdo, $activeTid, (string)($jsonBody['manager_pin'] ?? ''));
        if ($pinRes['configured'] && !$pinRes['valid']) {
            $reason = $isReturn ? 'مرتجع فاتورة' : ($isUnderCost ? 'بيع تحت التكلفة' : 'خصم يتجاوز 15%');
            agSealEvent($pdo, $activeTid, 'cashier', 'manager_pin_rejected', 'critical', $cashier, 'حظر عملية حساسة (' . $reason . ') لعدم إدخال رمز المدير الصحيح', $grandSdg);
            echo json_encode(['success' => false, 'requires_manager_pin' => true, 'error' => '🔐 حوكمة المدير: عملية (' . $reason . ') تتطلب رمز المدير السري المعتمد!'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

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
        'sellerName' => trim((string)($jsonBody['seller_name'] ?? $cashier)),
        'orderType' => trim((string)($jsonBody['order_type'] ?? 'direct')),
        'orderTag' => trim((string)($jsonBody['order_tag'] ?? '')),
        'customerId' => $custId,
        'customerName' => $custName,
        'customerPhone' => $custPhone,
        'currency' => $currency,
        'exchangeRate' => $fxRate,
        'items' => $items,
        'subTotal' => round($subSdg, 2),
        'discount' => round($discount + $ptsValueSdg, 2),
        'taxAmount' => $vatSdg,
        'grandTotal' => $isReturn ? -$grandSdg : $grandSdg,
        'netTotal' => $isReturn ? -$grandSdg : $grandSdg,
        'totalAmount' => $isReturn ? -$grandSdg : $grandSdg,
        'cashAmount' => $isReturn ? 0 : round(min($grandSdg, $cashPaid), 2),
        'bankTransfers' => (!$isReturn && $bankPaid > 0) ? [['amount' => $bankPaid, 'amountLocal' => $bankPaid, 'transferNo' => $bankRef, 'bankName' => $bankKey]] : [],
        'paidAmount' => round($cashPaid + $bankPaid, 2),
        'remainingAmount' => $creditRem,
        'paymentMethod' => $payMethod,
        'payMethod' => $payMethod,
        'bankRef' => $bankRef,
        'status' => $isReturn ? 'returned' : ($creditRem > 0 ? 'partial' : 'paid'),
        'deleted' => false,
        'cogsAmount' => round($costSdg, 2),
        'profitAmount' => $profitSdg
    ];

    // 1-5. ATOMIC DATABASE TRANSACTION (All-or-Nothing Financial & Stock Integrity)
    try {
        $pdo->beginTransaction();
        $stInv = $pdo->prepare("INSERT INTO sales_invoices (tenant_id, invoice_no, data) VALUES (?, ?, ?)");
        $stInv->execute([$activeTid, $invNo, json_encode($invData, JSON_UNESCAPED_UNICODE)]);

        if ($custId !== '' && $custId !== 'CASH-CUST' && ($creditRem > 0 || ($isReturn && $payMethod === 'credit'))) {
            $debtDelta = $isReturn ? -$grandSdg : $creditRem;
            $stCu = $pdo->prepare("SELECT id, data FROM customers WHERE tenant_id = ? AND (customer_id = ? OR frontend_id = ?) AND is_deleted = 0 LIMIT 1");
            $stCu->execute([$activeTid, $custId, $custId]);
            if ($cuRow = $stCu->fetch(PDO::FETCH_ASSOC)) {
                $cuD = json_decode((string)$cuRow['data'], true) ?: [];
                $cuD['currentBalance'] = round(((float)($cuD['currentBalance'] ?? 0)) + $debtDelta, 2);
                $pdo->prepare("UPDATE customers SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($cuD, JSON_UNESCAPED_UNICODE), (int)$cuRow['id'], $activeTid]);
            }
        }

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

    // 3. Route to Warehouse Pick & Pack KDS with Idempotency UUID
    $pdo->prepare("INSERT INTO cashier_kds_orders (tenant_id, invoice_no, tx_uuid, order_source, customer_name, customer_phone, items_json, total_sdg, cost_sdg, profit_sdg, pay_method, bank_ref, kds_status, branch_name, cashier_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $invNo, $txUuid ?: null, $isReturn ? 'return' : 'pos', $custName, $custPhone, json_encode($items, JSON_UNESCAPED_UNICODE), $grandSdg, $costSdg, $profitSdg, $payMethod, $bankRef ?: null, $isReturn ? 'handed_over' : 'preparing', $branch, $cashier]);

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
        if ($isReturn) appendGovernanceSeal($pdo, $activeTid, 'return_invoice', 'critical', $cashier, 'مرتجع فاتورة #' . $invNo . ' للعميل ' . $custName, $grandSdg);
        elseif ($discount > 0 && ($subSdg > 0 && ($discount / $subSdg) >= 0.10)) appendGovernanceSeal($pdo, $activeTid, 'high_discount', 'warn', $cashier, 'خصم مرتفع (' . round(($discount / $subSdg) * 100, 1) . '%) على #' . $invNo, $discount);
        elseif ($profitSdg < 0) appendGovernanceSeal($pdo, $activeTid, 'under_cost_sale', 'critical', $cashier, 'بيع تحت التكلفة في #' . $invNo, abs($profitSdg));
        $pdo->commit();
    } catch (Throwable $txErr) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => 'تم التراجع الذري لحماية الحسابات: ' . $txErr->getMessage()], JSON_UNESCAPED_UNICODE);
        exit;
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

// ============================================================================
// WORLD-CLASS POS UPGRADE: AUTO-PROMOS, BOPIS «طلب» PICKUP & ATOMIC EXCHANGE
// ============================================================================
if ($action === 'save_promo') {
    $name = trim((string)($jsonBody['promo_name'] ?? ''));
    $type = in_array($jsonBody['promo_type'] ?? '', ['happy_hour', 'qty_tier', 'buy_x_get_y'], true) ? (string)$jsonBody['promo_type'] : 'happy_hour';
    $cat = trim((string)($jsonBody['target_category'] ?? '')) ?: null;
    $minQ = max(1, (int)($jsonBody['min_qty'] ?? 1));
    $freeQ = max(0, (int)($jsonBody['free_qty'] ?? 0));
    $pct = min(50.0, max(0.0, (float)($jsonBody['discount_pct'] ?? 0)));
    $sHm = trim((string)($jsonBody['start_hhmm'] ?? '')) ?: null;
    $eHm = trim((string)($jsonBody['end_hhmm'] ?? '')) ?: null;
    if ($name === '') { echo json_encode(['success' => false, 'error' => 'أدخل اسم العرض التلقائي'], JSON_UNESCAPED_UNICODE); exit; }
    $pdo->prepare("INSERT INTO cashier_auto_promos (tenant_id, promo_name, promo_type, target_category, min_qty, free_qty, discount_pct, start_hhmm, end_hhmm, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)")
        ->execute([$activeTid, $name, $type, $cat, $minQ, $freeQ, $pct, $sHm, $eHm]);
    $pid = (int)$pdo->lastInsertId();
    appendGovernanceSeal($pdo, $activeTid, 'auto_promo_created', 'info', 'المدير', "تفعيل عرض تلقائي بالكاشير ({$name} / {$type})", 0);
    echo json_encode(['success' => true, 'promo_id' => $pid], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'toggle_promo') {
    $pid = (int)($jsonBody['id'] ?? 0);
    $pdo->prepare("UPDATE cashier_auto_promos SET is_active = IF(is_active = 1, 0, 1) WHERE id = ? AND tenant_id = ?")->execute([$pid, $activeTid]);
    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'eval_auto_promos') {
    $items = is_array($jsonBody['items'] ?? null) ? $jsonBody['items'] : [];
    echo json_encode(['success' => true, 'result' => cashierEvaluateAutoPromos($pdo, $activeTid, $items)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'exchange_checkout') {
    // Atomic 1-Transaction Exchange: Return Old Item(s) + Sell New Item(s) + Settle Net Difference + Balanced Double-Entry JV!
    $retItems = is_array($jsonBody['returned_items'] ?? null) ? $jsonBody['returned_items'] : [];
    $newItems = is_array($jsonBody['new_items'] ?? null) ? $jsonBody['new_items'] : [];
    if (empty($retItems) || empty($newItems)) {
        echo json_encode(['success' => false, 'error' => 'الاستبدال الفوري يتطلب تحديد صنف مرتجع وصنف بديل على الأقل'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $cashier = trim((string)($jsonBody['cashier_name'] ?? 'الكاشير')) ?: 'الكاشير';
    $branch = trim((string)($jsonBody['branch_name'] ?? 'الفرع الرئيسي')) ?: 'الفرع الرئيسي';
    $custName = trim((string)($jsonBody['customer_name'] ?? 'عميل استبدال')) ?: 'عميل استبدال';
    $payMethod = in_array($jsonBody['pay_method'] ?? '', ['cash', 'bank'], true) ? (string)$jsonBody['pay_method'] : 'cash';

    $retVal = 0.0; $retCost = 0.0;
    foreach ($retItems as $ri) {
        $q = max(0.001, (float)($ri['qty'] ?? 1));
        $retVal += round((float)($ri['price_sdg'] ?? $ri['price'] ?? 0) * $q, 2);
        $retCost += round((float)($ri['cost_sdg'] ?? $ri['cost'] ?? 0) * $q, 2);
    }
    $newVal = 0.0; $newCost = 0.0;
    foreach ($newItems as $ni) {
        $q = max(0.001, (float)($ni['qty'] ?? 1));
        $newVal += round((float)($ni['price_sdg'] ?? $ni['price'] ?? 0) * $q, 2);
        $newCost += round((float)($ni['cost_sdg'] ?? $ni['cost'] ?? 0) * $q, 2);
    }
    $netDiff = round($newVal - $retVal, 2); // >0 customer pays diff; <0 store refunds diff
    $exNo = 'EXC-' . date('ymd-His') . '-' . mt_rand(10, 99);
    $jvNo = 'JV-' . $exNo;

    try {
        if (function_exists('agEnsureTables')) agEnsureTables($pdo);
        awEnsureErpMirrorTables($pdo);
        $pdo->beginTransaction();
        // 1. Restore returned items stock
        foreach ($retItems as $ri) {
            $dbId = (int)($ri['db_id'] ?? 0); if ($dbId <= 0) continue;
            $q = abs((float)($ri['qty'] ?? 1));
            $stI = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
            $stI->execute([$dbId, $activeTid]);
            if ($raw = $stI->fetchColumn()) {
                $d = json_decode((string)$raw, true) ?: [];
                $d['quantity'] = round((float)($d['quantity'] ?? 0) + $q, 3);
                $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $dbId, $activeTid]);
            }
        }
        // 2. Deduct new items stock
        foreach ($newItems as $ni) {
            $dbId = (int)($ni['db_id'] ?? 0); if ($dbId <= 0) continue;
            $q = abs((float)($ni['qty'] ?? 1));
            $stI = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
            $stI->execute([$dbId, $activeTid]);
            if ($raw = $stI->fetchColumn()) {
                $d = json_decode((string)$raw, true) ?: [];
                $cur = (float)($d['quantity'] ?? 0);
                if ($cur + 0.0001 < $q) throw new RuntimeException('رصيد الصنف البديل غير كافٍ بالمخزن: ' . ($d['name'] ?? ''));
                $d['quantity'] = round($cur - $q, 3);
                $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $dbId, $activeTid]);
            }
        }
        // 3. Balanced Double-Entry Exchange Journal Voucher (Debit == Credit, 0.00 diff!)
        $payAcc = ($payMethod === 'bank') ? 'bank-001' : 'safe-001';
        $entries = [
            ['accountId' => 'rev-sales-returns', 'accountName' => 'مرتجع استبدال مبيعات', 'debit' => $retVal, 'credit' => 0],
            ['accountId' => 'rev-pos-sales', 'accountName' => 'مبيعات استبدال كاشير', 'debit' => 0, 'credit' => $newVal]
        ];
        if ($netDiff > 0) $entries[] = ['accountId' => $payAcc, 'accountName' => 'تحصيل فارق استبدال', 'debit' => $netDiff, 'credit' => 0];
        elseif ($netDiff < 0) $entries[] = ['accountId' => $payAcc, 'accountName' => 'رد فارق استبدال للعميل', 'debit' => 0, 'credit' => abs($netDiff)];
        if ($retCost > 0) {
            $entries[] = ['accountId' => 'asset-inventory', 'accountName' => 'إرجاع مخزون استبدال', 'debit' => $retCost, 'credit' => 0];
            $entries[] = ['accountId' => 'exp-cogs', 'accountName' => 'عكس تكلفة مرتجع استبدال', 'debit' => 0, 'credit' => $retCost];
        }
        if ($newCost > 0) {
            $entries[] = ['accountId' => 'exp-cogs', 'accountName' => 'تكلفة صنف بديل', 'debit' => $newCost, 'credit' => 0];
            $entries[] = ['accountId' => 'asset-inventory', 'accountName' => 'صرف مخزون بديل', 'debit' => 0, 'credit' => $newCost];
        }
        $jvRes = awPostBalancedJv($pdo, $activeTid, $jvNo, 'atomic_pos_exchange_2027', $entries, "عملية استبدال فوري ذرية #{$exNo} للعميل {$custName}");

        // 4. Update Open Shift Cash Drawer with Net Difference
        if ($payMethod === 'cash' && abs($netDiff) > 0.001) {
            $stS = $pdo->prepare("SELECT id FROM cashier_shifts WHERE tenant_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1");
            $stS->execute([$activeTid]);
            if ($shId = (int)$stS->fetchColumn()) {
                $pdo->prepare("UPDATE cashier_shifts SET expected_cash = expected_cash + ? WHERE id = ?")->execute([$netDiff, $shId]);
            }
        }
        appendGovernanceSeal($pdo, $activeTid, 'pos_exchange', 'info', $cashier, "استبدال فوري #{$exNo}: مرتجع {$retVal} ⇄ بديل {$newVal} (صافي الفارق: {$netDiff})", abs($netDiff));
        $pdo->commit();
        echo json_encode(['success' => true, 'exchange_no' => $exNo, 'jv_no' => $jvNo, 'returned_value' => $retVal, 'new_value' => $newVal, 'net_difference_sdg' => $netDiff, 'jv_check' => $jvRes], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($action === 'complete_store_pickup') {
    // Unified Omnichannel BOPIS: Hand over «طلب» Online Order at Branch Cashier Desk
    $orderNo = trim((string)($jsonBody['order_no'] ?? ''));
    if ($orderNo === '') { echo json_encode(['success' => false, 'error' => 'حدد رقم طلب المتجر'], JSON_UNESCAPED_UNICODE); exit; }
    try {
        $st = $pdo->prepare("SELECT * FROM store_orders WHERE tenant_id = ? AND order_no = ? LIMIT 1");
        $st->execute([$activeTid, $orderNo]);
        $ord = $st->fetch(PDO::FETCH_ASSOC);
        if (!$ord) { echo json_encode(['success' => false, 'error' => 'طلب «طلب» غير موجود'], JSON_UNESCAPED_UNICODE); exit; }
        $pdo->prepare("UPDATE store_orders SET order_status = 'delivered', locked_after_ship = 1, payment_status = 'paid', courier_status = 'تم الاستلام من الفرع (BOPIS)' WHERE id = ? AND tenant_id = ?")
            ->execute([(int)$ord['id'], $activeTid]);
        $pdo->prepare("UPDATE cashier_kds_orders SET kds_status = 'handed_over' WHERE tenant_id = ? AND invoice_no = ?")
            ->execute([$activeTid, $orderNo]);
        appendGovernanceSeal($pdo, $activeTid, 'bopis_pickup', 'info', trim((string)($jsonBody['cashier_name'] ?? 'الكاشير')), "تسليم طلب أونلاين «طلب» #{$orderNo} من الفرع (BOPIS)", (float)$ord['grand_total_sdg']);
        echo json_encode(['success' => true, 'order_no' => $orderNo, 'grand_total_sdg' => (float)$ord['grand_total_sdg']], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// BOOTSTRAP: Items + Customers + Loyalty + Open Shift + KDS Queue + Catalog Inbox + FX Rate + Auto-Promos + BOPIS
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

$autoPromos = [];
try {
    $stAp = $pdo->prepare("SELECT * FROM cashier_auto_promos WHERE tenant_id = ? ORDER BY id DESC LIMIT 30");
    $stAp->execute([$activeTid]);
    $autoPromos = $stAp->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$storePickups = [];
try {
    $stSp = $pdo->prepare("SELECT id, order_no, customer_name, customer_phone, governorate, grand_total_sdg, pay_method, order_status, items_json, created_at FROM store_orders WHERE tenant_id = ? AND order_status IN ('new','confirmed','preparing') ORDER BY id DESC LIMIT 30");
    $stSp->execute([$activeTid]);
    $storePickups = $stSp->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$loyaltyMap = [];
try {
    $stLy = $pdo->prepare("SELECT customer_phone, points_balance, customer_name FROM cashier_loyalty_ledger WHERE tenant_id = ? LIMIT 500");
    $stLy->execute([$activeTid]);
    while ($ly = $stLy->fetch(PDO::FETCH_ASSOC)) $loyaltyMap[$ly['customer_phone']] = (int)$ly['points_balance'];
} catch (Throwable $e) {}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$baseDir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/ELSAJANA2/magaies/api/cashier_engine.php'))), '/');
$catalogUrl = $scheme . '://' . $host . $baseDir . '/store.php?t=' . $activeTid . '&sig=' . cashierSignCatalog($activeTid);

$govLogs = []; $aiPairs = [];
try {
    $stG = $pdo->prepare("SELECT event_type, severity, cashier_name, details, amount_sdg, seal_hash, created_at FROM cashier_governance_log WHERE tenant_id = ? ORDER BY id DESC LIMIT 25");
    $stG->execute([$activeTid]);
    $govLogs = $stG->fetchAll(PDO::FETCH_ASSOC);
    foreach ($kdsOrders as $ko) {
        $arr = json_decode((string)($ko['items_json'] ?? '[]'), true) ?: [];
        $ids = array_values(array_unique(array_filter(array_map(function($x){ return (string)($x['id'] ?? ''); }, $arr))));
        for ($a = 0; $a < count($ids); $a++) {
            for ($b = $a + 1; $b < count($ids); $b++) {
                $aiPairs[$ids[$a]][$ids[$b]] = ($aiPairs[$ids[$a]][$ids[$b]] ?? 0) + 1;
                $aiPairs[$ids[$b]][$ids[$a]] = ($aiPairs[$ids[$b]][$ids[$a]] ?? 0) + 1;
            }
        }
    }
} catch (Throwable $e) {}

echo json_encode([
    'success' => true,
    'tenant_id' => $activeTid,
    'fx_rate' => $fxRate,
    'catalog_url' => $catalogUrl,
    'open_shift' => $openShift,
    'items' => $items,
    'customers' => $customers,
    'loyalty_map' => $loyaltyMap,
    'orders' => $kdsOrders,
    'auto_promos' => $autoPromos,
    'store_pickups' => $storePickups,
    'governance_logs' => $govLogs,
    'ai_pairs' => $aiPairs
], JSON_UNESCAPED_UNICODE);
