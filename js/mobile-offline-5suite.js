/* MAGAIEES ERP 2027 - Unified 5-Suite Tenant-Isolated Offline Queue & Deterministic Idempotency Sync Engine
   Covers: Makhzani (مخزني), Masroofy (مصروفي), Takeed (تأكيد), Siyolaty (سيولتي), & Cashier POS (كاشير POS) */
(function () {
  if (window.__MG_5SUITE_OFFLINE_INIT__) return;
  window.__MG_5SUITE_OFFLINE_INIT__ = true;

  const TARGET_APIS = ['api/makhzani_engine.php', 'api/vansales_engine.php', 'api/procurement_engine.php', 'api/pricing_engine.php', 'api/fleet_engine.php', 'api/pdc_engine.php', 'api/jv_engine.php', 'api/labor_engine.php', 'api/projects_engine.php', 'api/mfg_engine.php', 'api/rentals_engine.php', 'api/zakat_engine.php', 'api/schedule_engine.php', 'api/crm_engine.php', 'api/bookings_engine.php', 'api/masroofy_engine.php', 'api/takeed_engine.php', 'api/siyolaty_engine.php'];
  const getTid = () => (typeof window.TID !== 'undefined' && window.TID) ? String(window.TID) : (localStorage.getItem('magaies_active_tenant_id') || '0');
  const qKey = () => 'tenant_' + getTid() + '_5suite_offline_q';
  const loadQ = () => { try { const a = JSON.parse(localStorage.getItem(qKey()) || '[]'); return Array.isArray(a) ? a : []; } catch (e) { return []; } };
  const saveQ = (arr) => { try { localStorage.setItem(qKey(), JSON.stringify(arr || [])); } catch (e) {} renderPill(); };

  const pill = document.createElement('button');
  pill.type = 'button';
  pill.id = 'mg5SuiteOffPill';
  pill.style.cssText = 'position:fixed;left:12px;bottom:14px;z-index:9990;border:2px solid #10b981;background:#0f172a;color:#fff;border-radius:999px;padding:6px 12px;font-size:12px;font-weight:900;font-family:Cairo,Tajawal,sans-serif;box-shadow:0 6px 18px rgba(0,0,0,.4);cursor:pointer;display:none;align-items:center;gap:6px';
  pill.onclick = () => flushQueue(true);
  document.addEventListener('DOMContentLoaded', () => { document.body.appendChild(pill); renderPill(); });
  if (document.body) { document.body.appendChild(pill); renderPill(); }

  function renderPill(syncing) {
    const q = loadQ(), off = !navigator.onLine;
    if (!off && !q.length && !syncing) { pill.style.display = 'none'; return; }
    pill.style.display = 'inline-flex';
    pill.style.borderColor = off ? '#f59e0b' : (q.length ? '#38bdf8' : '#10b981');
    pill.textContent = syncing ? '🔄 جارٍ مزامنة طابور الأوفلاين...' : (off ? ('🟠 وضع الأوفلاين النشط (' + q.length + ' بانتظار المزامنة)') : ('☁️ مزامنة ' + q.length + ' حركات محفوظة أوفلاين'));
  }

  const getAuthHeaders = (base) => {
    const h = new Headers(base || {});
    try {
      const tok = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || localStorage.getItem('erp_token') || '';
      const tid = getTid();
      if (tok && !h.has('Authorization')) h.set('Authorization', 'Bearer ' + tok);
      if (tid && tid !== '0' && !h.has('X-Tenant-Id')) h.set('X-Tenant-Id', tid);
    } catch (_) {}
    return h;
  };

  function enqueueOp(url, bodyObj, label) {
    if (!bodyObj || typeof bodyObj !== 'object') return;
    if (!bodyObj.tx_uuid) bodyObj.tx_uuid = 'OFF5-' + getTid() + '-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
    const q = loadQ();
    q.push({ url, body: bodyObj, label: label || '', ts: Date.now() });
    saveQ(q);
    return bodyObj.tx_uuid;
  }

  const origFetch = window.fetch.bind(window);
  window.fetch = async function (input, init) {
    const url = (typeof input === 'string') ? input : (input && input.url ? input.url : '');
    const isLocalApi = /^(?:\/?api\/|api_index\.php)/i.test(url) || url.indexOf('/api/') !== -1;
    let reqInit = init;
    if (isLocalApi) {
      reqInit = Object.assign({}, init || {});
      if (!reqInit.credentials) reqInit.credentials = 'same-origin';
      reqInit.headers = getAuthHeaders(reqInit.headers || (input instanceof Request ? input.headers : undefined));
    }

    const isTarget = TARGET_APIS.some(t => url.indexOf(t) !== -1);
    const isPost = reqInit && String(reqInit.method || 'GET').toUpperCase() === 'POST' && typeof reqInit.body === 'string';
    if (!isTarget || !isPost || (reqInit && reqInit.__mgBypassOffline)) return origFetch(input, reqInit);

    let bodyObj = null;
    try { bodyObj = JSON.parse(reqInit.body); } catch (e) {}
    if (!bodyObj || typeof bodyObj !== 'object') return origFetch(input, reqInit);
    if (!bodyObj.tx_uuid) bodyObj.tx_uuid = 'OFF5-' + getTid() + '-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
    const patchedInit = Object.assign({}, reqInit, { body: JSON.stringify(bodyObj) });

    if (!navigator.onLine) {
      enqueueOp(url, bodyObj);
      return new Response(JSON.stringify({ success: true, offline_queued: true, tx_uuid: bodyObj.tx_uuid, message: '🟠 تم الحفظ الآمن في طابور الأوفلاين المحلي — سيُرفع ذرياً فور عودة الشبكة.' }), { status: 200, headers: { 'Content-Type': 'application/json' } });
    }
    try {
      return await origFetch(input, patchedInit);
    } catch (netErr) {
      enqueueOp(url, bodyObj);
      return new Response(JSON.stringify({ success: true, offline_queued: true, tx_uuid: bodyObj.tx_uuid, message: '🟠 انقطعت الشبكة — حُفظت العملية ذرياً في طابور الأوفلاين للمزامنة التلقائية.' }), { status: 200, headers: { 'Content-Type': 'application/json' } });
    }
  };

  async function flushQueue(manual) {
    const q = loadQ();
    if (!q.length || !navigator.onLine) { renderPill(false); return; }
    renderPill(true);
    const rem = [];
    for (const item of q) {
      try {
        const hdrs = getAuthHeaders({ 'Content-Type': 'application/json' });
        const r = await origFetch(item.url, { method: 'POST', credentials: 'same-origin', headers: hdrs, body: JSON.stringify(item.body), __mgBypassOffline: true });
        if (!r.ok && r.status >= 500) rem.push(item);
      } catch (e) { rem.push(item); }
    }
    saveQ(rem);
    renderPill(false);
    if (manual && !rem.length) alert('✅ تمت مزامنة جميع الحركات المحفوظة أوفلاين بنجاح وبحماية عدم التكرار!');
  }

  window.addEventListener('online', () => flushQueue(false));
  window.addEventListener('offline', () => renderPill(false));
  window.mgFlush5SuiteOffline = () => flushQueue(true);
  window.MobileOffline5Suite = { enqueue: enqueueOp, flush: flushQueue, list: loadQ };
})();
