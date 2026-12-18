<?php
// ============================================================================
// ELSAJANA ERP — GENUINE MICROSOFT EDGE NEURAL ARABIC MALE VOICE ENGINE (v6)
// Calm, Clear, Deliberate Pacing (-10% SSML rate + natural punctuation pauses)
// Supports 3 Crystal-Clear Male Dialects:
// 1. egyptian (🇪🇬 اللهجة المصرية الواضحة — صوت رجالي مصري أصيل وهادئ - شاكر)
// 2. sudanese (🇸🇩 اللهجة السودانية الواضحة — صوت رجالي سوداني دافئ وهادئ)
// 3. gulf     (🇸🇦 اللهجة الخليجية / البيضاء — صوت رجالي خليجي واضح وهادئ - حمدان)
// ============================================================================

header('Access-Control-Allow-Origin: *');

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

if ($text === '') {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Empty text']);
    exit;
}

// Unified Studio-Pure HD Neural Voice Library + Google AI Studio 24kHz Gemini Voices
$voiceMap = [
    'warm_professor' => ['voice' => 'ar-OM-AbdullahNeural', 'rate' => '+2%', 'pitch' => '-3Hz', 'gemini' => 'Charon'],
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
$gHash = md5('aistudio_gemini_24k_hd_v1|' . $geminiVoice . '|' . $dialect . '|' . $text);
$gCacheWav = $cacheDir . '/aistudio_hd_v1_' . $gHash . '.wav';
$hash = md5('edge_neural_hd_v21|' . $cfg['voice'] . '|' . $cfg['rate'] . '|' . $cfg['pitch'] . '|' . $text);
$cacheFile = $cacheDir . '/neural_v21_' . $hash . '.mp3';

if (empty($_GET['meta']) && file_exists($gCacheWav) && filesize($gCacheWav) > 1000) {
    header('Content-Type: audio/wav');
    header('Content-Length: ' . filesize($gCacheWav));
    header('Cache-Control: public, max-age=31536000');
    header('X-Voice-Engine: Google-AI-Studio-24kHz-HD');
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

// 1. Acquire per-hash lock & synthesize Google AI Studio 24kHz HD WAV first (saved permanently on disk!)
if (empty($_GET['fast'])) {
    $gLockFp = @fopen($cacheDir . '/aistudio_hd_' . $gHash . '.lock', 'c+');
    if ($gLockFp) @flock($gLockFp, LOCK_EX);
    clearstatcache(true, $gCacheWav);
    if (!file_exists($gCacheWav) || filesize($gCacheWav) <= 1000) {
        @include_once __DIR__ . '/ai-config.php';
        $gKey = function_exists('getGeminiApiKey') ? trim((string)getGeminiApiKey()) : '';
        if ($gKey !== '') {
            $freeLockFile = $cacheDir . '/aistudio_pro_tier_cooldown_' . substr(md5($gKey), 0, 10) . '.flag';
            $flashLockFile = $cacheDir . '/aistudio_flash_cooldown_' . substr(md5($gKey), 0, 10) . '.flag';
            $tryPro = !file_exists($freeLockFile) || (time() - @filemtime($freeLockFile) > 120);
            $tryFlash = !file_exists($flashLockFile) || (time() - @filemtime($flashLockFile) > 120);
            $modelsToTry = [];
            if ($tryPro) $modelsToTry[] = 'gemini-2.5-pro-preview-tts';
            if ($tryFlash) $modelsToTry[] = 'gemini-2.5-flash-preview-tts';
            $promptTxt = "اقرأ النص التالي بالعربية بنبرة مذيع محترف، صوت جهوري واضح ودافئ ومخارج حروف نقية جداً:\n" . $text;
            $gBody = json_encode(['contents' => [['parts' => [['text' => $promptTxt]]]], 'generationConfig' => ['responseModalities' => ['AUDIO'], 'speechConfig' => ['voiceConfig' => ['prebuiltVoiceConfig' => ['voiceName' => $geminiVoice]]]]], JSON_UNESCAPED_UNICODE);
            $gRes = false; $gCode = 0; $usedModel = '';
            foreach ($modelsToTry as $ttsModel) {
                $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . $ttsModel . ':generateContent?key=' . urlencode($gKey));
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $gBody, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 20]);
                $gRes = curl_exec($ch);
                $gCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($gCode === 200 && $gRes) { $usedModel = $ttsModel; @unlink($flashLockFile); if ($ttsModel === 'gemini-2.5-pro-preview-tts') @unlink($freeLockFile); break; }
                if ($ttsModel === 'gemini-2.5-pro-preview-tts' && ($gCode === 429 || $gCode === 403)) { @touch($freeLockFile); }
                if ($ttsModel === 'gemini-2.5-flash-preview-tts' && ($gCode === 429 || $gCode === 403)) { @touch($flashLockFile); }
            }
            $gJson = ($gCode === 200 && $gRes) ? @json_decode($gRes, true) : null;
            $pcmB64 = $gJson['candidates'][0]['content']['parts'][0]['inlineData']['data'] ?? '';
            $pcmRaw = $pcmB64 !== '' ? @base64_decode($pcmB64, true) : false;
            if ($pcmRaw && strlen($pcmRaw) > 800) {
                $samples = array_values(unpack('s*', $pcmRaw));
                $peak = 1; foreach ($samples as $sv) { $a = abs($sv); if ($a > $peak) $peak = $a; }
                $gain = min(3.4, max(1.25, (31500.0 / $peak) * 1.32));
                foreach ($samples as &$sv) { $x = ($sv * $gain) / 32767.0; $y = ($x > 0.85 || $x < -0.85) ? tanh($x * 1.08) / tanh(1.08) : $x; $sv = (int)max(-32200, min(32200, round($y * 32200))); }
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
        header('X-Voice-Engine: Google-AI-Studio-24kHz-HD');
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

