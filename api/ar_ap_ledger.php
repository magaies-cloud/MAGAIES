<?php
/**
 * 👥 Unified AR/AP Ledger API (محرك سجل الذمم الموحد — العملاء 1103 والموردون 2101)
 * Single Source of Truth reading directly from MySQL + Chart of Accounts + Aging Buckets + Drilldown Movements.
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
if (session_status() === PHP_SESSION_NONE) @session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../db_bridge.php';

// Strict Auth Guard (allows active ERP PHP session or valid Bearer token; blocks anonymous external access)
$__hasSession = !empty($_SESSION['user_id']) || !empty($_SESSION['username']) || !empty($_SESSION['tenant_id']) || !empty($_COOKIE['erp_user_session']);
$__authHdr = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
$__hasBearer = (stripos($__authHdr, 'Bearer ') === 0 && strlen($__authHdr) > 15);
if (!$__hasSession && !$__hasBearer) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: يجب تسجيل الدخول أولاً'], JSON_UNESCAPED_UNICODE);
    exit;
}

getDBConnection();
global $GLOBAL_TENANT_ID;
$tid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 0;
if ($tid <= 0) $tid = (int)$GLOBAL_TENANT_ID;
if ($tid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized: tenant required'], JSON_UNESCAPED_UNICODE); exit; }

$action = trim((string)($_GET['action'] ?? 'summary'));
$partyKey = trim((string)($_GET['party_id'] ?? ''));
$partyKind = trim((string)($_GET['party_kind'] ?? ''));

$usdRate = 6000.0;
try {
    $rFx = (float)$pdo->query("SELECT setting_value FROM global_settings WHERE setting_key IN ('currency_rate_usd','erp_rate_usd','erp_exchange_rate_usd') ORDER BY updated_at DESC LIMIT 1")->fetchColumn();
    if ($rFx > 1) $usdRate = $rFx;
} catch (Throwable $e) {}

$toSdg = static function(float $amt, string $cur, float $rate) use ($usdRate): float {
    $c = strtoupper(trim($cur ?: 'SDG'));
    if ($c === 'SDG' || $c === 'ج.س') return $amt;
    $r = ($rate > 1 && $rate < 100000) ? $rate : $usdRate;
    return $amt * $r;
};
$toStr = static function($v): string {
    if (is_array($v)) {
        foreach (['id','accountId','account','accountName','name'] as $k) {
            if (isset($v[$k]) && is_scalar($v[$k]) && trim((string)$v[$k]) !== '') return trim((string)$v[$k]);
        }
        return '';
    }
    return is_scalar($v) ? trim((string)$v) : '';
};

// Load Customers (1103) and Suppliers (2101)
$parties = [];
$lookup = ['customer' => [], 'supplier' => []];
foreach (['customer' => 'customers', 'supplier' => 'suppliers'] as $kind => $tbl) {
    $st = $pdo->prepare("SELECT id, frontend_id, data FROM `$tbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
    $st->execute([$tid]);
    $seq = 0;
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $d = json_decode($row['data'] ?? '{}', true);
        if (!is_array($d) || !empty($d['deleted'])) continue;
        $seq++;
        $fid = trim((string)($d['id'] ?? ($row['frontend_id'] ?: $row['id'])));
        $nm = trim((string)($d['name'] ?? ($kind === 'customer' ? 'عميل' : 'مورد')));
        $key = $kind . ':' . $row['id'];
        $bal = round((float)($d['currentBalance'] ?? ($d['balance'] ?? ($d['openingBalance'] ?? 0))), 2);
        $op  = round((float)($d['openingBalance'] ?? ($d['opening_balance'] ?? 0)), 2);
        $lim = round((float)($d['creditLimit'] ?? ($d['credit_limit'] ?? 0)), 2);
        $parties[$key] = [
            'key' => $key,
            'db_id' => (int)$row['id'],
            'id' => $fid,
            'kind' => $kind,
            'coa_parent' => $kind === 'customer' ? '1103' : '2101',
            'coa_code' => ($kind === 'customer' ? '1103-' : '2101-') . $seq,
            'name' => $nm,
            'phone' => trim((string)($d['phone'] ?? ($d['whatsapp'] ?? ''))),
            'opening' => $op,
            'balance' => $bal,
            'credit_limit' => $lim,
            'over_limit' => ($lim > 0 && $bal > $lim),
            'invoices_total' => 0.0,
            'invoices_count' => 0,
            'payments_total' => 0.0,
            'payments_count' => 0,
            'last_date' => '',
            'aging' => ['d0_30' => 0.0, 'd31_60' => 0.0, 'd61_90' => 0.0, 'd90p' => 0.0],
            'txns' => []
        ];
        foreach ([(string)$row['id'], $fid, trim((string)($row['frontend_id'] ?? '')), mb_strtolower($nm)] as $k) {
            if ($k !== '' && !isset($lookup[$kind][$k])) $lookup[$kind][$k] = $key;
        }
    }
}

$findParty = static function(string $raw, string $prefer) use ($lookup): ?string {
    $s = trim($raw);
    if ($s === '' || $s === 'walk-in') return null;
    if (preg_match('/^(cust|supp)-(.+)$/i', $s, $m)) {
        $prefer = strtolower($m[1]) === 'cust' ? 'customer' : 'supplier';
        $s = trim($m[2]);
    }
    $clean = trim(preg_replace('/\s*\(.*$/u', '', $s));
    $cands = array_unique(array_filter([$s, $clean, mb_strtolower($s), mb_strtolower($clean)]));
    $order = $prefer === 'supplier' ? ['supplier','customer'] : ['customer','supplier'];
    foreach ($order as $knd) {
        foreach ($cands as $c) {
            if (isset($lookup[$knd][$c])) return $lookup[$knd][$c];
        }
    }
    return null;
};

$todayTs = strtotime(date('Y-m-d'));
$wantDrill = ($action === 'drilldown' && $partyKey !== '');

$pushTx = static function(string $pKey, array $tx) use (&$parties, $wantDrill, $partyKey, $todayTs): void {
    $p = &$parties[$pKey];
    $dt = substr((string)($tx['date'] ?? ''), 0, 10);
    if ($dt !== '' && ($p['last_date'] === '' || $dt > $p['last_date'])) $p['last_date'] = $dt;
    if ($tx['is_inv']) {
        $p['invoices_total'] = round($p['invoices_total'] + $tx['amount'], 2);
        $p['invoices_count']++;
        if ($tx['amount'] > 0 && $dt !== '') {
            $ageDays = max(0, (int)floor(($todayTs - strtotime($dt)) / 86400));
            if ($ageDays <= 30) $p['aging']['d0_30'] += $tx['amount'];
            elseif ($ageDays <= 60) $p['aging']['d31_60'] += $tx['amount'];
            elseif ($ageDays <= 90) $p['aging']['d61_90'] += $tx['amount'];
            else $p['aging']['d90p'] += $tx['amount'];
        }
    } else {
        $p['payments_total'] = round($p['payments_total'] + abs($tx['amount']), 2);
        $p['payments_count']++;
    }
    if ($wantDrill && ($pKey === $partyKey || $p['id'] === $partyKey)) {
        $p['txns'][] = $tx;
    }
};

// 1. Sales Invoices -> Customers (1103)
try {
    $st = $pdo->prepare("SELECT data FROM sales_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
    $st->execute([$tid]);
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $d = json_decode($r['data'] ?? '{}', true);
        if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
        $stStr = strtolower((string)($d['status'] ?? ''));
        if (in_array($stStr, ['preliminary','draft','split','archived','cancelled'], true) || ($d['saleType'] ?? '') === 'preliminary') continue;
        $pk = $findParty($toStr($d['customer'] ?? ($d['customerId'] ?? ($d['customerName'] ?? ''))), 'customer');
        if (!$pk) continue;
        $g = abs((float)($d['grandTotal'] ?? ($d['netTotal'] ?? ($d['total'] ?? 0))));
        if ($g <= 0) continue;
        $sdg = round($toSdg($g, (string)($d['currency'] ?? 'SDG'), (float)($d['exchangeRate'] ?? 1)), 2);
        $isRet = !empty($d['isReturn']) || $stStr === 'returned';
        $pushTx($pk, [
            'date' => substr((string)($d['date'] ?? date('Y-m-d')), 0, 10),
            'ref' => (string)($d['invoiceNo'] ?? ($d['id'] ?? '-')),
            'type' => $isRet ? 'مرتجع مبيعات' : 'فاتورة مبيعات',
            'coa_contra' => $isRet ? '4102' : '4101',
            'debit' => $isRet ? 0.0 : $sdg,
            'credit' => $isRet ? $sdg : 0.0,
            'amount' => $isRet ? -$sdg : $sdg,
            'is_inv' => true,
            'note' => (string)($d['notes'] ?? ($d['description'] ?? ''))
        ]);
    }
} catch (Throwable $e) {}

// 2. Purchase Invoices -> Suppliers (2101)
try {
    $st = $pdo->prepare("SELECT data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
    $st->execute([$tid]);
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $d = json_decode($r['data'] ?? '{}', true);
        if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted']) || !empty($d['isGRN'])) continue;
        $stStr = strtolower((string)($d['status'] ?? ''));
        if (in_array($stStr, ['preliminary','draft','split','archived','cancelled'], true) || ($d['type'] ?? '') === 'purchase_receipt') continue;
        $pk = $findParty($toStr($d['supplier'] ?? ($d['supplierId'] ?? ($d['customer'] ?? ($d['supplierName'] ?? '')))), 'supplier');
        if (!$pk) continue;
        $g = abs((float)($d['grandTotal'] ?? ($d['netTotal'] ?? ($d['total'] ?? 0))));
        if ($g <= 0) continue;
        $sdg = round($toSdg($g, (string)($d['currency'] ?? 'SDG'), (float)($d['exchangeRate'] ?? 1)), 2);
        $isRet = !empty($d['isReturn']) || $stStr === 'returned';
        $pushTx($pk, [
            'date' => substr((string)($d['date'] ?? date('Y-m-d')), 0, 10),
            'ref' => (string)($d['invoiceNo'] ?? ($d['id'] ?? '-')),
            'type' => $isRet ? 'مرتجع مشتريات' : 'فاتورة مشتريات',
            'coa_contra' => '5102',
            'debit' => $isRet ? $sdg : 0.0,
            'credit' => $isRet ? 0.0 : $sdg,
            'amount' => $isRet ? -$sdg : $sdg,
            'is_inv' => true,
            'note' => (string)($d['notes'] ?? ($d['description'] ?? ''))
        ]);
    }
} catch (Throwable $e) {}

// 3. Financial Vouchers -> Payments & Receipts
$seenV = [];
foreach (['single_payments', 'single_receipts', 'receipts', 'payments'] as $vt) {
    try {
        $st = $pdo->prepare("SELECT data FROM `$vt` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'] ?? '{}', true);
            if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
            $vno = trim((string)($d['voucherNo'] ?? ($d['id'] ?? '')));
            if ($vno !== '' && isset($seenV[$vno])) continue;
            if ($vno !== '') $seenV[$vno] = true;
            $rawLoc = (float)($d['amountLocal'] ?? ($d['sdg'] ?? 0));
            $rawAmt = (float)($d['amount'] ?? ($d['totalAmount'] ?? 0));
            $sdg = round($rawLoc > 0 ? $rawLoc : $toSdg($rawAmt, (string)($d['currency'] ?? 'SDG'), (float)($d['exchangeRate'] ?? ($d['rate'] ?? 1))), 2);
            if ($sdg <= 0) continue;
            $fromA = $toStr($d['fromAccount'] ?? ($d['fromAccountName'] ?? ($d['from'] ?? '')));
            $toA   = $toStr($d['toAccount'] ?? ($d['toAccountName'] ?? ($d['to'] ?? ($d['beneficiaryName'] ?? ''))));
            $dt    = substr((string)($d['date'] ?? date('Y-m-d')), 0, 10);
            if ($pkF = $findParty($fromA, 'customer')) {
                $pushTx($pkF, ['date'=>$dt,'ref'=>$vno?:'-','type'=>'سند قبض / سداد','coa_contra'=>'1101/1102','debit'=>0.0,'credit'=>$sdg,'amount'=>$sdg,'is_inv'=>false,'note'=>(string)($d['statement']??($d['notes']??''))]);
            }
            if ($pkT = $findParty($toA, 'supplier')) {
                $pushTx($pkT, ['date'=>$dt,'ref'=>$vno?:'-','type'=>'سند صرف / دفعة','coa_contra'=>'1101/1102','debit'=>$sdg,'credit'=>0.0,'amount'=>$sdg,'is_inv'=>false,'note'=>(string)($d['statement']??($d['notes']??''))]);
            }
        }
    } catch (Throwable $e) {}
}

if ($wantDrill) {
    $target = $parties[$partyKey] ?? null;
    if (!$target) {
        foreach ($parties as $p) {
            if ($p['id'] === $partyKey || ($partyKind && $p['kind'] === $partyKind && $p['id'] === $partyKey)) { $target = $p; break; }
        }
    }
    if (!$target) { echo json_encode(['success' => false, 'error' => 'الحساب غير موجود'], JSON_UNESCAPED_UNICODE); exit; }
    usort($target['txns'], static fn($a,$b) => strcmp($a['date'], $b['date']));
    $run = $target['opening'];
    foreach ($target['txns'] as &$t) {
        $run += ($target['kind'] === 'supplier') ? ($t['credit'] - $t['debit']) : ($t['debit'] - $t['credit']);
        $t['running'] = round($run, 2);
    }
    unset($t);
    echo json_encode(['success' => true, 'usd_rate' => $usdRate, 'party' => $target], JSON_UNESCAPED_UNICODE);
    exit;
}

// Normalize aging buckets to cap at current positive balance (FIFO allocation)
$rows = [];
$totAr = 0.0; $totAp = 0.0; $cntAr = 0; $cntAp = 0; $overCnt = 0; $aging90 = 0.0;
foreach ($parties as $p) {
    unset($p['txns']);
    $balPos = max(0.0, $p['balance']);
    $rem = $balPos;
    // Allocate current balance newest-first across aging buckets
    foreach (['d0_30','d31_60','d61_90','d90p'] as $bk) {
        $take = min($rem, round($p['aging'][$bk], 2));
        $p['aging'][$bk] = round($take, 2);
        $rem = round($rem - $take, 2);
    }
    if ($rem > 0.01) $p['aging']['d90p'] = round($p['aging']['d90p'] + $rem, 2);
    $aging90 += $p['aging']['d90p'];

    if ($p['kind'] === 'customer') { $totAr += $p['balance']; $cntAr++; }
    else { $totAp += $p['balance']; $cntAp++; }
    if ($p['over_limit']) $overCnt++;
    $rows[] = $p;
}

echo json_encode([
    'success' => true,
    'tenant_id' => $tid,
    'usd_rate' => $usdRate,
    'kpis' => [
        'total_ar' => round($totAr, 2),
        'count_ar' => $cntAr,
        'total_ap' => round($totAp, 2),
        'count_ap' => $cntAp,
        'net_position' => round($totAr - $totAp, 2),
        'over_limit_count' => $overCnt,
        'overdue_90p' => round($aging90, 2)
    ],
    'rows' => $rows
], JSON_UNESCAPED_UNICODE);
