<?php
/**
 * Cross-Device Real-Time Edit Lock Engine (Mobile <-> Laptop) (2027)
 * Prevents concurrent conflicting edits on the same invoice/voucher across phones and laptops
 * using short-TTL MySQL row leases (180s auto-expiry) + Admin emergency force-unlock.
 */
if (!defined('MAGAIES_DOC_LOCK_LIB')) {
    define('MAGAIES_DOC_LOCK_LIB', true);
}

function magaiesEnsureDocLocksTable(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS erp_doc_locks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL,
        doc_table VARCHAR(64) NOT NULL,
        doc_id VARCHAR(80) NOT NULL,
        locked_by VARCHAR(100) NOT NULL,
        device_type VARCHAR(24) NOT NULL DEFAULT 'mobile',
        lock_token VARCHAR(64) NOT NULL,
        acquired_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        expires_at DATETIME NOT NULL,
        UNIQUE KEY uniq_t_doc (tenant_id, doc_table, doc_id),
        KEY idx_exp (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function magaiesDocLockAcquire(PDO $pdo, int $tenantId, string $table, string $docId, string $actor, string $deviceType = 'mobile', ?string $existingToken = null, int $ttlSec = 180): array {
    magaiesEnsureDocLocksTable($pdo);
    $table = preg_replace('/[^a-z0-9_]/i', '', $table);
    $docId = substr(trim($docId), 0, 80);
    $deviceType = in_array($deviceType, ['mobile', 'desktop', 'tablet'], true) ? $deviceType : 'mobile';
    $ttlSec = max(30, min(600, $ttlSec));
    if ($table === '' || $docId === '') {
        return ['ok' => false, 'code' => 422, 'error' => 'معرّف المستند مطلوب'];
    }

    // Purge expired lease on this document
    $pdo->prepare("DELETE FROM erp_doc_locks WHERE tenant_id = ? AND doc_table = ? AND doc_id = ? AND expires_at <= NOW()")->execute([$tenantId, $table, $docId]);

    $st = $pdo->prepare("SELECT *, GREATEST(1, TIMESTAMPDIFF(SECOND, NOW(), expires_at)) AS rem_sec FROM erp_doc_locks WHERE tenant_id = ? AND doc_table = ? AND doc_id = ? LIMIT 1");
    $st->execute([$tenantId, $table, $docId]);
    $cur = $st->fetch(PDO::FETCH_ASSOC);

    if ($cur) {
        $sameOwner = ($cur['locked_by'] === $actor && $existingToken && hash_equals((string)$cur['lock_token'], $existingToken));
        if ($sameOwner) {
            $pdo->prepare("UPDATE erp_doc_locks SET expires_at = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE id = ?")->execute([$ttlSec, $cur['id']]);
            return ['ok' => true, 'renewed' => true, 'lock_token' => $cur['lock_token'], 'ttl_sec' => $ttlSec, 'locked_by' => $actor, 'device_type' => $cur['device_type']];
        }
        $rem = max(1, (int)($cur['rem_sec'] ?? 60));
        $devAr = $cur['device_type'] === 'desktop' ? 'اللابتوب' : ($cur['device_type'] === 'tablet' ? 'الجهاز اللوحي' : 'الجوال');
        return [
            'ok' => false,
            'code' => 423,
            'locked' => true,
            'locked_by' => $cur['locked_by'],
            'device_type' => $cur['device_type'],
            'remaining_sec' => $rem,
            'error' => "🔒 المستند مفتوح حالياً للتعديل بواسطة ({$cur['locked_by']}) عبر {$devAr} — ينتهي القفل تلقائياً خلال {$rem} ثانية",
        ];
    }

    $token = bin2hex(random_bytes(16));
    $ins = $pdo->prepare("INSERT INTO erp_doc_locks (tenant_id, doc_table, doc_id, locked_by, device_type, lock_token, expires_at) VALUES (?,?,?,?,?,?, DATE_ADD(NOW(), INTERVAL ? SECOND))");
    $ins->execute([$tenantId, $table, $docId, $actor, $deviceType, $token, $ttlSec]);
    return ['ok' => true, 'acquired' => true, 'lock_token' => $token, 'ttl_sec' => $ttlSec, 'locked_by' => $actor, 'device_type' => $deviceType];
}

function magaiesDocLockRelease(PDO $pdo, int $tenantId, string $table, string $docId, string $actor, ?string $token = null, bool $forceAdmin = false): array {
    magaiesEnsureDocLocksTable($pdo);
    $table = preg_replace('/[^a-z0-9_]/i', '', $table);
    $docId = substr(trim($docId), 0, 80);
    if ($forceAdmin) {
        $st = $pdo->prepare("DELETE FROM erp_doc_locks WHERE tenant_id = ? AND doc_table = ? AND doc_id = ?");
        $st->execute([$tenantId, $table, $docId]);
        if (function_exists('logForensicAudit')) {
            logForensicAudit($pdo, $tenantId, $actor, 'DOC_LOCK_FORCE_UNLOCK', $table, $docId, null, ['forced_by' => $actor]);
        }
        return ['ok' => true, 'released' => $st->rowCount() > 0, 'forced' => true];
    }
    $st = $pdo->prepare("DELETE FROM erp_doc_locks WHERE tenant_id = ? AND doc_table = ? AND doc_id = ? AND locked_by = ? AND lock_token = ?");
    $st->execute([$tenantId, $table, $docId, $actor, (string)$token]);
    return ['ok' => true, 'released' => $st->rowCount() > 0];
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
        echo json_encode(['status' => 'error', 'error' => 'Authentication required']);
        exit;
    }
    $actor = (string)($actorInfo['actor'] ?? 'user');
    $isAdmin = !empty($actorInfo['is_admin']);
    $raw = file_get_contents('php://input');
    $body = $raw ? (json_decode($raw, true) ?: []) : [];
    $action = (string)($body['action'] ?? $_GET['action'] ?? 'status');
    $table = (string)($body['doc_table'] ?? $_GET['doc_table'] ?? '');
    $docId = (string)($body['doc_id'] ?? $_GET['doc_id'] ?? '');

    if ($action === 'acquire' || $action === 'heartbeat') {
        $res = magaiesDocLockAcquire($pdo, $tid, $table, $docId, $actor, (string)($body['device_type'] ?? 'mobile'), $body['lock_token'] ?? null, (int)($body['ttl_sec'] ?? 180));
        if (!$res['ok']) http_response_code((int)($res['code'] ?? 423));
        echo json_encode(['status' => $res['ok'] ? 'ok' : 'locked'] + $res, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'release') {
        $res = magaiesDocLockRelease($pdo, $tid, $table, $docId, $actor, (string)($body['lock_token'] ?? ''), false);
        echo json_encode(['status' => 'ok'] + $res, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'force_unlock') {
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'error' => 'صلاحية المدير فقط لفك القفل قسرياً']);
            exit;
        }
        $res = magaiesDocLockRelease($pdo, $tid, $table, $docId, $actor, null, true);
        echo json_encode(['status' => 'ok'] + $res, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'status') {
        magaiesEnsureDocLocksTable($pdo);
        $st = $pdo->prepare("SELECT doc_table, doc_id, locked_by, device_type, expires_at FROM erp_doc_locks WHERE tenant_id = ? AND expires_at > NOW()" . ($table && $docId ? " AND doc_table = ? AND doc_id = ?" : "") . " ORDER BY id DESC LIMIT 50");
        $st->execute($table && $docId ? [$tid, preg_replace('/[^a-z0-9_]/i', '', $table), substr($docId, 0, 80)] : [$tid]);
        echo json_encode(['status' => 'ok', 'locks' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'Unknown action']);
}
