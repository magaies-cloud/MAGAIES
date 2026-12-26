<?php
// MAGAIEES ERP 2027 - Ta'keed (تأكيد) Unified Bank Receipt Verification, Branch/Shift Harvest & Zero-API Matcher Engine
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (!$pdo) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = ($method === 'POST') ? file_get_contents('php://input') : '';
$jsonBody = (!empty($rawBody)) ? (json_decode($rawBody, true) ?: []) : [];
$action = (string)($_GET['action'] ?? $_POST['action'] ?? $jsonBody['action'] ?? 'dashboard');

function takeedSignToken($tid, $branch, $cashier, $shift) {
    $secret = (defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'MAGAIEES_TAKEED_2027')) . '_TK';
    $payload = $tid . '|' . $branch . '|' . $cashier . '|' . $shift;
    return substr(hash_hmac('sha256', $payload, $secret), 0, 24);
}

// Resolve tenant strictly (supports authenticated session OR HMAC-signed walk-in customer QR token)
$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;
$isPublicDrop = ($action === 'public_customer_drop');
$isAutoWebhook = ($action === 'auto_bank_webhook');
if ($activeTid <= 0 && $isAutoWebhook) {
    $qTid = (int)($_GET['t'] ?? $jsonBody['tenant_id'] ?? 0);
    $qTok = trim((string)($_GET['token'] ?? $jsonBody['token'] ?? ''));
    if ($qTid > 0 && $qTok !== '' && hash_equals(takeedSignToken($qTid, 'AUTO_BANK_HOOK', 'OWNER', '24H'), $qTok)) {
        $activeTid = $qTid;
    } else {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid webhook signature'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
if ($activeTid <= 0 && $isPublicDrop) {
    $qTid = (int)($_GET['t'] ?? $jsonBody['tenant_id'] ?? 0);
    $qBranch = trim((string)($_GET['b'] ?? $jsonBody['branch_name'] ?? 'الفرع الرئيسي'));
    $qCashier = trim((string)($_GET['c'] ?? $jsonBody['cashier_name'] ?? 'الكاشير'));
    $qShift = trim((string)($_GET['s'] ?? $jsonBody['shift_name'] ?? 'صباحية'));
    $qSig = trim((string)($_GET['sig'] ?? $jsonBody['sig'] ?? ''));
    if ($qTid > 0 && $qSig !== '' && hash_equals(takeedSignToken($qTid, $qBranch, $qCashier, $qShift), $qSig)) {
        $activeTid = $qTid;
    }
}
if ($activeTid <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
agEnforcePanicLockOnPost($pdo, $activeTid, $method, $action, ['approve_to_erp', 'bulk_export_to_accounts', 'custody_action'], [], ['dashboard', 'public_customer_drop', 'auto_bank_webhook']);

// Ensure Takeed metadata table (strictly zero-clean per tenant, zero demo rows!)
$stamp = sys_get_temp_dir() . '/magaies_takeed_meta_v3.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS takeed_receipt_meta (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            inbound_id INT NULL,
            transfer_no VARCHAR(100) NOT NULL,
            bank_key VARCHAR(40) NOT NULL DEFAULT 'bankak',
            bank_label VARCHAR(120) NOT NULL DEFAULT 'بنك الخرطوم (بنكك)',
            beneficiary_acc VARCHAR(100) NULL,
            beneficiary_ok TINYINT(1) NOT NULL DEFAULT 1,
            amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            currency VARCHAR(10) NOT NULL DEFAULT 'SDG',
            branch_name VARCHAR(120) NOT NULL DEFAULT 'الفرع الرئيسي',
            cashier_name VARCHAR(120) NOT NULL DEFAULT 'الكاشير',
            shift_name VARCHAR(40) NOT NULL DEFAULT 'صباحية',
            capture_mode VARCHAR(30) NOT NULL DEFAULT 'single',
            img_sha256 VARCHAR(64) NULL,
            img_dhash VARCHAR(32) NULL,
            verify_state ENUM('pending_bank','bank_confirmed','duplicate_blocked','needs_review','erp_posted') NOT NULL DEFAULT 'pending_bank',
            verify_source VARCHAR(60) NULL,
            customer_name VARCHAR(190) NULL,
            receipt_image VARCHAR(500) NULL,
            notes VARCHAR(500) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_tk_tenant_date (tenant_id, created_at),
            INDEX idx_tk_tenant_ref (tenant_id, transfer_no),
            INDEX idx_tk_tenant_hash (tenant_id, img_dhash)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS takeed_custody_ledger (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            rep_name VARCHAR(120) NOT NULL DEFAULT 'مندوب 1',
            entry_type ENUM('advance_in','expense_out','clearance') NOT NULL DEFAULT 'expense_out',
            amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            cost_center VARCHAR(120) NULL,
            notes VARCHAR(300) NULL,
            receipt_image VARCHAR(500) NULL,
            is_cleared TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tkc_tenant (tenant_id, is_cleared)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS takeed_custody_ledger (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, rep_name VARCHAR(120) NOT NULL DEFAULT 'مندوب 1', entry_type ENUM('advance_in','expense_out','clearance') NOT NULL DEFAULT 'expense_out', amount DECIMAL(15,2) NOT NULL DEFAULT 0.00, cost_center VARCHAR(120) NULL, notes VARCHAR(300) NULL, receipt_image VARCHAR(500) NULL, is_cleared TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX idx_tkc_tenant (tenant_id, is_cleared)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Throwable $e) {}

function takeedNormalizeRef($raw) {
    $s = trim((string)$raw);
    if ($s === '') return '';
    $ar = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩','۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
    $en = ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'];
    $s = str_replace($ar, $en, $s);
    $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $s));
    if (preg_match('/^(FAW|OC|FT|TXN|EBS|BNM|BLD|AQR)[A-Z0-9]{5,28}$/', $clean)) return $clean;
    if (preg_match('/[A-Z]/', $clean) && strlen($clean) >= 8 && preg_match_all('/\d/', $clean) >= 4) return $clean;
    $digits = preg_replace('/\D+/', '', $s);
    return (strlen($digits) >= 8) ? $digits : '';
}

function takeedDetectBank($ref, $rawText, $explicitBank = '') {
    $t = mb_strtolower($rawText . ' ' . $explicitBank, 'UTF-8');
    if (strpos($ref, 'FAW') === 0 || strpos($t, 'فوري') !== false || strpos($t, 'فيصل') !== false || strpos($t, 'fawry') !== false) return ['fawry', 'مصرف فيصل (فوري FAW)'];
    if (strpos($ref, 'OC') === 0 || strpos($t, 'أوكاش') !== false || strpos($t, 'اوكاش') !== false || strpos($t, 'أمدرمان') !== false || strpos($t, 'ocash') !== false) return ['ocash', 'بنك أم درمان (أوكاش OC)'];
    if (strpos($t, 'مشرق') !== false || strpos($t, 'النيل الأزرق') !== false || strpos($t, 'mashreg') !== false) return ['mashreg', 'بنك النيل الأزرق المشرق'];
    if (strpos($t, 'البلد') !== false || strpos($t, 'balad') !== false) return ['balad', 'مصرف البلد'];
    if (strpos($t, 'العقاري') !== false || strpos($t, 'aqari') !== false) return ['aqari', 'البنك العقاري التجاري'];
    if (strpos($t, 'سايبر') !== false || strpos($t, 'syber') !== false) return ['syber', 'سايبر باي (SyberPay)'];
    return ['bankak', 'بنك الخرطوم (بنكك)'];
}

function takeedHammingHex($h1, $h2) {
    if (strlen($h1) !== 16 || strlen($h2) !== 16 || !ctype_xdigit($h1) || !ctype_xdigit($h2)) return 999;
    $dist = 0;
    for ($i = 0; $i < 16; $i++) {
        $v = hexdec($h1[$i]) ^ hexdec($h2[$i]);
        while ($v > 0) { $dist += ($v & 1); $v >>= 1; }
    }
    return $dist;
}

function takeedGetRegisteredAccounts($pdo, $tid) {
    $accs = [];
    try {
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $st->execute(['tenant_' . $tid . '_takeed_bank_accounts']);
        $val = $st->fetchColumn();
        if ($val) {
            $arr = json_decode((string)$val, true);
            if (is_array($arr)) $accs = $arr;
        }
    } catch (Throwable $e) {}
    return $accs;
}

if ($action === 'custody_action') {
    $sub = (string)($jsonBody['sub'] ?? 'add');
    $rep = trim((string)($jsonBody['rep_name'] ?? 'مندوب 1')) ?: 'مندوب 1';
    if ($sub === 'clear') {
        $pdo->prepare("UPDATE takeed_custody_ledger SET is_cleared = 1 WHERE tenant_id = ? AND rep_name = ? AND is_cleared = 0")->execute([$activeTid, $rep]);
        echo json_encode(['success' => true, 'message' => 'تمت تصفية وإخلاء طرف عهدة (' . $rep . ') وترحيلها للحسابات بنجاح.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $etype = (($jsonBody['entry_type'] ?? '') === 'advance_in') ? 'advance_in' : 'expense_out';
    $amt = round((float)($jsonBody['amount'] ?? 0), 2);
    $cc = trim((string)($jsonBody['cost_center'] ?? 'مصروفات تشغيلية'));
    $nt = trim((string)($jsonBody['notes'] ?? ''));
    if ($amt <= 0) { echo json_encode(['success' => false, 'error' => 'أدخل مبلغاً صحيحاً'], JSON_UNESCAPED_UNICODE); exit; }
    $pdo->prepare("INSERT INTO takeed_custody_ledger (tenant_id, rep_name, entry_type, amount, cost_center, notes) VALUES (?, ?, ?, ?, ?, ?)")->execute([$activeTid, $rep, $etype, $amt, $cc, $nt]);
    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save_accounts') {
    $list = isset($jsonBody['accounts']) && is_array($jsonBody['accounts']) ? $jsonBody['accounts'] : [];
    $cleanList = [];
    foreach ($list as $item) {
        $num = preg_replace('/\D+/', '', (string)($item['number'] ?? ''));
        $lbl = trim((string)($item['label'] ?? 'حساب المنشأة'));
        if (strlen($num) >= 4) $cleanList[] = ['number' => $num, 'label' => $lbl];
    }
    $key = 'tenant_' . $activeTid . '_takeed_bank_accounts';
    $st = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $st->execute([$key, json_encode($cleanList, JSON_UNESCAPED_UNICODE)]);
    echo json_encode(['success' => true, 'accounts' => $cleanList], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'make_qr_link') {
    $branch = trim((string)($jsonBody['branch_name'] ?? $_GET['branch_name'] ?? 'الفرع الرئيسي'));
    $cashier = trim((string)($jsonBody['cashier_name'] ?? $_GET['cashier_name'] ?? 'الكاشير'));
    $shift = trim((string)($jsonBody['shift_name'] ?? $_GET['shift_name'] ?? 'صباحية'));
    $sig = takeedSignToken($activeTid, $branch, $cashier, $shift);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    $baseDir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/ELSAJANA2/magaies/api/takeed_engine.php'))), '/');
    $url = $scheme . '://' . $host . $baseDir . '/mobile-takeed.php?customer_qr=1&t=' . $activeTid
        . '&b=' . rawurlencode($branch) . '&c=' . rawurlencode($cashier) . '&s=' . rawurlencode($shift) . '&sig=' . $sig;
    echo json_encode(['success' => true, 'drop_url' => $url, 'sig' => $sig], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'submit_receipt' || $action === 'public_customer_drop') {
    $txUuid = (string)($jsonBody['tx_uuid'] ?? '');
    if ($rep = agCheckIdempotency($pdo, $activeTid, 'takeed', $txUuid)) { echo json_encode($rep, JSON_UNESCAPED_UNICODE); exit; }
    $rawRef = (string)($jsonBody['transfer_no'] ?? '');
    $normRef = takeedNormalizeRef($rawRef);
    $amount = round((float)($jsonBody['amount'] ?? 0), 2);
    $currency = strtoupper(trim((string)($jsonBody['currency'] ?? 'SDG'))) ?: 'SDG';
    $branch = trim((string)($jsonBody['branch_name'] ?? $_GET['b'] ?? 'الفرع الرئيسي')) ?: 'الفرع الرئيسي';
    $cashier = trim((string)($jsonBody['cashier_name'] ?? $_GET['c'] ?? 'الكاشير')) ?: 'الكاشير';
    $shift = trim((string)($jsonBody['shift_name'] ?? $_GET['s'] ?? 'صباحية')) ?: 'صباحية';
    $customer = trim((string)($jsonBody['customer_name'] ?? ($isPublicDrop ? 'زبون QR الطاولة' : 'عميل مبيعات فورية')));
    $benefAcc = preg_replace('/\D+/', '', (string)($jsonBody['beneficiary_acc'] ?? ''));
    $rawOcrText = (string)($jsonBody['ocr_text'] ?? '');
    $explicitBank = (string)($jsonBody['bank_key'] ?? '');
    $captureMode = trim((string)($jsonBody['capture_mode'] ?? ($isPublicDrop ? 'customer_qr' : 'single')));
    $imgSha = preg_replace('/[^a-f0-9]/i', '', (string)($jsonBody['img_sha256'] ?? ''));
    $imgDhash = strtolower(preg_replace('/[^a-f0-9]/i', '', (string)($jsonBody['img_dhash'] ?? '')));
    $imgBase64 = (string)($jsonBody['image_base64'] ?? '');

    if ($normRef === '' || strlen($normRef) < 8) {
        echo json_encode([
            'success' => false,
            'hard_blocked' => true,
            'block_type' => 'invalid_ref_length',
            'error' => 'رفض فوري: رقم العملية المرجعي يجب أن يتكون من 8 خانات على الأقل (أرقام أو بادئة بنكية مثل FAW / OC).'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($amount <= 0) {
        echo json_encode(['success' => false, 'hard_blocked' => true, 'block_type' => 'zero_amount', 'error' => 'رفض فوري: يرجى التأكد من قراءة مبلغ التحويل بشكل صحيح (> 0).'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 1. HARD PRE-CAPTURE DUPLICATE CHECK (Across takeed_receipt_meta AND inbound_bank_receipts for THIS tenant!)
    $stDup = $pdo->prepare("SELECT branch_name, cashier_name, shift_name, amount, created_at FROM takeed_receipt_meta WHERE tenant_id = ? AND transfer_no = ? AND verify_state != 'duplicate_blocked' LIMIT 1");
    $stDup->execute([$activeTid, $normRef]);
    $dupRow = $stDup->fetch(PDO::FETCH_ASSOC);

    if (!$dupRow) {
        try {
            $stInbDup = $pdo->prepare("SELECT customer_name, amount, created_at, source FROM inbound_bank_receipts WHERE tenant_id = ? AND transfer_no = ? AND status != 'duplicate_rejected' LIMIT 1");
            $stInbDup->execute([(string)$activeTid, $normRef]);
            if ($inbD = $stInbDup->fetch(PDO::FETCH_ASSOC)) {
                $dupRow = ['branch_name' => 'وارد المنظومة (' . ($inbD['source'] ?: 'واتساب') . ')', 'cashier_name' => $inbD['customer_name'] ?: 'النظام', 'shift_name' => '-', 'amount' => $inbD['amount'], 'created_at' => $inbD['created_at']];
            }
        } catch (Throwable $e) {}
    }

    // 2. VISUAL FINGERPRINT (64-bit dHash & SHA-256) ANTI-CROP / ANTI-SCREENSHOT DUPLICATE CHECK
    if (!$dupRow && ($imgSha !== '' || strlen($imgDhash) === 16)) {
        $stRecent = $pdo->prepare("SELECT transfer_no, branch_name, cashier_name, shift_name, amount, created_at, img_sha256, img_dhash FROM takeed_receipt_meta WHERE tenant_id = ? AND verify_state != 'duplicate_blocked' ORDER BY id DESC LIMIT 250");
        $stRecent->execute([$activeTid]);
        while ($r = $stRecent->fetch(PDO::FETCH_ASSOC)) {
            if ($imgSha !== '' && !empty($r['img_sha256']) && hash_equals($r['img_sha256'], $imgSha)) {
                $dupRow = $r;
                $dupRow['visual_match'] = 'تطابق ملف الصورة 100% (SHA-256)';
                break;
            }
            if (strlen($imgDhash) === 16 && !empty($r['img_dhash']) && takeedHammingHex($imgDhash, strtolower($r['img_dhash'])) <= 3) {
                $dupRow = $r;
                $dupRow['visual_match'] = 'تطابق البصمة البصرية للصورة (dHash — محاولة قص أو إعادة تصوير إشعار سابق رقم ' . $r['transfer_no'] . ')';
                break;
            }
        }
    }

    if ($dupRow) {
        agSealEvent($pdo, $activeTid, 'takeed', 'duplicate_receipt_blocked', 'critical', $cashier, 'إحباط محاولة تمرير إشعار مكرر رقم ' . $normRef . ' (' . ($dupRow['visual_match'] ?? 'رقم مكرر') . ')', $amount);
        echo json_encode([
            'success' => false,
            'hard_blocked' => true,
            'block_type' => 'duplicate_receipt',
            'duplicate_info' => $dupRow,
            'error' => '🚨 إشعار مكرر مرفوض فوراً! رقم العملية (' . $normRef . ') تم استخدامه مسبقاً في [' . ($dupRow['branch_name'] ?? 'فرع آخر') . '] بواسطة [' . ($dupRow['cashier_name'] ?? 'كاشير') . '] بتاريخ (' . ($dupRow['created_at'] ?? '') . ')' . (!empty($dupRow['visual_match']) ? ' — ' . $dupRow['visual_match'] : '')
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 3. BENEFICIARY ACCOUNT VERIFICATION (If tenant registered official shop bank accounts)
    $regAccs = takeedGetRegisteredAccounts($pdo, $activeTid);
    $benefOk = 1;
    $verifyState = 'pending_bank';
    $notes = trim((string)($jsonBody['notes'] ?? ''));
    if (!empty($regAccs) && $benefAcc !== '') {
        $matchedAcc = false;
        foreach ($regAccs as $accItem) {
            $regNum = (string)($accItem['number'] ?? '');
            if ($regNum !== '' && (strpos($benefAcc, substr($regNum, -4)) !== false || strpos($regNum, substr($benefAcc, -4)) !== false)) {
                $matchedAcc = true;
                break;
            }
        }
        if (!$matchedAcc) {
            $benefOk = 0;
            $verifyState = 'needs_review';
            $notes = trim($notes . ' [تنبيه: حساب المستفيد في الإشعار (' . $benefAcc . ') لا يطابق حسابات المنشأة المعتمدة!]');
        }
    }

    [$bankKey, $bankLabel] = takeedDetectBank($normRef, $rawOcrText, $explicitBank);

    // 4. Save compressed receipt image into Zero-Gallery Vault (uploads/receipts_inbox/<tid>/)
    $savedRelPath = null;
    if ($imgBase64 !== '' && preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $imgBase64, $mImg)) {
        $ext = strtolower($mImg[1]) === 'png' ? 'png' : (strtolower($mImg[1]) === 'webp' ? 'webp' : 'jpg');
        $bin = base64_decode($mImg[2]);
        if ($bin !== false && strlen($bin) < 6 * 1024 * 1024) {
            $dir = __DIR__ . '/../uploads/receipts_inbox/' . $activeTid . '/';
            if (!is_dir($dir)) @mkdir($dir, 0777, true);
            $fname = 'tk_' . date('Ymd_His') . '_' . preg_replace('/[^A-Za-z0-9]/', '', $normRef) . '.' . $ext;
            if (@file_put_contents($dir . $fname, $bin) !== false) {
                $savedRelPath = 'uploads/receipts_inbox/' . $activeTid . '/' . $fname;
            }
        }
    }

    // 5. ATOMIC Mirror into inbound_bank_receipts + takeed_receipt_meta + Governance Seal
    $txRes = agRunAtomic($pdo, function() use ($pdo, $activeTid, $customer, $branch, $cashier, $savedRelPath, $bankLabel, $normRef, $amount, $currency, $captureMode, $notes, $bankKey, $benefAcc, $benefOk, $shift, $imgSha, $imgDhash, $verifyState) {
        $inboundId = null;
        try {
            $stInb = $pdo->prepare("INSERT INTO inbound_bank_receipts (tenant_id, customer_name, receipt_image, bank_name, transfer_no, receipt_date, amount, currency, status, source, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)");
            $stInb->execute([$activeTid, $customer . ' (' . $branch . ' - ' . $cashier . ')', $savedRelPath, $bankLabel, $normRef, date('Y-m-d'), $amount, $currency, 'takeed_' . $captureMode, $notes]);
            $inboundId = (int)$pdo->lastInsertId();
        } catch (Throwable $e) {}
        $stIns = $pdo->prepare("INSERT INTO takeed_receipt_meta (tenant_id, inbound_id, transfer_no, bank_key, bank_label, beneficiary_acc, beneficiary_ok, amount, currency, branch_name, cashier_name, shift_name, capture_mode, img_sha256, img_dhash, verify_state, customer_name, receipt_image, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stIns->execute([$activeTid, $inboundId, $normRef, $bankKey, $bankLabel, $benefAcc ?: null, $benefOk, $amount, $currency, $branch, $cashier, $shift, $captureMode, $imgSha ?: null, $imgDhash ?: null, $verifyState, $customer, $savedRelPath, $notes ?: null]);
        $newId = (int)$pdo->lastInsertId();
        $seal = agSealEvent($pdo, $activeTid, 'takeed', $benefOk ? 'receipt_captured' : 'beneficiary_mismatch', $benefOk ? 'info' : 'critical', $cashier, 'قيد إشعار بنكي #' . $normRef . ' (' . $bankLabel . ')', $amount);
        return ['id' => $newId, 'inbound_id' => $inboundId, 'seal' => $seal];
    });

    $tkResp = [
        'success' => true,
        'id' => $txRes['id'],
        'inbound_id' => $txRes['inbound_id'],
        'transfer_no' => $normRef,
        'bank_label' => $bankLabel,
        'beneficiary_ok' => (bool)$benefOk,
        'verify_state' => $verifyState,
        'governance_seal' => $txRes['seal'],
        'message' => $benefOk ? 'تم قبول الإشعار وفحص عدم تكراره عبر كل الفروع بنجاح.' : 'تم الحفظ مع تحذير: رقم حساب المستفيد لا يطابق حساب المنشأة المسجل!'
    ];
    agSaveIdempotency($pdo, $activeTid, 'takeed', $txUuid, $tkResp);
    echo json_encode($tkResp, JSON_UNESCAPED_UNICODE);
    exit;
}

// AUTO BANK SMS WEBHOOK (Executed BEFORE match_bank_feed so it feeds straight into the matcher!)
if ($action === 'auto_bank_webhook') {
    $jsonBody['feed_text'] = (string)($jsonBody['text'] ?? $jsonBody['notification'] ?? $_POST['text'] ?? $_GET['text'] ?? '');
    $jsonBody['source_type'] = 'auto_phone_webhook';
    $action = 'match_bank_feed';
}

// ZERO-BANK-API RECONCILIATION (Matches pasted Bank SMS / Push Notification lines OR CSV/Excel rows!)
if ($action === 'match_bank_feed') {
    $rawFeed = (string)($jsonBody['feed_text'] ?? '');
    $sourceType = trim((string)($jsonBody['source_type'] ?? 'sms_or_excel'));
    if (trim($rawFeed) === '') {
        echo json_encode(['success' => false, 'error' => 'النص أو ملف الكشف فارغ'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $ar = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩','۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
    $en = ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'];
    $normFeed = strtoupper(str_replace($ar, $en, $rawFeed));

    $stPend = $pdo->prepare("SELECT id, inbound_id, transfer_no, amount FROM takeed_receipt_meta WHERE tenant_id = ? AND verify_state IN ('pending_bank','needs_review')");
    $stPend->execute([$activeTid]);
    $pending = $stPend->fetchAll(PDO::FETCH_ASSOC);

    $matchedIds = [];
    $matchedRefs = [];
    foreach ($pending as $p) {
        $ref = strtoupper((string)$p['transfer_no']);
        $tail6 = (strlen($ref) >= 6) ? substr($ref, -6) : $ref;
        $amtPlain = (string)(int)round((float)$p['amount']);
        $amtFmt = number_format((float)$p['amount'], 0, '.', ',');
        $hasFullRef = ($ref !== '' && strpos($normFeed, $ref) !== false);
        $hasTailAndAmt = (strlen($tail6) >= 6 && strpos($normFeed, $tail6) !== false && ($amtPlain !== '0' && (strpos($normFeed, $amtPlain) !== false || strpos($normFeed, $amtFmt) !== false)));
        if ($hasFullRef || $hasTailAndAmt) {
            $matchedIds[] = (int)$p['id'];
            $matchedRefs[] = $ref;
            if (!empty($p['inbound_id'])) {
                try {
                    $pdo->prepare("UPDATE inbound_bank_receipts SET status = 'reconciled' WHERE id = ? AND tenant_id = ?")->execute([(int)$p['inbound_id'], (string)$activeTid]);
                } catch (Throwable $e) {}
            }
        }
    }
    if (!empty($matchedIds)) {
        agRunAtomic($pdo, function() use ($pdo, $activeTid, $sourceType, $matchedIds, $matchedRefs) {
            $inPh = implode(',', array_fill(0, count($matchedIds), '?'));
            $params = array_merge([$sourceType, $activeTid], $matchedIds);
            $pdo->prepare("UPDATE takeed_receipt_meta SET verify_state = 'bank_confirmed', verify_source = ? WHERE tenant_id = ? AND id IN ($inPh)")->execute($params);
            agSealEvent($pdo, $activeTid, 'takeed', 'bank_reconciled', 'info', 'محرك المطابقة الآلي', 'مطابقة بنكية آلية لعدد ' . count($matchedIds) . ' إشعار: ' . implode(',', array_slice($matchedRefs, 0, 5)), 0);
        });
    }
    echo json_encode([
        'success' => true,
        'matched_count' => count($matchedIds),
        'matched_refs' => $matchedRefs,
        'remaining_pending' => max(0, count($pending) - count($matchedIds))
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'bulk_export_to_accounts') {
    $dateF = trim((string)($jsonBody['date'] ?? date('Y-m-d')));
    $onlyConfirmed = !empty($jsonBody['only_confirmed']);
    $cond = $onlyConfirmed ? "verify_state = 'bank_confirmed'" : "verify_state IN ('bank_confirmed','pending_bank')";
    $stB = $pdo->prepare("SELECT * FROM takeed_receipt_meta WHERE tenant_id = ? AND DATE(created_at) = ? AND $cond ORDER BY id ASC");
    $stB->execute([$activeTid, $dateF]);
    $list = $stB->fetchAll(PDO::FETCH_ASSOC);
    $exportedCount = 0;
    $exportedSum = 0.0;
    $batchCode = 'TK-ACC-' . date('Ymd-His');
    foreach ($list as $rw) {
        $vNo = 'TKV-' . $rw['id'] . '-' . substr(preg_replace('/[^A-Z0-9]/', '', $rw['transfer_no']), -5);
        $pdo->prepare("UPDATE takeed_receipt_meta SET verify_state = 'erp_posted', verify_source = COALESCE(verify_source, 'bulk_accounts_export'), notes = CONCAT(COALESCE(notes,''), ' [دفعة حسابات: ', ?, ']') WHERE id = ? AND tenant_id = ?")
            ->execute([$batchCode, (int)$rw['id'], $activeTid]);
        if (!empty($rw['inbound_id'])) {
            try {
                $pdo->prepare("UPDATE inbound_bank_receipts SET status = 'verified', voucher_no = ? WHERE id = ? AND tenant_id = ?")
                    ->execute([$vNo, (int)$rw['inbound_id'], (string)$activeTid]);
            } catch (Throwable $e) {}
        }
        $exportedCount++;
        $exportedSum += (float)$rw['amount'];
    }
    $sealHash = strtoupper(substr(hash('sha256', $activeTid . '|' . $batchCode . '|' . $exportedCount . '|' . $exportedSum), 0, 16));
    echo json_encode([
        'success' => true,
        'batch_code' => $batchCode,
        'exported_count' => $exportedCount,
        'exported_sum' => round($exportedSum, 2),
        'governance_seal' => $sealHash
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'approve_to_erp') {
    $id = (int)($jsonBody['id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM takeed_receipt_meta WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$id, $activeTid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        echo json_encode(['success' => false, 'error' => 'الإشعار غير موجود'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $vNoAuto = agRunAtomic($pdo, function() use ($pdo, $activeTid, $id, $row) {
        $pdo->prepare("UPDATE takeed_receipt_meta SET verify_state = 'erp_posted', verify_source = COALESCE(verify_source, 'manual_audit') WHERE id = ? AND tenant_id = ?")->execute([$id, $activeTid]);
        $vNo = 'TKV-' . $id . '-' . substr(preg_replace('/[^A-Z0-9]/', '', (string)$row['transfer_no']), -5);
        if (!empty($row['inbound_id'])) {
            try { $pdo->prepare("UPDATE inbound_bank_receipts SET status = 'verified', voucher_no = ? WHERE id = ? AND tenant_id = ?")->execute([$vNo, (int)$row['inbound_id'], (string)$activeTid]); } catch (Throwable $e) {}
        }
        // Auto Double-Entry GL Voucher (Skip cashier_pos since Cashier already posted bankTransfers to sales_invoices!)
        if (($row['capture_mode'] ?? '') !== 'cashier_pos' && (float)$row['amount'] > 0) {
            $glRc = ['id' => $vNo, 'voucherNo' => $vNo, 'date' => date('Y-m-d'), 'time' => date('H:i'), 'currency' => $row['currency'] ?: 'SDG', 'amount' => (float)$row['amount'], 'amountLocal' => (float)$row['amount'], 'fromAccount' => $row['customer_name'] ?: 'عميل تحويل', 'toAccount' => 'bank-001', 'transferNo' => $row['transfer_no'], 'inboundReceiptId' => $row['inbound_id'], 'notes' => 'ترحيل آلي من تأكيد #' . $row['transfer_no'] . ' (' . $row['bank_label'] . ')', 'source' => 'takeed_auto_gl', 'deleted' => false];
            try { $pdo->prepare("INSERT INTO single_receipts (tenant_id, data) VALUES (?, ?)")->execute([$activeTid, json_encode($glRc, JSON_UNESCAPED_UNICODE)]); } catch (Throwable $e) {}
        }
        agSealEvent($pdo, $activeTid, 'takeed', 'erp_approved', 'info', 'المراجعة المالية', 'اعتماد وترحيل آلي للأستاذ العام لإشعار #' . $row['transfer_no'] . ' [' . $vNo . ']', (float)$row['amount']);
        return $vNo;
    });
    echo json_encode(['success' => true, 'gl_voucher_no' => $vNoAuto, 'voucher_url' => 'mobile-voucher.php?prefill_ref=' . rawurlencode($row['transfer_no']) . '&prefill_amt=' . rawurlencode((string)$row['amount']) . '&prefill_cust=' . rawurlencode((string)$row['customer_name'])], JSON_UNESCAPED_UNICODE);
    exit;
}

// DASHBOARD: 4-State Harvest + By-Bank + Esh3ark-style Branch & Cashier Shift Leaderboard
$dateFilter = trim((string)($_GET['date'] ?? date('Y-m-d')));
$branchFilter = trim((string)($_GET['branch'] ?? ''));
$qSearch = trim((string)($_GET['q'] ?? ''));

$sql = "SELECT * FROM takeed_receipt_meta WHERE tenant_id = ?";
$args = [$activeTid];
if ($dateFilter !== '' && $dateFilter !== 'all') {
    $sql .= " AND DATE(created_at) = ?";
    $args[] = $dateFilter;
}
if ($branchFilter !== '' && $branchFilter !== 'all') {
    $sql .= " AND branch_name = ?";
    $args[] = $branchFilter;
}
if ($qSearch !== '') {
    $sql .= " AND (transfer_no LIKE ? OR customer_name LIKE ? OR cashier_name LIKE ?)";
    $like = '%' . $qSearch . '%';
    $args[] = $like; $args[] = $like; $args[] = $like;
}
$sql .= " ORDER BY id DESC LIMIT 120";
$stList = $pdo->prepare($sql);
$stList->execute($args);
$rows = $stList->fetchAll(PDO::FETCH_ASSOC);

$totAll = 0; $totConfirmed = 0; $totPending = 0; $totReview = 0;
$cntConfirmed = 0; $cntPending = 0; $cntReview = 0;
$byBank = []; $byBranch = []; $byCashier = [];

foreach ($rows as $r) {
    $amt = (float)$r['amount'];
    $stV = (string)$r['verify_state'];
    if ($stV !== 'duplicate_blocked') $totAll += $amt;
    if ($stV === 'bank_confirmed' || $stV === 'erp_posted') { $totConfirmed += $amt; $cntConfirmed++; }
    elseif ($stV === 'needs_review' || !$r['beneficiary_ok']) { $totReview += $amt; $cntReview++; }
    else { $totPending += $amt; $cntPending++; }

    $bk = $r['bank_label'] ?: 'بنك الخرطوم (بنكك)';
    if (!isset($byBank[$bk])) $byBank[$bk] = ['label' => $bk, 'total' => 0, 'count' => 0];
    $byBank[$bk]['total'] += $amt; $byBank[$bk]['count']++;

    $br = $r['branch_name'] ?: 'الفرع الرئيسي';
    if (!isset($byBranch[$br])) $byBranch[$br] = ['branch' => $br, 'total' => 0, 'count' => 0, 'confirmed' => 0];
    $byBranch[$br]['total'] += $amt; $byBranch[$br]['count']++;
    if ($stV === 'bank_confirmed' || $stV === 'erp_posted') $byBranch[$br]['confirmed'] += $amt;

    $cs = ($r['cashier_name'] ?: 'الكاشير') . ' (' . ($r['shift_name'] ?: 'صباحية') . ')';
    if (!isset($byCashier[$cs])) $byCashier[$cs] = ['cashier' => $cs, 'branch' => $br, 'total' => 0, 'count' => 0];
    $byCashier[$cs]['total'] += $amt; $byCashier[$cs]['count']++;
}

$stCust = $pdo->prepare("SELECT * FROM takeed_custody_ledger WHERE tenant_id = ? AND is_cleared = 0 ORDER BY id DESC LIMIT 60");
$stCust->execute([$activeTid]);
$custRows = $stCust->fetchAll(PDO::FETCH_ASSOC);
$cIn = 0.0; $cOut = 0.0;
foreach ($custRows as $cr) { if ($cr['entry_type'] === 'advance_in') $cIn += (float)$cr['amount']; else $cOut += (float)$cr['amount']; }

echo json_encode([
    'success' => true,
    'tenant_id' => $activeTid,
    'date' => $dateFilter,
    'custody' => ['in_total' => round($cIn, 2), 'out_total' => round($cOut, 2), 'remaining' => round($cIn - $cOut, 2), 'items' => $custRows],
    'summary' => [
        'total_harvest' => round($totAll, 2),
        'confirmed_total' => round($totConfirmed, 2),
        'confirmed_count' => $cntConfirmed,
        'pending_total' => round($totPending, 2),
        'pending_count' => $cntPending,
        'review_total' => round($totReview, 2),
        'review_count' => $cntReview,
        'total_count' => count($rows)
    ],
    'by_bank' => array_values($byBank),
    'by_branch' => array_values($byBranch),
    'by_cashier' => array_values($byCashier),
    'registered_accounts' => takeedGetRegisteredAccounts($pdo, $activeTid),
    'auto_webhook_token' => takeedSignToken($activeTid, 'AUTO_BANK_HOOK', 'OWNER', '24H'),
    'receipts' => $rows
], JSON_UNESCAPED_UNICODE);
