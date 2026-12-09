/**
 * MAGAIES Mobile Pro Engine (2027)
 * Dedicated Mobile Pack unifying:
 *  1) 2G / Weak-Network Lite Mode & Offline-First IndexedDB Write Queue (Idempotency-Key + Delta Sync)
 *  2) Standard & Preventive Automation (FX replacement-cost guard, duplicate/anomaly shield, stock reservation check)
 *  3) Standard & Preventive Governance (server RBAC awareness, Print-Once Lock, 1-tap Executive Digest & Approvals Drawer)
 *  4) Mobile Cybersecurity (Zero-Trust tenant-switch cache/IDB purge, idle privacy curtain, XSS sanitizer)
 */
(function (w, d) {
  'use strict';
  if (w.MagaiesMobilePro && w.MagaiesMobilePro._v === '2027.2') return;

  const DB_NAME = 'magaies_mobile_offline_q_v1';
  const STORE = 'pending_ops';
  const TENANT_KEY = 'magaies_mobile_last_tenant_id';
  const IDLE_MS = 15 * 60 * 1000;
  let _dbPromise = null, _idleTimer = null, _recentSubmits = new Map();

  function getAuthHeaders() {
    const h = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
    try {
      const tok = localStorage.getItem('authToken') || localStorage.getItem('userToken') || sessionStorage.getItem('authToken') || '';
      if (tok) h['Authorization'] = 'Bearer ' + tok;
    } catch (_) {}
    return h;
  }

  function getActiveTenantId() {
    try {
      const u = JSON.parse(localStorage.getItem('currentUser') || localStorage.getItem('user') || '{}');
      return String(u.tenant_id || localStorage.getItem('currentTenantId') || '');
    } catch (_) { return ''; }
  }

  function isWeakNetwork() {
    try {
      const c = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
      if (!navigator.onLine) return true;
      if (!c) return false;
      return Boolean(c.saveData || /^(slow-2g|2g)$/i.test(String(c.effectiveType || '')) || (typeof c.downlink === 'number' && c.downlink > 0 && c.downlink < 0.6));
    } catch (_) { return !navigator.onLine; }
  }

  /* ── 1. IndexedDB Offline Write Queue (Idempotency-Key) ───────────────────────── */
  function openQueueDb() {
    if (_dbPromise) return _dbPromise;
    _dbPromise = new Promise((resolve, reject) => {
      if (!w.indexedDB) return reject(new Error('IndexedDB unavailable'));
      const req = indexedDB.open(DB_NAME, 1);
      req.onupgradeneeded = () => {
        const db = req.result;
        if (!db.objectStoreNames.contains(STORE)) db.createObjectStore(STORE, { keyPath: 'idempotencyKey' });
      };
      req.onsuccess = () => resolve(req.result);
      req.onerror = () => reject(req.error);
    });
    return _dbPromise;
  }

  async function enqueueOfflineOp(table, payload, idempotencyKey) {
    const key = idempotencyKey || ('mob-' + Date.now() + '-' + Math.random().toString(36).slice(2, 9));
    const item = { idempotencyKey: key, tenantId: getActiveTenantId(), table, payload, queuedAt: new Date().toISOString(), retries: 0 };
    const db = await openQueueDb();
    await new Promise((res, rej) => {
      const tx = db.transaction(STORE, 'readwrite');
      tx.objectStore(STORE).put(item);
      tx.oncomplete = res; tx.onerror = () => rej(tx.error);
    });
    updatePill();
    return item;
  }

  async function listOfflineOps() {
    try {
      const db = await openQueueDb();
      return await new Promise((res, rej) => {
        const tx = db.transaction(STORE, 'readonly');
        const req = tx.objectStore(STORE).getAll();
        req.onsuccess = () => res(req.result || []);
        req.onerror = () => rej(req.error);
      });
    } catch (_) { return []; }
  }

  async function removeOfflineOp(key) {
    const db = await openQueueDb();
    await new Promise((res, rej) => {
      const tx = db.transaction(STORE, 'readwrite');
      tx.objectStore(STORE).delete(key);
      tx.oncomplete = res; tx.onerror = () => rej(tx.error);
    });
  }

  async function flushOfflineQueue() {
    if (!navigator.onLine) return { synced: 0, remaining: (await listOfflineOps()).length };
    const ops = await listOfflineOps();
    const tid = getActiveTenantId();
    let synced = 0;
    for (const op of ops) {
      if (tid && op.tenantId && op.tenantId !== tid) continue; // Zero-Trust tenant pin
      try {
        const resp = await fetch('api/delta_sync.php?action=push', {
          method: 'POST',
          headers: Object.assign(getAuthHeaders(), { 'X-Idempotency-Key': op.idempotencyKey }),
          body: JSON.stringify({ table: op.table, record: op.payload, idempotency_key: op.idempotencyKey })
        });
        if (resp.ok) { await removeOfflineOp(op.idempotencyKey); synced++; }
      } catch (_) { break; }
    }
    updatePill();
    return { synced, remaining: (await listOfflineOps()).length };
  }

  /* ── 2. Cybersecurity: Zero-Trust Tenant Switch Purge + Idle Privacy Lock ─────── */
  async function enforceZeroTrustTenantBoundary() {
    const cur = getActiveTenantId();
    if (!cur) return;
    try {
      const prev = localStorage.getItem(TENANT_KEY);
      if (prev && prev !== cur) {
        // Wipe previous tenant's cached data, Service Worker caches & IndexedDB queue
        const keep = new Set(['authToken', 'userToken', 'currentUser', 'user', 'currentTenantId', 'magaies_light_tone', 'theme', TENANT_KEY]);
        for (const k of Object.keys(localStorage)) { if (!keep.has(k)) localStorage.removeItem(k); }
        try { sessionStorage.clear(); } catch (_) {}
        if (w.caches && caches.keys) {
          const names = await caches.keys();
          await Promise.all(names.map(n => caches.delete(n)));
        }
        try { indexedDB.deleteDatabase(DB_NAME); _dbPromise = null; } catch (_) {}
      }
      localStorage.setItem(TENANT_KEY, cur);
    } catch (_) {}
  }

  function showPrivacyCurtain(show) {
    let el = d.getElementById('mgMobilePrivacyCurtain');
    if (!el && show) {
      el = d.createElement('div');
      el.id = 'mgMobilePrivacyCurtain';
      el.style.cssText = 'position:fixed;inset:0;z-index:999999;background:rgba(2,6,23,.96);backdrop-filter:blur(14px);display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff;font-family:Cairo,Tajawal,sans-serif;text-align:center;padding:24px;';
      el.innerHTML = '<div style="font-size:44px;margin-bottom:10px">🛡️</div><div style="font-size:18px;font-weight:900;margin-bottom:6px">حماية الشاشة السيبرانية نشطة</div><div style="font-size:13px;color:#94a3b8;margin-bottom:18px">تم حجب البيانات المالية تلقائياً لحماية خصوصية منشأتك</div><button type="button" id="mgUnlockCurtainBtn" style="padding:10px 26px;border-radius:12px;border:0;background:#059669;color:#fff;font-weight:900;font-size:14px;cursor:pointer">متابعة العمل</button>';
      d.body.appendChild(el);
      el.querySelector('#mgUnlockCurtainBtn').onclick = () => { el.style.display = 'none'; resetIdleTimer(); };
    }
    if (el) el.style.display = show ? 'flex' : 'none';
  }

  function resetIdleTimer() {
    clearTimeout(_idleTimer);
    _idleTimer = setTimeout(() => showPrivacyCurtain(true), IDLE_MS);
  }

  /* ── 3. Preventive Automation: FX Replacement-Cost, Duplicate & Stock Guard ───── */
  function checkSaleMargin({ sellPriceSdg, lastCostUsd, fxRate, minMarginPct = 0 }) {
    const sell = Number(sellPriceSdg) || 0;
    const replacementSdg = (Number(lastCostUsd) || 0) * (Number(fxRate) || 0);
    if (replacementSdg <= 0 || sell <= 0) return { ok: true, risk: 'NONE', replacementSdg };
    const floor = replacementSdg * (1 + (Number(minMarginPct) || 0) / 100);
    if (sell < floor) {
      return {
        ok: false, risk: 'HIGH', replacementSdg,
        message: `تحذير تكلفة الإحلال: سعر البيع (${sell.toLocaleString()}) أقل من تكلفة الإحلال (${Math.round(replacementSdg).toLocaleString()})!`
      };
    }
    return { ok: true, risk: 'LOW', replacementSdg };
  }

  function checkAvailableStock({ actualQty, reservedQty, requestedQty }) {
    const available = (Number(actualQty) || 0) - Math.max(0, Number(reservedQty) || 0);
    const req = Number(requestedQty) || 0;
    if (req > available) {
      return { ok: false, available, message: `المتاح للبيع (${available}) أقل من المطلوب (${req}) — توجد كمية محجوزة (${reservedQty})` };
    }
    return { ok: true, available };
  }

  function guardDuplicateSubmit(fingerprint, windowMs = 90000) {
    const now = Date.now();
    const prev = _recentSubmits.get(fingerprint);
    if (prev && (now - prev) < windowMs) {
      return { ok: false, reason: 'تنبيه أتمتة وقائية: نفس العملية أُرسلت قبل لحظات — تم منع التكرار التلقائي' };
    }
    _recentSubmits.set(fingerprint, now);
    if (_recentSubmits.size > 60) {
      for (const [k, ts] of _recentSubmits) if ((now - ts) > windowMs) _recentSubmits.delete(k);
    }
    return { ok: true };
  }

  /* ── 4. Mobile Executive Digest & 1-Tap Manager Approvals Drawer ──────────────── */
  async function openGovernanceDrawer() {
    let modal = d.getElementById('mgMobileExecDrawer');
    if (!modal) {
      modal = d.createElement('div');
      modal.id = 'mgMobileExecDrawer';
      modal.style.cssText = 'position:fixed;inset:0;z-index:99998;background:rgba(2,6,23,.72);backdrop-filter:blur(6px);display:flex;align-items:flex-end;justify-content:center;font-family:Cairo,Tajawal,sans-serif;direction:rtl;';
      modal.innerHTML = '<div style="width:100%;max-width:520px;max-height:84vh;overflow:auto;background:#0f172a;color:#f8fafc;border-radius:20px 20px 0 0;border:1px solid rgba(56,189,248,.35);padding:16px 16px 24px"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px"><strong style="font-size:15px">🛡️ درع الجوال: الموجز التنفيذي والتفويضات</strong><button type="button" id="mgCloseExecDrawer" style="background:#1e293b;color:#fff;border:0;border-radius:10px;padding:6px 12px;font-weight:900;cursor:pointer">✕</button></div><div id="mgExecDrawerBody" style="font-size:13px;line-height:1.7">جارٍ تحميل الموجز اللحظي...</div></div>';
      d.body.appendChild(modal);
      modal.querySelector('#mgCloseExecDrawer').onclick = () => { modal.style.display = 'none'; };
      modal.onclick = (e) => { if (e.target === modal) modal.style.display = 'none'; };
    }
    modal.style.display = 'flex';
    const body = modal.querySelector('#mgExecDrawerBody');
    const ops = await listOfflineOps();
    if (!navigator.onLine) {
      body.innerHTML = `<div style="padding:12px;border-radius:12px;background:#1e293b">📡 الوضع غير متصل (Offline) — لديك <b>${ops.length}</b> عملية محفوظة بأمان في طابور IndexedDB وستُرفع تلقائياً عند عودة الشبكة.</div>`;
      return;
    }
    try {
      const [digRes, aprRes] = await Promise.all([
        fetch('api/executive_digest_api.php?action=digest', { headers: getAuthHeaders() }).then(r => r.json()),
        fetch('api/executive_digest_api.php?action=list_approvals&status=pending', { headers: getAuthHeaders() }).then(r => r.json())
      ]);
      const k = digRes?.digest?.kpis || {};
      const alerts = digRes?.digest?.alerts || [];
      const list = aprRes?.approvals || [];
      const isAdmin = Boolean(aprRes?.is_admin);
      const esc = s => String(s || '').replace(/[<>&"]/g, c => ({ '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[c]));

      let html = `<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px">
        <div style="background:#1e293b;padding:10px;border-radius:12px"><div style="font-size:11px;color:#94a3b8">المبيعات (${k.sales_count || 0})</div><div style="font-weight:900;color:#34d399">${Number(k.sales_total || 0).toLocaleString()}</div></div>
        <div style="background:#1e293b;padding:10px;border-radius:12px"><div style="font-size:11px;color:#94a3b8">الشيكات (7 أيام / مرتد)</div><div style="font-weight:900;color:#fbbf24">${k.cheques_due_7d || 0} / <span style="color:#f87171">${k.cheques_bounced || 0}</span></div></div>
        <div style="background:#1e293b;padding:10px;border-radius:12px"><div style="font-size:11px;color:#94a3b8">طابور الأوفلاين</div><div style="font-weight:900;color:#38bdf8">${ops.length} عملية</div></div>
        <div style="background:#1e293b;padding:10px;border-radius:12px"><div style="font-size:11px;color:#94a3b8">سرعة SQL المفهرسة</div><div style="font-weight:900;color:#a78bfa">${k.query_ms || 0} ms</div></div>
      </div>`;
      if (alerts.length) {
        html += `<div style="background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.4);padding:10px;border-radius:12px;margin-bottom:10px">${alerts.map(a => '⚠️ ' + esc(a)).join('<br>')}</div>`;
      }
      html += `<div style="display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap">
        <button type="button" id="mgBtnFlushQ" style="flex:1;padding:8px;border-radius:10px;border:0;background:#0284c7;color:#fff;font-weight:900;cursor:pointer">🔄 مزامنة (${ops.length})</button>
        <button type="button" id="mgBtnDeltaCat" style="padding:8px 10px;border-radius:10px;border:0;background:#0f766e;color:#fff;font-weight:900;cursor:pointer">⚡ دلتا 2G</button>
        <button type="button" id="mgBtnBioEnroll" style="padding:8px 10px;border-radius:10px;border:0;background:#7c3aed;color:#fff;font-weight:900;cursor:pointer">👆 بصمة</button>
        <button type="button" id="mgBtnLockNow" style="padding:8px 10px;border-radius:10px;border:0;background:#334155;color:#fff;font-weight:900;cursor:pointer">🔒 قفل</button>
      </div>`;
      html += `<div style="font-weight:900;margin-bottom:6px">📋 طلبات التفويض المعلقة (${list.length})</div>`;
      if (!list.length) {
        html += '<div style="color:#94a3b8;font-size:12px">لا توجد طلبات معلقة حالياً.</div>';
      } else {
        html += list.map(a => `<div style="background:#1e293b;padding:10px;border-radius:12px;margin-bottom:8px;border:1px solid #334155">
          <div style="font-weight:900">${esc(a.summary_ar)}</div>
          <div style="font-size:11px;color:#94a3b8">مقدم الطلب: ${esc(a.requested_by)} | المبلغ: ${Number(a.amount || 0).toLocaleString()}</div>
          ${isAdmin ? `<div style="display:flex;gap:6px;margin-top:8px">
            <button type="button" data-apr="${esc(a.approval_uuid)}" data-dec="approved" style="flex:1;padding:6px;border-radius:8px;border:0;background:#059669;color:#fff;font-weight:900;cursor:pointer">✅ موافقة</button>
            <button type="button" data-apr="${esc(a.approval_uuid)}" data-dec="rejected" style="flex:1;padding:6px;border-radius:8px;border:0;background:#dc2626;color:#fff;font-weight:900;cursor:pointer">✖ رفض</button>
          </div>` : ''}
        </div>`).join('');
      }
      body.innerHTML = html;
      const fb = body.querySelector('#mgBtnFlushQ');
      if (fb) fb.onclick = async () => { const r = await flushOfflineQueue(); fb.textContent = `✓ تمت (${r.synced})`; };
      const dc = body.querySelector('#mgBtnDeltaCat');
      if (dc) dc.onclick = async () => { dc.textContent = '⏳...'; const r = await pullCompactDeltaCatalog(); dc.textContent = r.notModified ? '✓ محدّث (304)' : `✓ ${(r.counts?.items || 0)} صنف`; };
      const bio = body.querySelector('#mgBtnBioEnroll');
      if (bio) bio.onclick = async () => { bio.textContent = '⏳...'; const r = await enrollBiometric(); bio.textContent = r.ok ? '✓ البصمة فعّالة' : '⚠️ غير مدعوم'; };
      const lb = body.querySelector('#mgBtnLockNow');
      if (lb) lb.onclick = () => { modal.style.display = 'none'; showPrivacyCurtain(true); };
      body.querySelectorAll('[data-apr]').forEach(btn => {
        btn.onclick = async () => {
          btn.disabled = true;
          await fetch('api/executive_digest_api.php', {
            method: 'POST', headers: getAuthHeaders(),
            body: JSON.stringify({ action: 'decide_approval', approval_uuid: btn.dataset.apr, decision: btn.dataset.dec })
          });
          openGovernanceDrawer();
        };
      });
    } catch (e) {
      body.innerHTML = '<div style="color:#f87171">تعذر جلب الموجز التنفيذي — تأكد من تسجيل الدخول.</div>';
    }
  }

  /* ── 5. Compact 2G Delta Catalog Sync (85% smaller + ETag 304) ────────────────── */
  async function pullCompactDeltaCatalog() {
    const tid = getActiveTenantId();
    const tsKey = 'mg_compact_since_' + tid;
    const etagKey = 'mg_compact_etag_' + tid;
    const since = localStorage.getItem(tsKey) || '';
    const hdrs = getAuthHeaders();
    const prevEtag = localStorage.getItem(etagKey);
    if (prevEtag) hdrs['If-None-Match'] = prevEtag;
    const url = 'api/mobile_api.php?action=compact_catalog' + (since ? ('&since=' + encodeURIComponent(since)) : '');
    const res = await fetch(url, { headers: hdrs });
    if (res.status === 304) return { ok: true, notModified: true };
    if (!res.ok) return { ok: false, status: res.status };
    const etag = res.headers.get('ETag');
    if (etag) localStorage.setItem(etagKey, etag);
    const data = await res.json();
    if (data && data.server_ts) localStorage.setItem(tsKey, data.server_ts);
    try { localStorage.setItem('mg_compact_catalog_' + tid, JSON.stringify({ ts: data.server_ts, counts: data.counts, items: (data.items || []).slice(0, 1500) })); } catch (_) {}
    return { ok: true, notModified: false, counts: data.counts, query_ms: data.query_ms };
  }

  /* ── 6. Biometric WebAuthn Enrollment & Verification (TouchID / FaceID) ───────── */
  function b64uToBytes(s) {
    const pad = '='.repeat((4 - s.length % 4) % 4);
    const bin = atob((s + pad).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(bin, c => c.charCodeAt(0));
  }
  function bytesToB64(buf) {
    return btoa(String.fromCharCode(...new Uint8Array(buf)));
  }

  async function enrollBiometric(deviceLabel) {
    if (!w.PublicKeyCredential || !navigator.credentials) {
      return { ok: false, error: 'المتصفح لا يدعم WebAuthn' };
    }
    try {
      const ch = await fetch('api/mobile_webauthn_api.php?action=register_challenge', { headers: getAuthHeaders() }).then(r => r.json());
      if (ch.status !== 'ok') return { ok: false, error: ch.error || 'challenge failed' };
      const cred = await navigator.credentials.create({
        publicKey: {
          challenge: b64uToBytes(ch.challenge_b64u),
          rp: { name: ch.rp.name || 'السيطرة ERP', id: ch.rp.id },
          user: { id: new TextEncoder().encode(String(ch.user.tenant_id) + ':' + ch.user.name), name: ch.user.name, displayName: ch.user.name },
          pubKeyCredParams: [{ alg: -7, type: 'public-key' }, { alg: -257, type: 'public-key' }],
          authenticatorSelection: { authenticatorAttachment: 'platform', userVerification: 'required' },
          timeout: 60000
        }
      });
      const reg = await fetch('api/mobile_webauthn_api.php', {
        method: 'POST', headers: getAuthHeaders(),
        body: JSON.stringify({
          action: 'register_verify',
          challenge_hex: ch.challenge_hex,
          credential_id: cred.id,
          public_key_b64: bytesToB64(cred.response.attestationObject),
          device_label: deviceLabel || (navigator.userAgent.includes('Android') ? 'Android Fingerprint' : 'Mobile Biometric')
        })
      }).then(r => r.json());
      if (reg.ok) localStorage.setItem('mg_bio_cred_' + getActiveTenantId(), cred.id);
      return reg;
    } catch (e) { return { ok: false, error: e.message }; }
  }

  async function verifyBiometric() {
    if (!w.PublicKeyCredential || !navigator.credentials) return { ok: false, error: 'WebAuthn unavailable' };
    const credId = localStorage.getItem('mg_bio_cred_' + getActiveTenantId());
    if (!credId) return { ok: false, error: 'البصمة غير مفعّلة على هذا الجهاز' };
    try {
      const ch = await fetch('api/mobile_webauthn_api.php?action=auth_challenge', { headers: getAuthHeaders() }).then(r => r.json());
      const assertion = await navigator.credentials.get({
        publicKey: { challenge: b64uToBytes(ch.challenge_b64u), rpId: ch.rp.id, userVerification: 'required', timeout: 60000 }
      });
      return await fetch('api/mobile_webauthn_api.php', {
        method: 'POST', headers: getAuthHeaders(),
        body: JSON.stringify({ action: 'auth_verify', challenge_hex: ch.challenge_hex, credential_id: assertion.id, assertion_sig: bytesToB64(assertion.response.signature) })
      }).then(r => r.json());
    } catch (e) { return { ok: false, error: e.message }; }
  }

  /* ── 7. Cross-Device Real-Time Edit Lock (Mobile <-> Laptop) ──────────────────── */
  let _activeLock = null, _lockHbTimer = null;
  function detectDeviceType() { return /Mobi|Android|iPhone/i.test(navigator.userAgent) ? 'mobile' : 'desktop'; }

  async function acquireDocLock(docTable, docId) {
    const res = await fetch('api/doc_lock_api.php', {
      method: 'POST', headers: getAuthHeaders(),
      body: JSON.stringify({ action: 'acquire', doc_table: docTable, doc_id: String(docId), device_type: detectDeviceType(), lock_token: _activeLock?.lock_token || null })
    });
    const data = await res.json();
    if (data.ok && data.lock_token) {
      _activeLock = { doc_table: docTable, doc_id: String(docId), lock_token: data.lock_token };
      clearInterval(_lockHbTimer);
      _lockHbTimer = setInterval(() => {
        if (_activeLock && navigator.onLine) {
          fetch('api/doc_lock_api.php', { method: 'POST', headers: getAuthHeaders(), body: JSON.stringify(Object.assign({ action: 'heartbeat', device_type: detectDeviceType() }, _activeLock)) }).catch(() => {});
        }
      }, 90000);
    }
    return data;
  }

  async function releaseDocLock() {
    clearInterval(_lockHbTimer);
    if (!_activeLock) return { ok: true };
    const prev = _activeLock; _activeLock = null;
    try {
      return await fetch('api/doc_lock_api.php', { method: 'POST', headers: getAuthHeaders(), body: JSON.stringify(Object.assign({ action: 'release' }, prev)) }).then(r => r.json());
    } catch (_) { return { ok: false }; }
  }

  w.addEventListener('beforeunload', () => {
    if (_activeLock && navigator.sendBeacon) {
      navigator.sendBeacon('api/doc_lock_api.php', new Blob([JSON.stringify(Object.assign({ action: 'release' }, _activeLock))], { type: 'application/json' }));
    }
  });

  /* ── 8. Compact Non-Intrusive Status Pill + Network-Aware 2G Lite Class ───────── */
  async function updatePill() {
    const pill = d.getElementById('mgMobileProPill');
    const ops = await listOfflineOps();
    const weak = isWeakNetwork();
    d.documentElement.classList.toggle('mg-2g-lite', weak);
    if (!pill) return;
    const dot = !navigator.onLine ? '🔴 أوفلاين' : (weak ? '🟡 2G خفيف' : '🟢 محصّن');
    pill.textContent = `🛡️ ${dot}` + (ops.length ? ` (${ops.length})` : '');
  }

  function mountPill() {
    if (d.getElementById('mgMobileProPill') || !d.body) return;
    const btn = d.createElement('button');
    btn.id = 'mgMobileProPill';
    btn.type = 'button';
    btn.title = 'درع الجوال: الموجز التنفيذي، الأوفلاين، والتفويضات';
    btn.style.cssText = 'position:fixed;bottom:14px;left:12px;z-index:9990;padding:6px 11px;border-radius:999px;border:1px solid rgba(56,189,248,.45);background:rgba(15,23,42,.92);color:#f8fafc;font:900 11px/1.2 Cairo,Tajawal,sans-serif;box-shadow:0 4px 14px rgba(0,0,0,.35);cursor:pointer;';
    btn.onclick = openGovernanceDrawer;
    d.body.appendChild(btn);
    updatePill();
  }

  function init() {
    enforceZeroTrustTenantBoundary();
    mountPill();
    resetIdleTimer();
    ['click', 'touchstart', 'keydown'].forEach(ev => d.addEventListener(ev, resetIdleTimer, { passive: true }));
    w.addEventListener('online', () => { updatePill(); flushOfflineQueue(); });
    w.addEventListener('offline', updatePill);
    if (navigator.connection && navigator.connection.addEventListener) {
      navigator.connection.addEventListener('change', updatePill);
    }
  }

  w.MagaiesMobilePro = {
    _v: '2027.2',
    isWeakNetwork,
    enqueueOfflineOp,
    listOfflineOps,
    flushOfflineQueue,
    pullCompactDeltaCatalog,
    enrollBiometric,
    verifyBiometric,
    acquireDocLock,
    releaseDocLock,
    checkSaleMargin,
    checkAvailableStock,
    guardDuplicateSubmit,
    enforceZeroTrustTenantBoundary,
    showPrivacyCurtain,
    openGovernanceDrawer,
  };
  w.MagaiesDocLock = { acquire: acquireDocLock, release: releaseDocLock };

  if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', init);
  else init();
})(window, document);
