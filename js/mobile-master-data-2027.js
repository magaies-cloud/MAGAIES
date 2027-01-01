/**
 * ═════════════════════════════════════════════════════════════════════════════
 * AL-SAYTARA ERP 2027 — Unified Mobile Master Data Hub (البيانات الأساسية)
 * ═════════════════════════════════════════════════════════════════════════════
 * Single touch-native hub containing ALL 9 Master Data modules in exact order:
 * 1. المخازن (Warehouses)
 * 2. العملاء (Customers)
 * 3. الموردين (Suppliers)
 * 4. البنوك (Banks)
 * 5. الخزائن (Safes)
 * 6. الأصناف (Items + direct bridge to Full Item Card & Multi-Units)
 * 7. الموظفين والمستخدمين (Employees & Users)
 * 8. مراكز الكلفة (Cost Centers)
 * 9. شجرة الحسابات (Chart of Accounts)
 * 100% Real MySQL Parity via api/get_master_data.php & api/save_master_data.php
 * + Tenant Isolation + Live Desktop/Mobile Realtime Sync Broadcast.
 */
(function () {
  'use strict';
  if (window.MgMobileMasterData2027) return;

  const SECTIONS = [
    { key: 'warehouses',   icon: '🏢', title: 'المخازن',               short: 'المخازن',       accent: '#0ea5e9', saveType: 'save_warehouse', delType: 'delete_warehouse', addLabel: 'إضافة مخزن' },
    { key: 'customers',    icon: '👥', title: 'العملاء',               short: 'العملاء',       accent: '#10b981', saveType: 'save_customer',  delType: 'delete_customer',  addLabel: 'إضافة عميل' },
    { key: 'suppliers',    icon: '🏭', title: 'الموردين',              short: 'الموردين',      accent: '#f59e0b', saveType: 'save_supplier',  delType: 'delete_supplier',  addLabel: 'إضافة مورد' },
    { key: 'banks',        icon: '🏦', title: 'البنوك',                short: 'البنوك',        accent: '#06b6d4', saveType: 'save_bank',      delType: 'delete_bank',      addLabel: 'إضافة بنك' },
    { key: 'safes',        icon: '💰', title: 'الخزائن',               short: 'الخزائن',       accent: '#8b5cf6', saveType: 'save_safe',      delType: 'delete_safe',      addLabel: 'إضافة خزينة' },
    { key: 'items',        icon: '📦', title: 'الأصناف',               short: 'الأصناف',       accent: '#22d3ee', saveType: 'save_item',      delType: 'delete_item',      addLabel: 'إضافة صنف' },
    { key: 'employees',    icon: '👤', title: 'الموظفين والمستخدمين',  short: 'الموظفين',      accent: '#ec4899', saveType: 'save_employee',  delType: 'delete_user',      addLabel: 'إضافة موظف / مستخدم' },
    { key: 'cost_centers', icon: '🎯', title: 'مراكز الكلفة',          short: 'مراكز الكلفة',  accent: '#f97316', saveType: 'cost_centers',   delType: 'delete_cost_center', addLabel: 'إضافة مركز كلفة' },
    { key: 'accounts',     icon: '🌳', title: 'شجرة الحسابات',         short: 'الحسابات',      accent: '#14b8a6', saveType: 'save_account',   delType: 'delete_account',   addLabel: 'إضافة حساب' }
  ];

  const st = {
    open: false,
    activeTab: 'hub', // 'hub' | section key
    search: '',
    loading: false,
    saving: false,
    formOpen: false,
    editingId: '',
    currencyRates: {},
    data: {
      warehouses: [],
      customers: [],
      suppliers: [],
      banks: [],
      safes: [],
      items: [],
      employees: [],
      users: [],
      cost_centers: [],
      accounts: [],
      units: [],
      categories: []
    }
  };

  function getTid() {
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      return String(
        (window.SERVER_TENANT && window.SERVER_TENANT.id) ||
        (typeof window.TID !== 'undefined' && window.TID) ||
        u.tenant_id ||
        localStorage.getItem('currentTenantId') ||
        (document.cookie.match(/(?:^|;\s*)(?:currentTenantId|mg_tenant_id)=(\d+)/) || [])[1] ||
        ''
      ).trim();
    } catch (_) { return ''; }
  }

  function getToken() {
    try {
      return String(localStorage.getItem('saas_token') || localStorage.getItem('authToken') || localStorage.getItem('erp_token') || localStorage.getItem('token') || '').trim();
    } catch (_) { return ''; }
  }

  function authHeaders(isJson) {
    const h = { Accept: 'application/json' };
    if (isJson) h['Content-Type'] = 'application/json';
    const tok = getToken();
    if (tok) { h.Authorization = 'Bearer ' + tok; h['X-Auth-Token'] = tok; }
    const tid = getTid();
    if (tid && tid !== '0') h['X-Tenant-Id'] = tid;
    return h;
  }

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  }

  function normAr(s) {
    return String(s ?? '')
      .toLowerCase()
      .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
      .replace(/[أإآ]/g, 'ا')
      .replace(/ة/g, 'ه')
      .replace(/ى/g, 'ي')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function fmtNum(v) {
    const n = Number(v || 0);
    return isFinite(n) ? n.toLocaleString('en-US', { maximumFractionDigits: 2 }) : '0';
  }

  function getSystemRates() {
    const rates = Object.assign({ SDG: 1, USD: 6000, SAR: 1600, AED: 1630, EGP: 120, QAR: 1650 }, st.currencyRates || {});
    try {
      const tid = getTid();
      const tk = (k) => (tid ? ('tenant_' + tid + '_' + k) : k);
      const rawCr = localStorage.getItem(tk('erp_currency_rates_v1')) || localStorage.getItem('erp_currency_rates_v1');
      if (rawCr) {
        const parsed = JSON.parse(rawCr);
        if (parsed && typeof parsed === 'object') {
          Object.keys(parsed).forEach((k) => { if (parseFloat(parsed[k]) > 0) rates[k.toUpperCase()] = parseFloat(parsed[k]); });
        }
      }
      const rawSet = localStorage.getItem(tk('erp_settings_v1')) || localStorage.getItem('erp_settings_v1');
      if (rawSet) {
        const sObj = JSON.parse(rawSet);
        const u = parseFloat(sObj.rateUSD || sObj.usd_rate || sObj.usdRate || sObj.exchangeRate || 0);
        if (u > 1) rates.USD = u;
      }
      const directU = parseFloat(localStorage.getItem(tk('erp_rate_usd')) || localStorage.getItem('erp_rate_usd') || localStorage.getItem('erp_cached_global_rate') || 0);
      if (directU > 1) rates.USD = directU;
    } catch (_) {}
    if (window.MAGAIEES_REAL_DB && parseFloat(window.MAGAIEES_REAL_DB.currencyRateUSD) > 1) {
      rates.USD = parseFloat(window.MAGAIEES_REAL_DB.currencyRateUSD);
    }
    return rates;
  }

  function resolveOpeningDual(rec, isSup) {
    const rates = getSystemRates();
    const r2 = (v) => Math.round((Number(v) || 0) * 100) / 100;
    const cur = String((rec && rec.currency) || 'SDG').trim().toUpperCase() || 'SDG';
    const isForeign = (cur !== 'SDG' && cur !== 'ج.س');
    const savedRate = parseFloat((rec && (rec.exRate ?? rec.exchangeRate ?? rec.rate)) || 0) || 0;
    const exRate = isForeign ? (savedRate > 1 ? savedRate : (parseFloat(rates[cur] || rates.USD) || 1)) : 1;
    if (!rec || typeof rec !== 'object') {
      return { currency: 'SDG', isForeign: false, exRate: 1, enteredSigned: 0, baseSdgSigned: 0, baseDebitSdg: 0, baseCreditSdg: 0 };
    }
    const isV2 = (parseInt(rec._openingBaseVersion, 10) >= 2) || (rec.openingDebitFc !== undefined) || (rec.openingCreditFc !== undefined);
    const opD = parseFloat(rec.openingDebit ?? 0) || 0;
    const opC = parseFloat(rec.openingCredit ?? 0) || 0;
    const rawOp = (rec.openingBalance !== undefined && rec.openingBalance !== null && rec.openingBalance !== '')
      ? (parseFloat(rec.openingBalance) || 0)
      : ((rec.opening_balance !== undefined && rec.opening_balance !== null && rec.opening_balance !== '') ? (parseFloat(rec.opening_balance) || 0) : 0);

    let baseDebitSdg = 0, baseCreditSdg = 0, enteredDebit = 0, enteredCredit = 0;
    if (isV2) {
      baseDebitSdg = r2(opD);
      baseCreditSdg = r2(opC);
      if (baseDebitSdg === 0 && baseCreditSdg === 0 && rawOp !== 0) {
        const netD = isSup ? -rawOp : rawOp;
        if (netD >= 0) baseDebitSdg = r2(netD); else baseCreditSdg = r2(Math.abs(netD));
      }
      if (isForeign && exRate > 1) {
        enteredDebit = (rec.openingDebitFc !== undefined && rec.openingDebitFc !== null && rec.openingDebitFc !== '') ? r2(rec.openingDebitFc) : r2(baseDebitSdg / exRate);
        enteredCredit = (rec.openingCreditFc !== undefined && rec.openingCreditFc !== null && rec.openingCreditFc !== '') ? r2(rec.openingCreditFc) : r2(baseCreditSdg / exRate);
      } else {
        enteredDebit = baseDebitSdg;
        enteredCredit = baseCreditSdg;
      }
    } else if (isForeign && exRate > 1) {
      const hasFc = (rec.openingBalanceFc !== undefined && rec.openingBalanceFc !== null && rec.openingBalanceFc !== '');
      const opFc = hasFc ? (parseFloat(rec.openingBalanceFc) || 0) : 0;
      const hasExplicitDC = (opD > 0 || opC > 0);
      const rawMatches = (hasFc && Math.abs(rawOp - opFc * exRate) <= Math.max(1, Math.abs(rawOp) * 0.01))
        || (hasExplicitDC && rawOp !== 0 && Math.abs(Math.abs(rawOp) - Math.abs(opD - opC) * exRate) <= Math.max(1, Math.abs(rawOp) * 0.02));
      if (hasExplicitDC && rawMatches) {
        enteredDebit = r2(opD); enteredCredit = r2(opC);
        baseDebitSdg = r2(opD * exRate); baseCreditSdg = r2(opC * exRate);
      } else if (hasFc && rawMatches) {
        const netFcD = isSup ? -opFc : opFc;
        const netSdgD = isSup ? -rawOp : rawOp;
        if (netFcD >= 0) enteredDebit = r2(netFcD); else enteredCredit = r2(Math.abs(netFcD));
        if (netSdgD >= 0) baseDebitSdg = r2(netSdgD); else baseCreditSdg = r2(Math.abs(netSdgD));
      } else {
        const netD = hasExplicitDC ? (opD - opC) : (isSup ? -rawOp : rawOp);
        if (netD >= 0) baseDebitSdg = r2(netD); else baseCreditSdg = r2(Math.abs(netD));
        enteredDebit = r2(baseDebitSdg / exRate); enteredCredit = r2(baseCreditSdg / exRate);
      }
    } else {
      const netD = (opD > 0 || opC > 0) ? (opD - opC) : (isSup ? -rawOp : rawOp);
      if (netD >= 0) baseDebitSdg = r2(netD); else baseCreditSdg = r2(Math.abs(netD));
      enteredDebit = baseDebitSdg; enteredCredit = baseCreditSdg;
    }
    return {
      currency: cur, isForeign, exRate,
      enteredSigned: isSup ? r2(enteredCredit - enteredDebit) : r2(enteredDebit - enteredCredit),
      baseSdgSigned: isSup ? r2(baseCreditSdg - baseDebitSdg) : r2(baseDebitSdg - baseCreditSdg),
      baseDebitSdg, baseCreditSdg
    };
  }

  function updateOpFxPreview() {
    const box = document.getElementById('mgmdF_opFxPreview');
    const rateWrap = document.getElementById('mgmdF_exRateWrap');
    const rateInp = document.getElementById('mgmdF_exRate');
    const curSel = document.getElementById('mgmdF_currency');
    const amtInp = document.getElementById('mgmdF_openingBalance');
    if (!curSel || !amtInp) return;
    const cur = String(curSel.value || 'SDG').trim().toUpperCase() || 'SDG';
    const rates = getSystemRates();
    const sysUsd = parseFloat(rates.USD) || 6000;
    const amt = Math.abs(parseFloat(amtInp.value || 0) || 0);

    if (cur !== 'SDG') {
      if (rateWrap) rateWrap.style.display = 'block';
      let rate = parseFloat(rateInp ? rateInp.value : 0) || 0;
      if (rate <= 1) {
        rate = parseFloat(rates[cur] || sysUsd || 1);
        if (rateInp) rateInp.value = rate;
      }
      if (box) {
        if (amt > 0 && rate > 1) {
          const sdgEq = Math.round(amt * rate * 100) / 100;
          box.style.display = 'block';
          box.style.background = 'rgba(16,185,129,0.16)';
          box.style.borderColor = 'rgba(16,185,129,0.55)';
          box.style.color = '#6ee7b7';
          box.innerHTML = `💱 <b>${fmtNum(amt)} ${esc(cur)}</b> × <b>${fmtNum(rate)}</b> = <b style="color:#fde047">${fmtNum(sdgEq)} ج.س</b>`;
        } else {
          box.style.display = 'block';
          box.style.background = 'rgba(56,189,248,0.12)';
          box.style.borderColor = 'rgba(56,189,248,0.45)';
          box.style.color = '#7dd3fc';
          box.innerHTML = `💱 العملة <b>${esc(cur)}</b> — الرصيد المدخل يُضرب × <b>${fmtNum(rate)}</b> لمعادلته بالجنيه السوداني`;
        }
      }
    } else {
      if (rateWrap) rateWrap.style.display = 'none';
      if (rateInp) rateInp.value = '1';
      if (box) {
        if (amt > 0 && sysUsd > 1) {
          const usdEq = Math.round((amt / sysUsd) * 100) / 100;
          box.style.display = 'block';
          box.style.background = 'rgba(56,189,248,0.14)';
          box.style.borderColor = 'rgba(56,189,248,0.45)';
          box.style.color = '#93c5fd';
          box.innerHTML = `🇸🇩 <b>${fmtNum(amt)} ج.س</b> ÷ ${fmtNum(sysUsd)} = <b style="color:#34d399">$${usdEq.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} USD</b>`;
        } else {
          box.style.display = 'none';
          box.innerHTML = '';
        }
      }
    }
  }

  function toast(msg, isErr) {
    if (window.MgMobileAlerts && typeof window.MgMobileAlerts.toast === 'function') {
      try { window.MgMobileAlerts.toast(msg, isErr ? 'error' : 'success'); return; } catch (_) {}
    }
    if (typeof window.showFloatingToast === 'function') {
      try { window.showFloatingToast(msg, isErr ? 'error' : 'success'); return; } catch (_) {}
    }
    if (typeof window.MgCalmNotice === 'function') {
      try { window.MgCalmNotice(msg, isErr ? 'err' : 'ok'); return; } catch (_) {}
    }
    let t = document.getElementById('mgMdHubToast');
    if (!t) {
      t = document.createElement('div');
      t.id = 'mgMdHubToast';
      t.style.cssText = 'position:fixed;bottom:78px;left:50%;transform:translateX(-50%);z-index:2147483647;padding:9px 15px;border-radius:12px;font-family:Cairo,Tajawal,sans-serif;font-size:12px;font-weight:900;color:#fff;max-width:92vw;text-align:center;box-shadow:0 12px 30px rgba(0,0,0,.6)';
      document.body.appendChild(t);
    }
    t.style.background = isErr ? '#991b1b' : '#0f172a';
    t.style.border = '1.5px solid ' + (isErr ? '#f87171' : '#38bdf8');
    t.textContent = msg;
    t.style.display = 'block';
    clearTimeout(t._tm);
    t._tm = setTimeout(() => { t.style.display = 'none'; }, 3000);
  }

  function cacheKey() {
    const tid = getTid() || '0';
    return 'tenant_' + tid + '_mg_master_hub_cache_v1';
  }

  function hydrateFromLocalFallback() {
    try {
      const raw = localStorage.getItem(cacheKey());
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && typeof parsed === 'object') {
          Object.keys(st.data).forEach((k) => {
            if (Array.isArray(parsed[k])) st.data[k] = parsed[k];
          });
        }
      }
    } catch (_) {}
    const rdb = window.MAGAIEES_REAL_DB || {};
    ['warehouses', 'customers', 'suppliers', 'banks', 'safes', 'items', 'employees', 'cost_centers', 'accounts'].forEach((k) => {
      if ((!st.data[k] || !st.data[k].length) && Array.isArray(rdb[k])) {
        st.data[k] = rdb[k];
      }
    });
  }

  function persistLocalCache() {
    try { localStorage.setItem(cacheKey(), JSON.stringify(st.data)); } catch (_) {}
  }

  async function refreshFromServer(silent) {
    if (st.loading) return;
    st.loading = true;
    if (!silent) render();
    try {
      const res = await fetch('api/get_master_data.php?force=1&_t=' + Date.now(), {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: authHeaders(false)
      });
      if (res.ok) {
        const j = await res.json().catch(() => null);
        const d = (j && j.data) ? j.data : (j || {});
        if (j && j.success !== false) {
          ['warehouses', 'customers', 'suppliers', 'banks', 'safes', 'items', 'employees', 'users', 'cost_centers', 'accounts', 'units', 'categories'].forEach((k) => {
            if (Array.isArray(d[k])) st.data[k] = d[k];
          });
          if (d.currency_rates && typeof d.currency_rates === 'object') {
            st.currencyRates = Object.assign({}, st.currencyRates, d.currency_rates);
          }
          if (d.settings && parseFloat(d.settings.rateUSD || d.settings.usd_rate) > 1) {
            st.currencyRates.USD = parseFloat(d.settings.rateUSD || d.settings.usd_rate);
          }
          // Merge unique users into employees view if employees array has fewer items than users
          if (Array.isArray(d.users) && d.users.length) {
            const seen = new Set();
            const merged = [];
            (st.data.employees || []).forEach((e) => {
              const idKey = String(e.id || e.username || e.name || '').toLowerCase();
              if (idKey && !seen.has(idKey)) { seen.add(idKey); merged.push(e); }
            });
            d.users.forEach((u) => {
              const idKey = String(u.id || u.username || u.name || '').toLowerCase();
              if (idKey && !seen.has(idKey)) { seen.add(idKey); merged.push(u); }
            });
            st.data.employees = merged;
          }
          persistLocalCache();
          // Keep live mobile globals synchronized immediately
          if (window.MAGAIEES_REAL_DB && typeof window.MAGAIEES_REAL_DB === 'object') {
            ['warehouses', 'customers', 'suppliers', 'banks', 'safes', 'items'].forEach((k) => {
              if (Array.isArray(st.data[k])) window.MAGAIEES_REAL_DB[k] = st.data[k];
            });
          }
        }
      }
    } catch (_) {
      hydrateFromLocalFallback();
    } finally {
      st.loading = false;
      render();
    }
  }

  function injectStyles() {
    if (document.getElementById('mgMobMasterData2027Css')) return;
    const s = document.createElement('style');
    s.id = 'mgMobMasterData2027Css';
    s.textContent = `
      #mgMobileMasterDataModal{position:fixed;inset:0;width:100%;height:100%;height:100dvh;z-index:2147483634;background:rgba(2,6,23,.88);backdrop-filter:blur(6px);display:none;align-items:flex-end;justify-content:center;direction:rtl;font-family:'Cairo','Tajawal',system-ui,sans-serif;overscroll-behavior:contain}
      #mgMobileMasterDataModal.open{display:flex}
      .mgmd-sheet{width:100%;max-width:540px;height:94dvh;max-height:94dvh;background:#070f20;color:#f8fafc;border-top:2.5px solid #38bdf8;border-radius:22px 22px 0 0;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 -12px 42px rgba(0,0,0,.68)}
      @media(min-width:600px){#mgMobileMasterDataModal{align-items:center;padding:12px}.mgmd-sheet{height:90dvh;border-radius:22px;border:2px solid #38bdf8}}
      html[data-theme-mode="light"] .mgmd-sheet,html[data-mode="light"] .mgmd-sheet{background:#f8fafc;color:#0f172a;border-color:#0284c7}
      .mgmd-hdr{flex:0 0 auto;padding:10px 12px;background:rgba(11,22,44,.98);border-bottom:1.5px solid rgba(148,163,184,.24);display:flex;align-items:center;justify-content:space-between;gap:8px}
      html[data-theme-mode="light"] .mgmd-hdr,html[data-mode="light"] .mgmd-hdr{background:#ffffff;border-bottom-color:#cbd5e1}
      .mgmd-hdr-r{display:flex;align-items:center;gap:7px;min-width:0;flex:1}
      .mgmd-hdr-l{display:flex;align-items:center;gap:5px;flex-shrink:0}
      .mgmd-title{font-size:13.8px;font-weight:900;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
      .mgmd-sub{font-size:10px;opacity:.75;font-weight:700}
      .mgmd-btn{border:1.3px solid rgba(148,163,184,.36);background:#132444;color:#f8fafc;border-radius:10px;padding:6px 10px;font-size:11.2px;font-weight:900;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;justify-content:center;gap:4px;white-space:nowrap}
      .mgmd-btn:active{transform:scale(.95)}
      html[data-theme-mode="light"] .mgmd-btn,html[data-mode="light"] .mgmd-btn{background:#e2e8f0;color:#0f172a;border-color:#94a3b8}
      .mgmd-btn-pri{background:linear-gradient(135deg,#0284c7,#2563eb)!important;color:#fff!important;border-color:#38bdf8!important}
      .mgmd-btn-ok{background:linear-gradient(135deg,#059669,#10b981)!important;color:#fff!important;border-color:#34d399!important}
      .mgmd-btn-red{background:#dc2626!important;color:#fff!important;border-color:#f87171!important}
      .mgmd-btn-amb{background:linear-gradient(135deg,#d97706,#f59e0b)!important;color:#020617!important;border-color:#fde047!important}
      .mgmd-tabs{flex:0 0 auto;display:flex;gap:5px;overflow-x:auto;scrollbar-width:none;padding:7px 10px;background:rgba(15,23,42,.72);border-bottom:1px solid rgba(148,163,184,.18)}
      .mgmd-tabs::-webkit-scrollbar{display:none}
      html[data-theme-mode="light"] .mgmd-tabs,html[data-mode="light"] .mgmd-tabs{background:#f1f5f9}
      .mgmd-tab{flex-shrink:0;padding:5px 10px;border-radius:999px;border:1.3px solid rgba(148,163,184,.3);background:rgba(30,41,59,.7);color:#cbd5e1;font-size:11px;font-weight:900;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:4px}
      html[data-theme-mode="light"] .mgmd-tab,html[data-mode="light"] .mgmd-tab{background:#ffffff;color:#334155;border-color:#cbd5e1}
      .mgmd-tab.on{background:linear-gradient(135deg,#0284c7,#2563eb)!important;color:#fff!important;border-color:#38bdf8!important}
      .mgmd-body{flex:1 1 0%;min-height:0;overflow-y:auto;-webkit-overflow-scrolling:touch;padding:10px 11px calc(24px + env(safe-area-inset-bottom,0px));display:flex;flex-direction:column;gap:9px}
      .mgmd-hub-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
      .mgmd-hub-card{padding:12px 6px;border-radius:16px;border:1.6px solid rgba(148,163,184,.28);background:rgba(15,26,48,.92);color:inherit;cursor:pointer;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;text-align:center;min-height:92px;position:relative;font-family:inherit;transition:transform .12s}
      .mgmd-hub-card:active{transform:scale(.95)}
      html[data-theme-mode="light"] .mgmd-hub-card,html[data-mode="light"] .mgmd-hub-card{background:#ffffff;border-color:#cbd5e1;box-shadow:0 2px 8px rgba(15,23,42,.06)}
      .mgmd-hub-ico{width:38px;height:38px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:19px}
      .mgmd-hub-nm{font-size:11.6px;font-weight:900;line-height:1.2}
      .mgmd-hub-cnt{font-size:10px;font-weight:900;font-family:Outfit,monospace;padding:1px 7px;border-radius:999px;background:rgba(56,189,248,.16);color:#38bdf8}
      html[data-theme-mode="light"] .mgmd-hub-cnt,html[data-mode="light"] .mgmd-hub-cnt{background:#e0f2fe;color:#0369a1}
      .mgmd-bar{display:flex;gap:6px;align-items:center}
      .mgmd-inp,.mgmd-sel{width:100%;padding:9px 11px;border-radius:11px;border:1.5px solid rgba(56,189,248,.42);background:#0f1d36;color:#f8fafc;font-family:inherit;font-size:12.4px;font-weight:800;outline:none;box-sizing:border-box}
      html[data-theme-mode="light"] .mgmd-inp,html[data-theme-mode="light"] .mgmd-sel,html[data-mode="light"] .mgmd-inp,html[data-mode="light"] .mgmd-sel{background:#ffffff;color:#0f172a;border-color:#94a3b8}
      .mgmd-list{display:flex;flex-direction:column;gap:6px}
      .mgmd-row{padding:9px 10px;border-radius:13px;border:1.3px solid rgba(148,163,184,.22);background:#0d1a33;display:flex;align-items:center;justify-content:space-between;gap:8px}
      html[data-theme-mode="light"] .mgmd-row,html[data-mode="light"] .mgmd-row{background:#ffffff;border-color:#cbd5e1}
      .mgmd-row-main{min-width:0;flex:1;display:grid;gap:2px}
      .mgmd-row-t{font-size:12.6px;font-weight:900;word-break:break-word}
      .mgmd-row-s{font-size:10.3px;opacity:.76;font-weight:700;word-break:break-word}
      .mgmd-row-acts{display:flex;gap:4px;flex-shrink:0}
      .mgmd-form{padding:11px;border-radius:15px;border:1.6px solid rgba(56,189,248,.5);background:rgba(13,26,51,.96);display:grid;gap:8px}
      html[data-theme-mode="light"] .mgmd-form,html[data-mode="light"] .mgmd-form{background:#ffffff;border-color:#0284c7}
      .mgmd-fld label{display:block;font-size:10.8px;font-weight:900;margin-bottom:3px;opacity:.9}
      .mgmd-grid2{display:grid;grid-template-columns:1fr 1fr;gap:7px}
    `;
    document.head.appendChild(s);
  }

  function ensureModal() {
    injectStyles();
    let m = document.getElementById('mgMobileMasterDataModal');
    if (!m) {
      m = document.createElement('div');
      m.id = 'mgMobileMasterDataModal';
      m.addEventListener('click', (e) => { if (e.target === m) close(); });
      document.body.appendChild(m);
    }
    return m;
  }

  function getSec(key) {
    return SECTIONS.find((s) => s.key === key) || null;
  }

  function getItemTitle(secKey, rec) {
    if (!rec) return '';
    if (secKey === 'banks') return rec.shortName || rec.name || rec.bankName || 'بنك';
    if (secKey === 'employees') return rec.fullName || rec.name || rec.username || 'موظف';
    return rec.name || rec.warehouseName || rec.safeName || rec.title || rec.code || 'سجل';
  }

  function getItemSub(secKey, rec) {
    const parts = [];
    if (rec.code) parts.push('كود: ' + rec.code);
    if (secKey === 'warehouses') {
      if (rec.location || rec.address) parts.push('📍 ' + (rec.location || rec.address));
      if (rec.manager) parts.push('👤 ' + rec.manager);
      if (rec.phone) parts.push('📞 ' + rec.phone);
    } else if (secKey === 'customers' || secKey === 'suppliers') {
      if (rec.phone || rec.whatsapp) parts.push('📞 ' + (rec.phone || rec.whatsapp));
      const bal = Number(rec.currentBalance ?? rec.balance ?? rec.openingBalance ?? 0);
      const curU = String(rec.currency || 'SDG').toUpperCase();
      const exU = parseFloat(rec.exRate ?? rec.exchangeRate ?? 0) || 0;
      let balTxt = 'الرصيد: ' + fmtNum(bal) + ' ج.س';
      if (curU !== 'SDG' && exU > 1 && Math.abs(bal) > 0.005) {
        const fcEq = Math.round((bal / exU) * 100) / 100;
        balTxt += ' (' + (curU === 'USD' ? '$' : (curU + ' ')) + fmtNum(fcEq) + ')';
      }
      parts.push(balTxt);
      if (rec.statementPin) parts.push('🔑 ' + rec.statementPin);
    } else if (secKey === 'banks') {
      if (rec.bankName && rec.bankName !== getItemTitle(secKey, rec)) parts.push(rec.bankName);
      if (rec.branch) parts.push('فرع: ' + rec.branch);
      if (rec.accountNumber || rec.glAccount) parts.push('حساب: ' + (rec.accountNumber || rec.glAccount));
      const bBal = Number(rec.currentBalance ?? rec.openingBalance ?? 0);
      const bCur = String(rec.currency || 'SDG').toUpperCase();
      const bEx = parseFloat(rec.exRate ?? rec.exchangeRate ?? 0) || 0;
      let bTxt = 'الرصيد: ' + fmtNum(bBal) + ' ج.س';
      if (bCur !== 'SDG' && bEx > 1 && Math.abs(bBal) > 0.005) bTxt += ' (' + (bCur === 'USD' ? '$' : (bCur + ' ')) + fmtNum(Math.round((bBal / bEx) * 100) / 100) + ')';
      parts.push(bTxt);
    } else if (secKey === 'safes') {
      if (rec.currency) parts.push(rec.currency);
      if (rec.manager) parts.push('أمين: ' + rec.manager);
      const sBal = Number(rec.currentBalance ?? rec.openingBalance ?? 0);
      const sCur = String(rec.currency || 'SDG').toUpperCase();
      const sEx = parseFloat(rec.exRate ?? rec.exchangeRate ?? 0) || 0;
      let sTxt = 'الرصيد: ' + fmtNum(sBal) + ' ج.س';
      if (sCur !== 'SDG' && sEx > 1 && Math.abs(sBal) > 0.005) sTxt += ' (' + (sCur === 'USD' ? '$' : (sCur + ' ')) + fmtNum(Math.round((sBal / sEx) * 100) / 100) + ')';
      parts.push(sTxt);
    } else if (secKey === 'items') {
      if (rec.barcode) parts.push('باركود: ' + rec.barcode);
      if (rec.category) parts.push(rec.category);
      const sp = rec.salePrice ?? rec.price ?? 0;
      const qty = rec.stock ?? rec.currentStock ?? rec.quantity ?? 0;
      parts.push('سعر: ' + fmtNum(sp) + ' • رصيد: ' + fmtNum(qty));
    } else if (secKey === 'employees') {
      if (rec.username) parts.push('@' + rec.username);
      if (rec.role || rec.userType) parts.push('الصلاحية: ' + (rec.role || rec.userType));
      if (rec.phone) parts.push('📞 ' + rec.phone);
      parts.push((rec.status === 'inactive') ? '🔴 موقوف' : '🟢 نشط');
    } else if (secKey === 'cost_centers') {
      if (rec.description || rec.notes) parts.push(rec.description || rec.notes);
      if (rec.budget) parts.push('ميزانية: ' + fmtNum(rec.budget));
    } else if (secKey === 'accounts') {
      if (rec.type) parts.push(rec.type);
      parts.push('الرصيد: ' + fmtNum(rec.currentBalance ?? rec.openingBalance ?? 0));
    }
    return parts.filter(Boolean).join(' • ');
  }

  function renderFormHtml(secKey) {
    const list = st.data[secKey] || [];
    const rec = st.editingId ? (list.find((x) => String(x.id || x.code || x.name) === String(st.editingId)) || {}) : {};
    const isEdit = Boolean(st.editingId);
    const sec = getSec(secKey);

    let fields = '';
    if (secKey === 'warehouses') {
      fields = `
        <div class="mgmd-fld"><label>اسم المخزن *</label><input id="mgmdF_name" class="mgmd-inp" value="${esc(rec.name || '')}" placeholder="مثال: المخزن الرئيسي"></div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>الموقع / العنوان</label><input id="mgmdF_location" class="mgmd-inp" value="${esc(rec.location || rec.address || '')}" placeholder="الموقع"></div>
          <div class="mgmd-fld"><label>أمين المخزن</label><input id="mgmdF_manager" class="mgmd-inp" value="${esc(rec.manager || '')}" placeholder="اسم المسؤول"></div>
        </div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>رقم الهاتف</label><input id="mgmdF_phone" type="tel" class="mgmd-inp" value="${esc(rec.phone || '')}" placeholder="09xxxxxxxx"></div>
          <div class="mgmd-fld"><label>ملاحظات</label><input id="mgmdF_notes" class="mgmd-inp" value="${esc(rec.notes || '')}" placeholder="اختياري"></div>
        </div>`;
    } else if (secKey === 'customers' || secKey === 'suppliers') {
      const isSup = (secKey === 'suppliers');
      const mode = rec.statementAccessMode || (rec.allowStatementRequest === false ? 'disabled' : 'detailed');
      const opInfo = resolveOpeningDual(rec, isSup);
      const opAbs = Math.abs(opInfo.enteredSigned);
      const opSign = opInfo.enteredSigned < 0 ? 'neg' : 'pos';
      const curVal = opInfo.currency || 'SDG';
      const exVal = opInfo.isForeign ? opInfo.exRate : 1;
      fields = `
        <div class="mgmd-fld"><label>${isSup ? 'اسم المورد *' : 'اسم العميل *'}</label><input id="mgmdF_name" class="mgmd-inp" value="${esc(rec.name || '')}" placeholder="الاسم التجاري أو الشخصي"></div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>رقم الهاتف / واتساب</label><input id="mgmdF_phone" type="tel" class="mgmd-inp" value="${esc(rec.phone || rec.whatsapp || '')}" placeholder="249xxxxxxxxx"></div>
          <div class="mgmd-fld"><label>العملة</label>
            <select id="mgmdF_currency" class="mgmd-sel" onchange="window.MgMobileMasterData2027.updateOpFxPreview()">
              <option value="SDG" ${curVal === 'SDG' ? 'selected' : ''}>جنيه سوداني (SDG)</option>
              <option value="USD" ${curVal === 'USD' ? 'selected' : ''}>دولار أمريكي (USD)</option>
              <option value="SAR" ${curVal === 'SAR' ? 'selected' : ''}>ريال سعودي (SAR)</option>
              <option value="AED" ${curVal === 'AED' ? 'selected' : ''}>درهم إماراتي (AED)</option>
              <option value="EGP" ${curVal === 'EGP' ? 'selected' : ''}>جنيه مصري (EGP)</option>
              <option value="QAR" ${curVal === 'QAR' ? 'selected' : ''}>ريال قطري (QAR)</option>
            </select>
          </div>
        </div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>الرصيد الافتتاحي</label><input id="mgmdF_openingBalance" type="number" step="any" class="mgmd-inp" value="${esc(opAbs)}" oninput="window.MgMobileMasterData2027.updateOpFxPreview()"></div>
          <div class="mgmd-fld"><label>طبيعة الرصيد</label>
            <select id="mgmdF_opSign" class="mgmd-sel" onchange="window.MgMobileMasterData2027.updateOpFxPreview()">
              ${isSup
                ? `<option value="pos" ${opSign === 'pos' ? 'selected' : ''}>(+) دائن • له • علينا</option><option value="neg" ${opSign === 'neg' ? 'selected' : ''}>(−) مدين • عليه • لنا</option>`
                : `<option value="pos" ${opSign === 'pos' ? 'selected' : ''}>(+) مدين • عليه • لنا</option><option value="neg" ${opSign === 'neg' ? 'selected' : ''}>(−) دائن • له • علينا</option>`}
            </select>
          </div>
        </div>
        <div id="mgmdF_exRateWrap" class="mgmd-fld" style="display:${curVal !== 'SDG' ? 'block' : 'none'}">
          <label style="color:#38bdf8">💵 سعر الصرف (1 ${esc(curVal !== 'SDG' ? curVal : 'USD')} بالعملة المحلية ج.س)</label>
          <input id="mgmdF_exRate" type="number" step="any" class="mgmd-inp" value="${esc(exVal)}" oninput="window.MgMobileMasterData2027.updateOpFxPreview()">
        </div>
        <div id="mgmdF_opFxPreview" style="display:none;padding:7px 9px;border-radius:10px;border:1.4px solid rgba(56,189,248,.45);font-size:11.3px;font-weight:900;text-align:center"></div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>حد الائتمان</label><input id="mgmdF_creditLimit" type="number" step="any" class="mgmd-inp" value="${esc(rec.creditLimit ?? rec.credit_limit ?? 0)}"></div>
          <div class="mgmd-fld"><label>صلاحية واتساب</label>
            <select id="mgmdF_statementAccessMode" class="mgmd-sel">
              <option value="detailed" ${mode === 'detailed' ? 'selected' : ''}>كشف تفصيلي</option>
              <option value="balance_only" ${mode === 'balance_only' ? 'selected' : ''}>الرصيد فقط</option>
              <option value="disabled" ${mode === 'disabled' ? 'selected' : ''}>موقوف (إغلاق تام)</option>
            </select>
          </div>
        </div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>الرقم السري للواتساب (اختياري)</label><input id="mgmdF_statementPin" type="text" inputmode="numeric" class="mgmd-inp" value="${esc(rec.statementPin || '')}" placeholder="يُولّد تلقائياً إذا تُرك فارغاً"></div>
          <div class="mgmd-fld"><label>العنوان / ملاحظات</label><input id="mgmdF_address" class="mgmd-inp" value="${esc(rec.address || rec.notes || '')}" placeholder="اختياري"></div>
        </div>`;
    } else if (secKey === 'banks') {
      const opInfoB = resolveOpeningDual(rec, false);
      const bCur = opInfoB.currency || 'SDG';
      const bEx = opInfoB.isForeign ? opInfoB.exRate : 1;
      fields = `
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>اسم البنك الرسمي *</label><input id="mgmdF_bankName" class="mgmd-inp" value="${esc(rec.bankName || rec.name || '')}" placeholder="مثال: بنك الخرطوم"></div>
          <div class="mgmd-fld"><label>الاسم المختصر</label><input id="mgmdF_shortName" class="mgmd-inp" value="${esc(rec.shortName || rec.name || '')}" placeholder="مثال: بنكك الرئيسي"></div>
        </div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>الفرع</label><input id="mgmdF_branch" class="mgmd-inp" value="${esc(rec.branch || '')}" placeholder="مثال: الخرطوم"></div>
          <div class="mgmd-fld"><label>رقم الحساب</label><input id="mgmdF_accountNumber" class="mgmd-inp" value="${esc(rec.accountNumber || rec.glAccount || '')}" placeholder="رقم الحساب البنكي"></div>
        </div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>الرصيد الافتتاحي</label><input id="mgmdF_openingBalance" type="number" step="any" class="mgmd-inp" value="${esc(opInfoB.enteredSigned)}" oninput="window.MgMobileMasterData2027.updateOpFxPreview()"></div>
          <div class="mgmd-fld"><label>العملة</label>
            <select id="mgmdF_currency" class="mgmd-sel" onchange="window.MgMobileMasterData2027.updateOpFxPreview()">
              <option value="SDG" ${bCur === 'SDG' ? 'selected' : ''}>جنيه سوداني (SDG)</option>
              <option value="USD" ${bCur === 'USD' ? 'selected' : ''}>دولار أمريكي (USD)</option>
              <option value="SAR" ${bCur === 'SAR' ? 'selected' : ''}>ريال سعودي (SAR)</option>
              <option value="AED" ${bCur === 'AED' ? 'selected' : ''}>درهم إماراتي (AED)</option>
              <option value="EGP" ${bCur === 'EGP' ? 'selected' : ''}>جنيه مصري (EGP)</option>
            </select>
          </div>
        </div>
        <div id="mgmdF_exRateWrap" class="mgmd-fld" style="display:${bCur !== 'SDG' ? 'block' : 'none'}">
          <label style="color:#38bdf8">💵 سعر الصرف (بالجنيه السوداني)</label>
          <input id="mgmdF_exRate" type="number" step="any" class="mgmd-inp" value="${esc(bEx)}" oninput="window.MgMobileMasterData2027.updateOpFxPreview()">
        </div>
        <div id="mgmdF_opFxPreview" style="display:none;padding:7px 9px;border-radius:10px;border:1.4px solid rgba(56,189,248,.45);font-size:11.3px;font-weight:900;text-align:center"></div>`;
    } else if (secKey === 'safes') {
      const opInfoS = resolveOpeningDual(rec, false);
      const sCur = opInfoS.currency || 'SDG';
      const sEx = opInfoS.isForeign ? opInfoS.exRate : 1;
      fields = `
        <div class="mgmd-fld"><label>اسم الخزينة *</label><input id="mgmdF_name" class="mgmd-inp" value="${esc(rec.name || '')}" placeholder="مثال: الخزينة الرئيسية"></div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>الرصيد الافتتاحي</label><input id="mgmdF_openingBalance" type="number" step="any" class="mgmd-inp" value="${esc(opInfoS.enteredSigned)}" oninput="window.MgMobileMasterData2027.updateOpFxPreview()"></div>
          <div class="mgmd-fld"><label>العملة</label>
            <select id="mgmdF_currency" class="mgmd-sel" onchange="window.MgMobileMasterData2027.updateOpFxPreview()">
              <option value="SDG" ${sCur === 'SDG' ? 'selected' : ''}>جنيه سوداني (SDG)</option>
              <option value="USD" ${sCur === 'USD' ? 'selected' : ''}>دولار أمريكي (USD)</option>
              <option value="SAR" ${sCur === 'SAR' ? 'selected' : ''}>ريال سعودي (SAR)</option>
              <option value="EGP" ${sCur === 'EGP' ? 'selected' : ''}>جنيه مصري (EGP)</option>
            </select>
          </div>
        </div>
        <div id="mgmdF_exRateWrap" class="mgmd-fld" style="display:${sCur !== 'SDG' ? 'block' : 'none'}">
          <label style="color:#38bdf8">💵 سعر الصرف (بالجنيه السوداني)</label>
          <input id="mgmdF_exRate" type="number" step="any" class="mgmd-inp" value="${esc(sEx)}" oninput="window.MgMobileMasterData2027.updateOpFxPreview()">
        </div>
        <div id="mgmdF_opFxPreview" style="display:none;padding:7px 9px;border-radius:10px;border:1.4px solid rgba(56,189,248,.45);font-size:11.3px;font-weight:900;text-align:center"></div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>أمين الخزينة</label><input id="mgmdF_manager" class="mgmd-inp" value="${esc(rec.manager || '')}" placeholder="اسم المسؤول"></div>
          <div class="mgmd-fld"><label>ملاحظات</label><input id="mgmdF_notes" class="mgmd-inp" value="${esc(rec.notes || '')}" placeholder="اختياري"></div>
        </div>`;
    } else if (secKey === 'items') {
      const unitsList = (st.data.units && st.data.units.length) ? st.data.units : ['قطعة', 'كرتونة', 'طن', 'متر', 'كيلو', 'شوال'];
      const catsList = (st.data.categories && st.data.categories.length) ? st.data.categories : ['عام'];
      const curUnit = rec.unit || rec.baseUnit || unitsList[0];
      const curCat = rec.category || catsList[0];
      fields = `
        <div class="mgmd-fld"><label>اسم الصنف *</label><input id="mgmdF_name" class="mgmd-inp" value="${esc(rec.name || '')}" placeholder="مثال: أسمنت عطبرة 50 كجم"></div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>الباركود / الكود</label><input id="mgmdF_barcode" class="mgmd-inp" value="${esc(rec.barcode || rec.code || '')}" placeholder="اختياري"></div>
          <div class="mgmd-fld"><label>الوحدة الأساسية</label>
            <select id="mgmdF_unit" class="mgmd-sel">${unitsList.map((u) => `<option value="${esc(u)}" ${u === curUnit ? 'selected' : ''}>${esc(u)}</option>`).join('')}</select>
          </div>
        </div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>سعر الشراء / التكلفة</label><input id="mgmdF_costPrice" type="number" step="any" class="mgmd-inp" value="${esc(rec.costPrice ?? rec.purchasePrice ?? 0)}"></div>
          <div class="mgmd-fld"><label>سعر البيع</label><input id="mgmdF_salePrice" type="number" step="any" class="mgmd-inp" value="${esc(rec.salePrice ?? rec.price ?? 0)}"></div>
        </div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>الكمية الافتتاحية</label><input id="mgmdF_stock" type="number" step="any" class="mgmd-inp" value="${esc(rec.stock ?? rec.currentStock ?? 0)}"></div>
          <div class="mgmd-fld"><label>الفئة</label>
            <select id="mgmdF_category" class="mgmd-sel">${catsList.map((c) => `<option value="${esc(c)}" ${c === curCat ? 'selected' : ''}>${esc(c)}</option>`).join('')}</select>
          </div>
        </div>`;
    } else if (secKey === 'employees') {
      const roleVal = rec.role || rec.userType || 'cashier';
      const statusVal = rec.status || 'active';
      fields = `
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>الاسم الكامل للموظف *</label><input id="mgmdF_fullName" class="mgmd-inp" value="${esc(rec.fullName || rec.name || '')}" placeholder="الاسم الرباعي أو الوظيفي"></div>
          <div class="mgmd-fld"><label>اسم المستخدم للدخول *</label><input id="mgmdF_username" class="mgmd-inp" value="${esc(rec.username || '')}" placeholder="مثال: ahmed_sales"></div>
        </div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>كلمة المرور ${isEdit ? '(اتركها فارغة لعدم التغيير)' : '*'}</label><input id="mgmdF_password" type="password" class="mgmd-inp" value="" placeholder="${isEdit ? '••••••' : 'كلمة المرور'}"></div>
          <div class="mgmd-fld"><label>الدور / الصلاحية</label>
            <select id="mgmdF_role" class="mgmd-sel">
              <option value="cashier" ${roleVal === 'cashier' ? 'selected' : ''}>كاشير / مبيعات</option>
              <option value="accountant" ${roleVal === 'accountant' ? 'selected' : ''}>محاسب</option>
              <option value="warehouse" ${roleVal === 'warehouse' ? 'selected' : ''}>أمين مخزن</option>
              <option value="manager" ${roleVal === 'manager' ? 'selected' : ''}>مدير فرع</option>
              <option value="admin" ${roleVal === 'admin' ? 'selected' : ''}>مدير نظام</option>
            </select>
          </div>
        </div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>الهاتف</label><input id="mgmdF_phone" type="tel" class="mgmd-inp" value="${esc(rec.phone || '')}" placeholder="09xxxxxxxx"></div>
          <div class="mgmd-fld"><label>حالة الحساب</label>
            <select id="mgmdF_status" class="mgmd-sel">
              <option value="active" ${statusVal !== 'inactive' ? 'selected' : ''}>نشط</option>
              <option value="inactive" ${statusVal === 'inactive' ? 'selected' : ''}>موقوف</option>
            </select>
          </div>
        </div>`;
    } else if (secKey === 'cost_centers') {
      fields = `
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>اسم مركز الكلفة *</label><input id="mgmdF_name" class="mgmd-inp" value="${esc(rec.name || '')}" placeholder="مثال: مشروع الميناء / فرع بحري"></div>
          <div class="mgmd-fld"><label>الكود</label><input id="mgmdF_code" class="mgmd-inp" value="${esc(rec.code || '')}" placeholder="CC-01"></div>
        </div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>الميزانية التقديرية</label><input id="mgmdF_budget" type="number" step="any" class="mgmd-inp" value="${esc(rec.budget ?? 0)}"></div>
          <div class="mgmd-fld"><label>وصف / ملاحظات</label><input id="mgmdF_description" class="mgmd-inp" value="${esc(rec.description || rec.notes || '')}" placeholder="اختياري"></div>
        </div>`;
    } else if (secKey === 'accounts') {
      const aType = rec.type || 'expense';
      fields = `
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>كود الحساب *</label><input id="mgmdF_code" class="mgmd-inp" value="${esc(rec.code || '')}" placeholder="مثال: 5109"></div>
          <div class="mgmd-fld"><label>اسم الحساب *</label><input id="mgmdF_name" class="mgmd-inp" value="${esc(rec.name || '')}" placeholder="مثال: مصروفات شحن"></div>
        </div>
        <div class="mgmd-grid2">
          <div class="mgmd-fld"><label>تصنيف الحساب</label>
            <select id="mgmdF_type" class="mgmd-sel">
              <option value="asset" ${aType === 'asset' ? 'selected' : ''}>أصول</option>
              <option value="liability" ${aType === 'liability' ? 'selected' : ''}>التزامات</option>
              <option value="equity" ${aType === 'equity' ? 'selected' : ''}>حقوق ملكية</option>
              <option value="revenue" ${aType === 'revenue' ? 'selected' : ''}>إيرادات</option>
              <option value="expense" ${aType === 'expense' ? 'selected' : ''}>مصروفات</option>
            </select>
          </div>
          <div class="mgmd-fld"><label>الرصيد الافتتاحي</label><input id="mgmdF_openingBalance" type="number" step="any" class="mgmd-inp" value="${esc(rec.openingBalance ?? 0)}"></div>
        </div>`;
    }

    return `
      <div class="mgmd-form">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <b style="font-size:12.8px">${sec.icon} ${isEdit ? 'تعديل' : sec.addLabel}</b>
          <button type="button" class="mgmd-btn" onclick="window.MgMobileMasterData2027.cancelForm()">إلغاء</button>
        </div>
        ${fields}
        <div style="display:flex;gap:7px;padding-top:2px">
          <button type="button" class="mgmd-btn mgmd-btn-ok" style="flex:1;padding:10px" ${st.saving ? 'disabled' : ''} onclick="window.MgMobileMasterData2027.submitForm()">${st.saving ? '⏳ جاري الحفظ...' : '💾 حفظ ومزامنة فورية'}</button>
        </div>
      </div>`;
  }

  function renderSectionBody(secKey) {
    const sec = getSec(secKey);
    const list = Array.isArray(st.data[secKey]) ? st.data[secKey] : [];
    const q = normAr(st.search);
    const filtered = q
      ? list.filter((rec) => normAr(getItemTitle(secKey, rec) + ' ' + getItemSub(secKey, rec)).includes(q))
      : list;

    const actionsRow = `
      <div class="mgmd-bar">
        <input type="search" id="mgmdSearchInp" class="mgmd-inp" style="flex:1" value="${esc(st.search)}" placeholder="🔍 بحث داخل ${esc(sec.title)}..." oninput="window.MgMobileMasterData2027.setSearch(this.value)">
        <button type="button" class="mgmd-btn mgmd-btn-ok" onclick="window.MgMobileMasterData2027.startAdd()">➕ ${esc(sec.addLabel)}</button>
      </div>
      ${secKey === 'items' ? `<button type="button" class="mgmd-btn mgmd-btn-amb" style="width:100%;padding:8px" onclick="window.MgMobileMasterData2027.openFullItemCard()">📦 فتح بطاقة الصنف الكاملة (تعدد الوحدات والباركود)</button>` : ''}`;

    const formBlock = st.formOpen ? renderFormHtml(secKey) : '';

    const rowsHtml = filtered.length
      ? `<div class="mgmd-list">${filtered.map((rec) => {
          const rid = String(rec.id || rec.code || rec.name || '');
          const rEsc = esc(rid);
          const title = getItemTitle(secKey, rec);
          const sub = getItemSub(secKey, rec);
          return `<div class="mgmd-row">
            <div class="mgmd-row-main">
              <div class="mgmd-row-t">${esc(title)}</div>
              ${sub ? `<div class="mgmd-row-s">${esc(sub)}</div>` : ''}
            </div>
            <div class="mgmd-row-acts">
              <button type="button" class="mgmd-btn mgmd-btn-pri" style="padding:5px 8px;font-size:10.5px" onclick="window.MgMobileMasterData2027.startEdit('${rEsc}')">تعديل</button>
              <button type="button" class="mgmd-btn mgmd-btn-red" style="padding:5px 8px;font-size:10.5px" onclick="window.MgMobileMasterData2027.deleteRecord('${rEsc}')">حذف</button>
            </div>
          </div>`;
        }).join('')}</div>`
      : `<div style="text-align:center;padding:24px 12px;opacity:.72;font-size:12px;font-weight:800">${st.loading ? '⏳ جاري تحميل البيانات من قاعدة البيانات...' : 'لا توجد سجلات مطابقة حالياً — اضغط «' + esc(sec.addLabel) + '» للبدء'}</div>`;

    return actionsRow + formBlock + rowsHtml;
  }

  function renderHubBody() {
    const cards = SECTIONS.map((sec) => {
      const cnt = Array.isArray(st.data[sec.key]) ? st.data[sec.key].length : 0;
      return `<button type="button" class="mgmd-hub-card" style="border-color:${sec.accent}55" onclick="window.MgMobileMasterData2027.openTab('${sec.key}')">
        <div class="mgmd-hub-ico" style="background:${sec.accent}24;color:${sec.accent}">${sec.icon}</div>
        <div class="mgmd-hub-nm">${esc(sec.title)}</div>
        <span class="mgmd-hub-cnt">${cnt}</span>
      </button>`;
    }).join('');

    return `
      <div class="mgmd-hub-grid">${cards}</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px;padding-top:4px">
        <button type="button" class="mgmd-btn mgmd-btn-pri" style="padding:10px" onclick="window.MgMobileMasterData2027.openFullItemCard()">📦 بطاقة صنف متقدمة</button>
        <button type="button" class="mgmd-btn" style="padding:10px" onclick="window.location.href='master-data.php'">🖥️ شاشة اللابتوب الكاملة</button>
      </div>`;
  }

  function render() {
    const m = ensureModal();
    if (!st.open) {
      m.classList.remove('open');
      return;
    }
    const activeSec = getSec(st.activeTab);
    const hdrTitle = activeSec ? `${activeSec.icon} ${activeSec.title}` : '🗂️ البيانات الأساسية';
    const hdrSub = activeSec
      ? `${(st.data[activeSec.key] || []).length} سجل • مزامنة لحظية مع اللابتوب`
      : 'المخازن • العملاء • الموردين • البنوك • الخزائن • الأصناف • الموظفين • مراكز الكلفة';

    const tabsHtml = `
      <div class="mgmd-tabs">
        <button type="button" class="mgmd-tab ${st.activeTab === 'hub' ? 'on' : ''}" onclick="window.MgMobileMasterData2027.openTab('hub')">🗂️ الكل</button>
        ${SECTIONS.map((s) => `<button type="button" class="mgmd-tab ${st.activeTab === s.key ? 'on' : ''}" onclick="window.MgMobileMasterData2027.openTab('${s.key}')">${s.icon} ${esc(s.short)}</button>`).join('')}
      </div>`;

    const bodyHtml = st.activeTab === 'hub' ? renderHubBody() : renderSectionBody(st.activeTab);

    m.innerHTML = `
      <div class="mgmd-sheet">
        <div class="mgmd-hdr">
          <div class="mgmd-hdr-r">
            ${st.activeTab !== 'hub' ? `<button type="button" class="mgmd-btn" onclick="window.MgMobileMasterData2027.openTab('hub')">← الأقسام</button>` : ''}
            <div style="min-width:0">
              <div class="mgmd-title">${esc(hdrTitle)}</div>
              <div class="mgmd-sub">${esc(hdrSub)}</div>
            </div>
          </div>
          <div class="mgmd-hdr-l">
            <button type="button" class="mgmd-btn mgmd-btn-pri" onclick="window.MgMobileMasterData2027.refresh()" title="تحديث من السيرفر">🔄</button>
            <button type="button" class="mgmd-btn mgmd-btn-red" onclick="window.MgMobileMasterData2027.close()" aria-label="إغلاق">✕</button>
          </div>
        </div>
        ${tabsHtml}
        <div class="mgmd-body" id="mgmdBodyScroll">${bodyHtml}</div>
      </div>`;
    m.classList.add('open');
    if (st.formOpen) {
      try { updateOpFxPreview(); } catch (_) {}
    }
  }

  function updateListOnly() {
    const body = document.getElementById('mgmdBodyScroll');
    if (!body || st.activeTab === 'hub') return;
    const listWrap = body.querySelector('.mgmd-list');
    const secKey = st.activeTab;
    const sec = getSec(secKey);
    const list = Array.isArray(st.data[secKey]) ? st.data[secKey] : [];
    const q = normAr(st.search);
    const filtered = q
      ? list.filter((rec) => normAr(getItemTitle(secKey, rec) + ' ' + getItemSub(secKey, rec)).includes(q))
      : list;
    const newHtml = filtered.length
      ? filtered.map((rec) => {
          const rid = String(rec.id || rec.code || rec.name || '');
          const rEsc = esc(rid);
          const title = getItemTitle(secKey, rec);
          const sub = getItemSub(secKey, rec);
          return `<div class="mgmd-row">
            <div class="mgmd-row-main">
              <div class="mgmd-row-t">${esc(title)}</div>
              ${sub ? `<div class="mgmd-row-s">${esc(sub)}</div>` : ''}
            </div>
            <div class="mgmd-row-acts">
              <button type="button" class="mgmd-btn mgmd-btn-pri" style="padding:5px 8px;font-size:10.5px" onclick="window.MgMobileMasterData2027.startEdit('${rEsc}')">تعديل</button>
              <button type="button" class="mgmd-btn mgmd-btn-red" style="padding:5px 8px;font-size:10.5px" onclick="window.MgMobileMasterData2027.deleteRecord('${rEsc}')">حذف</button>
            </div>
          </div>`;
        }).join('')
      : `<div style="text-align:center;padding:24px 12px;opacity:.72;font-size:12px;font-weight:800">لا توجد سجلات مطابقة للبحث في ${esc(sec.title)}</div>`;
    if (listWrap) listWrap.innerHTML = newHtml;
    else render();
  }

  function valOf(id) {
    const el = document.getElementById(id);
    return el ? String(el.value || '').trim() : '';
  }

  function notifyLiveSync(tableKey) {
    try {
      if (window.MgRealtimeSync && typeof window.MgRealtimeSync.broadcast === 'function') {
        window.MgRealtimeSync.broadcast('master_data_changed', { table: tableKey });
      }
      if (window.PWAManager && typeof window.PWAManager.syncRealData === 'function') {
        window.PWAManager.syncRealData(true);
      }
    } catch (_) {}
  }

  async function submitForm() {
    if (st.saving) return;
    const secKey = st.activeTab;
    const sec = getSec(secKey);
    if (!sec) return;

    const existingList = Array.isArray(st.data[secKey]) ? st.data[secKey] : [];
    const prevRec = st.editingId ? (existingList.find((x) => String(x.id || x.code || x.name) === String(st.editingId)) || {}) : {};
    const newId = st.editingId || (secKey.slice(0, 3) + '_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6));

    let payloadType = sec.saveType;
    let payloadData = null;

    if (secKey === 'warehouses') {
      const name = valOf('mgmdF_name');
      if (!name) { toast('⚠️ أدخل اسم المخزن أولاً', true); return; }
      payloadData = Object.assign({}, prevRec, {
        id: newId, name,
        location: valOf('mgmdF_location'),
        address: valOf('mgmdF_location'),
        manager: valOf('mgmdF_manager'),
        phone: valOf('mgmdF_phone'),
        notes: valOf('mgmdF_notes')
      });
    } else if (secKey === 'customers' || secKey === 'suppliers') {
      const isSup = (secKey === 'suppliers');
      const name = valOf('mgmdF_name');
      if (!name) { toast('⚠️ أدخل الاسم أولاً', true); return; }
      const phone = valOf('mgmdF_phone');
      const rawEntered = Math.abs(parseFloat(valOf('mgmdF_openingBalance')) || 0);
      const signDir = valOf('mgmdF_opSign') === 'neg' ? -1 : 1;
      const opEnteredSigned = Math.round(rawEntered * signDir * 100) / 100;
      const cur = (valOf('mgmdF_currency') || 'SDG').toUpperCase();
      const rates = getSystemRates();
      let exRate = parseFloat(valOf('mgmdF_exRate')) || 0;
      if (cur === 'SDG') exRate = 1;
      else if (exRate <= 1) exRate = parseFloat(rates[cur] || rates.USD) || 1;
      const fxMult = (cur !== 'SDG' && exRate > 1) ? exRate : 1;
      const opDebitFc = isSup
        ? (opEnteredSigned < 0 ? Math.abs(opEnteredSigned) : 0)
        : (opEnteredSigned >= 0 ? opEnteredSigned : 0);
      const opCreditFc = isSup
        ? (opEnteredSigned >= 0 ? opEnteredSigned : 0)
        : (opEnteredSigned < 0 ? Math.abs(opEnteredSigned) : 0);
      const opDebitSdg = Math.round(opDebitFc * fxMult * 100) / 100;
      const opCreditSdg = Math.round(opCreditFc * fxMult * 100) / 100;
      const opBaseSdg = isSup ? Math.round((opCreditSdg - opDebitSdg) * 100) / 100 : Math.round((opDebitSdg - opCreditSdg) * 100) / 100;
      const oldOpBase = st.editingId ? resolveOpeningDual(prevRec, isSup).baseSdgSigned : 0;
      const nextCurBal = st.editingId
        ? Math.round(((parseFloat(prevRec.currentBalance ?? prevRec.balance ?? oldOpBase) || 0) + (opBaseSdg - oldOpBase)) * 100) / 100
        : opBaseSdg;
      const cl = parseFloat(valOf('mgmdF_creditLimit')) || 0;
      const accessMode = valOf('mgmdF_statementAccessMode') || 'detailed';
      const pin = valOf('mgmdF_statementPin');
      payloadData = Object.assign({}, prevRec, {
        id: newId, name, phone, whatsapp: phone,
        currency: cur, exRate, exchangeRate: exRate,
        openingDebit: opDebitSdg, openingCredit: opCreditSdg,
        openingDebitFc: opDebitFc, openingCreditFc: opCreditFc,
        openingBalanceFc: opEnteredSigned,
        openingBalance: opBaseSdg, opening_balance: opBaseSdg,
        _openingBaseVersion: 2,
        currentBalance: nextCurBal,
        balance: nextCurBal,
        creditLimit: cl, credit_limit: cl,
        statementAccessMode: accessMode,
        allowStatementRequest: accessMode !== 'disabled',
        statementPin: pin,
        address: valOf('mgmdF_address'),
        notes: valOf('mgmdF_address'),
        balance_type: isSup ? 'credit' : 'debit',
        balanceType: isSup ? 'credit' : 'debit'
      });
    } else if (secKey === 'banks') {
      const bankName = valOf('mgmdF_bankName');
      if (!bankName) { toast('⚠️ أدخل اسم البنك أولاً', true); return; }
      const shortName = valOf('mgmdF_shortName') || bankName;
      const accNo = valOf('mgmdF_accountNumber');
      const opEntered = parseFloat(valOf('mgmdF_openingBalance')) || 0;
      const cur = (valOf('mgmdF_currency') || 'SDG').toUpperCase();
      const rates = getSystemRates();
      let exRate = parseFloat(valOf('mgmdF_exRate')) || 0;
      if (cur === 'SDG') exRate = 1;
      else if (exRate <= 1) exRate = parseFloat(rates[cur] || rates.USD) || 1;
      const fxMult = (cur !== 'SDG' && exRate > 1) ? exRate : 1;
      const opDebFc = opEntered >= 0 ? Math.round(opEntered * 100) / 100 : 0;
      const opCredFc = opEntered < 0 ? Math.round(Math.abs(opEntered) * 100) / 100 : 0;
      const opDebSdg = Math.round(opDebFc * fxMult * 100) / 100;
      const opCredSdg = Math.round(opCredFc * fxMult * 100) / 100;
      const opBaseSdg = Math.round((opDebSdg - opCredSdg) * 100) / 100;
      const oldOpB = st.editingId ? resolveOpeningDual(prevRec, false).baseSdgSigned : 0;
      const nextCurBalB = st.editingId
        ? Math.round(((parseFloat(prevRec.currentBalance ?? prevRec.balance ?? oldOpB) || 0) + (opBaseSdg - oldOpB)) * 100) / 100
        : opBaseSdg;
      payloadData = Object.assign({}, prevRec, {
        id: newId,
        name: shortName,
        bankName,
        shortName,
        branch: valOf('mgmdF_branch'),
        accountNumber: accNo,
        glAccount: accNo,
        currency: cur, exRate, exchangeRate: exRate,
        openingDebit: opDebSdg, openingCredit: opCredSdg,
        openingDebitFc: opDebFc, openingCreditFc: opCredFc,
        openingBalanceFc: Math.round(opEntered * 100) / 100,
        openingBalance: opBaseSdg, opening_balance: opBaseSdg,
        _openingBaseVersion: 2,
        currentBalance: nextCurBalB,
        balance: nextCurBalB
      });
    } else if (secKey === 'safes') {
      const name = valOf('mgmdF_name');
      if (!name) { toast('⚠️ أدخل اسم الخزينة أولاً', true); return; }
      const opEntered = parseFloat(valOf('mgmdF_openingBalance')) || 0;
      const cur = (valOf('mgmdF_currency') || 'SDG').toUpperCase();
      const rates = getSystemRates();
      let exRate = parseFloat(valOf('mgmdF_exRate')) || 0;
      if (cur === 'SDG') exRate = 1;
      else if (exRate <= 1) exRate = parseFloat(rates[cur] || rates.USD) || 1;
      const fxMult = (cur !== 'SDG' && exRate > 1) ? exRate : 1;
      const opDebFc = opEntered >= 0 ? Math.round(opEntered * 100) / 100 : 0;
      const opCredFc = opEntered < 0 ? Math.round(Math.abs(opEntered) * 100) / 100 : 0;
      const opDebSdg = Math.round(opDebFc * fxMult * 100) / 100;
      const opCredSdg = Math.round(opCredFc * fxMult * 100) / 100;
      const opBaseSdg = Math.round((opDebSdg - opCredSdg) * 100) / 100;
      const oldOpS = st.editingId ? resolveOpeningDual(prevRec, false).baseSdgSigned : 0;
      const nextCurBalS = st.editingId
        ? Math.round(((parseFloat(prevRec.currentBalance ?? prevRec.balance ?? oldOpS) || 0) + (opBaseSdg - oldOpS)) * 100) / 100
        : opBaseSdg;
      payloadData = Object.assign({}, prevRec, {
        id: newId, name,
        currency: cur, exRate, exchangeRate: exRate,
        openingDebit: opDebSdg, openingCredit: opCredSdg,
        openingDebitFc: opDebFc, openingCreditFc: opCredFc,
        openingBalanceFc: Math.round(opEntered * 100) / 100,
        openingBalance: opBaseSdg, opening_balance: opBaseSdg,
        _openingBaseVersion: 2,
        currentBalance: nextCurBalS,
        balance: nextCurBalS,
        manager: valOf('mgmdF_manager'),
        notes: valOf('mgmdF_notes')
      });
    } else if (secKey === 'items') {
      const name = valOf('mgmdF_name');
      if (!name) { toast('⚠️ أدخل اسم الصنف أولاً', true); return; }
      const costP = parseFloat(valOf('mgmdF_costPrice')) || 0;
      const saleP = parseFloat(valOf('mgmdF_salePrice')) || 0;
      const stk = parseFloat(valOf('mgmdF_stock')) || 0;
      const unit = valOf('mgmdF_unit') || 'قطعة';
      payloadData = Object.assign({}, prevRec, {
        id: newId, name,
        barcode: valOf('mgmdF_barcode'),
        code: valOf('mgmdF_barcode') || prevRec.code || newId,
        unit, baseUnit: unit,
        category: valOf('mgmdF_category') || 'عام',
        costPrice: costP, purchasePrice: costP,
        salePrice: saleP, price: saleP,
        stock: stk, currentStock: stk, quantity: stk
      });
    } else if (secKey === 'employees') {
      const fullName = valOf('mgmdF_fullName');
      const username = valOf('mgmdF_username') || fullName;
      if (!fullName) { toast('⚠️ أدخل اسم الموظف أولاً', true); return; }
      const pass = valOf('mgmdF_password');
      if (!st.editingId && !pass) { toast('⚠️ أدخل كلمة المرور للمستخدم الجديد', true); return; }
      payloadData = Object.assign({}, prevRec, {
        id: newId,
        fullName, name: fullName, username,
        role: valOf('mgmdF_role') || 'cashier',
        userType: valOf('mgmdF_role') || 'cashier',
        phone: valOf('mgmdF_phone'),
        status: valOf('mgmdF_status') || 'active'
      });
      if (pass) payloadData.password = pass;
    } else if (secKey === 'cost_centers') {
      const name = valOf('mgmdF_name');
      if (!name) { toast('⚠️ أدخل اسم مركز الكلفة أولاً', true); return; }
      const recObj = Object.assign({}, prevRec, {
        id: newId,
        code: valOf('mgmdF_code') || ('CC-' + (existingList.length + 1)),
        name,
        budget: parseFloat(valOf('mgmdF_budget')) || 0,
        description: valOf('mgmdF_description'),
        notes: valOf('mgmdF_description')
      });
      const nextArr = existingList.filter((x) => String(x.id || x.code || x.name) !== String(newId));
      nextArr.push(recObj);
      payloadType = 'cost_centers';
      payloadData = nextArr;
    } else if (secKey === 'accounts') {
      const code = valOf('mgmdF_code');
      const name = valOf('mgmdF_name');
      if (!code || !name) { toast('⚠️ أدخل كود واسم الحساب أولاً', true); return; }
      const opBal = parseFloat(valOf('mgmdF_openingBalance')) || 0;
      payloadData = Object.assign({}, prevRec, {
        id: newId, code, name,
        type: valOf('mgmdF_type') || 'expense',
        openingBalance: opBal,
        currentBalance: st.editingId ? (prevRec.currentBalance ?? opBal) : opBal
      });
    }

    // Desktop master-data-core.js Parity: client-side duplicate Name & Statement PIN guard before POST
    const wasEditing = Boolean(st.editingId);
    const savedLabelName = (payloadData && !Array.isArray(payloadData))
      ? (payloadData.name || payloadData.fullName || payloadData.shortName || payloadData.bankName || '')
      : valOf('mgmdF_name');
    if (savedLabelName && secKey !== 'accounts') {
      const normCand = normAr(savedLabelName);
      const dupPool = (secKey === 'customers' || secKey === 'suppliers')
        ? [...(st.data.customers || []), ...(st.data.suppliers || [])]
        : existingList;
      const dupHit = dupPool.find((x) => {
        if (!x || String(x.id || x.code || x.name) === String(newId)) return false;
        const xTitle = normAr(x.name || x.fullName || x.shortName || x.bankName || '');
        return xTitle && xTitle === normCand;
      });
      if (dupHit) {
        const nameEl = document.getElementById(secKey === 'employees' ? 'mgmdF_fullName' : (secKey === 'banks' ? 'mgmdF_bankName' : 'mgmdF_name'));
        if (window.MgMobileAlerts) {
          window.MgMobileAlerts.duplicateModal({
            title: '⚠️ هذا الاسم موجود مسبقاً في الدليل',
            value: savedLabelName,
            message: `الاسم «${savedLabelName}» مسجل مسبقاً في ${sec.title} — يرجى اختيار اسم آخر أو تعديل السجل الحالي.`,
            targetEl: nameEl
          });
        } else {
          toast(`⚠️ الاسم «${savedLabelName}» موجود مسبقاً، يرجى اختيار اسم آخر`, true);
        }
        return;
      }
    }
    if ((secKey === 'customers' || secKey === 'suppliers') && payloadData && payloadData.statementPin) {
      const pinCand = String(payloadData.statementPin).trim();
      const pinPool = [...(st.data.customers || []), ...(st.data.suppliers || [])];
      const pinDup = pinPool.find((x) => x && String(x.id || '') !== String(newId) && String(x.statementPin || '').trim() === pinCand);
      if (pinDup) {
        if (window.MgMobileAlerts) {
          window.MgMobileAlerts.duplicateModal({
            title: '⚠️ الرقم السري مسجل مسبقاً',
            value: pinCand,
            message: `الرقم السري (${pinCand}) مسجل مسبقاً باسم: ${pinDup.name || 'حساب آخر'} — يرجى اختيار رقم سري فريد.`,
            targetEl: document.getElementById('mgmdF_statementPin')
          });
        } else {
          toast(`⚠️ الرقم السري (${pinCand}) مسجل لـ ${pinDup.name || 'حساب آخر'}`, true);
        }
        return;
      }
    }

    st.saving = true;
    render();
    try {
      const res = await fetch('api/save_master_data.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: authHeaders(true),
        body: JSON.stringify({ type: payloadType, data: payloadData })
      });
      const j = await res.json().catch(() => ({ success: false, error: 'استجابة غير صالحة من السيرفر' }));
      if (!res.ok || !j.success) {
        const errMsg = j.error || j.message || 'تعذر الحفظ — تحقق من الصلاحيات أو الاتصال';
        if (window.MgMobileAlerts) {
          window.MgMobileAlerts.warningModal({
            tone: 'error',
            title: /مكرر|مسجل مسبقاً|مستخدم/.test(errMsg) ? '⛔ تنبيه: بيانات مكررة ومرفوضة' : '🛡️ تعذر حفظ البيانات',
            value: savedLabelName,
            message: errMsg
          });
        } else {
          toast('⚠️ ' + errMsg, true);
        }
        return;
      }
      st.formOpen = false;
      st.editingId = '';
      if (navigator.vibrate) try { navigator.vibrate([12, 24, 16]); } catch (_) {}
      const ws = j && j.welcome_status ? j.welcome_status : null;
      if (window.MgMobileAlerts && typeof window.MgMobileAlerts.successCard === 'function') {
        window.MgMobileAlerts.successCard({
          mode: wasEditing ? 'edit' : 'save',
          title: wasEditing ? '📝 تم التعديل بنجاح' : '🎉 تم الحفظ بنجاح',
          subtitle: `${sec.title} • تمت المزامنة اللحظية مع اللابتوب والسحابة`,
          partnerLabel: sec.short,
          partner: savedLabelName,
          badgeText: (ws && ws.dispatched) ? '✨ تم إرسال رسالة الترحيب الملكية عبر الواتساب تلقائياً' : '',
          autoCloseMs: 3600
        });
      } else if (ws && ws.dispatched) {
        toast('✨ تم حفظ الحساب وإرسال رسالة الترحيب الملكية عبر الواتساب تلقائياً');
      } else {
        toast(wasEditing ? '📝 تم تعديل البيانات ومزامنتها لحظياً بنجاح' : '✅ تم حفظ البيانات ومزامنتها لحظياً بنجاح');
      }
      await refreshFromServer(true);
      notifyLiveSync(secKey);
    } catch (_) {
      toast('⚠️ تعذر الاتصال بالسيرفر حالياً', true);
    } finally {
      st.saving = false;
      render();
    }
  }

  async function deleteRecord(rid) {
    const secKey = st.activeTab;
    const sec = getSec(secKey);
    if (!sec) return;
    const list = st.data[secKey] || [];
    const rec = list.find((x) => String(x.id || x.code || x.name) === String(rid));
    if (!rec) return;
    const title = getItemTitle(secKey, rec);

    // Desktop master-data-core.js Parity: 2-State Protected-Delete (check_entity_usage -> Block vs Red Confirm)
    let usageVerifiedClean = false;
    try {
      const uRes = await fetch('api/save_master_data.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: authHeaders(true),
        body: JSON.stringify({
          type: 'check_entity_usage',
          entityType: secKey,
          data: { id: rec.id || rid, name: title, username: rec.username || '', code: rec.code || '' }
        })
      });
      if (uRes.ok) {
        const uJson = await uRes.json().catch(() => null);
        if (uJson && uJson.used && Number(uJson.count || 0) > 0) {
          const details = Array.isArray(uJson.details) ? uJson.details.slice(0, 8) : [];
          if (window.MgMobileAlerts) {
            await window.MgMobileAlerts.warningModal({
              tone: 'error',
              icon: '🚫',
              title: `🚫 لا يمكن حذف هذا السجل نهائياً`,
              value: title,
              message: `تم استخدام «${title}» في عدد (${uJson.count}) سند / فاتورة / حركة مسجلة بالنظام — يجب فك الارتباط أولاً.`,
              details: details,
              btnText: 'حسناً، فهمت'
            });
          } else {
            toast(`🚫 لا يمكن حذف «${title}» — مستخدم في ${uJson.count} حركة`, true);
          }
          return;
        }
        if (uJson && uJson.success !== false && !uJson.used) {
          usageVerifiedClean = true;
        }
      }
    } catch (_) {}

    const confirmed = window.MgMobileAlerts
      ? await window.MgMobileAlerts.confirm({
          tone: 'danger',
          icon: '⚠️',
          title: `⚠️ تأكيد حذف من ${sec.title} نهائياً`,
          value: title,
          message: (usageVerifiedClean ? '✅ تم التحقق: هذا السجل غير مستخدم في أي سند أو فاتورة أو حركة.\n' : '') +
            `🚨 تحذير نهائي لا يمكن الرجوع فيه: سيتم حذف «${title}» نهائياً وبشكل دائم من قاعدة البيانات ومن جميع الأجهزة.`,
          confirmText: '🗑️ حذف نهائياً',
          cancelText: '✕ إلغاء'
        })
      : window.confirm(`هل تريد حذف «${title}» نهائياً؟\n(سيمنع النظام الحذف تلقائياً إذا كان مرتبطاً بفواتير أو سندات)`);
    if (!confirmed) return;

    try {
      const res = await fetch('api/save_master_data.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: authHeaders(true),
        body: JSON.stringify({
          type: sec.delType,
          data: { id: rec.id || rid, name: title, username: rec.username || '', code: rec.code || '' }
        })
      });
      const j = await res.json().catch(() => ({ success: false, error: 'تعذر الحذف' }));
      if (!res.ok || !j.success) {
        const blockMsg = j.error || j.message || 'لا يمكن حذف هذا السجل';
        if (window.MgMobileAlerts) {
          window.MgMobileAlerts.warningModal({
            tone: 'error',
            icon: '🚫',
            title: '🚫 لا يمكن حذف هذا السجل نهائياً',
            value: title,
            message: blockMsg,
            btnText: 'حسناً، فهمت'
          });
        } else {
          toast('🛡️ ' + blockMsg, true);
        }
        return;
      }
      toast('✅ ' + (j.message || `تم حذف «${title}» نهائياً بنجاح`));
      await refreshFromServer(true);
      notifyLiveSync(secKey);
    } catch (_) {
      toast('⚠️ تعذر الاتصال بالسيرفر للحذف', true);
    }
  }

  function open(tabKey) {
    st.open = true;
    st.activeTab = (tabKey && getSec(tabKey)) ? tabKey : 'hub';
    st.search = '';
    st.formOpen = false;
    st.editingId = '';
    hydrateFromLocalFallback();
    render();
    refreshFromServer(true);
  }

  function close() {
    st.open = false;
    st.formOpen = false;
    st.editingId = '';
    const m = document.getElementById('mgMobileMasterDataModal');
    if (m) m.classList.remove('open');
  }

  window.MgMobileMasterData2027 = {
    open,
    close,
    refresh: () => refreshFromServer(false),
    openTab(k) {
      st.activeTab = (k === 'hub' || getSec(k)) ? k : 'hub';
      st.search = '';
      st.formOpen = false;
      st.editingId = '';
      render();
    },
    setSearch(v) {
      st.search = String(v || '');
      updateListOnly();
    },
    startAdd() {
      st.formOpen = true;
      st.editingId = '';
      render();
    },
    startEdit(rid) {
      st.formOpen = true;
      st.editingId = String(rid || '');
      render();
    },
    cancelForm() {
      st.formOpen = false;
      st.editingId = '';
      render();
    },
    submitForm,
    deleteRecord,
    updateOpFxPreview,
    openFullItemCard() {
      close();
      if (typeof window.openOperationalForm === 'function') {
        window.openOperationalForm('addItemMaster');
      } else {
        window.location.href = 'master-data.php';
      }
    }
  };
})();
