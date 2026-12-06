/* Magaies ERP 2027 — True Delta Sync Client & Offline Idempotent Queue (IndexedDB) */
(function () {
    'use strict';
    if (window.MagaiesDeltaSync) return;

    const DB_NAME = 'magaies_delta_queue_v1';
    const DB_VERSION = 1;
    const STORE_NAME = 'mutations';
    const API_URL = 'api/delta_sync.php';

    let dbPromise = null;
    let flushing = false;
    let retryTimer = null;

    function resolveTenantId(explicitTid) {
        if (explicitTid !== undefined && explicitTid !== null && Number(explicitTid) > 0) {
            return String(Number(explicitTid));
        }
        try {
            const cands = [
                window.currentTenantId,
                window.CURRENT_TENANT_ID,
                localStorage.getItem('currentTenantId'),
                localStorage.getItem('mg_tenant_id'),
                sessionStorage.getItem('currentTenantId')
            ];
            for (let i = 0; i < cands.length; i++) {
                const n = Number(cands[i]);
                if (Number.isFinite(n) && n > 0) return String(n);
            }
        } catch (_) {}
        return '0';
    }

    function resolveAuthToken() {
        try {
            return (
                localStorage.getItem('authToken') ||
                localStorage.getItem('erp_auth_token') ||
                localStorage.getItem('mg_auth_token') ||
                sessionStorage.getItem('authToken') ||
                ''
            ).trim();
        } catch (_) {
            return '';
        }
    }

    function generateUuid() {
        if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
            return crypto.randomUUID();
        }
        return 'mg-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10) + '-' + Math.random().toString(36).slice(2, 10);
    }

    function openDb() {
        if (dbPromise) return dbPromise;
        dbPromise = new Promise((resolve, reject) => {
            if (typeof indexedDB === 'undefined') {
                reject(new Error('IndexedDB unavailable'));
                return;
            }
            const req = indexedDB.open(DB_NAME, DB_VERSION);
            req.onupgradeneeded = (ev) => {
                const db = ev.target.result;
                if (!db.objectStoreNames.contains(STORE_NAME)) {
                    const store = db.createObjectStore(STORE_NAME, { keyPath: 'pk' });
                    store.createIndex('by_tenant', 'tenant_id', { unique: false });
                    store.createIndex('by_tenant_retry', ['tenant_id', 'next_retry_at'], { unique: false });
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error || new Error('IndexedDB open failed'));
        });
        return dbPromise;
    }

    function txStore(mode, fn) {
        return openDb().then((db) => new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, mode);
            const store = tx.objectStore(STORE_NAME);
            let result;
            try {
                result = fn(store);
            } catch (err) {
                reject(err);
                return;
            }
            if (result && typeof result.onsuccess !== 'undefined') {
                result.onsuccess = () => resolve(result.result);
                result.onerror = () => reject(result.error);
            } else {
                tx.oncomplete = () => resolve(result);
                tx.onerror = () => reject(tx.error);
            }
        }));
    }

    function getAllForTenant(tenantId) {
        const tid = resolveTenantId(tenantId);
        return openDb().then((db) => new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const idx = tx.objectStore(STORE_NAME).index('by_tenant');
            const req = idx.getAll(IDBKeyRange.only(tid));
            req.onsuccess = () => {
                const rows = Array.isArray(req.result) ? req.result : [];
                rows.sort((a, b) => (a.created_at || 0) - (b.created_at || 0));
                resolve(rows);
            };
            req.onerror = () => reject(req.error);
        }));
    }

    function buildHeaders(extra) {
        const headers = Object.assign({ 'Accept': 'application/json' }, extra || {});
        const tok = resolveAuthToken();
        if (tok) headers['Authorization'] = 'Bearer ' + tok;
        return headers;
    }

    async function enqueue(mutation) {
        const tid = resolveTenantId(mutation && mutation.tenant_id);
        if (tid === '0') {
            throw new Error('Cannot enqueue delta mutation without valid tenant_id');
        }
        const idemKey = (mutation && mutation.idempotency_key) || generateUuid();
        const item = {
            pk: tid + ':' + idemKey,
            tenant_id: tid,
            idempotency_key: idemKey,
            table: String(mutation.table || ''),
            op: String(mutation.op || 'upsert'),
            record_id: String(mutation.record_id || (mutation.data && mutation.data.id) || ''),
            data: mutation.data || {},
            attempts: 0,
            next_retry_at: Date.now(),
            created_at: Date.now()
        };
        await txStore('readwrite', (store) => store.put(item));
        if (navigator.onLine) {
            flush(tid).catch(() => {});
        }
        return item;
    }

    function scheduleRetry(delayMs, tenantId) {
        if (retryTimer) clearTimeout(retryTimer);
        retryTimer = setTimeout(() => {
            retryTimer = null;
            if (navigator.onLine) flush(tenantId).catch(() => {});
        }, Math.max(1000, delayMs));
    }

    async function pushSingle(item) {
        const res = await fetch(API_URL + '?action=push', {
            method: 'POST',
            credentials: 'same-origin',
            headers: buildHeaders({
                'Content-Type': 'application/json',
                'Idempotency-Key': item.idempotency_key
            }),
            body: JSON.stringify({
                idempotency_key: item.idempotency_key,
                table: item.table,
                op: item.op,
                record_id: item.record_id,
                data: item.data
            })
        });
        let json = null;
        try { json = await res.json(); } catch (_) {}
        return { status: res.status, ok: res.ok, json };
    }

    async function flush(tenantId) {
        if (flushing || !navigator.onLine) return { processed: 0, remaining: 0 };
        const tid = resolveTenantId(tenantId);
        if (tid === '0') return { processed: 0, remaining: 0 };

        flushing = true;
        let processed = 0;
        let minDelay = null;
        try {
            const items = await getAllForTenant(tid);
            const now = Date.now();
            for (let i = 0; i < items.length; i++) {
                const it = items[i];
                if ((it.next_retry_at || 0) > now) {
                    const wait = it.next_retry_at - now;
                    minDelay = minDelay === null ? wait : Math.min(minDelay, wait);
                    continue;
                }
                try {
                    const out = await pushSingle(it);
                    if (out.ok && out.json && (out.json.success || out.json.idempotent_replay)) {
                        await txStore('readwrite', (store) => store.delete(it.pk));
                        processed++;
                    } else if (out.status === 400 || out.status === 403 || out.status === 404) {
                        // Permanent governance/validation rejection — drop from retry loop and emit event
                        await txStore('readwrite', (store) => store.delete(it.pk));
                        try {
                            window.dispatchEvent(new CustomEvent('magaies:delta-sync-rejected', {
                                detail: { item: it, status: out.status, response: out.json }
                            }));
                        } catch (_) {}
                    } else if (out.status === 401) {
                        // Stop flushing until session/token refreshed
                        break;
                    } else {
                        throw new Error('HTTP ' + out.status);
                    }
                } catch (_) {
                    const attempts = (it.attempts || 0) + 1;
                    const backoff = Math.min(60000, Math.round(1500 * Math.pow(2, Math.min(attempts, 6)) + Math.random() * 600));
                    it.attempts = attempts;
                    it.next_retry_at = Date.now() + backoff;
                    await txStore('readwrite', (store) => store.put(it));
                    minDelay = minDelay === null ? backoff : Math.min(minDelay, backoff);
                    break;
                }
            }
            const remainingRows = await getAllForTenant(tid);
            if (minDelay !== null && remainingRows.length > 0) {
                scheduleRetry(minDelay, tid);
            }
            return { processed, remaining: remainingRows.length };
        } finally {
            flushing = false;
        }
    }

    function sinceStorageKey(tenantId) {
        return 'magaies_delta_since_' + resolveTenantId(tenantId);
    }

    async function pull(since, tables, opts) {
        const options = opts || {};
        const tid = resolveTenantId(options.tenant_id);
        let effectiveSince = since;
        if (effectiveSince === undefined || effectiveSince === null) {
            try { effectiveSince = localStorage.getItem(sinceStorageKey(tid)) || '1970-01-01 00:00:00'; }
            catch (_) { effectiveSince = '1970-01-01 00:00:00'; }
        }
        const tblStr = Array.isArray(tables)
            ? tables.join(',')
            : (tables || 'sales_invoices,purchase_invoices,customers,suppliers,items');
        const params = new URLSearchParams({
            action: 'pull',
            since: String(effectiveSince),
            tables: String(tblStr)
        });
        if (options.limit) params.set('limit', String(options.limit));
        if (options.after_id) params.set('after_id', String(options.after_id));

        const res = await fetch(API_URL + '?' + params.toString(), {
            method: 'GET',
            credentials: 'same-origin',
            headers: buildHeaders()
        });
        const json = await res.json();
        if (res.ok && json && json.success && json.server_time && options.persistCursor !== false) {
            try { localStorage.setItem(sinceStorageKey(tid), json.server_time); } catch (_) {}
        }
        return json;
    }

    async function getPendingCount(tenantId) {
        const rows = await getAllForTenant(tenantId);
        return rows.length;
    }

    async function clearTenantQueue(tenantId) {
        const rows = await getAllForTenant(tenantId);
        for (let i = 0; i < rows.length; i++) {
            await txStore('readwrite', (store) => store.delete(rows[i].pk));
        }
        return rows.length;
    }

    window.addEventListener('online', () => {
        flush().catch(() => {});
    });
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && navigator.onLine) {
            flush().catch(() => {});
        }
    });

    window.MagaiesDeltaSync = {
        DB_NAME,
        enqueue,
        flush,
        pull,
        getPendingCount,
        clearTenantQueue,
        generateIdempotencyKey: generateUuid,
        getLastSince: (tenantId) => {
            try { return localStorage.getItem(sinceStorageKey(tenantId)) || ''; } catch (_) { return ''; }
        }
    };
})();
