<?php
/**
 * MAGAIES Automated Per-Tenant Database Backup Script (Strictly Isolated)
 * Usage (CLI): php api/cron/backup.php
 * Usage (HTTP): requires CRON_BACKUP_SECRET env var matched via ?token= or X-Cron-Secret header
 */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../libs/PHPMailer/Exception.php';
require_once __DIR__ . '/../libs/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../libs/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

// 1. Strict Security Check (CLI-only or mandatory CRON_BACKUP_SECRET env var — zero hardcoded secrets)
if (php_sapi_name() !== 'cli') {
    $cronSecret = trim((string)(getenv('CRON_BACKUP_SECRET') ?: ''));
    $provided = trim((string)($_SERVER['HTTP_X_CRON_SECRET'] ?? ($_GET['token'] ?? '')));
    if ($cronSecret === '' || $provided === '' || !hash_equals($cronSecret, $provided)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => false, 'error' => 'Forbidden: CLI execution or valid CRON_BACKUP_SECRET required'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

set_time_limit(600);
header('Content-Type: application/json; charset=UTF-8');

try {
    $dateStr = date('Y-m-d_H-i-s');
    $backupDir = __DIR__ . '/../../backups/';
    if (!is_dir($backupDir)) {
        @mkdir($backupDir, 0750, true);
    }

    // 2. Discover all tables that have a tenant_id column (strict multi-tenant isolation)
    $allTables = [];
    $stmtTbl = $pdo->query('SHOW TABLES');
    while ($row = $stmtTbl->fetch(PDO::FETCH_NUM)) {
        $allTables[] = $row[0];
    }
    $tenantScopedTables = [];
    foreach ($allTables as $tbl) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $tbl)) continue;
        try {
            $colCheck = $pdo->query("SHOW COLUMNS FROM `{$tbl}` LIKE 'tenant_id'");
            if ($colCheck && $colCheck->rowCount() > 0) {
                $tenantScopedTables[] = $tbl;
            }
        } catch (Throwable $e) {}
    }

    // 3. Fetch active tenants to process each tenant independently
    $tenants = [];
    try {
        $stT = $pdo->query("SELECT id, company_name, subdomain FROM tenants WHERE status IS NULL OR LOWER(status) NOT IN ('deleted','suspended') ORDER BY id ASC");
        $tenants = $stT ? $stT->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) {}

    $results = [];
    foreach ($tenants as $tenant) {
        $tid = (int)($tenant['id'] ?? 0);
        if ($tid <= 0) continue;

        $tenantName = trim((string)($tenant['company_name'] ?? ('Tenant #' . $tid)));
        $sqlFile = $backupDir . "tenant_{$tid}_backup_{$dateStr}.sql";
        $zipFile = $backupDir . "tenant_{$tid}_backup_{$dateStr}.zip";

        $sql = "-- MAGAIES Isolated Tenant Backup\n";
        $sql .= "-- Tenant ID: {$tid} ({$tenantName})\n";
        $sql .= "-- Date: " . date('Y-m-d H:i:s') . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        $rowTotal = 0;
        foreach ($tenantScopedTables as $table) {
            try {
                $stmtData = $pdo->prepare("SELECT * FROM `{$table}` WHERE tenant_id = ?");
                $stmtData->execute([$tid]);
                $rows = $stmtData->fetchAll(PDO::FETCH_ASSOC);
                if (empty($rows)) continue;

                $sql .= "-- Dumping tenant {$tid} data for `{$table}` (" . count($rows) . " rows)\n";
                foreach ($rows as $row) {
                    // Redact live auth tokens & SMTP credentials defensively
                    if ($table === 'users') {
                        if (array_key_exists('token', $row)) $row['token'] = null;
                    }
                    $cols = array_map(function($c) { return "`{$c}`"; }, array_keys($row));
                    $vals = [];
                    foreach ($row as $val) {
                        $vals[] = ($val === null) ? 'NULL' : $pdo->quote((string)$val);
                    }
                    $sql .= "INSERT INTO `{$table}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
                    $rowTotal++;
                }
                $sql .= "\n";
            } catch (Throwable $eTbl) {}
        }

        // Also dump ONLY this tenant's scoped global_settings rows (excluding SMTP secrets)
        try {
            $stGs = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE (setting_key LIKE ? OR setting_key = ?) AND setting_key NOT LIKE '%smtp%'");
            $stGs->execute(["tenant_{$tid}_%", "tenant_rate_{$tid}"]);
            $gsRows = $stGs->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($gsRows)) {
                $sql .= "-- Tenant {$tid} scoped settings\n";
                foreach ($gsRows as $gr) {
                    $kQ = $pdo->quote((string)$gr['setting_key']);
                    $vQ = ($gr['setting_value'] === null) ? 'NULL' : $pdo->quote((string)$gr['setting_value']);
                    $sql .= "INSERT INTO `global_settings` (`setting_key`, `setting_value`) VALUES ({$kQ}, {$vQ}) ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);\n";
                }
                $sql .= "\n";
            }
        } catch (Throwable $eGs) {}

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        file_put_contents($sqlFile, $sql);

        $finalAttachment = $sqlFile;
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($zipFile, ZipArchive::CREATE) === true) {
                $zip->addFile($sqlFile, basename($sqlFile));
                $zip->close();
                $finalAttachment = $zipFile;
                if (file_exists($sqlFile)) {
                    @unlink($sqlFile);
                }
            }
        }

        $tenantStatus = [
            'tenant_id' => $tid,
            'file' => basename($finalAttachment),
            'rows' => $rowTotal,
            'emailed' => false
        ];

        // 4. Read strictly isolated tenant backup email & SMTP config (NEVER send to global backup_email)
        try {
            $tBkpKey = "tenant_{$tid}_backup_email";
            $tSmtpKey = "tenant_{$tid}_smtp_config_json";
            $stCfg = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?)");
            $stCfg->execute([$tBkpKey, $tSmtpKey]);
            $cfgRows = $stCfg->fetchAll(PDO::FETCH_KEY_PAIR);

            $smtpCfg = !empty($cfgRows[$tSmtpKey]) ? (json_decode((string)$cfgRows[$tSmtpKey], true) ?: []) : [];
            $backupEmail = trim((string)($cfgRows[$tBkpKey] ?? ($smtpCfg['backup_email'] ?? '')), "\"' ");
            $smtpServer = trim((string)($smtpCfg['smtp_server'] ?? ''));
            $smtpUser = trim((string)($smtpCfg['smtp_user'] ?? ''));
            $smtpPass = (string)($smtpCfg['smtp_pass'] ?? '');
            $smtpPort = (int)($smtpCfg['smtp_port'] ?? 465);

            if ($backupEmail !== '' && filter_var($backupEmail, FILTER_VALIDATE_EMAIL) && $smtpServer !== '' && $smtpUser !== '') {
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = $smtpServer;
                    $mail->SMTPAuth   = true;
                    $mail->Username   = $smtpUser;
                    $mail->Password   = $smtpPass;
                    $mail->SMTPSecure = ($smtpPort === 465) ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = $smtpPort ?: 465;
                    $mail->CharSet    = 'UTF-8';

                    $mail->setFrom($smtpUser, 'AL-SAYTARA Backup System');
                    $mail->addAddress($backupEmail);
                    $mail->isHTML(true);
                    $mail->Subject = "النسخة الاحتياطية اليومية المعزولة - {$tenantName}";
                    $mail->Body    = "مرفق النسخة الاحتياطية المعزولة الخاصة بشركة <b>" . htmlspecialchars($tenantName, ENT_QUOTES, 'UTF-8') . "</b> لتاريخ: " . date('Y-m-d');
                    $mail->addAttachment($finalAttachment, basename($finalAttachment));
                    $mail->send();
                    $tenantStatus['emailed'] = true;
                    $tenantStatus['email_to'] = $backupEmail;
                } catch (PHPMailerException $eMail) {
                    $tenantStatus['email_error'] = $mail->ErrorInfo;
                }
            }
        } catch (Throwable $eSend) {}

        $results[] = $tenantStatus;
    }

    // 5. Delete old backups (older than 7 days)
    $files = array_merge(glob($backupDir . '*.zip') ?: [], glob($backupDir . '*.sql') ?: []);
    $now = time();
    $deletedCount = 0;
    foreach ($files as $file) {
        if (is_file($file) && ($now - filemtime($file) >= 60 * 60 * 24 * 7)) {
            @unlink($file);
            $deletedCount++;
        }
    }

    echo json_encode([
        'success' => true,
        'tenants_backed_up' => count($results),
        'deleted_old_files' => $deletedCount,
        'results' => $results
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
