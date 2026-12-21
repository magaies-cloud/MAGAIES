<?php
/**
 * MAGAIEES ERP — Crash-Proof Multi-Provider AI UI Translation Engine (v6)
 * PHP 8.2 CloudLinux / Hostinger Safe: Zero disabled-function calls (no set_time_limit),
 * zero mbstring dependency requirement, full Throwable guard, instant server seed lookup.
 */
@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=UTF-8');

try {
    $rawBody = @file_get_contents('php://input');
    $raw = $rawBody ? (json_decode($rawBody, true) ?: []) : [];
    $reqLang = strtolower(trim((string)($_GET['tl'] ?? $raw['tl'] ?? 'en')));
    $tlMap = ['en' => 'en', 'zh' => 'zh-CN', 'zh-tw' => 'zh-TW', 'ur' => 'ur', 'tr' => 'tr', 'hi' => 'hi'];
    if (!isset($tlMap[$reqLang])) {
        echo json_encode(['ok' => true, 'map' => []], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $isZhTw = ($reqLang === 'zh-tw');
    $baseSeedLang = $isZhTw ? 'zh' : $reqLang;
    if (!empty($_GET['preload'])) {
        $seedPre = __DIR__ . '/i18n_seed_v5_' . $baseSeedLang . '.json';
        $dynPre = __DIR__ . '/../uploads/i18n_ui_cache_v6_' . $reqLang . '.json';
        $sMap = file_exists($seedPre) ? (json_decode((string)@file_get_contents($seedPre), true) ?: []) : [];
        if (file_exists($dynPre)) $sMap = array_merge($sMap, json_decode((string)@file_get_contents($dynPre), true) ?: []);
        $pack = [];
        foreach ($sMap as $k => $v) {
            if (is_string($k) && is_string($v) && $v !== '' && strlen($k) <= 110 && strpos($k, '﴿') === false) {
                $pack[$k] = $v;
            }
        }
        $l6Pre = __DIR__ . '/../js/lang-6pack.js';
        if (($baseSeedLang === 'en' || $baseSeedLang === 'zh') && file_exists($l6Pre) && preg_match('/const\s+PAIRS\s*=\s*\{([\s\S]*?)\n\s*\};/u', (string)@file_get_contents($l6Pre), $pmP)) {
            $idxP = ($baseSeedLang === 'zh') ? 1 : 0;
            if (preg_match_all("/^\s*'([^']+)'\s*:\s*\[\s*'([^']*)'\s*,\s*'([^']*)'\s*\]/mu", $pmP[1], $mmP, PREG_SET_ORDER)) {
                foreach ($mmP as $rP) $pack[trim($rP[1])] = ($idxP === 1) ? $rP[3] : $rP[2];
            }
        }
        header('Cache-Control: public, max-age=86400');
        echo json_encode(['ok' => true, 'map' => $pack], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $tl = $tlMap[$reqLang];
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
    $seedFile = __DIR__ . '/i18n_seed_v5_' . $baseSeedLang . '.json';

    $seed = file_exists($seedFile) ? (json_decode((string)@file_get_contents($seedFile), true) ?: []) : [];
    $dynCache = file_exists($cacheFile) ? (json_decode((string)@file_get_contents($cacheFile), true) ?: []) : [];

    $postFixEn = [
        '/\bDeportation\b/i' => 'Posting',
        '/\bProfessor\b/i' => 'General Ledger',
        '/\bArrest\s+voucher\b/i' => 'Receipt Voucher',
        '/\bDrainage\s+voucher\b/i' => 'Payment Voucher',
        '/\bConsciences\b/i' => 'Receivables & Payables',
        '/\bInitial\s+invoice\b/i' => 'Proforma Invoice',
        '/\bPreliminary\s+invoice\b/i' => 'Proforma Invoice',
        '/\bInventory\s+settlement\b/i' => 'Stock Adjustment',
        '/\bWarehouse\s+evaluation\b/i' => 'Inventory Valuation',
        '/\bSlow\s+movements?\b/i' => 'Slow-Moving Stock',
    ];

    $oxfordMap = [];
    $l6File = __DIR__ . '/../js/lang-6pack.js';
    if (($baseSeedLang === 'en' || $baseSeedLang === 'zh') && file_exists($l6File)) {
        $l6Src = (string)@file_get_contents($l6File);
        if (preg_match('/const\s+PAIRS\s*=\s*\{([\s\S]*?)\n\s*\};/u', $l6Src, $pm)) {
            $idx = ($baseSeedLang === 'zh') ? 1 : 0;
            if (preg_match_all("/^\s*'([^']+)'\s*:\s*\[\s*'([^']*)'\s*,\s*'([^']*)'\s*\]/mu", $pm[1], $mm, PREG_SET_ORDER)) {
                foreach ($mm as $row) {
                    $oxfordMap[trim($row[1])] = ($idx === 1) ? $row[3] : $row[2];
                }
            }
        }
    }

    $stripAffix = function(string $s): array {
        $pre = ''; $suf = ''; $core = $s;
        if (preg_match('/^([\s\x{2190}-\x{2BFF}\x{1F000}-\x{1FAFF}\x{FE00}-\x{FE0F}•❖◆◇●○★☆✓✕✖➕➖⇄▼▲▾▴◀▶❮❯#–—|\/\\\\*-]+)(.+)$/u', $core, $m1)) {
            $pre = $m1[1]; $core = $m1[2];
        }
        if (preg_match('/^(.+?)([\s\x{2190}-\x{2BFF}\x{1F000}-\x{1FAFF}\x{FE00}-\x{FE0F}:：•❖◆◇●○★☆✓✕✖⇄▼▲▾▴◀▶❮❯!?؟–—*….-]+)$/u', $core, $m2)) {
            $core = $m2[1]; $suf = $m2[2];
        }
        return [$pre, trim($core), $suf];
    };

    $lookupDict = function(string $k) use (&$oxfordMap, &$seed, &$dynCache): ?string {
        if ($k === '') return null;
        if (isset($oxfordMap[$k]) && $oxfordMap[$k] !== '') return $oxfordMap[$k];
        if (isset($seed[$k]) && $seed[$k] !== '') return $seed[$k];
        if (isset($dynCache[$k]) && $dynCache[$k] !== '') return $dynCache[$k];
        return null;
    };

    $out = [];
    $missing = [];
    foreach ($texts as $t) {
        if (strpos($t, '﴿') !== false && strpos($t, '﴾') !== false) {
            $out[$t] = $t;
            continue;
        }
        [$preA, $coreA, $sufA] = $stripAffix($t);
        if (isset($oxfordMap[$t]) && $oxfordMap[$t] !== '') {
            $out[$t] = $oxfordMap[$t];
        } elseif ($coreA !== '' && isset($oxfordMap[$coreA]) && $oxfordMap[$coreA] !== '') {
            $out[$t] = $preA . $oxfordMap[$coreA] . str_replace('؟', '?', $sufA);
        } elseif (($directHit = $lookupDict($t)) !== null) {
            $out[$t] = $directHit;
        } else {
            $coreHit = ($coreA !== '' && $coreA !== $t) ? $lookupDict($coreA) : null;
            if ($coreHit !== null) {
                $out[$t] = $preA . $coreHit . str_replace('؟', '?', $sufA);
            } elseif (strlen($t) <= 1800) {
                $missing[] = $t;
            }
        }
    }

    if ($missing) {
        $dirty = false;
        $cleanTr = function($tr) use ($reqLang, $postFixEn) {
            $tr = trim((string)$tr);
            if ($reqLang === 'en' && $tr !== '') {
                foreach ($postFixEn as $pat => $rep) $tr = preg_replace($pat, $rep, $tr);
            }
            return $tr;
        };

        $batches = array_chunk(array_slice($missing, 0, 300), 25);
        $gtxBase = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=ar&dt=t&tl=' . urlencode($tl);

        if (function_exists('curl_multi_init') && function_exists('curl_init')) {
            $mh = curl_multi_init();
            $handles = [];
            foreach ($batches as $bIdx => $batch) {
                $joined = implode("\n¤\n", $batch);
                $ch = curl_init($gtxBase);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => 'q=' . urlencode($joined),
                    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
                    CURLOPT_TIMEOUT => 4,
                    CURLOPT_CONNECTTIMEOUT => 2,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => 0,
                    CURLOPT_USERAGENT => 'Mozilla/5.0 Chrome/126.0'
                ]);
                curl_multi_add_handle($mh, $ch);
                $handles[$bIdx] = $ch;
            }
            $running = null;
            do {
                curl_multi_exec($mh, $running);
                if ($running > 0) curl_multi_select($mh, 0.05);
            } while ($running > 0);

            foreach ($handles as $bIdx => $ch) {
                $resp = curl_multi_getcontent($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
                if ($code !== 200 || !$resp) continue;
                $j = json_decode((string)$resp, true);
                if (!is_array($j) || !isset($j[0]) || !is_array($j[0])) continue;
                $fullTr = '';
                foreach ($j[0] as $seg) {
                    if (is_array($seg) && isset($seg[0])) $fullTr .= (string)$seg[0];
                }
                $parts = preg_split('/\s*¤\s*/u', $fullTr);
                $batch = $batches[$bIdx];
                if (is_array($parts) && count($parts) === count($batch)) {
                    foreach ($batch as $i => $orig) {
                        $tr = $cleanTr($parts[$i]);
                        if ($tr !== '') { $dynCache[$orig] = $tr; $out[$orig] = $tr; $dirty = true; }
                    }
                }
            }
            curl_multi_close($mh);
        }

        if ($dirty) {
            @file_put_contents($cacheFile, json_encode($dynCache, JSON_UNESCAPED_UNICODE));
        }
    }

    echo json_encode(['ok' => true, 'map' => $out], JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    echo json_encode(['ok' => false, 'map' => isset($out) && is_array($out) ? $out : []], JSON_UNESCAPED_UNICODE);
}
