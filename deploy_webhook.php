<?php
// ============================================================
// Webhook للنشر التلقائي الفوري - فائق السرعة (Ultra-Fast Deploy)
// ============================================================

$WEBHOOK_SECRET = 'magaees_deploy_2026_secure';

$signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
$payload = file_get_contents('php://input');

if (!empty($WEBHOOK_SECRET)) {
    $expected = 'sha256=' . hash_hmac('sha256', $payload, $WEBHOOK_SECRET);
    if (!hash_equals($expected, $signature)) {
        http_response_code(403);
        die(json_encode(['error' => 'Invalid signature']));
    }
}

$data = json_decode($payload, true);
$ref = $data['ref'] ?? '';
if ($ref !== 'refs/heads/main') {
    http_response_code(200);
    die(json_encode(['status' => 'skipped', 'reason' => 'Not main branch']));
}

$logFile = '/var/www/magaees/deploy_webhook.log';
$timestamp = date('Y-m-d H:i:s');
$commitMsg = $data['head_commit']['message'] ?? 'unknown';

@file_put_contents($logFile, "[$timestamp] Deploying: $commitMsg\n", FILE_APPEND);

// Prevent concurrent webhook runs (e.g. GitHub auto-webhook + manual trigger_webhook) from colliding on .git/index.lock
$lockFp = @fopen('/tmp/magaees_deploy.lock', 'c+');
if ($lockFp) {
    @flock($lockFp, LOCK_EX);
}

// Fast selective deployment:
// 1. Fetch & reset to origin/main without scanning node_modules or uploads
// 2. Only run migrate_ui_preferences.php if it changed
// 3. Only restart whatsapp-service if whatsapp-service.mjs or server.js changed
$commands = [
    'rm -f /var/www/magaees/.git/index.lock 2>&1',
    'cd /var/www/magaees',
    'truncate -s 0 /var/www/magaees/*.log 2>/dev/null || true',
    'rm -rf /var/www/magaees/baileys_auth_*_trash_* /tmp/magaiees_* /tmp/magaies_* /tmp/.npm-cache 2>/dev/null || true',
    'find /var/www/magaees/backups -type f \( -name "*.sql" -o -name "*.zip" \) -mtime +2 -delete 2>/dev/null || true',
    'git config core.autocrlf false 2>/dev/null || true',
    'git config core.fileMode false 2>/dev/null || true',
    'git update-index --no-skip-worktree whatsapp-service.mjs 2>/dev/null || true',
    'chmod 644 whatsapp-service.mjs 2>/dev/null || true',
    'git fetch origin main --depth=5 2>&1',
    // Sovereign Constitution Server-Side Firewall: block deployment if origin/main contains DB dumps, backups, receipts, or secrets from ANY machine
    'FORBIDDEN=$(git ls-tree -r --name-only origin/main | grep -E "(\.(sql|dump|bak|sqlite|sqlite3|db|csv|xlsx|zip|env)$|^backups/|^baileys_auth_|^uploads/receipts/|secrets\.local\.php$)" | grep -vE "^(database/schema\.sql|database/migrations/.*\.sql|backups/\.(gitignore|htaccess))$" || true); if [ -n "$FORBIDDEN" ]; then echo "CONSTITUTION_BLOCK:$FORBIDDEN"; exit 42; fi',
    'CHANGED_FILES=$(git diff --name-only HEAD origin/main 2>/dev/null; git diff --name-only HEAD~1 origin/main 2>/dev/null || echo "")',
    '(git update-index --refresh -q 2>/dev/null || true) && (git reset --hard origin/main 2>&1 || (rm -f /var/www/magaees/.git/index && git reset --hard origin/main 2>&1))',
    '(if [ ! -f /var/www/magaiees_app/index.php ]; then mkdir -p /var/www/magaiees_app && cp -rf /var/www/magaees/magaiees_app/. /var/www/magaiees_app/ && chown -R www-data:www-data /var/www/magaiees_app 2>/dev/null || true; fi)',
    '(find /var/www/magaees -maxdepth 2 -not -path "*/.*" -not -path "/var/www/magaees/node_modules*" -not -path "/var/www/magaees/uploads*" -not -path "/var/www/magaees/baileys_auth*" -exec chown www-data:www-data {} + 2>/dev/null || true)',
    'mkdir -p /var/www/magaees/uploads/.ocr_engine /var/www/magaees/uploads/ocr_cache 2>/dev/null || true',
    'chmod 777 /var/www/magaees/uploads/.ocr_engine /var/www/magaees/uploads/ocr_cache 2>/dev/null || true',
    'if [ ! -d "/var/www/magaees/node_modules/tesseract.js" ] && [ ! -d "/var/www/magaees/uploads/.ocr_engine/node_modules/tesseract.js" ]; then npm install --prefix /var/www/magaees/uploads/.ocr_engine tesseract.js@7.0.0 --no-package-lock --cache /tmp/.npm-cache --no-audit --no-fund 2>&1 || true; fi',
    'if [ ! -d "/var/www/magaees/node_modules/@techstark/opencv-js" ] && [ ! -d "/var/www/magaees/uploads/.ocr_engine/node_modules/@techstark/opencv-js" ]; then npm install --prefix /var/www/magaees/uploads/.ocr_engine @techstark/opencv-js --no-package-lock --cache /tmp/.npm-cache --no-audit --no-fund 2>&1 || true; fi',
    'rm -f /var/www/magaees/uploads/ocr_cache/magaiees_winocr_v3_*.json 2>/dev/null || true',
    'if [ -f /var/www/magaees/api/heal_zero_amount_receipts.php ]; then (nohup php /var/www/magaees/api/heal_zero_amount_receipts.php >/var/www/magaees/uploads/ocr_cache/heal_last.log 2>&1 &); fi',
    'if echo "$CHANGED_FILES" | grep -q "migrate_ui_preferences.php" && [ -f /var/www/magaees/api/migrate_ui_preferences.php ]; then php /var/www/magaees/api/migrate_ui_preferences.php 2>&1 || true; fi',
    'if echo "$CHANGED_FILES" | grep -qE "(tenant_isolation_guard\.php|tenant_isolation_audit\.php)" && [ -f /var/www/magaees/api/tenant_isolation_audit.php ]; then php /var/www/magaees/api/tenant_isolation_audit.php --install-triggers --json >/var/www/magaees/uploads/ocr_cache/tenant_isolation_last.json 2>&1 || true; fi',
    'if echo "$CHANGED_FILES" | grep -qE "(auto_ssl\.php|tenant_subdomain_guard\.php)"; then (sudo -n cp -f /var/www/magaees/auto_ssl.php /root/auto_ssl.php 2>/dev/null || true; (nohup sudo -n php /var/www/magaees/auto_ssl.php >/var/www/magaees/uploads/ocr_cache/auto_ssl_last.log 2>&1 &) || true); fi',
    'if echo "$CHANGED_FILES" | grep -qE "(whatsapp-service\.mjs|api_index\.php|server\.js|deploy_webhook\.php)"; then (sudo -n pkill -9 -f "[w]hatsapp-service" 2>/dev/null || true; pkill -9 -f "[w]hatsapp-service" 2>/dev/null || true; sudo -n fuser -k -9 3001/tcp 2>/dev/null || true; pkill -f "[n]ode.*server\.js" 2>/dev/null || true; rm -f /var/www/magaees/whatsapp_starting.lock 2>/dev/null || true; sleep 1; curl -sLk -m 10 "https://elsajana.com/api_index.php?r=wa-tenant&endpoint=status&userId=default-saas-admin&local_only=1" >/dev/null 2>&1 || true; curl -sLk -m 10 "https://elsajana.com/api_index.php?r=wa-tenant&endpoint=status&userId=wa_tenant_12&local_only=1" >/dev/null 2>&1 || true); fi',
];

$result = shell_exec(implode(' && ', $commands) . ' 2>&1');

if ($lockFp) {
    @flock($lockFp, LOCK_UN);
    @fclose($lockFp);
}

@file_put_contents($logFile, "[$timestamp] Result: $result\n", FILE_APPEND);

if (is_string($result) && strpos($result, 'CONSTITUTION_BLOCK:') !== false) {
    http_response_code(403);
    die(json_encode(['status' => 'blocked', 'error' => 'Source-Code-Only Constitution Violation', 'output' => $result, 'timestamp' => $timestamp]));
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'commit' => $commitMsg,
    'output' => $result,
    'timestamp' => $timestamp
]);
