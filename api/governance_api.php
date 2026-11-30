<?php
/**
 * Magaies ERP 2027 — Unified Governance API:
 * - Fiscal Period Locking (#4)
 * - Atomic Clean Doc Numbering (#5)
 * - 2-Currency Exchange Rate History (#6)
 * - Bank Reconciliation Engine (#16)
 * - Approval Workflow (#19)
 * - Immutable Forensic Audit Trail Viewer & Verifier (#22)
 * - Encrypted AES-256 Backup & Safe Restore (#23)
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if (session_status() === PHP_SESSION_NONE) @session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/erp_governance_lib.php';

$pdo = getDBConnection();
$tenantId = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : (int)$GLOBAL_TENANT_ID;
if ($tenantId <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized: tenant required'], JSON_UNESCAPED_UNICODE); exit; }
ensureGovernanceTables($pdo);

// Server-side Auth Guard (#21) — supports Session, Bearer token, and signed ERP cookies
$auth = resolveAuthenticatedErpActor($pdo, $tenantId);
if (empty($auth['authenticated'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: يجب تسجيل الدخول أولاً'], JSON_UNESCAPED_UNICODE);
    exit;
}
$actor = (string)$auth['actor'];
$isAdmin = !empty($auth['is_admin']);

$raw = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') ? file_get_contents('php://input') : '';
$body = $raw ? (json_decode($raw, true) ?: $_POST) : $_POST;
$action = $_GET['action'] ?? ($body['action'] ?? 'summary');

try {
    switch ($action) {
        case 'summary':
            $fps = $pdo->prepare("SELECT * FROM fiscal_periods WHERE tenant_id = ? ORDER BY start_date DESC LIMIT 24");
            $fps->execute([$tenantId]);
            $apprs = $pdo->prepare("SELECT * FROM approval_requests WHERE tenant_id = ? ORDER BY id DESC LIMIT 50");
            $apprs->execute([$tenantId]);
            $auds = $pdo->prepare("SELECT id, actor_user, actor_ip, action_type, entity_table, entity_id, prev_hash, row_hash, created_at FROM audit_trail_forensic WHERE tenant_id = ? ORDER BY id DESC LIMIT 60");
            $auds->execute([$tenantId]);
            $fxh = $pdo->prepare("SELECT * FROM fx_rate_history WHERE tenant_id = ? ORDER BY id DESC LIMIT 30");
            $fxh->execute([$tenantId]);
            $seqs = $pdo->prepare("SELECT doc_type, prefix, last_seq, updated_at FROM doc_sequences WHERE tenant_id = ? ORDER BY doc_type");
            $seqs->execute([$tenantId]);
            $recons = $pdo->prepare("SELECT * FROM bank_reconciliations WHERE tenant_id = ? ORDER BY id DESC LIMIT 60");
            $recons->execute([$tenantId]);
            echo json_encode([
                'success' => true,
                'actor' => $actor,
                'is_admin' => $isAdmin,
                'two_currency' => getTwoCurrencyConfig($pdo, $tenantId),
                'fiscal_periods' => $fps->fetchAll(PDO::FETCH_ASSOC),
                'approvals' => $apprs->fetchAll(PDO::FETCH_ASSOC),
                'audit_logs' => $auds->fetchAll(PDO::FETCH_ASSOC),
                'fx_history' => $fxh->fetchAll(PDO::FETCH_ASSOC),
                'doc_sequences' => $seqs->fetchAll(PDO::FETCH_ASSOC),
                'bank_reconciliations' => $recons->fetchAll(PDO::FETCH_ASSOC)
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'lock_period':
        case 'unlock_period':
            if (!$isAdmin) throw new RuntimeException('صلاحية المدير مطلوبة لقفل أو فتح الفترات المحاسبية.');
            $key = trim((string)($body['period_key'] ?? ''));
            $start = trim((string)($body['start_date'] ?? ''));
            $end = trim((string)($body['end_date'] ?? ''));
            $notes = trim((string)($body['notes'] ?? ''));
            if (!$key) throw new InvalidArgumentException('يرجى تحديد رمز الفترة (مثل 2026-10).');
            if (!$start && preg_match('/^(\d{4})-(\d{2})$/', $key, $m)) {
                $start = "{$m[1]}-{$m[2]}-01";
                $end = date('Y-m-t', strtotime($start));
            }
            if (!$start || !$end) throw new InvalidArgumentException('تاريخ البداية والنهاية مطلوبان.');
            $newStatus = ($action === 'lock_period') ? 'locked' : 'open';
            $up = $pdo->prepare("INSERT INTO fiscal_periods (tenant_id, period_key, start_date, end_date, status, locked_by, locked_at, notes)
                VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)
                ON DUPLICATE KEY UPDATE start_date=VALUES(start_date), end_date=VALUES(end_date), status=VALUES(status), locked_by=VALUES(locked_by), locked_at=NOW(), notes=VALUES(notes)");
            $up->execute([$tenantId, $key, $start, $end, $newStatus, $actor, $notes]);
            logForensicAudit($pdo, $tenantId, $actor, $action, 'fiscal_periods', $key, null, ['status' => $newStatus, 'start' => $start, 'end' => $end]);
            echo json_encode(['success' => true, 'period_key' => $key, 'status' => $newStatus], JSON_UNESCAPED_UNICODE);
            break;

        case 'next_doc_number':
            $dt = trim((string)($body['doc_type'] ?? $_GET['doc_type'] ?? 'sale'));
            $num = nextAtomicDocNumber($pdo, $tenantId, $dt);
            echo json_encode(['success' => true, 'doc_type' => $dt, 'doc_number' => $num], JSON_UNESCAPED_UNICODE);
            break;

        case 'record_fx_rate':
            $rate = (float)($body['rate'] ?? 0);
            $base = trim((string)($body['primary'] ?? 'SDG'));
            $quote = trim((string)($body['secondary'] ?? 'USD'));
            $res = recordTwoCurrencyRate($pdo, $tenantId, $rate, $base, $quote, $actor);
            logForensicAudit($pdo, $tenantId, $actor, 'record_fx_rate', 'fx_rate_history', $base . '_' . $quote, null, $res);
            echo json_encode(['success' => true, 'data' => $res], JSON_UNESCAPED_UNICODE);
            break;

        case 'create_approval':
            $cat = trim((string)($body['category'] ?? 'credit_override'));
            $ref = trim((string)($body['entity_ref'] ?? ''));
            $amt = (float)($body['amount'] ?? 0);
            $reason = trim((string)($body['reason'] ?? 'طلب موافقة إدارية'));
            $code = 'APR-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $ins = $pdo->prepare("INSERT INTO approval_requests (tenant_id, req_code, category, entity_ref, requested_by, amount, reason, payload_json) VALUES (?,?,?,?,?,?,?,?)");
            $ins->execute([$tenantId, $code, $cat, $ref, $actor, $amt, $reason, json_encode($body['payload'] ?? [], JSON_UNESCAPED_UNICODE)]);
            logForensicAudit($pdo, $tenantId, $actor, 'create_approval', 'approval_requests', $code, null, ['category' => $cat, 'amount' => $amt, 'reason' => $reason]);
            echo json_encode(['success' => true, 'req_code' => $code, 'status' => 'pending'], JSON_UNESCAPED_UNICODE);
            break;

        case 'decide_approval':
            if (!$isAdmin) throw new RuntimeException('صلاحية المدير مطلوبة للبت في طلبات الموافقة.');
            $code = trim((string)($body['req_code'] ?? ''));
            $decision = ($body['decision'] ?? '') === 'approved' ? 'approved' : 'rejected';
            $note = trim((string)($body['note'] ?? ''));
            $upd = $pdo->prepare("UPDATE approval_requests SET status = ?, decided_by = ?, decided_at = NOW(), decision_note = ? WHERE tenant_id = ? AND req_code = ?");
            $upd->execute([$decision, $actor, $note, $tenantId, $code]);
            logForensicAudit($pdo, $tenantId, $actor, 'decide_approval_' . $decision, 'approval_requests', $code, null, ['decision' => $decision, 'note' => $note]);
            echo json_encode(['success' => true, 'req_code' => $code, 'status' => $decision], JSON_UNESCAPED_UNICODE);
            break;

        case 'verify_audit_chain':
            $rows = $pdo->prepare("SELECT * FROM audit_trail_forensic WHERE tenant_id = ? ORDER BY id ASC");
            $rows->execute([$tenantId]);
            $prev = ''; $valid = true; $brokenId = null; $count = 0;
            foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $count++;
                $calc = hash('sha256', $prev . '|' . $r['tenant_id'] . '|' . $r['actor_user'] . '|' . $r['action_type'] . '|' . $r['entity_table'] . '|' . $r['entity_id'] . '|' . ($r['before_json'] ?? '') . '|' . ($r['after_json'] ?? '') . '|' . $r['created_at']);
                if ($r['prev_hash'] !== $prev || $r['row_hash'] !== $calc) { $valid = false; $brokenId = $r['id']; break; }
                $prev = $r['row_hash'];
            }
            echo json_encode(['success' => true, 'chain_valid' => $valid, 'checked_rows' => $count, 'broken_id' => $brokenId], JSON_UNESCAPED_UNICODE);
            break;

        case 'bank_reconcile_auto':
            $bankId = trim((string)($body['bank_id'] ?? ''));
            $lines = is_array($body['lines'] ?? null) ? $body['lines'] : [];
            // Load real bank movements from single_payments & inbound_bank_receipts
            $bankMoves = [];
            foreach (['single_payments', 'inbound_bank_receipts'] as $tbl) {
                try {
                    $st = $pdo->prepare("SELECT id, data FROM `$tbl` WHERE tenant_id = ?");
                    $st->execute([$tenantId]);
                    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        $d = json_decode((string)$row['data'], true);
                        if (!is_array($d) || !empty($d['deleted'])) continue;
                        $amt = abs((float)($d['amountLocal'] ?? $d['amount'] ?? 0));
                        $ref = (string)($d['reference'] ?? $d['trxId'] ?? $d['voucherNo'] ?? $row['id']);
                        $bankMoves[] = ['source' => $tbl, 'id' => (string)$row['id'], 'amount' => $amt, 'ref' => $ref, 'used' => false];
                    }
                } catch (Throwable $e) {}
            }
            $matched = 0; $unmatched = 0; $results = [];
            $ins = $pdo->prepare("INSERT INTO bank_reconciliations (tenant_id, bank_id, stmt_date, stmt_ref, stmt_amount, direction, matched_source, matched_id, status, notes, reconciled_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            foreach ($lines as $ln) {
                $amt = abs((float)($ln['amount'] ?? 0));
                $ref = trim((string)($ln['ref'] ?? ''));
                $dt = substr((string)($ln['date'] ?? date('Y-m-d')), 0, 10);
                $dir = ($ln['direction'] ?? 'in') === 'out' ? 'out' : 'in';
                $hit = null;
                foreach ($bankMoves as &$mv) {
                    if ($mv['used']) continue;
                    $refOk = ($ref !== '' && $mv['ref'] !== '' && (stripos($mv['ref'], $ref) !== false || stripos($ref, $mv['ref']) !== false));
                    $amtOk = (abs($mv['amount'] - $amt) <= 1.0);
                    if ($amtOk && ($refOk || $ref === '')) { $mv['used'] = true; $hit = $mv; break; }
                }
                unset($mv);
                $status = $hit ? 'matched' : 'unmatched';
                if ($hit) $matched++; else $unmatched++;
                $ins->execute([$tenantId, $bankId ?: 'all', $dt, $ref, $amt, $dir, $hit['source'] ?? null, $hit['id'] ?? null, $status, $hit ? 'مطابقة آلية ناجحة' : 'غير مطابق بالكشف', $actor]);
                $results[] = ['date' => $dt, 'ref' => $ref, 'amount' => $amt, 'status' => $status, 'matched_source' => $hit['source'] ?? null, 'matched_id' => $hit['id'] ?? null];
            }
            logForensicAudit($pdo, $tenantId, $actor, 'bank_reconcile_auto', 'bank_reconciliations', $bankId ?: 'all', null, ['matched' => $matched, 'unmatched' => $unmatched]);
            echo json_encode(['success' => true, 'matched' => $matched, 'unmatched' => $unmatched, 'results' => $results], JSON_UNESCAPED_UNICODE);
            break;

        case 'encrypted_backup':
            if (!$isAdmin) throw new RuntimeException('صلاحية المدير مطلوبة للنسخ الاحتياطي المشفر.');
            $pass = trim((string)($body['passphrase'] ?? ''));
            if (strlen($pass) < 6) throw new InvalidArgumentException('يرجى إدخال كلمة مرور للتشفير (6 أحرف على الأقل).');
            $tables = ['accounts', 'customers', 'suppliers', 'safes', 'banks', 'warehouses', 'items', 'sales_invoices', 'purchases', 'single_payments', 'multi_payments', 'journal_entries', 'checks', 'fiscal_periods', 'doc_sequences', 'fx_rate_history'];
            $dump = ['meta' => ['tenant_id' => $tenantId, 'created_at' => date('c'), 'actor' => $actor, 'version' => 'magaies-2027-enc-v1'], 'tables' => []];
            foreach ($tables as $t) {
                try {
                    $st = $pdo->prepare("SELECT * FROM `$t` WHERE tenant_id = ?");
                    $st->execute([$tenantId]);
                    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
                    // Strip any sensitive credential fields defensively
                    foreach ($rows as &$r) { unset($r['password'], $r['token'], $r['smtpPass']); }
                    unset($r);
                    $dump['tables'][$t] = $rows;
                } catch (Throwable $e) {}
            }
            $plain = gzencode(json_encode($dump, JSON_UNESCAPED_UNICODE), 6);
            $key = hash('sha256', $pass . '|magaies_vault_' . $tenantId, true);
            $iv = random_bytes(16);
            $cipher = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
            $mac = hash_hmac('sha256', $iv . $cipher, $key, true);
            $payload = base64_encode($iv . $mac . $cipher);
            logForensicAudit($pdo, $tenantId, $actor, 'encrypted_backup', 'system_vault', 'tenant_' . $tenantId, null, ['tables' => count($dump['tables']), 'bytes' => strlen($payload)]);
            echo json_encode(['success' => true, 'filename' => 'magaies_vault_t' . $tenantId . '_' . date('Ymd_His') . '.menc', 'cipher_alg' => 'AES-256-CBC+HMAC-SHA256', 'tables_count' => count($dump['tables']), 'encrypted_blob' => $payload], JSON_UNESCAPED_UNICODE);
            break;

        case 'verify_encrypted_backup':
            if (!$isAdmin) throw new RuntimeException('صلاحية المدير مطلوبة لفحص النسخة المشفرة.');
            $pass = trim((string)($body['passphrase'] ?? ''));
            $blob = base64_decode((string)($body['encrypted_blob'] ?? ''), true);
            if (!$blob || strlen($blob) < 49) throw new InvalidArgumentException('ملف النسخة المشفرة تالف أو غير صالح.');
            $iv = substr($blob, 0, 16);
            $mac = substr($blob, 16, 32);
            $cipher = substr($blob, 48);
            $key = hash('sha256', $pass . '|magaies_vault_' . $tenantId, true);
            if (!hash_equals($mac, hash_hmac('sha256', $iv . $cipher, $key, true))) {
                throw new RuntimeException('فشل التحقق: كلمة المرور غير صحيحة أو تم العبث بملف النسخة الاحتياطية.');
            }
            $plain = @gzdecode((string)openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv));
            $decoded = json_decode((string)$plain, true);
            if (!is_array($decoded) || empty($decoded['meta'])) throw new RuntimeException('فشل فك ضغط بيانات النسخة.');
            $counts = [];
            foreach (($decoded['tables'] ?? []) as $t => $rs) $counts[$t] = count($rs);
            echo json_encode(['success' => true, 'verified' => true, 'meta' => $decoded['meta'], 'table_counts' => $counts], JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Unknown governance action: ' . $action], JSON_UNESCAPED_UNICODE);
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
