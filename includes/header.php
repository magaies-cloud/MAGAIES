<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
if (!defined('ALLOW_OFFLINE_DB_FALLBACK')) {
    define('ALLOW_OFFLINE_DB_FALLBACK', true);
}
$saasEffectivePolicy = null;
$tenantFactoryResetTs = '';
$serverDisplaySettingsCfg = null;
$tenantPkgMatrix = ['device_access' => 'both', 'reports_level' => 3, 'reports_ai' => 1, 'ops_level' => 3, 'ops_ai' => 1, 'alerts_level' => 3, 'alerts_ai' => 1];
$isSaasSuperBypass = false;
$govTid = 0;
try {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @session_start(['read_and_close' => true]);
    } elseif (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }
    $isSaasSuperBypass = !empty($_SESSION['saas_admin_id']);
    if (!function_exists('getSystemUsdExchangeRate') && file_exists(__DIR__ . '/../db_bridge.php')) {
        require_once __DIR__ . '/../db_bridge.php';
    }
    if ((!isset($pdo) || !$pdo) && function_exists('getDBConnection')) {
        try { $pdo = getDBConnection(); } catch (Throwable $ePrePdo) {}
    }
    $govTid = (function_exists('resolveCurrentTenantId') && isset($pdo) && $pdo) ? (int)resolveCurrentTenantId($pdo) : 0;
    if ($govTid <= 0) {
        $govTid = (int)($_SESSION['mg_tenant_id'] ?? ($_SESSION['tenant_id'] ?? ($_SESSION['user']['tenant_id'] ?? ($_COOKIE['currentTenantId'] ?? 0))));
    }
    if ($govTid <= 0 && isset($pdo) && $pdo) {
        $hdrSubH = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
        $hdrSubParts = explode('.', $hdrSubH);
        if (count($hdrSubParts) >= 3 && !in_array($hdrSubParts[0], ['www', 'api', 'app', 'mail', 'cpanel'], true)) {
            try {
                $stSubHdr = $pdo->prepare("SELECT id FROM tenants WHERE LOWER(subdomain) = ? LIMIT 1");
                $stSubHdr->execute([$hdrSubParts[0]]);
                $govTid = (int)($stSubHdr->fetchColumn() ?: 0);
            } catch (Throwable $eSubHdr) {}
        }
    }
} catch (Throwable $ePreTid) {}

if (!isset($systemUsdRate) || (float)$systemUsdRate <= 1) {
    $systemUsdRate = 5999.0;
    try {
        if (!function_exists('getSystemUsdExchangeRate') && file_exists(__DIR__ . '/../db_bridge.php')) {
            require_once __DIR__ . '/../db_bridge.php';
        }
        if (function_exists('getSystemUsdExchangeRate')) {
            $systemUsdRate = getSystemUsdExchangeRate(isset($pdo) ? $pdo : null, $govTid > 0 ? $govTid : null);
        } elseif (isset($pdo) && $pdo) {
            $fxKeys = $govTid > 0 ? ['tenant_rate_' . $govTid, 'tenant_' . $govTid . '_erp_rate_usd', 'exchange_rate'] : ['exchange_rate'];
            $ph = implode(',', array_fill(0, count($fxKeys), '?'));
            $stmtHdrRate = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN ($ph)");
            $stmtHdrRate->execute($fxKeys);
            $fxRows = $stmtHdrRate->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($fxKeys as $fk) {
                $valHdrRate = $fxRows[$fk] ?? null;
                if (!$valHdrRate) continue;
                if (is_numeric($valHdrRate) && (float)$valHdrRate > 1) {
                    $systemUsdRate = (float)$valHdrRate;
                    break;
                }
                $decHdrRate = json_decode($valHdrRate, true);
                if (is_array($decHdrRate)) {
                    $rHdr = (float)($decHdrRate['current'] ?? ($decHdrRate['rate'] ?? ($decHdrRate['rateUSD'] ?? ($decHdrRate['USD'] ?? 0))));
                    if ($rHdr > 1) { $systemUsdRate = $rHdr; break; }
                }
            }
        }
    } catch (Throwable $e) {}
}
try {
    if ($govTid <= 0) {
        $govTid = (function_exists('resolveCurrentTenantId') && isset($pdo) && $pdo) ? (int)resolveCurrentTenantId($pdo) : 0;
        if ($govTid <= 0) {
            $govTid = (int)($_SESSION['mg_tenant_id'] ?? ($_SESSION['tenant_id'] ?? ($_SESSION['user']['tenant_id'] ?? ($_COOKIE['currentTenantId'] ?? 0))));
        }
    }
    $localAutoMgdToken = '';
    $hdrHost = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? ''))[0]);
    if ($govTid > 0 && in_array($hdrHost, ['localhost', '127.0.0.1', '::1'], true) && in_array(trim((string)($_SERVER['REMOTE_ADDR'] ?? '')), ['127.0.0.1', '::1'], true)) {
        if (empty($_SESSION['mg_tenant_id'])) $_SESSION['mg_tenant_id'] = $govTid;
        $hmSecret = (function_exists("mg_get_hmac_secret") ? mg_get_hmac_secret() : (function_exists("magaiees_offline_token_hmac_secret") ? magaiees_offline_token_hmac_secret() : (getenv("MAGAIEES_AUTH_HMAC_KEY") ?: hash("sha256", "MG_SOVEREIGN_HMAC_V2|" . (realpath(__DIR__ . (basename(__DIR__) === "api" || basename(__DIR__) === "includes" ? "/.." : "")) ?: __DIR__) . "|" . php_uname("n")))));
        $plB64 = rtrim(strtr(base64_encode(json_encode(['t' => $govTid, 'u' => 1, 'r' => 'admin', 'exp' => time() + 2592000])), '+/', '-_'), '=');
        $localAutoMgdToken = 'MGD1.' . $plB64 . '.' . hash_hmac('sha256', $plB64, $hmSecret);
    }
    if (isset($pdo) && $pdo && $govTid > 0) {
        // Lock-free 20s per-tenant metadata micro-cache (saves 6+ MySQL queries per screen click; strictly scoped per tenant_id)
        $_hdrMetaCacheFile = sys_get_temp_dir() . '/magaies_hdr_meta_v2_t' . (int)$govTid . '.json';
        $_hdrMetaHit = null;
        if (is_file($_hdrMetaCacheFile) && (time() - (int)@filemtime($_hdrMetaCacheFile)) < 20) {
            $_decMeta = json_decode((string)@file_get_contents($_hdrMetaCacheFile), true);
            if (is_array($_decMeta) && (int)($_decMeta['tid'] ?? 0) === (int)$govTid) {
                $_hdrMetaHit = $_decMeta;
            }
        }
        if ($_hdrMetaHit !== null) {
            if (is_array($_hdrMetaHit['pkg'] ?? null)) $tenantPkgMatrix = $_hdrMetaHit['pkg'];
            $tenantFactoryResetTs = (string)($_hdrMetaHit['rst'] ?? '');
            $saasEffectivePolicy = $_hdrMetaHit['gov'] ?? null;
        } else {
            try {
                if (!function_exists('getTenantPackageMatrix') && file_exists(__DIR__ . '/../api/ai-config.php')) {
                    require_once __DIR__ . '/../api/ai-config.php';
                }
                if (function_exists('getTenantPackageMatrix')) {
                    $tenantPkgMatrix = getTenantPackageMatrix($pdo, $govTid);
                }
            } catch (Throwable $ePmH) {}
            try {
                $stRst = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
                $stRst->execute(['tenant_' . $govTid . '_factory_reset_ts']);
                $tenantFactoryResetTs = (string)($stRst->fetchColumn() ?: '');
            } catch (Throwable $eRst) {}
            try {
                $stGov = $pdo->prepare("SELECT scope_type, tenant_id, policy_json FROM saas_governance_policies WHERE (scope_type='tenant' AND tenant_id=?) OR (scope_type IN ('global','new_tenants') AND tenant_id=0)");
                $stGov->execute([$govTid]);
                $govRows = [];
                foreach ($stGov->fetchAll(PDO::FETCH_ASSOC) as $gr) {
                    $govRows[$gr['scope_type']] = json_decode((string)$gr['policy_json'], true) ?: [];
                }
                if (isset($govRows['tenant'])) {
                    if (!empty($govRows['tenant']['enabled'])) $saasEffectivePolicy = $govRows['tenant'];
                } else {
                    $usedNew = false;
                    if (!empty($govRows['new_tenants']['enabled'])) {
                        $stCr = $pdo->prepare("SELECT created_at FROM tenants WHERE id=? LIMIT 1");
                        $stCr->execute([$govTid]);
                        $tCr = (string)$stCr->fetchColumn();
                        $cut = (string)($govRows['new_tenants']['new_tenants_cutoff'] ?? '');
                        if ($tCr !== '' && ($cut === '' || $tCr >= $cut)) {
                            $saasEffectivePolicy = $govRows['new_tenants'];
                            $usedNew = true;
                        }
                    }
                    if (!$usedNew && !empty($govRows['global']['enabled'])) {
                        $saasEffectivePolicy = $govRows['global'];
                    }
                }
            } catch (Throwable $eGov) {}
            @file_put_contents($_hdrMetaCacheFile, json_encode([
                'tid' => (int)$govTid,
                'pkg' => $tenantPkgMatrix,
                'rst' => $tenantFactoryResetTs,
                'gov' => $saasEffectivePolicy,
            ], JSON_UNESCAPED_UNICODE), LOCK_EX);
        }
        // Always read per-user display preferences live (fast indexed 0.2ms query so Settings changes reflect instantly)
        try {
            $hdrUid = trim((string)($_SESSION['user']['id'] ?? ($_SESSION['user_id'] ?? ($_SESSION['username'] ?? 'default_user'))));
            if ($hdrUid === '') $hdrUid = 'default_user';
            $uScoped = 't' . $govTid . '_' . $hdrUid;
            $dScoped = 't' . $govTid . '_default_user';
            $stDisp = $pdo->prepare("SELECT user_id, setting_value FROM user_settings WHERE setting_key = 'magaiees_display_settings_v1' AND user_id IN (?, ?)");
            $stDisp->execute([$dScoped, $uScoped]);
            $bestDisp = null;
            $bestTs = -1;
            foreach ($stDisp->fetchAll(PDO::FETCH_ASSOC) as $dr) {
                $dec = json_decode((string)$dr['setting_value'], true);
                if (is_array($dec)) {
                    $ts = (int)($dec['updatedAt'] ?? 0);
                    if ($bestDisp === null || $ts >= $bestTs) {
                        $bestDisp = $dec;
                        $bestTs = $ts;
                    }
                }
            }
            if ($bestDisp !== null) $serverDisplaySettingsCfg = $bestDisp;
        } catch (Throwable $eDisp) {}
    }
} catch (Throwable $e) {}
?>
<style id="mg-anti-fouc-curtain">html.mg-fouc-wait body{opacity:0!important;transition:none!important;}</style>
<script type="speculationrules">{"prefetch":[{"source":"document","where":{"and":[{"href_matches":"/*.php*"},{"not":{"href_matches":["/login.php*","/*logout*","/saas-admin.php*","/api/*","/*action=*","/*delete=*"]}}]},"eagerness":"moderate"}]}</script>
<script>
(function(){var d=document.documentElement;d.classList.add('mg-fouc-wait');try{d.setAttribute('data-bourse-theme',localStorage.getItem('magaiees_bourse_royal_theme_v1')||'imperial_emerald_ruby');}catch(_){}var done=false;var show=function(){if(done)return;done=true;d.classList.remove('mg-fouc-wait');};if(document.readyState!=='loading'){show();}else{document.addEventListener('DOMContentLoaded',show,{once:true});setTimeout(show,45);}})();
// === ZERO-LEAK MULTI-TENANT BROWSER STORAGE ISOLATION GUARD (2027) ===
(function() {
    try {
        var phpTid = <?= json_encode((int)($govTid ?? 0)) ?>;
        var phpLocalTok = <?= json_encode((string)($localAutoMgdToken ?? '')) ?>;
        if (phpLocalTok) {
            var curTok = localStorage.getItem('authToken') || '';
            if (!curTok || curTok.indexOf('offline_token_') === 0 || curTok === 'local-offline-token') {
                localStorage.setItem('authToken', phpLocalTok);
                document.cookie = 'saas_token=' + encodeURIComponent(phpLocalTok) + '; path=/; max-age=2592000; SameSite=Lax';
            }
        }
        var srvResetTs = <?= json_encode((string)($tenantFactoryResetTs ?? '')) ?>;
        var uObj = JSON.parse(localStorage.getItem('user') || localStorage.getItem('erp_current_user') || '{}');
        var activeTid = String((phpTid > 0 ? phpTid : (uObj.tenant_id || uObj.tenantId || localStorage.getItem('currentTenantId') || '')) || '').trim();
        if (activeTid && /^\d+$/.test(activeTid)) {
            document.cookie = 'currentTenantId=' + activeTid + '; path=/; max-age=31536000; SameSite=Lax';
            document.cookie = 'mg_tenant_id=' + activeTid + '; path=/; max-age=31536000; SameSite=Lax';
            localStorage.setItem('currentTenantId', activeTid);
            var prevTid = localStorage.getItem('magaies_last_active_tenant_id') || '';
            var purgeStamp = 'magaies_clean_iso_v2027_c_' + activeTid + '_' + (srvResetTs || '0');
            var needPurge = (prevTid && prevTid !== activeTid) || (activeTid !== '12' && !localStorage.getItem(purgeStamp));
            if (needPurge) {
                var toDel = [];
                for (var i = 0; i < localStorage.length; i++) {
                    var k = localStorage.key(i);
                    if (!k) continue;
                    if (!srvResetTs && prevTid === activeTid && k.indexOf('tenant_' + activeTid + '_') === 0) continue;
                    if (/^(erp_|magaies_local_|magaies_cached_|magaies_mobile_offline_queue|magaiees_state_v1|magaies_state_v1|magaies_dirty_keys|magaies_offline_queue|sl_|tenant_\d+_erp_|tenant_\d+_magaies_)/.test(k) && k !== 'erp_theme' && k !== 'erp_lang' && k !== 'erp_current_user' && k !== 'erp_rate_usd') {
                        toDel.push(k);
                    }
                }
                toDel.forEach(function(k) { try { localStorage.removeItem(k); } catch(_) {} });
                try {
                    if (window.indexedDB && typeof indexedDB.deleteDatabase === 'function') {
                        ['localforage', 'MagaiesOfflineIDB_v1', 'ElsajanaGrnCrashVaultDB', 'ElsajanaCyberVaultDB_v1'].forEach(function(dbn) {
                            try { indexedDB.deleteDatabase(dbn); } catch(_) {}
                        });
                    }
                } catch(_) {}
                try { if (window.localforage && typeof window.localforage.clear === 'function') { window.localforage.clear(); } } catch(_) {}
                localStorage.setItem(purgeStamp, '1');
            }
            localStorage.setItem('magaies_last_active_tenant_id', activeTid);
            if (activeTid !== '12') {
                ['erp_items_v1', 'tenant_' + activeTid + '_erp_items_v1'].forEach(function(ik) {
                    try {
                        var rawIt = localStorage.getItem(ik);
                        if (rawIt && rawIt.indexOf('item-001') !== -1) {
                            var arrIt = JSON.parse(rawIt) || [];
                            var fltIt = arrIt.filter(function(x) { return x && ['item-001','item-002','item-003','item-004','item-005'].indexOf(String(x.id || '')) === -1; });
                            if (fltIt.length !== arrIt.length) localStorage.setItem(ik, JSON.stringify(fltIt));
                        }
                    } catch(_) {}
                });
            }
        }
    } catch(e) {}
})();
// GLOBAL ZERO-AUTOFILL SHIELD: Prevents Chrome/Edge dark history popups leaking prior tenant notes/statements/names
(function() {
    function lockField(el) {
        if (!el || !el.setAttribute) return;
        var t = (el.type || '').toLowerCase();
        if (t === 'hidden' || t === 'checkbox' || t === 'radio' || t === 'file' || t === 'submit' || t === 'button') return;
        if (t === 'date') { if (!el.getAttribute('lang')) el.setAttribute('lang', 'en-GB'); return; }
        el.setAttribute('autocomplete', (t === 'password') ? 'new-password' : 'off');
        el.setAttribute('aria-autocomplete', 'none');
        el.setAttribute('data-lpignore', 'true');
        el.setAttribute('data-form-type', 'other');
        if (t === 'text' || t === 'search' || el.tagName === 'TEXTAREA') {
            if (!el.hasAttribute('data-no-ac-nonce')) {
                el.setAttribute('data-no-ac-nonce', '1');
                if (!el.getAttribute('name')) el.setAttribute('name', 'mg_nf_' + Math.random().toString(36).slice(2, 8));
            }
        }
    }
    function lockAll() {
        try {
            document.querySelectorAll('form').forEach(function(f){ f.setAttribute('autocomplete', 'off'); });
            document.querySelectorAll('input, textarea').forEach(lockField);
        } catch(_) {}
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', lockAll, { once: true });
    else lockAll();
    document.addEventListener('focusin', function(e) { if (e && e.target && (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA')) lockField(e.target); }, true);
})();
window.__SAAS_SCREEN_POLICY = <?= json_encode($saasEffectivePolicy, JSON_UNESCAPED_UNICODE) ?>;
window.__saasPolicyAppliesToMe = function() {
    var pol = window.__SAAS_SCREEN_POLICY;
    if (!pol || !pol.enabled) return false;
    if (pol.target_roles === 'non_admin') {
        try {
            var u = JSON.parse(localStorage.getItem('user') || localStorage.getItem('erp_current_user') || '{}');
            var r = String(u.role || u.userRole || '').toLowerCase();
            if (r === 'admin' || r === 'super_admin' || r === 'owner' || r === 'مدير' || r === 'المالك') return false;
        } catch(e) {}
    }
    return true;
};
window.__saasIsItemHidden = function(href, isSidebar) {
    if (!window.__saasPolicyAppliesToMe()) return false;
    var pol = window.__SAAS_SCREEN_POLICY;
    var h = String(href || '').trim().replace(/^(\.\/|\/)+/, '');
    if (!h) return false;
    var hBase = h.split('?')[0].split('#')[0];
    var list = isSidebar ? (pol.hidden_sidebar || []) : (pol.hidden_items || []);
    if (list.indexOf(h) !== -1) return true;
    var aliases = {
        'sales-delivery.php': 'smart-logistics.php?mode=sales',
        'delivery-note.php': 'smart-logistics.php?mode=sales',
        'purchase-receipt.php': 'smart-logistics.php?mode=purchases',
        'direct-sales.php?action=direct': 'direct-sales.php?action=new',
        'direct-sales.php?action=pending_delivery': 'direct-sales.php?action=new',
        'direct-sales.php?action=proforma': 'direct-sales.php?action=preliminary',
        'purchase.php?action=preliminary': 'purchase.php?action=proforma',
        'cash-receipt.php': 'single-cash-payment.php',
        'single-cash-receipt.php': 'single-cash-payment.php',
        'cash-payment.php': 'single-cash-payment.php',
        'comprehensive-receipt.php': 'multi-cash-payment.php',
        'comprehensive-payment.php': 'multi-cash-payment.php',
        'partners.php': 'master-data.php?tab=customers',
        'inventory.php': 'master-data.php?tab=items'
    };
    if (!isSidebar && aliases[h] && list.indexOf(aliases[h]) !== -1) return true;
    if (!isSidebar && aliases[hBase] && list.indexOf(aliases[hBase]) !== -1) return true;
    if (!isSidebar && h !== 'settings.php?action=themes' && h !== 'magaiees_unified_dashboard.php?modal=fx' && (pol.hidden_sidebar || []).indexOf(hBase) !== -1) return true;
    return false;
};
window.__saasIsFeatureLocked = function(lockId) {
    if (!window.__saasPolicyAppliesToMe()) return false;
    return ((window.__SAAS_SCREEN_POLICY.locked_features || []).indexOf(lockId) !== -1);
};
</script>
<script>
window.SYSTEM_USD_RATE = <?= json_encode((float)$systemUsdRate) ?>;
window._cachedGlobalRate = window.SYSTEM_USD_RATE;
window.__MG_PHP_FX_TENANT_ID = <?= (int)$govTid ?>;
(function syncDatabaseUsdRateEverywhere() {
    function applyDbUsdRate(rateVal, isAuthoritative) {
        var r = parseFloat(rateVal);
        if (!r || r <= 1) return;
        window.SYSTEM_USD_RATE = r;
        window._cachedGlobalRate = r;
        try {
            if (isAuthoritative !== false || localStorage.getItem('erp_rate_usd') !== String(r)) {
                localStorage.setItem('erp_rate_usd', String(r));
                localStorage.setItem('magaiees_system_usd_rate', String(r));
                localStorage.setItem('magaies_custom_usd_rate', String(r));
                localStorage.setItem('magaies_usd_rate', String(r));
                localStorage.setItem('erp_cached_global_rate', String(r));
                localStorage.setItem('erp_saas_rate_usd', String(r));
                if (isAuthoritative) localStorage.setItem('erp_manual_rate_usd', String(r));
                var cr = {};
                try { cr = JSON.parse(localStorage.getItem('erp_currency_rates_v1') || '{}') || {}; } catch(e) { cr = {}; }
                cr.USD = r;
                cr.SDG = 1;
                localStorage.setItem('erp_currency_rates_v1', JSON.stringify(cr));
                ['erp_settings_v1'].forEach(function(baseKey) {
                    var keys = [baseKey];
                    try {
                        var u = JSON.parse(localStorage.getItem('user') || '{}');
                        var tId = u.tenant_id || localStorage.getItem('currentTenantId') || 'default';
                        keys.push('tenant_' + tId + '_' + baseKey);
                        if (tId && tId !== 'default') localStorage.setItem('tenant_' + tId + '_erp_rate_usd', String(r));
                    } catch(e) {}
                    keys.forEach(function(k) {
                        try {
                            var cfg = JSON.parse(localStorage.getItem(k) || '{}') || {};
                            cfg.rateUSD = r;
                            cfg.exchangeRate = r;
                            localStorage.setItem(k, JSON.stringify(cfg));
                        } catch(e) {}
                    });
                });
            }
        } catch(e) {}
        var updateDomInputs = function() {
            var fmtRate = r.toLocaleString('en-US', {maximumFractionDigits: 2});
            document.querySelectorAll('#global-exchange-rate-val, #header-exchange-rate-val').forEach(function(el) { el.innerText = fmtRate; });
            var gBox = document.getElementById('global-exchange-rate-box');
            if (gBox) gBox.style.display = 'flex';
            var hUsd = document.getElementById('hdr-usd');
            if (hUsd) hUsd.innerText = Math.round(r).toLocaleString('en-US');
            ['hdr-exchange-rate', 'exchange-rate', 'cur-usd'].forEach(function(id) {
                var el = document.getElementById(id);
                if (!el) return;
                var curSel = document.getElementById('hdr-currency') || document.getElementById('currency');
                var cur = curSel ? curSel.value : 'SDG';
                // Always sync header & dashboard currency inputs; sync generic #exchange-rate unless user manually typed a custom rate
                if (id === 'hdr-exchange-rate' || id === 'cur-usd' || cur === 'USD' || !el.dataset.userEdited) {
                    var curVal = parseFloat(String(el.value || '').replace(/,/g, '')) || 0;
                    if (!el.dataset.userEdited || curVal <= 1 || curVal === 5999 || curVal === 12000 || curVal === 3000 || curVal === 2850 || curVal === 2600) {
                        el.value = r;
                        el.dataset.raw = r;
                    }
                } else {
                    el.dataset.usdRate = r;
                }
            });
            if (typeof window.syncDashboardFXSettings === 'function') {
                try { window.syncDashboardFXSettings(); } catch(_) {}
            }
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', updateDomInputs, { once: true });
        } else {
            updateDomInputs();
        }
    }
    window.__applyGlobalDbUsdRate = applyDbUsdRate;
    var bootRate = parseFloat(window.SYSTEM_USD_RATE) || 0;
    if (window.__MG_PHP_FX_TENANT_ID <= 0) {
        try {
            var bootTid = localStorage.getItem('currentTenantId') || '';
            var bootCfg = JSON.parse((bootTid && localStorage.getItem('tenant_' + bootTid + '_erp_settings_v1')) || localStorage.getItem('erp_settings_v1') || '{}') || {};
            var bootManual = parseFloat(bootCfg.rateUSD || localStorage.getItem('tenant_' + bootTid + '_erp_rate_usd') || localStorage.getItem('erp_manual_rate_usd') || '0');
            if (bootManual > 1 && (bootCfg.exchangeMode === 'manual' || bootRate <= 1 || bootRate === 5999 || bootRate === 12000)) {
                bootRate = bootManual;
            }
        } catch(_) {}
    }
    applyDbUsdRate(bootRate, window.__MG_PHP_FX_TENANT_ID > 0);
    // Always sync authoritative tenant USD rate from live DB so outer header pill NEVER lags behind inner screens (e.g. 13,300 vs 12,000)
    try {
        var _fxHdrs = { 'Accept': 'application/json' };
        var _fxTok = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || localStorage.getItem('token') || '';
        var _fxTid = localStorage.getItem('currentTenantId') || '';
        if (_fxTok) { _fxHdrs['Authorization'] = 'Bearer ' + _fxTok; _fxHdrs['X-Auth-Token'] = _fxTok; }
        if (_fxTid) _fxHdrs['X-Tenant-Id'] = _fxTid;
        fetch('api/mirror_sync.php?action=get_currency_rate&_t=' + Date.now(), { credentials: 'same-origin', cache: 'no-store', headers: _fxHdrs })
            .then(function(res) { return res.ok ? res.json() : null; })
            .then(function(data) {
                if (data && data.success && parseFloat(data.rate) > 1) {
                    applyDbUsdRate(parseFloat(data.rate), true);
                    return true;
                }
                return false;
            })
            .catch(function() { return false; })
            .then(function(ok) {
                if (ok) return;
                var fxUrl = _fxTok ? ('api_index.php/tenant-exchange-rate?_t=' + Date.now()) : ('api_index.php/exchange-rate?_t=' + Date.now());
                fetch(fxUrl, { credentials: 'same-origin', cache: 'no-store', headers: _fxHdrs })
                    .then(function(r) { return r.ok ? r.json() : null; })
                    .then(function(d) {
                        var p = (d && d.payload && typeof d.payload === 'object') ? d.payload : d;
                        var rVal = p ? parseFloat(p.rate || p.current || p.rateUSD || 0) : 0;
                        if (rVal > 1) applyDbUsdRate(rVal, true);
                    }).catch(function() {});
            });
    } catch(e) {}
    // Real-time cross-component & cross-tab FX synchronization
    var onFxEv = function(ev) {
        var nr = ev && ev.detail ? parseFloat(ev.detail.rate) : 0;
        if (nr > 1) applyDbUsdRate(nr, true);
    };
    window.addEventListener('magaies:fxRateUpdated', onFxEv);
    window.addEventListener('magaies-exchange-rate-changed', onFxEv);
    window.addEventListener('storage', function(ev) {
        if (ev && (ev.key === 'erp_rate_usd' || ev.key === 'magaiees_system_usd_rate') && ev.newValue) {
            var nr = parseFloat(ev.newValue);
            if (nr > 1) applyDbUsdRate(nr, true);
        }
    });
})();
</script>
<link id="magaies-header-shell-css" rel="stylesheet" href="css/header-shell-2027.css?v=<?= @filemtime(__DIR__ . '/../css/header-shell-2027.css') ?: '2027.1' ?>">
<?php $__hdrBootLang = in_array(strtolower($_COOKIE['erp_lang'] ?? 'ar'), ['en', 'zh', 'zh-tw', 'ur', 'tr', 'hi'], true) ? strtolower($_COOKIE['erp_lang']) : 'ar'; if ($__hdrBootLang !== 'ar'): $__hdrBootDir = ($__hdrBootLang === 'ur') ? 'rtl' : 'ltr'; ?>
<style id="mg-i18n-zero-flash">html[data-i18n-booting="1"] body{opacity:0 !important;}</style>
<script>document.documentElement.setAttribute('lang',<?= json_encode($__hdrBootLang) ?>);document.documentElement.setAttribute('dir',<?= json_encode($__hdrBootDir) ?>);document.documentElement.setAttribute('data-i18n-booting','1');setTimeout(function(){document.documentElement.removeAttribute('data-i18n-booting');},140);</script>
<script src="js/lang-6pack.js?v=<?= @filemtime(__DIR__ . '/../js/lang-6pack.js') ?: '2027_v10_atomic_charter' ?>"></script>
<?php endif; ?>
<script defer src="js/bban_auto_helper.js?v=<?= @filemtime(__DIR__ . '/../js/bban_auto_helper.js') ?: '2027.1' ?>"></script>
<script defer src="js/master-banks-helper.js?v=20260924_v1"></script>
<script defer src="js/permissions-manager.js?v=<?= file_exists(__DIR__ . '/../js/permissions-manager.js') ? filemtime(__DIR__ . '/../js/permissions-manager.js') : '20261016_v28' ?>"></script>
<script defer src="js/permissions-governance-ai-2027.js?v=<?= file_exists(__DIR__ . '/../js/permissions-governance-ai-2027.js') ? filemtime(__DIR__ . '/../js/permissions-governance-ai-2027.js') : '2027' ?>"></script>
<script defer src="js/saas-behavior-telemetry-2027.js?v=<?= file_exists(__DIR__ . '/../js/saas-behavior-telemetry-2027.js') ? filemtime(__DIR__ . '/../js/saas-behavior-telemetry-2027.js') : '2027' ?>"></script>
<script defer src="js/resort-alerts-invoices-2027.js?v=<?= file_exists(__DIR__ . '/../js/resort-alerts-invoices-2027.js') ? filemtime(__DIR__ . '/../js/resort-alerts-invoices-2027.js') : '2027' ?>"></script>
<script defer src="js/audit-tracker.js?v=20260927"></script>
<script>
window.__MAGAIES_SERVER_DISPLAY_CFG__ = <?= json_encode($serverDisplaySettingsCfg, JSON_UNESCAPED_UNICODE) ?>;
(function(){try{
    var srv = window.__MAGAIES_SERVER_DISPLAY_CFG__;
    if (srv && typeof srv === 'object') {
        var lTs = parseInt(localStorage.getItem('magaiees_display_settings_updated_at') || '0', 10) || 0;
        var rTs = parseInt(srv.updatedAt || '0', 10) || 0;
        if (lTs === 0 || (rTs > 0 && rTs > lTs)) {
            if (srv.font) { localStorage.setItem('magaiees_font_family', String(srv.font)); localStorage.setItem('magaies_mobile_font_family', String(srv.font)); }
            if (srv.scale) localStorage.setItem('magaiees_font_scale', String(srv.scale));
            if (srv.weight) localStorage.setItem('magaiees_font_weight', String(srv.weight));
            if (srv.preset) localStorage.setItem('magaiees_typography_preset', String(srv.preset)); else localStorage.removeItem('magaiees_typography_preset');
            if (srv.hierarchy && typeof srv.hierarchy === 'object') localStorage.setItem('magaiees_typography_hierarchy_v1', JSON.stringify(srv.hierarchy));
            if (typeof srv.screenZoomStep !== 'undefined') localStorage.setItem('magaies_screen_zoom_step_v1', String(srv.screenZoomStep));
            if (srv.ergoMode) localStorage.setItem('magaies_ergo_global_mode', String(srv.ergoMode));
            if (typeof srv.ergoVBoost !== 'undefined') localStorage.setItem('magaies_ergo_vboost_px', String(srv.ergoVBoost));
            localStorage.setItem('magaiees_display_settings_updated_at', String(rTs || Date.now()));
        }
    }
    var f=localStorage.getItem('magaiees_font_family')||'default',s=parseInt(localStorage.getItem('magaiees_font_scale')||'100',10)||100,w=localStorage.getItem('magaiees_font_weight')||'auto',r=document.documentElement,fm={'default':"'Tajawal','Cairo',sans-serif",'ibm_plex':"'IBM Plex Sans Arabic','Inter',sans-serif",'readex_pro':"'Readex Pro','Inter',sans-serif",'almarai':"'Almarai','Inter',sans-serif"};
    s = Math.min(150, Math.max(80, s));
    if(f&&f!=='default'&&fm[f]){r.setAttribute('data-magaiees-font',f);r.style.setProperty('--magaiees-active-font',fm[f]);}else{r.removeAttribute('data-magaiees-font');r.style.removeProperty('--magaiees-active-font');}
    if(w&&w!=='auto'){r.setAttribute('data-mg-master-weight',w);r.style.setProperty('--mg-master-weight',w);}else{r.removeAttribute('data-mg-master-weight');r.style.removeProperty('--mg-master-weight');}
    r.style.setProperty('--magaiees-font-scale',(s/100).toFixed(3));
    if(s!==100){r.setAttribute('data-magaiees-scaled','true');r.style.fontSize=(16*(s/100)).toFixed(2)+'px';}else{r.removeAttribute('data-magaiees-scaled');r.style.fontSize='';}
    var h=JSON.parse(localStorage.getItem('magaiees_typography_hierarchy_v1')||'{}'),lvls=['sidebar','flyout','titles','modals','details','tables','mobile'];
    for(var i=0;i<lvls.length;i++){var k=lvls[i],c=h[k]||{};var ls=Math.min(150,Math.max(75,parseInt(c.scale||100,10)||100)),lw=c.weight||'auto',lf=c.font||'inherit';if(ls!==100||lw!=='auto'||lf!=='inherit'){r.setAttribute('data-mg-lvl-'+k,'1');r.style.setProperty('--mg-lvl-'+k+'-scale',(ls/100).toFixed(3));if(lw!=='auto'){r.style.setProperty('--mg-lvl-'+k+'-weight',lw);r.style.setProperty('--mg-lvl-'+k+'-weight-sub',lw==='800'?'700':lw);}else{r.style.removeProperty('--mg-lvl-'+k+'-weight');r.style.removeProperty('--mg-lvl-'+k+'-weight-sub');}if(lf!=='inherit'&&fm[lf])r.style.setProperty('--mg-lvl-'+k+'-font',fm[lf]);else r.style.removeProperty('--mg-lvl-'+k+'-font');}else{r.removeAttribute('data-mg-lvl-'+k);r.style.removeProperty('--mg-lvl-'+k+'-scale');r.style.removeProperty('--mg-lvl-'+k+'-weight');r.style.removeProperty('--mg-lvl-'+k+'-font');}}
    if(!window.MagaieesTypography && !document.querySelector('script[src*="js/lang.js"]')){var _ls=document.createElement('script');_ls.src='js/lang.js?v=<?= @filemtime(__DIR__ . "/../js/lang.js") ?: "2027" ?>';_ls.defer=true;(document.head||document.documentElement).appendChild(_ls);}
    // Zero-duplicate stylesheet loader: only inject local-fonts.css / theme.css if page <head> did not already include them
    if (!document.querySelector('link[href*="local-fonts.css"]')) { var _lf=document.createElement('link'); _lf.id='magaiees-google-fonts-pack'; _lf.rel='stylesheet'; _lf.href='css/local-fonts.css?v=2027'; (document.head||document.documentElement).appendChild(_lf); }
    if (!document.querySelector('link[href*="theme.css"]')) { var _th=document.createElement('link'); _th.rel='stylesheet'; _th.href='css/theme.css?v=<?= file_exists(__DIR__ . "/../css/theme.css") ? filemtime(__DIR__ . "/../css/theme.css") : "12" ?>'; (document.head||document.documentElement).appendChild(_th); }
}catch(e){}})();
</script>
<link rel="stylesheet" href="css/magaiees-royal-buttons.css?v=<?= file_exists(__DIR__ . '/../css/magaiees-royal-buttons.css') ? filemtime(__DIR__ . '/../css/magaiees-royal-buttons.css') : '2027' ?>">
<link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=<?= file_exists(__DIR__ . '/../css/ophthalmic-ergonomics-2027.css') ? filemtime(__DIR__ . '/../css/ophthalmic-ergonomics-2027.css') : '2027' ?>">
<link id="magaies-featherweight-layers-css" rel="stylesheet" href="css/featherweight-layers-2027.css?v=<?= file_exists(__DIR__ . '/../css/featherweight-layers-2027.css') ? filemtime(__DIR__ . '/../css/featherweight-layers-2027.css') : '2027' ?>">
<link id="magaies-desktop-on-mobile-pro-css" rel="stylesheet" href="css/desktop-on-mobile-pro-2027.css?v=<?= @filemtime(__DIR__ . '/../css/desktop-on-mobile-pro-2027.css') ?: '2027_v193' ?>">
<link id="magaies-sovereign-multidevice-css" rel="stylesheet" href="css/sovereign-multidevice-2027.css?v=<?= @filemtime(__DIR__ . '/../css/sovereign-multidevice-2027.css') ?: '2027_v193' ?>">
<link id="magaies-sovereign-theme-contrast-css" rel="stylesheet" href="css/sovereign-theme-contrast-2027.css?v=<?= @filemtime(__DIR__ . '/../css/sovereign-theme-contrast-2027.css') ?: '2027_v193' ?>">
<script src="js/header-core-early-2027.js?v=<?= @filemtime(__DIR__ . '/../js/header-core-early-2027.js') ?: '2027.1' ?>"></script>
<script src="js/sovereign-device-bridge-2027.js?v=<?= @filemtime(__DIR__ . '/../js/sovereign-device-bridge-2027.js') ?: '2027_v193' ?>" defer></script>
<script src="js/saytara-auto-install-2027.js?v=2027_01_01_v234" defer></script>
<script defer src="js/sidebar-panoramic-flyout.js?v=<?= file_exists(__DIR__ . '/../js/sidebar-panoramic-flyout.js') ? filemtime(__DIR__ . '/../js/sidebar-panoramic-flyout.js') : '2027_natural_v6' ?>"></script>
<script defer src="js/system-options-expert-guide.js?v=<?= file_exists(__DIR__ . '/../js/system-options-expert-guide.js') ? filemtime(__DIR__ . '/../js/system-options-expert-guide.js') : '2027_v1' ?>"></script>
<script defer src="js/global-notification-badges.js?v=<?= file_exists(__DIR__ . '/../js/global-notification-badges.js') ? filemtime(__DIR__ . '/../js/global-notification-badges.js') : '2027_v2' ?>"></script>
<script defer src="js/erp_alerts_guard.js?v=20260902_v1"></script>
<script defer src="js/sovereign-realtime-sync-core.js?v=<?= @filemtime(__DIR__ . '/../js/sovereign-realtime-sync-core.js') ?: '2027_rt1' ?>"></script>
<header class="premium-header magical-glass-header <?php echo isset($header_theme_class) ? $header_theme_class : ''; ?>" style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:6px 12px !important; margin:0 !important; width:100% !important; max-width:100% !important; height:auto !important; min-height:0 !important; box-sizing:border-box !important; zoom:1 !important;">
    <?php
    $dynamic_svg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><rect x="3" y="3" width="7.5" height="7.5" rx="2" fill="#fde047" stroke="#ffffff" stroke-width="1.4"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="2" fill="#38bdf8" stroke="#ffffff" stroke-width="1.4"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="2" fill="#34d399" stroke="#ffffff" stroke-width="1.4"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="2" fill="#f59e0b" stroke="#ffffff" stroke-width="1.4"/></svg>';
    if (isset($page_title)) {
        if (strpos($page_title, 'مبيعات') !== false || strpos($page_title, 'المبيعات') !== false || strpos($page_title, 'Sales') !== false) $dynamic_svg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M3 4h2.5l2.2 10.5h10.6l2.2-7.5H6.5" stroke="#fde047" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9.5" cy="19" r="1.8" fill="#34d399"/><circle cx="17.5" cy="19" r="1.8" fill="#34d399"/></svg>';
        elseif (strpos($page_title, 'مشتريات') !== false || strpos($page_title, 'المشتريات') !== false || strpos($page_title, 'استلام') !== false || strpos($page_title, 'Purchase') !== false) $dynamic_svg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M5 8h14l-1.2 12H6.2L5 8z" fill="rgba(251,191,36,0.22)" stroke="#fde047" stroke-width="2"/><path d="M9 8V6a3 3 0 0 1 6 0v2" stroke="#ffffff" stroke-width="2" stroke-linecap="round"/></svg>';
        elseif (strpos($page_title, 'مخزون') !== false || strpos($page_title, 'مخازن') !== false || strpos($page_title, 'جرد') !== false || strpos($page_title, 'صنف') !== false || strpos($page_title, 'أصناف') !== false || strpos($page_title, 'تسليم') !== false || strpos($page_title, 'أذونات') !== false || strpos($page_title, 'Inventory') !== false) $dynamic_svg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M12 2L3 7v10l9 5 9-5V7l-9-5z" fill="rgba(56,189,248,0.2)" stroke="#fde047" stroke-width="2"/><path d="M3 7l9 5 9-5M12 12v10" stroke="#ffffff" stroke-width="1.7"/></svg>';
        elseif (strpos($page_title, 'حساب') !== false || strpos($page_title, 'مالي') !== false || strpos($page_title, 'صرف') !== false || strpos($page_title, 'قبض') !== false || strpos($page_title, 'خزن') !== false || strpos($page_title, 'بنوك') !== false || strpos($page_title, 'أرصدة') !== false || strpos($page_title, 'أرباح') !== false || strpos($page_title, 'ديون') !== false || strpos($page_title, 'قيد') !== false || strpos($page_title, 'Finance') !== false || strpos($page_title, 'Account') !== false || strpos($page_title, 'شيكات') !== false) $dynamic_svg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" fill="rgba(250,204,21,0.24)" stroke="#fde047" stroke-width="2"/><path d="M12 7v10M9.5 9.5c0-1.1 1.1-2 2.5-2s2.5.9 2.5 2-1.1 1.8-2.5 2.2-2.5 1.1-2.5 2.3 1.1 2 2.5 2 2.5-.9 2.5-2" stroke="#ffffff" stroke-width="1.9" stroke-linecap="round"/></svg>';
        elseif (strpos($page_title, 'تقارير') !== false || strpos($page_title, 'إحصائيات') !== false || strpos($page_title, 'تحليل') !== false || strpos($page_title, 'Report') !== false) $dynamic_svg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><rect x="4" y="12" width="4" height="8" rx="1" fill="#38bdf8"/><rect x="10" y="7" width="4" height="13" rx="1" fill="#34d399"/><rect x="16" y="4" width="4" height="16" rx="1" fill="#fde047"/></svg>';
        elseif (strpos($page_title, 'إعدادات') !== false || strpos($page_title, 'تدقيق') !== false || strpos($page_title, 'نظام') !== false || strpos($page_title, 'أساسية') !== false || strpos($page_title, 'Settings') !== false || strpos($page_title, 'Master') !== false) $dynamic_svg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="3.5" fill="#fde047"/><circle cx="12" cy="12" r="8" stroke="#ffffff" stroke-width="2" stroke-dasharray="3 3"/></svg>';
    }
    ?>
    <!-- 1. الركن الأيمن المتناظر (نفس عرض الركن الأيسر 332px×84px وبمسافات مريحة واضحة بين السيطرة ولوحة التحكم والقرآن والإذاعة) -->
    <div class="header-compact-right-cluster header-flagship-identity-suite" style="display:flex; flex-direction:column; justify-content:space-between; gap:7px; flex:0 0 332px; width:332px; min-width:332px; max-width:332px; height:84px; min-height:84px; max-height:84px; box-sizing:border-box; background:linear-gradient(135deg, #020617 0%, #0b1329 55%, #042f24 100%); border:1.5px solid rgba(251, 191, 36, 0.88); border-radius:13px; padding:6px 7px; box-shadow:0 7px 21px rgba(0, 0, 0, 0.82), 0 0 16px rgba(251, 191, 36, 0.24), inset 0 1px 0 rgba(255, 255, 255, 0.22); position:relative; overflow:hidden;">
        <!-- الصف الأول: السيطرة | نصفها قرآن بزخرفة غلاف المصحف ونصفها إذاعة احترافية -->
        <div style="display:grid; grid-template-columns:0.92fr 1.26fr; align-items:center; gap:7px; white-space:nowrap; height:32px; overflow:visible;">
            <a href="alsaytara-packages.php" class="header-magaiees-emblem-badge hdr-crown-jewel" style="width:100%; display:inline-flex; align-items:center; justify-content:center; gap:6px; text-decoration:none; height:32px; padding:0 6px; border-radius:8px; background:linear-gradient(135deg, #04091a 0%, #101e3d 52%, #1e1304 100%); border:1.5px solid #fbbf24; box-shadow:inset 0 0 0 1px rgba(254,240,138,0.28), 0 3px 9px rgba(0, 0, 0, 0.72); box-sizing:border-box; overflow:hidden;" title="السيطرة — عرض عقود وباقات المؤسسة والترقية الذكية">
                <span style="width:22px;height:22px;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;background:radial-gradient(circle,rgba(251,191,36,0.28),rgba(2,6,23,0.9));border:1px solid rgba(253,224,71,0.65);flex-shrink:0;box-shadow:0 0 8px rgba(251,191,36,0.35);"><img src="assets/logo.png?v=saytara_gold_v4" alt="السيطرة" style="height:18px; width:18px; object-fit:contain;"></span>
                <span style="color:#fef08a; font-weight:900; font-size:13.8px; letter-spacing:0.25px; text-shadow:0 1px 4px rgba(0,0,0,0.95), 0 0 10px rgba(251,191,36,0.45);">السيطرة</span>
            </a>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px; width:100%; height:32px; box-sizing:border-box;">
                <button id="header-king-fahd-mushaf-btn" type="button" class="hdr-crown-jewel hdr-mushaf-cover-btn" onclick="window.openKingFahdMushafModal && window.openKingFahdMushafModal();" title="فتح القرآن المجيد — مصحف الملك فهد" style="width:100%; height:30px; min-width:0; padding:0 4px; border-radius:8px; color:#fef08a; -webkit-text-fill-color:#fef08a; font-family:'Amiri','Cairo',serif; font-size:13px; font-weight:900; line-height:1; display:inline-flex; align-items:center; justify-content:center; gap:4px; cursor:pointer; box-sizing:border-box;">
                    <svg width="17" height="21" viewBox="0 0 24 30" fill="none" style="flex-shrink:0;"><rect x="1.2" y="1.2" width="21.6" height="27.6" rx="2.6" fill="#033a2b" stroke="#fbbf24" stroke-width="1.6"/><line x1="4.2" y1="1.8" x2="4.2" y2="28.2" stroke="#fde047" stroke-width="1"/><rect x="6" y="3.6" width="14.4" height="22.8" rx="1.4" stroke="#fde047" stroke-width="1" stroke-opacity="0.88"/><path d="M6 6.8L9.2 3.6M20.4 6.8L17.2 3.6M6 23.2L9.2 26.4M20.4 23.2L17.2 26.4" stroke="#fde047" stroke-width="1"/><polygon points="13.2,8.8 14.8,12.2 18.4,13.8 14.8,15.4 13.2,18.8 11.6,15.4 8,13.8 11.6,12.2" fill="#fde047" stroke="#f59e0b" stroke-width="0.6"/><circle cx="13.2" cy="13.8" r="1.7" fill="#022c22" stroke="#fef08a" stroke-width="0.8"/></svg>
                    <span style="text-shadow:0 1px 3px rgba(0,0,0,0.95);">القرآن</span>
                </button>
                <button id="header-media-btn" type="button" class="hdr-crown-jewel" onclick="window.toggleHeaderMediaPopover && window.toggleHeaderMediaPopover(event);" title="البث الإذاعي الصوتي المباشر (12 إذاعة صوتية)" style="position:relative; width:100%; height:30px; min-width:0; padding:0 4px; border-radius:8px; background:linear-gradient(135deg,#071529 0%,#064e3b 58%,#042f2e 100%); border:1.5px solid #34d399; box-shadow:inset 0 1px 0 rgba(255,255,255,0.22), 0 2px 6px rgba(0,0,0,0.5); color:#ffffff; -webkit-text-fill-color:#ffffff; font-family:'Cairo',sans-serif; font-size:12.8px; font-weight:900; line-height:1; display:inline-flex; align-items:center; justify-content:center; gap:4px; cursor:pointer; box-sizing:border-box;">
                    <span id="header-media-icon" style="display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none"><rect x="9" y="3" width="6" height="10" rx="3" fill="#fde047" stroke="#ffffff" stroke-width="1.3"/><path d="M6 11a6 6 0 0 0 12 0M12 17v4M8.5 21h7" stroke="#34d399" stroke-width="2" stroke-linecap="round"/><path d="M3.5 7.5a9 9 0 0 0 0 7M20.5 7.5a9 9 0 0 1 0 7" stroke="#fde047" stroke-width="1.6" stroke-linecap="round"/></svg></span><span id="header-media-label" style="text-shadow:0 1px 3px rgba(0,0,0,0.95);">الإذاعة</span>
                    <span id="header-media-dot" class="header-tv-status-dot" style="display:none;position:absolute;top:2px;left:2px;"></span>
                </button>
            </div>
        </div>

        <!-- الصف الثاني: اسم الصفحة (تحت السيطرة) | مواقيت الصلاة بزخرفة إسلامية (تحت القرآن والإذاعة) -->
        <div class="header-enterprise-meta-pod" style="display:grid; grid-template-columns:0.92fr 1.26fr; align-items:center; gap:7px; padding:0; background:transparent; border:none; box-shadow:none; white-space:nowrap; width:100%; height:32px;">
            <?php $clean_screen_title = !empty($page_title) ? trim(preg_replace('/\s*[-—|].*$/u', '', $page_title)) : 'لوحة التحكم'; ?>
            <span id="header-privacy-title-btn" role="button" tabindex="0" onclick="window.toggleGlobalPrivacyStars && window.toggleGlobalPrivacyStars()" class="header-page-title hdr-crown-jewel m7-solid-badge-guard" title="اضغط لإخفاء أو إظهار الأرقام المالية الحساسة بالنجوم (*****)" style="width:100%; min-width:0; height:30px; font-size:12.4px; font-weight:900; background:linear-gradient(135deg, #09162e 0%, #1e3a8a 54%, #0c4a6e 100%); border:1.5px solid #fbbf24; box-shadow:inset 0 1px 0 rgba(255,255,255,0.25), 0 2px 7px rgba(0,0,0,0.6); color:#ffffff; -webkit-text-fill-color:#ffffff; padding:0 5px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center; gap:5px; line-height:1; overflow:hidden; box-sizing:border-box; cursor:pointer; user-select:none;"><span class="header-page-title-icon" data-orig-svg="<?php echo htmlspecialchars($dynamic_svg, ENT_QUOTES, 'UTF-8'); ?>" style="width:19px;height:19px;border-radius:5px;background:rgba(2,6,23,0.55);border:1px solid rgba(253,224,71,0.55);display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;"><?php echo $dynamic_svg; ?></span><span class="m7-solid-badge-guard" style="color:#ffffff; -webkit-text-fill-color:#ffffff; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; text-shadow:0 1px 3px rgba(0,0,0,0.95);"><?php echo htmlspecialchars($clean_screen_title); ?></span></span>

            <button id="khartoum-next-prayer-pill" type="button" class="hdr-crown-jewel hdr-islamic-prayer-pill m7-solid-badge-guard" onclick="window.openMagaieesPrayerCityModal && window.openMagaieesPrayerCityModal();" style="width:100%; min-width:0; justify-content:space-between; display:inline-flex; align-items:center; height:30px; padding:0 5px; border-radius:8px; gap:3px; cursor:pointer; user-select:none; overflow:hidden; box-sizing:border-box; font-family:inherit;" title="اضغط لعرض صلوات اليوم، التقويم الهجري، وخيارات تنبيه الأذان">
                <span id="khartoum-prayer-lbl" class="m7-solid-badge-guard" style="display:inline-flex; align-items:center; gap:3.5px; min-width:0; white-space:nowrap;">
                    <svg width="13" height="14" viewBox="0 0 20 22" fill="none" style="flex-shrink:0;"><path d="M10 2.2C7 5.2 5 7.4 5 10.2V19h10v-8.8c0-2.8-2-5-5-8z" fill="rgba(253,224,71,0.22)" stroke="#fde047" stroke-width="1.5"/><path d="M2.5 19h15M10 0.6v2" stroke="#fde047" stroke-width="1.5" stroke-linecap="round"/></svg>
                    <span id="khartoum-prayer-name" class="m7-solid-badge-guard" style="font-size:12.8px; font-weight:900; font-family:'Amiri','Cairo',serif; color:#fde047; -webkit-text-fill-color:#fde047; line-height:1; text-shadow:0 1px 3px rgba(0,0,0,0.95);">المغرب</span>
                    <span class="m7-solid-badge-guard" style="color:#34d399;-webkit-text-fill-color:#34d399;font-size:8.5px;line-height:1;">❖</span>
                    <span id="khartoum-prayer-time" class="m7-solid-badge-guard" style="font-size:12.6px; font-weight:900; color:#ffffff; -webkit-text-fill-color:#ffffff; font-family:'Outfit',sans-serif; font-variant-numeric:tabular-nums; direction:ltr; line-height:1; text-shadow:0 1px 3px rgba(0,0,0,0.95);">--:--</span>
                </span>
                <span id="khartoum-prayer-rem" class="m7-solid-badge-guard" style="font-size:11.6px; font-weight:900; color:#022c22; -webkit-text-fill-color:#022c22; background:linear-gradient(135deg,#fef08a 0%,#f59e0b 100%); border:1px solid #ffffff; padding:1px 5px; border-radius:999px; font-family:'Outfit','Cairo',sans-serif; font-variant-numeric:tabular-nums; flex-shrink:0; line-height:1.15; direction:ltr; box-shadow:0 1px 4px rgba(0,0,0,0.5);">--:--:--</span>
            </button>
            <script defer src="js/king-fahd-mushaf-prayer-2027.js?v=<?= @filemtime(__DIR__ . '/../js/king-fahd-mushaf-prayer-2027.js') ?: '2027_kf2' ?>"></script>
        </div>
    </div>

    <!-- 2. الوسط: محراب الآية القرآنية والذكر الحكيم في المنتصف (آية من الجمال والوضوح، حركة هادئة لسهولة القراءة، ومتصلة تبدأ مباشرة بعد ثانية واحدة بدون انقطاع طويل) -->
    <div id="dashboard-athkar-container" class="islamic-ticker-container" onclick="if(window.openSahihAthkarSuiteModal)window.openSahihAthkarSuiteModal();" style="cursor:pointer; display:flex; flex:1 1 auto; min-width:220px; max-width:none; height:84px; min-height:84px; max-height:84px; box-sizing:border-box; margin:0; padding:0; border-radius:14px; background:radial-gradient(circle at 50% 0%, rgba(16, 185, 129, 0.35), transparent 70%), linear-gradient(135deg, #022c22 0%, #064e3b 35%, #020617 70%, #1e1b4b 100%); border:2px solid #fbbf24; box-shadow:0 6px 18px rgba(0,0,0,0.55), 0 0 14px rgba(251,191,36,0.32); align-items:center; justify-content:center; overflow:hidden; position:relative;" title="آيات قرآنية وأذكار وأدعية صحيحة من الكتاب والسنة (اضغط لاختيار أذكار الصباح أو المساء أو دعاء السوق أو الكرب أو قضاء الدين)">
        <!-- إطار زخرفي ذهبي داخلي فائق الجمال -->
        <div style="position:absolute; inset:3px; border:1px solid rgba(254, 240, 138, 0.32); border-radius:10px; pointer-events:none; z-index:2; box-shadow:inset 0 0 12px rgba(251, 191, 36, 0.12);"></div>
        <!-- تدرج جانبي ناعم لبروز النص في المنتصف بوضوح فائق -->
        <div style="position:absolute; top:0; bottom:0; right:0; width:18px; background:linear-gradient(to left, rgba(2, 44, 34, 0.92), transparent); z-index:3; pointer-events:none;"></div>
        <div style="position:absolute; top:0; bottom:0; left:0; width:18px; background:linear-gradient(to right, rgba(15, 23, 42, 0.92), transparent); z-index:3; pointer-events:none;"></div>

        <!-- شريط علوي مصغر ثابت في قلب المحراب يبرز جمالية الآية في المنتصف (منسق للأسفل قليلاً بتوازن بصري مريح) -->
        <div id="athkar-mihrab-badge" style="position:absolute; top:7px; left:50%; transform:translateX(-50%); z-index:4; background:linear-gradient(90deg, transparent, rgba(251, 191, 36, 0.24), transparent); padding:1px 14px; border-radius:999px; font-size:10px; font-weight:900; color:#6ee7b7; letter-spacing:0.35px; white-space:nowrap; pointer-events:none; text-shadow:0 1px 3px #000;">
            🕌 ﴿ بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ ﴾ • الآيات القرآنية المباركة (اضغط للأذكار والسرعة) 🕌
        </div>

        <div style="width:100%; overflow:hidden; position:relative; height:100%; display:flex; align-items:center; padding-top:19px; direction:rtl;">
            <div class="quran-seamless-track" id="sahih-athkar-seamless-track">
                <div class="quran-seamless-segment">
                    <span>﴿ وَمَنْ يَتَّقِ اللَّهَ يَجْعَلْ لَهُ مَخْرَجاً • وَيَرْزُقْهُ مِنْ حَيْثُ لَا يَحْتَسِبُ وَمَنْ يَتَوَكَّلْ عَلَى اللَّهِ فَهُوَ حَسْبُهُ ﴾</span>
                    <span class="quran-ornament-star">۞</span>
                    <span class="quran-verse-highlight">دعاء السوق: «لَا إِلَهَ إِلَّا اللَّهُ وَحْدَهُ لَا شَرِيكَ لَهُ، لَهُ الْمُلْكُ وَلَهُ الْحَمْدُ، يُحْيِي وَيُمِيتُ وَهُوَ حَيٌّ لَا يَمُوتُ، بِيَدِهِ الْخَيْرُ وَهُوَ عَلَى كُلِّ شَيْءٍ قَدِيرٌ»</span>
                    <span class="quran-ornament-star">۞</span>
                    <span>دعاء قضاء الدَّين: «اللَّهُمَّ اكْفِنِي بِحَلَالِكَ عَنْ حَرَامِكَ، وَأَغْنِنِي بِفَضْلِكَ عَمَّنْ سِوَاكَ» • «اللَّهُمَّ إِنِّي أَعُوذُ بِكَ مِنَ الْهَمِّ وَالْحَزَنِ، وَالْعَجْزِ وَالْكَسَلِ، وَالْبُخْلِ وَالْجُبْنِ، وَضَلَعِ الدَّيْنِ وَغَلَبَةِ الرِّجَالِ»</span>
                    <span class="quran-ornament-star">۞</span>
                    <span class="quran-verse-highlight">دعاء الكرب: «لَا إِلَهَ إِلَّا اللَّهُ الْعَظِيمُ الْحَلِيمُ، لَا إِلَهَ إِلَّا اللَّهُ رَبُّ الْعَرْشِ الْعَظِيمِ، لَا إِلَهَ إِلَّا اللَّهُ رَبُّ السَّمَاوَاتِ وَرَبُّ الْأَرْضِ وَرَبُّ الْعَرْشِ الْكَرِيمِ»</span>
                    <span class="quran-ornament-star">۞</span>
                    <span>أذكار الصباح والمساء: «بِسْمِ اللَّهِ الَّذِي لَا يَضُرُّ مَعَ اسْمِهِ شَيْءٌ فِي الْأَرْضِ وَلَا فِي السَّمَاءِ وَهُوَ السَّمِيعُ الْعَلِيمُ» • «سُبْحَانَ اللَّهِ وَبِحَمْدِهِ، سُبْحَانَ اللَّهِ الْعَظِيمِ» • «اللَّهُمَّ صَلِّ وَسَلِّمْ عَلَى نَبِيِّنَا مُحَمَّدٍ»</span>
                    <span class="quran-ornament-star">۞</span>
                </div>
                <div class="quran-seamless-segment" aria-hidden="true">
                    <span>﴿ وَمَنْ يَتَّقِ اللَّهَ يَجْعَلْ لَهُ مَخْرَجاً • وَيَرْزُقْهُ مِنْ حَيْثُ لَا يَحْتَسِبُ وَمَنْ يَتَوَكَّلْ عَلَى اللَّهِ فَهُوَ حَسْبُهُ ﴾</span>
                    <span class="quran-ornament-star">۞</span>
                    <span class="quran-verse-highlight">دعاء السوق: «لَا إِلَهَ إِلَّا اللَّهُ وَحْدَهُ لَا شَرِيكَ لَهُ، لَهُ الْمُلْكُ وَلَهُ الْحَمْدُ، يُحْيِي وَيُمِيتُ وَهُوَ حَيٌّ لَا يَمُوتُ، بِيَدِهِ الْخَيْرُ وَهُوَ عَلَى كُلِّ شَيْءٍ قَدِيرٌ»</span>
                    <span class="quran-ornament-star">۞</span>
                    <span>دعاء قضاء الدَّين: «اللَّهُمَّ اكْفِنِي بِحَلَالِكَ عَنْ حَرَامِكَ، وَأَغْنِنِي بِفَضْلِكَ عَمَّنْ سِوَاكَ» • «اللَّهُمَّ إِنِّي أَعُوذُ بِكَ مِنَ الْهَمِّ وَالْحَزَنِ، وَالْعَجْزِ وَالْكَسَلِ، وَالْبُخْلِ وَالْجُبْنِ، وَضَلَعِ الدَّيْنِ وَغَلَبَةِ الرِّجَالِ»</span>
                    <span class="quran-ornament-star">۞</span>
                    <span class="quran-verse-highlight">دعاء الكرب: «لَا إِلَهَ إِلَّا اللَّهُ الْعَظِيمُ الْحَلِيمُ، لَا إِلَهَ إِلَّا اللَّهُ رَبُّ الْعَرْشِ الْعَظِيمِ، لَا إِلَهَ إِلَّا اللَّهُ رَبُّ السَّمَاوَاتِ وَرَبُّ الْأَرْضِ وَرَبُّ الْعَرْشِ الْكَرِيمِ»</span>
                    <span class="quran-ornament-star">۞</span>
                    <span>أذكار الصباح والمساء: «بِسْمِ اللَّهِ الَّذِي لَا يَضُرُّ مَعَ اسْمِهِ شَيْءٌ فِي الْأَرْضِ وَلَا فِي السَّمَاءِ وَهُوَ السَّمِيعُ الْعَلِيمُ» • «سُبْحَانَ اللَّهِ وَبِحَمْدِهِ، سُبْحَانَ اللَّهِ الْعَظِيمِ» • «اللَّهُمَّ صَلِّ وَسَلِّمْ عَلَى نَبِيِّنَا مُحَمَّدٍ»</span>
                    <span class="quran-ornament-star">۞</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. اليسار: شريط المستطيلات الرباعية الموحدة (ثابت المقاس لا يتأثر بتكبير الأيقونات) -->
    <div class="header-enterprise-controls" style="display:flex; align-items:center; gap:6px; flex:0 0 auto; justify-content:flex-end;">

        <!-- 2. Unified Horizontal Crystal Icon Dock (Shield, Search/Audit, Fullscreen, Theme Toggle, TV) -->
        <?php
        $current_page_name = basename($_SERVER['PHP_SELF']);
        $is_dashboard_page = (isset($current_page_name) && $current_page_name === 'magaiees_unified_dashboard.php') || (isset($header_theme_class) && $header_theme_class === 'header-theme-dashboard');
        $show_header_currency = false; // Disabled by user request
        if ($show_header_currency):
            $header_curr = isset($_COOKIE['currency']) ? $_COOKIE['currency'] : (isset($_GET['currency']) ? $_GET['currency'] : 'SDG');
        endif;
        ?>
        <?php $is_home_root_screen = in_array($current_page_name, ['magaiees_unified_dashboard.php', 'index.php'], true); ?>
        <div id="magaiees-royal-6pod" class="hdr-royal-6pod">
            <!-- الصف 1 (4 أزرار متوازنة تماماً 3+3+3+3): اللغة/الإنترنت | الدولار | تثبيت | رجوع -->
            <div style="grid-row:1;grid-column:1 / span 3;position:relative;width:100%;height:100%;display:inline-flex;align-items:center;">
                <button id="header-ext-lang-btn" type="button" data-keep-arabic="1" data-active-face="lang" onmouseenter="if(!window.__magaiesLang6PackV5&&!document.querySelector('script[src*=&quot;lang-6pack.js&quot;]')){var s=document.createElement('script');s.src='js/lang-6pack.js?v=<?= @filemtime(__DIR__ . "/../js/lang-6pack.js") ?: "2027_v10_atomic_charter" ?>';(document.head||document.documentElement).appendChild(s);}" class="hdr-6pod-btn hdr-6pod-lang hdr-crown-jewel m7-solid-badge-guard" onclick="if(window.handleLangNetCapsuleClick){window.handleLangNetCapsuleClick(event);}else{event.stopPropagation();var p=document.getElementById('header-ext-lang-pop');if(p){if(p.parentElement!==document.body)document.body.appendChild(p);var r=this.getBoundingClientRect();p.style.top=(r.bottom+6)+'px';p.style.left=Math.min(Math.max(8,window.innerWidth-176),Math.max(8,r.left))+'px';p.style.display=(p.style.display==='flex'?'none':'flex');}}" title="اللغة ⇄ سرعة الإنترنت الحية (اضغط للتفاصيل)">
                    <span id="hdr-lang-face-lang" style="display:inline-flex;align-items:center;justify-content:center;width:100%;">
                        <span id="hdr-mini-lang-code" class="hdr-6pod-lbl m7-solid-badge-guard"><script>document.write(({ar:'العربية',en:'English',zh:'简体中文','zh-tw':'繁體中文',ur:'اردو',tr:'Türkçe',hi:'हिन्दी'})[(localStorage.getItem('erp_lang')||'ar').toLowerCase()]||'العربية')</script></span>
                    </span>
                    <span id="hdr-lang-face-net" style="display:none;align-items:center;justify-content:center;width:100%;">
                        <span id="hdr-net-speed-val" class="hdr-6pod-lbl m7-solid-badge-guard" style="font-family:'Outfit','Cairo',sans-serif !important;font-size:11px !important;direction:ltr;">-- Mb/s</span>
                    </span>
                </button>
                <div id="header-ext-lang-pop" data-keep-arabic="1" onclick="event.stopPropagation()" style="display:none;position:fixed;top:56px;left:185px;z-index:2147483647;background:linear-gradient(160deg,#060d1f,#0f172a);border:1.8px solid #fbbf24;border-radius:12px;padding:7px;gap:5px;flex-direction:column;min-width:162px;box-shadow:0 16px 36px rgba(0,0,0,0.88);">
                    <div style="font-size:11px;font-weight:900;color:#fde047;text-align:center;padding-bottom:3px;border-bottom:1px solid rgba(251,191,36,0.25);">اختيار لغة النظام</div>
                    <button type="button" onclick="if(window.setMagaiesSystemLang){window.setMagaiesSystemLang('ar',false);}else{localStorage.setItem('erp_lang','ar');document.cookie='erp_lang=ar;path=/;max-age=31536000';location.reload();}" style="padding:6px 10px;border-radius:7px;background:linear-gradient(135deg,#064e3b,#047857);border:1px solid #34d399;color:#fff;font-weight:900;font-size:12px;cursor:pointer;text-align:right;">العربية (الرئيسية)</button>
                    <button type="button" onclick="if(window.setMagaiesSystemLang){window.setMagaiesSystemLang('en',false);}else{localStorage.setItem('erp_lang','en');document.cookie='erp_lang=en;path=/;max-age=31536000';location.reload();}" style="padding:6px 10px;border-radius:7px;background:linear-gradient(135deg,#1e3a8a,#1d4ed8);border:1px solid #60a5fa;color:#fff;font-weight:900;font-size:12px;cursor:pointer;text-align:right;">English (International)</button>
                    <button type="button" onclick="if(window.setMagaiesSystemLang){window.setMagaiesSystemLang('zh',false);}else{localStorage.setItem('erp_lang','zh');document.cookie='erp_lang=zh;path=/;max-age=31536000';location.reload();}" style="padding:6px 10px;border-radius:7px;background:linear-gradient(135deg,#7c2d12,#b45309);border:1px solid #fb923c;color:#fff;font-weight:900;font-size:12px;cursor:pointer;text-align:right;">简体中文 (الصينية المبسطة)</button>
                    <button type="button" onclick="if(window.setMagaiesSystemLang){window.setMagaiesSystemLang('zh-tw',false);}else{localStorage.setItem('erp_lang','zh-tw');document.cookie='erp_lang=zh-tw;path=/;max-age=31536000';location.reload();}" style="padding:6px 10px;border-radius:7px;background:linear-gradient(135deg,#581c87,#7e22ce);border:1px solid #e879f9;color:#fff;font-weight:900;font-size:12px;cursor:pointer;text-align:right;">繁體中文 (الصينية التقليدية)</button>
                    <button type="button" onclick="if(window.setMagaiesSystemLang){window.setMagaiesSystemLang('ur',false);}else{localStorage.setItem('erp_lang','ur');document.cookie='erp_lang=ur;path=/;max-age=31536000';location.reload();}" style="padding:6px 10px;border-radius:7px;background:linear-gradient(135deg,#14532d,#15803d);border:1px solid #86efac;color:#fff;font-weight:900;font-size:12px;cursor:pointer;text-align:right;">اردو (الباكستانية)</button>
                    <button type="button" onclick="if(window.setMagaiesSystemLang){window.setMagaiesSystemLang('tr',false);}else{localStorage.setItem('erp_lang','tr');document.cookie='erp_lang=tr;path=/;max-age=31536000';location.reload();}" style="padding:6px 10px;border-radius:7px;background:linear-gradient(135deg,#881337,#be123c);border:1px solid #fda4af;color:#fff;font-weight:900;font-size:12px;cursor:pointer;text-align:right;">Türkçe (التركية)</button>
                    <button type="button" onclick="if(window.setMagaiesSystemLang){window.setMagaiesSystemLang('hi',false);}else{localStorage.setItem('erp_lang','hi');document.cookie='erp_lang=hi;path=/;max-age=31536000';location.reload();}" style="padding:6px 10px;border-radius:7px;background:linear-gradient(135deg,#0c4a6e,#0284c7);border:1px solid #7dd3fc;color:#fff;font-weight:900;font-size:12px;cursor:pointer;text-align:right;">हिन्दी (الهندية)</button>
                    <button type="button" onclick="if(window.openHeaderNetSpeedPopover)window.openHeaderNetSpeedPopover();" style="padding:5px 8px;border-radius:7px;background:#022c22;border:1px solid #fde047;color:#fde047;font-weight:900;font-size:11px;cursor:pointer;text-align:center;">⚡ عرض وفحص سرعة الإنترنت</button>
                </div>
            </div>
            <button type="button" id="global-exchange-rate-box" style="grid-row:1;grid-column:4 / span 3;" class="enterprise-fx-pill hdr-6pod-btn hdr-6pod-fx hdr-crown-jewel m7-solid-badge-guard" onclick="if(typeof openGlobalExchangeRateModal==='function'){openGlobalExchangeRateModal();}else if(typeof toggleExchangeHistory==='function'){toggleExchangeHistory(event);}" title="سعر الصرف — اضغط للتعديل أو سجل الأسعار">
                <span class="fx-pill-inner m7-solid-badge-guard" style="display:inline-flex; align-items:center; justify-content:center; gap:2px; white-space:nowrap; width:100%;">
                    <span style="color:#fde047;font-weight:900;font-size:11.5px;font-family:'Outfit',sans-serif;">$</span>
                    <span id="global-exchange-rate-trend" style="display:none;"></span>
                    <span id="global-exchange-rate-val" class="m7-solid-badge-guard"><?php echo number_format((float)$systemUsdRate, 0); ?></span>
                </span>
            </button>
            <button id="magaiees-master-install-btn" type="button" style="grid-row:1;grid-column:7 / span 3;" class="hdr-6pod-btn hdr-6pod-install hdr-crown-jewel m7-solid-badge-guard" onclick="window.openMagaieesSmartInstallModal && window.openMagaieesSmartInstallModal();" title="تثبيت أيقونة برنامج السيطرة على الجوال وسطح المكتب">
                <span class="hdr-6pod-lbl m7-solid-badge-guard">تثبيت</span>
            </button>
            <button id="magaiees-master-back-btn" type="button" style="grid-row:1;grid-column:10 / span 3;" class="hdr-6pod-btn hdr-6pod-back hdr-crown-jewel m7-solid-badge-guard" onclick="if(typeof window.magaiesGoBackStepLIFO==='function'){window.magaiesGoBackStepLIFO();}else if(typeof window.magaieesGoBack==='function'){window.magaieesGoBack();}else{history.back();}" title="الرجوع للشاشة السابقة">
                <span class="hdr-6pod-lbl m7-solid-badge-guard">رجوع</span>
            </button>
            <!-- الصف 2 (4 أزرار متساوية تماماً 3+3+3+3): السمات | المرشد | قفل | خروج -->
            <button id="magaiees-master-themes-btn" type="button" style="grid-row:2;grid-column:1 / span 3;" class="hdr-6pod-btn hdr-6pod-themes hdr-crown-jewel m7-solid-badge-guard" onclick="if(typeof window.openUniversalErpTonePopover==='function'){window.openUniversalErpTonePopover(this);}else{openMaster7ThemesModal();}" title="السمات ونغمات النظام المعتمدة والموحدة">
                <span class="hdr-6pod-lbl m7-solid-badge-guard">السمات</span>
            </button>
            <button id="header-smart-guide-btn" type="button" style="grid-row:2;grid-column:4 / span 3;" class="hdr-6pod-btn hdr-6pod-guide hdr-crown-jewel m7-solid-badge-guard" onclick="window.loadMagaiesSmartGuide&&window.loadMagaiesSmartGuide(function(){if(window.openSmartGuide)window.openSmartGuide();})" title="المرشد الذكي التفاعلي 360° (F1)">
                <span class="hdr-6pod-lbl m7-solid-badge-guard">المرشد</span>
            </button>
            <button id="magaiees-master-lock-btn" type="button" style="grid-row:2;grid-column:7 / span 3;" class="hdr-6pod-btn hdr-6pod-lock hdr-crown-jewel m7-solid-badge-guard" onclick="window.triggerMagaieesQuickLock && window.triggerMagaieesQuickLock()" title="قفل الشاشة الفوري بكلمة مرور المستخدم (F12)">
                <span class="hdr-6pod-lbl m7-solid-badge-guard">قفل</span>
            </button>
            <button id="magaiees-master-logout-btn" type="button" style="grid-row:2;grid-column:10 / span 3;" class="hdr-6pod-btn hdr-6pod-logout hdr-crown-jewel m7-solid-badge-guard" onclick="if(typeof window.logout==='function'){window.logout();}else{localStorage.removeItem('authToken');localStorage.removeItem('user');window.location.href='login.php';}" title="تسجيل الخروج النهائي">
                <span class="hdr-6pod-lbl m7-solid-badge-guard">خروج</span>
            </button>
        </div>
        <script>document.addEventListener('click',function(){var p=document.getElementById('header-ext-lang-pop');if(p&&p.style.display==='flex')p.style.display='none';var np=document.getElementById('header-net-speed-pop');if(np&&np.style.display==='flex')np.style.display='none';});</script>
        <!-- زر الحوار والروبوت الذكي العائم في الركن أسفل اليسار (يُنقل خارج الترويسة لـ body حتى لا يظهر مطلقاً في منطقة الـ 6 أيقونات) -->
        <button id="header-live-mic-btn" type="button" class="mg-floating-robot-chat" onclick="if(typeof window.toggleDirectLiveVoiceMic==='function'){window.toggleDirectLiveVoiceMic();}else{var s=document.createElement('script');s.src='js/global-professor-ai-chat.js?v=20261126';s.onload=function(){if(window.toggleDirectLiveVoiceMic)window.toggleDirectLiveVoiceMic();};document.body.appendChild(s);}" title="🤖🎙️ الحوار الصوتي والروبوت الذكي مع البروفيسور">
            <span style="font-size:18px;line-height:1;">🤖</span><span>حوار ذكي</span>
        </button>
        <script>(function(){var m=function(){var b=document.getElementById('header-live-mic-btn');if(b&&document.body&&b.parentElement!==document.body){document.body.appendChild(b);}};if(document.body)m();else document.addEventListener('DOMContentLoaded',m);})();</script>
        <script>(function(){try{var l6Url='js/lang-6pack.js?v=<?= @filemtime(__DIR__ . "/../js/lang-6pack.js") ?: "2027_v10_atomic_charter" ?>';var g=function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh-tw|zh|ur|tr|hi)(?:;|$)/i);return (localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar').toLowerCase();};var injectL6=function(cb){if(window.__magaiesLang6PackV5){if(cb)cb();return;}var ex=document.querySelector('script[src*="lang-6pack.js"]');if(ex){if(cb)ex.addEventListener('load',cb,{once:true});return;}var s=document.createElement('script');s.src=l6Url;s.async=true;if(cb)s.onload=cb;(document.head||document.documentElement).appendChild(s);};window.setMagaiesSystemLang=window.setMagaiesSystemLang||function(l){l=String(l||'ar').toLowerCase();window.__mgAllowLangWrite=true;localStorage.setItem('erp_lang',l);for(var i=0;i<localStorage.length;i++){var k=localStorage.key(i);if(k&&/^tenant_\d+_erp_lang$/.test(k))localStorage.setItem(k,l);}window.__mgAllowLangWrite=false;document.cookie='erp_lang='+l+';path=/;max-age=31536000;SameSite=Lax';var pop=document.getElementById('header-ext-lang-pop');if(pop)pop.style.display='none';var b=document.getElementById('hdr-mini-lang-code');if(b)b.textContent=({ar:'العربية',en:'English',zh:'简体中文','zh-tw':'繁體中文',ur:'اردو',tr:'Türkçe',hi:'हिन्दी'})[l]||'العربية';document.documentElement.setAttribute('dir',(l==='ar'||l==='ur')?'rtl':'ltr');document.documentElement.setAttribute('lang',l);if(window.__magaiesLang6PackV5&&window.applyMagaiesMultiLang){window.applyMagaiesMultiLang(l);return;}if(l==='ar')return;injectL6(function(){if(window.applyMagaiesMultiLang)window.applyMagaiesMultiLang(g());});};var lg=g();if(lg!=='ar'){document.documentElement.setAttribute('dir',lg==='ur'?'rtl':'ltr');document.documentElement.setAttribute('lang',lg);document.documentElement.setAttribute('data-i18n-booting','1');setTimeout(function(){document.documentElement.removeAttribute('data-i18n-booting');},140);injectL6();}else{setTimeout(function(){injectL6();},120);}}catch(e){}})();</script>
        <div id="magaies-quartet-header-slot" style="display:flex; align-items:center;"></div>
        <script>
        function toggleFullScreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(err => {
                    console.error("Error enabling full-screen:", err);
                });
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                }
            }
        }
        
        // Theme toggle logic (strictly obeys user-selected Master 7 theme without flipping dark -> light on refresh)
        function toggleTheme() {
            var isCurrentlyLight = document.documentElement.classList.contains('light-theme');
            var nextTheme = isCurrentlyLight ? 'midnight_obsidian' : 'warm_cream';
            if (typeof applyMasterTheme === 'function') {
                applyMasterTheme(nextTheme);
            } else {
                document.documentElement.classList.toggle('light-theme');
                localStorage.setItem('erp_theme', document.documentElement.classList.contains('light-theme') ? 'light' : 'dark');
                window.dispatchEvent(new Event('themeChanged'));
            }
        }
        </script>
    </div>
</header>

<!-- 🌟 الشريط السفلي الموحد لمعلومات النظام والأدمن والمتصلين وبروتوكول الواتساب (ثابت داخل الشاشة وليس عائماً فوق الأشرطة) -->
<footer id="magaiees-bottom-protocol-bar" class="no-print" style="position:relative; width:100%; height:26px; margin-top:12px; border-radius:8px; background:linear-gradient(90deg, rgba(2, 6, 23, 0.92) 0%, rgba(15, 23, 42, 0.95) 50%, rgba(2, 6, 23, 0.92) 100%); border:1px solid rgba(255,255,255,0.08); z-index:1; display:flex; align-items:center; justify-content:space-between; padding:0 14px; font-family:'Tajawal', sans-serif; font-size:11px; color:#94a3b8; direction:inherit; user-select:none; box-sizing:border-box;">
    <!-- اليمين: معلومات الأدمن والمستخدم + درع الحماية -->
    <div style="display:flex; align-items:center; gap:8px;">
        <span onclick="var p=document.getElementById('profile-modal'); if(p) p.style.display='flex';" style="cursor:pointer; display:inline-flex; align-items:center; gap:5px; color:#e2e8f0; font-weight:800;" title="الملف الشخصي وصلاحيات الحساب">
            <span>👤</span>
            <span id="header-user-name"><script>try{var _u=JSON.parse(localStorage.getItem('user')||'{}');document.write(_u.fullName||_u.username||'مستخدم')}catch(e){document.write('مستخدم')}</script></span>
            <span id="header-user-role" style="font-size:9.5px; font-weight:900; color:#fde047; background:rgba(245,158,11,0.2); border:1px solid rgba(251,191,36,0.45); padding:1px 5px; border-radius:4px;">مدير النظام</span>
        </span>
        <span style="color:rgba(255,255,255,0.18);">|</span>
        <button id="desktop-sync-shield-btn" type="button" onclick="if(window.openMagaiesGuardianVault){window.openMagaiesGuardianVault();}else if(window.openDesktopSyncAuditModal){window.openDesktopSyncAuditModal();}" style="position:relative; height:20px; padding:0 7px; border-radius:5px; background:rgba(16,185,129,0.18); border:1px solid #34d399; color:#6ee7b7; font-size:10px; font-weight:900; cursor:pointer; display:inline-flex; align-items:center; gap:4px;" title="🛡️ درع الحماية وسجل المزامنة والرقابة">
            <span>🛡️ درع الحماية</span>
            <span id="desktop-sync-shield-badge" style="display:none;background:#ef4444;color:#fff;font-size:9px;font-weight:900;min-width:13px;height:13px;border-radius:999px;align-items:center;justify-content:center;padding:0 3px;">0</span>
        </button>
    </div>

    <!-- الوسط: حالة الاتصال وعدد المتصلين وبروتوكول المزامنة -->
    <div style="display:flex; align-items:center; gap:10px;">
        <div id="online-users-badge" onclick="alert('المستخدمين المتصلين حالياً: \n' + (window.onlineUsersList || []).join('\n'))" style="cursor:pointer; display:inline-flex; align-items:center; gap:5px; color:#34d399; font-weight:800;" title="المتصلون الآن">
            <span class="online-pulse-dot" style="width:6px; height:6px; background:#10b981; border-radius:50%; box-shadow:0 0 6px #10b981; display:inline-block;"></span>
            <span class="online-label-txt">متصل الآن:</span>
            <span id="online-users-count" style="color:#ffffff; background:rgba(16,185,129,0.25); border:1px solid #10b981; padding:0 5px; border-radius:4px; font-weight:900;">1</span>
        </div>
        <span style="color:rgba(255,255,255,0.18);">|</span>
        <span style="color:#cbd5e1; font-weight:700;">🌐 بروتوكول السيطرة السحابي الموحد (Cloud Sync 24/7)</span>
    </div>

    <!-- اليسار: بروتوكول واتساب المالي الذكي -->
    <div style="display:flex; align-items:center; gap:8px;">
        <span style="color:#38bdf8; font-weight:800;">💬 بروتوكول واتساب المالي الذكي (WhatsApp Suite v2026)</span>
    </div>
</footer>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var f = document.getElementById('magaiees-bottom-protocol-bar');
    var m = document.querySelector('.dash-main') || document.querySelector('main') || document.body;
    if (f && m) m.appendChild(f);
});
</script>

<!-- تم إخفاء الزر العائم لإظهار الترويسة بناءً على طلبك لمنع حجب الرؤية في أرصدة الحسابات ودفتر الأستاذ -->

<!-- 📻 12 AUDIO RADIO CHANNELS POPOVER (كل القنوات الإذاعية الصوتية الـ 12 السابقة بدون تلفاز مرئي) -->
<div id="header-media-backdrop" onclick="closeHeaderMediaPopover(event)" style="display: none;"></div>
<div id="header-media-popover" class="header-tv-popover" onclick="event.stopPropagation()" style="display: none;">
    <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.12); padding-bottom: 8px; margin-bottom: 10px;">
        <div style="display: flex; align-items: center; gap: 8px; font-weight: 900; font-size: 13px; color: #fde047;">
            <span id="popover-status-dot" class="header-tv-status-dot"></span>
            <span>📻 البث الإذاعي الصوتي المباشر (12 قناة صوتية)</span>
        </div>
        <button type="button" onclick="closeHeaderMediaPopover(event)" style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2); color: #f8fafc; border-radius: 8px; width: 26px; height: 26px; font-size: 13px; font-weight: 900; cursor: pointer;" title="إخفاء النافذة (مع استمرار الإذاعة بالخلفية)">✕</button>
    </div>
    <div id="popover-broadcast-status-card" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(15, 23, 42, 0.98)); border: 1.5px solid rgba(245, 158, 11, 0.55); border-radius: 14px; padding: 10px 12px; margin-bottom: 10px;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
            <span style="font-size: 11px; font-weight: 800; color: #94a3b8;">📡 حالة الإذاعة الحالية:</span>
            <span id="popover-status-badge" style="font-size: 10.5px; font-weight: 900; padding: 2px 8px; border-radius: 6px; background: rgba(16, 185, 129, 0.25); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.5);">جاهزة للتشغيل</span>
        </div>
        <div id="popover-media-title" style="font-size: 13px; font-weight: 900; color: #ffffff; line-height: 1.35;">اختر أياً من القنوات الإذاعية الـ 12 بالأسفل</div>
    </div>
    <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 4px; margin-bottom: 10px;">
        <button type="button" id="hdr-ch-makkah" onclick="quickHeaderPlay('makkah')" class="header-pop-ch-btn" style="--ch-c: #f59e0b;" title="إذاعة مكة المكرمة"><span style="font-size: 14px;">🕋</span><span>مكة</span></button>
        <button type="button" id="hdr-ch-madinah" onclick="quickHeaderPlay('madinah')" class="header-pop-ch-btn" style="--ch-c: #10b981;" title="إذاعة المدينة المنورة"><span style="font-size: 14px;">🕌</span><span>المدينة</span></button>
        <button type="button" id="hdr-ch-majd" onclick="quickHeaderPlay('majd')" class="header-pop-ch-btn" style="--ch-c: #fbbf24;" title="إذاعة المجد للقرآن الكريم"><span style="font-size: 14px;">📻</span><span>المجد</span></button>
        <button type="button" id="hdr-ch-quran_mp3" onclick="quickHeaderPlay('quran_mp3')" class="header-pop-ch-btn" style="--ch-c: #06b6d4;" title="إذاعة القرآن الكريم MP3"><span style="font-size: 14px;">🎧</span><span>القرآن</span></button>
        <button type="button" id="hdr-ch-aljazeera" onclick="quickHeaderPlay('aljazeera')" class="header-pop-ch-btn" style="--ch-c: #ef4444;" title="إذاعة الجزيرة — البث الصوتي المباشر"><span style="font-size: 14px;">🔴</span><span>الجزيرة</span></button>
        <button type="button" id="hdr-ch-bbc_arabic" onclick="quickHeaderPlay('bbc_arabic')" class="header-pop-ch-btn" style="--ch-c: #f43f5e;" title="إذاعة BBC عربي — البث الصوتي المباشر"><span style="font-size: 14px;">🌐</span><span>BBC</span></button>
        <button type="button" id="hdr-ch-hadith_bukhari" onclick="quickHeaderPlay('hadith_bukhari')" class="header-pop-ch-btn" style="--ch-c: #a855f7;" title="إذاعة صحيح البخاري"><span style="font-size: 14px;">📜</span><span>البخاري</span></button>
        <button type="button" id="hdr-ch-hadith_muslim" onclick="quickHeaderPlay('hadith_muslim')" class="header-pop-ch-btn" style="--ch-c: #10b981;" title="إذاعة صحيح مسلم"><span style="font-size: 14px;">📗</span><span>مسلم</span></button>
        <button type="button" id="hdr-ch-hadith_riyad" onclick="quickHeaderPlay('hadith_riyad')" class="header-pop-ch-btn" style="--ch-c: #059669;" title="إذاعة رياض الصالحين"><span style="font-size: 14px;">🌿</span><span>الرياض</span></button>
        <button type="button" id="hdr-ch-hadith_shmaeel" onclick="quickHeaderPlay('hadith_shmaeel')" class="header-pop-ch-btn" style="--ch-c: #c084fc;" title="إذاعة الشمائل المحمدية"><span style="font-size: 14px;">✨</span><span>الشمائل</span></button>
        <button type="button" id="hdr-ch-hadith_siyra" onclick="quickHeaderPlay('hadith_siyra')" class="header-pop-ch-btn" style="--ch-c: #f59e0b;" title="إذاعة السيرة النبوية"><span style="font-size: 14px;">🕌</span><span>السيرة</span></button>
        <button type="button" id="hdr-ch-hadith_sahabah" onclick="quickHeaderPlay('hadith_sahabah')" class="header-pop-ch-btn" style="--ch-c: #38bdf8;" title="إذاعة صور من حياة الصحابة"><span style="font-size: 14px;">👥</span><span>الصحابة</span></button>
    </div>
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; background: rgba(0,0,0,0.5); padding: 8px 12px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1);">
        <div style="display: flex; align-items: center; gap: 7px;">
            <span style="font-size: 14px; color: #34d399;">🔊</span>
            <input id="header-media-vol" type="range" min="0" max="1" step="0.05" value="0.35" oninput="setHeaderMediaVolume(this.value)" style="width: 105px; height: 5px; accent-color: #f59e0b; cursor: pointer;">
        </div>
        <button type="button" onclick="quickHeaderStop(event)" style="background: rgba(225, 29, 72, 0.35); border: 1.5px solid rgba(244, 63, 94, 0.6); color: #ffffff; padding: 5px 12px; border-radius: 9px; font-size: 12px; font-weight: 900; cursor: pointer;" title="إيقاف البث تماماً">⏹️ إيقاف</button>
    </div>
</div>
<?php
$_hdrCurPage = strtolower(basename($_SERVER['PHP_SELF'] ?? ''));
$_hdrAllowedChartPages = [
    'magaiees_unified_dashboard.php','index.php','dashboard.php',
    'inventory-report.php','inventory-movement.php','item-ledger.php','warehouse-ledger.php',
    'inventory-summary.php','inventory-analytics.php','inventory-stocktake.php','inventory-adjustment.php',
    'inv_rep15_valuation.php','inv_rep17_shrinkage.php','smart_inventory_report.php','ai_goods_advisor.php',
    'analytics.php','general-ledger.php','mainbalances-report.php','journal.php','trial-balance.php',
    'balance-sheet.php','pl-statement.php','cashflow_modern.php','aging-report.php',
    'commercial-reports-suite.php','distributive-reports.php','visual-analytics.php',
    'credit_concentration.php','financial-reports.php','account-statement.php'
];
if (in_array($_hdrCurPage, $_hdrAllowedChartPages, true)):
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        try {
            if (typeof window.__saasIsFeatureLocked === 'function' && window.__saasIsFeatureLocked('hide_visual_analytics_charts')) return;
            if (window.MagaiesLazy && typeof window.MagaiesLazy.ensureAutoCharts === 'function') {
                window.MagaiesLazy.ensureAutoCharts().catch(function(){});
            }
        } catch(_) {}
    }, 320);
});
</script>
<?php endif; ?>
<?php if (basename($_SERVER['PHP_SELF'] ?? '') === 'engineering_tools.php'): ?>
<script src="js/quran_reciters_data.js?v=<?php echo file_exists(__DIR__ . '/../js/quran_reciters_data.js') ? filemtime(__DIR__ . '/../js/quran_reciters_data.js') : '2027'; ?>" defer></script>
<?php endif; ?>
<script>
(function(){
    var bgmVer = "<?php echo file_exists(__DIR__ . '/../js/global_background_media.js') ? filemtime(__DIR__ . '/../js/global_background_media.js') : '2027'; ?>";
    var isChildFrame = (window.self !== window.top);
    var topHasMedia = false;
    if (isChildFrame) {
        try { topHasMedia = !!(window.top && typeof window.top.toggleHeaderMediaPopover === 'function'); } catch(_) { topHasMedia = false; }
    }

    // 1. Inside seamless carrier iframe: delegate directly to window.top in 0ms (zero duplicate 82KB script download, zero echo)
    if (isChildFrame && topHasMedia) {
        var delegateFns = ['toggleHeaderMediaPopover','closeHeaderMediaPopover','quickHeaderPlay','setHeaderMediaVolume','quickHeaderStop','openBackgroundPopout','playPersistentMedia','playTvChannel','playQuranAudio','stopPersistentMedia','resumeBackgroundPlayback','getStoredMediaState'];
        delegateFns.forEach(function(fn) {
            window[fn] = function() {
                try {
                    if (window.top && typeof window.top[fn] === 'function') {
                        return window.top[fn].apply(window.top, arguments);
                    }
                } catch(_) {}
            };
        });
        window.ensureGlobalBgMedia = function(cb) { if (cb) try { cb(); } catch(_) {} };
        var syncChildBtn = function() {
            try { if (window.top && typeof window.top.syncHeaderPopoverUI === 'function') window.top.syncHeaderPopoverUI(); } catch(_) {}
        };
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', syncChildBtn, { once: true });
        else syncChildBtn();
        return;
    }

    // 2. Top window: instant preconnect + hover warm-up + gesture-preserving fast start
    var bgmLoaded = false, bgmQueue = [], preconnected = false, hlsPrefetched = false;
    function warmRadioConnections(includeHls) {
        if (!preconnected) {
            preconnected = true;
            ['https://backup.qurango.net', 'https://qurango.net'].forEach(function(origin) {
                try {
                    var l1 = document.createElement('link'); l1.rel = 'dns-prefetch'; l1.href = origin;
                    var l2 = document.createElement('link'); l2.rel = 'preconnect'; l2.href = origin; l2.crossOrigin = 'anonymous';
                    (document.head || document.documentElement).appendChild(l1);
                    (document.head || document.documentElement).appendChild(l2);
                } catch(_) {}
            });
        }
        if (includeHls && !hlsPrefetched) {
            hlsPrefetched = true;
            ['https://live-hls-audio-web-aja.getaj.net', 'https://vs-hls-pushb-ww-live.akamaized.net'].forEach(function(origin) {
                try {
                    var lp = document.createElement('link'); lp.rel = 'preconnect'; lp.href = origin; lp.crossOrigin = 'anonymous';
                    (document.head || document.documentElement).appendChild(lp);
                } catch(_) {}
            });
            try {
                if (typeof window.Hls === 'undefined' && !document.querySelector('link[href*="hls.light.min.js"]')) {
                    var pf = document.createElement('link'); pf.rel = 'prefetch'; pf.as = 'script'; pf.href = 'js/hls.light.min.js';
                    (document.head || document.documentElement).appendChild(pf);
                }
            } catch(_) {}
        }
    }

    window.ensureGlobalBgMedia = function(cb) {
        if (bgmLoaded && typeof window.__BGM_ENGINE_READY === 'boolean' && window.__BGM_ENGINE_READY) { if (cb) cb(); return; }
        if (cb) bgmQueue.push(cb);
        warmRadioConnections(false);
        if (document.querySelector('script[data-lazy-bgm="1"]')) return;
        var s = document.createElement('script');
        s.src = 'js/global_background_media.js?v=' + bgmVer;
        s.dataset.lazyBgm = '1';
        s.async = true;
        s.onload = function() {
            bgmLoaded = true;
            var q = bgmQueue.splice(0);
            for (var i = 0; i < q.length; i++) { try { q[i](); } catch(_) {} }
        };
        (document.head || document.body || document.documentElement).appendChild(s);
    };

    // Preserve browser user-gesture activation if user taps a station before global_background_media.js finishes loading
    function primeAudioElementInGesture() {
        try {
            var a = document.getElementById('persistent-audio-player');
            if (!a && document.body) {
                var dock = document.getElementById('persistent-media-dock');
                if (!dock) {
                    dock = document.createElement('div');
                    dock.id = 'persistent-media-dock';
                    dock.style.display = 'none';
                    dock.innerHTML = '<audio id="persistent-audio-player" class="pm-audio-player" preload="auto"></audio><div id="pm-resume-prompt" class="pm-prompt-resume" onclick="resumeBackgroundPlayback()"><div class="pm-prompt-pulse-dot"></div><span>🔊 اضغط هنا لمواصلة استماع الإذاعة بالخلفية</span><span class="pm-prompt-btn">متابعة ▶</span></div>';
                    document.body.appendChild(dock);
                }
                a = document.getElementById('persistent-audio-player');
            }
            if (a && a.paused && !a.src) {
                a.preload = 'auto';
                a.load();
            }
            var badge = document.getElementById('popover-status-badge');
            if (badge) {
                badge.innerHTML = '⏳ جاري الاتصال بالإذاعة...';
                badge.style.background = 'rgba(245, 158, 11, 0.25)';
                badge.style.color = '#fde047';
                badge.style.borderColor = 'rgba(245, 158, 11, 0.6)';
            }
        } catch(_) {}
    }

    // Instant 0ms Popover Opener so clicking 📻 الإذاعة opens immediately on every screen
    window.toggleHeaderMediaPopover = function(e) {
        if (e && e.stopPropagation) e.stopPropagation();
        var pop = document.getElementById('header-media-popover');
        var bd = document.getElementById('header-media-backdrop');
        if (!pop) return;
        if (pop.parentElement !== document.body && document.body) document.body.appendChild(pop);
        if (bd && bd.parentElement !== document.body && document.body) document.body.appendChild(bd);
        var isVis = pop.style.display === 'block';
        if (isVis) {
            pop.style.display = 'none';
            if (bd) bd.style.display = 'none';
            return;
        }
        pop.style.position = 'fixed';
        pop.style.top = '50%';
        pop.style.left = '50%';
        pop.style.transform = 'translate(-50%, -50%)';
        pop.style.zIndex = '2147483647';
        pop.style.display = 'block';
        if (bd) { bd.style.position = 'fixed'; bd.style.inset = '0'; bd.style.zIndex = '2147483640'; bd.style.display = 'block'; }
        warmRadioConnections(true);
        window.ensureGlobalBgMedia();
    };
    window.closeHeaderMediaPopover = function(e) {
        if (e && e.stopPropagation) e.stopPropagation();
        var pop = document.getElementById('header-media-popover');
        var bd = document.getElementById('header-media-backdrop');
        if (pop) pop.style.display = 'none';
        if (bd) bd.style.display = 'none';
    };
    ['quickHeaderPlay','setHeaderMediaVolume','quickHeaderStop','openBackgroundPopout','toggleHeaderMediaDropdown','playPersistentMedia','playTvChannel','playQuranAudio'].forEach(function(fn){
        if (typeof window[fn] !== 'function') {
            var stub = function() {
                var args = arguments;
                if (fn === 'quickHeaderPlay' || fn === 'playPersistentMedia' || fn === 'playTvChannel' || fn === 'playQuranAudio') {
                    primeAudioElementInGesture();
                    if (args[0] === 'aljazeera' || args[0] === 'bbc_arabic') warmRadioConnections(true);
                }
                window.ensureGlobalBgMedia(function(){ if (typeof window[fn] === 'function' && window[fn] !== stub) window[fn].apply(window, args); });
            };
            window[fn] = stub;
        }
    });

    // Warm up script & DNS/TLS on hover/focus of the Radio button so first click is instant (0ms wait)
    function bindWarmupListeners() {
        var btn = document.getElementById('header-media-btn');
        if (btn && !btn.__radioWarmBound) {
            btn.__radioWarmBound = true;
            var warm = function() { warmRadioConnections(false); window.ensureGlobalBgMedia(); };
            btn.addEventListener('pointerenter', warm, { once: true, passive: true });
            btn.addEventListener('focus', warm, { once: true, passive: true });
        }
        ['hdr-ch-aljazeera', 'hdr-ch-bbc_arabic'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el && !el.__hlsWarmBound) {
                el.__hlsWarmBound = true;
                el.addEventListener('pointerenter', function() { warmRadioConnections(true); }, { once: true, passive: true });
            }
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bindWarmupListeners, { once: true });
    else bindWarmupListeners();

    // Auto-resume immediately (0ms delay) whenever radio state is active in ANY storage key
    try {
        var hasActiveRadio = (localStorage.getItem('erp_bg_media_playing') === '1' || localStorage.getItem('magaies_live_tv_active') === '1');
        if (!hasActiveRadio) {
            var rawSt = localStorage.getItem('elsajana_global_media_state');
            if (rawSt && rawSt.indexOf('"active":true') !== -1) hasActiveRadio = true;
        }
        if (!hasActiveRadio) {
            var tid = localStorage.getItem('currentTenantId') || '';
            if (tid) {
                var tSt = localStorage.getItem('tenant_' + tid + '_elsajana_global_media_state');
                if (tSt && tSt.indexOf('"active":true') !== -1) hasActiveRadio = true;
            }
        }
        if (hasActiveRadio) {
            warmRadioConnections(false);
            window.ensureGlobalBgMedia();
        }
    } catch(_) {}
})();
</script>
<script src="js/magaiees_back.js?v=<?php echo file_exists(__DIR__ . '/../js/magaiees_back.js') ? filemtime(__DIR__ . '/../js/magaiees_back.js') : time(); ?>" defer></script>
<script src="js/md-delayed-tooltips.js?v=<?php echo file_exists(__DIR__ . '/../js/md-delayed-tooltips.js') ? filemtime(__DIR__ . '/../js/md-delayed-tooltips.js') : time(); ?>" defer></script>
<script src="js/expert-explanation-studio.js?v=<?php echo file_exists(__DIR__ . '/../js/expert-explanation-studio.js') ? filemtime(__DIR__ . '/../js/expert-explanation-studio.js') : time(); ?>" defer></script>
<script src="js/scoped-table-customizer.js?v=<?php echo file_exists(__DIR__ . '/../js/scoped-table-customizer.js') ? filemtime(__DIR__ . '/../js/scoped-table-customizer.js') : time(); ?>" defer></script>
<script>
(function(){
    var guideLoaded = false, guideLoading = false, guideQueue = [], guideVer = "<?php echo file_exists(__DIR__ . '/../js/magaies-smart-guide.js') ? filemtime(__DIR__ . '/../js/magaies-smart-guide.js') : '2027'; ?>";
    window.loadMagaiesSmartGuide = function(cb) {
        if (window.MagaiesLazy && typeof window.MagaiesLazy.ensureSmartGuide === 'function') {
            return window.MagaiesLazy.ensureSmartGuide().then(function(){ if (cb) cb(); }).catch(function(){});
        }
        if (guideLoaded && (window.openSmartGuide || window.showUnifiedDoubleRightClickCard)) { if (cb) cb(); return; }
        if (cb) guideQueue.push(cb);
        if (guideLoading) return;
        guideLoading = true;
        var s = document.createElement('script');
        s.src = 'js/magaies-smart-guide.js?v=' + guideVer;
        s.onload = function() {
            guideLoaded = true; guideLoading = false;
            var q = guideQueue.splice(0);
            for (var i = 0; i < q.length; i++) { try { q[i](); } catch(_) {} }
        };
        s.onerror = function() { guideLoading = false; };
        document.body.appendChild(s);
    };
    window.addEventListener('keydown', function(e) {
        if (e.key === 'F1') {
            e.preventDefault();
            window.loadMagaiesSmartGuide(function(){ if (window.openSmartGuide) window.openSmartGuide(); });
        }
    });
    // Smart Guide & HD Voice load strictly on-demand (F1, guide button, double-right-click, or speechSynthesis.speak) to keep all laptop screens ultra-fast.
    if ('speechSynthesis' in window && !window.__aistudioGlobalVoiceHooked) {
        window.__aistudioGlobalVoiceHooked = true;
        var _origSpeak = window.speechSynthesis.speak.bind(window.speechSynthesis);
        window.__nativeBrowserSpeak = _origSpeak;
        window.speechSynthesis.speak = function(utt) {
            try {
                var txt = utt && utt.text ? String(utt.text).trim() : '';
                if (!txt) return;
                try { window.speechSynthesis.cancel(); } catch (_) {}
                if (typeof window.speakMdExplanationPanelText === 'function') {
                    window.speakMdExplanationPanelText(txt, function(){ if (utt && typeof utt.onend === 'function') { try { utt.onend(); } catch(_){} } });
                    return;
                }
                window.loadMagaiesSmartGuide(function() {
                    if (typeof window.speakMdExplanationPanelText === 'function') {
                        window.speakMdExplanationPanelText(txt, function(){ if (utt && typeof utt.onend === 'function') { try { utt.onend(); } catch(_){} } });
                    }
                });
            } catch (_) {}
        };
    }
})();
</script>
<script src="js/featherweight-ram-cache-2027.js?v=<?php echo file_exists(__DIR__ . '/../js/featherweight-ram-cache-2027.js') ? filemtime(__DIR__ . '/../js/featherweight-ram-cache-2027.js') : '2027'; ?>" defer></script>
<script src="js/lazy-on-demand-2027.js?v=<?php echo file_exists(__DIR__ . '/../js/lazy-on-demand-2027.js') ? filemtime(__DIR__ . '/../js/lazy-on-demand-2027.js') : '2027'; ?>" defer></script>
<script src="js/lazy-assets-2027.js?v=<?php echo file_exists(__DIR__ . '/../js/lazy-assets-2027.js') ? filemtime(__DIR__ . '/../js/lazy-assets-2027.js') : '2027'; ?>" defer></script>
<script src="js/magaiees-royal-buttons.js?v=<?php echo file_exists(__DIR__ . '/../js/magaiees-royal-buttons.js') ? filemtime(__DIR__ . '/../js/magaiees-royal-buttons.js') : time(); ?>" defer></script>
<script src="js/auto-header-scroll.js?v=<?php echo file_exists(__DIR__ . '/../js/auto-header-scroll.js') ? filemtime(__DIR__ . '/../js/auto-header-scroll.js') : time(); ?>" defer></script>
<!-- STRICT 2G LAZY RULE: live-tasks-board & guardian-vault load ONLY when clicked via lazy-on-demand-2027.js -->


<!-- ═══════════════════════════════════════════════════════════════════
     🎨 MASTER 7 THEMES MODAL (نافذة السمات السبعة المعتمدة الموحدة)
     ═══════════════════════════════════════════════════════════════════ -->
<div id="master7ThemesModal" class="m7-modal-backdrop" onclick="if(event.target===this) closeMaster7ThemesModal();" style="display:none;">
    <div class="m7-modal-dialog" onclick="event.stopPropagation();">
        
        <!-- Header -->
        <div class="m7-modal-header">
            <div style="display:flex; align-items:center; gap:12px;">
                <div class="m7-header-icon-box">🎨</div>
                <div>
                    <h2 class="m7-modal-title">السمات السبعة المعتمدة والموحدة</h2>
                    <p class="m7-modal-subtitle">7 سمات رئيسية مدروسة بعناية لأعلى تباين وراحة بصرية • مطبقة بالتطابق على كافة الشاشات</p>
                </div>
            </div>
            <button type="button" class="m7-close-btn" onclick="closeMaster7ThemesModal()" title="إغلاق">✕</button>
        </div>

        <!-- Filter Tabs -->
        <div class="m7-filter-bar">
            <button type="button" class="m7-tab-btn active" data-cat="all" onclick="filterMaster7ThemeCategory('all')">
                <span>الكل</span>
                <span class="m7-badge">7</span>
            </button>
            <button type="button" class="m7-tab-btn" data-cat="light" onclick="filterMaster7ThemeCategory('light')">
                <span>☀️ الفاتحة والنهارية</span>
                <span class="m7-badge">3</span>
            </button>
            <button type="button" class="m7-tab-btn" data-cat="dark" onclick="filterMaster7ThemeCategory('dark')">
                <span>🌙 الداكنة والمسائية</span>
                <span class="m7-badge">4</span>
            </button>
        </div>

        <!-- Themes Grid (The 7 Master Themes) -->
        <div class="m7-themes-grid">

            <!-- 1. Warm Paper Beige (الفاتح البيج) -->
            <div class="m7-theme-card" data-cat="light" data-key="warm_cream" onclick="applyMasterTheme('warm_cream')" style="--t-border:#b45309; --t-bg:#fbf7ee; --t-text:#1c1917;">
                <div class="m7-card-head">
                    <span class="m7-card-name">📜 ورق سيبيا وبيج دافئ (Beige)</span>
                    <span class="m7-active-tag" style="display:none;">✓ مفعلة</span>
                    <div class="m7-swatches">
                        <span style="background:#fbf7ee; border:1px solid #b45309;"></span>
                        <span style="background:#b45309;"></span>
                    </div>
                </div>
                <p class="m7-card-desc">لون بيج عاجي وورقي مريح جداً للأعين يمتص الوهج الأزرق. الخطوط باللون البني الداكن الحاد لأعلى تباين ومطابقة.</p>
                <div class="m7-card-foot">Warm Beige • فاتح نهاري مريح للعين</div>
            </div>

            <!-- 2. Ultra-Clean White -->
            <div class="m7-theme-card" data-cat="light" data-key="ultra_white" onclick="applyMasterTheme('ultra_white')" style="--t-border:#2563eb; --t-bg:#ffffff; --t-text:#0f172a;">
                <div class="m7-card-head">
                    <span class="m7-card-name">⚪ أبيض مكتبي ناصع (Ultra White)</span>
                    <span class="m7-active-tag" style="display:none;">✓ مفعلة</span>
                    <div class="m7-swatches">
                        <span style="background:#ffffff; border:1px solid #2563eb;"></span>
                        <span style="background:#2563eb;"></span>
                    </div>
                </div>
                <p class="m7-card-desc">إضاءة مكتبية ناصعة بأعلى نقاء مكتبي، مع خطوط كحلية داكنة شديدة الوضوح والحدة.</p>
                <div class="m7-card-foot">Ultra White • نهاري مكتبي ناصع</div>
            </div>

            <!-- 3. Cool Executive Gray -->
            <div class="m7-theme-card" data-cat="light" data-key="exec_gray" onclick="applyMasterTheme('exec_gray')" style="--t-border:#1d4ed8; --t-bg:#f1f5f9; --t-text:#0f172a;">
                <div class="m7-card-head">
                    <span class="m7-card-name">💼 رمادي تنفيذي بارد (Exec Gray)</span>
                    <span class="m7-active-tag" style="display:none;">✓ مفعلة</span>
                    <div class="m7-swatches">
                        <span style="background:#f1f5f9; border:1px solid #1d4ed8;"></span>
                        <span style="background:#1d4ed8;"></span>
                    </div>
                </div>
                <p class="m7-card-desc">أسطح رمادية بلاتينية هادئة تعكس أناقة البنوك والشركات الكبرى بدون انعكاسات ضوئية.</p>
                <div class="m7-card-foot">Executive Gray • رمادي تنفيذي مصرفي</div>
            </div>

            <!-- 4. Royal Midnight Navy (الكحلي) -->
            <div class="m7-theme-card" data-cat="dark" data-key="midnight_obsidian" onclick="applyMasterTheme('midnight_obsidian')" style="--t-border:#00f2fe; --t-bg:#0a1128; --t-text:#ffffff;">
                <div class="m7-card-head">
                    <span class="m7-card-name">💎 كحلي فاحم ملكي (Midnight Navy)</span>
                    <span class="m7-active-tag" style="display:none;">✓ مفعلة</span>
                    <div class="m7-swatches">
                        <span style="background:#0a1128; border:1px solid #00f2fe;"></span>
                        <span style="background:#00f2fe;"></span>
                    </div>
                </div>
                <p class="m7-card-desc">السمة المصرفية الفخمة باللون الكحلي السحيق، مع خطوط بيضاء وسماوية مضيئة متباينة بوضوح.</p>
                <div class="m7-card-foot">Midnight Navy • كحلي ملكي فخم</div>
            </div>

            <!-- 5. Mocha Royal Brown (البني) -->
            <div class="m7-theme-card" data-cat="dark" data-key="mocha_brown" onclick="applyMasterTheme('mocha_brown')" style="--t-border:#f59e0b; --t-bg:#1a0f0a; --t-text:#fffbeb;">
                <div class="m7-card-head">
                    <span class="m7-card-name">☕ بني ملكي دافئ (Mocha Brown)</span>
                    <span class="m7-active-tag" style="display:none;">✓ مفعلة</span>
                    <div class="m7-swatches">
                        <span style="background:#1a0f0a; border:1px solid #f59e0b;"></span>
                        <span style="background:#f59e0b;"></span>
                    </div>
                </div>
                <p class="m7-card-desc">بني شوكولاتة داكن ودافئ فاخر جداً، مع خطوط عاجية وذهبية واضحة ومتباينة تماماً لمنع أي عتمة.</p>
                <div class="m7-card-foot">Mocha Brown • بني ملكي دافئ فاخر</div>
            </div>

            <!-- 6. Pure OLED Black (الأسود) -->
            <div class="m7-theme-card" data-cat="dark" data-key="pure_oled" onclick="applyMasterTheme('pure_oled')" style="--t-border:#10b981; --t-bg:#000000; --t-text:#ffffff;">
                <div class="m7-card-head">
                    <span class="m7-card-name">🖤 سواد مطلق فاحم (Pure OLED Black)</span>
                    <span class="m7-active-tag" style="display:none;">✓ مفعلة</span>
                    <div class="m7-swatches">
                        <span style="background:#000000; border:1px solid #10b981;"></span>
                        <span style="background:#10b981;"></span>
                    </div>
                </div>
                <p class="m7-card-desc">سواد حالك 100% لإطفاء بكسلات الشاشة وتوفير طاقة بطارية اللابتوب والجوال بنسبة 30% مع خطوط بيضاء نقية.</p>
                <div class="m7-card-foot">Pure OLED • سواد مطلق وتوفير طاقة</div>
            </div>

            <!-- 7. Twilight Slate -->
            <div class="m7-theme-card" data-cat="dark" data-key="slate_twilight" onclick="applyMasterTheme('slate_twilight')" style="--t-border:#38bdf8; --t-bg:#0f172a; --t-text:#f8fafc;">
                <div class="m7-card-head">
                    <span class="m7-card-name">🌌 سليت فحمي مسائي (Twilight Slate)</span>
                    <span class="m7-active-tag" style="display:none;">✓ مفعلة</span>
                    <div class="m7-swatches">
                        <span style="background:#0f172a; border:1px solid #38bdf8;"></span>
                        <span style="background:#38bdf8;"></span>
                    </div>
                </div>
                <p class="m7-card-desc">رمادي فحمي داكن مائل للزرقة هادئ جداً لأوقات المساء والراحة البصرية بدون سواد تام.</p>
                <div class="m7-card-foot">Twilight Slate • رمادي مسائي هادئ</div>
            </div>

        </div>

        <!-- Footer -->
        <div class="m7-modal-footer">
            <div style="font-size:13px; color:#94a3b8;">
                السمة النشطة حالياً: <strong id="m7CurrentThemeLabel" style="color:#38bdf8;">ورق سيبيا وبيج دافئ</strong>
            </div>
            <button type="button" class="m7-confirm-btn" onclick="closeMaster7ThemesModal()">
                ✓ تم والاحتفاظ بالسمة
            </button>
        </div>

    </div>
</div>

<link rel="stylesheet" id="master-7-themes-final-override" href="css/header-enterprise-bundle.css?v=<?= @filemtime(__DIR__ . '/../css/header-enterprise-bundle.css') ?: '2027' ?>">

<?php
// ═══════════════════════════════════════════════════════════════════════════
// 🔄 المزامنة الفورية لإشعارات الواتساب البنكية والعملاء والبنوك مع كشف الحساب
// ═══════════════════════════════════════════════════════════════════════════
$_hdrSyncCustomers = [];
$_hdrSyncBanks = [];
$_hdrSyncReceipts = [];
$_hdrTid = 0;
$_hdrSyncSig = '0';
$_hdrNeedInlineDump = (basename($_SERVER['PHP_SELF'] ?? '') === 'account-statement.php');
try {
    if (function_exists('getDBConnection') && (!isset($pdo) || !$pdo || empty($GLOBAL_TENANT_ID))) {
        $pdo = getDBConnection();
    }
    $_hdrTid = function_exists('resolveCurrentTenantId') ? resolveCurrentTenantId($pdo ?? null) : (!empty($GLOBAL_TENANT_ID) ? (int)$GLOBAL_TENANT_ID : 0);
    if (isset($pdo) && $pdo && $_hdrTid > 0) {
        if ($_hdrNeedInlineDump) {
            $stmtC = $pdo->prepare("SELECT data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $stmtC->execute([$_hdrTid]);
            while ($rc = $stmtC->fetch(PDO::FETCH_ASSOC)) {
                $dc = json_decode($rc['data'] ?? '', true);
                if ($dc && !empty($dc['id']) && empty($dc['deleted'])) $_hdrSyncCustomers[$dc['id']] = $dc;
            }
            $stmtB = $pdo->prepare("SELECT data FROM banks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $stmtB->execute([$_hdrTid]);
            while ($rb = $stmtB->fetch(PDO::FETCH_ASSOC)) {
                $db = json_decode($rb['data'] ?? '', true);
                if ($db && !empty($db['id']) && empty($db['deleted'])) $_hdrSyncBanks[$db['id']] = $db;
            }
            $stmtR = $pdo->prepare("SELECT data FROM receipts WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
            $stmtR->execute([$_hdrTid]);
            while ($rr = $stmtR->fetch(PDO::FETCH_ASSOC)) {
                $dr = json_decode($rr['data'] ?? '', true);
                if ($dr && empty($dr['deleted']) && (!empty($dr['voucherNo']) || !empty($dr['id']))) {
                    $k = $dr['voucherNo'] ?? $dr['id'];
                    $_hdrSyncReceipts[$k] = $dr;
                }
            }
            $_hdrSyncSig = md5(count($_hdrSyncCustomers) . ':' . count($_hdrSyncBanks) . ':' . count($_hdrSyncReceipts) . ':' . implode(',', array_keys($_hdrSyncReceipts)));
        } else {
            $_hdrSigCacheFile = sys_get_temp_dir() . '/magaies_hdr_sig_t' . (int)$_hdrTid . '.cache';
            if (is_file($_hdrSigCacheFile) && (time() - (int)@filemtime($_hdrSigCacheFile)) < 25) {
                $_hdrSyncSig = trim((string)@file_get_contents($_hdrSigCacheFile)) ?: '0';
            } else {
                $stmtSig = $pdo->prepare("SELECT (SELECT COUNT(*) FROM customers WHERE tenant_id = ? AND COALESCE(is_deleted,0)=0) AS cc, (SELECT COUNT(*) FROM banks WHERE tenant_id = ? AND COALESCE(is_deleted,0)=0) AS bc, (SELECT COUNT(*) FROM receipts WHERE tenant_id = ? AND COALESCE(is_deleted,0)=0) AS rc, (SELECT COALESCE(MAX(id),0) FROM receipts WHERE tenant_id = ?) AS rmax");
                $stmtSig->execute([$_hdrTid, $_hdrTid, $_hdrTid, $_hdrTid]);
                $sigRow = $stmtSig->fetch(PDO::FETCH_ASSOC) ?: [];
                $_hdrSyncSig = md5(($sigRow['cc'] ?? 0) . ':' . ($sigRow['bc'] ?? 0) . ':' . ($sigRow['rc'] ?? 0) . ':' . ($sigRow['rmax'] ?? 0));
                @file_put_contents($_hdrSigCacheFile, $_hdrSyncSig, LOCK_EX);
            }
        }
    }
} catch (Throwable $_eSync) {}
?>
<script id="erp-live-whatsapp-receipts-sync">
window.MG_SOVEREIGN_MESSAGES = <?= (is_file(__DIR__ . '/../config/sovereign-messages-ar.json') ? trim((string)@file_get_contents(__DIR__ . '/../config/sovereign-messages-ar.json')) : '{}') ?>;
window.__MG_HDR_SYNC_BOOT = {
    tenantId: <?= (int)$_hdrTid ?>,
    syncSig: <?= json_encode($_hdrSyncSig) ?>,
    customers: <?= json_encode(array_values($_hdrSyncCustomers), JSON_UNESCAPED_UNICODE) ?>,
    banks: <?= json_encode(array_values($_hdrSyncBanks), JSON_UNESCAPED_UNICODE) ?>,
    receipts: <?= json_encode(array_values($_hdrSyncReceipts), JSON_UNESCAPED_UNICODE) ?>,
    universalUiSrc: 'js/elsajana-universal-ui-2027.js?v=<?= @filemtime(__DIR__ . '/../js/elsajana-universal-ui-2027.js') ?: 'v19' ?>'
};
</script>
<script defer src="js/elsajana-universal-ui-2027.js?v=<?= @filemtime(__DIR__ . '/../js/elsajana-universal-ui-2027.js') ?: 'v19' ?>"></script>
<script defer src="js/header-widgets-2027.js?v=<?= @filemtime(__DIR__ . '/../js/header-widgets-2027.js') ?: '2027.1' ?>"></script>
<script>
        // 3-Tier Modular Package Matrix & Device Access Lock (Mobile / Desktop)
        window.MAGAIES_TENANT_PACKAGE = <?= json_encode($tenantPkgMatrix, JSON_UNESCAPED_UNICODE) ?>;
        (function(){
            const pkg = window.MAGAIES_TENANT_PACKAGE || {};
            const isSuper = <?= $isSaasSuperBypass ? 'true' : 'false' ?>;
            if (isSuper) return;
            const path = (location.pathname || '').toLowerCase();
            const isMobileUa = /android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini|mobile|mobi/i.test(navigator.userAgent || '');
            const isSmallTouch = (window.innerWidth <= 820 && ('ontouchstart' in window || navigator.maxTouchPoints > 0));
            const isMobileDev = isMobileUa || isSmallTouch;
            let lockTitle = '', lockMsg = '';
            if (pkg.device_access === 'mobile_only' && !isMobileDev) {
                lockTitle = '📱 نسخة الجوال فقط';
                lockMsg = 'اشتراك هذه المؤسسة مخصص لنسخة الجوال فقط. يرجى الدخول من هاتفك المحمول أو التواصل مع الإدارة لترقية الباقة وفتح نسخة اللابتوب.';
            } else if (pkg.device_access === 'desktop_only' && isMobileDev) {
                lockTitle = '💻 نسخة اللابتوب فقط';
                lockMsg = 'اشتراك هذه المؤسسة مخصص لنسخة اللابتوب والكمبيوتر فقط. يرجى الدخول من اللابتوب أو التواصل مع الإدارة لتفعيل نسخة الجوال.';
            }
            const rLvl = Number(pkg.reports_level || 3), oLvl = Number(pkg.ops_level || 3), aLvl = Number(pkg.alerts_level || 3);
            if (!lockTitle) {
                if (rLvl < 3 && /(balance-sheet|income-statement|financial-statements|ai-financial|profit-loss|executive)/.test(path)) {
                    lockTitle = '📊 التقارير — المستوى الثالث';
                    lockMsg = 'هذه الشاشة ضمن باقة التقارير (المستوى 3 — الميزانية والتحليل الشامل). يرجى ترقية مستوى التقارير من إدارة النظام.';
                } else if (rLvl < 2 && /(smart_inventory_report|ledger|trial-balance|aging|cash-flow|tax-report)/.test(path)) {
                    lockTitle = '📊 التقارير — المستوى الثاني';
                    lockMsg = 'هذه الشاشة ضمن باقة التقارير (المستوى 2 — المتقدم). يرجى ترقية مستوى التقارير من إدارة النظام.';
                } else if (oLvl < 3 && /(balances_modern_hub|auto-reconcil|ai_goods_advisor)/.test(path)) {
                    lockTitle = '⚙️ العمليات — المستوى الثالث';
                    lockMsg = 'هذه الشاشة ضمن باقة العمليات (المستوى 3 — الأتمتة والمقاصة الكاملة). يرجى ترقية مستوى العمليات من إدارة النظام.';
                } else if (oLvl < 2 && /(smart-logistics|bank-reconciliation|checks-cycle|sales-delivery|purchase-receipt)/.test(path)) {
                    lockTitle = '⚙️ العمليات — المستوى الثاني';
                    lockMsg = 'هذه الشاشة ضمن باقة العمليات (المستوى 2 — اللوجستيات والمطابقة البنكية). يرجى ترقية مستوى العمليات من إدارة النظام.';
                } else if (Number(pkg.reports_ai ?? 1) === 0 && /(ai-financial|ai_report|ai_goods_advisor)/.test(path)) {
                    lockTitle = '🤖 الذكاء الاصطناعي للتقارير غير مفعل';
                    lockMsg = 'باقتك الحالية لا تشمل الذكاء الاصطناعي للتقارير. يرجى تفعيله من إدارة النظام.';
                }
            }
            if (lockTitle) {
                const renderLock = () => {
                    if (document.getElementById('magaies-pkg-lock-overlay')) return;
                    const ov = document.createElement('div');
                    ov.id = 'magaies-pkg-lock-overlay';
                    ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.97);backdrop-filter:blur(14px);display:flex;align-items:center;justify-content:center;padding:20px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
                    ov.innerHTML = `<div style="max-width:480px;width:100%;background:linear-gradient(145deg,#0f172a,#1e293b);border:2px solid #38bdf8;border-radius:20px;padding:28px;text-align:center;color:#f8fafc;box-shadow:0 24px 60px rgba(0,0,0,0.75);"><div style="font-size:2.4rem;margin-bottom:10px;">🔒</div><h2 style="margin:0 0 10px;font-size:1.35rem;font-weight:900;color:#7dd3fc;">${lockTitle}</h2><p style="margin:0 0 22px;font-size:0.98rem;line-height:1.75;color:#cbd5e1;">${lockMsg}</p><div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;"><a href="alsaytara-packages.php" style="padding:10px 18px;border-radius:10px;border:1.5px solid #10b981;background:linear-gradient(135deg,#059669,#10b981);color:#fff;font-weight:900;text-decoration:none;">⚡ ترقية وفتح الآن</a><button type="button" onclick="history.length>1?history.back():(location.href='magaiees_unified_dashboard.php')" style="padding:10px 18px;border-radius:10px;border:1px solid #38bdf8;background:rgba(56,189,248,0.15);color:#7dd3fc;font-weight:900;cursor:pointer;">↩️ رجوع</button><button type="button" onclick="location.href='login.php?logout=1'" style="padding:10px 18px;border-radius:10px;border:1px solid #f43f5e;background:rgba(244,63,94,0.18);color:#fda4af;font-weight:900;cursor:pointer;">🚪 تسجيل خروج</button></div></div>`;
                    document.body.appendChild(ov);
                };
                if (document.body) renderLock(); else document.addEventListener('DOMContentLoaded', renderLock);
            }
        })();
</script>
<script src="js/coa-global-bridge.js?v=<?= @filemtime(__DIR__ . '/../js/coa-global-bridge.js') ?: '2027.1' ?>" defer></script>
<?php if (in_array(strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), ['localhost', '127.0.0.1', 'localhost:80', 'localhost:8080'], true) && file_exists(__DIR__ . '/../config.local.sim.js')): ?>
<script src="config.local.sim.js?v=<?= @filemtime(__DIR__ . '/../config.local.sim.js') ?: '1' ?>"></script>
<?php endif; ?>
<!-- STRICT 2G LAZY RULE: universal-export, entity-smart-ai-context & global-professor-ai-chat load strictly on demand -->


