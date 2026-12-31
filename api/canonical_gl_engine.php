<?php
/**
 * MAGAIEES ERP 2027 — Canonical 1-to-1 Desktop General Ledger Engine (PHP)
 * Mirrors js/app.js (`rebuildGLFromAllTables`) + js/general-ledger.js EXACTLY
 * so Mobile General Ledger, Account Balances, and Visual BI are a 100% COPY of Laptop.
 */

if (!function_exists('mgBuildCanonicalTenantGL')) {
    function mgBuildCanonicalTenantGL(PDO $pdo, int $tenantId, float $systemUsdRate = 6000.0): array {
        $rateFallback = $systemUsdRate > 1 ? $systemUsdRate : 6000.0;
        $num = static function ($v): float {
            if ($v === null || $v === false || $v === '') return 0.0;
            if (is_numeric($v)) return (float)$v;
            $c = str_replace(',', '', trim((string)$v));
            return is_numeric($c) ? (float)$c : 0.0;
        };
        $strOr = static function (...$vals): string {
            foreach ($vals as $v) {
                if (is_array($v)) {
                    $sub = $v['id'] ?? $v['accountId'] ?? $v['name'] ?? '';
                    if (is_scalar($sub) && trim((string)$sub) !== '') return trim((string)$sub);
                    continue;
                }
                if ($v !== null && $v !== false && is_scalar($v) && trim((string)$v) !== '') return trim((string)$v);
            }
            return '';
        };
        $effRate = static function ($item, float $txnRate = 0.0) use ($rateFallback, $num): float {
            $saved = $num($item['systemExchangeRate'] ?? $item['exchangeRate'] ?? 0);
            if ($saved > 1) return $saved;
            if ($txnRate > 1) return $txnRate;
            return $rateFallback;
        };
        $loadTable = static function (string $table) use ($pdo, $tenantId, $strOr): array {
            try {
                $st = $pdo->prepare("SELECT id, frontend_id, data, created_at FROM `$table` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
                $st->execute([$tenantId]);
            } catch (Throwable $e) {
                try {
                    $st = $pdo->prepare("SELECT id, data, created_at FROM `$table` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
                    $st->execute([$tenantId]);
                } catch (Throwable $e2) {
                    return [];
                }
            }
            $map = [];
            $seq = 0;
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode((string)($r['data'] ?? ''), true);
                if (!is_array($d)) continue;
                $seq++;
                if (empty($d['id']) && !empty($r['frontend_id'])) $d['id'] = $r['frontend_id'];
                if (empty($d['date']) && !empty($r['created_at'])) $d['date'] = substr((string)$r['created_at'], 0, 10);
                $k = $strOr($d['voucherNo'] ?? null, $d['invoiceNo'] ?? null, $d['returnNo'] ?? null, $d['receiptNo'] ?? null, $d['paymentNo'] ?? null, $d['id'] ?? null, '_r_' . $r['id'] . '_' . $seq);
                $map[$k] = $d;
            }
            $out = [];
            foreach ($map as $v) {
                if (!empty($v['deleted']) || !empty($v['isDeleted'])) continue;
                $out[] = $v;
            }
            return $out;
        };

        // 1. Register master accounts (Customers, Suppliers, Banks, Safes, Accounts)
        $accountMap = [];
        $nameMap = [];
        $openingByCanon = [];
        $openingFcByCanon = [];
        $openingRateByCanon = [];
        $openingCurrencyByCanon = [];
        $register = static function (array $rows, string $prefix, string $defaultBalType) use (&$accountMap, &$nameMap, &$openingByCanon, &$openingFcByCanon, &$openingRateByCanon, &$openingCurrencyByCanon, $num, $rateFallback) {
            foreach ($rows as $row) {
                $id = trim((string)($row['id'] ?? ''));
                $name = trim((string)($row['name'] ?? $row['bankName'] ?? $row['safeName'] ?? $row['accountName'] ?? ''));
                $code = trim((string)($row['code'] ?? ''));
                if ($id === '' && $name === '') continue;
                $canon = ($id !== '') ? (strpos($id, $prefix) === 0 ? $id : $prefix . $id) : ($prefix . mb_strtolower($name));
                $clean = preg_replace('/^(cust|supp|bank|safe|exp)-/i', '', $canon);
                foreach (array_filter([$canon, $id, $clean, $name, $code]) as $alias) {
                    $accountMap[mb_strtolower(trim((string)$alias))] = $canon;
                }
                if ($name !== '') $nameMap[$canon] = $name;

                // Canonical Dual-Currency Opening Balance Resolver (handles BOTH v2 SDG-base & legacy v1 FC-in-openingDebit records)
                $cur = strtoupper(trim((string)($row['currency'] ?? 'SDG'))) ?: 'SDG';
                $isForeign = ($cur !== 'SDG' && $cur !== 'ج.س');
                $savedRate = $num($row['exchangeRate'] ?? $row['exRate'] ?? $row['rate'] ?? 0);
                $effRate = $isForeign ? ($savedRate > 1 ? $savedRate : $rateFallback) : $rateFallback;

                $isV2 = ((int)($row['_openingBaseVersion'] ?? 0) >= 2) || array_key_exists('openingDebitFc', $row) || array_key_exists('openingCreditFc', $row);
                $opD = $num($row['openingDebit'] ?? 0);
                $opC = $num($row['openingCredit'] ?? 0);
                $hasRawOp = (isset($row['openingBalance']) && $row['openingBalance'] !== '') || (isset($row['opening_balance']) && $row['opening_balance'] !== '');
                $rawOp = (isset($row['openingBalance']) && $row['openingBalance'] !== '')
                    ? $num($row['openingBalance'])
                    : ((isset($row['opening_balance']) && $row['opening_balance'] !== '') ? $num($row['opening_balance']) : 0.0);
                $bt = strtolower(trim((string)($row['balance_type'] ?? $row['balanceType'] ?? $defaultBalType)));
                $isCreditNature = ($bt === 'credit');
                $hasExplicitZeroOp = (array_key_exists('openingDebit', $row) || array_key_exists('openingCredit', $row)) && $opD == 0.0 && $opC == 0.0 && !array_key_exists('openingBalanceFc', $row);

                $opVal = 0.0;
                $opFcVal = 0.0;

                if ($isV2) {
                    if ($opD > 0 || $opC > 0) {
                        $opVal = round($opD - $opC, 2);
                    } elseif ($hasRawOp && $rawOp != 0.0 && !$hasExplicitZeroOp) {
                        $opVal = round($isCreditNature ? -$rawOp : $rawOp, 2);
                    }
                    if ($isForeign && $effRate > 1) {
                        $dFc = $num($row['openingDebitFc'] ?? 0);
                        $cFc = $num($row['openingCreditFc'] ?? 0);
                        if (array_key_exists('openingDebitFc', $row) || array_key_exists('openingCreditFc', $row)) {
                            $opFcVal = round($dFc - $cFc, 2);
                        } elseif (isset($row['openingBalanceFc']) && $row['openingBalanceFc'] !== '') {
                            $fcRaw = $num($row['openingBalanceFc']);
                            $opFcVal = round($isCreditNature ? -$fcRaw : $fcRaw, 2);
                        } else {
                            $opFcVal = round($opVal / $effRate, 2);
                        }
                    } else {
                        $opFcVal = $effRate > 1 ? round($opVal / $effRate, 2) : 0.0;
                    }
                } elseif ($isForeign && $effRate > 1) {
                    $hasFc = array_key_exists('openingBalanceFc', $row) && $row['openingBalanceFc'] !== '' && $row['openingBalanceFc'] !== null;
                    $fcRaw = $hasFc ? $num($row['openingBalanceFc']) : 0.0;
                    $hasExplicitDC = ($opD > 0 || $opC > 0);
                    $rawMatchesFc = $hasFc && abs($rawOp - ($fcRaw * $effRate)) <= max(1.0, abs($rawOp) * 0.01);
                    $rawMatchesDc = $hasExplicitDC && $hasRawOp && abs(abs($rawOp) - abs($opD - $opC) * $effRate) <= max(1.0, abs($rawOp) * 0.02);
                    if ($hasExplicitDC && ($rawMatchesFc || $rawMatchesDc)) {
                        $opFcVal = round($opD - $opC, 2);
                        $opVal = round($opFcVal * $effRate, 2);
                    } elseif ($hasFc && $rawMatchesFc) {
                        $opVal = round($isCreditNature ? -$rawOp : $rawOp, 2);
                        $opFcVal = round($isCreditNature ? -$fcRaw : $fcRaw, 2);
                    } elseif ($hasExplicitDC) {
                        $opVal = round($opD - $opC, 2);
                        $opFcVal = round($opVal / $effRate, 2);
                    } elseif ($hasRawOp && $rawOp != 0.0 && !$hasExplicitZeroOp) {
                        $opVal = round($isCreditNature ? -$rawOp : $rawOp, 2);
                        $opFcVal = round($opVal / $effRate, 2);
                    }
                } else {
                    if ($opD > 0 || $opC > 0) {
                        $opVal = round($opD - $opC, 2);
                    } elseif ($hasRawOp && $rawOp != 0.0 && !$hasExplicitZeroOp) {
                        $opVal = round($isCreditNature ? -$rawOp : $rawOp, 2);
                    }
                    $opFcVal = $effRate > 1 ? round($opVal / $effRate, 2) : 0.0;
                }

                $openingByCanon[$canon] = $opVal;
                $openingFcByCanon[$canon] = $opFcVal;
                $openingRateByCanon[$canon] = $effRate;
                $openingCurrencyByCanon[$canon] = $cur;
            }
        };

        $custs = $loadTable('customers');
        $sups = $loadTable('suppliers');
        $banks = $loadTable('banks');
        $safes = $loadTable('safes');
        $accts = $loadTable('accounts');

        $register($custs, 'cust-', 'debit');
        $register($sups, 'supp-', 'credit');
        $register($banks, 'bank-', 'debit');
        $register($safes, 'safe-', 'debit');
        $register($accts, 'exp-', 'debit');

        $resolve = static function ($val, string $fallback = '') use (&$accountMap): string {
            if (is_array($val)) $val = $val['id'] ?? $val['accountId'] ?? $val['name'] ?? '';
            $s = trim((string)$val);
            if ($s === '') return $fallback;
            $lo = mb_strtolower($s);
            if (isset($accountMap[$lo])) return $accountMap[$lo];
            $cl = preg_replace('/^(cust|supp|bank|safe|exp)-/i', '', $lo);
            if (isset($accountMap[$cl])) return $accountMap[$cl];
            return $s;
        };

        $byAccount = [];
        $seqCounter = 0;
        $post = static function (string $rawAcc, string $date, string $time, string $ref, string $type, string $typeLabel, string $desc, float $debitSdg, float $creditSdg, float $rate) use (&$byAccount, &$seqCounter, $resolve) {
            if ($debitSdg <= 0.0001 && $creditSdg <= 0.0001) return;
            $canon = $resolve($rawAcc);
            if ($canon === '') return;
            $r = $rate > 1 ? $rate : 6000.0;
            $seqCounter++;
            $byAccount[$canon][] = [
                'date' => substr($date ?: date('Y-m-d'), 0, 10),
                'time' => $time ?: '00:00',
                'ref' => $ref,
                'type' => $type,
                'typeLabel' => $typeLabel,
                'desc' => $desc,
                'debitSdg' => round($debitSdg, 2),
                'creditSdg' => round($creditSdg, 2),
                'debitUsd' => round($debitSdg / $r, 2),
                'creditUsd' => round($creditSdg / $r, 2),
                'amountSdg' => round(max($debitSdg, $creditSdg), 2),
                '_seq' => $seqCounter
            ];
        };

        // 2. Single Receipts (`single_receipts`) — with atomic 6+ digit transferNo deduplication
        $postedInboundNos = [];
        $postedInboundIds = [];
        $postedTransferNos = [];
        foreach ($loadTable('single_receipts') as $v) {
            $inbId = !empty($v['inboundReceiptId']) ? (string)$v['inboundReceiptId'] : '';
            if ($inbId !== '' && isset($postedInboundIds[$inbId])) continue;
            $trDigits = preg_replace('/\D/', '', (string)($v['transferNo'] ?? $v['mobileTransferNo'] ?? $v['bankTransfers'][0]['transferNo'] ?? $v['bankTransfers'][0]['reference'] ?? ''));
            if (strlen($trDigits) >= 6) {
                if (isset($postedTransferNos[$trDigits])) continue;
                $postedTransferNos[$trDigits] = true;
            }
            $r = $effRate($v, $num($v['rate'] ?? 0));
            $cur = strtoupper((string)($v['currency'] ?? 'SDG'));
            $amtRaw = $num($v['amountLocal'] ?? $v['amountSdg'] ?? $v['amount'] ?? $v['totalAmount'] ?? 0);
            $amtSdg = (!isset($v['amountLocal']) && !isset($v['amountSdg']) && $cur === 'USD' && $amtRaw <= 50000) ? ($amtRaw * $r) : $amtRaw;
            $ref = $strOr($v['voucherNo'] ?? null, $v['id'] ?? null, 'SR');
            $postedInboundNos[strtoupper(trim($ref))] = true;
            if ($inbId !== '') $postedInboundIds[$inbId] = true;
            $dt = $strOr($v['date'] ?? null, date('Y-m-d'));
            $tm = $strOr($v['time'] ?? null, '00:00');
            $desc = $strOr($v['notes'] ?? null, $v['description'] ?? null, $v['statement'] ?? null, 'سند قبض مفرد #' . $ref);
            $fromRaw = $strOr($v['fromAccount'] ?? null, $v['fromAccountId'] ?? null, $v['customerId'] ?? null, $v['customerName'] ?? null);
            $toRaw = $strOr($v['toAccount'] ?? null, $v['toAccountId'] ?? null, 'safe-001');
            $from = $resolve($fromRaw);
            $to = $resolve($toRaw, 'safe-001');
            $bts = is_array($v['bankTransfers'] ?? null) ? $v['bankTransfers'] : [];
            if (count($bts) > 0) {
                $cashPart = $num($v['cashAmount'] ?? 0);
                if ($cur === 'USD' && $cashPart > 0 && $cashPart <= 50000) $cashPart *= $r;
                if ($cashPart > 0) {
                    if ($from !== '') $post($from, $dt, $tm, $ref, 'receipt', 'سند قبض', $desc, 0, $cashPart, $r);
                    $post($resolve($strOr($v['cashSafe'] ?? null, $toRaw, 'safe-001'), 'safe-001'), $dt, $tm, $ref, 'receipt', 'سند قبض', $desc, $cashPart, 0, $r);
                }
                foreach ($bts as $bt) {
                    $btR = $num($bt['exchangeRate'] ?? $bt['rate'] ?? 0) > 1 ? $num($bt['exchangeRate'] ?? $bt['rate']) : $r;
                    $ba = $num($bt['amountLocal'] ?? $bt['amount'] ?? 0);
                    if ($cur === 'USD' && !isset($bt['amountLocal']) && $ba > 0 && $ba <= 50000) $ba *= $btR;
                    if ($ba <= 0) continue;
                    if ($from !== '') $post($from, $dt, $tm, $ref, 'receipt', 'سند قبض', $desc, 0, $ba, $btR);
                    $bAcc = ($toRaw === 'bank-group' || $to === 'bank-group')
                        ? $resolve($strOr($bt['toBankAccountId'] ?? null, $bt['bankAccountId'] ?? null, $bt['bankId'] ?? null, $bt['bankName'] ?? null, 'bank-001'), 'bank-001')
                        : $to;
                    if ($bAcc !== '' && $bAcc !== 'bank-group') $post($bAcc, $dt, $tm, $ref, 'receipt', 'سند قبض', $desc, $ba, 0, $btR);
                }
            } else {
                if ($from !== '') $post($from, $dt, $tm, $ref, 'receipt', 'سند قبض', $desc, 0, $amtSdg, $r);
                if ($to !== '' && $to !== 'bank-group') $post($to, $dt, $tm, $ref, 'receipt', 'سند قبض', $desc, $amtSdg, 0, $r);
            }
        }

        // 3. Single Payments (`single_payments`)
        foreach ($loadTable('single_payments') as $v) {
            $r = $effRate($v, $num($v['rate'] ?? 0));
            $cur = strtoupper((string)($v['currency'] ?? 'SDG'));
            $amtRaw = $num($v['amountLocal'] ?? $v['amountSdg'] ?? $v['amount'] ?? $v['totalAmount'] ?? 0);
            $amtSdg = (!isset($v['amountLocal']) && !isset($v['amountSdg']) && $cur === 'USD' && $amtRaw <= 50000) ? ($amtRaw * $r) : $amtRaw;
            $ref = $strOr($v['voucherNo'] ?? null, $v['id'] ?? null, 'SP');
            $dt = $strOr($v['date'] ?? null, date('Y-m-d'));
            $tm = $strOr($v['time'] ?? null, '00:00');
            $desc = $strOr($v['notes'] ?? null, $v['description'] ?? null, $v['toStatement'] ?? null, 'سند صرف مفرد #' . $ref);
            $toRaw = $strOr($v['toAccount'] ?? null, $v['toAccountId'] ?? null, $v['supplierId'] ?? null, $v['beneficiaryName'] ?? null);
            $fromRaw = $strOr($v['fromAccount'] ?? null, $v['fromAccountId'] ?? null, 'safe-001');
            $to = $resolve($toRaw);
            $from = $resolve($fromRaw, 'safe-001');
            if ($to !== '' && $to !== 'bank-group') $post($to, $dt, $tm, $ref, 'payment', 'سند صرف', $desc, $amtSdg, 0, $r);
            $bts = is_array($v['bankTransfers'] ?? null) ? $v['bankTransfers'] : [];
            if (($fromRaw === 'bank-group' || $from === 'bank-group') && count($bts) > 0) {
                $cashPart = $num($v['cashAmount'] ?? 0);
                if ($cur === 'USD' && $cashPart > 0 && $cashPart <= 50000) $cashPart *= $r;
                if ($cashPart > 0) $post($resolve($strOr($v['cashSafe'] ?? null, 'safe-001'), 'safe-001'), $dt, $tm, $ref, 'payment', 'سند صرف', $desc, 0, $cashPart, $r);
                foreach ($bts as $bt) {
                    $ba = $num($bt['amountLocal'] ?? $bt['amount'] ?? 0);
                    if ($cur === 'USD' && !isset($bt['amountLocal']) && $ba > 0 && $ba <= 50000) $ba *= $r;
                    if ($ba <= 0) continue;
                    $bAcc = $resolve($strOr($bt['fromBankAccountId'] ?? null, $bt['bankAccountId'] ?? null, $bt['bankId'] ?? null, $bt['bankName'] ?? null, 'bank-001'), 'bank-001');
                    if ($bAcc !== '' && $bAcc !== 'bank-group') $post($bAcc, $dt, $tm, $ref, 'payment', 'سند صرف', $desc, 0, $ba, $r);
                }
            } elseif ($from !== '' && $from !== 'bank-group') {
                $post($from, $dt, $tm, $ref, 'payment', 'سند صرف', $desc, 0, $amtSdg, $r);
            }
        }

        // 4. Grouped Receipts (`receipts` — skip any voucher already emitted from `single_receipts`)
        foreach ($loadTable('receipts') as $v) {
            $r = $effRate($v, $num($v['rate'] ?? 0));
            $cur = strtoupper((string)($v['currency'] ?? 'SDG'));
            $ref = $strOr($v['voucherNo'] ?? null, $v['id'] ?? null, 'RV');
            $refUp = strtoupper(trim($ref));
            if ($refUp !== '' && isset($postedInboundNos[$refUp])) continue;
            if (!empty($v['inboundReceiptId']) && isset($postedInboundIds[(string)$v['inboundReceiptId']])) continue;
            $trDigitsG = preg_replace('/\D/', '', (string)($v['transferNo'] ?? $v['items'][0]['transferNo'] ?? $v['items'][0]['bankTransfers'][0]['transferNo'] ?? ''));
            if (strlen($trDigitsG) >= 6) {
                if (isset($postedTransferNos[$trDigitsG])) continue;
                $postedTransferNos[$trDigitsG] = true;
            }
            $postedInboundNos[$refUp] = true;
            if (!empty($v['inboundReceiptId'])) $postedInboundIds[(string)$v['inboundReceiptId']] = true;
            $dt = $strOr($v['date'] ?? null, date('Y-m-d'));
            $tm = $strOr($v['time'] ?? null, '00:00');
            $mainAcc = $resolve($strOr($v['toAccount'] ?? null, $v['mainAccount'] ?? null, $v['depositAccount'] ?? null, 'safe-001'), 'safe-001');
            if (!empty($v['items']) && is_array($v['items'])) {
                foreach ($v['items'] as $it) {
                    if (!is_array($it)) continue;
                    $ia = $num($it['amountLocal'] ?? $it['amount'] ?? $it['cashAmount'] ?? $it['bankAmount'] ?? 0);
                    if ($ia <= 0) $ia = $num($it['cashAmount'] ?? 0) + $num($it['bankAmount'] ?? 0) + $num($it['checkAmount'] ?? 0);
                    $iaSdg = ($cur === 'USD' && !isset($it['amountLocal']) && $ia <= 50000) ? ($ia * $r) : $ia;
                    $subAcc = $resolve($strOr($it['accountId'] ?? null, $it['account'] ?? null, $it['accountName'] ?? null));
                    $destAcc = $resolve($strOr($it['bankId'] ?? null, $it['safeId'] ?? null, $mainAcc), $mainAcc);
                    $desc = $strOr($it['notes'] ?? null, $it['description'] ?? null, $v['notes'] ?? null, 'سند قبض مجمّع #' . $ref);
                    if ($subAcc !== '') $post($subAcc, $dt, $tm, $ref, 'receipt', 'سند قبض', $desc, 0, $iaSdg, $r);
                    if ($destAcc !== '') $post($destAcc, $dt, $tm, $ref, 'receipt', 'سند قبض', $desc, $iaSdg, 0, $r);
                }
            } else {
                $amtRaw = $num($v['amountLocal'] ?? $v['amountSdg'] ?? $v['totalAmount'] ?? $v['amount'] ?? 0);
                $amtSdg = ($cur === 'USD' && !isset($v['amountLocal']) && $amtRaw <= 50000) ? ($amtRaw * $r) : $amtRaw;
                $from = $resolve($strOr($v['customerId'] ?? null, $v['fromAccount'] ?? null, $v['accountId'] ?? null, $v['customerName'] ?? null));
                $desc = $strOr($v['notes'] ?? null, $v['description'] ?? null, 'سند قبض #' . $ref);
                if ($from !== '') $post($from, $dt, $tm, $ref, 'receipt', 'سند قبض', $desc, 0, $amtSdg, $r);
                if ($mainAcc !== '') $post($mainAcc, $dt, $tm, $ref, 'receipt', 'سند قبض', $desc, $amtSdg, 0, $r);
            }
        }

        // 5. Grouped Payments (`payments` — multi-item `items[]`)
        foreach ($loadTable('payments') as $v) {
            $r = $effRate($v, $num($v['rate'] ?? 0));
            $cur = strtoupper((string)($v['currency'] ?? 'SDG'));
            $ref = $strOr($v['voucherNo'] ?? null, $v['id'] ?? null, 'PV');
            $dt = $strOr($v['date'] ?? null, date('Y-m-d'));
            $tm = $strOr($v['time'] ?? null, '00:00');
            $mainAcc = $resolve($strOr($v['fromAccount'] ?? null, $v['mainAccount'] ?? null, $v['withdrawalAccount'] ?? null, 'safe-001'), 'safe-001');
            if (!empty($v['items']) && is_array($v['items'])) {
                foreach ($v['items'] as $it) {
                    if (!is_array($it)) continue;
                    $ia = $num($it['amountLocal'] ?? $it['amount'] ?? 0);
                    if ($ia <= 0) $ia = $num($it['cashAmount'] ?? 0) + $num($it['bankAmount'] ?? 0) + $num($it['checkAmount'] ?? 0);
                    $iaSdg = ($cur === 'USD' && !isset($it['amountLocal']) && $ia <= 50000) ? ($ia * $r) : $ia;
                    $subAcc = $resolve($strOr($it['accountId'] ?? null, $it['account'] ?? null, $it['accountName'] ?? null));
                    $srcAcc = $resolve($strOr($it['bankId'] ?? null, $it['safeId'] ?? null, $mainAcc), $mainAcc);
                    $desc = $strOr($it['notes'] ?? null, $it['description'] ?? null, $v['notes'] ?? null, 'سند صرف مجمّع #' . $ref);
                    if ($subAcc !== '') $post($subAcc, $dt, $tm, $ref, 'payment', 'سند صرف', $desc, $iaSdg, 0, $r);
                    if ($srcAcc !== '') $post($srcAcc, $dt, $tm, $ref, 'payment', 'سند صرف', $desc, 0, $iaSdg, $r);
                }
            } else {
                $amtRaw = $num($v['amountLocal'] ?? $v['amountSdg'] ?? $v['totalAmount'] ?? $v['amount'] ?? 0);
                $amtSdg = ($cur === 'USD' && !isset($v['amountLocal']) && $amtRaw <= 50000) ? ($amtRaw * $r) : $amtRaw;
                $to = $resolve($strOr($v['supplierId'] ?? null, $v['toAccount'] ?? null, $v['accountId'] ?? null, $v['supplierName'] ?? null));
                $desc = $strOr($v['notes'] ?? null, $v['description'] ?? null, 'سند صرف #' . $ref);
                if ($to !== '') $post($to, $dt, $tm, $ref, 'payment', 'سند صرف', $desc, $amtSdg, 0, $r);
                if ($mainAcc !== '') $post($mainAcc, $dt, $tm, $ref, 'payment', 'سند صرف', $desc, 0, $amtSdg, $r);
            }
        }

        // 6. Sales Invoices (`sales_invoices` + cash/bank/cheque settlements)
        foreach ($loadTable('sales_invoices') as $inv) {
            if (!empty($inv['wasSplit']) || !empty($inv['isSplitParent'])) continue;
            $stLow = strtolower(trim((string)($inv['status'] ?? '')));
            if (in_array($stLow, ['preliminary', 'draft', 'split', 'archived', 'cancelled'], true) || strtolower(trim((string)($inv['saleType'] ?? ''))) === 'preliminary') continue;
            $r = $effRate($inv, $num($inv['exchangeRate'] ?? 0));
            $cur = strtoupper((string)($inv['currency'] ?? 'SDG'));
            $totRaw = $num($inv['grandTotal'] ?? $inv['totalAmount'] ?? $inv['total'] ?? $inv['netTotal'] ?? 0);
            $totSdg = ($cur === 'USD' && $totRaw <= 50000) ? ($totRaw * $r) : $totRaw;
            $ref = $strOr($inv['invoiceNo'] ?? null, $inv['id'] ?? null, 'INV');
            $dt = $strOr($inv['date'] ?? null, date('Y-m-d'));
            $tm = $strOr($inv['time'] ?? null, '00:00');
            $cust = $resolve($strOr($inv['customerId'] ?? null, $inv['customer_id'] ?? null, $inv['customerName'] ?? null, $inv['customer'] ?? null));
            $desc = $strOr($inv['notes'] ?? null, 'فاتورة مبيعات #' . $ref);
            if ($cust !== '') $post($cust, $dt, $tm, $ref, 'sale', 'فاتورة مبيعات', $desc, $totSdg, 0, $r);

            $hasLinked = !empty($inv['linkedFinancialVoucherNo']);
            $cashPaid = $hasLinked ? 0.0 : $num($inv['cashAmount'] ?? $inv['cashPaid'] ?? $inv['paidCash'] ?? $inv['paidAmount'] ?? 0);
            if ($cur === 'USD' && $cashPaid > 0 && $cashPaid <= 50000) $cashPaid *= $r;
            $pm = strtolower((string)($inv['paymentMethod'] ?? ''));
            if (!$hasLinked && $cashPaid <= 0 && ($pm === 'cash' || $pm === 'نقدي') && empty($inv['bankTransfers']) && empty($inv['cheques'])) {
                $cashPaid = $totSdg;
            }
            if ($cashPaid > 0) {
                $payAcc = $resolve($strOr($inv['cashSafe'] ?? null, $inv['paymentAccountId'] ?? null, $inv['safeId'] ?? null, 'safe-001'), 'safe-001');
                if ($cust !== '') $post($cust, $dt, $tm, $ref, 'sale_pay', 'سداد نقدي مبيعات', 'تحصيل فاتورة #' . $ref, 0, $cashPaid, $r);
                $post($payAcc, $dt, $tm, $ref, 'sale_pay', 'سداد نقدي مبيعات', 'تحصيل فاتورة #' . $ref, $cashPaid, 0, $r);
            }
            if (!$hasLinked && !empty($inv['bankTransfers']) && is_array($inv['bankTransfers'])) {
                foreach ($inv['bankTransfers'] as $bt) {
                    $ba = $num($bt['amount'] ?? $bt['amountLocal'] ?? 0);
                    if ($cur === 'USD' && $ba > 0 && $ba <= 50000) $ba *= $r;
                    if ($ba <= 0) continue;
                    $bAcc = $resolve($strOr($bt['bankAccountId'] ?? null, $bt['bankId'] ?? null, 'bank-001'), 'bank-001');
                    if ($cust !== '') $post($cust, $dt, $tm, $ref, 'sale_bank', 'تحويل بنكي مبيعات', 'تحويل فاتورة #' . $ref, 0, $ba, $r);
                    $post($bAcc, $dt, $tm, $ref, 'sale_bank', 'تحويل بنكي مبيعات', 'تحويل فاتورة #' . $ref, $ba, 0, $r);
                }
            }
        }

        // 7. Purchase Invoices (`purchase_invoices` + cash/bank settlements)
        foreach ($loadTable('purchase_invoices') as $inv) {
            if (!empty($inv['isGRN']) || ($inv['type'] ?? '') === 'purchase_receipt' || strpos((string)($inv['invoiceNo'] ?? ''), 'REC-') === 0) continue;
            $stLowP = strtolower(trim((string)($inv['status'] ?? '')));
            if (in_array($stLowP, ['preliminary', 'draft', 'split', 'archived', 'cancelled'], true)) continue;
            $r = $effRate($inv, $num($inv['exchangeRate'] ?? 0));
            $cur = strtoupper((string)($inv['currency'] ?? 'SDG'));
            $totRaw = $num($inv['grandTotal'] ?? $inv['totalAmount'] ?? $inv['total'] ?? $inv['netTotal'] ?? 0);
            $totSdg = ($cur === 'USD' && $totRaw <= 50000) ? ($totRaw * $r) : $totRaw;
            $ref = $strOr($inv['invoiceNo'] ?? null, $inv['id'] ?? null, 'PUR');
            $dt = $strOr($inv['date'] ?? null, date('Y-m-d'));
            $tm = $strOr($inv['time'] ?? null, '00:00');
            $supp = $resolve($strOr($inv['supplierId'] ?? null, $inv['supplier_id'] ?? null, $inv['supplierName'] ?? null, $inv['supplier'] ?? null));
            $desc = $strOr($inv['notes'] ?? null, 'فاتورة مشتريات #' . $ref);
            if ($supp !== '') $post($supp, $dt, $tm, $ref, 'purchase', 'فاتورة مشتريات', $desc, 0, $totSdg, $r);

            $hasLinkedP = !empty($inv['linkedFinancialVoucherNo']);
            $cashPaid = $hasLinkedP ? 0.0 : $num($inv['cashAmount'] ?? $inv['cashPaid'] ?? $inv['paidCash'] ?? $inv['paidAmount'] ?? 0);
            if ($cur === 'USD' && $cashPaid > 0 && $cashPaid <= 50000) $cashPaid *= $r;
            $pm = strtolower((string)($inv['paymentMethod'] ?? ''));
            if (!$hasLinkedP && $cashPaid <= 0 && ($pm === 'cash' || $pm === 'نقدي') && empty($inv['bankTransfers']) && empty($inv['cheques'])) {
                $cashPaid = $totSdg;
            }
            if ($cashPaid > 0) {
                $payAcc = $resolve($strOr($inv['cashSafe'] ?? null, $inv['paymentAccountId'] ?? null, $inv['safeId'] ?? null, 'safe-001'), 'safe-001');
                if ($supp !== '') $post($supp, $dt, $tm, $ref, 'pur_pay', 'سداد نقدي مشتريات', 'سداد فاتورة #' . $ref, $cashPaid, 0, $r);
                $post($payAcc, $dt, $tm, $ref, 'pur_pay', 'سداد نقدي مشتريات', 'سداد فاتورة #' . $ref, 0, $cashPaid, $r);
            }
            if (!$hasLinkedP && !empty($inv['bankTransfers']) && is_array($inv['bankTransfers'])) {
                foreach ($inv['bankTransfers'] as $bt) {
                    $ba = $num($bt['amount'] ?? $bt['amountLocal'] ?? 0);
                    if ($cur === 'USD' && $ba > 0 && $ba <= 50000) $ba *= $r;
                    if ($ba <= 0) continue;
                    $bAcc = $resolve($strOr($bt['bankAccountId'] ?? null, $bt['bankId'] ?? null, 'bank-001'), 'bank-001');
                    if ($supp !== '') $post($supp, $dt, $tm, $ref, 'pur_bank', 'تحويل بنكي مشتريات', 'تحويل فاتورة #' . $ref, $ba, 0, $r);
                    $post($bAcc, $dt, $tm, $ref, 'pur_bank', 'تحويل بنكي مشتريات', 'تحويل فاتورة #' . $ref, 0, $ba, $r);
                }
            }
        }

        // 8. Sales & Purchase Returns
        foreach ($loadTable('sales_returns') as $sr) {
            $r = $effRate($sr, $num($sr['exchangeRate'] ?? 0));
            $tot = $num($sr['grandTotal'] ?? $sr['total'] ?? $sr['netTotal'] ?? $sr['amount'] ?? 0);
            $ref = $strOr($sr['returnNo'] ?? null, $sr['invoiceNo'] ?? null, $sr['id'] ?? null, 'SR');
            $cust = $resolve($strOr($sr['customerId'] ?? null, $sr['customer_id'] ?? null, $sr['customerName'] ?? null));
            if ($cust !== '') $post($cust, $strOr($sr['date'] ?? null, date('Y-m-d')), $strOr($sr['time'] ?? null, '00:00'), $ref, 'sales_return', 'مرتجع مبيعات', $strOr($sr['notes'] ?? null, 'مرتجع مبيعات #' . $ref), 0, $tot, $r);
        }
        foreach ($loadTable('purchase_returns') as $pr) {
            $r = $effRate($pr, $num($pr['exchangeRate'] ?? 0));
            $tot = $num($pr['grandTotal'] ?? $pr['total'] ?? $pr['netTotal'] ?? $pr['amount'] ?? 0);
            $ref = $strOr($pr['returnNo'] ?? null, $pr['invoiceNo'] ?? null, $pr['id'] ?? null, 'PR');
            $supp = $resolve($strOr($pr['supplierId'] ?? null, $pr['supplier_id'] ?? null, $pr['supplierName'] ?? null));
            if ($supp !== '') $post($supp, $strOr($pr['date'] ?? null, date('Y-m-d')), $strOr($pr['time'] ?? null, '00:00'), $ref, 'purchase_return', 'مرتجع مشتريات', $strOr($pr['notes'] ?? null, 'مرتجع مشتريات #' . $ref), $tot, 0, $r);
        }

        // 9. Journal Vouchers (`journal_vouchers`)
        foreach ($loadTable('journal_vouchers') as $jv) {
            $r = $effRate($jv, $num($jv['rate'] ?? $jv['exchangeRate'] ?? 0));
            $ref = $strOr($jv['voucherNo'] ?? null, $jv['jvNo'] ?? null, $jv['id'] ?? null, 'JV');
            $dt = $strOr($jv['date'] ?? null, date('Y-m-d'));
            $tm = $strOr($jv['time'] ?? null, '00:00');
            $lines = $jv['entries'] ?? $jv['lines'] ?? $jv['items'] ?? [];
            if (is_array($lines)) {
                foreach ($lines as $ln) {
                    if (!is_array($ln)) continue;
                    $acc = $resolve($strOr($ln['accountId'] ?? null, $ln['account'] ?? null, $ln['accountName'] ?? null));
                    $dAmt = $num($ln['debitLocal'] ?? $ln['debit'] ?? 0);
                    $cAmt = $num($ln['creditLocal'] ?? $ln['credit'] ?? 0);
                    $desc = $strOr($ln['description'] ?? null, $ln['notes'] ?? null, $jv['notes'] ?? null, 'قيد يومية #' . $ref);
                    if ($acc !== '') $post($acc, $dt, $tm, $ref, 'journal', 'قيد يومية', $desc, $dAmt, $cAmt, $r);
                }
            }
        }

        // 10. Safe & Bank Transfers (`safe_transfers`, `bank_transfers`)
        foreach (['safe_transfers' => 'تحويل خزينة', 'bank_transfers' => 'تحويل بنكي'] as $tName => $tLbl) {
            foreach ($loadTable($tName) as $tr) {
                $r = $effRate($tr, $num($tr['exchangeRate'] ?? 0));
                $amt = $num($tr['amountLocal'] ?? $tr['amountSdg'] ?? $tr['amount'] ?? 0);
                $ref = $strOr($tr['transferNo'] ?? null, $tr['voucherNo'] ?? null, $tr['id'] ?? null, 'TR');
                $dt = $strOr($tr['date'] ?? null, date('Y-m-d'));
                $tm = $strOr($tr['time'] ?? null, '00:00');
                $from = $resolve($strOr($tr['fromAccountId'] ?? null, $tr['fromAccount'] ?? null, $tr['fromSafeId'] ?? null, $tr['fromBankId'] ?? null));
                $to = $resolve($strOr($tr['toAccountId'] ?? null, $tr['toAccount'] ?? null, $tr['toSafeId'] ?? null, $tr['toBankId'] ?? null));
                $desc = $strOr($tr['notes'] ?? null, $tLbl . ' #' . $ref);
                if ($from !== '') $post($from, $dt, $tm, $ref, 'transfer', $tLbl, $desc, 0, $amt, $r);
                if ($to !== '') $post($to, $dt, $tm, $ref, 'transfer', $tLbl, $desc, $amt, 0, $r);
            }
        }

        // 11. Verified/Reconciled Inbound Bankak Receipts (if not already in `receipts`)
        try {
            $stInb = $pdo->prepare("SELECT id, customer_id, customer_name, bank_code, bank_name, amount, currency, voucher_no, receipt_date, created_at FROM inbound_bank_receipts WHERE tenant_id = ? AND status IN ('verified','reconciled') AND amount > 0");
            $stInb->execute([(string)$tenantId]);
            while ($ir = $stInb->fetch(PDO::FETCH_ASSOC)) {
                $vNo = trim((string)($ir['voucher_no'] ?? ''));
                if ($vNo === '' || isset($postedInboundNos[strtoupper($vNo)]) || isset($postedInboundIds[(string)($ir['id'] ?? '')])) continue;
                $amt = $num($ir['amount'] ?? 0);
                if ($amt <= 0) continue;
                $dt = substr((string)($ir['receipt_date'] ?: $ir['created_at'] ?: date('Y-m-d')), 0, 10);
                $cust = $resolve($strOr($ir['customer_id'] ?? null, $ir['customer_name'] ?? null));
                $bank = $resolve($strOr($ir['bank_code'] ?? null, $ir['bank_name'] ?? null, 'bank-001'), 'bank-001');
                if ($cust !== '') $post($cust, $dt, '00:00', $vNo, 'receipt', 'إشعار بنكك مرحل', 'إشعار تحويل بنكك #' . $vNo, 0, $amt, $rateFallback);
                if ($bank !== '') $post($bank, $dt, '00:00', $vNo, 'receipt', 'إشعار بنكك مرحل', 'إشعار تحويل بنكك #' . $vNo, $amt, 0, $rateFallback);
            }
        } catch (Throwable $e) {}

        // 12. Sort chronologically & compute exact running balances per account (1-to-1 with general-ledger.js)
        $accountsOut = [];
        $allCanonKeys = array_unique(array_merge(array_keys($openingByCanon), array_keys($byAccount)));
        foreach ($allCanonKeys as $canon) {
            $opSdg = (float)($openingByCanon[$canon] ?? 0.0);
            $opRate = (float)($openingRateByCanon[$canon] ?? 0.0);
            if ($opRate <= 1.0) $opRate = $rateFallback;
            $opCur = (string)($openingCurrencyByCanon[$canon] ?? 'SDG');
            $opUsd = array_key_exists($canon, $openingFcByCanon)
                ? (float)$openingFcByCanon[$canon]
                : ($opRate > 1.0 ? round($opSdg / $opRate, 2) : 0.0);
            $rows = $byAccount[$canon] ?? [];
            usort($rows, static function ($a, $b) {
                $cmp = strcmp(($a['date'] ?? '') . ' ' . ($a['time'] ?? '00:00'), ($b['date'] ?? '') . ' ' . ($b['time'] ?? '00:00'));
                if ($cmp === 0) $cmp = strnatcasecmp((string)($a['ref'] ?? ''), (string)($b['ref'] ?? ''));
                return $cmp !== 0 ? $cmp : (($a['_seq'] ?? 0) <=> ($b['_seq'] ?? 0));
            });

            $runSdg = $opSdg;
            $runUsd = $opUsd;
            $totDebit = 0.0;
            $totCredit = 0.0;
            $finalMovs = [];
            if (abs($opSdg) > 0.005 || abs($opUsd) > 0.005) {
                $finalMovs[] = [
                    'date' => '2026-01-01',
                    'ref' => 'OP-BAL',
                    'type' => 'opening',
                    'typeLabel' => 'رصيد افتتاحي',
                    'desc' => ($opCur !== 'SDG') ? ("رصيد افتتاحي مرحّل ({$opCur} @ " . number_format($opRate, 0) . ')') : 'رصيد افتتاحي مرحّل',
                    'rate' => $opRate,
                    'currency' => $opCur,
                    'debitSdg' => $opSdg > 0 ? round($opSdg, 2) : 0,
                    'creditSdg' => $opSdg < 0 ? round(abs($opSdg), 2) : 0,
                    'debitUsd' => $opUsd > 0 ? round($opUsd, 2) : 0,
                    'creditUsd' => $opUsd < 0 ? round(abs($opUsd), 2) : 0,
                    'amountSdg' => round(abs($opSdg), 2),
                    'runningSdg' => round($runSdg, 2),
                    'runningUsd' => round($runUsd, 2),
                    'balanceUsd' => round($runUsd, 2)
                ];
            }
            foreach ($rows as $m) {
                $totDebit += $m['debitSdg'];
                $totCredit += $m['creditSdg'];
                $runSdg += ($m['debitSdg'] - $m['creditSdg']);
                $runUsd += ((float)($m['debitUsd'] ?? 0) - (float)($m['creditUsd'] ?? 0));
                if (abs($runSdg) < 0.005) { $runSdg = 0.0; $runUsd = 0.0; }
                unset($m['_seq']);
                $m['runningSdg'] = round($runSdg, 2);
                $m['runningUsd'] = round($runUsd, 2);
                $m['balanceUsd'] = round($runUsd, 2);
                $finalMovs[] = $m;
            }
            $accountsOut[$canon] = [
                'canonicalId' => $canon,
                'name' => $nameMap[$canon] ?? $canon,
                'currency' => $opCur,
                'openingRate' => $opRate,
                'openingSdg' => round($opSdg, 2),
                'openingUsd' => round($opUsd, 2),
                'totalDebitSdg' => round($totDebit, 2),
                'totalCreditSdg' => round($totCredit, 2),
                'endingSdg' => round($runSdg, 2),
                'endingUsd' => round($runUsd, 2),
                'movements' => $finalMovs
            ];
        }

        return [
            'accounts' => $accountsOut,
            'accountMap' => $accountMap
        ];
    }
}
