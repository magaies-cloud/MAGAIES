<?php
header('Content-Type: application/json; charset=UTF-8');
$pdo = null;
try {
    if (file_exists(__DIR__ . '/db.php')) {
        require_once __DIR__ . '/db.php';
        if (function_exists('getDBConnection')) getDBConnection();
    }
    if (!($pdo instanceof PDO) && file_exists(__DIR__ . '/config/database.php')) {
        require_once __DIR__ . '/config/database.php';
        if (isset($db) && $db instanceof PDO) $pdo = $db;
        elseif (class_exists('Database')) { $dObj = new Database(); $pdo = $dObj->getConnection(); }
    }
} catch (Throwable $e) {}
global $GLOBAL_TENANT_ID;

$raw = file_get_contents('php://input');
$input = $raw ? (json_decode($raw, true) ?: []) : [];
$tid = 0;
if (function_exists('resolveCurrentTenantId') && ($pdo instanceof PDO)) {
    $tid = (int)resolveCurrentTenantId($pdo, $input);
}
if ($tid <= 0) {
    $tid = (int)($_GET['tenant_id'] ?? ($input['tenant_id'] ?? ($_SERVER['HTTP_X_TENANT_ID'] ?? ($GLOBAL_TENANT_ID ?? 0))));
}

if (!($pdo instanceof PDO)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'DB unavailable'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo->exec("CREATE TABLE IF NOT EXISTS erp_enterprise_records_2027 (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    module_key VARCHAR(40) NOT NULL,
    record_code VARCHAR(80) DEFAULT '',
    title VARCHAR(255) NOT NULL,
    amount DECIMAL(16,2) DEFAULT 0,
    status VARCHAR(40) DEFAULT 'active',
    payload_json LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ent_mod (tenant_id, module_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$allowedModules = ['projects', 'cost_centers', 'fixed_assets', 'securities', 'installments', 'expiry_batches', 'serial_warranty', 'official_docs', 'correspondence', 'circulars', 'directory_memos', 'leave_clearance', 'admin_wa_config'];
$action = $_GET['action'] ?? ($input['action'] ?? 'list');
$mod = $_GET['module'] ?? ($input['module'] ?? 'projects');

if ($action === 'save_admin_wa') {
    $phone = preg_replace('/[^\d+]/', '', (string)($input['whatsapp_phone'] ?? ''));
    $autoSend = !empty($input['auto_send']);
    $pl = json_encode(['phone' => $phone, 'auto_send' => $autoSend], JSON_UNESCAPED_UNICODE);
    $pdo->prepare("DELETE FROM erp_enterprise_records_2027 WHERE tenant_id = ? AND module_key = 'admin_wa_config'")->execute([$tid]);
    $pdo->prepare("INSERT INTO erp_enterprise_records_2027 (tenant_id, module_key, record_code, title, status, payload_json) VALUES (?, 'admin_wa_config', 'WA-CFG', ?, 'active', ?)")->execute([$tid, $phone ?: 'wa', $pl]);
    echo json_encode(['success' => true, 'phone' => $phone, 'auto_send' => $autoSend], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'get_admin_wa') {
    $st = $pdo->prepare("SELECT payload_json FROM erp_enterprise_records_2027 WHERE tenant_id = ? AND module_key = 'admin_wa_config' ORDER BY id DESC LIMIT 1");
    $st->execute([$tid]);
    $cfg = json_decode((string)$st->fetchColumn(), true) ?: ['phone' => '', 'auto_send' => true];
    echo json_encode(['success' => true, 'config' => $cfg], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'ack_circular') {
    $recId = (int)($input['id'] ?? 0);
    $emp = trim((string)($input['username'] ?? 'موظف'));
    $st = $pdo->prepare("SELECT payload_json FROM erp_enterprise_records_2027 WHERE id = ? AND tenant_id = ? AND module_key = 'circulars' LIMIT 1");
    $st->execute([$recId, $tid]);
    $pl = json_decode((string)$st->fetchColumn(), true) ?: [];
    $acks = is_array($pl['acks'] ?? null) ? $pl['acks'] : [];
    $acks[$emp] = date('Y-m-d H:i');
    $pl['acks'] = $acks;
    $pdo->prepare("UPDATE erp_enterprise_records_2027 SET payload_json = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($pl, JSON_UNESCAPED_UNICODE), $recId, $tid]);
    echo json_encode(['success' => true, 'acks_count' => count($acks)], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($action === 'dispatch_wa') {
    $phone = preg_replace('/[^\d]/', '', (string)($input['phone'] ?? ''));
    $text = trim((string)($input['message'] ?? ''));
    $sentDirect = false;
    if ($phone !== '' && $text !== '') {
        $ch = @curl_init('http://127.0.0.1:3001/send-message');
        if ($ch) {
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode(['tenantId' => (string)$tid, 'to' => $phone, 'message' => $text], JSON_UNESCAPED_UNICODE), CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_TIMEOUT => 3]);
            $resp = @curl_exec($ch);
            $code = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
            @curl_close($ch);
            if ($resp && $code >= 200 && $code < 300) $sentDirect = true;
        }
    }
    echo json_encode(['success' => true, 'sent_via_service' => $sentDirect, 'wa_link' => $phone ? ('https://wa.me/' . $phone . '?text=' . rawurlencode($text)) : ('https://wa.me/?text=' . rawurlencode($text))], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!in_array($mod, $allowedModules, true)) {
    echo json_encode(['success' => false, 'error' => 'وحدة غير صالحة'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'list') {
    $st = $pdo->prepare("SELECT * FROM erp_enterprise_records_2027 WHERE tenant_id = ? AND module_key = ? ORDER BY id DESC LIMIT 300");
    $st->execute([$tid, $mod]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['payload'] = json_decode($r['payload_json'] ?? '{}', true) ?: [];
        unset($r['payload_json']);
    }
    echo json_encode(['success' => true, 'tenant_id' => $tid, 'module' => $mod, 'data' => $rows], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save') {
    $recId = (int)($input['id'] ?? 0);
    $code = trim((string)($input['record_code'] ?? ''));
    $title = trim((string)($input['title'] ?? ''));
    if ($title === '') {
        echo json_encode(['success' => false, 'error' => 'الاسم / البيان مطلوب'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $amount = (float)($input['amount'] ?? 0);
    $status = trim((string)($input['status'] ?? 'active'));
    $payloadJson = json_encode($input['payload'] ?? [], JSON_UNESCAPED_UNICODE);

    if ($mod === 'leave_clearance') {
        $pArr = is_array($input['payload'] ?? null) ? $input['payload'] : [];
        $unsettled = (float)($input['amount'] ?? 0);
        if ($unsettled > 0 && ($status === 'approved' || ($pArr['f2'] ?? '') === 'معتمد')) {
            echo json_encode(['success' => false, 'blocked_by_governance' => true, 'error' => "🛡️ حاجز الحوكمة الوقائي: يُمنع اعتماد إجازة أو إخلاء طرف للموظف لوجود عهدة/سلفة غير مسواة بقيمة ({$unsettled})!"], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    if ($recId > 0) {
        $st = $pdo->prepare("UPDATE erp_enterprise_records_2027 SET record_code = ?, title = ?, amount = ?, status = ?, payload_json = ? WHERE id = ? AND tenant_id = ? AND module_key = ?");
        $st->execute([$code, $title, $amount, $status, $payloadJson, $recId, $tid, $mod]);
    } else {
        if ($code === '') $code = strtoupper(substr($mod, 0, 3)) . '-' . date('ymdHis');
        $st = $pdo->prepare("INSERT INTO erp_enterprise_records_2027 (tenant_id, module_key, record_code, title, amount, status, payload_json) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $st->execute([$tid, $mod, $code, $title, $amount, $status, $payloadJson]);
        $recId = (int)$pdo->lastInsertId();
    }
    echo json_encode(['success' => true, 'id' => $recId, 'record_code' => $code], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'delete') {
    $recId = (int)($input['id'] ?? ($_GET['id'] ?? 0));
    $st = $pdo->prepare("DELETE FROM erp_enterprise_records_2027 WHERE id = ? AND tenant_id = ? AND module_key = ?");
    $st->execute([$recId, $tid, $mod]);
    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف'], JSON_UNESCAPED_UNICODE);
