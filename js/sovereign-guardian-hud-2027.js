/**
 * AL-SAYTARA ERP 2027 — Sovereign Business Guardian HUD ("نسخة الاطمئنان — الحارس الأمين للمدير")
 * ═══════════════════════════════════════════════════════════════════════════════════════════════
 * Ultra-Clean, Zero-Clutter Executive Mobile Design (Revolut / Apple Wallet / SAP Fiori Standard):
 *   • 3-Second Peace-of-Mind Heartbeat Strip right at the top of Mobile Dashboard (1 Verdict + 5 Micro-Chips)
 *   • Tabbed 7-Pillar Sovereign Guardian Sheet (Zero walls of text, crisp visual gauges & 14-day sparkline)
 *   • Biometric-Gated Red Executive Panic Kill-Switch (1-Second Freeze: User / Cash & Deletes / Full Lockdown)
 */
(function () {
  'use strict';
  if (window.MgSovereignGuardian) return;

  // Never render staff Guardian HUD on public customer QR / catalog portals
  const qs = (location.search || '').toLowerCase();
  if (qs.includes('mode=catalog') || qs.includes('customer_qr=1')) return;

  const API_URL = 'api/sovereign_guardian_api.php';
  let lastHeartbeat = null;
  let activeTab = 'pulse';

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }
  function fmt(n) {
    return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
  }

  function injectStyles() {
    if (document.getElementById('mgGuardianHudCss')) return;
    const st = document.createElement('style');
    st.id = 'mgGuardianHudCss';
    st.textContent = `
      /* ── Ultra-Sleek 3-Second Peace-of-Mind Heartbeat Strip (Zero Clutter) ── */
      #mgGuardianHeartbeatCard {
        border-radius: 18px;
        padding: 9px 11px;
        background: linear-gradient(135deg, rgba(6, 78, 59, 0.34), rgba(15, 23, 42, 0.94));
        border: 1.8px solid rgba(16, 185, 129, 0.52);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.25);
        display: grid;
        gap: 7px;
        direction: rtl;
        font-family: 'Cairo', 'Tajawal', system-ui, sans-serif;
      }
      #mgGuardianHeartbeatCard.st-yellow {
        background: linear-gradient(135deg, rgba(120, 53, 15, 0.34), rgba(15, 23, 42, 0.94));
        border-color: rgba(245, 158, 11, 0.65);
      }
      #mgGuardianHeartbeatCard.st-red {
        background: linear-gradient(135deg, rgba(127, 29, 29, 0.45), rgba(15, 23, 42, 0.95));
        border-color: rgba(239, 68, 68, 0.85);
      }
      html[data-theme-mode="light"] #mgGuardianHeartbeatCard,
      html[data-mode="light"] #mgGuardianHeartbeatCard {
        background: linear-gradient(135deg, #ecfdf5, #ffffff);
        color: #0f172a;
        border-color: #059669;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08);
      }
      html[data-theme-mode="light"] #mgGuardianHeartbeatCard.st-yellow,
      html[data-mode="light"] #mgGuardianHeartbeatCard.st-yellow {
        background: linear-gradient(135deg, #fffbeb, #ffffff);
        border-color: #d97706;
      }
      html[data-theme-mode="light"] #mgGuardianHeartbeatCard.st-red,
      html[data-mode="light"] #mgGuardianHeartbeatCard.st-red {
        background: linear-gradient(135deg, #fef2f2, #ffffff);
        border-color: #dc2626;
      }
      .mg-gh-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
      }
      .mg-gh-verdict {
        display: flex;
        align-items: center;
        gap: 6px;
        min-width: 0;
        font-size: 0.78rem;
        font-weight: 900;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
      }
      .mg-gh-dot {
        width: 10px;
        height: 10px;
        border-radius: 999px;
        flex-shrink: 0;
        background: #10b981;
        box-shadow: 0 0 10px #10b981;
      }
      #mgGuardianHeartbeatCard.st-yellow .mg-gh-dot { background: #f59e0b; box-shadow: 0 0 10px #f59e0b; }
      #mgGuardianHeartbeatCard.st-red .mg-gh-dot { background: #ef4444; box-shadow: 0 0 12px #ef4444; }
      .mg-gh-btns {
        display: flex;
        align-items: center;
        gap: 5px;
        flex-shrink: 0;
      }
      .mg-gh-btn {
        border: 1.4px solid rgba(56, 189, 248, 0.5);
        background: rgba(15, 23, 42, 0.72);
        color: #e0f2fe;
        border-radius: 10px;
        padding: 4px 8px;
        font-size: 0.68rem;
        font-weight: 900;
        cursor: pointer;
        white-space: nowrap;
      }
      html[data-theme-mode="light"] .mg-gh-btn,
      html[data-mode="light"] .mg-gh-btn {
        background: #f1f5f9;
        color: #0f172a;
        border-color: #0284c7;
      }
      .mg-gh-btn-panic {
        border-color: rgba(239, 68, 68, 0.8) !important;
        background: rgba(185, 28, 28, 0.25) !important;
        color: #fecaca !important;
      }
      html[data-theme-mode="light"] .mg-gh-btn-panic,
      html[data-mode="light"] .mg-gh-btn-panic {
        background: #fee2e2 !important;
        color: #991b1b !important;
      }
      .mg-gh-grid5 {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 4px;
      }
      .mg-gh-chip {
        border-radius: 11px;
        padding: 4px 3px;
        text-align: center;
        background: rgba(15, 23, 42, 0.56);
        border: 1.2px solid rgba(148, 163, 184, 0.25);
        cursor: pointer;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 1px;
        line-height: 1.15;
      }
      html[data-theme-mode="light"] .mg-gh-chip,
      html[data-mode="light"] .mg-gh-chip {
        background: #f8fafc;
        border-color: #cbd5e1;
      }
      .mg-gh-chip.p-green { border-color: rgba(16, 185, 129, 0.45); }
      .mg-gh-chip.p-yellow { border-color: rgba(245, 158, 11, 0.72); }
      .mg-gh-chip.p-red { border-color: rgba(239, 68, 68, 0.88); background: rgba(127, 29, 29, 0.32); }
      .mg-gh-chip-lbl { font-size: 0.62rem; font-weight: 900; opacity: 0.92; white-space: nowrap; }
      .mg-gh-chip-st { font-size: 0.58rem; font-weight: 800; opacity: 0.78; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; }

      /* ── Sleek Tabbed 7-Pillar Guardian Bottom Sheet ── */
      #mgGuardianDrawerOverlay {
        position: fixed;
        inset: 0;
        z-index: 2147483634;
        background: rgba(2, 6, 23, 0.82);
        display: none;
        align-items: flex-end;
        justify-content: center;
        padding: 8px;
        direction: rtl;
        font-family: 'Cairo', 'Tajawal', system-ui, sans-serif;
      }
      #mgGuardianDrawerOverlay.open { display: flex; }
      .mg-gd-sheet {
        width: 100%;
        max-width: 520px;
        max-height: 88dvh;
        overflow-y: auto;
        background: #0b1222;
        color: #f8fafc;
        border: 2px solid #10b981;
        border-radius: 24px;
        padding: 14px;
        display: grid;
        gap: 10px;
        box-shadow: 0 24px 64px rgba(0, 0, 0, 0.72);
      }
      html[data-theme-mode="light"] .mg-gd-sheet,
      html[data-mode="light"] .mg-gd-sheet {
        background: #ffffff;
        color: #0f172a;
        border-color: #059669;
      }
      .mg-gd-tabs {
        display: flex;
        gap: 5px;
        overflow-x: auto;
        padding-bottom: 3px;
        scrollbar-width: none;
      }
      .mg-gd-tabs::-webkit-scrollbar { display: none; }
      .mg-gd-tab {
        white-space: nowrap;
        padding: 6px 10px;
        border-radius: 11px;
        border: 1.5px solid rgba(148, 163, 184, 0.35);
        background: rgba(30, 41, 59, 0.55);
        color: inherit;
        font-size: 0.74rem;
        font-weight: 900;
        cursor: pointer;
      }
      html[data-theme-mode="light"] .mg-gd-tab,
      html[data-mode="light"] .mg-gd-tab { background: #f1f5f9; }
      .mg-gd-tab.on {
        background: linear-gradient(135deg, #059669, #0284c7);
        color: #ffffff;
        border-color: #34d399;
      }
      .mg-gd-tab.t-panic.on {
        background: linear-gradient(135deg, #dc2626, #991b1b);
        border-color: #fca5a5;
      }
      .mg-gd-card {
        border-radius: 15px;
        padding: 11px 12px;
        background: rgba(30, 41, 59, 0.55);
        border: 1.5px solid rgba(148, 163, 184, 0.28);
        display: grid;
        gap: 7px;
      }
      html[data-theme-mode="light"] .mg-gd-card,
      html[data-mode="light"] .mg-gd-card {
        background: #f8fafc;
        border-color: #cbd5e1;
      }
      .mg-gd-kpi-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 7px;
      }
      .mg-gd-kpi {
        border-radius: 12px;
        padding: 8px 10px;
        background: rgba(15, 23, 42, 0.6);
        border: 1.2px solid rgba(148, 163, 184, 0.25);
      }
      html[data-theme-mode="light"] .mg-gd-kpi,
      html[data-mode="light"] .mg-gd-kpi { background: #ffffff; border-color: #e2e8f0; }
      .mg-gd-kpi small { display: block; font-size: 0.68rem; opacity: 0.75; font-weight: 800; }
      .mg-gd-kpi b { display: block; font-size: 0.96rem; font-family: monospace; font-weight: 900; margin-top: 2px; }
      .mg-gd-spark {
        display: grid;
        grid-template-columns: repeat(14, 1fr);
        gap: 3px;
        align-items: end;
        height: 54px;
        padding: 4px 2px 0;
      }
      .mg-gd-bar {
        border-radius: 4px 4px 2px 2px;
        min-height: 8px;
      }
      .mg-gd-cta {
        width: 100%;
        padding: 10px 12px;
        border: none;
        border-radius: 13px;
        font-weight: 900;
        font-size: 0.82rem;
        cursor: pointer;
        color: #ffffff;
        background: linear-gradient(135deg, #059669, #0284c7);
      }
      .mg-gd-cta-red { background: linear-gradient(135deg, #dc2626, #991b1b); }
      .mg-gd-cta-gold { background: linear-gradient(135deg, #d97706, #b45309); }
      /* ── Dark-Cockpit / Calm-by-Default Executive Mode (Zero Clutter when GREEN) ── */
      html.mg-guardian-alert-red #mgMobileTopChrome > header.app-main-header,
      html.mg-guardian-alert-red #mgMobileTopChrome > header.topbar,
      html.mg-guardian-alert-red #mgMobileTopChrome > header.hdr {
        background: linear-gradient(135deg, rgba(127, 29, 29, 0.96), rgba(185, 28, 28, 0.92), rgba(69, 10, 10, 0.96)) !important;
        border-bottom: 2px solid #f87171 !important;
        box-shadow: 0 4px 20px rgba(239, 68, 68, 0.48) !important;
      }
      html.mg-guardian-alert-yellow #mgMobileTopChrome > header.app-main-header,
      html.mg-guardian-alert-yellow #mgMobileTopChrome > header.topbar,
      html.mg-guardian-alert-yellow #mgMobileTopChrome > header.hdr {
        background: linear-gradient(135deg, rgba(120, 53, 15, 0.95), rgba(180, 83, 9, 0.9), rgba(69, 26, 3, 0.96)) !important;
        border-bottom: 2px solid #fbbf24 !important;
        box-shadow: 0 4px 16px rgba(245, 158, 11, 0.35) !important;
      }
      @keyframes mgGuardianAlertPulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.65); }
        50% { box-shadow: 0 0 0 7px rgba(239, 68, 68, 0); }
      }
      .mg-g-bell-badge {
        position: absolute;
        top: -4px;
        left: -4px;
        min-width: 17px;
        height: 17px;
        padding: 0 4px;
        border-radius: 999px;
        background: #dc2626;
        color: #ffffff;
        border: 1.5px solid #ffffff;
        font-size: 9.5px;
        font-weight: 900;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
        z-index: 6;
        animation: mgGuardianAlertPulse 1.6s infinite;
      }
      .mg-g-bell-badge.is-yellow {
        background: #d97706;
        animation: none;
      }
      #mgGuardianTopAlertBar {
        width: 100%;
        padding: 5px 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-family: 'Cairo', 'Tajawal', system-ui, sans-serif;
        font-size: 0.74rem;
        font-weight: 900;
        color: #ffffff;
        cursor: pointer;
        direction: rtl;
        border: none;
        text-align: right;
      }
      #mgGuardianTopAlertBar.is-red {
        background: linear-gradient(90deg, #991b1b, #dc2626, #991b1b);
        border-bottom: 1.5px solid #fca5a5;
      }
      #mgGuardianTopAlertBar.is-yellow {
        background: linear-gradient(90deg, #92400e, #d97706, #92400e);
        border-bottom: 1.5px solid #fde68a;
      }
      #mgGuardianAlertsPageBanner {
        margin-bottom: 10px;
        padding: 10px 12px;
        border-radius: 16px;
        border: 1.8px solid #ef4444;
        background: linear-gradient(135deg, rgba(127, 29, 29, 0.38), rgba(15, 23, 42, 0.94));
        color: #ffffff;
        display: grid;
        gap: 6px;
        direction: rtl;
        cursor: pointer;
      }
      #mgGuardianAlertsPageBanner.is-yellow {
        border-color: #f59e0b;
        background: linear-gradient(135deg, rgba(120, 53, 15, 0.34), rgba(15, 23, 42, 0.94));
      }
      @media print {
        #mgGuardianHeartbeatCard, #mgGuardianDrawerOverlay, #mgGuardianTopAlertBar, .mg-g-bell-badge { display: none !important; }
      }
    `;
    document.head.appendChild(st);
  }

  function isGovernanceCenterPage() {
    return /mobile-governance-center\.php/i.test(location.pathname || '');
  }

  function applyAmbientDarkCockpit(data) {
    const v = (data && data.verdict) || { status: 'GREEN', headline: '', red_count: 0, yellow_count: 0 };
    const status = String(v.status || 'GREEN').toUpperCase();
    const panicOn = Boolean(data && data.panic_freeze && data.panic_freeze.active);
    const issueCount = panicOn
      ? Math.max(1, Number(v.red_count || 0))
      : (status === 'RED' ? Math.max(1, Number(v.red_count || 0)) : (status === 'YELLOW' ? Math.max(1, Number(v.yellow_count || 0)) : 0));

    // 1. Ambient Top Header Bar Red/Amber Tint (Zero tint when GREEN!)
    document.documentElement.classList.toggle('mg-guardian-alert-red', status === 'RED' || panicOn);
    document.documentElement.classList.toggle('mg-guardian-alert-yellow', status === 'YELLOW' && !panicOn);

    // 2. Wire Alerts Bell Button & Bottom Alerts Tab with pulsing badge ONLY when YELLOW/RED (never hijack Envelope posting button!)
    const bellBtns = [
      document.getElementById('quickSmartAlertsHeaderBtn'),
      document.getElementById('navTabAlerts')
    ].filter(Boolean);

    bellBtns.forEach((btn) => {
      let badge = btn.querySelector('.mg-g-bell-badge');
      if (issueCount > 0) {
        if (getComputedStyle(btn).position === 'static') btn.style.position = 'relative';
        if (!badge) {
          badge = document.createElement('span');
          badge.className = 'mg-g-bell-badge';
          btn.appendChild(badge);
        }
        badge.textContent = String(issueCount);
        badge.classList.toggle('is-yellow', status === 'YELLOW' && !panicOn);
        btn.setAttribute('data-mg-guardian-alert', status);
      } else {
        if (badge) badge.remove();
        btn.removeAttribute('data-mg-guardian-alert');
      }
    });

    // 3. Slim Clickable Alert Ribbon inside #mgMobileTopChrome ONLY on Error/Warning (Hidden completely when GREEN!)
    const chrome = document.getElementById('mgMobileTopChrome');
    let ribbon = document.getElementById('mgGuardianTopAlertBar');
    if (issueCount > 0 && chrome && !isGovernanceCenterPage()) {
      if (!ribbon) {
        ribbon = document.createElement('button');
        ribbon.id = 'mgGuardianTopAlertBar';
        ribbon.type = 'button';
        ribbon.onclick = () => openDrawer('pulse');
        const bourse = document.getElementById('mgMobileBourseWrap');
        if (bourse && bourse.parentNode === chrome) chrome.insertBefore(ribbon, bourse);
        else chrome.appendChild(ribbon);
      }
      ribbon.className = (status === 'RED' || panicOn) ? 'is-red' : 'is-yellow';
      const issuePillars = ((data && data.pillars) || []).filter((p) => p.status === 'RED' || p.status === 'YELLOW');
      const brief = issuePillars.map((p) => `${p.icon} ${p.label}: ${p.detail}`).slice(0, 2).join(' • ');
      ribbon.innerHTML = `
        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${panicOn ? '🛑 تجميد طارئ مفعّل' : (status === 'RED' ? '🚨 تنبيه حرج: ' : '⚠️ ملاحظة وقائية: ')}${esc(brief || v.headline)}</span>
        <span style="background:rgba(0,0,0,.32);padding:2px 8px;border-radius:999px;flex-shrink:0;font-size:.68rem">عرض الخطأ ◀</span>
      `;
      if (window.MgMobileTopChrome) window.MgMobileTopChrome.syncHeight();
    } else if (ribbon) {
      ribbon.remove();
      if (window.MgMobileTopChrome) window.MgMobileTopChrome.syncHeight();
    }

    // 4. Mirror live error banner inside #pageAlerts if present (so pressing Alerts tab shows exact Guardian errors!)
    const alertsPage = document.getElementById('pageAlerts');
    let alertsBanner = document.getElementById('mgGuardianAlertsPageBanner');
    if (alertsPage && issueCount > 0) {
      if (!alertsBanner) {
        alertsBanner = document.createElement('div');
        alertsBanner.id = 'mgGuardianAlertsPageBanner';
        alertsBanner.onclick = () => openDrawer('pulse');
        alertsPage.insertBefore(alertsBanner, alertsPage.firstChild);
      }
      alertsBanner.className = (status === 'RED' || panicOn) ? '' : 'is-yellow';
      const badPillars = ((data && data.pillars) || []).filter((p) => p.status !== 'GREEN');
      alertsBanner.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;font-size:.82rem;font-weight:900">
          <span>${esc(v.headline)}</span>
          <span style="font-size:.7rem;background:rgba(0,0,0,.35);padding:2px 8px;border-radius:999px">🛡️ افتح الحارس</span>
        </div>
        <div style="display:grid;gap:4px;font-size:.74rem">
          ${badPillars.map((p) => `<div>${p.status === 'RED' ? '🔴' : '🟡'} <b>${p.icon} ${esc(p.label)}:</b> ${esc(p.detail)}</div>`).join('')}
        </div>
      `;
    } else if (alertsBanner) {
      alertsBanner.remove();
    }
  }

  function renderHeartbeatStrip(data) {
    // Always apply Dark-Cockpit ambient status first (Red/Amber top bar on error, 100% silent calm on GREEN!)
    applyAmbientDarkCockpit(data);

    // Full 5-pillar card is ONLY rendered inside the dedicated Governance Center (Audit Room).
    // On operational Dashboards (Classic, Zen, Rail Pro, Fintech), ZERO green card clutter!
    if (!isGovernanceCenterPage()) {
      const existing = document.getElementById('mgGuardianHeartbeatCard');
      if (existing) existing.remove();
      return;
    }

    const dash = document.getElementById('guardianMountSlot');
    if (!dash) return;
    let card = document.getElementById('mgGuardianHeartbeatCard');
    if (!card) {
      card = document.createElement('div');
      card.id = 'mgGuardianHeartbeatCard';
      dash.insertBefore(card, dash.firstChild);
    }

    const v = (data && data.verdict) || { status: 'GREEN', headline: '🟢 جاري فحص نبض الطمأنينة...' };
    const stCls = v.status === 'RED' ? 'st-red' : (v.status === 'YELLOW' ? 'st-yellow' : 'st-green');
    card.className = stCls;

    const pillars = (data && data.pillars) || [
      { key: 'treasury', icon: '💵', label: 'الخزينة', status: 'GREEN', detail: '...' },
      { key: 'inventory', icon: '📦', label: 'المخزون', status: 'GREEN', detail: '...' },
      { key: 'takeed', icon: '🏦', label: 'البنوك', status: 'GREEN', detail: '...' },
      { key: 'chain', icon: '⛓️', label: 'الأختام', status: 'GREEN', detail: '...' },
      { key: 'anomaly', icon: '🛡️', label: 'الأمان', status: 'GREEN', detail: '...' }
    ];

    const panicOn = Boolean(data && data.panic_freeze && data.panic_freeze.active);
    card.innerHTML = `
      <div class="mg-gh-top">
        <div class="mg-gh-verdict" onclick="window.MgSovereignGuardian.open('pulse')" style="cursor:pointer">
          <span class="mg-gh-dot"></span>
          <span>${esc(v.headline)}</span>
        </div>
        <div class="mg-gh-btns">
          <button type="button" class="mg-gh-btn" onclick="window.MgSovereignGuardian.open('pulse')">🛡️ الحارس</button>
          <button type="button" class="mg-gh-btn mg-gh-btn-panic" onclick="window.MgSovereignGuardian.open('panic')">${panicOn ? '🔓 فك التجميد' : '🛑 طوارئ'}</button>
        </div>
      </div>
      <div class="mg-gh-grid5">
        ${pillars.map((p) => {
          const pCls = p.status === 'RED' ? 'p-red' : (p.status === 'YELLOW' ? 'p-yellow' : 'p-green');
          const dot = p.status === 'RED' ? '🔴' : (p.status === 'YELLOW' ? '🟡' : '🟢');
          return `<button type="button" class="mg-gh-chip ${pCls}" onclick="window.MgSovereignGuardian.drillPillar('${esc(p.key)}','${esc(p.screen || '')}')" title="${esc(p.label + ': ' + p.detail)}">
            <span class="mg-gh-chip-lbl">${p.icon} ${esc(p.label)}</span>
            <span class="mg-gh-chip-st">${dot} ${esc(p.detail)}</span>
          </button>`;
        }).join('')}
      </div>
    `;
  }

  async function refreshHeartbeat() {
    if (isGovernanceCenterPage()) renderHeartbeatStrip(lastHeartbeat);
    if (!navigator.onLine) return lastHeartbeat;
    try {
      const r = await fetch(API_URL + '?action=guardian_heartbeat', { credentials: 'same-origin' });
      if (!r.ok) return lastHeartbeat;
      const j = await r.json();
      if (j && j.success) {
        lastHeartbeat = j;
        renderHeartbeatStrip(j);
      }
    } catch (_) {}
    return lastHeartbeat;
  }

  function drillPillar(key, screen) {
    if (key === 'treasury') { openDrawer('bridge'); return; }
    if (key === 'anomaly' || key === 'chain') { openDrawer('continuity'); return; }
    if (screen) window.location.href = screen;
    else openDrawer('pulse');
  }

  // ── 7-TAB SLEEK SOVEREIGN GUARDIAN SHEET ──
  function openDrawer(tabKey) {
    activeTab = tabKey || 'pulse';
    let ov = document.getElementById('mgGuardianDrawerOverlay');
    if (!ov) {
      ov = document.createElement('div');
      ov.id = 'mgGuardianDrawerOverlay';
      ov.addEventListener('click', (e) => { if (e.target === ov) ov.classList.remove('open'); });
      document.body.appendChild(ov);
    }

    const tabs = [
      ['pulse', '🟢 النبض'],
      ['bridge', '🔄 الربح ⇄ الكاش'],
      ['horizon', '🔮 أفق 14 يوم'],
      ['fourEyes', '⚖️ العينين'],
      ['silence', '🔇 حارس الصمت'],
      ['continuity', '🛡️ النزاهة والنسخ'],
      ['panic', '🛑 الطوارئ']
    ];

    ov.innerHTML = `
      <div class="mg-gd-sheet">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;border-bottom:1px solid rgba(148,163,184,.25);padding-bottom:8px">
          <div>
            <div style="font-size:.96rem;font-weight:900">🛡️ الحارس الأمين للمدير — نسخة الاطمئنان</div>
            <div style="font-size:.7rem;opacity:.72">7 ركائز للوقاية والحوكمة الذرية بدون ضوضاء</div>
          </div>
          <button type="button" id="mgGdClose" style="width:32px;height:32px;border-radius:10px;border:1.5px solid rgba(239,68,68,.55);background:rgba(239,68,68,.16);color:#f87171;font-weight:900;cursor:pointer">✕</button>
        </div>
        <div class="mg-gd-tabs">
          ${tabs.map(([k, lbl]) => `<button type="button" data-gd-tab="${k}" class="mg-gd-tab ${k === 'panic' ? 't-panic' : ''} ${activeTab === k ? 'on' : ''}">${lbl}</button>`).join('')}
        </div>
        <div id="mgGdBody" style="display:grid;gap:9px">⏳ جاري التحميل...</div>
      </div>
    `;
    ov.querySelector('#mgGdClose').onclick = () => ov.classList.remove('open');
    ov.querySelectorAll('[data-gd-tab]').forEach((b) => {
      b.onclick = () => {
        activeTab = b.getAttribute('data-gd-tab');
        ov.querySelectorAll('[data-gd-tab]').forEach((x) => x.classList.toggle('on', x === b));
        loadTabContent(activeTab);
      };
    });
    ov.classList.add('open');
    loadTabContent(activeTab);
  }

  async function loadTabContent(tab) {
    const body = document.getElementById('mgGdBody');
    if (!body) return;
    body.innerHTML = '<div class="mg-gd-card" style="text-align:center;font-size:.82rem">⏳ جاري قراءة البيانات الحية...</div>';

    try {
      if (tab === 'pulse') {
        const j = await refreshHeartbeat();
        if (!j) { body.innerHTML = '<div class="mg-gd-card">تعذر الاتصال حالياً</div>'; return; }
        const v = j.verdict || {};
        body.innerHTML = `
          <div class="mg-gd-card" style="border-color:${v.status === 'RED' ? '#ef4444' : (v.status === 'YELLOW' ? '#f59e0b' : '#10b981')}">
            <div style="font-size:.94rem;font-weight:900">${esc(v.headline)}</div>
            <div class="mg-gd-kpi-grid">
              <div class="mg-gd-kpi"><small>🛡️ درجة الثقة</small><b style="color:#10b981">${j.trust_score ?? 100}%</b></div>
              <div class="mg-gd-kpi"><small>💵 السيولة الجاهزة</small><b style="color:#38bdf8">${fmt(j.liquid_cash)}</b></div>
              <div class="mg-gd-kpi"><small>⚖️ بانتظار العين الثانية</small><b style="color:#f59e0b">${j.maker_checker_pending || 0}</b></div>
              <div class="mg-gd-kpi"><small>🟡 نشرة الصمت المجمعة</small><b style="color:#fbbf24">${j.yellow_digest_queued || 0}</b></div>
            </div>
          </div>
          <div class="mg-gd-card">
            ${(j.pillars || []).map((p) => `<div style="display:flex;justify-content:space-between;align-items:center;padding:5px 0;border-bottom:1px solid rgba(148,163,184,.16);font-size:.8rem">
              <span>${p.icon} <b>${esc(p.label)}</b></span>
              <span>${p.status === 'RED' ? '🔴' : (p.status === 'YELLOW' ? '🟡' : '🟢')} ${esc(p.detail)}</span>
            </div>`).join('')}
          </div>
        `;
      } else if (tab === 'bridge') {
        const r = await fetch(API_URL + '?action=profit_to_cash_bridge&days=30', { credentials: 'same-origin' });
        const j = await r.json();
        const b = (j && j.bridge) || {};
        body.innerHTML = `
          <div class="mg-gd-card" style="border-color:${b.leak_suspected ? '#ef4444' : '#10b981'}">
            <div style="font-size:.86rem;font-weight:900">🔄 معادلة الربح الدفتري ⇄ الكاش الحقيقي (آخر 30 يوم)</div>
            <div style="font-size:.78rem;line-height:1.55;opacity:.92">${esc(b.verdict || '')}</div>
            <div class="mg-gd-kpi-grid">
              <div class="mg-gd-kpi"><small>📈 الربح الدفتري</small><b style="color:#38bdf8">${fmt(b.book_profit)}</b></div>
              <div class="mg-gd-kpi"><small>💵 التغير النقدي الفعلي</small><b style="color:#10b981">${fmt(b.actual_cash_delta)}</b></div>
              <div class="mg-gd-kpi"><small>👥 محجوز عند العملاء (ΔAR)</small><b style="color:#f59e0b">−${fmt(b.ar_delta)}</b></div>
              <div class="mg-gd-kpi"><small>📦 محجوز بالمخزون (ΔInv)</small><b style="color:#a855f7">−${fmt(b.inventory_delta)}</b></div>
              <div class="mg-gd-kpi"><small>🏭 تمويل الموردين (ΔAP)</small><b style="color:#34d399">+${fmt(b.ap_delta)}</b></div>
              <div class="mg-gd-kpi"><small>🎯 نسبة التحويل لكاش</small><b style="color:${Number(b.cash_conversion_pct) >= 60 ? '#10b981' : '#f59e0b'}">${b.cash_conversion_pct || 0}%</b></div>
            </div>
          </div>
        `;
      } else if (tab === 'horizon') {
        const r = await fetch(API_URL + '?action=predictive_14d_horizon', { credentials: 'same-origin' });
        const j = await r.json();
        const h = (j && j.horizon) || {};
        const tl = h.timeline || [];
        const maxAbs = Math.max(1, ...tl.map((x) => Math.abs(Number(x.projected_balance || 0))));
        body.innerHTML = `
          <div class="mg-gd-card" style="border-color:${h.status === 'RED' ? '#ef4444' : (h.status === 'YELLOW' ? '#f59e0b' : '#10b981')}">
            <div style="font-size:.86rem;font-weight:900">🔮 رادار الوقاية الأمامي (14 يوماً للأمام)</div>
            <div style="font-size:.78rem;line-height:1.55">${esc(h.prescription || '')}</div>
            <div class="mg-gd-spark">
              ${tl.map((d) => {
                const pct = Math.max(18, Math.min(100, Math.round((Math.abs(d.projected_balance) / maxAbs) * 100)));
                const bg = d.status === 'RED' ? '#ef4444' : (d.status === 'YELLOW' ? '#f59e0b' : '#10b981');
                return `<div class="mg-gd-bar" style="height:${pct}%;background:${bg}" title="يوم +${d.day}: ${fmt(d.projected_balance)}"></div>`;
              }).join('')}
            </div>
            <div class="mg-gd-kpi-grid">
              <div class="mg-gd-kpi"><small>📅 التزامات 14 يوم</small><b style="color:#f59e0b">${fmt(h.total_obligations_14d)}</b></div>
              <div class="mg-gd-kpi"><small>💧 أدنى رصيد متوقع</small><b style="color:${Number(h.min_projected_balance) < 0 ? '#ef4444' : '#10b981'}">${fmt(h.min_projected_balance)}</b></div>
            </div>
          </div>
          ${(h.stockout_risks && h.stockout_risks.length) ? `<div class="mg-gd-card">
            <div style="font-size:.8rem;font-weight:900">📦 أصناف مهددة بالنفاد خلال ≤ 14 يوم:</div>
            ${h.stockout_risks.map((it) => `<div style="display:flex;justify-content:space-between;font-size:.76rem"><span>${esc(it.name)}</span><b style="color:${it.severity === 'RED' ? '#ef4444' : '#f59e0b'}">يكفي ${it.days_left} يوم</b></div>`).join('')}
          </div>` : ''}
        `;
      } else if (tab === 'fourEyes') {
        const r = await fetch(API_URL + '?action=maker_checker_list', { credentials: 'same-origin' });
        const j = await r.json();
        const items = (j && j.items) || [];
        body.innerHTML = `
          <div class="mg-gd-card">
            <div style="font-size:.85rem;font-weight:900">⚖️ قاعدة العينين الذرية (Maker ≠ Checker)</div>
            <div style="font-size:.75rem;opacity:.8">يُمنع ذرياً لمنشئ أي مستند مالي اعتماده بنفسه — يلزم موظف ثانٍ أو بصمة المالك.</div>
            ${items.length ? items.slice(0, 12).map((it) => `<div style="padding:8px;border-radius:11px;border:1px solid ${it.status === 'pending_second_eye' ? '#f59e0b' : (it.status === 'self_approve_blocked' ? '#ef4444' : '#10b981')};display:grid;gap:5px;font-size:.77rem">
              <div style="display:flex;justify-content:space-between"><b>${esc(it.doc_ref)} (${esc(it.doc_type)})</b><b style="font-family:monospace">${fmt(it.amount_sdg)}</b></div>
              <div style="opacity:.78">👤 المنشئ: ${esc(it.maker_name)} • الحالة: ${esc(it.status)}</div>
              ${it.status === 'pending_second_eye' ? `<div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
                <button type="button" class="mg-gd-cta" style="padding:6px" onclick="window.MgSovereignGuardian.decideFourEyes(${it.id},'approve')">✅ اعتماد العين2</button>
                <button type="button" class="mg-gd-cta mg-gd-cta-red" style="padding:6px" onclick="window.MgSovereignGuardian.decideFourEyes(${it.id},'reject')">🚫 رفض</button>
              </div>` : ''}
            </div>`).join('') : '<div style="text-align:center;opacity:.75;font-size:.8rem;padding:10px">✅ لا توجد طلبات معلقة بانتظار العين الثانية حالياً.</div>'}
          </div>
        `;
      } else if (tab === 'silence') {
        const r = await fetch(API_URL + '?action=alert_fatigue_policy', { credentials: 'same-origin' });
        const j = await r.json();
        const pol = (j && j.policy) || { instant_amount_cap_sdg: 500000, red_dedupe_min: 15 };
        const dcG = window.MgDualCurrency && typeof window.MgDualCurrency.getActive === 'function' ? window.MgDualCurrency.getActive() : null;
        const priSymG = (dcG && dcG.primary && dcG.primary.symbol) ? dcG.primary.symbol : 'ج.س';
        body.innerHTML = `
          <div class="mg-gd-card">
            <div style="font-size:.86rem;font-weight:900">🔇 حارس الصمت ضد إرهاق التنبيهات (3 مستويات)</div>
            <div style="display:grid;gap:6px;font-size:.77rem">
              <div style="padding:7px 9px;border-radius:10px;border:1px solid #ef4444;background:rgba(239,68,68,.12)">🔴 <b>فوري لحظي:</b> تزوير إشعار، بيع تحت التكلفة، حذف بعد طباعة، عجز جرد، كسر ختم، أو مبلغ ≥ ${fmt(pol.instant_amount_cap_sdg)} ${esc(priSymG)} (مع منع تكرار ${pol.red_dedupe_min} د).</div>
              <div style="padding:7px 9px;border-radius:10px;border:1px solid #f59e0b;background:rgba(245,158,11,.12)">🟡 <b>نشرة مجمعة مرتين يومياً (${esc(pol.digest_slot_1 || '13:00')} و ${esc(pol.digest_slot_2 || '20:00')}):</b> ديون متأخرة، أصناف قاربت النفاد، شيكات قريبة.</div>
              <div style="padding:7px 9px;border-radius:10px;border:1px solid #10b981;background:rgba(16,185,129,.12)">🟢 <b>ملخص الإغلاق الليلي فقط:</b> المبيعات والتحصيلات والعمليات الطبيعية بدون إزعاج.</div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px">
              <div><small style="font-size:.7rem;opacity:.8">سقف الإنذار الفوري (${esc(priSymG)})</small><input id="mgSilCap" type="number" value="${pol.instant_amount_cap_sdg}" style="width:100%;padding:7px;border-radius:10px;border:1.5px solid #38bdf8;background:rgba(15,23,42,.55);color:inherit;font-weight:900"></div>
              <div><small style="font-size:.7rem;opacity:.8">منع تكرار العاصفة (دقائق)</small><input id="mgSilDedupe" type="number" value="${pol.red_dedupe_min}" style="width:100%;padding:7px;border-radius:10px;border:1.5px solid #38bdf8;background:rgba(15,23,42,.55);color:inherit;font-weight:900"></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px">
              <button type="button" class="mg-gd-cta" onclick="window.MgSovereignGuardian.saveSilencePolicy()">💾 حفظ قواعد الصمت</button>
              <button type="button" class="mg-gd-cta mg-gd-cta-gold" onclick="window.MgSovereignGuardian.flushYellowDigest()">🟡 إرسال النشرة الصفراء</button>
            </div>
          </div>
        `;
      } else if (tab === 'continuity') {
        const r = await fetch(API_URL + '?action=continuity_backup_proof', { credentials: 'same-origin' });
        const j = await r.json();
        const c = (j && j.continuity) || {};
        body.innerHTML = `
          <div class="mg-gd-card" style="border-color:${c.status === 'RED' ? '#ef4444' : (c.status === 'YELLOW' ? '#f59e0b' : '#10b981')}">
            <div style="font-size:.86rem;font-weight:900">🛡️ شهادة النزاهة والنسخ الاحتياطي (Zero-Data-Loss)</div>
            <div style="font-size:.78rem;line-height:1.6">${esc(c.summary_line || '')}</div>
            <div class="mg-gd-kpi-grid">
              <div class="mg-gd-kpi"><small>⛓️ سلسلة SHA-256</small><b style="color:${c.chain_intact ? '#10b981' : '#ef4444'}">${c.chain_intact ? ('سليمة (' + (c.checked_blocks || 0) + ')') : 'كسر!'}</b></div>
              <div class="mg-gd-kpi"><small>🧬 بصمة البيانات اليوم</small><b style="color:#38bdf8">#${esc(c.data_fingerprint || '')}</b></div>
            </div>
            <button type="button" class="mg-gd-cta" onclick="window.MgSovereignGuardian.sealContinuityNow()">🔒 توثيق بصمة النزاهة والنسخ الاحتياطي الآن</button>
          </div>
        `;
      } else if (tab === 'panic') {
        const r = await fetch(API_URL + '?action=panic_freeze_status', { credentials: 'same-origin' });
        const j = await r.json();
        const fr = (j && j.freeze) || {};
        body.innerHTML = `
          <div class="mg-gd-card" style="border-color:#ef4444">
            <div style="font-size:.9rem;font-weight:900;color:#f87171">🛑 زر الطوارئ الأحمر — تجميد المنشأة في ثانية</div>
            <div style="font-size:.77rem;line-height:1.55;opacity:.88">
              ${fr.active ? ('⚠️ <b>التجميد الطارئ مُفعّل حالياً!</b><br>السبب: ' + esc(fr.reason) + ' • ختم #' + esc(fr.seal_hash)) : 'حالة المنشأة طبيعية. أي أمر تجميد أو فك تجميد يتطلب اعتماد البصمة الحيوية أو رمز المدير السري.'}
            </div>
            <input id="mgPanicReason" type="text" placeholder="سبب التجميد الطارئ (مثال: فقدان جوال الكاشير / مراجعة عاجلة)" style="width:100%;padding:8px 10px;border-radius:11px;border:1.5px solid rgba(239,68,68,.6);background:rgba(15,23,42,.55);color:inherit;font-weight:800;font-size:.8rem">
            <button type="button" class="mg-gd-cta mg-gd-cta-gold" onclick="window.MgSovereignGuardian.triggerPanic('cash_and_deletes')">⏸️ تجميد الصرف النقدي والحذف والإلغاء فوراً</button>
            <button type="button" class="mg-gd-cta mg-gd-cta-red" onclick="window.MgSovereignGuardian.triggerPanic('lockdown_all')">🛑 تجميد شامل للمنشأة بالكامل + طرد الجلسات</button>
            ${fr.active ? `<button type="button" class="mg-gd-cta" onclick="window.MgSovereignGuardian.releasePanic()">🔓 فك التجميد واستئناف العمل الطبيعي</button>` : ''}
          </div>
        `;
      }
    } catch (_) {
      body.innerHTML = '<div class="mg-gd-card" style="color:#f87171">⚠️ تعذر تحميل البيانات — تحقق من الاتصال.</div>';
    }
  }

  function calmNotify(msg, tone) {
    if (window.MgCalmNotice && typeof window.MgCalmNotice === 'function') {
      window.MgCalmNotice(msg, tone);
      return;
    }
    if (typeof window.showGlobalToast === 'function') {
      try { window.showGlobalToast(msg); return; } catch (_) {}
    }
    let el = document.getElementById('mgGdCalmToast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'mgGdCalmToast';
      el.style.cssText = 'position:fixed;bottom:calc(78px + env(safe-area-inset-bottom,0px));left:50%;transform:translateX(-50%);z-index:2147483640;padding:9px 16px;border-radius:999px;font-family:Cairo,Tajawal,sans-serif;font-weight:900;font-size:.78rem;color:#fff;max-width:90vw;text-align:center;direction:rtl;box-shadow:0 12px 30px rgba(0,0,0,.55);transition:opacity .2s;pointer-events:none';
      document.body.appendChild(el);
    }
    el.style.background = tone === 'err' ? '#b91c1c' : (tone === 'warn' ? '#b45309' : '#0f172a');
    el.style.border = '1.5px solid ' + (tone === 'err' ? '#f87171' : (tone === 'warn' ? '#fbbf24' : '#34d399'));
    el.textContent = msg;
    el.style.opacity = '1';
    clearTimeout(el._t);
    el._t = setTimeout(() => { el.style.opacity = '0'; }, 3200);
  }

  async function withBiometricOrPin(actionCode, label) {
    if (window.MgBiometricGuard && typeof window.MgBiometricGuard.requireApproval === 'function') {
      return await window.MgBiometricGuard.requireApproval({ actionCode, label, amountSdg: 0 });
    }
    // Calm in-app PIN bottom sheet instead of harsh native browser prompt()
    return await new Promise((resolve) => {
      const ov = document.createElement('div');
      ov.style.cssText = 'position:fixed;inset:0;z-index:2147483641;background:rgba(2,6,23,.82);display:flex;align-items:center;justify-content:center;padding:14px;direction:rtl;font-family:Cairo,Tajawal,sans-serif';
      ov.innerHTML = `<div style="width:100%;max-width:360px;background:#0f172a;color:#f8fafc;border:2px solid #f59e0b;border-radius:20px;padding:16px;display:grid;gap:10px">
        <b style="color:#fbbf24;font-size:.9rem">🔐 اعتماد المدير السري</b>
        <div style="font-size:.78rem;opacity:.85">${esc(label)}</div>
        <input id="mgGdPinBox" type="password" inputmode="numeric" maxlength="8" dir="ltr" placeholder="رمز المدير" style="padding:10px;border-radius:12px;border:2px solid #38bdf8;background:#020617;color:#fff;font-size:1.05rem;font-weight:900;text-align:center">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
          <button type="button" id="mgGdPinOk" style="padding:10px;border:none;border-radius:12px;background:#059669;color:#fff;font-weight:900;cursor:pointer">✅ تأكيد</button>
          <button type="button" id="mgGdPinNo" style="padding:10px;border:1px solid #475569;border-radius:12px;background:#1e293b;color:#fff;font-weight:900;cursor:pointer">إلغاء</button>
        </div>
      </div>`;
      document.body.appendChild(ov);
      const done = (v) => { ov.remove(); resolve(v); };
      ov.querySelector('#mgGdPinNo').onclick = () => done({ approved: false });
      ov.querySelector('#mgGdPinOk').onclick = () => {
        const pin = (ov.querySelector('#mgGdPinBox').value || '').trim();
        done({ approved: Boolean(pin), manager_pin: pin });
      };
      setTimeout(() => ov.querySelector('#mgGdPinBox')?.focus(), 50);
    });
  }

  async function triggerPanic(mode) {
    const reason = (document.getElementById('mgPanicReason')?.value || '').trim() || 'أمر طوارئ فوري من جوال المدير';
    const auth = await withBiometricOrPin('panic_freeze_activate', mode === 'lockdown_all' ? 'تجميد شامل للمنشأة بالكامل' : 'تجميد الصرف النقدي والحذف');
    if (!auth || !auth.approved) return;
    const r = await fetch(API_URL, {
      method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'panic_freeze_activate', mode, reason, approval_token: auth.approval_token || '', manager_pin: auth.manager_pin || '' })
    });
    const j = await r.json();
    if (j && j.success) {
      await refreshHeartbeat();
      loadTabContent('panic');
      if (window.MgHaptics) window.MgHaptics.warn();
      calmNotify('🛑 تم تفعيل التجميد الطارئ فوراً بختم #' + j.seal, 'warn');
    } else {
      if (window.MgHaptics) window.MgHaptics.error();
      calmNotify((j && j.error) || 'تعذر تنفيذ التجميد', 'err');
    }
  }

  async function releasePanic() {
    const auth = await withBiometricOrPin('panic_freeze_release', 'فك التجميد الطارئ للمنشأة');
    if (!auth || !auth.approved) return;
    const r = await fetch(API_URL, {
      method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'panic_freeze_release', approval_token: auth.approval_token || '', manager_pin: auth.manager_pin || '' })
    });
    const j = await r.json();
    if (j && j.success) {
      await refreshHeartbeat();
      loadTabContent('panic');
      if (window.MgHaptics) window.MgHaptics.success();
      calmNotify('🔓 تم فك التجميد الطارئ واستئناف العمل بختم #' + j.seal);
    }
  }

  async function decideFourEyes(id, decision) {
    const auth = decision === 'approve' ? await withBiometricOrPin('maker_checker_decide', 'اعتماد العين الثانية للمستند #' + id) : { approved: true };
    if (!auth || !auth.approved) return;
    const r = await fetch(API_URL, {
      method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'maker_checker_decide', id, decision, approval_token: auth.approval_token || '', manager_pin: auth.manager_pin || '' })
    });
    const j = await r.json();
    if (j && j.success) {
      await refreshHeartbeat();
      loadTabContent('fourEyes');
      if (window.MgHaptics) window.MgHaptics.success();
      calmNotify(decision === 'approve' ? '✅ تم اعتماد العين الثانية بنجاح' : '🚫 تم رفض المستند وتوثيقه');
    } else {
      if (window.MgHaptics) window.MgHaptics.error();
      calmNotify((j && j.error) || 'تعذر اتخاذ القرار', 'err');
    }
  }

  async function saveSilencePolicy() {
    const cap = Number(document.getElementById('mgSilCap')?.value || 500000);
    const dedupe = Number(document.getElementById('mgSilDedupe')?.value || 15);
    const r = await fetch(API_URL, {
      method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'alert_fatigue_policy', instant_amount_cap_sdg: cap, red_dedupe_min: dedupe })
    });
    const j = await r.json();
    if (j && j.success) {
      if (window.MgHaptics) window.MgHaptics.success();
      calmNotify('✅ تم حفظ قواعد حارس الصمت بنجاح');
    }
  }

  async function flushYellowDigest() {
    const r = await fetch(API_URL, {
      method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'flush_yellow_digest' })
    });
    const j = await r.json();
    if (j && j.flushed_count > 0) {
      if (window.MgHaptics) window.MgHaptics.success();
      calmNotify('✅ تم تجميع ' + j.flushed_count + ' تنبيه أصفر في نشرة واحدة');
      if (j.wa_link) window.open(j.wa_link, '_blank', 'noopener');
    } else {
      calmNotify((j && j.message) || 'لا توجد تنبيهات صفراء مجمعة حالياً', 'warn');
    }
  }

  async function sealContinuityNow() {
    const r = await fetch(API_URL, {
      method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'seal_continuity_snapshot' })
    });
    const j = await r.json();
    if (j && j.success) {
      loadTabContent('continuity');
      if (window.MgHaptics) window.MgHaptics.success();
      calmNotify('🛡️ تم توثيق بصمة النزاهة والنسخ الاحتياطي بختم #' + j.seal);
    }
  }

  function init() {
    injectStyles();
    if (document.getElementById('pageDashboard') || document.getElementById('guardianMountSlot') || document.getElementById('mgMobileTopChrome')) {
      setTimeout(refreshHeartbeat, 350);
      setInterval(() => {
        if (!document.hidden && navigator.onLine) refreshHeartbeat();
      }, 90000);
    }
  }

  window.MgSovereignGuardian = {
    open: openDrawer,
    refresh: refreshHeartbeat,
    drillPillar,
    triggerPanic,
    releasePanic,
    decideFourEyes,
    saveSilencePolicy,
    flushYellowDigest,
    sealContinuityNow
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
  else init();
})();
