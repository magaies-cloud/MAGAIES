// MAGAIEES ERP - Global Live Notification Badges, 2-Stage Glowing Mail Lamp & Universal Drawer Opener
(function () {
    if (window.MagaiesGlobalBadges) return;

    let liveInboundPending = null;
    let liveUnpostedAccounts = null;
    let lastKnownInbound = null;
    let freshGlowUntil = 0;
    let freshTimer = null;

    window.openInboundReceiptsScreen = function () {
        if (window.InboundBankakManager && typeof window.InboundBankakManager.openDrawer === 'function') {
            window.InboundBankakManager.openDrawer();
            return true;
        }
        const ov = document.getElementById('inbound-bankak-drawer-overlay');
        if (ov) {
            if (ov.parentElement !== document.body) document.body.appendChild(ov);
            ov.style.display = 'flex';
            return true;
        }
        window.location.href = 'posting-accounts.php?open_platform=1';
        return true;
    };

    function injectCSS() {
        if (document.getElementById('mg-global-badges-css')) return;
        const st = document.createElement('style');
        st.id = 'mg-global-badges-css';
        st.textContent = `
            .mg-has-corner-badge{position:relative !important;overflow:visible !important;}
            .mg-corner-badge{position:absolute;top:-8px;left:-6px;min-width:22px;height:22px;padding:0 6px;border-radius:999px;background:linear-gradient(145deg,#f43f5e 0%,#be123c 100%);color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;font-family:'Outfit','Inter','Cairo',sans-serif;font-size:0.72rem;font-weight:900;line-height:20px;letter-spacing:0.25px;text-align:center;border:1.5px solid rgba(255,255,255,0.75);box-shadow:0 4px 12px rgba(225,29,72,0.52),inset 0 1px 1px rgba(255,255,255,0.45),0 0 0 2px rgba(15,23,42,0.88);z-index:99;pointer-events:none;box-sizing:border-box;font-variant-numeric:tabular-nums;display:inline-flex;align-items:center;justify-content:center;}
            html.light-theme .mg-corner-badge{box-shadow:0 3px 9px rgba(190,18,60,0.36),inset 0 1px 1px rgba(255,255,255,0.5),0 0 0 2px #ffffff;}
            .screen-popover-item .mg-corner-badge,.panoramic-flyout-item .mg-corner-badge{position:static;margin-right:auto;margin-left:8px;top:auto;left:auto;flex-shrink:0;min-width:24px;height:21px;box-shadow:0 2px 8px rgba(225,29,72,0.42),inset 0 1px 1px rgba(255,255,255,0.4);}
            @keyframes mgEnvFreshBeacon{
                0%,100%{box-shadow:0 0 18px rgba(16,185,129,0.95),0 0 38px rgba(251,191,36,0.95),0 0 58px rgba(239,68,68,0.75);border-color:#34d399;transform:scale(1);}
                50%{box-shadow:0 0 32px rgba(251,191,36,1),0 0 64px rgba(16,185,129,1),0 0 84px rgba(239,68,68,0.9);border-color:#fde047;transform:scale(1.12);}
            }
            #mg-floating-envelope-alert{position:fixed;z-index:2147483625;width:54px;height:54px;border-radius:16px;background:linear-gradient(145deg,#0f172a,#1e293b);border:1.8px solid rgba(148,163,184,0.35);color:#94a3b8;display:flex;align-items:center;justify-content:center;cursor:pointer;user-select:none;transition:box-shadow .35s,border-color .35s,transform .25s,opacity .3s,color .3s;}
            #mg-floating-envelope-alert.mg-env-idle-off{background:rgba(15,23,42,0.72);border-color:rgba(148,163,184,0.28);color:#64748b;box-shadow:none;opacity:0.65;animation:none;transform:scale(1);}
            #mg-floating-envelope-alert.mg-env-idle-off:hover{opacity:1;border-color:rgba(56,189,248,0.55);color:#cbd5e1;}
            #mg-floating-envelope-alert.mg-env-fresh-glow{background:linear-gradient(145deg,#064e3b,#78350f);color:#fde047;opacity:1;animation:mgEnvFreshBeacon 0.95s ease-in-out infinite;}
            #mg-floating-envelope-alert.mg-env-steady-lit{background:linear-gradient(145deg,#0f172a,#1e293b);border-color:#fbbf24;color:#fde047;opacity:1;box-shadow:0 0 14px rgba(251,191,36,0.58),0 0 24px rgba(56,189,248,0.25),inset 0 0 10px rgba(251,191,36,0.2);animation:none;transform:scale(1);}
            #mg-floating-envelope-alert .mg-env-ico{display:flex;align-items:center;justify-content:center;line-height:1;}
            #mg-floating-envelope-alert .mg-env-cnt{position:absolute;top:-7px;right:-7px;min-width:22px;height:22px;padding:0 5px;border-radius:999px;background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;font-size:0.74rem;font-weight:900;line-height:20px;text-align:center;border:1.6px solid #fecaca;box-shadow:0 2px 10px rgba(239,68,68,0.8);font-family:'Inter','Cairo',sans-serif;display:none;}
        `;
        (document.head || document.documentElement).appendChild(st);
    }

    function getActiveTenantId() {
        try {
            if (window.ACTIVE_TENANT_ID) return String(window.ACTIVE_TENANT_ID);
            if (window.CURRENT_TENANT_ID) return String(window.CURRENT_TENANT_ID);
            if (window.InboundBankakManager && typeof window.InboundBankakManager.getTenantId === 'function') {
                return String(window.InboundBankakManager.getTenantId() || '');
            }
            const m = document.cookie.match(/(?:^|;\s*)magaies_tenant_id=([^;]+)/);
            if (m && m[1]) return decodeURIComponent(m[1]);
        } catch (_) {}
        return '';
    }

    function readTenantArr(baseKey) {
        try {
            let k = '';
            if (typeof window.getTenantKey === 'function') k = window.getTenantKey(baseKey);
            else {
                const tid = getActiveTenantId();
                if (!tid) return [];
                k = `t_${tid}_${baseKey}`;
            }
            const raw = localStorage.getItem(k);
            const arr = raw ? JSON.parse(raw) : [];
            return Array.isArray(arr) ? arr : [];
        } catch (_) { return []; }
    }

    function countUnpostedFromMovementMap(movMap) {
        let count = 0;
        const seen = new Set();
        Object.keys(movMap || {}).forEach(k => {
            const arr = Array.isArray(movMap[k]) ? movMap[k] : [];
            arr.forEach(v => {
                if (!v || v.deleted || v.isDeleted || v.cancelled || v.canceled) return;
                const uid = k + ':' + String(v.id || v.voucherNo || v.invoiceNo || v.receiptNo || Math.random());
                if (seen.has(uid)) return;
                seen.add(uid);
                const st = String(v.status || v.postingStatus || '').toLowerCase();
                const isExplicitUnposted = (v.isPosted === false || v.isPosted === 0 || v.isPosted === '0' || v.is_posted === false || v.is_posted === 0 || v.is_posted === '0' || v.posted === false || st === 'unposted' || st === 'draft' || st === 'pending_posting');
                const isExplicitPosted = (v.isPosted === true || v.isPosted === 1 || v.isPosted === '1' || v.is_posted === true || v.is_posted === 1 || v.is_posted === '1' || v.posted === true || ['posted', 'verified', 'reconciled', 'completed', 'approved', 'paid', 'settled'].includes(st));
                if (isExplicitUnposted && !isExplicitPosted) count++;
            });
        });
        return count;
    }

    function computeLocalUnpostedAccounts() {
        // إذا كنا في شاشة ترحيل الحسابات، نأخذ نفس العداد الحي مباشرة 100%
        const paEl = document.getElementById('pa-kpi-unposted-count');
        if (paEl && window.allTransactionsData && Array.isArray(window.allTransactionsData)) {
            return window.allTransactionsData.filter(r => r && !r.isPosted).length;
        }
        if (liveUnpostedAccounts !== null) return liveUnpostedAccounts;
        const keys = [
            'erp_sales_invoices_v1', 'erp_purchase_invoices_v1',
            'erp_single_receipts_v1', 'erp_receipts_v1',
            'erp_single_payments_v1', 'erp_payments_v1',
            'erp_journal_vouchers_v1', 'erp_bank_transfers_v1',
            'erp_safe_transfers_v1', 'erp_purchase_returns_v1', 'erp_sales_returns_v1'
        ];
        const map = {};
        keys.forEach(k => { map[k] = readTenantArr(k); });
        return countUnpostedFromMovementMap(map);
    }

    function computeInboundPending() {
        if (window.InboundBankakManager && Array.isArray(window.InboundBankakManager.receipts) && window.InboundBankakManager._hasFetchedOnce) {
            return window.InboundBankakManager.receipts.filter(r =>
                r && !((r.status === 'verified' || r.status === 'reconciled') && !!r.voucher_no)
            ).length;
        }
        if (liveInboundPending !== null) return liveInboundPending;
        if (window.InboundBankakManager && Array.isArray(window.InboundBankakManager.receipts)) {
            return window.InboundBankakManager.receipts.filter(r =>
                r && !((r.status === 'verified' || r.status === 'reconciled') && !!r.voucher_no)
            ).length;
        }
        const bEl = document.getElementById('stat-awaiting-count') || document.getElementById('tab-awaiting-count');
        return parseInt(bEl?.textContent || '0', 10) || 0;
    }

    function computeCounts() {
        const unpostedAccounts = computeLocalUnpostedAccounts();
        const todayIso = new Date().toISOString().slice(0, 10);
        const soonDate = new Date(Date.now() + 3 * 86400000).toISOString().slice(0, 10);
        let checksDue = 0, checksPending = 0;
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
        const inboundPending = computeInboundPending();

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

        // 1. ترحيل الحسابات (الحسابات المنتظرة الترحيل فقط — يستثني تماماً ترحيل الإشعارات وشجرة الحسابات)
        document.querySelectorAll('a[href*="posting-accounts.php"], [data-href*="posting-accounts.php"], [data-badge-key="posting_accounts"]').forEach(el => {
            const href = String(el.getAttribute('href') || el.getAttribute('data-href') || '');
            const lbl = String(el.textContent || '');
            const bk = String(el.getAttribute('data-badge-key') || '');
            if (bk === 'inbound_receipts' || href.includes('open_platform=1') || href.includes('tab=tree') || lbl.includes('إشعارات') || lbl.includes('شجرة') || lbl.includes('دليل')) return;
            setElBadge(el, c.posting_accounts, `حسابات بانتظار الترحيل: ${c.posting_accounts}`);
        });

        // 2. ترحيل الإشعارات (إشعارات الانتظار فقط — متطابق 100% مع تبويب الانتظار)
        document.querySelectorAll('[data-badge-key="inbound_receipts"], a[href="#inbound-drawer"], [data-href="#inbound-drawer"], a[href*="open_platform=1"], [data-href*="open_platform=1"], #btn-financial-wa-tray').forEach(el => {
            setElBadge(el, c.inbound_receipts, `إشعارات بانتظار الترحيل: ${c.inbound_receipts}`);
        });

        // 3. ترحيل ودورة الشيكات
        document.querySelectorAll('a[href*="checks-cycle.php"], [data-href*="checks-cycle.php"], [data-badge-key="checks"]').forEach(el => {
            setElBadge(el, c.checks, `شيكات قيد الاستحقاق/الترحيل: ${c.checks}`);
        });

        // 4. التنبيهات
        document.querySelectorAll('a[href*="alarm.php"], [data-href*="alarm.php"], [data-badge-key="alerts"]').forEach(el => {
            setElBadge(el, c.alerts, `تنبيهات ومواعيد نشطة: ${c.alerts}`);
        });

        // 5. زر قسم المعاملات المالية + زر الشاشات في الشاشة الرئيسية + أيقونة المالية في الشريط الجانبي
        const treasuryBtn = document.getElementById('btn-cat_treasury');
        if (treasuryBtn) setElBadge(treasuryBtn, c.treasury_total, `بانتظار الترحيل: ${c.posting_accounts} حسابات + ${c.inbound_receipts} إشعارات`);

        const screensBtn = document.getElementById('screens-dropdown-btn');
        if (screensBtn) {
            const pendingSum = c.inbound_receipts + c.posting_accounts;
            setElBadge(screensBtn, pendingSum, `إشعارات انتظار: ${c.inbound_receipts} | حسابات منتظرة الترحيل: ${c.posting_accounts}`);
        }

        const sbFinance = document.querySelector('.global-sidebar a[href*="vouchers-hub.php"], .global-sidebar a[href*="single-cash-payment.php"]');
        if (sbFinance) {
            const pendingSum = c.inbound_receipts + c.posting_accounts;
            setElBadge(sbFinance, pendingSum, `إشعارات انتظار: ${c.inbound_receipts} | حسابات بانتظار الترحيل: ${c.posting_accounts}`);
        }

        // 6. اللمبة/الظرف المتوهج في الركن عند وصول إشعارات جديدة
        updateFloatingEnvelope(c.inbound_receipts);
    }

    let liveQueueBatches = [];
    let liveQueueActiveRem = 0;

    function toggleEnvelopeQueuePopover(forceClose = false) {
        const pid = 'mg-env-queue-popover';
        const existing = document.getElementById(pid);
        if (existing) { existing.remove(); if (forceClose) return; if (!forceClose) return; }
        if (forceClose) return;
        const pop = document.createElement('div');
        pop.id = pid;
        pop.style.cssText = 'position:fixed;bottom:78px;right:14px;width:min(92vw,365px);max-height:66vh;overflow:auto;z-index:2147483646;background:#0b1222;border:2px solid #38bdf8;border-radius:14px;padding:11px 12px;color:#fff;font-family:Cairo,Tajawal,sans-serif;direction:rtl;box-shadow:0 16px 42px rgba(0,0,0,0.82);';
        const pendingNow = computeInboundPending();
        const mRecNow = Number((window._mgLiveMirrorStats && window._mgLiveMirrorStats.received) || 0);
        const mSentNow = Number((window._mgLiveMirrorStats && window._mgLiveMirrorStats.mirrored) || 0);
        const actBatch = (liveQueueBatches || []).find(b => b.status === 'processing' && Number(b.remaining || 0) > 0) || (liveQueueBatches || [])[0] || null;
        const centerRem = liveQueueActiveRem > 0 ? liveQueueActiveRem : (actBatch ? Number(actBatch.remaining || 0) : 0);
        const centerTot = actBatch ? Number(actBatch.total_sent || 0) : 0;
        const balanceBarHtml = `<div style="display:flex;align-items:center;justify-content:space-between;gap:6px;padding:8px 10px;margin-bottom:8px;border-radius:12px;background:rgba(15,23,42,0.95);border:1.5px solid rgba(56,189,248,0.45);">
            <div style="display:flex;flex-direction:column;align-items:center;gap:2px;" title="الإشعارات التي استُلمت ونزلت (يزيد)">
                <span style="min-width:34px;height:34px;padding:0 7px;border-radius:999px;background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;font-weight:900;font-size:13px;display:inline-flex;align-items:center;justify-content:center;border:2px solid #fca5a5;">${mRecNow}</span>
                <span style="font-size:10px;font-weight:900;color:#fca5a5;">استلمنا ↗</span>
            </div>
            <div style="display:flex;flex-direction:column;align-items:center;gap:2px;" title="المتبقي في الطابور الجاري نزوله (ينقص حتى 0)">
                <span style="min-width:44px;height:34px;padding:0 9px;border-radius:999px;background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff;font-weight:900;font-size:13.5px;display:inline-flex;align-items:center;justify-content:center;border:2px solid #7dd3fc;">${centerRem}</span>
                <span style="font-size:10px;font-weight:900;color:#7dd3fc;">متبقي ↘${centerTot > 0 ? ' من ' + centerTot : ''}</span>
            </div>
            <div style="display:flex;flex-direction:column;align-items:center;gap:2px;" title="الإشعارات التي انعكست للقنوات (يزيد)">
                <span style="min-width:34px;height:34px;padding:0 7px;border-radius:999px;background:linear-gradient(135deg,#22c55e,#15803d);color:#fff;font-weight:900;font-size:13px;display:inline-flex;align-items:center;justify-content:center;border:2px solid #86efac;">${mSentNow}</span>
                <span style="font-size:10px;font-weight:900;color:#86efac;">عكسنا ↗</span>
            </div>
        </div>`;
        const rowsHtml = liveQueueBatches.length ? liveQueueBatches.slice(0, 8).map(b => {
            const isAct = b.status === 'processing' && Number(b.remaining || 0) > 0;
            const stBadge = isAct
                ? `<span style="padding:1px 7px;border-radius:999px;background:rgba(245,158,11,0.28);border:1px solid #fbbf24;color:#fde68a;font-size:0.70rem;font-weight:900;">⏳ شغال (متبقي ${b.remaining})</span>`
                : `<span style="padding:1px 7px;border-radius:999px;background:rgba(16,185,129,0.24);border:1px solid #34d399;color:#a7f3d0;font-size:0.70rem;font-weight:900;">✅ اكتمل</span>`;
            const pct = b.total_sent > 0 ? Math.min(100, Math.round((Number(b.processed || 0) / Number(b.total_sent)) * 100)) : 100;
            return `<div style="background:rgba(30,41,59,0.75);border:1px solid ${isAct ? '#fbbf24' : 'rgba(56,189,248,0.32)'};border-radius:10px;padding:7px 9px;margin-bottom:6px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:4px;">
                    <strong style="font-size:0.84rem;color:#f8fafc;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">👤 ${String(b.customer_name || 'عميل واتساب').replace(/</g,'&lt;')}</strong>
                    ${stBadge}
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:6px;font-size:0.74rem;font-weight:900;">
                    <span style="color:#7dd3fc;">أرسل: ${b.total_sent}</span>
                    <span style="color:#34d399;">نزل سليم: ${b.valid_count}</span>
                    ${Number(b.duplicate_count || 0) > 0 ? `<span style="color:#fca5a5;">مكرر: ${b.duplicate_count}</span>` : ''}
                    ${Number(b.unclear_count || 0) > 0 ? `<span style="color:#fde047;">تدقيق: ${b.unclear_count}</span>` : ''}
                    ${isAct ? `<span style="color:#fb923c;">متبقي: ${b.remaining}</span>` : ''}
                </div>
                <div style="margin-top:5px;height:5px;border-radius:999px;background:rgba(15,23,42,0.9);overflow:hidden;"><div style="width:${pct}%;height:100%;background:${isAct ? 'linear-gradient(90deg,#f59e0b,#10b981)' : '#10b981'};"></div></div>
            </div>`;
        }).join('') : `<div style="text-align:center;padding:12px 6px;color:#94a3b8;font-size:0.80rem;font-weight:800;">لا توجد دفعات واتساب نشطة الآن — بانتظار الترحيل حالياً: <strong style="color:#fde047;">${pendingNow}</strong></div>`;
        pop.innerHTML = `<div style="display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(148,163,184,0.25);padding-bottom:7px;margin-bottom:8px;">
            <strong style="font-size:0.88rem;color:#7dd3fc;">📬 ميزان ورادار دفعات الإشعارات</strong>
            <button type="button" id="mg-eq-close" style="background:none;border:none;color:#94a3b8;font-size:1rem;cursor:pointer;font-weight:900;">✕</button>
        </div>
        ${balanceBarHtml}
        <div>${rowsHtml}</div>
        <button type="button" id="mg-eq-open" style="width:100%;height:34px;margin-top:4px;border-radius:9px;background:linear-gradient(135deg,#0284c7,#10b981);border:1.4px solid #7dd3fc;color:#fff;font-family:inherit;font-size:0.84rem;font-weight:900;cursor:pointer;">📥 فتح شاشة ترحيل الإشعارات (${pendingNow})</button>`;
        document.body.appendChild(pop);
        pop.querySelector('#mg-eq-close').onclick = () => pop.remove();
        pop.querySelector('#mg-eq-open').onclick = () => { pop.remove(); window.openInboundReceiptsScreen(); };
    }

    function applyEnvCorner(el) {
        const hasSb = document.body && (document.body.classList.contains('has-sidebar') || !!document.querySelector('.global-sidebar'));
        el.style.top = 'auto';
        el.style.left = 'auto';
        el.style.bottom = '20px';
        el.style.right = hasSb ? '74px' : '18px';
    }

    function triggerFreshLampGlow() {
        freshGlowUntil = Date.now() + 25000; // يتوهج بقوة لمدة 25 ثانية عند الوصول ثم يعود منوراً بهدوء
        if (freshTimer) clearTimeout(freshTimer);
        freshTimer = setTimeout(() => {
            freshTimer = null;
            applyBadges();
        }, 25200);
    }

    function updateFloatingEnvelope(pendingCount) {
        if (!document.body) return;
        let el = document.getElementById('mg-floating-envelope-alert');
        if (!el) {
            el = document.createElement('div');
            el.id = 'mg-floating-envelope-alert';
            el.title = 'بريد الإشعارات الواردة — اضغط لفتح ترحيل الإشعارات';
            el.innerHTML = `<span class="mg-env-ico"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="M22 6l-10 7L2 6"/></svg></span><span class="mg-env-cnt">0</span>`;
            applyEnvCorner(el);
            el.addEventListener('click', () => {
                freshGlowUntil = 0;
                el.classList.remove('mg-env-fresh-glow');
                if (lastKnownInbound > 0) el.classList.add('mg-env-steady-lit');
                if (liveQueueBatches.length > 0 || (window._mgLiveMirrorStats && Number(window._mgLiveMirrorStats.received || 0) > 0)) toggleEnvelopeQueuePopover();
                else window.openInboundReceiptsScreen();
            });
            el.addEventListener('dblclick', () => { toggleEnvelopeQueuePopover(true); window.openInboundReceiptsScreen(); });
            document.body.appendChild(el);
        }
        applyEnvCorner(el);

        if (lastKnownInbound !== null && pendingCount > lastKnownInbound) {
            triggerFreshLampGlow();
        } else if (lastKnownInbound === null && pendingCount > 0) {
            const seenSig = sessionStorage.getItem('mg_env_seen_cnt_v1');
            if (seenSig !== String(pendingCount)) {
                sessionStorage.setItem('mg_env_seen_cnt_v1', String(pendingCount));
                triggerFreshLampGlow();
            }
        }
        lastKnownInbound = pendingCount;
        if (pendingCount > 0) sessionStorage.setItem('mg_env_seen_cnt_v1', String(pendingCount));
        else sessionStorage.removeItem('mg_env_seen_cnt_v1');

        const cntEl = el.querySelector('.mg-env-cnt');
        el.style.display = 'flex';
        if (pendingCount > 0 || liveQueueActiveRem > 0) {
            if (cntEl) {
                cntEl.textContent = liveQueueActiveRem > 0 ? `⏳${liveQueueActiveRem}` : (pendingCount > 99 ? '99+' : String(pendingCount));
                cntEl.style.display = 'inline-block';
            }
            const isFresh = (Date.now() < freshGlowUntil) || (liveQueueActiveRem > 0);
            el.classList.toggle('mg-env-fresh-glow', isFresh);
            el.classList.toggle('mg-env-steady-lit', !isFresh);
            el.classList.remove('mg-env-idle-off');
        } else {
            if (cntEl) cntEl.style.display = 'none';
            el.classList.remove('mg-env-fresh-glow', 'mg-env-steady-lit');
            el.classList.add('mg-env-idle-off');
        }
    }

    let _inboundBusy = false;
    async function pollInboundReceiptsLive() {
        if (_inboundBusy || document.hidden) return;
        _inboundBusy = true;
        try {
            const tId = getActiveTenantId();
            let json = null;
            if (typeof window.__mgFetchInboundListShared === 'function') {
                json = await window.__mgFetchInboundListShared(tId, false);
            } else {
                const c = window.__mgInboundListCache || (window.__mgInboundListCache = { ts: 0, json: null, promise: null, tid: '' });
                const keyTid = String(tId || (window.SERVER_TENANT && window.SERVER_TENANT.id) || window.INBOUND_ACTIVE_TENANT || c.tid || '').trim();
                if (c.promise && (!keyTid || !c.tid || c.tid === keyTid)) {
                    json = await c.promise;
                } else if (c.ts && (Date.now() - c.ts) < 8000 && (!keyTid || !c.tid || c.tid === keyTid)) {
                    json = c.json;
                } else {
                    c.tid = keyTid;
                    const url = 'api/inbound_receipts.php?action=list' + (keyTid ? ('&tenant_id=' + encodeURIComponent(keyTid)) : '');
                    c.promise = fetch(url, { credentials: 'same-origin' })
                        .then(r => r.ok ? r.json() : null)
                        .then(j => { c.ts = Date.now(); c.json = j; return j; })
                        .catch(() => { c.ts = Date.now(); return null; })
                        .finally(() => { c.promise = null; });
                    json = await c.promise;
                }
            }
            if (json && json.success && Array.isArray(json.data)) {
                if (json.mirror_stats) window._mgLiveMirrorStats = json.mirror_stats;
                const awaiting = json.data.filter(r =>
                    r && !((r.status === 'verified' || r.status === 'reconciled') && !!r.voucher_no)
                ).length;
                liveInboundPending = awaiting;
                applyBadges();
            }
            const qUrl = 'api/inbound_receipts.php?action=queue_status' + (tId ? ('&tenant_id=' + encodeURIComponent(tId)) : '');
            fetch(qUrl, { credentials: 'same-origin' }).then(r => r.ok ? r.json() : null).then(qj => {
                if (qj && qj.success && Array.isArray(qj.batches)) {
                    liveQueueBatches = qj.batches;
                    liveQueueActiveRem = Number(qj.active_remaining || 0);
                    applyBadges();
                    if (document.getElementById('mg-env-queue-popover')) {
                        toggleEnvelopeQueuePopover(true);
                        toggleEnvelopeQueuePopover(false);
                    }
                }
            }).catch(() => {});
        } catch (_) {}
        finally { _inboundBusy = false; }
    }

    let _unpostedBusy = false;
    async function pollUnpostedAccountsLive() {
        if (_unpostedBusy || document.hidden) return;
        _unpostedBusy = true;
        try {
            const res = await fetch('posting-accounts.php?api=fetch_all_movements', { credentials: 'same-origin' });
            if (res.ok) {
                const json = await res.json();
                if (json && json.success && json.movements) {
                    liveUnpostedAccounts = countUnpostedFromMovementMap(json.movements);
                    applyBadges();
                }
            }
        } catch (_) {}
        finally { _unpostedBusy = false; }
    }

    function syncInboundCount(cnt) {
        const n = Math.max(0, parseInt(cnt, 10) || 0);
        if (window.InboundBankakManager) window.InboundBankakManager._hasFetchedOnce = true;
        liveInboundPending = n;
        applyBadges();
    }

    let _t = null;
    function scheduleApply() {
        if (_t) return;
        _t = setTimeout(() => { _t = null; applyBadges(); }, 180);
    }

    window.MagaiesGlobalBadges = {
        computeCounts,
        applyBadges,
        syncInboundCount,
        pollInboundReceiptsLive,
        pollUnpostedAccountsLive,
        lastCounts: {}
    };

    function boot() {
        applyBadges();
        setTimeout(pollInboundReceiptsLive, 350);
        setTimeout(pollUnpostedAccountsLive, 800);
        setInterval(pollInboundReceiptsLive, 9000);
        setInterval(pollUnpostedAccountsLive, 25000);
        window.addEventListener('storage', scheduleApply);
        window.addEventListener('erpDataSynced', () => { pollUnpostedAccountsLive(); pollInboundReceiptsLive(); });
        const obs = new MutationObserver(scheduleApply);
        if (document.body) obs.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
})();
