<?php
/**
 * ⚖️ Deterministic Server-Side Balance Reconciliation Engine (محرك إعادة احتساب ومطابقة الأرصدة الحقيقية)
 * Rebuilds customers, suppliers, safes, and banks `currentBalance` cleanly from:
 * openingBalance + active sales/purchase invoices + active single/multi vouchers + journal vouchers.
 */
if (!function_exists('reconcileTenantBalances')) {
    function reconcileTenantBalances(PDO $pdo, int $tenantId, bool $apply = false, ?string $backupPath = null): array {
        $defFx = 6000.0;
        try {
            $v = (float)$pdo->query("SELECT setting_value FROM global_settings WHERE setting_key IN ('currency_rate_usd','erp_rate_usd','erp_exchange_rate_usd') ORDER BY updated_at DESC LIMIT 1")->fetchColumn();
            if ($v > 1) $defFx = $v;
        } catch (Throwable $e) {}

        $toSdg = static function(float $amt, string $cur, float $rate) use ($defFx): float {
            $c = strtoupper(trim($cur ?: 'SDG'));
            if ($c === 'SDG' || $c === 'ج.س') return $amt;
            $r = ($rate > 1 && $rate < 100000) ? $rate : $defFx;
            return $amt * $r;
        };

        $tables = ['customers', 'suppliers', 'safes', 'banks'];
        $entities = [];
        $index = []; // table => [lookupKey => rowId]

        foreach ($tables as $tbl) {
            $entities[$tbl] = [];
            $index[$tbl] = [];
            $st = $pdo->prepare("SELECT id, frontend_id, data FROM `$tbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $st->execute([$tenantId]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '{}', true);
                if (!is_array($d) || !empty($d['deleted'])) continue;
                $rowId = (int)$r['id'];
                $op = (float)($d['openingBalance'] ?? ($d['opening_balance'] ?? 0));
                $oldCur = (float)($d['currentBalance'] ?? ($d['balance'] ?? $op));
                $entities[$tbl][$rowId] = [
                    'rowId' => $rowId,
                    'name' => trim((string)($d['name'] ?? ($d['safeName'] ?? ($d['bankName'] ?? '')))),
                    'oldBal' => round($oldCur, 2),
                    'newBal' => round($op, 2),
                    'opening' => round($op, 2),
                    'data' => $d
                ];
                $keys = array_filter([
                    (string)$rowId,
                    trim((string)($r['frontend_id'] ?? '')),
                    trim((string)($d['id'] ?? '')),
                    trim((string)($d['code'] ?? '')),
                    mb_strtolower(trim((string)($d['name'] ?? ($d['safeName'] ?? ($d['bankName'] ?? '')))))
                ]);
                foreach ($keys as $k) {
                    if ($k !== '' && !isset($index[$tbl][$k])) $index[$tbl][$k] = $rowId;
                }
            }
        }

        $toStr = static function($v): string {
            if (is_array($v)) {
                foreach (['id','accountId','account','accountName','name','label'] as $k) {
                    if (isset($v[$k]) && is_scalar($v[$k]) && trim((string)$v[$k]) !== '') return trim((string)$v[$k]);
                }
                foreach ($v as $it) { if (is_scalar($it) && trim((string)$it) !== '') return trim((string)$it); }
                return '';
            }
            return is_scalar($v) ? trim((string)$v) : '';
        };
        $resolve = static function($raw, array $preferTables) use ($index, $toStr): ?array {
            $s = $toStr($raw);
            if ($s === '' || $s === 'walk-in' || $s === 'حسابات فرعية متعددة') return null;
            $pref = '';
            if (preg_match('/^(cust|supp|bank|safe)-(.+)$/i', $s, $m)) {
                $pref = strtolower($m[1]);
                $s = trim($m[2]);
            }
            $clean = trim(preg_replace('/\s*\(.*$/u', '', $s));
            $cands = array_values(array_unique(array_filter([$s, $clean, mb_strtolower($s), mb_strtolower($clean)])));
            $order = $preferTables;
            if ($pref === 'cust') $order = ['customers'];
            elseif ($pref === 'supp') $order = ['suppliers'];
            elseif ($pref === 'bank') $order = ['banks'];
            elseif ($pref === 'safe') $order = ['safes'];
            foreach ($order as $t) {
                foreach ($cands as $c) {
                    if (isset($index[$t][$c])) return [$t, $index[$t][$c]];
                }
            }
            return null;
        };

        $addDelta = static function(?array $hit, float $debitNormalDelta) use (&$entities): void {
            if (!$hit || abs($debitNormalDelta) < 0.005) return;
            [$t, $rid] = $hit;
            // Suppliers are credit-normal (credit increases supplier balance, debit decreases it)
            $d = ($t === 'suppliers') ? -$debitNormalDelta : $debitNormalDelta;
            $entities[$t][$rid]['newBal'] = round($entities[$t][$rid]['newBal'] + $d, 2);
        };

        // 1. Sales Invoices (excluding preliminary/draft/archived split parents)
        try {
            $st = $pdo->prepare("SELECT data FROM sales_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $st->execute([$tenantId]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '{}', true);
                if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                $stStr = strtolower(trim((string)($d['status'] ?? '')));
                $sType = strtolower(trim((string)($d['saleType'] ?? '')));
                if (in_array($stStr, ['preliminary','draft','split','archived','cancelled'], true) || $sType === 'preliminary' || !empty($d['isSplitParent'])) continue;
                $isRet = !empty($d['isReturn']) || $stStr === 'returned' || stripos((string)($d['type'] ?? ''), 'return') !== false;
                $cur = (string)($d['currency'] ?? 'SDG');
                $rate = (float)($d['exchangeRate'] ?? ($d['currencyRate'] ?? 1));
                $grand = abs((float)($d['grandTotal'] ?? ($d['netTotal'] ?? ($d['total'] ?? 0))));
                if ($grand <= 0) continue;
                $grandSdg = $toSdg($grand, $cur, $rate);
                $sign = $isRet ? -1.0 : 1.0;

                $custKey = (string)($d['customer'] ?? ($d['customerId'] ?? ($d['customerName'] ?? '')));
                $pm = strtolower(trim((string)($d['paymentMethod'] ?? 'credit')));
                $hasLinkedVoucher = !empty($d['linkedFinancialVoucherNo']);

                // If invoice has a linked financial voucher, the voucher will carry the cash/bank side; credit remaining hits customer
                $paidNowSdg = 0.0;
                if (!$hasLinkedVoucher && $pm !== 'credit' && $pm !== 'check' && $pm !== 'cheque') {
                    $cashRaw = (float)($d['cashAmount'] ?? 0);
                    $bts = is_array($d['bankTransfers'] ?? null) ? $d['bankTransfers'] : [];
                    if ($cashRaw > 0 || count($bts) > 0) {
                        if ($cashRaw > 0) {
                            $cSdg = $toSdg($cashRaw, $cur, $rate);
                            $paidNowSdg += $cSdg;
                            $addDelta($resolve((string)($d['cashSafe'] ?? ($d['paymentAccountId'] ?? '')), ['safes','banks']), $sign * $cSdg);
                        }
                        foreach ($bts as $bt) {
                            $bAmt = (float)($bt['amount'] ?? 0);
                            if ($bAmt > 0) {
                                $bSdg = $toSdg($bAmt, $cur, $rate);
                                $paidNowSdg += $bSdg;
                                $addDelta($resolve((string)($bt['bankAccountId'] ?? ($bt['bankId'] ?? ($bt['bankName'] ?? ''))), ['banks','safes']), $sign * $bSdg);
                            }
                        }
                    } elseif (in_array($pm, ['cash','bank','mobile'], true)) {
                        $paidNowSdg = $grandSdg;
                        $addDelta($resolve((string)($d['paymentAccountId'] ?? ($d['cashSafe'] ?? '')), $pm === 'bank' ? ['banks','safes'] : ['safes','banks']), $sign * $grandSdg);
                    }
                }
                $remCust = $hasLinkedVoucher ? $grandSdg : ($grandSdg - $paidNowSdg);
                if (abs($remCust) > 0.005) {
                    $addDelta($resolve($custKey, ['customers','suppliers']), $sign * $remCust);
                }
            }
        } catch (Throwable $e) {}

        // 2. Purchase Invoices (excluding GRN/preliminary/draft/archived split parents)
        try {
            $st = $pdo->prepare("SELECT data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $st->execute([$tenantId]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '{}', true);
                if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted']) || !empty($d['isGRN'])) continue;
                $stStr = strtolower(trim((string)($d['status'] ?? '')));
                if (in_array($stStr, ['preliminary','draft','split','archived','cancelled'], true) || ($d['type'] ?? '') === 'purchase_receipt') continue;
                $isRet = !empty($d['isReturn']) || $stStr === 'returned' || stripos((string)($d['type'] ?? ''), 'return') !== false;
                $cur = (string)($d['currency'] ?? 'SDG');
                $rate = (float)($d['exchangeRate'] ?? ($d['currencyRate'] ?? 1));
                $grand = abs((float)($d['grandTotal'] ?? ($d['netTotal'] ?? ($d['total'] ?? 0))));
                if ($grand <= 0) continue;
                $grandSdg = $toSdg($grand, $cur, $rate);
                $sign = $isRet ? -1.0 : 1.0;

                $supKey = (string)($d['supplier'] ?? ($d['supplierId'] ?? ($d['customer'] ?? ($d['supplierName'] ?? ''))));
                $pm = strtolower(trim((string)($d['paymentMethod'] ?? 'credit')));
                $hasLinkedVoucher = !empty($d['linkedFinancialVoucherNo']);

                $paidNowSdg = 0.0;
                if (!$hasLinkedVoucher && $pm !== 'credit' && $pm !== 'check' && $pm !== 'cheque') {
                    $cashRaw = (float)($d['cashAmount'] ?? 0);
                    $bts = is_array($d['bankTransfers'] ?? null) ? $d['bankTransfers'] : [];
                    if ($cashRaw > 0 || count($bts) > 0) {
                        if ($cashRaw > 0) {
                            $cSdg = $toSdg($cashRaw, $cur, $rate);
                            $paidNowSdg += $cSdg;
                            $addDelta($resolve((string)($d['cashSafe'] ?? ($d['paymentAccountId'] ?? '')), ['safes','banks']), -$sign * $cSdg);
                        }
                        foreach ($bts as $bt) {
                            $bAmt = (float)($bt['amount'] ?? 0);
                            if ($bAmt > 0) {
                                $bSdg = $toSdg($bAmt, $cur, $rate);
                                $paidNowSdg += $bSdg;
                                $addDelta($resolve((string)($bt['bankAccountId'] ?? ($bt['bankId'] ?? ($bt['bankName'] ?? ''))), ['banks','safes']), -$sign * $bSdg);
                            }
                        }
                    } elseif (in_array($pm, ['cash','bank','mobile'], true)) {
                        $paidNowSdg = $grandSdg;
                        $addDelta($resolve((string)($d['paymentAccountId'] ?? ($d['cashSafe'] ?? '')), $pm === 'bank' ? ['banks','safes'] : ['safes','banks']), -$sign * $grandSdg);
                    }
                }
                $remSup = $hasLinkedVoucher ? $grandSdg : ($grandSdg - $paidNowSdg);
                if (abs($remSup) > 0.005) {
                    // Purchase credits supplier -> debit-normal delta is NEGATIVE so supplier credit balance INCREASES
                    $addDelta($resolve($supKey, ['suppliers','customers']), -$sign * $remSup);
                }
            }
        } catch (Throwable $e) {}

        // 3. Single & Multi Financial Vouchers (deduplicated by voucherNo/id)
        $seenVouchers = [];
        foreach (['single_payments', 'single_receipts', 'receipts', 'payments'] as $vTbl) {
            try {
                $st = $pdo->prepare("SELECT data FROM `$vTbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $st->execute([$tenantId]);
                while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode($r['data'] ?? '{}', true);
                    if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                    $vKey = trim((string)($d['voucherNo'] ?? ($d['id'] ?? '')));
                    if ($vKey !== '' && isset($seenVouchers[$vKey])) continue;
                    if ($vKey !== '') $seenVouchers[$vKey] = true;

                    $cur = (string)($d['currency'] ?? 'SDG');
                    $rate = (float)($d['exchangeRate'] ?? ($d['rate'] ?? 1));
                    $rawLocal = (float)($d['amountLocal'] ?? ($d['sdg'] ?? 0));
                    $rawAmt = (float)($d['amount'] ?? ($d['totalAmount'] ?? ($d['total'] ?? 0)));
                    $amtSdg = ($rawLocal > 0) ? $rawLocal : $toSdg($rawAmt, $cur, $rate);
                    if ($amtSdg <= 0 && empty($d['items'])) continue;

                    $vType = strtolower(trim((string)($d['type'] ?? ($d['voucherType'] ?? ($vTbl === 'receipts' || $vTbl === 'single_receipts' ? 'receipt' : 'payment')))));
                    $isRec = (strpos($vType, 'receipt') !== false || strpos($vType, 'قبض') !== false);

                    if (!empty($d['isGrouped']) && !empty($d['items']) && is_array($d['items'])) {
                        $mainAcc = (string)($d['mainAccount'] ?? ($isRec ? ($d['toAccount'] ?? '') : ($d['fromAccount'] ?? '')));
                        foreach ($d['items'] as $it) {
                            if (!is_array($it)) continue;
                            $subCur = (string)($it['currency'] ?? $cur);
                            $subRate = (float)($it['exchangeRate'] ?? $rate);
                            $subAcc = (string)($it['accountId'] ?? ($it['account'] ?? ($it['accountName'] ?? '')));
                            $cashA = $toSdg((float)($it['cashAmount'] ?? 0), $subCur, $subRate);
                            $bankA = $toSdg((float)($it['bankAmount'] ?? 0), $subCur, $subRate);
                            $totSub = $cashA + $bankA;
                            if ($totSub <= 0) $totSub = $toSdg((float)($it['amount'] ?? 0), $subCur, $subRate);
                            if ($totSub <= 0) continue;
                            if ($cashA > 0) $addDelta($resolve((string)($it['cashSafe'] ?? $mainAcc), ['safes','banks']), $isRec ? $cashA : -$cashA);
                            if ($bankA > 0) $addDelta($resolve((string)($it['bankName'] ?? $mainAcc), ['banks','safes']), $isRec ? $bankA : -$bankA);
                            if ($cashA <= 0 && $bankA <= 0) $addDelta($resolve($mainAcc, ['safes','banks']), $isRec ? $totSub : -$totSub);
                            $addDelta($resolve($subAcc, $isRec ? ['customers','suppliers','safes','banks'] : ['suppliers','customers','safes','banks']), $isRec ? -$totSub : $totSub);
                        }
                    } else {
                        $fromAcc = $toStr($d['fromAccount'] ?? ($d['fromAccountName'] ?? ($d['from'] ?? '')));
                        $toAcc = $toStr($d['toAccount'] ?? ($d['toAccountName'] ?? ($d['to'] ?? ($d['beneficiaryName'] ?? ''))));
                        $bts = is_array($d['bankTransfers'] ?? null) ? $d['bankTransfers'] : [];
                        if ($fromAcc === 'bank-group' && count($bts) > 0) {
                            $cashA = $toSdg((float)($d['cashAmount'] ?? 0), $cur, $rate);
                            if ($cashA > 0) $addDelta($resolve((string)($d['cashSafe'] ?? 'safe-001'), ['safes','banks']), -$cashA);
                            foreach ($bts as $bt) {
                                $ba = isset($bt['amountLocal']) ? (float)$bt['amountLocal'] : $toSdg((float)($bt['amount'] ?? 0), $cur, $rate);
                                if ($ba > 0) $addDelta($resolve((string)($bt['fromBankAccountId'] ?? $bt['bankAccountId'] ?? $bt['bankId'] ?? $bt['bankName'] ?? ''), ['banks','safes']), -$ba);
                            }
                            if ($toAcc !== '' && $toAcc !== 'bank-group') $addDelta($resolve($toAcc, ['suppliers','customers','safes','banks']), $amtSdg);
                        } elseif ($toAcc === 'bank-group' && count($bts) > 0) {
                            $cashA = $toSdg((float)($d['cashAmount'] ?? 0), $cur, $rate);
                            if ($cashA > 0) $addDelta($resolve((string)($d['cashSafe'] ?? 'safe-001'), ['safes','banks']), $cashA);
                            foreach ($bts as $bt) {
                                $ba = isset($bt['amountLocal']) ? (float)$bt['amountLocal'] : $toSdg((float)($bt['amount'] ?? 0), $cur, $rate);
                                if ($ba > 0) $addDelta($resolve((string)($bt['toBankAccountId'] ?? $bt['bankAccountId'] ?? $bt['bankId'] ?? $bt['bankName'] ?? ''), ['banks','safes']), $ba);
                            }
                            if ($fromAcc !== '' && $fromAcc !== 'bank-group') $addDelta($resolve($fromAcc, ['customers','suppliers','safes','banks']), -$amtSdg);
                        } elseif ($fromAcc !== '' && $toAcc !== '') {
                            $addDelta($resolve($fromAcc, ['safes','banks','customers','suppliers']), -$amtSdg);
                            $addDelta($resolve($toAcc, ['customers','suppliers','safes','banks']), $amtSdg);
                        }
                    }
                }
            } catch (Throwable $e) {}
        }

        // 4. Journal Vouchers (manual JVs only)
        try {
            $st = $pdo->prepare("SELECT data FROM journal_vouchers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $st->execute([$tenantId]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '{}', true);
                if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                $lines = is_array($d['lines'] ?? null) ? $d['lines'] : (is_array($d['rows'] ?? null) ? $d['rows'] : []);
                foreach ($lines as $ln) {
                    $acc = (string)($ln['account'] ?? ($ln['accountId'] ?? ($ln['accountName'] ?? '')));
                    $dr = (float)($ln['debit'] ?? 0);
                    $cr = (float)($ln['credit'] ?? 0);
                    if (abs($dr - $cr) > 0.005) {
                        $addDelta($resolve($acc, ['customers','suppliers','safes','banks']), $dr - $cr);
                    }
                }
            }
        } catch (Throwable $e) {}

        $summary = [];
        $backupSnap = [];
        foreach ($tables as $tbl) {
            $changed = 0; $oldSum = 0.0; $newSum = 0.0;
            $topDiffs = [];
            foreach ($entities[$tbl] as $rid => $info) {
                $oldSum += $info['oldBal'];
                $newSum += $info['newBal'];
                $diff = round($info['newBal'] - $info['oldBal'], 2);
                if (abs($diff) > 0.01) {
                    $changed++;
                    $backupSnap[$tbl][$rid] = ['name' => $info['name'], 'oldBal' => $info['oldBal'], 'newBal' => $info['newBal']];
                    $topDiffs[] = ['id' => $rid, 'name' => $info['name'], 'old' => $info['oldBal'], 'new' => $info['newBal'], 'diff' => $diff];
                    if ($apply) {
                        $obj = $info['data'];
                        $obj['currentBalance'] = $info['newBal'];
                        $obj['balance'] = $info['newBal'];
                        $obj['reconciledAt'] = date('Y-m-d H:i:s');
                        $pdo->prepare("UPDATE `$tbl` SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([json_encode($obj, JSON_UNESCAPED_UNICODE), $rid, $tenantId]);
                    }
                }
            }
            usort($topDiffs, static fn($a,$b) => abs($b['diff']) <=> abs($a['diff']));
            $summary[$tbl] = [
                'count' => count($entities[$tbl]),
                'changed' => $changed,
                'oldSum' => round($oldSum, 2),
                'newSum' => round($newSum, 2),
                'topDiffs' => array_slice($topDiffs, 0, 5)
            ];
        }

        if ($apply && $backupPath) {
            @mkdir(dirname($backupPath), 0777, true);
            @file_put_contents($backupPath, json_encode(['tenant_id' => $tenantId, 'ts' => date('c'), 'changes' => $backupSnap], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        }
        return $summary;
    }
}
