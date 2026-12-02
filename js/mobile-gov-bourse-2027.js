/**
 * AL-SAYTARA ERP 2027 — Unified Mobile SaaS Governance + Modern Bourse Ticker + Flexible USD FX Engine
 * Applies identically across ALL 4 Mobile UIs (Classic, Zen Global, Side-Rail Pro, Fintech Cards) & ALL Themes
 */
(function () {
  if (window.MgMobileGovBourse2027) return;

  const LS_BOURSE_USER_HIDE = 'mg_mob_user_hide_bourse_v1';
  const LS_FX_MODE = 'mg_mob_fx_mode_v1'; // 'db' | 'mobile_custom'
  const LS_FX_CUSTOM = 'mg_mob_fx_custom_rate_v1';

  const st = {
    policy: { enabled: false, hidden_sidebar: [], hidden_items: [], locked_features: [] },
    bourseItems: [],
    ownerPending: [],
    bourseFilter: 'all', // 'all' | 'offer' | 'order'
    bourseSpeedSec: Number(localStorage.getItem('mg_mob_bourse_speed_v1') || 26) || 26,
    userHideBourse: localStorage.getItem(LS_BOURSE_USER_HIDE) === '1'
  };

  function authHeaders() {
    const h = { Accept: 'application/json' };
    const t = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
    const tid = localStorage.getItem('currentTenantId') || '';
    if (t) { h.Authorization = 'Bearer ' + t; h['X-Auth-Token'] = t; }
    if (tid) h['X-Tenant-Id'] = tid;
    return h;
  }

  function isHidden(key) {
    if (!st.policy || !st.policy.enabled) return false;
    const hi = new Set(st.policy.hidden_items || []);
    const hs = new Set(st.policy.hidden_sidebar || []);
    const lf = new Set(st.policy.locked_features || []);
    if (hs.has('mobile-dashboard.php') && key !== 'mobile:logout') return true;
    if (key === 'mobile:bourse_ticker') {
      return hi.has('mobile:bourse_ticker') || lf.has('hide_bourse_ticker') || lf.has('hide_mobile_bourse_ticker');
    }
    if (key === 'mobile:visual_reports') {
      return hi.has('mobile:visual_reports') || lf.has('hide_visual_analytics_charts');
    }
    return hi.has(key);
  }

  function applyGlobalGovernanceCSS() {
    let tag = document.getElementById('mgSaasMobileGovStyle');
    if (!tag) {
      tag = document.createElement('style');
      tag.id = 'mgSaasMobileGovStyle';
      document.head.appendChild(tag);
    }
    const rules = [];
    if (isHidden('mobile:bourse_ticker')) {
      rules.push('#mgMobileBourseWrap,#mgMobileBourseToggleMini{display:none!important}');
    }
    if (isHidden('mobile:visual_reports')) {
      rules.push('#mgDashboardVisualGlance,#mgBiModal,[onclick*="openMobileVisualReports"],.rail-btn[data-sec="home"] .bi-vis,.dk-btn[data-t="charts"]{display:none!important}');
    }
    if (isHidden('mobile:risk_forecast')) {
      rules.push('.mgbi-tab[data-tab="risks"],[onclick*="openMobileVisualReports(\'risks\')"]{display:none!important}');
    }
    if (isHidden('mobile:sales')) {
      rules.push('[onclick*="openOperationalForm(\'sales\')"],[onclick*="openOperationalForm(\'salesSplit\')"]{display:none!important}');
    }
    if (isHidden('mobile:purchases')) {
      rules.push('[onclick*="openOperationalForm(\'purchase\')"],[onclick*="openOperationalForm(\'purchaseSplit\')"]{display:none!important}');
    }
    if (isHidden('mobile:vouchers')) {
      rules.push('#navTabTransactions,[href*="mobile-voucher.php"],[onclick*="openOperationalForm(\'finance\')"]{display:none!important}');
    }
    if (isHidden('mobile:general_ledger')) {
      rules.push('[onclick*="UnifiedStatementEngine"],[onclick*="accountStatement"],.rail-btn[data-sec="ledger"],.dk-btn[data-t="gl"]{display:none!important}');
    }
    if (isHidden('mobile:aging_debts')) {
      rules.push('.rail-btn[data-sec="aging"],#subTabAging,[onclick*="openMobileVisualReports(\'aging\')"]{display:none!important}');
    }
    if (isHidden('mobile:inventory')) {
      rules.push('#navTabInventory,.rail-btn[data-sec="items"],.dk-btn[data-t="stock"]{display:none!important}');
    }
    if (isHidden('mobile:customers_suppliers')) {
      rules.push('#navTabLedgers,[onclick*="quick_cust"]{display:none!important}');
    }
    if (isHidden('mobile:approvals')) {
      rules.push('#navTabApprovals,#quickWaTrayHeaderBtn{display:none!important}');
    }
    if (isHidden('mobile:alerts')) {
      rules.push('#navTabAlerts{display:none!important}');
    }
    if (isHidden('mobile:ai_voice_ocr')) {
      rules.push('#headerAiVoiceBtn,#bankOcrQuickBtn{display:none!important}');
    }
    if (isHidden('mobile:ui_switcher')) {
      rules.push('[href="mobile-rail-pro.php"],[href="mobile-fintech-cards.php"],[onclick*="openSwitcher"],#uiSwitcher,#uiSw{display:none!important}');
    }
    tag.textContent = rules.join('\n');
  }

  // ── Flexible Mobile USD Exchange Rate Settings (4 Live Sources: DB, SaaS, Bourse, Mobile Custom) ──
  function getEffectiveRate(dbRate) {
    const mode = localStorage.getItem(LS_FX_MODE) || 'db';
    const custom = parseFloat(localStorage.getItem(LS_FX_CUSTOM) || '0');
    const saasRate = parseFloat(localStorage.getItem('magaies_saas_usd_rate') || '0');
    const bourseMatch = st.bourseItems.find(x => /دولار|usd|\$/i.test(String(x.text || x.item_name || x.title || '')));
    const bourseNum = bourseMatch ? parseFloat(String(bourseMatch.price || (String(bourseMatch.text || '').match(/\d{3,6}/) || [0])[0]).replace(/,/g, '')) : 0;
    if (mode === 'mobile_custom' && custom > 0) return custom;
    if (mode === 'bourse' && (bourseNum > 0 || custom > 0)) return bourseNum > 0 ? bourseNum : custom;
    if (mode === 'saas' && saasRate > 0) return saasRate;
    return Number(dbRate || window.SYSTEM_USD_RATE || window.SuiteFXManager?.currentRate || 2850) || 2850;
  }

  function applyEffectiveRateToUI() {
    const mode = localStorage.getItem(LS_FX_MODE) || 'db';
    const r = getEffectiveRate(window.SuiteFXManager?.currentRate || localStorage.getItem('magaies_usd_rate'));
    window.SYSTEM_USD_RATE = r;
    if (window.SuiteFXManager) window.SuiteFXManager.currentRate = r;
    if (window.SuiteSalesPOS) window.SuiteSalesPOS.usdExchangeRate = r;
    if (window.SuitePurchasePOS) window.SuitePurchasePOS.usdExchangeRate = r;
    const tagMap = { mobile_custom: ' 📱', bourse: ' 🏛️', saas: ' 🌐', db: '' };
    const tag = tagMap[mode] || '';
    const el1 = document.getElementById('headerQuickFxRateVal');
    if (el1) el1.textContent = Math.round(r).toLocaleString('en-US') + tag;
    const el2 = document.getElementById('fxBox');
    if (el2) el2.textContent = '$ ' + Math.round(r).toLocaleString('en-US') + tag;
  }

  function openMobileFxSettingsModal() {
    let m = document.getElementById('mgMobileFxModal');
    if (!m) {
      m = document.createElement('div'); m.id = 'mgMobileFxModal';
      m.style.cssText = 'position:fixed;inset:0;z-index:99998;background:rgba(2,6,23,.82);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,sans-serif';
      m.addEventListener('click', (e) => { if (e.target === m) m.style.display = 'none'; });
      document.body.appendChild(m);
    }
    const mode = localStorage.getItem(LS_FX_MODE) || 'db';
    const customVal = localStorage.getItem(LS_FX_CUSTOM) || Math.round(window.SYSTEM_USD_RATE || 2850);
    const dbRate = Math.round(Number(localStorage.getItem('magaies_usd_rate') || window.SYSTEM_USD_RATE || 2850));
    const bourseRate = Math.round(Number(st.bourseItems.find(x => /دولار|usd|\$/i.test(String(x.item_name || x.title || '')))?.price || dbRate));
    m.innerHTML = `<div style="width:100%;max-width:390px;background:var(--ml-surface,#0f172a);color:var(--ml-text,#f8fafc);border:2.5px solid #10b981;border-radius:22px;padding:15px;display:grid;gap:9px">
      <div style="display:flex;justify-content:space-between;align-items:center"><b style="font-size:14px">💱 مصدر سعر الدولار ($/ج.س) للجوال</b><button type="button" onclick="document.getElementById('mgMobileFxModal').style.display='none'" style="width:30px;height:30px;border-radius:999px;border:none;background:#dc2626;color:#fff;font-weight:900;cursor:pointer">✕</button></div>
      <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:12px;border:2px solid ${mode === 'db' ? '#10b981' : 'rgba(148,163,184,.35)'};cursor:pointer"><input type="radio" name="mgFxMode" value="db" ${mode === 'db' ? 'checked' : ''}><div><div style="font-size:12px;font-weight:900">🏢 سعر المنشأة المركزي (قاعدة البيانات)</div><small style="opacity:.75">${dbRate.toLocaleString('en-US')} ج.س — يحدده صاحب المنشأة</small></div></label>
      <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:12px;border:2px solid ${mode === 'saas' ? '#38bdf8' : 'rgba(148,163,184,.35)'};cursor:pointer"><input type="radio" name="mgFxMode" value="saas" ${mode === 'saas' ? 'checked' : ''}><div><div style="font-size:12px;font-weight:900">🌐 سعر ساس الموحّد (SaaS Global)</div><small style="opacity:.75">مزامنة تلقائية من السعر العام في ساس</small></div></label>
      <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:12px;border:2px solid ${mode === 'bourse' ? '#a855f7' : 'rgba(148,163,184,.35)'};cursor:pointer"><input type="radio" name="mgFxMode" value="bourse" ${mode === 'bourse' ? 'checked' : ''}><div><div style="font-size:12px;font-weight:900">🏛️ سعر البورصة الحي (مباشر)</div><small style="opacity:.75">${bourseRate.toLocaleString('en-US')} ج.س — يُسحب تلقائياً من بورصة السيطرة</small></div></label>
      <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:12px;border:2px solid ${mode === 'mobile_custom' ? '#f59e0b' : 'rgba(148,163,184,.35)'};cursor:pointer"><input type="radio" name="mgFxMode" value="mobile_custom" ${mode === 'mobile_custom' ? 'checked' : ''}><div><div style="font-size:12px;font-weight:900">📱 سعر يدوي مخصص للجوال فقط</div><small style="opacity:.75">يُستخدم على هاتفك دون تعديل سعر الشركة</small></div></label>
      <input id="mgMobFxInput" type="number" step="any" value="${customVal}" placeholder="السعر اليدوي للجوال..." style="width:100%;padding:9px;border-radius:11px;border:2px solid #38bdf8;font-size:16px;font-weight:900;font-family:monospace;text-align:center">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
        <button type="button" id="mgFxSaveMobBtn" style="padding:10px;border-radius:12px;border:none;background:#059669;color:#fff;font-size:12.5px;font-weight:900;cursor:pointer">💾 حفظ المصدر</button>
        <button type="button" id="mgFxOpenDbBtn" style="padding:10px;border-radius:12px;border:none;background:#0284c7;color:#fff;font-size:12.5px;font-weight:900;cursor:pointer">🌐 تحديث بالقاعدة</button>
      </div>
    </div>`;
    m.style.display = 'flex';
    document.getElementById('mgFxSaveMobBtn').onclick = () => {
      const sel = m.querySelector('input[name="mgFxMode"]:checked')?.value || 'db';
      const val = parseFloat(document.getElementById('mgMobFxInput').value || '0');
      localStorage.setItem(LS_FX_MODE, sel);
      if (sel === 'mobile_custom' && val > 0) localStorage.setItem(LS_FX_CUSTOM, String(val));
      else if (sel === 'bourse' && bourseRate > 0) localStorage.setItem(LS_FX_CUSTOM, String(bourseRate));
      applyEffectiveRateToUI();
      m.style.display = 'none';
      const msgs = { db: '🏢 تم ربط الدولار بسعر المنشأة المركزي', saas: '🌐 تم ربط الدولار بسعر ساس العام', bourse: '🏛️ تم ربط الدولار بسعر البورصة الحي', mobile_custom: `📱 تم اعتماد السعر اليدوي للجوال: ${val.toLocaleString('en-US')} ج.س` };
      if (typeof window.showFloatingToast === 'function') window.showFloatingToast(msgs[sel] || msgs.db);
    };
    document.getElementById('mgFxOpenDbBtn').onclick = () => {
      m.style.display = 'none';
      if (window.SuiteFXManager && typeof window.SuiteFXManager.openModal === 'function') window.SuiteFXManager.openModal();
    };
  }

  // ── Modern Mobile Bourse Ticker (Works on ALL 4 UIs + SaaS Master Lock + User Toggle) ──
  function injectBourseStyles() {
    if (document.getElementById('mgMobBourseCss')) return;
    const s = document.createElement('style'); s.id = 'mgMobBourseCss';
    s.textContent = `
      #mgMobileBourseWrap{width:100%;display:flex;align-items:center;gap:6px;padding:4px 8px;background:linear-gradient(90deg,#041326,#062c2b,#041326);border-bottom:1.8px solid rgba(16,185,129,.55);color:#ecfdf5;font-family:Cairo,Tajawal,sans-serif;font-size:11px;font-weight:900;direction:rtl;overflow:hidden;position:relative;z-index:25;flex-shrink:0}
      #mgMobileBourseWrap .mb-badge{background:linear-gradient(135deg,#059669,#0284c7);color:#fff;padding:2px 7px;border-radius:999px;font-size:10px;white-space:nowrap;flex-shrink:0;display:inline-flex;align-items:center;gap:3px}
      #mgMobileBourseWrap .mb-track{flex:1;overflow:hidden;white-space:nowrap;mask-image:linear-gradient(90deg,transparent,#000 6%,#000 94%,transparent)}
      #mgMobileBourseWrap .mb-run{display:inline-flex;gap:18px;align-items:center;animation:mgBourseMarquee var(--mb-spd,26s) linear infinite !important}
      #mgMobileBourseWrap:hover .mb-run,#mgMobileBourseWrap:active .mb-run{animation-play-state:paused !important}
      #mgMobileBourseWrap .mb-item{display:inline-flex;align-items:center;gap:5px;background:rgba(255,255,255,.08);padding:2px 8px;border-radius:999px;border:1px solid rgba(52,211,153,.35)}
      #mgMobileBourseWrap .mb-hide{border:1px solid rgba(255,255,255,.3);background:rgba(0,0,0,.35);color:#fde047;border-radius:8px;padding:2px 6px;font-size:10px;font-weight:900;cursor:pointer;flex-shrink:0}
      #mgMobileBourseToggleMini{position:fixed;bottom:76px;left:10px;z-index:45;padding:6px 10px;border-radius:16px;background:linear-gradient(135deg,#0f172a,#1e293b);color:#ffffff;border:2px solid #38bdf8;font-size:11px;font-weight:900;box-shadow:0 6px 18px rgba(0,0,0,.45);cursor:pointer;display:none;align-items:center;gap:6px}
      #mgMobileBourseToggleMini .mb-cnt-req{background:#dc2626;color:#fff;min-width:20px;height:20px;padding:0 5px;border-radius:999px;font-size:10.5px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;border:1.5px solid #fff}
      #mgMobileBourseToggleMini .mb-cnt-off{background:#059669;color:#fff;min-width:20px;height:20px;padding:0 5px;border-radius:999px;font-size:10.5px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;border:1.5px solid #fff}
      @keyframes mgBourseMarquee{0%{transform:translateX(-15%)}100%{transform:translateX(85%)}}
      html[data-theme-mode="light"] #mgMobileBourseWrap,html[data-mode="light"] #mgMobileBourseWrap{background:linear-gradient(90deg,#ecfdf5,#fffbeb,#eff6ff)!important;color:#020617!important;border-bottom:2.5px solid #047857!important}
      html[data-theme-mode="light"] #mgMobileBourseWrap .mb-item,html[data-mode="light"] #mgMobileBourseWrap .mb-item{background:#ffffff!important;color:#020617!important;border:1.8px solid #047857!important}
      html[data-theme-mode="light"] #mgMobileBourseWrap .mb-hide,html[data-mode="light"] #mgMobileBourseWrap .mb-hide{background:#0f172a!important;color:#fff!important}
    `;
    document.head.appendChild(s);
  }

  function renderBourseBar() {
    injectBourseStyles();
    if (isHidden('mobile:bourse_ticker')) {
      document.getElementById('mgMobileBourseWrap')?.remove();
      document.getElementById('mgMobileBourseToggleMini')?.remove();
      return;
    }
    const reqItems = st.bourseItems.filter(it => (it.type || '') === 'order' || /طلب|buy|request|مطلوب/i.test(String(it.type || it.title || '')));
    const offItems = st.bourseItems.filter(it => !reqItems.includes(it));
    const reqCount = reqItems.length;
    const offCount = offItems.length;
    // Sync Row-2 Bourse Header Button live dual badges (Red Requests + Green Offers) if present!
    const r2Req = document.getElementById('row2BourseReqCnt');
    const r2Off = document.getElementById('row2BourseOffCnt');
    if (r2Req) { r2Req.textContent = String(reqCount); r2Req.style.display = reqCount > 0 ? 'inline-flex' : 'none'; }
    if (r2Off) { r2Off.textContent = String(offCount); r2Off.style.display = offCount > 0 ? 'inline-flex' : 'none'; }
    const hasRow2Btn = !!document.getElementById('row2BourseHeaderBtn');
    let mini = document.getElementById('mgMobileBourseToggleMini');
    if (!mini && !hasRow2Btn) {
      mini = document.createElement('button');
      mini.id = 'mgMobileBourseToggleMini';
      mini.type = 'button';
      mini.onclick = () => openBourseControlDrawer();
      document.body.appendChild(mini);
    }
    if (mini) {
      mini.innerHTML = `<span>🏛️ البورصة</span>` +
        (reqCount > 0 ? `<span class="mb-cnt-req" title="طلبات شراء">${reqCount}</span>` : '') +
        (offCount > 0 ? `<span class="mb-cnt-off" title="عروض بيع">${offCount}</span>` : '') +
        (reqCount === 0 && offCount === 0 ? `<span class="mb-cnt-off">0</span>` : '');
    }
    let bar = document.getElementById('mgMobileBourseWrap');
    if (st.userHideBourse) {
      if (bar) bar.style.display = 'none';
      if (mini) mini.style.display = hasRow2Btn ? 'none' : 'inline-flex';
      return;
    }
    if (mini) mini.style.display = 'none';
    if (!bar) {
      bar = document.createElement('div');
      bar.id = 'mgMobileBourseWrap';
      const anchor = document.querySelector('header.app-main-header, header.topbar, header.hdr');
      if (anchor && anchor.parentNode) anchor.parentNode.insertBefore(bar, anchor.nextSibling);
      else document.body.insertBefore(bar, document.body.firstChild);
    }
    bar.style.setProperty('--mb-spd', st.bourseSpeedSec + 's');
    bar.style.display = 'flex';
    const filteredList = st.bourseFilter === 'offer' ? offItems : (st.bourseFilter === 'order' ? reqItems : st.bourseItems);
    const items = filteredList.length ? filteredList : [
      { id: 'info', type: 'offer', sender_name: 'بورصة السيطرة', text: 'أرسل عرضك أو طلبك عبر واتساب البورصة ليظهر لحظياً', phone: '201550886559', deal_code: '0' }
    ];
    const htmlItems = items.slice(0, 14).map((it, idx) => {
      const isReq = (it.type || '') === 'order';
      const bg = isReq ? 'rgba(220,38,38,.25)' : 'rgba(5,150,105,.25)';
      const bc = isReq ? '#f87171' : '#34d399';
      const tag = isReq ? '🔴 طلب' : '🟢 عرض';
      const txt = String(it.text || it.item_name || it.title || 'عرض تجاري').replace(/</g, '&lt;');
      const nm = String(it.sender_name || '').replace(/</g, '&lt;');
      const waNum = (it.privacy === 'masked' || !it.phone) ? '201550886559' : String(it.phone).replace(/\D/g, '');
      const waMsg = encodeURIComponent(it.privacy === 'masked' ? `تواصل ${it.deal_code || ''}` : `مرحباً ${it.sender_name || ''}، بخصوص إعلانك في بورصة السيطرة (#${it.deal_code || ''}): ${it.text || ''}`);
      return `<a class="mb-item" href="https://wa.me/${waNum}?text=${waMsg}" target="_blank" rel="noopener" style="text-decoration:none;color:inherit;background:${bg};border-color:${bc};cursor:pointer" title="اضغط لفتح محادثة واتساب مباشرة">${tag} <b>${nm}</b>: ${txt}</a>`;
    }).join('');
    bar.innerHTML = `<button type="button" class="mb-badge" id="mgBourseOpenDrawerBtn" style="border:none;cursor:pointer">🏛️ البورصة <span style="background:#dc2626;padding:0 4px;border-radius:99px">${reqCount}</span><span style="background:#059669;padding:0 4px;border-radius:99px">${offCount}</span></button><div class="mb-track"><div class="mb-run">${htmlItems}</div></div><button type="button" class="mb-hide" title="إخفاء الشريط">✕</button>`;
    bar.querySelector('#mgBourseOpenDrawerBtn').onclick = () => openBourseControlDrawer();
    bar.querySelector('.mb-hide').onclick = () => {
      st.userHideBourse = true;
      localStorage.setItem(LS_BOURSE_USER_HIDE, '1');
      renderBourseBar();
    };
  }

  function openBourseControlDrawer() {
    let m = document.getElementById('mgBourseCtrlModal');
    if (!m) {
      m = document.createElement('div'); m.id = 'mgBourseCtrlModal';
      m.style.cssText = 'position:fixed;inset:0;z-index:99997;background:rgba(2,6,23,.85);display:flex;align-items:flex-end;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif';
      m.addEventListener('click', (e) => { if (e.target === m) m.style.display = 'none'; });
      document.body.appendChild(m);
    }
    const all = [...(st.ownerPending || []).map(x => Object.assign({ _vip: 1 }, x)), ...st.bourseItems].filter(it => {
      if (st.bourseFilter === 'offer') return (it.type || 'offer') !== 'order';
      if (st.bourseFilter === 'order') return (it.type || '') === 'order';
      return true;
    });
    const rowHtml = (it) => {
      const isReq = (it.type || '') === 'order';
      const waNum = (it.privacy === 'masked' || !it.phone) ? '201550886559' : String(it.phone).replace(/\D/g, '');
      const waMsg = encodeURIComponent(it.privacy === 'masked' ? `تواصل ${it.deal_code || ''}` : `مرحباً، بخصوص إعلانك بالبورصة (#${it.deal_code || ''}): ${it.text || ''}`);
      return `<div style="padding:10px;border-radius:14px;border:2px solid ${it._vip ? '#f59e0b' : (isReq ? '#ef4444' : '#10b981')};background:var(--ml-surface-2,#15213a);display:grid;gap:6px;font-size:12px">
        <div style="display:flex;justify-content:space-between;align-items:center"><b>${it._vip ? '👑 سبق المالك (' + Math.ceil((it.pending_owner_sec || 60) / 60) + 'د) ' : ''}${isReq ? '🔴 طلب' : '🟢 عرض'} #${it.deal_code || ''} — ${String(it.sender_name || '').replace(/</g, '&lt;')}</b><small>${it.time || ''}</small></div>
        <div>${String(it.text || '').replace(/</g, '&lt;')}</div>
        <div style="display:flex;gap:6px;flex-wrap:wrap">
          <a href="https://wa.me/${waNum}?text=${waMsg}" target="_blank" rel="noopener" style="padding:5px 9px;border-radius:9px;background:#059669;color:#fff;text-decoration:none;font-size:11px;font-weight:900">💬 واتساب</a>
          <button type="button" onclick="window.MgMobileGovBourse2027.closeDeal('${it.id || ''}')" style="padding:5px 9px;border-radius:9px;border:none;background:#0284c7;color:#fff;font-size:11px;font-weight:900;cursor:pointer">✅ تم</button>
          <button type="button" onclick="window.MgMobileGovBourse2027.reportItem('${it.id || ''}','${String(it.phone || it.sender_name || '').replace(/'/g, '')}')" style="padding:5px 9px;border-radius:9px;border:none;background:#d97706;color:#fff;font-size:11px;font-weight:900;cursor:pointer">🚩 إبلاغ</button>
          <button type="button" onclick="window.MgMobileGovBourse2027.blockSender('${String(it.phone || it.sender_name || '').replace(/'/g, '')}')" style="padding:5px 9px;border-radius:9px;border:none;background:#dc2626;color:#fff;font-size:11px;font-weight:900;cursor:pointer">🚫 حظر</button>
        </div>
      </div>`;
    };
    m.innerHTML = `<div style="width:100%;max-width:520px;max-height:88vh;overflow-y:auto;background:var(--ml-surface,#0b1222);color:var(--ml-text,#f8fafc);border-radius:24px 24px 0 0;border-top:3px solid #10b981;padding:14px;display:grid;gap:10px">
      <div style="display:flex;justify-content:space-between;align-items:center"><b style="font-size:14.5px">🏛️ مركز التحكم ببورصة السيطرة (عروض • طلبات • بلاغات • حظر)</b><button type="button" onclick="document.getElementById('mgBourseCtrlModal').style.display='none'" style="width:30px;height:30px;border-radius:999px;border:none;background:#dc2626;color:#fff;font-weight:900;cursor:pointer">✕</button></div>
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        <button type="button" onclick="window.MgMobileGovBourse2027.setFilter('all')" style="flex:1;padding:7px;border-radius:10px;border:none;background:${st.bourseFilter==='all'?'#0284c7':'#334155'};color:#fff;font-weight:900;font-size:11px;cursor:pointer">الكل (${st.bourseItems.length})</button>
        <button type="button" onclick="window.MgMobileGovBourse2027.setFilter('offer')" style="flex:1;padding:7px;border-radius:10px;border:none;background:${st.bourseFilter==='offer'?'#059669':'#334155'};color:#fff;font-weight:900;font-size:11px;cursor:pointer">🟢 عروض</button>
        <button type="button" onclick="window.MgMobileGovBourse2027.setFilter('order')" style="flex:1;padding:7px;border-radius:10px;border:none;background:${st.bourseFilter==='order'?'#dc2626':'#334155'};color:#fff;font-weight:900;font-size:11px;cursor:pointer">🔴 طلبات</button>
      </div>
      <div style="display:flex;gap:6px">
        <button type="button" onclick="window.MgMobileGovBourse2027.toggleBourseUser(); document.getElementById('mgBourseCtrlModal').style.display='none';" style="flex:1;padding:8px;border-radius:11px;border:none;background:#0284c7;color:#fff;font-weight:900;font-size:11.5px;cursor:pointer">${st.userHideBourse ? '👁️ إظهار الشريط المتحرك' : '🙈 إخفاء الشريط (أيقونة بالأرقام فقط)'}</button>
        <button type="button" onclick="window.MgMobileGovBourse2027.cycleSpeed()" style="padding:8px 10px;border-radius:11px;border:none;background:#475569;color:#fff;font-weight:900;font-size:11.5px;cursor:pointer">⚡ سرعة (${st.bourseSpeedSec<=16?'سريع':(st.bourseSpeedSec>=36?'بطيء':'متوسط')})</button>
      </div>
      <div style="display:grid;gap:8px">${all.length ? all.slice(0, 30).map(rowHtml).join('') : '<div style="text-align:center;opacity:.75;padding:16px">لا توجد عروض أو طلبات نشطة حالياً</div>'}</div>
    </div>`;
    m.style.display = 'flex';
  }

  async function init() {
    applyEffectiveRateToUI();
    // Add long-press / click option on FX buttons for Mobile FX Settings
    const fxBtn = document.getElementById('fxBox');
    if (fxBtn) { fxBtn.style.cursor = 'pointer'; fxBtn.onclick = openMobileFxSettingsModal; }
    const fxMain = document.getElementById('quickFxRateHeaderBtn');
    if (fxMain && !fxMain.dataset.mobFxBound) {
      fxMain.dataset.mobFxBound = '1';
      fxMain.addEventListener('contextmenu', (e) => { e.preventDefault(); openMobileFxSettingsModal(); });
    }
    // Add FX settings button inside theme drawer if present
    const td = document.getElementById('suiteQuickThemeDrawer');
    if (td && !document.getElementById('mgDrawerMobFxBtn')) {
      const b = document.createElement('button');
      b.id = 'mgDrawerMobFxBtn'; b.type = 'button';
      b.textContent = '💱 إعداد سعر الدولار (قاعدة البيانات ⇄ خاص بالجوال)';
      b.style.cssText = 'width:100%;margin-top:6px;padding:7px;border-radius:10px;border:1.5px solid #10b981;background:#064e3b;color:#fff;font-size:10px;font-weight:900;cursor:pointer';
      b.onclick = () => { td.classList.add('hidden'); openMobileFxSettingsModal(); };
      td.appendChild(b);
    }
    // 1. Fetch SaaS Governance Policy
    try {
      const res = await fetch('api/guardian_vault_api.php?action=get_mobile_governance_policy&_t=' + Date.now(), { credentials: 'same-origin', cache: 'no-store', headers: authHeaders() });
      const j = await res.json().catch(() => null);
      if (j && j.success && j.policy) st.policy = j.policy;
    } catch (e) {}
    applyGlobalGovernanceCSS();
    // 2. Fetch Live Bourse Ticker + Auto-Poll every 20s when visible so Red/Green counters stay 100% live!
    const refreshBourse = async () => {
      if (isHidden('mobile:bourse_ticker')) return;
      try {
        const rb = await fetch('api/market_broker_ticker.php?action=list&_t=' + Date.now(), { credentials: 'same-origin', cache: 'no-store', headers: authHeaders() });
        const jb = await rb.json().catch(() => null);
        if (jb && Array.isArray(jb.items || jb.data || jb.offers)) st.bourseItems = jb.items || jb.data || jb.offers;
        st.ownerPending = (jb && Array.isArray(jb.owner_pending)) ? jb.owner_pending : [];
      } catch (e) {}
      renderBourseBar();
      applyEffectiveRateToUI();
    };
    if (!isHidden('mobile:bourse_ticker')) {
      await refreshBourse();
      if (!window.__mgBoursePollStarted) {
        window.__mgBoursePollStarted = true;
        setInterval(() => { if (!document.hidden && navigator.onLine) refreshBourse(); }, 20000);
      }
    }
    setTimeout(applyEffectiveRateToUI, 2200);
  }

  window.MgMobileGovBourse2027 = {
    isHidden, openFxSettings: openMobileFxSettingsModal, openBourseDrawer: openBourseControlDrawer,
    getEffectiveRate,
    setFilter(f) { st.bourseFilter = f || 'all'; renderBourseBar(); openBourseControlDrawer(); },
    cycleSpeed() { st.bourseSpeedSec = st.bourseSpeedSec <= 16 ? 26 : (st.bourseSpeedSec >= 36 ? 16 : 38); localStorage.setItem('mg_mob_bourse_speed_v1', String(st.bourseSpeedSec)); renderBourseBar(); openBourseControlDrawer(); },
    toggleBourseUser() { st.userHideBourse = !st.userHideBourse; localStorage.setItem(LS_BOURSE_USER_HIDE, st.userHideBourse ? '1' : '0'); renderBourseBar(); },
    async closeDeal(id) {
      await fetch('api/market_broker_ticker.php?action=close_deal', { method: 'POST', credentials: 'same-origin', headers: Object.assign({ 'Content-Type': 'application/json' }, authHeaders()), body: JSON.stringify({ id }) }).catch(() => {});
      st.bourseItems = st.bourseItems.filter(x => x.id !== id); st.ownerPending = (st.ownerPending || []).filter(x => x.id !== id);
      renderBourseBar(); openBourseControlDrawer();
    },
    async reportItem(id, phone) {
      const r = await fetch('api/market_broker_ticker.php?action=report', { method: 'POST', credentials: 'same-origin', headers: Object.assign({ 'Content-Type': 'application/json' }, authHeaders()), body: JSON.stringify({ id, phone }) }).then(x => x.json()).catch(() => null);
      if (typeof window.showFloatingToast === 'function') window.showFloatingToast(r?.owner_alert || '🚩 تم رفع البلاغ للإدارة للمراجعة');
    },
    async blockSender(phone) {
      if (!phone || !confirm('حظر هذا الرقم/المعلن نهائياً من البورصة؟')) return;
      await fetch('api/market_broker_ticker.php?action=block_sender', { method: 'POST', credentials: 'same-origin', headers: Object.assign({ 'Content-Type': 'application/json' }, authHeaders()), body: JSON.stringify({ phone }) }).catch(() => {});
      st.bourseItems = st.bourseItems.filter(x => (x.phone || x.sender_name) !== phone);
      renderBourseBar(); openBourseControlDrawer();
      if (typeof window.showFloatingToast === 'function') window.showFloatingToast('🚫 تم حظر المعلن وإزالة إعلاناته فوراً');
    }
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
