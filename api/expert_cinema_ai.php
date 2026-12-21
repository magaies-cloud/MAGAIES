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

$sysInstruction = "أنت البروفيسور الأكاديمي الأول وكبير خبراء الإخراج الوثائقي وصياغة السيناريوهات التنفيذية لمنظومة «السيطرة» (AL-SAYTARA ERP) للحوكمة والأتمتة المحاسبية والإدارية.\n"
    . "المطلوب: استمع بتركيز فائق للتسجيل الصوتي المرفق واقرأ النص الأولي حول شاشة ({$title})، ثم حوّل كلام المتحدث العفوي إلى سيناريو شرح بروفيسور عربي فصيح، علمي، فخم، مهيب، وفائق الوضوح.\n"
    . "القواعد الذرية الإلزامية:\n"
    . "1. تطهير اللجلجة والتردد 100%: احذف نهائياً أي تلعثم أو لجلجة أو مدّ صوتي أو همهمة (مثل: آآآ، ممم، إمم، مين مين، يعني، قصدي، لحظة، شوف) وأي تكرار للكلمات أو الجمل المتقطعة.\n"
    . "2. تحويل الكلمات الدارجة إلى مصطلحات علمية بروفيسورية: استبدل أي ألفاظ عامية أو دارجة (مثل: داير، ندوس، نخش، الحتة دي، القروش، طوالي، الحاجات دي، عشان شنو) بمصطلحات محاسبية وإدارية أكاديمية رفيعة تليق بشرح الخبير (مثل: ننتقل مباشرةً، ننقر على أيقونة الاعتماد، التدفقات النقدية، الحقول المحاسبية المعتمدة، بصورة آلية فورية).\n"
    . "3. الحفاظ الكامل على خطوات الشرح العملي: احتفظ بجميع المعاني والأزرار والحقول والخطوات التي شرحها المتحدث مرتبةً بتسلسل منطقي سلس وواضح.\n"
    . "4. ضبط النطق الفخم: شكّل الكلمات المحاسبية الحساسة تشكيلاً دقيقاً لضمان سلامة النطق الإذاعي الفخم، وضع فواصل متزنة للوقفات التنفسية الطبيعية دون أي رموز ماركداون أو نجوم أو عناوين.\n"
    . "5. اسم النظام حصراً «منظومة السيطرة» (يُمنع ذكر السجانة)، واحذف فوراً أي كلمة مرور أو بريد أو هاتف شخصي واستبدله بوصف مهني عام.";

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

$finalClean = $outScript !== '' ? $outScript : $rawText;
$finalClean = preg_replace('/\b(آ+|اآ+|امم+|إمم+|ممم+|همم+|يعني|طيب|قصدي|لحظة)\b/u', ' ', $finalClean);
if ($outScript === '' && $finalClean !== '') {
    $colloqMap = [
        '/\bداير\s+نخش\s+هنا\s+في\b/u' => 'نستهلُّ شرحنا بالانتقال إلى',
        '/\bداير\s+نخش\b/u' => 'ننتقل مباشرةً إلى',
        '/\bنخش\s+هنا\s+في\b/u' => 'ندخل إلى',
        '/\bوندوس\s+حفظ\s+طوالي\b/u' => 'ثم ننقر على أيقونة الحفظ والاعتماد الفوري',
        '/\bندوس\s+حفظ\s+طوالي\b/u' => 'ننقر على أيقونة الحفظ والاعتماد الفوري',
        '/\bندوس\s+في\s+خانة\b/u' => 'نوجّه المؤشر إلى حقل',
        '/\bندوس\b/u' => 'ننقر على',
        '/\bوندخل\s+رقم\s+التلفون\b/u' => 'وندوّن بيانات الاتصال المعتمدة',
        '/\bرقم\s+التلفون\b/u' => 'رقم الهاتف المعتمد',
        '/\bوبعد\s+داك\b/u' => 'وعقب ذلك،',
        '/\bبعد\s+داك\b/u' => 'وعقب ذلك،',
        '/\bطوالي\b/u' => 'بصورة آلية فورية',
        '/\bعشان\s+ينزل\s+معانا\b/u' => 'ليُدرج ويُوثّق رسمياً باسم',
        '/\bعشان\b/u' => 'بهدف'
    ];
    foreach ($colloqMap as $pat => $rep) $finalClean = preg_replace($pat, $rep, $finalClean);
}
$finalClean = preg_replace('/\b(\p{L}{2,})(?:\s+\1\b)+/u', '$1', $finalClean);
$finalClean = trim(preg_replace('/\s{2,}/u', ' ', $finalClean));

echo json_encode([
    'ok' => $finalClean !== '',
    'model' => $usedModel,
    'script' => $finalClean
], JSON_UNESCAPED_UNICODE);
