<?php
// =============================================================
// MAGAIEES ERP - Save Gemini API Key Endpoint
// حفظ وتحديث مفتاح Gemini API في ملف .env بأمان
// =============================================================
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) @session_start();
require_once __DIR__ . '/../db_bridge.php';
$pdo = getDBConnection();
$resolvedTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 0;
if ($resolvedTid <= 0 && PHP_SAPI !== 'cli') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: تسجيل الدخول مطلوب'], JSON_UNESCAPED_UNICODE);
    exit;
}

$isAdminAuth = false;
$sessRole = strtolower((string)($_SESSION['user']['role'] ?? ($_SESSION['role'] ?? '')));
if (!empty($_SESSION['admin_id']) || in_array($sessRole, ['admin', 'super_admin', 'superadmin', 'owner', 'manager', 'مدير', 'مدير النظام'], true)) {
    $isAdminAuth = true;
}
if (!$isAdminAuth) {
    $tok = '';
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($hdr === '' && function_exists('apache_request_headers')) {
        $ah = apache_request_headers();
        $hdr = $ah['Authorization'] ?? $ah['authorization'] ?? '';
    }
    if (preg_match('/Bearer\s+(\S+)/i', $hdr, $m)) $tok = trim($m[1]);
    if ($tok === '' && !empty($_COOKIE['saas_token'])) $tok = trim((string)$_COOKIE['saas_token']);
    if ($tok === '' && !empty($_COOKIE['authToken'])) $tok = trim((string)$_COOKIE['authToken']);
    if ($tok !== '' && $pdo) {
        try {
            $st = $pdo->prepare("SELECT role, data FROM users WHERE token = ? AND tenant_id = ? AND (token_expires_at IS NULL OR token_expires_at > NOW()) AND (is_deleted = 0 OR is_deleted IS NULL) AND LOWER(COALESCE(status,'active')) NOT IN ('suspended','inactive','disabled','blocked','deleted') LIMIT 1");
            $st->execute([$tok, $resolvedTid]);
            if ($u = $st->fetch(PDO::FETCH_ASSOC)) {
                $ud = json_decode($u['data'] ?? '{}', true) ?: [];
                $r = strtolower(trim((string)($u['role'] ?? ($ud['role'] ?? ''))));
                if (in_array($r, ['admin', 'super_admin', 'superadmin', 'owner', 'manager', 'مدير', 'مدير النظام'], true)) $isAdminAuth = true;
            }
        } catch (Throwable $e) {}
    }
}
if (!$isAdminAuth) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'صلاحية المدير مطلوبة لتعديل مفتاح Gemini API'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
require_once __DIR__ . '/ai-config.php';
$action = trim((string)($input['action'] ?? ($_GET['action'] ?? 'save')));
$isSuperAdmin = !empty($_SESSION['saas_admin_id']);
$scope = trim((string)($input['scope'] ?? 'tenant'));

if ($action === 'get' || $_SERVER['REQUEST_METHOD'] === 'GET') {
    $cfg = getTenantAiConfig($pdo, $resolvedTid);
    $ownKey = trim((string)($cfg['gemini_api_key'] ?? ''));
    $masked = $ownKey !== '' ? (substr($ownKey, 0, 8) . '••••••••' . substr($ownKey, -4)) : '';
    $limit = (int)$cfg['ocr_quota_limit'];
    $used = (int)$cfg['ocr_quota_used'];
    echo json_encode([
        'success' => true,
        'tenant_id' => $resolvedTid,
        'ai_mode' => $cfg['ai_mode'],
        'has_own_key' => isValidGeminiApiKeyFormat($ownKey),
        'own_key_masked' => $masked,
        'ocr_quota_limit' => $limit,
        'ocr_quota_used' => $used,
        'ocr_quota_remaining' => ($limit >= 0 ? max(0, $limit - $used) : -1),
        'master_key_ready' => isValidGeminiApiKeyFormat(getGeminiApiKey(''))
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'clear') {
    if ($pdo && $resolvedTid > 0 && ensureTenantAiQuotaTable($pdo)) {
        $pdo->prepare("INSERT INTO tenant_ai_quotas (tenant_id, ai_mode, gemini_api_key, ocr_quota_limit, ocr_quota_used) VALUES (?, 'hybrid', '', -1, 0) ON DUPLICATE KEY UPDATE gemini_api_key = '', ai_mode = IF(ai_mode='own_key','hybrid',ai_mode)")->execute([$resolvedTid]);
    }
    echo json_encode(['success' => true, 'message' => 'تم إزالة المفتاح الخاص للمؤسسة والعودة لباقة النظام الرئيسية'], JSON_UNESCAPED_UNICODE);
    exit;
}

$apiKey = trim($input['api_key'] ?? '');
if (empty($apiKey)) {
    echo json_encode(['success' => false, 'error' => 'يرجى إدخال مفتاح Gemini API صالح'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!preg_match('/^[a-zA-Z0-9_\-\.]{20,120}$/', $apiKey)) {
    echo json_encode(['success' => false, 'error' => 'تنسيق مفتاح API غير صالح (يجب أن يتكون من 20-120 حرفاً ورقماً بدون مسافات)'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Per-tenant isolated key storage (default): never overwrites master .env of other tenants!
if ($scope !== 'master' || !$isSuperAdmin) {
    if ($pdo && $resolvedTid > 0 && ensureTenantAiQuotaTable($pdo)) {
        $pdo->prepare("INSERT INTO tenant_ai_quotas (tenant_id, ai_mode, gemini_api_key, ocr_quota_limit, ocr_quota_used) VALUES (?, 'hybrid', ?, -1, 0) ON DUPLICATE KEY UPDATE gemini_api_key = VALUES(gemini_api_key), ai_mode = IF(ai_mode='saas_quota','hybrid',ai_mode)")->execute([$resolvedTid, $apiKey]);
        echo json_encode([
            'success' => true,
            'scope' => 'tenant',
            'tenant_id' => $resolvedTid,
            'message' => 'تم حفظ وتفعيل مفتاح Gemini API الخاص بمؤسستكم بنجاح (معزول تماماً عن باقي الشركات)'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$envPath = __DIR__ . '/../.env';

// If .env doesn't exist, create it with local defaults and Gemini key
if (!file_exists($envPath)) {
    $content = "DB_HOST=localhost\nDB_PORT=3306\nDB_USER=root\nDB_PASS=\nDB_NAME=magaees\nGEMINI_API_KEY=" . $apiKey . "\n";
    if (file_put_contents($envPath, $content) === false) {
        echo json_encode(['success' => false, 'error' => 'تعذر إنشاء ملف .env']);
        exit;
    }
} else {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES);
    $found = false;
    $newLines = [];
    foreach ($lines as $line) {
        if (strpos(trim($line), 'GEMINI_API_KEY=') === 0) {
            $newLines[] = "GEMINI_API_KEY=" . $apiKey;
            $found = true;
        } else {
            $newLines[] = $line;
        }
    }
    if (!$found) {
        $newLines[] = "GEMINI_API_KEY=" . $apiKey;
    }
    if (file_put_contents($envPath, implode("\n", $newLines) . "\n") === false) {
        echo json_encode(['success' => false, 'error' => 'تعذر الكتابة في ملف .env']);
        exit;
    }
}

// Put in current process environment as well
$_ENV['GEMINI_API_KEY'] = $apiKey;
putenv("GEMINI_API_KEY=" . $apiKey);

echo json_encode([
    'success' => true,
    'message' => 'تم حفظ وتفعيل مفتاح Gemini API بنجاح في السيرفر'
], JSON_UNESCAPED_UNICODE);
