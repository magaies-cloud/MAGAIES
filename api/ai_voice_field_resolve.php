<?php
@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/../mobile_auth_guard.php';
require_once __DIR__ . '/ai-config.php';

$_pdoAuth = function_exists('getDBConnection') ? getDBConnection() : null;
requireMobileAuth($_pdoAuth, true);

$in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$spoken = trim((string)($in['spoken'] ?? ''));
$fieldKind = trim((string)($in['fieldKind'] ?? 'generic'));
$candidates = is_array($in['candidates'] ?? null) ? array_slice(array_values(array_unique(array_filter(array_map('strval', $in['candidates'])))), 0, 140) : [];

if ($spoken === '') {
    echo json_encode(['success' => false, 'query' => ''], JSON_UNESCAPED_UNICODE);
    exit;
}

$apiKey = getGeminiApiKey();
if ($apiKey === '' || empty($candidates)) {
    echo json_encode(['success' => true, 'query' => $spoken, 'tier' => 'local_only'], JSON_UNESCAPED_UNICODE);
    exit;
}

$candList = implode("\n- ", $candidates);
$prompt = "أنت محرك ذكاء اصطناعي فائق الدقة لفلترة الحقول الصوتية باللهجة السودانية والعربية في نظام ERP تجاري.\n"
    . "نوع الحقل المستهدف: {$fieldKind}\n"
    . "النص المنطوق من المستخدم: \"{$spoken}\"\n"
    . "القائمة الفعلية المسجلة في هذه المنشأة:\n- {$candList}\n\n"
    . "المطلوب بدقة صارمة:\n"
    . "1. إذا كان المستخدم ينطق اسماً عاماً يطابق عدة سجلات (مثل \"محمد\" أو \"حديد\" أو \"أسمنت\") فأعد الكلمة النظيفة نفسها للفلترة حتى تظهر كل المطابقات في القائمة.\n"
    . "2. إذا كان هناك خطأ نطق أو وصف دارجي سوداني يقصد سجلاً محدداً من القائمة أعلاه فأعد الاسم المطابق الدقيق (أو الكلمة المفتاحية الأدق منه) كما هو مكتوب في القائمة.\n"
    . "3. لا تخترع أسماء غير موجودة، وأعد JSON فقط بالشكل: {\"query\":\"...\",\"confidence\":0.95}";

$payload = json_encode([
    'contents' => [['parts' => [['text' => $prompt]]]],
    'generationConfig' => [
        'temperature' => 0.05,
        'maxOutputTokens' => 80,
        'responseMimeType' => 'application/json'
    ]
], JSON_UNESCAPED_UNICODE);

$models = function_exists('getGeminiFallbackModels') ? getGeminiFallbackModels() : ['gemini-2.5-flash', 'gemini-flash-latest'];
$bestQuery = $spoken;
$usedModel = '';

foreach (array_slice($models, 0, 2) as $model) {
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code === 200 && $res) {
        $j = @json_decode($res, true);
        $txt = trim((string)($j['candidates'][0]['content']['parts'][0]['text'] ?? ''));
        if ($txt !== '') {
            $parsed = @json_decode($txt, true);
            if (!empty($parsed['query']) && is_string($parsed['query'])) {
                $bestQuery = trim($parsed['query']);
                $usedModel = $model;
                break;
            }
        }
    }
}

echo json_encode([
    'success' => true,
    'query' => $bestQuery,
    'tier' => $usedModel !== '' ? 'cloud_gemini_ai' : 'local_fallback',
    'model' => $usedModel
], JSON_UNESCAPED_UNICODE);
