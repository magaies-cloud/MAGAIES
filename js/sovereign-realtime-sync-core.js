/**
 * ============================================================================
 * MAGAIEES ERP 2027 — Unified Sovereign Real-Time Synchronization Core (Client)
 * النواة البرمجية الموحدة للتزامن اللحظي (اللابتوب ⇄ الجوال ⇄ اللابتوب بالجوال)
 * ============================================================================
 * 1. Instant same-device cross-tab broadcast (BroadcastChannel + storage fallback)
 * 2. Ultra-lightweight (<200B) network-adaptive micro-pulse to server epoch
 *    - 4G / WiFi: 3.5s | 3G: 6s | 2G / slow-2g / Save-Data: 15s
 *    - Pauses automatically when tab is hidden or offline (0 wasted battery/data)
 *    - Immediate sync on tab focus, visibility restore, and network reconnect
 * 3. Delta-only hydration (`action=delta`) — downloads ONLY modified tables
 * 4. Seamless offline-to-online drain bridge with `MagaiesOffline` & `pushToCloud`
 * 5. Server governance rejection alerts (`magaies:governance-blocked`)
 */
(function (window, document) {
    'use strict';

    if (window.__MAGAIES_RT_SYNC_CORE_LOADED__) return;
    window.__MAGAIES_RT_SYNC_CORE_LOADED__ = true;

    const CHANNEL_NAME = 'magaies_sovereign_rt_sync_v1';
    const SEQ_STORAGE_PREFIX = 'magaies_rt_seq_t_';
    const TAB_ID = 'tab_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 7);

    function detectClientMode() {
        try {
            const path = (window.location.pathname || '').toLowerCase();
            if (path.includes('mobile-dashboard') || path.includes('mobile-suite') || /\/mobile-[a-z0-9_-]+\.php$/i.test(path)) {
                return 'mobile';
            }
            const root = document.documentElement;
            if (root && (root.classList.contains('mg-dom-adaptive') || document.cookie.includes('mg_session_ui_mode=desktop'))) {
                const isTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
                if (isTouch) return 'desktop_on_mobile';
            }
        } catch (_) {}
        return 'laptop';
    }

    function getApiBase() {
        try {
            const p = window.location.pathname || '/';
            if (p.includes('/pwa_dist/')) return '../api/sovereign_realtime_sync_core.php';
        } catch (_) {}
        return 'api/sovereign_realtime_sync_core.php';
    }

    function getTenantAndToken() {
        let token = '';
        let tid = '';
        try {
            const cookies = document.cookie || '';
            const mSaas = cookies.match(/(?:^|;\s*)saas_token=([^;]+)/);
            const mDev = cookies.match(/(?:^|;\s*)mg_device_auth=([^;]+)/);
            const mTid = cookies.match(/(?:^|;\s*)currentTenantId=([^;]+)/) || cookies.match(/(?:^|;\s*)mg_tenant_id=([^;]+)/);
            token = (mSaas ? decodeURIComponent(mSaas[1]) : '')
                || localStorage.getItem('authToken')
                || localStorage.getItem('saas_token')
                || (mDev ? decodeURIComponent(mDev[1]) : '')
                || '';
            if (token === 'local-offline-token' || token.indexOf('offline_token_') === 0) token = '';
            const uRaw = localStorage.getItem('user') || '{}';
            const uObj = JSON.parse(uRaw) || {};
            tid = String(uObj.tenant_id || uObj.tenantId || (mTid ? decodeURIComponent(mTid[1]) : '') || localStorage.getItem('currentTenantId') || '').trim();
        } catch (_) {}
        return { token: token, tid: tid };
    }

    function computeAdaptiveIntervalMs(consecutiveErrors) {
        let base = 3500;
        try {
            const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
            if (conn) {
                const eff = String(conn.effectiveType || '').toLowerCase();
                if (conn.saveData || eff === 'slow-2g' || eff === '2g') {
                    base = 15000;
                } else if (eff === '3g') {
                    base = 6000;
                }
            }
        } catch (_) {}
        if (consecutiveErrors > 0) {
            return Math.min(30000, base * Math.pow(2, Math.min(consecutiveErrors, 3)));
        }
        return base;
    }

    const Core = {
        tabId: TAB_ID,
        clientMode: detectClientMode(),
        lastSeq: 0,
        lastSyncAt: 0,
        running: false,
        inFlight: false,
        errorCount: 0,
        timerId: null,
        channel: null,

        getClientMode: function () {
            this.clientMode = detectClientMode();
            return this.clientMode;
        },

        loadStoredSeq: function (tid) {
            if (!tid) return 0;
            try {
                const v = parseInt(localStorage.getItem(SEQ_STORAGE_PREFIX + tid) || '0', 10);
                return isNaN(v) ? 0 : Math.max(0, v);
            } catch (_) {
                return 0;
            }
        },

        saveStoredSeq: function (tid, seq) {
            if (!tid || !seq || seq <= 0) return;
            if (seq > this.lastSeq) this.lastSeq = seq;
            try {
                const key = SEQ_STORAGE_PREFIX + tid;
                const prev = parseInt(localStorage.getItem(key) || '0', 10) || 0;
                if (seq > prev) {
                    Storage.prototype.setItem.call(localStorage, key, String(seq));
                }
            } catch (_) {}
        },

        notifyLocalMutation: function (tables, newSeq) {
            const ctx = getTenantAndToken();
            if (!ctx.tid) return;
            if (newSeq && newSeq > 0) this.saveStoredSeq(ctx.tid, Number(newSeq));
            const payload = {
                type: 'RT_SYNC_EVENT',
                tabId: TAB_ID,
                tid: ctx.tid,
                seq: this.lastSeq,
                tables: Array.isArray(tables) ? tables : [],
                source: this.getClientMode(),
                ts: Date.now()
            };
            try {
                if (this.channel) this.channel.postMessage(payload);
            } catch (_) {}
        },

        applyDeltaTables: function (tid, tablesData, meta) {
            if (!tablesData || typeof tablesData !== 'object') return false;
            const keys = Object.keys(tablesData);
            if (!keys.length) return false;
            let updatedKeys = [];
            keys.forEach(function (baseKey) {
                if (baseKey === 'erp_gl_v1') return; // Canonical GL is derived deterministically
                const val = tablesData[baseKey];
                if (val === undefined || val === null) return;
                const tenantKey = (typeof window.getTenantKey === 'function')
                    ? window.getTenantKey(baseKey)
                    : ('tenant_' + tid + '_' + baseKey);
                const jsonStr = typeof val === 'string' ? val : JSON.stringify(val);
                if (window.DB_STORE) window.DB_STORE[tenantKey] = jsonStr;
                try {
                    Storage.prototype.setItem.call(localStorage, tenantKey, jsonStr);
                } catch (_) {}
                try {
                    if (typeof window.localforage !== 'undefined' && typeof window.localforage.setItem === 'function') {
                        window.localforage.setItem(tenantKey, jsonStr).catch(function () {});
                    }
                } catch (_) {}
                updatedKeys.push(baseKey);
            });

            if (updatedKeys.length > 0) {
                this.lastSyncAt = Date.now();
                const detail = {
                    source: 'realtime_delta',
                    tid: tid,
                    seq: meta && meta.seq ? meta.seq : this.lastSeq,
                    keys: updatedKeys,
                    changed_tables: (meta && meta.changed_tables) || [],
                    remote_source: (meta && meta.last_source) || 'remote'
                };
                try { window.dispatchEvent(new CustomEvent('magaies:realtime-sync', { detail: detail })); } catch (_) {}
                try { window.dispatchEvent(new CustomEvent('magaiesDataUpdated', { detail: detail })); } catch (_) {}
                try {
                    if (this.channel) {
                        this.channel.postMessage({
                            type: 'RT_DELTA_APPLIED',
                            tabId: TAB_ID,
                            tid: tid,
                            seq: detail.seq,
                            keys: updatedKeys,
                            ts: Date.now()
                        });
                    }
                } catch (_) {}
                // Safe debounced refresh hooks for mobile suite / dashboard screens
                try {
                    if (typeof window.refreshMobileSuiteLiveData === 'function') {
                        window.refreshMobileSuiteLiveData(detail);
                    }
                } catch (_) {}
                return true;
            }
            return false;
        },

        pulseNow: async function (forceDelta) {
            if (this.inFlight || !navigator.onLine) return null;
            const ctx = getTenantAndToken();
            if (!ctx.tid || !ctx.token) return null;

            this.inFlight = true;
            try {
                if (this.lastSeq === 0) {
                    this.lastSeq = this.loadStoredSeq(ctx.tid);
                }
                const headers = {
                    'Authorization': 'Bearer ' + ctx.token,
                    'X-Tenant-Id': ctx.tid,
                    'X-Client-Mode': this.getClientMode()
                };
                const base = getApiBase();
                const pulseUrl = base + '?action=pulse&since=' + encodeURIComponent(String(this.lastSeq));
                const res = await fetch(pulseUrl, { headers: headers, credentials: 'same-origin', cache: 'no-store' });
                if (!res.ok) {
                    if (res.status === 401 || res.status === 403) {
                        this.errorCount = Math.min(this.errorCount + 1, 4);
                        return null;
                    }
                    throw new Error('HTTP ' + res.status);
                }
                const pulse = await res.json();
                this.errorCount = 0;

                if (!pulse || !pulse.success) return null;
                if (pulse.tenant_id && String(pulse.tenant_id) !== String(ctx.tid)) return null;

                const remoteSeq = Number(pulse.seq || 0);
                // First boot baseline alignment without triggering redundant pull
                if (this.lastSeq === 0 && remoteSeq > 0 && !forceDelta) {
                    this.saveStoredSeq(ctx.tid, remoteSeq);
                    return pulse;
                }

                if ((pulse.changed && remoteSeq > this.lastSeq) || (forceDelta && remoteSeq > this.lastSeq)) {
                    const deltaUrl = base + '?action=delta&since=' + encodeURIComponent(String(this.lastSeq));
                    const dRes = await fetch(deltaUrl, { headers: headers, credentials: 'same-origin', cache: 'no-store' });
                    if (dRes.ok) {
                        const delta = await dRes.json();
                        if (delta && delta.success && String(delta.tenant_id) === String(ctx.tid)) {
                            this.saveStoredSeq(ctx.tid, Number(delta.seq || remoteSeq));
                            this.applyDeltaTables(ctx.tid, delta.tables_data || {}, delta);
                            return delta;
                        }
                    }
                }
                return pulse;
            } catch (_) {
                this.errorCount = Math.min(this.errorCount + 1, 4);
                return null;
            } finally {
                this.inFlight = false;
            }
        },

        scheduleNext: function () {
            if (this.timerId) {
                clearTimeout(this.timerId);
                this.timerId = null;
            }
            if (!this.running) return;
            const delay = computeAdaptiveIntervalMs(this.errorCount);
            const self = this;
            this.timerId = setTimeout(function () {
                if (!document.hidden && navigator.onLine) {
                    self.pulseNow(false).finally(function () { self.scheduleNext(); });
                } else {
                    self.scheduleNext();
                }
            }, delay);
        },

        handleGovernanceBlocked: function (blockedList) {
            if (!Array.isArray(blockedList) || blockedList.length === 0) return;
            const first = blockedList[0];
            const msg = '🛡️ حظر حوكمة سيادية: ' + (first.error || 'تم رفض تعديل مستند محمي أو في فترة مغلقة') + (first.id ? ' (' + first.id + ')' : '');
            try {
                if (typeof window.showToastNotification === 'function') window.showToastNotification(msg);
                else if (typeof window.showToast === 'function') window.showToast(msg, 'error');
                else console.warn('[MagaiesRealtimeCore]', msg, blockedList);
            } catch (_) {}
        },

        start: function () {
            if (this.running) return;
            this.running = true;
            const self = this;

            try {
                if (typeof BroadcastChannel !== 'undefined') {
                    this.channel = new BroadcastChannel(CHANNEL_NAME);
                    this.channel.onmessage = function (ev) {
                        const msg = ev && ev.data;
                        if (!msg || msg.tabId === TAB_ID) return;
                        const ctx = getTenantAndToken();
                        if (!ctx.tid || String(msg.tid) !== String(ctx.tid)) return;
                        if (msg.type === 'RT_SYNC_EVENT' && Number(msg.seq || 0) > self.lastSeq) {
                            self.pulseNow(true);
                        } else if (msg.type === 'RT_DELTA_APPLIED' && Number(msg.seq || 0) >= self.lastSeq) {
                            self.saveStoredSeq(ctx.tid, Number(msg.seq || 0));
                            try {
                                window.dispatchEvent(new CustomEvent('magaiesDataUpdated', {
                                    detail: { source: 'sibling_tab_rt', keys: msg.keys || [], seq: msg.seq }
                                }));
                            } catch (_) {}
                        }
                    };
                }
            } catch (_) {}

            document.addEventListener('visibilitychange', function () {
                if (!document.hidden && navigator.onLine) {
                    self.pulseNow(false);
                }
            });

            window.addEventListener('focus', function () {
                if (navigator.onLine && (Date.now() - self.lastSyncAt) > 1500) {
                    self.pulseNow(false);
                }
            });

            window.addEventListener('online', function () {
                self.errorCount = 0;
                if (window.MagaiesOffline && typeof window.MagaiesOffline.flushQueue === 'function') {
                    try { window.MagaiesOffline.flushQueue(); } catch (_) {}
                }
                if (typeof window.pushToCloud === 'function') {
                    try { window.pushToCloud(); } catch (_) {}
                }
                setTimeout(function () { self.pulseNow(true); }, 900);
            });

            window.addEventListener('magaies:governance-blocked', function (ev) {
                self.handleGovernanceBlocked(ev && ev.detail);
            });

            // Initial non-blocking baseline pulse after page paint
            setTimeout(function () {
                self.pulseNow(false).finally(function () { self.scheduleNext(); });
            }, 1200);
        }
    };

    window.MagaiesRealtimeCore = Core;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { Core.start(); }, { once: true });
    } else {
        Core.start();
    }
})(window, document);
