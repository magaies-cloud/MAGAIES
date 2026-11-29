<?php
// =============================================================
// MAGAIEES ERP - Save Gemini API Key Endpoint
// حفظ وتحديث مفتاح Gemini API في ملف .env بأمان
// =============================================================
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) @session_start();
require_once __DIR__ . '/../db_bridge.php';

$isAdminAuth = false;
$sessRole = strtolower((string)($_SESSION['user']['role'] ?? ($_SESSION['role'] ?? '')));
if (!empty($_SESSION['admin_id']) || in_array($sessRole, ['admin', 'super_admin', 'owner', 'manager'], true)) {
    $isAdminAuth = true;
}
if (!$isAdminAuth) {
    $tok = '';
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/Bearer\s+(\S+)/i', $hdr, $m)) $tok = trim($m[1]);
    if ($tok === '' && !empty($_COOKIE['saas_token'])) $tok = trim((string)$_COOKIE['saas_token']);
    if ($tok !== '' && isset($pdo)) {
        try {
            $st = $pdo->prepare("SELECT role, data FROM users WHERE token = ? AND (status IS NULL OR status != 'suspended') LIMIT 1");
            $st->execute([$tok]);
            if ($u = $st->fetch(PDO::FETCH_ASSOC)) {
                $ud = json_decode($u['data'] ?? '{}', true) ?: [];
                $r = strtolower((string)($u['role'] ?? ($ud['role'] ?? '')));
                if (in_array($r, ['admin', 'super_admin', 'owner', 'manager'], true)) $isAdminAuth = true;
            }
        } catch (Throwable $e) {}
    }
}
if (!$isAdminAuth) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'صلاحية المدير مطلوبة لتعديل مفتاح Gemini API'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$apiKey = trim($input['api_key'] ?? '');

if (empty($apiKey)) {
    echo json_encode(['success' => false, 'error' => 'يرجى إدخال مفتاح Gemini API صالح']);
    exit;
}

// Strict alphanumeric, dot, and dash/underscore validation to prevent .env injection attacks
if (!preg_match('/^[a-zA-Z0-9_\-\.]{20,120}$/', $apiKey)) {
    echo json_encode(['success' => false, 'error' => 'تنسيق مفتاح API غير صالح (يجب أن يتكون من 20-120 حرفاً ورقماً بدون مسافات أو أسطر جديدة)']);
    exit;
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
