/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║  WhatsApp Baileys Microservice — Production-Grade (v3.0)    ║
 * ║  Designed for maximum stability and zero-downtime            ║
 * ╚══════════════════════════════════════════════════════════════╝
 */

import express from 'express';
import cors from 'cors';
import multer from 'multer';
import makeWASocket, {
    useMultiFileAuthState,
    makeCacheableSignalKeyStore,
    DisconnectReason,
    Browsers,
    fetchLatestBaileysVersion,
    fetchLatestWaWebVersion,
    proto,
    downloadMediaMessage
} from '@whiskeysockets/baileys';

// Lightweight TTL CacheStore compatible with Baileys msgRetryCounterCache (zero external deps)
function createTtlCache(defaultTtlMs = 300_000) {
    const store = new Map();
    return {
        get(key) {
            const e = store.get(key);
            if (!e) return undefined;
            if (e.exp && Date.now() > e.exp) { store.delete(key); return undefined; }
            return e.val;
        },
        set(key, val, ttlSec) {
            const ms = ttlSec ? ttlSec * 1000 : defaultTtlMs;
            store.set(key, { val, exp: Date.now() + ms });
            if (store.size > 1000) store.delete(store.keys().next().value);
        },
        del(key) { store.delete(key); },
        flushAll() { store.clear(); }
    };
}
import pino from 'pino';
import QRCode from 'qrcode';
import fs from 'fs';
import crypto from 'crypto';
import path from 'path';
import { fileURLToPath } from 'url';
import { execSync, exec } from 'child_process';

// ─── ESM __dirname polyfill ────────────────────────────────────
const __filename = fileURLToPath(import.meta.url);
const __dirname  = path.dirname(__filename);
try {
    const _envPath = path.join(__dirname, '.env');
    if (fs.existsSync(_envPath)) {
        for (const _ln of fs.readFileSync(_envPath, 'utf8').split(/\r?\n/)) {
            const _t = _ln.trim();
            if (!_t || _t.startsWith('#')) continue;
            const _eq = _t.indexOf('=');
            if (_eq > 0) {
                const _k = _t.slice(0, _eq).trim();
                const _v = _t.slice(_eq + 1).trim().replace(/^["']|["']$/g, '');
                if (_k && !process.env[_k]) process.env[_k] = _v;
            }
        }
    }
} catch (_) {}

// ─── Constants ─────────────────────────────────────────────────
const PORT                   = 3001;
const APP_BASE_URL           = process.env.APP_BASE_URL || (process.platform === 'win32' ? 'http://127.0.0.1/ELSAJANA2/magaies' : 'http://127.0.0.1');
const PIN_SESSION_TTL_MS     = 1_800_000; // Unified 30-minute authenticated PIN session window
const AUTH_BASE_DIR          = __dirname;
const UPLOADS_DIR            = path.join(__dirname, 'uploads');
const MAX_RECONNECT_ATTEMPTS = 20;
const KEEPALIVE_INTERVAL_MS  = 300_000;  // 5m presence ping (avoid rate limiting)
const WATCHDOG_INTERVAL_MS   = 60_000;   // 60s health check
const INIT_COOLDOWN_MS       = 3_000;    // min gap between init attempts
const QR_TIMEOUT_MS          = 120_000;  // 2min — give up if QR not scanned
const BACKOFF_BASE_MS        = 2_000;    // (unused — flat delay used instead)
const HEALER_INTERVAL_MS     = 60_000;   // 1min — fast auto-healer & cross-phone watchdog cycle
const HEALER_MAX_LOG         = 50;       // keep last 50 healer actions
const BACKOFF_MAX_MS         = 60_000;   // (unused — flat delay used instead)

// ─── Logging ───────────────────────────────────────────────────
const LOG_FILE_PATH = path.join(__dirname, 'whatsapp-service.log');
function log(tag, ...args) {
    const ts = new Date().toISOString().slice(11, 23);
    console.log(`[${ts}][${tag}]`, ...args);
    try {
        const msgStr = args.map(a => (typeof a === 'string' ? a : JSON.stringify(a))).join(' ');
        fs.appendFile(LOG_FILE_PATH, `[${ts}][${tag}] ${msgStr}\n`, () => {});
    } catch (_) {}
}
function logErr(tag, ...args) {
    const ts = new Date().toISOString().slice(11, 23);
    console.error(`[${ts}][${tag}]`, ...args);
    try {
        const msgStr = args.map(a => (a instanceof Error ? a.message : (typeof a === 'string' ? a : JSON.stringify(a)))).join(' ');
        fs.appendFile(LOG_FILE_PATH, `[${ts}][${tag}] ERROR: ${msgStr}\n`, () => {});
    } catch (_) {}
}

// ─── Valid State Transitions (State Machine) ───────────────────
//
//   IDLE ──► INITIALIZING ──► CONNECTING ──► CONNECTED
//                │                │              │
//                ▼                ▼              ▼
//             FAILED        QR_READY       RECONNECTING ──► CONNECTING
//                            │                  │
//                            ▼                  ▼
//                       CONNECTED            FAILED (after max attempts)
//
//   Any ──► LOGGED_OUT (terminal — requires manual re-link)
//   Any ──► DISCONNECTING ──► IDLE (manual logout)
//

// ═══════════════════════════════════════════════════════════════
//  WhatsAppClient — manages a single user's WhatsApp session
// ═══════════════════════════════════════════════════════════════
// Handle unhandled promise rejections to prevent node from crashing
process.on('uncaughtException', err => {
    console.error('Uncaught Exception:', err);
});
process.on('unhandledRejection', err => {
    console.error('Unhandled Rejection:', err);
});

function unwrapWAMessage(msg) {
    if (!msg || !msg.message) return null;
    let m = msg.message;
    while (m) {
        if (m.deviceSentMessage?.message) { m = m.deviceSentMessage.message; continue; }
        if (m.ephemeralMessage?.message) { m = m.ephemeralMessage.message; continue; }
        if (m.viewOnceMessage?.message) { m = m.viewOnceMessage.message; continue; }
        if (m.viewOnceMessageV2?.message) { m = m.viewOnceMessageV2.message; continue; }
        if (m.viewOnceMessageV2Extension?.message) { m = m.viewOnceMessageV2Extension.message; continue; }
        if (m.documentWithCaptionMessage?.message) { m = m.documentWithCaptionMessage.message; continue; }
        if (m.editedMessage?.message?.protocolMessage?.editedMessage) { m = m.editedMessage.message.protocolMessage.editedMessage; continue; }
        break;
    }
    return m;
}

class WhatsAppClient {
    constructor(userId) {
        this.userId            = userId;
        this.socket            = null;
        this.status            = 'IDLE';
        this.qrCode            = null;
        this.phoneNumber       = null;
        this.reconnectAttempts  = 0;
        this.lastInitTime      = 0;
        this.stateEnteredAt    = Date.now();

        // Timers (stored for cleanup)
        this._keepAliveTimer   = null;
        this._watchdogTimer    = null;
        this._reconnectTimer   = null;
        this._qrTimeoutTimer   = null;

        // Flags
        this._isInitializing   = false;
        this._isDestroying     = false;

        // Message cache for retry requests (prevents phantom messages)
        this.messageCache           = new Map();
        this.lidToPhoneMap          = new Map();
        this.processedWaMsgIds      = new Set();
        this.inboundBatchQueues     = new Map();
        this.pendingRoutingPinByJid = new Map();
        this.lastBatchByJid         = new Map();
        this._loadLidMapFromDisk();
    }

    get lidMapFilePath() {
        return path.join(this.authFolder, 'lid_phone_map.json');
    }

    _loadLidMapFromDisk() {
        try {
            if (fs.existsSync(this.lidMapFilePath)) {
                const raw = JSON.parse(fs.readFileSync(this.lidMapFilePath, 'utf8'));
                if (raw && typeof raw === 'object') {
                    for (const [k, v] of Object.entries(raw)) {
                        if (k && v) this.lidToPhoneMap.set(k, String(v));
                    }
                }
            }
        } catch (_) {}
    }

    _saveLidMapToDisk() {
        try {
            if (!fs.existsSync(this.authFolder)) return;
            const obj = Object.fromEntries(this.lidToPhoneMap.entries());
            fs.writeFileSync(this.lidMapFilePath, JSON.stringify(obj), 'utf8');
        } catch (_) {}
    }

    get authFolder() {
        return path.join(AUTH_BASE_DIR, `baileys_auth_${this.userId}`);
    }

    get isConnected() {
        return this.status === 'CONNECTED' && this.socket !== null;
    }

    get isTenantSession() {
        const uid = String(this.userId || '').trim();
        return /^wa_tenant_\d+(?:_[2-4])?$/i.test(uid);
    }

    get waSlot() {
        const m = String(this.userId || '').trim().match(/^wa_tenant_\d+_([2-4])$/i);
        return m ? parseInt(m[1], 10) : 1;
    }

    _isYieldedToSharedPhonePeer(rawText, senderPhone) {
        try {
            const bridgeDir = path.join(__dirname, 'uploads', 'qr_bridge');
            const mSess = String(rawText || '').match(/(?:#SESSION_|جلسة_)([a-zA-Z0-9_-]+)/i);
            if (mSess && mSess[1]) {
                const sf = path.join(bridgeDir, `session_${mSess[1]}.json`);
                if (fs.existsSync(sf)) {
                    const sd = JSON.parse(fs.readFileSync(sf, 'utf8') || '{}');
                    if (sd && sd.tenant_id) return String(sd.tenant_id) !== String(this.tenantId);
                }
            }
            if (!this.phoneNumber || typeof manager === 'undefined' || !manager?.clients) return false;
            const peers = [];
            for (const c of manager.clients.values()) {
                if (c !== this && c.isTenantSession && c.tenantId && c.isConnected && c.phoneNumber === this.phoneNumber) peers.push(c);
            }
            if (!peers.length) return false;
            const nowSec = Math.floor(Date.now() / 1000);
            const s9 = String(senderPhone || '').replace(/\D+/g, '').slice(-9);
            const readMapTs = (tid) => {
                if (!s9) return 0;
                const mf = path.join(bridgeDir, `wa_sender_map_${tid}.json`);
                if (!fs.existsSync(mf)) return 0;
                const md = JSON.parse(fs.readFileSync(mf, 'utf8') || '{}');
                const ts = Number(md?.[s9]?.ts || 0);
                return (ts && (nowSec - ts) <= 43200) ? ts : 0;
            };
            const myMapTs = readMapTs(this.tenantId);
            if (peers.some(p => readMapTs(p.tenantId) > myMapTs)) return true;
            if (myMapTs > 0) return false;
            const readActTs = (tid) => {
                const af = path.join(bridgeDir, `active_tenant_session_${tid}.json`);
                if (!fs.existsSync(af)) return 0;
                const ad = JSON.parse(fs.readFileSync(af, 'utf8') || '{}');
                const ts = Number(ad?.updated_at || 0);
                return (ts && (nowSec - ts) <= 3600) ? ts : 0;
            };
            const myActTs = readActTs(this.tenantId);
            if (peers.some(p => readActTs(p.tenantId) > myActTs)) return true;
        } catch (_) {}
        return false;
    }

    get tenantId() {
        const m = String(this.userId || '').trim().match(/^wa_tenant_(\d+)(?:_[2-4])?$/i);
        return m ? m[1] : null;
    }

    // ─── Safe state setter with logging ────────────────────────
    _setState(newStatus) {
        if (this.status !== newStatus) {
            log(this.userId, `${this.status} → ${newStatus}`);
            this.status = newStatus;
            this.stateEnteredAt = Date.now();
        }
    }

    // ─── Clear all timers ──────────────────────────────────────
    _clearAllTimers() {
        if (this._keepAliveTimer)  { clearInterval(this._keepAliveTimer);  this._keepAliveTimer  = null; }
        if (this._watchdogTimer)   { clearInterval(this._watchdogTimer);   this._watchdogTimer   = null; }
        if (this._reconnectTimer)  { clearTimeout(this._reconnectTimer);   this._reconnectTimer  = null; }
        if (this._qrTimeoutTimer)  { clearTimeout(this._qrTimeoutTimer);   this._qrTimeoutTimer  = null; }
    }

    // ─── Destroy socket without reconnecting ───────────────────
    _destroySocket() {
        if (this.socket) {
            try { this.socket.ev.removeAllListeners(); } catch (_) {}
            try { this.socket.end(undefined); }          catch (_) {}
            this.socket = null;
        }
    }

    // ─── Keep-Alive: periodic presence ping ────────────────────
    _startKeepAlive() {
        this._stopKeepAlive();
        this._keepAliveTimer = setInterval(async () => {
            if (!this.isConnected) { this._stopKeepAlive(); return; }
            try {
                await this.socket.sendPresenceUpdate('available');
            } catch (e) {
                logErr(this.userId, 'keepAlive ping failed:', e.message);
            }
        }, KEEPALIVE_INTERVAL_MS);
    }

    _stopKeepAlive() {
        if (this._keepAliveTimer) {
            clearInterval(this._keepAliveTimer);
            this._keepAliveTimer = null;
        }
    }

    // ─── Watchdog: detect zombie/stuck connections ─────────────
    _startWatchdog() {
        this._stopWatchdog();
        this._watchdogTimer = setInterval(() => {
            // If status says CONNECTED but socket is gone → force reconnect
            if (this.status === 'CONNECTED' && !this.socket) {
                logErr(this.userId, 'WATCHDOG: status=CONNECTED but socket is null! Triggering reconnect.');
                this._scheduleReconnect(1000);
            }
            // If stuck in INITIALIZING/CONNECTING for > 90s → force restart
            if ((this.status === 'INITIALIZING' || this.status === 'CONNECTING') &&
                Date.now() - (this.stateEnteredAt || this.lastInitTime) > 90_000) {
                logErr(this.userId, 'WATCHDOG: stuck in', this.status, 'for >90s. Force restarting.');
                this._destroySocket();
                this._isInitializing = false;
                this.lastInitTime = 0;
                this._scheduleReconnect(1000);
            }
        }, WATCHDOG_INTERVAL_MS);
    }

    _stopWatchdog() {
        if (this._watchdogTimer) {
            clearInterval(this._watchdogTimer);
            this._watchdogTimer = null;
        }
    }

    // ─── Reconnect with flat delay for fast recovery ────────────
    _scheduleReconnect(overrideDelayMs) {
        if (this._isDestroying) return;
        if (this.reconnectAttempts >= MAX_RECONNECT_ATTEMPTS) {
            logErr(this.userId, `Max reconnect attempts (${MAX_RECONNECT_ATTEMPTS}) reached. Going to FAILED state.`);
            this._setState('FAILED');
            // Do NOT reset attempts or schedule another retry here.
            // The AutoHealer will handle FAILED clients after a cooling period.
            return;
        }

        const delay = overrideDelayMs ?? 1000; // Fast 1s delay for near-instant reconnection
        this.reconnectAttempts++;
        this._setState('RECONNECTING');

        log(this.userId, `Reconnecting in ${delay}ms (attempt ${this.reconnectAttempts}/${MAX_RECONNECT_ATTEMPTS})`);

        if (this._reconnectTimer) clearTimeout(this._reconnectTimer);
        this._reconnectTimer = setTimeout(() => {
            this._reconnectTimer = null;
            this.lastInitTime = 0;
            this.init();
        }, delay);
    }

    // ─── QR Timeout: if nobody scans within 2 min ──────────────
    _startQRTimeout() {
        this._stopQRTimeout();
        this._qrTimeoutTimer = setTimeout(() => {
            if (this.status === 'QR_READY') {
                log(this.userId, 'QR timeout — nobody scanned. Going idle.');
                this._destroySocket();
                this._setState('IDLE');
                this.qrCode = null;
            }
        }, QR_TIMEOUT_MS);
    }

    _stopQRTimeout() {
        if (this._qrTimeoutTimer) {
            clearTimeout(this._qrTimeoutTimer);
            this._qrTimeoutTimer = null;
        }
    }

    // ═══════════════════════════════════════════════════════════
    //  INIT — the core initialization logic
    // ═══════════════════════════════════════════════════════════
    async init() {
        // Guard: already running, destroying, or cooling down
        if (this._isInitializing) {
            log(this.userId, 'init() skipped — already initializing');
            return this.socket;
        }
        if (this._isDestroying) {
            log(this.userId, 'init() skipped — client is being destroyed');
            return null;
        }
        if (this.socket && this.status === 'CONNECTED') {
            return this.socket;
        }
        const elapsed = Date.now() - this.lastInitTime;
        if (elapsed < INIT_COOLDOWN_MS) {
            log(this.userId, `init() skipped — cooldown (${INIT_COOLDOWN_MS - elapsed}ms remaining)`);
            return null;
        }

        this._isInitializing = true;
        this.lastInitTime    = Date.now();
        // NOTE: do NOT reset reconnectAttempts here — it's managed by _scheduleReconnect
        this._destroySocket();
        this._clearAllTimers();
        this._setState('INITIALIZING');

        try {
            // ── Ensure auth folder exists ──
            if (!fs.existsSync(this.authFolder)) {
                fs.mkdirSync(this.authFolder, { recursive: true });
            }

            // ── Load auth state (with backup & corruption recovery) ──
            const credsPath = path.join(this.authFolder, 'creds.json');
            const bakPath   = credsPath + '.bak';
            
            if (fs.existsSync(credsPath)) {
                try {
                    const stats = fs.statSync(credsPath);
                    if (stats.size === 0 || !this._isValidJsonFile(credsPath)) {
                        logErr(this.userId, 'creds.json is empty or invalid JSON!');
                        if (fs.existsSync(bakPath) && fs.statSync(bakPath).size > 0 && this._isValidJsonFile(bakPath)) {
                            log(this.userId, 'Restoring credentials from backup (.bak)...');
                            fs.copyFileSync(bakPath, credsPath);
                        }
                    }
                } catch (err) {
                    logErr(this.userId, 'Error checking credentials health:', err.message);
                }
            }

            let state, saveCreds;
            try {
                ({ state, saveCreds } = await useMultiFileAuthState(this.authFolder));
            } catch (authErr) {
                logErr(this.userId, 'Auth state recovery failed, attempting backup restore...');
                if (fs.existsSync(bakPath) && this._isValidJsonFile(bakPath)) {
                    try {
                        fs.copyFileSync(bakPath, credsPath);
                        ({ state, saveCreds } = await useMultiFileAuthState(this.authFolder));
                        log(this.userId, 'Successfully recovered session using backup credentials.');
                    } catch (bakErr) {
                        logErr(this.userId, 'Backup credentials also corrupt:', bakErr.message);
                        this._deleteAuthFolder();
                        fs.mkdirSync(this.authFolder, { recursive: true });
                        ({ state, saveCreds } = await useMultiFileAuthState(this.authFolder));
                    }
                } else {
                    logErr(this.userId, 'No valid backup found — resetting auth state completely.');
                    this._deleteAuthFolder();
                    fs.mkdirSync(this.authFolder, { recursive: true });
                    ({ state, saveCreds } = await useMultiFileAuthState(this.authFolder));
                }
            }

            if (state?.creds?.me?.id) {
                this.phoneNumber = state.creds.me.id.split(':')[0].split('@')[0];
            }

            if (!globalThis.__cachedBaileysVersion) {
                const defaultWaVersion = [2, 3000, 1053300637];
                let resolvedVer = null;
                if (typeof fetchLatestWaWebVersion === 'function') {
                    const waWebRes = await Promise.race([
                        fetchLatestWaWebVersion(),
                        new Promise(r => setTimeout(() => r(null), 2500))
                    ]).catch(() => null);
                    if (waWebRes?.version && Array.isArray(waWebRes.version)) {
                        resolvedVer = waWebRes.version;
                    }
                }
                if (!resolvedVer) {
                    const verRes = await Promise.race([
                        fetchLatestBaileysVersion(),
                        new Promise(r => setTimeout(() => r({ version: defaultWaVersion }), 1500))
                    ]).catch(() => ({ version: defaultWaVersion }));
                    if (verRes?.version && verRes.version[2] >= 1050000000) {
                        resolvedVer = verRes.version;
                    }
                }
                globalThis.__cachedBaileysVersion = resolvedVer || defaultWaVersion;
            }
            const version = globalThis.__cachedBaileysVersion;
            log(this.userId, `Using WhatsApp Web protocol version: ${version.join('.')}`);

            if (!this.msgRetryCounterCache) this.msgRetryCounterCache = createTtlCache(600_000);
            if (!this.userDevicesCache) this.userDevicesCache = createTtlCache(300_000);
            if (!this.jidVerifyCache) this.jidVerifyCache = createTtlCache(600_000);
            if (!this.assertedJids) this.assertedJids = new Set();
            this.assertedJids.clear();
            const sentCacheFile = path.join(this.authFolder, 'sent_msg_cache.json');
            if (!this.messageCache) this.messageCache = new Map();
            try {
                if (fs.existsSync(sentCacheFile)) {
                    const saved = JSON.parse(fs.readFileSync(sentCacheFile, 'utf8'));
                    if (Array.isArray(saved)) {
                        for (const [id, txt] of saved) {
                            if (id && txt && !this.messageCache.has(id)) {
                                this.messageCache.set(id, { conversation: txt });
                            }
                        }
                    }
                }
            } catch (_) {}

            const baileyLogger = pino({ level: 'error' });
            const createSocket = makeWASocket.default || makeWASocket;
            const sock = createSocket({
                version,
                auth: {
                    creds: state.creds,
                    keys: makeCacheableSignalKeyStore(state.keys, baileyLogger)
                },
                browser: Browsers.macOS('Desktop'),
                printQRInTerminal: false,
                logger: baileyLogger,
                msgRetryCounterCache: this.msgRetryCounterCache,
                userDevicesCache: this.userDevicesCache,
                syncFullHistory: false,
                shouldSyncHistoryMessage: () => false,       // Flush event buffer immediately (0ms instead of 20s wait)
                markOnlineOnConnect: true,
                fireInitQueries: false,                      // Avoid 60s timeout on fetchProps init query
                connectTimeoutMs: 60_000,
                defaultQueryTimeoutMs: 60_000,
                keepAliveIntervalMs: 30_000,                 // 30s standard ping
                retryRequestDelayMs: 200,                    // Ultra-fast retry processing for OTP/messages
                maxMsgRetryCount: 5,
                getMessage: async (key) => {
                    // Return the exact cached message for proper Signal re-encryption on retry receipt
                    if (this.messageCache && key?.id && this.messageCache.has(key.id)) {
                        return this.messageCache.get(key.id);
                    }
                    // NEVER return empty proto.Message({}) — undefined lets Baileys handle cleanly
                    return undefined;
                }
            });

            this.socket = sock;

            // ── Save credentials on every update ──
            sock.ev.on('creds.update', async () => {
                try { 
                    await saveCreds(); 
                    // Backup creds.json
                    const credsPath = path.join(this.authFolder, 'creds.json');
                    const bakPath   = credsPath + '.bak';
                    if (fs.existsSync(credsPath) && this._isValidJsonFile(credsPath)) {
                        fs.copyFileSync(credsPath, bakPath);
                    }
                }
                catch (e) { logErr(this.userId, 'creds.update FAILED:', e.message); }
            });

            // ── Connection update handler ──
            sock.ev.on('connection.update', (update) => {
                this._handleConnectionUpdate(update);
            });

            // ── Map WhatsApp Privacy LIDs to real phone numbers ──
            this._loadLidMapFromDisk();
            const indexContactLid = (c) => {
                if (!c) return;
                const lid = c.lid || (c.id && String(c.id).endsWith('@lid') ? c.id : '');
                const pn  = c.phoneNumber || c.pn || (c.id && String(c.id).endsWith('@s.whatsapp.net') ? c.id : '');
                if (lid && pn) {
                    const cleanPn = String(pn).replace(/:.*$/, '').replace(/@.*$/, '');
                    this.lidToPhoneMap.set(String(lid), cleanPn);
                    this.lidToPhoneMap.set(String(lid).replace(/:.*$/, '').replace(/@.*$/, ''), cleanPn);
                }
            };
            sock.ev.on('contacts.upsert', (contacts) => {
                try { (contacts || []).forEach(indexContactLid); this._saveLidMapToDisk(); } catch (_) {}
            });
            sock.ev.on('contacts.update', (updates) => {
                try { (updates || []).forEach(indexContactLid); this._saveLidMapToDisk(); } catch (_) {}
            });
            sock.ev.on('chats.upsert', (chats) => {
                try { (chats || []).forEach(indexContactLid); this._saveLidMapToDisk(); } catch (_) {}
            });

            // ── Cache messages for retries & Inbound Receipt Listener ──
            sock.ev.on('messages.upsert', async (upsert) => {
                try {
                    const msgs = upsert?.messages || upsert || [];
                    for (const msg of msgs) {
                        if (msg?.key?.id && msg?.message) {
                            this.messageCache.set(msg.key.id, msg.message);
                            // Evict oldest if cache grows too large
                            if (this.messageCache.size > 500) {
                                const oldestKey = this.messageCache.keys().next().value;
                                this.messageCache.delete(oldestKey);
                            }

                            // Allow Boursa Al-Saytara handler on SaaS OTP WhatsApp (default-saas-admin) & tenant sessions; line 673 still blocks company receipt/statement bots on SaaS session
                            if (this.userId === 'default') {
                                continue;
                            }

                            // Auto-ingest customer receipt image if incoming from client (or sent by owner in self-chat)
                            const unwrapped = unwrapWAMessage(msg);
                            const jid = msg.key.remoteJid || '';
                            const isGroupOrBroadcast = jid.endsWith('@g.us') || jid === 'status@broadcast' || jid.endsWith('@newsletter');

                            // ── Silent WhatsApp Group FX Rate Radar (Reads USD/SAR/AED/EGP silently, ZERO group replies) ──
                            if (unwrapped && jid.endsWith('@g.us') && !msg.key.fromMe) {
                                const grpTxt = (unwrapped.conversation || unwrapped.extendedTextMessage?.text || unwrapped.imageMessage?.caption || '').trim();
                                if (grpTxt && /(?:دولار|ريال|درهم|مصري|يورو|usd|sar|aed|egp|eur|\$)/i.test(grpTxt)) {
                                    const partPh = String(msg.key.participant || '').replace(/@.*$/, '');
                                    fetch(`${APP_BASE_URL}/api/wa_fx_group_radar.php?action=ingest_group_msg`, {
                                        method: 'POST', headers: { 'Content-Type': 'application/json' },
                                        body: JSON.stringify({ group_jid: jid, sender_phone: partPh, text: grpTxt, session_id: String(this.userId || '') })
                                    }).catch(() => {});
                                }
                            }

                            // ── Instant Market Broker Ticker Handler (Supports Text, Consecutive Follow-up Messages & Single/Album Images) ──
                            if (unwrapped && jid && !isGroupOrBroadcast) {
                                if (!this.pendingBrokerModeByJid) this.pendingBrokerModeByJid = new Map();
                                if (!this.pendingBrokerAlbumByJid) this.pendingBrokerAlbumByJid = new Map();
                                const rawBrokerTxt = (
                                    unwrapped.conversation ||
                                    unwrapped.extendedTextMessage?.text ||
                                    unwrapped.imageMessage?.caption ||
                                    unwrapped.documentMessage?.caption ||
                                    ''
                                ).trim();
                                const isBrokerImg = Boolean(
                                    unwrapped.imageMessage ||
                                    (unwrapped.documentMessage?.mimetype && unwrapped.documentMessage.mimetype.startsWith('image/'))
                                );
                                const isBotReplyTxt = (
                                    rawBrokerTxt.includes('━━━━') ||
                                    rawBrokerTxt.includes('منظومة السيطرة') ||
                                    rawBrokerTxt.includes('تم نشر عرض الأسعار') ||
                                    rawBrokerTxt.includes('تم نشر طلب الشراء') ||
                                    rawBrokerTxt.includes('بورصة عروض الأسعار') ||
                                    /^[✅🏦📥⚠️🔔📊💰🔐🛡️🔒⏳⛔📋📄🏛️🛒🤝]/.test(rawBrokerTxt)
                                );
                                const normBrokerTxt = rawBrokerTxt.replace(/[٠-٩۰-۹]/g, d => {
                                    const code = d.charCodeAt(0);
                                    if (code >= 0x0660 && code <= 0x0669) return String(code - 0x0660);
                                    if (code >= 0x06F0 && code <= 0x06F9) return String(code - 0x06F0);
                                    return d;
                                }).trim();

                                const isStmtBalOrPinMsg = (
                                    /(?:طلب\s*كشف|كشف\s*حسابي|كشف\s*حساب|كشف\s*الحساب|كشف\s*الرصيد|كشف\s*رصيد|كشف|حسابي|رصيد\s*الحساب|رصيد\s*حساب|الرصيد\s*الحالي|رصيدي\s*الحالي|استعلام\s*(?:عن\s*)?(?:الرصيد|رصيد|الحساب|حساب)|استلام\s*رصيد|استلام\s*الرصيد|طلب\s*رصيد|طلب\s*الرصيد|رصيدي|الرصيد|رصيد|معرفة\s*الرصيد|كم\s*رصيدي|كم\s*(?:علي|لي)|يومية|اليومية|يوميه|اليوميه|يوميتي|حركة\s*اليوم|حركات\s*اليوم|الرقم\s*السري|رقم\s*سري|الرمز\s*السري|الباسورد|باسورد|نسيت\s*الباسورد)/i.test(normBrokerTxt) ||
                                    /^[\s#:\-_.,/()؟?]*(\d{1,10}[\s#:\-_.,/()]*)?(?:ك|كاف|الكاف|حرف\s*ك|ر|راء|الراء|حرف\s*ر|ي|ياء|الياء|حرف\s*ي|حرف\s*ياء)([\s#:\-_.,/()]*\d{1,10})?[\s#:\-_.,/()؟?]*$/i.test(normBrokerTxt) ||
                                    /^(?:#|كود|الكود|باسورد|الباسورد|حساب|الرقم\s*السري|سري|الرقم|رقم|pin|code|pass|\s)*\d[\d\s\-]{0,9}$/i.test(normBrokerTxt)
                                );
                                if (isStmtBalOrPinMsg) {
                                    this.pendingBrokerModeByJid.delete(jid);
                                }

                                // Dedicated Internal Company Bourse WhatsApp Session (wa_bourse_internal_t{tid}) — 100% isolated from public SaaS Bourse & company customer bots, instant publish!
                                const intBourseMatch = /^wa_bourse_internal_t(\d+)$/i.exec(String(this.userId || ''));
                                if (intBourseMatch) {
                                    const intTid = parseInt(intBourseMatch[1], 10);
                                    const intMsgId = msg.key?.id || '';
                                    const isOwnIntBotReply = rawBrokerTxt.includes('البورصة الداخلية — تم النشر الفوري') || rawBrokerTxt.includes('تفريغ جميع رسائل البورصة الداخلية') || rawBrokerTxt.includes('تم إغلاق وسحب التعميم');
                                    if (intTid > 0 && normBrokerTxt && !isOwnIntBotReply && (!intMsgId || !this.processedWaMsgIds.has(intMsgId))) {
                                        if (intMsgId) this.processedWaMsgIds.add(intMsgId);
                                        const intSenderPh = (msg.key?.fromMe && this.phoneNumber)
                                            ? String(this.phoneNumber).replace(/\D/g, '')
                                            : (this._resolveSenderPhone(msg, sock) || jid.split('@')[0].replace(/:.*$/, '')).replace(/\D/g, '');
                                        const hasWinIntBrk = fs.existsSync('C:/xampp/htdocs/ELSAJANA2/magaies/api/market_broker_ticker.php');
                                        const intUrl = (hasWinIntBrk ? 'http://127.0.0.1/ELSAJANA2/magaies' : 'https://elsajana.com') + `/api/market_broker_ticker.php?action=add_internal&tenant_id=${intTid}`;
                                        fetch(intUrl, {
                                            method: 'POST',
                                            headers: { 'Content-Type': 'application/json', 'User-Agent': 'MagaieesBrokerInternal/1.0' },
                                            body: JSON.stringify({ tenant_id: intTid, text: normBrokerTxt, pushName: msg.pushName || 'إدارة المنشأة', phone: intSenderPh, from_wa: 1 })
                                        }).then(r => r.json()).then(d => {
                                            if (d && d.reply) sock.sendMessage(jid, { text: d.reply }, { quoted: msg }).catch(() => {});
                                        }).catch(() => {});
                                    }
                                    continue;
                                }

                                // Direct Borsa commands + open global WhatsApp intake on SaaS/Bourse lines (natural offers/requests, "تم", privacy, reports — never hijacking statements/balances/PINs!)
                                const isDirectBorsaCmd = /^(?:شرح|الشرح|مساعدة|مساعده|دليل|اشتراك|إشتراك|اشترك|الغاء\s*الاشتراك|إلغاء\s*الاشتراك|ايقاف\s*الاشتراك|إيقاف\s*الاشتراك|تم|خلاص\s*تم|تم\s*البيع|اتقفل|ع|ط|عرض|مطلوب|طلب|تواصل\s*#?\d+|بلاغ\s*#?\d+|حظر\s*#?\d+|اخفي\s+(?:رقمي|اسمي|الرقم|الاسم|الكل)|اظهر\s+(?:رقمي|اسمي|الرقم|الاسم|الكل))(?:\s|$)/iu.test(normBrokerTxt);
                                const isNaturalMarketOffer = /(?:سيخ|حديد|أسمنت|اسمنت|طن|لينية|لينيه|مواسير|كمر|زنك|بلاط|سيراميك|خشب|بويات|سلك|صاج|بلك|طوب|رمل|مواد\s*بناء|سباكة|كهرباء|كيبل|للبيع|مطلوب|توريد|متوفر|شوال|جوال|كرتون|ربطة)/iu.test(normBrokerTxt);
                                const _bourseCli = (typeof manager !== 'undefined' && manager?.clients) ? manager.clients.get('saas-bourse-wa') : null;
                                const hasDedicatedBourse = Boolean(_bourseCli && (_bourseCli.isConnected || _bourseCli.status === 'CONNECTED'));
                                const isDedicatedBourseSession = String(this.userId || '') === 'saas-bourse-wa';
                                const isOtpOnlySession = String(this.userId || '') === 'default-saas-admin';
                                const isSaasBourseSession = isDedicatedBourseSession || (!hasDedicatedBourse && (/(?:saas|admin|otp|bourse|default|wa_tenant_12)/i.test(String(this.userId || '')) || String(this.phoneNumber || '').includes('201550886559')));
                                // STRICT ZERO-TRUST GOVERNANCE: Regular tenant channels NEVER auto-reply to unregistered strangers for casual Borsa words ("ب", "تم", "عرض", "طلب", "مساعدة")
                                const isExplicitTenantBorsaTag = /^(?:#\s*بورصة|عرض\s*بورصة|طلب\s*بورصة)(?:\s|$)/iu.test(normBrokerTxt);
                                const allowBorsaOnThisChannel = isSaasBourseSession || isExplicitTenantBorsaTag;
                                const hasExplicitBorsaCommand = !allowBorsaOnThisChannel ? false : ((isOtpOnlySession && hasDedicatedBourse) ? false : (/^(?:#\s*بورصة|عرض\s*بورصة|طلب\s*بورصة|بورصة(?:\s|$))/iu.test(normBrokerTxt) || isDirectBorsaCmd || (isSaasBourseSession && isNaturalMarketOffer)));
                                if (allowBorsaOnThisChannel && !isBotReplyTxt && !isBrokerImg && /^(?:ب|باء|حرف\s*ب|#\s*بورصة|عرض\s*بورصة|طلب\s*بورصة|البورصة|بورصة)\s*[:：\-]?$/iu.test(normBrokerTxt)) {
                                    if (this.isTenantSession && this.tenantId && !msg.key?.fromMe) {
                                        const brkSenderPh = (this._resolveSenderPhone(msg, sock) || '').replace(/\D/g, '');
                                        const isRegBorsa = await this._isRegisteredTenantSender(this.tenantId, brkSenderPh, '');
                                        if (!isRegBorsa) continue;
                                    }
                                    const bType = /^طلب\s*بورصة/iu.test(normBrokerTxt) ? 'order' : 'offer';
                                    this.pendingBrokerModeByJid.set(jid, { type: bType, ts: Date.now() });
                                    const bMsgId0 = msg.key?.id || '';
                                    if (bMsgId0) this.processedWaMsgIds.add(bMsgId0);
                                    const modeLabel = bType === 'order' ? 'طلبية الشراء (مطلوب)' : 'العرض والأسعار';
                                    sock.sendMessage(jid, { text: `🏛️ *بورصة السيطرة التجارية:* أرسل الآن تفاصيل ${modeLabel} أو الصور ليتم نشرها فوراً في شريط البورصة.` }, { quoted: msg }).catch(() => {});
                                    continue;
                                }

                                const activeBrokerSession = this.pendingBrokerModeByJid.get(jid);
                                const isFollowUpBroker = Boolean(!isStmtBalOrPinMsg && activeBrokerSession && (Date.now() - activeBrokerSession.ts <= 120000));
                                const resolvedBrkPhone = (msg.key?.fromMe && this.phoneNumber)
                                    ? String(this.phoneNumber).replace(/\D/g, '')
                                    : (this._resolveSenderPhone(msg, sock) || (jid.includes('@lid') ? (this.lidToPhoneMap.get(jid) || this.lidToPhoneMap.get(jid.split('@')[0]) || '') : jid.split('@')[0]).replace(/:.*$/, ''));
                                const senderNum = resolvedBrkPhone || String(this.phoneNumber || '').replace(/\D/g, '');
                                const brokerTenantId = this.tenantId || null;
                                const hasWinLocalBroker = fs.existsSync('C:/xampp/htdocs/ELSAJANA2/magaies/api/market_broker_ticker.php');
                                const primaryBrokerUrl = hasWinLocalBroker
                                    ? 'http://127.0.0.1/ELSAJANA2/magaies/api/market_broker_ticker.php?action=add'
                                    : 'https://elsajana.com/api/market_broker_ticker.php?action=add';
                                const brokerHeaders = { 'Content-Type': 'application/json', 'User-Agent': 'MagaieesBrokerInternal/1.0' };

                                const hasOfferKwAnywhere = /^(?:عرض\s*بورصة|#\s*بورصة\s+عرض)/iu.test(normBrokerTxt);
                                const hasOrderKwAnywhere = /^(?:طلب\s*بورصة|#\s*بورصة\s+طلب)/iu.test(normBrokerTxt);
                                const hasExplicitBrokerPrefix = hasExplicitBorsaCommand;
                                // Handle image(s) for Borsa ONLY when explicitly tagged with #بورصة / عرض بورصة / طلب بورصة or inside active 2-min Borsa session
                                const isPinCaptionOnly = /^\d{1,8}$/.test(normBrokerTxt);
                                const isSelfChatMsg = Boolean(this.phoneNumber && senderNum === String(this.phoneNumber).replace(/\D/g, ''));
                                const allowBrokerMsg = !msg.key?.fromMe || hasExplicitBrokerPrefix || isFollowUpBroker || isSelfChatMsg;
                                if (isBrokerImg && allowBrokerMsg && !isBotReplyTxt && !isPinCaptionOnly && !isStmtBalOrPinMsg && (isFollowUpBroker || hasExplicitBrokerPrefix)) {
                                    const bMsgId = msg.key?.id || '';
                                    if (!bMsgId || !this.processedWaMsgIds.has(bMsgId)) {
                                        if (bMsgId) this.processedWaMsgIds.add(bMsgId);
                                        const imgBType = hasOrderKwAnywhere ? 'order' : (hasOfferKwAnywhere ? 'offer' : (activeBrokerSession?.type || 'offer'));
                                        this.pendingBrokerModeByJid.set(jid, { type: imgBType, ts: Date.now() });
                                        (async () => {
                                            try {
                                                const buf = await downloadMediaMessage({ key: msg.key, message: unwrapped }, 'buffer', {}, { logger: pino({ level: 'silent' }), reuploadRequest: sock.updateMediaMessage });
                                                if (!buf || !buf.length) return;
                                                const b64 = buf.toString('base64');
                                                let alb = this.pendingBrokerAlbumByJid.get(jid);
                                                if (!alb) {
                                                    alb = { images: [], captions: [], timer: null, lastMsg: msg, type: imgBType };
                                                    this.pendingBrokerAlbumByJid.set(jid, alb);
                                                }
                                                alb.images.push(b64);
                                                if (normBrokerTxt) alb.captions.push(normBrokerTxt);
                                                alb.lastMsg = msg;
                                                if (alb.timer) clearTimeout(alb.timer);
                                                alb.timer = setTimeout(() => {
                                                    this.pendingBrokerAlbumByJid.delete(jid);
                                                    const payload = JSON.stringify({
                                                        tenant_id: brokerTenantId,
                                                        images_base64: alb.images,
                                                        text: alb.captions.join(' | '),
                                                        type: alb.type,
                                                        pushName: msg.pushName || 'تاجر بالسوق',
                                                        phone: senderNum
                                                    });
                                                    if (hasWinLocalBroker) {
                                                        fetch('https://elsajana.com/api/market_broker_ticker.php?action=add', { method: 'POST', headers: brokerHeaders, body: payload }).catch(() => {});
                                                    }
                                                    fetch(primaryBrokerUrl, { method: 'POST', headers: brokerHeaders, body: payload })
                                                        .then(r => r.json())
                                                        .then(d => {
                                                            if (d && d.reply) sock.sendMessage(jid, { text: d.reply }, { quoted: alb.lastMsg }).catch(() => {});
                                                            if (d && d.owner_vip_notify) {
                                                                const vipList = Array.isArray(d.owner_vip_phones) && d.owner_vip_phones.length ? d.owner_vip_phones : (d.owner_vip_phone ? [d.owner_vip_phone] : []);
                                                                vipList.forEach((vp, vi) => {
                                                                    const vipJid = String(vp).replace(/[^0-9]/g, '') + '@s.whatsapp.net';
                                                                    if (vipJid.length > 18) setTimeout(() => sock.sendMessage(vipJid, { text: d.owner_vip_notify }).catch(() => {}), vi * 450);
                                                                });
                                                            }
                                                        })
                                                        .catch(() => {});
                                                }, 2200);
                                            } catch (_) {}
                                        })();
                                        continue;
                                    }
                                }

                                if (rawBrokerTxt && allowBrokerMsg && !isBrokerImg && rawBrokerTxt.length <= 4000 && !isBotReplyTxt && !isStmtBalOrPinMsg) {
                                    const isBrokerMatch = Boolean(isFollowUpBroker || hasExplicitBrokerPrefix);
                                    if (isBrokerMatch) {
                                        const bMsgId = msg.key?.id || '';
                                        if (!bMsgId || !this.processedWaMsgIds.has(bMsgId)) {
                                            if (bMsgId) this.processedWaMsgIds.add(bMsgId);
                                            this.pendingBrokerModeByJid.delete(jid);
                                            const explicitBType = (hasOrderKwAnywhere && !hasOfferKwAnywhere) ? 'order' : ((hasOfferKwAnywhere && !hasOrderKwAnywhere) ? 'offer' : '');
                                            const brokerPayload = JSON.stringify({
                                                tenant_id: brokerTenantId,
                                                text: normBrokerTxt,
                                                type: explicitBType || activeBrokerSession?.type || '',
                                                require_registered: 0,
                                                pushName: msg.pushName || 'تاجر بالسوق',
                                                phone: senderNum
                                            });
                                            if (hasWinLocalBroker) {
                                                fetch('https://elsajana.com/api/market_broker_ticker.php?action=add', {
                                                    method: 'POST',
                                                    headers: brokerHeaders,
                                                    body: brokerPayload
                                                }).catch(() => {});
                                            }
                                            fetch(primaryBrokerUrl, {
                                                method: 'POST',
                                                headers: brokerHeaders,
                                                body: brokerPayload
                                            }).then(r => r.json()).then(d => {
                                                if (d && d.reply) sock.sendMessage(jid, { text: d.reply }, { quoted: msg }).catch(() => {});
                                                if (d && d.owner_phone && d.owner_notify) {
                                                    const ownerJid = d.owner_phone.replace(/[^0-9]/g, '') + '@s.whatsapp.net';
                                                    sock.sendMessage(ownerJid, { text: d.owner_notify }).catch(() => {});
                                                }
                                                if (d && d.owner_vip_notify) {
                                                    const vipList = Array.isArray(d.owner_vip_phones) && d.owner_vip_phones.length ? d.owner_vip_phones : (d.owner_vip_phone ? [d.owner_vip_phone] : []);
                                                    vipList.forEach((vp, vi) => {
                                                        const vipJid = String(vp).replace(/[^0-9]/g, '') + '@s.whatsapp.net';
                                                        if (vipJid.length > 18) setTimeout(() => sock.sendMessage(vipJid, { text: d.owner_vip_notify }).catch(() => {}), vi * 450);
                                                    });
                                                }
                                                // Start lightweight 30s matured-deal auto-broadcaster once per SaaS/Bourse session
                                                if (isSaasBourseSession && !this._bourseBroadcastTimer) {
                                                    const dueUrl = primaryBrokerUrl.replace('action=add', 'action=due_broadcasts');
                                                    this._bourseBroadcastTimer = setInterval(() => {
                                                        if (this.status !== 'CONNECTED' || !this.socket) return;
                                                        fetch(dueUrl, { headers: brokerHeaders }).then(x => x.json()).then(res => {
                                                            if (!res || !Array.isArray(res.deliveries)) return;
                                                            res.deliveries.forEach((dlv, idx) => {
                                                                const dj = String(dlv.phone || '').replace(/\D/g, '') + '@s.whatsapp.net';
                                                                if (dj.length > 18 && dlv.text) setTimeout(() => this.socket?.sendMessage(dj, { text: dlv.text }).catch(() => {}), idx * 650);
                                                            });
                                                        }).catch(() => {});
                                                    }, 30000);
                                                }
                                            }).catch(() => {});
                                            continue;
                                        }
                                    }
                                }
                            }

                            // SaaS Admin WhatsApp (default-saas-admin) is strictly for outbound OTPs & SaaS broadcasts — never run company receipt/statement bots on it
                            if (!this.isTenantSession || !this.tenantId) {
                                continue;
                            }
                            const _peerCheckTxt = unwrapped?.conversation || unwrapped?.extendedTextMessage?.text || unwrapped?.imageMessage?.caption || unwrapped?.documentMessage?.caption || '';
                            if (!isGroupOrBroadcast && this._isYieldedToSharedPhonePeer(_peerCheckTxt, this._resolveSenderPhone(msg, sock))) {
                                continue;
                            }
                            const isImg = unwrapped && (
                                unwrapped.imageMessage || 
                                (unwrapped.documentMessage?.mimetype && unwrapped.documentMessage.mimetype.startsWith('image/')) ||
                                (unwrapped.documentMessage?.fileName && /\.(jpg|jpeg|png|webp)$/i.test(unwrapped.documentMessage.fileName))
                            );
                            const imgCaption = unwrapped?.imageMessage?.caption || unwrapped?.documentMessage?.caption || '';
                            const rawMsgIdCheck = String(msg.key?.id || '');
                            const isBotOwnVoucherImg = Boolean(
                                (rawMsgIdCheck && (this.processedWaMsgIds.has(rawMsgIdCheck) || rawMsgIdCheck.startsWith('MGSY') || (msg.key?.fromMe && rawMsgIdCheck.startsWith('BAE5')))) ||
                                imgCaption.includes('منظومة السيطرة') ||
                                imgCaption.includes('elsajana.com') ||
                                imgCaption.includes('الخدمة الذاتية') ||
                                imgCaption.includes('بطاقة سند الرصيد') ||
                                imgCaption.includes('بطاقة كشف الحساب') ||
                                imgCaption.includes('سَـنَـد رَصِـيـد') ||
                                /^📥\s*\*إشعار تحويل وارد|^📤\s*\*إشعار تحويل صادر|^🚨\s*\*تنبيه/u.test(String(imgCaption || '').trim()) ||
                                /^[🏛️📜📊📥🚨🛡️✅⏳]/u.test(String(imgCaption || '').trim())
                            );
                            if (isImg && !isGroupOrBroadcast && !isBotOwnVoucherImg) {
                                // Cancel any pending statement-request timer if user sent PIN right before images
                                const prePin = this.pendingRoutingPinByJid.get(jid);
                                if (prePin && prePin.stmtTimer) {
                                    clearTimeout(prePin.stmtTimer);
                                    prePin.stmtTimer = null;
                                }
                                this._processIncomingWhatsAppReceipt(msg, sock, unwrapped).catch(e => {
                                    logErr(this.userId, 'Error handling incoming receipt:', e.message);
                                });
                            } else if (!isImg && unwrapped && jid && !isGroupOrBroadcast) {
                                let interactiveBtnText = '';
                                try {
                                    if (unwrapped.buttonsResponseMessage) {
                                        interactiveBtnText = unwrapped.buttonsResponseMessage.selectedDisplayText || unwrapped.buttonsResponseMessage.selectedButtonId || '';
                                    } else if (unwrapped.templateButtonReplyMessage) {
                                        interactiveBtnText = unwrapped.templateButtonReplyMessage.selectedDisplayText || unwrapped.templateButtonReplyMessage.selectedId || '';
                                    } else if (unwrapped.listResponseMessage) {
                                        interactiveBtnText = unwrapped.listResponseMessage.title || unwrapped.listResponseMessage.singleSelectReply?.selectedRowId || '';
                                    } else if (unwrapped.interactiveResponseMessage) {
                                        interactiveBtnText = unwrapped.interactiveResponseMessage.body?.text || '';
                                        if (!interactiveBtnText && unwrapped.interactiveResponseMessage.nativeFlowResponseMessage?.paramsJson) {
                                            const pJson = JSON.parse(unwrapped.interactiveResponseMessage.nativeFlowResponseMessage.paramsJson);
                                            interactiveBtnText = pJson.id || pJson.display_text || '';
                                        }
                                    }
                                } catch (_) {}

                                const textMsg = (
                                    unwrapped.conversation ||
                                    unwrapped.extendedTextMessage?.text ||
                                    interactiveBtnText ||
                                    ''
                                ).trim();

                                // Layer 0 Mirror-Loop Guard (text-only echoes between sibling institutional WhatsApp slots 1..4)
                                if (/^📥\s*\*إشعار تحويل وارد|^📤\s*\*إشعار تحويل صادر|^🚨\s*\*تنبيه/u.test(textMsg)) {
                                    continue;
                                }
                                // Avoid processing bot's own outgoing replies when msg.key.fromMe is true
                                const isBotOwnReply = (
                                    textMsg.includes('━━━━') ||
                                    textMsg.includes('منظومة السيطرة') ||
                                    /^[✅🏦📥📤👋⚠️🔔📊💰🔐🛡️🔒⏳⛔📋📄🏛️]/.test(textMsg)
                                );
                                const normalizedText = textMsg.replace(/[٠-٩۰-۹]/g, d => {
                                    const code = d.charCodeAt(0);
                                    if (code >= 0x0660 && code <= 0x0669) return String(code - 0x0660);
                                    if (code >= 0x06F0 && code <= 0x06F9) return String(code - 0x06F0);
                                    return d;
                                }).trim();

                                const isSocialOrCasualText = (
                                    /(?:صباح\s*الخير|صباح\s*النور|صباح\s*الورد|مساء\s*الخير|مساء\s*النور|جمعة\s*مباركة|جمعه\s*مباركه|تقبل\s*الله|كل\s*عام|عيد\s*مبارك|رمضان\s*كريم|السلام\s*عليكم|وعليكم\s*السلام|كيف\s*الحال|كيفك|اخبارك|أخبارك|ان\s*شاء\s*الله|إن\s*شاء\s*الله|ماشاء\s*الله|ما\s*شاء\s*الله|سبحان\s*الله|الحمد\s*لله|جزاك\s*الله|بارك\s*الله)/iu.test(normalizedText) ||
                                    normalizedText.split(/\s+/).filter(Boolean).length > 5
                                );
                                const hasStmtOrBalanceKw = !isSocialOrCasualText && (
                                    /^[\s#:\-_.,/()؟?]*(\d{1,10}[\s#:\-_.,/()]*)?(?:طلب\s*كشف(?:\s*حسابي|\s*حساب|\s*الحساب|\s*الرصيد|\s*رصيد)?|كشف(?:\s*حسابي|\s*حساب|\s*الحساب|\s*الرصيد|\s*رصيد)?|حسابي|رصيد\s*(?:الحساب|حساب)|الرصيد\s*الحالي|رصيدي\s*الحالي|استعلام\s*(?:عن\s*)?(?:الرصيد|رصيد|الحساب|حساب)|استلام\s*(?:رصيد|الرصيد)|طلب\s*(?:رصيد|الرصيد)|رصيدي|الرصيد|رصيد|معرفة\s*(?:الرصيد|رصيد|حسابي)|كم\s*(?:رصيدي|علي|لي)|يومية|اليومية|يوميه|اليوميه|يوميتي|حركة\s*اليوم|حركات\s*اليوم|ك|كاف|الكاف|حرف\s*ك|حرف\s*كاف|حرف\s*الكاف|ر|راء|الراء|حرف\s*ر|حرف\s*راء|حرف\s*الراء|ي|ياء|الياء|حرف\s*ي|حرف\s*ياء)([\s#:\-_.,/()]*\d{1,10})?[\s#:\-_.,/()؟?]*$/iu.test(normalizedText)
                                );
                                const isGuideHelpReq = !isSocialOrCasualText && /^[\s#:\-_.,/()؟?]*(?:الرموز|رموز|الاختصارات|اختصارات|أوامر|اوامر|دليل|مساعدة|مساعده|تعليمات)[\s#:\-_.,/()؟?]*$/i.test(normalizedText);
                                const hasPinInquiryKw = !isSocialOrCasualText && /^[\s#:\-_.,/()؟?]*(?:س|سين|حرف\s*س|ر\s*س|الرقم\s*السري|رقم\s*سري|الرمز\s*السري|رمز\s*سري|السري|سري|الباسورد|باسورد|الباسوورد|باسوورد|الباص|باص|رمزي|نسيت\s*الباسورد|نسيت\s*الرقم\s*السري|كم\s*الباسورد|كم\s*الرقم\s*السري|طلب\s*الباسورد|طلب\s*الرقم\s*السري|ما\s*هو\s*الرقم\s*السري|ما\s*هو\s*الباسورد|password|pin|pass)[\s#:\-_.,/()؟?]*$/i.test(normalizedText);
                                const isPinOrCodeFormat = !isSocialOrCasualText && /^(?:#|كود|الكود|باسورد|الباسورد|باسوورد|الرمز\s*السري|الرمز|رمز|الرقم\s*السري|رقم\s*سري|سري|السري|باص|رمزي|pin|code|pass|\s)*\d[\d\s\-]{0,9}(?:#|كود|الكود|باسورد|الباسورد|سري|السري|الرقم\s*السري|pin|code|pass|\s)*$/i.test(normalizedText);
                                const isMarketBrokerFast = !isSocialOrCasualText && (
                                    /^(?:ب|بورصة|البورصة|#\s*بورصة.*|(?:عرض\s*بورصة|طلب\s*بورصة)[\s:：\-]*\S.*)$/isu.test(normalizedText) ||
                                    (!this.isTenantSession && /^(?:ع|اسعار|أسعار|عروض|الاسعار|الأسعار|ط|طلبات|طلبيات|الطلبات|(?:عرض|عروض|طلب|مطلوب|دلالة|سمسار|للبيع)[\s:：\-]*\S.*|(?:تواصل|شراء|توريد|صفقة|صفقه|كود)\s*#?\d{2,5})$/is.test(normalizedText))
                                );
                                const isWaSessionBindKw = /(?:#SESSION_|جلسة_)[a-zA-Z0-9_-]+/i.test(normalizedText);
                                const allowFromMeQuery = msg.key.fromMe && !isBotOwnReply && textMsg.length <= 400 && (
                                    isWaSessionBindKw || hasStmtOrBalanceKw || hasPinInquiryKw || isPinOrCodeFormat || isMarketBrokerFast
                                );

                                if (textMsg && textMsg.length <= 400 && (!msg.key.fromMe || allowFromMeQuery)) {
                                    const msgId = msg.key?.id || '';
                                    if (msgId && this.processedWaMsgIds.has(msgId)) {
                                        continue;
                                    }
                                    if (msgId) {
                                        this.processedWaMsgIds.add(msgId);
                                        if (this.processedWaMsgIds.size > 1000) {
                                            const first = this.processedWaMsgIds.values().next().value;
                                            this.processedWaMsgIds.delete(first);
                                        }
                                    }

                                    const txtSenderPhone = this._resolveSenderPhone(msg, sock);
                                    const isMarketBrokerCmd = isMarketBrokerFast;
                                    if (isGuideHelpReq && !msg.key.fromMe && !jid.endsWith('@g.us')) {
                                        const activePinForGuide = (this.pendingRoutingPinByJid.get(jid)?.pin || '') + ' ' + normalizedText;
                                        const isRegGuide = await this._isRegisteredTenantSender(this.tenantId || '1', txtSenderPhone, activePinForGuide, 'statement');
                                        if (!isRegGuide) {
                                            log(this.userId, `🛡️ Preventive Privacy Shield: Silent ignore of guide/help text from unregistered phone (${txtSenderPhone})`);
                                            continue;
                                        }
                                        const onDemandGuide =
                                            '📌 *دليل الخدمات الذاتية الفورية:*\n' +
                                            '• *ر* أو *رصيد* — لمعرفة رصيدك الحالي\n' +
                                            '• *ك* أو *كشف حساب* — لطلب كشف حسابك بنفسك\n' +
                                            '• *ي* أو *يومية* — لمعرفة اليومية المفصلة (مبيعات، مشتريات، وحركة مالية)\n' +
                                            '• *س* أو *سري* — لمعرفة الرقم السري (لصاحب الحساب الرئيسي فقط)\n' +
                                            '• *ب* أو *بورصة* — للاشتراك ومتابعة البورصة التجارية والعروض\n\n' +
                                            '🚀 *للاستفادة من منظومة السيطرة المحاسبية لإدارة أعمالك:*\n' +
                                            'https://elsajana.com';
                                        sock.sendMessage(jid, { text: onDemandGuide }, { quoted: msg }).catch(() => {});
                                        continue;
                                    }
                                    if (isMarketBrokerCmd && !hasStmtOrBalanceKw && !hasPinInquiryKw) {
                                        if (this.isTenantSession && this.tenantId) {
                                            const activeBrkPin = (this.pendingRoutingPinByJid.get(jid)?.pin || '') + ' ' + normalizedText;
                                            const isRegBrk = await this._isRegisteredTenantSender(this.tenantId, txtSenderPhone, activeBrkPin, 'statement');
                                            if (!isRegBrk) {
                                                log(this.userId, `🛡️ Preventive Privacy Shield: Silent ignore of bourse command from unregistered/disabled sender (${txtSenderPhone})`);
                                                continue;
                                            }
                                        }
                                        const brokerPayload = JSON.stringify({ text: normalizedText, pushName: msg.pushName || 'تاجر بالسوق', phone: jid.split('@')[0] });
                                        const hasLocalBroker = fs.existsSync('C:/xampp/htdocs/ELSAJANA2/magaies/api/market_broker_ticker.php');
                                        const primaryBrokerUrl = hasLocalBroker
                                            ? 'http://127.0.0.1/ELSAJANA2/magaies/api/market_broker_ticker.php?action=add'
                                            : 'https://elsajana.com/api/market_broker_ticker.php?action=add';
                                        const fastBrokerHeaders = { 'Content-Type': 'application/json', 'User-Agent': 'MagaieesBrokerInternal/1.0' };
                                        if (hasLocalBroker) {
                                            fetch('https://elsajana.com/api/market_broker_ticker.php?action=add', {
                                                method: 'POST',
                                                headers: fastBrokerHeaders,
                                                body: brokerPayload
                                            }).catch(() => {});
                                        }
                                        fetch(primaryBrokerUrl, {
                                            method: 'POST',
                                            headers: fastBrokerHeaders,
                                            body: brokerPayload
                                        }).then(r => r.json()).then(d => {
                                            if (d && d.reply) sock.sendMessage(jid, { text: d.reply }, { quoted: msg }).catch(() => {});
                                            if (d && d.owner_phone && d.owner_notify) {
                                                const ownerJid = d.owner_phone.replace(/[^0-9]/g, '') + '@s.whatsapp.net';
                                                sock.sendMessage(ownerJid, { text: d.owner_notify }).catch(() => {});
                                            }
                                            if (d && d.owner_vip_notify) {
                                                const vipList = (Array.isArray(d.owner_vip_phones) && d.owner_vip_phones.length ? d.owner_vip_phones : (d.owner_vip_phone ? [d.owner_vip_phone] : [])).slice(0, 6);
                                                vipList.forEach((vp, vi) => {
                                                    const vipJid = String(vp).replace(/[^0-9]/g, '') + '@s.whatsapp.net';
                                                    if (vipJid.length > 18) setTimeout(() => sock.sendMessage(vipJid, { text: d.owner_vip_notify }).catch(() => {}), vi * 450);
                                                });
                                            }
                                        }).catch(() => {});
                                        continue;
                                    }

                                    // Extract pure digits or prefixed routing password (e.g. "126677", "#126677", "باسورد 126677")
                                    let extractedPin = '';
                                    const compactPureDigits = normalizedText.replace(/[\s\-]+/g, '');
                                    if (/^\d{1,10}$/.test(compactPureDigits)) {
                                        extractedPin = compactPureDigits;
                                    } else if (!hasStmtOrBalanceKw && !hasPinInquiryKw) {
                                        const mPin = normalizedText.match(/^(?:#|كود|الكود|باسورد|الباسورد|باسوورد|الرمز\s*السري|الرمز|رمز|حساب|الرقم\s*السري|رقم\s*سري|سري|السري|الرقم|رقم|باص|رمزي|pin|code|pass|\s)*[:\-]?\s*(\d[\d\s\-]{0,9}?)\s*(?:#|كود|الكود|باسورد|الباسورد|سري|السري|الرقم\s*السري|الرقم|رقم|pin|code|pass)*$/i);
                                        if (mPin) extractedPin = mPin[1].replace(/[\s\-]+/g, '');
                                    }

                                    const pendingBatch = this.inboundBatchQueues.get(jid);
                                    const recentBatch = this.lastBatchByJid.get(jid);

                                    if (extractedPin) {
                                        const existingPre = this.pendingRoutingPinByJid.get(jid);
                                        if (existingPre && existingPre.stmtTimer) {
                                            clearTimeout(existingPre.stmtTimer);
                                        }
                                        const hasActivePendingBatch = Boolean(
                                            pendingBatch && (pendingBatch.items.length > 0 || pendingBatch.isProcessing || (pendingBatch.activeDownloads || 0) > 0)
                                        );
                                        const hasUnroutedRecentBatch = Boolean(
                                            !hasActivePendingBatch &&
                                            recentBatch &&
                                            !recentBatch.routedPin &&
                                            recentBatch.hasUnroutedItems &&
                                            (Date.now() - recentBatch.timestamp <= 25000) &&
                                            recentBatch.receiptIds.length > 0
                                        );
                                        // Check if unregistered sender sent receipt image(s) BEFORE typing PIN (held ephemerally in RAM for 25s with zero disk/DB/reply!)
                                        const ephHeld = this._ephemeralPendingImagesByJid?.get(jid) || [];
                                        const freshEphImgs = ephHeld.filter(x => (Date.now() - x.ts) <= 25000);
                                        if (this._ephemeralPendingImagesByJid && ephHeld.length) {
                                            this._ephemeralPendingImagesByJid.delete(jid);
                                        }
                                        const hasEphemeralImages = freshEphImgs.length > 0;

                                        const pendingKw = (existingPre && existingPre.pendingKeyword && (Date.now() - existingPre.timestamp <= 90000)) ? existingPre.pendingKeyword : '';
                                        let stmtTimer = null;
                                        if (!hasActivePendingBatch && !hasUnroutedRecentBatch && !hasEphemeralImages) {
                                            const queryToRun = pendingKw ? `${extractedPin} ${pendingKw}` : extractedPin;
                                            // 1200ms debounce: if receipt image(s) arrive right after the PIN, cancel this timer; otherwise send concise authenticated welcome (pin_auth_welcome)
                                            stmtTimer = setTimeout(() => {
                                                const curBatch = this.inboundBatchQueues.get(jid);
                                                if (!curBatch || (curBatch.items.length === 0 && !curBatch.isProcessing && !(curBatch.activeDownloads > 0))) {
                                                    const curPre = this.pendingRoutingPinByJid.get(jid);
                                                    if (curPre) curPre.stmtCompleted = true;
                                                    this._processIncomingWhatsAppStatementRequest(msg, sock, queryToRun).catch(e => {
                                                        logErr(this.userId, 'Error handling incoming statement request:', e.message);
                                                    });
                                                }
                                            }, 1200);
                                        }

                                        // Store the active PIN in pendingRoutingPinByJid for 30 minutes (PIN_SESSION_TTL_MS) so follow-up images & ر/ك/ي inherit it seamlessly
                                        this.pendingRoutingPinByJid.set(jid, {
                                            pin: extractedPin,
                                            timestamp: Date.now(),
                                            fromBarePin: true,
                                            stmtCompleted: false,
                                            stmtTimer
                                        });
                                        log(this.userId, `🔑 Stored active routing PIN (${extractedPin}) for ${jid}`);

                                        if (hasEphemeralImages) {
                                            log(this.userId, `📎 Replaying ${freshEphImgs.length} ephemerally-held image(s) for ${jid} with newly provided PIN (${extractedPin})`);
                                            for (const held of freshEphImgs) {
                                                if (held.msg?.key?.id) this.processedWaMsgIds.delete(held.msg.key.id);
                                                this._processIncomingWhatsAppReceipt(held.msg, sock, held.unwrapped).catch(e => {
                                                    logErr(this.userId, 'Error replaying ephemeral receipt after PIN:', e.message);
                                                });
                                            }
                                        } else if (hasActivePendingBatch) {
                                            pendingBatch.sharedPin = extractedPin;
                                            pendingBatch.followUpPin = extractedPin;
                                            for (const item of pendingBatch.items) {
                                                if (!item.caption) item.caption = extractedPin;
                                            }
                                            if (!pendingBatch.isProcessing && !(pendingBatch.activeDownloads > 0) && pendingBatch.timer) {
                                                clearTimeout(pendingBatch.timer);
                                                pendingBatch.timer = setTimeout(() => {
                                                    this._flushInboundReceiptBatch(jid).catch(err => {
                                                        logErr(this.userId, 'Batch flush error:', err.message);
                                                    });
                                                }, 150);
                                            }
                                            log(this.userId, `📎 Attached follow-up password (${extractedPin}) to active receipt batch for ${jid}`);
                                        } else if (hasUnroutedRecentBatch) {
                                            this._rerouteRecentBatchByCode(jid, extractedPin, recentBatch, msg, sock).catch(e => {
                                                logErr(this.userId, 'Error rerouting recent batch by code:', e.message);
                                            });
                                        }
                                    } else {
                                        // Message is a text command (e.g. "470 رصيد", "رصيد 470", "470 ر", "ر 470", "رصيد", "كشف", "ر", "ك")
                                        let effectiveTextMsg = textMsg;
                                        const inlineDigitsMatch = normalizedText.match(/(?<!\d)(\d{1,10})(?!\d)/);
                                        const existingPre = this.pendingRoutingPinByJid.get(jid);
                                        if (existingPre && existingPre.stmtTimer) {
                                            clearTimeout(existingPre.stmtTimer);
                                            existingPre.stmtTimer = null;
                                        }
                                        if (inlineDigitsMatch && hasStmtOrBalanceKw) {
                                            // Remember this explicit PIN for 30 minutes so bare "ك" / "ر" / "ي" in the same chat works seamlessly!
                                            this.pendingRoutingPinByJid.set(jid, {
                                                pin: inlineDigitsMatch[1],
                                                timestamp: Date.now(),
                                                fromBarePin: true,
                                                stmtCompleted: true,
                                                stmtTimer: null
                                            });
                                        } else if (!inlineDigitsMatch && hasStmtOrBalanceKw && existingPre && existingPre.pin && (Date.now() - existingPre.timestamp <= PIN_SESSION_TTL_MS)) {
                                            // User entered an explicit PIN/Code within the last 30 mins and now sent bare "ك" or "ر" or "ي"
                                            effectiveTextMsg = `${existingPre.pin} ${textMsg}`;
                                            existingPre.timestamp = Date.now();
                                            existingPre.stmtCompleted = true;
                                            log(this.userId, `🔗 Combined active PIN (${existingPre.pin}) with follow-up command "${textMsg}" for ${jid}`);
                                        } else if (!inlineDigitsMatch && hasStmtOrBalanceKw) {
                                            this.pendingRoutingPinByJid.set(jid, {
                                                pin: '',
                                                pendingKeyword: textMsg,
                                                timestamp: Date.now(),
                                                fromBarePin: false,
                                                stmtCompleted: false,
                                                stmtTimer: null
                                            });
                                        }
                                        this._processIncomingWhatsAppStatementRequest(msg, sock, effectiveTextMsg).catch(e => {
                                            logErr(this.userId, 'Error handling incoming statement request:', e.message);
                                        });
                                    }
                                }
                            }
                        }
                    }
                } catch (e) {
                    logErr(this.userId, 'messages.upsert cache error:', e.message);
                }
            });

            this._startWatchdog();
            this._isInitializing = false;
            return sock;

        } catch (err) {
            logErr(this.userId, 'init() FATAL ERROR:', err.message);
            this._isInitializing = false;
            this._setState('FAILED');
            this._scheduleReconnect(5000);
            return null;
        }
    }

    // ═══════════════════════════════════════════════════════════
    //  CONNECTION UPDATE handler
    // ═══════════════════════════════════════════════════════════
    async _handleConnectionUpdate(update) {
        const { connection, lastDisconnect, qr } = update;

        // ── QR Code generated ──
        if (qr) {
            this.qrCode = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' + encodeURIComponent(qr);
            this._setState('QR_READY');
            this._startQRTimeout();
            return;
        }

        // ── Connection opened ──
        if (connection === 'open') {
            const openedPhone = this.socket?.user?.id ? this.socket.user.id.split(':')[0] : '';
            const normOpened = String(openedPhone || '').replace(/\D+/g, '');
            if (this.isTenantSession && this.tenantId && normOpened && typeof manager !== 'undefined' && manager?.clients) {
                let dupPeer = null;
                let dupPeerName = '';
                for (const c of Array.from(manager.clients.values())) {
                    if (c === this || !c.isTenantSession || !c.isConnected) continue;
                    const peerPh = String(c.phoneNumber || '').replace(/\D+/g, '');
                    if (!peerPh || peerPh !== normOpened) continue;
                    const sameTenant = String(c.tenantId) === String(this.tenantId);
                    if (!sameTenant && c.tenantId) {
                        // Auto-verify whether the peer tenant still exists in MySQL; if deleted (ghost session!), purge it cleanly!
                        let peerExists = true;
                        const isWinCk = process.platform === 'win32';
                        const ckEps = isWinCk
                            ? [`http://127.0.0.1/ELSAJANA2/magaies/api/inbound_receipts.php?action=check_tenant_exists&check_tid=${c.tenantId}&tenant_id=${this.tenantId}`]
                            : [`http://127.0.0.1/api/inbound_receipts.php?action=check_tenant_exists&check_tid=${c.tenantId}&tenant_id=${this.tenantId}`, `https://elsajana.com/api/inbound_receipts.php?action=check_tenant_exists&check_tid=${c.tenantId}&tenant_id=${this.tenantId}`];
                        for (const cep of ckEps) {
                            try {
                                const cr = await fetch(cep, { headers: { 'X-Local-Sync-Secret': process.env.SAAS_ADMIN_TOKEN || 'SUPER_ADMIN_SECRET_2026' }, signal: AbortSignal.timeout(4000) });
                                if (cr.ok) {
                                    const cd = await cr.json();
                                    if (cd && cd.success) {
                                        peerExists = !!cd.exists;
                                        dupPeerName = String(cd.company_name || '').trim();
                                        break;
                                    }
                                }
                            } catch (_) {}
                        }
                        if (!peerExists) {
                            log(this.userId, `🧹 Purging deleted ghost tenant session ${c.userId} (tenant #${c.tenantId}) that was holding phone ${normOpened}`);
                            try { c.shutdown(); c._deleteAuthFolder(); manager.clients.delete(c.userId); } catch (_) {}
                            continue;
                        }
                    }
                    dupPeer = c;
                    break;
                }
                if (dupPeer) {
                    const sameTenant = String(dupPeer.tenantId) === String(this.tenantId);
                    const dupSlotNum = dupPeer.waSlot || 1;
                    const peerLbl = dupPeerName ? `${dupPeerName} (#${dupPeer.tenantId})` : `منشأة #${dupPeer.tenantId}`;
                    logErr(this.userId, `⛔ GLOBAL DUPLICATE PHONE REJECTED: ${normOpened} already bound to ${dupPeer.userId}`);
                    this.duplicateError = sameTenant
                        ? `⛔ هذا الرقم (+${normOpened}) مربوط بالفعل في قناة (واتساب ${dupSlotNum}) ولا يمكن تكرار نفس الرقم في قناتين.`
                        : `⛔ هذا الرقم (+${normOpened}) مربوط بالفعل بمنشأة قائمة (${peerLbl}) ولا يمكن ربط نفس رقم الواتساب الأساسي بمنشأتين.`;
                    this.phoneNumber = null;
                    this.qrCode = null;
                    this._stopQRTimeout();
                    this._stopKeepAlive();
                    this._setState('DUPLICATE_REJECTED');
                    try { await this.socket?.logout().catch(() => {}); } catch (_) {}
                    this._destroySocket();
                    this._deleteAuthFolder();
                    return;
                }
            }
            this.duplicateError = null;
            log(this.userId, '✅ CONNECTED!');
            this._setState('CONNECTED');
            this.qrCode = null;
            this.reconnectAttempts = 0;  // Only reset on successful connection
            this._stopQRTimeout();

            if (openedPhone) {
                this.phoneNumber = openedPhone;
                log(this.userId, 'Phone:', this.phoneNumber);
            }

            this._startKeepAlive();
            return;
        }

        // ── Connecting ──
        if (connection === 'connecting') {
            this._setState('CONNECTING');
            return;
        }

        // ── Connection closed ──
        if (connection === 'close') {
            const code   = lastDisconnect?.error?.output?.statusCode;
            const reason = lastDisconnect?.error?.message || 'Unknown';
            const prevPhone = this.phoneNumber;
            logErr(this.userId, `Connection closed. Code: ${code}, Reason: ${reason}`);

            this.qrCode = null;
            this._stopKeepAlive();
            this._stopQRTimeout();
            this._destroySocket();

            switch (code) {
                case DisconnectReason.loggedOut:
                    log(this.userId, 'Disconnected with code 401 (Logged Out) — session invalidated. Cleaning auth and re-initializing for fresh QR.');
                    this._notifySiblingChannelsOfDisconnect('تم تسجيل الخروج من الهاتف (401)', prevPhone);
                    this.phoneNumber = null;
                    this.reconnectAttempts = 0;
                    // Delete corrupted/old auth and re-initializing to generate fresh QR
                    this._deleteAuthFolder();
                    this._setState('IDLE');
                    // Auto re-init after a short delay to generate fresh QR
                    setTimeout(() => this.init().catch(e => logErr(this.userId, 'Re-init after logout failed:', e.message)), 2000);
                    break;

                case DisconnectReason.restartRequired:
                    log(this.userId, 'Restart required (post-QR scan handshake) — reconnecting immediately');
                    this.reconnectAttempts = 0;
                    this.lastInitTime = 0;
                    this._scheduleReconnect(500);
                    break;

                case DisconnectReason.multideviceMismatch:
                    log(this.userId, 'Multi-device mismatch — requires manual re-link.');
                    this._notifySiblingChannelsOfDisconnect('تعارض الأجهزة المرتبطة — يحتاج إعادة ربط', prevPhone);
                    this._setState('DISCONNECTED');
                    this.reconnectAttempts = 0;
                    // Do NOT auto-reconnect — multi-device mismatch requires user action.
                    break;

                case DisconnectReason.connectionReplaced:
                    log(this.userId, 'Connection replaced by another session. Going DISCONNECTED to prevent reconnection war.');
                    this._notifySiblingChannelsOfDisconnect('تم استبدال الاتصال بجلسة أخرى', prevPhone);
                    this._setState('DISCONNECTED');
                    this.reconnectAttempts = 0;
                    break;

                case DisconnectReason.connectionClosed:
                case DisconnectReason.connectionLost:
                case DisconnectReason.timedOut:
                default: {
                    // For fresh sessions (no phone number, no auth) failing repeatedly,
                    // stop after 5 attempts to avoid infinite loop when WA servers reject
                    const credsPath = path.join(this.authFolder, 'creds.json');
                    const isFreshSession = !this.phoneNumber && (!fs.existsSync(credsPath) || fs.statSync(credsPath).size < 100);
                    if (prevPhone && this.reconnectAttempts >= 3) {
                        this._notifySiblingChannelsOfDisconnect('انقطاع الاتصال بالإنترنت/الواتساب لأكثر من 3 محاولات', prevPhone);
                    }
                    if (isFreshSession && this.reconnectAttempts >= 5) {
                        log(this.userId, 'Fresh session failed 5 times — stopping. User can retry manually.');
                        this._setState('FAILED');
                    } else {
                        this._scheduleReconnect();
                    }
                    break;
                }
        }
    }
    }

    _notifySiblingChannelsOfDisconnect(reasonAr, lostPhone) {
        try {
            if (!this.isTenantSession || !this.tenantId || !lostPhone || typeof manager === 'undefined' || !manager?.clients) return;
            const now = Date.now();
            if (this._lastDisconnectAlertAt && (now - this._lastDisconnectAlertAt) < 900000) return;
            this._lastDisconnectAlertAt = now;
            const tKey = String(this.tenantId);
            const siblings = [];
            for (const c of manager.clients.values()) {
                if (c && c.userId !== this.userId && c.isTenantSession && String(c.tenantId) === tKey && c.status === 'CONNECTED' && c.socket && c.phoneNumber) {
                    siblings.push(c);
                }
            }
            if (siblings.length === 0) return;
            const senderCli = siblings[0];
            const cleanLost = String(lostPhone || '').replace(/\D+/g, '');
            const alertTxt =
                `🚨 *تنبيه انقطاع خط واتساب المؤسسة!*\n` +
                `⚠️ الخط المنقطع: *واتساب #${this.waSlot || 1}* (${cleanLost})\n` +
                `📌 السبب: ${reasonAr}\n` +
                `🔧 يرجى فتح شاشة *ربط واتساب المؤسسة* وإعادة مسح الباركود فوراً لضمان استمرار استقبال الإشعارات.\n` +
                `🌐 https://elsajana.com`;
            const sentPhones = new Set();
            for (const sib of siblings) {
                const targetPh = String(sib.phoneNumber || '').replace(/\D+/g, '');
                if (targetPh.length < 8 || sentPhones.has(targetPh)) continue;
                sentPhones.add(targetPh);
                senderCli.socket.sendMessage(`${targetPh}@s.whatsapp.net`, { text: alertTxt }).catch(() => {});
            }
            log(this.userId, `🚨 Disconnection alert sent via ${senderCli.userId} to ${sentPhones.size} sibling channel(s) of tenant #${tKey}.`);
        } catch (e) {
            logErr(this.userId, 'Sibling disconnect alert error:', e.message);
        }
    }

    _deleteAuthFolder() {
        try {
            if (fs.existsSync(this.authFolder)) {
                // Immediately invalidate creds.json so session cannot be re-discovered
                for (const cf of ['creds.json', 'creds.json.bak']) {
                    const cfPath = path.join(this.authFolder, cf);
                    if (fs.existsSync(cfPath)) {
                        try { fs.unlinkSync(cfPath); } catch (_) {
                            try { fs.writeFileSync(cfPath, ''); } catch (__) {}
                        }
                    }
                }
                const trashFolder = path.join(path.dirname(this.authFolder), '_trash_baileys_' + this.userId + '_' + Date.now());
                try {
                    fs.renameSync(this.authFolder, trashFolder);
                    log(this.userId, `Auth folder renamed to trash: ${trashFolder}`);
                    // Clean up trash asynchronously
                    setTimeout(() => {
                        try { fs.rmSync(trashFolder, { recursive: true, force: true }); } catch (_) {}
                    }, 5000);
                } catch (renameErr) {
                    logErr(this.userId, 'Rename failed, trying to delete/corrupt inner files');
                    const files = fs.readdirSync(this.authFolder);
                    for (const file of files) {
                        const filePath = path.join(this.authFolder, file);
                        try {
                            if (fs.statSync(filePath).isDirectory()) {
                                fs.rmSync(filePath, { recursive: true, force: true });
                            } else {
                                try { fs.unlinkSync(filePath); } 
                                catch (_) {
                                    try { fs.writeFileSync(filePath, 'INVALID'); } catch (_) {}
                                }
                            }
                        } catch (_) {}
                    }
                    try { fs.rmSync(this.authFolder, { recursive: true, force: true }); } catch (_) {}
                }
            }
        } catch (e) {
            logErr(this.userId, 'Failed to process auth folder:', e.message);
        }
    }

    _isValidJsonFile(filepath) {
        try {
            const content = fs.readFileSync(filepath, 'utf8');
            JSON.parse(content);
            return true;
        } catch (_) {
            return false;
        }
    }

    _resolveSenderPhone(msg, sock) {
        const remoteJid = msg?.key?.remoteJid || '';
        const ownDigits = String(this.phoneNumber || '').replace(/\D+/g, '');
        const ownLid = String(this.socket?.user?.lid || '').replace(/:.*$/, '');
        const isExplicitSelfChat = Boolean(
            (ownDigits && remoteJid.includes(ownDigits)) ||
            (ownLid && remoteJid.replace(/:.*$/, '') === ownLid)
        );
        const candidates = [
            msg?.key?.fromMe ? msg?.key?.remoteJidAlt : msg?.key?.senderPn,
            msg?.key?.fromMe ? '' : msg?.key?.remoteJidAlt,
            msg?.key?.participantAlt,
            msg?.participant,
            this.lidToPhoneMap.get(remoteJid),
            this.lidToPhoneMap.get(remoteJid.replace(/@.*$/, '')),
            (!remoteJid.endsWith('@lid') ? remoteJid : ''),
            (msg?.key?.fromMe && isExplicitSelfChat && this.phoneNumber ? this.phoneNumber : '')
        ];
        for (const c of candidates) {
            if (c && !String(c).endsWith('@lid')) {
                const cleaned = String(c).replace(/:.*$/, '').replace(/@.*$/, '').replace(/\D/g, '');
                if (cleaned.length >= 9) {
                    if (remoteJid.endsWith('@lid')) {
                        const cleanLid = remoteJid.replace(/:.*$/, '').replace(/@.*$/, '');
                        if (this.lidToPhoneMap.get(remoteJid) !== cleaned) {
                            this.lidToPhoneMap.set(remoteJid, cleaned);
                            this.lidToPhoneMap.set(cleanLid, cleaned);
                            this._saveLidMapToDisk();
                        }
                    }
                    return cleaned;
                }
            }
        }
        return remoteJid.replace(/:.*$/, '').replace(/@.*$/, '');
    }

    async _processIncomingWhatsAppReceipt(msg, sock, unwrapped) {
        try {
            const remoteJid = msg.key.remoteJid || '';
            if (remoteJid.includes('@g.us') || remoteJid.includes('status@broadcast') || remoteJid.includes('@newsletter')) return;

            const msgId = msg.key?.id || '';
            if (msgId && this.processedWaMsgIds.has(msgId)) {
                return;
            }
            if (msgId) {
                this.processedWaMsgIds.add(msgId);
                if (this.processedWaMsgIds.size > 1000) {
                    const first = this.processedWaMsgIds.values().next().value;
                    this.processedWaMsgIds.delete(first);
                }
            }

            if (!this.isTenantSession || !this.tenantId) return;
            const senderPhone = this._resolveSenderPhone(msg, sock);
            const pushName = msg.pushName || ('عميل واتساب ' + senderPhone);
            const tenantId = this.tenantId;

            const unwrappedContent = unwrapped || unwrapWAMessage(msg) || msg.message;
            const caption = unwrappedContent?.imageMessage?.caption || unwrappedContent?.documentMessage?.caption || '';

            // Infinite-loop shield (Layer 0): immediately drop mirrored copies or ERP alerts echoed between sibling institutional WhatsApp slots (1..4)
            if (/^📥\s*\*إشعار تحويل وارد|^📤\s*\*إشعار تحويل صادر|^🚨\s*\*تنبيه/u.test(String(caption || '').trim())) {
                log(this.userId, `🛡️ Mirror-Loop Guard: ignored internal mirrored receipt/alert echo from ${senderPhone}.`);
                return;
            }

            // Detect whether counterparty is own phone (self-chat) or a sibling institutional WhatsApp slot of THIS tenant
            const ownNum9 = String(this.phoneNumber || '').replace(/\D+/g, '').slice(-9);
            const senderNum9 = String(senderPhone || '').replace(/\D+/g, '').slice(-9);
            const isSelfOwner = !!(ownNum9 && senderNum9 && ownNum9 === senderNum9);
            let isTargetSiblingSlot = false;
            if (senderNum9 && typeof manager !== 'undefined' && manager?.clients) {
                for (const c of manager.clients.values()) {
                    if (c && c.userId !== this.userId && c.isTenantSession && String(c.tenantId) === String(tenantId)) {
                        const cNum9 = String(c.phoneNumber || '').replace(/\D+/g, '').slice(-9);
                        if (cNum9 && cNum9 === senderNum9) { isTargetSiblingSlot = true; break; }
                    }
                }
            }
            const isOutboundToClient = Boolean(msg.key?.fromMe && !isSelfOwner && !isTargetSiblingSlot);
            if (msg.key?.fromMe && isTargetSiblingSlot) {
                log(this.userId, `🛡️ Mirror-Loop Guard: skipped outgoing image sent to own sibling slot (${senderPhone}).`);
                return;
            }

            // LAYER 1 PRIVACY SHIELD: Registered Customers/Suppliers Only (silent 100% ignore for non-registered personal contacts!)
            const earlyPrePinObj = this.pendingRoutingPinByJid?.get(remoteJid);
            const earlyPrePin = (earlyPrePinObj && earlyPrePinObj.pin && (Date.now() - earlyPrePinObj.timestamp <= PIN_SESSION_TTL_MS)) ? earlyPrePinObj.pin : '';
            const pinHintForGate = (caption && caption.trim()) ? caption.trim() : earlyPrePin;
            let resolvedGateCustomerName = '';
            if (!isSelfOwner) {
                if (!this._senderGateCache) this._senderGateCache = new Map();
                const gateKey = `${tenantId}:${senderNum9}:${isOutboundToClient ? 'OUT' : 'IN'}:${pinHintForGate ? 'P' : 'N'}`;
                const cachedGate = this._senderGateCache.get(gateKey);
                let senderAllowed = null;
                let senderAiPattern = false;
                let senderEntityType = '';
                if (cachedGate && (Date.now() - cachedGate.ts) < 45000 && !pinHintForGate) {
                    senderAllowed = cachedGate.allowed;
                    senderAiPattern = !!cachedGate.aiPattern;
                    senderEntityType = cachedGate.entityType || '';
                    resolvedGateCustomerName = cachedGate.customerName || '';
                } else {
                    const isWinG = process.platform === 'win32';
                    const gateEps = isWinG
                        ? [`http://127.0.0.1/ELSAJANA2/magaies/api/inbound_receipts.php?action=check_registered_sender&tenant_id=${tenantId}`, `http://127.0.0.1/api/inbound_receipts.php?action=check_registered_sender&tenant_id=${tenantId}`]
                        : [`http://127.0.0.1/api/inbound_receipts.php?action=check_registered_sender&tenant_id=${tenantId}`, `https://elsajana.com/api/inbound_receipts.php?action=check_registered_sender&tenant_id=${tenantId}`];
                    for (const gep of gateEps) {
                        try {
                            const gRes = await fetch(gep, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-Local-Sync-Secret': process.env.SAAS_ADMIN_TOKEN || 'SUPER_ADMIN_SECRET_2026' },
                                body: JSON.stringify({ phone: senderPhone, caption: isOutboundToClient ? '' : pinHintForGate, purpose: 'receipt', direction: isOutboundToClient ? 'outbound' : 'inbound' }),
                                signal: AbortSignal.timeout(4500)
                            });
                            if (gRes.ok) {
                                const gj = await gRes.json();
                                if (gj && gj.success) {
                                    senderEntityType = String(gj.entity_type || '');
                                    resolvedGateCustomerName = String(gj.customer_name || '');
                                    // For company-to-client outbound sends, strictly allow ONLY registered customers/suppliers (never staff/personal contacts)
                                    senderAllowed = isOutboundToClient
                                        ? Boolean(gj.allowed && (senderEntityType === 'customer' || senderEntityType === 'supplier'))
                                        : Boolean(gj.allowed);
                                    senderAiPattern = !!gj.ai_pattern_enabled;
                                    this._senderGateCache.set(gateKey, { allowed: senderAllowed, aiPattern: senderAiPattern, entityType: senderEntityType, customerName: resolvedGateCustomerName, ts: Date.now() });
                                    break;
                                }
                            }
                        } catch (_) {}
                    }
                }
                if (senderAllowed !== true) {
                    // For unregistered inbound senders without PIN yet, hold raw message ephemerally in RAM for 25s (zero download, zero disk, zero DB, zero reply) so PIN-after-image works seamlessly!
                    if (!isOutboundToClient && !pinHintForGate) {
                        if (!this._ephemeralPendingImagesByJid) this._ephemeralPendingImagesByJid = new Map();
                        const nowE = Date.now();
                        const prevArr = (this._ephemeralPendingImagesByJid.get(remoteJid) || []).filter(x => (nowE - x.ts) <= 25000);
                        prevArr.push({ msg, unwrapped: unwrappedContent, ts: nowE });
                        this._ephemeralPendingImagesByJid.set(remoteJid, prevArr.slice(-10));
                    }
                    log(this.userId, `🛡️ STRICT Single-Channel Fail-Closed Ignore: ${isOutboundToClient ? 'outbound recipient' : 'sender'} ${pushName} (${senderPhone}) not verified as active registered customer — zero reply, zero DB entry.`);
                    return;
                }
                if (!this._senderAiPatternByJid) this._senderAiPatternByJid = new Map();
                this._senderAiPatternByJid.set(remoteJid, senderAiPattern);
            }

            const itemDirection = isOutboundToClient ? 'outbound' : 'inbound';
            log(this.userId, `${isOutboundToClient ? '📤 Outbound company-to-client receipt image to' : '📥 Incoming WhatsApp image from'} registered party ${resolvedGateCustomerName || pushName} (${senderPhone}), downloading...`);

            // Initialize batchState BEFORE media download so concurrent images in a multi-image burst are synchronized
            let batchState = this.inboundBatchQueues.get(remoteJid);
            if (!batchState) {
                batchState = {
                    items: [],
                    timer: null,
                    isProcessing: false,
                    activeDownloads: 0,
                    ackSent: false,
                    sharedPin: '',
                    followUpPin: ''
                };
                this.inboundBatchQueues.set(remoteJid, batchState);
            }

            // Capture any active pre-routing PIN immediately (before download finishes) using unified 30-min PIN_SESSION_TTL_MS
            const preRoutingEarly = this.pendingRoutingPinByJid.get(remoteJid);
            let earlyPin = '';
            if (!isOutboundToClient && preRoutingEarly && preRoutingEarly.pin && (Date.now() - preRoutingEarly.timestamp <= PIN_SESSION_TTL_MS)) {
                if (preRoutingEarly.stmtTimer) {
                    clearTimeout(preRoutingEarly.stmtTimer);
                    preRoutingEarly.stmtTimer = null;
                }
                preRoutingEarly.timestamp = Date.now();
                earlyPin = preRoutingEarly.pin;
                batchState.sharedPin = earlyPin;
            }
            if (!isOutboundToClient && caption && caption.trim()) {
                earlyPin = caption.trim();
                batchState.sharedPin = earlyPin;
                this.pendingRoutingPinByJid.set(remoteJid, {
                    pin: earlyPin,
                    timestamp: Date.now(),
                    stmtTimer: null
                });
            }

            batchState.activeDownloads = (batchState.activeDownloads || 0) + 1;

            const messageToDownload = {
                key: msg.key,
                message: unwrappedContent
            };

            let buffer = null;
            try {
                try {
                    buffer = await downloadMediaMessage(messageToDownload, 'buffer', {}, {
                        logger: pino({ level: 'silent' }),
                        reuploadRequest: sock.updateMediaMessage
                    });
                } catch (dlErr) {
                    try {
                        buffer = await downloadMediaMessage(msg, 'buffer', {}, {
                            logger: pino({ level: 'silent' }),
                            reuploadRequest: sock.updateMediaMessage
                        });
                    } catch (dlErr2) {
                        logErr(this.userId, 'Buffer download failed:', dlErr2.message);
                    }
                }
            } finally {
                batchState.activeDownloads = Math.max(0, (batchState.activeDownloads || 1) - 1);
            }

            if (!buffer || buffer.length === 0) {
                if (batchState.activeDownloads === 0 && batchState.items.length > 0 && !batchState.isProcessing) {
                    if (batchState.timer) clearTimeout(batchState.timer);
                    batchState.timer = setTimeout(() => {
                        this._flushInboundReceiptBatch(remoteJid).catch(() => {});
                    }, 800);
                }
                return;
            }

            // Deterministic SHA-256 Sibling Forward Guard (prevents manual phone forwards between THIS tenant's 4 slots from triggering false duplicate/fraud alerts)
            try {
                const imgHash = crypto.createHash('sha256').update(buffer).digest('hex');
                if (typeof manager !== 'undefined' && manager) {
                    if (!manager._recentReceiptHashesByTenant) manager._recentReceiptHashesByTenant = new Map();
                    const tKey = String(tenantId);
                    let tMap = manager._recentReceiptHashesByTenant.get(tKey);
                    if (!tMap) { tMap = new Map(); manager._recentReceiptHashesByTenant.set(tKey, tMap); }
                    const nowMs = Date.now();
                    for (const [h, meta] of tMap.entries()) { if (nowMs - meta.ts > 600000) tMap.delete(h); }
                    const prevMeta = tMap.get(imgHash);
                    if (prevMeta && prevMeta.uid !== this.userId && isTargetSiblingSlot) {
                        log(this.userId, `🛡️ Sibling SHA-256 Forward Guard: ignored manual forward of identical receipt from sibling ${prevMeta.uid}.`);
                        return;
                    }
                    tMap.set(imgHash, { uid: this.userId, ts: nowMs });
                }
            } catch (_) {}

            const targetDir = path.join(UPLOADS_DIR, 'receipts_inbox', tenantId);
            if (!fs.existsSync(targetDir)) {
                fs.mkdirSync(targetDir, { recursive: true });
            }

            const filename = `bankak_wa_${Date.now()}_${Math.floor(Math.random() * 10000)}.jpg`;
            const filePath = path.join(targetDir, filename);
            fs.writeFileSync(filePath, buffer);

            const relativePath = `uploads/receipts_inbox/${tenantId}/${filename}`;

            // Re-check if user sent a routing password while this image was downloading
            const preRoutingNow = this.pendingRoutingPinByJid.get(remoteJid);
            if (!isOutboundToClient && preRoutingNow && preRoutingNow.pin && (Date.now() - preRoutingNow.timestamp <= PIN_SESSION_TTL_MS)) {
                if (preRoutingNow.stmtTimer) {
                    clearTimeout(preRoutingNow.stmtTimer);
                    preRoutingNow.stmtTimer = null;
                }
                preRoutingNow.timestamp = Date.now();
                batchState.sharedPin = preRoutingNow.pin;
            }

            const finalItemCaption = isOutboundToClient ? (caption ? caption.trim() : '') : ((caption && caption.trim()) ? caption.trim() : (batchState.followUpPin || batchState.sharedPin || earlyPin || ''));

            batchState.items.push({
                msg,
                sock,
                remoteJid,
                senderPhone,
                pushName: resolvedGateCustomerName || pushName,
                tenantId,
                filePath,
                relativePath,
                caption: finalItemCaption,
                direction: itemDirection,
                fromMe: isOutboundToClient,
                senderVerified: true
            });

            // Clear any Borsa follow-up state when an image arrives; DO NOT send welcome reply before verifying it's a real bank receipt (prevents replying to صباح الخير / جمعة مباركة / personal photos!)
            if (this.pendingBrokerModeByJid) this.pendingBrokerModeByJid.delete(remoteJid);
            // If a final summary timer from this same burst session is waiting, cancel it so ALL receipts (20/40/100+) merge into ONE single final summary!
            if (batchState.summaryTimer) {
                clearTimeout(batchState.summaryTimer);
                batchState.summaryTimer = null;
            }

            if (batchState.timer) {
                clearTimeout(batchState.timer);
            }
            let isLiveSessSenderFast = /(?:#SESSION_|جلسة_)[a-zA-Z0-9_-]+/i.test(String(finalItemCaption || ''));
            if (!isLiveSessSenderFast) {
                try {
                    const s9 = String(senderPhone || '').replace(/\D+/g, '').slice(-9);
                    const mp = path.join(__dirname, 'uploads', 'qr_bridge', `wa_sender_map_${tenantId}.json`);
                    if (s9 && fs.existsSync(mp)) {
                        const sm = JSON.parse(fs.readFileSync(mp, 'utf8') || '{}');
                        if (sm[s9]?.channel && (Math.floor(Date.now() / 1000) - Number(sm[s9].ts || 0)) <= 7200) isLiveSessSenderFast = true;
                    }
                } catch (_) {}
            }
            // Fast 400ms flush for bound QR live sessions so receipts appear on laptop screen immediately; 2.2s for regular multi-photo bursts
            const flushDelayMs = isLiveSessSenderFast ? ((batchState.activeDownloads || 0) > 0 ? 650 : 400) : ((batchState.activeDownloads || 0) > 0 ? 2600 : 2100);
            batchState.timer = setTimeout(() => {
                this._flushInboundReceiptBatch(remoteJid).catch(err => {
                    logErr(this.userId, 'Batch flush error:', err.message);
                });
            }, flushDelayMs);
        } catch (err) {
            logErr(this.userId, 'Failed to queue WhatsApp receipt image:', err.message);
        }
    }

    async _fetchGovernanceFooter(tenantId, phone, accessMode = 'detailed') {
        const fallback = (accessMode === 'balance_only')
            ? '📌 *الخدمة الذاتية:* أرسل *ر* أو *رصيد* لمعرفة رصيدك الفوري\n🌐 https://elsajana.com'
            : '📌 *الخدمة الذاتية:* *ر* (الرصيد) | *ك* (كشف الحساب) | *ي* (اليومية)\n🌐 https://elsajana.com';
        try {
            const isWin = process.platform === 'win32';
            const eps = isWin
                ? [`http://127.0.0.1/ELSAJANA2/magaies/api/inbound_receipts.php?action=governance_footer&tenant_id=${tenantId}`, `http://127.0.0.1/api/inbound_receipts.php?action=governance_footer&tenant_id=${tenantId}`]
                : [`http://127.0.0.1/api/inbound_receipts.php?action=governance_footer&tenant_id=${tenantId}`, `https://elsajana.com/api/inbound_receipts.php?action=governance_footer&tenant_id=${tenantId}`];
            for (const ep of eps) {
                try {
                    const r = await fetch(ep, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-Local-Sync-Secret': process.env.SAAS_ADMIN_TOKEN || 'SUPER_ADMIN_SECRET_2026' },
                        body: JSON.stringify({ phone: String(phone || ''), access_mode: accessMode, include_bourse: true }),
                        signal: AbortSignal.timeout(2500)
                    });
                    if (r.ok) {
                        const d = await r.json();
                        if (d && d.success && d.footer) return String(d.footer);
                    }
                } catch (_) {}
            }
        } catch (_) {}
        return fallback;
    }

    async _isRegisteredTenantSender(tenantId, senderPhone, caption = '', purpose = 'receipt') {
        try {
            const tail = String(senderPhone || '').replace(/\D+/g, '').slice(-9);
            if (tail.length < 8 && !String(caption || '').trim()) return false;
            if (!this._regSenderCache) this._regSenderCache = new Map();
            const normPurpose = (purpose === 'statement' || purpose === 'any') ? purpose : 'receipt';
            const ck = `${tenantId}:${normPurpose}:${tail}:${String(caption || '').trim().slice(0, 24)}`;
            const hit = this._regSenderCache.get(ck);
            if (hit && (Date.now() - hit.ts) < (hit.val ? 60000 : 8000)) return hit.val;
            const isWin = process.platform === 'win32';
            const eps = isWin
                ? [`http://127.0.0.1/ELSAJANA2/magaies/api/inbound_receipts.php?action=check_registered_sender&tenant_id=${tenantId}`, `http://127.0.0.1/api/inbound_receipts.php?action=check_registered_sender&tenant_id=${tenantId}`]
                : [`http://127.0.0.1/api/inbound_receipts.php?action=check_registered_sender&tenant_id=${tenantId}`, `https://elsajana.com/api/inbound_receipts.php?action=check_registered_sender&tenant_id=${tenantId}`];
            for (const ep of eps) {
                try {
                    const r = await fetch(ep, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-Local-Sync-Secret': process.env.SAAS_ADMIN_TOKEN || 'SUPER_ADMIN_SECRET_2026' },
                        body: JSON.stringify({ phone: senderPhone, sender_phone: senderPhone, caption, purpose: normPurpose }),
                        signal: AbortSignal.timeout(4000)
                    });
                    if (r.ok) {
                        const d = await r.json();
                        const val = !!(d && (d.allowed || d.registered));
                        this._regSenderCache.set(ck, { val, ts: Date.now() });
                        return val;
                    }
                } catch (_) {}
            }
        } catch (_) {}
        return false;
    }

    async _flushInboundReceiptBatch(remoteJid) {
        const batchState = this.inboundBatchQueues.get(remoteJid);
        if (!batchState || batchState.isProcessing || batchState.items.length === 0) return;

        // If other images in the same multi-image burst are still downloading, wait for them so the whole batch flushes together
        if ((batchState.activeDownloads || 0) > 0) {
            if (batchState.timer) clearTimeout(batchState.timer);
            batchState.timer = setTimeout(() => {
                this._flushInboundReceiptBatch(remoteJid).catch(err => {
                    logErr(this.userId, 'Batch flush error:', err.message);
                });
            }, 300);
            return;
        }

        batchState.isProcessing = true;
        const currentBatch = batchState.items.splice(0, batchState.items.length);
        // Keep batchState.ackSent true across the entire burst session until the SINGLE final summary is sent!

        // Propagate password/caption across all images in the batch whether written on first image, last image, or before/after
        let sharedBatchCaption = batchState.followUpPin || batchState.sharedPin || '';
        const preRouting = this.pendingRoutingPinByJid.get(remoteJid);
        if (!sharedBatchCaption && preRouting && preRouting.pin && (Date.now() - preRouting.timestamp <= PIN_SESSION_TTL_MS)) {
            sharedBatchCaption = preRouting.pin;
        }
        for (const item of currentBatch) {
            if (item.caption && item.caption.trim()) {
                sharedBatchCaption = item.caption.trim();
                break;
            }
        }
        if (sharedBatchCaption) {
            for (const item of currentBatch) {
                if (!item.caption || !item.caption.trim()) {
                    item.caption = sharedBatchCaption;
                }
            }
            this.pendingRoutingPinByJid.set(remoteJid, {
                pin: sharedBatchCaption,
                timestamp: Date.now(),
                fromBarePin: true,
                stmtCompleted: true,
                stmtTimer: null
            });
        }
        batchState.sharedPin = '';
        batchState.followUpPin = '';

        const firstItem = currentBatch[0];
        const sock = firstItem.sock;
        const tenantId = firstItem.tenantId;
        const isGroupChat = String(remoteJid || '').endsWith('@g.us');
        // ATOMIC REGISTERED-PHONE + VALID-PIN GUARD: Registered phone OR valid confidential customer PIN is treated as full registered owner; unknown phones without valid PIN get 0 replies
        const senderIsRegistered = !isGroupChat && await this._isRegisteredTenantSender(tenantId, firstItem.senderPhone, sharedBatchCaption || '');
        const isWin = process.platform === 'win32';
        const candidateEndpoints = isWin
            ? [
                `http://127.0.0.1/ELSAJANA2/magaies/api/inbound_receipts.php?action=upload&tenant_id=${tenantId}`,
                `http://127.0.0.1/magaees/api/inbound_receipts.php?action=upload&tenant_id=${tenantId}`,
                `http://127.0.0.1/api/inbound_receipts.php?action=upload&tenant_id=${tenantId}`
            ]
            : [
                `http://127.0.0.1/api/inbound_receipts.php?action=upload&tenant_id=${tenantId}`,
                `https://elsajana.com/api/inbound_receipts.php?action=upload&tenant_id=${tenantId}`
            ];

        const postedReceipts = [];
        const reviewHoldReceipts = [];
        const sessionReviewReceipts = [];
        const pinRequiredReceipts = [];
        const invalidPinReceipts = [];
        const duplicateReceipts = [];
        const failedTxReceipts = [];
        const invalidReceipts = [];
        const allProcessedIds = [];
        const unroutedProcessedIds = [];
        let resolvedCustomerName = firstItem.pushName;
        let resolvedBankName = 'بنك الخرطوم (بنكك)';

        let hasActiveDesktopSession = false;
        let isSenderBoundToLiveSession = /(?:#SESSION_|جلسة_)[a-zA-Z0-9_-]+/i.test(String(sharedBatchCaption || ''));
        try {
            const bridgeRoot = path.join(__dirname, 'uploads', 'qr_bridge');
            const senderDigits9 = String(firstItem.senderPhone || '').replace(/\D+/g, '').slice(-9);
            const mapPath = path.join(bridgeRoot, `wa_sender_map_${tenantId}.json`);
            if (!isSenderBoundToLiveSession && senderDigits9 && fs.existsSync(mapPath)) {
                const sMap = JSON.parse(fs.readFileSync(mapPath, 'utf8') || '{}');
                const mEntry = sMap[senderDigits9];
                if (mEntry && mEntry.channel) {
                    const mbPath = path.join(bridgeRoot, `bridge_${String(mEntry.channel).replace(/[^a-zA-Z0-9_-]/g, '')}.json`);
                    if (fs.existsSync(mbPath)) {
                        const mbObj = JSON.parse(fs.readFileSync(mbPath, 'utf8') || '{}');
                        const mlp = Number(mbObj.laptopLastPollAt || 0) || Math.floor(Number(mbObj.mobileConnectedAt || 0) / 1000);
                        if (!mbObj.disconnected && (mlp <= 0 || (Math.floor(Date.now() / 1000) - mlp) <= 7200)) isSenderBoundToLiveSession = true;
                    }
                }
            }
            const sessPath = path.join(bridgeRoot, `active_tenant_session_${tenantId}.json`);
            if (fs.existsSync(sessPath)) {
                const sObj = JSON.parse(fs.readFileSync(sessPath, 'utf8') || '{}');
                if (sObj && sObj.channel) {
                    const bPath = path.join(bridgeRoot, `bridge_${String(sObj.channel).replace(/[^a-zA-Z0-9_-]/g, '')}.json`);
                    if (fs.existsSync(bPath)) {
                        const bObj = JSON.parse(fs.readFileSync(bPath, 'utf8') || '{}');
                        const lp = Number(bObj.laptopLastPollAt || 0) || Math.floor(Number(bObj.mobileConnectedAt || 0) / 1000);
                        if (!bObj.disconnected && lp > 0 && (Math.floor(Date.now() / 1000) - lp) <= 7200) hasActiveDesktopSession = true;
                    }
                }
            }
        } catch (_) {}

        // Silent background chunked OCR (10 at a time, 5 concurrent workers) so ANY batch size (25, 40, 60+) completes 100% accurately without customer limits
        const precomputedAiByIndex = new Array(currentBatch.length).fill(null);
        const ocrApiEndpoints = isWin
            ? [
                'http://127.0.0.1/ELSAJANA2/magaies/api/ocr-financial.php',
                'http://127.0.0.1/magaees/api/ocr-financial.php',
                'http://127.0.0.1/api/ocr-financial.php'
            ]
            : [
                'http://127.0.0.1/api/ocr-financial.php',
                'https://elsajana.com/api/ocr-financial.php'
            ];
        // Keep ONE welcome greeting per active inbound batch session (10-minute lock & never reset while burst/summary is still active!)
        const isOutboundBatch = currentBatch.every(it => it.direction === 'outbound' || it.fromMe);
        if (!batchState.summaryTimer && (!batchState.lastAckAt || (Date.now() - batchState.lastAckAt) > 600000)) {
            batchState.ackSent = false;
        }
        const sendInstantWelcomeIfEligible = () => {
            if (batchState.ackSent || !senderIsRegistered || isGroupChat || isOutboundBatch || isSenderBoundToLiveSession) return;
            batchState.ackSent = true;
            batchState.lastAckAt = Date.now();
            try {
                const welcomeName = (resolvedCustomerName && !resolvedCustomerName.startsWith('عميل واتساب')) ? resolvedCustomerName : 'عميلنا الكريم';
                const welcomeTxt =
                    `👋 *أهلاً ومرحباً بكم — ${welcomeName}*\n` +
                    `━━━━━━━━━━━━━━\n` +
                    `📥 تم استلام إشعاركم البنكي بنجاح وجاري الفحص والتدقيق الآن...\n` +
                    `⏳ سيصلكم خلال لحظات *ملخص مفصّل* بجميع الإشعارات المستلمة وحالتها.\n` +
                    `🌐 https://elsajana.com`;
                const preWelcId = 'MGSY' + Date.now().toString(16).toUpperCase() + Math.random().toString(16).slice(2, 8).toUpperCase();
                this.processedWaMsgIds.add(preWelcId);
                sock.sendMessage(remoteJid, { text: welcomeTxt }, { quoted: firstItem.msg, messageId: preWelcId })
                    .then(sMsg => { if (sMsg?.key?.id) this.processedWaMsgIds.add(sMsg.key.id); })
                    .catch(() => {});
            } catch (_) {}
        };

        // Streaming governed wave pipeline (5 per wave, 3 paced OCR workers -> immediate ERP upload & mirroring per wave so receipt #1 + welcome + red/green circles update in <5s even on 55-100 receipt bursts!)
        const batchTrackId = `wa_${tenantId}_${String(firstItem.senderPhone || remoteJid).replace(/\D/g, '').slice(-9)}_${Date.now()}`;
        const nonFinancialIgnored = [];
        const emitQueueBeat = (processedCnt, statusStr = 'processing') => {
            const validCnt = postedReceipts.length + reviewHoldReceipts.length + sessionReviewReceipts.length;
            const totalSent = Math.max(0, currentBatch.length - nonFinancialIgnored.length);
            if (totalSent <= 0) return;
            const remCnt = statusStr === 'done' ? 0 : Math.max(0, totalSent - Math.max(0, processedCnt - nonFinancialIgnored.length));
            const hbBody = JSON.stringify({
                batch_id: batchTrackId,
                customer_name: resolvedCustomerName || firstItem.pushName || 'عميل واتساب',
                phone: firstItem.senderPhone || '',
                total_sent: totalSent,
                processed: Math.max(0, processedCnt - nonFinancialIgnored.length),
                valid_count: validCnt,
                duplicate_count: duplicateReceipts.length,
                unclear_count: invalidReceipts.length,
                remaining: remCnt,
                status: statusStr
            });
            const ep0 = candidateEndpoints[0].replace('action=upload', 'action=queue_heartbeat');
            fetch(ep0, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Local-Sync-Secret': process.env.SAAS_ADMIN_TOKEN || 'SUPER_ADMIN_SECRET_2026' }, body: hbBody, signal: AbortSignal.timeout(4000) }).catch(() => {});
        };
        if (currentBatch.length >= 3) emitQueueBeat(0, 'processing');

        const WAVE_SIZE = 5;
        let quotaHitCount = 0;
        for (let waveStart = 0; waveStart < currentBatch.length; waveStart += WAVE_SIZE) {
            const waveEnd = Math.min(waveStart + WAVE_SIZE, currentBatch.length);
            let ocrCursor = waveStart;
            // ZERO-ERROR PACED MODE: Never abandon a clear receipt on Gemini 429! Drop to 1 calm paced worker and back off patiently (6s..24s) until every receipt is read 100% accurately without ever saturating PHP-FPM!
            const OCR_CONCURRENCY = quotaHitCount >= 1 ? 1 : Math.min(5, waveEnd - waveStart);
            const ocrWorkers = Array.from({ length: OCR_CONCURRENCY }, async (_, wIdx) => {
                if (wIdx > 0 && quotaHitCount >= 1) await new Promise(r => setTimeout(r, 400));
                while (ocrCursor < waveEnd) {
                    const idx = ocrCursor++;
                    if (quotaHitCount >= 1) await new Promise(r => setTimeout(r, 1200));
                    const it = currentBatch[idx];
                    if (it && it.filePath && fs.existsSync(it.filePath)) {
                        try {
                            const enhanced = await enhanceReceiptImageForOcr(it.filePath);
                            const b64 = enhanced.dataUrl;
                            const cvMetrics = enhanced.metrics || null;
                            const useDualVerify = Boolean(cvMetrics?.is_blurry || cvMetrics?.is_tilted);
                            let gotOk = false;
                            for (let attempt = 0; attempt < 2 && !gotOk; attempt++) {
                                if (attempt > 0) await new Promise(r => setTimeout(r, 2000));
                                for (const oep of ocrApiEndpoints) {
                                    try {
                                        const ores = await fetch(oep, {
                                            method: 'POST',
                                            headers: { 'Content-Type': 'application/json' },
                                            body: JSON.stringify({ image: b64, tenant_id: it.tenantId, doc_hint: 'transfer', fraud_check: false, enable_dual_verify: useDualVerify, opencv_metrics: cvMetrics }),
                                            signal: AbortSignal.timeout(38000)
                                        });
                                        if (ores.ok) {
                                            const op = await ores.json();
                                            if (op && op.success && op.data) {
                                                precomputedAiByIndex[idx] = op.data;
                                                const preRefCleanNow = String(op.data.transaction_ref || '').replace(/[^A-Za-z0-9]/g, '');
                                                const ocrTextNow = `${op.data.raw_text || ''} ${op.data.summary || ''} ${op.data.bank_name || ''} ${op.data.sender_name || ''}`.toLowerCase();
                                                const hasFinKwNow = /(?:بنكك|بنك\s*الخرطوم|بنك\s*فيصل|فوري|أوكاش|اوكاش|كاشي|تحويل|رقم\s*العملية|رقم\s*المرجع|إيصال|ايصال|إشعار|اشعار|المبلغ|حساب|bankak|bank|fawry|ocash|transfer|transaction|receipt|sdg|trx|amount)/iu.test(ocrTextNow);
                                                const hasSocialGreetNow = /(?:صباح\s*الخير|صباح\s*النور|مساء\s*الخير|جمعة\s*مباركة|جمعه\s*مباركه|جمعة\s*طيبة|عيد\s*مبارك|عيد\s*سعيد|كل\s*عام\s*وأنتم|كل\s*عام\s*وانتم|رمضان\s*كريم|تقبل\s*الله|عظم\s*الله|تهنئة|أذكار|دعاء|good\s*morning|jummah|eid\s*mubarak|ramadan\s*kareem|happy\s*birthday)/iu.test(ocrTextNow);
                                                const isSocialCardNow = hasSocialGreetNow && !hasFinKwNow;
                                                if (isSocialCardNow) {
                                                    op.data.is_financial_doc = false;
                                                    op.data.is_non_financial = true;
                                                    op.data.doc_type = 'non_financial';
                                                    op.data.amount = 0;
                                                    op.data.transaction_ref = '';
                                                }
                                                const isFinNow = (!isSocialCardNow && op.data.is_financial_doc !== false && op.data.doc_type !== 'non_financial' && !op.data.is_non_financial && (Number(op.data.amount) > 0 || preRefCleanNow.length >= 7));
                                                if (isFinNow) sendInstantWelcomeIfEligible();
                                                gotOk = true;
                                                break;
                                            }
                                            if (op && op.is_quota_exceeded) { quotaHitCount++; break; }
                                            if (op && op.is_auth_error) { gotOk = true; break; }
                                        }
                                    } catch (_) {}
                                }
                            }
                        } catch (ocrPreErr) {
                            logErr(this.userId, 'Parallel Gemini pre-OCR error:', ocrPreErr.message);
                        }
                    }
                }
            });
            await Promise.all(ocrWorkers);

            // Upload & mirror THIS wave immediately so receipts + welcome + red/green circles appear in real time!
            for (let itemIdx = waveStart; itemIdx < waveEnd; itemIdx++) {
                const item = currentBatch[itemIdx];
                try {
                    const activeCaption = batchState.followUpPin || item.caption || sharedBatchCaption || '';
                    const preAi = precomputedAiByIndex[itemIdx];
                    const preRefDigits = String(preAi?.transaction_ref || '').replace(/[^A-Za-z0-9]/g, '');
                    const isStrictNonFinancial = preAi && (
                        preAi.is_financial_doc === false ||
                        preAi.is_non_financial === true ||
                        preAi.doc_type === 'non_financial' ||
                        (!(Number(preAi.amount) > 0) && preRefDigits.length < 7)
                    );
                    if (isStrictNonFinancial) {
                        nonFinancialIgnored.push(item);
                        log(this.userId, `🛡️ Strict Financial Gate: silently dropped non-receipt/greeting image #${itemIdx + 1} from ${item.pushName}`);
                        try { if (item.filePath && fs.existsSync(item.filePath)) fs.unlinkSync(item.filePath); } catch (_) {}
                        continue;
                    }
                    const itemDir = (item.direction === 'outbound' || item.fromMe) ? 'outbound' : 'inbound';
                    const payload = {
                        action: 'upload',
                        tenant_id: item.tenantId,
                        wa_slot: this.waSlot || 1,
                        wa_channel_phone: String(this.phoneNumber || '').replace(/\D+/g, ''),
                        direction: itemDir,
                        from_me: itemDir === 'outbound',
                        customer_name: item.pushName,
                        customer_phone: item.senderPhone,
                        sender_phone: item.senderPhone,
                        receipt_image: item.relativePath,
                        amount: (preAi && Number(preAi.amount) > 0) ? Number(preAi.amount) : 0,
                        transfer_no: (preAi && preAi.transaction_ref) ? String(preAi.transaction_ref) : '',
                        bank_name: (preAi && preAi.bank_name) ? String(preAi.bank_name) : '',
                        receipt_date: (preAi && preAi.date) ? (String(preAi.date) + (preAi.time ? (' ' + String(preAi.time)) : '')) : '',
                        precomputed_ocr: preAi || null,
                        is_failed_transaction: !!(preAi && (preAi.is_failed_transaction || String(preAi.transaction_status || '').toLowerCase() === 'failed')),
                        failure_reason: (preAi && preAi.failure_reason) ? String(preAi.failure_reason) : '',
                        force_review: Boolean(preAi && preAi.amount_mismatch),
                        caption: activeCaption,
                        source: 'whatsapp',
                        notes: itemDir === 'outbound'
                            ? `إشعار تحويل صادر (خصم) من واتساب المؤسسة (قناة ${this.waSlot || 1})${activeCaption ? ' (' + activeCaption + ')' : ''}`
                            : (activeCaption ? `إشعار تحويل وارد من واتساب (${activeCaption})` : `إشعار تحويل وارد تلقائياً عبر واتساب المؤسسة (قناة ${this.waSlot || 1})`)
                    };

                let data = null;
                let lastErr = null;
                for (const ep of candidateEndpoints) {
                    try {
                        const response = await fetch(ep, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-Local-Sync-Secret': process.env.SAAS_ADMIN_TOKEN || 'SUPER_ADMIN_SECRET_2026' },
                            body: JSON.stringify(payload),
                            signal: AbortSignal.timeout(20000)
                        });
                        if (response.ok) {
                            const parsed = await response.json();
                            if (parsed && parsed.success) {
                                data = parsed;
                                break;
                            }
                        } else {
                            lastErr = new Error(`HTTP ${response.status} from ${ep}`);
                        }
                    } catch (postErr) {
                        lastErr = postErr;
                    }
                }

                if (!data) {
                    throw lastErr || new Error('All inbound_receipts endpoints failed');
                }

                // Immediate self-healing retry ONLY if Gemini quota is healthy (never hammer PHP-FPM during 429 bursts!)
                if (quotaHitCount < 2 && data.id && data.status === 'pending' && (!Number(data.amount) || Number(data.amount) <= 0) && !data.issue_reason) {
                    for (const ep of candidateEndpoints) {
                        try {
                            const scanUrl = ep.replace('action=upload', `action=scan_receipt&id=${data.id}`);
                            const scanRes = await fetch(scanUrl, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-Local-Sync-Secret': process.env.SAAS_ADMIN_TOKEN || 'SUPER_ADMIN_SECRET_2026' },
                                body: JSON.stringify({
                                    id: data.id,
                                    tenant_id: item.tenantId,
                                    ocr_raw_lines: null
                                }),
                                signal: AbortSignal.timeout(15000)
                            });
                            if (scanRes.ok) {
                                const scanParsed = await scanRes.json();
                                if (scanParsed && scanParsed.success && scanParsed.data) {
                                    data = {
                                        ...data,
                                        ...scanParsed.data,
                                        voucher_no: scanParsed.data.voucher_no || data.voucher_no,
                                        approval_mode: scanParsed.data.posting?.approval_mode || data.approval_mode
                                    };
                                    break;
                                }
                            }
                        } catch (retryErr) {}
                    }
                }

                if (data.customer_name) {
                    resolvedCustomerName = data.customer_name;
                }
                if (data.bank_name) {
                    resolvedBankName = data.bank_name;
                }
                // Trigger instant welcome greeting ONLY for registered phone + verified financial receipt (never on social/non-financial images!)
                if (!data.rejected_deleted && data.issue_reason !== 'non_financial_image' && (Number(data.amount) > 0 || String(data.transfer_no || '').replace(/[^A-Za-z0-9]/g, '').length >= 7 || data.voucher_no)) {
                    sendInstantWelcomeIfEligible();
                }
                if (data.id) {
                    allProcessedIds.push(data.id);
                    if (!activeCaption) {
                        unroutedProcessedIds.push(data.id);
                    }
                }

                log(this.userId, `✅ Batch item processed (ID: ${data.id}, Dir: ${data.direction || itemDir}, Status: ${data.status}, Mode: ${data.approval_mode || 'auto_post'}, Voucher: ${data.voucher_no || 'N/A'}, Ref: ${data.transfer_no || 'N/A'})`);

                if (data.rejected_deleted || data.issue_reason === 'non_financial_image' || data.issue_reason === 'unregistered_sender_blocked' || data.issue_reason === 'delegate_receipts_disabled') {
                    nonFinancialIgnored.push(data);
                } else {
                    if (Number(data.amount) > 0 || String(data.transfer_no || '').replace(/[^A-Za-z0-9]/g, '').length >= 7) {
                        sendInstantWelcomeIfEligible();
                    }
                    if (data.status === 'rejected' || data.issue_reason === 'failed_bank_transaction') {
                        failedTxReceipts.push(data);
                    } else if (data.status === 'duplicate_rejected') {
                        duplicateReceipts.push(data);
                    } else if (data.invalid_pin || data.issue_reason === 'invalid_pin') {
                        invalidPinReceipts.push(data);
                        if (data.id && !unroutedProcessedIds.includes(data.id)) unroutedProcessedIds.push(data.id);
                    } else if (data.requires_pin || data.issue_reason === 'unmatched_sender_requires_pin' || data.approval_mode === 'requires_pin') {
                        // Strict Silent Governance: never reply with PIN/welcome prompt to unregistered senders
                        nonFinancialIgnored.push(data);
                    } else if (data.status === 'session_review' || data.approval_mode === 'session_review' || data.issue_reason === 'session_review' || data.session_streamed) {
                        sessionReviewReceipts.push(data);
                    } else if (data.approval_mode === 'review_first' || data.status === 'pending_review' || data.status === 'awaiting_review' || data.issue_reason === 'awaiting_posting_approval') {
                        reviewHoldReceipts.push(data);
                    } else if (data.voucher_no && Number(data.amount) > 0) {
                        postedReceipts.push(data);
                    } else if (Number(data.amount) > 0 && String(data.transfer_no || '').replace(/[^A-Za-z0-9]/g, '').length >= 7 && data.issue_reason !== 'cropped_missing_ref') {
                        // Valid complete bank receipt awaiting review/posting (never falsely label as incomplete/cropped!)
                        reviewHoldReceipts.push(data);
                    } else {
                        invalidReceipts.push(data);
                    }
                }
            } catch (itemErr) {
                logErr(this.userId, 'Failed processing batch item:', itemErr.message);
                invalidReceipts.push({ amount: 0, transfer_no: '', issue_reason: 'processing_error' });
            }
            if (itemIdx === 0 || (itemIdx + 1) % 2 === 0 || itemIdx === currentBatch.length - 1) {
                emitQueueBeat(itemIdx + 1, itemIdx === currentBatch.length - 1 ? 'done' : 'processing');
            }
            }
        }
        emitQueueBeat(currentBatch.length, 'done');

        // Save batch metadata so if sender sends the password a few seconds AFTER an unrouted batch finished, we can still route all of them
        this.lastBatchByJid.set(remoteJid, {
            receiptIds: allProcessedIds,
            hasUnroutedItems: unroutedProcessedIds.length > 0,
            timestamp: Date.now(),
            routedPin: batchState.followUpPin || sharedBatchCaption || '',
            tenantId
        });

        // If user sent a followUpPin mid-flight while earlier items had no caption, reroute those earlier items now
        if (batchState.followUpPin && unroutedProcessedIds.length > 0) {
            const pinToApply = batchState.followUpPin;
            batchState.followUpPin = '';
            await this._rerouteRecentBatchByCode(remoteJid, pinToApply, {
                receiptIds: allProcessedIds,
                timestamp: Date.now(),
                routedPin: '',
                tenantId
            }, firstItem.msg, sock);
            batchState.isProcessing = false;
            if (batchState.items.length > 0) {
                this._flushInboundReceiptBatch(remoteJid).catch(() => {});
            }
            return;
        }

        // 2. Accumulate ALL results across the entire multi-image session (20/40/100+ receipts) and send ONE SINGLE final summary after all receipts finish + 12s quiet window!
        if (!batchState.sessionAgg) {
            batchState.sessionAgg = {
                posted: [], pending: [], invalid: [], duplicates: [], failedTx: [],
                totalReceivedCnt: 0, sock, firstMsg: firstItem.msg,
                isOutbound: isOutboundBatch,
                resolvedCustomerName, senderRegistered: Boolean(senderIsRegistered || isSenderBoundToLiveSession || isOutboundBatch)
            };
        }
        const agg = batchState.sessionAgg;
        if (!Array.isArray(agg.failedTx)) agg.failedTx = [];
        agg.sock = sock;
        if (isOutboundBatch) agg.isOutbound = true;
        if (senderIsRegistered || isSenderBoundToLiveSession || isOutboundBatch) agg.senderRegistered = true;
        if (!agg.firstMsg) agg.firstMsg = firstItem.msg;
        if (resolvedCustomerName) agg.resolvedCustomerName = resolvedCustomerName;
        agg.totalReceivedCnt += Math.max(0, currentBatch.length - nonFinancialIgnored.length);
        agg.posted.push(...postedReceipts);
        agg.pending.push(...reviewHoldReceipts, ...sessionReviewReceipts);
        agg.invalid.push(...invalidReceipts);
        agg.duplicates.push(...duplicateReceipts);
        agg.failedTx.push(...failedTxReceipts);
        if (invalidPinReceipts.length > 0) {
            log(this.userId, `🛡️ Silent Ignore: ${invalidPinReceipts.length} receipt(s) with invalid PIN — zero error reply sent.`);
        }

        const scheduleFinalSummary = () => {
            if (batchState.summaryTimer) clearTimeout(batchState.summaryTimer);
            const hasMoreIncoming = batchState.items.length > 0 || (batchState.activeDownloads || 0) > 0;
            if (hasMoreIncoming) return;
            batchState.summaryTimer = setTimeout(async () => {
                batchState.summaryTimer = null;
                if (batchState.isProcessing || batchState.items.length > 0 || (batchState.activeDownloads || 0) > 0) return;
                const finalAgg = batchState.sessionAgg;
                batchState.sessionAgg = null;
                batchState.ackSent = false;
                if (!finalAgg) return;
                // PREVENTIVE PRIVACY SHIELD: Unregistered senders or groups receive 100% SILENCE (receipts stored silently in drawer if financial, ZERO WhatsApp reply!)
                if (!finalAgg.senderRegistered || String(remoteJid || '').endsWith('@g.us')) {
                    log(this.userId, `🛡️ Preventive Privacy Shield: Unregistered sender (${remoteJid}) — processed silently with ZERO WhatsApp reply.`);
                    return;
                }
                try {
                    const replyParts = [];
                    const validAll = [...finalAgg.posted, ...finalAgg.pending];
                    const failedList = Array.isArray(finalAgg.failedTx) ? finalAgg.failedTx : [];
                    const isOutboundSummary = Boolean(finalAgg.isOutbound || validAll.some(r => r.direction === 'outbound'));
                    const sampleRec = finalAgg.posted[finalAgg.posted.length - 1] || validAll[validAll.length - 1] || finalAgg.duplicates[0] || {};
                    const orgTitle = sampleRec.tenant_name || sampleRec.posting?.tenant_name || 'الإدارة المالية المعتمدة';
                    const custTitle = sampleRec.customer_name || finalAgg.resolvedCustomerName || 'العميل الكريم';
                    const nowStr = new Date().toISOString().slice(0, 16).replace('T', ' ');
                    const validSumAll = validAll.reduce((s, r) => s + (Number(r.amount) || 0), 0);
                    const pendingSum = finalAgg.pending.reduce((s, r) => s + (Number(r.amount) || 0), 0);
                    const postedSum = finalAgg.posted.reduce((s, r) => s + (Number(r.amount) || 0), 0);
                    const dupTotal = finalAgg.duplicates.reduce((s, r) => s + (Number(r.amount) || 0), 0);
                    const failTotal = failedList.reduce((s, r) => s + (Number(r.amount) || 0), 0);

                    if (finalAgg.totalReceivedCnt > 0 && (validAll.length > 0 || finalAgg.invalid.length > 0 || finalAgg.duplicates.length > 0 || failedList.length > 0)) {
                        const hdrStatus = isOutboundSummary
                            ? (finalAgg.posted.length > 0 ? '📤 *إيصال قيد تحويل صادر (خصم معتمد)*' : '📤 *إشعار تحويل صادر (بانتظار الاعتماد)*')
                            : (finalAgg.totalReceivedCnt === 1
                                ? (finalAgg.posted.length === 1 ? '✅ *إيصال قيد مالي معتمد*' : '📩 *ملخص استلام إشعار بنكي*')
                                : `📊 *ملخص استلام وفحص دفعة إشعارات (${finalAgg.totalReceivedCnt} إشعارات)*`);
                        replyParts.push(`🏛️ *${orgTitle}*\n${hdrStatus} | 🕒 ${nowStr}\n👤 *الحساب:* ${custTitle}\n━━━━━━━━━━━━━━`);
                    }
                    if (finalAgg.posted.length > 0) {
                        const postedRowsTxt = finalAgg.posted.map((it, i) => `${i + 1}. \`${it.transfer_no || '—'}\` — *${Number(it.amount || 0).toLocaleString()} ج.س* (سند #${it.voucher_no || '—'})`).join('\n');
                        replyParts.push(`${isOutboundSummary ? '📤 *إشعارات صادرة معتمدة (مخصومة)' : '✅ *إشعارات معتمدة ومرحّلة'} (${finalAgg.posted.length}) بمجموع *${postedSum.toLocaleString()} ج.س*:*\n${postedRowsTxt}`);
                    }
                    if (finalAgg.pending.length > 0) {
                        const pendRowsTxt = finalAgg.pending.map((it, i) => `${i + 1}. \`${it.transfer_no || '—'}\` — *${Number(it.amount || 0).toLocaleString()} ج.س* (بانتظار الاعتماد)`).join('\n');
                        replyParts.push(`⏳ *إشعارات سليمة مستلمة (${finalAgg.pending.length}) بمجموع *${pendingSum.toLocaleString()} ج.س*:*\n${pendRowsTxt}`);
                    }
                    if (finalAgg.posted.length > 0) {
                        const lastP = finalAgg.posted[finalAgg.posted.length - 1];
                        const newBalVal = Number(lastP?.new_balance_value ?? lastP?.posting?.new_balance_value ?? NaN);
                        const balLbl = lastP?.new_balance_label || lastP?.posting?.new_balance_label || '';
                        if (!Number.isNaN(newBalVal)) {
                            const prevBalVal = isOutboundSummary ? (newBalVal - postedSum) : (newBalVal + postedSum);
                            const prevTag = `${Math.round(Math.abs(prevBalVal)).toLocaleString()} ج.س` + (prevBalVal > 0.01 ? ' (عليه)' : (prevBalVal < -0.01 ? ' (له)' : ''));
                            const paidTitle = isOutboundSummary
                                ? (finalAgg.posted.length > 1 ? `إجمالي المخصوم (${finalAgg.posted.length} إشعارات)` : 'المبلغ المخصوم المعتمد')
                                : (finalAgg.posted.length > 1 ? `إجمالي المضاف (${finalAgg.posted.length} إشعارات)` : 'المبلغ المضاف المعتمد');
                            replyParts.push(`━━━━━━━━━━━━━━\n▫️ *الرصيد السابق:* ${prevTag}\n${isOutboundSummary ? '🔴' : '🟢'} *${paidTitle}:* *${postedSum.toLocaleString()} ج.س*\n⚖️ *الرصيد الحالي المحدّث:* *${balLbl || (Math.round(Math.abs(newBalVal)).toLocaleString() + ' ج.س')}*`);
                        } else if (balLbl) {
                            replyParts.push(`━━━━━━━━━━━━━━\n⚖️ *الرصيد الحالي المحدّث:* *${balLbl}*`);
                        }
                    }
                    if (finalAgg.invalid.length > 0) {
                        const manualHdr = finalAgg.invalid.length === 1
                            ? `✂️ *يوجد عدد (1) إشعار مقطوع أو غير واضح* — يرجى إعادة إرسال صورة الإشعار كاملة وواضحة (رقم العملية والتاريخ والمبلغ).`
                            : `✂️ *يوجد عدد (${finalAgg.invalid.length}) إشعارات مقطوعة أو غير واضحة* — يرجى إعادة إرسال صورها كاملة وواضحة (رقم العملية والتاريخ والمبلغ).`;
                        replyParts.push(manualHdr);
                    }
                    const fmtRejRows = (arr) => arr.map((it, i) => {
                        const aTxt = Number(it.amount) > 0 ? `${Number(it.amount).toLocaleString()} ج.س` : '—';
                        return `${i + 1}. \`${it.transfer_no || 'بدون رقم'}\` (${aTxt})`;
                    }).join('\n');
                    if (finalAgg.duplicates.length > 0) {
                        const dupTotTxt = dupTotal > 0 ? ` بمجموع *${dupTotal.toLocaleString()} ج.س*` : '';
                        const dupHdr = finalAgg.duplicates.length === 1
                            ? `🔁 *يوجد (1) إشعار مكرر${dupTotTxt} (موقوف):*`
                            : `🔁 *يوجد عدد (${finalAgg.duplicates.length}) إشعارات مكررة${dupTotTxt} (موقوفة):*`;
                        replyParts.push(`${dupHdr}\n${fmtRejRows(finalAgg.duplicates)}`);
                    }
                    if (failedList.length > 0) {
                        const failTotTxt = failTotal > 0 ? ` بمجموع *${failTotal.toLocaleString()} ج.س*` : '';
                        const failHdr = failedList.length === 1
                            ? `🚫 *يوجد (1) إشعار لعملية فاشلة من البنك${failTotTxt} (لم يكتمل التحويل):*`
                            : `🚫 *يوجد عدد (${failedList.length}) إشعارات لعمليات فاشلة من البنك${failTotTxt} (لم يكتمل التحويل):*`;
                        replyParts.push(`${failHdr}\n${fmtRejRows(failedList)}`);
                    }
                    if (finalAgg.pending.length > 0) {
                        replyParts.push(`━━━━━━━━━━━━━━\n🙏 *إشعاراتكم الآن تحت التدقيق والمراجعة ولا تنزل في الحساب نهائياً إلا بعد اعتمادها وترحيلها من الإدارة المالية؛ نرجو التكرم بالانتظار وسيصلكم إشعار رقيق ومفصّل فور الاعتماد برصيدكم المحدّث.*`);
                    }
                    if (replyParts.length > 0) {
                        const effectiveBatchAccessMode = String(sampleRec.statement_access_mode || sampleRec.posting?.statement_access_mode || 'detailed').toLowerCase();
                        const govBatchFooter = await this._fetchGovernanceFooter(this.tenantId || tenantId || 1, firstItem.senderPhone || '', effectiveBatchAccessMode);
                        replyParts.push(`━━━━━━━━━━━━━━\n${govBatchFooter}`);
                        const fullTextFallback = replyParts.join('\n');
                        let sentAsRoyalCard = false;
                        try {
                            const lastP = finalAgg.posted[finalAgg.posted.length - 1] || {};
                            const newBalVal = Number(lastP?.new_balance_value ?? lastP?.posting?.new_balance_value ?? NaN);
                            const newBalUsd = Number(lastP?.new_balance_usd ?? lastP?.posting?.new_balance_usd ?? 0);
                            const cardBuf = await this._renderInboundBatchRoyalCard({
                                tenantId: this.tenantId || tenantId || 1,
                                orgTitle, custTitle, nowStr,
                                bankName: sampleRec.bank_name || resolvedBankName || 'بنك الخرطوم',
                                voucherNo: sampleRec.voucher_no || (finalAgg.posted[0]?.voucher_no || ''),
                                validAll,
                                postedCount: finalAgg.posted.length,
                                pendingCount: finalAgg.pending.length,
                                isOutbound: isOutboundSummary,
                                invalid: finalAgg.invalid,
                                duplicates: finalAgg.duplicates,
                                duplicateSum: dupTotal,
                                failedList,
                                postedSum,
                                validSumAll,
                                hasBal: !Number.isNaN(newBalVal),
                                newBalVal,
                                newBalUsd
                            });
                            if (cardBuf && cardBuf.length > 1500) {
                                const waitLineCap = finalAgg.pending.length > 0
                                    ? `\n🙏 *إشعاراتكم تحت التدقيق ولا تنزل في الحساب إلا بعد الاعتماد والترحيل من الإدارة المالية — سيصلكم إشعار فور الاعتماد برصيدكم المحدّث.*`
                                    : '';
                                const shortCap = `🏛️ *منظومة السيطرة المحاسبية — ${orgTitle}*\n👤 ${custTitle}${waitLineCap}\n${govBatchFooter}`;
                                const preCardMsgId = 'MGSY' + Date.now().toString(16).toUpperCase() + Math.random().toString(16).slice(2, 8).toUpperCase();
                                this.processedWaMsgIds.add(preCardMsgId);
                                const sentCard = await finalAgg.sock.sendMessage(remoteJid, { image: cardBuf, caption: shortCap }, { quoted: finalAgg.firstMsg, messageId: preCardMsgId });
                                if (sentCard?.key?.id) this.processedWaMsgIds.add(sentCard.key.id);
                                sentAsRoyalCard = true;
                            }
                        } catch (cardErr) {
                            logErr(this.userId, 'Royal receipt card render fallback to text:', cardErr.message);
                        }
                        if (!sentAsRoyalCard) {
                            const preTxtMsgId = 'MGSY' + Date.now().toString(16).toUpperCase() + Math.random().toString(16).slice(2, 8).toUpperCase();
                            this.processedWaMsgIds.add(preTxtMsgId);
                            const sentTxt = await finalAgg.sock.sendMessage(remoteJid, { text: fullTextFallback }, { quoted: finalAgg.firstMsg, messageId: preTxtMsgId });
                            if (sentTxt?.key?.id) this.processedWaMsgIds.add(sentTxt.key.id);
                        }
                    }
                } catch (replyErr) {
                    logErr(this.userId, 'Failed to send final session summary to customer:', replyErr.message);
                }
            }, 12000);
        };
        scheduleFinalSummary();

        // 3. Send System Admin Notification
        const validAdminReceipts = [...postedReceipts, ...reviewHoldReceipts];
        if (validAdminReceipts.length > 0) {
            try {
                const totalAmt = validAdminReceipts.reduce((s, r) => s + (Number(r.amount) || 0), 0);
                const isReviewHold = reviewHoldReceipts.length > 0 && postedReceipts.length === 0;
                const detailsLines = validAdminReceipts.map((p, idx) =>
                    `${p.approval_mode === 'review_first' ? '⏳' : '✅'} إشعار #${idx + 1}: مبلغ *${Number(p.amount).toLocaleString()} SDG* | رقم العملية: *${p.transfer_no}* | سند: *${p.voucher_no || ('#' + p.id)}*`
                ).join('\n');

                const adminMsg =
                    (isOutboundBatch ? `📤 *إشعار تحويل صادر (عكسي / خصم) لمدير النظام المالي*\n` : `🔔 *إشعار لمدير النظام المالي*\n`) +
                    (isOutboundBatch
                        ? (isReviewHold
                            ? `تم رصد وفحص عدد (*${validAdminReceipts.length}*) إشعار تحويل صادر (عكسي / خصم) لحساب: *${resolvedCustomerName}* (بانتظار التمرير والاعتماد في شاشة الترحيل)\n`
                            : `تم فحص واعتماد وخصم عدد (*${validAdminReceipts.length}*) إشعار تحويل صادر (عكسي) تلقائياً من حساب: *${resolvedCustomerName}*\n`)
                        : (isReviewHold
                            ? `تم استلام وفحص عدد (*${validAdminReceipts.length}*) إشعار بنكي لحساب: *${resolvedCustomerName}* (بانتظار التمرير في شاشة الترحيل / صينية الاستلام)\n`
                            : `تم فحص وإضافة عدد (*${validAdminReceipts.length}*) إشعار بنكي تلقائياً في حساب: *${resolvedCustomerName}*\n`)) +
                    (isOutboundBatch ? `من حساب البنك الدافع: *${resolvedBankName}*\n` : `إلى حساب: *${resolvedBankName}*\n`) +
                    `━━━━━━━━━━━━━━\n` +
                    `${detailsLines}\n` +
                    `━━━━━━━━━━━━━━\n` +
                    `💰 *إجمالي المبلغ:* ${totalAmt.toLocaleString()} SDG\n` +
                    (isReviewHold
                        ? `👁️ الإشعارات جاهزة للمراجعة والتمرير في شاشة الترحيل وصينية الإشعارات.`
                        : (isOutboundBatch
                            ? `📒 تم الخصم والترحيل أوتوماتيكياً بسند صرف في كشف حساب (${resolvedCustomerName}).`
                            : `📒 تم الحفظ والترحيل أوتوماتيكياً في كشف حساب (${resolvedCustomerName}).`));

                const adminPhoneClean = String(this.phoneNumber || '').replace(/\D/g, '');
                if (adminPhoneClean) {
                    const adminJid = `${adminPhoneClean}@s.whatsapp.net`;
                    await sock.sendMessage(adminJid, { text: adminMsg });
                    log(this.userId, `📤 System Admin notification sent to ${adminJid} for ${validAdminReceipts.length} receipt(s)`);
                }
            } catch (adminErr) {
                logErr(this.userId, 'Failed to send System Admin WhatsApp notification:', adminErr.message);
            }
        }

        batchState.isProcessing = false;
        if (batchState.items.length > 0) {
            this._flushInboundReceiptBatch(remoteJid).catch(() => {});
        }
    }

    async _rerouteRecentBatchByCode(remoteJid, pinCode, recentBatch, msg, sock) {
        if (!recentBatch || !Array.isArray(recentBatch.receiptIds) || recentBatch.receiptIds.length === 0) return;
        // If already routed with this exact PIN, no need to re-post; just acknowledge
        if (recentBatch.routedPin && String(recentBatch.routedPin).trim() === String(pinCode).trim()) {
            log(this.userId, `ℹ️ Recent batch for ${remoteJid} was already routed using PIN ${pinCode}`);
            return;
        }
        recentBatch.routedPin = String(pinCode).trim();
        const tenantId = recentBatch.tenantId || this.tenantId;
        if (!tenantId) return;
        const isWin = process.platform === 'win32';
        const candidateEndpoints = isWin
            ? [
                `http://127.0.0.1/ELSAJANA2/magaies/api/inbound_receipts.php?action=assign_batch_by_code&tenant_id=${tenantId}`,
                `http://127.0.0.1/magaees/api/inbound_receipts.php?action=assign_batch_by_code&tenant_id=${tenantId}`,
                `http://127.0.0.1/api/inbound_receipts.php?action=assign_batch_by_code&tenant_id=${tenantId}`
            ]
            : [
                `http://127.0.0.1/api/inbound_receipts.php?action=assign_batch_by_code&tenant_id=${tenantId}`,
                `https://elsajana.com/api/inbound_receipts.php?action=assign_batch_by_code&tenant_id=${tenantId}`
            ];

        const followUpPhone = (this._resolveSenderPhone(msg, sock) || '').replace(/\D/g, '');
        const isFollowUpReg = await this._isRegisteredTenantSender(tenantId, followUpPhone, String(pinCode || ''));
        if (!isFollowUpReg) return;
        let rejectedData = null;
        for (const ep of candidateEndpoints) {
            try {
                const res = await fetch(ep, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-Local-Sync-Secret': process.env.SAAS_ADMIN_TOKEN || 'SUPER_ADMIN_SECRET_2026' },
                    body: JSON.stringify({
                        action: 'assign_batch_by_code',
                        tenant_id: tenantId,
                        receipt_ids: recentBatch.receiptIds,
                        customer_code: String(pinCode).trim()
                    })
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data && data.success) {
                        const balPart = data.new_balance_label ? `\n📊 *الرصيد الحالي:* ${data.new_balance_label}` : '';
                        const cnt = data.updated_count || recentBatch.receiptIds.length;
                        const isReviewHold = data.approval_mode === 'review_first';
                        const replyTxt = isReviewHold
                            ? `⏳ تم اعتماد الباسورد (${pinCode}) وتوجيه عدد (*${cnt}*) إشعار بنكي لحساب: *${data.customer_name}*، وهو الآن *قيد المراجعة* لدى الإدارة المالية ليتم اعتماده وترحيله للحساب.`
                            : `✅ تم اعتماد الباسورد (${pinCode}) وتوجيه عدد (*${cnt}*) إشعار بنكي إلى حساب: *${data.customer_name}* (${data.bank_name || 'بنك الخرطوم'}) بنجاح!${balPart} ✨`;
                        await sock.sendMessage(remoteJid, { text: replyTxt }, { quoted: msg });
                        log(this.userId, `🔀 Rerouted ${recentBatch.receiptIds.length} receipt(s) to ${data.customer_name} via follow-up PIN ${pinCode} (mode=${data.approval_mode || 'auto_post'})`);
                        return;
                    }
                    if (data && data.success === false) {
                        rejectedData = data;
                        break;
                    }
                }
            } catch (_) {}
        }
        recentBatch.routedPin = '';
        if (rejectedData) {
            const errMsg = rejectedData.invalid_pin
                ? `⚠️ الرقم السري (${pinCode}) *غير صحيح*. يرجى التأكد وإرسال *الرقم السري الصحيح* (آخر 3 أرقام من واتساب العميل + الرمز السري) لتوجيه الإشعار.`
                : `⚠️ لم يتم العثور على حساب مطابق للرمز (${pinCode}). يرجى إرسال *الرقم السري الصحيح* (آخر 3 أرقام من واتساب العميل + الرمز السري).`;
            await sock.sendMessage(remoteJid, { text: errMsg }, { quoted: msg }).catch(() => {});
        }
    }

    async _processIncomingWhatsAppStatementRequest(msg, sock, textMsg) {
        try {
            const remoteJid = msg.key.remoteJid || '';
            if (!remoteJid || remoteJid === 'status@broadcast' || remoteJid.endsWith('@g.us') || remoteJid.endsWith('@newsletter')) {
                return;
            }

            if (!this.isTenantSession || !this.tenantId) return;
            const senderPhone = this._resolveSenderPhone(msg, sock);
            const sessBindMatch = String(textMsg || '').match(/(?:#SESSION_|جلسة_)([a-zA-Z0-9_-]+)/i);
            const isExplicitSessionBind = Boolean(sessBindMatch);
            if (isExplicitSessionBind) {
                try {
                    const chFast = sessBindMatch[1].replace(/[^a-zA-Z0-9_-]/g, '');
                    const bridgeDirFast = path.join(__dirname, 'uploads', 'qr_bridge');
                    fs.mkdirSync(bridgeDirFast, { recursive: true });
                    const sDigitsFast = String(senderPhone || '').replace(/\D+/g, '').slice(-9);
                    const sessFileFast = path.join(bridgeDirFast, `session_${chFast}.json`);
                    const sessInfoFast = fs.existsSync(sessFileFast) ? JSON.parse(fs.readFileSync(sessFileFast, 'utf8') || '{}') : {};
                    if (sDigitsFast) {
                        const mapFileFast = path.join(bridgeDirFast, `wa_sender_map_${Number(this.tenantId)}.json`);
                        const sMapFast = fs.existsSync(mapFileFast) ? JSON.parse(fs.readFileSync(mapFileFast, 'utf8') || '{}') : {};
                        sMapFast[sDigitsFast] = { channel: chFast, ts: Math.floor(Date.now() / 1000), customer_name: sessInfoFast.customer_name || '' };
                        fs.writeFileSync(mapFileFast, JSON.stringify(sMapFast));
                    }
                    const bFileFast = path.join(bridgeDirFast, `bridge_${chFast}.json`);
                    const bStateFast = fs.existsSync(bFileFast) ? JSON.parse(fs.readFileSync(bFileFast, 'utf8') || '{}') : { channel: chFast, scans: [], receipts: [] };
                    bStateFast.disconnected = false;
                    bStateFast.mobileConnectedAt = Date.now();
                    bStateFast.waBoundPhone = sDigitsFast;
                    bStateFast.boundPhone = sDigitsFast;
                    bStateFast.waBoundAt = Math.floor(Date.now() / 1000);
                    fs.writeFileSync(bFileFast, JSON.stringify(bStateFast));
                    const cLblF = sessInfoFast.customer_name ? ` للعميل *${sessInfoFast.customer_name}*` : '';
                    const bLblF = sessInfoFast.bank_name ? ` (${sessInfoFast.bank_name})` : '';
                    const fastReply = `🔗 *تم ربط جلسة الواتساب بشاشة الكمبيوتر فوراً${cLblF}${bLblF}!*\nأرسل أو حوّل الآن الإشعارات هنا لتفتح أمامك مباشرة في الشاشة الثلاثية.`;
                    if (this._regSenderCache) this._regSenderCache.clear();
                    const preBindId = 'MGSY' + Date.now().toString(16).toUpperCase() + Math.random().toString(16).slice(2, 8).toUpperCase();
                    this.processedWaMsgIds.add(preBindId);
                    const sentBind = await sock.sendMessage(remoteJid, { text: fastReply }, { quoted: msg, messageId: preBindId });
                    if (sentBind?.key?.id) this.processedWaMsgIds.add(sentBind.key.id);
                    return;
                } catch (fastBindErr) {
                    logErr(this.userId, 'Fast session bind fallback to PHP:', fastBindErr.message);
                }
            }
            if (!isExplicitSessionBind) {
                const activePinHint = (this.pendingRoutingPinByJid.get(remoteJid)?.pin || '') + ' ' + String(textMsg || '');
                const isStmtSenderReg = await this._isRegisteredTenantSender(this.tenantId, senderPhone, activePinHint, 'statement');
                if (!isStmtSenderReg) {
                    log(this.userId, `🛡️ Atomic Guard: blocked reply to unregistered sender without valid PIN (${senderPhone})`);
                    return;
                }
            }
            const pushName = msg.pushName || (senderPhone ? `عميل واتساب (${senderPhone})` : 'عميل واتساب');
            const tenantId = this.tenantId;

            const isWin = process.platform === 'win32';
            const candidateEndpoints = isWin
                ? [
                    `http://127.0.0.1/ELSAJANA2/magaies/api/inbound_receipts.php?action=whatsapp_statement_request&tenant_id=${tenantId}`,
                    `http://127.0.0.1/magaees/api/inbound_receipts.php?action=whatsapp_statement_request&tenant_id=${tenantId}`,
                    `http://127.0.0.1/api/inbound_receipts.php?action=whatsapp_statement_request&tenant_id=${tenantId}`
                ]
                : [
                    `http://127.0.0.1/api/inbound_receipts.php?action=whatsapp_statement_request&tenant_id=${tenantId}`,
                    `https://elsajana.com/api/inbound_receipts.php?action=whatsapp_statement_request&tenant_id=${tenantId}`
                ];

            const payload = {
                action: 'whatsapp_statement_request',
                tenant_id: tenantId,
                message_text: textMsg,
                sender_phone: senderPhone,
                sender_name: pushName
            };

            log(this.userId, `💬 Processing WhatsApp statement/balance query "${textMsg}" from ${pushName} (${senderPhone})`);

            let data = null;
            for (const ep of candidateEndpoints) {
                try {
                    const response = await fetch(ep, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-Local-Sync-Secret': process.env.SAAS_ADMIN_TOKEN || 'SUPER_ADMIN_SECRET_2026' },
                        body: JSON.stringify(payload),
                        signal: AbortSignal.timeout(18000)
                    });
                    if (response.ok) {
                        const parsed = await response.json();
                        if (parsed && parsed.success) {
                            data = parsed;
                            break;
                        }
                    } else {
                        logErr(this.userId, `Statement endpoint ${ep} returned HTTP ${response.status}`);
                    }
                } catch (fetchErr) {
                    logErr(this.userId, `Statement endpoint ${ep} fetch error:`, fetchErr.message);
                }
            }

            if (data && data.matched && data.reply_text) {
                // LAYER 3 PRIVACY SHIELD: Never send "unregistered / send password" prompts to random personal contacts texting ordinary words like "رصيد"
                if (data.unregistered_sender || data.requires_registration) {
                    log(this.userId, `🛡️ Silent Ignore: unregistered personal text query from ${senderPhone}`);
                    return;
                }
                if (data.allowed && data.voucher_data && data.render_mode !== 'balance_only') {
                    try {
                        const stmtImg = await this._renderRoyalStatementCard({ ...data.voucher_data, tenant_id: data.voucher_data.tenant_id || Number(tenantId) || 1 });
                        if (stmtImg && stmtImg.length > 1000) {
                            const fallbackFooterSafe = String(data.access_mode || '').toLowerCase() === 'balance_only'
                                ? '📌 الخدمة الذاتية: ر (الرصيد)\n🌐 https://elsajana.com'
                                : '📌 الخدمة الذاتية: ر (الرصيد) | ك (كشف الحساب) | ي (اليومية)\n🌐 https://elsajana.com';
                            const sCapFooter = (data.footer_text && String(data.footer_text).trim())
                                ? String(data.footer_text).trim()
                                : fallbackFooterSafe;
                            const sCap = `📊 *منظومة السيطرة المحاسبية — بطاقة كشف الحساب المعتمد (${data.entity_name})*\n${sCapFooter}`;
                            const preStmtMsgId = 'MGSY' + Date.now().toString(16).toUpperCase() + Math.random().toString(16).slice(2, 8).toUpperCase();
                            this.processedWaMsgIds.add(preStmtMsgId);
                            const imgMsg = await sock.sendMessage(remoteJid, { image: stmtImg, caption: sCap }, { quoted: msg, messageId: preStmtMsgId });
                            if (imgMsg?.key?.id) this.processedWaMsgIds.add(imgMsg.key.id);
                            log(this.userId, `🖼️ Sent royal statement card (${stmtImg.length} bytes) for "${data.entity_name}" to ${remoteJid}`);
                        } else {
                            const sentFallback = await sock.sendMessage(remoteJid, { text: data.reply_text }, { quoted: msg });
                            if (sentFallback?.key?.id) this.processedWaMsgIds.add(sentFallback.key.id);
                        }
                    } catch (stmtCardErr) {
                        logErr(this.userId, 'Royal statement card fallback to text:', stmtCardErr.message);
                        const sentFallback = await sock.sendMessage(remoteJid, { text: data.reply_text }, { quoted: msg });
                        if (sentFallback?.key?.id) this.processedWaMsgIds.add(sentFallback.key.id);
                    }
                } else {
                    const sentMsg = await sock.sendMessage(remoteJid, { text: data.reply_text }, { quoted: msg });
                    if (sentMsg?.key?.id) this.processedWaMsgIds.add(sentMsg.key.id);
                }
                log(
                    this.userId,
                    `📊 Statement request handled instantly for ${data.entity_type} "${data.entity_name}" (#${data.code_num}) [allowed=${Boolean(data.allowed)}, mode=${data.access_mode || 'default'}]`
                );

                // If balance_only, also render and send the visual luxury voucher card asynchronously in background
                if (data.allowed && data.voucher_data && data.render_mode === 'balance_only') {
                    this._renderBalanceVoucherImage(data.voucher_data).then(async (voucherPng) => {
                        if (voucherPng && voucherPng.length > 1000) {
                            const preBalMsgId = 'MGSY' + Date.now().toString(16).toUpperCase() + Math.random().toString(16).slice(2, 8).toUpperCase();
                            this.processedWaMsgIds.add(preBalMsgId);
                            const imgMsg = await sock.sendMessage(
                                remoteJid,
                                { image: voucherPng, caption: `📜 *منظومة السيطرة المحاسبية — بطاقة سند الرصيد المعتمد (${data.entity_name})*\n🌐 https://elsajana.com` },
                                { quoted: msg, messageId: preBalMsgId }
                            );
                            if (imgMsg?.key?.id) {
                                this.processedWaMsgIds.add(imgMsg.key.id);
                            }
                            log(this.userId, `🖼️ Sent luxury dual-currency balance voucher card (${voucherPng.length} bytes) to ${remoteJid}`);
                        }
                    }).catch((imgErr) => {
                        logErr(this.userId, 'Async voucher image render skipped:', imgErr.message);
                    });
                }

                if (data.admin_notification && sock.user && sock.user.id) {
                    try {
                        const selfDigits = String(sock.user.id).split(':')[0].split('@')[0].replace(/\D/g, '');
                        if (selfDigits) {
                            const selfJid = `${selfDigits}@s.whatsapp.net`;
                            if (selfJid !== remoteJid) {
                                const sentAdmin = await sock.sendMessage(selfJid, { text: data.admin_notification });
                                if (sentAdmin?.key?.id) {
                                    this.processedWaMsgIds.add(sentAdmin.key.id);
                                }
                            }
                        }
                    } catch (_) {}
                }
            } else {
                log(this.userId, `ℹ️ Text message "${textMsg}" from ${senderPhone} did not match any statement/balance trigger.`);
            }
        } catch (err) {
            logErr(this.userId, 'Failed processing WhatsApp statement request:', err.message);
        }
    }

    async _getVoucherBrowser() {
        if (globalThis.__magaieesVoucherBrowser && globalThis.__magaieesVoucherBrowser.connected) {
            return globalThis.__magaieesVoucherBrowser;
        }
        if (globalThis.__magaieesVoucherBrowserPromise) {
            return globalThis.__magaieesVoucherBrowserPromise;
        }
        globalThis.__magaieesVoucherBrowserPromise = (async () => {
            try {
                if (process.platform !== 'win32' && !process.env.PUPPETEER_CACHE_DIR) {
                    process.env.PUPPETEER_CACHE_DIR = path.join(__dirname, '.puppeteer_cache');
                }
                let puppeteerMod;
                try {
                    puppeteerMod = await import('puppeteer');
                } catch (_) {
                    try {
                        puppeteerMod = await import('puppeteer-core');
                    } catch (__) {
                        const { exec } = await import('child_process');
                        const cacheDir = path.join(__dirname, '.puppeteer_cache');
                        await new Promise((resolve, reject) => {
                            exec(
                                `HOME=/tmp PUPPETEER_CACHE_DIR="${cacheDir}" npm install puppeteer --no-save --legacy-peer-deps`,
                                { cwd: __dirname, timeout: 180000 },
                                (err) => (err ? reject(err) : resolve())
                            );
                        });
                        puppeteerMod = await import('puppeteer');
                    }
                }
                const puppeteer = puppeteerMod.default || puppeteerMod;
                const launchOpts = {
                    headless: 'new',
                    env: { ...process.env, HOME: '/tmp', XDG_CONFIG_HOME: '/tmp/.config', XDG_CACHE_HOME: '/tmp/.cache' },
                    args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage', '--disable-gpu', '--disable-crash-reporter', '--user-data-dir=/tmp/magaiees_chrome_profile']
                };
                if (process.platform !== 'win32' && !process.env.PUPPETEER_EXECUTABLE_PATH) {
                    const linuxChromeCandidates = [
                        '/usr/bin/google-chrome-stable',
                        '/usr/bin/google-chrome',
                        '/usr/bin/chromium-browser',
                        '/usr/bin/chromium',
                        '/snap/bin/chromium'
                    ];
                    const findCachedChrome = (baseDir) => {
                        try {
                            if (!fs.existsSync(baseDir)) return null;
                            const walk = (dir, depth = 0) => {
                                if (depth > 5) return null;
                                for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
                                    const full = path.join(dir, entry.name);
                                    if (entry.isFile() && (entry.name === 'chrome' || entry.name === 'chromium')) {
                                        return full;
                                    }
                                    if (entry.isDirectory()) {
                                        const found = walk(full, depth + 1);
                                        if (found) return found;
                                    }
                                }
                                return null;
                            };
                            return walk(baseDir);
                        } catch (_) {
                            return null;
                        }
                    };
                    for (const cand of linuxChromeCandidates) {
                        if (fs.existsSync(cand)) {
                            launchOpts.executablePath = cand;
                            break;
                        }
                    }
                    if (!launchOpts.executablePath) {
                        const cached =
                            findCachedChrome(path.join(__dirname, '.puppeteer_cache')) ||
                            findCachedChrome('/root/.cache/puppeteer') ||
                            findCachedChrome('/var/www/.cache/puppeteer') ||
                            findCachedChrome('/tmp/.cache/puppeteer');
                        if (cached) {
                            launchOpts.executablePath = cached;
                        }
                    }
                }
                const browser = await puppeteer.launch(launchOpts);
                browser.on('disconnected', () => {
                    globalThis.__magaieesVoucherBrowser = null;
                    globalThis.__magaieesVoucherBrowserPromise = null;
                    globalThis.__magaieesVoucherWarmPage = null;
                    globalThis.__magaieesVoucherWarmPageBusy = false;
                });
                try {
                    const warmPage = await browser.newPage();
                    await warmPage.setViewport({ width: 1080, height: 1650, deviceScaleFactor: 1.0 });
                    globalThis.__magaieesVoucherWarmPage = warmPage;
                    globalThis.__magaieesVoucherWarmPageBusy = false;
                } catch (_) {}
                globalThis.__magaieesVoucherBrowser = browser;
                globalThis.__magaieesVoucherBrowserPromise = null;
                return browser;
            } catch (err) {
                globalThis.__magaieesVoucherBrowserPromise = null;
                throw err;
            }
        })();
        return globalThis.__magaieesVoucherBrowserPromise;
    }

    async _renderBalanceVoucherImage(v) {
        const esc = (s) => String(s ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

        const fmtWhole = (val, fallbackNum) => {
            const raw = (fallbackNum !== undefined && fallbackNum !== null && fallbackNum !== '')
                ? Number(fallbackNum)
                : Number(String(val ?? '0').replace(/,/g, ''));
            if (!Number.isFinite(raw)) return String(val ?? '0');
            return Math.round(raw).toLocaleString('en-US', { maximumFractionDigits: 0 });
        };
        const fmtOneDec = (val, fallbackNum) => {
            const raw = (fallbackNum !== undefined && fallbackNum !== null && fallbackNum !== '')
                ? Number(fallbackNum)
                : Number(String(val ?? '0').replace(/,/g, ''));
            if (!Number.isFinite(raw)) return String(val ?? '0.0');
            return (Math.round(raw * 10) / 10).toLocaleString('en-US', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
        };

        const netLocalFmt = fmtWhole(v.net_balance_local_fmt, v.net_balance_local);
        const totalDebitLocalFmt = fmtWhole(v.total_debit_local_fmt, v.total_debit_local);
        const totalCreditLocalFmt = fmtWhole(v.total_credit_local_fmt, v.total_credit_local);
        const netUsdFmt = fmtOneDec(v.net_balance_usd_fmt, v.net_balance_usd);
        const totalDebitUsdFmt = fmtOneDec(v.total_debit_usd_fmt, v.total_debit_usd);
        const totalCreditUsdFmt = fmtOneDec(v.total_credit_usd_fmt, v.total_credit_usd);

        const statusType = v.status_type || 'settled'; // 'debit' | 'credit' | 'settled'
        const statusLabelAr = statusType === 'debit'
            ? 'مدين عليه'
            : statusType === 'credit'
            ? 'دائن له'
            : (String(v.status_label_ar || 'مسدد بالكامل').replace(/^رصيد\s+/u, '').replace(/[()]/g, '').trim() || 'مسدد بالكامل');

        const statusColors = statusType === 'debit'
            ? {
                badgeBg: 'linear-gradient(135deg, rgba(220, 38, 38, 0.36), rgba(127, 29, 29, 0.85))',
                badgeBorder: '#ef4444',
                badgeText: '#ff6b6b',
                accentGlow: 'rgba(239, 68, 68, 0.45)',
                dotColor: '#ef4444'
            }
            : statusType === 'credit'
            ? {
                badgeBg: 'linear-gradient(135deg, rgba(16, 185, 129, 0.34), rgba(6, 78, 59, 0.85))',
                badgeBorder: '#22c55e',
                badgeText: '#4ade80',
                accentGlow: 'rgba(34, 197, 94, 0.45)',
                dotColor: '#22c55e'
            }
            : {
                badgeBg: 'linear-gradient(135deg, rgba(56, 189, 248, 0.34), rgba(3, 105, 161, 0.78))',
                badgeBorder: '#38bdf8',
                badgeText: '#7dd3fc',
                accentGlow: 'rgba(56, 189, 248, 0.45)',
                dotColor: '#38bdf8'
            };

        // Load official colorful Magaiees "M" logo from assets/logo.png (cached in memory for instant reuse)
        if (globalThis.__magaieesLogoDataUri === undefined) {
            globalThis.__magaieesLogoDataUri = '';
            try {
                const logoPath = path.join(__dirname, 'assets', 'logo.png');
                if (fs.existsSync(logoPath)) {
                    globalThis.__magaieesLogoDataUri = 'data:image/png;base64,' + fs.readFileSync(logoPath).toString('base64');
                }
            } catch (_) {}
        }
        const magaieesLogoDataUri = globalThis.__magaieesLogoDataUri;

        const logoHtml = magaieesLogoDataUri
            ? `<img src="${magaieesLogoDataUri}" alt="MAGAIEES M Logo" class="m-logo-img" />`
            : `<svg viewBox="0 0 120 120" width="92" height="92" xmlns="http://www.w3.org/2000/svg">
                <defs>
                  <linearGradient id="mRed" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#991b1b"/>
                    <stop offset="100%" stop-color="#f43f5e"/>
                  </linearGradient>
                  <linearGradient id="mYellowOrange" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#fde047"/>
                    <stop offset="55%" stop-color="#fb923c"/>
                    <stop offset="100%" stop-color="#ea580c"/>
                  </linearGradient>
                  <linearGradient id="mBlueNavy" x1="1" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#0ea5e9"/>
                    <stop offset="55%" stop-color="#2563eb"/>
                    <stop offset="100%" stop-color="#312e81"/>
                  </linearGradient>
                  <linearGradient id="mNavyRight" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#2563eb"/>
                    <stop offset="100%" stop-color="#0284c7"/>
                  </linearGradient>
                </defs>
                <polygon points="10,12 10,108 46,108" fill="url(#mRed)"/>
                <polygon points="110,12 110,108 74,108" fill="url(#mNavyRight)"/>
                <polygon points="10,12 42,12 74,108 46,108" fill="url(#mYellowOrange)"/>
                <polygon points="78,12 110,12 74,108 46,108" fill="url(#mBlueNavy)"/>
              </svg>`;

        const rawDateTime = String(v.issue_datetime || '').trim();
        const dtParts = rawDateTime.split(/\s+/);
        const issueDate = v.issue_date || dtParts[0] || '';
        const issueTime = v.issue_time || dtParts[1] || rawDateTime;

        const companyName = String(v.company_name || '').trim();
        const rawCompanyLogo = String(v.company_logo || '').trim();
        const companyLogo = rawCompanyLogo.length >= 100 ? rawCompanyLogo : '';
        const stampText = String(v.stamp_text || '').trim() || 'ختم مصادقة مالية إلكترونية';
        const rawStampImage = String(v.stamp_image || '').trim();
        const stampImage = rawStampImage.length >= 150 ? rawStampImage : '';
        const localUnitFull = String(v.currency_full_ar || '').trim() || 'جنيه سوداني';
        const tafqeetLocal = String(v.tafqeet_ar || '').trim() || `فقط صفر ${localUnitFull}`;
        const tafqeetUsd = String(v.tafqeet_usd_ar || '').trim() || 'فقط صفر دولار أمريكي';

        const companyLogoHtml = companyLogo
            ? `<img src="${companyLogo}" alt="Company Logo" class="company-logo-img" />`
            : `<svg viewBox="0 0 100 100" width="74" height="74" xmlns="http://www.w3.org/2000/svg">
                <defs>
                  <linearGradient id="compGold" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#fef08a"/>
                    <stop offset="50%" stop-color="#facc15"/>
                    <stop offset="100%" stop-color="#ca8a04"/>
                  </linearGradient>
                </defs>
                <circle cx="50" cy="50" r="42" fill="rgba(250,204,21,0.12)" stroke="url(#compGold)" stroke-width="3.5"/>
                <path d="M26 70 L74 70 M32 70 L32 42 L50 28 L68 42 L68 70 M43 70 L43 52 L57 52 L57 70" stroke="url(#compGold)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
              </svg>`;

        // Increased font sizing (+2 steps) for Sudanese Pound & US Dollar values
        const localAmtLen = String(netLocalFmt || '').length;
        const localHeroFontSize = localAmtLen > 14 ? '78px' : (localAmtLen > 11 ? '88px' : '96px');
        const localUnitFontSize = localAmtLen > 11 ? '42px' : '46px';

        const html = `<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8" />
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    width: 1080px;
    background: #030e0c;
    font-family: 'Segoe UI', 'Dubai', 'Tahoma', 'Arial', sans-serif;
    color: #ffffff;
    padding: 0;
    margin: 0;
    -webkit-font-smoothing: antialiased;
    text-rendering: geometricPrecision;
  }
  .voucher-canvas {
    position: relative;
    width: 1080px;
    padding: 28px 30px;
    background:
      radial-gradient(circle at 85% 10%, rgba(250, 204, 21, 0.22) 0%, transparent 42%),
      radial-gradient(circle at 15% 85%, rgba(16, 185, 129, 0.20) 0%, transparent 48%),
      linear-gradient(180deg, #051914 0%, #051622 52%, #020b12 100%);
    overflow: hidden;
  }
  .guilloche-bg {
    position: absolute;
    inset: 0;
    opacity: 0.12;
    pointer-events: none;
    z-index: 0;
  }
  .gold-frame-outer {
    position: relative;
    z-index: 2;
    width: 100%;
    margin: 0;
    border: 5px solid #facc15;
    border-radius: 26px;
    padding: 9px;
    background: linear-gradient(160deg, rgba(250,204,21,0.45) 0%, rgba(6,26,22,0.97) 25%, rgba(5,18,28,0.98) 75%, rgba(250,204,21,0.45) 100%);
    box-shadow: 0 20px 50px rgba(0,0,0,0.88), 0 0 24px rgba(250,204,21,0.28), inset 0 0 26px rgba(250,204,21,0.18);
  }
  .gold-frame-inner {
    position: relative;
    width: 100%;
    border: 2px dashed rgba(253, 230, 138, 0.72);
    border-radius: 20px;
    padding: 16px 18px 18px;
    background: linear-gradient(180deg, rgba(8, 30, 25, 0.96) 0%, rgba(5, 17, 27, 0.99) 100%);
  }

  /* 1. الترويسة العليا: شعار السيطرة الملون M على اليمين واسم المنظومة بالعربي والإنجليزي */
  .header-section {
    margin-bottom: 10px;
  }
  .header-brand-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    background: linear-gradient(90deg, rgba(212,175,55,0.20) 0%, rgba(8,33,28,0.95) 50%, rgba(212,175,55,0.20) 100%);
    border: 2px solid rgba(250, 204, 21, 0.72);
    border-radius: 18px;
    padding: 10px 18px;
    box-shadow: 0 8px 22px rgba(0,0,0,0.55);
  }
  .magaiees-logo-right {
    width: 96px;
    height: 96px;
    flex-shrink: 0;
    border-radius: 18px;
    border: 2px solid rgba(250, 204, 21, 0.85);
    background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, rgba(6,22,34,0.98) 80%);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 0 20px rgba(56, 189, 248, 0.32), inset 0 0 12px rgba(250, 204, 21, 0.22);
    padding: 6px;
  }
  .m-logo-img {
    width: 82px;
    height: 82px;
    object-fit: contain;
    filter: drop-shadow(0 6px 12px rgba(0,0,0,0.6));
  }
  .header-titles-center {
    flex: 1;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
  }
  .org-title {
    font-size: 46px;
    font-weight: 900;
    color: #ffffff;
    text-shadow: 0 3px 14px rgba(250,204,21,0.5);
    line-height: 1.12;
    white-space: nowrap;
  }
  .org-sub {
    font-size: 20px;
    font-weight: 900;
    color: #38bdf8;
    letter-spacing: 2.5px;
    direction: ltr;
  }

  /* لوحة سند رصيد وتحتها شريط شعار واسم المنشأة بنفس فخامة ترويسة المنظومة */
  .title-plaque {
    margin-top: 8px;
    background: linear-gradient(135deg, rgba(212, 175, 55, 0.34) 0%, rgba(9, 42, 34, 0.97) 50%, rgba(212, 175, 55, 0.34) 100%);
    border: 2.5px solid #facc15;
    border-radius: 18px;
    padding: 6px 14px 10px;
    text-align: center;
    box-shadow: 0 8px 22px rgba(0,0,0,0.6), inset 0 0 20px rgba(250,204,21,0.22);
  }
  .voucher-main-title {
    display: inline-block;
    font-size: 32px;
    font-weight: 900;
    color: #ffffff;
    background: rgba(5, 22, 18, 0.78);
    border: 1.5px solid rgba(250, 204, 21, 0.7);
    border-radius: 999px;
    padding: 2px 26px 4px;
    text-shadow: 0 2px 10px rgba(250,204,21,0.55);
    line-height: 1.1;
    letter-spacing: 0.5px;
  }
  .company-brand-row {
    margin-top: 8px;
    padding-top: 8px;
    border-top: 1.5px dashed rgba(250, 204, 21, 0.5);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
  }
  .company-logo-right {
    width: 102px;
    height: 102px;
    flex-shrink: 0;
    border-radius: 16px;
    border: 2.5px solid #facc15;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 0 18px rgba(250, 204, 21, 0.32);
    padding: 0;
    overflow: hidden;
  }
  .company-logo-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }
  .company-name-center {
    flex: 1;
    min-width: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    overflow: hidden;
    padding: 2px 6px;
  }
  .voucher-company-name {
    font-family: 'Amiri', 'Traditional Arabic', 'Sakkal Majalla', 'Simplified Arabic', 'Dubai', 'Segoe UI', 'Tahoma', sans-serif;
    font-size: 76px;
    font-weight: 900;
    color: #fde047;
    text-shadow: 0 4px 18px rgba(250, 204, 21, 0.58), 0 2px 8px rgba(0, 0, 0, 0.92);
    line-height: 1.15;
    white-space: nowrap;
    display: inline-block;
    transform-origin: center center;
  }

  /* 2. شريط اسم العميل كاملاً (يصغر تلقائياً إذا كان طويلاً) وأمامه شارة صغيرة (دائن له بالأخضر / مدين عليه بالأحمر) */
  .customer-banner-card {
    background: linear-gradient(135deg, rgba(14, 42, 54, 0.97) 0%, rgba(7, 22, 32, 0.99) 100%);
    border: 2.5px solid rgba(250, 204, 21, 0.8);
    border-radius: 16px;
    padding: 12px 18px;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: nowrap;
    box-shadow: 0 10px 24px rgba(0,0,0,0.6), inset 0 1px 0 rgba(255,255,255,0.12);
  }
  .holder-right-group {
    display: flex;
    align-items: baseline;
    gap: 10px;
    flex-wrap: nowrap;
    flex: 1;
    min-width: 0;
    white-space: nowrap;
  }
  .holder-role-label {
    font-size: 36px;
    color: #fde047;
    font-weight: 900;
    white-space: nowrap;
    flex-shrink: 0;
  }
  .holder-name {
    font-size: 52px;
    font-weight: 900;
    color: #ffffff;
    text-shadow: 0 3px 14px rgba(250, 204, 21, 0.4);
    line-height: 1.12;
    white-space: nowrap;
  }
  .status-badge-vertical {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: ${statusColors.badgeBg};
    border: 2px solid ${statusColors.badgeBorder};
    color: ${statusColors.badgeText};
    padding: 6px 14px;
    border-radius: 12px;
    font-size: 23px;
    font-weight: 900;
    box-shadow: 0 0 16px ${statusColors.accentGlow};
    white-space: nowrap;
    flex-shrink: 0;
  }
  .status-dot {
    width: 11px;
    height: 11px;
    border-radius: 50%;
    background: ${statusColors.dotColor};
    box-shadow: 0 0 10px ${statusColors.dotColor};
    flex-shrink: 0;
  }

  /* 3 & 4. بطاقات العملة بالجنيه السوداني أولاً ثم الدولار ثانياً بوضوح وأناقة فائقة */
  .currency-stack {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 10px;
  }
  .banknote-card {
    position: relative;
    border-radius: 18px;
    padding: 14px 14px;
    overflow: hidden;
    box-shadow: 0 14px 30px rgba(0,0,0,0.65);
  }
  .banknote-local {
    background: linear-gradient(145deg, #10382e 0%, #061c17 55%, #143527 100%);
    border: 2.5px solid #facc15;
    box-shadow: 0 12px 28px rgba(0,0,0,0.65), inset 0 0 22px rgba(250,204,21,0.16);
  }
  .banknote-usd {
    background: linear-gradient(145deg, #0b3144 0%, #051927 55%, #0c3830 100%);
    border: 2.5px solid #10b981;
    box-shadow: 0 12px 28px rgba(0,0,0,0.65), inset 0 0 22px rgba(16,185,129,0.16);
  }
  .hero-amount-well {
    position: relative;
    background: rgba(2, 9, 17, 0.88);
    border: 2px solid rgba(250, 204, 21, 0.65);
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 10px;
    text-align: center;
    box-shadow: inset 0 4px 18px rgba(0,0,0,0.85);
  }
  .banknote-usd .hero-amount-well {
    border-color: rgba(16, 185, 129, 0.65);
  }
  .note-amount-row {
    display: flex;
    align-items: baseline;
    justify-content: center;
    gap: 16px;
    direction: rtl;
    flex-wrap: nowrap;
    white-space: nowrap;
  }
  .note-amount-num {
    font-size: 96px;
    font-weight: 900;
    font-family: 'Segoe UI', 'Arial', 'Tahoma', sans-serif;
    font-variant-numeric: tabular-nums;
    letter-spacing: 0.5px;
    line-height: 1.05;
    direction: ltr;
    unicode-bidi: embed;
    text-shadow: 0 4px 18px rgba(0,0,0,0.9);
  }
  .banknote-local .note-amount-num {
    color: #fde047;
    font-size: ${localHeroFontSize};
  }
  .banknote-usd .note-amount-num {
    color: #6ee7b7;
    font-size: 96px;
  }
  .note-amount-unit {
    font-size: 46px;
    font-weight: 900;
    color: #ffffff;
    white-space: nowrap;
  }
  .banknote-local .note-amount-unit {
    font-size: ${localUnitFontSize};
  }
  .direct-tafqeet-line {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1.5px dashed rgba(255, 255, 255, 0.24);
    font-size: 33px;
    font-weight: 900;
    color: #ffffff;
    line-height: 1.35;
    text-align: center;
  }
  .banknote-local .direct-tafqeet-line {
    color: #fef9c3;
  }
  .banknote-usd .direct-tafqeet-line {
    color: #d1fae5;
  }

  .note-sub-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
  }
  .sub-item {
    background: rgba(2, 8, 20, 0.90);
    border: 1.5px solid rgba(255,255,255,0.24);
    border-radius: 14px;
    padding: 12px 16px;
    display: flex;
    flex-direction: column;
    gap: 6px;
  }
  .sub-label {
    font-size: 28px;
    color: #f8fafc;
    font-weight: 900;
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .dot-debit {
    width: 15px;
    height: 15px;
    border-radius: 50%;
    background: #ef4444;
    box-shadow: 0 0 8px #ef4444;
    display: inline-block;
    flex-shrink: 0;
  }
  .dot-credit {
    width: 15px;
    height: 15px;
    border-radius: 50%;
    background: #22c55e;
    box-shadow: 0 0 8px #22c55e;
    display: inline-block;
    flex-shrink: 0;
  }
  .sub-val {
    font-size: 43px;
    font-weight: 900;
    font-family: 'Segoe UI', 'Arial', 'Tahoma', sans-serif;
    font-variant-numeric: tabular-nums;
    direction: rtl;
    text-align: right;
    white-space: nowrap;
  }
  .sub-debit { color: #fde047; }
  .sub-credit { color: #6ee7b7; }

  /* 5. بطاقة المراجع وبيانات السند في الأسفل (تحت الجنيه السوداني والدولار) */
  .references-card {
    background: linear-gradient(180deg, rgba(12, 34, 45, 0.96) 0%, rgba(7, 20, 30, 0.99) 100%);
    border: 2px solid rgba(229, 193, 88, 0.72);
    border-radius: 16px;
    padding: 12px 12px;
    margin-bottom: 10px;
    box-shadow: 0 10px 24px rgba(0,0,0,0.55);
  }
  .meta-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;
  }
  .meta-item {
    background: rgba(3, 11, 20, 0.92);
    border: 1.5px solid rgba(255, 255, 255, 0.22);
    border-right: 6px solid #facc15;
    border-radius: 12px;
    padding: 9px 14px;
    display: flex;
    flex-direction: column;
    gap: 3px;
  }
  .meta-item.emerald-border {
    border-right-color: #10b981;
  }
  .meta-label {
    font-size: 25px;
    color: #cbd5e1;
    font-weight: 900;
  }
  .meta-value {
    font-size: 34px;
    font-weight: 900;
    color: #ffffff;
    direction: rtl;
    text-align: right;
    font-family: 'Segoe UI', 'Arial', 'Tahoma', sans-serif;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }
  .meta-value.ltr-val {
    direction: ltr;
    text-align: right;
  }
  .meta-value.gold { color: #fef08a; font-size: 36px; }
  .meta-value.emerald { color: #6ee7b7; font-size: 34px; }
  .meta-value.rose { color: #fda4af; font-size: 32px; letter-spacing: 0.5px; }

  /* 6. منطقة التوقيع والختم المعتمد أسفل السند */
  .voucher-footer {
    border-top: 2px solid rgba(229, 193, 88, 0.45);
    padding-top: 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    padding-left: 6px;
    padding-right: 6px;
  }
  .seal-badge {
    display: flex;
    align-items: center;
    gap: 14px;
    background: radial-gradient(circle, rgba(212,175,55,0.28) 0%, rgba(6,24,20,0.98) 100%);
    border: 3px double #facc15;
    border-radius: 50px;
    padding: 10px 26px;
    text-align: right;
    white-space: nowrap;
  }
  .seal-badge.seal-signature-full {
    flex: 1;
    min-height: 142px;
    background: #ffffff;
    border: 3.5px solid #facc15;
    border-radius: 20px;
    padding: 12px 18px 8px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 10px 26px rgba(0, 0, 0, 0.55), inset 0 0 16px rgba(255, 255, 255, 1);
  }
  .seal-floating-label {
    position: absolute;
    top: -15px;
    right: 22px;
    background: linear-gradient(135deg, #092c23 0%, #051824 100%);
    border: 2px solid #facc15;
    border-radius: 999px;
    padding: 2px 15px;
    font-size: 18px;
    font-weight: 900;
    color: #fde047;
    white-space: nowrap;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.5);
  }
  .seal-icon {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    border: 2.5px solid #facc15;
    background: rgba(250, 204, 21, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fde047;
    font-size: 30px;
    font-weight: 900;
    flex-shrink: 0;
  }
  .seal-custom-img {
    width: 100%;
    height: 120px;
    max-width: 100%;
    object-fit: contain;
    background: transparent !important;
    border: none !important;
    border-radius: 0 !important;
    padding: 0 !important;
    box-shadow: none !important;
    filter: drop-shadow(0 0 2px #ffffff) drop-shadow(0 0 5px #ffffff) drop-shadow(0 0 8px #ffffff);
    display: block;
  }
  .seal-text-main {
    font-size: 29px;
    font-weight: 900;
    color: #fef08a;
    white-space: nowrap;
  }
  .seal-text-sub {
    font-size: 20px;
    color: #6ee7b7;
    font-weight: 900;
    letter-spacing: 1px;
    margin-top: 2px;
    white-space: nowrap;
  }
  .barcode-box {
    text-align: left;
    direction: ltr;
    flex-shrink: 0;
  }
  .barcode-bars {
    font-family: 'Consolas', monospace;
    font-size: 26px;
    letter-spacing: 2.5px;
    color: #facc15;
    line-height: 1;
  }
  .barcode-label {
    font-family: 'Segoe UI', 'Arial', sans-serif;
    font-variant-numeric: tabular-nums;
    font-size: 21px;
    font-weight: 900;
    color: #e2e8f0;
    letter-spacing: 1.2px;
    margin-top: 5px;
  }
</style>
</head>
<body>
  <div class="voucher-canvas" id="voucher-card">
    <svg class="guilloche-bg" viewBox="0 0 1080 1650" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <pattern id="grid" width="48" height="48" patternUnits="userSpaceOnUse">
          <path d="M 48 0 L 0 0 0 48" fill="none" stroke="#d4af37" stroke-width="0.5" stroke-opacity="0.38"/>
          <circle cx="24" cy="24" r="16" fill="none" stroke="#10b981" stroke-width="0.5" stroke-opacity="0.3"/>
        </pattern>
      </defs>
      <rect width="1080" height="1650" fill="url(#grid)" />
      <circle cx="540" cy="825" r="390" fill="none" stroke="#d4af37" stroke-width="1.4" stroke-dasharray="6 4"/>
    </svg>

    <div class="gold-frame-outer">
      <div class="gold-frame-inner">
        <!-- 1. الترويسة: شعار السيطرة الملون M على اليمين + منظومة السيطرة المحاسبية العالمية بالعربي والإنجليزي -->
        <div class="header-section">
          <div class="header-brand-row">
            <div class="magaiees-logo-right">
              ${logoHtml}
            </div>
            <div class="header-titles-center">
              <div class="org-title">منظومة السيطرة المحاسبية</div>
              <div class="org-sub">AL-SAYTARA ACCOUNTING SYSTEM</div>
            </div>
          </div>

          <!-- تحتها مباشرة: سند رصيد + شعار واسم المنشأة بملء المساحة -->
          <div class="title-plaque">
            <div class="voucher-main-title">سند رصيد</div>
            ${(companyName || companyLogo) ? `
            <div class="company-brand-row">
              <div class="company-logo-right">
                ${companyLogoHtml}
              </div>
              <div class="company-name-center">
                <div class="voucher-company-name">${esc(companyName || 'منظومة السودان بلد الأحرار')}</div>
              </div>
            </div>` : ''}
          </div>
        </div>

        <!-- 2. شريط اسم العميل كاملاً وأمامه شارة الحالة المصغرة (دائن له بالأخضر / مدين عليه بالأحمر) -->
        <div class="customer-banner-card">
          <div class="holder-right-group">
            <span class="holder-role-label">${esc(v.role_title || 'العميل')}:</span>
            <span class="holder-name">${esc(v.entity_name)}</span>
          </div>
          <div class="status-badge-vertical">
            <span class="status-dot"></span>
            <span>${esc(statusLabelAr)}</span>
          </div>
        </div>

        <!-- 3 & 4. العملة بالجنيه السوداني أولاً ثم الدولار الأمريكي ثانياً -->
        <div class="currency-stack">
          <!-- العملة المحلية (الجنيه السوداني — رقم صحيح بدون فواصل عشرية) -->
          <div class="banknote-card banknote-local">
            <div class="hero-amount-well">
              <div class="note-amount-row">
                <span class="note-amount-num">${esc(netLocalFmt)}</span>
                <span class="note-amount-unit">${esc(localUnitFull)}</span>
              </div>
              <div class="direct-tafqeet-line">${esc(tafqeetLocal)}</div>
            </div>

            <div class="note-sub-grid">
              <div class="sub-item">
                <span class="sub-label"><span class="dot-debit"></span> مدين (عليه)</span>
                <span class="sub-val sub-debit"><span dir="ltr">${esc(totalDebitLocalFmt)}</span> ${esc(v.currency_label_ar)}</span>
              </div>
              <div class="sub-item">
                <span class="sub-label"><span class="dot-credit"></span> دائن (له)</span>
                <span class="sub-val sub-credit"><span dir="ltr">${esc(totalCreditLocalFmt)}</span> ${esc(v.currency_label_ar)}</span>
              </div>
            </div>
          </div>

          <!-- الدولار الأمريكي (خانة عشرية واحدة) -->
          <div class="banknote-card banknote-usd">
            <div class="hero-amount-well">
              <div class="note-amount-row">
                <span class="note-amount-num">$ ${esc(netUsdFmt)}</span>
                <span class="note-amount-unit">دولار أمريكي</span>
              </div>
              <div class="direct-tafqeet-line">${esc(tafqeetUsd)}</div>
            </div>

            <div class="note-sub-grid">
              <div class="sub-item">
                <span class="sub-label"><span class="dot-debit"></span> مدين ($)</span>
                <span class="sub-val sub-debit"><span style="direction:ltr; unicode-bidi:embed; display:inline-block;">$ ${esc(totalDebitUsdFmt)}</span></span>
              </div>
              <div class="sub-item">
                <span class="sub-label"><span class="dot-credit"></span> دائن ($)</span>
                <span class="sub-val sub-credit"><span style="direction:ltr; unicode-bidi:embed; display:inline-block;">$ ${esc(totalCreditUsdFmt)}</span></span>
              </div>
            </div>
          </div>
        </div>

        <!-- 5. مربع المراجع وبيانات السند في الأسفل (الرقم المرجعي، تاريخ السند، وقت الحركة، تاريخ آخر حركة، سعر الصرف، الحركات) -->
        <div class="references-card">
          <div class="meta-grid">
            <div class="meta-item">
              <span class="meta-label">الرقم المرجعي للسند</span>
              <span class="meta-value ltr-val rose">${esc(v.voucher_serial)}</span>
            </div>
            <div class="meta-item">
              <span class="meta-label">تاريخ السند</span>
              <span class="meta-value ltr-val">${esc(issueDate)}</span>
            </div>
            <div class="meta-item">
              <span class="meta-label">وقت تاريخ الحركة</span>
              <span class="meta-value ltr-val">${esc(issueTime)}</span>
            </div>
            <div class="meta-item">
              <span class="meta-label">تاريخ آخر حركة مالية</span>
              <span class="meta-value ltr-val">${esc(v.last_movement_date)}</span>
            </div>
            <div class="meta-item emerald-border">
              <span class="meta-label">سعر الصرف</span>
              <span class="meta-value emerald"><span dir="ltr">1$ = ${esc(v.exchange_rate_formatted)}</span> ${esc(v.currency_label_ar)}</span>
            </div>
            <div class="meta-item">
              <span class="meta-label">الحركات</span>
              <span class="meta-value gold">${esc(v.movements_count)}</span>
            </div>
          </div>
        </div>

        <!-- 6. منطقة التوقيع / الختم المعتمد في الأسفل -->
        <div class="voucher-footer">
          ${stampImage ? `
          <div class="seal-badge seal-signature-full">
            <div class="seal-floating-label">${esc(stampText)}${companyName ? ' • ' + esc(companyName) : ''}</div>
            <img src="${stampImage}" alt="Signature" class="seal-custom-img" />
          </div>` : `
          <div class="seal-badge">
            <div class="seal-icon">✔</div>
            <div>
              <div class="seal-text-main">${esc(stampText)}</div>
              <div class="seal-text-sub">${companyName ? esc(companyName) : 'CERTIFIED • AL-SAYTARA ERP'}</div>
            </div>
          </div>`}
          <div class="barcode-box">
            <div class="barcode-bars">||| |||| || ||| |||| ||| ||</div>
            <div class="barcode-label">${esc(v.voucher_serial)}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script>
    (function() {
      // 0. Auto-fit Company Name (يكبر ويصغر تلقائياً ليملأ المنطقة المخصصة له بالكامل في المنتصف بجانب الشعار)
      const compCenter = document.querySelector('.company-name-center');
      const compNameEl = document.querySelector('.voucher-company-name');
      if (compCenter && compNameEl) {
        const targetW = Math.max(200, compCenter.clientWidth - 20);
        let cSize = 86;
        compNameEl.style.fontSize = cSize + 'px';
        while (compNameEl.scrollWidth > targetW && cSize > 22) {
          cSize -= 1;
          compNameEl.style.fontSize = cSize + 'px';
        }
        const naturalW = compNameEl.scrollWidth;
        if (naturalW > 0 && naturalW < targetW * 0.95) {
          const stretchX = Math.min(1.18, (targetW * 0.95) / naturalW);
          if (stretchX > 1.02) {
            compNameEl.style.transform = 'scaleX(' + stretchX.toFixed(3) + ')';
          }
        }
      }

      // 1. Auto-scale customer name so the full name is always shown on one single line
      const group = document.querySelector('.holder-right-group');
      const nameEl = document.querySelector('.holder-name');
      const roleEl = document.querySelector('.holder-role-label');
      if (group && nameEl) {
        let nameSize = 56;
        let roleSize = 38;
        while (group.scrollWidth > group.clientWidth && nameSize > 18) {
          nameSize -= 1;
          nameEl.style.fontSize = nameSize + 'px';
          if (nameSize < 40 && roleEl && roleSize > 24) {
            roleSize = Math.max(24, Math.round(nameSize * 0.72));
            roleEl.style.fontSize = roleSize + 'px';
          }
        }
      }

      // 2. Auto-scale hero currency rows if needed so large amounts + unit always stay on one line
      document.querySelectorAll('.hero-amount-well').forEach(well => {
        const row = well.querySelector('.note-amount-row');
        const num = well.querySelector('.note-amount-num');
        const unit = well.querySelector('.note-amount-unit');
        if (row && num) {
          let numSize = parseFloat(window.getComputedStyle(num).fontSize) || 96;
          let unitSize = unit ? (parseFloat(window.getComputedStyle(unit).fontSize) || 46) : 46;
          const maxW = well.clientWidth - 28;
          while (row.scrollWidth > maxW && numSize > 48) {
            numSize -= 1;
            num.style.fontSize = numSize + 'px';
            if (unit && numSize < 80 && unitSize > 32) {
              unitSize = Math.max(32, Math.round(numSize * 0.48));
              unit.style.fontSize = unitSize + 'px';
            }
          }
        }
      });

      // 3. Auto-scale sub-item debit/credit values if needed
      document.querySelectorAll('.sub-item').forEach(box => {
        const val = box.querySelector('.sub-val');
        if (val) {
          let valSize = parseFloat(window.getComputedStyle(val).fontSize) || 43;
          const maxW = box.clientWidth - 28;
          while (val.scrollWidth > maxW && valSize > 24) {
            valSize -= 1;
            val.style.fontSize = valSize + 'px';
          }
        }
      });
    })();
  </script>
</body>
</html>`;

        if (!globalThis.__voucherImgCache) {
            globalThis.__voucherImgCache = new Map();
        }
        const cacheKey = `${v.entity_type || ''}_${v.entity_name || ''}_${v.net_balance_local || 0}_${v.net_balance_usd || 0}_${v.movements_count || 0}_${v.status_type || ''}_${companyName}_${companyLogo ? companyLogo.length : 0}_${stampText}_${stampImage ? stampImage.length : 0}_v3`;
        const cachedEntry = globalThis.__voucherImgCache.get(cacheKey);
        if (cachedEntry && (Date.now() - cachedEntry.ts <= 10000) && cachedEntry.buf) {
            return cachedEntry.buf;
        }

        const browser = await this._getVoucherBrowser();
        let page = null;
        let usingWarmPage = false;
        if (globalThis.__magaieesVoucherWarmPage && !globalThis.__magaieesVoucherWarmPage.isClosed() && !globalThis.__magaieesVoucherWarmPageBusy) {
            page = globalThis.__magaieesVoucherWarmPage;
            globalThis.__magaieesVoucherWarmPageBusy = true;
            usingWarmPage = true;
        } else {
            page = await browser.newPage();
            await page.setViewport({ width: 1080, height: 1650, deviceScaleFactor: 1.0 });
        }
        try {
            await page.setContent(html, { waitUntil: 'domcontentloaded', timeout: 6000 });
            if (stampImage || companyLogo) {
                await page.evaluate(async () => {
                    const imgs = Array.from(document.querySelectorAll('img'));
                    await Promise.all(imgs.map(img => img.complete ? Promise.resolve() : new Promise(r => { img.onload = r; img.onerror = r; setTimeout(r, 1500); })));

                    // 1. Auto-crop any uniform margins around company logo so it fills 100% of its square box
                    const logoImg = document.querySelector('.company-logo-img');
                    if (logoImg && logoImg.naturalWidth > 0 && logoImg.naturalHeight > 0) {
                        try {
                            const lw = logoImg.naturalWidth, lh = logoImg.naturalHeight;
                            const lc = document.createElement('canvas');
                            lc.width = lw; lc.height = lh;
                            const lctx = lc.getContext('2d');
                            lctx.drawImage(logoImg, 0, 0, lw, lh);
                            const ld = lctx.getImageData(0, 0, lw, lh).data;
                            const cr = ld[0], cg = ld[1], cb = ld[2], ca = ld[3];
                            let lMinX = lw, lMinY = lh, lMaxX = -1, lMaxY = -1;
                            for (let y = 0; y < lh; y++) {
                                for (let x = 0; x < lw; x++) {
                                    const idx = (y * lw + x) * 4;
                                    const a = ld[idx + 3];
                                    const diff = Math.abs(ld[idx] - cr) + Math.abs(ld[idx + 1] - cg) + Math.abs(ld[idx + 2] - cb) + Math.abs(a - ca);
                                    if (a > 25 && (ca < 25 || diff > 36)) {
                                        if (x < lMinX) lMinX = x;
                                        if (x > lMaxX) lMaxX = x;
                                        if (y < lMinY) lMinY = y;
                                        if (y > lMaxY) lMaxY = y;
                                    }
                                }
                            }
                            if (lMaxX > lMinX + 10 && lMaxY > lMinY + 10) {
                                const cw = lMaxX - lMinX + 1, ch = lMaxY - lMinY + 1;
                                const outL = document.createElement('canvas');
                                outL.width = cw; outL.height = ch;
                                outL.getContext('2d').drawImage(lc, lMinX, lMinY, cw, ch, 0, 0, cw, ch);
                                logoImg.src = outL.toDataURL('image/png');
                                if (logoImg.decode) await logoImg.decode().catch(() => {});
                            }
                        } catch (_) {}
                    }

                    // 2. AI Document Ink & Stamp Cleaner: adaptive background removal, despeckle, dark stroke sharpening, and tight auto-crop
                    const sigImg = document.querySelector('.seal-custom-img');
                    if (sigImg && sigImg.naturalWidth > 0 && sigImg.naturalHeight > 0) {
                        try {
                            const w = sigImg.naturalWidth;
                            const h = sigImg.naturalHeight;
                            const c = document.createElement('canvas');
                            c.width = w;
                            c.height = h;
                            const ctx = c.getContext('2d');
                            ctx.drawImage(sigImg, 0, 0, w, h);
                            const imgData = ctx.getImageData(0, 0, w, h);
                            const d = imgData.data;

                            // Collect luminance samples to detect paper/background brightness adaptively
                            const lums = [];
                            const borderLums = [];
                            for (let y = 0; y < h; y += 2) {
                                for (let x = 0; x < w; x += 2) {
                                    const idx = (y * w + x) * 4;
                                    if (d[idx + 3] < 30) continue;
                                    const lum = 0.299 * d[idx] + 0.587 * d[idx + 1] + 0.114 * d[idx + 2];
                                    lums.push(lum);
                                    if (x < w * 0.08 || x > w * 0.92 || y < h * 0.08 || y > h * 0.92) {
                                        borderLums.push(lum);
                                    }
                                }
                            }
                            lums.sort((a, b) => a - b);
                            borderLums.sort((a, b) => a - b);
                            const borderMed = borderLums.length ? borderLums[Math.floor(borderLums.length * 0.5)] : 240;
                            const invertDarkBg = borderMed < 95 && lums.length > 50;

                            if (invertDarkBg) {
                                for (let i = 0; i < d.length; i += 4) {
                                    if (d[i + 3] >= 30) {
                                        d[i] = 255 - d[i];
                                        d[i + 1] = 255 - d[i + 1];
                                        d[i + 2] = 255 - d[i + 2];
                                    }
                                }
                            }

                            const p75 = lums.length ? (invertDarkBg ? (255 - lums[Math.floor(lums.length * 0.25)]) : lums[Math.floor(lums.length * 0.75)]) : 235;
                            const inkCutoff = Math.min(220, Math.max(135, p75 * 0.85));

                            for (let i = 0; i < d.length; i += 4) {
                                const r = d[i], g = d[i + 1], b = d[i + 2], a = d[i + 3];
                                if (a < 25) {
                                    d[i + 3] = 0;
                                    continue;
                                }
                                const lum = 0.299 * r + 0.587 * g + 0.114 * b;
                                const maxCh = Math.max(r, g, b);
                                const minCh = Math.min(r, g, b);
                                const chroma = maxCh - minCh;

                                if (lum >= inkCutoff && chroma < 38) {
                                    d[i + 3] = 0;
                                } else {
                                    const effCutoff = chroma >= 38 ? Math.min(235, inkCutoff + 22) : inkCutoff;
                                    const rawStrength = Math.max(0, (effCutoff - lum + chroma * 0.45) / Math.max(35, effCutoff * 0.52));
                                    if (rawStrength < 0.16) {
                                        d[i + 3] = 0;
                                    } else {
                                        const cleanAlpha = Math.min(255, Math.round(Math.pow(Math.min(1, rawStrength), 0.55) * 255 * 1.45));
                                        d[i + 3] = Math.round((a / 255) * cleanAlpha);
                                        // Make stamp/signature crisp dark ink (pure deep black/navy, or rich dark blue/red if colored)
                                        if (chroma < 42) {
                                            d[i] = 8;
                                            d[i + 1] = 12;
                                            d[i + 2] = 22;
                                        } else {
                                            d[i] = Math.round(r * 0.38);
                                            d[i + 1] = Math.round(g * 0.38);
                                            d[i + 2] = Math.round(b * 0.46);
                                        }
                                    }
                                }
                            }

                            // Despeckle isolated 1px background noise so only clean strokes remain
                            const alphaCopy = new Uint8Array(w * h);
                            for (let p = 0; p < w * h; p++) alphaCopy[p] = d[p * 4 + 3];
                            for (let y = 1; y < h - 1; y++) {
                                for (let x = 1; x < w - 1; x++) {
                                    const p = y * w + x;
                                    if (alphaCopy[p] === 0) continue;
                                    let nCount = 0;
                                    for (let dy = -1; dy <= 1; dy++) {
                                        for (let dx = -1; dx <= 1; dx++) {
                                            if ((dx !== 0 || dy !== 0) && alphaCopy[(y + dy) * w + (x + dx)] > 50) nCount++;
                                        }
                                    }
                                    if (nCount < 2) d[p * 4 + 3] = 0;
                                }
                            }
                            ctx.putImageData(imgData, 0, 0);

                            let minX = w, minY = h, maxX = -1, maxY = -1;
                            for (let y = 0; y < h; y++) {
                                for (let x = 0; x < w; x++) {
                                    const alpha = d[(y * w + x) * 4 + 3];
                                    if (alpha > 45) {
                                        if (x < minX) minX = x;
                                        if (x > maxX) maxX = x;
                                        if (y < minY) minY = y;
                                        if (y > maxY) maxY = y;
                                    }
                                }
                            }
                            if (maxX >= minX && maxY >= minY) {
                                const pad = 6;
                                const cx = Math.max(0, minX - pad);
                                const cy = Math.max(0, minY - pad);
                                const cw = Math.min(w - cx, (maxX - minX + 1) + pad * 2);
                                const ch = Math.min(h - cy, (maxY - minY + 1) + pad * 2);
                                const cropC = document.createElement('canvas');
                                cropC.width = cw;
                                cropC.height = ch;
                                const cropCtx = cropC.getContext('2d');
                                // Draw twice with a 0.5px offset for bolder, cleaner stroke density
                                cropCtx.drawImage(c, cx, cy, cw, ch, 0, 0, cw, ch);
                                cropCtx.globalAlpha = 0.45;
                                cropCtx.drawImage(c, cx, cy, cw, ch, 0.5, 0, cw, ch);
                                cropCtx.globalAlpha = 1.0;
                                sigImg.src = cropC.toDataURL('image/png');
                                if (sigImg.decode) await sigImg.decode().catch(() => {});
                            }
                        } catch (_) {}
                    }
                });
            }
            const cardEl = await page.$('#voucher-card');
            const shotOpts = { type: 'jpeg', quality: 82 };
            const buf = Buffer.from(await (cardEl ? cardEl.screenshot(shotOpts) : page.screenshot(shotOpts)));
            if (globalThis.__voucherImgCache.size > 30) {
                const oldestK = globalThis.__voucherImgCache.keys().next().value;
                globalThis.__voucherImgCache.delete(oldestK);
            }
            globalThis.__voucherImgCache.set(cacheKey, { ts: Date.now(), buf });
            return buf;
        } finally {
            if (usingWarmPage) {
                globalThis.__magaieesVoucherWarmPageBusy = false;
            } else {
                await page.close().catch(() => {});
            }
        }
    }

    _getRoyalFontFaceCss() {
        if (globalThis.__magaieesRoyalFontCss !== undefined) return globalThis.__magaieesRoyalFontCss;
        try {
            const fd = path.join(__dirname, 'css', 'fonts');
            const rd = (f) => { const p = path.join(fd, f); return fs.existsSync(p) ? fs.readFileSync(p).toString('base64') : ''; };
            const ar8 = rd('almarai-arabic-800-7.woff2'), lt8 = rd('almarai-latin-800-8.woff2'), tj9 = rd('tajawal-arabic-900-40.woff2');
            let css = '';
            if (ar8) css += `@font-face{font-family:'RoyalAr';font-weight:400 900;src:url(data:font/woff2;base64,${ar8}) format('woff2');}`;
            if (lt8) css += `@font-face{font-family:'RoyalLt';font-weight:400 900;src:url(data:font/woff2;base64,${lt8}) format('woff2');}`;
            if (tj9) css += `@font-face{font-family:'Tajawal';font-weight:700 900;src:url(data:font/woff2;base64,${tj9}) format('woff2');}`;
            globalThis.__magaieesRoyalFontCss = css;
        } catch (_) { globalThis.__magaieesRoyalFontCss = ''; }
        return globalThis.__magaieesRoyalFontCss;
    }

    async _renderInboundBatchRoyalCard(info = {}) {
        const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        const n = Math.max(1, parseInt(String(info.tenantId || '1').replace(/\D/g, ''), 10) || 1);
        const isSajanaExclusive = (n === 1 || n === 12 || /السجانة|سجانة/.test(String(info.orgTitle || '')));
        const rawGolden = ((n * 137.508) % 308) + 20;
        const h1 = Math.round(rawGolden);
        const h2 = (h1 + 42) % 360;
        const bodyDark = false; // Always pure crisp high-contrast panels & pitch-black ink so cards are NEVER faint!
        const hasStripe = !isSajanaExclusive && (n % 3 === 0);
        const doubleBdr = !isSajanaExclusive && (n % 4 === 1);
        const cardBg = isSajanaExclusive ? '#fffaf5' : `hsl(${h1},42%,96%)`;
        const hdrBg = isSajanaExclusive ? 'linear-gradient(135deg,#4c0519,#2b0410)' : `linear-gradient(135deg,hsl(${h1},82%,20%),hsl(${h1},88%,11%))`;
        const bdr = isSajanaExclusive ? '#9f1239' : `hsl(${h1},80%,26%)`;
        const gold = '#fde047';
        const ink = '#000000';
        const muted = '#1e293b';
        const panelBg = '#ffffff';
        const panelBdr = isSajanaExclusive ? '#fda4af' : `hsl(${h1},38%,76%)`;
        const orgBoxBg = isSajanaExclusive ? 'linear-gradient(135deg,#ffe4e6,#fecdd3)' : `linear-gradient(135deg,hsl(${h1},70%,93%),hsl(${h1},60%,86%))`;
        const orgTxt = isSajanaExclusive ? '#881337' : `hsl(${h1},88%,20%)`;
        const radius = isSajanaExclusive ? '20px' : ([14, 18, 22, 26, 12, 24][n % 6] + 'px');
        if (globalThis.__magaieesLogoDataUri === undefined) {
            try { const lp = path.join(__dirname, 'assets', 'logo.png'); globalThis.__magaieesLogoDataUri = fs.existsSync(lp) ? ('data:image/png;base64,' + fs.readFileSync(lp).toString('base64')) : ''; } catch (_) { globalThis.__magaieesLogoDataUri = ''; }
        }
        const logoTag = globalThis.__magaieesLogoDataUri ? `<img src="${globalThis.__magaieesLogoDataUri}" style="width:54px;height:54px;object-fit:contain;filter:drop-shadow(0 3px 8px rgba(0,0,0,0.5));" />` : '';
        const isOutboundCard = Boolean(info.isOutbound);
        const pendingCnt = Number(info.pendingCount || 0);
        const postedCnt = Number(info.postedCount || 0);
        const isPendingOnlyCard = (pendingCnt > 0 && postedCnt === 0);
        const okBg = isPendingOnlyCard ? '#eff6ff' : (bodyDark ? 'rgba(16,185,129,0.13)' : '#f0fdf4');
        const okBdr = isPendingOnlyCard ? '#93c5fd' : (bodyDark ? 'rgba(52,211,153,0.5)' : '#86efac');
        const okTitle = isPendingOnlyCard ? '#1e3a8a' : (bodyDark ? '#6ee7b7' : '#065f46');
        const okAmt = isOutboundCard ? '#b91c1c' : (isPendingOnlyCard ? '#1d4ed8' : (bodyDark ? '#34d399' : '#047857'));
        const vRows = (info.validAll || []).slice(0, 12).map((it, i) => `<div style="display:flex;justify-content:space-between;padding:4px 4px;border-bottom:1px dashed ${okBdr};font-size:14.5px;"><span>${i + 1}. عملية <b>${esc(it.transfer_no || '—')}</b> ${it.voucher_no && it.posted !== false ? '(سند #' + esc(it.voucher_no) + ')' : '(بانتظار الاعتماد)'}</span><b style="color:${okAmt};">${Number(it.amount || 0).toLocaleString()} ج.س</b></div>`).join('');
        const validTotalSum = (info.validAll || []).reduce((s, it) => s + (Number(it.amount) || 0), 0);
        const totalSumRow = ((info.validAll || []).length >= 1 && validTotalSum > 0) ? `<div style="display:flex;justify-content:space-between;padding:7px 6px 3px;margin-top:4px;border-top:1.6px solid ${okBdr};font-size:15.5px;font-weight:900;color:${okTitle};"><span>💰 إجمالي الإشعارات (${(info.validAll || []).length}):</span><b style="color:${okAmt};" dir="ltr">${Math.round(validTotalSum).toLocaleString()} ج.س</b></div>` : '';
        const moreCnt = Math.max(0, (info.validAll || []).length - 12);
        const crpCnt = (info.invalid || []).length;
        const pureDupCnt = (info.duplicates || []).length;
        const pureDupSum = Number(info.duplicateSum || (info.duplicates || []).reduce((s, it) => s + (Number(it.amount) || 0), 0));
        const failCnt = (info.failedList || []).length;
        const prevVal = info.hasBal ? (isOutboundCard ? (info.newBalVal - info.postedSum) : (info.newBalVal + info.postedSum)) : 0;
        const isDebt = info.newBalVal > 0.01;
        const balColor = isDebt ? '#b91c1c' : '#047857';
        const usdStr = Math.abs(info.newBalUsd || 0) > 0.01 ? `$${Math.abs(info.newBalUsd).toLocaleString('en-US', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} USD` : '';
        const cardSubtitle = isOutboundCard
            ? (isPendingOnlyCard ? 'إشعار تحويل صادر (خصم) — بانتظار الاعتماد' : 'إيصال قيد تحويل صادر (خصم معتمد)')
            : (isPendingOnlyCard ? 'ملخص استلام وفحص إشعارات مصرفية (قيد الاعتماد)' : 'إيصال تسوية واعتماد إشعارات مصرفية');
        const validHeaderLabel = isOutboundCard
            ? (isPendingOnlyCard ? `📤 إشعارات صادرة بانتظار الاعتماد (${(info.validAll || []).length}):` : `📤 إشعارات صادرة معتمدة / مخصومة (${(info.validAll || []).length}):`)
            : (isPendingOnlyCard ? `⏳ إشعارات سليمة بانتظار موافقة الإدارة (${(info.validAll || []).length}):` : `✅ الإشعارات المعتمدة (${(info.validAll || []).length}):`);
        const fontCss = this._getRoyalFontFaceCss();
        const html = `<!DOCTYPE html><html dir="rtl" lang="ar"><head><meta charset="UTF-8"><style>${fontCss}*{box-sizing:border-box;font-family:'RoyalAr','RoyalLt','Tajawal','Cairo','Segoe UI',Tahoma,sans-serif;font-weight:800;-webkit-font-smoothing:antialiased}body{margin:0;padding:8px;background:transparent;width:456px}</style></head><body><div id="rcard" style="background:${cardBg};color:${ink};border:${doubleBdr ? '3.5px double ' : '2.8px solid '}${bdr};border-radius:${radius};overflow:hidden;display:flex;min-height:775px;box-shadow:0 14px 34px rgba(0,0,0,0.35);">${hasStripe ? `<div style="width:10px;background:linear-gradient(180deg,${bdr},${gold});flex-shrink:0;"></div>` : ''}<div style="width:100%;display:flex;flex-direction:column;justify-content:space-between;"><div style="background:${hdrBg};padding:16px 16px;display:flex;align-items:center;justify-content:space-between;border-bottom:2.2px solid ${bdr};"><div style="display:flex;align-items:center;gap:10px;">${logoTag}<div><div style="font-size:23px;font-weight:900;color:${gold};line-height:1.1;">السيطرة</div><div style="font-size:13.8px;font-weight:800;color:#e2e8f0;margin-top:3px;">منظومة السيطرة المحاسبية</div></div></div><div style="text-align:left;"><span style="background:rgba(250,204,21,0.16);border:1px solid ${gold};color:${gold};font-size:12.8px;font-weight:900;padding:3px 10px;border-radius:999px;">${info.voucherNo && !isPendingOnlyCard ? 'سند #' + esc(info.voucherNo) : (isPendingOnlyCard ? 'قيد المراجعة' : 'بيان تسوية')}</span><div style="font-size:16.5px;font-weight:900;color:#ffffff;margin-top:6px;font-family:'Tajawal',Consolas,monospace;letter-spacing:0.3px;" dir="ltr">${esc(info.nowStr)}</div></div></div><div style="padding:18px 16px;display:flex;flex-direction:column;gap:14px;flex:1;justify-content:space-between;"><div style="display:flex;flex-direction:column;gap:13px;"><div style="background:${orgBoxBg};border:1.8px solid ${bdr};border-radius:14px;padding:12px 14px;text-align:center;"><div style="font-size:24px;font-weight:900;color:${orgTxt};line-height:1.2;">${esc(info.orgTitle)}</div><div style="font-size:13.5px;font-weight:800;color:${muted};margin-top:4px;">${cardSubtitle}</div></div><div style="background:${panelBg};border:1.5px solid ${panelBdr};border-radius:13px;padding:12px 14px;display:flex;flex-direction:column;gap:7px;font-size:16px;font-weight:800;"><div style="display:flex;justify-content:space-between;"><span style="color:${muted};">👤 صاحب الحساب:</span><b style="font-size:17.5px;color:${ink};">${esc(info.custTitle)}</b></div><div style="display:flex;justify-content:space-between;"><span style="color:${muted};">🏦 ${isOutboundCard ? 'البنك الدافع:' : 'البنك المستلم:'}</span><b style="color:${ink};">${esc(info.bankName)}</b></div></div>${(info.validAll || []).length > 0 ? `<div style="background:${okBg};border:1.6px solid ${okBdr};border-radius:13px;padding:12px 13px;"><div style="font-size:15.5px;font-weight:900;color:${okTitle};margin-bottom:7px;">${validHeaderLabel}</div>${vRows}${moreCnt > 0 ? `<div style="font-size:13.5px;color:${muted};padding:5px 4px;">+ (${moreCnt}) إشعارات إضافية ضمن الإجمالي</div>` : ''}${totalSumRow}</div>` : ''}${crpCnt > 0 ? `<div style="background:#fffbeb;border:1.6px solid #f59e0b;border-radius:12px;padding:10px 12px;font-size:14.2px;font-weight:900;color:#92400e;">✂️ يوجد (${crpCnt}) إشعار مقطوع أو غير واضح — يرجى إعادة إرساله كاملاً لاعتماده.</div>` : ''}${pureDupCnt > 0 ? `<div style="background:#fef2f2;border:1.5px solid #ef4444;border-radius:12px;padding:9px 12px;font-size:14px;font-weight:800;color:#991b1b;">🔁 يوجد (${pureDupCnt}) إشعار مكرر${pureDupSum > 0 ? ' بمجموع ' + Math.round(pureDupSum).toLocaleString() + ' ج.س' : ''} (موقوف).</div>` : ''}${failCnt > 0 ? `<div style="background:#fef2f2;border:1.5px solid #dc2626;border-radius:12px;padding:9px 12px;font-size:14px;font-weight:800;color:#991b1b;">🚫 تم رفض (${failCnt}) إشعار لعملية فاشلة من البنك.</div>` : ''}${pendingCnt > 0 ? `<div style="background:#eff6ff;border:1.6px solid #3b82f6;border-radius:12px;padding:10px 12px;font-size:13.8px;font-weight:900;color:#1e3a8a;text-align:center;">🙏 نرجو التكرم بانتظار موافقة واعتماد الإدارة المالية، وسيصلكم إشعار تلقائي فور الترحيل متضمناً رصيدكم المحدّث.</div>` : ''}</div><div style="display:flex;flex-direction:column;gap:12px;">${info.hasBal ? `<div style="background:${panelBg};border:1.6px solid ${panelBdr};border-radius:14px;padding:12px 13px;display:flex;flex-direction:column;gap:8px;"><div style="display:flex;justify-content:space-between;font-size:15.5px;font-weight:800;"><span style="color:${muted};">▫️ الرصيد السابق:</span><b>${Math.round(Math.abs(prevVal)).toLocaleString()} ج.س</b></div><div style="display:flex;justify-content:space-between;font-size:16px;font-weight:900;color:${okAmt};"><span>${isOutboundCard ? '➕ إجمالي المخصوم المعتمد:' : '➖ إجمالي المضاف المعتمد:'}</span><b>${Math.round(info.postedSum).toLocaleString()} ج.س</b></div><div style="background:#ffffff;border:2.3px solid ${balColor};border-radius:12px;padding:11px 13px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 3px 10px rgba(0,0,0,0.1);"><span style="font-size:15.5px;font-weight:900;color:#1e293b;">${isDebt ? '🔴 الرصيد الحالي (عليه):' : '🟢 الرصيد الحالي (له):'}</span><div style="text-align:left;" dir="ltr"><div style="font-size:20px;font-weight:900;color:${balColor};line-height:1.1;">${Math.round(Math.abs(info.newBalVal)).toLocaleString()} ج.س</div>${usdStr ? `<div style="font-size:13px;font-weight:900;color:#475569;">${esc(usdStr)}</div>` : ''}</div></div></div>` : ''}<div style="border-top:1.5px dashed ${panelBdr};padding-top:10px;text-align:center;display:flex;flex-direction:column;gap:4px;"><div style="font-size:13.5px;font-weight:900;color:#1e293b;">📌 الخدمة الذاتية: ر (الرصيد) | ك (كشف الحساب) | ي (اليومية)</div><div style="font-size:13.5px;font-weight:900;color:#0369a1;font-family:Consolas,monospace;" dir="ltr">https://elsajana.com</div></div></div></div></div></div></body></html>`;
        const browser = await this._getVoucherBrowser();
        const page = await browser.newPage();
        try {
            await page.setViewport({ width: 456, height: 1180, deviceScaleFactor: 2 });
            await page.setContent(html, { waitUntil: 'domcontentloaded', timeout: 5000 });
            await page.evaluate(() => document.fonts ? document.fonts.ready : null).catch(() => {});
            const el = await page.$('#rcard');
            return Buffer.from(await (el ? el.screenshot({ type: 'png', omitBackground: true }) : page.screenshot({ type: 'png' })));
        } finally {
            await page.close().catch(() => {});
        }
    }

    async _renderRoyalStatementCard(v = {}) {
        const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        const n = Math.max(1, Number(v.tenant_id || this.tenantId || 1));
        const isSajana = (n === 1 || n === 12 || /السجانة|سجانة/.test(String(v.company_name || '')));
        const h1 = 20 + Math.round(((n * 137.50776405) % 1) * 308);
        const bodyDark = false; // Always pure white crisp panels + pitch-black ink for razor-sharp contrast!
        const cardBg = isSajana ? '#fffaf5' : `hsl(${h1},42%,96%)`;
        const hdrBg = isSajana ? 'linear-gradient(135deg,#4c0519,#2b0410)' : `linear-gradient(135deg,hsl(${h1},82%,20%),hsl(${h1},88%,11%))`;
        const bdr = isSajana ? '#9f1239' : `hsl(${h1},80%,26%)`;
        const gold = '#fde047', ink = '#000000', muted = '#1e293b';
        const panelBg = '#ffffff', panelBdr = isSajana ? '#fda4af' : `hsl(${h1},38%,76%)`;
        const orgBoxBg = isSajana ? 'linear-gradient(135deg,#ffe4e6,#fecdd3)' : `linear-gradient(135deg,hsl(${h1},70%,93%),hsl(${h1},60%,86%))`;
        const orgTxt = isSajana ? '#881337' : `hsl(${h1},88%,20%)`;
        if (globalThis.__magaieesLogoDataUri === undefined) { try { const lp = path.join(__dirname, 'assets', 'logo.png'); globalThis.__magaieesLogoDataUri = fs.existsSync(lp) ? ('data:image/png;base64,' + fs.readFileSync(lp).toString('base64')) : ''; } catch (_) { globalThis.__magaieesLogoDataUri = ''; } }
        const logoTag = globalThis.__magaieesLogoDataUri ? `<img src="${globalThis.__magaieesLogoDataUri}" style="width:54px;height:54px;object-fit:contain;filter:drop-shadow(0 3px 8px rgba(0,0,0,0.5));" />` : '';
        const rows = Array.isArray(v.statement_rows) ? v.statement_rows : [];
        const isDebt = (v.status_type || '') === 'debit', isCred = (v.status_type || '') === 'credit';
        const balColor = isDebt ? '#b91c1c' : (isCred ? '#047857' : '#0369a1');
        const fmt = (x) => Math.round(Math.abs(Number(x || 0))).toLocaleString('en-US');
        const bfVal = Number(v.card_opening_local || 0), bfUsd = Math.abs(Number(v.card_opening_usd || 0)).toFixed(1);
        const bfRow = v.card_has_bf ? `<tr style="background:#fffbeb;font-weight:900;border-bottom:1.5px solid ${panelBdr};"><td style="padding:7px 5px;font-size:11.5px;">افتتاحي</td><td style="padding:7px 6px;font-size:12.8px;">رصيد سابق مرحّل</td><td style="padding:7px 4px;color:#b91c1c;" dir="ltr">${bfVal > 0 ? fmt(bfVal) : '—'}</td><td style="padding:7px 4px;color:#047857;" dir="ltr">${bfVal < 0 ? fmt(bfVal) : '—'}</td><td style="padding:7px 5px;font-weight:900;color:${bfVal >= 0 ? '#991b1b' : '#065f46'};" dir="ltr"><div>${fmt(bfVal)}</div><div style="font-size:10.5px;color:#475569;">$${bfUsd}</div></td></tr>` : '';
        const trHtml = rows.length ? rows.map((r, i) => {
            const refBadge = (r.ref && r.ref !== '-') ? `<span style="background:#f1f5f9;border:1px solid #cbd5e1;border-radius:5px;padding:1px 5px;font-size:10.5px;color:#0f172a;margin-left:4px;" dir="ltr">#${esc(r.ref)}</span>` : '';
            const typeLbl = r.type_label ? `<span style="color:${orgTxt};font-size:11.5px;">[${esc(r.type_label)}]</span> ` : '';
            const extraHtml = r.extra_info ? `<div style="margin-top:3px;padding:3px 6px;background:#f8fafc;border-right:2.5px solid ${bdr};border-radius:4px;font-size:11.2px;color:#1e293b;line-height:1.35;">📌 ${esc(r.extra_info)}</div>` : '';
            const dUsd = Number(r.debit_usd) > 0.04 ? `<div style="font-size:10.2px;color:#64748b;">$${Number(r.debit_usd).toFixed(1)}</div>` : '';
            const cUsd = Number(r.credit_usd) > 0.04 ? `<div style="font-size:10.2px;color:#64748b;">$${Number(r.credit_usd).toFixed(1)}</div>` : '';
            const rUsd = Math.abs(Number(r.running_usd || 0)) > 0.04 ? `<div style="font-size:10.4px;color:#475569;">$${Math.abs(Number(r.running_usd)).toFixed(1)}</div>` : '';
            return `<tr style="background:${i % 2 === 1 ? '#fdf8f6' : '#ffffff'};border-top:1.2px solid ${panelBdr};vertical-align:top;"><td style="padding:7px 4px;font-size:11.2px;white-space:nowrap;font-family:'RoyalLt',Consolas,monospace;" dir="ltr"><div style="font-weight:900;color:#000;">${i + 1}. ${esc(String(r.date || '').slice(0, 10))}</div></td><td style="padding:7px 6px;font-size:12.4px;font-weight:900;line-height:1.3;color:#000;"><div>${refBadge}${typeLbl}${esc(r.statement || 'حركة مالية')}</div>${extraHtml}</td><td style="padding:7px 4px;font-size:12.4px;font-weight:900;color:#b91c1c;white-space:nowrap;" dir="ltr">${Number(r.debit) > 0 ? `<div>${fmt(r.debit)}</div>${dUsd}` : '—'}</td><td style="padding:7px 4px;font-size:12.4px;font-weight:900;color:#047857;white-space:nowrap;" dir="ltr">${Number(r.credit) > 0 ? `<div>${fmt(r.credit)}</div>${cUsd}` : '—'}</td><td style="padding:7px 5px;font-size:12.6px;font-weight:900;color:${Number(r.running) > 0 ? '#991b1b' : '#065f46'};white-space:nowrap;" dir="ltr"><div>${fmt(r.running)}</div>${rUsd}</td></tr>`;
        }).join('') : `<tr><td colspan="5" style="padding:14px;text-align:center;color:${muted};font-weight:800;">لا توجد حركات مسجلة ضمن هذا النطاق</td></tr>`;
        const fontCss = this._getRoyalFontFaceCss();
        const html = `<!DOCTYPE html><html dir="rtl" lang="ar"><head><meta charset="UTF-8"><style>${fontCss}*{box-sizing:border-box;font-family:'RoyalAr','RoyalLt','Tajawal','Cairo','Segoe UI',Tahoma,sans-serif;font-weight:800;-webkit-font-smoothing:antialiased}body{margin:0;padding:8px;background:transparent;width:516px}table{width:100%;border-collapse:collapse}</style></head><body><div id="scard" style="background:${cardBg};color:${ink};border:2.8px solid ${bdr};border-radius:20px;overflow:hidden;min-height:850px;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 14px 36px rgba(0,0,0,0.35);"><div style="background:${hdrBg};padding:15px 16px;display:flex;align-items:center;justify-content:space-between;border-bottom:2.2px solid ${bdr};"><div style="display:flex;align-items:center;gap:10px;">${logoTag}<div><div style="font-size:23px;font-weight:900;color:${gold};line-height:1.1;">السيطرة</div><div style="font-size:13.8px;font-weight:800;color:#e2e8f0;margin-top:2px;">منظومة السيطرة المحاسبية</div></div></div><div style="text-align:left;"><span style="background:rgba(250,204,21,0.18);border:1px solid ${gold};color:${gold};font-size:12.6px;font-weight:900;padding:3px 10px;border-radius:999px;">📊 كشف حساب تفصيلي</span><div style="font-size:16.5px;font-weight:900;color:#ffffff;margin-top:6px;font-family:'Tajawal',Consolas,monospace;letter-spacing:0.3px;" dir="ltr">${esc(v.issue_date || '')} ${esc(String(v.issue_time || '').slice(0, 5))}</div></div></div><div style="padding:16px 15px;display:flex;flex-direction:column;gap:12px;flex:1;justify-content:space-between;"><div style="display:flex;flex-direction:column;gap:11px;"><div style="background:${orgBoxBg};border:1.8px solid ${bdr};border-radius:14px;padding:10px 14px;text-align:center;"><div style="font-size:23px;font-weight:900;color:${orgTxt};line-height:1.2;">${esc(v.company_name || 'شركة السجانة التجارية')}</div><div style="font-size:12.8px;font-weight:800;color:${muted};margin-top:3px;">${esc(v.scope_label || 'كشف الحساب التفصيلي')} • الصرف: 1$ = ${esc(v.exchange_rate_formatted || '')} ${esc(v.currency_label_ar || 'ج.س')}</div></div><div style="background:${panelBg};border:1.5px solid ${panelBdr};border-radius:12px;padding:10px 12px;display:flex;justify-content:space-between;align-items:center;"><div style="font-size:15px;font-weight:900;"><span style="color:${muted};">👤 ${esc(v.role_title || 'العميل')}:</span> <span style="font-size:17px;color:${ink};">${esc(v.entity_name || '')}</span></div><span style="background:${isDebt ? '#fee2e2' : (isCred ? '#dcfce7' : '#e0f2fe')};border:1.4px solid ${balColor};color:${balColor};font-size:12.5px;font-weight:900;padding:3px 10px;border-radius:999px;">${esc(v.status_label_ar || 'معتمد')} • ${Number(v.total_movements_in_scope ?? v.movements_count ?? 0)} حركة</span></div><div style="background:${panelBg};border:1.5px solid ${panelBdr};border-radius:13px;overflow:hidden;"><table><thead><tr style="background:${hdrBg};color:#ffffff;font-size:12.2px;font-weight:900;"><th style="padding:8px 5px;text-align:right;">التاريخ</th><th style="padding:8px 6px;text-align:right;">البيان</th><th style="padding:8px 4px;text-align:left;">مدين</th><th style="padding:8px 4px;text-align:left;">دائن</th><th style="padding:8px 5px;text-align:left;">الرصيد</th></tr></thead><tbody>${bfRow}${trHtml}</tbody></table></div></div><div style="display:flex;flex-direction:column;gap:10px;"><div style="background:${panelBg};border:1.6px solid ${panelBdr};border-radius:14px;padding:11px 12px;display:flex;flex-direction:column;gap:8px;"><div style="display:flex;flex-direction:column;gap:6px;font-size:13.8px;font-weight:900;"><div style="background:${bodyDark ? 'rgba(239,68,68,0.12)' : '#fef2f2'};border:1px solid #fca5a5;border-radius:9px;padding:7px 10px;display:flex;justify-content:space-between;"><span style="color:#991b1b;">🔴 إجمالي المدين:</span><b style="color:#b91c1c;" dir="ltr">${esc(v.total_debit_local_fmt || '0')} ${esc(v.currency_label_ar || 'ج.س')} ($${esc(v.total_debit_usd_fmt || '0')})</b></div><div style="background:${bodyDark ? 'rgba(16,185,129,0.12)' : '#f0fdf4'};border:1px solid #86efac;border-radius:9px;padding:7px 10px;display:flex;justify-content:space-between;"><span style="color:#065f46;">🟢 إجمالي الدائن:</span><b style="color:#047857;" dir="ltr">${esc(v.total_credit_local_fmt || '0')} ${esc(v.currency_label_ar || 'ج.س')} ($${esc(v.total_credit_usd_fmt || '0')})</b></div></div><div style="background:#ffffff;border:2.3px solid ${balColor};border-radius:11px;padding:10px 13px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 3px 10px rgba(0,0,0,0.1);"><span style="font-size:15.5px;font-weight:900;color:#1e293b;">${isDebt ? '🔴 الرصيد الختامي (عليه):' : (isCred ? '🟢 الرصيد الختامي (له):' : '✅ الرصيد الختامي:')}</span><div style="text-align:left;" dir="ltr"><div style="font-size:20.5px;font-weight:900;color:${balColor};line-height:1.1;">${esc(v.net_balance_local_fmt || '0')} ${esc(v.currency_label_ar || 'ج.س')}</div><div style="font-size:13px;font-weight:900;color:#475569;">$${esc(v.net_balance_usd_fmt || '0.0')} USD</div></div></div><div style="font-size:12.5px;font-weight:800;color:${muted};text-align:center;">✍️ ${esc(v.tafqeet_ar || '')}</div></div><div style="border-top:1.5px dashed ${panelBdr};padding-top:9px;text-align:center;display:flex;flex-direction:column;gap:3px;"><div style="font-size:13.2px;font-weight:900;color:${bodyDark ? gold : '#1e293b'};">📌 الخدمة الذاتية: ر (الرصيد) | ك (كشف الحساب) | ي (اليومية)</div><div style="font-size:13.2px;font-weight:900;color:${bodyDark ? '#93c5fd' : '#0369a1'};font-family:Consolas,monospace;" dir="ltr">https://elsajana.com</div></div></div></div></div></body></html>`;
        const browser = await this._getVoucherBrowser();
        const page = await browser.newPage();
        try {
            await page.setViewport({ width: 516, height: 1650, deviceScaleFactor: 2 });
            await page.setContent(html, { waitUntil: 'domcontentloaded', timeout: 5000 });
            await page.evaluate(() => document.fonts ? document.fonts.ready : null).catch(() => {});
            const el = await page.$('#scard');
            return Buffer.from(await (el ? el.screenshot({ type: 'png', omitBackground: true }) : page.screenshot({ type: 'png' })));
        } finally {
            await page.close().catch(() => {});
        }
    }

    // ═══════════════════════════════════════════════════════════
    //  PUBLIC API
    // ═══════════════════════════════════════════════════════════

    async sendMessage(phone, content, opts = {}) {
        if (!this.isConnected) throw new Error('WhatsApp not connected');
        let targetJid = String(phone || '').trim();
        if (targetJid && !targetJid.includes('@')) {
            const normDigits = normalizePhoneNumber(targetJid);
            if (normDigits) targetJid = `${normDigits}@s.whatsapp.net`;
        }
        if (typeof content === 'string') {
            content = { text: content };
        }
        const plainTxt = String(content?.text || content?.caption || '');
        const isOtp = Boolean(opts.isOtp) || /(?:otp|كود\s*التحقق|رمز\s*التحقق|رمز\s*التفعيل|كود\s*الدخول|التحقق\s*السري|verification\s*code)/i.test(plainTxt);

        // 1. Canonical JID verification via cached onWhatsApp() + reverse LID lookup (prevents 400 bad-request on WhatsApp 2026 LID accounts)
        let resolvedLidJid = '';
        const origDigits = targetJid.replace(/@.*$/, '').replace(/\D+/g, '');
        if (origDigits && this.lidToPhoneMap && this.lidToPhoneMap.size > 0) {
            const tail9 = origDigits.slice(-9);
            for (const [kLid, vPn] of this.lidToPhoneMap.entries()) {
                if (String(vPn || '').replace(/\D+/g, '').slice(-9) === tail9 && String(kLid).includes('@lid')) {
                    resolvedLidJid = String(kLid);
                    break;
                }
            }
        }
        if (targetJid.endsWith('@s.whatsapp.net') && typeof this.socket.onWhatsApp === 'function') {
            const digits = targetJid.replace(/@.*$/, '');
            const cachedJid = this.jidVerifyCache?.get(digits);
            const cachedLid = this.jidVerifyCache?.get('lid:' + digits);
            if (cachedLid && !resolvedLidJid) resolvedLidJid = cachedLid;
            if (cachedJid) {
                targetJid = cachedJid;
            } else {
                try {
                    const resArr = await Promise.race([
                        this.socket.onWhatsApp(digits),
                        new Promise(r => setTimeout(() => r(null), 2500))
                    ]);
                    if (Array.isArray(resArr) && resArr.length > 0) {
                        if (resArr[0]?.exists === false) {
                            throw new Error(`الرقم (${digits}) غير مسجل على واتساب`);
                        }
                        if (resArr[0]?.lid && String(resArr[0].lid).includes('@lid')) {
                            resolvedLidJid = String(resArr[0].lid);
                            this.jidVerifyCache?.set('lid:' + digits, resolvedLidJid, 600);
                        }
                        if (resArr[0]?.exists && resArr[0]?.jid) {
                            targetJid = resArr[0].jid;
                            this.jidVerifyCache?.set(digits, targetJid, 600);
                        }
                    }
                } catch (owErr) {
                    if (String(owErr?.message || '').includes('غير مسجل على واتساب')) throw owErr;
                }
            }
        }

        // 2. Refresh Signal E2EE PreKey session (always forced for OTP, or once per JID per socket) to eliminate "Waiting for this message"
        const needAssert = isOtp || !this.assertedJids?.has(targetJid);
        if (needAssert && typeof this.socket.assertSessions === 'function') {
            try {
                await Promise.race([
                    this.socket.assertSessions([targetJid], isOtp),
                    new Promise(r => setTimeout(r, 2500))
                ]);
                this.assertedJids?.add(targetJid);
            } catch (_) {}
        }

        // 3. Send with 15-second timeout protection + 3-layer fallback for Baileys 6.7.x "bad-request" (USync bypass / LID fallback / fresh E2EE)
        const rawFallbackJid = String(phone || '').trim();
        const trySendOnce = (jidToUse) => {
            const outMsgId = 'MGSY' + Date.now().toString(16).toUpperCase() + Math.random().toString(16).slice(2, 8).toUpperCase();
            this.processedWaMsgIds?.add(outMsgId);
            return Promise.race([
                this.socket.sendMessage(jidToUse, content, { messageId: outMsgId }),
                new Promise((_, reject) => setTimeout(() => reject(new Error('Send request timed out on WhatsApp server')), 15_000))
            ]);
        };
        let result;
        try {
            result = await trySendOnce(targetJid);
        } catch (firstErr) {
            const errStr = String(firstErr?.message || '').toLowerCase();
            // Layer A: On Baileys 6.7.x "bad-request", bypass broken USyncQuery by seeding EMPTY [] (additional companion devices) into userDevicesCache!
            // CRITICAL: NEVER seed [{ user, device: 0 }] because Baileys messages-send.js ALREADY adds primary { user } & { user: meUser }; seeding device:0 duplicates JIDs in assertSessions -> 400 bad-request!
            if (errStr.includes('bad-request') && this.userDevicesCache) {
                try {
                    const meUser = String(this.socket?.authState?.creds?.me?.id || this.phoneNumber || '').split(':')[0].split('@')[0].replace(/\D+/g, '');
                    const meLidUser = String(this.socket?.authState?.creds?.me?.lid || '').split(':')[0].split('@')[0].replace(/\D+/g, '');
                    const dstUser = String(targetJid || rawFallbackJid).split(':')[0].split('@')[0].replace(/\D+/g, '');
                    const dstLidUser = String(resolvedLidJid || '').split(':')[0].split('@')[0].replace(/\D+/g, '');
                    for (const uKey of new Set([meUser, meLidUser, dstUser, dstLidUser].filter(Boolean))) {
                        this.userDevicesCache.set(uKey, [], 300);
                    }
                } catch (_) {}
            }
            const candidates = Array.from(new Set([
                targetJid,
                ...(resolvedLidJid && resolvedLidJid !== targetJid ? [resolvedLidJid] : []),
                rawFallbackJid
            ].filter(Boolean)));
            let lastErr = firstErr;
            for (const retryJid of candidates) {
                try {
                    this.assertedJids?.delete(retryJid);
                    result = await trySendOnce(retryJid);
                    lastErr = null;
                    break;
                } catch (e2) {
                    lastErr = e2;
                }
            }
            if (lastErr) {
                logErr(this.userId, `sendMessage failed [target=${targetJid}, lid=${resolvedLidJid || 'none'}]:`, lastErr?.message || lastErr);
                const msgLower = String(lastErr?.message || '').toLowerCase();
                if (msgLower.includes('closed') || msgLower.includes('stream') || msgLower.includes('not open')) {
                    try { this._setState('DISCONNECTED'); this._scheduleReconnect(); } catch (_) {}
                }
                throw lastErr;
            }
        }
        if (result?.key?.id && result?.message) {
            try {
                this.messageCache.set(result.key.id, result.message);
                if (this.messageCache.size > 500) {
                    const oldestKey = this.messageCache.keys().next().value;
                    this.messageCache.delete(oldestKey);
                }
                // Persist last 60 text messages (including OTPs) so retry receipts succeed even after instant restart
                if (plainTxt && this.authFolder) {
                    const sentCacheFile = path.join(this.authFolder, 'sent_msg_cache.json');
                    const entries = [];
                    for (const [k, m] of this.messageCache.entries()) {
                        const t = m?.conversation || m?.extendedTextMessage?.text;
                        if (t) entries.push([k, t]);
                    }
                    fs.writeFile(sentCacheFile, JSON.stringify(entries.slice(-60)), () => {});
                }
            } catch (_) {}
        }
        return result;
    }

    async logout(skipAutoInit = false) {
        log(this.userId, 'Logout requested. Clearing session state...');
        this._isDestroying = true;
        this._isInitializing = false;
        this._clearAllTimers();
        this._setState('DISCONNECTING');

        this.qrCode = null;
        this.phoneNumber = null;
        this.reconnectAttempts = 0;

        if (this.socket) {
            try {
                this.socket.ev.removeAllListeners();
                await this.socket.logout().catch(() => {});
            } catch (e) {
                logErr(this.userId, 'socket.logout() error:', e.message);
            }
        }

        this._destroySocket();
        
        // Give OS 300ms to close open handles
        await new Promise(r => setTimeout(r, 300));
        
        this._deleteAuthFolder();

        this._isDestroying = false;
        this._isInitializing = false;
        this.lastInitTime = 0; // Reset cooldown so init can run immediately
        this._setState('IDLE');

        if (skipAutoInit) {
            return;
        }

        log(this.userId, 'Post-logout: Auto-initializing fresh session for new QR code...');
        return this.init().catch(e => logErr(this.userId, 'post-logout init error:', e.message));
    }

    async restart() {
        log(this.userId, 'Manual restart requested');
        this._clearAllTimers();
        this._destroySocket();
        this._isInitializing = false;
        this._isDestroying   = false;
        this.reconnectAttempts = 0;
        this.lastInitTime = 0;
        this.qrCode = null;
        this._setState('IDLE');

        // Small delay then re-init
        await new Promise(r => setTimeout(r, 500));
        return this.init();
    }

    shutdown() {
        log(this.userId, 'Shutting down');
        this._clearAllTimers();
        this._destroySocket();
    }

    toJSON() {
        return {
            userId: this.userId,
            status: this.status,
            phoneNumber: this.phoneNumber,
            reconnectAttempts: this.reconnectAttempts,
            hasSocket: this.socket !== null,
            qrAvailable: this.qrCode !== null,
            duplicateError: this.duplicateError || null,
        };
    }
}


// ═══════════════════════════════════════════════════════════════
//  ClientManager — manages all WhatsApp clients
// ═══════════════════════════════════════════════════════════════
class ClientManager {
    constructor() {
        this.clients = new Map();
    }

    get(userId) {
        if (!this.clients.has(userId)) {
            this.clients.set(userId, new WhatsAppClient(userId));
        }
        return this.clients.get(userId);
    }

    getConnectedClient() {
        for (const [uid, client] of this.clients) {
            if (client.isConnected) return client;
        }
        return null;
    }

    findActiveClient(preferredId) {
        const targetId = String(preferredId || '').trim() || 'default-saas-admin';
        const normalizedId = targetId === 'default' ? 'default-saas-admin' : targetId;
        // Strict per-channel governance & isolation: NEVER bleed or substitute another channel
        return this.get(normalizedId);
    }

    async initClient(userId) {
        const client = this.get(userId);
        return client.init();
    }

    shutdownAll() {
        for (const [uid, client] of this.clients) {
            client.shutdown();
        }
    }

    toJSON() {
        const result = {};
        for (const [uid, client] of this.clients) {
            result[uid] = client.toJSON();
        }
        return result;
    }
}


// ═══════════════════════════════════════════════════════════════
//  AutoHealer — self-healing robot that monitors & auto-fixes
// ═══════════════════════════════════════════════════════════════
class AutoHealer {
    constructor(clientManager) {
        this.manager    = clientManager;
        this.enabled    = true;
        this.timer      = null;
        this.actionLog  = [];  // { time, action, userId, details }
        this.stats      = { checks: 0, fixes: 0, lastCheck: null, startedAt: new Date().toISOString() };
        this.knownPhones = new Map();     // userId -> last known phone digits
        this.downSince   = new Map();     // userId -> first detected down timestamp
        this.alertedDown = new Map();     // userId -> last outage alert timestamp
    }

    _log(userId, action, details = '') {
        const entry = {
            time: new Date().toISOString(),
            userId,
            action,
            details,
        };
        this.actionLog.push(entry);
        if (this.actionLog.length > HEALER_MAX_LOG) this.actionLog.shift();
        log('🤖 HEALER', `[${userId}] ${action}${details ? ' — ' + details : ''}`);
    }

    start() {
        if (this.timer) return;
        log('🤖 HEALER', '🟢 Auto-healer + Cross-Phone Watchdog started (cycle: every 1 min)');
        // Run first check after 30s, then every HEALER_INTERVAL_MS
        this._initialTimer = setTimeout(() => this._runCycle(), 30_000);
        this.timer = setInterval(() => this._runCycle(), HEALER_INTERVAL_MS);
    }

    stop() {
        if (this._initialTimer) {
            clearTimeout(this._initialTimer);
            this._initialTimer = null;
        }
        if (this.timer) {
            clearInterval(this.timer);
            this.timer = null;
            log('🤖 HEALER', '🔴 Auto-healer stopped');
        }
    }

    async _runCycle() {
        if (!this.enabled) return;
        this.stats.checks++;
        this.stats.lastCheck = new Date().toISOString();

        for (const [userId, client] of this.manager.clients) {
            try {
                await this._healClient(client);
            } catch (e) {
                logErr('🤖 HEALER', `Error healing ${userId}:`, e.message);
            }
        }
        try {
            await this._checkCrossPhoneHealthMesh();
        } catch (e) {
            logErr('🤖 HEALER', 'Cross-phone mesh check error:', e.message);
        }
        try {
            await this._drainWhatsAppGovernanceOutbox();
        } catch (e) {
            logErr('🤖 HEALER', 'Governance outbox drain error:', e.message);
        }
    }

    async _drainWhatsAppGovernanceOutbox() {
        const hasAnyConnectedTenant = Array.from(this.manager.clients.values()).some(
            c => c && c.isTenantSession && c.status === 'CONNECTED' && !!c.socket
        );
        if (!hasAnyConnectedTenant) return;
        const isWin = process.platform === 'win32';
        const outboxEndpoints = isWin
            ? ['http://127.0.0.1/ELSAJANA2/magaies/api/inbound_receipts.php?action=process_wa_outbox&all_tenants=1&limit=15', 'http://127.0.0.1/api/inbound_receipts.php?action=process_wa_outbox&all_tenants=1&limit=15']
            : ['http://127.0.0.1/api/inbound_receipts.php?action=process_wa_outbox&all_tenants=1&limit=15', `${APP_BASE_URL}/api/inbound_receipts.php?action=process_wa_outbox&all_tenants=1&limit=15`];
        for (const ep of outboxEndpoints) {
            try {
                const res = await fetch(ep, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-Local-Sync-Secret': process.env.SAAS_ADMIN_TOKEN || 'SUPER_ADMIN_SECRET_2026' },
                    body: JSON.stringify({ all_tenants: '1', limit: 15 }),
                    signal: AbortSignal.timeout(10000)
                });
                if (res.ok) {
                    const data = await res.json().catch(() => null);
                    if (data && data.success) {
                        if (Number(data.processed || 0) > 0) {
                            log('🤖 HEALER', `📬 Governance Outbox drained: processed=${data.processed}, sent=${data.sent}, retry=${data.failed}`);
                        }
                        return;
                    }
                }
            } catch (_) {}
        }
    }

    _parseTenantSlot(uid) {
        const m = /^wa_tenant_(\d+)(?:_(\d+))?$/.exec(String(uid || ''));
        return m ? { tenantId: m[1], slot: m[2] ? Number(m[2]) : 1 } : null;
    }

    _getClientPhone(client) {
        const direct = String(client.phoneNumber || '').replace(/\D+/g, '');
        if (direct.length >= 8) { this.knownPhones.set(client.userId, direct); return direct; }
        if (this.knownPhones.has(client.userId)) return this.knownPhones.get(client.userId);
        try {
            const cp = path.join(client.authFolder, 'creds.json');
            if (fs.existsSync(cp)) {
                const j = JSON.parse(fs.readFileSync(cp, 'utf8'));
                const ph = String(j?.me?.id || '').split(':')[0].split('@')[0].replace(/\D+/g, '');
                if (ph.length >= 8) { this.knownPhones.set(client.userId, ph); return ph; }
            }
        } catch (_) {}
        return '';
    }

    async _checkCrossPhoneHealthMesh() {
        const byTenant = new Map();
        for (const [uid, client] of this.manager.clients) {
            const meta = this._parseTenantSlot(uid);
            if (!meta) continue;
            const phone = this._getClientPhone(client);
            if (!byTenant.has(meta.tenantId)) byTenant.set(meta.tenantId, []);
            byTenant.get(meta.tenantId).push({ uid, slot: meta.slot, client, phone, healthy: client.status === 'CONNECTED' && !!client.socket });
        }
        const now = Date.now();
        for (const [tid, nodes] of byTenant) {
            const healthyNodes = nodes.filter(n => n.healthy && n.phone);
            if (!healthyNodes.length) continue;
            const relay = healthyNodes[0].client;
            for (const n of nodes) {
                if (n.healthy) {
                    if (this.alertedDown.has(n.uid)) {
                        this.alertedDown.delete(n.uid);
                        this.downSince.delete(n.uid);
                        const okMsg = `✅ *عودة الخدمة — واتساب المؤسسة #${n.slot}*\nعاد الرقم (${n.phone}) للاتصال بنجاح واكتمل الترابط بين القنوات.`;
                        for (const peer of healthyNodes) {
                            if (peer.phone) await relay.sendMessage(`${peer.phone}@s.whatsapp.net`, { text: okMsg }).catch(() => {});
                        }
                        this._log(n.uid, 'MESH_RECOVERED', `Slot #${n.slot} (${n.phone}) back online; peers notified`);
                    } else {
                        this.downSince.delete(n.uid);
                    }
                    continue;
                }
                if (!n.phone) continue; // Never linked before — skip
                if (!this.downSince.has(n.uid)) this.downSince.set(n.uid, now);
                const downAge = now - this.downSince.get(n.uid);
                const urgent = n.client.status === 'LOGGED_OUT' || n.client.status === 'FAILED';
                if (!urgent && downAge < 60_000) continue;
                const lastAlert = this.alertedDown.get(n.uid) || 0;
                if (now - lastAlert < 20 * 60_000) continue; // 20-min anti-spam cooldown
                this.alertedDown.set(n.uid, now);
                const selfMsg = `🚨 *تنبيه عاجل لرقمك — خرجت عن الخدمة!*\n\nانقطع ارتباط *واتساب المؤسسة #${n.slot}* (${n.phone}) بمنظومة السيطرة الآن (${n.client.status}).\n🔄 القنوات السليمة (${healthyNodes.length}) تعمل كاحتياطي تلقائي حالياً.\n⚡ *للعودة خلال 5 ثوانٍ:* افتح شاشة الواتساب في النظام وأعد مسح QR.`;
                const peerMsg = `⚠️ *تنبيه الترابط الجذري للهواتف (السيطرة)*\n\n🔴 خرج الهاتف *واتساب المؤسسة #${n.slot}* (${n.phone}) عن الخدمة الآن (${n.client.status}).\n✅ بقية القنوات السليمة (${healthyNodes.length}) مستمرة كاحتياطي تلقائي.\n📩 تم إشعار الرقم المتعطل ليعيد الربط فوراً.`;
                await relay.sendMessage(`${n.phone}@s.whatsapp.net`, { text: selfMsg }).catch(() => {});
                for (const peer of healthyNodes) {
                    if (peer.phone && peer.phone !== n.phone) await relay.sendMessage(`${peer.phone}@s.whatsapp.net`, { text: peerMsg }).catch(() => {});
                }
                this._log(n.uid, 'MESH_OUTAGE_ALERT', `Slot #${n.slot} (${n.phone}) ${n.client.status} → alerted self + ${healthyNodes.length} active peer(s) via #${healthyNodes[0].slot}`);
            }
        }
    }

    async _healClient(client) {
        const { userId, status, socket } = client;

        // Guard: never touch a client that is being destroyed
        if (client._isDestroying) return;

        // ── Case 1: FAILED — restart the client (only if no pending reconnect timer) ──
        if (status === 'FAILED') {
            if (client._reconnectTimer) return;
            
            const credsPath = path.join(client.authFolder, 'creds.json');
            const isFreshSession = !client.phoneNumber && (!fs.existsSync(credsPath) || fs.statSync(credsPath).size < 100);
            if (isFreshSession) {
                this._log(userId, 'SKIP_HEAL', 'Fresh session — user must retry manually');
                return;
            }
            
            this._log(userId, 'AUTO_RESTART', 'Status was FAILED → restarting');
            this.stats.fixes++;
            client._clearAllTimers();
            client._destroySocket();
            client._isInitializing = false;
            client._isDestroying   = false;
            client.reconnectAttempts = 0;
            client.lastInitTime = 0;
            client._setState('IDLE');
            await new Promise(r => setTimeout(r, 500));
            await client.init();
            return;
        }

        // ── Case 2: IDLE, DISCONNECTED, or QR_READY — auto-init if valid linked auth folder exists (user previously linked) ──
        if (status === 'IDLE' || (process.platform !== 'win32' && (status === 'DISCONNECTED' || status === 'QR_READY'))) {
            const credsPath = path.join(client.authFolder, 'creds.json');
            if (!fs.existsSync(credsPath)) return; // User never linked — don't force init
            if (status === 'QR_READY') {
                // Only auto-recover from QR_READY if creds.json actually has a linked me.id and QR has been waiting > 45s
                try {
                    const credsObj = JSON.parse(fs.readFileSync(credsPath, 'utf8'));
                    if (!credsObj?.me?.id) return;
                } catch (_) {
                    return;
                }
                const qrAgeMs = Date.now() - (client.stateEnteredAt || client.lastInitTime || Date.now());
                if (qrAgeMs < 45_000) return;
            }
            this._log(userId, 'AUTO_INIT', `Status was ${status} with existing auth → initializing`);
            this.stats.fixes++;
            client.lastInitTime = 0;
            client._isInitializing = false;
            await client.init();
            return;
        }

        // ── Case 3: CONNECTED but socket is dead ──
        if (status === 'CONNECTED' && !socket) {
            this._log(userId, 'ZOMBIE_FIX', 'Status=CONNECTED but no socket → restarting');
            this.stats.fixes++;
            client._setState('IDLE');
            client._isInitializing = false;
            client.lastInitTime = 0;
            await client.init();
            return;
        }

        const stateAgeMs = Date.now() - (client.stateEnteredAt || client.lastInitTime || Date.now());

        // ── Case 4: Stuck in INITIALIZING/CONNECTING for too long ──
        if ((status === 'INITIALIZING' || status === 'CONNECTING') && stateAgeMs > 120_000) {
            this._log(userId, 'STUCK_FIX', `Stuck in ${status} for >2min → force restarting`);
            this.stats.fixes++;
            client._clearAllTimers();
            client._destroySocket();
            client._isInitializing = false;
            client.lastInitTime = 0;
            client._setState('IDLE');
            await new Promise(r => setTimeout(r, 500));
            await client.init();
            return;
        }

        // ── Case 5: RECONNECTING for too long (>5 min in RECONNECTING state without active timer) ──
        if (status === 'RECONNECTING' && !client._reconnectTimer && stateAgeMs > 300_000) {
            this._log(userId, 'RECONNECT_RESET', 'Stuck in RECONNECTING for >5min → fresh restart');
            this.stats.fixes++;
            client._clearAllTimers();
            client._destroySocket();
            client._isInitializing = false;
            client.reconnectAttempts = 0;
            client.lastInitTime = 0;
            client._setState('IDLE');
            await new Promise(r => setTimeout(r, 500));
            await client.init();
            return;
        }

        // ── Case 6: QR_READY for too long (>5 min) ──
        if (status === 'QR_READY' && stateAgeMs > 300_000) {
            this._log(userId, 'QR_STALE_FIX', 'QR displayed for >5min without scan → refreshing');
            this.stats.fixes++;
            client._clearAllTimers();
            client._destroySocket();
            client._isInitializing = false;
            client.lastInitTime = 0;
            client._setState('IDLE');
            client.qrCode = null;
            await new Promise(r => setTimeout(r, 500));
            await client.init();
            return;
        }
    }

    toJSON() {
        return {
            enabled: this.enabled,
            running: this.timer !== null,
            stats: this.stats,
            recentActions: this.actionLog.slice(-20),
        };
    }
}


// ═══════════════════════════════════════════════════════════════
//  Phone number normalization
// ═══════════════════════════════════════════════════════════════
function normalizePhoneNumber(phone) {
    if (!phone) return '';
    phone = String(phone).replace(/[^0-9]/g, '');
    if (phone.startsWith('00')) phone = phone.substring(2);

    if (phone.startsWith('0')) {
        if (phone.startsWith('09')) phone = '249' + phone.substring(1);
        else if (phone.startsWith('01') && phone.length === 10) phone = '249' + phone.substring(1);
        else if (phone.startsWith('05')) phone = '966' + phone.substring(1);
        else if (phone.startsWith('01')) phone = '20'  + phone.substring(1);
    } else {
        if ((phone.startsWith('9') || phone.startsWith('1')) && phone.length === 9) phone = '249' + phone;
        else if (phone.startsWith('5') && phone.length === 9) phone = '966' + phone;
    }

    if (phone.startsWith('2490'))      phone = '249' + phone.substring(4);
    else if (phone.startsWith('9660')) phone = '966' + phone.substring(4);
    else if (phone.startsWith('200'))  phone = '20'  + phone.substring(3);

    return phone;
}


// ═══════════════════════════════════════════════════════════════
//  EXPRESS APP & ROUTES
// ═══════════════════════════════════════════════════════════════
const manager = new ClientManager();
const healer  = new AutoHealer(manager);
const app     = express();

app.use(cors());
app.use(express.json({ limit: '50mb' }));

// Ensure uploads directory
if (!fs.existsSync(UPLOADS_DIR)) fs.mkdirSync(UPLOADS_DIR, { recursive: true });
const upload = multer({ dest: UPLOADS_DIR });

// (Error handler moved after routes — see bottom of file)

// ── GET /wa/system-repair ──────────────────────────────────────
app.get('/wa/system-repair', async (req, res) => {
    const results = {};
    const run = (cmd) => {
        try {
            return execSync(cmd, { encoding: 'utf8', timeout: 30000, shell: '/bin/bash' });
        } catch (e) {
            return `ERROR: ${e.message}\nSTDOUT: ${e.stdout || ''}\nSTDERR: ${e.stderr || ''}`;
        }
    };

    results.whoami = run('id');
    results.php_sockets_before = run('ls -la /var/run/php/ 2>&1');
    results.services_status = run('systemctl status php8.3-fpm --no-pager 2>&1 || systemctl status php*-fpm --no-pager 2>&1');

    results.restart_php = run(`
        for v in 8.3 8.2 8.1 8.0 7.4; do
            if [ -f "/lib/systemd/system/php$v-fpm.service" ] || [ -f "/etc/systemd/system/php$v-fpm.service" ] || [ -f "/etc/init.d/php$v-fpm" ]; then
                systemctl unmask "php$v-fpm" 2>/dev/null || true
                systemctl enable "php$v-fpm" 2>/dev/null || true
                systemctl restart "php$v-fpm" 2>/dev/null || service "php$v-fpm" restart 2>/dev/null || true
            fi
        done
        systemctl restart php-fpm 2>/dev/null || true
    `);

    results.socket_fix = run(`
        if [ ! -S /var/run/php/php8.3-fpm.sock ]; then
            for s in /var/run/php/php*-fpm.sock; do
                if [ -S "$s" ]; then
                    ln -sf "$s" /var/run/php/php8.3-fpm.sock
                    break
                fi
            done
        fi
        mkdir -p /var/run/php
        chmod 755 /var/run/php
        chmod 666 /var/run/php/*.sock 2>/dev/null || true
        chown -R www-data:www-data /var/run/php 2>/dev/null || true
    `);

    results.php_sockets_after = run('ls -la /var/run/php/ 2>&1');
    results.nginx_test = run('nginx -t 2>&1');
    results.nginx_restart = run('systemctl restart nginx 2>&1 || systemctl reload nginx 2>&1');
    results.postfix_setup = run(`
        if [ ! -x /usr/sbin/sendmail ]; then
            export DEBIAN_FRONTEND=noninteractive
            echo "postfix postfix/main_mailer_type string 'Internet Site'" | debconf-set-selections 2>/dev/null || true
            echo "postfix postfix/mailname string elsajana.com" | debconf-set-selections 2>/dev/null || true
            apt-get update -qq 2>/dev/null && apt-get install -y -qq postfix 2>/dev/null || true
        fi
        if [ -f /etc/postfix/main.cf ]; then
            postconf -e "myhostname = elsajana.com" 2>/dev/null || true
            postconf -e "mydomain = elsajana.com" 2>/dev/null || true
            postconf -e "myorigin = elsajana.com" 2>/dev/null || true
            postconf -e "inet_interfaces = loopback-only" 2>/dev/null || true
            postconf -e "inet_protocols = ipv4" 2>/dev/null || true
            postconf -e "smtp_tls_security_level = may" 2>/dev/null || true
            systemctl enable postfix 2>/dev/null || true
            systemctl restart postfix 2>/dev/null || service postfix restart 2>/dev/null || true
        fi
    `);
    results.curl_test = run('curl -s -I http://127.0.0.1/index.php -H "Host: elsajana.com" 2>&1');

    res.json(results);
});

// Auto-trigger self-healing on boot (Linux servers only)
if (process.platform !== 'win32') setTimeout(() => {
    try {
        exec(`
            for v in 8.3 8.2 8.1 8.0 7.4; do
                [ -f "/lib/systemd/system/php$v-fpm.service" ] && (systemctl unmask "php$v-fpm"; systemctl enable "php$v-fpm"; systemctl restart "php$v-fpm") 2>/dev/null || true
            done
            if [ ! -S /var/run/php/php8.3-fpm.sock ]; then
                for s in /var/run/php/php*-fpm.sock; do
                    [ -S "$s" ] && ln -sf "$s" /var/run/php/php8.3-fpm.sock && break
                done
            fi
            chmod 666 /var/run/php/*.sock 2>/dev/null || true
            systemctl restart nginx 2>/dev/null || systemctl reload nginx 2>/dev/null || true
            if [ ! -x /usr/sbin/sendmail ]; then
                export DEBIAN_FRONTEND=noninteractive
                echo "postfix postfix/main_mailer_type string 'Internet Site'" | debconf-set-selections 2>/dev/null || true
                echo "postfix postfix/mailname string elsajana.com" | debconf-set-selections 2>/dev/null || true
                apt-get update -qq 2>/dev/null && apt-get install -y -qq postfix 2>/dev/null || true
            fi
            if [ -f /etc/postfix/main.cf ]; then
                postconf -e "myhostname = elsajana.com" 2>/dev/null || true
                postconf -e "mydomain = elsajana.com" 2>/dev/null || true
                postconf -e "myorigin = elsajana.com" 2>/dev/null || true
                postconf -e "inet_interfaces = loopback-only" 2>/dev/null || true
                postconf -e "inet_protocols = ipv4" 2>/dev/null || true
                postconf -e "smtp_tls_security_level = may" 2>/dev/null || true
                systemctl enable postfix 2>/dev/null || true
                systemctl restart postfix 2>/dev/null || service postfix restart 2>/dev/null || true
            fi
        `, { shell: '/bin/bash' });
    } catch(e) {}
}, 2000);

// ── GET /wa/status ─────────────────────────────────────────────
app.get('/wa/status', (req, res) => {
    const requestedId = String(req.query.userId || req.body?.userId || '').trim() || 'default-saas-admin';
    const normalizedId = requestedId === 'default' ? 'default-saas-admin' : requestedId;
    const client = manager.get(normalizedId);

    // Auto-init on status check only if saved credentials exist or explicit init=1 requested
    if (!client.isConnected && (client.status === 'IDLE' || client.status === 'FAILED' || client.status === 'LOGGED_OUT' || client.status === 'DISCONNECTED')) {
        const credsPath = path.join(client.authFolder, 'creds.json');
        const hasCreds = Boolean(client.phoneNumber) || (fs.existsSync(credsPath) && fs.statSync(credsPath).size > 100);
        if (hasCreds || req.query.init === '1') {
            client.reconnectAttempts = 0;
            client.lastInitTime = 0;
            client.init().catch(e => logErr(client.userId, 'auto-init failed:', e.message));
        }
    }

    res.json(client.toJSON());
});


// ── GET /wa/qr ─────────────────────────────────────────────────
app.get('/wa/qr', (req, res) => {
    const requestedId = String(req.query.userId || req.body?.userId || '').trim() || 'default-saas-admin';
    const normalizedId = requestedId === 'default' ? 'default-saas-admin' : requestedId;
    const client = manager.get(normalizedId);
    if (!client.isConnected && (client.status === 'IDLE' || client.status === 'FAILED' || client.status === 'LOGGED_OUT' || client.status === 'DISCONNECTED' || (client.status === 'DUPLICATE_REJECTED' && req.query.force === '1'))) {
        client.duplicateError = null;
        client.reconnectAttempts = 0;
        client.lastInitTime = 0;
        client.init().catch(e => logErr(client.userId, 'qr auto-init failed:', e.message));
    }
    res.json({
        userId: client.userId,
        status: client.status,
        qrCode: client.qrCode,
        phoneNumber: client.phoneNumber,
    });
});


// ── GET /wa/generate-qr ────────────────────────────────────────
app.get('/wa/generate-qr', async (req, res) => {
    const text = req.query.text || 'VERIFIED';
    const dataUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=' + encodeURIComponent(text);
    res.json({ success: true, dataUrl });
});


// Proactive 45s SaaS OTP Self-Healing Watchdog: keeps default-saas-admin alive 24/7 whenever creds exist
setInterval(() => {
    try {
        const otpClient = manager.get('default-saas-admin');
        if (!otpClient || otpClient.isConnected || otpClient.status === 'CONNECTING' || otpClient._isInitializing) return;
        const cp = path.join(otpClient.authFolder, 'creds.json');
        if (fs.existsSync(cp)) {
            const raw = fs.readFileSync(cp, 'utf8');
            if (raw.includes('"me"') && raw.includes('"id"')) {
                otpClient.reconnectAttempts = 0;
                otpClient.lastInitTime = 0;
                otpClient.init().catch(() => {});
            }
        }
    } catch (_) {}
}, 45000);

// 24/7 Alert Engine Scheduler: every 3 minutes evaluate all tenants' alert rules & daily summary and send WhatsApp to checked slots (1-28)
// Runs on the 24/7 cloud server only (Windows laptop skips to avoid duplicate sends with the cloud hub)
if (process.platform !== 'win32') {
    const runAlertsEngineCron = async () => {
        try {
            const { execFile } = await import('child_process');
            const phpBin = process.env.PHP_BIN || 'php';
            execFile(phpBin, [path.join(__dirname, 'api', 'cron', 'alerts_engine.php')], { timeout: 240000, killSignal: 'SIGKILL', maxBuffer: 1024 * 1024 }, (err, stdout) => {
                if (err) console.warn('[ALERTS-CRON] failed:', err.message);
                else if (stdout && /tenants processed/.test(stdout)) console.log('[ALERTS-CRON]', stdout.trim().split('\n').pop());
            });
        } catch (e) { console.warn('[ALERTS-CRON] error:', e.message); }
    };
    setTimeout(runAlertsEngineCron, 30000);
    setInterval(runAlertsEngineCron, 3 * 60 * 1000);
}

// ── POST /wa/send (and aliases /wa/send-message, /send) ────────
app.post(['/wa/send', '/wa/send-message', '/send'], upload.any(), async (req, res) => {
    const userId  = req.body?.userId || req.query?.userId;
    let   phone   = req.body?.phone || req.query?.phone;
    const message = req.body?.message || req.query?.message || '';
    let   client  = manager.findActiveClient(userId);

    // If client is not connected yet, attempt fast auto-init / wait up to 9s if credentials exist or connection is in progress
    if (client && !client.isConnected) {
        const credsPath = path.join(client.authFolder, 'creds.json');
        let hasSavedIdentity = Boolean(client.phoneNumber);
        if (!hasSavedIdentity && fs.existsSync(credsPath)) {
            try {
                const rawCreds = fs.readFileSync(credsPath, 'utf8');
                hasSavedIdentity = rawCreds.includes('"me"') && rawCreds.includes('"id"');
            } catch (_) {}
        }

        if (hasSavedIdentity && (client.status === 'IDLE' || client.status === 'FAILED' || client.status === 'DISCONNECTED' || client.status === 'QR_READY')) {
            client.reconnectAttempts = 0;
            client.lastInitTime = 0;
            client.init().catch(e => logErr(client.userId, 'send auto-init failed:', e.message));
        }

        if (hasSavedIdentity || client.status === 'AUTHENTICATED' || client.status === 'CONNECTING') {
            for (let i = 0; i < 36; i++) {
                if (client.isConnected) break;
                await new Promise(r => setTimeout(r, 250));
            }
        }
        // Strict isolation: never fall back across sessions (SaaS OTP vs Company WhatsApp)
    }

    if (!client || !client.isConnected) {
        const isSaasOtpSession = (!userId || userId === 'default-saas-admin' || userId === 'default');
        return res.status(400).json({
            success: false,
            error: isSaasOtpSession
                ? 'رقم واتساب المنصة (SaaS) غير مرتبط حالياً. يرجى ربط رقم المنصة من لوحة تحكم SaaS Admin.'
                : 'رقم واتساب الشركة غير مرتبط حالياً. يرجى ربط رقم الشركة من إعدادات الواتساب داخل النظام.'
        });
    }
    if (!phone) {
        return res.status(400).json({ success: false, error: 'Phone number is required.' });
    }

    const rawPhoneStr = String(phone).trim();
    if (rawPhoneStr.endsWith('@lid')) {
        const lidDigits = rawPhoneStr.replace(/[^0-9]/g, '');
        phone = `${lidDigits}@lid`;
    } else {
        phone = normalizePhoneNumber(rawPhoneStr);
        if (!phone.endsWith('@s.whatsapp.net')) {
            phone = `${phone}@s.whatsapp.net`;
        }
    }

    try {
        const file = (req.files && req.files.length > 0) ? req.files[0] : (req.file || null);
        if (file) {
            const isImage = (file.mimetype && file.mimetype.startsWith('image/')) || 
                            /\.(png|jpe?g|webp)$/i.test(file.originalname || '');
            if (isImage) {
                await client.sendMessage(phone, {
                    image: { url: file.path },
                    caption: message,
                });
            } else {
                let docFileName = req.body?.documentName || req.body?.fileName || file.originalname || 'document.pdf';
                try {
                    const decoded = Buffer.from(docFileName, 'latin1').toString('utf8');
                    if (!decoded.includes('\uFFFD') && /[\u0600-\u06FF]/.test(decoded)) {
                        docFileName = decoded;
                    }
                } catch(e) {}
                await client.sendMessage(phone, {
                    document: { url: file.path },
                    mimetype: file.mimetype || 'application/pdf',
                    fileName: docFileName,
                    caption: message,
                });
            }
            // Clean up uploaded file
            fs.unlink(file.path, () => {});
        } else {
            await client.sendMessage(phone, { text: message });
        }
        res.json({ success: true, message: 'Sent successfully!' });
    } catch (err) {
        logErr(userId, 'send error:', err.message);
        const errStage = /assertSessions|getUSyncDevices|executeUSyncQuery|relayMessage|onWhatsApp/.exec(String(err?.stack || ''))?.[0] || '';
        res.status(500).json({ success: false, error: 'Failed to send', details: errStage ? `${err.message} [${errStage}]` : err.message });
    }
});


// ── POST /wa/logout ────────────────────────────────────────────
app.post('/wa/logout', async (req, res) => {
    const rawUserId = String(req.body?.userId || req.query.userId || 'default-saas-admin').trim() || 'default-saas-admin';
    const userId = rawUserId === 'default' ? 'default-saas-admin' : rawUserId;
    try {
        if (userId === 'default-saas-admin' && manager.clients.has('default')) {
            await manager.clients.get('default').logout(true).catch(() => {});
        }
        const client = manager.get(userId);
        await client.logout(false);
        res.json({ success: true, message: 'Logged out.', userId: client.userId, status: client.status });
    } catch (e) {
        logErr(userId, 'logout error:', e.message);
        res.status(500).json({ success: false, error: e.message });
    }
});


// ── POST /wa/restart ───────────────────────────────────────────
app.post('/wa/restart', async (req, res) => {
    const userId = req.body?.userId || req.query.userId || 'default-saas-admin';
    const client = manager.findActiveClient(userId);

    // Respond immediately — restart happens in background
    res.json({ success: true, message: 'Restarting. Check status in a few seconds.' });

    try {
        await client.restart();
    } catch (e) {
        logErr(userId, 'restart error:', e.message);
    }
});

// ── POST /wa/import-session ────────────────────────────────────
app.post('/wa/import-session', async (req, res) => {
    const sessionUserId = String(req.body?.sessionUserId || req.query.userId || '').replace(/[^a-zA-Z0-9_-]/g, '');
    if (!sessionUserId) {
        return res.status(400).json({ success: false, error: 'Missing required sessionUserId/userId' });
    }
    const mode = String(req.body?.mode || req.query.mode || 'single').toLowerCase(); // 'start' | 'append' | 'finish' | 'single'
    const filesMap = req.body?.files || {};
    if (mode !== 'finish' && (!filesMap || typeof filesMap !== 'object' || Object.keys(filesMap).length === 0)) {
        return res.status(400).json({ success: false, error: 'No session files provided' });
    }
    try {
        const client = manager.get(sessionUserId);
        const targetDir = path.join(AUTH_BASE_DIR, `baileys_auth_${sessionUserId}`);
        if (!fs.existsSync(targetDir)) {
            fs.mkdirSync(targetDir, { recursive: true });
        }
        if (mode === 'start' || mode === 'single') {
            client._clearAllTimers();
            await client._destroySocket();
            client._isInitializing = true; // Prevent /wa/status polling from starting QR init mid-upload
            client._setState('INITIALIZING');
            // Clear any stale QR-only files before importing linked credentials
            for (const oldF of fs.readdirSync(targetDir)) {
                try { fs.unlinkSync(path.join(targetDir, oldF)); } catch (_) {}
            }
        }
        let writtenCount = 0;
        if (filesMap && typeof filesMap === 'object') {
            for (const [fname, b64] of Object.entries(filesMap)) {
                const cleanName = path.basename(String(fname));
                if (!cleanName || cleanName === '.' || cleanName === '..') continue;
                const buf = Buffer.from(String(b64), 'base64');
                fs.writeFileSync(path.join(targetDir, cleanName), buf);
                writtenCount++;
            }
        }
        if (mode === 'finish' || mode === 'single') {
            client._loadLidMapFromDisk();
            client.reconnectAttempts = 0;
            client.lastInitTime = 0;
            client._isInitializing = false;
            client._setState('IDLE');
            client.init().catch(e => logErr(sessionUserId, 'import-session init error:', e.message));
        }
        res.json({ success: true, sessionUserId, mode, writtenFiles: writtenCount });
    } catch (e) {
        logErr(sessionUserId, 'import-session error:', e.message);
        res.status(500).json({ success: false, error: e.message });
    }
});


// ── GET /wa/health ─────────────────────────────────────────────
app.get('/wa/health', (_req, res) => {
    res.json({
        uptime: process.uptime(),
        memory: process.memoryUsage(),
        nodeVersion: process.version,
        clients: manager.toJSON(),
    });
});


// ── GET /wa/diagnose ───────────────────────────────────────────
app.get('/wa/diagnose', async (_req, res) => {
    const tests = {};

    // Test 1: DNS
    try {
        const dns = await import('dns');
        const resolve = dns.promises?.resolve4 || dns.default.promises.resolve4;
        tests.dns = { success: true, addresses: await resolve('web.whatsapp.com') };
    } catch (e) {
        tests.dns = { success: false, error: e.message };
    }

    // Test 2: HTTPS
    try {
        const https = await import('https');
        const mod = https.default || https;
        await new Promise((resolve) => {
            const r = mod.get('https://web.whatsapp.com', { timeout: 10_000 }, (resp) => {
                tests.https = { success: true, statusCode: resp.statusCode };
                resp.destroy(); resolve();
            });
            r.on('error', (e) => { tests.https = { success: false, error: e.message }; resolve(); });
            r.on('timeout', () => { tests.https = { success: false, error: 'Timeout' }; r.destroy(); resolve(); });
        });
    } catch (e) {
        tests.https = { success: false, error: e.message };
    }

    // Test 3: WebSocket
    try {
        const { WebSocket } = await import('ws');
        await new Promise((resolve) => {
            const ws = new WebSocket('wss://web.whatsapp.com/ws/chat', {
                origin: 'https://web.whatsapp.com', timeout: 10_000,
                headers: { 'User-Agent': 'Mozilla/5.0 Chrome/120.0.0.0' },
            });
            const t = setTimeout(() => { tests.websocket = { success: false, error: 'Timeout' }; ws.close(); resolve(); }, 10_000);
            ws.on('open', ()  => { clearTimeout(t); tests.websocket = { success: true }; ws.close(); resolve(); });
            ws.on('error', (e) => { clearTimeout(t); tests.websocket = { success: false, error: e.message }; resolve(); });
        });
    } catch (e) {
        tests.websocket = { success: false, error: e.message };
    }

    // Test 4: Auth folder
    const af = path.join(AUTH_BASE_DIR, 'baileys_auth_default-saas-admin');
    try {
        if (!fs.existsSync(af)) fs.mkdirSync(af, { recursive: true });
        const tmp = path.join(af, '.test'); fs.writeFileSync(tmp, 'ok'); fs.unlinkSync(tmp);
        const files = fs.readdirSync(af);
        tests.authFolder = { success: true, path: af, fileCount: files.length };
    } catch (e) {
        tests.authFolder = { success: false, error: e.message };
    }

    tests.clients = manager.toJSON();

    const ok = tests.dns?.success && tests.https?.success && tests.websocket?.success && tests.authFolder?.success;
    res.json({
        success: !!ok,
        nodeVersion: process.version, platform: process.platform, arch: process.arch,
        tests,
        summary: ok
            ? '✅ All tests passed.'
            : '❌ Some tests failed — check details above.',
    });
});


// ── GET /wa/healer ─────────────────────────────────────────────
app.get('/wa/healer', async (_req, res) => {
    try {
        await healer._runCycle();
        res.json({ success: true, message: 'Healer cycle triggered manually' });
    } catch (e) {
        res.json({ success: false, error: e.message });
    }
});

// ── POST /wa/healer/toggle ─────────────────────────────────────
app.post('/wa/healer/toggle', (req, res) => {
    healer.enabled = !healer.enabled;
    if (healer.enabled && !healer.timer) healer.start();
    log('🤖 HEALER', `Toggled: ${healer.enabled ? 'ENABLED' : 'DISABLED'}`);
    res.json({ success: true, enabled: healer.enabled });
});

let _openCvEnhancerPromise = null;
let _sharpModPromise = null;
async function enhanceReceiptImageForOcr(fileOrBuf) {
    const rawBuf = Buffer.isBuffer(fileOrBuf) ? fileOrBuf : fs.readFileSync(fileOrBuf);
    // 1. Primary: OpenCV 4.x Computer Vision Preprocessor (Deskew + CIE-Lab CLAHE + Adaptive Unsharp Mask + Blur/Tilt Diagnostics)
    try {
        if (!_openCvEnhancerPromise) {
            _openCvEnhancerPromise = import('./api/opencv-receipt-enhancer.mjs').catch(() => null);
        }
        const cvMod = await _openCvEnhancerPromise;
        if (cvMod && typeof cvMod.enhanceReceiptWithOpenCV === 'function') {
            const res = await cvMod.enhanceReceiptWithOpenCV(rawBuf);
            if (res && res.dataUrl) return res;
        }
    } catch (cvErr) {
        log('OPENCV', 'OpenCV fallback to Sharp:', cvErr?.message || cvErr);
    }
    // 2. Fallback: Sharp enhancement
    try {
        if (!_sharpModPromise) {
            _sharpModPromise = import('sharp').then(m => m.default || m).catch(() => null);
        }
        const sharpFn = await _sharpModPromise;
        if (!sharpFn) return { dataUrl: 'data:image/jpeg;base64,' + rawBuf.toString('base64'), metrics: { opencv_applied: false } };
        const meta = await sharpFn(rawBuf).metadata();
        const origW = meta.width || 0;
        let pipeline = sharpFn(rawBuf).rotate();
        if (origW > 0 && origW < 1050) {
            pipeline = pipeline.resize({ width: Math.min(origW * 2, 1450), withoutEnlargement: false });
        } else if (origW > 2200) {
            pipeline = pipeline.resize({ width: 2000, withoutEnlargement: true });
        }
        const enhancedBuf = await pipeline
            .normalize()
            .sharpen({ sigma: 1.1 })
            .jpeg({ quality: 92, chromaSubsampling: '4:4:4' })
            .toBuffer();
        return {
            dataUrl: 'data:image/jpeg;base64,' + (enhancedBuf && enhancedBuf.length > 0 ? enhancedBuf : rawBuf).toString('base64'),
            metrics: { opencv_applied: false, fallback: 'sharp' }
        };
    } catch (_) {
        return { dataUrl: 'data:image/jpeg;base64,' + rawBuf.toString('base64'), metrics: { opencv_applied: false } };
    }
}

// ── POST /wa/ocr (Isolated Non-Blocking Child-Process Receipt OCR) ──────
let _ocrLock = Promise.resolve();

async function runFastOcrOnImage({ imagePath, imageBase64 } = {}) {
    let resolvedPath = imagePath;
    if (resolvedPath && !path.isAbsolute(resolvedPath)) {
        const candidateRel = path.join(__dirname, resolvedPath);
        if (fs.existsSync(candidateRel)) resolvedPath = candidateRel;
    }

    let tempCreatedPath = null;
    if ((!resolvedPath || !fs.existsSync(resolvedPath)) && imageBase64) {
        const cleanB64 = String(imageBase64).replace(/^data:image\/\w+;base64,/, '');
        const buf = Buffer.from(cleanB64, 'base64');
        if (buf.length > 0) {
            const cacheDir = path.join(__dirname, 'uploads', 'ocr_cache');
            try { fs.mkdirSync(cacheDir, { recursive: true }); } catch (e) {}
            tempCreatedPath = path.join(cacheDir, `wa_ocr_tmp_${Date.now()}_${Math.floor(Math.random() * 10000)}.jpg`);
            fs.writeFileSync(tempCreatedPath, buf);
            resolvedPath = tempCreatedPath;
        }
    }

    if (!resolvedPath || !fs.existsSync(resolvedPath)) {
        throw new Error('Image file not found');
    }

    const executeCore = async () => {
        try {
            const { execFile } = await import('child_process');
            const runCmdAsync = (bin, args, timeoutMs) => new Promise((resolve) => {
                execFile(bin, args, { encoding: 'utf8', timeout: timeoutMs, killSignal: 'SIGKILL', maxBuffer: 4 * 1024 * 1024 }, (err, stdout) => {
                    if (err && !stdout) return resolve(null);
                    const m = String(stdout || '').match(/\{[\s\S]*\}/);
                    if (m) {
                        try {
                            const parsed = JSON.parse(m[0]);
                            if (parsed && parsed.success) return resolve(parsed);
                        } catch (_) {}
                    }
                    resolve(null);
                });
            });

            if (process.platform === 'win32') {
                const psScript = path.join(__dirname, 'api', 'win-ocr.ps1');
                if (fs.existsSync(psScript)) {
                    const winParsed = await runCmdAsync('powershell', [
                        '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass',
                        '-File', psScript, '-ImagePath', resolvedPath
                    ], 6500);
                    if (winParsed) return winParsed;
                }
            }

            const nodeOcrScript = path.join(__dirname, 'api', 'node-ocr.mjs');
            if (fs.existsSync(nodeOcrScript)) {
                const nodeParsed = await runCmdAsync(process.execPath || 'node', [nodeOcrScript, resolvedPath], 11500);
                if (nodeParsed) return nodeParsed;
            }

            return { success: false, error: 'OCR timed out or unavailable' };
        } finally {
            if (tempCreatedPath) {
                try { fs.unlinkSync(tempCreatedPath); } catch (e) {}
            }
        }
    };

    const nextLock = _ocrLock.then(executeCore, executeCore);
    _ocrLock = nextLock.catch(() => {});
    return nextLock;
}

app.post('/wa/ocr', async (req, res) => {
    const { imagePath, imageBase64 } = req.body || {};
    try {
        const result = await runFastOcrOnImage({ imagePath, imageBase64 });
        res.json(result);
    } catch (err) {
        const status = err.message === 'Image file not found' ? 400 : 500;
        res.status(status).json({ success: false, error: err.message });
    }
});

// ── POST /wa/enhance-opencv (Warm OpenCV 4.x Receipt Deskew + CLAHE + Unsharp Endpoint) ──
app.post('/wa/enhance-opencv', async (req, res) => {
    try {
        const { imagePath, imageBase64 } = req.body || {};
        let inputBuf = null;
        if (imageBase64) {
            const cleanB64 = String(imageBase64).replace(/^data:image\/[a-zA-Z0-9+\-.]+;base64,/, '');
            inputBuf = Buffer.from(cleanB64, 'base64');
        } else if (imagePath) {
            const resolved = path.isAbsolute(imagePath) ? imagePath : path.join(__dirname, imagePath);
            if (fs.existsSync(resolved)) inputBuf = fs.readFileSync(resolved);
        }
        if (!inputBuf || inputBuf.length === 0) {
            return res.status(400).json({ success: false, error: 'Image required' });
        }
        const enhanced = await enhanceReceiptImageForOcr(inputBuf);
        res.json({ success: true, image: enhanced.dataUrl, metrics: enhanced.metrics || {} });
    } catch (err) {
        res.status(500).json({ success: false, error: err.message });
    }
});

// ── 404 AND GLOBAL ERROR HANDLERS ──────────────────────────────
app.use((req, res) => {
    res.status(404).json({ success: false, error: 'Endpoint not found in Node.js service: ' + req.path });
});

app.use((err, req, res, next) => {
    console.error('Express Error:', err);
    res.status(500).json({
        success: false,
        error: 'Internal Node.js Error: ' + err.message,
        stack: err.stack
    });
});


// ═══════════════════════════════════════════════════════════════
//  STARTUP
// ═══════════════════════════════════════════════════════════════

// Clean ONLY transient WhatsApp temp files — NEVER delete market_broker_* or blacklist JSON files!
try {
    if (fs.existsSync(UPLOADS_DIR)) {
        const stale = fs.readdirSync(UPLOADS_DIR).filter(f => /^wa_tmp_|^temp_media_/i.test(f));
        stale.forEach(f => { try { fs.unlinkSync(path.join(UPLOADS_DIR, f)); } catch (_) {} });
        if (stale.length) log('STARTUP', `Cleaned ${stale.length} transient WhatsApp temp files`);
    }
} catch (_) {}

const server = app.listen(PORT, () => {
    log('STARTUP', `🚀 WhatsApp service on port ${PORT}`);
    log('STARTUP', `📁 Auth: ${AUTH_BASE_DIR}`);
    log('STARTUP', `📦 Node ${process.version} | ${process.platform}/${process.arch}`);

    // Auto-discover and connect saved WhatsApp sessions ONLY on Linux cloud hub (prevents 440 conflict from Windows laptop)
    const allowStartupConnect = (process.platform !== 'win32') || (process.env.WA_FORCE_LOCAL_CONNECT === '1');
    if (!allowStartupConnect) {
        log('STARTUP', '☁️ Running on Windows local laptop — skipping local Baileys auto-connect so 24/7 Cloud Hub (elsajana.com) retains exclusive connection.');
    } else {
        let discoveredSaasAdmin = false;
        try {
            const authDirs = fs.readdirSync(AUTH_BASE_DIR);
            for (const dir of authDirs) {
                if (dir.startsWith('baileys_auth_') && !dir.includes('_trash_') && dir !== 'baileys_auth_default') {
                    const credsFile = path.join(AUTH_BASE_DIR, dir, 'creds.json');
                    if (fs.existsSync(credsFile) && fs.statSync(credsFile).size > 10) {
                        const uid = dir.replace('baileys_auth_', '');
                        if (uid === 'default-saas-admin') discoveredSaasAdmin = true;
                        log('STARTUP', `Discovered existing saved WhatsApp session: ${uid}`);
                        manager.initClient(uid).catch(e => logErr(uid, 'startup auto-init failed:', e.message));
                    }
                }
            }
        } catch (e) {
            logErr('STARTUP', 'Session discovery failed:', e.message);
        }

        if (!discoveredSaasAdmin) {
            manager.initClient('default-saas-admin').catch(e => logErr('default-saas-admin', 'startup auto-init failed:', e.message));
        }
        healer.start();
        // 5-minute automated operational report ticker (30m / 1h / 2h / 3h / 4h / 5h / daily / weekly / monthly manager alerts)
        setInterval(() => {
            try {
                const tids = new Set();
                for (const c of manager.clients.values()) {
                    if (c && c.isTenantSession && c.tenantId && c.status === 'CONNECTED') tids.add(String(c.tenantId));
                }
                const isWin = process.platform === 'win32';
                for (const tid of tids) {
                    const url = isWin
                        ? `http://127.0.0.1/ELSAJANA2/magaies/api/inbound_receipts.php?action=run_ops_alert_tick&tenant_id=${tid}`
                        : `http://127.0.0.1/api/inbound_receipts.php?action=run_ops_alert_tick&tenant_id=${tid}`;
                    fetch(url, { method: 'POST', headers: { 'X-Local-Sync-Secret': process.env.SAAS_ADMIN_TOKEN || 'SUPER_ADMIN_SECRET_2026' }, signal: AbortSignal.timeout(8000) }).catch(() => {});
                }
            } catch (_) {}
        }, 300000);
    }
});


// ═══════════════════════════════════════════════════════════════
//  GRACEFUL SHUTDOWN
// ═══════════════════════════════════════════════════════════════
const shutdown = (signal) => {
    log('SHUTDOWN', `Received ${signal}`);
    manager.shutdownAll();
    server.close(() => {
        log('SHUTDOWN', 'HTTP server closed. Goodbye!');
        process.exit(0);
    });
    setTimeout(() => { process.exit(1); }, 5000);
};

process.on('SIGTERM', () => shutdown('SIGTERM'));
process.on('SIGINT',  () => shutdown('SIGINT'));
process.on('uncaughtException',  (err) => logErr('FATAL', 'Uncaught Exception:', err));
process.on('unhandledRejection', (err) => logErr('FATAL', 'Unhandled Rejection:', err));
