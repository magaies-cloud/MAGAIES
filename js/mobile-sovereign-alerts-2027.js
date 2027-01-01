/**
 * ═════════════════════════════════════════════════════════════════════════════
 * AL-SAYTARA ERP 2027 — Unified Mobile Sovereign Alert, Save/Edit & Governance Engine (v226)
 * ═════════════════════════════════════════════════════════════════════════════
 * Exact 1:1 Desktop (Laptop) Notification & Validation Parity adapted natively for Mobile:
 *  1. Top-Layer Floating Typed Toasts (z-index: 2147483647 on document.body — NEVER hidden behind modals)
 *     - 5 Severity Tones: success (emerald), error (crimson), warning (amber), info (sky), offline (violet)
 *     - Rapid duplicate-toast suppression (1.4s anti-repeat) + max 2 pills + swipe-up/tap dismiss
 *     - Desktop Auto-Escalation: duplicate transfer / <7-digit ref / credit limit / closed period / overdraft
 *       automatically escalate into a centered high-contrast Governance Alert Modal!
 *  2. Centered Royal Save / Edit / Action Success Card (Desktop #success-modal-overlay & showProfessionalSuccess parity)
 *     - Distinct visual identity for Save New (🎉 تم الحفظ بنجاح), Edit Existing (📝 تم التعديل بنجاح),
 *       and Offline Queue (⚡ تم الحفظ أوفلاين بنجاح)
 *     - Shows Doc #, Partner/Account, Net Total + Currency, From -> To flow, WA Welcome/Dispatch badge,
 *       and compact action buttons (Print/PDF, WhatsApp, New, Continue)
 *  3. Centered Sovereign Warning / Duplicate / Governance Block Modal (Desktop #glass-alert-modal parity)
 *     - Monospace value pill, itemized details/linked docs, and smart field focus + crimson highlight pulse
 *  4. Touch-Friendly Promise Confirm, Prompt & 2-State Protected-Delete Modals (ZERO raw browser alert/confirm)
 *  5. Unified Pre-Save Guards: 7-digit Transfer Ref & Last-7-Digit Local+Server Duplicate Check, Zero-Guard (>=10M),
 *     and Strict Server Governance Rejection Separator (NEVER swallows server rejection as green offline success!).
 */
(function (window, document) {
  'use strict';
  if (window.MgMobileAlerts && window.MgMobileAlerts.__v === 226) return;

  const STYLE_ID = 'mg-sovereign-mobile-alerts-css-v226';
  const TOAST_HOST_ID = 'mg-sovereign-toast-host';
  const MODAL_HOST_ID = 'mg-sovereign-modal-host';
  const LAST_TOAST_MAP = new Map();
  let _audioCtx = null;

  function escHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (m) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
    });
  }

  function normDigits(s) {
    return String(s == null ? '' : s)
      .replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); })
      .replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); });
  }

  function isLightTheme() {
    try {
      const root = document.documentElement;
      if (root.getAttribute('data-theme-mode') === 'light' || root.getAttribute('data-mode') === 'light') return true;
      if (root.classList.contains('light-theme')) return true;
      const t = root.getAttribute('data-theme') || localStorage.getItem('magaiees_mobile_theme') || '';
      return ['warm-alabaster', 'pure-platinum', 'pearl-platinum', 'royal-rose', 'sky-oasis', 'emerald-pearl'].indexOf(t) !== -1;
    } catch (_) {
      return false;
    }
  }

  function vibrate(pattern) {
    try {
      if (localStorage.getItem('magaies_alert_haptic') === 'false') return;
      if (navigator && typeof navigator.vibrate === 'function') navigator.vibrate(pattern);
    } catch (_) {}
  }

  function playChime(type) {
    try {
      if (localStorage.getItem('magaies_alert_sound') === 'false' || localStorage.getItem('magaiees_mute_toasts') === 'true') return;
      const AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) return;
      if (!_audioCtx) _audioCtx = new AC();
      if (_audioCtx.state === 'suspended') _audioCtx.resume().catch(function () {});
      const now = _audioCtx.currentTime;
      const osc = _audioCtx.createOscillator();
      const gain = _audioCtx.createGain();
      osc.connect(gain);
      gain.connect(_audioCtx.destination);
      if (type === 'success' || type === 'edit') {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(587.33, now);
        osc.frequency.setValueAtTime(880, now + 0.085);
        gain.gain.setValueAtTime(0.055, now);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.24);
        osc.start(now);
        osc.stop(now + 0.25);
      } else if (type === 'error' || type === 'danger') {
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(280, now);
        osc.frequency.setValueAtTime(195, now + 0.11);
        gain.gain.setValueAtTime(0.075, now);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.30);
        osc.start(now);
        osc.stop(now + 0.31);
      } else if (type === 'warning') {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(440, now);
        osc.frequency.setValueAtTime(370, now + 0.09);
        gain.gain.setValueAtTime(0.06, now);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.24);
        osc.start(now);
        osc.stop(now + 0.25);
      } else {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(620, now);
        gain.gain.setValueAtTime(0.04, now);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.14);
        osc.start(now);
        osc.stop(now + 0.15);
      }
    } catch (_) {}
  }

  function inferType(msg, explicitType) {
    if (explicitType) {
      const e = String(explicitType).toLowerCase();
      if (e === 'ok' || e === 'success') return 'success';
      if (e === 'err' || e === 'error' || e === 'danger' || e === 'duplicate') return 'error';
      if (e === 'warn' || e === 'warning') return 'warning';
      if (e === 'offline') return 'offline';
      if (e === 'edit' || e === 'update') return 'edit';
      if (e === 'info') return 'info';
    }
    const s = String(msg || '');
    if (/🚫|⛔|❌|🚨|مكرر ومرفوض|تحويلة مكررة|حظر ائتماني|ممنوع الحذف|فترة مالية مغلقة|حارس السيولة|الأتمتة الذرية|فشل|خطأ|لا يمكن حذف|لا يمكن إجراء|غير متوازن|مرفوض/.test(s)) {
      return 'error';
    }
    if (/⚡|أوفلاين|انقطاع|شبكة النت|طابور المزامنة/.test(s)) {
      return 'offline';
    }
    if (/⚠️|تحذير|تنبيه|يرجى|الرجاء|أدخل|مكرر|مسجل مسبقاً|موجود مسبقاً|مسبقاً|قصير|أقل من|تجاوز|مفقود|غير مكتمل/.test(s)) {
      return 'warning';
    }
    if (/📝|تم التعديل|تم التحديث/.test(s)) {
      return 'edit';
    }
    if (/✅|✓|🎉|✨|تم الحفظ|تم حفظ|تم الاعتماد|تم اعتماد|تم الترحيل|تم ترحيل|تم تنفيذ|تم تقسيم|تم إضافة|تم إرفاق|تم إرسال|تمت المزامنة|بنجاح/.test(s)) {
      return 'success';
    }
    return 'info';
  }

  function shouldAutoEscalate(msg, type) {
    const s = String(msg || '');
    if (type === 'success' || type === 'edit' || type === 'offline') return false;
    return /(?:تحويلة مكررة|إشعار.*مكرر|رقم التحويلة.*مكرر|تم استخدامه من قبل|مسجل مسبقاً في النظام|أقل من [67] خانات|أقل من [67] أرقام|حظر ائتماني|فترة مالية مغلقة|حارس السيولة|الأتمتة الذرية الوقائية|لا يمكن حذف هذا|ممنوع الحذف نهائياً|تحذير أمني|مكرر ومرفوض)/.test(s);
  }

  function injectStyles() {
    if (!document || !document.head) return;
    if (document.getElementById(STYLE_ID)) return;
    const st = document.createElement('style');
    st.id = STYLE_ID;
    st.textContent = `
      #${TOAST_HOST_ID} {
        position: fixed !important;
        top: max(env(safe-area-inset-top, 10px), 10px) !important;
        left: 50% !important;
        transform: translateX(-50%) !important;
        z-index: 2147483647 !important;
        width: min(404px, calc(100vw - 16px)) !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 8px !important;
        pointer-events: none !important;
        direction: rtl !important;
        font-family: 'Cairo', 'Tajawal', system-ui, -apple-system, sans-serif !important;
      }
      .mg-sov-toast {
        pointer-events: auto !important;
        position: relative !important;
        overflow: hidden !important;
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
        padding: 11px 13px 13px 12px !important;
        border-radius: 16px !important;
        border: 2.4px solid #38bdf8 !important;
        background: #0a162d !important;
        color: #ffffff !important;
        box-shadow: 0 14px 34px rgba(0, 0, 0, 0.56), inset 0 1px 0 rgba(255, 255, 255, 0.16) !important;
        opacity: 1 !important;
        transform: translateY(0) scale(1) !important;
        transition: opacity 0.18s ease, transform 0.2s cubic-bezier(0.22, 1, 0.36, 1) !important;
        cursor: pointer !important;
        text-shadow: none !important;
      }
      .mg-sov-toast.mg-leaving {
        opacity: 0 !important;
        transform: translateY(-16px) scale(0.96) !important;
      }
      .mg-sov-toast.mg-light {
        background: #ffffff !important;
        color: #020617 !important;
        box-shadow: 0 14px 32px rgba(2, 6, 23, 0.22) !important;
      }
      .mg-sov-toast.mg-t-success { border-color: #10b981 !important; }
      .mg-sov-toast.mg-t-edit    { border-color: #38bdf8 !important; }
      .mg-sov-toast.mg-t-error   { border-color: #f43f5e !important; }
      .mg-sov-toast.mg-t-warning { border-color: #f59e0b !important; }
      .mg-sov-toast.mg-t-offline { border-color: #a855f7 !important; }
      .mg-sov-toast.mg-t-info    { border-color: #38bdf8 !important; }
      .mg-sov-toast-orb {
        width: 34px !important;
        height: 34px !important;
        min-width: 34px !important;
        border-radius: 11px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 17px !important;
        font-weight: 900 !important;
        color: #ffffff !important;
        flex-shrink: 0 !important;
      }
      .mg-t-success .mg-sov-toast-orb { background: linear-gradient(135deg, #059669, #10b981) !important; }
      .mg-t-edit    .mg-sov-toast-orb { background: linear-gradient(135deg, #0284c7, #2563eb) !important; }
      .mg-t-error   .mg-sov-toast-orb { background: linear-gradient(135deg, #be123c, #ef4444) !important; }
      .mg-t-warning .mg-sov-toast-orb { background: linear-gradient(135deg, #b45309, #f59e0b) !important; }
      .mg-t-offline .mg-sov-toast-orb { background: linear-gradient(135deg, #6d28d9, #a855f7) !important; }
      .mg-t-info    .mg-sov-toast-orb { background: linear-gradient(135deg, #0369a1, #38bdf8) !important; }
      .mg-sov-toast-body {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 2px !important;
      }
      .mg-sov-toast-title {
        font-size: 11.5px !important;
        font-weight: 900 !important;
        letter-spacing: 0 !important;
        line-height: 1.25 !important;
      }
      .mg-t-success .mg-sov-toast-title { color: #34d399 !important; }
      .mg-t-edit    .mg-sov-toast-title { color: #7dd3fc !important; }
      .mg-t-error   .mg-sov-toast-title { color: #fda4af !important; }
      .mg-t-warning .mg-sov-toast-title { color: #fcd34d !important; }
      .mg-t-offline .mg-sov-toast-title { color: #d8b4fe !important; }
      .mg-t-info    .mg-sov-toast-title { color: #7dd3fc !important; }
      .mg-light.mg-t-success .mg-sov-toast-title { color: #047857 !important; }
      .mg-light.mg-t-edit    .mg-sov-toast-title { color: #0369a1 !important; }
      .mg-light.mg-t-error   .mg-sov-toast-title { color: #be123c !important; }
      .mg-light.mg-t-warning .mg-sov-toast-title { color: #b45309 !important; }
      .mg-light.mg-t-offline .mg-sov-toast-title { color: #6d28d9 !important; }
      .mg-light.mg-t-info    .mg-sov-toast-title { color: #0369a1 !important; }
      .mg-sov-toast-msg {
        font-size: 12.8px !important;
        font-weight: 800 !important;
        line-height: 1.48 !important;
        word-break: break-word !important;
        color: inherit !important;
      }
      .mg-sov-toast-close {
        width: 26px !important;
        height: 26px !important;
        min-width: 26px !important;
        border-radius: 9px !important;
        border: 1.5px solid rgba(148, 163, 184, 0.35) !important;
        background: rgba(148, 163, 184, 0.14) !important;
        color: inherit !important;
        font-size: 13px !important;
        font-weight: 900 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        padding: 0 !important;
      }
      .mg-sov-toast-bar {
        position: absolute !important;
        bottom: 0 !important;
        right: 0 !important;
        height: 3.5px !important;
        width: 100% !important;
        transform-origin: right center !important;
        transition: transform linear !important;
      }
      .mg-t-success .mg-sov-toast-bar { background: #10b981 !important; }
      .mg-t-edit    .mg-sov-toast-bar { background: #38bdf8 !important; }
      .mg-t-error   .mg-sov-toast-bar { background: #f43f5e !important; }
      .mg-t-warning .mg-sov-toast-bar { background: #f59e0b !important; }
      .mg-t-offline .mg-sov-toast-bar { background: #a855f7 !important; }
      .mg-t-info    .mg-sov-toast-bar { background: #38bdf8 !important; }

      /* ═══ Centered Sovereign Modal Overlay (Success / Duplicate / Warning / Confirm / Prompt) ═══ */
      .mg-sov-modal-backdrop {
        position: fixed !important;
        inset: 0 !important;
        z-index: 2147483647 !important;
        background: rgba(2, 6, 23, 0.78) !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 16px !important;
        direction: rtl !important;
        font-family: 'Cairo', 'Tajawal', system-ui, -apple-system, sans-serif !important;
        opacity: 1 !important;
        transition: opacity 0.16s ease !important;
      }
      .mg-sov-modal-card {
        width: min(392px, 94vw) !important;
        max-height: 88dvh !important;
        overflow-y: auto !important;
        border-radius: 22px !important;
        border: 2.8px solid #38bdf8 !important;
        background: linear-gradient(180deg, #0b1730 0%, #060e20 100%) !important;
        color: #ffffff !important;
        padding: 18px 16px 16px !important;
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.68), inset 0 1px 0 rgba(255, 255, 255, 0.18) !important;
        text-align: center !important;
        position: relative !important;
        text-shadow: none !important;
      }
      .mg-sov-modal-card.mg-light {
        background: linear-gradient(180deg, #ffffff 0%, #f1f5f9 100%) !important;
        color: #020617 !important;
        box-shadow: 0 22px 54px rgba(2, 6, 23, 0.30) !important;
      }
      .mg-sov-modal-card.mg-m-success { border-color: #10b981 !important; }
      .mg-sov-modal-card.mg-m-edit    { border-color: #38bdf8 !important; }
      .mg-sov-modal-card.mg-m-error   { border-color: #f43f5e !important; }
      .mg-sov-modal-card.mg-m-warning { border-color: #f59e0b !important; }
      .mg-sov-modal-card.mg-m-offline { border-color: #a855f7 !important; }

      .mg-sov-modal-orb {
        width: 58px !important;
        height: 58px !important;
        margin: 0 auto 10px !important;
        border-radius: 18px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 28px !important;
        font-weight: 900 !important;
        color: #ffffff !important;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.32) !important;
      }
      .mg-m-success .mg-sov-modal-orb { background: linear-gradient(135deg, #047857, #10b981) !important; }
      .mg-m-edit    .mg-sov-modal-orb { background: linear-gradient(135deg, #0284c7, #2563eb) !important; }
      .mg-m-error   .mg-sov-modal-orb { background: linear-gradient(135deg, #be123c, #ef4444) !important; }
      .mg-m-warning .mg-sov-modal-orb { background: linear-gradient(135deg, #b45309, #f59e0b) !important; }
      .mg-m-offline .mg-sov-modal-orb { background: linear-gradient(135deg, #6d28d9, #a855f7) !important; }

      .mg-sov-modal-title {
        font-size: 16.5px !important;
        font-weight: 900 !important;
        line-height: 1.35 !important;
        margin: 0 0 4px !important;
      }
      .mg-sov-modal-sub {
        font-size: 12px !important;
        font-weight: 800 !important;
        opacity: 0.82 !important;
        margin: 0 0 10px !important;
      }
      .mg-sov-modal-msg {
        font-size: 13.5px !important;
        font-weight: 800 !important;
        line-height: 1.6 !important;
        margin: 0 0 12px !important;
        white-space: pre-line !important;
        word-break: break-word !important;
      }
      .mg-sov-val-pill {
        display: inline-block !important;
        padding: 5px 14px !important;
        margin: 0 auto 10px !important;
        border-radius: 12px !important;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace !important;
        font-size: 14px !important;
        font-weight: 900 !important;
        letter-spacing: 0.4px !important;
        background: rgba(250, 204, 21, 0.16) !important;
        border: 2px solid #facc15 !important;
        color: #fef08a !important;
      }
      .mg-light .mg-sov-val-pill {
        background: #fef9c3 !important;
        border-color: #ca8a04 !important;
        color: #713f12 !important;
      }
      .mg-m-error .mg-sov-val-pill {
        background: rgba(244, 63, 94, 0.18) !important;
        border-color: #fb7185 !important;
        color: #ffe4e6 !important;
      }
      .mg-light.mg-m-error .mg-sov-val-pill {
        background: #ffe4e6 !important;
        border-color: #e11d48 !important;
        color: #881337 !important;
      }
      .mg-sov-summary-box {
        background: rgba(15, 23, 42, 0.58) !important;
        border: 1.8px solid rgba(148, 163, 184, 0.34) !important;
        border-radius: 14px !important;
        padding: 10px 12px !important;
        margin-bottom: 13px !important;
        text-align: right !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 6px !important;
      }
      .mg-light .mg-sov-summary-box {
        background: #f8fafc !important;
        border-color: #cbd5e1 !important;
      }
      .mg-sov-summary-row {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 8px !important;
        font-size: 12.5px !important;
        font-weight: 800 !important;
      }
      .mg-sov-summary-lbl { opacity: 0.78 !important; font-weight: 700 !important; }
      .mg-sov-summary-val { font-weight: 900 !important; }
      .mg-sov-badge-pill {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px !important;
        padding: 5px 11px !important;
        border-radius: 10px !important;
        font-size: 11.5px !important;
        font-weight: 900 !important;
        margin-bottom: 11px !important;
        background: rgba(16, 185, 129, 0.16) !important;
        border: 1.5px solid #10b981 !important;
        color: #6ee7b7 !important;
      }
      .mg-light .mg-sov-badge-pill {
        background: #d1fae5 !important;
        border-color: #059669 !important;
        color: #065f46 !important;
      }
      .mg-sov-usage-list {
        max-height: 150px !important;
        overflow-y: auto !important;
        text-align: right !important;
        margin: 8px 0 12px !important;
        padding: 8px 10px !important;
        border-radius: 12px !important;
        background: rgba(190, 18, 60, 0.14) !important;
        border: 1.5px solid rgba(244, 63, 94, 0.5) !important;
        font-size: 12px !important;
        font-weight: 800 !important;
        line-height: 1.65 !important;
      }
      .mg-light .mg-sov-usage-list {
        background: #fff1f2 !important;
        color: #881337 !important;
      }
      .mg-sov-prompt-input {
        width: 100% !important;
        box-sizing: border-box !important;
        padding: 11px 12px !important;
        margin: 4px 0 14px !important;
        border-radius: 12px !important;
        border: 2.5px solid #38bdf8 !important;
        background: #0f2140 !important;
        color: #ffffff !important;
        font-size: 15px !important;
        font-weight: 900 !important;
        text-align: center !important;
        outline: none !important;
      }
      .mg-light .mg-sov-prompt-input {
        background: #ffffff !important;
        color: #020617 !important;
        border-color: #0284c7 !important;
      }
      .mg-sov-actions {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 8px !important;
      }
      .mg-sov-actions.mg-single {
        grid-template-columns: 1fr !important;
      }
      .mg-sov-btn {
        min-height: 42px !important;
        padding: 9px 10px !important;
        border-radius: 13px !important;
        border: 2.2px solid transparent !important;
        border-bottom-width: 4px !important;
        font-family: inherit !important;
        font-size: 13px !important;
        font-weight: 900 !important;
        cursor: pointer !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px !important;
        color: #ffffff !important;
      }
      .mg-sov-btn-full { grid-column: 1 / -1 !important; }
      .mg-sov-btn-emerald { background: linear-gradient(180deg, #10b981, #047857) !important; border-color: #6ee7b7 !important; border-bottom-color: #064e3b !important; }
      .mg-sov-btn-sky     { background: linear-gradient(180deg, #0ea5e9, #0369a1) !important; border-color: #7dd3fc !important; border-bottom-color: #0c4a6e !important; }
      .mg-sov-btn-danger  { background: linear-gradient(180deg, #f43f5e, #be123c) !important; border-color: #fda4af !important; border-bottom-color: #881337 !important; }
      .mg-sov-btn-amber   { background: linear-gradient(180deg, #f59e0b, #b45309) !important; border-color: #fde68a !important; border-bottom-color: #78350f !important; color: #090702 !important; }
      .mg-sov-btn-ghost   { background: rgba(148, 163, 184, 0.18) !important; border-color: rgba(148, 163, 184, 0.55) !important; border-bottom-color: rgba(100, 116, 139, 0.75) !important; color: inherit !important; }
      .mg-sov-field-err-ring {
        outline: 3px solid #f43f5e !important;
        box-shadow: 0 0 0 4px rgba(244, 63, 94, 0.34) !important;
      }
    `;
    document.head.appendChild(st);
  }

  function getToastHost() {
    injectStyles();
    let host = document.getElementById(TOAST_HOST_ID);
    if (!host) {
      host = document.createElement('div');
      host.id = TOAST_HOST_ID;
      host.setAttribute('aria-live', 'polite');
      (document.body || document.documentElement).appendChild(host);
    }
    return host;
  }

  function highlightField(el) {
    if (!el || typeof el.focus !== 'function') return;
    try {
      el.classList.add('mg-sov-field-err-ring');
      try { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (_) {}
      setTimeout(function () {
        try { el.focus(); if (typeof el.select === 'function') el.select(); } catch (_) {}
      }, 90);
      setTimeout(function () {
        try { el.classList.remove('mg-sov-field-err-ring'); } catch (_) {}
      }, 4200);
    } catch (_) {}
  }

  function removeModalBackdrop(el) {
    if (!el) return;
    try {
      el.style.opacity = '0';
      setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 150);
    } catch (_) {
      try { if (el.parentNode) el.parentNode.removeChild(el); } catch (__) {}
    }
  }

  function closeExistingModal(id) {
    const prev = document.getElementById(id || MODAL_HOST_ID);
    if (prev && prev.parentNode) prev.parentNode.removeChild(prev);
  }

  function defaultTitleFor(type) {
    if (type === 'success') return 'تم بنجاح';
    if (type === 'edit') return 'تم التعديل بنجاح';
    if (type === 'error') return 'تنبيه هام';
    if (type === 'warning') return 'تحذير رقابي';
    if (type === 'offline') return 'حفظ أوفلاين آمن';
    return 'إشعار النظام';
  }

  function defaultOrbFor(type) {
    if (type === 'success') return '✓';
    if (type === 'edit') return '✎';
    if (type === 'error') return '⛔';
    if (type === 'warning') return '⚠️';
    if (type === 'offline') return '⚡';
    return 'ℹ';
  }

  // ── 1. TOP-LAYER FLOATING TYPED TOAST ────────────────────────────────────
  function toast(msg, type, opts) {
    const text = String(msg == null ? '' : msg).trim();
    if (!text) return;
    const o = (opts && typeof opts === 'object') ? opts : (typeof opts === 'number' ? { duration: opts } : {});
    const resolvedType = inferType(text, type);

    // Desktop Parity: auto-escalate critical duplicate / short-ref / governance rejections into centered blocking modal
    if (!o.noEscalate && shouldAutoEscalate(text, resolvedType)) {
      const isDup = /مكرر|مسجل مسبقاً|موجود مسبقاً|تم استخدامه من قبل/.test(text);
      warningModal({
        title: o.title || (isDup ? '⛔ تنبيه: إشعار أو رقم مكرر مسبقاً' : '🛡️ تنبيه رقابي هام'),
        message: text,
        value: o.value || '',
        tone: resolvedType === 'warning' ? 'warning' : 'error',
        targetEl: o.targetEl || null,
        btnText: o.targetEl ? '✏️ مراجعة وتعديل' : 'حسناً — فهمت'
      });
      return;
    }

    // Anti-Repeat Deduplication (prevents stacked duplicate notifications within 1.4s)
    const now = Date.now();
    const dedupKey = resolvedType + '|' + text;
    const prev = LAST_TOAST_MAP.get(dedupKey);
    if (prev && (now - prev.ts) < 1400 && prev.el && prev.el.parentNode) {
      prev.ts = now;
      clearTimeout(prev.timer);
      const durRefresh = o.duration || (resolvedType === 'error' ? 4800 : 3400);
      prev.timer = setTimeout(function () { dismissToast(prev.el, dedupKey); }, durRefresh);
      return prev.el;
    }

    const host = getToastHost();
    while (host.children.length >= 2) {
      host.removeChild(host.firstChild);
    }

    const light = isLightTheme();
    const el = document.createElement('div');
    el.className = 'mg-sov-toast mg-t-' + resolvedType + (light ? ' mg-light' : '');
    el.setAttribute('role', 'status');

    const title = o.title || defaultTitleFor(resolvedType);
    const orb = o.icon || defaultOrbFor(resolvedType);
    const duration = Math.max(1800, Number(o.duration || (resolvedType === 'error' ? 5000 : (resolvedType === 'warning' ? 4200 : 3300))));

    el.innerHTML =
      '<div class="mg-sov-toast-orb">' + escHtml(orb) + '</div>' +
      '<div class="mg-sov-toast-body">' +
        '<div class="mg-sov-toast-title">' + escHtml(title) + '</div>' +
        '<div class="mg-sov-toast-msg">' + escHtml(text) + '</div>' +
      '</div>' +
      '<button type="button" class="mg-sov-toast-close" aria-label="إغلاق">✕</button>' +
      '<div class="mg-sov-toast-bar"></div>';

    host.appendChild(el);

    const bar = el.querySelector('.mg-sov-toast-bar');
    if (bar) {
      bar.style.transitionDuration = duration + 'ms';
      requestAnimationFrame(function () {
        requestAnimationFrame(function () {
          bar.style.transform = 'scaleX(0)';
        });
      });
    }

    let touchStartY = 0;
    el.addEventListener('touchstart', function (ev) {
      if (ev.touches && ev.touches[0]) touchStartY = ev.touches[0].clientY;
    }, { passive: true });
    el.addEventListener('touchend', function (ev) {
      if (ev.changedTouches && ev.changedTouches[0] && (touchStartY - ev.changedTouches[0].clientY) > 22) {
        dismissToast(el, dedupKey);
      }
    }, { passive: true });
    el.addEventListener('click', function () { dismissToast(el, dedupKey); });

    const timer = setTimeout(function () { dismissToast(el, dedupKey); }, duration);
    LAST_TOAST_MAP.set(dedupKey, { ts: now, el: el, timer: timer });

    if (!o.silent) {
      playChime(resolvedType);
      vibrate(resolvedType === 'error' ? [45, 35, 45] : (resolvedType === 'warning' ? [30, 25] : 18));
    }
    return el;
  }

  function dismissToast(el, dedupKey) {
    if (!el || el.__dismissed) return;
    el.__dismissed = true;
    const entry = LAST_TOAST_MAP.get(dedupKey);
    if (entry && entry.el === el) {
      clearTimeout(entry.timer);
      LAST_TOAST_MAP.delete(dedupKey);
    }
    el.classList.add('mg-leaving');
    setTimeout(function () {
      if (el.parentNode) el.parentNode.removeChild(el);
    }, 180);
  }

  // ── 2. CENTERED ROYAL SAVE / EDIT / ACTION SUCCESS CARD ──────────────────
  function successCard(opts) {
    const o = opts || {};
    injectStyles();
    closeExistingModal(MODAL_HOST_ID);

    const mode = o.offline ? 'offline' : (o.mode === 'edit' ? 'edit' : 'success');
    const light = isLightTheme();
    const title = o.title || (mode === 'offline' ? '⚡ تم الحفظ أوفلاين بنجاح' : (mode === 'edit' ? '📝 تم التعديل بنجاح' : '🎉 تم الحفظ بنجاح'));
    const subtitle = o.subtitle || '';
    const orb = mode === 'offline' ? '⚡' : (mode === 'edit' ? '📝' : '✓');

    const rows = [];
    if (o.partnerLabel || o.partner) {
      rows.push({ lbl: o.partnerLabel || 'الحساب / الطرف', val: o.partner || '' });
    }
    if (o.fromName && o.toName) {
      rows.push({ lbl: 'من حساب', val: o.fromName });
      rows.push({ lbl: 'إلى حساب', val: o.toName });
    }
    if (o.warehouse) rows.push({ lbl: 'المستودع', val: o.warehouse });
    if (o.itemsCount) rows.push({ lbl: 'عدد الأصناف', val: String(o.itemsCount) });
    if (o.amountText) rows.push({ lbl: o.amountLabel || 'الصافي', val: o.amountText });
    if (Array.isArray(o.rows)) {
      o.rows.forEach(function (r) { if (r && r.lbl) rows.push(r); });
    }

    const summaryHtml = rows.length ? (
      '<div class="mg-sov-summary-box">' +
        rows.map(function (r) {
          return '<div class="mg-sov-summary-row"><span class="mg-sov-summary-lbl">' + escHtml(r.lbl) + '</span><span class="mg-sov-summary-val">' + escHtml(r.val) + '</span></div>';
        }).join('') +
      '</div>'
    ) : '';

    const backdrop = document.createElement('div');
    backdrop.id = MODAL_HOST_ID;
    backdrop.className = 'mg-sov-modal-backdrop';

    const card = document.createElement('div');
    card.className = 'mg-sov-modal-card mg-m-' + mode + (light ? ' mg-light' : '');

    let html =
      '<div class="mg-sov-modal-orb">' + escHtml(orb) + '</div>' +
      '<h3 class="mg-sov-modal-title">' + escHtml(title) + '</h3>' +
      (subtitle ? '<div class="mg-sov-modal-sub">' + escHtml(subtitle) + '</div>' : '') +
      (o.docNo ? '<div class="mg-sov-val-pill">#' + escHtml(o.docNo) + '</div>' : '') +
      (o.badgeText ? '<div class="mg-sov-badge-pill">' + escHtml(o.badgeText) + '</div>' : '') +
      (o.message ? '<div class="mg-sov-modal-msg">' + escHtml(o.message) + '</div>' : '') +
      summaryHtml +
      '<div class="mg-sov-actions' + ((!o.onPrint && !o.onShare && !o.onNew) ? ' mg-single' : '') + '">';

    if (typeof o.onPrint === 'function') {
      html += '<button type="button" data-act="print" class="mg-sov-btn mg-sov-btn-sky">🖨️ طباعة / PDF</button>';
    }
    if (typeof o.onShare === 'function') {
      html += '<button type="button" data-act="share" class="mg-sov-btn mg-sov-btn-emerald">📲 مشاركة واتساب</button>';
    }
    if (typeof o.onNew === 'function') {
      html += '<button type="button" data-act="new" class="mg-sov-btn mg-sov-btn-amber">' + escHtml(o.newLabel || '✨ جديد') + '</button>';
    }
    const closeBtnClass = (o.onPrint || o.onShare || o.onNew) ? 'mg-sov-btn mg-sov-btn-ghost' : 'mg-sov-btn mg-sov-btn-emerald mg-sov-btn-full';
    html += '<button type="button" data-act="close" class="' + closeBtnClass + '">' + escHtml(o.closeLabel || '✓ متابعة') + '</button>';
    html += '</div>';

    card.innerHTML = html;
    backdrop.appendChild(card);
    (document.body || document.documentElement).appendChild(backdrop);

    playChime(mode);
    vibrate([18, 28, 22]);

    let autoTimer = null;
    const autoMs = o.autoCloseMs === 0 ? 0 : (Number(o.autoCloseMs) || 4600);
    const closeNow = function () {
      clearTimeout(autoTimer);
      removeModalBackdrop(backdrop);
      if (typeof o.onClose === 'function') { try { o.onClose(); } catch (_) {} }
    };

    if (autoMs > 0) {
      autoTimer = setTimeout(closeNow, autoMs);
      card.addEventListener('pointerdown', function () { clearTimeout(autoTimer); }, { once: true });
    }

    backdrop.addEventListener('click', function (ev) {
      if (ev.target === backdrop) closeNow();
    });

    card.querySelectorAll('button[data-act]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const act = btn.getAttribute('data-act');
        clearTimeout(autoTimer);
        removeModalBackdrop(backdrop);
        if (act === 'print' && typeof o.onPrint === 'function') o.onPrint();
        else if (act === 'share' && typeof o.onShare === 'function') o.onShare();
        else if (act === 'new' && typeof o.onNew === 'function') o.onNew();
        else if (typeof o.onClose === 'function') o.onClose();
      });
    });

    return backdrop;
  }

  // ── 3. CENTERED WARNING / DUPLICATE / GOVERNANCE BLOCK MODAL ─────────────
  function warningModal(opts) {
    const o = (typeof opts === 'string') ? { message: opts } : (opts || {});
    injectStyles();
    closeExistingModal(MODAL_HOST_ID);

    const tone = o.tone === 'warning' ? 'warning' : (o.tone === 'info' ? 'edit' : 'error');
    const light = isLightTheme();
    const orb = o.icon || (tone === 'warning' ? '⚠️' : '⛔');
    const title = o.title || (tone === 'warning' ? '⚠️ تنبيه رقابي هام' : '⛔ عملية مرفوضة / مكررة');

    const detailsHtml = (Array.isArray(o.details) && o.details.length) ? (
      '<div class="mg-sov-usage-list">' +
        o.details.map(function (line) { return '<div>• ' + escHtml(line) + '</div>'; }).join('') +
      '</div>'
    ) : '';

    return new Promise(function (resolve) {
      const backdrop = document.createElement('div');
      backdrop.id = MODAL_HOST_ID;
      backdrop.className = 'mg-sov-modal-backdrop';

      const card = document.createElement('div');
      card.className = 'mg-sov-modal-card mg-m-' + tone + (light ? ' mg-light' : '');

      const primaryCls = tone === 'warning' ? 'mg-sov-btn-amber' : 'mg-sov-btn-danger';
      const primaryTxt = o.btnText || (o.targetEl ? '✏️ مراجعة وتعديل' : 'حسناً — فهمت');

      card.innerHTML =
        '<div class="mg-sov-modal-orb">' + escHtml(orb) + '</div>' +
        '<h3 class="mg-sov-modal-title">' + escHtml(title) + '</h3>' +
        (o.subtitle ? '<div class="mg-sov-modal-sub">' + escHtml(o.subtitle) + '</div>' : '') +
        (o.value ? '<div class="mg-sov-val-pill">' + escHtml(o.value) + '</div>' : '') +
        '<div class="mg-sov-modal-msg">' + escHtml(o.message || '') + '</div>' +
        detailsHtml +
        '<div class="mg-sov-actions mg-single">' +
          '<button type="button" data-ok="1" class="mg-sov-btn ' + primaryCls + ' mg-sov-btn-full">' + escHtml(primaryTxt) + '</button>' +
        '</div>';

      backdrop.appendChild(card);
      (document.body || document.documentElement).appendChild(backdrop);

      playChime(tone);
      vibrate(tone === 'error' ? [55, 45, 55] : [35, 30]);

      const done = function () {
        removeModalBackdrop(backdrop);
        if (o.targetEl) highlightField(o.targetEl);
        resolve(true);
      };

      card.querySelector('[data-ok]').addEventListener('click', done);
      backdrop.addEventListener('click', function (ev) { if (ev.target === backdrop) done(); });
    });
  }

  function duplicateModal(opts) {
    const o = opts || {};
    return warningModal({
      tone: o.soft ? 'warning' : 'error',
      icon: o.soft ? '⚠️' : '⛔',
      title: o.title || (o.soft ? '⚠️ تنبيه: الإشعار / العملية محفوظة مسبقاً' : '⛔ تنبيه: إشعار أو رقم مكرر مسبقاً'),
      subtitle: o.subtitle || 'حماية ذرية ضد التكرار والازدواج المالي',
      value: o.value || o.ref || o.docNo || '',
      message: o.message || 'تم تسجيل هذا الإشعار أو الرقم مسبقاً في النظام ولا يمكن تكرار قيده.',
      details: o.details || [],
      targetEl: o.targetEl || null,
      btnText: o.btnText || (o.targetEl ? '✏️ تعديل الرقم' : 'حسناً — إغلاق')
    });
  }

  // ── 4. TOUCH-FRIENDLY CONFIRM & PROMPT MODALS ────────────────────────────
  function confirmModal(opts) {
    const o = (typeof opts === 'string') ? { message: opts } : (opts || {});
    injectStyles();
    closeExistingModal(MODAL_HOST_ID);

    const tone = o.tone === 'danger' ? 'error' : (o.tone === 'primary' ? 'edit' : 'warning');
    const light = isLightTheme();
    const orb = o.icon || (tone === 'error' ? '🗑️' : (tone === 'edit' ? '🛡️' : '⚠️'));
    const title = o.title || (tone === 'error' ? '🚨 تأكيد الحذف النهائي' : 'تأكيد الإجراء');

    const detailsHtml = (Array.isArray(o.details) && o.details.length) ? (
      '<div class="mg-sov-summary-box">' +
        o.details.map(function (d) { return '<div style="font-size:12px;font-weight:800">' + escHtml(d) + '</div>'; }).join('') +
      '</div>'
    ) : '';

    return new Promise(function (resolve) {
      const backdrop = document.createElement('div');
      backdrop.id = MODAL_HOST_ID;
      backdrop.className = 'mg-sov-modal-backdrop';

      const card = document.createElement('div');
      card.className = 'mg-sov-modal-card mg-m-' + tone + (light ? ' mg-light' : '');

      const okCls = tone === 'error' ? 'mg-sov-btn-danger' : (tone === 'edit' ? 'mg-sov-btn-emerald' : 'mg-sov-btn-amber');

      card.innerHTML =
        '<div class="mg-sov-modal-orb">' + escHtml(orb) + '</div>' +
        '<h3 class="mg-sov-modal-title">' + escHtml(title) + '</h3>' +
        (o.subtitle ? '<div class="mg-sov-modal-sub">' + escHtml(o.subtitle) + '</div>' : '') +
        (o.value ? '<div class="mg-sov-val-pill">' + escHtml(o.value) + '</div>' : '') +
        '<div class="mg-sov-modal-msg">' + escHtml(o.message || '') + '</div>' +
        detailsHtml +
        '<div class="mg-sov-actions">' +
          '<button type="button" data-res="1" class="mg-sov-btn ' + okCls + '">' + escHtml(o.confirmText || '✅ نعم، متابعة') + '</button>' +
          '<button type="button" data-res="0" class="mg-sov-btn mg-sov-btn-ghost">' + escHtml(o.cancelText || '✕ إلغاء') + '</button>' +
        '</div>';

      backdrop.appendChild(card);
      (document.body || document.documentElement).appendChild(backdrop);

      playChime(tone === 'error' ? 'warning' : 'info');
      vibrate(25);

      const finish = function (val) {
        removeModalBackdrop(backdrop);
        resolve(Boolean(val));
      };

      card.querySelector('[data-res="1"]').addEventListener('click', function () { finish(true); });
      card.querySelector('[data-res="0"]').addEventListener('click', function () { finish(false); });
      backdrop.addEventListener('click', function (ev) { if (ev.target === backdrop) finish(false); });
    });
  }

  function promptModal(opts) {
    const o = (typeof opts === 'string') ? { message: opts } : (opts || {});
    injectStyles();
    closeExistingModal(MODAL_HOST_ID);

    const light = isLightTheme();
    return new Promise(function (resolve) {
      const backdrop = document.createElement('div');
      backdrop.id = MODAL_HOST_ID;
      backdrop.className = 'mg-sov-modal-backdrop';

      const card = document.createElement('div');
      card.className = 'mg-sov-modal-card mg-m-edit' + (light ? ' mg-light' : '');

      card.innerHTML =
        '<div class="mg-sov-modal-orb">' + escHtml(o.icon || '✏️') + '</div>' +
        '<h3 class="mg-sov-modal-title">' + escHtml(o.title || 'إدخال قيمة') + '</h3>' +
        (o.message ? '<div class="mg-sov-modal-msg">' + escHtml(o.message) + '</div>' : '') +
        '<input type="' + escHtml(o.inputType || 'text') + '" class="mg-sov-prompt-input" value="' + escHtml(o.defaultValue == null ? '' : o.defaultValue) + '" placeholder="' + escHtml(o.placeholder || '') + '" />' +
        '<div class="mg-sov-actions">' +
          '<button type="button" data-ok="1" class="mg-sov-btn mg-sov-btn-emerald">' + escHtml(o.confirmText || '✓ اعتماد') + '</button>' +
          '<button type="button" data-cancel="1" class="mg-sov-btn mg-sov-btn-ghost">' + escHtml(o.cancelText || '✕ إلغاء') + '</button>' +
        '</div>';

      backdrop.appendChild(card);
      (document.body || document.documentElement).appendChild(backdrop);

      const inp = card.querySelector('.mg-sov-prompt-input');
      setTimeout(function () { try { inp.focus(); inp.select(); } catch (_) {} }, 60);

      const finish = function (val) {
        removeModalBackdrop(backdrop);
        resolve(val);
      };
      card.querySelector('[data-ok]').addEventListener('click', function () { finish(inp.value); });
      card.querySelector('[data-cancel]').addEventListener('click', function () { finish(null); });
      inp.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter') finish(inp.value);
        else if (ev.key === 'Escape') finish(null);
      });
      backdrop.addEventListener('click', function (ev) { if (ev.target === backdrop) finish(null); });
    });
  }

  // ── 5. DESKTOP-PARITY VALIDATION & GOVERNANCE HELPERS ────────────────────
  function checkTransferRefLocal(rawRef, excludeVoucherNo) {
    const refStr = String(rawRef || '').trim();
    const digits = normDigits(refStr).replace(/\D/g, '');
    if (digits.length < 7) {
      return {
        ok: false,
        reason: 'short',
        title: '⚠️ تنبيه: رقم التحويلة أقل من 7 خانات',
        message: 'يجب أن يكون رقم التحويلة 7 خانات وما فوق لضمان التوثيق المحاسبي ومنع تداخل الإشعارات.'
      };
    }
    const suffix7 = digits.slice(-7);
    const excludeId = String(excludeVoucherNo || '').trim();
    const stores = ['magaies_vouchers_cache', 'magaiees_vouchers_history', 'erp_single_payments_v1', 'erp_single_receipts_v1', 'erp_multi_vouchers_v1'];
    for (let s = 0; s < stores.length; s++) {
      try {
        const raw = localStorage.getItem(stores[s]);
        if (!raw) continue;
        const arr = JSON.parse(raw);
        if (!Array.isArray(arr)) continue;
        for (let i = 0; i < arr.length; i++) {
          const rec = arr[i];
          if (!rec || rec.deleted || rec.isDeleted) continue;
          const vNo = String(rec.voucherNo || rec.id || '').trim();
          if (excludeId && vNo && vNo === excludeId) continue;
          const candidates = [rec.refNo, rec.transferNo, rec.mobileTransferNo, rec.bankRef];
          if (Array.isArray(rec.bankTransfers)) {
            rec.bankTransfers.forEach(function (bt) { if (bt && bt.refNo) candidates.push(bt.refNo); });
          }
          for (let c = 0; c < candidates.length; c++) {
            const cDigits = normDigits(candidates[c] || '').replace(/\D/g, '');
            if (cDigits.length >= 7 && cDigits.slice(-7) === suffix7) {
              return {
                ok: false,
                reason: 'duplicate',
                title: '⛔ تنبيه: إشعار التحويلة مكرر مسبقاً!',
                value: refStr,
                message: 'رقم التحويلة (' + refStr + ') تم استخدامه من قبل في السند رقم (' + (vNo || 'مسجل') + ')' + (rec.date ? (' بتاريخ ' + rec.date) : '') + ' — لا يمكن تكرار قيد نفس الإشعار.'
              };
            }
          }
        }
      } catch (_) {}
    }
    return { ok: true, digits: digits, suffix7: suffix7 };
  }

  async function checkTransferRefFull(rawRef, excludeVoucherNo) {
    const localRes = checkTransferRefLocal(rawRef, excludeVoucherNo);
    if (!localRes.ok) return localRes;
    if (navigator.onLine) {
      try {
        const res = await fetch('single-cash-payment.php?api=check_duplicate&ref=' + encodeURIComponent(String(rawRef || '').trim()) + (excludeVoucherNo ? ('&exclude=' + encodeURIComponent(excludeVoucherNo)) : ''), {
          credentials: 'same-origin',
          cache: 'no-store'
        });
        if (res.ok) {
          const j = await res.json().catch(function () { return null; });
          if (j && (j.duplicate || j.exists || j.isDuplicate)) {
            const vNo = j.voucherNo || j.voucher_no || j.docNo || '';
            const dt = j.date || '';
            const scr = j.screen || j.source || 'سجل الحركات المالية';
            return {
              ok: false,
              reason: 'duplicate',
              title: '⛔ تنبيه: إشعار التحويلة مكرر ومرفوض!',
              value: String(rawRef || '').trim(),
              message: 'رقم التحويلة (' + String(rawRef || '').trim() + ') تم استخدامه من قبل في حركة مالية' + (vNo ? (' رقم (' + vNo + ')') : '') + (dt ? (' بتاريخ ' + dt) : '') + ' في ' + scr + '.'
            };
          }
        }
      } catch (_) {}
    }
    return localRes;
  }

  function isServerRejection(out, httpStatus) {
    if (!out || typeof out !== 'object') return false;
    if (out.success === true || out.status === 'success') return false;
    if (out.governance_blocked || out.blocked || out.duplicate || out.validation_error || out.permission_denied) return true;
    if (typeof httpStatus === 'number' && httpStatus >= 400 && httpStatus < 500) return true;
    const msg = String(out.error || out.message || '').trim();
    if (msg && !/timeout|network|gateway|connection|database temporarily/i.test(msg)) return true;
    return false;
  }

  async function confirmZeroGuardIfNeeded(amount, currency) {
    const val = Math.abs(Number(amount) || 0);
    const cur = String(currency || 'SDG').toUpperCase();
    const suspicious = (cur === 'USD')
      ? (val >= 500000)
      : (val >= 10000000 || (val >= 1000000 && /000000$/.test(String(Math.round(val)))));
    if (!suspicious) return true;
    return confirmModal({
      tone: 'warning',
      icon: '🔍',
      title: '⚠️ حارس الأصفار الذكي — مراجعة المبلغ الكبير',
      value: val.toLocaleString('en-US') + ' ' + (cur === 'USD' ? '$' : 'ج.س'),
      message: 'المبلغ المدخل كبير جداً! يرجى التأكد من عدد الأصفار قبل اعتماد وحفظ العملية.',
      confirmText: '✅ المبلغ صحيح — متابعة الحفظ',
      cancelText: '✏️ مراجعة الرقم'
    });
  }

  // ── 6. GLOBAL REGISTRATION & SAFE LEGACY window.alert BRIDGE ─────────────
  const API = {
    __v: 226,
    toast: toast,
    success: function (msg, opts) { return toast(msg, 'success', opts); },
    edit: function (msg, opts) { return toast(msg, 'edit', opts); },
    error: function (msg, opts) { return toast(msg, 'error', opts); },
    warning: function (msg, opts) { return toast(msg, 'warning', opts); },
    info: function (msg, opts) { return toast(msg, 'info', opts); },
    offline: function (msg, opts) { return toast(msg, 'offline', opts); },
    successCard: successCard,
    warningModal: warningModal,
    duplicateModal: duplicateModal,
    confirm: confirmModal,
    prompt: promptModal,
    highlightField: highlightField,
    checkTransferRefLocal: checkTransferRefLocal,
    checkTransferRefFull: checkTransferRefFull,
    isServerRejection: isServerRejection,
    confirmZeroGuardIfNeeded: confirmZeroGuardIfNeeded
  };

  window.MgMobileAlerts = API;

  // Bind Desktop-compatible global aliases so ALL screens & scripts share one unified mobile engine
  window.showFloatingToast = function (msg, type, duration) {
    return API.toast(msg, type, duration ? { duration: duration } : undefined);
  };
  window.showUnifiedToast = function (msg, type, duration) {
    return API.toast(msg, type, duration ? { duration: duration } : undefined);
  };
  if (typeof window.showToast !== 'function') {
    window.showToast = window.showUnifiedToast;
  }
  window.showToastNotification = window.showUnifiedToast;
  window.showCenteredWarningModal = function (titleOrOpts, msg, opts) {
    if (titleOrOpts && typeof titleOrOpts === 'object') return API.warningModal(titleOrOpts);
    return API.warningModal(Object.assign({ title: titleOrOpts, message: msg }, opts || {}));
  };
  window.showUnifiedAlertModal = window.showCenteredWarningModal;
  window.showCenteredConfirmModal = function (titleOrOpts, msg, opts) {
    if (titleOrOpts && typeof titleOrOpts === 'object') return API.confirm(titleOrOpts);
    return API.confirm(Object.assign({ title: titleOrOpts, message: msg }, opts || {}));
  };
  window.MgCalmNotice = function (msg, tone) {
    return API.toast(msg, tone === 'err' ? 'error' : (tone === 'warn' ? 'warning' : 'success'));
  };

  // Safe native window.alert upgrade (exact parity with Desktop js/app.js L2374 & js/modern-alerts.js L756)
  // Eliminates raw browser "elsajana.com says:" popups across mobile-suite & all 24+ inner mobile-*.php screens!
  if (!window.__mgNativeAlertOrig) {
    window.__mgNativeAlertOrig = window.alert;
  }
  window.alert = function (msg) {
    try {
      const s = String(msg == null ? '' : msg).trim();
      if (!s) return;
      const t = inferType(s);
      if (shouldAutoEscalate(s, t) || s.length > 140 || s.indexOf('\n') !== -1) {
        API.warningModal({
          tone: t === 'success' ? 'info' : (t === 'warning' ? 'warning' : 'error'),
          title: t === 'error' ? '⛔ تنبيه هام من النظام' : (t === 'warning' ? '⚠️ تنبيه رقابي' : 'ℹ️ إشعار النظام'),
          message: s
        });
      } else {
        API.toast(s, t);
      }
    } catch (_) {
      if (typeof window.__mgNativeAlertOrig === 'function') window.__mgNativeAlertOrig(msg);
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', injectStyles);
  } else {
    injectStyles();
  }
})(window, document);
