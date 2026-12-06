<?php
// سجل الطباعة الموحد: الطباعة الأولى مسموحة (أصل)، وإعادة الطباعة للمدير أو بتفويض صريح أو بموافقة مدير (اسم + كلمة مرور) — مع توثيق متسلسل غير قابل للتعديل
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
if (session_status() === PHP_SESSION_NONE) @session_start(['read_and_close' => true]);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/erp_governance_lib.php';
getDBConnection();
global $pdo;
$tid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 0;
$out = static function (int $code, array $body) { http_response_code($code); echo json_encode($body, JSON_UNESCAPED_UNICODE); exit; };
if ($tid <= 0) $out(401, ['success' => false, 'error' => 'Unauthorized']);
$who = resolveAuthenticatedErpActor($pdo, $tid);
if (empty($who['authenticated'])) $out(401, ['success' => false, 'error' => 'يجب تسجيل الدخول للطباعة']);
$in = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
$docType = substr(preg_replace('/[^a-z0-9_.-]/i', '', (string)($in['doc_type'] ?? '')), 0, 64);
$docId = substr(trim((string)($in['doc_id'] ?? '')), 0, 96);
if ($docType === '' || $docId === '') $out(400, ['success' => false, 'error' => 'doc_type و doc_id مطلوبان']);
$pdo->exec("CREATE TABLE IF NOT EXISTS print_registry (
    id BIGINT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, doc_type VARCHAR(64) NOT NULL, doc_id VARCHAR(96) NOT NULL,
    print_count INT NOT NULL DEFAULT 0, first_by VARCHAR(120) DEFAULT NULL, first_at DATETIME DEFAULT NULL,
    last_by VARCHAR(120) DEFAULT NULL, last_approved_by VARCHAR(120) DEFAULT NULL, last_at DATETIME DEFAULT NULL,
    UNIQUE KEY uq_print_doc (tenant_id, doc_type, doc_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
erpGovEnsureAuditImmutability($pdo);
$actor = (string)$who['actor'];
$action = (string)($in['action'] ?? 'claim');

$pdo->beginTransaction();
$pdo->prepare("INSERT IGNORE INTO print_registry (tenant_id, doc_type, doc_id) VALUES (?, ?, ?)")->execute([$tid, $docType, $docId]);
$st = $pdo->prepare("SELECT print_count, first_by, first_at FROM print_registry WHERE tenant_id = ? AND doc_type = ? AND doc_id = ? FOR UPDATE");
$st->execute([$tid, $docType, $docId]);
$row = $st->fetch(PDO::FETCH_ASSOC) ?: ['print_count' => 0];
$count = (int)$row['print_count'];
if ($action === 'status') { $pdo->commit(); $out(200, ['success' => true, 'print_count' => $count, 'first_by' => $row['first_by'] ?? null, 'first_at' => $row['first_at'] ?? null]); }

$approvedBy = null;
if ($count === 0) $allowed = true;
else {
    $allowed = !empty($who['is_admin']);
    if ($allowed) $approvedBy = $actor;
    if (!$allowed) {
        try {
            $u = $pdo->prepare("SELECT data FROM users WHERE tenant_id = ? AND username = ? LIMIT 1");
            $u->execute([$tid, $actor]);
            $ud = json_decode((string)$u->fetchColumn(), true) ?: [];
            if (($ud['screenButtons'][$docType]['reprint'] ?? null) === true || ($ud['permissions']['all']['reprint'] ?? null) === true) { $allowed = true; $approvedBy = $actor . ' (تفويض)'; }
        } catch (Throwable $e) {}
    }
    $mu = trim((string)($in['mgr_user'] ?? '')); $mp = (string)($in['mgr_pass'] ?? '');
    if (!$allowed && $mu !== '' && $mp !== '') {
        $m = $pdo->prepare("SELECT username, role, password, status FROM users WHERE tenant_id = ? AND username = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1");
        $m->execute([$tid, $mu]);
        $mr = $m->fetch(PDO::FETCH_ASSOC);
        $isMgr = $mr && in_array(strtolower((string)$mr['role']), ['admin', 'superadmin', 'manager', 'owner', 'مدير', 'مدير النظام', 'مدير نظام عام'], true) && !in_array(strtolower((string)$mr['status']), ['suspended', 'inactive', 'disabled', 'deleted'], true);
        if ($isMgr && password_verify($mp, (string)$mr['password'])) { $allowed = true; $approvedBy = $mr['username']; }
        else { $pdo->commit(); logForensicAudit($pdo, $tid, $actor, 'BLOCKED_REPRINT', 'print_registry', $docType . ':' . $docId, ['print_count' => $count], ['bad_manager_credentials' => $mu]); $out(403, ['success' => false, 'allowed' => false, 'need_approval' => true, 'print_count' => $count, 'error' => 'بيانات المدير غير صحيحة أو ليس له صلاحية مدير']); }
    }
}
if (!$allowed) {
    $pdo->commit();
    logForensicAudit($pdo, $tid, $actor, 'BLOCKED_REPRINT', 'print_registry', $docType . ':' . $docId, ['print_count' => $count], null);
    $out(200, ['success' => true, 'allowed' => false, 'need_approval' => true, 'print_count' => $count, 'first_by' => $row['first_by'] ?? null, 'first_at' => $row['first_at'] ?? null]);
}
$newCount = $count + 1;
$pdo->prepare("UPDATE print_registry SET print_count = ?, first_by = COALESCE(first_by, ?), first_at = COALESCE(first_at, NOW()), last_by = ?, last_approved_by = ?, last_at = NOW() WHERE tenant_id = ? AND doc_type = ? AND doc_id = ?")
    ->execute([$newCount, $actor, $actor, $approvedBy, $tid, $docType, $docId]);
$pdo->commit();
logForensicAudit($pdo, $tid, $actor, $newCount === 1 ? 'PRINT_ORIGINAL' : 'REPRINT', 'print_registry', $docType . ':' . $docId, ['print_count' => $count], ['print_count' => $newCount, 'approved_by' => $approvedBy]);
$out(200, ['success' => true, 'allowed' => true, 'copy_no' => $newCount, 'actor' => $actor, 'approved_by' => $approvedBy, 'printed_at' => substr((string)$pdo->query("SELECT NOW()")->fetchColumn(), 0, 16)]);
