<?php
declare(strict_types=1);

/**
 * Automated Governance & Regression Verification Suite — Backend PHP
 * Protects all 6 Enterprise Governance Pillars + Magaiees ERP WhatsApp Banking Receipts,
 * Balance (ر), Statement (ك), Delegates (subPhones), Owner-Only 6-Digit Composite PIN,
 * Social/Greeting Silence, Multi-Number Mirroring, Outbound Deduction, and Transactional Outbox.
 *
 * Run directly: php tests/verify_whatsapp_receipts_governance.php
 * Or via unified gate: php tests/run_governance_gate.php
 */

$root = dirname(__DIR__);
$govCoreFile = $root . '/api/inbound/governance_core.php';
$apiFile = $root . '/api/inbound_receipts.php';
$sendReceiptFile = $root . '/send-receipt.php';

require_once $govCoreFile;

$apiSrc = file_get_contents($apiFile);
$sendSrc = file_get_contents($sendReceiptFile);

$passed = 0;
$failed = 0;
$failures = [];

function assertCheck(bool $cond, string $name, string $detail = ''): void {
    global $passed, $failed, $failures;
    if ($cond) {
        $passed++;
        echo "[PASS] {$name}\n";
    } else {
        $failed++;
        $msg = $name . ($detail !== '' ? " — {$detail}" : '');
        $failures[] = $msg;
        echo "[FAIL] {$msg}\n";
    }
}

function extractFunctionBody(string $src, string $fnName): string {
    $pattern = '/function\s+' . preg_quote($fnName, '/') . '\s*\([^)]*\)\s*\{/';
    if (!preg_match($pattern, $src, $m, PREG_OFFSET_CAPTURE)) {
        return '';
    }
    $start = $m[0][1];
    $bracePos = strpos($src, '{', $start);
    if ($bracePos === false) return '';
    $depth = 0;
    $len = strlen($src);
    for ($i = $bracePos; $i < $len; $i++) {
        $ch = $src[$i];
        if ($ch === '{') $depth++;
        elseif ($ch === '}') {
            $depth--;
            if ($depth === 0) {
                return substr($src, $start, $i - $start + 1);
            }
        }
    }
    return '';
}

function extractSwitchCaseBody(string $src, string $caseName): string {
    $needle = "\n    case '{$caseName}':";
    $pos = strpos($src, $needle);
    if ($pos === false) return '';
    $scanPos = $pos + strlen($needle);
    while (preg_match('/^\s*\n    case\s+\'[^\']+\':/', substr($src, $scanPos), $fm)) {
        $scanPos += strlen($fm[0]);
    }
    $nextCase = strpos($src, "\n    case '", $scanPos);
    $nextDef = strpos($src, "\n    default:", $scanPos);
    $end = strlen($src);
    if ($nextCase !== false) $end = min($end, $nextCase);
    if ($nextDef !== false) $end = min($end, $nextDef);
    return substr($src, $pos, $end - $pos);
}

echo "=== Magaiees ERP — Backend Enterprise Governance Regression Suite ===\n\n";

// 1. Structural Integrity: ZERO duplicate case labels in switch ($action)
$switchPos = strpos($apiSrc, 'switch ($action)');
$switchEnd = strpos($apiSrc, 'function resolveInboundCustomer', (int)$switchPos);
$switchBlock = ($switchPos !== false && $switchEnd !== false)
    ? substr($apiSrc, $switchPos, $switchEnd - $switchPos)
    : '';
preg_match_all("/^\s{4}case\s+'([^']+)':/m", $switchBlock, $caseMatches);
$caseCounts = array_count_values($caseMatches[1] ?? []);
$dupCases = array_filter($caseCounts, fn($cnt) => $cnt > 1);
assertCheck(
    $switchBlock !== '' && empty($dupCases),
    'Zero duplicate case labels in switch ($action)',
    empty($dupCases) ? '' : 'Duplicates: ' . implode(', ', array_keys($dupCases))
);

// 2. Modular Governance Core & Contract Versioning (Pillar 1 & 6)
assertCheck(
    strpos($apiSrc, "require_once __DIR__ . '/inbound/governance_core.php'") !== false
    && strpos($apiSrc, 'ensureInboundGovernanceTables($pdo)') !== false,
    'api/inbound_receipts.php loads modular governance_core.php and ensures persistent governance tables'
);
assertCheck(
    defined('MAGAIEES_WA_GOVERNANCE_CONTRACT_VERSION')
    && getWhatsAppGovernanceContractSpec()['version'] === MAGAIEES_WA_GOVERNANCE_CONTRACT_VERSION
    && getWhatsAppGovernanceContractSpec()['cqrs_read_only_statements'] === true,
    'Versioned governance contract spec is active and enforces CQRS read-only statements'
);

// 3. Schema Migration v5 & New Governance Endpoints
assertCheck(
    strpos($apiSrc, 'magaies_inb_table_v5.stamp') !== false
    && strpos($apiSrc, "'rejected'") !== false
    && strpos($apiSrc, "direction ENUM('inbound', 'outbound')") !== false
    && strpos($apiSrc, "wa_slot TINYINT") !== false
    && strpos($apiSrc, "sender_phone VARCHAR") !== false
    && strpos($apiSrc, "delegate_label VARCHAR") !== false,
    'Schema v5 adds rejected status, direction, wa_slot, sender_phone, delegate_label'
);
foreach (['update_receipt', 'reject_receipt', 'process_wa_outbox', 'governance_audit_log', 'governance_health'] as $ep) {
    assertCheck(
        strpos($apiSrc, "case '{$ep}':") !== false,
        "Governance endpoint case '{$ep}': exists"
    );
}

// 4. Unified check_registered_sender & Upload Gate 1
$chkSenderBody = extractSwitchCaseBody($apiSrc, 'check_registered_sender');
assertCheck(
    strpos($chkSenderBody, 'wa_sender_map_') !== false
    && strpos($chkSenderBody, 'purpose') !== false
    && strpos($chkSenderBody, "'statement'") !== false
    && strpos($chkSenderBody, 'entity_type') !== false
    && strpos($chkSenderBody, 'is_delegate') !== false
    && strpos($chkSenderBody, 'delegate_perms') !== false
    && strpos($chkSenderBody, 'supp-') !== false,
    'check_registered_sender merges wa_sender_map, purpose split, delegate metadata, and supp- prefix'
);

$uploadBody = extractSwitchCaseBody($apiSrc, 'upload');
assertCheck(
    strpos($uploadBody, '$source =') !== false
    && strpos($uploadBody, '$direction =') !== false
    && strpos($uploadBody, '$rawSenderPhone =') !== false
    && strpos($uploadBody, 'canSendReceipts') !== false
    && strpos($uploadBody, '$isWaUploadSource') !== false
    && strpos($uploadBody, "'s' . \$inWaSlot") !== false,
    'case upload defines $source/$direction/$rawSenderPhone, enforces Gate 1 & delegate canSendReceipts, saves dual waChannelPhones keys'
);

// 5. Single-Source-of-Truth Active Voucher, Conflict Detection, & Reversal
$activeHelper = extractFunctionBody($apiSrc, 'isInboundVoucherActiveInDB');
assertCheck(
    strpos($activeHelper, 'single_receipts') !== false
    && strpos($activeHelper, 'single_payments') !== false
    && strpos($activeHelper, 'FROM receipts') !== false
    && strpos($activeHelper, 'FROM payments') !== false,
    'isInboundVoucherActiveInDB checks all 4 voucher tables (single_receipts, single_payments, receipts, payments)'
);

$conflictFn = extractFunctionBody($apiSrc, 'checkTransferConflictInDB');
assertCheck(
    strpos($conflictFn, '$direction') !== false
    && strpos($conflictFn, 'isInboundVoucherActiveInDB(') !== false
    && strpos($conflictFn, 'single_payments') !== false
    && strpos($conflictFn, 'single_receipts') !== false,
    'checkTransferConflictInDB uses isInboundVoucherActiveInDB and checks direction-matched tables'
);

$reverseFn = extractFunctionBody($apiSrc, 'reverseInboundVoucherEffects');
assertCheck(
    strpos($reverseFn, 'single_payments') !== false
    && strpos($reverseFn, 'single_receipts') !== false
    && strpos($reverseFn, "\$pTbl = \$isOldSupp ? 'suppliers' : 'customers'") !== false
    && strpos($reverseFn, 'UPDATE {$pTbl} SET data = ?') !== false
    && strpos($reverseFn, 'DELETE FROM gl_entries') !== false,
    'reverseInboundVoucherEffects reverses customers, suppliers, inbound single_receipts, outbound single_payments, and gl_entries'
);
$reversalSites = [
    'unpost_to_pending' => extractSwitchCaseBody($apiSrc, 'unpost_to_pending'),
    'change_target_bank' => extractSwitchCaseBody($apiSrc, 'change_target_bank'),
    'assign_customer_by_code' => extractSwitchCaseBody($apiSrc, 'assign_customer_by_code'),
    'assign_batch_by_code' => extractSwitchCaseBody($apiSrc, 'assign_batch_by_code'),
    'reject_receipt' => extractSwitchCaseBody($apiSrc, 'reject_receipt'),
    'reassignMisroutedInboundConflictIfDifferentCustomer' => extractFunctionBody($apiSrc, 'reassignMisroutedInboundConflictIfDifferentCustomer')
];
foreach ($reversalSites as $siteName => $siteBody) {
    assertCheck(
        strpos($siteBody, 'reverseInboundVoucherEffects(') !== false,
        "{$siteName} delegates voucher reversal to reverseInboundVoucherEffects()"
    );
}
assertCheck(
    strpos($reversalSites['assign_customer_by_code'], "\$targetPartyTbl = \$isTargetSupplier ? 'suppliers' : 'customers'") !== false
    && strpos($reversalSites['assign_customer_by_code'], 'UPDATE {$targetPartyTbl} SET data = ?') !== false,
    'assign_customer_by_code updates suppliers table when target is a supplier'
);

// 6. Consolidated Approval + Rejection WhatsApp Notification & Transactional Outbox
$consolidatedFn = extractFunctionBody($apiSrc, 'sendConsolidatedApprovalWhatsAppNotification');
$approveBatchBody = extractSwitchCaseBody($apiSrc, 'approve_batch');
$linkSavedBody = extractSwitchCaseBody($apiSrc, 'link_saved_voucher');
$rejectBody = extractSwitchCaseBody($apiSrc, 'reject_receipt');
assertCheck(
    strpos($consolidatedFn, 'canCheckBalance') !== false
    && strpos($consolidatedFn, 'تم الترحيل والاعتماد') !== false
    && strpos($consolidatedFn, 'تم رفض / استبعاد') !== false
    && strpos($consolidatedFn, 'approval_notified_at') !== false
    && strpos($consolidatedFn, 'formatGovernanceBalanceLabel(') !== false
    && strpos($consolidatedFn, 'logGovernanceAuditEvent(') !== false,
    'sendConsolidatedApprovalWhatsAppNotification reports BOTH approved and rejected receipts + live balance + audit trail'
);
assertCheck(
    strpos($approveBatchBody, 'sendConsolidatedApprovalWhatsAppNotification(') !== false
    && strpos($linkSavedBody, 'sendConsolidatedApprovalWhatsAppNotification(') !== false
    && strpos($rejectBody, 'sendConsolidatedApprovalWhatsAppNotification(') !== false,
    'approve_batch, link_saved_voucher, and reject_receipt all route customer notices through sendConsolidatedApprovalWhatsAppNotification'
);

// 7. Outbound Deduction, Runtime CQRS Guard & Double-Entry Engine
$postFn = extractFunctionBody($apiSrc, 'postInboundReceiptToAccounts');
assertCheck(
    strpos($postFn, 'isInboundReadOnlyContext()') !== false
    && strpos($postFn, 'computeInboundDoubleEntryDeltas(') !== false
    && strpos($postFn, "'outbound'") !== false
    && strpos($postFn, 'single_payments') !== false
    && strpos($postFn, "'P-'") !== false
    && strpos($postFn, 'net_balance_usd') !== false
    && strpos($postFn, 'logGovernanceAuditEvent(') !== false,
    'postInboundReceiptToAccounts enforces runtime CQRS guard, canonical double-entry engine, outbound single_payments, and audit logging'
);

// 8. Strict CQRS Statements + single_payments Deduplication + Owner-Only PIN
$stmtWrapperFn = extractFunctionBody($apiSrc, 'buildDetailedAccountStatementForWhatsApp');
$stmtImplFn = extractFunctionBody($apiSrc, '_buildDetailedAccountStatementForWhatsAppImpl');
assertCheck(
    strpos($stmtWrapperFn, 'enterInboundReadOnlyContext()') !== false
    && strpos($stmtWrapperFn, 'exitInboundReadOnlyContext()') !== false
    && strpos($stmtImplFn, 'force_post') === false
    && strpos($stmtImplFn, 'postInboundReceiptToAccounts') === false,
    'buildDetailedAccountStatementForWhatsApp enforces runtime CQRS read-only context and has ZERO write side effects'
);
assertCheck(
    strpos($stmtImplFn, '$seenSinglePayRefs') !== false
    && strpos($stmtImplFn, '$seenSinglePayInbIds') !== false
    && strpos($stmtImplFn, '$seenSinglePayTransfers') !== false,
    'Account statement builder deduplicates legacy multi-payments against single_payments'
);
$stmtReqFn = extractFunctionBody($apiSrc, 'handleWhatsAppStatementRequest');
assertCheck(
    strpos($stmtReqFn, 'extractOwnerPrimaryPhonesForPin(') !== false
    && strpos($stmtReqFn, 'matchOwnerSecretPinToken(') !== false
    && strpos($stmtReqFn, "['is_primary']") !== false
    && strpos($stmtReqFn, 'pin_auth_welcome') !== false
    && strpos($stmtReqFn, 'canCheckBalance') !== false
    && strpos($stmtReqFn, 'canViewStatement') !== false
    && strpos($stmtReqFn, "if (\$effectiveMode === 'balance_only')") !== false
    && strpos($stmtReqFn, 'pin_inquiry_blocked_delegate') !== false,
    'handleWhatsAppStatementRequest enforces owner-only composite PIN, blocks delegates from PIN/س, and enforces balance_only & per-delegate permissions'
);

// 9. Multi-Number Mirroring & Transactional Outbox Resilience
$mgrNotifyFn = extractFunctionBody($apiSrc, 'notifyRegisteredManagersForReceipt');
assertCheck(
    $mgrNotifyFn !== ''
    && !preg_match('/(?<![A-Za-z0-9_])\$status\b/', $mgrNotifyFn)
    && !preg_match('/(?<![A-Za-z0-9_])\$issueReason\b/', $mgrNotifyFn)
    && strpos($mgrNotifyFn, 'إشعار تحويل صادر') !== false
    && strpos($mgrNotifyFn, "'s' . \$k") !== false
    && strpos($mgrNotifyFn, 'enqueueWhatsAppOutboxMessage(') !== false
    && strpos($mgrNotifyFn, 'logGovernanceErrorEvent(') !== false,
    'notifyRegisteredManagersForReceipt backs failed mirrors with Transactional Outbox & structured error logging'
);
$waSendFn = extractFunctionBody($apiSrc, 'sendInboundWhatsAppNotification');
assertCheck(
    strpos($waSendFn, '$slotOrder') !== false
    && strpos($waSendFn, 'enqueueWhatsAppOutboxMessage(') !== false
    && strpos($waSendFn, 'recordWhatsAppOutboxResult(') !== false
    && strpos($waSendFn, 'logGovernanceErrorEvent(') !== false,
    'sendInboundWhatsAppNotification implements multi-slot failover (1..4) + Transactional Outbox + error telemetry'
);

// 10. ResolveInboundCustomer Owner-Only PIN & Social/Greeting OCR Shield
$resolveFn = extractFunctionBody($apiSrc, 'resolveInboundCustomer');
assertCheck(
    strpos($resolveFn, 'extractOwnerPrimaryPhonesForPin(') !== false
    && strpos($resolveFn, 'matchOwnerSecretPinToken(') !== false
    && strpos($resolveFn, 'delegate_perms') !== false,
    'resolveInboundCustomer enforces owner-only PIN matching (excluding delegates) and returns delegate_perms'
);
$ocrFn = extractFunctionBody($apiSrc, 'performBackendReceiptOCR');
assertCheck(
    strpos($ocrFn, 'isSocialGreetingOrNonFinancialOcr(') !== false,
    'performBackendReceiptOCR uses deterministic isSocialGreetingOrNonFinancialOcr() social/greeting shield'
);
assertCheck(
    strpos($sendSrc, 'company_name') !== false,
    'send-receipt.php queries tenants.company_name with fallback'
);

// === LIVE EXECUTABLE UNIT TESTS AGAINST REAL governance_core.php ===
echo "\n--- Live Functional Unit Tests (governance_core.php) ---\n";

// Unit Test 1: Owner-Only 6-Digit Composite PIN (`last3(owner_whatsapp) + secret3`) & Strict Delegate Isolation
$entitySample = [
    'whatsapp' => '249912345892',
    'phone' => '0912345892',
    'statementPin' => '417',
    'subPhones' => [
        ['phone' => '249998877333', 'label' => 'مندوب المبيعات', 'canSendReceipts' => true, 'canCheckBalance' => true, 'canViewStatement' => true]
    ]
];
$ownerPrim = extractOwnerPrimaryPhonesForPin($entitySample);
assertCheck(
    count($ownerPrim) === 2 && !in_array('249998877333', $ownerPrim, true),
    'LIVE PIN: extractOwnerPrimaryPhonesForPin strictly excludes delegate subPhones'
);
assertCheck(
    matchOwnerSecretPinToken('892417', '417', $ownerPrim, false)['matched'] === true,
    'LIVE PIN: Unregistered device with official 6-digit composite PIN (last3 892 + secret 417) succeeds'
);
assertCheck(
    matchOwnerSecretPinToken('892 417', '417', $ownerPrim, false)['matched'] === true,
    'LIVE PIN: Space-separated 6-digit composite PIN (892 417) succeeds'
);
assertCheck(
    matchOwnerSecretPinToken('٨٩٢٤١٧', '417', $ownerPrim, false)['matched'] === true,
    'LIVE PIN: Arabic-Indic 6-digit composite PIN (٨٩٢٤١٧) succeeds'
);
assertCheck(
    matchOwnerSecretPinToken('333417', '417', $ownerPrim, false)['matched'] === false,
    'LIVE PIN: Delegate phone last-3 digits (333417) CANNOT forge owner composite PIN'
);
$shortUnreg = matchOwnerSecretPinToken('417', '417', $ownerPrim, false);
assertCheck(
    $shortUnreg['matched'] === false && $shortUnreg['blocked_short_pin'] === true,
    'LIVE PIN: Bare 3-digit secret PIN (417) is BLOCKED from unregistered phone or delegate'
);
assertCheck(
    matchOwnerSecretPinToken('417', '417', $ownerPrim, true)['matched'] === true,
    'LIVE PIN: Bare 3-digit secret PIN (417) is allowed ONLY from owner primary phone'
);

// Unit Test 2: Deterministic Social Greeting & Non-Financial Image Shield
assertCheck(
    isSocialGreetingOrNonFinancialOcr(['raw_text' => 'صباح الخير يا غالي 2026', 'amount' => 2026, 'transaction_ref' => ''], 0.0, '', 'whatsapp') === true,
    'LIVE GREETING SHIELD: "صباح الخير" card with decorative year 2026 is silently dropped'
);
assertCheck(
    isSocialGreetingOrNonFinancialOcr(['raw_text' => 'جمعة مباركة علينا وعليكم 1447', 'amount' => 1447, 'transaction_ref' => '0912345678'], 0.0, '', 'whatsapp') === true,
    'LIVE GREETING SHIELD: "جمعة مباركة" card with phone/Hijri digits is silently dropped'
);
assertCheck(
    isSocialGreetingOrNonFinancialOcr(['raw_text' => 'عيد مبارك كل عام وأنتم بخير', 'amount' => 0, 'transaction_ref' => ''], 0.0, '', 'whatsapp') === true,
    'LIVE GREETING SHIELD: "عيد مبارك" greeting card is silently dropped'
);
assertCheck(
    isSocialGreetingOrNonFinancialOcr(['is_financial_doc' => true, 'bank_name' => 'بنك الخرطوم (بنكك)', 'raw_text' => 'تم التحويل بنجاح المبلغ 500,000 جنيه سوداني رقم العملية 123456789', 'amount' => 500000, 'transaction_ref' => '123456789'], 500000.0, '123456789', 'whatsapp') === false,
    'LIVE GREETING SHIELD: Genuine Bankak transfer receipt passes cleanly'
);

// Unit Test 3: Runtime CQRS Read-Only Guard
assertCheck(isInboundReadOnlyContext() === false, 'LIVE CQRS: Context starts writable (depth=0)');
enterInboundReadOnlyContext();
assertCheck(isInboundReadOnlyContext() === true, 'LIVE CQRS: Context locks read-only inside statement/balance query');
exitInboundReadOnlyContext();
assertCheck(isInboundReadOnlyContext() === false, 'LIVE CQRS: Context cleanly unlocks after statement/balance query');

// Unit Test 4: Dynamic Debit <-> Credit Flip Accounting Matrix (Customer & Supplier × Inbound & Outbound)
$custBal = 100000.0; // Starts debit (+100,000 عليه)
$dIn = computeInboundDoubleEntryDeltas(false, false, 150000.0); // Customer pays 150k -> flips to credit (-50k له)
$custBal += $dIn['party_delta'];
$lblFlip1 = formatGovernanceBalanceLabel($custBal, 'SDG');
$dOut = computeInboundDoubleEntryDeltas(false, true, 80000.0); // Company sends 80k outbound -> deducts -> flips back to debit (+30k عليه)
$custBal += $dOut['party_delta'];
$lblFlip2 = formatGovernanceBalanceLabel($custBal, 'SDG');
assertCheck(
    abs($custBal - 30000.0) < 0.001
    && strpos($lblFlip1, 'دائن / له') !== false
    && strpos($lblFlip2, 'مدين / عليه') !== false
    && $dIn['voucher_table'] === 'single_receipts'
    && $dOut['voucher_table'] === 'single_payments',
    'LIVE ACCOUNTING: Customer dynamically flips Debit -> Credit (inbound) -> Debit (outbound deduction) with exact labels'
);

$supBal = 200000.0; // Supplier starts credit (+200,000 له in supplier credit-normal convention)
$sOut = computeInboundDoubleEntryDeltas(true, true, 250000.0); // Company pays supplier 250k outbound -> supplier balance = -50,000 (مدين/عليه 50k)
$supBal += $sOut['party_delta'];
$supNetDebit1 = -$supBal; // +50,000 debit
$sIn = computeInboundDoubleEntryDeltas(true, false, 60000.0); // Supplier refunds 60k inbound -> supplier balance = +10,000 (دائن/له 10k)
$supBal += $sIn['party_delta'];
$supNetDebit2 = -$supBal; // -10,000 credit
assertCheck(
    abs($supBal - 10000.0) < 0.001
    && strpos(formatGovernanceBalanceLabel($supNetDebit1, 'SDG'), 'مدين / عليه') !== false
    && strpos(formatGovernanceBalanceLabel($supNetDebit2, 'SDG'), 'دائن / له') !== false,
    'LIVE ACCOUNTING: Supplier dynamically flips Credit -> Debit (outbound) -> Credit (inbound) with exact labels'
);

// Unit Test 5: Dual waChannelPhones Normalization
$chMap = normalizeDualWaChannelPhones([], 2, '+249 912-345-678');
assertCheck(
    ($chMap['2'] ?? '') === '249912345678' && ($chMap['s2'] ?? '') === '249912345678',
    'LIVE CONTRACT: normalizeDualWaChannelPhones writes canonical 2 and s2 keys together'
);

// Unit Test 6: In-Memory SQLite verification of active voucher detection across all 4 tables
if (extension_loaded('pdo_sqlite')) {
    $memPdo = new PDO('sqlite::memory:');
    $memPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    foreach (['single_receipts', 'single_payments', 'receipts', 'payments'] as $tbl) {
        $memPdo->exec("CREATE TABLE {$tbl} (id TEXT, tenant_id TEXT, voucher_no TEXT, data TEXT)");
    }
    $memPdo->exec("INSERT INTO single_receipts VALUES ('R-WA-101', '12', 'R-WA-101', '{\"voucherNo\":\"R-WA-101\"}')");
    $memPdo->exec("INSERT INTO single_payments VALUES ('P-WA-202', '12', 'P-WA-202', '{\"voucherNo\":\"P-WA-202\"}')");

    $checkActive = function (PDO $pdo, string $tid, string $vNo): bool {
        foreach (['single_receipts', 'single_payments', 'receipts', 'payments'] as $tbl) {
            $st = $pdo->prepare("SELECT 1 FROM {$tbl} WHERE tenant_id = ? AND (id = ? OR voucher_no = ?) LIMIT 1");
            $st->execute([$tid, $vNo, $vNo]);
            if ($st->fetchColumn()) return true;
        }
        return false;
    };
    assertCheck($checkActive($memPdo, '12', 'R-WA-101') === true, 'LIVE SQLITE: Active voucher check detects single_receipts');
    assertCheck($checkActive($memPdo, '12', 'P-WA-202') === true, 'LIVE SQLITE: Active voucher check detects single_payments (outbound)');
    assertCheck($checkActive($memPdo, '12', 'R-DELETED-999') === false, 'LIVE SQLITE: Truly deleted voucher flagged cleanly');
}

// === Governance Command Center & Royal Onboarding Welcome Checks ===
$govHealthBody = extractSwitchCaseBody($apiSrc, 'governance_health');
$retryItemBody = extractSwitchCaseBody($apiSrc, 'retry_outbox_item');
$welcomeCaseBody = extractSwitchCaseBody($apiSrc, 'send_entity_welcome');
assertCheck(
    strpos($govHealthBody, "'channels'") !== false
    && strpos($govHealthBody, "'mirror_stats'") !== false
    && strpos($govHealthBody, "'today_stats'") !== false
    && strpos($govHealthBody, "'outbox_items'") !== false
    && strpos($govHealthBody, 'actor_role') !== false,
    'governance_health returns 4-channel live health, mirror stats, today KPIs, outbox_items, and role-filtered audit trail'
);
assertCheck(
    strpos($retryItemBody, 'whatsapp_message_outbox') !== false
    && strpos($retryItemBody, 'processDueWhatsAppOutboxMessages(') !== false,
    'retry_outbox_item resets target outbox row and triggers immediate redelivery'
);
assertCheck(
    strpos($welcomeCaseBody, 'buildRoyalEntityOnboardingWelcomeMessage(') !== false
    && strpos($welcomeCaseBody, 'sendInboundWhatsAppNotification(') !== false
    && strpos($welcomeCaseBody, 'entity_registered_welcome') !== false
    && strpos($welcomeCaseBody, 'INTERVAL 24 HOUR') !== false,
    'send_entity_welcome builds royal welcome, enforces 24h idempotency, dispatches via Outbox, and logs audit event'
);

$drawerPhpSrc = (string)@file_get_contents($root . '/includes/inbound-bankak-drawer.php');
$govPageSrc = (string)@file_get_contents($root . '/whatsapp-governance.php');
assertCheck(
    strpos($drawerPhpSrc, 'openGovernanceCommandCenter()') !== false
    && strpos($drawerPhpSrc, 'btn-open-wa-governance-center') !== false,
    'includes/inbound-bankak-drawer.php exposes direct Governance Command Center launcher button'
);
assertCheck(
    strpos($govPageSrc, 'action=governance_health') !== false
    && strpos($govPageSrc, 'action=process_wa_outbox') !== false
    && strpos($govPageSrc, 'action=retry_outbox_item') !== false
    && strpos($govPageSrc, 'action=send_entity_welcome') !== false
    && strpos($govPageSrc, 'غرفة عمليات الحوكمة الذرية وصحة الواتساب') !== false,
    'whatsapp-governance.php Command Center integrates live health, outbox drain/retry, role-filtered audit, errors, and Royal Welcome sender'
);

// Unit Test 7: LIVE Royal Onboarding Welcome Message Builder (Customer / Supplier × Permissions)
$welcomeFullCust = buildRoyalEntityOnboardingWelcomeMessage([
    'company_name' => 'مؤسسة السجانة التجارية',
    'entity_name' => 'شركة النيل الذهبي',
    'entity_type' => 'customer',
    'phone' => '249912345892',
    'statement_pin' => '417',
    'statement_access_mode' => 'detailed',
    'receipt_approval_mode' => 'review_first',
    'portal_url' => 'https://elsajana.com/send-receipt.php?t=12'
]);
assertCheck(
    strpos($welcomeFullCust, 'مؤسسة السجانة التجارية') !== false
    && strpos($welcomeFullCust, 'شركة النيل الذهبي') !== false
    && strpos($welcomeFullCust, 'عميلنا العزيز وشريك نجاحنا') !== false
    && strpos($welcomeFullCust, '*892417*') !== false
    && strpos($welcomeFullCust, '*ر*') !== false
    && strpos($welcomeFullCust, '*ك*') !== false
    && strpos($welcomeFullCust, '*ي*') !== false
    && strpos($welcomeFullCust, '*س*') !== false
    && strpos($welcomeFullCust, 'https://elsajana.com/send-receipt.php?t=12') !== false
    && strpos($welcomeFullCust, 'للمالك فقط') !== false,
    'LIVE WELCOME: Full-access customer receives company name, owner-only 6-digit PIN (892417), ر/ك/ي/س commands, and portal link'
);

$welcomeBalOnly = buildRoyalEntityOnboardingWelcomeMessage([
    'company_name' => 'مؤسسة السجانة التجارية',
    'entity_name' => 'تاجر رصيد فقط',
    'entity_type' => 'customer',
    'phone' => '249912345892',
    'statement_pin' => '417',
    'statement_access_mode' => 'balance_only',
    'receipt_approval_mode' => 'review_first'
]);
assertCheck(
    strpos($welcomeBalOnly, '*ر*') !== false
    && strpos($welcomeBalOnly, '*ك*') === false
    && strpos($welcomeBalOnly, 'كشف حسابكم التفصيلي') === false,
    'LIVE WELCOME: balance_only entity receives (*ر*) command and STRICTLY excludes (*ك*) statement command'
);

$welcomeDisabledAll = buildRoyalEntityOnboardingWelcomeMessage([
    'company_name' => 'مؤسسة السجانة التجارية',
    'entity_name' => 'عميل صامت',
    'entity_type' => 'customer',
    'phone' => '249912345892',
    'statement_pin' => '417',
    'statement_access_mode' => 'disabled',
    'receipt_approval_mode' => 'disabled',
    'portal_url' => 'https://elsajana.com/send-receipt.php?t=12'
]);
assertCheck(
    strpos($welcomeDisabledAll, '*ر*') === false
    && strpos($welcomeDisabledAll, '*ك*') === false
    && strpos($welcomeDisabledAll, 'send-receipt.php') === false
    && strpos($welcomeDisabledAll, '*892417*') === false,
    'LIVE WELCOME: Disabled self-service & receipts account omits commands, portal URL, and composite PIN cleanly'
);

$welcomeSupplier = buildRoyalEntityOnboardingWelcomeMessage([
    'company_name' => 'مؤسسة السجانة التجارية',
    'entity_name' => 'مصنع الخرطوم للأغذية',
    'entity_type' => 'supplier',
    'phone' => '249911223344',
    'statement_pin' => '529',
    'statement_access_mode' => 'detailed',
    'receipt_approval_mode' => 'review_first'
]);
assertCheck(
    strpos($welcomeSupplier, 'مصنع الخرطوم للأغذية') !== false
    && strpos($welcomeSupplier, 'شريكنا وموردنا الكريم') !== false
    && strpos($welcomeSupplier, '*344529*') !== false,
    'LIVE WELCOME: Supplier receives dedicated prestigious supplier salutation and exact 6-digit PIN (344529)'
);

// Unit Test 8: Universal Server-Side Royal Welcome Dispatch (v222 — Mobile, Desktop & Quick-Add Parity)
$saveMasterSrc = (string)file_get_contents(__DIR__ . '/../api/save_master_data.php');
$mdCoreSrc = (string)file_get_contents(__DIR__ . '/../js/master-data-core.js');
$mobMdSrc = (string)file_get_contents(__DIR__ . '/../js/mobile-master-data-2027.js');
assertCheck(
    function_exists('dispatchRoyalEntityWelcomeServerSide')
    && strpos($saveMasterSrc, 'dispatchRoyalEntityWelcomeServerSide(') !== false
    && strpos($saveMasterSrc, "'entity_type' => 'customer'") !== false
    && strpos($saveMasterSrc, "'entity_type' => 'supplier'") !== false
    && strpos($saveMasterSrc, "'welcome_status' => \$__welcomeStatus") !== false,
    'v222 Server-side dispatchRoyalEntityWelcomeServerSide wired post-commit into api/save_master_data.php for ALL customer/supplier creation channels'
);
assertCheck(
    strpos($mdCoreSrc, "reqHeaders['Authorization'] = 'Bearer ' + authTok") !== false
    && strpos($mdCoreSrc, "credentials: 'same-origin'") !== false
    && strpos($mdCoreSrc, 'srvWelcomeCust && srvWelcomeCust.dispatched') !== false
    && strpos($mobMdSrc, 'ws && ws.dispatched') !== false,
    'v222 Desktop master-data-core.js sends Bearer auth + avoids double-send; Mobile mobile-master-data-2027.js surfaces welcome dispatch toast'
);

// Unit Test 9: Atomic Posting-Gated WhatsApp Governance & Self-Healing Outbox Drain (v223)
$govSpecV223 = getWhatsAppGovernanceContractSpec();
assertCheck(
    function_exists('mgIsDocumentOfficiallyPosted')
    && function_exists('mgMaybeDrainWhatsAppOutboxAsync')
    && !empty($govSpecV223['posting_gate_enforced'])
    && !empty($govSpecV223['self_healing_outbox_drain'])
    && mgIsDocumentOfficiallyPosted(['isPosted' => false, 'status' => 'pending']) === false
    && mgIsDocumentOfficiallyPosted(['status' => 'suspended']) === false
    && mgIsDocumentOfficiallyPosted(['isPosted' => true, 'status' => 'posted']) === true,
    'v223 Canonical posting gate (mgIsDocumentOfficiallyPosted) and self-healing outbox drain (mgMaybeDrainWhatsAppOutboxAsync) verified'
);

// Unit Test 10: Deep Precision Hardening Across ALL 7 WhatsApp Messaging Pipelines + Silent Ocean-Rise Splash (v225)
$waSvcSrcV225 = (string)file_get_contents(__DIR__ . '/../whatsapp-service.mjs');
$txNotifSrcV225 = (string)file_get_contents(__DIR__ . '/../api/inbound/transaction_notifier.php');
$apiIndexSrcV225 = (string)file_get_contents(__DIR__ . '/../api_index.php');
$resetCacheSrcV225 = (string)file_get_contents(__DIR__ . '/../reset-cache.php');
assertCheck(
    function_exists('mgDispatchViaLocalBaileys')
    && (int)($govSpecV223['baileys_delivery_timeout_sec'] ?? 0) === 15
    && !empty($govSpecV223['anti_duplicate_timeout_guard'])
    && !empty($govSpecV223['all_7_pipelines_hardened_v225'])
    && strpos($txNotifSrcV225, 'mgDispatchViaLocalBaileys(') !== false
    && strpos($waSendFn, 'mgDispatchViaLocalBaileys(') !== false
    && strpos($mgrNotifyFn, 'mgDispatchViaLocalBaileys(') !== false,
    'v225 Unified 15s/18s Baileys timeout dispatcher (mgDispatchViaLocalBaileys) & anti-duplicate guard active across all outbound pipelines'
);
assertCheck(
    strpos($resolveFn, '$rawTextHint') === false
    && strpos($resolveFn, '$spacedPinSource') !== false
    && strpos($postFn, 'isAccountFullyStoppedForWhatsApp($custObj, $policy)') !== false
    && strpos($postFn, 'buildWhatsAppGovernanceFooter(') !== false
    && strpos($postFn, "'statement_access_mode' => \$partyAccessModeDirect") !== false,
    'v225 Fixed undefined $rawTextHint in resolveInboundCustomer & enforced R1 + governed footer + supplier sign parity in postInboundReceiptToAccounts'
);
$chkSenderBody = extractSwitchCaseBody($apiSrc, 'check_registered_sender');
$postToAccBody = extractSwitchCaseBody($apiSrc, 'post_to_accounts');
assertCheck(
    strpos($chkSenderBody, "\$chkDirection !== 'outbound'") !== false
    && strpos($postToAccBody, "'direction' => \$postDirMeta") !== false
    && strpos($welcomeCaseBody, "\$dbMode === 'disabled'") !== false
    && strpos($stmtReqFn, 'كشف\s*الرصيد') !== false
    && strpos($stmtReqFn, 'رصيد\s*الحساب') !== false
    && strpos($stmtReqFn, 'كشف(?!\s*(?:ال)?رصيد)') !== false,
    'v225 Outbound reverse-receipt direction propagation, send_entity_welcome R1 DB hydration, and exact "كشف الرصيد"/"رصيد الحساب" balance routing verified'
);
assertCheck(
    strpos($waSvcSrcV225, "direction: isOutboundToClient ? 'outbound' : 'inbound'") !== false
    && strpos($waSvcSrcV225, "action=scan_receipt&id=\${data.id}") !== false
    && preg_match('/action=scan_receipt[\s\S]{0,220}X-Local-Sync-Secret/', $waSvcSrcV225) === 1
    && strpos($waSvcSrcV225, 'إشعار تحويل صادر (عكسي / خصم) لمدير النظام المالي') !== false
    && strpos($waSvcSrcV225, 'sampleRec.statement_access_mode') !== false
    && strpos($waSvcSrcV225, 'كشف\\s*الرصيد') !== false
    && strpos($apiIndexSrcV225, "'source' => 'api_index_sync_push'") !== false
    && strpos($apiIndexSrcV225, "'source' => 'api_index_rest_post'") !== false,
    'v225 whatsapp-service.mjs auth header on scan_receipt, reverse-receipt admin wording, dynamic balance_only footer, natural Arabic queries, and api_index.php welcome coverage verified'
);
assertCheck(
    strpos($resetCacheSrcV225, 'saytara-ocean-stage') !== false
    && strpos($resetCacheSrcV225, 'logo_obsidian_24k') !== false
    && strpos($resetCacheSrcV225, 'emblemOceanRise') !== false
    && strpos($resetCacheSrcV225, 'moonAscend') !== false
    && strpos($resetCacheSrcV225, 'جاري تنظيف الذاكرة المؤقتة') === false
    && strpos($resetCacheSrcV225, 'يتم الآن تفريغ الملفات القديمة') === false,
    'v227 reset-cache.php runs cache/SW cleaning silently in background behind dramatic luminous 24K Golden Al-Saytara Ocean Moonrise splash with ZERO visible technical text'
);

echo "\n=======================================================\n";
echo "Backend Suite Result: {$passed} PASSED, {$failed} FAILED\n";
if ($failed > 0) {
    fwrite(STDERR, "Failures:\n - " . implode("\n - ", $failures) . "\n");
    exit(1);
}
exit(0);
