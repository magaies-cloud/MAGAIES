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
$lang = trim((string)($in['lang'] ?? 'ar'));
$screen = trim((string)($in['screen'] ?? 'purchase'));
if ($spoken === '') {
    echo json_encode(['success' => false, 'actions' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$apiKey = function_exists('getGeminiApiKey') ? getGeminiApiKey() : '';
if ($apiKey === '') {
    echo json_encode(['success' => true, 'tier' => 'local_only', 'actions' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$vendors = array_slice(array_values(array_filter(array_map('strval', (array)($in['vendors'] ?? [])))), 0, 160);
$warehouses = array_slice(array_values(array_filter(array_map('strval', (array)($in['warehouses'] ?? [])))), 0, 60);
$items = array_slice(array_values(array_filter(array_map('strval', (array)($in['items'] ?? [])))), 0, 220);
$units = array_slice(array_values(array_filter(array_map('strval', (array)($in['units'] ?? [])))), 0, 40);
$banks = array_slice(array_values(array_filter(array_map('strval', (array)($in['banks'] ?? [])))), 0, 50);

$screenAr = $screen === 'sales' ? 'فاتورة المبيعات' : 'فاتورة المشتريات';
$prompt = "أنت البروفيسور العالمي للتحكم الصوتي المحاسبي الوقائي متعدد اللغات (العربية السودانية والفصحى، English، الصينية 中文، والفرنسية Français) في شاشة ({$screenAr} فقط) لنظام السيطرة ERP.\n"
    . "لغة المايك الحالية: {$lang}\n"
    . "النص المنطوق من المستخدم (قد يكون بالعربية أو الإنجليزية أو الصينية أو الفرنسية أو مختلطاً): \"{$spoken}\"\n"
    . "ترجم المعنى دلالياً وطابقه حصرياً مع السجلات المسجلة أدناه (حتى لو نطق المستخدم اسم الصنف أو المورد أو الوحدة أو الأمر بالإنجليزية أو الصينية مثل Steel 3 linya / 钢筋 / 5 tons / 数量5 / 现金 / Cash / Save / 保存):\n\n"
    . "البيانات الفعلية المسجلة في هذه الشاشة فقط (ممنوع منعاً باتاً اختراع اسم غير موجود، وإذا كان الاسم يطابق أكثر من سجل أعد الكلمة المفتاحية للفلترة مع exact=false):\n"
    . "- الموردون: " . implode(' | ', $vendors) . "\n"
    . "- المخازن: " . implode(' | ', $warehouses) . "\n"
    . "- الأصناف: " . implode(' | ', $items) . "\n"
    . "- الوحدات: " . implode(' | ', $units) . "\n"
    . "- البنوك والخزن: " . implode(' | ', $banks) . "\n\n"
    . "قواعد الحوكمة الوقائية الصارمة (Zero Cross-Field Confusion):\n"
    . "1. استخرج كل أمر بالترتيب في مصفوفة actions بصيغة JSON فقط: {\"actions\":[...]}\n"
    . "2. أنواع الأوامر المسموحة حصراً:\n"
    . " - {\"type\":\"vendor\",\"query\":\"اسم المورد المطابق أو كلمة الفلترة\",\"exact\":true/false}\n"
    . " - {\"type\":\"warehouse\",\"name\":\"اسم المخزن الدقيق من قائمة المخازن\"}\n"
    . " - {\"type\":\"description\",\"text\":\"نص البيان بعد كلمة بيان أو ملاحظة\"}\n"
    . " - {\"type\":\"date\",\"iso\":\"YYYY-MM-DD\"}\n"
    . " - {\"type\":\"currency\",\"code\":\"SDG أو USD\"}\n"
    . " - {\"type\":\"exchange_rate\",\"amount\":number}\n"
    . " - {\"type\":\"cost_center\",\"query\":\"اسم مركز الكلفة\"}\n"
    . " - {\"type\":\"item\",\"query\":\"اسم الصنف الدقيق أو كلمة الفلترة\",\"exact\":true/false,\"new_row\":false}\n"
    . " - {\"type\":\"unit\",\"name\":\"اسم الوحدة مثل طن عددي أو طن وزني أو شيله أو سيخه أو قطعة\"}\n"
    . " - {\"type\":\"quantity\",\"amount\":number}\n"
    . " - {\"type\":\"price\",\"amount\":number}\n"
    . " - {\"type\":\"extra_cost\",\"field\":\"transport|labor|additions|tax|discount\",\"amount\":number}\n"
    . " - {\"type\":\"allocation_mode\",\"mode\":\"value|qty|weight|toggle\"}\n"
    . " - {\"type\":\"payment_mode\",\"mode\":\"credit|cash|bank|cheque\"}\n"
    . " - {\"type\":\"cash_payment\",\"amount\":number,\"safe\":\"اسم الخزنة اختياري\",\"ref\":\"رقم المرجع اختياري\",\"note\":\"ملحوظة اختياري\"}\n"
    . " - {\"type\":\"bank_transfer\",\"add_new\":true/false,\"amount\":number,\"ref\":\"رقم التحويلة\",\"bank\":\"اسم البنك\",\"cp_bank\":\"بنك المستفيد اختياري\",\"note\":\"ملحوظة\"}\n"
    . " - {\"type\":\"cheque_payment\",\"add_new\":true/false,\"amount\":number,\"no\":\"رقم الشيك\",\"bank\":\"اسم البنك\",\"due_date\":\"YYYY-MM-DD\",\"note\":\"ملحوظة\"}\n"
    . " - {\"type\":\"credit_due_date\",\"iso\":\"YYYY-MM-DD\"}\n"
    . " - {\"type\":\"command\",\"cmd\":\"save|new|delete|ezn|statement|share|share_wa|share_email|export_excel|print_thermal|print_barcode|back|exit|prev_invoice|next_invoice|ledger|add_vendor|baskool|ai_prices|col_props|add_row|clear_payments|promissory\"}\n"
    . "3. حوّل الأرقام المنطوقة عربياً (مثل عشرة آلاف = 10000، نص مليون = 500000، خمسمائة وستين = 560) إلى أرقام عددية دقيقة.\n"
    . "4. لا تخلط أبداً بين الوحدة (مثل طن عددي/شيلة/سيخة) وبين الصنف (مثل سيخ 3 لينية الأسعد/3 لينية ماستر) أو المخزن (مثل درة اللاماب) أو المورد (مثل محمد علي حسن).\n"
    . "أعد JSON فقط بدون أي شرح.";

$payload = json_encode([
    'contents' => [['parts' => [['text' => $prompt]]]],
    'generationConfig' => [
        'temperature' => 0.02,
        'maxOutputTokens' => 450,
        'responseMimeType' => 'application/json'
    ]
], JSON_UNESCAPED_UNICODE);

$models = function_exists('getGeminiFallbackModels') ? getGeminiFallbackModels() : ['gemini-2.5-flash', 'gemini-flash-latest'];
$actions = [];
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
            if (isset($parsed['actions']) && is_array($parsed['actions'])) {
                $actions = $parsed['actions'];
                $usedModel = $model;
                break;
            }
        }
    }
}

echo json_encode([
    'success' => true,
    'tier' => $usedModel !== '' ? 'cloud_gemini_ai' : 'local_fallback',
    'model' => $usedModel,
    'actions' => $actions
], JSON_UNESCAPED_UNICODE);
