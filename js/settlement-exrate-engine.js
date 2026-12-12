// MAGAIEES ERP - Unified Per-Row Exchange Rate, Governance & 3-Col Return Engine (All 4 Financial Screens)
(function () {
    if (window.MagaiesSettlementEngine) return;

    const AMT_SELECTORS = [
        '#pay-cash-amount', '.bt-amount-input', '.ch-amount-input',
        '.tr-amount', '.ch-amount', '.cash-amount', '.row-amount-input',
        'input[id*="cash-amount"]', 'input[class*="transfer-amt"]', 'input[class*="cheque-amt"]'
    ].join(',');

    function getHeaderRateEl() {
        return document.getElementById('exchange-rate')
            || document.getElementById('hdr-exchange-rate')
            || document.getElementById('inv-exchange-rate')
            || document.querySelector('input[id$="exchange-rate"]');
    }

    function getHeaderCurrency() {
        const el = document.getElementById('currency') || document.getElementById('hdr-currency') || document.getElementById('inv-currency');
        const v = String(el?.value || el?.dataset?.currency || el?.textContent || 'SDG').toUpperCase();
        if (v.includes('USD') || v.includes('$')) return 'USD';
        if (v.includes('SAR') || v.includes('ريال')) return 'SAR';
        if (v.includes('EGP') || v.includes('مصري')) return 'EGP';
        return 'SDG';
    }

    function getBaseRate() {
        const el = getHeaderRateEl();
        const raw = el ? parseFloat(String(el.value || '').replace(/,/g, '')) : 0;
        if (raw > 0) return raw;
        const sys = parseFloat(window.SYSTEM_USD_RATE || (typeof window.getExchangeRateForCurrency === 'function' ? window.getExchangeRateForCurrency('USD') : 0) || 0);
        return sys > 0 ? sys : 1;
    }

    function parseVal(v) {
        const n = parseFloat(String(v || '').replace(/[^\d.-]/g, ''));
        return isNaN(n) ? 0 : n;
    }

    function updateRowComputedBadge(amtEl, rateInp, badgeEl) {
        const amt = parseVal(amtEl.value);
        const rate = parseVal(rateInp.value) || getBaseRate();
        const cur = getHeaderCurrency();
        const isCustom = rateInp.dataset.customRate === '1';
        rateInp.style.borderColor = isCustom ? '#f59e0b' : 'rgba(251,191,36,0.45)';
        rateInp.style.background = isCustom ? 'linear-gradient(135deg,#451a03,#78350f)' : 'rgba(15,23,42,0.92)';
        rateInp.style.color = isCustom ? '#fde047' : '#fbbf24';
        amtEl.dataset.rowExRate = String(rate);
        if (!badgeEl) return;
        if (amt <= 0 || rate <= 0) { badgeEl.textContent = ''; badgeEl.style.display = 'none'; return; }
        const eq = cur === 'USD' ? (amt * rate) : (amt / rate);
        const eqStr = cur === 'USD'
            ? (`${Math.round(eq).toLocaleString('en-US')} ج.س`)
            : (`$${eq.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`);
        badgeEl.textContent = (isCustom ? '⚡ خاص: ' : '≈ ') + eqStr;
        badgeEl.style.display = 'block';
        badgeEl.style.color = isCustom ? '#fde047' : '#7dd3fc';
        updateGovernanceSummaryBar();
    }

    function updateGovernanceSummaryBar() {
        const rates = Array.from(document.querySelectorAll('input.mg-row-exrate-inp'));
        if (!rates.length) return;
        const base = getBaseRate();
        const cur = getHeaderCurrency();
        let totalOrig = 0, totalConv = 0, customCount = 0;
        rates.forEach(r => {
            const amtEl = r._linkedAmtEl;
            if (!amtEl || amtEl.offsetParent === null) return;
            const a = parseVal(amtEl.value);
            if (a <= 0) return;
            const rt = parseVal(r.value) || base;
            if (r.dataset.customRate === '1' && Math.abs(rt - base) > 0.001) customCount++;
            totalOrig += a;
            totalConv += (cur === 'USD' ? (a * rt) : (a / rt));
        });
        let bar = document.getElementById('mg-exrate-gov-summary');
        const host = document.getElementById('unified-total-box') || document.getElementById('payment-panel') || document.querySelector('.payment-details-card');
        if (!host) return;
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'mg-exrate-gov-summary';
            bar.style.cssText = 'display:none;margin:6px 0;padding:7px 12px;border-radius:10px;background:linear-gradient(135deg,rgba(120,53,15,0.45),rgba(15,23,42,0.92));border:1.5px solid #f59e0b;color:#fef3c7;font-size:0.84rem;font-weight:900;direction:rtl;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;';
            host.insertAdjacentElement('afterbegin', bar);
        }
        if (customCount > 0 && totalOrig > 0) {
            const avgRate = cur === 'USD' ? (totalConv / totalOrig) : (totalOrig / totalConv);
            const convLbl = cur === 'USD'
                ? (`${Math.round(totalConv).toLocaleString('en-US')} ج.س`)
                : (`$${totalConv.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`);
            bar.style.display = 'flex';
            bar.innerHTML = `<span>🛡️ حوكمة تعدد أسعار الصرف: تم تخصيص سعر خاص لـ <b style="color:#fde047;">${customCount}</b> حركة</span><span>المعادل الدقيق المجمع: <b dir="ltr" style="color:#34d399;font-size:0.98rem;">${convLbl}</b> • المتوسط المرجح: <b dir="ltr" style="color:#7dd3fc;">${avgRate.toFixed(2)}</b></span>`;
        } else {
            bar.style.display = 'none';
        }
    }

    function attachRateToInput(amtEl) {
        if (!amtEl || amtEl.dataset.mgExrateBound === '1') return;
        if (amtEl.closest('#financial-ocr-review-modal') || amtEl.type === 'hidden') return;
        amtEl.dataset.mgExrateBound = '1';

        const parent = amtEl.parentElement;
        if (!parent) return;

        const wrap = document.createElement('div');
        wrap.className = 'mg-amt-exrate-wrap';
        wrap.style.cssText = 'display:flex;flex-direction:column;gap:2px;width:100%;min-width:0;position:relative;';

        const row = document.createElement('div');
        row.style.cssText = 'display:flex;align-items:center;gap:4px;width:100%;min-width:0;';

        const rateInp = document.createElement('input');
        rateInp.type = 'number';
        rateInp.step = 'any';
        rateInp.className = 'mg-row-exrate-inp';
        rateInp.value = String(Math.round(getBaseRate() * 100) / 100);
        rateInp.placeholder = 'الصرف';
        rateInp.title = 'سعر الصرف الخاص بهذه الحركة (يرث السعر الأساسي تلقائياً — عدّله لتخصيص هذا الإشعار فقط)';
        rateInp.style.cssText = 'width:70px;min-width:64px;max-width:78px;height:40px;padding:0 4px;border-radius:7px;background:rgba(15,23,42,0.92);border:1.4px solid rgba(251,191,36,0.45);color:#fbbf24;font-weight:900;font-size:0.86rem;text-align:center;outline:none;box-sizing:border-box;flex-shrink:0;';
        rateInp._linkedAmtEl = amtEl;

        const badge = document.createElement('div');
        badge.className = 'mg-row-exrate-eq';
        badge.style.cssText = 'display:none;font-size:0.7rem;font-weight:900;text-align:center;line-height:1.15;direction:ltr;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';

        parent.insertBefore(wrap, amtEl);
        amtEl.style.flex = '1';
        amtEl.style.minWidth = '0';
        row.appendChild(amtEl);
        row.appendChild(rateInp);
        wrap.appendChild(row);
        wrap.appendChild(badge);

        const recalc = () => updateRowComputedBadge(amtEl, rateInp, badge);
        amtEl.addEventListener('input', recalc);
        amtEl.addEventListener('change', recalc);
        rateInp.addEventListener('input', () => {
            const curVal = parseVal(rateInp.value);
            const base = getBaseRate();
            rateInp.dataset.customRate = (curVal > 0 && Math.abs(curVal - base) > 0.001) ? '1' : '0';
            recalc();
            if (typeof window.recalcPaymentSummary === 'function') try { window.recalcPaymentSummary(); } catch (_) {}
            if (typeof window.onPaymentAmountInput === 'function') try { window.onPaymentAmountInput(); } catch (_) {}
        });
        rateInp.addEventListener('dblclick', () => {
            rateInp.value = String(Math.round(getBaseRate() * 100) / 100);
            rateInp.dataset.customRate = '0';
            recalc();
        });
        recalc();
    }

    function syncAllInheritedRates() {
        const base = Math.round(getBaseRate() * 100) / 100;
        document.querySelectorAll('input.mg-row-exrate-inp').forEach(inp => {
            if (inp.dataset.customRate !== '1') {
                inp.value = String(base);
                const amtEl = inp._linkedAmtEl;
                const badge = inp.closest('.mg-amt-exrate-wrap')?.querySelector('.mg-row-exrate-eq');
                if (amtEl) updateRowComputedBadge(amtEl, inp, badge);
            }
        });
    }

    function injectReturnTo3ColButton() {
        const toolbars = document.querySelectorAll('.payment-toggles');
        toolbars.forEach(tb => {
            if (tb.querySelector('.mg-btn-return-3col')) return;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pay-toggle-btn mg-btn-return-3col';
            btn.title = 'العودة فوراً إلى الشاشة الثلاثية لمراجعة أو تعديل آخر دفعة إشعارات';
            btn.style.cssText = 'background:linear-gradient(135deg,rgba(245,158,11,0.28),rgba(217,119,6,0.38));border:1.6px solid #fbbf24;color:#fde047;border-radius:20px;font-size:1.05rem;font-weight:900;padding:8px 14px;cursor:pointer;display:flex;align-items:center;gap:6px;white-space:nowrap;box-shadow:0 4px 14px rgba(245,158,11,0.28);';
            btn.innerHTML = '<span>↩️</span> الشاشة الثلاثية';
            btn.onclick = () => {
                if (window.FinancialOCR && typeof window.FinancialOCR.reopenLastBatch === 'function') {
                    window.FinancialOCR.reopenLastBatch();
                } else if (typeof window.showToast === 'function') {
                    window.showToast('ℹ️ افتح إشعاراً أولاً عبر المسح أو ربط الجوال ثم يمكنك العودة إليه من هنا.', 'info');
                }
            };
            tb.appendChild(btn);
        });
    }

    function scanAndBind() {
        document.querySelectorAll(AMT_SELECTORS).forEach(attachRateToInput);
        injectReturnTo3ColButton();
    }

    function init() {
        scanAndBind();
        const hdr = getHeaderRateEl();
        if (hdr && !hdr.dataset.mgSyncBound) {
            hdr.dataset.mgSyncBound = '1';
            ['input', 'change'].forEach(ev => hdr.addEventListener(ev, syncAllInheritedRates));
            setInterval(() => {
                const v = String(getBaseRate());
                if (hdr.dataset._lastSeenRate !== v) {
                    hdr.dataset._lastSeenRate = v;
                    syncAllInheritedRates();
                }
            }, 900);
        }
        const obs = new MutationObserver(() => scanAndBind());
        if (document.body) obs.observe(document.body, { childList: true, subtree: true });
    }

    window.MagaiesSettlementEngine = {
        scanAndBind,
        syncAllInheritedRates,
        getBaseRate,
        getRowRatesSnapshot() {
            return Array.from(document.querySelectorAll('input.mg-row-exrate-inp')).map(r => ({
                amount: parseVal(r._linkedAmtEl?.value),
                rate: parseVal(r.value) || getBaseRate(),
                isCustom: r.dataset.customRate === '1'
            })).filter(x => x.amount > 0);
        }
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
