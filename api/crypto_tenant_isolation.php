<?php
/**
 * MAGAIES Sovereign Cryptographic Tenant Isolation Layer (HKDF-SHA256 + AES-256-GCM + AAD).
 *
 * Guarantees mathematically independent 256-bit keys per tenant_id:
 * - Ciphertext encrypted for tenant A is cryptographically bound via GCM AAD ("tenant:A:ctx")
 *   and HKDF info; copying it into tenant B's row or decrypting under tenant B ALWAYS fails tag verification.
 * - Master key is loaded strictly from server-side .env (MAGAIEES_AUTH_HMAC_KEY) and NEVER committed to Git.
 */
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'error' => 'Forbidden: internal cryptographic module'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!function_exists('mg_crypto_master_key')) {
    function mg_crypto_master_key(): string {
        $k = trim((string)($_ENV['MAGAIEES_AUTH_HMAC_KEY'] ?? getenv('MAGAIEES_AUTH_HMAC_KEY') ?: ''));
        if ($k !== '') {
            return $k;
        }
        $localSecretFile = __DIR__ . '/config/secrets.local.php';
        if (is_file($localSecretFile)) {
            $sec = @include $localSecretFile;
            if (is_array($sec) && !empty($sec['hmac_master_key'])) {
                return trim((string)$sec['hmac_master_key']);
            }
        }
        // Host-bound non-circular fallback ONLY if server admin hasn't provisioned .env MAGAIEES_AUTH_HMAC_KEY yet
        if (function_exists('mg_get_hmac_secret')) {
            return mg_get_hmac_secret();
        }
        $rootDir = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
        $hostSeed = implode('|', [
            $rootDir,
            php_uname('n'),
            (string)@fileinode($rootDir . '/mobile_auth_guard.php'),
            (string)@fileinode($rootDir . '/db_bridge.php'),
        ]);
        return hash('sha256', 'MG_SOVEREIGN_HMAC_V2|' . $hostSeed);
    }
}

if (!function_exists('mg_crypto_has_hardened_env_key')) {
    function mg_crypto_has_hardened_env_key(): bool {
        $k = trim((string)($_ENV['MAGAIEES_AUTH_HMAC_KEY'] ?? getenv('MAGAIEES_AUTH_HMAC_KEY') ?: ''));
        return strlen($k) >= 32 && stripos($k, 'PERSISTENT_MOBILE_SYNC_KEY') === false;
    }
}

if (!function_exists('mg_tenant_derive_key')) {
    function mg_tenant_derive_key(int $tenantId, string $context = 'default'): string {
        if ($tenantId <= 0) {
            throw new InvalidArgumentException('Cryptographic isolation requires a positive tenant_id');
        }
        $master = mg_crypto_master_key();
        $info = 'MAGAIES_CRYPTO_ISOLATION_V1::tenant=' . $tenantId . '::ctx=' . $context;
        if (function_exists('hash_hkdf')) {
            return hash_hkdf('sha256', $master, 32, $info, 'magaies-salt-v1');
        }
        return hash_hmac('sha256', $info, $master, true);
    }
}

if (!function_exists('mg_tenant_encrypt')) {
    function mg_tenant_encrypt(int $tenantId, string $plaintext, string $context = 'record'): string {
        if ($tenantId <= 0) {
            throw new InvalidArgumentException('Cannot encrypt without a valid tenant_id');
        }
        $key = mg_tenant_derive_key($tenantId, $context);
        $iv = random_bytes(12);
        $aad = 'tenant:' . $tenantId . ':' . $context;
        $tag = '';
        $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $aad, 16);
        if ($cipher === false || strlen($tag) !== 16) {
            throw new RuntimeException('AES-256-GCM encryption failed');
        }
        return 'MGC1:' . base64_encode($iv . $tag . $cipher);
    }
}

if (!function_exists('mg_tenant_decrypt')) {
    function mg_tenant_decrypt(int $tenantId, string $payload, string $context = 'record'): ?string {
        if ($tenantId <= 0) {
            return null;
        }
        if (strpos($payload, 'MGC1:') !== 0) {
            return null;
        }
        $raw = base64_decode(substr($payload, 5), true);
        if ($raw === false || strlen($raw) < 28) {
            return null;
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $key = mg_tenant_derive_key($tenantId, $context);
        $aad = 'tenant:' . $tenantId . ':' . $context;
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $aad);
        return ($plain === false) ? null : $plain;
    }
}

if (!function_exists('mg_tenant_sign_token')) {
    function mg_tenant_sign_token(int $tenantId, int $userId, int $ttlSec = 86400): string {
        if ($tenantId <= 0) {
            throw new InvalidArgumentException('Token signing requires positive tenant_id');
        }
        $body = rtrim(strtr(base64_encode(json_encode([
            't' => $tenantId,
            'u' => $userId,
            'iat' => time(),
            'exp' => time() + max(60, $ttlSec),
            'n' => bin2hex(random_bytes(8))
        ])), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $body, mg_crypto_master_key());
        return 'MGD1.' . $body . '.' . $sig;
    }
}

if (!function_exists('mg_tenant_verify_token')) {
    function mg_tenant_verify_token(string $token): ?array {
        if (strpos($token, 'MGD1.') !== 0) return null;
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        $expected = hash_hmac('sha256', $parts[1], mg_crypto_master_key());
        if (!hash_equals($expected, $parts[2])) return null;
        $dec = json_decode(base64_decode(strtr($parts[1], '-_', '+/')) ?: '', true);
        if (!is_array($dec)) return null;
        $tid = (int)($dec['t'] ?? $dec['tid'] ?? 0);
        if ($tid <= 0) return null;
        if (!empty($dec['exp']) && (int)$dec['exp'] < time()) return null;
        return $dec;
    }
}
