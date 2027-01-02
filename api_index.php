<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
header("Content-Type: application/json; charset=UTF-8");
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (!empty($origin)) {
    $allowed = false;
    $exact_allowed = [
        'https://elsajana.com',
        'https://www.elsajana.com',
        'http://localhost',
        'http://127.0.0.1',
        'http://localhost:8080',
        'http://localhost:3000',
        'http://127.0.0.1:8080',
        'http://127.0.0.1:3000'
    ];
    if (in_array($origin, $exact_allowed)) {
        $allowed = true;
    } else {
        $parsed = parse_url($origin);
        if (isset($parsed['host'])) {
            $host = $parsed['host'];
            if ($host === 'elsajana.com' || (function_exists('str_ends_with') ? str_ends_with($host, '.elsajana.com') : substr($host, -13) === '.elsajana.com')) {
                $allowed = true;
            }
        }
    }
    if ($allowed) {
        header("Access-Control-Allow-Origin: $origin");
        header("Access-Control-Allow-Credentials: true");
    }
}
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Tenant-Subdomain, X-Tenant-Id, X-Device-UUID, X-Forwarded-From-Local, Accept, X-Requested-With");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . "/api/db.php";
require_once __DIR__ . "/api/services/EmailService.php";
require_once __DIR__ . "/api/services/SmsService.php";
require_once __DIR__ . "/api/controllers/AuthController.php";
if (file_exists(__DIR__ . "/api/cyber_defense_guard.php")) {
    require_once __DIR__ . "/api/cyber_defense_guard.php";
    mg_cyber_emit_headers();
}

// -------------------------------------------------------
// Utility: Send JSON response and exit
// -------------------------------------------------------
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    if (is_array($data) && isset($data['error']) && !isset($data['success'])) {
        $data['success'] = false;
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function is_disposable_email($email) {
    $domain = substr(strrchr($email, "@"), 1);
    $blacklisted = ['10minutemail.com', 'mailinator.com', 'tempmail.com', 'guerrillamail.com', 'yopmail.com', 'throwawaymail.com', 'trashmail.com'];
    return in_array(strtolower($domain), $blacklisted);
}

function normalizePhoneNumber($phone) {
    // Strip all non-numeric characters
    $phone = preg_replace('/[^0-9]/', '', (string)$phone);
    
    // Strip leading 00
    if (strpos($phone, '00') === 0) {
        $phone = substr($phone, 2);
    }
    
    // Check if it starts with 0
    if (strpos($phone, '0') === 0) {
        if (strpos($phone, '09') === 0) {
            // Sudan Zain/MTN (e.g. 0912300105 -> 249912300105)
            $phone = '249' . substr($phone, 1);
        } elseif (strpos($phone, '01') === 0 && strlen($phone) === 10) {
            // Sudan Sudani/Canar 10-digit (e.g. 0123065893 / 0115637300 -> 249123065893)
            $phone = '249' . substr($phone, 1);
        } elseif (strpos($phone, '05') === 0) {
            // Saudi Arabia (e.g. 0501234567 -> 966501234567)
            $phone = '966' . substr($phone, 1);
        } elseif (strpos($phone, '01') === 0) {
            // Egypt 11-digit (e.g. 01012345678 -> 201012345678)
            $phone = '20' . substr($phone, 1);
        }
    } else {
        // No leading 0. Check if they omitted country code
        if ((strpos($phone, '9') === 0 || strpos($phone, '1') === 0) && strlen($phone) === 9) {
            // Sudan without leading 0 (e.g. 912300105 or 123065893 -> 249912300105)
            $phone = '249' . $phone;
        } elseif (strpos($phone, '5') === 0 && strlen($phone) === 9) {
            // Saudi Arabia without leading 0 (e.g. 501234567 -> 966501234567)
            $phone = '966' . $phone;
        }
    }
    
    // Strip redundant leading 0 after country code if any
    if (strpos($phone, '2490') === 0) {
        $phone = '249' . substr($phone, 4);
    } elseif (strpos($phone, '9660') === 0) {
        $phone = '966' . substr($phone, 4);
    } elseif (strpos($phone, '200') === 0) {
        $phone = '20' . substr($phone, 3);
    }
    
    return $phone;
}

// -------------------------------------------------------
// Parse URL segments
// -------------------------------------------------------
$requestUri = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
$base_index = array_search('api_index.php', $requestUri);
if ($base_index !== false) {
    $resource = isset($requestUri[$base_index + 1]) ? preg_replace('/[^a-zA-Z0-9_-]/', '', $requestUri[$base_index + 1]) : null;
    $id       = isset($requestUri[$base_index + 2]) ? $requestUri[$base_index + 2] : null;
    $action   = isset($requestUri[$base_index + 2]) ? $requestUri[$base_index + 2] : null;
} else {
    // Direct rewrite support
    $resource = isset($requestUri[0]) ? preg_replace('/[^a-zA-Z0-9_-]/', '', $requestUri[0]) : null;
    $id       = isset($requestUri[1]) ? $requestUri[1] : null;
    $action   = isset($requestUri[1]) ? $requestUri[1] : null;
}

// Fallback: support query param routing (?r=resource&a=action&a2=sub-action)
// This is used when the server doesn't pass PATH_INFO segments after .php
if (empty($resource) && isset($_GET['r'])) {
    $resource = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['r'] ?? '');
    $action   = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['a'] ?? '');
    // Rebuild requestUri so sub-action checks like $requestUri[$base_index+3] work
    $base_index = 0;
    $requestUri = ['api_index.php', $resource, $action];
    if (isset($_GET['a2'])) {
        $requestUri[] = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['a2']);
    }
}

$method = $_SERVER['REQUEST_METHOD'];
$rawInput = file_get_contents("php://input");
$input  = json_decode($rawInput, true);
if (in_array($method, ['POST', 'PUT'], true) && is_array($input) && file_exists(__DIR__ . '/api/autonomous_immunity_core.php')) {
    require_once __DIR__ . '/api/autonomous_immunity_core.php';
    if (isset($pdo) && $pdo instanceof PDO) {
        $fwBlock = runZeroDefectPreCommitFirewall($pdo, $resource, $method, $input);
        if (is_array($fwBlock)) jsonResponse($fwBlock, 422);
    }
}

// -------------------------------------------------------
// Utility: Generate secure token
// -------------------------------------------------------
function generateToken() {
    return bin2hex(random_bytes(32));
}

// -------------------------------------------------------
// Utility: Detect if running on Local Shop Laptop vs Cloud Server (elsajana.com)
// -------------------------------------------------------
function isLocalLaptopEnvironment() {
    if (!stristr(PHP_OS, 'WIN')) {
        return false;
    }
    $host = strtolower($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
    if (strpos($host, 'elsajana.com') !== false) {
        return false;
    }
    return true;
}

// -------------------------------------------------------
// Utility: Proxy WhatsApp Requests from Local Laptop to 24/7 Cloud Hub (https://elsajana.com)
// -------------------------------------------------------
function migrateLocalBaileysSessionToCloud($sessionUserId = 'wa_tenant_12') {
    $safeUid = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$sessionUserId) ?: 'wa_tenant_12';
    $authDir = __DIR__ . '/baileys_auth_' . $safeUid;
    $credsFile = $authDir . '/creds.json';
    if (!is_dir($authDir) || !file_exists($credsFile)) {
        return false;
    }
    $credsJson = @json_decode(@file_get_contents($credsFile), true);
    if (empty($credsJson['me']['id'])) {
        return false;
    }

    // Throttle migration attempts to once every 60 seconds (1 minute)
    $stampFile = sys_get_temp_dir() . '/magaies_wa_cloud_mig_' . $safeUid . '.stamp';
    if (file_exists($stampFile) && (time() - @filemtime($stampFile)) < 60 && empty($_GET['force_migrate'])) {
        return false;
    }
    @file_put_contents($stampFile, (string)time());

    $filesPayload = [];
    foreach (scandir($authDir) as $fname) {
        if ($fname === '.' || $fname === '..') continue;
        $fpath = $authDir . '/' . $fname;
        if (is_file($fpath)) {
            $filesPayload[$fname] = base64_encode(@file_get_contents($fpath));
        }
    }
    if (empty($filesPayload)) return false;

    // Group into chunks of max 400 KB of base64 payload to stay well below Nginx's 1 MB body limit
    $chunks = [];
    $curChunk = [];
    $curBytes = 0;
    foreach ($filesPayload as $fn => $b64) {
        $len = strlen($b64);
        if (($curBytes + $len) > 400000 && !empty($curChunk)) {
            $chunks[] = $curChunk;
            $curChunk = [];
            $curBytes = 0;
        }
        $curChunk[$fn] = $b64;
        $curBytes += $len;
    }
    if (!empty($curChunk)) {
        $chunks[] = $curChunk;
    }

    $totalChunks = count($chunks);
    $allOk = true;

    foreach ($chunks as $idx => $chunkFiles) {
        if ($totalChunks === 1) {
            $mode = 'single';
        } elseif ($idx === 0) {
            $mode = 'start';
        } elseif ($idx === $totalChunks - 1) {
            $mode = 'finish';
        } else {
            $mode = 'append';
        }

        $body = json_encode([
            'sessionUserId' => $safeUid,
            'mode' => $mode,
            'files' => $chunkFiles
        ]);

        $ch = curl_init('https://elsajana.com/api_index.php?r=wa-tenant&endpoint=import-session&local_only=1&userId=' . urlencode($safeUid));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200 || empty($resp)) {
            $allOk = false;
            break;
        }
    }

    return $allOk;
}

function purgeLocalBaileysSessions($sessionUserId = 'default-saas-admin') {
    $safeUid = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$sessionUserId) ?: 'default-saas-admin';
    $isGlobalAdmin = in_array($safeUid, ['default-saas-admin', 'default'], true);
    $dirsToPurge = [__DIR__ . '/baileys_auth_' . $safeUid];
    if ($isGlobalAdmin) {
        $dirsToPurge[] = __DIR__ . '/baileys_auth_default-saas-admin';
        $dirsToPurge[] = __DIR__ . '/baileys_auth_default';
    }
    foreach (array_unique($dirsToPurge) as $dir) {
        if (!is_dir($dir)) continue;
        foreach (@scandir($dir) ?: [] as $f) {
            if ($f === '.' || $f === '..') continue;
            $fp = $dir . '/' . $f;
            if (is_file($fp)) {
                @unlink($fp);
            }
        }
        @rmdir($dir);
    }
    @file_put_contents(sys_get_temp_dir() . '/magaies_wa_manual_logout_' . $safeUid . '.stamp', (string)time());
    @file_put_contents(sys_get_temp_dir() . '/magaies_wa_manual_logout.stamp', (string)time());
}

function proxyWhatsAppRequestToCloud($endpoint, $queryParams, $method, $rawInput, $input) {
    if ($endpoint === 'logout') {
        $targetUid = $queryParams['userId'] ?? 'default-saas-admin';
        purgeLocalBaileysSessions($targetUid);
    }

    $cloudQuery = $queryParams;
    $cloudQuery['r'] = ($cloudQuery['userId'] ?? '') === 'default-saas-admin' ? 'wa' : 'wa-tenant';
    $cloudQuery['endpoint'] = $endpoint;
    $cloudQuery['local_only'] = '1'; // Instruct cloud server to execute on its own local 127.0.0.1:3001
    $cloudUrl = 'https://elsajana.com/api_index.php?' . http_build_query($cloudQuery);

    $ch = curl_init($cloudUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if (!empty($_FILES)) {
            $postFields = $_POST;
            if (!isset($postFields['userId']) && !empty($queryParams['userId'])) {
                $postFields['userId'] = $queryParams['userId'];
            }
            foreach ($_FILES as $key => $file) {
                if (!empty($file['tmp_name']) && is_uploaded_file($file['tmp_name'])) {
                    $postFields[$key] = new CURLFile($file['tmp_name'], $file['type'], $file['name']);
                }
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        } elseif (!empty($_POST)) {
            $postFields = $_POST;
            if (!isset($postFields['userId']) && !empty($queryParams['userId'])) {
                $postFields['userId'] = $queryParams['userId'];
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postFields, JSON_UNESCAPED_UNICODE));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, !empty($rawInput) ? $rawInput : json_encode($input ?: [], JSON_UNESCAPED_UNICODE));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }
    }

    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    // If cloud server is QR_READY / unlinked, check if local laptop has an already-linked Baileys session for the SAME userId and migrate it automatically
    $targetUid = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($queryParams['userId'] ?? 'default-saas-admin')) ?: 'default-saas-admin';
    $manualLogoutStamp = sys_get_temp_dir() . '/magaies_wa_manual_logout_' . $targetUid . '.stamp';
    $recentlyLoggedOut = file_exists($manualLogoutStamp) && (time() - (int)@file_get_contents($manualLogoutStamp)) < 3600;
    if (!$recentlyLoggedOut && !$err && $httpCode === 200 && ($endpoint === 'status' || $endpoint === 'qr') && !empty($response)) {
        $dec = @json_decode($response, true);
        if (is_array($dec) && empty($dec['phoneNumber']) && !in_array($dec['status'] ?? '', ['CONNECTED', 'INITIALIZING', 'CONNECTING', 'RECONNECTING'], true)) {
            if (migrateLocalBaileysSessionToCloud($targetUid)) {
                usleep(2500000); // Wait 2.5s for cloud socket to connect after import
                $chRetry = curl_init($cloudUrl);
                curl_setopt($chRetry, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($chRetry, CURLOPT_CONNECTTIMEOUT, 8);
                curl_setopt($chRetry, CURLOPT_TIMEOUT, 12);
                curl_setopt($chRetry, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($chRetry, CURLOPT_SSL_VERIFYHOST, false);
                $retryResp = curl_exec($chRetry);
                $retryCode = (int)curl_getinfo($chRetry, CURLINFO_HTTP_CODE);
                curl_close($chRetry);
                if ($retryCode === 200 && !empty($retryResp)) {
                    $response = $retryResp;
                }
            }
        }
    }

    return [
        'ok' => (!$err && $httpCode >= 200 && $httpCode < 500 && !empty($response)),
        'httpCode' => $httpCode ?: 200,
        'response' => $response,
        'error' => $err
    ];
}

// Helper: Verify caller identity for semi-public gateway endpoints (SMTP, WA proxy/tenant)
if (!function_exists('resolveAuthenticatedGatewayUser')) {
    function resolveAuthenticatedGatewayUser(PDO $pdo): ?array {
        $authHdr = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if ($authHdr === '' && function_exists('apache_request_headers')) {
            $hdrs = @apache_request_headers();
            $authHdr = is_array($hdrs) ? ($hdrs['Authorization'] ?? ($hdrs['authorization'] ?? '')) : '';
        }
        $tok = '';
        if (preg_match('/Bearer\s+(\S+)/i', $authHdr, $m)) $tok = trim($m[1]);
        elseif (!empty($_SERVER['HTTP_X_AUTH_TOKEN'])) $tok = trim((string)$_SERVER['HTTP_X_AUTH_TOKEN']);
        elseif (!empty($_COOKIE['saas_token'])) $tok = trim((string)$_COOKIE['saas_token']);
        elseif (!empty($_COOKIE['authToken'])) $tok = trim((string)$_COOKIE['authToken']);
        elseif (!empty($_COOKIE['mg_device_auth'])) $tok = trim((string)$_COOKIE['mg_device_auth']);
        elseif (!empty($_GET['token'])) $tok = trim((string)$_GET['token']);

        $saasSec = defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'SUPER_ADMIN_SECRET_2026');
        if ($tok !== '' && hash_equals((string)$saasSec, (string)$tok)) {
            $reqTid = (int)($_GET['tenant_id'] ?? ($_POST['tenant_id'] ?? ($_SERVER['HTTP_X_TENANT_ID'] ?? 0)));
            return ['tenant_id' => $reqTid, 'user_id' => 0, 'role' => 'superadmin', 'is_admin' => true, 'is_saas_admin' => true];
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FROM_LOCAL']) && !empty($_SERVER['HTTP_X_LOCAL_SYNC_SECRET']) && hash_equals((string)$saasSec, (string)$_SERVER['HTTP_X_LOCAL_SYNC_SECRET'])) {
            $reqTid = (int)($_SERVER['HTTP_X_TENANT_ID'] ?? ($_GET['tenant_id'] ?? 0));
            return ['tenant_id' => $reqTid, 'user_id' => 0, 'role' => 'admin', 'is_admin' => true, 'is_saas_admin' => false];
        }

        $activeClause = "(status IS NULL OR LOWER(status) NOT IN ('suspended','inactive','disabled','blocked','deleted')) AND (is_deleted = 0 OR is_deleted IS NULL)";
        if ($tok !== '' && strpos($tok, 'MGD1.') === 0) {
            $parts = explode('.', $tok);
            if (count($parts) === 3) {
                $hmacKey = (function_exists("mg_get_hmac_secret") ? mg_get_hmac_secret() : (function_exists("magaiees_offline_token_hmac_secret") ? magaiees_offline_token_hmac_secret() : (getenv("MAGAIEES_AUTH_HMAC_KEY") ?: hash("sha256", "MG_SOVEREIGN_HMAC_V2|" . (realpath(__DIR__ . (basename(__DIR__) === "api" || basename(__DIR__) === "includes" ? "/.." : "")) ?: __DIR__) . "|" . php_uname("n")))));
                $sigOk = hash_equals(hash_hmac('sha256', $parts[1], $hmacKey), $parts[2]);
                if (!$sigOk && function_exists('magaiees_offline_token_hmac_secret')) {
                    $sigOk = hash_equals(hash_hmac('sha256', $parts[1], magaiees_offline_token_hmac_secret()), $parts[2]);
                }
                if ($sigOk) {
                    $dec = json_decode(base64_decode(strtr($parts[1], '-_', '+/'), true) ?: '', true);
                    $tid = is_array($dec) ? (int)($dec['t'] ?? ($dec['tid'] ?? 0)) : 0;
                    $uid = is_array($dec) ? (int)($dec['u'] ?? ($dec['uid'] ?? 0)) : 0;
                    $role = is_array($dec) ? strtolower(trim((string)($dec['r'] ?? ($dec['role'] ?? 'user')))) : 'user';
                    if ($tid > 0 && (empty($dec['exp']) || (int)$dec['exp'] >= time())) {
                        if ($uid > 0) {
                            try {
                                $st = $pdo->prepare("SELECT id, role, status, is_deleted FROM users WHERE id = ? AND tenant_id = ? LIMIT 1");
                                $st->execute([$uid, $tid]);
                                $u = $st->fetch(PDO::FETCH_ASSOC);
                                if ($u) {
                                    $uSt = strtolower(trim((string)($u['status'] ?? 'active')));
                                    if (!empty($u['is_deleted']) || in_array($uSt, ['suspended','inactive','disabled','blocked','deleted'], true)) return null;
                                    if (!empty($u['role'])) $role = strtolower(trim((string)$u['role']));
                                }
                            } catch (Throwable $e) {}
                        }
                        return ['tenant_id' => $tid, 'user_id' => $uid, 'role' => $role, 'is_admin' => in_array($role, ['admin','manager','owner','superadmin','مدير','مدير النظام'], true)];
                    }
                }
            }
        }

        if ($tok !== '' && strpos($tok, 'MGD1.') !== 0 && strpos($tok, 'offline_token_') !== 0) {
            try {
                $st = $pdo->prepare("SELECT id, tenant_id, role FROM users WHERE token = ? AND (token_expires_at IS NULL OR token_expires_at > NOW()) AND {$activeClause} LIMIT 1");
                $st->execute([$tok]);
                $u = $st->fetch(PDO::FETCH_ASSOC);
                if ($u && !empty($u['tenant_id'])) {
                    $role = strtolower(trim((string)($u['role'] ?? 'user')));
                    return ['tenant_id' => (int)$u['tenant_id'], 'user_id' => (int)$u['id'], 'role' => $role, 'is_admin' => in_array($role, ['admin','manager','owner','superadmin','مدير','مدير النظام'], true)];
                }
            } catch (Throwable $e) {}
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start(['read_and_close' => true]);
        }
        $sessTid = (int)($_SESSION['mg_tenant_id'] ?? ($_SESSION['user']['tenant_id'] ?? 0));
        if ($sessTid > 0) {
            $role = strtolower(trim((string)($_SESSION['user']['role'] ?? 'user')));
            return ['tenant_id' => $sessTid, 'user_id' => (int)($_SESSION['mg_user_id'] ?? ($_SESSION['user']['id'] ?? 0)), 'role' => $role, 'is_admin' => in_array($role, ['admin','manager','owner','superadmin','مدير','مدير النظام'], true)];
        }
        return null;
    }
}

// ---------------------------------------------------------
// PUBLIC ROUTES (No token required)
// ---------------------------------------------------------

if ($resource === 'wa-tenant' || $resource === 'wa' || $action === 'wa-proxy') {
    $endpoint = ltrim($_GET['a2'] ?? $_GET['endpoint'] ?? $action ?? 'status', '/');
    if ($endpoint === 'wa-proxy' || $endpoint === 'wa-tenant' || $endpoint === 'wa') {
        $endpoint = 'status';
    }
    $waAuthUser = resolveAuthenticatedGatewayUser($pdo);
    // Require valid authentication for wa-proxy and privileged WhatsApp operations
    $waPrivileged = ($action === 'wa-proxy') || in_array(strtolower($endpoint), ['system-repair', 'import-session', 'logout', 'send', 'send-media', 'send-file', 'ocr', 'qr', 'restart', 'reset', 'delete-session'], true);
    if ($waPrivileged && !isLocalLaptopEnvironment()) {
        if (!$waAuthUser) {
            jsonResponse(['success' => false, 'error' => 'Unauthorized WhatsApp endpoint access'], 401);
        }
        $isAdminOnly = in_array(strtolower($endpoint), ['system-repair', 'import-session', 'logout', 'restart', 'reset', 'delete-session'], true);
        if ($isAdminOnly && empty($waAuthUser['is_admin'])) {
            jsonResponse(['success' => false, 'error' => 'Admin privileges required for this WhatsApp action'], 403);
        }
    }
    
    // Build query params for target NodeJS service
    $queryParams = $_GET;
    unset($queryParams['r'], $queryParams['a'], $queryParams['a2'], $queryParams['endpoint'], $queryParams['local_only']);
    
    // Resolve userId dynamically if provided via GET, POST, or JSON body — strictly isolating SaaS vs Company sessions
    if ($action === 'wa-proxy') {
        $waRole = strtolower(trim((string)($_GET['wa_role'] ?? $input['wa_role'] ?? 'otp')));
        $queryParams['userId'] = ($waRole === 'bourse') ? 'saas-bourse-wa' : 'default-saas-admin';
    } else {
        if (empty($queryParams['userId'])) {
            if (!empty($_POST['userId'])) {
                $queryParams['userId'] = $_POST['userId'];
            } elseif (!empty($input['userId'])) {
                $queryParams['userId'] = $input['userId'];
            }
        }
        if ($resource === 'wa-tenant') {
            $resolvedWaTid = !empty($waAuthUser['tenant_id']) ? (int)$waAuthUser['tenant_id'] : (function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $input) : 0);
            if ($resolvedWaTid <= 0 && isLocalLaptopEnvironment()) {
                $resolvedWaTid = (int)($_GET['tenant_id'] ?? ($_POST['tenant_id'] ?? ($input['tenant_id'] ?? 0)));
            }
            $reqUid = trim((string)($queryParams['userId'] ?? ''));
            $isAllowedSlot = ($resolvedWaTid > 0) && preg_match('/^wa_tenant_' . $resolvedWaTid . '(?:_[2-4])?$/i', $reqUid);
            if (empty($reqUid) || in_array($reqUid, ['default', 'default-saas-admin'], true) || ($resolvedWaTid > 0 && !$isAllowedSlot)) {
                if ($resolvedWaTid <= 0) {
                    jsonResponse(['success' => false, 'error' => 'غير مصرح: لم يتم تحديد معرف الشركة لجلسة الواتساب'], 401);
                }
                $reqSlot = (int)($_GET['slot'] ?? ($_POST['slot'] ?? ($input['slot'] ?? 1)));
                $queryParams['userId'] = 'wa_tenant_' . $resolvedWaTid . (($reqSlot >= 2 && $reqSlot <= 4) ? ('_' . $reqSlot) : '');
            }
        }
    }

    if ($endpoint === 'logout') {
        purgeLocalBaileysSessions($queryParams['userId'] ?? 'default-saas-admin');
    }

    // 24/7 Cloud-First WhatsApp Hub: When running on the local laptop, route WhatsApp through https://elsajana.com
    // so the session stays permanently alive on the cloud server 24/7 even when the laptop is turned off!
    // If the cloud hub is unreachable, crashed, or waiting for a new QR scan after logout, seamlessly fall back to local 127.0.0.1:3001
    if (isLocalLaptopEnvironment() && empty($_GET['local_only'])) {
        $curUidStamp = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($queryParams['userId'] ?? 'default-saas-admin')) ?: 'default-saas-admin';
        $manualLogoutStamp = sys_get_temp_dir() . '/magaies_wa_manual_logout_' . $curUidStamp . '.stamp';
        $inPostLogoutQrFlow = file_exists($manualLogoutStamp) && (time() - (int)@file_get_contents($manualLogoutStamp)) < 600;

        if ($endpoint === 'logout' || $endpoint === 'restart') {
            // Execute on cloud hub first (best effort), then also fall through to local 127.0.0.1:3001 so local QR generation starts immediately
            @proxyWhatsAppRequestToCloud($endpoint, $queryParams, $method, $rawInput, $input);
        } elseif (!$inPostLogoutQrFlow) {
            $cloudRes = proxyWhatsAppRequestToCloud($endpoint, $queryParams, $method, $rawInput, $input);
            if ($cloudRes['ok']) {
                $cloudDec = @json_decode($cloudRes['response'], true);
                $cloudHasError = is_array($cloudDec) && isset($cloudDec['success']) && $cloudDec['success'] === false;
                $cloudIsConnectedOrHasQr = is_array($cloudDec) && (
                    in_array($cloudDec['status'] ?? '', ['CONNECTED', 'AUTHENTICATED', 'INITIALIZING', 'CONNECTING', 'RECONNECTING', 'QR_READY'], true) ||
                    !empty($cloudDec['isConnected']) ||
                    !empty($cloudDec['qrCode'])
                );
                $isStatusOrQr = ($endpoint === 'status' || $endpoint === 'qr');
                if (!$cloudHasError && (!$isStatusOrQr || $cloudIsConnectedOrHasQr)) {
                    header('Content-Type: application/json; charset=UTF-8');
                    http_response_code($cloudRes['httpCode']);
                    echo $cloudRes['response'];
                    exit;
                }
            }
        }
    }

    startWhatsAppServiceIfNeeded(false, true);
    
    $queryString = http_build_query($queryParams);
    $url = 'http://127.0.0.1:3001/wa/' . $endpoint . ($queryString ? '?' . $queryString : '');
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if (!empty($_FILES)) {
            $postFields = $_POST;
            if (!isset($postFields['userId']) && !empty($queryParams['userId'])) {
                $postFields['userId'] = $queryParams['userId'];
            }
            foreach ($_FILES as $key => $file) {
                $postFields[$key] = new CURLFile($file['tmp_name'], $file['type'], $file['name']);
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        } elseif (!empty($_POST)) {
            // Forward FormData text fields (e.g. userId, phone, message) as JSON to Node
            $postFields = $_POST;
            if (!isset($postFields['userId']) && !empty($queryParams['userId'])) {
                $postFields['userId'] = $queryParams['userId'];
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postFields));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, !empty($rawInput) ? $rawInput : json_encode($input ?: []));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    
    if ($err && function_exists('forceRestartWhatsAppService') && forceRestartWhatsAppService(true)) {
        $chRetry = curl_init($url);
        curl_setopt($chRetry, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($chRetry, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($chRetry, CURLOPT_TIMEOUT, 7);
        if ($method === 'POST') {
            curl_setopt($chRetry, CURLOPT_POST, true);
            curl_setopt($chRetry, CURLOPT_POSTFIELDS, !empty($rawInput) ? $rawInput : json_encode($input ?: []));
            curl_setopt($chRetry, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }
        $response = curl_exec($chRetry);
        $httpCode = curl_getinfo($chRetry, CURLINFO_HTTP_CODE);
        $err = curl_error($chRetry);
        curl_close($chRetry);
    }
    
    if ($err) {
        jsonResponse(['success' => false, 'error' => 'فشل الاتصال بخادم الواتساب المحلي: ' . $err], 500);
    }

    // If local session just connected after QR scan on laptop, clear post-logout stamp and migrate session to 24/7 cloud hub
    if (isLocalLaptopEnvironment() && ($endpoint === 'status' || $endpoint === 'qr') && !empty($response)) {
        $localDec = @json_decode($response, true);
        if (is_array($localDec) && (($localDec['status'] ?? '') === 'CONNECTED' || !empty($localDec['isConnected']))) {
            $migUid = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($queryParams['userId'] ?? ($localDec['userId'] ?? 'default-saas-admin'))) ?: 'default-saas-admin';
            $manualLogoutStamp = sys_get_temp_dir() . '/magaies_wa_manual_logout_' . $migUid . '.stamp';
            if (file_exists($manualLogoutStamp)) {
                @unlink($manualLogoutStamp);
            }
            @migrateLocalBaileysSessionToCloud($migUid);
        }
    }
    
    header('Content-Type: application/json');
    http_response_code($httpCode ?: 200);
    echo $response;
    exit;
}

// ---------------------------------------------------------
// SMTP SETTINGS
// ---------------------------------------------------------
function saveSmtpConfigToDatabase($pdo, $payload, $tenantId = 0) {
    if (!$pdo || !is_array($payload)) return;
    try {
        @$pdo->exec("ALTER TABLE global_settings MODIFY COLUMN setting_value LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL");
    } catch (Throwable $e) {}

    $tid = (int)$tenantId;
    $cfgKey = ($tid > 0) ? ("tenant_{$tid}_smtp_config_json") : 'smtp_config_json';
    $bkpKey = ($tid > 0) ? ("tenant_{$tid}_backup_email") : 'backup_email';

    $existing = [];
    try {
        $st = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?)");
        $st->execute([$cfgKey, $bkpKey]);
        $rows = $st ? $st->fetchAll(PDO::FETCH_KEY_PAIR) : [];
        if (!empty($rows[$cfgKey])) {
            $dec = json_decode((string)$rows[$cfgKey], true);
            if (is_array($dec)) $existing = $dec;
        }
        if (empty($existing['backup_email']) && !empty($rows[$bkpKey])) {
            $existing['backup_email'] = trim((string)$rows[$bkpKey], "\"' ");
        }
    } catch (Throwable $e) {}

    $srv = isset($payload['smtpServer']) ? trim((string)$payload['smtpServer']) : (isset($payload['smtp_server']) ? trim((string)$payload['smtp_server']) : ($existing['smtp_server'] ?? ''));
    $prt = isset($payload['smtpPort']) ? trim((string)$payload['smtpPort']) : (isset($payload['smtp_port']) ? trim((string)$payload['smtp_port']) : ($existing['smtp_port'] ?? '587'));
    $usr = isset($payload['smtpUser']) ? trim((string)$payload['smtpUser']) : (isset($payload['smtp_user']) ? trim((string)$payload['smtp_user']) : ($existing['smtp_user'] ?? ''));
    $pas = (!empty($payload['smtpPass']) && $payload['smtpPass'] !== '********')
        ? trim((string)$payload['smtpPass'])
        : ((!empty($payload['smtp_pass']) && $payload['smtp_pass'] !== '********') ? trim((string)$payload['smtp_pass']) : ($existing['smtp_pass'] ?? ''));
    $bkp = isset($payload['backupEmail']) ? trim((string)$payload['backupEmail']) : (isset($payload['backup_email']) ? trim((string)$payload['backup_email']) : ($existing['backup_email'] ?? ''));
    $brv = isset($payload['brevoApiKey']) ? trim((string)$payload['brevoApiKey']) : (isset($payload['brevo_api_key']) ? trim((string)$payload['brevo_api_key']) : ($existing['brevo_api_key'] ?? ''));

    $jsonObj = json_encode([
        'smtp_server'   => $srv,
        'smtp_port'     => $prt ?: '587',
        'smtp_user'     => $usr,
        'smtp_pass'     => $pas,
        'backup_email'  => $bkp,
        'brevo_api_key' => $brv
    ], JSON_UNESCAPED_UNICODE);

    $stmt = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    try {
        $stmt->execute([$cfgKey, $jsonObj, $jsonObj]);
    } catch (Throwable $e) {}
    if ($bkp !== '') {
        try {
            $stmt->execute([$bkpKey, $bkp, $bkp]);
        } catch (Throwable $e) {}
    }
}

if ($resource === 'smtp_settings') {
    $smtpAuth = resolveAuthenticatedGatewayUser($pdo);
    if (!$smtpAuth || (empty($smtpAuth['tenant_id']) && empty($smtpAuth['is_saas_admin']))) {
        jsonResponse(['success' => false, 'error' => 'غير مصرح: المصادقة مطلوبة لإعدادات البريد الإلكتروني'], 401);
    }
    $smtpTid = (int)($smtpAuth['tenant_id'] ?? 0);
    if ($smtpTid <= 0 && !empty($smtpAuth['is_saas_admin'])) {
        $smtpTid = (int)($_GET['tenant_id'] ?? ($input['tenant_id'] ?? 0));
    }
    if ($smtpTid <= 0) {
        jsonResponse(['success' => false, 'error' => 'غير مصرح: معرف الشركة غير محدد'], 401);
    }
    $tenantSmtpKey = "tenant_{$smtpTid}_smtp_config_json";
    $tenantBkpKey = "tenant_{$smtpTid}_backup_email";

    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?)");
        $stmt->execute([$tenantSmtpKey, $tenantBkpKey]);
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_KEY_PAIR) : [];
        $cfgJson = !empty($rows[$tenantSmtpKey]) ? (json_decode((string)$rows[$tenantSmtpKey], true) ?: []) : [];
        $srv = (string)($cfgJson['smtp_server'] ?? '');
        $prt = (string)($cfgJson['smtp_port'] ?? '587');
        $usr = (string)($cfgJson['smtp_user'] ?? '');
        $pas = (string)($cfgJson['smtp_pass'] ?? '');
        $bkp = (string)($cfgJson['backup_email'] ?? trim((string)($rows[$tenantBkpKey] ?? ''), "\"' "));
        $brv = (string)($cfgJson['brevo_api_key'] ?? '');
        jsonResponse([
            'success'      => true,
            'tenant_id'    => $smtpTid,
            'smtpServer'   => $srv,
            'smtpPort'     => $prt,
            'smtpUser'     => $usr,
            'hasPassword'  => !empty($pas),
            'backupEmail'  => $bkp,
            'brevoApiKey'  => $brv
        ]);
    }
    if ($method === 'POST') {
        if (empty($smtpAuth['is_admin'])) {
            jsonResponse(['success' => false, 'error' => 'غير مصرح: صلاحية المدير مطلوبة لتعديل إعدادات البريد'], 403);
        }
        $payload = $input['payload'] ?? $input;
        if ($payload && is_array($payload)) {
            saveSmtpConfigToDatabase($pdo, $payload, $smtpTid);
        }
        jsonResponse(['success' => true, 'tenant_id' => $smtpTid]);
    }
}

// ---------------------------------------------------------
// EXCHANGE RATE (PUBLIC)
// ---------------------------------------------------------
if ($resource === 'exchange-rate' && $method === 'GET') {
    $resolvedRate = 5999.0;
    $resolvedMode = 'saas';
    try {
        $tidEx = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $input) : 0;
        if ($tidEx <= 0) {
            $reqH = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
            $partsH = explode('.', $reqH);
            if (count($partsH) >= 3 && !in_array($partsH[0], ['www', 'api', 'app', 'mail', 'cpanel'], true)) {
                $stSub = $pdo->prepare("SELECT id FROM tenants WHERE LOWER(subdomain) = ? LIMIT 1");
                $stSub->execute([$partsH[0]]);
                $tidEx = (int)($stSub->fetchColumn() ?: 0);
            }
        }
        if ($tidEx > 0) {
            $tKeysEx = ['tenant_rate_' . $tidEx, 'tenant_' . $tidEx . '_erp_currency_rates_v1', 'tenant_' . $tidEx . '_erp_rate_usd'];
            $stT = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?, ?)");
            $stT->execute($tKeysEx);
            $tRowsEx = $stT->fetchAll(PDO::FETCH_KEY_PAIR);
            $tRate = 0.0;
            $tMode = 'manual';
            if (!empty($tRowsEx[$tKeysEx[0]])) {
                $rawT = trim((string)$tRowsEx[$tKeysEx[0]]);
                if (is_numeric($rawT) && (float)$rawT > 1) {
                    $tRate = (float)$rawT;
                } else {
                    $decT = json_decode($rawT, true);
                    if (is_array($decT)) {
                        $tRate = (float)($decT['rateUSD'] ?? ($decT['current'] ?? ($decT['rate'] ?? 0)));
                        $tMode = (string)($decT['exchangeMode'] ?? 'manual');
                    }
                }
            }
            if ($tRate <= 1 && !empty($tRowsEx[$tKeysEx[1]])) {
                $decCrT = json_decode((string)$tRowsEx[$tKeysEx[1]], true);
                if (is_array($decCrT)) {
                    $tRate = (float)($decCrT['USD'] ?? ($decCrT['rate'] ?? ($decCrT['current'] ?? 0)));
                }
            }
            if ($tRate <= 1 && !empty($tRowsEx[$tKeysEx[2]]) && is_numeric($tRowsEx[$tKeysEx[2]])) {
                $tRate = (float)$tRowsEx[$tKeysEx[2]];
            }
            if ($tRate > 1) {
                jsonResponse(['rate' => $tRate, 'current' => $tRate, 'exchangeMode' => $tMode, 'tenant_id' => $tidEx, 'visible' => true]);
            }
        }
        $stmt_ex = $pdo->query("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN ('exchange_rate', 'erp_rate_usd', 'erp_currency_rates_v1')");
        $rows = $stmt_ex ? $stmt_ex->fetchAll(PDO::FETCH_KEY_PAIR) : [];
        if (!empty($rows['exchange_rate'])) {
            $val = trim((string)$rows['exchange_rate']);
            if (is_numeric($val) && (float)$val > 1) {
                $resolvedRate = (float)$val;
            } else {
                $dec = json_decode($val, true);
                if (is_array($dec)) {
                    $r = (float)($dec['rate'] ?? ($dec['current'] ?? ($dec['rateUSD'] ?? ($dec['USD'] ?? 0))));
                    if ($r > 1) $resolvedRate = $r;
                }
            }
        } elseif (!empty($rows['erp_rate_usd']) && is_numeric($rows['erp_rate_usd']) && (float)$rows['erp_rate_usd'] > 1) {
            $resolvedRate = (float)$rows['erp_rate_usd'];
        }
    } catch(Exception $e) {}
    jsonResponse(['rate' => $resolvedRate, 'current' => $resolvedRate, 'visible' => true]);
}

// ----------------------------------------------------------------------------------
// TENANT EXCHANGE RATE
// ---------------------------------------------------------
if ($resource === 'tenant-exchange-rate') {
    $tenant_id = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $input) : 0;
    $tenantKey = $tenant_id > 0 ? ('tenant_rate_' . $tenant_id) : '__none_rate__';
    $tenantCrKey = $tenant_id > 0 ? ('tenant_' . $tenant_id . '_erp_currency_rates_v1') : '__none_cr__';
    $tenantUsdKey = $tenant_id > 0 ? ('tenant_' . $tenant_id . '_erp_rate_usd') : '__none_usd__';
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?, ?, 'exchange_rate', 'erp_rate_usd')");
        $stmt->execute([$tenantKey, $tenantCrKey, $tenantUsdKey]);
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $payload = null;
        if (!empty($rows[$tenantKey])) {
            $val = $rows[$tenantKey];
            if (is_numeric($val) && (float)$val > 1) {
                $r = (float)$val;
                $payload = ['current' => $r, 'rate' => $r, 'rateUSD' => $r, 'visible' => true, 'history' => []];
            } else {
                $dec = json_decode($val, true);
                if (is_array($dec)) {
                    $r = (float)($dec['rateUSD'] ?? ($dec['current'] ?? ($dec['rate'] ?? 0)));
                    if ($r > 1) {
                        $dec['current'] = $r;
                        $dec['rate'] = $r;
                        $dec['rateUSD'] = $r;
                        $dec['visible'] = true;
                        $payload = $dec;
                    }
                }
            }
        }
        if (!$payload && !empty($rows[$tenantCrKey])) {
            $decCr = json_decode($rows[$tenantCrKey], true);
            if (is_array($decCr)) {
                $r = (float)($decCr['USD'] ?? ($decCr['rate'] ?? ($decCr['current'] ?? 0)));
                if ($r > 1) {
                    $payload = ['current' => $r, 'rate' => $r, 'rateUSD' => $r, 'visible' => true, 'history' => []];
                }
            }
        }
        if (!$payload && !empty($rows[$tenantUsdKey]) && is_numeric($rows[$tenantUsdKey]) && (float)$rows[$tenantUsdKey] > 1) {
            $r = (float)$rows[$tenantUsdKey];
            $payload = ['current' => $r, 'rate' => $r, 'rateUSD' => $r, 'visible' => true, 'history' => []];
        }
        if (!$payload && !empty($rows['exchange_rate'])) {
            $exObj = json_decode($rows['exchange_rate'], true);
            if (is_array($exObj)) {
                $r = (float)($exObj['rate'] ?? ($exObj['current'] ?? ($exObj['rateUSD'] ?? 0)));
                if ($r > 1) {
                    $payload = [
                        'current' => $r,
                        'rate' => $r,
                        'rateUSD' => $r,
                        'visible' => true,
                        'history' => $exObj['history'] ?? [],
                        'updatedAt' => round(microtime(true) * 1000)
                    ];
                }
            } elseif (is_numeric($rows['exchange_rate']) && (float)$rows['exchange_rate'] > 1) {
                $r = (float)$rows['exchange_rate'];
                $payload = ['current' => $r, 'rate' => $r, 'rateUSD' => $r, 'visible' => true, 'history' => []];
            }
        }
        if (!$payload && !empty($rows['erp_rate_usd']) && is_numeric($rows['erp_rate_usd'])) {
            $r = (float)$rows['erp_rate_usd'];
            $payload = ['current' => $r, 'rate' => $r, 'rateUSD' => $r, 'visible' => true, 'history' => []];
        }
        $topRate = is_array($payload) ? (float)($payload['rate'] ?? ($payload['current'] ?? 0)) : 0;
        jsonResponse(['success' => true, 'rate' => $topRate, 'current' => $topRate, 'visible' => true, 'payload' => $payload]);
    }
    if ($method === 'POST') {
        $rxAuthUser = resolveAuthenticatedGatewayUser($pdo);
        if (!$rxAuthUser || (int)($rxAuthUser['tenant_id'] ?? 0) <= 0) {
            jsonResponse(['success' => false, 'error' => 'Unauthorized exchange rate write'], 401);
        }
        $tenant_id = (int)$rxAuthUser['tenant_id'];
        $tenantKey = 'tenant_rate_' . $tenant_id;
        $tenantCrKey = 'tenant_' . $tenant_id . '_erp_currency_rates_v1';
        $tenantUsdKey = 'tenant_' . $tenant_id . '_erp_rate_usd';
        $payload = $input['payload'] ?? $input ?? null;
        if (is_array($payload)) {
            $newRate = (float)($payload['rateUSD'] ?? ($payload['current'] ?? ($payload['rate'] ?? 0)));
            if ($newRate > 1) {
                $payload['current'] = $newRate;
                $payload['rate'] = $newRate;
                $payload['rateUSD'] = $newRate;
                $payload['visible'] = true;
            }
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
            $stmt = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$tenantKey, $json, $json]);

            if ($newRate > 1) {
                $crPayload = json_encode(['USD' => $newRate, 'SDG' => 1], JSON_UNESCAPED_UNICODE);
                $stmt->execute([$tenantCrKey, $crPayload, $crPayload]);
                $stmt->execute([$tenantUsdKey, (string)$newRate, (string)$newRate]);

                // Only update global default keys for Tenant 12 so other tenants do not overwrite each other's exchange rates
                if ((int)$tenant_id === 12) {
                    $exPayload = json_encode([
                        'rate' => $newRate,
                        'current' => $newRate,
                        'rateUSD' => $newRate,
                        'visible' => true,
                        'trend' => 'up',
                        'history' => $payload['history'] ?? []
                    ], JSON_UNESCAPED_UNICODE);
                    $stmt->execute(['exchange_rate', $exPayload, $exPayload]);
                    $stmt->execute(['erp_rate_usd', (string)$newRate, (string)$newRate]);
                    $stmt->execute(['erp_currency_rates_v1', $crPayload, $crPayload]);
                }
            }
        }
        jsonResponse(['success' => true]);
    }
}

if ($resource === 'public' && $action === 'check-username' && $method === 'GET') {
    $uName = strtolower(trim($_GET['username'] ?? ''));
    if (empty($uName)) {
        jsonResponse(['exists' => false]);
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `users` WHERE LOWER(username) = ?");
    $stmt->execute([$uName]);
    $count = (int)$stmt->fetchColumn();
    jsonResponse(['exists' => ($count > 0)]);
}

if ($resource === 'public' && empty($action) && $method === 'GET') {
    $data = ['plans' => [], 'partners' => [], 'ads' => [], 'partners_enabled' => true];
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN ('saas_plans', 'saas_partners', 'saas_ads', 'saas_partners_enabled')");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            if ($row['setting_key'] === 'saas_plans') $data['plans'] = json_decode($row['setting_value'], true);
            if ($row['setting_key'] === 'saas_partners') $data['partners'] = json_decode($row['setting_value'], true);
            if ($row['setting_key'] === 'saas_ads') $data['ads'] = json_decode($row['setting_value'], true);
            if ($row['setting_key'] === 'saas_partners_enabled') $data['partners_enabled'] = ($row['setting_value'] === '1');
        }
    } catch (Exception $e) {}
    
    // Add default plans if empty
    if (empty($data['plans'])) {
        $data['plans'] = [
            ['id' => 1, 'name' => 'باقة الأساسية', 'price' => 50, 'maxUsers' => 5, 'storage' => 10],
            ['id' => 2, 'name' => 'باقة المتقدمة', 'price' => 120, 'maxUsers' => 20, 'storage' => 50],
            ['id' => 3, 'name' => 'باقة الشركات (VIP)', 'price' => 300, 'maxUsers' => 100, 'storage' => 200]
        ];
    }
    // Add default partners if empty
    if (empty($data['partners'])) {
        $data['partners'] = [
            ['id' => 1, 'name' => 'السيطرة', 'logo' => 'https://ui-avatars.com/api/?name=%D8%A7%D9%84%D8%B3%D9%8A%D8%B7%D8%B1%D8%A9&background=38bdf8&color=fff&size=100', 'link' => '#'],
            ['id' => 2, 'name' => 'مصنع الأسعد', 'logo' => 'https://ui-avatars.com/api/?name=%D9%85%D8%B5%D9%86%D8%B9+%D8%A7%D9%84%D8%A3%D8%B3%D8%B9%D8%AF&background=818cf8&color=fff&size=100', 'link' => '#'],
            ['id' => 3, 'name' => 'أوميغا', 'logo' => 'https://ui-avatars.com/api/?name=%D8%A3%D9%88%D9%85%D9%8A%D8%BA%D8%A7&background=10b981&color=fff&size=100', 'link' => '#'],
            ['id' => 4, 'name' => 'بنك الخرطوم', 'logo' => 'https://ui-avatars.com/api/?name=%D8%A8%D9%86%D9%83+%D8%A7%D9%84%D8%AE%D8%B1%D8%B7%D9%88%D9%85&background=f59e0b&color=fff&size=100', 'link' => '#'],
            ['id' => 5, 'name' => 'بنك المزارع', 'logo' => 'https://ui-avatars.com/api/?name=%D8%A8%D9%86%D9%83+%D8%A7%D9%84%D9%85%D8%B2%D8%A7%D8%B1%D8%B9&background=ef4444&color=fff&size=100', 'link' => '#']
        ];
    }
    jsonResponse($data);
}

// TEMP DEBUG: ?r=debug&token=YOUR_TOKEN
if ($resource === 'debug' && $method === 'GET') {
    $reqToken = $_GET['token'] ?? '';
    $saasDbgSecret = defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : getenv('SAAS_ADMIN_TOKEN');
    if (!$saasDbgSecret) jsonResponse(['error' => 'Debug token not configured in .env'], 403);
    if ($reqToken !== $saasDbgSecret) {
        jsonResponse(['error' => 'Unauthorized'], 401);
    }
    $dbg = [
        'db_connected' => false,
        'tables' => [],
        'tenants_count' => 0,
        'tenants_sample' => [],
        'request_uri' => $_SERVER['REQUEST_URI'],
        'path_info' => $_SERVER['PATH_INFO'] ?? 'N/A',
        'env_db_host' => getenv('DB_HOST') ?: 'NOT SET',
        'env_db_name' => getenv('DB_NAME') ?: 'NOT SET',
        'token_match' => ($reqToken === $saasDbgSecret) ? 'YES' : 'NO',
    ];
    try {
        $dbg['db_connected'] = true;
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $dbg['tables'] = $tables;
        if (in_array('tenants', $tables)) {
            $dbg['tenants_count'] = (int)$pdo->query("SELECT COUNT(*) FROM tenants")->fetchColumn();
            $dbg['tenants_sample'] = $pdo->query("SELECT id, company_name, subdomain, owner_name, status, valid_until FROM tenants LIMIT 5")->fetchAll();
        } else {
            $dbg['tenants_table_exists'] = false;
        }
    } catch (Exception $e) {
        $dbg['db_error'] = $e->getMessage();
    }
    jsonResponse($dbg);
}




// Public: Check Uniqueness Globally
if ($resource === 'public' && $action === 'check-unique' && $method === 'GET') {
    $field = $_GET['field'] ?? '';
    $value = $_GET['value'] ?? '';
    if (empty($field) || empty($value)) {
        jsonResponse(['success' => false, 'error' => 'Field and value required'], 400);
    }
    
    $exists = false;
    if ($field === 'username') {
        $chkTenantId = (int)($_GET['tenant_id'] ?? 0);
        if ($chkTenantId > 0) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND username = ?");
            $stmt->execute([$chkTenantId, $value]);
            $exists = ($stmt->fetchColumn() > 0);
        } else {
            // New isolated company registration: any admin username (e.g. mmm, admin) is allowed per tenant!
            $exists = false;
        }
    } elseif ($field === 'subdomain') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tenants WHERE subdomain = ?");
        $stmt->execute([$value]);
        $exists = ($stmt->fetchColumn() > 0);
    } elseif ($field === 'email' || $field === 'phone') {
        // Multi-Tenant Isolation Policy: Same person/phone/email may own or belong to unlimited independent companies!
        $exists = false;
    } else {
        jsonResponse(['success' => false, 'error' => 'Invalid field'], 400);
    }
    
    jsonResponse(['success' => true, 'exists' => $exists]);
}

// Public: Send WhatsApp Inquiry to Support Number
if ($resource === 'public' && $action === 'send-inquiry' && $method === 'POST') {
    $msgText = $input['message'] ?? '';
    $companyName = $input['company_name'] ?? '';
    $ownerName = $input['owner_name'] ?? '';
    $ownerPhone = $input['owner_phone'] ?? '';
    
    if (empty($msgText)) {
        jsonResponse(['success' => false, 'error' => 'Message is required'], 400);
    }
    
    $supportNumber = '249113981477';
    
    $fullMessage = "🔔 *استفسار جديد من صفحة التسجيل* 🔔\n\n";
    $fullMessage .= "📝 *الرسالة:*\n" . $msgText . "\n\n";
    $fullMessage .= "🏢 *الشركة:* " . ($companyName ?: 'غير محدد') . "\n";
    $fullMessage .= "👤 *المالك:* " . ($ownerName ?: 'غير محدد') . "\n";
    $fullMessage .= "📞 *هاتف المالك:* " . ($ownerPhone ?: 'غير محدد') . "\n";
    
    $payload = json_encode([
        'userId' => 'default-saas-admin',
        'phone' => $supportNumber,
        'message' => $fullMessage
    ]);
    
    startWhatsAppServiceIfNeeded();
    
    $ch = curl_init('http://127.0.0.1:3001/wa/send');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($payload)
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    
    if ($err) {
        jsonResponse(['success' => false, 'error' => 'فشل إرسال الرسالة: ' . $err], 500);
    }
    
    $data = json_decode($response, true);
    if (!empty($data['success'])) {
        jsonResponse(['success' => true]);
    }
    jsonResponse(['success' => false, 'error' => $data['error'] ?? 'فشل إرسال الاستفسار'], 500);
}

function getWhatsAppNodeCommand() {
    if (stristr(PHP_OS, 'WIN')) {
        if (file_exists('C:\\Program Files\\nodejs\\node.exe')) {
            return 'C:\\Program Files\\nodejs\\node.exe';
        }
        $whereNode = trim(shell_exec('where node 2>NUL') ?: '');
        if (!empty($whereNode)) {
            $lines = explode("\n", str_replace("\r", "", $whereNode));
            if (!empty($lines[0])) return trim($lines[0]);
        }
        return 'node';
    }
    
    $nodeCheck = shell_exec('which node 2>&1');
    if (!empty($nodeCheck) && strpos($nodeCheck, 'not found') === false && strpos($nodeCheck, 'no node') === false) {
        return 'node';
    }
    
    $nodejsCheck = shell_exec('which nodejs 2>&1');
    if (!empty($nodejsCheck) && strpos($nodejsCheck, 'not found') === false && strpos($nodejsCheck, 'no nodejs') === false) {
        return 'nodejs';
    }
    
    if (file_exists('/usr/bin/node')) return '/usr/bin/node';
    if (file_exists('/usr/bin/nodejs')) return '/usr/bin/nodejs';
    if (file_exists('/usr/local/bin/node')) return '/usr/local/bin/node';
    
    return 'node';
}

function isWhatsAppServiceProcessRunning() {
    $connection = @fsockopen('127.0.0.1', 3001, $errno, $errstr, 0.2);
    if (is_resource($connection)) {
        fclose($connection);
        return true;
    }
    return false;
}

function ensureBaileysNodeCompatibility() {
    $targets = [
        __DIR__ . '/node_modules/@whiskeysockets/baileys/lib/Defaults/index.js',
        __DIR__ . '/node_modules/@whiskeysockets/baileys/lib/Utils/generics.js',
    ];
    foreach ($targets as $f) {
        if (is_file($f)) {
            $content = @file_get_contents($f);
            if ($content && preg_match("/import\s+(\w+)\s+from\s+'([^']+)'\s+(?:with|assert)\s*\{\s*type:\s*'json'\s*\};/", $content)) {
                $patched = preg_replace(
                    "/import\s+(\w+)\s+from\s+'([^']+)'\s+(?:with|assert)\s*\{\s*type:\s*'json'\s*\};/",
                    "import { createRequire as __cr_$1 } from 'module'; const $1 = __cr_$1(import.meta.url)('$2');",
                    $content
                );
                if ($patched && $patched !== $content) {
                    @file_put_contents($f, $patched);
                }
            }
        }
    }
    $cryptoFile = __DIR__ . '/node_modules/@whiskeysockets/baileys/lib/Utils/crypto.js';
    if (is_file($cryptoFile)) {
        $cContent = @file_get_contents($cryptoFile);
        if ($cContent && strpos($cContent, '__wc') === false && strpos($cContent, 'const { subtle } = globalThis.crypto;') !== false) {
            $cPatched = str_replace(
                'const { subtle } = globalThis.crypto;',
                "import { webcrypto as __wc } from 'crypto'; if (!globalThis.crypto) globalThis.crypto = __wc; const { subtle } = globalThis.crypto;",
                $cContent
            );
            @file_put_contents($cryptoFile, $cPatched);
        }
    }
}

function forceRestartWhatsAppService($allowLocalFallback = false) {
    if (!$allowLocalFallback && function_exists('isLocalLaptopEnvironment') && isLocalLaptopEnvironment() && empty($_GET['force_local_wa'])) {
        return false;
    }
    @unlink(__DIR__ . '/whatsapp_starting.lock');
    if (!stristr(PHP_OS, 'WIN')) {
        @shell_exec('sudo -n pkill -9 -f "[w]hatsapp-service" >/dev/null 2>&1; pkill -9 -f "[w]hatsapp-service" >/dev/null 2>&1; sudo -n fuser -k -9 3001/tcp >/dev/null 2>&1 || true');
        usleep(400000);
    }
    return startWhatsAppServiceIfNeeded(true, $allowLocalFallback);
}

function startWhatsAppServiceIfNeeded($forceSpawn = false, $allowLocalFallback = false) {
    // Only block local spawn when neither $allowLocalFallback nor force_local_wa is set
    if (!$allowLocalFallback && function_exists('isLocalLaptopEnvironment') && isLocalLaptopEnvironment() && empty($_GET['force_local_wa'])) {
        return false;
    }
    if (!$forceSpawn && isWhatsAppServiceProcessRunning()) {
        return true;
    }
    
    // Lock file to prevent concurrent spawns
    $lockFile = __DIR__ . '/whatsapp_starting.lock';
    if (file_exists($lockFile)) {
        $mtime = filemtime($lockFile);
        if (time() - $mtime < 10) {
            usleep(300000);
            if (isWhatsAppServiceProcessRunning()) {
                return true;
            }
            return false;
        }
    }
    
    file_put_contents($lockFile, time());
    ensureBaileysNodeCompatibility();
    
    $cmd = getWhatsAppNodeCommand();
    $serviceFile = file_exists(__DIR__ . '/whatsapp-service.mjs') 
        ? 'whatsapp-service.mjs' 
        : 'whatsapp-service.js';
    
    try {
        if (stristr(PHP_OS, 'WIN')) {
            // Non-blocking detached launch on Windows (never block HTTP request with pclose/popen inherited handles)
            if (class_exists('COM')) {
                $wsh = new COM('WScript.Shell');
                $wsh->Run('"' . $cmd . '" "' . __DIR__ . '\\' . $serviceFile . '"', 0, false);
            } elseif (function_exists('exec')) {
                $psCmd = 'powershell -NoProfile -WindowStyle Hidden -Command "Start-Process -FilePath \'' . str_replace("'", "''", $cmd) . '\' -ArgumentList \'' . str_replace("'", "''", __DIR__ . '\\' . $serviceFile) . '\' -WindowStyle Hidden"';
                @exec($psCmd);
            }
        } else {
            if (function_exists('exec')) {
                @exec("nohup \"$cmd\" \"" . __DIR__ . "/" . $serviceFile . "\" >/dev/null 2>&1 < /dev/null &");
            }
        }
    } catch (\Throwable $eSpawn) {}
    
    // Poll up to 3.6 seconds (in 300ms steps) for node to bind port 3001
    for ($w = 0; $w < 12; $w++) {
        usleep(300000);
        if (isWhatsAppServiceProcessRunning()) {
            break;
        }
    }
    @unlink($lockFile);
    
    return isWhatsAppServiceProcessRunning();
}

function translateOtpErrorAr($rawErr, $channel = 'whatsapp') {
    $e = trim((string)$rawErr);
    if ($e === '') {
        if ($channel === 'sms') return 'تعذر إرسال رمز التحقق عبر الرسالة النصية (SMS) حالياً، يرجى التحقق من الرقم أو اختيار الواتساب/البريد الإلكتروني.';
        return ($channel === 'email') ? 'تعذر إرسال رمز التحقق إلى البريد الإلكتروني حالياً، يرجى المحاولة بعد قليل.' : 'تعذر إرسال رمز التحقق عبر الواتساب حالياً، يرجى التحقق من رقم الواتساب أو اختيار البريد الإلكتروني.';
    }
    if (preg_match('/[\x{0600}-\x{06FF}]/u', $e)) return $e;
    $low = strtolower($e);
    if ($channel === 'sms') {
        if (strpos($low, 'invalid') !== false || strpos($low, 'unauth') !== false || strpos($low, '401') !== false) return 'بيانات الربط مع بوابة الرسائل النصية (SMS) غير صحيحة؛ يرجى مراجعتها من لوحة الإدارة.';
        if (strpos($low, 'rejected') !== false || strpos($low, 'balance') !== false || strpos($low, 'credit') !== false) return 'رصيد بوابة الرسائل النصية (SMS) غير كافٍ حالياً؛ يرجى اختيار الواتساب أو البريد الإلكتروني.';
        if (strpos($low, 'timed out') !== false || strpos($low, 'timeout') !== false || strpos($low, 'connect') !== false || strpos($low, 'refused') !== false) return 'تعذر الاتصال ببوابة الرسائل النصية (SMS) حالياً؛ يرجى تجربة الواتساب أو البريد الإلكتروني.';
        return 'تعذر إرسال رمز التحقق عبر رسالة SMS حالياً، يرجى التحقق من الرقم أو اختيار الواتساب/البريد الإلكتروني.';
    }
    if (strpos($low, 'not registered') !== false || strpos($low, 'exists') !== false || strpos($low, 'jid') !== false) return 'رقم الهاتف المسجل غير مرتبط بحساب واتساب فعّال؛ يرجى اختيار الاستعادة عبر البريد الإلكتروني أو مراجعة الرقم.';
    if (strpos($low, 'not connected') !== false || strpos($low, 'disconnected') !== false || strpos($low, 'qr') !== false || strpos($low, 'session') !== false) return 'بوابة إرسال واتساب قيد إعادة الاتصال التلقائي حالياً؛ يرجى المحاولة بعد ثوانٍ أو اختيار الاستعادة عبر البريد الإلكتروني.';
    if (strpos($low, 'timed out') !== false || strpos($low, 'timeout') !== false || strpos($low, 'connect') !== false || strpos($low, 'refused') !== false) return 'تعذر الاتصال بخدمة الإرسال الفوري لحظياً؛ يرجى إعادة المحاولة أو استخدام البريد الإلكتروني.';
    if (strpos($low, 'smtp') !== false || strpos($low, 'mail') !== false) return 'تعذر إرسال رسالة البريد الإلكتروني حالياً؛ يرجى تجربة الاستعادة عبر الواتساب أو المحاولة مجدداً.';
    return ($channel === 'email') ? 'تعذر إرسال رمز التحقق عبر البريد الإلكتروني حالياً، يرجى المحاولة مجدداً.' : 'تعذر إرسال رمز التحقق عبر الواتساب حالياً، يرجى التحقق من الرقم أو المحاولة عبر البريد الإلكتروني.';
}

function sendWhatsAppOTP($phone, $otp, $purpose = 'التسجيل') {
    try {
    $message = "🛡️ *منظومة السيطرة السيادية (AL-SAYTARA Sovereign)*\n\nرمز التحقق (OTP) الخاص بك لـ {$purpose} هو: *" . $otp . "*\n\n⏳ تنتهي صلاحية الرمز خلال 15 دقيقة. يرجى عدم مشاركته مع أي شخص حفاظاً على أمن حسابك.";
    
    // Clean and normalize phone number
    $phone = normalizePhoneNumber($phone);
    if (strlen($phone) < 9) {
        return ['success' => false, 'permanent' => true, 'error' => 'رقم الواتساب غير مكتمل أو غير صالح.'];
    }
    
    $payload = json_encode([
        'userId' => 'default-saas-admin',
        'phone' => $phone,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);

    if (function_exists('isLocalLaptopEnvironment') && isLocalLaptopEnvironment()) {
        $cloudRes = proxyWhatsAppRequestToCloud('send', ['userId' => 'default-saas-admin'], 'POST', $payload, json_decode($payload, true));
        if ($cloudRes['ok']) {
            $cloudData = json_decode($cloudRes['response'], true);
            if (!empty($cloudData['success'])) {
                return ['success' => true];
            }
            $cErrLow = strtolower((string)($cloudData['error'] ?? ''));
            if (strpos($cErrLow, 'not registered') !== false || strpos($cErrLow, 'not on whatsapp') !== false || strpos($cErrLow, 'invalid') !== false || strpos($cErrLow, 'jid') !== false || strpos((string)($cloudData['error'] ?? ''), 'غير مسجل') !== false) {
                return ['success' => false, 'permanent' => true, 'error' => translateOtpErrorAr($cloudData['error'] ?? '', 'whatsapp')];
            }
        }
        if (!isWhatsAppServiceProcessRunning()) {
            return ['success' => false, 'error' => translateOtpErrorAr($cloudRes['error'] ?? '', 'whatsapp')];
        }
    } else {
        startWhatsAppServiceIfNeeded(false, true);
    }
    $tryLocalSend = function($timeoutSec = 9) use ($payload) {
        $ch = curl_init('http://127.0.0.1:3001/wa/send');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Content-Length: ' . strlen($payload)],
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => 3
        ]);
        $resp = curl_exec($ch);
        $cErr = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [$resp, $cErr, $code];
    };

    [$response, $err, $httpCode] = $tryLocalSend(9);
    $data = $response ? json_decode($response, true) : null;
    if (!$err && !empty($data['success'])) {
        return ['success' => true];
    }

    // Fast-fail permanent recipient errors (not on WhatsApp / invalid number) — zero wasted wait!
    $rawErrLow = strtolower((string)($data['error'] ?? ''));
    $isPermanentRecipientErr = (!$err && ($httpCode === 400 || $httpCode === 404 || strpos($rawErrLow, 'not registered') !== false || strpos($rawErrLow, 'not on whatsapp') !== false || strpos($rawErrLow, 'invalid') !== false || strpos($rawErrLow, 'jid') !== false || strpos((string)($data['error'] ?? ''), 'غير مسجل') !== false));
    if ($isPermanentRecipientErr) {
        return ['success' => false, 'permanent' => true, 'error' => translateOtpErrorAr($data['error'] ?? '', 'whatsapp')];
    }

    // Automatic self-healing wake-up & fast retry ONLY for transient transport/session errors
    startWhatsAppServiceIfNeeded(true, true);
    $ctx = stream_context_create(['http' => ['timeout' => 3]]);
    @file_get_contents('http://127.0.0.1:3001/wa/status?userId=default-saas-admin', false, $ctx);
    usleep(800000);
    [$response, $err] = $tryLocalSend(8);
    if ($err) {
        return ['success' => false, 'error' => translateOtpErrorAr($err, 'whatsapp')];
    }
    $data = json_decode($response, true);
    if (!empty($data['success'])) {
        return ['success' => true];
    }
    return ['success' => false, 'error' => translateOtpErrorAr($data['error'] ?? '', 'whatsapp')];
    } catch (\Throwable $eWa) {
        return ['success' => false, 'error' => translateOtpErrorAr($eWa->getMessage(), 'whatsapp')];
    }
}

function ensureOtpTableSchema($pdo) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS otp_verifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL,
            otp VARCHAR(10) NOT NULL,
            is_used TINYINT(1) DEFAULT 0,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_email_otp (email, otp)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $chkOtpCol = $pdo->query("SHOW COLUMNS FROM otp_verifications LIKE 'is_used'");
        if ($chkOtpCol && $chkOtpCol->rowCount() === 0) {
            $pdo->exec("ALTER TABLE otp_verifications ADD COLUMN is_used TINYINT(1) DEFAULT 0");
        }
        $chkModeCol = $pdo->query("SHOW COLUMNS FROM otp_verifications LIKE 'channel_mode'");
        if ($chkModeCol && $chkModeCol->rowCount() === 0) {
            $pdo->exec("ALTER TABLE otp_verifications ADD COLUMN channel_mode VARCHAR(32) DEFAULT 'verified'");
        }
        $chkAttCol = $pdo->query("SHOW COLUMNS FROM otp_verifications LIKE 'attempts'");
        if ($chkAttCol && $chkAttCol->rowCount() === 0) {
            $pdo->exec("ALTER TABLE otp_verifications ADD COLUMN attempts TINYINT UNSIGNED DEFAULT 0");
        }
    } catch (\Throwable $e) {}
}

function mg_otp_enforce_send_rate_limit(PDO $pdo, string $scope, string $targetKey): void {
    try {
        if (function_exists('mg_cyber_check_rate_limit')) {
            $rl = mg_cyber_check_rate_limit($pdo, $scope, $targetKey);
            if (empty($rl['allowed'])) {
                jsonResponse(['success' => false, 'rate_limited' => true, 'wait_seconds' => (int)$rl['wait_seconds'], 'error' => $rl['message']], 429);
            }
        }
        $ip = function_exists('mg_cyber_client_ip') ? mg_cyber_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $cleanTarget = strtolower(trim($targetKey));
        // Cooldown: prevent flooding identical target within 30 seconds
        $stCool = $pdo->prepare("SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age_sec FROM otp_verifications WHERE LOWER(TRIM(email)) = ? ORDER BY id DESC LIMIT 1");
        $stCool->execute([$cleanTarget]);
        $age = $stCool->fetchColumn();
        if ($age !== false && (int)$age >= 0 && (int)$age < 30) {
            $wait = 30 - (int)$age;
            jsonResponse(['success' => false, 'rate_limited' => true, 'wait_seconds' => $wait, 'error' => "🛡️ يرجى الانتظار {$wait} ثانية قبل إعادة طلب رمز تحقق جديد."], 429);
        }
        // Burst cap: max 5 OTP requests per 15 minutes per target
        $stCnt = $pdo->prepare("SELECT COUNT(*) FROM otp_verifications WHERE LOWER(TRIM(email)) = ? AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
        $stCnt->execute([$cleanTarget]);
        if ((int)$stCnt->fetchColumn() >= 5) {
            if (function_exists('mg_cyber_log_threat')) {
                mg_cyber_log_threat($pdo, 0, 'HIGH', 'OTP_FLOOD_BLOCKED', "حظر إغراق طلبات OTP للهدف: {$cleanTarget} من {$ip}", ['scope' => $scope, 'target' => $cleanTarget], $cleanTarget);
            }
            jsonResponse(['success' => false, 'rate_limited' => true, 'wait_seconds' => 300, 'error' => '🛡️ تجاوزت الحد المسموح لطلبات رمز التحقق (5 محاولات خلال 15 دقيقة). يرجى المحاولة بعد 5 دقائق.'], 429);
        }
    } catch (\Throwable $e) {}
}

function findUserForPasswordReset($pdo, $identity) {
    $identity = strtr(trim((string)$identity), [
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'
    ]);
    if ($identity === '' || strtolower($identity) === 'null') return null;

    $cleanIdentity = strtolower($identity);
    // Only treat identity as a phone candidate when it contains NO letters, NO '@', and at least 7 digits
    $isPhoneCandidate = (strpos($identity, '@') === false) && !preg_match('/[A-Za-z\x{0600}-\x{06FF}]/u', $identity);
    $cleanPhone = $isPhoneCandidate ? normalizePhoneNumber($identity) : '';
    $digitsOnly = $isPhoneCandidate ? preg_replace('/\D+/', '', $cleanPhone ?: $identity) : '';
    if (strlen($digitsOnly) < 7) {
        $cleanPhone = '';
        $digitsOnly = '';
    }
    $last9 = (strlen($digitsOnly) >= 9) ? substr($digitsOnly, -9) : '';

    $whereParts = [
        "NULLIF(LOWER(TRIM(u.username)), '') = ?",
        "NULLIF(LOWER(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(u.data, '$.username')), ''))), '') = ?",
        "NULLIF(LOWER(TRIM(t.owner_email)), '') = ?",
        "NULLIF(LOWER(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(u.data, '$.email')), ''))), '') = ?"
    ];
    $params = [$cleanIdentity, $cleanIdentity, $cleanIdentity, $cleanIdentity];

    if ($cleanPhone !== '') {
        $whereParts[] = "NULLIF(TRIM(t.owner_phone), '') = ?";
        $whereParts[] = "NULLIF(TRIM(t.owner_phone), '') = ?";
        $whereParts[] = "NULLIF(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(u.data, '$.phone')), '')), '') = ?";
        $whereParts[] = "NULLIF(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(u.data, '$.phone')), '')), '') = ?";
        $params[] = $identity;
        $params[] = $cleanPhone;
        $params[] = $identity;
        $params[] = $cleanPhone;
    }
    if (strlen($last9) === 9) {
        $whereParts[] = "(CHAR_LENGTH(REPLACE(REPLACE(REPLACE(COALESCE(t.owner_phone, ''), '+', ''), ' ', ''), '-', '')) >= 9 AND RIGHT(REPLACE(REPLACE(REPLACE(COALESCE(t.owner_phone, ''), '+', ''), ' ', ''), '-', ''), 9) = ?)";
        $whereParts[] = "(CHAR_LENGTH(REPLACE(REPLACE(REPLACE(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(u.data, '$.phone')), ''), '+', ''), ' ', ''), '-', '')) >= 9 AND RIGHT(REPLACE(REPLACE(REPLACE(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(u.data, '$.phone')), ''), '+', ''), ' ', ''), '-', ''), 9) = ?)";
        $params[] = $last9;
        $params[] = $last9;
    }

    $sql = "SELECT u.id, u.username, u.role, u.data,
                   COALESCE(NULLIF(NULLIF(TRIM(JSON_UNQUOTE(JSON_EXTRACT(u.data, '$.email'))), ''), 'null'), t.owner_email) AS email,
                   COALESCE(NULLIF(NULLIF(TRIM(JSON_UNQUOTE(JSON_EXTRACT(u.data, '$.phone'))), ''), 'null'), t.owner_phone) AS phone
            FROM users u
            JOIN tenants t ON u.tenant_id = t.id
            WHERE " . implode("\n               OR ", $whereParts) . "
            ORDER BY (LOWER(TRIM(u.username)) = ?) DESC, (u.role = 'admin' OR u.role = 'مدير النظام') DESC, u.id ASC LIMIT 1";
    $params[] = $cleanIdentity;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// Public: Registration Config (Live OTP On/Off Toggle & SMS availability controlled from SaaS Admin)
if ($resource === 'public' && $action === 'registration-config' && $method === 'GET') {
    $otpEnabled = true;
    try {
        $stCfg = $pdo->query("SELECT setting_value FROM global_settings WHERE setting_key = 'registration_otp_enabled' LIMIT 1");
        $v = $stCfg ? $stCfg->fetchColumn() : false;
        if ($v !== false && ($v === '0' || strtolower((string)$v) === 'false')) {
            $otpEnabled = false;
        }
    } catch (\Throwable $e) {}
    $smsPublic = class_exists('SmsService') ? SmsService::getSafePublicConfig($pdo) : ['enabled' => false, 'provider' => 'datasoft'];
    jsonResponse([
        'success' => true,
        'otp_enabled' => $otpEnabled,
        'sms_otp_enabled' => !empty($smsPublic['enabled']),
        'sms_provider' => $smsPublic['provider'] ?? 'datasoft'
    ]);
}

// Public: Send OTP
if ($resource === 'public' && $action === 'send-otp' && $method === 'POST') {
    ensureOtpTableSchema($pdo);
    $email = trim($input['email'] ?? '');
    $phone = normalizePhoneNumber(trim($input['phone'] ?? ''));
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'error' => 'البريد الإلكتروني غير صالح'], 400);
    }
    if (is_disposable_email($email)) {
        jsonResponse(['success' => false, 'error' => 'لا يُسمح باستخدام البريد المؤقت للتسجيل'], 400);
    }

    mg_otp_enforce_send_rate_limit($pdo, 'otp_send_register', $email);
    
    $otp = sprintf("%06d", random_int(100000, 999999));
    
    $stmt = $pdo->prepare("INSERT INTO otp_verifications (email, otp, is_used, channel_mode, attempts, expires_at) VALUES (?, ?, 0, 'verified', 0, DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
    $stmt->execute([$email, $otp]);
    $otpRowId = (int)$pdo->lastInsertId();
    
    $channel = trim($input['channel'] ?? 'whatsapp');

    if (!empty($input['smtp_config']) && is_array($input['smtp_config'])) {
        saveSmtpConfigToDatabase($pdo, $input['smtp_config']);
    }

    // 3-Tier Zero-Downtime Preventive OTP Governance: Verified Primary -> Verified Secondary (SMS / WhatsApp / Email) -> Sovereign Self-Healing Auto-Fallback
    $safeEmailOtp = function() use ($email, $otp, $pdo) {
        try { return EmailService::sendOTP($email, $otp, $pdo); }
        catch (\Throwable $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    };
    $smsPublicCfg = class_exists('SmsService') ? SmsService::getSafePublicConfig($pdo) : ['enabled' => false, 'auto_failover' => false];
    $safeSmsOtp = function() use ($pdo, $phone, $otp) {
        if (!class_exists('SmsService') || empty($phone)) return ['success' => false, 'error' => 'SMS غير متاح'];
        try { return SmsService::sendOTP($pdo, $phone, $otp, 'التسجيل'); }
        catch (\Throwable $e) { return ['success' => false, 'error' => $e->getMessage()]; }
    };

    if ($channel === 'sms') {
        $smsResult = $safeSmsOtp();
        if (!empty($smsResult['success'])) {
            jsonResponse(['success' => true, 'channel_used' => 'sms', 'sms_provider' => $smsResult['provider'] ?? '', 'governance_tier' => 1, 'message' => 'تم إرسال رمز التحقق (OTP) عبر رسالة نصية (SMS) إلى هاتفك بنجاح!']);
        }
        if (!empty($phone)) {
            $waResult = sendWhatsAppOTP($phone, $otp);
            if (!empty($waResult['success'])) {
                jsonResponse(['success' => true, 'channel_used' => 'whatsapp', 'auto_failover' => true, 'governance_tier' => 2, 'message' => 'تم التحويل التلقائي وإرسال رمز التحقق إلى حساب الواتساب الخاص بك بنجاح!']);
            }
        }
        $emailResult = $safeEmailOtp();
        if (!empty($emailResult['success']) && !empty($emailResult['verified_delivery'])) {
            jsonResponse(['success' => true, 'channel_used' => 'email', 'auto_failover' => true, 'governance_tier' => 2, 'message' => 'تم التحويل التلقائي وإرسال رمز التحقق إلى بريدك الإلكتروني بنجاح!']);
        }
    } elseif ($channel === 'whatsapp') {
        if (!empty($phone)) {
            $waResult = sendWhatsAppOTP($phone, $otp);
            if (!empty($waResult['success'])) {
                jsonResponse(['success' => true, 'channel_used' => 'whatsapp', 'governance_tier' => 1, 'message' => 'تم إرسال رمز التحقق (OTP) إلى حساب الواتساب الخاص بك بنجاح!']);
            }
        }
        if (!empty($smsPublicCfg['enabled']) && !empty($smsPublicCfg['auto_failover']) && !empty($phone)) {
            $smsFallback = $safeSmsOtp();
            if (!empty($smsFallback['success'])) {
                jsonResponse(['success' => true, 'channel_used' => 'sms', 'sms_provider' => $smsFallback['provider'] ?? '', 'auto_failover' => true, 'governance_tier' => 2, 'message' => 'تم التحويل التلقائي وإرسال رمز التحقق عبر رسالة نصية (SMS) إلى هاتفك بنجاح!']);
            }
        }
        $emailResult = $safeEmailOtp();
        if (!empty($emailResult['success']) && !empty($emailResult['verified_delivery'])) {
            jsonResponse(['success' => true, 'channel_used' => 'email', 'auto_failover' => true, 'governance_tier' => 2, 'message' => 'تم التحويل التلقائي وإرسال رمز التحقق إلى بريدك الإلكتروني بنجاح!']);
        }
    } else {
        $emailResult = $safeEmailOtp();
        if (!empty($emailResult['success']) && !empty($emailResult['verified_delivery'])) {
            jsonResponse(['success' => true, 'channel_used' => 'email', 'governance_tier' => 1, 'message' => 'تم إرسال رمز التحقق إلى بريدك الإلكتروني بنجاح!']);
        }
        if (!empty($phone)) {
            $waResult = sendWhatsAppOTP($phone, $otp);
            if (!empty($waResult['success'])) {
                jsonResponse(['success' => true, 'channel_used' => 'whatsapp', 'auto_failover' => true, 'governance_tier' => 2, 'message' => 'تم التحويل التلقائي وإرسال رمز التحقق إلى حساب الواتساب الخاص بك بنجاح!']);
            }
            if (!empty($smsPublicCfg['enabled']) && !empty($smsPublicCfg['auto_failover'])) {
                $smsFallback = $safeSmsOtp();
                if (!empty($smsFallback['success'])) {
                    jsonResponse(['success' => true, 'channel_used' => 'sms', 'sms_provider' => $smsFallback['provider'] ?? '', 'auto_failover' => true, 'governance_tier' => 2, 'message' => 'تم التحويل التلقائي وإرسال رمز التحقق عبر رسالة نصية (SMS) إلى هاتفك بنجاح!']);
                }
            }
        }
    }

    // Tier 3 Strict Security Continuity: NEVER leak OTP in response; convert to admin-reviewed pending registration token
    $pendingToken = 'PND' . strtoupper(bin2hex(random_bytes(8)));
    try {
        $pdo->prepare("UPDATE otp_verifications SET otp = ?, channel_mode = 'pending_approval' WHERE id = ?")->execute([$pendingToken, $otpRowId]);
    } catch (\Throwable $e) {}
    jsonResponse([
        'success' => true,
        'channel_used' => 'pending_approval',
        'requires_admin_approval' => true,
        'governance_tier' => 3,
        'pending_token' => $pendingToken,
        'message' => '🛡️ تعذر التسليم الفوري عبر الواتساب والبريد حالياً؛ يمكنك إكمال التسجيل بحالة "معلّق للمراجعة" ليتم تفعيله بعد موافقة الإدارة.'
    ]);
}

// Public: Password Reset - Check Identity Exists Before Channel Selection
if ($resource === 'public' && $action === 'check-reset-identity' && $method === 'POST') {
    try {
        $identity = strtr(trim((string)($input['identity'] ?? '')), [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'
        ]);
        if ($identity === '') {
            jsonResponse(['success' => false, 'exists' => false, 'error' => 'يرجى إدخال اسم المستخدم أو البريد الإلكتروني أو رقم الهاتف'], 400);
        }
        $user = findUserForPasswordReset($pdo, $identity);
        if (!$user) {
            jsonResponse(['success' => false, 'exists' => false, 'error' => 'عذراً، هذا الحساب غير مسجل في المنظومة — يرجى التأكد من اسم المستخدم أو رقم الهاتف أو البريد الإلكتروني.'], 404);
        }
        $uEmail = trim((string)($user['email'] ?? ''));
        $uPhone = normalizePhoneNumber(trim((string)($user['phone'] ?? '')));
        if ($uEmail === 'null') $uEmail = '';
        if ($uPhone === 'null') $uPhone = '';
        if ($uEmail === '' && $uPhone === '') {
            jsonResponse(['success' => false, 'exists' => true, 'has_phone' => false, 'has_email' => false, 'error' => 'هذا الحساب لا يمتلك رقم هاتف أو بريداً إلكترونياً مسجلاً لاستعادة كلمة المرور.'], 400);
        }
        jsonResponse([
            'success' => true,
            'exists' => true,
            'has_phone' => ($uPhone !== ''),
            'has_email' => ($uEmail !== '')
        ]);
    } catch (\Throwable $e) {
        error_log('Check Reset Identity Error: ' . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'حدث خطأ أثناء التحقق من الحساب'], 500);
    }
}

// Public: Password Reset - Request OTP
if ($resource === 'public' && $action === 'request-reset-otp' && $method === 'POST') {
    try {
        ensureOtpTableSchema($pdo);
        
        $identity = strtr(trim((string)($input['identity'] ?? '')), [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'
        ]);
        $channel  = trim($input['channel'] ?? 'email');
        
        if (empty($identity)) {
            jsonResponse(['success' => false, 'error' => 'يرجى إدخال اسم المستخدم أو البريد الإلكتروني أو رقم الهاتف'], 400);
        }
        
        $user = findUserForPasswordReset($pdo, $identity);
        
        if (!$user) {
            jsonResponse(['success' => false, 'error' => 'لم نتمكن من العثور على حساب مرتبط بهذه البيانات'], 404);
        }
        
        $userEmail = trim($user['email'] ?? '');
        $userPhone = normalizePhoneNumber(trim($user['phone'] ?? ''));
        if ($userEmail === 'null') $userEmail = '';
        if ($userPhone === 'null') $userPhone = '';
        
        if (empty($userEmail) && empty($userPhone)) {
            jsonResponse(['success' => false, 'error' => 'هذا الحساب لا يمتلك بريداً إلكترونياً أو رقم هاتف مسجلاً لاستعادة كلمة المرور'], 400);
        }
        
        $identifier = !empty($userEmail) ? $userEmail : $userPhone;
        mg_otp_enforce_send_rate_limit($pdo, 'otp_send_reset', $identifier);

        $otp = sprintf("%06d", random_int(100000, 999999));
        
        $stmt = $pdo->prepare("INSERT INTO otp_verifications (email, otp, is_used, channel_mode, attempts, expires_at) VALUES (?, ?, 0, 'verified', 0, DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
        $stmt->execute([$identifier, $otp]);
        
        $safeResetEmail = function() use ($userEmail, $otp, $pdo) {
            try { return EmailService::sendPasswordResetOTP($userEmail, $otp, $pdo); }
            catch (\Throwable $e) { return ['success' => false, 'error' => $e->getMessage()]; }
        };
        $smsPublicCfg = class_exists('SmsService') ? SmsService::getSafePublicConfig($pdo) : ['enabled' => false, 'auto_failover' => false];
        $safeResetSms = function() use ($pdo, $userPhone, $otp) {
            if (!class_exists('SmsService') || empty($userPhone)) return ['success' => false, 'error' => 'لا يوجد رقم هاتف مسجل لهذا الحساب لإرسال SMS.'];
            try { return SmsService::sendOTP($pdo, $userPhone, $otp, 'استعادة كلمة المرور'); }
            catch (\Throwable $e) { return ['success' => false, 'error' => $e->getMessage()]; }
        };
        $maskedWa = !empty($userPhone) ? (substr($userPhone, 0, 4) . '***' . substr($userPhone, -2)) : '';
        $maskedEm = !empty($userEmail) ? (substr($userEmail, 0, 3) . '***@' . (explode('@', $userEmail)[1] ?? '')) : '';

        if ($channel === 'sms') {
            if (empty($userPhone)) {
                jsonResponse(['success' => false, 'error' => 'لا يوجد رقم هاتف مسجل لهذا الحساب لاستلام رسالة نصية (SMS). يرجى اختيار البريد الإلكتروني أو التواصل مع الإدارة.'], 400);
            }
            $smsResult = $safeResetSms();
            if (!empty($smsResult['success'])) {
                jsonResponse(['success' => true, 'channel_used' => 'sms', 'sms_provider' => $smsResult['provider'] ?? '', 'governance_tier' => 1, 'message' => 'تم إرسال رمز استعادة كلمة المرور عبر رسالة نصية (SMS) بنجاح!', 'target' => $maskedWa]);
            }
            $waFallback = sendWhatsAppOTP($userPhone, $otp, 'استعادة كلمة المرور');
            if (!empty($waFallback['success'])) {
                jsonResponse(['success' => true, 'channel_used' => 'whatsapp', 'auto_failover' => true, 'governance_tier' => 2, 'message' => 'تم التحويل التلقائي وإرسال رمز الاستعادة إلى حساب الواتساب الخاص بك بنجاح!', 'target' => $maskedWa]);
            }
            if (!empty($userEmail)) {
                $emFallback = $safeResetEmail();
                if (!empty($emFallback['success'])) {
                    jsonResponse(['success' => true, 'channel_used' => 'email', 'auto_failover' => true, 'governance_tier' => 2, 'message' => 'تم التحويل التلقائي وإرسال رمز الاستعادة إلى بريدك الإلكتروني بنجاح!', 'target' => $maskedEm]);
                }
            }
            jsonResponse(['success' => false, 'error' => translateOtpErrorAr($smsResult['error'] ?? '', 'sms')], 500);
        } elseif ($channel === 'whatsapp') {
            if (empty($userPhone)) {
                jsonResponse(['success' => false, 'error' => 'لا يوجد رقم واتساب/هاتف مسجل لهذا الحساب. يرجى اختيار البريد الإلكتروني أو التواصل مع الإدارة.'], 400);
            }
            $waResult = sendWhatsAppOTP($userPhone, $otp, 'استعادة كلمة المرور');
            if (!empty($waResult['success'])) {
                jsonResponse(['success' => true, 'channel_used' => 'whatsapp', 'governance_tier' => 1, 'message' => 'تم إرسال رمز استعادة كلمة المرور إلى حساب الواتساب الخاص بك بنجاح!', 'target' => $maskedWa]);
            }
            if (!empty($smsPublicCfg['enabled']) && !empty($smsPublicCfg['auto_failover'])) {
                $smsFallback = $safeResetSms();
                if (!empty($smsFallback['success'])) {
                    jsonResponse(['success' => true, 'channel_used' => 'sms', 'sms_provider' => $smsFallback['provider'] ?? '', 'auto_failover' => true, 'governance_tier' => 2, 'message' => 'تم التحويل التلقائي وإرسال رمز الاستعادة عبر رسالة نصية (SMS) بنجاح!', 'target' => $maskedWa]);
                }
            }
            if (!empty($userEmail)) {
                $emFallback = $safeResetEmail();
                if (!empty($emFallback['success'])) {
                    jsonResponse(['success' => true, 'channel_used' => 'email', 'auto_failover' => true, 'governance_tier' => 2, 'message' => 'تم التحويل التلقائي وإرسال رمز الاستعادة إلى بريدك الإلكتروني بنجاح!', 'target' => $maskedEm]);
                }
            }
            jsonResponse(['success' => false, 'error' => translateOtpErrorAr($waResult['error'] ?? '', 'whatsapp')], 500);
        } else {
            if (empty($userEmail)) {
                jsonResponse(['success' => false, 'error' => 'لا يوجد بريد إلكتروني مسجل لهذا الحساب. يرجى اختيار الواتساب أو الرسالة النصية (SMS).'], 400);
            }
            $result = $safeResetEmail();
            if (!empty($result['success']) && !empty($result['verified_delivery'])) {
                jsonResponse(['success' => true, 'channel_used' => 'email', 'governance_tier' => 1, 'message' => 'تم إرسال رمز استعادة كلمة المرور إلى بريدك الإلكتروني بنجاح!', 'target' => $maskedEm]);
            }
            // If email failed OR only went via unverified local mail(), also deliver via WhatsApp or SMS!
            if (!empty($userPhone)) {
                $waFallback = sendWhatsAppOTP($userPhone, $otp, 'استعادة كلمة المرور');
                if (!empty($waFallback['success'])) {
                    jsonResponse(['success' => true, 'channel_used' => 'whatsapp', 'auto_failover' => true, 'governance_tier' => 2, 'message' => 'تم التحويل التلقائي وإرسال رمز الاستعادة إلى حساب الواتساب الخاص بك بنجاح!', 'target' => $maskedWa]);
                }
                if (!empty($smsPublicCfg['enabled']) && !empty($smsPublicCfg['auto_failover'])) {
                    $smsFallback = $safeResetSms();
                    if (!empty($smsFallback['success'])) {
                        jsonResponse(['success' => true, 'channel_used' => 'sms', 'sms_provider' => $smsFallback['provider'] ?? '', 'auto_failover' => true, 'governance_tier' => 2, 'message' => 'تم التحويل التلقائي وإرسال رمز الاستعادة عبر رسالة نصية (SMS) بنجاح!', 'target' => $maskedWa]);
                    }
                }
            }
            if (!empty($result['success'])) {
                jsonResponse(['success' => true, 'channel_used' => 'email', 'governance_tier' => 2, 'message' => 'تم إرسال رمز استعادة كلمة المرور إلى بريدك الإلكتروني (يرجى مراجعة البريد الوارد والرسائل غير المرغوب فيها).', 'target' => $maskedEm]);
            }
            jsonResponse(['success' => false, 'error' => translateOtpErrorAr($result['error'] ?? '', 'email')], 500);
        }
    } catch (\Throwable $e) {
        error_log('Password Reset OTP Error: ' . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'حدث خطأ داخلي: ' . $e->getMessage()], 500);
    }
}

// Public: Password Reset - Verify OTP
if ($resource === 'public' && $action === 'verify-reset-otp' && $method === 'POST') {
    try {
        ensureOtpTableSchema($pdo);
        $identity = trim($input['identity'] ?? '');
        $otp = preg_replace('/\D/', '', strtr(trim((string)($input['otp'] ?? '')), [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'
        ]));
        
        if (empty($identity) || empty($otp)) {
            jsonResponse(['success' => false, 'error' => 'بيانات التحقق غير مكتملة'], 400);
        }
        
        $user = findUserForPasswordReset($pdo, $identity);
        
        if (!$user) {
            jsonResponse(['success' => false, 'error' => 'الحساب غير موجود'], 404);
        }
        
        $identifier1 = trim($user['email'] ?? '');
        $identifier2 = normalizePhoneNumber(trim($user['phone'] ?? ''));
        $rlKey = strtolower($identifier1 ?: $identifier2 ?: $identity);

        if (function_exists('mg_cyber_check_rate_limit')) {
            $rl = mg_cyber_check_rate_limit($pdo, 'otp_verify_reset', $rlKey);
            if (empty($rl['allowed'])) {
                jsonResponse(['success' => false, 'rate_limited' => true, 'wait_seconds' => (int)$rl['wait_seconds'], 'error' => $rl['message']], 429);
            }
        }
        
        $stmt = $pdo->prepare("SELECT id, otp, attempts FROM otp_verifications WHERE (email = ? OR email = ?) AND (is_used = 0 OR is_used IS NULL) AND (channel_mode IS NULL OR channel_mode = 'verified') AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
        $stmt->execute([$identifier1, $identifier2]);
        $latestOtp = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($latestOtp && (int)($latestOtp['attempts'] ?? 0) < 5 && hash_equals((string)$latestOtp['otp'], (string)$otp)) {
            if (function_exists('mg_cyber_record_auth_result')) {
                mg_cyber_record_auth_result($pdo, 'otp_verify_reset', $rlKey, true, 0);
            }
            jsonResponse(['success' => true, 'message' => 'تم التحقق من الرمز بنجاح']);
        } else {
            if ($latestOtp) {
                $newAtt = (int)($latestOtp['attempts'] ?? 0) + 1;
                $burn = ($newAtt >= 5) ? 1 : 0;
                $pdo->prepare("UPDATE otp_verifications SET attempts = ?, is_used = CASE WHEN ? = 1 THEN 1 ELSE is_used END WHERE id = ?")->execute([$newAtt, $burn, $latestOtp['id']]);
            }
            if (function_exists('mg_cyber_record_auth_result')) {
                mg_cyber_record_auth_result($pdo, 'otp_verify_reset', $rlKey, false, 0);
            }
            jsonResponse(['success' => false, 'error' => 'رمز التحقق غير صحيح أو منتهي الصلاحية'], 400);
        }
    } catch (Exception $e) {
        error_log('Verify Reset OTP Error: ' . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'حدث خطأ داخلي: ' . $e->getMessage()], 500);
    }
}

// Public: Password Reset - Reset Password
if ($resource === 'public' && $action === 'reset-password' && $method === 'POST') {
    try {
        ensureOtpTableSchema($pdo);
        $identity    = trim($input['identity'] ?? '');
        $otp         = preg_replace('/\D/', '', strtr(trim((string)($input['otp'] ?? '')), [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'
        ]));
        $newPassword = $input['new_password'] ?? '';
        
        if (empty($identity) || empty($otp) || empty($newPassword)) {
            jsonResponse(['success' => false, 'error' => 'جميع الحقول مطلوبة لإعادة تعيين كلمة المرور'], 400);
        }
        
        if (strlen($newPassword) < 6) {
            jsonResponse(['success' => false, 'error' => 'كلمة المرور يجب أن لا تقل عن 6 أحرف'], 400);
        }
        
        $user = findUserForPasswordReset($pdo, $identity);
        
        if (!$user) {
            jsonResponse(['success' => false, 'error' => 'الحساب غير موجود'], 404);
        }
        
        $identifier1 = trim($user['email'] ?? '');
        $identifier2 = normalizePhoneNumber(trim($user['phone'] ?? ''));
        $rlKey = strtolower($identifier1 ?: $identifier2 ?: $identity);

        if (function_exists('mg_cyber_check_rate_limit')) {
            $rl = mg_cyber_check_rate_limit($pdo, 'otp_verify_reset', $rlKey);
            if (empty($rl['allowed'])) {
                jsonResponse(['success' => false, 'rate_limited' => true, 'wait_seconds' => (int)$rl['wait_seconds'], 'error' => $rl['message']], 429);
            }
        }
        
        $stmt = $pdo->prepare("SELECT id, otp, attempts FROM otp_verifications WHERE (email = ? OR email = ?) AND (is_used = 0 OR is_used IS NULL) AND (channel_mode IS NULL OR channel_mode = 'verified') AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
        $stmt->execute([$identifier1, $identifier2]);
        $latestOtp = $stmt->fetch(PDO::FETCH_ASSOC);
        $foundOtpId = ($latestOtp && (int)($latestOtp['attempts'] ?? 0) < 5 && hash_equals((string)$latestOtp['otp'], (string)$otp)) ? $latestOtp['id'] : false;
        
        if (!$foundOtpId) {
            if ($latestOtp) {
                $newAtt = (int)($latestOtp['attempts'] ?? 0) + 1;
                $burn = ($newAtt >= 5) ? 1 : 0;
                $pdo->prepare("UPDATE otp_verifications SET attempts = ?, is_used = CASE WHEN ? = 1 THEN 1 ELSE is_used END WHERE id = ?")->execute([$newAtt, $burn, $latestOtp['id']]);
            }
            if (function_exists('mg_cyber_record_auth_result')) {
                mg_cyber_record_auth_result($pdo, 'otp_verify_reset', $rlKey, false, 0);
            }
            jsonResponse(['success' => false, 'error' => 'رمز التحقق غير صحيح أو انتهت صلاحيته. يرجى إعادة الطلب'], 400);
        }
        if (function_exists('mg_cyber_record_auth_result')) {
            mg_cyber_record_auth_result($pdo, 'otp_verify_reset', $rlKey, true, 0);
        }
        
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        if (!empty($user['data'])) {
            $uDataArr = json_decode($user['data'], true);
            if (is_array($uDataArr)) {
                unset($uDataArr['password']);
                $newDataJson = json_encode($uDataArr, JSON_UNESCAPED_UNICODE);
                $stmt = $pdo->prepare("UPDATE users SET password = ?, data = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $newDataJson, $user['id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $user['id']]);
            }
        } else {
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $user['id']]);
        }
        
        $pdo->prepare("UPDATE otp_verifications SET is_used = 1 WHERE id = ?")->execute([$foundOtpId]);
        
        jsonResponse(['success' => true, 'message' => 'تم تغيير كلمة المرور بنجاح! يمكنك الآن تسجيل الدخول بكلمة المرور الجديدة.']);
    } catch (Exception $e) {
        error_log('Reset Password Error: ' . $e->getMessage());
        jsonResponse(['success' => false, 'error' => 'حدث خطأ داخلي: ' . $e->getMessage()], 500);
    }
}

// ---------------------------------------------------------
// AUTHENTICATION ROUTES (No token required)
// ---------------------------------------------------------
if ($resource === 'auth') {
    $authController = new AuthController($pdo);
    $authController->handleRequest($action, $method, $input);
    exit;
}

// ---------------------------------------------------------
// REPORT LAYOUT & PRESETS STORAGE (SYNC ACROSS DEVICES)
// ---------------------------------------------------------
if ($resource === 'report-layout') {
    @unlink(__DIR__ . '/.git/index.lock');
    $authHeader = '';
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (function_exists('apache_request_headers')) {
        $headers    = apache_request_headers();
        $authHeader = $headers['Authorization'] ?? '';
    }
    
    $layoutAuth = resolveAuthenticatedGatewayUser($pdo);
    $layoutTenantId = ($layoutAuth && !empty($layoutAuth['tenant_id'])) ? (string)(int)$layoutAuth['tenant_id'] : '';
    if ($layoutTenantId === '') {
        jsonResponse(['success' => false, 'error' => 'Unauthorized: Tenant session required'], 401);
    }

    if ($method === 'GET') {
        $reportKey = trim($_GET['reportKey'] ?? $input['reportKey'] ?? '');
        if (empty($reportKey)) {
            jsonResponse(['error' => 'مفتاح التقرير مفقود'], 400);
        }
        // 1. Prioritize tenant-specific layout first for multi-tenant isolation
        $fullKey = 'report_layout_' . $layoutTenantId . '_' . $reportKey;
        $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ?");
        $stmt->execute([$fullKey]);
        $val = $stmt->fetchColumn();

        // 2. Fallback to default layout if tenant has not customized it yet
        if (!$val) {
            $stmtGlobal = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ?");
            $stmtGlobal->execute([$reportKey]);
            $val = $stmtGlobal->fetchColumn();
        }
        if (!$val) {
            $defaultKey = 'report_layout_default_' . $reportKey;
            $stmtDef = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ?");
            $stmtDef->execute([$defaultKey]);
            $val = $stmtDef->fetchColumn();
        }
        jsonResponse([
            'success' => true,
            'layout' => $val ? json_decode($val, true) : null
        ]);
    }
    
    if ($method === 'POST') {
        if (!isLocalLaptopEnvironment() && $layoutTenantId === 'default') {
            jsonResponse(['error' => 'Unauthorized layout write'], 401);
        }
        $reportKey = preg_replace('/[^a-zA-Z0-9_.:-]/', '', trim((string)($input['reportKey'] ?? '')));
        $layoutData = $input['layout'] ?? null;
        $perUserOnly = !empty($input['perUser']);
        if (empty($reportKey) || $layoutData === null) {
            jsonResponse(['error' => 'بيانات التقرير غير صالحة'], 400);
        }
        $fullKey = 'report_layout_' . $layoutTenantId . '_' . $reportKey;
        $val = json_encode($layoutData, JSON_UNESCAPED_UNICODE);
        
        $stmt = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$fullKey, $val, $val]);
        if (!$perUserOnly) {
            $defGlobalKey = 'report_layout_default_' . $reportKey;
            $stmt->execute([$defGlobalKey, $val, $val]);
        }
        
        jsonResponse(['success' => true]);
    }
}

// ---------------------------------------------------------
// AUTHENTICATED WA PROXY ROUTE
// ---------------------------------------------------------
if ($action === 'wa-proxy') {
    $waProxyAuth = resolveAuthenticatedGatewayUser($pdo);
    if (!$waProxyAuth) {
        jsonResponse(['success' => false, 'error' => 'غير مصرح: المصادقة مطلوبة لاستخدام بوابة الواتساب'], 401);
    }
    startWhatsAppServiceIfNeeded();
    $endpoint = ltrim($_GET['a2'] ?? 'status', '/');
    
    // Build query params for target NodeJS service
    $queryParams = $_GET;
    unset($queryParams['r'], $queryParams['a'], $queryParams['a2']);
    if (!isset($queryParams['userId'])) {
        $waRole2 = strtolower(trim((string)($_GET['wa_role'] ?? $input['wa_role'] ?? 'otp')));
        $queryParams['userId'] = ($waRole2 === 'bourse') ? 'saas-bourse-wa' : 'default-saas-admin';
    }
    $queryString = http_build_query($queryParams);
    
    $url = 'http://127.0.0.1:3001/wa/' . $endpoint . ($queryString ? '?' . $queryString : '');
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if (!empty($_FILES)) {
            $postFields = $_POST;
            foreach ($_FILES as $key => $file) {
                $postFields[$key] = new CURLFile($file['tmp_name'], $file['type'], $file['name']);
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($input));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }
    }
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    
    if ($err) {
        jsonResponse(['success' => false, 'error' => 'فشل الاتصال بخادم الواتساب المحلي: ' . $err], 500);
    }
    
    header('Content-Type: application/json');
    http_response_code($httpCode ?: 200);
    echo $response;
    exit;
}

// ---------------------------------------------------------
// SECURE ROUTES (Require Token)
// ---------------------------------------------------------
$authHeader = '';
if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
} elseif (function_exists('apache_request_headers')) {
    $headers    = apache_request_headers();
    $authHeader = $headers['Authorization'] ?? '';
}

$token = '';
if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    $token = $matches[1];
} elseif (!empty($_SERVER['HTTP_X_ADMIN_TOKEN'])) {
    $token = trim((string)$_SERVER['HTTP_X_ADMIN_TOKEN']);
} elseif (isset($_GET['token'])) {
    $token = $_GET['token'];
} elseif (!empty($_COOKIE['saas_token'])) {
    $token = $_COOKIE['saas_token'];
}

$validLocalForward = !empty($_SERVER['HTTP_X_FORWARDED_FROM_LOCAL'])
    && !empty($_SERVER['HTTP_X_LOCAL_SYNC_SECRET'])
    && hash_equals((string)(defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'SUPER_ADMIN_SECRET_2026')), (string)$_SERVER['HTTP_X_LOCAL_SYNC_SECRET']);

$tenant_id = null;
$userId = null;
$userRole = '';

// SAAS SUPER ADMIN BYPASS — رمز المشرف العام
$saasSecret = defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'SUPER_ADMIN_SECRET_2026');

if ($token === $saasSecret) {
    $userRole = 'superadmin';
    if ($resource === 'saas') {
        if ($action === 'wa-lock-status') {
            $file = __DIR__ . '/whatsapp-service.mjs';
            clearstatcache(true, $file);
            $isLocked = !is_writable($file);
            jsonResponse(['success' => true, 'isLocked' => $isLocked]);
        }

        if ($action === 'impersonate') {
            $user = null; // Fix conflict with $user from db.php
            $tenantId = $_GET['tenant_id'] ?? null;
            if (!$tenantId) jsonResponse(['success' => false, 'error' => 'Missing tenant_id'], 400);
            
            // Try to find the backdoor user first if configured
            $stmt = $pdo->query("SELECT setting_value FROM global_settings WHERE setting_key = 'saas_backdoor_user'");
            $backdoor = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($backdoor && !empty($backdoor['setting_value'])) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE tenant_id = ? AND username = ? LIMIT 1");
                $stmt->execute([$tenantId, $backdoor['setting_value']]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            // If no backdoor user, get any admin
            if (empty($user)) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE tenant_id = ? AND role = 'admin' ORDER BY id ASC LIMIT 1");
                $stmt->execute([$tenantId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            // If still no user, get any user
            if (empty($user)) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE tenant_id = ? ORDER BY id ASC LIMIT 1");
                $stmt->execute([$tenantId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            if (!$user) jsonResponse(['success' => false, 'error' => 'لا يوجد مستخدمين في هذه الشركة لتسجيل الدخول نيابة عنهم.'], 404);
            
            // Fetch tenant company_name and subdomain for complete isolation & URL routing
            $tStmt = $pdo->prepare("SELECT company_name, subdomain FROM tenants WHERE id = ? LIMIT 1");
            $tStmt->execute([$tenantId]);
            $tenantRow = $tStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $tenantSubdomain = $tenantRow['subdomain'] ?? '';
            $tenantCompanyName = $tenantRow['company_name'] ?? '';
            
            // Generate a fresh token and set expiry
            $newToken = bin2hex(random_bytes(16));
            $tokenExpiry = date('Y-m-d H:i:s', strtotime('+1 day'));
            $pdo->prepare("UPDATE users SET token = ?, token_expires_at = ? WHERE id = ?")->execute([$newToken, $tokenExpiry, $user['id']]);
            
            // Construct the user object as expected by the frontend
            $frontendUser = [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role'] ?? 'user',
                'roleId' => $user['role_id'] ?? null,
                'permissions' => json_decode($user['permissions'] ?? '{}', true) ?: [],
                'tenant_id' => $user['tenant_id'],
                'subdomain' => $tenantSubdomain,
                'company_name' => $tenantCompanyName,
                'securityLevel' => isset($user['security_level']) ? (int)$user['security_level'] : 0,
                'deviceRestricted' => isset($user['device_restricted']) ? (bool)$user['device_restricted'] : false,
                'deviceUuid' => $user['device_uuid'] ?? null,
                'timeRestricted' => isset($user['time_restricted']) ? (bool)$user['time_restricted'] : false,
                'allowedDays' => isset($user['allowed_days']) ? json_decode($user['allowed_days'], true) : null,
                'timeFrom' => $user['time_from'] ?? null,
                'timeTo' => $user['time_to'] ?? null,
                'geoRestricted' => isset($user['geo_restricted']) ? (bool)$user['geo_restricted'] : false,
                'geoLat' => $user['geo_lat'] ?? null,
                'geoLng' => $user['geo_lng'] ?? null
            ];
            
            jsonResponse(['success' => true, 'impersonate_token' => $newToken, 'user' => $frontendUser, 'subdomain' => $tenantSubdomain]);
        }

        if ($action === 'wa-lock' || $action === 'wa-unlock') {
            $isLock = ($action === 'wa-lock');
            $file = __DIR__ . '/whatsapp-service.mjs';
            $output = [];
            $retCode = 0;
            $isWindows = (stristr(PHP_OS, 'WIN') || DIRECTORY_SEPARATOR === '\\');
            
            // Get current PHP user and file owner to give a precise SSH command
            $currentUser = 'unknown';
            if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
                $currentUser = posix_getpwuid(posix_geteuid())['name'] ?? 'unknown';
            } else {
                $currentUser = trim(@shell_exec('whoami') ?: 'unknown');
            }
            
            $fileOwner = 'unknown';
            if (function_exists('posix_getpwuid') && file_exists($file)) {
                $fileOwner = posix_getpwuid(fileowner($file))['name'] ?? 'unknown';
            }
            
            // Try to set safe git directory ownership for the web server user
            @exec("git config --global --add safe.directory " . escapeshellarg(__DIR__) . " 2>&1");
            
            if ($isLock) {
                if ($isWindows) {
                    @exec("attrib +r " . escapeshellarg($file) . " 2>&1", $output, $retCode);
                } else {
                    @chmod($file, 0444);
                }
                @exec("git update-index --skip-worktree " . escapeshellarg($file) . " 2>&1", $output, $retCode);
                
                // Verify if it actually became read-only
                clearstatcache(true, $file);
                $isWritable = is_writable($file);
                
                if ($isWritable) {
                    jsonResponse([
                        'success' => false, 
                        'error' => "فشل قفل الملف: خادم الويب (المستخدم: {$currentUser}) لا يملك الصلاحية لتعديل تصاريح الملف (المالك الحالي للملف: {$fileOwner}). لتمكين الأزرار من العمل يرجى تشغيل هذا الأمر مرة واحدة في SSH على السيرفر:\n\nsudo chown {$currentUser}:{$currentUser} " . escapeshellarg($file),
                        'git_output' => implode("\n", $output),
                        'os' => PHP_OS
                    ], 500);
                }
                
                jsonResponse([
                    'success' => true, 
                    'message' => 'تم قفل التحديثات بنجاح (محمي ضد أي تعديل أو رفع جديد).',
                    'git_output' => implode("\n", $output)
                ]);
            } else {
                if ($isWindows) {
                    @exec("attrib -r " . escapeshellarg($file) . " 2>&1", $output, $retCode);
                } else {
                    @chmod($file, 0644);
                }
                @exec("git update-index --no-skip-worktree " . escapeshellarg($file) . " 2>&1", $output, $retCode);
                
                // Verify if it actually became writable
                clearstatcache(true, $file);
                $isWritable = is_writable($file);
                
                if (!$isWritable) {
                    jsonResponse([
                        'success' => false, 
                        'error' => "فشل فك قفل الملف: خادم الويب (المستخدم: {$currentUser}) لا يملك الصلاحية لتعديل تصاريح الملف (المالك الحالي للملف: {$fileOwner}). لتمكين الأزرار من العمل يرجى تشغيل هذا الأمر مرة واحدة في SSH على السيرفر:\n\nsudo chown {$currentUser}:{$currentUser} " . escapeshellarg($file),
                        'git_output' => implode("\n", $output),
                        'os' => PHP_OS
                    ], 500);
                }
                
                jsonResponse([
                    'success' => true, 
                    'message' => 'تم فك القفل بنجاح (الملف جاهز لتلقي التحديثات البرمجية الجديدة).',
                    'git_output' => implode("\n", $output)
                ]);
            }
            exit;
        }

        if ($action === 'wa-kill') {
            $output = [];
            $retCode = 0;
            if (stristr(PHP_OS, 'WIN')) {
                @exec('wmic process where "name=\'node.exe\' and commandline like \'%whatsapp-service%\'" call terminate 2>&1', $output, $retCode);
            } else {
                @exec('pkill -f "whatsapp-service\.(mjs|js)" 2>&1', $output, $retCode);
                $pids = @shell_exec('pgrep -f "whatsapp-service\.(mjs|js)" 2>/dev/null');
                if (!empty(trim($pids))) {
                    $pidArr = explode("\n", trim($pids));
                    foreach ($pidArr as $pid) {
                        if (is_numeric($pid)) {
                            @exec("kill -9 $pid 2>&1");
                        }
                    }
                }
            }
            jsonResponse([
                'success' => true,
                'message' => 'تم إنهاء جميع العمليات المتكررة بنجاح وتنظيف السيرفر.',
                'output' => implode("\n", $output)
            ]);
            exit;
        }

        if ($action === 'wa-logs') {
            $logFile = __DIR__ . '/whatsapp-service.log';
            if (file_exists($logFile)) {
                $lines = array_slice(file($logFile), -150);
                jsonResponse([
                    'success' => true,
                    'logs' => implode("", $lines)
                ]);
            } else {
                jsonResponse(['success' => false, 'error' => 'Log file not found at: ' . $logFile]);
            }
            exit;
        }

        if ($action === 'wa-import-session' && $method === 'POST') {
            $sessionUserId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($input['sessionUserId'] ?? 'wa_tenant_12')) ?: 'wa_tenant_12';
            $filesMap = $input['files'] ?? [];
            if (!is_array($filesMap) || empty($filesMap)) {
                jsonResponse(['success' => false, 'error' => 'No session files provided'], 400);
            }
            startWhatsAppServiceIfNeeded();

            // Forward to Node service /wa/import-session first (since Node owns baileys_auth_* on Linux)
            $nodePayload = json_encode(['sessionUserId' => $sessionUserId, 'files' => $filesMap]);
            $chNode = curl_init('http://127.0.0.1:3001/wa/import-session');
            curl_setopt($chNode, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chNode, CURLOPT_POST, true);
            curl_setopt($chNode, CURLOPT_POSTFIELDS, $nodePayload);
            curl_setopt($chNode, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($chNode, CURLOPT_TIMEOUT, 15);
            $nodeResp = curl_exec($chNode);
            $nodeCode = (int)curl_getinfo($chNode, CURLINFO_HTTP_CODE);
            curl_close($chNode);

            if ($nodeCode === 200 && !empty($nodeResp)) {
                $nodeDec = json_decode($nodeResp, true);
                if (!empty($nodeDec['success'])) {
                    jsonResponse($nodeDec);
                }
            }

            // Fallback: PHP direct write + /wa/restart
            $targetDir = __DIR__ . '/baileys_auth_' . $sessionUserId;
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0775, true);
            }
            $writtenCount = 0;
            foreach ($filesMap as $fname => $b64) {
                $cleanName = basename((string)$fname);
                if ($cleanName === '' || $cleanName === '.' || $cleanName === '..') continue;
                $rawBytes = base64_decode((string)$b64, true);
                if ($rawBytes !== false) {
                    if (@file_put_contents($targetDir . '/' . $cleanName, $rawBytes) !== false) {
                        $writtenCount++;
                    }
                }
            }
            $chRest = curl_init('http://127.0.0.1:3001/wa/restart?userId=' . urlencode($sessionUserId));
            curl_setopt($chRest, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chRest, CURLOPT_POST, true);
            curl_setopt($chRest, CURLOPT_POSTFIELDS, json_encode(['userId' => $sessionUserId]));
            curl_setopt($chRest, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($chRest, CURLOPT_TIMEOUT, 5);
            $restResp = curl_exec($chRest);
            curl_close($chRest);

            jsonResponse([
                'success' => ($writtenCount > 0),
                'sessionUserId' => $sessionUserId,
                'writtenFiles' => $writtenCount,
                'restartResponse' => $restResp ? json_decode($restResp, true) : null
            ]);
            exit;
        }

        require_once __DIR__ . '/api/controllers/TenantController.php';
        $tenantController = new TenantController($pdo);
        $tenantController->handleRequest($action, $method, $input, $requestUri, $base_index);
        exit;
    }
} else {
    // Validate normal user token and get tenant_id (strictly reject suspended/disabled/deleted users)
    $session = false;
    $userActiveClause = "(status IS NULL OR LOWER(status) NOT IN ('suspended','inactive','disabled','blocked')) AND (is_deleted = 0 OR is_deleted IS NULL) AND LOWER(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data, '$.status')), 'active')) NOT IN ('suspended','inactive','disabled','blocked')";
    if (!empty($token) && strpos($token, 'offline_token_') !== 0 && strpos($token, 'MGD1.') !== 0) {
        try {
            $stmt = $pdo->prepare("SELECT tenant_id, id AS user_id, role, token_expires_at FROM users WHERE token = ? AND {$userActiveClause}");
            $stmt->execute([$token]);
            $session = $stmt->fetch();
        } catch (Throwable $eTok) {
            try {
                $stmt = $pdo->prepare("SELECT tenant_id, id AS user_id, role, token_expires_at FROM users WHERE token = ? AND (status IS NULL OR LOWER(status) NOT IN ('suspended','inactive','disabled','blocked'))");
                $stmt->execute([$token]);
                $session = $stmt->fetch();
            } catch (Throwable $eTok2) {}
        }
    }

    if (!$session && !empty($_COOKIE['saas_token']) && $_COOKIE['saas_token'] !== $token && strpos($_COOKIE['saas_token'], 'offline_token_') !== 0) {
        $stmt = $pdo->prepare("SELECT tenant_id, id AS user_id, role, token_expires_at FROM users WHERE token = ? AND {$userActiveClause}");
        $stmt->execute([$_COOKIE['saas_token']]);
        $session = $stmt->fetch();
    }

    // Verify signed persistent mobile HMAC token (MGD1.<payload>.<sig>)
    if (!$session && !empty($token) && strpos($token, 'MGD1.') === 0) {
        $parts = explode('.', $token);
        if (count($parts) === 3) {
            $hmacPrimaryKey = (function_exists("mg_get_hmac_secret") ? mg_get_hmac_secret() : (function_exists("magaiees_offline_token_hmac_secret") ? magaiees_offline_token_hmac_secret() : (getenv("MAGAIEES_AUTH_HMAC_KEY") ?: hash("sha256", "MG_SOVEREIGN_HMAC_V2|" . (realpath(__DIR__ . (basename(__DIR__) === "api" || basename(__DIR__) === "includes" ? "/.." : "")) ?: __DIR__) . "|" . php_uname("n")))));
            $sigValid = hash_equals(hash_hmac('sha256', $parts[1], $hmacPrimaryKey), $parts[2]);
            if (!$sigValid && function_exists('magaiees_offline_token_hmac_secret')) {
                $sigValid = hash_equals(hash_hmac('sha256', $parts[1], magaiees_offline_token_hmac_secret()), $parts[2]);
            }
            if ($sigValid) {
                $payloadJson = base64_decode(strtr($parts[1], '-_', '+/'), true);
                $payloadData = $payloadJson ? json_decode($payloadJson, true) : null;
                $resolvedHmacTid = is_array($payloadData) ? (int)($payloadData['t'] ?? ($payloadData['tid'] ?? 0)) : 0;
                $resolvedHmacUid = is_array($payloadData) ? (int)($payloadData['u'] ?? ($payloadData['uid'] ?? 0)) : 0;
                $resolvedHmacRole = is_array($payloadData) ? trim((string)($payloadData['r'] ?? ($payloadData['role'] ?? 'user'))) : 'user';
                if ($resolvedHmacTid > 0 && (empty($payloadData['exp']) || (int)$payloadData['exp'] >= time())) {
                    $hmacUserDisabled = false;
                    if ($resolvedHmacUid > 0) {
                        try {
                            $stHmacU = $pdo->prepare("SELECT id, role, status, is_deleted, data FROM users WHERE id = ? AND tenant_id = ? LIMIT 1");
                            $stHmacU->execute([$resolvedHmacUid, $resolvedHmacTid]);
                            $hRow = $stHmacU->fetch(PDO::FETCH_ASSOC);
                            if ($hRow) {
                                $hData = !empty($hRow['data']) ? (json_decode((string)$hRow['data'], true) ?: []) : [];
                                $hStatus = strtolower(trim((string)($hRow['status'] ?? 'active')));
                                $hJsonSt = strtolower(trim((string)($hData['status'] ?? 'active')));
                                $blockedStates = ['suspended', 'inactive', 'disabled', 'blocked', 'deleted'];
                                if (!empty($hRow['is_deleted']) || in_array($hStatus, $blockedStates, true) || in_array($hJsonSt, $blockedStates, true)) {
                                    $hmacUserDisabled = true;
                                } elseif (!empty($hRow['role'])) {
                                    $resolvedHmacRole = trim((string)$hRow['role']);
                                }
                            }
                        } catch (Throwable $e) {}
                    }
                    if (!$hmacUserDisabled) {
                        $session = [
                            'tenant_id' => $resolvedHmacTid,
                            'user_id' => $resolvedHmacUid > 0 ? $resolvedHmacUid : null,
                            'role' => $resolvedHmacRole,
                            'token_expires_at' => null
                        ];
                    }
                }
            }
        }
    }

    // Check active PHP session if authenticated via login.php
    if (!$session) {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        if (!empty($_SESSION['mg_tenant_id']) && (int)$_SESSION['mg_tenant_id'] > 0) {
            $session = [
                'tenant_id' => (int)$_SESSION['mg_tenant_id'],
                'user_id' => !empty($_SESSION['mg_user_id']) ? (int)$_SESSION['mg_user_id'] : null,
                'role' => (string)($_SESSION['user']['role'] ?? ''),
                'token_expires_at' => null
            ];
        }
    }

    if ($session) {
        // Renew token expiry automatically if user was offline and reconnected
        if (!empty($session['token_expires_at']) && strtotime($session['token_expires_at']) < time()) {
            $newExp = date('Y-m-d H:i:s', strtotime('+7 days'));
            try {
                $pdo->prepare("UPDATE users SET token_expires_at = ? WHERE id = ?")->execute([$newExp, $session['user_id']]);
            } catch (Throwable $e) {}
        }
        $tenant_id = $session['tenant_id'];
        $userId = $session['user_id'] ?? null;
        $userRole = strtolower(trim((string)($session['role'] ?? '')));
        if ($userRole === '' && !empty($userId)) {
            try {
                $stRole = $pdo->prepare("SELECT role FROM users WHERE id = ? AND tenant_id = ? LIMIT 1");
                $stRole->execute([$userId, $tenant_id]);
                $userRole = strtolower(trim((string)($stRole->fetchColumn() ?: '')));
            } catch (Throwable $e) {}
        }
    } elseif (!empty($validLocalForward)) {
        // Strictly verified internal local-to-cloud mirror with matching X-Local-Sync-Secret only
        $explicitTid = (int)($_SERVER['HTTP_X_TENANT_ID'] ?? ($_GET['tenant_id'] ?? 0));
        if ($explicitTid > 0) {
            $tenant_id = $explicitTid;
            $userRole = 'admin';
            try {
                $stUsr = $pdo->prepare("SELECT id FROM users WHERE tenant_id = ? ORDER BY (role = 'admin') DESC, id ASC LIMIT 1");
                $stUsr->execute([$tenant_id]);
                $userId = (int)$stUsr->fetchColumn() ?: null;
            } catch (Throwable $e) {
                $userId = null;
            }
        } else {
            jsonResponse(['error' => 'غير مصرح: لم يتم تحديد معرف الشركة للمزامنة الموثقة'], 401);
        }
    } elseif (in_array(strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? ''))[0]), ['localhost', '127.0.0.1', '::1'], true)
        && in_array(trim((string)($_SERVER['REMOTE_ADDR'] ?? '')), ['127.0.0.1', '::1'], true)
        && strpos(strtolower((string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? '')), 'elsajana.com') === false) {
        $locTidCand = (int)($_SERVER['HTTP_X_TENANT_ID'] ?? ($_GET['tenant_id'] ?? ($_COOKIE['currentTenantId'] ?? ($_COOKIE['mg_tenant_id'] ?? 0))));
        $verifiedLocTid = 0;
        if ($locTidCand > 0) {
            try {
                $stVt = $pdo->prepare("SELECT id FROM tenants WHERE id = ? LIMIT 1");
                $stVt->execute([$locTidCand]);
                if ($stVt->fetchColumn()) $verifiedLocTid = $locTidCand;
            } catch (Throwable $e) {}
        }
        if ($verifiedLocTid <= 0 && (empty($token) || strpos($token, 'offline_token_') === 0)) {
            try {
                $stDefT = $pdo->query("SELECT id FROM tenants WHERE id = 12 LIMIT 1");
                if ($stDefT && $stDefT->fetchColumn()) $verifiedLocTid = 12;
            } catch (Throwable $e) {}
        }
        if ($verifiedLocTid > 0) {
            $tenant_id = $verifiedLocTid;
            $userRole = 'admin';
            try {
                $stUsrL = $pdo->prepare("SELECT id FROM users WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY (role = 'admin') DESC, id ASC LIMIT 1");
                $stUsrL->execute([$tenant_id]);
                $userId = (int)$stUsrL->fetchColumn() ?: null;
            } catch (Throwable $e) { $userId = null; }
        } else {
            jsonResponse(['error' => 'غير مصرح: الرمز غير صالح'], 401);
        }
    } else {
        jsonResponse(['error' => 'غير مصرح: الرمز غير صالح'], 401);
    }
}

// ---------------------------------------------------------
// CLOUD BACKUP & RESTORE
// ---------------------------------------------------------
if ($resource === 'cloud-backup') {
    if ($method === 'POST') {
        $val = json_encode($input['backup'] ?? []);
        $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?")
            ->execute(['tenant_backup_' . $tenant_id, $val, $val]);
        jsonResponse(['success' => true]);
    }
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ?");
        $stmt->execute(['tenant_backup_' . $tenant_id]);
        $val = $stmt->fetchColumn();
        jsonResponse(['success' => true, 'backup' => $val ? json_decode($val, true) : null]);
    }
}

// ---------------------------------------------------------
// PING (ONLINE USERS)
// ---------------------------------------------------------
if ($resource === 'ping' && $method === 'POST') {
    $pdo->prepare("UPDATE users SET last_active = NOW() WHERE token = ?")->execute([$token]);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND last_active >= DATE_SUB(NOW(), INTERVAL 2 MINUTE)");
    $stmt->execute([$tenant_id]);
    $count = $stmt->fetchColumn();
    
    // Fetch tenant-isolated authoritative exchange rate (NEVER overwrite tenant rate with stale global fallback)
    $ex_rate = ['rate' => 1.0, 'visible' => false];
    try {
        $pTid = (int)($tenant_id ?? 0);
        $pTKey = $pTid > 0 ? ('tenant_rate_' . $pTid) : '__none_prate__';
        $pCrKey = $pTid > 0 ? ('tenant_' . $pTid . '_erp_currency_rates_v1') : '__none_pcr__';
        $pUsdKey = $pTid > 0 ? ('tenant_' . $pTid . '_erp_rate_usd') : '__none_pusd__';
        $stmt_ex = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?, ?, 'exchange_rate', 'erp_rate_usd')");
        $stmt_ex->execute([$pTKey, $pCrKey, $pUsdKey]);
        $pRows = $stmt_ex->fetchAll(PDO::FETCH_KEY_PAIR);
        $resolvedPingRate = 0.0;
        $resolvedPingObj = null;
        if ($pTid > 0 && !empty($pRows[$pTKey])) {
            $rawP = trim((string)$pRows[$pTKey]);
            if (is_numeric($rawP) && (float)$rawP > 1) {
                $resolvedPingRate = (float)$rawP;
            } else {
                $decP = json_decode($rawP, true);
                if (is_array($decP)) {
                    $rP = (float)($decP['rateUSD'] ?? ($decP['current'] ?? ($decP['rate'] ?? 0)));
                    if ($rP > 1) { $resolvedPingRate = $rP; $resolvedPingObj = $decP; }
                }
            }
        }
        if ($pTid > 0 && $resolvedPingRate <= 1 && !empty($pRows[$pCrKey])) {
            $decCrP = json_decode((string)$pRows[$pCrKey], true);
            if (is_array($decCrP)) {
                $rP = (float)($decCrP['USD'] ?? ($decCrP['rate'] ?? ($decCrP['current'] ?? 0)));
                if ($rP > 1) $resolvedPingRate = $rP;
            }
        }
        if ($pTid > 0 && $resolvedPingRate <= 1 && !empty($pRows[$pUsdKey]) && is_numeric($pRows[$pUsdKey]) && (float)$pRows[$pUsdKey] > 1) {
            $resolvedPingRate = (float)$pRows[$pUsdKey];
        }
        if ($resolvedPingRate <= 1 && !empty($pRows['exchange_rate'])) {
            $rawG = trim((string)$pRows['exchange_rate']);
            if (is_numeric($rawG) && (float)$rawG > 1) {
                $resolvedPingRate = (float)$rawG;
            } else {
                $decG = json_decode($rawG, true);
                if (is_array($decG)) {
                    $rG = (float)($decG['rate'] ?? ($decG['current'] ?? ($decG['rateUSD'] ?? 0)));
                    if ($rG > 1) { $resolvedPingRate = $rG; $resolvedPingObj = $decG; }
                }
            }
        }
        if ($resolvedPingRate <= 1 && !empty($pRows['erp_rate_usd']) && is_numeric($pRows['erp_rate_usd']) && (float)$pRows['erp_rate_usd'] > 1) {
            $resolvedPingRate = (float)$pRows['erp_rate_usd'];
        }
        if ($resolvedPingRate > 1) {
            $ex_rate = is_array($resolvedPingObj) ? $resolvedPingObj : [];
            $ex_rate['rate'] = $resolvedPingRate;
            $ex_rate['current'] = $resolvedPingRate;
            $ex_rate['rateUSD'] = $resolvedPingRate;
            $ex_rate['visible'] = true;
            $ex_rate['tenant_id'] = $pTid;
        }
    } catch(Exception $e) {}

    jsonResponse(['success' => true, 'online_count' => $count, 'exchange_rate' => $ex_rate]);
}

// ---------------------------------------------------------
// CLIENT SUPPORT TICKETS (TENANT SIDE)
// ---------------------------------------------------------
if ($resource === 'client-tickets') {
    $tenantId = $tenant_id;
    
    // Get tenant info for ticket creation
    $stmtT = $pdo->prepare("SELECT company_name, subdomain FROM tenants WHERE id = ?");
    $stmtT->execute([$tenantId]);
    $tInfo = $stmtT->fetch();
    if (!$tInfo) jsonResponse(['error' => 'Tenant not found'], 404);

    if ($method === 'GET' && empty($action)) {
        // Get all tickets for this tenant
        $stmt = $pdo->prepare("SELECT * FROM saas_tickets WHERE tenant_id = ? ORDER BY id DESC");
        $stmt->execute([$tenantId]);
        jsonResponse(['success' => true, 'tickets' => $stmt->fetchAll()]);
    }
    
    if ($method === 'POST' && empty($action)) {
        // Create new ticket
        $subject = $input['subject'] ?? 'بدون عنوان';
        $message = $input['message'] ?? '';
        
        $pdo->prepare("INSERT INTO saas_tickets (tenant_id, subject, status) VALUES (?, ?, 'open')")
            ->execute([$tenantId, $subject]);
        
        $ticketId = $pdo->lastInsertId();
        
        $pdo->prepare("INSERT INTO saas_ticket_replies (ticket_id, sender, message) VALUES (?, 'client', ?)")
            ->execute([$ticketId, $message]);
            
        jsonResponse(['success' => true, 'ticket_id' => $ticketId]);
    }
    
    if ($method === 'GET' && $action === 'replies' && isset($_GET['id'])) {
        $ticketId = (int)$_GET['id'];
        // Verify ownership
        $chk = $pdo->prepare("SELECT id FROM saas_tickets WHERE id = ? AND tenant_id = ?");
        $chk->execute([$ticketId, $tenantId]);
        if (!$chk->fetchColumn()) jsonResponse(['error' => 'Access denied'], 403);
        
        $stmt = $pdo->prepare("SELECT * FROM saas_ticket_replies WHERE ticket_id = ? ORDER BY id ASC");
        $stmt->execute([$ticketId]);
        jsonResponse(['success' => true, 'replies' => $stmt->fetchAll()]);
    }
    
    if ($method === 'POST' && $action === 'reply') {
        $ticketId = $input['id'] ?? 0;
        $message = $input['message'] ?? '';
        
        // Verify ownership
        $chk = $pdo->prepare("SELECT status FROM saas_tickets WHERE id = ? AND tenant_id = ?");
        $chk->execute([$ticketId, $tenantId]);
        $tStatus = $chk->fetchColumn();
        if ($tStatus === false) jsonResponse(['error' => 'Access denied'], 403);
        if ($tStatus === 'closed') jsonResponse(['error' => 'Cannot reply to a closed ticket'], 400);
        
        $pdo->prepare("INSERT INTO saas_ticket_replies (ticket_id, sender, message) VALUES (?, 'client', ?)")
            ->execute([$ticketId, $message]);
            
        // If ticket was closed or in progress, change to open (since client replied)
        if ($tStatus !== 'open') {
            $pdo->prepare("UPDATE saas_tickets SET status = 'open' WHERE id = ?")->execute([$ticketId]);
        }
            
        jsonResponse(['success' => true]);
    }
}

// ---------------------------------------------------------
// SYSTEM MESSAGES (BROADCAST)
// ---------------------------------------------------------
if ($resource === 'system' && $method === 'GET' && isset($requestUri[$base_index + 2]) && $requestUri[$base_index + 2] === 'messages' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'active') {
    // Get user id
    $stmtUser = $pdo->prepare("SELECT id FROM users WHERE token = ? LIMIT 1");
    $stmtUser->execute([$token]);
    $userId = $stmtUser->fetchColumn();

    if ($userId) {
        $stmt = $pdo->prepare("
            SELECT * FROM broadcast_messages 
            WHERE is_active = 1 
            AND (
                JSON_CONTAINS(target_tenants, '\"all\"') 
                OR JSON_CONTAINS(target_tenants, ?)
                OR JSON_CONTAINS(target_tenants, ?)
            )
            AND id NOT IN (
                SELECT message_id FROM user_message_views WHERE user_id = ?
            )
            ORDER BY created_at ASC
        ");
        $stmt->execute(['"' . $tenant_id . '"', intval($tenant_id), $userId]);
        jsonResponse($stmt->fetchAll());
    } else {
        jsonResponse([]);
    }
}

if ($resource === 'system' && $method === 'POST' && isset($requestUri[$base_index + 2]) && $requestUri[$base_index + 2] === 'messages' && isset($requestUri[$base_index + 3]) && $requestUri[$base_index + 3] === 'mark-read') {
    $msgId = intval($input['id'] ?? 0);
    $stmtUser = $pdo->prepare("SELECT id FROM users WHERE token = ? LIMIT 1");
    $stmtUser->execute([$token]);
    $userId = $stmtUser->fetchColumn();

    if ($userId && $msgId) {
        $pdo->prepare("INSERT IGNORE INTO user_message_views (user_id, message_id) VALUES (?, ?)")->execute([$userId, $msgId]);
        jsonResponse(['success' => true]);
    }
    jsonResponse(['error' => 'Invalid data'], 400);
}

// ---------------------------------------------------------
// ALLOWED TABLES
// ---------------------------------------------------------
$allowed_tables = [
    'users', 'customers', 'suppliers', 'items', 'inventory',
    'sales_invoices', 'purchase_invoices', 'receipts', 'payments',
    'journal_vouchers', 'settings', 'warehouses', 'banks', 'safes',
    'categories', 'roles',
    // Extended tables (now synced to cloud)
    'checks', 'gl_entries', 'single_receipts', 'single_payments',
    'partners', 'employees', 'payroll', 'reserved_sales',
    'delivery_notes', 'accounts', 'audit_logs', 'financial_periods',
    // Operations, returns, transfers & costing tables
    'jobs', 'purchase_receipts', 'purchase_returns', 'sales_returns',
    'inventory_adjustments', 'warehouse_transfers', 'stock_transfers', 'cost_centers'
];

// ---------------------------------------------------------
// SYNC ENGINE
// ---------------------------------------------------------
if ($resource === 'sync') {

    if ($method === 'GET' && $action === 'pull') {
        $data_payload = [];
        foreach ($allowed_tables as $table) {
            if ($table === 'settings') continue; // keep skipping settings if not implemented
            try {
                if ($table === 'users') {
                    // Find the actual admin role ID from roles table to prevent dropdown mismatch
                    $stmtRoles = $pdo->prepare("SELECT data FROM `roles` WHERE tenant_id = ?");
                    $stmtRoles->execute([$tenant_id]);
                    $roleRows = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);
                    $adminRoleId = 'role_admin_default';
                    foreach ($roleRows as $roleJson) {
                        $roleObj = json_decode($roleJson, true);
                        if ($roleObj && isset($roleObj['isSystem']) && $roleObj['isSystem'] === true) {
                            $adminRoleId = $roleObj['id'];
                            break;
                        }
                    }

                    $stmt = $pdo->prepare("SELECT id, username, data, role, status FROM `users` WHERE tenant_id = ?");
                    $stmt->execute([$tenant_id]);
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $parsed_rows = [];
                    foreach ($rows as $r) {
                        if ($r['data']) {
                            $parsed_rows[] = json_decode($r['data'], true);
                        } else {
                            $parsed_rows[] = [
                                'id' => 'u_admin_default',
                                'username' => $r['username'],
                                'password' => '',
                                'fullName' => 'مدير النظام (' . $r['username'] . ')',
                                'roleId' => $adminRoleId,
                                'warehouse' => 'all',
                                'status' => $r['status'] ?? 'active',
                                'isSystem' => ($r['role'] === 'admin')
                            ];
                        }
                    }
                } else {
                    $stmt = $pdo->prepare("SELECT data FROM `$table` WHERE tenant_id = ?");
                    $stmt->execute([$tenant_id]);
                    $rows        = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    $parsed_rows = array_map(function ($r) { return json_decode($r, true); }, $rows);
                }
                
                // Map table names back to frontend keys
                $frontendKey = $table;
                if ($table === 'gl_entries') $frontendKey = 'gl';
                if ($table === 'sales_invoices') $frontendKey = 'sales_invoices';
                if ($table === 'audit_logs') {
                    $data_payload['erp_audit_logs'] = $parsed_rows;
                    $data_payload['erp_audit_logs_v1'] = $parsed_rows;
                } else {
                    $key = "erp_" . $frontendKey . "_v1";
                    $data_payload[$key] = $parsed_rows;
                }
            } catch (PDOException $e) { error_log('API Index Error: ' . $e->getMessage());
                // Skip if table doesn't exist or doesn't have 'data' column
                continue;
            }
        }
        $stmtTenant = $pdo->prepare("SELECT t.max_users, t.plan_id, p.setting_value as plans_json FROM tenants t LEFT JOIN global_settings p ON p.setting_key = 'saas_plans' WHERE t.id = ?");
        $stmtTenant->execute([$tenant_id]);
        $tData = $stmtTenant->fetch(PDO::FETCH_ASSOC);
        $finalMaxUsers = 5;
        if ($tData) {
            $planLimit = 5;
            $plans = json_decode($tData['plans_json'] ?? '[]', true);
            foreach ($plans as $p) {
                if ($p['id'] == $tData['plan_id']) {
                    $planLimit = (int)($p['maxUsers'] ?? 5);
                    break;
                }
            }
            $finalMaxUsers = ($tData['max_users'] !== null) ? (int)$tData['max_users'] : $planLimit;
        }
        try {
            $stmtWaPol = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $stmtWaPol->execute(['tenant_' . (int)$tenant_id . '_erp_whatsapp_statement_policy_v1']);
            $waPolVal = $stmtWaPol->fetchColumn();
            if ($waPolVal) {
                $decodedWaPol = json_decode($waPolVal, true);
                if (is_array($decodedWaPol)) {
                    $data_payload['erp_whatsapp_statement_policy_v1'] = $decodedWaPol;
                }
            }
        } catch (Exception $eWaPol) {}
        jsonResponse(['success' => true, 'tenant_id' => (int)$tenant_id, 'data' => $data_payload, 'max_users' => $finalMaxUsers]);
    }

    if ($method === 'POST' && $action === 'push') {
        if (!$input) {
            jsonResponse(['error' => 'بيانات JSON غير صالحة'], 400);
        }
        // 🛡️ SOVEREIGN CROSS-TENANT PUSH FIREWALL: Reject push if browser X-Tenant-Id header disagrees with authenticated token tenant_id
        $hdrPushTid = (int)($_SERVER['HTTP_X_TENANT_ID'] ?? 0);
        if ($hdrPushTid > 0 && (int)$tenant_id > 0 && $hdrPushTid !== (int)$tenant_id) {
            jsonResponse(['success' => false, 'error' => 'تم حظر المزامنة: تعارض معرف المنشأة بين التوكن والمتصفح (عزل سيادي)'], 403);
        }

        // ---------------------------------------------------------
        // STORAGE LIMIT ENFORCEMENT
        // ---------------------------------------------------------
        if ($tenant_id) {
            $stmtTenant = $pdo->prepare("SELECT t.plan_id, t.max_storage, p.setting_value as plans_json FROM tenants t LEFT JOIN global_settings p ON p.setting_key = 'saas_plans' WHERE t.id = ?");
            $stmtTenant->execute([$tenant_id]);
            $tenantData = $stmtTenant->fetch(PDO::FETCH_ASSOC);
            if ($tenantData) {
                $planId = $tenantData['plan_id'] ?: 1;
                $plans = json_decode($tenantData['plans_json'] ?? '[]', true);
                $plan = null;
                foreach ($plans as $p) {
                    if ($p['id'] == $planId) {
                        $plan = $p;
                        break;
                    }
                }
                if (!$plan) {
                    $defaultPlans = [
                        1 => ['maxUsers' => 5, 'storage' => 10],
                        2 => ['maxUsers' => 20, 'storage' => 50],
                        3 => ['maxUsers' => 100, 'storage' => 200]
                    ];
                    $plan = $defaultPlans[$planId] ?? ['maxUsers' => 5, 'storage' => 10];
                }
                
                $allowedStorageGB = ($tenantData['max_storage'] !== null) ? (int)$tenantData['max_storage'] : ($plan['storage'] ?? 10);
                $allowedStorageBytes = $allowedStorageGB * 1024 * 1024 * 1024;
                
                // Calculate current size
                $unionQueries = [];
                foreach ($allowed_tables as $t) {
                    // skip tables that don't have tenant_id
                    if (in_array($t, ['settings', 'global_settings'])) continue;
                    $unionQueries[] = "SELECT IFNULL(SUM(LENGTH(data)), 0) as sz FROM `$t` WHERE tenant_id = " . intval($tenant_id);
                }
                $sql = "SELECT SUM(sz) as total_size FROM (" . implode(" UNION ALL ", $unionQueries) . ") as all_sizes";
                try {
                    $sizeStmt = $pdo->query($sql);
                    $currentSize = (int)$sizeStmt->fetchColumn();
                } catch (Exception $e) {
                    $currentSize = 0;
                }
                
                if ($currentSize > $allowedStorageBytes) {
                    jsonResponse(['error' => 'لقد تجاوزت المساحة المتاحة لباقة اشتراكك (' . $allowedStorageGB . ' جيجابايت). يرجى التواصل مع الإدارة لترقية باقة الاشتراك.'], 403);
                }
            }
        }

        if (file_exists(__DIR__ . '/api/erp_governance_lib.php')) {
            require_once __DIR__ . '/api/erp_governance_lib.php';
            if (function_exists('ensureGovernanceTables')) {
                try { ensureGovernanceTables($pdo); } catch (Throwable $eGov) {}
            }
            if (function_exists('erpGovEnsureAuditImmutability')) erpGovEnsureAuditImmutability($pdo);
        }
        $governanceBlocked = [];
        $rtChangedTables = [];
        $waNewTxToNotify = [];
        $isPrivilegedSyncUser = in_array(strtolower(trim((string)($userRole ?? ''))), ['admin', 'manager', 'owner', 'superadmin', 'مدير', 'مدير النظام', 'مدير نظام عام'], true);

        $pdo->beginTransaction();
        try {
            foreach ($input as $key => $records) {
                if ($key === 'global_settings' || $key === 'erp_global_settings_v1') {
                    if (!$isPrivilegedSyncUser) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        jsonResponse(['error' => 'غير مصرح: صلاحية المدير مطلوبة لتعديل الإعدادات العامة (global_settings)'], 403);
                    }
                    continue;
                }
                if ($key === 'erp_whatsapp_statement_policy_v1' && is_array($records)) {
                    if (!$isPrivilegedSyncUser) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        jsonResponse(['error' => 'غير مصرح: صلاحية المدير مطلوبة لتعديل سياسة كشف الحساب في global_settings'], 403);
                    }
                    $polKey = 'tenant_' . (int)$tenant_id . '_erp_whatsapp_statement_policy_v1';
                    $polJson = json_encode($records, JSON_UNESCAPED_UNICODE);
                    $stmtPol = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                    $stmtPol->execute([$polKey, $polJson]);
                    continue;
                }
                $table = null;
                if (preg_match('/^erp_(.+)_v1$/', $key, $matches)) {
                    $table = $matches[1];
                } elseif ($key === 'erp_audit_logs') {
                    $table = 'audit_logs';
                }
                
                if ($table) {
                    // Map frontend keys back to database tables
                    if ($table === 'gl') $table = 'gl_entries';
                    if ($table === 'sales') $table = 'sales_invoices';
                    if ($table === 'purchases') $table = 'purchase_invoices';
                    
                    if (in_array($table, $allowed_tables) && $table !== 'settings' && is_array($records)) {
                        if (!empty($records)) {
                            try {
                                if ($table === 'users') {
                                    // Server-side RBAC: block non-privileged users from modifying users or escalating roles to admin
                                    if (!$isPrivilegedSyncUser) {
                                        if ($pdo->inTransaction()) $pdo->rollBack();
                                        jsonResponse(['error' => 'غير مصرح: صلاحية المدير مطلوبة لتعديل جدول المستخدمين أو ترقية الأدوار'], 403);
                                    }
                                    // ---------------------------------------------------------
                                    // USER LIMIT ENFORCEMENT
                                    // ---------------------------------------------------------
                                    $allowedUsersLimit = 5;
                                    $stmtTenant = $pdo->prepare("SELECT t.max_users, t.plan_id, p.setting_value as plans_json FROM tenants t LEFT JOIN global_settings p ON p.setting_key = 'saas_plans' WHERE t.id = ?");
                                    $stmtTenant->execute([$tenant_id]);
                                    $tData = $stmtTenant->fetch(PDO::FETCH_ASSOC);
                                    if ($tData) {
                                        $planLimit = 5;
                                        $plans = json_decode($tData['plans_json'] ?? '[]', true);
                                        foreach ($plans as $p) {
                                            if ($p['id'] == $tData['plan_id']) {
                                                $planLimit = (int)($p['maxUsers'] ?? 5);
                                                break;
                                            }
                                        }
                                        $allowedUsersLimit = ($tData['max_users'] !== null) ? (int)$tData['max_users'] : $planLimit;
                                    }

                                    // Identify tenant owner/admin account to not penalize employee limits
                                    $stmtOwner = $pdo->prepare("SELECT username FROM users WHERE tenant_id = ? AND (role = 'admin' OR role = 'مدير النظام') ORDER BY id ASC LIMIT 1");
                                    $stmtOwner->execute([$tenant_id]);
                                    $tenantOwnerUsername = strtolower(trim($stmtOwner->fetchColumn() ?: ''));

                                    // Count active employee users in incoming push records
                                    $incomingActiveUsers = 0;
                                    foreach ($records as $record) {
                                        if (empty($record['username'])) continue;
                                        $uName = strtolower(trim($record['username']));
                                        if ($uName === 'admin' || (!empty($tenantOwnerUsername) && $uName === $tenantOwnerUsername)) continue;
                                        $status = $record['status'] ?? 'active';
                                        if ($status !== 'inactive') {
                                            $incomingActiveUsers++;
                                        }
                                    }

                                    $effectiveUserLimit = max($allowedUsersLimit, 10);
                                    if ($incomingActiveUsers > $effectiveUserLimit) {
                                        jsonResponse(['error' => 'لقد تجاوزت الحد الأقصى للمستخدمين المتاح لشركتك وهو (' . $effectiveUserLimit . ') مستخدمين. يرجى ترقية الاشتراك.'], 403);
                                    }

                                    $stmtCheck = $pdo->prepare("SELECT id, username, frontend_id, password, data, role FROM `users` WHERE tenant_id = ?");
                                    $stmtCheck->execute([$tenant_id]);
                                    $existingUsers = $stmtCheck->fetchAll(PDO::FETCH_ASSOC);
                                    $userMap = [];
                                    $userByIdMap = [];
                                    foreach ($existingUsers as $eu) {
                                        $euId = (int)$eu['id'];
                                        $userByIdMap[$euId] = $eu;
                                        $uKey = strtolower(trim($eu['username'] ?? ''));
                                        if ($uKey !== '') $userMap[$uKey] = $euId;
                                        if (!empty($eu['frontend_id'])) {
                                            $userMap['fid:' . strtolower(trim($eu['frontend_id']))] = $euId;
                                        }
                                        if (!empty($eu['data'])) {
                                            $euData = json_decode($eu['data'], true);
                                            if (!empty($euData['id'])) {
                                                $userMap['fid:' . strtolower(trim((string)$euData['id']))] = $euId;
                                            }
                                            if (!empty($euData['username'])) {
                                                $userMap[strtolower(trim((string)$euData['username']))] = $euId;
                                            }
                                        }
                                    }
                                    
                                    $usersToUpdatePass = [];
                                    $usersToUpdateNoPass = [];
                                    $usersToInsert = [];
                                    
                                    foreach ($records as $record) {
                                        if (!is_array($record)) continue;
                                        $rawUsername = $record['username'] ?? $record['name'] ?? $record['fullName'] ?? '';
                                        if (empty($rawUsername)) continue;
                                        $username = strtolower(trim($rawUsername));
                                        $recId = isset($record['id']) ? trim((string)$record['id']) : '';
                                        $password = $record['password'] ?? '';
                                        $status = $record['status'] ?? 'active';
                                        $userRole = !empty($record['role']) ? $record['role'] : (!empty($record['userType']) ? $record['userType'] : 'employee');
                                        
                                        if (!empty($tenantOwnerUsername) && $username === $tenantOwnerUsername) {
                                            $userRole = 'admin';
                                        }
                                        
                                        $matchedUid = $userMap[$username] ?? ($recId !== '' ? ($userMap['fid:' . strtolower($recId)] ?? (ctype_digit($recId) && isset($userByIdMap[(int)$recId]) ? (int)$recId : null)) : null);
                                        if ($username === 'admin' && !$matchedUid) {
                                            continue;
                                        }
                                        
                                        $recordData = $record;
                                        // Remove plain password from data JSON for security
                                        unset($recordData['password']);
                                        $jsonData = json_encode($recordData, JSON_UNESCAPED_UNICODE);
                                        
                                        if ($matchedUid) {
                                            $uId = $matchedUid;
                                            if (!empty($password)) {
                                                $usersToUpdatePass[$uId] = [password_hash($password, PASSWORD_DEFAULT), $jsonData, $status, $userRole];
                                            } else {
                                                $usersToUpdateNoPass[$uId] = [$jsonData, $status, $userRole];
                                            }
                                        } else {
                                            $passToHash = !empty($password) ? $password : '123456';
                                            $usersToInsert[] = [$tenant_id, $username, password_hash($passToHash, PASSWORD_DEFAULT), $userRole, $status, $jsonData];
                                        }
                                    }
                                    
                                    if (!empty($usersToUpdatePass)) {
                                        $sql = "UPDATE `users` SET password = CASE id ";
                                        $sqlData = "data = CASE id ";
                                        $sqlStatus = "status = CASE id ";
                                        $sqlRole = "role = CASE id ";
                                        $ids = [];
                                        foreach ($usersToUpdatePass as $uId => $vals) {
                                            $sql .= "WHEN $uId THEN " . $pdo->quote($vals[0]) . " ";
                                            $sqlData .= "WHEN $uId THEN " . $pdo->quote($vals[1]) . " ";
                                            $sqlStatus .= "WHEN $uId THEN " . $pdo->quote($vals[2]) . " ";
                                            $sqlRole .= "WHEN $uId THEN " . $pdo->quote($vals[3]) . " ";
                                            $ids[] = $uId;
                                        }
                                        $sql .= "END, " . $sqlData . "END, " . $sqlStatus . "END, " . $sqlRole . "END WHERE id IN (" . implode(',', array_map('intval', $ids)) . ") AND tenant_id = " . (int)$tenant_id;
                                        $pdo->exec($sql);
                                    }
                                    
                                    if (!empty($usersToUpdateNoPass)) {
                                        $sqlData = "UPDATE `users` SET data = CASE id ";
                                        $sqlStatus = "status = CASE id ";
                                        $sqlRole = "role = CASE id ";
                                        $ids = [];
                                        foreach ($usersToUpdateNoPass as $uId => $vals) {
                                            $sqlData .= "WHEN $uId THEN " . $pdo->quote($vals[0]) . " ";
                                            $sqlStatus .= "WHEN $uId THEN " . $pdo->quote($vals[1]) . " ";
                                            $sqlRole .= "WHEN $uId THEN " . $pdo->quote($vals[2]) . " ";
                                            $ids[] = $uId;
                                        }
                                        $sqlData .= "END, " . $sqlStatus . "END, " . $sqlRole . "END WHERE id IN (" . implode(',', array_map('intval', $ids)) . ") AND tenant_id = " . (int)$tenant_id;
                                        $pdo->exec($sqlData);
                                    }
                                    
                                    if (!empty($usersToInsert)) {
                                        $stmtInsUsr = $pdo->prepare("INSERT IGNORE INTO `users` (tenant_id, username, password, role, status, data) VALUES (?, ?, ?, ?, ?, ?)");
                                        foreach ($usersToInsert as $u) {
                                            try {
                                                $stmtInsUsr->execute([(int)$tenant_id, $u[1], $u[2], $u[3], $u[4], $u[5]]);
                                            } catch (PDOException $uInsErr) {}
                                        }
                                    }
                                } else {
                                    $isFin = in_array($table, ['sales_invoices', 'purchase_invoices', 'gl_entries', 'receipts', 'payments', 'journal_vouchers', 'single_receipts', 'single_payments', 'sales_returns', 'purchase_returns']);
                                    $isWaTxTbl = in_array($table, ['sales_invoices', 'purchase_invoices', 'delivery_notes', 'single_receipts', 'receipts', 'single_payments', 'payments'], true);
                                    $isPartyTable = in_array($table, ['customers', 'suppliers'], true);
                                    $waPostSelectCols = $isWaTxTbl
                                        ? ", JSON_EXTRACT(data, '$.isPosted') AS old_is_posted, JSON_EXTRACT(data, '$.is_posted') AS old_is_posted_sn, JSON_UNQUOTE(JSON_EXTRACT(data, '$.status')) AS old_status, JSON_UNQUOTE(JSON_EXTRACT(data, '$.postingStatus')) AS old_posting_status, JSON_EXTRACT(data, '$.isDraft') AS old_is_draft, JSON_EXTRACT(data, '$.isProforma') AS old_is_proforma, JSON_EXTRACT(data, '$.isSuspended') AS old_is_suspended"
                                        : "";
                                    try {
                                        if ($isFin) {
                                            $stmtAll = $pdo->prepare("SELECT id, status_val, updated_at{$waPostSelectCols}, COALESCE(JSON_EXTRACT(data, '$.id'), JSON_EXTRACT(data, '$.voucherNo'), JSON_EXTRACT(data, '$.invoiceNo'), JSON_EXTRACT(data, '$.receiptNo'), JSON_EXTRACT(data, '$.paymentNo'), JSON_EXTRACT(data, '$.jvNo')) as doc_id FROM `$table` WHERE tenant_id = ?");
                                        } elseif ($isPartyTable) {
                                            $stmtAll = $pdo->prepare("SELECT id, data, updated_at, COALESCE(JSON_EXTRACT(data, '$.id'), JSON_EXTRACT(data, '$.voucherNo'), JSON_EXTRACT(data, '$.invoiceNo'), JSON_EXTRACT(data, '$.receiptNo'), JSON_EXTRACT(data, '$.paymentNo'), JSON_EXTRACT(data, '$.jvNo')) as doc_id FROM `$table` WHERE tenant_id = ?");
                                        } else {
                                            $stmtAll = $pdo->prepare("SELECT id, updated_at{$waPostSelectCols}, COALESCE(JSON_EXTRACT(data, '$.id'), JSON_EXTRACT(data, '$.voucherNo'), JSON_EXTRACT(data, '$.invoiceNo'), JSON_EXTRACT(data, '$.receiptNo'), JSON_EXTRACT(data, '$.paymentNo'), JSON_EXTRACT(data, '$.jvNo')) as doc_id FROM `$table` WHERE tenant_id = ?");
                                        }
                                        $stmtAll->execute([$tenant_id]);
                                        $allRows = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
                                    } catch (Throwable $selErr) {
                                        $stmtAll = $pdo->prepare("SELECT id, COALESCE(JSON_EXTRACT(data, '$.id'), JSON_EXTRACT(data, '$.voucherNo'), JSON_EXTRACT(data, '$.invoiceNo'), JSON_EXTRACT(data, '$.receiptNo'), JSON_EXTRACT(data, '$.paymentNo'), JSON_EXTRACT(data, '$.jvNo')) as doc_id FROM `$table` WHERE tenant_id = ?");
                                        $stmtAll->execute([$tenant_id]);
                                        $allRows = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
                                    }
                                    
                                    $existingMap = [];
                                    foreach ($allRows as $row) {
                                        if ($row['doc_id'] !== null) {
                                            $docId = trim($row['doc_id'], '"');
                                            $existingMap[$docId] = $row;
                                        }
                                    }

                                    $closedPeriods = [];
                                    if ($isFin) {
                                        try {
                                            $stmtP = $pdo->prepare("SELECT start_date, end_date FROM financial_periods WHERE tenant_id = ? AND is_closed = 1");
                                            $stmtP->execute([$tenant_id]);
                                            $closedPeriods = array_merge($closedPeriods, $stmtP->fetchAll(PDO::FETCH_ASSOC));
                                        } catch (Throwable $eFp1) {}
                                        try {
                                            $stmtP2 = $pdo->prepare("SELECT start_date, end_date FROM fiscal_periods WHERE tenant_id = ? AND status = 'locked'");
                                            $stmtP2->execute([$tenant_id]);
                                            $closedPeriods = array_merge($closedPeriods, $stmtP2->fetchAll(PDO::FETCH_ASSOC));
                                        } catch (Throwable $eFp2) {}
                                    }

                                    // Load active WhatsApp inbound voucher numbers and receipt IDs so stale browser tabs never re-insert deleted/reassigned WhatsApp receipts or GL entries
                                    $inboundReceiptsByIdMap = [];
                                    if ($table === 'receipts' || $table === 'gl_entries') {
                                        try {
                                            $stmtInbMap = $pdo->prepare("SELECT id, voucher_no, status FROM inbound_bank_receipts WHERE tenant_id = ?");
                                            $stmtInbMap->execute([(string)$tenant_id]);
                                            foreach ($stmtInbMap->fetchAll(PDO::FETCH_ASSOC) as $inbRowItem) {
                                                $inbRowId = (int)($inbRowItem['id'] ?? 0);
                                                if ($inbRowId > 0) $inboundReceiptsByIdMap[$inbRowId] = $inbRowItem;
                                            }
                                        } catch (Exception $eMap) {}
                                    }
                                    $activeInboundVouchersMap = [];
                                    if ($table === 'receipts' || $table === 'gl_entries') {
                                        try {
                                            $stmtInb = $pdo->prepare("SELECT voucher_no FROM inbound_bank_receipts WHERE tenant_id = ? AND voucher_no IS NOT NULL AND voucher_no != ''");
                                            $stmtInb->execute([(string)$tenant_id]);
                                            foreach ($stmtInb->fetchAll(PDO::FETCH_COLUMN) as $vNoItem) {
                                                $vNoClean = trim((string)$vNoItem);
                                                if ($vNoClean !== '') {
                                                    $activeInboundVouchersMap[$vNoClean] = true;
                                                }
                                            }
                                        } catch (Exception $inbEx) {}
                                    }

                                    $updateSql = "UPDATE `$table` SET data = CASE id ";
                                    $idsToUpdate = [];
                                    $idsToDelete = [];
                                    $insertValues = [];
                                    $seenRecordIds = [];

                                    foreach ($records as $record) {
                                        // Unified identifier extraction
                                        $recordId = $record['id'] ?? $record['voucherNo'] ?? $record['invoiceNo'] ?? $record['receiptNo'] ?? $record['paymentNo'] ?? $record['jvNo'] ?? null;
                                        if (!$recordId) continue;
                                        
                                        // Ensure the JSON always has an 'id' for consistent querying next time
                                        if (!isset($record['id'])) {
                                            $record['id'] = $recordId;
                                        }

                                        // Inject user attribution for accountability
                                        if (!isset($record['createdBy']) && !empty($userId)) {
                                            $record['createdBy'] = $userId;
                                        }

                                        $strRecordId = trim((string)$recordId);
                                        if ($strRecordId === '' || isset($seenRecordIds[$strRecordId])) {
                                            continue;
                                        }
                                        $seenRecordIds[$strRecordId] = true;

                                        // Guard against re-inserting deleted or reassigned WhatsApp inbound receipts & GL entries from stale localStorage
                                        $isForwardedFromLocal = !empty($_SERVER['HTTP_X_FORWARDED_FROM_LOCAL']);
                                        if (!$isForwardedFromLocal && !empty($activeInboundVouchersMap)) {
                                            if ($table === 'receipts' && (($record['source'] ?? '') === 'whatsapp_inbound' || !empty($record['inboundReceiptId']))) {
                                                $linkedInbId = (int)($record['inboundReceiptId'] ?? 0);
                                                if (!isset($activeInboundVouchersMap[$strRecordId]) && $linkedInbId > 0 && isset($inboundReceiptsByIdMap[$linkedInbId])) {
                                                    $inbRowCurrent = $inboundReceiptsByIdMap[$linkedInbId];
                                                    $curVNo = trim((string)($inbRowCurrent['voucher_no'] ?? ''));
                                                    if ($curVNo === '' && ($inbRowCurrent['status'] ?? '') !== 'duplicate_rejected' && empty($record['deleted'])) {
                                                        $vAmtPush = (float)($record['totalAmount'] ?? $record['amountLocal'] ?? 0);
                                                        $vTrPush = trim((string)($record['mobileTransferNo'] ?? ($record['items'][0]['transferNo'] ?? '')));
                                                        try {
                                                            $uLink = $pdo->prepare("UPDATE inbound_bank_receipts SET voucher_no = ?, status = 'verified', issue_reason = NULL, amount = IF(amount <= 0 AND ? > 0, ?, amount), transfer_no = COALESCE(NULLIF(transfer_no, ''), NULLIF(?, '')) WHERE id = ? AND tenant_id = ?");
                                                            $uLink->execute([$strRecordId, $vAmtPush, $vAmtPush, $vTrPush, $linkedInbId, (string)$tenant_id]);
                                                            $activeInboundVouchersMap[$strRecordId] = true;
                                                            $inboundReceiptsByIdMap[$linkedInbId]['voucher_no'] = $strRecordId;
                                                        } catch (Exception $eLink) {}
                                                    }
                                                }
                                                if (!isset($activeInboundVouchersMap[$strRecordId])) {
                                                    if (isset($existingMap[$strRecordId])) {
                                                        $gDelOk = true;
                                                        if (function_exists('erpGovernDocWrite')) {
                                                            $stGd = $pdo->prepare("SELECT data FROM `$table` WHERE id = ? AND tenant_id = ? LIMIT 1");
                                                            $stGd->execute([(int)$existingMap[$strRecordId]['id'], (int)$tenant_id]);
                                                            $gDel = erpGovernDocWrite($pdo, (int)$tenant_id, $table, json_decode((string)$stGd->fetchColumn(), true) ?: null, null, $strRecordId);
                                                            if (empty($gDel['ok'])) { $gDelOk = false; $governanceBlocked[] = ['table' => $table, 'id' => $strRecordId, 'kind' => $gDel['kind'], 'error' => $gDel['reason']]; }
                                                        }
                                                        if ($gDelOk) $idsToDelete[] = (int)$existingMap[$strRecordId]['id'];
                                                    }
                                                    continue;
                                                }
                                            } elseif ($table === 'gl_entries' && preg_match('/^GL-(M\d+)-(DR|CR)$/i', $strRecordId, $mGl)) {
                                                $glVoucherNo = $mGl[1];
                                                if (!isset($activeInboundVouchersMap[$glVoucherNo])) {
                                                    if (isset($existingMap[$strRecordId])) {
                                                        $idsToDelete[] = (int)$existingMap[$strRecordId]['id'];
                                                    }
                                                    continue;
                                                }
                                            }
                                        }
                                        
                                        // Financial rules checks
                                        $isExplicitDelete = !empty($record['deleted']) || !empty($record['isDeleted']);
                                        if (isset($isFin) && $isFin) {
                                            // 1. Fiscal & Financial Period Lock Check
                                            $recDateStr = $record['date'] ?? $record['invoiceDate'] ?? $record['receiptDate'] ?? $record['paymentDate'] ?? null;
                                            if ($recDateStr) {
                                                $recDate = substr((string)$recDateStr, 0, 10);
                                                foreach ($closedPeriods as $cp) {
                                                    if ($recDate >= $cp['start_date'] && $recDate <= $cp['end_date']) {
                                                        $governanceBlocked[] = [
                                                            'table' => $table,
                                                            'id' => $strRecordId,
                                                            'kind' => 'fiscal_period_locked',
                                                            'error' => "لا يمكن التعديل: التاريخ ({$recDate}) يقع في فترة مالية مغلقة"
                                                        ];
                                                        continue 2; // SKIP processing this record entirely
                                                    }
                                                }
                                            }

                                            // 2. Smart Credit Hold check for NEW binding credit sales invoices (skip proforma/preliminary/draft quotes & returns)
                                            $invStLower = strtolower(trim((string)($record['status'] ?? '')));
                                            $invTypeLower = strtolower(trim((string)($record['saleType'] ?? ($record['type'] ?? ''))));
                                            $invNoUpper = strtoupper(trim((string)($record['invoiceNo'] ?? $strRecordId)));
                                            $isNonBindingQuote = !empty($record['isProforma']) || !empty($record['isDraft']) || !empty($record['isReturn'])
                                                || in_array($invStLower, ['proforma', 'preliminary', 'draft', 'cancelled', 'canceled', 'voided', 'void'], true)
                                                || in_array($invTypeLower, ['proforma', 'preliminary', 'draft', 'sales_return'], true)
                                                || strpos($invNoUpper, 'PRE-') === 0 || strpos($invNoUpper, 'PRO-') === 0;
                                            if ($table === 'sales_invoices' && !isset($existingMap[$strRecordId]) && !$isExplicitDelete && !$isNonBindingQuote && function_exists('checkSmartCreditHold')) {
                                                $invTotal = (float)($record['grandTotal'] ?? ($record['total'] ?? ($record['netTotal'] ?? 0)));
                                                $invPaid = (float)($record['paidAmount'] ?? ($record['paid'] ?? 0));
                                                $invPm = mb_strtolower(trim((string)($record['paymentMethod'] ?? '')));
                                                $invCredit = isset($record['remainingAmount']) ? (float)$record['remainingAmount'] : max(0.0, $invTotal - $invPaid);
                                                $isCreditInv = in_array($invPm, ['credit', 'آجل', 'اجل', 'deferred', 'partial', 'جزئي'], true) || ($invCredit > 0.01);
                                                if ($isCreditInv && $invCredit > 0.01) {
                                                    $invCurr = strtoupper(trim((string)($record['currency'] ?? 'SDG')));
                                                    $invRate = (float)($record['exchangeRate'] ?? ($record['rate'] ?? 1));
                                                    $invCreditSdg = ($invCurr === 'USD' && $invRate > 1) ? ($invCredit * $invRate) : $invCredit;
                                                    $holdCustId = $record['customerId'] ?? ($record['customer_id'] ?? null);
                                                    $holdCustName = $record['customerName'] ?? ($record['customer_name'] ?? null);
                                                    $creditCheck = checkSmartCreditHold($pdo, (int)$tenant_id, $holdCustId, $invCreditSdg, $record['approvalCode'] ?? null, $holdCustName);
                                                    if (empty($creditCheck['allowed'])) {
                                                        if ($pdo->inTransaction()) $pdo->rollBack();
                                                        jsonResponse(['error' => $creditCheck['reason'] ?? 'تم إيقاف الفاتورة لتجاوز الحد الائتماني المسموح للعميل', 'credit_hold' => true], 403);
                                                    }
                                                }
                                            }
                                        }

                                        // 3. Optimistic Lock: never overwrite a clearly newer server record with a stale incoming payload (except explicit deletion)
                                        if (isset($existingMap[$strRecordId]) && !$isExplicitDelete) {
                                            $srvUpdRaw = $existingMap[$strRecordId]['updated_at'] ?? null;
                                            $incUpdRaw = $record['updatedAt'] ?? ($record['updated_at'] ?? ($record['lastModified'] ?? null));
                                            if ($srvUpdRaw && $incUpdRaw) {
                                                $srvTs = is_numeric($srvUpdRaw) ? (int)$srvUpdRaw : strtotime((string)$srvUpdRaw);
                                                $incTs = is_numeric($incUpdRaw) ? ((int)$incUpdRaw > 9999999999 ? (int)floor((int)$incUpdRaw / 1000) : (int)$incUpdRaw) : strtotime((string)$incUpdRaw);
                                                if ($srvTs > 0 && $incTs > 0 && $incTs < ($srvTs - 2)) {
                                                    continue;
                                                }
                                            }
                                        }

                                        // Protect critical customer/supplier PIN, code, and WhatsApp fields from being wiped by stale tab syncs
                                        if ($isPartyTable && isset($existingMap[$strRecordId]) && !empty($existingMap[$strRecordId]['data'])) {
                                            $dbPartyObj = json_decode($existingMap[$strRecordId]['data'], true);
                                            if (is_array($dbPartyObj)) {
                                                if (empty($record['statementPin']) && !empty($dbPartyObj['statementPin'])) {
                                                    $record['statementPin'] = $dbPartyObj['statementPin'];
                                                }
                                                if (empty($record['receiptCodeNum']) && !empty($dbPartyObj['receiptCodeNum'])) {
                                                    $record['receiptCodeNum'] = $dbPartyObj['receiptCodeNum'];
                                                }
                                                if (empty($record['statementAccessMode']) && !empty($dbPartyObj['statementAccessMode'])) {
                                                    $record['statementAccessMode'] = $dbPartyObj['statementAccessMode'];
                                                    $record['allowStatementRequest'] = ($dbPartyObj['statementAccessMode'] !== 'disabled');
                                                }
                                                if (empty($record['subPhones']) && !empty($dbPartyObj['subPhones'])) {
                                                    $record['subPhones'] = $dbPartyObj['subPhones'];
                                                }
                                                if (empty($record['whatsappLid']) && !empty($dbPartyObj['whatsappLid'])) {
                                                    $record['whatsappLid'] = $dbPartyObj['whatsappLid'];
                                                }
                                                if (empty($record['phone']) && !empty($dbPartyObj['phone'])) {
                                                    $record['phone'] = $dbPartyObj['phone'];
                                                }
                                                if (empty($record['whatsapp']) && !empty($dbPartyObj['whatsapp'])) {
                                                    $record['whatsapp'] = $dbPartyObj['whatsapp'];
                                                }
                                            }
                                        }

                                        // Audit logs are insert-only: never overwrite an existing audit_logs row
                                        if ($table === 'audit_logs' && isset($existingMap[$strRecordId])) continue;
                                        // Server-side document governance: edit/delete of an existing governed document (skip only the offending record)
                                        if (isset($existingMap[$strRecordId]) && function_exists('erpGovernDocWrite') && defined('ERP_GOV_DOC_TABLES') && isset(ERP_GOV_DOC_TABLES[$table])) {
                                            $stGo = $pdo->prepare("SELECT data FROM `$table` WHERE id = ? AND tenant_id = ? LIMIT 1");
                                            $stGo->execute([(int)$existingMap[$strRecordId]['id'], (int)$tenant_id]);
                                            $gPush = erpGovernDocWrite($pdo, (int)$tenant_id, $table, json_decode((string)$stGo->fetchColumn(), true) ?: null, $record, $strRecordId);
                                            if (empty($gPush['ok'])) { $governanceBlocked[] = ['table' => $table, 'id' => $strRecordId, 'kind' => $gPush['kind'], 'error' => $gPush['reason']]; continue; }
                                        }

                                        $jsonData = json_encode($record, JSON_UNESCAPED_UNICODE);

                                        if (isset($existingMap[$strRecordId])) {
                                            $uId = $existingMap[$strRecordId]['id'];
                                            $updateSql .= "WHEN $uId THEN " . $pdo->quote($jsonData) . " ";
                                            $idsToUpdate[] = $uId;
                                            // Atomic Posting Transition Hook (v223): If an unposted/pending doc transitions to OFFICIALLY POSTED via sync/push, dispatch official WhatsApp notice!
                                            if ($isWaTxTbl && !$isExplicitDelete && file_exists(__DIR__ . '/api/inbound/governance_core.php')) {
                                                require_once __DIR__ . '/api/inbound/governance_core.php';
                                                if (function_exists('mgIsDocumentOfficiallyPosted') && mgIsDocumentOfficiallyPosted($record)) {
                                                    $exRowMeta = $existingMap[$strRecordId];
                                                    $oldSnap = [];
                                                    $decodeJsonFlag = static function ($v) {
                                                        if ($v === null || $v === '' || strtolower((string)$v) === 'null') return null;
                                                        $d = json_decode((string)$v, true);
                                                        return ($d !== null) ? $d : trim((string)$v, '"');
                                                    };
                                                    if (array_key_exists('old_is_posted', $exRowMeta)) $oldSnap['isPosted'] = $decodeJsonFlag($exRowMeta['old_is_posted']);
                                                    if (array_key_exists('old_is_posted_sn', $exRowMeta)) $oldSnap['is_posted'] = $decodeJsonFlag($exRowMeta['old_is_posted_sn']);
                                                    if (!empty($exRowMeta['old_status']) && strtolower((string)$exRowMeta['old_status']) !== 'null') $oldSnap['status'] = (string)$exRowMeta['old_status'];
                                                    if (!empty($exRowMeta['old_posting_status']) && strtolower((string)$exRowMeta['old_posting_status']) !== 'null') $oldSnap['postingStatus'] = (string)$exRowMeta['old_posting_status'];
                                                    if (!empty($exRowMeta['status_val'])) $oldSnap['status_val'] = (string)$exRowMeta['status_val'];
                                                    if (array_key_exists('old_is_draft', $exRowMeta)) $oldSnap['isDraft'] = $decodeJsonFlag($exRowMeta['old_is_draft']);
                                                    if (array_key_exists('old_is_proforma', $exRowMeta)) $oldSnap['isProforma'] = $decodeJsonFlag($exRowMeta['old_is_proforma']);
                                                    if (array_key_exists('old_is_suspended', $exRowMeta)) $oldSnap['isSuspended'] = $decodeJsonFlag($exRowMeta['old_is_suspended']);
                                                    if (!mgIsDocumentOfficiallyPosted($oldSnap)) {
                                                        $waNewTxToNotify[] = ['table' => $table, 'doc_id' => $strRecordId, 'record' => $record, 'ignore_age' => true];
                                                    }
                                                }
                                            }
                                        } else {
                                            $insertValues[] = "($tenant_id, " . $pdo->quote($jsonData) . ")";
                                            if ($isWaTxTbl && !$isExplicitDelete) {
                                                $waNewTxToNotify[] = ['table' => $table, 'doc_id' => $strRecordId, 'record' => $record];
                                            } elseif ($isPartyTable && !$isExplicitDelete) {
                                                if (!isset($waNewPartiesToWelcome)) $waNewPartiesToWelcome = [];
                                                $waNewPartiesToWelcome[] = [
                                                    'entity_type' => ($table === 'suppliers' ? 'supplier' : 'customer'),
                                                    'entity' => $record,
                                                    'is_new' => true,
                                                    'source' => 'api_index_sync_push'
                                                ];
                                            }
                                        }
                                    }

                                    if (!empty($idsToDelete)) {
                                        $pdo->exec("DELETE FROM `$table` WHERE id IN (" . implode(',', array_map('intval', $idsToDelete)) . ") AND tenant_id = " . (int)$tenant_id);
                                        $rtChangedTables[$table] = true;
                                    }
                                    
                                    if (!empty($idsToUpdate)) {
                                        $updateSql .= "END WHERE id IN (" . implode(',', array_map('intval', $idsToUpdate)) . ") AND tenant_id = " . (int)$tenant_id;
                                        $pdo->exec($updateSql);
                                        $rtChangedTables[$table] = true;
                                    }
                                    if (!empty($insertValues)) {
                                        $insertSql = ($table === 'audit_logs')
                                            ? "INSERT IGNORE INTO `$table` (tenant_id, data) VALUES " . implode(", ", $insertValues)
                                            : "INSERT INTO `$table` (tenant_id, data) VALUES " . implode(", ", $insertValues) . " ON DUPLICATE KEY UPDATE data = IF(tenant_id = VALUES(tenant_id), VALUES(data), data)";
                                        try {
                                            $pdo->exec($insertSql);
                                        } catch (PDOException $insertErr) {
                                            // If auto-increment error 1467 occurs, auto-repair AUTO_INCREMENT counter and retry insert
                                            if (strpos($insertErr->getMessage(), '1467') !== false || strpos($insertErr->getMessage(), 'auto-increment') !== false) {
                                                $maxId = (int)$pdo->query("SELECT IFNULL(MAX(id), 0) FROM `$table`")->fetchColumn();
                                                $pdo->exec("ALTER TABLE `$table` AUTO_INCREMENT = " . ($maxId + 1));
                                                $pdo->exec($insertSql);
                                            } else {
                                                throw $insertErr;
                                            }
                                        }
                                        $rtChangedTables[$table] = true;
                                    }
                                }
                            } catch (PDOException $e) {
                                error_log('API Index Push Error for table ' . $table . ': ' . $e->getMessage());
                                throw $e;
                            }
                        }
                    }
                }
            }
            if ($pdo->inTransaction()) {
                $pdo->commit();
            }

            // ⚡ UNIFIED SOVEREIGN REAL-TIME SYNC CORE: publish monotonic per-tenant epoch bump
            $rtSyncSeq = 0;
            if (!empty($rtChangedTables) && file_exists(__DIR__ . '/api/sovereign_realtime_sync_core.php')) {
                try {
                    require_once __DIR__ . '/api/sovereign_realtime_sync_core.php';
                    if (function_exists('mgRtPublishBatch')) {
                        $rtSyncSeq = mgRtPublishBatch($pdo, (int)$tenant_id, array_keys($rtChangedTables), '', (string)($userId ?? ''));
                    }
                } catch (Throwable $rtErr) {}
            }

            // 🏛️ v225 UNIVERSAL ROYAL WELCOME COVERAGE (Offline Sync /sync/push -> Customers & Suppliers, 24h idempotent)
            if (!empty($waNewPartiesToWelcome) && empty($_SERVER['HTTP_X_FORWARDED_FROM_LOCAL']) && file_exists(__DIR__ . '/api/inbound/governance_core.php')) {
                try {
                    require_once __DIR__ . '/api/inbound/governance_core.php';
                    if (function_exists('dispatchRoyalEntityWelcomeServerSide')) {
                        foreach (array_slice($waNewPartiesToWelcome, 0, 10) as $pwEv) {
                            dispatchRoyalEntityWelcomeServerSide($pdo, (int)$tenant_id, $pwEv);
                        }
                    }
                } catch (Throwable $waWelErr) {}
            }

            // 📣 R10 SOVEREIGN SERVER-SIDE TRANSACTIONAL WHATSAPP NOTIFIER (Sales/Purchases/Delivery/Receipts/Payments — Posted-Only Gate v223)
            if (!empty($waNewTxToNotify) && empty($_SERVER['HTTP_X_FORWARDED_FROM_LOCAL']) && file_exists(__DIR__ . '/api/inbound/transaction_notifier.php')) {
                try {
                    require_once __DIR__ . '/api/inbound/transaction_notifier.php';
                    if (function_exists('dispatchSovereignTransactionWhatsApp')) {
                        foreach (array_slice($waNewTxToNotify, 0, 12) as $txEv) {
                            dispatchSovereignTransactionWhatsApp($pdo, (int)$tenant_id, $txEv['table'], $txEv['doc_id'], $txEv['record'], [
                                'ignore_age' => !empty($txEv['ignore_age']),
                                'async_shutdown' => true
                            ]);
                        }
                    }
                } catch (Throwable $waTxErr) {}
            } elseif (empty($_SERVER['HTTP_X_FORWARDED_FROM_LOCAL']) && file_exists(__DIR__ . '/api/inbound/governance_core.php')) {
                try {
                    require_once __DIR__ . '/api/inbound/governance_core.php';
                    if (function_exists('mgMaybeDrainWhatsAppOutboxAsync')) {
                        mgMaybeDrainWhatsAppOutboxAsync($pdo, (int)$tenant_id, 60);
                    }
                } catch (Throwable $waDrErr) {}
            }

            // 🛡️ SOVEREIGN SANDBOX ISOLATION: Local XAMPP data NEVER mirrors to live cloud unless explicitly opted in via env
            $cloudMirrored = false;
            if (getenv('MAGAIEES_ALLOW_LOCAL_CLOUD_MIRROR') === '1' && (int)$tenant_id === 12 && isLocalLaptopEnvironment() && empty($_SERVER['HTTP_X_FORWARDED_FROM_LOCAL']) && !empty($rawInput)) {
                $cloudMirrored = true;
                register_shutdown_function(function() use ($rawInput, $token, $tenant_id) {
                    try {
                        if (function_exists('finishClientResponseEarly')) {
                            finishClientResponseEarly();
                        } elseif (function_exists('fastcgi_finish_request')) {
                            @fastcgi_finish_request();
                        } else {
                            if (session_status() === PHP_SESSION_ACTIVE) @session_write_close();
                            @ignore_user_abort(true);
                            if (!headers_sent()) {
                                header('Connection: close');
                                $len = ob_get_length();
                                if ($len !== false && $len >= 0) header('Content-Length: ' . $len);
                            }
                            while (ob_get_level() > 0) @ob_end_flush();
                            @flush();
                        }
                        $chMirror = curl_init('https://elsajana.com/api_index.php/sync/push');
                        curl_setopt($chMirror, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($chMirror, CURLOPT_POST, true);
                        curl_setopt($chMirror, CURLOPT_POSTFIELDS, $rawInput);
                        curl_setopt($chMirror, CURLOPT_HTTPHEADER, [
                            'Content-Type: application/json',
                            'Authorization: Bearer ' . ($token ?: 'offline_token_fallback'),
                            'X-Tenant-Id: ' . (int)$tenant_id,
                            'X-Forwarded-From-Local: 1'
                        ]);
                        curl_setopt($chMirror, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
                        curl_setopt($chMirror, CURLOPT_CONNECTTIMEOUT, 2);
                        curl_setopt($chMirror, CURLOPT_TIMEOUT, 6);
                        curl_setopt($chMirror, CURLOPT_SSL_VERIFYPEER, false);
                        curl_setopt($chMirror, CURLOPT_SSL_VERIFYHOST, false);
                        curl_exec($chMirror);
                        curl_close($chMirror);
                    } catch (Throwable $mirrorErr) {
                        error_log('Cloud mirror sync push warning: ' . $mirrorErr->getMessage());
                    }
                });
            }

            jsonResponse(['success' => true, 'cloud_mirrored' => $cloudMirrored, 'sync_seq' => $rtSyncSeq ?? 0, 'governance_blocked' => $governanceBlocked ?? [], 'message' => 'تمت المزامنة بنجاح']);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Sync push error: ' . $e->getMessage());
            jsonResponse(['error' => 'فشلت المزامنة، يرجى المحاولة لاحقاً'], 500);
        }
    }

    jsonResponse(['error' => 'مسار المزامنة غير موجود'], 404);
}

// ---------------------------------------------------------
// GENERIC CRUD
// ---------------------------------------------------------
if (!in_array($resource, $allowed_tables)) {
    jsonResponse(['error' => 'المورد غير موجود أو غير مسموح به'], 404);
}

try {
    function checkFinancialRules($pdo, $tenant_id, $resource, $input, $existingRow = null) {
        $isFin = in_array($resource, ['sales_invoices', 'purchase_invoices', 'gl_entries', 'receipts', 'payments', 'journal_vouchers', 'single_receipts', 'single_payments']);
        if (!$isFin) return;

        // 1. Fiscal & Financial Period Check
        if ($input) {
            $recDateStr = $input['date'] ?? $input['invoiceDate'] ?? $input['receiptDate'] ?? $input['paymentDate'] ?? null;
            if ($recDateStr) {
                $recDate = substr((string)$recDateStr, 0, 10);
                $closedPeriods = [];
                try {
                    $stmtP = $pdo->prepare("SELECT start_date, end_date FROM financial_periods WHERE tenant_id = ? AND is_closed = 1");
                    $stmtP->execute([$tenant_id]);
                    $closedPeriods = array_merge($closedPeriods, $stmtP->fetchAll(PDO::FETCH_ASSOC));
                } catch (Throwable $eP1) {}
                try {
                    $stmtP2 = $pdo->prepare("SELECT start_date, end_date FROM fiscal_periods WHERE tenant_id = ? AND status = 'locked'");
                    $stmtP2->execute([$tenant_id]);
                    $closedPeriods = array_merge($closedPeriods, $stmtP2->fetchAll(PDO::FETCH_ASSOC));
                } catch (Throwable $eP2) {}
                foreach ($closedPeriods as $cp) {
                    if ($recDate >= $cp['start_date'] && $recDate <= $cp['end_date']) {
                        jsonResponse(["error" => "لا يمكن التعديل: التاريخ يقع في فترة مالية مغلقة"], 403);
                    }
                }
            }
        }

        // 2. Immutability Check
        if ($existingRow && isset($existingRow['status_val']) && $existingRow['status_val']) {
            if (in_array(strtolower($existingRow['status_val']), ['posted', 'paid'])) {
                jsonResponse(["error" => "لا يمكن تعديل أو حذف مستند مرحّل أو مدفوع"], 403);
            }
        }

        // 3. Double-Entry Balance Check for Journal Vouchers
        if ($resource === 'journal_vouchers' && $input && isset($input['lines']) && is_array($input['lines'])) {
            $totalDebit = 0;
            $totalCredit = 0;
            foreach ($input['lines'] as $line) {
                $totalDebit += floatval($line['debit'] ?? 0);
                $totalCredit += floatval($line['credit'] ?? 0);
            }
            if (abs($totalDebit - $totalCredit) > 0.01) {
                jsonResponse(["error" => "لا يمكن حفظ القيد: مجموع المدين (" . number_format($totalDebit, 2) . ") لا يساوي مجموع الدائن (" . number_format($totalCredit, 2) . "). يجب أن يكون القيد متوازناً."], 422);
            }
        }
    }

    // Server-side RBAC guard for generic CRUD writes to sensitive tables
    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && in_array($resource, ['users', 'roles', 'settings'], true)) {
        $isPrivCrud = in_array(strtolower(trim((string)($userRole ?? ''))), ['admin', 'manager', 'owner', 'superadmin', 'مدير', 'مدير النظام', 'مدير نظام عام'], true);
        if (!$isPrivCrud) {
            jsonResponse(['error' => 'غير مصرح: صلاحية المدير مطلوبة لتعديل المستخدمين أو الإعدادات'], 403);
        }
    }
    // Audit logs are append-only via REST; governed documents go through the server-side write gate
    if (in_array($method, ['PUT', 'PATCH', 'DELETE'], true) && $resource === 'audit_logs') {
        jsonResponse(['error' => 'مرفوض: سجل التدقيق غير قابل للتعديل أو الحذف.', 'governance_blocked' => true], 403);
    }
    if (in_array($method, ['PUT', 'DELETE'], true) && file_exists(__DIR__ . '/api/erp_governance_lib.php')) {
        require_once __DIR__ . '/api/erp_governance_lib.php';
        erpGovEnsureAuditImmutability($pdo);
    }

    switch ($method) {
        case 'GET':
            if ($id) {
                $stmt = $pdo->prepare("SELECT * FROM `$resource` WHERE tenant_id = :tid AND (id = :id OR JSON_EXTRACT(data, '$.id') = :id_json)");
                $stmt->execute(['tid' => $tenant_id, 'id' => $id, 'id_json' => $id]);
                $result = $stmt->fetch();
            } else {
                $stmt = $pdo->prepare("SELECT * FROM `$resource` WHERE tenant_id = :tid ORDER BY created_at DESC");
                $stmt->execute(['tid' => $tenant_id]);
                $result = $stmt->fetchAll();
            }
            jsonResponse($result ?: []);
            break;

        case 'POST':
            checkFinancialRules($pdo, $tenant_id, $resource, $input);
            
            if (!isset($input['createdBy']) && !empty($userId)) {
                $input['createdBy'] = $userId;
            }
            $dataJson = json_encode($input, JSON_UNESCAPED_UNICODE);
            $stmt     = $pdo->prepare("INSERT INTO `$resource` (tenant_id, data) VALUES (:tid, :data)");
            $stmt->execute(['tid' => $tenant_id, 'data' => $dataJson]);
            $newCrudId = $pdo->lastInsertId();
            $crudRtSeq = 0;
            if (file_exists(__DIR__ . '/api/sovereign_realtime_sync_core.php')) {
                try {
                    require_once __DIR__ . '/api/sovereign_realtime_sync_core.php';
                    if (function_exists('mgRtPublishMutation')) {
                        $crudRtSeq = mgRtPublishMutation($pdo, (int)$tenant_id, $resource, (string)($input['id'] ?? $newCrudId), 'insert', '', (string)($userId ?? ''));
                    }
                } catch (Throwable $rtErr) {}
            }
            if (in_array($resource, ['sales_invoices', 'purchase_invoices', 'delivery_notes', 'single_receipts', 'receipts', 'single_payments', 'payments'], true) && file_exists(__DIR__ . '/api/inbound/transaction_notifier.php')) {
                try {
                    require_once __DIR__ . '/api/inbound/transaction_notifier.php';
                    if (function_exists('dispatchSovereignTransactionWhatsApp')) {
                        dispatchSovereignTransactionWhatsApp($pdo, (int)$tenant_id, $resource, (string)($input['id'] ?? $newCrudId), is_array($input) ? $input : [], ['async_shutdown' => true]);
                    }
                } catch (Throwable $waTxCrudErr) {}
            } elseif (in_array($resource, ['customers', 'suppliers'], true) && is_array($input) && empty($input['deleted']) && file_exists(__DIR__ . '/api/inbound/governance_core.php')) {
                try {
                    require_once __DIR__ . '/api/inbound/governance_core.php';
                    if (function_exists('dispatchRoyalEntityWelcomeServerSide')) {
                        dispatchRoyalEntityWelcomeServerSide($pdo, (int)$tenant_id, [
                            'entity_type' => ($resource === 'suppliers' ? 'supplier' : 'customer'),
                            'entity' => $input,
                            'is_new' => true,
                            'source' => 'api_index_rest_post'
                        ]);
                    }
                } catch (Throwable $waCrudWelErr) {}
            }
            jsonResponse(["success" => true, "id" => $newCrudId, "sync_seq" => $crudRtSeq, "data" => $input]);
            break;

        case 'PUT':
            if (!$id) jsonResponse(["error" => "معرّف السجل مطلوب للتعديل"], 400);

            // Fetch existing for immutability check
            $isFinRes = in_array($resource, ['sales_invoices', 'purchase_invoices', 'gl_entries', 'receipts', 'payments', 'journal_vouchers', 'single_receipts', 'single_payments']);
            $existingRow = null;
            if ($isFinRes) {
                $stmtEx = $pdo->prepare("SELECT status_val FROM `$resource` WHERE tenant_id = :tid AND (id = :id OR JSON_EXTRACT(data, '$.id') = :id_json)");
                $stmtEx->execute(['tid' => $tenant_id, 'id' => $id, 'id_json' => $id]);
                $existingRow = $stmtEx->fetch(PDO::FETCH_ASSOC) ?: null;
            }
            checkFinancialRules($pdo, $tenant_id, $resource, $input, $existingRow);
            $putOldRecForWa = null;
            $isWaTxPut = in_array($resource, ['sales_invoices', 'purchase_invoices', 'delivery_notes', 'single_receipts', 'receipts', 'single_payments', 'payments'], true);
            if (function_exists('erpGovernDocWrite') && isset(ERP_GOV_DOC_TABLES[$resource])) {
                $stGovP = $pdo->prepare("SELECT data FROM `$resource` WHERE tenant_id = :tid AND (id = :id OR JSON_EXTRACT(data, '$.id') = :id_json) LIMIT 1");
                $stGovP->execute(['tid' => $tenant_id, 'id' => $id, 'id_json' => $id]);
                $govOldRaw = $stGovP->fetchColumn();
                if ($govOldRaw !== false) {
                    $putOldRecForWa = json_decode((string)$govOldRaw, true) ?: null;
                    $gPut = erpGovernDocWrite($pdo, (int)$tenant_id, $resource, $putOldRecForWa, is_array($input) ? $input : [], (string)$id);
                    if (empty($gPut['ok'])) jsonResponse(['error' => $gPut['reason'], 'governance_blocked' => true, 'kind' => $gPut['kind']], 403);
                }
            } elseif ($isWaTxPut) {
                try {
                    $stPutOld = $pdo->prepare("SELECT data FROM `$resource` WHERE tenant_id = :tid AND (id = :id OR JSON_EXTRACT(data, '$.id') = :id_json) LIMIT 1");
                    $stPutOld->execute(['tid' => $tenant_id, 'id' => $id, 'id_json' => $id]);
                    $putOldRaw = $stPutOld->fetchColumn();
                    if ($putOldRaw !== false) {
                        $putOldRecForWa = json_decode((string)$putOldRaw, true) ?: null;
                    }
                } catch (Throwable $ePutOld) {}
            }

            if (!isset($input['createdBy']) && !empty($userId)) {
                $input['createdBy'] = $userId;
            }
            $dataJson = json_encode($input, JSON_UNESCAPED_UNICODE);
            $stmt     = $pdo->prepare("UPDATE `$resource` SET data = :data WHERE tenant_id = :tid AND (id = :id OR JSON_EXTRACT(data, '$.id') = :id_json)");
            $stmt->execute(['data' => $dataJson, 'tid' => $tenant_id, 'id' => $id, 'id_json' => $id]);
            $crudRtSeq = 0;
            if (file_exists(__DIR__ . '/api/sovereign_realtime_sync_core.php')) {
                try {
                    require_once __DIR__ . '/api/sovereign_realtime_sync_core.php';
                    if (function_exists('mgRtPublishMutation')) {
                        $crudRtSeq = mgRtPublishMutation($pdo, (int)$tenant_id, $resource, (string)$id, 'update', '', (string)($userId ?? ''));
                    }
                } catch (Throwable $rtErr) {}
            }
            // Atomic Posting Transition Hook (v223): Dispatch WhatsApp notice if PUT transitions doc from unposted -> officially posted
            if ($isWaTxPut && is_array($input) && empty($input['deleted']) && empty($input['isDeleted']) && file_exists(__DIR__ . '/api/inbound/transaction_notifier.php')) {
                try {
                    require_once __DIR__ . '/api/inbound/transaction_notifier.php';
                    if (function_exists('mgIsDocumentOfficiallyPosted') && function_exists('dispatchSovereignTransactionWhatsApp')) {
                        $wasPostedPut = is_array($putOldRecForWa) ? mgIsDocumentOfficiallyPosted($putOldRecForWa) : false;
                        if (!$wasPostedPut && mgIsDocumentOfficiallyPosted($input)) {
                            dispatchSovereignTransactionWhatsApp($pdo, (int)$tenant_id, $resource, (string)($input['id'] ?? $id), $input, [
                                'ignore_age' => true,
                                'async_shutdown' => true
                            ]);
                        }
                    }
                } catch (Throwable $waPutErr) {}
            }
            jsonResponse(["success" => true, "id" => $id, "sync_seq" => $crudRtSeq, "data" => $input]);
            break;

        case 'DELETE':
            if (!$id) jsonResponse(["error" => "معرّف السجل مطلوب للحذف"], 400);
            // Soft Delete: Inject "deleted": true into JSON
            $isFinDel = in_array($resource, ['sales_invoices', 'purchase_invoices', 'gl_entries', 'receipts', 'payments', 'journal_vouchers', 'single_receipts', 'single_payments']);
            $selCols = $isFinDel ? 'data, status_val' : 'data';
            $stmt = $pdo->prepare("SELECT $selCols FROM `$resource` WHERE tenant_id = :tid AND (id = :id OR JSON_EXTRACT(data, '$.id') = :id_json)");
            $stmt->execute(['tid' => $tenant_id, 'id' => $id, 'id_json' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($row) {
                checkFinancialRules($pdo, $tenant_id, $resource, json_decode($row['data'], true), $row);
                $dataArr = json_decode($row['data'], true);
                if (function_exists('erpGovernDocWrite') && isset(ERP_GOV_DOC_TABLES[$resource])) {
                    $gDelR = erpGovernDocWrite($pdo, (int)$tenant_id, $resource, is_array($dataArr) ? $dataArr : null, null, (string)$id);
                    if (empty($gDelR['ok'])) jsonResponse(['error' => $gDelR['reason'], 'governance_blocked' => true, 'kind' => $gDelR['kind']], 403);
                }
                $dataArr['deleted'] = true;
                $newData = json_encode($dataArr, JSON_UNESCAPED_UNICODE);
                $updateStmt = $pdo->prepare("UPDATE `$resource` SET data = :data WHERE tenant_id = :tid AND (id = :id OR JSON_EXTRACT(data, '$.id') = :id_json)");
                $updateStmt->execute(['data' => $newData, 'tid' => $tenant_id, 'id' => $id, 'id_json' => $id]);

                // Cascading soft-delete: mark associated GL entries as deleted
                if ($resource === 'journal_vouchers') {
                    try {
                        $glStmt = $pdo->prepare("UPDATE `gl_entries` SET data = JSON_SET(data, '$.deleted', true) WHERE tenant_id = :tid AND JSON_EXTRACT(data, '$.voucherId') = :vid");
                        $glStmt->execute(['tid' => $tenant_id, 'vid' => $id]);
                    } catch (Exception $glEx) {
                        error_log('Cascading GL delete warning: ' . $glEx->getMessage());
                    }
                }
            }
            $crudRtSeq = 0;
            if ($row && file_exists(__DIR__ . '/api/sovereign_realtime_sync_core.php')) {
                try {
                    require_once __DIR__ . '/api/sovereign_realtime_sync_core.php';
                    if (function_exists('mgRtPublishMutation')) {
                        $crudRtSeq = mgRtPublishMutation($pdo, (int)$tenant_id, $resource, (string)$id, 'delete', '', (string)($userId ?? ''));
                    }
                } catch (Throwable $rtErr) {}
            }
            jsonResponse(["success" => true, "id" => $id, "sync_seq" => $crudRtSeq]);
            break;

        default:
            jsonResponse(['error' => 'الطريقة غير مدعومة'], 405);
    }
} catch (\PDOException $e) {
    error_log('CRUD error on ' . $resource . ': ' . $e->getMessage());
    jsonResponse(["error" => "حدث خطأ في قاعدة البيانات"], 500);
}
