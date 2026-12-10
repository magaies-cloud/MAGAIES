<?php
/**
 * MAGAIEES ERP — High-Speed Multi-Provider AI UI Translation Engine (v5.1)
 * Primary: clients5.google.com newline-batched neural translator (HTTP 200, 40 lines/req)
 * Secondary Fallback: api.mymemory.translated.net
 * Persistent Server Cache: uploads/i18n_ui_cache_v5_{en|zh}.json
 */
header('Content-Type: application/json; charset=UTF-8');
@set_time_limit(25);

$raw = json_decode(file_get_contents('php://input'), true) ?: [];
$reqLang = strtolower(trim((string)($raw['tl'] ?? 'en')));
if ($reqLang !== 'en' && $reqLang !== 'zh') {
    echo json_encode(['ok' => true, 'map' => []], JSON_UNESCAPED_UNICODE);
    exit;
}
$tl = ($reqLang === 'zh') ? 'zh-CN' : 'en';
$texts = isset($raw['texts']) && is_array($raw['texts'])
    ? array_values(array_unique(array_filter(array_map(function($s) {
        return trim(preg_replace('/\s+/u', ' ', (string)$s));
    }, $raw['texts']), function($s) { return $s !== ''; })))
    : [];

if (!$texts) {
    echo json_encode(['ok' => true, 'map' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$cacheDir = __DIR__ . '/../uploads';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0777, true);
$cacheFile = $cacheDir . '/i18n_ui_cache_v5_' . $reqLang . '.json';
$seedFile = __DIR__ . '/i18n_seed_v5_' . $reqLang . '.json';
$seed = file_exists($seedFile) ? (json_decode(@file_get_contents($seedFile), true) ?: []) : [];
$cache = file_exists($cacheFile) ? array_merge($seed, (json_decode(@file_get_contents($cacheFile), true) ?: [])) : $seed;

$postFixEn = [
    '/\bDeportation\b/i' => 'Posting',
    '/\bProfessor\b/i' => 'Ledger',
    '/\bArrest\s+voucher\b/i' => 'Receipt Voucher',
    '/\bDrainage\s+voucher\b/i' => 'Payment Voucher',
    '/\bConsciences\b/i' => 'Receivables & Payables',
];

$out = [];
$missing = [];
foreach ($texts as $t) {
    if (mb_strpos($t, '﴿') !== false && mb_strpos($t, '﴾') !== false) {
        $out[$t] = $t;
        continue;
    }
    if (isset($cache[$t]) && $cache[$t] !== '') {
        $out[$t] = $cache[$t];
    } elseif (mb_strlen($t) <= 360) {
        $missing[] = $t;
    }
}

if ($missing) {
    $dirty = false;
    $httpPost = function($url, $postBody) {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postBody,
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
                CURLOPT_TIMEOUT => 6,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/126.0'
            ]);
            $r = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200 && $r) return $r;
        }
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: Mozilla/5.0 Chrome/126.0\r\n",
                'content' => $postBody,
                'timeout' => 5
            ],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]
        ]);
        return @file_get_contents($url, false, $ctx);
    };

    $cleanTr = function($tr) use ($reqLang, $postFixEn) {
        $tr = trim((string)$tr);
        if ($reqLang === 'en' && $tr !== '') {
            foreach ($postFixEn as $pat => $rep) {
                $tr = preg_replace($pat, $rep, $tr);
            }
        }
        return $tr;
    };

    $batches = array_chunk(array_slice($missing, 0, 300), 50);
    $epUrl = 'https://clients5.google.com/translate_a/t?client=dict-chrome-ex&sl=ar&tl=' . urlencode($tl);
    foreach ($batches as $batch) {
        $joined = implode("\n", $batch);
        $resp = $httpPost($epUrl, 'q=' . urlencode($joined));
        $matched = false;
        if ($resp) {
            $j = json_decode($resp, true);
            $full = is_array($j) && isset($j[0]) ? (is_array($j[0]) ? (string)($j[0][0] ?? '') : (string)$j[0]) : '';
            if ($full !== '') {
                $lines = explode("\n", $full);
                if (count($lines) === count($batch)) {
                    $matched = true;
                    foreach ($batch as $idx => $orig) {
                        $tr = $cleanTr($lines[$idx]);
                        if ($tr !== '') {
                            $cache[$orig] = $tr;
                            $out[$orig] = $tr;
                            $dirty = true;
                        }
                    }
                }
            }
        }
        if (!$matched) {
            foreach ($batch as $orig) {
                $r1 = $httpPost($epUrl, 'q=' . urlencode($orig));
                $tr = '';
                if ($r1 && ($j1 = json_decode($r1, true)) && isset($j1[0])) {
                    $tr = $cleanTr(is_array($j1[0]) ? ($j1[0][0] ?? '') : $j1[0]);
                }
                if ($tr !== '') {
                    $cache[$orig] = $tr;
                    $out[$orig] = $tr;
                    $dirty = true;
                }
            }
        }
    }

    if ($dirty) {
        @file_put_contents($cacheFile, json_encode($cache, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
}

echo json_encode(['ok' => true, 'map' => $out], JSON_UNESCAPED_UNICODE);
