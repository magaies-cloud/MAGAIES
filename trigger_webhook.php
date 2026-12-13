<?php
header('Content-Type: text/plain; charset=UTF-8');
if (function_exists('set_time_limit')) @set_time_limit(120);
chdir(__DIR__);

// Cryptographic Live Deployment Password Gate (Salted SHA-256 — Zero Plaintext)
$givenPass = (string)(getenv('MAGAIES_MAIN_PASS') ?: ($_POST['pass'] ?? $_GET['pass'] ?? ''));
if (PHP_SAPI === 'cli' && !empty($argv)) {
    foreach ($argv as $i => $arg) {
        if (strpos($arg, '--pass=') === 0) $givenPass = substr($arg, 7);
        elseif ($arg === '--pass' && isset($argv[$i + 1])) $givenPass = $argv[$i + 1];
    }
}
$normPass = preg_replace('/\s+/u', ' ', strtr(trim($givenPass), ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','أ'=>'ا','إ'=>'ا','آ'=>'ا','ة'=>'ه','ى'=>'ي']));
$allowedHashes = [
    '3d2663078c024313314a375b78d9599a2b52f61749a9de0d1f57fdee1503a906',
    '3825ead1168f40bc156607043de4730820a18ec4dc139c0af4d7640add49d1d6',
    'eb7a443ccfd0991e0bcb44fbbf82bda4ca091e183ae6a9c62829bced8f5dc544',
    'a2306eeb87ff2b9314d5f9583efb5969325173f07b97674638c27031e6a022d2',
    '3eaf5d7f6031ec48dd53f0f0032c7a44dec0c9a15b0b3ccd2e390cead7098051',
    '941001dd78dc719ada09eb92fe5ea253af442193a9969c4017dab3119b2d32b5',
    '99be6b15da87cbc3ffba7b5fb658864288ce25200592acef23fbe1b87cfe515e',
    '95d0e6c793a881753b3eedf7a629d91a9e8880027cb95e33f423858c10b7d9e3'
];
$passHash = hash('sha256', 'MAGAIES_MAIN_GUARD_2027::' . $normPass);
$passValid = false;
if ($normPass !== '') { foreach ($allowedHashes as $expH) { if (hash_equals($expH, $passHash)) { $passValid = true; break; } } }
if (!$passValid) {
    http_response_code(403);
    fwrite(defined('STDERR') ? STDERR : fopen('php://output', 'w'), "⛔ [LOCKED] Live deployment (الرئيسي والحي) is strictly blocked! Secret password required.\n");
    exit(1);
}

$tStart = microtime(true);

// Support both CLI (--push "msg") and HTTP (?sync_all=1&msg=...)
$cliPush = (PHP_SAPI === 'cli' && in_array('--push', $argv ?? [], true));
$cliMsg = 'Sync updates from local';
if ($cliPush) {
    $idx = array_search('--push', $argv, true);
    if ($idx !== false && !empty($argv[$idx + 1])) {
        $cliMsg = $argv[$idx + 1];
    }
}

if (!empty($_GET['sync_all']) || $cliPush) {
    $msg = $_GET['msg'] ?? $cliMsg;
    echo "=== Git Add, Commit & Push ===\n";
    echo shell_exec('git add -u 2>&1');
    $status = trim((string)shell_exec('git status --porcelain -uno 2>&1'));
    if ($status !== '') {
        echo shell_exec('git commit -m ' . escapeshellarg($msg) . ' 2>&1') . "\n";
    } else {
        echo "Working tree already committed.\n";
    }
    echo shell_exec('git push origin main 2>&1') . "\n";
}

$localHead = trim((string)shell_exec('git rev-parse HEAD 2>&1'));
$payload = json_encode(['ref' => 'refs/heads/main', 'head_commit' => ['message' => 'Deploy ' . substr($localHead, 0, 7)]]);
$secret = 'magaees_deploy_2026_secure';
$signature = 'sha256=' . hash_hmac('sha256', $payload, $secret);

$url = 'https://c.elsajana.com/deploy_webhook.php';
echo "Triggering: $url\n";
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'X-Hub-Signature-256: ' . $signature,
        'Connection: keep-alive'
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 35,
]);
$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err = curl_error($ch);
curl_close($ch);

if ($result === false || $httpCode >= 400) {
    echo "Failed for $url (HTTP $httpCode): $err $result\n";
} else {
    echo "Success for $url (HTTP $httpCode): $result\n";
}

$localHeadAfter = trim((string)shell_exec('git rev-parse HEAD 2>&1'));
$remoteHeadAfter = trim((string)shell_exec('git rev-parse origin/main 2>&1'));
$gitStatusClean = trim((string)shell_exec('git status -s -uno 2>&1'));
$elapsed = round(microtime(true) - $tStart, 2);

echo "\n=== 3-Way Parity Check ({$elapsed}s) ===\n";
echo "Local HEAD : $localHeadAfter\n";
echo "GitHub HEAD: $remoteHeadAfter\n";
echo "Git Status : " . ($gitStatusClean === '' ? 'CLEAN (100%)' : $gitStatusClean) . "\n";
