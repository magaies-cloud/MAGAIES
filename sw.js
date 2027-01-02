/**
 * AL-SAYTARA SOVEREIGN ERP 2027 - ULTRA-FAST RELIABLE PWA SERVICE WORKER (v183)
 * - Never blocks real network requests on stale navigator.onLine flags
 * - Never mutates mode:'navigate' requests with { cache:'no-cache' }
 * - Never masks HTTP 500/4xx server responses as "No Internet Connection"
 * - Never stores decompressed HTML with stale Content-Encoding/Content-Length headers or double-gzipped bytes
 * - Featherweight precache (<80 KB) + per-device runtime caching (zero connection saturation)
 * - Zero 5-second IndexedDB / TRIGGER_OFFLINE_SYNC polling storms
 */

const CACHE_NAME = 'saytara-sovereign-v2027-01-01-v231';
const PREFETCH_CACHE = 'saytara-prefetch-warm-v231';
const PREFETCH_TTL_MS = 20000;
const OFFLINE_PAGE_URL = './offline.html';

// Featherweight universal precache only; per-device CSS/JS are cached on first hit.
const PRECACHE_ASSETS = [
    OFFLINE_PAGE_URL,
    './manifest-live.php',
    './assets/logo_obsidian_24k_192.png',
    './css/local-fonts.css'
];

function isValidCacheableResponse(res, requireHtml = false) {
    if (!res || res.status !== 200) return false;
    if (res.type === 'opaque' || res.type === 'opaqueredirect') return false;
    if (res.redirected) return false;
    if (res.url && (res.url.includes('login.php') || res.url.includes('logout='))) return false;
    if (requireHtml) {
        const ct = (res.headers && res.headers.get('content-type')) ? res.headers.get('content-type').toLowerCase() : '';
        if (ct && !ct.includes('text/html')) return false;
    }
    return true;
}

function isRawGzipMagic(buf) {
    if (!buf || buf.byteLength < 2) return false;
    const head = new Uint8Array(buf, 0, 2);
    return head[0] === 0x1f && head[1] === 0x8b;
}

function buildCleanHtmlResponse(sourceRes, bodyBuf, extraHeaders) {
    const headers = new Headers(sourceRes.headers);
    // arrayBuffer() is already decoded by Fetch API; strip transport encoding/length headers to prevent decoding corruption
    headers.delete('content-encoding');
    headers.delete('content-length');
    headers.delete('transfer-encoding');
    const ct = (headers.get('content-type') || '').toLowerCase();
    if (!ct || (ct.includes('text/html') && !ct.includes('charset'))) {
        headers.set('Content-Type', 'text/html; charset=UTF-8');
    }
    if (extraHeaders) {
        Object.keys(extraHeaders).forEach((k) => headers.set(k, extraHeaders[k]));
    }
    return new Response(bodyBuf, {
        status: sourceRes.status,
        statusText: sourceRes.statusText,
        headers
    });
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
    const html = '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>\u0627\u0644\u0633\u064a\u0637\u0631\u0629 ERP - \u0644\u0627 \u064a\u0648\u062c\u062f \u0627\u062a\u0635\u0627\u0644 \u0628\u0627\u0644\u0625\u0646\u062a\u0631\u0646\u062a</title></head><body style="background:#04091a;color:#f8fafc;font-family:system-ui,Tahoma,Arial,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;text-align:center"><div style="max-width:420px;width:100%;background:#0f172a;border:2px solid #38bdf8;border-radius:24px;padding:32px 24px;box-shadow:0 24px 60px rgba(0,0,0,.5)"><div style="font-size:20px;font-weight:900;color:#fca5a5;margin-bottom:10px">\u0644\u0627 \u064a\u0648\u062c\u062f \u0627\u062a\u0635\u0627\u0644 \u0628\u0627\u0644\u0625\u0646\u062a\u0631\u0646\u062a</div><p style="font-size:14px;color:#cbd5e1;line-height:1.8;margin:0 0 22px">\u062a\u0639\u0630\u0651\u0631 \u0627\u0644\u0648\u0635\u0648\u0644 \u0644\u0644\u062e\u0627\u062f\u0645 \u062d\u0627\u0644\u064a\u0627\u064b. \u062a\u0623\u0643\u062f \u0645\u0646 \u0627\u0644\u0634\u0628\u0643\u0629 \u062b\u0645 \u0627\u0636\u063a\u0637 \u0625\u0639\u0627\u062f\u0629 \u0627\u0644\u0645\u062d\u0627\u0648\u0644\u0629.</p><button onclick="location.reload()" style="width:100%;padding:14px;border:none;border-radius:14px;background:#0284c7;color:#fff;font-size:15px;font-weight:900;cursor:pointer;margin-bottom:10px">\u0625\u0639\u0627\u062f\u0629 \u0627\u0644\u0645\u062d\u0627\u0648\u0644\u0629 \u0627\u0644\u0622\u0646</button><a href="./mobile-dashboard.php" style="display:block;width:100%;padding:12px;border-radius:14px;background:#1e293b;color:#e2e8f0;font-size:14px;font-weight:800;text-decoration:none">\u0627\u0644\u0639\u0648\u062f\u0629 \u0644\u0644\u0631\u0626\u064a\u0633\u064a\u0629</a></div><script>window.addEventListener("online",function(){location.reload();});</script></body></html>';
    return new Response(html, {
        status: 200,
        headers: { 'Content-Type': 'text/html; charset=UTF-8', 'Cache-Control': 'no-store' }
    });
}

// Install Event: Featherweight precache only
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(async (cache) => {
            await Promise.allSettled(
                PRECACHE_ASSETS.map(async (assetUrl) => {
                    try {
                        const res = await fetch(assetUrl, { cache: 'no-cache', credentials: 'same-origin' });
                        await storeInCache(cache, assetUrl, res);
                    } catch (e) {}
                })
            );
        }).then(() => self.skipWaiting())
    );
});

// Activate Event: Purge ALL Legacy & Prefetch Caches & Claim Clients Immediately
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

// Abort-safe fetch with timeout. Never mutates mode:'navigate' Request objects.
function fetchWithTimeout(request, timeoutMs = 15000, isNavRequest = false) {
    return new Promise((resolve, reject) => {
        const controller = (typeof AbortController !== 'undefined') ? new AbortController() : null;
        let settled = false;
        const timer = setTimeout(() => {
            if (settled) return;
            settled = true;
            if (controller) { try { controller.abort(); } catch (_) {} }
            reject(new Error('Network timeout'));
        }, timeoutMs);

        const done = (fn, val) => {
            if (settled) return;
            settled = true;
            clearTimeout(timer);
            fn(val);
        };

        let fetchPromise;
        try {
            if (isNavRequest) {
                // Bare fetch(request) preserves native mode:'navigate', Sec-Fetch-Mode: navigate, cookies & redirects across Chrome/Safari/iOS
                fetchPromise = fetch(request);
            } else {
                const init = { cache: 'no-cache' };
                if (controller) init.signal = controller.signal;
                fetchPromise = fetch(request, init);
            }
        } catch (syncErr) {
            // Fallback for Safari/WebKit or only-if-cached requests where passing init/signal with a Request throws
            try {
                fetchPromise = fetch(request.url, {
                    method: 'GET',
                    credentials: 'same-origin',
                    redirect: 'follow',
                    cache: 'no-store'
                });
            } catch (e2) {
                return done(reject, e2);
            }
        }

        fetchPromise
            .then((response) => done(resolve, response))
            .catch((err) => done(reject, err));
    });
}

// Resilient live navigation fetch: native navigate fetch + 1 automatic clean URL retry on WebKit/transient error
async function fetchNavigationLive(request, url) {
    let firstRes = null;
    try {
        firstRes = await fetchWithTimeout(request, 18000, true);
    } catch (_) {
        firstRes = null;
    }

    // Retry once on network drop, transient gateway error (502/503/504/408), or Safari navigate quirk
    const shouldRetry = !firstRes || (
        firstRes.type !== 'opaqueredirect' &&
        firstRes.type !== 'opaque' &&
        (firstRes.status === 408 || firstRes.status === 502 || firstRes.status === 503 || firstRes.status === 504)
    );

    if (shouldRetry && url.origin === self.location.origin) {
        try {
            const retryController = (typeof AbortController !== 'undefined') ? new AbortController() : null;
            const retryTimer = retryController ? setTimeout(() => { try { retryController.abort(); } catch (_) {} }, 12000) : null;
            try {
                const retryOpts = {
                    method: 'GET',
                    credentials: 'same-origin',
                    redirect: 'follow',
                    cache: 'no-store',
                    headers: { 'Accept': 'text/html,application/xhtml+xml,*/*;q=0.9' }
                };
                if (retryController) retryOpts.signal = retryController.signal;
                const retryRes = await fetch(url.href, retryOpts);
                if (retryRes) return retryRes;
            } finally {
                if (retryTimer) clearTimeout(retryTimer);
            }
        } catch (_) {}
    }

    return firstRes;
}

async function findBestCachedPage(request, url) {
    const direct =
        (await caches.match(request)) ||
        (await caches.match(request, { ignoreSearch: true })) ||
        (await caches.match(url.origin + url.pathname, { ignoreSearch: true }));
    if (direct) return direct;

    const path = url.pathname;
    const scopeBase = self.registration.scope.replace(/\/$/, '');
    if (path.endsWith('mobile-voucher.php') || path.endsWith('mobile-voucher.html')) {
        const vMatch =
            (await caches.match(scopeBase + '/mobile-voucher.php', { ignoreSearch: true })) ||
            (await caches.match(scopeBase + '/mobile-voucher.html', { ignoreSearch: true }));
        if (vMatch) return vMatch;
    }

    if (path.endsWith('magaiees_unified_dashboard.php') || path.endsWith('mobile-dashboard.php') || path.endsWith('mobile-suite.php')) {
        const ua = request.headers.get('user-agent') || '';
        const isMobileUA = /Android|iPhone|iPad|iPod|Mobile/i.test(ua) || path.includes('mobile');
        if (isMobileUA) {
            return (
                (await caches.match(scopeBase + '/mobile-dashboard.php', { ignoreSearch: true })) ||
                (await caches.match(scopeBase + '/mobile-suite.html', { ignoreSearch: true }))
            );
        }
        return await caches.match(scopeBase + '/magaiees_unified_dashboard.php', { ignoreSearch: true });
    }
    return null;
}

// Fetch Event: Fast Network-First Navigation + Zero False Offline + Instant Static Asset Caching
self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);

    // On localhost / 127.0.0.1, let browser perform native live network fetches
    if (url.hostname === 'localhost' || url.hostname === '127.0.0.1') {
        return;
    }

    // Never intercept non-http(s) schemes (chrome-extension://, data:, blob:)
    if (url.protocol !== 'http:' && url.protocol !== 'https:') {
        return;
    }

    const isPrefetch = request.headers.get('X-Magaies-Prefetch') === '1';
    const isNavigation = !isPrefetch && (request.mode === 'navigate' || (request.headers.get('accept') || '').includes('text/html'));
    const isApiOrSaas =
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

    // 1. Dynamic JSON APIs, heartbeats & SaaS Admin: always hit network directly
    if (isApiOrSaas && (!isNavigation || url.pathname.includes('saas-admin.php'))) {
        return;
    }

    // 1A. Login / Logout: never serve cached shells and clear warm prefetch on auth boundary
    if (url.pathname.endsWith('/login.php') || url.searchParams.has('logout')) {
        event.waitUntil(caches.delete(PREFETCH_CACHE).catch(() => {}));
        if (isNavigation) {
            event.respondWith(
                (async () => {
                    const res = await fetchNavigationLive(request, url);
                    if (res) return res;
                    return getCleanOfflineResponse();
                })()
            );
        }
        return;
    }

    // 1B. Hover/PointerDown Warm Prefetch Request: fetch fresh HTML quietly and store clean UTF-8 for 20s one-time handoff
    if (isPrefetch && url.origin === self.location.origin && /\.php$/i.test(url.pathname)) {
        event.respondWith(
            (async () => {
                try {
                    const netRes = await fetchWithTimeout(request, 9000, false);
                    if (isValidCacheableResponse(netRes, true)) {
                        const bodyBuf = await netRes.clone().arrayBuffer();
                        if (!isRawGzipMagic(bodyBuf) && bodyBuf.byteLength > 0) {
                            const tagged = buildCleanHtmlResponse(netRes, bodyBuf, {
                                'X-Sw-Prefetch-Ts': String(Date.now())
                            });
                            const pCache = await caches.open(PREFETCH_CACHE);
                            await pCache.put(url.href, tagged);
                        }
                    }
                    return new Response('', { status: 204 });
                } catch (e) {
                    return new Response('', { status: 204 });
                }
            })()
        );
        return;
    }

    // 2. Navigation Requests: Warm-Prefetch (<20s) -> Live Network (always attempted!) -> Cached Page -> Offline Screen
    if (isNavigation && !url.searchParams.has('api') && !url.pathname.includes('/api/')) {
        event.respondWith(
            (async () => {
                // One-time warm prefetch cache (<5ms switch)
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

                // Always attempt live network (never trust potentially stale self.navigator.onLine === false)
                const networkResponse = await fetchNavigationLive(request, url);
                if (networkResponse) {
                    if (isValidCacheableResponse(networkResponse, true)) {
                        const cacheCopy = networkResponse.clone();
                        cacheCopy.arrayBuffer().then((buf) => {
                            if (isRawGzipMagic(buf) || buf.byteLength === 0) return;
                            const clean = buildCleanHtmlResponse(cacheCopy, buf);
                            return caches.open(CACHE_NAME).then((cache) => {
                                cache.put(request, clean.clone());
                                cache.put(url.origin + url.pathname, clean);
                            });
                        }).catch(() => {});
                    }
                    // Server responded -> return real response (never mask HTTP 4xx/5xx as "No Internet"!)
                    return networkResponse;
                }

                // True network failure (offline/unreachable): serve cached page if available, otherwise offline.html
                const cachedPage = await findBestCachedPage(request, url);
                if (cachedPage) return cachedPage;

                return getCleanOfflineResponse();
            })()
        );
        return;
    }

    // 3. Static Assets (CSS, JS, Fonts, Images): Instant Cache-First for versioned (?v=...) & Stale-While-Revalidate for unversioned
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
                // Versioned (?v=...) CSS/JS/Media: instant Cache-First
                if (isVersionedAsset) {
                    const cachedVer = await caches.match(request);
                    if (cachedVer) return cachedVer;
                }

                // Unversioned local CSS/JS/JSON: Stale-While-Revalidate
                if (isLocalCodeAsset && !isVersionedAsset) {
                    const cachedUnver = await caches.match(request);
                    if (cachedUnver) {
                        const conn = self.navigator && self.navigator.connection;
                        const skipBg = !!(conn && (conn.saveData || /2g/i.test(conn.effectiveType || '')));
                        if (!skipBg) {
                            fetchWithTimeout(request, 4000, false).then((netRes) => {
                                if (isValidCacheableResponse(netRes)) {
                                    caches.open(CACHE_NAME).then((cache) => storeInCache(cache, request.url, netRes));
                                }
                            }).catch(() => {});
                        }
                        return cachedUnver;
                    }
                }

                const exactCached = await caches.match(request);
                if (exactCached) return exactCached;

                try {
                    const networkResponse = await fetchWithTimeout(request, 9000, false);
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

// ════════════════════════════════════════════════════════════════════════
// Zero-UI Autonomous Background Sync Engine (IndexedDB Outbox -> MariaDB)
// ════════════════════════════════════════════════════════════════════════
let _swSyncInProgress = false;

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
    _swSyncInProgress = true;
    try {
        const db = await openSwIDB();
        if (!db) return false;

        const scopeBase = self.registration.scope.replace(/\/$/, '');

        // 1. Pending cloud_push_outbox from js/app.js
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
            } catch (_) {}
        }

        // 2. Pending offline transactions in outbox
        const items = await new Promise((resolve) => {
            try {
                const tx = db.transaction(['outbox'], 'readonly');
                const req = tx.objectStore('outbox').getAll();
                req.onsuccess = () => resolve(req.result || []);
                req.onerror = () => resolve([]);
            } catch (e) { resolve([]); }
        });

        // Nothing queued -> exit quietly (do NOT broadcast TRIGGER_OFFLINE_SYNC storms!)
        if (!Array.isArray(items) || items.length === 0) {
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
            headers['Authorization'] = 'Bearer ' + meta.auth_token;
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
                                    ? `${p.fromAccountName || p.fromAccount} \u2794 ${p.toAccountName || p.toAccount}`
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

            const clients = await self.clients.matchAll({ includeUncontrolled: true });
            clients.forEach((client) => {
                client.postMessage({
                    type: 'OFFLINE_SYNC_COMPLETED_BY_SW',
                    synced: out.synced
                });
            });

            try {
                if (self.Notification && self.Notification.permission === 'granted' && out.synced.length > 0) {
                    const count = out.synced.length;
                    const first = out.synced[0];
                    const docInfo = first ? ` (#${first.real_id || first.offline_id})` : '';
                    await self.registration.showNotification('🟢 السيطرة ERP: تم رفع الحركات تلقائياً', {
                        body: `تم في الخلفية ترحيل واعتماد ${count} حركة أوفلاين إلى قاعدة البيانات بنجاح${docInfo} دون الحاجة لفتح التطبيق.`,
                        icon: './assets/logo_obsidian_24k_192.png',
                        badge: './assets/logo_obsidian_24k_192.png',
                        tag: 'magaiees-bg-sync-success',
                        renotify: false,
                        data: { url: './mobile-dashboard.php' }
                    });
                }
            } catch (e) {}

            return true;
        }
        return false;
    } catch (err) {
        throw err;
    } finally {
        _swSyncInProgress = false;
    }
}

// Unified Control Message Channel
self.addEventListener('message', (event) => {
    const data = event && event.data;
    if (!data || typeof data !== 'object') return;

    if (data.type === 'SKIP_WAITING') {
        try { self.skipWaiting(); } catch (_) {}
        return;
    }
    if (data.type === 'CLEAR_PREFETCH') {
        event.waitUntil(caches.delete(PREFETCH_CACHE).catch(() => {}));
        return;
    }
    if (data.type === 'SW_SYNC_NOW') {
        event.waitUntil(flushIndexedDBOutboxInSW().catch(() => {}));
        return;
    }
    if (data.type === 'WARM_OFFLINE_CACHE') {
        const urls = Array.isArray(data.urls) ? data.urls.slice(0, 12) : PRECACHE_ASSETS;
        const token = data.token || '';
        const fetchOpts = { credentials: 'same-origin' };
        if (token) {
            fetchOpts.headers = { 'X-Auth-Token': token };
        }
        event.waitUntil(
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
            }).catch(() => {})
        );
    }
});

// OS-Level Background Sync
self.addEventListener('sync', (event) => {
    if (event.tag === 'sync-offline-outbox' || event.tag === 'magaiees-outbox-sync' || event.tag.startsWith('sync-offline')) {
        event.waitUntil(flushIndexedDBOutboxInSW());
    }
});

// Periodic Background Sync
self.addEventListener('periodicsync', (event) => {
    if (event.tag === 'periodic-offline-outbox' || event.tag.startsWith('periodic-offline')) {
        event.waitUntil(flushIndexedDBOutboxInSW().catch(() => {}));
    }
});

// Web Push Notifications
self.addEventListener('push', (event) => {
    let payload = {
        title: '🔔 إشعار فوري: السيطرة ERP',
        body: 'تنبيه تنفيذي جديد يتطلب انتباهك على شاشة الجوال',
        icon: './assets/logo_obsidian_24k_192.png',
        badge: './assets/logo_obsidian_24k_192.png',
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
        icon: payload.icon || './assets/logo_obsidian_24k_192.png',
        badge: payload.badge || './assets/logo_obsidian_24k_192.png',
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

// Notification Click Handler
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    if (event.action === 'dismiss') return;

    const targetUrl = (event.notification.data && event.notification.data.url) || './mobile-dashboard.php';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (const client of windowClients) {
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
