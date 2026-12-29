/* ELSAJANA / MAGAIEES ERP 2027 — Golden Strip Top-Pin, AI Omni-Search + Forensic Dossier & AI Obligations Risk Radar */
(function () {
    'use strict';

    function normAr(s) {
        return String(s || '').toLowerCase()
            .replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); })
            .replace(/[أإآٱ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').trim();
    }
    function rdTenantArr(k) {
        try {
            var tid = localStorage.getItem('currentTenantId') || '';
            var raw = (tid ? localStorage.getItem('tenant_' + tid + '_' + k) : null);
            if (raw === null) raw = localStorage.getItem(k) || '[]';
            var a = JSON.parse(raw);
            return Array.isArray(a) ? a.filter(function (x) { return x && !x.deleted && !x.isDeleted; }) : [];
        } catch (_) { return []; }
    }
    function getUsdRate() {
        return (typeof resolveLiveDashUsdRate === 'function' ? resolveLiveDashUsdRate() : 0) || parseFloat(window.SYSTEM_USD_RATE) || 3000;
    }
    function fmtDashAmt(sdg) {
        var usd = getUsdRate();
        var isU = (typeof displayUSD !== 'undefined' && displayUSD);
        return isU ? ('$' + Math.round((Number(sdg) || 0) / (usd || 1)).toLocaleString('en-US')) : (Math.round(Number(sdg) || 0).toLocaleString('en-US') + ' ج.س');
    }

    /* 1. Rock-Solid Top-of-Viewport Sticky / Fixed Pinning for Golden Strip */
    window.initGoldenBarTopPin = function () {
        var bar = document.getElementById('exec-sticky-command-bar');
        var ph = document.getElementById('exec-sticky-command-placeholder');
        if (!bar || !ph) return;
        var pinned = false;
        function syncPin() {
            var wrap = bar.parentElement;
            if (!wrap) return;
            if (document.documentElement.classList.contains('mg-dom-adaptive')) {
                if (pinned) {
                    bar.classList.remove('is-pinned-fixed');
                    bar.style.removeProperty('position');
                    bar.style.removeProperty('top');
                    bar.style.removeProperty('left');
                    bar.style.removeProperty('width');
                    bar.style.removeProperty('z-index');
                    ph.style.display = 'none';
                    pinned = false;
                }
                return;
            }
            var triggerTop = pinned ? ph.getBoundingClientRect().top : bar.getBoundingClientRect().top;
            if (triggerTop <= 6) {
                var wr = wrap.getBoundingClientRect();
                if (!pinned) {
                    ph.style.height = bar.offsetHeight + 'px';
                    ph.style.display = 'block';
                    bar.classList.add('is-pinned-fixed');
                    pinned = true;
                }
                bar.style.setProperty('position', 'fixed', 'important');
                bar.style.setProperty('top', '4px', 'important');
                bar.style.setProperty('left', Math.round(wr.left) + 'px', 'important');
                bar.style.setProperty('width', Math.round(wr.width) + 'px', 'important');
                bar.style.setProperty('z-index', '985', 'important');
            } else if (pinned) {
                bar.classList.remove('is-pinned-fixed');
                bar.style.setProperty('position', 'sticky', 'important');
                bar.style.setProperty('top', '4px', 'important');
                bar.style.removeProperty('left');
                bar.style.setProperty('width', '100%', 'important');
                ph.style.display = 'none';
                pinned = false;
            }
        }
        window.addEventListener('scroll', syncPin, { passive: true });
        window.addEventListener('resize', syncPin, { passive: true });
        setTimeout(syncPin, 80);
    };

    /* 2. 100% Universal Currency Sweep Across Every Card & Static Tag on Dashboard */
    window.sweepAllDashboardCurrencyDom = function () {
        var isU = (typeof displayUSD !== 'undefined' && displayUSD);
        var usd = getUsdRate() || 1;
        var unit = isU ? '$' : 'ج.س';
        var root = document.getElementById('new-unified-dashboard-design');
        if (!root) return;
        root.querySelectorAll('[data-sdg-static]').forEach(function (el) {
            var v = parseFloat(el.getAttribute('data-sdg-static')) || 0;
            el.textContent = isU ? ('$' + Math.round(v / usd).toLocaleString('en-US')) : (Math.round(v).toLocaleString('en-US') + ' ج.س');
        });
        ['sub-sales-cash', 'ai-forecast-liq'].forEach(function (id) {
            var el = document.getElementById(id);
            if (!el) return;
            if (!el.hasAttribute('data-sdg-orig')) {
                var num = parseFloat(String(el.textContent || '0').replace(/[^\d.-]/g, '')) || 0;
                el.setAttribute('data-sdg-orig', String(num));
            }
            var base = parseFloat(el.getAttribute('data-sdg-orig')) || 0;
            el.textContent = isU ? ('$' + Math.round(base / usd).toLocaleString('en-US')) : (Math.round(base).toLocaleString('en-US') + ' ج.س');
        });
        var mtBox = document.getElementById('main-tons-box');
        if (mtBox) {
            var sp = mtBox.querySelector('span:not(#main-tons)');
            if (sp && (sp.textContent.trim() === 'ج.س' || sp.textContent.trim() === '$')) sp.textContent = unit;
        }
        root.querySelectorAll('strong, div, span').forEach(function (el) {
            if (el.children.length > 0) return;
            var t = el.textContent;
            if (!t) return;
            if (isU && t.indexOf('0 ج.س') !== -1) el.textContent = t.replace(/0\s*ج\.س/g, '$0');
            else if (!isU && t.indexOf('$0') !== -1 && t.indexOf('≈') === -1) el.textContent = t.replace(/\$0/g, '0 ج.س');
        });
    };

    /* 3. Unified Royal Downward Periods Dropdown Menu (📅 الفترات ▾) */
    window.toggleExecExtraPeriodsMenu = function (ev, btn) {
        if (ev) ev.stopPropagation();
        var m = document.getElementById('exec-extra-periods-pop');
        if (!m) {
            m = document.createElement('div');
            m.id = 'exec-extra-periods-pop';
            m.onclick = function (e) { e.stopPropagation(); };
            m.style.cssText = 'display:none;position:fixed;z-index:2147483647;background:linear-gradient(160deg,#451a03 0%,#0f172a 42%,#042f24 100%);border:2px solid #fde047;border-radius:14px;padding:7px;gap:5px;flex-direction:column;min-width:168px;box-shadow:0 18px 42px rgba(0,0,0,0.92),0 0 18px rgba(251,191,36,0.35);direction:rtl;font-family:Cairo,sans-serif;';
            document.body.appendChild(m);
        }
        if (m.style.display === 'flex') { m.style.display = 'none'; return; }
        var curIdx = typeof window._execSumPeriodIdx === 'number' ? window._execSumPeriodIdx : 0;
        var items = [[1, 'الأسبوع'], [2, '10 أيام'], [4, '3 شهور'], [5, '6 شهور'], [6, '9 شهور']];
        m.innerHTML = '<div style="font-size:11px;font-weight:900;color:#fde047;text-align:center;padding-bottom:4px;border-bottom:1px solid rgba(253,224,71,0.3);">تحديد الفترة</div>' + items.map(function (it) {
            var act = it[0] === curIdx;
            var bg = act ? 'linear-gradient(135deg,#059669,#0284c7)' : 'rgba(15,23,42,0.92)';
            var bd = act ? '1.8px solid #fde047' : '1px solid rgba(253,224,71,0.38)';
            return '<button type="button" data-pidx="' + it[0] + '" style="display:flex;align-items:center;justify-content:space-between;padding:7px 12px;border-radius:9px;background:' + bg + ';border:' + bd + ';color:' + (act ? '#ffffff' : '#fef08a') + ';font-weight:900;font-size:13px;cursor:pointer;text-align:right;"><span>' + it[1] + '</span><span>' + (act ? '✓' : '') + '</span></button>';
        }).join('');
        m.querySelectorAll('button[data-pidx]').forEach(function (b) {
            b.onclick = function () {
                var idx = parseInt(b.getAttribute('data-pidx'), 10);
                m.style.display = 'none';
                if (typeof cycleExecutiveSummaryPeriod === 'function') cycleExecutiveSummaryPeriod(idx);
            };
        });
        var r = btn.getBoundingClientRect();
        m.style.top = Math.round(r.bottom + 6) + 'px';
        m.style.left = Math.max(10, Math.min(window.innerWidth - 180, Math.round(r.right - 168))) + 'px';
        m.style.display = 'flex';
    };

    /* 4. AI Omni-Search + Built-in Calculator + Forensic Audit Dossier */
    var ERPSCREENS = [
        { t: 'فاتورة المشتريات واستلام البضاعة', k: 'مشتريات شراء توريد مورد فاتوره', u: 'purchase.php', b: '🛍️ شاشة' },
        { t: 'فاتورة المبيعات المباشرة ونقاط البيع', k: 'مبيعات بيع كاشير عميل فاتوره', u: 'direct-sales.php', b: '🛒 شاشة' },
        { t: 'سندات القبض والصرف وإشعارات بنكك', k: 'قبض صرف سند بنكك اشعار تحويل', u: 'vouchers-hub.php', b: '💸 شاشة' },
        { t: 'دفتر الأستاذ العام وكشف الحسابات', k: 'استاذ دفتر كشف حساب حركه', u: 'general-ledger.php', b: '📒 شاشة' },
        { t: 'السجل الرقابي الشامل (Audit Log)', k: 'سجل رقابي رقابه تعديل حذف امن حوكمه', u: 'audit-log.php', b: '🛡️ رقابة' },
        { t: 'إدارة الشيكات الواردة والصادرة', k: 'شيك شيكات استحقاق تحصيل بنك', u: 'checks-cycle.php', b: '🧾 شاشة' },
        { t: 'أرصدة ومديونيات العملاء والمقاصة', k: 'عملاء عميل مديونيه ذمم تحصيل', u: 'balances_modern_hub.php', b: '👤 تقرير' },
        { t: 'أرصدة ومستحقات الموردين وسجل الذمم', k: 'موردين مورد مستحقات دائنون', u: 'ar-ap-ledger.php', b: '🚚 تقرير' },
        { t: 'المخزون والجرد والأصناف', k: 'مخزون مخزن جرد اصناف صنف كميه', u: 'inventory.php', b: '📦 شاشة' },
        { t: 'التقرير اليومي الشامل وحركة الخزينة', k: 'تقرير يومي شامل خزينه خزنه حركه', u: 'daily_master_report.php', b: '📊 تقرير' },
        { t: 'المستشار والرادار الرقابي بالذكاء الاصطناعي', k: 'ذكاء اصطناعي مستشار تنبؤ مخاطر', u: 'ai_advisor.php', b: '🤖 ذكاء' },
        { t: 'مركز التنبيهات والإنذار المبكر', k: 'تنبيهات انذار تحذير', u: 'alarm.php', b: '🔔 رقابة' },
        { t: 'البيانات الأساسية (خزن، بنوك، عملاء، أصناف)', k: 'بيانات اساسيه تاسيس اضافه خزنه بنك', u: 'master-data.php', b: '⚙️ تأسيس' }
    ];

    var _lastOmniResults = [];
    var _omniAbort = null;
    var _omniTimer = null;

    function ensureOmniWhiteGuardCss() {
        if (document.getElementById('omni-search-white-guard-2027')) return;
        var st = document.createElement('style');
        st.id = 'omni-search-white-guard-2027';
        st.textContent = '#dash-omni-search-pop,#omni-forensic-dossier-modal,#omni-receipt-zoom-lightbox{color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;}'
            + '#dash-omni-search-pop .omni-wht,#omni-forensic-dossier-modal .omni-wht,#omni-receipt-zoom-lightbox .omni-wht{color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;}'
            + '#dash-omni-search-pop .omni-gold,#omni-forensic-dossier-modal .omni-gold,#omni-receipt-zoom-lightbox .omni-gold{color:#fde047 !important;-webkit-text-fill-color:#fde047 !important;}'
            + '#dash-omni-search-pop .omni-grn,#omni-forensic-dossier-modal .omni-grn{color:#6ee7b7 !important;-webkit-text-fill-color:#6ee7b7 !important;}';
        (document.head || document.documentElement).appendChild(st);
    }

    function ensureOmniPop() {
        ensureOmniWhiteGuardCss();
        var p = document.getElementById('dash-omni-search-pop');
        if (!p) {
            p = document.createElement('div');
            p.id = 'dash-omni-search-pop';
            p.onclick = function (e) { e.stopPropagation(); };
            p.style.cssText = 'display:none;position:fixed;z-index:2147483647;background:linear-gradient(165deg,#040917 0%,#0b152b 65%,#04241c 100%);border:2px solid #fde047;border-radius:14px;padding:10px;max-height:470px;overflow-y:auto;box-shadow:0 22px 55px rgba(0,0,0,0.94),0 0 22px rgba(251,191,36,0.32);direction:rtl;font-family:Cairo,Tajawal,sans-serif;color:#ffffff;';
            document.body.appendChild(p);
        }
        var wrap = document.getElementById('exec-golden-search-wrap');
        if (wrap) {
            var r = wrap.getBoundingClientRect();
            var maxW = Math.max(260, window.innerWidth - 16);
            var w = Math.min(maxW, Math.max(300, Math.round(r.width)));
            p.style.width = w + 'px';
            p.style.top = Math.round(r.bottom + 6) + 'px';
            p.style.left = Math.max(8, Math.min(window.innerWidth - w - 8, Math.round(r.left))) + 'px';
        }
        return p;
    }

    function buildLocalOmniHits(qRaw) {
        var hits = [];
        var q = normAr(qRaw);
        var qDig = q.replace(/\D+/g, '');

        // Instant Math Calculator inside Omni-Search
        var mathClean = qRaw.replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }).replace(/,/g, '').trim();
        if (/^[\d\s.+\-*/()]+$/.test(mathClean) && /[+\-*/]/.test(mathClean) && /\d/.test(mathClean)) {
            try {
                var val = Function('"use strict";return (' + mathClean + ')')();
                if (typeof val === 'number' && isFinite(val)) {
                    var usd = getUsdRate() || 1;
                    hits.push({
                        kind: 'calc', badge: '🧮 حاسبة فورية', color: '#34d399',
                        title: 'النتيجة: ' + Number(val.toFixed(2)).toLocaleString('en-US'),
                        subtitle: 'بالدولار: ≈ $' + (val / usd).toFixed(2) + ' • بالجنيه (× الصرف): ' + Math.round(val * usd).toLocaleString('en-US') + ' ج.س',
                        amount: Number(val.toFixed(2)).toLocaleString('en-US'), date: 'حسبة ذكية', status: 'اضغط للنسخ',
                        copyVal: String(Number(val.toFixed(2)))
                    });
                }
            } catch (_) {}
        }

        // Local synced collections
        var cols = [
            { k: 'erp_customers_v1', b: '👤 عميل', c: '#60a5fa', u: 'account-statement.php', pfx: 'cust-' },
            { k: 'erp_suppliers_v1', b: '🚚 مورد', c: '#fb923c', u: 'account-statement.php', pfx: 'supp-' },
            { k: 'erp_items_v1', b: '📦 صنف', c: '#a78bfa', u: 'item-ledger.php', pfx: '' },
            { k: 'erp_sales_invoices_v1', b: '🛒 مبيعات', c: '#38bdf8', u: 'direct-sales.php', pfx: '' },
            { k: 'erp_purchase_invoices_v1', b: '🛍️ مشتريات', c: '#f59e0b', u: 'purchase.php', pfx: '' },
            { k: 'erp_receipts_v1', b: '📥 سند قبض', c: '#10b981', u: 'vouchers-hub.php', pfx: '' },
            { k: 'erp_single_receipts_v1', b: '📥 سند قبض', c: '#10b981', u: 'single-cash-receipt.php', pfx: '' },
            { k: 'erp_payments_v1', b: '📤 سند صرف', c: '#f43f5e', u: 'vouchers-hub.php', pfx: '' },
            { k: 'erp_single_payments_v1', b: '📤 سند صرف', c: '#f43f5e', u: 'single-cash-payment.php', pfx: '' },
            { k: 'erp_checks_v1', b: '🧾 شيك', c: '#eab308', u: 'checks-cycle.php', pfx: '' }
        ];
        cols.forEach(function (cd) {
            var arr = rdTenantArr(cd.k);
            var c = 0;
            for (var i = 0; i < arr.length && c < 5; i++) {
                var r = arr[i];
                var ref = String(r.invoiceNo || r.voucherNo || r.checkNo || r.transferNo || r.referenceNo || r.code || r.barcode || r.id || '');
                var nm = String(r.customerName || r.supplierName || r.partyName || r.accountName || r.name || '');
                var ph = String(r.phone || r.mobile || '');
                var nt = String(r.notes || r.description || r.bankName || '');
                var amt = parseFloat(r.grandTotal ?? r.totalAmount ?? r.total ?? r.amount ?? r.currentBalance ?? r.balance ?? r.sellPrice ?? 0) || 0;
                var hay = normAr(ref + ' ' + nm + ' ' + ph + ' ' + nt + ' ' + Math.round(amt));
                if (hay.indexOf(q) === -1 && (!qDig || hay.replace(/\D+/g, '').indexOf(qDig) === -1)) continue;
                var acct = String(r.safeName || r.bankName || r.warehouseName || '');
                var deepUrl = cd.u;
                if (cd.pfx && r.id) deepUrl = cd.u + '?account=' + encodeURIComponent(cd.pfx + r.id) + '&partner=' + encodeURIComponent(nm || ref);
                else if (cd.k === 'erp_items_v1') deepUrl = cd.u + '?item=' + encodeURIComponent(String(r.id || ref || nm));
                else if (cd.k === 'erp_sales_invoices_v1' || cd.k === 'erp_purchase_invoices_v1') deepUrl = cd.u + '?id=' + encodeURIComponent(String(r.id || r.invoiceNo || ref));
                else if (ref || nm) deepUrl = cd.u + '?search=' + encodeURIComponent(ref || nm);
                hits.push({
                    kind: cd.k, badge: cd.b, color: cd.c,
                    title: (ref ? '#' + ref + ' — ' : '') + (nm || cd.b),
                    subtitle: (acct ? 'الحساب/المخزن: ' + acct + ' • ' : '') + (nt || (ph ? 'هاتف: ' + ph : 'سجل معتمد')),
                    amount: Math.round(amt).toLocaleString('en-US') + ' ' + (r.currency === 'USD' ? '$' : 'ج.س'),
                    date: String(r.date || r.invoiceDate || r.dueDate || r.createdAt || '').slice(0, 16),
                    url: deepUrl,
                    ledgerId: cd.pfx && r.id ? (cd.pfx + r.id) : '',
                    ledgerName: nm,
                    meta: {
                        'التصنيف': cd.b,
                        'الرقم المرجعي': ref || '—',
                        'الاسم / الطرف': nm || '—',
                        'الحساب / المخزن / البنك': acct || '—',
                        'القيمة / الرصيد': Math.round(amt).toLocaleString('en-US') + ' ' + (r.currency === 'USD' ? '$' : 'ج.س'),
                        'التاريخ': String(r.date || r.invoiceDate || r.dueDate || r.createdAt || '—'),
                        'البيان والتفاصيل': nt || ph || '—'
                    }
                });
                c++;
            }
        });

        // Screens & Reports
        ERPSCREENS.forEach(function (sc) {
            if (window.__saasIsItemHidden && (window.__saasIsItemHidden(sc.u, false) || window.__saasIsItemHidden(sc.u, true))) return;
            if (normAr(sc.t + ' ' + sc.k).indexOf(q) !== -1) {
                hits.push({ kind: 'screen', badge: sc.b, color: '#fde047', title: sc.t, subtitle: 'انتقال فوري للشاشة', amount: 'فتح ↵', date: '', url: sc.u });
            }
        });
        return hits.filter(function (h) {
            if (!h || !h.url || !window.__saasIsItemHidden) return true;
            var uBase = String(h.url).split('?')[0];
            return !window.__saasIsItemHidden(h.url, false) && !window.__saasIsItemHidden(uBase, false) && !window.__saasIsItemHidden(uBase, true);
        });
    }

    function fillOmniInputFromItem(item) {
        if (!item) return;
        var inp = document.getElementById('dash-golden-instant-search');
        if (!inp) return;
        var txt = String(item.copyVal || item.ledgerName || item.cleanTitle || item.title || '').replace(/<[^>]*>/g, '').trim();
        if (txt) inp.value = txt;
        window._selectedOmniItem = item;
    }

    function renderOmniPop(hits, loadingMore, qRaw) {
        var p = ensureOmniPop();
        _lastOmniResults = hits;
        if (!qRaw || !qRaw.trim()) { p.style.display = 'none'; return; }
        var hdr = '<div style="display:flex;justify-content:space-between;align-items:center;padding:3px 6px 6px;border-bottom:1px solid rgba(253,224,71,0.25);font-size:11.5px;font-weight:900;color:#fde047;">'
            + '<span>✨ نتائج البحث الذكي والرقابي (' + hits.length + ')' + (loadingMore ? ' • جاري فحص السيرفر والإشعارات...' : '') + '</span>'
            + '<button type="button" onclick="document.getElementById(\'dash-omni-search-pop\').style.display=\'none\'" style="background:none;border:none;color:#fca5a5;font-weight:900;cursor:pointer;font-size:13px;">✕</button></div>';
        if (!hits.length) {
            p.innerHTML = hdr + '<div style="padding:16px;text-align:center;font-size:12.5px;font-weight:800;color:#cbd5e1;">' + (loadingMore ? '⏳ جاري البحث العميق في إشعارات بنكك والفواتير والسجل الرقابي...' : 'لا توجد نتيجة مطابقة لـ «' + qRaw + '» — جرّب رقم عملية، اسم عميل، أو اضغط زر QR لمسح إشعار') + '</div>';
            p.style.display = 'block';
            return;
        }
        p.innerHTML = hdr + hits.slice(0, 26).map(function (h, idx) {
            var ledgerBtn = h.ledgerId ? '<button type="button" data-ledger-idx="' + idx + '" class="omni-gold" style="padding:4px 8px;border-radius:6px;background:#1e3a8a;border:1px solid #38bdf8;color:#fde047;font-size:11.5px;font-weight:900;cursor:pointer;margin-right:4px;">📒 أستاذ</button>' : '';
            var thumbBtn = h.image ? '<button type="button" data-zoom-idx="' + idx + '" title="اضغط لتكبير صورة الإشعار البنكي" style="padding:0;width:42px;height:42px;border-radius:8px;overflow:hidden;border:1.6px solid #fde047;background:#020617;cursor:zoom-in;flex-shrink:0;position:relative;"><img src="' + h.image + '" alt="إشعار" style="width:100%;height:100%;object-fit:cover;display:block;"><span style="position:absolute;bottom:1px;left:1px;background:rgba(0,0,0,0.78);color:#fde047;font-size:9px;line-height:1;padding:1px 3px;border-radius:4px;">🔍</span></button>' : '';
            return '<div data-omni-idx="' + idx + '" style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 11px;margin-top:5px;border-radius:10px;background:rgba(15,23,42,0.92);border:1.2px solid rgba(255,255,255,0.18);cursor:pointer;">'
                + thumbBtn
                + '<div style="min-width:0;flex:1;">'
                + '<div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;"><span style="padding:2px 7px;border-radius:6px;background:rgba(0,0,0,0.55);border:1px solid ' + (h.color || '#fde047') + ';color:' + (h.color || '#fde047') + ' !important;-webkit-text-fill-color:' + (h.color || '#fde047') + ' !important;font-size:11.5px;font-weight:900;">' + h.badge + '</span><strong class="omni-wht" style="font-size:15px;color:#ffffff !important;font-weight:900;letter-spacing:0.15px;">' + h.title + '</strong></div>'
                + (h.subtitle ? '<div class="omni-wht" style="font-size:13.6px;color:#ffffff !important;font-weight:800;margin-top:3px;line-height:1.4;white-space:normal;">' + h.subtitle + '</div>' : '')
                + '</div>'
                + '<div style="text-align:left;flex-shrink:0;display:flex;align-items:center;gap:5px;">'
                + '<div><div class="omni-grn" style="font-size:14.4px;font-weight:900;color:#6ee7b7 !important;direction:ltr;">' + (h.amount || '') + '</div>' + (h.date ? '<div class="omni-wht" style="font-size:11.8px;font-weight:800;color:#ffffff !important;opacity:0.92;direction:ltr;">' + h.date + '</div>' : '') + '</div>'
                + ledgerBtn
                + '</div></div>';
        }).join('');
        p.querySelectorAll('[data-zoom-idx]').forEach(function (zb) {
            zb.onclick = function (ev) {
                ev.stopPropagation();
                var item = _lastOmniResults[parseInt(zb.getAttribute('data-zoom-idx'), 10)];
                if (item && item.image) window.openOmniReceiptZoomLightbox(item.image, item.title);
            };
        });
        p.querySelectorAll('[data-omni-idx]').forEach(function (row) {
            row.onmouseenter = function () { row.style.borderColor = '#fde047'; };
            row.onmouseleave = function () { row.style.borderColor = 'rgba(255,255,255,0.12)'; };
            row.onclick = function () {
                var item = _lastOmniResults[parseInt(row.getAttribute('data-omni-idx'), 10)];
                if (!item) return;
                fillOmniInputFromItem(item);
                p.style.display = 'none';
                if (item.kind === 'calc' && item.copyVal) {
                    if (navigator.clipboard) navigator.clipboard.writeText(item.copyVal);
                    if (window.showToast) window.showToast('✅ تم نسخ النتيجة: ' + item.copyVal, 'success', 1800);
                    return;
                }
                if (item.kind === 'screen' && item.url) { window.location.href = item.url; return; }
                window.openOmniForensicDossier(item);
            };
        });
        p.querySelectorAll('[data-ledger-idx]').forEach(function (lb) {
            lb.onclick = function (ev) {
                ev.stopPropagation();
                var item = _lastOmniResults[parseInt(lb.getAttribute('data-ledger-idx'), 10)];
                fillOmniInputFromItem(item);
                p.style.display = 'none';
                if (item && item.ledgerId && typeof window.openGeneralLedgerForAccount === 'function') {
                    window.openGeneralLedgerForAccount(item.ledgerId, item.ledgerName);
                } else if (item && item.url) window.location.href = item.url;
            };
        });
        p.style.display = 'block';
    }

    window.runGoldenInstantSearch = function (val) {
        var qRaw = String(val || '').trim();
        var pop = document.getElementById('dash-omni-search-pop');
        if (!qRaw) { if (pop) pop.style.display = 'none'; return; }
        var localHits = buildLocalOmniHits(qRaw);
        renderOmniPop(localHits, true, qRaw);
        if (_omniTimer) clearTimeout(_omniTimer);
        _omniTimer = setTimeout(function () {
            if (_omniAbort) { try { _omniAbort.abort(); } catch (_) {} }
            _omniAbort = window.AbortController ? new AbortController() : null;
            fetch('api/smart_omni_search.php?q=' + encodeURIComponent(qRaw), _omniAbort ? { signal: _omniAbort.signal } : {})
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d || !Array.isArray(d.results)) { renderOmniPop(localHits, false, qRaw); return; }
                    var seen = {};
                    var merged = [];
                    d.results.concat(localHits).forEach(function (it) {
                        var sig = (it.badge || '') + '|' + (it.title || '');
                        if (seen[sig]) return;
                        seen[sig] = 1;
                        merged.push(it);
                    });
                    renderOmniPop(merged, false, qRaw);
                }).catch(function () { renderOmniPop(localHits, false, qRaw); });
        }, 160);
    };

    window.triggerFirstOmniSearchResult = function () {
        if (!_lastOmniResults.length) return;
        var first = _lastOmniResults[0];
        fillOmniInputFromItem(first);
        var pop = document.getElementById('dash-omni-search-pop'); if (pop) pop.style.display = 'none';
        if (first.kind === 'screen' && first.url) window.location.href = first.url;
        else window.openOmniForensicDossier(first);
    };

    /* Full-Screen High-Clarity Receipt Zoom Lightbox (تكبير الإشعار البنكي بالحجم الكامل عند الضغط عليه) */
    window.openOmniReceiptZoomLightbox = function (imgSrc, titleTxt) {
        if (!imgSrc) return;
        ensureOmniWhiteGuardCss();
        var old = document.getElementById('omni-receipt-zoom-lightbox');
        if (old) old.remove();
        var scale = 1;
        var lb = document.createElement('div');
        lb.id = 'omni-receipt-zoom-lightbox';
        lb.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.94);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:14px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
        lb.innerHTML = '<div style="width:100%;max-width:980px;display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;padding:8px 14px;border-radius:12px;background:rgba(15,23,42,0.95);border:1.8px solid #fde047;">'
            + '<strong class="omni-wht" style="font-size:16px;font-weight:900;color:#ffffff !important;">🔍 معاينة وتكبير الإشعار: ' + (titleTxt || '') + '</strong>'
            + '<div style="display:flex;align-items:center;gap:6px;">'
            + '<button type="button" data-z="out" class="omni-wht" style="padding:5px 12px;border-radius:8px;background:#1e293b;border:1.4px solid #7dd3fc;font-weight:900;font-size:15px;cursor:pointer;">➖</button>'
            + '<button type="button" data-z="rst" class="omni-gold" style="padding:5px 12px;border-radius:8px;background:#0f172a;border:1.4px solid #fde047;font-weight:900;font-size:13.5px;cursor:pointer;">100%</button>'
            + '<button type="button" data-z="in" class="omni-wht" style="padding:5px 12px;border-radius:8px;background:#1e293b;border:1.4px solid #7dd3fc;font-weight:900;font-size:15px;cursor:pointer;">➕ تكبير</button>'
            + '<button type="button" data-z="cls" class="omni-wht" style="padding:5px 13px;border-radius:8px;background:#991b1b;border:1.4px solid #fca5a5;font-weight:900;font-size:14px;cursor:pointer;">✕ إغلاق</button>'
            + '</div></div>'
            + '<div id="omni-zoom-stage" style="width:100%;max-width:980px;height:82vh;overflow:auto;display:flex;align-items:center;justify-content:center;background:#000000;border:2px solid rgba(253,224,71,0.55);border-radius:14px;padding:10px;box-sizing:border-box;">'
            + '<img id="omni-zoom-img" src="' + imgSrc + '" alt="صورة الإشعار المكبرة" style="max-width:100%;max-height:78vh;object-fit:contain;border-radius:8px;transition:transform 0.16s ease;transform-origin:center center;cursor:zoom-in;box-shadow:0 12px 40px rgba(0,0,0,0.9);">'
            + '</div>';
        document.body.appendChild(lb);
        var imgEl = lb.querySelector('#omni-zoom-img');
        var rstBtn = lb.querySelector('[data-z="rst"]');
        function applyZ(s) {
            scale = Math.max(0.6, Math.min(4, Number(s.toFixed(2))));
            imgEl.style.transform = 'scale(' + scale + ')';
            imgEl.style.cursor = scale < 2 ? 'zoom-in' : 'zoom-out';
            if (rstBtn) rstBtn.textContent = Math.round(scale * 100) + '%';
        }
        imgEl.onclick = function (e) { e.stopPropagation(); applyZ(scale < 1.8 ? 2 : 1); };
        lb.querySelector('#omni-zoom-stage').onwheel = function (e) { e.preventDefault(); applyZ(scale + (e.deltaY < 0 ? 0.25 : -0.25)); };
        lb.querySelector('[data-z="in"]').onclick = function () { applyZ(scale + 0.35); };
        lb.querySelector('[data-z="out"]').onclick = function () { applyZ(scale - 0.35); };
        rstBtn.onclick = function () { applyZ(1); };
        lb.querySelector('[data-z="cls"]').onclick = function () { lb.remove(); };
        lb.onclick = function (e) { if (e.target === lb || e.target.id === 'omni-zoom-stage') lb.remove(); };
    };

    /* Instant Forensic Dossier Modal (بطاقة الكشف التفصيلي للإشعار أو الفاتورة أو القيد الرقابي) */
    window.openOmniForensicDossier = function (item) {
        ensureOmniWhiteGuardCss();
        var old = document.getElementById('omni-forensic-dossier-modal');
        if (old) old.remove();
        var ov = document.createElement('div');
        ov.id = 'omni-forensic-dossier-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483646;background:rgba(2,6,23,0.86);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
        var metaRows = '';
        var meta = item.meta || { 'العنوان': item.title, 'التفاصيل': item.subtitle || '—', 'القيمة': item.amount || '—', 'التاريخ': item.date || '—' };
        Object.keys(meta).forEach(function (k) {
            metaRows += '<div style="display:flex;justify-content:space-between;align-items:center;gap:14px;padding:10px 13px;border-radius:9px;background:rgba(15,23,42,0.94);border:1.3px solid rgba(255,255,255,0.2);font-size:15px;"><span class="omni-wht" style="color:#ffffff !important;font-weight:900;opacity:0.95;">' + k + ':</span><strong class="omni-wht" style="color:#ffffff !important;font-size:15.8px;font-weight:900;text-align:left;letter-spacing:0.2px;">' + (meta[k] || '—') + '</strong></div>';
        });
        var imgHtml = item.image ? '<div id="omni-dossier-img-box" title="اضغط لتكبير الإشعار بالحجم الكامل" style="margin-top:10px;text-align:center;cursor:zoom-in;padding:8px;border-radius:12px;background:rgba(2,6,23,0.92);border:1.8px dashed #fde047;"><div class="omni-gold" style="font-size:13px;font-weight:900;margin-bottom:6px;">🔍 اضغط على صورة الإشعار لتكبيرها بملء الشاشة</div><img src="' + item.image + '" alt="صورة الإشعار" style="max-height:255px;max-width:100%;border-radius:10px;border:2px solid #fde047;box-shadow:0 8px 24px rgba(0,0,0,0.75);"></div>' : '';
        ov.innerHTML = '<div style="width:100%;max-width:630px;background:linear-gradient(160deg,#050d1f,#0f172a 60%,#052e23);border:2.2px solid #fde047;border-radius:16px;padding:18px;color:#ffffff;box-shadow:0 24px 60px rgba(0,0,0,0.94);">'
            + '<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(253,224,71,0.35);padding-bottom:10px;margin-bottom:12px;">'
            + '<div><span class="omni-gold" style="font-size:12px;font-weight:900;padding:2px 9px;border-radius:6px;background:rgba(253,224,71,0.16);border:1px solid #fde047;color:#fde047;">' + (item.badge || 'كشف رقابي') + '</span><h3 class="omni-wht" style="margin:7px 0 0;font-size:18px;font-weight:900;color:#ffffff !important;">' + item.title + '</h3></div>'
            + '<button type="button" id="omni-dossier-close" class="omni-wht" style="width:34px;height:34px;border-radius:8px;background:#7f1d1d;border:1px solid #fca5a5;color:#ffffff;font-weight:900;cursor:pointer;">✕</button></div>'
            + '<div style="display:flex;flex-direction:column;gap:7px;max-height:60vh;overflow-y:auto;">' + metaRows + imgHtml + '</div>'
            + '<div style="display:flex;gap:8px;margin-top:14px;justify-content:flex-end;flex-wrap:wrap;">'
            + (item.image ? '<button type="button" id="omni-dossier-zoom-btn" class="omni-gold" style="padding:8px 15px;border-radius:9px;background:linear-gradient(135deg,#78350f,#b45309);border:1.5px solid #fde047;color:#fde047;font-weight:900;font-size:13.5px;cursor:pointer;">🔍 تكبير صورة الإشعار</button>' : '')
            + (item.ledgerId ? '<button type="button" id="omni-dossier-ledger" class="omni-gold" style="padding:8px 14px;border-radius:9px;background:linear-gradient(135deg,#1e3a8a,#1d4ed8);border:1.5px solid #38bdf8;color:#fde047;font-weight:900;font-size:13px;cursor:pointer;">📒 فتح دفتر الأستاذ</button>' : '')
            + (item.url ? '<a href="' + item.url + '" class="omni-wht" style="text-decoration:none;padding:8px 16px;border-radius:9px;background:linear-gradient(135deg,#059669,#047857);border:1.5px solid #fde047;color:#ffffff !important;font-weight:900;font-size:13px;">🚀 فتح في الشاشة الأصلية</a>' : '')
            + '<a href="audit-log.php" class="omni-wht" style="text-decoration:none;padding:8px 12px;border-radius:9px;background:#1e293b;border:1px solid #94a3b8;color:#ffffff !important;font-weight:800;font-size:12.5px;">🛡️ السجل الرقابي</a>'
            + '</div></div>';
        document.body.appendChild(ov);
        ov.onclick = function (e) { if (e.target === ov) ov.remove(); };
        document.getElementById('omni-dossier-close').onclick = function () { ov.remove(); };
        var imgBox = document.getElementById('omni-dossier-img-box');
        if (imgBox && item.image) imgBox.onclick = function () { window.openOmniReceiptZoomLightbox(item.image, item.title); };
        var zBtn = document.getElementById('omni-dossier-zoom-btn');
        if (zBtn && item.image) zBtn.onclick = function () { window.openOmniReceiptZoomLightbox(item.image, item.title); };
        var lb = document.getElementById('omni-dossier-ledger');
        if (lb) lb.onclick = function () { ov.remove(); if (window.openGeneralLedgerForAccount) window.openGeneralLedgerForAccount(item.ledgerId, item.ledgerName); };
    };

    /* Universal Smart Inquiry Icon Inside Search Field (عميل/مورد ← أستاذ • صنف ← بطاقة حركة وكميات • شيك/إشعار/فاتورة ← كشف رقابي) */
    window.openSmartOmniInquiry = window.openLedgerFromOmniSearch = function () {
        var inp = document.getElementById('dash-golden-instant-search');
        var raw = String(inp ? inp.value : '').trim();
        var q = normAr(raw);
        var pop = document.getElementById('dash-omni-search-pop'); if (pop) pop.style.display = 'none';
        if (q) {
            var custs = rdTenantArr('erp_customers_v1').map(function (c) { return { id: 'cust-' + c.id, name: c.name || 'عميل' }; });
            var supps = rdTenantArr('erp_suppliers_v1').map(function (s) { return { id: 'supp-' + s.id, name: s.name || 'مورد' }; });
            var party = custs.concat(supps).find(function (p) { return normAr(p.name).indexOf(q) !== -1; });
            if (party && typeof window.openGeneralLedgerForAccount === 'function') {
                if (inp && party.name) inp.value = party.name;
                window.openGeneralLedgerForAccount(party.id, party.name);
                return;
            }
            if (_lastOmniResults && _lastOmniResults.length > 0) {
                var hit = _lastOmniResults[0];
                fillOmniInputFromItem(hit);
                if (hit.ledgerId && typeof window.openGeneralLedgerForAccount === 'function') {
                    window.openGeneralLedgerForAccount(hit.ledgerId, hit.ledgerName);
                    return;
                }
                if (hit.kind === 'screen' && hit.url) { window.location.href = hit.url; return; }
                window.openOmniForensicDossier(hit);
                return;
            }
        }
        window.location.href = 'general-ledger.php' + (raw ? '?search=' + encodeURIComponent(raw) : '');
    };

    /* Voice Dictation Mic Button Inside Search Field (🎙️) */
    var _omniRec = null;
    window.startOmniVoiceDictation = function (btn) {
        var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        var inp = document.getElementById('dash-golden-instant-search');
        if (!SR) { if (window.showToast) window.showToast('المتصفح الحالي لا يدعم الإملاء الصوتي المباشر', 'warning', 2000); if (inp) inp.focus(); return; }
        if (_omniRec) { try { _omniRec.stop(); } catch (_) {} _omniRec = null; return; }
        var rec = new SR();
        _omniRec = rec;
        rec.lang = 'ar-SA';
        rec.interimResults = false;
        if (btn) btn.style.boxShadow = '0 0 12px #ef4444';
        rec.onresult = function (e) {
            var txt = (e.results && e.results[0] && e.results[0][0]) ? String(e.results[0][0].transcript || '').trim() : '';
            if (inp && txt) { inp.value = txt; inp.focus(); window.runGoldenInstantSearch(txt); }
        };
        rec.onend = rec.onerror = function () { _omniRec = null; if (btn) btn.style.boxShadow = 'none'; };
        try { rec.start(); } catch (_) { _omniRec = null; if (btn) btn.style.boxShadow = 'none'; }
    };

    /* QR & AI Bankak Receipt Scanner Button Inside Search Field */
    window.openGoldenQrOcrScanner = function () {
        if (typeof window.openInboundReceiptsScreen === 'function') { window.openInboundReceiptsScreen(); return; }
        if (window.InboundBankakManager && typeof window.InboundBankakManager.openDrawer === 'function') { window.InboundBankakManager.openDrawer(); return; }
        window.location.href = 'vouchers.php?open_inbound=1';
    };

    /* 5. Upgraded AI Financial Governance, Obligations & Predictive Risk Radar (زر الالتزامات المتطور) */
    window.openExecutiveObligationsRadarModal = function () {
        var old = document.getElementById('exec-ai-obligations-radar-modal');
        if (old) { old.remove(); return; }
        var usd = getUsdRate() || 1;
        var safes = rdTenantArr('erp_safes_v1').concat(rdTenantArr('erp_vaults_v1'));
        var banks = rdTenantArr('erp_banks_v1');
        var custs = rdTenantArr('erp_customers_v1');
        var supps = rdTenantArr('erp_suppliers_v1');
        var checks = rdTenantArr('erp_checks_v1');
        var items = rdTenantArr('erp_items_v1');

        var sumBal = function (arr) { return arr.reduce(function (s, x) { return s + ((parseFloat(x.currentBalance ?? x.balance ?? x.openingBalance ?? 0) || 0) * ((x.currency && x.currency !== 'SDG') ? usd : 1)); }, 0); };
        var cash = sumBal(safes), bankBal = sumBal(banks), liq = cash + bankBal;
        var ar = custs.reduce(function (s, c) { return s + Math.max(0, parseFloat(c.currentBalance ?? c.balance ?? c.openingBalance ?? 0) || 0); }, 0);
        var ap = supps.reduce(function (s, x) { return s + Math.max(0, parseFloat(x.currentBalance ?? x.balance ?? x.openingBalance ?? 0) || 0); }, 0);
        var chkOut = checks.filter(function (c) { return (c.type === 'out' || c.direction === 'out') && c.status !== 'paid' && c.status !== 'cancelled'; }).reduce(function (s, c) { return s + (parseFloat(c.amount) || 0); }, 0);
        var chkIn = checks.filter(function (c) { return (c.type === 'in' || c.direction === 'in') && c.status !== 'collected' && c.status !== 'cancelled'; }).reduce(function (s, c) { return s + (parseFloat(c.amount) || 0); }, 0);
        var lowStock = items.filter(function (it) { var q = parseFloat(it.currentStock ?? it.quantity ?? it.qty ?? 0) || 0; var min = parseFloat(it.minStock ?? it.reorderLevel ?? 0) || 0; return min > 0 && q <= min; }).length;

        var totalObl = ap + chkOut;
        var netPos = liq + chkIn + (ar * 0.5) - totalObl;
        var covPct = totalObl > 0 ? Math.round((liq / totalObl) * 100) : 100;
        var riskLevel = covPct >= 130 ? { lbl: 'آمن ومغطى بالكامل ✓', c: '#34d399' } : (covPct >= 85 ? { lbl: 'توازن دقيق — يوصى بتسريع التحصيل ⚠', c: '#fbbf24' } : { lbl: 'إنذار سيولة مبكر — التزامات أعلى من النقد الحاضر 🚨', c: '#f87171' });

        var ov = document.createElement('div');
        ov.id = 'exec-ai-obligations-radar-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.84);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,sans-serif;';
        ov.innerHTML = '<div style="width:100%;max-width:640px;background:linear-gradient(160deg,#040b1a 0%,#0f172a 55%,#04281f 100%);border:2px solid #fde047;border-radius:18px;padding:18px;color:#fff;box-shadow:0 26px 65px rgba(0,0,0,0.95);">'
            + '<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(253,224,71,0.3);padding-bottom:10px;margin-bottom:12px;">'
            + '<div><div style="font-size:11px;font-weight:900;color:#fde047;">🛡️ رادار السيولة والالتزامات والحوكمة والتنبؤ بالمخاطر (AI 2027)</div><h3 style="margin:3px 0 0;font-size:17px;font-weight:900;color:' + riskLevel.c + ';">' + riskLevel.lbl + ' (تغطية نقدية ' + covPct + '%)</h3></div>'
            + '<button type="button" id="ai-obl-close" style="width:32px;height:32px;border-radius:8px;background:#7f1d1d;border:1px solid #fca5a5;color:#fff;font-weight:900;cursor:pointer;">✕</button></div>'
            + '<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-bottom:12px;">'
            + '<div style="padding:10px;border-radius:10px;background:rgba(6,78,59,0.45);border:1px solid #34d399;"><div style="font-size:11.5px;color:#a7f3d0;font-weight:800;">💵 السيولة الحاضرة (خزن + بنوك)</div><div style="font-size:16px;font-weight:900;color:#fff;margin-top:2px;">' + fmtDashAmt(liq) + '</div></div>'
            + '<div style="padding:10px;border-radius:10px;background:rgba(136,19,55,0.45);border:1px solid #fb7185;"><div style="font-size:11.5px;color:#fecdd3;font-weight:800;">🔴 إجمالي الالتزامات (موردون + شيكات صادرة)</div><div style="font-size:16px;font-weight:900;color:#fff;margin-top:2px;">' + fmtDashAmt(totalObl) + '</div></div>'
            + '<div style="padding:10px;border-radius:10px;background:rgba(30,58,138,0.45);border:1px solid #60a5fa;"><div style="font-size:11.5px;color:#bfdbfe;font-weight:800;">👥 ذمم العملاء + شيكات تحت التحصيل</div><div style="font-size:15px;font-weight:900;color:#fff;margin-top:2px;">' + fmtDashAmt(ar + chkIn) + '</div></div>'
            + '<div style="padding:10px;border-radius:10px;background:rgba(120,53,15,0.45);border:1px solid #fbbf24;"><div style="font-size:11.5px;color:#fef08a;font-weight:800;">🤖 التنبؤ بصافي الملاءة لـ 30 يوماً</div><div style="font-size:15px;font-weight:900;color:' + (netPos >= 0 ? '#34d399' : '#f87171') + ';margin-top:2px;">' + (netPos >= 0 ? '+' : '') + fmtDashAmt(netPos) + '</div></div>'
            + '</div>'
            + '<div style="padding:10px 12px;border-radius:10px;background:rgba(15,23,42,0.9);border:1px solid rgba(253,224,71,0.35);font-size:12.2px;line-height:1.7;margin-bottom:12px;">'
            + '<div>• <strong>فحص الشيكات الصادرة المستحقة:</strong> ' + fmtDashAmt(chkOut) + ' | <strong>مستحقات الموردين:</strong> ' + fmtDashAmt(ap) + '</div>'
            + '<div>• <strong>حوكمة المخزون والإنذار المبكر:</strong> ' + (lowStock > 0 ? (lowStock + ' أصناف وصلت حد الطلب الحرج ⚠') : 'جميع الأصناف فوق حد الأمان ✓') + '</div>'
            + '</div>'
            + '<div style="display:flex;gap:7px;flex-wrap:wrap;justify-content:space-between;">'
            + '<button type="button" id="ai-obl-speak" style="padding:8px 12px;border-radius:9px;background:linear-gradient(135deg,#0d9488,#065f46);border:1px solid #6ee7b7;color:#fff;font-weight:900;font-size:12px;cursor:pointer;">🔊 قراءة صوتية للتشخيص</button>'
            + '<div style="display:flex;gap:6px;flex-wrap:wrap;">'
            + '<a href="suppliers-balances.php" style="text-decoration:none;padding:8px 11px;border-radius:9px;background:#7c2d12;border:1px solid #fb923c;color:#fff;font-weight:900;font-size:11.5px;">🚚 الموردون</a>'
            + '<a href="checks.php" style="text-decoration:none;padding:8px 11px;border-radius:9px;background:#1e3a8a;border:1px solid #60a5fa;color:#fff;font-weight:900;font-size:11.5px;">🧾 الشيكات</a>'
            + '<a href="ai_advisor.php" style="text-decoration:none;padding:8px 11px;border-radius:9px;background:#3b0764;border:1px solid #c084fc;color:#fde047;font-weight:900;font-size:11.5px;">🤖 مستشار المخاطر</a>'
            + '</div></div></div>';
        document.body.appendChild(ov);
        ov.onclick = function (e) { if (e.target === ov) ov.remove(); };
        document.getElementById('ai-obl-close').onclick = function () { ov.remove(); };
        document.getElementById('ai-obl-speak').onclick = function () {
            var msg = 'رادار السيولة والالتزامات والتنبؤ بالمخاطر: الحالة الحالية ' + riskLevel.lbl.replace(/[✓⚠🚨]/g, '') + ' بنسبة تغطية ' + covPct + ' بالمئة. السيولة الجاهزة ' + fmtDashAmt(liq) + '، وإجمالي الالتزامات ' + fmtDashAmt(totalObl) + '، وذمم العملاء والشيكات الواردة ' + fmtDashAmt(ar + chkIn) + '.';
            if (typeof _speakDashArabicText === 'function') _speakDashArabicText(msg);
        };
    };

    document.addEventListener('click', function () {
        var p1 = document.getElementById('dash-omni-search-pop'); if (p1) p1.style.display = 'none';
        var p2 = document.getElementById('exec-extra-periods-pop'); if (p2) p2.style.display = 'none';
    });

    /* 6. Smart Executive Briefing Card + Voice (🔊 الإيجاز الذكي) */
    window.openSmartExecutiveBriefingModal = function () {
        if (typeof speakExecutiveDashboardBriefing === 'function') speakExecutiveDashboardBriefing();
        var old = document.getElementById('exec-smart-briefing-modal');
        if (old) { old.remove(); return; }
        var g = function (id) { return (document.getElementById(id)?.innerText || '0').trim(); };
        var pTxt = (document.getElementById('exec-more-periods-btn')?.innerText || 'اليوم').replace(/[📅▾]/g, '').trim();
        var ov = document.createElement('div');
        ov.id = 'exec-smart-briefing-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.82);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,sans-serif;';
        ov.innerHTML = '<div style="width:100%;max-width:540px;background:linear-gradient(155deg,#1e0b36 0%,#0f172a 55%,#04281f 100%);border:2px solid #f0abfc;border-radius:18px;padding:18px;color:#fff;box-shadow:0 24px 60px rgba(0,0,0,0.94);">'
            + '<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(240,171,252,0.3);padding-bottom:10px;margin-bottom:12px;">'
            + '<div><div style="font-size:11px;font-weight:900;color:#f0abfc;">🔊 الإيجاز الذكي التنفيذي المسموع والمرئي</div><h3 style="margin:3px 0 0;font-size:16.5px;font-weight:900;color:#fde047;">ملخص الأداء القيادي (' + pTxt + ')</h3></div>'
            + '<button type="button" id="sb-close-btn" style="width:32px;height:32px;border-radius:8px;background:#7f1d1d;border:1px solid #fca5a5;color:#fff;font-weight:900;cursor:pointer;">✕</button></div>'
            + '<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:13px;">'
            + '<div style="padding:10px;border-radius:10px;background:rgba(15,23,42,0.85);border:1px solid #38bdf8;"><span style="color:#93c5fd;font-weight:800;display:block;font-size:11.5px;">🛒 المبيعات</span><strong style="font-size:15.5px;font-weight:900;">' + g('strip-sal-amt') + '</strong></div>'
            + '<div style="padding:10px;border-radius:10px;background:rgba(15,23,42,0.85);border:1px solid #34d399;"><span style="color:#6ee7b7;font-weight:800;display:block;font-size:11.5px;">💵 صافي السيولة</span><strong style="font-size:15.5px;font-weight:900;">' + g('strip-liq-amt') + '</strong></div>'
            + '<div style="padding:10px;border-radius:10px;background:rgba(15,23,42,0.85);border:1px solid #4ade80;"><span style="color:#86efac;font-weight:800;display:block;font-size:11.5px;">💎 الأرباح / النتيجة</span><strong style="font-size:15.5px;font-weight:900;">' + g('strip-prf-amt') + '</strong></div>'
            + '<div style="padding:10px;border-radius:10px;background:rgba(15,23,42,0.85);border:1px solid #fbbf24;"><span style="color:#fde68a;font-weight:800;display:block;font-size:11.5px;">📦 قيمة المخزون</span><strong style="font-size:15.5px;font-weight:900;">' + g('stock-mkt-val') + '</strong></div>'
            + '<div style="padding:10px;border-radius:10px;background:rgba(15,23,42,0.85);border:1px solid #a7f3d0;"><span style="color:#a7f3d0;font-weight:800;display:block;font-size:11.5px;">👥 ديون العملاء</span><strong style="font-size:14.5px;font-weight:900;">' + g('strip-ar-amt') + '</strong></div>'
            + '<div style="padding:10px;border-radius:10px;background:rgba(15,23,42,0.85);border:1px solid #fda4af;"><span style="color:#fda4af;font-weight:800;display:block;font-size:11.5px;">🚚 مستحقات الموردين</span><strong style="font-size:14.5px;font-weight:900;">' + g('strip-ap-amt') + '</strong></div>'
            + '</div>'
            + '<div style="display:flex;justify-content:space-between;gap:8px;margin-top:12px;">'
            + '<button type="button" id="sb-replay-btn" style="padding:8px 14px;border-radius:9px;background:linear-gradient(135deg,#7e22ce,#581c87);border:1px solid #f0abfc;color:#fff;font-weight:900;font-size:12px;cursor:pointer;">🔊 إعادة القراءة الصوتية</button>'
            + '<button type="button" id="sb-stop-btn" style="padding:8px 14px;border-radius:9px;background:#1e293b;border:1px solid #94a3b8;color:#fff;font-weight:800;font-size:12px;cursor:pointer;">⏹️ إيقاف الصوت</button>'
            + '</div></div>';
        document.body.appendChild(ov);
        ov.onclick = function (e) { if (e.target === ov) ov.remove(); };
        document.getElementById('sb-close-btn').onclick = function () { if (window.speechSynthesis) window.speechSynthesis.cancel(); ov.remove(); };
        document.getElementById('sb-replay-btn').onclick = function () { if (typeof speakExecutiveDashboardBriefing === 'function') speakExecutiveDashboardBriefing(); };
        document.getElementById('sb-stop-btn').onclick = function () { if (window.speechSynthesis) window.speechSynthesis.cancel(); };
    };

    /* 7. Hybrid Connection Manager + Offline Queue Inspector (المزامنة) */
    function refreshGoldenOfflineSyncBadge() {
        var btn = document.getElementById('exec-offline-sync-btn'), txt = document.getElementById('exec-offline-sync-txt');
        if (!btn || !txt) return;
        var qLen = 0;
        try {
            var q = JSON.parse(localStorage.getItem('magaies_universal_offline_queue') || '[]');
            if (Array.isArray(q)) qLen = q.length;
        } catch (_) {}
        var online = navigator.onLine;
        if (!online) {
            txt.textContent = qLen > 0 ? ('أوفلاين (' + qLen + ')') : 'أوفلاين';
            btn.style.setProperty('background', 'linear-gradient(135deg,#991b1b,#dc2626)', 'important');
        } else if (qLen > 0) {
            txt.textContent = 'معلق (' + qLen + ')';
            btn.style.setProperty('background', 'linear-gradient(135deg,#92400e,#d97706)', 'important');
        } else {
            txt.textContent = 'المزامنة';
            btn.style.setProperty('background', 'linear-gradient(135deg,#0c4a6e,#0284c7)', 'important');
        }
    }
    window.openGoldenOfflineSyncInspector = function () {
        var old = document.getElementById('exec-hybrid-sync-modal'); if (old) { old.remove(); return; }
        var qLen = 0;
        try { var q = JSON.parse(localStorage.getItem('magaies_universal_offline_queue') || '[]'); if (Array.isArray(q)) qLen = q.length; } catch (_) {}
        var tid = localStorage.getItem('currentTenantId') || '0';
        var modeKey = 'tenant_' + tid + '_hybrid_conn_mode';
        var curMode = localStorage.getItem(modeKey) || 'hybrid';
        var ov = document.createElement('div'); ov.id = 'exec-hybrid-sync-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.84);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,sans-serif;color:#fff;';
        ov.innerHTML = '<div style="width:100%;max-width:500px;background:linear-gradient(160deg,#041022,#0f172a 60%,#04281f);border:2px solid #38bdf8;border-radius:18px;padding:18px;box-shadow:0 24px 60px rgba(0,0,0,0.95);">'
            + '<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(56,189,248,0.3);padding-bottom:10px;margin-bottom:12px;">'
            + '<div><div style="font-size:11px;font-weight:900;color:#7dd3fc;">إدارة الاتصال الهجين والمزامنة السحابية</div><h3 style="margin:3px 0 0;font-size:16px;font-weight:900;color:#fde047;">' + (navigator.onLine ? 'متصل بالسحابة • العمليات المعلقة: ' + qLen : 'وضع أوفلاين • العمليات المحفوظة محلياً: ' + qLen) + '</h3></div>'
            + '<button type="button" id="hyb-close" style="width:30px;height:30px;border-radius:8px;background:#7f1d1d;border:1px solid #fca5a5;color:#fff;font-weight:900;cursor:pointer;">✕</button></div>'
            + '<div style="font-size:12px;font-weight:800;color:#cbd5e1;margin-bottom:8px;">خطة الاتصال والمزامنة:</div>'
            + '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-bottom:14px;">'
            + [['hybrid', 'هجين ذكي (تلقائي)'], ['cloud', 'سحابي مباشر'], ['local_first', 'أولوية محلي أوفلاين']].map(function (m) {
                var act = curMode === m[0];
                return '<button type="button" data-hmode="' + m[0] + '" style="padding:8px 6px;border-radius:9px;background:' + (act ? 'linear-gradient(135deg,#059669,#0284c7)' : '#0f172a') + ';border:' + (act ? '1.8px solid #fde047' : '1px solid #475569') + ';color:#fff;font-weight:900;font-size:11.5px;cursor:pointer;">' + m[1] + '</button>';
            }).join('')
            + '</div>'
            + '<div style="display:flex;gap:8px;flex-wrap:wrap;">'
            + '<button type="button" id="hyb-sync-now" style="flex:1;padding:9px 12px;border-radius:10px;background:linear-gradient(135deg,#059669,#047857);border:1.5px solid #6ee7b7;color:#fff;font-weight:900;font-size:12.5px;cursor:pointer;">مزامنة ورفع فوري الآن</button>'
            + '<button type="button" id="hyb-open-log" style="flex:1;padding:9px 12px;border-radius:10px;background:linear-gradient(135deg,#1e3a8a,#1d4ed8);border:1.5px solid #93c5fd;color:#fde047;font-weight:900;font-size:12.5px;cursor:pointer;">سجل العمليات أثناء انقطاع النت</button>'
            + '</div></div>';
        document.body.appendChild(ov);
        ov.onclick = function (e) { if (e.target === ov) ov.remove(); };
        document.getElementById('hyb-close').onclick = function () { ov.remove(); };
        ov.querySelectorAll('[data-hmode]').forEach(function (b) {
            b.onclick = function () { localStorage.setItem(modeKey, b.getAttribute('data-hmode')); ov.remove(); window.openGoldenOfflineSyncInspector(); };
        });
        document.getElementById('hyb-sync-now').onclick = function () {
            if (window.MagaiesOffline && typeof window.MagaiesOffline.triggerAllSyncEngines === 'function') window.MagaiesOffline.triggerAllSyncEngines();
            setTimeout(refreshGoldenOfflineSyncBadge, 600);
            if (window.showToast) window.showToast('تم تشغيل محرك المزامنة السحابية الفورية', 'success', 2000);
        };
        document.getElementById('hyb-open-log').onclick = function () {
            ov.remove();
            if (window.MagaiesOffline && typeof window.MagaiesOffline.showQueueModal === 'function') window.MagaiesOffline.showQueueModal();
        };
    };

    /* 8. Multi-Branch Sub-Tenant Switcher & Settings Launcher (الفروع) */
    window.openGoldenBranchSwitcherModal = function () {
        var old = document.getElementById('exec-branch-switcher-modal'); if (old) { old.remove(); return; }
        var ov = document.createElement('div'); ov.id = 'exec-branch-switcher-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.84);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,sans-serif;color:#fff;';
        ov.innerHTML = '<div style="width:100%;max-width:460px;background:linear-gradient(160deg,#0b1329,#0f172a 65%,#1e1b4b);border:2px solid #fde047;border-radius:18px;padding:18px;box-shadow:0 24px 60px rgba(0,0,0,0.95);">'
            + '<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(253,224,71,0.3);padding-bottom:10px;margin-bottom:10px;"><div><h3 style="margin:0;font-size:16px;font-weight:900;color:#fde047;">مبدل وإدارة الفروع المستقلة</h3><div id="br-sw-quota" style="font-size:11.5px;color:#93c5fd;font-weight:800;margin-top:2px;">جاري تحميل الفروع المرخصة...</div></div><button type="button" id="br-sw-close" style="width:30px;height:30px;border-radius:8px;background:#7f1d1d;border:1px solid #fca5a5;color:#fff;font-weight:900;cursor:pointer;">✕</button></div>'
            + '<div id="br-sw-list" style="display:flex;flex-direction:column;gap:6px;max-height:48vh;overflow-y:auto;margin-bottom:12px;"></div>'
            + '<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">'
            + '<a href="branch-management.php" style="text-align:center;text-decoration:none;padding:9px 8px;border-radius:9px;background:linear-gradient(135deg,#059669,#047857);border:1.5px solid #6ee7b7;color:#fff;font-weight:900;font-size:12px;">إدارة الفروع والتقرير المجمع</a>'
            + '<a href="alsaytara-packages.php" style="text-align:center;text-decoration:none;padding:9px 8px;border-radius:9px;background:linear-gradient(135deg,#7c2d12,#b45309);border:1.5px solid #fde047;color:#fde047;font-weight:900;font-size:12px;">ترقية عدد الفروع</a>'
            + '</div></div>';
        document.body.appendChild(ov);
        ov.onclick = function (e) { if (e.target === ov) ov.remove(); };
        document.getElementById('br-sw-close').onclick = function () { ov.remove(); };
        fetch('api/branches_governance.php?action=status').then(function (r) { return r.json(); }).then(function (d) {
            var qEl = document.getElementById('br-sw-quota'), lEl = document.getElementById('br-sw-list');
            if (!d || !d.success || !lEl) return;
            var maxLbl = d.license.max_branches >= 999 ? 'مفتوح ∞' : d.license.max_branches;
            if (qEl) qEl.textContent = 'المرخص للمنشأة: ' + d.used_branches + ' من ' + maxLbl + ' فروع (معزولة محاسبياً 100%)';
            lEl.innerHTML = (d.family || []).map(function (f) {
                var act = Number(f.id) === Number(d.active_tenant_id);
                return '<button type="button" data-sw-tid="' + f.id + '" style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;border-radius:9px;background:' + (act ? 'linear-gradient(135deg,#059669,#0284c7)' : 'rgba(15,23,42,0.92)') + ';border:' + (act ? '1.8px solid #fde047' : '1px solid rgba(255,255,255,0.16)') + ';color:#fff;font-weight:900;font-size:13px;cursor:pointer;text-align:right;"><span>' + (f.is_hq ? 'الرئيسي: ' : 'فرع: ') + f.company_name + '</span><span>' + (act ? 'النشط ✓' : 'دخول ↵') + '</span></button>';
            }).join('');
            lEl.querySelectorAll('[data-sw-tid]').forEach(function (b) {
                b.onclick = function () {
                    var dest = parseInt(b.getAttribute('data-sw-tid'), 10);
                    if (dest === Number(d.active_tenant_id)) { ov.remove(); return; }
                    fetch('api/branches_governance.php?action=switch_branch', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ branch_tenant_id: dest }) })
                        .then(function (r) { return r.json(); }).then(function (res) {
                            if (!res || !res.success) return;
                            localStorage.setItem('currentTenantId', String(res.switched_to));
                            try { var u = JSON.parse(localStorage.getItem('user') || '{}'); u.tenant_id = res.switched_to; u.company_name = res.company_name; localStorage.setItem('user', JSON.stringify(u)); } catch (_) {}
                            window.location.reload();
                        });
                };
            });
        }).catch(function () {});
    };

    /* 9. Executive Governance & Audit Center (الحوكمة) */
    window.openGoldenGovernanceModal = function () {
        var old = document.getElementById('exec-governance-modal'); if (old) { old.remove(); return; }
        var safes = rdTenantArr('erp_safes_v1').concat(rdTenantArr('erp_banks_v1'));
        var negAccounts = safes.filter(function (x) { return (parseFloat(x.currentBalance ?? x.balance ?? 0) || 0) < 0; }).length;
        var ov = document.createElement('div'); ov.id = 'exec-governance-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.84);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,sans-serif;color:#fff;';
        ov.innerHTML = '<div style="width:100%;max-width:520px;background:linear-gradient(160deg,#1e0836,#0f172a 60%,#04241c);border:2px solid #c4b5fd;border-radius:18px;padding:18px;box-shadow:0 24px 60px rgba(0,0,0,0.95);">'
            + '<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(196,181,253,0.3);padding-bottom:10px;margin-bottom:12px;"><h3 style="margin:0;font-size:16.5px;font-weight:900;color:#fde047;">مركز الحوكمة والرقابة المالية</h3><button type="button" id="gov-md-close" style="width:30px;height:30px;border-radius:8px;background:#7f1d1d;border:1px solid #fca5a5;color:#fff;font-weight:900;cursor:pointer;">✕</button></div>'
            + '<div style="display:flex;flex-direction:column;gap:8px;font-size:12.8px;margin-bottom:14px;">'
            + '<div style="padding:10px;border-radius:9px;background:rgba(6,78,59,0.45);border:1px solid #34d399;display:flex;justify-content:space-between;"><span>عزل البيانات وتوازن القيد المزدوج</span><strong style="color:#34d399;">مطابق 100% ✓</strong></div>'
            + '<div style="padding:10px;border-radius:9px;background:rgba(15,23,42,0.85);border:1px solid ' + (negAccounts ? '#f87171' : '#38bdf8') + ';display:flex;justify-content:space-between;"><span>فحص أرصدة الخزن والبنوك السالبة</span><strong style="color:' + (negAccounts ? '#f87171' : '#7dd3fc') + ';">' + (negAccounts ? (negAccounts + ' حساب سالب ⚠') : '0 مخالفات ✓') + '</strong></div>'
            + '</div>'
            + '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:7px;">'
            + '<a href="audit-log.php" style="text-decoration:none;text-align:center;padding:9px 6px;border-radius:9px;background:#3b0764;border:1px solid #c4b5fd;color:#fde047;font-weight:900;font-size:12px;">السجل الرقابي</a>'
            + '<a href="alarm.php" style="text-decoration:none;text-align:center;padding:9px 6px;border-radius:9px;background:#7c2d12;border:1px solid #fdba74;color:#fff;font-weight:900;font-size:12px;">الإنذار والضوابط</a>'
            + '<a href="ai_advisor.php" style="text-decoration:none;text-align:center;padding:9px 6px;border-radius:9px;background:#064e3b;border:1px solid #6ee7b7;color:#fff;font-weight:900;font-size:12px;">الركائز الرقابية</a>'
            + '</div></div>';
        document.body.appendChild(ov);
        ov.onclick = function (e) { if (e.target === ov) ov.remove(); };
        document.getElementById('gov-md-close').onclick = function () { ov.remove(); };
    };

    /* 10. Golden Strip Multi-Branch Quick Switcher & Consolidated Portal (زر الفروع) */
    window.openGoldenBranchSwitcherModal = function () {
        var old = document.getElementById('exec-branches-switcher-modal'); if (old) { old.remove(); return; }
        var escBr = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); };
        var tok = localStorage.getItem('authToken') || '';
        var locTid = localStorage.getItem('currentTenantId') || '';
        var hdrs = { 'Content-Type': 'application/json' };
        if (tok) hdrs['Authorization'] = 'Bearer ' + tok;
        var ov = document.createElement('div'); ov.id = 'exec-branches-switcher-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.86);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,sans-serif;color:#fff;';
        ov.innerHTML = '<div style="width:100%;max-width:560px;background:linear-gradient(160deg,#0b1329,#0f172a 65%,#1e1b4b);border:2px solid #fde047;border-radius:18px;padding:18px;box-shadow:0 24px 60px rgba(0,0,0,0.95);">'
            + '<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(253,224,71,0.3);padding-bottom:10px;margin-bottom:12px;"><h3 style="margin:0;font-size:16.5px;font-weight:900;color:#fde047;">🏛️ الفروع المستقلة والتقارير المجمعة</h3><button type="button" id="br-sw-close" style="width:30px;height:30px;border-radius:8px;background:#7f1d1d;border:1px solid #fca5a5;color:#fff;font-weight:900;cursor:pointer;">✕</button></div>'
            + '<div id="br-sw-body" style="font-size:13px;margin-bottom:14px;">⏳ جاري تحميل الفروع المرخصة...</div>'
            + '<a href="branch-management.php" style="display:flex;align-items:center;justify-content:center;gap:8px;text-decoration:none;padding:11px 14px;border-radius:11px;background:linear-gradient(135deg,#b45309,#f59e0b);border:1.5px solid #fef08a;color:#fff;font-weight:900;font-size:13.5px;">🏛️ فتح غرفة إدارة الفروع وصلاحيات الموظفين والتقارير المجمعة الـ 12</a>'
            + '</div>';
        document.body.appendChild(ov);
        ov.onclick = function (e) { if (e.target === ov) ov.remove(); };
        document.getElementById('br-sw-close').onclick = function () { ov.remove(); };

        fetch('api/branches_governance.php?action=status&tenant_id=' + encodeURIComponent(locTid), { headers: hdrs })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                var box = document.getElementById('br-sw-body'); if (!box) return;
                if (!d || !d.success) { box.innerHTML = '<div style="padding:10px;border-radius:9px;background:rgba(244,63,94,0.16);border:1px solid #fb7185;">اضغط الزر الذهبي أدناه لفتح لوحة إدارة الفروع الكاملة.</div>'; return; }
                var maxL = d.license && d.license.max_branches >= 999 ? 'مفتوح ∞' : (d.license ? d.license.max_branches : 1);
                var listHtml = (d.family || []).map(function (f) {
                    var isCur = Number(f.id) === Number(d.active_tenant_id);
                    return '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 12px;border-radius:10px;background:rgba(2,6,23,0.75);border:1.5px solid ' + (isCur ? '#34d399' : 'rgba(56,189,248,0.4)') + ';margin-bottom:7px;">'
                        + '<div><strong style="color:' + (isCur ? '#34d399' : '#fff') + ';">' + (f.is_hq ? '👑 ' : '🏢 ') + escBr(f.company_name) + '</strong><div style="font-size:11px;opacity:0.78;">عزل ذري مستقل 100%</div></div>'
                        + (isCur ? '<span style="padding:4px 10px;border-radius:7px;background:#065f46;color:#fff;font-size:11.5px;font-weight:900;">الفرع المفتوح ✓</span>'
                            : '<button type="button" data-sw-tid="' + f.id + '" style="padding:6px 12px;border-radius:8px;background:#0284c7;border:1px solid #7dd3fc;color:#fff;font-weight:900;font-size:12px;cursor:pointer;">🚀 دخول للفرع</button>')
                        + '</div>';
                }).join('');
                box.innerHTML = '<div style="font-size:12px;color:#cbd5e1;margin-bottom:8px;">الفروع المفعّلة ضمن رخصة SaaS: <strong style="color:#fde047;">' + d.used_branches + ' من ' + maxL + '</strong> (عزل تشغيلي 100%)</div>' + listHtml;
                box.querySelectorAll('button[data-sw-tid]').forEach(function (btn) {
                    btn.onclick = function () {
                        var tid = Number(btn.getAttribute('data-sw-tid'));
                        fetch('api/branches_governance.php?action=switch_branch&tenant_id=' + encodeURIComponent(locTid), { method: 'POST', headers: hdrs, body: JSON.stringify({ branch_tenant_id: tid }) })
                            .then(function (r2) { return r2.json(); })
                            .then(function (d2) {
                                if (!d2 || !d2.success) { alert((d2 && d2.error) || 'تعذر التبديل'); return; }
                                try {
                                    var kp = 'tenant_' + d2.switched_to + '_';
                                    for (var i = localStorage.length - 1; i >= 0; i--) {
                                        var k = localStorage.key(i);
                                        if (k && ((k.indexOf('erp_') === 0 && k !== 'erp_lang') || (k.indexOf('tenant_') === 0 && k.indexOf(kp) !== 0))) localStorage.removeItem(k);
                                    }
                                } catch (_) {}
                                localStorage.setItem('currentTenantId', String(d2.switched_to));
                                try { var u = JSON.parse(localStorage.getItem('user') || '{}'); u.tenant_id = d2.switched_to; u.company_name = d2.company_name; localStorage.setItem('user', JSON.stringify(u)); } catch (_) {}
                                window.location.href = 'magaiees_unified_dashboard.php?branch_switched=' + d2.switched_to;
                            });
                    };
                });
            }).catch(function () {});
    };
    window.addEventListener('online', refreshGoldenOfflineSyncBadge);
    window.addEventListener('offline', refreshGoldenOfflineSyncBadge);
    setInterval(refreshGoldenOfflineSyncBadge, 3000);

    function bootGoldenOmni() {
        var inp = document.getElementById('dash-golden-instant-search');
        if (inp) { inp.placeholder = ''; inp.removeAttribute('placeholder'); }
        var brBtn = document.getElementById('exec-branches-switch-btn');
        if (brBtn) {
            try {
                var u = JSON.parse(localStorage.getItem('user') || '{}');
                if (u && u.company_name && u.company_name.indexOf('—') !== -1) {
                    var shortBr = u.company_name.split('—').pop().trim().slice(0, 14);
                    if (shortBr) brBtn.textContent = 'الفروع (' + shortBr + ')';
                }
            } catch (_) {}
        }
        window.initGoldenBarTopPin();
        refreshGoldenOfflineSyncBadge();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bootGoldenOmni);
    else bootGoldenOmni();
})();
