<?php
/**
 * ============================================================================
 * ELSAJANA / MAGAIEES ERP — Automated Tenant Subdomain Lifecycle & Guard Engine
 * ============================================================================
 * 1. Instant HTTP 410 Gone enforcement for retired/deleted tenant subdomains
 *    (including legacy `c.elsajana.com` and any tenant deleted from SaaS Admin).
 * 2. Automated full deprovisioning on SaaS tenant deletion:
 *    - Records subdomain in `deleted_tenant_subdomains`
 *    - Deletes Cloudflare DNS records (A/AAAA/CNAME for sub & www.sub)
 *    - Removes dedicated Nginx virtual host & reloads Nginx safely (nginx -t)
 *    - Deletes dedicated Let's Encrypt SSL certificate via certbot
 * 3. Root reconciliation helper invoked by `auto_ssl.php` cron so even when
 *    PHP-FPM runs unprivileged (www-data), root cron completes Nginx/SSL/DNS purge.
 */

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'error' => 'Forbidden: internal library'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!defined('MAGAIES_PRIMARY_DOMAIN')) {
    define('MAGAIES_PRIMARY_DOMAIN', 'elsajana.com');
}

if (!function_exists('magaiesGetRetiredSubdomains')) {
    function magaiesGetRetiredSubdomains(): array {
        return ['c'];
    }
}

if (!function_exists('magaiesGetReservedSystemSubdomains')) {
    function magaiesGetReservedSystemSubdomains(): array {
        return ['www', 'magaiees', 'mail', 'ns1', 'ns2', 'ftp', 'api', 'cdn'];
    }
}

if (!function_exists('magaiesExtractTenantSubdomainFromHost')) {
    /**
     * Extracts tenant subdomain from HTTP_HOST for *.elsajana.com.
     * Returns '' for primary domain (elsajana.com, www.elsajana.com), localhost, IPs, or reserved hosts.
     */
    function magaiesExtractTenantSubdomainFromHost(?string $rawHost = null): string {
        $host = strtolower(trim(preg_replace('/:\d+$/', '', (string)($rawHost ?? ($_SERVER['HTTP_HOST'] ?? '')))));
        if ($host === '' || $host === 'localhost' || $host === '127.0.0.1' || $host === '::1' || preg_match('/^[0-9.]+$/', $host)) {
            return '';
        }
        $primary = strtolower(MAGAIES_PRIMARY_DOMAIN);
        if ($host === $primary || $host === 'www.' . $primary) {
            return '';
        }
        $suffix = '.' . $primary;
        $sLen = strlen($suffix);
        if (strlen($host) <= $sLen || substr($host, -$sLen) !== $suffix) {
            return '';
        }
        $prefix = substr($host, 0, -$sLen);
        if (strpos($prefix, 'www.') === 0) {
            $prefix = substr($prefix, 4);
        }
        $prefix = strtolower(trim($prefix));
        if ($prefix === '' || in_array($prefix, magaiesGetReservedSystemSubdomains(), true)) {
            return '';
        }
        return $prefix;
    }
}

if (!function_exists('magaiesEnsureDeletedSubdomainsTable')) {
    function magaiesEnsureDeletedSubdomainsTable(?PDO $pdo): bool {
        if (!$pdo) return false;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `deleted_tenant_subdomains` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `subdomain` VARCHAR(100) NOT NULL,
                `tenant_id` INT NULL,
                `company_name` VARCHAR(255) NULL,
                `deleted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `nginx_cleaned` TINYINT(1) NOT NULL DEFAULT 0,
                `ssl_cleaned` TINYINT(1) NOT NULL DEFAULT 0,
                `dns_cleaned` TINYINT(1) NOT NULL DEFAULT 0,
                `last_log` TEXT NULL,
                UNIQUE KEY `uniq_deleted_sub` (`subdomain`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('magaiesRenderDeletedSubdomain410')) {
    function magaiesRenderDeletedSubdomain410(string $subdomain, bool $isApi = false): void {
        if (!headers_sent()) {
            http_response_code(410);
            header('X-Robots-Tag: noindex, nofollow');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }
        $safeSub = htmlspecialchars($subdomain, ENT_QUOTES, 'UTF-8');
        $primaryUrl = 'https://' . MAGAIES_PRIMARY_DOMAIN . '/';
        if ($isApi) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=UTF-8');
            }
            echo json_encode([
                'success' => false,
                'code' => 'SUBDOMAIN_PERMANENTLY_REMOVED',
                'subdomain' => $subdomain,
                'error' => 'تم حذف وإلغاء هذا النطاق الفرعي نهائياً. يرجى استخدام البوابة الرئيسية: ' . $primaryUrl,
                'primary_url' => $primaryUrl
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=UTF-8');
        }
        echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="robots" content="noindex,nofollow"><title>410 — تم إلغاء النطاق نهائياً</title>'
            . '<style>*{box-sizing:border-box;margin:0;padding:0;font-family:Tajawal,Cairo,system-ui,-apple-system,sans-serif}'
            . 'body{min-height:100vh;display:flex;align-items:center;justify-content:center;background:#020617;color:#f8fafc;padding:20px}'
            . '.card{max-width:480px;width:100%;background:linear-gradient(145deg,#0f172a,#1e293b);border:1.5px solid rgba(244,63,94,.45);border-radius:20px;padding:34px 28px;text-align:center;box-shadow:0 24px 60px rgba(0,0,0,.65)}'
            . '.code{display:inline-block;padding:6px 16px;border-radius:999px;background:rgba(244,63,94,.16);color:#fda4af;border:1px solid rgba(244,63,94,.45);font-weight:900;font-size:.9rem;margin-bottom:14px}'
            . 'h1{font-size:1.45rem;font-weight:900;margin-bottom:10px;color:#fff}'
            . 'p{font-size:.98rem;line-height:1.7;color:#cbd5e1;margin-bottom:22px}'
            . '.sub{display:inline-block;direction:ltr;background:rgba(2,6,23,.7);color:#f87171;padding:3px 10px;border-radius:8px;font-family:monospace;font-weight:700;text-decoration:line-through}'
            . 'a.btn{display:inline-flex;align-items:center;gap:8px;padding:12px 26px;border-radius:12px;background:linear-gradient(135deg,#0284c7,#2563eb);color:#fff;text-decoration:none;font-weight:900;font-size:1rem;box-shadow:0 8px 24px rgba(37,99,235,.4)}</style></head>'
            . '<body><div class="card"><div class="code">HTTP 410 — GONE</div>'
            . '<h1>تم حذف وإلغاء هذا النطاق نهائياً</h1>'
            . '<p>النطاق <span class="sub">' . $safeSub . '.' . MAGAIES_PRIMARY_DOMAIN . '</span> لم يعد موجوداً أو تم حذف الشركة المرتبطة به من منظومة السيطرة.</p>'
            . '<a class="btn" href="' . $primaryUrl . '">الانتقال إلى البوابة الرئيسية (' . MAGAIES_PRIMARY_DOMAIN . ') ↗</a>'
            . '</div></body></html>';
        exit;
    }
}

if (!function_exists('magaiesEnforceActiveSubdomain')) {
    /**
     * Enforces active tenant subdomain validation on every web & API request.
     * - Retired subdomains (e.g. `c.elsajana.com`) are immediately terminated with HTTP 410.
     * - Any other `*.elsajana.com` tenant subdomain must exist as an active/non-deleted row in `tenants`,
     *   otherwise returns HTTP 410 Gone immediately.
     */
    function magaiesEnforceActiveSubdomain(?PDO $pdo = null): void {
        if (PHP_SAPI === 'cli') return;
        static $checked = false;
        if ($checked) return;

        $scriptBase = strtolower(basename((string)($_SERVER['SCRIPT_NAME'] ?? '')));
        if ($scriptBase === 'deploy_webhook.php') return;

        $sub = magaiesExtractTenantSubdomainFromHost();
        if ($sub === '') {
            $checked = true;
            return;
        }

        $scriptPath = strtolower(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')));
        $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
        $isApi = (strpos($scriptPath, '/api/') !== false)
            || ($scriptBase === 'api_index.php')
            || (strpos($scriptBase, 'api_') === 0)
            || (strpos($accept, 'application/json') !== false);

        // 1. Immediately terminate permanently retired subdomains (e.g., c.elsajana.com)
        if (in_array($sub, magaiesGetRetiredSubdomains(), true)) {
            $checked = true;
            magaiesRenderDeletedSubdomain410($sub, $isApi);
        }

        // 2. Verify subdomain against live `tenants` table
        if (!$pdo) {
            return; // wait until a PDO handle is available
        }
        $checked = true;

        try {
            $stmt = $pdo->prepare("SELECT id, status FROM tenants WHERE LOWER(TRIM(subdomain)) = ? LIMIT 1");
            $stmt->execute([$sub]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                magaiesRenderDeletedSubdomain410($sub, $isApi);
            }
            $st = strtolower(trim((string)($row['status'] ?? 'active')));
            if (in_array($st, ['deleted', 'terminated', 'removed'], true)) {
                magaiesRenderDeletedSubdomain410($sub, $isApi);
            }
        } catch (\Throwable $e) {
            // Fail-open if DB table is temporarily unreachable so local/offline work is never blocked
        }
    }
}

if (!function_exists('magaiesResolveCloudflareCredentials')) {
    function magaiesResolveCloudflareCredentials(): array {
        $token = trim((string)($_ENV['CLOUDFLARE_API_TOKEN'] ?? getenv('CLOUDFLARE_API_TOKEN') ?: ($_ENV['CF_API_TOKEN'] ?? getenv('CF_API_TOKEN') ?: '')));
        $zoneId = trim((string)($_ENV['CLOUDFLARE_ZONE_ID'] ?? getenv('CLOUDFLARE_ZONE_ID') ?: ($_ENV['CF_ZONE_ID'] ?? getenv('CF_ZONE_ID') ?: '')));
        $email = trim((string)($_ENV['CLOUDFLARE_EMAIL'] ?? getenv('CLOUDFLARE_EMAIL') ?: ''));
        $apiKey = trim((string)($_ENV['CLOUDFLARE_API_KEY'] ?? getenv('CLOUDFLARE_API_KEY') ?: ''));

        if ($token === '' && $apiKey === '') {
            $iniCandidates = [
                '/etc/letsencrypt/cloudflare/credentials.ini',
                dirname(__DIR__) . '/.cloudflare.ini'
            ];
            foreach ($iniCandidates as $iniPath) {
                if (@is_file($iniPath) && @is_readable($iniPath)) {
                    $lines = @file($iniPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
                    foreach ($lines as $line) {
                        $line = trim($line);
                        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
                        [$k, $v] = array_map('trim', explode('=', $line, 2));
                        if ($k === 'dns_cloudflare_api_token' && $v !== '') $token = $v;
                        if ($k === 'dns_cloudflare_email' && $v !== '') $email = $v;
                        if ($k === 'dns_cloudflare_api_key' && $v !== '') $apiKey = $v;
                    }
                    if ($token !== '' || $apiKey !== '') break;
                }
            }
        }
        return ['token' => $token, 'zone_id' => $zoneId, 'email' => $email, 'api_key' => $apiKey];
    }
}

if (!function_exists('magaiesDeleteCloudflareSubdomainDns')) {
    function magaiesDeleteCloudflareSubdomainDns(string $subdomain): array {
        $sub = strtolower(trim($subdomain));
        if ($sub === '' || !preg_match('/^[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?$/', $sub) || in_array($sub, magaiesGetReservedSystemSubdomains(), true)) {
            return ['cleaned' => false, 'deleted_records' => 0, 'note' => 'invalid_or_reserved_subdomain'];
        }
        if (!function_exists('curl_init')) {
            return ['cleaned' => false, 'deleted_records' => 0, 'note' => 'curl_unavailable'];
        }
        $creds = magaiesResolveCloudflareCredentials();
        if ($creds['token'] === '' && ($creds['email'] === '' || $creds['api_key'] === '')) {
            return ['cleaned' => false, 'deleted_records' => 0, 'note' => 'no_cloudflare_credentials'];
        }

        $headers = ['Content-Type: application/json'];
        if ($creds['token'] !== '') {
            $headers[] = 'Authorization: Bearer ' . $creds['token'];
        } else {
            $headers[] = 'X-Auth-Email: ' . $creds['email'];
            $headers[] = 'X-Auth-Key: ' . $creds['api_key'];
        }

        $cfReq = function (string $method, string $url) use ($headers): ?array {
            $ch = @curl_init($url);
            if (!$ch) return null;
            curl_setopt_array($ch, [
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 12,
            ]);
            $resp = @curl_exec($ch);
            curl_close($ch);
            if (!$resp) return null;
            $dec = json_decode($resp, true);
            return is_array($dec) ? $dec : null;
        };

        $zoneId = $creds['zone_id'];
        if ($zoneId === '') {
            $zRes = $cfReq('GET', 'https://api.cloudflare.com/client/v4/zones?name=' . urlencode(MAGAIES_PRIMARY_DOMAIN));
            if (!empty($zRes['success']) && !empty($zRes['result'][0]['id'])) {
                $zoneId = (string)$zRes['result'][0]['id'];
            }
        }
        if ($zoneId === '') {
            return ['cleaned' => false, 'deleted_records' => 0, 'note' => 'zone_id_not_found'];
        }

        $fqdns = [$sub . '.' . MAGAIES_PRIMARY_DOMAIN, 'www.' . $sub . '.' . MAGAIES_PRIMARY_DOMAIN];
        $deletedCount = 0;
        $errors = 0;
        foreach ($fqdns as $fqdn) {
            $list = $cfReq('GET', 'https://api.cloudflare.com/client/v4/zones/' . urlencode($zoneId) . '/dns_records?name=' . urlencode($fqdn));
            if (empty($list['success']) || !is_array($list['result'] ?? null)) {
                $errors++;
                continue;
            }
            foreach ($list['result'] as $rec) {
                $recId = (string)($rec['id'] ?? '');
                $recType = strtoupper((string)($rec['type'] ?? ''));
                if ($recId === '' || !in_array($recType, ['A', 'AAAA', 'CNAME'], true)) continue;
                $del = $cfReq('DELETE', 'https://api.cloudflare.com/client/v4/zones/' . urlencode($zoneId) . '/dns_records/' . urlencode($recId));
                if (!empty($del['success'])) $deletedCount++;
                else $errors++;
            }
        }
        return [
            'cleaned' => ($errors === 0),
            'deleted_records' => $deletedCount,
            'note' => ($errors === 0) ? ('deleted_' . $deletedCount . '_dns_records') : ('partial_errors_' . $errors)
        ];
    }
}

if (!function_exists('magaiesPurgeSubdomainNginxAndSsl')) {
    function magaiesPurgeSubdomainNginxAndSsl(string $subdomain): array {
        $sub = strtolower(trim($subdomain));
        if ($sub === '' || !preg_match('/^[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?$/', $sub) || in_array($sub, magaiesGetReservedSystemSubdomains(), true)) {
            return ['nginx_cleaned' => false, 'ssl_cleaned' => false, 'note' => 'invalid_or_reserved'];
        }
        if (DIRECTORY_SEPARATOR === '\\' || !is_dir('/etc/nginx')) {
            return ['nginx_cleaned' => false, 'ssl_cleaned' => false, 'note' => 'non_linux_or_no_nginx'];
        }

        $domain = $sub . '.' . MAGAIES_PRIMARY_DOMAIN;
        $isRoot = (function_exists('posix_geteuid') && @posix_geteuid() === 0);
        $canSudo = false;
        if (!$isRoot && function_exists('shell_exec')) {
            $chk = trim((string)@shell_exec('sudo -n true 2>&1; echo $?'));
            $canSudo = ($chk === '0');
        }
        $runPrivileged = function (string $cmd) use ($isRoot, $canSudo): array {
            if (!$isRoot && !$canSudo) return ['ok' => false, 'out' => 'no_root_privileges'];
            $full = $isRoot ? $cmd : ('sudo -n sh -c ' . escapeshellarg($cmd));
            $out = [];
            $code = 1;
            @exec($full . ' 2>&1', $out, $code);
            return ['ok' => ($code === 0), 'out' => implode("\n", $out)];
        };

        $nginxFiles = [
            "/etc/nginx/sites-enabled/{$domain}.conf",
            "/etc/nginx/sites-available/{$domain}.conf",
            "/etc/nginx/sites-enabled/{$domain}",
            "/etc/nginx/sites-available/{$domain}",
            "/etc/nginx/sites-enabled/www-{$sub}-elsajana-redirect",
            "/etc/nginx/sites-available/www-{$sub}-elsajana-redirect"
        ];

        $nginxFoundAny = false;
        foreach ($nginxFiles as $nf) {
            if (@file_exists($nf) || @is_link($nf)) {
                $nginxFoundAny = true;
                break;
            }
        }

        $nginxCleaned = false;
        $sslCleaned = false;
        $notes = [];

        if ($nginxFoundAny) {
            $rmArgs = implode(' ', array_map('escapeshellarg', $nginxFiles));
            $res = $runPrivileged("rm -f {$rmArgs} && nginx -t && systemctl reload nginx");
            $nginxCleaned = $res['ok'];
            $notes[] = 'nginx:' . ($res['ok'] ? 'removed_and_reloaded' : $res['out']);
        } else {
            $nginxCleaned = true;
            $notes[] = 'nginx:not_present';
        }

        $certDir = "/etc/letsencrypt/live/{$domain}";
        if (@is_dir($certDir)) {
            $resSsl = $runPrivileged('certbot delete --cert-name ' . escapeshellarg($domain) . ' --non-interactive');
            $sslCleaned = $resSsl['ok'];
            $notes[] = 'ssl:' . ($resSsl['ok'] ? 'deleted' : $resSsl['out']);
        } else {
            $sslCleaned = true;
            $notes[] = 'ssl:not_present';
        }

        return [
            'nginx_cleaned' => $nginxCleaned,
            'ssl_cleaned' => $sslCleaned,
            'note' => implode(' | ', $notes)
        ];
    }
}

if (!function_exists('magaiesDeprovisionTenantSubdomain')) {
    /**
     * Complete automated subdomain deprovisioning triggered when a company is deleted in SaaS Admin.
     */
    function magaiesDeprovisionTenantSubdomain(?PDO $pdo, string $subdomain, int $tenantId = 0, string $companyName = ''): array {
        $sub = strtolower(trim(preg_replace('/[^a-z0-9\-]/i', '', $subdomain)));
        $report = [
            'subdomain' => $sub,
            'fqdn' => $sub !== '' ? ($sub . '.' . MAGAIES_PRIMARY_DOMAIN) : '',
            'app_blocked' => ($sub !== ''),
            'dns_cleaned' => false,
            'nginx_cleaned' => false,
            'ssl_cleaned' => false,
            'queued_for_root_cron' => false,
            'details' => ''
        ];
        if ($sub === '' || in_array($sub, magaiesGetReservedSystemSubdomains(), true)) {
            $report['details'] = 'no_custom_subdomain';
            return $report;
        }

        magaiesEnsureDeletedSubdomainsTable($pdo);

        $dnsRes = magaiesDeleteCloudflareSubdomainDns($sub);
        $srvRes = magaiesPurgeSubdomainNginxAndSsl($sub);

        $report['dns_cleaned'] = !empty($dnsRes['cleaned']);
        $report['nginx_cleaned'] = !empty($srvRes['nginx_cleaned']);
        $report['ssl_cleaned'] = !empty($srvRes['ssl_cleaned']);
        $report['queued_for_root_cron'] = (!$report['nginx_cleaned'] || !$report['ssl_cleaned'] || !$report['dns_cleaned']);
        $report['details'] = 'dns=' . ($dnsRes['note'] ?? '') . '; server=' . ($srvRes['note'] ?? '');

        if ($pdo) {
            try {
                $stmt = $pdo->prepare("INSERT INTO deleted_tenant_subdomains (subdomain, tenant_id, company_name, nginx_cleaned, ssl_cleaned, dns_cleaned, last_log)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE tenant_id = VALUES(tenant_id), company_name = VALUES(company_name), deleted_at = CURRENT_TIMESTAMP,
                    nginx_cleaned = VALUES(nginx_cleaned), ssl_cleaned = VALUES(ssl_cleaned), dns_cleaned = VALUES(dns_cleaned), last_log = VALUES(last_log)");
                $stmt->execute([
                    $sub,
                    $tenantId ?: null,
                    $companyName !== '' ? $companyName : null,
                    $report['nginx_cleaned'] ? 1 : 0,
                    $report['ssl_cleaned'] ? 1 : 0,
                    $report['dns_cleaned'] ? 1 : 0,
                    $report['details']
                ]);
            } catch (\Throwable $e) {}
        }

        return $report;
    }
}
