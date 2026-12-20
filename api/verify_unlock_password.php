<?php
@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../db_bridge.php';

$pdo = function_exists('getDBConnection') ? getDBConnection() : ($pdo ?? null);
if (!$pdo || ($pdo instanceof MagaieesNullSafePDO)) {
    http_response_code(503);
    echo json_encode(['success' => false, 'offline' => true, 'error' => 'قاعدة البيانات غير متصلة حالياً'], JSON_UNESCAPED_UNICODE);
    exit;
}

$in = json_decode((string)file_get_contents('php://input'), true) ?: [];
$username = trim((string)($in['username'] ?? ''));
$password = (string)($in['password'] ?? '');
$clientTid = isset($in['tenant_id']) ? (int)$in['tenant_id'] : 0;

if ($username === '' || $password === '') {
    echo json_encode(['success' => false, 'error' => 'يرجى إدخال اسم المستخدم وكلمة المرور'], JSON_UNESCAPED_UNICODE);
    exit;
}

$tid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, null) : 0;
if ($tid <= 0 && $clientTid > 0) $tid = $clientTid;
if ($tid <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'انتهت الجلسة، يرجى إعادة تسجيل الدخول'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT u.id, u.tenant_id, u.username, u.password, u.role, u.status, u.data, t.owner_email, t.subdomain
        FROM users u
        LEFT JOIN tenants t ON u.tenant_id = t.id
        WHERE u.tenant_id = ?
          AND (
              LOWER(TRIM(u.username)) = LOWER(TRIM(?))
              OR LOWER(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(u.data, '$.username')), ''))) = LOWER(TRIM(?))
              OR TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(u.data, '$.name')), '')) = TRIM(?)
              OR TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(u.data, '$.fullName')), '')) = TRIM(?)
              OR LOWER(TRIM(COALESCE(t.owner_email, ''))) = LOWER(TRIM(?))
          )
        ORDER BY u.id DESC");
    $stmt->execute([$tid, $username, $username, $username, $username, $username]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($rows as $cand) {
        if (($cand['status'] ?? 'active') === 'suspended') continue;
        $d = json_decode((string)($cand['data'] ?? '{}'), true) ?: [];
        $ok = false;
        if (!empty($cand['password']) && password_verify($password, (string)$cand['password'])) {
            $ok = true;
        } elseif (!empty($d['password']) && ((string)$password === (string)$d['password'] || password_verify($password, (string)$d['password']))) {
            $ok = true;
        }
        if ($ok) {
            $displayName = $d['fullName'] ?? $d['name'] ?? $cand['username'] ?? $username;
            echo json_encode([
                'success' => true,
                'user' => [
                    'id' => (int)$cand['id'],
                    'tenant_id' => (int)$cand['tenant_id'],
                    'username' => (string)($cand['username'] ?: ($d['username'] ?? $username)),
                    'name' => (string)$displayName,
                    'fullName' => (string)$displayName,
                    'role' => (string)($cand['role'] ?: ($d['role'] ?? 'user')),
                    'idleLockMinutes' => isset($d['idleLockMinutes']) ? (int)$d['idleLockMinutes'] : null
                ]
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    echo json_encode(['success' => false, 'error' => 'اسم المستخدم أو كلمة المرور غير صحيحة'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'تعذر التحقق من بيانات المستخدم'], JSON_UNESCAPED_UNICODE);
}
