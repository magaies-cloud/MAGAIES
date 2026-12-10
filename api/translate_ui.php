<?php
/**
 * MAGAIEES ERP — Crash-Proof Multi-Provider AI UI Translation Engine (v6)
 * PHP 8.2 CloudLinux / Hostinger Safe: Zero disabled-function calls (no set_time_limit),
 * zero mbstring dependency requirement, full Throwable guard, instant server seed lookup.
 */
header('Content-Type: application/json; charset=UTF-8');

try {
    $rawBody = @file_get_contents('php://input');
    $raw = $rawBody ? (json_decode($rawBody, true) ?: []) : [];
    $reqLang = strtolower(trim((string)($raw['tl'] ?? 'en')));
    if ($reqLang !== 'en' && $reqLang !== 'zh') {
        echo json_encode(['ok' => true, 'map' => []], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $tl = ($reqLang === 'zh') ? 'zh-CN' : 'en';
    $texts = [];
    if (isset($raw['texts']) && is_array($raw['texts'])) {
        foreach ($raw['texts'] as $item) {
            $clean = trim((string)preg_replace('/\s+/u', ' ', (string)$item));
            if ($clean !== '') $texts[$clean] = true;
        }
        $texts = array_keys($texts);
    }

    if (!$texts) {
        echo json_encode(['ok' => true, 'map' => []], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $cacheDir = __DIR__ . '/../uploads';
    if (!is_dir($cacheDir)) @mkdir($cacheDir, 0777, true);
    $cacheFile = $cacheDir . '/i18n_ui_cache_v6_' . $reqLang . '.json';
    $seedFile = __DIR__ . '/i18n_seed_v5_' . $reqLang . '.json';

    $seed = file_exists($seedFile) ? (json_decode((string)@file_get_contents($seedFile), true) ?: []) : [];
    $dynCache = file_exists($cacheFile) ? (json_decode((string)@file_get_contents($cacheFile), true) ?: []) : [];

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
        if (strpos($t, '﴿') !== false && strpos($t, '﴾') !== false) {
            $out[$t] = $t;
            continue;
        }
        if (isset($dynCache[$t]) && $dynCache[$t] !== '') {
            $out[$t] = $dynCache[$t];
        } elseif (isset($seed[$t]) && $seed[$t] !== '') {
            $out[$t] = $seed[$t];
        } elseif (strlen($t) <= 950) {
            $missing[] = $t;
        }
    }

    if ($missing) {
        $dirty = false;
        $hasCurl = function_exists('curl_init') && function_exists('curl_exec');
        $httpPost = function($url, $postBody) use ($hasCurl) {
            if ($hasCurl) {
                $ch = @curl_init($url);
                if ($ch) {
                    @curl_setopt_array($ch, [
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
                    $r = @curl_exec($ch);
                    $code = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    @curl_close($ch);
                    if ($code === 200 && $r) return $r;
                }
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

        $batches = array_chunk(array_slice($missing, 0, 250), 45);
        $epUrl = 'https://clients5.google.com/translate_a/t?client=dict-chrome-ex&sl=ar&tl=' . urlencode($tl);
        foreach ($batches as $batch) {
            $joined = implode("\n", $batch);
            $resp = $httpPost($epUrl, 'q=' . urlencode($joined));
            $matched = false;
            if ($resp) {
                $j = json_decode((string)$resp, true);
                $full = is_array($j) && isset($j[0]) ? (is_array($j[0]) ? (string)($j[0][0] ?? '') : (string)$j[0]) : '';
                if ($full !== '') {
                    $lines = explode("\n", $full);
                    if (count($lines) === count($batch)) {
                        $matched = true;
                        foreach ($batch as $idx => $orig) {
                            $tr = $cleanTr($lines[$idx]);
                            if ($tr !== '') {
                                $dynCache[$orig] = $tr;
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
                    if ($r1 && ($j1 = json_decode((string)$r1, true)) && isset($j1[0])) {
                        $tr = $cleanTr(is_array($j1[0]) ? ($j1[0][0] ?? '') : $j1[0]);
                    }
                    if ($tr !== '') {
                        $dynCache[$orig] = $tr;
                        $out[$orig] = $tr;
                        $dirty = true;
                    }
                }
            }
        }

        if ($dirty) {
            @file_put_contents($cacheFile, json_encode($dynCache, JSON_UNESCAPED_UNICODE));
        }
    }

    echo json_encode(['ok' => true, 'map' => $out], JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    echo json_encode(['ok' => false, 'map' => isset($out) && is_array($out) ? $out : []], JSON_UNESCAPED_UNICODE);
}
