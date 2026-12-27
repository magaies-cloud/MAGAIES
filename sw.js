/**
 * AL-SAYTARA SOVEREIGN ERP 2027 - PRODUCTION PWA SERVICE WORKER (V95 CLEAN)
 * - Offline-First App Shell + Zero Stale Cross-Tenant Cache
 */

const CACHE_NAME = 'saytara-sovereign-v2027-12-27-ledger-chrome25-v178';
const PREFETCH_CACHE = 'saytara-prefetch-warm-v1';
const PREFETCH_TTL_MS = 20000;
const OFFLINE_PAGE_URL = './offline.html';

// Precache core App Shell (Desktop + Mobile) so CSS/JS/Fonts load in 0ms on every navigation.
const PRECACHE_ASSETS = [
    OFFLINE_PAGE_URL,
    './manifest.json',
    './assets/alsaytara-glow-192.png',
    './assets/alsaytara-glow-512.png',
    './assets/alsaytara-glow-maskable-512.png',
    './assets/alsaytara-glow-2027.ico',
    './assets/favicon.ico',
    './js/saytara-auto-install-2027.js',
    './css/local-fonts.css',
    './css/design-system.css',
    './css/theme.css',
    './css/components.css',
    './css/header-shell-2027.css',
    './css/screens/dashboard-core-2027.css',
    './css/magaiees-royal-buttons.css',
    './css/ophthalmic-ergonomics-2027.css',
    './css/tailwind.min.css',
    './css/all.min.css',
    './css/mobile-suite.css',
    './css/featherweight-layers-2027.css',
    './css/mobile-light-bold-2027.css',
    './js/lang.js',
    './js/lang-6pack.js',
    './js/header-core-early-2027.js',
    './js/header-widgets-2027.js',
    './js/coa-global-bridge.js',
    './js/magaies-offline-sync.js',
    './js/elsajana-universal-ui-2027.js',
    './js/lazy-on-demand-2027.js',
    './js/lazy-assets-2027.js',
    './js/delta-sync-client.js',
    './js/inventory-rules-2027.js',
    './js/ai-risk-radar-2027.js',
    './js/print-governance.js',
    './js/mobile-offline-pro-2027.js',
    './js/mobile-ai-automation-2027.js',
    './js/mobile-gov-bourse-2027.js',
    './js/mobile-top-chrome-2027.js',
    './js/mobile-actions-bridge-2027.js',
    './js/mobile-worldclass-suite-2027.js',
    './js/sovereign-biometric-guard-2027.js',
    './js/mobile-voice-command-2027.js',
    './js/sovereign-guardian-hud-2027.js',
    './js/mobile-suite.js'
];

function isValidCacheableResponse(res, requireHtml = false) {
    if (!res || res.status !== 200) return false;
    if (res.redirected) return false;
    if (res.url && (res.url.includes('login.php') || res.url.includes('logout='))) return false;
    if (requireHtml) {
        const ct = (res.headers && res.headers.get('content-type')) ? res.headers.get('content-type').toLowerCase() : '';
        if (ct && !ct.includes('text/html')) return false;
    }
    return true;
}

async function storeInCache(cache, assetUrl, res) {
    if (!isValidCacheableResponse(res)) return;
    try {
        const fullUrl = new URL(assetUrl, self.registration.scope);
        const cleanUrl = fullUrl.origin + fullUrl.pathname;
        await cache.put(assetUrl, res.clone());
        if (cleanUrl !== fullUrl.href) {
            await cache.put(cleanUrl, res.clone());
        }
    } catch (e) {}
}

// Install Event: Fetch fresh assets from server (bypassing stale disk cache)
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(async (cache) => {
            await Promise.allSettled(
                PRECACHE_ASSETS.map(async (assetUrl) => {
                    try {
                        const res = await fetch(assetUrl, { cache: 'reload', credentials: 'same-origin' });
                        await storeInCache(cache, assetUrl, res);
                    } catch (e) {}
                })
            );
        }).then(() => self.skipWaiting())
    );
});

// Activate Event: Clear Legacy Caches & Claim Clients Immediately + Flush Any Pending Offline Outbox
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        }).then(() => self.clients.claim()).then(() => {
            return flushIndexedDBOutboxInSW().catch(() => {});
        })
    );
});

// Helper: Fetch with timeout for fast offline fallback on cold start
function fetchWithTimeout(request, timeoutMs = 8000) {
    return new Promise((resolve, reject) => {
        if (self.navigator && self.navigator.onLine === false) {
            return reject(new Error('Device is offline'));
        }
        const timer = setTimeout(() => reject(new Error('Network timeout')), timeoutMs);
        fetch(request, { cache: 'no-cache' })
            .then((response) => {
                clearTimeout(timer);
                resolve(response);
            })
            .catch((err) => {
                clearTimeout(timer);
                reject(err);
            });
    });
}

async function findBestCachedPage(request, url) {
    const direct =
        (await caches.match(request)) ||
        (await caches.match(request, { ignoreSearch: true })) ||
        (await caches.match(url.origin + url.pathname, { ignoreSearch: true }));
    if (direct) return direct;

    // Cross-match paired equivalents (e.g. mobile-voucher.php <-> mobile-voucher.html, mobile-dashboard.php <-> mobile-suite.html)
    const path = url.pathname;
    const scopeBase = self.registration.scope.replace(/\/$/, '');
    if (path.endsWith('mobile-voucher.php') || path.endsWith('mobile-voucher.html')) {
        const vMatch =
            (await caches.match(scopeBase + '/mobile-voucher.php', { ignoreSearch: true })) ||
            (await caches.match(scopeBase + '/mobile-voucher.html', { ignoreSearch: true }));
        if (vMatch) return vMatch;
    }

    // Only fallback to dashboard shell if the root or dashboard itself was requested
    if (path.endsWith('magaiees_unified_dashboard.php') || path.endsWith('mobile-dashboard.php')) {
        const ua = request.headers.get('user-agent') || '';
        const isMobileUA = /Android|iPhone|iPad|iPod|Mobile/i.test(ua) || path.includes('mobile');
        if (isMobileUA) {
            return (
                (await caches.match(scopeBase + '/mobile-suite.html', { ignoreSearch: true })) ||
                (await caches.match(scopeBase + '/mobile-dashboard.php', { ignoreSearch: true }))
            );
        } else {
            return await caches.match(scopeBase + '/magaiees_unified_dashboard.php', { ignoreSearch: true });
        }
    }
    return null;
}

// Fetch Event: Instant App-Shell with Version-Aware Asset Caching + Opportunistic Outbox Sync
self.addEventListener('fetch', (event) => {
    const request = event.request;

    // ظپط­طµ ط§ظ†طھظ‡ط§ط²ظٹ طµط§ظ…طھ (ظƒظ„ 5 ط«ظˆط§ظ†ظچ) ظ„ط±ظپط¹ ط£ظٹ ط­ط±ظƒط§طھ ط£ظˆظپظ„ط§ظٹظ† ظ…ط¹ظ„ظ‚ط© ظپظٹ IndexedDB ط¨ظ…ط¬ط±ط¯ ظ…ط±ظˆط± ط£ظٹ ظ†ط´ط§ط· ط´ط¨ظƒظٹ
    if (self.navigator && self.navigator.onLine !== false && !_swSyncInProgress) {
        const nowMs = Date.now();
        if (nowMs - _lastSwOpportunisticCheck > 5000 && !request.url.includes('sync_offline_batch')) {
            _lastSwOpportunisticCheck = nowMs;
            event.waitUntil(flushIndexedDBOutboxInSW().catch(() => {}));
        }
    }

    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    const isNavigation = request.mode === 'navigate' || (request.headers.get('accept') || '').includes('text/html');
    const isSaasOrApi =
        url.pathname.includes('/api/') ||
        url.pathname.includes('api_index') ||
        url.pathname.includes('api_saas_auth') ||
        url.pathname.includes('saas-admin.php') ||
        url.pathname.includes('sync_queue') ||
        url.searchParams.has('netcheck') ||
        url.searchParams.has('api_call') ||
        url.searchParams.has('api') ||
        url.searchParams.has('action') ||
        url.searchParams.get('live') === '1';

    if (isSaasOrApi && (!isNavigation || url.pathname.includes('saas-admin.php'))) {
        return;
    }

    // On localhost / 127.0.0.1, NEVER intercept with SW cache — let browser perform native live network fetches
    if (url.hostname === 'localhost' || url.hostname === '127.0.0.1') {
        return;
    }

async function getCleanOfflineResponse() {
    try {
        const scopeBase = self.registration.scope.replace(/\/$/, '');
        const cachedOffline =
            (await caches.match(OFFLINE_PAGE_URL, { ignoreSearch: true })) ||
            (await caches.match(scopeBase + '/offline.html', { ignoreSearch: true }));
        if (cachedOffline) {
            return new Response(cachedOffline.body, {
                status: 200,
                headers: { 'Content-Type': 'text/html; charset=UTF-8', 'Cache-Control': 'no-store' }
            });
        }
    } catch (e) {}
    const html = '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>\u0627\u0644\u0633\u064a\u0637\u0631\u0629 ERP - \u0644\u0627 \u064a\u0648\u062c\u062f \u0625\u0646\u062a\u0631\u0646\u062a</title></head><body style="background:#04091a;color:#f8fafc;font-family:system-ui,Tahoma,Arial,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;text-align:center"><div style="max-width:420px;width:100%;background:#0f172a;border:2px solid #38bdf8;border-radius:24px;padding:32px 24px;box-shadow:0 24px 60px rgba(0,0,0,.5)"><div style="font-size:20px;font-weight:900;color:#fca5a5;margin-bottom:10px">\u0644\u0627 \u064a\u0648\u062c\u062f \u0627\u062a\u0635\u0627\u0644 \u0628\u0627\u0644\u0625\u0646\u062a\u0631\u0646\u062a</div><p style="font-size:14px;color:#cbd5e1;line-height:1.8;margin:0 0 22px">\u0627\u0646\u0642\u0637\u0639 \u0627\u0644\u0627\u062a\u0635\u0627\u0644 \u0628\u0627\u0644\u0634\u0628\u0643\u0629 \u062d\u0627\u0644\u064a\u0627\u064b. \u064a\u0631\u062c\u0649 \u0627\u0644\u062a\u0623\u0643\u062f \u0645\u0646 \u062a\u0634\u063a\u064a\u0644 \u0627\u0644\u0625\u0646\u062a\u0631\u0646\u062a \u062b\u0645 \u0627\u0644\u0636\u063a\u0637 \u0639\u0644\u0649 \u0625\u0639\u0627\u062f\u0629 \u0627\u0644\u0645\u062d\u0627\u0648\u0644\u0629.</p><button onclick="location.reload()" style="width:100%;padding:14px;border:none;border-radius:14px;background:#0284c7;color:#fff;font-size:15px;font-weight:900;cursor:pointer">\u0625\u0639\u0627\u062f\u0629 \u0627\u0644\u0645\u062d\u0627\u0648\u0644\u0629 \u0627\u0644\u0622\u0646</button></div><script>window.addEventListener("online",function(){location.reload();});</script></body></html>';
    return new Response(html, {
        status: 200,
        headers: { 'Content-Type': 'text/html; charset=UTF-8', 'Cache-Control': 'no-store' }
    });
}

    // 1. Dynamic JSON APIs & background pings (non-navigation): bypass SW cache so offline queue catches network errors
    const isApiCall =
        url.pathname.includes('/api/') ||
        url.pathname.includes('api_index') ||
        url.pathname.includes('sync_queue') ||
        url.searchParams.has('netcheck') ||
        url.searchParams.has('api_call') ||
        url.searchParams.has('api') ||
        url.searchParams.has('action') ||
        url.searchParams.get('live') === '1';

    if (isApiCall && !isNavigation) {
        return;
    }

    // Never intercept online login/logout requests with cached shells, and always purge warm prefetch cache on auth boundary
    if (url.pathname.endsWith('/login.php') || url.searchParams.has('logout')) {
        event.waitUntil(caches.delete(PREFETCH_CACHE).catch(() => {}));
        if (isNavigation) {
            event.respondWith(
                (async () => {
                    if (self.navigator && self.navigator.onLine === false) {
                        return getCleanOfflineResponse();
                    }
                    try {
                        const res = await fetchWithTimeout(request, 15000);
                        if (res && res.type === 'opaqueredirect') return res;
                        if (res && res.type !== 'opaque' && (res.status >= 500 || res.status === 408)) {
                            return getCleanOfflineResponse();
                        }
                        return res;
                    } catch (e) {
                        return getCleanOfflineResponse();
                    }
                })()
            );
        }
        return;
    }

    // 1B. Hover/PointerDown Warm Prefetch Request: fetch fresh HTML quietly and store for 20s one-time instant navigation handoff
    if (request.headers.get('X-Magaies-Prefetch') === '1' && !isNavigation && url.origin === self.location.origin && /\.php$/i.test(url.pathname)) {
        event.respondWith(
            (async () => {
                try {
                    const netRes = await fetchWithTimeout(request, 9000);
                    if (isValidCacheableResponse(netRes, true)) {
                        const headers = new Headers(netRes.headers);
                        headers.set('X-Sw-Prefetch-Ts', String(Date.now()));
                        const bodyBuf = await netRes.clone().arrayBuffer();
                        const tagged = new Response(bodyBuf, { status: netRes.status, statusText: netRes.statusText, headers });
                        const pCache = await caches.open(PREFETCH_CACHE);
                        await pCache.put(url.href, tagged);
                    }
                    return new Response('', { status: 204 });
                } catch (e) {
                    return new Response('', { status: 204 });
                }
            })()
        );
        return;
    }

    // 2. Navigation Requests: Instant 0ms Warm-Prefetch Handoff (<20s one-time) -> Network-First -> Offline Cache Fallback
    if (isNavigation && !url.searchParams.has('api') && !url.pathname.includes('/api/')) {
        event.respondWith(
            (async () => {
                // Check one-time warm prefetch cache first (<5ms instant screen switch!)
                try {
                    const pCache = await caches.open(PREFETCH_CACHE);
                    const warmed = await pCache.match(url.href);
                    if (warmed) {
                        const ts = parseInt(warmed.headers.get('X-Sw-Prefetch-Ts') || '0', 10) || 0;
                        pCache.delete(url.href).catch(() => {});
                        if (ts > 0 && (Date.now() - ts) <= PREFETCH_TTL_MS) {
                            const offlineCopy = warmed.clone();
                            caches.open(CACHE_NAME).then((cache) => {
                                cache.put(request, offlineCopy.clone());
                                cache.put(url.origin + url.pathname, offlineCopy);
                            }).catch(() => {});
                            return warmed;
                        }
                    }
                } catch (e) {}

                const isExplicitlyOffline = (self.navigator && self.navigator.onLine === false);

                if (!isExplicitlyOffline) {
                    const navTimeout = 15000;
                    const freshResponse = await fetchWithTimeout(request, navTimeout)
                        .then((networkResponse) => {
                            if (!networkResponse) return null;
                            if (networkResponse.type === 'opaqueredirect' || networkResponse.type === 'opaque') {
                                return networkResponse;
                            }
                            if (networkResponse.status >= 500 || networkResponse.status === 408) {
                                return null;
                            }
                            if (isValidCacheableResponse(networkResponse, true)) {
                                const copy1 = networkResponse.clone();
                                const copy2 = networkResponse.clone();
                                caches.open(CACHE_NAME).then((cache) => {
                                    cache.put(request, copy1);
                                    cache.put(url.origin + url.pathname, copy2);
                                });
                                return networkResponse;
                            }
                            if (networkResponse.redirected || (networkResponse.url && networkResponse.url.includes('login.php'))) {
                                return networkResponse;
                            }
                            return networkResponse;
                        })
                        .catch(() => null);

                    if (freshResponse) return freshResponse;
                }

                // Offline or network timeout: serve clean cached page if available, otherwise our saved offline.html screen
                const cachedPage = await findBestCachedPage(request, url);
                if (cachedPage) return cachedPage;

                return getCleanOfflineResponse();
            })()
        );
        return;
    }

    // 3. Static Assets (CSS, JS, Fonts, Images): Fresh Network-First for local CSS/JS when online, Cache-First for immutable media & offline
    if (
        /\.(css|js|woff2?|ttf|png|jpe?g|svg|ico|webp|json)(\?.*)?$/i.test(url.pathname) ||
        url.hostname.includes('fonts.googleapis.com') ||
        url.hostname.includes('fonts.gstatic.com') ||
        url.hostname.includes('cdnjs.cloudflare.com') ||
        url.hostname.includes('cdn.tailwindcss.com') ||
        url.hostname.includes('unpkg.com')
    ) {
        const isLocalCodeAsset = (url.origin === self.location.origin) && /\.(css|js|json)(\?.*)?$/i.test(url.pathname);
        const isVersionedAsset = url.search.includes('v=');
        event.respondWith(
            (async () => {
                if (self.navigator && self.navigator.onLine === false) {
                    const offlineExact = await caches.match(request);
                    if (offlineExact) return offlineExact;
                    const offlineCached = await caches.match(request, { ignoreSearch: true });
                    if (offlineCached) return offlineCached;
                    return new Response('', { status: 408 });
                }

                // Versioned (?v=...) CSS/JS/Media: Cache-First (0ms, 0 bytes on 2G!)
                if (isVersionedAsset) {
                    const cachedVer = await caches.match(request);
                    if (cachedVer) return cachedVer;
                }

                // Unversioned local CSS/JS/JSON: Stale-While-Revalidate (instant cache hit, quiet refresh on fast networks)
                if (isLocalCodeAsset && !isVersionedAsset) {
                    const cachedUnver = await caches.match(request);
                    if (cachedUnver) {
                        const conn = self.navigator && self.navigator.connection;
                        const skipBg = !!(conn && (conn.saveData || /2g/i.test(conn.effectiveType || '')));
                        if (!skipBg) {
                            fetchWithTimeout(request, 2500).then((netRes) => {
                                if (isValidCacheableResponse(netRes)) {
                                    caches.open(CACHE_NAME).then((cache) => storeInCache(cache, request.url, netRes));
                                }
                            }).catch(() => {});
                        }
                        return cachedUnver;
                    }
                }

                const exactCached = await caches.match(request);
                if (exactCached) {
                    return exactCached;
                }

                try {
                    const networkResponse = await fetchWithTimeout(request, 6500);
                    if (isValidCacheableResponse(networkResponse)) {
                        const copy = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => storeInCache(cache, request.url, copy));
                        return networkResponse;
                    }
                    const cachedOk = (await caches.match(request, { ignoreSearch: true })) || (await caches.match(url.origin + url.pathname, { ignoreSearch: true }));
                    if (cachedOk) return cachedOk;
                    return networkResponse;
                } catch (e) {
                    const fallbackCached = (await caches.match(request, { ignoreSearch: true })) || (await caches.match(url.origin + url.pathname, { ignoreSearch: true }));
                    if (fallbackCached) return fallbackCached;
                    return new Response('', { status: 408 });
                }
            })()
        );
        return;
    }
});

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// ًںڑ€ ظ…ط­ط±ظƒ ط§ظ„ظ…ط²ط§ظ…ظ†ط© ط§ظ„ط°ط§طھظٹط© ظپظٹ ط§ظ„ط®ظ„ظپظٹط© ط¨ط¯ظˆظ† ظپطھط­ ط§ظ„طھط·ط¨ظٹظ‚ (Zero-UI Autonomous Background Sync)
// ظٹظ‚ط±ط£ ط§ظ„ط­ط±ظƒط§طھ ط§ظ„ظ…ط¹ظ„ظ‚ط© ظ…ظ† IndexedDB ظˆظٹط±ظپط¹ظ‡ط§ ظ…ط¨ط§ط´ط±ط© ط¥ظ„ظ‰ MariaDB ظپظˆط± ط¹ظˆط¯ط© ط§ظ„ط¥ظ†طھط±ظ†طھ
// ط­طھظ‰ ظ„ظˆ ظƒط§ظ† ط§ظ„ظ…ط³طھط®ط¯ظ… ظ†ط§ط¦ظ…ط§ظ‹ ط£ظˆ ط§ظ„ظ‡ط§طھظپ ظ…ظ‚ظپظ„ط§ظ‹ ظˆط§ظ„طھط·ط¨ظٹظ‚ ظ…ط؛ظ„ظ‚ط§ظ‹ ط¨ط§ظ„ظƒط§ظ…ظ„
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
let _swSyncInProgress = false;
let _lastSwOpportunisticCheck = 0;

function openSwIDB() {
    return new Promise((resolve) => {
        if (typeof indexedDB === 'undefined') return resolve(null);
        try {
            const req = indexedDB.open('MagaiesOfflineIDB_v1', 2);
            req.onupgradeneeded = (e) => {
                const db = e.target.result;
                if (!db.objectStoreNames.contains('outbox')) {
                    db.createObjectStore('outbox', { keyPath: 'id' });
                }
                if (!db.objectStoreNames.contains('meta')) {
                    db.createObjectStore('meta', { keyPath: 'key' });
                }
                if (!db.objectStoreNames.contains('synced_ack')) {
                    db.createObjectStore('synced_ack', { keyPath: 'offline_id' });
                }
            };
            req.onsuccess = (e) => resolve(e.target.result);
            req.onerror = () => resolve(null);
        } catch (err) {
            resolve(null);
        }
    });
}

async function flushIndexedDBOutboxInSW() {
    if (_swSyncInProgress) return false;
    if (self.navigator && self.navigator.onLine === false) return false;

    _swSyncInProgress = true;
    try {
        const db = await openSwIDB();
        if (!db) return false;

        const scopeBase = self.registration.scope.replace(/\/$/, '');

        // 1. ظپط­طµ ظˆط±ظپط¹ ط£ظٹ طھط¹ط¯ظٹظ„ط§طھ ظ…ط¹ظ„ظ‚ط© ظ…ظ† ط´ط§ط´ط§طھ ط§ظ„ظ†ط¸ط§ظ… ط§ظ„ط´ط§ظ…ظ„ط© (js/app.js -> cloud_push_outbox)
        const cloudOutbox = await new Promise((resolve) => {
            try {
                const tx = db.transaction(['meta'], 'readonly');
                const req = tx.objectStore('meta').get('cloud_push_outbox');
                req.onsuccess = () => resolve(req.result || null);
                req.onerror = () => resolve(null);
            } catch (e) { resolve(null); }
        });

        if (cloudOutbox && cloudOutbox.payload && cloudOutbox.auth_token) {
            try {
                const pushUrl = scopeBase + '/api_index.php/sync/push?token=' + encodeURIComponent(cloudOutbox.auth_token);
                const cRes = await fetch(pushUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + cloudOutbox.auth_token
                    },
                    credentials: 'include',
                    body: JSON.stringify(cloudOutbox.payload)
                });
                if (cRes && cRes.ok) {
                    await new Promise((resolve) => {
                        try {
                            const tx = db.transaction(['meta'], 'readwrite');
                            tx.objectStore('meta').delete('cloud_push_outbox');
                            tx.oncomplete = () => resolve(true);
                            tx.onerror = () => resolve(false);
                        } catch (e) { resolve(false); }
                    });
                    const openClients = await self.clients.matchAll({ includeUncontrolled: true });
                    openClients.forEach((c) => c.postMessage({ type: 'CLOUD_PUSH_COMPLETED_BY_SW' }));
                }
            } catch (cErr) {
                console.warn('[SW BackgroundSync] Cloud push deferred:', cErr && cErr.message ? cErr.message : cErr);
            }
        }

        // 2. ظپط­طµ ظˆط±ظپط¹ ط·ط§ط¨ظˆط± ط§ظ„ط­ط±ظƒط§طھ ط§ظ„ظ…ظˆط­ط¯ ظˆط§ظ„ط³ظ†ط¯ط§طھ ظˆط§ظ„ظ…ط¨ظٹط¹ط§طھ ظˆط§ظ„ظ…ط´طھط±ظٹط§طھ (MagaiesOffline -> outbox)
        const items = await new Promise((resolve) => {
            try {
                const tx = db.transaction(['outbox'], 'readonly');
                const req = tx.objectStore('outbox').getAll();
                req.onsuccess = () => resolve(req.result || []);
                req.onerror = () => resolve([]);
            } catch (e) { resolve([]); }
        });

        if (!Array.isArray(items) || items.length === 0) {
            // ط­طھظ‰ ظ„ظˆ ظƒط§ظ† IndexedDB ظپط§ط±ط؛ط§ظ‹طŒ ظ†ط±ط³ظ„ ط¥ط´ط§ط±ط© ظ„ط£ظٹ ظ†ط§ظپط°ط© ظ…ظپطھظˆط­ط© ط¥ظ† ظˆط¬ط¯طھ
            const openClients = await self.clients.matchAll({ includeUncontrolled: true });
            openClients.forEach((c) => c.postMessage({ type: 'TRIGGER_OFFLINE_SYNC' }));
            return true;
        }

        const meta = await new Promise((resolve) => {
            try {
                const tx = db.transaction(['meta'], 'readonly');
                const req = tx.objectStore('meta').get('sync_context');
                req.onsuccess = () => resolve(req.result || {});
                req.onerror = () => resolve({});
            } catch (e) { resolve({}); }
        });

        const syncUrl = scopeBase + '/api/mirror_sync.php?action=sync_offline_batch';

        const headers = { 'Content-Type': 'application/json' };
        if (meta && meta.auth_token) {
            headers['X-Auth-Token'] = meta.auth_token;
        }

        const res = await fetch(syncUrl, {
            method: 'POST',
            headers: headers,
            credentials: 'include',
            body: JSON.stringify({
                items: items,
                device_code: (meta && meta.device_code) ? meta.device_code : '1',
                tenant_id: (meta && meta.tenant_id) ? meta.tenant_id : '12',
                auth_token: (meta && meta.auth_token) ? meta.auth_token : '',
                source: 'service_worker_background'
            })
        });

        if (!res || !res.ok) {
            throw new Error('SW sync HTTP ' + (res ? res.status : 'failed'));
        }

        const out = await res.json();
        if (out && out.success && Array.isArray(out.synced)) {
            const outboxMap = {};
            items.forEach((it) => {
                if (it && it.offline_id) outboxMap[String(it.offline_id)] = it;
            });
            // ظ…ط³ط­ ط§ظ„ط­ط±ظƒط§طھ ط§ظ„ظ…ط±ظپظˆط¹ط© ظ…ظ† outbox ظˆطھط³ط¬ظٹظ„ظ‡ط§ ظپظٹ synced_ack ظ„طھطھط­ط¯ط« ط§ظ„ط´ط§ط´ط§طھ ظ„ط§ط­ظ‚ط§ظ‹ ط¯ظˆظ† ط¥ط¹ط§ط¯ط© ط±ظپط¹
            await new Promise((resolve) => {
                try {
                    const tx = db.transaction(['outbox', 'synced_ack'], 'readwrite');
                    const outboxStore = tx.objectStore('outbox');
                    const ackStore = tx.objectStore('synced_ack');
                    out.synced.forEach((sItem) => {
                        if (sItem && sItem.offline_id) {
                            const orig = outboxMap[String(sItem.offline_id)] || {};
                            if (orig.id !== undefined) outboxStore.delete(orig.id);
                            else outboxStore.delete(String(sItem.offline_id));
                            const p = orig.payload || sItem.record || {};
                            const party = p.customerName || p.customer || p.supplierName || p.supplier ||
                                ((p.fromAccountName || p.fromAccount) && (p.toAccountName || p.toAccount)
                                    ? `${p.fromAccountName || p.fromAccount} â‍” ${p.toAccountName || p.toAccount}`
                                    : (p.toAccountName || p.fromAccountName || ''));
                            const amount = Number(p.amountLocal || p.total || p.netTotal || p.amount || 0);
                            ackStore.put({
                                offline_id: String(sItem.offline_id),
                                real_id: String(sItem.real_id || sItem.offline_id),
                                type: sItem.type || orig.type || 'sales',
                                created_at: orig.created_at || p.createdAt || p.date || new Date().toISOString(),
                                synced_at: sItem.synced_at || new Date().toISOString(),
                                sync_mode: 'background_sw',
                                amount: amount,
                                party: String(party || ''),
                                idempotency_key: (sItem.record && sItem.record.idempotencyKey) ? sItem.record.idempotencyKey : (orig.idempotency_key || ''),
                                record: sItem.record || null
                            });
                        }
                    });
                    tx.oncomplete = () => resolve(true);
                    tx.onerror = () => resolve(false);
                } catch (e) { resolve(false); }
            });

            // ط¥ط¹ظ„ط§ظ… ط£ظٹ ظ†ط§ظپط°ط© ظ…ظپطھظˆط­ط© ط¨طھط­ط¯ظٹط« ط£ط±ظ‚ط§ظ…ظ‡ط§ ظپظˆط±ط§ظ‹
            const clients = await self.clients.matchAll({ includeUncontrolled: true });
            clients.forEach((client) => {
                client.postMessage({
                    type: 'OFFLINE_SYNC_COMPLETED_BY_SW',
                    synced: out.synced
                });
            });

            // إظهار إشعار على شاشة القفل لطمأنة المستخدم أن الحركات ارتفعت تلقائياً
            try {
                if (self.Notification && self.Notification.permission === 'granted' && out.synced.length > 0) {
                    const count = out.synced.length;
                    const first = out.synced[0];
                    const docInfo = first ? ` (#${first.real_id || first.offline_id})` : '';
                    await self.registration.showNotification('🟢 السيطرة ERP: تم رفع الحركات تلقائياً', {
                        body: `تم في الخلفية ترحيل واعتماد ${count} حركة أوفلاين إلى قاعدة البيانات بنجاح${docInfo} دون الحاجة لفتح التطبيق.`,
                        icon: './assets/icon-192.png',
                        badge: './assets/icon-192.png',
                        tag: 'magaiees-bg-sync-success',
                        renotify: false,
                        data: { url: './mobile-suite.html' }
                    });
                }
            } catch (e) {}

            return true;
        }
        return false;
    } catch (err) {
        console.warn('[SW BackgroundSync] Deferred until stable connection:', err && err.message ? err.message : err);
        throw err; // ط¥ط±ط¬ط§ط¹ ط§ظ„ط®ط·ط£ ظ„ظٹط¹ظٹط¯ ظ†ط¸ط§ظ… طھط´ط؛ظٹظ„ ط§ظ„ظ‡ط§طھظپ (OS) ط§ظ„ظ…ط­ط§ظˆظ„ط© طھظ„ظ‚ط§ط¦ظٹط§ظ‹ ط¹ظ†ط¯ ط§ط³طھظ‚ط±ط§ط± ط§ظ„ط´ط¨ظƒط©
    } finally {
        _swSyncInProgress = false;
    }
}

// Warm-cache & instant sync message handler
self.addEventListener('message', (event) => {
    if (!event.data) return;

    if (event.data.type === 'SW_SYNC_NOW') {
        event.waitUntil(flushIndexedDBOutboxInSW().catch(() => {}));
        return;
    }

    if (event.data.type === 'WARM_OFFLINE_CACHE') {
        const urls = Array.isArray(event.data.urls) ? event.data.urls : PRECACHE_ASSETS;
        const token = event.data.token || '';
        const fetchOpts = { credentials: 'same-origin' };
        if (token) {
            fetchOpts.headers = { 'X-Auth-Token': token };
        }
        event.waitUntil(
            Promise.allSettled([
                flushIndexedDBOutboxInSW().catch(() => {}),
                caches.open(CACHE_NAME).then(async (cache) => {
                    for (const u of urls) {
                        try {
                            const hit = await cache.match(u, { ignoreSearch: true });
                            if (!hit) {
                                const res = await fetch(u, fetchOpts);
                                await storeInCache(cache, u, res);
                            }
                        } catch (e) {}
                    }
                })
            ])
        );
    }
});

// 1. OS-Level Background Sync Event: ظٹط¹ظ…ظ„ طھظ„ظ‚ط§ط¦ظٹط§ظ‹ ظپظˆط± ط¹ظˆط¯ط© ط§ظ„ط¥ظ†طھط±ظ†طھ ظ„ظ„ظ‡ط§طھظپ ط­طھظ‰ ظˆط§ظ„طھط·ط¨ظٹظ‚ ظ…ط؛ظ„ظ‚ طھظ…ط§ظ…ط§ظ‹
self.addEventListener('sync', (event) => {
    if (event.tag === 'sync-offline-outbox' || event.tag.startsWith('sync-offline')) {
        event.waitUntil(flushIndexedDBOutboxInSW());
    }
});

// 2. Periodic Background Sync Event: ظپط­طµ ط¯ظˆط±ظٹ ظپظٹ ط§ظ„ط®ظ„ظپظٹط© ظ„ط±ظپط¹ ط£ظٹ ط­ط±ظƒط§طھ ظ…ط¹ظ„ظ‚ط©
self.addEventListener('periodicsync', (event) => {
    if (event.tag === 'periodic-offline-outbox' || event.tag.startsWith('periodic-offline')) {
        event.waitUntil(flushIndexedDBOutboxInSW().catch(() => {}));
    }
});

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// ًں”” Web Push Event: Triggers when notification arrives while phone is locked
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
self.addEventListener('push', (event) => {
    console.log('[SW Push] Background push event received:', event);
    let payload = {
        title: '🔔 إشعار فوري: السيطرة ERP',
        body: 'تنبيه تنفيذي جديد يتطلب انتباهك على شاشة الجوال',
        icon: './assets/icon-192.png',
        badge: './assets/icon-192.png',
        tag: 'magaiees-alert-' + Date.now(),
        data: { url: './mobile-dashboard.php?tab=approvals' }
    };

    if (event.data) {
        try {
            const json = event.data.json();
            payload = Object.assign(payload, json);
        } catch (e) {
            payload.body = event.data.text() || payload.body;
        }
    }

    const options = {
        body: payload.body,
        icon: payload.icon || './assets/icon-192.png',
        badge: payload.badge || './assets/icon-192.png',
        tag: payload.tag || 'magaiees-push',
        renotify: true,
        requireInteraction: true,
        vibrate: [300, 100, 300, 100, 400],
        data: payload.data || { url: './mobile-dashboard.php' },
        actions: [
            { action: 'open', title: 'عرض في السيطرة 🚀' },
            { action: 'dismiss', title: 'تجاهل' }
        ]
    };

    event.waitUntil(
        Promise.allSettled([
            flushIndexedDBOutboxInSW().catch(() => {}),
            self.registration.showNotification(payload.title, options)
        ])
    );
});

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// ًں“² Notification Click Event: When user taps the lockscreen notification
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    if (event.action === 'dismiss') return;

    const targetUrl = event.notification.data?.url || './mobile-dashboard.php';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (let client of windowClients) {
                if (client.url.includes('mobile-dashboard') || client.url.includes('magaiees')) {
                    return client.focus().then(() => {
                        if (typeof client.navigate === 'function') {
                            return client.navigate(targetUrl);
                        }
                    });
                }
            }
            return self.clients.openWindow(targetUrl);
        })
    );
});

// Instant Pull-to-Refresh & Auto-Update Control Channel
self.addEventListener('message', (event) => {
    const data = event && event.data;
    if (!data || typeof data !== 'object') return;
    if (data.type === 'SKIP_WAITING') {
        try { self.skipWaiting(); } catch (_) {}
    } else if (data.type === 'CLEAR_PREFETCH') {
        event.waitUntil(caches.delete(PREFETCH_CACHE).catch(() => {}));
    }
});


