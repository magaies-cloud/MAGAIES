<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/ai-config.php';
$pdo = null;
try {
    if (file_exists(__DIR__ . '/db.php')) {
        require_once __DIR__ . '/db.php';
        if (function_exists('getDBConnection')) getDBConnection();
    }
} catch (Throwable $e) {}
if (!($pdo instanceof PDO)) {
    try {
    if (file_exists(__DIR__ . '/config/database.php')) {
        require_once __DIR__ . '/config/database.php';
        if (isset($db) && $db instanceof PDO) $pdo = $db;
        elseif (class_exists('Database')) { $dObj = new Database(); $pdo = $dObj->getConnection(); }
    }
    if (!$pdo) {
        $envPath = __DIR__ . '/../.env';
        $cfg = ['DB_HOST' => '127.0.0.1', 'DB_NAME' => 'magaies_db', 'DB_USER' => 'root', 'DB_PASS' => ''];
        if (file_exists($envPath)) {
            foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ln) {
                $ln = trim($ln);
                if ($ln === '' || $ln[0] === '#' || strpos($ln, '=') === false) continue;
                [$k, $v] = explode('=', $ln, 2);
                $cfg[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
            }
        }
        $pdo = new PDO("mysql:host={$cfg['DB_HOST']};dbname={$cfg['DB_NAME']};charset=utf8mb4", $cfg['DB_USER'], $cfg['DB_PASS'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
    }
} catch (Throwable $e) {
    $pdo = null;
}
}

$action = $_GET['action'] ?? ($_POST['action'] ?? 'entitlements');
$raw = file_get_contents('php://input');
$input = $raw ? (json_decode($raw, true) ?: []) : [];
if (!empty($input['action'])) $action = $input['action'];

$tenantId = (int)($_GET['tenant_id'] ?? ($input['tenant_id'] ?? ($_SERVER['HTTP_X_TENANT_ID'] ?? 0)));

if ($action === 'entitlements') {
    $matrix = getTenantPackageMatrix($pdo, $tenantId);
    $tenantStatus = 'active';
    $maxUsers = 0;
    if ($pdo && $tenantId > 0) {
        try {
            $st = $pdo->prepare("SELECT status, max_users, company_name FROM tenants WHERE id = ? LIMIT 1");
            $st->execute([$tenantId]);
            $tRow = $st->fetch(PDO::FETCH_ASSOC);
            if ($tRow) {
                $tenantStatus = $tRow['status'] ?? 'active';
                $maxUsers = (int)($tRow['max_users'] ?? 0);
            }
        } catch (Throwable $e) {}
    }
    echo json_encode([
        'success' => true,
        'tenant_id' => $tenantId,
        'status' => $tenantStatus,
        'max_users' => $maxUsers,
        'matrix' => $matrix
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'ai_parse_prompt') {
    $prompt = trim((string)($input['prompt'] ?? ''));
    if ($prompt === '') {
        echo json_encode(['success' => false, 'error' => 'النص مطلوب'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $aiRes = null;
    if ($pdo) {
        $access = resolveTenantGeminiKeyAndQuota($pdo, $tenantId, '');
        $apiKey = trim((string)($access['api_key'] ?? ''));
        if ($apiKey !== '' && empty($access['blocked'])) {
            $sysPrompt = "أنت خبير حوكمة وصلاحيات أنظمة ERP المحاسبية. حوّل وصف المدير العربي إلى JSON فقط بدون أي شرح أو علامات markdown بالشكل التالي:\n"
                . "{\"roleTitle\":\"اسم الوظيفة\",\"securityLevel\":4,\"categories\":[\"sales\",\"purchase\",\"inventory\",\"accounting\",\"reports\",\"dashboard\",\"master_data\"],\"allowActions\":{\"new\":true,\"save\":true,\"edit\":false,\"delete\":false,\"print\":true,\"preview\":true,\"share\":true},\"hideCosts\":true,\"hideBalances\":false,\"preventNegativeStock\":true,\"maxDiscountPercent\":0,\"maxInvoiceAmount\":0,\"creditRequestOnly\":true,\"summary\":\"ملخص عربي قصير لما تم ضبطه\"}";
            $payload = [
                'contents' => [['parts' => [['text' => $sysPrompt . "\n\nطلب المدير: " . $prompt]]]],
                'generationConfig' => ['temperature' => 0.1, 'maxOutputTokens' => 600]
            ];
            $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . urlencode($apiKey));
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
                CURLOPT_TIMEOUT => 7
            ]);
            $resp = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($resp && $code >= 200 && $code < 300) {
                $j = json_decode($resp, true);
                $txt = $j['candidates'][0]['content']['parts'][0]['text'] ?? '';
                $txt = preg_replace('/^```json\s*|\s*```$/i', '', trim($txt));
                $parsed = json_decode($txt, true);
                if (is_array($parsed) && isset($parsed['categories'])) {
                    $aiRes = $parsed;
                }
            }
        }
    }

    echo json_encode(['success' => true, 'ai_enhanced' => ($aiRes !== null), 'parsed' => $aiRes], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($pdo && in_array($action, ['list_events', 'submit_event', 'resolve_event', 'ai_risk_forecast', 'send_2fa_otp', 'verify_2fa_otp'], true)) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS tenant_ai_governance_events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT NOT NULL,
        event_type VARCHAR(30) NOT NULL DEFAULT 'escalation',
        user_id VARCHAR(80) NOT NULL DEFAULT '',
        username VARCHAR(120) NOT NULL DEFAULT '',
        title VARCHAR(255) NOT NULL DEFAULT '',
        details_json TEXT DEFAULT NULL,
        risk_score INT NOT NULL DEFAULT 50,
        status VARCHAR(25) NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_t_status (tenant_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if ($action === 'send_2fa_otp') {
        $otp = (string)random_int(100000, 999999);
        $uid = (string)($input['user_id'] ?? 'admin');
        $st = $pdo->prepare("INSERT INTO tenant_ai_governance_events (tenant_id, event_type, user_id, username, title, details_json, risk_score, status) VALUES (?, 'stepup_otp', ?, ?, 'رمز توثيق ثنائي للعمليات الحساسة', ?, 10, 'pending')");
        $st->execute([$tenantId, $uid, (string)($input['username'] ?? ''), json_encode(['otp_hash' => hash('sha256', $otp), 'exp' => time() + 300])]);
        echo json_encode(['success' => true, 'challenge_id' => (int)$pdo->lastInsertId(), 'otp_preview_local' => $otp], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'verify_2fa_otp') {
        $cid = (int)($input['challenge_id'] ?? 0);
        $code = trim((string)($input['code'] ?? ''));
        $st = $pdo->prepare("SELECT id, details_json FROM tenant_ai_governance_events WHERE id = ? AND tenant_id = ? AND event_type = 'stepup_otp' AND status = 'pending' LIMIT 1");
        $st->execute([$cid, $tenantId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        $det = $row ? (json_decode($row['details_json'] ?? '{}', true) ?: []) : [];
        $ok = !empty($det['otp_hash']) && (($det['exp'] ?? 0) >= time()) && hash_equals($det['otp_hash'], hash('sha256', $code));
        if ($ok) $pdo->prepare("UPDATE tenant_ai_governance_events SET status = 'approved' WHERE id = ?")->execute([$cid]);
        echo json_encode(['success' => $ok, 'error' => $ok ? '' : 'رمز التحقق غير صحيح أو منتهي'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'list_events') {
        $st = $pdo->prepare("SELECT * FROM tenant_ai_governance_events WHERE tenant_id = ? ORDER BY id DESC LIMIT 40");
        $st->execute([$tenantId]);
        echo json_encode(['success' => true, 'events' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'submit_event') {
        $evType = in_array(($input['event_type'] ?? ''), ['escalation', 'anomaly_freeze'], true) ? $input['event_type'] : 'escalation';
        $st = $pdo->prepare("INSERT INTO tenant_ai_governance_events (tenant_id, event_type, user_id, username, title, details_json, risk_score, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $st->execute([
            $tenantId, $evType, (string)($input['user_id'] ?? ''), (string)($input['username'] ?? ''),
            (string)($input['title'] ?? 'حدث حوكمة ذكي'), json_encode($input['details'] ?? [], JSON_UNESCAPED_UNICODE),
            (int)($input['risk_score'] ?? 75), $evType === 'anomaly_freeze' ? 'frozen' : 'pending'
        ]);
        echo json_encode(['success' => true, 'id' => (int)$pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'resolve_event') {
        $evId = (int)($input['event_id'] ?? 0);
        $newSt = in_array(($input['status'] ?? ''), ['approved', 'rejected', 'resolved'], true) ? $input['status'] : 'resolved';
        $st = $pdo->prepare("UPDATE tenant_ai_governance_events SET status = ? WHERE id = ? AND tenant_id = ?");
        $st->execute([$newSt, $evId, $tenantId]);
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($action === 'ai_risk_forecast') {
        $summaryIn = trim((string)($input['summary'] ?? ''));
        $forecast = 'المحرك التنبؤي نشط: الطيار الآلي يراقب معدلات الحذف والتصدير وتجاوز السقوف المالية لحظياً، ويجمد أي نشاط شاذ تلقائياً قبل وقوع الاختراق.';
        $access = resolveTenantGeminiKeyAndQuota($pdo, $tenantId, '');
        $apiKey = trim((string)($access['api_key'] ?? ''));
        if ($apiKey !== '' && empty($access['blocked']) && $summaryIn !== '') {
            $pl = ['contents' => [['parts' => [['text' => "أنت مستشار أمن سيبراني وحوكمة مالية لنظام ERP. قدم تشخيصاً تنبؤياً عربياً موجزاً جداً (3 نقاط عملية قصيرة) بناءً على هذه البيانات:\n" . $summaryIn]]]], 'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 350]];
            $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . urlencode($apiKey));
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($pl, JSON_UNESCAPED_UNICODE), CURLOPT_TIMEOUT => 6]);
            $r = curl_exec($ch); $c = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
            if ($r && $c >= 200 && $c < 300) {
                $j = json_decode($r, true);
                $t = trim($j['candidates'][0]['content']['parts'][0]['text'] ?? '');
                if ($t !== '') $forecast = $t;
            }
        }
        echo json_encode(['success' => true, 'forecast' => $forecast], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$defaultMasterContract = [
    'ultra_anchor_usd' => 300,
    'ratios' => ['free' => 0, 'lite' => 8, 'core' => 16, 'smart' => 32, 'pro' => 58, 'ultra' => 100],
    'mobile_ratios' => ['free' => 0, 'lite' => 5, 'smart' => 12, 'pro' => 18, 'ultra' => 25],
    'cycles' => [
        'monthly'     => ['enabled' => true, 'mult' => 1.0,  'label' => 'شهري'],
        'semiannual'  => ['enabled' => true, 'mult' => 5.4,  'label' => 'نصف سنوي (-10%)'],
        'annual'      => ['enabled' => true, 'mult' => 9.6,  'label' => 'سنوي (-20%)'],
        'five_years'  => ['enabled' => true, 'mult' => 33.0, 'label' => 'ترخيص 5 سنوات (-45%)'],
        'perpetual'   => ['enabled' => true, 'mult' => 36.0, 'label' => 'ترخيص دائم (دفعة واحدة)']
    ],
    'default_currency' => 'USD',
    'hide_prices_from_tenants' => false,
    'market_preset' => 'global',
    'feature_overrides' => []
];

function ensurePromoTrialsTable($pdo) {
    if (!$pdo) return false;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS tenant_promo_trials (
            id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, feature_id VARCHAR(80) NOT NULL,
            feature_title VARCHAR(180) DEFAULT '', target_tier VARCHAR(40) DEFAULT 'smart',
            discount_pct INT DEFAULT 20, promo_message TEXT, expires_at DATETIME NOT NULL,
            status VARCHAR(20) DEFAULT 'active', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pt_tid (tenant_id, status, expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        return true;
    } catch (Throwable $e) { return false; }
}

if ($action === 'get_master_contract') {
    $cfg = $defaultMasterContract;
    if ($pdo) {
        try {
            $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = 'alsaytara_master_contract_2027' LIMIT 1");
            $st->execute();
            $rawVal = $st->fetchColumn();
            if ($rawVal) {
                $dec = json_decode($rawVal, true);
                if (is_array($dec)) $cfg = array_replace_recursive($cfg, $dec);
            }
        } catch (Throwable $e) {}
    }
    echo json_encode(['success' => true, 'master_contract' => $cfg], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save_master_contract' && $pdo) {
    $prevOverrides = [];
    try {
        $stPrev = $pdo->query("SELECT setting_value FROM global_settings WHERE setting_key = 'alsaytara_master_contract_2027' LIMIT 1");
        if ($stPrev && ($rv = $stPrev->fetchColumn())) { $d = json_decode($rv, true); if (!empty($d['feature_overrides']) && is_array($d['feature_overrides'])) $prevOverrides = $d['feature_overrides']; }
    } catch (Throwable $e) {}
    $newCfg = is_array($input['master_contract'] ?? null) ? array_replace_recursive($defaultMasterContract, $input['master_contract']) : $defaultMasterContract;
    if (empty($input['master_contract']['feature_overrides']) && !empty($prevOverrides)) $newCfg['feature_overrides'] = $prevOverrides;
    $newCfg['ultra_anchor_usd'] = max(1, (float)($newCfg['ultra_anchor_usd'] ?? 300));
    $jsonVal = json_encode($newCfg, JSON_UNESCAPED_UNICODE);
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS global_settings (setting_key VARCHAR(120) PRIMARY KEY, setting_value LONGTEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $st = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('alsaytara_master_contract_2027', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $st->execute([$jsonVal]);
        echo json_encode(['success' => true, 'master_contract' => $newCfg], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($action === 'tenant_contract') {
    $masterContract = $defaultMasterContract;
    if ($pdo) {
        try {
            $stM = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = 'alsaytara_master_contract_2027' LIMIT 1");
            $stM->execute();
            if ($rv = $stM->fetchColumn()) { $d = json_decode($rv, true); if (is_array($d)) $masterContract = array_replace_recursive($masterContract, $d); }
        } catch (Throwable $e) {}
    }
    $matrix = getTenantPackageMatrix($pdo, $tenantId);
    $aiCfg = getTenantAiConfig($pdo, $tenantId);
    $info = ['company_name' => 'مؤسستك الحالية', 'subdomain' => '', 'status' => 'active', 'valid_until' => '', 'max_users' => 5, 'max_storage' => 10, 'plan_id' => 1, 'active_users' => 1, 'pending_upgrades' => []];
    if ($pdo && $tenantId > 0) {
        try {
            $st = $pdo->prepare("SELECT company_name, subdomain, status, valid_until, max_users, max_storage, plan_id FROM tenants WHERE id = ? LIMIT 1");
            $st->execute([$tenantId]);
            if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $info = array_merge($info, $r);
            }
            $stU = $pdo->prepare("SELECT COUNT(*) FROM users WHERE tenant_id = ? AND (status IS NULL OR status != 'inactive')");
            $stU->execute([$tenantId]);
            $info['active_users'] = (int)$stU->fetchColumn();
            $pdo->exec("CREATE TABLE IF NOT EXISTS tenant_upgrade_requests (
                id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, company_name VARCHAR(200) DEFAULT '',
                target_tier VARCHAR(60) NOT NULL, billing_cycle VARCHAR(20) DEFAULT 'monthly', currency VARCHAR(10) DEFAULT 'USD',
                addons_json TEXT, counters_json TEXT, total_amount DECIMAL(14,2) DEFAULT 0,
                notes TEXT, status VARCHAR(25) DEFAULT 'pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_up_t (tenant_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $stUp = $pdo->prepare("SELECT id, target_tier, billing_cycle, currency, total_amount, status, created_at FROM tenant_upgrade_requests WHERE tenant_id = ? ORDER BY id DESC LIMIT 5");
            $stUp->execute([$tenantId]);
            $info['pending_upgrades'] = $stUp->fetchAll(PDO::FETCH_ASSOC);
            if (ensurePromoTrialsTable($pdo)) {
                $stPr = $pdo->prepare("SELECT id, feature_id, feature_title, target_tier, discount_pct, promo_message, expires_at FROM tenant_promo_trials WHERE tenant_id = ? AND status = 'active' AND expires_at > NOW() ORDER BY id DESC");
                $stPr->execute([$tenantId]);
                $info['active_promo_trials'] = $stPr->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Throwable $e) {}
    }
    $info['verified_files'] = [];
    $rootDir = realpath(__DIR__ . '/..');
    if ($rootDir) {
        foreach (glob($rootDir . '/*.php') ?: [] as $fp) {
            $bn = basename($fp);
            if ($bn === 'under-development.php' || @filesize($fp) < 1200) continue;
            $headChunk = @file_get_contents($fp, false, null, 0, 900) ?: '';
            if (stripos($headChunk, 'under-development.php') !== false) continue;
            $info['verified_files'][] = $bn;
        }
    }
    $tenantOverrides = [];
    if ($pdo && $tenantId > 0) {
        try {
            $stOv = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
            $stOv->execute(['alsaytara_tenant_ov_' . $tenantId]);
            if ($rvOv = $stOv->fetchColumn()) { $dOv = json_decode($rvOv, true); if (is_array($dOv)) $tenantOverrides = $dOv; }
        } catch (Throwable $e) {}
    }
    echo json_encode(['success' => true, 'tenant_id' => $tenantId, 'master_contract' => $masterContract, 'tenant_feature_overrides' => $tenantOverrides, 'contract' => $info, 'matrix' => $matrix, 'ai' => ['ocr_quota_limit' => $aiCfg['ocr_quota_limit'], 'ocr_quota_used' => $aiCfg['ocr_quota_used'], 'ai_mode' => $aiCfg['ai_mode']]], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'submit_upgrade_request' && $pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS tenant_upgrade_requests (
        id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, company_name VARCHAR(200) DEFAULT '',
        target_tier VARCHAR(60) NOT NULL, billing_cycle VARCHAR(20) DEFAULT 'monthly', currency VARCHAR(10) DEFAULT 'USD',
        device_access VARCHAR(20) DEFAULT 'both', contract_hash VARCHAR(64) DEFAULT '',
        addons_json TEXT, counters_json TEXT, total_amount DECIMAL(14,2) DEFAULT 0,
        notes TEXT, status VARCHAR(25) DEFAULT 'pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_up_t (tenant_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    try { $pdo->exec("ALTER TABLE tenant_upgrade_requests ADD COLUMN device_access VARCHAR(20) DEFAULT 'both'"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE tenant_upgrade_requests ADD COLUMN contract_hash VARCHAR(64) DEFAULT ''"); } catch (Throwable $e) {}

    $tierMap = ['free' => 0, 'lite' => 19, 'core' => 39, 'smart' => 79, 'pro' => 149, 'ultra' => 299];
    $devMultMap = ['mobile_only' => 0.65, 'desktop_only' => 0.80, 'both' => 1.0];
    $targetTier = isset($tierMap[$input['target_tier'] ?? '']) ? $input['target_tier'] : 'smart';
    $devMode = isset($devMultMap[$input['device_access'] ?? '']) ? $input['device_access'] : 'both';
    $cycle = ($input['billing_cycle'] ?? 'monthly') === 'annual' ? 'annual' : 'monthly';
    $cur = in_array(($input['currency'] ?? 'USD'), ['USD','SAR','AED','OMR','EGP','SDG'], true) ? $input['currency'] : 'USD';
    $addons = is_array($input['addons'] ?? null) ? array_values($input['addons']) : [];
    $counters = is_array($input['counters'] ?? null) ? $input['counters'] : [];
    $amount = max(0, (float)($input['total_amount'] ?? 0));
    $hashPayload = json_encode(['t' => $tenantId, 'tier' => $targetTier, 'dev' => $devMode, 'cyc' => $cycle, 'cur' => $cur, 'amt' => $amount, 'add' => $addons, 'cnt' => $counters]);
    $contractHash = hash('sha256', $hashPayload . '|ALSAYTARA_GOV_2027');

    $st = $pdo->prepare("INSERT INTO tenant_upgrade_requests (tenant_id, company_name, target_tier, billing_cycle, currency, device_access, contract_hash, addons_json, counters_json, total_amount, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
    $st->execute([$tenantId, (string)($input['company_name'] ?? ''), $targetTier, $cycle, $cur, $devMode, $contractHash, json_encode($addons, JSON_UNESCAPED_UNICODE), json_encode($counters, JSON_UNESCAPED_UNICODE), $amount, (string)($input['notes'] ?? '')]);
    echo json_encode(['success' => true, 'request_id' => (int)$pdo->lastInsertId(), 'contract_hash' => substr($contractHash, 0, 16)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'list_upgrade_requests' && $pdo) {
    try {
        $rows = $pdo->query("SELECT * FROM tenant_upgrade_requests ORDER BY id DESC LIMIT 40")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'requests' => $rows], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        echo json_encode(['success' => true, 'requests' => []], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($action === 'approve_upgrade_request' && $pdo) {
    $reqId = (int)($input['request_id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM tenant_upgrade_requests WHERE id = ? LIMIT 1");
    $st->execute([$reqId]);
    $req = $st->fetch(PDO::FETCH_ASSOC);
    if (!$req) { echo json_encode(['success' => false, 'error' => 'الطلب غير موجود'], JSON_UNESCAPED_UNICODE); exit; }
    $tid = (int)$req['tenant_id'];
    $tierPresets = [
        'free'  => ['ops' => 1, 'rep' => 1, 'alr' => 1, 'oAi' => 0, 'rAi' => 0, 'aAi' => 0, 'u' => 1,  'ocr' => 20],
        'lite'  => ['ops' => 1, 'rep' => 1, 'alr' => 1, 'oAi' => 0, 'rAi' => 0, 'aAi' => 0, 'u' => 2,  'ocr' => 100],
        'core'  => ['ops' => 1, 'rep' => 2, 'alr' => 1, 'oAi' => 0, 'rAi' => 0, 'aAi' => 0, 'u' => 5,  'ocr' => 250],
        'smart' => ['ops' => 2, 'rep' => 2, 'alr' => 2, 'oAi' => 1, 'rAi' => 0, 'aAi' => 0, 'u' => 10, 'ocr' => 1000],
        'pro'   => ['ops' => 3, 'rep' => 3, 'alr' => 2, 'oAi' => 1, 'rAi' => 1, 'aAi' => 0, 'u' => 25, 'ocr' => 3500],
        'ultra' => ['ops' => 3, 'rep' => 3, 'alr' => 3, 'oAi' => 1, 'rAi' => 1, 'aAi' => 1, 'u' => 100,'ocr' => -1]
    ];
    $p = $tierPresets[$req['target_tier']] ?? $tierPresets['smart'];
    $cnt = json_decode($req['counters_json'] ?? '{}', true) ?: [];
    $finalUsers = $p['u'] + max(0, (int)($cnt['extra_users'] ?? 0));
    $finalOcr = ($p['ocr'] < 0) ? -1 : ($p['ocr'] + max(0, (int)($cnt['extra_ocr'] ?? 0)) * 1000);
    saveTenantPackageMatrix($pdo, $tid, [
        'device_access' => $req['device_access'] ?: 'both',
        'ops_level' => $p['ops'], 'ops_ai' => $p['oAi'],
        'reports_level' => $p['rep'], 'reports_ai' => $p['rAi'],
        'alerts_level' => $p['alr'], 'alerts_ai' => $p['aAi']
    ]);
    $pdo->prepare("UPDATE tenants SET max_users = ?, status = 'active' WHERE id = ?")->execute([$finalUsers, $tid]);
    if (ensureTenantAiQuotaTable($pdo)) {
        $pdo->prepare("INSERT INTO tenant_ai_quotas (tenant_id, ai_mode, ocr_quota_limit) VALUES (?, 'hybrid', ?) ON DUPLICATE KEY UPDATE ocr_quota_limit = VALUES(ocr_quota_limit)")->execute([$tid, $finalOcr]);
    }
    $pdo->prepare("UPDATE tenant_upgrade_requests SET status = 'approved' WHERE id = ?")->execute([$reqId]);
    echo json_encode(['success' => true, 'provisioned' => true, 'max_users' => $finalUsers, 'device_access' => $req['device_access'] ?: 'both'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'ai_recommend_tier') {
    $desc = trim((string)($input['prompt'] ?? ''));
    $tier = 'smart'; $addons = []; $wh = 0; $usr = 0; $ocr = 0;
    $reason = 'باقة «السيطرة سمارت ⭐» هي الأعلى عائداً لنشاطك لأنها تجمع المستويات المتقدمة مع قراءة الإشعارات OCR وواتساب المدير.';
    if (preg_match('/كبير|مجموعة|فروع متعددة|شركة قابضة|ألترا|مفتوح|حارس|تصنيع|تخليص|تجميد/u', $desc)) {
        $tier = 'ultra'; $reason = 'بناءً على تعقيد نشاطك ومتطلبات الحوكمة والتوسع، نوصي بقمة المنظومة «السيطرة ألترا 👑» مع الحارس الأمين الكامل (40 مؤشراً) وCFO AI.';
    } elseif (preg_match('/جملة|توزيع|برو|مراكز كلفة|عملاء|بوابة|اقساط|تقسيط|صلاحية|سيريال/u', $desc)) {
        $tier = 'pro'; $reason = 'لنشاط التوزيع والجملة والرقابة المالية المتقدمة، باقة «السيطرة برو» تمنحك العمليات والتقارير الشاملة وبوابة العملاء مع AI مدمج.';
    } elseif (preg_match('/محل صغير|بقالة|بسيط|مبتدئ|لايت|فردي|مخزن واحد/u', $desc)) {
        $tier = 'lite'; $reason = 'للانطلاق السريع بأقل تكلفة تشغيلية، ابدأ بـ «السيطرة لايت» ويمكنك إضافة أي ميزة مفردة لاحقاً بضغطة زر.';
    }
    if (preg_match('/صلاحية|انتهاء|أدوية|أغذية|مواد غذائية/u', $desc)) $addons[] = 'expiry_batch';
    if (preg_match('/سيريال|إلكترونيات|جوالات|أجهزة/u', $desc)) $addons[] = 'serial_numbers';
    if (preg_match('/تقسيط|أقساط/u', $desc)) $addons[] = 'installments';
    if (preg_match('/رواتب|موظفين/u', $desc)) $addons[] = 'payroll';
    if (preg_match('/نقل|شاحنات|توصيل/u', $desc)) $addons[] = 'logistics_fleet';
    if (preg_match('/(\d+)\s*(?:مخزن|مخازن|مستودع|مستودعات)/u', $desc, $m)) { $wh = max(0, (int)$m[1] - 10); }
    if (preg_match('/(\d+)\s*(?:موظف|موظفين|مستخدم|مستخدمين|مندوب)/u', $desc, $m2)) { $usr = max(0, (int)$m2[1] - 10); }
    echo json_encode(['success' => true, 'recommendation' => ['tier' => $tier, 'addons' => array_values(array_unique($addons)), 'extra_warehouses' => $wh, 'extra_users' => $usr, 'extra_ocr' => $ocr, 'reason' => $reason]], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'assign_tenant_tier' && $pdo) {
    $tid = (int)($input['target_tenant_id'] ?? $tenantId);
    $tierKey = (string)($input['target_tier'] ?? 'smart');
    $devMode = in_array(($input['device_access'] ?? 'both'), ['mobile_only','desktop_only','both'], true) ? $input['device_access'] : 'both';
    $presets = [
        'free'  => ['ops' => 1, 'rep' => 1, 'alr' => 1, 'oAi' => 0, 'rAi' => 0, 'aAi' => 0, 'u' => 1,  'ocr' => 20],
        'lite'  => ['ops' => 1, 'rep' => 1, 'alr' => 1, 'oAi' => 0, 'rAi' => 0, 'aAi' => 0, 'u' => 2,  'ocr' => 100],
        'core'  => ['ops' => 1, 'rep' => 2, 'alr' => 1, 'oAi' => 0, 'rAi' => 0, 'aAi' => 0, 'u' => 5,  'ocr' => 250],
        'smart' => ['ops' => 2, 'rep' => 2, 'alr' => 2, 'oAi' => 1, 'rAi' => 0, 'aAi' => 0, 'u' => 10, 'ocr' => 1000],
        'pro'   => ['ops' => 3, 'rep' => 3, 'alr' => 2, 'oAi' => 1, 'rAi' => 1, 'aAi' => 0, 'u' => 25, 'ocr' => 3500],
        'ultra' => ['ops' => 3, 'rep' => 3, 'alr' => 3, 'oAi' => 1, 'rAi' => 1, 'aAi' => 1, 'u' => 100,'ocr' => -1]
    ];
    $p = $presets[$tierKey] ?? $presets['smart'];
    saveTenantPackageMatrix($pdo, $tid, ['device_access' => $devMode, 'ops_level' => $p['ops'], 'ops_ai' => $p['oAi'], 'reports_level' => $p['rep'], 'reports_ai' => $p['rAi'], 'alerts_level' => $p['alr'], 'alerts_ai' => $p['aAi']]);
    $pdo->prepare("UPDATE tenants SET max_users = ?, status = 'active' WHERE id = ?")->execute([$p['u'], $tid]);
    if (ensureTenantAiQuotaTable($pdo)) {
        $pdo->prepare("INSERT INTO tenant_ai_quotas (tenant_id, ai_mode, ocr_quota_limit) VALUES (?, 'hybrid', ?) ON DUPLICATE KEY UPDATE ocr_quota_limit = VALUES(ocr_quota_limit)")->execute([$tid, $p['ocr']]);
    }
    echo json_encode(['success' => true, 'tenant_id' => $tid, 'tier' => $tierKey], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save_feature_override' && $pdo) {
    $featId = trim((string)($input['feature_id'] ?? ''));
    $tierKey = trim((string)($input['tier_id'] ?? ''));
    $val = in_array(($input['state_val'] ?? 'ok'), ['ok','ave','no'], true) ? $input['state_val'] : 'ok';
    if ($featId === '' || !in_array($tierKey, ['free','lite','core','smart','pro','ultra'], true)) { echo json_encode(['success' => false, 'error' => 'بيانات غير صالحة'], JSON_UNESCAPED_UNICODE); exit; }
    $cfg = $defaultMasterContract;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS global_settings (setting_key VARCHAR(120) PRIMARY KEY, setting_value LONGTEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $st = $pdo->query("SELECT setting_value FROM global_settings WHERE setting_key = 'alsaytara_master_contract_2027' LIMIT 1");
        if ($st && ($rv = $st->fetchColumn())) { $d = json_decode($rv, true); if (is_array($d)) $cfg = array_replace_recursive($cfg, $d); }
        if (!isset($cfg['feature_overrides']) || !is_array($cfg['feature_overrides'])) $cfg['feature_overrides'] = [];
        if (!isset($cfg['feature_overrides'][$featId])) $cfg['feature_overrides'][$featId] = [];
        $cfg['feature_overrides'][$featId][$tierKey] = $val;
        $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('alsaytara_master_contract_2027', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([json_encode($cfg, JSON_UNESCAPED_UNICODE)]);
        echo json_encode(['success' => true, 'feature_overrides' => $cfg['feature_overrides']], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) { echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE); }
    exit;
}

if ($action === 'ai_analyze_tenants_promos' && $pdo) {
    ensurePromoTrialsTable($pdo);
    $insights = [];
    try {
        $rows = $pdo->query("SELECT t.id, t.company_name, t.max_users, COALESCE(m.ops_level,1) AS ops_l, COALESCE(m.ops_ai,0) AS ops_ai, COALESCE(m.alerts_ai,0) AS alr_ai, COALESCE(q.ocr_quota_used,0) AS ocr_u, COALESCE(q.ocr_quota_limit,100) AS ocr_l, (SELECT COUNT(*) FROM users u WHERE u.tenant_id = t.id) AS u_cnt FROM tenants t LEFT JOIN tenant_package_matrix m ON m.tenant_id = t.id LEFT JOIN tenant_ai_quotas q ON q.tenant_id = t.id ORDER BY t.id DESC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $curTier = ($r['alr_ai'] && $r['ops_l'] >= 3) ? 'ألترا' : (($r['ops_l'] >= 3) ? 'برو' : (($r['ops_ai'] || $r['ops_l'] >= 2) ? 'سمارت' : (($r['max_users'] >= 5) ? 'السيطرة' : 'لايت/فري')));
            if ($curTier === 'ألترا') continue;
            $sugFeat = !$r['ops_ai'] ? 'ai_whatsapp_ocr' : 'ai_cfo_guardian';
            $sugTitle = !$r['ops_ai'] ? '🤖 القراءة الذكية للإشعارات البنكية (OCR) + واتساب المدير' : '🛡️ الحارس الأمين (40 مؤشراً) والمستشار المالي CFO AI';
            $nextTier = !$r['ops_ai'] ? 'smart' : 'ultra';
            $why = ($r['u_cnt'] >= max(1, (int)$r['max_users'] - 1)) ? "استهلكت سعة المستخدمين ({$r['u_cnt']}/{$r['max_users']}) على باقة ({$curTier})" : "نشاط تشغيلي على ({$curTier}) بدون أتمتة الذكاء الاصطناعي — فرصة عالية للترقية";
            $insights[] = ['tenant_id' => (int)$r['id'], 'company_name' => $r['company_name'] ?: ('منشأة #' . $r['id']), 'current_tier' => $curTier, 'reason' => $why, 'feature_id' => $sugFeat, 'feature_title' => $sugTitle, 'target_tier' => $nextTier, 'discount_pct' => 20];
        }
    } catch (Throwable $e) {}
    echo json_encode(['success' => true, 'insights' => $insights], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'grant_tenant_promo_trial' && $pdo) {
    ensurePromoTrialsTable($pdo);
    $tid = (int)($input['target_tenant_id'] ?? 0);
    $fId = trim((string)($input['feature_id'] ?? 'ai_whatsapp_ocr'));
    $fTitle = trim((string)($input['feature_title'] ?? 'ميزة ذكية متقدمة'));
    $tTier = in_array(($input['target_tier'] ?? 'smart'), ['core','smart','pro','ultra'], true) ? $input['target_tier'] : 'smart';
    $days = max(1, min(60, (int)($input['days'] ?? 7)));
    $disc = max(0, min(70, (int)($input['discount_pct'] ?? 20)));
    $msg = trim((string)($input['promo_message'] ?? 'هدية تجريبية مخصصة لمنشأتك لتجربة الأتمتة عملياً قبل الترقية'));
    if ($tid <= 0) { echo json_encode(['success' => false, 'error' => 'حدد المنشأة أولاً'], JSON_UNESCAPED_UNICODE); exit; }
    $exp = date('Y-m-d H:i:s', time() + ($days * 86400));
    $st = $pdo->prepare("INSERT INTO tenant_promo_trials (tenant_id, feature_id, feature_title, target_tier, discount_pct, promo_message, expires_at, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
    $st->execute([$tid, $fId, $fTitle, $tTier, $disc, $msg, $exp]);
    if ($fId === 'ai_whatsapp_ocr') { saveTenantPackageMatrix($pdo, $tid, ['ops_ai' => 1]); }
    echo json_encode(['success' => true, 'expires_at' => $exp], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save_tenant_feature_override' && $pdo) {
    $tid = (int)($input['target_tenant_id'] ?? $tenantId);
    $featId = trim((string)($input['feature_id'] ?? ''));
    $mode = in_array(($input['mode'] ?? 'default'), ['open', 'locked', 'default'], true) ? $input['mode'] : 'default';
    if ($tid <= 0 || $featId === '') { echo json_encode(['success' => false, 'error' => 'بيانات غير صالحة'], JSON_UNESCAPED_UNICODE); exit; }
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS global_settings (setting_key VARCHAR(120) PRIMARY KEY, setting_value LONGTEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $key = 'alsaytara_tenant_ov_' . $tid;
        $cur = [];
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $st->execute([$key]);
        if ($rv = $st->fetchColumn()) { $d = json_decode($rv, true); if (is_array($d)) $cur = $d; }
        if ($mode === 'default') unset($cur[$featId]); else $cur[$featId] = $mode;
        $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([$key, json_encode($cur, JSON_UNESCAPED_UNICODE)]);
        echo json_encode(['success' => true, 'tenant_id' => $tid, 'tenant_feature_overrides' => $cur], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) { echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE); }
    exit;
}

if ($action === 'adoption_guardian' && $pdo) {
    $tid = (int)($_GET['tenant_id'] ?? $input['tenant_id'] ?? $tenantId);
    $cntTbl = function(string $tbl) use ($pdo, $tid): int {
        try {
            $st = $pdo->prepare("SELECT COUNT(*) FROM `$tbl` WHERE tenant_id = ?");
            $st->execute([$tid]);
            return (int)$st->fetchColumn();
        } catch (Throwable $e) { return 0; }
    };
    $metrics = [
        'sales' => $cntTbl('invoices'),
        'purchases' => $cntTbl('purchases'),
        'vouchers' => $cntTbl('receipts') + $cntTbl('single_receipts'),
        'ocr_wa' => $cntTbl('inbound_bank_receipts'),
        'stock_ledger' => $cntTbl('stock_movements'),
        'warehouses' => $cntTbl('warehouses'),
        'customers' => $cntTbl('customers'),
        'users' => $cntTbl('users')
    ];
    $activePillars = 0;
    foreach ($metrics as $v) { if ($v > 0) $activePillars++; }
    $adoptionPct = (int)round(($activePillars / max(1, count($metrics))) * 100);
    $policy = ['coach_threshold' => 80, 'upsell_threshold' => 90, 'auto_videos' => 1, 'auto_trial_unlock' => 1, 'apply_all_tracks' => 1];
    try {
        $stP = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = 'alsaytara_growth_policy' LIMIT 1");
        $stP->execute();
        if ($rvP = $stP->fetchColumn()) { $dp = json_decode($rvP, true); if (is_array($dp)) $policy = array_merge($policy, $dp); }
    } catch (Throwable $e) {}
    echo json_encode(['success' => true, 'tenant_id' => $tid, 'adoption_pct' => $adoptionPct, 'active_pillars' => $activePillars, 'total_pillars' => count($metrics), 'metrics' => $metrics, 'policy' => $policy], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save_growth_policy' && $pdo) {
    $policy = [
        'coach_threshold' => max(20, min(95, (int)($input['coach_threshold'] ?? 80))),
        'upsell_threshold' => max(50, min(100, (int)($input['upsell_threshold'] ?? 90))),
        'auto_videos' => !empty($input['auto_videos']) ? 1 : 0,
        'auto_trial_unlock' => !empty($input['auto_trial_unlock']) ? 1 : 0,
        'apply_all_tracks' => !empty($input['apply_all_tracks']) ? 1 : 0
    ];
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS global_settings (setting_key VARCHAR(120) PRIMARY KEY, setting_value LONGTEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('alsaytara_growth_policy', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([json_encode($policy, JSON_UNESCAPED_UNICODE)]);
        echo json_encode(['success' => true, 'policy' => $policy], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) { echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE); }
    exit;
}

if ($action === 'sign_international_contract' && $pdo) {
    $tid = (int)($input['tenant_id'] ?? $tenantId);
    $signer = trim((string)($input['signer_name'] ?? ''));
    $role = trim((string)($input['signer_role'] ?? 'المدير المفوّض'));
    if ($signer === '') { echo json_encode(['success' => false, 'error' => 'اسم المفوّض مطلوب'], JSON_UNESCAPED_UNICODE); exit; }
    $cert = [
        'tenant_id' => $tid, 'signer_name' => $signer, 'signer_role' => $role,
        'tier_id' => (string)($input['tier_id'] ?? 'smart'), 'tier_name' => (string)($input['tier_name'] ?? ''),
        'device_edition' => (string)($input['device_edition'] ?? 'both'), 'billing_cycle' => (string)($input['billing_cycle'] ?? 'monthly'),
        'total_display' => (string)($input['total_display'] ?? ''), 'signed_at' => date('Y-m-d H:i:s'),
        'signer_ip' => (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
        'clauses' => ['DPA_100_OWNERSHIP', 'UPTIME_SLA_99_95', 'PRORATION_GRACE_7D', 'SOFT_LIMIT_48H']
    ];
    $cert['contract_hash'] = strtoupper(substr(hash('sha256', json_encode($cert, JSON_UNESCAPED_UNICODE)), 0, 24));
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS global_settings (setting_key VARCHAR(120) PRIMARY KEY, setting_value LONGTEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute(['alsaytara_signed_contract_' . $tid, json_encode($cert, JSON_UNESCAPED_UNICODE)]);
        echo json_encode(['success' => true, 'certificate' => $cert], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) { echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE); }
    exit;
}

if ($action === 'get_signed_contract' && $pdo) {
    $tid = (int)($_GET['tenant_id'] ?? $tenantId);
    $cert = null;
    try {
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $st->execute(['alsaytara_signed_contract_' . $tid]);
        if ($rv = $st->fetchColumn()) { $cert = json_decode($rv, true); }
    } catch (Throwable $e) {}
    echo json_encode(['success' => true, 'certificate' => $cert], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'log_behavior_telemetry' && $pdo) {
    $tid = (int)($input['tenant_id'] ?? $tenantId);
    $scr = substr(preg_replace('/[^a-zA-Z0-9_\-\.]/', '', (string)($input['screen_name'] ?? 'index.php')), 0, 80);
    $dev = ($input['device_type'] ?? 'desktop') === 'mobile' ? 'mobile' : 'desktop';
    $role = substr(trim((string)($input['user_role'] ?? 'user')), 0, 40);
    $sec = max(0, min(600, (int)($input['delta_seconds'] ?? 0)));
    $vis = max(0, min(5, (int)($input['visits'] ?? 0)));
    $errs = max(0, min(50, (int)($input['error_count'] ?? 0)));
    $lErr = substr(trim((string)($input['last_error'] ?? '')), 0, 160);
    if ($tid <= 0 || $scr === '') { echo json_encode(['success' => false]); exit; }
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS saas_tenant_behavior_telemetry (
            id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, screen_name VARCHAR(80) NOT NULL,
            device_type VARCHAR(16) NOT NULL DEFAULT 'desktop', user_role VARCHAR(40) NOT NULL DEFAULT 'user',
            total_seconds INT NOT NULL DEFAULT 0, visits INT NOT NULL DEFAULT 0, error_count INT NOT NULL DEFAULT 0,
            last_error VARCHAR(180) DEFAULT '', last_seen DATETIME NOT NULL,
            UNIQUE KEY uq_t_scr_dev (tenant_id, screen_name, device_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->prepare("INSERT INTO saas_tenant_behavior_telemetry (tenant_id, screen_name, device_type, user_role, total_seconds, visits, error_count, last_error, last_seen)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE total_seconds = total_seconds + VALUES(total_seconds), visits = visits + VALUES(visits),
            error_count = error_count + VALUES(error_count), user_role = VALUES(user_role),
            last_error = IF(VALUES(last_error) <> '', VALUES(last_error), last_error), last_seen = NOW()")
            ->execute([$tid, $scr, $dev, $role, $sec, $vis, $errs, $lErr]);
        echo json_encode(['success' => true]);
    } catch (Throwable $e) { echo json_encode(['success' => false]); }
    exit;
}

if ($action === 'saas_all_tenants_growth_radar' && $pdo) {
    $out = [];
    try {
        $tenants = $pdo->query("SELECT id, company_name, status, max_users, phone, valid_until FROM tenants ORDER BY id DESC LIMIT 120")->fetchAll(PDO::FETCH_ASSOC);
        $cntMap = function(string $tbl) use ($pdo): array {
            $m = [];
            try { foreach ($pdo->query("SELECT tenant_id, COUNT(*) c FROM `$tbl` GROUP BY tenant_id")->fetchAll(PDO::FETCH_ASSOC) as $r) $m[(int)$r['tenant_id']] = (int)$r['c']; } catch (Throwable $e) {}
            return $m;
        };
        $cInv = $cntMap('invoices'); $cPur = $cntMap('purchases'); $cRec = $cntMap('receipts'); $cOcr = $cntMap('inbound_bank_receipts');
        $cStk = $cntMap('stock_movements'); $cWh = $cntMap('warehouses'); $cCus = $cntMap('customers'); $cUsr = $cntMap('users');
        $beh = [];
        try {
            foreach ($pdo->query("SELECT tenant_id, screen_name, device_type, total_seconds, visits, error_count, last_error, last_seen FROM saas_tenant_behavior_telemetry")->fetchAll(PDO::FETCH_ASSOC) as $b) {
                $t = (int)$b['tenant_id'];
                if (!isset($beh[$t])) $beh[$t] = ['sec' => 0, 'mob_sec' => 0, 'err' => 0, 'last_err' => '', 'last_seen' => '', 'top_scr' => '', 'top_vis' => -1];
                $beh[$t]['sec'] += (int)$b['total_seconds'];
                if ($b['device_type'] === 'mobile') $beh[$t]['mob_sec'] += (int)$b['total_seconds'];
                $beh[$t]['err'] += (int)$b['error_count'];
                if (!empty($b['last_error'])) $beh[$t]['last_err'] = $b['last_error'];
                if ($b['last_seen'] > $beh[$t]['last_seen']) $beh[$t]['last_seen'] = $b['last_seen'];
                if ((int)$b['visits'] > $beh[$t]['top_vis']) { $beh[$t]['top_vis'] = (int)$b['visits']; $beh[$t]['top_scr'] = $b['screen_name']; }
            }
        } catch (Throwable $e) {}
        foreach ($tenants as $t) {
            $tid = (int)$t['id'];
            $pillars = ['المبيعات' => $cInv[$tid]??0, 'المشتريات' => $cPur[$tid]??0, 'السندات' => $cRec[$tid]??0, 'OCR/واتساب' => $cOcr[$tid]??0, 'المخزون' => $cStk[$tid]??0, 'المستودعات' => $cWh[$tid]??0, 'العملاء' => $cCus[$tid]??0, 'المستخدمون' => $cUsr[$tid]??0];
            $used = 0; $unused = [];
            foreach ($pillars as $pk => $pv) { if ($pv > 0) $used++; else $unused[] = $pk; }
            $pct = (int)round(($used / count($pillars)) * 100);
            $tb = $beh[$tid] ?? ['sec'=>0,'mob_sec'=>0,'err'=>0,'last_err'=>'','last_seen'=>'','top_scr'=>'—'];
            $risk = ($pct < 40 || $tb['err'] >= 5) ? 'مرتفع' : ($pct < 75 ? 'متوسط' : 'منخفض');
            $out[] = [
                'id' => $tid, 'company_name' => $t['company_name'] ?: ('منشأة #' . $tid), 'status' => $t['status'] ?: 'active',
                'phone' => $t['phone'] ?: '', 'max_users' => (int)($t['max_users'] ?? 0), 'adoption_pct' => $pct,
                'unused_pillars' => $unused, 'hours_total' => round($tb['sec'] / 3600, 2), 'hours_mobile' => round($tb['mob_sec'] / 3600, 2),
                'top_screen' => $tb['top_scr'] ?: '—', 'error_count' => $tb['err'], 'last_error' => $tb['last_err'],
                'last_seen' => $tb['last_seen'], 'churn_risk' => $risk
            ];
        }
    } catch (Throwable $e) {}
    echo json_encode(['success' => true, 'tenants' => $out], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف'], JSON_UNESCAPED_UNICODE);
