<?php
// =============================================================
// MAGAIEES ERP - Centralized AI Engine Configuration & Keys
// إدارة وتهيئة مفاتيح ونماذج الذكاء الاصطناعي المركزية
// =============================================================

if (!function_exists('isValidGeminiApiKeyFormat')) {
    function isValidGeminiApiKeyFormat($key) {
        $k = trim((string)$key);
        return ((strpos($k, 'AIza') === 0 || strpos($k, 'AQ.') === 0) && strlen($k) >= 30);
    }
}

if (!function_exists('getGeminiApiKey')) {
    function getGeminiApiKey($clientKey = null) {
        if (!empty($clientKey) && isValidGeminiApiKeyFormat($clientKey)) {
            return trim($clientKey);
        }

        $envKey = $_ENV['GEMINI_API_KEY'] ?? getenv('GEMINI_API_KEY');
        if (empty($envKey)) {
            foreach ([__DIR__ . '/../.env', __DIR__ . '/../../.env'] as $envFile) {
                if (!file_exists($envFile)) continue;
                $lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (strpos($line, 'GEMINI_API_KEY=') === 0) {
                        $envKey = trim(substr($line, strlen('GEMINI_API_KEY=')));
                        $_ENV['GEMINI_API_KEY'] = $envKey;
                        @putenv('GEMINI_API_KEY=' . $envKey);
                        break 2;
                    }
                }
            }
        }
        if (empty($envKey) && file_exists(__DIR__ . '/config/secrets.local.php')) {
            $locSec = @include __DIR__ . '/config/secrets.local.php';
            if (is_array($locSec) && !empty($locSec['GEMINI_API_KEY'])) {
                $envKey = trim((string)$locSec['GEMINI_API_KEY']);
            }
        }
        if (!empty($envKey) && isValidGeminiApiKeyFormat($envKey)) {
            return trim($envKey);
        }

        if (!empty($clientKey)) return trim($clientKey);
        if (!empty($envKey)) return trim($envKey);
        return '';
    }
}

if (!function_exists('getGeminiModel')) {
    function getGeminiModel() {
        return 'gemini-helium';
    }
}

if (!function_exists('getGeminiFallbackModels')) {
    function getGeminiFallbackModels() {
        return ['gemini-helium', 'gemini-3.5-flash-lite'];
    }
}

if (!function_exists('getGeminiFrontierModels')) {
    function getGeminiFrontierModels($deepReasoning = false) {
        // Official Dec 2026 Frontier Chain: Gemini 4 Neon (supports xhigh "نيون إكسترا") -> Gemini 4 Carbon (high) -> Helium -> 3.5 Flash-Lite
        return ['gemini-4-neon', 'gemini-4-carbon', 'gemini-helium', 'gemini-3.5-flash-lite'];
    }
}

if (!function_exists('getGeminiTtsModels')) {
    function getGeminiTtsModels() {
        return ['gemini-3.8-flash-tts', 'gemini-3.8-flash-lite-tts'];
    }
}

if (!function_exists('ensureTenantAiQuotaTable')) {
    function ensureTenantAiQuotaTable($pdo) {
        if (!$pdo) return false;
        static $done = false;
        if ($done) return true;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS tenant_ai_quotas (
                tenant_id INT NOT NULL PRIMARY KEY,
                ai_mode VARCHAR(20) NOT NULL DEFAULT 'hybrid',
                gemini_api_key VARCHAR(255) NOT NULL DEFAULT '',
                ocr_quota_limit INT NOT NULL DEFAULT -1,
                ocr_quota_used INT NOT NULL DEFAULT 0,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $done = true;
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('getTenantAiConfig')) {
    function getTenantAiConfig($pdo, $tenantId) {
        $tid = (int)$tenantId;
        $def = ['tenant_id' => $tid, 'ai_mode' => 'hybrid', 'gemini_api_key' => '', 'ocr_quota_limit' => -1, 'ocr_quota_used' => 0];
        if (!$pdo || $tid <= 0 || !ensureTenantAiQuotaTable($pdo)) return $def;
        try {
            $st = $pdo->prepare("SELECT tenant_id, ai_mode, gemini_api_key, ocr_quota_limit, ocr_quota_used FROM tenant_ai_quotas WHERE tenant_id = ? LIMIT 1");
            $st->execute([$tid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $def['ai_mode'] = in_array($row['ai_mode'], ['saas_quota', 'own_key', 'hybrid'], true) ? $row['ai_mode'] : 'hybrid';
                $def['gemini_api_key'] = trim((string)($row['gemini_api_key'] ?? ''));
                $def['ocr_quota_limit'] = (int)($row['ocr_quota_limit'] ?? -1);
                $def['ocr_quota_used'] = max(0, (int)($row['ocr_quota_used'] ?? 0));
            }
        } catch (Throwable $e) {}
        return $def;
    }
}

if (!function_exists('resolveTenantGeminiKeyAndQuota')) {
    function resolveTenantGeminiKeyAndQuota($pdo, $tenantId, $clientKey = '') {
        $cfg = getTenantAiConfig($pdo, $tenantId);
        $mode = $cfg['ai_mode'];
        $tenantOwnKey = trim((string)$cfg['gemini_api_key']);
        $clientKeyClean = trim((string)$clientKey);
        $hasValidTenantKey = isValidGeminiApiKeyFormat($tenantOwnKey);
        $hasValidClientKey = isValidGeminiApiKeyFormat($clientKeyClean);
        $masterKey = getGeminiApiKey('');
        $limit = (int)$cfg['ocr_quota_limit'];
        $used = (int)$cfg['ocr_quota_used'];
        $remaining = ($limit >= 0) ? max(0, $limit - $used) : -1;

        if ($mode !== 'saas_quota') {
            if ($hasValidTenantKey) {
                return ['blocked' => false, 'api_key' => $tenantOwnKey, 'source' => 'tenant_own_key', 'charge_saas_quota' => false, 'quota' => ['mode' => $mode, 'limit' => $limit, 'used' => $used, 'remaining' => $remaining]];
            }
            if ($hasValidClientKey) {
                return ['blocked' => false, 'api_key' => $clientKeyClean, 'source' => 'tenant_client_key', 'charge_saas_quota' => false, 'quota' => ['mode' => $mode, 'limit' => $limit, 'used' => $used, 'remaining' => $remaining]];
            }
            if ($mode === 'own_key') {
                return ['blocked' => true, 'quota_exhausted' => true, 'api_key' => '', 'source' => 'tenant_own_key_missing', 'charge_saas_quota' => false, 'error' => 'هذه المؤسسة مضبوطة على وضع المفتاح المستقل — يرجى إدخال مفتاح Gemini API الخاص بالمؤسسة من زر 🔑 المفتاح أو التواصل مع الإدارة.', 'quota' => ['mode' => $mode, 'limit' => $limit, 'used' => $used, 'remaining' => $remaining]];
            }
        }

        if ($limit >= 0 && $used >= $limit) {
            return ['blocked' => true, 'quota_exhausted' => true, 'api_key' => '', 'source' => 'saas_quota_exhausted', 'charge_saas_quota' => true, 'error' => "انتهى رصيد قراءة الإشعارات المخصص للمؤسسة ({$used}/{$limit}). يرجى شحن باقة جديدة من لوحة الإدارة أو إدخال مفتاح Gemini API خاص بمؤسستكم.", 'quota' => ['mode' => $mode, 'limit' => $limit, 'used' => $used, 'remaining' => 0]];
        }

        return ['blocked' => false, 'api_key' => $masterKey, 'source' => 'saas_master_key', 'charge_saas_quota' => ((int)$tenantId > 0), 'quota' => ['mode' => $mode, 'limit' => $limit, 'used' => $used, 'remaining' => $remaining]];
    }
}

if (!function_exists('incrementTenantOcrUsage')) {
    function incrementTenantOcrUsage($pdo, $tenantId, $delta = 1) {
        $tid = (int)$tenantId;
        $inc = max(1, (int)$delta);
        if (!$pdo || $tid <= 0 || !ensureTenantAiQuotaTable($pdo)) return false;
        try {
            $st = $pdo->prepare("INSERT INTO tenant_ai_quotas (tenant_id, ai_mode, gemini_api_key, ocr_quota_limit, ocr_quota_used) VALUES (?, 'hybrid', '', -1, ?) ON DUPLICATE KEY UPDATE ocr_quota_used = ocr_quota_used + VALUES(ocr_quota_used)");
            $st->execute([$tid, $inc]);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('ensureTenantPackageMatrixTable')) {
    function ensureTenantPackageMatrixTable($pdo) {
        if (!$pdo) return false;
        static $pkgDone = false;
        if ($pkgDone) return true;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS tenant_package_matrix (
                tenant_id INT NOT NULL PRIMARY KEY,
                device_access VARCHAR(20) NOT NULL DEFAULT 'both',
                reports_level TINYINT NOT NULL DEFAULT 3,
                reports_ai TINYINT(1) NOT NULL DEFAULT 1,
                ops_level TINYINT NOT NULL DEFAULT 3,
                ops_ai TINYINT(1) NOT NULL DEFAULT 1,
                alerts_level TINYINT NOT NULL DEFAULT 3,
                alerts_ai TINYINT(1) NOT NULL DEFAULT 1,
                allowed_modules TEXT DEFAULT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            try { $pdo->exec("ALTER TABLE tenant_package_matrix ADD COLUMN allowed_modules TEXT DEFAULT NULL"); } catch (Throwable $eCol) {}
            $pkgDone = true;
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('getTenantPackageMatrix')) {
    function getTenantPackageMatrix($pdo, $tenantId) {
        $tid = (int)$tenantId;
        $allModsDefault = ['dashboard', 'sales', 'purchase', 'inventory', 'accounting', 'reports', 'whatsapp_ocr', 'ai_governance', 'customer_portal'];
        $def = ['tenant_id' => $tid, 'device_access' => 'both', 'reports_level' => 3, 'reports_ai' => 1, 'ops_level' => 3, 'ops_ai' => 1, 'alerts_level' => 3, 'alerts_ai' => 1, 'allowed_modules' => $allModsDefault];
        if (!$pdo || $tid <= 0 || !ensureTenantPackageMatrixTable($pdo)) return $def;
        try {
            $st = $pdo->prepare("SELECT tenant_id, device_access, reports_level, reports_ai, ops_level, ops_ai, alerts_level, alerts_ai, allowed_modules FROM tenant_package_matrix WHERE tenant_id = ? LIMIT 1");
            $st->execute([$tid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $def['device_access'] = in_array($row['device_access'], ['mobile_only', 'desktop_only', 'both'], true) ? $row['device_access'] : 'both';
                $def['reports_level'] = max(1, min(3, (int)$row['reports_level']));
                $def['reports_ai'] = (int)!empty($row['reports_ai']);
                $def['ops_level'] = max(1, min(3, (int)$row['ops_level']));
                $def['ops_ai'] = (int)!empty($row['ops_ai']);
                $def['alerts_level'] = max(1, min(3, (int)$row['alerts_level']));
                $def['alerts_ai'] = (int)!empty($row['alerts_ai']);
                if (!empty($row['allowed_modules'])) {
                    $dec = json_decode($row['allowed_modules'], true);
                    if (is_array($dec)) $def['allowed_modules'] = array_values(array_unique(array_map('strval', $dec)));
                }
            }
        } catch (Throwable $e) {}
        return $def;
    }
}

if (!function_exists('saveTenantPackageMatrix')) {
    function saveTenantPackageMatrix($pdo, $tenantId, $data) {
        $tid = (int)$tenantId;
        if (!$pdo || $tid <= 0 || !ensureTenantPackageMatrixTable($pdo)) return false;
        $cur = getTenantPackageMatrix($pdo, $tid);
        $dev = isset($data['device_access']) && in_array($data['device_access'], ['mobile_only', 'desktop_only', 'both'], true) ? $data['device_access'] : $cur['device_access'];
        $rLvl = isset($data['reports_level']) ? max(1, min(3, (int)$data['reports_level'])) : $cur['reports_level'];
        $rAi = array_key_exists('reports_ai', $data) ? (int)!empty($data['reports_ai']) : $cur['reports_ai'];
        $oLvl = isset($data['ops_level']) ? max(1, min(3, (int)$data['ops_level'])) : $cur['ops_level'];
        $oAi = array_key_exists('ops_ai', $data) ? (int)!empty($data['ops_ai']) : $cur['ops_ai'];
        $aLvl = isset($data['alerts_level']) ? max(1, min(3, (int)$data['alerts_level'])) : $cur['alerts_level'];
        $aAi = array_key_exists('alerts_ai', $data) ? (int)!empty($data['alerts_ai']) : $cur['alerts_ai'];
        $modsArr = array_key_exists('allowed_modules', $data) && is_array($data['allowed_modules']) ? array_values(array_unique(array_map('strval', $data['allowed_modules']))) : ($cur['allowed_modules'] ?? ['dashboard', 'sales', 'purchase', 'inventory', 'accounting', 'reports', 'whatsapp_ocr', 'ai_governance', 'customer_portal']);
        $modsJson = json_encode($modsArr, JSON_UNESCAPED_UNICODE);
        try {
            $st = $pdo->prepare("INSERT INTO tenant_package_matrix (tenant_id, device_access, reports_level, reports_ai, ops_level, ops_ai, alerts_level, alerts_ai, allowed_modules) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE device_access=VALUES(device_access), reports_level=VALUES(reports_level), reports_ai=VALUES(reports_ai), ops_level=VALUES(ops_level), ops_ai=VALUES(ops_ai), alerts_level=VALUES(alerts_level), alerts_ai=VALUES(alerts_ai), allowed_modules=VALUES(allowed_modules)");
            $st->execute([$tid, $dev, $rLvl, $rAi, $oLvl, $oAi, $aLvl, $aAi, $modsJson]);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('detectRequestDeviceType')) {
    function detectRequestDeviceType($ua = null) {
        $u = (string)($ua !== null ? $ua : ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if ($u !== '' && preg_match('/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Mobile|Tablet|Mobi/i', $u)) {
            return 'mobile';
        }
        return 'desktop';
    }
}
