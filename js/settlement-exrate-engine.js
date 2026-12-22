// MAGAIEES ERP - Unified Per-Row Exchange Rate, Silent Governance & Compact Toolbar Engine (All 4 Financial Screens)
(function () {
    if (window.MagaiesSettlementEngine) return;

    const AMT_SELECTORS = [
        '#pay-cash-amount', '.bt-amount-input', '.ch-amount-input',
        '.tr-amount', '.ch-amount', '.cash-amount', '.row-amount-input',
        'input[id*="cash-amount"]', 'input[class*="transfer-amt"]', 'input[class*="cheque-amt"]'
    ].join(',');

    function injectStyles() {
        if (document.getElementById('mg-settlement-exrate-css')) return;
        const st = document.createElement('style');
        st.id = 'mg-settlement-exrate-css';
        st.textContent = `
            .mg-amt-exrate-wrap{display:flex;flex-direction:column;gap:2px;width:100%;min-width:0;position:relative;align-self:stretch;}
            .mg-amt-exrate-row{display:flex;align-items:stretch;gap:4px;width:100%;min-width:0;}
            .mg-exrate-cell{display:flex;flex-direction:column;align-items:stretch;justify-content:flex-start;width:100%;min-width:0;position:relative;}
            .mg-row-exrate-inp{-webkit-appearance:none;-moz-appearance:textfield;appearance:textfield;width:100%;min-width:0;padding:0 4px;border-radius:7px;background:rgba(15,23,42,0.92);border:1.6px solid rgba(251,191,36,0.52);color:#fbbf24;font-weight:900;font-size:1.05rem;text-align:center;outline:none;box-sizing:border-box;flex-shrink:0;font-family:'Tajawal','Cairo',sans-serif;font-variant-numeric:tabular-nums;}
            .mg-amt-exrate-row .mg-row-exrate-inp{width:74px;min-width:64px;max-width:82px;}
            .mg-row-exrate-inp::-webkit-outer-spin-button,.mg-row-exrate-inp::-webkit-inner-spin-button{-webkit-appearance:none;margin:0;display:none;}
            .mg-row-exrate-inp[data-custom-rate="1"]{border-color:#f59e0b;background:linear-gradient(135deg,#451a03,#78350f);color:#fde047;}
            .mg-row-exrate-eq{display:none;font-size:0.92rem !important;font-weight:900 !important;color:#fde047 !important;-webkit-text-fill-color:#fde047 !important;background:rgba(15,23,42,0.9);border:1px solid rgba(250,204,21,0.52);border-radius:5px;margin-top:2px;text-align:center;line-height:1.25;direction:ltr;white-space:nowrap;padding:2px 4px;letter-spacing:0.15px;overflow:hidden;text-overflow:ellipsis;}
            .mg-hdr-exrate{font-size:0.75rem;font-weight:900;text-align:center;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
            .payment-toggles{display:flex !important;gap:5px !important;flex-wrap:wrap;align-items:center;}
            .payment-toggles .pay-toggle-btn{font-size:0.86rem !important;padding:6px 11px !important;border-radius:16px !important;gap:4px !important;line-height:1.2 !important;white-space:nowrap;}
        `;
        (document.head || document.documentElement).appendChild(st);
    }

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

    function formatCleanNum(n, maxDec = 2) {
        const rounded = Math.round((Number(n) || 0) * Math.pow(10, maxDec)) / Math.pow(10, maxDec);
        const hasFrac = Math.abs(rounded - Math.round(rounded)) > 0.0001;
        return rounded.toLocaleString('en-US', {
            minimumFractionDigits: hasFrac ? 2 : 0,
            maximumFractionDigits: maxDec
        });
    }

    function isRowActive(amtEl) {
        if (!amtEl || amtEl.offsetParent === null) return false;
        const cashSec = amtEl.closest('#pay-cash-section');
        if (cashSec && getComputedStyle(cashSec).display === 'none') return false;
        const bankSec = amtEl.closest('#pay-bank-section');
        if (bankSec && getComputedStyle(bankSec).display === 'none') return false;
        const chSec = amtEl.closest('#pay-cheque-section');
        if (chSec && getComputedStyle(chSec).display === 'none') return false;
        return true;
    }

    function getComputedTotals() {
        const base = getBaseRate();
        const cur = getHeaderCurrency();
        let totalLocal = 0, totalForeign = 0, customCount = 0;
        const rows = [];
        document.querySelectorAll('input.mg-row-exrate-inp').forEach(r => {
            const amtEl = r._linkedAmtEl;
            if (!isRowActive(amtEl)) return;
            const amt = parseVal(amtEl.value);
            if (amt <= 0) return;
            const rt = parseVal(r.value) || base;
            const isCustom = r.dataset.customRate === '1' && Math.abs(rt - base) > 0.001;
            if (isCustom) customCount++;
            if (cur === 'USD') {
                const loc = amt * rt;
                totalForeign += amt;
                totalLocal += loc;
                rows.push({ amount: amt, local: loc, foreign: amt, rate: rt, isCustom });
            } else {
                const fr = rt > 0 ? (amt / rt) : 0;
                totalLocal += amt;
                totalForeign += fr;
                rows.push({ amount: amt, local: amt, foreign: fr, rate: rt, isCustom });
            }
        });
        const weightedRate = totalForeign > 0 ? (totalLocal / totalForeign) : base;
        return {
            totalLocal,
            totalForeign,
            customCount,
            hasCustomRates: customCount > 0,
            baseRate: base,
            weightedRate,
            currency: cur,
            rows
        };
    }

    function syncHeaderForeignTotal() {
        const oldBar = document.getElementById('mg-exrate-gov-summary');
        if (oldBar) oldBar.style.display = 'none'; // الحوكمة تعمل في الخلفية فقط
        const totals = getComputedTotals();
        window._mgLastGovernanceAudit = totals;
        const eqEl = document.getElementById('amount-foreign');
        if (!eqEl || totals.rows.length === 0) return;
        const targetVal = totals.hasCustomRates
            ? totals.totalForeign
            : (totals.baseRate > 0 ? (totals.totalLocal / totals.baseRate) : 0);
        const formatted = formatCleanNum(targetVal, 2);
        if (eqEl.value !== formatted) {
            eqEl.value = formatted;
            if (typeof window.adjustAmountFontSize === 'function') try { window.adjustAmountFontSize(eqEl); } catch (_) {}
            if (typeof window.updateLiveTafqeetAndBalances === 'function') try { window.updateLiveTafqeetAndBalances(); } catch (_) {}
        }
    }

    function updateRowComputedBadge(amtEl, rateInp, badgeEl) {
        const amt = parseVal(amtEl.value);
        const rate = parseVal(rateInp.value) || getBaseRate();
        const cur = getHeaderCurrency();
        const isCustom = rateInp.dataset.customRate === '1';
        amtEl.dataset.rowExRate = String(rate);
        if (badgeEl) {
            if (amt <= 0 || rate <= 0) {
                badgeEl.textContent = '';
                badgeEl.style.display = 'none';
            } else {
                const eq = cur === 'USD' ? (amt * rate) : (amt / rate);
                amtEl.dataset.rowForeignAmt = String(Math.round(eq * 100) / 100);
                badgeEl.textContent = cur === 'USD'
                    ? (`${formatCleanNum(eq, 0)} ج.س`)
                    : (`$${formatCleanNum(eq, 2)}`);
                badgeEl.style.display = 'block';
                badgeEl.style.color = '#fde047';
                badgeEl.style.borderColor = isCustom ? '#34d399' : 'rgba(250,204,21,0.55)';
            }
        }
        syncHeaderForeignTotal();
    }

    function syncRateHeight(amtEl, rateInp) {
        if (!amtEl || !rateInp) return;
        if (rateInp.closest('.mg-exrate-cell')) {
            rateInp.style.removeProperty('height');
            return;
        }
        const rectH = Math.round(amtEl.getBoundingClientRect().height || 0);
        if (rectH > 20) rateInp.style.height = rectH + 'px';
    }

    function ensureGridHeader(container) {
        if (!container) return;
        container.setAttribute('data-mg-has-exrate', '1');
        const hdr = container.querySelector('.payment-row-headers');
        if (!hdr || hdr.querySelector('.mg-hdr-exrate')) return;
        const div = document.createElement('div');
        div.className = 'mg-hdr-exrate';
        div.textContent = 'الصرف';
        const firstDiv = hdr.firstElementChild;
        if (firstDiv && firstDiv.style && firstDiv.style.color) {
            div.style.color = firstDiv.style.color;
        }
        hdr.insertBefore(div, hdr.firstChild);
    }

    function attachRateToInput(amtEl) {
        if (!amtEl || amtEl.dataset.mgExrateBound === '1') return;
        if (amtEl.closest('#financial-ocr-review-modal') || amtEl.type === 'hidden') return;
        amtEl.dataset.mgExrateBound = '1';

        const parent = amtEl.parentElement;
        if (!parent) return;

        const rateInp = document.createElement('input');
        rateInp.type = 'text';
        rateInp.inputMode = 'decimal';
        rateInp.autocomplete = 'off';
        rateInp.className = 'mg-row-exrate-inp';
        const rowWrapSaved = amtEl.closest('.transfer-row, .cheque-row');
        const savedRowRate = parseFloat(rowWrapSaved?.dataset?.savedExrate || '0');
        if (savedRowRate > 1) {
            rateInp.value = String(Math.round(savedRowRate * 100) / 100);
            rateInp.dataset.customRate = '1';
        } else {
            rateInp.value = String(Math.round(getBaseRate() * 100) / 100);
        }
        rateInp.placeholder = 'الصرف';
        rateInp.title = 'سعر الصرف الخاص بهذه الحركة (يرث السعر الرئيسي تلقائياً)';
        rateInp._linkedAmtEl = amtEl;

        const badge = document.createElement('div');
        badge.className = 'mg-row-exrate-eq';

        const gridContainer = amtEl.closest('#transfers-container, #cheques-container, #bank-transfers-list, #cheques-list, #pay-cash-section');
        const isGridRow = Boolean(
            gridContainer && (
                parent.classList.contains('pay-top-grid') ||
                (parent.classList.contains('payment-row-item') && gridContainer.id === 'pay-cash-section')
            )
        );

        if (isGridRow) {
            // عمود «الصرف» مستقل تماماً قبل حقل المبلغ حتى يحافظ المبلغ على 100% من مساحته وارتفاعه الأصلي
            const cell = document.createElement('div');
            cell.className = 'mg-exrate-cell';
            cell.appendChild(rateInp);
            cell.appendChild(badge);
            parent.insertBefore(cell, amtEl);
            ensureGridHeader(gridContainer);
        } else {
            const wrap = document.createElement('div');
            wrap.className = 'mg-amt-exrate-wrap';
            const row = document.createElement('div');
            row.className = 'mg-amt-exrate-row';
            parent.insertBefore(wrap, amtEl);
            amtEl.style.flex = '1';
            amtEl.style.minWidth = '0';
            row.appendChild(rateInp);
            row.appendChild(amtEl);
            wrap.appendChild(row);
            wrap.appendChild(badge);
            syncRateHeight(amtEl, rateInp);
            requestAnimationFrame(() => syncRateHeight(amtEl, rateInp));
        }

        const recalc = () => updateRowComputedBadge(amtEl, rateInp, badge);
        amtEl.addEventListener('input', recalc);
        amtEl.addEventListener('change', recalc);
        rateInp.addEventListener('input', () => {
            rateInp.value = rateInp.value.replace(/[^0-9.]/g, '').replace(/(\..*)\./g, '$1');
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
            if (typeof window.recalcPaymentSummary === 'function') try { window.recalcPaymentSummary(); } catch (_) {}
        });
        recalc();
    }

    function syncAllInheritedRates() {
        const base = Math.round(getBaseRate() * 100) / 100;
        document.querySelectorAll('input.mg-row-exrate-inp').forEach(inp => {
            if (inp.dataset.customRate !== '1') {
                inp.value = String(base);
                const amtEl = inp._linkedAmtEl;
                const badge = inp.closest('.mg-exrate-cell, .mg-amt-exrate-wrap')?.querySelector('.mg-row-exrate-eq');
                if (amtEl) updateRowComputedBadge(amtEl, inp, badge);
            }
        });
        syncHeaderForeignTotal();
    }

    function injectReturnTo3ColButton() {
        const toolbars = document.querySelectorAll('.payment-toggles');
        toolbars.forEach(tb => {
            if (tb.querySelector('.mg-btn-return-3col')) return;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pay-toggle-btn mg-btn-return-3col';
            btn.title = 'العودة إلى الشاشة الثلاثية لمراجعة أو تعديل آخر دفعة إشعارات';
            btn.style.cssText = 'background:linear-gradient(135deg,rgba(245,158,11,0.28),rgba(217,119,6,0.38));border:1.5px solid #fbbf24;color:#fde047;border-radius:16px;font-size:0.86rem;font-weight:900;padding:6px 11px;cursor:pointer;display:flex;align-items:center;white-space:nowrap;';
            btn.textContent = 'الشاشة الثلاثية';
            btn.onclick = () => {
                if (window.FinancialOCR && typeof window.FinancialOCR.reopenLastBatch === 'function') {
                    window.FinancialOCR.reopenLastBatch();
                } else if (typeof window.showToast === 'function') {
                    window.showToast('افتح إشعاراً أولاً عبر المسح أو ربط الجوال ثم يمكنك العودة إليه من هنا.', 'info');
                }
            };
            tb.appendChild(btn);
        });
    }

    function scanAndBind() {
        injectStyles();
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
        syncHeaderForeignTotal,
        getBaseRate,
        getComputedTotals,
        getGovernanceAudit() { return getComputedTotals(); },
        getRowRatesSnapshot() { return getComputedTotals().rows; }
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
