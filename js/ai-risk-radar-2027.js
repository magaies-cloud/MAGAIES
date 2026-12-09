/**
 * 🛡️ MAGAIES AI RISK RADAR 2027 (رادار المخاطر الاستباقي — تكلفة الإحلال بالدولار وكشف الشذوذ)
 * Exposes window.MagaiesRiskRadar:
 *   - checkSaleReplacementCost(items, currentUsdRate)
 *   - checkTransactionAnomaly(docType, payload)
 *   - guardBeforeSave(type, payload)
 */
(function (root) {
    'use strict';

    const LOG_KEY = 'magaies_risk_radar_log_v1';
    const RECENT_TXN_MEM = [];

    function num(v) {
        if (v === null || v === undefined || v === '') return 0;
        if (typeof v === 'number') return Number.isFinite(v) ? v : 0;
        const n = parseFloat(String(v).replace(/,/g, '').trim());
        return Number.isFinite(n) ? n : 0;
    }

    function readScopedList(baseKey) {
        try {
            const tk = typeof root.getTenantKey === 'function' ? root.getTenantKey(baseKey) : baseKey;
            const raw = root.localStorage.getItem(tk) ?? root.localStorage.getItem(baseKey) ?? '[]';
            const parsed = JSON.parse(raw);
            const arr = Array.isArray(parsed) ? parsed : Object.values(parsed || {});
            return arr.filter(x => x && !x.deleted && !x.isDeleted && !x.is_deleted);
        } catch (_) {
            return [];
        }
    }

    function readSettings() {
        try {
            const tk = typeof root.getTenantKey === 'function' ? root.getTenantKey('erp_settings_v1') : 'erp_settings_v1';
            return JSON.parse(root.localStorage.getItem(tk) || root.localStorage.getItem('erp_settings_v1') || '{}') || {};
        } catch (_) {
            return {};
        }
    }

    function isAdminUser() {
        try {
            if (root.MagaieesPermissions && typeof root.MagaieesPermissions.isCurrentUserAdmin === 'function') {
                return !!root.MagaieesPermissions.isCurrentUserAdmin();
            }
            const u = JSON.parse(root.localStorage.getItem('user') || root.localStorage.getItem('currentUser') || '{}');
            const role = String(u.role || u.roleName || '').trim().toLowerCase();
            return ['admin', 'manager', 'owner', 'superadmin', 'مدير', 'مدير النظام', 'مدير نظام عام'].includes(role);
        } catch (_) {
            return false;
        }
    }

    function getCurrentUsdRate(explicitRate) {
        const er = num(explicitRate);
        if (er > 1) return er;
        try {
            const hdr = root.document && root.document.getElementById && root.document.getElementById('hdr-exchange-rate');
            if (hdr && num(hdr.value) > 1) return num(hdr.value);
            if (typeof root.getExchangeRateForCurrency === 'function') {
                const r = num(root.getExchangeRateForCurrency('USD'));
                if (r > 1) return r;
            }
            const s = readSettings();
            if (num(s.usdRate || s.exchangeRate || s.rateUsd) > 1) return num(s.usdRate || s.exchangeRate || s.rateUsd);
        } catch (_) {}
        return 6000;
    }

    function buildItemCatalogIndex() {
        const map = new Map();
        const items = readScopedList('erp_items_v1');
        for (const it of items) {
            const keys = [it.id, it.itemId, it.code, it.sku, it.barcode, it.name].map(k => String(k || '').trim().toLowerCase()).filter(Boolean);
            for (const k of keys) if (!map.has(k)) map.set(k, it);
        }
        return map;
    }

    function logRiskEvent(event) {
        try {
            const arr = JSON.parse(root.localStorage.getItem(LOG_KEY) || '[]');
            arr.unshift(Object.assign({ ts: new Date().toISOString() }, event));
            if (arr.length > 80) arr.length = 80;
            root.localStorage.setItem(LOG_KEY, JSON.stringify(arr));
        } catch (_) {}
    }

    /**
     * 1. FX Replacement Cost Guard
     * Compares each sale line unit price against (lastPurchaseUsdCost * currentUsdRate) or lastPurchaseCost.
     */
    function checkSaleReplacementCost(items, currentUsdRate, invoiceCurrency = 'SDG') {
        const rate = getCurrentUsdRate(currentUsdRate);
        const cur = String(invoiceCurrency || 'SDG').toUpperCase();
        const catalog = buildItemCatalogIndex();
        const violations = [];
        let totalLossSdg = 0;

        for (const line of (Array.isArray(items) ? items : [])) {
            if (!line) continue;
            const qty = num(line.quantity ?? line.qty ?? 0);
            if (qty <= 0) continue;

            const lookupKeys = [line.itemId, line.id, line.code, line.itemName, line.name]
                .map(k => String(k || '').trim().toLowerCase()).filter(Boolean);
            let master = null;
            for (const k of lookupKeys) {
                if (catalog.has(k)) { master = catalog.get(k); break; }
            }

            const usdCost = num(
                line.lastPurchaseUsdCost ?? line.purchasePriceUsd ?? line.costUsd ??
                (master && (master.lastPurchaseUsdCost ?? master.purchasePriceUsd ?? master.costUsd ?? master.lastCostUsd))
            );
            const localCost = num(
                line.lastPurchaseCost ?? line.lastPurchasePrice ?? line.costPrice ?? line.cost ??
                (master && (master.lastPurchaseCost ?? master.lastPurchasePrice ?? master.costPrice ?? master.purchasePrice ?? master.cost))
            );

            let replacementSdg = 0;
            let basis = 'local';
            if (usdCost > 0) {
                replacementSdg = usdCost * rate;
                basis = 'fx_usd';
            } else if (localCost > 0) {
                replacementSdg = localCost;
                basis = 'local_cost';
            }
            if (replacementSdg <= 0) continue;

            let unitSellRaw = num(line.unitPrice ?? line.price ?? line.sellingPrice ?? 0);
            const lineDiscAmt = num(line.discountAmount ?? line.discount ?? 0);
            const lineDiscPct = num(line.discountPercent ?? 0);
            let effectiveUnitSell = unitSellRaw;
            if (lineDiscPct > 0 && lineDiscPct <= 100) effectiveUnitSell = unitSellRaw * (1 - lineDiscPct / 100);
            else if (lineDiscAmt > 0 && qty > 0 && lineDiscAmt < unitSellRaw * qty) effectiveUnitSell = unitSellRaw - (lineDiscAmt / qty);

            const sellSdg = (cur === 'USD' || cur === '$') ? (effectiveUnitSell * rate) : effectiveUnitSell;
            if (sellSdg + 0.01 < replacementSdg) {
                const lossPerUnit = replacementSdg - sellSdg;
                const lineLoss = lossPerUnit * qty;
                totalLossSdg += lineLoss;
                violations.push({
                    itemId: line.itemId || (master && master.id) || '',
                    itemName: line.itemName || line.name || (master && master.name) || 'صنف',
                    qty,
                    sellPriceSdg: Math.round(sellSdg * 100) / 100,
                    replacementCostSdg: Math.round(replacementSdg * 100) / 100,
                    lastPurchaseUsdCost: usdCost,
                    usdRate: rate,
                    basis,
                    lossPerUnitSdg: Math.round(lossPerUnit * 100) / 100,
                    totalLossSdg: Math.round(lineLoss * 100) / 100
                });
            }
        }

        const critical = violations.length > 0;
        return {
            ok: !critical,
            critical,
            usdRate: rate,
            totalLossSdg: Math.round(totalLossSdg * 100) / 100,
            violations,
            message: critical
                ? `🚨 بيع بأقل من تكلفة الإحلال (${violations.length} صنف) — خسارة متوقعة ${Math.round(totalLossSdg).toLocaleString('en-US')} ج.س بسعر صرف ${rate.toLocaleString('en-US')}`
                : ''
        };
    }

    /**
     * 2. Transaction Anomaly Detector
     * Checks: duplicate 5-min amount+party, excessive discount (>25% or setting cap),
     *         unusual round-number spike, and out-of-hours edits.
     */
    function checkTransactionAnomaly(docType, payload = {}) {
        const type = String(docType || 'generic').toLowerCase();
        const settings = readSettings();
        const alerts = [];
        const nowMs = payload.nowMs ? Number(payload.nowMs) : Date.now();
        const amountSdg = num(payload.amountSdg ?? payload.grandTotal ?? payload.amountLocal ?? payload.amount ?? 0);
        const partyId = String(payload.partyId ?? payload.customerId ?? payload.toAccount ?? payload.supplierId ?? '').trim().toLowerCase();
        const partyName = String(payload.partyName ?? payload.customerName ?? payload.toAccountName ?? '').trim();
        const currentDocId = String(payload.docId ?? payload.invoiceNo ?? payload.voucherNo ?? '').trim();

        // A. Duplicate amount + party within last 5 minutes (300,000 ms)
        if (amountSdg > 0 && partyId && !payload.isEdit) {
            const tableKey = (type === 'sale' || type === 'sales')
                ? 'erp_sales_v1'
                : (type === 'payment' || type === 'single_payment' ? 'erp_single_payments_v1' : 'erp_single_receipts_v1');
            const history = [...RECENT_TXN_MEM, ...readScopedList(tableKey)];
            let dupHit = null;
            for (const h of history) {
                if (!h) continue;
                const hId = String(h.invoiceNo ?? h.voucherNo ?? h.id ?? '').trim();
                if (currentDocId && hId && hId === currentDocId) continue;
                const hParty = String(h.partyId ?? h.customerId ?? h.customer ?? h.toAccount ?? h.supplierId ?? '').trim().toLowerCase();
                if (!hParty || hParty !== partyId) continue;
                const hAmt = num(h.amountSdg ?? h.grandTotal ?? h.amountLocal ?? h.amount ?? 0);
                if (Math.abs(hAmt - amountSdg) > 0.01) continue;
                const tsRaw = h.savedAtMs || h.timestamp || h.createdAt || h.created_at || h.updatedAt;
                const tsMs = typeof tsRaw === 'number' ? tsRaw : (tsRaw ? Date.parse(String(tsRaw)) : NaN);
                if (Number.isFinite(tsMs) && (nowMs - tsMs) >= 0 && (nowMs - tsMs) <= 5 * 60 * 1000) {
                    dupHit = { ref: hId || 'سند حديث', secsAgo: Math.max(1, Math.round((nowMs - tsMs) / 1000)) };
                    break;
                }
            }
            if (dupHit) {
                alerts.push({
                    code: 'DUPLICATE_5MIN',
                    severity: 'warning',
                    title: 'تكرار محتمل خلال 5 دقائق',
                    message: `تم تسجيل نفس المبلغ (${amountSdg.toLocaleString('en-US')}) لنفس الطرف (${partyName || partyId}) قبل ${dupHit.secsAgo} ثانية (مرجع: ${dupHit.ref}).`
                });
            }
        }

        // B. Excessive Discount (> 25% or configured setting cap)
        const maxDiscCap = Math.min(25, num(settings.maxDiscountPercent) > 0 ? num(settings.maxDiscountPercent) : 25);
        const subTotal = num(payload.subTotal ?? payload.grossTotal ?? 0);
        const discAmt = num(payload.discountAmount ?? payload.discount ?? 0);
        const discPct = num(payload.discountPercent ?? (subTotal > 0 ? (discAmt / subTotal) * 100 : 0));
        if (discPct > maxDiscCap + 0.001) {
            alerts.push({
                code: 'EXCESSIVE_DISCOUNT',
                severity: 'critical',
                title: 'خصم مرتفع بشكل غير معتاد',
                message: `نسبة الخصم (${discPct.toFixed(1)}%) تتجاوز السقف الوقائي (${maxDiscCap}%).`
            });
        }

        // C. Round-number unusual spike
        if (amountSdg >= 500000 && (amountSdg % 100000 === 0)) {
            const tableKey = (type === 'sale' || type === 'sales')
                ? 'erp_sales_v1'
                : (type === 'payment' || type === 'single_payment' ? 'erp_single_payments_v1' : 'erp_single_receipts_v1');
            const recent = readScopedList(tableKey)
                .map(x => num(x.grandTotal ?? x.amountLocal ?? x.amount ?? 0))
                .filter(v => v > 0)
                .slice(-30);
            const baseline = payload.historicalAvg ? num(payload.historicalAvg) : (recent.length >= 3 ? (recent.reduce((a, b) => a + b, 0) / recent.length) : 0);
            if (baseline > 0 && amountSdg >= baseline * 5) {
                alerts.push({
                    code: 'ROUND_NUMBER_SPIKE',
                    severity: 'warning',
                    title: 'قفزة غير معتادة بمبلغ دائري',
                    message: `المبلغ الدائري (${amountSdg.toLocaleString('en-US')}) يعادل ${(amountSdg / baseline).toFixed(1)}× متوسط العمليات المعتادة (${Math.round(baseline).toLocaleString('en-US')}).`
                });
            }
        }

        // D. Out-of-hours edit on existing posted document
        if (payload.isEdit) {
            const dt = new Date(nowMs);
            const hr = Number.isInteger(payload.hourOverride) ? payload.hourOverride : dt.getHours();
            const startH = Number.isInteger(settings.businessHoursStart) ? settings.businessHoursStart : 7;
            const endH = Number.isInteger(settings.businessHoursEnd) ? settings.businessHoursEnd : 22;
            if (hr < startH || hr >= endH) {
                alerts.push({
                    code: 'OUT_OF_HOURS_EDIT',
                    severity: 'warning',
                    title: 'تعديل مستند خارج ساعات العمل الرسمية',
                    message: `يتم تعديل المستند (${currentDocId || 'حالي'}) الساعة ${String(hr).padStart(2, '0')}:00 خارج أوقات الدوام (${startH}:00 - ${endH}:00).`
                });
            }
        }

        const hasCritical = alerts.some(a => a.severity === 'critical');
        return {
            ok: alerts.length === 0,
            severity: hasCritical ? 'critical' : (alerts.length > 0 ? 'warning' : 'none'),
            alerts
        };
    }

    function showRadarModal({ critical, blockNonAdmin, title, itemsHtml, confirmText }) {
        return new Promise((resolve) => {
            if (!root.document || !root.document.body) {
                resolve(!blockNonAdmin);
                return;
            }
            const old = root.document.getElementById('mg-risk-radar-modal');
            if (old) old.remove();
            const isLight = root.document.documentElement.classList.contains('light-theme');
            const ov = root.document.createElement('div');
            ov.id = 'mg-risk-radar-modal';
            ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;display:flex;align-items:center;justify-content:center;padding:18px;background:rgba(2,6,23,0.72);backdrop-filter:blur(6px);direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
            const borderCol = critical ? '#ef4444' : '#f59e0b';
            const bg = isLight ? '#ffffff' : 'linear-gradient(155deg,#172554 0%,#0f172a 70%)';
            const txt = isLight ? '#0f172a' : '#f8fafc';
            ov.innerHTML = `
                <div style="width:min(560px,96vw);background:${bg};color:${txt};border:2.5px solid ${borderCol};border-radius:18px;padding:22px 24px;box-shadow:0 24px 60px rgba(0,0,0,0.55);">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
                        <span style="font-size:1.7rem;">${critical ? '🚨' : '⚠️'}</span>
                        <div>
                            <div style="font-size:1.18rem;font-weight:900;color:${borderCol};">${title}</div>
                            <div style="font-size:0.82rem;opacity:0.8;">رادار المخاطر الذكي الاستباقي — Al-Saytara AI Risk Radar 2027</div>
                        </div>
                    </div>
                    <div style="max-height:260px;overflow:auto;display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">${itemsHtml}</div>
                    <div style="display:flex;gap:10px;justify-content:flex-end;">
                        <button type="button" id="mg-rr-cancel" style="padding:9px 18px;border-radius:10px;border:1.5px solid #64748b;background:transparent;color:${txt};font-weight:800;cursor:pointer;font-family:inherit;">✕ إلغاء ومراجعة</button>
                        ${blockNonAdmin ? '' : `<button type="button" id="mg-rr-confirm" style="padding:9px 18px;border-radius:10px;border:none;background:${critical ? '#dc2626' : '#d97706'};color:#fff;font-weight:900;cursor:pointer;font-family:inherit;">${confirmText || '✅ اعتماد على مسؤوليتي'}</button>`}
                    </div>
                </div>`;
            root.document.body.appendChild(ov);
            const done = (val) => { ov.remove(); resolve(val); };
            const cancelBtn = ov.querySelector('#mg-rr-cancel');
            const confirmBtn = ov.querySelector('#mg-rr-confirm');
            if (cancelBtn) cancelBtn.onclick = () => done(false);
            if (confirmBtn) confirmBtn.onclick = () => done(true);
        });
    }

    /**
     * 3. Non-intrusive Pre-Save Guard Hook
     */
    async function guardBeforeSave(type, payload = {}) {
        const t = String(type || 'generic').toLowerCase();
        const reasons = [];
        let critical = false;
        let requiresAdmin = false;

        if ((t === 'sale' || t === 'sales') && Array.isArray(payload.items) && payload.items.length > 0) {
            const fxCheck = checkSaleReplacementCost(payload.items, payload.usdRate, payload.currency || 'SDG');
            if (!fxCheck.ok) {
                critical = true;
                requiresAdmin = true;
                reasons.push({ code: 'BELOW_REPLACEMENT_COST', severity: 'critical', title: 'البيع بأقل من تكلفة الإحلال (FX)', message: fxCheck.message, violations: fxCheck.violations });
            }
        }

        const anom = checkTransactionAnomaly(t, payload);
        if (!anom.ok) {
            if (anom.severity === 'critical') critical = true;
            for (const a of anom.alerts) reasons.push(a);
        }

        if (reasons.length === 0) {
            RECENT_TXN_MEM.push({
                partyId: String(payload.partyId ?? payload.customerId ?? payload.toAccount ?? '').trim().toLowerCase(),
                amountSdg: num(payload.amountSdg ?? payload.grandTotal ?? payload.amountLocal ?? payload.amount ?? 0),
                invoiceNo: payload.docId || payload.invoiceNo || payload.voucherNo || '',
                savedAtMs: Date.now()
            });
            if (RECENT_TXN_MEM.length > 40) RECENT_TXN_MEM.shift();
            return { allowed: true, overridden: false, reasons: [] };
        }

        const admin = isAdminUser();
        const blockNonAdmin = requiresAdmin && !admin;
        logRiskEvent({ type: t, docId: payload.docId || '', blocked: blockNonAdmin, admin, reasons: reasons.map(r => r.code) });

        if (payload.silent) {
            return { allowed: !blockNonAdmin && !critical, overridden: false, blocked: blockNonAdmin, reasons };
        }

        const itemsHtml = reasons.map(r => {
            const bg = r.severity === 'critical' ? 'rgba(239,68,68,0.14)' : 'rgba(245,158,11,0.14)';
            const bd = r.severity === 'critical' ? '#ef4444' : '#f59e0b';
            let sub = '';
            if (Array.isArray(r.violations) && r.violations.length) {
                sub = '<div style="margin-top:6px;font-size:0.82rem;opacity:0.95;">' + r.violations.slice(0, 5).map(v =>
                    `• <b>${v.itemName}</b>: بيع ${v.sellPriceSdg.toLocaleString('en-US')} &lt; إحلال ${v.replacementCostSdg.toLocaleString('en-US')} ج.س`
                ).join('<br>') + '</div>';
            }
            return `<div style="padding:10px 12px;border-radius:10px;background:${bg};border:1.5px solid ${bd};"><div style="font-weight:900;font-size:0.95rem;">${r.title}</div><div style="font-size:0.86rem;margin-top:3px;">${r.message}</div>${sub}</div>`;
        }).join('');

        const confirmed = await showRadarModal({
            critical,
            blockNonAdmin,
            title: blockNonAdmin ? '⛔ محظور: البيع بأقل من تكلفة الإحلال (صلاحية المدير مطلوبة)' : (critical ? '🚨 تحذير حرج — يتطلب تأكيد المدير' : '⚠️ تنبيه رادار المخاطر قبل الحفظ'),
            itemsHtml,
            confirmText: critical ? '🛡️ اعتماد استثنائي (مدير)' : '✅ متابعة الحفظ'
        });

        if (confirmed && !blockNonAdmin) {
            RECENT_TXN_MEM.push({
                partyId: String(payload.partyId ?? payload.customerId ?? payload.toAccount ?? '').trim().toLowerCase(),
                amountSdg: num(payload.amountSdg ?? payload.grandTotal ?? payload.amountLocal ?? payload.amount ?? 0),
                invoiceNo: payload.docId || payload.invoiceNo || payload.voucherNo || '',
                savedAtMs: Date.now()
            });
            return { allowed: true, overridden: true, reasons };
        }
        return { allowed: false, overridden: false, blocked: blockNonAdmin, reasons };
    }

    root.MagaiesRiskRadar = {
        version: '2027.1',
        checkSaleReplacementCost,
        checkTransactionAnomaly,
        guardBeforeSave,
        _clearRecentCache: () => { RECENT_TXN_MEM.length = 0; }
    };
})(typeof window !== 'undefined' ? window : globalThis);
