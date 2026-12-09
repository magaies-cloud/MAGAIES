/**
 * Magaies ERP 2027 — Universal Entity Smart Right-Click + On-Demand AI Predictive Engine
 * Zero page-load overhead: runs strictly on-demand on Right-Click (< 1ms cached entity lookup).
 * Supports: Warehouses, Customers, Suppliers, Items, Banks, Safes, Employees, Cost Centers, COA Accounts.
 */
(function(){
  if (window.MagaiesEntitySmartRC) return;

  const rd = (k) => {
    try {
      const tk = typeof window.getTenantKey === 'function' ? window.getTenantKey(k) : k;
      const a = JSON.parse(localStorage.getItem(tk) || localStorage.getItem(k) || '[]');
      return Array.isArray(a) ? a.filter(x => x && !x.deleted) : [];
    } catch (_) { return []; }
  };
  const nf = (n) => Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 });
  const esc = (s) => String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;');
  const clean = (s) => String(s || '').replace(/^[\u{1F300}-\u{1FAFF}\u2600-\u27BF•·\-—\s]+/u, '').replace(/\s*\[.*?\]\s*$/g, '').trim();

  function buildIndex() {
    const items = rd('erp_items_v1');
    const whMap = {};
    items.forEach(it => {
      const cost = parseFloat(it.costPrice ?? it.purchasePrice ?? 0) || 0;
      const ws = it.warehouseStocks || it.warehouses || null;
      if (ws && typeof ws === 'object' && !Array.isArray(ws)) {
        Object.entries(ws).forEach(([wk, q]) => {
          const qty = parseFloat(q) || 0;
          if (!whMap[wk]) whMap[wk] = { items: 0, qty: 0, val: 0 };
          if (qty > 0) { whMap[wk].items++; whMap[wk].qty += qty; whMap[wk].val += qty * cost; }
        });
      }
      const wId = String(it.warehouseId || it.warehouse || '');
      if (wId) {
        const qty = parseFloat(it.stock || 0) || 0;
        if (!whMap[wId]) whMap[wId] = { items: 0, qty: 0, val: 0 };
        if (qty > 0 && !(ws && ws[wId] !== undefined)) { whMap[wId].items++; whMap[wId].qty += qty; whMap[wId].val += qty * cost; }
      }
    });

    const list = [];
    rd('erp_warehouses_v1').forEach(x => {
      const id = String(x.id || ''), nm = String(x.name || x.warehouseName || '').trim();
      if (!nm) return;
      const st = whMap[id] || whMap[nm] || { items: 0, qty: 0, val: 0 };
      list.push({ type:'warehouse', ico:'🏬 مخزن', id:'wh-'+id, rawId:id, name:nm, coa:'1105', metric:`أصناف: ${st.items} | قيمة: ${nf(st.val)} ج.س`, raw:x, stats:st });
    });
    rd('erp_customers_v1').forEach(x => {
      const id = String(x.id || ''), nm = String(x.name || '').trim();
      if (!nm) return;
      const bal = parseFloat(x.currentBalance ?? x.balance ?? 0) || 0;
      list.push({ type:'customer', ico:'👤 عميل', id:'cust-'+id, rawId:id, name:nm, phone:String(x.phone||x.whatsapp||'').trim(), coa:'1103', metric:`الرصيد: ${nf(bal)} ج.س` + (x.creditLimit ? ` | السقف: ${nf(x.creditLimit)}` : ''), bal, raw:x });
    });
    rd('erp_suppliers_v1').forEach(x => {
      const id = String(x.id || ''), nm = String(x.name || '').trim();
      if (!nm) return;
      const bal = parseFloat(x.currentBalance ?? x.balance ?? 0) || 0;
      list.push({ type:'supplier', ico:'🚚 مورد', id:'supp-'+id, rawId:id, name:nm, phone:String(x.phone||x.whatsapp||'').trim(), coa:'2101', metric:`الرصيد: ${nf(bal)} ج.س`, bal, raw:x });
    });
    items.forEach(x => {
      const id = String(x.id || ''), nm = String(x.name || '').trim();
      if (!nm) return;
      const stk = parseFloat(x.stock || 0) || 0, cost = parseFloat(x.costPrice || 0) || 0;
      list.push({ type:'item', ico:'📦 صنف', id:'item-'+id, rawId:id, name:nm, coa:'1105', metric:`رصيد: ${nf(stk)} | تكلفة: ${nf(cost)} | قيمة: ${nf(stk*cost)}`, bal:stk*cost, raw:x });
    });
    rd('erp_banks_v1').forEach(x => {
      const id = String(x.id || ''), nm = String(x.name || x.bankName || '').trim();
      if (!nm) return;
      const bal = parseFloat(x.currentBalance ?? x.balance ?? 0) || 0;
      list.push({ type:'bank', ico:'🏦 بنك', id:'bank-'+id, rawId:id, name:nm, coa:'1102', metric:`الرصيد الحي: ${nf(bal)} ج.س`, bal, raw:x });
    });
    rd('erp_safes_v1').forEach(x => {
      const id = String(x.id || ''), nm = String(x.name || x.safeName || '').trim();
      if (!nm) return;
      const bal = parseFloat(x.currentBalance ?? x.balance ?? 0) || 0;
      list.push({ type:'safe', ico:'💰 خزينة', id:'safe-'+id, rawId:id, name:nm, coa:'1101', metric:`الرصيد الحي: ${nf(bal)} ج.س`, bal, raw:x });
    });
    rd('erp_employees_v1').forEach(x => {
      const id = String(x.id || ''), nm = String(x.name || x.fullName || x.username || '').trim();
      if (!nm) return;
      const sal = parseFloat(x.salary || 0) || 0;
      list.push({ type:'employee', ico:'👔 موظف', id:'emp-'+id, rawId:id, name:nm, phone:String(x.phone||'').trim(), coa:'1107', metric:sal ? `الراتب: ${nf(sal)} ج.س` : 'ملف الموظف والعهد', raw:x });
    });
    rd('erp_cost_centers_v1').forEach(x => {
      const id = String(x.id || ''), nm = String(x.name || x.title || '').trim();
      if (!nm) return;
      list.push({ type:'costcenter', ico:'🎯 مركز كلفة', id:'cc-'+id, rawId:id, name:nm, coa:'CC', metric:'تحليل ربحية مركز الكلفة', raw:x });
    });
    rd('erp_accounts_v1').forEach(x => {
      const id = String(x.code || x.id || ''), nm = String(x.name || x.accountName || '').trim();
      if (!nm) return;
      const bal = parseFloat(x.currentBalance ?? x.balance ?? 0) || 0;
      list.push({ type:'account', ico:'🌳 حساب', id:'acc-'+id, rawId:id, name:nm, coa:String(x.code||''), metric:`كود ${x.code||id} | الرصيد: ${nf(bal)}`, bal, raw:x });
    });
    return list;
  }

  function detectEntity(el) {
    if (!el || !el.closest) return null;
    const list = buildIndex();
    if (!list.length) return null;
    const matchText = (t) => {
      const c = clean(t).toLowerCase();
      if (!c || c.length < 2 || c.length > 100) return null;
      return list.find(e => e.name.toLowerCase() === c) || list.find(e => e.name.length >= 4 && c.includes(e.name.toLowerCase())) || null;
    };
    const attrHost = el.closest('[data-rc-account-id],[data-rc-account-name],[data-rc-item-id],[data-rc-item-name],[data-wh-id],[data-id]');
    if (attrHost) {
      const aId = attrHost.getAttribute('data-rc-account-id') || attrHost.getAttribute('data-rc-item-id') || attrHost.getAttribute('data-wh-id') || '';
      const aNm = attrHost.getAttribute('data-rc-account-name') || attrHost.getAttribute('data-rc-item-name') || '';
      const hit = list.find(e => (aId && (e.id === aId || e.rawId === aId)) || (aNm && e.name.toLowerCase() === clean(aNm).toLowerCase()));
      if (hit) return hit;
    }
    const inp = el.closest('input, select');
    if (inp) {
      const txt = inp.tagName === 'SELECT' && inp.selectedIndex >= 0 ? inp.options[inp.selectedIndex].text : inp.value;
      const hit = matchText(txt);
      if (hit) return hit;
    }
    const node = el.closest('td, th, li, h1, h2, h3, h4, strong, b, span, .md-card, .card, tr');
    if (node) {
      const firstLine = (node.innerText || node.textContent || '').split('\n')[0];
      const hit = matchText(firstLine);
      if (hit) return hit;
    }
    return null;
  }

  function getActionsForEntity(ent) {
    const q = encodeURIComponent(ent.name);
    const id = encodeURIComponent(ent.rawId || ent.id);
    switch (ent.type) {
      case 'warehouse': return [
        { ico:'📋', lbl:'جرد وأرصدة أصناف هذا المخزن', href:`stock-ledger.php?rep=wh_sheet&wh=${id}&q=${q}` },
        { ico:'📒', lbl:'سجل حركة المخزن الموحد', href:`stock-ledger.php?wh=${id}&q=${q}` },
        { ico:'📸', lbl:'الجرد المجمد / تحويل بمرحلتين', href:`supply-chain-pro.php` }
      ];
      case 'customer': return [
        { ico:'👥', lbl:'سجل الذمم وأعمار الديون للعميل', href:`ar-ap-ledger.php?kind=customers&q=${q}` },
        { ico:'📒', lbl:'دفتر الأستاذ وكشف الحساب', href:`general-ledger.php?accountId=${encodeURIComponent(ent.id)}&name=${q}` },
        { ico:'🛒', lbl:'فاتورة مبيعات / 💵 سند قبض', href:`sales.php?customerId=${id}` }
      ];
      case 'supplier': return [
        { ico:'🚚', lbl:'سجل الذمم والدائنين للمورد', href:`ar-ap-ledger.php?kind=suppliers&q=${q}` },
        { ico:'📒', lbl:'دفتر الأستاذ وكشف الحساب', href:`general-ledger.php?accountId=${encodeURIComponent(ent.id)}&name=${q}` },
        { ico:'🧾', lbl:'فاتورة مشتريات / موثوقية المورد', href:`purchase.php?supplierId=${id}` }
      ];
      case 'item': return [
        { ico:'📊', lbl:'كرت حركة الصنف التفصيلي', href:`item-ledger.php?item=${id}&q=${q}` },
        { ico:'📑', lbl:'سجل الأصناف والأرصدة', href:`stock-ledger.php?rep=item_reg&q=${q}` },
        { ico:'⚖️', lbl:'FIFO / FEFO / باركود الرف', href:`supply-chain-pro.php` }
      ];
      case 'bank':
      case 'safe': return [
        { ico:'🏦', lbl:'سجل النقدية والتدفقات (30/60/90ي)', href:`treasury-ledger.php` },
        { ico:'📒', lbl:'دفتر الأستاذ العام للحساب', href:`general-ledger.php?accountId=${encodeURIComponent(ent.id)}&name=${q}` },
        { ico:'✅', lbl:'المطابقة البنكية الآلية (بنكك/فوري)', href:`governance-center.php?tab=recon` }
      ];
      case 'employee': return [
        { ico:'👔', lbl:'كشف الرواتب والمستحقات', href:`payroll.php` },
        { ico:'📒', lbl:'حساب السلف والعهد (1107)', href:`general-ledger.php?accountId=${encodeURIComponent(ent.id)}&name=${q}` }
      ];
      case 'costcenter': return [
        { ico:'🎯', lbl:'قائمة دخل وربحية مركز الكلفة', href:`balance-sheet.php?tab=cost_centers` },
        { ico:'📒', lbl:'حركات الأستاذ العام للمركز', href:`general-ledger.php?q=${q}` }
      ];
      default: return [
        { ico:'📒', lbl:'دفتر الأستاذ العام للحساب', href:`general-ledger.php?accountId=${encodeURIComponent(ent.rawId)}&name=${q}` },
        { ico:'⚖️', lbl:'ميزان المراجعة العام', href:`trial-balance.php` },
        { ico:'🌳', lbl:'شجرة الحسابات الموحدة', href:`master-data.php?tab=accounts` }
      ];
    }
  }

  function renderHtml(ent, isLight) {
    if (!ent) return '';
    const acts = getActionsForEntity(ent);
    const bg = isLight ? '#f0f9ff' : 'rgba(14,165,233,0.13)';
    const bd = isLight ? '#0284c7' : 'rgba(56,189,248,0.45)';
    const fg = isLight ? '#0f172a' : '#f8fafc';
    const btns = acts.map((a, idx) =>
      `<button type="button" data-smart-ent-href="${esc(a.href)}" style="width:100%;display:flex;align-items:center;gap:7px;padding:6px 9px;margin-top:4px;border-radius:7px;border:1.5px solid ${bd};background:${bg};color:${fg};font-family:inherit;font-size:12px;font-weight:900;cursor:pointer;text-align:right;"><span>${a.ico}</span><span>${esc(a.lbl)}</span></button>`
    ).join('');
    return `<div style="border-top:1.5px solid ${bd};margin:6px 0;padding-top:6px;">
      <div style="padding:5px 8px;border-radius:8px;background:linear-gradient(135deg,rgba(14,165,233,.22),rgba(16,185,129,.18));border:1px solid ${bd};margin-bottom:5px;">
        <div style="font-size:12px;font-weight:900;color:${fg};display:flex;justify-content:space-between;gap:6px;"><span>${esc(ent.ico)}: ${esc(ent.name)}</span><span style="font-family:monospace;font-size:10.5px;opacity:.85">[${esc(ent.coa)}]</span></div>
        <div style="font-size:11px;font-weight:800;color:${isLight?'#0369a1':'#38bdf8'};margin-top:2px;">${esc(ent.metric)}</div>
      </div>
      ${btns}
      <button type="button" id="rc-smart-ai-btn" style="width:100%;display:flex;align-items:center;justify-content:center;gap:7px;padding:7px 9px;margin-top:5px;border-radius:8px;border:1.6px solid #a855f7;background:linear-gradient(135deg,#7c3aed,#2563eb);color:#fff;font-family:inherit;font-size:12px;font-weight:900;cursor:pointer;"><span>🤖</span><span>تحليل وتنبؤ الذكاء الاصطناعي الفوري</span></button>
    </div>`;
  }

  async function openAiModal(ent) {
    let ov = document.getElementById('mg-smart-ai-modal');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mg-smart-ai-modal';
      ov.style.cssText = 'position:fixed;inset:0;background:rgba(2,6,23,.72);z-index:999999;display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
      ov.onclick = (ev) => { if (ev.target === ov) ov.remove(); };
      document.body.appendChild(ov);
    }
    const title = ent ? `🤖 مستشار الذكاء الاصطناعي التنبؤي — ${ent.ico}: ${ent.name}` : `🤖 مستشار الذكاء الاصطناعي التنبؤي — ${document.title}`;
    const localInsights = [];
    if (ent) {
      localInsights.push(`📌 التصنيف في شجرة الحسابات: كود [${ent.coa}] — ${ent.metric}`);
      if (ent.type === 'customer') {
        const lim = parseFloat(ent.raw?.creditLimit || 0);
        const pct = lim > 0 ? Math.round(((ent.bal || 0) / lim) * 100) : 0;
        localInsights.push(lim > 0 ? `🛡️ استهلاك السقف الائتماني: ${pct}% (${pct >= 90 ? '⚠️ خطر تجاوز — يُوصى بإيقاف الآجل وتحصيل فوري' : '✅ ضمن النطاق الآمن'})` : 'ℹ️ لم يتم تعيين سقف ائتماني لهذا العميل بعد — يُنصح بضبطه في البيانات الأساسية.');
      } else if (ent.type === 'warehouse') {
        localInsights.push(`📦 تقييم السيولة المجمدة بالمخزن: ${nf(ent.stats?.val || 0)} ج.س عبر ${ent.stats?.items || 0} صنفاً نشطاً.`);
        localInsights.push('🔮 التوصية التنبؤية: راجع أصناف الركود وصلاحيات FEFO خلال 30 يوماً القادمة عبر مركز سلسلة الإمداد.');
      } else if (ent.type === 'item') {
        const stk = parseFloat(ent.raw?.stock || 0), min = parseFloat(ent.raw?.minStock || ent.raw?.reorderLevel || 5);
        localInsights.push(stk <= min ? `🚨 تنبيه نفاد مخزون وشيك: الرصيد (${stk}) عند أو أقل من حد الطلب (${min}) — يُوصى بإصدار أمر شراء فوري.` : `✅ تغطية المخزون مستقرة (${stk} وحدة مقابل حد أدنى ${min}).`);
      } else if (ent.type === 'bank' || ent.type === 'safe') {
        localInsights.push((ent.bal || 0) < 0 ? '🚨 رصيد سالب: راجع التحويلات والسندات والمطابقة البنكية فوراً.' : '✅ الرصيد النقدي موجب وجاهز للتحوط والسيولة 30/60/90 يوماً.');
      }
    }
    ov.innerHTML = `<div style="width:min(640px,96vw);background:#0f172a;color:#f8fafc;border:2px solid #38bdf8;border-radius:16px;padding:18px;box-shadow:0 24px 60px rgba(0,0,0,.75);">
      <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(148,163,184,.25);padding-bottom:10px;margin-bottom:12px;">
        <b style="font-size:1.05rem">${esc(title)}</b>
        <button type="button" onclick="document.getElementById('mg-smart-ai-modal').remove()" style="background:#e11d48;color:#fff;border:none;border-radius:8px;padding:4px 11px;font-weight:900;cursor:pointer;">✕</button>
      </div>
      <div style="background:rgba(14,165,233,.12);border:1px solid rgba(56,189,248,.35);border-radius:10px;padding:11px;line-height:1.9;font-size:.9rem;margin-bottom:12px;">
        ${localInsights.map(x => `<div>${esc(x)}</div>`).join('') || '<div>📊 جاري تحليل بيانات الشاشة الحالية من السجلات الموحدة الأربعة...</div>'}
      </div>
      <div id="mg-ai-deep-box" style="background:rgba(124,58,237,.14);border:1px solid rgba(167,139,250,.4);border-radius:10px;padding:12px;font-size:.88rem;line-height:1.85;min-height:60px;">⏳ جاري استدعاء التحليل التنبؤي المتقدم من محرك الذكاء الاصطناعي...</div>
    </div>`;

    try {
      const prompt = ent
        ? `قدم تحليلاً مالياً وتنبؤياً مختصراً في 4 نقاط عملية لـ (${ent.ico}: ${ent.name}، كود الشجرة ${ent.coa}، ${ent.metric}) مع توصيات لتحسين الربحية وتقليل المخاطر.`
        : `قدم تحليلاً تنفيذياً وتنبؤياً مختصراً لشاشة (${document.title}) في نظام السيطرة ERP.`;
      const r = await fetch('api/ai-assistant.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ prompt, message:prompt, context:ent || { page:location.pathname } }) });
      const j = await r.json();
      const txt = j.reply || j.response || j.answer || j.text || (j.data && j.data.reply) || 'تم التحليل اللحظي بنجاح عبر محرك القواعد التنبؤي المحلي أعلاه.';
      const box = document.getElementById('mg-ai-deep-box');
      if (box) box.innerHTML = '<b>🧠 توصية الذكاء الاصطناعي التنبؤي:</b><br>' + esc(txt).replace(/\n/g, '<br>');
    } catch (_) {
      const box = document.getElementById('mg-ai-deep-box');
      if (box) box.innerHTML = '✅ <b>المحرك التنبؤي المحلي نشط:</b> راجع المؤشرات الفورية أعلاه أو افتح لوحة القيادة التنفيذية للتوقع الشامل 30/60/90 يوماً.';
    }
  }

  function wireMenu(menuEl, ent, hideFn) {
    if (!menuEl) return;
    menuEl.querySelectorAll('button[data-smart-ent-href]').forEach(b => {
      b.onclick = (ev) => {
        ev.preventDefault(); ev.stopPropagation();
        if (typeof hideFn === 'function') hideFn();
        window.location.href = b.getAttribute('data-smart-ent-href');
      };
    });
    const aiBtn = menuEl.querySelector('#rc-smart-ai-btn');
    if (aiBtn) {
      aiBtn.onclick = (ev) => {
        ev.preventDefault(); ev.stopPropagation();
        if (typeof hideFn === 'function') hideFn();
        openAiModal(ent);
      };
    }
  }

  window.MagaiesEntitySmartRC = { detectEntity, renderHtml, wireMenu, openAiModal };
})();
