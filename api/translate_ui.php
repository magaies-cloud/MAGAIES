<?php
header('Content-Type: application/json; charset=UTF-8');
$raw = json_decode(file_get_contents('php://input'), true) ?: [];
$tl = ($raw['tl'] ?? 'en') === 'zh' ? 'zh-CN' : 'en';
$texts = isset($raw['texts']) && is_array($raw['texts']) ? array_values(array_unique(array_filter(array_map('trim', $raw['texts'])))) : [];
if (!$texts) { echo json_encode(['ok' => true, 'map' => []]); exit; }

$cacheDir = __DIR__ . '/../uploads';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0777, true);
$cacheFile = $cacheDir . '/i18n_ui_cache_' . ($tl === 'zh-CN' ? 'zh' : 'en') . '.json';
$cache = file_exists($cacheFile) ? (json_decode(@file_get_contents($cacheFile), true) ?: []) : [];

$out = [];
$missing = [];
foreach ($texts as $t) {
    if (isset($cache[$t]) && $cache[$t] !== '') {
        $out[$t] = $cache[$t];
    } elseif (mb_strlen($t) <= 220) {
        $missing[] = $t;
    }
}

if ($missing) {
    $fetchUrl = function($u) {
        if (function_exists('curl_init')) {
            $ch = curl_init($u);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0, CURLOPT_USERAGENT => 'Mozilla/5.0']);
            $r = curl_exec($ch);
            curl_close($ch);
            if ($r) return $r;
        }
        $ctx = stream_context_create(['http' => ['timeout' => 4, 'user_agent' => 'Mozilla/5.0'], 'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
        return @file_get_contents($u, false, $ctx);
    };
    $chunks = array_chunk($missing, 25);
    $dirty = false;
    foreach ($chunks as $batch) {
        $joined = implode("\n|||\n", $batch);
        $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=ar&tl=' . urlencode($tl) . '&dt=t&q=' . urlencode($joined);
        $resp = $fetchUrl($url);
        if ($resp) {
            $json = json_decode($resp, true);
            if (isset($json[0]) && is_array($json[0])) {
                $full = '';
                foreach ($json[0] as $seg) { if (isset($seg[0])) $full .= $seg[0]; }
                $parts = preg_split('/\s*\|\|\|\s*/u', $full);
                if (count($parts) === count($batch)) {
                    foreach ($batch as $idx => $orig) {
                        $tr = trim($parts[$idx]);
                        if ($tr !== '') { $cache[$orig] = $tr; $out[$orig] = $tr; $dirty = true; }
                    }
                } else {
                    foreach ($batch as $orig) {
                        $u1 = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=ar&tl=' . urlencode($tl) . '&dt=t&q=' . urlencode($orig);
                        $r1 = $fetchUrl($u1);
                        if ($r1 && ($j1 = json_decode($r1, true)) && isset($j1[0][0][0])) {
                            $tr = '';
                            foreach ($j1[0] as $s1) { if (isset($s1[0])) $tr .= $s1[0]; }
                            $tr = trim($tr);
                            if ($tr !== '') { $cache[$orig] = $tr; $out[$orig] = $tr; $dirty = true; }
                        }
                    }
                }
            }
        }
    }
    if ($dirty) @file_put_contents($cacheFile, json_encode($cache, JSON_UNESCAPED_UNICODE));
}

echo json_encode(['ok' => true, 'map' => $out], JSON_UNESCAPED_UNICODE);
