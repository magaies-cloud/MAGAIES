<?php
@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$storeDir = dirname(__DIR__) . '/uploads';
if (!is_dir($storeDir)) @mkdir($storeDir, 0775, true);
$storeFile = $storeDir . '/expert_explanations_global.json';

$validHashes = [
    'f5221e06d99fa368adc9291ebf1ddcc470ba8cd2a93289bcbdce6a7f5273e803',
    '9d94e4c998c94397b895fc6e2855649555f7e2420d90712b97242f67bdd28c8f',
    'e897ea5eba228e15aca8a42680834f90cc551a45bd9a0cff80a6a230185b4036',
    'e82eb5a9957b2c58ef6a01a60fc3c05a368d2d0de467164b5126248be3cdf028',
    '17113e35c3018fe5a052d0f4e673c24c0afa6431bd0a969e809d992dd3c68080',
    '1225fa8cedc96eac31d3a07a82b3319ebd41794514066b4ca4796b39afdd2853'
];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $data = is_file($storeFile) ? json_decode((string)@file_get_contents($storeFile), true) : [];
    echo json_encode(['success' => true, 'config' => is_array($data) ? $data : new stdClass()], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = json_decode((string)file_get_contents('php://input'), true);
$passHash = isset($raw['auth_hash']) ? strtolower(trim((string)$raw['auth_hash'])) : '';
if (!in_array($passHash, $validHashes, true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$existing = is_file($storeFile) ? (json_decode((string)@file_get_contents($storeFile), true) ?: []) : [];
if (!is_array($existing)) $existing = [];
$incoming = (isset($raw['config']) && is_array($raw['config'])) ? $raw['config'] : [];
$deletedKey = isset($raw['delete_key']) ? trim((string)$raw['delete_key']) : '';
$clean = $existing;
if ($deletedKey !== '' && isset($clean[$deletedKey])) {
    unset($clean[$deletedKey]);
}
foreach ($incoming as $k => $v) {
    if (!is_string($k) || !is_array($v) || strlen($k) > 160) continue;
    $clean[$k] = [
        'title' => substr((string)($v['title'] ?? ''), 0, 200),
        'text' => substr((string)($v['text'] ?? ''), 0, 8000),
        'yt' => substr((string)($v['yt'] ?? ''), 0, 600),
        'fb' => substr((string)($v['fb'] ?? ''), 0, 600),
        'tt' => substr((string)($v['tt'] ?? ''), 0, 600),
        'ig' => substr((string)($v['ig'] ?? ''), 0, 600),
        'videoUrl' => substr((string)($v['videoUrl'] ?? ($v['yt'] ?? '')), 0, 600),
        'audioUrl' => substr((string)($v['audioUrl'] ?? ''), 0, 600),
        'updatedAt' => substr((string)($v['updatedAt'] ?? date('c')), 0, 40)
    ];
}
@file_put_contents($storeFile, json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
echo json_encode(['success' => true, 'count' => count($clean)]);
