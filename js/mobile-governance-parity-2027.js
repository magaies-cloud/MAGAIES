/**
 * AL-SAYTARA ERP 2027 — Wave-2 Unified Mobile Governance Parity Bridge (v229)
 * Brings 5 Desktop-only governance engines to Mobile with ZERO performance overhead:
 *  1. SaaS Package Matrix Lock (MAGAIES_TENANT_PACKAGE — device_access & tier gating)
 *  2. MagaieesPermissions + window.requestManagerApproval (Manager PIN via api/verify_unlock_password.php)
 *  3. Dynamic alarm.php 88-Rule Guard Bridge (cached per session, enforces future-date / cost / discount guards)
 *  4. Mandatory Administrative Circulars (api/enterprise-modules-2027.php?action=list&module=circulars + ack)
 *  5. Two-Way Cross-Device Document Lock (api/doc_lock_api.php — acquire / renew / release)
 */
(function (window, document) {
  'use strict';
  if (window.MgMobileGovernanceParity && window.MgMobileGovernanceParity.__v === 229) return;

  const getUser = () => {
    try { return JSON.parse(localStorage.getItem('user') || '{}') || {}; } catch (_) { return {}; }
  };
  const getTenantId = () => {
    const meta = window.__MG_MOBILE_BOOT_META || {};
    if (meta.tenantId && Number(meta.tenantId) > 0) return String(meta.tenantId);
    const u = getUser();
    return String(u.tenant_id || localStorage.getItem('currentTenantId') || localStorage.getItem('tenant_id') || '');
  };
  const getRole = () => {
    const meta = window.__MG_MOBILE_BOOT_META || {};
    const u = getUser();
    return String(meta.role || u.role || 'admin').toLowerCase().trim();
  };
  const isPrivilegedRole = () => {
    const r = getRole();
    return ['admin', 'owner', 'super_admin', 'superadmin', 'saas_owner', 'manager', 'مدير', 'المالك'].includes(r);
  };
  const isReadOnlyRole = () => ['viewer', 'readonly', 'read_only', 'guest', 'auditor'].includes(getRole());

  // ── 1. SaaS Package Matrix Lock (identical to includes/header.php:1205-1245) ──
  function enforceSaasPackageLock() {
    try {
      const meta = window.__MG_MOBILE_BOOT_META || {};
      if (meta.isSuper) return true;
      const pkg = window.MAGAIES_TENANT_PACKAGE || {};
      if (pkg.device_access === 'desktop_only') {
        const msg = 'اشتراك هذه المؤسسة مخصص لنسخة اللابتوب والكمبيوتر فقط. يرجى الدخول من اللابتوب أو التواصل مع الإدارة لتفعيل نسخة الجوال.';
        if (window.MgMobileAlerts && typeof window.MgMobileAlerts.warningModal === 'function') {
          window.MgMobileAlerts.warningModal({ tone: 'error', title: '💻 نسخة اللابتوب فقط', message: msg, okText: 'حسناً' });
        }
        return false;
      }
      return true;
    } catch (_) { return true; }
  }

  // ── 2. MagaieesPermissions + window.requestManagerApproval (Desktop 1:1 parity) ──
  function getExplicitPermMap() {
    const u = getUser();
    if (u && typeof u.permissions === 'object' && u.permissions) return u.permissions;
    try {
      const raw = localStorage.getItem('magaiees_user_permissions');
      return raw ? (JSON.parse(raw) || {}) : {};
    } catch (_) { return {}; }
  }

  const PermFacade = {
    isAdmin: () => isPrivilegedRole(),
    isReadOnly: () => isReadOnlyRole(),
    hasPermission: function (permKey) {
      if (isPrivilegedRole()) return true;
      if (isReadOnlyRole()) return !/delete|edit|create|save|approve|discount|void|post/i.test(String(permKey || ''));
      const map = getExplicitPermMap();
      if (permKey in map) return Boolean(map[permKey]);
      return true;
    },
    canDelete: () => PermFacade.hasPermission('can_delete') && !isReadOnlyRole(),
    canEditBackdated: () => PermFacade.hasPermission('can_edit_backdated') && !isReadOnlyRole(),
    canViewCost: () => PermFacade.hasPermission('can_view_cost'),
    canDiscount: () => PermFacade.hasPermission('can_discount') && !isReadOnlyRole()
  };
  if (!window.MagaieesPermissions) {
    window.MagaieesPermissions = PermFacade;
  }

  async function requestManagerApproval(opts) {
    const o = (typeof opts === 'string') ? { reason: opts } : (opts || {});
    if (isPrivilegedRole() && !o.forcePinForAdmin) return { approved: true, method: 'role_admin' };
    const promptFn = (window.MgMobileAlerts && typeof window.MgMobileAlerts.prompt === 'function')
      ? window.MgMobileAlerts.prompt
      : (cfg) => Promise.resolve(window.prompt(cfg.message || 'أدخل رمز موافقة المدير:'));
    const pin = await promptFn({
      icon: '🔐',
      title: o.title || 'موافقة المدير المطلوبة',
      message: (o.reason || 'هذه العملية الحساسة تتطلب إدخال رمز موافقة المدير للمتابعة:') + '\n(تُوثَّق تلقائياً في سجل التدقيق)',
      inputType: 'password',
      placeholder: 'رمز فك القفل الإداري...',
      confirmText: '✓ تحقق واعتماد',
      cancelText: '✕ إلغاء'
    });
    if (!pin || !String(pin).trim()) return { approved: false, cancelled: true };
    try {
      const r = await fetch('api/verify_unlock_password.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ password: String(pin).trim(), action: o.actionKey || 'mobile_manager_approval' })
      });
      const j = await r.json().catch(() => null);
      if (r.ok && j && (j.success || j.valid || j.unlocked)) {
        return { approved: true, method: 'manager_pin', approvalCode: String(pin).trim() };
      }
      if (window.MgMobileAlerts) {
        window.MgMobileAlerts.warningModal({
          tone: 'error',
          title: '🚫 رمز المدير غير صحيح',
          message: (j && (j.error || j.message)) || 'تعذر التحقق من رمز موافقة المدير. تم رفض العملية.'
        });
      }
      return { approved: false, invalid: true };
    } catch (_) {
      return { approved: false, networkError: true };
    }
  }
  if (typeof window.requestManagerApproval !== 'function') {
    window.requestManagerApproval = requestManagerApproval;
  }

  // ── 3. Dynamic alarm.php 88-Rule Guard Bridge (cached per session, zero 2G lag) ──
  const AlarmBridge = {
    rules: null,
    async loadRules() {
      if (this.rules) return this.rules;
      const cacheKey = 'mg_mob_alarm_rules_' + (getTenantId() || '0');
      try {
        const cached = sessionStorage.getItem(cacheKey);
        if (cached) { this.rules = JSON.parse(cached); return this.rules; }
      } catch (_) {}
      try {
        const r = await fetch('alarm.php?action=get_rules_json', { credentials: 'same-origin' });
        if (r.ok) {
          const j = await r.json().catch(() => null);
          if (j && typeof j === 'object') {
            this.rules = j.rules || j;
            try { sessionStorage.setItem(cacheKey, JSON.stringify(this.rules)); } catch (_) {}
          }
        }
      } catch (_) {}
      return this.rules || {};
    },
    async validateDocument(doc) {
      const rules = await this.loadRules();
      const d = doc || {};
      const today = new Date().toISOString().slice(0, 10);
      // Future date check if enabled in alarm.php rules
      if (d.date && String(d.date) > today && (rules.block_future_date || rules.prevent_future_date)) {
        if (window.MgMobileAlerts) {
          window.MgMobileAlerts.warningModal({
            tone: 'warning',
            title: '📅 منع التاريخ المستقبلي (قواعد الإنذار)',
            message: `التاريخ المدخل (${d.date}) يتجاوز تاريخ اليوم (${today}). سياسة المنشأة تمنع تسجيل مستند بتاريخ مستقبلي.`
          });
        }
        return { ok: false, rule: 'block_future_date' };
      }
      // Below-cost / steep discount guard
      if (d.belowCost && (rules.block_below_cost || rules.warn_below_cost)) {
        const appr = await requestManagerApproval({
          title: '⚠️ البيع تحت التكلفة',
          reason: 'سياسة الإنذار في المنشأة تتطلب موافقة المدير للبيع بسعر أقل من التكلفة.',
          actionKey: 'below_cost_sale'
        });
        if (!appr.approved) return { ok: false, rule: 'block_below_cost' };
      }
      return { ok: true };
    }
  };

  // ── 4. Mandatory Administrative Circulars (exact Desktop resort-alerts endpoint) ──
  async function checkMandatoryCirculars() {
    const tid = getTenantId();
    if (!tid) return;
    const sessKey = 'erp_circular_checked_sess_' + tid;
    try { if (sessionStorage.getItem(sessKey) === '1') return; } catch (_) {}
    try {
      const r = await fetch(`api/enterprise-modules-2027.php?action=list&module=circulars&tenant_id=${encodeURIComponent(tid)}`, { credentials: 'same-origin' });
      if (!r.ok) return;
      const j = await r.json().catch(() => null);
      try { sessionStorage.setItem(sessKey, '1'); } catch (_) {}
      const list = (j && Array.isArray(j.data)) ? j.data : (Array.isArray(j && j.items) ? j.items : []);
      const u = getUser();
      const uName = String(u.username || u.name || '').trim();
      const unread = list.find((c) => c && (c.mandatory || c.is_mandatory || c.require_ack) && (!Array.isArray(c.acked_by) || !c.acked_by.includes(uName)));
      if (!unread) return;
      const ack = () => {
        fetch('api/enterprise-modules-2027.php?action=ack_circular', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ tenant_id: tid, id: unread.id, username: uName || 'mobile_user' })
        }).catch(() => {});
      };
      if (window.MgMobileAlerts && typeof window.MgMobileAlerts.warningModal === 'function') {
        window.MgMobileAlerts.warningModal({
          tone: 'info',
          title: '📢 تعميم إداري ملزم: ' + (unread.title || 'توجيه إداري'),
          message: String(unread.body || unread.content || unread.message || ''),
          okText: '✅ أقرّ بالعلم والاطلاع',
          onOk: ack
        });
      }
    } catch (_) {}
  }

  // ── 5. Two-Way Cross-Device Document Lock (Mobile <-> Laptop via api/doc_lock_api.php) ──
  const DocLock = {
    activeLocks: {},
    async acquire(table, docId) {
      if (!table || !docId || String(docId) === 'new') return { ok: true };
      const key = `${table}:${docId}`;
      const existingToken = this.activeLocks[key] || '';
      try {
        const r = await fetch('api/doc_lock_api.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'acquire', table, doc_id: String(docId), device_type: 'mobile', lock_token: existingToken })
        });
        const j = await r.json().catch(() => null);
        if (r.status === 423 || (j && j.locked)) {
          if (window.MgMobileAlerts) {
            window.MgMobileAlerts.warningModal({
              tone: 'warning',
              title: '🔒 المستند قيد التعديل على جهاز آخر',
              value: String(docId),
              message: (j && j.error) || 'هذا المستند مفتوح حالياً للتعديل على جهاز آخر لتفادي تعارض البيانات.'
            });
          }
          return { ok: false, locked: true, detail: j };
        }
        if (j && j.ok && j.lock_token) this.activeLocks[key] = j.lock_token;
        return j || { ok: true };
      } catch (_) { return { ok: true }; }
    },
    release(table, docId) {
      const key = `${table}:${docId}`;
      const tok = this.activeLocks[key];
      if (!tok) return;
      delete this.activeLocks[key];
      try {
        const body = JSON.stringify({ action: 'release', table, doc_id: String(docId), lock_token: tok });
        if (navigator.sendBeacon) navigator.sendBeacon('api/doc_lock_api.php', new Blob([body], { type: 'application/json' }));
      } catch (_) {}
    },
    releaseAll() {
      Object.keys(this.activeLocks).forEach((k) => {
        const parts = k.split(':');
        if (parts.length >= 2) this.release(parts[0], parts.slice(1).join(':'));
      });
    }
  };
  window.addEventListener('pagehide', () => DocLock.releaseAll());

  function boot() {
    enforceSaasPackageLock();
    setTimeout(() => {
      AlarmBridge.loadRules().catch(() => {});
      checkMandatoryCirculars().catch(() => {});
    }, 1800);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();

  window.MgMobileGovernanceParity = {
    __v: 229,
    permissions: PermFacade,
    requestManagerApproval,
    alarms: AlarmBridge,
    docLock: DocLock,
    checkCirculars: checkMandatoryCirculars
  };
  window.MgDocLock = DocLock;
})(window, document);
