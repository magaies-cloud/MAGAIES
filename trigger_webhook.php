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
    '95d0e6c793a881753b3eedf7a629d91a9e8880027cb95e33f423858c10b7d9e3',
    '4f8f6fd8a05d172bd3c1cd55f009a03887ecf6c7e0f2967deb157947481b500f',
    '019c31ac68fcbc2e4ff0d6e41b984d5e9526ba206400874daf3c038c26dc4dbe',
    'a95ecdc1887fa445e9a82bb13cfbf16f5337727041aa4cb7c8672a013a22c372',
    '6bf80511af2172575604b2ea8d72c29231dc502bbb6ae18c62896439917113d5',
    '7aae8c39654d439ad51e16c2687943b393ecd364f3f28fb8766ba0aad9b2c400',
    '9cd6e4c6ff9455ff63329bda440800bd48049cd8bc51143a8227c17ab25a1686',
    'cdad037d0ce12e7d0c374f3eb8ed21c59c7241c4aef1da362ee4d79aa98507ad',
    '613fb5ab989a66636c75fe744ffb869c754e4d1d94b7403913427bc98500c751',
    '6ad83ade360cf16c396422e1714ac1ed8c55c06d3716d708d2416802cccf392f',
    '9d1ac3b78ffa98ce93a10f47455f11320004cf0c87e0f785ae3ea94037b07f0a',
    '403d16a34a907bc28f86e642d0e337b20d378ec0906d7b9dc8fb634b90bc6bd2'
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
