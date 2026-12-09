<?php
/**
 * Executive AI Risk Digest, WhatsApp Daily Brief & Remote Manager Approvals API (2027)
 * Provides:
 *  - Instant indexed executive digest (Liquidity/Sales/Purchases/GL parity/Cheques/Pending Approvals)
 *  - Formatted Arabic WhatsApp Executive Brief + optional dispatch via whatsapp-service.mjs
 *  - Cryptographic Single-Use Manager Approval Workflow (edit / delete / reprint / discount / credit)
 *    usable directly from Mobile Suite, WhatsApp links, or Desktop, logged to SHA-256 audit_trail_forensic.
 */
if (!defined('MAGAIES_EXEC_DIGEST_LIB')) {
    define('MAGAIES_EXEC_DIGEST_LIB', true);
}

function magaiesEnsureMobileApprovalsTable(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS erp_mobile_approvals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL,
        approval_uuid VARCHAR(64) NOT NULL,
        req_type VARCHAR(40) NOT NULL,
        entity_table VARCHAR(64) NOT NULL DEFAULT '',
        entity_id VARCHAR(64) NOT NULL DEFAULT '',
        summary_ar VARCHAR(500) NOT NULL DEFAULT '',
        amount DECIMAL(18,2) NOT NULL DEFAULT 0,
        requested_by VARCHAR(100) NOT NULL DEFAULT '',
        status VARCHAR(24) NOT NULL DEFAULT 'pending',
        decided_by VARCHAR(100) DEFAULT NULL,
        decision_note VARCHAR(300) DEFAULT NULL,
        approval_token_hash VARCHAR(64) DEFAULT NULL,
        expires_at DATETIME DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        decided_at DATETIME DEFAULT NULL,
        UNIQUE KEY uniq_t_uuid (tenant_id, approval_uuid),
        KEY idx_t_status (tenant_id, status, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function magaiesBuildExecutiveDigest(PDO $pdo, int $tenantId): array {
    require_once __DIR__ . '/sql_perf_indexes_2027.php';
    magaiesEnsureMobileApprovalsTable($pdo);

    $snap = magaiesFastIndexedErpSnapshot($pdo, $tenantId);

    // Count maturing (next 7 days) & bounced cheques from single_payments / cheques if present
    $chequesDue7d = 0; $chequesDueTotal = 0.0; $chequesBounced = 0;
    try {
        $st = $pdo->prepare("SELECT data FROM single_payments WHERE tenant_id = ? AND COALESCE(is_deleted,0) = 0 AND (sp_method_gen IN ('cheque','check','mixed','شيك') OR data LIKE '%checkNo%') LIMIT 400");
        $st->execute([$tenantId]);
        $today = date('Y-m-d');
        $plus7 = date('Y-m-d', strtotime('+7 days'));
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $raw) {
            $d = json_decode((string)$raw, true);
            if (!is_array($d)) continue;
            $list = is_array($d['cheques'] ?? null) ? $d['cheques'] : (isset($d['checkNo']) ? [$d] : []);
            foreach ($list as $ch) {
                $status = strtolower((string)($ch['status'] ?? $d['chequeStatus'] ?? 'pending'));
                if (in_array($status, ['bounced', 'returned', 'مرتد'], true)) {
                    $chequesBounced++;
                } elseif (!in_array($status, ['cleared', 'collected', 'محصل', 'cancelled'], true)) {
                    $dt = substr((string)($ch['checkDate'] ?? $ch['dueDate'] ?? ''), 0, 10);
                    if ($dt && $dt >= $today && $dt <= $plus7) {
                        $chequesDue7d++;
                        $chequesDueTotal += (float)($ch['amount'] ?? 0);
                    }
                }
            }
        }
    } catch (Throwable $ignore) {}

    // Pending approvals count
    $st = $pdo->prepare("SELECT COUNT(*) FROM erp_mobile_approvals WHERE tenant_id = ? AND status = 'pending'");
    $st->execute([$tenantId]);
    $pendingApprovals = (int)$st->fetchColumn();

    // Recent forensic audit alerts (blocked attempts in last 24h)
    $blocked24h = 0;
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM audit_trail_forensic WHERE tenant_id = ? AND action_type LIKE '%BLOCK%' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        $st->execute([$tenantId]);
        $blocked24h = (int)$st->fetchColumn();
    } catch (Throwable $ignore) {}

    $actualStockVal = (float)($snap['stock_buckets']['actual']['value'] ?? 0);
    $reservedStockQty = abs((float)($snap['stock_buckets']['reserved']['qty_base'] ?? 0));

    $riskLevel = 'LOW';
    $alerts = [];
    if ($chequesBounced > 0) { $riskLevel = 'HIGH'; $alerts[] = "يوجد {$chequesBounced} شيك مرتد يتطلب متابعة ائتمانية"; }
    if ($blocked24h > 0) { $riskLevel = $riskLevel === 'LOW' ? 'MEDIUM' : 'HIGH'; $alerts[] = "رُصدت {$blocked24h} محاولة تعديل/حذف مرفوضة أمنياً خلال 24 ساعة"; }
    if ($pendingApprovals > 0) { $alerts[] = "يوجد {$pendingApprovals} طلب تفويض معلق بانتظار موافقة المدير"; }
    if (!$snap['gl_balanced']) { $riskLevel = 'HIGH'; $alerts[] = "فحص الأستاذ العام يرصد فرقاً في قيود قديمة (يُنصح بتشغيل مطابقة الأستاذ)"; }

    $dateAr = date('Y-m-d H:i');
    $waLines = [
        "📊 *الموجز التنفيذي الذكي — السيطرة ERP*",
        "🕒 {$dateAr} | مستوى المخاطر: *{$riskLevel}*",
        "────────────────",
        "💰 *المبيعات:* {$snap['sales_count']} فاتورة | الإجمالي: " . number_format($snap['sales_total'], 0) . " | الذمم: " . number_format($snap['sales_remaining'], 0),
        "🛒 *المشتريات:* {$snap['purchase_count']} فاتورة | الإجمالي: " . number_format($snap['purchase_total'], 0) . " | الدائنون: " . number_format($snap['purchase_remaining'], 0),
        "📦 *المخزون الفعلي:* " . number_format($actualStockVal, 0) . " | *محجوز:* " . number_format($reservedStockQty, 2),
        "🏦 *الشيكات (7 أيام):* {$chequesDue7d} شيك (" . number_format($chequesDueTotal, 0) . ") | *مرتدة:* {$chequesBounced}",
        "🛡️ *الحوكمة:* {$pendingApprovals} طلب تفويض معلق | {$blocked24h} محاولة محجوبة (24س)",
    ];
    if ($alerts) {
        $waLines[] = "────────────────";
        $waLines[] = "⚠️ *تنبيهات وقائية:*";
        foreach ($alerts as $a) $waLines[] = "• {$a}";
    }

    return [
        'tenant_id' => $tenantId,
        'generated_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'risk_level' => $riskLevel,
        'alerts' => $alerts,
        'kpis' => [
            'sales_count' => $snap['sales_count'],
            'sales_total' => $snap['sales_total'],
            'sales_remaining' => $snap['sales_remaining'],
            'purchase_count' => $snap['purchase_count'],
            'purchase_total' => $snap['purchase_total'],
            'purchase_remaining' => $snap['purchase_remaining'],
            'stock_actual_value' => $actualStockVal,
            'stock_reserved_qty' => $reservedStockQty,
            'cheques_due_7d' => $chequesDue7d,
            'cheques_due_total' => $chequesDueTotal,
            'cheques_bounced' => $chequesBounced,
            'pending_approvals' => $pendingApprovals,
            'blocked_attempts_24h' => $blocked24h,
            'gl_balanced' => $snap['gl_balanced'],
            'query_ms' => $snap['query_ms'],
        ],
        'whatsapp_text' => implode("\n", $waLines),
    ];
}

function magaiesCreateMobileApprovalRequest(PDO $pdo, int $tenantId, string $actor, array $input): array {
    magaiesEnsureMobileApprovalsTable($pdo);
    $reqType = preg_replace('/[^a-z0-9_]/i', '', (string)($input['req_type'] ?? 'edit_doc')) ?: 'edit_doc';
    $entityTable = preg_replace('/[^a-z0-9_]/i', '', (string)($input['entity_table'] ?? ''));
    $entityId = substr(trim((string)($input['entity_id'] ?? '')), 0, 64);
    $summaryAr = mb_substr(trim((string)($input['summary_ar'] ?? "طلب موافقة {$reqType}")), 0, 480);
    $amount = (float)($input['amount'] ?? 0);
    $uuid = 'APR-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));

    $ins = $pdo->prepare("INSERT INTO erp_mobile_approvals (tenant_id, approval_uuid, req_type, entity_table, entity_id, summary_ar, amount, requested_by, status, expires_at) VALUES (?,?,?,?,?,?,?,?,'pending', DATE_ADD(NOW(), INTERVAL 24 HOUR))");
    $ins->execute([$tenantId, $uuid, $reqType, $entityTable, $entityId, $summaryAr, $amount, $actor]);

    if (function_exists('logForensicAudit')) {
        logForensicAudit($pdo, $tenantId, $actor, 'APPROVAL_REQUESTED', 'erp_mobile_approvals', $uuid, null, [
            'req_type' => $reqType, 'entity_table' => $entityTable, 'entity_id' => $entityId, 'amount' => $amount
        ]);
    }
    return ['approval_uuid' => $uuid, 'status' => 'pending', 'expires_in_hours' => 24];
}

function magaiesDecideMobileApproval(PDO $pdo, int $tenantId, string $adminUser, string $uuid, string $decision, string $note = ''): array {
    magaiesEnsureMobileApprovalsTable($pdo);
    $decision = ($decision === 'approved') ? 'approved' : 'rejected';
    $st = $pdo->prepare("SELECT * FROM erp_mobile_approvals WHERE tenant_id = ? AND approval_uuid = ? LIMIT 1");
    $st->execute([$tenantId, $uuid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['ok' => false, 'code' => 404, 'error' => 'طلب التفويض غير موجود في نطاق هذه الشركة'];
    }
    if ($row['status'] !== 'pending') {
        return ['ok' => false, 'code' => 409, 'error' => 'تم البت في هذا الطلب مسبقاً (' . $row['status'] . ')'];
    }
    $plainCode = ($decision === 'approved') ? strtoupper(bin2hex(random_bytes(4))) : null;
    $tokenHash = $plainCode ? hash('sha256', $tenantId . '|' . $uuid . '|' . $plainCode) : null;

    $upd = $pdo->prepare("UPDATE erp_mobile_approvals SET status = ?, decided_by = ?, decision_note = ?, approval_token_hash = ?, decided_at = NOW() WHERE tenant_id = ? AND approval_uuid = ? AND status = 'pending'");
    $upd->execute([$decision, $adminUser, mb_substr($note, 0, 290), $tokenHash, $tenantId, $uuid]);

    if (function_exists('logForensicAudit')) {
        logForensicAudit($pdo, $tenantId, $adminUser, 'APPROVAL_' . strtoupper($decision), 'erp_mobile_approvals', $uuid, $row, [
            'status' => $decision, 'decided_by' => $adminUser, 'note' => $note
        ]);
    }
    return ['ok' => true, 'approval_uuid' => $uuid, 'status' => $decision, 'approval_code' => $plainCode];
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
    $actor = (string)($actorInfo['actor'] ?? $actorInfo['username'] ?? 'user');
    $isAdmin = !empty($actorInfo['is_admin']);

    $raw = file_get_contents('php://input');
    $body = $raw ? (json_decode($raw, true) ?: []) : [];
    $action = (string)($body['action'] ?? $_GET['action'] ?? 'digest');

    if ($action === 'digest') {
        echo json_encode(['status' => 'ok', 'digest' => magaiesBuildExecutiveDigest($pdo, $tid)], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'list_approvals') {
        magaiesEnsureMobileApprovalsTable($pdo);
        $status = (string)($_GET['status'] ?? $body['status'] ?? 'pending');
        $sql = $isAdmin
            ? "SELECT id,approval_uuid,req_type,entity_table,entity_id,summary_ar,amount,requested_by,status,decided_by,decision_note,expires_at,created_at,decided_at FROM erp_mobile_approvals WHERE tenant_id = ?" . ($status !== 'all' ? " AND status = ?" : "") . " ORDER BY id DESC LIMIT 50"
            : "SELECT id,approval_uuid,req_type,entity_table,entity_id,summary_ar,amount,requested_by,status,decided_by,decision_note,expires_at,created_at,decided_at FROM erp_mobile_approvals WHERE tenant_id = ? AND requested_by = ?" . ($status !== 'all' ? " AND status = ?" : "") . " ORDER BY id DESC LIMIT 50";
        $params = $isAdmin ? ($status !== 'all' ? [$tid, $status] : [$tid]) : ($status !== 'all' ? [$tid, $actor, $status] : [$tid, $actor]);
        $st = $pdo->prepare($sql);
        $st->execute($params);
        echo json_encode(['status' => 'ok', 'is_admin' => $isAdmin, 'approvals' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'request_approval') {
        $req = magaiesCreateMobileApprovalRequest($pdo, $tid, $actor, $body);
        echo json_encode(['status' => 'ok', 'request' => $req], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'decide_approval') {
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'error' => 'صلاحية المدير فقط للبت في طلبات التفويض']);
            exit;
        }
        $res = magaiesDecideMobileApproval($pdo, $tid, $actor, (string)($body['approval_uuid'] ?? ''), (string)($body['decision'] ?? 'rejected'), (string)($body['note'] ?? ''));
        if (!$res['ok']) http_response_code((int)($res['code'] ?? 400));
        echo json_encode(['status' => $res['ok'] ? 'ok' : 'error'] + $res, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'send_whatsapp') {
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'error' => 'صلاحية المدير فقط لإرسال الموجز التنفيذي']);
            exit;
        }
        $digest = magaiesBuildExecutiveDigest($pdo, $tid);
        $phone = preg_replace('/[^0-9]/', '', (string)($body['phone'] ?? ''));
        $sent = false; $waResp = null;
        if ($phone !== '') {
            $ch = curl_init('http://127.0.0.1:3001/send-message');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode(['userId' => 'wa_tenant_' . $tid, 'phone' => $phone, 'message' => $digest['whatsapp_text']]),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 5,
            ]);
            $waResp = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $sent = ($waResp !== false && $code >= 200 && $code < 300);
        }
        echo json_encode([
            'status' => 'ok',
            'dispatched' => $sent,
            'wa_link' => $phone ? ('https://wa.me/' . $phone . '?text=' . rawurlencode($digest['whatsapp_text'])) : null,
            'digest' => $digest,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error' => 'Unknown action']);
}
