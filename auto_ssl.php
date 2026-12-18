<?php
// /root/auto_ssl.php
$envPath = '/var/www/magaees/.env';
if (!file_exists($envPath)) { die("Error: .env not found\n"); }

$envVars = [];
$lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
foreach ($lines as $line) {
    if (strpos(trim($line), '#') === 0) continue;
    if (strpos($line, '=') !== false) {
        list($key, $value) = explode('=', $line, 2);
        $envVars[trim($key)] = trim($value);
    }
}

$host = $envVars['DB_HOST'] ?? '127.0.0.1';
$port = $envVars['DB_PORT'] ?? '3306';
$db   = $envVars['DB_NAME'] ?? 'magaees';
$user = $envVars['DB_USER'] ?? 'root';
$pass = $envVars['DB_PASS'] ?? '';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage() . "\n");
}

require_once '/var/www/magaees/api/tenant_subdomain_guard.php';
magaiesEnsureDeletedSubdomainsTable($pdo);

// Get all active tenant subdomains (excluding permanently retired subdomains like `c`)
$retiredList = magaiesGetRetiredSubdomains();
$reservedList = magaiesGetReservedSystemSubdomains();

$stmt = $pdo->query("SELECT LOWER(TRIM(subdomain)) FROM tenants WHERE status = 'active' AND subdomain IS NOT NULL AND TRIM(subdomain) <> ''");
$rawSubs = $stmt->fetchAll(PDO::FETCH_COLUMN);
$subdomains = [];
foreach ($rawSubs as $s) {
    $s = strtolower(trim((string)$s));
    if ($s === '' || in_array($s, $retiredList, true) || in_array($s, $reservedList, true)) continue;
    $subdomains[$s] = true;
}

$reloadNginx = false;

// ── PHASE 1: AUTO-PURGE RETIRED, DELETED & ORPHANED TENANT SUBDOMAINS (Nginx + SSL + Cloudflare DNS) ──
$purgeQueue = [];
foreach ($retiredList as $rs) {
    $purgeQueue[$rs] = true;
}
try {
    $stPending = $pdo->query("SELECT LOWER(TRIM(subdomain)) FROM deleted_tenant_subdomains WHERE nginx_cleaned = 0 OR ssl_cleaned = 0 OR dns_cleaned = 0");
    foreach ($stPending->fetchAll(PDO::FETCH_COLUMN) as $ps) {
        $ps = strtolower(trim((string)$ps));
        if ($ps !== '' && !isset($subdomains[$ps]) && !in_array($ps, $reservedList, true)) {
            $purgeQueue[$ps] = true;
        }
    }
} catch (Throwable $eP) {}

// Scan existing Nginx vhost files for orphaned *.elsajana.com configs whose tenant no longer exists
foreach (array_merge(glob('/etc/nginx/sites-enabled/*.elsajana.com.conf') ?: [], glob('/etc/nginx/sites-available/*.elsajana.com.conf') ?: []) as $confPath) {
    $base = basename($confPath);
    if (preg_match('/^([a-z0-9\-]+)\.elsajana\.com\.conf$/i', $base, $m)) {
        $subFound = strtolower($m[1]);
        if (!isset($subdomains[$subFound]) && !in_array($subFound, $reservedList, true)) {
            $purgeQueue[$subFound] = true;
        }
    }
}

foreach (array_keys($purgeQueue) as $deadSub) {
    echo "[" . date('Y-m-d H:i:s') . "] Auto-purging removed/retired subdomain: {$deadSub}.elsajana.com...\n";
    $rep = magaiesDeprovisionTenantSubdomain($pdo, $deadSub, 0, '');
    echo "[" . date('Y-m-d H:i:s') . "] Purge result for {$deadSub}: " . json_encode($rep, JSON_UNESCAPED_UNICODE) . "\n";
}

// ── PHASE 2: PROVISION SSL + NGINX FOR ACTIVE TENANT SUBDOMAINS ──
foreach (array_keys($subdomains) as $sub) {
    if (empty($sub) || $sub === 'www') continue;
    $domain = $sub . ".elsajana.com";
    $wwwDomain = "www." . $domain;
    
    if (!is_dir("/etc/letsencrypt/live/$domain")) {
        echo "[" . date('Y-m-d H:i:s') . "] Generating SSL for $domain...\n";
        $cmd = "certbot certonly --webroot -w /var/www/magaees -d " . escapeshellarg($domain) . " --non-interactive --agree-tos --email C00105@gmail.com";
        system($cmd, $retval);
        
        if ($retval === 0) {
            echo "[" . date('Y-m-d H:i:s') . "] Successfully generated SSL for $domain.\n";
        } else {
            echo "[" . date('Y-m-d H:i:s') . "] Failed to generate SSL for $domain.\n";
            continue;
        }
    }
    
    $confFile = "/etc/nginx/sites-available/$domain.conf";
    if (!file_exists($confFile)) {
        echo "[" . date('Y-m-d H:i:s') . "] Creating Nginx config for $domain...\n";
        $nginxConfig = <<<NGINX
server {
    listen 80;
    server_name $domain $wwwDomain;
    return 301 https://\$host\$request_uri;
}

server {
    listen 443 ssl;
    server_name $domain $wwwDomain;
    root /var/www/magaees;
    index index.php login.php index.html;

    ssl_certificate /etc/letsencrypt/live/$domain/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/$domain/privkey.pem;
    ssl_protocols       TLSv1.2 TLSv1.3;
    ssl_ciphers         HIGH:!aNULL:!MD5;

    include /etc/nginx/snippets/saas-rules.conf;
}
NGINX;
        file_put_contents($confFile, $nginxConfig);
        symlink($confFile, "/etc/nginx/sites-enabled/$domain.conf");
        $reloadNginx = true;
    }
}

if ($reloadNginx) {
    echo "[" . date('Y-m-d H:i:s') . "] Reloading Nginx...\n";
    system("systemctl reload nginx");
}

?>
