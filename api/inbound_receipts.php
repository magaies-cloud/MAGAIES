<?php
// =============================================================
// MAGAIEES ERP 2026 - Inbound Bank Receipts & Reconciliation API
// منظومة استقبال وفحص إشعارات بنكك والتحصيلات المصرفية الواردة
// =============================================================
@ini_set('display_errors', '0');
require_once __DIR__ . '/inbound/governance_core.php';
if (!defined('INBOUND_RECEIPTS_LIB_ONLY')) {
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../db_bridge.php';

if (!function_exists('normalizePhoneNumber')) {
    function normalizePhoneNumber($phone) {
        $raw = trim((string)$phone);
        if ($raw === '') return '';
        if (stripos($raw, '@lid') !== false) return $raw;
        $digits = preg_replace('/\D+/', '', function_exists('normalizeInboundDigits') ? normalizeInboundDigits($raw) : $raw);
        if ($digits === '') return '';
        if (strpos($digits, '00') === 0) $digits = substr($digits, 2);
        if (strlen($digits) === 10 && $digits[0] === '0' && ($digits[1] === '9' || $digits[1] === '1')) {
            $digits = '249' . substr($digits, 1);
        } elseif (strlen($digits) === 9 && ($digits[0] === '9' || $digits[0] === '1')) {
            $digits = '249' . $digits;
        }
        return $digits;
    }
}

$pdo = getDBConnection();
if (!$pdo) {
    echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات']);
    exit;
}
ensureInboundGovernanceTables($pdo);

// 1. Read Request & Parse Payload
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$jsonData = null;

if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $parsed = json_decode($rawInput, true);
        if (is_array($parsed)) {
            $jsonData = $parsed;
            if (empty($action) && isset($jsonData['action'])) {
                $action = $jsonData['action'];
            }
        }
    }
}

global $GLOBAL_TENANT_ID;
$__resolvedAuthTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonData) : 0;
$__remoteAddrInb = (string)($_SERVER['REMOTE_ADDR'] ?? '');
$__isLoopbackInb = in_array($__remoteAddrInb, ['127.0.0.1', '::1'], true);
$__internalSecretInb = defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'SUPER_ADMIN_SECRET_2026');
$__hdrSyncSecret = (string)($_SERVER['HTTP_X_LOCAL_SYNC_SECRET'] ?? '');
$__hasValidInternalSecret = ($__hdrSyncSecret !== '' && hash_equals((string)$__internalSecretInb, $__hdrSyncSecret))
    || ($__isLoopbackInb && $__hdrSyncSecret !== '' && hash_equals('SUPER_ADMIN_SECRET_2026', $__hdrSyncSecret));
$__explicitReqTid = (PHP_SAPI === 'cli' || $__hasValidInternalSecret)
    ? (!empty($_GET['tenant_id']) ? (int)$_GET['tenant_id']
        : (!empty($_POST['tenant_id']) ? (int)$_POST['tenant_id']
        : (!empty($jsonData['tenant_id']) ? (int)$jsonData['tenant_id'] : 0)))
    : 0;
if ($__resolvedAuthTid > 0) {
    $activeTenantId = (string)$__resolvedAuthTid;
} elseif ($__explicitReqTid > 0) {
    $activeTenantId = (string)$__explicitReqTid;
} elseif (PHP_SAPI === 'cli' && !empty($GLOBAL_TENANT_ID) && is_numeric($GLOBAL_TENANT_ID) && (int)$GLOBAL_TENANT_ID > 0) {
    $activeTenantId = (string)(int)$GLOBAL_TENANT_ID;
} else {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized: Tenant context required'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (session_status() === PHP_SESSION_ACTIVE) {
    @session_write_close();
}

// 2. Ensure Table Exists (Cached via stamp file to avoid DDL lock on every poll)
$__inbStamp = sys_get_temp_dir() . '/magaies_inb_table_v5.stamp';
if (!file_exists($__inbStamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS inbound_bank_receipts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id VARCHAR(50) NOT NULL DEFAULT '12',
            customer_id VARCHAR(50) NULL,
            customer_name VARCHAR(255) NOT NULL,
            customer_phone VARCHAR(50) NULL,
            sender_phone VARCHAR(50) NULL,
            delegate_label VARCHAR(120) NULL,
            receipt_image VARCHAR(500) NULL,
            bank_name VARCHAR(255) DEFAULT 'بنك الخرطوم (بنكك)',
            bank_code VARCHAR(100) DEFAULT '170',
            transfer_no VARCHAR(100) NULL,
            receipt_date VARCHAR(30) NULL,
            amount DECIMAL(15,2) DEFAULT 0.00,
            currency VARCHAR(10) DEFAULT 'SDG',
            status ENUM('pending', 'verified', 'duplicate_rejected', 'reconciled', 'rejected') DEFAULT 'pending',
            issue_reason VARCHAR(255) NULL,
            voucher_no VARCHAR(50) NULL,
            source VARCHAR(50) DEFAULT 'whatsapp',
            direction ENUM('inbound', 'outbound') DEFAULT 'inbound',
            wa_slot TINYINT DEFAULT 1,
            notes TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_tenant (tenant_id),
            INDEX idx_status (status),
            INDEX idx_transfer_no (transfer_no)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        try { $pdo->exec("ALTER TABLE inbound_bank_receipts ADD COLUMN receipt_date VARCHAR(30) NULL AFTER transfer_no"); } catch (Exception $eCol) {}
        try { $pdo->exec("ALTER TABLE inbound_bank_receipts MODIFY COLUMN receipt_date VARCHAR(30) NULL"); } catch (Exception $eCol) {}
        try { $pdo->exec("ALTER TABLE inbound_bank_receipts MODIFY COLUMN bank_code VARCHAR(100) DEFAULT '170', MODIFY COLUMN bank_name VARCHAR(255) DEFAULT 'بنك الخرطوم (بنكك)'"); } catch (Exception $eCol2) {}
        try { $pdo->exec("ALTER TABLE inbound_bank_receipts MODIFY COLUMN status ENUM('pending', 'verified', 'duplicate_rejected', 'reconciled', 'rejected') DEFAULT 'pending'"); } catch (Exception $eCol3) {}
        try { $pdo->exec("ALTER TABLE inbound_bank_receipts ADD COLUMN direction ENUM('inbound', 'outbound') DEFAULT 'inbound' AFTER source"); } catch (Exception $eCol4) {}
        try { $pdo->exec("ALTER TABLE inbound_bank_receipts ADD COLUMN wa_slot TINYINT DEFAULT 1 AFTER direction"); } catch (Exception $eCol5) {}
        try { $pdo->exec("ALTER TABLE inbound_bank_receipts ADD COLUMN sender_phone VARCHAR(50) NULL AFTER customer_phone"); } catch (Exception $eCol6) {}
        try { $pdo->exec("ALTER TABLE inbound_bank_receipts ADD COLUMN delegate_label VARCHAR(120) NULL AFTER sender_phone"); } catch (Exception $eCol7) {}
        // ONLY purge non-financial personal/greeting photos for the active tenant; ALWAYS preserve real bank receipts
        try { $pdo->prepare("DELETE FROM inbound_bank_receipts WHERE tenant_id = ? AND issue_reason = 'non_financial_image'")->execute([$activeTenantId]); } catch (Exception $eDel) {}
        @file_put_contents($__inbStamp, (string)time());
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Ensure uploads directory exists
$uploadDir = __DIR__ . '/../uploads/receipts_inbox/' . $activeTenantId . '/';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}
if (function_exists('mgMaybeDrainWhatsAppOutboxAsync')) {
    mgMaybeDrainWhatsAppOutboxAsync($pdo, (int)$activeTenantId, 60);
}
} // end !INBOUND_RECEIPTS_LIB_ONLY bootstrap

function isLocalInboundLaptopEnv() {
    if (!stristr(PHP_OS, 'WIN')) {
        return false;
    }
    $host = strtolower($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
    if (strpos($host, 'elsajana.com') !== false) {
        return false;
    }
    return true;
}

// 🛡️ SOVEREIGN SANDBOX ISOLATION: Local XAMPP never mirrors to live cloud unless explicitly enabled via env
if (!defined('INBOUND_RECEIPTS_LIB_ONLY') && getenv('MAGAIEES_ALLOW_LOCAL_CLOUD_MIRROR') === '1' && (int)$activeTenantId === 12 && isLocalInboundLaptopEnv() && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && empty($_SERVER['HTTP_X_FORWARDED_FROM_LOCAL'])) {
    $__cloudSyncActions = [
        'upload', 'save_inbound', 'assign_customer_by_code', 'assign_batch_by_code',
        'post_to_accounts', 'reconcile_receipt', 'approve_batch', 'change_target_bank', 'bulk_change_target_bank', 'unpost_to_pending',
        'update_status', 'update_receipt', 'dismiss', 'delete', 'save_statement_policy',
        'update_customer_statement_settings', 'save_customer_pin', 'assign_customer'
    ];
    if (in_array($action, $__cloudSyncActions, true)) {
        $__rawInbBody = file_get_contents('php://input');
        register_shutdown_function(function() use ($action, $activeTenantId, $__rawInbBody) {
            try {
                if (function_exists('finishClientResponseEarly')) {
                    finishClientResponseEarly();
                } elseif (function_exists('fastcgi_finish_request')) {
                    @fastcgi_finish_request();
                }
                $qs = $_SERVER['QUERY_STRING'] ?? '';
                if (strpos($qs, 'action=') === false) {
                    $qs = ($qs ? $qs . '&' : '') . 'action=' . urlencode($action);
                }
                if (strpos($qs, 'tenant_id=') === false) {
                    $qs = ($qs ? $qs . '&' : '') . 'tenant_id=' . (int)$activeTenantId;
                }
                $cloudUrl = 'https://elsajana.com/api/inbound_receipts.php?' . $qs;
                $ch = curl_init($cloudUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                $syncSec = defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'SUPER_ADMIN_SECRET_2026');
                if (!empty($_POST)) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($_POST));
                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Forwarded-From-Local: 1', 'X-Local-Sync-Secret: ' . $syncSec]);
                } else {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $__rawInbBody ?: json_encode($GLOBALS['jsonData'] ?? [], JSON_UNESCAPED_UNICODE));
                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'X-Forwarded-From-Local: 1', 'X-Local-Sync-Secret: ' . $syncSec]);
                }
                curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
                curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_exec($ch);
                curl_close($ch);
            } catch (Throwable $e) {}
        });
    }
}

/**
 * Pulls new or updated inbound Bankak receipts from the 24/7 Cloud Server (https://elsajana.com)
 * into the Local Laptop's MySQL database and posts any verified receipts to local accounts.
 */
function syncInboundReceiptsFromCloud($pdo, $activeTenantId, $uploadDir) {
    if (getenv('MAGAIEES_ALLOW_LOCAL_CLOUD_MIRROR') !== '1' || (int)$activeTenantId !== 12 || !isLocalInboundLaptopEnv() || !empty($_GET['no_cloud_pull'])) {
        return;
    }
    // Throttle cloud polling to once every 8 seconds so local UI stays ultra-fast
    $stampFile = sys_get_temp_dir() . '/magaies_cloud_inb_pull_' . (int)$activeTenantId . '.stamp';
    if (empty($_GET['force_cloud_pull']) && file_exists($stampFile) && (time() - @filemtime($stampFile)) < 8) {
        return;
    }
    @file_put_contents($stampFile, (string)time());

    try {
        $cloudUrl = 'https://elsajana.com/api/inbound_receipts.php?action=list&tenant_id=' . (int)$activeTenantId . '&no_cloud_pull=1';
        $syncSec = defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'SUPER_ADMIN_SECRET_2026');
        $ch = curl_init($cloudUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Local-Sync-Secret: ' . $syncSec]);
        curl_setopt($ch, CURLOPT_ENCODING, '');
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || empty($resp)) return;
        $cloudPayload = json_decode($resp, true);
        if (empty($cloudPayload['success']) || empty($cloudPayload['data']) || !is_array($cloudPayload['data'])) return;

        // Load existing local receipts for fast deduplication
        $locStmt = $pdo->prepare("SELECT id, customer_id, customer_name, transfer_no, receipt_image, voucher_no, status, issue_reason, amount FROM inbound_bank_receipts WHERE tenant_id = ? ORDER BY id ASC");
        $locStmt->execute([$activeTenantId]);
        $localRows = $locStmt->fetchAll(PDO::FETCH_ASSOC);

        $localActiveVouchers = [];
        try {
            $avStmt = $pdo->prepare("SELECT frontend_id, receipt_no, is_deleted, data FROM receipts WHERE tenant_id = ?");
            $avStmt->execute([$activeTenantId]);
            while ($avr = $avStmt->fetch(PDO::FETCH_ASSOC)) {
                $avd = json_decode($avr['data'] ?? '', true);
                if (!empty($avr['is_deleted']) || !empty($avd['deleted'])) continue;
                if (!empty($avr['frontend_id'])) $localActiveVouchers[(string)$avr['frontend_id']] = true;
                if (!empty($avr['receipt_no'])) $localActiveVouchers[(string)$avr['receipt_no']] = true;
                if (!empty($avd['id'])) $localActiveVouchers[(string)$avd['id']] = true;
                if (!empty($avd['voucherNo'])) $localActiveVouchers[(string)$avd['voucherNo']] = true;
            }
        } catch (Throwable $eAv) {}

        $byTransfer = [];
        $byImage = [];
        $byVoucher = [];
        foreach ($localRows as $lr) {
            $tClean = preg_replace('/\D/', '', (string)($lr['transfer_no'] ?? ''));
            if (strlen($tClean) >= 7) { $byTransfer[$tClean] = $lr; $byTransfer[substr($tClean, -7)] = $lr; }
            $imgBase = basename((string)($lr['receipt_image'] ?? ''));
            if ($imgBase !== '') $byImage[$imgBase] = $lr;
            $vNo = trim((string)($lr['voucher_no'] ?? ''));
            if ($vNo !== '') $byVoucher[$vNo] = $lr;
        }

        try { $pdo->exec("CREATE TABLE IF NOT EXISTS inbound_deleted_refs (ref_key VARCHAR(180) PRIMARY KEY, deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); } catch (Exception $eTmb) {}
        $deletedTombstones = [];
        try {
            foreach ($pdo->query("SELECT ref_key FROM inbound_deleted_refs")->fetchAll(PDO::FETCH_COLUMN) as $rk) {
                $deletedTombstones[(string)$rk] = true;
            }
        } catch (Exception $eTmb2) {}

        $pendingOcrIds = [];
        $pendingPostQueue = [];
        $cloudIdByLocalId = [];
        $pushVerifiedToCloudQueue = [];

        // Process oldest first so vouchers are created in chronological order
        $cloudReceipts = array_reverse($cloudPayload['data']);
        foreach ($cloudReceipts as $cRow) {
            $cTransferClean = preg_replace('/\D/', '', (string)($cRow['transfer_no'] ?? ''));
            $cImgRel = trim((string)($cRow['receipt_image'] ?? ''));
            $cImgBase = basename($cImgRel);
            $cVoucherNo = trim((string)($cRow['voucher_no'] ?? ''));
            $cStatus = (string)($cRow['status'] ?? 'pending');
            $cIssue = $cRow['issue_reason'] ?? null;

            if (($cTransferClean !== '' && isset($deletedTombstones['ref:' . $cTransferClean]))
                || ($cImgBase !== '' && isset($deletedTombstones['img:' . $cImgBase]))
                || ($cVoucherNo !== '' && isset($deletedTombstones['v:' . $cVoucherNo]))) {
                continue;
            }

            $matchedLocal = null;
            if (strlen($cTransferClean) >= 7 && (isset($byTransfer[$cTransferClean]) || isset($byTransfer[substr($cTransferClean, -7)]))) {
                $matchedLocal = $byTransfer[$cTransferClean] ?? $byTransfer[substr($cTransferClean, -7)];
            } elseif ($cVoucherNo !== '' && isset($byVoucher[$cVoucherNo])) {
                $matchedLocal = $byVoucher[$cVoucherNo];
            } elseif ($cImgBase !== '' && isset($byImage[$cImgBase])) {
                $matchedLocal = $byImage[$cImgBase];
            }

            if ($cStatus === 'duplicate_rejected' || in_array($cIssue, ['non_financial_image', 'cropped_missing_ref', 'zero_amount', 'invalid_transfer_no_under_6_digits'], true) || (float)($cRow['amount'] ?? 0) <= 0 || strlen($cTransferClean) < 7) {
                continue;
            }
            if (!$matchedLocal) {
                // Ensure receipt image is downloaded locally for new receipts
                if ($cImgRel !== '' && $cImgBase !== '') {
                    $localImgPath = $uploadDir . $cImgBase;
                    if (!file_exists($localImgPath)) {
                        $imgUrl = 'https://elsajana.com/' . ltrim($cImgRel, '/');
                        $chImg = curl_init($imgUrl);
                        curl_setopt($chImg, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($chImg, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
                        curl_setopt($chImg, CURLOPT_CONNECTTIMEOUT, 2);
                        curl_setopt($chImg, CURLOPT_TIMEOUT, 4);
                        curl_setopt($chImg, CURLOPT_SSL_VERIFYPEER, false);
                        curl_setopt($chImg, CURLOPT_SSL_VERIFYHOST, false);
                        $imgBytes = curl_exec($chImg);
                        $imgCode = (int)curl_getinfo($chImg, CURLINFO_HTTP_CODE);
                        curl_close($chImg);
                        if ($imgCode === 200 && !empty($imgBytes)) {
                            @file_put_contents($localImgPath, $imgBytes);
                        }
                    }
                }

                $ins = $pdo->prepare("INSERT INTO inbound_bank_receipts 
                    (tenant_id, customer_id, customer_name, customer_phone, receipt_image, bank_name, bank_code, transfer_no, amount, currency, status, issue_reason, voucher_no, receipt_date, source, notes, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $cRecDt = trim((string)($cRow['receipt_date'] ?? ''));
                if ($cRecDt === '' && !empty($cRow['notes']) && preg_match('/\b(20\d{2}[-\/]\d{2}[-\/]\d{2})\b/', (string)$cRow['notes'], $mCdt)) {
                    $cRecDt = str_replace('/', '-', $mCdt[1]);
                }
                $ins->execute([
                    $activeTenantId,
                    $cRow['customer_id'] ?? null,
                    $cRow['customer_name'] ?? 'عميل واتساب',
                    $cRow['customer_phone'] ?? null,
                    $cImgRel,
                    $cRow['bank_name'] ?? 'بنك الخرطوم (بنكك)',
                    $cRow['bank_code'] ?? '170',
                    $cRow['transfer_no'] ?? null,
                    (float)($cRow['amount'] ?? 0),
                    $cRow['currency'] ?? 'SDG',
                    $cStatus,
                    $cIssue,
                    $cVoucherNo ?: null,
                    $cRecDt ?: null,
                    $cRow['source'] ?? 'whatsapp',
                    $cRow['notes'] ?? null,
                    $cRow['created_at'] ?? date('Y-m-d H:i:s')
                ]);
                $newLocalId = (int)$pdo->lastInsertId();
                if ($newLocalId > 0 && strlen($cTransferClean) >= 7) {
                    $byTransfer[$cTransferClean] = ['id' => $newLocalId, 'transfer_no' => $cRow['transfer_no'] ?? '', 'status' => $cStatus, 'voucher_no' => $cVoucherNo, 'bank_code' => $cRow['bank_code'] ?? '', 'bank_name' => $cRow['bank_name'] ?? ''];
                }
                if ($newLocalId > 0 && !empty($cRow['id'])) {
                    $cloudIdByLocalId[$newLocalId] = (int)$cRow['id'];
                }
                if ($newLocalId > 0 && $cStatus !== 'duplicate_rejected') {
                    if (((float)($cRow['amount'] ?? 0) <= 0 || strlen($cTransferClean) < 7) && $cImgRel !== '') {
                        $pendingOcrIds[] = $newLocalId;
                    } elseif (($cStatus === 'verified' || $cStatus === 'reconciled') && (float)($cRow['amount'] ?? 0) > 0 && strlen($cTransferClean) >= 7) {
                        $pendingPostQueue[] = [
                            'id' => $newLocalId,
                            'force_post' => true,
                            'bank_code' => (string)($cRow['bank_code'] ?? ''),
                            'bank_name' => (string)($cRow['bank_name'] ?? '')
                        ];
                    }
                }
            } else {
                // If local row was still pending while cloud row got verified/posted, upgrade local row and post to local accounts
                $locId = (int)$matchedLocal['id'];
                if (!empty($cRow['id'])) {
                    $cloudIdByLocalId[$locId] = (int)$cRow['id'];
                }
                $locStatus = (string)($matchedLocal['status'] ?? 'pending');
                $locAmt = (float)($matchedLocal['amount'] ?? 0);
                $locTrClean = preg_replace('/\D/', '', (string)($matchedLocal['transfer_no'] ?? ''));
                $locVoucherNo = trim((string)($matchedLocal['voucher_no'] ?? ''));
                $hasValidLocalVoucher = ($locVoucherNo !== '' && isset($localActiveVouchers[$locVoucherNo]));
                $needsLocalRepost = (!$hasValidLocalVoucher);
                $locIssue = (string)($matchedLocal['issue_reason'] ?? '');
                $isManualHold = in_array($locIssue, ['manual_edit_pending', 'awaiting_posting_approval'], true);
                if (!$isManualHold && ($locStatus === 'pending' || $needsLocalRepost) && ($cStatus === 'verified' || $cStatus === 'reconciled')) {
                    $keepLocBank = (!empty($matchedLocal['bank_code']) && $matchedLocal['bank_code'] !== '170');
                    $effBankCode = $keepLocBank ? (string)$matchedLocal['bank_code'] : (string)($cRow['bank_code'] ?? '');
                    $effBankName = $keepLocBank ? (string)($matchedLocal['bank_name'] ?? '') : (string)($cRow['bank_name'] ?? '');
                    $upd = $pdo->prepare("UPDATE inbound_bank_receipts SET customer_id = COALESCE(NULLIF(?, ''), customer_id), customer_name = COALESCE(NULLIF(?, ''), customer_name), bank_name = IF(bank_code IS NOT NULL AND bank_code != '' AND bank_code != '170', bank_name, COALESCE(NULLIF(?, ''), bank_name)), bank_code = IF(bank_code IS NOT NULL AND bank_code != '' AND bank_code != '170', bank_code, COALESCE(NULLIF(?, ''), bank_code)), transfer_no = COALESCE(NULLIF(?, ''), transfer_no), amount = IF(? > 0, ?, amount), voucher_no = COALESCE(NULLIF(?, ''), voucher_no), status = ?, issue_reason = ?, notes = COALESCE(NULLIF(?, ''), notes) WHERE id = ?");
                    $amtVal = (float)($cRow['amount'] ?? 0);
                    $upd->execute([
                        (string)($cRow['customer_id'] ?? ''),
                        (string)($cRow['customer_name'] ?? ''),
                        (string)($cRow['bank_name'] ?? ''),
                        (string)($cRow['bank_code'] ?? ''),
                        (string)($cRow['transfer_no'] ?? ''),
                        $amtVal,
                        $amtVal,
                        $cVoucherNo,
                        $cStatus,
                        $cIssue,
                        (string)($cRow['notes'] ?? ''),
                        $locId
                    ]);
                    $pendingPostQueue[] = [
                        'id' => $locId,
                        'force_post' => true,
                        'bank_code' => $effBankCode,
                        'bank_name' => $effBankName
                    ];
                } elseif ($locStatus === 'pending' && ($locAmt <= 0 || strlen($locTrClean) < 7) && !empty($matchedLocal['receipt_image']) && empty($matchedLocal['issue_reason'])) {
                    $pendingOcrIds[] = $locId;
                } elseif (($locStatus === 'verified' || $locStatus === 'reconciled') && $locAmt > 0 && strlen($locTrClean) >= 7 && $cStatus === 'pending' && (float)($cRow['amount'] ?? 0) <= 0 && !empty($cRow['id'])) {
                    // Local already verified & posted this receipt while Cloud was still pending: push verification back to Cloud!
                    $pushVerifiedToCloudQueue[] = [
                        'cloud_id' => (int)$cRow['id'],
                        'voucher_no' => (string)($matchedLocal['voucher_no'] ?? ''),
                        'amount' => $locAmt,
                        'transfer_no' => (string)($matchedLocal['transfer_no'] ?? $locTrClean),
                        'customer_id' => (string)($matchedLocal['customer_id'] ?? ''),
                        'customer_name' => (string)($matchedLocal['customer_name'] ?? '')
                    ];
                }
            }
        }

        foreach ($pendingPostQueue as $pq) {
            postInboundReceiptToAccounts($pdo, (int)$pq['id'], [
                'force_post' => (bool)$pq['force_post'],
                'target_bank_id' => $pq['bank_code'],
                'target_bank_name' => $pq['bank_name'],
                'suppress_whatsapp_notify' => true
            ]);
        }

        // Scan newest unscanned receipts first (up to 25 per sync cycle for ultra-fast burst delivery)
        if (!empty($pendingOcrIds)) {
            $newestOcrIds = array_slice(array_reverse(array_unique($pendingOcrIds)), 0, 25);
            foreach ($newestOcrIds as $ocrId) {
                $ocrOut = performBackendReceiptOCR($pdo, (int)$ocrId, false);
                if (!empty($ocrOut['success']) && !empty($ocrOut['data']) && ($ocrOut['data']['status'] ?? '') === 'verified' && (float)($ocrOut['data']['amount'] ?? 0) > 0 && !empty($cloudIdByLocalId[(int)$ocrId])) {
                    $pushVerifiedToCloudQueue[] = [
                        'cloud_id' => (int)$cloudIdByLocalId[(int)$ocrId],
                        'voucher_no' => (string)($ocrOut['data']['voucher_no'] ?? ''),
                        'amount' => (float)$ocrOut['data']['amount'],
                        'transfer_no' => (string)($ocrOut['data']['transfer_no'] ?? ''),
                        'customer_id' => (string)($ocrOut['data']['customer_id'] ?? ''),
                        'customer_name' => (string)($ocrOut['data']['customer_name'] ?? '')
                    ];
                }
            }
        }

        // Push any locally verified receipts back to Cloud so Cloud balance & WhatsApp statements stay 100% synchronized
        if (!empty($pushVerifiedToCloudQueue)) {
            foreach (array_slice($pushVerifiedToCloudQueue, 0, 4) as $pv) {
                $chPush = @curl_init('https://elsajana.com/api/inbound_receipts.php?action=post_to_accounts&tenant_id=' . (int)$activeTenantId . '&no_cloud_pull=1');
                if ($chPush) {
                    curl_setopt_array($chPush, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_POST => true,
                        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Local-Sync-Secret: ' . $syncSec],
                        CURLOPT_POSTFIELDS => json_encode([
                            'action' => 'post_to_accounts',
                            'tenant_id' => (int)$activeTenantId,
                            'id' => $pv['cloud_id'],
                            'voucher_no' => $pv['voucher_no'],
                            'amount' => $pv['amount'],
                            'transfer_no' => $pv['transfer_no'],
                            'customer_id' => $pv['customer_id'],
                            'customer_name' => $pv['customer_name'],
                            'suppress_whatsapp_notify' => true
                        ]),
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                        CURLOPT_CONNECTTIMEOUT => 2,
                        CURLOPT_TIMEOUT => 5,
                        CURLOPT_SSL_VERIFYPEER => false,
                        CURLOPT_SSL_VERIFYHOST => false
                    ]);
                    @curl_exec($chPush);
                    @curl_close($chPush);
                }
            }
        }
    } catch (Throwable $e) {
        error_log('Cloud inbound receipt sync notice: ' . $e->getMessage());
    }
}

// 3. Dispatch Handlers
if (!defined('INBOUND_RECEIPTS_LIB_ONLY')) {
switch ($action) {
    case 'list':
    case 'get_inbound_receipts':
        try {
            if (!empty($_GET['force_cloud_pull']) && isLocalInboundLaptopEnv()) {
                syncInboundReceiptsFromCloud($pdo, $activeTenantId, $uploadDir);
            }
            $filterStatus = $_GET['status'] ?? '';
            $sql = "SELECT * FROM inbound_bank_receipts WHERE tenant_id = ?";
            $params = [$activeTenantId];
            if (!empty($filterStatus)) {
                if ($filterStatus === 'verified') {
                    $sql .= " AND status IN ('verified', 'reconciled')";
                } elseif ($filterStatus === 'awaiting_approval') {
                    $sql .= " AND status = 'pending' AND issue_reason IN ('awaiting_posting_approval', 'manual_edit_pending')";
                } else {
                    $sql .= " AND status = ?";
                    $params[] = $filterStatus;
                }
            }
            $sql .= " ORDER BY created_at DESC LIMIT 120";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Compute statistics
            $statsStmt = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM inbound_bank_receipts WHERE tenant_id = ? GROUP BY status");
            $statsStmt->execute([$activeTenantId]);
            $statsRaw = $statsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

            $awaitStmt = $pdo->prepare("SELECT COUNT(*) FROM inbound_bank_receipts WHERE tenant_id = ? AND status = 'pending' AND issue_reason IN ('awaiting_posting_approval', 'manual_edit_pending')");
            $awaitStmt->execute([$activeTenantId]);
            $awaitingApprovalCount = (int)$awaitStmt->fetchColumn();

            $verifiedTotal = (int)($statsRaw['verified'] ?? 0) + (int)($statsRaw['reconciled'] ?? 0);
            $stats = [
                'total' => array_sum($statsRaw),
                'verified' => $verifiedTotal,
                'duplicate_rejected' => (int)($statsRaw['duplicate_rejected'] ?? 0),
                'pending' => (int)($statsRaw['pending'] ?? 0),
                'awaiting_approval' => $awaitingApprovalCount,
                'reconciled' => (int)($statsRaw['reconciled'] ?? 0),
            ];

            // Fetch active banks for Target Bank Selector in UI
            $availableBanks = [];
            try {
                $bStmt = $pdo->prepare("SELECT id, data FROM banks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
                $bStmt->execute([$activeTenantId]);
                while ($bRow = $bStmt->fetch(PDO::FETCH_ASSOC)) {
                    $bObj = json_decode($bRow['data'] ?? '', true) ?: [];
                    if (!empty($bObj['deleted']) || !empty($bObj['isInactive'])) continue;
                    if (strtolower($bObj['type'] ?? 'bank') !== 'safe') {
                        $availableBanks[] = [
                            'id' => (string)($bObj['id'] ?? ('B-' . $bRow['id'])),
                            'name' => (string)($bObj['name'] ?? $bObj['bankName'] ?? 'بنك'),
                            'branch' => (string)($bObj['branch'] ?? ''),
                            'accountNo' => (string)($bObj['accountNo'] ?? $bObj['iban'] ?? '')
                        ];
                    }
                }
            } catch (Exception $e) {}

            $policy = loadWhatsAppStatementPolicy($pdo, $activeTenantId);
            if (empty($_GET['with_policy_media'])) {
                unset($policy['voucherLogoImage'], $policy['voucherStampImage'], $policy['companyLogo'], $policy['stampImage']);
            }

            $vNoStmt = $pdo->prepare("SELECT voucher_no FROM inbound_bank_receipts WHERE tenant_id = ? AND voucher_no IS NOT NULL AND voucher_no != ''");
            $vNoStmt->execute([$activeTenantId]);
            $activeVoucherNos = array_values(array_unique(array_filter($vNoStmt->fetchAll(PDO::FETCH_COLUMN))));

            $mStatsFile = $uploadDir . 'mirror_stats_' . intval($activeTenantId) . '.json';
            $mStatsData = is_file($mStatsFile) ? (json_decode((string)@file_get_contents($mStatsFile), true) ?: []) : [];
            $__listJson = json_encode([
                'success' => true,
                'data' => $rows,
                'stats' => $stats,
                'mirror_stats' => [
                    'received' => intval($mStatsData['received'] ?? 0),
                    'mirrored' => intval($mStatsData['mirrored'] ?? 0),
                    'updated_at' => (string)($mStatsData['updated_at'] ?? '')
                ],
                'banks' => $availableBanks,
                'policy' => $policy,
                'active_voucher_nos' => $activeVoucherNos,
                'tenant_id' => $activeTenantId
            ], JSON_UNESCAPED_UNICODE);
            if (!headers_sent()) {
                header('Content-Length: ' . strlen($__listJson));
                header('Connection: close');
            }
            echo $__listJson;

            // Pull new cloud receipts asynchronously in background after sending instant response to UI
            if (function_exists('finishClientResponseEarly')) {
                finishClientResponseEarly();
            }
            register_shutdown_function(function () use ($pdo, $activeTenantId, $uploadDir) {
                try {
                    syncInboundReceiptsFromCloud($pdo, $activeTenantId, $uploadDir);
                } catch (Throwable $e) {}
            });
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'get_manager_alerts':
        $cfgFile = $uploadDir . 'manager_alerts_' . intval($activeTenantId) . '.json';
        $defRecips = [];
        for ($i = 1; $i <= 28; $i++) {
            $defRecips[] = ['slot' => $i, 'role' => ($i <= 8 ? "مدير $i" : "موظف " . ($i - 8)), 'name' => '', 'phone' => ''];
        }
        $saved = is_file($cfgFile) ? json_decode(@file_get_contents($cfgFile), true) : null;
        if (!is_array($saved) && $pdo instanceof PDO) {
            try {
                $stM = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?) LIMIT 1");
                $stM->execute(['manager_alerts_' . intval($activeTenantId), 'erp_manager_alerts_' . intval($activeTenantId)]);
                $rawM = $stM->fetchColumn();
                if (is_string($rawM) && $rawM !== '') $saved = json_decode($rawM, true);
            } catch (Throwable $ignore) {}
        }
        if (!is_array($saved)) $saved = [];
        $recips = (!empty($saved['recipients']) && is_array($saved['recipients'])) ? $saved['recipients'] : [];
        $bySlot = [];
        foreach ($recips as $r) {
            $s = intval($r['slot'] ?? 0);
            if ($s >= 1 && $s <= 28) $bySlot[$s] = $r;
        }
        $mergedRecips = [];
        for ($i = 1; $i <= 28; $i++) {
            $r = $bySlot[$i] ?? [];
            $mergedRecips[] = [
                'slot' => $i,
                'role' => ($i <= 8 ? "مدير $i" : "موظف " . ($i - 8)),
                'name' => trim((string)($r['name'] ?? '')),
                'phone' => trim((string)($r['phone'] ?? ''))
            ];
        }
        echo json_encode([
            'success' => true,
            'tenant_id' => $activeTenantId,
            'recipients' => $mergedRecips,
            'alertMap' => (isset($saved['alertMap']) && is_array($saved['alertMap'])) ? $saved['alertMap'] : (object)[],
            'dailyReportTime' => $saved['dailyReportTime'] ?? '21:00',
            'opsAlertSchedule' => (isset($saved['opsAlertSchedule']) && is_array($saved['opsAlertSchedule'])) ? $saved['opsAlertSchedule'] : (object)[],
            'aiPatternGlobal' => !empty($saved['aiPatternGlobal']),
            'aiBankLockGlobal' => !empty($saved['aiBankLockGlobal']),
            'aiSupplierMatchGlobal' => isset($saved['aiSupplierMatchGlobal']) ? (bool)$saved['aiSupplierMatchGlobal'] : false,
            'waMirrorMatrix' => (isset($saved['waMirrorMatrix']) && is_array($saved['waMirrorMatrix'])) ? $saved['waMirrorMatrix'] : ['1'=>[2,3,4],'2'=>[1,3,4],'3'=>[1,2,4],'4'=>[1,2,3]],
            'waChannelPhones' => (isset($saved['waChannelPhones']) && is_array($saved['waChannelPhones'])) ? $saved['waChannelPhones'] : (object)[],
            'mirrorStats' => (function () use ($uploadDir, $activeTenantId) {
                $sf = $uploadDir . 'mirror_stats_' . intval($activeTenantId) . '.json';
                $sd = is_file($sf) ? (json_decode((string)@file_get_contents($sf), true) ?: []) : [];
                return ['received' => intval($sd['received'] ?? 0), 'mirrored' => intval($sd['mirrored'] ?? 0), 'updated_at' => (string)($sd['updated_at'] ?? '')];
            })()
        ]);
        break;

    case 'get_saytara_official_links':
        $defLinks = ['website' => '', 'facebook_page' => '', 'facebook_group' => '', 'youtube' => '', 'tiktok' => '', 'instagram' => '', 'whatsapp_direct' => '', 'whatsapp_group' => ''];
        $savedLinks = [];
        try {
            $stSl = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = 'saytara_official_links_v1' LIMIT 1");
            $stSl->execute();
            $rawSl = $stSl->fetchColumn();
            if (is_string($rawSl) && $rawSl !== '') $savedLinks = json_decode($rawSl, true) ?: [];
        } catch (Throwable $ignore) {}
        echo json_encode(['success' => true, 'data' => array_merge($defLinks, is_array($savedLinks) ? $savedLinks : [])], JSON_UNESCAPED_UNICODE);
        break;

    case 'save_saytara_official_links':
        $keysSl = ['website', 'facebook_page', 'facebook_group', 'youtube', 'tiktok', 'instagram', 'whatsapp_direct', 'whatsapp_group'];
        $cleanSl = [];
        $srcSl = is_array($jsonData['links'] ?? null) ? $jsonData['links'] : (is_array($jsonData) ? $jsonData : $_POST);
        foreach ($keysSl as $kSl) {
            $vSl = trim((string)($srcSl[$kSl] ?? ''));
            if ($vSl !== '' && $kSl === 'whatsapp_direct' && preg_match('/^\+?\d[\d\s-]{6,}$/', $vSl)) {
                $vSl = 'https://wa.me/' . preg_replace('/\D+/', '', $vSl);
            } elseif ($vSl !== '' && !preg_match('/^https?:\/\//i', $vSl)) {
                $vSl = 'https://' . $vSl;
            }
            $cleanSl[$kSl] = $vSl;
        }
        $encSl = json_encode($cleanSl, JSON_UNESCAPED_UNICODE);
        try {
            $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('saytara_official_links_v1', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
                ->execute([$encSl]);
        } catch (Throwable $eSl) {
            echo json_encode(['success' => false, 'error' => $eSl->getMessage()], JSON_UNESCAPED_UNICODE);
            break;
        }
        echo json_encode(['success' => true, 'data' => $cleanSl], JSON_UNESCAPED_UNICODE);
        break;

    case 'check_tenant_exists':
        $qTid = intval($jsonData['tenant_id'] ?? $_REQUEST['check_tid'] ?? $_REQUEST['tenant_id'] ?? 0);
        $tRow = null;
        if ($qTid > 0) {
            try {
                $stTe = $pdo->prepare("SELECT id, company_name, status FROM tenants WHERE id = ? LIMIT 1");
                $stTe->execute([$qTid]);
                $tRow = $stTe->fetch(PDO::FETCH_ASSOC) ?: null;
            } catch (Throwable $ignore) {}
        }
        echo json_encode([
            'success' => true,
            'tenant_id' => $qTid,
            'exists' => !empty($tRow),
            'company_name' => (string)($tRow['company_name'] ?? ''),
            'status' => (string)($tRow['status'] ?? '')
        ], JSON_UNESCAPED_UNICODE);
        break;

    case 'reset_mirror_stats':
        $msFile = $uploadDir . 'mirror_stats_' . intval($activeTenantId) . '.json';
        @file_put_contents($msFile, json_encode(['received' => 0, 'mirrored' => 0, 'updated_at' => date('c')], JSON_UNESCAPED_UNICODE));
        echo json_encode(['success' => true, 'mirror_stats' => ['received' => 0, 'mirrored' => 0]]);
        break;

    case 'save_manager_alerts':
        $cfgFile = $uploadDir . 'manager_alerts_' . intval($activeTenantId) . '.json';
        $existing = is_file($cfgFile) ? (json_decode(@file_get_contents($cfgFile), true) ?: []) : [];
        if (isset($jsonData['recipients']) && is_array($jsonData['recipients'])) $existing['recipients'] = $jsonData['recipients'];
        if (isset($jsonData['alertMap']) && is_array($jsonData['alertMap'])) {
            $existing['alertMap'] = empty($jsonData['alertMap']) ? [] : array_merge($existing['alertMap'] ?? [], $jsonData['alertMap']);
        }
        if (isset($jsonData['dailyReportTime'])) $existing['dailyReportTime'] = trim((string)$jsonData['dailyReportTime']);
        if (isset($jsonData['opsAlertSchedule']) && is_array($jsonData['opsAlertSchedule'])) {
            $existing['opsAlertSchedule'] = array_merge((is_array($existing['opsAlertSchedule'] ?? null) ? $existing['opsAlertSchedule'] : []), $jsonData['opsAlertSchedule']);
        }
        if (isset($jsonData['aiPatternGlobal'])) $existing['aiPatternGlobal'] = (bool)$jsonData['aiPatternGlobal'];
        if (isset($jsonData['aiBankLockGlobal'])) $existing['aiBankLockGlobal'] = (bool)$jsonData['aiBankLockGlobal'];
        if (isset($jsonData['aiSupplierMatchGlobal'])) $existing['aiSupplierMatchGlobal'] = (bool)$jsonData['aiSupplierMatchGlobal'];
        if (isset($jsonData['waMirrorMatrix']) && is_array($jsonData['waMirrorMatrix'])) $existing['waMirrorMatrix'] = $jsonData['waMirrorMatrix'];
        if (isset($jsonData['waChannelPhones']) && is_array($jsonData['waChannelPhones'])) {
            $cleanChPhones = [];
            foreach (['1','2','3','4'] as $sk) {
                $prevP = (isset($existing['waChannelPhones']['s' . $sk])) ? $existing['waChannelPhones']['s' . $sk] : (isset($existing['waChannelPhones'][$sk]) && count($existing['waChannelPhones']) <= 4 ? $existing['waChannelPhones'][$sk] : '');
                if ($prevP !== '') $cleanChPhones['s' . $sk] = preg_replace('/\D+/', '', (string)$prevP);
            }
            foreach ($jsonData['waChannelPhones'] as $rk => $rv) {
                $slotKey = preg_replace('/[^1-4]/', '', (string)$rk);
                $phDigits = preg_replace('/\D+/', '', (string)$rv);
                if ($slotKey !== '' && strlen($phDigits) >= 8) $cleanChPhones['s' . $slotKey] = $phDigits;
            }
            $existing['waChannelPhones'] = $cleanChPhones;
        }
        $existing['updated_at'] = date('c');
        $encodedCfg = json_encode($existing, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        @file_put_contents($cfgFile, $encodedCfg);
        try {
            $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
                ->execute(['manager_alerts_' . intval($activeTenantId), $encodedCfg]);
        } catch (Throwable $ignore) {}
        echo json_encode(['success' => true, 'data' => $existing]);
        break;

    case 'daily_exec_summary':
        $todayIso = date('Y-m-d');
        $stDay = $pdo->prepare("SELECT amount, status, voucher_no, customer_name, bank_name, receipt_date, created_at FROM inbound_bank_receipts WHERE tenant_id = ? AND (DATE(created_at) = ? OR LEFT(COALESCE(receipt_date,''),10) = ?) AND status <> 'duplicate_rejected' ORDER BY id DESC");
        $stDay->execute([$activeTenantId, $todayIso, $todayIso]);
        $dayRows = $stDay->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stPend = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(amount),0) AS tot FROM inbound_bank_receipts WHERE tenant_id = ? AND NOT (status IN ('verified','reconciled') AND voucher_no IS NOT NULL AND voucher_no <> '') AND status <> 'duplicate_rejected'");
        $stPend->execute([$activeTenantId]);
        $pendRow = $stPend->fetch(PDO::FETCH_ASSOC) ?: ['cnt' => 0, 'tot' => 0];
        $dayTotal = 0.0; $dayPosted = 0; $byCust = [];
        foreach ($dayRows as $dr) {
            $a = (float)($dr['amount'] ?? 0);
            $dayTotal += $a;
            if (in_array($dr['status'] ?? '', ['verified', 'reconciled'], true) && !empty($dr['voucher_no'])) $dayPosted++;
            $cn = trim((string)($dr['customer_name'] ?? 'عميل')) ?: 'عميل';
            $byCust[$cn] = ($byCust[$cn] ?? 0) + $a;
        }
        arsort($byCust);
        $topLines = [];
        $ti = 0;
        foreach ($byCust as $cn => $ca) {
            if (++$ti > 5) break;
            $topLines[] = "{$ti}. {$cn}: *" . number_format($ca, 0) . " ج.س*";
        }
        $msgTxt = "📊 *النشرة التنفيذية اليومية — {$todayIso}*\n"
            . "━━━━━━━━━━━━━━\n"
            . "💰 *إجمالي إشعارات اليوم:* " . number_format($dayTotal, 0) . " ج.س (" . count($dayRows) . " إشعار)\n"
            . "✅ *المرحّل منها اليوم:* {$dayPosted} إشعار\n"
            . "⏳ *إجمالي المعلق بانتظار الترحيل:* " . intval($pendRow['cnt']) . " إشعار (" . number_format((float)$pendRow['tot'], 0) . " ج.س)\n"
            . (!empty($topLines) ? ("\n🏆 *أبرز التحصيلات اليوم:*\n" . implode("\n", $topLines) . "\n") : '')
            . "━━━━━━━━━━━━━━\n"
            . "🛡️ نظام السيطرة ERP — تقرير آلي فوري";
        echo json_encode(['success' => true, 'date' => $todayIso, 'today_count' => count($dayRows), 'today_total' => $dayTotal, 'pending_count' => intval($pendRow['cnt']), 'pending_total' => (float)$pendRow['tot'], 'message' => $msgTxt], JSON_UNESCAPED_UNICODE);
        break;

    case 'ops_trade_summary':
    case 'run_ops_alert_tick':
        $isTick = ($action === 'run_ops_alert_tick');
        $reqDomain = trim((string)($_REQUEST['domain'] ?? $jsonData['domain'] ?? 'all'));
        $reqPeriod = trim((string)($_REQUEST['period'] ?? $jsonData['period'] ?? 'daily'));
        $buildOpsSummary = function ($dom, $per) use ($pdo, $activeTenantId) {
            $nowTs = time();
            $sinceTs = strtotime(date('Y-m-d 00:00:00'));
            $perLbl = 'اليوم (' . date('Y-m-d') . ')';
            if ($per === 'every_30m') { $sinceTs = $nowTs - 1800; $perLbl = 'آخر نصف ساعة'; }
            elseif ($per === 'every_1h') { $sinceTs = $nowTs - 3600; $perLbl = 'آخر ساعة'; }
            elseif ($per === 'every_2h') { $sinceTs = $nowTs - 7200; $perLbl = 'آخر ساعتين'; }
            elseif ($per === 'every_3h') { $sinceTs = $nowTs - 10800; $perLbl = 'آخر 3 ساعات'; }
            elseif ($per === 'every_4h') { $sinceTs = $nowTs - 14400; $perLbl = 'آخر 4 ساعات'; }
            elseif ($per === 'every_5h') { $sinceTs = $nowTs - 18000; $perLbl = 'آخر 5 ساعات'; }
            elseif ($per === 'weekly') { $sinceTs = $nowTs - (7 * 86400); $perLbl = 'الأسبوع الأخير (7 أيام)'; }
            elseif ($per === 'monthly') { $sinceTs = $nowTs - (30 * 86400); $perLbl = 'الشهر الأخير (30 يوماً)'; }
            $sinceIso = date('Y-m-d H:i:s', $sinceTs);
            $sinceDate = date('Y-m-d', $sinceTs);
            $scanTable = function ($tbl) use ($pdo, $activeTenantId, $sinceTs, $sinceDate) {
                $cnt = 0; $tot = 0.0;
                try {
                    $st = $pdo->prepare("SELECT data, created_at FROM `{$tbl}` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 400");
                    $st->execute([$activeTenantId]);
                    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $obj = json_decode((string)($r['data'] ?? ''), true);
                        if (!is_array($obj) || !empty($obj['deleted']) || !empty($obj['isDeleted'])) continue;
                        $dStr = (string)($obj['date'] ?? $obj['invoiceDate'] ?? $obj['receiptDate'] ?? $r['created_at'] ?? '');
                        $rowTs = strtotime($dStr) ?: strtotime((string)($r['created_at'] ?? ''));
                        if ($rowTs < $sinceTs && substr($dStr, 0, 10) < $sinceDate) continue;
                        $cnt++;
                        $tot += (float)($obj['grandTotal'] ?? $obj['total'] ?? $obj['netTotal'] ?? $obj['amount'] ?? $obj['totalDebit'] ?? 0);
                    }
                } catch (Throwable $ignore) {}
                return ['cnt' => $cnt, 'tot' => $tot];
            };
            $lines = ["📊 *تقرير عمليات المؤسسة — {$perLbl}*", "━━━━━━━━━━━━━━"];
            if ($dom === 'all' || $dom === 'sales') {
                $s = $scanTable('sales_invoices');
                $lines[] = "🛒 *المبيعات:* {$s['cnt']} فاتورة — *" . number_format($s['tot'], 0) . " ج.س*";
            }
            if ($dom === 'all' || $dom === 'purchase') {
                $p = $scanTable('purchase_invoices');
                $lines[] = "📦 *المشتريات:* {$p['cnt']} فاتورة — *" . number_format($p['tot'], 0) . " ج.س*";
            }
            if ($dom === 'all' || $dom === 'transfers') {
                $stTr = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(amount),0) AS tot FROM inbound_bank_receipts WHERE tenant_id = ? AND created_at >= ? AND status NOT IN ('duplicate_rejected','rejected')");
                $stTr->execute([$activeTenantId, $sinceIso]);
                $tr = $stTr->fetch(PDO::FETCH_ASSOC) ?: ['cnt' => 0, 'tot' => 0];
                $lines[] = "💳 *التحويلات والإشعارات:* " . intval($tr['cnt']) . " تحويل — *" . number_format((float)$tr['tot'], 0) . " ج.س*";
            }
            if ($dom === 'all' || $dom === 'journal') {
                $j = $scanTable('journal_vouchers');
                $rc = $scanTable('single_receipts');
                $rcM = $scanTable('receipts');
                $pm = $scanTable('single_payments');
                $pmM = $scanTable('payments');
                $inTot = $rc['tot'] + $rcM['tot'];
                $inCnt = $rc['cnt'] + $rcM['cnt'];
                $outTot = $pm['tot'] + $pmM['tot'];
                $outCnt = $pm['cnt'] + $pmM['cnt'];
                $netFlow = $inTot - $outTot;
                $lines[] = "📒 *اليومية والتدفق المالي (الداخل والخارج):*";
                $lines[] = "   • 🟢 السدادات/الداخل: {$inCnt} سند — *" . number_format($inTot, 0) . " ج.س*";
                $lines[] = "   • 🔴 الصرف/الخارج: {$outCnt} سند — *" . number_format($outTot, 0) . " ج.س*";
                $lines[] = "   • ⚖️ صافي التدفق: *" . ($netFlow >= 0 ? '+' : '') . number_format($netFlow, 0) . " ج.س* | قيود يومية: {$j['cnt']}";
            }
            if ($dom === 'all' || $dom === 'inventory') {
                $lowStock = 0; $totalItems = 0;
                try {
                    $stIt = $pdo->prepare("SELECT data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1500");
                    $stIt->execute([$activeTenantId]);
                    foreach ($stIt->fetchAll(PDO::FETCH_ASSOC) as $ir) {
                        $io = json_decode((string)($ir['data'] ?? ''), true);
                        if (!is_array($io) || !empty($io['deleted'])) continue;
                        $totalItems++;
                        $q = (float)($io['quantity'] ?? $io['stock'] ?? $io['balance'] ?? 0);
                        $minQ = (float)($io['minStock'] ?? $io['reorderLevel'] ?? 5);
                        if ($q <= $minQ) $lowStock++;
                    }
                } catch (Throwable $ignore) {}
                $lines[] = "🏬 *البضائع والمخازن:* إجمالي الأصناف {$totalItems} | ⚠️ أصناف قاربت النفاد: *{$lowStock}*";
            }
            $lines[] = "━━━━━━━━━━━━━━";
            $lines[] = "🛡️ منظومة السيطرة المحاسبية — https://elsajana.com";
            return implode("\n", $lines);
        };
        if (!$isTick) {
            echo json_encode(['success' => true, 'domain' => $reqDomain, 'period' => $reqPeriod, 'message' => $buildOpsSummary($reqDomain, $reqPeriod)], JSON_UNESCAPED_UNICODE);
            break;
        }
        // Scheduled tick: check each of the 4 operational rules + send WhatsApp to selected manager slots when interval/time is due
        $cfgF = $uploadDir . 'manager_alerts_' . intval($activeTenantId) . '.json';
        $cfgD = is_file($cfgF) ? (json_decode((string)@file_get_contents($cfgF), true) ?: []) : [];
        $schMap = is_array($cfgD['opsAlertSchedule'] ?? null) ? $cfgD['opsAlertSchedule'] : [];
        $stateF = $uploadDir . 'ops_alert_tick_state_' . intval($activeTenantId) . '.json';
        $stMap = is_file($stateF) ? (json_decode((string)@file_get_contents($stateF), true) ?: []) : [];
        $nowTs = time(); $nowHm = date('H:i'); $todayStr = date('Y-m-d'); $sentRules = [];
        foreach (['sales_ops_alert' => 'sales', 'purchase_ops_alert' => 'purchase', 'transfers_ops_alert' => 'transfers', 'journal_ops_alert' => 'journal', 'inventory_ops_alert' => 'inventory', 'ceo_closing_ops_alert' => 'all'] as $rk => $dom) {
            $cfg = $schMap[$rk] ?? null;
            if (!is_array($cfg)) continue;
            $mode = (string)($cfg['mode'] ?? '');
            $tHm = (string)($cfg['time'] ?? '21:00');
            $lastTs = intval($stMap[$rk] ?? 0);
            $due = false;
            if ($mode === 'every_30m' && ($nowTs - $lastTs) >= 1740) $due = true;
            elseif ($mode === 'every_1h' && ($nowTs - $lastTs) >= 3540) $due = true;
            elseif ($mode === 'every_2h' && ($nowTs - $lastTs) >= 7140) $due = true;
            elseif ($mode === 'every_3h' && ($nowTs - $lastTs) >= 10740) $due = true;
            elseif ($mode === 'every_4h' && ($nowTs - $lastTs) >= 14340) $due = true;
            elseif ($mode === 'every_5h' && ($nowTs - $lastTs) >= 17940) $due = true;
            elseif ($mode === 'daily' && $nowHm >= $tHm && date('Y-m-d', $lastTs) !== $todayStr) $due = true;
            elseif ($mode === 'weekly' && date('N') == '5' && $nowHm >= $tHm && ($nowTs - $lastTs) >= 6 * 86400) $due = true;
            elseif ($mode === 'monthly' && date('d') == '01' && $nowHm >= $tHm && ($nowTs - $lastTs) >= 27 * 86400) $due = true;
            if (!$due) continue;
            $recips = resolveRegisteredManagerRecipients($pdo, intval($activeTenantId), [$rk]);
            if (empty($recips)) continue;
            $msg = $buildOpsSummary($dom, $mode);
            $waUid = 'wa_tenant_' . intval($activeTenantId);
            foreach (array_keys($recips) as $ph) {
                $chT = @curl_init('http://127.0.0.1:3001/wa/send');
                if ($chT) {
                    $pj = json_encode(['userId' => $waUid, 'phone' => $ph, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                    curl_setopt_array($chT, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $pj, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_TIMEOUT => 4]);
                    @curl_exec($chT); @curl_close($chT);
                }
            }
            $stMap[$rk] = $nowTs;
            $sentRules[] = $rk;
        }
        if (!empty($sentRules)) @file_put_contents($stateF, json_encode($stMap));
        echo json_encode(['success' => true, 'sent' => $sentRules], JSON_UNESCAPED_UNICODE);
        break;

    case 'queue_heartbeat':
        try {
            $qDir = dirname(__DIR__) . '/uploads/qr_bridge';
            if (!is_dir($qDir)) @mkdir($qDir, 0777, true);
            $qFile = $qDir . '/wa_queue_live_' . intval($activeTenantId) . '.json';
            $lockFp = @fopen($qFile . '.lock', 'c+');
            if ($lockFp) @flock($lockFp, LOCK_EX);
            try {
                $qData = is_file($qFile) ? (json_decode(@file_get_contents($qFile), true) ?: []) : [];
                if (!isset($qData['batches']) || !is_array($qData['batches'])) $qData['batches'] = [];
                $nowTs = time();
                $bid = trim((string)($jsonData['batch_id'] ?? $_POST['batch_id'] ?? ''));
                if ($bid === '') $bid = 'b_' . $nowTs;
                $entry = [
                    'batch_id' => $bid,
                    'customer_name' => trim((string)($jsonData['customer_name'] ?? $_POST['customer_name'] ?? 'عميل واتساب')),
                    'phone' => trim((string)($jsonData['phone'] ?? $_POST['phone'] ?? '')),
                    'total_sent' => max(0, intval($jsonData['total_sent'] ?? 0)),
                    'processed' => max(0, intval($jsonData['processed'] ?? 0)),
                    'valid_count' => max(0, intval($jsonData['valid_count'] ?? 0)),
                    'duplicate_count' => max(0, intval($jsonData['duplicate_count'] ?? 0)),
                    'unclear_count' => max(0, intval($jsonData['unclear_count'] ?? 0)),
                    'remaining' => max(0, intval($jsonData['remaining'] ?? 0)),
                    'status' => trim((string)($jsonData['status'] ?? 'processing')),
                    'updated_at' => $nowTs
                ];
                $found = false;
                foreach ($qData['batches'] as &$b) {
                    if (($b['batch_id'] ?? '') === $bid) { $b = $entry; $found = true; break; }
                }
                unset($b);
                if (!$found) array_unshift($qData['batches'], $entry);
                // Prune batches older than 6 hours and keep latest 15
                $qData['batches'] = array_values(array_filter($qData['batches'], function($b) use ($nowTs) {
                    return ($nowTs - intval($b['updated_at'] ?? 0)) <= 21600;
                }));
                if (count($qData['batches']) > 15) $qData['batches'] = array_slice($qData['batches'], 0, 15);
                @file_put_contents($qFile, json_encode($qData, JSON_UNESCAPED_UNICODE), LOCK_EX);
            } finally {
                if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
            }
            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'queue_status':
        $qFile = dirname(__DIR__) . '/uploads/qr_bridge/wa_queue_live_' . intval($activeTenantId) . '.json';
        $qData = is_file($qFile) ? (json_decode(@file_get_contents($qFile), true) ?: []) : [];
        $batches = (isset($qData['batches']) && is_array($qData['batches'])) ? $qData['batches'] : [];
        $nowTs = time();
        $activeRem = 0;
        $batches = array_values(array_filter(array_map(function($b) use ($nowTs, &$activeRem) {
            $age = $nowTs - intval($b['updated_at'] ?? 0);
            if ($age > 21600) return null;
            // If no heartbeat for 90s while marked processing, mark stalled/done so UI doesn't spin forever
            if (($b['status'] ?? '') === 'processing' && $age > 90) { $b['status'] = 'done'; $b['remaining'] = 0; }
            if (($b['status'] ?? '') === 'processing') $activeRem += intval($b['remaining'] ?? 0);
            return $b;
        }, $batches)));
        echo json_encode(['success' => true, 'active_remaining' => $activeRem, 'batches' => $batches], JSON_UNESCAPED_UNICODE);
        break;

    case 'check_registered_sender':
        $chkPhone = trim((string)($jsonData['phone'] ?? $jsonData['sender_phone'] ?? $_REQUEST['phone'] ?? $_REQUEST['sender_phone'] ?? ''));
        $chkCaption = trim((string)($jsonData['caption'] ?? $_REQUEST['caption'] ?? ''));
        $chkPurpose = strtolower(trim((string)($jsonData['purpose'] ?? $_REQUEST['purpose'] ?? 'receipt')));
        $chkDirection = strtolower(trim((string)($jsonData['direction'] ?? $_REQUEST['direction'] ?? 'inbound'))) === 'outbound' ? 'outbound' : 'inbound';
        if (!in_array($chkPurpose, ['receipt', 'statement', 'any'], true)) {
            $chkPurpose = 'receipt';
        }
        $allowed = false;
        $matchVia = '';
        $matchedName = '';
        $matchedId = '';
        $matchedEntityType = '';
        $matchedStmtAccessMode = 'detailed';
        $isDelegateMatch = false;
        $delegateLabelMatch = '';
        $delegatePermsMatch = ['canSendReceipts' => true, 'canCheckBalance' => true, 'canViewStatement' => true];
        $aiPatternEnabled = false;
        $cleanChkP = preg_replace('/\D+/', '', normalizeInboundDigits($chkPhone));
        $last9Chk = strlen($cleanChkP) >= 9 ? substr($cleanChkP, -9) : $cleanChkP;
        // 1a. Check active desktop QR session bound phone (inbound only; outbound reverse receipts MUST resolve directly to customer/supplier!)
        $bridgeDirChk = dirname(__DIR__) . '/uploads/qr_bridge/';
        $actSessChk = $bridgeDirChk . 'active_tenant_session_' . intval($activeTenantId) . '.json';
        if ($chkDirection !== 'outbound' && strlen($last9Chk) >= 8 && is_file($actSessChk)) {
            $asObj = json_decode(@file_get_contents($actSessChk), true) ?: [];
            if (!empty($asObj['channel'])) {
                $bfChk = $bridgeDirChk . 'bridge_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $asObj['channel']) . '.json';
                if (is_file($bfChk)) {
                    $bsChk = json_decode(@file_get_contents($bfChk), true) ?: [];
                    $lpChk = intval($bsChk['laptopLastPollAt'] ?? 0);
                    $boundPh9 = substr(preg_replace('/\D+/', '', (string)($bsChk['waBoundPhone'] ?? $bsChk['boundPhone'] ?? $bsChk['senderPhone'] ?? '')), -9);
                    $chkAge = $lpChk > 0 ? (time() - $lpChk) : (time() - intval(@filemtime($bfChk)));
                    if (empty($bsChk['disconnected']) && $chkAge <= 7200 && strlen($boundPh9) >= 8 && $boundPh9 === $last9Chk) {
                        $allowed = true;
                        $matchVia = 'active_session_bound_phone';
                        $matchedName = trim((string)($asObj['customer_name'] ?? 'جلسة واتساب مربوطة'));
                    }
                }
            }
        }
        // 1b. Check active QR sender map (`wa_sender_map_<tid>.json`) within 2 hours while not disconnected (inbound only)
        if ($chkDirection !== 'outbound' && !$allowed && strlen($last9Chk) >= 8) {
            $mapFileReg = $bridgeDirChk . 'wa_sender_map_' . intval($activeTenantId) . '.json';
            if (is_file($mapFileReg)) {
                $sMapReg = json_decode((string)@file_get_contents($mapFileReg), true) ?: [];
                $mReg = $sMapReg[$last9Chk] ?? null;
                if (is_array($mReg) && !empty($mReg['channel']) && (time() - intval($mReg['ts'] ?? 0)) <= 7200) {
                    $bfReg = $bridgeDirChk . 'bridge_' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$mReg['channel']) . '.json';
                    $bsReg = is_file($bfReg) ? (json_decode((string)@file_get_contents($bfReg), true) ?: []) : [];
                    if (empty($bsReg['disconnected'])) {
                        $allowed = true;
                        $matchVia = 'qr_sender_map';
                        $matchedName = trim((string)($mReg['customer_name'] ?? 'جلسة واتساب مربوطة'));
                    }
                }
            }
        }
        // 2. Check owner VIP phones & registered Managers/Employees (slots 1..28) so staff forwarding inbound receipts are never dropped (skip for outbound reverse transfers so customer/supplier always resolves!)
        if ($chkDirection !== 'outbound' && !$allowed && strlen($last9Chk) >= 8) {
            $mgrChkFile = $uploadDir . 'manager_alerts_' . intval($activeTenantId) . '.json';
            if (is_file($mgrChkFile)) {
                $mChk = json_decode((string)@file_get_contents($mgrChkFile), true) ?: [];
                foreach ((array)($mChk['recipients'] ?? []) as $mr) {
                    $mp = preg_replace('/\D+/', '', (string)($mr['phone'] ?? ''));
                    if (strlen($mp) >= 8 && substr($mp, -9) === $last9Chk) {
                        $allowed = true;
                        $matchVia = 'manager_staff';
                        $matchedName = trim((string)($mr['name'] ?? ($mr['role'] ?? 'إدارة المنشأة')));
                        break;
                    }
                }
                if (!$allowed) {
                    foreach ((array)($mChk['waChannelPhones'] ?? []) as $cpRaw) {
                        $cpD = preg_replace('/\D+/', '', (string)$cpRaw);
                        if (strlen($cpD) >= 8 && substr($cpD, -9) === $last9Chk) {
                            $allowed = true;
                            $matchVia = 'tenant_channel_phone';
                            $matchedName = 'قناة واتساب المؤسسة';
                            break;
                        }
                    }
                }
            }
        }
        // 2b. Check owner VIP phones in WhatsApp policy (inbound only; outbound must match a registered customer/supplier)
        if ($chkDirection !== 'outbound' && !$allowed && $last9Chk !== '') {
            try {
                $polChk = loadWhatsAppStatementPolicy($pdo, $activeTenantId);
                $vipPhones = [];
                if (!empty($polChk['owner_vip_phone'])) $vipPhones[] = $polChk['owner_vip_phone'];
                if (!empty($polChk['owner_vip_phones']) && is_array($polChk['owner_vip_phones'])) $vipPhones = array_merge($vipPhones, $polChk['owner_vip_phones']);
                foreach ($vipPhones as $vp) {
                    $vp9 = substr(preg_replace('/\D+/', '', (string)$vp), -9);
                    if ($vp9 !== '' && $vp9 === $last9Chk) { $allowed = true; $matchVia = 'owner_vip'; break; }
                }
            } catch (Throwable $e) {}
        }
        // 3. Check registered customer/supplier/delegate phone OR valid Secret PIN in caption
        if (!$allowed && ($cleanChkP !== '' || $chkCaption !== '')) {
            $resSender = resolveInboundCustomer($pdo, $activeTenantId, '', '', $chkPhone, $chkCaption);
            if (!empty($resSender['row']) && !empty($resSender['id'])) {
                $rParsed = json_decode($resSender['row']['data'] ?? '{}', true) ?: [];
                $matchedEntityType = (($resSender['row']['_entity_type'] ?? '') === 'supplier') ? 'supplier' : 'customer';
                $isDelegateMatch = (($resSender['matched_by'] ?? '') === 'sub_phone');
                $delegateLabelMatch = trim((string)($resSender['delegate_label'] ?? ''));
                if (!empty($resSender['delegate_perms']) && is_array($resSender['delegate_perms'])) {
                    $delegatePermsMatch = $resSender['delegate_perms'];
                }
                $polChk = loadWhatsAppStatementPolicy($pdo, $activeTenantId);
                $accountFullyStopped = isAccountFullyStoppedForWhatsApp($rParsed, $polChk);
                $receiptsDisabledForAcct = isAccountReceiptIntakeDisabled($rParsed, $polChk);
                $delegateBlockedReceipt = $isDelegateMatch && array_key_exists('canSendReceipts', $delegatePermsMatch) && !$delegatePermsMatch['canSendReceipts'];
                $purposePermitted = $accountFullyStopped
                    ? false
                    : (($chkPurpose === 'statement' || $chkPurpose === 'any')
                        ? true
                        : (!$receiptsDisabledForAcct && !$delegateBlockedReceipt));
                if ($purposePermitted) {
                    $allowed = true;
                    $matchVia = !empty($resSender['matched_by']) ? $resSender['matched_by'] : 'registered_customer';
                    $matchedId = ($matchedEntityType === 'supplier')
                        ? ('supp-' . preg_replace('/^(cust|supp)-/', '', (string)$resSender['id']))
                        : (string)$resSender['id'];
                    $matchedName = (string)($resSender['name'] ?? '');
                    $candStmtM = strtolower(trim((string)($rParsed['statementAccessMode'] ?? 'detailed')));
                    if (in_array($candStmtM, ['disabled', 'balance_only', 'detailed'], true)) {
                        $matchedStmtAccessMode = $candStmtM;
                    }
                    $aiPatternEnabled = !empty($rParsed['aiAutoPatternEnabled']);
                    if (!$aiPatternEnabled) {
                        $mgrCfgPath = $uploadDir . 'manager_alerts_' . intval($activeTenantId) . '.json';
                        if (is_file($mgrCfgPath)) {
                            $mCfg = json_decode(@file_get_contents($mgrCfgPath), true) ?: [];
                            if (!empty($mCfg['aiPatternGlobal'])) $aiPatternEnabled = true;
                        }
                    }
                }
            }
        }
        echo json_encode([
            'success' => true,
            'allowed' => $allowed,
            'registered' => $allowed,
            'via' => $matchVia,
            'purpose' => $chkPurpose,
            'direction' => $chkDirection,
            'entity_type' => $matchedEntityType,
            'customer_id' => $matchedId,
            'customer_name' => $matchedName,
            'statement_access_mode' => $matchedStmtAccessMode,
            'is_delegate' => $isDelegateMatch,
            'delegate_label' => $delegateLabelMatch,
            'delegate_perms' => $delegatePermsMatch,
            'ai_pattern_enabled' => $aiPatternEnabled
        ], JSON_UNESCAPED_UNICODE);
        break;

    case 'upload':
    case 'save_inbound':
        try {
            $custName = trim($_POST['customer_name'] ?? $jsonData['customer_name'] ?? 'زبون مباشر');
            $custId = trim($_POST['customer_id'] ?? $jsonData['customer_id'] ?? '');
            $custPhone = trim($_POST['customer_phone'] ?? $jsonData['customer_phone'] ?? '');
            $rawSenderPhone = trim((string)($_POST['sender_phone'] ?? $jsonData['sender_phone'] ?? $custPhone));
            $source = trim((string)($_POST['source'] ?? $jsonData['source'] ?? 'whatsapp')) ?: 'whatsapp';
            $directionRaw = strtolower(trim((string)($_POST['direction'] ?? $jsonData['direction'] ?? '')));
            $fromMeFlag = !empty($_POST['from_me']) || !empty($jsonData['from_me']);
            $direction = ($directionRaw === 'outbound' || $fromMeFlag) ? 'outbound' : 'inbound';
            $inWaSlot = max(1, min(4, intval($_POST['wa_slot'] ?? $jsonData['wa_slot'] ?? 1)));
            $bankName = trim($_POST['bank_name'] ?? $jsonData['bank_name'] ?? '');
            $bankCode = trim($_POST['bank_code'] ?? $jsonData['bank_code'] ?? '');
            $targetBankId = trim($_POST['target_bank_id'] ?? $jsonData['target_bank_id'] ?? '');
            if (!empty($targetBankId)) {
                $bankCode = $targetBankId;
            }
            $transferNo = trim($_POST['transfer_no'] ?? $jsonData['transfer_no'] ?? '');
            $amount = floatval($_POST['amount'] ?? $jsonData['amount'] ?? 0);
            $currency = trim($_POST['currency'] ?? $jsonData['currency'] ?? 'SDG');
            $notes = trim($_POST['notes'] ?? $jsonData['notes'] ?? '');
            $caption = trim($_POST['caption'] ?? $jsonData['caption'] ?? '');
            $customerCodeHint = trim($_POST['customer_code'] ?? $jsonData['customer_code'] ?? '');
            $forcePostUpload = !empty($_POST['force_post']) || !empty($jsonData['force_post']);
            $imagePath = '';

            // Handle Caption extraction (if customer wrote details or code in WhatsApp message)
            if (!empty($caption)) {
                if (empty($notes)) {
                    $notes = $caption;
                } elseif (!str_contains($notes, $caption)) {
                    $notes .= ' | ' . $caption;
                }
                // Try extracting transfer number (6 to 12 consecutive digits)
                if (empty($transferNo)) {
                    if (preg_match('/(?:عملية|معاملة|مرجعي|رقم|id|ref|txn|no|#)\D*([0-9]{6,12})/ui', $caption, $mTx)) {
                        $transferNo = $mTx[1];
                    } elseif (preg_match('/\b([0-9]{7,10})\b/', $caption, $mTx2)) {
                        $transferNo = $mTx2[1];
                    }
                }
                // Only extract amount from caption if explicitly labeled as an amount or currency (so customer codes like 105 aren't mistaken for amount)
                if ($amount <= 0 && preg_match('/(?:(?:مبلغ|تحويل|قيمة|مبلغ قدره)\s*([0-9]+(?:\.[0-9]+)?|[0-9]{1,3}(?:,[0-9]{3})*(?:\.[0-9]+)?)|([0-9]{1,3}(?:,[0-9]{3})+(?:\.[0-9]+)?|[0-9]{4,}(?:\.[0-9]+)?)\s*(?:ج|جنيه|sdg))/ui', $caption, $mAmt)) {
                    $amtStr = !empty($mAmt[1]) ? $mAmt[1] : ($mAmt[2] ?? '0');
                    $amount = floatval(str_replace(',', '', $amtStr));
                }
            }

            // Auto-Match Customer/Supplier from DB by Receipt Code / Secret PIN, WhatsApp phone / Delegate SubPhone, LID, or Name
            $routingHint = trim($customerCodeHint . ' ' . $caption . ' ' . $notes);
            $resolvedCust = resolveInboundCustomer($pdo, $activeTenantId, $custId, $custName, $custPhone, $routingHint);
            $delegateLabel = trim((string)($resolvedCust['delegate_label'] ?? ''));
            $delegatePerms = is_array($resolvedCust['delegate_perms'] ?? null) ? $resolvedCust['delegate_perms'] : ['canSendReceipts' => true];
            if (!empty($resolvedCust['id'])) {
                $isResolvedSupp = (($resolvedCust['row']['_entity_type'] ?? '') === 'supplier');
                $custId = $isResolvedSupp
                    ? ('supp-' . preg_replace('/^(cust|supp)-/', '', (string)$resolvedCust['id']))
                    : (string)$resolvedCust['id'];
                $custName = $resolvedCust['name'] ?: $custName;
                if (!empty($resolvedCust['phone'])) {
                    $custPhone = $resolvedCust['phone'];
                }
            }
            if ($direction === 'inbound' && !empty($resolvedCust['row']['data'])) {
                $resAcctParsed = json_decode((string)$resolvedCust['row']['data'], true) ?: [];
                $polUpChk = loadWhatsAppStatementPolicy($pdo, $activeTenantId);
                if (isAccountReceiptIntakeDisabled($resAcctParsed, $polUpChk)) {
                    echo json_encode([
                        'success' => true,
                        'id' => 0,
                        'rejected_deleted' => true,
                        'status' => 'rejected',
                        'issue_reason' => 'account_whatsapp_disabled',
                        'message' => 'خدمة الواتساب موقوفة لهذا الحساب.'
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            if ($direction === 'inbound' && ($resolvedCust['matched_by'] ?? '') === 'sub_phone' && array_key_exists('canSendReceipts', $delegatePerms) && !$delegatePerms['canSendReceipts']) {
                echo json_encode([
                    'success' => true,
                    'id' => 0,
                    'rejected_deleted' => true,
                    'status' => 'rejected',
                    'issue_reason' => 'delegate_receipts_disabled',
                    'message' => 'صلاحية إرسال الإشعارات غير مفعّلة لهذا المندوب.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            // Handle file upload
            $allowedReceiptExts = ['png', 'jpg', 'jpeg', 'webp'];
            if (!empty($_FILES['receipt_file']['tmp_name'])) {
                $ext = strtolower(pathinfo($_FILES['receipt_file']['name'], PATHINFO_EXTENSION)) ?: 'png';
                if (!in_array($ext, $allowedReceiptExts, true)) {
                    $ext = 'png';
                }
                $filename = 'bankak_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                $target = $uploadDir . $filename;
                if (move_uploaded_file($_FILES['receipt_file']['tmp_name'], $target)) {
                    $imagePath = 'uploads/receipts_inbox/' . $activeTenantId . '/' . $filename;
                }
            } elseif (!empty($_POST['receipt_base64']) || !empty($jsonData['receipt_base64'])) {
                $b64 = $_POST['receipt_base64'] ?? $jsonData['receipt_base64'];
                if (preg_match('/^data:image\/(\w+);base64,/', $b64, $m)) {
                    $ext = strtolower($m[1]);
                    $b64 = substr($b64, strpos($b64, ',') + 1);
                } else {
                    $ext = 'png';
                }
                if (!in_array($ext, $allowedReceiptExts, true)) {
                    $ext = 'png';
                }
                $decoded = base64_decode($b64);
                if ($decoded) {
                    $filename = 'bankak_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                    file_put_contents($uploadDir . $filename, $decoded);
                    $imagePath = 'uploads/receipts_inbox/' . $activeTenantId . '/' . $filename;
                }
            } elseif (!empty($_POST['receipt_image']) || !empty($jsonData['receipt_image'])) {
                $candImg = str_replace('\\', '/', trim((string)($_POST['receipt_image'] ?? $jsonData['receipt_image'])));
                if (strpos($candImg, '..') === false && preg_match('#^uploads/receipts_inbox/[A-Za-z0-9_./-]+$#', ltrim($candImg, '/'))) {
                    $imagePath = ltrim($candImg, '/');
                }
            }

            // تحويل إلى شاشة الفحص ثلاثية الأعمدة عند وجود جلسة نشطة مربوطة (مع عدم اعتراض عملاء النزول المباشر إلا عند الربط الصريح للمرسل)
            $hasExplicitPinCaption = !empty($caption) && preg_match('/^\s*(?:#|باسورد|سري|كود|pin|\s)*\d{3,6}\s*$/ui', normalizeInboundDigits($caption));
            if (!$hasExplicitPinCaption && !$forcePostUpload && !empty($imagePath) && empty($_POST['from_portal']) && empty($jsonData['from_portal'])) {
                $bridgeDirSess = dirname(__DIR__) . '/uploads/qr_bridge/';
                $activeSessFile = $bridgeDirSess . 'active_tenant_session_' . intval($activeTenantId) . '.json';
                $sessEntry = null;
                $isDirectSenderBind = false;
                if (!empty($caption) && preg_match('/(?:#SESSION_|جلسة_)([a-zA-Z0-9_-]+)/ui', $caption, $mCapSess)) {
                    $chCap = $mCapSess[1];
                    $sDigitsCap = !empty($custPhone) ? substr(preg_replace('/\D+/', '', $custPhone), -9) : '';
                    if ($sDigitsCap !== '') {
                        $mapFileCap = $bridgeDirSess . 'wa_sender_map_' . intval($activeTenantId) . '.json';
                        $sMapCap = is_file($mapFileCap) ? (json_decode(@file_get_contents($mapFileCap), true) ?: []) : [];
                        $sMapCap[$sDigitsCap] = ['channel' => $chCap, 'ts' => time(), 'customer_name' => ''];
                        @file_put_contents($mapFileCap, json_encode($sMapCap, JSON_UNESCAPED_UNICODE));
                    }
                    $bFileCap = $bridgeDirSess . 'bridge_' . $chCap . '.json';
                    $bStCap = is_file($bFileCap) ? (json_decode(@file_get_contents($bFileCap), true) ?: []) : ['channel' => $chCap, 'scans' => [], 'receipts' => []];
                    $bStCap['mobileConnectedAt'] = round(microtime(true) * 1000);
                    $bStCap['waBoundPhone'] = $sDigitsCap;
                    $bStCap['waBoundAt'] = time();
                    @file_put_contents($bFileCap, json_encode($bStCap, JSON_UNESCAPED_UNICODE));
                    $sessEntry = ['channel' => $chCap, 'ts' => time()];
                    $isDirectSenderBind = true;
                }
                $isChannelLiveNow = function($chId) use ($bridgeDirSess) {
                    $chC = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$chId);
                    if ($chC === '') return false;
                    $bf = $bridgeDirSess . 'bridge_' . $chC . '.json';
                    if (!is_file($bf)) return false;
                    $bs = json_decode(@file_get_contents($bf), true);
                    if (!is_array($bs) || !empty($bs['disconnected'])) return false;
                    $lastPoll = intval($bs['laptopLastPollAt'] ?? 0);
                    $ttlSec = !empty($bs['waBoundAt']) ? 7200 : 300;
                    if ($lastPoll > 0) return (time() - $lastPoll) <= $ttlSec;
                    return (time() - intval(@filemtime($bf))) <= $ttlSec;
                };
                $liveTenantSess = null;
                if (is_file($activeSessFile)) {
                    $candLive = json_decode(@file_get_contents($activeSessFile), true) ?: [];
                    if (!empty($candLive['channel']) && $isChannelLiveNow($candLive['channel'])) {
                        $liveTenantSess = $candLive;
                    }
                }
                if (!$sessEntry && !empty($custPhone)) {
                    $mapFile = $bridgeDirSess . 'wa_sender_map_' . intval($activeTenantId) . '.json';
                    $sDigits = substr(preg_replace('/\D+/', '', $custPhone), -9);
                    if ($sDigits !== '' && is_file($mapFile)) {
                        $sMap = json_decode(@file_get_contents($mapFile), true) ?: [];
                        $m = $sMap[$sDigits] ?? null;
                        if (is_array($m) && !empty($m['channel'])) {
                            if ($isChannelLiveNow($m['channel'])) {
                                $sessEntry = $m;
                                $isDirectSenderBind = true;
                            } elseif ($liveTenantSess) {
                                // ترقية تلقائية دائمة لأحدث شاشة مفتوحة على الكمبيوتر بعد التحديث بدون الحاجة لإعادة إرسال كود الجلسة
                                $m['channel'] = $liveTenantSess['channel'];
                                $m['ts'] = time();
                                $sMap[$sDigits] = $m;
                                @file_put_contents($mapFile, json_encode($sMap, JSON_UNESCAPED_UNICODE));
                                $sessEntry = $m;
                                $isDirectSenderBind = true;
                            }
                        }
                    }
                }
                if (!$sessEntry && $liveTenantSess) {
                    $candSess = $liveTenantSess;
                    if (!empty($candSess['channel'])) {
                        // لا تعترض العميل المفعّل له النزول المباشر في الجلسة العامة للمنشأة
                        $skipGenericSession = false;
                        try {
                            $prePol = loadWhatsAppStatementPolicy($pdo, $activeTenantId);
                            $gMode = $prePol['receiptApprovalMode'] ?? 'review_first_all';
                            if ($gMode !== 'review_first_all') {
                                $preCust = resolveInboundCustomer($pdo, $activeTenantId, $custId, $custName, $custPhone, $notes);
                                if (!empty($preCust['row'])) {
                                    $preObj = json_decode($preCust['row']['data'], true) ?: [];
                                    if (($preObj['receiptApprovalMode'] ?? 'review_first') === 'auto_post' || $gMode === 'auto_post_all') {
                                        $skipGenericSession = true;
                                    }
                                }
                            }
                        } catch (Throwable $e) {}
                        if (!$skipGenericSession) {
                            $sessEntry = $candSess;
                        }
                    }
                }
                if (is_array($sessEntry) && !empty($sessEntry['channel'])) {
                    $chClean = preg_replace('/[^a-zA-Z0-9_-]/', '', $sessEntry['channel']);
                    $bFile = $bridgeDirSess . 'bridge_' . $chClean . '.json';
                    $lockFp = @fopen($bFile . '.lock', 'c+');
                    if ($lockFp) @flock($lockFp, LOCK_EX);
                    try {
                        $bState = is_file($bFile) ? (json_decode(@file_get_contents($bFile), true) ?: []) : ['channel' => $chClean, 'scans' => [], 'receipts' => []];
                        if (!isset($bState['receipts']) || !is_array($bState['receipts'])) $bState['receipts'] = [];
                        $bState['mobileConnectedAt'] = round(microtime(true) * 1000);
                        $preOcrForBridge = $_POST['precomputed_ocr'] ?? $jsonData['precomputed_ocr'] ?? null;
                        if (is_string($preOcrForBridge)) $preOcrForBridge = json_decode($preOcrForBridge, true);
                        $bState['receipts'][] = [
                            'receiptId' => 'wasess_' . uniqid('', true),
                            'fileUrl' => ltrim($imagePath, '/'),
                            'fileName' => basename($imagePath),
                            'mimeType' => 'image/jpeg',
                            'ocrData' => is_array($preOcrForBridge) ? $preOcrForBridge : null,
                            'processed' => false,
                            'processedByLaptop' => false,
                            'timestamp' => round(microtime(true) * 1000)
                        ];
                        if (count($bState['receipts']) > 500) $bState['receipts'] = array_slice($bState['receipts'], -500);
                        @file_put_contents($bFile, json_encode($bState, JSON_UNESCAPED_UNICODE), LOCK_EX);
                    } finally {
                        if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
                    }
                    $inWaSlotSess = max(1, min(4, intval($_POST['wa_slot'] ?? $jsonData['wa_slot'] ?? 1)));
                    notifyRegisteredManagersForReceipt($pdo, $activeTenantId, [
                        'customer_name' => $custName,
                        'sender_phone' => $custPhone,
                        'amount' => $amount,
                        'currency' => $currency ?: 'SDG',
                        'transfer_no' => $transferNo,
                        'bank_name' => $bankName ?: 'بنك الخرطوم',
                        'voucher_no' => '',
                        'status' => 'session_review',
                        'approval_mode' => 'review_first',
                        'issue_reason' => 'session_review',
                        'receipt_image' => $imagePath,
                        'wa_slot' => $inWaSlotSess,
                        'event' => 'inbound_session_stream'
                    ]);
                    echo json_encode([
                        'success' => true,
                        'session_streamed' => true,
                        'status' => 'session_review',
                        'approval_mode' => 'session_review',
                        'issue_reason' => 'session_review',
                        'amount' => $amount,
                        'transfer_no' => $transferNo,
                        'message' => 'تم استلام الإشعار وهو الآن قيد الفحص المباشر على الشاشة لدى الإدارة المالية'
                    ]);
                    exit;
                }
            }

            // Idempotency guard: if the exact same receipt_image was already uploaded for this tenant (e.g. local endpoint fallback retry), return it directly without inserting a duplicate row
            if (!empty($imagePath)) {
                $dupImgStmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE tenant_id = ? AND receipt_image = ? ORDER BY id DESC LIMIT 1");
                $dupImgStmt->execute([$activeTenantId, $imagePath]);
                $existingImgRow = $dupImgStmt->fetch(PDO::FETCH_ASSOC);
                if ($existingImgRow) {
                    $existingId = (int)$existingImgRow['id'];
                    if (($existingImgRow['status'] ?? '') === 'pending' && ((float)($existingImgRow['amount'] ?? 0) <= 0 || strlen(preg_replace('/\D+/', '', (string)($existingImgRow['transfer_no'] ?? ''))) < 7)) {
                        $retryOcr = performBackendReceiptOCR($pdo, $existingId, false, [
                            'force_post' => $forcePostUpload,
                            'target_bank_id' => $targetBankId,
                            'target_bank_name' => $bankName,
                            'ocr_raw_lines' => $jsonData['ocr_raw_lines'] ?? null
                        ]);
                        if (!empty($retryOcr['data'])) {
                            $existingImgRow = array_merge($existingImgRow, $retryOcr['data']);
                        }
                    }
                    $existingVoucher = $existingImgRow['voucher_no'] ?? null;
                    $existingMode = ($existingImgRow['issue_reason'] ?? '') === 'awaiting_posting_approval' ? 'review_first' : 'auto_post';
                    echo json_encode([
                        'success' => true,
                        'id' => $existingId,
                        'status' => $existingImgRow['status'],
                        'issue_reason' => $existingImgRow['issue_reason'],
                        'approval_mode' => $existingMode,
                        'amount' => (float)($existingImgRow['amount'] ?? 0),
                        'transfer_no' => $existingImgRow['transfer_no'] ?? '',
                        'customer_id' => $existingImgRow['customer_id'] ?? '',
                        'customer_name' => $existingImgRow['customer_name'] ?? $custName,
                        'customer_phone' => $existingImgRow['customer_phone'] ?? $custPhone,
                        'bank_id' => $existingImgRow['bank_code'] ?? '',
                        'bank_name' => $existingImgRow['bank_name'] ?? 'بنك الخرطوم',
                        'voucher_no' => $existingVoucher,
                        'receipt_image' => $imagePath,
                        'receipt' => $existingImgRow,
                        'message' => 'تم معالجة الإشعار مسبقاً'
                    ]);
                    exit;
                }
            }

            // Quick pre-check for transfer_no length (>= 6 alphanumeric chars) & duplicate if transfer_no is provided
            $initialStatus = 'pending';
            $issueReason = null;
            $cleanTnoAlnum = preg_replace('/[^A-Za-z0-9]/', '', $transferNo);
            $rawUpDate = trim((string)($jsonData['receipt_date'] ?? $jsonData['date'] ?? $_POST['receipt_date'] ?? ''));
            $normalizedUpDate = null;
            if ($rawUpDate !== '') {
                $normUD = strtr($rawUpDate, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
                if (preg_match('/\b(20\d{2})[-\/\.](\d{1,2})[-\/\.](\d{1,2})\b/', $normUD, $dm) && checkdate((int)$dm[2], (int)$dm[3], (int)$dm[1])) {
                    $normalizedUpDate = sprintf('%04d-%02d-%02d', (int)$dm[1], (int)$dm[2], (int)$dm[3]);
                } elseif (preg_match('/\b(\d{1,2})[-\/\.](\d{1,2})[-\/\.](20\d{2})\b/', $normUD, $dm)) {
                    $dd = (int)$dm[1]; $mm = (int)$dm[2]; $yy = (int)$dm[3];
                    if ($mm > 12 && $dd <= 12) { $tmp = $dd; $dd = $mm; $mm = $tmp; }
                    if (checkdate($mm, $dd, $yy)) $normalizedUpDate = sprintf('%04d-%02d-%02d', $yy, $mm, $dd);
                } elseif (preg_match('/(\d{1,2})\s+([^\d\s,]+)\s*,?\s*(20\d{2})/u', $normUD, $dm)) {
                    $mMap = ['يناير'=>1,'كانون الثاني'=>1,'jan'=>1,'january'=>1,'فبراير'=>2,'شباط'=>2,'feb'=>2,'february'=>2,'مارس'=>3,'آذار'=>3,'mar'=>3,'march'=>3,'أبريل'=>4,'ابريل'=>4,'نيسان'=>4,'apr'=>4,'april'=>4,'مايو'=>5,'أيار'=>5,'may'=>5,'يونيو'=>6,'حزيران'=>6,'jun'=>6,'june'=>6,'يوليو'=>7,'تموز'=>7,'jul'=>7,'july'=>7,'أغسطس'=>8,'اغسطس'=>8,'آب'=>8,'aug'=>8,'august'=>8,'سبتمبر'=>9,'أيلول'=>9,'sep'=>9,'sept'=>9,'september'=>9,'أكتوبر'=>10,'اكتوبر'=>10,'تشرين الأول'=>10,'oct'=>10,'october'=>10,'نوفمبر'=>11,'تشرين الثاني'=>11,'nov'=>11,'november'=>11,'ديسمبر'=>12,'كانون الأول'=>12,'dec'=>12,'december'=>12];
                    $mk = mb_strtolower(trim($dm[2]), 'UTF-8');
                    if (isset($mMap[$mk]) && checkdate($mMap[$mk], (int)$dm[1], (int)$dm[3])) {
                        $normalizedUpDate = sprintf('%04d-%02d-%02d', (int)$dm[3], $mMap[$mk], (int)$dm[1]);
                    }
                }
                if ($normalizedUpDate !== null && preg_match('/(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(AM|PM|am|pm|ص|م)?/u', $normUD, $tm)) {
                    $hh = (int)$tm[1]; $mi = (int)$tm[2]; $ss = isset($tm[3]) && $tm[3] !== '' ? (int)$tm[3] : 0;
                    $ap = mb_strtolower(trim((string)($tm[4] ?? '')), 'UTF-8');
                    if (($ap === 'pm' || $ap === 'م') && $hh < 12) $hh += 12;
                    if (($ap === 'am' || $ap === 'ص') && $hh === 12) $hh = 0;
                    if ($hh >= 0 && $hh <= 23 && $mi >= 0 && $mi <= 59 && $ss >= 0 && $ss <= 59) $normalizedUpDate .= sprintf(' %02d:%02d:%02d', $hh, $mi, $ss);
                }
            }
            $preFailedTx = !empty($jsonData['is_failed_transaction']) || !empty($_POST['is_failed_transaction']) || strtolower((string)($jsonData['transaction_status'] ?? '')) === 'failed';
            $preFailureReason = trim((string)($jsonData['failure_reason'] ?? $_POST['failure_reason'] ?? ''));
            if ($preFailedTx) {
                $initialStatus = 'rejected';
                $issueReason = 'failed_bank_transaction';
                $notes = '❌ مرفوض تلقائياً: عملية غير ناجحة / فاشلة من البنك (' . ($preFailureReason ?: 'لم يكتمل التحويل') . ')';
            } elseif (!empty($transferNo) && strlen($cleanTnoAlnum) < 7) {
                $initialStatus = 'pending';
                $issueReason = 'invalid_transfer_no_under_6_digits';
                $notes = '⚠️ رقم التحويل يجب ألا يقل عن 7 أرقام/رموز (' . $transferNo . ')';
            } elseif (!empty($cleanTnoAlnum) && strlen($cleanTnoAlnum) >= 7) {
                $dupCheck = checkTransferConflictInDB($pdo, $activeTenantId, $transferNo, 0, $direction);
                if ($dupCheck['is_duplicate']) {
                    $initialStatus = 'duplicate_rejected';
                    $issueReason = 'duplicate_voucher_' . ($dupCheck['conflicting_voucher'] ?? '');
                    $notes = '⚠️ كشف تكرار مالي: رقم العملية ' . $transferNo . ' مسجل بالسند ' . ($dupCheck['conflicting_voucher'] ?? '');
                } elseif ($amount > 0) {
                    $initialStatus = 'verified';
                }
            }

            try {
                $stmt = $pdo->prepare("INSERT INTO inbound_bank_receipts 
                    (tenant_id, customer_id, customer_name, customer_phone, sender_phone, delegate_label, receipt_image, bank_name, bank_code, transfer_no, amount, currency, receipt_date, status, issue_reason, source, direction, wa_slot, notes, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([
                    $activeTenantId, $custId, $custName, $custPhone, ($rawSenderPhone ?: $custPhone), ($delegateLabel !== '' ? $delegateLabel : null), $imagePath, $bankName ?: 'بنك الخرطوم (بنكك)', $bankCode ?: '170', $transferNo, $amount, $currency, $normalizedUpDate, $initialStatus, $issueReason, $source, $direction, $inWaSlot, $notes
                ]);
            } catch (Throwable $insColErr) {
                // Backward-compatible fallback if older DB schema has not run ALTER yet
                $stmt = $pdo->prepare("INSERT INTO inbound_bank_receipts 
                    (tenant_id, customer_id, customer_name, customer_phone, receipt_image, bank_name, bank_code, transfer_no, amount, currency, receipt_date, status, issue_reason, source, notes, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([
                    $activeTenantId, $custId, $custName, $custPhone, $imagePath, $bankName ?: 'بنك الخرطوم (بنكك)', $bankCode ?: '170', $transferNo, $amount, $currency, $normalizedUpDate, $initialStatus, $issueReason, $source, $notes
                ]);
            }
            $newId = (int)$pdo->lastInsertId();

            // Automatic Backend OCR (WITHOUT forgery check — fraud_check = false) if amount, transfer_no, or receipt_date is missing and image exists
            $postingResult = null;
            if (($amount <= 0 || strlen($cleanTnoAlnum) < 7 || empty($normalizedUpDate)) && !empty($imagePath)) {
                $ocrRes = performBackendReceiptOCR($pdo, $newId, false, [
                    'force_post' => $forcePostUpload,
                    'target_bank_id' => $targetBankId,
                    'target_bank_name' => $bankName,
                    'ocr_raw_lines' => $jsonData['ocr_raw_lines'] ?? null
                ]);
                if (!empty($ocrRes['data'])) {
                    $initialStatus = $ocrRes['data']['status'] ?? $initialStatus;
                    $issueReason = $ocrRes['data']['issue_reason'] ?? $issueReason;
                    $amount = (float)($ocrRes['data']['amount'] ?? $amount);
                    $transferNo = $ocrRes['data']['transfer_no'] ?? $transferNo;
                    $custName = $ocrRes['data']['customer_name'] ?? $custName;
                    $custId = $ocrRes['data']['customer_id'] ?? $custId;
                    $postingResult = $ocrRes['data']['posting'] ?? null;
                }
            }

            // STRICT GOVERNANCE GATE 1 (WhatsApp): Reject & delete ANY WhatsApp photo from an unregistered sender (zero DB entry, zero reply)
            $isWaUploadSource = stripos((string)$source, 'whatsapp') !== false;
            if ($isWaUploadSource && empty($custId)) {
                $senderIsRegistered = false;
                // Outbound receipts from company WhatsApp MUST match a registered customer/supplier (never log personal outgoing photos)
                if ($direction !== 'outbound') {
                    $upPh9 = substr(preg_replace('/\D+/', '', normalizeInboundDigits((string)($rawSenderPhone ?: $custPhone))), -9);
                    if (strlen($upPh9) >= 8) {
                        $mFileG = $uploadDir . 'manager_alerts_' . intval($activeTenantId) . '.json';
                        if (is_file($mFileG)) {
                            $mCfgG = json_decode((string)@file_get_contents($mFileG), true) ?: [];
                            foreach ((array)($mCfgG['recipients'] ?? []) as $mrG) {
                                $mpG = preg_replace('/\D+/', '', (string)($mrG['phone'] ?? ''));
                                if (strlen($mpG) >= 8 && substr($mpG, -9) === $upPh9) { $senderIsRegistered = true; break; }
                            }
                            if (!$senderIsRegistered) {
                                foreach ((array)($mCfgG['waChannelPhones'] ?? []) as $cpG) {
                                    $cpDigits = preg_replace('/\D+/', '', (string)$cpG);
                                    if (strlen($cpDigits) >= 8 && substr($cpDigits, -9) === $upPh9) { $senderIsRegistered = true; break; }
                                }
                            }
                        }
                        if (!$senderIsRegistered) {
                            $inChanPh9 = substr(preg_replace('/\D+/', '', (string)($_POST['wa_channel_phone'] ?? $jsonData['wa_channel_phone'] ?? '')), -9);
                            if (strlen($inChanPh9) >= 8 && $inChanPh9 === $upPh9) $senderIsRegistered = true;
                        }
                        if (!$senderIsRegistered) {
                            try {
                                $polG = loadWhatsAppStatementPolicy($pdo, $activeTenantId);
                                foreach (array_merge([(string)($polG['owner_vip_phone'] ?? '')], (array)($polG['owner_vip_phones'] ?? [])) as $vpG) {
                                    $vp9 = substr(preg_replace('/\D+/', '', (string)$vpG), -9);
                                    if (strlen($vp9) >= 8 && $vp9 === $upPh9) { $senderIsRegistered = true; break; }
                                }
                            } catch (Throwable $ignore) {}
                        }
                    }
                }
                if (!$senderIsRegistered) {
                    $issueReason = 'unregistered_sender_blocked';
                }
            }

            // STRICT GOVERNANCE GATE 2 (WhatsApp): Reject & delete ONLY confirmed non-financial images (NEVER drop a registered customer's real bank receipt on a transient OCR timeout/429!)
            if ($issueReason === 'non_financial_image' || $issueReason === 'unregistered_sender_blocked') {
                logRejectedInboundReceiptAudit($pdo, $activeTenantId, [
                    'customer_name' => $custName,
                    'customer_phone' => $rawSenderPhone ?: $custPhone,
                    'transfer_no' => $transferNo,
                    'amount' => $amount,
                    'status' => $initialStatus,
                    'issue_reason' => $issueReason,
                    'source' => $source
                ]);
                $pdo->prepare("DELETE FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ?")->execute([$newId, $activeTenantId]);
                if (!empty($imagePath)) {
                    $inboxRoot = realpath(dirname(__DIR__) . '/uploads/receipts_inbox');
                    $absDel = realpath(dirname(__DIR__) . '/' . ltrim($imagePath, '/'));
                    if ($inboxRoot && $absDel && strpos($absDel, $inboxRoot . DIRECTORY_SEPARATOR) === 0 && is_file($absDel)) {
                        @unlink($absDel);
                    }
                }
                echo json_encode([
                    'success' => true,
                    'id' => 0,
                    'rejected_deleted' => true,
                    'status' => $initialStatus,
                    'issue_reason' => $issueReason,
                    'transfer_no' => $transferNo,
                    'amount' => $amount
                ]);
                exit;
            }

            // Automatic Account Posting ONLY when receipt has a verified real image and is NOT a failed/rejected bank transaction
            $forceReviewUpload = !$forcePostUpload && (!empty($_POST['force_review']) || !empty($jsonData['force_review']) || !empty($jsonData['amount_mismatch']));
            if (empty($postingResult) && !empty($imagePath) && $initialStatus === 'verified' && $issueReason !== 'failed_bank_transaction' && $amount > 0 && strlen(preg_replace('/\D+/', '', (string)$transferNo)) >= 7) {
                $postingResult = postInboundReceiptToAccounts($pdo, $newId, [
                    'force_post' => $forcePostUpload,
                    'force_review' => $forceReviewUpload,
                    'target_bank_id' => $targetBankId,
                    'target_bank_name' => $bankName
                ]);
            }

            // Reload final receipt row
            $finalStmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ?");
            $finalStmt->execute([$newId, $activeTenantId]);
            $finalRow = $finalStmt->fetch(PDO::FETCH_ASSOC);

            $finalVoucherNo = $finalRow['voucher_no'] ?? ($postingResult['voucher_no'] ?? null);
            $finalCustName = $finalRow['customer_name'] ?? $custName;
            $finalAmount = (float)($finalRow['amount'] ?? $amount);
            $finalTransferNo = $finalRow['transfer_no'] ?? $transferNo;
            $finalBankName = $postingResult['bank_name'] ?? ($finalRow['bank_name'] ?? ($bankName ?: 'بنك الخرطوم'));
            $finalBankId = $postingResult['bank_id'] ?? ($finalRow['bank_code'] ?? '');
            $finalIssueReason = $finalRow['issue_reason'] ?? ($postingResult['issue_reason'] ?? $issueReason);
            $finalDirection = strtolower(trim((string)($finalRow['direction'] ?? $direction))) === 'outbound' ? 'outbound' : 'inbound';
            $finalRequiresPin = !empty($postingResult['requires_pin']) || $finalIssueReason === 'unmatched_sender_requires_pin' || $finalIssueReason === 'invalid_pin';
            $finalInvalidPin = !empty($postingResult['invalid_pin']) || $finalIssueReason === 'invalid_pin';
            $finalApprovalMode = $postingResult['approval_mode'] ?? ($finalRequiresPin ? 'requires_pin' : ($finalIssueReason === 'awaiting_posting_approval' ? 'review_first' : 'auto_post'));

            $adminNotificationText = $postingResult['admin_notification'] ?? null;

            // توجيه فوري لكل إشعار مالي وارد/صادر (سليم / معلق / مكرر / مقطوع / غير واضح / تزوير) لأرقام المدراء والموظفين المؤشّرين (1..28) + عكس فوري لقنوات واتساب المؤسسة الأربعة (1..4)
            $inWaChanPhone = preg_replace('/\D+/', '', (string)($_POST['wa_channel_phone'] ?? $jsonData['wa_channel_phone'] ?? ''));
            if (strlen($inWaChanPhone) >= 8) {
                $chCfgFile = $uploadDir . 'manager_alerts_' . intval($activeTenantId) . '.json';
                $chCfg = is_file($chCfgFile) ? (json_decode((string)@file_get_contents($chCfgFile), true) ?: []) : [];
                if (($chCfg['waChannelPhones'][(string)$inWaSlot] ?? '') !== $inWaChanPhone || ($chCfg['waChannelPhones']['s' . $inWaSlot] ?? '') !== $inWaChanPhone) {
                    $chCfg['waChannelPhones'][(string)$inWaSlot] = $inWaChanPhone;
                    $chCfg['waChannelPhones']['s' . $inWaSlot] = $inWaChanPhone;
                    @file_put_contents($chCfgFile, json_encode($chCfg, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                }
            }
            if (($finalIssueReason ?? '') !== 'non_financial_image') {
                try {
                    notifyRegisteredManagersForReceipt($pdo, $activeTenantId, [
                        'customer_name' => $finalCustName,
                        'sender_phone' => $rawSenderPhone ?: $custPhone,
                        'delegate_label' => $finalRow['delegate_label'] ?? $delegateLabel,
                        'amount' => $finalAmount,
                        'currency' => $currency ?: 'SDG',
                        'transfer_no' => $finalTransferNo,
                        'bank_name' => $finalBankName,
                        'voucher_no' => $finalVoucherNo,
                        'status' => $finalRow['status'] ?? $initialStatus,
                        'approval_mode' => $finalApprovalMode,
                        'issue_reason' => $finalIssueReason,
                        'receipt_image' => $imagePath,
                        'wa_slot' => $inWaSlot,
                        'direction' => $finalDirection,
                        'event' => $finalDirection === 'outbound' ? 'outbound_upload' : 'inbound_upload'
                    ]);
                } catch (Throwable $mErr) {}
            }

            $finalStmtAccessMode = trim((string)($postingResult['statement_access_mode'] ?? ''));
            if ($finalStmtAccessMode === '' && !empty($resolvedCust['row']['data'])) {
                $rcParsedMode = json_decode((string)$resolvedCust['row']['data'], true) ?: [];
                $finalStmtAccessMode = strtolower(trim((string)($rcParsedMode['statementAccessMode'] ?? 'detailed')));
            }
            if (!in_array($finalStmtAccessMode, ['disabled', 'balance_only', 'detailed'], true)) {
                $finalStmtAccessMode = 'detailed';
            }

            echo json_encode([
                'success' => true,
                'id' => $newId,
                'status' => $finalRow['status'] ?? $initialStatus,
                'issue_reason' => $finalIssueReason,
                'approval_mode' => $finalApprovalMode,
                'statement_access_mode' => $finalStmtAccessMode,
                'direction' => $finalDirection,
                'wa_slot' => $inWaSlot,
                'requires_pin' => $finalRequiresPin,
                'invalid_pin' => $finalInvalidPin,
                'posted' => !empty($finalVoucherNo) && ($postingResult['is_posted'] ?? true),
                'amount' => $finalAmount,
                'transfer_no' => $finalTransferNo,
                'customer_id' => $finalRow['customer_id'] ?? $custId,
                'customer_name' => $finalCustName,
                'customer_phone' => $finalRow['customer_phone'] ?? $custPhone,
                'sender_phone' => $finalRow['sender_phone'] ?? ($rawSenderPhone ?: $custPhone),
                'delegate_label' => $finalRow['delegate_label'] ?? $delegateLabel,
                'bank_id' => $finalBankId,
                'bank_name' => $finalBankName,
                'voucher_no' => $finalVoucherNo,
                'new_balance_value' => $postingResult['new_balance_value'] ?? null,
                'new_balance_usd' => $postingResult['new_balance_usd'] ?? null,
                'tenant_name' => $postingResult['tenant_name'] ?? '',
                'new_balance_label' => $postingResult['new_balance_label'] ?? '',
                'receipt_image' => $imagePath,
                'posting' => $postingResult,
                'receipt' => $finalRow,
                'admin_notification' => $adminNotificationText,
                'message' => $finalInvalidPin
                    ? 'الرقم السري (الباسورد) المدخل غير صحيح. يرجى إرسال الرقم السري الصحيح (آخر 3 أرقام من واتساب العميل + الرمز السري).'
                    : ($finalRequiresPin
                        ? 'الرقم المرسل غير مسجل في الحسابات. يرجى إرسال الرقم السري للحساب (آخر 3 أرقام من واتساب العميل + الرمز السري).'
                        : (($finalApprovalMode === 'review_first')
                            ? ('تم استلام وفحص إشعار (' . $finalCustName . ') وحفظه بانتظار المراجعة والاعتماد في حساب (' . $finalBankName . ')')
                            : (!empty($finalVoucherNo)
                                ? ($finalDirection === 'outbound'
                                    ? ('تم فحص الإشعار الصادر وخصمه من حساب (' . $finalCustName . ') من (' . $finalBankName . ') بالسند رقم ' . $finalVoucherNo)
                                    : ('تم فحص إشعار البنك وتنزيله في حساب (' . $finalCustName . ') إلى (' . $finalBankName . ') بالسند رقم ' . $finalVoucherNo))
                                : 'تم استلام وحفظ وفحص إشعار التحويل البنكي بنجاح')))
            ]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'scan_receipt':
    case 'trigger_ocr':
        try {
            $id = intval($_GET['id'] ?? $_POST['id'] ?? $jsonData['id'] ?? 0);
            if (!$id) {
                echo json_encode(['success' => false, 'error' => 'معرّف الإشعار مطلوب']);
                exit;
            }
            $preRowStmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
            $preRowStmt->execute([$id, $activeTenantId]);
            $preRow = $preRowStmt->fetch(PDO::FETCH_ASSOC);
            $hadPostedV = !empty($preRow['voucher_no']);
            $prevAmtVal = (float)($preRow['amount'] ?? 0);
            $ocrRes = performBackendReceiptOCR($pdo, $id, false, [
                'force_post' => $hadPostedV,
                'is_refresh' => true,
                'target_bank_id' => $preRow['bank_code'] ?? '',
                'target_bank_name' => $preRow['bank_name'] ?? '',
                'ocr_raw_lines' => $jsonData['ocr_raw_lines'] ?? null
            ]);
            // If receipt was already posted and OCR corrected the amount, atomically reverse old voucher + balances & re-post cleanly
            $newAmtVal = (float)($ocrRes['data']['amount'] ?? 0);
            if ($hadPostedV && $newAmtVal > 0 && abs($newAmtVal - $prevAmtVal) > 0.01) {
                reverseInboundVoucherEffects($pdo, $activeTenantId, $preRow);
                $pdo->prepare("UPDATE inbound_bank_receipts SET voucher_no = NULL WHERE id = ? AND tenant_id = ?")->execute([$id, $activeTenantId]);
                $ocrRes['data']['posting'] = postInboundReceiptToAccounts($pdo, $id, [
                    'force_post' => true,
                    'target_bank_id' => $preRow['bank_code'] ?? '',
                    'target_bank_name' => $preRow['bank_name'] ?? ''
                ]);
            }
            echo json_encode($ocrRes);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'check_forgery':
    case 'forensic_check':
        try {
            $id = intval($_GET['id'] ?? $_POST['id'] ?? $jsonData['id'] ?? 0);
            if (!$id) {
                echo json_encode(['success' => false, 'error' => 'معرّف الإشعار مطلوب لفحص التزوير']);
                exit;
            }
            $forgeryRes = performBackendReceiptOCR($pdo, $id, true);
            echo json_encode($forgeryRes);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'scan_pending_batch':
        try {
            if (isLocalInboundLaptopEnv()) {
                syncInboundReceiptsFromCloud($pdo, $activeTenantId, $uploadDir);
            }
            $pStmt = $pdo->prepare("SELECT id FROM inbound_bank_receipts WHERE tenant_id = ? AND (status = 'pending' AND (issue_reason IS NULL OR issue_reason NOT IN ('awaiting_posting_approval', 'cropped_missing_ref', 'non_financial_image'))) ORDER BY id ASC LIMIT 50");
            $pStmt->execute([$activeTenantId]);
            $pendingIds = $pStmt->fetchAll(PDO::FETCH_COLUMN);
            $results = [];
            $postedItems = [];
            foreach ($pendingIds as $pid) {
                $resItem = performBackendReceiptOCR($pdo, (int)$pid, false);
                $results[] = $resItem;
                if (!empty($resItem['success']) && !empty($resItem['data']['voucher_no'])) {
                    $postedItems[] = $resItem['data'];
                }
            }
            echo json_encode([
                'success' => true,
                'processed_count' => count($results),
                'scanned_count' => count($results),
                'posted_count' => count($postedItems),
                'posted_items' => $postedItems,
                'results' => $results
            ]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'get_admin_notifications':
        try {
            $nStmt = $pdo->prepare("SELECT pref_value FROM ui_preferences WHERE tenant_id = ? AND pref_key = 'admin_inbound_notifications' LIMIT 1");
            $nStmt->execute([$activeTenantId]);
            $rawNotifs = $nStmt->fetchColumn();
            $list = $rawNotifs ? (json_decode($rawNotifs, true) ?: []) : [];
            echo json_encode(['success' => true, 'notifications' => $list]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'notifications' => []]);
        }
        break;

    case 'post_to_accounts':
    case 'reconcile_receipt':
        try {
            $id = intval($_GET['id'] ?? $_POST['id'] ?? $jsonData['id'] ?? $_GET['receipt_id'] ?? $_POST['receipt_id'] ?? $jsonData['receipt_id'] ?? 0);
            $targetBankId = trim($_GET['target_bank_id'] ?? $_GET['bank_id'] ?? $_POST['target_bank_id'] ?? $jsonData['target_bank_id'] ?? $_POST['bank_id'] ?? $jsonData['bank_id'] ?? '');
            $targetBankName = trim($_GET['target_bank_name'] ?? $_GET['bank_name'] ?? $_POST['target_bank_name'] ?? $jsonData['target_bank_name'] ?? $_POST['bank_name'] ?? $jsonData['bank_name'] ?? '');
            $passedVoucherNo = trim($_GET['voucher_no'] ?? $_POST['voucher_no'] ?? $jsonData['voucher_no'] ?? '');
            $passedAmount = isset($_GET['amount']) ? floatval($_GET['amount']) : (isset($_POST['amount']) ? floatval($_POST['amount']) : (isset($jsonData['amount']) ? floatval($jsonData['amount']) : 0.0));
            $passedTransferNo = trim($_POST['transfer_no'] ?? $jsonData['transfer_no'] ?? '');
            $passedCustId = trim($_POST['customer_id'] ?? $jsonData['customer_id'] ?? '');
            $passedCustName = trim($_POST['customer_name'] ?? $jsonData['customer_name'] ?? '');
            if (!$id) {
                echo json_encode(['success' => false, 'error' => 'معرّف الإشعار مطلوب']);
                exit;
            }
            if ($passedVoucherNo !== '' || $passedAmount > 0 || $passedTransferNo !== '' || $passedCustId !== '' || $passedCustName !== '') {
                $updBefore = $pdo->prepare("UPDATE inbound_bank_receipts SET 
                    voucher_no = COALESCE(NULLIF(?, ''), voucher_no),
                    amount = IF(? > 0, ?, amount),
                    transfer_no = COALESCE(NULLIF(?, ''), transfer_no),
                    customer_id = COALESCE(NULLIF(?, ''), customer_id),
                    customer_name = COALESCE(NULLIF(?, ''), customer_name)
                    WHERE id = ? AND tenant_id = ?");
                $updBefore->execute([$passedVoucherNo, $passedAmount, $passedAmount, $passedTransferNo, $passedCustId, $passedCustName, $id, $activeTenantId]);
            }
            // Explicit manual post/pass from UI always forces immediate posting (`force_post => true`)
            $suppressNotify = !empty($_POST['suppress_whatsapp_notify']) || !empty($jsonData['suppress_whatsapp_notify']);
            $postRes = postInboundReceiptToAccounts($pdo, $id, [
                'force_post' => true,
                'target_bank_id' => $targetBankId,
                'target_bank_name' => $targetBankName,
                'notify_customer_whatsapp' => !$suppressNotify,
                'suppress_whatsapp_notify' => $suppressNotify
            ]);
            if (!$suppressNotify && !empty($postRes['success']) && empty($postRes['already_posted']) && !empty($postRes['voucher_no'])) {
                $rMetaStmt = $pdo->prepare("SELECT amount, currency, transfer_no, receipt_image, customer_phone, sender_phone, direction, wa_slot, delegate_label FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
                $rMetaStmt->execute([$id, $activeTenantId]);
                $rMeta = $rMetaStmt->fetch(PDO::FETCH_ASSOC) ?: [];
                $postDirMeta = strtolower(trim((string)($postRes['direction'] ?? $rMeta['direction'] ?? 'inbound'))) === 'outbound' ? 'outbound' : 'inbound';
                notifyRegisteredManagersForReceipt($pdo, $activeTenantId, [
                    'receipt_id' => $id,
                    'customer_name' => $postRes['customer_name'] ?? $passedCustName,
                    'sender_phone' => $rMeta['sender_phone'] ?? ($postRes['customer_phone'] ?? ($rMeta['customer_phone'] ?? '')),
                    'delegate_label' => $rMeta['delegate_label'] ?? '',
                    'amount' => (float)($rMeta['amount'] ?? $passedAmount),
                    'currency' => $rMeta['currency'] ?? 'SDG',
                    'transfer_no' => $rMeta['transfer_no'] ?? $passedTransferNo,
                    'bank_name' => $postRes['bank_name'] ?? $targetBankName,
                    'voucher_no' => $postRes['voucher_no'] ?? '',
                    'approval_mode' => $postRes['approval_mode'] ?? 'auto_post',
                    'receipt_image' => $rMeta['receipt_image'] ?? '',
                    'wa_slot' => max(1, min(4, intval($rMeta['wa_slot'] ?? 1))),
                    'direction' => $postDirMeta,
                    'event' => 'post_to_accounts'
                ]);
            }
            echo json_encode($postRes, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'approve_batch':
        @set_time_limit(180);
        @ignore_user_abort(true);
        try {
            $ids = $_POST['receipt_ids'] ?? $jsonData['receipt_ids'] ?? $_POST['ids'] ?? $jsonData['ids'] ?? [];
            if (is_string($ids)) {
                $decodedIds = json_decode($ids, true);
                $ids = is_array($decodedIds) ? $decodedIds : array_filter(array_map('trim', explode(',', $ids)));
            }
            $targetBankId = trim($_POST['target_bank_id'] ?? $jsonData['target_bank_id'] ?? $_POST['bank_id'] ?? $jsonData['bank_id'] ?? '');
            $targetBankName = trim($_POST['target_bank_name'] ?? $jsonData['target_bank_name'] ?? $_POST['bank_name'] ?? $jsonData['bank_name'] ?? '');
            $rowTargets = is_array($jsonData['row_targets'] ?? null) ? $jsonData['row_targets'] : [];
            if (!is_array($ids) || empty($ids)) {
                echo json_encode(['success' => false, 'error' => 'قائمة الإشعارات مطلوبة للتمرير المجمع'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $postedResults = [];
            $approvedReceiptIds = [];
            $skippedCount = 0;
            $errors = [];
            foreach ($ids as $rawId) {
                $rid = (int)$rawId;
                if ($rid <= 0) continue;
                try {
                    $rTarget = $rowTargets[(string)$rid] ?? $rowTargets[$rid] ?? [];
                    $rowBankId = trim((string)($rTarget['bank_id'] ?? '')) ?: $targetBankId;
                    $rowBankName = trim((string)($rTarget['bank_name'] ?? '')) ?: $targetBankName;
                    $res = postInboundReceiptToAccounts($pdo, $rid, [
                        'force_post' => true,
                        '_ocr_retried' => true,
                        'target_bank_id' => $rowBankId,
                        'target_bank_name' => $rowBankName,
                        'suppress_whatsapp_notify' => true
                    ]);
                    if (!empty($res['success'])) {
                        $res['receipt_id'] = $res['receipt_id'] ?? $rid;
                        $postedResults[] = $res;
                        if (empty($res['already_posted'])) {
                            $approvedReceiptIds[] = $rid;
                        }
                    } else {
                        $skippedCount++;
                        $errors[] = '#' . $rid . ': ' . ($res['error'] ?? 'غير مكتمل');
                    }
                } catch (Throwable $rowErr) {
                    $skippedCount++;
                    $errors[] = '#' . $rid . ': ' . $rowErr->getMessage();
                }
            }
            $waNotifiedParties = 0;
            if (!empty($approvedReceiptIds)) {
                try {
                    $waNotifiedParties = sendConsolidatedApprovalWhatsAppNotification($pdo, $activeTenantId, $approvedReceiptIds);
                } catch (Throwable $waBatchErr) {}
            }
            if (ob_get_level() > 0) @ob_clean();
            echo json_encode([
                'success' => true,
                'approved_count' => count($postedResults),
                'skipped_count' => $skippedCount,
                'whatsapp_notified_parties' => $waNotifiedParties,
                'errors' => array_slice($errors, 0, 5),
                'results' => $postedResults,
                'message' => '✅ تم ترحيل (' . count($postedResults) . ') إشعار في الحسابات بنجاح!'
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            if (ob_get_level() > 0) @ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'bulk_change_target_bank':
        try {
            $ids = $jsonData['ids'] ?? $_POST['ids'] ?? [];
            $bId = trim((string)($jsonData['bank_id'] ?? $_POST['bank_id'] ?? ''));
            $bName = trim((string)($jsonData['bank_name'] ?? $_POST['bank_name'] ?? ''));
            if (is_array($ids) && !empty($ids) && ($bId !== '' || $bName !== '')) {
                $cleanIds = array_values(array_filter(array_map('intval', $ids), fn($v) => $v > 0));
                if (!empty($cleanIds)) {
                    $ph = implode(',', array_fill(0, count($cleanIds), '?'));
                    $stmtB = $pdo->prepare("UPDATE inbound_bank_receipts SET bank_code = ?, bank_name = ? WHERE tenant_id = ? AND id IN ($ph) AND (status != 'verified' OR voucher_no IS NULL OR voucher_no = '')");
                    $stmtB->execute(array_merge([$bId ?: '170', $bName ?: 'بنك الخرطوم', $activeTenantId], $cleanIds));
                }
            }
            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'unpost_to_pending':
        try {
            $id = intval($_POST['id'] ?? $jsonData['id'] ?? 0);
            if (!$id) { echo json_encode(['success' => false, 'error' => 'معرّف الإشعار مطلوب']); exit; }
            $rStmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
            $rStmt->execute([$id, $activeTenantId]);
            $recRow = $rStmt->fetch(PDO::FETCH_ASSOC);
            if (!$recRow) { echo json_encode(['success' => false, 'error' => 'الإشعار غير موجود']); exit; }
            $oldVoucherNo = trim((string)($recRow['voucher_no'] ?? ''));
            if (!empty($oldVoucherNo)) {
                reverseInboundVoucherEffects($pdo, $activeTenantId, $recRow);
            }
            $pdo->prepare("UPDATE inbound_bank_receipts SET status = 'pending', issue_reason = 'manual_edit_pending', voucher_no = NULL WHERE id = ? AND tenant_id = ?")->execute([$id, $activeTenantId]);
            echo json_encode(['success' => true, 'id' => $id, 'old_voucher_no' => $oldVoucherNo, 'status' => 'pending', 'issue_reason' => 'manual_edit_pending']);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'change_target_bank':
        try {
            $id = intval($_POST['id'] ?? $jsonData['id'] ?? 0);
            $targetBankId = trim($_POST['bank_id'] ?? $jsonData['bank_id'] ?? $_POST['target_bank_id'] ?? $jsonData['target_bank_id'] ?? '');
            $targetBankName = trim($_POST['bank_name'] ?? $jsonData['bank_name'] ?? $_POST['target_bank_name'] ?? $jsonData['target_bank_name'] ?? '');
            if (!$id || (empty($targetBankId) && empty($targetBankName))) {
                echo json_encode(['success' => false, 'error' => 'معرّف الإشعار والبنك المستلم مطلوبان']);
                exit;
            }
            $rStmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
            $rStmt->execute([$id, $activeTenantId]);
            $recRow = $rStmt->fetch(PDO::FETCH_ASSOC);
            if (!$recRow) {
                echo json_encode(['success' => false, 'error' => 'الإشعار غير موجود']);
                exit;
            }

            // If receipt had a voucher, atomically reverse old bank/party balances across single_receipts, single_payments, and receipts
            $oldVoucherNo = trim((string)($recRow['voucher_no'] ?? ''));
            $wasAlreadyPosted = ($recRow['status'] === 'verified' || $recRow['status'] === 'reconciled');
            if (!empty($oldVoucherNo)) {
                $revInfo = reverseInboundVoucherEffects($pdo, $activeTenantId, $recRow);
                if (isset($revInfo['was_posted'])) {
                    $wasAlreadyPosted = (bool)$revInfo['was_posted'];
                }
            }

            $keepPending = !empty($jsonData['keep_pending']) || !empty($_POST['keep_pending']) || !$wasAlreadyPosted || in_array((string)($recRow['issue_reason'] ?? ''), ['manual_edit_pending', 'awaiting_posting_approval'], true);
            if ($keepPending) {
                $uStmt = $pdo->prepare("UPDATE inbound_bank_receipts SET bank_code = ?, bank_name = ?, status = 'pending', issue_reason = 'manual_edit_pending', voucher_no = NULL WHERE id = ? AND tenant_id = ?");
                $uStmt->execute([$targetBankId ?: '170', $targetBankName ?: 'بنك الخرطوم', $id, $activeTenantId]);
                $postRes = null;
            } else {
                $uStmt = $pdo->prepare("UPDATE inbound_bank_receipts SET bank_code = ?, bank_name = ?, voucher_no = NULL WHERE id = ? AND tenant_id = ?");
                $uStmt->execute([$targetBankId ?: '170', $targetBankName ?: 'بنك الخرطوم', $id, $activeTenantId]);

                $postRes = null;
                if ((float)($recRow['amount'] ?? 0) > 0 && strlen(preg_replace('/\D+/', '', (string)($recRow['transfer_no'] ?? ''))) >= 7 && $recRow['status'] !== 'duplicate_rejected') {
                    $postRes = postInboundReceiptToAccounts($pdo, $id, [
                        'force_post' => $wasAlreadyPosted,
                        'target_bank_id' => $targetBankId,
                        'target_bank_name' => $targetBankName
                    ]);
                }
            }

            echo json_encode([
                'success' => true,
                'id' => $id,
                'bank_id' => $postRes['bank_id'] ?? $targetBankId,
                'bank_name' => $postRes['bank_name'] ?? $targetBankName,
                'posting' => $postRes,
                'message' => '🏦 تم تحديد البنك المستلم (' . ($postRes['bank_name'] ?? $targetBankName) . ') للإشعار بنجاح'
            ]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'verify_duplicate':
        try {
            $transferNo = trim($_GET['transfer_no'] ?? $_POST['transfer_no'] ?? $jsonData['transfer_no'] ?? '');
            $excludeId = intval($_GET['receipt_id'] ?? $_POST['receipt_id'] ?? $jsonData['receipt_id'] ?? 0);
            $dirCheck = strtolower(trim((string)($_GET['direction'] ?? $_POST['direction'] ?? $jsonData['direction'] ?? 'inbound')));
            
            if (empty($transferNo) || strlen(preg_replace('/\D/', '', $transferNo)) < 7) {
                echo json_encode(['success' => true, 'is_duplicate' => false, 'invalid_length' => true, 'message' => 'رقم المعاملة يجب ألا يقل عن 7 أرقام']);
                exit;
            }

            $result = checkTransferConflictInDB($pdo, $activeTenantId, $transferNo, $excludeId, $dirCheck);
            echo json_encode(array_merge(['success' => true], $result));
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'update_status':
        try {
            $id = intval($_POST['id'] ?? $jsonData['id'] ?? 0);
            $newStatus = trim($_POST['status'] ?? $jsonData['status'] ?? '');
            $issueReason = trim($_POST['issue_reason'] ?? $jsonData['issue_reason'] ?? '');
            $voucherNo = trim($_POST['voucher_no'] ?? $jsonData['voucher_no'] ?? '');

            if (!$id || empty($newStatus)) {
                echo json_encode(['success' => false, 'error' => 'معرّف الإشعار والحالة مطلوبان']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE inbound_bank_receipts 
                SET status = ?, issue_reason = COALESCE(NULLIF(?, ''), issue_reason), voucher_no = COALESCE(NULLIF(?, ''), voucher_no), updated_at = NOW() 
                WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$newStatus, $issueReason, $voucherNo, $id, $activeTenantId]);

            echo json_encode(['success' => true, 'message' => 'تم تحديث حالة الإشعار بنجاح']);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'update_receipt':
        try {
            $id = intval($_POST['id'] ?? $jsonData['id'] ?? 0);
            if (!$id) {
                echo json_encode(['success' => false, 'error' => 'معرّف الإشعار مطلوب'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $rChk = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
            $rChk->execute([$id, $activeTenantId]);
            $curRow = $rChk->fetch(PDO::FETCH_ASSOC);
            if (!$curRow) {
                echo json_encode(['success' => false, 'error' => 'الإشعار غير موجود'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $fields = [];
            $params = [];
            $hasAmt = isset($_POST['amount']) || isset($jsonData['amount']);
            if ($hasAmt) {
                $fields[] = 'amount = ?';
                $params[] = floatval($_POST['amount'] ?? $jsonData['amount']);
            }
            foreach ([
                'transfer_no' => 'transfer_no',
                'bank_name' => 'bank_name',
                'bank_code' => 'bank_code',
                'receipt_date' => 'receipt_date',
                'customer_id' => 'customer_id',
                'customer_name' => 'customer_name',
                'notes' => 'notes'
            ] as $reqKey => $colName) {
                if (array_key_exists($reqKey, $_POST) || array_key_exists($reqKey, $jsonData)) {
                    $fields[] = "{$colName} = ?";
                    $params[] = trim((string)($_POST[$reqKey] ?? $jsonData[$reqKey] ?? ''));
                }
            }
            if (array_key_exists('bank_id', $_POST) || array_key_exists('bank_id', $jsonData)) {
                $fields[] = 'bank_code = ?';
                $params[] = preg_replace('/^bank-/i', '', trim((string)($_POST['bank_id'] ?? $jsonData['bank_id'] ?? '')));
            }
            if (!empty($fields)) {
                $fields[] = 'updated_at = NOW()';
                $params[] = $id;
                $params[] = $activeTenantId;
                $pdo->prepare("UPDATE inbound_bank_receipts SET " . implode(', ', $fields) . " WHERE id = ? AND tenant_id = ?")->execute($params);
            }
            $afterStmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
            $afterStmt->execute([$id, $activeTenantId]);
            $updatedRow = $afterStmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'id' => $id, 'receipt' => $updatedRow, 'message' => 'تم تحديث بيانات الإشعار بنجاح'], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'dismiss':
    case 'delete':
        try {
            $id = intval($_POST['id'] ?? $jsonData['id'] ?? 0);
            if (!$id) {
                echo json_encode(['success' => false, 'error' => 'معرّف الإشعار مطلوب']);
                exit;
            }
            $rStmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
            $rStmt->execute([$id, $activeTenantId]);
            $recRow = $rStmt->fetch(PDO::FETCH_ASSOC);
            $oldVoucherNo = '';
            if ($recRow) {
                $oldVoucherNo = trim((string)($recRow['voucher_no'] ?? ''));
                if (!empty($oldVoucherNo)) {
                    reverseInboundVoucherEffects($pdo, $activeTenantId, $recRow);
                }
                // Record permanent local tombstone so Cloud Sync NEVER re-imports this deleted receipt
                try {
                    $pdo->exec("CREATE TABLE IF NOT EXISTS inbound_deleted_refs (ref_key VARCHAR(180) PRIMARY KEY, deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                    $insTmb = $pdo->prepare("INSERT IGNORE INTO inbound_deleted_refs (ref_key) VALUES (?)");
                    $delTrClean = preg_replace('/\D/', '', (string)($recRow['transfer_no'] ?? ''));
                    if (strlen($delTrClean) >= 7) $insTmb->execute(['ref:' . $delTrClean]);
                    $delImgBase = basename(trim((string)($recRow['receipt_image'] ?? '')));
                    if ($delImgBase !== '') $insTmb->execute(['img:' . $delImgBase]);
                    if ($oldVoucherNo !== '') $insTmb->execute(['v:' . $oldVoucherNo]);
                } catch (Exception $eTmbIns) {}
            }
            // Also delete any receipts / single_receipts / single_payments referencing this inboundReceiptId
            foreach (['receipts', 'single_receipts', 'single_payments'] as $delRefTbl) {
                try {
                    $pdo->prepare("DELETE FROM {$delRefTbl} WHERE tenant_id = ? AND JSON_UNQUOTE(JSON_EXTRACT(data, '$.inboundReceiptId')) = ?")->execute([$activeTenantId, (string)$id]);
                } catch (Throwable $ignoreDel) {}
            }

            $stmt = $pdo->prepare("DELETE FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$id, $activeTenantId]);
            echo json_encode([
                'success' => true,
                'deleted_voucher_no' => $oldVoucherNo,
                'message' => 'تم حذف الإشعار وسنده المرتبط من الصندوق والحسابات'
            ]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'assign_customer_by_code':
        try {
            $id = intval($_POST['id'] ?? $jsonData['id'] ?? 0);
            $codeOrName = trim($_POST['customer_code'] ?? $jsonData['customer_code'] ?? '');
            $customWaPhone = trim($_POST['customer_phone'] ?? $jsonData['customer_phone'] ?? '');
            $linkSenderPhone = !empty($_POST['link_sender_phone']) || !empty($jsonData['link_sender_phone']);

            if (!$id || empty($codeOrName)) {
                echo json_encode(['success' => false, 'error' => 'معرّف الإشعار وكود/اسم العميل مطلوبان']);
                exit;
            }

            $rStmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
            $rStmt->execute([$id, $activeTenantId]);
            $recRow = $rStmt->fetch(PDO::FETCH_ASSOC);
            if (!$recRow) {
                echo json_encode(['success' => false, 'error' => 'الإشعار غير موجود']);
                exit;
            }

            $senderPhone = trim((string)($recRow['sender_phone'] ?? $recRow['customer_phone'] ?? ''));
            $resolved = resolveInboundCustomer($pdo, $activeTenantId, $codeOrName, $codeOrName, '', $codeOrName);
            if (empty($resolved['row']) || empty($resolved['id'])) {
                echo json_encode([
                    'success' => false,
                    'invalid_pin' => !empty($resolved['invalid_pin']),
                    'error' => !empty($resolved['invalid_pin'])
                        ? 'الرقم السري (الباسورد) غير صحيح. يرجى إدخال الرقم السري الصحيح (آخر 3 أرقام من واتساب العميل + الرمز السري).'
                        : ('لم يتم العثور على عميل مسجل بهذا الكود أو الاسم: ' . $codeOrName)
                ]);
                exit;
            }

            $targetCustRow = $resolved['row'];
            $targetCustObj = json_decode($targetCustRow['data'], true) ?: [];
            $isTargetSupplier = (($resolved['row']['_entity_type'] ?? '') === 'supplier');
            $targetCustId = $isTargetSupplier
                ? ('supp-' . preg_replace('/^(cust|supp)-/', '', (string)$resolved['id']))
                : $resolved['id'];
            $targetCustName = $resolved['name'];

            // If user provided/updated customer's WhatsApp phone number, save it immediately to customer/supplier record in DB
            $custUpdatedInDb = false;
            if (!empty($customWaPhone) && strlen(preg_replace('/\D/', '', $customWaPhone)) >= 7) {
                $targetCustObj['whatsapp'] = $customWaPhone;
                if (empty($targetCustObj['phone'])) {
                    $targetCustObj['phone'] = $customWaPhone;
                }
                $custUpdatedInDb = true;
            }

            // Optionally link sender's phone to customer/supplier subPhones so future receipts from this phone route automatically
            $linkedPhoneMsg = '';
            if ($linkSenderPhone && !empty($senderPhone) && strlen(preg_replace('/\D/', '', $senderPhone)) >= 7) {
                $cleanSender = preg_replace('/\D/', '', $senderPhone);
                $last9Sender = substr($cleanSender, -9);
                $subPhones = isset($targetCustObj['subPhones']) && is_array($targetCustObj['subPhones']) ? $targetCustObj['subPhones'] : [];
                $alreadyLinked = false;
                foreach ($subPhones as $sp) {
                    $spNum = is_array($sp) ? ($sp['phone'] ?? '') : (string)$sp;
                    $spDigits = preg_replace('/\D/', '', $spNum);
                    if ($spDigits === $cleanSender || (strlen($spDigits) >= 9 && substr($spDigits, -9) === $last9Sender)) {
                        $alreadyLinked = true;
                        break;
                    }
                }
                if (!$alreadyLinked) {
                    $subPhones[] = [
                        'phone' => $senderPhone,
                        'label' => 'مرسل إشعار #' . $id,
                        'canSendReceipts' => true,
                        'canCheckBalance' => true,
                        'canViewStatement' => true
                    ];
                    $targetCustObj['subPhones'] = $subPhones;
                    $custUpdatedInDb = true;
                    $linkedPhoneMsg = ' + تم ربط رقم المرسل (' . $senderPhone . ') بحساب ' . ($isTargetSupplier ? 'المورد' : 'العميل') . ' تلقائياً';
                }
            }
            if ($custUpdatedInDb) {
                $targetPartyTbl = $isTargetSupplier ? 'suppliers' : 'customers';
                $updSub = $pdo->prepare("UPDATE {$targetPartyTbl} SET data = ? WHERE id = ? AND tenant_id = ?");
                $updSub->execute([json_encode($targetCustObj, JSON_UNESCAPED_UNICODE), $targetCustRow['id'], $activeTenantId]);
            }

            // Reverse old customer/supplier balance & old bank balance atomically across single_receipts, single_payments, and receipts
            $oldVoucherNo = trim((string)($recRow['voucher_no'] ?? ''));
            if (!empty($oldVoucherNo)) {
                reverseInboundVoucherEffects($pdo, $activeTenantId, $recRow);
            }

            $effectiveStatus = $recRow['status'];
            if ($effectiveStatus === 'duplicate_rejected' && !empty($recRow['transfer_no'])) {
                if (reassignMisroutedInboundConflictIfDifferentCustomer($pdo, $activeTenantId, $recRow['transfer_no'], $id, $targetCustId, $targetCustName)) {
                    $effectiveStatus = 'verified';
                }
            }

            // Update receipt customer_id and customer_name
            $newNotes = trim((string)($recRow['notes'] ?? ''));
            if ($effectiveStatus === 'verified') {
                $newNotes = preg_replace('/\s*\|\s*⚠️ كشف تكرار مالي:.*$/u', '', $newNotes);
            }
            $codeBadge = $resolved['matched_code'] ?? $codeOrName;
            $routeNote = '🎯 توجيه لحساب: ' . $targetCustName . ' (كود: ' . $codeBadge . ')';
            if (mb_strpos($newNotes, $routeNote) === false) {
                $newNotes = !empty($newNotes) ? ($newNotes . ' | ' . $routeNote) : $routeNote;
            }

            $effectivePhone = !empty($customWaPhone) ? $customWaPhone : ($targetCustObj['whatsapp'] ?: ($targetCustObj['phone'] ?: $senderPhone));
            $uStmt = $pdo->prepare("UPDATE inbound_bank_receipts SET customer_id = ?, customer_name = ?, customer_phone = ?, status = ?, voucher_no = NULL, notes = ? WHERE id = ? AND tenant_id = ?");
            $uStmt->execute([$targetCustId, $targetCustName, $effectivePhone, $effectiveStatus, $newNotes, $id, $activeTenantId]);

            $postRes = postInboundReceiptToAccounts($pdo, $id, [
                'force_post' => true,
                'notify_customer_whatsapp' => true
            ]);
            notifyRegisteredManagersForReceipt($pdo, $activeTenantId, [
                'customer_name' => $targetCustName,
                'sender_phone' => $senderPhone ?: $effectivePhone,
                'amount' => (float)($recRow['amount'] ?? 0),
                'currency' => $recRow['currency'] ?? 'SDG',
                'transfer_no' => $recRow['transfer_no'] ?? '',
                'bank_name' => $postRes['bank_name'] ?? ($recRow['bank_name'] ?? 'بنك الخرطوم'),
                'voucher_no' => $postRes['voucher_no'] ?? '',
                'approval_mode' => $postRes['approval_mode'] ?? 'auto_post',
                'receipt_image' => $recRow['receipt_image'] ?? '',
                'wa_slot' => intval($recRow['wa_slot'] ?? 1),
                'direction' => $recRow['direction'] ?? 'inbound',
                'event' => 'assign_customer_by_code'
            ]);
            $waNotifNote = !empty($postRes['whatsapp_notified']) ? ' + 📲 تم إرسال إشعار واتساب للعميل' : '';
            echo json_encode([
                'success' => true,
                'customer_id' => $targetCustId,
                'customer_name' => $targetCustName,
                'customer_phone' => $effectivePhone,
                'whatsapp_notified' => !empty($postRes['whatsapp_notified']),
                'posting' => $postRes,
                'customer' => $postRes['customer'] ?? $targetCustObj,
                'message' => '✅ تم توجيه الإشعار وتنزيله في حساب (' . $targetCustName . ') بنجاح' . $linkedPhoneMsg . $waNotifNote
            ]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'assign_batch_by_code':
        try {
            $receiptIds = $_POST['receipt_ids'] ?? $jsonData['receipt_ids'] ?? [];
            $codeOrName = trim($_POST['customer_code'] ?? $jsonData['customer_code'] ?? '');
            if (empty($receiptIds) || !is_array($receiptIds) || empty($codeOrName)) {
                echo json_encode(['success' => false, 'error' => 'قائمة الإشعارات والباسورد/الكود مطلوبان']);
                exit;
            }

            $resolved = resolveInboundCustomer($pdo, $activeTenantId, $codeOrName, $codeOrName, '', $codeOrName);
            if (empty($resolved['row']) || empty($resolved['id'])) {
                echo json_encode([
                    'success' => false,
                    'invalid_pin' => !empty($resolved['invalid_pin']),
                    'error' => !empty($resolved['invalid_pin'])
                        ? 'الرقم السري (الباسورد) غير صحيح. يرجى إرسال الرقم السري الصحيح (آخر 3 أرقام من واتساب العميل + الرمز السري).'
                        : ('لم يتم العثور على حساب بهذا الباسورد أو الكود: ' . $codeOrName)
                ]);
                exit;
            }

            $targetCustId = (($resolved['row']['_entity_type'] ?? '') === 'supplier')
                ? ('supp-' . preg_replace('/^(cust|supp)-/', '', (string)$resolved['id']))
                : $resolved['id'];
            $targetCustName = $resolved['name'];
            $codeBadge = $resolved['matched_code'] ?? $codeOrName;
            $updatedCount = 0;
            $lastBankName = 'بنك الخرطوم';
            $lastBalanceLabel = '';
            $lastApprovalMode = 'auto_post';

            foreach ($receiptIds as $rawId) {
                $id = (int)$rawId;
                if ($id <= 0) continue;
                $rStmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
                $rStmt->execute([$id, $activeTenantId]);
                $recRow = $rStmt->fetch(PDO::FETCH_ASSOC);
                if (!$recRow) continue;

                // Reverse old party & bank balance atomically if it was already posted
                $oldVoucherNo = trim((string)($recRow['voucher_no'] ?? ''));
                $oldAmt = (float)($recRow['amount'] ?? 0);
                if (!empty($oldVoucherNo)) {
                    reverseInboundVoucherEffects($pdo, $activeTenantId, $recRow);
                }

                // If this receipt was marked duplicate_rejected because of an earlier misrouted receipt on a DIFFERENT customer, reassign it now!
                $effectiveStatus = $recRow['status'];
                if ($effectiveStatus === 'duplicate_rejected' && !empty($recRow['transfer_no'])) {
                    if (reassignMisroutedInboundConflictIfDifferentCustomer($pdo, $activeTenantId, $recRow['transfer_no'], $id, $targetCustId, $targetCustName)) {
                        $effectiveStatus = 'verified';
                    }
                }

                $newNotes = trim((string)($recRow['notes'] ?? ''));
                if ($effectiveStatus === 'verified') {
                    $newNotes = preg_replace('/\s*\|\s*⚠️ كشف تكرار مالي:.*$/u', '', $newNotes);
                }
                $routeNote = '🎯 توجيه بالباسورد لحساب: ' . $targetCustName . ' (' . $codeBadge . ')';
                if (mb_strpos($newNotes, $routeNote) === false) {
                    $newNotes = !empty($newNotes) ? ($newNotes . ' | ' . $routeNote) : $routeNote;
                }

                $uStmt = $pdo->prepare("UPDATE inbound_bank_receipts SET customer_id = ?, customer_name = ?, status = ?, voucher_no = NULL, notes = ? WHERE id = ? AND tenant_id = ?");
                $uStmt->execute([$targetCustId, $targetCustName, $effectiveStatus, $newNotes, $id, $activeTenantId]);

                if ($effectiveStatus !== 'duplicate_rejected' && $oldAmt > 0 && strlen(preg_replace('/\D+/', '', (string)($recRow['transfer_no'] ?? ''))) >= 7) {
                    $postRes = postInboundReceiptToAccounts($pdo, $id);
                    if (!empty($postRes['approval_mode'])) {
                        $lastApprovalMode = $postRes['approval_mode'];
                    }
                    if (!empty($postRes['bank_name'])) {
                        $lastBankName = $postRes['bank_name'];
                    }
                    if (!empty($postRes['new_balance_label'])) {
                        $lastBalanceLabel = $postRes['new_balance_label'];
                    }
                    notifyRegisteredManagersForReceipt($pdo, $activeTenantId, [
                        'customer_name' => $targetCustName,
                        'sender_phone' => $recRow['sender_phone'] ?? $recRow['customer_phone'] ?? '',
                        'amount' => $oldAmt,
                        'currency' => $recRow['currency'] ?? 'SDG',
                        'transfer_no' => $recRow['transfer_no'] ?? '',
                        'bank_name' => $postRes['bank_name'] ?? ($recRow['bank_name'] ?? 'بنك الخرطوم'),
                        'voucher_no' => $postRes['voucher_no'] ?? '',
                        'approval_mode' => $postRes['approval_mode'] ?? 'auto_post',
                        'receipt_image' => $recRow['receipt_image'] ?? '',
                        'wa_slot' => intval($recRow['wa_slot'] ?? 1),
                        'direction' => $recRow['direction'] ?? 'inbound',
                        'event' => 'assign_batch_by_code'
                    ]);
                }
                $updatedCount++;
            }

            echo json_encode([
                'success' => true,
                'updated_count' => $updatedCount,
                'customer_id' => $targetCustId,
                'customer_name' => $targetCustName,
                'bank_name' => $lastBankName,
                'new_balance_label' => $lastBalanceLabel,
                'approval_mode' => $lastApprovalMode,
                'message' => ($lastApprovalMode === 'review_first')
                    ? ('⏳ تم توجيه (' . $updatedCount . ') إشعار بنكي لحساب (' . $targetCustName . ') وهو الآن قيد المراجعة.')
                    : ('✅ تم توجيه (' . $updatedCount . ') إشعار بنكي إلى حساب (' . $targetCustName . ') بنجاح!')
            ]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'bind_wa_session':
        $bridgeDirSess = dirname(__DIR__) . '/uploads/qr_bridge/';
        if (!is_dir($bridgeDirSess)) @mkdir($bridgeDirSess, 0777, true);
        $chSess = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['channel'] ?? $jsonData['channel'] ?? ''));
        if (!empty($jsonData['unbind'])) {
            $mapFile = $bridgeDirSess . 'wa_sender_map_' . intval($activeTenantId) . '.json';
            if (is_file($mapFile)) {
                $sMap = json_decode(@file_get_contents($mapFile), true) ?: [];
                foreach ($sMap as $k => $v) { if (($v['channel'] ?? '') === $chSess) unset($sMap[$k]); }
                @file_put_contents($mapFile, json_encode($sMap, JSON_UNESCAPED_UNICODE));
            }
            @unlink($bridgeDirSess . 'session_' . $chSess . '.json');
            @unlink($bridgeDirSess . 'bridge_' . $chSess . '.json');
            $actF = $bridgeDirSess . 'active_tenant_session_' . intval($activeTenantId) . '.json';
            if (is_file($actF)) {
                $actD = json_decode(@file_get_contents($actF), true) ?: [];
                if (($actD['channel'] ?? '') === $chSess || empty($chSess)) @unlink($actF);
            }
            echo json_encode(['success' => true]);
            break;
        }
        $sessMeta = [
            'channel' => $chSess,
            'tenant_id' => $activeTenantId,
            'customer_id' => trim((string)($jsonData['customer_id'] ?? '')),
            'customer_name' => trim((string)($jsonData['customer_name'] ?? '')),
            'bank_id' => trim((string)($jsonData['bank_id'] ?? '')),
            'bank_name' => trim((string)($jsonData['bank_name'] ?? '')),
            'updated_at' => time()
        ];
        if ($chSess !== '') {
            @file_put_contents($bridgeDirSess . 'session_' . $chSess . '.json', json_encode($sessMeta, JSON_UNESCAPED_UNICODE));
            @file_put_contents($bridgeDirSess . 'active_tenant_session_' . intval($activeTenantId) . '.json', json_encode($sessMeta, JSON_UNESCAPED_UNICODE));
        }
        $waPhone = '';
        $waUserIds = ['wa_tenant_' . intval($activeTenantId)];
        if (intval($activeTenantId) === 1 || intval($activeTenantId) === 12) $waUserIds[] = 'default-saas-admin';
        foreach ($waUserIds as $wuid) {
            $credF = dirname(__DIR__) . '/baileys_auth_' . $wuid . '/creds.json';
            if ($waPhone === '' && is_file($credF)) {
                $credJ = json_decode((string)@file_get_contents($credF), true);
                if (!empty($credJ['me']['id'])) {
                    $candC = preg_replace('/\D+/', '', explode(':', explode('@', (string)$credJ['me']['id'])[0])[0]);
                    if (strlen($candC) >= 7) { $waPhone = $candC; break; }
                }
            }
        }
        if ($waPhone === '') {
            try {
                $stW = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
                $stW->execute(['tenant_' . intval($activeTenantId) . '_wa_channel_phones']);
                if ($rvW = $stW->fetchColumn()) {
                    foreach ((json_decode((string)$rvW, true) ?: []) as $phV) {
                        $d = preg_replace('/\D+/', '', (string)$phV);
                        if (strlen($d) >= 8) { $waPhone = $d; break; }
                    }
                }
            } catch (Throwable $e) {}
        }
        if ($waPhone === '') {
            foreach ($waUserIds as $wuid) {
                $chSt = @curl_init('http://127.0.0.1:3001/wa/status?userId=' . urlencode($wuid));
                if ($chSt) {
                    curl_setopt_array($chSt, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_TIMEOUT => 1]);
                    $stWa = @curl_exec($chSt); curl_close($chSt);
                    if ($stWa) {
                        $waJson = json_decode($stWa, true);
                        $candP = preg_replace('/\D+/', '', (string)($waJson['phoneNumber'] ?? ''));
                        if (strlen($candP) >= 7) { $waPhone = $candP; break; }
                    }
                }
            }
        }
        if ($waPhone === '' && PHP_OS_FAMILY === 'Windows') {
            $chSync = curl_init('https://elsajana.com/api/inbound_receipts.php?action=bind_wa_session&tenant_id=' . intval($activeTenantId));
            curl_setopt_array($chSync, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(array_merge($jsonData ?: [], ['channel' => $chSess])), CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Local-Sync-Secret: ' . $__internalSecretInb], CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_TIMEOUT => 3]);
            $remBind = @curl_exec($chSync); curl_close($chSync);
            if ($waPhone === '' && $remBind) { $rbJ = json_decode($remBind, true); if (!empty($rbJ['wa_phone'])) $waPhone = preg_replace('/\D+/', '', (string)$rbJ['wa_phone']); }
        }
        echo json_encode(['success' => true, 'wa_phone' => $waPhone, 'session' => $sessMeta]);
        break;

    case 'whatsapp_statement_request':
        try {
            $msgText = trim((string)($_GET['message_text'] ?? $_POST['message_text'] ?? $jsonData['message_text'] ?? $_GET['message'] ?? $_POST['message'] ?? $jsonData['message'] ?? $_GET['text'] ?? $_POST['text'] ?? $jsonData['text'] ?? ''));
            $senderPhone = trim((string)($_GET['sender_phone'] ?? $_POST['sender_phone'] ?? $jsonData['sender_phone'] ?? ''));
            $senderName = trim((string)($_GET['sender_name'] ?? $_POST['sender_name'] ?? $jsonData['sender_name'] ?? ''));
            if (preg_match('/(?:#SESSION_|جلسة_)([a-zA-Z0-9_-]+)/ui', $msgText, $mSess)) {
                $chSess = $mSess[1];
                $bridgeDirSess = dirname(__DIR__) . '/uploads/qr_bridge/';
                if (!is_dir($bridgeDirSess)) @mkdir($bridgeDirSess, 0777, true);
                $mapFile = $bridgeDirSess . 'wa_sender_map_' . intval($activeTenantId) . '.json';
                $sMap = is_file($mapFile) ? (json_decode(@file_get_contents($mapFile), true) ?: []) : [];
                $sDigits = substr(preg_replace('/\D+/', '', $senderPhone), -9);
                $sessInfo = is_file($bridgeDirSess . 'session_' . $chSess . '.json') ? (json_decode(@file_get_contents($bridgeDirSess . 'session_' . $chSess . '.json'), true) ?: []) : [];
                if ($sDigits !== '') $sMap[$sDigits] = ['channel' => $chSess, 'ts' => time(), 'customer_name' => $sessInfo['customer_name'] ?? ''];
                @file_put_contents($mapFile, json_encode($sMap, JSON_UNESCAPED_UNICODE));
                $bFile = $bridgeDirSess . 'bridge_' . $chSess . '.json';
                $bState = is_file($bFile) ? (json_decode(@file_get_contents($bFile), true) ?: []) : ['channel' => $chSess, 'scans' => [], 'receipts' => []];
                $bState['mobileConnectedAt'] = round(microtime(true) * 1000);
                $bState['waBoundPhone'] = $sDigits;
                $bState['waBoundAt'] = time();
                @file_put_contents($bFile, json_encode($bState, JSON_UNESCAPED_UNICODE));
                $cLbl = !empty($sessInfo['customer_name']) ? (' للعميل *' . $sessInfo['customer_name'] . '*') : '';
                $bLbl = !empty($sessInfo['bank_name']) ? (' (' . $sessInfo['bank_name'] . ')') : '';
                echo json_encode(['success' => true, 'matched' => true, 'reply_text' => "🔗 *تم ربط جلسة الواتساب بشاشة الكمبيوتر بنجاح{$cLbl}{$bLbl}!*\nأرسل أو حوّل الآن مجموعة الإشعارات هنا، وستفتح أمامك مباشرة في الشاشة ثلاثية الأعمدة للفحص بالذكاء الاصطناعي والمراجعة والحفظ."], JSON_UNESCAPED_UNICODE);
                break;
            }
            $stmtResult = handleWhatsAppStatementRequest($pdo, $activeTenantId, $msgText, $senderPhone, $senderName);
            echo json_encode($stmtResult, JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'link_saved_voucher':
        try {
            $rawIds = $_POST['ids'] ?? $jsonData['ids'] ?? [];
            if (!is_array($rawIds)) $rawIds = array_filter(array_map('intval', explode(',', (string)$rawIds)));
            $ids = array_values(array_filter(array_map('intval', $rawIds), fn($x) => $x > 0));
            $vNoLink = trim((string)($_POST['voucher_no'] ?? $jsonData['voucher_no'] ?? ''));
            $cIdLink = trim((string)($_POST['customer_id'] ?? $jsonData['customer_id'] ?? ''));
            $cNmLink = trim((string)($_POST['customer_name'] ?? $jsonData['customer_name'] ?? ''));
            $bIdLink = preg_replace('/^bank-/i', '', trim((string)($_POST['bank_id'] ?? $jsonData['bank_id'] ?? '')));
            $bNmLink = trim((string)($_POST['bank_name'] ?? $jsonData['bank_name'] ?? ''));
            $dirLink = strtolower(trim((string)($_POST['direction'] ?? $jsonData['direction'] ?? '')));
            $suppressLinkNotify = !empty($_POST['suppress_whatsapp_notify']) || !empty($jsonData['suppress_whatsapp_notify']);
            $waNotifiedParties = 0;
            if (!empty($ids) && $vNoLink !== '') {
                // Only notify rows that were not already verified with the same voucher_no (idempotent notification)
                $ph = implode(',', array_fill(0, count($ids), '?'));
                $preChk = $pdo->prepare("SELECT id FROM inbound_bank_receipts WHERE tenant_id = ? AND id IN ($ph) AND (status != 'verified' OR voucher_no IS NULL OR voucher_no = '' OR voucher_no != ?)");
                $preChk->execute(array_merge([(string)$activeTenantId], $ids, [$vNoLink]));
                $newlyApprovedIds = array_map('intval', $preChk->fetchAll(PDO::FETCH_COLUMN) ?: []);

                $setClauses = ["status = 'verified'", "issue_reason = NULL", "voucher_no = ?"];
                $updParams = [$vNoLink];
                if ($cIdLink !== '') { $setClauses[] = "customer_id = ?"; $updParams[] = $cIdLink; }
                if ($cNmLink !== '') { $setClauses[] = "customer_name = ?"; $updParams[] = $cNmLink; }
                if ($bIdLink !== '') { $setClauses[] = "bank_code = ?"; $updParams[] = $bIdLink; }
                if ($bNmLink !== '') { $setClauses[] = "bank_name = ?"; $updParams[] = $bNmLink; }
                if (in_array($dirLink, ['inbound', 'outbound'], true)) { $setClauses[] = "direction = ?"; $updParams[] = $dirLink; }
                $setClauses[] = "updated_at = NOW()";
                $sqlL = "UPDATE inbound_bank_receipts SET " . implode(', ', $setClauses) . " WHERE tenant_id = ? AND id IN ($ph)";
                $pdo->prepare($sqlL)->execute(array_merge($updParams, [(string)$activeTenantId], $ids));

                if (!$suppressLinkNotify && !empty($newlyApprovedIds)) {
                    try {
                        $waNotifiedParties = sendConsolidatedApprovalWhatsAppNotification($pdo, $activeTenantId, $newlyApprovedIds);
                    } catch (Throwable $notifyErr) {}
                }
            }
            echo json_encode([
                'success' => true,
                'linked_count' => count($ids),
                'voucher_no' => $vNoLink,
                'whatsapp_notified_parties' => $waNotifiedParties
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'rejected_audit_log':
        try {
            $limit = max(1, min(200, (int)($_GET['limit'] ?? 50)));
            $items = getRejectedInboundReceiptAudit($pdo, $activeTenantId, $limit);
            echo json_encode(['success' => true, 'count' => count($items), 'items' => $items], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'reject_receipt':
        try {
            $rawIds = $_POST['ids'] ?? $jsonData['ids'] ?? [];
            $singleId = intval($_POST['id'] ?? $jsonData['id'] ?? 0);
            if (!is_array($rawIds)) $rawIds = array_filter(array_map('intval', explode(',', (string)$rawIds)));
            if ($singleId > 0) $rawIds[] = $singleId;
            $rejIds = array_values(array_unique(array_filter(array_map('intval', $rawIds), fn($v) => $v > 0)));
            if (empty($rejIds)) {
                echo json_encode(['success' => false, 'error' => 'معرّف الإشعار مطلوب للرفض'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $reason = trim((string)($_POST['reason'] ?? $jsonData['reason'] ?? 'لم يطابق شروط الاعتماد المالي'));
            if ($reason === '') $reason = 'لم يطابق شروط الاعتماد المالي';
            $notifyCust = !isset($jsonData['notify_customer']) ? true : (bool)$jsonData['notify_customer'];
            $rejectedDone = [];
            foreach ($rejIds as $rid) {
                $rStmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
                $rStmt->execute([$rid, $activeTenantId]);
                $recRow = $rStmt->fetch(PDO::FETCH_ASSOC);
                if (!$recRow) continue;
                if (!empty($recRow['voucher_no'])) {
                    reverseInboundVoucherEffects($pdo, $activeTenantId, $recRow);
                }
                $oldNotes = trim((string)($recRow['notes'] ?? ''));
                $rejTag = '🚫 مرفوض من الإدارة: ' . $reason;
                $newNotes = $oldNotes !== '' ? ($oldNotes . ' | ' . $rejTag) : $rejTag;
                $pdo->prepare("UPDATE inbound_bank_receipts SET status = 'rejected', issue_reason = 'rejected_by_management', voucher_no = NULL, notes = ?, approval_notified_at = NULL, updated_at = NOW() WHERE id = ? AND tenant_id = ?")
                    ->execute([$newNotes, $rid, $activeTenantId]);
                logGovernanceAuditEvent($pdo, $activeTenantId, 'receipt_rejected', [
                    'actor_role' => 'admin',
                    'actor_phone' => (string)($recRow['sender_phone'] ?? $recRow['customer_phone'] ?? ''),
                    'entity_id' => (string)($recRow['customer_id'] ?? ''),
                    'entity_name' => (string)($recRow['customer_name'] ?? ''),
                    'receipt_id' => $rid,
                    'direction' => (string)($recRow['direction'] ?? 'inbound'),
                    'wa_slot' => intval($recRow['wa_slot'] ?? 1),
                    'amount' => (float)($recRow['amount'] ?? 0),
                    'status' => 'rejected',
                    'details' => ['reason' => $reason, 'transfer_no' => $recRow['transfer_no'] ?? '']
                ]);
                $rejectedDone[] = $rid;
            }
            $waNotified = 0;
            if ($notifyCust && !empty($rejectedDone)) {
                try {
                    $waNotified = sendConsolidatedApprovalWhatsAppNotification($pdo, $activeTenantId, [], $rejectedDone);
                } catch (Throwable $rejWaErr) {
                    logGovernanceErrorEvent($pdo, $activeTenantId, 'reject_receipt_notify', $rejWaErr->getMessage(), ['ids' => $rejectedDone]);
                }
            }
            echo json_encode([
                'success' => true,
                'rejected_count' => count($rejectedDone),
                'rejected_ids' => $rejectedDone,
                'whatsapp_notified_parties' => $waNotified,
                'message' => '🚫 تم رفض (' . count($rejectedDone) . ') إشعار وتحديث السجل بنجاح'
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            logGovernanceErrorEvent($pdo, $activeTenantId, 'reject_receipt', $e->getMessage());
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'process_wa_outbox':
        try {
            $scopeTid = ($_GET['all_tenants'] ?? $jsonData['all_tenants'] ?? '') === '1' ? 'all' : $activeTenantId;
            $limit = max(1, min(50, intval($_GET['limit'] ?? $jsonData['limit'] ?? 15)));
            $res = processDueWhatsAppOutboxMessages($pdo, $scopeTid, $limit);
            echo json_encode(array_merge(['success' => true, 'contract_version' => MAGAIEES_WA_GOVERNANCE_CONTRACT_VERSION], $res), JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            logGovernanceErrorEvent($pdo, $activeTenantId, 'process_wa_outbox', $e->getMessage());
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'governance_audit_log':
        try {
            ensureInboundGovernanceTables($pdo);
            $limit = max(1, min(200, intval($_GET['limit'] ?? 50)));
            $stA = $pdo->prepare("SELECT * FROM inbound_governance_audit WHERE tenant_id = ? ORDER BY id DESC LIMIT {$limit}");
            $stA->execute([(string)$activeTenantId]);
            $rowsA = $stA->fetchAll(PDO::FETCH_ASSOC) ?: [];
            echo json_encode(['success' => true, 'contract_version' => MAGAIEES_WA_GOVERNANCE_CONTRACT_VERSION, 'count' => count($rowsA), 'items' => $rowsA], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'governance_health':
        try {
            ensureInboundGovernanceTables($pdo);
            $tidInt = (int)$activeTenantId;
            $roleFilter = trim((string)($_GET['actor_role'] ?? ''));
            $eventFilter = trim((string)($_GET['event_type'] ?? ''));

            // 1. Live 4-Channel WhatsApp Health Probe (local Baileys + creds.json fallback)
            $channels = [];
            for ($sl = 1; $sl <= 4; $sl++) {
                $uid = 'wa_tenant_' . $tidInt . ($sl > 1 ? ('_' . $sl) : '');
                $chState = ['slot' => $sl, 'userId' => $uid, 'connected' => false, 'status' => 'DISCONNECTED', 'phoneNumber' => ''];
                $chS = @curl_init('http://127.0.0.1:3001/wa/status?userId=' . urlencode($uid));
                if ($chS) {
                    curl_setopt_array($chS, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_TIMEOUT => 2]);
                    $resS = @curl_exec($chS); @curl_close($chS);
                    $jsS = is_string($resS) ? json_decode($resS, true) : null;
                    if (is_array($jsS)) {
                        $stUp = strtoupper((string)($jsS['status'] ?? 'DISCONNECTED'));
                        $chState['status'] = $stUp;
                        $chState['connected'] = (!empty($jsS['connected']) || !empty($jsS['isConnected']) || $stUp === 'CONNECTED' || $stUp === 'AUTHENTICATED');
                        $chState['phoneNumber'] = preg_replace('/\D+/', '', (string)($jsS['phoneNumber'] ?? ''));
                    }
                }
                if ($chState['phoneNumber'] === '') {
                    $credFile = dirname(__DIR__) . '/baileys_auth_' . $uid . '/creds.json';
                    if (is_file($credFile)) {
                        $cj = json_decode((string)@file_get_contents($credFile), true);
                        if (!empty($cj['me']['id'])) {
                            $chState['phoneNumber'] = preg_replace('/\D+/', '', explode(':', explode('@', (string)$cj['me']['id'])[0])[0]);
                        }
                    }
                }
                $channels[] = $chState;
            }

            // 2. Live Mirror Stats & Today's Financial Receipts Governance KPIs
            $mirrorStatsFile = dirname(__DIR__) . '/uploads/receipts_inbox/' . $tidInt . '/mirror_stats_' . $tidInt . '.json';
            $mirrorStats = is_file($mirrorStatsFile) ? (json_decode((string)@file_get_contents($mirrorStatsFile), true) ?: ['received' => 0, 'mirrored' => 0]) : ['received' => 0, 'mirrored' => 0];
            $todayStats = [
                'total_today' => 0, 'verified_today' => 0, 'awaiting_today' => 0,
                'rejected_today' => 0, 'duplicate_today' => 0,
                'inbound_sum_today' => 0.0, 'outbound_count_today' => 0, 'outbound_sum_today' => 0.0
            ];
            try {
                $stT = $pdo->prepare("SELECT
                    COUNT(*) AS total_today,
                    SUM(CASE WHEN status IN ('verified','reconciled') AND voucher_no IS NOT NULL AND voucher_no != '' THEN 1 ELSE 0 END) AS verified_today,
                    SUM(CASE WHEN status = 'pending' OR issue_reason = 'awaiting_posting_approval' THEN 1 ELSE 0 END) AS awaiting_today,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_today,
                    SUM(CASE WHEN status = 'duplicate_rejected' THEN 1 ELSE 0 END) AS duplicate_today,
                    SUM(CASE WHEN COALESCE(direction,'inbound') = 'inbound' AND status IN ('verified','reconciled') THEN COALESCE(amount,0) ELSE 0 END) AS inbound_sum_today,
                    SUM(CASE WHEN COALESCE(direction,'inbound') = 'outbound' THEN 1 ELSE 0 END) AS outbound_count_today,
                    SUM(CASE WHEN COALESCE(direction,'inbound') = 'outbound' AND status IN ('verified','reconciled') THEN COALESCE(amount,0) ELSE 0 END) AS outbound_sum_today
                    FROM inbound_bank_receipts WHERE tenant_id = ? AND DATE(created_at) = CURDATE()");
                $stT->execute([(string)$activeTenantId]);
                $tRow = $stT->fetch(PDO::FETCH_ASSOC);
                if (is_array($tRow)) {
                    foreach ($todayStats as $k => $def) {
                        $todayStats[$k] = is_float($def) ? (float)($tRow[$k] ?? 0) : (int)($tRow[$k] ?? 0);
                    }
                }
            } catch (Throwable $eToday) {}

            // 3. Outbox Counters + Latest 30 Outbox Rows
            $outboxStats = ['sent' => 0, 'pending' => 0, 'retry_pending' => 0, 'dead_letter' => 0];
            $stO = $pdo->prepare("SELECT status, COUNT(*) AS cnt FROM whatsapp_message_outbox WHERE tenant_id = ? GROUP BY status");
            $stO->execute([(string)$activeTenantId]);
            foreach ($stO->fetchAll(PDO::FETCH_ASSOC) ?: [] as $or) {
                $outboxStats[(string)$or['status']] = (int)$or['cnt'];
            }
            $stOI = $pdo->prepare("SELECT id, category, preferred_slot, used_slot, recipient_phone, LEFT(message_text, 160) AS message_preview, status, attempts, max_attempts, last_error, next_retry_at, sent_at, created_at FROM whatsapp_message_outbox WHERE tenant_id = ? ORDER BY id DESC LIMIT 30");
            $stOI->execute([(string)$activeTenantId]);
            $outboxItems = $stOI->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // 4. Recent Governance Errors + Audit Trail (Filterable)
            $stE = $pdo->prepare("SELECT id, component, severity, error_message, context_json, created_at FROM whatsapp_governance_errors WHERE tenant_id = ? ORDER BY id DESC LIMIT 25");
            $stE->execute([(string)$activeTenantId]);
            $recentErrors = $stE->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $auditWhere = "tenant_id = ?";
            $auditParams = [(string)$activeTenantId];
            if ($roleFilter !== '') { $auditWhere .= " AND actor_role = ?"; $auditParams[] = $roleFilter; }
            if ($eventFilter !== '') { $auditWhere .= " AND event_type = ?"; $auditParams[] = $eventFilter; }
            $stL = $pdo->prepare("SELECT id, event_type, actor_role, actor_phone, entity_type, entity_id, entity_name, receipt_id, voucher_no, direction, wa_slot, amount, status, details_json, created_at FROM inbound_governance_audit WHERE {$auditWhere} ORDER BY id DESC LIMIT 40");
            $stL->execute($auditParams);
            $recentAudit = $stL->fetchAll(PDO::FETCH_ASSOC) ?: [];

            echo json_encode([
                'success' => true,
                'server_time' => date('Y-m-d H:i:s'),
                'contract' => getWhatsAppGovernanceContractSpec(),
                'channels' => $channels,
                'mirror_stats' => $mirrorStats,
                'today_stats' => $todayStats,
                'outbox' => $outboxStats,
                'outbox_items' => $outboxItems,
                'recent_errors' => $recentErrors,
                'recent_audit' => $recentAudit
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'retry_outbox_item':
        try {
            ensureInboundGovernanceTables($pdo);
            $oid = intval($_POST['id'] ?? $jsonData['id'] ?? 0);
            if ($oid <= 0) {
                echo json_encode(['success' => false, 'error' => 'معرّف الرسالة مطلوب'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $pdo->prepare("UPDATE whatsapp_message_outbox SET status = 'retry_pending', attempts = 0, next_retry_at = NOW(), last_error = NULL WHERE id = ? AND tenant_id = ?")
                ->execute([$oid, (string)$activeTenantId]);
            $res = processDueWhatsAppOutboxMessages($pdo, (string)$activeTenantId, 5);
            echo json_encode(array_merge(['success' => true, 'outbox_id' => $oid], $res), JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'governance_footer':
        try {
            $recPhone = trim((string)($_POST['phone'] ?? $jsonData['phone'] ?? $_GET['phone'] ?? ''));
            $accMode = trim((string)($_POST['access_mode'] ?? $jsonData['access_mode'] ?? $_GET['access_mode'] ?? 'detailed'));
            $incBourse = !isset($_POST['include_bourse']) && !isset($jsonData['include_bourse'])
                ? true
                : (!empty($_POST['include_bourse']) || !empty($jsonData['include_bourse']));
            $cleanRec = normalizePhoneNumber($recPhone);
            $footerStr = buildWhatsAppGovernanceFooter($pdo, $activeTenantId, $cleanRec ?: $recPhone, $accMode, $incBourse);
            echo json_encode(['success' => true, 'footer' => $footerStr], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'footer' => "📌 *الخدمة الذاتية:* *ر* (الرصيد) | *ك* (كشف الحساب) | *ي* (اليومية)\n🌐 https://elsajana.com"], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'send_entity_welcome':
        try {
            ensureInboundGovernanceTables($pdo);
            $entType = strtolower(trim((string)($_POST['entity_type'] ?? $jsonData['entity_type'] ?? 'customer'))) === 'supplier' ? 'supplier' : 'customer';
            $entId = trim((string)($_POST['entity_id'] ?? $jsonData['entity_id'] ?? ''));
            $entName = trim((string)($_POST['name'] ?? $jsonData['name'] ?? ''));
            $entPhone = trim((string)($_POST['phone'] ?? $jsonData['phone'] ?? ''));
            $entPin = trim((string)($_POST['statement_pin'] ?? $jsonData['statement_pin'] ?? ''));
            $stmtModeInput = strtolower(trim((string)($_POST['statement_access_mode'] ?? $jsonData['statement_access_mode'] ?? '')));
            $stmtMode = $stmtModeInput;
            $rcptMode = strtolower(trim((string)($_POST['receipt_approval_mode'] ?? $jsonData['receipt_approval_mode'] ?? 'review_first')));
            $portalUrl = trim((string)($_POST['portal_url'] ?? $jsonData['portal_url'] ?? ''));
            $forceResend = !empty($_POST['force_resend']) || !empty($jsonData['force_resend']);
            $openingDebit = (float)($_POST['opening_debit'] ?? $jsonData['opening_debit'] ?? 0);
            $openingCredit = (float)($_POST['opening_credit'] ?? $jsonData['opening_credit'] ?? 0);
            $openingBalance = (float)($_POST['opening_balance'] ?? $jsonData['opening_balance'] ?? 0);
            $openingDebitFc = $_POST['opening_debit_fc'] ?? $jsonData['opening_debit_fc'] ?? null;
            $openingCreditFc = $_POST['opening_credit_fc'] ?? $jsonData['opening_credit_fc'] ?? null;
            $openingBalanceFc = $_POST['opening_balance_fc'] ?? $jsonData['opening_balance_fc'] ?? null;
            $openingBaseVersion = (int)($_POST['opening_base_version'] ?? $jsonData['opening_base_version'] ?? 0);
            $entCurrency = trim((string)($_POST['currency'] ?? $jsonData['currency'] ?? 'SDG')) ?: 'SDG';
            $entExRate = (float)($_POST['exchange_rate'] ?? $jsonData['exchange_rate'] ?? 0);

            // Hydrate authoritative opening balance & disabled status from DB record if present (prevents R1 bypass when caller omits statement_access_mode!)
            $dbEnt = [];
            if ($entId !== '') {
                try {
                    $entTbl = ($entType === 'supplier') ? 'suppliers' : 'customers';
                    $entCol = ($entType === 'supplier') ? 'supplier_id' : 'customer_id';
                    $stEnt = $pdo->prepare("SELECT data FROM `{$entTbl}` WHERE tenant_id = ? AND (frontend_id = ? OR {$entCol} = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                    $stEnt->execute([(int)$activeTenantId, $entId, $entId, $entId]);
                    $dbEntRaw = $stEnt->fetchColumn();
                    if ($dbEntRaw) {
                        $dbEnt = json_decode((string)$dbEntRaw, true) ?: [];
                        $dbMode = strtolower(trim((string)($dbEnt['statementAccessMode'] ?? '')));
                        if ($dbMode === 'disabled') {
                            $stmtMode = 'disabled';
                        } elseif ($stmtMode === '' && $dbMode !== '') {
                            $stmtMode = $dbMode;
                        }
                        if (abs($openingDebit) < 0.01 && abs($openingCredit) < 0.01 && abs($openingBalance) < 0.01) {
                            $openingDebit = (float)($dbEnt['openingDebit'] ?? 0);
                            $openingCredit = (float)($dbEnt['openingCredit'] ?? 0);
                            $openingBalance = (float)($dbEnt['openingBalance'] ?? ($dbEnt['opening_balance'] ?? 0));
                        }
                        if ($openingDebitFc === null && array_key_exists('openingDebitFc', $dbEnt)) $openingDebitFc = (float)$dbEnt['openingDebitFc'];
                        if ($openingCreditFc === null && array_key_exists('openingCreditFc', $dbEnt)) $openingCreditFc = (float)$dbEnt['openingCreditFc'];
                        if ($openingBalanceFc === null && array_key_exists('openingBalanceFc', $dbEnt)) $openingBalanceFc = (float)$dbEnt['openingBalanceFc'];
                        if ($openingBaseVersion <= 0 && !empty($dbEnt['_openingBaseVersion'])) $openingBaseVersion = (int)$dbEnt['_openingBaseVersion'];
                        if (!empty($dbEnt['currency'])) $entCurrency = (string)$dbEnt['currency'];
                        if ($entExRate <= 1 && !empty($dbEnt['exRate'])) $entExRate = (float)$dbEnt['exRate'];
                    }
                } catch (Throwable $eHyd) {}
            }
            if (!in_array($stmtMode, ['disabled', 'balance_only', 'detailed'], true)) {
                $stmtMode = 'detailed';
            }

            // R1: If account is set to "موقوف" (disabled) in request OR DB, do NOT send WhatsApp welcome messages
            $polW = loadWhatsAppStatementPolicy($pdo, $activeTenantId);
            $effectiveEntCheck = !empty($dbEnt) ? array_merge($dbEnt, ['statementAccessMode' => $stmtMode]) : ['statementAccessMode' => $stmtMode];
            if ($stmtMode === 'disabled' || isAccountFullyStoppedForWhatsApp($effectiveEntCheck, $polW)) {
                echo json_encode(['success' => true, 'dispatched' => false, 'skipped_disabled' => true, 'message' => 'الحساب موقوف على الواتساب — لم يتم إرسال الترحيب'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $cleanPhone = normalizePhoneNumber($entPhone);
            if (strlen(preg_replace('/\D+/', '', $cleanPhone)) < 8) {
                echo json_encode(['success' => false, 'error' => 'رقم الواتساب غير صالح لإرسال رسالة الترحيب'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            // Idempotency guard: prevent duplicate welcome messages on repeated saves unless force_resend is explicit
            if (!$forceResend && $entId !== '') {
                try {
                    $chkW = $pdo->prepare("SELECT id FROM inbound_governance_audit WHERE tenant_id = ? AND event_type = 'entity_registered_welcome' AND entity_id = ? AND status IN ('sent', 'dispatched', 'queued') AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) LIMIT 1");
                    $chkW->execute([(string)$activeTenantId, $entId]);
                    if ($chkW->fetchColumn()) {
                        echo json_encode(['success' => true, 'already_sent' => true, 'message' => 'تم إرسال رسالة الترحيب لهذا الحساب مسبقاً'], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                } catch (Throwable $eChkW) {}
            }

            // Resolve authoritative company name from tenants table
            $compTitle = trim((string)($_POST['company_name'] ?? $jsonData['company_name'] ?? ''));
            try {
                $tQ = $pdo->prepare("SELECT COALESCE(NULLIF(company_name, ''), name) FROM tenants WHERE id = ? LIMIT 1");
                $tQ->execute([(int)$activeTenantId]);
                $dbComp = trim((string)($tQ->fetchColumn() ?: ''));
                if ($dbComp !== '') $compTitle = $dbComp;
            } catch (Throwable $eTc) {
                try {
                    $tQ2 = $pdo->prepare("SELECT company_name FROM tenants WHERE id = ? LIMIT 1");
                    $tQ2->execute([(int)$activeTenantId]);
                    $dbComp2 = trim((string)($tQ2->fetchColumn() ?: ''));
                    if ($dbComp2 !== '') $compTitle = $dbComp2;
                } catch (Throwable $eTc2) {}
            }

            if ($portalUrl === '') {
                $portalUrl = 'https://elsajana.com/send-receipt.php?t=' . urlencode((string)$activeTenantId) . '&name=' . urlencode($entName) . '&phone=' . urlencode($cleanPhone);
            }

            $bourseWelcomeBlock = consumeBourse15DayGuidance($pdo, $activeTenantId, $cleanPhone);

            $welcomeSysUsdRate = 0.0;
            try {
                $stFxW = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?, 'currency_rate_usd', 'erp_rate_usd', 'erp_exchange_rate_usd') ORDER BY updated_at DESC LIMIT 5");
                $stFxW->execute(['tenant_rate_' . (int)$activeTenantId, 'tenant_' . (int)$activeTenantId . '_erp_currency_rates_v1']);
                while ($fxW = $stFxW->fetchColumn()) {
                    if (is_numeric($fxW) && (float)$fxW > 1) { $welcomeSysUsdRate = (float)$fxW; break; }
                    $dFxW = json_decode((string)$fxW, true);
                    if (is_array($dFxW) && (float)($dFxW['USD'] ?? $dFxW['usd'] ?? 0) > 1) { $welcomeSysUsdRate = (float)($dFxW['USD'] ?? $dFxW['usd']); break; }
                }
            } catch (Throwable $eFxW) {}

            $welcomeMsg = buildRoyalEntityOnboardingWelcomeMessage([
                'company_name' => $compTitle,
                'entity_name' => $entName,
                'entity_type' => $entType,
                'phone' => $cleanPhone,
                'statement_pin' => $entPin,
                'statement_access_mode' => $stmtMode,
                'receipt_approval_mode' => $rcptMode,
                'portal_url' => $portalUrl,
                'opening_debit' => $openingDebit,
                'opening_credit' => $openingCredit,
                'opening_balance' => $openingBalance,
                'opening_debit_fc' => $openingDebitFc,
                'opening_credit_fc' => $openingCreditFc,
                'opening_balance_fc' => $openingBalanceFc,
                'opening_base_version' => $openingBaseVersion,
                'currency' => $entCurrency,
                'exchange_rate' => $entExRate,
                'system_usd_rate' => $welcomeSysUsdRate,
                'bourse_guide_block' => $bourseWelcomeBlock
            ]);

            $queued = sendInboundWhatsAppNotification($activeTenantId, $cleanPhone, $welcomeMsg, 1, [
                'pdo' => $pdo,
                'category' => 'entity_welcome'
            ]);

            logGovernanceAuditEvent($pdo, $activeTenantId, 'entity_registered_welcome', [
                'actor_role' => 'admin',
                'actor_phone' => $cleanPhone,
                'entity_type' => $entType,
                'entity_id' => $entId ?: null,
                'entity_name' => $entName,
                'status' => $queued ? 'dispatched' : 'skipped',
                'details' => ['statement_mode' => $stmtMode, 'receipt_mode' => $rcptMode, 'force_resend' => $forceResend]
            ]);

            echo json_encode([
                'success' => (bool)$queued,
                'dispatched' => (bool)$queued,
                'phone' => $cleanPhone,
                'company_name' => $compTitle,
                'message' => '✨ تم إرسال رسالة الترحيب الملكية بنجاح عبر بوابة الحوكمة الموثوقة'
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            logGovernanceErrorEvent($pdo, $activeTenantId, 'send_entity_welcome', $e->getMessage());
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'إجراء غير معروف']);
        break;
}
} // end !INBOUND_RECEIPTS_LIB_ONLY dispatch

// -------------------------------------------------------------
// Helper: Tenant-Isolated Rejected Receipts Audit Log (ring buffer 200)
// -------------------------------------------------------------
function logRejectedInboundReceiptAudit($pdo, $tenantId, array $entry) {
    try {
        $key = 'tenant_' . (int)$tenantId . '_inbound_rejected_audit_v1';
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $st->execute([$key]);
        $raw = $st->fetchColumn();
        $list = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
        if (!is_array($list)) $list = [];
        array_unshift($list, [
            'ts' => date('Y-m-d H:i:s'),
            'customer_name' => (string)($entry['customer_name'] ?? ''),
            'customer_phone' => (string)($entry['customer_phone'] ?? ''),
            'transfer_no' => (string)($entry['transfer_no'] ?? ''),
            'amount' => (float)($entry['amount'] ?? 0),
            'status' => (string)($entry['status'] ?? 'rejected'),
            'issue_reason' => (string)($entry['issue_reason'] ?? ''),
            'source' => (string)($entry['source'] ?? 'whatsapp')
        ]);
        if (count($list) > 200) $list = array_slice($list, 0, 200);
        $json = json_encode($list, JSON_UNESCAPED_UNICODE);
        $up = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $up->execute([$key, $json]);
    } catch (Throwable $e) {
        error_log('Rejected audit log notice: ' . $e->getMessage());
    }
}

function getRejectedInboundReceiptAudit($pdo, $tenantId, $limit = 50) {
    try {
        $key = 'tenant_' . (int)$tenantId . '_inbound_rejected_audit_v1';
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $st->execute([$key]);
        $raw = $st->fetchColumn();
        $list = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
        return is_array($list) ? array_slice($list, 0, max(1, (int)$limit)) : [];
    } catch (Throwable $e) {
        return [];
    }
}

// -------------------------------------------------------------
// Helper: Normalize Arabic/Persian Digits to ASCII
// -------------------------------------------------------------
function normalizeInboundDigits($str) {
    $ar = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
    $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
    $en = ['0','1','2','3','4','5','6','7','8','9'];
    return str_replace($fa, $en, str_replace($ar, $en, (string)$str));
}

// -------------------------------------------------------------
// Helper: Ensure all active customers in DB have gap-aware receiptCodeNum (1..infinity)
// -------------------------------------------------------------
function fetchAndEnsureCustomerCodes($pdo, $tenantId) {
    try {
        $stmt = $pdo->prepare("SELECT id, frontend_id, search_name, search_phone, data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
        $stmt->execute([$tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }

    $usedNums = [];
    $usedPins = [];
    $needsAssignment = false;

    foreach ($rows as &$r) {
        $cObj = json_decode($r['data'], true) ?: [];
        if (!empty($cObj['deleted'])) continue;
        $num = isset($cObj['receiptCodeNum']) ? (int)normalizeInboundDigits($cObj['receiptCodeNum']) : 0;
        if ($num >= 1 && !isset($usedNums[$num])) {
            $usedNums[$num] = true;
            $cObj['receiptCodeNum'] = $num;
        } else {
            $cObj['receiptCodeNum'] = 0;
            $needsAssignment = true;
        }

        $pin = preg_replace('/[^0-9]/', '', normalizeInboundDigits((string)($cObj['statementPin'] ?? '')));
        if ($pin !== '' && !isset($usedPins[$pin])) {
            $usedPins[$pin] = true;
            $cObj['statementPin'] = $pin;
        } else {
            $cObj['statementPin'] = '';
            $needsAssignment = true;
        }
        $r['_parsed'] = $cObj;
    }
    unset($r);

    if (!$needsAssignment) {
        return $rows;
    }

    // Only collect existing supplier PINs when we actually need to assign new customer codes/PINs
    try {
        $sStmt = $pdo->prepare("SELECT data FROM suppliers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $sStmt->execute([$tenantId]);
        while ($sr = $sStmt->fetch(PDO::FETCH_ASSOC)) {
            $sObj = json_decode($sr['data'] ?? '', true) ?: [];
            if (!empty($sObj['deleted'])) continue;
            $sPin = preg_replace('/[^0-9]/', '', normalizeInboundDigits((string)($sObj['statementPin'] ?? '')));
            if ($sPin !== '') $usedPins[$sPin] = true;
            $sNum = isset($sObj['receiptCodeNum']) ? (int)normalizeInboundDigits($sObj['receiptCodeNum']) : 0;
            if ($sNum >= 1) $usedNums[$sNum] = true;
        }
    } catch (Exception $e) {}

    $nextCandidate = 1;
    $nextPinSeed = 101;
    foreach ($rows as &$r) {
        $cObj = $r['_parsed'] ?? [];
        if (!empty($cObj['deleted'])) continue;
        $rowChanged = false;
        if (empty($cObj['receiptCodeNum']) || $cObj['receiptCodeNum'] < 1) {
            while (isset($usedNums[$nextCandidate])) {
                $nextCandidate++;
            }
            $cObj['receiptCodeNum'] = $nextCandidate;
            $usedNums[$nextCandidate] = true;
            $rowChanged = true;
        }
        if (empty($cObj['statementPin'])) {
            // Generate a unique 3-or-4-digit password (PIN)
            $candPin = '';
            for ($try = 0; $try < 50; $try++) {
                $randPin = (string)rand(100, 999);
                if (!isset($usedPins[$randPin])) {
                    $candPin = $randPin;
                    break;
                }
            }
            if ($candPin === '') {
                while (isset($usedPins[(string)$nextPinSeed])) {
                    $nextPinSeed++;
                }
                $candPin = (string)$nextPinSeed;
            }
            $cObj['statementPin'] = $candPin;
            $usedPins[$candPin] = true;
            $rowChanged = true;
        }
        if ($rowChanged) {
            $newJson = json_encode($cObj, JSON_UNESCAPED_UNICODE);
            $r['data'] = $newJson;
            $r['_parsed'] = $cObj;
            try {
                $u = $pdo->prepare("UPDATE customers SET data = ? WHERE id = ? AND tenant_id = ?");
                $u->execute([$newJson, $r['id'], $tenantId]);
            } catch (Exception $e) {}
        }
    }
    unset($r);

    return $rows;
}

// -------------------------------------------------------------
// Helper: Resolve Customer from Password/PIN (`statementPin` - Top Priority, overrides sender phone!),
// Legacy Code, WhatsApp Primary Phone / Delegate SubPhones / LID, or Arabic & English Name
// -------------------------------------------------------------
function resolveInboundCustomer($pdo, $tenantId, $custId = '', $custName = '', $custPhone = '', $routingHint = '') {
    $rawIdTrim = trim((string)$custId);
    $forcedEntityType = str_starts_with($rawIdTrim, 'supp-') ? 'supplier' : (str_starts_with($rawIdTrim, 'cust-') ? 'customer' : '');
    $cleanCustId = preg_replace('/^(cust|supp)-/', '', $rawIdTrim);
    $custName = trim((string)$custName);
    $custPhone = trim((string)$custPhone);
    $cleanPhone = preg_replace('/\D/', '', normalizeInboundDigits($custPhone));
    $routingHint = trim((string)$routingHint);

    $custRows = ($forcedEntityType === 'supplier') ? [] : fetchAndEnsureCustomerCodes($pdo, $tenantId);
    foreach ($custRows as &$crRef) { $crRef['_entity_type'] = 'customer'; }
    unset($crRef);
    $suppRows = ($forcedEntityType === 'customer') ? [] : (function_exists('fetchAndEnsureSupplierCodes') ? fetchAndEnsureSupplierCodes($pdo, $tenantId) : []);
    foreach ($suppRows as &$srRef) {
        $srRef['_entity_type'] = 'supplier';
        if (empty($srRef['frontend_id']) && !empty($srRef['supplier_id'])) $srRef['frontend_id'] = $srRef['supplier_id'];
        $sParsed = $srRef['_parsed'] ?? (json_decode($srRef['data'] ?? '{}', true) ?: []);
        if (empty($srRef['search_name'])) $srRef['search_name'] = $sParsed['name'] ?? '';
        if (empty($srRef['search_phone'])) $srRef['search_phone'] = $sParsed['whatsapp'] ?? $sParsed['phone'] ?? '';
    }
    unset($srRef);
    $allCusts = array_merge($custRows, $suppRows);
    if (empty($allCusts)) {
        return ['row' => null, 'id' => $cleanCustId, 'name' => $custName, 'phone' => $custPhone];
    }

    $normNameFn = function($str) {
        $s = mb_strtolower(trim((string)$str));
        $s = str_replace(['أ','إ','آ'], 'ا', $s);
        $s = str_replace(['ى'], 'ي', $s);
        $s = str_replace(['ة'], 'ه', $s);
        $s = preg_replace('/\s+/u', ' ', $s);
        return $s;
    };

    // 0. PRIORITY 0: Match by Customer Secret Password / PIN (`statementPin`) written with the receipt!
    // Even if the sender's WhatsApp phone is registered to another customer (e.g., Osman sending a receipt with Abdullah's password),
    // the written Password/PIN takes absolute priority and routes the receipt to the password owner's account!
    $combinedCodePool = normalizeInboundDigits(trim($routingHint . ' ' . $cleanCustId . ' ' . $custName));
    $extractedWaCaptionText = '';
    if (!empty($combinedCodePool)) {
        $candidateTokens = [];
        $explicitTokens = [];
        $cleanIdDigits = trim(normalizeInboundDigits($cleanCustId));
        if (preg_match('/^[0-9]{1,8}$/', $cleanIdDigits)) {
            $candidateTokens[] = $cleanIdDigits;
            $explicitTokens[$cleanIdDigits] = true;
        }
        $cleanNameDigits = trim(normalizeInboundDigits($custName));
        if (preg_match('/^#?([0-9]{1,8})$/', $cleanNameDigits, $mNameCode)) {
            $candidateTokens[] = $mNameCode[1];
            $explicitTokens[$mNameCode[1]] = true;
        }
        if (!empty($routingHint)) {
            $normHint = normalizeInboundDigits($routingHint);
            // Strip out known system tags & OCR summaries first so we ONLY inspect user-written caption/notes
            $userHintOnly = preg_replace('/(?:⚠️|✅|تم الفحص التلقائي|رقم العملية|مسجل بالسند|تم التنزيل في الحسابات|تحويل بنك|تحويل من).*$/u', '', $normHint);
            // Strip WhatsApp channel slot tags ("واتساب المؤسسة #2", "واتساب #2", "قناة 2") so slot numbers NEVER trigger false invalid_pin!
            $userHintOnly = preg_replace('/(?:واتساب\s*المؤسسة|واتساب|قناة)\s*#?\s*[1-4]\b/u', 'واتساب', $userHintOnly);
            // Strip formatted currency amounts (e.g., "5,000,000.00 SDG", "700,000 جنيه") and decimal/comma numbers & dates
            $userHintOnly = preg_replace('/\b\d[\d,]*(\.\d+)?\s*(?:SDG|USD|جنيه|ج\.س)\b/iu', ' ', $userHintOnly);
            $userHintOnly = preg_replace('/\b\d{4}[-\/]\d{1,2}[-\/]\d{1,2}\b|\b\d{1,2}[-\/]\d{1,2}[-\/]\d{2,4}\b/u', ' ', $userHintOnly);
            $userHintOnly = preg_replace('/\b\d+[,.]\d+(?:[,.]\d+)*\b/u', ' ', $userHintOnly);

            // Extract parenthesized caption from "إشعار تحويل وارد من واتساب (532)" if present
            if (preg_match('/إشعار تحويل وارد من واتساب\s*\(([^)]+)\)/u', $userHintOnly, $mWaCap)) {
                $waCap = trim($mWaCap[1]);
                $extractedWaCaptionText = $waCap;
                if (preg_match('/^\s*#?([0-9]{1,10})\s*$/u', $waCap, $mPureCap)) {
                    $candidateTokens[] = $mPureCap[1];
                    $explicitTokens[$mPureCap[1]] = true;
                } elseif (preg_match_all('/(?<!مبلغ\s)(?<!قيمة\s)(?<!عملية\s)(?<![0-9.,\/\-])#?([0-9]{1,10})(?![0-9.,\/\-])/u', $waCap, $mCapNums)) {
                    foreach ($mCapNums[1] as $tStr) {
                        $candidateTokens[] = $tStr;
                        $explicitTokens[$tStr] = true;
                    }
                }
            }
            // Explicit prefix like: باسورد 532 / سري 532 / الرقم السري 532 / كود 532 / #532
            if (preg_match_all('/(?:باسورد|الباسورد|سري|السري|الرقم\s*السري|رمز|كود|الكود|حساب|pin|#)\s*[:\-]?\s*([0-9]{1,10})(?![0-9.,\/\-])/ui', $userHintOnly, $mExplicit)) {
                foreach ($mExplicit[1] as $numStr) {
                    $candidateTokens[] = $numStr;
                    $explicitTokens[$numStr] = true;
                }
            }
            // Standalone number in caption/notes (1 to 10 digits, NEVER adjacent to commas/dots/slashes/hyphens)
            $cleanUserHint = str_replace(['إشعار تحويل وارد من واتساب', 'إشعار تحويل وارد تلقائياً عبر محادثة واتساب', '(', ')'], ' ', $userHintOnly);
            $trimmedCleanHint = trim($cleanUserHint);
            if (preg_match('/^#?([0-9]{1,10})$/u', $trimmedCleanHint, $mPureHint)) {
                $candidateTokens[] = $mPureHint[1];
                $explicitTokens[$mPureHint[1]] = true;
            } elseif (preg_match_all('/(?<!مبلغ\s)(?<!قيمة\s)(?<!عملية\s)(?<![0-9.,\/\-])#?([0-9]{1,10})(?![0-9.,\/\-])/u', $trimmedCleanHint, $mStandalone)) {
                foreach ($mStandalone[1] as $numStr) {
                    $candidateTokens[] = $numStr;
                }
            }
        }

        // Also normalize space-separated 6-digit PINs like "892 417" -> "892417" (v225 normalized source pool)
        $spacedPinSource = trim((string)($userHintOnly ?? '') . ' ' . (string)($combinedCodePool ?? ''));
        if ($spacedPinSource !== '' && preg_match_all('/(?<!\d)([0-9]{3})\s+([0-9]{3})(?!\d)/', $spacedPinSource, $mSpaced6)) {
            foreach ($mSpaced6[1] as $idxSp => $pA) {
                $candidateTokens[] = $pA . $mSpaced6[2][$idxSp];
            }
        }
        $candidateTokens = array_values(array_unique($candidateTokens));

        // 0a. Match by Owner Secret Password / 6-Digit Composite PIN (`last3(owner_primary_whatsapp) + secret3`) FIRST!
        // STRICT GOVERNANCE: Delegate `subPhones` are NEVER used to build or match the owner's PIN — PIN is owner-exclusive!
        if (!empty($candidateTokens)) {
            $senderDigitsCheck = preg_replace('/\D/', '', normalizeInboundDigits((string)$custPhone));
            $senderLast9Check = strlen($senderDigitsCheck) >= 9 ? substr($senderDigitsCheck, -9) : '';
            foreach ($candidateTokens as $tok) {
                foreach ($allCusts as $cRow) {
                    $cObj = $cRow['_parsed'] ?? (json_decode($cRow['data'], true) ?: []);
                    if (!empty($cObj['deleted'])) continue;
                    $cPin = preg_replace('/[^0-9]/', '', normalizeInboundDigits((string)($cObj['statementPin'] ?? '')));
                    if ($cPin === '') continue;
                    $ownerPrimaryPhones = extractOwnerPrimaryPhonesForPin($cObj, $cRow);
                    $isPrimaryOwnerSender = false;
                    foreach ($ownerPrimaryPhones as $waDigits) {
                        if ($senderDigitsCheck !== '' && ($waDigits === $senderDigitsCheck || ($senderLast9Check !== '' && strlen($waDigits) >= 9 && substr($waDigits, -9) === $senderLast9Check))) {
                            $isPrimaryOwnerSender = true;
                            break;
                        }
                    }
                    $pinMatch = matchOwnerSecretPinToken((string)$tok, $cPin, $ownerPrimaryPhones, $isPrimaryOwnerSender);
                    if (!empty($pinMatch['matched'])) {
                        $fId = $cRow['frontend_id'] ?: ($cObj['id'] ?? '');
                        return [
                            'row' => $cRow,
                            'id' => $fId,
                            'name' => $cObj['name'] ?? $cRow['search_name'] ?? $custName,
                            'phone' => $cObj['whatsapp'] ?: ($cObj['phone'] ?: $custPhone),
                            'matched_by' => 'statement_pin',
                            'pin_match_kind' => $pinMatch['match_kind'],
                            'matched_code' => '🔐 باسورد ' . $cPin,
                            'sender_phone' => $custPhone
                        ];
                    }
                }
            }

            // 0b. Secondary fallback: Match by combined PIN+Code, or explicit `receiptCodeNum`
            foreach ($candidateTokens as $tok) {
                $targetCodeNum = (int)$tok;
                $isExplicitTok = !empty($explicitTokens[$tok]);
                foreach ($allCusts as $cRow) {
                    $cObj = $cRow['_parsed'] ?? (json_decode($cRow['data'], true) ?: []);
                    if (!empty($cObj['deleted'])) continue;
                    $cNum = isset($cObj['receiptCodeNum']) ? (int)$cObj['receiptCodeNum'] : 0;
                    $cPin = preg_replace('/[^0-9]/', '', normalizeInboundDigits((string)($cObj['statementPin'] ?? '')));
                    $isCombinedMatch = ($cPin !== '' && $cNum >= 1 && ($tok === ($cPin . $cNum) || $tok === ($cNum . $cPin)));
                    $isBareCodeMatch = false; // Unregistered senders must provide the composite PIN (last3/last2_whatsapp + PIN), never bare code number
                    if ($isCombinedMatch || $isBareCodeMatch) {
                        $fId = $cRow['frontend_id'] ?: ($cObj['id'] ?? '');
                        return [
                            'row' => $cRow,
                            'id' => $fId,
                            'name' => $cObj['name'] ?? $cRow['search_name'] ?? $custName,
                            'phone' => $cObj['whatsapp'] ?: ($cObj['phone'] ?: $custPhone),
                            'matched_by' => 'code_num',
                            'matched_code' => '🔐 ' . ($cPin ?: '#' . $cNum),
                            'sender_phone' => $custPhone
                        ];
                    }
                }
            }

            // If sender explicitly supplied a numeric PIN/code and it did NOT match any account, fail loudly instead of falling through to phone/name!
            if (!empty($explicitTokens) && !preg_match('/^(CUST|SUPP|cust|supp)-/i', $cleanCustId)) {
                $firstExplicit = array_key_first($explicitTokens);
                return [
                    'row' => null,
                    'id' => '',
                    'name' => $custName,
                    'phone' => $custPhone,
                    'invalid_pin' => true,
                    'attempted_pin' => (string)$firstExplicit
                ];
            }
        }
    }

    // 1. Direct match by frontend_id or DB id
    if (!empty($cleanCustId)) {
        foreach ($allCusts as $cRow) {
            $cObj = $cRow['_parsed'] ?? (json_decode($cRow['data'], true) ?: []);
            if (!empty($cObj['deleted'])) continue;
            $fId = $cRow['frontend_id'] ?: ($cObj['id'] ?? '');
            if ($fId === $cleanCustId || (string)$cRow['id'] === $cleanCustId) {
                return [
                    'row' => $cRow,
                    'id' => $fId,
                    'name' => $cObj['name'] ?? $cRow['search_name'] ?? $custName,
                    'phone' => $cObj['whatsapp'] ?: ($cObj['phone'] ?: $custPhone),
                    'matched_by' => 'customer_id'
                ];
            }
        }
    }

    // 1.25. PRIORITY 1.25: Match by Registered WhatsApp Phone (Primary OR Delegate `subPhones`) BEFORE Name matching!
    // Guarantees registered customers & delegates are NEVER misrouted by OCR bank-sender name or pushName.
    if (strlen($cleanPhone) >= 7) {
        $last9 = substr($cleanPhone, -9);
        $matchedPhoneRows = [];
        foreach ($allCusts as $cRow) {
            $cObj = $cRow['_parsed'] ?? (json_decode($cRow['data'], true) ?: []);
            if (!empty($cObj['deleted'])) continue;
            foreach ([$cRow['search_phone'] ?? '', $cObj['whatsapp'] ?? '', $cObj['phone'] ?? '', $cObj['mobile'] ?? '', $cObj['whatsappLid'] ?? ''] as $cp) {
                $cpDigits = preg_replace('/\D/', '', normalizeInboundDigits((string)$cp));
                if ($cpDigits !== '' && ($cpDigits === $cleanPhone || (strlen($cpDigits) >= 9 && substr($cpDigits, -9) === $last9))) {
                    $matchedPhoneRows[] = ['row' => $cRow, 'obj' => $cObj];
                    break;
                }
            }
        }
        if (!empty($matchedPhoneRows)) {
            usort($matchedPhoneRows, function($a, $b) {
                $balA = abs((float)($a['obj']['openingBalance'] ?? $a['obj']['openingDebit'] ?? $a['obj']['balance'] ?? $a['obj']['currentBalance'] ?? 0));
                $balB = abs((float)($b['obj']['openingBalance'] ?? $b['obj']['openingDebit'] ?? $b['obj']['balance'] ?? $b['obj']['currentBalance'] ?? 0));
                return (($balA > 0) !== ($balB > 0)) ? (($balB > 0) <=> ($balA > 0)) : (((int)($b['obj']['_crdtTs'] ?? 0)) <=> ((int)($a['obj']['_crdtTs'] ?? 0)));
            });
            $best = $matchedPhoneRows[0]; $cRow = $best['row']; $cObj = $best['obj'];
            return ['row' => $cRow, 'id' => ($cRow['frontend_id'] ?: ($cObj['id'] ?? '')), 'name' => ($cObj['name'] ?? $cRow['search_name'] ?? $custName), 'phone' => ($cObj['whatsapp'] ?: ($cObj['phone'] ?: $custPhone)), 'matched_by' => 'primary_phone', 'sender_phone' => $custPhone];
        }
        foreach ($allCusts as $cRow) {
            $cObj = $cRow['_parsed'] ?? (json_decode($cRow['data'], true) ?: []);
            if (!empty($cObj['deleted']) || empty($cObj['subPhones']) || !is_array($cObj['subPhones'])) continue;
            foreach ($cObj['subPhones'] as $sp) {
                $spPhone = is_array($sp) ? ($sp['phone'] ?? '') : (string)$sp;
                $spLabel = is_array($sp) ? ($sp['label'] ?? '') : '';
                $spPerms = [
                    'canSendReceipts' => is_array($sp) && array_key_exists('canSendReceipts', $sp) ? (bool)$sp['canSendReceipts'] : true,
                    'canCheckBalance' => is_array($sp) && array_key_exists('canCheckBalance', $sp) ? (bool)$sp['canCheckBalance'] : true,
                    'canViewStatement' => is_array($sp) && array_key_exists('canViewStatement', $sp) ? (bool)$sp['canViewStatement'] : true
                ];
                $spDigits = preg_replace('/\D/', '', normalizeInboundDigits((string)$spPhone));
                if ($spDigits !== '' && ($spDigits === $cleanPhone || (strlen($spDigits) >= 9 && substr($spDigits, -9) === $last9))) {
                    return [
                        'row' => $cRow,
                        'id' => ($cRow['frontend_id'] ?: ($cObj['id'] ?? '')),
                        'name' => ($cObj['name'] ?? $cRow['search_name'] ?? $custName),
                        'phone' => ($cObj['whatsapp'] ?: ($cObj['phone'] ?: $custPhone)),
                        'matched_by' => 'sub_phone',
                        'delegate_label' => $spLabel,
                        'delegate_perms' => $spPerms,
                        'sender_phone' => $custPhone
                    ];
                }
            }
        }
    }

    // 1.5. PRIORITY 1.5: Name / `receiptCodeWord` matching ONLY for manual UI calls (never bypass 5-digit PIN for unregistered WhatsApp phones!)
    $isUnregWhatsAppSender = (strlen($cleanPhone) >= 7);
    if ($isUnregWhatsAppSender) {
        return ['row' => null, 'id' => '', 'name' => $custName, 'phone' => $custPhone];
    }
    $nameCandidates = [];
    if (!empty($extractedWaCaptionText) && !preg_match('/^#?\d+$/', $extractedWaCaptionText)) {
        $nameCandidates[] = $extractedWaCaptionText;
    }
    if (!empty($custName) && $custName !== 'زبون مباشر' && $custName !== 'عميل غير معروف' && $custName !== 'عميل بنكك' && !str_starts_with($custName, 'عميل واتساب') && !str_starts_with($custName, 'عميل بنكك')) {
        $nameCandidates[] = $custName;
    }
    if (!empty($routingHint) && mb_strpos($routingHint, 'إشعار تحويل') === false && mb_strpos($routingHint, 'تم الفحص') === false && mb_strpos($routingHint, '🎯') === false && !preg_match('/^#?\d+$/', $routingHint)) {
        $nameCandidates[] = $routingHint;
    }
    $nameCandidates = array_values(array_unique(array_filter(array_map('trim', $nameCandidates))));

    foreach ($nameCandidates as $candName) {
        $normCand = $normNameFn($candName);
        if (mb_strlen($normCand) < 2) continue;

        // 1.5a: Exact match on customer name or receiptCodeWord
        foreach ($allCusts as $cRow) {
            $cObj = $cRow['_parsed'] ?? (json_decode($cRow['data'], true) ?: []);
            if (!empty($cObj['deleted'])) continue;
            $dbName = trim($cObj['name'] ?? $cRow['search_name'] ?? '');
            $codeWord = trim($cObj['receiptCodeWord'] ?? '');
            if (!empty($dbName) && $normNameFn($dbName) === $normCand) {
                $fId = $cRow['frontend_id'] ?: ($cObj['id'] ?? '');
                return [
                    'row' => $cRow,
                    'id' => $fId,
                    'name' => $dbName,
                    'phone' => $cObj['whatsapp'] ?: ($cObj['phone'] ?: $custPhone),
                    'matched_by' => 'exact_name',
                    'matched_code' => $dbName
                ];
            }
            if (!empty($codeWord) && $normNameFn($codeWord) === $normCand) {
                $fId = $cRow['frontend_id'] ?: ($cObj['id'] ?? '');
                return [
                    'row' => $cRow,
                    'id' => $fId,
                    'name' => $dbName ?: $custName,
                    'phone' => $cObj['whatsapp'] ?: ($cObj['phone'] ?: $custPhone),
                    'matched_by' => 'code_word',
                    'matched_code' => $codeWord
                ];
            }
        }

        // 1.5b: Unambiguous partial/prefix match when user writes/selects a multi-character Arabic name (e.g., "عمر طارق")
        if (mb_strlen($normCand) >= 4 && preg_match('/\p{Arabic}/u', $normCand)) {
            $partialMatches = [];
            foreach ($allCusts as $cRow) {
                $cObj = $cRow['_parsed'] ?? (json_decode($cRow['data'], true) ?: []);
                if (!empty($cObj['deleted'])) continue;
                $dbName = trim($cObj['name'] ?? $cRow['search_name'] ?? '');
                if (empty($dbName)) continue;
                $normDb = $normNameFn($dbName);
                if (mb_strpos($normDb, $normCand) !== false || mb_strpos($normCand, $normDb) !== false) {
                    $partialMatches[] = ['row' => $cRow, 'obj' => $cObj, 'name' => $dbName];
                }
            }
            if (count($partialMatches) === 1) {
                $pm = $partialMatches[0];
                $fId = $pm['row']['frontend_id'] ?: ($pm['obj']['id'] ?? '');
                return [
                    'row' => $pm['row'],
                    'id' => $fId,
                    'name' => $pm['name'],
                    'phone' => $pm['obj']['whatsapp'] ?: ($pm['obj']['phone'] ?: $custPhone),
                    'matched_by' => 'partial_name',
                    'matched_code' => $pm['name']
                ];
            }
        }
    }

    return ['row' => null, 'id' => $cleanCustId, 'name' => $custName, 'phone' => $custPhone];
}

// -------------------------------------------------------------
// Helper: Check if a Voucher Number still actively exists across `single_receipts`, `single_payments`, and `receipts`
// -------------------------------------------------------------
function isInboundVoucherActiveInDB($pdo, $tenantId, $voucherNo, $direction = 'inbound') {
    $vNo = trim((string)$voucherNo);
    if ($vNo === '') return false;
    $tables = (strtolower((string)$direction) === 'outbound')
        ? ['single_payments', 'payments', 'single_receipts', 'receipts']
        : ['single_receipts', 'receipts', 'single_payments', 'payments'];
    foreach ($tables as $tbl) {
        try {
            if ($tbl === 'receipts') {
                $st = $pdo->prepare("SELECT data FROM receipts WHERE tenant_id = ? AND (frontend_id = ? OR receipt_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ?) AND (is_deleted = 0 OR is_deleted IS NULL)");
                $st->execute([$tenantId, $vNo, $vNo, $vNo, $vNo]);
            } elseif ($tbl === 'payments') {
                $st = $pdo->prepare("SELECT data FROM payments WHERE tenant_id = ? AND (frontend_id = ? OR payment_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ?) AND (is_deleted = 0 OR is_deleted IS NULL)");
                $st->execute([$tenantId, $vNo, $vNo, $vNo, $vNo]);
            } else {
                $st = $pdo->prepare("SELECT data FROM {$tbl} WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ?) AND (is_deleted = 0 OR is_deleted IS NULL)");
                $st->execute([$tenantId, $vNo, $vNo, $vNo]);
            }
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $dec = json_decode($r['data'] ?? '{}', true);
                if (is_array($dec) && (empty($dec['deleted']) || $dec['deleted'] === 'false' || $dec['deleted'] === '0')) {
                    return true;
                }
            }
        } catch (Throwable $e) {}
    }
    return false;
}

// -------------------------------------------------------------
// Helper: Single Source of Truth — Atomically Reverse Posted Voucher Balances & Delete Voucher + GL Entries
// Handles BOTH `inbound` (`single_receipts` / `receipts`) AND `outbound` (`single_payments` / `payments`),
// AND BOTH `customers` AND `suppliers`!
// -------------------------------------------------------------
function reverseInboundVoucherEffects($pdo, $tenantId, $recRow) {
    $oldVoucherNo = trim((string)($recRow['voucher_no'] ?? ''));
    if ($oldVoucherNo === '') {
        return ['reversed' => false, 'was_posted' => false];
    }
    $direction = (strtolower(trim((string)($recRow['direction'] ?? 'inbound'))) === 'outbound') ? 'outbound' : 'inbound';
    $oldAmt = (float)($recRow['amount'] ?? 0);

    $foundTbl = '';
    $oldVObj = null;
    $searchOrder = ($direction === 'outbound')
        ? ['single_payments', 'payments', 'single_receipts', 'receipts']
        : ['single_receipts', 'receipts', 'single_payments', 'payments'];

    foreach ($searchOrder as $tbl) {
        try {
            if ($tbl === 'receipts') {
                $st = $pdo->prepare("SELECT data FROM receipts WHERE tenant_id = ? AND (frontend_id = ? OR receipt_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $st->execute([$tenantId, $oldVoucherNo, $oldVoucherNo, $oldVoucherNo]);
            } elseif ($tbl === 'payments') {
                $st = $pdo->prepare("SELECT data FROM payments WHERE tenant_id = ? AND (frontend_id = ? OR payment_no = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $st->execute([$tenantId, $oldVoucherNo, $oldVoucherNo, $oldVoucherNo]);
            } else {
                $st = $pdo->prepare("SELECT data FROM {$tbl} WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $st->execute([$tenantId, $oldVoucherNo, $oldVoucherNo]);
            }
            $json = $st->fetchColumn();
            if ($json) {
                $dec = json_decode((string)$json, true);
                if (is_array($dec)) {
                    $foundTbl = $tbl;
                    $oldVObj = $dec;
                    break;
                }
            }
        } catch (Throwable $e) {}
    }

    $wasPosted = is_array($oldVObj) && !empty($oldVObj['isPosted']);
    if ($wasPosted) {
        $isPaymentVoucher = in_array($foundTbl, ['single_payments', 'payments'], true)
            || strtolower((string)($oldVObj['type'] ?? '')) === 'payment'
            || $direction === 'outbound';
        $effAmt = $oldAmt > 0 ? $oldAmt : (float)($oldVObj['amountLocal'] ?? $oldVObj['totalAmount'] ?? $oldVObj['amount'] ?? 0);

        if ($effAmt > 0) {
            // 1. Reverse Bank / Treasury / Counter-Account leg
            $treasuryRaw = $isPaymentVoucher
                ? (string)($oldVObj['fromAccount'] ?? $oldVObj['mainAccount'] ?? '')
                : (string)($oldVObj['toAccount'] ?? $oldVObj['mainAccount'] ?? '');
            if ($treasuryRaw !== '') {
                if (preg_match('/^(safe|supp|cust|exp)-(.+)$/', $treasuryRaw, $mNb)) {
                    $tblMapRev = ['safe' => 'safes', 'supp' => 'suppliers', 'cust' => 'customers', 'exp' => 'accounts'];
                    $revTbl = $tblMapRev[$mNb[1]] ?? '';
                    if ($revTbl !== '') {
                        try {
                            $stR = $pdo->prepare("SELECT id, data FROM {$revTbl} WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                            $stR->execute([$tenantId]);
                            while ($rr = $stR->fetch(PDO::FETCH_ASSOC)) {
                                $rObj = json_decode($rr['data'], true) ?: [];
                                if ((string)($rObj['id'] ?? '') === $mNb[2]) {
                                    // Inbound DR treasury (supp:-amt, others:+amt) => reverse: supp:+amt, others:-amt
                                    // Outbound CR treasury (supp:+amt, others:-amt) => reverse: supp:-amt, others:+amt
                                    $delta = $isPaymentVoucher
                                        ? (($mNb[1] === 'supp') ? -$effAmt : $effAmt)
                                        : (($mNb[1] === 'supp') ? $effAmt : -$effAmt);
                                    $rObj['currentBalance'] = (float)($rObj['currentBalance'] ?? 0) + $delta;
                                    $rObj['balance'] = $rObj['currentBalance'];
                                    $pdo->prepare("UPDATE {$revTbl} SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($rObj, JSON_UNESCAPED_UNICODE), $rr['id'], $tenantId]);
                                    break;
                                }
                            }
                        } catch (Throwable $eRev) {}
                    }
                } else {
                    $oldBankId = preg_replace('/^bank-/', '', $treasuryRaw);
                    try {
                        $bStmt = $pdo->prepare("SELECT id, data FROM banks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                        $bStmt->execute([$tenantId]);
                        while ($br = $bStmt->fetch(PDO::FETCH_ASSOC)) {
                            $bObj = json_decode($br['data'], true) ?: [];
                            if ((string)($bObj['id'] ?? '') === $oldBankId) {
                                $bObj['currentBalance'] = (float)($bObj['currentBalance'] ?? 0) + ($isPaymentVoucher ? $effAmt : -$effAmt);
                                $pdo->prepare("UPDATE banks SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($bObj, JSON_UNESCAPED_UNICODE), $br['id'], $tenantId]);
                                break;
                            }
                        }
                    } catch (Throwable $eBRev) {}
                }
            }

            // 2. Reverse Customer / Supplier party leg
            $partyRaw = trim((string)($recRow['customer_id'] ?? ''));
            if ($partyRaw === '') {
                $partyRaw = $isPaymentVoucher
                    ? (string)($oldVObj['toAccount'] ?? '')
                    : (string)($oldVObj['fromAccount'] ?? ($oldVObj['items'][0]['account'] ?? ''));
            }
            $isOldSupp = str_starts_with($partyRaw, 'supp-')
                || str_starts_with((string)($isPaymentVoucher ? ($oldVObj['toAccount'] ?? '') : ($oldVObj['fromAccount'] ?? '')), 'supp-');
            $cleanPartyId = preg_replace('/^(cust|supp?)-/i', '', $partyRaw);
            if ($cleanPartyId !== '') {
                $pTbl = $isOldSupp ? 'suppliers' : 'customers';
                try {
                    $pStmt = $pdo->prepare("SELECT id, data FROM {$pTbl} WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                    $pStmt->execute([$tenantId]);
                    while ($pr = $pStmt->fetch(PDO::FETCH_ASSOC)) {
                        $pObj = json_decode($pr['data'], true) ?: [];
                        if (preg_replace('/^(cust|supp?)-/i', '', (string)($pObj['id'] ?? '')) === $cleanPartyId) {
                            // Inbound receipt: customer -= amt (reverse += amt), supplier += amt (reverse -= amt)
                            // Outbound payment: customer += amt (reverse -= amt), supplier -= amt (reverse += amt)
                            $pDelta = $isPaymentVoucher
                                ? ($isOldSupp ? $effAmt : -$effAmt)
                                : ($isOldSupp ? -$effAmt : $effAmt);
                            $pObj['currentBalance'] = (float)($pObj['currentBalance'] ?? 0) + $pDelta;
                            $pObj['balance'] = $pObj['currentBalance'];
                            $pdo->prepare("UPDATE {$pTbl} SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($pObj, JSON_UNESCAPED_UNICODE), $pr['id'], $tenantId]);
                            break;
                        }
                    }
                } catch (Throwable $ePRev) {}
            }
        }
    }

    // 3. Delete voucher rows from all voucher tables + GL entries
    foreach (['single_receipts', 'single_payments'] as $sTbl) {
        try { $pdo->prepare("DELETE FROM {$sTbl} WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?)")->execute([$tenantId, $oldVoucherNo, $oldVoucherNo]); } catch (Throwable $e) {}
    }
    try { $pdo->prepare("DELETE FROM receipts WHERE tenant_id = ? AND (frontend_id = ? OR receipt_no = ?)")->execute([$tenantId, $oldVoucherNo, $oldVoucherNo]); } catch (Throwable $e) {}
    try { $pdo->prepare("DELETE FROM payments WHERE tenant_id = ? AND (frontend_id = ? OR payment_no = ?)")->execute([$tenantId, $oldVoucherNo, $oldVoucherNo]); } catch (Throwable $e) {}
    try { $pdo->prepare("DELETE FROM gl_entries WHERE tenant_id = ? AND data LIKE ?")->execute([$tenantId, '%' . $oldVoucherNo . '%']); } catch (Throwable $e) {}

    return ['reversed' => true, 'was_posted' => $wasPosted, 'voucher_no' => $oldVoucherNo];
}

// -------------------------------------------------------------
// Helper: Send ONE Consolidated WhatsApp Approval/Rejection + Updated Live Balance Notification per Customer/Supplier
// Used by `approve_batch`, `link_saved_voucher`, and `reject_receipt`
// Reports BOTH approved receipts AND any rejected/duplicate/failed receipts in the same batch + updated live balance!
// -------------------------------------------------------------
function sendConsolidatedApprovalWhatsAppNotification($pdo, $tenantId, $receiptIds, $explicitRejectedIds = []) {
    $appIds = array_values(array_unique(array_filter(array_map('intval', is_array($receiptIds) ? $receiptIds : []), fn($v) => $v > 0)));
    $rejIds = array_values(array_unique(array_filter(array_map('intval', is_array($explicitRejectedIds) ? $explicitRejectedIds : []), fn($v) => $v > 0)));
    $allIds = array_values(array_unique(array_merge($appIds, $rejIds)));
    if (empty($allIds)) return 0;

    $ph = implode(',', array_fill(0, count($allIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE tenant_id = ? AND id IN ($ph) ORDER BY id ASC");
    $stmt->execute(array_merge([(string)$tenantId], $allIds));
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    if (empty($rows)) return 0;

    $rejIdSet = array_flip($rejIds);
    $tenantTitle = '';
    try {
        $tSt = $pdo->prepare("SELECT COALESCE(NULLIF(company_name, ''), name) FROM tenants WHERE id = ? LIMIT 1");
        $tSt->execute([(int)$tenantId]);
        $tenantTitle = trim((string)($tSt->fetchColumn() ?: ''));
    } catch (Throwable $e) {
        try {
            $tSt2 = $pdo->prepare("SELECT company_name FROM tenants WHERE id = ? LIMIT 1");
            $tSt2->execute([(int)$tenantId]);
            $tenantTitle = trim((string)($tSt2->fetchColumn() ?: ''));
        } catch (Throwable $e2) {}
    }

    $groups = [];
    foreach ($rows as $row) {
        $dir = (strtolower(trim((string)($row['direction'] ?? 'inbound'))) === 'outbound') ? 'outbound' : 'inbound';
        $cKey = trim((string)($row['customer_id'] ?? '')) ?: ('name:' . trim((string)($row['customer_name'] ?? '')));
        $gKey = $cKey . '|' . $dir;
        if (!isset($groups[$gKey])) {
            $groups[$gKey] = [
                'direction' => $dir,
                'customer_id' => trim((string)($row['customer_id'] ?? '')),
                'customer_name' => trim((string)($row['customer_name'] ?? 'عميل')),
                'customer_phone' => trim((string)($row['customer_phone'] ?? '')),
                'wa_slot' => max(1, min(4, intval($row['wa_slot'] ?? 1))),
                'currency' => trim((string)($row['currency'] ?? 'SDG')) ?: 'SDG',
                'approved_rows' => [],
                'rejected_rows' => []
            ];
        }
        $rIdInt = (int)$row['id'];
        $isRejRow = isset($rejIdSet[$rIdInt]) || in_array((string)($row['status'] ?? ''), ['rejected', 'duplicate_rejected'], true);
        if ($isRejRow) {
            $groups[$gKey]['rejected_rows'][$rIdInt] = $row;
        } else {
            $groups[$gKey]['approved_rows'][$rIdInt] = $row;
        }
    }

    // Auto-attach unreported rejected/duplicate/failed receipts from the same customer batch window (last 12 hours)
    foreach ($groups as $gKey => &$grpRef) {
        if (!empty($grpRef['approved_rows']) && !empty($grpRef['customer_id'])) {
            try {
                $rBatchSt = $pdo->prepare("SELECT * FROM inbound_bank_receipts
                    WHERE tenant_id = ? AND customer_id = ? AND COALESCE(direction, 'inbound') = ?
                      AND status IN ('rejected', 'duplicate_rejected')
                      AND (approval_notified_at IS NULL)
                      AND created_at >= DATE_SUB(NOW(), INTERVAL 12 HOUR)
                    ORDER BY id ASC LIMIT 25");
                $rBatchSt->execute([(string)$tenantId, $grpRef['customer_id'], $grpRef['direction']]);
                foreach ($rBatchSt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $rr) {
                    $rrId = (int)$rr['id'];
                    if (!isset($grpRef['rejected_rows'][$rrId]) && !isset($grpRef['approved_rows'][$rrId])) {
                        $grpRef['rejected_rows'][$rrId] = $rr;
                    }
                }
            } catch (Throwable $eRejScan) {}
        }
    }
    unset($grpRef);

    $describeRejectReason = function (array $rr): string {
        $ir = strtolower(trim((string)($rr['issue_reason'] ?? '')));
        $notes = trim((string)($rr['notes'] ?? ''));
        if (preg_match('/مرفوض من الإدارة:\s*([^|]+)/u', $notes, $mR)) {
            return trim($mR[1]);
        }
        if ((string)($rr['status'] ?? '') === 'duplicate_rejected' || $ir === 'duplicate') return 'إشعار مكرر مسبقاً';
        if ($ir === 'failed_bank_transaction') return 'عملية بنكية فاشلة/غير مكتملة';
        if ($ir === 'suspicious_forgery') return 'اشتباه تعديل في الصورة';
        if ($ir === 'cropped_missing_ref' || $ir === 'invalid_transfer_no_under_6_digits') return 'إشعار مقطوع / رقم العملية ناقص';
        return 'لم يُعتمد من الإدارة المالية';
    };

    $notifiedCount = 0;
    $notifiedRowIds = [];
    foreach ($groups as $grp) {
        $appRows = array_values($grp['approved_rows']);
        $rejRows = array_values($grp['rejected_rows']);
        if (empty($appRows) && empty($rejRows)) continue;

        $isOutbound = ($grp['direction'] === 'outbound');
        $resolved = resolveInboundCustomer($pdo, $tenantId, $grp['customer_id'], $grp['customer_name'], $grp['customer_phone'], '');
        $partyRow = $resolved['row'] ?? null;
        $isSupplier = (($partyRow['_entity_type'] ?? '') === 'supplier') || str_starts_with($grp['customer_id'], 'supp-');
        $partyObj = $partyRow ? (json_decode($partyRow['data'] ?? '{}', true) ?: []) : [];
        $polApp = loadWhatsAppStatementPolicy($pdo, $tenantId);
        if (!empty($partyObj) && isAccountFullyStoppedForWhatsApp($partyObj, $polApp)) {
            foreach ($appRows as $rSkip) { $notifiedRowIds[] = (int)$rSkip['id']; }
            foreach ($rejRows as $rSkip2) { $notifiedRowIds[] = (int)$rSkip2['id']; }
            continue;
        }
        $partyName = trim((string)($partyObj['name'] ?? $resolved['name'] ?? $grp['customer_name']));
        $ownerWa = trim((string)($partyObj['whatsapp'] ?? $partyObj['phone'] ?? $partyObj['whatsappLid'] ?? $grp['customer_phone']));

        $totalAmt = 0.0;
        $vouchers = [];
        $banks = [];
        $transfers = [];
        $approvedLines = [];
        $distinctSenders = [];
        $delegateBadges = [];
        foreach ($appRows as $idxA => $r) {
            $notifiedRowIds[] = (int)$r['id'];
            $aAmt = (float)($r['amount'] ?? 0);
            $totalAmt += $aAmt;
            $aVNo = !empty($r['voucher_no']) ? ('#' . trim((string)$r['voucher_no'])) : '';
            $aRef = trim((string)($r['transfer_no'] ?? '')) ?: 'بدون رقم';
            if ($aVNo !== '') $vouchers[] = $aVNo;
            if (!empty($r['bank_name'])) $banks[] = trim((string)$r['bank_name']);
            if (!empty($r['transfer_no'])) $transfers[] = trim((string)$r['transfer_no']);
            $approvedLines[] = ($idxA + 1) . ". `{$aRef}` — *" . number_format($aAmt, 0) . " {$grp['currency']}*" . ($aVNo !== '' ? " (سند {$aVNo})" : '');
            $sp = trim((string)($r['sender_phone'] ?? ''));
            if ($sp !== '') $distinctSenders[$sp] = true;
            if (!empty($r['delegate_label'])) $delegateBadges[] = trim((string)$r['delegate_label']);
        }
        $rejTotalAmt = 0.0;
        $rejLines = [];
        foreach ($rejRows as $idxR => $rr) {
            $notifiedRowIds[] = (int)$rr['id'];
            $rAmt = (float)($rr['amount'] ?? 0);
            $rejTotalAmt += $rAmt;
            $rRef = trim((string)($rr['transfer_no'] ?? '')) ?: 'بدون رقم';
            $rReason = $describeRejectReason($rr);
            $rAmtTxt = $rAmt > 0 ? (' — ' . number_format($rAmt, 0) . ' ' . $grp['currency']) : '';
            $rejLines[] = ($idxR + 1) . ". `{$rRef}`{$rAmtTxt} ({$rReason})";
            $sp = trim((string)($rr['sender_phone'] ?? ''));
            if ($sp !== '') $distinctSenders[$sp] = true;
            if (!empty($rr['delegate_label'])) $delegateBadges[] = trim((string)$rr['delegate_label']);
        }
        $vouchers = array_values(array_unique($vouchers));
        $banks = array_values(array_unique($banks));
        $delegateBadges = array_values(array_unique($delegateBadges));
        $appCount = count($appRows);
        $rejCount = count($rejRows);
        $currency = $grp['currency'];

        // Compute exact live updated balance (strictly read-only via CQRS)
        $curBal = (float)($partyObj['currentBalance'] ?? 0);
        if ($isSupplier) {
            $curBal = -$curBal; // Normalize to net-debit sign (+debit / -credit)
        }
        $balUsd = 0.0;
        if (!empty($partyObj) && function_exists('buildDetailedAccountStatementForWhatsApp')) {
            try {
                $balCheck = buildDetailedAccountStatementForWhatsApp($pdo, $tenantId, $isSupplier ? 'supplier' : 'customer', $partyObj, [
                    'mode' => 'balance_only',
                    'returnStructured' => true,
                    '_inside_statement_build' => true
                ]);
                if (is_array($balCheck) && isset($balCheck['voucher_data']['net_balance_local'])) {
                    $netAbs = (float)$balCheck['voucher_data']['net_balance_local'];
                    $netUsdAbs = (float)($balCheck['voucher_data']['net_balance_usd'] ?? $balCheck['voucher_data']['net_balance_foreign'] ?? 0);
                    $stType = $balCheck['voucher_data']['status_type'] ?? 'settled';
                    $curBal = ($stType === 'debit') ? $netAbs : (($stType === 'credit') ? -$netAbs : 0.0);
                    $balUsd = ($stType === 'debit') ? $netUsdAbs : (($stType === 'credit') ? -$netUsdAbs : 0.0);
                    if ($tenantTitle === '' && !empty($balCheck['voucher_data']['company_name'])) {
                        $tenantTitle = trim((string)$balCheck['voucher_data']['company_name']);
                    }
                }
            } catch (Throwable $bErr) {
                logGovernanceErrorEvent($pdo, $tenantId, 'approval_balance_lookup', $bErr->getMessage(), ['customer_id' => $grp['customer_id']]);
            }
        }

        $balLabel = formatGovernanceBalanceLabel($curBal, $currency, $balUsd);
        $prevBal = $appCount > 0 ? ($isOutbound ? ($curBal - $totalAmt) : ($curBal + $totalAmt)) : $curBal;
        $prevBalFmt = number_format(abs($prevBal), 0) . ' ' . $currency . ($prevBal > 0.009 ? ' (عليه)' : ($prevBal < -0.009 ? ' (له)' : ''));
        $hdrOrg = $tenantTitle !== '' ? $tenantTitle : 'الإدارة المالية المعتمدة';
        $nowStamp = date('Y-m-d H:i');
        $vouchersStr = !empty($vouchers) ? implode('، ', array_slice($vouchers, 0, 5)) : '---';
        $banksStr = !empty($banks) ? implode(' / ', array_slice($banks, 0, 3)) : 'البنك';
        $delegateLine = !empty($delegateBadges)
            ? ("👤 *عبر المندوب:* " . implode('، ', $delegateBadges) . "\n")
            : "";

        if ($appCount > 0 && $rejCount > 0) {
            $titleLine = $isOutbound
                ? "📋 *إشعار اعتماد وفرز التحويلات الصادرة (خصم)* | 🕒 {$nowStamp}"
                : "✨ *إشعار نتيجة مراجعة واعتماد إشعاراتكم* | 🕒 {$nowStamp}";
        } elseif ($appCount > 0) {
            $titleLine = $isOutbound
                ? "📤 *تم الترحيل والاعتماد والخصم من حسابكم* | 🕒 {$nowStamp}"
                : "✅ *تم الترحيل والاعتماد والإضافة لحسابكم* | 🕒 {$nowStamp}";
        } else {
            $titleLine = "🚫 *إشعار تعذّر اعتماد إشعار بنكي* | 🕒 {$nowStamp}";
        }

        $approvedSection = '';
        if ($appCount > 0) {
            $txLine = $appCount === 1 && !empty($transfers[0])
                ? "🔢 *رقم العملية:* `{$transfers[0]}`\n"
                : "📊 *عدد الإشعارات المعتمدة:* *{$appCount}* إشعار:\n"
                  . implode("\n", array_slice($approvedLines, 0, 15)) . "\n"
                  . ($appCount > 15 ? ("• + (" . ($appCount - 15) . ") إشعارات أخرى معتمدة\n") : '');
            $amtLine = $isOutbound
                ? ("🔴 *إجمالي المخصوم المعتمد:* *" . number_format($totalAmt, 0) . " {$currency}*")
                : ("🟢 *إجمالي المضاف المعتمد:* *" . number_format($totalAmt, 0) . " {$currency}*");
            $approvedSection = "🧾 *رقم السند:* {$vouchersStr} | 🏦 *{$banksStr}*\n"
                . $txLine
                . "{$amtLine}\n";
        }

        $rejectedSection = '';
        if ($rejCount > 0) {
            $rejSumTag = $rejTotalAmt > 0 ? (' بمجموع *' . number_format($rejTotalAmt, 0) . " {$currency}*") : '';
            $rejectedSection = "━━━━━━━━━━━━━━\n"
                . "❌ *تم رفض / استبعاد ({$rejCount}) إشعار{$rejSumTag}:*\n"
                . implode("\n", array_slice($rejLines, 0, 8)) . "\n"
                . ($rejCount > 8 ? ("• + (" . ($rejCount - 8) . ") إشعارات أخرى مستبعدة\n") : '');
        }

        $balanceSectionOwner = "━━━━━━━━━━━━━━\n"
            . ($appCount > 0 ? "▫️ *الرصيد السابق:* {$prevBalFmt}\n" : '')
            . "⚖️ *رصيدكم الحالي المحدّث الآن:* *{$balLabel}*\n";

        $politeFooter = $appCount > 0
            ? "🌷 *شكراً لتعاملكم الكريم وثقتكم بنا — تم تحديث حسابكم بنجاح.*\n"
            : "🌷 *نأمل مراجعة الملاحظات أعلاه وإعادة إرسال الإشعار الصحيح عند اللزوم.*\n";

        $partyAccessMode = strtolower(trim((string)($partyObj['statementAccessMode'] ?? 'detailed')));
        if (!in_array($partyAccessMode, ['disabled', 'balance_only', 'detailed'], true)) {
            $partyAccessMode = 'detailed';
        }
        $ownerFooter = buildWhatsAppGovernanceFooter($pdo, $tenantId, normalizePhoneNumber($ownerWa) ?: $ownerWa, $partyAccessMode, true);

        $ownerMsg = "🏛️ *{$hdrOrg}*\n"
            . "{$titleLine}\n"
            . "━━━━━━━━━━━━━━\n"
            . "👤 *صاحب الحساب:* {$partyName}\n"
            . $delegateLine
            . $approvedSection
            . $rejectedSection
            . $balanceSectionOwner
            . "━━━━━━━━━━━━━━\n"
            . $politeFooter
            . $ownerFooter;

        $outboxCat = $appCount > 0 ? 'approval_notice' : 'rejection_notice';
        $firstRecId = !empty($appRows[0]['id']) ? (int)$appRows[0]['id'] : (!empty($rejRows[0]['id']) ? (int)$rejRows[0]['id'] : 0);
        $ownerTail9 = substr(preg_replace('/\D+/', '', $ownerWa), -9);
        if ($ownerWa !== '' && strlen(preg_replace('/\D+/', '', $ownerWa)) >= 7) {
            if (sendInboundWhatsAppNotification($tenantId, $ownerWa, $ownerMsg, $grp['wa_slot'], ['pdo' => $pdo, 'category' => $outboxCat, 'receipt_id' => $firstRecId])) {
                $notifiedCount++;
            }
        }

        // Also notify distinct delegate / unregistered-PIN sender who submitted the receipt (respecting balance privacy!)
        foreach (array_keys($distinctSenders) as $sPh) {
            $sTail9 = substr(preg_replace('/\D+/', '', $sPh), -9);
            if (strlen($sTail9) < 8 || $sTail9 === $ownerTail9) continue;
            $senderCanSeeBalance = true;
            if (!empty($partyObj['subPhones']) && is_array($partyObj['subPhones'])) {
                foreach ($partyObj['subPhones'] as $sp) {
                    $spD = preg_replace('/\D+/', '', normalizeInboundDigits(is_array($sp) ? (string)($sp['phone'] ?? '') : (string)$sp));
                    if (strlen($spD) >= 8 && substr($spD, -9) === $sTail9) {
                        if (is_array($sp) && array_key_exists('canCheckBalance', $sp) && !$sp['canCheckBalance']) {
                            $senderCanSeeBalance = false;
                        }
                        break;
                    }
                }
            }
            $delFooter = buildWhatsAppGovernanceFooter($pdo, $tenantId, normalizePhoneNumber($sPh) ?: $sPh, $senderCanSeeBalance ? $partyAccessMode : 'disabled', $senderCanSeeBalance);
            $senderMsg = $senderCanSeeBalance
                ? $ownerMsg
                : ("🏛️ *{$hdrOrg}*\n{$titleLine}\n━━━━━━━━━━━━━━\n👤 *الحساب:* {$partyName}\n{$approvedSection}{$rejectedSection}━━━━━━━━━━━━━━\n✅ *تم تحديث حالة الإشعارات بنجاح وإخطار صاحب الحساب بالرصيد المحدّث.*\n{$delFooter}");
            sendInboundWhatsAppNotification($tenantId, $sPh, $senderMsg, $grp['wa_slot'], ['pdo' => $pdo, 'category' => $outboxCat . '_delegate', 'receipt_id' => $firstRecId]);
        }

        logGovernanceAuditEvent($pdo, $tenantId, $appCount > 0 ? 'receipt_approved_notified' : 'receipt_rejected_notified', [
            'actor_role' => 'admin',
            'actor_phone' => $ownerWa,
            'entity_type' => $isSupplier ? 'supplier' : 'customer',
            'entity_id' => $grp['customer_id'],
            'entity_name' => $partyName,
            'receipt_id' => $firstRecId,
            'voucher_no' => !empty($vouchers) ? implode(',', array_slice($vouchers, 0, 3)) : null,
            'direction' => $grp['direction'],
            'wa_slot' => $grp['wa_slot'],
            'amount' => $totalAmt,
            'status' => $appCount > 0 ? 'approved' : 'rejected',
            'details' => ['approved_count' => $appCount, 'rejected_count' => $rejCount, 'rejected_total' => $rejTotalAmt, 'live_balance' => $curBal]
        ]);
    }

    // Mark reported rows so rejected items aren't reported twice in a later approval
    $notifiedRowIds = array_values(array_unique(array_filter($notifiedRowIds, fn($v) => $v > 0)));
    if (!empty($notifiedRowIds)) {
        try {
            $phN = implode(',', array_fill(0, count($notifiedRowIds), '?'));
            $pdo->prepare("UPDATE inbound_bank_receipts SET approval_notified_at = NOW() WHERE tenant_id = ? AND id IN ($phN)")
                ->execute(array_merge([(string)$tenantId], $notifiedRowIds));
        } catch (Throwable $eMark) {}
    }

    return $notifiedCount;
}

// -------------------------------------------------------------
// Helper: Reassign a previously misrouted receipt if it was recorded under a different customer
// -------------------------------------------------------------
function reassignMisroutedInboundConflictIfDifferentCustomer($pdo, $tenantId, $transferNo, $excludeReceiptId, $targetCustId, $targetCustName) {
    $cleanDigits = preg_replace('/\D/', '', (string)$transferNo);
    $suffix = substr($cleanDigits, -7);
    if (strlen($suffix) < 7 || empty($targetCustId)) {
        return false;
    }
    $cleanTargetId = preg_replace('/^(cust|supp?)-/i', '', trim((string)$targetCustId));

    $stmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE tenant_id = ? AND id != ? AND transfer_no LIKE ?");
    $stmt->execute([$tenantId, (int)$excludeReceiptId, '%' . $suffix]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // First check if it's already posted to the SAME target customer (prevent double-counting in the same customer's account)
    foreach ($rows as $oldRow) {
        $oldCustId = preg_replace('/^(cust|supp?)-/i', '', trim((string)($oldRow['customer_id'] ?? '')));
        $oldVNo = trim((string)($oldRow['voucher_no'] ?? ''));
        $oldDir = (strtolower(trim((string)($oldRow['direction'] ?? 'inbound'))) === 'outbound') ? 'outbound' : 'inbound';
        if ($oldCustId !== '' && $oldCustId === $cleanTargetId && (!empty($oldVNo) || in_array($oldRow['status'] ?? '', ['verified', 'reconciled'], true))) {
            if (!empty($oldVNo)) {
                if (isInboundVoucherActiveInDB($pdo, $tenantId, $oldVNo, $oldDir)) {
                    return false;
                }
            } else {
                return false;
            }
        }
    }

    $reassignedAny = false;
    foreach ($rows as $oldRow) {
        $oldId = (int)$oldRow['id'];
        $oldVoucherNo = trim((string)($oldRow['voucher_no'] ?? ''));
        if (!empty($oldVoucherNo)) {
            reverseInboundVoucherEffects($pdo, $tenantId, $oldRow);
            $reassignedAny = true;
        }
        $pdo->prepare("DELETE FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ?")->execute([$oldId, $tenantId]);
        $reassignedAny = true;
    }

    // Also check `single_receipts` and `receipts` tables directly for any voucher with this transferNo recorded under a DIFFERENT customer
    foreach (['single_receipts', 'receipts'] as $directTbl) {
        try {
            $vDirectStmt = $pdo->prepare("SELECT id, data FROM {$directTbl} WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND data LIKE ?");
            $vDirectStmt->execute([$tenantId, '%' . $suffix . '%']);
            while ($vDirectRow = $vDirectStmt->fetch(PDO::FETCH_ASSOC)) {
                $vd = json_decode($vDirectRow['data'], true);
                if (!is_array($vd) || !empty($vd['deleted'])) continue;
                $vCustRaw = $vd['fromAccount'] ?? $vd['items'][0]['account'] ?? $vd['items'][0]['accountId'] ?? '';
                $vCustClean = preg_replace('/^(cust|supp?)-/i', '', trim((string)$vCustRaw));
                if ($vCustClean !== '' && $vCustClean !== $cleanTargetId) {
                    $vNo = $vd['voucherNo'] ?? $vd['id'] ?? '';
                    $vAmt = (float)($vd['totalAmount'] ?? $vd['amountLocal'] ?? $vd['amount'] ?? 0);
                    reverseInboundVoucherEffects($pdo, $tenantId, [
                        'voucher_no' => $vNo,
                        'customer_id' => $vCustRaw,
                        'amount' => $vAmt,
                        'direction' => 'inbound'
                    ]);
                    $reassignedAny = true;
                }
            }
        } catch (Exception $e) {}
    }

    return $reassignedAny;
}

// -------------------------------------------------------------
// Helper: Record System Admin Notification
// -------------------------------------------------------------
function recordAdminInboundNotification($pdo, $tenantId, $notifItem) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS ui_preferences (
            tenant_id VARCHAR(50) NOT NULL,
            pref_key VARCHAR(100) NOT NULL,
            pref_value LONGTEXT,
            PRIMARY KEY (tenant_id, pref_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $stmt = $pdo->prepare("SELECT pref_value FROM ui_preferences WHERE tenant_id = ? AND pref_key = 'admin_inbound_notifications' LIMIT 1");
        $stmt->execute([$tenantId]);
        $existingJson = $stmt->fetchColumn();
        $list = $existingJson ? (json_decode($existingJson, true) ?: []) : [];
        if (!is_array($list)) $list = [];

        array_unshift($list, $notifItem);
        if (count($list) > 50) {
            $list = array_slice($list, 0, 50);
        }

        $encoded = json_encode($list, JSON_UNESCAPED_UNICODE);
        $up = $pdo->prepare("INSERT INTO ui_preferences (tenant_id, pref_key, pref_value) VALUES (?, 'admin_inbound_notifications', ?) ON DUPLICATE KEY UPDATE pref_value = VALUES(pref_value)");
        $up->execute([$tenantId, $encoded]);
    } catch (Exception $e) {}
}

// -------------------------------------------------------------
// Helper: Check duplicate transfer number across existing data (supports BOTH inbound & outbound directions)
// -------------------------------------------------------------
function checkTransferConflictInDB($pdo, $tenantId, $transferNo, $excludeReceiptId = 0, $direction = 'inbound') {
    $normDir = (strtolower(trim((string)$direction)) === 'outbound') ? 'outbound' : 'inbound';
    $normRef = function($val) {
        $s = trim(normalizeInboundDigits((string)$val));
        if ($s === '' || preg_match('/^(OUT-OFF-|IN-OFF-|OFF-|WA\d|AUTO-|TEMP-|null|none|n\/a)/i', $s)) return '';
        if (preg_match('/^\d{4}\s+\d{4}(?:\s+\d{4}){1,2}$/', $s)) return '';
        $digits = preg_replace('/\D/', '', $s);
        if (strlen($digits) < 7) return '';
        if (strlen($digits) === 14 && $digits[0] === '0' && preg_match('/000[1-9]$/', $digits)) return '';
        if (strlen($digits) === 21 && substr($digits, 0, 2) === '02') return '';
        if (strlen($digits) === 16 && $digits[0] === '0' && preg_match('/(0001|0002|0101|5001)$/', $digits)) return '';
        return $digits;
    };
    $areEqual = function($a, $b) use ($normRef) {
        $dA = $normRef($a);
        $dB = $normRef($b);
        if ($dA === '' || $dB === '') return false;
        if ($dA === $dB) return true;
        if (min(strlen($dA), strlen($dB)) < 7) return false;
        return substr($dA, -7) === substr($dB, -7);
    };

    $cleanDigits = $normRef($transferNo);
    if (strlen($cleanDigits) < 7) {
        return ['is_duplicate' => false, 'conflicting_voucher' => null];
    }
    $suffix = substr($cleanDigits, -7);

    // Find own voucher_no if excludeReceiptId is provided so we don't conflict with ourselves
    $ownVoucherNo = '';
    if ($excludeReceiptId > 0) {
        try {
            $ownStmt = $pdo->prepare("SELECT voucher_no FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
            $ownStmt->execute([$excludeReceiptId, $tenantId]);
            $ownVoucherNo = (string)($ownStmt->fetchColumn() ?: '');
        } catch (Exception $e) {}
    }

    // 1. Check existing inbound_bank_receipts of the SAME direction (including pending batch rows so 2nd duplicate is flagged immediately!)
    $hits = [];
    try {
        $sql1 = "SELECT id, customer_id, customer_name, voucher_no, amount, created_at, transfer_no, status, issue_reason, COALESCE(direction, 'inbound') AS direction
                 FROM inbound_bank_receipts 
                 WHERE tenant_id = ? AND id != ? AND COALESCE(direction, 'inbound') = ? AND transfer_no LIKE ? AND (status IN ('verified', 'reconciled', 'pending') OR issue_reason = 'awaiting_posting_approval' OR (voucher_no IS NOT NULL AND voucher_no != ''))
                 ORDER BY id ASC";
        $stmt1 = $pdo->prepare($sql1);
        $stmt1->execute([$tenantId, $excludeReceiptId, $normDir, '%' . $suffix]);
        $hits = $stmt1->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $dirColErr) {
        $sql1 = "SELECT id, customer_id, customer_name, voucher_no, amount, created_at, transfer_no, status, issue_reason
                 FROM inbound_bank_receipts 
                 WHERE tenant_id = ? AND id != ? AND transfer_no LIKE ? AND (status IN ('verified', 'reconciled', 'pending') OR issue_reason = 'awaiting_posting_approval' OR (voucher_no IS NOT NULL AND voucher_no != ''))
                 ORDER BY id ASC";
        $stmt1 = $pdo->prepare($sql1);
        $stmt1->execute([$tenantId, $excludeReceiptId, '%' . $suffix]);
        $hits = $stmt1->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    foreach ($hits as $hit) {
        if (!$areEqual($cleanDigits, $hit['transfer_no'] ?? '')) {
            continue;
        }
        $hitVNo = trim((string)($hit['voucher_no'] ?? ''));
        if ($hitVNo !== '') {
            // CRITICAL FIX: Check ALL voucher tables (`single_receipts`, `single_payments`, `receipts`, `payments`) before treating as orphaned!
            $activeFound = isInboundVoucherActiveInDB($pdo, $tenantId, $hitVNo, $hit['direction'] ?? $normDir);
            if (!$activeFound) {
                // Voucher was genuinely deleted from ALL accounting voucher tables — clean up orphan inbound_bank_receipts record so it never blocks re-upload!
                $pdo->prepare("DELETE FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ?")->execute([$hit['id'], $tenantId]);
                continue;
            }
        }
        return [
            'is_duplicate' => true,
            'conflicting_type' => 'inbound_receipt',
            'conflicting_voucher' => !empty($hit['voucher_no']) ? $hit['voucher_no'] : ('إشعار #' . $hit['id']),
            'customer_id' => $hit['customer_id'] ?? '',
            'customer_name' => $hit['customer_name'],
            'date' => date('Y-m-d', strtotime($hit['created_at'])),
            'amount' => (float)$hit['amount']
        ];
    }

    // 2. Check actual voucher tables in MySQL matching direction (`receipts`/`single_receipts` for inbound, `payments`/`single_payments` for outbound)
    $voucherTables = ($normDir === 'outbound') ? ['payments', 'single_payments'] : ['receipts', 'single_receipts'];
    foreach ($voucherTables as $tbl) {
        try {
            $vStmt = $pdo->prepare("SELECT id, data FROM `$tbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND data LIKE ? LIMIT 20");
            $vStmt->execute([$tenantId, '%' . $suffix . '%']);
            while ($vHit = $vStmt->fetch(PDO::FETCH_ASSOC)) {
                $vData = json_decode($vHit['data'], true);
                if (!is_array($vData) || (!empty($vData['deleted']) && $vData['deleted'] !== 'false' && $vData['deleted'] !== '0')) continue;

                $vNo = $vData['voucherNo'] ?? $vData['receiptNo'] ?? $vData['paymentNo'] ?? $vData['invoiceNo'] ?? $vData['id'] ?? ('سند #' . $vHit['id']);
                if (!empty($ownVoucherNo) && (string)$vNo === (string)$ownVoucherNo) {
                    continue;
                }
                if ($excludeReceiptId > 0 && isset($vData['inboundReceiptId']) && (int)$vData['inboundReceiptId'] === (int)$excludeReceiptId) {
                    continue;
                }

                // Verify the reference actually belongs to a transfer number field inside the voucher (not an account number)
                $matchedTransfer = false;
                $checkCandidates = [
                    $vData['transferNo'] ?? '',
                    $vData['mobileTransferNo'] ?? '',
                    $vData['reference'] ?? ''
                ];
                if (!empty($vData['bankTransfers']) && is_array($vData['bankTransfers'])) {
                    foreach ($vData['bankTransfers'] as $bt) {
                        $checkCandidates[] = $bt['transferNo'] ?? ($bt['reference'] ?? '');
                    }
                }
                if (!empty($vData['items']) && is_array($vData['items'])) {
                    foreach ($vData['items'] as $it) {
                        $checkCandidates[] = $it['transferNo'] ?? ($it['transfer'] ?? '');
                        if (!empty($it['bankTransfers']) && is_array($it['bankTransfers'])) {
                            foreach ($it['bankTransfers'] as $bt) {
                                $checkCandidates[] = $bt['transferNo'] ?? ($bt['reference'] ?? '');
                            }
                        }
                    }
                }
                if (!empty($vData['lines']) && is_array($vData['lines'])) {
                    foreach ($vData['lines'] as $ln) {
                        $checkCandidates[] = $ln['transfer'] ?? ($ln['transferNo'] ?? '');
                    }
                }
                foreach ($checkCandidates as $cand) {
                    if ($areEqual($cleanDigits, $cand)) {
                        $matchedTransfer = true;
                        break;
                    }
                }

                if ($matchedTransfer) {
                    $partyName = $vData['party_name'] ?? $vData['customer_name'] ?? $vData['customerName'] ?? $vData['supplierName'] ?? $vData['accountName'] ?? '';
                    if (empty($partyName) && !empty($vData['items'][0]['accountName'])) {
                        $partyName = $vData['items'][0]['accountName'];
                    }
                    return [
                        'is_duplicate' => true,
                        'conflicting_type' => $tbl,
                        'conflicting_voucher' => $vNo,
                        'customer_name' => $partyName ?: 'عميل',
                        'date' => $vData['date'] ?? '',
                        'amount' => (float)($vData['totalAmount'] ?? $vData['amount'] ?? 0)
                    ];
                }
            }
        } catch (Exception $ve) {}
    }

    return [
        'is_duplicate' => false,
        'conflicting_voucher' => null
    ];
}

// -------------------------------------------------------------
// Helper: Post or Stage Verified Inbound Receipt to Accounts
// Supports Target Bank Selection & Per-Account/Global Approval Mode (`auto_post` vs `review_first`)
// -------------------------------------------------------------
function postInboundReceiptToAccounts($pdo, $receiptId, $options = []) {
    if (isInboundReadOnlyContext()) {
        logGovernanceErrorEvent($pdo, $options['tenant_id'] ?? ($GLOBALS['activeTenantId'] ?? 0), 'cqrs_guard', 'Blocked attempt to post receipt inside read-only statement/balance context', ['receipt_id' => $receiptId], 'critical');
        return ['success' => false, 'error' => 'CQRS_READ_ONLY_VIOLATION: لا يُسمح بالترحيل أثناء الاستعلام'];
    }
    $expectedTid = (int)($options['tenant_id'] ?? ($GLOBALS['activeTenantId'] ?? 0));
    if ($expectedTid <= 0 && PHP_SAPI !== 'cli') {
        return ['success' => false, 'error' => 'Unauthorized: Tenant context required'];
    }
    if ($expectedTid > 0) {
        $stmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
        $stmt->execute([$receiptId, (string)$expectedTid]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? LIMIT 1");
        $stmt->execute([$receiptId]);
    }
    $receipt = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$receipt) {
        return ['success' => false, 'error' => 'الإشعار غير موجود'];
    }

    $forcePost = !empty($options['force_post']);
    $overrideBankId = trim((string)($options['target_bank_id'] ?? ''));
    $overrideBankName = trim((string)($options['target_bank_name'] ?? ''));

    $tenantId = (int)$receipt['tenant_id'];
    $amount = (float)($receipt['amount'] ?? 0);
    $transferNo = trim((string)($receipt['transfer_no'] ?? ''));
    $custName = trim((string)($receipt['customer_name'] ?? 'عميل بنكك'));
    $custId = trim((string)($receipt['customer_id'] ?? ''));
    $custPhone = trim((string)($receipt['customer_phone'] ?? ''));
    $storedSenderPhone = trim((string)($receipt['sender_phone'] ?? ''));
    $storedDelegateLabel = trim((string)($receipt['delegate_label'] ?? ''));
    $direction = (strtolower(trim((string)($receipt['direction'] ?? 'inbound'))) === 'outbound') ? 'outbound' : 'inbound';
    $isOutbound = ($direction === 'outbound');
    $waSlot = max(1, min(4, intval($receipt['wa_slot'] ?? 1)));
    $bankName = trim((string)($receipt['bank_name'] ?? 'بنك الخرطوم (بنكك)'));
    $bankCode = trim((string)($receipt['bank_code'] ?? ''));
    $currency = trim((string)($receipt['currency'] ?? 'SDG')) ?: 'SDG';

    if ($receipt['status'] === 'duplicate_rejected') {
        return ['success' => false, 'error' => 'لا يمكن تنزيل إشعار مكرر في الحسابات'];
    }

    $cleanRefDigits = preg_replace('/\D/', '', $transferNo);
    if (($amount <= 0 || strlen($cleanRefDigits) < 7) && !empty($receipt['receipt_image']) && empty($options['_ocr_retried'])) {
        $ocrAuto = performBackendReceiptOCR($pdo, $receiptId, false, ['tenant_id' => $tenantId]);
        if (!empty($ocrAuto['success'])) {
            $rStmt2 = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
            $rStmt2->execute([$receiptId, (string)$tenantId]);
            $reloaded = $rStmt2->fetch(PDO::FETCH_ASSOC);
            if ($reloaded) {
                $receipt = $reloaded;
                $amount = (float)($receipt['amount'] ?? 0);
                $transferNo = trim((string)($receipt['transfer_no'] ?? ''));
                $cleanRefDigits = preg_replace('/\D/', '', $transferNo);
                $bankName = trim((string)($receipt['bank_name'] ?? $bankName));
                $bankCode = trim((string)($receipt['bank_code'] ?? $bankCode));
                if ($receipt['status'] === 'duplicate_rejected') {
                    return ['success' => false, 'error' => 'لا يمكن تنزيل إشعار مكرر في الحسابات'];
                }
            }
        }
    }

    if ($amount <= 0) {
        return ['success' => false, 'error' => 'مبلغ الإشعار يجب أن يكون أكبر من الصفر لتنزيله في الحسابات'];
    }
    if (strlen($cleanRefDigits) < 7) {
        if ($forcePost) {
            $transferNo = '99' . date('md') . str_pad((string)$receiptId, 4, '0', STR_PAD_LEFT);
            $cleanRefDigits = $transferNo;
            $pdo->prepare("UPDATE inbound_bank_receipts SET transfer_no = ? WHERE id = ? AND tenant_id = ?")->execute([$transferNo, $receiptId, (string)$tenantId]);
        } else {
            return ['success' => false, 'error' => 'رقم التحويل يجب ألا يقل عن 7 أرقام لتنزيله في الحسابات'];
        }
    }

    $policy = loadWhatsAppStatementPolicy($pdo, $tenantId);

    // Atomic Preventive Idempotency Guard: Check direction-matched voucher tables by voucher_no, inboundReceiptId, OR 7+ digit transferNo
    $existingVoucherNo = trim((string)($receipt['voucher_no'] ?? ''));
    $idempTables = $isOutbound ? ['single_payments', 'payments'] : ['single_receipts', 'receipts'];
    foreach ($idempTables as $idempTbl) {
        try {
            if (!empty($existingVoucherNo)) {
                $chkV = $pdo->prepare("SELECT data, is_deleted FROM {$idempTbl} WHERE tenant_id = ? AND (frontend_id = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.voucherNo')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(data, '$.id')) = ?) LIMIT 1");
                $chkV->execute([$tenantId, $existingVoucherNo, $existingVoucherNo, $existingVoucherNo]);
                $existingVRow = $chkV->fetch(PDO::FETCH_ASSOC);
                if ($existingVRow && empty($existingVRow['is_deleted']) && !empty($existingVRow['data'])) {
                    $existingVObj = json_decode($existingVRow['data'], true);
                    $alreadyPostedFlag = (!isset($existingVObj['isPosted']) || !empty($existingVObj['isPosted'])) && empty($existingVObj['deleted']);
                    if ($alreadyPostedFlag && empty($overrideBankId)) {
                        $exBankRaw = $isOutbound ? ($existingVObj['fromAccount'] ?? '') : ($existingVObj['toAccount'] ?? '');
                        return [
                            'success' => true, 'already_posted' => true, 'approval_mode' => 'auto_post', 'direction' => $direction,
                            'voucher_no' => $existingVoucherNo, 'customer_id' => $custId, 'customer_name' => $custName,
                            'bank_id' => preg_replace('/^bank-/', '', (string)$exBankRaw),
                            'bank_name' => $existingVObj['bankName'] ?? ($existingVObj['items'][0]['bankName'] ?? $bankName),
                            'voucher' => $existingVObj,
                            'message' => 'الإشعار منزل مسبقاً في الحسابات بالسند رقم ' . $existingVoucherNo
                        ];
                    }
                }
            }
            if (strlen($cleanRefDigits) >= 7 && empty($overrideBankId)) {
                $chkTr = $pdo->prepare("SELECT data, is_deleted FROM {$idempTbl} WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND (JSON_UNQUOTE(JSON_EXTRACT(data, '$.transferNo')) = ? OR JSON_EXTRACT(data, '$.inboundReceiptId') = ?) LIMIT 1");
                $chkTr->execute([$tenantId, $transferNo, (int)$receiptId]);
                $trRow = $chkTr->fetch(PDO::FETCH_ASSOC);
                if ($trRow && !empty($trRow['data'])) {
                    $trVObj = json_decode($trRow['data'], true);
                    if (is_array($trVObj) && empty($trVObj['deleted']) && (!isset($trVObj['isPosted']) || !empty($trVObj['isPosted']))) {
                        $foundVNo = trim((string)($trVObj['voucherNo'] ?? $trVObj['id'] ?? $existingVoucherNo));
                        if ($foundVNo !== '') {
                            if ($existingVoucherNo !== $foundVNo) {
                                $pdo->prepare("UPDATE inbound_bank_receipts SET voucher_no = ?, status = 'verified', issue_reason = NULL WHERE id = ? AND tenant_id = ?")->execute([$foundVNo, $receiptId, (string)$tenantId]);
                            }
                            $trBankRaw = $isOutbound ? ($trVObj['fromAccount'] ?? '') : ($trVObj['toAccount'] ?? '');
                            return [
                                'success' => true, 'already_posted' => true, 'approval_mode' => 'auto_post', 'direction' => $direction,
                                'voucher_no' => $foundVNo, 'customer_id' => $custId, 'customer_name' => $custName,
                                'bank_id' => preg_replace('/^bank-/', '', (string)$trBankRaw),
                                'bank_name' => $trVObj['bankName'] ?? ($trVObj['items'][0]['bankName'] ?? $bankName),
                                'voucher' => $trVObj,
                                'message' => 'الإشعار منزل مسبقاً في الحسابات بالسند رقم ' . $foundVNo
                            ];
                        }
                    }
                }
            }
        } catch (Exception $e) {}
    }

    // 1. Resolve Party in `customers` or `suppliers` table (preserving actual WhatsApp sender phone!)
    $originalSenderPhone = $storedSenderPhone !== '' ? $storedSenderPhone : $custPhone;
    $resolvedCust = resolveInboundCustomer($pdo, $tenantId, $custId, $custName, $originalSenderPhone ?: $custPhone, $receipt['notes'] ?? '');
    $matchedCustomerRow = $resolvedCust['row'] ?? null;
    $isSupplierParty = (($matchedCustomerRow['_entity_type'] ?? '') === 'supplier') || str_starts_with(trim((string)$custId), 'supp-');
    $partyPrefix = $isSupplierParty ? 'supp-' : 'cust-';
    $partyLabelAr = $isSupplierParty ? 'المورد' : 'العميل';
    $cleanCustId = $resolvedCust['id'] ?: preg_replace('/^(cust|supp)-/', '', $custId);
    $effectiveDelegateLabel = $storedDelegateLabel !== '' ? $storedDelegateLabel : trim((string)($resolvedCust['delegate_label'] ?? ''));
    if (!empty($resolvedCust['name'])) {
        $custName = $resolvedCust['name'];
    }
    if (!empty($resolvedCust['phone'])) {
        $custPhone = $resolvedCust['phone'];
    }

    $custObj = [];
    if (!empty($resolvedCust['invalid_pin'])) {
        $pinNotes = trim((string)($receipt['notes'] ?? ''));
        $pinTag = '🔐 بانتظار الباسورد الصحيح (الرمز المدخل غير مطابق)';
        if (mb_strpos($pinNotes, $pinTag) === false) {
            $pinNotes = $pinNotes !== '' ? ($pinNotes . ' | ' . $pinTag) : $pinTag;
        }
        $pdo->prepare("UPDATE inbound_bank_receipts SET status = 'pending', issue_reason = 'invalid_pin', notes = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")
            ->execute([$pinNotes, $receiptId, (string)$tenantId]);
        logRejectedInboundReceiptAudit($pdo, $tenantId, [
            'customer_name' => $custName,
            'customer_phone' => $originalSenderPhone,
            'transfer_no' => $transferNo,
            'amount' => $amount,
            'status' => 'pending',
            'issue_reason' => 'invalid_pin',
            'source' => (string)($receipt['source'] ?? 'whatsapp')
        ]);
        return [
            'success' => false,
            'posted' => false,
            'is_posted' => false,
            'invalid_pin' => true,
            'requires_pin' => true,
            'status' => 'pending',
            'issue_reason' => 'invalid_pin',
            'approval_mode' => 'requires_pin',
            'direction' => $direction,
            'amount' => $amount,
            'transfer_no' => $transferNo,
            'customer_id' => '',
            'customer_name' => $custName,
            'customer_phone' => $custPhone,
            'error' => 'الرقم السري (الباسورد) المدخل غير صحيح. يرجى التأكد وإرسال الرقم السري الصحيح (آخر 3 أرقام من واتساب العميل + الرمز السري).'
        ];
    }
    if (!$matchedCustomerRow) {
        $unmatchedNotes = trim((string)($receipt['notes'] ?? ''));
        $unmatchedTag = '🔐 رقم غير مسجل — بانتظار الرقم السري لتوجيه الإشعار';
        if (mb_strpos($unmatchedNotes, $unmatchedTag) === false) {
            $unmatchedNotes = $unmatchedNotes !== '' ? ($unmatchedNotes . ' | ' . $unmatchedTag) : $unmatchedTag;
        }
        $pdo->prepare("UPDATE inbound_bank_receipts SET status = 'pending', issue_reason = 'unmatched_sender_requires_pin', notes = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")
            ->execute([$unmatchedNotes, $receiptId, (string)$tenantId]);
        return [
            'success' => true,
            'posted' => false,
            'is_posted' => false,
            'requires_pin' => true,
            'status' => 'pending',
            'issue_reason' => 'unmatched_sender_requires_pin',
            'approval_mode' => 'requires_pin',
            'direction' => $direction,
            'amount' => $amount,
            'transfer_no' => $transferNo,
            'customer_id' => '',
            'customer_name' => $custName,
            'customer_phone' => $custPhone,
            'message' => 'الرقم المرسل غير مسجل في الحسابات. يرجى إرسال الرقم السري للحساب (آخر 3 أرقام من واتساب العميل + الرمز السري) ليتم توجيه الإشعار فوراً.'
        ];
    }

    $custObj = json_decode($matchedCustomerRow['data'], true) ?: [];
    $custFrontendId = $custObj['id'] ?? $cleanCustId ?: ('CUST-' . round(microtime(true) * 1000));
    $custName = $custObj['name'] ?? $custName;
    if (empty($custObj['phone']) && !empty($custPhone)) {
        $custObj['phone'] = $custPhone;
    }

    // Determine effective Approval Mode (`auto_post` vs `review_first`) — Default: STRICT MANUAL REVIEW FIRST
    $globalReceiptMode = $policy['receiptApprovalMode'] ?? 'review_first_all';
    $custReceiptMode = $custObj['receiptApprovalMode'] ?? 'review_first';
    if ($forcePost) {
        $effectiveApprovalMode = 'auto_post';
    } elseif (!empty($options['force_review'])) {
        $effectiveApprovalMode = 'review_first';
    } elseif ($globalReceiptMode === 'review_first_all') {
        $effectiveApprovalMode = 'review_first';
    } elseif ($globalReceiptMode === 'auto_post_all') {
        $effectiveApprovalMode = 'auto_post';
    } else {
        $effectiveApprovalMode = ($custReceiptMode === 'auto_post') ? 'auto_post' : 'review_first';
    }
    $shouldPostNow = ($effectiveApprovalMode === 'auto_post');

    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }
    try {
    // Lock & Update Party row (`FOR UPDATE`) to prevent lost updates on concurrent receipts
    $targetPartyTbl = $isSupplierParty ? 'suppliers' : 'customers';
    $lockPartyStmt = $pdo->prepare("SELECT id, data FROM {$targetPartyTbl} WHERE id = ? AND tenant_id = ? FOR UPDATE");
    $lockPartyStmt->execute([$matchedCustomerRow['id'], $tenantId]);
    $lockedPartyRow = $lockPartyStmt->fetch(PDO::FETCH_ASSOC);
    if ($lockedPartyRow && !empty($lockedPartyRow['data'])) {
        $custObj = json_decode($lockedPartyRow['data'], true) ?: $custObj;
    }
    if (!isset($custObj['openingBalance']) || $custObj['openingBalance'] === '') $custObj['openingBalance'] = 0;
    if (!isset($custObj['opening_balance']) || $custObj['opening_balance'] === '') $custObj['opening_balance'] = 0;
    if ($shouldPostNow) {
        // Single Source of Truth Double-Entry Engine (supports dynamic Debit/Credit flips for customers & suppliers)
        $entryDeltas = computeInboundDoubleEntryDeltas($isSupplierParty, $isOutbound, (float)$amount);
        $partyDelta = $entryDeltas['party_delta'];
        $custObj['currentBalance'] = (float)($custObj['currentBalance'] ?? 0) + $partyDelta;
        $custObj['balance'] = $custObj['currentBalance'];
    }
    $updCust = $pdo->prepare("UPDATE {$targetPartyTbl} SET data = ? WHERE id = ? AND tenant_id = ?");
    $updCust->execute([json_encode($custObj, JSON_UNESCAPED_UNICODE), $matchedCustomerRow['id'], $tenantId]);

    // 2. Resolve Target Receiving/Paying Bank (`تحديد البنك المستلم/الدافع للإشعارات`)
    $preferredBankId = $overrideBankId;
    if (empty($preferredBankId) && !empty($bankCode) && $bankCode !== '170') {
        $preferredBankId = $bankCode;
    }
    if (empty($preferredBankId) && !empty($custObj['defaultBankId'])) {
        $preferredBankId = trim((string)$custObj['defaultBankId']);
    }
    if (empty($preferredBankId) && !empty($policy['defaultReceiptBankId'])) {
        $preferredBankId = trim((string)$policy['defaultReceiptBankId']);
    }
    $preferredBankIdClean = preg_replace('/^bank-/', '', $preferredBankId);
    $preferredBankName = $overrideBankName ?: ($policy['defaultReceiptBankName'] ?? '');

    $matchedBankRow = null;
    $fallbackBankRow = null;
    $bokBankRow = null;
    $bStmt = $pdo->prepare("SELECT id, data FROM banks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
    $bStmt->execute([$tenantId]);
    $allBankRows = $bStmt->fetchAll(PDO::FETCH_ASSOC);

    $isExplicitNonBank = (bool)preg_match('/^(safe|supp|cust|wh|exp|emp)-(.+)$/', $preferredBankId);
    foreach ($allBankRows as $bRow) {
        if ($isExplicitNonBank) break;
        $bData = json_decode($bRow['data'], true);
        if (!$bData || !empty($bData['deleted']) || !empty($bData['isInactive'])) continue;
        $bType = strtolower($bData['type'] ?? 'bank');
        if ($bType === 'safe') continue;

        $bRowId = (string)($bData['id'] ?? ('B-' . $bRow['id']));
        $bRowName = trim((string)($bData['name'] ?? $bData['bankName'] ?? ''));

        if (!$fallbackBankRow) {
            $fallbackBankRow = $bRow;
        }
        if (!$bokBankRow && !empty($bRowName) && (mb_stripos($bRowName, 'الخرطوم') !== false || mb_stripos($bRowName, 'بنكك') !== false)) {
            $bokBankRow = $bRow;
        }
        if (!empty($preferredBankIdClean) && ($bRowId === $preferredBankIdClean || (string)$bRow['id'] === $preferredBankIdClean)) {
            $matchedBankRow = $bRow;
            break;
        }
        if (!empty($preferredBankName) && !empty($bRowName) && (mb_stripos($bRowName, $preferredBankName) !== false || mb_stripos($preferredBankName, $bRowName) !== false)) {
            $matchedBankRow = $bRow;
            break;
        }
    }

    if (!$matchedBankRow && empty($overrideBankId) && empty($overrideBankName) && (empty($bankCode) || $bankCode === '170')) {
        $matchedBankRow = $bokBankRow ?: $fallbackBankRow;
    }

    $recAccFullCode = '';
    $bankObj = null;
    if (preg_match('/^(safe|supp|cust|wh|exp|emp)-(.+)$/', $preferredBankId, $mNonBank)) {
        $recPrefix = $mNonBank[1] . '-';
        $bankFrontendId = $mNonBank[2];
        $recAccFullCode = $preferredBankId;
        $resolvedBankName = !empty($preferredBankName) ? $preferredBankName : (!empty($bankName) ? $bankName : $preferredBankId);
        $tblMap = ['safe-' => 'safes', 'supp-' => 'suppliers', 'cust-' => 'customers', 'exp-' => 'accounts'];
        if ($shouldPostNow && isset($tblMap[$recPrefix])) {
            $tTbl = $tblMap[$recPrefix];
            try {
                $stEnt = $pdo->prepare("SELECT id, data FROM {$tTbl} WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) FOR UPDATE");
                $stEnt->execute([$tenantId]);
                while ($er = $stEnt->fetch(PDO::FETCH_ASSOC)) {
                    $eObj = json_decode($er['data'], true) ?: [];
                    if ((string)($eObj['id'] ?? '') === $bankFrontendId) {
                        $resolvedBankName = $eObj['name'] ?? $eObj['safeName'] ?? $resolvedBankName;
                        $delta = $isOutbound
                            ? (($recPrefix === 'supp-') ? $amount : -$amount)
                            : (($recPrefix === 'supp-') ? -$amount : $amount);
                        $eObj['currentBalance'] = (float)($eObj['currentBalance'] ?? 0) + $delta;
                        $pdo->prepare("UPDATE {$tTbl} SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($eObj, JSON_UNESCAPED_UNICODE), $er['id'], $tenantId]);
                        $bankObj = $eObj;
                        break;
                    }
                }
            } catch (Throwable $entErr) {}
        }
    } elseif ($matchedBankRow) {
        $lockBankStmt = $pdo->prepare("SELECT id, data FROM banks WHERE id = ? AND tenant_id = ? FOR UPDATE");
        $lockBankStmt->execute([$matchedBankRow['id'], $tenantId]);
        $lockedBankRow = $lockBankStmt->fetch(PDO::FETCH_ASSOC) ?: $matchedBankRow;
        $bankObj = json_decode($lockedBankRow['data'], true) ?: [];
        $bankFrontendId = $bankObj['id'] ?? ('B-' . $matchedBankRow['id']);
        $resolvedBankName = $bankObj['name'] ?? $bankObj['bankName'] ?? 'بنك الخرطوم';
        if ($shouldPostNow) {
            $bankObj['currentBalance'] = (float)($bankObj['currentBalance'] ?? 0) + ($isOutbound ? -$amount : $amount);
            $updBank = $pdo->prepare("UPDATE banks SET data = ? WHERE id = ? AND tenant_id = ?");
            $updBank->execute([json_encode($bankObj, JSON_UNESCAPED_UNICODE), $matchedBankRow['id'], $tenantId]);
        }
    } else {
        $bankFrontendId = 'B-1781625755439';
        $resolvedBankName = !empty($overrideBankName) ? $overrideBankName : 'بنك الخرطوم';
        $bankObj = [
            'id' => $bankFrontendId,
            'name' => $resolvedBankName,
            'type' => 'bank',
            'branch' => 'الرئيسي',
            'iban' => '',
            'swift' => '',
            'currency' => 'SDG',
            'maxLimit' => 0,
            'minLimit' => 0,
            'openingBalance' => 0,
            'currentBalance' => $shouldPostNow ? ($isOutbound ? -$amount : $amount) : 0,
            'confidentiality' => '1',
            'isInactive' => false
        ];
        $insBank = $pdo->prepare("INSERT INTO banks (tenant_id, data) VALUES (?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data)");
        $insBank->execute([$tenantId, json_encode($bankObj, JSON_UNESCAPED_UNICODE)]);
    }

    // 3. Generate Sequential Voucher Number (`E-` for inbound single_receipts, `P-` for outbound single_payments)
    $sysRate = function_exists('getSystemUsdExchangeRate') ? (float)getSystemUsdExchangeRate($pdo, $tenantId) : 5999.0;
    if ($sysRate <= 0) $sysRate = 5999.0;

    $vNo = !empty($existingVoucherNo) ? $existingVoucherNo : '';
    if (empty($vNo)) {
        $maxSeqNo = 0;
        foreach (['single_receipts', 'single_payments'] as $seqTbl) {
            try {
                $stSeq = $pdo->prepare("SELECT frontend_id FROM {$seqTbl} WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stSeq->execute([$tenantId]);
                while ($fid = $stSeq->fetchColumn()) {
                    $fid = trim((string)$fid);
                    if (ctype_digit($fid)) {
                        $n = (int)$fid;
                        if ($n > $maxSeqNo && $n < 999999) $maxSeqNo = $n;
                    } elseif (preg_match('/^[ERP][-_]?(\d+)$/i', $fid, $ms)) {
                        $n = (int)$ms[1];
                        if ($n > $maxSeqNo && $n < 999999) $maxSeqNo = $n;
                    } elseif (preg_match('/^[ERP]\d{4}(\d+)$/i', $fid, $ms)) {
                        $n = (int)$ms[1];
                        if ($n > $maxSeqNo && $n < 999999) $maxSeqNo = $n;
                    }
                }
            } catch (Throwable $seqErr) {}
        }
        $vNo = ($isOutbound ? 'P-' : 'E-') . ($maxSeqNo + 1);
    }

    $today = '';
    $nowTime = '';
    $rawRecDateStr = trim((string)($receipt['receipt_date'] ?? ''));
    if ($rawRecDateStr !== '' && preg_match('/^(20\d{2}-\d{2}-\d{2})(?:\s+(\d{1,2}:\d{2}(?::\d{2})?))?/', $rawRecDateStr, $mRd)) {
        $today = $mRd[1];
        if (!empty($mRd[2])) $nowTime = $mRd[2];
    } elseif (!empty($receipt['notes']) && preg_match('/\b(20\d{2}[-\/]\d{2}[-\/]\d{2})(?:\s+(\d{1,2}:\d{2}(?::\d{2})?))?\b/', (string)$receipt['notes'], $mNt)) {
        $today = str_replace('/', '-', $mNt[1]);
        if (!empty($mNt[2])) $nowTime = $mNt[2];
    } elseif (!empty($receipt['created_at']) && preg_match('/^(20\d{2}-\d{2}-\d{2})(?:\s+(\d{1,2}:\d{2}(?::\d{2})?))?/', (string)$receipt['created_at'], $mCr)) {
        $today = $mCr[1];
        if (!empty($mCr[2])) $nowTime = $mCr[2];
    }
    if (empty($today)) $today = date('Y-m-d');
    if (empty($nowTime)) $nowTime = date('H:i');
    $routingAuditSuffix = '';
    if (!empty($resolvedCust['matched_code'])) {
        $routingAuditSuffix .= ' [كود: ' . $resolvedCust['matched_code'] . ']';
    }
    $cleanCustPhone9 = substr(preg_replace('/\D+/', '', (string)$custPhone), -9);
    $cleanOrigPhone9 = substr(preg_replace('/\D+/', '', (string)$originalSenderPhone), -9);
    if ($effectiveDelegateLabel !== '') {
        $routingAuditSuffix .= ' [مندوب: ' . $effectiveDelegateLabel . ($originalSenderPhone !== '' ? (' - ' . $originalSenderPhone) : '') . ']';
    } elseif ($cleanOrigPhone9 !== '' && $cleanCustPhone9 !== '' && $cleanOrigPhone9 !== $cleanCustPhone9) {
        $routingAuditSuffix .= ' [مرسل: ' . $originalSenderPhone . ']';
    }

    if ($isOutbound) {
        $voucherDesc = 'صرف إشعار تحويل بنكي صادر (خصم) (' . $resolvedBankName . ') رقم العملية: ' . $transferNo . ' - ' . $partyLabelAr . ': ' . $custName . $routingAuditSuffix . ' من ' . $resolvedBankName;
        $itemStatement = 'إشعار تحويل صادر (خصم) ' . $resolvedBankName . ' رقم ' . $transferNo . $routingAuditSuffix;
    } else {
        $voucherDesc = 'سداد إشعار تحويل بنكي (' . $resolvedBankName . ') رقم العملية: ' . $transferNo . ' - ' . $partyLabelAr . ': ' . $custName . $routingAuditSuffix . ' إلى ' . $resolvedBankName;
        $itemStatement = 'إشعار تحويل ' . $resolvedBankName . ' رقم ' . $transferNo . $routingAuditSuffix;
    }

    $amtLocalVal = ($currency === 'SDG') ? $amount : round($amount * $sysRate, 2);
    $amtForeignVal = ($currency === 'SDG') ? round($amount / $sysRate, 2) : $amount;
    $bankAccCode = $recAccFullCode ?: ('bank-' . $bankFrontendId);
    $partyAccCode = $partyPrefix . $custFrontendId;
    $voucherFromAcc = $isOutbound ? $bankAccCode : $partyAccCode;
    $voucherFromName = $isOutbound ? $resolvedBankName : $custName;
    $voucherToAcc = $isOutbound ? $partyAccCode : $bankAccCode;
    $voucherToName = $isOutbound ? $custName : $resolvedBankName;
    $voucherTypeStr = $isOutbound ? 'payment' : 'receipt';
    $voucherTable = $isOutbound ? 'single_payments' : 'single_receipts';
    $transferStmtPrefix = $isOutbound ? ('إشعار صادر #' . $receiptId . ' - ' . $custName . $routingAuditSuffix) : ('إشعار وارد #' . $receiptId . ' - ' . $custName . $routingAuditSuffix);

    $voucherObj = [
        'id' => $vNo,
        'voucherNo' => $vNo,
        'type' => $voucherTypeStr,
        'direction' => $direction,
        'isGrouped' => false,
        'source' => $isOutbound ? 'whatsapp_outbound' : 'whatsapp_inbound',
        'inboundReceiptId' => (int)$receiptId,
        'receiptImage' => $receipt['receipt_image'] ?? '',
        'mainAccount' => $bankAccCode,
        'toAccount' => $voucherToAcc,
        'toAccountName' => $voucherToName,
        'fromAccount' => $voucherFromAcc,
        'fromAccountName' => $voucherFromName,
        'customerId' => $custFrontendId,
        'customerName' => $custName,
        'date' => $today,
        'time' => $nowTime,
        'receiptDate' => $today,
        'receiptTime' => $nowTime,
        'description' => $voucherDesc,
        'statement' => $voucherDesc,
        'notes' => $voucherDesc,
        'totalAmount' => $amtLocalVal,
        'amount' => $amtLocalVal,
        'amountLocal' => $amtLocalVal,
        'foreignAmount' => $amtForeignVal,
        'amountForeign' => $amtForeignVal,
        'currency' => $currency,
        'exchangeRate' => $sysRate,
        'systemExchangeRate' => $sysRate,
        'paymentMethod' => 'bank',
        'paymentMethods' => ['bank'],
        'bankAmount' => $amtLocalVal,
        'cashAmount' => 0,
        'chequeAmount' => 0,
        'checkNo' => '',
        'checkBranch' => '',
        'checkDate' => '',
        'checkDueDate' => '',
        'mobileTransferNo' => $transferNo,
        'mobileNote' => $voucherDesc,
        'transfers' => [
            [
                'amount' => $amtLocalVal,
                'bankName' => $resolvedBankName,
                'transferNo' => $transferNo,
                'date' => $today,
                'time' => $nowTime,
                'statement' => $transferStmtPrefix
            ]
        ],
        'bankTransfers' => [
            [
                'amount' => $amtLocalVal,
                'bankName' => $resolvedBankName,
                'transferNo' => $transferNo,
                'date' => $today,
                'time' => $nowTime,
                'statement' => $transferStmtPrefix
            ]
        ],
        'cheques' => [],
        'items' => [
            [
                'account' => $partyAccCode,
                'accountId' => $partyAccCode,
                'accountName' => $custName,
                'amount' => $amount,
                'statement' => $itemStatement,
                'costCenter' => '',
                'costCenterId' => '',
                'costCenterName' => '',
                'paymentMethods' => ['bank'],
                'paymentMethod' => 'bank',
                'cashAmount' => 0,
                'cashSafe' => '',
                'cashStatement' => '',
                'bankAmount' => $amount,
                'bankTransfers' => [
                    [
                        'amount' => $amount,
                        'bankName' => $resolvedBankName,
                        'transferNo' => $transferNo,
                        'statement' => $transferStmtPrefix
                    ]
                ],
                'chequeAmount' => 0,
                'cheques' => [],
                'bankName' => $resolvedBankName,
                'transferNo' => $transferNo,
                'chequeBank' => '',
                'chequeNo' => '',
                'chequeDate' => '',
                'chequeDueDate' => ''
            ]
        ],
        'isPosted' => $shouldPostNow,
        'deleted' => false,
        'createdAt' => gmdate('Y-m-d\TH:i:s.v\Z'),
        'createdBy' => 9,
        'createdByName' => $isOutbound ? 'النظام الذكي (إشعارات صادرة)' : 'النظام الذكي (فحص الإشعارات)'
    ];

    $vJsonEncoded = json_encode($voucherObj, JSON_UNESCAPED_UNICODE);
    $chkSingle = $pdo->prepare("SELECT id FROM {$voucherTable} WHERE tenant_id = ? AND frontend_id = ? LIMIT 1");
    $chkSingle->execute([$tenantId, $vNo]);
    $exSingleId = $chkSingle->fetchColumn();
    if ($exSingleId) {
        $pdo->prepare("UPDATE {$voucherTable} SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([$vJsonEncoded, $exSingleId, $tenantId]);
    } else {
        $pdo->prepare("INSERT INTO {$voucherTable} (tenant_id, data) VALUES (?, ?)")->execute([$tenantId, $vJsonEncoded]);
    }

    // 4. Insert General Ledger Double-Entry Records in `gl_entries` ONLY when posted (`$shouldPostNow === true`)
    // Inbound: DR Bank / CR Party | Outbound: DR Party / CR Bank
    if ($shouldPostNow) {
        try {
            $drAcc = $isOutbound ? $partyAccCode : $bankAccCode;
            $drName = $isOutbound ? $custName : $resolvedBankName;
            $crAcc = $isOutbound ? $bankAccCode : $partyAccCode;
            $crName = $isOutbound ? $resolvedBankName : $custName;
            $glDr = [
                'id' => 'GL-' . $vNo . '-DR',
                'refNo' => $vNo,
                'voucherNo' => $vNo,
                'voucherId' => $vNo,
                'date' => $today,
                'account' => $drAcc,
                'accountId' => $drAcc,
                'accountName' => $drName,
                'debit' => $amtLocalVal,
                'credit' => 0,
                'debitForeign' => $amtForeignVal,
                'creditForeign' => 0,
                'description' => $voucherDesc,
                'type' => $voucherTypeStr,
                'currency' => $currency,
                'exchangeRate' => $sysRate,
                'status' => 'posted',
                'createdAt' => gmdate('Y-m-d\TH:i:s.v\Z')
            ];
            $glCr = [
                'id' => 'GL-' . $vNo . '-CR',
                'refNo' => $vNo,
                'voucherNo' => $vNo,
                'voucherId' => $vNo,
                'date' => $today,
                'account' => $crAcc,
                'accountId' => $crAcc,
                'accountName' => $crName,
                'debit' => 0,
                'credit' => $amtLocalVal,
                'debitForeign' => 0,
                'creditForeign' => $amtForeignVal,
                'description' => $voucherDesc,
                'type' => $voucherTypeStr,
                'currency' => $currency,
                'exchangeRate' => $sysRate,
                'status' => 'posted',
                'createdAt' => gmdate('Y-m-d\TH:i:s.v\Z')
            ];
            $insGl = $pdo->prepare("INSERT INTO gl_entries (tenant_id, data) VALUES (?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data)");
            $insGl->execute([$tenantId, json_encode($glDr, JSON_UNESCAPED_UNICODE)]);
            $insGl->execute([$tenantId, json_encode($glCr, JSON_UNESCAPED_UNICODE)]);
        } catch (Exception $glErr) {
            error_log('Inbound Receipt GL Insert Warning: ' . $glErr->getMessage());
        }
    }

    // 5. Update `inbound_bank_receipts`
    $updatedNotes = trim((string)($receipt['notes'] ?? ''));
    $updatedNotes = preg_replace('/\s*\|\s*⏳ بانتظار التمرير والترحيل في شاشة الترحيل \([^)]*\)/u', '', $updatedNotes);
    $updatedNotes = preg_replace('/^⏳ بانتظار التمرير والترحيل في شاشة الترحيل \([^)]*\)\s*\|?\s*/u', '', $updatedNotes);

    if ($shouldPostNow) {
        $postedTag = $isOutbound
            ? ('📤 تم الخصم والترحيل من الحساب (' . $resolvedBankName . ') بسند صرف ' . $vNo)
            : ('✅ تم التنزيل في الحسابات (' . $resolvedBankName . ') بالسند ' . $vNo);
        if (mb_strpos($updatedNotes, $vNo) === false) {
            $updatedNotes = !empty($updatedNotes) ? ($updatedNotes . ' | ' . $postedTag) : $postedTag;
        }
        $newInbStatus = 'verified';
        $newIssueReason = null;
    } else {
        $holdTag = '⏳ بانتظار التمرير والترحيل في شاشة الترحيل (' . $vNo . ' -> ' . $resolvedBankName . ')';
        if (mb_strpos($updatedNotes, $vNo) === false) {
            $updatedNotes = !empty($updatedNotes) ? ($updatedNotes . ' | ' . $holdTag) : $holdTag;
        }
        $newInbStatus = 'pending';
        $newIssueReason = 'awaiting_posting_approval';
    }

    $updInb = $pdo->prepare("UPDATE inbound_bank_receipts 
        SET customer_id = ?, customer_name = ?, customer_phone = ?, bank_name = ?, bank_code = ?, voucher_no = ?, status = ?, issue_reason = ?, notes = ?, updated_at = NOW() 
        WHERE id = ? AND tenant_id = ?");
    $storedInbPartyId = $isSupplierParty ? ('supp-' . $custFrontendId) : $custFrontendId;
    $storedInbBankCode = $recAccFullCode ?: $bankFrontendId;
    $updInb->execute([$storedInbPartyId, $custName, $custPhone, $resolvedBankName, $storedInbBankCode, $vNo, $newInbStatus, $newIssueReason, $updatedNotes, $receiptId, (string)$tenantId]);
    if ($startedTx && $pdo->inTransaction()) {
        $pdo->commit();
    }
    } catch (Throwable $txErr) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $txErr;
    }

    $adminNotificationText = $shouldPostNow
        ? ($isOutbound
            ? ("📤 إشعار لمدير النظام: تم اعتماد وخصم إشعار تحويل صادر بمبلغ (" . number_format($amount, 2) . " {$currency}) رقم العملية (" . $transferNo . ") من حساب (" . $custName . ") عبر (" . $resolvedBankName . ") بسند صرف (" . $vNo . ").")
            : ("🔔 إشعار لمدير النظام: تم فحص وإضافة إشعار بنكي بمبلغ (" . number_format($amount, 2) . " {$currency}) رقم العملية (" . $transferNo . ") في حساب (" . $custName . ") إلى حساب (" . $resolvedBankName . ") وحفظه تلقائياً بالسند رقم (" . $vNo . ")."))
        : ("👁️ إشعار لمدير النظام: تم استلام وفحص إشعار بنكي " . ($isOutbound ? "صادر (خصم) " : "") . "بمبلغ (" . number_format($amount, 2) . " {$currency}) رقم العملية (" . $transferNo . ") لحساب (" . $custName . ") عبر (" . $resolvedBankName . ") وهو بانتظار المراجعة والاعتماد بالسند (" . $vNo . ").");

    recordAdminInboundNotification($pdo, (string)$tenantId, [
        'receipt_id' => (int)$receiptId,
        'voucher_no' => $vNo,
        'direction' => $direction,
        'customer_id' => $custFrontendId,
        'customer_name' => $custName,
        'bank_id' => $bankFrontendId,
        'bank_name' => $resolvedBankName,
        'approval_mode' => $effectiveApprovalMode,
        'amount' => $amount,
        'transfer_no' => $transferNo,
        'message' => $adminNotificationText,
        'created_at' => date('Y-m-d H:i:s')
    ]);

    // Compute customer's updated balance after posting so both WhatsApp reply and UI can display the exact live balance immediately
    $newBalanceLabel = '';
    $newBalanceValue = 0.0;
    $newBalanceUsd = 0.0;
    $resolvedTenantTitle = '';
    try {
        $tNmSt = $pdo->prepare("SELECT company_name FROM tenants WHERE id = ? LIMIT 1");
        $tNmSt->execute([$tenantId]);
        $resolvedTenantTitle = trim((string)($tNmSt->fetchColumn() ?: ''));
    } catch (Throwable $ignore) {}
    if ($shouldPostNow && empty($options['_inside_statement_build'])) {
        $curBal = (float)($custObj['currentBalance'] ?? 0);
        if ($isSupplierParty) {
            $curBal = -$curBal; // Normalize supplier balance to canonical net-debit sign (+debit / -credit)
        }
        try {
            if (function_exists('buildDetailedAccountStatementForWhatsApp')) {
                $balCheck = buildDetailedAccountStatementForWhatsApp($pdo, $tenantId, $isSupplierParty ? 'supplier' : 'customer', $custObj, [
                    'mode' => 'balance_only',
                    'returnStructured' => true,
                    '_inside_statement_build' => true
                ]);
                if (is_array($balCheck) && isset($balCheck['voucher_data']['net_balance_local'])) {
                    $netAbs = (float)$balCheck['voucher_data']['net_balance_local'];
                    $netUsdAbs = (float)($balCheck['voucher_data']['net_balance_usd'] ?? $balCheck['voucher_data']['net_balance_foreign'] ?? 0);
                    $stType = $balCheck['voucher_data']['status_type'] ?? 'settled';
                    $curBal = ($stType === 'debit') ? $netAbs : (($stType === 'credit') ? -$netAbs : 0.0);
                    $newBalanceUsd = ($stType === 'debit') ? $netUsdAbs : (($stType === 'credit') ? -$netUsdAbs : 0.0);
                    if (empty($resolvedTenantTitle) && !empty($balCheck['voucher_data']['company_name'])) {
                        $resolvedTenantTitle = trim((string)$balCheck['voucher_data']['company_name']);
                    }
                }
            }
        } catch (Throwable $e) {}
        $newBalanceValue = $curBal;
        $usdTag = abs($newBalanceUsd) > 0.01 ? (' ($' . number_format(abs($newBalanceUsd), 2) . ')') : '';
        $newBalanceLabel = $curBal > 0.009
            ? ('🔴 ' . number_format($curBal, 0) . ' ' . $currency . $usdTag . ' (مدين / عليه)')
            : ($curBal < -0.009 ? ('🟢 ' . number_format(abs($curBal), 0) . ' ' . $currency . $usdTag . ' (دائن / له)') : '🟢 0 ' . $currency . ' (خالص / متوازن)');
    }

    // Resolve party access mode & enforce R1 ("موقوف" = ZERO outbound WhatsApp notifications)
    $partyAccessModeDirect = strtolower(trim((string)($custObj['statementAccessMode'] ?? 'detailed')));
    if (!in_array($partyAccessModeDirect, ['disabled', 'balance_only', 'detailed'], true)) {
        $partyAccessModeDirect = 'detailed';
    }
    $partyStoppedForWaDirect = !empty($custObj) && isAccountFullyStoppedForWhatsApp($custObj, $policy);

    // Send WhatsApp notification directly to customer's registered WhatsApp number when manually assigned/approved OR when routed via Delegate/PIN/Name from a different sender phone (both auto_post and review_first)
    $whatsappNotified = false;
    $suppressWaNotify = !empty($options['suppress_whatsapp_notify']) || $partyStoppedForWaDirect;
    $custTargetWa = trim((string)($custObj['whatsapp'] ?? ($custObj['phone'] ?? ($custObj['whatsappLid'] ?? ''))));
    if (!$suppressWaNotify && !empty($custTargetWa) && strlen(preg_replace('/\D/', '', $custTargetWa)) >= 7) {
        $cleanTargetDigits = substr(preg_replace('/\D/', '', $custTargetWa), -9);
        $cleanSenderDigits = substr(preg_replace('/\D/', '', (string)$originalSenderPhone), -9);
        $isFromDelegateOrOther = !$isOutbound && (
            (($resolvedCust['matched_by'] ?? '') === 'sub_phone')
            || $effectiveDelegateLabel !== ''
            || (!empty($cleanTargetDigits) && $cleanSenderDigits !== '' && $cleanTargetDigits !== $cleanSenderDigits)
        );
        $shouldNotifyCustomerWa = !empty($options['notify_customer_whatsapp']) || $isFromDelegateOrOther;
        if ($shouldPostNow && $shouldNotifyCustomerWa) {
            $balLabel = $newBalanceLabel !== '' ? $newBalanceLabel : '🟢 0 ' . $currency . ' (خالص)';
            $prevBalVal = $isOutbound ? ($newBalanceValue - (float)$amount) : ($newBalanceValue + (float)$amount);
            $prevBalFmt = number_format(abs($prevBalVal), 0) . ' ' . $currency . ($prevBalVal > 0.009 ? ' (عليه)' : ($prevBalVal < -0.009 ? ' (له)' : ''));
            $hdrOrg = $resolvedTenantTitle !== '' ? $resolvedTenantTitle : 'الإدارة المالية المعتمدة';
            $nowStamp = date('Y-m-d H:i');
            $senderNoteLine = $isFromDelegateOrOther
                ? ("📲 *عبر:* " . ($effectiveDelegateLabel !== '' ? ($effectiveDelegateLabel . ' (' . $originalSenderPhone . ')') : $originalSenderPhone) . "\n")
                : "";
            $titleApproved = $isOutbound
                ? "📤 *تم الترحيل والاعتماد والخصم من حسابكم* | 🕒 {$nowStamp}"
                : "✅ *تم الترحيل والاعتماد والإضافة لحسابكم* | 🕒 {$nowStamp}";
            $amtApproved = $isOutbound
                ? ("🔴 *المخصوم المعتمد:* *" . number_format($amount, 0) . " {$currency}*")
                : ("🟢 *المضاف المعتمد:* *" . number_format($amount, 0) . " {$currency}*");
            $directGovFooter = buildWhatsAppGovernanceFooter($pdo, $tenantId, normalizePhoneNumber($custTargetWa) ?: $custTargetWa, $partyAccessModeDirect, true);
            $waCustomerMsg = "🏛️ *{$hdrOrg}*\n"
                . "{$titleApproved}\n"
                . "━━━━━━━━━━━━━━\n"
                . "👤 *الحساب:* {$custName}\n"
                . $senderNoteLine
                . "🧾 *رقم السند:* #{$vNo} | 🏦 *{$resolvedBankName}*\n"
                . "🔢 *رقم العملية:* `{$transferNo}`\n"
                . "━━━━━━━━━━━━━━\n"
                . "▫️ *الرصيد السابق:* {$prevBalFmt}\n"
                . "{$amtApproved}\n"
                . "⚖️ *الرصيد الحالي المحدّث:* *{$balLabel}*\n"
                . "━━━━━━━━━━━━━━\n"
                . $directGovFooter;
            $whatsappNotified = sendInboundWhatsAppNotification($tenantId, $custTargetWa, $waCustomerMsg, $waSlot, ['pdo' => $pdo, 'category' => 'direct_approval', 'receipt_id' => $receiptId]);

            // Also send approval confirmation back to distinct delegate / unregistered-PIN sender (hiding balance if delegate lacks balance permission)
            if ($isFromDelegateOrOther && $cleanSenderDigits !== '' && $cleanSenderDigits !== $cleanTargetDigits) {
                $dPerms = is_array($resolvedCust['delegate_perms'] ?? null) ? $resolvedCust['delegate_perms'] : ['canCheckBalance' => true];
                $senderCanSeeBal = !array_key_exists('canCheckBalance', $dPerms) || (bool)$dPerms['canCheckBalance'];
                $delDirectFooter = buildWhatsAppGovernanceFooter($pdo, $tenantId, normalizePhoneNumber($originalSenderPhone) ?: $originalSenderPhone, $senderCanSeeBal ? $partyAccessModeDirect : 'disabled', $senderCanSeeBal);
                $senderApprovalMsg = $senderCanSeeBal
                    ? $waCustomerMsg
                    : ("🏛️ *{$hdrOrg}*\n{$titleApproved}\n━━━━━━━━━━━━━━\n👤 *الحساب:* {$custName}\n🧾 *رقم السند:* #{$vNo} | 🏦 *{$resolvedBankName}*\n🔢 *رقم العملية:* `{$transferNo}`\n{$amtApproved}\n✅ *تم الترحيل والاعتماد بنجاح وتحديث رصيد صاحب الحساب.*\n{$delDirectFooter}");
                sendInboundWhatsAppNotification($tenantId, $originalSenderPhone, $senderApprovalMsg, $waSlot, ['pdo' => $pdo, 'category' => 'direct_approval_delegate', 'receipt_id' => $receiptId]);
            }
        } elseif (!$shouldPostNow && $isFromDelegateOrOther) {
            $senderBadge = $effectiveDelegateLabel !== ''
                ? ($effectiveDelegateLabel . ($originalSenderPhone !== '' ? (' (' . $originalSenderPhone . ')') : ''))
                : $originalSenderPhone;
            $waReviewMsg = "⏳ *إشعار تحويل وارد قيد المراجعة*\n"
                . "━━━━━━━━━━━━━━\n"
                . "👤 *الحساب:* {$custName}\n"
                . (!empty($senderBadge) ? "📲 *المرسل / المندوب:* {$senderBadge}\n" : "")
                . "💰 *المبلغ:* " . number_format($amount, 2) . " {$currency}\n"
                . "🔢 *رقم العملية:* {$transferNo}\n"
                . "🏦 *البنك المستلم:* {$resolvedBankName}\n"
                . "📌 *الحالة:* الإشعار قيد التدقيق والمراجعة ولا ينزل في الحساب إلا بعد الاعتماد والترحيل من الإدارة المالية.";
            $whatsappNotified = sendInboundWhatsAppNotification($tenantId, $custTargetWa, $waReviewMsg, $waSlot, ['pdo' => $pdo, 'category' => 'owner_delegate_review_alert', 'receipt_id' => $receiptId]);
        }
    }

    $auditActorRole = $isOutbound
        ? 'outbound_company'
        : ((($resolvedCust['matched_by'] ?? '') === 'sub_phone') ? 'delegate' : ((($resolvedCust['matched_by'] ?? '') === 'statement_pin') ? 'pin_guest' : 'owner'));
    logGovernanceAuditEvent($pdo, $tenantId, $shouldPostNow ? 'receipt_posted' : 'receipt_awaiting_approval', [
        'actor_role' => $auditActorRole,
        'actor_phone' => (string)$originalSenderPhone,
        'entity_type' => $isSupplierParty ? 'supplier' : 'customer',
        'entity_id' => ($isSupplierParty && !str_starts_with((string)$custFrontendId, 'supp-')) ? ('supp-' . $custFrontendId) : (string)$custFrontendId,
        'entity_name' => $custName,
        'receipt_id' => $receiptId,
        'voucher_no' => $vNo ?: null,
        'direction' => $direction,
        'wa_slot' => $waSlot,
        'amount' => (float)$amount,
        'status' => $shouldPostNow ? 'verified' : 'awaiting_approval',
        'details' => ['approval_mode' => $effectiveApprovalMode, 'bank_name' => $resolvedBankName, 'delegate_label' => $effectiveDelegateLabel, 'transfer_no' => $transferNo]
    ]);

    return [
        'success' => true,
        'already_posted' => false,
        'approval_mode' => $effectiveApprovalMode,
        'statement_access_mode' => $partyAccessModeDirect,
        'direction' => $direction,
        'is_posted' => $shouldPostNow,
        'whatsapp_notified' => $whatsappNotified,
        'voucher_no' => $vNo,
        'customer_id' => $custFrontendId,
        'customer_name' => $custName,
        'customer_phone' => $custPhone,
        'bank_id' => $bankFrontendId,
        'bank_name' => $resolvedBankName,
        'new_balance_value' => $newBalanceValue,
        'new_balance_usd' => $newBalanceUsd,
        'tenant_name' => $resolvedTenantTitle,
        'new_balance_label' => $newBalanceLabel,
        'voucher' => $voucherObj,
        'customer' => $custObj,
        'bank' => $bankObj,
        'admin_notification' => $adminNotificationText,
        'message' => $shouldPostNow
            ? ($isOutbound
                ? ('تم فحص الإشعار الصادر وخصمه من حساب (' . $custName . ') من (' . $resolvedBankName . ') بنجاح بسند صرف رقم ' . $vNo)
                : ('تم فحص الإشعار وتنزيله في حساب (' . $custName . ') إلى (' . $resolvedBankName . ') بنجاح بالسند رقم ' . $vNo))
            : ('تم فحص الإشعار وحفظه بانتظار التمرير والترحيل في حساب (' . $custName . ') (' . $resolvedBankName . ') بالسند رقم ' . $vNo)
    ];
}

// -------------------------------------------------------------
// Helper: Normalize Sudanese & International Phone Numbers (09.../01... -> 249...)
// -------------------------------------------------------------
if (!function_exists('normalizePhoneNumber')) {
    function normalizePhoneNumber($phone) {
        $raw = trim((string)$phone);
        if ($raw === '') return '';
        if (stripos($raw, '@lid') !== false) return $raw;
        $digits = preg_replace('/\D+/', '', function_exists('normalizeInboundDigits') ? normalizeInboundDigits($raw) : $raw);
        if ($digits === '') return '';
        if (strpos($digits, '00') === 0) $digits = substr($digits, 2);
        if (strlen($digits) === 10 && $digits[0] === '0' && ($digits[1] === '9' || $digits[1] === '1')) {
            $digits = '249' . substr($digits, 1);
        } elseif (strlen($digits) === 9 && ($digits[0] === '9' || $digits[0] === '1')) {
            $digits = '249' . $digits;
        }
        return $digits;
    }
}

// -------------------------------------------------------------
// Helper: Notify Registered Managers (1..4+ slots) for Inbound Receipt — Strictly Tenant-Isolated
// -------------------------------------------------------------
/**
 * Resolve all active registered Managers (slots 1..4) & Employees (slots 5..16)
 * configured to receive instant WhatsApp receipt copies for a tenant.
 */
function resolveRegisteredManagerRecipients($pdo, $activeTenantId, array $extraRuleKeys = []): array {
    $tid = intval($activeTenantId);
    if ($tid <= 0) return [];
    $cfgFileTenant = dirname(__DIR__) . '/uploads/receipts_inbox/' . $tid . '/manager_alerts_' . $tid . '.json';
    $cfgFileLegacy = dirname(__DIR__) . '/uploads/receipts_inbox/manager_alerts_' . $tid . '.json';
    $cfgFile = is_file($cfgFileTenant) ? $cfgFileTenant : $cfgFileLegacy;
    $mgrCfg = is_file($cfgFile) ? json_decode((string)@file_get_contents($cfgFile), true) : null;
    if (!is_array($mgrCfg) && $pdo instanceof PDO) {
        try {
            $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?) LIMIT 1");
            $st->execute(['manager_alerts_' . $tid, 'erp_manager_alerts_' . $tid]);
            $rawDb = $st->fetchColumn();
            if (is_string($rawDb) && $rawDb !== '') $mgrCfg = json_decode($rawDb, true);
        } catch (Throwable $ignore) {}
    }
    if (!is_array($mgrCfg) || empty($mgrCfg['recipients']) || !is_array($mgrCfg['recipients'])) return [];

    $keysToCheck = array_unique(array_merge(['wa_receipts_tray'], $extraRuleKeys));
    $traySlots = [];
    if (isset($mgrCfg['alertMap']) && is_array($mgrCfg['alertMap'])) {
        foreach ($keysToCheck as $rk) {
            if (!empty($mgrCfg['alertMap'][$rk]) && is_array($mgrCfg['alertMap'][$rk])) {
                foreach ($mgrCfg['alertMap'][$rk] as $s) { $traySlots[] = intval($s); }
            }
        }
        $traySlots = array_values(array_unique(array_filter($traySlots, fn($v) => $v >= 1 && $v <= 28)));
    }
    // لا تفعيل تلقائي: يصل الإشعار فقط لمن عليه علامة صح في شاشة التنبيهات (1..28)
    if (empty($traySlots)) return [];

    $out = [];
    foreach ($mgrCfg['recipients'] as $rcp) {
        $sl = intval($rcp['slot'] ?? 0);
        if ($sl < 1 || $sl > 28) continue; // 8 managers (1..8) + 20 employees (9..28)
        $ph = normalizePhoneNumber((string)($rcp['phone'] ?? ''));
        if (strlen(preg_replace('/\D+/', '', $ph)) < 8) continue;
        if (in_array($sl, $traySlots, true)) {
            $out[$ph] = [
                'slot' => $sl,
                'role' => (string)($rcp['role'] ?? ($sl <= 8 ? "مدير {$sl}" : "موظف " . ($sl - 8))),
                'phone' => $ph,
            ];
        }
    }
    return $out;
}

function notifyRegisteredManagersForReceipt($pdo, $activeTenantId, $info = []) {
    $tid = intval($activeTenantId);
    if ($tid <= 0) return false;
    $recStatus = (string)($info['status'] ?? '');
    $issue = (string)($info['issue_reason'] ?? '');
    $extraKeys = [];
    if ($recStatus === 'duplicate_rejected' || $issue === 'duplicate') $extraKeys[] = 'fin_duplicate_transfer_no';
    $resolvedMap = resolveRegisteredManagerRecipients($pdo, $tid, $extraKeys);
    $srcSlot = max(1, min(4, intval($info['wa_slot'] ?? 1)));
    // إضافة أرقام قنوات واتساب المؤسسة الأربعة (1..4) المؤشّرة في مصفوفة العكس التبادلي (waMirrorMatrix) بحوكمة وعزل تام للمنشأة
    $mCfgFile = dirname(__DIR__) . '/uploads/receipts_inbox/' . $tid . '/manager_alerts_' . $tid . '.json';
    $mCfgData = is_file($mCfgFile) ? (json_decode((string)@file_get_contents($mCfgFile), true) ?: []) : [];
    if (empty($mCfgData)) {
        try {
            $gsM = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $gsM->execute(['manager_alerts_' . $tid]);
            $gsVal = $gsM->fetchColumn();
            if ($gsVal) $mCfgData = json_decode((string)$gsVal, true) ?: [];
        } catch (Throwable $ignore) {}
    }
    $defaultMirrorMatrix = ['1'=>[2,3,4], '2'=>[1,3,4], '3'=>[1,2,4], '4'=>[1,2,3]];
    $mirrorMatrix = (isset($mCfgData['waMirrorMatrix']) && is_array($mCfgData['waMirrorMatrix'])) ? $mCfgData['waMirrorMatrix'] : $defaultMirrorMatrix;
    $mirrorTargets = (array_key_exists((string)$srcSlot, $mirrorMatrix) && is_array($mirrorMatrix[(string)$srcSlot]))
        ? array_map('intval', $mirrorMatrix[(string)$srcSlot])
        : $defaultMirrorMatrix[(string)$srcSlot];
    $chanPhones = (isset($mCfgData['waChannelPhones']) && is_array($mCfgData['waChannelPhones'])) ? $mCfgData['waChannelPhones'] : [];
    $resolveTenantSlotPhone = function ($slotNum) use ($tid, &$chanPhones) {
        $k = (string)$slotNum;
        $slotUid = 'wa_tenant_' . $tid . ($slotNum > 1 ? ('_' . $slotNum) : '');
        // 1. Live Baileys session status (highest accuracy — prevents sending to a stale/replaced phone number)
        $chS = @curl_init('http://127.0.0.1:3001/wa/status?userId=' . urlencode($slotUid));
        if ($chS) {
            curl_setopt_array($chS, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_TIMEOUT => 2]);
            $resS = @curl_exec($chS); @curl_close($chS);
            $jsS = is_string($resS) ? json_decode($resS, true) : null;
            $stUp = strtoupper((string)($jsS['status'] ?? ''));
            if ((!empty($jsS['connected']) || !empty($jsS['isConnected']) || $stUp === 'CONNECTED' || $stUp === 'AUTHENTICATED') && !empty($jsS['phoneNumber'])) {
                $cand = preg_replace('/\D+/', '', (string)$jsS['phoneNumber']);
                if (strlen($cand) >= 8) { $chanPhones[$k] = $cand; return normalizePhoneNumber($cand); }
            }
        }
        // 2. Active creds.json strictly for THIS tenant's slot
        $credFile = dirname(__DIR__) . '/baileys_auth_' . $slotUid . '/creds.json';
        if (is_file($credFile)) {
            $cj = json_decode((string)@file_get_contents($credFile), true);
            if (!empty($cj['me']['id'])) {
                $cand = preg_replace('/\D+/', '', explode(':', explode('@', (string)$cj['me']['id'])[0])[0]);
                if (strlen($cand) >= 8) { $chanPhones[$k] = $cand; return normalizePhoneNumber($cand); }
            }
        }
        // 3. Fallback to saved clean waChannelPhones ('s1'..'s4' OR '1'..'4') ONLY if live Baileys returned no response at all
        $savedP = normalizePhoneNumber((string)($chanPhones['s' . $k] ?? $chanPhones[$k] ?? ''));
        return (strlen(preg_replace('/\D+/', '', $savedP)) >= 8) ? $savedP : '';
    };
    $srcPhoneNorm = $resolveTenantSlotPhone($srcSlot);
    $srcPhone9 = substr(preg_replace('/\D+/', '', $srcPhoneNorm), -9);
    $seenPhone9 = [];
    foreach ($resolvedMap as $rPh => $rMeta) {
        $d9 = substr(preg_replace('/\D+/', '', (string)$rPh), -9);
        if ($d9 !== '' && $d9 === $srcPhone9) { unset($resolvedMap[$rPh]); continue; }
        if ($d9 !== '') $seenPhone9[$d9] = true;
    }
    foreach ($mirrorTargets as $dstSlot) {
        if ($dstSlot === $srcSlot || $dstSlot < 1 || $dstSlot > 4) continue;
        $cPh = $resolveTenantSlotPhone($dstSlot);
        $cPh9 = substr(preg_replace('/\D+/', '', $cPh), -9);
        if (strlen($cPh9) >= 8 && $cPh9 !== $srcPhone9 && empty($seenPhone9[$cPh9])) {
            $resolvedMap[$cPh] = ['slot' => 100 + $dstSlot, 'role' => "واتساب المؤسسة #{$dstSlot}", 'phone' => $cPh, 'is_sibling_slot' => true];
            $seenPhone9[$cPh9] = true;
        }
    }
    $logDir = dirname(__DIR__) . '/uploads/receipts_inbox/' . $tid;
    $statsFile = $logDir . '/mirror_stats_' . $tid . '.json';
    if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
    $curStats = is_file($statsFile) ? (json_decode((string)@file_get_contents($statsFile), true) ?: []) : [];
    // Auto-reset completed 100%-matched session counters when a fresh batch arrives after 10+ minutes of inactivity
    $prevRec = intval($curStats['received'] ?? 0);
    $prevMir = intval($curStats['mirrored'] ?? 0);
    $prevUpd = !empty($curStats['updated_at']) ? strtotime((string)$curStats['updated_at']) : 0;
    if ($prevRec > 0 && $prevMir >= $prevRec && $prevUpd > 0 && (time() - $prevUpd) > 600) {
        $prevRec = 0; $prevMir = 0;
    }
    $curStats['received'] = $prevRec + 1;
    $curStats['mirrored'] = $prevMir;
    $curStats['updated_at'] = date('c');
    @file_put_contents($statsFile, json_encode($curStats, JSON_UNESCAPED_UNICODE));
    if (empty($resolvedMap)) return false;
    $targetPhones = array_keys($resolvedMap);

    $mode = (string)($info['approval_mode'] ?? 'auto_post');
    $direction = (strtolower(trim((string)($info['direction'] ?? 'inbound'))) === 'outbound') ? 'outbound' : 'inbound';
    $isOutbound = ($direction === 'outbound');
    $vNo = trim((string)($info['voucher_no'] ?? ''));
    $custName = trim((string)($info['customer_name'] ?? '')) ?: 'غير محدد';
    $senderPhone = trim((string)($info['sender_phone'] ?? ''));
    $delegateLabel = trim((string)($info['delegate_label'] ?? ''));
    $amt = (float)($info['amount'] ?? 0);
    $curr = trim((string)($info['currency'] ?? 'SDG')) ?: 'SDG';
    $tNo = trim((string)($info['transfer_no'] ?? '')) ?: '---';
    $bName = trim((string)($info['bank_name'] ?? '')) ?: 'بنك';
    $imgRel = ltrim(str_replace('\\', '/', (string)($info['receipt_image'] ?? '')), '/');
    $absImg = ($imgRel !== '' && is_file(dirname(__DIR__) . '/' . $imgRel)) ? (dirname(__DIR__) . '/' . $imgRel) : '';

    if ($recStatus === 'rejected' || $issue === 'failed_bank_transaction') {
        $statusLine = '🚫 مرفوض — إشعار عملية فاشلة/غير ناجحة من البنك (لم يُضف للحساب)';
    } elseif ($recStatus === 'duplicate_rejected' || $issue === 'duplicate') {
        $statusLine = '🔴 مكرر — تم رصد رقم عملية مكرر وموقوف للمراجعة';
    } elseif ($issue === 'suspicious_forgery') {
        $statusLine = '🟣 تحذير أمني — اشتباه تزوير/تلاعب في صورة الإشعار';
    } elseif ($issue === 'cropped_missing_ref' || $issue === 'invalid_transfer_no_under_6_digits') {
        $statusLine = '🔵 مقطوع — ينقصه رقم العملية وبانتظار المراجعة';
    } elseif ($issue === 'zero_amount' || $issue === 'blurry') {
        $statusLine = '🟡 غير واضح — تحت التدقيق اليدوي في شاشة الترحيلات';
    } elseif ($issue === 'unmatched_sender_requires_pin' || $issue === 'invalid_pin' || $mode === 'requires_pin') {
        $statusLine = '🔐 رقم غير مسجل / بانتظار الرقم السري للتوجيه';
    } elseif ($mode === 'review_first') {
        $statusLine = $isOutbound
            ? '⏳ إشعار صادر (خصم) في ترحيل الإشعارات بانتظار الاعتماد'
            : '⏳ في ترحيل الإشعارات (بانتظار المراجعة والاعتماد)';
    } elseif ($vNo !== '') {
        $statusLine = $isOutbound
            ? "📤 تم الخصم من حساب العميل مباشرة (سند صرف رقم: {$vNo})"
            : "✅ نزل في حساب العميل مباشرة (سند رقم: {$vNo})";
    } else {
        $statusLine = $isOutbound ? '📤 تم تسجيل إشعار صادر (خصم) في ترحيل الإشعارات' : '📥 تم الاستلام في ترحيل الإشعارات';
    }

    $hasVerifiedFinProof = ($amt > 0 || strlen(preg_replace('/\D+/', '', (string)$tNo)) >= 7 || $vNo !== '')
        && !in_array($issue, ['non_financial_image', 'blurry', 'zero_amount'], true);
    $privacyRedacted = ($absImg !== '' && !$hasVerifiedFinProof);
    $mirrorImg = $hasVerifiedFinProof ? $absImg : '';

    $headerLine = $isOutbound
        ? "📤 *إشعار تحويل صادر (خصم) — واتساب المؤسسة #{$srcSlot}*"
        : "📥 *إشعار تحويل وارد — واتساب المؤسسة #{$srcSlot}*";
    $partyRowLabel = $isOutbound ? '👤 *المستلم (الحساب المخصوم منه):*' : '👤 *العميل / المرسل:*';
    $baseCaption = "{$headerLine}\n"
        . "{$partyRowLabel} {$custName}\n"
        . ($delegateLabel !== '' ? "🪪 *المندوب:* {$delegateLabel}\n" : "")
        . ($senderPhone !== '' ? "📞 *الرقم:* {$senderPhone}\n" : "")
        . "💰 *المبلغ:* " . number_format($amt) . " {$curr}\n"
        . "🔢 *رقم العملية:* {$tNo} ({$bName})\n"
        . "📌 *الحالة:* {$statusLine}";
    $fwdCaptionExternal = $baseCaption . ($privacyRedacted ? "\n🛡️ *حوكمة الخصوصية:* تم حجب الصورة تلقائياً لعدم التحقق المالي القاطع — راجع شاشة التدقيق." : "");
    $fwdCaptionSibling = $baseCaption;

    $waUid = 'wa_tenant_' . $tid . ($srcSlot > 1 ? ('_' . $srcSlot) : '');
    $failoverSlots = [];
    for ($fs = 1; $fs <= 4; $fs++) {
        if ($fs === $srcSlot) continue;
        $fsPh = $resolveTenantSlotPhone($fs);
        if ($fsPh !== '') $failoverSlots[] = ['uid' => 'wa_tenant_' . $tid . ($fs > 1 ? ('_' . $fs) : ''), 'phone9' => substr(preg_replace('/\D+/', '', $fsPh), -9)];
    }
    $isLocalEnv = function_exists('isLocalInboundLaptopEnv') && isLocalInboundLaptopEnv();
    $logFile = $logDir . '/alert_wa_delivery_' . $tid . '.json';
    $rateFile = $logDir . '/wa_mirror_rate_' . $tid . '.json';
    $mirrorReceiptId = intval($info['receipt_id'] ?? $info['id'] ?? 0);
    register_shutdown_function(function () use ($pdo, $tid, $srcSlot, $mirrorReceiptId, $waUid, $failoverSlots, $targetPhones, $resolvedMap, $fwdCaptionExternal, $fwdCaptionSibling, $mirrorImg, $absImg, $privacyRedacted, $isLocalEnv, $logFile, $rateFile, $logDir, $statsFile) {
        @ignore_user_abort(true);
        @set_time_limit(90);
        try {
            if (function_exists('finishClientResponseEarly')) {
                finishClientResponseEarly();
            }
            if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
            $logEntries = is_file($logFile) ? (json_decode((string)@file_get_contents($logFile), true) ?: []) : [];
            $nowTs = time();
            $recentTs = is_file($rateFile) ? (json_decode((string)@file_get_contents($rateFile), true) ?: []) : [];
            $recentTs = array_values(array_filter(array_map('intval', is_array($recentTs) ? $recentTs : []), function ($t) use ($nowTs) { return ($nowTs - $t) <= 60; }));
            $imgForMime = $absImg !== '' ? $absImg : $mirrorImg;
            $mime = ($imgForMime !== '' && function_exists('mime_content_type')) ? (@mime_content_type($imgForMime) ?: 'image/jpeg') : 'image/jpeg';
            if (strpos($mime, 'image/') !== 0) $mime = 'image/jpeg';
            foreach ($targetPhones as $idxT => $destPhone) {
                $ok = false; $err = ''; $usedUid = $waUid;
                $destMeta = $resolvedMap[$destPhone] ?? [];
                $isSiblingSlot = !empty($destMeta['is_sibling_slot']) || (intval($destMeta['slot'] ?? 0) >= 101 && intval($destMeta['slot'] ?? 0) <= 104);
                $destCaption = $isSiblingSlot ? $fwdCaptionSibling : $fwdCaptionExternal;
                $destPhone9 = substr(preg_replace('/\D+/', '', (string)$destPhone), -9);
                $burstMode = (count($recentTs) >= 30);
                // Institutional sibling slots (Company Phone #2/#3/#4) ALWAYS get the image even if blurry/cropped so management can inspect it
                $effectiveImg = $isSiblingSlot ? $absImg : $mirrorImg;
                $sendImgPath = (!$burstMode && $effectiveImg !== '' && class_exists('CURLFile')) ? $effectiveImg : '';
                $candidateUids = [$waUid];
                foreach ($failoverSlots as $fMeta) {
                    if ($fMeta['phone9'] !== $destPhone9) $candidateUids[] = $fMeta['uid'];
                }
                foreach ($candidateUids as $tryUid) {
                    if (function_exists('mgDispatchViaLocalBaileys')) {
                        $resMir = mgDispatchViaLocalBaileys($tryUid, (string)$destPhone, $destCaption, $sendImgPath, $mime, 15, 18);
                        if (!empty($resMir['ok'])) { $ok = true; $usedUid = $tryUid; $err = ''; break; }
                        $err = (string)($resMir['error'] ?? 'service_unavailable');
                        if (!empty($resMir['permanent_error']) || !empty($resMir['timed_out'])) break;
                    } else {
                        if ($sendImgPath !== '') {
                            $ch = curl_init('http://127.0.0.1:3001/wa/send');
                            $postFields = ['userId' => $tryUid, 'phone' => $destPhone, 'message' => $destCaption, 'file' => new CURLFile($sendImgPath, $mime, basename($sendImgPath))];
                            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $postFields, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 18]);
                            $r1 = @curl_exec($ch); $e1 = curl_errno($ch); $c1 = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); @curl_close($ch);
                            $d1 = is_string($r1) ? json_decode($r1, true) : null;
                            if ($c1 === 200 && (!empty($d1['success']) || !empty($d1['ok']))) { $ok = true; $usedUid = $tryUid; $err = ''; break; }
                            if ($e1 === 28) { $err = 'img_curl_timeout_18s'; break; }
                            $err = 'img HTTP ' . $c1 . ' ' . mb_substr((string)($d1['error'] ?? ''), 0, 80);
                        }
                        $ch2 = curl_init('http://127.0.0.1:3001/wa/send');
                        $pJson = json_encode(['userId' => $tryUid, 'phone' => $destPhone, 'message' => $destCaption], JSON_UNESCAPED_UNICODE);
                        curl_setopt_array($ch2, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $pJson, CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Content-Length: ' . strlen($pJson)], CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 15]);
                        $r2 = @curl_exec($ch2); $e2 = curl_errno($ch2); $c2 = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE); @curl_close($ch2);
                        $d2 = is_string($r2) ? json_decode($r2, true) : null;
                        if ($c2 === 200 && (!empty($d2['success']) || !empty($d2['ok']))) { $ok = true; $usedUid = $tryUid; $err = ''; break; }
                        if ($e2 === 28) { $err = 'txt_curl_timeout_15s'; break; }
                        $err = 'txt HTTP ' . $c2 . ' ' . mb_substr((string)($d2['error'] ?? 'service_unavailable'), 0, 80);
                    }
                }
                if (!$ok && $isLocalEnv && getenv('MAGAIEES_ALLOW_LOCAL_CLOUD_MIRROR') === '1') {
                    $cloudUrl = 'https://elsajana.com/api_index.php?r=wa-tenant&endpoint=send&userId=' . urlencode($waUid) . '&local_only=1';
                    $chC = curl_init($cloudUrl);
                    $payloadJson = json_encode(['userId' => $waUid, 'phone' => $destPhone, 'message' => $destCaption], JSON_UNESCAPED_UNICODE);
                    curl_setopt_array($chC, [
                        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payloadJson,
                        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Content-Length: ' . strlen($payloadJson), 'X-Local-Sync-Secret: ' . (defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'SUPER_ADMIN_SECRET_2026'))],
                        CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 8, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false
                    ]);
                    $cResp = @curl_exec($chC); $cCode = (int)curl_getinfo($chC, CURLINFO_HTTP_CODE); @curl_close($chC);
                    $cDec = is_string($cResp) ? json_decode($cResp, true) : null;
                    if ($cCode === 200 && (!empty($cDec['success']) || !empty($cDec['ok']))) { $ok = true; $err = ''; }
                    else $err = 'cloud HTTP ' . $cCode;
                }
                if ($ok) {
                    $recentTs[] = time();
                } else {
                    // Transactional Outbox Resilience: enqueue failed sibling/manager mirror for automatic retry by AutoHealer
                    $obId = enqueueWhatsAppOutboxMessage($pdo, $tid, (string)$destPhone, $destCaption, [
                        'category' => $isSiblingSlot ? 'mirror_sibling' : 'mirror_manager',
                        'preferred_slot' => $srcSlot,
                        'media_path' => $sendImgPath,
                        'receipt_id' => $mirrorReceiptId
                    ]);
                    if ($obId > 0) {
                        recordWhatsAppOutboxResult($pdo, $obId, false, 0, $err ?: 'mirror_send_failed');
                    }
                    logGovernanceErrorEvent($pdo, $tid, $isSiblingSlot ? 'mirror_sibling_failed' : 'mirror_manager_failed', $err ?: 'mirror_send_failed', [
                        'dest_phone' => $destPhone, 'src_slot' => $srcSlot, 'outbox_id' => $obId
                    ], 'warning');
                }
                $logEntries[] = ['ts' => date('c'), 'slot' => intval($destMeta['slot'] ?? 0), 'phone' => $destPhone, 'uid' => $usedUid, 'rule' => 'wa_receipts_tray', 'privacy_redacted' => (!$isSiblingSlot && $privacyRedacted), 'burst_mode' => $burstMode, 'count' => 1, 'ok' => $ok, 'error' => $err];
                if ($idxT + 1 < count($targetPhones)) usleep(150000);
            }
            $anyMirrorDelivered = false;
            for ($li = max(0, count($logEntries) - count($targetPhones)); $li < count($logEntries); $li++) {
                if (!empty($logEntries[$li]['ok'])) { $anyMirrorDelivered = true; break; }
            }
            if ($anyMirrorDelivered && isset($statsFile)) {
                $stNow = is_file($statsFile) ? (json_decode((string)@file_get_contents($statsFile), true) ?: []) : [];
                $stNow['received'] = max(intval($stNow['received'] ?? 0), 1);
                $stNow['mirrored'] = min($stNow['received'], intval($stNow['mirrored'] ?? 0) + 1);
                $stNow['updated_at'] = date('c');
                @file_put_contents($statsFile, json_encode($stNow, JSON_UNESCAPED_UNICODE));
            }
            @file_put_contents($rateFile, json_encode(array_slice($recentTs, -60)));
            @file_put_contents($logFile, json_encode(array_slice($logEntries, -300), JSON_UNESCAPED_UNICODE));
        } catch (Throwable $e) {
            logGovernanceErrorEvent($pdo, $tid, 'mirror_shutdown_exception', $e->getMessage(), ['src_slot' => $srcSlot]);
        }
    });
    return true;
}

// -------------------------------------------------------------
// Helper: Send Direct WhatsApp Notification to Customer via Originating Slot + Automatic Failover (1..4) + Transactional Outbox
// -------------------------------------------------------------
function sendInboundWhatsAppNotification($tenantId, $phone, $message, $preferredSlot = 1, $outboxOpts = []) {
    $phone = normalizePhoneNumber($phone);
    if (empty($phone) || empty($message)) return false;

    $tid = (int)$tenantId;
    $prefSlot = max(1, min(4, (int)$preferredSlot));
    $slotOrder = [$prefSlot];
    for ($s = 1; $s <= 4; $s++) {
        if ($s !== $prefSlot) $slotOrder[] = $s;
    }
    $candidateSlots = array_map(fn($s) => ['slot' => $s, 'uid' => 'wa_tenant_' . $tid . ($s > 1 ? ('_' . $s) : '')], $slotOrder);
    $candidateUserIds = array_column($candidateSlots, 'uid');

    $obPdo = ($outboxOpts['pdo'] ?? null) instanceof PDO ? $outboxOpts['pdo'] : (($GLOBALS['pdo'] ?? null) instanceof PDO ? $GLOBALS['pdo'] : null);
    $outboxId = enqueueWhatsAppOutboxMessage($obPdo, $tid, $phone, $message, [
        'category' => (string)($outboxOpts['category'] ?? 'direct_notice'),
        'preferred_slot' => $prefSlot,
        'receipt_id' => intval($outboxOpts['receipt_id'] ?? 0)
    ]);

    // Dispatch WhatsApp HTTP calls asynchronously after flushing HTTP response to the browser/caller
    register_shutdown_function(function () use ($obPdo, $tid, $outboxId, $candidateSlots, $candidateUserIds, $phone, $message) {
        @ignore_user_abort(true);
        @set_time_limit(60);
        $lastErr = 'service_unavailable';
        $isPermanent = false;
        try {
            if (function_exists('finishClientResponseEarly')) {
                finishClientResponseEarly();
            }
            $isLocalEnv = function_exists('isLocalInboundLaptopEnv') && isLocalInboundLaptopEnv();
            $syncSecW = defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'SUPER_ADMIN_SECRET_2026');

            // 1. Try local Baileys service across preferred slot first, then failover slots 1..4 (v225: 15s aligned timeout + anti-duplicate guard)
            foreach ($candidateSlots as $cSlot) {
                $tryUid = $cSlot['uid'];
                if (function_exists('mgDispatchViaLocalBaileys')) {
                    $resLoc = mgDispatchViaLocalBaileys($tryUid, $phone, $message, '', 'image/jpeg', 15, 18);
                    if (!empty($resLoc['ok'])) {
                        recordWhatsAppOutboxResult($obPdo, $outboxId, true, (int)$cSlot['slot'], '');
                        return;
                    }
                    $lastErr = (string)($resLoc['error'] ?? 'service_unavailable');
                    if (!empty($resLoc['permanent_error'])) {
                        $isPermanent = true;
                        break;
                    }
                    if (!empty($resLoc['timed_out'])) {
                        break;
                    }
                } else {
                    $payload = json_encode([
                        'userId' => $tryUid,
                        'phone' => $phone,
                        'message' => $message
                    ], JSON_UNESCAPED_UNICODE);
                    $ch = curl_init('http://127.0.0.1:3001/wa/send');
                    curl_setopt_array($ch, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_POST => true,
                        CURLOPT_POSTFIELDS => $payload,
                        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Content-Length: ' . strlen($payload)],
                        CURLOPT_CONNECTTIMEOUT => 2,
                        CURLOPT_TIMEOUT => 15
                    ]);
                    $resp = @curl_exec($ch);
                    $errno = curl_errno($ch);
                    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    @curl_close($ch);
                    if ($code === 200 && is_string($resp)) {
                        $dec = json_decode($resp, true);
                        if (!empty($dec['success']) || !empty($dec['ok'])) {
                            recordWhatsAppOutboxResult($obPdo, $outboxId, true, (int)$cSlot['slot'], '');
                            return;
                        }
                        $lastErr = 'HTTP 200 ' . mb_substr((string)($dec['error'] ?? 'send_false'), 0, 120);
                    } elseif ($errno === 28) {
                        $lastErr = 'txt_curl_timeout_15s';
                        break;
                    } else {
                        $lastErr = 'HTTP ' . $code;
                    }
                }
            }

            // 2. Fallback to Cloud WhatsApp Hub ONLY if explicitly enabled on local laptop
            if ($isLocalEnv && getenv('MAGAIEES_ALLOW_LOCAL_CLOUD_MIRROR') === '1') {
                foreach ($candidateSlots as $cSlot) {
                    $tryUid = $cSlot['uid'];
                    $payload = json_encode([
                        'userId' => $tryUid,
                        'phone' => $phone,
                        'message' => $message
                    ], JSON_UNESCAPED_UNICODE);
                    $cloudUrl = 'https://elsajana.com/api_index.php?r=wa-tenant&endpoint=send&userId=' . urlencode($tryUid) . '&local_only=1';
                    $chCloud = curl_init($cloudUrl);
                    curl_setopt_array($chCloud, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_POST => true,
                        CURLOPT_POSTFIELDS => $payload,
                        CURLOPT_HTTPHEADER => [
                            'Content-Type: application/json',
                            'Content-Length: ' . strlen($payload),
                            'X-Local-Sync-Secret: ' . $syncSecW
                        ],
                        CURLOPT_CONNECTTIMEOUT => 2,
                        CURLOPT_TIMEOUT => 5,
                        CURLOPT_SSL_VERIFYPEER => false,
                        CURLOPT_SSL_VERIFYHOST => false
                    ]);
                    $cResp = @curl_exec($chCloud);
                    $cCode = (int)curl_getinfo($chCloud, CURLINFO_HTTP_CODE);
                    @curl_close($chCloud);
                    if ($cCode === 200 && is_string($cResp)) {
                        $cDec = json_decode($cResp, true);
                        if (!empty($cDec['success']) || !empty($cDec['ok'])) {
                            recordWhatsAppOutboxResult($obPdo, $outboxId, true, (int)$cSlot['slot'], '');
                            return;
                        }
                    }
                    $lastErr = 'cloud HTTP ' . $cCode;
                }
            }

            // All immediate slots failed -> mark retry_pending in Transactional Outbox for AutoHealer retry
            recordWhatsAppOutboxResult($obPdo, $outboxId, false, 0, $lastErr);
            logGovernanceErrorEvent($obPdo, $tid, 'direct_wa_send_retry_queued', $lastErr, ['phone' => $phone, 'outbox_id' => $outboxId], 'warning');
        } catch (Throwable $e) {
            recordWhatsAppOutboxResult($obPdo, $outboxId, false, 0, $e->getMessage());
            logGovernanceErrorEvent($obPdo, $tid, 'direct_wa_send_exception', $e->getMessage(), ['phone' => $phone, 'outbox_id' => $outboxId]);
        }
    });

    return true;
}

// -------------------------------------------------------------
// Helper: Perform Backend AI OCR on Inbound Receipt Image
// ($fraudCheck = false by default; true ONLY when user requests "فحص التزوير")
// -------------------------------------------------------------
function performBackendReceiptOCR($pdo, $receiptId, $fraudCheck = false, $postOptions = []) {
    $expectedTid = (int)($postOptions['tenant_id'] ?? ($GLOBALS['activeTenantId'] ?? 0));
    if ($expectedTid <= 0 && PHP_SAPI !== 'cli') {
        return ['success' => false, 'error' => 'Unauthorized: Tenant context required'];
    }
    if ($expectedTid > 0) {
        $stmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? AND tenant_id = ? LIMIT 1");
        $stmt->execute([$receiptId, (string)$expectedTid]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM inbound_bank_receipts WHERE id = ? LIMIT 1");
        $stmt->execute([$receiptId]);
    }
    $receipt = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$receipt || empty($receipt['receipt_image'])) {
        return ['success' => false, 'error' => 'الإشعار أو مسار الصورة غير موجود'];
    }

    // Prevent duplicate inspection if already verified & posted (unless on-demand forgery check is requested)
    if (!$fraudCheck && !empty($receipt['voucher_no']) && $receipt['status'] === 'verified' && (float)$receipt['amount'] > 0 && strlen(preg_replace('/\D/', '', (string)$receipt['transfer_no'])) >= 7) {
        return [
            'success' => true,
            'already_inspected' => true,
            'data' => [
                'id' => $receiptId,
                'amount' => (float)$receipt['amount'],
                'transfer_no' => $receipt['transfer_no'],
                'customer_id' => $receipt['customer_id'],
                'customer_name' => $receipt['customer_name'],
                'bank_name' => $receipt['bank_name'],
                'status' => $receipt['status'],
                'issue_reason' => $receipt['issue_reason'],
                'voucher_no' => $receipt['voucher_no'],
                'notes' => $receipt['notes']
            ]
        ];
    }

    $imageRel = $receipt['receipt_image'];
    $fullPath = __DIR__ . '/../' . ltrim($imageRel, '/\\');
    if (!file_exists($fullPath)) {
        try {
            $pdo->prepare("UPDATE inbound_bank_receipts SET issue_reason = COALESCE(NULLIF(issue_reason, ''), 'missing_image') WHERE id = ?")->execute([$receiptId]);
        } catch (Exception $e) {}
        return ['success' => false, 'error' => 'ملف صورة الإشعار غير موجود على الخادم: ' . $imageRel];
    }

    $imgBytes = file_get_contents($fullPath);
    if (empty($imgBytes)) {
        return ['success' => false, 'error' => 'تعذر قراءة ملف صورة الإشعار'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_buffer($finfo, $imgBytes) ?: 'image/jpeg';
    finfo_close($finfo);

    $rawB64 = base64_encode($imgBytes);
    $base64 = 'data:' . $mime . ';base64,' . $rawB64;

    // 1. MAXIMUM-ACCURACY GEMINI VISION FIRST when an AIza... key is configured (prevents local OCR from returning 0 or wrong amounts)
    if (!function_exists('getGeminiApiKey')) {
        if (!defined('MAGAIEES_OCR_LIBRARY_ONLY')) {
            define('MAGAIEES_OCR_LIBRARY_ONLY', true);
        }
        @require_once __DIR__ . '/ai-config.php';
        @require_once __DIR__ . '/ocr-financial.php';
    }
    $d = null;
    $tidForAi = (int)($receipt['tenant_id'] ?? $activeTenantId ?? 0);
    $aiCheck = function_exists('resolveTenantGeminiKeyAndQuota') ? resolveTenantGeminiKeyAndQuota($pdo ?? null, $tidForAi) : ['blocked' => false, 'api_key' => (function_exists('getGeminiApiKey') ? getGeminiApiKey() : '')];
    $resolvedAiKey = trim((string)($aiCheck['api_key'] ?? ''));
    $hasValidGeminiKey = (empty($aiCheck['blocked']) && function_exists('isValidGeminiApiKeyFormat') && isValidGeminiApiKeyFormat($resolvedAiKey) && strpos($resolvedAiKey, 'AIza') === 0);
    if ($hasValidGeminiKey) {
        $ocrPayload = json_encode([
            'image' => $base64,
            'tenant_id' => (int)($receipt['tenant_id'] ?? $activeTenantId ?? 0),
            'doc_hint' => 'transfer',
            'fraud_check' => (bool)$fraudCheck,
            'is_refresh' => !empty($postOptions['is_refresh']),
            'ocr_raw_lines' => $postOptions['ocr_raw_lines'] ?? null
        ]);

        $candidateUrls = [];
        if (!empty($_SERVER['HTTP_HOST']) && !empty($_SERVER['SCRIPT_NAME'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = str_ireplace('localhost', '127.0.0.1', $_SERVER['HTTP_HOST']);
            $baseDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
            $candidateUrls[] = $scheme . '://' . $host . $baseDir . '/ocr-financial.php';
        }
        $candidateUrls[] = 'http://127.0.0.1/ELSAJANA2/magaies/api/ocr-financial.php';
        $candidateUrls[] = 'http://127.0.0.1/api/ocr-financial.php';
        if (!stristr(PHP_OS, 'WIN')) {
            $candidateUrls[] = 'https://elsajana.com/api/ocr-financial.php';
        }
        $candidateUrls = array_values(array_unique($candidateUrls));

        $ocrRaw = '';
        $curlErr = '';
        $ocrUrlUsed = '';
        foreach ($candidateUrls as $ocrUrl) {
            $ch = curl_init($ocrUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $ocrPayload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_TIMEOUT, 38);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            $resp = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($httpCode === 200 && !empty($resp)) {
                $parsedTry = json_decode($resp, true);
                if (is_array($parsedTry) && !empty($parsedTry['success']) && !empty($parsedTry['data'])) {
                    $ocrRaw = $resp;
                    $d = $parsedTry['data'];
                    $ocrUrlUsed = $ocrUrl;
                    break;
                }
            }
        }
        // إعادة قراءة مركّزة تلقائية لرقم العملية عندما يُقرأ المبلغ ولا يُقرأ الرقم (بدل الحكم الفوري بـ«مقطوع»)
        if (is_array($d) && !empty($ocrUrlUsed) && (float)($d['amount'] ?? 0) > 0 && empty($d['is_non_financial'])
            && strlen(preg_replace('/\D+/', '', (string)($d['transaction_ref'] ?? ''))) < 7) {
            $retryPayload = json_encode(array_merge(json_decode($ocrPayload, true) ?: [], ['retry_amount' => true, 'is_refresh' => true]));
            $ch = curl_init($ocrUrlUsed);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $retryPayload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 35,
                CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0]);
            $resp2 = curl_exec($ch); $code2 = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
            $p2 = ($code2 === 200 && !empty($resp2)) ? json_decode($resp2, true) : null;
            $ref2 = is_array($p2) && !empty($p2['data']) ? trim((string)($p2['data']['transaction_ref'] ?? '')) : '';
            if (strlen(preg_replace('/\D+/', '', $ref2)) >= 7) {
                $d['transaction_ref'] = $ref2;
                $d['ref_missing'] = false;
                $d['is_cropped'] = !empty($p2['data']['is_cropped']);
                $amt2 = (float)($p2['data']['amount'] ?? 0);
                if ($amt2 > 0 && abs($amt2 - (float)$d['amount']) >= 0.5) {
                    $d['amount_mismatch'] = true; // القراءتان اختلفتا في المبلغ ← مراجعة إلزامية
                }
            }
        }
    }

    // 2. Fallback to in-process spatial local OCR only if Gemini failed or returned missing amount/ref
    if (($d === null || (float)($d['amount'] ?? 0) <= 0) && function_exists('runLocalReceiptOcrFallback')) {
        $precomputedLines = $postOptions['ocr_raw_lines'] ?? null;
        $inProcessOcr = runLocalReceiptOcrFallback($rawB64, $mime, (bool)$fraudCheck, $precomputedLines);
        if (is_array($inProcessOcr)) {
            if ($d === null) {
                $d = $inProcessOcr;
            } elseif ((float)($inProcessOcr['amount'] ?? 0) > 0) {
                $d['amount'] = $inProcessOcr['amount'];
                if (empty($d['transaction_ref']) && !empty($inProcessOcr['transaction_ref'])) {
                    $d['transaction_ref'] = $inProcessOcr['transaction_ref'];
                }
            }
        }
    }

    if (!is_array($d)) {
        // Transient OCR timeout/429 on a registered customer's receipt: keep as 'zero_amount' for manual review / retry — NEVER silently delete real bank receipts on API timeout!
        $fallbackReason = 'zero_amount';
        try {
            $pdo->prepare("UPDATE inbound_bank_receipts SET issue_reason = COALESCE(NULLIF(issue_reason, ''), ?) WHERE id = ?")->execute([$fallbackReason, $receiptId]);
        } catch (Exception $e) {}
        return [
            'success' => false,
            'error' => 'تعذر قراءة المستند المالي مؤقتاً: سيتم الاحتفاظ به للمراجعة اليدوية',
            'data' => ['status' => 'pending', 'issue_reason' => $fallbackReason, 'amount' => floatval($receipt['amount'] ?? 0), 'transfer_no' => (string)($receipt['transfer_no'] ?? '')]
        ];
    }
    $extractedAmount = floatval($d['amount'] ?? 0) ?: floatval($receipt['amount'] ?? 0);
    $extractedRef = trim($d['transaction_ref'] ?? '') ?: trim($receipt['transfer_no'] ?? '');
    $preCleanRef = preg_replace('/[^A-Za-z0-9]/', '', $extractedRef);
    $isNonFinancial = isSocialGreetingOrNonFinancialOcr($d, $extractedAmount, $extractedRef, (string)($receipt['source'] ?? 'whatsapp'));
    $rawOcrDate = trim((string)($d['date'] ?? '')) ?: trim((string)($receipt['receipt_date'] ?? ''));
    $rawOcrTime = trim((string)($d['time'] ?? ''));
    $extractedDate = '';
    if ($rawOcrDate !== '') {
        $normDt = strtr($rawOcrDate, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
        if (preg_match('/\b(20\d{2})[-\/\.](\d{1,2})[-\/\.](\d{1,2})\b/', $normDt, $dm)) {
            $y = (int)$dm[1]; $m = (int)$dm[2]; $dd = (int)$dm[3];
            if (checkdate($m, $dd, $y)) $extractedDate = sprintf('%04d-%02d-%02d', $y, $m, $dd);
        } elseif (preg_match('/\b(\d{1,2})[-\/\.](\d{1,2})[-\/\.](20\d{2})\b/', $normDt, $dm)) {
            $dd = (int)$dm[1]; $m = (int)$dm[2]; $y = (int)$dm[3];
            if ($m > 12 && $dd <= 12) { $tmp = $dd; $dd = $m; $m = $tmp; }
            if (checkdate($m, $dd, $y)) $extractedDate = sprintf('%04d-%02d-%02d', $y, $m, $dd);
        } elseif (preg_match('/(\d{1,2})\s+([^\d\s,]+)\s*,?\s*(20\d{2})/u', $normDt, $dm)) {
            $mMap = ['يناير'=>1,'jan'=>1,'january'=>1,'فبراير'=>2,'feb'=>2,'february'=>2,'مارس'=>3,'mar'=>3,'march'=>3,'أبريل'=>4,'ابريل'=>4,'apr'=>4,'april'=>4,'مايو'=>5,'may'=>5,'يونيو'=>6,'jun'=>6,'june'=>6,'يوليو'=>7,'jul'=>7,'july'=>7,'أغسطس'=>8,'اغسطس'=>8,'aug'=>8,'august'=>8,'سبتمبر'=>9,'sep'=>9,'sept'=>9,'september'=>9,'أكتوبر'=>10,'اكتوبر'=>10,'oct'=>10,'october'=>10,'نوفمبر'=>11,'nov'=>11,'november'=>11,'ديسمبر'=>12,'dec'=>12,'december'=>12];
            $mk = mb_strtolower(trim($dm[2]), 'UTF-8');
            if (isset($mMap[$mk]) && checkdate($mMap[$mk], (int)$dm[1], (int)$dm[3])) {
                $extractedDate = sprintf('%04d-%02d-%02d', (int)$dm[3], $mMap[$mk], (int)$dm[1]);
            }
        }
        $tSrc = $rawOcrTime !== '' ? $rawOcrTime : $normDt;
        $tSrc = strtr($tSrc, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
        if ($extractedDate !== '' && preg_match('/(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(AM|PM|am|pm|ص|م)?/u', $tSrc, $tm)) {
            $hh = (int)$tm[1]; $mm = (int)$tm[2]; $ss = isset($tm[3]) && $tm[3] !== '' ? (int)$tm[3] : 0;
            $ap = mb_strtolower(trim((string)($tm[4] ?? '')), 'UTF-8');
            if (($ap === 'pm' || $ap === 'م') && $hh < 12) $hh += 12;
            if (($ap === 'am' || $ap === 'ص') && $hh === 12) $hh = 0;
            if ($hh >= 0 && $hh <= 23 && $mm >= 0 && $mm <= 59 && $ss >= 0 && $ss <= 59) {
                $extractedDate .= sprintf(' %02d:%02d:%02d', $hh, $mm, $ss);
            }
        }
    }
    $extractedSender = trim($d['sender_name'] ?? '');
    $extractedBank = trim($d['bank_name'] ?? '') ?: trim($receipt['bank_name'] ?? 'بنك الخرطوم (بنكك)');
    $extractedReceiverAcc = preg_replace('/\D+/', '', trim((string)($d['receiver_account'] ?? '')));
    $receiverBankGuardWarn = '';
    if (strlen($extractedReceiverAcc) >= 6) {
        try {
            $mCfgBk = [];
            $mCfgBkFile = dirname(__DIR__) . '/uploads/receipts_inbox/manager_alerts_' . intval($receipt['tenant_id']) . '.json';
            if (is_file($mCfgBkFile)) $mCfgBk = json_decode(@file_get_contents($mCfgBkFile), true) ?: [];
            $bankLockOn = !empty($mCfgBk['aiBankLockGlobal']);
            $supMatchOn = isset($mCfgBk['aiSupplierMatchGlobal']) ? (bool)$mCfgBk['aiSupplierMatchGlobal'] : false;
            if (!empty($receipt['customer_id'])) {
                $cStBk = $pdo->prepare("SELECT data FROM customers WHERE tenant_id = ? AND (frontend_id = ? OR id = ?) LIMIT 1");
                $cStBk->execute([$receipt['tenant_id'], $receipt['customer_id'], $receipt['customer_id']]);
                $cObjBk = json_decode((string)($cStBk->fetchColumn() ?: '{}'), true) ?: [];
                if (!empty($cObjBk['aiBankLockEnabled'])) $bankLockOn = true;
                if (isset($cObjBk['aiSupplierMatchEnabled'])) $supMatchOn = (bool)$cObjBk['aiSupplierMatchEnabled'];
            }
            $bkSt = $pdo->prepare("SELECT frontend_id, data FROM banks WHERE tenant_id = ? LIMIT 80");
            $bkSt->execute([$receipt['tenant_id']]);
            $bkRows = $bkSt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $configuredAccs = 0; $matchedBankName = ''; $matchedSupName = '';
            $recTail6 = substr($extractedReceiverAcc, -6);
            foreach ($bkRows as $br) {
                $bObj = json_decode($br['data'] ?? '{}', true) ?: [];
                $bAcc = preg_replace('/\D+/', '', (string)($bObj['accountNo'] ?? $bObj['account_no'] ?? $bObj['accountNumber'] ?? $bObj['iban'] ?? ''));
                if (strlen($bAcc) >= 6) {
                    $configuredAccs++;
                    if (substr($bAcc, -6) === $recTail6 || strpos($bAcc, $extractedReceiverAcc) !== false || strpos($extractedReceiverAcc, $bAcc) !== false) {
                        $matchedBankName = trim((string)($bObj['name'] ?? ''));
                        break;
                    }
                }
            }
            // Check registered Suppliers' bank accounts when customer transferred directly to a supplier!
            if ($matchedBankName === '' && $supMatchOn) {
                $spSt = $pdo->prepare("SELECT frontend_id, data FROM suppliers WHERE tenant_id = ? LIMIT 250");
                $spSt->execute([$receipt['tenant_id']]);
                foreach ($spSt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $sr) {
                    $sObj = json_decode($sr['data'] ?? '{}', true) ?: [];
                    $sAccList = [];
                    if (!empty($sObj['accountNo'])) $sAccList[] = $sObj['accountNo'];
                    if (!empty($sObj['bankAccounts']) && is_array($sObj['bankAccounts'])) {
                        foreach ($sObj['bankAccounts'] as $sba) { if (!empty($sba['accountNo'])) $sAccList[] = $sba['accountNo']; }
                    }
                    foreach ($sAccList as $saRaw) {
                        $saClean = preg_replace('/\D+/', '', (string)$saRaw);
                        if (strlen($saClean) >= 6 && (substr($saClean, -6) === $recTail6 || strpos($saClean, $extractedReceiverAcc) !== false || strpos($extractedReceiverAcc, $saClean) !== false)) {
                            $matchedSupName = trim((string)($sObj['name'] ?? ''));
                            break 2;
                        }
                    }
                }
            }
            if ($matchedBankName !== '') {
                $extractedBank = $matchedBankName;
            } elseif ($matchedSupName !== '') {
                $extractedBank = $matchedSupName;
                $receiverBankGuardWarn = '🚚 تحويل مباشر لحساب المورد: ' . $matchedSupName;
            } elseif ($bankLockOn && $configuredAccs > 0) {
                $receiverBankGuardWarn = '⚠️ تنبيه قفل الحساب: الحساب (' . $extractedReceiverAcc . ') غير مسجل ضمن بنوك أو موردي المؤسسة';
            }
        } catch (Throwable $eBk) {}
    }
    $summary = trim($d['summary'] ?? '');
    if ($receiverBankGuardWarn !== '') {
        $summary = ($summary !== '' ? ($summary . ' | ') : '') . $receiverBankGuardWarn;
    }

    $tenantId = $receipt['tenant_id'];

    // If this is an On-Demand Forgery Check ("فحص التزوير عند الطلب فقط"), return forensic result without re-posting
    if ($fraudCheck) {
        $tamperingScore = (int)($d['tampering_score'] ?? 0);
        $isSuspicious = !empty($d['is_suspicious']) || $tamperingScore >= 40;
        $tamperingReasons = $d['tampering_reasons'] ?? '';
        if (is_array($tamperingReasons)) {
            $tamperingReasonsArr = $tamperingReasons;
        } else {
            $tamperingReasonsArr = !empty($tamperingReasons) ? [$tamperingReasons] : [];
        }
        return [
            'success' => true,
            'fraud_checked' => true,
            'id' => $receiptId,
            'data' => $receipt,
            'forgery_check' => [
                'tampering_score' => $tamperingScore,
                'is_suspicious' => $isSuspicious,
                'tampering_reasons' => $tamperingReasonsArr
            ],
            'tampering_score' => $tamperingScore,
            'is_suspicious' => $isSuspicious,
            'tampering_reasons' => $tamperingReasonsArr,
            'amount' => $extractedAmount,
            'transfer_no' => $extractedRef,
            'ocr_details' => $d
        ];
    }

    // Validate All Receipt Conditions: Financial Document, Transfer Number >= 6 alphanumeric chars, Amount > 0, Not Duplicate
    $cleanRefDigits = preg_replace('/[^A-Za-z0-9]/', '', $extractedRef);
    $isCroppedMissingRef = (!empty($d['is_cropped']) || !empty($d['ref_missing'])) && empty($cleanRefDigits) && $extractedAmount > 0;
    $status = 'verified';
    $issueReason = null;
    $existingNotes = trim((string)($receipt['notes'] ?? ''));
    $existingNotes = preg_replace('/\s*\|?\s*⚠️\s*كشف تكرار مالي:[^|]*/u', '', $existingNotes);
    $existingNotes = preg_replace('/\s*\|?\s*⚠️\s*المبلغ غير واضح[^|]*/u', '', $existingNotes);
    $existingNotes = preg_replace('/\s*\|?\s*⚠️\s*مرفوض:[^|]*/u', '', $existingNotes);
    $existingNotes = preg_replace('/\s*\|?\s*⚠️\s*رقم العملية غير ظاهر[^|]*/u', '', $existingNotes);
    $existingNotes = preg_replace('/\s*\|?\s*تم الفحص التلقائي بنجاح[^|]*/u', '', $existingNotes);
    $existingNotes = preg_replace('/\s*\|?\s*تحويل بنك[^|]*/u', '', $existingNotes);
    $existingNotes = trim($existingNotes, " |\t\n\r");
    $ocrSummaryNote = $summary ?: ('تم الفحص التلقائي بنجاح | رقم العملية: ' . $extractedRef);
    $notes = !empty($existingNotes) ? ($existingNotes . ' | ' . $ocrSummaryNote) : $ocrSummaryNote;

    $isFailedBankTx = !empty($d['is_failed_transaction']) || strtolower(trim((string)($d['transaction_status'] ?? ''))) === 'failed';
    if ($isNonFinancial) {
        $status = 'pending';
        $issueReason = 'non_financial_image';
        $notes = (!empty($existingNotes) ? $existingNotes . ' | ' : '') . '⚠️ مرفوض: الصورة المرسلة ليست إشعار تحويل بنكي مالي معتمد';
    } elseif ($isFailedBankTx) {
        $status = 'rejected';
        $issueReason = 'failed_bank_transaction';
        $failRsn = trim((string)($d['failure_reason'] ?? '')) ?: 'عملية غير ناجحة / فاشلة من البنك';
        $notes = (!empty($existingNotes) ? $existingNotes . ' | ' : '') . '❌ مرفوض تلقائياً: ' . $failRsn . ' — لم يكتمل التحويل البنكي';
    } elseif ($extractedAmount <= 0) {
        $status = 'pending';
        $issueReason = 'zero_amount';
        $notes = (!empty($existingNotes) ? $existingNotes . ' | ' : '') . '⚠️ المبلغ غير واضح في الإشعار';
    } elseif ($isCroppedMissingRef) {
        $status = 'pending';
        $issueReason = 'cropped_missing_ref';
        $notes = (!empty($existingNotes) ? $existingNotes . ' | ' : '') . '⚠️ رقم العملية غير ظاهر في الصورة (الإشعار مقطوع من الأعلى)';
    } elseif (strlen($cleanRefDigits) < 7) {
        $status = 'pending';
        $issueReason = 'invalid_transfer_no_under_6_digits';
        $notes = (!empty($existingNotes) ? $existingNotes . ' | ' : '') . '⚠️ مرفوض: رقم التحويل يجب ألا يقل عن 7 أرقام (' . ($extractedRef ?: 'غير موجود') . ')';
    }

    // Customer resolution via Secret PIN (`statementPin`), Receipt Code, WhatsApp phone / Delegate SubPhone, LID, or name
    // IMPORTANT: Never pass $summary or OCR-extracted amounts into resolveInboundCustomer! Only pass user-provided $existingNotes.
    $custName = $receipt['customer_name'];
    if (!empty($extractedSender) && ($custName === 'زبون مباشر' || str_starts_with($custName, 'عميل واتساب') || $custName === 'amar00105')) {
        $custName = $extractedSender;
    }
    $custId = $receipt['customer_id'];
    $custPhone = $receipt['customer_phone'];
    $ocrSenderPhone = trim((string)($receipt['sender_phone'] ?? '')) ?: $custPhone;
    $ocrDirection = (strtolower(trim((string)($receipt['direction'] ?? 'inbound'))) === 'outbound') ? 'outbound' : 'inbound';

    $ocrRoutingHint = $existingNotes;
    $resolvedCust = resolveInboundCustomer($pdo, $tenantId, $custId, $custName, $ocrSenderPhone, $ocrRoutingHint);
    if (!empty($resolvedCust['id'])) {
        $isOcrSupp = (($resolvedCust['row']['_entity_type'] ?? '') === 'supplier');
        $custId = $isOcrSupp
            ? ('supp-' . preg_replace('/^(cust|supp)-/', '', (string)$resolvedCust['id']))
            : (string)$resolvedCust['id'];
        $custName = $resolvedCust['name'] ?: $custName;
        if (!empty($resolvedCust['phone'])) {
            $custPhone = $resolvedCust['phone'];
        }
    }
    if (!$isNonFinancial && !$isFailedBankTx && strlen($cleanRefDigits) >= 7 && $extractedAmount > 0) {
        // If this transfer_no was previously misrouted to a DIFFERENT customer during testing or earlier routing, reassign it to the resolved customer!
        if (!empty($custId) && $ocrDirection !== 'outbound') {
            reassignMisroutedInboundConflictIfDifferentCustomer($pdo, $tenantId, $extractedRef, (int)$receiptId, $custId, $custName);
        }
        $dupCheck = checkTransferConflictInDB($pdo, $tenantId, $extractedRef, (int)$receiptId, $ocrDirection);
        if ($dupCheck['is_duplicate']) {
            $status = 'duplicate_rejected';
            $issueReason = 'duplicate_voucher_' . ($dupCheck['conflicting_voucher'] ?? '');
            $notes = (!empty($existingNotes) ? $existingNotes . ' | ' : '') . '⚠️ كشف تكرار مالي: رقم العملية ' . $extractedRef . ' مسجل بالسند ' . ($dupCheck['conflicting_voucher'] ?? '');
        }
    }

    $updateStmt = $pdo->prepare("UPDATE inbound_bank_receipts 
        SET amount = ?, 
            transfer_no = ?, 
            receipt_date = COALESCE(NULLIF(?, ''), receipt_date),
            customer_id = ?,
            customer_name = ?,
            customer_phone = ?,
            bank_name = ?,
            status = ?, 
            issue_reason = ?, 
            notes = ? 
        WHERE id = ? AND tenant_id = ?");
    $updateStmt->execute([
        $extractedAmount,
        $extractedRef,
        $extractedDate,
        $custId,
        $custName,
        $custPhone,
        $extractedBank,
        $status,
        $issueReason,
        $notes,
        $receiptId,
        (string)$tenantId
    ]);

    // Automatically post or stage to accounts if verified
    $postingResult = null;
    if ($status === 'verified' && $extractedAmount > 0 && strlen($cleanRefDigits) >= 7) {
        // حوكمة وقائية: إذا اختلف المبلغ بالأرقام عن المبلغ بالحروف يُحوّل الإشعار للمراجعة بدل الترحيل التلقائي
        if (!empty($d['amount_mismatch'])) {
            $postOptions['force_review'] = true;
            try {
                $pdo->prepare("UPDATE inbound_bank_receipts SET notes = CONCAT(COALESCE(notes,''), ?) WHERE id = ?")
                    ->execute([' | ⚠️ المبلغ بالأرقام لا يطابق المبلغ بالحروف (' . number_format((float)($d['amount_words_value'] ?? 0)) . ') — حُوّل للمراجعة', $receiptId]);
            } catch (Throwable $ignore) {}
        }
        $postingResult = postInboundReceiptToAccounts($pdo, $receiptId, $postOptions);
        if (!empty($postingResult['invalid_pin'])) {
            $status = 'pending';
            $issueReason = 'invalid_pin';
        } elseif (!empty($postingResult['requires_pin']) || ($postingResult['issue_reason'] ?? '') === 'unmatched_sender_requires_pin') {
            $status = 'pending';
            $issueReason = 'unmatched_sender_requires_pin';
        } elseif (!empty($postingResult['voucher_no'])) {
            $custId = $postingResult['customer_id'] ?? $custId;
            $custName = $postingResult['customer_name'] ?? $custName;
            $custPhone = $postingResult['customer_phone'] ?? $custPhone;
            $extractedBank = $postingResult['bank_name'] ?? $extractedBank;
            if (($postingResult['approval_mode'] ?? '') === 'review_first') {
                $status = 'pending';
                $issueReason = 'awaiting_posting_approval';
            }
        }
    }

    return [
        'success' => true,
        'data' => [
            'id' => $receiptId,
            'amount' => $extractedAmount,
            'transfer_no' => $extractedRef,
            'customer_id' => $custId,
            'customer_name' => $custName,
            'customer_phone' => $custPhone,
            'bank_name' => $extractedBank,
            'status' => $status,
            'issue_reason' => $issueReason,
            'requires_pin' => !empty($postingResult['requires_pin']) || $issueReason === 'unmatched_sender_requires_pin' || $issueReason === 'invalid_pin',
            'invalid_pin' => !empty($postingResult['invalid_pin']) || $issueReason === 'invalid_pin',
            'approval_mode' => $postingResult['approval_mode'] ?? 'auto_post',
            'voucher_no' => $postingResult['voucher_no'] ?? ($receipt['voucher_no'] ?? null),
            'notes' => $notes,
            'posting' => $postingResult,
            'ocr_details' => $d
        ]
    ];
}

// -------------------------------------------------------------
// Helper: Ensure all active suppliers in DB have gap-aware receiptCodeNum (1..infinity)
// -------------------------------------------------------------
function fetchAndEnsureSupplierCodes($pdo, $tenantId, $existingCustRows = null) {
    if ($existingCustRows === null) {
        $existingCustRows = fetchAndEnsureCustomerCodes($pdo, $tenantId);
    }
    $usedNums = [];
    $usedPins = [];
    foreach ($existingCustRows as $cr) {
        $cObj = $cr['_parsed'] ?? (json_decode($cr['data'] ?? '', true) ?: []);
        if (!empty($cObj['deleted'])) continue;
        $n = isset($cObj['receiptCodeNum']) ? (int)normalizeInboundDigits($cObj['receiptCodeNum']) : 0;
        if ($n >= 1) $usedNums[$n] = true;
        $cPin = preg_replace('/[^0-9]/', '', normalizeInboundDigits((string)($cObj['statementPin'] ?? '')));
        if ($cPin !== '') $usedPins[$cPin] = true;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, frontend_id, supplier_id, data FROM suppliers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
        $stmt->execute([$tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }

    foreach ($rows as &$r) {
        $sObj = json_decode($r['data'], true) ?: [];
        if (!empty($sObj['deleted'])) continue;
        $num = isset($sObj['receiptCodeNum']) ? (int)normalizeInboundDigits($sObj['receiptCodeNum']) : 0;
        if ($num >= 1 && !isset($usedNums[$num])) {
            $usedNums[$num] = true;
            $sObj['receiptCodeNum'] = $num;
        } else {
            $sObj['receiptCodeNum'] = 0;
        }

        $pin = preg_replace('/[^0-9]/', '', normalizeInboundDigits((string)($sObj['statementPin'] ?? '')));
        if ($pin !== '' && !isset($usedPins[$pin])) {
            $usedPins[$pin] = true;
            $sObj['statementPin'] = $pin;
        } else {
            $sObj['statementPin'] = '';
        }
        $r['_parsed'] = $sObj;
    }
    unset($r);

    $nextCandidate = 1;
    $nextPinSeed = 501;
    foreach ($rows as &$r) {
        $sObj = $r['_parsed'] ?? [];
        if (!empty($sObj['deleted'])) continue;
        $rowChanged = false;
        if (empty($sObj['receiptCodeNum']) || $sObj['receiptCodeNum'] < 1) {
            while (isset($usedNums[$nextCandidate])) {
                $nextCandidate++;
            }
            $sObj['receiptCodeNum'] = $nextCandidate;
            $usedNums[$nextCandidate] = true;
            $rowChanged = true;
        }
        if (empty($sObj['statementPin'])) {
            $candPin = '';
            for ($try = 0; $try < 50; $try++) {
                $randPin = (string)rand(100, 999);
                if (!isset($usedPins[$randPin])) {
                    $candPin = $randPin;
                    break;
                }
            }
            if ($candPin === '') {
                while (isset($usedPins[(string)$nextPinSeed])) {
                    $nextPinSeed++;
                }
                $candPin = (string)$nextPinSeed;
            }
            $sObj['statementPin'] = $candPin;
            $usedPins[$candPin] = true;
            $rowChanged = true;
        }
        if ($rowChanged) {
            $newJson = json_encode($sObj, JSON_UNESCAPED_UNICODE);
            $r['data'] = $newJson;
            $r['_parsed'] = $sObj;
            try {
                $u = $pdo->prepare("UPDATE suppliers SET data = ? WHERE id = ? AND tenant_id = ?");
                $u->execute([$newJson, $r['id'], $tenantId]);
            } catch (Exception $e) {}
        }
    }
    unset($r);

    return $rows;
}

// -------------------------------------------------------------
// Helper: Load System Admin WhatsApp Statement & Inbound Receipt Policy
// -------------------------------------------------------------
function loadWhatsAppStatementPolicy($pdo, $tenantId) {
    $policy = [
        'masterMode' => 'per_account', // 'per_account' | 'force_detailed_all' | 'force_balance_only_all' | 'force_disabled_all'
        'phoneVerification' => 'phone_or_pin', // 'any_phone_with_code' | 'registered_if_set' | 'strict_registered_only' | 'phone_or_pin' | 'pin_always'
        'statementScope' => 'all', // 'all' | 'last_30_days' | 'last_20' | 'last_50' | 'current_month'
        'receiptApprovalMode' => 'review_first_all', // Default OFF (review_first_all) | 'per_account' | 'auto_post_all'
        'defaultReceiptBankId' => '', // Optional default receiving bank ID from `banks`
        'defaultReceiptBankName' => '',
        'voucherCompanyName' => '',
        'voucherLogoImage' => '',
        'voucherStampText' => '',
        'voucherStampImage' => '',
        'includeInvoiceItems' => true,
        'notifyAdminOnRequest' => false,
        'antiSpamCooldown' => true
    ];
    try {
        $tPolKey = 'tenant_' . (int)$tenantId . '_erp_whatsapp_statement_policy_v1';
        if ((int)$tenantId === 12) {
            $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'erp_whatsapp_statement_policy_v1') ORDER BY (setting_key = ?) DESC LIMIT 1");
            $stmt->execute([$tPolKey, $tPolKey]);
        } else {
            $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $stmt->execute([$tPolKey]);
        }
        $polVal = $stmt->fetchColumn();
        if (!empty($polVal)) {
            $decoded = json_decode($polVal, true);
            if (is_array($decoded)) {
                $policy = array_merge($policy, $decoded);
                if (!empty($policy['voucherStampImage']) && strlen((string)$policy['voucherStampImage']) < 150) {
                    $policy['voucherStampImage'] = '';
                }
                if (!empty($policy['voucherLogoImage']) && strlen((string)$policy['voucherLogoImage']) < 100) {
                    $policy['voucherLogoImage'] = '';
                }
            }
        }
    } catch (Exception $e) {
        // Fallback to default policy
    }
    return $policy;
}

// -------------------------------------------------------------
// Helper: Handle Incoming WhatsApp Account Statement / Balance Request (Customers & Suppliers)
// -------------------------------------------------------------
function handleWhatsAppStatementRequest($pdo, $tenantId, $messageText, $senderPhone = '', $senderName = '') {
    $normMsg = trim(normalizeInboundDigits((string)$messageText));
    if (empty($normMsg) || mb_strlen($normMsg) > 120) {
        return ['success' => true, 'matched' => false];
    }

    $policy = loadWhatsAppStatementPolicy($pdo, $tenantId);

    $custRows = fetchAndEnsureCustomerCodes($pdo, $tenantId);
    $suppRows = fetchAndEnsureSupplierCodes($pdo, $tenantId, $custRows);

    // Build unified pool of entities (Customers & Suppliers)
    $entities = [];
    foreach ($custRows as $cr) {
        $cObj = $cr['_parsed'] ?? (json_decode($cr['data'] ?? '', true) ?: []);
        if (empty($cObj) || !empty($cObj['deleted'])) continue;
        $fId = $cObj['id'] ?? $cr['frontend_id'] ?? ('CUST-' . $cr['id']);
        $cObj['id'] = $fId;

        $mode = $cObj['statementAccessMode'] ?? '';
        if (!in_array($mode, ['disabled', 'balance_only', 'statement_only', 'detailed'], true)) {
            $mode = (isset($cObj['allowStatementRequest']) && $cObj['allowStatementRequest'] === false) ? 'disabled' : 'detailed';
        }
        $cleanPin = preg_replace('/[^0-9]/', '', normalizeInboundDigits((string)($cObj['statementPin'] ?? '')));

        $entities[] = [
            'type' => 'customer',
            'type_label' => 'عميل',
            'db_row' => $cr,
            'obj' => $cObj,
            'id' => (string)$fId,
            'name' => trim((string)($cObj['name'] ?? $cr['search_name'] ?? '')),
            'code_num' => isset($cObj['receiptCodeNum']) ? (int)$cObj['receiptCodeNum'] : 0,
            'code_word' => trim((string)($cObj['receiptCodeWord'] ?? '')),
            'statement_pin' => $cleanPin,
            'access_mode' => $mode,
            'allow_statement' => ($mode !== 'disabled')
        ];
    }
    foreach ($suppRows as $sr) {
        $sObj = $sr['_parsed'] ?? (json_decode($sr['data'] ?? '', true) ?: []);
        if (empty($sObj) || !empty($sObj['deleted'])) continue;
        $fId = $sObj['id'] ?? $sr['frontend_id'] ?? $sr['supplier_id'] ?? ('SUP-' . $sr['id']);
        $sObj['id'] = $fId;

        $mode = $sObj['statementAccessMode'] ?? '';
        if (!in_array($mode, ['disabled', 'balance_only', 'statement_only', 'detailed'], true)) {
            $mode = (isset($sObj['allowStatementRequest']) && $sObj['allowStatementRequest'] === false) ? 'disabled' : 'detailed';
        }
        $cleanPin = preg_replace('/[^0-9]/', '', normalizeInboundDigits((string)($sObj['statementPin'] ?? '')));

        $entities[] = [
            'type' => 'supplier',
            'type_label' => 'مورد',
            'db_row' => $sr,
            'obj' => $sObj,
            'id' => (string)$fId,
            'name' => trim((string)($sObj['name'] ?? '')),
            'code_num' => isset($sObj['receiptCodeNum']) ? (int)$sObj['receiptCodeNum'] : 0,
            'code_word' => trim((string)($sObj['receiptCodeWord'] ?? '')),
            'statement_pin' => $cleanPin,
            'access_mode' => $mode,
            'allow_statement' => ($mode !== 'disabled')
        ];
    }

    if (empty($entities)) {
        return ['success' => true, 'matched' => false];
    }

    // Anti-Brute-Force Rate Limit helper for PIN attempts (max 5 failed attempts per 15 mins per senderPhone)
    $rateLimitFile = sys_get_temp_dir() . '/elsajana_wa_pin_ratelimit.json';
    $senderKey = preg_replace('/\D/', '', normalizeInboundDigits((string)$senderPhone)) ?: 'anon';
    $checkAndRecordRateLimit = function($action = 'check') use ($rateLimitFile, $senderKey) {
        $now = time();
        $windowSec = 900; // 15 minutes
        $maxAttempts = 5;
        $data = [];
        if (file_exists($rateLimitFile)) {
            $raw = @file_get_contents($rateLimitFile);
            $data = json_decode((string)$raw, true) ?: [];
        }
        // Prune expired entries
        foreach ($data as $k => $entry) {
            if (($now - ($entry['last_attempt'] ?? 0)) > $windowSec) {
                unset($data[$k]);
            }
        }
        $cur = $data[$senderKey] ?? ['fails' => 0, 'last_attempt' => $now];
        if ($action === 'check') {
            return ($cur['fails'] >= $maxAttempts);
        } elseif ($action === 'fail') {
            $cur['fails'] = ($cur['fails'] ?? 0) + 1;
            $cur['last_attempt'] = $now;
            $data[$senderKey] = $cur;
            @file_put_contents($rateLimitFile, json_encode($data));
            return ($cur['fails'] >= $maxAttempts);
        } elseif ($action === 'reset') {
            if (isset($data[$senderKey])) {
                unset($data[$senderKey]);
                @file_put_contents($rateLimitFile, json_encode($data));
            }
            return false;
        }
        return false;
    };

    // Check if the message explicitly contains statement/balance request keywords (including natural phrases like "كشف الرصيد" & "رصيد الحساب" and single-letter shortcuts 'ك'/'ر'/'ي')
    $isShortKaf = (bool)preg_match('/^[\s#:\-_.,\/()؟?]*(\d{1,10}[\s#:\-_.,\/()]*)?(?:ك|كاف|الكاف|حرف\s*ك|حرف\s*كاف|حرف\s*الكاف)([\s#:\-_.,\/()]*\d{1,10})?[\s#:\-_.,\/()؟?]*$/ui', $normMsg);
    $isShortRaa = (bool)preg_match('/^[\s#:\-_.,\/()؟?]*(\d{1,10}[\s#:\-_.,\/()]*)?(?:ر|راء|الراء|حرف\s*ر|حرف\s*راء|حرف\s*الراء)([\s#:\-_.,\/()]*\d{1,10})?[\s#:\-_.,\/()؟?]*$/ui', $normMsg);
    $isDailyYawmiya = (bool)preg_match('/^[\s#:\-_.,\/()؟?]*(\d{1,10}[\s#:\-_.,\/()]*)?(?:ي|ياء|الياء|حرف\s*ي|حرف\s*ياء|يومية|اليومية|يوميه|اليوميه|يوميتي|حركة\s*اليوم|حركات\s*اليوم)([\s#:\-_.,\/()]*\d{1,10})?[\s#:\-_.,\/()؟?]*$/ui', $normMsg);
    $isPinInquiryRequest = (bool)preg_match('/^[\s#:\-_.,\/()؟?]*(?:س|سين|حرف\s*س|ر\s*س|الرقم\s*السري|رقم\s*سري|الرمز\s*السري|رمز\s*سري|السري|سري|الباسورد|باسورد|الباسوورد|باسوورد|الباص|باص|الرقم|رقم|الرمز|رمز|رمزي|نسيت\s*الباسورد|نسيت\s*الرقم\s*السري|كم\s*الباسورد|كم\s*الرقم\s*السري|طلب\s*الباسورد|طلب\s*الرقم\s*السري|ما\s*هو\s*الرقم\s*السري|ما\s*هو\s*الباسورد|عايز\s*الباسورد|اريد\s*الباسورد|password|pin|pass)[\s#:\-_.,\/()؟?]*$/ui', $normMsg);

    $isBalancePhraseExplicit = (bool)preg_match('/(?:كشف\s*الرصيد|كشف\s*رصيد|رصيد\s*الحساب|رصيد\s*حساب|الرصيد\s*الحالي|رصيدي\s*الحالي|استعلام\s*(?:عن\s*)?(?:الرصيد|رصيد)|استلام\s*رصيد|استلام\s*الرصيد|طلب\s*رصيد|طلب\s*الرصيد|رصيدي\s*فقط|معرفة\s*(?:الرصيد|رصيد)(?:\s*فقط)?|كم\s*(?:رصيدي|علي|لي)|رصيدي|الرصيد|رصيد)/ui', $normMsg);
    $hasStatementKeyword = $isShortKaf || $isShortRaa || $isDailyYawmiya || $isBalancePhraseExplicit || (bool)preg_match('/(?:طلب\s*كشف|كشف\s*حسابي|كشف\s*حساب|كشف\s*الحساب|كشف|حسابي|استعلام\s*(?:عن\s*)?(?:الحساب|حساب)|يومية|اليومية|يوميتي)/ui', $normMsg);
    // CRITICAL (v225): "كشف الرصيد" / "كشف رصيد" MUST route to balance_only (NEVER misclassified as detailed statement because of the word "كشف"!)
    $explicitDetailedRequest = $isShortKaf || $isDailyYawmiya || (bool)preg_match('/(?:طلب\s*كشف(?!\s*(?:ال)?رصيد)|كشف\s*حسابي|كشف\s*حساب|كشف\s*الحساب|كشف(?!\s*(?:ال)?رصيد)|حسابي|استعلام\s*(?:عن\s*)?(?:الحساب|حساب)|يومية|اليومية|يوميتي)/ui', $normMsg);
    $explicitBalanceOnlyRequest = $isShortRaa || ($isBalancePhraseExplicit && !$explicitDetailedRequest);

    // Strip common prefixes AND suffixes (so "كشف الرصيد 892417", "رصيد الحساب 892417", "رصيد 532", "532 ر", "532 ك", "ي 532", "يومية 532" all isolate the token)
    $kwPattern = '(?:طلب\s*كشف\s*الحساب|طلب\s*كشف\s*حسابي|طلب\s*كشف\s*حساب|طلب\s*كشف\s*الرصيد|طلب\s*كشف\s*رصيد|كشف\s*الحساب|كشف\s*حسابي|كشف\s*حساب|كشف\s*الرصيد|كشف\s*رصيد|طلب\s*كشف|رصيد\s*الحساب|رصيد\s*حساب|الرصيد\s*الحالي|رصيدي\s*الحالي|استعلام\s*عن\s*الرصيد|استعلام\s*الرصيد|استعلام\s*رصيد|استعلام\s*عن\s*الحساب|استعلام\s*الحساب|استعلام\s*حساب|استلام\s*الرصيد|استلام\s*رصيد|طلب\s*الرصيد|طلب\s*رصيد|معرفة\s*الرصيد\s*فقط|معرفة\s*الرصيد|معرفة\s*حسابي|كم\s*رصيدي|كم\s*علي|كم\s*لي|رصيدي\s*فقط|حركات\s*اليوم|حركة\s*اليوم|اليومية|يومية|اليوميه|يوميه|يوميتي|حرف\s*ياء|حرف\s*ي|الياء|ياء|ي|كشف|حسابي|حساب|رصيدي|الرصيد|رصيد|حرف\s*الكاف|حرف\s*كاف|حرف\s*ك|الكاف|كاف|ك|حرف\s*الراء|حرف\s*راء|حرف\s*ر|الراء|راء|ر|الرقم\s*السري|رقم\s*سري|الرمز\s*السري|رمز\s*سري|باسورد|الباسورد|باسوورد|الباسوورد|باص|الباص|سري|السري|الرقم|رقم|كود|الكود|رقم\s*الكود|رمز|الرمز|رمزي|عميل|العميل|مورد|المورد|password|pin|code|pass|#|:|\-|\s)';
    $cleanedToken = preg_replace('/^' . $kwPattern . '+|' . $kwPattern . '+$/ui', '', $normMsg);
    $cleanedToken = trim($cleanedToken, " \t\n\r\0\x0B#:-_.,/()");
    $compactDigitsToken = preg_replace('/[\s\-_.*#\/]+/', '', $cleanedToken);
    if (!preg_match('/^\d+$/', $compactDigitsToken)) {
        if (preg_match('/(?<!\d)(\d{1,8})(?!\d)/', $normMsg, $mNumFallback)) {
            $compactDigitsToken = $mNumFallback[1];
        } else {
            $compactDigitsToken = '';
        }
    }

    $matchedEntity = null;
    $pinVerified = false;
    $threeDigitPinBlocked = false;

    // 0. PRIORITY 0: Match Official 6-Digit Owner Composite PIN (`last3(owner_primary_whatsapp) + secret3`)
    // STRICT GOVERNANCE: Delegate `subPhones` are NEVER used to build or validate the owner's PIN!
    if (!empty($compactDigitsToken)) {
        foreach ($entities as $ent) {
            $pin = $ent['statement_pin'];
            if (empty($pin)) continue;
            $ownerPrimaryPhones = extractOwnerPrimaryPhonesForPin($ent['obj'] ?? [], $ent['db_row'] ?? []);
            $pinRes = matchOwnerSecretPinToken($compactDigitsToken, $pin, $ownerPrimaryPhones, false);
            if (!empty($pinRes['matched'])) {
                $matchedEntity = $ent;
                $pinVerified = true;
                break;
            } elseif (!empty($pinRes['blocked_short_pin'])) {
                $threeDigitPinBlocked = true;
            }
        }
    }

    // 0b. Backward-compatibility: Match Combined Secret PIN + Legacy Account Code (e.g. "532150" or "150532")
    if (!$matchedEntity && !empty($compactDigitsToken)) {
        foreach ($entities as $ent) {
            $pin = $ent['statement_pin'];
            if (empty($pin)) continue;
            $cNumStr = ($ent['code_num'] >= 1) ? (string)$ent['code_num'] : '';
            if ($cNumStr !== '') {
                $pinPlusCode = $pin . $cNumStr;
                $codePlusPin = $cNumStr . $pin;
                if ($compactDigitsToken === $pinPlusCode || $compactDigitsToken === $codePlusPin) {
                    $matchedEntity = $ent;
                    $pinVerified = true;
                    break;
                }
            }
        }
    }

    // 0c. Fallback: Match Direct Account Code (never sets pinVerified=true so unregistered phones must use 6-digit composite PIN)
    if (!$matchedEntity && !$threeDigitPinBlocked && !empty($compactDigitsToken) && preg_match('/^\d{1,5}$/', $compactDigitsToken)) {
        $isPureCodeMessage = (bool)preg_match('/^(?:#|كود|الكود|حساب|عميل|مورد|code|pin|\s)*\d{1,5}\s*$/ui', $normMsg);
        if ($hasStatementKeyword || $isPureCodeMessage) {
            $targetCodeNum = (int)$compactDigitsToken;
            if ($targetCodeNum >= 1) {
                foreach ($entities as $ent) {
                    if ((int)$ent['code_num'] === $targetCodeNum) {
                        $matchedEntity = $ent;
                        $pinVerified = false;
                        break;
                    }
                }
            }
        }
    }

    // 0d. Fallback: Match Custom Code Word (`code_word`, e.g. "رواد كشف") or Entity Name (e.g. "رصيد مهدي مكي", "كشف حساب الاسعد")
    if (!$matchedEntity && !empty($cleanedToken) && !preg_match('/^\d+$/', $cleanedToken)) {
        $normNameFn = function($str) {
            $s = mb_strtolower(trim((string)$str));
            $s = str_replace(['أ','إ','آ'], 'ا', $s);
            $s = str_replace(['ى'], 'ي', $s);
            $s = str_replace(['ة'], 'ه', $s);
            $s = preg_replace('/\s+/u', ' ', $s);
            return $s;
        };
        $normTok = $normNameFn($cleanedToken);
        foreach ($entities as $ent) {
            if (!empty($ent['code_word']) && $normNameFn($ent['code_word']) === $normTok) {
                $matchedEntity = $ent;
                $pinVerified = true;
                break;
            }
        }
        if (!$matchedEntity && $hasStatementKeyword && mb_strlen($normTok) >= 2) {
            foreach ($entities as $ent) {
                if (!empty($ent['name']) && $normNameFn($ent['name']) === $normTok) {
                    $matchedEntity = $ent;
                    $pinVerified = false;
                    break;
                }
            }
            if (!$matchedEntity && mb_strlen($normTok) >= 3) {
                $partialMatches = [];
                foreach ($entities as $ent) {
                    $enName = $normNameFn($ent['name'] ?? '');
                    if ($enName !== '' && (mb_strpos($enName, $normTok) !== false || mb_strpos($normTok, $enName) !== false)) {
                        $partialMatches[] = $ent;
                    }
                }
                if (count($partialMatches) === 1) {
                    $matchedEntity = $partialMatches[0];
                    $pinVerified = false;
                }
            }
        }
    }

    // Helper to check if senderPhone matches entity's registered phones (distinguishing PRIMARY owner vs DELEGATE subPhones + permissions)
    $checkSenderMatchesEntityPhones = function($ent, $senderPhoneRaw) {
        $cleanSender = preg_replace('/\D/', '', normalizeInboundDigits((string)$senderPhoneRaw));
        $eObj = $ent['obj'];
        $dbRow = $ent['db_row'] ?? [];
        $primaryPhones = [
            $eObj['whatsapp'] ?? '',
            $eObj['phone'] ?? '',
            $eObj['mobile'] ?? '',
            $dbRow['search_phone'] ?? '',
            $eObj['whatsappLid'] ?? ''
        ];
        $validPrimary = [];
        foreach ($primaryPhones as $cp) {
            $cpDigits = preg_replace('/\D/', '', normalizeInboundDigits((string)$cp));
            if (strlen($cpDigits) >= 7) {
                $validPrimary[] = $cpDigits;
            }
        }
        $delegateEntries = [];
        if (!empty($eObj['subPhones']) && is_array($eObj['subPhones'])) {
            foreach ($eObj['subPhones'] as $sp) {
                $spPhone = is_array($sp) ? ($sp['phone'] ?? '') : (string)$sp;
                $spDigits = preg_replace('/\D/', '', normalizeInboundDigits((string)$spPhone));
                if (strlen($spDigits) >= 7) {
                    $delegateEntries[] = [
                        'digits' => $spDigits,
                        'label' => is_array($sp) ? trim((string)($sp['label'] ?? '')) : '',
                        'perms' => [
                            'canSendReceipts' => is_array($sp) && array_key_exists('canSendReceipts', $sp) ? (bool)$sp['canSendReceipts'] : true,
                            'canCheckBalance' => is_array($sp) && array_key_exists('canCheckBalance', $sp) ? (bool)$sp['canCheckBalance'] : true,
                            'canViewStatement' => is_array($sp) && array_key_exists('canViewStatement', $sp) ? (bool)$sp['canViewStatement'] : true
                        ]
                    ];
                }
            }
        }
        $hasRegistered = (!empty($validPrimary) || !empty($delegateEntries));
        $isPrimary = false;
        $isDelegate = false;
        $delegateLabel = '';
        $delegatePerms = ['canSendReceipts' => true, 'canCheckBalance' => true, 'canViewStatement' => true];
        if (strlen($cleanSender) >= 7 && $hasRegistered) {
            $last9 = substr($cleanSender, -9);
            foreach ($validPrimary as $vp) {
                if ($vp === $cleanSender || (strlen($vp) >= 9 && substr($vp, -9) === $last9)) {
                    $isPrimary = true;
                    break;
                }
            }
            if (!$isPrimary) {
                foreach ($delegateEntries as $de) {
                    $dp = $de['digits'];
                    if ($dp === $cleanSender || (strlen($dp) >= 9 && substr($dp, -9) === $last9)) {
                        $isDelegate = true;
                        $delegateLabel = $de['label'];
                        $delegatePerms = $de['perms'];
                        break;
                    }
                }
            }
        }
        return [
            'has_registered' => $hasRegistered,
            'is_matched' => ($isPrimary || $isDelegate),
            'is_primary' => $isPrimary,
            'is_delegate' => $isDelegate,
            'delegate_label' => $delegateLabel,
            'delegate_perms' => $delegatePerms
        ];
    };

    // Bare 3-digit secret PIN is STRICTLY allowed ONLY from the owner's PRIMARY registered phone (NEVER delegates or unregistered phones!)
    if (!$matchedEntity && $threeDigitPinBlocked && !empty($compactDigitsToken)) {
        foreach ($entities as $ent) {
            if ($ent['statement_pin'] === $compactDigitsToken && $checkSenderMatchesEntityPhones($ent, $senderPhone)['is_primary']) {
                $matchedEntity = $ent;
                $pinVerified = true;
                break;
            }
        }
        if (!$matchedEntity) {
            // STRICT SINGLE-CHANNEL SILENT GOVERNANCE: Never send wrong-PIN error replies to unregistered/invalid numbers!
            $checkAndRecordRateLimit('fail');
            return ['success' => true, 'matched' => false, 'silent_ignore' => true, 'blocked_reason' => 'wrong_or_short_pin_silent'];
        }
    }

    // 0e. Instant Secret PIN / Password Inquiry from Registered PRIMARY Owner Phone ONLY (delegates/subPhones are BLOCKED from retrieving owner's PIN!)
    if ($isPinInquiryRequest && empty($compactDigitsToken)) {
        $pinOwner = null;
        $blockedDelegateOwner = null;
        if (!empty($senderPhone)) {
            foreach ($entities as $ent) {
                $pChkPin = $checkSenderMatchesEntityPhones($ent, $senderPhone);
                if ($pChkPin['is_primary']) {
                    $pinOwner = $ent;
                    break;
                } elseif ($pChkPin['is_delegate'] && !$blockedDelegateOwner) {
                    $blockedDelegateOwner = $ent;
                }
            }
        }
        if ($pinOwner) {
            $pin3 = $pinOwner['statement_pin'] ?: (string)$pinOwner['code_num'];
            $ownerWaD = preg_replace('/\D/', '', normalizeInboundDigits((string)($pinOwner['obj']['whatsapp'] ?? $pinOwner['obj']['phone'] ?? $pinOwner['db_row']['search_phone'] ?? '')));
            $l3 = strlen($ownerWaD) >= 3 ? substr($ownerWaD, -3) : '';
            $full6 = ($l3 !== '' && strlen($pin3) >= 3) ? ($l3 . $pin3) : $pin3;
            $explainLine = ($l3 !== '' && strlen($pin3) >= 3)
                ? "🔢 يتكون من آخر 3 أرقام من واتسابكم المسجل (*{$l3}*) + الرمز السري (*{$pin3}*)\n"
                : "";
            logGovernanceAuditEvent($pdo, $tenantId, 'pin_inquiry_served', [
                'actor_role' => 'owner', 'actor_phone' => (string)$senderPhone,
                'entity_type' => $pinOwner['type'], 'entity_id' => $pinOwner['id'], 'entity_name' => $pinOwner['name'], 'status' => 'allowed'
            ]);
            return [
                'success' => true,
                'matched' => true,
                'allowed' => true,
                'access_mode' => 'pin_inquiry',
                'render_mode' => 'pin_inquiry',
                'entity_type' => $pinOwner['type'],
                'entity_id' => $pinOwner['id'],
                'entity_name' => $pinOwner['name'],
                'code_num' => $pinOwner['code_num'],
                'code_word' => $pinOwner['code_word'],
                'reply_text' => "🔐 *الرقم السري (الباسورد) المعتمد لحسابكم*\n" .
                                "━━━━━━━━━━━━━━\n" .
                                "مرحباً بك: *{$pinOwner['name']}*\n" .
                                "🔑 *الرقم السري الكامل:* *{$full6}*\n" .
                                "🔐 *الرمز المختصر (من رقمكم المسجل):* *{$pin3}*\n" .
                                $explainLine .
                                "━━━━━━━━━━━━━━\n" .
                                "• لمعرفة الرصيد أرسل: *ر* أو *{$full6} ر*\n" .
                                "• لسحب كشف الحساب أرسل: *ك* أو *{$full6} ك*\n" .
                                "• لتنزيل إشعار بنكي من أي رقم: أرسل *{$full6}* ثم صور الإشعارات.\n" .
                                "🌐 https://elsajana.com"
            ];
        }
        if ($blockedDelegateOwner) {
            logGovernanceAuditEvent($pdo, $tenantId, 'pin_inquiry_blocked_delegate', [
                'actor_role' => 'delegate', 'actor_phone' => (string)$senderPhone,
                'entity_type' => $blockedDelegateOwner['type'], 'entity_id' => $blockedDelegateOwner['id'], 'entity_name' => $blockedDelegateOwner['name'], 'status' => 'blocked'
            ]);
            return [
                'success' => true,
                'matched' => true,
                'allowed' => false,
                'access_mode' => 'pin_inquiry_blocked_delegate',
                'blocked_reason' => 'delegate_pin_inquiry_forbidden',
                'entity_type' => $blockedDelegateOwner['type'],
                'entity_id' => $blockedDelegateOwner['id'],
                'entity_name' => $blockedDelegateOwner['name'],
                'reply_text' => "🔒 *تنبيه أمان وحوكمة*\n━━━━━━━━━━━━━━\nخدمة استرجاع الرقم السري (الباسورد) مخصصة *لرقم صاحب الحساب الرئيسي فقط* حفاظاً على سرية الحساب ({$blockedDelegateOwner['name']})."
            ];
        }
        // STRICT SILENT GOVERNANCE: Unregistered phone asking for PIN -> 100% silent
        return ['success' => true, 'matched' => false, 'silent_ignore' => true, 'blocked_reason' => 'unregistered_phone_pin_inquiry'];
    }

    // 1. PRIORITY 1: If user wrote ONLY "كشف" or "رصيد" (no password token), match by their Registered WhatsApp Phone!
    if (!$matchedEntity && empty($compactDigitsToken) && $hasStatementKeyword && !empty($senderPhone)) {
        $phoneCandidates = [];
        foreach ($entities as $ent) {
            $phoneCheck = $checkSenderMatchesEntityPhones($ent, $senderPhone);
            if ($phoneCheck['is_matched']) {
                $phoneCandidates[] = $ent;
            }
        }
        if (!empty($phoneCandidates)) {
            usort($phoneCandidates, function($a, $b) {
                $balA = abs((float)($a['obj']['openingBalance'] ?? $a['obj']['openingDebit'] ?? $a['obj']['balance'] ?? $a['obj']['currentBalance'] ?? 0));
                $balB = abs((float)($b['obj']['openingBalance'] ?? $b['obj']['openingDebit'] ?? $b['obj']['balance'] ?? $b['obj']['currentBalance'] ?? 0));
                if (($balA > 0) !== ($balB > 0)) return ($balB > 0) <=> ($balA > 0);
                return ((int)($b['obj']['_crdtTs'] ?? 0)) <=> ((int)($a['obj']['_crdtTs'] ?? 0));
            });
            $matchedEntity = $phoneCandidates[0];
        }

        // STRICT SILENT GOVERNANCE: Unregistered phone texting "كشف"/"رصيد" without valid 6-digit PIN -> 100% silent
        if (!$matchedEntity) {
            return ['success' => true, 'matched' => false, 'silent_ignore' => true, 'blocked_reason' => 'unregistered_phone_needs_pin'];
        }
    }

    // 2. STRICT SILENT GOVERNANCE: If user wrote ANY wrong PIN/number that did NOT match a valid customer PIN -> 100% SILENT (ZERO reply!)
    $isPurePinAttempt = (bool)preg_match('/^(?:#|كود|الكود|باسورد|الباسورد|باسوورد|الرمز\s*السري|الرمز|رمز|حساب|الرقم\s*السري|رقم\s*سري|سري|السري|الرقم|رقم|باص|رمزي|pin|code|pass|\s)*\d[\d\s\-]{1,9}(?:#|كود|الكود|باسورد|الباسورد|سري|السري|الرقم\s*السري|الرقم|رقم|pin|code|pass|\s)*$/ui', $normMsg);
    if (!$matchedEntity && !empty($compactDigitsToken) && ($hasStatementKeyword || $isPurePinAttempt) && preg_match('/^[0-9]{2,10}$/', $compactDigitsToken)) {
        $checkAndRecordRateLimit('fail');
        return ['success' => true, 'matched' => false, 'silent_ignore' => true, 'blocked_reason' => 'wrong_pin_silent'];
    }

    if (!$matchedEntity) {
        return ['success' => true, 'matched' => false];
    }

    // Check if sender is currently rate-limited due to too many wrong PIN attempts
    if ($checkAndRecordRateLimit('check')) {
        return [
            'success' => true,
            'matched' => true,
            'allowed' => false,
            'blocked_reason' => 'pin_rate_limited',
            'entity_type' => $matchedEntity['type'],
            'entity_id' => $matchedEntity['id'],
            'entity_name' => $matchedEntity['name'],
            'code_num' => $matchedEntity['code_num'],
            'code_word' => $matchedEntity['code_word'],
            'reply_text' => "⛔ *تنبيه حماية الحسابات*\n" .
                            "━━━━━━━━━━━━━━\n" .
                            "تم إيقاف الاستعلام مؤقتاً لمدة 15 دقيقة بسبب تجاوز الحد المسموح لمحاولات الرقم السري الخاطئة."
        ];
    }

    if ($pinVerified) {
        $checkAndRecordRateLimit('reset');
    }

    $codeDisplay = !empty($matchedEntity['statement_pin']) ? ('🔐 ' . $matchedEntity['statement_pin']) : ('#' . $matchedEntity['code_num']);

    // Resolve Effective Access Mode BEFORE PIN welcome so "موقوف" (disabled) strictly blocks PIN session activation too!
    $masterMode = $policy['masterMode'] ?? 'per_account';
    if ($masterMode === 'force_disabled_all') {
        $effectiveMode = 'disabled';
    } elseif ($masterMode === 'force_balance_only_all') {
        $effectiveMode = 'balance_only';
    } elseif ($masterMode === 'force_detailed_all') {
        $effectiveMode = 'detailed';
    } else {
        $effectiveMode = $matchedEntity['access_mode']; // 'disabled' | 'balance_only' | 'detailed' | 'statement_only'
    }

    if ($effectiveMode === 'disabled') {
        logGovernanceAuditEvent($pdo, $tenantId, 'whatsapp_blocked_account_disabled', [
            'actor_role' => $pinVerified ? 'pin_guest' : 'owner',
            'actor_phone' => (string)$senderPhone,
            'entity_type' => $matchedEntity['type'],
            'entity_id' => $matchedEntity['id'],
            'entity_name' => $matchedEntity['name'],
            'status' => 'blocked_disabled'
        ]);
        return [
            'success' => true,
            'matched' => false,
            'allowed' => false,
            'silent_ignore' => true,
            'access_mode' => 'disabled',
            'blocked_reason' => 'account_disabled',
            'entity_type' => $matchedEntity['type'],
            'entity_id' => $matchedEntity['id'],
            'entity_name' => $matchedEntity['name']
        ];
    }

    // 2b. Bare Valid PIN Authentication Welcome (when unregistered/any phone sends ONLY the PIN without ر/ك/ي)
    // Authenticates the session for receipts + self-service without prematurely spamming a full statement!
    if ($pinVerified && !$hasStatementKeyword && !$explicitDetailedRequest && !$explicitBalanceOnlyRequest && !$isDailyYawmiya) {
        $pinRecipKey = normalizePhoneNumber((string)$senderPhone) ?: (string)$senderPhone;
        $pinFooter = buildWhatsAppGovernanceFooter($pdo, $tenantId, $pinRecipKey, $effectiveMode, true);
        $pinCmds = ($effectiveMode === 'balance_only')
            ? "• 📎 أرسل *صور الإشعارات البنكية* الآن وسيتم ربطها بحسابكم تلقائياً.\n• 💰 اكتب *ر* لمعرفة الرصيد الحالي."
            : "• 📎 أرسل *صور الإشعارات البنكية* الآن وسيتم ربطها بحسابكم تلقائياً.\n• 💰 اكتب *ر* لمعرفة الرصيد الحالي.\n• 📄 اكتب *ك* لسحب كشف الحساب التفصيلي.\n• 📅 اكتب *ي* لمعرفة حركات اليوم (اليومية).";
        return [
            'success' => true,
            'matched' => true,
            'allowed' => true,
            'pin_authenticated' => true,
            'access_mode' => 'pin_auth_welcome',
            'render_mode' => 'pin_auth_welcome',
            'entity_type' => $matchedEntity['type'],
            'entity_id' => $matchedEntity['id'],
            'entity_name' => $matchedEntity['name'],
            'code_num' => $matchedEntity['code_num'],
            'code_word' => $matchedEntity['code_word'],
            'reply_text' => "🔐 *تم التحقق من الرقم السري بنجاح*\n" .
                            "━━━━━━━━━━━━━━\n" .
                            "مرحباً بك: *{$matchedEntity['name']}* ({$matchedEntity['type_label']})\n" .
                            "✅ جلستكم مفعّلة الآن لمدة *30 دقيقة* على هذا الرقم:\n" .
                            $pinCmds . "\n" .
                            "━━━━━━━━━━━━━━\n" .
                            $pinFooter
        ];
    }

    // Check Phone & Secret PIN Verification Policy + Per-Delegate Permissions
    $phonePolicy = $policy['phoneVerification'] ?? 'phone_or_pin';
    $entityHasPin = !empty($matchedEntity['statement_pin']);
    $phoneCheck = $checkSenderMatchesEntityPhones($matchedEntity, $senderPhone);
    if ($effectiveMode !== 'disabled') {
        $blockedByAuth = false;
        $blockedReason = 'phone_mismatch';
        $replyAuthText = '';

        if ($phonePolicy === 'pin_always') {
            if (!$pinVerified) {
                $blockedByAuth = true;
                $blockedReason = 'pin_required';
                $replyAuthText = "🔐 *مطلوب الرقم السري (الباسورد) للحساب*\n" .
                                 "━━━━━━━━━━━━━━\n" .
                                 "مرحباً بك: *{$matchedEntity['name']}*\n" .
                                 "سياسة الأمان تشترط إرسال *(الرقم السري)* الخاص بحسابكم مع كلمة كشف أو رصيد.";
            }
        } elseif ($phonePolicy === 'phone_or_pin') {
            if ($pinVerified || $phoneCheck['is_matched']) {
                $blockedByAuth = false;
            } else {
                if ($entityHasPin || !empty($senderPhone)) {
                    $blockedByAuth = true;
                    $blockedReason = $entityHasPin ? 'pin_or_phone_required' : 'phone_mismatch_no_pin';
                    $pinHint = "للدخول الفوري من أي رقم غير مسجل، يرجى إرسال *(الرقم السري / الباسورد)* متبوعاً بكلمة كشف أو رصيد.";
                    $replyAuthText = "🔐 *التحقق من هوية الحساب (الرقم المسجل / الرقم السري)*\n" .
                                     "━━━━━━━━━━━━━━\n" .
                                     "الطلب مرسل من رقم غير مسجل في بطاقة الحساب.\n" .
                                     "💡 " . $pinHint;
                }
            }
        } elseif ($phonePolicy === 'strict_registered_only') {
            if (!empty($senderPhone) && !$phoneCheck['is_matched'] && !$pinVerified) {
                $blockedByAuth = true;
                $blockedReason = 'phone_mismatch';
                $replyAuthText = "🛡️ *تنبيه أمان وحماية الحسابات*\n" .
                                 "━━━━━━━━━━━━━━\n" .
                                 "عذراً، سياسة مدير النظام تشترط إرسال الطلب من رقم الواتساب المسجل رسمياً لهذا الحساب، أو كتابة الرقم السري (الباسورد).";
            }
        } elseif ($phonePolicy === 'registered_if_set') {
            if (!empty($senderPhone) && $phoneCheck['has_registered'] && !$phoneCheck['is_matched'] && !$pinVerified) {
                $blockedByAuth = true;
                $blockedReason = 'phone_mismatch';
                $replyAuthText = "🛡️ *تنبيه أمان وحماية الحسابات*\n" .
                                 "━━━━━━━━━━━━━━\n" .
                                 "عذراً، سياسة مدير النظام تشترط إرسال الطلب من رقم الواتساب المسجل رسمياً لهذا الحساب، أو كتابة الرقم السري (الباسورد).";
            }
        }

        if (!$blockedByAuth && $entityHasPin && !$pinVerified && !$phoneCheck['is_matched']) {
            $blockedByAuth = true;
            $blockedReason = 'account_pin_required';
            $replyAuthText = "🔐 *حساب محمي برقم سري (PIN)*\n" .
                             "━━━━━━━━━━━━━━\n" .
                             "للاستعلام من هذا الرقم، يرجى إرسال *(الرقم السري / الباسورد)* الخاص بالحساب.";
        }

        if ($blockedByAuth) {
            return [
                'success' => true,
                'matched' => true,
                'allowed' => false,
                'access_mode' => $effectiveMode,
                'blocked_reason' => $blockedReason,
                'entity_type' => $matchedEntity['type'],
                'entity_id' => $matchedEntity['id'],
                'entity_name' => $matchedEntity['name'],
                'code_num' => $matchedEntity['code_num'],
                'code_word' => $matchedEntity['code_word'],
                'reply_text' => $replyAuthText
            ];
        }
    }

    // Check if service is disabled for this Customer/Supplier (or globally by System Admin)
    if ($effectiveMode === 'disabled') {
        $disabledReasonLine = ($masterMode === 'force_disabled_all')
            ? "عذراً، خدمة الاستعلام التلقائي عبر الواتساب موقوفة حالياً بقرار من مدير النظام."
            : "عذراً، خدمة سحب كشف الحساب أو معرفة الرصيد عبر الواتساب غير مفعّلة لحسابكم حالياً.\nيرجى مراجعة مدير النظام لتفعيل الصلاحية.";

        return [
            'success' => true,
            'matched' => true,
            'allowed' => false,
            'access_mode' => 'disabled',
            'entity_type' => $matchedEntity['type'],
            'entity_id' => $matchedEntity['id'],
            'entity_name' => $matchedEntity['name'],
            'code_num' => $matchedEntity['code_num'],
            'code_word' => $matchedEntity['code_word'],
            'reply_text' => "🔒 *خدمة الاستعلام الحسابي غير مفعّلة*\n" .
                            "━━━━━━━━━━━━━━\n" .
                            "مرحباً بك: *{$matchedEntity['name']}* ({$codeDisplay})\n" .
                            $disabledReasonLine
        ];
    }

    if ($effectiveMode === 'statement_only' && $explicitBalanceOnlyRequest) {
        return [
            'success' => true,
            'matched' => true,
            'allowed' => false,
            'access_mode' => 'statement_only',
            'blocked_reason' => 'balance_not_permitted',
            'entity_type' => $matchedEntity['type'],
            'entity_id' => $matchedEntity['id'],
            'entity_name' => $matchedEntity['name'],
            'code_num' => $matchedEntity['code_num'],
            'code_word' => $matchedEntity['code_word'],
            'reply_text' => "🔒 *صلاحية حسابكم مخصصة لكشف الحساب فقط*\n━━━━━━━━━━━━━━\nمرحباً بك: *{$matchedEntity['name']}*\nلمشاهدة كشف حسابكم التفصيلي أرسل: *ك* أو *كشف*."
        ];
    }

    // STRICT GOVERNANCE: Determine final output mode — `balance_only` policy MUST NEVER be bypassed by typing `ك`!
    if ($effectiveMode === 'balance_only') {
        $renderMode = 'balance_only';
    } elseif ($explicitBalanceOnlyRequest && $effectiveMode !== 'statement_only') {
        $renderMode = 'balance_only';
    } elseif ($explicitDetailedRequest) {
        $renderMode = 'detailed';
    } else {
        $renderMode = 'detailed';
    }

    // Enforce Per-Delegate Permissions (`canCheckBalance` / `canViewStatement`) when requester is a delegate (not primary owner & not PIN-authenticated)
    if (!empty($phoneCheck['is_delegate']) && empty($phoneCheck['is_primary']) && !$pinVerified) {
        $dPerms = $phoneCheck['delegate_perms'] ?? [];
        if ($renderMode === 'detailed' && array_key_exists('canViewStatement', $dPerms) && !$dPerms['canViewStatement']) {
            if (!array_key_exists('canCheckBalance', $dPerms) || $dPerms['canCheckBalance']) {
                return [
                    'success' => true,
                    'matched' => true,
                    'allowed' => false,
                    'access_mode' => 'delegate_restricted',
                    'blocked_reason' => 'delegate_statement_forbidden',
                    'entity_type' => $matchedEntity['type'],
                    'entity_id' => $matchedEntity['id'],
                    'entity_name' => $matchedEntity['name'],
                    'reply_text' => "🔒 *صلاحية المندوب محدودة*\n━━━━━━━━━━━━━━\nعذراً، صلاحية سحب *كشف الحساب التفصيلي* غير مفعّلة لهذا الرقم المندوب لحساب *{$matchedEntity['name']}*.\nيمكنكم معرفة الرصيد بإرسال: *ر*."
                ];
            }
            return [
                'success' => true,
                'matched' => true,
                'allowed' => false,
                'access_mode' => 'delegate_restricted',
                'blocked_reason' => 'delegate_statement_forbidden',
                'entity_type' => $matchedEntity['type'],
                'entity_id' => $matchedEntity['id'],
                'entity_name' => $matchedEntity['name'],
                'reply_text' => "🔒 *صلاحية المندوب محدودة*\n━━━━━━━━━━━━━━\nعذراً، هذا الرقم مخوّل لإرسال الإشعارات البنكية فقط لحساب *{$matchedEntity['name']}* دون الاستعلام عن الرصيد أو كشف الحساب."
            ];
        }
        if ($renderMode === 'balance_only' && array_key_exists('canCheckBalance', $dPerms) && !$dPerms['canCheckBalance']) {
            return [
                'success' => true,
                'matched' => true,
                'allowed' => false,
                'access_mode' => 'delegate_restricted',
                'blocked_reason' => 'delegate_balance_forbidden',
                'entity_type' => $matchedEntity['type'],
                'entity_id' => $matchedEntity['id'],
                'entity_name' => $matchedEntity['name'],
                'reply_text' => "🔒 *صلاحية المندوب محدودة*\n━━━━━━━━━━━━━━\nعذراً، صلاحية الاستعلام عن الرصيد غير مفعّلة لهذا الرقم المندوب لحساب *{$matchedEntity['name']}*."
            ];
        }
    }

    // Anti-Spam Cooldown: Prevent network double-delivery within 1 second without blocking interactive queries
    $enableCooldown = !isset($policy['antiSpamCooldown']) || (bool)$policy['antiSpamCooldown'];
    if ($enableCooldown) {
        $cooldownFile = sys_get_temp_dir() . '/elsajana_wa_stmt_cooldown.json';
        $cooldownSec = 1; // 1 second to prevent accidental double webhook triggers
        $nowTs = time();
        $cdData = [];
        if (file_exists($cooldownFile)) {
            $cdRaw = @file_get_contents($cooldownFile);
            $cdData = json_decode((string)$cdRaw, true) ?: [];
        }
        foreach ($cdData as $k => $ts) {
            if (($nowTs - (int)$ts) >= $cooldownSec) {
                unset($cdData[$k]);
            }
        }
        $cdKey = $senderKey . '_' . $matchedEntity['type'] . '_' . $matchedEntity['id'] . '_' . $renderMode . '_' . substr(md5($normMsg), 0, 8);
        if (isset($cdData[$cdKey])) {
            $elapsed = $nowTs - (int)$cdData[$cdKey];
            if ($elapsed < $cooldownSec) {
                return [
                    'success' => true,
                    'matched' => false,
                    'allowed' => false,
                    'blocked_reason' => 'cooldown_dedup'
                ];
            }
        }
        $cdData[$cdKey] = $nowTs;
        @file_put_contents($cooldownFile, json_encode($cdData));
    }

    // Build statement or balance summary according to mode and System Admin policy
    $stmtResult = buildDetailedAccountStatementForWhatsApp(
        $pdo,
        $tenantId,
        $matchedEntity['type'],
        $matchedEntity['obj'],
        [
            'mode' => $renderMode,
            'effectiveAccessMode' => $effectiveMode,
            'statementScope' => $isDailyYawmiya ? 'today' : ($policy['statementScope'] ?? 'all'),
            'includeInvoiceItems' => isset($policy['includeInvoiceItems']) ? (bool)$policy['includeInvoiceItems'] : true,
            'statementPin' => $matchedEntity['statement_pin'] ?? '',
            'senderPhone' => (string)$senderPhone,
            'policy' => $policy,
            'returnStructured' => true
        ]
    );
    $statementText = is_array($stmtResult) ? ($stmtResult['text'] ?? '') : (string)$stmtResult;
    $voucherData = is_array($stmtResult) ? ($stmtResult['voucher_data'] ?? null) : null;
    $statementFooterText = is_array($stmtResult) ? (string)($stmtResult['footer_text'] ?? '') : '';

    // Optional System Admin audit notification
    $adminNotification = null;
    if (!empty($policy['notifyAdminOnRequest'])) {
        $modeAr = ($renderMode === 'balance_only') ? 'معرفة الرصيد فقط' : 'كشف حساب مفصل';
        $senderDisp = $senderPhone ?: 'غير معروف';
        $adminNotification = "🛡️ *إشعار رقابي لمدير النظام*\n" .
                             "━━━━━━━━━━━━━━\n" .
                             "تم إجراء استعلام تلقائي عبر الواتساب:\n" .
                             "• *الحساب:* {$matchedEntity['name']} ({$matchedEntity['type_label']})\n" .
                             "• *الكود:* {$codeDisplay}\n" .
                             "• *نوع الاستعلام:* {$modeAr}\n" .
                             "• *رقم المرسل:* {$senderDisp}\n" .
                             "• *الوقت:* " . date('Y-m-d H:i');
    }

    $actorRoleStmt = !empty($phoneCheck['is_primary']) ? 'owner' : (!empty($phoneCheck['is_delegate']) ? 'delegate' : ($pinVerified ? 'pin_guest' : 'system'));
    logGovernanceAuditEvent($pdo, $tenantId, ($renderMode === 'balance_only') ? 'balance_requested' : 'statement_requested', [
        'actor_role' => $actorRoleStmt,
        'actor_phone' => (string)$senderPhone,
        'entity_type' => $matchedEntity['type'],
        'entity_id' => $matchedEntity['id'],
        'entity_name' => $matchedEntity['name'],
        'status' => 'allowed',
        'details' => ['render_mode' => $renderMode, 'access_mode' => $effectiveMode, 'pin_verified' => (bool)$pinVerified, 'delegate_label' => (string)($phoneCheck['delegate_label'] ?? '')]
    ]);

    return [
        'success' => true,
        'matched' => true,
        'allowed' => true,
        'access_mode' => $effectiveMode,
        'render_mode' => $renderMode,
        'entity_type' => $matchedEntity['type'],
        'entity_id' => $matchedEntity['id'],
        'entity_name' => $matchedEntity['name'],
        'code_num' => $matchedEntity['code_num'],
        'code_word' => $matchedEntity['code_word'],
        'reply_text' => $statementText,
        'footer_text' => $statementFooterText,
        'voucher_data' => $voucherData,
        'admin_notification' => $adminNotification
    ];
}

// -------------------------------------------------------------
// Helper: Build Detailed Chronological Account Statement or Balance Summary for Customer or Supplier
// STRICT CQRS READ-ONLY ENFORCEMENT: mathematically guarantees ZERO write side-effects during `ر` / `ك` / `ي`!
// -------------------------------------------------------------
function buildDetailedAccountStatementForWhatsApp($pdo, $tenantId, $entityType, $entityObj, $options = []) {
    enterInboundReadOnlyContext();
    try {
        return _buildDetailedAccountStatementForWhatsAppImpl($pdo, $tenantId, $entityType, $entityObj, $options);
    } finally {
        exitInboundReadOnlyContext();
    }
}

function _buildDetailedAccountStatementForWhatsAppImpl($pdo, $tenantId, $entityType, $entityObj, $options = []) {
    $renderMode = $options['mode'] ?? 'detailed'; // 'detailed' | 'balance_only'
    $effectiveAccessMode = $options['effectiveAccessMode'] ?? $renderMode;
    $statementScope = $options['statementScope'] ?? 'all'; // 'all' | 'last_20' | 'last_50' | 'current_month'
    $includeInvoiceItems = isset($options['includeInvoiceItems']) ? (bool)$options['includeInvoiceItems'] : true;
    $statementPin = trim((string)($options['statementPin'] ?? ($entityObj['whatsappStatementPin'] ?? '')));
    $returnStructured = !empty($options['returnStructured']);

    $isCustomer = ($entityType === 'customer');
    $rawId = trim((string)($entityObj['id'] ?? ''));
    $cleanId = preg_replace('/^(cust|supp?)-/i', '', $rawId);
    $entityName = trim((string)($entityObj['name'] ?? ''));
    $codeNum = isset($entityObj['receiptCodeNum']) ? (int)$entityObj['receiptCodeNum'] : 0;
    $codeWord = trim((string)($entityObj['receiptCodeWord'] ?? ''));
    $entityCurrency = trim((string)($entityObj['currency'] ?? 'SDG')) ?: 'SDG';
    $currency = 'SDG';

    // Resolve System USD Exchange Rate from global_settings
    $systemUsdRate = 6000.0;
    try {
        $tenantRateKey = 'tenant_rate_' . $tenantId;
        $stmtRate = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, 'exchange_rate', 'erp_rate_usd', 'erp_currency_rates_v1')");
        $stmtRate->execute([$tenantRateKey]);
        $rateRows = $stmtRate->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        if (!empty($rateRows[$tenantRateKey])) {
            $val = trim((string)$rateRows[$tenantRateKey]);
            if (is_numeric($val) && (float)$val > 1) {
                $systemUsdRate = (float)$val;
            } else {
                $dec = json_decode($val, true);
                if (is_array($dec)) {
                    $r = (float)($dec['rateUSD'] ?? ($dec['current'] ?? ($dec['rate'] ?? 0)));
                    if ($r > 1) $systemUsdRate = $r;
                }
            }
        } elseif (!empty($rateRows['exchange_rate'])) {
            $val = trim((string)$rateRows['exchange_rate']);
            if (is_numeric($val) && (float)$val > 1) {
                $systemUsdRate = (float)$val;
            } else {
                $dec = json_decode($val, true);
                if (is_array($dec)) {
                    $r = (float)($dec['rate'] ?? ($dec['current'] ?? ($dec['rateUSD'] ?? ($dec['USD'] ?? 0))));
                    if ($r > 1) $systemUsdRate = $r;
                }
            }
        } elseif (!empty($rateRows['erp_rate_usd']) && is_numeric($rateRows['erp_rate_usd']) && (float)$rateRows['erp_rate_usd'] > 1) {
            $systemUsdRate = (float)$rateRows['erp_rate_usd'];
        } elseif (!empty($rateRows['erp_currency_rates_v1'])) {
            $dec = json_decode((string)$rateRows['erp_currency_rates_v1'], true);
            if (is_array($dec) && !empty($dec['USD']) && (float)$dec['USD'] > 1) {
                $systemUsdRate = (float)$dec['USD'];
            }
        }
    } catch (Exception $e) {}
    if ($systemUsdRate <= 1) {
        $systemUsdRate = 6000.0;
    }

    // =========================================================================
    // 1-TO-1 EXACT PORT OF LAPTOP GENERAL LEDGER (`js/app.js` + `js/general-ledger.js`)
    // Guarantees 100% mathematical & row-by-row parity between Laptop and WhatsApp
    // =========================================================================
    $jsStrOr = function(...$vals) {
        foreach ($vals as $v) {
            if (is_array($v)) {
                $sub = $v['id'] ?? $v['accountId'] ?? $v['name'] ?? '';
                if (is_scalar($sub) && (string)$sub !== '') return (string)$sub;
                continue;
            }
            if ($v !== null && $v !== false && is_scalar($v) && (string)$v !== '') {
                return (string)$v;
            }
        }
        return '';
    };

    $parseNum = function($val) {
        if ($val === null || $val === false || $val === '') return 0.0;
        if (is_numeric($val)) return (float)$val;
        $clean = str_replace(',', '', trim((string)$val));
        return is_numeric($clean) ? (float)$clean : 0.0;
    };

    $accVal = ($isCustomer ? 'cust-' : 'supp-') . $cleanId;

    $getEffectiveRate = function($item, $txnRate) use ($systemUsdRate, $parseNum) {
        $saved = $parseNum($item['systemExchangeRate'] ?? 0);
        if ($saved > 1) return $saved;
        if ($txnRate && $txnRate > 1) return (float)$txnRate;
        return ($systemUsdRate > 0 ? $systemUsdRate : 1.0);
    };

    $loadMaster = function($table) use ($pdo, $tenantId) {
        try {
            $stmt = $pdo->prepare("SELECT data FROM `$table` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
            $stmt->execute([$tenantId]);
            $res = [];
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '', true);
                if (is_array($d) && empty($d['deleted'])) $res[] = $d;
            }
            return $res;
        } catch (Throwable $e) {
            return [];
        }
    };

    $custs = $loadMaster('customers');
    $sups = $loadMaster('suppliers');
    $banks = $loadMaster('banks');
    $safes = $loadMaster('safes');
    $accounts = $loadMaster('accounts');

    $accountMap = [];
    $accountNameCache = [];
    $registerAcc = function($item, $prefix) use (&$accountMap, &$accountNameCache) {
        if (!is_array($item)) return;
        $id = trim((string)($item['id'] ?? ''));
        $name = trim((string)($item['name'] ?? $item['bankName'] ?? $item['safeName'] ?? $item['accountName'] ?? ''));
        $code = trim((string)($item['code'] ?? ''));
        $canonicalId = $id;
        if ($prefix !== '' && strpos($id, $prefix) !== 0) {
            $canonicalId = $prefix . $id;
        }
        if ($id !== '') {
            $accountMap[mb_strtolower($id)] = $canonicalId;
            $clean = preg_replace('/^(cust|supp|bank|safe|exp)-/i', '', $id);
            $accountMap[mb_strtolower($clean)] = $canonicalId;
            if ($name !== '') {
                $accountNameCache[mb_strtolower($canonicalId)] = $name;
                $accountNameCache[mb_strtolower($clean)] = $name;
            }
        }
        if ($name !== '') {
            $accountMap[mb_strtolower($name)] = $canonicalId;
            if (!isset($accountNameCache[mb_strtolower($name)])) {
                $accountNameCache[mb_strtolower($name)] = $name;
            }
        }
        if ($code !== '') {
            $accountMap[mb_strtolower($code)] = $canonicalId;
        }
    };

    foreach ($custs as $c) $registerAcc($c, 'cust-');
    foreach ($sups as $s) $registerAcc($s, 'supp-');
    foreach ($banks as $b) $registerAcc($b, 'bank-');
    foreach ($safes as $sf) $registerAcc($sf, 'safe-');
    foreach ($accounts as $a) $registerAcc($a, 'exp-');

    $resolveAccount = function($accValInput, $fallback = '') use (&$accountMap) {
        if (is_array($accValInput)) {
            $accValInput = $accValInput['id'] ?? $accValInput['accountId'] ?? $accValInput['name'] ?? '';
        }
        if (!is_scalar($accValInput) || trim((string)$accValInput) === '') return $fallback;
        $str = mb_strtolower(trim((string)$accValInput));
        if (isset($accountMap[$str])) return $accountMap[$str];
        $cleanStr = preg_replace('/^(cust|supp|bank|safe|exp)-/i', '', $str);
        if (isset($accountMap[$cleanStr])) return $accountMap[$cleanStr];
        return trim((string)$accValInput);
    };

    $getAccountName = function($val) use (&$accountNameCache) {
        if ($val === 'ALL') return 'جميع الحسابات';
        if ($val === '-' || $val === '' || $val === null) return '-';
        $idLower = mb_strtolower(trim((string)$val));
        $name = '';
        if (isset($accountNameCache[$idLower])) {
            $name = $accountNameCache[$idLower];
        } else {
            $cleanIdSub = trim(preg_replace('/^[a-zA-Z]+\s*[-_:\/]\s*/', '', $idLower));
            if (isset($accountNameCache[$cleanIdSub])) {
                $name = $accountNameCache[$cleanIdSub];
            }
        }
        if ($name === '') {
            $name = (string)$val;
        }
        $name = preg_replace('/^\[\d+\]\s*/u', '', $name);
        $name = preg_replace('/^\d+\s*[-–]\s*/u', '', $name);
        return trim($name);
    };

    // Deduplicate source table rows by voucherNo/id exactly like `loadSourceTable` in `js/app.js`
    $loadSourceTable = function($table) use ($pdo, $tenantId, $jsStrOr) {
        try {
            $stmt = $pdo->prepare("SELECT id, data FROM `$table` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
            $stmt->execute([$tenantId]);
            $map = [];
            $seq = 0;
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $v = json_decode($r['data'] ?? '', true);
                if (!is_array($v)) continue;
                $seq++;
                $key = trim((string)$jsStrOr($v['voucherNo'] ?? null, $v['id'] ?? null, $v['paymentNo'] ?? null, $v['receiptNo'] ?? null, $v['invoiceNo'] ?? null, '_row_' . $r['id'] . '_' . $seq));
                $map[$key] = $v;
            }
            $result = [];
            foreach ($map as $v) {
                if (!empty($v['deleted'])) continue;
                $result[] = $v;
            }
            return $result;
        } catch (Throwable $e) {
            return [];
        }
    };

    $txns = [];
    $timeNow = '00:00';

    // 1. Single Receipts (`single_receipts`) — with atomic 6+ digit bank transferNo deduplication
    $singleReceipts = $loadSourceTable('single_receipts');
    $seenSingleRecRefs = [];
    $seenSingleInbIds = [];
    $seenSingleWaTransfers = [];
    foreach ($singleReceipts as $v) {
        $srInbId = !empty($v['inboundReceiptId']) ? (string)$v['inboundReceiptId'] : '';
        if ($srInbId !== '' && isset($seenSingleInbIds[$srInbId])) continue;
        $srTrKey = trim((string)$jsStrOr($v['transferNo'] ?? null, $v['mobileTransferNo'] ?? null, $v['bankTransfers'][0]['transferNo'] ?? null, $v['bankTransfers'][0]['reference'] ?? null));
        $srTrDigits = preg_replace('/\D/', '', $srTrKey);
        if (strlen($srTrDigits) >= 6) {
            if (isset($seenSingleWaTransfers[$srTrDigits])) continue;
            $seenSingleWaTransfers[$srTrDigits] = true;
        }
        $srRefKey = strtoupper(trim((string)$jsStrOr($v['voucherNo'] ?? null, $v['id'] ?? null)));
        if ($srRefKey !== '') $seenSingleRecRefs[$srRefKey] = true;
        if ($srInbId !== '') $seenSingleInbIds[$srInbId] = true;
        $costCenter = $jsStrOr($v['costCenter'] ?? null, 'بدون مركز');
        $vCurrency = $jsStrOr($v['currency'] ?? null, 'SDG');
        $time = $jsStrOr($v['time'] ?? null, $timeNow);
        $isPosted = mgIsDocumentOfficiallyPosted($v);

        $rate = $parseNum($v['rate'] ?? 1);
        $effRate = $getEffectiveRate($v, $rate);
        $isBaseSDG = ($vCurrency === 'SDG');
        $amount = $parseNum(isset($v['amount']) ? $v['amount'] : ($isBaseSDG ? ($v['amountLocal'] ?? 0) : ($v['amountForeign'] ?? 0)));
        $amountLocal = $parseNum($jsStrOr($v['amountLocal'] ?? null) ?: ($amount * $effRate));
        $valLoc = $amountLocal;
        $valFc = $isBaseSDG ? ($amountLocal / $effRate) : $amount;
        $toAcct = $resolveAccount($jsStrOr($v['toAccount'] ?? null, 'safe-001'));
        $fromAcct = $resolveAccount($v['fromAccount'] ?? '');
        $refNo = $jsStrOr($v['voucherNo'] ?? null, $v['id'] ?? null);

        $hasTransfers = !empty($v['bankTransfers']) && is_array($v['bankTransfers']);
        $hasCheques = !empty($v['cheques']) && is_array($v['cheques']);
        $pm = $v['paymentMethod'] ?? '';

        if ($hasTransfers && $pm !== 'cash') {
            foreach ($v['bankTransfers'] as $bt) {
                $amt = $parseNum($bt['amount'] ?? 0);
                $btRate = $parseNum($bt['exchangeRate'] ?? $bt['rate'] ?? 0) > 1 ? $parseNum($bt['exchangeRate'] ?? $bt['rate']) : $effRate;
                $amtLoc = $isBaseSDG ? $amt : ($amt > $valFc * 1.5 ? $amt : $amt * $btRate);
                $amtFc = ($parseNum($bt['amountForeign'] ?? 0) > 0 && $isBaseSDG) ? $parseNum($bt['amountForeign']) : ($isBaseSDG ? ($amt / $btRate) : ($amt > $valFc * 1.5 ? ($amt / $btRate) : $amt));
                $stmt = $jsStrOr($bt['statement'] ?? null, $v['statement'] ?? null, $v['fromStatement'] ?? null, 'تحويل بنكي - سند قبض #' . $refNo);

                $txns[] = [
                    'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'receipt', 'typeLabel' => 'سند قبض',
                    'account' => $toAcct, 'counterAccount' => $fromAcct,
                    'statement' => $stmt, 'additionalNote' => $stmt,
                    'transferNo' => $bt['transferNo'] ?? '', 'bankName' => $bt['note'] ?? '',
                    'debit' => $amtLoc, 'credit' => 0, 'debitForeign' => $amtFc, 'creditForeign' => 0,
                    'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $btRate, 'isPosted' => $isPosted
                ];
                $txns[] = [
                    'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'receipt', 'typeLabel' => 'سند قبض',
                    'account' => $fromAcct, 'counterAccount' => $toAcct,
                    'statement' => $stmt, 'additionalNote' => $stmt,
                    'transferNo' => $bt['transferNo'] ?? '', 'bankName' => $bt['note'] ?? '',
                    'debit' => 0, 'credit' => $amtLoc, 'debitForeign' => 0, 'creditForeign' => $amtFc,
                    'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $btRate, 'isPosted' => $isPosted
                ];
            }
        }
        if ($hasCheques && $pm !== 'cash') {
            foreach ($v['cheques'] as $ch) {
                $amt = $parseNum($ch['amount'] ?? 0);
                $amtLoc = $isBaseSDG ? $amt : ($amt > $valFc * 1.5 ? $amt : $amt * $effRate);
                $amtFc = $isBaseSDG ? ($amt / $effRate) : ($amt > $valFc * 1.5 ? ($amt / $effRate) : $amt);
                $chkLabel = !empty($ch['checkNo']) ? ('الشيك ' . $ch['checkNo']) : 'الشيك';
                $stmt = $jsStrOr($ch['statement'] ?? null, $chkLabel . ' / قبض نقدية');

                $txns[] = [
                    'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'receipt', 'typeLabel' => 'سند قبض',
                    'account' => $toAcct, 'counterAccount' => $fromAcct,
                    'statement' => $stmt, 'additionalNote' => $stmt,
                    'checkNo' => $ch['checkNo'] ?? '', 'bankName' => $ch['checkBranch'] ?? '',
                    'debit' => $amtLoc, 'credit' => 0, 'debitForeign' => $amtFc, 'creditForeign' => 0,
                    'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                ];
                $txns[] = [
                    'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'receipt', 'typeLabel' => 'سند قبض',
                    'account' => $fromAcct, 'counterAccount' => $toAcct,
                    'statement' => $stmt, 'additionalNote' => $stmt,
                    'checkNo' => $ch['checkNo'] ?? '', 'bankName' => $ch['checkBranch'] ?? '',
                    'debit' => 0, 'credit' => $amtLoc, 'debitForeign' => 0, 'creditForeign' => $amtFc,
                    'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                ];
            }
        }
        if (!$hasTransfers && !$hasCheques) {
            $singleTr = $jsStrOr($v['transferNo'] ?? null, $v['mobileTransferNo'] ?? null);
            $singleBank = $jsStrOr($v['bankName'] ?? null, $v['mobileNote'] ?? null);
            $singleChk = $jsStrOr($v['checkNo'] ?? null, $v['chequeNo'] ?? null);
            $stmt = $jsStrOr($v['statement'] ?? null, 'سند قبض #' . $refNo);
            $addNote = $jsStrOr($v['fromStatement'] ?? null, 'سند قبض نقدي');
            $txns[] = [
                'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'receipt', 'typeLabel' => 'سند قبض',
                'account' => $toAcct, 'counterAccount' => $fromAcct,
                'statement' => $stmt, 'additionalNote' => $addNote,
                'transferNo' => $singleTr, 'bankName' => $singleBank, 'checkNo' => $singleChk,
                'debit' => $valLoc, 'credit' => 0, 'debitForeign' => $valFc, 'creditForeign' => 0,
                'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
            ];
            $txns[] = [
                'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'receipt', 'typeLabel' => 'سند قبض',
                'account' => $fromAcct, 'counterAccount' => $toAcct,
                'statement' => $stmt, 'additionalNote' => $addNote,
                'transferNo' => $singleTr, 'bankName' => $singleBank, 'checkNo' => $singleChk,
                'debit' => 0, 'credit' => $valLoc, 'debitForeign' => 0, 'creditForeign' => $valFc,
                'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
            ];
        }
    }

    // 2. Single Payments (`single_payments`) — track refs & inbound IDs to prevent double-counting against `payments`
    $singlePayments = $loadSourceTable('single_payments');
    $seenSinglePayRefs = [];
    $seenSinglePayInbIds = [];
    $seenSinglePayTransfers = [];
    foreach ($singlePayments as $v) {
        $spRefTrack = strtoupper(trim((string)$jsStrOr($v['voucherNo'] ?? null, $v['id'] ?? null)));
        if ($spRefTrack !== '') $seenSinglePayRefs[$spRefTrack] = true;
        if (!empty($v['inboundReceiptId'])) $seenSinglePayInbIds[(string)$v['inboundReceiptId']] = true;
        $spTrTrack = preg_replace('/\D/', '', (string)$jsStrOr($v['transferNo'] ?? null, $v['bankTransfers'][0]['transferNo'] ?? null));
        if (strlen($spTrTrack) >= 6) $seenSinglePayTransfers[$spTrTrack] = true;
        $costCenter = $jsStrOr($v['costCenter'] ?? null, 'بدون مركز');
        $vCurrency = $jsStrOr($v['currency'] ?? null, 'SDG');
        $time = $jsStrOr($v['time'] ?? null, $timeNow);
        $isPosted = mgIsDocumentOfficiallyPosted($v);

        $rate = $parseNum($v['rate'] ?? 1);
        $effRate = $getEffectiveRate($v, $rate);
        $isBaseSDG = ($vCurrency === 'SDG');
        $amount = $parseNum(isset($v['amount']) ? $v['amount'] : ($isBaseSDG ? ($v['amountLocal'] ?? 0) : ($v['amountForeign'] ?? 0)));
        $amountLocal = $parseNum($jsStrOr($v['amountLocal'] ?? null) ?: ($amount * $effRate));
        $valLoc = $amountLocal;
        $valFc = $isBaseSDG ? ($amountLocal / $effRate) : $amount;
        $fromAcct = $resolveAccount($jsStrOr($v['fromAccount'] ?? null, 'safe-001'));
        $toAcct = $resolveAccount($v['toAccount'] ?? '');
        $refNo = $jsStrOr($v['voucherNo'] ?? null, $v['id'] ?? null);

        $hasTransfers = !empty($v['bankTransfers']) && is_array($v['bankTransfers']);
        $hasCheques = !empty($v['cheques']) && is_array($v['cheques']);
        $pm = $v['paymentMethod'] ?? '';

        if ($hasTransfers && $pm !== 'cash') {
            foreach ($v['bankTransfers'] as $bt) {
                $amt = $parseNum($bt['amount'] ?? 0);
                $amtLoc = $isBaseSDG ? $amt : ($amt > $valFc * 1.5 ? $amt : $amt * $effRate);
                $amtFc = $isBaseSDG ? ($amt / $effRate) : ($amt > $valFc * 1.5 ? ($amt / $effRate) : $amt);
                $stmt = $jsStrOr($bt['statement'] ?? null, $v['statement'] ?? null, $v['toStatement'] ?? null, 'تحويل بنكي - سند صرف #' . $refNo);

                $txns[] = [
                    'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'payment', 'typeLabel' => 'سند صرف',
                    'account' => $toAcct, 'counterAccount' => $fromAcct,
                    'statement' => $stmt, 'additionalNote' => $stmt,
                    'transferNo' => $bt['transferNo'] ?? '', 'bankName' => $bt['note'] ?? '',
                    'debit' => $amtLoc, 'credit' => 0, 'debitForeign' => $amtFc, 'creditForeign' => 0,
                    'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                ];
                $txns[] = [
                    'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'payment', 'typeLabel' => 'سند صرف',
                    'account' => $fromAcct, 'counterAccount' => $toAcct,
                    'statement' => $stmt, 'additionalNote' => $stmt,
                    'transferNo' => $bt['transferNo'] ?? '', 'bankName' => $bt['note'] ?? '',
                    'debit' => 0, 'credit' => $amtLoc, 'debitForeign' => 0, 'creditForeign' => $amtFc,
                    'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                ];
            }
        }
        if ($hasCheques && $pm !== 'cash') {
            foreach ($v['cheques'] as $ch) {
                $amt = $parseNum($ch['amount'] ?? 0);
                $amtLoc = $isBaseSDG ? $amt : ($amt > $valFc * 1.5 ? $amt : $amt * $effRate);
                $amtFc = $isBaseSDG ? ($amt / $effRate) : ($amt > $valFc * 1.5 ? ($amt / $effRate) : $amt);
                $chkLabel = !empty($ch['checkNo']) ? ('الشيك ' . $ch['checkNo']) : 'الشيك';
                $stmt = $jsStrOr($ch['statement'] ?? null, $chkLabel . ' / صرف نقدية');

                $txns[] = [
                    'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'payment', 'typeLabel' => 'سند صرف',
                    'account' => $toAcct, 'counterAccount' => $fromAcct,
                    'statement' => $stmt, 'additionalNote' => $stmt,
                    'checkNo' => $ch['checkNo'] ?? '', 'bankName' => $ch['checkBranch'] ?? '',
                    'debit' => $amtLoc, 'credit' => 0, 'debitForeign' => $amtFc, 'creditForeign' => 0,
                    'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                ];
                $txns[] = [
                    'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'payment', 'typeLabel' => 'سند صرف',
                    'account' => $fromAcct, 'counterAccount' => $toAcct,
                    'statement' => $stmt, 'additionalNote' => $stmt,
                    'checkNo' => $ch['checkNo'] ?? '', 'bankName' => $ch['checkBranch'] ?? '',
                    'debit' => 0, 'credit' => $amtLoc, 'debitForeign' => 0, 'creditForeign' => $amtFc,
                    'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                ];
            }
        }
        if (!$hasTransfers && !$hasCheques) {
            $singleTr = $jsStrOr($v['transferNo'] ?? null, $v['mobileTransferNo'] ?? null);
            $singleBank = $jsStrOr($v['bankName'] ?? null, $v['mobileNote'] ?? null);
            $singleChk = $jsStrOr($v['checkNo'] ?? null, $v['chequeNo'] ?? null);
            $stmt = $jsStrOr($v['statement'] ?? null, 'سند صرف #' . $refNo);
            $addNote = $jsStrOr($v['toStatement'] ?? null, 'سند صرف نقدي');
            $txns[] = [
                'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'payment', 'typeLabel' => 'سند صرف',
                'account' => $toAcct, 'counterAccount' => $fromAcct,
                'statement' => $stmt, 'additionalNote' => $addNote,
                'transferNo' => $singleTr, 'bankName' => $singleBank, 'checkNo' => $singleChk,
                'debit' => $valLoc, 'credit' => 0, 'debitForeign' => $valFc, 'creditForeign' => 0,
                'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
            ];
            $txns[] = [
                'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'payment', 'typeLabel' => 'سند صرف',
                'account' => $fromAcct, 'counterAccount' => $toAcct,
                'statement' => $stmt, 'additionalNote' => $addNote,
                'transferNo' => $singleTr, 'bankName' => $singleBank, 'checkNo' => $singleChk,
                'debit' => 0, 'credit' => $valLoc, 'debitForeign' => 0, 'creditForeign' => $valFc,
                'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
            ];
        }
    }

    // STRICT CQRS READ-ONLY GOVERNANCE:
    // Statement and balance queries (`ر` / `ك` / `ي`) MUST remain 100% side-effect free and NEVER force-post pending, unapproved, or rejected receipts!
    // Unapproved/pending receipts enter the customer's balance ONLY when explicitly posted/approved by management (or in `auto_post` mode at upload).

    // 2b. Multi-Receipts (`receipts`)
    $multiReceipts = $loadSourceTable('receipts');
    foreach ($multiReceipts as &$v) {
        $vNo = (string)($v['voucherNo'] ?? '');
        $vId = (string)($v['id'] ?? '');
        if ($vNo !== '' && strpos($vNo, 'MV-') !== 0 && strpos($vNo, 'MV17') !== 0) {
            $v['id'] = $vNo;
        } elseif ($vId !== '' && strpos($vId, 'MV-') !== 0 && strpos($vId, 'MV17') !== 0) {
            $v['voucherNo'] = $vId;
        }
    }
    unset($v);
    foreach ($multiReceipts as $v) {
        $mrRefCheck = strtoupper(trim((string)$jsStrOr($v['voucherNo'] ?? null, $v['id'] ?? null)));
        if ($mrRefCheck !== '' && isset($seenSingleRecRefs[$mrRefCheck])) continue;
        if (!empty($v['inboundReceiptId']) && isset($seenSingleInbIds[(string)$v['inboundReceiptId']])) continue;
        $mrTrCheck = preg_replace('/\D/', '', (string)$jsStrOr($v['transferNo'] ?? null, $v['items'][0]['transferNo'] ?? null, $v['items'][0]['bankTransfers'][0]['transferNo'] ?? null));
        if (strlen($mrTrCheck) >= 6) {
            if (isset($seenSingleWaTransfers[$mrTrCheck])) continue;
            $seenSingleWaTransfers[$mrTrCheck] = true;
        }
        $costCenter = $jsStrOr($v['costCenter'] ?? null, 'بدون مركز');
        $vCurrency = $jsStrOr($v['currency'] ?? null, 'SDG');
        $time = $jsStrOr($v['time'] ?? null, $timeNow);
        $isPosted = mgIsDocumentOfficiallyPosted($v);
        $mainAcc = $resolveAccount($jsStrOr($v['toAccount'] ?? null, $v['mainAccount'] ?? null, $v['depositAccount'] ?? null, 'safe-001'), 'safe-001');
        $vNo = (string)($v['voucherNo'] ?? '');
        $vId = (string)($v['id'] ?? '');
        $refNo = ($vNo !== '' && strpos($vNo, 'MV-') !== 0) ? $vNo : (($vId !== '' && strpos($vId, 'MV-') !== 0) ? $vId : $jsStrOr($vNo, $vId));

        $rate = $parseNum($v['exchangeRate'] ?? 1);
        $effRate = $getEffectiveRate($v, $rate);
        $isBaseSDG = ($vCurrency === 'SDG');

        if (!empty($v['items']) && is_array($v['items'])) {
            foreach ($v['items'] as $item) {
                if (!is_array($item)) continue;
                $pms = (!empty($item['paymentMethods']) && is_array($item['paymentMethods'])) ? $item['paymentMethods'] : [$jsStrOr($item['paymentMethod'] ?? null, 'cash')];
                $itemAcct = $resolveAccount($jsStrOr($item['accountId'] ?? null, $item['account'] ?? null, $item['accountName'] ?? null), 'unknown');
                $itemTotal = $parseNum($item['amount'] ?? 0);

                $cashAmt = $parseNum($item['cashAmount'] ?? 0);
                $bankAmt = $parseNum($item['bankAmount'] ?? 0);
                $chequeAmt = $parseNum($item['chequeAmount'] ?? 0);

                if ($itemTotal > 0 && $cashAmt <= 0 && $bankAmt <= 0 && $chequeAmt <= 0) {
                    if (in_array('bank', $pms, true)) $bankAmt = $itemTotal;
                    elseif (in_array('cheque', $pms, true)) $chequeAmt = $itemTotal;
                    else $cashAmt = $itemTotal;
                }

                if ((in_array('cash', $pms, true) || $cashAmt > 0) && $cashAmt > 0) {
                    $amtLoc = $isBaseSDG ? $cashAmt : $cashAmt * $effRate;
                    $amtFc = $isBaseSDG ? ($cashAmt / $effRate) : $cashAmt;
                    $safeAcct = $mainAcc;
                    $baseStmt = $jsStrOr($item['cashStatement'] ?? null, $item['statement'] ?? null, $v['description'] ?? null, 'قبض نقدية');
                    $stmt = !empty($item['cashSafe']) ? ("خزينة: {$item['cashSafe']} - {$baseStmt}") : $baseStmt;

                    $txns[] = [
                        'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-receipt', 'typeLabel' => 'سند قبض مجمع',
                        'account' => $safeAcct, 'counterAccount' => $itemAcct,
                        'statement' => $jsStrOr($v['description'] ?? null, $stmt),
                        'additionalNote' => $jsStrOr($v['description'] ?? null, $stmt),
                        'debit' => $amtLoc, 'credit' => 0, 'debitForeign' => $amtFc, 'creditForeign' => 0,
                        'costCenter' => $jsStrOr($item['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                    ];
                    $txns[] = [
                        'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-receipt', 'typeLabel' => 'سند قبض مجمع',
                        'account' => $itemAcct, 'counterAccount' => $safeAcct,
                        'statement' => $stmt, 'additionalNote' => $stmt,
                        'debit' => 0, 'credit' => $amtLoc, 'debitForeign' => 0, 'creditForeign' => $amtFc,
                        'costCenter' => $jsStrOr($item['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                    ];
                }

                if ((in_array('bank', $pms, true) || $bankAmt > 0) && $bankAmt > 0) {
                    $transfers = (!empty($item['bankTransfers']) && is_array($item['bankTransfers'])) ? $item['bankTransfers'] : [[
                        'amount' => $bankAmt,
                        'bankName' => $item['bankName'] ?? '',
                        'transferNo' => $item['transferNo'] ?? '',
                        'statement' => $item['bankStatement'] ?? ''
                    ]];
                    foreach ($transfers as $bt) {
                        $amt = $parseNum($jsStrOr($bt['amount'] ?? null) ?: $bankAmt);
                        if ($amt <= 0) continue;
                        $amtLoc = $isBaseSDG ? $amt : $amt * $effRate;
                        $amtFc = $isBaseSDG ? ($amt / $effRate) : $amt;
                        $bankAcct = $mainAcc;
                        $baseStmt = $jsStrOr($bt['statement'] ?? null, $item['statement'] ?? null, $v['description'] ?? null, 'قبض تحويل بنكي');
                        $stmt = !empty($bt['bankName']) ? ("بنك: {$bt['bankName']} - {$baseStmt}") : $baseStmt;

                        $txns[] = [
                            'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-receipt', 'typeLabel' => 'سند قبض مجمع',
                            'account' => $bankAcct, 'counterAccount' => $itemAcct,
                            'statement' => $jsStrOr($v['description'] ?? null, $stmt),
                            'additionalNote' => $jsStrOr($v['description'] ?? null, $stmt),
                            'transferNo' => $bt['transferNo'] ?? '', 'bankName' => $jsStrOr($bt['bankName'] ?? null, $bt['note'] ?? null),
                            'debit' => $amtLoc, 'credit' => 0, 'debitForeign' => $amtFc, 'creditForeign' => 0,
                            'costCenter' => $jsStrOr($item['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                        ];
                        $txns[] = [
                            'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-receipt', 'typeLabel' => 'سند قبض مجمع',
                            'account' => $itemAcct, 'counterAccount' => $bankAcct,
                            'statement' => $stmt, 'additionalNote' => $stmt,
                            'transferNo' => $bt['transferNo'] ?? '', 'bankName' => $jsStrOr($bt['bankName'] ?? null, $bt['note'] ?? null),
                            'debit' => 0, 'credit' => $amtLoc, 'debitForeign' => 0, 'creditForeign' => $amtFc,
                            'costCenter' => $jsStrOr($item['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                        ];
                    }
                }

                if ((in_array('cheque', $pms, true) || $chequeAmt > 0) && $chequeAmt > 0) {
                    $cheques = (!empty($item['cheques']) && is_array($item['cheques'])) ? $item['cheques'] : [[
                        'amount' => $chequeAmt,
                        'chequeBank' => $item['chequeBank'] ?? '',
                        'chequeNo' => $jsStrOr($item['chequeNo'] ?? null, $item['checkNo'] ?? null),
                        'chequeDate' => $jsStrOr($item['chequeDate'] ?? null, $item['checkDate'] ?? null),
                        'statement' => $item['chequeStatement'] ?? ''
                    ]];
                    foreach ($cheques as $ch) {
                        $amt = $parseNum($jsStrOr($ch['amount'] ?? null) ?: $chequeAmt);
                        if ($amt <= 0) continue;
                        $amtLoc = $isBaseSDG ? $amt : $amt * $effRate;
                        $amtFc = $isBaseSDG ? ($amt / $effRate) : $amt;
                        $chequeAcct = $mainAcc;
                        $baseStmt = $jsStrOr($ch['statement'] ?? null, $item['statement'] ?? null, $v['description'] ?? null, 'قبض شيك');
                        $stmt = !empty($ch['chequeBank']) ? ("شيك بنك: {$ch['chequeBank']} - {$baseStmt}") : $baseStmt;

                        $txns[] = [
                            'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-receipt', 'typeLabel' => 'سند قبض مجمع',
                            'account' => $chequeAcct, 'counterAccount' => $itemAcct,
                            'statement' => $jsStrOr($v['description'] ?? null, $stmt),
                            'additionalNote' => $jsStrOr($v['description'] ?? null, $stmt),
                            'checkNo' => $jsStrOr($ch['chequeNo'] ?? null, $ch['checkNo'] ?? null), 'bankName' => $jsStrOr($ch['chequeBank'] ?? null, $ch['checkBank'] ?? null),
                            'debit' => $amtLoc, 'credit' => 0, 'debitForeign' => $amtFc, 'creditForeign' => 0,
                            'costCenter' => $jsStrOr($item['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                        ];
                        $txns[] = [
                            'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-receipt', 'typeLabel' => 'سند قبض مجمع',
                            'account' => $itemAcct, 'counterAccount' => $chequeAcct,
                            'statement' => $stmt, 'additionalNote' => $stmt,
                            'checkNo' => $jsStrOr($ch['chequeNo'] ?? null, $ch['checkNo'] ?? null), 'bankName' => $jsStrOr($ch['chequeBank'] ?? null, $ch['checkBank'] ?? null),
                            'debit' => 0, 'credit' => $amtLoc, 'debitForeign' => 0, 'creditForeign' => $amtFc,
                            'costCenter' => $jsStrOr($item['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                        ];
                    }
                }
            }
        } elseif (!empty($v['details']) && is_array($v['details'])) {
            foreach ($v['details'] as $det) {
                if (!is_array($det) || (empty($det['accountId']) && empty($det['account']))) continue;
                $detAmtLocal = $parseNum($jsStrOr($det['amountLocal'] ?? null, $det['amount'] ?? null));
                $detAmtForeign = $parseNum($det['amountForeign'] ?? 0);
                if ($detAmtLocal <= 0 && $detAmtForeign <= 0) continue;
                $detAcct = $resolveAccount($jsStrOr($det['accountId'] ?? null, $det['account'] ?? null));
                $detRate = $parseNum($jsStrOr($det['rate'] ?? null) ?: $effRate);
                $stmt = $jsStrOr($det['note'] ?? null, $det['statement'] ?? null, $v['statement'] ?? null, $v['description'] ?? null, 'قبض نقدية');
                $txns[] = [
                    'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'receipt', 'typeLabel' => 'سند قبض نقدية',
                    'account' => $mainAcc, 'counterAccount' => $detAcct,
                    'statement' => $stmt, 'additionalNote' => $stmt,
                    'debit' => $detAmtLocal, 'credit' => 0, 'debitForeign' => $detAmtForeign, 'creditForeign' => 0,
                    'costCenter' => $jsStrOr($det['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $detRate, 'isPosted' => $isPosted
                ];
                $txns[] = [
                    'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'receipt', 'typeLabel' => 'سند قبض نقدية',
                    'account' => $detAcct, 'counterAccount' => $mainAcc,
                    'statement' => $stmt, 'additionalNote' => $stmt,
                    'debit' => 0, 'credit' => $detAmtLocal, 'debitForeign' => 0, 'creditForeign' => $detAmtForeign,
                    'costCenter' => $jsStrOr($det['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $detRate, 'isPosted' => $isPosted
                ];
            }
        } else {
            $totalAmount = $parseNum($v['totalAmount'] ?? 0);
            $valLoc = $isBaseSDG ? $totalAmount : $totalAmount * $effRate;
            $valFc = $isBaseSDG ? ($totalAmount / $effRate) : $totalAmount;
            $txns[] = [
                'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-receipt', 'typeLabel' => 'سند قبض مجمع',
                'account' => $mainAcc, 'counterAccount' => 'حسابات فرعية متعددة',
                'statement' => $jsStrOr($v['description'] ?? null, 'قبض مجمع'),
                'additionalNote' => $jsStrOr($v['description'] ?? null, 'سند قبض مجمع'),
                'debit' => $valLoc, 'credit' => 0, 'debitForeign' => $valFc, 'creditForeign' => 0,
                'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
            ];
        }
    }

    // 2c. Multi-Payments (`payments`)
    $multiPayments = $loadSourceTable('payments');
    foreach ($multiPayments as &$v) {
        $vNo = (string)($v['voucherNo'] ?? '');
        $vId = (string)($v['id'] ?? '');
        if ($vNo !== '' && strpos($vNo, 'MV-') !== 0 && strpos($vNo, 'MV17') !== 0) {
            $v['id'] = $vNo;
        } elseif ($vId !== '' && strpos($vId, 'MV-') !== 0 && strpos($vId, 'MV17') !== 0) {
            $v['voucherNo'] = $vId;
        }
    }
    unset($v);
    foreach ($multiPayments as $v) {
        $mpRefCheck = strtoupper(trim((string)$jsStrOr($v['voucherNo'] ?? null, $v['id'] ?? null)));
        if ($mpRefCheck !== '' && isset($seenSinglePayRefs[$mpRefCheck])) continue;
        if (!empty($v['inboundReceiptId']) && isset($seenSinglePayInbIds[(string)$v['inboundReceiptId']])) continue;
        $mpTrCheck = preg_replace('/\D/', '', (string)$jsStrOr($v['transferNo'] ?? null, $v['items'][0]['transferNo'] ?? null, $v['items'][0]['bankTransfers'][0]['transferNo'] ?? null));
        if (strlen($mpTrCheck) >= 6) {
            if (isset($seenSinglePayTransfers[$mpTrCheck])) continue;
            $seenSinglePayTransfers[$mpTrCheck] = true;
        }
        $costCenter = $jsStrOr($v['costCenter'] ?? null, 'بدون مركز');
        $vCurrency = $jsStrOr($v['currency'] ?? null, 'SDG');
        $time = $jsStrOr($v['time'] ?? null, $timeNow);
        $isPosted = mgIsDocumentOfficiallyPosted($v);
        $mainAcc = $resolveAccount($jsStrOr($v['fromAccount'] ?? null, $v['mainAccount'] ?? null, $v['withdrawalAccount'] ?? null, 'safe-001'), 'safe-001');
        $vNo = (string)($v['voucherNo'] ?? '');
        $vId = (string)($v['id'] ?? '');
        $refNo = ($vNo !== '' && strpos($vNo, 'MV-') !== 0) ? $vNo : (($vId !== '' && strpos($vId, 'MV-') !== 0) ? $vId : $jsStrOr($vNo, $vId));

        $rate = $parseNum($v['exchangeRate'] ?? 1);
        $effRate = $getEffectiveRate($v, $rate);
        $isBaseSDG = ($vCurrency === 'SDG');

        if (!empty($v['items']) && is_array($v['items'])) {
            foreach ($v['items'] as $item) {
                if (!is_array($item)) continue;
                $pms = (!empty($item['paymentMethods']) && is_array($item['paymentMethods'])) ? $item['paymentMethods'] : [$jsStrOr($item['paymentMethod'] ?? null, 'cash')];
                $itemAcct = $resolveAccount($jsStrOr($item['accountId'] ?? null, $item['account'] ?? null, $item['accountName'] ?? null), 'unknown');
                $itemTotal = $parseNum($item['amount'] ?? 0);

                $cashAmt = $parseNum($item['cashAmount'] ?? 0);
                $bankAmt = $parseNum($item['bankAmount'] ?? 0);
                $chequeAmt = $parseNum($item['chequeAmount'] ?? 0);

                if ($itemTotal > 0 && $cashAmt <= 0 && $bankAmt <= 0 && $chequeAmt <= 0) {
                    if (in_array('bank', $pms, true)) $bankAmt = $itemTotal;
                    elseif (in_array('cheque', $pms, true)) $chequeAmt = $itemTotal;
                    else $cashAmt = $itemTotal;
                }

                if ((in_array('cash', $pms, true) || $cashAmt > 0) && $cashAmt > 0) {
                    $amtLoc = $isBaseSDG ? $cashAmt : $cashAmt * $effRate;
                    $amtFc = $isBaseSDG ? ($cashAmt / $effRate) : $cashAmt;
                    $safeAcct = $mainAcc;
                    $baseStmt = $jsStrOr($item['cashStatement'] ?? null, $item['statement'] ?? null, $v['description'] ?? null, 'صرف نقدية');
                    $stmt = !empty($item['cashSafe']) ? ("خزينة: {$item['cashSafe']} - {$baseStmt}") : $baseStmt;

                    $txns[] = [
                        'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-payment', 'typeLabel' => 'سند صرف مجمع',
                        'account' => $itemAcct, 'counterAccount' => $safeAcct,
                        'statement' => $stmt, 'additionalNote' => $stmt,
                        'debit' => $amtLoc, 'credit' => 0, 'debitForeign' => $amtFc, 'creditForeign' => 0,
                        'costCenter' => $jsStrOr($item['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                    ];
                    $txns[] = [
                        'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-payment', 'typeLabel' => 'سند صرف مجمع',
                        'account' => $safeAcct, 'counterAccount' => $itemAcct,
                        'statement' => $jsStrOr($v['description'] ?? null, $stmt),
                        'additionalNote' => $jsStrOr($v['description'] ?? null, $stmt),
                        'debit' => 0, 'credit' => $amtLoc, 'debitForeign' => 0, 'creditForeign' => $amtFc,
                        'costCenter' => $jsStrOr($item['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                    ];
                }

                if ((in_array('bank', $pms, true) || $bankAmt > 0) && $bankAmt > 0) {
                    $transfers = (!empty($item['bankTransfers']) && is_array($item['bankTransfers'])) ? $item['bankTransfers'] : [[
                        'amount' => $bankAmt,
                        'bankName' => $item['bankName'] ?? '',
                        'transferNo' => $item['transferNo'] ?? '',
                        'statement' => $item['bankStatement'] ?? ''
                    ]];
                    foreach ($transfers as $bt) {
                        $amt = $parseNum($jsStrOr($bt['amount'] ?? null) ?: $bankAmt);
                        if ($amt <= 0) continue;
                        $amtLoc = $isBaseSDG ? $amt : $amt * $effRate;
                        $amtFc = $isBaseSDG ? ($amt / $effRate) : $amt;
                        $bankAcct = $mainAcc;
                        $baseStmt = $jsStrOr($bt['statement'] ?? null, $item['statement'] ?? null, $v['description'] ?? null, 'صرف تحويل بنكي');
                        $stmt = !empty($bt['bankName']) ? ("بنك: {$bt['bankName']} - {$baseStmt}") : $baseStmt;

                        $txns[] = [
                            'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-payment', 'typeLabel' => 'سند صرف مجمع',
                            'account' => $itemAcct, 'counterAccount' => $bankAcct,
                            'statement' => $stmt, 'additionalNote' => $stmt,
                            'transferNo' => $bt['transferNo'] ?? '', 'bankName' => $jsStrOr($bt['bankName'] ?? null, $bt['note'] ?? null),
                            'debit' => $amtLoc, 'credit' => 0, 'debitForeign' => $amtFc, 'creditForeign' => 0,
                            'costCenter' => $jsStrOr($item['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                        ];
                        $txns[] = [
                            'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-payment', 'typeLabel' => 'سند صرف مجمع',
                            'account' => $bankAcct, 'counterAccount' => $itemAcct,
                            'statement' => $jsStrOr($v['description'] ?? null, $stmt),
                            'additionalNote' => $jsStrOr($v['description'] ?? null, $stmt),
                            'transferNo' => $bt['transferNo'] ?? '', 'bankName' => $jsStrOr($bt['bankName'] ?? null, $bt['note'] ?? null),
                            'debit' => 0, 'credit' => $amtLoc, 'debitForeign' => 0, 'creditForeign' => $amtFc,
                            'costCenter' => $jsStrOr($item['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                        ];
                    }
                }

                if ((in_array('cheque', $pms, true) || $chequeAmt > 0) && $chequeAmt > 0) {
                    $cheques = (!empty($item['cheques']) && is_array($item['cheques'])) ? $item['cheques'] : [[
                        'amount' => $chequeAmt,
                        'chequeBank' => $item['chequeBank'] ?? '',
                        'chequeNo' => $jsStrOr($item['chequeNo'] ?? null, $item['checkNo'] ?? null),
                        'chequeDate' => $jsStrOr($item['chequeDate'] ?? null, $item['checkDate'] ?? null),
                        'statement' => $item['chequeStatement'] ?? ''
                    ]];
                    foreach ($cheques as $ch) {
                        $amt = $parseNum($jsStrOr($ch['amount'] ?? null) ?: $chequeAmt);
                        if ($amt <= 0) continue;
                        $amtLoc = $isBaseSDG ? $amt : $amt * $effRate;
                        $amtFc = $isBaseSDG ? ($amt / $effRate) : $amt;
                        $chequeAcct = $mainAcc;
                        $baseStmt = $jsStrOr($ch['statement'] ?? null, $item['statement'] ?? null, $v['description'] ?? null, 'صرف شيك');
                        $stmt = !empty($ch['chequeBank']) ? ("شيك بنك: {$ch['chequeBank']} - {$baseStmt}") : $baseStmt;

                        $txns[] = [
                            'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-payment', 'typeLabel' => 'سند صرف مجمع',
                            'account' => $itemAcct, 'counterAccount' => $chequeAcct,
                            'statement' => $stmt, 'additionalNote' => $stmt,
                            'checkNo' => $jsStrOr($ch['chequeNo'] ?? null, $ch['checkNo'] ?? null), 'bankName' => $jsStrOr($ch['chequeBank'] ?? null, $ch['checkBank'] ?? null),
                            'debit' => $amtLoc, 'credit' => 0, 'debitForeign' => $amtFc, 'creditForeign' => 0,
                            'costCenter' => $jsStrOr($item['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                        ];
                        $txns[] = [
                            'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-payment', 'typeLabel' => 'سند صرف مجمع',
                            'account' => $chequeAcct, 'counterAccount' => $itemAcct,
                            'statement' => $jsStrOr($v['description'] ?? null, $stmt),
                            'additionalNote' => $jsStrOr($v['description'] ?? null, $stmt),
                            'checkNo' => $jsStrOr($ch['chequeNo'] ?? null, $ch['checkNo'] ?? null), 'bankName' => $jsStrOr($ch['chequeBank'] ?? null, $ch['checkBank'] ?? null),
                            'debit' => 0, 'credit' => $amtLoc, 'debitForeign' => 0, 'creditForeign' => $amtFc,
                            'costCenter' => $jsStrOr($item['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                        ];
                    }
                }
            }
        } elseif (!empty($v['details']) && is_array($v['details'])) {
            foreach ($v['details'] as $det) {
                if (!is_array($det) || (empty($det['accountId']) && empty($det['account']))) continue;
                $detAmtLocal = $parseNum($jsStrOr($det['amountLocal'] ?? null, $det['amount'] ?? null));
                $detAmtForeign = $parseNum($det['amountForeign'] ?? 0);
                if ($detAmtLocal <= 0 && $detAmtForeign <= 0) continue;
                $detAcct = $resolveAccount($jsStrOr($det['accountId'] ?? null, $det['account'] ?? null));
                $detRate = $parseNum($jsStrOr($det['rate'] ?? null) ?: $effRate);
                $stmt = $jsStrOr($det['note'] ?? null, $det['statement'] ?? null, $v['statement'] ?? null, $v['description'] ?? null, 'صرف نقدية');
                $txns[] = [
                    'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'payment', 'typeLabel' => 'سند صرف نقدية',
                    'account' => $detAcct, 'counterAccount' => $mainAcc,
                    'statement' => $stmt, 'additionalNote' => $stmt,
                    'debit' => $detAmtLocal, 'credit' => 0, 'debitForeign' => $detAmtForeign, 'creditForeign' => 0,
                    'costCenter' => $jsStrOr($det['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $detRate, 'isPosted' => $isPosted
                ];
                $txns[] = [
                    'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'payment', 'typeLabel' => 'سند صرف نقدية',
                    'account' => $mainAcc, 'counterAccount' => $detAcct,
                    'statement' => $stmt, 'additionalNote' => $stmt,
                    'debit' => 0, 'credit' => $detAmtLocal, 'debitForeign' => 0, 'creditForeign' => $detAmtForeign,
                    'costCenter' => $jsStrOr($det['costCenter'] ?? null, $costCenter), 'currency' => $vCurrency, 'exchangeRate' => $detRate, 'isPosted' => $isPosted
                ];
            }
        } else {
            $totalAmount = $parseNum($v['totalAmount'] ?? 0);
            $valLoc = $isBaseSDG ? $totalAmount : $totalAmount * $effRate;
            $valFc = $isBaseSDG ? ($totalAmount / $effRate) : $totalAmount;
            $txns[] = [
                'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => 'multi-payment', 'typeLabel' => 'سند صرف مجمع',
                'account' => $mainAcc, 'counterAccount' => 'حسابات فرعية متعددة',
                'statement' => $jsStrOr($v['description'] ?? null, 'صرف مجمع'),
                'additionalNote' => $jsStrOr($v['description'] ?? null, 'سند صرف مجمع'),
                'debit' => 0, 'credit' => $valLoc, 'debitForeign' => 0, 'creditForeign' => $valFc,
                'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
            ];
        }
    }

    // 3. Journal Vouchers (`journal_vouchers`)
    $jvs = $loadSourceTable('journal_vouchers');
    foreach ($jvs as $v) {
        if (empty($v['lines']) || !is_array($v['lines'])) continue;
        $time = $jsStrOr($v['time'] ?? null, $timeNow);
        $isPosted = mgIsDocumentOfficiallyPosted($v);
        foreach ($v['lines'] as $line) {
            if (!is_array($line)) continue;
            $costCenter = $jsStrOr($line['costCenter'] ?? null, $v['costCenter'] ?? null, 'بدون مركز');
            $vCurrency = $jsStrOr($line['currency'] ?? null, $v['currency'] ?? null, 'SDG');
            $rate = $parseNum($line['rate'] ?? 1);
            $effRate = $getEffectiveRate($v, $rate);
            $isBaseSDG = ($vCurrency === 'SDG');
            $deb = $parseNum($line['debit'] ?? 0);
            $cred = $parseNum($line['credit'] ?? 0);
            $debLoc = $isBaseSDG ? $deb : $deb * $effRate;
            $debFc = $isBaseSDG ? ($deb / $effRate) : $deb;
            $credLoc = $isBaseSDG ? $cred : $cred * $effRate;
            $credFc = $isBaseSDG ? ($cred / $effRate) : $cred;
            $txns[] = [
                'date' => $v['date'] ?? '', 'time' => $time, 'ref' => $v['id'] ?? '', 'type' => 'jv', 'typeLabel' => 'قيد يومي',
                'account' => $line['account'] ?? '', 'counterAccount' => '-',
                'statement' => 'قيد يومي #' . $jsStrOr($v['voucherNo'] ?? null, $v['id'] ?? null, 'بدون_رقم'),
                'additionalNote' => $jsStrOr($v['statement'] ?? null, $line['note'] ?? null, 'قيد يومي'),
                'debit' => $debLoc, 'credit' => $credLoc, 'debitForeign' => $debFc, 'creditForeign' => $credFc,
                'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
            ];
        }
    }

    // 4. Sales Invoices (`sales_invoices`)
    $sales = $loadSourceTable('sales_invoices');
    foreach ($sales as $inv) {
        if (!empty($inv['isGDN'])) continue;
        $total = $parseNum($jsStrOr($inv['totalAmount'] ?? null, $inv['total'] ?? null, $inv['grandTotal'] ?? null));
        $subtotal = 0.0;
        $itemParts = [];
        if (!empty($inv['items']) && is_array($inv['items'])) {
            foreach ($inv['items'] as $it) {
                $itTot = $parseNum($it['total'] ?? 0);
                $iQty = $parseNum($it['quantity'] ?? $it['qty'] ?? 0);
                $iPrice = $parseNum($it['price'] ?? $it['unitPrice'] ?? 0);
                if ($itTot == 0) $itTot = $iQty * $iPrice;
                $subtotal += $itTot;
                if ($includeInvoiceItems && $iQty > 0) {
                    $iName = trim((string)($it['itemName'] ?? $it['name'] ?? 'صنف'));
                    $itemParts[] = "{$iName} ({$iQty} × " . number_format($iPrice) . ")";
                }
            }
        } else {
            $subtotal = $total - $parseNum($inv['laborCost'] ?? 0) - $parseNum($inv['transportCost'] ?? 0) - $parseNum($inv['additions'] ?? 0) - $parseNum($jsStrOr($inv['taxAmt'] ?? null, $inv['vatAmount'] ?? null)) + $parseNum($jsStrOr($inv['discountAmt'] ?? null, $inv['discountAmount'] ?? null));
        }
        $tax = $parseNum($jsStrOr($inv['taxAmt'] ?? null, $inv['vatAmount'] ?? null));
        $discount = $parseNum($jsStrOr($inv['discountAmt'] ?? null, $inv['discountAmount'] ?? null));
        $additions = $parseNum($inv['additions'] ?? 0) + $parseNum($inv['laborCost'] ?? 0) + $parseNum($inv['transportCost'] ?? 0);
        if ($total == 0 && $subtotal > 0) {
            $total = $subtotal + $additions + $tax - $discount;
        }
        if (!$total) continue;
        $costCenter = $jsStrOr($inv['costCenter'] ?? null, 'بدون مركز');
        $vCurrency = $jsStrOr($inv['currency'] ?? null, 'SDG');
        $time = $jsStrOr($inv['time'] ?? null, $timeNow);
        $refNo = $jsStrOr($inv['invoiceNo'] ?? null, $inv['id'] ?? null);
        $customerAcct = $jsStrOr($inv['customerId'] ?? null, $inv['customer'] ?? null);
        $isPosted = mgIsDocumentOfficiallyPosted($inv);
        $rate = $parseNum($inv['exchangeRate'] ?? 1);
        $effRate = $getEffectiveRate($inv, $rate);
        $isBaseSDG = ($vCurrency === 'SDG');
        $isReturn = (($inv['type'] ?? '') === 'return' || !empty($inv['isReturn']));

        $totalLoc = $isBaseSDG ? $total : $total * $effRate;
        $totalFc = $isBaseSDG ? ($total / $effRate) : $total;
        $itemsDesc = !empty($itemParts) ? ('الأصناف: ' . implode(' + ', array_slice($itemParts, 0, 6))) : '';

        $txns[] = [
            'date' => $inv['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => $isReturn ? 'sales-return' : 'invoice', 'typeLabel' => $isReturn ? 'مرتجع مبيعات' : 'مبيعات',
            'account' => $customerAcct, 'counterAccount' => 'revenue-sales',
            'statement' => ($isReturn ? 'مرتجع مبيعات #' : 'فاتورة مبيعات #') . $refNo,
            'additionalNote' => ($isReturn ? 'مردودات مبيعات — ' : 'مبيعات آجلة — ') . $jsStrOr($inv['customerName'] ?? null, $inv['customer'] ?? null),
            'itemsDesc' => $itemsDesc,
            'debit' => $isReturn ? 0 : $totalLoc, 'credit' => $isReturn ? $totalLoc : 0,
            'debitForeign' => $isReturn ? 0 : $totalFc, 'creditForeign' => $isReturn ? $totalFc : 0,
            'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
        ];

        $pm = $inv['paymentMethod'] ?? '';
        if ($pm === 'hybrid' || $pm === 'multipay') {
            $cash = $parseNum($inv['cashAmount'] ?? 0);
            if ($cash > 0) {
                $cashLoc = $isBaseSDG ? $cash : $cash * $effRate;
                $cashFc = $isBaseSDG ? ($cash / $effRate) : $cash;
                $paymentAcct = $jsStrOr($inv['paymentAccountId'] ?? null, 'safe-001');
                $debCash = $isReturn ? 0 : $cashLoc;
                $credCash = $isReturn ? $cashLoc : 0;
                $debCashFc = $isReturn ? 0 : $cashFc;
                $credCashFc = $isReturn ? $cashFc : 0;
                $txns[] = [
                    'date' => $inv['date'] ?? '', 'time' => $time, 'ref' => $refNo . '-PAID', 'type' => $isReturn ? 'payment' : 'receipt', 'typeLabel' => $isReturn ? 'سداد مرتجع' : 'سداد فاتورة',
                    'account' => $customerAcct, 'counterAccount' => $paymentAcct,
                    'statement' => $isReturn ? 'سداد نقدي لمرتجع' : 'استلام نقدية (نقداً)',
                    'additionalNote' => $isReturn ? 'صرف نقدي للمرتجع' : 'سداد نقدي مع الفاتورة',
                    'debit' => $credCash, 'credit' => $debCash, 'debitForeign' => $credCashFc, 'creditForeign' => $debCashFc,
                    'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                ];
            }
            if (!empty($inv['bankTransfers']) && is_array($inv['bankTransfers'])) {
                foreach ($inv['bankTransfers'] as $idx => $bt) {
                    $amt = $parseNum($bt['amount'] ?? 0);
                    if ($amt > 0) {
                        $amtLocBt = $isBaseSDG ? $amt : $amt * $effRate;
                        $amtFcBt = $isBaseSDG ? ($amt / $effRate) : $amt;
                        $bankAcct = $jsStrOr($bt['bankAccountId'] ?? null, 'bank-001');
                        $debBt = $isReturn ? 0 : $amtLocBt;
                        $credBt = $isReturn ? $amtLocBt : 0;
                        $debBtFc = $isReturn ? 0 : $amtFcBt;
                        $credBtFc = $isReturn ? $amtFcBt : 0;
                        $txns[] = [
                            'date' => $inv['date'] ?? '', 'time' => $time, 'ref' => $refNo . '-BT' . ($idx + 1), 'type' => $isReturn ? 'payment' : 'receipt', 'typeLabel' => $isReturn ? 'سداد مرتجع' : 'سداد فاتورة',
                            'account' => $customerAcct, 'counterAccount' => $bankAcct,
                            'statement' => 'تحويل بنكي مرجع #' . ($bt['reference'] ?? ''),
                            'additionalNote' => $isReturn ? 'إرجاع تحويل بنكي' : 'سداد تحويل بنكي مع الفاتورة',
                            'transferNo' => $jsStrOr($bt['reference'] ?? null, $bt['transferNo'] ?? null), 'bankName' => $jsStrOr($bt['bankName'] ?? null, 'البنك'),
                            'debit' => $credBt, 'credit' => $debBt, 'debitForeign' => $credBtFc, 'creditForeign' => $debBtFc,
                            'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                        ];
                    }
                }
            }
            if (!empty($inv['cheques']) && is_array($inv['cheques'])) {
                foreach ($inv['cheques'] as $idx => $ch) {
                    $amt = $parseNum($ch['amount'] ?? 0);
                    if ($amt > 0) {
                        $amtLocCh = $isBaseSDG ? $amt : $amt * $effRate;
                        $amtFcCh = $isBaseSDG ? ($amt / $effRate) : $amt;
                        $debCh = $isReturn ? 0 : $amtLocCh;
                        $credCh = $isReturn ? $amtLocCh : 0;
                        $debChFc = $isReturn ? 0 : $amtFcCh;
                        $credChFc = $isReturn ? $amtFcCh : 0;
                        $txns[] = [
                            'date' => $inv['date'] ?? '', 'time' => $time, 'ref' => $refNo . '-CH' . ($idx + 1), 'type' => $isReturn ? 'payment' : 'receipt', 'typeLabel' => $isReturn ? 'سداد مرتجع' : 'سداد فاتورة',
                            'account' => $customerAcct, 'counterAccount' => 'cheques-receivable',
                            'statement' => 'شيك رقم #' . ($ch['chequeNo'] ?? '') . ' استحقاق ' . ($ch['dueDate'] ?? ''),
                            'additionalNote' => $isReturn ? 'إرجاع شيك' : 'سداد شيك مع الفاتورة',
                            'debit' => $credCh, 'credit' => $debCh, 'debitForeign' => $credChFc, 'creditForeign' => $debChFc,
                            'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                        ];
                    }
                }
            }
        } elseif ($pm !== 'credit') {
            $pms = (!empty($inv['paymentMethods']) && is_array($inv['paymentMethods'])) ? $inv['paymentMethods'] : [$pm];
            $cashAmt = $parseNum($inv['cashAmount'] ?? 0);
            $bankAmt = 0.0;
            if (!empty($inv['bankTransfers']) && is_array($inv['bankTransfers'])) {
                foreach ($inv['bankTransfers'] as $b) $bankAmt += $parseNum($b['amount'] ?? 0);
            } else {
                $bankAmt = $parseNum($inv['bankAmount'] ?? 0);
            }
            $chequeAmt = 0.0;
            if (!empty($inv['cheques']) && is_array($inv['cheques'])) {
                foreach ($inv['cheques'] as $c) $chequeAmt += $parseNum($c['amount'] ?? 0);
            } else {
                $chequeAmt = $parseNum($inv['chequeAmount'] ?? 0);
            }
            $totalForFallback = $totalFc;
            if ($totalForFallback > 0 && $cashAmt <= 0 && $bankAmt <= 0 && $chequeAmt <= 0) {
                if (in_array('bank', $pms, true)) $bankAmt = $totalForFallback;
                elseif (in_array('cheque', $pms, true)) $chequeAmt = $totalForFallback;
                else $cashAmt = $totalForFallback;
            }
            if ($cashAmt > 0) {
                $cLoc = $isBaseSDG ? $cashAmt : $cashAmt * $effRate;
                $cFc = $isBaseSDG ? ($cashAmt / $effRate) : $cashAmt;
                $paymentAcct = $jsStrOr($inv['paymentAccountId'] ?? null, 'safe-001');
                $stmt = $isReturn ? 'سداد مرتجع نقدي' : 'استلام نقدية';
                $addNote = $isReturn ? "صرف مبالغ المرتجع" : "سداد نقدي مبيعات ({$refNo})";
                $txns[] = [
                    'date' => $inv['date'] ?? '', 'time' => $time, 'ref' => $refNo . '-SAL-PAID-C', 'type' => $isReturn ? 'payment' : 'receipt', 'typeLabel' => $isReturn ? 'سداد مرتجع' : 'سداد فاتورة',
                    'account' => $customerAcct, 'counterAccount' => $paymentAcct,
                    'statement' => $stmt, 'additionalNote' => $addNote,
                    'debit' => $isReturn ? $cLoc : 0, 'credit' => $isReturn ? 0 : $cLoc,
                    'debitForeign' => $isReturn ? $cFc : 0, 'creditForeign' => $isReturn ? 0 : $cFc,
                    'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                ];
            }
            if ($bankAmt > 0 && !empty($inv['bankTransfers']) && is_array($inv['bankTransfers'])) {
                foreach ($inv['bankTransfers'] as $idx => $bt) {
                    $btFc = $parseNum($bt['amount'] ?? 0);
                    if ($btFc <= 0) continue;
                    $btLoc = $isBaseSDG ? $btFc : $btFc * $effRate;
                    $stmt = $isReturn ? 'سداد مرتجع تحويل بنكي' : 'استلام تحويل بنكي';
                    $addNote = "سداد تحويلة مبيعات ({$refNo})";
                    $trNum = $jsStrOr($bt['reference'] ?? null, $bt['transferNo'] ?? null);
                    $txns[] = [
                        'date' => $inv['date'] ?? '', 'time' => $time, 'ref' => $refNo . '-SAL-PAID-B' . $idx, 'type' => $isReturn ? 'payment' : 'receipt', 'typeLabel' => $isReturn ? 'سداد مرتجع' : 'سداد فاتورة',
                        'account' => $customerAcct, 'counterAccount' => $jsStrOr($bt['bankAccountId'] ?? null, 'bank-001'),
                        'statement' => $stmt, 'additionalNote' => $addNote, 'transferNo' => $trNum,
                        'debit' => $isReturn ? $btLoc : 0, 'credit' => $isReturn ? 0 : $btLoc,
                        'debitForeign' => $isReturn ? $btFc : 0, 'creditForeign' => $isReturn ? 0 : $btFc,
                        'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                    ];
                }
            }
            if ($chequeAmt > 0 && !empty($inv['cheques']) && is_array($inv['cheques'])) {
                foreach ($inv['cheques'] as $idx => $ch) {
                    $chFc = $parseNum($ch['amount'] ?? 0);
                    if ($chFc <= 0) continue;
                    $chLoc = $isBaseSDG ? $chFc : $chFc * $effRate;
                    $stmt = $isReturn ? 'سداد مرتجع شيك' : 'استلام شيك';
                    $addNote = "سداد شيك مبيعات ({$refNo})";
                    $txns[] = [
                        'date' => $inv['date'] ?? '', 'time' => $time, 'ref' => $refNo . '-SAL-PAID-Q' . $idx, 'type' => $isReturn ? 'payment' : 'receipt', 'typeLabel' => $isReturn ? 'سداد مرتجع' : 'سداد فاتورة',
                        'account' => $customerAcct, 'counterAccount' => $jsStrOr($ch['bankAccountId'] ?? null, 'cheques-receivable'),
                        'statement' => $stmt, 'additionalNote' => $addNote,
                        'debit' => $isReturn ? $chLoc : 0, 'credit' => $isReturn ? 0 : $chLoc,
                        'debitForeign' => $isReturn ? $chFc : 0, 'creditForeign' => $isReturn ? 0 : $chFc,
                        'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                    ];
                }
            }
        }
    }

    // 5. Purchase Invoices (`purchase_invoices`)
    $purchases = $loadSourceTable('purchase_invoices');
    foreach ($purchases as $inv) {
        if (!empty($inv['isGRN']) || !empty($inv['isAdjustment'])) continue;
        $total = $parseNum($jsStrOr($inv['totalAmount'] ?? null, $inv['total'] ?? null, $inv['grandTotal'] ?? null));
        $subtotal = 0.0;
        $itemParts = [];
        if (!empty($inv['items']) && is_array($inv['items'])) {
            foreach ($inv['items'] as $it) {
                $itTot = $parseNum($it['total'] ?? 0);
                $iQty = $parseNum($it['quantity'] ?? $it['qty'] ?? 0);
                $iPrice = $parseNum($it['price'] ?? $it['unitPrice'] ?? 0);
                if ($itTot == 0) $itTot = $iQty * $iPrice;
                $subtotal += $itTot;
                if ($includeInvoiceItems && $iQty > 0) {
                    $iName = trim((string)($it['itemName'] ?? $it['name'] ?? 'صنف'));
                    $itemParts[] = "{$iName} ({$iQty} × " . number_format($iPrice) . ")";
                }
            }
        } else {
            $subtotal = $total - $parseNum($inv['laborCost'] ?? 0) - $parseNum($inv['transportCost'] ?? 0) - $parseNum($inv['additions'] ?? 0) - $parseNum($jsStrOr($inv['taxAmt'] ?? null, $inv['vatAmount'] ?? null)) + $parseNum($jsStrOr($inv['discountAmt'] ?? null, $inv['discountAmount'] ?? null));
        }
        $tax = $parseNum($jsStrOr($inv['taxAmt'] ?? null, $inv['vatAmount'] ?? null));
        $discount = $parseNum($jsStrOr($inv['discountAmt'] ?? null, $inv['discountAmount'] ?? null));
        $additions = $parseNum($inv['additions'] ?? 0) + $parseNum($inv['laborCost'] ?? 0) + $parseNum($inv['transportCost'] ?? 0);
        if ($total == 0 && $subtotal > 0) {
            $total = $subtotal + $additions + $tax - $discount;
        }
        if (!$total) continue;
        $costCenter = $jsStrOr($inv['costCenter'] ?? null, 'بدون مركز');
        $vCurrency = $jsStrOr($inv['currency'] ?? null, 'SDG');
        $time = $jsStrOr($inv['time'] ?? null, $timeNow);
        $refNo = $jsStrOr($inv['invoiceNo'] ?? null, $inv['id'] ?? null);
        $supplierAcct = $resolveAccount($jsStrOr($inv['supplierId'] ?? null, $inv['supplier'] ?? null, $inv['customer'] ?? null, 'supp-001'));
        $isPosted = mgIsDocumentOfficiallyPosted($inv);
        $rate = $parseNum($inv['exchangeRate'] ?? 1);
        $effRate = $getEffectiveRate($inv, $rate);
        $isBaseSDG = ($vCurrency === 'SDG');
        $isReturn = (($inv['type'] ?? '') === 'return' || !empty($inv['isReturn']));

        $totalLoc = $isBaseSDG ? $total : $total * $effRate;
        $totalFc = $isBaseSDG ? ($total / $effRate) : $total;
        $itemsDesc = !empty($itemParts) ? ('الأصناف: ' . implode(' + ', array_slice($itemParts, 0, 6))) : '';

        $txns[] = [
            'date' => $inv['date'] ?? '', 'time' => $time, 'ref' => $refNo, 'type' => $isReturn ? 'purchase-return' : 'purchase', 'typeLabel' => $isReturn ? 'مرتجع مشتريات' : 'مشتريات',
            'account' => $supplierAcct, 'counterAccount' => 'exp-purchases',
            'statement' => ($isReturn ? 'مرتجع مشتريات #' : 'فاتورة مشتريات #') . $refNo,
            'additionalNote' => $isReturn ? "مسترد مورد (مرتجع مشتريات {$refNo})" : "مستحقات مورد (مشتريات {$refNo})",
            'itemsDesc' => $itemsDesc,
            'debit' => $isReturn ? $totalLoc : 0, 'credit' => $isReturn ? 0 : $totalLoc,
            'debitForeign' => $isReturn ? $totalFc : 0, 'creditForeign' => $isReturn ? 0 : $totalFc,
            'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
        ];

        $pm = $inv['paymentMethod'] ?? '';
        if ($pm !== 'credit') {
            $pms = (!empty($inv['paymentMethods']) && is_array($inv['paymentMethods'])) ? $inv['paymentMethods'] : [$pm];
            $cashAmt = $parseNum($inv['cashAmount'] ?? 0);
            $bankAmt = 0.0;
            if (!empty($inv['bankTransfers']) && is_array($inv['bankTransfers'])) {
                foreach ($inv['bankTransfers'] as $b) $bankAmt += $parseNum($b['amount'] ?? 0);
            } else {
                $bankAmt = $parseNum($inv['bankAmount'] ?? 0);
            }
            $chequeAmt = 0.0;
            if (!empty($inv['cheques']) && is_array($inv['cheques'])) {
                foreach ($inv['cheques'] as $c) $chequeAmt += $parseNum($c['amount'] ?? 0);
            } else {
                $chequeAmt = $parseNum($inv['chequeAmount'] ?? 0);
            }
            $totalForFallback = $totalFc;
            if ($totalForFallback > 0 && $cashAmt <= 0 && $bankAmt <= 0 && $chequeAmt <= 0) {
                if (in_array('bank', $pms, true)) $bankAmt = $totalForFallback;
                elseif (in_array('cheque', $pms, true)) $chequeAmt = $totalForFallback;
                else $cashAmt = $totalForFallback;
            }
            if ($cashAmt > 0) {
                $cLoc = $isBaseSDG ? $cashAmt : $cashAmt * $effRate;
                $cFc = $isBaseSDG ? ($cashAmt / $effRate) : $cashAmt;
                $paymentAcct = $jsStrOr($inv['paymentAccountId'] ?? null, 'safe-001');
                $stmt = $isReturn ? 'استرداد نقدية' : 'صرف نقدية';
                $addNote = $isReturn ? "استرداد نقدي مع مرتجع الفاتورة" : "سداد نقدي مشتريات ({$refNo})";
                $txns[] = [
                    'date' => $inv['date'] ?? '', 'time' => $time, 'ref' => $refNo . '-PUR-PAID-C', 'type' => $isReturn ? 'receipt' : 'payment', 'typeLabel' => $isReturn ? 'استرداد مشتريات' : 'سداد مشتريات',
                    'account' => $supplierAcct, 'counterAccount' => $paymentAcct,
                    'statement' => $stmt, 'additionalNote' => $addNote,
                    'debit' => $isReturn ? 0 : $cLoc, 'credit' => $isReturn ? $cLoc : 0,
                    'debitForeign' => $isReturn ? 0 : $cFc, 'creditForeign' => $isReturn ? $cFc : 0,
                    'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                ];
            }
            if ($bankAmt > 0 && !empty($inv['bankTransfers']) && is_array($inv['bankTransfers'])) {
                foreach ($inv['bankTransfers'] as $idx => $bt) {
                    $btFc = $parseNum($bt['amount'] ?? 0);
                    if ($btFc <= 0) continue;
                    $btLoc = $isBaseSDG ? $btFc : $btFc * $effRate;
                    $stmt = $isReturn ? 'استرداد تحويل بنكي' : 'صرف تحويل بنكي';
                    $addNote = "سداد تحويلة مشتريات ({$refNo})";
                    $trNum = $jsStrOr($bt['reference'] ?? null, $bt['transferNo'] ?? null);
                    $txns[] = [
                        'date' => $inv['date'] ?? '', 'time' => $time, 'ref' => $refNo . '-PUR-PAID-B' . $idx, 'type' => $isReturn ? 'receipt' : 'payment', 'typeLabel' => $isReturn ? 'استرداد مشتريات' : 'سداد مشتريات',
                        'account' => $supplierAcct, 'counterAccount' => $jsStrOr($bt['bankAccountId'] ?? null, 'bank-001'),
                        'statement' => $stmt, 'additionalNote' => $addNote, 'transferNo' => $trNum,
                        'debit' => $isReturn ? 0 : $btLoc, 'credit' => $isReturn ? $btLoc : 0,
                        'debitForeign' => $isReturn ? 0 : $btFc, 'creditForeign' => $isReturn ? $btFc : 0,
                        'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                    ];
                }
            }
            if ($chequeAmt > 0 && !empty($inv['cheques']) && is_array($inv['cheques'])) {
                foreach ($inv['cheques'] as $idx => $ch) {
                    $chFc = $parseNum($ch['amount'] ?? 0);
                    if ($chFc <= 0) continue;
                    $chLoc = $isBaseSDG ? $chFc : $chFc * $effRate;
                    $stmt = $isReturn ? 'استرداد شيك' : 'صرف شيك';
                    $addNote = "سداد شيك مشتريات ({$refNo})";
                    $txns[] = [
                        'date' => $inv['date'] ?? '', 'time' => $time, 'ref' => $refNo . '-PUR-PAID-Q' . $idx, 'type' => $isReturn ? 'receipt' : 'payment', 'typeLabel' => $isReturn ? 'استرداد مشتريات' : 'سداد مشتريات',
                        'account' => $supplierAcct, 'counterAccount' => $jsStrOr($ch['bankAccountId'] ?? null, 'cheques-payable'),
                        'statement' => $stmt, 'additionalNote' => $addNote,
                        'debit' => $isReturn ? 0 : $chLoc, 'credit' => $isReturn ? $chLoc : 0,
                        'debitForeign' => $isReturn ? 0 : $chFc, 'creditForeign' => $isReturn ? $chFc : 0,
                        'costCenter' => $costCenter, 'currency' => $vCurrency, 'exchangeRate' => $effRate, 'isPosted' => $isPosted
                    ];
                }
            }
        }
    }

    // Recalibrate true exchange rate if both debit/credit exist in local and foreign (`js/app.js` lines 7030-7042)
    foreach ($txns as &$t) {
        $d = (float)($t['debit'] ?? 0);
        $c = (float)($t['credit'] ?? 0);
        $df = (float)($t['debitForeign'] ?? 0);
        $cf = (float)($t['creditForeign'] ?? 0);
        $loc = $d > 0 ? $d : $c;
        $forgn = $df > 0 ? $df : $cf;
        if ($loc > 0 && $forgn > 0) {
            $t['exchangeRate'] = $loc / $forgn;
        }
    }
    unset($t);

    // Filter by account (`js/general-ledger.js` lines 1520-1539)
    $selectedAccName = $getAccountName($accVal);
    $filtered = [];
    $seqIdx = 0;
    foreach ($txns as $t) {
        if (empty($t['isPosted'])) {
            continue;
        }
        $tAcc = trim((string)($t['account'] ?? ''));
        $cleanTAcc = preg_replace('/^(cust|supp|bank|safe|exp)-/i', '', $tAcc);
        $matched = false;
        if ($tAcc === $accVal || $tAcc === $cleanId || $cleanTAcc === $cleanId) {
            $matched = true;
        } elseif ($selectedAccName !== '' && $selectedAccName !== $accVal) {
            $tAccName = $getAccountName($tAcc);
            if (($tAccName !== '' && $tAccName === $selectedAccName) || $tAcc === $selectedAccName) {
                $matched = true;
            }
        }
        if ($matched) {
            $t['_seq'] = $seqIdx++;
            $filtered[] = $t;
        }
    }

    // Parse 24h time for chronological sort (`js/general-ledger.js` lines 1605-1616)
    $parseTimeTo24h = function($timeStr) {
        if (!$timeStr) return '00:00:00';
        $timeStr = trim((string)$timeStr);
        $isPM = (bool)preg_match('/pm|مساء/iu', $timeStr);
        $isAM = (bool)preg_match('/am|صباحا|صباحاً/iu', $timeStr);
        $clean = preg_replace('/[^0-9:]/', '', $timeStr);
        $parts = explode(':', $clean);
        $h = isset($parts[0]) ? (int)$parts[0] : 0;
        $m = isset($parts[1]) ? (int)$parts[1] : 0;
        $s = isset($parts[2]) ? (int)$parts[2] : 0;
        if ($isPM && $h < 12) $h += 12;
        if ($isAM && $h === 12) $h = 0;
        return str_pad((string)$h, 2, '0', STR_PAD_LEFT) . ':' . str_pad((string)$m, 2, '0', STR_PAD_LEFT) . ':' . str_pad((string)$s, 2, '0', STR_PAD_LEFT);
    };

    // Sort movements chronologically matching `js/general-ledger.js` (lines 1744-1752)
    usort($filtered, function($a, $b) use ($parseTimeTo24h) {
        $da = ($a['date'] ?? '') . ' ' . $parseTimeTo24h($a['time'] ?? '');
        $db = ($b['date'] ?? '') . ' ' . $parseTimeTo24h($b['time'] ?? '');
        $cmp = strcmp($da, $db);
        if ($cmp === 0) {
            $cmp = strnatcasecmp((string)($a['ref'] ?? ''), (string)($b['ref'] ?? ''));
        }
        if ($cmp === 0) {
            $cmp = ($a['_seq'] ?? 0) <=> ($b['_seq'] ?? 0);
        }
        return $cmp;
    });

    // Canonical Dual-Currency Opening Balance Resolver (handles BOTH v2 SDG-base & legacy v1 records)
    $entCurUp = strtoupper(trim((string)($entityCurrency ?: 'SDG'))) ?: 'SDG';
    $isForeignEnt = ($entCurUp !== 'SDG' && $entCurUp !== 'ج.س');
    $savedAccRate = $parseNum($entityObj['exchangeRate'] ?? $entityObj['exRate'] ?? $entityObj['rate'] ?? 0);
    $entityExRate = !$isForeignEnt ? ($systemUsdRate > 1 ? $systemUsdRate : 1.0) : ($savedAccRate > 1 ? $savedAccRate : ($systemUsdRate > 1 ? $systemUsdRate : 1.0));

    $isV2Wa = ((int)($entityObj['_openingBaseVersion'] ?? 0) >= 2) || array_key_exists('openingDebitFc', $entityObj) || array_key_exists('openingCreditFc', $entityObj);
    $opDebit = $parseNum($entityObj['openingDebit'] ?? 0);
    $opCredit = $parseNum($entityObj['openingCredit'] ?? 0);
    $hasRawOpWa = (isset($entityObj['openingBalance']) && $entityObj['openingBalance'] !== '') || (isset($entityObj['opening_balance']) && $entityObj['opening_balance'] !== '');
    $rawOpBal = (isset($entityObj['openingBalance']) && $entityObj['openingBalance'] !== '')
        ? $parseNum($entityObj['openingBalance'])
        : ((isset($entityObj['opening_balance']) && $entityObj['opening_balance'] !== '') ? $parseNum($entityObj['opening_balance']) : 0.0);
    $defaultBType = $isCustomer ? 'debit' : 'credit';
    $bType = strtolower((string)($entityObj['balance_type'] ?? $entityObj['balanceType'] ?? $defaultBType));
    $isCreditNatWa = ($bType === 'credit');
    $hasExplicitZeroOp = (array_key_exists('openingDebit', $entityObj) || array_key_exists('openingCredit', $entityObj)) && $opDebit == 0.0 && $opCredit == 0.0 && !array_key_exists('openingBalanceFc', $entityObj);

    $intrinsicBal = 0.0;
    $exactFcWa = null;
    if ($isV2Wa) {
        if ($opDebit > 0 || $opCredit > 0) $intrinsicBal = $opDebit - $opCredit;
        elseif ($hasRawOpWa && $rawOpBal != 0 && !$hasExplicitZeroOp) $intrinsicBal = $isCreditNatWa ? -$rawOpBal : $rawOpBal;
        if ($isForeignEnt && $entityExRate > 1) {
            if (array_key_exists('openingDebitFc', $entityObj) || array_key_exists('openingCreditFc', $entityObj)) {
                $exactFcWa = $parseNum($entityObj['openingDebitFc'] ?? 0) - $parseNum($entityObj['openingCreditFc'] ?? 0);
            } elseif (isset($entityObj['openingBalanceFc']) && $entityObj['openingBalanceFc'] !== '') {
                $fcW = $parseNum($entityObj['openingBalanceFc']);
                $exactFcWa = $isCreditNatWa ? -$fcW : $fcW;
            } else {
                $exactFcWa = $intrinsicBal / $entityExRate;
            }
        }
    } elseif ($isForeignEnt && $entityExRate > 1) {
        $hasFcW = array_key_exists('openingBalanceFc', $entityObj) && $entityObj['openingBalanceFc'] !== '' && $entityObj['openingBalanceFc'] !== null;
        $fcRawW = $hasFcW ? $parseNum($entityObj['openingBalanceFc']) : 0.0;
        $hasDCW = ($opDebit > 0 || $opCredit > 0);
        $rawMatchesFcW = $hasFcW && abs($rawOpBal - ($fcRawW * $entityExRate)) <= max(1.0, abs($rawOpBal) * 0.01);
        $rawMatchesDcW = $hasDCW && $hasRawOpWa && abs(abs($rawOpBal) - abs($opDebit - $opCredit) * $entityExRate) <= max(1.0, abs($rawOpBal) * 0.02);
        if ($hasDCW && ($rawMatchesFcW || $rawMatchesDcW)) {
            $exactFcWa = $opDebit - $opCredit;
            $intrinsicBal = round($exactFcWa * $entityExRate, 2);
        } elseif ($hasFcW && $rawMatchesFcW) {
            $intrinsicBal = $isCreditNatWa ? -$rawOpBal : $rawOpBal;
            $exactFcWa = $isCreditNatWa ? -$fcRawW : $fcRawW;
        } elseif ($hasDCW) {
            $intrinsicBal = $opDebit - $opCredit;
            $exactFcWa = $intrinsicBal / $entityExRate;
        } elseif ($hasRawOpWa && $rawOpBal != 0 && !$hasExplicitZeroOp) {
            $intrinsicBal = $isCreditNatWa ? -$rawOpBal : $rawOpBal;
            $exactFcWa = $intrinsicBal / $entityExRate;
        }
    } else {
        if ($opDebit > 0 || $opCredit > 0) $intrinsicBal = $opDebit - $opCredit;
        elseif ($hasRawOpWa && $rawOpBal != 0 && !$hasExplicitZeroOp) $intrinsicBal = $isCreditNatWa ? -$rawOpBal : $rawOpBal;
    }

    $openingDebit = $intrinsicBal > 0 ? $intrinsicBal : 0.0;
    $openingCredit = $intrinsicBal < 0 ? abs($intrinsicBal) : 0.0;
    $hasExactFcWa = ($isForeignEnt && $exactFcWa !== null);
    $intrinsicBalFc = $hasExactFcWa ? (float)$exactFcWa : ($entityExRate > 1 ? ($intrinsicBal / $entityExRate) : 0.0);
    $openingDebitUsd = $intrinsicBalFc > 0 ? $intrinsicBalFc : 0.0;
    $openingCreditUsd = $intrinsicBalFc < 0 ? abs($intrinsicBalFc) : 0.0;

    $runningNetDebit = $intrinsicBal;
    $runningNetDebitUsd = $intrinsicBalFc;
    $totalDebit = $openingDebit;
    $totalCredit = $openingCredit;
    $totalDebitUsd = $openingDebitUsd;
    $totalCreditUsd = $openingCreditUsd;

    $rows = [];
    foreach ($filtered as $t) {
        $debLoc = $parseNum($t['debit'] ?? 0);
        $credLoc = $parseNum($t['credit'] ?? 0);
        $rate = $parseNum($t['exchangeRate'] ?? $entityExRate ?: 1);
        if ($rate <= 0) $rate = $entityExRate ?: 1.0;

        $df = $parseNum($t['debitForeign'] ?? 0);
        $cf = $parseNum($t['creditForeign'] ?? 0);
        if ($debLoc > 0 && ($df == 0 || $df == $debLoc) && $rate > 0) {
            $df = $debLoc / $rate;
        }
        if ($credLoc > 0 && ($cf == 0 || $cf == $credLoc) && $rate > 0) {
            $cf = $credLoc / $rate;
        }

        $runningNetDebit += ($debLoc - $credLoc);
        $runningNetDebitUsd += ($df - $cf);
        $rowBalFc = $runningNetDebitUsd;
        if ($runningNetDebit < 0) {
            $rowBalFc = -abs($rowBalFc);
        } elseif ($runningNetDebit > 0) {
            $rowBalFc = abs($rowBalFc);
        }

        $totalDebit += $debLoc;
        $totalCredit += $credLoc;
        $totalDebitUsd += $df;
        $totalCreditUsd += $cf;

        $counterAccName = $getAccountName($t['counterAccount'] ?? '-');
        $extraParts = [];
        if ($counterAccName !== '' && $counterAccName !== '-') {
            $extraParts[] = "الحساب المقابل: {$counterAccName}";
        }
        if (!empty($t['bankName'])) {
            $extraParts[] = "البنك: {$t['bankName']}";
        }
        if (!empty($t['transferNo'])) {
            $extraParts[] = "رقم العملية: {$t['transferNo']}";
        }
        if (!empty($t['checkNo'])) {
            $extraParts[] = "رقم الشيك: {$t['checkNo']}";
        }
        if (!empty($t['itemsDesc'])) {
            $extraParts[] = $t['itemsDesc'];
        }

        $rows[] = [
            'date' => trim((string)($t['date'] ?? '')) ?: date('Y-m-d'),
            'time' => trim((string)($t['time'] ?? '')) ?: '00:00',
            'ref' => trim((string)($t['ref'] ?? '')) ?: '-',
            'type_label' => $t['typeLabel'] ?? '',
            'statement' => trim((string)($t['statement'] ?? '')),
            'extra_info' => implode(' | ', $extraParts),
            'debit' => $debLoc,
            'credit' => $credLoc,
            'debit_usd' => $df,
            'credit_usd' => $cf,
            'rate' => $rate,
            'running_net_debit' => $runningNetDebit,
            'running_net_debit_usd' => $rowBalFc
        ];
    }

    // Final balance alignment matching `js/general-ledger.js` lines 1857-1869
    $runningNetDebit = $totalDebit - $totalCredit;
    $runningNetDebitUsd = $totalDebitUsd - $totalCreditUsd;
    $equivalentUsdCurrent = ($systemUsdRate > 0) ? round(abs($runningNetDebit) / $systemUsdRate, 2) : abs($runningNetDebitUsd);
    if ($runningNetDebit < -0.009) {
        $runningNetDebitUsd = -abs($runningNetDebitUsd);
    } elseif ($runningNetDebit > 0.009) {
        $runningNetDebitUsd = abs($runningNetDebitUsd);
    } else {
        $runningNetDebitUsd = 0.0;
    }

    // Guarantee the last row's cumulative balance in the statement is 100% identical to the final balance
    if (!empty($rows)) {
        $lastIdx = count($rows) - 1;
        $rows[$lastIdx]['running_net_debit'] = $runningNetDebit;
        $rows[$lastIdx]['running_net_debit_usd'] = $runningNetDebitUsd;
    }

    // Keep customer/supplier `currentBalance` in MySQL 100% aligned with the true ledger statement ending balance (comparing exact stored convention for both customers & suppliers!)
    $expectedStoredBal = $isCustomer ? $runningNetDebit : -$runningNetDebit;
    if ($cleanId !== '' && abs((float)($entityObj['currentBalance'] ?? 0) - $expectedStoredBal) > 0.01) {
        try {
            $partyTable = $isCustomer ? 'customers' : 'suppliers';
            $pStmt = $pdo->prepare("SELECT id, data FROM `$partyTable` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $pStmt->execute([$tenantId]);
            while ($pr = $pStmt->fetch(PDO::FETCH_ASSOC)) {
                $pd = json_decode($pr['data'] ?? '', true);
                if (!is_array($pd)) continue;
                $pidClean = preg_replace('/^(cust|supp?)-/i', '', trim((string)($pd['id'] ?? '')));
                if ($pidClean === $cleanId || ($entityName !== '' && trim((string)($pd['name'] ?? '')) === $entityName)) {
                    $pd['currentBalance'] = round($isCustomer ? $runningNetDebit : -$runningNetDebit, 2);
                    $pdo->prepare("UPDATE `$partyTable` SET data = ? WHERE id = ? AND tenant_id = ?")->execute([json_encode($pd, JSON_UNESCAPED_UNICODE), $pr['id'], $tenantId]);
                    break;
                }
            }
        } catch (Throwable $balSyncEx) {}
    }

    $currencyLabelAr = ($currency === 'SDG') ? 'ج.س' : $currency;

    $formatBalanceTag = function($netDebitVal, $netUsdVal = null) use ($currencyLabelAr, $systemUsdRate) {
        $absVal = number_format(abs($netDebitVal), 0);
        $usdVal = ($netUsdVal !== null) ? abs((float)$netUsdVal) : (($systemUsdRate > 0) ? abs($netDebitVal) / $systemUsdRate : 0.0);
        $usdFormatted = '$' . number_format($usdVal, 1) . ' USD';
        if ($netDebitVal > 0.009) {
            return "🔶 *{$absVal} {$currencyLabelAr}  〘 `{$usdFormatted}` 〙 (مدين عليه)*";
        } elseif ($netDebitVal < -0.009) {
            return "🔷 *{$absVal} {$currencyLabelAr}  〘 `{$usdFormatted}` 〙 (دائن له)*";
        }
        return "⚪ *0 {$currencyLabelAr}  〘 `$0.0 USD` 〙 (مسدد / متوازن)*";
    };

    $roleTitle = $isCustomer ? 'العميل' : 'المورد';
    $nowFormatted = date('Y-m-d H:i');
    $issueDate = date('Y-m-d');
    $issueTime = date('H:i');
    $lastMovementDate = !empty($rows) ? $rows[count($rows) - 1]['date'] : 'لا توجد حركات';
    $voucherSerial = 'MGS-' . date('Ym') . '-' . str_pad((string)($codeNum ?: substr(preg_replace('/\D/', '', $rawId), -3) ?: '100'), 3, '0', STR_PAD_LEFT) . '-' . substr((string)abs(crc32($entityName . date('YmdHi'))), 0, 4);

    // Resolve Company Name & Electronic Stamp from Master Data policy -> settings -> tenants
    $pol = isset($options['policy']) && is_array($options['policy']) ? $options['policy'] : loadWhatsAppStatementPolicy($pdo, $tenantId);
    $companyName = trim((string)($pol['voucherCompanyName'] ?? ''));
    if ($companyName === '') {
        try {
            $stmtSet = $pdo->prepare("SELECT data FROM settings WHERE tenant_id = ? ORDER BY id DESC LIMIT 1");
            $stmtSet->execute([$tenantId]);
            $rawSet = $stmtSet->fetchColumn();
            if ($rawSet) {
                $setDec = json_decode((string)$rawSet, true);
                if (is_array($setDec)) {
                    $companyName = trim((string)($setDec['companyName'] ?? ($setDec['company_name'] ?? '')));
                }
            }
            if ($companyName === '' && !empty($tenantId)) {
                $stmtTen = $pdo->prepare("SELECT company_name FROM tenants WHERE id = ? LIMIT 1");
                $stmtTen->execute([$tenantId]);
                $tenName = $stmtTen->fetchColumn();
                if ($tenName) {
                    $companyName = trim((string)$tenName);
                }
            }
        } catch (Exception $e) {}
    }
    $stampText = trim((string)($pol['voucherStampText'] ?? ''));
    $companyLogo = trim((string)($pol['voucherLogoImage'] ?? ''));
    if ($companyLogo !== '' && strlen($companyLogo) < 100) {
        $companyLogo = '';
    }
    $stampImage = trim((string)($pol['voucherStampImage'] ?? ''));
    if ($stampImage !== '' && strlen($stampImage) < 150) {
        $stampImage = '';
    }
    if ($stampImage === '' || $companyLogo === '') {
        try {
            $stmtSetStamp = $pdo->prepare("SELECT data FROM settings WHERE tenant_id = ? ORDER BY id DESC LIMIT 1");
            $stmtSetStamp->execute([$tenantId]);
            $rawSetStamp = $stmtSetStamp->fetchColumn();
            if ($rawSetStamp) {
                $setDecStamp = json_decode((string)$rawSetStamp, true);
                if (is_array($setDecStamp)) {
                    if ($stampImage === '') {
                        $candStamp = trim((string)($setDecStamp['voucherStampImage'] ?? $setDecStamp['stampImage'] ?? $setDecStamp['signatureImage'] ?? $setDecStamp['stamp'] ?? $setDecStamp['signature'] ?? ''));
                        if (strlen($candStamp) >= 150) {
                            $stampImage = $candStamp;
                        }
                    }
                    if ($companyLogo === '') {
                        $candLogo = trim((string)($setDecStamp['voucherLogoImage'] ?? $setDecStamp['companyLogo'] ?? $setDecStamp['logo'] ?? ''));
                        if (strlen($candLogo) >= 100) {
                            $companyLogo = $candLogo;
                        }
                    }
                }
            }
        } catch (Exception $e) {}
    }

    $balanceStatusType = 'settled'; // 'debit' | 'credit' | 'settled'
    $balanceStatusAr = 'مسدد بالكامل';
    $balanceStatusEn = 'SETTLED / BALANCED';
    if ($runningNetDebit > 0.009) {
        $balanceStatusType = 'debit';
        $balanceStatusAr = 'مدين عليه';
        $balanceStatusEn = 'DEBIT BALANCE (RECEIVABLE)';
    } elseif ($runningNetDebit < -0.009) {
        $balanceStatusType = 'credit';
        $balanceStatusAr = 'دائن له';
        $balanceStatusEn = 'CREDIT BALANCE (PAYABLE)';
    }

    $tafqeetLocal = formatArabicTafqeetForVoucher(abs($runningNetDebit), ($currency === 'SDG') ? 'جنيه سوداني' : $currency);
    $tafqeetUsd = formatArabicTafqeetForVoucher(abs($runningNetDebitUsd), 'دولار أمريكي');
    $pinDisplay = $statementPin !== '' ? "🔐 •••• (محمي)" : ($codeNum > 0 ? "#{$codeNum}" : 'معتمد');

    $voucherData = [
        'voucher_serial' => $voucherSerial,
        'issue_datetime' => $nowFormatted,
        'issue_date' => $issueDate,
        'issue_time' => $issueTime,
        'company_name' => $companyName,
        'company_logo' => ($renderMode === 'balance_only' && empty($options['_inside_statement_build'])) ? $companyLogo : '',
        'stamp_text' => $stampText,
        'stamp_image' => ($renderMode === 'balance_only' && empty($options['_inside_statement_build'])) ? $stampImage : '',
        'entity_type' => $entityType,
        'role_title' => $roleTitle,
        'entity_name' => $entityName,
        'code_num' => $codeNum,
        'code_word' => $codeWord,
        'currency' => $currency,
        'currency_label_ar' => $currencyLabelAr,
        'currency_full_ar' => ($currency === 'SDG') ? 'جنيه سوداني' : $currency,
        'exchange_rate' => $systemUsdRate,
        'exchange_rate_formatted' => number_format($systemUsdRate, 0),
        'total_debit_local' => round($totalDebit, 0),
        'total_debit_local_fmt' => number_format($totalDebit, 0),
        'total_credit_local' => round($totalCredit, 0),
        'total_credit_local_fmt' => number_format($totalCredit, 0),
        'net_balance_local' => round(abs($runningNetDebit), 0),
        'net_balance_local_fmt' => number_format(abs($runningNetDebit), 0),
        'total_debit_usd' => round($totalDebitUsd, 1),
        'total_debit_usd_fmt' => number_format($totalDebitUsd, 1),
        'total_credit_usd' => round($totalCreditUsd, 1),
        'total_credit_usd_fmt' => number_format($totalCreditUsd, 1),
        'net_balance_usd' => round(abs($runningNetDebitUsd), 1),
        'net_balance_usd_fmt' => number_format(abs($runningNetDebitUsd), 1),
        'equivalent_usd_current_fmt' => number_format($equivalentUsdCurrent, 1),
        'status_type' => $balanceStatusType,
        'status_label_ar' => $balanceStatusAr,
        'status_label_en' => $balanceStatusEn,
        'tafqeet_ar' => $tafqeetLocal,
        'tafqeet_usd_ar' => $tafqeetUsd,
        'last_movement_date' => $lastMovementDate,
        'movements_count' => count($rows),
        'render_mode' => $renderMode,
        'tenant_id' => (int)$tenantId
    ];

    // =========================================================================
    // MODE A: BALANCE ONLY (`معرفة الرصيد فقط` — سند رصيد مزدوج العملة)
    // =========================================================================
    if ($renderMode === 'balance_only') {
        $statusBadgeEmoji = ($balanceStatusType === 'debit') ? '🔶' : (($balanceStatusType === 'credit') ? '🔷' : '✅');
        $lines = [];
        $lines[] = "🏛️ *مـنـظـومـة الـسـيـطـرة الـمـحـاسـبـيـة*";
        $lines[] = "══════════";
        $lines[] = "   📜{$nowFormatted}";
        $lines[] = " *الاسم:* *{$entityName}*";
        $lines[] = " *رَصِـيـد*";
        $lines[] = "🟡 *ج السوداني:* *" . number_format(abs($runningNetDebit), 0) . " {$currencyLabelAr}*";
        $lines[] = "💵 *بالدولار:* 〘 `$" . number_format(abs($runningNetDebitUsd), 1) . " USD` 〙";
        $lines[] = "{$statusBadgeEmoji} *الرصيد النهائي:* " . $formatBalanceTag($runningNetDebit, $runningNetDebitUsd);
        $lines[] = "──────────────────────────";
        $lines[] = "🔴 *إجمالي المدين:* 🟡 *" . number_format($totalDebit, 0) . " {$currencyLabelAr}* 〘 💵 `$" . number_format($totalDebitUsd, 1) . "` 〙";
        $lines[] = "🟢 *إجمالي الدائن:* 🟡 *" . number_format($totalCredit, 0) . " {$currencyLabelAr}* 〘 💵 `$" . number_format($totalCreditUsd, 1) . "` 〙";
        $lines[] = "✍️ {$tafqeetLocal}";
        $stmtRecipKey = trim((string)($options['senderPhone'] ?? ($entityObj['whatsapp'] ?? ($entityObj['phone'] ?? ''))));
        $incBourseBal = empty($options['_inside_statement_build']) && $stmtRecipKey !== '';
        $balFooter = buildWhatsAppGovernanceFooter($incBourseBal ? $pdo : null, $tenantId, $stmtRecipKey, $effectiveAccessMode, $incBourseBal);
        $lines[] = "━━━━━━━━━━━━━━";
        $lines[] = $balFooter;
        $finalText = implode("\n", $lines);
        return $returnStructured ? ['text' => $finalText, 'footer_text' => $balFooter, 'voucher_data' => $voucherData] : $finalText;
    }

    // =========================================================================
    // MODE B: DETAILED STATEMENT (`كشف حساب` بالصيغة المختصرة وتمايز الألوان)
    // =========================================================================
    $displayRows = $rows;
    $broughtForwardNet = $openingDebit - $openingCredit;
    $broughtForwardNetUsd = $openingDebitUsd - $openingCreditUsd;
    $hasBroughtForward = false;
    $scopeLabel = 'كامل الفترة';

    if ($statementScope === 'today') {
        $todayIso = date('Y-m-d');
        $filtered = [];
        foreach ($rows as $r) {
            if (substr((string)($r['date'] ?? ''), 0, 10) === $todayIso) {
                $filtered[] = $r;
            } elseif (substr((string)($r['date'] ?? ''), 0, 10) < $todayIso) {
                $broughtForwardNet = $r['running_net_debit'];
                $broughtForwardNetUsd = $r['running_net_debit_usd'];
                $hasBroughtForward = true;
            }
        }
        $displayRows = $filtered;
        $scopeLabel = 'اليومية المفصلة لليوم (' . $todayIso . ') — مبيعات ومشتريات وحركات مالية';
    } elseif ($statementScope === 'last_30_days') {
        $cutoffDate = date('Y-m-d', strtotime('-30 days'));
        $filtered = [];
        foreach ($rows as $r) {
            if ($r['date'] >= $cutoffDate) {
                $filtered[] = $r;
            } else {
                $broughtForwardNet = $r['running_net_debit'];
                $broughtForwardNetUsd = $r['running_net_debit_usd'];
                $hasBroughtForward = true;
            }
        }
        $displayRows = $filtered;
        $scopeLabel = 'آخر 30 يوماً (منذ ' . $cutoffDate . ')';
    } elseif ($statementScope === 'last_20' && count($rows) > 20) {
        $cutIndex = count($rows) - 20;
        $broughtForwardNet = $rows[$cutIndex - 1]['running_net_debit'];
        $broughtForwardNetUsd = $rows[$cutIndex - 1]['running_net_debit_usd'];
        $displayRows = array_slice($rows, $cutIndex);
        $hasBroughtForward = true;
        $scopeLabel = 'آخر 20 حركة مالية';
    } elseif ($statementScope === 'last_50' && count($rows) > 50) {
        $cutIndex = count($rows) - 50;
        $broughtForwardNet = $rows[$cutIndex - 1]['running_net_debit'];
        $broughtForwardNetUsd = $rows[$cutIndex - 1]['running_net_debit_usd'];
        $displayRows = array_slice($rows, $cutIndex);
        $hasBroughtForward = true;
        $scopeLabel = 'آخر 50 حركة مالية';
    } elseif ($statementScope === 'current_month') {
        $currentYm = date('Y-m');
        $filtered = [];
        foreach ($rows as $r) {
            if (strpos($r['date'], $currentYm) === 0) {
                $filtered[] = $r;
            } else {
                $broughtForwardNet = $r['running_net_debit'];
                $broughtForwardNetUsd = $r['running_net_debit_usd'];
                $hasBroughtForward = true;
            }
        }
        $displayRows = $filtered;
        $scopeLabel = 'حركات الشهر الحالي (' . $currentYm . ')';
    }

    $lines = [];
    $lines[] = "🏛️ *مـنـظـومـة الـسـيـطـرة الـمـحـاسـبـيـة*";
    $lines[] = "══════════";
    $lines[] = "   📊 *كَـشْـف حِـسَـاب*";
    $lines[] = $nowFormatted;
    $lines[] = " {$scopeLabel}";
    $lines[] = "الصرف: " . round($systemUsdRate) . "  ج س ";
    $lines[] = " *الاسم:* *{$entityName}*";
    $lines[] = "  ";

    if ($hasBroughtForward) {
        $lines[] = "🔄 *رصيد سابق مرحّل:* " . $formatBalanceTag($broughtForwardNet, $broughtForwardNetUsd);
    } elseif ($openingDebit > 0 || $openingCredit > 0) {
        $lines[] = "🏁 *الرصيد الافتتاحي:* " . $formatBalanceTag($openingDebit - $openingCredit, $openingDebitUsd - $openingCreditUsd);
    } else {
        $lines[] = "🏁 *الرصيد الافتتاحي:* 🟡 0 {$currencyLabelAr} 〘 💵 `$0.0 USD` 〙";
    }

    $hasMultiPeriodRateDiff = false;
    if (empty($displayRows)) {
        $lines[] = "ℹ️ لا توجد حركات مالية مسجلة ضمن هذا النطاق.";
    } else {
        foreach ($displayRows as $idx => $r) {
            $num = $idx + 1;
            $movTypeIcon = $r['debit'] > 0 ? '🔴' : '🟢';
            $txRate = (float)($r['rate'] ?? $systemUsdRate);
            $rateDiffers = ($txRate > 1 && $systemUsdRate > 1 && abs($txRate - $systemUsdRate) >= 1.0);
            if ($rateDiffers) {
                $hasMultiPeriodRateDiff = true;
            }
            $rateNoteSuffix = $rateDiffers ? (" | الصرف: " . round($txRate) . " ج.س") : "";

            $amtPart = $r['debit'] > 0
                ? ("مدين (عليه): 🟡 *" . number_format($r['debit'], 0) . " {$currencyLabelAr}* 〘 💵 `$" . number_format($r['debit_usd'], 1) . "`{$rateNoteSuffix} 〙")
                : ("دائن (له): 🟡 *" . number_format($r['credit'], 0) . " {$currencyLabelAr}* 〘 💵 `$" . number_format($r['credit_usd'], 1) . "`{$rateNoteSuffix} 〙");

            $rowBlock = "{$movTypeIcon} *({$num}) {$r['date']} |*\n";
            $rowBlock .= "   • {$amtPart}\n";
            if (!empty($r['statement'])) {
                $rowBlock .= "   • البيان: {$r['statement']}\n";
            }
            if (!empty($r['extra_info'])) {
                $rowBlock .= "   • التفاصيل: {$r['extra_info']}\n";
            }
            $rowBlock .= "   • الرصيد التراكمي: " . $formatBalanceTag($r['running_net_debit'], $r['running_net_debit_usd']);
            $lines[] = $rowBlock;
        }
    }

    $lines[] = "══════════";
    $lines[] = "📌 *الـخـلاصـة الـنـهـائـيـة:*";
    $lines[] = "• 🔴 إجمالي المدين: 🟡 *" . number_format($totalDebit, 0) . " {$currencyLabelAr}* 〘 💵 `$" . number_format($totalDebitUsd, 1) . " USD` 〙";
    $lines[] = "• 🟢 إجمالي الدائن: 🟡 *" . number_format($totalCredit, 0) . " {$currencyLabelAr}* 〘 💵 `$" . number_format($totalCreditUsd, 1) . " USD` 〙";
    $lines[] = "• الرصيد الختامي: " . $formatBalanceTag($runningNetDebit, $runningNetDebitUsd);
    if ($hasMultiPeriodRateDiff && abs(abs($runningNetDebitUsd) - $equivalentUsdCurrent) >= 0.2) {
        $fxDiffUsd = round(abs($runningNetDebitUsd) - $equivalentUsdCurrent, 1);
        $lines[] = "• ⚖️ المعادل بسعر الصرف الحالي (" . round($systemUsdRate) . "): 〘 💵 `$" . number_format($equivalentUsdCurrent, 1) . " USD` 〙 (فرق تغير الصرف: `$" . number_format(abs($fxDiffUsd), 1) . "`)";
    }
    $lines[] = "✍️ *التفقيط:* _{$tafqeetLocal}_";
    $stmtRecipKeyFull = trim((string)($options['senderPhone'] ?? ($entityObj['whatsapp'] ?? ($entityObj['phone'] ?? ''))));
    $incBourseFull = empty($options['_inside_statement_build']) && $stmtRecipKeyFull !== '';
    $stmtFooterFull = buildWhatsAppGovernanceFooter($incBourseFull ? $pdo : null, $tenantId, $stmtRecipKeyFull, $effectiveAccessMode, $incBourseFull);
    $lines[] = "━━━━━━━━━━━━━━";
    $lines[] = $stmtFooterFull;

    $cardRowsSource = $displayRows;
    $cardOpeningLocal = $hasBroughtForward ? $broughtForwardNet : ($openingDebit - $openingCredit);
    $cardOpeningUsd = $hasBroughtForward ? $broughtForwardNetUsd : ($openingDebitUsd - $openingCreditUsd);
    $cardHasBf = $hasBroughtForward || ($openingDebit > 0 || $openingCredit > 0);
    if (count($cardRowsSource) > 40) {
        $cutCard = count($cardRowsSource) - 40;
        $cardOpeningLocal = $cardRowsSource[$cutCard - 1]['running_net_debit'];
        $cardOpeningUsd = $cardRowsSource[$cutCard - 1]['running_net_debit_usd'];
        $cardRowsSource = array_slice($cardRowsSource, $cutCard);
        $cardHasBf = true;
    }
    $voucherData['scope_label'] = $scopeLabel;
    $voucherData['card_has_bf'] = $cardHasBf;
    $voucherData['card_opening_local'] = round((float)$cardOpeningLocal, 0);
    $voucherData['card_opening_usd'] = round((float)$cardOpeningUsd, 1);
    $voucherData['total_movements_in_scope'] = count($displayRows);
    $voucherData['statement_rows'] = array_map(function($r) {
        return [
            'date' => (string)($r['date'] ?? ''),
            'ref' => (string)($r['ref'] ?? ''),
            'type_label' => (string)($r['type_label'] ?? ''),
            'statement' => trim((string)($r['statement'] ?? '')),
            'extra_info' => trim((string)($r['extra_info'] ?? '')),
            'debit' => round((float)($r['debit'] ?? 0), 0),
            'debit_usd' => round((float)($r['debit_usd'] ?? 0), 1),
            'credit' => round((float)($r['credit'] ?? 0), 0),
            'credit_usd' => round((float)($r['credit_usd'] ?? 0), 1),
            'rate' => round((float)($r['rate'] ?? 0), 0),
            'running' => round((float)($r['running_net_debit'] ?? 0), 0),
            'running_usd' => round((float)($r['running_net_debit_usd'] ?? 0), 1)
        ];
    }, $cardRowsSource);

    $finalText = implode("\n", $lines);
    return $returnStructured ? ['text' => $finalText, 'footer_text' => $stmtFooterFull, 'voucher_data' => $voucherData] : $finalText;
}

// -------------------------------------------------------------
// Helper: Convert numeric amount into formal Arabic financial words (التفقيط المالي للسندات)
// -------------------------------------------------------------
function formatArabicTafqeetForVoucher($amount, $unitName = 'جنيه سوداني') {
    $num = (int)round(abs((float)$amount));
    if ($num <= 0) {
        return "صفر {$unitName} — الحساب مسدد ومتوازن بالكامل";
    }

    $ones = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة', 'عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];
    $tens = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];
    $hundreds = ['', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];

    $convertTriplet = function($n) use ($ones, $tens, $hundreds) {
        $n = (int)$n % 1000;
        if ($n <= 0) return '';
        $parts = [];
        $h = intdiv($n, 100);
        $rem = $n % 100;
        if ($h > 0 && isset($hundreds[$h])) $parts[] = $hundreds[$h];
        if ($rem > 0) {
            if ($rem < 20) {
                $parts[] = $ones[$rem];
            } else {
                $t = intdiv($rem, 10);
                $o = $rem % 10;
                if ($o > 0) {
                    $parts[] = $ones[$o] . ' و' . $tens[$t];
                } else {
                    $parts[] = $tens[$t];
                }
            }
        }
        return implode(' و', $parts);
    };

    $trillions = intdiv($num, 1000000000000);
    $billions = intdiv($num % 1000000000000, 1000000000);
    $millions = intdiv($num % 1000000000, 1000000);
    $thousands = intdiv($num % 1000000, 1000);
    $remainder = $num % 1000;

    $sections = [];
    if ($trillions > 0) {
        if ($trillions == 1) $sections[] = 'تريليون';
        elseif ($trillions == 2) $sections[] = 'تريليونان';
        elseif ($trillions >= 3 && $trillions <= 10) $sections[] = $convertTriplet($trillions) . ' تريليونات';
        else $sections[] = $convertTriplet($trillions) . ' تريليوناً';
    }
    if ($billions > 0) {
        if ($billions == 1) $sections[] = 'مليار';
        elseif ($billions == 2) $sections[] = 'ملياران';
        elseif ($billions >= 3 && $billions <= 10) $sections[] = $convertTriplet($billions) . ' مليارات';
        else $sections[] = $convertTriplet($billions) . ' ملياراً';
    }
    if ($millions > 0) {
        if ($millions == 1) $sections[] = 'مليون';
        elseif ($millions == 2) $sections[] = 'مليونان';
        elseif ($millions >= 3 && $millions <= 10) $sections[] = $convertTriplet($millions) . ' ملايين';
        else $sections[] = $convertTriplet($millions) . ' مليوناً';
    }
    if ($thousands > 0) {
        if ($thousands == 1) $sections[] = 'ألف';
        elseif ($thousands == 2) $sections[] = 'ألفان';
        elseif ($thousands >= 3 && $thousands <= 10) $sections[] = $convertTriplet($thousands) . ' آلاف';
        else $sections[] = $convertTriplet($thousands) . ' ألفاً';
    }
    if ($remainder > 0) {
        $sections[] = $convertTriplet($remainder);
    }

    return 'فقط ' . implode(' و', $sections) . ' ' . $unitName . ' لا غير';
}



