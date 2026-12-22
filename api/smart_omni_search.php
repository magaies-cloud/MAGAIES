<?php
@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../db_bridge.php';

$pdo = function_exists('getDBConnection') ? getDBConnection() : ($pdo ?? null);
if (!$pdo) {
    echo json_encode(['success' => false, 'results' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$tid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, null) : 0;
if ($tid <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized', 'results' => []], JSON_UNESCAPED_UNICODE);
    exit;
}
if (session_status() === PHP_SESSION_ACTIVE) @session_write_close();

$q = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($q, 'UTF-8') < 1) {
    echo json_encode(['success' => true, 'results' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

function _normArSearch($s) {
    $s = mb_strtolower(trim((string)$s), 'UTF-8');
    $arNums = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
    $enNums = ['0','1','2','3','4','5','6','7','8','9'];
    $s = str_replace($arNums, $enNums, $s);
    $s = str_replace(['أ','إ','آ','ٱ'], 'ا', $s);
    $s = str_replace(['ة'], 'ه', $s);
    $s = str_replace(['ى'], 'ي', $s);
    return $s;
}

$qNorm = _normArSearch($q);
$qDigits = preg_replace('/\D+/', '', $qNorm);
$results = [];

// 1. Inbound Bankak & Bank Notifications (إشعارات بنكك والتحويلات البنكية)
try {
    $like = '%' . $q . '%';
    $likeNorm = '%' . ($qDigits !== '' ? $qDigits : $qNorm) . '%';
    $st = $pdo->prepare("SELECT id, customer_name, customer_phone, bank_name, bank_code, transfer_no, receipt_date, amount, currency, status, voucher_no, source, receipt_image, notes, created_at
        FROM inbound_bank_receipts
        WHERE tenant_id = ? AND (transfer_no LIKE ? OR voucher_no LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ? OR CAST(amount AS CHAR) LIKE ? OR notes LIKE ?)
        ORDER BY id DESC LIMIT 12");
    $st->execute([(string)$tid, $likeNorm, $like, $like, $likeNorm, $likeNorm, $like]);
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $stMap = ['verified' => 'معتمد ومطابق ✓', 'reconciled' => 'مرحّل لحساب العميل ✓', 'duplicate_rejected' => 'مكرر / مرفوض ⚠', 'pending' => 'قيد المراجعة ⏳'];
        $results[] = [
            'kind' => 'bank_notice',
            'badge' => '🏦 إشعار بنكي',
            'color' => '#34d399',
            'title' => 'إشعار ' . ($r['bank_name'] ?: 'بنكك') . ' رقم: ' . ($r['transfer_no'] ?: ('#' . $r['id'])),
            'subtitle' => 'المرسل منه: ' . ($r['customer_name'] ?: 'غير محدد') . ($r['customer_phone'] ? ' (' . $r['customer_phone'] . ')' : '') . ' ← المرسل إليه: ' . ($r['bank_name'] ?: 'حساب المنشأة'),
            'amount' => number_format((float)$r['amount'], 0) . ' ' . ($r['currency'] ?: 'ج.س'),
            'date' => $r['receipt_date'] ?: substr((string)$r['created_at'], 0, 16),
            'status' => $stMap[$r['status'] ?? 'pending'] ?? ($r['status'] ?? ''),
            'url' => 'vouchers-hub.php?open_platform=1&action=inspect_receipt&receipt_id=' . rawurlencode((string)$r['id']) . '&search=' . rawurlencode((string)($r['transfer_no'] ?: $r['id'])),
            'meta' => [
                'رقم العملية / الإشعار' => $r['transfer_no'] ?: ('#' . $r['id']),
                'الحساب المرسل منه' => ($r['customer_name'] ?: '—') . ($r['customer_phone'] ? ' • هاتف: ' . $r['customer_phone'] : ''),
                'الحساب المرسل إليه' => ($r['bank_name'] ?: 'بنك الخرطوم (بنكك)') . ($r['bank_code'] ? ' (كود ' . $r['bank_code'] . ')' : ''),
                'المبلغ' => number_format((float)$r['amount'], 0) . ' ' . ($r['currency'] ?: 'ج.س'),
                'تاريخ الإشعار' => $r['receipt_date'] ?: (string)$r['created_at'],
                'رقم السند المرتبط' => $r['voucher_no'] ?: 'لم يُرحّل بعد',
                'الحالة الرقابية' => $stMap[$r['status'] ?? 'pending'] ?? 'قيد الفحص',
                'المصدر والملاحظات' => ($r['source'] ?: 'واتساب') . ($r['notes'] ? ' — ' . $r['notes'] : '')
            ],
            'image' => $r['receipt_image'] ?: ''
        ];
    }
} catch (Throwable $e) {}

// 2. Server-Synced Tenant Collections (Sales, Purchases, Vouchers, Checks, Parties, Items)
$colDefs = [
    ['key' => 'erp_sales_invoices_v1', 'badge' => '🛒 فاتورة مبيعات', 'color' => '#38bdf8', 'url' => 'direct-sales.php', 'pfx' => ''],
    ['key' => 'erp_purchase_invoices_v1', 'badge' => '🛍️ فاتورة مشتريات', 'color' => '#f59e0b', 'url' => 'purchase.php', 'pfx' => ''],
    ['key' => 'erp_receipts_v1', 'badge' => '📥 سند قبض', 'color' => '#10b981', 'url' => 'vouchers-hub.php', 'pfx' => ''],
    ['key' => 'erp_payments_v1', 'badge' => '📤 سند صرف', 'color' => '#f43f5e', 'url' => 'vouchers-hub.php', 'pfx' => ''],
    ['key' => 'erp_checks_v1', 'badge' => '🧾 شيك مصرفي', 'color' => '#eab308', 'url' => 'checks-cycle.php', 'pfx' => ''],
    ['key' => 'erp_customers_v1', 'badge' => '👤 عميل', 'color' => '#60a5fa', 'url' => 'account-statement.php', 'pfx' => 'cust-'],
    ['key' => 'erp_suppliers_v1', 'badge' => '🚚 مورد', 'color' => '#fb923c', 'url' => 'account-statement.php', 'pfx' => 'supp-'],
    ['key' => 'erp_items_v1', 'badge' => '📦 صنف مخزني', 'color' => '#a78bfa', 'url' => 'item-ledger.php', 'pfx' => '']
];
try {
    $keys = array_map(function($c) use ($tid) { return 'tenant_' . $tid . '_' . $c['key']; }, $colDefs);
    $ph = implode(',', array_fill(0, count($keys), '?'));
    $stC = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN ($ph)");
    $stC->execute($keys);
    $rawMap = [];
    while ($rc = $stC->fetch(PDO::FETCH_ASSOC)) $rawMap[$rc['setting_key']] = $rc['setting_value'];

    foreach ($colDefs as $cd) {
        $fullK = 'tenant_' . $tid . '_' . $cd['key'];
        if (empty($rawMap[$fullK])) continue;
        $arr = json_decode($rawMap[$fullK], true);
        if (!is_array($arr)) continue;
        $cnt = 0;
        foreach ($arr as $row) {
            if (!is_array($row) || !empty($row['deleted']) || !empty($row['isDeleted'])) continue;
            $ref = (string)($row['invoiceNo'] ?? $row['voucherNo'] ?? $row['checkNo'] ?? $row['transferNo'] ?? $row['referenceNo'] ?? $row['code'] ?? $row['barcode'] ?? $row['id'] ?? '');
            $name = (string)($row['customerName'] ?? $row['supplierName'] ?? $row['partyName'] ?? $row['accountName'] ?? $row['name'] ?? '');
            $phone = (string)($row['phone'] ?? $row['mobile'] ?? '');
            $notes = (string)($row['notes'] ?? $row['description'] ?? $row['bankName'] ?? '');
            $amtRaw = (float)($row['grandTotal'] ?? $row['totalAmount'] ?? $row['total'] ?? $row['amount'] ?? $row['currentBalance'] ?? $row['balance'] ?? $row['sellPrice'] ?? 0);
            $dt = (string)($row['date'] ?? $row['invoiceDate'] ?? $row['dueDate'] ?? $row['createdAt'] ?? '');
            $hay = _normArSearch($ref . ' ' . $name . ' ' . $phone . ' ' . $notes . ' ' . (string)round($amtRaw));
            if (mb_strpos($hay, $qNorm, 0, 'UTF-8') === false && ($qDigits === '' || strpos(preg_replace('/\D+/', '', $hay), $qDigits) === false)) continue;
            $cur = (string)($row['currency'] ?? 'ج.س');
            $fromTo = ($row['safeName'] ?? $row['bankName'] ?? $row['warehouseName'] ?? '');
            $rowId = (string)($row['id'] ?? '');
            $deepUrl = $cd['url'];
            if (!empty($cd['pfx']) && $rowId !== '') {
                $deepUrl .= '?account=' . rawurlencode($cd['pfx'] . $rowId) . '&partner=' . rawurlencode($name ?: $ref);
            } elseif ($cd['key'] === 'erp_items_v1') {
                $deepUrl .= '?item=' . rawurlencode($rowId ?: ($ref ?: $name));
            } elseif ($cd['key'] === 'erp_sales_invoices_v1' || $cd['key'] === 'erp_purchase_invoices_v1') {
                $deepUrl .= '?id=' . rawurlencode($rowId ?: ((string)($row['invoiceNo'] ?? $ref)));
            } elseif ($ref !== '' || $name !== '') {
                $deepUrl .= '?search=' . rawurlencode($ref ?: $name);
            }
            $results[] = [
                'kind' => $cd['key'],
                'badge' => $cd['badge'],
                'color' => $cd['color'],
                'title' => ($ref !== '' ? '#' . $ref . ' — ' : '') . ($name !== '' ? $name : $cd['badge']),
                'subtitle' => trim(($fromTo ? 'الحساب/المخزن: ' . $fromTo . ' • ' : '') . ($notes ?: ($phone ? 'هاتف: ' . $phone : ''))),
                'amount' => number_format($amtRaw, 0) . ' ' . ($cur === 'USD' ? '$' : 'ج.س'),
                'date' => substr($dt, 0, 16),
                'status' => (string)($row['paymentType'] ?? $row['status'] ?? ''),
                'url' => $deepUrl,
                'ledgerId' => (!empty($cd['pfx']) && $rowId !== '') ? ($cd['pfx'] . $rowId) : '',
                'ledgerName' => $name,
                'meta' => [
                    'النوع' => $cd['badge'],
                    'الرقم المرجعي' => $ref ?: '—',
                    'الطرف / الاسم' => $name ?: '—',
                    'الحساب / المخزن / البنك' => $fromTo ?: '—',
                    'القيمة / الرصيد' => number_format($amtRaw, 0) . ' ' . ($cur === 'USD' ? '$' : 'ج.س'),
                    'التاريخ' => $dt ?: '—',
                    'البيان / التفاصيل' => $notes ?: ($phone ?: '—')
                ]
            ];
            if (++$cnt >= 5 || count($results) >= 28) break;
        }
    }
} catch (Throwable $e) {}

// 3. Forensic Audit Log (السجل الرقابي الشامل)
try {
    $stA = $pdo->prepare("SELECT id, data, created_at FROM audit_logs WHERE tenant_id = ? AND data LIKE ? ORDER BY id DESC LIMIT 8");
    $stA->execute([$tid, '%' . $q . '%']);
    while ($ra = $stA->fetch(PDO::FETCH_ASSOC)) {
        $d = json_decode($ra['data'] ?? '{}', true) ?: [];
        $act = (string)($d['action'] ?? $d['type'] ?? 'عملية رقابية');
        $scr = (string)($d['screen'] ?? $d['module'] ?? 'النظام');
        $usr = (string)($d['user'] ?? $d['userName'] ?? $d['actor'] ?? 'مستخدم');
        $det = (string)($d['details'] ?? $d['description'] ?? $d['summary'] ?? $d['ref'] ?? '');
        $results[] = [
            'kind' => 'audit_log',
            'badge' => '🛡️ السجل الرقابي',
            'color' => '#fde047',
            'title' => $act . ' — ' . $scr,
            'subtitle' => 'بواسطة: ' . $usr . ($det ? ' • ' . mb_substr($det, 0, 70, 'UTF-8') : ''),
            'amount' => isset($d['amount']) ? number_format((float)$d['amount'], 0) : ('#' . $ra['id']),
            'date' => (string)$ra['created_at'],
            'status' => 'موثق رقابياً ✓',
            'url' => 'audit-log.php?tab=forensics&doc=' . rawurlencode($q) . '&search=' . rawurlencode($q),
            'meta' => [
                'رقم القيد الرقابي' => '#' . $ra['id'],
                'نوع الإجراء' => $act,
                'الشاشة / القسم' => $scr,
                'المنفّذ' => $usr,
                'التوقيت الدقيق' => (string)$ra['created_at'],
                'التفاصيل الكاملة' => $det ?: json_encode($d, JSON_UNESCAPED_UNICODE)
            ]
        ];
    }
} catch (Throwable $e) {}

echo json_encode(['success' => true, 'results' => array_slice($results, 0, 30)], JSON_UNESCAPED_UNICODE);
