/* Universal RTL Day/Month/Year (اليوم / الشهر / السنة من اليمين لليسار) Date Governance 2027 — Pure Span Architecture (Zero Input/Button CSS Collision) */
(function () {
    if (window.__MAGAIES_RTL_DMY_2027_V2__) return;
    window.__MAGAIES_RTL_DMY_2027_V2__ = true;

    const pad2 = (n) => String(n).padStart(2, '0');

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

    const origToLocaleDateString = Date.prototype.toLocaleDateString;
    Date.prototype.toLocaleDateString = function (locales, options) {
        try {
            if (!isNaN(this.getTime()) && (!options || Object.keys(options).length === 0)) {
                const dir = (typeof document !== 'undefined' && document.documentElement && document.documentElement.getAttribute('dir')) || 'rtl';
                if (dir !== 'ltr') {
                    return pad2(this.getDate()) + '\u200f/' + pad2(this.getMonth() + 1) + '\u200f/' + this.getFullYear();
                }
            }
        } catch (_) {}
        return origToLocaleDateString.apply(this, arguments);
    };

    function injectStyles() {
        let st = document.getElementById('magaies-rtl-dmy-2027-css');
        if (!st) {
            st = document.createElement('style');
            st.id = 'magaies-rtl-dmy-2027-css';
            (document.head || document.documentElement).appendChild(st);
        }
        st.textContent = [
            'html body .magaies-rtl-dmy-wrap{position:relative !important;display:inline-flex !important;align-items:center !important;justify-content:center !important;direction:rtl !important;box-sizing:border-box !important;vertical-align:middle !important;overflow:hidden !important;cursor:text !important;border-radius:9px !important;}',
            'html body .magaies-rtl-dmy-wrap[data-dmy-tone="dark"]{background:#0b1120 !important;border:1.5px solid rgba(56,189,248,0.42) !important;box-shadow:inset 0 1px 2px rgba(0,0,0,0.55) !important;}',
            'html body .magaies-rtl-dmy-wrap[data-dmy-tone="light"],:root.light-theme body .magaies-rtl-dmy-wrap{background:#ffffff !important;border:2px solid var(--lt-border,#1e293b) !important;box-shadow:none !important;}',
            'html body .magaies-rtl-dmy-wrap>input[type="date"].dmy-backing-input,html body #invoice-info-box .magaies-rtl-dmy-wrap>input[type="date"]#hdr-date,:root.light-theme body #invoice-info-box .magaies-rtl-dmy-wrap>input[type="date"]#hdr-date{position:absolute !important;top:0 !important;left:0 !important;width:1px !important;min-width:0 !important;max-width:1px !important;height:1px !important;min-height:0 !important;max-height:1px !important;margin:0 !important;padding:0 !important;border:0 !important;outline:0 !important;opacity:0 !important;clip-path:inset(50%) !important;overflow:hidden !important;background:transparent !important;color:transparent !important;-webkit-text-fill-color:transparent !important;caret-color:transparent !important;z-index:-1 !important;pointer-events:none !important;transform:none !important;}',
            'html body .magaies-rtl-dmy-wrap>input[type="date"].dmy-backing-input::-webkit-datetime-edit,html body .magaies-rtl-dmy-wrap>input[type="date"].dmy-backing-input::-webkit-datetime-edit-fields-wrapper,html body .magaies-rtl-dmy-wrap>input[type="date"].dmy-backing-input::-webkit-calendar-picker-indicator,html body #purchase-editor-view #purchase-top-container #invoice-info-box #hdr-date.dmy-backing-input::-webkit-calendar-picker-indicator,html body #invoice-editor-view #sales-top-container #invoice-info-box #hdr-date.dmy-backing-input::-webkit-calendar-picker-indicator{opacity:0 !important;pointer-events:none !important;width:0 !important;height:0 !important;margin:0 !important;padding:0 !important;display:none !important;}',
            'html body .magaies-rtl-dmy-fg{position:relative !important;z-index:3 !important;display:inline-flex !important;align-items:center !important;justify-content:center !important;direction:rtl !important;gap:2px !important;width:100% !important;height:100% !important;padding:0 7px !important;box-sizing:border-box !important;font-family:"Outfit","Cairo","Tajawal",sans-serif !important;font-variant-numeric:tabular-nums !important;background:transparent !important;border:0 !important;box-shadow:none !important;}',
            'html body .magaies-rtl-dmy-fg span.dmy-seg,html body #invoice-info-box .magaies-rtl-dmy-fg span.dmy-seg,:root.light-theme body #invoice-info-box .magaies-rtl-dmy-fg span.dmy-seg{display:inline-flex !important;align-items:center !important;justify-content:center !important;border:0 !important;outline:none !important;background:transparent !important;box-shadow:none !important;padding:1px 2px !important;margin:0 !important;height:26px !important;min-height:26px !important;font-family:"Outfit","Cairo",sans-serif !important;font-size:15.5px !important;font-weight:900 !important;font-variant-numeric:tabular-nums !important;text-align:center !important;direction:ltr !important;line-height:1 !important;border-radius:4px !important;user-select:none !important;cursor:text !important;}',
            'html body .magaies-rtl-dmy-fg span.dmy-dd,html body .magaies-rtl-dmy-fg span.dmy-mm{min-width:23px !important;}',
            'html body .magaies-rtl-dmy-fg span.dmy-yyyy{min-width:43px !important;}',
            'html body .magaies-rtl-dmy-fg span.dmy-sep,html body #invoice-info-box .magaies-rtl-dmy-fg span.dmy-sep,:root.light-theme body #invoice-info-box .magaies-rtl-dmy-fg span.dmy-sep{display:inline-flex !important;align-items:center !important;justify-content:center !important;font-family:"Outfit",sans-serif !important;font-size:15px !important;font-weight:900 !important;opacity:0.88 !important;padding:0 1.5px !important;user-select:none !important;line-height:1 !important;background:transparent !important;border:0 !important;}',
            'html body .magaies-rtl-dmy-fg span.dmy-cal-btn{display:inline-flex !important;align-items:center !important;justify-content:center !important;border:0 !important;outline:none !important;background:transparent !important;box-shadow:none !important;padding:0 !important;margin:0 6px 0 0 !important;width:16px !important;min-width:16px !important;height:16px !important;flex:0 0 16px !important;cursor:pointer !important;opacity:0.95 !important;}',
            'html body .magaies-rtl-dmy-fg span.dmy-cal-btn:hover{opacity:1 !important;transform:scale(1.1) !important;}',
            'html body .magaies-rtl-dmy-wrap[data-dmy-tone="dark"] span.dmy-seg,html body .magaies-rtl-dmy-wrap[data-dmy-tone="dark"] span.dmy-sep{color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;text-shadow:none !important;}',
            'html body .magaies-rtl-dmy-wrap[data-dmy-tone="dark"] span.dmy-seg[data-empty="1"]{color:rgba(226,232,240,0.55) !important;-webkit-text-fill-color:rgba(226,232,240,0.55) !important;font-size:12px !important;}',
            'html body .magaies-rtl-dmy-wrap[data-dmy-tone="dark"] span.dmy-seg:focus{background:#0284c7 !important;color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;box-shadow:0 0 0 1.5px #7dd3fc !important;}',
            'html body .magaies-rtl-dmy-wrap[data-dmy-tone="dark"] span.dmy-cal-btn{color:#7dd3fc !important;}',
            'html body .magaies-rtl-dmy-wrap[data-dmy-tone="light"] span.dmy-seg,html body .magaies-rtl-dmy-wrap[data-dmy-tone="light"] span.dmy-sep,:root.light-theme body .magaies-rtl-dmy-wrap span.dmy-seg,:root.light-theme body .magaies-rtl-dmy-wrap span.dmy-sep{color:#090300 !important;-webkit-text-fill-color:#090300 !important;text-shadow:none !important;}',
            'html body .magaies-rtl-dmy-wrap[data-dmy-tone="light"] span.dmy-seg[data-empty="1"],:root.light-theme body .magaies-rtl-dmy-wrap span.dmy-seg[data-empty="1"]{color:rgba(15,23,42,0.48) !important;-webkit-text-fill-color:rgba(15,23,42,0.48) !important;font-size:12px !important;}',
            'html body .magaies-rtl-dmy-wrap[data-dmy-tone="light"] span.dmy-seg:focus,:root.light-theme body .magaies-rtl-dmy-wrap span.dmy-seg:focus{background:#fde68a !important;color:#000000 !important;-webkit-text-fill-color:#000000 !important;box-shadow:0 0 0 1.5px #b45309 !important;}',
            'html body .magaies-rtl-dmy-wrap[data-dmy-tone="light"] span.dmy-cal-btn,:root.light-theme body .magaies-rtl-dmy-wrap span.dmy-cal-btn{color:var(--lt-border,#5c2808) !important;}',
            'html body #sales-top-container #invoice-info-box .group-date,html body #purchase-top-container #invoice-info-box .group-date,html body #sales-top-container #invoice-info-box .magaies-rtl-dmy-wrap,html body #purchase-top-container #invoice-info-box .magaies-rtl-dmy-wrap{width:148px !important;min-width:148px !important;max-width:148px !important;height:36px !important;min-height:36px !important;max-height:36px !important;flex:0 0 148px !important;}'
        ].join('\n');
    }

    function detectTone(inp) {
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
        if (!inp || inp.dataset.rtlDmy2027 === '2') return;
        const existingWrap = inp.closest('.magaies-rtl-dmy-wrap');
        if (existingWrap) {
            const oldFg = existingWrap.querySelector('.magaies-rtl-dmy-fg');
            if (oldFg) oldFg.remove();
        }
        inp.dataset.rtlDmy2027 = '2';

        const cs = window.getComputedStyle(inp);
        const wrap = existingWrap || document.createElement('span');
        wrap.className = 'magaies-rtl-dmy-wrap';
        if (inp.id === 'hdr-date') {
            wrap.style.width = '148px';
            wrap.style.height = '36px';
        } else {
            const w = inp.style.width || (cs.width && cs.width !== 'auto' && parseFloat(cs.width) > 40 ? cs.width : '148px');
            const h = inp.style.height || (cs.height && cs.height !== 'auto' && parseFloat(cs.height) > 20 ? cs.height : '36px');
            wrap.style.width = parseFloat(w) < 144 ? '148px' : w;
            wrap.style.minWidth = '144px';
            wrap.style.height = h;
            if (cs.flex && cs.flex !== '0 1 auto') wrap.style.flex = cs.flex;
            if (cs.borderRadius) wrap.style.borderRadius = cs.borderRadius;
        }

        if (!existingWrap) {
            const parent = inp.parentNode;
            if (!parent) return;
            parent.insertBefore(wrap, inp);
            wrap.appendChild(inp);
        }
        wrap.setAttribute('data-dmy-tone', detectTone(inp));
        inp.classList.add('dmy-backing-input');
        inp.style.removeProperty('color');
        inp.style.removeProperty('-webkit-text-fill-color');
        inp.tabIndex = -1;

        const fg = document.createElement('span');
        fg.className = 'magaies-rtl-dmy-fg';
        fg.innerHTML =
            '<span class="dmy-seg dmy-dd" tabindex="0" role="spinbutton" aria-label="اليوم" data-ph="يوم">يوم</span>' +
            '<span class="dmy-sep">/</span>' +
            '<span class="dmy-seg dmy-mm" tabindex="0" role="spinbutton" aria-label="الشهر" data-ph="شهر">شهر</span>' +
            '<span class="dmy-sep">/</span>' +
            '<span class="dmy-seg dmy-yyyy" tabindex="0" role="spinbutton" aria-label="السنة" data-ph="سنة">سنة</span>' +
            '<span class="dmy-cal-btn" role="button" title="اختيار التاريخ من التقويم">' +
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>' +
            '</span>';
        wrap.appendChild(fg);

        const ddEl = fg.querySelector('.dmy-dd');
        const mmEl = fg.querySelector('.dmy-mm');
        const yyEl = fg.querySelector('.dmy-yyyy');
        const calBtn = fg.querySelector('.dmy-cal-btn');
        const segs = [ddEl, mmEl, yyEl];
        const state = { dd: '', mm: '', yy: '', buf: '' };
        let internalWrite = false;

        function getRawVal() {
            return protoDesc && protoDesc.get ? protoDesc.get.call(inp) : inp.value;
        }
        function setRawVal(v) {
            if (protoDesc && protoDesc.set) protoDesc.set.call(inp, v);
            else inp.setAttribute('value', v);
        }

        function renderSegs() {
            [['dd', ddEl], ['mm', mmEl], ['yy', yyEl]].forEach(([k, el]) => {
                const v = state[k];
                if (v) {
                    el.textContent = v;
                    el.removeAttribute('data-empty');
                } else {
                    el.textContent = el.getAttribute('data-ph');
                    el.setAttribute('data-empty', '1');
                }
            });
        }

        function syncFromIso() {
            const iso = String(getRawVal() || '').trim();
            const m = iso.match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (m) {
                state.yy = m[1];
                state.mm = m[2];
                state.dd = m[3];
            } else if (!iso) {
                state.yy = '';
                state.mm = '';
                state.dd = '';
            }
            renderSegs();
        }

        function commitSegments(fireChange) {
            if (!state.dd && !state.mm && !state.yy) {
                if (getRawVal() !== '') {
                    internalWrite = true;
                    setRawVal('');
                    internalWrite = false;
                    inp.dispatchEvent(new Event('input', { bubbles: true }));
                    if (fireChange) inp.dispatchEvent(new Event('change', { bubbles: true }));
                }
                return;
            }
            if (state.yy.length === 4 && state.mm.length >= 1 && state.dd.length >= 1) {
                let y = parseInt(state.yy, 10);
                let mo = Math.min(12, Math.max(1, parseInt(state.mm, 10)));
                const maxD = new Date(y, mo, 0).getDate() || 31;
                let da = Math.min(maxD, Math.max(1, parseInt(state.dd, 10)));
                const nextIso = String(y).padStart(4, '0') + '-' + pad2(mo) + '-' + pad2(da);
                if (fireChange) {
                    state.dd = pad2(da);
                    state.mm = pad2(mo);
                    state.yy = String(y).padStart(4, '0');
                    renderSegs();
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

        if (protoDesc && protoDesc.get && protoDesc.set && !inp._dmyPropHooked) {
            inp._dmyPropHooked = true;
            try {
                Object.defineProperty(inp, 'value', {
                    configurable: true,
                    enumerable: true,
                    get: function () { return protoDesc.get.call(this); },
                    set: function (v) {
                        protoDesc.set.call(this, v);
                        if (!internalWrite && wrap._syncDmy) wrap._syncDmy();
                    }
                });
            } catch (_) {}
        }

        inp.addEventListener('input', () => { if (!internalWrite) syncFromIso(); });
        inp.addEventListener('change', () => { if (!internalWrite) syncFromIso(); });

        const keys = ['dd', 'mm', 'yy'];
        segs.forEach((seg, idx) => {
            const key = keys[idx];
            const maxLen = idx === 2 ? 4 : 2;
            seg.addEventListener('focus', () => { state.buf = ''; });
            seg.addEventListener('blur', () => {
                state.buf = '';
                if (state[key] && idx < 2 && state[key].length === 1) state[key] = pad2(state[key]);
                if (state[key] && idx === 2 && state[key].length === 2) state[key] = '20' + state[key];
                renderSegs();
                commitSegments(true);
            });
            seg.addEventListener('keydown', (e) => {
                if (inp.disabled || inp.readOnly) return;
                if (e.key >= '0' && e.key <= '9') {
                    e.preventDefault();
                    state.buf = (state.buf + e.key).slice(0, maxLen);
                    state[key] = state.buf;
                    renderSegs();
                    if (idx === 0 && (state.buf.length === 2 || parseInt(state.buf, 10) > 3)) {
                        state.dd = pad2(Math.min(31, Math.max(1, parseInt(state.buf, 10))));
                        state.buf = '';
                        renderSegs();
                        commitSegments(false);
                        segs[1].focus();
                    } else if (idx === 1 && (state.buf.length === 2 || parseInt(state.buf, 10) > 1)) {
                        state.mm = pad2(Math.min(12, Math.max(1, parseInt(state.buf, 10))));
                        state.buf = '';
                        renderSegs();
                        commitSegments(false);
                        segs[2].focus();
                    } else if (idx === 2 && state.buf.length === 4) {
                        state.buf = '';
                        commitSegments(true);
                    }
                } else if (e.key === 'Backspace' || e.key === 'Delete') {
                    e.preventDefault();
                    if (state[key]) {
                        state.buf = '';
                        state[key] = '';
                        renderSegs();
                        commitSegments(true);
                    } else if (e.key === 'Backspace' && idx > 0) {
                        segs[idx - 1].focus();
                    }
                } else if (e.key === '/' || e.key === '-' || e.key === 'Enter') {
                    e.preventDefault();
                    if (state[key] && idx < 2 && state[key].length === 1) state[key] = pad2(state[key]);
                    renderSegs();
                    if (idx < 2) segs[idx + 1].focus();
                    else commitSegments(true);
                } else if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                    e.preventDefault();
                    const delta = e.key === 'ArrowUp' ? 1 : -1;
                    const now = new Date();
                    let n = parseInt(state[key], 10);
                    if (isNaN(n)) n = idx === 0 ? now.getDate() : (idx === 1 ? now.getMonth() + 1 : now.getFullYear());
                    else n += delta;
                    if (idx === 0) n = n > 31 ? 1 : (n < 1 ? 31 : n);
                    else if (idx === 1) n = n > 12 ? 1 : (n < 1 ? 12 : n);
                    else n = Math.max(1990, Math.min(2099, n));
                    state[key] = idx === 2 ? String(n) : pad2(n);
                    state.buf = '';
                    renderSegs();
                    commitSegments(true);
                }
            });
        });

        wrap.addEventListener('click', (e) => {
            if (inp.disabled || inp.readOnly) return;
            if (e.target === wrap || e.target === fg || e.target.classList.contains('dmy-sep')) {
                ddEl.focus();
            }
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
        wrap._refreshTone = () => wrap.setAttribute('data-dmy-tone', detectTone(inp));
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

    function syncDynamicSerialFontSize() {
        const invEl = document.getElementById('inv-number');
        if (!invEl) return;
        const txt = (invEl.textContent || '').trim();
        const len = txt.length || 7;
        // Exact 15.5px matching Date font for P-12345 / S-12345 (up to 7 chars), dynamic shrink when digits increase
        const px = len <= 7 ? 15.5 : Math.max(10.5, Number((110 / len).toFixed(1)));
        invEl.style.setProperty('--inv-dyn-fs', px + 'px');
        invEl.style.setProperty('font-size', px + 'px', 'important');
        if (!invEl._dynSerialObs && typeof MutationObserver !== 'undefined') {
            invEl._dynSerialObs = true;
            new MutationObserver(syncDynamicSerialFontSize).observe(invEl, { childList: true, characterData: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => { scanAll(document); syncDynamicSerialFontSize(); });
    } else {
        scanAll(document);
        syncDynamicSerialFontSize();
    }
    window.addEventListener('load', () => { scanAll(document); refreshAllTonesAndValues(); syncDynamicSerialFontSize(); });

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
