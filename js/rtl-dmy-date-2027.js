/* Universal RTL Day/Month/Year (اليوم / الشهر / السنة من اليمين لليسار) Date Governance 2027 */
(function () {
    if (window.__MAGAIES_RTL_DMY_2027__) return;
    window.__MAGAIES_RTL_DMY_2027__ = true;

    const pad2 = (n) => String(n).padStart(2, '0');

    // Format Date or ISO string as RTL DD/MM/YYYY (اليوم أولاً من اليمين ثم الشهر ثم السنة)
    window.formatRtlDmyDate = function (val) {
        if (!val) return '';
        if (val instanceof Date) {
            if (isNaN(val.getTime())) return '';
            return pad2(val.getDate()) + '\u200f/' + pad2(val.getMonth() + 1) + '\u200f/' + val.getFullYear();
        }
        const s = String(val).trim();
        const m = s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
        if (m) return pad2(m[3]) + '\u200f/' + pad2(m[2]) + '\u200f/' + m[1];
        const dt = new Date(s);
        if (!isNaN(dt.getTime())) return pad2(dt.getDate()) + '\u200f/' + pad2(dt.getMonth() + 1) + '\u200f/' + dt.getFullYear();
        return s;
    };

    // Unify Date.prototype.toLocaleDateString when called without custom weekday/month-name options
    const origToLocaleDateString = Date.prototype.toLocaleDateString;
    Date.prototype.toLocaleDateString = function (locales, options) {
        try {
            if (!isNaN(this.getTime()) && (!options || (Object.keys(options).length === 0))) {
                const dir = (typeof document !== 'undefined' && document.documentElement && document.documentElement.getAttribute('dir')) || 'rtl';
                if (dir !== 'ltr') {
                    return pad2(this.getDate()) + '\u200f/' + pad2(this.getMonth() + 1) + '\u200f/' + this.getFullYear();
                }
            }
        } catch (_) {}
        return origToLocaleDateString.apply(this, arguments);
    };

    function injectStyles() {
        if (document.getElementById('magaies-rtl-dmy-2027-css')) return;
        const st = document.createElement('style');
        st.id = 'magaies-rtl-dmy-2027-css';
        st.textContent = [
            '.magaies-rtl-dmy-wrap{position:relative !important;display:inline-flex !important;align-items:center !important;justify-content:center !important;direction:rtl !important;box-sizing:border-box !important;vertical-align:middle !important;overflow:hidden !important;}',
            '.magaies-rtl-dmy-wrap>input[type="date"].dmy-backing-input{position:absolute !important;inset:0 !important;width:100% !important;min-width:0 !important;max-width:none !important;height:100% !important;min-height:0 !important;max-height:none !important;margin:0 !important;padding:0 !important;color:transparent !important;-webkit-text-fill-color:transparent !important;caret-color:transparent !important;z-index:0 !important;pointer-events:none !important;}',
            '.magaies-rtl-dmy-wrap>input[type="date"].dmy-backing-input::-webkit-datetime-edit,.magaies-rtl-dmy-wrap>input[type="date"].dmy-backing-input::-webkit-datetime-edit-fields-wrapper,.magaies-rtl-dmy-wrap>input[type="date"].dmy-backing-input::-webkit-calendar-picker-indicator,.magaies-rtl-dmy-wrap>input[type="date"].dmy-backing-input::-webkit-inner-spin-button{opacity:0 !important;pointer-events:none !important;width:0 !important;margin:0 !important;padding:0 !important;}',
            '.magaies-rtl-dmy-fg{position:relative !important;z-index:2 !important;display:inline-flex !important;align-items:center !important;justify-content:center !important;direction:rtl !important;gap:0px !important;width:100% !important;height:100% !important;padding:0 4px !important;box-sizing:border-box !important;font-family:"Outfit","Cairo","Tajawal",sans-serif !important;font-variant-numeric:tabular-nums !important;}',
            '.magaies-rtl-dmy-fg input.dmy-seg{border:0 !important;outline:none !important;background:transparent !important;box-shadow:none !important;-webkit-box-shadow:none !important;padding:0 !important;margin:0 !important;height:100% !important;min-height:0 !important;font-family:"Outfit","Cairo",sans-serif !important;font-size:13.8px !important;font-weight:900 !important;font-variant-numeric:tabular-nums !important;text-align:center !important;direction:ltr !important;line-height:1 !important;border-radius:3px !important;}',
            '.magaies-rtl-dmy-fg input.dmy-seg:focus{background:rgba(56,189,248,0.22) !important;}',
            '.magaies-rtl-dmy-fg input.dmy-dd,.magaies-rtl-dmy-fg input.dmy-mm{width:18px !important;min-width:18px !important;max-width:19px !important;flex:0 0 18px !important;}',
            '.magaies-rtl-dmy-fg input.dmy-yyyy{width:34px !important;min-width:34px !important;max-width:36px !important;flex:0 0 34px !important;}',
            '.magaies-rtl-dmy-fg .dmy-sep{font-size:13px !important;font-weight:900 !important;opacity:0.78 !important;padding:0 0.5px !important;user-select:none !important;line-height:1 !important;}',
            '.magaies-rtl-dmy-fg button.dmy-cal-btn{border:0 !important;outline:none !important;background:transparent !important;box-shadow:none !important;padding:0 !important;margin:0 3px 0 0 !important;width:13px !important;min-width:13px !important;max-width:13px !important;height:14px !important;min-height:14px !important;flex:0 0 13px !important;display:inline-flex !important;align-items:center !important;justify-content:center !important;cursor:pointer !important;opacity:0.92 !important;}',
            '.magaies-rtl-dmy-fg button.dmy-cal-btn::before,.magaies-rtl-dmy-fg button.dmy-cal-btn::after{display:none !important;content:none !important;}',
            '.magaies-rtl-dmy-fg button.dmy-cal-btn:hover{opacity:1 !important;transform:scale(1.08) !important;}',
            '.magaies-rtl-dmy-wrap[data-dmy-tone="dark"] .dmy-seg,.magaies-rtl-dmy-wrap[data-dmy-tone="dark"] .dmy-sep{color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;}',
            '.magaies-rtl-dmy-wrap[data-dmy-tone="dark"] .dmy-seg::placeholder{color:rgba(226,232,240,0.48) !important;-webkit-text-fill-color:rgba(226,232,240,0.48) !important;font-size:10.5px !important;}',
            '.magaies-rtl-dmy-wrap[data-dmy-tone="dark"] .dmy-cal-btn{color:#7dd3fc !important;}',
            '.magaies-rtl-dmy-wrap[data-dmy-tone="light"] .dmy-seg,.magaies-rtl-dmy-wrap[data-dmy-tone="light"] .dmy-sep{color:#0f172a !important;-webkit-text-fill-color:#0f172a !important;}',
            '.magaies-rtl-dmy-wrap[data-dmy-tone="light"] .dmy-seg::placeholder{color:rgba(15,23,42,0.42) !important;-webkit-text-fill-color:rgba(15,23,42,0.42) !important;font-size:10.5px !important;}',
            '.magaies-rtl-dmy-wrap[data-dmy-tone="light"] .dmy-cal-btn{color:#334155 !important;}',
            ':root.light-theme .magaies-rtl-dmy-wrap .dmy-seg,:root.light-theme .magaies-rtl-dmy-wrap .dmy-sep{color:var(--lt-ink,#120500) !important;-webkit-text-fill-color:var(--lt-ink,#120500) !important;}',
            ':root.light-theme .magaies-rtl-dmy-wrap .dmy-cal-btn{color:var(--lt-border,#5c2808) !important;}',
            'html body #sales-top-container #invoice-info-box .group-date,html body #purchase-top-container #invoice-info-box .group-date,html body #sales-top-container #invoice-info-box .magaies-rtl-dmy-wrap,html body #purchase-top-container #invoice-info-box .magaies-rtl-dmy-wrap{width:106px !important;min-width:106px !important;max-width:106px !important;height:36px !important;min-height:36px !important;max-height:36px !important;flex:0 0 106px !important;}'
        ].join('\n');
        (document.head || document.documentElement).appendChild(st);
    }

    function detectTone(inp, wrap) {
        if (document.documentElement.classList.contains('light-theme')) return 'light';
        let el = inp;
        for (let i = 0; i < 6 && el && el !== document.documentElement; i++) {
            const bg = window.getComputedStyle(el).backgroundColor || '';
            const m = bg.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?\)/);
            if (m) {
                const a = m[4] !== undefined ? parseFloat(m[4]) : 1;
                if (a > 0.25) {
                    const lum = 0.299 * (+m[1]) + 0.587 * (+m[2]) + 0.114 * (+m[3]);
                    return lum > 145 ? 'light' : 'dark';
                }
            }
            el = el.parentElement;
        }
        return 'dark';
    }

    const protoDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');

    function upgradeDateInput(inp) {
        if (!inp || inp.dataset.rtlDmy2027 === '1' || inp.closest('.magaies-rtl-dmy-wrap')) return;
        inp.dataset.rtlDmy2027 = '1';

        const cs = window.getComputedStyle(inp);
        const wrap = document.createElement('span');
        wrap.className = 'magaies-rtl-dmy-wrap';
        if (inp.id === 'hdr-date') {
            wrap.style.width = '106px';
            wrap.style.height = '36px';
        } else {
            const w = inp.style.width || (cs.width && cs.width !== 'auto' && parseFloat(cs.width) > 40 ? cs.width : '128px');
            const h = inp.style.height || (cs.height && cs.height !== 'auto' && parseFloat(cs.height) > 20 ? cs.height : '36px');
            wrap.style.width = w;
            wrap.style.minWidth = '106px';
            wrap.style.height = h;
            if (cs.flex && cs.flex !== '0 1 auto') wrap.style.flex = cs.flex;
            if (cs.borderRadius) wrap.style.borderRadius = cs.borderRadius;
        }

        const parent = inp.parentNode;
        if (!parent) return;
        parent.insertBefore(wrap, inp);
        wrap.appendChild(inp);
        wrap.setAttribute('data-dmy-tone', detectTone(inp, wrap));
        inp.classList.add('dmy-backing-input');
        inp.tabIndex = -1;

        const fg = document.createElement('span');
        fg.className = 'magaies-rtl-dmy-fg';
        fg.innerHTML =
            '<input type="text" class="dmy-seg dmy-dd" inputmode="numeric" maxlength="2" placeholder="يوم" aria-label="اليوم">' +
            '<span class="dmy-sep">/</span>' +
            '<input type="text" class="dmy-seg dmy-mm" inputmode="numeric" maxlength="2" placeholder="شهر" aria-label="الشهر">' +
            '<span class="dmy-sep">/</span>' +
            '<input type="text" class="dmy-seg dmy-yyyy" inputmode="numeric" maxlength="4" placeholder="سنة" aria-label="السنة">' +
            '<button type="button" class="dmy-cal-btn" tabindex="-1" title="اختيار التاريخ من التقويم">' +
            '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>' +
            '</button>';
        wrap.appendChild(fg);

        const ddEl = fg.querySelector('.dmy-dd');
        const mmEl = fg.querySelector('.dmy-mm');
        const yyEl = fg.querySelector('.dmy-yyyy');
        const calBtn = fg.querySelector('.dmy-cal-btn');
        let internalWrite = false;

        function getRawVal() {
            return protoDesc && protoDesc.get ? protoDesc.get.call(inp) : inp.value;
        }
        function setRawVal(v) {
            if (protoDesc && protoDesc.set) protoDesc.set.call(inp, v);
            else inp.setAttribute('value', v);
        }

        function syncFromIso() {
            const iso = String(getRawVal() || '').trim();
            const m = iso.match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (m) {
                if (document.activeElement !== yyEl) yyEl.value = m[1];
                if (document.activeElement !== mmEl) mmEl.value = m[2];
                if (document.activeElement !== ddEl) ddEl.value = m[3];
            } else if (!iso) {
                if (document.activeElement !== yyEl) yyEl.value = '';
                if (document.activeElement !== mmEl) mmEl.value = '';
                if (document.activeElement !== ddEl) ddEl.value = '';
            }
            const disabled = inp.disabled || inp.readOnly;
            ddEl.disabled = mmEl.disabled = yyEl.disabled = calBtn.disabled = !!disabled;
        }

        function commitSegments(fireChange) {
            const dRaw = ddEl.value.replace(/\D/g, '');
            const mRaw = mmEl.value.replace(/\D/g, '');
            const yRaw = yyEl.value.replace(/\D/g, '');
            if (!dRaw && !mRaw && !yRaw) {
                if (getRawVal() !== '') {
                    internalWrite = true;
                    setRawVal('');
                    internalWrite = false;
                    inp.dispatchEvent(new Event('input', { bubbles: true }));
                    if (fireChange) inp.dispatchEvent(new Event('change', { bubbles: true }));
                }
                return;
            }
            if (yRaw.length === 4 && mRaw.length >= 1 && dRaw.length >= 1) {
                let y = parseInt(yRaw, 10);
                let mo = Math.min(12, Math.max(1, parseInt(mRaw, 10)));
                const maxD = new Date(y, mo, 0).getDate() || 31;
                let da = Math.min(maxD, Math.max(1, parseInt(dRaw, 10)));
                const nextIso = String(y).padStart(4, '0') + '-' + pad2(mo) + '-' + pad2(da);
                if (fireChange) {
                    ddEl.value = pad2(da);
                    mmEl.value = pad2(mo);
                    yyEl.value = String(y).padStart(4, '0');
                }
                if (getRawVal() !== nextIso) {
                    internalWrite = true;
                    setRawVal(nextIso);
                    internalWrite = false;
                    inp.dispatchEvent(new Event('input', { bubbles: true }));
                    if (fireChange) inp.dispatchEvent(new Event('change', { bubbles: true }));
                } else if (fireChange) {
                    inp.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        }

        if (protoDesc && protoDesc.get && protoDesc.set) {
            try {
                Object.defineProperty(inp, 'value', {
                    configurable: true,
                    enumerable: true,
                    get: function () { return protoDesc.get.call(this); },
                    set: function (v) {
                        protoDesc.set.call(this, v);
                        if (!internalWrite) syncFromIso();
                    }
                });
            } catch (_) {}
        }

        inp.addEventListener('input', () => { if (!internalWrite) syncFromIso(); });
        inp.addEventListener('change', () => { if (!internalWrite) syncFromIso(); });

        [ddEl, mmEl, yyEl].forEach((seg, idx, arr) => {
            seg.addEventListener('focus', () => { try { seg.select(); } catch (_) {} });
            seg.addEventListener('input', () => {
                seg.value = seg.value.replace(/\D/g, '').slice(0, idx === 2 ? 4 : 2);
                if (idx === 0 && (seg.value.length === 2 || (seg.value.length === 1 && parseInt(seg.value, 10) > 3))) {
                    if (seg.value.length === 1) seg.value = pad2(seg.value);
                    arr[1].focus(); arr[1].select();
                } else if (idx === 1 && (seg.value.length === 2 || (seg.value.length === 1 && parseInt(seg.value, 10) > 1))) {
                    if (seg.value.length === 1) seg.value = pad2(seg.value);
                    arr[2].focus(); arr[2].select();
                }
                commitSegments(idx === 2 && seg.value.length === 4);
            });
            seg.addEventListener('blur', () => {
                if (seg.value && idx < 2 && seg.value.length === 1) seg.value = pad2(seg.value);
                if (seg.value && idx === 2 && seg.value.length === 2) seg.value = '20' + seg.value;
                commitSegments(true);
            });
            seg.addEventListener('keydown', (e) => {
                if (e.key === '/' || e.key === '-') {
                    e.preventDefault();
                    if (seg.value && idx < 2 && seg.value.length === 1) seg.value = pad2(seg.value);
                    if (idx < 2) { arr[idx + 1].focus(); arr[idx + 1].select(); }
                } else if (e.key === 'Backspace' && !seg.value && idx > 0) {
                    arr[idx - 1].focus();
                } else if ((e.key === 'ArrowUp' || e.key === 'ArrowDown') && seg.value) {
                    e.preventDefault();
                    const delta = e.key === 'ArrowUp' ? 1 : -1;
                    let n = (parseInt(seg.value, 10) || 1) + delta;
                    if (idx === 0) n = n > 31 ? 1 : (n < 1 ? 31 : n);
                    else if (idx === 1) n = n > 12 ? 1 : (n < 1 ? 12 : n);
                    else n = Math.max(1990, Math.min(2099, n));
                    seg.value = idx === 2 ? String(n) : pad2(n);
                    commitSegments(true);
                }
            });
        });

        calBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (inp.disabled || inp.readOnly) return;
            if (typeof inp.showPicker === 'function') {
                try { inp.showPicker(); return; } catch (_) {}
            }
            ddEl.focus();
        });

        wrap._syncDmy = syncFromIso;
        wrap._refreshTone = () => wrap.setAttribute('data-dmy-tone', detectTone(inp, wrap));
        syncFromIso();
    }

    function scanAll(root) {
        injectStyles();
        const scope = root && root.querySelectorAll ? root : document;
        if (root && root.tagName === 'INPUT' && root.type === 'date') upgradeDateInput(root);
        scope.querySelectorAll('input[type="date"]').forEach(upgradeDateInput);
    }

    function refreshAllTonesAndValues() {
        document.querySelectorAll('.magaies-rtl-dmy-wrap').forEach(w => {
            if (w._refreshTone) w._refreshTone();
            if (w._syncDmy) w._syncDmy();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => scanAll(document));
    } else {
        scanAll(document);
    }
    window.addEventListener('load', () => { scanAll(document); refreshAllTonesAndValues(); });

    if (typeof MutationObserver !== 'undefined') {
        const startObs = () => {
            if (!document.body) return;
            new MutationObserver((muts) => {
                for (let i = 0; i < muts.length; i++) {
                    const added = muts[i].addedNodes;
                    for (let j = 0; j < added.length; j++) {
                        const n = added[j];
                        if (n && n.nodeType === 1) scanAll(n);
                    }
                }
            }).observe(document.body, { childList: true, subtree: true });

            new MutationObserver(refreshAllTonesAndValues).observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['class', 'data-theme', 'data-light-tone']
            });
        };
        if (document.body) startObs();
        else document.addEventListener('DOMContentLoaded', startObs);
    }
})();
