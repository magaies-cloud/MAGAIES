<?php
header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', '0');

require_once __DIR__ . '/ai-config.php';
$gKey = function_exists('getGeminiApiKey') ? trim((string)getGeminiApiKey()) : '';
$in = json_decode((string)file_get_contents('php://input'), true) ?: [];
$title = trim((string)($in['title'] ?? 'شاشة النظام'));
$rawText = trim((string)($in['raw_text'] ?? ''));
$audioB64 = trim((string)($in['audio_base64'] ?? ''));
$audioMime = trim((string)($in['audio_mime'] ?? 'audio/webm')) ?: 'audio/webm';

if ($rawText === '' && $audioB64 === '') {
    echo json_encode(['ok' => false, 'script' => ''], JSON_UNESCAPED_UNICODE);
    exit;
}

$sysInstruction = "أنت البروفيسور وكبير خبراء الإخراج الوثائقي وصياغة السيناريوهات التنفيذية لمنظومة «السيطرة» (AL-SAYTARA ERP) للحوكمة والأتمتة المحاسبية والإدارية.\n"
    . "المطلوب: استمع بتركيز فائق للتسجيل الصوتي المرفق (حتى لو كان الصوت منخفضاً أو غير واضح أو به ضوضاء) واقرأ النص الأولي حول شاشة ({$title})، ثم حوّل كلام المتحدث العفوي أو العامي أو المتردد إلى سيناريو بروفيسور عربي فصيح، فخم، مهيب، سلس للغاية، وواضح تماماً.\n"
    . "القواعد الصارمة:\n"
    . "1. احذف تماماً أي تردد أو تلعثم أو همهمة (مثل: آآآ، اممم، يعني، قصدي، لحظة) أو تكرار كلمات أو جمل ركيكة أو غير مكتملة، وأعد صياغة الفكرة المقصودة بلغة بروفيسور أكاديمي خبير وموجز ومرتب خطوة بخطوة.\n"
    . "2. احتفظ بجميع المعاني والحقول والأزرار والخطوات العملية التي قصدها المتحدث داخل الشاشة، وصُغها بأسلوب تنفيذي راقٍ وسهل الفهم للمستخدم.\n"
    . "3. اسم النظام حصراً هو «منظومة السيطرة» (لا تذكر كلمة السجانة إطلاقاً).\n"
    . "4. حماية الخصوصية والأمان: إذا نطق المتحدث أي كلمة مرور أو رمز PIN أو اسم مستخدم شخصي أو بريد إلكتروني أو رقم هاتف حقيقي أثناء التجربة، احذفه فوراً من النص واستبدله بوصف مهني عام (مثل: بيانات الدخول المعتمدة أو رقم الهاتف المسجل).\n"
    . "5. ضع فواصل وعلامات ترقيم دقيقة لتوجيه النبرة الصوتية والوقفات الطبيعية وتجاوز أي فترات صمت أو انتظار تحميل، بدون أي رموز ماركداون أو نجوم أو عناوين جانبية — أخرج نص الإلقاء الصوتي الصافي فقط.";

$outScript = '';
$usedModel = '';

if ($gKey !== '') {
    $parts = [];
    if ($audioB64 !== '') {
        if (strpos($audioB64, 'base64,') !== false) {
            $audioB64 = substr($audioB64, strpos($audioB64, 'base64,') + 7);
        }
        $parts[] = ['inlineData' => ['mimeType' => preg_replace('/;.*$/', '', $audioMime), 'data' => $audioB64]];
    }
    $userPrompt = "عنوان الشاشة: {$title}\n"
        . ($rawText !== '' ? "النص الأولي المستخلص: {$rawText}\n" : '')
        . "أعد صياغة هذا الشرح الآن إلى سيناريو إلقاء صوتي عالمي فخم وواضح لمنظومة السيطرة:";
    $parts[] = ['text' => $userPrompt];

    $payload = json_encode([
        'systemInstruction' => ['parts' => [['text' => $sysInstruction]]],
        'contents' => [['role' => 'user', 'parts' => $parts]],
        'generationConfig' => ['temperature' => 0.45, 'maxOutputTokens' => 900]
    ], JSON_UNESCAPED_UNICODE);

    foreach (['gemini-3.1-flash-lite', 'gemini-3.1-pro-preview', 'gemini-2.5-flash', 'gemini-2.0-flash'] as $m) {
        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . $m . ':generateContent?key=' . urlencode($gKey));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT => 20
        ]);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code === 200 && $res) {
            $j = @json_decode($res, true);
            $cand = trim((string)($j['candidates'][0]['content']['parts'][0]['text'] ?? ''));
            $cand = trim(preg_replace('/[*#_`~]+/u', '', $cand));
            if ($cand !== '') {
                $outScript = $cand;
                $usedModel = $m;
                break;
            }
        }
    }
}

if ($outScript === '' && $rawText !== '') {
    $cloudPayload = json_encode([
        'model' => 'openai',
        'temperature' => 0.45,
        'messages' => [
            ['role' => 'system', 'content' => $sysInstruction],
            ['role' => 'user', 'content' => "عنوان الشاشة: {$title}\nالنص الأولي: {$rawText}\nأعد صياغته الآن إلى نص إلقاء صوتي فخم لمنظومة السيطرة بدون أي رموز:"]
        ]
    ], JSON_UNESCAPED_UNICODE);
    $ch2 = curl_init('https://text.pollinations.ai/openai');
    curl_setopt_array($ch2, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $cloudPayload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 14
    ]);
    $res2 = curl_exec($ch2);
    $code2 = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE);
    curl_close($ch2);
    if ($code2 >= 200 && $code2 < 300 && $res2) {
        $j2 = @json_decode($res2, true);
        $cand2 = trim((string)($j2['choices'][0]['message']['content'] ?? ''));
        $cand2 = trim(preg_replace('/[*#_`~]+/u', '', $cand2));
        if ($cand2 !== '') {
            $outScript = $cand2;
            $usedModel = 'cloud-executive';
        }
    }
}

echo json_encode([
    'ok' => $outScript !== '',
    'model' => $usedModel,
    'script' => $outScript !== '' ? $outScript : $rawText
], JSON_UNESCAPED_UNICODE);
