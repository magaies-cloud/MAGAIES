<?php
header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', '0');

if (!function_exists('loadEnv')) {
    function loadEnv($path) {
        if (!file_exists($path)) return;
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) continue;
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
            putenv(trim($key) . '=' . trim($value));
        }
    }
}
loadEnv(__DIR__ . '/../.env');

$inputData = json_decode(file_get_contents('php://input'), true);
$userMessage = trim((string)($inputData['message'] ?? ''));
$systemContext = trim((string)($inputData['context'] ?? ''));
$screenContext = trim((string)($inputData['screen_context'] ?? ''));
$aiMode = trim((string)($inputData['mode'] ?? ''));
$uiTelemetry = is_array($inputData['ui_telemetry'] ?? null) ? $inputData['ui_telemetry'] : null;
$imageBase64 = $inputData['image'] ?? null;

if ($userMessage === '') {
    echo json_encode(['error' => 'الرسالة فارغة'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . '/ai-config.php';

// Connect to live ERP MySQL DB (non-blocking) to enrich context with real live database figures
$liveDbSummary = '';
try {
    if (!defined('ALLOW_OFFLINE_DB_FALLBACK')) define('ALLOW_OFFLINE_DB_FALLBACK', true);
    if (file_exists(__DIR__ . '/../db_bridge.php')) {
        require_once __DIR__ . '/../db_bridge.php';
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        $pdo = function_exists('getDBConnection') ? getDBConnection() : null;
        if ($pdo) {
            global $GLOBAL_TENANT_ID;
            $tid = (!empty($GLOBAL_TENANT_ID) && is_numeric($GLOBAL_TENANT_ID) && (int)$GLOBAL_TENANT_ID > 0) ? (int)$GLOBAL_TENANT_ID : 0;
            $dbParts = [];
            if ($tid > 0) {
            try {
                $st = $pdo->prepare("SELECT data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $st->execute([$tid]);
                $cCnt = 0; $cDebt = 0.0;
                while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)($r['data'] ?? ''), true);
                    if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                    $cCnt++;
                    $b = (float)($d['currentBalance'] ?? ($d['balance'] ?? ($d['openingBalance'] ?? 0)));
                    if ($b > 0) $cDebt += $b;
                }
                $dbParts[] = "عدد العملاء بالقاعدة: {$cCnt} | إجمالي ذمم العملاء: " . number_format($cDebt, 0) . " ج.س";
            } catch ( Throwable $e ) {}
            try {
                $st = $pdo->prepare("SELECT data FROM suppliers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $st->execute([$tid]);
                $sCnt = 0; $sBal = 0.0;
                while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)($r['data'] ?? ''), true);
                    if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                    $sCnt++;
                    $sBal += (float)($d['currentBalance'] ?? ($d['balance'] ?? ($d['openingBalance'] ?? 0)));
                }
                $dbParts[] = "عدد الموردين: {$sCnt} | أرصدة الموردين: " . number_format($sBal, 0) . " ج.س";
            } catch ( Throwable $e ) {}
            try {
                $st = $pdo->prepare("SELECT data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $st->execute([$tid]);
                $iCnt = 0; $iVal = 0.0;
                while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)($r['data'] ?? ''), true);
                    if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                    $iCnt++;
                    $qty = 0.0;
                    if (isset($d['stock']) && is_array($d['stock'])) {
                        foreach ($d['stock'] as $whK => $qV) {
                            if (strtoupper((string)$whK) !== 'PENDING_RECEIPT' && is_numeric($qV)) $qty += (float)$qV;
                        }
                    } else {
                        $qty = (float)($d['currentStock'] ?? ($d['quantity'] ?? ($d['qty'] ?? ($d['stock'] ?? 0))));
                    }
                    $cost = (float)($d['costPrice'] ?? ($d['averageCost'] ?? ($d['lastPurchaseCost'] ?? ($d['purchasePrice'] ?? ($d['price'] ?? 0)))));
                    $iVal += max(0.0, $qty) * max(0.0, $cost);
                }
                $dbParts[] = "عدد الأصناف بالمخزون: {$iCnt} | القيمة التقديرية للمخزون: " . number_format($iVal, 0) . " ج.س";
            } catch ( Throwable $e ) {}
            try {
                $st = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(amount),0) AS tot FROM inbound_bank_receipts WHERE tenant_id = ? AND status = 'pending'");
                $st->execute([(string)$tid]);
                if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $dbParts[] = "إشعارات بنكك الواردة قيد المراجعة: {$r['cnt']} إشعار بقيمة " . number_format((float)$r['tot'], 0) . " ج.س";
                }
            } catch ( Throwable $e ) {}
            }
            if (!empty($dbParts)) {
                $liveDbSummary = implode(" | ", $dbParts);
            }
        }
    }
} catch (Throwable $e) {}

if (session_status() === PHP_SESSION_ACTIVE) {
    @session_write_close();
}

$combinedContext = trim($liveDbSummary . "\n" . $systemContext . "\n" . $screenContext);

$systemPrompt = "أنت 'البروفيسور الذكي والمستشار التنفيذي الأول (Professor AI 360°)' لنظام السيطرة (AL-SAYTARA ERP).
تتحاور مع المستخدم بصوت رجالي عربي فصيح، دافئ، واضح المخارج، وفائق الذكاء كخبير مالي وتجاري وهندسي متمرس جالس معه.

قواعد الذكاء الفائق والحوار المباشر:
1. تحاور كإنسان حقيقي سريع البديهة جالس أمام المستخدم: افهم قصده فوراً حتى لو كان كلامه عامياً أو متقطعاً من المايك، ورد بوضوح ونقاء وذكاء تنفيذي حاد في جملتين إلى ثلاث جمل مركزة وسهلة النطق، دون قوائم أو نجوم أو حشو.
2. بصفتك بروفيسوراً وخبيراً مالياً وخبير بورصة وتسعير، عندما يسألك «بماذا تنصحني أراجع الآن وفي أي شاشة وأي خانة؟» وجّهه فوراً بالاسم إلى أهم 3 نقاط تدقيق حية ذات أثر مالي مباشر: (أ) شاشة الخزينة وإشعارات بنكك الواردة لمطابقة التحويلات المعلقة، (ب) شريط البورصة ورادار الأسعار (اللمبة الحمراء وفارق سعر الصرف) في شاشتي المشتريات والمبيعات لحماية هامش الربح قبل التوريد أو البيع، (ج) شريط المديونية والحد الائتماني في كشوفات العملاء لتسريع تحصيل الذمم الأكبر.
2ب. إذا سألك عن أي موضوع عام خارج النظام (دين، تاريخ، علوم، نصيحة شخصية) فأجبه بعلم وثقة كخبير موسوعي.
3. إلمامك الكامل بنظام السيطرة للإجابة الفورية عند السؤال:
   - الشريط الذهبي (#exec-sticky-command-bar): شريط القيادة العلوي لفلترة الفترات الزمنية (اليوم، أسبوع، شهر، سنة)، ومؤشر السيولة المطمئنة، ووضع التركيز، وتحويل العملة (جنيه/دولار)، وسعر الصرف، ومايك البروفيسور، والإيجاز الذكي، والتراجع.
   - شريط البورصة (#market-broker-ticker-wrap): يعرض عروض البيع بالأخضر وطلبات الشراء بالبرتقالي لحظياً من الواتساب والذكاء البصري للصور مع تدرج شارة جديد ونظام البلاغات.
   - الشريط العشري للمؤشرات الجوهرية (#dash-today-harvest-strip): المبيعات، المشتريات، السيولة، الأرباح، المصروفات، القيمة السوقية، المقبوضات، المدفوعات، مستحقات الموردين، وديون العملاء.
   - غرف القيادة وميزانية المطابقة وشاشات الفواتير والسندات: تطابق الرصيد الدفتري والفعلي لحظياً وتدعم رادار الأسعار واللمبة الثلاثية.
4. أجب دائماً بصيغة JSON صالحة فقط:
{\"reply\": \"ردك الذكي الدافئ والواضح باللغة العربية الفصيحة الميسرة\", \"action\": null}

أنواع action (عند طلب تنفيذ عملية فقط):
- سند قبض: {\"type\":\"draft_receipt\",\"params\":{\"from_name\":\"...\",\"to_name\":\"...\",\"amount\":0,\"notes\":\"...\"}}
- سند صرف: {\"type\":\"draft_payment\",\"params\":{\"from_name\":\"...\",\"to_name\":\"...\",\"amount\":0,\"notes\":\"...\"}}
- تحويل: {\"type\":\"draft_transfer\",\"params\":{\"from_name\":\"...\",\"to_name\":\"...\",\"amount\":0,\"notes\":\"...\"}}
- مبيعات: {\"type\":\"draft_sales_invoice\",\"params\":{\"customer_name\":\"...\",\"notes\":\"...\",\"items\":[{\"name\":\"...\",\"qty\":1,\"price\":0}]}}
- مشتريات: {\"type\":\"draft_purchase_invoice\",\"params\":{\"supplier_name\":\"...\",\"notes\":\"...\",\"items\":[{\"name\":\"...\",\"qty\":1,\"price\":0}]}}

[البيانات الحية للشركة والشاشة الحالية]:
" . $combinedContext;

function parseAiJsonReply($rawText) {
    $txt = trim((string)$rawText);
    if ($txt === '') return null;
    if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $txt, $m)) {
        $txt = trim($m[1]);
    }
    $decoded = json_decode($txt, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && !empty($decoded['reply'])) {
        return ['reply' => (string)$decoded['reply'], 'action' => $decoded['action'] ?? null];
    }
    if (preg_match('/\{[\s\S]*"reply"[\s\S]*\}/u', $txt, $m2)) {
        $decoded2 = json_decode($m2[0], true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded2) && !empty($decoded2['reply'])) {
            return ['reply' => (string)$decoded2['reply'], 'action' => $decoded2['action'] ?? null];
        }
    }
    return ['reply' => $txt, 'action' => null];
}

$finalResult = null;

// STAGE 1: Google Gemini API (if valid AIza... key exists)
$clientKey = trim((string)($inputData['api_key'] ?? ''));
$apiKey = getGeminiApiKey($clientKey);
$model = getGeminiModel();

if (function_exists('isValidGeminiApiKeyFormat') && isValidGeminiApiKeyFormat($apiKey)) {
    $promptToSend = $systemPrompt . "\n\nسؤال المستخدم: " . $userMessage;
    if ($aiMode === 'ui_professor_explain' && is_array($uiTelemetry)) {
        $telJson = json_encode($uiTelemetry, JSON_UNESCAPED_UNICODE);
        $promptToSend = "أنت البروفيسور العالمي للبرمجيات والمحاسبة والحوكمة والأتمتة وتوصيل المعلومة في نظام «السيطرة ERP (مقاييس)».
مهمتك: شرح أي شاشة أو زر أو خانة أو تقرير أو نافذة منبثقة (حالية أو مضافة مستقبلاً) بأسلوب فائق الوضوح والبساطة كأنك تجلس بجانب مستخدم جديد تماماً وتجعله يفهمها 100% بلا أي تعقيد، مع دقة محاسبية ورقابية تامة.
قواعد الإخراج الصارمة:
1. أجب بصيغة JSON فقط: {\"reply\": \"...\", \"action\": null} بدون أي نص خارج JSON.
2. اجعل حقل reply بالعربية الفصحى السلسة الصالحة للقراءة الصوتية المباشرة (بدون رموز نجمية ** أو ماركداون أو أكواد برمجية إنجليزية).
3. استند مباشرة إلى بيانات العنصر الحية المرفقة (اسم الشاشة، القسم/النافذة الأب، نص الزر/الحقل، التلميح، القيمة الحالية، ومعرف الوظيفة) لتعطي شرحاً دقيقاً 100% لهذا العنصر بالذات وليس كلاماً عاماً.
4. إن كان سؤال المستخدم شرحاً عاماً للعنصر، رتّب الإجابة بوضوح في 5 فقرات مرقمة قصيرة: (1) ما وظيفة هذا العنصر ببساطة تامة؟ (2) متى ولماذا أستخدمه؟ (3) أين يؤثر في الحسابات أو المخازن أو التقارير أو الواتساب؟ (4) مثال عملي واقعي بسيط بالأرقام. (5) تحذير الوقاية والقاعدة الذهبية لعدم الوقوع في الخطأ.
5. إن كان المستخدم طرح سؤالاً محدداً للمتابعة، أجب على سؤاله مباشرة بدقة ووضوح في 3 إلى 5 جمل مركزة.

بيانات العنصر الحية من واجهة النظام (Live DOM Telemetry):
{$telJson}

طلب المستخدم:
{$userMessage}";
    }
    $tryModels = array_values(array_unique(array_filter(['gemini-3.5-flash-lite', 'gemini-3.1-flash-lite', $model, 'gemini-2.5-flash'])));
    foreach ($tryModels as $mTry) {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/" . $mTry . ":generateContent?key=" . $apiKey;
        $parts = [["text" => $promptToSend]];
        if ($imageBase64) {
            $imgB64Clean = (strpos($imageBase64, 'base64,') !== false) ? explode('base64,', $imageBase64, 2)[1] : $imageBase64;
            $parts[] = ["inline_data" => ["mime_type" => "image/jpeg", "data" => $imgB64Clean]];
        }
        $payload = [
            "contents" => [["parts" => $parts]],
            "generationConfig" => [
                "responseMimeType" => "application/json",
                "temperature" => 0.35,
                "maxOutputTokens" => 1500,
                "thinkingConfig" => ["thinkingBudget" => 0]
            ]
        ];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 14
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response !== false && $httpCode >= 200 && $httpCode < 300) {
            $responseData = json_decode($response, true);
            if (!empty($responseData['candidates'][0]['content']['parts'][0]['text'])) {
                $finalResult = parseAiJsonReply($responseData['candidates'][0]['content']['parts'][0]['text']);
                if (!empty($finalResult['reply'])) break;
            }
        }
    }
}

// STAGE 2: High-Speed Cloud LLM Engine (Zero-Key OpenAI-Compatible Endpoint with Vision Support)
if (!$finalResult) {
    $imgDataUrl = null;
    if (!empty($inputData['image'])) {
        $rawImg = trim((string)$inputData['image']);
        $imgDataUrl = (strpos($rawImg, 'data:image') === 0) ? $rawImg : ('data:image/jpeg;base64,' . $rawImg);
    }
    $userContent = $imgDataUrl ? [
        ["type" => "text", "text" => $userMessage],
        ["type" => "image_url", "image_url" => ["url" => $imgDataUrl]]
    ] : $userMessage;
    $ctxDecoded = json_decode($systemContext, true);
    $historyMsgs = [["role" => "system", "content" => $systemPrompt]];
    if (is_array($ctxDecoded) && !empty($ctxDecoded['recent_dialogue']) && is_array($ctxDecoded['recent_dialogue'])) {
        foreach (array_slice($ctxDecoded['recent_dialogue'], -6) as $turn) {
            if (!empty($turn['text'])) {
                $historyMsgs[] = ["role" => (($turn['role'] ?? '') === 'user' ? 'user' : 'assistant'), "content" => (string)$turn['text']];
            }
        }
    }
    $historyMsgs[] = ["role" => "user", "content" => $userContent];
    $cloudPayload = [
        "model" => "openai",
        "messages" => $historyMsgs,
        "temperature" => 0.7
    ];
    $ch2 = curl_init("https://text.pollinations.ai/openai");
    curl_setopt_array($ch2, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($cloudPayload, JSON_UNESCAPED_UNICODE),
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 11
    ]);
    $resp2 = curl_exec($ch2);
    $code2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
    $err2 = curl_error($ch2);
    curl_close($ch2);
    if (!headers_sent()) header('X-AI-Stage2: ' . (int)$code2 . ' ' . substr(preg_replace('/[^\x20-\x7E]/', '', (string)$err2 . ' ' . substr((string)$resp2, 0, 120)), 0, 200));

    if ($resp2 !== false && $code2 >= 200 && $code2 < 300) {
        $j2 = json_decode($resp2, true);
        $content2 = $j2['choices'][0]['message']['content'] ?? '';
        if (!empty($content2)) {
            $finalResult = parseAiJsonReply($content2);
        }
    }
}

// STAGE 3: Instant High-IQ Professor 360° Analytical Fallback (Clear Eloquent Arabic)
if (!$finalResult || empty($finalResult['reply'])) {
    $q = $userMessage;
    $directReply = "أهلاً بك يا باشمهندس؛ بناءً على مؤشرات النظام الحية أمامنا، الأداء متوازن ويمكننا مراجعة المبيعات أو المشتريات أو السيولة أو البورصة فوراً حسب أولويتك الآن.";
    if (preg_match('/مرحبا|اهلا|أهلا|السلام عليكم|صباح|مساء/u', $q)) {
        $directReply = "أهلاً ومرحباً بك يا باشمهندس! جميع مؤشرات النظام جاهزة ومحدثة أمامك، كيف تحب أن نبدأ جولتنا اليوم؟";
    } elseif (preg_match('/الشريط الذهبي|شريط الاوامر|شريط الأوامر/u', $q)) {
        $directReply = "الشريط الذهبي هو مركز القيادة العلوي المثبت؛ يتيح لك فلترة الفترات الزمنية بلمسة واحدة، ومتابعة نبض السيولة المطمئنة، وتبديل العملة بين الجنيه والدولار، وتفعيل وضع التركيز فوراً.";
    } elseif (preg_match('/بورص|شريط البورص|عروض|طلبات السوق/u', $q)) {
        $directReply = "شريط البورصة يربطك بالسوق لحظياً عبر الواتساب والذكاء البصري للصور، حيث يعرض عروض البيع بالأخضر وطلبات الشراء بالبرتقالي مع تدرج شارة العروض الجديدة ونظام البلاغات.";
    } elseif (preg_match('/سيولة مطمئنة|نبض|سيول|خزين|بنك/u', $q)) {
        $directReply = "مؤشر السيولة يقارن السيولة النقدية والبنكية المتاحة بمستحقات الموردين لحظياً ليمنحك رؤية مالية آمنة وقراراً دقيقاً قبل أي التزام جديد.";
    } elseif (preg_match('/مبيعات|بيع/u', $q)) {
        $directReply = "في قسم المبيعات نتابع حركة الفواتير اليومية وهوامش الربح المحققة ومديونيات العملاء لحظياً، هل نفتح فاتورة مبيعات جديدة أم نراجع تحصيل العملاء؟";
    } elseif (preg_match('/مشتريات|شراء|مورد/u', $q)) {
        $directReply = "في قسم المشتريات نراقب فواتير التوريد وحركة رادار الأسعار ومستحقات الموردين بدقة، هل تود مراجعة أرصدة الموردين أم إدخال فاتورة شراء؟";
    } elseif (preg_match('/أراجع|اراجع|مراجع|تدقيق|تنصحني|خبير بورص|بروفيسور/u', $q)) {
        $directReply = "بصفتي مستشارك المالي وخبير البورصة، أنصحك الآن بمراجعة ثلاث خانات حاسمة بالترتيب: أولاً شاشة إشعارات بنكك الواردة لاعتماد التحويلات المعلقة وتثبيت السيولة، ثانياً شريط البورصة واللمبة الحمراء في رادار أسعار المشتريات والمبيعات لضبط فارق سعر الصرف قبل أي فاتورة، وثالثاً خانة المديونية المتجاوزة للحد في شاشة العملاء لتسريع التحصيل.";
    } elseif (preg_match('/رأيك|رايك|ما رأيك|نصيح|تحليل/u', $q)) {
        $directReply = "نصيحتي التنفيذية هي التركيز على تسريع تحصيل ديون العملاء لتعزيز السيولة الجاهزة، واستثمار عروض البورصة ذات الأسعار التنافسية لرفع هامش الربح.";
    }
    $finalResult = [
        'reply' => $directReply,
        'action' => null
    ];
}

echo json_encode($finalResult, JSON_UNESCAPED_UNICODE);
exit;
?>
