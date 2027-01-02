/**
 * AL-SAYTARA ERP 2027 — Unified Mobile SaaS Governance + Modern Bourse Ticker + Flexible USD FX Engine
 * Applies identically across ALL 4 Mobile UIs (Classic, Zen Global, Side-Rail Pro, Fintech Cards) & ALL Themes
 */
(function () {
  if (window.MgMobileGovBourse2027) return;

  const LS_BOURSE_USER_HIDE = 'mg_mob_user_hide_bourse_v1';
  const LS_FX_MODE = 'mg_mob_fx_mode_v1'; // 'db' | 'mobile_custom'
  const LS_FX_CUSTOM = 'mg_mob_fx_custom_rate_v1';

  const SPEED_MAP = [58, 48, 39, 31, 25, 19, 14, 10, 7.5, 5];
  const PX_PER_SEC = [22, 30, 38, 48, 60, 74, 92, 115, 145, 185];
  const clampSpd = (v, def = 4) => Math.min(10, Math.max(1, Number(v) || def));
  const st = {
    policy: { enabled: false, hidden_sidebar: [], hidden_items: [], locked_features: [] },
    bourseItems: [],
    ownerPending: [],
    lastStripSig: '',
    bourseFilter: 'all', // 'all' | 'offer' | 'order'
    showReq: localStorage.getItem('mg_mob_bourse_show_req_v1') !== '0',
    showOffer: localStorage.getItem('mg_mob_bourse_show_offer_v1') !== '0',
    reqSpeedLvl: clampSpd(localStorage.getItem('mg_mob_bourse_req_spd_v2') || 4, 4),
    offerSpeedLvl: clampSpd(localStorage.getItem('mg_mob_bourse_offer_spd_v2') || 2, 2),
    royalTheme: localStorage.getItem('magaiees_bourse_royal_theme_v1') || 'imperial_emerald_ruby',
    userHideBourse: localStorage.getItem(LS_BOURSE_USER_HIDE) === '1'
  };
  const BOURSE_ROYAL_9_META = [
    ['imperial_emerald_ruby', '1. الزمرد الملكي والياقوت', 'linear-gradient(90deg,#021c16,#053d2e,#021c16)', '#fbbf24', '#fef9c3', 'linear-gradient(90deg,#2b0510,#590c20,#2b0510)', '#ffffff', false],
    ['swiss_sapphire_gold', '2. الكحلي السويسري والذهب', 'linear-gradient(90deg,#06122e,#112a63,#06122e)', '#fbbf24', '#fef08a', 'linear-gradient(90deg,#1e0a36,#3e146b,#1e0a36)', '#ffffff', false],
    ['obsidian_diamond', '3. السبج الأسود والألماس', 'linear-gradient(90deg,#05070d,#111827,#05070d)', '#d4af37', '#6ee7b7', 'linear-gradient(90deg,#140409,#380b18,#140409)', '#fff1f2', false],
    ['ivory_daylight', '4. الورق الملكي النهاري ☀️', 'linear-gradient(90deg,#eef9f2,#ffffff,#eef9f2)', '#033729', '#01241a', 'linear-gradient(90deg,#fff2f4,#ffffff,#fff2f4)', '#520a20', true],
    ['dubai_bronze_amber', '5. برونز دبي والقهوة', 'linear-gradient(90deg,#1c1108,#3b2310,#1c1108)', '#f59e0b', '#fde047', 'linear-gradient(90deg,#290d0a,#571b14,#290d0a)', '#ffedd5', false],
    ['wallstreet_slate_teal', '6. وول ستريت والفيروز', 'linear-gradient(90deg,#041c24,#0a3c4a,#041c24)', '#38bdf8', '#67e8f9', 'linear-gradient(90deg,#111827,#263244,#111827)', '#fde68a', false],
    ['ottoman_jade_crimson', '7. اليشم العثماني والعنابي', 'linear-gradient(90deg,#05241e,#0c4d3e,#05241e)', '#eab308', '#fef08a', 'linear-gradient(90deg,#330712,#6e0f24,#330712)', '#ffffff', false],
    ['london_platinum_navy', '8. بلاتينيوم لندن النهاري ☀️', 'linear-gradient(90deg,#edf2f7,#ffffff,#edf2f7)', '#0f2966', '#0a1d4a', 'linear-gradient(90deg,#fcf5e6,#ffffff,#fcf5e6)', '#3b1a04', true],
    ['monaco_indigo_rose', '9. نيلي موناكو والنبيذي', 'linear-gradient(90deg,#0c0e36,#1e2370,#0c0e36)', '#fbbf24', '#fde047', 'linear-gradient(90deg,#2e0720,#611042,#2e0720)', '#fdf2f8', false]
  ];
  function applyMobileBourseRoyalTheme(tid) {
    const pick = BOURSE_ROYAL_9_META.find(x => x[0] === tid) || BOURSE_ROYAL_9_META[0];
    st.royalTheme = pick[0];
    try { localStorage.setItem('magaiees_bourse_royal_theme_v1', pick[0]); } catch (_) {}
    const rootEl = document.documentElement;
    rootEl.setAttribute('data-bourse-theme', pick[0]);
    rootEl.style.setProperty('--mg-brk-o-bg', pick[2]);
    rootEl.style.setProperty('--mg-brk-o-bdr', pick[3]);
    rootEl.style.setProperty('--mg-brk-o-txt', pick[4]);
    rootEl.style.setProperty('--mg-brk-r-bg', pick[5]);
    rootEl.style.setProperty('--mg-brk-r-txt', pick[6]);
    const gStrip = document.getElementById('mgBourseStripGreen');
    const rStrip = document.getElementById('mgBourseStripRed');
    if (gStrip) { gStrip.style.setProperty('background', pick[2], 'important'); gStrip.style.setProperty('color', pick[4], 'important'); gStrip.style.setProperty('border-bottom-color', pick[3], 'important'); }
    if (rStrip) { rStrip.style.setProperty('background', pick[5], 'important'); rStrip.style.setProperty('color', pick[6], 'important'); rStrip.style.setProperty('border-bottom-color', pick[3], 'important'); }
  }
  applyMobileBourseRoyalTheme(st.royalTheme);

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
      rules.push('#navTabAlerts,#quickSmartAlertsHeaderBtn{display:none!important}');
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
      <button type="button" id="mgFxOpenDualPickerBtn" style="width:100%;padding:9px;border-radius:12px;border:1.5px solid rgba(56,189,248,.55);background:rgba(14,116,144,.22);color:#7dd3fc;font-size:12px;font-weight:900;cursor:pointer">💱 إعداد عملتي المنشأة (الأساسية والأجنبية)</button>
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
    const dualPickerBtn = document.getElementById('mgFxOpenDualPickerBtn');
    if (dualPickerBtn) {
      dualPickerBtn.onclick = () => {
        m.style.display = 'none';
        if (window.MgDualCurrency && typeof window.MgDualCurrency.openPicker === 'function') window.MgDualCurrency.openPicker();
        else if (window.SuiteFXManager && typeof window.SuiteFXManager.openModal === 'function') window.SuiteFXManager.openModal();
      };
    }
  }

  // ── Modern Mobile Bourse Ticker (Works on ALL 4 UIs + SaaS Master Lock + User Toggle) ──
  function injectBourseStyles() {
    if (document.getElementById('mgMobBourseCss')) return;
    const s = document.createElement('style'); s.id = 'mgMobBourseCss';
    s.textContent = `
      #mgMobileBourseWrap{width:100%;display:flex;flex-direction:column;gap:0;padding:0;margin:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;font-size:12.5px;font-weight:900;direction:rtl;overflow:hidden;position:relative;z-index:25;flex-shrink:0;font-variant-numeric:tabular-nums}
      #mgMobileBourseWrap .mb-strip{width:100%;display:flex;align-items:center;overflow:hidden;white-space:nowrap;padding:0;height:32px;min-height:32px;max-height:32px;line-height:1;margin:0;cursor:pointer;direction:ltr}
      #mgMobileBourseWrap .mb-strip-red{background:linear-gradient(90deg,#450a0a,#7f1d1d,#450a0a);color:#fee2e2;border-bottom:1px solid rgba(248,113,113,.45)}
      #mgMobileBourseWrap .mb-strip-green{background:linear-gradient(90deg,#022c22,#065f46,#022c22);color:#d1fae5;border-bottom:1px solid rgba(52,211,153,.5)}
      #mgMobileBourseWrap .mb-run{display:flex;align-items:center;width:max-content;will-change:transform;animation:mgBourseLoop var(--mb-dur,20s) linear infinite !important}
      #mgMobileBourseWrap .mb-seq{display:inline-flex;align-items:center;gap:10px;padding-inline:8px;flex-shrink:0}
      #mgMobileBourseWrap .mb-strip:hover .mb-run,#mgMobileBourseWrap .mb-strip:active .mb-run{animation-play-state:paused !important}
      #mgMobileBourseWrap .mb-item{display:inline-flex;align-items:center;gap:5px;direction:rtl;flex-shrink:0;background:rgba(0,0,0,.28);padding:0 10px;height:24px;min-height:0!important;max-height:24px;border-radius:999px;border:1.2px solid rgba(255,255,255,.36);text-decoration:none;color:inherit;font-size:12.2px!important;line-height:1!important;white-space:nowrap}
      #mgBourseCtrlModal button,#mgBourseCtrlModal input,#mgBourseCtrlModal textarea,#mgMobileFxModal button,#mgMobileFxModal input{min-height:0!important;font-family:'Cairo','Tajawal',system-ui,sans-serif;font-variant-numeric:tabular-nums}
      #mgMobileBourseToggleMini{position:fixed;bottom:62px;left:10px;z-index:45;padding:5px 9px;border-radius:16px;background:linear-gradient(135deg,#0f172a,#1e293b);color:#ffffff;border:2px solid #38bdf8;font-size:11px;font-weight:900;box-shadow:0 6px 18px rgba(0,0,0,.45);cursor:pointer;display:none;align-items:center;gap:6px}
      #mgMobileBourseToggleMini .mb-cnt-req{background:#dc2626;color:#fff;min-width:19px;height:19px;padding:0 4px;border-radius:999px;font-size:10px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;border:1.5px solid #fff}
      #mgMobileBourseToggleMini .mb-cnt-off{background:#059669;color:#fff;min-width:19px;height:19px;padding:0 4px;border-radius:999px;font-size:10px;font-weight:900;display:inline-flex;align-items:center;justify-content:center;border:1.5px solid #fff}
      @keyframes mgBourseLoop{0%{transform:translate3d(-50%,0,0)}100%{transform:translate3d(0%,0,0)}}
      html[data-theme="obsidian-charcoal"] #mgMobileBourseWrap .mb-strip-red{background:linear-gradient(90deg,#1a0307,#5c0b17,#1a0307)!important;border-bottom-color:#991b1b!important}
      html[data-theme="obsidian-charcoal"] #mgMobileBourseWrap .mb-strip-green{background:linear-gradient(90deg,#011a12,#044e39,#011a12)!important;border-bottom-color:#059669!important}
      html[data-theme="midnight-executive"] #mgMobileBourseWrap .mb-strip-red{background:linear-gradient(90deg,#2d0714,#6b1025,#2d0714)!important;border-bottom-color:#e11d48!important}
      html[data-theme="midnight-executive"] #mgMobileBourseWrap .mb-strip-green{background:linear-gradient(90deg,#031f24,#065f46,#031f24)!important;border-bottom-color:#10b981!important}
      html[data-theme-mode="light"] #mgMobileBourseWrap .mb-strip-red,html[data-mode="light"] #mgMobileBourseWrap .mb-strip-red{background:linear-gradient(90deg,#590c20,#881337,#590c20)!important;color:#ffffff!important;border-bottom:1.2px solid #fbbf24!important}
      html[data-theme-mode="light"] #mgMobileBourseWrap .mb-strip-green,html[data-mode="light"] #mgMobileBourseWrap .mb-strip-green{background:linear-gradient(90deg,#022c22,#05543e,#022c22)!important;color:#fef9c3!important;border-bottom:1.2px solid #022c22!important}
      html[data-theme="warm-alabaster"] #mgMobileBourseWrap .mb-strip-red{background:linear-gradient(90deg,#590c20,#881337,#590c20)!important;color:#fff7ed!important;border-bottom:1.2px solid #fbbf24!important}
      html[data-theme="warm-alabaster"] #mgMobileBourseWrap .mb-strip-green{background:linear-gradient(90deg,#022c22,#05543e,#022c22)!important;color:#fef9c3!important}
      html[data-theme-mode="light"] #mgMobileBourseWrap .mb-item,html[data-mode="light"] #mgMobileBourseWrap .mb-item{background:rgba(2,6,23,.34)!important;color:#ffffff!important;border:1.2px solid rgba(254,240,138,.62)!important}
    `;
    document.head.appendChild(s);
  }

  function renderBourseBar() {
    injectBourseStyles();
    if (isHidden('mobile:bourse_ticker')) {
      document.getElementById('mgMobileBourseWrap')?.remove();
      document.getElementById('mgMobileBourseToggleMini')?.remove();
      if (window.MgMobileTopChrome) window.MgMobileTopChrome.syncHeight();
      return;
    }
    const reqItems = st.bourseItems.filter(it => (it.type || '') === 'order' || /طلب|buy|request|مطلوب/i.test(String(it.type || it.title || '')));
    const offItems = st.bourseItems.filter(it => !reqItems.includes(it));
    const reqCount = reqItems.length;
    const offCount = offItems.length;
    // Keep Row-2 Bourse Header Button clean icon-only (no side red/green count circles per v213 spec)
    const r2Req = document.getElementById('row2BourseReqCnt');
    const r2Off = document.getElementById('row2BourseOffCnt');
    if (r2Req) { r2Req.textContent = String(reqCount); r2Req.style.display = 'none'; }
    if (r2Off) { r2Off.textContent = String(offCount); r2Off.style.display = 'none'; }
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
    const anyVisible = !st.userHideBourse && (st.showReq || st.showOffer);
    if (!anyVisible) {
      if (bar) bar.style.display = 'none';
      if (mini) mini.style.display = hasRow2Btn ? 'none' : 'inline-flex';
      if (window.MgMobileTopChrome) window.MgMobileTopChrome.syncHeight();
      return;
    }
    if (mini) mini.style.display = 'none';
    if (!bar) {
      bar = document.createElement('div');
      bar.id = 'mgMobileBourseWrap';
      const chromeHost = document.getElementById('mgMobileTopChrome');
      const anchor = document.querySelector('header.app-main-header, header.topbar, header.hdr');
      if (chromeHost) chromeHost.appendChild(bar);
      else if (anchor && anchor.parentNode) anchor.parentNode.insertBefore(bar, anchor.nextSibling);
      else document.body.insertBefore(bar, document.body.firstChild);
    }
    const buildUnitHtml = (list, isReqStrip) => {
      const src = list.length ? list : [{
        id: isReqStrip ? 'info-req' : 'info-off',
        type: isReqStrip ? 'order' : 'offer',
        sender_name: isReqStrip ? 'شريط الطلب' : 'شريط العرض',
        text: isReqStrip ? 'أرسل طلبك عبر واتساب البورصة ليظهر فوراً للجميع' : 'أرسل عرضك عبر واتساب البورصة ليظهر فوراً للجميع',
        phone: '201550886559', deal_code: '0'
      }];
      return src.slice(0, 14).map((it) => {
        const tag = isReqStrip ? '🔴 طلب' : '🟢 عرض';
        const txt = String(it.text || it.item_name || it.title || '').replace(/</g, '&lt;');
        const nm = String(it.sender_name || '').replace(/</g, '&lt;');
        const waNum = (it.privacy === 'masked' || !it.phone) ? '201550886559' : String(it.phone).replace(/\D/g, '');
        const waMsg = encodeURIComponent(it.privacy === 'masked' ? `تواصل ${it.deal_code || ''}` : `مرحباً ${it.sender_name || ''}، بخصوص إعلانك في بورصة السيطرة (#${it.deal_code || ''}): ${it.text || ''}`);
        return `<a class="mb-item" href="https://wa.me/${waNum}?text=${waMsg}" target="_blank" rel="noopener" onclick="event.stopPropagation()">${tag} <b>${nm}</b>: ${txt}</a>`;
      }).join('');
    };
    const reqUnit = st.showReq ? buildUnitHtml(reqItems, true) : '';
    const offUnit = st.showOffer ? buildUnitHtml(offItems, false) : '';
    const sig = `${st.showReq ? 1 : 0}|${st.showOffer ? 1 : 0}|${reqUnit}|||${offUnit}`;
    const applySpeedOnly = () => {
      const applyOne = (stripEl, lvl) => {
        if (!stripEl) return;
        const run = stripEl.querySelector('.mb-run');
        const seq = stripEl.querySelector('.mb-seq');
        if (!run || !seq) return;
        const w = seq.scrollWidth || 400;
        const pps = PX_PER_SEC[clampSpd(lvl) - 1] || 48;
        run.style.setProperty('--mb-dur', Math.max(4, +(w / pps).toFixed(2)) + 's');
      };
      applyOne(bar.querySelector('#mgBourseStripRed'), st.reqSpeedLvl);
      applyOne(bar.querySelector('#mgBourseStripGreen'), st.offerSpeedLvl);
    };
    bar.style.display = 'flex';
    if (st.lastStripSig === sig && bar.childElementCount > 0) {
      applySpeedOnly();
      if (window.MgMobileTopChrome) window.MgMobileTopChrome.syncHeight();
      return;
    }
    st.lastStripSig = sig;
    const redStripHtml = st.showReq ? `<div class="mb-strip mb-strip-red" id="mgBourseStripRed" title="شريط الطلبات — اضغط لفتح البورصة"><div class="mb-run"><div class="mb-seq">${reqUnit}</div></div></div>` : '';
    const greenStripHtml = st.showOffer ? `<div class="mb-strip mb-strip-green" id="mgBourseStripGreen" title="شريط العروض — اضغط لفتح البورصة"><div class="mb-run"><div class="mb-seq">${offUnit}</div></div></div>` : '';
    bar.innerHTML = redStripHtml + greenStripHtml;
    const fillSeamless = (stripEl, unitHtml, lvl) => {
      if (!stripEl) return;
      const run = stripEl.querySelector('.mb-run');
      const seq1 = stripEl.querySelector('.mb-seq');
      if (!run || !seq1) return;
      const viewW = stripEl.clientWidth || window.innerWidth || 420;
      const unitW = Math.max(seq1.scrollWidth || 120, 60);
      const reps = Math.min(24, Math.max(1, Math.ceil((viewW + 120) / unitW)));
      if (reps > 1) seq1.innerHTML = unitHtml.repeat(reps);
      const seq2 = seq1.cloneNode(true);
      seq2.setAttribute('aria-hidden', 'true');
      run.appendChild(seq2);
      const seqW = seq1.scrollWidth || (unitW * reps);
      const pps = PX_PER_SEC[clampSpd(lvl) - 1] || 48;
      run.style.setProperty('--mb-dur', Math.max(4, +(seqW / pps).toFixed(2)) + 's');
    };
    fillSeamless(bar.querySelector('#mgBourseStripRed'), reqUnit, st.reqSpeedLvl);
    fillSeamless(bar.querySelector('#mgBourseStripGreen'), offUnit, st.offerSpeedLvl);
    const rs = bar.querySelector('#mgBourseStripRed'); if (rs) rs.onclick = () => openBourseControlDrawer();
    const gs = bar.querySelector('#mgBourseStripGreen'); if (gs) gs.onclick = () => openBourseControlDrawer();
    applyMobileBourseRoyalTheme(st.royalTheme);
    if (window.MgMobileTopChrome) window.MgMobileTopChrome.syncHeight();
  }

  function openBourseControlDrawer() {
    let m = document.getElementById('mgBourseCtrlModal');
    if (!m) {
      m = document.createElement('div'); m.id = 'mgBourseCtrlModal';
      m.style.cssText = 'position:fixed;inset:0;z-index:99997;background:rgba(2,6,23,.85);display:flex;align-items:flex-end;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif';
      m.addEventListener('click', (e) => { if (e.target === m) m.style.display = 'none'; });
      document.body.appendChild(m);
    }
    const qNorm = String(st.searchQuery || '').trim().toLowerCase();
    const all = [...(st.ownerPending || []).map(x => Object.assign({ _vip: 1 }, x)), ...st.bourseItems].filter(it => {
      if (st.bourseFilter === 'offer' && (it.type || 'offer') === 'order') return false;
      if (st.bourseFilter === 'order' && (it.type || '') !== 'order') return false;
      if (qNorm && !`${it.text || ''} ${it.sender_name || ''} ${it.deal_code || ''} ${it.phone || ''}`.toLowerCase().includes(qNorm)) return false;
      return true;
    });
    const rowHtml = (it) => {
      const isReq = (it.type || '') === 'order';
      const waNum = (it.privacy === 'masked' || !it.phone) ? '201550886559' : String(it.phone).replace(/\D/g, '');
      const waMsg = encodeURIComponent(it.privacy === 'masked' ? `تواصل ${it.deal_code || ''}` : `مرحباً، بخصوص إعلانك بالبورصة (#${it.deal_code || ''}): ${it.text || ''}`);
      const imgHtml = it.image_url ? `<img src="${String(it.image_url).replace(/"/g, '&quot;')}" alt="صورة الإعلان" onclick="window.open(this.src,'_blank')" style="width:100%;max-height:170px;object-fit:cover;border-radius:10px;border:1.5px solid rgba(255,255,255,.25);cursor:pointer">` : '';
      return `<div style="padding:10px;border-radius:14px;border:2px solid ${it._vip ? '#f59e0b' : (isReq ? '#ef4444' : '#10b981')};background:var(--ml-surface-2,#15213a);display:grid;gap:6px;font-size:12px">
        <div style="display:flex;justify-content:space-between;align-items:center"><b>${isReq ? '🔴 طلب' : '🟢 عرض'} #${it.deal_code || ''} — ${String(it.sender_name || '').replace(/</g, '&lt;')}</b><small>${it.time || ''}</small></div>
        <div>${String(it.text || '').replace(/</g, '&lt;')}</div>
        ${imgHtml}
        <div style="display:flex;gap:6px;flex-wrap:wrap">
          <a href="https://wa.me/${waNum}?text=${waMsg}" target="_blank" rel="noopener" style="padding:5px 9px;border-radius:9px;background:#059669;color:#fff;text-decoration:none;font-size:11px;font-weight:900">💬 واتساب</a>
          <button type="button" onclick="window.MgMobileGovBourse2027.closeDeal('${it.id || ''}')" style="padding:5px 9px;border-radius:9px;border:none;background:#0284c7;color:#fff;font-size:11px;font-weight:900;cursor:pointer">✅ تم</button>
          <button type="button" onclick="window.MgMobileGovBourse2027.reportItem('${it.id || ''}','${String(it.phone || it.sender_name || '').replace(/'/g, '')}')" style="padding:5px 9px;border-radius:9px;border:none;background:#d97706;color:#fff;font-size:11px;font-weight:900;cursor:pointer">🚩 إبلاغ</button>
          <button type="button" onclick="window.MgMobileGovBourse2027.blockSender('${String(it.phone || it.sender_name || '').replace(/'/g, '')}')" style="padding:5px 9px;border-radius:9px;border:none;background:#dc2626;color:#fff;font-size:11px;font-weight:900;cursor:pointer">🚫 حظر</button>
        </div>
      </div>`;
    };
    const mkCtrl = (kind, label, color, enabled, lvl) => `
      <div style="padding:8px 10px;border-radius:13px;border:1.8px solid ${color};background:var(--ml-surface-2,#15213a);display:grid;gap:6px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap">
          <b style="font-size:12px;line-height:1.2">${label}</b>
          <div style="display:flex;align-items:center;gap:5px">
            <button type="button" onclick="window.MgMobileGovBourse2027.stepStripSpeed('${kind}',-1)" style="width:26px;height:24px;min-height:0!important;padding:0!important;border-radius:7px;border:1px solid rgba(255,255,255,.22);background:#334155;color:#fff;font-weight:900;font-size:13px;line-height:1;cursor:pointer">−</button>
            <span style="min-width:42px;text-align:center;font-weight:900;font-size:11.5px;line-height:1">${lvl} / 10</span>
            <button type="button" onclick="window.MgMobileGovBourse2027.stepStripSpeed('${kind}',1)" style="width:26px;height:24px;min-height:0!important;padding:0!important;border-radius:7px;border:1px solid rgba(255,255,255,.22);background:#334155;color:#fff;font-weight:900;font-size:13px;line-height:1;cursor:pointer">+</button>
            <button type="button" onclick="window.MgMobileGovBourse2027.toggleStrip('${kind}')" style="height:24px;min-height:0!important;padding:0 9px!important;border-radius:999px;border:none;background:${enabled?color:'#475569'};color:#fff;font-weight:900;font-size:10.5px;line-height:1;cursor:pointer">${enabled ? '✅ تشغيل' : '⛔ إيقاف'}</button>
          </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(10,minmax(0,1fr));gap:3px;width:100%">
          ${[1,2,3,4,5,6,7,8,9,10].map(n => `<button type="button" onclick="window.MgMobileGovBourse2027.setStripSpeed('${kind}',${n})" style="width:100%;height:23px;min-height:0!important;padding:0!important;border-radius:6px;border:1px solid ${lvl===n?'#fef08a':'rgba(148,163,184,.28)'};background:${lvl===n?color:'#1e293b'};color:#fff;font-weight:900;font-size:10.5px;line-height:1;cursor:pointer">${n}</button>`).join('')}
        </div>
      </div>`;
    const addFormHtml = st.showAddForm ? `
      <div style="padding:10px;border-radius:14px;border:2px solid #38bdf8;background:var(--ml-surface-2,#0f1c36);display:grid;gap:7px">
        <div style="display:flex;gap:6px">
          <button type="button" onclick="window.MgMobileGovBourse2027.setPostType('offer')" style="flex:1;padding:7px;border-radius:10px;border:none;background:${(st.postType||'offer')==='offer'?'#059669':'#334155'};color:#fff;font-weight:900;font-size:12px;cursor:pointer">🟢 عرض بيع</button>
          <button type="button" onclick="window.MgMobileGovBourse2027.setPostType('order')" style="flex:1;padding:7px;border-radius:10px;border:none;background:${st.postType==='order'?'#dc2626':'#334155'};color:#fff;font-weight:900;font-size:12px;cursor:pointer">🔴 طلب شراء</button>
        </div>
        <textarea id="mgMobBourseText" rows="2" placeholder="اكتب تفاصيل العرض أو الطلب (الصنف، الكمية، السعر، الموقع)..." style="width:100%;padding:8px;border-radius:10px;border:1.5px solid #475569;background:var(--ml-surface,#0b1222);color:inherit;font-family:inherit;font-size:12px;font-weight:800"></textarea>
        <div style="display:flex;gap:6px;align-items:center">
          <input id="mgMobBourseImg" type="file" accept="image/*" style="flex:1;font-size:11px;color:inherit">
          <label style="display:flex;align-items:center;gap:4px;font-size:11px;font-weight:900;white-space:nowrap"><input id="mgMobBourseMask" type="checkbox"> إخفاء الرقم</label>
        </div>
        <button type="button" onclick="window.MgMobileGovBourse2027.submitPost()" style="padding:9px;border-radius:12px;border:none;background:linear-gradient(135deg,#059669,#0284c7);color:#fff;font-weight:900;font-size:13px;cursor:pointer">🚀 نشر فوري بالبورصة (اللابتوب + الجوال)</button>
      </div>` : '';
    m.innerHTML = `<div style="width:100%;max-width:520px;max-height:88vh;overflow-y:auto;background:var(--ml-surface,#0b1222);color:var(--ml-text,#f8fafc);border-radius:24px 24px 0 0;border-top:3px solid #10b981;padding:14px;display:grid;gap:9px">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
        <b style="font-size:13.5px">🏛️ بورصة السيطرة الموحدة (اللابتوب ⇄ الجوال)</b>
        <div style="display:flex;gap:5px">
          <button type="button" onclick="window.MgMobileGovBourse2027.toggleAddForm()" style="padding:5px 10px;border-radius:10px;border:none;background:#059669;color:#fff;font-weight:900;font-size:11.5px;cursor:pointer">${st.showAddForm ? 'إلغاء' : '➕ نشر إعلان'}</button>
          <button type="button" onclick="window.MgMobileGovBourse2027.refreshNow()" style="width:30px;height:30px;border-radius:10px;border:none;background:#0284c7;color:#fff;font-weight:900;cursor:pointer" title="تحديث فوري">🔄</button>
          <button type="button" onclick="document.getElementById('mgBourseCtrlModal').style.display='none'" style="width:30px;height:30px;border-radius:999px;border:1.8px solid #fef08a;background:#7f1d1d;color:#ffffff;font-weight:900;cursor:pointer">✕</button>
        </div>
      </div>
      ${addFormHtml}
      <input type="search" value="${String(st.searchQuery || '').replace(/"/g, '&quot;')}" oninput="window.MgMobileGovBourse2027.setSearch(this.value)" placeholder="🔍 ابحث في عروض وطلبات البورصة..." style="width:100%;padding:8px 11px;border-radius:12px;border:1.5px solid #475569;background:var(--ml-surface-2,#15213a);color:inherit;font-family:inherit;font-size:12px;font-weight:800">
      <div style="display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:12px;border:1.5px solid #fbbf24;background:var(--ml-surface-2,#15213a)">
        <span style="font-size:11.5px;font-weight:900;white-space:nowrap">🎨 سمة البورصة (9):</span>
        <select onchange="window.MgMobileGovBourse2027.setRoyalTheme(this.value)" style="flex:1;padding:5px 8px;border-radius:9px;border:1px solid #fbbf24;background:var(--ml-surface,#0b1222);color:inherit;font-family:inherit;font-size:11.5px;font-weight:900">
          ${BOURSE_ROYAL_9_META.map(x => `<option value="${x[0]}" ${st.royalTheme === x[0] ? 'selected' : ''}>${x[1]}</option>`).join('')}
        </select>
      </div>
      ${mkCtrl('offer', '🟢 شريط العرض', '#059669', st.showOffer, st.offerSpeedLvl)}
      ${mkCtrl('req', '🔴 شريط الطلب', '#dc2626', st.showReq, st.reqSpeedLvl)}
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        <button type="button" onclick="window.MgMobileGovBourse2027.setFilter('all')" style="flex:1;padding:7px;border-radius:10px;border:none;background:${st.bourseFilter==='all'?'#0284c7':'#334155'};color:#fff;font-weight:900;font-size:11px;cursor:pointer">الكل (${st.bourseItems.length})</button>
        <button type="button" onclick="window.MgMobileGovBourse2027.setFilter('offer')" style="flex:1;padding:7px;border-radius:10px;border:none;background:${st.bourseFilter==='offer'?'#059669':'#334155'};color:#fff;font-weight:900;font-size:11px;cursor:pointer">🟢 عروض</button>
        <button type="button" onclick="window.MgMobileGovBourse2027.setFilter('order')" style="flex:1;padding:7px;border-radius:10px;border:none;background:${st.bourseFilter==='order'?'#dc2626':'#334155'};color:#fff;font-weight:900;font-size:11px;cursor:pointer">🔴 طلبات</button>
      </div>
      <div id="mgBourseResultsList" style="display:grid;gap:8px">${all.length ? all.slice(0, 40).map(rowHtml).join('') : '<div style="text-align:center;opacity:.75;padding:14px">لا توجد عروض أو طلبات نشطة مطابقة</div>'}</div>
    </div>`;
    m.style.display = 'flex';
    m._paintBourseResultsOnly = () => {
      const box = document.getElementById('mgBourseResultsList');
      if (!box) return;
      const q2 = String(st.searchQuery || '').trim().toLowerCase();
      const filtered = [...st.ownerPending, ...st.bourseItems].filter(x => {
        if (st.bourseFilter === 'offer' && x.type !== 'offer') return false;
        if (st.bourseFilter === 'order' && x.type !== 'order') return false;
        if (q2 && !`${x.text||''} ${x.title||''} ${x.merchant_name||''} ${x.company_name||''}`.toLowerCase().includes(q2)) return false;
        return true;
      });
      box.innerHTML = filtered.length ? filtered.slice(0, 40).map(rowHtml).join('') : '<div style="text-align:center;opacity:.75;padding:14px">لا توجد عروض أو طلبات نشطة مطابقة</div>';
    };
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
    // 0ms Instant Startup: load cached Bourse items from localStorage immediately so strip never delays!
    try {
      const cachedB = JSON.parse(localStorage.getItem('mg_mob_bourse_cache_v1') || 'null');
      if (cachedB && Array.isArray(cachedB.items)) {
        st.bourseItems = cachedB.items;
        st.ownerPending = Array.isArray(cachedB.owner_pending) ? cachedB.owner_pending : [];
      }
    } catch (_) {}
    if (!isHidden('mobile:bourse_ticker')) renderBourseBar();

    // 1 + 2. Run SaaS Governance Policy + Live Bourse Fetch IN PARALLEL (zero waterfall delay!)
    const refreshBourse = async () => {
      if (isHidden('mobile:bourse_ticker')) return;
      try {
        const rb = await fetch('api/market_broker_ticker.php?action=list&_t=' + Date.now(), { credentials: 'same-origin', cache: 'no-store', headers: authHeaders() });
        const jb = await rb.json().catch(() => null);
        if (jb && Array.isArray(jb.items || jb.data || jb.offers)) {
          st.bourseItems = jb.items || jb.data || jb.offers;
          st.ownerPending = Array.isArray(jb.owner_pending) ? jb.owner_pending : [];
          if (!st._prefsHydrated && jb.prefs) { st._prefsHydrated = true; hydrateBoursePrefsFromServer(jb.prefs); }
          try { localStorage.setItem('mg_mob_bourse_cache_v1', JSON.stringify({ items: st.bourseItems, owner_pending: st.ownerPending, ts: Date.now() })); } catch (_) {}
        }
      } catch (e) {}
      renderBourseBar();
      applyEffectiveRateToUI();
    };
    const fetchPolicy = async () => {
      try {
        const res = await fetch('api/guardian_vault_api.php?action=get_mobile_governance_policy&_t=' + Date.now(), { credentials: 'same-origin', cache: 'no-store', headers: authHeaders() });
        const j = await res.json().catch(() => null);
        if (j && j.success && j.policy) st.policy = j.policy;
      } catch (e) {}
      applyGlobalGovernanceCSS();
    };
    await Promise.all([fetchPolicy(), !isHidden('mobile:bourse_ticker') ? refreshBourse() : Promise.resolve()]);
    if (!isHidden('mobile:bourse_ticker') && !window.__mgBoursePollStarted) {
      window.__mgBoursePollStarted = true;
      setInterval(() => { if (!document.hidden && navigator.onLine) refreshBourse(); }, 20000);
    }
    setTimeout(applyEffectiveRateToUI, 2200);
  }

  function persistBoursePrefsToServer() {
    try {
      const payload = {
        mobShowReq: st.showReq,
        mobShowOffer: st.showOffer,
        mobReqSpeedLvl: st.reqSpeedLvl,
        mobOfferSpeedLvl: st.offerSpeedLvl,
        mobSpeedsV2: true,
        mobUserHideBourse: st.userHideBourse,
        royalTheme: st.royalTheme
      };
      fetch('api/market_broker_ticker.php?action=save_prefs', {
        method: 'POST', credentials: 'same-origin',
        headers: Object.assign({ 'Content-Type': 'application/json' }, authHeaders()),
        body: JSON.stringify(payload)
      }).catch(() => {});
    } catch (_) {}
  }

  function hydrateBoursePrefsFromServer(prefs) {
    if (!prefs || typeof prefs !== 'object') return;
    if (typeof prefs.mobShowReq === 'boolean') { st.showReq = prefs.mobShowReq; localStorage.setItem('mg_mob_bourse_show_req_v1', st.showReq ? '1' : '0'); }
    if (typeof prefs.mobShowOffer === 'boolean') { st.showOffer = prefs.mobShowOffer; localStorage.setItem('mg_mob_bourse_show_offer_v1', st.showOffer ? '1' : '0'); }
    if (prefs.mobSpeedsV2) {
      if (prefs.mobReqSpeedLvl) { st.reqSpeedLvl = clampSpd(prefs.mobReqSpeedLvl, 4); localStorage.setItem('mg_mob_bourse_req_spd_v2', String(st.reqSpeedLvl)); }
      if (prefs.mobOfferSpeedLvl) { st.offerSpeedLvl = clampSpd(prefs.mobOfferSpeedLvl, 2); localStorage.setItem('mg_mob_bourse_offer_spd_v2', String(st.offerSpeedLvl)); }
    }
    if (typeof prefs.mobUserHideBourse === 'boolean') { st.userHideBourse = prefs.mobUserHideBourse; localStorage.setItem(LS_BOURSE_USER_HIDE, st.userHideBourse ? '1' : '0'); }
    if (typeof prefs.royalTheme === 'string' && prefs.royalTheme) { applyMobileBourseRoyalTheme(prefs.royalTheme); }
  }

  window.MgMobileGovBourse2027 = {
    isHidden, openFxSettings: openMobileFxSettingsModal, openBourseDrawer: openBourseControlDrawer,
    getEffectiveRate,
    setRoyalTheme(tid) { applyMobileBourseRoyalTheme(tid); persistBoursePrefsToServer(); if (typeof window.showFloatingToast === 'function') window.showFloatingToast('🎨 تم تطبيق سمة البورصة الملكية على الجوال واللابتوب'); },
    setFilter(f) { st.bourseFilter = f || 'all'; renderBourseBar(); openBourseControlDrawer(); },
    setSearch(q) {
      st.searchQuery = String(q || '');
      clearTimeout(st._srchTm);
      st._srchTm = setTimeout(() => {
        const m = document.getElementById('mgBourseCtrlModal');
        if (m && typeof m._paintBourseResultsOnly === 'function') m._paintBourseResultsOnly();
        else openBourseControlDrawer();
      }, 180);
    },
    toggleAddForm() { st.showAddForm = !st.showAddForm; openBourseControlDrawer(); },
    setPostType(t) { st.postType = t === 'order' ? 'order' : 'offer'; openBourseControlDrawer(); },
    async refreshNow() {
      try {
        const rb = await fetch('api/market_broker_ticker.php?action=list&_t=' + Date.now(), { credentials: 'same-origin', cache: 'no-store', headers: authHeaders() });
        const jb = await rb.json().catch(() => null);
        if (jb && Array.isArray(jb.items || jb.data || jb.offers)) {
          st.bourseItems = jb.items || jb.data || jb.offers;
          st.ownerPending = Array.isArray(jb.owner_pending) ? jb.owner_pending : [];
          try { localStorage.setItem('mg_mob_bourse_cache_v1', JSON.stringify({ items: st.bourseItems, owner_pending: st.ownerPending, ts: Date.now() })); } catch (_) {}
        }
      } catch (_) {}
      renderBourseBar(); openBourseControlDrawer();
      if (typeof window.showFloatingToast === 'function') window.showFloatingToast('🔄 تم تحديث البورصة لحظياً مع اللابتوب');
    },
    async submitPost() {
      const txtEl = document.getElementById('mgMobBourseText');
      const txt = txtEl ? txtEl.value.trim() : '';
      if (!txt) { if (typeof window.showFloatingToast === 'function') window.showFloatingToast('⚠️ اكتب تفاصيل العرض أو الطلب أولاً'); return; }
      const mask = !!(document.getElementById('mgMobBourseMask') && document.getElementById('mgMobBourseMask').checked);
      const u = (() => { try { return JSON.parse(localStorage.getItem('user') || '{}'); } catch (_) { return {}; } })();
      let imgData = '';
      const fInp = document.getElementById('mgMobBourseImg');
      if (fInp && fInp.files && fInp.files[0]) {
        imgData = await new Promise((res) => { const fr = new FileReader(); fr.onload = () => res(String(fr.result || '')); fr.onerror = () => res(''); fr.readAsDataURL(fInp.files[0]); });
      }
      const payload = {
        type: st.postType || 'offer',
        text: txt,
        sender_name: u.fullName || u.name || u.username || 'تاجر معتمد',
        phone: u.phone || u.whatsapp || '',
        privacy: mask ? 'masked' : 'public',
        image_base64: imgData || undefined,
        source: 'mobile_web'
      };
      const res = await fetch('api/market_broker_ticker.php?action=add', {
        method: 'POST', credentials: 'same-origin',
        headers: Object.assign({ 'Content-Type': 'application/json' }, authHeaders()),
        body: JSON.stringify(payload)
      }).then(r => r.json()).catch(() => null);
      if (res && res.success) {
        st.showAddForm = false;
        if (typeof window.showFloatingToast === 'function') window.showFloatingToast('✅ تم النشر بنجاح في بورصة اللابتوب والجوال!');
        await this.refreshNow();
      } else {
        if (typeof window.showFloatingToast === 'function') window.showFloatingToast('❌ تعذر النشر: ' + (res?.error || 'خطأ بالاتصال'));
      }
    },
    toggleStrip(kind) {
      if (kind === 'req') { st.showReq = !st.showReq; localStorage.setItem('mg_mob_bourse_show_req_v1', st.showReq ? '1' : '0'); }
      else { st.showOffer = !st.showOffer; localStorage.setItem('mg_mob_bourse_show_offer_v1', st.showOffer ? '1' : '0'); }
      st.userHideBourse = !st.showReq && !st.showOffer;
      localStorage.setItem(LS_BOURSE_USER_HIDE, st.userHideBourse ? '1' : '0');
      persistBoursePrefsToServer();
      renderBourseBar(); openBourseControlDrawer();
    },
    setStripSpeed(kind, lvl) {
      const def = kind === 'req' ? 4 : 2;
      const n = clampSpd(lvl, def);
      if (kind === 'req') { st.reqSpeedLvl = n; localStorage.setItem('mg_mob_bourse_req_spd_v2', String(n)); }
      else { st.offerSpeedLvl = n; localStorage.setItem('mg_mob_bourse_offer_spd_v2', String(n)); }
      persistBoursePrefsToServer();
      renderBourseBar(); openBourseControlDrawer();
    },
    stepStripSpeed(kind, delta) {
      const def = kind === 'req' ? 4 : 2;
      const cur = kind === 'req' ? st.reqSpeedLvl : st.offerSpeedLvl;
      this.setStripSpeed(kind, clampSpd(cur + delta, def));
    },
    toggleBourseUser() { st.userHideBourse = !st.userHideBourse; localStorage.setItem(LS_BOURSE_USER_HIDE, st.userHideBourse ? '1' : '0'); persistBoursePrefsToServer(); renderBourseBar(); },
    toggleBourseStrip() { this.toggleBourseUser(); },
    refresh() { if (typeof this.refreshNow === 'function') return this.refreshNow(); applyEffectiveRateToUI(); renderBourseBar(); },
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
