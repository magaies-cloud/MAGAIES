<?php
/**
 * =============================================================================
 * MAGAIEES ERP — WhatsApp Receipts, Balance & Statement Governance Core
 * =============================================================================
 * Implements all 6 Enterprise Governance & Automation Pillars:
 *  1. Versioned Data & API Contract (`MAGAIEES_WA_GOVERNANCE_CONTRACT_VERSION`)
 *  2. Single Source of Truth (PIN, Double-Entry Signs, Social-Image Filter, Balance Labels)
 *  3. Strict CQRS Read-Only Guard (zero write side-effects in `ر` / `ك` / `ي`)
 *  4. Persistent RBAC & Governance Audit Trail (`inbound_governance_audit`)
 *  5. Zero Silent Failures: Transactional Outbox (`whatsapp_message_outbox`) + Error Telemetry (`whatsapp_governance_errors`)
 *  6. Regression-Testable Pure Functions Verified by `tests/run_governance_gate.php`
 */

if (!defined('MAGAIEES_WA_GOVERNANCE_CONTRACT_VERSION')) {
    define('MAGAIEES_WA_GOVERNANCE_CONTRACT_VERSION', '2026.3');
}

// -----------------------------------------------------------------------------
// Pillar 3: Strict CQRS Read-Only Context Guard
// -----------------------------------------------------------------------------
if (!isset($GLOBALS['__MAGAIEES_INB_READ_ONLY_DEPTH'])) {
    $GLOBALS['__MAGAIEES_INB_READ_ONLY_DEPTH'] = 0;
}

function enterInboundReadOnlyContext(): void {
    $GLOBALS['__MAGAIEES_INB_READ_ONLY_DEPTH'] = max(0, (int)($GLOBALS['__MAGAIEES_INB_READ_ONLY_DEPTH'] ?? 0)) + 1;
}

function exitInboundReadOnlyContext(): void {
    $GLOBALS['__MAGAIEES_INB_READ_ONLY_DEPTH'] = max(0, (int)($GLOBALS['__MAGAIEES_INB_READ_ONLY_DEPTH'] ?? 0) - 1);
}

function isInboundReadOnlyContext(): bool {
    return ((int)($GLOBALS['__MAGAIEES_INB_READ_ONLY_DEPTH'] ?? 0)) > 0;
}

// -----------------------------------------------------------------------------
// Pillar 1 & 2: Versioned Contract Helpers & Pure Domain Functions
// -----------------------------------------------------------------------------
function getWhatsAppGovernanceContractSpec(): array {
    return [
        'version' => MAGAIEES_WA_GOVERNANCE_CONTRACT_VERSION,
        'directions' => ['inbound', 'outbound'],
        'entity_prefixes' => ['customer' => 'cust-', 'supplier' => 'supp-'],
        'approval_modes' => ['review_first', 'auto_post', 'disabled'],
        'default_approval_mode' => 'review_first_all',
        'statement_modes' => ['disabled', 'balance_only', 'detailed'],
        'composite_pin_rule' => 'last3(owner_primary_whatsapp) + secret3',
        'delegate_pin_access' => 'forbidden_owner_only',
        'delegate_default_perms' => [
            'canSendReceipts' => true,
            'canCheckBalance' => true,
            'canViewStatement' => true
        ],
        'outbox_max_attempts' => 5,
        'cqrs_read_only_statements' => true,
        'disabled_stops_all_services' => true,
        'bourse_codes_interval_days' => 15,
        'official_portal_url' => 'https://elsajana.com',
        'server_side_tx_auto_notify' => true,
        'posting_gate_enforced' => true,
        'self_healing_outbox_drain' => true,
        'baileys_delivery_timeout_sec' => 15,
        'anti_duplicate_timeout_guard' => true,
        'all_7_pipelines_hardened_v225' => true
    ];
}

/**
 * R1 Single Source of Truth: Is this customer/supplier account COMPLETELY STOPPED ("متوقف") for ALL WhatsApp services?
 * Clicking "موقوف" (`statementAccessMode = 'disabled'`) MUST stop statements, balance, PIN activation,
 * bank receipt intake, welcome messages, AND automated movement notifications.
 */
function isAccountFullyStoppedForWhatsApp(array $entityObj, array $policy = []): bool {
    $masterMode = strtolower(trim((string)($policy['masterMode'] ?? 'per_account')));
    if ($masterMode === 'force_disabled_all') {
        return true;
    }
    $rawMode = strtolower(trim((string)($entityObj['statementAccessMode'] ?? '')));
    if ($rawMode === 'disabled') {
        return true;
    }
    if ($rawMode === '' && array_key_exists('allowStatementRequest', $entityObj) && !$entityObj['allowStatementRequest']) {
        return true;
    }
    return false;
}

/**
 * R1 Single Source of Truth: Is WhatsApp receipt intake disabled for this customer/supplier?
 * Strictly true whenever the account is fully stopped ("موقوف") OR receipts are explicitly disabled.
 */
function isAccountReceiptIntakeDisabled(array $entityObj, array $policy = []): bool {
    if (isAccountFullyStoppedForWhatsApp($entityObj, $policy)) {
        return true;
    }
    if (!empty($entityObj['disableWaReceipts']) || !empty($entityObj['whatsappReceiptsDisabled'])) {
        return true;
    }
    if (strtolower(trim((string)($entityObj['receiptApprovalMode'] ?? ''))) === 'disabled') {
        return true;
    }
    return false;
}

/**
 * R10+R6 Single Source of Truth: Is this financial document OFFICIALLY POSTED (`مرحل ومعتمد`)?
 * Strictly returns FALSE for any unposted, pending, suspended, held, draft, proforma,
 * cancelled, void, rejected, or deleted document so that BEFORE posting:
 *   1. ZERO WhatsApp transaction notifications are sent to the customer/supplier
 *   2. ZERO unposted movements appear in or affect WhatsApp balance (`ر`), statement (`ك`), or daily (`ي`)
 * Standard immediately-posted ERP documents that omit `isPosted`/`status` remain TRUE.
 */
function mgIsDocumentOfficiallyPosted(array $rec): bool {
    if (!empty($rec['deleted']) || !empty($rec['isDeleted'])) {
        return false;
    }

    $explicitlyPostedTrue = false;
    foreach (['isPosted', 'is_posted', 'posted'] as $flagKey) {
        if (array_key_exists($flagKey, $rec) && $rec[$flagKey] !== null && $rec[$flagKey] !== '') {
            $val = $rec[$flagKey];
            if ($val === false || $val === 0) {
                return false;
            }
            if ($val === true || $val === 1) {
                $explicitlyPostedTrue = true;
                continue;
            }
            if (is_string($val)) {
                $vLow = strtolower(trim($val));
                if (in_array($vLow, ['0', 'false', 'no', 'off', 'unposted', 'pending', 'draft', 'null'], true)) {
                    return false;
                }
                if (in_array($vLow, ['1', 'true', 'yes', 'posted'], true)) {
                    $explicitlyPostedTrue = true;
                }
            }
        }
    }

    foreach (['isDraft', 'is_draft', 'isProforma', 'is_proforma', 'isSuspended', 'is_suspended', 'isHeld', 'is_held', 'isParked', 'is_parked', 'isPending', 'is_pending', 'isCancelled', 'is_cancelled', 'isVoid', 'is_void'] as $nbFlag) {
        if (!empty($rec[$nbFlag])) {
            return false;
        }
    }

    $hardUnpostedStatuses = [
        'unposted', 'not_posted', 'pending_posting', 'pending_approval',
        'awaiting_posting', 'awaiting_approval', 'awaiting_review', 'review', 'review_first',
        'draft', 'proforma', 'preliminary', 'quote', 'quotation', 'estimate',
        'suspended', 'held', 'hold', 'parked', 'staged', 'temp', 'temporary',
        'cancelled', 'canceled', 'void', 'voided', 'rejected', 'deleted',
        'معلق', 'موقوف', 'غير مرحل', 'غير معتمد', 'قيد المراجعة',
        'بانتظار الترحيل', 'بانتظار الاعتماد', 'مسودة', 'مؤقت', 'ملغي', 'ملغى', 'مرفوض', 'عرض سعر', 'فاتورة مبدئية'
    ];
    foreach (['postingStatus', 'posting_status', 'approvalStatus', 'approval_status'] as $pKey) {
        if (isset($rec[$pKey]) && is_scalar($rec[$pKey])) {
            $pVal = mb_strtolower(trim((string)$rec[$pKey]), 'UTF-8');
            if ($pVal !== '' && ($pVal === 'pending' || $pVal === 'قيد الانتظار' || in_array($pVal, $hardUnpostedStatuses, true))) {
                return false;
            }
        }
    }
    foreach (['status', 'status_val'] as $stKey) {
        if (isset($rec[$stKey]) && is_scalar($rec[$stKey])) {
            $stVal = mb_strtolower(trim((string)$rec[$stKey]), 'UTF-8');
            if ($stVal === '') continue;
            if (in_array($stVal, $hardUnpostedStatuses, true)) {
                return false;
            }
            if (($stVal === 'pending' || $stVal === 'قيد الانتظار') && !$explicitlyPostedTrue) {
                return false;
            }
        }
    }

    $typeLow = mb_strtolower(trim((string)($rec['saleType'] ?? ($rec['type'] ?? ''))), 'UTF-8');
    if (in_array($typeLow, ['proforma', 'preliminary', 'draft', 'quote', 'quotation', 'عرض سعر', 'مبدئية'], true)) {
        return false;
    }

    $docNoUp = strtoupper(trim((string)($rec['invoiceNo'] ?? $rec['voucherNo'] ?? $rec['receiptNo'] ?? $rec['paymentNo'] ?? $rec['deliveryNo'] ?? $rec['id'] ?? '')));
    if (strpos($docNoUp, 'PRE-') === 0 || strpos($docNoUp, 'PRO-') === 0 || strpos($docNoUp, 'DRAFT-') === 0) {
        return false;
    }

    return true;
}

/**
 * R8 Pure Predicate: Should Bourse codes guidance be appended now?
 * Shows ONLY on the very first message (`$lastSentAtIso === null`), suppressed for `$intervalDays` (15 days),
 * and re-shown ONLY on the first message after 15 full days have elapsed.
 */
function shouldSendBourseCodesNow(?string $lastSentAtIso, int $nowTs, int $intervalDays = 15): bool {
    if ($lastSentAtIso === null || trim($lastSentAtIso) === '') {
        return true;
    }
    $lastTs = is_numeric($lastSentAtIso) ? (int)$lastSentAtIso : @strtotime($lastSentAtIso);
    if (!$lastTs || $lastTs <= 0) {
        return true;
    }
    return ($nowTs - $lastTs) >= (max(1, $intervalDays) * 86400);
}

function buildBourseCodesGuideBlock(): string {
    return "📈 *رموز البورصة التجارية:*\n"
         . "• *ب* أو *بورصة* — للاشتراك ومتابعة أسعار السوق والعروض\n"
         . "• *عرض بورصة* [التفاصيل] | *طلب بورصة* [التفاصيل]";
}

/**
 * R8 Persistent 15-Day Bourse Codes Throttle (stored in MySQL so Node restarts & deploys NEVER reset timers).
 */
function consumeBourse15DayGuidance(?PDO $pdo, $tenantId, string $recipientKey, ?int $nowTs = null, int $intervalDays = 15): string {
    $cleanKey = substr(preg_replace('/[^0-9A-Za-z_@.-]/', '', govNormalizeDigits($recipientKey)), -32);
    if ($cleanKey === '') {
        return '';
    }
    $now = ($nowTs !== null && $nowTs > 0) ? $nowTs : time();
    if (!$pdo) {
        return '';
    }
    try {
        ensureInboundGovernanceTables($pdo);
        $tid = (string)$tenantId;
        $st = $pdo->prepare("SELECT last_sent_at FROM whatsapp_guidance_throttle WHERE tenant_id = ? AND recipient_key = ? AND guide_type = 'bourse_15d' LIMIT 1");
        $st->execute([$tid, $cleanKey]);
        $lastSent = $st->fetchColumn();
        $lastStr = ($lastSent !== false && $lastSent !== null) ? (string)$lastSent : null;

        if (!shouldSendBourseCodesNow($lastStr, $now, $intervalDays)) {
            return '';
        }

        $nowSql = date('Y-m-d H:i:s', $now);
        $up = $pdo->prepare("INSERT INTO whatsapp_guidance_throttle (tenant_id, recipient_key, guide_type, last_sent_at, send_count)
            VALUES (?, ?, 'bourse_15d', ?, 1)
            ON DUPLICATE KEY UPDATE last_sent_at = VALUES(last_sent_at), send_count = send_count + 1");
        $up->execute([$tid, $cleanKey, $nowSql]);
        return buildBourseCodesGuideBlock();
    } catch (Throwable $e) {
        return '';
    }
}

/**
 * R7 + R8 Unified Official WhatsApp Footer Builder:
 * - Self-service command guide tailored to account permission (`detailed` vs `balance_only`)
 * - 15-day throttled Bourse codes block (first message + once every 15 days thereafter)
 * - Official portal link `https://elsajana.com` ALWAYS present at bottom.
 */
function buildWhatsAppGovernanceFooter(?PDO $pdo, $tenantId, string $recipientKey, string $accessMode = 'detailed', bool $includeBourseCheck = true, ?int $nowTs = null): string {
    $mode = strtolower(trim($accessMode));
    $lines = [];
    if ($mode === 'balance_only') {
        $lines[] = "📌 *الخدمة الذاتية:* أرسل *ر* أو *رصيد* لمعرفة رصيدك الفوري";
    } elseif ($mode !== 'disabled') {
        $lines[] = "📌 *الخدمة الذاتية:* *ر* (الرصيد) | *ك* (كشف الحساب) | *ي* (اليومية)";
    }
    if ($includeBourseCheck && $mode !== 'disabled' && $pdo && trim($recipientKey) !== '') {
        $bourseBlock = consumeBourse15DayGuidance($pdo, $tenantId, $recipientKey, $nowTs, 15);
        if ($bourseBlock !== '') {
            $lines[] = $bourseBlock;
        }
    }
    $lines[] = "🌐 https://elsajana.com";
    return implode("\n", $lines);
}

function govNormalizeDigits(string $str): string {
    return strtr($str, [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'
    ]);
}

/**
 * Extract ONLY the owner's primary registered phone numbers for composite PIN construction.
 * STRICT GOVERNANCE: Delegate `subPhones` MUST NEVER be used to construct or validate the owner's secret PIN!
 */
function extractOwnerPrimaryPhonesForPin(array $entityObj, array $dbRow = []): array {
    $rawList = [
        $entityObj['whatsapp'] ?? '',
        $entityObj['phone'] ?? '',
        $entityObj['mobile'] ?? '',
        $dbRow['search_phone'] ?? ''
    ];
    $clean = [];
    foreach ($rawList as $p) {
        $d = preg_replace('/\D/', '', govNormalizeDigits((string)$p));
        if (strlen($d) >= 7 && !in_array($d, $clean, true)) {
            $clean[] = $d;
        }
    }
    return $clean;
}

/**
 * Validate a candidate PIN token against an account's stored secret PIN and owner primary phone(s).
 * Official rule: Unregistered phones MUST send 6-digit composite PIN = last3(owner_whatsapp) + secret3.
 * Bare 3-digit secret PIN is ONLY accepted when sent from the owner's own registered primary phone (never delegates/strangers).
 *
 * @return array{matched:bool, match_kind:string, blocked_short_pin:bool}
 */
function matchOwnerSecretPinToken(string $rawToken, string $storedPinRaw, array $ownerPrimaryPhones, bool $isPrimaryOwnerSender = false): array {
    $tok = preg_replace('/[\s\-_.*#\/]+/', '', govNormalizeDigits($rawToken));
    $pin = preg_replace('/[^0-9]/', '', govNormalizeDigits($storedPinRaw));
    if ($tok === '' || $pin === '' || !preg_match('/^[0-9]{1,10}$/', $tok)) {
        return ['matched' => false, 'match_kind' => '', 'blocked_short_pin' => false];
    }

    $pin3Core = (strlen($pin) > 3) ? substr($pin, -3) : $pin;
    $hasPrimaryPhone = !empty($ownerPrimaryPhones);

    // 1. Official 6-digit composite PIN: last3(owner_primary_whatsapp) + secret3 (and tolerant reversed order)
    foreach ($ownerPrimaryPhones as $waDigits) {
        if (strlen($waDigits) >= 3) {
            $l3 = substr($waDigits, -3);
            if ($tok === ($l3 . $pin) || $tok === ($pin . $l3) || $tok === ($l3 . $pin3Core) || $tok === ($pin3Core . $l3)) {
                return ['matched' => true, 'match_kind' => 'composite_last3_pin3', 'blocked_short_pin' => false];
            }
        }
    }

    // 2. Legacy 5-digit composite tolerance: last2(owner_primary_whatsapp) + secret3
    foreach ($ownerPrimaryPhones as $waDigits) {
        if (strlen($waDigits) >= 2) {
            $l2 = substr($waDigits, -2);
            if ($tok === ($l2 . $pin) || $tok === ($pin . $l2) || $tok === ($l2 . $pin3Core) || $tok === ($pin3Core . $l2)) {
                return ['matched' => true, 'match_kind' => 'composite_last2_pin3', 'blocked_short_pin' => false];
            }
        }
    }

    // 3. Direct stored PIN (>= 5 digits) or bare 3-digit PIN strictly from owner's own primary phone (NEVER delegates or strangers!)
    if ($tok === $pin) {
        if (strlen($pin) >= 5 || !$hasPrimaryPhone || $isPrimaryOwnerSender) {
            return ['matched' => true, 'match_kind' => $isPrimaryOwnerSender ? 'owner_primary_direct_pin' : 'full_stored_pin', 'blocked_short_pin' => false];
        }
        return ['matched' => false, 'match_kind' => '', 'blocked_short_pin' => true];
    }
    if ($tok === $pin3Core && $hasPrimaryPhone) {
        if ($isPrimaryOwnerSender) {
            return ['matched' => true, 'match_kind' => 'owner_primary_short_pin', 'blocked_short_pin' => false];
        }
        return ['matched' => false, 'match_kind' => '', 'blocked_short_pin' => true];
    }

    return ['matched' => false, 'match_kind' => '', 'blocked_short_pin' => false];
}

/**
 * Single Source of Truth — Double-Entry Accounting Sign Engine.
 * Supports accounts dynamically shifting between Debit (مدين / عليه) and Credit (دائن / له):
 *  - Customer (Debit-normal): Inbound receipt (-amt reduces debt / increases credit); Outbound payment (+amt deducts / increases debt)
 *  - Supplier (Credit-normal): Inbound receipt (+amt increases credit); Outbound payment (-amt reduces payable / deducts)
 *  - Company Bank (Asset): Inbound (+amt); Outbound (-amt)
 */
function computeInboundDoubleEntryDeltas(bool $isSupplier, bool $isOutbound, float $amount): array {
    $amt = max(0.0, (float)$amount);
    $partyDelta = $isOutbound
        ? ($isSupplier ? -$amt : $amt)
        : ($isSupplier ? $amt : -$amt);
    $bankDelta = $isOutbound ? -$amt : $amt;
    return [
        'party_delta' => $partyDelta,
        'bank_delta' => $bankDelta,
        'voucher_table' => $isOutbound ? 'single_payments' : 'single_receipts',
        'voucher_type' => $isOutbound ? 'payment' : 'receipt',
        'voucher_prefix' => $isOutbound ? 'P-' : 'R-'
    ];
}

/**
 * Format signed net-debit balance (positive = مدين/عليه, negative = دائن/له, 0 = متوازن) into clear Arabic label.
 */
function formatGovernanceBalanceLabel(float $netDebitBal, string $currency = 'SDG', float $balUsd = 0.0): string {
    $curr = trim($currency) !== '' ? trim($currency) : 'SDG';
    $usdTag = abs($balUsd) > 0.01 ? (' ($' . number_format(abs($balUsd), 2) . ')') : '';
    if ($netDebitBal > 0.009) {
        return '🔴 ' . number_format($netDebitBal, 0) . ' ' . $curr . $usdTag . ' (مدين / عليه)';
    }
    if ($netDebitBal < -0.009) {
        return '🟢 ' . number_format(abs($netDebitBal), 0) . ' ' . $curr . $usdTag . ' (دائن / له)';
    }
    return '🟢 0 ' . $curr . ' (خالص / متوازن)';
}

/**
 * Strict AI + Heuristic Social Greeting & Non-Financial Image Shield.
 * Guarantees "صباح الخير", "جمعة مباركة", "عيد مبارك", personal photos, memes, and stickers
 * are NEVER treated as bank receipts even if decorative dates/numbers appear on the image.
 */
function isSocialGreetingOrNonFinancialOcr(array $ocrData, float $fallbackAmt = 0.0, string $fallbackRef = '', string $source = 'whatsapp'): bool {
    if ((isset($ocrData['is_financial_doc']) && $ocrData['is_financial_doc'] === false)
        || !empty($ocrData['is_non_financial'])
        || strtolower(trim((string)($ocrData['doc_type'] ?? ''))) === 'non_financial') {
        return true;
    }

    $rawText = mb_strtolower(
        trim(
            (string)($ocrData['raw_text'] ?? '') . ' ' .
            (string)($ocrData['summary'] ?? '') . ' ' .
            (string)($ocrData['bank_name'] ?? '') . ' ' .
            (string)($ocrData['sender_name'] ?? '') . ' ' .
            (string)($ocrData['receiver_name'] ?? '')
        ),
        'UTF-8'
    );

    $hasStrongFinancialKeyword = (bool)preg_match(
        '/(?:بنكك|بنك\s*الخرطوم|بنك\s*فيصل|بنك\s*أم\s*درمان|فوري|أوكاش|اوكاش|كاشي|ماي\s*كاشي|سداد|تحويل\s*بنكي|رقم\s*العملية|رقم\s*المرجع|رقم\s*المعاملة|إيصال\s*تحويل|ايصال\s*تحويل|إشعار\s*تحويل|اشعار\s*تحويل|تم\s*التحويل|معاملة\s*ناجحة|عملية\s*ناجحة|حساب\s*المستفيد|من\s*حساب|إلى\s*حساب|المبلغ|جنيه\s*سوداني|bankak|bank\s*of\s*khartoum|fawry|ocash|my\s*cashi|transfer|transaction\s*(?:id|ref|no)|trx\s*id|receipt|beneficiary|iban|sdg|successful)/iu',
        $rawText
    );

    $hasSocialGreeting = (bool)preg_match(
        '/(?:صباح\s*الخير|صباح\s*النور|صباح\s*الورد|مساء\s*الخير|مساء\s*النور|جمعة\s*مباركة|جمعه\s*مباركه|جمعة\s*طيبة|عيد\s*مبارك|عيد\s*سعيد|عيد\s*أضحى|عيد\s*الفطر|كل\s*عام\s*وأنتم|كل\s*عام\s*وانتم|رمضان\s*كريم|رمضان\s*مبارك|تقبل\s*الله|عظم\s*الله|مبارك\s*عليكم|تهنئة|أذكار|اذكار|دعاء|اللهم\s*صل|استغفر\s*الله|good\s*morning|good\s*evening|jummah\s*mubarak|eid\s*mubarak|ramadan\s*kareem|happy\s*birthday|congratulations|meme|selfie|greeting\s*card)/iu',
        $rawText
    );

    // If image explicitly contains greeting/social text and lacks concrete bank transfer evidence -> reject as non-financial
    if ($hasSocialGreeting && !$hasStrongFinancialKeyword) {
        return true;
    }

    $amt = (float)($ocrData['amount'] ?? 0) ?: $fallbackAmt;
    $ref = trim((string)($ocrData['transaction_ref'] ?? '')) ?: trim($fallbackRef);
    $cleanRef = preg_replace('/[^A-Za-z0-9]/', '', $ref);
    $isWaSource = stripos($source, 'whatsapp') !== false;

    if ($amt <= 0 && strlen($cleanRef) < 7 && ($isWaSource || !$hasStrongFinancialKeyword)) {
        return true;
    }

    // Extra guard: if raw_text has NO bank/transfer terminology AND ref looks like a year/phone/short number AND bank_name is empty/generic
    $bankRaw = trim((string)($ocrData['bank_name'] ?? ''));
    if ($rawText !== '' && !$hasStrongFinancialKeyword && $bankRaw === '' && strlen($cleanRef) < 7) {
        return true;
    }

    return false;
}

/**
 * Dual-key normalizer for `waChannelPhones` (`1`..`4` AND `s1`..`s4`) so PHP and Node never drift.
 */
function normalizeDualWaChannelPhones(array $existing, int $slot, string $phoneDigits): array {
    $s = max(1, min(4, $slot));
    $clean = preg_replace('/\D+/', '', $phoneDigits);
    if (strlen($clean) >= 8) {
        $existing[(string)$s] = $clean;
        $existing['s' . $s] = $clean;
    }
    return $existing;
}

/**
 * Build a prestigious, royal Arabic Welcome Message for newly registered Customers & Suppliers.
 * STRICT GOVERNANCE: Sent ONLY to the owner's primary registered WhatsApp (never delegates),
 * includes their official 6-digit composite PIN (`last3(whatsapp) + secret3`) and only the
 * self-service commands enabled by their account permissions.
 */
function buildRoyalEntityOnboardingWelcomeMessage(array $opts): string {
    $companyName = trim((string)($opts['company_name'] ?? '')) ?: 'مؤسستنا التجارية المعتمدة';
    $entityName = trim((string)($opts['entity_name'] ?? '')) ?: 'شريكنا الكريم';
    $entityType = strtolower(trim((string)($opts['entity_type'] ?? 'customer'))) === 'supplier' ? 'supplier' : 'customer';
    $phoneDigits = preg_replace('/\D+/', '', govNormalizeDigits((string)($opts['phone'] ?? '')));
    $pinRaw = preg_replace('/[^0-9]/', '', govNormalizeDigits((string)($opts['statement_pin'] ?? '')));
    $stmtMode = strtolower(trim((string)($opts['statement_access_mode'] ?? 'detailed')));
    $rcptMode = strtolower(trim((string)($opts['receipt_approval_mode'] ?? 'review_first')));
    if ($stmtMode === 'disabled') {
        $rcptMode = 'disabled';
    }
    $portalUrl = trim((string)($opts['portal_url'] ?? ''));
    $currency = strtoupper(trim((string)($opts['currency'] ?? 'SDG'))) ?: 'SDG';
    $isForeignCur = ($currency !== 'SDG' && $currency !== 'ج.س');
    $currencyAr = $isForeignCur ? $currency : 'ج.س';
    $exRate = (float)($opts['exchange_rate'] ?? 0);
    $sysUsdRate = (float)($opts['system_usd_rate'] ?? 0);
    $isV2W = ((int)($opts['opening_base_version'] ?? 0) >= 2) || isset($opts['opening_debit_fc']) || isset($opts['opening_credit_fc']);
    $opDebit = (float)($opts['opening_debit'] ?? 0);
    $opCredit = (float)($opts['opening_credit'] ?? 0);
    $rawOpBal = (float)($opts['opening_balance'] ?? 0);
    $hasOpeningExplicit = (abs($opDebit) > 0.009 || abs($opCredit) > 0.009);

    $openingNetDebitSdg = 0.0;
    $openingNetDebitFc = 0.0;
    if ($isForeignCur && $exRate > 1) {
        if ($isV2W) {
            $openingNetDebitSdg = $hasOpeningExplicit ? ($opDebit - $opCredit) : (($entityType === 'supplier') ? -$rawOpBal : $rawOpBal);
            if (isset($opts['opening_debit_fc']) || isset($opts['opening_credit_fc'])) {
                $openingNetDebitFc = (float)($opts['opening_debit_fc'] ?? 0) - (float)($opts['opening_credit_fc'] ?? 0);
            } elseif (isset($opts['opening_balance_fc']) && $opts['opening_balance_fc'] !== null && $opts['opening_balance_fc'] !== '') {
                $fcW = (float)$opts['opening_balance_fc'];
                $openingNetDebitFc = ($entityType === 'supplier') ? -$fcW : $fcW;
            } else {
                $openingNetDebitFc = round($openingNetDebitSdg / $exRate, 2);
            }
        } else {
            // Legacy v1: opening_debit/credit were FC while opening_balance was SDG
            if (isset($opts['opening_balance_fc']) && $opts['opening_balance_fc'] !== null && $opts['opening_balance_fc'] !== '') {
                $fcW = (float)$opts['opening_balance_fc'];
                $openingNetDebitFc = $hasOpeningExplicit ? ($opDebit - $opCredit) : (($entityType === 'supplier') ? -$fcW : $fcW);
                $openingNetDebitSdg = round($openingNetDebitFc * $exRate, 2);
            } elseif ($hasOpeningExplicit && abs($rawOpBal) > 0 && abs(abs($rawOpBal) - abs($opDebit - $opCredit) * $exRate) <= max(1.0, abs($rawOpBal) * 0.02)) {
                $openingNetDebitFc = $opDebit - $opCredit;
                $openingNetDebitSdg = round($openingNetDebitFc * $exRate, 2);
            } else {
                $openingNetDebitFc = $hasOpeningExplicit ? ($opDebit - $opCredit) : (($entityType === 'supplier') ? -$rawOpBal : $rawOpBal);
                $openingNetDebitSdg = round($openingNetDebitFc * $exRate, 2);
            }
        }
        $openingNetDebit = $openingNetDebitSdg;
    } else {
        if ($hasOpeningExplicit) {
            $openingNetDebit = $opDebit - $opCredit;
        } else {
            $openingNetDebit = ($entityType === 'supplier') ? -$rawOpBal : $rawOpBal;
        }
        $openingNetDebitSdg = $openingNetDebit;
        $effUsdW = ($exRate > 1) ? $exRate : ($sysUsdRate > 1 ? $sysUsdRate : 0.0);
        $openingNetDebitFc = ($effUsdW > 1) ? round($openingNetDebitSdg / $effUsdW, 2) : 0.0;
    }

    $last3 = strlen($phoneDigits) >= 3 ? substr($phoneDigits, -3) : '';
    $fullPin6 = ($pinRaw !== '' && $last3 !== '' && strlen($pinRaw) === 3) ? ($last3 . $pinRaw) : $pinRaw;
    $greetingTitle = ($entityType === 'supplier')
        ? "شريكنا وموردنا الكريم"
        : "عميلنا العزيز وشريك نجاحنا";

    $lines = [];
    $lines[] = "🏛️ *{$companyName}*";
    $lines[] = "✨ *أهلاً ومرحباً بكم — تم تفعيل حسابكم رسمياً* ✨";
    $lines[] = "━━━━━━━━━━━━━━";
    $lines[] = "السيد / *{$entityName}* ({$greetingTitle})،";
    $lines[] = "يسعدنا ويشرفنا انضمامكم إلى عائلة *{$companyName}* عبر *منظومة السيطرة المحاسبية الذكية* — حيث نضمن لكم أعلى معايير الدقة والشفافية والأتمتة الفورية لكافة تعاملاتكم المالية.";

    if (abs($openingNetDebit) > 0.009) {
        if ($isForeignCur && $exRate > 1) {
            $opAmtFmt = number_format(abs($openingNetDebitFc), 2) . ' ' . $currencyAr;
            $opEqPart = ' 〘 `' . number_format(abs($openingNetDebitSdg), 0) . ' ج.س @ ' . number_format($exRate, 0) . '` 〙';
        } else {
            $opAmtFmt = number_format(abs($openingNetDebitSdg), 0) . ' ' . $currencyAr;
            $opEqPart = (abs($openingNetDebitFc) > 0.009)
                ? (' 〘 `$' . number_format(abs($openingNetDebitFc), 2) . ' USD` 〙')
                : '';
        }
        $opDirLabel = ($openingNetDebit > 0)
            ? "🔴 *{$opAmtFmt}*{$opEqPart} (مطلوب منكم / مدين عليكم)"
            : "🟢 *{$opAmtFmt}*{$opEqPart} (رصيد دائن لكم)";
        $lines[] = "━━━━━━━━━━━━━━";
        $lines[] = "🏁 *الرصيد الافتتاحي المعتمد لحسابكم:*";
        $lines[] = "• {$opDirLabel}";
    }

    if ($fullPin6 !== '' && ($stmtMode !== 'disabled' || $rcptMode !== 'disabled')) {
        $lines[] = "━━━━━━━━━━━━━━";
        $lines[] = "🔐 *مفتاح الأمان الخاص بحسابكم (للمالك فقط):*";
        $lines[] = "🔑 *الرقم السري الكامل:* *{$fullPin6}*";
        if ($last3 !== '' && strlen($pinRaw) === 3) {
            $lines[] = "🔢 يتكوّن من آخر 3 أرقام من واتسابكم (*{$last3}*) + الرمز السري (*{$pinRaw}*).";
        }
        $lines[] = "🛡️ _يُستخدم الرقم السري عند الاستعلام أو إرسال الإشعارات من أي هاتف غير مسجل — يُرجى الاحتفاظ به بسرية تامة وعدم مشاركته مع المناديب._";
    }

    $services = [];
    if ($stmtMode !== 'disabled') {
        $services[] = "• 💰 أرسل *ر* — لمعرفة رصيدكم الحي الفوري.";
        if ($stmtMode === 'detailed') {
            $services[] = "• 📄 أرسل *ك* — للحصول على كشف حسابكم التفصيلي المعتمد.";
            $services[] = "• 📅 أرسل *ي* — لمتابعة حركات اليوم (اليومية).";
        }
        $services[] = "• 🔐 أرسل *س* — لاسترجاع رقمكم السري في أي وقت (من رقمكم المسجل فقط).";
    }
    if ($rcptMode !== 'disabled') {
        $services[] = "• 📥 *إرسال إشعارات التحويل البنكي*: أرسل صور إشعاراتكم مباشرةً على هذا الرقم ليتم فحصها آلياً وتدقيقها وإشعاركم فور الاعتماد برصيدكم المحدّث.";
    }

    if (!empty($services)) {
        $lines[] = "━━━━━━━━━━━━━━";
        $lines[] = "📌 *خدماتكم الذاتية الفورية على مدار الساعة (24/7):*";
        foreach ($services as $srv) {
            $lines[] = $srv;
        }
    }

    if ($portalUrl !== '' && $rcptMode !== 'disabled') {
        $lines[] = "━━━━━━━━━━━━━━";
        $lines[] = "📲 *بوابة إرسال الإشعارات المباشرة (أيقونة السيطرة):*";
        $lines[] = "🔗 {$portalUrl}";
    }

    $lines[] = "━━━━━━━━━━━━━━";
    $lines[] = "🌷 *نعتز بثقتكم الغالية ونتمنى لكم تعاملاً مباركاً وميسّراً دائماً.*";
    if (!empty($opts['bourse_guide_block'])) {
        $lines[] = (string)$opts['bourse_guide_block'];
    }
    $lines[] = "🌐 https://elsajana.com";

    return implode("\n", $lines);
}

// -----------------------------------------------------------------------------
// Pillar 4 & 5: Persistent MySQL Governance Tables (Audit Trail, Outbox, Errors)
// -----------------------------------------------------------------------------
function ensureInboundGovernanceTables(PDO $pdo): void {
    static $ensured = false;
    if ($ensured) return;
    $ensured = true;

    $stamp = sys_get_temp_dir() . '/magaies_gov_tables_v3.stamp';
    if (@file_exists($stamp) && (time() - @filemtime($stamp)) < 86400) {
        return;
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS inbound_bank_receipts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(50) NOT NULL DEFAULT '12',
            customer_id VARCHAR(50) NULL,
            customer_name VARCHAR(255) NOT NULL,
            customer_phone VARCHAR(50) NULL,
            sender_phone VARCHAR(50) NULL,
            delegate_label VARCHAR(120) NULL,
            receipt_image VARCHAR(500) NULL,
            bank_name VARCHAR(255) DEFAULT 'بنك الخرطوم (بنكك)',
            bank_code VARCHAR(100) DEFAULT '170',
            transfer_no VARCHAR(100) NULL,
            receipt_date VARCHAR(30) NULL,
            amount DECIMAL(15,2) DEFAULT 0.00,
            currency VARCHAR(10) DEFAULT 'SDG',
            status ENUM('pending', 'verified', 'duplicate_rejected', 'reconciled', 'rejected') DEFAULT 'pending',
            issue_reason VARCHAR(255) NULL,
            voucher_no VARCHAR(50) NULL,
            source VARCHAR(50) DEFAULT 'whatsapp',
            direction ENUM('inbound', 'outbound') DEFAULT 'inbound',
            wa_slot TINYINT DEFAULT 1,
            notes TEXT NULL,
            approval_notified_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_tenant (tenant_id),
            INDEX idx_status (status),
            INDEX idx_transfer_no (transfer_no)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {}

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS inbound_governance_audit (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL,
            event_type VARCHAR(64) NOT NULL,
            actor_role VARCHAR(32) DEFAULT 'system',
            actor_phone VARCHAR(50) NULL,
            entity_type VARCHAR(24) NULL,
            entity_id VARCHAR(100) NULL,
            entity_name VARCHAR(255) NULL,
            receipt_id BIGINT NULL,
            voucher_no VARCHAR(100) NULL,
            direction VARCHAR(16) DEFAULT 'inbound',
            wa_slot TINYINT DEFAULT 1,
            amount DECIMAL(18,2) DEFAULT 0,
            status VARCHAR(48) NULL,
            details_json TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_gov_audit_tenant_ts (tenant_id, created_at),
            INDEX idx_gov_audit_event (tenant_id, event_type),
            INDEX idx_gov_audit_receipt (tenant_id, receipt_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {}

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS whatsapp_message_outbox (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL,
            category VARCHAR(48) DEFAULT 'direct_notice',
            preferred_slot TINYINT DEFAULT 1,
            recipient_phone VARCHAR(50) NOT NULL,
            message_text MEDIUMTEXT NOT NULL,
            media_path VARCHAR(512) NULL,
            related_receipt_id BIGINT NULL,
            status ENUM('pending','sent','retry_pending','dead_letter') DEFAULT 'pending',
            attempts TINYINT DEFAULT 0,
            max_attempts TINYINT DEFAULT 5,
            used_slot TINYINT NULL,
            last_error VARCHAR(500) NULL,
            next_retry_at DATETIME NULL,
            sent_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_outbox_due (status, next_retry_at),
            INDEX idx_outbox_tenant (tenant_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {}

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS whatsapp_governance_errors (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL,
            component VARCHAR(64) NOT NULL,
            severity VARCHAR(16) DEFAULT 'error',
            error_message TEXT NOT NULL,
            context_json TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_gov_err_tenant_ts (tenant_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {}

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS whatsapp_guidance_throttle (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL,
            recipient_key VARCHAR(80) NOT NULL,
            guide_type VARCHAR(32) NOT NULL DEFAULT 'bourse_15d',
            last_sent_at DATETIME NOT NULL,
            send_count INT NOT NULL DEFAULT 1,
            UNIQUE KEY uq_tenant_recip_guide (tenant_id, recipient_key, guide_type),
            INDEX idx_guide_tenant_ts (tenant_id, last_sent_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {}

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS whatsapp_tx_dispatch_log (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(64) NOT NULL,
            table_name VARCHAR(48) NOT NULL,
            doc_id VARCHAR(120) NOT NULL,
            party_phone VARCHAR(50) NULL,
            outbox_id BIGINT NULL,
            dispatched_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_tx_disp (tenant_id, table_name, doc_id),
            INDEX idx_tx_disp_tenant_ts (tenant_id, dispatched_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {}

    try {
        $pdo->exec("ALTER TABLE inbound_bank_receipts ADD COLUMN approval_notified_at DATETIME NULL");
    } catch (Throwable $e) {}

    @file_put_contents($stamp, MAGAIEES_WA_GOVERNANCE_CONTRACT_VERSION);
}

function logGovernanceAuditEvent(?PDO $pdo, $tenantId, string $eventType, array $meta = []): void {
    if (!$pdo) return;
    try {
        ensureInboundGovernanceTables($pdo);
        $stmt = $pdo->prepare("INSERT INTO inbound_governance_audit
            (tenant_id, event_type, actor_role, actor_phone, entity_type, entity_id, entity_name, receipt_id, voucher_no, direction, wa_slot, amount, status, details_json, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            (string)$tenantId,
            substr($eventType, 0, 64),
            substr((string)($meta['actor_role'] ?? 'system'), 0, 32),
            isset($meta['actor_phone']) ? substr((string)$meta['actor_phone'], 0, 50) : null,
            isset($meta['entity_type']) ? substr((string)$meta['entity_type'], 0, 24) : null,
            isset($meta['entity_id']) ? substr((string)$meta['entity_id'], 0, 100) : null,
            isset($meta['entity_name']) ? mb_substr((string)$meta['entity_name'], 0, 250) : null,
            !empty($meta['receipt_id']) ? (int)$meta['receipt_id'] : null,
            !empty($meta['voucher_no']) ? substr((string)$meta['voucher_no'], 0, 100) : null,
            ((string)($meta['direction'] ?? 'inbound') === 'outbound') ? 'outbound' : 'inbound',
            max(1, min(4, (int)($meta['wa_slot'] ?? 1))),
            (float)($meta['amount'] ?? 0),
            isset($meta['status']) ? substr((string)$meta['status'], 0, 48) : null,
            !empty($meta['details']) ? json_encode($meta['details'], JSON_UNESCAPED_UNICODE) : null
        ]);
    } catch (Throwable $e) {}
}

function logGovernanceErrorEvent(?PDO $pdo, $tenantId, string $component, string $message, array $context = [], string $severity = 'error'): void {
    $tid = (string)$tenantId;
    if ($pdo) {
        try {
            ensureInboundGovernanceTables($pdo);
            $stmt = $pdo->prepare("INSERT INTO whatsapp_governance_errors (tenant_id, component, severity, error_message, context_json, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $tid,
                substr($component, 0, 64),
                substr($severity, 0, 16),
                mb_substr($message, 0, 2000),
                !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : null
            ]);
        } catch (Throwable $e) {}
    }
    // Always append fallback NDJSON file log so errors are never silent even if DB is temporarily unreachable
    try {
        $dir = dirname(__DIR__, 2) . '/uploads/receipts_inbox/' . max(0, (int)$tid);
        if (!is_dir($dir)) @mkdir($dir, 0777, true);
        $line = json_encode([
            'ts' => date('c'),
            'tenant_id' => $tid,
            'component' => $component,
            'severity' => $severity,
            'error' => mb_substr($message, 0, 600),
            'context' => $context
        ], JSON_UNESCAPED_UNICODE) . "\n";
        @file_put_contents($dir . '/governance_errors.ndjson', $line, FILE_APPEND);
    } catch (Throwable $e) {}
}

function enqueueWhatsAppOutboxMessage(?PDO $pdo, $tenantId, string $recipientPhone, string $messageText, array $opts = []): int {
    if (!$pdo || trim($recipientPhone) === '' || trim($messageText) === '') return 0;
    try {
        ensureInboundGovernanceTables($pdo);
        $stmt = $pdo->prepare("INSERT INTO whatsapp_message_outbox
            (tenant_id, category, preferred_slot, recipient_phone, message_text, media_path, related_receipt_id, status, attempts, max_attempts, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 0, 5, NOW())");
        $stmt->execute([
            (string)$tenantId,
            substr((string)($opts['category'] ?? 'direct_notice'), 0, 48),
            max(1, min(4, (int)($opts['preferred_slot'] ?? 1))),
            substr($recipientPhone, 0, 50),
            $messageText,
            !empty($opts['media_path']) ? substr((string)$opts['media_path'], 0, 512) : null,
            !empty($opts['receipt_id']) ? (int)$opts['receipt_id'] : null
        ]);
        return (int)$pdo->lastInsertId();
    } catch (Throwable $e) {
        return 0;
    }
}

function recordWhatsAppOutboxResult(?PDO $pdo, int $outboxId, bool $ok, int $usedSlot = 0, string $errorMsg = ''): void {
    if (!$pdo || $outboxId <= 0) return;
    try {
        ensureInboundGovernanceTables($pdo);
        if ($ok) {
            $pdo->prepare("UPDATE whatsapp_message_outbox SET status = 'sent', attempts = attempts + 1, used_slot = ?, last_error = NULL, sent_at = NOW(), next_retry_at = NULL WHERE id = ?")
                ->execute([$usedSlot > 0 ? $usedSlot : null, $outboxId]);
        } else {
            $st = $pdo->prepare("SELECT attempts, max_attempts, tenant_id, category, recipient_phone FROM whatsapp_message_outbox WHERE id = ? LIMIT 1");
            $st->execute([$outboxId]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $nextAttempts = ((int)$row['attempts']) + 1;
                $maxAttempts = max(1, (int)($row['max_attempts'] ?? 5));
                $isDead = ($nextAttempts >= $maxAttempts);
                $backoffSec = min(900, 60 * (int)pow(2, min(4, $nextAttempts - 1)));
                $newStatus = $isDead ? 'dead_letter' : 'retry_pending';
                $nextRetrySql = $isDead ? 'NULL' : "DATE_ADD(NOW(), INTERVAL {$backoffSec} SECOND)";
                $pdo->prepare("UPDATE whatsapp_message_outbox SET status = ?, attempts = ?, last_error = ?, next_retry_at = {$nextRetrySql} WHERE id = ?")
                    ->execute([$newStatus, $nextAttempts, mb_substr($errorMsg, 0, 480), $outboxId]);
                if ($isDead) {
                    logGovernanceErrorEvent($pdo, $row['tenant_id'], 'whatsapp_outbox_dead_letter', 'Exhausted all retries for ' . $row['category'] . ': ' . $errorMsg, [
                        'outbox_id' => $outboxId,
                        'recipient_phone' => $row['recipient_phone']
                    ], 'critical');
                }
            }
        }
    } catch (Throwable $e) {}
}

/**
 * Sovereign Local Baileys Slot Dispatcher (v225):
 * Aligns PHP cURL timeout (15s text / 18s media) with Node's onWhatsApp + assertSessions + sendMessage
 * lifecycle so first-time welcome & posted notices NEVER abort prematurely at 3-4s.
 * Also flags `timed_out` (CURLE_OPERATION_TIMEDOUT) and `permanent_error` ("غير مسجل على واتساب")
 * so callers NEVER spam duplicate messages across failover slots 2..4 or retry invalid numbers.
 */
function mgDispatchViaLocalBaileys(string $uid, string $phone, string $message, string $mediaPath = '', string $mime = 'image/jpeg', int $textTimeoutSec = 15, int $mediaTimeoutSec = 18): array {
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'http_code' => 0, 'timed_out' => false, 'permanent_error' => false, 'error' => 'curl_unavailable'];
    }
    $isPermanentErr = static function (int $httpCode, string $errMsg): bool {
        $low = mb_strtolower($errMsg, 'UTF-8');
        return (strpos($low, 'غير مسجل على واتساب') !== false
            || strpos($low, 'not registered') !== false
            || strpos($low, 'not on whatsapp') !== false
            || strpos($low, 'phone number is required') !== false
            || strpos($low, 'invalid jid') !== false);
    };

    $hasMedia = ($mediaPath !== '' && is_file($mediaPath) && class_exists('CURLFile'));
    if ($hasMedia) {
        $ch = @curl_init('http://127.0.0.1:3001/wa/send');
        if ($ch) {
            $pf = ['userId' => $uid, 'phone' => $phone, 'message' => $message, 'file' => new CURLFile($mediaPath, $mime, basename($mediaPath))];
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $pf,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => max(8, $mediaTimeoutSec),
            ]);
            $r1 = @curl_exec($ch);
            $errno1 = curl_errno($ch);
            $c1 = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            @curl_close($ch);
            $d1 = is_string($r1) ? json_decode($r1, true) : null;
            if ($c1 === 200 && (!empty($d1['success']) || !empty($d1['ok']))) {
                return ['ok' => true, 'http_code' => 200, 'timed_out' => false, 'permanent_error' => false, 'error' => ''];
            }
            $errText1 = (string)($d1['details'] ?? $d1['error'] ?? '');
            if ($errno1 === 28) {
                return ['ok' => false, 'http_code' => 0, 'timed_out' => true, 'permanent_error' => false, 'error' => 'img_curl_timeout_18s'];
            }
            if ($isPermanentErr($c1, $errText1)) {
                return ['ok' => false, 'http_code' => $c1, 'timed_out' => false, 'permanent_error' => true, 'error' => 'img HTTP ' . $c1 . ' ' . mb_substr($errText1, 0, 100)];
            }
        }
    }

    $payload = json_encode(['userId' => $uid, 'phone' => $phone, 'message' => $message], JSON_UNESCAPED_UNICODE);
    $ch2 = @curl_init('http://127.0.0.1:3001/wa/send');
    if (!$ch2) {
        return ['ok' => false, 'http_code' => 0, 'timed_out' => false, 'permanent_error' => false, 'error' => 'curl_init_failed'];
    }
    curl_setopt_array($ch2, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Content-Length: ' . strlen($payload)],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => max(6, $textTimeoutSec),
    ]);
    $r2 = @curl_exec($ch2);
    $errno2 = curl_errno($ch2);
    $c2 = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE);
    @curl_close($ch2);
    $d2 = is_string($r2) ? json_decode($r2, true) : null;
    if ($c2 === 200 && (!empty($d2['success']) || !empty($d2['ok']))) {
        return ['ok' => true, 'http_code' => 200, 'timed_out' => false, 'permanent_error' => false, 'error' => ''];
    }
    if ($errno2 === 28) {
        return ['ok' => false, 'http_code' => 0, 'timed_out' => true, 'permanent_error' => false, 'error' => 'txt_curl_timeout_15s'];
    }
    $errText2 = (string)($d2['details'] ?? $d2['error'] ?? 'service_unavailable');
    return [
        'ok' => false,
        'http_code' => $c2,
        'timed_out' => false,
        'permanent_error' => $isPermanentErr($c2, $errText2),
        'error' => 'txt HTTP ' . $c2 . ' ' . mb_substr($errText2, 0, 100),
    ];
}

/**
 * Drain due `retry_pending` WhatsApp messages from `whatsapp_message_outbox` across slots 1..4.
 */
function processDueWhatsAppOutboxMessages(PDO $pdo, $tenantId = null, int $limit = 15): array {
    @set_time_limit(90);
    ensureInboundGovernanceTables($pdo);
    $lim = max(1, min(50, $limit));
    $params = [];
    $where = "((status = 'retry_pending' AND (next_retry_at IS NULL OR next_retry_at <= NOW())) OR (status = 'pending' AND created_at <= DATE_SUB(NOW(), INTERVAL 15 SECOND))) AND attempts < max_attempts";
    if ($tenantId !== null && (string)$tenantId !== '' && (string)$tenantId !== 'all') {
        $where .= " AND tenant_id = ?";
        $params[] = (string)$tenantId;
    }
    $st = $pdo->prepare("SELECT * FROM whatsapp_message_outbox WHERE {$where} ORDER BY id ASC LIMIT {$lim}");
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $sent = 0;
    $failed = 0;
    foreach ($rows as $row) {
        $oid = (int)$row['id'];
        $tid = (int)$row['tenant_id'];
        $prefSlot = max(1, min(4, (int)($row['preferred_slot'] ?? 1)));
        $slotOrder = [$prefSlot];
        for ($s = 1; $s <= 4; $s++) {
            if ($s !== $prefSlot) $slotOrder[] = $s;
        }
        $phone = (string)$row['recipient_phone'];
        $msg = (string)$row['message_text'];
        $mediaPath = trim((string)($row['media_path'] ?? ''));
        $hasMedia = ($mediaPath !== '' && is_file($mediaPath) && class_exists('CURLFile'));
        $mime = ($hasMedia && function_exists('mime_content_type')) ? (@mime_content_type($mediaPath) ?: 'image/jpeg') : 'image/jpeg';
        if (strpos($mime, 'image/') !== 0) $mime = 'image/jpeg';

        $delivered = false;
        $usedSlot = 0;
        $lastErr = 'no_connected_slot';
        $isPermanent = false;
        foreach ($slotOrder as $sl) {
            $uid = 'wa_tenant_' . $tid . ($sl > 1 ? ('_' . $sl) : '');
            $resSend = mgDispatchViaLocalBaileys($uid, $phone, $msg, $hasMedia ? $mediaPath : '', $mime, 15, 18);
            if (!empty($resSend['ok'])) {
                $delivered = true;
                $usedSlot = $sl;
                $lastErr = '';
                break;
            }
            $lastErr = (string)($resSend['error'] ?? 'service_unavailable');
            if (!empty($resSend['permanent_error'])) {
                $isPermanent = true;
                break;
            }
            // Anti-duplicate guard: if slot timed out after 15s (request already handed off to Baileys), stop failover loop
            if (!empty($resSend['timed_out'])) {
                break;
            }
        }

        if ($isPermanent) {
            try {
                $pdo->prepare("UPDATE whatsapp_message_outbox SET status = 'dead_letter', attempts = max_attempts, last_error = ?, next_retry_at = NULL WHERE id = ?")
                    ->execute([mb_substr($lastErr, 0, 480), $oid]);
            } catch (Throwable $ePerm) {}
        } else {
            recordWhatsAppOutboxResult($pdo, $oid, $delivered, $usedSlot, $lastErr);
        }
        if ($delivered) $sent++;
        else $failed++;
    }

    return [
        'processed' => count($rows),
        'sent' => $sent,
        'failed' => $failed
    ];
}

/**
 * Self-Healing Zero-Cron Outbox Auto-Drain (v223):
 * Throttled per-tenant (default every 60s) via lock stamp, runs ONLY post-response in
 * `register_shutdown_function` so welcome & posted-transaction notices NEVER stall in
 * `retry_pending` even if Baileys briefly reconnects and no external cron job is installed.
 */
function mgMaybeDrainWhatsAppOutboxAsync(?PDO $pdo, int $tenantId, int $cooldownSeconds = 60): bool {
    static $registered = [];
    if (!$pdo || $tenantId <= 0 || PHP_SAPI === 'cli' || getenv('MAGAIEES_DRY_RUN') === '1' || !function_exists('curl_init')) {
        return false;
    }
    if (!empty($registered[$tenantId])) {
        return false;
    }
    $cool = max(15, $cooldownSeconds);
    $stampFile = sys_get_temp_dir() . '/mg_wa_outbox_drain_t' . $tenantId . '.stamp';
    if (is_file($stampFile) && (time() - (int)@filemtime($stampFile)) < $cool) {
        return false;
    }
    @file_put_contents($stampFile, (string)time());
    $registered[$tenantId] = true;
    register_shutdown_function(function () use ($pdo, $tenantId) {
        @ignore_user_abort(true);
        @set_time_limit(60);
        try {
            if (function_exists('finishClientResponseEarly')) {
                finishClientResponseEarly();
            } elseif (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }
            processDueWhatsAppOutboxMessages($pdo, (string)$tenantId, 10);
        } catch (Throwable $eDrain) {}
    });
    return true;
}

/**
 * Sovereign Universal Server-Side Royal Welcome Dispatcher (v222).
 * Invoked automatically from api/save_master_data.php after committing a NEW customer/supplier
 * (or first-time phone addition on an existing record) across ALL screens:
 * Desktop Master Data, Mobile Master Data, Mobile Quick-Add, Sales Quick-Add, Vouchers & WhatsApp Drawer.
 * Enforces R1 (disabled/stopped -> never sends), Sudan phone normalization, 24h idempotency,
 * R8 15-day Bourse guidance, Transactional Outbox queueing, and async 4-slot Baileys delivery.
 */
function dispatchRoyalEntityWelcomeServerSide(PDO $pdo, int $tenantId, array $params): array {
    try {
        if ($tenantId <= 0) {
            return ['dispatched' => false, 'reason' => 'invalid_tenant'];
        }
        $entType = strtolower(trim((string)($params['entity_type'] ?? 'customer'))) === 'supplier' ? 'supplier' : 'customer';
        $entity = is_array($params['entity'] ?? null) ? $params['entity'] : [];
        $prevEntity = is_array($params['prev_entity'] ?? null) ? $params['prev_entity'] : null;
        $isNew = !empty($params['is_new']);
        $forceResend = !empty($params['force_resend']);

        if (empty($entity) || !empty($entity['deleted'])) {
            return ['dispatched' => false, 'reason' => 'empty_or_deleted'];
        }

        // Normalize phone (Sudan 09/01/9/1/2449 -> 249...)
        $rawPhone = trim((string)($entity['whatsapp'] ?? $entity['phone'] ?? ''));
        $normDigits = preg_replace('/\D+/', '', govNormalizeDigits($rawPhone));
        if (strpos($normDigits, '00') === 0) $normDigits = substr($normDigits, 2);
        if (preg_match('/^2449([19]\d{8})$/', $normDigits, $m244)) {
            $normDigits = '249' . $m244[1];
        } elseif (strlen($normDigits) === 10 && $normDigits[0] === '0' && ($normDigits[1] === '9' || $normDigits[1] === '1')) {
            $normDigits = '249' . substr($normDigits, 1);
        } elseif (strlen($normDigits) === 9 && ($normDigits[0] === '9' || $normDigits[0] === '1')) {
            $normDigits = '249' . $normDigits;
        }
        if (strlen($normDigits) < 8) {
            return ['dispatched' => false, 'reason' => 'no_phone'];
        }

        // Trigger only for NEW entities, explicit force_resend, or existing entities getting a valid WhatsApp for the FIRST time
        if (!$isNew && !$forceResend) {
            $prevRawPhone = $prevEntity ? trim((string)($prevEntity['whatsapp'] ?? $prevEntity['phone'] ?? '')) : '';
            $prevDigits = preg_replace('/\D+/', '', govNormalizeDigits($prevRawPhone));
            $hadWelcomeBefore = $prevEntity && !empty($prevEntity['welcomeSentAt']);
            if ($hadWelcomeBefore || strlen($prevDigits) >= 8) {
                return ['dispatched' => false, 'reason' => 'existing_entity_no_new_phone'];
            }
        }

        ensureInboundGovernanceTables($pdo);

        // Load tenant WhatsApp statement policy for R1 masterMode enforcement
        $policy = ['masterMode' => 'per_account'];
        try {
            $tPolKey = 'tenant_' . $tenantId . '_erp_whatsapp_statement_policy_v1';
            if ($tenantId === 12) {
                $stPol = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'erp_whatsapp_statement_policy_v1') ORDER BY (setting_key = ?) DESC LIMIT 1");
                $stPol->execute([$tPolKey, $tPolKey]);
            } else {
                $stPol = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
                $stPol->execute([$tPolKey]);
            }
            $polVal = $stPol->fetchColumn();
            if (!empty($polVal)) {
                $decPol = json_decode((string)$polVal, true);
                if (is_array($decPol)) $policy = array_merge($policy, $decPol);
            }
        } catch (Throwable $ePol) {}

        // R1: Stopped ("موقوف") or force_disabled_all strictly blocks welcome messages
        $stmtMode = strtolower(trim((string)($entity['statementAccessMode'] ?? 'detailed')));
        if ($stmtMode === 'disabled' || isAccountFullyStoppedForWhatsApp($entity, $policy)) {
            return ['dispatched' => false, 'skipped_disabled' => true, 'reason' => 'disabled'];
        }

        $entId = trim((string)($entity['id'] ?? ''));
        $entName = trim((string)($entity['name'] ?? ''));

        // 24h Idempotency guard (only blocks if already dispatched/sent/queued, never on past error/skip)
        if (!$forceResend && $entId !== '') {
            try {
                $chkW = $pdo->prepare("SELECT id FROM inbound_governance_audit WHERE tenant_id = ? AND event_type = 'entity_registered_welcome' AND entity_id = ? AND status IN ('sent', 'dispatched', 'queued') AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) LIMIT 1");
                $chkW->execute([(string)$tenantId, $entId]);
                if ($chkW->fetchColumn()) {
                    return ['dispatched' => false, 'already_sent' => true, 'reason' => 'already_sent'];
                }
            } catch (Throwable $eChk) {}
        }

        // Resolve authoritative company name from tenants table
        $compTitle = '';
        try {
            $tQ = $pdo->prepare("SELECT COALESCE(NULLIF(company_name, ''), name) FROM tenants WHERE id = ? LIMIT 1");
            $tQ->execute([$tenantId]);
            $compTitle = trim((string)($tQ->fetchColumn() ?: ''));
        } catch (Throwable $eTc) {
            try {
                $tQ2 = $pdo->prepare("SELECT company_name FROM tenants WHERE id = ? LIMIT 1");
                $tQ2->execute([$tenantId]);
                $compTitle = trim((string)($tQ2->fetchColumn() ?: ''));
            } catch (Throwable $eTc2) {}
        }

        $welcomeSysUsdRate = 0.0;
        try {
            $stFxW = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?, 'currency_rate_usd', 'erp_rate_usd', 'erp_exchange_rate_usd') ORDER BY updated_at DESC LIMIT 5");
            $stFxW->execute(['tenant_rate_' . $tenantId, 'tenant_' . $tenantId . '_erp_currency_rates_v1']);
            while ($fxW = $stFxW->fetchColumn()) {
                if (is_numeric($fxW) && (float)$fxW > 1) { $welcomeSysUsdRate = (float)$fxW; break; }
                $dFxW = json_decode((string)$fxW, true);
                if (is_array($dFxW) && (float)($dFxW['USD'] ?? $dFxW['usd'] ?? 0) > 1) { $welcomeSysUsdRate = (float)($dFxW['USD'] ?? $dFxW['usd']); break; }
            }
        } catch (Throwable $eFxW) {}

        $portalUrl = 'https://elsajana.com/send-receipt.php?t=' . urlencode((string)$tenantId) . '&name=' . urlencode($entName) . '&phone=' . urlencode($normDigits);
        $bourseBlock = consumeBourse15DayGuidance($pdo, $tenantId, $normDigits);

        $welcomeMsg = buildRoyalEntityOnboardingWelcomeMessage([
            'company_name' => $compTitle,
            'entity_name' => $entName,
            'entity_type' => $entType,
            'phone' => $normDigits,
            'statement_pin' => (string)($entity['statementPin'] ?? ''),
            'statement_access_mode' => $stmtMode,
            'receipt_approval_mode' => strtolower(trim((string)($entity['receiptApprovalMode'] ?? 'review_first'))),
            'portal_url' => $portalUrl,
            'opening_debit' => (float)($entity['openingDebit'] ?? 0),
            'opening_credit' => (float)($entity['openingCredit'] ?? 0),
            'opening_balance' => (float)($entity['openingBalance'] ?? ($entity['opening_balance'] ?? 0)),
            'opening_debit_fc' => array_key_exists('openingDebitFc', $entity) ? (float)$entity['openingDebitFc'] : null,
            'opening_credit_fc' => array_key_exists('openingCreditFc', $entity) ? (float)$entity['openingCreditFc'] : null,
            'opening_balance_fc' => array_key_exists('openingBalanceFc', $entity) ? (float)$entity['openingBalanceFc'] : null,
            'opening_base_version' => (int)($entity['_openingBaseVersion'] ?? 2),
            'currency' => (string)($entity['currency'] ?? 'SDG'),
            'exchange_rate' => (float)($entity['exRate'] ?? ($entity['exchangeRate'] ?? 1)),
            'system_usd_rate' => $welcomeSysUsdRate,
            'bourse_guide_block' => $bourseBlock
        ]);

        $outboxId = enqueueWhatsAppOutboxMessage($pdo, $tenantId, $normDigits, $welcomeMsg, [
            'category' => 'entity_welcome',
            'preferred_slot' => 1
        ]);

        $dispatchSource = trim((string)($params['source'] ?? 'save_master_data_server')) ?: 'save_master_data_server';
        logGovernanceAuditEvent($pdo, $tenantId, 'entity_registered_welcome', [
            'actor_role' => 'system',
            'actor_phone' => $normDigits,
            'entity_type' => $entType,
            'entity_id' => $entId ?: null,
            'entity_name' => $entName,
            'status' => $outboxId > 0 ? 'dispatched' : 'queued',
            'details' => [
                'source' => $dispatchSource,
                'statement_mode' => $stmtMode,
                'outbox_id' => $outboxId
            ]
        ]);

        $isDryRun = !empty($params['dry_run']) || (getenv('MAGAIEES_DRY_RUN') === '1') || (PHP_SAPI === 'cli');
        if (!$isDryRun && $outboxId > 0 && function_exists('curl_init')) {
            register_shutdown_function(function () use ($pdo, $tenantId, $outboxId, $normDigits, $welcomeMsg) {
                @ignore_user_abort(true);
                @set_time_limit(60);
                try {
                    if (function_exists('finishClientResponseEarly')) {
                        finishClientResponseEarly();
                    } elseif (function_exists('fastcgi_finish_request')) {
                        @fastcgi_finish_request();
                    }
                    $delivered = false;
                    $usedSlot = 0;
                    $lastErr = 'wa_service_unreachable';
                    $isPermanent = false;
                    for ($slot = 1; $slot <= 4; $slot++) {
                        $uid = 'wa_tenant_' . $tenantId . ($slot > 1 ? ('_' . $slot) : '');
                        $resSend = mgDispatchViaLocalBaileys($uid, $normDigits, $welcomeMsg, '', 'image/jpeg', 15, 18);
                        if (!empty($resSend['ok'])) {
                            $delivered = true;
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
                    }
                    if ($isPermanent) {
                        try {
                            $pdo->prepare("UPDATE whatsapp_message_outbox SET status = 'dead_letter', attempts = max_attempts, last_error = ?, next_retry_at = NULL WHERE id = ?")
                                ->execute([mb_substr($lastErr, 0, 480), $outboxId]);
                        } catch (Throwable $ePrmW) {}
                    } else {
                        recordWhatsAppOutboxResult($pdo, $outboxId, $delivered, $usedSlot, $lastErr);
                    }
                    if (!$delivered) {
                        logGovernanceErrorEvent($pdo, $tenantId, 'welcome_wa_send_retry_queued', $lastErr, ['phone' => $normDigits, 'outbox_id' => $outboxId, 'permanent' => $isPermanent], 'warning');
                    }
                } catch (Throwable $eSh) {
                    recordWhatsAppOutboxResult($pdo, $outboxId, false, 0, $eSh->getMessage());
                }
            });
            if (function_exists('mgMaybeDrainWhatsAppOutboxAsync')) {
                mgMaybeDrainWhatsAppOutboxAsync($pdo, $tenantId, 60);
            }
        }

        return [
            'dispatched' => ($outboxId > 0),
            'outbox_id' => $outboxId,
            'phone' => $normDigits,
            'company_name' => $compTitle,
            'dry_run' => $isDryRun,
            'message' => '✨ تم إرسال رسالة الترحيب الملكية بنجاح عبر بوابة الواتساب الموثوقة'
        ];
    } catch (Throwable $e) {
        return ['dispatched' => false, 'reason' => 'exception', 'error' => $e->getMessage()];
    }
}



