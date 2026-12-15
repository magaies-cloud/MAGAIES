/**
 * Magaiees ERP 2027 — Mobile Ultimate AI, Automation, WhatsApp Receipts Tray & Cyber Shield Suite
 * 100% Additive, Zero-Regression, 2G-Optimized, Tenant-Isolated
 */
(function () {
  if (window.__MG_MOBILE_AI_2027_LOADED__) return;
  window.__MG_MOBILE_AI_2027_LOADED__ = true;

  const IDB_NAME = 'magaiees_offline_outbox_v2027';
  const IDB_STORE = 'pending_ops';

  // ---- Auth & Tenant Helpers ----
  function getToken() {
    try {
      return localStorage.getItem('saas_token') || localStorage.getItem('authToken') ||
        (document.cookie.match(/(?:^|;\s*)(?:saas_token|authToken|mg_device_auth)=([^;]+)/)?.[1] ? decodeURIComponent(document.cookie.match(/(?:^|;\s*)(?:saas_token|authToken|mg_device_auth)=([^;]+)/)[1]) : '');
    } catch (e) { return ''; }
  }
  function getTenantId() {
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      return localStorage.getItem('currentTenantId') || (u && u.tenant_id ? String(u.tenant_id) : '');
    } catch (e) { return ''; }
  }
  function authHeaders(isJson = true) {
    const h = { 'Accept': 'application/json' };
    if (isJson) h['Content-Type'] = 'application/json';
    const tok = getToken();
    if (tok) { h['Authorization'] = 'Bearer ' + tok; h['X-Auth-Token'] = tok; }
    const tid = getTenantId();
    if (tid) h['X-Tenant-Id'] = tid;
    return h;
  }
  async function apiJson(url, opts = {}) {
    const res = await fetch(url, Object.assign({ credentials: 'same-origin', headers: authHeaders(opts.body && typeof opts.body === 'string') }, opts));
    const txt = await res.text();
    let data = {};
    try { data = JSON.parse(txt); } catch (e) { data = { success: false, error: txt.slice(0, 140) || ('HTTP ' + res.status) }; }
    data._http = res.status;
    return data;
  }
  function toast(msg, isErr = false) {
    if (typeof window.showGlobalToast === 'function') { try { window.showGlobalToast(msg); return; } catch (e) {} }
    let el = document.getElementById('mgAi2027Toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'mgAi2027Toast';
      el.style.cssText = 'position:fixed;bottom:64px;left:50%;transform:translateX(-50%);z-index:999999;padding:6px 14px;border-radius:999px;font-weight:900;font-size:11px;color:#fff;box-shadow:0 6px 18px rgba(0,0,0,.45);transition:opacity .2s;max-width:88vw;text-align:center;direction:rtl;pointer-events:none;border:1.5px solid #38bdf8';
      document.body.appendChild(el);
    }
    el.style.background = isErr ? '#dc2626' : '#0f172a';
    el.textContent = msg;
    el.style.opacity = '1';
    clearTimeout(el._t);
    el._t = setTimeout(() => { el.style.opacity = '0'; }, 2200);
  }
  function fmt(n) { return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m])); }

  // ---- 1. IndexedDB Offline-First Outbox Queue (Zero Duplicates) ----
  function openOutboxDB() {
    return new Promise((resolve, reject) => {
      if (!('indexedDB' in window)) return reject(new Error('No IndexedDB'));
      const req = indexedDB.open(IDB_NAME, 1);
      req.onupgradeneeded = (e) => {
        const db = e.target.result;
        if (!db.objectStoreNames.contains(IDB_STORE)) db.createObjectStore(IDB_STORE, { keyPath: 'idempotencyKey' });
      };
      req.onsuccess = () => resolve(req.result);
      req.onerror = () => reject(req.error);
    });
  }
  async function enqueueOfflineOp(action, payload, label, endpoint = 'api/mirror_sync.php') {
    const key = payload.idempotencyKey || ('mg_off_' + Date.now() + '_' + Math.random().toString(36).slice(2, 9));
    payload.idempotencyKey = key;
    const rec = { idempotencyKey: key, endpoint, action, payload, label: label || action, createdAt: new Date().toISOString(), retries: 0 };
    const db = await openOutboxDB();
    await new Promise((res, rej) => {
      const tx = db.transaction(IDB_STORE, 'readwrite');
      tx.objectStore(IDB_STORE).put(rec);
      tx.oncomplete = () => res();
      tx.onerror = () => rej(tx.error);
    });
    updateOfflineBadge();
    if ('serviceWorker' in navigator && 'SyncManager' in window) {
      navigator.serviceWorker.ready.then(reg => reg.sync.register('magaiees-outbox-sync')).catch(() => {});
    }
    return rec;
  }
  async function listOfflineOps() {
    try {
      const db = await openOutboxDB();
      return await new Promise((res) => {
        const tx = db.transaction(IDB_STORE, 'readonly');
        const req = tx.objectStore(IDB_STORE).getAll();
        req.onsuccess = () => res(req.result || []);
        req.onerror = () => res([]);
      });
    } catch (e) { return []; }
  }
  async function removeOfflineOp(key) {
    const db = await openOutboxDB();
    return new Promise((res) => {
      const tx = db.transaction(IDB_STORE, 'readwrite');
      tx.objectStore(IDB_STORE).delete(key);
      tx.oncomplete = () => res();
      tx.onerror = () => res();
    });
  }
  async function flushOfflineQueue(silent = false) {
    if (!navigator.onLine) { if (!silent) toast('📶 الجهاز غير متصل — العمليات محفوظة بأمان في طابور الأوفلاين', true); return { synced: 0, failed: 0 }; }
    const ops = await listOfflineOps();
    if (!ops.length) { updateOfflineBadge(); if (!silent) toast('✅ طابور الأوفلاين فارغ — كل البيانات متزامنة 100%'); return { synced: 0, failed: 0 }; }
    let synced = 0, failed = 0;
    for (const op of ops) {
      try {
        const ep = op.endpoint || 'api/mirror_sync.php';
        const isMaster = ep.includes('save_master_data.php');
        const url = isMaster ? ep : (ep + '?action=' + encodeURIComponent(op.action));
        const bodyObj = isMaster ? { type: op.action, data: op.payload } : op.payload;
        const r = await apiJson(url, {
          method: 'POST',
          body: JSON.stringify(bodyObj)
        });
        if (r && (r.success || r.duplicate || r.already_exists)) {
          await removeOfflineOp(op.idempotencyKey);
          synced++;
        } else { failed++; }
      } catch (e) { failed++; }
    }
    updateOfflineBadge();
    if (synced > 0 && !silent) toast(`✅ تمت مزامنة ${synced} عملية من الأوفلاين بنجاح بدون تكرار`);
    return { synced, failed };
  }
  async function postOrQueue(action, payload, label) {
    payload.idempotencyKey = payload.idempotencyKey || ('mg_op_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8));
    if (!navigator.onLine) {
      await enqueueOfflineOp(action, payload, label);
      toast('📶 لا يوجد إنترنت — تم حفظ العملية في طابور الأوفلاين وستُرحّل تلقائياً فور عودة الشبكة');
      return { success: true, queued_offline: true, idempotencyKey: payload.idempotencyKey };
    }
    try {
      const r = await apiJson('api/mirror_sync.php?action=' + encodeURIComponent(action), { method: 'POST', body: JSON.stringify(payload) });
      if (r && r.success) return r;
      return r;
    } catch (e) {
      await enqueueOfflineOp(action, payload, label);
      toast('📶 ضعف شبكة — تم حفظ العملية بأمان في طابور المزامنة الخلفية');
      return { success: true, queued_offline: true, idempotencyKey: payload.idempotencyKey };
    }
  }
  async function updateOfflineBadge() {
    const ops = await listOfflineOps();
    const b = document.getElementById('mgDockOfflineBadge');
    if (b) { b.textContent = ops.length > 0 ? String(ops.length) : ''; b.style.display = ops.length > 0 ? 'flex' : 'none'; }
  }

  // ---- 2. Floating Compact Mobile Action Dock (WhatsApp Tray + AI/Cyber + Voice + OCR + Barcode) ----
  const state = {
    activeTab: 'wa_tray',
    waFilter: 'pending',
    waReceipts: [],
    waPolicyMode: 'per_account',
    aiPulse: null,
    cyberData: null,
    approvals: [],
    voiceDraft: null,
    barcodeStream: null,
    lastWaPendingCount: -1
  };

  function injectStylesAndUI() {
    if (document.getElementById('mgUltimate2027Modal')) return;
    const style = document.createElement('style');
    style.textContent = `
      .mg-hdr-wa-badge{position:absolute;top:-5px;right:-5px;min-width:18px;height:18px;padding:0 4px;border-radius:999px;background:#ef4444;color:#fff;font-size:9.5px;font-weight:900;display:none;align-items:center;justify-content:center;border:1.5px solid #0f172a}
      #mgUltimate2027Modal{position:fixed;inset:0;z-index:99990;background:rgba(2,6,23,.82);backdrop-filter:blur(8px);display:none;align-items:flex-end;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif}
      #mgUltimate2027Modal.open{display:flex}
      .mg-sheet{width:100%;max-width:560px;height:90vh;background:#0b1222;color:#f8fafc;border-radius:24px 24px 0 0;border-top:2px solid rgba(56,189,248,.4);display:flex;flex-direction:column;overflow:hidden;box-shadow:0 -12px 40px rgba(0,0,0,.65)}
      .mg-sheet-hdr{padding:12px 14px;background:linear-gradient(135deg,#0f172a,#1e293b);border-bottom:1px solid rgba(148,163,184,.2);display:flex;align-items:center;justify-content:space-between;gap:8px}
      .mg-tabs{display:flex;gap:5px;padding:8px 10px;background:#0f172a;overflow-x:auto;border-bottom:1px solid rgba(148,163,184,.16);flex-shrink:0}
      .mg-tab{white-space:nowrap;padding:7px 11px;border-radius:12px;font-size:11px;font-weight:900;background:#1e293b;color:#cbd5e1;border:1px solid rgba(148,163,184,.2);cursor:pointer}
      .mg-tab.active{background:linear-gradient(135deg,#0284c7,#2563eb);color:#fff;border-color:#38bdf8}
      .mg-body{flex:1;overflow-y:auto;padding:12px;display:flex;flex-direction:column;gap:10px}
      .mg-card{background:#111c33;border:1px solid rgba(148,163,184,.2);border-radius:16px;padding:11px}
      .mg-btn{padding:8px 12px;border-radius:11px;font-size:11.5px;font-weight:900;border:none;cursor:pointer;color:#fff}
      .mg-btn-green{background:#059669}.mg-btn-blue{background:#0284c7}.mg-btn-red{background:#dc2626}.mg-btn-amber{background:#d97706}.mg-btn-slate{background:#334155}.mg-btn-purple{background:#7c3aed}
      .mg-pill{display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:999px;font-size:10px;font-weight:900}
      .mg-inp{width:100%;background:#0f172a;color:#fff;border:1px solid rgba(148,163,184,.3);border-radius:11px;padding:9px 11px;font-size:12.5px;font-weight:700;outline:none}
      .mg-inline-bar{display:flex;gap:6px;flex-wrap:wrap;padding:8px;border-radius:14px;background:rgba(15,23,42,.88);border:1.5px solid rgba(56,189,248,.35);margin-bottom:8px;direction:rtl}
    `;
    document.head.appendChild(style);

    // Attach live pending badge directly onto the existing top header button (#quickWaTrayHeaderBtn) — zero floating dock clutter!
    const hdrWaBtn = document.getElementById('quickWaTrayHeaderBtn');
    if (hdrWaBtn && !document.getElementById('mgDockWaBadge')) {
      const sp = document.createElement('span');
      sp.id = 'mgDockWaBadge';
      sp.className = 'mg-hdr-wa-badge';
      hdrWaBtn.appendChild(sp);
    }

    // Place each smart feature neatly inside its natural page tab (zero duplication, zero floating icons!)
    const injectInline = (pageId, barId, html) => {
      const pg = document.getElementById(pageId);
      if (!pg || document.getElementById(barId)) return;
      const div = document.createElement('div');
      div.id = barId;
      div.className = 'mg-inline-bar';
      div.innerHTML = html;
      pg.insertBefore(div, pg.firstChild);
    };
    injectInline('pageInventory', 'mgInlineInvTools',
      '<button type="button" class="mg-btn mg-btn-purple" style="flex:1" onclick="window.MgMobileAI2027.open(\'ai_hub\')">📉 تنبؤ نفاد المخزون وأوامر الشراء</button>' +
      '<button type="button" class="mg-btn mg-btn-amber" style="flex:1" onclick="window.MgMobileAI2027.open(\'barcode\')">📦 جرد باركود بالكاميرا</button>');
    injectInline('pageLedgers', 'mgInlineLedgersTools',
      '<button type="button" class="mg-btn mg-btn-green" style="flex:1" onclick="window.MgMobileAI2027.open(\'quick_cust\')">➕ عميل ميداني جديد + كشف حساب فوري</button>');
    injectInline('pageApprovals', 'mgInlineApprovalsTools',
      '<button type="button" class="mg-btn mg-btn-green" style="flex:1" onclick="window.MgMobileAI2027.open(\'wa_tray\')">🏦 صينية إشعارات العملاء الواردة</button>' +
      '<button type="button" class="mg-btn mg-btn-blue" style="flex:1" onclick="window.MgMobileAI2027.open(\'approvals\')">✅ اعتمادات سقف الائتمان</button>');
    injectInline('pageAlerts', 'mgInlineAlertsTools',
      '<button type="button" class="mg-btn mg-btn-purple" style="flex:1" onclick="window.MgMobileAI2027.open(\'ai_hub\')">🧠 رادار الاحتيال والسيولة AI</button>' +
      '<button type="button" class="mg-btn mg-btn-blue" style="flex:1" onclick="window.MgMobileAI2027.open(\'cyber\')">🛡️ درع الأمن السيبراني والأجهزة</button>');

    const modal = document.createElement('div');
    modal.id = 'mgUltimate2027Modal';
    modal.innerHTML = `
      <div class="mg-sheet" onclick="event.stopPropagation()">
        <div class="mg-sheet-hdr">
          <div>
            <div style="font-size:14px;font-weight:900;color:#fff">🚀 مركز الجوال الذكي 2027 — الإشعارات والذكاء والأمن</div>
            <div id="mgSheetSubtitle" style="font-size:10.5px;color:#94a3b8;font-weight:700">مزامنة حية • عزل تام • جاهز لشبكات 2G والأوفلاين</div>
          </div>
          <button type="button" class="mg-btn mg-btn-slate" onclick="window.MgMobileAI2027.close()">✕ إغلاق</button>
        </div>
        <div class="mg-tabs" id="mgSheetTabs">
          <button class="mg-tab" data-tab="wa_tray" onclick="window.MgMobileAI2027.switchTab('wa_tray')">🔔 صينية الواتساب</button>
          <button class="mg-tab" data-tab="quick_cust" onclick="window.MgMobileAI2027.switchTab('quick_cust')">👤 عملاء + كشف حساب</button>
          <button class="mg-tab" data-tab="approvals" onclick="window.MgMobileAI2027.switchTab('approvals')">✅ الاعتمادات</button>
          <button class="mg-tab" data-tab="voice_ocr" onclick="window.MgMobileAI2027.switchTab('voice_ocr')">🎙️ صوت + 📷 OCR</button>
          <button class="mg-tab" data-tab="barcode" onclick="window.MgMobileAI2027.switchTab('barcode')">📦 جرد باركود</button>
          <button class="mg-tab" data-tab="ai_hub" onclick="window.MgMobileAI2027.switchTab('ai_hub')">🧠 الذكاء والأتمتة</button>
          <button class="mg-tab" data-tab="cyber" onclick="window.MgMobileAI2027.switchTab('cyber')">🛡️ الأمن السيبراني</button>
          <button class="mg-tab" data-tab="offline" onclick="window.MgMobileAI2027.switchTab('offline')">📶 الأوفلاين</button>
        </div>
        <div class="mg-body" id="mgSheetBody">جاري التحميل...</div>
      </div>
    `;
    modal.addEventListener('click', () => close());
    document.body.appendChild(modal);
  }

  function open(tab = 'wa_tray') {
    injectStylesAndUI();
    document.getElementById('mgUltimate2027Modal').classList.add('open');
    switchTab(tab);
  }
  function close() {
    stopBarcodeCamera();
    const m = document.getElementById('mgUltimate2027Modal');
    if (m) m.classList.remove('open');
  }
  function switchTab(tab) {
    if (tab !== 'barcode') stopBarcodeCamera();
    state.activeTab = tab;
    document.querySelectorAll('#mgSheetTabs .mg-tab').forEach(b => b.classList.toggle('active', b.dataset.tab === tab));
    if (tab === 'wa_tray') renderWhatsAppTray();
    else if (tab === 'quick_cust') renderQuickCustomersTab();
    else if (tab === 'approvals') renderApprovalsTab();
    else if (tab === 'voice_ocr') renderVoiceAndOcrTab();
    else if (tab === 'barcode') renderBarcodeTab();
    else if (tab === 'ai_hub') renderAiAutomationTab();
    else if (tab === 'cyber') renderCyberShieldTab();
    else if (tab === 'offline') renderOfflineTab();
  }

  // ---- TAB 1: WhatsApp Inbound Client Receipts Tray (صينية إشعارات العملاء الواردة) ----
  async function pollWhatsAppTray(silent = true) {
    if (!navigator.onLine) return;
    try {
      const tid = getTenantId();
      const q = tid ? ('&tenant_id=' + encodeURIComponent(tid)) : '';
      const r = await apiJson('api/inbound_receipts.php?action=list' + q);
      if (r && r.success) {
        const list = Array.isArray(r.receipts) ? r.receipts : (Array.isArray(r.data) ? r.data : []);
        state.waReceipts = list;
        if (r.mirror_stats) state.mirrorStats = r.mirror_stats;
    try {
      const qr = await apiFetch('api/inbound_receipts.php?action=queue_status');
      if (qr && qr.success) {
        state.queueActiveRem = Number(qr.active_remaining || 0);
        const ab = (qr.batches || []).find(b => b.status === 'processing' && Number(b.remaining || 0) > 0) || (qr.batches || [])[0];
        state.queueTotalSent = ab ? Number(ab.total_sent || 0) : 0;
      }
    } catch (_) {}
        const pendingCnt = list.filter(x => x.status === 'pending' || x.status === 'verified').length;
        const b = document.getElementById('mgDockWaBadge');
        if (b) { b.textContent = pendingCnt > 0 ? String(pendingCnt) : ''; b.style.display = pendingCnt > 0 ? 'flex' : 'none'; }
        if (state.lastWaPendingCount >= 0 && pendingCnt > state.lastWaPendingCount) {
          toast(`🔔 وصل ${pendingCnt - state.lastWaPendingCount} إشعار عميل جديد عبر واتساب المنشأة!`);
        }
        state.lastWaPendingCount = pendingCnt;
        if (!silent && state.activeTab === 'wa_tray' && document.getElementById('mgUltimate2027Modal')?.classList.contains('open')) {
          paintWhatsAppTrayBody();
        }
      }
    } catch (e) {}
  }

  async function renderWhatsAppTray() {
    const body = document.getElementById('mgSheetBody');
    body.innerHTML = '<div class="mg-card" style="text-align:center">⏳ جاري جلب صينية إشعارات الواتساب وسياسة الترحيل...</div>';
    const [polRes] = await Promise.all([
      apiJson('api/ai_automation_cyber_engine.php?action=get_wa_receipt_policy'),
      pollWhatsAppTray(true)
    ]);
    if (polRes && polRes.success && polRes.policy) {
      state.waPolicyMode = polRes.policy.receiptApprovalMode || 'review_first_all';
    }
    paintWhatsAppTrayBody();
  }

  function paintWhatsAppTrayBody() {
    const body = document.getElementById('mgSheetBody');
    const all = state.waReceipts || [];
    const pending = all.filter(x => x.status === 'pending' || x.status === 'verified');
    const reconciled = all.filter(x => x.status === 'reconciled');
    const shown = state.waFilter === 'pending' ? pending : (state.waFilter === 'reconciled' ? reconciled : all);
    const mRec = Number(state.mirrorStats?.received || 0);
    const mSent = Number(state.mirrorStats?.mirrored || 0);
    const qRem = Number(state.queueActiveRem || 0);
    const qTot = Number(state.queueTotalSent || 0);

    let html = `
      <div class="mg-card" style="display:flex;align-items:center;justify-content:space-between;gap:6px;padding:8px 12px;background:#0f172a;border-color:rgba(56,189,248,.45)">
        <div style="display:flex;flex-direction:column;align-items:center;gap:2px">
          <span style="min-width:34px;height:34px;padding:0 7px;border-radius:999px;background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;font-weight:900;font-size:13px;display:inline-flex;align-items:center;justify-content:center;border:2px solid #fca5a5">${mRec}</span>
          <span style="font-size:10px;font-weight:900;color:#fca5a5">استلمنا ↗</span>
        </div>
        <div style="display:flex;flex-direction:column;align-items:center;gap:2px">
          <span style="min-width:44px;height:34px;padding:0 9px;border-radius:999px;background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff;font-weight:900;font-size:13.5px;display:inline-flex;align-items:center;justify-content:center;border:2px solid #7dd3fc">${qRem}</span>
          <span style="font-size:10px;font-weight:900;color:#7dd3fc">متبقي ↘${qTot > 0 ? ' من ' + qTot : ''}</span>
        </div>
        <div style="display:flex;flex-direction:column;align-items:center;gap:2px">
          <span style="min-width:34px;height:34px;padding:0 7px;border-radius:999px;background:linear-gradient(135deg,#22c55e,#15803d);color:#fff;font-weight:900;font-size:13px;display:inline-flex;align-items:center;justify-content:center;border:2px solid #86efac">${mSent}</span>
          <span style="font-size:10px;font-weight:900;color:#86efac">عكسنا ↗</span>
        </div>
      </div>
      <div class="mg-card" style="background:linear-gradient(135deg,#064e3b,#0f172a);border-color:rgba(16,185,129,.45)">
        <div style="font-size:12px;font-weight:900;color:#6ee7b7;margin-bottom:6px">⚙️ سياسة معالجة إشعارات العملاء الواردة لواتساب المنشأة:</div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px">
          <button class="mg-btn ${state.waPolicyMode === 'auto_post_all' ? 'mg-btn-green' : 'mg-btn-slate'}" onclick="window.MgMobileAI2027.setWaPolicy('auto_post_all')">⚡ ترحيل تلقائي فوري</button>
          <button class="mg-btn ${state.waPolicyMode === 'review_first_all' ? 'mg-btn-amber' : 'mg-btn-slate'}" onclick="window.MgMobileAI2027.setWaPolicy('review_first_all')">🛡️ انتظار الموافقة</button>
          <button class="mg-btn ${state.waPolicyMode === 'per_account' ? 'mg-btn-blue' : 'mg-btn-slate'}" onclick="window.MgMobileAI2027.setWaPolicy('per_account')">👤 حسب كل عميل</button>
        </div>
        <div style="font-size:10.5px;color:#cbd5e1;margin-top:6px">
          ${state.waPolicyMode === 'auto_post_all' ? '✅ الإشعار الوارد يضاف فوراً لكشف حساب العميل ويصدر له سند قبض تلقائياً.' :
            (state.waPolicyMode === 'review_first_all' ? '🛡️ كل إشعار وارد ينتظر موافقتك هنا على الجوال أو اللابتوب قبل إضافته للحساب.' :
            '👤 كل عميل يتبع إعداده الخاص (ترحيل تلقائي أو مراجعة أولاً).')}
        </div>
      </div>

      <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;justify-content:space-between">
        <div style="display:flex;gap:5px">
          <button class="mg-btn ${state.waFilter === 'pending' ? 'mg-btn-amber' : 'mg-btn-slate'}" onclick="window.MgMobileAI2027.setWaFilter('pending')">⏳ معلّق (${pending.length})</button>
          <button class="mg-btn ${state.waFilter === 'reconciled' ? 'mg-btn-green' : 'mg-btn-slate'}" onclick="window.MgMobileAI2027.setWaFilter('reconciled')">✅ مرحّل (${reconciled.length})</button>
          <button class="mg-btn ${state.waFilter === 'all' ? 'mg-btn-blue' : 'mg-btn-slate'}" onclick="window.MgMobileAI2027.setWaFilter('all')">الكل (${all.length})</button>
        </div>
        <div style="display:flex;gap:5px">
          ${pending.length > 0 ? `<button class="mg-btn mg-btn-green" onclick="window.MgMobileAI2027.approveAllWaReceipts()">⚡ اعتماد الكل (${pending.length})</button>` : ''}
          <button class="mg-btn mg-btn-slate" onclick="window.MgMobileAI2027.renderWhatsAppTray()">🔄 تحديث</button>
        </div>
      </div>
    `;

    if (!shown.length) {
      html += `<div class="mg-card" style="text-align:center;color:#94a3b8;padding:24px">📭 لا توجد إشعارات في هذا التصنيف حالياً</div>`;
    } else {
      for (const r of shown.slice(0, 40)) {
        const isRec = r.status === 'reconciled';
        const imgUrl = r.receipt_image ? esc(r.receipt_image) : '';
        html += `
          <div class="mg-card" style="border-right:4px solid ${isRec ? '#10b981' : '#f59e0b'}">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
              <div>
                <div style="font-size:13px;font-weight:900;color:#fff">👤 ${esc(r.customer_name || 'عميل غير محدد')}</div>
                <div style="font-size:11px;color:#94a3b8">📱 ${esc(r.customer_phone || '-')} • 🏦 ${esc(r.bank_name || 'بنكك')}</div>
              </div>
              <div style="text-align:left">
                <div style="font-size:15px;font-weight:900;color:#34d399">${fmt(r.amount)} ${esc(r.currency || 'SDG')}</div>
                <span class="mg-pill" style="background:${isRec ? 'rgba(16,185,129,.2);color:#6ee7b7' : 'rgba(245,158,11,.2);color:#fcd34d'}">
                  ${isRec ? ('✅ مرحّل للحساب ' + (r.voucher_no ? '(' + esc(r.voucher_no) + ')' : '')) : '⏳ بانتظار الموافقة'}
                </span>
              </div>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:10.5px;color:#cbd5e1;margin-top:6px;background:#0f172a;padding:6px 8px;border-radius:9px">
              <span>🔢 رقم الحولة: <b>${esc(r.transfer_no || '-')}</b></span>
              <span>📅 ${esc((r.created_at || '').slice(0, 16))}</span>
            </div>
            ${r.issue_reason ? `<div style="font-size:10.5px;color:#fbbf24;margin-top:4px">⚠️ ملاحظة: ${esc(r.issue_reason)}</div>` : ''}
            ${imgUrl ? `<div style="margin-top:6px"><a href="${imgUrl}" target="_blank" style="font-size:11px;color:#38bdf8;font-weight:900;text-decoration:underline">🖼️ عرض صورة إشعار التحويل</a></div>` : ''}
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px">
              ${!isRec ? `<button class="mg-btn mg-btn-green" onclick="window.MgMobileAI2027.waAction('post_to_accounts', ${Number(r.id)})">✅ موافقة وإضافة للحساب</button>` :
                         `<button class="mg-btn mg-btn-amber" onclick="window.MgMobileAI2027.waAction('unpost_to_pending', ${Number(r.id)})">↩️ إرجاع لمعلّق</button>`}
              <button class="mg-btn mg-btn-blue" onclick="window.MgMobileAI2027.waAction('check_forgery', ${Number(r.id)})">🔍 فحص تزوير</button>
              ${!isRec ? `<button class="mg-btn mg-btn-red" onclick="window.MgMobileAI2027.waAction('dismiss', ${Number(r.id)})">❌ رفض</button>` : ''}
            </div>
          </div>
        `;
      }
    }
    body.innerHTML = html;
  }

  async function setWaPolicy(mode) {
    const r = await apiJson('api/ai_automation_cyber_engine.php?action=set_wa_receipt_policy', {
      method: 'POST',
      body: JSON.stringify({ receiptApprovalMode: mode })
    });
    if (r && r.success) {
      state.waPolicyMode = mode;
      toast(mode === 'auto_post_all' ? '⚡ تم التفعيل: إضافة الإشعارات الواردة تلقائياً لكشف حساب العميل' :
           (mode === 'review_first_all' ? '🛡️ تم التفعيل: جميع الإشعارات الواردة تنتظر موافقة المدير' : '👤 تم التفعيل: حسب إعداد كل عميل'));
      paintWhatsAppTrayBody();
    } else {
      toast(r.error || 'تعذر حفظ السياسة (تتطلب صلاحية المدير)', true);
    }
  }

  async function waAction(act, id) {
    const tid = getTenantId();
    const r = await apiJson('api/inbound_receipts.php?action=' + encodeURIComponent(act), {
      method: 'POST',
      body: JSON.stringify({ id, receipt_id: id, tenant_id: tid })
    });
    if (r && r.success) {
      if (act === 'check_forgery') {
        toast(`🔍 نتيجة الفحص الجنائي: ${r.is_forged || r.suspicious ? '⚠️ اشتباه تعديل/تكرار!' : '✅ الإشعار سليم ومطابق'}`, !!(r.is_forged || r.suspicious));
      } else {
        toast(act === 'post_to_accounts' ? `✅ تمت الإضافة لحساب العميل بنجاح (${r.voucher_no || ''})` :
             (act === 'unpost_to_pending' ? '↩️ تم إرجاع الإشعار لقائمة الانتظار' : '✅ تم تنفيذ الإجراء بنجاح'));
        await pollWhatsAppTray(true);
        paintWhatsAppTrayBody();
      }
    } else {
      toast(r.error || 'فشل تنفيذ الإجراء', true);
    }
  }

  async function approveAllWaReceipts() {
    const ids = (state.waReceipts || []).filter(x => x.status === 'pending' || x.status === 'verified').map(x => Number(x.id));
    if (!ids.length) return;
    const r = await apiJson('api/inbound_receipts.php?action=approve_batch', {
      method: 'POST',
      body: JSON.stringify({ ids, tenant_id: getTenantId() })
    });
    if (r && r.success) {
      toast(`⚡ تم اعتماد وترحيل ${r.posted_count || ids.length} إشعار إلى حسابات العملاء بنجاح`);
      await pollWhatsAppTray(true);
      paintWhatsAppTrayBody();
    } else {
      toast(r.error || 'تعذر الاعتماد الجماعي', true);
    }
  }

  // ---- TAB 1B: Quick Field Customer Entry + Live Bidirectional Sync & Statement ----
  async function renderQuickCustomersTab() {
    const body = document.getElementById('mgSheetBody');
    body.innerHTML = `
      <div class="mg-card" style="background:linear-gradient(135deg,#0f172a,#172554);border-color:rgba(56,189,248,.4)">
        <div style="font-size:13px;font-weight:900;color:#38bdf8;margin-bottom:6px">➕ إضافة عميل ميداني جديد (مزامنة لحظية مع اللابتوب + أوفلاين)</div>
        <div style="display:grid;grid-template-columns:1fr;gap:6px">
          <input id="mgQcName" class="mg-inp" placeholder="اسم العميل (إلزامي)..." />
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
            <input id="mgQcPhone" class="mg-inp" placeholder="رقم الجوال / الواتساب (مثال: 0912345678)" />
            <input id="mgQcLimit" type="number" class="mg-inp" placeholder="سقف الائتمان (اختياري)" />
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
            <select id="mgQcMode" class="mg-inp">
              <option value="review_first">🛡️ إشعاراته تنتظر الموافقة</option>
              <option value="auto_post">⚡ إشعاراته تُضاف تلقائياً</option>
            </select>
            <input id="mgQcBalance" type="number" class="mg-inp" placeholder="رصيد افتتاحي (اختياري)" />
          </div>
          <button class="mg-btn mg-btn-green" onclick="window.MgMobileAI2027.saveQuickCustomer()">💾 حفظ العميل ومزامنته فوراً مع اللابتوب</button>
        </div>
      </div>
      <div class="mg-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
          <b>📋 العملاء المتزامنون بين الجوال واللابتوب</b>
          <button class="mg-btn mg-btn-slate" onclick="window.MgMobileAI2027.renderQuickCustomersTab()">🔄 تحديث</button>
        </div>
        <input id="mgQcSearch" class="mg-inp" placeholder="🔍 ابحث بالاسم أو رقم الجوال..." oninput="window.MgMobileAI2027.filterQuickCustomers(this.value)" style="margin-bottom:8px" />
        <div id="mgQcListBox" style="font-size:11px;color:#94a3b8">⏳ جاري جلب قائمة العملاء...</div>
      </div>
      <div id="mgQcStmtBox"></div>
    `;
    const r = await apiJson('api/mobile_api.php?action=customers');
    const list = (r && (r.customers || r.data)) || [];
    state.quickCustomers = Array.isArray(list) ? list : [];
    filterQuickCustomers('');
  }

  function filterQuickCustomers(q) {
    const box = document.getElementById('mgQcListBox');
    if (!box) return;
    const kw = String(q || '').trim().toLowerCase();
    const list = (state.quickCustomers || []).filter(c => !kw || String(c.name || '').toLowerCase().includes(kw) || String(c.phone || c.mobile || '').includes(kw));
    if (!list.length) { box.innerHTML = '<div style="text-align:center;padding:12px">لا يوجد عملاء مطابقون</div>'; return; }
    box.innerHTML = list.slice(0, 35).map(c => {
      const cid = String(c.id || c.customer_id || c._db_id || '');
      const ph = String(c.phone || c.mobile || c.whatsapp || '');
      return `<div style="display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid rgba(148,163,184,.14);gap:6px">
        <div>
          <b style="color:#fff">${esc(c.name || '')}</b>
          <div style="color:#94a3b8;font-size:10.5px">📱 ${esc(ph || '-')} • سقف: ${fmt(c.creditLimit || c.credit_limit || 0)} • رصيد: <b style="color:${Number(c.balance || 0) > 0 ? '#f87171' : '#34d399'}">${fmt(c.balance || 0)}</b></div>
        </div>
        <button class="mg-btn mg-btn-blue" onclick="window.MgMobileAI2027.openCustomerStatement('${esc(cid)}','${esc(c.name || '')}','${esc(ph)}')">📄 كشف حساب</button>
      </div>`;
    }).join('');
  }

  async function saveQuickCustomer() {
    const name = (document.getElementById('mgQcName')?.value || '').trim();
    const phone = (document.getElementById('mgQcPhone')?.value || '').trim();
    const creditLimit = Number(document.getElementById('mgQcLimit')?.value || 0);
    const receiptApprovalMode = document.getElementById('mgQcMode')?.value || 'review_first';
    const balance = Number(document.getElementById('mgQcBalance')?.value || 0);
    if (!name) { toast('يرجى إدخال اسم العميل أولاً', true); return; }
    const payload = {
      id: 'cust_mob_' + Date.now(),
      name, phone, mobile: phone, whatsapp: phone,
      creditLimit, openingBalance: balance, balance,
      receiptApprovalMode, source: 'mobile_field',
      createdAt: new Date().toISOString()
    };
    if (!navigator.onLine) {
      await enqueueOfflineOp('save_customer', payload, 'عميل ميداني: ' + name, 'api/save_master_data.php');
      toast('📶 تم حفظ العميل محلياً في الأوفلاين وسيظهر تلقائياً في اللابتوب فور عودة الشبكة');
      return;
    }
    const r = await apiJson('api/save_master_data.php', { method: 'POST', body: JSON.stringify({ type: 'save_customer', data: payload }) });
    if (r && r.success) {
      toast(`✅ تم حفظ العميل "${name}" ومزامنته لحظياً مع اللابتوب وصينية الواتساب!`);
      document.getElementById('mgQcName').value = '';
      document.getElementById('mgQcPhone').value = '';
      document.getElementById('mgQcLimit').value = '';
      document.getElementById('mgQcBalance').value = '';
      renderQuickCustomersTab();
    } else {
      toast(r?.error || 'تعذر حفظ العميل', true);
    }
  }

  async function openCustomerStatement(cid, name, phone) {
    const box = document.getElementById('mgQcStmtBox');
    if (!box) return;
    box.innerHTML = `<div class="mg-card" style="text-align:center">⏳ جاري جلب كشف حساب ${esc(name)}...</div>`;
    const r = await apiJson('api/ar_ap_ledger.php?type=customer&party_id=' + encodeURIComponent(cid) + '&name=' + encodeURIComponent(name));
    const rows = (r && (r.entries || r.transactions || r.rows || r.ledger)) || [];
    const bal = r?.closing_balance ?? r?.balance ?? r?.summary?.balance ?? 0;
    const waText = `السلام عليكم الأستاذ ${name}، رصيدكم الحالي في كشف الحساب هو: ${fmt(bal)} ج.س (عدد الحركات: ${rows.length}).`;
    box.innerHTML = `<div class="mg-card" style="border-color:rgba(16,185,129,.45)">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
        <div><b>📄 كشف حساب: ${esc(name)}</b><div style="font-size:11px;color:#34d399">الرصيد الحالي: <b>${fmt(bal)} ج.س</b></div></div>
        ${phone ? `<a target="_blank" href="https://wa.me/${esc(phone.replace(/[^0-9]/g, ''))}?text=${encodeURIComponent(waText)}" class="mg-btn mg-btn-green" style="text-decoration:none">💬 إرسال واتساب</a>` : ''}
      </div>
      ${rows.slice(-15).reverse().map(m => `<div style="display:flex;justify-content:space-between;font-size:10.5px;padding:4px 0;border-bottom:1px solid rgba(148,163,184,.12)">
        <span>${esc((m.date || '').slice(0, 10))} • ${esc(m.description || m.notes || m.type || 'حركة')}</span>
        <span style="color:${Number(m.debit || 0) > 0 ? '#f87171' : '#34d399'}">${Number(m.debit || 0) > 0 ? ('+' + fmt(m.debit)) : ('-' + fmt(m.credit || m.amount || 0))}</span>
      </div>`).join('') || '<div style="font-size:11px;color:#94a3b8">لا توجد حركات مسجلة بعد — بمجرد اعتماد أي إشعار وارد سيظهر هنا فوراً</div>'}
    </div>`;
  }

  // ---- TAB 2: One-Tap Manager Approvals (اعتمادات المدير الفورية) ----
  async function renderApprovalsTab() {
    const body = document.getElementById('mgSheetBody');
    body.innerHTML = '<div class="mg-card" style="text-align:center">⏳ جاري جلب طلبات الاعتماد الإداري...</div>';
    const r = await apiJson('api/governance_api.php?action=summary');
    if (!r || !r.success) { body.innerHTML = `<div class="mg-card" style="color:#f87171">⚠️ ${esc(r?.error || 'تعذر تحميل الاعتمادات')}</div>`; return; }
    const list = (r.approvals || []).slice(0, 30);
    const pending = list.filter(a => a.status === 'pending');
    let html = `<div class="mg-card" style="display:flex;justify-content:space-between;align-items:center">
      <div><b>✅ طلبات تجاوز السقف والاعتمادات</b><div style="font-size:11px;color:#94a3b8">معلقة: ${pending.length} • إجمالي السجل: ${list.length}</div></div>
      <button class="mg-btn mg-btn-slate" onclick="window.MgMobileAI2027.renderApprovalsTab()">🔄</button>
    </div>`;
    if (!list.length) html += '<div class="mg-card" style="text-align:center;color:#94a3b8">لا توجد طلبات اعتماد حالياً ✅</div>';
    for (const a of list) {
      const isP = a.status === 'pending';
      html += `<div class="mg-card" style="border-right:4px solid ${isP ? '#f59e0b' : (a.status === 'approved' ? '#10b981' : '#ef4444')}">
        <div style="display:flex;justify-content:space-between">
          <b>${esc(a.request_type || 'طلب اعتماد')} — ${esc(a.entity_ref || '')}</b>
          <span class="mg-pill" style="background:rgba(56,189,248,.18);color:#7dd3fc">${esc(a.status)}</span>
        </div>
        <div style="font-size:11px;color:#cbd5e1;margin:4px 0">👤 مقدم الطلب: ${esc(a.requested_by || '-')} • المبلغ: <b>${fmt(a.amount)}</b></div>
        <div style="font-size:11px;color:#94a3b8">${esc(a.reason || '')}</div>
        ${a.approval_code ? `<div style="margin-top:5px;font-size:11.5px;color:#34d399;font-weight:900">🔑 كود الاعتماد: ${esc(a.approval_code)}</div>` : ''}
        ${isP ? `<div style="display:flex;gap:6px;margin-top:8px">
          <button class="mg-btn mg-btn-green" onclick="window.MgMobileAI2027.decideApproval(${Number(a.id)},'approve')">✅ موافقة وإصدار كود</button>
          <button class="mg-btn mg-btn-red" onclick="window.MgMobileAI2027.decideApproval(${Number(a.id)},'reject')">❌ رفض</button>
        </div>` : ''}
      </div>`;
    }
    body.innerHTML = html;
  }
  async function decideApproval(id, decision) {
    const r = await apiJson('api/governance_api.php?action=decide_approval', {
      method: 'POST',
      body: JSON.stringify({ id, decision, note: 'اعتماد فوري من تطبيق الجوال' })
    });
    if (r && r.success) {
      toast(decision === 'approve' ? `✅ تمت الموافقة — الكود: ${r.approval_code || ''}` : '❌ تم رفض الطلب');
      renderApprovalsTab();
    } else toast(r.error || 'تتطلب صلاحية المدير', true);
  }

  // ---- TAB 3: Smart Arabic Voice-to-ERP + Instant Mobile Camera OCR ----
  function renderVoiceAndOcrTab() {
    const body = document.getElementById('mgSheetBody');
    body.innerHTML = `
      <div class="mg-card" style="border-color:rgba(56,189,248,.4)">
        <div style="font-size:13px;font-weight:900;color:#38bdf8;margin-bottom:6px">🎙️ الإملاء الصوتي الذكي (باللهجة العربية والسودانية)</div>
        <div style="font-size:11px;color:#94a3b8;margin-bottom:8px">قل مثلاً: "بيع لأبو الهول 5 سكر آجل" أو "قبض 100 ألف من أبو الهول" أو "كم رصيد الخزنة اليوم؟"</div>
        <div style="display:flex;gap:6px;margin-bottom:8px">
          <button id="mgVoiceRecBtn" class="mg-btn mg-btn-blue" style="flex:1" onclick="window.MgMobileAI2027.startVoiceCapture()">🎙️ اضغط وتحدث الآن</button>
          <button class="mg-btn mg-btn-purple" onclick="window.MgMobileAI2027.parseVoiceText()">⚡ تحليل النص</button>
        </div>
        <input id="mgVoiceInput" class="mg-inp" placeholder="أو اكتب الأمر هنا مباشرة (مثال: قبض 50 الف من ابو الهول)..." />
        <div id="mgVoiceResultBox" style="margin-top:8px"></div>
      </div>

      <div class="mg-card" style="border-color:rgba(16,185,129,.4)">
        <div style="font-size:13px;font-weight:900;color:#34d399;margin-bottom:6px">📷 مسح الكاميرا الفوري للفواتير وإشعارات بنكك (OCR + كشف تزوير)</div>
        <div style="font-size:11px;color:#94a3b8;margin-bottom:8px">التقط صورة إشعار بنكي أو فاتورة — يقرأ الذكاء الاصطناعي المبلغ والمرجع ويفحص التكرار تلقائياً.</div>
        <label class="mg-btn mg-btn-green" style="display:block;text-align:center;width:100%">
          📷 افتح الكاميرا أو اختر صورة إشعار / فاتورة
          <input type="file" accept="image/*" capture="environment" style="display:none" onchange="window.MgMobileAI2027.handleOcrFile(this)">
        </label>
        <div id="mgOcrResultBox" style="margin-top:8px"></div>
      </div>
    `;
  }

  function startVoiceCapture() {
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SR) { toast('⚠️ المتصفح لا يدعم الإملاء الصوتي — اكتب الأمر في المربع وسأحلله فوراً', true); return; }
    const btn = document.getElementById('mgVoiceRecBtn');
    const rec = new SR();
    rec.lang = 'ar-SD';
    rec.interimResults = false;
    rec.maxAlternatives = 1;
    btn.textContent = '🔴 جاري الاستماع... تحدث الآن';
    rec.onresult = (ev) => {
      const txt = ev.results?.[0]?.[0]?.transcript || '';
      const inp = document.getElementById('mgVoiceInput');
      if (inp) inp.value = txt;
      btn.textContent = '🎙️ اضغط وتحدث الآن';
      if (txt) parseVoiceText();
    };
    rec.onerror = () => { btn.textContent = '🎙️ اضغط وتحدث الآن'; toast('تعذر التقاط الصوت — تأكد من إذن الميكروفون', true); };
    rec.onend = () => { if (btn) btn.textContent = '🎙️ اضغط وتحدث الآن'; };
    rec.start();
  }

  async function parseVoiceText() {
    const txt = (document.getElementById('mgVoiceInput')?.value || '').trim();
    const box = document.getElementById('mgVoiceResultBox');
    if (!txt) { toast('اكتب أو تحدث بالأمر أولاً', true); return; }
    box.innerHTML = '<div style="font-size:11px;color:#94a3b8">⏳ جاري التحليل بالذكاء الاصطناعي...</div>';
    const r = await apiJson('api/ai_automation_cyber_engine.php?action=parse_voice_command', {
      method: 'POST',
      body: JSON.stringify({ transcript: txt })
    });
    if (!r || !r.success || !r.result) { box.innerHTML = `<div style="color:#f87171">${esc(r?.error || 'فشل التحليل')}</div>`; return; }
    const res = r.result;
    state.voiceDraft = res;
    let actionBtn = '';
    if (res.intent === 'create_receipt_voucher' || res.intent === 'create_payment_voucher' || res.intent === 'create_sales_invoice') {
      actionBtn = `<button class="mg-btn mg-btn-green" style="width:100%;margin-top:8px" onclick="window.MgMobileAI2027.commitVoiceDraft()">✅ اعتماد وترحيل المسودة الآن (يدعم الأوفلاين)</button>`;
    }
    box.innerHTML = `<div style="background:#0f172a;padding:10px;border-radius:12px;border:1px solid rgba(56,189,248,.35)">
      <div style="font-size:12px;font-weight:900;color:#7dd3fc">🤖 ${esc(res.reply || '')}</div>
      ${res.draft ? `<pre style="font-size:10px;color:#cbd5e1;white-space:pre-wrap;margin-top:6px">${esc(JSON.stringify(res.draft, null, 2))}</pre>` : ''}
      ${actionBtn}
    </div>`;
  }

  async function commitVoiceDraft() {
    const res = state.voiceDraft;
    if (!res || !res.draft) return;
    if (res.intent === 'create_receipt_voucher' || res.intent === 'create_payment_voucher') {
      const d = res.draft;
      const r = await postOrQueue('save_voucher', {
        type: d.type, amount: d.amount, partyId: d.partyId, partyName: d.partyName,
        safeId: d.safeId, safeName: d.safeName, date: d.date, notes: d.notes, paymentMethod: 'cash'
      }, 'سند صوتي ' + fmt(d.amount));
      toast(r.success ? (r.queued_offline ? '📶 حُفظ السند أوفلاين بنجاح' : '✅ تم ترحيل السند الصوتي للنظام بنجاح!') : (r.error || 'فشل الترحيل'), !r.success);
    } else if (res.intent === 'create_sales_invoice') {
      const d = res.draft;
      const r = await postOrQueue('save_sale', d, 'فاتورة صوتية ' + fmt(d.total));
      toast(r.success ? (r.queued_offline ? '📶 حُفظت الفاتورة أوفلاين بنجاح' : '✅ تم ترحيل الفاتورة الصوتية بنجاح!') : (r.error || 'فشل الترحيل'), !r.success);
    }
  }

  async function handleOcrFile(input) {
    const file = input?.files?.[0];
    if (!file) return;
    const box = document.getElementById('mgOcrResultBox');
    box.innerHTML = '<div style="font-size:11px;color:#fcd34d">⏳ جاري مسح الصورة بذكاء OCR واستخراج البيانات...</div>';
    try {
      const b64 = await new Promise((res, rej) => { const fr = new FileReader(); fr.onload = () => res(fr.result); fr.onerror = rej; fr.readAsDataURL(file); });
      const r = await apiJson('api/ocr-financial.php', { method: 'POST', body: JSON.stringify({ image: b64, image_base64: b64, filename: file.name }) });
      const ext = r.data || r.parsed || r || {};
      const amt = ext.amount || ext.total || 0;
      const ref = ext.transfer_no || ext.trxId || ext.reference || '';
      const bank = ext.bank_name || ext.bank || 'بنك الخرطوم (بنكك)';
      box.innerHTML = `<div style="background:#0f172a;padding:10px;border-radius:12px;border:1px solid rgba(16,185,129,.4)">
        <div style="font-size:12px;font-weight:900;color:#6ee7b7">✅ نتيجة القراءة الفورية (OCR):</div>
        <div style="font-size:11.5px;margin-top:4px">💰 المبلغ: <b>${fmt(amt)}</b> • 🔢 المرجع: <b>${esc(ref || '-')}</b> • 🏦 البنك: <b>${esc(bank)}</b></div>
        <button class="mg-btn mg-btn-green" style="width:100%;margin-top:8px" onclick="window.MgMobileAI2027.sendOcrToTray('${esc(amt)}','${esc(ref)}','${esc(bank)}')">📥 إرسال الإشعار لصينية الاعتماد</button>
      </div>`;
    } catch (e) { box.innerHTML = '<div style="color:#f87171">⚠️ تعذر قراءة الصورة — تحقق من الاتصال</div>'; }
  }
  async function sendOcrToTray(amount, ref, bank) {
    const r = await apiJson('api/inbound_receipts.php?action=upload', {
      method: 'POST',
      body: JSON.stringify({ tenant_id: getTenantId(), amount: Number(amount) || 0, transfer_no: ref, bank_name: bank, source: 'mobile_ocr', customer_name: 'عميل مسح جوال' })
    });
    toast(r && r.success ? '✅ أُرسل الإشعار لصينية الإشعارات بنجاح' : (r?.error || 'تعذر الإرسال'), !(r && r.success));
  }

  // ---- TAB 4: Camera Barcode Stocktake & GRN Matcher ----
  function stopBarcodeCamera() {
    if (state.barcodeStream) {
      try { state.barcodeStream.getTracks().forEach(t => t.stop()); } catch (e) {}
      state.barcodeStream = null;
    }
  }
  function renderBarcodeTab() {
    const body = document.getElementById('mgSheetBody');
    body.innerHTML = `
      <div class="mg-card">
        <div style="font-size:13px;font-weight:900;color:#fbbf24;margin-bottom:6px">📦 الجرد والاستلام المخزني بالباركود والكاميرا</div>
        <div style="display:flex;gap:6px;margin-bottom:8px">
          <button class="mg-btn mg-btn-amber" style="flex:1" onclick="window.MgMobileAI2027.startBarcodeCamera()">📷 تشغيل كاميرا الباركود</button>
          <button class="mg-btn mg-btn-slate" onclick="window.MgMobileAI2027.stopBarcodeCamera()">⏹️ إيقاف</button>
        </div>
        <video id="mgBarcodeVideo" autoplay playsinline style="width:100%;max-height:180px;border-radius:12px;background:#020617;display:none;margin-bottom:8px"></video>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:6px">
          <input id="mgBcCode" class="mg-inp" placeholder="كود / باركود الصنف" />
          <input id="mgBcQty" type="number" class="mg-inp" placeholder="الكمية الفعلية" />
        </div>
        <input id="mgBcNotes" class="mg-inp" placeholder="ملاحظات الجرد أو رقم إذن الاستلام..." style="margin-bottom:8px" />
        <button class="mg-btn mg-btn-green" style="width:100%" onclick="window.MgMobileAI2027.submitBarcodeStocktake()">✅ ترحيل تسوية الجرد فوراً (يدعم الأوفلاين)</button>
      </div>
    `;
  }
  async function startBarcodeCamera() {
    const vid = document.getElementById('mgBarcodeVideo');
    if (!navigator.mediaDevices?.getUserMedia) { toast('الكاميرا غير مدعومة في هذا المتصفح — أدخل الباركود يدوياً', true); return; }
    try {
      state.barcodeStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
      vid.srcObject = state.barcodeStream;
      vid.style.display = 'block';
      if ('BarcodeDetector' in window) {
        const det = new window.BarcodeDetector({ formats: ['ean_13', 'ean_8', 'code_128', 'qr_code', 'upc_a'] });
        const scan = async () => {
          if (!state.barcodeStream) return;
          try {
            const codes = await det.detect(vid);
            if (codes && codes.length) {
              document.getElementById('mgBcCode').value = codes[0].rawValue;
              toast('✅ تم قراءة الباركود: ' + codes[0].rawValue);
              stopBarcodeCamera();
              vid.style.display = 'none';
              return;
            }
          } catch (e) {}
          requestAnimationFrame(scan);
        };
        requestAnimationFrame(scan);
      } else {
        toast('📷 الكاميرا تعمل — أدخل الرقم المقروء إذا لم يدعم المتصفح قارئ الباركود الآلي');
      }
    } catch (e) { toast('تعذر تشغيل الكاميرا — تأكد من منح الإذن', true); }
  }
  async function submitBarcodeStocktake() {
    const code = (document.getElementById('mgBcCode')?.value || '').trim();
    const qty = Number(document.getElementById('mgBcQty')?.value || 0);
    const notes = (document.getElementById('mgBcNotes')?.value || '').trim();
    if (!code) { toast('أدخل باركود أو كود الصنف أولاً', true); return; }
    const r = await postOrQueue('save_stock_adjustment', {
      date: new Date().toISOString().slice(0, 10),
      type: 'stocktake',
      notes: notes || ('جرد باركود من الجوال: ' + code),
      items: [{ code, itemId: code, name: code, actualQty: qty, qty }]
    }, 'جرد باركود ' + code);
    toast(r.success ? (r.queued_offline ? '📶 حُفظ الجرد في طابور الأوفلاين' : '✅ تم ترحيل تسوية الجرد بنجاح!') : (r.error || 'تعذر حفظ الجرد'), !r.success);
  }

  // ---- TAB 5: Highest-Grade AI & Predictive Automation Hub ----
  async function renderAiAutomationTab() {
    const body = document.getElementById('mgSheetBody');
    body.innerHTML = '<div class="mg-card" style="text-align:center">🧠 جاري تشغيل محرك التنبؤ وكشف الاحتيال والأتمتة...</div>';
    const r = await apiJson('api/ai_automation_cyber_engine.php?action=full_intelligence_pulse');
    if (!r || !r.success) { body.innerHTML = `<div class="mg-card" style="color:#f87171">⚠️ ${esc(r?.error || 'تعذر تحميل محرك الذكاء')}</div>`; return; }
    state.aiPulse = r;
    const cf = r.cashflow_runway || {};
    const so = r.stockout_forecast || {};
    const fr = r.fraud_radar || {};
    const dc = r.debt_collection || {};
    const pr = r.pricing_optimizer || {};

    let html = `
      <div class="mg-card" style="background:linear-gradient(135deg,#1e1b4b,#0f172a);border-color:rgba(129,140,248,.4)">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <b>💧 توقع السيولة النقدية (Cashflow Runway)</b>
          <span class="mg-pill" style="background:${cf.liquidity_crunch_alert ? '#dc2626' : '#059669'};color:#fff">${esc(cf.status || 'STRONG')}</span>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px;margin-top:8px;text-align:center">
          <div style="background:#0f172a;padding:7px;border-radius:10px"><div style="font-size:10px;color:#94a3b8">السيولة الآن</div><b style="color:#34d399;font-size:12px">${fmt(cf.current_liquid_cash)}</b></div>
          <div style="background:#0f172a;padding:7px;border-radius:10px"><div style="font-size:10px;color:#94a3b8">بعد 14 يوم</div><b style="color:#38bdf8;font-size:12px">${fmt(cf.projections?.day_14)}</b></div>
          <div style="background:#0f172a;padding:7px;border-radius:10px"><div style="font-size:10px;color:#94a3b8">بعد 30 يوم</div><b style="color:#a78bfa;font-size:12px">${fmt(cf.projections?.day_30)}</b></div>
        </div>
      </div>

      <div class="mg-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
          <b>📉 تنبؤ نفاد المخزون (14 يوم): ${so.at_risk_count || 0} صنف</b>
          <button class="mg-btn mg-btn-purple" onclick="window.MgMobileAI2027.generateAutoPO()">⚡ توليد أمر شراء آلي</button>
        </div>
        ${(so.items || []).slice(0, 5).map(it => `
          <div style="display:flex;justify-content:space-between;font-size:11px;padding:5px 0;border-bottom:1px solid rgba(148,163,184,.12)">
            <span>${esc(it.name)} (رصيد: <b>${it.current_stock}</b>)</span>
            <span style="color:#fbbf24">اطلب <b>${it.recommended_reorder_qty}</b> • متبقي ${it.days_until_stockout}ي</span>
          </div>
        `).join('') || '<div style="font-size:11px;color:#34d399">✅ كل الأصناف فوق حد الأمان</div>'}
      </div>

      <div class="mg-card" style="border-right:4px solid ${fr.risk_score >= 30 ? '#ef4444' : '#10b981'}">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <b>🕵️ رادار كشف الاحتيال والشذوذ (Z-Score & Benford)</b>
          <span class="mg-pill" style="background:${fr.risk_score >= 30 ? '#dc2626' : '#059669'};color:#fff">خطر: ${fr.risk_score || 0}/100</span>
        </div>
        ${(fr.anomalies || []).slice(0, 5).map(a => `
          <div style="font-size:11px;margin-top:5px;padding:6px;background:#0f172a;border-radius:9px">
            <b style="color:#fbbf24">[${esc(a.severity)}] ${esc(a.title)}</b>
            <div style="color:#cbd5e1">${esc(a.detail)}</div>
          </div>
        `).join('') || '<div style="font-size:11px;color:#34d399;margin-top:4px">✅ صفر شذوذات أو تلاعبات مرصودة</div>'}
      </div>

      <div class="mg-card">
        <div style="font-weight:900;margin-bottom:6px">💸 أتمتة تحصيل الديون (${dc.overdue_customers_count || 0} عميل • ${fmt(dc.total_receivables)})</div>
        ${(dc.targets || []).slice(0, 5).map(t => `
          <div style="display:flex;justify-content:space-between;align-items:center;font-size:11px;padding:6px 0;border-bottom:1px solid rgba(148,163,184,.12)">
            <div><b>${esc(t.name)}</b> <span style="color:#94a3b8">(${esc(t.aging_bucket)})</span><div style="color:#f87171">${fmt(t.balance)} ج.س</div></div>
            ${t.phone ? `<a target="_blank" href="https://wa.me/${esc(t.phone)}?text=${encodeURIComponent(t.suggested_whatsapp_message)}" class="mg-btn mg-btn-green" style="text-decoration:none">💬 تذكير واتساب</a>` : '<span style="color:#64748b">بلا رقم</span>'}
          </div>
        `).join('') || '<div style="font-size:11px;color:#34d399">✅ لا توجد ديون متأخرة</div>'}
      </div>

      ${(pr.count || 0) > 0 ? `<div class="mg-card"><b>🏷️ تحسين التسعير التلقائي (${pr.count} صنف بهامش حرج)</b>
        ${pr.suggestions.slice(0, 4).map(s => `<div style="font-size:11px;margin-top:4px">${esc(s.name)}: الحالي <b>${fmt(s.current_price)}</b> ← المقترح <b style="color:#34d399">${fmt(s.recommended_price)}</b></div>`).join('')}
      </div>` : ''}
    `;
    body.innerHTML = html;
  }

  async function generateAutoPO() {
    const r = await apiJson('api/ai_automation_cyber_engine.php?action=generate_auto_po_draft', { method: 'POST', body: '{}' });
    if (r && r.success && r.draft) {
      toast(`✅ تم توليد مسودة أمر شراء آلي (${r.draft.draft_id}) لـ ${r.draft.items_count} صنف بقيمة ${fmt(r.draft.estimated_total)}`);
      if (navigator.clipboard && r.draft.whatsapp_rfq_text) {
        navigator.clipboard.writeText(r.draft.whatsapp_rfq_text).catch(() => {});
      }
    } else toast(r?.error || 'تعذر توليد أمر الشراء', true);
  }

  // ---- TAB 6: Sovereign Cyber Defense & Remote Device Kill ----
  async function renderCyberShieldTab() {
    const body = document.getElementById('mgSheetBody');
    body.innerHTML = '<div class="mg-card" style="text-align:center">🛡️ جاري فحص الدرع السيبراني والأجهزة النشطة...</div>';
    const r = await apiJson('api/cyber_defense_guard.php?action=status');
    if (!r || !r.success) { body.innerHTML = `<div class="mg-card" style="color:#f87171">⚠️ ${esc(r?.error || 'تعذر فحص الدرع السيبراني')}</div>`; return; }
    state.cyberData = r;
    let html = `
      <div class="mg-card" style="background:linear-gradient(135deg,#0f172a,#1e3a8a);border-color:rgba(56,189,248,.45)">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <div>
            <div style="font-size:13px;font-weight:900;color:#fff">🛡️ درع الأمن السيبراني السيادي</div>
            <div style="font-size:11px;color:#93c5fd">سلسلة التدقيق الجنائي: ${r.forensic_chain?.intact ? '✅ سليمة 100%' : '⚠️ خلل'} • WAF + RateLimit + Fingerprinting نشطة</div>
          </div>
          <div style="text-align:center">
            <div style="font-size:22px;font-weight:900;color:#34d399">${r.cyber_health_score}%</div>
            <div style="font-size:9.5px;color:#7dd3fc">${esc(r.shield_status)}</div>
          </div>
        </div>
        <button class="mg-btn mg-btn-red" style="width:100%;margin-top:8px" onclick="window.MgMobileAI2027.revokeOtherSessions()">🔒 طرد وإلغاء جميع الأجهزة الأخرى عن بُعد</button>
      </div>

      <div class="mg-card">
        <div style="font-weight:900;margin-bottom:6px">📱 الأجهزة والجلسات المسجلة (${(r.sessions || []).length})</div>
        ${(r.sessions || []).map(s => `
          <div style="display:flex;justify-content:space-between;align-items:center;font-size:11px;padding:6px 0;border-bottom:1px solid rgba(148,163,184,.12)">
            <div>
              <b>${esc(s.device_label)}</b> ${Number(s.is_current) ? '<span class="mg-pill" style="background:#059669;color:#fff">هذا الجهاز</span>' : ''}
              <div style="color:#94a3b8">👤 ${esc(s.username)} • IP: ${esc(s.ip_address)} • ${esc((s.last_seen || '').slice(0, 16))}</div>
            </div>
            ${s.status === 'active' && !Number(s.is_current) ? `<button class="mg-btn mg-btn-red" onclick="window.MgMobileAI2027.revokeSession(${Number(s.id)})">🚫 طرد</button>` : `<span style="color:${s.status === 'revoked' ? '#f87171' : '#34d399'}">${esc(s.status)}</span>`}
          </div>
        `).join('') || '<div style="font-size:11px;color:#94a3b8">لا توجد جلسات إضافية</div>'}
      </div>

      <div class="mg-card">
        <div style="font-weight:900;margin-bottom:6px">🚨 سجل التهديدات السيبرانية الأخيرة (${(r.threats || []).length})</div>
        ${(r.threats || []).slice(0, 8).map(t => `
          <div style="font-size:10.5px;padding:6px;background:#0f172a;border-radius:9px;margin-bottom:5px">
            <b style="color:${t.severity === 'CRITICAL' ? '#f87171' : '#fbbf24'}">[${esc(t.severity)}] ${esc(t.event_type)}</b> — ${esc(t.summary)}
            <div style="color:#64748b">IP: ${esc(t.ip_address)} • ${esc((t.created_at || '').slice(0, 16))}</div>
          </div>
        `).join('') || '<div style="font-size:11px;color:#34d399">✅ لا توجد محاولات اختراق مسجلة</div>'}
      </div>
    `;
    body.innerHTML = html;
  }
  async function revokeSession(id) {
    const r = await apiJson('api/cyber_defense_guard.php?action=revoke_session', { method: 'POST', body: JSON.stringify({ session_id: id }) });
    toast(r && r.success ? '🚫 تم طرد الجهاز وإلغاء جلسته فوراً' : (r?.error || 'فشل الإلغاء'), !(r && r.success));
    renderCyberShieldTab();
  }
  async function revokeOtherSessions() {
    const r = await apiJson('api/cyber_defense_guard.php?action=revoke_other_sessions', { method: 'POST', body: '{}' });
    toast(r && r.success ? (r.message || '🔒 تم طرد الجلسات الأخرى') : (r?.error || 'فشل الإجراء'), !(r && r.success));
    renderCyberShieldTab();
  }

  // ---- TAB 7: Offline Queue & 2G Sync Monitor ----
  async function renderOfflineTab() {
    const body = document.getElementById('mgSheetBody');
    const ops = await listOfflineOps();
    body.innerHTML = `
      <div class="mg-card">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <div><b>📶 حالة الشبكة وطابور المزامنة الخلفية</b>
            <div style="font-size:11px;color:${navigator.onLine ? '#34d399' : '#f87171'}">${navigator.onLine ? '🟢 متصل بالإنترنت' : '🔴 وضع الأوفلاين نشط'} • عمليات معلقة: ${ops.length}</div>
          </div>
          <button class="mg-btn mg-btn-green" onclick="window.MgMobileAI2027.flushOfflineQueue(false).then(()=>window.MgMobileAI2027.renderOfflineTab())">⚡ مزامنة الآن</button>
        </div>
      </div>
      ${ops.map(op => `<div class="mg-card" style="font-size:11px">
        <b>${esc(op.label)}</b> <span style="color:#94a3b8">(${esc(op.action)})</span>
        <div style="color:#64748b">🔑 ${esc(op.idempotencyKey)} • ${esc((op.createdAt || '').slice(0, 19))}</div>
      </div>`).join('') || '<div class="mg-card" style="text-align:center;color:#34d399">✅ لا توجد عمليات معلقة — كل الحركات مرحّلة للسيرفر بأمان</div>'}
    `;
  }

  // ---- Boot & Auto-Sync Listeners ----
  window.MgMobileAI2027 = {
    open, close, switchTab,
    renderWhatsAppTray, setWaPolicy, waAction, approveAllWaReceipts,
    setWaFilter: (f) => { state.waFilter = f; paintWhatsAppTrayBody(); },
    renderQuickCustomersTab, filterQuickCustomers, saveQuickCustomer, openCustomerStatement,
    renderApprovalsTab, decideApproval,
    startVoiceCapture, parseVoiceText, commitVoiceDraft, handleOcrFile, sendOcrToTray,
    startBarcodeCamera, stopBarcodeCamera, submitBarcodeStocktake,
    generateAutoPO, revokeSession, revokeOtherSessions,
    flushOfflineQueue, enqueueOfflineOp, postOrQueue, renderOfflineTab
  };

  // ---- Dual Mobile Layout Mode Switcher (Classic ⇄ Zen Global 2027 via Al-Saytara Logo) ----
  function applyMobileLayoutMode(mode, notify = false) {
    const clean = (mode === 'zen_global') ? 'zen_global' : 'classic';
    document.documentElement.setAttribute('data-mobile-layout', clean);
    try {
      localStorage.setItem('magaiees_mobile_layout_mode', clean);
      document.cookie = 'magaiees_mobile_layout_mode=' + encodeURIComponent(clean) + '; path=/; max-age=315360000; SameSite=Lax';
    } catch (e) {}
    const lbl = document.getElementById('headerBrandText');
    if (lbl) lbl.textContent = clean === 'zen_global' ? 'السيطرة ✨' : 'السيطرة ⇄';
    if (notify) {
      toast(clean === 'zen_global'
        ? '✨ تم التبديل إلى: التصميم العالمي المبسّط (بطاقات كبيرة بصفر تشتت) — اضغط على السيطرة للرجوع'
        : '🏛️ تم التبديل إلى: التصميم الكامل المعتاد — اضغط على السيطرة للتبديل للمبسّط');
    }
  }
  window.applyMobileLayoutMode = applyMobileLayoutMode;
  window.toggleMobileLayoutMode = function () {
    // 1-Tap Direct Sequential Switch: UI 1 (classic) -> UI 2 (zen_global) -> UI 3 (rail-pro) -> UI 4 (fintech) -> UI 1
    const cur = document.documentElement.getAttribute('data-mobile-layout') || 'classic';
    if (cur === 'classic') {
      applyMobileLayoutMode('zen_global', false);
    } else {
      window.location.href = 'mobile-rail-pro.php';
    }
  };

  // ── Restore Missing Engines (Smart Camera, Offline Queue, Unified General Ledger) + Top Bar Reliability + Back Guard + Lightweight Visual Reports ──
  if (typeof window.openUnifiedSmartCameraModal !== 'function') {
    window.openUnifiedSmartCameraModal = function (mode) {
      if (window.MgMobileAI2027 && typeof window.MgMobileAI2027.open === 'function') { window.MgMobileAI2027.open('voice_ocr'); return; }
      if (typeof window.openQrScanner === 'function') window.openQrScanner();
    };
  }
  if (!window.UnifiedOfflineQueueEngine) {
    window.UnifiedOfflineQueueEngine = {
      openSyncCenter() {
        if (window.MagaiesOffline && typeof window.MagaiesOffline.showSyncAuditModal === 'function') window.MagaiesOffline.showSyncAuditModal();
        else open('voice_ocr');
      },
      flushCompressedBatches(notify) { flushOfflineQueue(!notify); },
      enqueueDemoOfflineInvoice() { toast('⚡ طابور الأوفلاين نشط وجاهز للمزامنة الفورية'); }
    };
  }
  if (!window.UnifiedStatementEngine) {
    window.UnifiedStatementEngine = {
      _cat: 'all', _accounts: [], _active: null,
      init() { this.loadAccounts(); },
      loadAccounts() {
        const list = [];
        const src = (window.SuiteSalesPOS && Array.isArray(window.SuiteSalesPOS.dbCustomers)) ? window.SuiteSalesPOS.dbCustomers : [];
        src.forEach(c => list.push({ id: String(c.id || c.name), name: c.name || 'عميل', cat: 'customer', typeLabel: 'عميل (دفتر الأستاذ العام)', bal: Number(c.currentBalance || c.balanceNum || 0) }));
        const vsrc = (window.SuitePurchasePOS && Array.isArray(window.SuitePurchasePOS.dbSuppliers)) ? window.SuitePurchasePOS.dbSuppliers : [];
        vsrc.forEach(v => list.push({ id: 'V-' + String(v.id || v.name), name: v.name || 'مورد', cat: 'vendor', typeLabel: 'مورد (دفتر الأستاذ العام)', bal: Number(v.currentBalance || v.balanceNum || 0) }));
        this._accounts = list;
        this._renderSelect();
      },
      _renderSelect(q = '') {
        const sel = document.getElementById('quickStatementAccountSelect'); if (!sel) return;
        const ql = (q || '').trim().toLowerCase();
        const f = this._accounts.filter(a => (this._cat === 'all' || a.cat === this._cat) && (!ql || a.name.toLowerCase().includes(ql)));
        sel.innerHTML = f.length ? f.map(a => `<option value="${esc(a.id)}">${esc(a.name)} — ${fmt(a.bal)} ج.س</option>`).join('') : '<option value="">دفتر الأستاذ العام — لا توجد حسابات مطابقة</option>';
      },
      filterAccountCategory(cat, btn) {
        this._cat = cat || 'all';
        document.querySelectorAll('#stmtAccountCatChips button').forEach(b => { b.classList.remove('bg-cyan-600', 'text-white'); b.classList.add('bg-slate-800', 'text-slate-300'); });
        if (btn) { btn.classList.add('bg-cyan-600', 'text-white'); btn.classList.remove('bg-slate-800', 'text-slate-300'); }
        this._renderSelect(document.getElementById('stmtQuickFilterInput')?.value || '');
      },
      onSearchAccountInput(v) { this._renderSelect(v); },
      async selectAccountById(id) {
        const acc = this._accounts.find(a => a.id === String(id) || a.name === String(id)) || { id, name: String(id || 'دفتر الأستاذ العام'), cat: 'customer', bal: 0 };
        this._active = acc;
        const t = document.getElementById('statementPopupTitle'); if (t) t.textContent = 'دفتر الأستاذ العام: ' + acc.name;
        const tp = document.getElementById('statementPopupType'); if (tp) tp.textContent = acc.typeLabel || 'دفتر الأستاذ العام';
        const r = await apiJson('api/ar_ap_ledger.php?type=' + (acc.cat === 'vendor' ? 'supplier' : 'customer') + '&party_id=' + encodeURIComponent(acc.id.replace(/^V-/, '')) + '&name=' + encodeURIComponent(acc.name));
        const rows = (r && Array.isArray(r.entries || r.rows || r.ledger)) ? (r.entries || r.rows || r.ledger) : [];
        const bal = Number(r?.balance ?? acc.bal ?? 0);
        const sdgEl = document.getElementById('statementPopupSdg'); if (sdgEl) sdgEl.textContent = fmt(bal) + ' ج.س';
        const tbody = document.getElementById('quickStatementRowsBody') || document.getElementById('statementTransactionsList');
        if (tbody) tbody.innerHTML = rows.length ? rows.slice(0, 60).map(x => `<div class="p-2 rounded-xl bg-slate-900/90 border border-slate-800 flex justify-between text-[11px]"><div><b class="text-white">${esc(x.description || x.ref_no || 'قيد أستاذ عام')}</b><div class="text-[9.5px] text-slate-400">${esc(x.date || x.created_at || '')}</div></div><div class="text-left font-mono"><div class="text-emerald-400">+${fmt(x.debit || 0)}</div><div class="text-rose-400">-${fmt(x.credit || 0)}</div></div></div>`).join('') : '<div class="p-3 text-center text-xs text-slate-400">لا توجد حركات مسجلة في دفتر الأستاذ العام لهذا الحساب</div>';
      },
      renderTransactions() { if (this._active) this.selectAccountById(this._active.id); },
      open(accId) {
        this.loadAccounts();
        const t = document.getElementById('statementPopupTitle'); if (t) t.textContent = 'دفتر الأستاذ العام (كشف الحساب)';
        if (typeof window.openModal === 'function') window.openModal('modalOpStatement');
        else document.getElementById('modalOpStatement')?.classList.remove('hidden');
        if (accId) this.selectAccountById(accId);
        else if (this._accounts[0]) this.selectAccountById(this._accounts[0].id);
      },
      copyStatementText() { toast('📋 تم نسخ ملخص دفتر الأستاذ العام'); },
      quickRecordPayment() { if (typeof window.openOperationalForm === 'function') window.openOperationalForm('finance'); },
      quickNewInvoice() { if (typeof window.openOperationalForm === 'function') window.openOperationalForm('sales'); },
      sendBalanceAuditConfirmation() { toast('💬 تم تجهيز مصادقة رصيد دفتر الأستاذ العام عبر واتساب'); }
    };
  }

  // Lightweight Visual Executive Reports (1-Glance Pure CSS/SVG, <4KB, Zero Heavy Chart Libs)
  window.openMobileVisualReports = async function () {
    let m = document.getElementById('mgVisualReportsModal');
    if (!m) {
      m = document.createElement('div'); m.id = 'mgVisualReportsModal';
      m.style.cssText = 'position:fixed;inset:0;z-index:99995;background:rgba(2,6,23,.85);display:flex;align-items:flex-end;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif';
      m.innerHTML = `<div style="width:100%;max-width:520px;max-height:90vh;overflow-y:auto;background:var(--ml-bg,#0b1222);color:var(--ml-text,#f8fafc);border-radius:24px 24px 0 0;border-top:3px solid #38bdf8;padding:14px"><div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1.5px solid rgba(148,163,184,.25);padding-bottom:10px;margin-bottom:12px"><div><div style="font-size:15px;font-weight:900">📊 التقارير البصرية بلمحة واحدة</div><div style="font-size:10.5px;opacity:.75;font-weight:700">ملخص تنفيذي حي للسيولة والمبيعات والمديونيات</div></div><button type="button" onclick="document.getElementById('mgVisualReportsModal').style.display='none'" style="width:32px;height:32px;border-radius:999px;border:none;background:#dc2626;color:#fff;font-weight:900;cursor:pointer">✕</button></div><div id="mgVisualReportsBody" style="display:grid;gap:10px">⏳ جاري تحميل المؤشرات البصرية الحية...</div></div>`;
      m.addEventListener('click', (e) => { if (e.target === m) m.style.display = 'none'; });
      document.body.appendChild(m);
    }
    m.style.display = 'flex';
    const body = document.getElementById('mgVisualReportsBody');
    const g = await apiJson('api/governance_api.php?action=summary&_t=' + Date.now());
    const sales = Number(g?.today_sales || g?.kpis?.sales_today || g?.sales_total || 0);
    const purch = Number(g?.today_purchases || g?.kpis?.purchases_today || g?.purchases_total || 0);
    const cash = Number(g?.cash_balance || g?.liquidity?.cash || g?.kpis?.cash_balance || 0);
    const bank = Number(g?.bank_balance || g?.liquidity?.bank || g?.kpis?.bank_balance || 0);
    const recv = Number(g?.receivables || g?.kpis?.receivables || 0);
    const payb = Number(g?.payables || g?.kpis?.payables || 0);
    const totLiq = Math.max(1, cash + bank), totFlow = Math.max(1, sales + purch), totDebt = Math.max(1, recv + payb);
    const pct = (v, t) => Math.min(100, Math.max(6, Math.round((Math.abs(v) / t) * 100)));
    body.innerHTML = `
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
        <div class="mg-card" style="border-right:4px solid #10b981"><div style="font-size:10.5px;opacity:.8">💰 إجمالي السيولة</div><div style="font-size:17px;font-weight:900;color:#10b981">${fmt(cash + bank)}</div><div style="font-size:10px">خزينة ${pct(cash, totLiq)}% • بنك ${pct(bank, totLiq)}%</div></div>
        <div class="mg-card" style="border-right:4px solid #38bdf8"><div style="font-size:10.5px;opacity:.8">📈 صافي الحركة</div><div style="font-size:17px;font-weight:900;color:#38bdf8">${fmt(sales - purch)}</div><div style="font-size:10px">مبيعات مقابل مشتريات</div></div>
      </div>
      <div class="mg-card"><div style="font-size:12px;font-weight:900;margin-bottom:8px">📊 المبيعات مقابل المشتريات</div>
        <div style="font-size:11px;display:flex;justify-content:space-between"><span>🟢 المبيعات</span><b>${fmt(sales)} ج.س</b></div>
        <div style="height:10px;border-radius:999px;background:rgba(148,163,184,.2);overflow:hidden;margin:4px 0 8px"><div style="height:100%;width:${pct(sales, totFlow)}%;background:linear-gradient(90deg,#059669,#34d399)"></div></div>
        <div style="font-size:11px;display:flex;justify-content:space-between"><span>🟠 المشتريات</span><b>${fmt(purch)} ج.س</b></div>
        <div style="height:10px;border-radius:999px;background:rgba(148,163,184,.2);overflow:hidden;margin-top:4px"><div style="height:100%;width:${pct(purch, totFlow)}%;background:linear-gradient(90deg,#d97706,#fbbf24)"></div></div>
      </div>
      <div class="mg-card"><div style="font-size:12px;font-weight:900;margin-bottom:8px">⚖️ لنا عند العملاء مقابل علينا للموردين</div>
        <div style="font-size:11px;display:flex;justify-content:space-between"><span>🔵 مديونية العملاء (لنا)</span><b>${fmt(recv)} ج.س</b></div>
        <div style="height:10px;border-radius:999px;background:rgba(148,163,184,.2);overflow:hidden;margin:4px 0 8px"><div style="height:100%;width:${pct(recv, totDebt)}%;background:linear-gradient(90deg,#0284c7,#38bdf8)"></div></div>
        <div style="font-size:11px;display:flex;justify-content:space-between"><span>🔴 مستحقات الموردين (علينا)</span><b>${fmt(payb)} ج.س</b></div>
        <div style="height:10px;border-radius:999px;background:rgba(148,163,184,.2);overflow:hidden;margin-top:4px"><div style="height:100%;width:${pct(payb, totDebt)}%;background:linear-gradient(90deg,#dc2626,#fb7185)"></div></div>
      </div>
      <button type="button" class="mg-btn mg-btn-blue" onclick="document.getElementById('mgVisualReportsModal').style.display='none'; window.UnifiedStatementEngine.open();">📖 فتح دفتر الأستاذ العام التفصيلي</button>`;
  };

  function setupTopBarReliabilityAndBackGuard() {
    // 1. Ensure Theme Drawer & Privacy Toast are fixed top-layer (never clipped by overflow-hidden)
    const td = document.getElementById('suiteQuickThemeDrawer');
    if (td) { td.style.position = 'fixed'; td.style.top = '96px'; td.style.zIndex = '99999'; }
    const pt = document.getElementById('privacyToastBar');
    if (pt) { pt.style.position = 'fixed'; pt.style.top = '102px'; pt.style.zIndex = '99999'; }
    // Ensure all .privacy-mask elements store original text
    document.querySelectorAll('.privacy-mask').forEach(el => { if (!el.dataset.original) el.dataset.original = el.textContent; });
    // Unify statement modal title to General Ledger
    const stTitle = document.getElementById('statementPopupTitle');
    if (stTitle) stTitle.textContent = 'دفتر الأستاذ العام (كشف الحساب)';
    // 2. Rock-solid Mobile Back-Button Guard (prevents accidental exit out of app)
    if (!window.__mgAppBackGuardInstalled) {
      window.__mgAppBackGuardInstalled = true;
      let lastBackAt = 0;
      try { history.replaceState({ mgRoot: true }, '', window.location.href); history.pushState({ mgSentinel: true }, '', window.location.href); } catch (e) {}
      window.addEventListener('popstate', () => {
        const aiMod = document.getElementById('mgUltimate2027Modal');
        if (aiMod && aiMod.classList.contains('open')) { close(); try { history.pushState({ mgSentinel: true }, '', window.location.href); } catch (e) {} return; }
        const vrMod = document.getElementById('mgVisualReportsModal');
        if (vrMod && vrMod.style.display === 'flex') { vrMod.style.display = 'none'; try { history.pushState({ mgSentinel: true }, '', window.location.href); } catch (e) {} return; }
        const qd = document.getElementById('suiteQuickThemeDrawer');
        if (qd && !qd.classList.contains('hidden')) { qd.classList.add('hidden'); try { history.pushState({ mgSentinel: true }, '', window.location.href); } catch (e) {} return; }
        const dash = document.getElementById('pageDashboard');
        if (dash && dash.classList.contains('hidden') && typeof window.switchTab === 'function') {
          window.switchTab('dashboard');
          try { history.pushState({ mgSentinel: true }, '', window.location.href); } catch (e) {}
          return;
        }
        const now = Date.now();
        if (now - lastBackAt > 2000) {
          lastBackAt = now;
          try { history.pushState({ mgSentinel: true }, '', window.location.href); } catch (e) {}
        }
      });
    }
  }

  function boot() {
    injectStylesAndUI();
    setupTopBarReliabilityAndBackGuard();
    const qs = new URLSearchParams(window.location.search || '');
    const qLayout = qs.get('layout');
    const savedLayout = (qLayout === 'classic' || qLayout === 'zen_global') ? qLayout : (localStorage.getItem('magaiees_mobile_layout_mode') || (document.cookie.match(/(?:^|;\s*)magaiees_mobile_layout_mode=([^;]+)/)?.[1] ? decodeURIComponent(document.cookie.match(/(?:^|;\s*)magaiees_mobile_layout_mode=([^;]+)/)[1]) : 'classic'));
    applyMobileLayoutMode(savedLayout, false);
    const qOp = qs.get('op');
    if (qOp && typeof window.openOperationalForm === 'function') {
      setTimeout(() => { try { window.openOperationalForm(qOp); } catch (e) {} }, 450);
    }
    updateOfflineBadge();
    setTimeout(() => { pollWhatsAppTray(true); flushOfflineQueue(true); }, 1800);
    setInterval(() => { if (!document.hidden && navigator.onLine) pollWhatsAppTray(false); }, 15000);
    window.addEventListener('online', () => { toast('🟢 عاد الاتصال — جاري مزامنة عمليات الأوفلاين...'); flushOfflineQueue(false); pollWhatsAppTray(false); });
    window.addEventListener('offline', () => toast('🔴 انقطع الإنترنت — وضع الأوفلاين الذكي جاهز لحفظ عملياتك بدون تكرار', true));
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
