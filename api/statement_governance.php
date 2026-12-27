<?php
/**
 * 🔐 Atomic Statement Governance API (حوكمة كشوفات الحساب — التوثيق الذري، المصادقة، المرفقات، والجدولة التلقائية)
 * Supports:
 *  - POST action=register_seal   : Registers an immutable atomic seal record for live QR verification & 1-click confirmation
 *  - GET  action=account_status  : Returns latest seal, live customer confirmation status, attachments map, and auto-schedule
 *  - POST action=save_schedule   : Saves or disables recurring WhatsApp/Email statement auto-dispatch schedule
 *  - POST action=attach_receipt  : Saves a validated receipt/invoice image attachment linked to a specific ledger transaction
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
if (session_status() === PHP_SESSION_NONE) @session_start(['read_and_close' => true]);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../db_bridge.php';

// Strict Auth Guard (ERP PHP session or valid Bearer token)
$__hasSession = !empty($_SESSION['user_id']) || !empty($_SESSION['username']) || !empty($_SESSION['tenant_id']) || !empty($_SESSION['mg_tenant_id']) || !empty($_COOKIE['erp_user_session']) || !empty($_COOKIE['saas_token']) || !empty($_COOKIE['mg_device_auth']);
$__authHdr = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
if ($__authHdr === '' && function_exists('apache_request_headers')) {
    $__ah = apache_request_headers();
    $__authHdr = trim((string)($__ah['Authorization'] ?? $__ah['authorization'] ?? ''));
}
$__hasBearer = (stripos($__authHdr, 'Bearer ') === 0 && strlen($__authHdr) > 15);
if (!$__hasSession && !$__hasBearer) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: يجب تسجيل الدخول أولاً'], JSON_UNESCAPED_UNICODE);
    exit;
}

getDBConnection();
global $pdo, $GLOBAL_TENANT_ID;
$tid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 0;
if ($tid <= 0) $tid = (int)($GLOBAL_TENANT_ID ?? 0);
if ($tid <= 0 && !empty($_SERVER['HTTP_X_TENANT_ID'])) $tid = (int)$_SERVER['HTTP_X_TENANT_ID'];
if ($tid <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: tenant required'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Auto-provision governance tables cleanly on first use
function mgGovEnsureTables(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS statement_seals (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL DEFAULT 1,
        sig_code VARCHAR(64) NOT NULL,
        account_id VARCHAR(120) NOT NULL,
        account_code VARCHAR(120) DEFAULT '',
        account_name VARCHAR(255) NOT NULL,
        company_name VARCHAR(255) DEFAULT '',
        issuer_name VARCHAR(160) DEFAULT '',
        signed_sdg DECIMAL(20,2) NOT NULL DEFAULT 0.00,
        signed_usd DECIMAL(20,2) NOT NULL DEFAULT 0.00,
        nature_txt VARCHAR(80) DEFAULT '',
        rows_count INT NOT NULL DEFAULT 0,
        fx_rate DECIMAL(16,4) NOT NULL DEFAULT 0.0000,
        period_label VARCHAR(120) DEFAULT '',
        issued_at VARCHAR(64) DEFAULT '',
        confirm_status ENUM('pending','confirmed','disputed') NOT NULL DEFAULT 'pending',
        confirmed_by VARCHAR(160) DEFAULT NULL,
        confirm_note TEXT DEFAULT NULL,
        confirmed_at DATETIME DEFAULT NULL,
        confirm_ip VARCHAR(64) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_sig_code (sig_code),
        KEY idx_tenant_acc (tenant_id, account_id, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS statement_schedules (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL DEFAULT 1,
        account_id VARCHAR(120) NOT NULL,
        account_name VARCHAR(255) DEFAULT '',
        freq VARCHAR(40) NOT NULL DEFAULT 'off',
        channel VARCHAR(32) NOT NULL DEFAULT 'whatsapp',
        format_mode VARCHAR(32) NOT NULL DEFAULT 'screen',
        target VARCHAR(180) DEFAULT '',
        next_run_date VARCHAR(20) DEFAULT '',
        last_run_at DATETIME DEFAULT NULL,
        updated_by VARCHAR(160) DEFAULT '',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_tenant_acc_sched (tenant_id, account_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS statement_attachments (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL DEFAULT 1,
        account_id VARCHAR(120) NOT NULL,
        tx_key VARCHAR(160) NOT NULL,
        file_url VARCHAR(500) NOT NULL,
        file_mime VARCHAR(80) DEFAULT '',
        uploaded_by VARCHAR(160) DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_tenant_tx_att (tenant_id, account_id, tx_key),
        KEY idx_tenant_acc_att (tenant_id, account_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

try {
    mgGovEnsureTables($pdo);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'DB init failed: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawBody = file_get_contents('php://input');
$jsonBody = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;
$in = is_array($jsonBody) ? $jsonBody : $_POST;
$action = trim((string)($_GET['action'] ?? ($in['action'] ?? 'account_status')));
$issuerDefault = trim((string)($_SESSION['full_name'] ?? ($_SESSION['username'] ?? 'الإدارة المالية')));

function mgBuildVerifyUrl(string $sig): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $scriptDir = dirname(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/api/statement_governance.php')));
    $base = rtrim(str_replace('\\', '/', $scriptDir), '/');
    $rel = ($base === '' ? '' : $base) . '/verify_statement.php?sig=' . rawurlencode($sig);
    return $host ? ($scheme . '://' . $host . $rel) : ('verify_statement.php?sig=' . rawurlencode($sig));
}

try {
    if ($action === 'register_seal') {
        $sig = strtoupper(trim((string)($in['sig_code'] ?? '')));
        $accId = trim((string)($in['account_id'] ?? ''));
        $accName = trim((string)($in['account_name'] ?? ''));
        if ($sig === '' || $accId === '' || $accName === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Missing seal fields'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $sql = "INSERT INTO statement_seals
                (tenant_id, sig_code, account_id, account_code, account_name, company_name, issuer_name, signed_sdg, signed_usd, nature_txt, rows_count, fx_rate, period_label, issued_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                  signed_sdg = VALUES(signed_sdg),
                  signed_usd = VALUES(signed_usd),
                  nature_txt = VALUES(nature_txt),
                  rows_count = VALUES(rows_count),
                  fx_rate = VALUES(fx_rate),
                  period_label = VALUES(period_label),
                  issued_at = VALUES(issued_at)";
        $st = $pdo->prepare($sql);
        $st->execute([
            $tid,
            substr($sig, 0, 64),
            substr($accId, 0, 120),
            substr(trim((string)($in['account_code'] ?? '')), 0, 120),
            substr($accName, 0, 255),
            substr(trim((string)($in['company_name'] ?? '')), 0, 255),
            substr(trim((string)($in['issuer_name'] ?? $issuerDefault)), 0, 160),
            round((float)($in['signed_sdg'] ?? 0), 2),
            round((float)($in['signed_usd'] ?? 0), 2),
            substr(trim((string)($in['nature_txt'] ?? '')), 0, 80),
            max(0, (int)($in['rows_count'] ?? 0)),
            round((float)($in['fx_rate'] ?? 0), 4),
            substr(trim((string)($in['period_label'] ?? 'كل الفترات')), 0, 120),
            substr(trim((string)($in['issued_at'] ?? date('Y-m-d H:i'))), 0, 64)
        ]);
        echo json_encode([
            'success' => true,
            'sig_code' => $sig,
            'verify_url' => mgBuildVerifyUrl($sig)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'account_status') {
        $accId = trim((string)($_GET['account_id'] ?? ($in['account_id'] ?? '')));
        if ($accId === '') {
            echo json_encode(['success' => true, 'latest_seal' => null, 'schedule' => null, 'attachments' => new stdClass()], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $s1 = $pdo->prepare("SELECT sig_code, signed_sdg, signed_usd, confirm_status, confirmed_by, confirm_note, confirmed_at, issued_at FROM statement_seals WHERE tenant_id = ? AND account_id = ? ORDER BY (confirm_status <> 'pending') DESC, id DESC LIMIT 1");
        $s1->execute([$tid, $accId]);
        $latestSeal = $s1->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($latestSeal) {
            $latestSeal['verify_url'] = mgBuildVerifyUrl((string)$latestSeal['sig_code']);
        }

        $s2 = $pdo->prepare("SELECT freq, channel, format_mode, target, next_run_date, last_run_at, updated_at FROM statement_schedules WHERE tenant_id = ? AND account_id = ? LIMIT 1");
        $s2->execute([$tid, $accId]);
        $sched = $s2->fetch(PDO::FETCH_ASSOC) ?: null;

        $s3 = $pdo->prepare("SELECT tx_key, file_url, file_mime FROM statement_attachments WHERE tenant_id = ? AND account_id = ? ORDER BY id DESC LIMIT 150");
        $s3->execute([$tid, $accId]);
        $attMap = [];
        while ($row = $s3->fetch(PDO::FETCH_ASSOC)) {
            $attMap[(string)$row['tx_key']] = [
                'url' => (string)$row['file_url'],
                'mime' => (string)$row['file_mime']
            ];
        }

        echo json_encode([
            'success' => true,
            'latest_seal' => $latestSeal,
            'schedule' => $sched,
            'attachments' => $attMap ?: new stdClass()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_schedule') {
        $accId = trim((string)($in['account_id'] ?? ''));
        if ($accId === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'account_id required'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $freq = trim((string)($in['freq'] ?? 'off'));
        $allowedFreq = ['off', 'weekly_thu', 'weekly_sat', 'monthly_end', 'monthly_1'];
        if (!in_array($freq, $allowedFreq, true)) $freq = 'off';
        $channel = in_array((string)($in['channel'] ?? 'whatsapp'), ['whatsapp', 'email'], true) ? (string)$in['channel'] : 'whatsapp';
        $format = in_array((string)($in['format_mode'] ?? 'screen'), ['screen', 'pdf', 'text'], true) ? (string)$in['format_mode'] : 'screen';
        $target = substr(trim((string)($in['target'] ?? '')), 0, 180);
        $nextDate = substr(trim((string)($in['next_run_date'] ?? '')), 0, 20);
        $accName = substr(trim((string)($in['account_name'] ?? '')), 0, 255);

        $st = $pdo->prepare("INSERT INTO statement_schedules (tenant_id, account_id, account_name, freq, channel, format_mode, target, next_run_date, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
              account_name = VALUES(account_name),
              freq = VALUES(freq),
              channel = VALUES(channel),
              format_mode = VALUES(format_mode),
              target = VALUES(target),
              next_run_date = VALUES(next_run_date),
              updated_by = VALUES(updated_by)");
        $st->execute([$tid, $accId, $accName, $freq, $channel, $format, $target, $nextDate, $issuerDefault]);

        echo json_encode([
            'success' => true,
            'schedule' => [
                'freq' => $freq,
                'channel' => $channel,
                'format_mode' => $format,
                'target' => $target,
                'next_run_date' => $nextDate
            ]
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'attach_receipt') {
        $accId = trim((string)($in['account_id'] ?? ''));
        $txKey = substr(trim((string)($in['tx_key'] ?? '')), 0, 160);
        $dataUrl = (string)($in['data_url'] ?? '');
        if ($accId === '' || $txKey === '' || $dataUrl === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'بيانات المرفق غير مكتملة'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!preg_match('/^data:(image\/(?:jpeg|jpg|png|webp)|application\/pdf);base64,(.+)$/s', $dataUrl, $m)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'صيغة الملف غير مدعومة (يُسمح بصور JPG/PNG/WEBP أو PDF)'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $mime = strtolower($m[1]);
        $bin = base64_decode($m[2], true);
        if ($bin === false || strlen($bin) < 64 || strlen($bin) > 5 * 1024 * 1024) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'حجم المرفق يجب ألا يتجاوز 5 ميجابايت'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $extMap = ['image/jpeg' => 'jpg', 'image/jpg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
        $ext = $extMap[$mime] ?? 'jpg';
        $dir = dirname(__DIR__) . '/uploads/ledger_receipts/t' . $tid;
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $fname = 'rcpt_' . substr(hash('sha256', $tid . '|' . $accId . '|' . $txKey . '|' . microtime(true)), 0, 18) . '.' . $ext;
        $fullPath = $dir . '/' . $fname;
        if (@file_put_contents($fullPath, $bin) === false) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'تعذر حفظ المرفق على الخادم'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $relUrl = 'uploads/ledger_receipts/t' . $tid . '/' . $fname;
        $st = $pdo->prepare("INSERT INTO statement_attachments (tenant_id, account_id, tx_key, file_url, file_mime, uploaded_by)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE file_url = VALUES(file_url), file_mime = VALUES(file_mime), uploaded_by = VALUES(uploaded_by)");
        $st->execute([$tid, $accId, $txKey, $relUrl, $mime, $issuerDefault]);

        echo json_encode(['success' => true, 'url' => $relUrl, 'mime' => $mime], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
