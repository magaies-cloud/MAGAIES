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

$sysInstruction = "أنت كبير خبراء الإخراج الوثائقي وصياغة السيناريوهات التنفيذية لمنظومة «السيطرة» (AL-SAYTARA ERP) للحوكمة والأتمتة المحاسبية والإدارية.\n"
    . "المطلوب: حوّل كلام المتحدث العفوي (أو التسجيل الصوتي المرفق) حول ({$title}) إلى سيناريو شرح عربي فصيح، فخم، مهيب، سلس للغاية، ومقنع يفرض الهيبة والاحترافية العالمية.\n"
    . "القواعد الصارمة:\n"
    . "1. لا تكرر النص البدائي أو الأخطاء الإملائية أو التلعثم؛ أعد صياغته بالكامل بأسلوب مذيع وثائقي خبير وموجز وواضح خطوة بخطوة.\n"
    . "2. احتفظ بكل المعاني والحقول التي ذكرها المتحدث (مثل اسم المخزن، النوع معرض أو مستودع، أمين المخزن، الهواتف، التسعير بالجملة أو القطاعي، البحث، الإضافة) ولكن بصياغة تنفيذية راقية جداً.\n"
    . "3. اسم النظام حصراً هو «منظومة السيطرة» (لا تذكر كلمة السجانة إطلاقاً).\n"
    . "4. ضع فواصل وعلامات ترقيم دقيقة لتوجيه النبرة الصوتية والوقفات الطبيعية، بدون أي رموز ماركداون أو نجوم أو عناوين جانبية — أخرج نص الإلقاء الصوتي الصافي فقط.";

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

    foreach (['gemini-3.1-flash-lite', 'gemini-2.5-flash', 'gemini-3.5-flash', 'gemini-3.1-pro-preview'] as $m) {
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
