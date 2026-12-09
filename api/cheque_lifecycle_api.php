<?php
/**
 * api/cheque_lifecycle_api.php — Automated Cheque Bounce & Full Lifecycle Governance Engine
 * Strictly tenant-isolated (fail-closed 401), transactional, idempotent bounce reversal,
 * balanced JV + GL posting, party credit flagging, forensic SHA-256 audit, and fail-safe WhatsApp queue.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/erp_governance_lib.php';

if (!function_exists('cl_ensure_whatsapp_queue_table')) {
    function cl_ensure_whatsapp_queue_table(PDO $pdo): void {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS whatsapp_queue (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT NOT NULL,
                recipient_phone VARCHAR(64) NULL,
                recipient_name VARCHAR(190) NULL,
                party_id VARCHAR(120) NULL,
                event_type VARCHAR(64) NOT NULL,
                entity_ref VARCHAR(120) NOT NULL,
                message_text TEXT NOT NULL,
                payload_json LONGTEXT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'pending',
                attempts INT NOT NULL DEFAULT 0,
                last_error VARCHAR(255) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY idx_wq_tenant_status (tenant_id, status),
                KEY idx_wq_ref (tenant_id, entity_ref)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Throwable $e) {}
    }
}

if (!function_exists('cl_normalize_status')) {
    function cl_normalize_status(string $raw): array {
        $s = mb_strtolower(trim($raw), 'UTF-8');
        $map = [
            'pending'           => ['pending', 'في الخزينة'],
            'in_safe'           => ['pending', 'في الخزينة'],
            'in safe'           => ['pending', 'في الخزينة'],
            'في الخزنة'         => ['pending', 'في الخزينة'],
            'في الخزينة'        => ['pending', 'في الخزينة'],
            'deposited'         => ['deposited', 'تحت التحصيل'],
            'under_collection'  => ['deposited', 'تحت التحصيل'],
            'collection'        => ['deposited', 'تحت التحصيل'],
            'برسم التحصيل'      => ['deposited', 'تحت التحصيل'],
            'تحت التحصيل'       => ['deposited', 'تحت التحصيل'],
            'cleared'           => ['cleared', 'محصل'],
            'collected'         => ['cleared', 'محصل'],
            'paid'              => ['cleared', 'محصل'],
            'محصل'              => ['cleared', 'محصل'],
            'مصروف'             => ['cleared', 'محصل'],
            'bounced'           => ['bounced', 'مرتجع'],
            'returned'          => ['bounced', 'مرتجع'],
            'rejected'          => ['bounced', 'مرتجع'],
            'dishonored'        => ['bounced', 'مرتجع'],
            'مرتد'              => ['bounced', 'مرتجع'],
            'مرتجع'             => ['bounced', 'مرتجع'],
            'مرفوض'             => ['bounced', 'مرتجع'],
            'cancelled'         => ['cancelled', 'ملغي'],
            'canceled'          => ['cancelled', 'ملغي'],
            'void'              => ['cancelled', 'ملغي'],
            'ملغي'              => ['cancelled', 'ملغي'],
            'ملغى'              => ['cancelled', 'ملغي'],
            'endorsed'          => ['endorsed', 'مجير'],
            'مظهر'              => ['endorsed', 'مجير'],
            'مجيّر'             => ['endorsed', 'مجير'],
            'مجير'              => ['endorsed', 'مجير'],
        ];
        return $map[$s] ?? ['', ''];
    }
}

if (!function_exists('cl_resolve_actor')) {
    function cl_resolve_actor(PDO $pdo, int $tenantId, array $input = []): string {
        if (!empty($_SESSION['user']['username'])) return (string)$_SESSION['user']['username'];
        if (!empty($_SESSION['username'])) return (string)$_SESSION['username'];
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        $token = '';
        if (stripos($authHeader, 'Bearer ') === 0) $token = trim(substr($authHeader, 7));
        if ($token === '' && !empty($input['auth_token'])) $token = trim((string)$input['auth_token']);
        if ($token === '') $token = trim((string)($_COOKIE['saas_token'] ?? $_COOKIE['authToken'] ?? ''));
        if ($token !== '') {
            try {
                $st = $pdo->prepare("SELECT username FROM users WHERE tenant_id = ? AND token = ? LIMIT 1");
                $st->execute([$tenantId, $token]);
                $u = $st->fetchColumn();
                if ($u) return (string)$u;
            } catch (Throwable $e) {}
        }
        return 'system';
    }
}

if (!function_exists('cl_find_party_row')) {
    function cl_find_party_row(PDO $pdo, int $tenantId, string $table, string $partyId, string $partyName): ?array {
        $idCol = ($table === 'suppliers') ? 'supplier_id' : 'customer_id';
        $pid = trim($partyId);
        $cleanPid = preg_replace('/^(cust|supp)-/i', '', $pid);
        $pname = trim($partyName);
        if ($pid === '' && $pname === '') return null;
        $numId = ctype_digit($cleanPid) ? (int)$cleanPid : -1;
        $st = $pdo->prepare(
            "SELECT id, frontend_id, `{$idCol}` AS ext_id, data FROM `{$table}`
             WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)
               AND (frontend_id = ? OR frontend_id = ? OR `{$idCol}` = ? OR `{$idCol}` = ? OR id = ?
                    OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) IN (?, ?)
                    OR (? <> '' AND (search_name = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?)))
             LIMIT 1 FOR UPDATE"
        );
        $st->execute([$tenantId, $pid, $cleanPid, $pid, $cleanPid, $numId, $pid, $cleanPid, $pname, $pname, $pname]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}

if (!function_exists('cl_find_bank_row')) {
    function cl_find_bank_row(PDO $pdo, int $tenantId, string $bankId, string $bankName): ?array {
        $bid = trim($bankId);
        $cleanBid = preg_replace('/^bank-/i', '', $bid);
        $bname = trim($bankName);
        if ($bid === '' && $bname === '') return null;
        $numId = ctype_digit($cleanBid) ? (int)$cleanBid : -1;
        $st = $pdo->prepare(
            "SELECT id, frontend_id, data FROM banks
             WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)
               AND (frontend_id = ? OR frontend_id = ? OR id = ?
                    OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) IN (?, ?)
                    OR (? <> '' AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.name')) = ?))
             LIMIT 1 FOR UPDATE"
        );
        $st->execute([$tenantId, $bid, $cleanBid, $numId, $bid, $cleanBid, $bname, $bname]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}

if (!function_exists('cl_sync_linked_voucher_status')) {
    function cl_sync_linked_voucher_status(PDO $pdo, int $tenantId, string $sourceRef, string $checkNo, string $canonStatus, string $statusAr): void {
        if ($sourceRef === '' && $checkNo === '') return;
        foreach (['single_receipts', 'single_payments', 'receipts', 'payments'] as $tbl) {
            try {
                $st = $pdo->prepare("SELECT id, data FROM `{$tbl}` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (frontend_id = ? OR data LIKE ?) LIMIT 5 FOR UPDATE");
                $needle = '%' . ($checkNo !== '' ? $checkNo : $sourceRef) . '%';
                $st->execute([$tenantId, $sourceRef !== '' ? $sourceRef : $checkNo, $needle]);
                while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)$r['data'], true);
                    if (!is_array($d)) continue;
                    $changed = false;
                    $vRef = trim((string)($d['voucherNo'] ?? $d['receiptNo'] ?? $d['paymentNo'] ?? $d['id'] ?? ''));
                    $vChk = trim((string)($d['checkNo'] ?? $d['chequeNo'] ?? $d['checkNumber'] ?? ''));
                    if (($sourceRef !== '' && $vRef === $sourceRef) || ($checkNo !== '' && $vChk === $checkNo)) {
                        $d['chequeStatus'] = $canonStatus;
                        $d['checkStatus'] = $statusAr;
                        if ($canonStatus === 'bounced') {
                            $d['chequeBounced'] = true;
                            $d['chequeBouncedAt'] = date('c');
                        }
                        $changed = true;
                    }
                    if (!empty($d['cheques']) && is_array($d['cheques'])) {
                        foreach ($d['cheques'] as &$sub) {
                            if (!is_array($sub)) continue;
                            $sNo = trim((string)($sub['checkNo'] ?? $sub['chequeNo'] ?? $sub['checkNumber'] ?? ''));
                            if ($checkNo !== '' && $sNo === $checkNo) {
                                $sub['status'] = $statusAr;
                                $sub['lifecycleStatus'] = $canonStatus;
                                if ($canonStatus === 'bounced') $sub['bounceReversed'] = true;
                                $changed = true;
                            }
                        }
                        unset($sub);
                    }
                    if ($changed) {
                        $pdo->prepare("UPDATE `{$tbl}` SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")
                            ->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $r['id'], $tenantId]);
                    }
                }
            } catch (Throwable $e) {}
        }
    }
}

if (!function_exists('processChequeLifecycleTransition')) {
    function processChequeLifecycleTransition(PDO $pdo, int $tenantId, array $input, string $actor = 'system'): array {
        $rawTarget = (string)($input['status'] ?? $input['targetStatus'] ?? $input['newStatus'] ?? '');
        [$targetCanon, $targetAr] = cl_normalize_status($rawTarget);
        if ($targetCanon === '') {
            return ['http' => 400, 'body' => ['success' => false, 'error' => 'حالة الشيك المطلوبة غير صالحة (المسموح: pending, deposited, cleared, bounced/مرتد, cancelled, endorsed)']];
        }

        // Ensure auxiliary tables BEFORE starting transaction (DDL causes implicit commit in MySQL)
        ensureGovernanceTables($pdo);
        cl_ensure_whatsapp_queue_table($pdo);

        $checkId = trim((string)($input['checkId'] ?? $input['id'] ?? $input['frontendId'] ?? ''));
        $checkNo = trim((string)($input['checkNo'] ?? $input['checkNumber'] ?? $input['chequeNo'] ?? ''));
        $reason = trim((string)($input['reason'] ?? $input['bounceReason'] ?? ''));
        $endorsedTo = trim((string)($input['endorsedTo'] ?? ''));
        $seedData = is_array($input['checkData'] ?? null) ? $input['checkData'] : null;

        if ($checkId === '' && $checkNo === '' && $seedData) {
            $checkId = trim((string)($seedData['id'] ?? ''));
            $checkNo = trim((string)($seedData['checkNo'] ?? $seedData['checkNumber'] ?? $seedData['chequeNo'] ?? ''));
        }
        if ($checkId === '' && $checkNo === '') {
            return ['http' => 400, 'body' => ['success' => false, 'error' => 'يجب تحديد معرف الشيك أو رقم الشيك']];
        }

        $auditPayload = null;
        $waAlertInfo = null;
        $responseBody = null;

        $pdo->beginTransaction();
        try {
            // 1. Locate cheque row in `checks` with FOR UPDATE lock
            $numCheckId = ctype_digit($checkId) ? (int)$checkId : -1;
            $st = $pdo->prepare(
                "SELECT id, frontend_id, data FROM checks
                 WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)
                   AND (
                       (? <> '' AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?))
                       OR (? > 0 AND id = ?)
                       OR (? <> '' AND (
                           JSON_UNQUOTE(JSON_EXTRACT(data, '$.checkNo')) = ?
                           OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.checkNumber')) = ?
                           OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.chequeNo')) = ?
                       ))
                   )
                 LIMIT 1 FOR UPDATE"
            );
            $st->execute([$tenantId, $checkId, $checkId, $checkId, $numCheckId, $numCheckId, $checkNo, $checkNo, $checkNo, $checkNo]);
            $row = $st->fetch(PDO::FETCH_ASSOC);

            $dbRowId = $row ? (int)$row['id'] : 0;
            $frontendId = $row ? (string)($row['frontend_id'] ?? '') : '';
            $cheque = $row ? (json_decode((string)$row['data'], true) ?: []) : [];

            if (!$row) {
                if (!$seedData) {
                    $pdo->rollBack();
                    return ['http' => 404, 'body' => ['success' => false, 'error' => 'لم يتم العثور على الشيك المطلوب لهذه الشركة']];
                }
                $cheque = $seedData;
                $frontendId = trim((string)($cheque['id'] ?? $checkId ?: ('chk-' . time() . '-' . random_int(100, 999))));
                $cheque['id'] = $frontendId;
                if ($checkNo !== '' && empty($cheque['checkNo'])) $cheque['checkNo'] = $checkNo;
            }

            $resolvedCheckNo = trim((string)($cheque['checkNo'] ?? $cheque['checkNumber'] ?? $cheque['chequeNo'] ?? $checkNo ?: $frontendId));
            $entityKey = $frontendId !== '' ? $frontendId : ($dbRowId > 0 ? (string)$dbRowId : $resolvedCheckNo);
            [$prevCanon, $prevAr] = cl_normalize_status((string)($cheque['lifecycleStatus'] ?? $cheque['status'] ?? 'pending'));
            if ($prevCanon === '') { $prevCanon = 'pending'; $prevAr = 'في الخزينة'; }

            // 2. Idempotency Guard on Bounce (ZERO double-posting, ZERO double counter increments)
            $cleanRef = preg_replace('/[^A-Za-z0-9]/', '', $resolvedCheckNo);
            $detJvNo = 'JV-CHK-BNC-' . substr($cleanRef !== '' ? $cleanRef : 'CHK', -12) . '-' . strtoupper(substr(sha1($resolvedCheckNo . '|' . $entityKey), 0, 6));
            if ($targetCanon === 'bounced') {
                $alreadyReversed = !empty($cheque['bounceReversed']) && $cheque['bounceReversed'] === true;
                if (!$alreadyReversed && $prevCanon === 'bounced' && !empty($cheque['bounceReversalJvNo'])) {
                    $alreadyReversed = true;
                }
                if (!$alreadyReversed) {
                    $chkJv = $pdo->prepare("SELECT jv_no FROM journal_vouchers WHERE tenant_id = ? AND (jv_no = ? OR frontend_id = ?) AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1");
                    $chkJv->execute([$tenantId, $detJvNo, $detJvNo]);
                    $existingJv = $chkJv->fetchColumn();
                    if ($existingJv) {
                        $alreadyReversed = true;
                        $cheque['bounceReversed'] = true;
                        $cheque['bounceReversalJvNo'] = (string)$existingJv;
                    }
                }
                if ($alreadyReversed) {
                    $pdo->commit();
                    return [
                        'http' => 200,
                        'body' => [
                            'success' => true,
                            'idempotent' => true,
                            'alreadyBounced' => true,
                            'status' => 'bounced',
                            'statusAr' => 'مرتجع',
                            'reversalJvNo' => $cheque['bounceReversalJvNo'] ?? $detJvNo,
                            'cheque' => $cheque,
                            'message' => "الشيك رقم ({$resolvedCheckNo}) مرتد مسبقاً وتم عكس قيده المحاسبي بالفعل — تم منع التكرار بنجاح."
                        ]
                    ];
                }
            }

            // 3. Validate lifecycle transitions (prevent invalid transition out of cancelled; allow bounce from pending/deposited/cleared)
            if ($prevCanon === 'cancelled' && $targetCanon !== 'cancelled') {
                $pdo->rollBack();
                return ['http' => 409, 'body' => ['success' => false, 'error' => 'لا يمكن تغيير حالة شيك ملغي مسبقاً']];
            }

            $beforeState = $cheque;
            $nowIso = date('c');
            $today = date('Y-m-d');
            $nowTime = date('H:i');

            $cheque['checkNo'] = $resolvedCheckNo;
            $cheque['previousStatus'] = $prevAr;
            $cheque['previousLifecycleStatus'] = $prevCanon;
            $cheque['status'] = $targetAr;
            $cheque['lifecycleStatus'] = $targetCanon;
            $cheque['updatedAt'] = $nowIso;
            $cheque['updatedBy'] = $actor;
            if ($targetCanon === 'endorsed' && $endorsedTo !== '') $cheque['endorsedTo'] = $endorsedTo;
            if (!isset($cheque['statusHistory']) || !is_array($cheque['statusHistory'])) $cheque['statusHistory'] = [];
            $cheque['statusHistory'][] = [
                'from' => $prevCanon, 'to' => $targetCanon, 'statusAr' => $targetAr,
                'reason' => $reason, 'by' => $actor, 'at' => $nowIso
            ];

            $typeRaw = mb_strtolower(trim((string)($cheque['type'] ?? 'incoming')), 'UTF-8');
            $isOutgoing = in_array($typeRaw, ['outgoing', 'payable', 'issued', 'صادر', 'دفع'], true);
            $currency = strtoupper(trim((string)($cheque['currency'] ?? 'SDG')));
            $fxRate = (float)($cheque['exchangeRate'] ?? $cheque['rate'] ?? 1);
            if ($fxRate <= 0) $fxRate = 1.0;
            $rawAmt = (float)($cheque['amountLocal'] ?? $cheque['amountSdg'] ?? $cheque['amount'] ?? 0);
            $amountSdg = (!isset($cheque['amountLocal']) && !isset($cheque['amountSdg']) && $currency === 'USD' && $fxRate > 1)
                ? round($rawAmt * $fxRate, 2)
                : round($rawAmt, 2);

            $partnerIdRaw = trim((string)($cheque['partnerId'] ?? $cheque['partyId'] ?? ($isOutgoing ? ($cheque['supplierId'] ?? '') : ($cheque['customerId'] ?? '')) ?: ($cheque['beneficiaryId'] ?? '')));
            $partnerNameRaw = trim((string)($cheque['partner'] ?? $cheque['partyName'] ?? ($isOutgoing ? ($cheque['supplierName'] ?? '') : ($cheque['customerName'] ?? '')) ?: ($cheque['beneficiary'] ?? '')));
            $bankIdRaw = trim((string)($cheque['bankAccountId'] ?? $cheque['bankId'] ?? ''));
            $bankNameRaw = trim((string)($cheque['bank'] ?? $cheque['bankName'] ?? 'البنك'));
            $sourceRef = trim((string)($cheque['sourceRef'] ?? $cheque['voucherNo'] ?? $cheque['invoiceNo'] ?? ''));

            $reversalJv = null;
            $partyUpdated = null;
            $whatsappQueued = false;

            // 4. Execute Full Automated Bounce Reversal inside transaction
            if ($targetCanon === 'bounced') {
                $cheque['bounceReversed'] = true;
                $cheque['bouncedAt'] = $nowIso;
                $cheque['bounceReason'] = $reason !== '' ? $reason : 'ارتداد شيك من البنك';
                $cheque['bounceReversalJvNo'] = $detJvNo;

                // Resolve party (customer for incoming, supplier for outgoing)
                $partyTable = $isOutgoing ? 'suppliers' : 'customers';
                $partyPrefix = $isOutgoing ? 'supp-' : 'cust-';
                $partyRow = cl_find_party_row($pdo, $tenantId, $partyTable, $partnerIdRaw, $partnerNameRaw);
                $partyData = $partyRow ? (json_decode((string)$partyRow['data'], true) ?: []) : [];
                $partyPhone = trim((string)($partyData['phone'] ?? $partyData['whatsapp'] ?? $partyData['mobile'] ?? $cheque['phone'] ?? ''));
                $resolvedPartyId = $partyRow
                    ? (string)($partyData['id'] ?? $partyRow['ext_id'] ?? $partyRow['frontend_id'] ?? $partyRow['id'])
                    : ($partnerIdRaw !== '' ? $partnerIdRaw : $partnerNameRaw);
                $resolvedPartyName = trim((string)($partyData['name'] ?? $partnerNameRaw ?: ($isOutgoing ? 'مورد' : 'عميل')));
                $partyAccCanon = (strpos($resolvedPartyId, $partyPrefix) === 0) ? $resolvedPartyId : ($partyPrefix . $resolvedPartyId);

                // Resolve bank (if previously cleared or bank specified)
                $bankRow = cl_find_bank_row($pdo, $tenantId, $bankIdRaw, $bankNameRaw);
                $bankData = $bankRow ? (json_decode((string)$bankRow['data'], true) ?: []) : [];
                $resolvedBankId = $bankRow ? (string)($bankData['id'] ?? $bankRow['frontend_id'] ?? $bankRow['id']) : ($bankIdRaw !== '' ? $bankIdRaw : '001');
                $bankAccCanon = (strpos($resolvedBankId, 'bank-') === 0) ? $resolvedBankId : ('bank-' . $resolvedBankId);
                $resolvedBankName = trim((string)($bankData['name'] ?? $bankNameRaw ?: 'البنك'));

                $wasCleared = ($prevCanon === 'cleared' || !empty($cheque['_bankClearedPosted']));

                // Post balanced reversal JV + GL entries (when amount > 0)
                if ($amountSdg > 0.005) {
                    if (!$isOutgoing) {
                        // Incoming cheque bounce: DR Customer AR (restores debt), CR Bank (if cleared) or Cheques Receivable
                        $drAccId = $partyAccCanon;
                        $drAccName = 'ذمم العملاء (عكس شيك مرتد) — ' . $resolvedPartyName;
                        $crAccId = $wasCleared ? $bankAccCanon : 'cheques-receivable';
                        $crAccName = $wasCleared ? ('حساب البنك — ' . $resolvedBankName) : ('أوراق القبض / شيكات تحت التحصيل — ' . $resolvedBankName);
                    } else {
                        // Outgoing cheque bounce: DR Bank (if cleared) or Cheques Payable, CR Supplier AP (restores liability)
                        $drAccId = $wasCleared ? $bankAccCanon : 'cheques-payable';
                        $drAccName = $wasCleared ? ('حساب البنك — ' . $resolvedBankName) : ('أوراق الدفع الملغاة — ' . $resolvedBankName);
                        $crAccId = $partyAccCanon;
                        $crAccName = 'ذمم الموردين (عكس شيك صادر مرتد) — ' . $resolvedPartyName;
                    }

                    $jvDesc = "قيد عكسي تلقائي لارتداد شيك رقم ({$resolvedCheckNo}) — {$resolvedPartyName}" . ($reason !== '' ? " | السبب: {$reason}" : '');
                    $jvLines = [
                        [
                            'accountId' => $drAccId, 'account' => $drAccId, 'accountName' => $drAccName,
                            'debit' => $amountSdg, 'credit' => 0.0, 'debitLocal' => $amountSdg, 'creditLocal' => 0.0,
                            'description' => $jvDesc, 'note' => "شيك مرتد #{$resolvedCheckNo}"
                        ],
                        [
                            'accountId' => $crAccId, 'account' => $crAccId, 'accountName' => $crAccName,
                            'debit' => 0.0, 'credit' => $amountSdg, 'debitLocal' => 0.0, 'creditLocal' => $amountSdg,
                            'description' => $jvDesc, 'note' => "شيك مرتد #{$resolvedCheckNo}"
                        ]
                    ];
                    $jvPayload = [
                        'id' => $detJvNo,
                        'voucherNo' => $detJvNo,
                        'jvNo' => $detJvNo,
                        'date' => $today,
                        'time' => $nowTime,
                        'currency' => 'SDG',
                        'exchangeRate' => $fxRate,
                        'description' => $jvDesc,
                        'notes' => $jvDesc,
                        'totalDebit' => $amountSdg,
                        'totalCredit' => $amountSdg,
                        'isPosted' => true,
                        'status' => 'posted',
                        'source' => 'cheque_bounce_reversal',
                        'chequeId' => $entityKey,
                        'checkNo' => $resolvedCheckNo,
                        'lines' => $jvLines,
                        'createdBy' => $actor,
                        'createdAt' => $nowIso
                    ];

                    $pdo->prepare(
                        "INSERT INTO journal_vouchers (tenant_id, jv_no, data, frontend_id, is_deleted, created_by_val, status_val, date_val, created_at, updated_at)
                         VALUES (?, ?, ?, ?, 0, ?, 'posted', ?, NOW(), NOW())"
                    )->execute([$tenantId, $detJvNo, json_encode($jvPayload, JSON_UNESCAPED_UNICODE), $detJvNo, $actor, $today]);

                    // Mirror 2 balanced entries into gl_entries
                    $insGl = $pdo->prepare(
                        "INSERT INTO gl_entries (tenant_id, data, account_id_val, date_val, debit_val, credit_val, frontend_id, is_deleted, currency_val, exchange_rate_val, created_by_val, status_val, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'SDG', ?, ?, 'posted', NOW(), NOW())"
                    );
                    foreach ($jvLines as $idx => $ln) {
                        $glFid = 'GL-' . $detJvNo . '-' . ($idx === 0 ? 'DR' : 'CR');
                        $glJson = json_encode([
                            'id' => $glFid, 'date' => $today, 'time' => $nowTime, 'ref' => $detJvNo,
                            'type' => 'cheque_bounce_reversal', 'typeLabel' => 'عكس شيك مرتد',
                            'account' => $ln['accountId'], 'accountId' => $ln['accountId'], 'accountName' => $ln['accountName'],
                            'counterAccount' => $idx === 0 ? $crAccName : $drAccName,
                            'statement' => $jvDesc, 'debit' => $ln['debit'], 'credit' => $ln['credit'],
                            'currency' => 'SDG', 'exchangeRate' => $fxRate, 'checkNo' => $resolvedCheckNo
                        ], JSON_UNESCAPED_UNICODE);
                        $insGl->execute([$tenantId, $glJson, $ln['accountId'], $today, $ln['debit'], $ln['credit'], $glFid, $fxRate, $actor]);
                    }

                    // Reverse bank balance if previously cleared
                    if ($wasCleared && $bankRow) {
                        $curBankBal = (float)($bankData['currentBalance'] ?? $bankData['balance'] ?? 0);
                        $delta = $isOutgoing ? $amountSdg : -$amountSdg;
                        $bankData['currentBalance'] = round($curBankBal + $delta, 2);
                        $bankData['balance'] = $bankData['currentBalance'];
                        $pdo->prepare("UPDATE banks SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")
                            ->execute([json_encode($bankData, JSON_UNESCAPED_UNICODE), $bankRow['id'], $tenantId]);
                        $cheque['_bankClearedPosted'] = false;
                    }

                    $reversalJv = [
                        'jvNo' => $detJvNo,
                        'totalDebit' => $amountSdg,
                        'totalCredit' => $amountSdg,
                        'balanced' => true,
                        'debitAccount' => $drAccId,
                        'creditAccount' => $crAccId
                    ];
                }

                // Increment party bouncedChequesCount & set creditAlert flag
                if ($partyRow) {
                    $newCount = (int)($partyData['bouncedChequesCount'] ?? 0) + 1;
                    $partyData['bouncedChequesCount'] = $newCount;
                    $partyData['creditAlert'] = true;
                    $partyData['lastBouncedCheckNo'] = $resolvedCheckNo;
                    $partyData['lastBouncedAt'] = $nowIso;
                    $partyData['creditAlertReason'] = "شيك مرتد رقم {$resolvedCheckNo} بمبلغ " . number_format($amountSdg, 2) . ' SDG';
                    $pdo->prepare("UPDATE `{$partyTable}` SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")
                        ->execute([json_encode($partyData, JSON_UNESCAPED_UNICODE), $partyRow['id'], $tenantId]);

                    if (!$isOutgoing) {
                        try {
                            $pdo->prepare("UPDATE customer_credit_profiles SET risk_level = 'high' WHERE customer_id = ?")
                                ->execute([$resolvedPartyId]);
                        } catch (Throwable $e) {}
                    }
                    $partyUpdated = [
                        'table' => $partyTable,
                        'partyId' => $resolvedPartyId,
                        'partyName' => $resolvedPartyName,
                        'bouncedChequesCount' => $newCount,
                        'creditAlert' => true
                    ];
                }

                // Prepare WhatsApp + Alert Log payload (fail-safe insert inside/after)
                $waMsg = "🚨 *تنبيه ارتداد شيك — نظام السيطرة ERP*\n"
                    . "رقم الشيك: {$resolvedCheckNo}\n"
                    . "الطرف: {$resolvedPartyName}\n"
                    . "البنك: {$resolvedBankName}\n"
                    . "المبلغ: " . number_format($amountSdg, 2) . " SDG\n"
                    . "السبب: " . ($cheque['bounceReason']) . "\n"
                    . "القيد العكسي: {$detJvNo}\n"
                    . "تمت إعادة المبلغ تلقائياً لحساب الذمم وتفعيل تنبيه الائتمان.";

                $waAlertInfo = [
                    'phone' => $partyPhone,
                    'partyName' => $resolvedPartyName,
                    'partyId' => $resolvedPartyId,
                    'checkNo' => $resolvedCheckNo,
                    'jvNo' => $detJvNo,
                    'amountSdg' => $amountSdg,
                    'message' => $waMsg
                ];
            }

            // 5. Persist updated cheque into `checks`
            $chequeJson = json_encode($cheque, JSON_UNESCAPED_UNICODE);
            if ($dbRowId > 0) {
                $pdo->prepare("UPDATE checks SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")
                    ->execute([$chequeJson, $dbRowId, $tenantId]);
            } else {
                $pdo->prepare("INSERT INTO checks (tenant_id, data, frontend_id, is_deleted, created_at, updated_at) VALUES (?, ?, ?, 0, NOW(), NOW())")
                    ->execute([$tenantId, $chequeJson, $frontendId]);
                $dbRowId = (int)$pdo->lastInsertId();
            }

            // 6. Sync linked voucher status in single_receipts/single_payments/receipts/payments if any
            cl_sync_linked_voucher_status($pdo, $tenantId, $sourceRef, $resolvedCheckNo, $targetCanon, $targetAr);

            $pdo->commit();

            // 7. Post-commit fail-safe WhatsApp queue + in-app alert_logs
            if ($waAlertInfo !== null) {
                try {
                    $pdo->prepare(
                        "INSERT INTO whatsapp_queue (tenant_id, recipient_phone, recipient_name, party_id, event_type, entity_ref, message_text, payload_json, status, created_at, updated_at)
                         VALUES (?, ?, ?, ?, 'cheque_bounced', ?, ?, ?, 'pending', NOW(), NOW())"
                    )->execute([
                        $tenantId,
                        $waAlertInfo['phone'] !== '' ? $waAlertInfo['phone'] : null,
                        $waAlertInfo['partyName'],
                        $waAlertInfo['partyId'],
                        $waAlertInfo['checkNo'],
                        $waAlertInfo['message'],
                        json_encode($waAlertInfo, JSON_UNESCAPED_UNICODE)
                    ]);
                    $whatsappQueued = true;
                } catch (Throwable $e) {
                    $whatsappQueued = false;
                }
                try {
                    $pdo->prepare(
                        "INSERT INTO alert_logs (tenant_id, rule_key, severity, message, screen_file, is_read)
                         VALUES (?, 'cheque_bounced', 'RED', ?, 'checks-cycle.php', 0)"
                    )->execute([$tenantId, "شيك مرتد رقم {$waAlertInfo['checkNo']} ({$waAlertInfo['partyName']}) بمبلغ " . number_format($waAlertInfo['amountSdg'], 2) . " SDG — قيد عكسي {$waAlertInfo['jvNo']}"]);
                } catch (Throwable $e) {}
            }

            // 8. Immutable SHA-256 Forensic Audit Log
            $auditAction = ($targetCanon === 'bounced') ? 'CHEQUE_BOUNCE' : ('CHEQUE_' . strtoupper($targetCanon));
            logForensicAudit($pdo, $tenantId, $actor, $auditAction, 'checks', (string)$entityKey, $beforeState, $cheque);

            $responseBody = [
                'success' => true,
                'idempotent' => false,
                'alreadyBounced' => false,
                'checkId' => $entityKey,
                'dbId' => $dbRowId,
                'checkNo' => $resolvedCheckNo,
                'previousStatus' => $prevCanon,
                'status' => $targetCanon,
                'statusAr' => $targetAr,
                'reversalJvNo' => $reversalJv ? $reversalJv['jvNo'] : null,
                'reversalJv' => $reversalJv,
                'partyUpdated' => $partyUpdated,
                'whatsappQueued' => $whatsappQueued,
                'cheque' => $cheque,
                'message' => $targetCanon === 'bounced'
                    ? "تم تسجيل ارتداد الشيك رقم ({$resolvedCheckNo}) وعكس القيد المحاسبي ({$detJvNo}) وتنبيه الذمم والائتمان بنجاح."
                    : "تم تحديث حالة الشيك رقم ({$resolvedCheckNo}) إلى [{$targetAr}] بنجاح."
            ];
            return ['http' => 200, 'body' => $responseBody];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            return ['http' => 500, 'body' => ['success' => false, 'error' => 'فشل تنفيذ حركة الشيك: ' . $e->getMessage()]];
        }
    }
}

// HTTP entrypoint (skipped only if explicitly included as a library with CHEQUE_LIFECYCLE_LIB_ONLY)
if (!defined('CHEQUE_LIFECYCLE_LIB_ONLY') && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    $rawBody = file_get_contents('php://input');
    $jsonBody = is_string($rawBody) && $rawBody !== '' ? (json_decode($rawBody, true) ?: []) : [];
    $input = array_merge($_GET, $_POST, is_array($jsonBody) ? $jsonBody : []);

    $tenantId = (int)resolveCurrentTenantId($pdo, $input);
    if ($tenantId <= 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized: tenant authentication required'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $action = strtolower(trim((string)($input['action'] ?? ($_SERVER['REQUEST_METHOD'] === 'GET' ? 'list' : 'transition'))));
    $actor = cl_resolve_actor($pdo, $tenantId, $input);

    if ($action === 'list') {
        $st = $pdo->prepare("SELECT id, frontend_id, data, updated_at FROM checks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 1000");
        $st->execute([$tenantId]);
        $items = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $d = json_decode((string)$r['data'], true);
            if (!is_array($d) || !empty($d['deleted'])) continue;
            $d['_dbId'] = (int)$r['id'];
            if (empty($d['id']) && !empty($r['frontend_id'])) $d['id'] = $r['frontend_id'];
            $items[] = $d;
        }
        echo json_encode(['success' => true, 'tenant_id' => $tenantId, 'count' => count($items), 'checks' => $items], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'transition') {
        $res = processChequeLifecycleTransition($pdo, $tenantId, $input, $actor);
        http_response_code((int)$res['http']);
        echo json_encode($res['body'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Unsupported action: ' . $action], JSON_UNESCAPED_UNICODE);
    exit;
}
