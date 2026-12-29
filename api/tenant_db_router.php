<?php
/**
 * Magaies ERP — Tier 3 Database-per-Tenant Router (Zero-Trust Physical Isolation).
 *
 * Modes (via TENANT_DB_MODE env var):
 *   - 'shared'    (default): delegates cleanly to the hardened Zero-Trust shared PDO connection.
 *   - 'dedicated' (Tier 3):  resolves the tenant's dedicated physical MySQL database from the
 *                            `tenants` master table (db_name / db_host / db_user / db_pass_enc)
 *                            or deterministic convention `magaies_tenant_<id>`, returning a PDO
 *                            handle strictly bound to that single company's physical database.
 */
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'error' => 'Forbidden: internal library'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!function_exists('magaiesTenantDbMode')) {
    function magaiesTenantDbMode(): string {
        $raw = $_ENV['TENANT_DB_MODE'] ?? getenv('TENANT_DB_MODE');
        $mode = strtolower(trim((string)($raw !== false && $raw !== null ? $raw : 'shared')));
        return in_array($mode, ['dedicated', 'tier3', 'isolated'], true) ? 'dedicated' : 'shared';
    }
}

if (!function_exists('magaiesDecryptTenantDbPass')) {
    function magaiesDecryptTenantDbPass(string $enc): string {
        $enc = trim($enc);
        if ($enc === '') return '';
        if (strpos($enc, 'ENC1:') !== 0) {
            return $enc;
        }
        $raw = base64_decode(substr($enc, 5), true);
        if ($raw === false || strlen($raw) < 29) {
            throw new RuntimeException('Invalid encrypted tenant DB credential format');
        }
        $secret = (string)($_ENV['TENANT_DB_MASTER_KEY'] ?? getenv('TENANT_DB_MASTER_KEY') ?: (function_exists('magaiees_offline_token_hmac_secret') ? magaiees_offline_token_hmac_secret() : (function_exists("mg_get_hmac_secret") ? mg_get_hmac_secret() : (function_exists("magaiees_offline_token_hmac_secret") ? magaiees_offline_token_hmac_secret() : (getenv("MAGAIEES_AUTH_HMAC_KEY") ?: hash("sha256", "MG_SOVEREIGN_HMAC_V2|" . (realpath(__DIR__ . (basename(__DIR__) === "api" || basename(__DIR__) === "includes" ? "/.." : "")) ?: __DIR__) . "|" . php_uname("n")))))));
        $key = hash('sha256', $secret, true);
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            throw new RuntimeException('Failed to decrypt tenant DB credentials');
        }
        return $plain;
    }
}

if (!function_exists('magaiesTenantDbPoolStore')) {
    function &magaiesTenantDbPoolStore(): array {
        static $pool = [];
        return $pool;
    }
}

if (!function_exists('magaiesResetTenantDbPool')) {
    function magaiesResetTenantDbPool(): void {
        $pool = &magaiesTenantDbPoolStore();
        foreach ($pool as $k => $conn) {
            $pool[$k] = null;
        }
        $pool = [];
    }
}

if (!function_exists('magaiesValidateDbIdentifier')) {
    function magaiesValidateDbIdentifier(string $name): string {
        $clean = trim($name);
        if ($clean === '' || !preg_match('/^[a-zA-Z][a-zA-Z0-9_]{0,63}$/', $clean)) {
            throw new InvalidArgumentException("Invalid tenant database identifier: {$clean}");
        }
        return $clean;
    }
}

if (!function_exists('magaiesResolveTenantDbSpec')) {
    /**
     * Resolves dedicated MySQL connection coordinates for a tenant.
     * Priority: explicit $overrideSpec > `tenants` master row (db_name/db_host/db_user/db_pass_enc) > convention `magaies_tenant_<id>`.
     */
    function magaiesResolveTenantDbSpec(PDO $masterPdo, $tenantId, ?array $overrideSpec = null): array {
        $defaultHost = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1';
        if ($defaultHost === 'localhost') $defaultHost = '127.0.0.1';
        $defaultPort = (string)($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '3306');
        $defaultUser = (string)($_ENV['DB_USER'] ?? getenv('DB_USER') ?: 'root');
        $defaultPass = (string)($_ENV['DB_PASS'] ?? getenv('DB_PASS') ?: '');
        $prefix = (string)($_ENV['TENANT_DB_PREFIX'] ?? getenv('TENANT_DB_PREFIX') ?: 'magaies_tenant_');

        $tidStr = trim((string)$tenantId);
        if ($tidStr === '' || $tidStr === '0') {
            throw new RuntimeException('Dedicated tenant DB mode requires a valid authenticated tenant_id');
        }
        if (!preg_match('/^[a-zA-Z0-9_]{1,32}$/', $tidStr)) {
            throw new InvalidArgumentException('Invalid tenant_id format for dedicated DB routing');
        }

        $spec = [
            'tenant_id' => $tidStr,
            'db_name'   => $prefix . $tidStr,
            'db_host'   => $defaultHost,
            'db_port'   => $defaultPort,
            'db_user'   => $defaultUser,
            'db_pass'   => $defaultPass,
            'source'    => 'convention',
        ];

        if (is_array($overrideSpec) && !empty($overrideSpec['db_name'])) {
            $spec['db_name'] = magaiesValidateDbIdentifier((string)$overrideSpec['db_name']);
            if (!empty($overrideSpec['db_host'])) $spec['db_host'] = (string)$overrideSpec['db_host'];
            if (!empty($overrideSpec['db_port'])) $spec['db_port'] = (string)$overrideSpec['db_port'];
            if (array_key_exists('db_user', $overrideSpec) && $overrideSpec['db_user'] !== '') $spec['db_user'] = (string)$overrideSpec['db_user'];
            if (array_key_exists('db_pass', $overrideSpec)) $spec['db_pass'] = (string)$overrideSpec['db_pass'];
            if (!empty($overrideSpec['db_pass_enc'])) $spec['db_pass'] = magaiesDecryptTenantDbPass((string)$overrideSpec['db_pass_enc']);
            $spec['source'] = 'override';
            return $spec;
        }

        // Inspect optional Tier-3 columns in master `tenants` table when tenantId is numeric
        if (ctype_digit($tidStr) && (int)$tidStr > 0) {
            try {
                static $tenantCols = null;
                if ($tenantCols === null) {
                    $tenantCols = $masterPdo->query("SHOW COLUMNS FROM tenants")->fetchAll(PDO::FETCH_COLUMN, 0) ?: [];
                }
                $want = array_values(array_intersect(['db_name', 'db_host', 'db_port', 'db_user', 'db_pass_enc'], $tenantCols));
                if (!empty($want)) {
                    $colsSql = implode(', ', array_map(static fn($c) => "`{$c}`", $want));
                    $st = $masterPdo->prepare("SELECT {$colsSql} FROM tenants WHERE id = ? LIMIT 1");
                    $st->execute([(int)$tidStr]);
                    if ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                        if (!empty($row['db_name'])) {
                            $spec['db_name'] = magaiesValidateDbIdentifier((string)$row['db_name']);
                            $spec['source'] = 'tenants_table';
                        }
                        if (!empty($row['db_host'])) $spec['db_host'] = trim((string)$row['db_host']);
                        if (!empty($row['db_port'])) $spec['db_port'] = trim((string)$row['db_port']);
                        if (!empty($row['db_user'])) $spec['db_user'] = trim((string)$row['db_user']);
                        if (!empty($row['db_pass_enc'])) $spec['db_pass'] = magaiesDecryptTenantDbPass((string)$row['db_pass_enc']);
                    }
                }
            } catch (Throwable $e) {
                // Keep deterministic convention if master tenants table has not been extended yet
            }
        }

        $spec['db_name'] = magaiesValidateDbIdentifier($spec['db_name']);
        if ($spec['db_host'] === 'localhost') $spec['db_host'] = '127.0.0.1';
        return $spec;
    }
}

if (!function_exists('magaiesGetTenantDBConnection')) {
    /**
     * Returns either the hardened Zero-Trust shared PDO (`shared` mode) or an isolated
     * per-tenant PDO strictly bound to that single company's physical MySQL DB (`dedicated` mode).
     */
    function magaiesGetTenantDBConnection($tenantId = null, ?PDO $masterPdo = null, ?array $overrideSpec = null): PDO {
        global $pdo, $options;
        $basePdo = $masterPdo ?? $pdo;
        if (!$basePdo instanceof PDO) {
            throw new RuntimeException('Master PDO connection is not initialized');
        }

        $mode = magaiesTenantDbMode();
        if ($mode === 'shared' && empty($overrideSpec['force_dedicated'])) {
            return $basePdo;
        }

        if ($tenantId === null || $tenantId === '' || $tenantId === 0) {
            if (function_exists('resolveCurrentTenantId')) {
                $tenantId = resolveCurrentTenantId($basePdo);
            }
        }
        $tidStr = trim((string)$tenantId);
        if ($tidStr === '' || $tidStr === '0') {
            throw new RuntimeException('Dedicated tenant DB routing denied: missing authenticated tenant_id');
        }

        $spec = magaiesResolveTenantDbSpec($basePdo, $tidStr, $overrideSpec);
        $cacheKey = $spec['db_host'] . ':' . $spec['db_port'] . '/' . $spec['db_name'] . '@' . $spec['db_user'];
        $pool = &magaiesTenantDbPoolStore();

        if (isset($pool[$cacheKey]) && $pool[$cacheKey] instanceof PDO) {
            return $pool[$cacheKey];
        }

        $dsn = "mysql:host={$spec['db_host']};port={$spec['db_port']};dbname={$spec['db_name']};charset=utf8mb4";
        $pdoOpts = is_array($options) ? $options : [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => false,
            PDO::ATTR_TIMEOUT            => 2,
        ];
        $pdoOpts[PDO::ATTR_ERRMODE] = PDO::ERRMODE_EXCEPTION;
        $pdoOpts[PDO::ATTR_EMULATE_PREPARES] = false;

        $tenantPdo = new PDO($dsn, $spec['db_user'], $spec['db_pass'], $pdoOpts);
        $boundDb = (string)$tenantPdo->query('SELECT DATABASE()')->fetchColumn();
        if (strcasecmp($boundDb, $spec['db_name']) !== 0) {
            throw new RuntimeException("Tenant DB isolation check failed: expected {$spec['db_name']}, got {$boundDb}");
        }

        $pool[$cacheKey] = $tenantPdo;
        return $tenantPdo;
    }
}
