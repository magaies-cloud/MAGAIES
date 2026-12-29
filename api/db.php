<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
// -------------------------------------------------------
// توافقية دوال mbstring للخوادم التي لا تفعل إضافة mbstring افتراضياً
// -------------------------------------------------------
if (!function_exists('mb_strpos')) {
    function mb_strpos($haystack, $needle, $offset = 0, $encoding = null) {
        return strpos((string)$haystack, (string)$needle, (int)$offset);
    }
}
if (!function_exists('mb_stripos')) {
    function mb_stripos($haystack, $needle, $offset = 0, $encoding = null) {
        return stripos((string)$haystack, (string)$needle, (int)$offset);
    }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen($str, $encoding = null) {
        return preg_match_all('/./us', (string)$str, $m);
    }
}
if (!function_exists('mb_substr')) {
    function mb_substr($str, $start, $length = null, $encoding = null) {
        preg_match_all('/./us', (string)$str, $ar);
        $slice = ($length === null) ? array_slice($ar[0], (int)$start) : array_slice($ar[0], (int)$start, (int)$length);
        return implode('', $slice);
    }
}
if (!function_exists('mb_strtolower')) {
    function mb_strtolower($str, $encoding = null) {
        return strtolower((string)$str);
    }
}
if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper($str, $encoding = null) {
        return strtoupper((string)$str);
    }
}
if (!function_exists('mb_convert_encoding')) {
    function mb_convert_encoding($str, $to_encoding, $from_encoding = null) {
        return $str;
    }
}

// -------------------------------------------------------
// تحميل متغيرات البيئة من ملف .env
// -------------------------------------------------------
if (!function_exists('loadEnv')) {
    function loadEnv($path) {
        if (!file_exists($path)) return;
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            if (strpos($line, '=') === false) continue;
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
            putenv(trim($key) . '=' . trim($value));
        }
    }
}

loadEnv(__DIR__ . '/../.env');
require_once __DIR__ . '/crypto_tenant_isolation.php';
if (file_exists(__DIR__ . '/tenant_subdomain_guard.php')) {
    require_once __DIR__ . '/tenant_subdomain_guard.php';
    $__dbEarlySub = magaiesExtractTenantSubdomainFromHost();
    if ($__dbEarlySub !== '' && in_array($__dbEarlySub, magaiesGetRetiredSubdomains(), true)) {
        magaiesEnforceActiveSubdomain(null);
    }
}
if (file_exists(__DIR__ . '/tenant_isolation_guard.php')) {
    require_once __DIR__ . '/tenant_isolation_guard.php';
}

if (!function_exists('magaiees_offline_token_hmac_secret')) {
    function magaiees_offline_token_hmac_secret() {
        return mg_crypto_master_key();
    }
}

$host = $_ENV['DB_HOST'] ?? '127.0.0.1';
if ($host === 'localhost') $host = '127.0.0.1';
$port = $_ENV['DB_PORT'] ?? '3306';
$user = $_ENV['DB_USER'] ?? 'root';
$pass = $_ENV['DB_PASS'] ?? '';
$db   = $_ENV['DB_NAME'] ?? 'magaees';
$ssl_ca = $_ENV['DB_SSL_CA'] ?? '';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_PERSISTENT         => false,
    PDO::ATTR_TIMEOUT            => 2,
];

// إضافة SSL إذا توفر مسار الشهادة
if ($ssl_ca && file_exists($ssl_ca)) {
    $options[PDO::MYSQL_ATTR_SSL_CA] = $ssl_ca;
    if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }
} else {
    // إذا لم تتوفر الشهادة، اتصل بدون تحقق SSL
    if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }
}

$__scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? ''));
$__scriptBase = basename($__scriptPath);
$__isApiEndpoint = (strpos($__scriptPath, '/api/') !== false)
    || ($__scriptBase === 'api_index.php')
    || (strpos($__scriptBase, 'api_') === 0);
$__allowUiFallback = (defined('ALLOW_OFFLINE_DB_FALLBACK') && ALLOW_OFFLINE_DB_FALLBACK) || !$__isApiEndpoint;

if (!class_exists('MagaieesNullSafeStmt')) {
    class MagaieesNullSafeStmt implements \IteratorAggregate {
        public function execute($params = null) { return true; }
        public function fetch($mode = null, $cursorOrientation = null, $cursorOffset = null) { return false; }
        public function fetchAll($mode = null, ...$args) { return []; }
        public function fetchColumn($column = 0) { return false; }
        public function fetchObject($class = "stdClass", $ctorArgs = []) { return false; }
        public function rowCount() { return 0; }
        public function columnCount() { return 0; }
        public function bindValue($param, $value, $type = null) { return true; }
        public function bindParam($param, &$var, $type = null, $maxLength = null, $driverOptions = null) { return true; }
        public function closeCursor() { return true; }
        public function setFetchMode($mode, ...$args) { return true; }
        public function getIterator(): \Traversable { return new \ArrayIterator([]); }
    }
}
if (!class_exists('MagaieesNullSafePDO')) {
    class MagaieesNullSafePDO extends \PDO {
        public function __construct() {}
        #[\ReturnTypeWillChange]
        public function prepare($query, $options = []) { return new MagaieesNullSafeStmt(); }
        #[\ReturnTypeWillChange]
        public function query($query, $fetchMode = null, ...$fetchModeArgs) { return new MagaieesNullSafeStmt(); }
        #[\ReturnTypeWillChange]
        public function exec($statement) { return 0; }
        #[\ReturnTypeWillChange]
        public function lastInsertId($name = null) { return '0'; }
        #[\ReturnTypeWillChange]
        public function beginTransaction() { return true; }
        #[\ReturnTypeWillChange]
        public function commit() { return true; }
        #[\ReturnTypeWillChange]
        public function rollBack() { return true; }
        #[\ReturnTypeWillChange]
        public function inTransaction() { return false; }
        #[\ReturnTypeWillChange]
        public function quote($string, $type = \PDO::PARAM_STR) { return "'" . addslashes((string)$string) . "'"; }
        #[\ReturnTypeWillChange]
        public function setAttribute($attribute, $value) { return true; }
        #[\ReturnTypeWillChange]
        public function getAttribute($attribute) { return null; }
        #[\ReturnTypeWillChange]
        public function errorInfo() { return ['00000', null, null]; }
        #[\ReturnTypeWillChange]
        public function errorCode() { return '00000'; }
    }
}

try {
    $options[PDO::ATTR_TIMEOUT] = 1;
    $pdo = class_exists('TenantGuardedPDO')
        ? new TenantGuardedPDO($dsn, $user, $pass, $options)
        : new PDO($dsn, $user, $pass, $options);
    if (function_exists('magaiesEnforceActiveSubdomain')) {
        magaiesEnforceActiveSubdomain($pdo);
    }
} catch (\PDOException $e) {
    error_log('DB Connection Error: ' . $e->getMessage());
    if ($__allowUiFallback) {
        $pdo = new MagaieesNullSafePDO();
    } else {
        if (!headers_sent()) {
            http_response_code(503);
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        }
        echo json_encode(['success' => false, 'error' => 'فشل الاتصال بقاعدة البيانات']);
        exit;
    }
}



// -------------------------------------------------------
// دالة مركزية موحدة لتحديد رقم الشركة النشطة (Tenant Isolation)
// تعطي الأولوية القصوى للتوكن الموثق لمنع أي تداخل بين الشركات
// -------------------------------------------------------
if (!function_exists('resolveCurrentTenantId')) {
    function resolveCurrentTenantId($pdoConn = null, $inputData = null) {
        global $pdo, $GLOBAL_TENANT_ID;
        if ($pdoConn === null) {
            $pdoConn = $pdo;
        }
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start(['read_and_close' => true]);
        }

        // 1. استخراج التوكن الموثق (Authorization Header / Cookie / Payload)
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (empty($authHeader) && function_exists('apache_request_headers')) {
            $reqHeaders = apache_request_headers();
            $authHeader = $reqHeaders['Authorization'] ?? $reqHeaders['authorization'] ?? '';
        }
        $token = '';
        if (!empty($authHeader) && stripos($authHeader, 'Bearer ') === 0) {
            $token = trim(substr($authHeader, 7));
        }
        if (empty($token) && is_array($inputData) && !empty($inputData['auth_token'])) {
            $token = trim((string)$inputData['auth_token']);
        }
        if (empty($token)) {
            $token = trim((string)($_COOKIE['saas_token'] ?? $_COOKIE['authToken'] ?? $_COOKIE['mg_device_auth'] ?? ''));
        }

        if (!function_exists('magaiees_offline_token_hmac_secret')) {
            function magaiees_offline_token_hmac_secret() {
                if (function_exists('mg_get_hmac_secret')) return mg_get_hmac_secret();
                $envSecret = getenv('MAGAIEES_AUTH_HMAC_KEY') ?: getenv('APP_KEY') ?: ($_ENV['MAGAIEES_AUTH_HMAC_KEY'] ?? '');
                if (is_string($envSecret) && strlen($envSecret) >= 24) return $envSecret;
                $rootDir = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
                return hash('sha256', 'MG_SOVEREIGN_HMAC_V2|' . implode('|', [
                    $rootDir,
                    php_uname('n'),
                    (string)@fileinode($rootDir . '/mobile_auth_guard.php'),
                    (string)(getenv('DB_PASS') ?: getenv('MYSQL_PASSWORD') ?: ''),
                    (string)(getenv('DB_NAME') ?: '')
                ]));
            }
        }
        if ($token !== '') {
            if (strpos($token, 'MGD1.') === 0) {
                $parts = explode('.', $token);
                if (count($parts) === 3) {
                    $secret = magaiees_offline_token_hmac_secret();
                    $sigOk = hash_equals(hash_hmac('sha256', $parts[1], $secret), $parts[2]);
                    if ($sigOk) {
                        $dec = json_decode(base64_decode(strtr($parts[1], '-_', '+/')) ?: '', true);
                        $decTid = (int)($dec['t'] ?? $dec['tid'] ?? 0);
                        if ($decTid > 0 && (empty($dec['exp']) || $dec['exp'] >= time())) {
                            if (function_exists('magaiesEnforceHostTokenTenantBinding') && !magaiesEnforceHostTokenTenantBinding($pdoConn, $decTid)) {
                                return 0;
                            }
                            return $decTid;
                        }
                    }
                }
            } elseif ($pdoConn && strpos($token, 'offline_token_') !== 0) {
                try {
                    $stmt = $pdoConn->prepare("SELECT tenant_id FROM users WHERE token = ? AND (token_expires_at IS NULL OR token_expires_at > NOW()) AND (is_deleted = 0 OR is_deleted IS NULL) AND LOWER(COALESCE(status, 'active')) NOT IN ('suspended','inactive','disabled','blocked','deleted') LIMIT 1");
                    $stmt->execute([$token]);
                    $tokTenant = (int)$stmt->fetchColumn();
                    if ($tokTenant > 0) {
                        $hdrTid = (int)($_SERVER['HTTP_X_TENANT_ID'] ?? 0);
                        if ($hdrTid > 0 && $hdrTid !== $tokTenant) {
                            error_log("[TENANT_ISOLATION_GUARD] Blocked mismatched X-Tenant-Id={$hdrTid} against verified token tenant={$tokTenant}");
                        }
                        if (function_exists('magaiesEnforceHostTokenTenantBinding') && !magaiesEnforceHostTokenTenantBinding($pdoConn, $tokTenant)) {
                            return 0;
                        }
                        return $tokTenant;
                    }
                } catch (\Throwable $e) {}
            }
        }

        // 2. فحص الجلسة الموثقة (Session)
        $sessResolvedTid = 0;
        if (!empty($_SESSION['mg_tenant_id']) && (int)$_SESSION['mg_tenant_id'] > 0) {
            $sessResolvedTid = (int)$_SESSION['mg_tenant_id'];
        } elseif (!empty($_SESSION['user']['tenant_id']) && (int)$_SESSION['user']['tenant_id'] > 0) {
            $sessResolvedTid = (int)$_SESSION['user']['tenant_id'];
        } elseif (!empty($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] > 0) {
            $sessResolvedTid = (int)$_SESSION['tenant_id'];
        }
        if ($sessResolvedTid > 0) {
            if (!function_exists('magaiesEnforceHostTokenTenantBinding') || magaiesEnforceHostTokenTenantBinding($pdoConn, $sessResolvedTid)) {
                return $sessResolvedTid;
            }
        }

        // 3. مسارات الـ API عبر HTTP: عزل صفري صارم على السحابة، مع دعم جلسة المحل (localhost loopback فقط)
        $reqHostDb = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? ''))[0]);
        $remoteAddrDb = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
        $fwdHostDb = strtolower((string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''));
        $isCliDb = (PHP_SAPI === 'cli');
        $isStrictLocalLoopback = !$isCliDb
            && in_array($reqHostDb, ['localhost', '127.0.0.1', '::1'], true)
            && in_array($remoteAddrDb, ['127.0.0.1', '::1'], true)
            && strpos($fwdHostDb, 'elsajana.com') === false;
        $isLocalEnvDb = ($isCliDb || $reqHostDb === '' || $isStrictLocalLoopback);
        $scriptNameDb = strtolower((string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $isApiEndpointDb = (strpos($scriptNameDb, '/api/') !== false || basename($scriptNameDb) === 'api_index.php');

        if ($isStrictLocalLoopback && $pdoConn) {
            $localCands = [
                $_SERVER['HTTP_X_TENANT_ID'] ?? null,
                is_array($inputData) ? ($inputData['tenant_id'] ?? null) : null,
                $_GET['tenant_id'] ?? null,
                $_POST['tenant_id'] ?? null,
                $_COOKIE['currentTenantId'] ?? null,
                $_COOKIE['mg_tenant_id'] ?? null
            ];
            foreach ($localCands as $lc) {
                if ($lc !== null && $lc !== '' && is_numeric($lc) && (int)$lc > 0) {
                    try {
                        $stLc = $pdoConn->prepare("SELECT id FROM tenants WHERE id = ? LIMIT 1");
                        $stLc->execute([(int)$lc]);
                        if ($stLc->fetchColumn()) return (int)$lc;
                    } catch (\Throwable $e) {}
                }
            }
            if ($token === '' || strpos($token, 'offline_token_') === 0) {
                try {
                    $stDef = $pdoConn->query("SELECT id FROM tenants WHERE id = 12 LIMIT 1");
                    $defTid = $stDef ? (int)$stDef->fetchColumn() : 0;
                    if ($defTid > 0) return $defTid;
                } catch (\Throwable $e) {}
            }
        }

        if ($isApiEndpointDb && !$isCliDb) {
            return 0;
        }

        // 4. فحص النطاق الفرعي لصفحات الويب فقط (غير مسارات الـ API)
        if ($pdoConn && !$isApiEndpointDb) {
            $subParam = strtolower(trim((string)($_GET['tenant'] ?? $_GET['company'] ?? $_GET['sub'] ?? '')));
            if ($subParam === '') {
                if (preg_match('/^([a-z0-9_-]+)\.elsajana\.com$/i', $reqHostDb, $m)) {
                    $subParam = strtolower($m[1]);
                } elseif (preg_match('/^([a-z0-9_-]+)\.localhost$/i', $reqHostDb, $m)) {
                    $subParam = strtolower($m[1]);
                }
            }
            if ($subParam !== '' && !in_array($subParam, ['www', 'app', 'erp', 'localhost'], true)) {
                try {
                    $stSub = $pdoConn->prepare("SELECT id FROM tenants WHERE LOWER(TRIM(subdomain)) = ? LIMIT 1");
                    $stSub->execute([$subParam]);
                    $subTid = (int)$stSub->fetchColumn();
                    if ($subTid > 0) {
                        return $subTid;
                    }
                } catch (\Throwable $e) {}
            }
        }

        // 5. المعاملات الصريحة مسموحة لـ CLI فقط (أو صفحات HTML المحلية غير الـ API)
        if ($isCliDb || ($isLocalEnvDb && !$isApiEndpointDb)) {
            $candidates = [
                $_SERVER['HTTP_X_TENANT_ID'] ?? null,
                is_array($inputData) ? ($inputData['tenant_id'] ?? null) : null,
                $_GET['tenant_id'] ?? null,
                $_POST['tenant_id'] ?? null,
                $_COOKIE['currentTenantId'] ?? null,
                $_COOKIE['mg_tenant_id'] ?? null,
                $GLOBAL_TENANT_ID ?? null
            ];
            foreach ($candidates as $cand) {
                if ($cand !== null && $cand !== '' && $cand !== 'default' && is_numeric($cand) && (int)$cand > 0) {
                    return (int)$cand;
                }
            }
        }

        return 0;
    }
}

// -------------------------------------------------------
// Tier 3 Database-per-Tenant Router helper (shared default vs dedicated DB-per-tenant)
// -------------------------------------------------------
if (!function_exists('getTenantDBConnection')) {
    function getTenantDBConnection($tenantId = null, ?array $overrideSpec = null): PDO {
        global $pdo;
        require_once __DIR__ . '/tenant_db_router.php';
        return magaiesGetTenantDBConnection($tenantId, $pdo, $overrideSpec);
    }
}
