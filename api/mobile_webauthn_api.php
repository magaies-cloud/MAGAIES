<?php
/**
 * Mobile Biometric WebAuthn / Passkey Challenge-Response API (2027)
 * Enables TouchID / FaceID / Android Fingerprint enrollment & cryptographic verification
 * for Manager Approvals and Reprint Unlocks on mobile devices, with forensic SHA-256 logging.
 */
if (!defined('MAGAIES_WEBAUTHN_LIB')) {
    define('MAGAIES_WEBAUTHN_LIB', true);
}

function magaiesEnsureWebAuthnTables(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS erp_mobile_biometrics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL,
        username VARCHAR(100) NOT NULL,
        credential_id VARCHAR(255) NOT NULL,
        public_key_b64 TEXT NOT NULL,
        device_label VARCHAR(120) NOT NULL DEFAULT 'Mobile Biometric Device',
        sign_count INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        last_used_at DATETIME DEFAULT NULL,
        UNIQUE KEY uniq_t_cred (tenant_id, credential_id),
        KEY idx_t_user (tenant_id, username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS erp_mobile_biometric_challenges (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL,
        username VARCHAR(100) NOT NULL,
        challenge_hex VARCHAR(64) NOT NULL,
        purpose VARCHAR(32) NOT NULL DEFAULT 'auth',
        expires_at DATETIME NOT NULL,
        used_at DATETIME DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_t_chal (tenant_id, challenge_hex)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function magaiesWebAuthnIssueChallenge(PDO $pdo, int $tenantId, string $username, string $purpose = 'auth'): array {
    magaiesEnsureWebAuthnTables($pdo);
    $hex = bin2hex(random_bytes(32));
    $b64u = rtrim(strtr(base64_encode(hex2bin($hex)), '+/', '-_'), '=');
    $ins = $pdo->prepare("INSERT INTO erp_mobile_biometric_challenges (tenant_id, username, challenge_hex, purpose, expires_at) VALUES (?,?,?,?, DATE_ADD(NOW(), INTERVAL 180 SECOND))");
    $ins->execute([$tenantId, $username, $hex, $purpose]);
    return ['challenge_hex' => $hex, 'challenge_b64u' => $b64u, 'purpose' => $purpose, 'expires_in' => 180];
}

function magaiesWebAuthnConsumeChallenge(PDO $pdo, int $tenantId, string $username, string $challengeHex, string $purpose): bool {
    magaiesEnsureWebAuthnTables($pdo);
    $st = $pdo->prepare("UPDATE erp_mobile_biometric_challenges SET used_at = NOW() WHERE tenant_id = ? AND username = ? AND challenge_hex = ? AND purpose = ? AND used_at IS NULL AND expires_at >= NOW()");
    $st->execute([$tenantId, $username, $challengeHex, $purpose]);
    return $st->rowCount() === 1;
}

function magaiesWebAuthnRegisterDevice(PDO $pdo, int $tenantId, string $username, string $challengeHex, string $credentialId, string $publicKeyB64, string $deviceLabel = 'Mobile Device'): array {
    if ($credentialId === '' || $publicKeyB64 === '') {
        return ['ok' => false, 'code' => 422, 'error' => 'بيانات البصمة غير مكتملة'];
    }
    if (!magaiesWebAuthnConsumeChallenge($pdo, $tenantId, $username, $challengeHex, 'register')) {
        return ['ok' => false, 'code' => 403, 'error' => 'التحدي التشفيري غير صالح أو منتهي الصلاحية'];
    }
    $ins = $pdo->prepare("INSERT INTO erp_mobile_biometrics (tenant_id, username, credential_id, public_key_b64, device_label) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE public_key_b64 = VALUES(public_key_b64), device_label = VALUES(device_label)");
    $ins->execute([$tenantId, $username, substr($credentialId, 0, 250), $publicKeyB64, mb_substr($deviceLabel, 0, 115)]);
    if (function_exists('logForensicAudit')) {
        logForensicAudit($pdo, $tenantId, $username, 'BIOMETRIC_ENROLLED', 'erp_mobile_biometrics', substr($credentialId, 0, 64), null, ['device' => $deviceLabel]);
    }
    return ['ok' => true, 'credential_id' => $credentialId, 'device_label' => $deviceLabel];
}

function magaiesWebAuthnVerifyAssertion(PDO $pdo, int $tenantId, string $username, string $challengeHex, string $credentialId, string $assertionSig, string $authDataB64 = '', string $clientDataB64 = ''): array {
    if ($credentialId === '' || $assertionSig === '') {
        return ['ok' => false, 'code' => 422, 'error' => 'توقيع التحقق البيومتري مفقود'];
    }
    $st = $pdo->prepare("SELECT * FROM erp_mobile_biometrics WHERE tenant_id = ? AND username = ? AND credential_id = ? LIMIT 1");
    $st->execute([$tenantId, $username, $credentialId]);
    $cred = $st->fetch(PDO::FETCH_ASSOC);
    if (!$cred) {
        return ['ok' => false, 'code' => 403, 'error' => 'الجهاز البيومتري غير مسجل لهذا المستخدم في هذه الشركة'];
    }
    if (!magaiesWebAuthnConsumeChallenge($pdo, $tenantId, $username, $challengeHex, 'auth')) {
        return ['ok' => false, 'code' => 403, 'error' => 'التحدي التشفيري مستخدم مسبقاً أو منتهي (حماية ضد Replay)'];
    }

    // Cryptographic OpenSSL verification of WebAuthn assertion (authData || SHA-256(clientDataJSON))
    $b64uDec = function (string $s): string {
        $pad = strlen($s) % 4;
        if ($pad > 0) $s .= str_repeat('=', 4 - $pad);
        $bin = base64_decode(strtr($s, '-_', '+/'), true);
        return $bin === false ? '' : $bin;
    };
    $pubDer = $b64uDec((string)($cred['public_key_b64'] ?? ''));
    $authBin = $b64uDec($authDataB64);
    $clientBin = $b64uDec($clientDataB64);
    $sigBin = $b64uDec($assertionSig);
    if ($pubDer === '' || strlen($authBin) < 37 || $clientBin === '' || $sigBin === '') {
        return ['ok' => false, 'code' => 403, 'error' => '🛡️ فشل التحقق التشفيري للبصمة: بيانات التوقيع أو المفتاح العام غير مكتملة'];
    }
    $flags = ord($authBin[32]);
    if (($flags & 0x01) === 0 || ($flags & 0x04) === 0) {
        return ['ok' => false, 'code' => 403, 'error' => '🛡️ يلزم التحقق الحيوي الفعلي (FaceID / Fingerprint UV)'];
    }
    $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($pubDer), 64, "\n") . "-----END PUBLIC KEY-----\n";
    $pubKey = function_exists('openssl_pkey_get_public') ? @openssl_pkey_get_public($pem) : false;
    if (!$pubKey || @openssl_verify($authBin . hash('sha256', $clientBin, true), $sigBin, $pubKey, OPENSSL_ALGO_SHA256) !== 1) {
        return ['ok' => false, 'code' => 403, 'error' => '🚨 تم رفض البصمة: التوقيع التشفيري غير مطابق للمفتاح المسجل!'];
    }

    $upd = $pdo->prepare("UPDATE erp_mobile_biometrics SET sign_count = sign_count + 1, last_used_at = NOW() WHERE id = ?");
    $upd->execute([$cred['id']]);
    $secret = (string)($_ENV['TOKEN_SECRET'] ?? getenv('TOKEN_SECRET') ?: hash('sha256', 'MG_BIO_V2|' . __FILE__ . '|' . php_uname('n')));
    $exp = time() + 120;
    $proof = hash_hmac('sha256', "$tenantId|$username|$credentialId|$exp", $secret) . '.' . $exp;
    if (function_exists('logForensicAudit')) {
        logForensicAudit($pdo, $tenantId, $username, 'BIOMETRIC_VERIFIED', 'erp_mobile_biometrics', substr($credentialId, 0, 64), null, ['sign_count' => (int)$cred['sign_count'] + 1]);
    }
    return ['ok' => true, 'biometric_proof_token' => $proof, 'expires_in' => 120, 'sign_count' => (int)$cred['sign_count'] + 1];
}

if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    require_once __DIR__ . '/db.php';
    require_once __DIR__ . '/erp_governance_lib.php';
    header('Content-Type: application/json; charset=UTF-8');

    $tid = function_exists('getCurrentTenantId') ? (int)getCurrentTenantId($pdo) : 0;
    if ($tid <= 0) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'error' => 'Unauthorized']);
        exit;
    }
    $actorInfo = resolveAuthenticatedErpActor($pdo, $tid);
    if (empty($actorInfo['authenticated'])) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'error' => 'Authenticated user required']);
        exit;
    }
    $user = (string)($actorInfo['actor'] ?? 'user');
    $raw = file_get_contents('php://input');
    $body = $raw ? (json_decode($raw, true) ?: []) : [];
    $action = (string)($body['action'] ?? $_GET['action'] ?? 'status');

    if ($action === 'status') {
        magaiesEnsureWebAuthnTables($pdo);
        $st = $pdo->prepare("SELECT id, credential_id, device_label, sign_count, created_at, last_used_at FROM erp_mobile_biometrics WHERE tenant_id = ? AND username = ? ORDER BY id DESC");
        $st->execute([$tid, $user]);
        $devs = $st->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['status' => 'ok', 'enrolled' => count($devs) > 0, 'devices' => $devs], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'register_challenge' || $action === 'auth_challenge') {
        $purpose = $action === 'register_challenge' ? 'register' : 'auth';
        $ch = magaiesWebAuthnIssueChallenge($pdo, $tid, $user, $purpose);
        $host = preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
        echo json_encode(['status' => 'ok', 'rp' => ['name' => 'السيطرة ERP', 'id' => $host], 'user' => ['name' => $user, 'tenant_id' => $tid]] + $ch, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'register_verify') {
        $res = magaiesWebAuthnRegisterDevice($pdo, $tid, $user, (string)($body['challenge_hex'] ?? ''), (string)($body['credential_id'] ?? ''), (string)($body['public_key_b64'] ?? ''), (string)($body['device_label'] ?? 'Mobile Device'));
        if (!$res['ok']) http_response_code((int)($res['code'] ?? 400));
        echo json_encode(['status' => $res['ok'] ? 'ok' : 'error'] + $res, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'auth_verify') {
        $res = magaiesWebAuthnVerifyAssertion(
            $pdo, $tid, $user,
            (string)($body['challenge_hex'] ?? ''),
            (string)($body['credential_id'] ?? ''),
            (string)($body['assertion_sig'] ?? ($body['signature'] ?? '')),
            (string)($body['authenticator_data'] ?? ''),
            (string)($body['client_data_json'] ?? '')
        );
        if (!$res['ok']) http_response_code((int)($res['code'] ?? 403));
        echo json_encode(['status' => $res['ok'] ? 'ok' : 'error'] + $res, JSON_UNESCAPED_UNICODE);
        exit;
    }
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'Unknown action']);
}
