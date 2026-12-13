<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Tenant-Id');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$bridgeDir = __DIR__ . '/../uploads/qr_bridge';
if (!is_dir($bridgeDir)) {
    @mkdir($bridgeDir, 0777, true);
}

$channel = preg_replace('/[^a-zA-Z0-9_-]/', '', $_REQUEST['channel'] ?? 'default_gate');
if ($channel === '') {
    $channel = 'default_gate';
}
// Scope default_gate by tenant so different companies never share the default QR scanner bridge file
if ($channel === 'default_gate') {
    $bridgeTid = (int)($_REQUEST['tenant_id'] ?? $_SERVER['HTTP_X_TENANT_ID'] ?? $_COOKIE['currentTenantId'] ?? $_COOKIE['mg_tenant_id'] ?? 0);
    if ($bridgeTid > 0) {
        $channel = 'tenant_' . $bridgeTid . '_default_gate';
    }
}
$stateFile = $bridgeDir . '/bridge_' . $channel . '.json';

function withBridgeLock($stateFile, callable $fn) {
    $fp = @fopen($stateFile . '.lock', 'c+');
    if ($fp) @flock($fp, LOCK_EX);
    try {
        return $fn();
    } finally {
        if ($fp) { @flock($fp, LOCK_UN); @fclose($fp); }
    }
}

function readBridgeState($file) {
    if (!file_exists($file)) {
        return [
            'channel' => basename($file, '.json'),
            'mobileConnectedAt' => 0,
            'mobileDevice' => '',
            'scans' => []
        ];
    }
    $raw = @file_get_contents($file);
    $data = $raw ? @json_decode($raw, true) : null;
    if (!is_array($data)) {
        return [
            'channel' => basename($file, '.json'),
            'mobileConnectedAt' => 0,
            'mobileDevice' => '',
            'scans' => []
        ];
    }
    if (!isset($data['scans']) || !is_array($data['scans'])) {
        $data['scans'] = [];
    }
    if (!isset($data['receipts']) || !is_array($data['receipts'])) {
        $data['receipts'] = [];
    }
    return $data;
}

function writeBridgeState($file, $data) {
    // Keep only last 60 scans/receipts from the last 30 minutes
    $cutoff = (time() - 1800) * 1000;
    if (isset($data['scans']) && is_array($data['scans'])) {
        $data['scans'] = array_values(array_filter($data['scans'], function ($s) use ($cutoff) {
            return isset($s['timestamp']) && $s['timestamp'] >= $cutoff;
        }));
        if (count($data['scans']) > 60) {
            $data['scans'] = array_slice($data['scans'], -60);
        }
    }
    if (isset($data['receipts']) && is_array($data['receipts'])) {
        $data['receipts'] = array_values(array_filter($data['receipts'], function ($r) use ($cutoff) {
            return isset($r['timestamp']) && $r['timestamp'] >= $cutoff;
        }));
        if (count($data['receipts']) > 500) {
            $data['receipts'] = array_slice($data['receipts'], -500);
        }
    }
    @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

function detectLocalLanIp() {
    $ips = [];
    if (stripos(PHP_OS, 'WIN') !== false) {
        $out = @shell_exec('ipconfig');
        if ($out) {
            $blocks = preg_split('/\r?\n(?=\S)/', $out);
            $preferred = [];
            $fallback = [];
            foreach ($blocks as $blk) {
                if (!preg_match('/IPv4[^:]*:\s*([0-9]+\.[0-9]+\.[0-9]+\.[0-9]+)/i', $blk, $m)) continue;
                $ip = $m[1];
                if ($ip === '127.0.0.1' || preg_match('/^169\.254\./', $ip)) continue;
                $isVirtual = (bool)preg_match('/vEthernet|WSL|Hyper-V|VirtualBox|VMware|Docker|Bluetooth|Loopback|Tailscale|ZeroTier|VPN/i', $blk);
                $hasGateway = (bool)preg_match('/Default Gateway[^:]*:\s*[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+/i', $blk);
                if (!$isVirtual && $hasGateway) $preferred[] = $ip;
                elseif (!$isVirtual) $fallback[] = $ip;
                else $ips[] = $ip;
            }
            $ips = array_merge($preferred, $fallback, $ips);
        }
    }
    if (empty($ips)) {
        $hostIp = @gethostbyname(gethostname());
        if ($hostIp && $hostIp !== '127.0.0.1' && filter_var($hostIp, FILTER_VALIDATE_IP)) {
            $ips[] = $hostIp;
        }
    }
    foreach ($ips as $ip) {
        if (preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $ip)) {
            return $ip;
        }
    }
    return $ips[0] ?? '127.0.0.1';
}

$action = $_REQUEST['action'] ?? 'poll';
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if ($action === 'info') {
    $state = readBridgeState($stateFile);
    $nowMs = round(microtime(true) * 1000);
    $isConnected = ($nowMs - ($state['mobileConnectedAt'] ?? 0)) < 15000;
    echo json_encode([
        'ok' => true,
        'channel' => $channel,
        'lanIp' => detectLocalLanIp(),
        'mobileConnected' => $isConnected,
        'mobileConnectedAt' => $state['mobileConnectedAt'] ?? 0,
        'mobileDevice' => $state['mobileDevice'] ?? '',
        'scansCount' => count($state['scans'])
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'connect') {
    $state = readBridgeState($stateFile);
    if (!empty($state['disconnected'])) {
        echo json_encode(['ok' => false, 'disconnected' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $state['mobileConnectedAt'] = round(microtime(true) * 1000);
    $state['mobileDevice'] = substr((string)($input['device'] ?? $_SERVER['HTTP_USER_AGENT'] ?? 'Mobile Scanner'), 0, 120);
    writeBridgeState($stateFile, $state);
    echo json_encode([
        'ok' => true,
        'channel' => $channel,
        'connectedAt' => $state['mobileConnectedAt']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'proxy_img') {
    $u = ltrim((string)($_GET['u'] ?? ''), '/');
    if ($u === '' || strpos($u, '..') !== false || !preg_match('#^uploads/#', $u)) { http_response_code(400); exit; }
    $chImg = curl_init('https://c.elsajana.com/' . $u);
    curl_setopt_array($chImg, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_TIMEOUT => 12]);
    $bin = curl_exec($chImg);
    $ct = curl_getinfo($chImg, CURLINFO_CONTENT_TYPE) ?: 'image/jpeg';
    curl_close($chImg);
    header('Content-Type: ' . $ct);
    echo $bin;
    exit;
}

if ($action === 'disconnect') {
    $state = readBridgeState($stateFile);
    $state['disconnected'] = true;
    $state['mobileConnectedAt'] = 0;
    $state['waBoundPhone'] = '';
    $state['waBoundAt'] = 0;
    writeBridgeState($stateFile, $state);
    if (PHP_OS_FAMILY === 'Windows') {
        $chD = curl_init('https://c.elsajana.com/api/qr_live_bridge.php?action=disconnect&channel=' . urlencode($channel));
        curl_setopt_array($chD, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_TIMEOUT => 3]);
        @curl_exec($chD); curl_close($chD);
    }
    echo json_encode(['ok' => true, 'disconnected' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'push_scan') {
    $rawCode = trim((string)($input['code'] ?? $_REQUEST['code'] ?? ''));
    if ($rawCode === '') {
        echo json_encode(['ok' => false, 'error' => 'empty_code']);
        exit;
    }

    $state = readBridgeState($stateFile);
    $nowMs = round(microtime(true) * 1000);
    $state['mobileConnectedAt'] = $nowMs;

    $scanId = 'scn_' . $nowMs . '_' . mt_rand(100, 999);
    $scanEntry = [
        'scanId' => $scanId,
        'rawCode' => $rawCode,
        'timestamp' => $nowMs,
        'processedByLaptop' => false,
        'resultStatus' => 'pending',
        'resultMessage' => '',
        'invoiceNo' => '',
        'customerName' => ''
    ];

    $state['scans'][] = $scanEntry;
    writeBridgeState($stateFile, $state);

    echo json_encode([
        'ok' => true,
        'scanId' => $scanId,
        'timestamp' => $nowMs
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'poll') {
    $state = readBridgeState($stateFile);
    $nowMs = round(microtime(true) * 1000);
    $nowSec = time();
    if (empty($state['laptopLastPollAt']) || ($nowSec - (int)$state['laptopLastPollAt']) >= 4) {
        $state['laptopLastPollAt'] = $nowSec;
        writeBridgeState($stateFile, $state);
    }
    $studioLive = (($nowMs - ($state['mobileConnectedAt'] ?? 0)) < 120000) && empty($state['waBoundAt']);
    $waBound = !empty($state['waBoundAt']) && empty($state['disconnected']);
    $waBoundPhone = $waBound ? (string)($state['waBoundPhone'] ?? '') : '';

    $unprocessed = [];
    foreach ($state['scans'] as $s) {
        if (empty($s['processedByLaptop'])) $unprocessed[] = $s;
    }
    $unprocessedReceipts = [];
    foreach (($state['receipts'] ?? []) as $r) {
        if (empty($r['processedByLaptop'])) $unprocessedReceipts[] = $r;
    }

    // Poll Cloud Hub for WhatsApp-session receipts & waBound state (every ~2s even while local Studio is connected, or immediately when not)
    if (PHP_OS_FAMILY === 'Windows' && empty($unprocessedReceipts) && (!$studioLive || (time() % 2 === 0))) {
        $chR = curl_init('https://c.elsajana.com/api/qr_live_bridge.php?action=poll&channel=' . urlencode($channel));
        curl_setopt_array($chR, [CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_TIMEOUT => 2]);
        $rawR = @curl_exec($chR);
        curl_close($chR);
        $rem = $rawR ? @json_decode($rawR, true) : null;
        if (is_array($rem) && !empty($rem['ok'])) {
            $remConnAt = (float)($rem['mobileConnectedAt'] ?? 0);
            if (!empty($rem['waBound']) || ($remConnAt > 0 && ($nowMs - $remConnAt) < 43200000)) {
                $waBound = true;
                if (!empty($rem['waBoundPhone'])) $waBoundPhone = (string)$rem['waBoundPhone'];
            }
            if (!empty($rem['mobileConnected']) && empty($rem['waBound']) && ($nowMs - $remConnAt) < 120000) {
                $studioLive = true;
            }
            foreach (($rem['unprocessedReceipts'] ?? []) as $rr) {
                if (!empty($rr['fileUrl']) && strpos($rr['fileUrl'], 'proxy_img') === false && strpos($rr['fileUrl'], 'http') !== 0) {
                    $rr['fileUrl'] = 'api/qr_live_bridge.php?action=proxy_img&u=' . urlencode($rr['fileUrl']);
                }
                $unprocessedReceipts[] = $rr;
            }
        }
    }
    $isConnected = $studioLive || $waBound;

    echo json_encode([
        'ok' => true,
        'channel' => $channel,
        'mobileConnected' => $isConnected,
        'studioConnected' => $studioLive,
        'waBound' => $waBound,
        'waBoundPhone' => $waBoundPhone,
        'mobileConnectedAt' => $state['mobileConnectedAt'] ?? 0,
        'unprocessedScans' => $unprocessed,
        'unprocessedReceipts' => $unprocessedReceipts,
        'recentScans' => array_slice($state['scans'], -20)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'push_receipt') {
    $recDir = $bridgeDir . '/receipts';
    if (!is_dir($recDir)) @mkdir($recDir, 0777, true);
    $state = readBridgeState($stateFile);
    $nowMs = round(microtime(true) * 1000);
    $state['mobileConnectedAt'] = $nowMs;
    $state['disconnected'] = false;
    $saved = [];
    // Support fast multipart/form-data file uploads (avoids large JSON/base64 limits & ModSecurity blocks)
    if (!empty($_FILES)) {
        $fileItems = [];
        foreach ($_FILES as $f) {
            if (is_array($f['tmp_name'])) {
                foreach ($f['tmp_name'] as $i => $tmp) {
                    if ($tmp && is_uploaded_file($tmp) && ($f['error'][$i] ?? 0) === UPLOAD_ERR_OK) {
                        $fileItems[] = ['tmp' => $tmp, 'name' => $f['name'][$i] ?? 'receipt.jpg', 'type' => $f['type'][$i] ?? 'image/jpeg'];
                    }
                }
            } elseif (!empty($f['tmp_name']) && is_uploaded_file($f['tmp_name']) && ($f['error'] ?? 0) === UPLOAD_ERR_OK) {
                $fileItems[] = ['tmp' => $f['tmp_name'], 'name' => $f['name'] ?? 'receipt.jpg', 'type' => $f['type'] ?? 'image/jpeg'];
            }
        }
        foreach ($fileItems as $idx => $fi) {
            $ext = strtolower(pathinfo($fi['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'pdf'], true)) {
                $ext = (stripos($fi['type'], 'png') !== false) ? 'png' : ((stripos($fi['type'], 'webp') !== false) ? 'webp' : 'jpg');
            }
            if ($ext === 'jpeg') $ext = 'jpg';
            $rid = 'rec_' . $nowMs . '_' . mt_rand(100, 999) . '_' . $idx;
            $fname = $rid . '.' . $ext;
            if (@move_uploaded_file($fi['tmp'], $recDir . '/' . $fname)) {
                $mime = $fi['type'] ?: ('image/' . ($ext === 'jpg' ? 'jpeg' : $ext));
                $entry = ['receiptId' => $rid, 'fileUrl' => 'uploads/qr_bridge/receipts/' . $fname, 'fileName' => 'mobile_receipt_' . ($idx + 1) . '.' . $ext, 'mimeType' => $mime, 'timestamp' => $nowMs, 'processedByLaptop' => false];
                $state['receipts'][] = $entry;
                $saved[] = $entry;
            }
        }
    }
    // Fallback: JSON base64 images
    $images = $input['images'] ?? (!empty($input['image']) ? [$input['image']] : []);
    foreach ($images as $idx => $b64) {
        if (!is_string($b64) || strpos($b64, 'base64,') === false) continue;
        [$meta, $rawB64] = explode('base64,', $b64, 2);
        $ext = ( stripos($meta, 'png') !== false ) ? 'png' : (( stripos($meta, 'webp') !== false ) ? 'webp' : 'jpg');
        $bin = base64_decode($rawB64);
        if (!$bin) continue;
        $rid = 'rec_' . $nowMs . '_' . mt_rand(100, 999) . '_' . $idx;
        $fname = $rid . '.' . $ext;
        if (@file_put_contents($recDir . '/' . $fname, $bin) !== false) {
            $entry = ['receiptId' => $rid, 'fileUrl' => 'uploads/qr_bridge/receipts/' . $fname, 'fileName' => 'mobile_receipt_' . ($idx + 1) . '.' . $ext, 'mimeType' => 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext), 'timestamp' => $nowMs, 'processedByLaptop' => false];
            $state['receipts'][] = $entry;
            $saved[] = $entry;
        }
    }
    writeBridgeState($stateFile, $state);
    echo json_encode(['ok' => count($saved) > 0, 'count' => count($saved), 'saved' => $saved, 'error' => count($saved) ? '' : 'no_image_saved'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'ack_receipt') {
    $rawIds = $input['receiptIds'] ?? $_REQUEST['receiptIds'] ?? [];
    if (is_string($rawIds)) $rawIds = array_filter(array_map('trim', explode(',', $rawIds)));
    $singleRid = trim((string)($input['receiptId'] ?? $_REQUEST['receiptId'] ?? ''));
    if ($singleRid !== '') $rawIds[] = $singleRid;
    $idSet = array_fill_keys(array_unique(array_filter(array_map('strval', (array)$rawIds))), true);
    $missingLocal = [];
    if (!empty($idSet)) {
        withBridgeLock($stateFile, function() use ($stateFile, $idSet, &$missingLocal) {
            $state = readBridgeState($stateFile);
            $matched = [];
            foreach ($state['receipts'] as &$r) {
                $idKey = (string)($r['receiptId'] ?? '');
                if ($idKey !== '' && isset($idSet[$idKey])) {
                    $r['processedByLaptop'] = true;
                    $matched[$idKey] = true;
                }
            }
            unset($r);
            writeBridgeState($stateFile, $state);
            foreach ($idSet as $k => $_) { if (!isset($matched[$k])) $missingLocal[] = $k; }
        });
    }
    if (PHP_OS_FAMILY === 'Windows' && !empty($missingLocal)) {
        $chA = curl_init('https://c.elsajana.com/api/qr_live_bridge.php?action=ack_receipt&channel=' . urlencode($channel) . '&receiptIds=' . urlencode(implode(',', $missingLocal)));
        curl_setopt_array($chA, [CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_TIMEOUT => 4]);
        @curl_exec($chA); curl_close($chA);
    }
    echo json_encode(['ok' => true, 'acked' => count($idSet)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'ack_scan') {
    $scanId = (string)($input['scanId'] ?? $_REQUEST['scanId'] ?? '');
    $resultStatus = (string)($input['resultStatus'] ?? 'delivered');
    $resultMessage = (string)($input['resultMessage'] ?? '');
    $invoiceNo = (string)($input['invoiceNo'] ?? '');
    $customerName = (string)($input['customerName'] ?? '');

    $state = readBridgeState($stateFile);
    $found = false;
    foreach ($state['scans'] as &$s) {
        if (($s['scanId'] ?? '') === $scanId) {
            $s['processedByLaptop'] = true;
            $s['resultStatus'] = $resultStatus;
            $s['resultMessage'] = $resultMessage;
            $s['invoiceNo'] = $invoiceNo;
            $s['customerName'] = $customerName;
            $s['processedAt'] = round(microtime(true) * 1000);
            $found = true;
            break;
        }
    }
    unset($s);
    writeBridgeState($stateFile, $state);

    echo json_encode(['ok' => true, 'found' => $found], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'status_scan') {
    $scanId = (string)($_REQUEST['scanId'] ?? '');
    $state = readBridgeState($stateFile);
    $state['mobileConnectedAt'] = round(microtime(true) * 1000);
    writeBridgeState($stateFile, $state);

    foreach ($state['scans'] as $s) {
        if (($s['scanId'] ?? '') === $scanId) {
            echo json_encode(['ok' => true, 'scan' => $s], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    echo json_encode(['ok' => false, 'error' => 'not_found'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'unknown_action'], JSON_UNESCAPED_UNICODE);
