<?php
/**
 * AL-SAYTARA ERP 2027 — Sovereign Automated Runtime Error & Desktop⇄Mobile Parity Telemetry (v228)
 * - Silently records uncaught JS runtime errors / API anomalies (deduplicated per 60s window; zero UI noise, zero WhatsApp spam).
 * - Provides `action=run_parity_audit` to run an instant automated Desktop⇄Mobile atomic parity check and persist snapshots.
 * - Provides `action=list_logs` for SaaS / Governance Center inspection.
 */
@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/db.php';

function __mgEnsureTelemetryTable(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sovereign_telemetry_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL DEFAULT 0,
                `platform` VARCHAR(24) NOT NULL DEFAULT 'mobile',
                `category` VARCHAR(32) NOT NULL DEFAULT 'runtime_error',
                `severity` VARCHAR(16) NOT NULL DEFAULT 'error',
                `signature` CHAR(40) NOT NULL,
                `message` VARCHAR(512) NOT NULL,
                `context_json` MEDIUMTEXT NULL,
                `url` VARCHAR(255) NULL,
                `user_agent` VARCHAR(255) NULL,
                `occurrences` INT UNSIGNED NOT NULL DEFAULT 1,
                `first_seen_at` DATETIME NOT NULL,
                `last_seen_at` DATETIME NOT NULL,
                INDEX `idx_tenant_cat_seen` (`tenant_id`, `category`, `last_seen_at`),
                INDEX `idx_sig_seen` (`signature`, `last_seen_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Throwable $e) {}
}

function __mgRunLiveParityAudit(string $rootDir): array {
    $checks = [];
    $add = function (string $id, string $title, bool $ok, string $detail = '') use (&$checks) {
        $checks[] = ['id' => $id, 'title' => $title, 'ok' => $ok, 'detail' => $detail];
    };

    $read = function (string $rel) use ($rootDir): string {
        $p = $rootDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel);
        return is_file($p) ? (string)@file_get_contents($p) : '';
    };

    $mirrorSrc = $read('api/mirror_sync.php');
    $mobApiSrc = $read('api/mobile_api.php');
    $apiIdxSrc = $read('api_index.php');
    $dictSrc   = $read('config/sovereign-messages-ar.json');
    $alertsSrc = $read('js/mobile-sovereign-alerts-2027.js');
    $resetSrc  = $read('reset-cache.php');
    $swSrc     = $read('sw.js');
    $swLiveSrc = $read('sw-live.php');
    $hdrJsSrc  = $read('js/header-core-early-2027.js');
    $agCoreSrc = $read('api/atomic_governance_core.php');
    $govJsSrc  = $read('js/mobile-governance-parity-2027.js');
    $msHtmlSrc = $read('mobile-suite.html');

    $add('wa_desktop_mobile_mirror', 'إشعارات الواتساب للمبيعات/المشتريات/السندات/التسليم في mirror_sync',
        strpos($apiIdxSrc, 'dispatchSovereignTransactionWhatsApp') !== false
        && substr_count($mirrorSrc, '__msDispatchTransactionWhatsApp') >= 7,
        'mirror_sync hooks=' . substr_count($mirrorSrc, '__msDispatchTransactionWhatsApp'));

    $add('offline_batch_governance', 'حوكمة طابور الأوفلاين (قفل مالي + تدقيق + واتساب)',
        preg_match('/case\s+\'sync_offline_batch\'[\s\S]*assertFiscalPeriodOpen[\s\S]*__msDispatchTransactionWhatsApp/', $mirrorSrc) === 1,
        'sync_offline_batch governed');

    $add('mobile_api_welcome_and_transfer', 'ترحيب الواتساب وقفل الفترة المالية في mobile_api.php',
        strpos($mobApiSrc, 'sendEntityWelcome') !== false || strpos($mobApiSrc, 'dispatchSovereignEntityWelcome') !== false || strpos($mobApiSrc, 'transaction_notifier.php') !== false,
        'mobile_api notifier wired');

    $add('shared_message_dictionary', 'قاموس الرسائل العربية الموحد بين اللابتوب والجوال',
        $dictSrc !== '' && is_array(@json_decode($dictSrc, true)) && strpos($alertsSrc, 'sovereign-messages-ar.json') !== false,
        'dictionary bytes=' . strlen($dictSrc));

    $add('reset_cache_static_zero_lag', 'شاشة التحديث الفوري بشعار ثابت 24K بدون أنيميشن ثقيل',
        strpos($resetSrc, 'saytara-static-emblem') !== false
        && strpos($resetSrc, 'logo_obsidian_24k') !== false
        && strpos($resetSrc, 'shadowBlur') === false
        && strpos($resetSrc, 'requestAnimationFrame') === false,
        'zero-canvas static 4K emblem');

    preg_match('/saytara-sovereign-v2027-01-01-v(\d{3})/', $swSrc, $mSw);
    preg_match('/\(v(\d{3})\)/', $swLiveSrc, $mSwL);
    preg_match('/sw-live\.php\?v=2027_01_01_v(\d{3})/', $hdrJsSrc, $mHdr);
    $vSw = $mSw[1] ?? ''; $vSwL = $mSwL[1] ?? ''; $vHdr = $mHdr[1] ?? '';
    $add('sw_version_parity', 'تطابق إصدار Service Worker بين اللابتوب والجوال والخادم',
        $vSw !== '' && $vSw === $vSwL && $vSw === $vHdr,
        "sw=v{$vSw}, sw-live=v{$vSwL}, desktop=v{$vHdr}");

    $add('wave2_20_engines_chokepoint', 'بوابة الحوكمة الخادمية الموحدة لجميع المحركات الجوالية الـ 20',
        strpos($agCoreSrc, 'RBAC_DELETE_FORBIDDEN') !== false
        && strpos($agCoreSrc, 'assertFiscalPeriodOpen') !== false
        && strpos($agCoreSrc, 'logForensicAudit') !== false,
        'atomic_governance_core chokepoint active');

    $add('wave2_mobile_governance_bridge', 'جسر الصلاحيات واعتماد المدير وقواعد alarm والتعميمات وقفل المستند',
        strpos($govJsSrc, 'window.MagaieesPermissions') !== false
        && strpos($govJsSrc, 'requestManagerApproval') !== false
        && strpos($govJsSrc, 'api/doc_lock_api.php') !== false,
        'mobile-governance-parity-2027.js active');

    $add('wave2_static_tailwind_speed', 'استبدال مترجم Tailwind اللحظي (398KB) بملف CSS ثابت مجمّع مسبقاً',
        strpos($msHtmlSrc, 'css/mobile-tailwind-compiled-2027.css') !== false
        && strpos($msHtmlSrc, 'js/tailwind.min.js') === false,
        'zero runtime Tailwind JIT compiler');

    $passed = count(array_filter($checks, function ($c) { return !empty($c['ok']); }));
    $total  = count($checks);
    return [
        'score_pct' => $total > 0 ? round(($passed / $total) * 100, 1) : 100.0,
        'passed' => $passed,
        'total' => $total,
        'checked_at' => date('Y-m-d H:i:s'),
        'checks' => $checks
    ];
}

try {
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        $pdo = function_exists('getDB') ? getDB() : null;
    }
    if ($pdo instanceof PDO) {
        __mgEnsureTelemetryTable($pdo);
    }

    $action = trim((string)($_GET['action'] ?? ($_POST['action'] ?? '')));
    $rawBody = file_get_contents('php://input');
    $jsonIn = $rawBody ? json_decode($rawBody, true) : null;
    if ($action === '' && is_array($jsonIn) && !empty($jsonIn['action'])) {
        $action = trim((string)$jsonIn['action']);
    }
    if ($action === '') {
        $action = ($_SERVER['REQUEST_METHOD'] === 'POST') ? 'log_error' : 'run_parity_audit';
    }

    $tenantId = 0;
    if ($pdo instanceof PDO && function_exists('getCurrentTenantId')) {
        try { $tenantId = (int)getCurrentTenantId($pdo); } catch (Throwable $e) { $tenantId = 0; }
    }

    if ($action === 'log_error') {
        $in = is_array($jsonIn) ? $jsonIn : $_POST;
        $platform = substr(preg_replace('/[^a-z0-9_\-]/i', '', (string)($in['platform'] ?? 'mobile')) ?: 'mobile', 0, 24);
        $category = substr(preg_replace('/[^a-z0-9_\-]/i', '', (string)($in['category'] ?? 'runtime_error')) ?: 'runtime_error', 0, 32);
        $severity = substr(preg_replace('/[^a-z]/i', '', (string)($in['severity'] ?? 'error')) ?: 'error', 0, 16);
        $message  = substr(trim((string)($in['message'] ?? '')), 0, 510);
        if ($message === '' || !($pdo instanceof PDO)) {
            echo json_encode(['success' => true, 'ignored' => true], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $url = substr(trim((string)($in['url'] ?? ($_SERVER['HTTP_REFERER'] ?? ''))), 0, 250);
        $ua  = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
        $ctx = isset($in['context']) ? json_encode($in['context'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        if (is_string($ctx) && strlen($ctx) > 4000) $ctx = substr($ctx, 0, 4000);
        $sig = sha1($tenantId . '|' . $platform . '|' . $category . '|' . $message);

        // Deduplicate within 60 seconds to prevent DB flooding
        $stDup = $pdo->prepare("SELECT id FROM sovereign_telemetry_logs WHERE signature = ? AND last_seen_at >= DATE_SUB(NOW(), INTERVAL 60 SECOND) LIMIT 1");
        $stDup->execute([$sig]);
        $dupId = $stDup->fetchColumn();
        if ($dupId) {
            $pdo->prepare("UPDATE sovereign_telemetry_logs SET occurrences = occurrences + 1, last_seen_at = NOW() WHERE id = ?")->execute([$dupId]);
        } else {
            $stIns = $pdo->prepare("INSERT INTO sovereign_telemetry_logs (tenant_id, platform, category, severity, signature, message, context_json, url, user_agent, occurrences, first_seen_at, last_seen_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())");
            $stIns->execute([$tenantId, $platform, $category, $severity, $sig, $message, $ctx, $url, $ua]);
        }
        echo json_encode(['success' => true, 'logged' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'run_parity_audit') {
        $audit = __mgRunLiveParityAudit(dirname(__DIR__));
        if ($pdo instanceof PDO) {
            try {
                $sig = sha1('parity_audit|' . date('Y-m-d-H') . '|' . $audit['passed'] . '/' . $audit['total']);
                $stEx = $pdo->prepare("SELECT id FROM sovereign_telemetry_logs WHERE signature = ? LIMIT 1");
                $stEx->execute([$sig]);
                if (!$stEx->fetchColumn()) {
                    $sev = ($audit['passed'] === $audit['total']) ? 'info' : 'warning';
                    $msg = "فحص التطابق الذري اللابتوب⇄الجوال: {$audit['passed']}/{$audit['total']} ({$audit['score_pct']}%)";
                    $pdo->prepare("INSERT INTO sovereign_telemetry_logs (tenant_id, platform, category, severity, signature, message, context_json, url, user_agent, occurrences, first_seen_at, last_seen_at) VALUES (?, 'system', 'parity_audit', ?, ?, ?, ?, 'sovereign_error_parity_log.php', 'parity-bot', 1, NOW(), NOW())")
                        ->execute([$tenantId, $sev, $sig, $msg, json_encode($audit, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                }
            } catch (Throwable $e) {}
        }
        echo json_encode(['success' => true, 'audit' => $audit], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'list_logs') {
        if ($tenantId <= 0 || !($pdo instanceof PDO)) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $limit = max(1, min(100, (int)($_GET['limit'] ?? 50)));
        $st = $pdo->prepare("SELECT id, platform, category, severity, message, url, occurrences, first_seen_at, last_seen_at FROM sovereign_telemetry_logs WHERE tenant_id IN (?, 0) ORDER BY last_seen_at DESC LIMIT {$limit}");
        $st->execute([$tenantId]);
        echo json_encode(['success' => true, 'logs' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Telemetry error'], JSON_UNESCAPED_UNICODE);
}
