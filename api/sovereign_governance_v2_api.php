<?php
/**
 * AL-SAYTARA ERP 2027 — Wave 2 Sovereign Zero-Trust Governance API
 * ═══════════════════════════════════════════════════════════════════════════
 * 1. WebAuthn Biometric Approval Engine (FaceID / Fingerprint / Passkey)
 *    - Single-use 32-byte CSPRNG challenges (120s TTL, strict anti-replay)
 *    - Monotonic authenticator sign_count clone detection
 *    - Short-lived HMAC-SHA256 approval tokens (60s TTL) + SHA-256 chain seal
 * 2. 5-Layer AI Anomaly Radar & Cryptographic Hash-Chain Verification
 *    - Chain integrity audit (prev_hash -> seal_hash)
 *    - Post-print void/delete detection
 *    - Repeated blind-count shrinkage per actor
 *    - Off-hours high-value activity detection
 *    - Statistical Z-score spike detector + instant Owner WhatsApp escalation
 * Strictly multi-tenant isolated by `tenant_id` (Zero cross-tenant leakage).
 */
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';

if (!function_exists('sgv2B64UrlEncode')) {
    function sgv2B64UrlEncode(string $bin): string {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }
    function sgv2B64UrlDecode(string $str): string {
        $pad = strlen($str) % 4;
        if ($pad > 0) $str .= str_repeat('=', 4 - $pad);
        $dec = base64_decode(strtr($str, '-_', '+/'), true);
        return $dec === false ? '' : $dec;
    }
    function sgv2TokenSecret(): string {
        $env = (string)(getenv('MAGAIES_APPROVAL_SECRET') ?: getenv('APP_KEY') ?: '');
        if ($env !== '') return hash('sha256', 'SGV2_TOKEN_KEY|' . $env);
        return hash('sha256', 'SGV2_TOKEN_KEY|' . __FILE__ . '|' . php_uname('n'));
    }
    function sgv2IssueApprovalToken(int $tid, string $actionCode, string $seal, int $ttlSec = 60): string {
        $exp = time() + max(15, min(300, $ttlSec));
        $payload = $tid . '|' . preg_replace('/[^a-zA-Z0-9_:-]/', '', $actionCode) . '|' . $exp . '|' . $seal;
        $sig = hash_hmac('sha256', $payload, sgv2TokenSecret());
        return sgv2B64UrlEncode($payload . '|' . $sig);
    }
    function sgv2VerifyApprovalToken(string $token, int $expectedTid, string $expectedAction = ''): array {
        $raw = sgv2B64UrlDecode($token);
        $parts = explode('|', $raw);
        if (count($parts) !== 5) return ['valid' => false, 'reason' => 'malformed_token'];
        [$tidStr, $act, $expStr, $seal, $sig] = $parts;
        if ((int)$tidStr !== $expectedTid) return ['valid' => false, 'reason' => 'tenant_mismatch'];
        if ($expectedAction !== '' && $act !== $expectedAction) return ['valid' => false, 'reason' => 'action_mismatch'];
        if ((int)$expStr < time()) return ['valid' => false, 'reason' => 'expired'];
        $payload = $tidStr . '|' . $act . '|' . $expStr . '|' . $seal;
        $expectedSig = hash_hmac('sha256', $payload, sgv2TokenSecret());
        if (!hash_equals($expectedSig, $sig)) return ['valid' => false, 'reason' => 'invalid_signature'];
        return ['valid' => true, 'action_code' => $act, 'seal' => $seal, 'expires_at' => (int)$expStr];
    }
    function sgv2ParseAuthDataFlagsAndCounter(string $authDataBin): array {
        if (strlen($authDataBin) < 37) {
            return ['valid_len' => false, 'up' => false, 'uv' => false, 'sign_count' => 0, 'rp_id_hash' => ''];
        }
        $rpIdHash = substr($authDataBin, 0, 32);
        $flags = ord($authDataBin[32]);
        $up = ($flags & 0x01) !== 0;
        $uv = ($flags & 0x04) !== 0;
        $cntArr = unpack('Ncnt', substr($authDataBin, 33, 4));
        $signCount = isset($cntArr['cnt']) ? (int)$cntArr['cnt'] : 0;
        return ['valid_len' => true, 'up' => $up, 'uv' => $uv, 'sign_count' => $signCount, 'rp_id_hash' => $rpIdHash];
    }

    function sgv2SpkiToPem(string $spkiB64Url): string {
        $der = sgv2B64UrlDecode(trim($spkiB64Url));
        if ($der === '') return '';
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    function sgv2VerifyWebAuthnSignature(string $spkiB64Url, string $authDataBin, string $clientDataRaw, string $sigBin): array {
        if ($spkiB64Url === '' || $authDataBin === '' || $clientDataRaw === '' || $sigBin === '') {
            return ['ok' => false, 'reason' => 'missing_crypto_material'];
        }
        if (!function_exists('openssl_verify') || !function_exists('openssl_pkey_get_public')) {
            return ['ok' => false, 'reason' => 'openssl_unavailable'];
        }
        $pem = sgv2SpkiToPem($spkiB64Url);
        $pub = @openssl_pkey_get_public($pem);
        if (!$pub) {
            return ['ok' => false, 'reason' => 'invalid_public_key_spki'];
        }
        $signedData = $authDataBin . hash('sha256', $clientDataRaw, true);
        $res = @openssl_verify($signedData, $sigBin, $pub, OPENSSL_ALGO_SHA256);
        return ['ok' => ($res === 1), 'reason' => ($res === 1 ? 'verified' : 'invalid_signature')];
    }
    function sgv2ComputeAnomalyMetrics(array $events, array $chainIntegrity): array {
        $findings = [];
        // 1. Cryptographic Hash-Chain Integrity
        if (empty($chainIntegrity['intact'])) {
            $findings[] = [
                'code' => 'hash_chain_tamper',
                'severity' => 'critical',
                'title' => 'كسر في سلسلة الأختام المشفرة SHA-256',
                'detail' => 'تم رصد ' . (int)($chainIntegrity['broken_links'] ?? 1) . ' رابط غير متطابق في سجل الحوكمة الذرية.',
                'actor' => 'النظام',
                'recommended_action' => 'مراجعة فورية لسجل قاعدة البيانات وتغيير صلاحيات الإدارة.'
            ];
        }

        // 2. Post-Print Void / Delete Pattern
        $postPrintVoids = [];
        // 3. Repeated Blind-Count Shrinkage by Actor
        $blindShrinkByActor = [];
        // 4. Off-Hours Financial Activity (23:00 - 06:00)
        $offHoursHigh = [];
        // 5. Statistical Z-score Spike on Amounts of critical/override/discount/refund events
        $overrideAmounts = [];
        $overrideRows = [];

        foreach ($events as $ev) {
            $etype = strtolower((string)($ev['event_type'] ?? ''));
            $det = (string)($ev['details'] ?? '');
            $actor = trim((string)($ev['actor_name'] ?? 'غير معروف')) ?: 'غير معروف';
            $amt = (float)($ev['amount_sdg'] ?? 0);
            $tsStr = (string)($ev['created_at'] ?? '');
            $hr = ($tsStr !== '' && strtotime($tsStr) !== false) ? (int)date('G', strtotime($tsStr)) : -1;

            if (preg_match('/void|cancel|delete|reverse|إلغاء|حذف|مرتجع/u', $etype . ' ' . $det) && preg_match('/print|post|مطبوع|بعد الطباعة|مرحّل|فاتورة/u', $etype . ' ' . $det)) {
                $postPrintVoids[] = $ev;
            }
            if (preg_match('/blind|shrink|shortage|variance|جرد|عجز|فقد|فرق/u', $etype . ' ' . $det) && (($ev['severity'] ?? '') !== 'info')) {
                if (!isset($blindShrinkByActor[$actor])) $blindShrinkByActor[$actor] = 0;
                $blindShrinkByActor[$actor]++;
            }
            if ($hr >= 0 && ($hr >= 23 || $hr < 6) && ($amt >= 50000 || ($ev['severity'] ?? '') === 'critical')) {
                $offHoursHigh[] = $ev;
            }
            if ($amt > 0 && preg_match('/discount|override|refund|return|خصم|تجاوز|مرتجع|تحت التكلفة/u', $etype . ' ' . $det)) {
                $overrideAmounts[] = $amt;
                $overrideRows[] = $ev;
            }
        }

        if (count($postPrintVoids) > 0) {
            $first = $postPrintVoids[0];
            $findings[] = [
                'code' => 'void_after_print',
                'severity' => 'critical',
                'title' => 'رصد إلغاء / مرتجع بعد الطباعة أو الترحيل',
                'detail' => 'تم رصد (' . count($postPrintVoids) . ') عملية إلغاء/عكس بعد الطباعة، آخرها بواسطة [' . ($first['actor_name'] ?? 'موظف') . '].',
                'actor' => (string)($first['actor_name'] ?? 'موظف'),
                'count' => count($postPrintVoids),
                'recommended_action' => 'فرض اعتماد البصمة WebAuthn قبل أي إلغاء أو مرتجع.'
            ];
        }

        foreach ($blindShrinkByActor as $actor => $cnt) {
            if ($cnt >= 2) {
                $findings[] = [
                    'code' => 'repeated_blind_variance',
                    'severity' => 'critical',
                    'title' => 'تكرار فروقات جرد أعمى / عجز لنفس الموظف',
                    'detail' => "الموظف [{$actor}] سُجّلت عليه ({$cnt}) حالات فرق/عجز جرد خلال آخر 14 يوماً.",
                    'actor' => $actor,
                    'count' => $cnt,
                    'recommended_action' => 'إجراء جرد مفاجئ ومراجعة صلاحيات المخزن لهذا الموظف.'
                ];
            }
        }

        if (count($offHoursHigh) > 0) {
            $first = $offHoursHigh[0];
            $findings[] = [
                'code' => 'off_hours_activity',
                'severity' => count($offHoursHigh) >= 3 ? 'critical' : 'warn',
                'title' => 'عمليات مالية حرجة خارج ساعات الدوام (11م – 6ص)',
                'detail' => 'تم رصد (' . count($offHoursHigh) . ') عملية ليلية، آخرها بواسطة [' . ($first['actor_name'] ?? 'مستخدم') . '] بقيمة ' . number_format((float)($first['amount_sdg'] ?? 0), 0) . ' ج.س.',
                'actor' => (string)($first['actor_name'] ?? 'مستخدم'),
                'count' => count($offHoursHigh),
                'recommended_action' => 'مراجعة كاميرات/سجل الجلسات وتفعيل قفل الوردية الليلي.'
            ];
        }

        if (count($overrideAmounts) >= 4) {
            $n = count($overrideAmounts);
            $mean = array_sum($overrideAmounts) / $n;
            $var = 0.0;
            foreach ($overrideAmounts as $v) $var += ($v - $mean) * ($v - $mean);
            $std = sqrt($var / $n);
            $spikes = [];
            if ($std > 0) {
                foreach ($overrideRows as $idx => $row) {
                    $z = ($overrideAmounts[$idx] - $mean) / $std;
                    if ($z >= 2.2) {
                        $row['_zscore'] = round($z, 2);
                        $spikes[] = $row;
                    }
                }
            }
            if (count($spikes) > 0) {
                $top = $spikes[0];
                $findings[] = [
                    'code' => 'discount_zscore_spike',
                    'severity' => 'critical',
                    'title' => 'قفزة إحصائية شاذة في الخصومات / التجاوزات (Z-Score ' . $top['_zscore'] . ')',
                    'detail' => 'عملية بقيمة ' . number_format((float)$top['amount_sdg'], 0) . ' ج.س بواسطة [' . ($top['actor_name'] ?? 'موظف') . '] تفوق المتوسط الطبيعي بـ ' . $top['_zscore'] . ' انحراف معياري.',
                    'actor' => (string)($top['actor_name'] ?? 'موظف'),
                    'count' => count($spikes),
                    'recommended_action' => 'التحقق من مستند التجاوز وتفعيل سقف الخصم بالبصمة.'
                ];
            }
        }

        $critCount = 0; $warnCount = 0;
        foreach ($findings as $f) {
            if ($f['severity'] === 'critical') $critCount++;
            elseif ($f['severity'] === 'warn') $warnCount++;
        }
        $riskScore = min(100, ($critCount * 30) + ($warnCount * 12));
        $trustScore = max(0, 100 - $riskScore);

        return [
            'trust_score' => $trustScore,
            'risk_score' => $riskScore,
            'critical_count' => $critCount,
            'warn_count' => $warnCount,
            'scanned_events' => count($events),
            'findings' => $findings
        ];
    }
}

// Allow CLI / test harnesses to include helper functions directly without running HTTP dispatch
if (defined('SGV2_LIB_ONLY') && SGV2_LIB_ONLY) return;

$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (!$pdo) { http_response_code(500); echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE); exit; }

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = ($method === 'POST') ? file_get_contents('php://input') : '';
$jsonBody = (!empty($rawBody)) ? (json_decode($rawBody, true) ?: []) : [];
$action = (string)($_GET['action'] ?? $_POST['action'] ?? $jsonBody['action'] ?? 'status');

$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;
if ($activeTid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE); exit; }
$activeUid = (int)($_SESSION['user_id'] ?? $jsonBody['user_id'] ?? 0);
$actorName = trim((string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? $jsonBody['actor'] ?? 'المدير')) ?: 'المدير';
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }

agEnsureTables($pdo);

// Ensure WebAuthn tables exist (tenant-isolated)
$stStamp = sys_get_temp_dir() . '/magaies_sgv2_tables_v1.stamp';
if (!file_exists($stStamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS magaies_webauthn_credentials (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            user_id INT NOT NULL DEFAULT 0,
            user_label VARCHAR(120) NOT NULL DEFAULT 'المدير',
            credential_id VARCHAR(255) NOT NULL,
            public_key_spki TEXT NULL,
            attestation_digest VARCHAR(64) NOT NULL DEFAULT '',
            device_label VARCHAR(120) NOT NULL DEFAULT 'جوال المدير',
            sign_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            last_used_at DATETIME NULL,
            UNIQUE KEY uq_mwc_tid_cred (tenant_id, credential_id),
            INDEX idx_mwc_tenant (tenant_id, is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS magaies_webauthn_challenges (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            user_id INT NOT NULL DEFAULT 0,
            challenge_b64 VARCHAR(128) NOT NULL,
            purpose ENUM('register','approve') NOT NULL DEFAULT 'approve',
            action_code VARCHAR(64) NOT NULL DEFAULT '',
            amount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_mwch_val (tenant_id, challenge_b64),
            INDEX idx_mwch_exp (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stStamp, (string)time());
    } catch (Throwable $e) {}
}

$rpHost = preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? 'elsajana.com'));
if ($rpHost === '' || filter_var($rpHost, FILTER_VALIDATE_IP)) $rpHost = 'localhost';

// ── 1. STATUS ──
if ($action === 'status') {
    $stC = $pdo->prepare("SELECT id, credential_id, device_label, user_label, sign_count, created_at, last_used_at FROM magaies_webauthn_credentials WHERE tenant_id = ? AND is_active = 1 ORDER BY id DESC");
    $stC->execute([$activeTid]);
    $creds = $stC->fetchAll(PDO::FETCH_ASSOC);
    $chain = agVerifyChainIntegrity($pdo, $activeTid);
    echo json_encode([
        'success' => true,
        'tenant_id' => $activeTid,
        'rp_id' => $rpHost,
        'biometric_enrolled' => count($creds) > 0,
        'credentials' => $creds,
        'manager_pin_configured' => agHasManagerPin($pdo, $activeTid),
        'owner_wa_configured' => agGetOwnerAlertPhone($pdo, $activeTid) !== '',
        'chain_integrity' => $chain
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── 2. BIOMETRIC REGISTER OPTIONS ──
if ($action === 'biometric_register_options') {
    $challenge = sgv2B64UrlEncode(random_bytes(32));
    $exp = date('Y-m-d H:i:s', time() + 120);
    @$pdo->exec("DELETE FROM magaies_webauthn_challenges WHERE expires_at < NOW()");
    $pdo->prepare("INSERT INTO magaies_webauthn_challenges (tenant_id, user_id, challenge_b64, purpose, action_code, expires_at) VALUES (?, ?, ?, 'register', 'enroll', ?)")
        ->execute([$activeTid, $activeUid, $challenge, $exp]);

    $stEx = $pdo->prepare("SELECT credential_id FROM magaies_webauthn_credentials WHERE tenant_id = ? AND is_active = 1");
    $stEx->execute([$activeTid]);
    $exclude = array_map(function($id){ return ['type' => 'public-key', 'id' => $id]; }, $stEx->fetchAll(PDO::FETCH_COLUMN));

    echo json_encode([
        'success' => true,
        'options' => [
            'challenge' => $challenge,
            'rp' => ['name' => 'السيطرة ERP — الحوكمة الذرية', 'id' => $rpHost],
            'user' => [
                'id' => sgv2B64UrlEncode('t' . $activeTid . '_u' . $activeUid),
                'name' => 'manager_t' . $activeTid . '@alsaytara.erp',
                'displayName' => $actorName
            ],
            'pubKeyCredParams' => [
                ['type' => 'public-key', 'alg' => -7],
                ['type' => 'public-key', 'alg' => -257]
            ],
            'timeout' => 60000,
            'attestation' => 'none',
            'excludeCredentials' => $exclude,
            'authenticatorSelection' => [
                'authenticatorAttachment' => 'platform',
                'userVerification' => 'required',
                'residentKey' => 'preferred'
            ]
        ]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── 3. BIOMETRIC REGISTER VERIFY ──
if ($action === 'biometric_register_verify') {
    $credId = trim((string)($jsonBody['credential_id'] ?? ''));
    $clientDataB64 = trim((string)($jsonBody['client_data_json'] ?? ''));
    $attObjB64 = trim((string)($jsonBody['attestation_object'] ?? ''));
    $pubKeySpki = trim((string)($jsonBody['public_key_spki'] ?? ''));
    $deviceLabel = mb_substr(trim((string)($jsonBody['device_label'] ?? 'بصمة جهاز المدير')), 0, 110, 'UTF-8');

    if ($credId === '' || $clientDataB64 === '') {
        echo json_encode(['success' => false, 'error' => 'بيانات تسجيل البصمة غير مكتملة'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $clientData = json_decode(sgv2B64UrlDecode($clientDataB64), true);
    if (!is_array($clientData) || ($clientData['type'] ?? '') !== 'webauthn.create') {
        echo json_encode(['success' => false, 'error' => 'نوع توثيق WebAuthn غير صالح للتسجيل'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $chVal = (string)($clientData['challenge'] ?? '');
    $stCh = $pdo->prepare("SELECT id FROM magaies_webauthn_challenges WHERE tenant_id = ? AND challenge_b64 = ? AND purpose = 'register' AND used_at IS NULL AND expires_at >= NOW() LIMIT 1");
    $stCh->execute([$activeTid, $chVal]);
    $chId = (int)$stCh->fetchColumn();
    if ($chId <= 0) {
        echo json_encode(['success' => false, 'error' => 'تحدي الأمان منتهي الصلاحية أو مستخدم مسبقاً'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo->prepare("UPDATE magaies_webauthn_challenges SET used_at = NOW() WHERE id = ?")->execute([$chId]);
    $attDigest = hash('sha256', $attObjB64 !== '' ? $attObjB64 : $credId);

    $pdo->prepare("INSERT INTO magaies_webauthn_credentials (tenant_id, user_id, user_label, credential_id, public_key_spki, attestation_digest, device_label, sign_count, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1) ON DUPLICATE KEY UPDATE is_active = 1, device_label = VALUES(device_label), attestation_digest = VALUES(attestation_digest)")
        ->execute([$activeTid, $activeUid, $actorName, $credId, $pubKeySpki, $attDigest, $deviceLabel]);

    $seal = agSealEvent($pdo, $activeTid, 'governance', 'biometric_enrolled', 'warn', $actorName, "🔐 تسجيل بصمة حيوية WebAuthn جديدة ({$deviceLabel}) لاعتماد العمليات الحرجة", 0);
    echo json_encode(['success' => true, 'credential_id' => $credId, 'device_label' => $deviceLabel, 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── 4. BIOMETRIC REVOKE ──
if ($action === 'biometric_revoke') {
    $id = (int)($jsonBody['id'] ?? 0);
    if ($id <= 0) { echo json_encode(['success' => false, 'error' => 'معرّف البصمة غير صالح'], JSON_UNESCAPED_UNICODE); exit; }
    $pdo->prepare("UPDATE magaies_webauthn_credentials SET is_active = 0 WHERE id = ? AND tenant_id = ?")->execute([$id, $activeTid]);
    $seal = agSealEvent($pdo, $activeTid, 'governance', 'biometric_revoked', 'warn', $actorName, "🚫 إلغاء تفعيل بصمة حيوية مسجلة (#{$id})", 0);
    echo json_encode(['success' => true, 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── 5. BIOMETRIC AUTH OPTIONS (FOR CRITICAL ACTION APPROVAL) ──
if ($action === 'biometric_auth_options') {
    $actionCode = preg_replace('/[^a-zA-Z0-9_:-]/', '', (string)($jsonBody['action_code'] ?? $_GET['action_code'] ?? 'critical_approval')) ?: 'critical_approval';
    $amountSdg = (float)($jsonBody['amount_sdg'] ?? 0);

    $stC = $pdo->prepare("SELECT credential_id FROM magaies_webauthn_credentials WHERE tenant_id = ? AND is_active = 1");
    $stC->execute([$activeTid]);
    $credIds = $stC->fetchAll(PDO::FETCH_COLUMN);
    if (empty($credIds)) {
        echo json_encode(['success' => false, 'enrolled' => false, 'error' => 'لا توجد بصمة مسجلة لهذه المنشأة بعد'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $challenge = sgv2B64UrlEncode(random_bytes(32));
    $exp = date('Y-m-d H:i:s', time() + 120);
    $pdo->prepare("INSERT INTO magaies_webauthn_challenges (tenant_id, user_id, challenge_b64, purpose, action_code, amount_sdg, expires_at) VALUES (?, ?, ?, 'approve', ?, ?, ?)")
        ->execute([$activeTid, $activeUid, $challenge, $actionCode, round($amountSdg, 2), $exp]);

    echo json_encode([
        'success' => true,
        'enrolled' => true,
        'options' => [
            'challenge' => $challenge,
            'rpId' => $rpHost,
            'timeout' => 60000,
            'userVerification' => 'required',
            'allowCredentials' => array_map(function($id){ return ['type' => 'public-key', 'id' => $id]; }, $credIds)
        ]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── 6. BIOMETRIC AUTH VERIFY -> ISSUES 60s SIGNED HMAC APPROVAL TOKEN + SEALS CHAIN ──
if ($action === 'biometric_auth_verify') {
    $credId = trim((string)($jsonBody['credential_id'] ?? ''));
    $clientDataB64 = trim((string)($jsonBody['client_data_json'] ?? ''));
    $authDataB64 = trim((string)($jsonBody['authenticator_data'] ?? ''));
    $sigB64 = trim((string)($jsonBody['signature'] ?? ''));
    $summary = mb_substr(trim((string)($jsonBody['summary'] ?? 'اعتماد عملية حساسة بالبصمة')), 0, 260, 'UTF-8');

    if ($credId === '' || $clientDataB64 === '' || $authDataB64 === '' || $sigB64 === '') {
        echo json_encode(['success' => false, 'error' => 'بيانات التحقق بالبصمة غير مكتملة'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $clientDataRaw = sgv2B64UrlDecode($clientDataB64);
    $clientData = json_decode($clientDataRaw, true);
    if (!is_array($clientData) || ($clientData['type'] ?? '') !== 'webauthn.get') {
        echo json_encode(['success' => false, 'error' => 'طلب توثيق WebAuthn غير صالح'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $clientOrigin = (string)($clientData['origin'] ?? '');
    $originHost = $clientOrigin !== '' ? (string)(parse_url($clientOrigin, PHP_URL_HOST) ?: '') : '';
    if ($originHost === '' || strcasecmp($originHost, $rpHost) !== 0) {
        echo json_encode(['success' => false, 'error' => '🚨 تم رفض التوقيع: نطاق المصدر (Origin) غير مطابق للخادم'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $chVal = (string)($clientData['challenge'] ?? '');
    $stCh = $pdo->prepare("SELECT id, action_code, amount_sdg FROM magaies_webauthn_challenges WHERE tenant_id = ? AND challenge_b64 = ? AND purpose = 'approve' AND used_at IS NULL AND expires_at >= NOW() LIMIT 1");
    $stCh->execute([$activeTid, $chVal]);
    $chRow = $stCh->fetch(PDO::FETCH_ASSOC);
    if (!$chRow) {
        echo json_encode(['success' => false, 'error' => 'انتهت صلاحية جلسة البصمة أو استُخدمت مسبقاً'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    // Single-use anti-replay lock immediately
    $pdo->prepare("UPDATE magaies_webauthn_challenges SET used_at = NOW() WHERE id = ?")->execute([$chRow['id']]);

    $stCred = $pdo->prepare("SELECT id, device_label, sign_count, public_key_spki FROM magaies_webauthn_credentials WHERE tenant_id = ? AND credential_id = ? AND is_active = 1 LIMIT 1");
    $stCred->execute([$activeTid, $credId]);
    $cred = $stCred->fetch(PDO::FETCH_ASSOC);
    if (!$cred) {
        echo json_encode(['success' => false, 'error' => 'البصمة غير مسجلة أو غير مصرح بها لهذه المنشأة'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $authDataBin = sgv2B64UrlDecode($authDataB64);
    $parsedAuth = sgv2ParseAuthDataFlagsAndCounter($authDataBin);
    if (!$parsedAuth['valid_len'] || !$parsedAuth['up'] || !$parsedAuth['uv']) {
        echo json_encode(['success' => false, 'error' => '🛡️ يلزم التحقق الحيوي الفعلي (FaceID / Fingerprint UV) لإتمام الاعتماد'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $expectedRpHash = hash('sha256', $rpHost, true);
    if (!hash_equals($expectedRpHash, (string)$parsedAuth['rp_id_hash'])) {
        echo json_encode(['success' => false, 'error' => '🚨 فشل تطابق بصمة النطاق (rpIdHash Mismatch)'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $sigBin = sgv2B64UrlDecode($sigB64);
    $cryptoChk = sgv2VerifyWebAuthnSignature((string)($cred['public_key_spki'] ?? ''), $authDataBin, $clientDataRaw, $sigBin);
    if (empty($cryptoChk['ok'])) {
        $seal = agSealEvent($pdo, $activeTid, 'governance', 'biometric_invalid_signature', 'critical', $actorName, "🚨 محاولة توقيع بيومتري بتوقيع تشفيري غير صالح ({$cryptoChk['reason']})", (float)$chRow['amount_sdg']);
        echo json_encode(['success' => false, 'error' => '🚨 تم حظر الاعتماد: فشل التحقق التشفيري من توقيع البصمة (' . $cryptoChk['reason'] . ')', 'seal' => $seal], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $prevCount = (int)$cred['sign_count'];
    $newCount = (int)$parsedAuth['sign_count'];
    if ($prevCount > 0 && $newCount > 0 && $newCount <= $prevCount) {
        $seal = agSealEvent($pdo, $activeTid, 'governance', 'biometric_clone_suspected', 'critical', $actorName, "🚨 اشتباه استنساخ مفتاح بصمة (SignCount تراجع: {$newCount} <= {$prevCount})", (float)$chRow['amount_sdg']);
        echo json_encode(['success' => false, 'error' => '🚨 تم حظر التوقيع لاشتباه تلاعب بعدّاد البصمة!', 'seal' => $seal], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo->prepare("UPDATE magaies_webauthn_credentials SET sign_count = ?, last_used_at = NOW() WHERE id = ?")->execute([max($prevCount, $newCount), $cred['id']]);
    $seal = agSealEvent($pdo, $activeTid, 'governance', 'biometric_approved', 'info', $actorName, "✅ اعتماد بالبصمة ({$cred['device_label']}): [{$chRow['action_code']}] {$summary}", (float)$chRow['amount_sdg']);
    $token = sgv2IssueApprovalToken($activeTid, (string)$chRow['action_code'], $seal, 60);

    echo json_encode([
        'success' => true,
        'approved' => true,
        'method' => 'webauthn',
        'action_code' => $chRow['action_code'],
        'approval_token' => $token,
        'seal' => $seal,
        'device_label' => $cred['device_label']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── 7. VERIFY APPROVAL TOKEN OR PIN FALLBACK ──
if ($action === 'verify_approval') {
    $token = trim((string)($jsonBody['approval_token'] ?? ''));
    $actionCode = trim((string)($jsonBody['action_code'] ?? ''));
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    $summary = mb_substr(trim((string)($jsonBody['summary'] ?? 'اعتماد عملية حساسة')), 0, 260, 'UTF-8');
    $amountSdg = (float)($jsonBody['amount_sdg'] ?? 0);

    if ($token !== '') {
        $chk = sgv2VerifyApprovalToken($token, $activeTid, $actionCode);
        echo json_encode(['success' => !empty($chk['valid']), 'approved' => !empty($chk['valid']), 'method' => 'webauthn', 'details' => $chk], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($pin !== '') {
        $pChk = agVerifyManagerPin($pdo, $activeTid, $pin);
        if (!empty($pChk['valid'])) {
            $seal = agSealEvent($pdo, $activeTid, 'governance', 'pin_approved', 'info', $actorName, "🔐 اعتماد برمز المدير السري: [{$actionCode}] {$summary}", $amountSdg);
            $newTok = sgv2IssueApprovalToken($activeTid, $actionCode ?: 'critical_approval', $seal, 60);
            echo json_encode(['success' => true, 'approved' => true, 'method' => 'pin', 'approval_token' => $newTok, 'seal' => $seal], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode(['success' => false, 'approved' => false, 'error' => 'رمز المدير السري غير صحيح'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['success' => false, 'approved' => false, 'error' => 'يلزم اعتماد بالبصمة أو رمز المدير'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── 8. 5-LAYER AI ANOMALY RADAR + CRYPTOGRAPHIC HASH-CHAIN SCAN ──
if ($action === 'anomaly_radar_scan') {
    $days = max(1, min(90, (int)($_GET['days'] ?? $jsonBody['days'] ?? 14)));
    $escalateWa = !empty($_GET['escalate_wa']) || !empty($jsonBody['escalate_wa']);
    $chain = agVerifyChainIntegrity($pdo, $activeTid);

    $stEv = $pdo->prepare("SELECT id, module_name, event_type, severity, actor_name, amount_sdg, details, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY) ORDER BY id DESC LIMIT 1000");
    $stEv->execute([$activeTid, $days]);
    $events = $stEv->fetchAll(PDO::FETCH_ASSOC);

    $analysis = sgv2ComputeAnomalyMetrics($events, $chain);
    $waEscalated = false;
    $radarSeal = '';

    if ($escalateWa && $analysis['critical_count'] > 0) {
        $topTitles = array_map(function($f){ return $f['title']; }, array_slice($analysis['findings'], 0, 3));
        $msg = '📡 رادار الشذوذ AI رصد (' . $analysis['critical_count'] . ') إنذار حرج: ' . implode(' | ', $topTitles);
        $radarSeal = agSealEvent($pdo, $activeTid, 'governance', 'ai_anomaly_radar_alert', 'critical', 'رادار الشذوذ AI', $msg, 0);
        $waEscalated = true;
    }

    echo json_encode([
        'success' => true,
        'tenant_id' => $activeTid,
        'window_days' => $days,
        'chain_integrity' => $chain,
        'radar' => $analysis,
        'wa_escalated' => $waEscalated,
        'radar_seal' => $radarSeal
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف في محرك الحوكمة السيادية V2'], JSON_UNESCAPED_UNICODE);
