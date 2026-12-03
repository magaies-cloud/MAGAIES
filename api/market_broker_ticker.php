<?php
@ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
if (session_status() === PHP_SESSION_NONE) @session_start();

// Resolve active tenant & authentication state
$__hasSession = !empty($_SESSION['user_id']) || !empty($_SESSION['username']) || !empty($_SESSION['tenant_id']) || !empty($_COOKIE['erp_user_session']);
$__authHdr = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
$__hasBearer = (stripos($__authHdr, 'Bearer ') === 0 && strlen($__authHdr) > 15);
$__isAuthed = ($__hasSession || $__hasBearer);

$tid = 0;
try {
    if (file_exists(__DIR__ . '/../db_bridge.php')) {
        if (!defined('ALLOW_OFFLINE_DB_FALLBACK')) define('ALLOW_OFFLINE_DB_FALLBACK', true);
        require_once __DIR__ . '/../db_bridge.php';
        $pdoTmp = function_exists('getDBConnection') ? getDBConnection() : null;
        global $GLOBAL_TENANT_ID;
        $tid = (int)($GLOBAL_TENANT_ID ?? ($_SESSION['tenant_id'] ?? 0));
    }
} catch (Throwable $eT) {}
if ($tid <= 0 && !empty($_SESSION['tenant_id'])) $tid = (int)$_SESSION['tenant_id'];
if ($tid <= 0 && isset($_REQUEST['tenant_id']) && is_numeric($_REQUEST['tenant_id']) && $__isAuthed) {
    $tid = (int)$_REQUEST['tenant_id'];
}

$tenantSuffix = $tid > 0 ? ('_' . $tid) : '_public';
// Unified Global Bourse Pool so worldwide WhatsApp messages & all tenants share 1 live market!
$storageFile = __DIR__ . '/../uploads/market_broker_offers_global.json';
$legacyTenantFile = __DIR__ . '/../uploads/market_broker_offers' . $tenantSuffix . '.json';
$subscribersFile = __DIR__ . '/../uploads/market_broker_subscribers.json';
if (!is_dir(dirname($storageFile))) {
    @mkdir(dirname($storageFile), 0777, true);
}
if (!file_exists($storageFile) && file_exists($legacyTenantFile)) {
    @copy($legacyTenantFile, $storageFile);
}
$subscribers = file_exists($subscribersFile) ? (@json_decode(@file_get_contents($subscribersFile), true) ?: []) : [];
$bourseCfgFile = __DIR__ . '/../uploads/market_broker_owner_cfg.json';
$bourseOwnerCfg = file_exists($bourseCfgFile) ? (@json_decode(@file_get_contents($bourseCfgFile), true) ?: []) : [];
$normalizeWaList = static function($raw): array {
    $arr = is_array($raw) ? $raw : preg_split('/[\s,;|]+/', (string)$raw);
    $out = [];
    foreach ($arr as $pOne) {
        $dOne = preg_replace('/\D/', '', (string)$pOne);
        if (strlen($dOne) >= 9 && !in_array($dOne, $out, true)) $out[] = $dOne;
        if (count($out) >= 6) break;
    }
    return $out;
};
$resolveOwnerWaPhones = static function() use (&$bourseOwnerCfg, $pdoTmp, $normalizeWaList): array {
    $explicit = !empty($bourseOwnerCfg['owner_phones']) ? $normalizeWaList($bourseOwnerCfg['owner_phones']) : [];
    if (!empty($explicit)) return $explicit;
    $phones = [];
    try {
        if (!empty($pdoTmp)) {
            $stB = $pdoTmp->query("SELECT setting_value FROM global_settings WHERE setting_key='saas_bourse_owner_wa' AND setting_value <> '' LIMIT 1");
            $bVal = $stB ? trim((string)$stB->fetchColumn()) : '';
            if ($bVal !== '') return $normalizeWaList($bVal);
            $stV = $pdoTmp->query("SELECT owner_whatsapp FROM guardian_owner_vault WHERE owner_whatsapp <> '' ORDER BY (tenant_id = 12) DESC, tenant_id ASC LIMIT 1");
            $vList = $stV ? trim((string)$stV->fetchColumn()) : '';
            if ($vList !== '') $phones = array_merge($phones, $normalizeWaList($vList));
            $stOw = $pdoTmp->query("SELECT setting_value FROM global_settings WHERE setting_key IN ('saas_owner_whatsapp','owner_whatsapp') AND setting_value <> '' LIMIT 2");
            if ($stOw) {
                foreach ($stOw->fetchAll(PDO::FETCH_COLUMN) as $sv) $phones = array_merge($phones, $normalizeWaList($sv));
            }
        }
    } catch (Throwable $eOw) {}
    $phones = $normalizeWaList($phones);
    return !empty($phones) ? $phones : ['201550886559'];
};
$ownerWaPhones = $resolveOwnerWaPhones();
$ownerWaPhone = $ownerWaPhones[0];

$today = date('Y-m-d');
$nowTs = time();
// Zero-Demo Policy: Never seed fake default offers!
$items = [];
if (file_exists($storageFile)) {
    $raw = @json_decode(@file_get_contents($storageFile), true);
    if (is_array($raw)) {
        $items = array_values(array_filter($raw, function ($it) use ($nowTs) {
            if (!is_array($it)) return false;
            $itemTs = isset($it['ts']) ? (int)$it['ts'] : strtotime(($it['date'] ?? date('Y-m-d')) . ' ' . ($it['time'] ?? '12:00'));
            return ($nowTs - $itemTs) < (7 * 86400);
        }));
    }
}

$action = $_REQUEST['action'] ?? 'list';
$prefsFile = __DIR__ . '/../uploads/market_broker_prefs' . $tenantSuffix . '.json';
$defaultPrefs = [
    'fontStep' => 2,
    'offersSec' => 160,
    'ordersSec' => 200,
    'maxAgeHours' => 24,
    'hideNames' => false,
    'myItemsFilter' => false,
    'dockMode' => 'top',
    'offersLocked' => false,
    'ordersLocked' => false,
    'hiddenIds' => []
];
$filePrefs = file_exists($prefsFile) ? (@json_decode(@file_get_contents($prefsFile), true) ?: []) : [];
$dbPrefs = [];
$dbPrefsKey = 'bourse_prefs' . $tenantSuffix;
try {
    if (!empty($pdoTmp)) {
        $stP = $pdoTmp->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $stP->execute([$dbPrefsKey]);
        $rawDbP = $stP->fetchColumn();
        if (is_string($rawDbP) && $rawDbP !== '') {
            $decDbP = @json_decode($rawDbP, true);
            if (is_array($decDbP)) $dbPrefs = $decDbP;
        }
    }
} catch (Throwable $eP) {}
$savedPrefs = array_merge($defaultPrefs, $filePrefs, $dbPrefs);
$blacklistFile = __DIR__ . '/../uploads/market_broker_blacklist' . $tenantSuffix . '.json';
$blacklist = file_exists($blacklistFile) ? (@json_decode(@file_get_contents($blacklistFile), true) ?: ['senders' => [], 'items' => [], 'reports' => []]) : ['senders' => [], 'items' => [], 'reports' => []];
if (!isset($blacklist['reports']) || !is_array($blacklist['reports'])) $blacklist['reports'] = [];
$ownerHoldSec = max(0, (int)($bourseOwnerCfg['hold_minutes'] ?? $savedPrefs['ownerHoldMinutes'] ?? 5)) * 60;

if ($action === 'get_bourse_owner_cfg' || $action === 'save_bourse_owner_cfg') {
    if ($action === 'save_bourse_owner_cfg') {
        $inCfg = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $pArr = $normalizeWaList($inCfg['owner_phones'] ?? []);
        $hMin = max(0, min(60, (int)($inCfg['hold_minutes'] ?? 5)));
        $bourseOwnerCfg = ['owner_phones' => $pArr, 'hold_minutes' => $hMin, 'updated_at' => date('Y-m-d H:i:s')];
        @file_put_contents($bourseCfgFile, json_encode($bourseOwnerCfg, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        try {
            if (!empty($pdoTmp)) {
                $valCsv = implode(',', $pArr);
                $stUp = $pdoTmp->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('saas_bourse_owner_wa', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $stUp->execute([$valCsv]);
            }
        } catch (Throwable $eSaveB) {}
        $ownerWaPhones = $resolveOwnerWaPhones();
        $ownerWaPhone = $ownerWaPhones[0];
    }
    $explicitPhones = $normalizeWaList($bourseOwnerCfg['owner_phones'] ?? []);
    echo json_encode([
        'success' => true,
        'owner_phones' => $explicitPhones,
        'effective_phones' => $ownerWaPhones,
        'source' => !empty($explicitPhones) ? 'bourse_custom' : 'guardian_fallback',
        'max_phones' => 6,
        'hold_minutes' => (int)($bourseOwnerCfg['hold_minutes'] ?? 5)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Admin instant block / unblock / close_deal ("تم") / reports queue
if ($action === 'block_sender' || $action === 'unblock_sender') {
    if (!$__isAuthed || $tid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE); exit; }
    $inB = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $sKey = trim((string)($inB['phone'] ?? $inB['sender_key'] ?? $inB['sender_name'] ?? ''));
    if ($sKey === '') { echo json_encode(['success' => false, 'error' => 'missing_sender'], JSON_UNESCAPED_UNICODE); exit; }
    if ($action === 'block_sender') {
        $blacklist['senders'][$sKey] = 99;
        $items = array_values(array_filter($items, fn($it) => (($it['phone'] ?? '') !== $sKey && ($it['sender_name'] ?? '') !== $sKey)));
    } else {
        unset($blacklist['senders'][$sKey]);
    }
    @file_put_contents($blacklistFile, json_encode($blacklist, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo json_encode(['success' => true, 'blocked' => ($action === 'block_sender'), 'sender' => $sKey], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'close_deal') {
    if (!$__isAuthed || $tid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE); exit; }
    $inC = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $targetId = trim((string)($inC['id'] ?? $inC['deal_code'] ?? ''));
    foreach ($items as &$itC) {
        if (($itC['id'] ?? '') === $targetId || (string)($itC['deal_code'] ?? '') === $targetId) $itC['status'] = 'closed';
    }
    unset($itC);
    @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo json_encode(['success' => true, 'closed' => $targetId], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'reports_list') {
    echo json_encode(['success' => true, 'reports' => array_slice(array_reverse($blacklist['reports']), 0, 50), 'blocked_senders' => array_keys(array_filter($blacklist['senders'], fn($v) => (int)$v >= 3))], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'due_broadcasts') {
    $isInternal = (($_SERVER['REMOTE_ADDR'] ?? '') === '127.0.0.1' || ($_SERVER['REMOTE_ADDR'] ?? '') === '::1' || stripos((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 'MagaieesBrokerInternal') !== false);
    if (!$isInternal && !$__isAuthed) { http_response_code(403); echo json_encode(['success' => false]); exit; }
    $due = [];
    $dirty = false;
    foreach ($items as &$itB) {
        if (!is_array($itB) || ($itB['status'] ?? 'active') === 'closed' || !empty($itB['broadcasted'])) continue;
        $pubAt = (int)($itB['publish_at'] ?? 0);
        if ($pubAt > 0 && $nowTs >= $pubAt) {
            $itB['broadcasted'] = true;
            $dirty = true;
            $due[] = $itB;
        }
    }
    unset($itB);
    if ($dirty) @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    $deliveries = [];
    foreach ($due as $dIt) {
        $isOrd = ($dIt['type'] ?? '') === 'order';
        $msgTxt = ($isOrd ? "🔴 *طلب جديد في بورصة السيطرة (#{$dIt['deal_code']}):*\n" : "🟢 *عرض جديد في بورصة السيطرة (#{$dIt['deal_code']}):*\n")
            . "📋 {$dIt['text']}\n👤 {$dIt['sender_name']}"
            . (($dIt['privacy'] ?? 'public') === 'masked' ? "\n🔒 للتواصل أرسل: *تواصل {$dIt['deal_code']}*" : (!empty($dIt['phone']) ? "\n📞 للتواصل المباشر: https://wa.me/{$dIt['phone']}" : ''))
            . "\n\n_لإيقاف التنبيهات التلقائية أرسل: الغاء الاشتراك_";
        foreach ($subscribers as $subPhone => $subCfg) {
            if (empty($subCfg['active']) || $subPhone === ($dIt['phone'] ?? '')) continue;
            $kw = trim((string)($subCfg['keyword'] ?? ''));
            if ($kw !== '' && mb_stripos((string)$dIt['text'], $kw, 0, 'UTF-8') === false) continue;
            $deliveries[] = ['phone' => $subPhone, 'text' => $msgTxt];
        }
    }
    echo json_encode(['success' => true, 'matured_count' => count($due), 'deliveries' => $deliveries], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'save_prefs') {
    if (!$__isAuthed || $tid <= 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized: يجب تسجيل الدخول لحفظ التفضيلات'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $inPrefs = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    if (is_array($inPrefs)) {
        $savedPrefs = array_merge($savedPrefs, $inPrefs);
        $jsonPrefs = json_encode($savedPrefs, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        @file_put_contents($prefsFile, $jsonPrefs);
        try {
            if (!empty($pdoTmp)) {
                $stUp = $pdoTmp->prepare("INSERT INTO global_settings (tenant_id, setting_key, setting_value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $stUp->execute([$tid > 0 ? $tid : 1, $dbPrefsKey, $jsonPrefs]);
            }
        } catch (Throwable $eUp) {
            try {
                if (!empty($pdoTmp)) {
                    $stUp2 = $pdoTmp->prepare("REPLACE INTO global_settings (setting_key, setting_value) VALUES (?, ?)");
                    $stUp2->execute([$dbPrefsKey, $jsonPrefs]);
                }
            } catch (Throwable $eUp2) {}
        }
    }
    echo json_encode(['success' => true, 'prefs' => $savedPrefs], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'report') {
    if (!$__isAuthed || $tid <= 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized: يجب تسجيل الدخول لتسجيل بلاغ'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $inRep = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $itemId = trim((string)($inRep['id'] ?? ''));
    $senderKey = trim((string)($inRep['phone'] ?? $inRep['sender_name'] ?? 'unknown'));
    $reporter = trim((string)($inRep['reporter'] ?? 'تاجر معتمد'));
    if ($itemId !== '') {
        $blacklist['items'][$itemId] = (int)($blacklist['items'][$itemId] ?? 0) + 1;
    }
    if ($senderKey !== '') {
        $blacklist['senders'][$senderKey] = (int)($blacklist['senders'][$senderKey] ?? 0) + 1;
    }
    foreach ($items as &$itRef) {
        if (($itRef['id'] ?? '') === $itemId || ($itRef['deal_code'] ?? '') === $itemId) {
            $sKey = $itRef['phone'] ?? $itRef['sender_name'] ?? $senderKey;
            $pts = max((int)($blacklist['items'][$itemId] ?? 1), (int)($blacklist['senders'][$sKey] ?? 1));
            $blacklist['senders'][$sKey] = $pts;
            $itRef['black_points'] = $pts;
        }
    }
    unset($itRef);
    $blacklist['reports'][] = [
        'id' => $itemId, 'sender' => $senderKey, 'reporter' => $reporter,
        'reason' => trim((string)($inRep['reason'] ?? 'بلاغ من البورصة')), 'time' => date('Y-m-d H:i')
    ];
    $blacklist['reports'] = array_slice($blacklist['reports'], -100);
    @file_put_contents($blacklistFile, json_encode($blacklist, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    $curPts = (int)($blacklist['senders'][$senderKey] ?? ($blacklist['items'][$itemId] ?? 1));
    echo json_encode(['success' => true, 'black_points' => $curPts, 'banned' => ($curPts >= 3), 'owner_alert' => "🚩 بلاغ جديد على ({$senderKey}) — إجمالي البلاغات: {$curPts}/3"], JSON_UNESCAPED_UNICODE);
    exit;
}

$isCommercialMarketMsg = function ($txt) {
    $t = trim((string)$txt);
    if ($t === '') return false;
    if (preg_match('/(?:الأمم\s*المتحدة|النسوية|حركة\s*بكين|ترشيح\s*الأمين|جوهانسبرغ|أطلقتُ?\s*قناة|ترجمات_الكرامة|يوسف_يترجم|الأخبار\s*الكبرى|مقابلات|بيان\s*حركة|بيان\s*سياسي|حزب|انتخابات|دبلوماس|رئيس\s*الوزراء|مجلس\s*الأمن|برلمان|حقوق\s*المرأة|قصف|اشتباكات|مليشيا|الدعم\s*السريع|الجيش\s*السوداني|وظائف\s*شاغرة|روابط\s*قنوات|اشترك\s*في\s*القناة)/iu', $t)) return false;
    return (bool)preg_match('/(?:سيخ|حديد|أسمنت|اسمنت|طن|لينية|لينيه|مواسير|ماسورة|كمر|زنك|بلاط|سيراميك|خشب|بويات|بوية|دهان|سلك|رباط|صاج|بلك|طوب|رمل|خرسانة|مغلق|مواد\s*بناء|سباكة|كهرباء|كابل|كيبل|أدوات\s*صحية|سعر|أسعار|اسعار|للبيع|مطلوب|شراء|توريد|متوفر|بضاعة|دولار|جنيه|ج\.س|بنكك|أوكاش|تسليم|مخزن|مخازن|فاتورة|شوال|جوال|كرتون|باكت|قطعة|ربطة|مصور\s*بالبورصة|مقاولات|بناء)/iu', $t);
};

$items = array_values(array_filter($items, function ($it) use ($blacklist, $isCommercialMarketMsg) {
    if (($it['status'] ?? 'active') === 'closed') return false;
    $id = $it['id'] ?? '';
    $sKey = $it['phone'] ?? ($it['sender_name'] ?? '');
    $pts = max((int)($it['black_points'] ?? 0), (int)($blacklist['items'][$id] ?? 0), (int)($blacklist['senders'][$sKey] ?? 0));
    return $pts < 3 && $isCommercialMarketMsg($it['text'] ?? '');
}));

if ($action === 'add' || (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST')) {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $rawText = trim((string)($input['text'] ?? $input['message'] ?? ''));
    $senderName = trim((string)($input['sender_name'] ?? $input['pushName'] ?? ''));
    $phone = preg_replace('/[^0-9]/', '', (string)($input['phone'] ?? ''));
    $type = trim((string)($input['type'] ?? ''));
    $privacy = trim((string)($input['privacy'] ?? ''));
    $imagesList = [];
    if (!empty($input['images_base64']) && is_array($input['images_base64'])) {
        $imagesList = $input['images_base64'];
    } elseif (!empty($input['image_base64'])) {
        $imagesList = [$input['image_base64']];
    }

    if (!empty($imagesList)) {
        require_once __DIR__ . '/ai-config.php';
        $extractedParts = [];
        foreach (array_slice($imagesList, 0, 6) as $imgB64) {
            $cleanB64 = strpos($imgB64, 'base64,') !== false ? explode('base64,', $imgB64)[1] : $imgB64;
            $dataUrl = 'data:image/jpeg;base64,' . $cleanB64;
            $visionPrompt = "اقرأ هذه الصورة بدقة: إذا كانت صورة منتج/صنف (مثل لمبة، سيخ، أسمنت، معدة، إلخ) وتحتها أو عليها سعر، تعرف على اسم الصنف من شكله في الصورة واستخرج سعره. وإذا كانت ورقة مكتوبة بخط اليد أو مطبوعة أو جدول أسعار، استخرج الأصناف وأسعارها في سطر واحد مختصر ومرتب مفصول بعلامة | باللغة العربية فقط بدون أي مقدمات.";
            $itemTxt = '';
            $apiKey = function_exists('getGeminiApiKey') ? getGeminiApiKey('') : '';
            if (function_exists('isValidGeminiApiKeyFormat') && isValidGeminiApiKeyFormat($apiKey)) {
                $gUrl = "https://generativelanguage.googleapis.com/v1beta/models/" . getGeminiModel() . ":generateContent?key=" . $apiKey;
                $gPayload = ["contents" => [["parts" => [["text" => $visionPrompt], ["inline_data" => ["mime_type" => "image/jpeg", "data" => $cleanB64]]]]]];
                $ch = curl_init($gUrl);
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($gPayload), CURLOPT_SSL_VERIFYPEER => false, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 8]);
                $gResp = curl_exec($ch);
                curl_close($ch);
                $gData = @json_decode((string)$gResp, true);
                $itemTxt = trim((string)($gData['candidates'][0]['content']['parts'][0]['text'] ?? ''));
            }
            if ($itemTxt === '') {
                $cPayload = ["model" => "openai", "messages" => [["role" => "user", "content" => [["type" => "text", "text" => $visionPrompt], ["type" => "image_url", "image_url" => ["url" => $dataUrl]]]]], "temperature" => 0.2];
                $ch2 = curl_init("https://text.pollinations.ai/openai");
                curl_setopt_array($ch2, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($cPayload, JSON_UNESCAPED_UNICODE), CURLOPT_SSL_VERIFYPEER => false, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 9]);
                $cResp = curl_exec($ch2);
                curl_close($ch2);
                $cData = @json_decode((string)$cResp, true);
                $itemTxt = trim((string)($cData['choices'][0]['message']['content'] ?? ''));
            }
            $itemTxt = trim(preg_replace('/[\r\n*#"`]+/u', ' | ', $itemTxt), " |\t");
            if ($itemTxt !== '' && !preg_match('/(?:عفوا|عذرا|أعتذر|اعتذر|لا\s*يوجد|لا\s*توجد|لا\s*يمكن|غير\s*واضح|صورة\s*فارغة|sorry|cannot|unable)/iu', $itemTxt)) {
                $extractedParts[] = $itemTxt;
            }
        }
        if (!empty($extractedParts)) {
            $visionCombined = implode(' | ', $extractedParts);
            $cleanCapLower = trim(mb_strtolower($rawText, 'UTF-8'), " \t\n\r:：-،.");
            $rawText = ($rawText !== '' && !in_array($cleanCapLower, ['ع', 'عرض', 'العرض', 'عروض', 'م', 'ط', 'طلب', 'الطلب', 'طلبية', 'الطلبية', 'مطلوب', 'المطلوب', 'بورصة', 'للبيع'], true))
                ? ($rawText . ' — ' . $visionCombined)
                : $visionCombined;
        } elseif ($rawText === '' || in_array(trim(mb_strtolower($rawText, 'UTF-8'), " \t\n\r:：-،."), ['ع', 'عرض', 'العرض', 'عروض', 'م', 'ط', 'طلب', 'الطلب', 'طلبية', 'الطلبية', 'مطلوب', 'المطلوب', 'بورصة', 'للبيع'], true)) {
            $isOrdCap = ($type === 'order') || in_array(trim(mb_strtolower($rawText, 'UTF-8'), " \t\n\r:：-،."), ['م', 'ط', 'طلب', 'الطلب', 'طلبية', 'الطلبية', 'مطلوب', 'المطلوب'], true);
            if ($type === '') $type = $isOrdCap ? 'order' : 'offer';
            $rawText = $isOrdCap ? '📸 طلب شراء مصور بالبورصة' : '📸 عرض أسعار مصور بالبورصة';
        }
    }

    if ($rawText !== '') {
        $cleanCmd = mb_strtolower($rawText, 'UTF-8');

        // 0.01 اشتراك وإلغاء اشتراك التنبيهات التلقائية لبورصة الواتساب (تصل الرسائل تلقائياً بدون استفسار!)
        if (empty($imagesList) && preg_match('/^(?:اشتراك|إشتراك|اشترك)(?:\s+(.+))?$/u', $cleanCmd, $mSub)) {
            $kwFilter = trim((string)($mSub[1] ?? ''));
            if ($phone !== '') {
                $subscribers[$phone] = ['active' => true, 'keyword' => $kwFilter, 'name' => $senderName ?: 'مشترك', 'ts' => time()];
                @file_put_contents($subscribersFile, json_encode($subscribers, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            }
            $subReply = "✅ *تم تفعيل اشتراكك التلقائي في بورصة السيطرة!*\n"
                . ($kwFilter !== '' ? "🎯 الفلتر المختار: *{$kwFilter}* (ستصلك فقط إعلانات {$kwFilter} تلقائياً)\n" : "🌐 ستصلك جميع العروض والطلبات الجديدة تلقائياً فور طرحها للعام بدون الحاجة للاستفسار.\n")
                . "💡 لتخصيص صنف محدد أرسل: *اشتراك سيخ* | لإيقاف التنبيهات أرسل: *الغاء الاشتراك*";
            echo json_encode(['success' => true, 'mode' => 'subscribed', 'reply' => $subReply], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (empty($imagesList) && preg_match('/^(?:الغاء\s*الاشتراك|إلغاء\s*الاشتراك|ايقاف\s*الاشتراك|إيقاف\s*الاشتراك|ايقاف|توقف|unsubscribe)$/u', $cleanCmd)) {
            if ($phone !== '' && isset($subscribers[$phone])) {
                $subscribers[$phone]['active'] = false;
                @file_put_contents($subscribersFile, json_encode($subscribers, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            }
            echo json_encode(['success' => true, 'mode' => 'unsubscribed', 'reply' => "🔕 *تم إيقاف التنبيهات التلقائية لبورصة السيطرة.* لإعادة التفعيل أرسل كلمة *اشتراك* في أي وقت."], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 0.0 دليل وشرح استخدام البورصة لمستخدم الواتساب العادي (شرح / مساعدة / كيف / دليل)
        if (empty($imagesList) && preg_match('/^(?:شرح|الشرح|مساعدة|مساعده|كيف|دليل|طريقة|طريقه|استخدام|help|\?|؟)$/u', $cleanCmd)) {
            $helpGuide = "🏛️ *دليل «بورصة السيطرة التجارية» عبر الواتساب (بدون أي تطبيق):*\n\n"
                . "1️⃣ *لنشر عرض بيع (أخضر 🟢):*\n"
                . "أرسل الصنف والسعر مباشرة، مثال:\n"
                . "• _15 طن سيخ 3 لينية بـ 570_\n"
                . "(أو اكتب كلمة *عرض* مع التفاصيل)\n\n"
                . "2️⃣ *لنشر طلب شراء (أحمر 🔴):*\n"
                . "أرسل الصنف بدون سعر أو اكتب *مطلوب* / *طلب*، مثال:\n"
                . "• _مطلوب 20 طن أسمنت عطبرة_\n\n"
                . "3️⃣ *لإغلاق إعلانك وسحبه نهائياً بعد البيع/الشراء:*\n"
                . "• أرسل كلمة: *تم* (أو *تم 105* لرقم إعلان محدد)\n\n"
                . "4️⃣ *لعرض السوق الآن:*\n"
                . "• أرسل *ع* لمشاهدة العروض | أرسل *ط* لمشاهدة الطلبات\n\n"
                . "5️⃣ *للإبلاغ عن مخالفة:*\n"
                . "• أرسل *بلاغ 105* (3 بلاغات = حظر تلقائي)\n\n"
                . "6️⃣ *التحكم بالخصوصية (اختياري):*\n"
                . "• الافتراضي: إظهار الاسم والتواصل المباشر.\n"
                . "• لإخفاء رقمك أرسل: *اخفي رقمي* | لإخفاء اسمك: *اخفي اسمي*";
            echo json_encode(['success' => true, 'mode' => 'help_guide', 'reply' => $helpGuide], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 0. أمر "تم" الفوري عبر الواتساب: إغلاق وسحب العرض/الطلب نهائياً من البورصة (سواء خلال مهلة الـ 5 دقائق للمالك أو بعدها)
        if (empty($imagesList) && preg_match('/^(?:تم|خلاص\s*تم|تم\s*البيع|تم\s*التنفيذ|اتقفل|إغلاق|اغلاق)(?:\s*#?(\d{2,5}))?$/u', $cleanCmd, $mDone)) {
            $tCode = $mDone[1] ?? '';
            $closedCode = '';
            foreach ($items as &$itD) {
                if (($itD['status'] ?? 'active') === 'closed') continue;
                $matchByCode = ($tCode !== '' && (string)($itD['deal_code'] ?? '') === $tCode);
                $matchBySender = ($tCode === '' && $phone !== '' && ($itD['phone'] ?? '') === $phone);
                $matchLatest = ($tCode === '' && $phone === '');
                if ($matchByCode || $matchBySender || $matchLatest) {
                    $itD['status'] = 'closed';
                    $closedCode = (string)($itD['deal_code'] ?? $itD['id'] ?? '');
                    break;
                }
            }
            unset($itD);
            @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            $doneReply = $closedCode !== ''
                ? "✅ *تم تنفيذ الإغلاق بنجاح (#{$closedCode}):* تم سحب الإعلان نهائياً ولن يظهر في شريط البورصة."
                : "ℹ️ لم يُعثر على إعلان نشط باسمك — لإغلاق إعلان محدد أرسل: *تم 105*";
            echo json_encode(['success' => true, 'mode' => 'closed_by_done', 'deal_code' => $closedCode, 'reply' => $doneReply], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 0.5 أوامر الخصوصية السريعة لمستخدم الواتساب العادي (اخفي رقمي / اظهر رقمي / اخفي اسمي / اظهر اسمي / سري)
        if (empty($imagesList) && preg_match('/^(?:اخفي|إخفاء|أخفي|اظهر|إظهار|أظهر)\s+(?:رقمي|الرقم|اسمي|الاسم|الكل)$/u', $cleanCmd)) {
            $hidePhone = (bool)preg_match('/(?:اخفي|إخفاء|أخفي).*(?:رقمي|الرقم|الكل)/u', $cleanCmd);
            $hideName = (bool)preg_match('/(?:اخفي|إخفاء|أخفي).*(?:اسمي|الاسم|الكل)/u', $cleanCmd);
            $showAll = (bool)preg_match('/^(?:اظهر|إظهار|أظهر)/u', $cleanCmd);
            $updatedCode = '';
            foreach ($items as &$itP) {
                if ($phone !== '' && ($itP['phone'] ?? '') === $phone) {
                    if ($showAll) { $itP['privacy'] = 'public'; $itP['sender_name'] = $itP['real_name'] ?? $itP['sender_name']; }
                    elseif ($hideName && $hidePhone) { $itP['privacy'] = 'masked'; $itP['sender_name'] = ($itP['type'] === 'order' ? 'مشتري معتمد' : 'مورد معتمد'); }
                    elseif ($hidePhone) { $itP['privacy'] = 'click_to_chat'; }
                    elseif ($hideName) { $itP['privacy'] = 'name_hidden'; $itP['sender_name'] = ($itP['type'] === 'order' ? 'مشتري معتمد' : 'مورد معتمد'); }
                    $updatedCode = (string)($itP['deal_code'] ?? '');
                    break;
                }
            }
            unset($itP);
            @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            echo json_encode(['success' => true, 'mode' => 'privacy_updated', 'reply' => $updatedCode ? "🔒 تم تحديث خصوصية إعلانك (#{$updatedCode}) فوراً في البورصة." : "ℹ️ أرسل إعلانك أولاً ثم تحكم بالخصوصية."], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 1. استعلام عن عروض الأسعار (ع / أسعار / تسعيرة / 1) — للنصوص فقط بدون صور
        if (empty($imagesList) && in_array($cleanCmd, ['ع', 'اسعار', 'أسعار', 'عروض', 'الاسعار', 'الأسعار', 'تسعيرة', 'التسعيرة', 'تسعيره', 'التسعيره', '1'], true)) {
            $offers = array_values(array_filter($items, fn($x) => ($x['type'] ?? 'offer') === 'offer'));
            $lines = ["🏛️ *بورصة السيطرة التجارية — عروض الأسعار اليومية (" . count($offers) . " عروض):*"];
            foreach ($offers as $idx => $o) {
                $isMasked = ($o['privacy'] ?? 'public') === 'masked';
                $code = $o['deal_code'] ?? ($idx + 101);
                $contactInfo = $isMasked ? "🔒 كود الدلالة: *#{$code}* (أرسل *تواصل {$code}* للشراء)" : "📞 " . ($o['phone'] ?: 'مباشر');
                $lines[] = ($idx + 1) . ". 🟢 *" . $o['sender_name'] . "* [{$contactInfo}]:\n   " . $o['text'] . " ⏱️ " . $o['time'];
            }
            $lines[] = "\n💡 *طريقة النشر في بورصة السيطرة التجارية:*\n• لنشر عرض باسمك: *عرض اسمك: أسعارك*\n• لنشر عرض سري بدون اسمك ورقمك: *عرض سري: أسعارك*\n• لعرض طلبات الشراء أرسل الرمز: *ط*";
            echo json_encode(['success' => true, 'mode' => 'query_offers', 'reply' => implode("\n\n", $lines), 'items' => $offers], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 2. استعلام عن طلبات الشراء (ط / طلبات / 2) — للنصوص فقط بدون صور
        if (empty($imagesList) && in_array($cleanCmd, ['ط', 'طلبات', 'طلبيات', 'الطلبات', 'مشتريات', '2'], true)) {
            $orders = array_values(array_filter($items, fn($x) => ($x['type'] ?? '') === 'order'));
            $lines = ["🏛️ *بورصة السيطرة التجارية — طلبات الشراء المفتوحة اليوم (" . count($orders) . " طلبات):*"];
            foreach ($orders as $idx => $o) {
                $isMasked = ($o['privacy'] ?? 'public') === 'masked';
                $code = $o['deal_code'] ?? ($idx + 101);
                $contactInfo = $isMasked ? "🔒 كود الدلالة: *#{$code}* (أرسل *تواصل {$code}* للتوريد)" : "📞 " . ($o['phone'] ?: 'مباشر');
                $lines[] = ($idx + 1) . ". 🟠 *" . $o['sender_name'] . "* [{$contactInfo}]:\n   " . $o['text'] . " ⏱️ " . $o['time'];
            }
            $lines[] = "\n💡 *طريقة نشر طلب شراء:*\n• باسمك ورقمك: *طلب اسمك: تفاصيل طلبيتك*\n• بدون إظهار اسمك ورقمك: *طلب سري: تفاصيل طلبيتك*\n• لعرض الأسعار أرسل الرمز: *ع*";
            echo json_encode(['success' => true, 'mode' => 'query_orders', 'reply' => implode("\n\n", $lines), 'items' => $orders], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 3. طلب تواصل على صفقة سرية (تواصل 102 / شراء 102 / صفقة 102)
        if (preg_match('/^(?:تواصل|شراء|توريد|صفقة|صفقه|كود)\s*#?(\d{2,5})$/u', $cleanCmd, $mDeal)) {
            $targetCode = $mDeal[1];
            $found = null;
            foreach ($items as $it) {
                if ((string)($it['deal_code'] ?? '') === (string)$targetCode) {
                    $found = $it;
                    break;
                }
            }
            if ($found) {
                $reply = "🏛️ *بورصة السيطرة التجارية — تأكيد استلام طلب الصفقة (#{$targetCode}):*\n"
                    . "📋 التفاصيل: {$found['text']}\n"
                    . "✅ تم إشعار صاحب الصفقة برقمك فوراً عبر دلالة بورصة السيطرة التجارية لترتيب البيع والتسليم.";
                echo json_encode([
                    'success' => true,
                    'mode' => 'deal_match',
                    'reply' => $reply,
                    'owner_phone' => $found['phone'] ?? '',
                    'owner_notify' => "🔔 *إشعار صفقة من بورصة السيطرة التجارية (#{$targetCode}):*\nلديك عميل جاد يرغب في تنفيذ عرضك/طلبك:\n({$found['text']})\n📞 رقم العميل للتواصل المباشر: +" . ($phone ?: 'عبر المنصة')
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        // 3.5 بلاغ مخالفة عبر الواتساب (بلاغ 102 / ابلاغ 102)
        if (preg_match('/^(?:بلاغ|ابلاغ|إبلاغ|مخالفة|حظر)\s*#?(\d{2,5})$/u', $cleanCmd, $mRep)) {
            $repCode = $mRep[1];
            $repPts = 1;
            foreach ($items as &$itR) {
                if ((string)($itR['deal_code'] ?? '') === (string)$repCode) {
                    $sKey = $itR['phone'] ?? $itR['sender_name'] ?? 'unknown';
                    $idKey = $itR['id'] ?? $repCode;
                    $pts = max((int)($blacklist['items'][$idKey] ?? 0), (int)($blacklist['senders'][$sKey] ?? 0)) + 1;
                    $blacklist['items'][$idKey] = $pts;
                    $blacklist['senders'][$sKey] = $pts;
                    $itR['black_points'] = $pts;
                    $repPts = $pts;
                    break;
                }
            }
            unset($itR);
            @file_put_contents($blacklistFile, json_encode($blacklist, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            $repMsg = $repPts >= 3
                ? "🚫 *تم تسجيل البلاغ الثالث على الصفقة (#{$repCode}) وحظر صاحبها تلقائياً من البورصة.*"
                : "⚠️ *تم تسجيل بلاغ مخالفة على الصفقة (#{$repCode}):* حصل المعلن على نقطة سوداء ({$repPts}/3). عند وصوله لـ 3 نقاط يُحظر تلقائياً.";
            echo json_encode(['success' => true, 'mode' => 'reported', 'reply' => $repMsg, 'black_points' => $repPts], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 4. فلتر تجاري صارم: منع أي أخبار أو بيانات سياسية أو إعلانات قنوات غير تجارية من الدخول لشريط البورصة
        if (empty($imagesList) && !$isCommercialMarketMsg($rawText)) {
            echo json_encode(['success' => false, 'ignored' => true, 'reason' => 'non_commercial_content'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // 4. نشر عرض أو طلب جديد: حرف "ع" / "عرض" = عرض، وحرف "م" / "مطلوب" / "ط" / "طلب" = طلب، وبدونهما: وجود سعر = عرض وبدون سعر = طلب!
        if ($type === '') {
            if (preg_match('/(?:^|[\s:：\-،,|.\r\n()\[\]\/]+)(?:مطلوب\s*شراء|طلب\s*شراء|مطلوب|المطلوب|طلبية|الطلبية|طلبيه|الطلبيه|طلب|الطلب|محتاج|نشتري)(?:$|[\s:：\-،,|.\r\n()\[\]\/]+)/iu', $rawText) || preg_match('/(?:^|[\r\n]+)\s*(?:م|ط)(?:[\s:：\-،,]+)|(?:[\s:：\-،,]+)(?:م|ط)\s*(?:$|[\r\n]+)/iu', $rawText)) {
                $type = 'order';
            } elseif (preg_match('/(?:^|[\s:：\-،,|.\r\n()\[\]\/]+)(?:عرض\s*اسعار|عرض\s*أسعار|عروض\s*اسعار|عروض\s*أسعار|عروض|عرض|العرض|للبيع|متوفر)(?:$|[\s:：\-،,|.\r\n()\[\]\/]+)/iu', $rawText) || preg_match('/^(?:ع)(?:[\s:：\-،,\r\n]+)|(?:[\s:：\-،,\r\n]+)(?:ع)$/iu', $rawText)) {
                $type = 'offer';
            } else {
                // إزالة الكميات والمقاسات (مثل: 5 طن، 3 لينية، 5 لينية، 50 جوال) لفحص ما إذا كان هنالك سعر حقيقي (مثل 725 أو 725.00 جنيه)
                $textWithoutQtyAndSize = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:طن|قنطار|جوال|شوال|كرتونة|كرتونه|باكت|عبوة|عبوات|كيلو|جرام|لينية|لينيه|ملم|مم|متر|قطعة|قطعه|حبة|حبه|ربطة|ربطه|لفة|لفه)\b/iu', ' ', $rawText);
                $hasPriceNumber = preg_match('/(?:\d+(?:[.,]\d+)?\s*(?:ج\.س|جنيه|دولار|\$|ألف|الف|مليون)|(?:=|\bيساوي\b|\bبـ?\s*)\s*\d+|\b\d{1,3}[,\.]\d{3}\b|\b\d{3,9}(?:\.\d{1,2})?\b)/iu', (string)$textWithoutQtyAndSize);
                $type = $hasPriceNumber ? 'offer' : 'order';
            }
        }
        $maxDealCode = 100;
        foreach ($items as $existingIt) {
            $dc = (int)($existingIt['deal_code'] ?? 0);
            if ($dc > $maxDealCode) $maxDealCode = $dc;
        }
        $dealCode = (string)($maxDealCode + 1);
        $wantsMasked = ($privacy === 'masked') || preg_match('/(?:^|\s)(?:سري|خاص|مخفي|بدون\s*اسم|بدون\s*رقم|دلالة|سمسار)(?:\s|$)/u', $rawText);

        $explicitName = '';
        if (preg_match('/^(?:ع|عرض|العرض|م|ط|طلب|الطلب|طلبية|الطلبية|مطلوب)?\s*(?:باسم|التاجر|المورد|شركة|مغلق|مؤسسة)\s+([^:：\-]{2,25})\s*[:：\-]\s*(.+)$/su', $rawText, $m)) {
            $explicitName = trim($m[1]);
            $rawText = trim($m[2]);
        } else {
            // إزالة بادئة أو لاحقة أو سطر مستقل لـ ع / عرض / م / مطلوب / ط / طلب أينما وجدت
            $rawText = trim(preg_replace('/^(?:ع|عرض\s*اسعار|عرض\s*أسعار|عروض|عرض|العرض|م|ط|طلب\s*شراء|طلبات|طلبية|الطلبية|طلبيه|الطلبيه|طلب|الطلب|مطلوب\s*شراء|مطلوب|المطلوب|دلالة|سمسار|بورصة|للبيع)(?:[\s:：\-،,\r\n]+(?:سري|خاص|مخفي|بدون\s*اسم|بدون\s*رقم))?[\s:：\-،,\r\n]+/iu', '', $rawText));
            $rawText = trim(preg_replace('/[\s\r\n|،,:：\-]+(?:عرض\s*اسعار|عرض\s*أسعار|عروض|عرض|العرض|طلب\s*شراء|طلبية|الطلبية|طلب|مطلوب|المطلوب|ع|م|ط)(?:\s+سري)?\s*$/iu', '', $rawText));
            $rawText = trim(preg_replace('/[\r\n]+\s*(?:عرض|العرض|عروض|مطلوب|المطلوب|طلب|طلبية|ع|م|ط)\s*[:：\-]?\s*[\r\n]+/iu', "\n", $rawText));
        }
        if ($rawText === '') {
            $rawText = trim((string)($input['text'] ?? $input['message'] ?? ''));
        }
        // تفنيد فوري للنصوص المتعددة الأسطر بدون أي استدعاء شبكي بطيء يعلق النظام
        $rawText = trim(preg_replace('/[\r\n]+/u', ' | ', $rawText), " |\t");
        if (mb_strlen($rawText, 'UTF-8') > 320) {
            $rawText = mb_substr($rawText, 0, 320, 'UTF-8') . '...';
        }

        $registeredPartyName = '';
        if ($tid > 0 && strlen($phone) >= 9 && file_exists(__DIR__ . '/db.php')) {
            try {
                require_once __DIR__ . '/db.php';
                $pdoB = getDBConnection();
                $last9B = substr($phone, -9);
                foreach (['customers' => 'عميل معتمد', 'suppliers' => 'مورد معتمد'] as $bTbl => $bRole) {
                    $stB = $pdoB->prepare("SELECT data FROM `{$bTbl}` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                    $stB->execute([$tid]);
                    while ($rB = $stB->fetch(PDO::FETCH_ASSOC)) {
                        $oB = json_decode($rB['data'] ?? '{}', true) ?: [];
                        if (!empty($oB['deleted']) || empty($oB['name'])) continue;
                        $pCands = [$oB['whatsapp'] ?? '', $oB['phone'] ?? '', $oB['mobile'] ?? ''];
                        if (!empty($oB['subPhones']) && is_array($oB['subPhones'])) {
                            foreach ($oB['subPhones'] as $spB) $pCands[] = is_array($spB) ? ($spB['phone'] ?? '') : (string)$spB;
                        }
                        foreach ($pCands as $pcB) {
                            $dB = preg_replace('/\D/', '', (string)$pcB);
                            if (strlen($dB) >= 9 && substr($dB, -9) === $last9B) {
                                $registeredPartyName = trim($oB['name']) . ' ✔️';
                                break 3;
                            }
                        }
                    }
                }
                if ($registeredPartyName === '') {
                    $stU = $pdoB->prepare("SELECT full_name, username, phone FROM users WHERE tenant_id = ?");
                    $stU->execute([$tid]);
                    while ($rU = $stU->fetch(PDO::FETCH_ASSOC)) {
                        $dU = preg_replace('/\D/', '', (string)($rU['phone'] ?? ''));
                        if (strlen($dU) >= 9 && substr($dU, -9) === $last9B) {
                            $registeredPartyName = trim((string)($rU['full_name'] ?: $rU['username'] ?: 'عضو مسجل')) . ' ✔️';
                            break;
                        }
                    }
                }
            } catch (Throwable $eB) {}
        }

        if (!empty($input['require_registered']) && $registeredPartyName === '') {
            echo json_encode(['success' => false, 'ignored' => true], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $finalPrivacy = $wantsMasked ? 'masked' : ($privacy ?: 'public');
        $effectiveRealName = $explicitName ?: ($registeredPartyName ?: ($senderName ?: 'تاجر بالسوق'));
        $displaySender = $finalPrivacy === 'masked'
            ? ($type === 'order' ? 'مشتري معتمد' : 'مورد معتمد')
            : $effectiveRealName;

        $newItem = [
            'id' => 'mk_' . time() . '_' . rand(100, 999),
            'deal_code' => $dealCode,
            'type' => $type,
            'privacy' => $finalPrivacy,
            'status' => 'active',
            'sender_name' => $displaySender,
            'real_name' => $effectiveRealName,
            'phone' => $phone ?: '',
            'text' => $rawText,
            'time' => date('H:i'),
            'ts' => time(),
            'publish_at' => !empty($input['instant_publish']) ? time() : (time() + $ownerHoldSec),
            'date' => $today
        ];
        array_unshift($items, $newItem);
        $items = array_slice($items, 0, 60);
        @file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $holdMin = (int)round($ownerHoldSec / 60);
        $privacyNote = $finalPrivacy === 'masked'
            ? "🔒 *خصوصية كاملة:* أُخفي اسمك ورقمك ونُشر بالكود (*#{$dealCode}*)."
            : "🌐 *تواصل مباشر:* بالضغط على العرض تُفتح محادثة واتساب مباشرة معك (*{$displaySender}*).\n• لإخفاء رقمك أرسل: *اخفي رقمي* | لإخفاء اسمك: *اخفي اسمي* | لإغلاق الإعلان فوراً أرسل: *تم*";

        $replyMsg = ($type === 'order' ? "🏛️ *بورصة السيطرة — تم تسجيل طلب الشراء (#{$dealCode})*\n" : "🏛️ *بورصة السيطرة — تم تسجيل عرض البيع (#{$dealCode})*\n")
            . ($holdMin > 0 && empty($input['instant_publish']) ? "⏱️ يمر بالمراجعة الحصرية ({$holdMin} دقائق) ثم يُنشر تلقائياً ما لم يُغلق بـ *تم*.\n" : "")
            . $privacyNote . "\n📊 للأسعار: *ع* | 🛒 للطلبات: *ط*";

        $sanitizeBrokerItems = static function(array $arr): array {
            return array_map(static function($it) {
                if (!is_array($it)) return $it;
                if (($it['privacy'] ?? '') === 'masked') {
                    unset($it['real_name'], $it['phone']);
                    $it['phone'] = '';
                    $it['real_name'] = $it['sender_name'] ?? 'عضو معتمد';
                }
                return $it;
            }, $arr);
        };
        $safeItems = $sanitizeBrokerItems($items);
        $safeNew = $sanitizeBrokerItems([$newItem])[0];
        $ownerVipNotify = ($holdMin > 0 && empty($input['instant_publish']))
            ? ("👑 *سبق المالك الحصري ({$holdMin} دقائق قبل النشر العام) — #" . $dealCode . "*\n"
               . ($type === 'order' ? "🔴 *طلب شراء:* " : "🟢 *عرض بيع:* ") . $rawText . "\n"
               . "👤 المعلن: {$effectiveRealName}" . ($phone ? " (https://wa.me/{$phone})" : "") . "\n"
               . "⚡ إن أردت أخذ الصفقة لنفسك ومنع نشرها للعام أرسل الآن: *تم {$dealCode}*")
            : '';
        // If submitted from Web/Mobile (not internal WA bot), push Owner VIP WhatsApp alert immediately
        $isFromWaBot = stripos((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 'MagaieesBrokerInternal') !== false;
        if ($ownerVipNotify !== '' && !$isFromWaBot && !empty($ownerWaPhones) && function_exists('curl_init')) {
            $waSessions = ['default-saas-admin', 'saas_admin', 'wa_tenant_' . ($tid > 0 ? $tid : 12)];
            foreach ($ownerWaPhones as $vipPh) {
                foreach ($waSessions as $wUid) {
                    $chV = curl_init('http://127.0.0.1:3001/wa/send');
                    curl_setopt_array($chV, [
                        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_TIMEOUT => 3,
                        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                        CURLOPT_POSTFIELDS => json_encode(['userId' => $wUid, 'phone' => $vipPh, 'message' => $ownerVipNotify], JSON_UNESCAPED_UNICODE)
                    ]);
                    $vRes = @curl_exec($chV); $vCode = (int)curl_getinfo($chV, CURLINFO_HTTP_CODE); curl_close($chV);
                    $vDec = $vRes ? @json_decode((string)$vRes, true) : null;
                    if ($vCode >= 200 && $vCode < 300 && is_array($vDec) && !empty($vDec['success'])) break;
                }
            }
        }
        echo json_encode([
            'success' => true, 'mode' => 'added', 'item' => $safeNew, 'reply' => $replyMsg,
            'owner_vip_phone' => $ownerWaPhone, 'owner_vip_phones' => $ownerWaPhones, 'owner_vip_notify' => $ownerVipNotify,
            'items' => $safeItems
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$isInternalVip = (($_SERVER['REMOTE_ADDR'] ?? '') === '127.0.0.1' || ($_SERVER['REMOTE_ADDR'] ?? '') === '::1') && !empty($_SERVER['HTTP_X_INTERNAL_VIP']);
$isVipOwner = $isInternalVip || ($__isAuthed && !empty($_SESSION['role']) && in_array(strtolower((string)$_SESSION['role']), ['owner', 'super_admin', 'admin'], true));
$publicItems = [];
$ownerPendingItems = [];
foreach ($items as $it) {
    if (!is_array($it) || ($it['status'] ?? 'active') === 'closed') continue;
    $pubAt = (int)($it['publish_at'] ?? 0);
    $isPending = ($pubAt > $nowTs);
    if (($it['privacy'] ?? '') === 'masked') {
        $it['phone'] = '';
        $it['real_name'] = $it['sender_name'] ?? 'عضو معتمد';
    }
    $it['pending_owner_sec'] = $isPending ? max(0, $pubAt - $nowTs) : 0;
    if ($isPending) {
        if ($isVipOwner) $ownerPendingItems[] = $it;
        continue;
    }
    $publicItems[] = $it;
}
echo json_encode(['success' => true, 'items' => $publicItems, 'owner_pending' => $ownerPendingItems, 'reports_count' => count($blacklist['reports']), 'prefs' => $savedPrefs], JSON_UNESCAPED_UNICODE);
