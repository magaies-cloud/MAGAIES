/**
 * ═════════════════════════════════════════════════════════════════════════════
 * AL-SAYTARA ERP 2027 — Unified Mobile Sovereign Alert, Risk Firewall & Audit Bell Engine (v227)
 * ═════════════════════════════════════════════════════════════════════════════
 * Exact 1:1 Desktop (Laptop) Notification, Save/Edit & Governance Parity adapted natively for Mobile:
 *  1. Shared Canonical Dictionary (`config/sovereign-messages-ar.json` -> `window.MG_SOVEREIGN_MESSAGES`)
 *  2. Top-Layer Floating Typed Toasts (`z-index: 2147483647` on `document.body`, 13-theme Light/Dark, anti-repeat 1.4s)
 *  3. Centered Royal Save / Edit / Offline Success Cards (`MgMobileAlerts.successCard`)
 *  4. Centered Sovereign Warning / Duplicate / Governance Block Modals (`warningModal` / `duplicateModal`)
 *  5. Multi-Stage Destructive Delete Firewall (`docDeleteFirewall`: Hard Block -> Stage 1 Financial -> Stage 2 Inventory)
 *  6. Negative-Stock Manager Padlock (`negStockPadlock` w/ Manager PIN verification via `api/verify_unlock_password.php`)
 *  7. Overpayment "الرسالة الظريفة" Confirm Modal (`overpaymentConfirm`)
 *  8. 3-Layer Credit Governance (`checkCustomerCreditGovernance`: Bounced Cheques + 2 Unpaid Credit Invoices + Credit Limit)
 *  9. Executive Governance Audit Bell (`openAuditLog` — archives last 30 critical/warning/blocked/offline alerts per tenant)
 * 10. Unified 7-Digit Transfer Ref + Last-7-Digit Local/Server Duplicate Check + Zero-Guard + Server Rejection Guard.
 */
(function (window, document) {
  'use strict';
  if (window.MgMobileAlerts && window.MgMobileAlerts.__v === 227) return;

  const STYLE_ID = 'mg-sovereign-mobile-alerts-css-v227';
  const TOAST_HOST_ID = 'mg-sovereign-toast-host';
  const MODAL_HOST_ID = 'mg-sovereign-modal-host';
  const AUDIT_MAX = 30;
  const LAST_TOAST_MAP = new Map();
  let _audioCtx = null;

  // Canonical fallback dictionary (100% synced with config/sovereign-messages-ar.json)
  const CANONICAL_FALLBACK = {
    version: '2027.227',
    save: {
      generic_title: '🎉 تم الحفظ بنجاح',
      sales_title: '🎉 تم الحفظ بنجاح',
      sales_subtitle: 'فاتورة مبيعات',
      purchase_title: '🎉 تم الحفظ بنجاح',
      purchase_subtitle: 'فاتورة مشتريات',
      voucher_title: '🎉 تم الحفظ والاعتماد بنجاح',
      delivery_title: '🚚 تم اعتماد إذن الصرف والتسليم بنجاح',
      receipt_title: '📥 تم إصدار مذكرة استلام المشتريات بنجاح',
      split_sales_title: '🎉 تم حفظ وتقسيم المبيعات بنجاح',
      split_purchase_title: '🎉 تم حفظ واعتماد تقسيم المشتريات بنجاح',
      master_data_title: '🎉 تم الحفظ بنجاح',
      item_title: '🎉 تم حفظ الصنف بنجاح',
      wa_welcome_badge: '✨ تم إرسال رسالة الترحيب الملكية عبر الواتساب تلقائياً',
      offline_title: '⚡ تم الحفظ أوفلاين بنجاح',
      offline_subtitle: 'ستُرفع وتُعتمد تلقائياً فور عودة الاتصال بالإنترنت'
    },
    edit: {
      generic_title: '📝 تم التعديل بنجاح',
      sales_title: '📝 تم التعديل بنجاح',
      purchase_title: '📝 تم التعديل بنجاح',
      voucher_title: '📝 تم التعديل بنجاح',
      master_data_title: '📝 تم التعديل بنجاح',
      item_title: '📝 تم تعديل الصنف بنجاح'
    },
    delete: {
      hard_block_title: '⛔ ممنوع الحذف نهائياً',
      hard_block_msg: 'يوجد قيد مانع (عجز مخزني أو مرتجع أو شيك معالَج أو مستند مرحّل مقفل) — يجب معالجة القيد المانع أولاً قبل الحذف.',
      stage1_fin_title: '🚨 تحذير مالي صارم (المرحلة 1 من 2)',
      stage1_fin_msg: 'خطر مالي: الحذف سيمسح السندات المالية المرتبطة ويعكس القيود والأرصدة فوراً بلا تراجع! هل تؤكد المتابعة؟',
      stage1_fin_btn: '🚨 أؤكد الحذف المالي ← التالي',
      stage2_inv_title: '🚨 تحذير مخزني صارم (المرحلة 2 من 2)',
      stage2_inv_msg: 'خطر مخزني: الحذف سيلغي الاستلام/الصرف ويسحب أو يعيد البضاعة من المخزن فوراً بلا تراجع! هل تؤكد الحذف النهائي؟',
      stage2_inv_btn: '🚨 أؤكد الحذف المخزني نهائياً',
      confirm_title: '🚨 تحذير حرج: تأكيد الحذف النهائي',
      confirm_msg: 'هل أنت متأكد من حذف هذا المستند ومسح جميع بياناته؟ ⚠️ لا يمكن التراجع عن الحذف بعد التنفيذ.',
      protected_block_title: '🚫 لا يمكن حذف هذا السجل نهائياً',
      protected_block_msg: 'تم استخدام «{name}» في عدد ({count}) سند / فاتورة / حركة مسجلة بالنظام — يجب فك الارتباط أولاً.',
      protected_clean_prefix: '✅ تم التحقق: هذا السجل غير مستخدم في أي سند أو فاتورة أو حركة.',
      protected_warn_suffix: '🚨 تحذير نهائي لا يمكن الرجوع فيه: سيتم حذف «{name}» نهائياً وبشكل دائم من قاعدة البيانات ومن جميع الأجهزة.',
      success_invoice: '🗑️ تم حذف الفاتورة وإلغاء تأثيراتها المالية والمخزنية بنجاح',
      success_voucher: '🗑️ تم حذف السند المالي نهائياً وفك ارتباطه بنجاح',
      success_generic: '✅ تم الحذف نهائياً بنجاح'
    },
    duplicate: {
      transfer_ref_title: '⛔ تنبيه: إشعار التحويلة مكرر ومرفوض!',
      transfer_ref_msg: 'رقم التحويلة ({ref}) تم استخدامه من قبل في حركة مالية رقم ({docNo}) بتاريخ ({date}) — لا يمكن تكرار قيد نفس الإشعار منعاً للازدواج المالي.',
      invoice_repeat_title: '⚠️ تنبيه: الفاتورة محفوظة مسبقاً',
      invoice_repeat_msg: 'تم حفظ هذه الفاتورة مسبقاً برقم ({docNo}) بنفس البيانات — لن يتم تكرار الحفظ.',
      voucher_repeat_title: '⚠️ تنبيه: الحركة المالية محفوظة مسبقاً',
      voucher_repeat_msg: 'تم حفظ هذه الحركة المالية بالفعل برقم ({docNo}) — لن يتم تكرار الحفظ.',
      name_exists_title: '⚠️ هذا الاسم موجود مسبقاً في الدليل',
      name_exists_msg: 'الاسم «{name}» مسجل مسبقاً — يرجى اختيار اسم آخر أو تعديل السجل الحالي.',
      pin_exists_title: '⚠️ الرقم السري مسجل مسبقاً',
      pin_exists_msg: 'الرقم السري ({pin}) مسجل مسبقاً باسم: {owner} — يرجى اختيار رقم سري فريد.'
    },
    validation: {
      empty_invoice_title: '❌ لا يمكن تأكيد فاتورة فارغة',
      empty_invoice_msg: 'يرجى اختيار صنف وإدخال الكمية والسعر قبل حفظ الفاتورة.',
      qty_zero_title: '⚠️ الكمية غير صالحة',
      qty_zero_msg: 'الكمية يجب أن تكون أكبر من صفر لإتمام الحفظ.',
      total_zero_title: '⚠️ إجمالي الفاتورة يساوي صفر',
      total_zero_msg: 'يرجى إدخال السعر أو قيمة الفاتورة قبل الحفظ والاعتماد.',
      same_account_title: '⛔ خطأ في طرفي المعاملة',
      same_account_msg: 'لا يمكن إجراء تحويل بين نفس الحساب ونفسه! يرجى اختيار حسابين مختلفين.',
      short_ref_title: '⚠️ تنبيه: رقم التحويلة أقل من 7 خانات',
      short_ref_msg: 'يجب أن يكون رقم التحويلة 7 خانات وما فوق لضمان التوثيق المحاسبي ومنع تداخل الإشعارات.'
    },
    risk_guards: {
      zero_guard_title: '⚠️ حارس الأصفار الذكي — مراجعة المبلغ الكبير',
      zero_guard_msg: 'المبلغ المدخل كبير جداً! يرجى التأكد من عدد الأصفار قبل اعتماد وحفظ العملية.',
      credit_limit_title: '🚫 حظر ائتماني صارم — تجاوز السقف الائتماني!',
      credit_limit_msg: 'العميل ({partner}) سقفه الائتماني ({limit}) ورصيده الحالي ({balance})، وهذه الفاتورة تتجاوز السقف بمقدار (+{excess}).',
      unpaid_invoices_title: '❌ حظر ائتماني صارم — فواتير آجلة غير مسددة!',
      unpaid_invoices_msg: 'العميل ({partner}) لديه ({count}) فواتير آجلة سابقة لم يقم بسدادها بالكامل — يرجى التحصيل أو موافقة المدير قبل فتح آجل جديد.',
      bounced_cheques_title: '🚨 تنبيه ائتماني: سجل شيكات مرتدة!',
      bounced_cheques_msg: 'للعميل ({partner}) سجل شيكات مرتدة بعدد ({count}) — يتطلب مراجعة دقيقة وموافقة إدارية قبل الاعتماد.',
      neg_stock_title: '⚠️ تنبيه مخزني: تجاوز الرصيد المتاح!',
      neg_stock_locked_msg: '🔒 البيع بالسالب مغلق حالياً! الكمية المطلوبة ({qty}) تتجاوز الرصيد المتاح ({stock}) للصنف ({item}) في ({warehouse}). أدخل كلمة سر المدير للموافقة الاستثنائية.',
      neg_stock_admin_msg: 'الكمية المطلوبة ({qty}) تتجاوز الرصيد المتاح حالياً ({stock}) للصنف ({item}) في ({warehouse}). 🔐 هل تريد المتابعة وإتمام البيع بالسالب بصلاحية المدير؟',
      overpayment_title: '⚠️ تحذير: السداد أعلى من قيمة الفاتورة',
      overpayment_msg: 'المبلغ المسدد ({paid}) أكبر من إجمالي الفاتورة ({total}) بمقدار (+{excess}). سيُرحّل الفارق كرصيد دائن لصالح الحساب. هل تريد المتابعة؟',
      server_gov_block_title: '🛡️ حظر حوكمة سيادية — لم يتم اعتماد العملية'
    },
    audit_bell: {
      title: '🛡️ سجل التنبيهات والرقابة الذرية',
      subtitle: 'أرشيف آخر 30 تنبيهاً وحظراً ورفضاً رقابياً لمراجعة المدير',
      empty: '✅ السجل الرقابي نظيف تماماً — لا توجد تنبيهات أو عمليات مرفوضة مسجلة حالياً.'
    }
  };

  let DICT = (window.MG_SOVEREIGN_MESSAGES && typeof window.MG_SOVEREIGN_MESSAGES === 'object')
    ? window.MG_SOVEREIGN_MESSAGES
    : CANONICAL_FALLBACK;
  window.MG_SOVEREIGN_MESSAGES = DICT;

  function hydrateSharedDictionary() {
    try {
      if (typeof fetch !== 'function' || navigator.onLine === false) return;
      fetch('config/sovereign-messages-ar.json?v=2027_01_01_v227', { cache: 'default', credentials: 'same-origin' })
        .then(function (r) { return r && r.ok ? r.json() : null; })
        .then(function (j) {
          if (j && typeof j === 'object' && j.save && j.risk_guards) {
            DICT = j;
            window.MG_SOVEREIGN_MESSAGES = j;
          }
        }).catch(function () {});
    } catch (_) {}
  }

  function msg(path, vars, fallback) {
    try {
      const parts = String(path || '').split('.');
      let cur = DICT;
      for (let i = 0; i < parts.length; i++) {
        if (cur && typeof cur === 'object' && parts[i] in cur) cur = cur[parts[i]];
        else { cur = null; break; }
      }
      if (typeof cur !== 'string') {
        let fb = CANONICAL_FALLBACK;
        for (let i = 0; i < parts.length; i++) {
          if (fb && typeof fb === 'object' && parts[i] in fb) fb = fb[parts[i]];
          else { fb = null; break; }
        }
        cur = (typeof fb === 'string') ? fb : (fallback || '');
      }
      if (vars && typeof vars === 'object') {
        Object.keys(vars).forEach(function (k) {
          cur = cur.replace(new RegExp('\\{' + k + '\\}', 'g'), String(vars[k] == null ? '' : vars[k]));
        });
      }
      return cur;
    } catch (_) {
      return fallback || '';
    }
  }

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

  function getTid() {
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      return String(u.tenant_id || localStorage.getItem('currentTenantId') || '0').trim() || '0';
    } catch (_) { return '0'; }
  }

  function isCurrentUserAdmin() {
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      const r = String(u.role || u.userType || u.type || '').toLowerCase();
      return r === 'admin' || r === 'superadmin' || r === 'owner' || r === 'manager' || r === 'مدير' || Boolean(u.isAdmin);
    } catch (_) { return false; }
  }

  function isLightTheme() {
    try {
      const root = document.documentElement;
      if (root.getAttribute('data-theme-mode') === 'light' || root.getAttribute('data-mode') === 'light') return true;
      if (root.classList.contains('light-theme')) return true;
      const t = root.getAttribute('data-theme') || localStorage.getItem('magaiees_mobile_theme') || '';
      return ['warm-alabaster', 'pure-platinum', 'pearl-platinum', 'royal-rose', 'sky-oasis', 'emerald-pearl'].indexOf(t) !== -1;
    } catch (_) { return false; }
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
        osc.start(now); osc.stop(now + 0.25);
      } else if (type === 'error' || type === 'danger') {
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(280, now);
        osc.frequency.setValueAtTime(195, now + 0.11);
        gain.gain.setValueAtTime(0.075, now);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.30);
        osc.start(now); osc.stop(now + 0.31);
      } else if (type === 'warning') {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(440, now);
        osc.frequency.setValueAtTime(370, now + 0.09);
        gain.gain.setValueAtTime(0.06, now);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.24);
        osc.start(now); osc.stop(now + 0.25);
      } else {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(620, now);
        gain.gain.setValueAtTime(0.04, now);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.14);
        osc.start(now); osc.stop(now + 0.15);
      }
    } catch (_) {}
  }

  // ── AUDIT BELL STORE (Last 30 Critical/Warning/Blocked/Offline Events) ───
  function auditKey() {
    return 'tenant_' + getTid() + '_mg_sovereign_audit_alerts_v1';
  }

  function getAuditLog() {
    try {
      const raw = localStorage.getItem(auditKey());
      const arr = raw ? JSON.parse(raw) : [];
      return Array.isArray(arr) ? arr : [];
    } catch (_) { return []; }
  }

  function syncAuditBadge() {
    try {
      const list = getAuditLog();
      const unread = list.filter(function (x) { return x && !x.read; }).length;
      const b1 = document.getElementById('mgAuditBellCountBadge');
      if (b1) {
        b1.textContent = String(list.length);
      }
      const b2 = document.getElementById('mgSmartAlertsBellBadge');
      if (b2 && unread > 0) {
        const cur = parseInt(b2.textContent || '0', 10) || 0;
        if (unread > cur) {
          b2.textContent = String(unread);
          b2.style.display = 'inline-flex';
        }
      }
    } catch (_) {}
  }

  function logAuditEvent(entry) {
    try {
      if (!entry || !entry.message) return;
      const sev = entry.severity || 'warning';
      if (sev === 'success' || sev === 'edit' || sev === 'info') return;
      const list = getAuditLog();
      const now = Date.now();
      // Avoid duplicate consecutive audit log spam within 2s
      if (list.length && list[0].message === entry.message && (now - (list[0].ts || 0)) < 2000) return;
      list.unshift({
        id: 'AUD-' + now.toString(36) + '-' + Math.random().toString(36).slice(2, 5),
        ts: now,
        timeStr: new Date(now).toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' }) + ' • ' + new Date(now).toISOString().slice(0, 10),
        severity: sev, // 'error' | 'warning' | 'offline'
        category: entry.category || (sev === 'offline' ? 'offline' : (sev === 'error' ? 'block' : 'warn')),
        title: String(entry.title || 'تنبيه رقابي').slice(0, 120),
        value: String(entry.value || '').slice(0, 64),
        message: String(entry.message || '').slice(0, 420),
        screen: String(entry.screen || (document.title || location.pathname.split('/').pop() || 'الجوال')).slice(0, 60),
        read: false
      });
      localStorage.setItem(auditKey(), JSON.stringify(list.slice(0, AUDIT_MAX)));
      syncAuditBadge();
    } catch (_) {}
  }

  function clearAuditLog() {
    try { localStorage.setItem(auditKey(), '[]'); } catch (_) {}
    syncAuditBadge();
  }

  function inferType(msgStr, explicitType) {
    if (explicitType) {
      const e = String(explicitType).toLowerCase();
      if (e === 'ok' || e === 'success') return 'success';
      if (e === 'err' || e === 'error' || e === 'danger' || e === 'duplicate') return 'error';
      if (e === 'warn' || e === 'warning') return 'warning';
      if (e === 'offline') return 'offline';
      if (e === 'edit' || e === 'update') return 'edit';
      if (e === 'info') return 'info';
    }
    const s = String(msgStr || '');
    if (/🚫|⛔|❌|🚨|مكرر ومرفوض|تحويلة مكررة|حظر ائتماني|ممنوع الحذف|فترة مالية مغلقة|حارس السيولة|الأتمتة الذرية|فشل|خطأ|لا يمكن حذف|لا يمكن إجراء|غير متوازن|مرفوض/.test(s)) {
      return 'error';
    }
    if (/⚡|أوفلاين|انقطاع|شبكة النت|طابور المزامنة/.test(s)) return 'offline';
    if (/⚠️|تحذير|تنبيه|يرجى|الرجاء|أدخل|مكرر|مسجل مسبقاً|موجود مسبقاً|مسبقاً|قصير|أقل من|تجاوز|مفقود|غير مكتمل/.test(s)) return 'warning';
    if (/📝|تم التعديل|تم التحديث/.test(s)) return 'edit';
    if (/✅|✓|🎉|✨|تم الحفظ|تم حفظ|تم الاعتماد|تم اعتماد|تم الترحيل|تم ترحيل|تم تنفيذ|تم تقسيم|تم إضافة|تم إرفاق|تم إرسال|تمت المزامنة|بنجاح/.test(s)) return 'success';
    return 'info';
  }

  function shouldAutoEscalate(msgStr, type) {
    const s = String(msgStr || '');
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
      .mg-sov-toast.mg-leaving { opacity: 0 !important; transform: translateY(-16px) scale(0.96) !important; }
      .mg-sov-toast.mg-light { background: #ffffff !important; color: #020617 !important; box-shadow: 0 14px 32px rgba(2, 6, 23, 0.22) !important; }
      .mg-sov-toast.mg-t-success { border-color: #10b981 !important; }
      .mg-sov-toast.mg-t-edit    { border-color: #38bdf8 !important; }
      .mg-sov-toast.mg-t-error   { border-color: #f43f5e !important; }
      .mg-sov-toast.mg-t-warning { border-color: #f59e0b !important; }
      .mg-sov-toast.mg-t-offline { border-color: #a855f7 !important; }
      .mg-sov-toast.mg-t-info    { border-color: #38bdf8 !important; }
      .mg-sov-toast-orb {
        width: 34px !important; height: 34px !important; min-width: 34px !important;
        border-radius: 11px !important; display: flex !important; align-items: center !important;
        justify-content: center !important; font-size: 17px !important; font-weight: 900 !important;
        color: #ffffff !important; flex-shrink: 0 !important;
      }
      .mg-t-success .mg-sov-toast-orb { background: linear-gradient(135deg, #059669, #10b981) !important; }
      .mg-t-edit    .mg-sov-toast-orb { background: linear-gradient(135deg, #0284c7, #2563eb) !important; }
      .mg-t-error   .mg-sov-toast-orb { background: linear-gradient(135deg, #be123c, #ef4444) !important; }
      .mg-t-warning .mg-sov-toast-orb { background: linear-gradient(135deg, #b45309, #f59e0b) !important; }
      .mg-t-offline .mg-sov-toast-orb { background: linear-gradient(135deg, #6d28d9, #a855f7) !important; }
      .mg-t-info    .mg-sov-toast-orb { background: linear-gradient(135deg, #0369a1, #38bdf8) !important; }
      .mg-sov-toast-body { flex: 1 1 auto !important; min-width: 0 !important; display: flex !important; flex-direction: column !important; gap: 2px !important; }
      .mg-sov-toast-title { font-size: 11.5px !important; font-weight: 900 !important; line-height: 1.25 !important; }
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
      .mg-sov-toast-msg { font-size: 12.8px !important; font-weight: 800 !important; line-height: 1.48 !important; word-break: break-word !important; color: inherit !important; }
      .mg-sov-toast-close {
        width: 26px !important; height: 26px !important; min-width: 26px !important; border-radius: 9px !important;
        border: 1.5px solid rgba(148, 163, 184, 0.35) !important; background: rgba(148, 163, 184, 0.14) !important;
        color: inherit !important; font-size: 13px !important; font-weight: 900 !important;
        display: flex !important; align-items: center !important; justify-content: center !important; cursor: pointer !important; padding: 0 !important;
      }
      .mg-sov-toast-bar { position: absolute !important; bottom: 0 !important; right: 0 !important; height: 3.5px !important; width: 100% !important; transform-origin: right center !important; transition: transform linear !important; }
      .mg-t-success .mg-sov-toast-bar { background: #10b981 !important; }
      .mg-t-edit    .mg-sov-toast-bar { background: #38bdf8 !important; }
      .mg-t-error   .mg-sov-toast-bar { background: #f43f5e !important; }
      .mg-t-warning .mg-sov-toast-bar { background: #f59e0b !important; }
      .mg-t-offline .mg-sov-toast-bar { background: #a855f7 !important; }
      .mg-t-info    .mg-sov-toast-bar { background: #38bdf8 !important; }

      .mg-sov-modal-backdrop {
        position: fixed !important; inset: 0 !important; z-index: 2147483647 !important;
        background: rgba(2, 6, 23, 0.80) !important; display: flex !important;
        align-items: center !important; justify-content: center !important;
        padding: 14px !important; direction: rtl !important;
        font-family: 'Cairo', 'Tajawal', system-ui, -apple-system, sans-serif !important;
        opacity: 1 !important; transition: opacity 0.16s ease !important;
      }
      .mg-sov-modal-card {
        width: min(396px, 95vw) !important; max-height: 88dvh !important; overflow-y: auto !important;
        border-radius: 22px !important; border: 2.8px solid #38bdf8 !important;
        background: linear-gradient(180deg, #0b1730 0%, #060e20 100%) !important; color: #ffffff !important;
        padding: 18px 16px 16px !important; box-shadow: 0 24px 60px rgba(0, 0, 0, 0.68), inset 0 1px 0 rgba(255, 255, 255, 0.18) !important;
        text-align: center !important; position: relative !important; text-shadow: none !important;
      }
      .mg-sov-modal-card.mg-light { background: linear-gradient(180deg, #ffffff 0%, #f1f5f9 100%) !important; color: #020617 !important; box-shadow: 0 22px 54px rgba(2, 6, 23, 0.30) !important; }
      .mg-sov-modal-card.mg-m-success { border-color: #10b981 !important; }
      .mg-sov-modal-card.mg-m-edit    { border-color: #38bdf8 !important; }
      .mg-sov-modal-card.mg-m-error   { border-color: #f43f5e !important; }
      .mg-sov-modal-card.mg-m-warning { border-color: #f59e0b !important; }
      .mg-sov-modal-card.mg-m-offline { border-color: #a855f7 !important; }

      .mg-sov-hazard-bar {
        height: 6px !important; border-radius: 99px !important; margin: -4px 0 12px !important;
        background: repeating-linear-gradient(-45deg, #f43f5e, #f43f5e 10px, #facc15 10px, #facc15 20px) !important;
      }
      .mg-sov-stage-pill {
        display: inline-block !important; padding: 3px 10px !important; border-radius: 99px !important;
        font-size: 11px !important; font-weight: 900 !important; margin-bottom: 8px !important;
        background: rgba(244, 63, 94, 0.22) !important; border: 1.5px solid #fb7185 !important; color: #fecdd3 !important;
      }
      .mg-light .mg-sov-stage-pill { background: #ffe4e6 !important; color: #9f1239 !important; }

      .mg-sov-modal-orb {
        width: 58px !important; height: 58px !important; margin: 0 auto 10px !important; border-radius: 18px !important;
        display: flex !important; align-items: center !important; justify-content: center !important;
        font-size: 28px !important; font-weight: 900 !important; color: #ffffff !important;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.32) !important;
      }
      .mg-m-success .mg-sov-modal-orb { background: linear-gradient(135deg, #047857, #10b981) !important; }
      .mg-m-edit    .mg-sov-modal-orb { background: linear-gradient(135deg, #0284c7, #2563eb) !important; }
      .mg-m-error   .mg-sov-modal-orb { background: linear-gradient(135deg, #be123c, #ef4444) !important; }
      .mg-m-warning .mg-sov-modal-orb { background: linear-gradient(135deg, #b45309, #f59e0b) !important; }
      .mg-m-offline .mg-sov-modal-orb { background: linear-gradient(135deg, #6d28d9, #a855f7) !important; }

      .mg-sov-modal-title { font-size: 16.5px !important; font-weight: 900 !important; line-height: 1.35 !important; margin: 0 0 4px !important; }
      .mg-sov-modal-sub { font-size: 12px !important; font-weight: 800 !important; opacity: 0.82 !important; margin: 0 0 10px !important; }
      .mg-sov-modal-msg { font-size: 13.5px !important; font-weight: 800 !important; line-height: 1.6 !important; margin: 0 0 12px !important; white-space: pre-line !important; word-break: break-word !important; }
      .mg-sov-val-pill {
        display: inline-block !important; padding: 5px 14px !important; margin: 0 auto 10px !important; border-radius: 12px !important;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace !important; font-size: 14px !important; font-weight: 900 !important;
        background: rgba(250, 204, 21, 0.16) !important; border: 2px solid #facc15 !important; color: #fef08a !important;
      }
      .mg-light .mg-sov-val-pill { background: #fef9c3 !important; border-color: #ca8a04 !important; color: #713f12 !important; }
      .mg-m-error .mg-sov-val-pill { background: rgba(244, 63, 94, 0.18) !important; border-color: #fb7185 !important; color: #ffe4e6 !important; }
      .mg-light.mg-m-error .mg-sov-val-pill { background: #ffe4e6 !important; border-color: #e11d48 !important; color: #881337 !important; }

      .mg-sov-summary-box {
        background: rgba(15, 23, 42, 0.58) !important; border: 1.8px solid rgba(148, 163, 184, 0.34) !important;
        border-radius: 14px !important; padding: 10px 12px !important; margin-bottom: 13px !important;
        text-align: right !important; display: flex !important; flex-direction: column !important; gap: 6px !important;
      }
      .mg-light .mg-sov-summary-box { background: #f8fafc !important; border-color: #cbd5e1 !important; }
      .mg-sov-summary-row { display: flex !important; align-items: center !important; justify-content: space-between !important; gap: 8px !important; font-size: 12.5px !important; font-weight: 800 !important; }
      .mg-sov-summary-lbl { opacity: 0.78 !important; font-weight: 700 !important; }
      .mg-sov-summary-val { font-weight: 900 !important; }
      .mg-sov-badge-pill {
        display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 5px !important;
        padding: 5px 11px !important; border-radius: 10px !important; font-size: 11.5px !important; font-weight: 900 !important; margin-bottom: 11px !important;
        background: rgba(16, 185, 129, 0.16) !important; border: 1.5px solid #10b981 !important; color: #6ee7b7 !important;
      }
      .mg-light .mg-sov-badge-pill { background: #d1fae5 !important; border-color: #059669 !important; color: #065f46 !important; }
      .mg-sov-usage-list {
        max-height: 165px !important; overflow-y: auto !important; text-align: right !important; margin: 8px 0 12px !important;
        padding: 8px 10px !important; border-radius: 12px !important; background: rgba(190, 18, 60, 0.14) !important;
        border: 1.5px solid rgba(244, 63, 94, 0.5) !important; font-size: 12px !important; font-weight: 800 !important; line-height: 1.65 !important;
      }
      .mg-light .mg-sov-usage-list { background: #fff1f2 !important; color: #881337 !important; }
      .mg-sov-prompt-input {
        width: 100% !important; box-sizing: border-box !important; padding: 11px 12px !important; margin: 4px 0 14px !important;
        border-radius: 12px !important; border: 2.5px solid #38bdf8 !important; background: #0f2140 !important;
        color: #ffffff !important; font-size: 15px !important; font-weight: 900 !important; text-align: center !important; outline: none !important;
      }
      .mg-light .mg-sov-prompt-input { background: #ffffff !important; color: #020617 !important; border-color: #0284c7 !important; }
      .mg-sov-actions { display: grid !important; grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 8px !important; }
      .mg-sov-actions.mg-single { grid-template-columns: 1fr !important; }
      .mg-sov-btn {
        min-height: 42px !important; padding: 9px 10px !important; border-radius: 13px !important;
        border: 2.2px solid transparent !important; border-bottom-width: 4px !important;
        font-family: inherit !important; font-size: 13px !important; font-weight: 900 !important;
        cursor: pointer !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 5px !important; color: #ffffff !important;
      }
      .mg-sov-btn-full { grid-column: 1 / -1 !important; }
      .mg-sov-btn-emerald { background: linear-gradient(180deg, #10b981, #047857) !important; border-color: #6ee7b7 !important; border-bottom-color: #064e3b !important; }
      .mg-sov-btn-sky     { background: linear-gradient(180deg, #0ea5e9, #0369a1) !important; border-color: #7dd3fc !important; border-bottom-color: #0c4a6e !important; }
      .mg-sov-btn-danger  { background: linear-gradient(180deg, #f43f5e, #be123c) !important; border-color: #fda4af !important; border-bottom-color: #881337 !important; }
      .mg-sov-btn-amber   { background: linear-gradient(180deg, #f59e0b, #b45309) !important; border-color: #fde68a !important; border-bottom-color: #78350f !important; color: #090702 !important; }
      .mg-sov-btn-ghost   { background: rgba(148, 163, 184, 0.18) !important; border-color: rgba(148, 163, 184, 0.55) !important; border-bottom-color: rgba(100, 116, 139, 0.75) !important; color: inherit !important; }
      .mg-sov-field-err-ring { outline: 3px solid #f43f5e !important; box-shadow: 0 0 0 4px rgba(244, 63, 94, 0.34) !important; }

      /* Audit Bell Drawer Styles */
      .mg-audit-filters { display: flex !important; gap: 6px !important; flex-wrap: wrap !important; justify-content: center !important; margin-bottom: 10px !important; }
      .mg-audit-chip {
        padding: 5px 10px !important; border-radius: 10px !important; font-size: 11px !important; font-weight: 900 !important;
        border: 1.8px solid rgba(148, 163, 184, 0.45) !important; background: rgba(148, 163, 184, 0.12) !important; color: inherit !important; cursor: pointer !important;
      }
      .mg-audit-chip.is-on { background: #0284c7 !important; border-color: #7dd3fc !important; color: #ffffff !important; }
      .mg-audit-list { display: flex !important; flex-direction: column !important; gap: 8px !important; max-height: 50dvh !important; overflow-y: auto !important; text-align: right !important; margin-bottom: 12px !important; }
      .mg-audit-item {
        padding: 9px 11px !important; border-radius: 13px !important; border: 1.8px solid rgba(148, 163, 184, 0.32) !important;
        border-right-width: 5px !important; background: rgba(15, 23, 42, 0.55) !important; font-size: 12px !important;
      }
      .mg-light .mg-audit-item { background: #f8fafc !important; }
      .mg-audit-item.sev-error   { border-right-color: #f43f5e !important; }
      .mg-audit-item.sev-warning { border-right-color: #f59e0b !important; }
      .mg-audit-item.sev-offline { border-right-color: #a855f7 !important; }
      .mg-audit-item-hdr { display: flex !important; justify-content: space-between !important; gap: 6px !important; font-weight: 900 !important; margin-bottom: 3px !important; }
      .mg-audit-item-time { font-size: 10px !important; opacity: 0.72 !important; font-weight: 700 !important; white-space: nowrap !important; }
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
      setTimeout(function () { try { el.focus(); if (typeof el.select === 'function') el.select(); } catch (_) {} }, 90);
      setTimeout(function () { try { el.classList.remove('mg-sov-field-err-ring'); } catch (_) {} }, 4200);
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
  function toast(msgText, type, opts) {
    const text = String(msgText == null ? '' : msgText).trim();
    if (!text) return;
    const o = (opts && typeof opts === 'object') ? opts : (typeof opts === 'number' ? { duration: opts } : {});
    const resolvedType = inferType(text, type);

    if (resolvedType === 'error' || resolvedType === 'warning' || resolvedType === 'offline') {
      logAuditEvent({ severity: resolvedType, title: o.title || defaultTitleFor(resolvedType), value: o.value || '', message: text });
    }

    if (!o.noEscalate && shouldAutoEscalate(text, resolvedType)) {
      const isDup = /مكرر|مسجل مسبقاً|موجود مسبقاً|تم استخدامه من قبل/.test(text);
      warningModal({
        title: o.title || (isDup ? msg('duplicate.transfer_ref_title') : '🛡️ تنبيه رقابي هام'),
        message: text,
        value: o.value || '',
        tone: resolvedType === 'warning' ? 'warning' : 'error',
        targetEl: o.targetEl || null,
        btnText: o.targetEl ? '✏️ مراجعة وتعديل' : 'حسناً — فهمت',
        skipAudit: true
      });
      return;
    }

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
    while (host.children.length >= 2) host.removeChild(host.firstChild);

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
      requestAnimationFrame(function () { requestAnimationFrame(function () { bar.style.transform = 'scaleX(0)'; }); });
    }

    let touchStartY = 0;
    el.addEventListener('touchstart', function (ev) { if (ev.touches && ev.touches[0]) touchStartY = ev.touches[0].clientY; }, { passive: true });
    el.addEventListener('touchend', function (ev) { if (ev.changedTouches && ev.changedTouches[0] && (touchStartY - ev.changedTouches[0].clientY) > 22) dismissToast(el, dedupKey); }, { passive: true });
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
    if (entry && entry.el === el) { clearTimeout(entry.timer); LAST_TOAST_MAP.delete(dedupKey); }
    el.classList.add('mg-leaving');
    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 180);
  }

  // ── 2. CENTERED ROYAL SAVE / EDIT / ACTION SUCCESS CARD ──────────────────
  function successCard(opts) {
    const o = opts || {};
    injectStyles();
    closeExistingModal(MODAL_HOST_ID);

    const mode = o.offline ? 'offline' : (o.mode === 'edit' ? 'edit' : 'success');
    const light = isLightTheme();
    const title = o.title || (mode === 'offline' ? msg('save.offline_title') : (mode === 'edit' ? msg('edit.generic_title') : msg('save.generic_title')));
    const subtitle = o.subtitle || '';
    const orb = mode === 'offline' ? '⚡' : (mode === 'edit' ? '📝' : '✓');

    if (mode === 'offline') {
      logAuditEvent({ severity: 'offline', category: 'offline', title: title, value: o.docNo || '', message: (subtitle || '') + (o.partner ? (' • ' + o.partner) : '') });
    }

    const rows = [];
    if (o.partnerLabel || o.partner) rows.push({ lbl: o.partnerLabel || 'الحساب / الطرف', val: o.partner || '' });
    if (o.fromName && o.toName) { rows.push({ lbl: 'من حساب', val: o.fromName }); rows.push({ lbl: 'إلى حساب', val: o.toName }); }
    if (o.warehouse) rows.push({ lbl: 'المستودع', val: o.warehouse });
    if (o.itemsCount) rows.push({ lbl: 'عدد الأصناف', val: String(o.itemsCount) });
    if (o.amountText) rows.push({ lbl: o.amountLabel || 'الصافي', val: o.amountText });
    if (Array.isArray(o.rows)) o.rows.forEach(function (r) { if (r && r.lbl) rows.push(r); });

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

    if (typeof o.onPrint === 'function') html += '<button type="button" data-act="print" class="mg-sov-btn mg-sov-btn-sky">🖨️ طباعة / PDF</button>';
    if (typeof o.onShare === 'function') html += '<button type="button" data-act="share" class="mg-sov-btn mg-sov-btn-emerald">📲 مشاركة واتساب</button>';
    if (typeof o.onNew === 'function') html += '<button type="button" data-act="new" class="mg-sov-btn mg-sov-btn-amber">' + escHtml(o.newLabel || '✨ جديد') + '</button>';
    const closeBtnClass = (o.onPrint || o.onShare || o.onNew) ? 'mg-sov-btn mg-sov-btn-ghost' : 'mg-sov-btn mg-sov-btn-emerald mg-sov-btn-full';
    html += '<button type="button" data-act="close" class="' + closeBtnClass + '">' + escHtml(o.closeLabel || '✓ متابعة') + '</button></div>';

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
    backdrop.addEventListener('click', function (ev) { if (ev.target === backdrop) closeNow(); });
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

    if (!o.skipAudit && (tone === 'error' || tone === 'warning')) {
      logAuditEvent({ severity: tone, title: title, value: o.value || '', message: o.message || title });
    }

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
        (o.hazard ? '<div class="mg-sov-hazard-bar"></div>' : '') +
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
      hazard: !o.soft,
      title: o.title || (o.soft ? msg('duplicate.invoice_repeat_title') : msg('duplicate.transfer_ref_title')),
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
    const title = o.title || (tone === 'error' ? msg('delete.confirm_title') : 'تأكيد الإجراء');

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
        (o.hazard ? '<div class="mg-sov-hazard-bar"></div>' : '') +
        (o.stageBadge ? '<div class="mg-sov-stage-pill">' + escHtml(o.stageBadge) + '</div>' : '') +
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

      const finish = function (val) { removeModalBackdrop(backdrop); resolve(Boolean(val)); };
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
      card.className = 'mg-sov-modal-card mg-m-' + (o.tone || 'edit') + (light ? ' mg-light' : '');
      card.innerHTML =
        (o.hazard ? '<div class="mg-sov-hazard-bar"></div>' : '') +
        '<div class="mg-sov-modal-orb">' + escHtml(o.icon || '✏️') + '</div>' +
        '<h3 class="mg-sov-modal-title">' + escHtml(o.title || 'إدخال قيمة') + '</h3>' +
        (o.value ? '<div class="mg-sov-val-pill">' + escHtml(o.value) + '</div>' : '') +
        (o.message ? '<div class="mg-sov-modal-msg">' + escHtml(o.message) + '</div>' : '') +
        '<input type="' + escHtml(o.inputType || 'text') + '" class="mg-sov-prompt-input" value="' + escHtml(o.defaultValue == null ? '' : o.defaultValue) + '" placeholder="' + escHtml(o.placeholder || '') + '" autocomplete="off" />' +
        '<div class="mg-sov-actions">' +
          '<button type="button" data-ok="1" class="mg-sov-btn mg-sov-btn-emerald">' + escHtml(o.confirmText || '✓ اعتماد') + '</button>' +
          '<button type="button" data-cancel="1" class="mg-sov-btn mg-sov-btn-ghost">' + escHtml(o.cancelText || '✕ إلغاء') + '</button>' +
        '</div>';
      backdrop.appendChild(card);
      (document.body || document.documentElement).appendChild(backdrop);
      const inp = card.querySelector('.mg-sov-prompt-input');
      setTimeout(function () { try { inp.focus(); inp.select(); } catch (_) {} }, 60);
      const finish = function (val) { removeModalBackdrop(backdrop); resolve(val); };
      card.querySelector('[data-ok]').addEventListener('click', function () { finish(inp.value); });
      card.querySelector('[data-cancel]').addEventListener('click', function () { finish(null); });
      inp.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') finish(inp.value); else if (ev.key === 'Escape') finish(null); });
      backdrop.addEventListener('click', function (ev) { if (ev.target === backdrop) finish(null); });
    });
  }

  // ── 5. MULTI-STAGE DESTRUCTIVE DELETE FIREWALL (Desktop Parity) ──────────
  async function docDeleteFirewall(opts) {
    const o = opts || {};
    const docNo = String(o.docNo || o.invoiceNo || o.voucherNo || '').trim();
    const blockers = Array.isArray(o.hardBlocks) ? o.hardBlocks : [];

    // Hard Block Stage (Closed Period / Return / Processed Cheque / Deficit)
    if (o.hardBlocked || blockers.length > 0) {
      await warningModal({
        tone: 'error',
        icon: '⛔',
        hazard: true,
        title: msg('delete.hard_block_title'),
        value: docNo ? ('#' + docNo) : '',
        message: o.hardBlockMsg || msg('delete.hard_block_msg'),
        details: blockers,
        btnText: 'حسناً — سأعالج القيد أولاً'
      });
      return false;
    }

    const hasFin = Boolean(o.hasFinancialLinks || o.financialCount > 0 || o.docMode === 'voucher' || o.docMode === 'invoice');
    const hasInv = Boolean(o.hasInventoryLinks || o.inventoryCount > 0 || o.docMode === 'grn' || o.docMode === 'invoice');

    // Stage 1: Financial Destructive Warning
    if (hasFin) {
      const ok1 = await confirmModal({
        tone: 'danger',
        icon: '🚨',
        hazard: true,
        stageBadge: hasInv ? 'المرحلة 1 من 2 — الرقابة المالية' : 'الرقابة المالية الصارمة',
        title: msg('delete.stage1_fin_title'),
        value: docNo ? ('#' + docNo) : '',
        message: o.financialMsg || msg('delete.stage1_fin_msg'),
        details: Array.isArray(o.financialDetails) ? o.financialDetails : [],
        confirmText: msg('delete.stage1_fin_btn'),
        cancelText: '✕ تراجع آمن'
      });
      if (!ok1) return false;
    }

    // Stage 2: Inventory Destructive Warning
    if (hasInv) {
      const ok2 = await confirmModal({
        tone: 'danger',
        icon: '📦',
        hazard: true,
        stageBadge: hasFin ? 'المرحلة 2 من 2 — الرقابة المخزنية' : 'الرقابة المخزنية الصارمة',
        title: msg('delete.stage2_inv_title'),
        value: docNo ? ('#' + docNo) : '',
        message: o.inventoryMsg || msg('delete.stage2_inv_msg'),
        details: Array.isArray(o.inventoryDetails) ? o.inventoryDetails : [],
        confirmText: msg('delete.stage2_inv_btn'),
        cancelText: '✕ إلغاء الحذف'
      });
      if (!ok2) return false;
      logAuditEvent({ severity: 'warning', title: 'حذف مستند بمرحلتين', value: docNo, message: 'تم تأكيد الحذف المالي والمخزني للمستند #' + docNo });
      return true;
    }

    // Standard Final Red Confirmation
    const okFinal = await confirmModal({
      tone: 'danger',
      icon: '🗑️',
      hazard: true,
      title: o.title || msg('delete.confirm_title'),
      value: docNo ? ('#' + docNo) : '',
      message: o.message || msg('delete.confirm_msg'),
      confirmText: '🗑️ حذف نهائياً',
      cancelText: '✕ إلغاء'
    });
    return okFinal;
  }

  // ── 6. NEGATIVE-STOCK MANAGER PADLOCK (Desktop Parity) ───────────────────
  async function negStockPadlock(opts) {
    const o = opts || {};
    const qty = Number(o.qty || 0);
    const stock = Number(o.stock || 0);
    const item = String(o.item || 'الصنف');
    const warehouse = String(o.warehouse || 'المستودع');
    const isAdmin = (typeof o.isAdmin === 'boolean') ? o.isAdmin : isCurrentUserAdmin();

    logAuditEvent({
      severity: 'warning',
      title: msg('risk_guards.neg_stock_title'),
      value: item,
      message: 'مطلوب (' + qty + ') والمتاح (' + stock + ') في ' + warehouse
    });

    if (isAdmin) {
      return confirmModal({
        tone: 'warning',
        icon: '🔐',
        hazard: true,
        title: msg('risk_guards.neg_stock_title'),
        value: 'المتاح: ' + stock + ' | المطلوب: ' + qty,
        message: msg('risk_guards.neg_stock_admin_msg', { qty: qty, stock: stock, item: item, warehouse: warehouse }),
        confirmText: '🔐 متابعة بصلاحية المدير',
        cancelText: '✏️ تعديل الكمية'
      });
    }

    const pin = await promptModal({
      tone: 'error',
      icon: '🔒',
      hazard: true,
      title: msg('risk_guards.neg_stock_title'),
      value: 'المتاح: ' + stock + ' | المطلوب: ' + qty,
      message: msg('risk_guards.neg_stock_locked_msg', { qty: qty, stock: stock, item: item, warehouse: warehouse }),
      inputType: 'password',
      placeholder: 'كلمة سر المدير للموافقة الاستثنائية',
      confirmText: '🔓 فتح لمرة واحدة',
      cancelText: '✕ تعديل الكمية'
    });
    if (!pin || !String(pin).trim()) return false;

    try {
      const res = await fetch('api/verify_unlock_password.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ password: String(pin).trim(), scope: 'negative_stock' })
      });
      const j = await res.json().catch(function () { return null; });
      if (res.ok && j && (j.success || j.valid || j.unlocked)) {
        toast('🔓 تمت موافقة المدير لمرة واحدة على البيع بالسالب', 'warning');
        return true;
      }
      await warningModal({
        tone: 'error',
        title: '🔒 كلمة سر المدير غير صحيحة',
        message: (j && (j.error || j.message)) || 'تعذر التحقق من كلمة سر المدير — لم يُسمح بالبيع بالسالب.'
      });
      return false;
    } catch (_) {
      await warningModal({
        tone: 'error',
        title: '🔒 تعذر التحقق من صلاحية المدير',
        message: 'لا يوجد اتصال بالخادم للتحقق من كلمة سر المدير حالياً — يرجى تعديل الكمية لتناسب الرصيد المتاح.'
      });
      return false;
    }
  }

  // ── 7. OVERPAYMENT "الرسالة الظريفة" CONFIRM MODAL (Desktop Parity) ───────
  async function overpaymentConfirm(opts) {
    const o = opts || {};
    const paid = Number(o.paid || 0);
    const total = Number(o.total || 0);
    if (!(paid > total && total > 0)) return true;
    const excess = Math.round((paid - total) * 100) / 100;
    const cur = o.currency === 'USD' ? '$' : 'ج.س';
    logAuditEvent({
      severity: 'warning',
      title: msg('risk_guards.overpayment_title'),
      value: '+' + excess.toLocaleString('en-US') + ' ' + cur,
      message: 'المدفوع ' + paid.toLocaleString('en-US') + ' مقابل إجمالي ' + total.toLocaleString('en-US')
    });
    return confirmModal({
      tone: 'warning',
      icon: '💰',
      title: msg('risk_guards.overpayment_title'),
      value: 'فارق زيادة: +' + excess.toLocaleString('en-US') + ' ' + cur,
      message: msg('risk_guards.overpayment_msg', {
        paid: paid.toLocaleString('en-US') + ' ' + cur,
        total: total.toLocaleString('en-US') + ' ' + cur,
        excess: excess.toLocaleString('en-US') + ' ' + cur
      }),
      confirmText: '⚠️ حفظ واعتماد الفاتورة',
      cancelText: '✕ مراجعة وتعديل المبلغ'
    });
  }

  // ── 8. 3-LAYER CREDIT GOVERNANCE (Bounced Cheques + 2 Unpaid + Limit) ────
  async function checkCustomerCreditGovernance(opts) {
    const o = opts || {};
    const custName = String(o.customerName || '').trim();
    const custObj = o.customerObj || null;
    const invoiceTotal = Number(o.invoiceTotal || 0);
    if (!custName || custName === 'عميل نقدي عام') return true;

    // Layer A: Bounced cheques check
    let bouncedCount = Number((custObj && (custObj.bouncedChequesCount || custObj.bounced_cheques)) || 0) || 0;
    if (bouncedCount === 0) {
      try {
        const chks = JSON.parse(localStorage.getItem('erp_checks_v1') || '[]');
        if (Array.isArray(chks)) {
          bouncedCount = chks.filter(function (c) {
            return c && (c.status === 'bounced' || c.status === 'returned' || c.isBounced) &&
              String(c.partnerName || c.customerName || c.party || '').trim() === custName;
          }).length;
        }
      } catch (_) {}
    }
    if (bouncedCount > 0) {
      logAuditEvent({ severity: 'error', title: msg('risk_guards.bounced_cheques_title'), value: custName, message: 'عدد الشيكات المرتدة: ' + bouncedCount });
      const okB = await confirmModal({
        tone: 'danger',
        icon: '🚨',
        hazard: true,
        title: msg('risk_guards.bounced_cheques_title'),
        value: bouncedCount + ' شيك مرتد',
        message: msg('risk_guards.bounced_cheques_msg', { partner: custName, count: bouncedCount }),
        confirmText: '⚠️ متابعة بموافقة المدير',
        cancelText: '✕ إيقاف ومراجعة'
      });
      if (!okB) return false;
    }

    // Layer B: 2+ Unpaid credit invoices check (Desktop direct-sales-v3.js parity)
    let unpaidCount = 0;
    try {
      const invPool = Array.isArray(o.recentInvoices) ? o.recentInvoices : JSON.parse(localStorage.getItem('magaies_local_sales_invoices_v1') || '[]');
      if (Array.isArray(invPool)) {
        unpaidCount = invPool.filter(function (inv) {
          if (!inv || inv.deleted) return false;
          const nm = String(inv.customerName || inv.customer || '').trim();
          if (nm !== custName) return false;
          const isCredit = inv.paymentMethod === 'credit' || Number(inv.remainingBalance || 0) > 0;
          const isUnpaid = inv.paymentStatus !== 'paid' && inv.status !== 'paid' && inv.status !== 'cancelled';
          return isCredit && isUnpaid;
        }).length;
      }
    } catch (_) {}
    if (unpaidCount >= 2) {
      logAuditEvent({ severity: 'error', title: msg('risk_guards.unpaid_invoices_title'), value: custName, message: 'فواتير آجلة غير مسددة: ' + unpaidCount });
      const okU = await confirmModal({
        tone: 'danger',
        icon: '❌',
        hazard: true,
        title: msg('risk_guards.unpaid_invoices_title'),
        value: unpaidCount + ' فواتير آجلة مفتوحة',
        message: msg('risk_guards.unpaid_invoices_msg', { partner: custName, count: unpaidCount }),
        confirmText: '⚠️ تجاوز بصلاحية المدير',
        cancelText: '✕ مراجعة التحصيل'
      });
      if (!okU) return false;
    }

    // Layer C: Credit Limit check
    const cLim = Number((custObj && (custObj.creditLimit || custObj.credit_limit)) || 0) || 0;
    const cBal = Number((custObj && (custObj.currentBalance != null ? custObj.currentBalance : custObj.balanceNum)) || 0) || 0;
    if (cLim > 0 && (cBal + invoiceTotal) > cLim) {
      const excess = Math.round((cBal + invoiceTotal) - cLim);
      logAuditEvent({ severity: 'error', title: msg('risk_guards.credit_limit_title'), value: '+' + excess.toLocaleString('en-US'), message: 'العميل ' + custName + ' تجاوز السقف (' + cLim.toLocaleString('en-US') + ')' });
      const okL = await confirmModal({
        tone: 'danger',
        icon: '🚫',
        hazard: true,
        title: msg('risk_guards.credit_limit_title'),
        value: 'تجاوز بمقدار +' + excess.toLocaleString('en-US'),
        message: msg('risk_guards.credit_limit_msg', {
          partner: custName,
          limit: cLim.toLocaleString('en-US'),
          balance: cBal.toLocaleString('en-US'),
          excess: excess.toLocaleString('en-US')
        }),
        confirmText: '⚠️ استمرار وحفظ الفاتورة',
        cancelText: '✕ مراجعة المبلغ'
      });
      if (!okL) return false;
    }
    return true;
  }

  // ── 9. EXECUTIVE GOVERNANCE AUDIT BELL MODAL (Last 30 Alerts) ────────────
  function openAuditLog() {
    injectStyles();
    closeExistingModal(MODAL_HOST_ID);
    const light = isLightTheme();
    let activeFilter = 'all';

    // Mark all read on open
    const allItems = getAuditLog().map(function (x) { return Object.assign({}, x, { read: true }); });
    try { localStorage.setItem(auditKey(), JSON.stringify(allItems)); } catch (_) {}
    syncAuditBadge();

    const backdrop = document.createElement('div');
    backdrop.id = MODAL_HOST_ID;
    backdrop.className = 'mg-sov-modal-backdrop';
    const card = document.createElement('div');
    card.className = 'mg-sov-modal-card mg-m-edit' + (light ? ' mg-light' : '');

    function renderAuditBody() {
      const current = getAuditLog();
      const filtered = current.filter(function (it) {
        if (activeFilter === 'all') return true;
        if (activeFilter === 'error') return it.severity === 'error';
        if (activeFilter === 'warning') return it.severity === 'warning';
        if (activeFilter === 'offline') return it.severity === 'offline';
        return true;
      });
      const listHtml = filtered.length ? (
        '<div class="mg-audit-list">' +
          filtered.map(function (it) {
            return '<div class="mg-audit-item sev-' + escHtml(it.severity || 'warning') + '">' +
              '<div class="mg-audit-item-hdr">' +
                '<span>' + escHtml(it.title) + (it.value ? (' <code style="opacity:.9">[' + escHtml(it.value) + ']</code>') : '') + '</span>' +
                '<span class="mg-audit-item-time">' + escHtml(it.timeStr || '') + '</span>' +
              '</div>' +
              '<div style="line-height:1.5;opacity:.92;font-weight:700">' + escHtml(it.message) + '</div>' +
            '</div>';
          }).join('') +
        '</div>'
      ) : ('<div class="mg-sov-summary-box" style="text-align:center;padding:18px 12px">' + escHtml(msg('audit_bell.empty')) + '</div>');

      card.innerHTML =
        '<div class="mg-sov-modal-orb">🛡️</div>' +
        '<h3 class="mg-sov-modal-title">' + escHtml(msg('audit_bell.title')) + ' (' + current.length + '/30)</h3>' +
        '<div class="mg-sov-modal-sub">' + escHtml(msg('audit_bell.subtitle')) + '</div>' +
        '<div class="mg-audit-filters">' +
          '<button type="button" data-f="all" class="mg-audit-chip' + (activeFilter === 'all' ? ' is-on' : '') + '">الكل (' + current.length + ')</button>' +
          '<button type="button" data-f="error" class="mg-audit-chip' + (activeFilter === 'error' ? ' is-on' : '') + '">⛔ حظر وتكرار</button>' +
          '<button type="button" data-f="warning" class="mg-audit-chip' + (activeFilter === 'warning' ? ' is-on' : '') + '">⚠️ تحذيرات</button>' +
          '<button type="button" data-f="offline" class="mg-audit-chip' + (activeFilter === 'offline' ? ' is-on' : '') + '">⚡ أوفلاين</button>' +
        '</div>' +
        listHtml +
        '<div class="mg-sov-actions">' +
          '<button type="button" data-act="clear" class="mg-sov-btn mg-sov-btn-danger">🗑️ مسح السجل</button>' +
          '<button type="button" data-act="close" class="mg-sov-btn mg-sov-btn-emerald">✓ إغلاق</button>' +
        '</div>';

      card.querySelectorAll('.mg-audit-chip').forEach(function (ch) {
        ch.addEventListener('click', function () {
          activeFilter = ch.getAttribute('data-f') || 'all';
          renderAuditBody();
        });
      });
      card.querySelector('[data-act="clear"]').addEventListener('click', function () {
        clearAuditLog();
        renderAuditBody();
      });
      card.querySelector('[data-act="close"]').addEventListener('click', function () {
        removeModalBackdrop(backdrop);
      });
    }

    renderAuditBody();
    backdrop.appendChild(card);
    (document.body || document.documentElement).appendChild(backdrop);
    backdrop.addEventListener('click', function (ev) { if (ev.target === backdrop) removeModalBackdrop(backdrop); });
    return backdrop;
  }

  // ── 10. TRANSFER REF, SERVER REJECTION & ZERO-GUARD HELPERS ──────────────
  function checkTransferRefLocal(rawRef, excludeVoucherNo) {
    const refStr = String(rawRef || '').trim();
    const digits = normDigits(refStr).replace(/\D/g, '');
    if (digits.length < 7) {
      return { ok: false, reason: 'short', title: msg('validation.short_ref_title'), message: msg('validation.short_ref_msg') };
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
          if (Array.isArray(rec.bankTransfers)) rec.bankTransfers.forEach(function (bt) { if (bt && bt.refNo) candidates.push(bt.refNo); });
          for (let c = 0; c < candidates.length; c++) {
            const cDigits = normDigits(candidates[c] || '').replace(/\D/g, '');
            if (cDigits.length >= 7 && cDigits.slice(-7) === suffix7) {
              return {
                ok: false, reason: 'duplicate',
                title: msg('duplicate.transfer_ref_title'),
                value: refStr,
                message: msg('duplicate.transfer_ref_msg', { ref: refStr, docNo: vNo || 'مسجل', date: rec.date || 'سابق' })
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
          credentials: 'same-origin', cache: 'no-store'
        });
        if (res.ok) {
          const j = await res.json().catch(function () { return null; });
          if (j && (j.duplicate || j.exists || j.isDuplicate)) {
            return {
              ok: false, reason: 'duplicate',
              title: msg('duplicate.transfer_ref_title'),
              value: String(rawRef || '').trim(),
              message: msg('duplicate.transfer_ref_msg', {
                ref: String(rawRef || '').trim(),
                docNo: j.voucherNo || j.voucher_no || j.docNo || 'مسجل',
                date: j.date || 'سابق'
              })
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
    const m = String(out.error || out.message || '').trim();
    if (m && !/timeout|network|gateway|connection|database temporarily/i.test(m)) return true;
    return false;
  }

  async function confirmZeroGuardIfNeeded(amount, currency) {
    const val = Math.abs(Number(amount) || 0);
    const cur = String(currency || 'SDG').toUpperCase();
    const suspicious = (cur === 'USD')
      ? (val >= 500000)
      : (val >= 10000000 || (val >= 1000000 && /000000$/.test(String(Math.round(val)))));
    if (!suspicious) return true;
    logAuditEvent({ severity: 'warning', title: msg('risk_guards.zero_guard_title'), value: val.toLocaleString('en-US') + ' ' + cur, message: msg('risk_guards.zero_guard_msg') });
    return confirmModal({
      tone: 'warning',
      icon: '🔍',
      title: msg('risk_guards.zero_guard_title'),
      value: val.toLocaleString('en-US') + ' ' + (cur === 'USD' ? '$' : 'ج.س'),
      message: msg('risk_guards.zero_guard_msg'),
      confirmText: '✅ المبلغ صحيح — متابعة الحفظ',
      cancelText: '✏️ مراجعة الرقم'
    });
  }

  // ── 11. GLOBAL REGISTRATION & SAFE LEGACY BRIDGE ─────────────────────────
  const API = {
    __v: 227,
    msg: msg,
    toast: toast,
    success: function (m, opts) { return toast(m, 'success', opts); },
    edit: function (m, opts) { return toast(m, 'edit', opts); },
    error: function (m, opts) { return toast(m, 'error', opts); },
    warning: function (m, opts) { return toast(m, 'warning', opts); },
    info: function (m, opts) { return toast(m, 'info', opts); },
    offline: function (m, opts) { return toast(m, 'offline', opts); },
    successCard: successCard,
    warningModal: warningModal,
    duplicateModal: duplicateModal,
    confirm: confirmModal,
    prompt: promptModal,
    docDeleteFirewall: docDeleteFirewall,
    negStockPadlock: negStockPadlock,
    overpaymentConfirm: overpaymentConfirm,
    checkCustomerCreditGovernance: checkCustomerCreditGovernance,
    getAuditLog: getAuditLog,
    logAuditEvent: logAuditEvent,
    clearAuditLog: clearAuditLog,
    openAuditLog: openAuditLog,
    highlightField: highlightField,
    checkTransferRefLocal: checkTransferRefLocal,
    checkTransferRefFull: checkTransferRefFull,
    isServerRejection: isServerRejection,
    confirmZeroGuardIfNeeded: confirmZeroGuardIfNeeded
  };

  window.MgMobileAlerts = API;
  window.showFloatingToast = function (m, type, duration) { return API.toast(m, type, duration ? { duration: duration } : undefined); };
  window.showUnifiedToast = function (m, type, duration) { return API.toast(m, type, duration ? { duration: duration } : undefined); };
  if (typeof window.showToast !== 'function') window.showToast = window.showUnifiedToast;
  window.showToastNotification = window.showUnifiedToast;
  window.showCenteredWarningModal = function (t, m, o) { return (t && typeof t === 'object') ? API.warningModal(t) : API.warningModal(Object.assign({ title: t, message: m }, o || {})); };
  window.showUnifiedAlertModal = window.showCenteredWarningModal;
  window.showCenteredConfirmModal = function (t, m, o) { return (t && typeof t === 'object') ? API.confirm(t) : API.confirm(Object.assign({ title: t, message: m }, o || {})); };
  window.showDocDeleteGovernanceModal = API.docDeleteFirewall;
  window.showVoucherGovernanceModal = API.docDeleteFirewall;
  window.MgCalmNotice = function (m, tone) { return API.toast(m, tone === 'err' ? 'error' : (tone === 'warn' ? 'warning' : 'success')); };

  if (!window.__mgNativeAlertOrig) window.__mgNativeAlertOrig = window.alert;
  window.alert = function (m) {
    try {
      const s = String(m == null ? '' : m).trim();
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
      if (typeof window.__mgNativeAlertOrig === 'function') window.__mgNativeAlertOrig(m);
    }
  };

  function bindSilentErrorTelemetry() {
    if (window.__mgMobTelemetryBound) return;
    window.__mgMobTelemetryBound = true;
    let sent = 0;
    const sendErr = (msg, ctx) => {
      try {
        if (sent >= 5 || !msg || /ResizeObserver|Script error\./i.test(msg)) return;
        sent++;
        const payload = JSON.stringify({
          action: 'log_error',
          platform: 'mobile',
          category: 'runtime_error',
          severity: 'error',
          message: String(msg).slice(0, 480),
          url: location.pathname,
          context: ctx || {}
        });
        if (navigator.sendBeacon) {
          navigator.sendBeacon('api/sovereign_error_parity_log.php', new Blob([payload], { type: 'application/json' }));
        }
      } catch (_) {}
    };
    window.addEventListener('error', (ev) => {
      if (ev && ev.message) sendErr(ev.message, { file: (ev.filename || '').split('/').pop(), line: ev.lineno });
    });
    window.addEventListener('unhandledrejection', (ev) => {
      const r = ev && ev.reason;
      const m = (r && r.message) ? r.message : String(r || '');
      if (m && !/fetch|NetworkError|AbortError/i.test(m)) sendErr('Promise: ' + m, {});
    });
  }

  function bootInit() {
    injectStyles();
    hydrateSharedDictionary();
    syncAuditBadge();
    bindSilentErrorTelemetry();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bootInit);
  else bootInit();
})(window, document);
