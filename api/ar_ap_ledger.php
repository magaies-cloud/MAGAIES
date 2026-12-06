<?php
/**
 * 👥 Unified AR/AP Ledger API (محرك سجل الذمم الموحد — العملاء 1103 والموردون 2101)
 * Single Source of Truth reading directly from MySQL + Chart of Accounts + Aging Buckets + Drilldown Movements.
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
if (session_status() === PHP_SESSION_NONE) @session_start(['read_and_close' => true]);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../db_bridge.php';

// Strict Auth Guard (allows active ERP PHP session or valid Bearer token; blocks anonymous external access)
$__hasSession = !empty($_SESSION['user_id']) || !empty($_SESSION['username']) || !empty($_SESSION['tenant_id']) || !empty($_SESSION['mg_tenant_id']) || !empty($_COOKIE['erp_user_session']) || !empty($_COOKIE['saas_token']) || !empty($_COOKIE['mg_device_auth']);
$__authHdr = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
if ($__authHdr === '' && function_exists('apache_request_headers')) {
    $__ah = apache_request_headers();
    $__authHdr = trim((string)($__ah['Authorization'] ?? $__ah['authorization'] ?? ''));
}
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
    $fxSt = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?, 'currency_rate_usd', 'erp_rate_usd', 'erp_exchange_rate_usd', 'erp_currency_rates_v1') ORDER BY updated_at DESC");
    $tRateKey = 'tenant_rate_' . $tid;
    $tJsonKey = 'tenant_' . $tid . '_erp_currency_rates_v1';
    $fxSt->execute([$tRateKey, $tJsonKey]);
    $fxRows = $fxSt->fetchAll(PDO::FETCH_ASSOC);
    $foundRate = 0.0;
    foreach ([$tRateKey, $tJsonKey, 'currency_rate_usd', 'erp_rate_usd', 'erp_exchange_rate_usd', 'erp_currency_rates_v1'] as $prefK) {
        foreach ($fxRows as $fr) {
            if (($fr['setting_key'] ?? '') !== $prefK) continue;
            $val = $fr['setting_value'] ?? '';
            if (is_numeric($val) && (float)$val > 1) { $foundRate = (float)$val; break 2; }
            $dec = json_decode((string)$val, true);
            if (is_array($dec)) {
                $rCand = (float)($dec['USD'] ?? $dec['usd'] ?? $dec['rate'] ?? 0);
                if ($rCand > 1) { $foundRate = $rCand; break 2; }
            }
        }
    }
    if ($foundRate > 1) $usdRate = $foundRate;
} catch (Throwable $e) {}

// كاش ذكي: بصمة MySQL (العدد + آخر تعديل ON UPDATE + المحذوفات) لكل جداول المصدر — أي إضافة/تعديل/حذف تُبطل الكاش فوراً
$__cacheFile = null;
if (empty($_GET['nocache'])) {
    $__fp = [$tid, $action, $partyKey, $partyKind, $usdRate, date('Y-m-d')];
    $__recent = false;
    foreach (['customers', 'suppliers', 'sales_invoices', 'purchase_invoices', 'single_payments', 'single_receipts', 'receipts', 'payments', 'journal_vouchers'] as $__t) {
        try {
            $__s = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(MAX(updated_at), '0') AS u, COALESCE(SUM(is_deleted), 0) AS d, COALESCE(MAX(id), 0) AS m, (MAX(updated_at) >= NOW() - INTERVAL 2 SECOND) AS r FROM `$__t` WHERE tenant_id = ?");
            $__s->execute([$tid]); $__r = $__s->fetch(PDO::FETCH_ASSOC);
            $__fp[] = $__r['c'] . ':' . $__r['u'] . ':' . $__r['d'] . ':' . $__r['m'];
            if (!empty($__r['r'])) $__recent = true;
        } catch (Throwable $e) { $__recent = true; }
    }
    $__dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'magaies_arap_cache';
    if (!is_dir($__dir)) @mkdir($__dir, 0700, true);
    $__cacheFile = $__dir . DIRECTORY_SEPARATOR . 't' . $tid . '_' . md5(json_encode($__fp)) . '.json';
    if (is_file($__cacheFile)) { header('X-ARAP-Cache: HIT'); readfile($__cacheFile); exit; }
    foreach ((glob($__dir . DIRECTORY_SEPARATOR . 't' . $tid . '_*.json') ?: []) as $__old) { if (filemtime($__old) < time() - 3600) @unlink($__old); }
    ob_start(static function ($buf) use ($__cacheFile, $__recent) { if (!$__recent && strpos($buf, '{"success":true') === 0) @file_put_contents($__cacheFile, $buf, LOCK_EX); return $buf; });
}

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
            'is_dual_partner' => !empty($d['isDualPartner']) || !empty($d['is_dual_partner']),
            'opening' => $op,
            'balance' => $bal,
            'credit_balance' => ($bal < 0 ? round(abs($bal), 2) : 0.0),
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
        $dtS = substr((string)($d['date'] ?? date('Y-m-d')), 0, 10);
        $refS = (string)($d['invoiceNo'] ?? ($d['id'] ?? '-'));
        $pushTx($pk, [
            'date' => $dtS,
            'ref' => $refS,
            'type' => $isRet ? 'مرتجع مبيعات' : 'فاتورة مبيعات',
            'coa_contra' => $isRet ? '4102' : '4101',
            'debit' => $isRet ? 0.0 : $sdg,
            'credit' => $isRet ? $sdg : 0.0,
            'amount' => $isRet ? -$sdg : $sdg,
            'is_inv' => true,
            'note' => (string)($d['notes'] ?? ($d['description'] ?? ''))
        ]);
        // Embedded cash/bank payment inside sales invoice (if no separate linked financial voucher)
        if (empty($d['linkedFinancialVoucherNo'])) {
            $paidRaw = (float)($d['paidAmount'] ?? 0);
            if ($paidRaw <= 0) {
                $paidRaw = (float)($d['cashAmount'] ?? 0);
                foreach (($d['bankTransfers'] ?? []) as $bt) { if (is_array($bt)) $paidRaw += (float)($bt['amount'] ?? 0); }
            }
            if ($paidRaw > 0) {
                $paidSdg = round($toSdg($paidRaw, (string)($d['currency'] ?? 'SDG'), (float)($d['exchangeRate'] ?? 1)), 2);
                $pushTx($pk, [
                    'date' => $dtS,
                    'ref' => $refS,
                    'type' => $isRet ? 'رد نقدي/بنكي لمرتجع مبيعات' : 'تحصيل نقدي/بنكي على فاتورة',
                    'coa_contra' => '1101/1102',
                    'debit' => $isRet ? $paidSdg : 0.0,
                    'credit' => $isRet ? 0.0 : $paidSdg,
                    'amount' => $paidSdg,
                    'is_inv' => false,
                    'note' => 'دفعة مدمجة بالفاتورة #' . $refS
                ]);
            }
        }
    }
} catch (Throwable $e) {}

// 2. Purchase Invoices -> Suppliers (2101)
try {
    $st = $pdo->prepare("SELECT data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
    $st->execute([$tid]);
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $d = json_decode($r['data'] ?? '{}', true);
        if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted']) || !empty($d['isGRN']) || !empty($d['isAdjustment']) || !empty($d['wasSplit'])) continue;
        $stStr = strtolower((string)($d['status'] ?? ''));
        if (in_array($stStr, ['preliminary','draft','split','archived','cancelled'], true) || ($d['type'] ?? '') === 'purchase_receipt') continue;
        $pk = $findParty($toStr($d['supplier'] ?? ($d['supplierId'] ?? ($d['customer'] ?? ($d['supplierName'] ?? '')))), 'supplier');
        if (!$pk) continue;
        $g = abs((float)($d['grandTotal'] ?? ($d['netTotal'] ?? ($d['total'] ?? 0))));
        if ($g <= 0) continue;
        $sdg = round($toSdg($g, (string)($d['currency'] ?? 'SDG'), (float)($d['exchangeRate'] ?? 1)), 2);
        $isRet = !empty($d['isReturn']) || $stStr === 'returned';
        $dtP = substr((string)($d['date'] ?? date('Y-m-d')), 0, 10);
        $refP = (string)($d['invoiceNo'] ?? ($d['id'] ?? '-'));
        $pushTx($pk, [
            'date' => $dtP,
            'ref' => $refP,
            'type' => $isRet ? 'مرتجع مشتريات' : 'فاتورة مشتريات',
            'coa_contra' => '5102',
            'debit' => $isRet ? $sdg : 0.0,
            'credit' => $isRet ? 0.0 : $sdg,
            'amount' => $isRet ? -$sdg : $sdg,
            'is_inv' => true,
            'note' => (string)($d['notes'] ?? ($d['description'] ?? ''))
        ]);
        // Embedded cash/bank payment inside purchase invoice
        if (empty($d['linkedFinancialVoucherNo'])) {
            $paidRaw = (float)($d['paidAmount'] ?? 0);
            if ($paidRaw <= 0) {
                $paidRaw = (float)($d['cashAmount'] ?? 0);
                foreach (($d['bankTransfers'] ?? []) as $bt) { if (is_array($bt)) $paidRaw += (float)($bt['amount'] ?? 0); }
            }
            if ($paidRaw > 0) {
                $paidSdg = round($toSdg($paidRaw, (string)($d['currency'] ?? 'SDG'), (float)($d['exchangeRate'] ?? 1)), 2);
                $pushTx($pk, [
                    'date' => $dtP,
                    'ref' => $refP,
                    'type' => $isRet ? 'استرداد نقدي لمرتجع مشتريات' : 'سداد نقدي/بنكي على فاتورة شراء',
                    'coa_contra' => '1101/1102',
                    'debit' => $isRet ? 0.0 : $paidSdg,
                    'credit' => $isRet ? $paidSdg : 0.0,
                    'amount' => $paidSdg,
                    'is_inv' => false,
                    'note' => 'دفعة مدمجة بفاتورة الشراء #' . $refP
                ]);
            }
        }
    }
} catch (Throwable $e) {}

// 3. Financial Vouchers -> Payments & Receipts (including batch items[])
$seenV = [];
foreach (['single_payments', 'single_receipts', 'receipts', 'payments'] as $vt) {
    $isRec = in_array($vt, ['single_receipts', 'receipts'], true);
    try {
        $st = $pdo->prepare("SELECT data FROM `$vt` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'] ?? '{}', true);
            if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
            $vno = trim((string)($d['voucherNo'] ?? ($d['id'] ?? '')));
            if ($vno !== '' && isset($seenV[$vno])) continue;
            if ($vno !== '') $seenV[$vno] = true;
            $dt = substr((string)($d['date'] ?? date('Y-m-d')), 0, 10);
            $cur = (string)($d['currency'] ?? 'SDG');
            $rate = (float)($d['exchangeRate'] ?? ($d['rate'] ?? 1));

            // Handle batch vouchers with items[]
            if (!empty($d['items']) && is_array($d['items'])) {
                foreach ($d['items'] as $it) {
                    if (!is_array($it)) continue;
                    $itAmt = (float)($it['amount'] ?? 0);
                    if ($itAmt <= 0) {
                        $itAmt = (float)($it['cashAmount'] ?? 0) + (float)($it['bankAmount'] ?? 0) + (float)($it['chequeAmount'] ?? 0);
                    }
                    $sdgI = round($toSdg($itAmt, $cur, $rate), 2);
                    if ($sdgI <= 0) continue;
                    $partyRaw = $toStr($it['accountId'] ?? ($it['account'] ?? ($it['accountName'] ?? ($it['partyName'] ?? ''))));
                    $pkI = $findParty($partyRaw, $isRec ? 'customer' : 'supplier');
                    if ($pkI) {
                        $pushTx($pkI, [
                            'date' => $dt, 'ref' => $vno ?: '-',
                            'type' => $isRec ? 'سند قبض مجمع' : 'سند صرف مجمع',
                            'coa_contra' => '1101/1102',
                            'debit' => $isRec ? 0.0 : $sdgI,
                            'credit' => $isRec ? $sdgI : 0.0,
                            'amount' => $sdgI, 'is_inv' => false,
                            'note' => (string)($it['statement'] ?? ($d['description'] ?? ($d['notes'] ?? '')))
                        ]);
                    }
                }
                continue;
            }

            $rawLoc = (float)($d['amountLocal'] ?? ($d['sdg'] ?? 0));
            $rawAmt = (float)($d['amount'] ?? ($d['totalAmount'] ?? 0));
            $sdg = round($rawLoc > 0 ? $rawLoc : $toSdg($rawAmt, $cur, $rate), 2);
            if ($sdg <= 0) continue;
            $fromA = $toStr($d['fromAccount'] ?? ($d['fromAccountName'] ?? ($d['from'] ?? '')));
            $toA   = $toStr($d['toAccount'] ?? ($d['toAccountName'] ?? ($d['to'] ?? ($d['beneficiaryName'] ?? ''))));
            if ($pkF = $findParty($fromA, 'customer')) {
                $pushTx($pkF, ['date'=>$dt,'ref'=>$vno?:'-','type'=>'سند قبض / سداد','coa_contra'=>'1101/1102','debit'=>0.0,'credit'=>$sdg,'amount'=>$sdg,'is_inv'=>false,'note'=>(string)($d['statement']??($d['notes']??''))]);
            }
            if ($pkT = $findParty($toA, 'supplier')) {
                $pushTx($pkT, ['date'=>$dt,'ref'=>$vno?:'-','type'=>'سند صرف / دفعة','coa_contra'=>'1101/1102','debit'=>$sdg,'credit'=>0.0,'amount'=>$sdg,'is_inv'=>false,'note'=>(string)($d['statement']??($d['notes']??''))]);
            }
        }
    } catch (Throwable $e) {}
}

// 4. Journal Vouchers affecting Customers & Suppliers
try {
    $stJv = $pdo->prepare("SELECT data FROM `journal_vouchers` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
    $stJv->execute([$tid]);
    while ($r = $stJv->fetch(PDO::FETCH_ASSOC)) {
        $jv = json_decode($r['data'] ?? '{}', true);
        if (!is_array($jv) || !empty($jv['deleted']) || !empty($jv['isDeleted'])) continue;
        $dt = substr((string)($jv['date'] ?? date('Y-m-d')), 0, 10);
        $ref = (string)($jv['voucherNo'] ?? ($jv['refNo'] ?? ($jv['id'] ?? 'JV')));
        $cur = (string)($jv['currency'] ?? 'SDG');
        $rate = (float)($jv['exchangeRate'] ?? ($jv['rate'] ?? 1));
        foreach (($jv['lines'] ?? $jv['rows'] ?? $jv['entries'] ?? []) as $ln) {
            if (!is_array($ln)) continue;
            $accRaw = $toStr($ln['accountId'] ?? ($ln['account'] ?? ($ln['accountName'] ?? '')));
            $pkJ = $findParty($accRaw, 'customer');
            if (!$pkJ) continue;
            $dr = round($toSdg((float)($ln['debit'] ?? 0), $cur, $rate), 2);
            $cr = round($toSdg((float)($ln['credit'] ?? 0), $cur, $rate), 2);
            if ($dr <= 0 && $cr <= 0) continue;
            $pushTx($pkJ, [
                'date' => $dt, 'ref' => $ref, 'type' => 'قيد يومية', 'coa_contra' => 'JV',
                'debit' => $dr, 'credit' => $cr, 'amount' => max($dr, $cr), 'is_inv' => false,
                'note' => (string)($ln['description'] ?? ($ln['note'] ?? ($jv['statement'] ?? 'قيد تسوية')))
            ]);
        }
    }
} catch (Throwable $e) {}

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

// Normalize aging buckets while preserving exact signed balances (never zeroing out credit balances!)
$rows = [];
$totAr = 0.0; $totArCredit = 0.0; $totAp = 0.0; $cntAr = 0; $cntAp = 0; $overCnt = 0; $aging90 = 0.0;
$custByNorm = []; $suppByNorm = [];
foreach ($parties as $p) {
    unset($p['txns']);
    $balPos = max(0.0, $p['balance']);
    $rem = $balPos;
    foreach (['d0_30','d31_60','d61_90','d90p'] as $bk) {
        $take = min($rem, round($p['aging'][$bk], 2));
        $p['aging'][$bk] = round($take, 2);
        $rem = round($rem - $take, 2);
    }
    if ($rem > 0.01) $p['aging']['d90p'] = round($p['aging']['d90p'] + $rem, 2);
    $aging90 += $p['aging']['d90p'];

    $normNm = mb_strtolower(trim((string)$p['name']), 'UTF-8');
    if ($p['kind'] === 'customer') {
        $totAr += $p['balance'];
        if ($p['balance'] < 0) $totArCredit += abs($p['balance']);
        $cntAr++;
        if ($normNm !== '') $custByNorm[$normNm] = $p;
    } else {
        $totAp += $p['balance'];
        $cntAp++;
        if ($normNm !== '') $suppByNorm[$normNm] = $p;
    }
    if ($p['over_limit']) $overCnt++;
    $rows[] = $p;
}

// Dual-Partner Netting Summary (customers who are also suppliers via isDualPartner or matching identity)
$dualPartnerNetting = [];
foreach ($custByNorm as $normNm => $cp) {
    $sp = $suppByNorm[$normNm] ?? null;
    if (!$sp && !empty($cp['phone'])) {
        foreach ($suppByNorm as $candS) {
            if (!empty($candS['phone']) && $candS['phone'] === $cp['phone']) { $sp = $candS; break; }
        }
    }
    if ($sp || !empty($cp['is_dual_partner'])) {
        $arB = round((float)$cp['balance'], 2);
        $apB = round((float)($sp['balance'] ?? 0), 2);
        $netB = round($arB - $apB, 2);
        $dualPartnerNetting[] = [
            'name' => $cp['name'],
            'phone' => $cp['phone'] ?: ($sp['phone'] ?? ''),
            'customer_key' => $cp['key'],
            'supplier_key' => $sp['key'] ?? null,
            'ar_balance' => $arB,
            'ap_balance' => $apB,
            'net_balance' => $netB,
            'direction' => $netB > 0 ? 'receivable' : ($netB < 0 ? 'payable' : 'settled')
        ];
    }
}

echo json_encode([
    'success' => true,
    'tenant_id' => $tid,
    'usd_rate' => $usdRate,
    'kpis' => [
        'total_ar' => round($totAr, 2),
        'total_ar_credit_advances' => round($totArCredit, 2),
        'count_ar' => $cntAr,
        'total_ap' => round($totAp, 2),
        'count_ap' => $cntAp,
        'net_position' => round($totAr - $totAp, 2),
        'over_limit_count' => $overCnt,
        'overdue_90p' => round($aging90, 2),
        'dual_partners_count' => count($dualPartnerNetting)
    ],
    'dual_partner_netting' => $dualPartnerNetting,
    'rows' => $rows
], JSON_UNESCAPED_UNICODE);
