<?php
@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

$validHashes = [
    'f5221e06d99fa368adc9291ebf1ddcc470ba8cd2a93289bcbdce6a7f5273e803',
    '9d94e4c998c94397b895fc6e2855649555f7e2420d90712b97242f67bdd28c8f',
    'e897ea5eba228e15aca8a42680834f90cc551a45bd9a0cff80a6a230185b4036',
    'e82eb5a9957b2c58ef6a01a60fc3c05a368d2d0de467164b5126248be3cdf028',
    '17113e35c3018fe5a052d0f4e673c24c0afa6431bd0a969e809d992dd3c68080',
    '1225fa8cedc96eac31d3a07a82b3319ebd41794514066b4ca4796b39afdd2853'
];

$authHash = strtolower(trim((string)($_POST['auth_hash'] ?? '')));
if (!in_array($authHash, $validHashes, true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'No file uploaded'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawName = trim((string)($_POST['filename'] ?? $_FILES['file']['name'] ?? ('video_' . time() . '.webm')));
$safeName = trim(preg_replace('/[<>:"\/\\\\|?*\x00-\x1F]+/u', '-', basename($rawName)));
$safeName = preg_replace('/\s+/u', ' ', $safeName);
if ($safeName === '' || $safeName === '.' || $safeName === '..') {
    $safeName = 'شرح منظومة السيطرة 4K.webm';
}

$desktopSaved = false;
$desktopPathOut = '';

// 1. Save server archive copy under uploads/alsaytara_cinema/ first
$srvDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'alsaytara_cinema';
if (!is_dir($srvDir)) @mkdir($srvDir, 0775, true);
$srvDest = $srvDir . DIRECTORY_SEPARATOR . $safeName;
@move_uploaded_file($_FILES['file']['tmp_name'], $srvDest);

// 2. Direct Windows Desktop\السيطرة creation & save when running locally
$remoteIp = (string)($_SERVER['REMOTE_ADDR'] ?? '');
$httpHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$isLocalWin = (stripos(PHP_OS_FAMILY, 'Windows') !== false) && (in_array($remoteIp, ['127.0.0.1', '::1'], true) || strpos($remoteIp, '127.') === 0 || strpos($httpHost, 'localhost') !== false || strpos($httpHost, '127.0.0.1') !== false);
$skipDesktop = !empty($_POST['skip_desktop']);
if (!$skipDesktop && $isLocalWin && is_file($srvDest)) {
    $candidates = [];
    foreach (array_merge(glob('C:\\Users\\*\\Desktop') ?: [], glob('C:\\Users\\*\\OneDrive\\Desktop') ?: []) as $gDesk) {
        $uFolder = strtolower(basename(strpos(strtolower($gDesk), 'onedrive') !== false ? dirname(dirname($gDesk)) : dirname($gDesk)));
        if (!in_array($uFolder, ['public', 'default', 'default user', 'all users', 'systemprofile'], true)) {
            $candidates[] = $gDesk;
        }
    }
    $up = getenv('USERPROFILE') ?: '';
    if ($up && stripos($up, 'systemprofile') === false) {
        array_unshift($candidates, rtrim($up, "\\/") . DIRECTORY_SEPARATOR . 'Desktop');
    }
    foreach (array_unique($candidates) as $desk) {
        if (!is_dir($desk)) continue;
        $saytaraDir = $desk . DIRECTORY_SEPARATOR . 'السيطرة';
        if (!is_dir($saytaraDir)) @mkdir($saytaraDir, 0777, true);
        if (is_dir($saytaraDir)) {
            $dest = $saytaraDir . DIRECTORY_SEPARATOR . $safeName;
            if (@copy($srvDest, $dest) && is_file($dest)) {
                $desktopSaved = true;
                $desktopPathOut = $dest;
                break;
            }
        }
    }
}

echo json_encode([
    'ok' => true,
    'desktop_saved' => $desktopSaved,
    'desktop_path' => $desktopPathOut,
    'filename' => $safeName,
    'url' => 'uploads/alsaytara_cinema/' . rawurlencode($safeName)
], JSON_UNESCAPED_UNICODE);
