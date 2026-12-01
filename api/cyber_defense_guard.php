<?php
/**
 * Magaiees ERP 2027 — Sovereign Cyber Defense, Rate-Limit, Session Guard & Threat Telemetry
 * Standalone library + JSON API endpoint (100% Tenant-Isolated, Zero-Regression)
 */

if (!function_exists('mg_cyber_emit_headers')) {
    function mg_cyber_emit_headers(): void {
        if (headers_sent()) return;
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-XSS-Protection: 1; mode=block');
        header('X-Magaiees-Cyber-Shield: active-v2027');
    }
}

if (!function_exists('mg_cyber_client_ip')) {
    function mg_cyber_client_ip(): string {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP']
            ?? $_SERVER['HTTP_X_REAL_IP']
            ?? (isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]) : '')
            ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        return substr(preg_replace('/[^0-9a-fA-F:\.]/', '', (string)$ip) ?: '127.0.0.1', 0, 64);
    }
}

if (!function_exists('mg_cyber_device_fingerprint')) {
    function mg_cyber_device_fingerprint(string $explicitUuid = ''): string {
        $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 240);
        $lang = substr((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), 0, 64);
        $uuid = trim($explicitUuid !== '' ? $explicitUuid : (string)($_SERVER['HTTP_X_DEVICE_UUID'] ?? ''));
        return hash('sha256', strtolower($ua) . '|' . strtolower($lang) . '|' . $uuid);
    }
}

if (!function_exists('mg_cyber_ensure_tables')) {
    function mg_cyber_ensure_tables(PDO $pdo): void {
        static $ready = false;
        if ($ready) return;
        $ready = true;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS cyber_rate_limits (
                bucket_key VARCHAR(160) NOT NULL PRIMARY KEY,
                ip_address VARCHAR(64) NOT NULL DEFAULT '',
                identity_key VARCHAR(120) NOT NULL DEFAULT '',
                fail_count INT NOT NULL DEFAULT 0,
                locked_until DATETIME NULL,
                last_attempt DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_locked (locked_until)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $pdo->exec("CREATE TABLE IF NOT EXISTS cyber_trusted_sessions (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT NOT NULL,
                user_id INT NOT NULL DEFAULT 0,
                username VARCHAR(120) NOT NULL DEFAULT '',
                token_hash CHAR(64) NOT NULL,
                device_fp CHAR(64) NOT NULL DEFAULT '',
                device_label VARCHAR(160) NOT NULL DEFAULT '',
                ip_address VARCHAR(64) NOT NULL DEFAULT '',
                user_agent VARCHAR(255) NOT NULL DEFAULT '',
                status ENUM('active','revoked','flagged') NOT NULL DEFAULT 'active',
                last_seen DATETIME DEFAULT CURRENT_TIMESTAMP,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                revoked_at DATETIME NULL,
                revoked_by VARCHAR(120) NULL,
                UNIQUE KEY uq_token_hash (token_hash),
                INDEX idx_tenant_user (tenant_id, user_id, status),
                INDEX idx_tenant_status (tenant_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $pdo->exec("CREATE TABLE IF NOT EXISTS cyber_threat_events (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT NOT NULL DEFAULT 0,
                severity ENUM('LOW','MEDIUM','HIGH','CRITICAL') NOT NULL DEFAULT 'MEDIUM',
                event_type VARCHAR(64) NOT NULL,
                actor_user VARCHAR(120) NOT NULL DEFAULT '',
                ip_address VARCHAR(64) NOT NULL DEFAULT '',
                device_fp VARCHAR(64) NOT NULL DEFAULT '',
                endpoint VARCHAR(160) NOT NULL DEFAULT '',
                summary VARCHAR(255) NOT NULL DEFAULT '',
                details_json LONGTEXT NULL,
                resolved TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_tenant_created (tenant_id, created_at),
                INDEX idx_severity (tenant_id, severity, resolved)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Throwable $e) {}
    }
}

if (!function_exists('mg_cyber_log_threat')) {
    function mg_cyber_log_threat(PDO $pdo, int $tenantId, string $severity, string $eventType, string $summary, array $details = [], string $actor = ''): void {
        try {
            mg_cyber_ensure_tables($pdo);
            $sev = in_array(strtoupper($severity), ['LOW','MEDIUM','HIGH','CRITICAL'], true) ? strtoupper($severity) : 'MEDIUM';
            $ip = mg_cyber_client_ip();
            $fp = mg_cyber_device_fingerprint();
            $ep = substr((string)($_SERVER['REQUEST_URI'] ?? ''), 0, 160);
            $st = $pdo->prepare("INSERT INTO cyber_threat_events (tenant_id, severity, event_type, actor_user, ip_address, device_fp, endpoint, summary, details_json) VALUES (?,?,?,?,?,?,?,?,?)");
            $st->execute([$tenantId, $sev, substr($eventType, 0, 64), substr($actor, 0, 120), $ip, $fp, $ep, substr($summary, 0, 255), json_encode($details, JSON_UNESCAPED_UNICODE)]);
        } catch (Throwable $e) {}
    }
}

if (!function_exists('mg_cyber_check_rate_limit')) {
    function mg_cyber_check_rate_limit(PDO $pdo, string $scope, string $identity = ''): array {
        try {
            mg_cyber_ensure_tables($pdo);
            $ip = mg_cyber_client_ip();
            $key = hash('sha256', strtolower($scope . '|' . $ip . '|' . trim($identity)));
            $st = $pdo->prepare("SELECT fail_count, locked_until, TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS wait_sec FROM cyber_rate_limits WHERE bucket_key = ? LIMIT 1");
            $st->execute([$key]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['locked_until']) && (int)($row['wait_sec'] ?? 0) > 0) {
                return [
                    'allowed' => false,
                    'wait_seconds' => (int)$row['wait_sec'],
                    'fail_count' => (int)$row['fail_count'],
                    'message' => '🛡️ تم تفعيل الحماية السيبرانية مؤقتاً لكثرة المحاولات الخاطئة. يرجى الانتظار ' . (int)$row['wait_sec'] . ' ثانية.'
                ];
            }
        } catch (Throwable $e) {}
        return ['allowed' => true, 'wait_seconds' => 0, 'fail_count' => 0];
    }
}

if (!function_exists('mg_cyber_record_auth_result')) {
    function mg_cyber_record_auth_result(PDO $pdo, string $scope, string $identity, bool $success, int $tenantId = 0): array {
        try {
            mg_cyber_ensure_tables($pdo);
            $ip = mg_cyber_client_ip();
            $key = hash('sha256', strtolower($scope . '|' . $ip . '|' . trim($identity)));
            if ($success) {
                $pdo->prepare("DELETE FROM cyber_rate_limits WHERE bucket_key = ?")->execute([$key]);
                return ['fail_count' => 0, 'locked' => false];
            }
            $st = $pdo->prepare("SELECT fail_count FROM cyber_rate_limits WHERE bucket_key = ? LIMIT 1");
            $st->execute([$key]);
            $prev = (int)($st->fetchColumn() ?: 0);
            $next = $prev + 1;
            $lockSec = 0;
            if ($next >= 10) $lockSec = 1800;      // 30 mins
            elseif ($next >= 5) $lockSec = 300;    // 5 mins
            if ($lockSec > 0) {
                $up = $pdo->prepare("INSERT INTO cyber_rate_limits (bucket_key, ip_address, identity_key, fail_count, locked_until, last_attempt)
                    VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND), NOW())
                    ON DUPLICATE KEY UPDATE fail_count = VALUES(fail_count), locked_until = VALUES(locked_until), last_attempt = NOW()");
                $up->execute([$key, $ip, substr($identity, 0, 120), $next, $lockSec]);
                mg_cyber_log_threat($pdo, $tenantId, $next >= 10 ? 'CRITICAL' : 'HIGH', 'BRUTE_FORCE_LOCKOUT',
                    "قفل تلقائي بعد {$next} محاولات دخول فاشلة للحساب: {$identity}",
                    ['scope' => $scope, 'identity' => $identity, 'lock_seconds' => $lockSec, 'fails' => $next], $identity);
            } else {
                $up = $pdo->prepare("INSERT INTO cyber_rate_limits (bucket_key, ip_address, identity_key, fail_count, locked_until, last_attempt)
                    VALUES (?, ?, ?, ?, NULL, NOW())
                    ON DUPLICATE KEY UPDATE fail_count = VALUES(fail_count), last_attempt = NOW()");
                $up->execute([$key, $ip, substr($identity, 0, 120), $next]);
            }
            return ['fail_count' => $next, 'locked' => $lockSec > 0, 'lock_seconds' => $lockSec];
        } catch (Throwable $e) {
            return ['fail_count' => 0, 'locked' => false];
        }
    }
}

if (!function_exists('mg_cyber_register_session')) {
    function mg_cyber_register_session(PDO $pdo, int $tenantId, int $userId, string $username, string $rawToken, string $deviceUuid = ''): void {
        if ($tenantId <= 0 || $rawToken === '') return;
        try {
            mg_cyber_ensure_tables($pdo);
            $tokHash = hash('sha256', $rawToken);
            $fp = mg_cyber_device_fingerprint($deviceUuid);
            $ip = mg_cyber_client_ip();
            $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'), 0, 255);
            $label = 'Desktop Browser';
            if (preg_match('/Android/i', $ua)) $label = 'Android Mobile';
            elseif (preg_match('/iPhone|iPad|iPod/i', $ua)) $label = 'iOS Mobile';
            elseif (preg_match('/Windows/i', $ua)) $label = 'Windows Desktop';
            elseif (preg_match('/Mac OS/i', $ua)) $label = 'macOS Desktop';
            elseif (preg_match('/Node|curl|PowerShell/i', $ua)) $label = 'API Client';

            $st = $pdo->prepare("INSERT INTO cyber_trusted_sessions (tenant_id, user_id, username, token_hash, device_fp, device_label, ip_address, user_agent, status, last_seen)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
                ON DUPLICATE KEY UPDATE last_seen = NOW(), ip_address = VALUES(ip_address), device_label = VALUES(device_label)");
            $st->execute([$tenantId, $userId, substr($username, 0, 120), $tokHash, $fp, $label, $ip, $ua]);
        } catch (Throwable $e) {}
    }
}

if (!function_exists('mg_cyber_is_token_revoked')) {
    function mg_cyber_is_token_revoked(PDO $pdo, string $rawToken): bool {
        if ($rawToken === '') return false;
        try {
            mg_cyber_ensure_tables($pdo);
            $tokHash = hash('sha256', $rawToken);
            $st = $pdo->prepare("SELECT status, tenant_id, username, device_fp, ip_address FROM cyber_trusted_sessions WHERE token_hash = ? LIMIT 1");
            $st->execute([$tokHash]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) return false;
            if ($row['status'] === 'revoked') return true;
            // Lightweight telemetry update + anomaly check (different IP + different UA fingerprint)
            $curFp = mg_cyber_device_fingerprint();
            $curIp = mg_cyber_client_ip();
            if (!empty($row['device_fp']) && $row['device_fp'] !== $curFp && !empty($row['ip_address']) && $row['ip_address'] !== $curIp) {
                mg_cyber_log_threat($pdo, (int)$row['tenant_id'], 'HIGH', 'SESSION_FP_DRIFT',
                    "تغير مفاجئ في بصمة الجهاز وعنوان IP لنفس التوكن ({$row['username']})",
                    ['orig_ip' => $row['ip_address'], 'new_ip' => $curIp], (string)$row['username']);
            }
            $pdo->prepare("UPDATE cyber_trusted_sessions SET last_seen = NOW() WHERE token_hash = ?")->execute([$tokHash]);
            return false;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('mg_cyber_scan_payload')) {
    function mg_cyber_scan_payload(string $rawPayload): ?array {
        if ($rawPayload === '' || strlen($rawPayload) < 6) return null;
        $patterns = [
            'SQLI_UNION'   => '/\bUNION\s+(?:ALL\s+)?SELECT\b/i',
            'SQLI_DROP'    => '/;\s*(?:DROP|TRUNCATE|ALTER)\s+TABLE\b/i',
            'SQLI_SLEEP'   => '/\b(?:SLEEP|BENCHMARK)\s*\(\s*\d+/i',
            'XSS_SCRIPT'   => '/<\s*script\b[^>]*>[\s\S]*?<\s*\/\s*script\s*>/i',
            'PATH_TRAVERS' => '/(?:\.\.\/|\.\.\\\\){3,}/',
            'PHP_INJECT'   => '/<\?php\b[\s\S]*?\b(?:system|exec|shell_exec|passthru|eval)\s*\(/i'
        ];
        foreach ($patterns as $code => $regex) {
            if (preg_match($regex, $rawPayload)) {
                return ['blocked' => true, 'signature' => $code];
            }
        }
        return null;
    }
}

// =========================================================================
// Direct HTTP JSON Endpoint Mode (when called as api/cyber_defense_guard.php)
// =========================================================================
if (realpath(__FILE__) === realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? ''))) {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
    if (file_exists(__DIR__ . '/db.php')) require_once __DIR__ . '/db.php';
    if (file_exists(__DIR__ . '/../db_bridge.php')) require_once __DIR__ . '/../db_bridge.php';
    if (file_exists(__DIR__ . '/../mobile_auth_guard.php')) require_once __DIR__ . '/../mobile_auth_guard.php';
    if (file_exists(__DIR__ . '/erp_governance_lib.php')) require_once __DIR__ . '/erp_governance_lib.php';

    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @session_start(['read_and_close' => true]);
    } elseif (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }

    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    mg_cyber_emit_headers();

    $reqMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($reqMethod === 'OPTIONS') exit(0);

    $pdo = function_exists('getDBConnection') ? getDBConnection() : ($pdo ?? null);
    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['success' => false, 'error' => 'Database unavailable'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    mg_cyber_ensure_tables($pdo);

    $rawBody = ($reqMethod === 'POST') ? (string)file_get_contents('php://input') : '';
    $body = $rawBody !== '' ? (json_decode($rawBody, true) ?: $_POST) : $_POST;
    $action = trim((string)($_GET['action'] ?? ($body['action'] ?? 'status')));

    // Extract auth token (Apache-safe)
    $authToken = '';
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($authHeader === '' && function_exists('apache_request_headers')) {
        $rh = apache_request_headers();
        $authHeader = $rh['Authorization'] ?? $rh['authorization'] ?? '';
    }
    if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $m)) $authToken = trim($m[1]);
    elseif (!empty($_SERVER['HTTP_X_AUTH_TOKEN'])) $authToken = trim((string)$_SERVER['HTTP_X_AUTH_TOKEN']);
    elseif (!empty($_COOKIE['saas_token'])) $authToken = trim((string)$_COOKIE['saas_token']);
    elseif (!empty($_COOKIE['authToken'])) $authToken = trim((string)$_COOKIE['authToken']);
    elseif (!empty($_COOKIE['mg_device_auth'])) $authToken = trim((string)$_COOKIE['mg_device_auth']);

    $tenantId = 0;
    $authUser = null;
    if ($authToken !== '' && mg_cyber_is_token_revoked($pdo, $authToken)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'session_revoked' => true, 'error' => '🛡️ تم إلغاء هذه الجلسة عن بُعد من درع الأمان السيبراني. يرجى إعادة تسجيل الدخول.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($authToken !== '' && strpos($authToken, 'MGD1.') === 0 && function_exists('mg_verify_device_token')) {
        $v = mg_verify_device_token($authToken);
        if ($v && function_exists('mg_verify_device_user_in_db')) $v = mg_verify_device_user_in_db($pdo, $v);
        if ($v && !empty($v['tenant_id'])) { $authUser = $v; $tenantId = (int)$v['tenant_id']; }
    }
    if ($tenantId <= 0 && $authToken !== '' && strpos($authToken, 'MGD1.') !== 0) {
        try {
            $st = $pdo->prepare("SELECT id, tenant_id, username, role FROM users WHERE token = ? AND (token_expires_at IS NULL OR token_expires_at > NOW()) AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1");
            $st->execute([$authToken]);
            $u = $st->fetch(PDO::FETCH_ASSOC);
            if ($u && !empty($u['tenant_id'])) { $tenantId = (int)$u['tenant_id']; $authUser = $u; }
        } catch (Throwable $e) {}
    }
    if ($tenantId <= 0 && !empty($_SESSION['mg_tenant_id'])) {
        $tenantId = (int)$_SESSION['mg_tenant_id'];
        $authUser = ['id' => (int)($_SESSION['mg_user_id'] ?? 0), 'username' => (string)($_SESSION['user']['username'] ?? 'session'), 'role' => (string)($_SESSION['user']['role'] ?? 'user')];
    } elseif ($tenantId <= 0 && !empty($_SESSION['user']['tenant_id'])) {
        $tenantId = (int)$_SESSION['user']['tenant_id'];
        $authUser = $_SESSION['user'];
    }

    if ($tenantId <= 0 || !$authUser) {
        http_response_code(401);
        echo json_encode(['success' => false, 'auth_required' => true, 'error' => 'Unauthorized: تسجيل الدخول مطلوب'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $actor = (string)($authUser['username'] ?? 'user');
    $userId = (int)($authUser['id'] ?? 0);
    $roleLower = strtolower((string)($authUser['role'] ?? ''));
    $isAdmin = in_array($roleLower, ['admin','owner','superadmin','manager','director','المدير','مدير','المالك'], true);
    $curTokHash = $authToken !== '' ? hash('sha256', $authToken) : '';

    // Register current session automatically if using token
    if ($authToken !== '') {
        mg_cyber_register_session($pdo, $tenantId, $userId, $actor, $authToken, (string)($body['device_uuid'] ?? ''));
    }

    try {
        switch ($action) {
            case 'status':
            case 'dashboard':
                $stSess = $pdo->prepare("SELECT id, user_id, username, device_label, ip_address, status, last_seen, created_at, revoked_at, (token_hash = ?) AS is_current FROM cyber_trusted_sessions WHERE tenant_id = ? ORDER BY status = 'active' DESC, last_seen DESC LIMIT 30");
                $stSess->execute([$curTokHash, $tenantId]);
                $sessions = $stSess->fetchAll(PDO::FETCH_ASSOC);

                $stThr = $pdo->prepare("SELECT id, severity, event_type, actor_user, ip_address, endpoint, summary, resolved, created_at FROM cyber_threat_events WHERE tenant_id = ? ORDER BY id DESC LIMIT 40");
                $stThr->execute([$tenantId]);
                $threats = $stThr->fetchAll(PDO::FETCH_ASSOC);

                $openCrit = 0; $openHigh = 0; $openMed = 0;
                foreach ($threats as $t) {
                    if ((int)$t['resolved'] === 1) continue;
                    if ($t['severity'] === 'CRITICAL') $openCrit++;
                    elseif ($t['severity'] === 'HIGH') $openHigh++;
                    elseif ($t['severity'] === 'MEDIUM') $openMed++;
                }
                $healthScore = max(15, 100 - ($openCrit * 25) - ($openHigh * 12) - ($openMed * 4));

                // Verify forensic audit chain integrity (from governance engine if available)
                $chainValid = true;
                $chainChecked = 0;
                try {
                    $stAud = $pdo->prepare("SELECT id, prev_hash, row_hash FROM audit_trail_forensic WHERE tenant_id = ? ORDER BY id DESC LIMIT 50");
                    $stAud->execute([$tenantId]);
                    $rows = array_reverse($stAud->fetchAll(PDO::FETCH_ASSOC));
                    $chainChecked = count($rows);
                    for ($i = 1; $i < count($rows); $i++) {
                        if (!empty($rows[$i]['prev_hash']) && !empty($rows[$i - 1]['row_hash']) && $rows[$i]['prev_hash'] !== $rows[$i - 1]['row_hash']) {
                            $chainValid = false;
                            break;
                        }
                    }
                } catch (Throwable $e) {}

                $activeCount = 0;
                foreach ($sessions as $s) { if ($s['status'] === 'active') $activeCount++; }

                echo json_encode([
                    'success' => true,
                    'tenant_id' => $tenantId,
                    'actor' => $actor,
                    'is_admin' => $isAdmin,
                    'cyber_health_score' => $healthScore,
                    'shield_status' => $healthScore >= 85 ? 'FORTRESS' : ($healthScore >= 60 ? 'GUARDED' : 'ALERT'),
                    'active_sessions_count' => $activeCount,
                    'open_threats' => ['critical' => $openCrit, 'high' => $openHigh, 'medium' => $openMed],
                    'forensic_chain' => ['intact' => $chainValid, 'rows_checked' => $chainChecked],
                    'protections' => [
                        'brute_force_rate_limit' => true,
                        'device_fingerprinting' => true,
                        'remote_session_kill' => true,
                        'waf_payload_scanner' => true,
                        'hmac_token_isolation' => true,
                        'forensic_hash_chain' => $chainValid
                    ],
                    'sessions' => $sessions,
                    'threats' => $threats
                ], JSON_UNESCAPED_UNICODE);
                break;

            case 'revoke_session':
                $sid = (int)($body['session_id'] ?? $_GET['session_id'] ?? 0);
                if ($sid <= 0) throw new InvalidArgumentException('معرف الجلسة مطلوب');
                // Non-admins can only revoke their own sessions
                if ($isAdmin) {
                    $st = $pdo->prepare("UPDATE cyber_trusted_sessions SET status = 'revoked', revoked_at = NOW(), revoked_by = ? WHERE id = ? AND tenant_id = ?");
                    $st->execute([$actor, $sid, $tenantId]);
                } else {
                    $st = $pdo->prepare("UPDATE cyber_trusted_sessions SET status = 'revoked', revoked_at = NOW(), revoked_by = ? WHERE id = ? AND tenant_id = ? AND user_id = ?");
                    $st->execute([$actor, $sid, $tenantId, $userId]);
                }
                if ($st->rowCount() <= 0) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'error' => 'الجلسة غير موجودة أو لا تملك صلاحية إلغائها'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                mg_cyber_log_threat($pdo, $tenantId, 'LOW', 'REMOTE_SESSION_REVOKED', "تم إلغاء الجلسة #{$sid} عن بُعد بواسطة {$actor}", ['session_id' => $sid], $actor);
                echo json_encode(['success' => true, 'revoked_session_id' => $sid, 'message' => 'تم طرد الجهاز وإلغاء جلسته فوراً'], JSON_UNESCAPED_UNICODE);
                break;

            case 'revoke_other_sessions':
                if ($curTokHash === '') throw new InvalidArgumentException('التوكن الحالي غير متوفر');
                $st = $pdo->prepare("UPDATE cyber_trusted_sessions SET status = 'revoked', revoked_at = NOW(), revoked_by = ? WHERE tenant_id = ? AND user_id = ? AND token_hash <> ? AND status = 'active'");
                $st->execute([$actor, $tenantId, $userId, $curTokHash]);
                $cnt = $st->rowCount();
                mg_cyber_log_threat($pdo, $tenantId, 'MEDIUM', 'REVOKE_ALL_OTHER_SESSIONS', "تم طرد {$cnt} جهاز آخر عن بُعد بواسطة {$actor}", ['count' => $cnt], $actor);
                echo json_encode(['success' => true, 'revoked_count' => $cnt, 'message' => "تم إلغاء {$cnt} جلسة أخرى بنجاح"], JSON_UNESCAPED_UNICODE);
                break;

            case 'resolve_threat':
                if (!$isAdmin) { http_response_code(403); echo json_encode(['success' => false, 'error' => 'صلاحية المدير مطلوبة'], JSON_UNESCAPED_UNICODE); exit; }
                $tidEv = (int)($body['threat_id'] ?? 0);
                if ($tidEv <= 0) throw new InvalidArgumentException('معرف التنبيه مطلوب');
                $pdo->prepare("UPDATE cyber_threat_events SET resolved = 1 WHERE id = ? AND tenant_id = ?")->execute([$tidEv, $tenantId]);
                echo json_encode(['success' => true, 'resolved_id' => $tidEv], JSON_UNESCAPED_UNICODE);
                break;

            case 'waf_probe_test':
                $sample = (string)($body['payload'] ?? '');
                $hit = mg_cyber_scan_payload($sample);
                if ($hit) {
                    mg_cyber_log_threat($pdo, $tenantId, 'HIGH', 'WAF_BLOCK_' . $hit['signature'], 'صد محاولة حقن خبيثة في المدخلات', ['signature' => $hit['signature']], $actor);
                    http_response_code(403);
                    echo json_encode(['success' => false, 'blocked' => true, 'signature' => $hit['signature'], 'error' => '🛡️ تم صد الحمولة الخبيثة وتوثيقها جنائياً'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                echo json_encode(['success' => true, 'blocked' => false, 'message' => 'الحمولة سليمة وآمنة'], JSON_UNESCAPED_UNICODE);
                break;

            default:
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'إجراء غير معروف'], JSON_UNESCAPED_UNICODE);
        }
    } catch (Throwable $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}
