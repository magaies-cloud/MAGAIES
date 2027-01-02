<?php
// MAGAIEES ERP 2027 - Unified Atomic, Preventive, Deterministic & AI Governance Shield (Zero-Error 5-Suite Core)
if (!function_exists('agEnsureTables')) {
    function agEnsureTables($pdo) {
        static $done = false;
        if ($done || !$pdo) return;
        if ($pdo->inTransaction()) return; // CRITICAL: Never run MySQL DDL inside an active transaction
        $done = true;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS magaies_atomic_gov_chain (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT NOT NULL,
                module_name VARCHAR(32) NOT NULL,
                event_type VARCHAR(48) NOT NULL,
                severity ENUM('info','warn','critical') NOT NULL DEFAULT 'info',
                actor_name VARCHAR(120) NOT NULL DEFAULT 'النظام',
                amount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                details VARCHAR(450) NOT NULL,
                prev_hash VARCHAR(64) NOT NULL DEFAULT 'GENESIS',
                seal_hash VARCHAR(64) NOT NULL,
                wa_dispatched TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_agc_tenant (tenant_id, module_name, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $pdo->exec("CREATE TABLE IF NOT EXISTS magaies_idempotency_keys (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT NOT NULL,
                module_name VARCHAR(32) NOT NULL,
                tx_uuid VARCHAR(80) NOT NULL,
                response_json MEDIUMTEXT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_mik_tx (tenant_id, module_name, tx_uuid)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Throwable $e) {}
    }

    function agIsDryRunMode(?PDO $pdo = null, int $tid = 0): bool {
        if ((string)(getenv('MAGAIEES_DRY_RUN') ?: '') === '1') return true;
        if (!empty($_SERVER['HTTP_X_DRY_RUN']) && $_SERVER['HTTP_X_DRY_RUN'] === '1') return true;
        if ($pdo && $tid > 0) {
            try {
                $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN ('sim_dry_run', ?) LIMIT 2");
                $st->execute(["tenant_{$tid}_dry_run"]);
                while ($v = $st->fetchColumn()) {
                    if ((string)$v === '1' || strtolower((string)$v) === 'true') return true;
                }
            } catch (Throwable $e) {}
        }
        return false;
    }

    function agVerifyDoubleEntryStrict(array $lines, float $tolerance = 0.005): array {
        $dr = 0.0;
        $cr = 0.0;
        foreach ($lines as $ln) {
            $dr += round((float)($ln['debit'] ?? 0), 4);
            $cr += round((float)($ln['credit'] ?? 0), 4);
        }
        $diff = round(abs($dr - $cr), 4);
        return [
            'balanced' => ($diff <= $tolerance),
            'debit' => round($dr, 2),
            'credit' => round($cr, 2),
            'diff' => $diff
        ];
    }

    function agCheckIdempotency($pdo, $tid, $module, $txUuid) {
        $txUuid = preg_replace('/[^A-Za-z0-9\-_]/', '', (string)$txUuid);
        if ($txUuid === '' || !$pdo) return null;
        agEnsureTables($pdo);
        try {
            $st = $pdo->prepare("SELECT response_json FROM magaies_idempotency_keys WHERE tenant_id = ? AND module_name = ? AND tx_uuid = ? LIMIT 1");
            $st->execute([$tid, $module, $txUuid]);
            $raw = $st->fetchColumn();
            if ($raw) {
                $dec = json_decode((string)$raw, true);
                if (is_array($dec)) { $dec['idempotent_replay'] = true; return $dec; }
            }
        } catch (Throwable $e) {}
        return null;
    }

    function agSaveIdempotency($pdo, $tid, $module, $txUuid, $respArr) {
        $txUuid = preg_replace('/[^A-Za-z0-9\-_]/', '', (string)$txUuid);
        if ($txUuid === '' || !$pdo) return;
        agEnsureTables($pdo);
        try {
            $pdo->prepare("INSERT IGNORE INTO magaies_idempotency_keys (tenant_id, module_name, tx_uuid, response_json) VALUES (?, ?, ?, ?)")
                ->execute([$tid, $module, $txUuid, json_encode($respArr, JSON_UNESCAPED_UNICODE)]);
        } catch (Throwable $e) {}
    }

    function agGetOwnerAlertPhone($pdo, $tid) {
        try {
            $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $st->execute(['tenant_' . $tid . '_gov_owner_wa']);
            $v = preg_replace('/[^\d]/', '', (string)$st->fetchColumn());
            if (strlen($v) >= 9) return $v;
            $stT = $pdo->prepare("SELECT owner_phone FROM tenants WHERE id = ? LIMIT 1");
            $stT->execute([$tid]);
            $v2 = preg_replace('/[^\d]/', '', (string)$stT->fetchColumn());
            return strlen($v2) >= 9 ? $v2 : '';
        } catch (Throwable $e) { return ''; }
    }

    function agDispatchOwnerWhatsApp($pdo, $tid, $module, $eventType, $actor, $details, $amount, $seal) {
        // Sovereign Pillar 4: strict Dry-Run protection (zero external WhatsApp dispatch during simulations)
        if (agIsDryRunMode($pdo, (int)$tid)) return false;
        $phone = agGetOwnerAlertPhone($pdo, $tid);
        if ($phone === '') return false;
        $curSym = 'ج.س';
        $curDec = 2;
        if (!function_exists('mgGetTenantDualCurrency') && file_exists(__DIR__ . '/sovereign_dual_currency_api.php')) {
            @require_once __DIR__ . '/sovereign_dual_currency_api.php';
        }
        if (function_exists('mgGetTenantDualCurrency')) {
            $dc = mgGetTenantDualCurrency($pdo, (int)$tid);
            if (!empty($dc['primary']['symbol'])) $curSym = (string)$dc['primary']['symbol'];
            if (isset($dc['primary']['decimals'])) $curDec = (int)$dc['primary']['decimals'];
        }
        $modLabels = ['cashier' => 'كاشير POS', 'store' => 'طلب — المتجر الأونلاين الذري', 'takeed' => 'تأكيد', 'makhzani' => 'مخزني والمندوب', 'vansales' => 'المخزن المتحرك (الشاحنة)', 'procurement' => 'الدرع الذكي للمشتريات', 'pricing' => 'درع التسعير الذكي', 'fleet' => 'أسطولي الذكي (الأسطول والوقود)', 'pdc' => 'درع الشيكات والكمبيالات', 'jv' => 'ميزان الشراكات والحاويات', 'labor' => 'أجور العمال (المقاولات والورش)', 'projects' => 'مشاريعي (المقاولات والعمارات)', 'mfg' => 'مصنعي (التصنيع والخلطات والتقطيع)', 'rentals' => 'إيجاراتي (الأملاك والمعدات)', 'zakat' => 'زكاتي (الزكاة وتطهير الأموال)', 'schedule' => 'مواعيدي (الحوكمة الزمنية والوثائق)', 'crm' => 'عملائي (العلاقات ومتابعة التجارة)', 'bookings' => 'حجوزاتي (الحجوزات والخدمات)', 'masroofy' => 'مصروفي', 'siyolaty' => 'سيولتي', 'governance' => 'غرفة الحوكمة'];
        $mLbl = $modLabels[$module] ?? $module;
        $msg = "🚨 *إنذار حوكمة ذرية فوري — السيطرة ERP*\n"
             . "📌 الوحدة: *{$mLbl}*\n"
             . "👤 المنفذ: {$actor}\n"
             . "⚠️ التفاصيل: {$details}\n"
             . ($amount > 0 ? "💰 المبلغ: " . number_format((float)$amount, $curDec) . " {$curSym}\n" : "")
             . "⛓️ الختم المشفر: `#{$seal}`\n"
             . "🕒 الوقت: " . date('Y-m-d H:i:s');
        if (!function_exists('curl_init')) return false;
        $ch = @curl_init('http://127.0.0.1:3001/send-message');
        if (!$ch) return false;
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['tenantId' => (string)$tid, 'to' => $phone, 'message' => $msg], JSON_UNESCAPED_UNICODE),
            CURLOPT_CONNECTTIMEOUT_MS => 350, CURLOPT_TIMEOUT_MS => 800
        ]);
        $resp = @curl_exec($ch);
        $code = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
        @curl_close($ch);
        return ($resp !== false && $code >= 200 && $code < 300);
    }

    function agSealEvent($pdo, $tid, $module, $eventType, $severity, $actor, $details, $amount = 0.0) {
        if (!$pdo) return '';
        agEnsureTables($pdo);
        $started = false;
        try {
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $started = true;
            }
            // Row-level FOR UPDATE prevents concurrent mobile writes from forking the hash chain
            $stP = $pdo->prepare("SELECT seal_hash FROM magaies_atomic_gov_chain WHERE tenant_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $stP->execute([$tid]);
            $prev = (string)($stP->fetchColumn() ?: 'GENESIS');
            $sev = in_array($severity, ['info', 'warn', 'critical'], true) ? $severity : 'info';
            $detStr = is_array($details) ? json_encode($details, JSON_UNESCAPED_UNICODE) : (string)$details;
            $cleanDet = mb_substr($detStr, 0, 440, 'UTF-8');
            $seal = strtoupper(substr(hash('sha256', $tid . '|' . $prev . '|' . $module . '|' . $eventType . '|' . round((float)$amount, 2) . '|' . $cleanDet), 0, 20));
            $pdo->prepare("INSERT INTO magaies_atomic_gov_chain (tenant_id, module_name, event_type, severity, actor_name, amount_sdg, details, prev_hash, seal_hash, wa_dispatched) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)")
                ->execute([$tid, $module, $eventType, $sev, $actor ?: 'النظام', round((float)$amount, 2), $cleanDet, $prev, $seal]);
            $insertedId = (int)$pdo->lastInsertId();
            if ($started && $pdo->inTransaction()) {
                $pdo->commit();
                $started = false;
            }
            // ⚡ Notify Unified Real-Time Sync Core so Laptop & Desktop-on-Mobile screens immediately reflect Mobile Engine commits
            if (!$pdo->inTransaction() && file_exists(__DIR__ . '/sovereign_realtime_sync_core.php')) {
                try {
                    require_once __DIR__ . '/sovereign_realtime_sync_core.php';
                    if (function_exists('mgRtPublishMutation')) {
                        mgRtPublishMutation($pdo, (int)$tid, (string)$module, (string)$eventType, 'seal', 'mobile_engine', (string)($actor ?: 'النظام'));
                    }
                } catch (Throwable $rtSealErr) {}
            }
            // Dispatch critical WhatsApp alert AFTER committing DB lock so mobile writes never stall under lock
            if ($sev === 'critical') {
                $waSent = agDispatchOwnerWhatsApp($pdo, $tid, $module, $eventType, $actor ?: 'النظام', $cleanDet, $amount, $seal) ? 1 : 0;
                if ($waSent && $insertedId > 0) {
                    @$pdo->prepare("UPDATE magaies_atomic_gov_chain SET wa_dispatched = 1 WHERE id = ?")->execute([$insertedId]);
                }
            }
            return $seal;
        } catch (Throwable $e) {
            if ($started && $pdo->inTransaction()) {
                @$pdo->rollBack();
            }
            return '';
        }
    }

    function agRunAtomic($pdo, callable $fn) {
        $started = !$pdo->inTransaction();
        if ($started) $pdo->beginTransaction();
        try {
            $res = $fn();
            if ($started && $pdo->inTransaction()) $pdo->commit();
            return $res;
        } catch (Throwable $e) {
            if ($started && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    function agHasManagerPin($pdo, $tid) {
        try {
            $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $st->execute(['tenant_' . $tid . '_gov_mgr_pin_hash']);
            return trim((string)$st->fetchColumn()) !== '';
        } catch (Throwable $e) { return true; }
    }

    function agSetManagerPin($pdo, $tid, $rawPin) {
        $pin = trim((string)$rawPin);
        $hash = ($pin === '') ? '' : hash('sha256', 'MAGAIEES_PIN_2027|' . $tid . '|' . $pin);
        $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
            ->execute(['tenant_' . $tid . '_gov_mgr_pin_hash', $hash]);
        return $hash !== '';
    }

    function agVerifyManagerPin($pdo, $tid, $rawPin) {
        try {
            $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $st->execute(['tenant_' . $tid . '_gov_mgr_pin_hash']);
            $stored = trim((string)$st->fetchColumn());
            if ($stored === '') return ['configured' => false, 'valid' => true];
            $calc = hash('sha256', 'MAGAIEES_PIN_2027|' . $tid . '|' . trim((string)$rawPin));
            return ['configured' => true, 'valid' => hash_equals($stored, $calc)];
        } catch (Throwable $e) {
            // FAIL CLOSED: never allow bypass on DB verification failure
            return ['configured' => true, 'valid' => false, 'error' => 'تعذر التحقق من رمز المدير (حماية مغلقة)'];
        }
    }

    function agVerifyManagerAuth($pdo, $tid, $rawPin = '', $bioToken = '', $expectedAction = '') {
        $bioToken = trim((string)$bioToken);
        if ($bioToken !== '') {
            if (!function_exists('sgv2VerifyApprovalToken')) {
                if (!defined('SGV2_LIB_ONLY')) define('SGV2_LIB_ONLY', true);
                @require_once __DIR__ . '/sovereign_governance_v2_api.php';
            }
            if (function_exists('sgv2VerifyApprovalToken')) {
                $chk = sgv2VerifyApprovalToken($bioToken, (int)$tid, (string)$expectedAction);
                if (!empty($chk['valid'])) {
                    return ['configured' => true, 'valid' => true, 'method' => 'webauthn', 'seal' => $chk['seal'] ?? ''];
                }
            }
        }
        $pinRes = agVerifyManagerPin($pdo, $tid, $rawPin);
        $pinRes['method'] = 'pin';
        return $pinRes;
    }

    function agVerifyChainIntegrity($pdo, $tid) {
        agEnsureTables($pdo);
        $st = $pdo->prepare("SELECT id, module_name, event_type, amount_sdg, details, prev_hash, seal_hash FROM magaies_atomic_gov_chain WHERE tenant_id = ? ORDER BY id ASC");
        $st->execute([$tid]);
        $prev = 'GENESIS'; $count = 0; $broken = 0;
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $count++;
            $expected = strtoupper(substr(hash('sha256', $tid . '|' . $prev . '|' . $r['module_name'] . '|' . $r['event_type'] . '|' . round((float)$r['amount_sdg'], 2) . '|' . $r['details']), 0, 20));
            if ($r['prev_hash'] !== $prev || !hash_equals($expected, (string)$r['seal_hash'])) $broken++;
            $prev = (string)$r['seal_hash'];
        }
        return ['checked_blocks' => $count, 'broken_links' => $broken, 'intact' => ($broken === 0)];
    }

    function agGetFreezeState($pdo, $tid) {
        $def = ['active' => false, 'freeze_cash_payouts' => false, 'freeze_deletes_voids' => false, 'freeze_all_writes' => false, 'frozen_user_ids' => [], 'reason' => '', 'activated_by' => '', 'seal_hash' => '', 'activated_at' => null];
        if (!$pdo || (int)$tid <= 0) return $def;
        try {
            $st = $pdo->prepare("SELECT * FROM magaies_panic_freeze_state WHERE tenant_id = ? LIMIT 1");
            $st->execute([(int)$tid]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if (!$r) return $def;
            $uids = json_decode((string)($r['frozen_user_ids_json'] ?? '[]'), true);
            if (!is_array($uids)) $uids = [];
            $fCash = !empty($r['freeze_cash_payouts']);
            $fDel = !empty($r['freeze_deletes_voids']);
            $fAll = !empty($r['freeze_all_writes']);
            return [
                'active' => ($fCash || $fDel || $fAll || count($uids) > 0),
                'freeze_cash_payouts' => $fCash,
                'freeze_deletes_voids' => $fDel,
                'freeze_all_writes' => $fAll,
                'frozen_user_ids' => array_values(array_map('intval', $uids)),
                'reason' => (string)($r['reason'] ?? ''),
                'activated_by' => (string)($r['activated_by'] ?? ''),
                'seal_hash' => (string)($r['seal_hash'] ?? ''),
                'activated_at' => $r['activated_at'] ?? null
            ];
        } catch (Throwable $e) {
            return $def;
        }
    }

    /**
     * Pillar 3 Atomic Guard: blocks frozen tenant operations or frozen user IDs in <1ms.
     * $opType: 'write' | 'cash_payout' | 'delete_void'
     */
    function agAssertNotFrozen($pdo, $tid, $opType = 'write', $userId = 0, $freezeOverride = null) {
        $st = is_array($freezeOverride) ? $freezeOverride : agGetFreezeState($pdo, $tid);
        if (empty($st['active'])) return ['allowed' => true];
        $uid = (int)$userId;
        if (!empty($st['freeze_all_writes'])) {
            return ['allowed' => false, 'code' => 'PANIC_LOCKDOWN_ALL', 'error' => '🛑 المنشأة في وضع التجميد الطارئ الشامل بأمر المدير! ' . (!empty($st['reason']) ? '(' . $st['reason'] . ')' : '')];
        }
        if ($uid > 0 && in_array($uid, (array)($st['frozen_user_ids'] ?? []), true)) {
            return ['allowed' => false, 'code' => 'PANIC_USER_FROZEN', 'error' => '🛑 تم تجميد صلاحيات هذا المستخدم فورياً بأمر المدير!'];
        }
        if ($opType === 'cash_payout' && !empty($st['freeze_cash_payouts'])) {
            return ['allowed' => false, 'code' => 'PANIC_CASH_FROZEN', 'error' => '🛑 الصرف النقدي والتحويلات مجمّدة حالياً بأمر الطوارئ من المدير!'];
        }
        if ($opType === 'delete_void' && !empty($st['freeze_deletes_voids'])) {
            return ['allowed' => false, 'code' => 'PANIC_DELETE_FROZEN', 'error' => '🛑 عمليات الحذف والإلغاء والعكس مجمّدة حالياً بأمر الطوارئ من المدير!'];
        }
        return ['allowed' => true];
    }

    /**
     * Pillar 3 One-Line Endpoint Guard: enforces active Panic Kill-Switch on POST mutations.
     * Classifies action into cash_payout / delete_void / write and halts with HTTP 423 Locked when blocked.
     */
    function agEnforcePanicLockOnPost($pdo, $tid, $method, $action, $cashActions = [], $deleteActions = [], $exemptActions = [], $userId = 0) {
        if (strtoupper((string)$method) !== 'POST') return true;
        $act = strtolower(trim((string)$action));
        if ($act === '' || in_array($act, $exemptActions, true)) return true;
        $opType = 'write';
        if (in_array($act, $deleteActions, true) || preg_match('/(delete|void|reverse|cancel|remove|purge)/i', $act)) {
            $opType = 'delete_void';
        } elseif (in_array($act, $cashActions, true) || preg_match('/(payout|payment|expense|voucher|transfer|cash|disburse|salary|wage|withdraw|approve_to_erp|bulk_export|add_entry|post_month)/i', $act)) {
            $opType = 'cash_payout';
        }
        $uid = (int)$userId;
        if ($uid <= 0 && isset($_SESSION)) {
            $uid = (int)($_SESSION['mg_user_id'] ?? $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0);
        }
        $chk = agAssertNotFrozen($pdo, (int)$tid, $opType, $uid);
        if (empty($chk['allowed'])) {
            http_response_code(423);
            echo json_encode([
                'success' => false,
                'panic_frozen' => true,
                'code' => $chk['code'] ?? 'PANIC_FROZEN',
                'error' => $chk['error'] ?? '🛑 العملية مجمّدة بأمر الطوارئ من المدير'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // ── Wave-2 Unified Server-Side Governance Chokepoint (applies automatically to all 20 Mobile Engines) ──
        // 1) Server-side RBAC guard on destructive delete/void actions for read-only/viewer roles
        $sessRole = strtolower(trim((string)($_SESSION['user']['role'] ?? $_SESSION['role'] ?? $_SESSION['mg_role'] ?? '')));
        if ($opType === 'delete_void' && in_array($sessRole, ['viewer', 'readonly', 'read_only', 'guest', 'auditor'], true)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'code' => 'RBAC_DELETE_FORBIDDEN',
                'error' => '🚫 صلاحيات حسابك (عرض فقط) لا تسمح بالحذف أو الإلغاء — يلزم اعتماد المدير'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 2) Unified Fiscal Period Lock + Forensic Audit across all 20 Mobile Engines
        if (!function_exists('assertFiscalPeriodOpen') && is_file(__DIR__ . '/erp_governance_lib.php')) {
            @require_once __DIR__ . '/erp_governance_lib.php';
        }
        $rawIn = isset($GLOBALS['rawBody']) && is_string($GLOBALS['rawBody']) ? $GLOBALS['rawBody'] : '';
        $bodyArr = (isset($GLOBALS['jsonBody']) && is_array($GLOBALS['jsonBody']))
            ? $GLOBALS['jsonBody']
            : (($rawIn !== '' ? (json_decode($rawIn, true) ?: []) : $_POST));
        if (is_array($bodyArr) && function_exists('assertFiscalPeriodOpen')) {
            foreach (['date', 'doc_date', 'invoice_date', 'voucher_date', 'tx_date', 'expense_date', 'entry_date'] as $dk) {
                if (!empty($bodyArr[$dk]) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string)$bodyArr[$dk])) {
                    try {
                        assertFiscalPeriodOpen($pdo, (int)$tid, substr((string)$bodyArr[$dk], 0, 10));
                    } catch (Throwable $eFpEng) {
                        http_response_code(423);
                        echo json_encode([
                            'success' => false,
                            'code' => 'FISCAL_PERIOD_LOCKED',
                            'error' => $eFpEng->getMessage()
                        ], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                    break;
                }
            }
        }
        if (function_exists('logForensicAudit')) {
            try {
                $modScript = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'mobile_engine'));
                $actorNm = (string)($_SESSION['user']['username'] ?? $_SESSION['username'] ?? ($uid > 0 ? ('user#' . $uid) : 'mobile_engine'));
                logForensicAudit($pdo, (int)$tid, $actorNm, 'ENGINE_' . strtoupper($act), $modScript, (string)($bodyArr['id'] ?? $bodyArr['doc_no'] ?? $bodyArr['ref'] ?? $act), null, [
                    'opType' => $opType,
                    'date' => is_array($bodyArr) ? ($bodyArr['date'] ?? $bodyArr['doc_date'] ?? null) : null,
                    'amount' => is_array($bodyArr) ? ($bodyArr['amount'] ?? $bodyArr['total'] ?? null) : null
                ]);
            } catch (Throwable $eAudEng) {}
        }
        return true;
    }

    /**
     * Pillar 6 Atomic Four-Eyes Guard (COSO / SOX Maker-Checker):
     * Strictly forbids the maker (creator) from self-approving a sensitive financial document.
     */
    function agEnforceMakerChecker($pdo, $tid, $makerUserId, $checkerUserId, $makerName, $checkerName, $module, $docRef, $amountSdg = 0.0, $ownerBiometricBypass = false) {
        if ($ownerBiometricBypass) {
            return ['allowed' => true, 'bypass' => 'owner_biometric'];
        }
        $mId = (int)$makerUserId;
        $cId = (int)$checkerUserId;
        $mNm = mb_strtolower(trim((string)$makerName), 'UTF-8');
        $cNm = mb_strtolower(trim((string)$checkerName), 'UTF-8');
        $samePerson = ($mId > 0 && $cId > 0 && $mId === $cId) || ($mNm !== '' && $cNm !== '' && $mNm === $cNm);
        if ($samePerson) {
            $seal = '';
            if ($pdo) {
                $seal = agSealEvent($pdo, (int)$tid, (string)$module, 'maker_checker_breach', 'critical', $checkerName ?: 'مستخدم', "⚖️ حظر مخالفة قاعدة العينين (Maker=Checker): حاول [{$checkerName}] اعتماد مستنده الخاص ({$docRef}) ذاتياً!", (float)$amountSdg);
            }
            return [
                'allowed' => false,
                'code' => 'MAKER_CHECKER_VIOLATION',
                'seal' => $seal,
                'error' => "⚖️ مرفوض بقاعدة العينين (فصل الصلاحيات): لا يجوز لمنشئ العملية ({$makerName}) أن يعتمدها أو يلغيها بنفسه — يلزم اعتماد موظف ثانٍ أو بصمة المالك!"
            ];
        }
        return ['allowed' => true];
    }
}
