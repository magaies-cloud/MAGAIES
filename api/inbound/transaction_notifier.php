<?php
/**
 * =============================================================================
 * MAGAIEES ERP — Unified Server-Side Transactional WhatsApp Notification Engine
 * محرك الإشعارات المالية الآلي الموحّد (مبيعات / مشتريات / تسليم بضائع / استلام / صرف)
 * =============================================================================
 * Guarantees R1, R7, R8, R10 identically across Laptop, Mobile Suite, Desktop-on-Mobile,
 * and Offline Flush — with zero reliance on browser localStorage toggles:
 *  - Covers: sales_invoices, purchase_invoices, delivery_notes, single_receipts,
 *            receipts, single_payments, payments
 *  - Strictly respects R1 ("متوقف" / statementAccessMode === 'disabled' -> ZERO messages)
 *  - Strictly enforces At-Most-Once Idempotency (`whatsapp_tx_dispatch_log` UNIQUE key)
 *  - Skips drafts/proforma/deleted/historical imports and `whatsapp_inbound` duplicates
 *  - Appends Unified Governance Footer (R7 `https://elsajana.com` + R8 15-day Bourse throttle)
 *  - Backed by Transactional Outbox (`whatsapp_message_outbox`) for zero silent failures
 */

require_once __DIR__ . '/governance_core.php';

if (!function_exists('mgWaTxSupportedTables')) {
    function mgWaTxSupportedTables(): array {
        return [
            'sales_invoices',
            'purchase_invoices',
            'delivery_notes',
            'single_receipts',
            'receipts',
            'single_payments',
            'payments',
        ];
    }

    function mgWaTxNormalizePhone(string $raw): string {
        $digits = preg_replace('/\D+/', '', govNormalizeDigits(trim($raw)));
        if ($digits === '') return '';
        if (strpos($digits, '00') === 0) $digits = substr($digits, 2);
        if (strlen($digits) === 10 && $digits[0] === '0' && ($digits[1] === '9' || $digits[1] === '1')) {
            $digits = '249' . substr($digits, 1);
        } elseif (strlen($digits) === 9 && ($digits[0] === '9' || $digits[0] === '1')) {
            $digits = '249' . $digits;
        }
        return $digits;
    }

    function mgWaTxLoadPolicy(PDO $pdo, int $tenantId): array {
        $defaults = [
            'masterMode' => 'per_account',
            'autoNotifyTransactions' => true,
            'voucherCompanyName' => '',
        ];
        try {
            $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $st->execute(['tenant_' . $tenantId . '_erp_whatsapp_statement_policy_v1']);
            $raw = $st->fetchColumn();
            if ($raw) {
                $dec = json_decode((string)$raw, true);
                if (is_array($dec)) {
                    return array_merge($defaults, $dec);
                }
            }
        } catch (Throwable $e) {}
        return $defaults;
    }

    function mgWaTxResolveCompanyName(PDO $pdo, int $tenantId, array $policy = []): string {
        $cand = trim((string)($policy['voucherCompanyName'] ?? ''));
        if ($cand !== '') return $cand;
        try {
            $st = $pdo->prepare("SELECT data FROM settings WHERE tenant_id = ? ORDER BY id DESC LIMIT 1");
            $st->execute([$tenantId]);
            $raw = $st->fetchColumn();
            if ($raw) {
                $dec = json_decode((string)$raw, true);
                if (is_array($dec)) {
                    $c = trim((string)($dec['companyName'] ?? ($dec['company_name'] ?? '')));
                    if ($c !== '') return $c;
                }
            }
        } catch (Throwable $e) {}
        try {
            $st2 = $pdo->prepare("SELECT COALESCE(NULLIF(company_name, ''), name) FROM tenants WHERE id = ? LIMIT 1");
            $st2->execute([$tenantId]);
            $c2 = trim((string)($st2->fetchColumn() ?: ''));
            if ($c2 !== '') return $c2;
        } catch (Throwable $e) {}
        return 'منظومة السيطرة المحاسبية';
    }

    /**
     * Extract counterparty (customer/supplier) reference from any ERP transaction record.
     */
    function mgWaTxExtractPartyRef(string $table, array $rec): array {
        $preferType = 'customer';
        $partyId = '';
        $partyName = '';

        if ($table === 'purchase_invoices') {
            $preferType = 'supplier';
            $partyId = trim((string)($rec['supplierId'] ?? $rec['supplier_id'] ?? $rec['vendorId'] ?? ''));
            $partyName = trim((string)($rec['supplierName'] ?? $rec['supplier_name'] ?? $rec['supplier'] ?? $rec['vendorName'] ?? ''));
        } elseif ($table === 'sales_invoices' || $table === 'delivery_notes') {
            $preferType = 'customer';
            $partyId = trim((string)($rec['customerId'] ?? $rec['customer_id'] ?? $rec['clientId'] ?? ''));
            $partyName = trim((string)($rec['customerName'] ?? $rec['customer_name'] ?? $rec['customer'] ?? $rec['clientName'] ?? ''));
        } elseif ($table === 'single_receipts' || $table === 'receipts') {
            $rawAcc = trim((string)($rec['fromAccount'] ?? $rec['customerId'] ?? $rec['partyId'] ?? $rec['accountId'] ?? ''));
            if ($rawAcc === '' && !empty($rec['items'][0]['accountId'])) {
                $rawAcc = trim((string)$rec['items'][0]['accountId']);
            }
            $partyName = trim((string)($rec['fromAccountName'] ?? $rec['customerName'] ?? $rec['partyName'] ?? $rec['accountName'] ?? ($rec['items'][0]['accountName'] ?? '')));
            if (stripos($rawAcc, 'supp-') === 0 || stripos($rawAcc, 'sup-') === 0) {
                $preferType = 'supplier';
            }
            $partyId = $rawAcc;
        } elseif ($table === 'single_payments' || $table === 'payments') {
            $rawAcc = trim((string)($rec['toAccount'] ?? $rec['supplierId'] ?? $rec['customerId'] ?? $rec['partyId'] ?? $rec['accountId'] ?? ''));
            if ($rawAcc === '' && !empty($rec['items'][0]['accountId'])) {
                $rawAcc = trim((string)$rec['items'][0]['accountId']);
            }
            $partyName = trim((string)($rec['toAccountName'] ?? $rec['supplierName'] ?? $rec['customerName'] ?? $rec['partyName'] ?? $rec['accountName'] ?? ($rec['items'][0]['accountName'] ?? '')));
            if (stripos($rawAcc, 'cust-') === 0) {
                $preferType = 'customer';
            } else {
                $preferType = 'supplier';
            }
            $partyId = $rawAcc;
        }

        // Ignore internal bank/safe/expense/cash accounts (only notify real customers/suppliers)
        $lowerId = strtolower($partyId);
        if ($lowerId !== '' && preg_match('/^(safe|bank|cash|exp|rev|acct|gl|inv|wh|emp|tax|cap)-/', $lowerId)) {
            $partyId = '';
        }

        return [
            'prefer_type' => $preferType,
            'party_id' => $partyId,
            'party_name' => $partyName,
        ];
    }

    function mgWaTxFindPartyRecord(PDO $pdo, int $tenantId, string $preferType, string $partyId, string $partyName): ?array {
        $cleanId = preg_replace('/^(cust|supp?)-/i', '', trim($partyId));
        $normName = mb_strtolower(trim($partyName), 'UTF-8');
        if ($cleanId === '' && $normName === '') {
            return null;
        }

        $order = ($preferType === 'supplier') ? ['supplier' => 'suppliers', 'customer' => 'customers'] : ['customer' => 'customers', 'supplier' => 'suppliers'];
        foreach ($order as $eType => $tbl) {
            try {
                $st = $pdo->prepare("SELECT id, data FROM `{$tbl}` WHERE tenant_id = ?");
                $st->execute([$tenantId]);
                while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                    $obj = json_decode((string)($row['data'] ?? '{}'), true);
                    if (!is_array($obj) || !empty($obj['deleted'])) continue;
                    $oid = trim((string)($obj['id'] ?? ''));
                    $oidClean = preg_replace('/^(cust|supp?)-/i', '', $oid);
                    $oname = mb_strtolower(trim((string)($obj['name'] ?? '')), 'UTF-8');
                    $idMatch = ($cleanId !== '' && ($oid === $partyId || $oidClean === $cleanId || (string)$row['id'] === $cleanId));
                    $nameMatch = ($normName !== '' && $oname !== '' && $oname === $normName);
                    if ($idMatch || $nameMatch) {
                        return [
                            'entity_type' => $eType,
                            'entity_id' => $oid !== '' ? $oid : (string)$row['id'],
                            'entity_obj' => $obj,
                        ];
                    }
                }
            } catch (Throwable $e) {}
        }
        return null;
    }

    /**
     * Pure Formatter for R10 Transactional WhatsApp Notifications (100% unit-testable).
     */
    function formatSovereignTransactionWhatsAppMessage(array $ctx): string {
        $companyName = trim((string)($ctx['company_name'] ?? '')) ?: 'الإدارة المالية المعتمدة';
        $table = (string)($ctx['table'] ?? '');
        $docNo = trim((string)($ctx['doc_no'] ?? ''));
        $docDate = trim((string)($ctx['doc_date'] ?? date('Y-m-d')));
        $partyName = trim((string)($ctx['party_name'] ?? 'شريكنا الكريم'));
        $entityType = ((string)($ctx['entity_type'] ?? 'customer') === 'supplier') ? 'supplier' : 'customer';
        $roleLabel = ($entityType === 'supplier') ? 'المورد' : 'العميل';
        $currency = strtoupper(trim((string)($ctx['currency'] ?? 'SDG'))) ?: 'SDG';
        $currAr = ($currency === 'SDG') ? 'ج.س' : $currency;
        $totalAmount = (float)($ctx['total_amount'] ?? 0);
        $paidAmount = (float)($ctx['paid_amount'] ?? 0);
        $remainingAmount = (float)($ctx['remaining_amount'] ?? 0);
        $statementText = trim((string)($ctx['statement'] ?? ''));
        $paymentMethod = trim((string)($ctx['payment_method'] ?? ''));
        $items = is_array($ctx['items'] ?? null) ? $ctx['items'] : [];
        $balanceLabel = trim((string)($ctx['balance_label'] ?? ''));
        $footer = trim((string)($ctx['footer'] ?? ''));
        if ($footer === '') {
            $footer = "📌 *الخدمة الذاتية:* *ر* (الرصيد) | *ك* (كشف الحساب) | *ي* (اليومية)\n🌐 https://elsajana.com";
        }

        $headerMap = [
            'sales_invoices'    => ['icon' => '🧾', 'title' => 'إشعار اعتماد وترحيل فاتورة مبيعات'],
            'purchase_invoices' => ['icon' => '📦', 'title' => 'إشعار اعتماد وترحيل فاتورة مشتريات'],
            'delivery_notes'    => ['icon' => '🚚', 'title' => 'إشعار اعتماد إذن تسليم بضائع'],
            'single_receipts'   => ['icon' => '🟢', 'title' => 'إشعار اعتماد وترحيل سند استلام مالي (قبض)'],
            'receipts'          => ['icon' => '🟢', 'title' => 'إشعار اعتماد وترحيل سند استلام مالي (قبض)'],
            'single_payments'   => ['icon' => '🔴', 'title' => 'إشعار اعتماد وترحيل سند صرف مالي (دفع)'],
            'payments'          => ['icon' => '🔴', 'title' => 'إشعار اعتماد وترحيل سند صرف مالي (دفع)'],
        ];
        $hdr = $headerMap[$table] ?? ['icon' => '📋', 'title' => 'إشعار حركة حساب مالية'];

        $lines = [];
        $lines[] = "🏛️ *{$companyName}* — _منظومة السيطرة المحاسبية_";
        $lines[] = "{$hdr['icon']} *{$hdr['title']}*";
        $lines[] = "━━━━━━━━━━━━━━";
        $lines[] = "👤 *{$roleLabel}:* {$partyName}";
        if ($docNo !== '') {
            $lines[] = "🔢 *رقم المستند:* `{$docNo}` | 📅 *التاريخ:* {$docDate}";
        } else {
            $lines[] = "📅 *التاريخ:* {$docDate}";
        }

        if (in_array($table, ['sales_invoices', 'purchase_invoices', 'delivery_notes'], true)) {
            if (!empty($items)) {
                $lines[] = "📋 *تفاصيل الأصناف (" . count($items) . "):*";
                $shown = array_slice($items, 0, 8);
                foreach ($shown as $i => $it) {
                    $nm = trim((string)($it['name'] ?? $it['itemName'] ?? $it['productName'] ?? 'صنف'));
                    $qty = (float)($it['qty'] ?? $it['quantity'] ?? $it['deliveredQty'] ?? 0);
                    $unit = trim((string)($it['unit'] ?? $it['unitName'] ?? ''));
                    $sub = (float)($it['total'] ?? $it['lineTotal'] ?? ($qty * (float)($it['price'] ?? $it['unitPrice'] ?? 0)));
                    $qtyPart = $qty > 0 ? (" × " . rtrim(rtrim(number_format($qty, 2), '0'), '.') . ($unit !== '' ? " {$unit}" : '')) : '';
                    $subPart = ($table !== 'delivery_notes' && $sub > 0) ? (" — *" . number_format($sub, 0) . " {$currAr}*") : '';
                    $lines[] = ($i + 1) . ". {$nm}{$qtyPart}{$subPart}";
                }
                if (count($items) > 8) {
                    $lines[] = "• + (" . (count($items) - 8) . ") أصناف أخرى";
                }
            }
            if ($table !== 'delivery_notes' && $totalAmount > 0) {
                $lines[] = "━━━━━━━━━━━━━━";
                $lines[] = "💰 *إجمالي الفاتورة:* *" . number_format($totalAmount, 0) . " {$currAr}*";
                if ($paidAmount > 0.009) {
                    $lines[] = "✅ *المدفوع:* *" . number_format($paidAmount, 0) . " {$currAr}*";
                }
                if ($remainingAmount > 0.009) {
                    $lines[] = "⏳ *المتبقي (آجل):* *" . number_format($remainingAmount, 0) . " {$currAr}*";
                }
            }
        } else {
            // Financial Receipt / Payment Voucher
            $amtEmoji = in_array($table, ['single_receipts', 'receipts'], true) ? '🟢' : '🔴';
            $amtVerb = in_array($table, ['single_receipts', 'receipts'], true) ? 'المبلغ المستلم' : 'المبلغ المصروف';
            $lines[] = "{$amtEmoji} *{$amtVerb}:* *" . number_format($totalAmount, 0) . " {$currAr}*";
            if ($paymentMethod !== '') {
                $lines[] = "💳 *طريقة الدفع:* {$paymentMethod}";
            }
            if ($statementText !== '') {
                $lines[] = "📝 *البيان:* {$statementText}";
            }
        }

        if ($balanceLabel !== '') {
            $lines[] = "━━━━━━━━━━━━━━";
            $lines[] = "⚖️ *رصيدكم المحدّث:* *{$balanceLabel}*";
        }

        $lines[] = "━━━━━━━━━━━━━━";
        $lines[] = $footer;

        return implode("\n", $lines);
    }

    /**
     * Dispatch a governed transactional WhatsApp notification for a newly committed document.
     * Safe to call inside post-commit hooks in `api_index.php` — NEVER throws or disrupts saving!
     */
    function dispatchSovereignTransactionWhatsApp(PDO $pdo, int $tenantId, string $table, string $docId, array $record, array $opts = []): array {
        if ($tenantId <= 0 || !in_array($table, mgWaTxSupportedTables(), true)) {
            return ['dispatched' => false, 'reason' => 'unsupported_table'];
        }
        if (!empty($record['deleted']) || !empty($record['isDeleted'])) {
            return ['dispatched' => false, 'reason' => 'deleted_record'];
        }

        // Atomic Posting Gate (v223): STRICTLY block unposted, pending, suspended, draft, proforma, or cancelled docs BEFORE lock acquisition!
        $docNoRaw = trim((string)($record['invoiceNo'] ?? $record['voucherNo'] ?? $record['receiptNo'] ?? $record['paymentNo'] ?? $record['deliveryNo'] ?? $docId));
        if (!mgIsDocumentOfficiallyPosted($record)) {
            return ['dispatched' => false, 'reason' => 'unposted_awaiting_posting'];
        }

        // Prevent double notification for WhatsApp inbound bank receipts (already notified by sendConsolidatedApprovalWhatsAppNotification)
        if (($record['source'] ?? '') === 'whatsapp_inbound' || !empty($record['inboundReceiptId'])) {
            return ['dispatched' => false, 'reason' => 'handled_by_inbound_approval'];
        }

        // Freshness guard: never spam old imported historical documents (> 14 days old)
        $docDateStr = substr(trim((string)($record['date'] ?? $record['invoiceDate'] ?? $record['receiptDate'] ?? $record['paymentDate'] ?? date('Y-m-d'))), 0, 10);
        if (empty($opts['ignore_age']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $docDateStr)) {
            $docTs = @strtotime($docDateStr);
            if ($docTs && (time() - $docTs) > (14 * 86400)) {
                return ['dispatched' => false, 'reason' => 'historical_archive_skipped'];
            }
        }

        $policy = mgWaTxLoadPolicy($pdo, $tenantId);
        if (array_key_exists('autoNotifyTransactions', $policy) && $policy['autoNotifyTransactions'] === false) {
            return ['dispatched' => false, 'reason' => 'tenant_auto_notify_disabled'];
        }

        $partyRef = mgWaTxExtractPartyRef($table, $record);
        $partyMatch = mgWaTxFindPartyRecord($pdo, $tenantId, $partyRef['prefer_type'], $partyRef['party_id'], $partyRef['party_name']);
        if (!$partyMatch) {
            return ['dispatched' => false, 'reason' => 'no_linked_party'];
        }

        $partyObj = $partyMatch['entity_obj'];
        $entityType = $partyMatch['entity_type'];
        $entityId = $partyMatch['entity_id'];

        // R1 HARD FIREWALL: Clicking "موقوف" (`disabled`) MUST stop ALL WhatsApp messages including transaction notices!
        if (isAccountFullyStoppedForWhatsApp($partyObj, $policy)) {
            return ['dispatched' => false, 'reason' => 'account_disabled'];
        }

        $phoneRaw = trim((string)($partyObj['whatsapp'] ?? $partyObj['phone'] ?? $partyObj['mobile'] ?? ''));
        $cleanPhone = mgWaTxNormalizePhone($phoneRaw);
        if (strlen(preg_replace('/\D+/', '', $cleanPhone)) < 8) {
            return ['dispatched' => false, 'reason' => 'no_valid_phone'];
        }

        // At-Most-Once Idempotency Lock in MySQL (`whatsapp_tx_dispatch_log`)
        ensureInboundGovernanceTables($pdo);
        $normDocId = substr(trim($docId !== '' ? $docId : $docNoRaw), 0, 120);
        if ($normDocId === '') {
            return ['dispatched' => false, 'reason' => 'empty_doc_id'];
        }
        try {
            $stLock = $pdo->prepare("INSERT IGNORE INTO whatsapp_tx_dispatch_log (tenant_id, table_name, doc_id, party_phone, dispatched_at) VALUES (?, ?, ?, ?, NOW())");
            $stLock->execute([(string)$tenantId, substr($table, 0, 48), $normDocId, substr($cleanPhone, 0, 50)]);
            if ($stLock->rowCount() === 0) {
                return ['dispatched' => false, 'reason' => 'already_dispatched'];
            }
        } catch (Throwable $eLock) {
            return ['dispatched' => false, 'reason' => 'lock_error'];
        }

        // Compute financial summary fields cleanly
        $currency = strtoupper(trim((string)($record['currency'] ?? ($partyObj['currency'] ?? 'SDG')))) ?: 'SDG';
        $totalAmount = (float)($record['grandTotal'] ?? $record['netTotal'] ?? $record['totalAmount'] ?? $record['amountLocal'] ?? $record['amount'] ?? $record['total'] ?? 0);
        $paidAmount = (float)($record['paidAmount'] ?? $record['paid'] ?? 0);
        $remainingAmount = isset($record['remainingAmount'])
            ? (float)$record['remainingAmount']
            : (in_array($table, ['sales_invoices', 'purchase_invoices'], true) ? max(0.0, $totalAmount - $paidAmount) : 0.0);

        $items = [];
        if (!empty($record['items']) && is_array($record['items'])) {
            $items = $record['items'];
        } elseif (!empty($record['lines']) && is_array($record['lines'])) {
            $items = $record['lines'];
        }

        // Live updated balance label (CQRS read-only when available)
        $accessMode = strtolower(trim((string)($partyObj['statementAccessMode'] ?? 'detailed')));
        if (!in_array($accessMode, ['disabled', 'balance_only', 'detailed'], true)) {
            $accessMode = 'detailed';
        }
        $curBal = (float)($partyObj['currentBalance'] ?? ($partyObj['balance'] ?? 0));
        if ($entityType === 'supplier') {
            $curBal = -$curBal; // Normalize to net-debit convention
        }
        $balUsd = 0.0;
        if (!function_exists('buildDetailedAccountStatementForWhatsApp') && file_exists(__DIR__ . '/../inbound_receipts.php')) {
            if (!defined('INBOUND_RECEIPTS_LIB_ONLY')) {
                define('INBOUND_RECEIPTS_LIB_ONLY', true);
            }
            @require_once __DIR__ . '/../inbound_receipts.php';
        }
        if (function_exists('buildDetailedAccountStatementForWhatsApp')) {
            try {
                $balRes = buildDetailedAccountStatementForWhatsApp($pdo, $tenantId, $entityType, $partyObj, [
                    'mode' => 'balance_only',
                    'returnStructured' => true,
                    '_inside_statement_build' => true
                ]);
                if (is_array($balRes) && isset($balRes['voucher_data']['net_balance_local'])) {
                    $netAbs = (float)$balRes['voucher_data']['net_balance_local'];
                    $netUsdAbs = (float)($balRes['voucher_data']['net_balance_usd'] ?? 0);
                    $stT = $balRes['voucher_data']['status_type'] ?? 'settled';
                    $curBal = ($stT === 'debit') ? $netAbs : (($stT === 'credit') ? -$netAbs : 0.0);
                    $balUsd = ($stT === 'debit') ? $netUsdAbs : (($stT === 'credit') ? -$netUsdAbs : 0.0);
                }
            } catch (Throwable $eBal) {}
        }
        $balLabel = formatGovernanceBalanceLabel($curBal, $currency, $balUsd);

        $companyName = mgWaTxResolveCompanyName($pdo, $tenantId, $policy);
        $nowTs = isset($opts['now_ts']) ? (int)$opts['now_ts'] : time();
        $footer = buildWhatsAppGovernanceFooter($pdo, $tenantId, $cleanPhone, $accessMode, true, $nowTs);

        $msgText = formatSovereignTransactionWhatsAppMessage([
            'company_name' => $companyName,
            'table' => $table,
            'doc_no' => $docNoRaw,
            'doc_date' => $docDateStr,
            'party_name' => trim((string)($partyObj['name'] ?? $partyRef['party_name'])),
            'entity_type' => $entityType,
            'currency' => $currency,
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'statement' => trim((string)($record['statement'] ?? $record['notes'] ?? $record['description'] ?? '')),
            'payment_method' => trim((string)($record['paymentMethod'] ?? '')),
            'items' => $items,
            'balance_label' => $balLabel,
            'footer' => $footer,
        ]);

        $outboxId = enqueueWhatsAppOutboxMessage($pdo, $tenantId, $cleanPhone, $msgText, [
            'category' => 'tx_' . $table,
            'preferred_slot' => 1,
        ]);

        if ($outboxId > 0) {
            try {
                $pdo->prepare("UPDATE whatsapp_tx_dispatch_log SET outbox_id = ? WHERE tenant_id = ? AND table_name = ? AND doc_id = ?")
                    ->execute([$outboxId, (string)$tenantId, substr($table, 0, 48), $normDocId]);
            } catch (Throwable $eUp) {}
        }

        $isDryRun = !empty($opts['dry_run']) || (getenv('MAGAIEES_DRY_RUN') === '1');
        $sentNow = false;
        $useAsyncShutdown = !empty($opts['async_shutdown']) && PHP_SAPI !== 'cli';
        if (!$isDryRun && $outboxId > 0 && function_exists('curl_init')) {
            $deliverFn = function () use ($pdo, $tenantId, $outboxId, $cleanPhone, $msgText, &$sentNow) {
                $usedSlot = 0;
                $lastErr = 'wa_service_unreachable';
                $isPermanent = false;
                for ($slot = 1; $slot <= 4; $slot++) {
                    $uid = 'wa_tenant_' . $tenantId . ($slot > 1 ? ('_' . $slot) : '');
                    if (function_exists('mgDispatchViaLocalBaileys')) {
                        $resSend = mgDispatchViaLocalBaileys($uid, $cleanPhone, $msgText, '', 'image/jpeg', 15, 18);
                        if (!empty($resSend['ok'])) {
                            $sentNow = true;
                            $usedSlot = $slot;
                            $lastErr = '';
                            break;
                        }
                        $lastErr = (string)($resSend['error'] ?? 'wa_service_unreachable');
                        if (!empty($resSend['permanent_error'])) {
                            $isPermanent = true;
                            break;
                        }
                        if (!empty($resSend['timed_out'])) {
                            break;
                        }
                    } else {
                        $payload = json_encode(['userId' => $uid, 'phone' => $cleanPhone, 'message' => $msgText], JSON_UNESCAPED_UNICODE);
                        $ch = @curl_init('http://127.0.0.1:3001/wa/send');
                        if (!$ch) break;
                        curl_setopt_array($ch, [
                            CURLOPT_POST => true,
                            CURLOPT_POSTFIELDS => $payload,
                            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Content-Length: ' . strlen($payload)],
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_CONNECTTIMEOUT => 2,
                            CURLOPT_TIMEOUT => 15,
                        ]);
                        $resp = @curl_exec($ch);
                        $errno = curl_errno($ch);
                        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        @curl_close($ch);
                        $dec = is_string($resp) ? json_decode($resp, true) : null;
                        if ($httpCode === 200 && (!empty($dec['success']) || !empty($dec['ok']))) {
                            $sentNow = true;
                            $usedSlot = $slot;
                            $lastErr = '';
                            break;
                        }
                        $lastErr = $errno === 28 ? 'txt_curl_timeout_15s' : ('HTTP ' . $httpCode);
                        if ($errno === 28) break;
                    }
                }
                if ($isPermanent) {
                    try {
                        $pdo->prepare("UPDATE whatsapp_message_outbox SET status = 'dead_letter', attempts = max_attempts, last_error = ?, next_retry_at = NULL WHERE id = ?")
                            ->execute([mb_substr($lastErr, 0, 480), $outboxId]);
                    } catch (Throwable $ePrmTx) {}
                } else {
                    recordWhatsAppOutboxResult($pdo, $outboxId, $sentNow, $usedSlot, $lastErr);
                }
            };
            if ($useAsyncShutdown) {
                register_shutdown_function(function () use ($deliverFn) {
                    @ignore_user_abort(true);
                    @set_time_limit(60);
                    try {
                        if (function_exists('finishClientResponseEarly')) {
                            finishClientResponseEarly();
                        } elseif (function_exists('fastcgi_finish_request')) {
                            @fastcgi_finish_request();
                        }
                        $deliverFn();
                    } catch (Throwable $eAs) {}
                });
            } else {
                $deliverFn();
            }
            if (function_exists('mgMaybeDrainWhatsAppOutboxAsync')) {
                mgMaybeDrainWhatsAppOutboxAsync($pdo, $tenantId, 60);
            }
        }

        logGovernanceAuditEvent($pdo, $tenantId, 'tx_auto_notified', [
            'actor_role' => 'system',
            'actor_phone' => $cleanPhone,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'entity_name' => (string)($partyObj['name'] ?? ''),
            'voucher_no' => $docNoRaw,
            'amount' => $totalAmount,
            'status' => $sentNow ? 'sent' : ($isDryRun ? 'queued_dry_run' : 'outbox_retry'),
            'details' => ['table' => $table, 'outbox_id' => $outboxId]
        ]);

        return [
            'dispatched' => true,
            'sent_immediately' => $sentNow,
            'outbox_id' => $outboxId,
            'phone' => $cleanPhone,
            'entity_type' => $entityType,
            'message' => $msgText,
        ];
    }
}
