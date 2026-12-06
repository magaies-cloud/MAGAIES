<?php
/**
 * 🏦 Unified Treasury, Banks & Checks Ledger API
 * محرك سجل النقدية والبنوك والشيكات الموحد (1101 الخزائن · 1102 البنوك · 1104 أوراق القبض · 2102 أوراق الدفع)
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
if (session_status() === PHP_SESSION_NONE) @session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../db_bridge.php';

getDBConnection();
global $GLOBAL_TENANT_ID;
$tid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 0;
if ($tid <= 0) $tid = (int)$GLOBAL_TENANT_ID;
if ($tid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized: tenant required'], JSON_UNESCAPED_UNICODE); exit; }

$filterAcc = trim((string)($_GET['account_key'] ?? ''));
$dateFrom  = trim((string)($_GET['from'] ?? ''));
$dateTo    = trim((string)($_GET['to'] ?? ''));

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

// 1. Load Safes (1101) & Banks (1102)
$accounts = [];
$lookup = [];
foreach (['safe' => 'safes', 'bank' => 'banks'] as $kind => $tbl) {
    $st = $pdo->prepare("SELECT id, frontend_id, data FROM `$tbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
    $st->execute([$tid]);
    $seq = 0;
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $d = json_decode($r['data'] ?? '{}', true);
        if (!is_array($d) || !empty($d['deleted'])) continue;
        $seq++;
        $fid = trim((string)($d['id'] ?? ($r['frontend_id'] ?: $r['id'])));
        $nm = trim((string)($d['name'] ?? ($d['safeName'] ?? ($d['bankName'] ?? ($kind === 'safe' ? 'خزينة' : 'بنك')))));
        $key = $kind . ':' . $r['id'];
        $accounts[$key] = [
            'key' => $key,
            'id' => $fid,
            'kind' => $kind,
            'coa_parent' => $kind === 'safe' ? '1101' : '1102',
            'coa_code' => ($kind === 'safe' ? '1101-' : '1102-') . $seq,
            'name' => $nm,
            'opening' => round((float)($d['openingBalance'] ?? ($d['opening_balance'] ?? 0)), 2),
            'balance' => round((float)($d['currentBalance'] ?? ($d['balance'] ?? ($d['openingBalance'] ?? 0))), 2),
            'total_in' => 0.0,
            'total_out' => 0.0,
            'tx_count' => 0
        ];
        foreach ([$kind.'-'.$fid, $fid, (string)$r['id'], trim((string)($r['frontend_id'] ?? '')), mb_strtolower($nm)] as $k) {
            if ($k !== '' && !isset($lookup[$k])) $lookup[$k] = $key;
        }
    }
}

$resolveAcc = static function(string $raw) use ($lookup): ?string {
    $s = trim($raw);
    if ($s === '') return null;
    $clean = preg_replace('/^(safe|bank)-/i', '', $s);
    foreach ([$s, $clean, mb_strtolower($s), mb_strtolower($clean)] as $c) {
        if ($c !== '' && isset($lookup[$c])) return $lookup[$c];
    }
    return null;
};

// 2. Collect Cashbook Movements (Vouchers incl. Batch items[] + Direct Cash/Bank Invoices + Journal Vouchers)
$movements = [];
$seenV = [];
$recordMove = static function(string $accKey, string $dt, string $ref, string $counter, float $inAmt, float $outAmt, string $note) use (&$accounts, &$movements, $filterAcc, $dateFrom, $dateTo): void {
    if ($inAmt <= 0 && $outAmt <= 0) return;
    if ($inAmt > 0) $accounts[$accKey]['total_in'] = round($accounts[$accKey]['total_in'] + $inAmt, 2);
    if ($outAmt > 0) $accounts[$accKey]['total_out'] = round($accounts[$accKey]['total_out'] + $outAmt, 2);
    $accounts[$accKey]['tx_count']++;
    if ((!$filterAcc || $filterAcc === $accKey) && (!$dateFrom || $dt >= $dateFrom) && (!$dateTo || $dt <= $dateTo)) {
        $movements[] = [
            'date' => $dt, 'ref' => $ref ?: '-', 'acc_key' => $accKey,
            'coa_code' => $accounts[$accKey]['coa_code'], 'acc_name' => $accounts[$accKey]['name'],
            'kind' => $accounts[$accKey]['kind'], 'counter' => $counter ?: '-',
            'in' => round($inAmt, 2), 'out' => round($outAmt, 2), 'note' => $note
        ];
    }
};

foreach (['single_payments', 'single_receipts', 'receipts', 'payments'] as $vt) {
    $isReceiptTbl = in_array($vt, ['single_receipts', 'receipts'], true);
    try {
        $st = $pdo->prepare("SELECT data FROM `$vt` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 1000");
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
            $stmtTxt = trim((string)($d['statement'] ?? ($d['description'] ?? ($d['notes'] ?? 'حركة مالية'))));

            // Support batch vouchers with items[]
            if (!empty($d['items']) && is_array($d['items'])) {
                $mainAcc = $toStr($d['mainAccount'] ?? ($isReceiptTbl ? ($d['toAccount'] ?? '') : ($d['fromAccount'] ?? '')));
                foreach ($d['items'] as $it) {
                    if (!is_array($it)) continue;
                    $party = $toStr($it['accountName'] ?? ($it['partyName'] ?? ($it['account'] ?? '-')));
                    $itNote = trim((string)($it['statement'] ?? ($it['cashStatement'] ?? $stmtTxt)));
                    $cashA = (float)($it['cashAmount'] ?? 0);
                    if ($cashA > 0) {
                        $ak = $resolveAcc($toStr($it['cashSafe'] ?? $mainAcc));
                        $sdgI = round($toSdg($cashA, $cur, $rate), 2);
                        if ($ak) $recordMove($ak, $dt, $vno, $party, $isReceiptTbl ? $sdgI : 0.0, $isReceiptTbl ? 0.0 : $sdgI, $itNote);
                    }
                    $bts = (!empty($it['bankTransfers']) && is_array($it['bankTransfers'])) ? $it['bankTransfers'] : ((float)($it['bankAmount'] ?? 0) > 0 ? [['amount' => $it['bankAmount'], 'bankAccountId' => $it['bankAccountId'] ?? $it['bankName'] ?? $mainAcc, 'statement' => $it['bankStatement'] ?? '']] : []);
                    foreach ($bts as $bt) {
                        $ba = (float)($bt['amount'] ?? 0);
                        if ($ba <= 0) continue;
                        $ak = $resolveAcc($toStr($bt['bankAccountId'] ?? ($bt['bankId'] ?? ($bt['bankName'] ?? $mainAcc))));
                        $sdgI = round($toSdg($ba, $cur, $rate), 2);
                        if ($ak) $recordMove($ak, $dt, $vno, $party, $isReceiptTbl ? $sdgI : 0.0, $isReceiptTbl ? 0.0 : $sdgI, trim((string)($bt['statement'] ?? $itNote)));
                    }
                    if ($cashA <= 0 && empty($bts) && (float)($it['amount'] ?? 0) > 0) {
                        $ak = $resolveAcc($toStr($it['safeId'] ?? ($it['bankId'] ?? $mainAcc)));
                        $sdgI = round($toSdg((float)$it['amount'], $cur, $rate), 2);
                        if ($ak) $recordMove($ak, $dt, $vno, $party, $isReceiptTbl ? $sdgI : 0.0, $isReceiptTbl ? 0.0 : $sdgI, $itNote);
                    }
                }
                continue;
            }

            $rawLoc = (float)($d['amountLocal'] ?? ($d['sdg'] ?? 0));
            $rawAmt = (float)($d['amount'] ?? ($d['totalAmount'] ?? 0));
            $sdg = round($rawLoc > 0 ? $rawLoc : $toSdg($rawAmt, $cur, $rate), 2);
            if ($sdg <= 0) continue;
            $fromA = $toStr($d['fromAccount'] ?? ($d['fromAccountName'] ?? ($d['from'] ?? '')));
            $toA   = $toStr($d['toAccount'] ?? ($d['toAccountName'] ?? ($d['to'] ?? '')));

            if (($fromA === 'bank-group' || $toA === 'bank-group') && !empty($d['bankTransfers']) && is_array($d['bankTransfers'])) {
                foreach ($d['bankTransfers'] as $bt) {
                    $ba = round($toSdg((float)($bt['amount'] ?? 0), $cur, $rate), 2);
                    if ($ba <= 0) continue;
                    $btNote = trim((string)($bt['statement'] ?? $stmtTxt));
                    if ($toA === 'bank-group' && ($akB = $resolveAcc($toStr($bt['toBankAccountId'] ?? '')))) $recordMove($akB, $dt, $vno, $fromA, $ba, 0.0, $btNote);
                    if ($fromA === 'bank-group' && ($akB = $resolveAcc($toStr($bt['fromBankAccountId'] ?? '')))) $recordMove($akB, $dt, $vno, $toA, 0.0, $ba, $btNote);
                }
            }
            if ($toA !== 'bank-group' && ($akTo = $resolveAcc($toA))) $recordMove($akTo, $dt, $vno, $fromA, $sdg, 0.0, $stmtTxt);
            if ($fromA !== 'bank-group' && ($akFr = $resolveAcc($fromA))) $recordMove($akFr, $dt, $vno, $toA, 0.0, $sdg, $stmtTxt);
        }
    } catch (Throwable $e) {}
}

// 2b. Direct Cash & Bank Payments embedded inside Sales & Purchase Invoices
foreach (['sales_invoices' => 'sale', 'purchase_invoices' => 'purchase'] as $invTbl => $invKind) {
    try {
        $st = $pdo->prepare("SELECT data FROM `$invTbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'] ?? '{}', true);
            if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted']) || !empty($d['isGRN']) || !empty($d['isAdjustment']) || !empty($d['wasSplit']) || !empty($d['linkedFinancialVoucherNo'])) continue;
            $stStr = strtolower((string)($d['status'] ?? ''));
            if (in_array($stStr, ['preliminary','draft','split','archived','cancelled','void'], true) || ($d['saleType'] ?? '') === 'preliminary') continue;
            $dt = substr((string)($d['date'] ?? date('Y-m-d')), 0, 10);
            $ref = (string)($d['invoiceNo'] ?? ($d['id'] ?? '-'));
            $cur = (string)($d['currency'] ?? 'SDG');
            $rate = (float)($d['exchangeRate'] ?? ($d['rate'] ?? 1));
            $isRet = !empty($d['isReturn']) || $stStr === 'returned' || strtolower((string)($d['type'] ?? '')) === 'return';
            $isIn = ($invKind === 'sale') ? !$isRet : $isRet;
            $party = $toStr($d['customerName'] ?? ($d['supplierName'] ?? ($d['customer'] ?? ($d['supplier'] ?? '-'))));
            $handled = false;

            $cashAmt = (float)($d['cashAmount'] ?? 0);
            if ($cashAmt > 0) {
                $ak = $resolveAcc($toStr($d['cashSafe'] ?? ($d['safeId'] ?? ($d['paymentAccountId'] ?? ''))));
                if ($ak) {
                    $sdgI = round($toSdg($cashAmt, $cur, $rate), 2);
                    $recordMove($ak, $dt, $ref, $party, $isIn ? $sdgI : 0.0, $isIn ? 0.0 : $sdgI, ($invKind === 'sale' ? 'تحصيل نقدي مبيعات #' : 'سداد نقدي مشتريات #') . $ref);
                    $handled = true;
                }
            }
            foreach (($d['bankTransfers'] ?? []) as $bt) {
                if (!is_array($bt)) continue;
                $ba = (float)($bt['amount'] ?? 0);
                if ($ba <= 0) continue;
                $ak = $resolveAcc($toStr($bt['bankAccountId'] ?? ($bt['bankId'] ?? ($bt['bankName'] ?? ($d['paymentAccountId'] ?? '')))));
                if ($ak) {
                    $sdgI = round($toSdg($ba, $cur, $rate), 2);
                    $recordMove($ak, $dt, $ref, $party, $isIn ? $sdgI : 0.0, $isIn ? 0.0 : $sdgI, ($invKind === 'sale' ? 'تحويل بنكي مبيعات #' : 'تحويل بنكي مشتريات #') . $ref);
                    $handled = true;
                }
            }
            if (!$handled) {
                $paidAmt = (float)($d['paidAmount'] ?? 0);
                if ($paidAmt > 0) {
                    $ak = $resolveAcc($toStr($d['paymentAccountId'] ?? ($d['safeId'] ?? ($d['cashSafe'] ?? ($d['bankId'] ?? '')))));
                    if ($ak) {
                        $sdgI = round($toSdg($paidAmt, $cur, $rate), 2);
                        $recordMove($ak, $dt, $ref, $party, $isIn ? $sdgI : 0.0, $isIn ? 0.0 : $sdgI, ($invKind === 'sale' ? 'دفعة فاتورة مبيعات #' : 'دفعة فاتورة مشتريات #') . $ref);
                    }
                }
            }
        }
    } catch (Throwable $e) {}
}

// 2c. Journal Vouchers affecting Safes/Banks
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
            $ak = $resolveAcc($toStr($ln['accountId'] ?? ($ln['account'] ?? ($ln['accountName'] ?? ''))));
            if (!$ak) continue;
            $dr = round($toSdg((float)($ln['debit'] ?? 0), $cur, $rate), 2);
            $cr = round($toSdg((float)($ln['credit'] ?? 0), $cur, $rate), 2);
            $note = trim((string)($ln['description'] ?? ($ln['note'] ?? ($jv['statement'] ?? 'قيد يومية'))));
            $recordMove($ak, $dt, $ref, 'قيد يومية', $dr, $cr, $note);
        }
    }
} catch (Throwable $e) {}

usort($movements, static fn($a,$b) => strcmp($b['date'], $a['date']));
$movements = array_slice($movements, 0, 300);

// 3. Load Checks Portfolio (1104 Incoming & 2102 Outgoing)
$checks = [];
$chIn = 0.0; $chInCnt = 0; $chOut = 0.0; $chOutCnt = 0; $chBad = 0; $due30In = 0.0; $due30Out = 0.0;
$today = date('Y-m-d');
$in30  = date('Y-m-d', strtotime('+30 days'));
try {
    $stC = $pdo->prepare("SELECT data FROM `checks` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 300");
    $stC->execute([$tid]);
    while ($r = $stC->fetch(PDO::FETCH_ASSOC)) {
        $c = json_decode($r['data'] ?? '{}', true);
        if (!is_array($c) || !empty($c['deleted'])) continue;
        $amt = round((float)($c['amount'] ?? 0), 2);
        $stStr = trim((string)($c['status'] ?? 'في الخزينة'));
        $type = strtolower((string)($c['type'] ?? 'incoming'));
        $due = substr((string)($c['dueDate'] ?? ($c['due_date'] ?? '')), 0, 10);
        $isPending = in_array($stStr, ['في الخزينة','في الخزنة','تحت التحصيل','برسم التحصيل','pending','PENDING'], true);
        $isBounced = in_array($stStr, ['مرتجع','مرتد','مرفوض','bounced','BOUNCED','REJECTED'], true);
        if ($isPending && $type === 'incoming') { $chIn += $amt; $chInCnt++; if ($due && $due <= $in30) $due30In += $amt; }
        if ($isPending && $type === 'outgoing') { $chOut += $amt; $chOutCnt++; if ($due && $due <= $in30) $due30Out += $amt; }
        if ($isBounced || ($isPending && $due && $due < $today)) $chBad++;
        $checks[] = [
            'checkNo' => (string)($c['checkNo'] ?? ($c['no'] ?? '-')),
            'type' => $type,
            'coa_code' => $type === 'incoming' ? '1104' : '2102',
            'partner' => (string)($c['partner'] ?? '-'),
            'bank' => (string)($c['bank'] ?? '-'),
            'dueDate' => $due ?: '-',
            'amount' => $amt,
            'status' => $stStr,
            'overdue' => ($isPending && $due && $due < $today)
        ];
    }
} catch (Throwable $e) {}

$safeTot = 0.0; $safeCnt = 0; $bankTot = 0.0; $bankCnt = 0;
foreach ($accounts as $a) {
    if ($a['kind'] === 'safe') { $safeTot += $a['balance']; $safeCnt++; }
    else { $bankTot += $a['balance']; $bankCnt++; }
}
$liqNow = round($safeTot + $bankTot, 2);

// True 30 / 60 / 90 Day Predictive Cash Forecast (#17)
$d30 = date('Y-m-d', strtotime('+30 days'));
$d60 = date('Y-m-d', strtotime('+60 days'));
$d90 = date('Y-m-d', strtotime('+90 days'));
$due60In = $due30In; $due60Out = $due30Out; $due90In = $due30In; $due90Out = $due30Out;
foreach ($checks as $ck) {
    $stL = mb_strtolower($ck['status']);
    $pend = !in_array($stL, ['cleared','collected','paid','cashed','cancelled','bounced','returned','rejected','محصل','مصروف','ملغي','مرتد','مرفوض'], true);
    if (!$pend || empty($ck['dueDate']) || $ck['dueDate'] === '-') continue;
    $isIn = (($ck['type'] ?? '') === 'incoming');
    if ($ck['dueDate'] > $d30 && $ck['dueDate'] <= $d60) {
        if ($isIn) { $due60In += $ck['amount']; $due90In += $ck['amount']; } else { $due60Out += $ck['amount']; $due90Out += $ck['amount']; }
    } elseif ($ck['dueDate'] > $d60 && $ck['dueDate'] <= $d90) {
        if ($isIn) $due90In += $ck['amount']; else $due90Out += $ck['amount'];
    }
}

// True Operating / Investing / Financing Cash Flow Statement (#15) from real treasury movements
$cfOpIn = 0.0; $cfOpOut = 0.0; $cfInvIn = 0.0; $cfInvOut = 0.0; $cfFinIn = 0.0; $cfFinOut = 0.0;
foreach ($movements as $m) {
    $txt = mb_strtolower(($m['party'] ?? '') . ' ' . ($m['note'] ?? '') . ' ' . ($m['type'] ?? ''));
    $in = (float)($m['in'] ?? 0); $out = (float)($m['out'] ?? 0);
    if (preg_match('/(أصل|أصول|معدات|سيار|عقار|مبنى|asset|equipment|fixed)/u', $txt)) {
        $cfInvIn += $in; $cfInvOut += $out;
    } elseif (preg_match('/(رأس مال|شريك|قرض|تمويل|سحب شخصي|أرباح موزعة|capital|partner|loan|equity)/u', $txt)) {
        $cfFinIn += $in; $cfFinOut += $out;
    } else {
        $cfOpIn += $in; $cfOpOut += $out;
    }
}
$cashFlowStmt = [
    'operating' => ['inflow' => round($cfOpIn, 2), 'outflow' => round($cfOpOut, 2), 'net' => round($cfOpIn - $cfOpOut, 2), 'coa' => '1101/1102 ← 4101/5101'],
    'investing' => ['inflow' => round($cfInvIn, 2), 'outflow' => round($cfInvOut, 2), 'net' => round($cfInvIn - $cfInvOut, 2), 'coa' => '1201-1203'],
    'financing' => ['inflow' => round($cfFinIn, 2), 'outflow' => round($cfFinOut, 2), 'net' => round($cfFinIn - $cfFinOut, 2), 'coa' => '3101/2201'],
    'net_change' => round(($cfOpIn - $cfOpOut) + ($cfInvIn - $cfInvOut) + ($cfFinIn - $cfFinOut), 2)
];

echo json_encode([
    'success' => true,
    'tenant_id' => $tid,
    'usd_rate' => $usdRate,
    'kpis' => [
        'safes_total' => round($safeTot, 2),
        'safes_count' => $safeCnt,
        'banks_total' => round($bankTot, 2),
        'banks_count' => $bankCnt,
        'liquidity_now' => $liqNow,
        'checks_in_total' => round($chIn, 2),
        'checks_in_count' => $chInCnt,
        'checks_out_total' => round($chOut, 2),
        'checks_out_count' => $chOutCnt,
        'checks_bad_count' => $chBad,
        'forecast_30d' => round($liqNow + $due30In - $due30Out, 2),
        'forecast_60d' => round($liqNow + $due60In - $due60Out, 2),
        'forecast_90d' => round($liqNow + $due90In - $due90Out, 2)
    ],
    'cash_flow_statement' => $cashFlowStmt,
    'accounts' => array_values($accounts),
    'movements' => $movements,
    'checks' => $checks
], JSON_UNESCAPED_UNICODE);
