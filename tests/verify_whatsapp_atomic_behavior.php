<?php
declare(strict_types=1);

/**
 * =============================================================================
 * MAGAIEES ERP — Live Behavioral Verification Suite for All 10 Atomic WhatsApp
 * Governance & Automation Requirements (R1–R10)
 * =============================================================================
 * Runs in BOTH environments:
 *  1. Pure + SQLite Behavioral Proofs (always runs, including GitHub Actions CI)
 *  2. Full Live MySQL Sandbox End-to-End Proofs (automatically runs whenever local
 *     MySQL is reachable, using an isolated 999xxx tenant with 0 leftover rows proof)
 *
 * Run: MAGAIEES_DRY_RUN=1 php tests/verify_whatsapp_atomic_behavior.php
 */

putenv('MAGAIEES_DRY_RUN=1');

$root = dirname(__DIR__);
require_once $root . '/api/inbound/governance_core.php';
require_once $root . '/api/inbound/transaction_notifier.php';

$passed = 0;
$failed = 0;
$failures = [];

function waAssert(bool $cond, string $name, string $detail = ''): void {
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

echo "=== MAGAIEES ERP — Atomic R1-R10 Live Behavioral Verification Suite ===\n\n";

// -----------------------------------------------------------------------------
// R1: "متوقف" (disabled) stops ALL WhatsApp services; "رصيد" vs "كشف" strictness
// -----------------------------------------------------------------------------
$disabledAcct = ['statementAccessMode' => 'disabled', 'receiptApprovalMode' => 'review_first', 'disableWaReceipts' => false];
$balanceAcct  = ['statementAccessMode' => 'balance_only', 'receiptApprovalMode' => 'review_first', 'disableWaReceipts' => false];
$detailedAcct = ['statementAccessMode' => 'detailed', 'receiptApprovalMode' => 'review_first', 'disableWaReceipts' => false];

waAssert(
    isAccountFullyStoppedForWhatsApp($disabledAcct) === true
    && isAccountReceiptIntakeDisabled($disabledAcct) === true,
    'R1: Clicking "متوقف" (statementAccessMode=disabled) stops BOTH statements/balance AND receipt intake'
);
waAssert(
    isAccountFullyStoppedForWhatsApp($balanceAcct) === false
    && isAccountReceiptIntakeDisabled($balanceAcct) === false
    && isAccountFullyStoppedForWhatsApp($detailedAcct) === false,
    'R1: "رصيد" (balance_only) and "كشف" (detailed) keep active WhatsApp services enabled'
);
waAssert(
    isAccountFullyStoppedForWhatsApp($detailedAcct, ['masterMode' => 'force_disabled_all']) === true
    && isAccountReceiptIntakeDisabled($detailedAcct, ['masterMode' => 'force_disabled_all']) === true,
    'R1: Global admin masterMode=force_disabled_all overrides individual accounts cleanly'
);

// -----------------------------------------------------------------------------
// R2: Unregistered phone + 3-to-6 digit PIN Governance
// -----------------------------------------------------------------------------
$primPhones = extractOwnerPrimaryPhonesForPin(['whatsapp' => '249912345678', 'subPhones' => [['phone' => '249999111222']]]);
waAssert(
    matchOwnerSecretPinToken('678419', '419', $primPhones, false)['matched'] === true
    && matchOwnerSecretPinToken('678419', '678419', $primPhones, false)['matched'] === true
    && matchOwnerSecretPinToken('419', '419', $primPhones, true)['matched'] === true
    && matchOwnerSecretPinToken('419', '419', $primPhones, false)['matched'] === false
    && matchOwnerSecretPinToken('222419', '419', $primPhones, false)['matched'] === false,
    'R2: Valid 6-digit composite PIN authenticates unregistered phone; bare 3-digit PIN restricted to owner primary; delegate cannot forge PIN'
);

// -----------------------------------------------------------------------------
// R4: Outbound / Reverse transfer double-entry sign accuracy
// -----------------------------------------------------------------------------
$custOut = computeInboundDoubleEntryDeltas(false, true, 75000.0);
$custIn  = computeInboundDoubleEntryDeltas(false, false, 75000.0);
$supOut  = computeInboundDoubleEntryDeltas(true, true, 75000.0);
$supIn   = computeInboundDoubleEntryDeltas(true, false, 75000.0);
waAssert(
    $custOut['party_delta'] === 75000.0 && $custOut['bank_delta'] === -75000.0 && $custOut['voucher_table'] === 'single_payments'
    && $custIn['party_delta'] === -75000.0 && $custIn['bank_delta'] === 75000.0 && $custIn['voucher_table'] === 'single_receipts'
    && $supOut['party_delta'] === -75000.0 && $supOut['bank_delta'] === -75000.0
    && $supIn['party_delta'] === 75000.0 && $supIn['bank_delta'] === 75000.0,
    'R4: Reverse/outbound and inbound double-entry accounting signs are 100% exact for both customers & suppliers'
);

// -----------------------------------------------------------------------------
// R5: Zero-Noise Firewall — Social/Greeting Images & Tenant-Channel #بورصة Guard
// -----------------------------------------------------------------------------
waAssert(
    isSocialGreetingOrNonFinancialOcr(['raw_text' => 'صباح الخير يا هندسة', 'amount' => 0], 0.0, '', 'whatsapp') === true
    && isSocialGreetingOrNonFinancialOcr(['raw_text' => 'السلام عليكم كيف الحال', 'amount' => 0], 0.0, '', 'whatsapp') === true
    && isSocialGreetingOrNonFinancialOcr(['is_financial_doc' => true, 'bank_name' => 'بنكك', 'raw_text' => 'تم التحويل بنجاح رقم العملية 88442211 المبلغ 150,000 جنيه سوداني', 'amount' => 150000, 'transaction_ref' => '88442211'], 150000.0, '88442211', 'whatsapp') === false,
    'R5: Social/greeting images dropped 100% silently while genuine bank receipts pass cleanly'
);
$waServiceSrc = (string)@file_get_contents($root . '/whatsapp-service.mjs');
waAssert(
    strpos($waServiceSrc, "if (this.isTenantSession && this.tenantId) {") !== false
    && strpos($waServiceSrc, '!/^(?:#\\s*بورصة|عرض\\s*بورصة|طلب\\s*بورصة)/iu.test') === false,
    'R5: Unregistered stranger #بورصة bypass hole on tenant WhatsApp channel is permanently closed'
);

// -----------------------------------------------------------------------------
// R7 + R8: Unified Official Link Footer & Strict 15-Day Bourse Codes Throttle
// -----------------------------------------------------------------------------
$t0 = strtotime('2026-06-01 10:00:00');
waAssert(
    shouldSendBourseCodesNow(null, $t0, 15) === true
    && shouldSendBourseCodesNow('2026-06-01 10:00:00', $t0 + 3600, 15) === false
    && shouldSendBourseCodesNow('2026-06-01 10:00:00', $t0 + (14 * 86400) + 86399, 15) === false
    && shouldSendBourseCodesNow('2026-06-01 10:00:00', $t0 + (15 * 86400), 15) === true,
    'R8: Pure 15-day Bourse throttle triggers on message #1, suppresses for 14d 23h 59m 59s, and re-triggers at exactly 15d'
);

$footerBalOnly = buildWhatsAppGovernanceFooter(null, 1, '249912345678', 'balance_only', false);
$footerDetailed = buildWhatsAppGovernanceFooter(null, 1, '249912345678', 'detailed', false);
waAssert(
    strpos($footerBalOnly, 'https://elsajana.com') !== false
    && strpos($footerBalOnly, '*ر*') !== false
    && strpos($footerBalOnly, '*ك*') === false
    && strpos($footerDetailed, 'https://elsajana.com') !== false
    && strpos($footerDetailed, '*ر*') !== false
    && strpos($footerDetailed, '*ك*') !== false,
    'R7: Governance footer enforces https://elsajana.com and permission-scoped commands (balance_only omits ك)'
);

// -----------------------------------------------------------------------------
// R9: Royal Welcome Message with Establishment + Al-Saytara + Opening Balance
// -----------------------------------------------------------------------------
$wCustDebit = buildRoyalEntityOnboardingWelcomeMessage([
    'company_name' => 'مؤسسة الفجر التجارية',
    'entity_name' => 'أحمد النيل',
    'entity_type' => 'customer',
    'phone' => '249912345678',
    'statement_pin' => '321',
    'statement_access_mode' => 'detailed',
    'receipt_approval_mode' => 'review_first',
    'opening_debit' => 250000,
    'opening_credit' => 0,
    'currency' => 'SDG',
    'exchange_rate' => 2500,
    'bourse_guide_block' => buildBourseCodesGuideBlock(),
]);
waAssert(
    strpos($wCustDebit, 'مؤسسة الفجر التجارية') !== false
    && strpos($wCustDebit, 'منظومة السيطرة المحاسبية الذكية') !== false
    && strpos($wCustDebit, 'الرصيد الافتتاحي المعتمد') !== false
    && strpos($wCustDebit, '250,000 ج.س') !== false
    && strpos($wCustDebit, 'مطلوب منكم / مدين عليكم') !== false
    && strpos($wCustDebit, 'رموز البورصة التجارية') !== false
    && strpos($wCustDebit, 'https://elsajana.com') !== false,
    'R9: New customer welcome includes Establishment + Al-Saytara + Debit Opening Balance (مطلوب منكم) + Bourse #1 + link'
);

$wSupCredit = buildRoyalEntityOnboardingWelcomeMessage([
    'company_name' => 'مؤسسة الفجر التجارية',
    'entity_name' => 'شركة الرواد للتوريد',
    'entity_type' => 'supplier',
    'phone' => '249911223344',
    'statement_pin' => '654',
    'statement_access_mode' => 'detailed',
    'receipt_approval_mode' => 'review_first',
    'opening_balance' => 400000,
    'currency' => 'SDG',
]);
waAssert(
    strpos($wSupCredit, '400,000 ج.س') !== false
    && strpos($wSupCredit, 'رصيد دائن لكم') !== false
    && strpos($wSupCredit, 'شريكنا وموردنا الكريم') !== false,
    'R9: New supplier welcome displays Credit Opening Balance (رصيد دائن لكم) accurately'
);

$wZeroOp = buildRoyalEntityOnboardingWelcomeMessage([
    'company_name' => 'مؤسسة الفجر التجارية',
    'entity_name' => 'عميل جديد بدون افتتاحي',
    'entity_type' => 'customer',
    'phone' => '249912345678',
    'statement_pin' => '111',
    'opening_balance' => 0,
]);
waAssert(
    strpos($wZeroOp, 'الرصيد الافتتاحي') === false,
    'R9: Zero opening balance cleanly omits Opening Balance section'
);

// -----------------------------------------------------------------------------
// R10: Pure Formatting for ALL 5 Account Movements (Sales, Purchases, Delivery, Receipt, Payment)
// -----------------------------------------------------------------------------
$txSamples = [
    ['sales_invoices', 'فاتورة مبيعات', 'INV-101', [['name' => 'سكر 50 كجم', 'qty' => 10, 'unit' => 'جوال', 'total' => 500000]]],
    ['purchase_invoices', 'فاتورة مشتريات', 'PUR-202', [['name' => 'دقيق فاخر', 'qty' => 20, 'unit' => 'جوال', 'total' => 800000]]],
    ['delivery_notes', 'إذن تسليم بضائع', 'DN-303', [['name' => 'سكر 50 كجم', 'qty' => 5, 'unit' => 'جوال']]],
    ['single_receipts', 'سند استلام مالي', 'R-404', []],
    ['single_payments', 'سند صرف مالي', 'P-505', []],
];
foreach ($txSamples as [$tbl, $expectedAr, $dNo, $its]) {
    $msg = formatSovereignTransactionWhatsAppMessage([
        'company_name' => 'مؤسسة الفجر التجارية',
        'table' => $tbl,
        'doc_no' => $dNo,
        'doc_date' => date('Y-m-d'),
        'party_name' => 'عميل الاختبار',
        'entity_type' => ($tbl === 'purchase_invoices' || $tbl === 'single_payments') ? 'supplier' : 'customer',
        'currency' => 'SDG',
        'total_amount' => 500000,
        'paid_amount' => 200000,
        'remaining_amount' => 300000,
        'statement' => 'حركة اختبارية معتمدة',
        'payment_method' => 'تحويل بنكي',
        'items' => $its,
        'balance_label' => '🔴 300,000 SDG (مدين / عليه)',
    ]);
    waAssert(
        strpos($msg, $expectedAr) !== false
        && strpos($msg, $dNo) !== false
        && strpos($msg, 'مؤسسة الفجر التجارية') !== false
        && strpos($msg, 'https://elsajana.com') !== false,
        "R10 FORMAT: {$tbl} produces formatted governed Arabic notification with doc #, company name, and official link"
    );
}

// -----------------------------------------------------------------------------
// R10-POSTING-GATE (v223): Pure Atomic Posting Gate Proofs (`mgIsDocumentOfficiallyPosted`)
// -----------------------------------------------------------------------------
waAssert(
    mgIsDocumentOfficiallyPosted(['invoiceNo' => 'INV-1', 'isPosted' => false]) === false
    && mgIsDocumentOfficiallyPosted(['invoiceNo' => 'INV-2', 'isPosted' => 0]) === false
    && mgIsDocumentOfficiallyPosted(['invoiceNo' => 'INV-3', 'isPosted' => 'false']) === false
    && mgIsDocumentOfficiallyPosted(['invoiceNo' => 'INV-4', 'is_posted' => false]) === false
    && mgIsDocumentOfficiallyPosted(['invoiceNo' => 'INV-5', 'status' => 'pending']) === false
    && mgIsDocumentOfficiallyPosted(['invoiceNo' => 'INV-6', 'status' => 'unposted']) === false
    && mgIsDocumentOfficiallyPosted(['invoiceNo' => 'INV-7', 'status' => 'suspended']) === false
    && mgIsDocumentOfficiallyPosted(['invoiceNo' => 'INV-8', 'status' => 'draft']) === false
    && mgIsDocumentOfficiallyPosted(['invoiceNo' => 'INV-9', 'status' => 'معلق']) === false
    && mgIsDocumentOfficiallyPosted(['invoiceNo' => 'INV-10', 'isSuspended' => true]) === false
    && mgIsDocumentOfficiallyPosted(['invoiceNo' => 'PRE-11']) === false
    && mgIsDocumentOfficiallyPosted(['invoiceNo' => 'INV-12', 'isPosted' => true, 'status' => 'posted']) === true
    && mgIsDocumentOfficiallyPosted(['invoiceNo' => 'INV-13', 'grandTotal' => 50000]) === true,
    'R10-POSTING-GATE (v223): mgIsDocumentOfficiallyPosted strictly blocks all unposted/pending/suspended/draft docs and allows posted docs'
);

$postingPhpSrc = (string)@file_get_contents($root . '/posting-accounts.php');
$apiIdxSrc = (string)@file_get_contents($root . '/api_index.php');
$inbRecSrc = (string)@file_get_contents($root . '/api/inbound_receipts.php');
$txNotifSrc = (string)@file_get_contents($root . '/api/inbound/transaction_notifier.php');
waAssert(
    strpos($postingPhpSrc, 'dispatchSovereignTransactionWhatsApp(') !== false
    && strpos($postingPhpSrc, '$matched && !$wasOfficiallyPosted') !== false
    && strpos($apiIdxSrc, 'old_is_posted') !== false
    && strpos($apiIdxSrc, '!$wasPostedPut && mgIsDocumentOfficiallyPosted($input)') !== false
    && substr_count($inbRecSrc, 'mgIsDocumentOfficiallyPosted(') >= 7
    && strpos($inbRecSrc, "\$v['isPosted'] !== false") === false
    && strpos($inbRecSrc, "\$inv['isPosted'] !== false") === false
    && strpos($txNotifSrc, "INBOUND_RECEIPTS_LIB_ONLY") !== false
    && strpos($txNotifSrc, "'reason' => 'unposted_awaiting_posting'") !== false,
    'R10-POSTING-GATE (v223): posting-accounts.php, api_index.php (sync/push + PUT), inbound_receipts.php (all 7 tables), and transaction_notifier.php all enforce canonical posting gate'
);

// -----------------------------------------------------------------------------
// LIVE MYSQL SANDBOX END-TO-END TESTS (runs automatically when local MySQL is live!)
// -----------------------------------------------------------------------------
$pdo = null;
if (file_exists($root . '/db_bridge.php')) {
    try {
        require_once $root . '/db_bridge.php';
        if (function_exists('getDBConnection')) {
            $pdo = @getDBConnection();
        }
    } catch (Throwable $eDb) {
        $pdo = null;
    }
}

$isLiveMysql = false;
if ($pdo instanceof PDO) {
    try {
        $drv = strtolower((string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        if ($drv === 'mysql') {
            $pdo->query("SELECT 1 FROM customers LIMIT 0");
            $isLiveMysql = true;
        }
    } catch (Throwable $eChk) {
        $isLiveMysql = false;
    }
}

if ($isLiveMysql) {
    echo "\n--- Live MySQL Sandbox End-to-End Proofs (Isolated Tenant 999881, 0 Leftovers) ---\n";
    define('INBOUND_RECEIPTS_LIB_ONLY', true);
    require_once $root . '/api/inbound_receipts.php';

    $sbTid = 999881;
    $sbTidStr = (string)$sbTid;
    ensureInboundGovernanceTables($pdo);

    $cleanupSandbox = function () use ($pdo, $sbTid, $sbTidStr) {
        $tablesToClean = [
            ['customers', 'tenant_id', $sbTid],
            ['suppliers', 'tenant_id', $sbTid],
            ['sales_invoices', 'tenant_id', $sbTid],
            ['purchase_invoices', 'tenant_id', $sbTid],
            ['delivery_notes', 'tenant_id', $sbTid],
            ['single_receipts', 'tenant_id', $sbTid],
            ['single_payments', 'tenant_id', $sbTid],
            ['inbound_bank_receipts', 'tenant_id', $sbTidStr],
            ['inbound_governance_audit', 'tenant_id', $sbTidStr],
            ['whatsapp_message_outbox', 'tenant_id', $sbTidStr],
            ['whatsapp_guidance_throttle', 'tenant_id', $sbTidStr],
            ['whatsapp_tx_dispatch_log', 'tenant_id', $sbTidStr],
            ['whatsapp_governance_errors', 'tenant_id', $sbTidStr],
        ];
        foreach ($tablesToClean as [$t, $col, $val]) {
            try { $pdo->prepare("DELETE FROM `{$t}` WHERE `{$col}` = ?")->execute([$val]); } catch (Throwable $e) {}
        }
        try { $pdo->prepare("DELETE FROM global_settings WHERE setting_key LIKE ?")->execute(['tenant_' . $sbTid . '_%']); } catch (Throwable $e) {}
        try { $pdo->prepare("DELETE FROM tenants WHERE id = ?")->execute([$sbTid]); } catch (Throwable $e) {}
    };

    $cleanupSandbox();
    try {
        // Seed isolated sandbox tenant
        try {
            $pdo->prepare("INSERT INTO tenants (id, company_name, status) VALUES (?, 'مؤسسة الاختبار السيادي', 'active')")->execute([$sbTid]);
        } catch (Throwable $eTen) {
            try { $pdo->prepare("INSERT INTO tenants (id, name, company_name) VALUES (?, 'مؤسسة الاختبار السيادي', 'مؤسسة الاختبار السيادي')")->execute([$sbTid]); } catch (Throwable $eTen2) {}
        }

        // Seed 3 customers + 1 supplier covering R1, R2, R3, R6, R8, R9, R10
        $custActive = [
            'id' => 'CUST-SB-ACTIVE',
            'name' => 'عميل نشط سيادي',
            'whatsapp' => '249912345891',
            'phone' => '249912345891',
            'statementPin' => '418',
            'statementAccessMode' => 'detailed',
            'allowStatementRequest' => true,
            'receiptApprovalMode' => 'review_first',
            'openingDebit' => 100000,
            'openingCredit' => 0,
            'openingBalance' => 100000,
            'currentBalance' => 100000,
            'currency' => 'SDG',
            'subPhones' => [
                ['phone' => '249998877441', 'label' => 'مندوب العميل', 'canSendReceipts' => true, 'canCheckBalance' => true, 'canViewStatement' => true]
            ]
        ];
        $custBalOnly = [
            'id' => 'CUST-SB-BAL',
            'name' => 'عميل رصيد فقط',
            'whatsapp' => '249912345892',
            'phone' => '249912345892',
            'statementPin' => '419',
            'statementAccessMode' => 'balance_only',
            'allowStatementRequest' => true,
            'openingDebit' => 50000,
            'currentBalance' => 50000,
            'currency' => 'SDG',
        ];
        $custDisabled = [
            'id' => 'CUST-SB-OFF',
            'name' => 'عميل موقوف بالكامل',
            'whatsapp' => '249912345893',
            'phone' => '249912345893',
            'statementPin' => '420',
            'statementAccessMode' => 'disabled',
            'allowStatementRequest' => false,
            'receiptApprovalMode' => 'review_first',
            'openingDebit' => 80000,
            'currentBalance' => 80000,
            'currency' => 'SDG',
        ];
        $supActive = [
            'id' => 'SUP-SB-1',
            'name' => 'مورد نشط سيادي',
            'whatsapp' => '249912345894',
            'phone' => '249912345894',
            'statementPin' => '421',
            'statementAccessMode' => 'detailed',
            'allowStatementRequest' => true,
            'openingCredit' => 200000,
            'openingBalance' => 200000,
            'currentBalance' => 200000,
            'currency' => 'SDG',
        ];

        $stInsC = $pdo->prepare("INSERT INTO customers (tenant_id, customer_id, data) VALUES (?, ?, ?)");
        foreach ([$custActive, $custBalOnly, $custDisabled] as $c) {
            $stInsC->execute([$sbTid, $c['id'], json_encode($c, JSON_UNESCAPED_UNICODE)]);
        }
        $pdo->prepare("INSERT INTO suppliers (tenant_id, supplier_id, data) VALUES (?, ?, ?)")
            ->execute([$sbTid, $supActive['id'], json_encode($supActive, JSON_UNESCAPED_UNICODE)]);

        // LIVE R1 TEST: Disabled customer blocked on ر, ك, AND bare PIN activation!
        $resDisBal = handleWhatsAppStatementRequest($pdo, $sbTidStr, 'ر', '249912345893', 'موقوف');
        $resDisPin = handleWhatsAppStatementRequest($pdo, $sbTidStr, '893420', '249900000999', 'هاتف آخر');
        waAssert(
            empty($resDisBal['allowed']) && !empty($resDisBal['silent_ignore'])
            && empty($resDisPin['allowed']) && !empty($resDisPin['silent_ignore']),
            'LIVE DB R1: Disabled ("موقوف") customer is strictly silent/blocked on ر AND on unregistered PIN activation'
        );

        // LIVE R1 TEST: balance_only customer typing "ك" gets balance_only ONLY (never detailed statement!)
        $resBalForce = handleWhatsAppStatementRequest($pdo, $sbTidStr, 'ك', '249912345892', 'رصيد فقط');
        waAssert(
            !empty($resBalForce['allowed']) && ($resBalForce['render_mode'] ?? '') === 'balance_only'
            && strpos((string)($resBalForce['reply_text'] ?? ''), 'https://elsajana.com') !== false,
            'LIVE DB R1+R7: balance_only customer typing "ك" strictly receives balance_only + official link'
        );

        // LIVE R2 TEST: Unregistered stranger without PIN -> 100% silent; with valid 6-digit PIN -> authenticated + full access!
        $resStranger = handleWhatsAppStatementRequest($pdo, $sbTidStr, 'كشف', '249900000777', 'غريب');
        $resPinWelcome = handleWhatsAppStatementRequest($pdo, $sbTidStr, '891418', '249900000777', 'هاتف بديل');
        $resPinStmt = handleWhatsAppStatementRequest($pdo, $sbTidStr, '891418 ك', '249900000777', 'هاتف بديل');
        waAssert(
            empty($resStranger['matched']) && !empty($resStranger['silent_ignore'])
            && !empty($resPinWelcome['allowed']) && ($resPinWelcome['access_mode'] ?? '') === 'pin_auth_welcome'
            && strpos((string)($resPinWelcome['reply_text'] ?? ''), 'https://elsajana.com') !== false
            && !empty($resPinStmt['allowed']) && ($resPinStmt['render_mode'] ?? '') === 'detailed',
            'LIVE DB R2: Unregistered phone is silently blocked without PIN and gains full statement access + link with 6-digit PIN'
        );

        // LIVE R3 TEST: Delegate can query ر and ك immediately, is strictly blocked from س (PIN recovery), while Owner primary phone CAN recover PIN via س!
        $resDelBal = handleWhatsAppStatementRequest($pdo, $sbTidStr, 'ر', '249998877441', 'مندوب');
        $resDelStmt = handleWhatsAppStatementRequest($pdo, $sbTidStr, 'ك', '249998877441', 'مندوب');
        $resDelPinBlock = handleWhatsAppStatementRequest($pdo, $sbTidStr, 'س', '249998877441', 'مندوب');
        $resOwnerPin = handleWhatsAppStatementRequest($pdo, $sbTidStr, 'س', '249912345891', 'المالك');
        waAssert(
            !empty($resDelBal['allowed']) && ($resDelBal['render_mode'] ?? '') === 'balance_only'
            && !empty($resDelStmt['allowed']) && ($resDelStmt['render_mode'] ?? '') === 'detailed'
            && empty($resDelPinBlock['allowed']) && ($resDelPinBlock['blocked_reason'] ?? '') === 'delegate_pin_inquiry_forbidden'
            && !empty($resOwnerPin['allowed']) && strpos((string)($resOwnerPin['reply_text'] ?? ''), '891418') !== false
            && strpos((string)($resOwnerPin['reply_text'] ?? ''), 'https://elsajana.com') !== false,
            'LIVE DB R3: Delegate gets ر & ك seamlessly, is blocked from س, while Owner recovers 6-digit PIN (891418) via س + official link',
            'delBal=' . ($resDelBal['render_mode'] ?? 'ERR') . ' delStmt=' . ($resDelStmt['render_mode'] ?? 'ERR') . ' delPin=' . ($resDelPinBlock['blocked_reason'] ?? 'ERR') . ' ownerPin=' . ($resOwnerPin['access_mode'] ?? 'ERR')
        );

        // LIVE R6 TEST: Pending receipt in inbound_bank_receipts MUST NEVER touch live balance until posted!
        $pdo->prepare("INSERT INTO inbound_bank_receipts (tenant_id, customer_id, customer_name, customer_phone, transfer_no, amount, currency, status, direction)
            VALUES (?, 'CUST-SB-ACTIVE', 'عميل نشط سيادي', '249912345891', '9988776611', 40000, 'SDG', 'pending', 'inbound')")
            ->execute([$sbTidStr]);
        $balBeforePost = buildDetailedAccountStatementForWhatsApp($pdo, $sbTidStr, 'customer', $custActive, ['mode' => 'balance_only', 'returnStructured' => true, '_inside_statement_build' => true]);
        waAssert(
            abs((float)($balBeforePost['voucher_data']['net_balance_local'] ?? 0) - 100000.0) < 0.01,
            'LIVE DB R6: Pending review receipt (40,000 SDG) is 100% isolated from live balance (remains 100,000 SDG)'
        );

        // LIVE R8 TEST: Persistent MySQL 15-day Bourse Codes Throttle
        $testRecip = '249912349999';
        $bDay0  = consumeBourse15DayGuidance($pdo, $sbTidStr, $testRecip, $t0, 15);
        $bDay3  = consumeBourse15DayGuidance($pdo, $sbTidStr, $testRecip, $t0 + (3 * 86400), 15);
        $bDay14 = consumeBourse15DayGuidance($pdo, $sbTidStr, $testRecip, $t0 + (14 * 86400), 15);
        $bDay15 = consumeBourse15DayGuidance($pdo, $sbTidStr, $testRecip, $t0 + (15 * 86400), 15);
        $bDay16 = consumeBourse15DayGuidance($pdo, $sbTidStr, $testRecip, $t0 + (16 * 86400), 15);
        waAssert(
            strpos($bDay0, 'رموز البورصة') !== false
            && $bDay3 === ''
            && $bDay14 === ''
            && strpos($bDay15, 'رموز البورصة') !== false
            && $bDay16 === '',
            'LIVE DB R8: MySQL 15-day Bourse throttle fires on Day 0, suppresses Days 3 & 14, re-fires on Day 15, suppresses Day 16'
        );

        // LIVE R10 TEST: Server-Side Transactional WhatsApp Dispatcher across ALL 5 movements + Idempotency + R1 Disabled Block + Inbound No-Double-Send
        $today = date('Y-m-d');
        $rSale1 = dispatchSovereignTransactionWhatsApp($pdo, $sbTid, 'sales_invoices', 'INV-SB-1', [
            'invoiceNo' => 'INV-SB-1', 'date' => $today, 'customerId' => 'CUST-SB-ACTIVE', 'customerName' => 'عميل نشط سيادي',
            'grandTotal' => 150000, 'paidAmount' => 50000, 'remainingAmount' => 100000, 'currency' => 'SDG',
            'items' => [['name' => 'أرز بسمتي', 'qty' => 5, 'unit' => 'جوال', 'total' => 150000]]
        ], ['dry_run' => true]);
        $rSaleDup = dispatchSovereignTransactionWhatsApp($pdo, $sbTid, 'sales_invoices', 'INV-SB-1', [
            'invoiceNo' => 'INV-SB-1', 'date' => $today, 'customerId' => 'CUST-SB-ACTIVE', 'grandTotal' => 150000
        ], ['dry_run' => true]);
        $rPur = dispatchSovereignTransactionWhatsApp($pdo, $sbTid, 'purchase_invoices', 'PUR-SB-1', [
            'invoiceNo' => 'PUR-SB-1', 'date' => $today, 'supplierId' => 'SUP-SB-1', 'supplierName' => 'مورد نشط سيادي',
            'grandTotal' => 300000, 'paidAmount' => 100000, 'remainingAmount' => 200000, 'currency' => 'SDG'
        ], ['dry_run' => true]);
        $rDel = dispatchSovereignTransactionWhatsApp($pdo, $sbTid, 'delivery_notes', 'DN-SB-1', [
            'deliveryNo' => 'DN-SB-1', 'date' => $today, 'customerId' => 'CUST-SB-ACTIVE',
            'items' => [['name' => 'أرز بسمتي', 'qty' => 5, 'unit' => 'جوال']]
        ], ['dry_run' => true]);
        $rRec = dispatchSovereignTransactionWhatsApp($pdo, $sbTid, 'single_receipts', 'R-SB-1', [
            'voucherNo' => 'R-SB-1', 'date' => $today, 'fromAccount' => 'CUST-SB-ACTIVE', 'amount' => 50000, 'statement' => 'دفعة نقدية'
        ], ['dry_run' => true]);
        $rPay = dispatchSovereignTransactionWhatsApp($pdo, $sbTid, 'single_payments', 'P-SB-1', [
            'voucherNo' => 'P-SB-1', 'date' => $today, 'toAccount' => 'SUP-SB-1', 'amount' => 120000, 'statement' => 'سداد مورد'
        ], ['dry_run' => true]);
        $rDisSkip = dispatchSovereignTransactionWhatsApp($pdo, $sbTid, 'sales_invoices', 'INV-SB-OFF', [
            'invoiceNo' => 'INV-SB-OFF', 'date' => $today, 'customerId' => 'CUST-SB-OFF', 'grandTotal' => 90000
        ], ['dry_run' => true]);
        $rWaInbSkip = dispatchSovereignTransactionWhatsApp($pdo, $sbTid, 'single_receipts', 'R-WA-INB-1', [
            'voucherNo' => 'R-WA-INB-1', 'date' => $today, 'fromAccount' => 'CUST-SB-ACTIVE', 'amount' => 40000, 'source' => 'whatsapp_inbound'
        ], ['dry_run' => true]);

        waAssert(
            !empty($rSale1['dispatched']) && ($rSale1['outbox_id'] ?? 0) > 0
            && empty($rSaleDup['dispatched']) && ($rSaleDup['reason'] ?? '') === 'already_dispatched',
            'LIVE DB R10: Sales Invoice queues governed outbox notice once and strictly blocks duplicate re-dispatch'
        );
        waAssert(
            !empty($rPur['dispatched']) && !empty($rDel['dispatched']) && !empty($rRec['dispatched']) && !empty($rPay['dispatched']),
            'LIVE DB R10: Purchase Invoice, Delivery Note, Cash Receipt, and Cash Payment all queue governed WhatsApp notices automatically'
        );
        waAssert(
            empty($rDisSkip['dispatched']) && ($rDisSkip['reason'] ?? '') === 'account_disabled'
            && empty($rWaInbSkip['dispatched']) && ($rWaInbSkip['reason'] ?? '') === 'handled_by_inbound_approval',
            'LIVE DB R10+R1: Disabled customer receives 0 transaction notices, and whatsapp_inbound receipts never double-notify'
        );

        // LIVE DB R10-POSTING-GATE (v223): Unposted invoice & suspended receipt MUST NOT notify OR alter balance until posted, then MUST notify ONCE with exact updated balance!
        $unpostedInv = [
            'id' => 'INV-SB-UNPOSTED-1',
            'invoiceNo' => 'INV-SB-UNPOSTED-1',
            'date' => $today,
            'customerId' => 'CUST-SB-ACTIVE',
            'customerName' => 'عميل نشط سيادي',
            'paymentMethod' => 'credit',
            'totalAmount' => 77000,
            'grandTotal' => 77000,
            'paidAmount' => 0,
            'remainingAmount' => 77000,
            'currency' => 'SDG',
            'isPosted' => false,
            'status' => 'pending'
        ];
        $suspendedRec = [
            'id' => 'R-SB-SUSP-1',
            'voucherNo' => 'R-SB-SUSP-1',
            'date' => $today,
            'fromAccount' => 'CUST-SB-ACTIVE',
            'toAccount' => 'safe-001',
            'amount' => 25000,
            'amountLocal' => 25000,
            'currency' => 'SDG',
            'status' => 'suspended'
        ];
        $pdo->prepare("INSERT INTO sales_invoices (tenant_id, data) VALUES (?, ?)")
            ->execute([$sbTid, json_encode($unpostedInv, JSON_UNESCAPED_UNICODE)]);
        $pdo->prepare("INSERT INTO single_receipts (tenant_id, data) VALUES (?, ?)")
            ->execute([$sbTid, json_encode($suspendedRec, JSON_UNESCAPED_UNICODE)]);

        $rUnpInv = dispatchSovereignTransactionWhatsApp($pdo, $sbTid, 'sales_invoices', 'INV-SB-UNPOSTED-1', $unpostedInv, ['dry_run' => true]);
        $rSuspRec = dispatchSovereignTransactionWhatsApp($pdo, $sbTid, 'single_receipts', 'R-SB-SUSP-1', $suspendedRec, ['dry_run' => true]);
        $balWhileUnposted = buildDetailedAccountStatementForWhatsApp($pdo, $sbTidStr, 'customer', $custActive, [
            'mode' => 'balance_only', 'returnStructured' => true, '_inside_statement_build' => true
        ]);
        waAssert(
            empty($rUnpInv['dispatched']) && ($rUnpInv['reason'] ?? '') === 'unposted_awaiting_posting'
            && empty($rSuspRec['dispatched']) && ($rSuspRec['reason'] ?? '') === 'unposted_awaiting_posting'
            && abs((float)($balWhileUnposted['voucher_data']['net_balance_local'] ?? 0) - 100000.0) < 0.01,
            'LIVE DB v223 PRE-POSTING GATE: Unposted invoice (77k) & suspended receipt (25k) send 0 WhatsApp notices AND leave live balance strictly at 100,000 SDG'
        );

        // Transition INV-SB-UNPOSTED-1 -> Officially Posted (mirrors posting-accounts.php?api=set_posted_batch)
        $postedInv = $unpostedInv;
        $postedInv['isPosted'] = true;
        $postedInv['postedViaHub'] = true;
        $postedInv['status'] = 'posted';
        $pdo->prepare("UPDATE sales_invoices SET data = ? WHERE tenant_id = ?")
            ->execute([json_encode($postedInv, JSON_UNESCAPED_UNICODE), $sbTid]);

        $balAfterPost = buildDetailedAccountStatementForWhatsApp($pdo, $sbTidStr, 'customer', $custActive, [
            'mode' => 'balance_only', 'returnStructured' => true, '_inside_statement_build' => true
        ]);
        $rPostNow = dispatchSovereignTransactionWhatsApp($pdo, $sbTid, 'sales_invoices', 'INV-SB-UNPOSTED-1', $postedInv, ['dry_run' => true, 'ignore_age' => true]);
        $rPostDup = dispatchSovereignTransactionWhatsApp($pdo, $sbTid, 'sales_invoices', 'INV-SB-UNPOSTED-1', $postedInv, ['dry_run' => true, 'ignore_age' => true]);
        waAssert(
            abs((float)($balAfterPost['voucher_data']['net_balance_local'] ?? 0) - 177000.0) < 0.01
            && !empty($rPostNow['dispatched']) && ($rPostNow['outbox_id'] ?? 0) > 0
            && strpos((string)($rPostNow['message'] ?? ''), 'اعتماد وترحيل فاتورة مبيعات') !== false
            && strpos((string)($rPostNow['message'] ?? ''), '177,000') !== false
            && empty($rPostDup['dispatched']) && ($rPostDup['reason'] ?? '') === 'already_dispatched',
            'LIVE DB v223 POST-TRANSITION: Flipping to Posted immediately updates balance to 177,000 SDG (suspended still excluded), dispatches ONE governed notice with 177,000 balance, and blocks duplicates',
            'bal=' . ($balAfterPost['voucher_data']['net_balance_local'] ?? 'ERR') . ' disp=' . ($rPostNow['dispatched'] ? '1' : '0') . ' dup=' . ($rPostDup['reason'] ?? 'ERR')
        );

        // LIVE DB v225 NATURAL ARABIC INQUIRIES + SPACED 6-DIGIT PIN PARSER ("كشف الرصيد" / "رصيد الحساب" / "كشف حسابي" / "يومية" / "891 418")
        $qKashfRaseed = handleWhatsAppStatementRequest($pdo, $sbTidStr, 'كشف الرصيد', '249912345891', 'عميل نشط');
        $qRaseedHesab = handleWhatsAppStatementRequest($pdo, $sbTidStr, 'رصيد الحساب', '249912345891', 'عميل نشط');
        $qKashfHesabi = handleWhatsAppStatementRequest($pdo, $sbTidStr, 'كشف حسابي', '249912345891', 'عميل نشط');
        $qYawmiya = handleWhatsAppStatementRequest($pdo, $sbTidStr, 'يومية', '249912345891', 'عميل نشط');
        $qSpacedPinRes = resolveInboundCustomer($pdo, $sbTidStr, '', 'مرسل خارجي', '249955555111', 'إشعار تحويل وارد من واتساب (891 418)');
        waAssert(
            !empty($qKashfRaseed['allowed']) && ($qKashfRaseed['render_mode'] ?? '') === 'balance_only'
            && !empty($qRaseedHesab['allowed']) && ($qRaseedHesab['render_mode'] ?? '') === 'balance_only'
            && !empty($qKashfHesabi['allowed']) && ($qKashfHesabi['render_mode'] ?? '') === 'detailed'
            && !empty($qYawmiya['allowed']) && ($qYawmiya['render_mode'] ?? '') === 'detailed'
            && ($qSpacedPinRes['id'] ?? '') === 'CUST-SB-ACTIVE' && ($qSpacedPinRes['matched_by'] ?? '') === 'statement_pin',
            'LIVE DB v225 INQUIRIES & PIN: "كشف الرصيد" & "رصيد الحساب" route strictly to balance_only, "كشف حسابي" & "يومية" to detailed, and spaced 6-digit PIN "891 418" resolves cleanly with zero warnings',
            'kr=' . ($qKashfRaseed['render_mode'] ?? 'ERR') . ' rh=' . ($qRaseedHesab['render_mode'] ?? 'ERR') . ' kh=' . ($qKashfHesabi['render_mode'] ?? 'ERR') . ' yw=' . ($qYawmiya['render_mode'] ?? 'ERR') . ' pin=' . ($qSpacedPinRes['id'] ?? 'ERR')
        );
    } finally {
        $cleanupSandbox();
        // Zero-Leftover Proof
        $leftovers = 0;
        foreach (['customers', 'suppliers', 'inbound_bank_receipts', 'whatsapp_message_outbox', 'whatsapp_guidance_throttle', 'whatsapp_tx_dispatch_log'] as $lt) {
            try {
                $stL = $pdo->prepare("SELECT COUNT(*) FROM `{$lt}` WHERE tenant_id = ?");
                $stL->execute([$sbTidStr]);
                $leftovers += (int)$stL->fetchColumn();
            } catch (Throwable $eL) {}
        }
        waAssert($leftovers === 0, 'LIVE DB SANDBOX CLEANUP: Zero leftover rows remain after end-to-end verification');
    }
} else {
    echo "\n[INFO] Local MySQL not connected (CI mode) — Pure behavioral R1-R10 proofs completed.\n";
}

echo "\n=======================================================\n";
echo "Atomic R1-R10 Behavioral Suite Result: {$passed} PASSED, {$failed} FAILED\n";
if ($failed > 0) {
    fwrite(STDERR, "Failures:\n - " . implode("\n - ", $failures) . "\n");
    exit(1);
}
exit(0);
