<?php
@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

$in = json_decode(file_get_contents('php://input'), true) ?: $_POST ?: $_GET;
$env = trim((string)($in['env'] ?? 'auto'));
$sub = preg_replace('/[^a-z0-9-]/i', '', trim((string)($in['subdomain'] ?? '')));

$liveUrl = $sub !== '' ? ('https://' . $sub . '.elsajana.com/') : 'https://elsajana.com/';
$localUrl = 'http://localhost/ELSAJANA2/magaies/';

if (PHP_OS_FAMILY !== 'Windows') {
    echo json_encode([
        'success' => false,
        'is_remote' => true,
        'live_url' => $liveUrl,
        'ico_url' => 'https://' . ($_SERVER['HTTP_HOST'] ?? 'elsajana.com') . '/assets/logo_obsidian_24k.ico'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$icoPath = realpath(__DIR__ . '/../assets/logo_obsidian_24k.ico');
if (!$icoPath || !file_exists($icoPath)) {
    $icoPath = realpath(__DIR__ . '/../assets/alsaytara-glow-2027.ico') ?: (realpath(__DIR__ . '/../assets/favicon.ico') ?: '');
}

$targets = [];
if ($env === 'live') {
    $targets[] = ['name' => 'السيطرة ERP - الحي', 'url' => $liveUrl];
} elseif ($env === 'local') {
    $targets[] = ['name' => 'السيطرة ERP - المحلي', 'url' => $localUrl];
} elseif ($env === 'both') {
    $targets[] = ['name' => 'السيطرة ERP - الحي', 'url' => $liveUrl];
    $targets[] = ['name' => 'السيطرة ERP - المحلي', 'url' => $localUrl];
} else {
    $isLocReq = in_array($_SERVER['HTTP_HOST'] ?? 'localhost', ['localhost', '127.0.0.1'], true);
    $targets[] = ['name' => 'السيطرة ERP', 'url' => $isLocReq ? $localUrl : $liveUrl];
}

$browserCandidates = [
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
    getenv('LOCALAPPDATA') . '\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe'
];
$browserExe = '';
foreach ($browserCandidates as $cand) {
    if ($cand && file_exists($cand)) { $browserExe = $cand; break; }
}

$psLines = [
    '[Console]::OutputEncoding = [System.Text.Encoding]::UTF8',
    '$deskDirs = New-Object System.Collections.Generic.List[string]',
    '$d0 = [Environment]::GetFolderPath("Desktop")',
    'if ($d0 -and (Test-Path $d0) -and ($d0 -notmatch "systemprofile|ServiceProfiles")) { $deskDirs.Add($d0) }',
    'if (Test-Path "C:\\Users") {',
    '    Get-ChildItem "C:\\Users" -Directory -ErrorAction SilentlyContinue | Where-Object { $_.Name -notin @("Public","Default","Default User","All Users","defaultuser0") } | ForEach-Object {',
    '        $uDesk = Join-Path $_.FullName "Desktop"',
    '        if ((Test-Path $uDesk) -and -not $deskDirs.Contains($uDesk)) { $deskDirs.Add($uDesk) }',
    '        Get-ChildItem $_.FullName -Directory -Filter "OneDrive*" -ErrorAction SilentlyContinue | ForEach-Object {',
    '            $odDesk = Join-Path $_.FullName "Desktop"',
    '            if ((Test-Path $odDesk) -and -not $deskDirs.Contains($odDesk)) { $deskDirs.Add($odDesk) }',
    '        }',
    '    }',
    '}',
    'if ($deskDirs.Count -eq 0 -and (Test-Path "C:\\Users\\Public\\Desktop")) { $deskDirs.Add("C:\\Users\\Public\\Desktop") }',
    '$wsh = New-Object -ComObject WScript.Shell',
    '$created = @()'
];

foreach ($targets as $t) {
    $safeName = str_replace('"', '', $t['name']);
    $safeUrl = str_replace('"', '', $t['url']);
    $safeIco = str_replace('"', '', (string)$icoPath);
    $safeExe = str_replace('"', '', $browserExe);

    $psLines[] = 'foreach ($desk in $deskDirs) {';
    $psLines[] = '    try {';
    $psLines[] = '        $lnkPath = Join-Path $desk ("' . $safeName . '.lnk")';
    $psLines[] = '        $tmpLnk = Join-Path $desk ("AlSaytara_tmp_" + [guid]::NewGuid().ToString("N").Substring(0,6) + ".lnk")';
    $psLines[] = '        $sc = $wsh.CreateShortcut($tmpLnk)';
    if ($safeExe !== '') {
        $psLines[] = '        $sc.TargetPath = "' . $safeExe . '"';
        $psLines[] = '        $sc.Arguments = "--app=' . $safeUrl . '"';
    } else {
        $psLines[] = '        $sc.TargetPath = "' . $safeUrl . '"';
    }
    $psLines[] = '        $sc.Description = "Al-Saytara ERP"';
    if ($safeIco !== '') {
        $psLines[] = '        $sc.IconLocation = "' . $safeIco . ',0"';
    }
    $psLines[] = '        $sc.Save()';
    $psLines[] = '        if (Test-Path $tmpLnk) {';
    $psLines[] = '            try {';
    $psLines[] = '                if (Test-Path $lnkPath) { Remove-Item -LiteralPath $lnkPath -Force -ErrorAction SilentlyContinue }';
    $psLines[] = '                [System.IO.File]::Move($tmpLnk, $lnkPath)';
    $psLines[] = '                if (Test-Path -LiteralPath $lnkPath) { $created += $lnkPath }';
    $psLines[] = '            } catch {';
    $psLines[] = '                $fallbackAscii = Join-Path $desk "Al-Saytara ERP.lnk"';
    $psLines[] = '                if (Test-Path $fallbackAscii) { Remove-Item -LiteralPath $fallbackAscii -Force -ErrorAction SilentlyContinue }';
    $psLines[] = '                [System.IO.File]::Move($tmpLnk, $fallbackAscii)';
    $psLines[] = '                if (Test-Path -LiteralPath $fallbackAscii) { $created += $fallbackAscii }';
    $psLines[] = '            }';
    $psLines[] = '        }';
    $psLines[] = '    } catch {}';
    $psLines[] = '}';
}
$psLines[] = 'Start-Process -FilePath "ie4uinit.exe" -ArgumentList "-show" -WindowStyle Hidden -ErrorAction SilentlyContinue';
$psLines[] = 'Write-Output ("OK:" + $created.Count + "|" + ($created -join "|"))';

$tmpPs1 = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mg_desk_ico_' . uniqid() . '.ps1';
file_put_contents($tmpPs1, "\xEF\xBB\xBF" . implode("\r\n", $psLines));
$cmd = 'powershell -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($tmpPs1) . ' 2>&1';
$out = trim((string)shell_exec($cmd));
@unlink($tmpPs1);

$createdCount = 0;
if (preg_match('/OK:(\d+)/', $out, $m)) {
    $createdCount = (int)$m[1];
}
$paths = array_values(array_filter(explode('|', $out), function($p) {
    $p = trim($p);
    return strpos($p, '.lnk') !== false && file_exists($p);
}));

echo json_encode([
    'success' => ($createdCount > 0 || count($paths) > 0),
    'count' => max($createdCount, count($paths)),
    'created' => $paths,
    'icon' => basename((string)$icoPath)
], JSON_UNESCAPED_UNICODE);
