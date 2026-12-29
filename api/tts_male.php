<?php
// ============================================================================
// ELSAJANA ERP — GENUINE MICROSOFT EDGE NEURAL ARABIC MALE VOICE ENGINE (v6)
// Calm, Clear, Deliberate Pacing (-10% SSML rate + natural punctuation pauses)
// Supports 3 Crystal-Clear Male Dialects:
// 1. egyptian (🇪🇬 اللهجة المصرية الواضحة — صوت رجالي مصري أصيل وهادئ - شاكر)
// 2. sudanese (🇸🇩 اللهجة السودانية الواضحة — صوت رجالي سوداني دافئ وهادئ)
// 3. gulf     (🇸🇦 اللهجة الخليجية / البيضاء — صوت رجالي خليجي واضح وهادئ - حمدان)
// ============================================================================

// Sovereign Security: restrict TTS to same-origin authenticated app requests (prevent open public TTS proxy abuse)
$reqHost = preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
$originHdr = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($originHdr !== '' && strcasecmp((string)(parse_url($originHdr, PHP_URL_HOST) ?: ''), $reqHost) === 0) {
    header('Access-Control-Allow-Origin: ' . $originHdr);
    header('Vary: Origin');
}
require_once __DIR__ . '/../mobile_auth_guard.php';
$_ttsUser = function_exists('mg_authenticate_user') ? mg_authenticate_user(null) : null;
if (!$_ttsUser && !mg_is_loopback_request()) {
    $refHost = (string)(parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST) ?: '');
    $secSite = strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
    if ($secSite !== 'same-origin' && ($refHost === '' || strcasecmp($refHost, $reqHost) !== 0)) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Unauthorized TTS request']);
        exit;
    }
}

$text = isset($_GET['text']) ? trim($_GET['text']) : (isset($_POST['text']) ? trim($_POST['text']) : '');
$dialect = isset($_GET['dialect']) ? trim($_GET['dialect']) : (isset($_POST['dialect']) ? trim($_POST['dialect']) : 'egyptian');
if ($text === '') {
    $rawBody = @file_get_contents('php://input');
    if ($rawBody) {
        $jsonBody = @json_decode($rawBody, true);
        if (is_array($jsonBody) && !empty($jsonBody['text'])) {
            $text = trim((string)$jsonBody['text']);
            if (!empty($jsonBody['dialect'])) {
                $dialect = trim((string)$jsonBody['dialect']);
            }
        }
    }
}
if (mb_strlen($text, 'UTF-8') > 1200) {
    $text = mb_substr($text, 0, 1200, 'UTF-8');
}

if ($text === '') {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Empty text']);
    exit;
}

// Unified Studio-Pure HD Neural Voice Library + Google AI Studio 24kHz Gemini Voices
$voiceMap = [
    'warm_professor' => ['voice' => 'ar-OM-AbdullahNeural', 'rate' => '+2%', 'pitch' => '-3Hz', 'gemini' => 'Orus'],
    'warm_male'      => ['voice' => 'ar-OM-AbdullahNeural', 'rate' => '+2%', 'pitch' => '-3Hz', 'gemini' => 'Orus'],
    'female_zariyah' => ['voice' => 'ar-SA-ZariyahNeural',  'rate' => '-3%', 'pitch' => '-2Hz', 'gemini' => 'Aoede'],
    'female_salma'   => ['voice' => 'ar-EG-SalmaNeural',    'rate' => '-3%', 'pitch' => '-2Hz', 'gemini' => 'Kore'],
    'female_fatima'  => ['voice' => 'ar-AE-FatimaNeural',   'rate' => '-3%', 'pitch' => '-2Hz', 'gemini' => 'Leda'],
    'male_hamed'     => ['voice' => 'ar-SA-HamedNeural',    'rate' => '+6%', 'pitch' => '+0Hz', 'gemini' => 'Orus'],
    'male_abdullah'  => ['voice' => 'ar-OM-AbdullahNeural', 'rate' => '+8%', 'pitch' => '+0Hz', 'gemini' => 'Charon'],
    'male_shakir'    => ['voice' => 'ar-EG-ShakirNeural',   'rate' => '+6%', 'pitch' => '+0Hz', 'gemini' => 'Fenrir'],
    'male_muawiya'   => ['voice' => 'ar-SD-MuawiyaNeural',  'rate' => '+6%', 'pitch' => '+0Hz', 'gemini' => 'Puck'],
    'fusha'          => ['voice' => 'ar-SA-HamedNeural',    'rate' => '+6%', 'pitch' => '+0Hz', 'gemini' => 'Orus'],
    'egyptian'       => ['voice' => 'ar-EG-ShakirNeural',   'rate' => '+6%', 'pitch' => '+0Hz', 'gemini' => 'Fenrir'],
    'sudanese'       => ['voice' => 'ar-SD-MuawiyaNeural',  'rate' => '+6%', 'pitch' => '+0Hz', 'gemini' => 'Puck'],
    'gulf'           => ['voice' => 'ar-SA-HamedNeural',    'rate' => '+6%', 'pitch' => '+0Hz', 'gemini' => 'Orus'],
];

if (!isset($voiceMap[$dialect])) {
    $dialect = 'male_hamed';
}
$cfg = $voiceMap[$dialect];

$cacheDir = dirname(__DIR__) . '/uploads/tts_cache';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0777, true);
}

$geminiVoice = $cfg['gemini'] ?? 'Orus';
$styleMap = [
    'warm_professor' => 'warm, deeply human Arabic executive CFO sitting face-to-face, subtle natural breathing, rich chest resonance, calm measured cadence, studio broadcast clarity',
    'warm_male'      => 'warm, deeply human Arabic male advisor, natural breathing and conversational warmth, crisp studio clarity',
    'sudanese'       => 'warm authentic Sudanese Arabic male executive advisor, friendly calm human presence, subtle natural breaths, crystal-clear studio broadcast',
    'male_muawiya'   => 'warm authentic Sudanese Arabic male executive advisor, friendly calm human presence, subtle natural breaths, crystal-clear studio broadcast',
    'gulf'           => 'confident calm Gulf Arabic male executive leader, deeply human tone with natural breaths, crisp broadcast articulation',
    'male_hamed'     => 'confident calm Gulf Arabic male executive leader, deeply human tone with natural breaths, crisp broadcast articulation',
    'egyptian'       => 'warm eloquent Egyptian Arabic male strategist, natural human rhythm and gentle breaths, studio broadcast clarity',
    'male_shakir'    => 'warm eloquent Egyptian Arabic male strategist, natural human rhythm and gentle breaths, studio broadcast clarity',
    'fusha'          => 'eloquent Modern Standard Arabic male professor, warm human breathing and natural pauses, crystal studio clarity',
];
$ttsStyle = $styleMap[$dialect] ?? $styleMap['warm_professor'];

// Arabic broadcast speech normalization so numbers, currencies & percentages sound 100% natural and crisp
$speechText = preg_replace('/[*#`_~]/u', '', $text) ?? $text;
$speechText = str_replace(['ج.س', 'SDG', 'USD', 'SAR', '%'], ['جنيه سوداني', 'جنيه سوداني', 'دولار أمريكي', 'ريال سعودي', ' في المئة'], $speechText);
$speechText = trim(preg_replace('/\s+/u', ' ', $speechText) ?? $speechText);

// Natural human breath & cadence tagging exclusively for Gemini 3.8 Flash TTS (Edge fallback receives clean $speechText!)
$breathMode = !isset($_GET['breath']) || $_GET['breath'] !== '0';
$geminiNaturalText = $speechText;
if ($breathMode && mb_strlen($speechText, 'UTF-8') > 45) {
    $sentences = preg_split('/(?<=[.!؟])\s+/u', $speechText, -1, PREG_SPLIT_NO_EMPTY) ?: [$speechText];
    $tagged = [];
    foreach ($sentences as $idx => $snt) {
        $sntClean = preg_replace('/،\s*/u', '، <short pause> ', trim($snt), 2) ?? trim($snt);
        if ($idx > 0 && $idx % 2 === 1) {
            $tagged[] = '<breath> ' . $sntClean;
        } else {
            $tagged[] = $sntClean;
        }
    }
    $geminiNaturalText = implode(' ', $tagged);
}

$gHash = md5('aistudio_gemini_38_breath_v6|' . $geminiVoice . '|' . $dialect . '|' . $geminiNaturalText);
$gCacheWav = $cacheDir . '/aistudio_hd_v6_' . $gHash . '.wav';
$hash = md5('edge_neural_hd_v21|' . $cfg['voice'] . '|' . $cfg['rate'] . '|' . $cfg['pitch'] . '|' . $speechText);
$cacheFile = $cacheDir . '/neural_v21_' . $hash . '.mp3';

if (empty($_GET['meta']) && file_exists($gCacheWav) && filesize($gCacheWav) > 1000) {
    header('Content-Type: audio/wav');
    header('Content-Length: ' . filesize($gCacheWav));
    header('Cache-Control: public, max-age=31536000');
    header('X-Voice-Engine: Gemini-3.8-Flash-TTS-HumanBreath-24kHz');
    header('X-Voice-Dialect: ' . $dialect);
    readfile($gCacheWav);
    exit;
}

// 0. Exact word timings (for perfect image/voice sync)
if (!empty($_GET['meta'])) {
    header('Content-Type: application/json; charset=utf-8');
    $mf = $cacheFile . '.marks.json';
    if (file_exists($mf)) { header('Cache-Control: public, max-age=31536000'); readfile($mf); } else { header('Cache-Control: no-store'); echo '{"marks":[]}'; }
    exit;
}

// 1. Acquire per-hash lock & synthesize Flagship Gemini 3.8 Flash TTS 24kHz Human-Breath Studio WAV first
if (empty($_GET['fast'])) {
    $gLockFp = @fopen($cacheDir . '/aistudio_hd_' . $gHash . '.lock', 'c+');
    if ($gLockFp) @flock($gLockFp, LOCK_EX);
    clearstatcache(true, $gCacheWav);
    if (!file_exists($gCacheWav) || filesize($gCacheWav) <= 1000) {
        @include_once __DIR__ . '/ai-config.php';
        $gKey = function_exists('getGeminiApiKey') ? trim((string)getGeminiApiKey()) : '';
        if ($gKey !== '') {
            $rawParts = preg_split('/(?<=[.!؟\n])\s+/u', trim($geminiNaturalText), -1, PREG_SPLIT_NO_EMPTY) ?: [$geminiNaturalText];
            $chunks = []; $cur = '';
            foreach ($rawParts as $rp) {
                if ($cur !== '' && mb_strlen($cur . ' ' . $rp, 'UTF-8') > 520) { $chunks[] = $cur; $cur = $rp; }
                else { $cur = $cur === '' ? $rp : ($cur . ' ' . $rp); }
            }
            if ($cur !== '') $chunks[] = $cur;

            $ttsModels = function_exists('getGeminiTtsModels') ? getGeminiTtsModels() : ['gemini-3.8-flash-tts', 'gemini-3.8-flash-lite-tts'];
            $pcmRaw = false;

            foreach ($ttsModels as $ttsModel) {
                $mh = curl_multi_init();
                $handles = [];
                foreach ($chunks as $ci => $cTxt) {
                    $cBody = json_encode([
                        'model' => $ttsModel,
                        'input' => [[
                            'type' => 'user_input',
                            'content' => [[
                                'type' => 'text',
                                'text' => $cTxt,
                                'annotations' => [[
                                    'type' => 'speech_metadata',
                                    'style' => $ttsStyle
                                ]]
                            ]]
                        ]],
                        'response_format' => ['type' => 'audio', 'mime_type' => 'audio/l16'],
                        'generation_config' => [
                            'speech_config' => [
                                ['voice' => $geminiVoice]
                            ]
                        ],
                        'store' => false
                    ], JSON_UNESCAPED_UNICODE);

                    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/interactions');
                    curl_setopt_array($ch, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_POST => true,
                        CURLOPT_POSTFIELDS => $cBody,
                        CURLOPT_HTTPHEADER => [
                            'Content-Type: application/json',
                            'x-goog-api-key: ' . $gKey,
                            'Api-Revision: 2026-05-20'
                        ],
                        CURLOPT_SSL_VERIFYPEER => false,
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                        CURLOPT_CONNECTTIMEOUT => 7,
                        CURLOPT_TIMEOUT => 32
                    ]);
                    curl_multi_add_handle($mh, $ch);
                    $handles[$ci] = $ch;
                }
                do { $mrc = curl_multi_exec($mh, $active); if ($active) curl_multi_select($mh, 0.2); } while ($active && $mrc == CURLM_OK);

                $silencePause = str_repeat("\x00\x00", 4800); // 200ms natural 24kHz breath pause
                $pcmParts = []; $allOk = true;
                foreach ($handles as $ci => $ch) {
                    $cRes = curl_multi_getcontent($ch);
                    $cCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_multi_remove_handle($mh, $ch); curl_close($ch);
                    $cJson = ($cCode >= 200 && $cCode < 300 && $cRes) ? @json_decode($cRes, true) : null;
                    $cB64 = '';
                    if (is_array($cJson) && !empty($cJson['steps']) && is_array($cJson['steps'])) {
                        foreach ($cJson['steps'] as $step) {
                            if (($step['type'] ?? '') !== 'model_output' || empty($step['content'])) continue;
                            foreach ($step['content'] as $blk) {
                                if (($blk['type'] ?? '') === 'audio' && !empty($blk['data'])) {
                                    $cB64 = (string)$blk['data'];
                                }
                            }
                        }
                    }
                    $cRaw = $cB64 !== '' ? @base64_decode($cB64, true) : false;
                    if ($cRaw && strlen($cRaw) > 400) {
                        // Strip 44-byte RIFF WAV header if server returned WAV so PCM stitching & mastering stay glitch-free
                        if (substr($cRaw, 0, 4) === 'RIFF' && strlen($cRaw) > 48) {
                            $dataPos = strpos($cRaw, 'data');
                            if ($dataPos !== false && $dataPos < 256) {
                                $cRaw = substr($cRaw, $dataPos + 8);
                            } else {
                                $cRaw = substr($cRaw, 44);
                            }
                        }
                        if (strlen($cRaw) % 2 === 1) $cRaw = substr($cRaw, 0, -1);
                        $pcmParts[] = $cRaw;
                    } else {
                        $allOk = false;
                    }
                }
                curl_multi_close($mh);
                if ($allOk && count($pcmParts) > 0) {
                    $pcmRaw = implode($silencePause, $pcmParts);
                    break;
                }
            }

            if ($pcmRaw && strlen($pcmRaw) > 800) {
                $samples = array_values(unpack('s*', $pcmRaw));
                $cntS = count($samples);
                $dcMean = $cntS > 0 ? (array_sum($samples) / $cntS) : 0.0;
                $peak = 1;
                foreach ($samples as &$sv0) { $sv0 = (int)round($sv0 - $dcMean); $a = abs($sv0); if ($a > $peak) $peak = $a; }
                unset($sv0);
                // Studio -0.7 dBFS broadcast peak normalization + DC-offset removal
                $gain = min(2.25, max(0.88, 30100.0 / $peak));
                foreach ($samples as &$sv) { $sv = (int)max(-32000, min(32000, round($sv * $gain))); }
                unset($sv);
                $boostedPcm = pack('s*', ...$samples);
                $dLen = strlen($boostedPcm);
                $wavHdr = pack('a4Va4a4VvvVVvva4V', 'RIFF', 36 + $dLen, 'WAVE', 'fmt ', 16, 1, 1, 24000, 48000, 2, 16, 'data', $dLen);
                @file_put_contents($gCacheWav . '.tmp', $wavHdr . $boostedPcm);
                @rename($gCacheWav . '.tmp', $gCacheWav);
            }
        }
    }
    if ($gLockFp) { @flock($gLockFp, LOCK_UN); @fclose($gLockFp); }
    clearstatcache(true, $gCacheWav);
    if (file_exists($gCacheWav) && filesize($gCacheWav) > 1000) {
        header('Content-Type: audio/wav');
        header('Content-Length: ' . filesize($gCacheWav));
        header('Cache-Control: public, max-age=31536000');
        header('X-Voice-Engine: Gemini-3.8-Flash-TTS-HumanBreath-24kHz');
        header('X-Voice-Dialect: ' . $dialect);
        readfile($gCacheWav);
        exit;
    }
}

// 1-Fallback: Instant 0.001s response from legacy Edge disk cache if AI Studio unavailable
if (file_exists($cacheFile) && filesize($cacheFile) > 500) {
    header('Content-Type: audio/mpeg');
    header('Content-Length: ' . filesize($cacheFile));
    header('Cache-Control: public, max-age=31536000');
    header('X-Voice-Engine: Edge-Neural-Male');
    header('X-Voice-Dialect: ' . $dialect);
    readfile($cacheFile);
    exit;
}

// 1B. Instant non-blocking fast mode (<10ms): if not cached yet, warm in background and return 204 immediately
if (!empty($_GET['fast'])) {
    $scriptPath = __DIR__ . '/edge_male_tts.cjs';
    $nodeBin = @file_exists('C:\\Program Files\\nodejs\\node.exe') ? '"C:\\Program Files\\nodejs\\node.exe"' : 'node';
    $payloadB64 = 'JSONB64:' . base64_encode(json_encode(['text' => $text, 'outFile' => $cacheFile, 'voice' => $cfg['voice'], 'rate' => $cfg['rate'], 'pitch' => $cfg['pitch']], JSON_UNESCAPED_UNICODE));
    $bgCmd = (DIRECTORY_SEPARATOR === '\\') ? ('start /B "" ' . $nodeBin . ' ' . escapeshellarg($scriptPath) . ' ' . escapeshellarg($payloadB64) . ' >NUL 2>&1') : ($nodeBin . ' ' . escapeshellarg($scriptPath) . ' ' . escapeshellarg($payloadB64) . ' >/dev/null 2>&1 &');
    @pclose(@popen($bgCmd, 'r'));
    http_response_code(204);
    exit;
}

// 2. Acquire per-hash lock so concurrent requests never collide on the same MP3 file
$lockFile = $cacheDir . '/neural_male_v6_' . $hash . '.lock';
$lockFp = @fopen($lockFile, 'c+');
if ($lockFp) {
    @flock($lockFp, LOCK_EX);
}

clearstatcache(true, $cacheFile);
if (file_exists($cacheFile) && filesize($cacheFile) > 500) {
    if ($lockFp) { @flock($lockFp, LOCK_UN); @fclose($lockFp); }
    header('Content-Type: audio/mpeg');
    header('Content-Length: ' . filesize($cacheFile));
    header('Cache-Control: public, max-age=31536000');
    header('X-Voice-Engine: Edge-Neural-Male');
    header('X-Voice-Dialect: ' . $dialect);
    readfile($cacheFile);
    exit;
}

// 3A. Fast Direct Microsoft Edge Neural Voice via edge_male_tts.cjs (zero blocking cURL overhead)
clearstatcache(true, $cacheFile);
if (!file_exists($cacheFile) || filesize($cacheFile) <= 500) {
$scriptPath = __DIR__ . '/edge_male_tts.cjs';
$nodeCandidates = [
    'C:\\Program Files\\nodejs\\node.exe',
    'node',
    '/usr/bin/node',
    '/usr/local/bin/node'
];
$nodeRaw = 'node';
foreach ($nodeCandidates as $cand) {
    if ($cand !== 'node' && @file_exists($cand)) { $nodeRaw = $cand; break; }
}
$tmpFile = $cacheFile . '.' . getmypid() . '_' . mt_rand(1000, 9999) . '.tmp';
$payloadB64 = 'JSONB64:' . base64_encode(json_encode([
    'text'    => $text,
    'outFile' => $tmpFile,
    'voice'   => $cfg['voice'],
    'rate'    => $cfg['rate'],
    'pitch'   => $cfg['pitch'],
], JSON_UNESCAPED_UNICODE));

$cmd = escapeshellarg($nodeRaw) . ' ' . escapeshellarg($scriptPath) . ' ' . escapeshellarg($payloadB64) . ' 2>&1';
if (DIRECTORY_SEPARATOR === '\\') {
    $cmd = 'cmd /s /c "' . $cmd . '"';
}

$output = @shell_exec($cmd);

// Retry once if transient socket hiccup occurred
if (!file_exists($tmpFile) || filesize($tmpFile) <= 500) {
    usleep(180000);
    $output = @shell_exec($cmd);
}

if (file_exists($tmpFile) && filesize($tmpFile) > 500) {
    @rename($tmpFile, $cacheFile);
    if (file_exists($tmpFile . '.marks.json')) { @rename($tmpFile . '.marks.json', $cacheFile . '.marks.json'); }
    if (!file_exists($cacheFile)) {
        @copy($tmpFile, $cacheFile);
        @unlink($tmpFile);
    }
} else {
    @unlink($tmpFile);
    @unlink($tmpFile . '.marks.json');
}
}

if ($lockFp) {
    @flock($lockFp, LOCK_UN);
    @fclose($lockFp);
}

clearstatcache(true, $cacheFile);
if (file_exists($cacheFile) && filesize($cacheFile) > 500) {
    header('Content-Type: audio/mpeg');
    header('Content-Length: ' . filesize($cacheFile));
    header('Cache-Control: public, max-age=31536000');
    header('X-Voice-Engine: Edge-Neural-Male');
    header('X-Voice-Dialect: ' . $dialect);
    readfile($cacheFile);
    exit;
}

// STRICT MALE-ONLY POLICY: Never fallback to Google Translate female TTS under any circumstance.
http_response_code(503);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok' => false, 'error' => 'Male neural voice synthesis temporarily busy, retry']);

