// MAGAIEES ERP - Global Live Red Corner Notification Badges Engine (Every Screen, Ribbon & Dropdown)
(function () {
    if (window.MagaiesGlobalBadges) return;

    function injectCSS() {
        if (document.getElementById('mg-global-badges-css')) return;
        const st = document.createElement('style');
        st.id = 'mg-global-badges-css';
        st.textContent = `
            .mg-has-corner-badge{position:relative !important;overflow:visible !important;}
            .mg-corner-badge{position:absolute;top:-7px;left:-7px;min-width:20px;height:20px;padding:0 5px;border-radius:999px;background:linear-gradient(135deg,#ef4444,#dc2626);color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;font-family:'Inter','Cairo',sans-serif;font-size:0.70rem;font-weight:900;line-height:18px;text-align:center;border:1.5px solid #fecaca;box-shadow:0 2px 8px rgba(239,68,68,0.65);z-index:99;pointer-events:none;box-sizing:border-box;font-variant-numeric:tabular-nums;}
            .screen-popover-item .mg-corner-badge{position:static;margin-right:auto;margin-left:8px;top:auto;left:auto;flex-shrink:0;}
            @keyframes mgEnvGlow{0%,100%{box-shadow:0 0 12px rgba(245,158,11,0.55),0 0 26px rgba(239,68,68,0.45);transform:scale(1);}50%{box-shadow:0 0 22px rgba(251,191,36,0.95),0 0 42px rgba(239,68,68,0.85);transform:scale(1.06);}}
            #mg-floating-envelope-alert{position:fixed;z-index:2147483000;width:54px;height:54px;border-radius:16px;background:linear-gradient(145deg,#0f172a,#1e293b);border:2px solid #fbbf24;color:#fde047;display:none;align-items:center;justify-content:center;cursor:pointer;user-select:none;animation:mgEnvGlow 1.7s ease-in-out infinite;transition:left .15s,right .15s,top .15s,bottom .15s;}
            #mg-floating-envelope-alert .mg-env-ico{font-size:1.55rem;line-height:1;filter:drop-shadow(0 0 6px rgba(251,191,36,0.7));}
            #mg-floating-envelope-alert .mg-env-cnt{position:absolute;top:-7px;right:-7px;min-width:22px;height:22px;padding:0 5px;border-radius:999px;background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;font-size:0.74rem;font-weight:900;line-height:20px;text-align:center;border:1.6px solid #fecaca;box-shadow:0 2px 10px rgba(239,68,68,0.8);font-family:'Inter','Cairo',sans-serif;}
            #mg-floating-envelope-alert .mg-env-corner{position:absolute;bottom:-6px;left:-6px;width:18px;height:18px;border-radius:50%;background:#0284c7;border:1.2px solid #7dd3fc;color:#fff;font-size:0.58rem;display:flex;align-items:center;justify-content:center;cursor:pointer;}
        `;
        (document.head || document.documentElement).appendChild(st);
    }

    function readTenantArr(baseKey) {
        try {
            const k = (typeof window.getTenantKey === 'function') ? window.getTenantKey(baseKey) : baseKey;
            const raw = localStorage.getItem(k);
            const arr = raw ? JSON.parse(raw) : [];
            return Array.isArray(arr) ? arr : [];
        } catch (_) { return []; }
    }

    function computeCounts() {
        // 1. الحسابات / السندات غير المرحّلة
        const voucherKeys = [
            'erp_single_payments_v1', 'erp_single_receipts_v1', 'erp_multi_payments_v1',
            'erp_journal_vouchers_v1', 'erp_receipts_v1'
        ];
        const seenIds = new Set();
        let unpostedAccounts = 0;
        voucherKeys.forEach(k => {
            readTenantArr(k).forEach(v => {
                if (!v || v.deleted || v.isDeleted || v.cancelled) return;
                const uid = k + ':' + String(v.id || v.voucherNo || v.receiptNo || Math.random());
                if (seenIds.has(uid)) return;
                seenIds.add(uid);
                const posted = (v.isPosted === true || v.isPosted === 1 || v.isPosted === '1' || v.posted === true || v.status === 'posted' || v.status === 'verified' || v.status === 'reconciled');
                if (!posted) unpostedAccounts++;
            });
        });

        // 2. الشيكات المستحقة أو غير المحصلة (مواعيدها حانت أو خلال 3 أيام / قيد الانتظار)
        const todayIso = new Date().toISOString().slice(0, 10);
        const soonDate = new Date(Date.now() + 3 * 86400000).toISOString().slice(0, 10);
        let checksDue = 0;
        let checksPending = 0;
        const checks = readTenantArr('erp_checks_v1').concat(readTenantArr('erp_cheques_v1'));
        checks.forEach(c => {
            if (!c || c.deleted || c.isDeleted) return;
            const st = String(c.status || 'pending').toLowerCase();
            if (['cleared', 'collected', 'cashed', 'paid', 'cancelled', 'canceled', 'returned', 'bounced', 'rejected'].includes(st)) return;
            checksPending++;
            const due = String(c.dueDate || c.checkDate || c.maturityDate || '').slice(0, 10);
            if (!due || due <= soonDate) checksDue++;
        });
        const checksBadge = checksDue > 0 ? checksDue : checksPending;

        // 3. إشعارات الواتساب بانتظار الترحيل
        let inboundPending = 0;
        if (window.InboundBankakManager && Array.isArray(window.InboundBankakManager.receipts)) {
            inboundPending = window.InboundBankakManager.receipts.filter(r =>
                r && !((r.status === 'verified' || r.status === 'reconciled') && !!r.voucher_no)
            ).length;
        } else {
            const bEl = document.getElementById('stat-awaiting-count') || document.getElementById('tab-awaiting-count') || document.getElementById('inbound-receipts-badge-count');
            inboundPending = parseInt(bEl?.textContent || '0', 10) || 0;
        }

        // 4. التنبيهات النشطة
        let alertsCount = 0;
        readTenantArr('erp_alarms_v1').concat(readTenantArr('erp_alerts_v1')).forEach(a => {
            if (!a || a.deleted || a.dismissed || a.resolved || a.done) return;
            const dt = String(a.date || a.dueDate || '').slice(0, 10);
            if (!dt || dt <= todayIso) alertsCount++;
        });
        alertsCount += checksDue;

        return {
            posting_accounts: unpostedAccounts,
            inbound_receipts: inboundPending,
            checks: checksBadge,
            alerts: alertsCount,
            treasury_total: unpostedAccounts + inboundPending + checksBadge
        };
    }

    function setElBadge(el, count, titleTxt) {
        if (!el) return;
        let b = el.querySelector(':scope > .mg-corner-badge');
        if (count > 0) {
            el.classList.add('mg-has-corner-badge');
            if (!b) {
                b = document.createElement('span');
                b.className = 'mg-corner-badge';
                el.appendChild(b);
            }
            const txt = count > 999 ? '999+' : String(count);
            if (b.textContent !== txt) b.textContent = txt;
            if (titleTxt) b.title = titleTxt;
        } else if (b) {
            b.remove();
        }
    }

    function applyBadges() {
        injectCSS();
        const c = computeCounts();
        window.MagaiesGlobalBadges.lastCounts = c;

        // ترحيل الحسابات (تجنب تداخل رابط شجرة الحسابات)
        document.querySelectorAll('a[href*="posting-accounts.php"], [data-href*="posting-accounts.php"], [data-badge-key="posting_accounts"]').forEach(el => {
            const href = String(el.getAttribute('href') || el.getAttribute('data-href') || '');
            const lbl = String(el.textContent || '');
            if (href.includes('tab=tree') || lbl.includes('شجرة') || lbl.includes('دليل')) return;
            setElBadge(el, c.posting_accounts, `حسابات غير مرحّلة: ${c.posting_accounts}`);
        });

        // ترحيل الإشعارات
        document.querySelectorAll('[data-badge-key="inbound_receipts"], a[href="#inbound-drawer"], [data-href="#inbound-drawer"], #btn-financial-wa-tray').forEach(el => {
            setElBadge(el, c.inbound_receipts, `إشعارات بانتظار الترحيل: ${c.inbound_receipts}`);
        });

        // ترحيل ودورة الشيكات (مواعيدها حانت / قيد الانتظار)
        document.querySelectorAll('a[href*="checks-cycle.php"], [data-href*="checks-cycle.php"], [data-badge-key="checks"]').forEach(el => {
            setElBadge(el, c.checks, `شيكات قيد الاستحقاق/الترحيل: ${c.checks}`);
        });

        // التنبيهات
        document.querySelectorAll('a[href*="alarm.php"], [data-href*="alarm.php"], [data-badge-key="alerts"]').forEach(el => {
            setElBadge(el, c.alerts, `تنبيهات ومواعيد نشطة: ${c.alerts}`);
        });

        // زر قسم المعاملات المالية في الشاشة الرئيسية
        const treasuryBtn = document.getElementById('btn-cat_treasury');
        if (treasuryBtn) setElBadge(treasuryBtn, c.treasury_total, `إجمالي بانتظار الترحيل والمراجعة: ${c.treasury_total}`);

        // ظرف الرسائل المتوهّج في ركن الشاشة (قابل للنقل بين الأركان الأربعة وحفظ الموقع)
        updateFloatingEnvelope(c.inbound_receipts);
    }

    const ENV_CORNERS = ['bl', 'br', 'tr', 'tl'];
    function applyEnvCorner(el, corner) {
        el.style.top = el.style.bottom = el.style.left = el.style.right = 'auto';
        if (corner === 'tr') { el.style.top = '18px'; el.style.right = '18px'; }
        else if (corner === 'tl') { el.style.top = '18px'; el.style.left = '18px'; }
        else if (corner === 'br') { el.style.bottom = '20px'; el.style.right = '18px'; }
        else { el.style.bottom = '20px'; el.style.left = '18px'; }
    }

    function updateFloatingEnvelope(pendingCount) {
        if (!document.body) return;
        let el = document.getElementById('mg-floating-envelope-alert');
        if (!el) {
            el = document.createElement('div');
            el.id = 'mg-floating-envelope-alert';
            el.title = 'وصلت إشعارات بنكية جديدة — اضغط لفتح شاشة ترحيل الإشعارات (أو اضغط الزر الأزرق لنقل الظرف لركن آخر)';
            el.innerHTML = `<span class="mg-env-ico">✉️</span><span class="mg-env-cnt">0</span><span class="mg-env-corner" title="نقل الظرف إلى ركن آخر (أعلى/أسفل، يمين/يسار)">⇄</span>`;
            const savedCorner = localStorage.getItem('mg_env_corner_v1') || 'bl';
            applyEnvCorner(el, savedCorner);
            el.addEventListener('click', (ev) => {
                if (ev.target.closest('.mg-env-corner')) {
                    ev.stopPropagation();
                    const cur = localStorage.getItem('mg_env_corner_v1') || 'bl';
                    const next = ENV_CORNERS[(ENV_CORNERS.indexOf(cur) + 1) % ENV_CORNERS.length];
                    localStorage.setItem('mg_env_corner_v1', next);
                    applyEnvCorner(el, next);
                    return;
                }
                if (window.InboundBankakManager && typeof window.InboundBankakManager.openDrawer === 'function') {
                    window.InboundBankakManager.openDrawer();
                } else {
                    const ov = document.getElementById('inbound-bankak-drawer-overlay');
                    if (ov) ov.style.display = 'flex';
                }
            });
            document.body.appendChild(el);
        }
        const cntEl = el.querySelector('.mg-env-cnt');
        if (pendingCount > 0) {
            el.style.display = 'flex';
            if (cntEl) cntEl.textContent = pendingCount > 99 ? '99+' : String(pendingCount);
        } else {
            el.style.display = 'none';
        }
    }

    let _t = null;
    function scheduleApply() {
        if (_t) return;
        _t = setTimeout(() => { _t = null; applyBadges(); }, 180);
    }

    window.MagaiesGlobalBadges = { computeCounts, applyBadges, lastCounts: {} };

    function boot() {
        applyBadges();
        setInterval(applyBadges, 12000);
        window.addEventListener('storage', scheduleApply);
        const obs = new MutationObserver(scheduleApply);
        if (document.body) obs.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
})();
