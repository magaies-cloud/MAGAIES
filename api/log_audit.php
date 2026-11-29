<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) @session_start();

$isAuditAuthed = !empty($_SESSION['user']) || !empty($_SESSION['user_id']) || !empty($_SESSION['admin_id']) || !empty($_SESSION['saas_token']);
if (!$isAuditAuthed) {
    $aTok = '';
    $aHdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/Bearer\s+(\S+)/i', $aHdr, $m)) $aTok = trim($m[1]);
    if ($aTok === '' && !empty($_COOKIE['saas_token'])) $aTok = trim((string)$_COOKIE['saas_token']);
    if ($aTok !== '' && isset($pdo)) {
        try {
            $st = $pdo->prepare("SELECT id FROM users WHERE token = ? AND (status IS NULL OR status != 'suspended') LIMIT 1");
            $st->execute([$aTok]);
            if ($st->fetch()) $isAuditAuthed = true;
        } catch (Throwable $e) {}
    }
}
if (!$isAuditAuthed) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required']);
    exit;
}

$input = file_get_contents('php://input');
$data = $input ? json_decode($input, true) : null;

$tenantId = resolveCurrentTenantId($pdo, is_array($data) ? $data : null);

// Handle GET to list recent audit logs for this tenant only
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->prepare("SELECT id, data, created_at FROM audit_logs WHERE tenant_id = ? ORDER BY id DESC LIMIT 100");
        $stmt->execute([$tenantId]);
        $rows = [];
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $parsed = json_decode($r['data'] ?? '{}', true) ?: [];
            $parsed['_db_id'] = $r['id'];
            $parsed['_db_created_at'] = $r['created_at'];
            $rows[] = $parsed;
        }
        echo json_encode(['status' => 'success', 'data' => $rows], JSON_UNESCAPED_UNICODE);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

if (!$data || !is_array($data)) {
    echo json_encode(['status' => 'error', 'message' => 'بيانات غير صالحة']);
    exit;
}

$frontendId = $data['id'] ?? ('log_' . round(microtime(true) * 1000) . '_' . bin2hex(random_bytes(3)));
$data['id'] = $frontendId;
if (!isset($data['timestamp'])) {
    $data['timestamp'] = round(microtime(true) * 1000);
}

try {
    $jsonData = json_encode($data, JSON_UNESCAPED_UNICODE);
    // Note: frontend_id is a VIRTUAL GENERATED column in audit_logs, so we insert (tenant_id, data)
    $stmt = $pdo->prepare("INSERT INTO audit_logs (tenant_id, data) VALUES (?, ?)");
    $stmt->execute([$tenantId, $jsonData]);

    echo json_encode([
        'status' => 'success',
        'id' => $pdo->lastInsertId(),
        'frontend_id' => $frontendId
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log("Error saving audit log: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
