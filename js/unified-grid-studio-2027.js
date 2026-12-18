/**
 * MAGAIES ERP 2027 — Unified Grid Column Properties Studio (Purchase & Sales)
 * Single source of truth for column order, visibility, title, width, font size (header+cells),
 * weight, family, color, alignment, thousands separator, decimals & global defaults.
 */
(function () {
    'use strict';
    if (window.__UnifiedGridStudioLoaded) return;
    window.__UnifiedGridStudioLoaded = true;

    const FONTS = [
        { v: '', lbl: 'افتراضي الجدول' },
        { v: "'Cairo', sans-serif", lbl: 'Cairo (واضح وكلاسيكي)' },
        { v: "'Tajawal', sans-serif", lbl: 'Tajawal (عصري وناعم)' },
        { v: "'JetBrains Mono', monospace", lbl: 'JetBrains Mono (دقيق للأرقام)' },
        { v: "'Consolas', monospace", lbl: 'Consolas (محاسبي للأرقام)' },
        { v: "'Inter', sans-serif", lbl: 'Inter (حديث ونقي)' },
        { v: "'Segoe UI', sans-serif", lbl: 'Segoe UI (رسمي)' },
        { v: "'Arial', sans-serif", lbl: 'Arial (قياسي)' }
    ];
    const SWATCHES = ['#ffffff', '#120500', '#38bdf8', '#10b981', '#facc15', '#f97316', '#ef4444', '#c084fc'];
    const WEIGHTS = [
        { v: '', lbl: 'افتراضي' },
        { v: '300', lbl: 'خفيف' },
        { v: '400', lbl: 'عادي' },
        { v: '700', lbl: 'عريض' },
        { v: '900', lbl: 'تخين جداً' }
    ];
    const ALIGNS = [
        { v: 'right', lbl: '➡️ يمين' },
        { v: 'center', lbl: '↕️ وسط' },
        { v: 'left', lbl: '⬅️ يسار' }
    ];
    const SEPS = [
        { v: 'default', lbl: 'افتراضي' },
        { v: ',', lbl: 'فاصلة (,)' },
        { v: ' ', lbl: 'مسافة' },
        { v: 'none', lbl: 'بدون' }
    ];
    const GLOBAL_SEPS = [
        { v: ',', lbl: 'فاصلة (,)' },
        { v: ' ', lbl: 'مسافة' },
        { v: 'none', lbl: 'بدون فاصل' }
    ];

    let draft = null;
    let backupSnap = null;
    let selIdx = 0;
    let activeTab = 'col';
    let isCollapsed = false;
    let isOpen = false;
    let dirty = false;

    const isSalesPage = () => /direct-sales/i.test(location.pathname) || !!document.getElementById('invoice-editor-view');
    const getGridId = () => (window.CurrentGridConfig && window.CurrentGridConfig.grid_id) || (isSalesPage() ? 'sales_grid' : 'purchase_grid');
    const normWt = (w) => {
        const s = String(w || '').trim().toLowerCase();
        if (!s) return '';
        if (s === 'normal') return '400';
        if (s === 'bold') return '700';
        if (s === '800' || s === '900') return '900';
        return s;
    };
    const normSep = (s, isGlobal) => {
        if (s === '' || s === 'none') return 'none';
        if (s === ',' || s === ' ') return s;
        return isGlobal ? ',' : 'default';
    };
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function getFallbackColsFromDOM() {
        const ths = document.querySelectorAll('#pos-grid thead th[data-col-id]');
        return Array.from(ths).map(th => {
            const id = th.getAttribute('data-col-id');
            return { id, name: (th.textContent || id).trim(), visible: true, width: (th.offsetWidth || 100) + 'px' };
        });
    }

    function buildBalancedDefaultConfig() {
        if (isSalesPage()) {
            return {
                grid_id: 'sales_grid',
                fontFamily: "'Cairo', sans-serif",
                fontSize: 17,
                fontWeight: '700',
                fontColor: '#ffffff',
                align: 'center',
                decimalPlaces: 2,
                thousandSep: ',',
                columns: [
                    { id: 'col_num', name: '#', visible: true, width: '44px', align: 'center', fontSize: 16, fontWeight: '700' },
                    { id: 'col_avail', name: 'المتاح', visible: true, width: '82px', align: 'center', fontSize: 17, fontWeight: '700', decimals: 2, thousandSep: ',' },
                    { id: 'col_wh', name: 'المخزن', visible: true, width: '115px', align: 'center', fontSize: 17, fontWeight: '700' },
                    { id: 'col_factor', name: 'التعادل', visible: true, width: '78px', align: 'center', fontSize: 17, fontWeight: '700', decimals: 2, thousandSep: ',' },
                    { id: 'col_item', name: 'الصنف', visible: true, width: '245px', align: 'center', fontSize: 17, fontWeight: '700' },
                    { id: 'col_unit', name: 'الوحدات', visible: true, width: '96px', align: 'center', fontSize: 17, fontWeight: '700' },
                    { id: 'col_qty', name: 'الكمية', visible: true, width: '98px', align: 'center', fontSize: 17, fontWeight: '700', decimals: 2, thousandSep: ',' },
                    { id: 'col_price', name: 'السعر', visible: true, width: '125px', align: 'center', fontSize: 17, fontWeight: '700', decimals: 2, thousandSep: ',' },
                    { id: 'col_total', name: 'الإجمالي', visible: true, width: '145px', align: 'center', fontSize: 17, fontWeight: '700', decimals: 2, thousandSep: ',' },
                    { id: 'col_baseqty', name: 'العدد', visible: true, width: '92px', align: 'center', fontSize: 17, fontWeight: '700', decimals: 2, thousandSep: ',' },
                    { id: 'col_note', name: 'ملاحظة', visible: true, width: '100px', align: 'center', fontSize: 17, fontWeight: '700' },
                    { id: 'col_del', name: 'الإجراءات', visible: true, width: '74px', align: 'center', fontSize: 15, fontWeight: '700' }
                ]
            };
        }
        return {
            grid_id: 'purchase_grid',
            fontFamily: "'Cairo', sans-serif",
            fontSize: 17,
            fontWeight: '700',
            fontColor: '#ffffff',
            align: 'center',
            decimalPlaces: 2,
            thousandSep: ',',
            columns: [
                { id: 'col_index', name: '#', visible: true, width: '46px', align: 'center', fontSize: 16, fontWeight: '700' },
                { id: 'available', name: 'المتاح', visible: true, width: '88px', align: 'center', fontSize: 17, fontWeight: '700', decimals: 2, thousandSep: ',' },
                { id: 'warehouse', name: 'المخزن', visible: true, width: '125px', align: 'center', fontSize: 17, fontWeight: '700' },
                { id: 'item', name: 'الصنف', visible: true, width: '260px', align: 'center', fontSize: 17, fontWeight: '700' },
                { id: 'unit', name: 'الوحدة', visible: true, width: '98px', align: 'center', fontSize: 17, fontWeight: '700' },
                { id: 'quantity', name: 'الكمية', visible: true, width: '105px', align: 'center', fontSize: 17, fontWeight: '700', decimals: 2, thousandSep: ',' },
                { id: 'price', name: 'السعر', visible: true, width: '135px', align: 'center', fontSize: 17, fontWeight: '700', decimals: 2, thousandSep: ',' },
                { id: 'total', name: 'الجملة', visible: true, width: '155px', align: 'center', fontSize: 17, fontWeight: '700', decimals: 2, thousandSep: ',' },
                { id: 'action', name: 'إجراء', visible: true, width: '74px', align: 'center', fontSize: 15, fontWeight: '700' }
            ]
        };
    }

    window.getBalancedDefaultGridConfig = buildBalancedDefaultConfig;

    function ensureConfig() {
        if (!window.CurrentGridConfig || !Array.isArray(window.CurrentGridConfig.columns) || !window.CurrentGridConfig.columns.length) {
            window.CurrentGridConfig = buildBalancedDefaultConfig();
        }
        if (!isSalesPage()) {
            window.CurrentGridConfig.columns = window.CurrentGridConfig.columns.filter(c => c && !['fcprice', 'fctotal'].includes(String(c.id)));
        }
        return window.CurrentGridConfig;
    }

    function formatLiveCellNumber(rawVal, col, cfg) {
        const cleaned = String(rawVal ?? '').replace(/[\s,٬]/g, '').replace(/٫/g, '.');
        if (cleaned === '' || !/^-?\d+(\.\d+)?$/.test(cleaned)) return null;
        const num = parseFloat(cleaned);
        if (isNaN(num)) return null;
        let dec = (cfg.decimalPlaces !== undefined && cfg.decimalPlaces !== '' && cfg.decimalPlaces !== null) ? parseInt(cfg.decimalPlaces, 10) : 2;
        if (col && col.decimals !== undefined && col.decimals !== '' && col.decimals !== null) dec = parseInt(col.decimals, 10);
        if (isNaN(dec) || dec < 0) dec = 2;
        let sep = normSep(cfg.thousandSep, true);
        if (col && col.thousandSep && col.thousandSep !== 'default') sep = normSep(col.thousandSep, true);
        const parts = num.toFixed(dec).split('.');
        let intP = parts[0];
        if (sep !== 'none') intP = intP.replace(/\B(?=(\d{3})+(?!\d))/g, sep);
        return parts.length > 1 ? (intP + '.' + parts[1]) : intP;
    }

    function reformatNumericCells(cfg) {
        const tbl = document.getElementById('pos-grid');
        if (!tbl || !cfg || !Array.isArray(cfg.columns)) return;
        const numCols = new Set(['qty', 'quantity', 'price', 'total', 'available', 'col_qty', 'col_price', 'col_total', 'col_avail', 'col_discount', 'discount']);
        cfg.columns.forEach(col => {
            if (!col || !numCols.has(String(col.id))) return;
            tbl.querySelectorAll(`tbody td[data-col-id="${col.id}"]`).forEach(td => {
                td.querySelectorAll('input:not([type="hidden"])').forEach(inp => {
                    if (document.activeElement === inp) return;
                    if (inp.type === 'number') {
                        const raw = parseFloat(inp.value);
                        if (!isNaN(raw)) {
                            const dec = (col.decimals !== undefined && col.decimals !== '' && col.decimals !== null)
                                ? parseInt(col.decimals, 10)
                                : (cfg.decimalPlaces !== undefined && cfg.decimalPlaces !== '' ? parseInt(cfg.decimalPlaces, 10) : 2);
                            inp.value = Number(raw.toFixed(dec));
                        }
                        return;
                    }
                    const fmt = formatLiveCellNumber(inp.value, col, cfg);
                    if (fmt !== null) inp.value = fmt;
                });
                td.querySelectorAll('.total-val, .avail-val, .g-readonly').forEach(el => {
                    const fmt = formatLiveCellNumber(el.textContent, col, cfg);
                    if (fmt !== null) el.textContent = fmt;
                });
            });
        });
    }

    // ─── UNIFIED LIVE APPLY ENGINE (Purchase + Sales • Header + Cells • Light + Dark) ───
    window.applyGridSettings = function unifiedApplyGridSettings() {
        const cfg = window.CurrentGridConfig;
        if (!cfg || !Array.isArray(cfg.columns)) return;

        const ssrStyle = document.getElementById('dynamic-pos-grid-style');
        if (ssrStyle) ssrStyle.innerHTML = '';

        let style = document.getElementById('dynamic-grid-style');
        if (!style) {
            style = document.createElement('style');
            style.id = 'dynamic-grid-style';
        }
        (document.body || document.head).appendChild(style);

        const globalFont = cfg.fontFamily || "'Cairo', sans-serif";
        const globalSizeNum = Math.max(8, Math.min(48, parseInt(cfg.fontSize, 10) || 16));
        const globalSize = globalSizeNum + 'px';
        const globalWeight = normWt(cfg.fontWeight) || '700';
        const globalColorRaw = String(cfg.fontColor || '#ffffff').trim();
        const globalColorLc = globalColorRaw.toLowerCase();
        const globalDarkColor = (globalColorLc === '#ffffff' || globalColorLc === '#fff') ? '#ffffff' : globalColorRaw;
        const globalLightColor = (globalColorLc === '#ffffff' || globalColorLc === '#fff') ? '#120500' : globalColorRaw;
        const globalAlign = cfg.align || 'center';

        const visCols = cfg.columns.filter(c => c && !(c.visible === false || c.visible === 'false' || c.visible === 0));
        const colPxMap = {};
        let totalPxW = 0;
        visCols.forEach(c => {
            const raw = (c.width && c.width !== 'auto') ? parseFloat(String(c.width).replace(/[^\d.]/g, '')) : 0;
            const px = raw > 20 ? raw : ((c.id === 'item' || c.id === 'col_item') ? 260 : ((c.id === 'index' || c.id === 'col_num' || c.id === 'actions' || c.id === 'action' || c.id === 'col_actions') ? 54 : 100));
            colPxMap[c.id] = px;
            totalPxW += px;
        });
        if (totalPxW <= 0) totalPxW = 1000;

        const activeColId = (isOpen && draft && draft.columns[selIdx]) ? String(draft.columns[selIdx].id) : '';

        let css = `
            html body #pos-grid#pos-grid#pos-grid#pos-grid {
                table-layout: fixed !important;
                width: 100% !important;
                font-family: ${globalFont} !important;
                font-size: ${globalSize} !important;
                font-weight: ${globalWeight} !important;
            }
            html body #pos-grid#pos-grid#pos-grid#pos-grid tbody tr td { height: auto !important; }
            html body #pos-grid#pos-grid#pos-grid#pos-grid tbody tr td > * { max-width: 100% !important; min-width: 0 !important; box-sizing: border-box !important; }
        `;

        const colStylesMap = {};
        const isLightNow = document.documentElement.classList.contains('light-theme');

        cfg.columns.forEach(col => {
            if (!col || !col.id) return;
            const cid = String(col.id);
            if (col.visible === false || col.visible === 'false' || col.visible === 0) {
                css += `
                    html body #pos-grid#pos-grid#pos-grid#pos-grid th[data-col-id="${cid}"],
                    html body #pos-grid#pos-grid#pos-grid#pos-grid td[data-col-id="${cid}"] { display: none !important; }
                `;
                return;
            }
            const pctW = ((colPxMap[cid] || 100) / totalPxW * 100).toFixed(2) + '%';
            const widthCss = `width: ${pctW} !important; min-width: 0 !important; max-width: ${pctW} !important;`;
            const align = col.align ? col.align : globalAlign;
            const fSizeNum = col.fontSize ? Math.max(8, Math.min(48, parseInt(String(col.fontSize).replace(/[^\d]/g, ''), 10) || globalSizeNum)) : globalSizeNum;
            const fSize = fSizeNum + 'px';
            const fWeight = normWt(col.fontWeight) || globalWeight;
            const fFamily = col.fontFamily ? col.fontFamily : globalFont;
            const colColorRaw = String(col.color || globalColorRaw).trim();
            const colColorLc = colColorRaw.toLowerCase();
            const isAutoDarkPalette = ['#ffffff', '#fff', '#ffdc7a', '#facc15', '#fe9095', '#38bdf8', '#94a3b8'].includes(colColorLc) && !col.customColor;
            const darkColor = (colColorLc === '#ffffff' || colColorLc === '#fff') ? '#ffffff' : colColorRaw;
            const lightColor = col.customColor ? colColorRaw : (isAutoDarkPalette ? '#120500' : ((colColorLc === '#ffffff' || colColorLc === '#fff') ? '#120500' : colColorRaw));
            const flexJustify = align === 'center' ? 'center' : (align === 'right' ? 'flex-start' : 'flex-end');
            const minRowH = Math.max(36, Math.round(fSizeNum * 1.85)) + 'px';
            colStylesMap[cid] = { fSize, fWeight, fFamily, align, color: isLightNow ? lightColor : darkColor, minRowH };

            const thSel = `html body #pos-grid#pos-grid#pos-grid#pos-grid thead tr th[data-col-id="${cid}"]`;
            const tdSel = `html body #pos-grid#pos-grid#pos-grid#pos-grid tbody tr td[data-col-id="${cid}"]`;
            const tdContentSel = [
                tdSel,
                `${tdSel} input`,
                `${tdSel} input.g-input`,
                `${tdSel} input.g-input.is-zero-val:not(:focus)`,
                `${tdSel} input.g-input:focus`,
                `${tdSel} select`,
                `${tdSel} select.g-select`,
                `${tdSel} select.g-select.is-default-hint:not(:focus)`,
                `${tdSel} select.g-select:focus`,
                `${tdSel} textarea`,
                `${tdSel} .total-val`,
                `${tdSel} .avail-val`,
                `${tdSel} .g-readonly`,
                `${tdSel} .row-num`,
                `${tdSel} span:not(.pur-price-lamp):not(.pur-price-subtxt):not(.sal-baseunit-sub):not(.ugs-ignore)`
            ].join(',\n');

            css += `
                ${thSel} {
                    display: table-cell !important;
                    ${widthCss}
                    text-align: ${align} !important;
                    font-family: ${fFamily} !important;
                    font-size: ${fSize} !important;
                    font-weight: ${fWeight} !important;
                    color: ${darkColor} !important;
                    -webkit-text-fill-color: ${darkColor} !important;
                    line-height: 1.25 !important;
                }
                ${thSel} span, ${thSel} div {
                    font-family: ${fFamily} !important;
                    font-size: ${fSize} !important;
                    font-weight: ${fWeight} !important;
                    color: ${darkColor} !important;
                    -webkit-text-fill-color: ${darkColor} !important;
                    display: inline !important;
                    width: auto !important;
                    max-width: none !important;
                }
                ${tdSel} {
                    display: table-cell !important;
                    ${widthCss}
                    min-height: ${minRowH} !important;
                    vertical-align: middle !important;
                }
                ${tdContentSel} {
                    font-family: ${fFamily} !important;
                    font-size: ${fSize} !important;
                    font-weight: ${fWeight} !important;
                    color: ${darkColor} !important;
                    -webkit-text-fill-color: ${darkColor} !important;
                    text-align: ${align} !important;
                    text-align-last: ${align} !important;
                    line-height: 1.3 !important;
                }
                ${tdSel} input, ${tdSel} select {
                    height: auto !important;
                    max-height: none !important;
                    min-height: ${minRowH} !important;
                    padding-top: 4px !important;
                    padding-bottom: 4px !important;
                    width: 100% !important;
                    box-sizing: border-box !important;
                }
                :root.light-theme body #pos-grid#pos-grid#pos-grid#pos-grid thead tr th[data-col-id="${cid}"],
                :root.light-theme body #pos-grid#pos-grid#pos-grid#pos-grid thead tr th[data-col-id="${cid}"] span,
                :root.light-theme body #pos-grid#pos-grid#pos-grid#pos-grid thead tr th[data-col-id="${cid}"] div {
                    color: ${lightColor} !important;
                    -webkit-text-fill-color: ${lightColor} !important;
                    font-size: ${fSize} !important;
                    font-weight: ${fWeight} !important;
                    font-family: ${fFamily} !important;
                    text-align: ${align} !important;
                }
                :root.light-theme body #pos-grid#pos-grid#pos-grid#pos-grid tbody tr td[data-col-id="${cid}"],
                :root.light-theme body #pos-grid#pos-grid#pos-grid#pos-grid tbody tr td[data-col-id="${cid}"] input,
                :root.light-theme body #pos-grid#pos-grid#pos-grid#pos-grid tbody tr td[data-col-id="${cid}"] select,
                :root.light-theme body #pos-grid#pos-grid#pos-grid#pos-grid tbody tr td[data-col-id="${cid}"] textarea,
                :root.light-theme body #pos-grid#pos-grid#pos-grid#pos-grid tbody tr td[data-col-id="${cid}"] .total-val,
                :root.light-theme body #pos-grid#pos-grid#pos-grid#pos-grid tbody tr td[data-col-id="${cid}"] .avail-val,
                :root.light-theme body #pos-grid#pos-grid#pos-grid#pos-grid tbody tr td[data-col-id="${cid}"] .g-readonly,
                :root.light-theme body #pos-grid#pos-grid#pos-grid#pos-grid tbody tr td[data-col-id="${cid}"] .row-num,
                :root.light-theme body #pos-grid#pos-grid#pos-grid#pos-grid tbody tr td[data-col-id="${cid}"] span:not(.pur-price-lamp):not(.pur-price-subtxt):not(.sal-baseunit-sub) {
                    color: ${lightColor} !important;
                    -webkit-text-fill-color: ${lightColor} !important;
                    font-size: ${fSize} !important;
                    font-weight: ${fWeight} !important;
                    font-family: ${fFamily} !important;
                    text-align: ${align} !important;
                    text-align-last: ${align} !important;
                }
                ${tdSel}:not([data-col-id="item"]):not([data-col-id="col_item"]):not([data-col-id="action"]):not([data-col-id="actions"]):not([data-col-id="col_actions"]) > div {
                    display: flex;
                    justify-content: ${flexJustify} !important;
                    align-items: center;
                }
            `;

            if (activeColId && activeColId === cid) {
                css += `
                    html body #pos-grid#pos-grid#pos-grid#pos-grid th[data-col-id="${cid}"] {
                        outline: 2.5px solid #38bdf8 !important;
                        outline-offset: -2px !important;
                        box-shadow: inset 0 0 0 9999px rgba(56,189,248,0.16) !important;
                    }
                    html body #pos-grid#pos-grid#pos-grid#pos-grid td[data-col-id="${cid}"] {
                        box-shadow: inset 2px 0 0 #38bdf8, inset -2px 0 0 #38bdf8 !important;
                    }
                `;
            }
        });

        style.innerHTML = css;

        // DOM Reordering + Header Name Sync + Unbeatable Inline !important Sync (beats ALL stylesheet rules!)
        const table = document.getElementById('pos-grid');
        if (!table) return;

        Object.keys(colStylesMap).forEach(cid => {
            const st = colStylesMap[cid];
            const targets = table.querySelectorAll(
                `thead th[data-col-id="${cid}"], thead th[data-col-id="${cid}"] span, ` +
                `tbody td[data-col-id="${cid}"], tbody td[data-col-id="${cid}"] input, tbody td[data-col-id="${cid}"] select, tbody td[data-col-id="${cid}"] textarea, ` +
                `tbody td[data-col-id="${cid}"] .total-val, tbody td[data-col-id="${cid}"] .avail-val, tbody td[data-col-id="${cid}"] .g-readonly, tbody td[data-col-id="${cid}"] .row-num, ` +
                `tbody td[data-col-id="${cid}"] div:not(.custom-dropdown-list):not(.pur-price-subtxt):not(.item-dropdown-menu):not(.search-dropdown), ` +
                `tbody td[data-col-id="${cid}"] span:not(.pur-price-lamp):not(.pur-price-subtxt):not(.sal-baseunit-sub):not(.ugs-ignore)`
            );
            targets.forEach(el => {
                if (el.closest && el.closest('.custom-dropdown-list, .item-dropdown-menu, .search-dropdown')) return;
                el.style.setProperty('font-size', st.fSize, 'important');
                el.style.setProperty('font-weight', st.fWeight, 'important');
                el.style.setProperty('font-family', st.fFamily, 'important');
                el.style.setProperty('color', st.color, 'important');
                el.style.setProperty('-webkit-text-fill-color', st.color, 'important');
                el.style.setProperty('text-align', st.align, 'important');
                if (el.tagName === 'SELECT' || el.tagName === 'INPUT') {
                    el.style.setProperty('height', 'auto', 'important');
                    el.style.setProperty('max-height', 'none', 'important');
                    el.style.setProperty('min-height', st.minRowH, 'important');
                    el.style.setProperty('line-height', '1.3', 'important');
                }
            });
        });

        const theadTr = table.querySelector('thead tr');
        if (theadTr) {
            cfg.columns.forEach(col => {
                const th = theadTr.querySelector(`th[data-col-id="${col.id}"]`);
                if (!th) return;
                if (col.name) {
                    const resizer = th.querySelector('.col-resizer');
                    const currTag = th.querySelector('#th-price-curr, #th-total-curr, .th-curr-badge');
                    if (currTag) {
                        const firstTxt = Array.from(th.childNodes).find(n => n.nodeType === 3 && n.nodeValue.trim());
                        if (firstTxt) firstTxt.nodeValue = col.name + ' ';
                        else th.insertBefore(document.createTextNode(col.name + ' '), currTag);
                    } else {
                        th.textContent = col.name;
                    }
                    if (resizer && !th.contains(resizer)) th.appendChild(resizer);
                }
                theadTr.appendChild(th);
            });
        }

        table.querySelectorAll('tbody tr').forEach(tr => {
            cfg.columns.forEach(col => {
                const td = tr.querySelector(`td[data-col-id="${col.id}"]`);
                if (td) tr.appendChild(td);
            });
        });

        if (typeof window.syncPurchaseGridFooterTotals === 'function') {
            try { window.syncPurchaseGridFooterTotals(); } catch (_) {}
        }
    };

    function injectStudioStyles() {
        if (document.getElementById('ugs-2027-styles')) return;
        const st = document.createElement('style');
        st.id = 'ugs-2027-styles';
        st.textContent = `
            #ugs-backdrop { position:fixed; inset:0; z-index:2147483642; pointer-events:none; display:none; align-items:flex-end; justify-content:flex-start; padding:14px; font-family:'Cairo','Tajawal',sans-serif; direction:rtl; }
            #ugs-backdrop.open { display:flex; }
            #ugs-panel { pointer-events:auto; width:min(890px,96vw); max-height:86vh; display:flex; flex-direction:column; border-radius:18px; overflow:hidden; background:linear-gradient(165deg,#0d1b36 0%,#081124 100%); border:2px solid #38bdf8; color:#ffffff; box-shadow:0 20px 55px rgba(0,0,0,0.68), 0 0 0 1px rgba(56,189,248,0.25); transition:width .18s ease; }
            #ugs-panel.collapsed { width:min(460px,92vw); max-height:58px; }
            #ugs-panel.collapsed .ugs-body, #ugs-panel.collapsed .ugs-foot { display:none !important; }
            :root.light-theme #ugs-panel { background:var(--lt-card-1,#ffffff); border:2.5px solid var(--lt-border,#78350f); color:#120500; box-shadow:0 18px 46px rgba(18,5,0,0.28); }
            .ugs-hdr { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:10px 14px; cursor:move; user-select:none; background:linear-gradient(135deg,#0f2952,#1e3a8a); border-bottom:1.5px solid rgba(56,189,248,0.45); color:#fff; }
            :root.light-theme .ugs-hdr { background:linear-gradient(135deg,#3b1806,#6b310e); border-bottom-color:var(--lt-border,#78350f); color:#ffffff; }
            .ugs-hdr-title { display:flex; align-items:center; gap:8px; font-weight:900; font-size:1rem; }
            .ugs-hdr-btns { display:flex; align-items:center; gap:5px; }
            .ugs-hbtn { padding:4px 9px; border-radius:8px; border:1px solid rgba(255,255,255,0.28); background:rgba(255,255,255,0.12); color:#fff; font-family:inherit; font-weight:800; font-size:0.76rem; cursor:pointer; }
            .ugs-hbtn:hover { background:rgba(255,255,255,0.25); }
            .ugs-hbtn.close { border-color:#fb7185; background:rgba(225,29,72,0.3); }
            .ugs-body { display:grid; grid-template-columns:235px minmax(0,1fr); gap:12px; padding:12px 14px; overflow:hidden; flex:1; min-height:0; }
            @media (max-width:740px) { .ugs-body { grid-template-columns:1fr; overflow-y:auto; } }
            .ugs-col-list-box { display:flex; flex-direction:column; gap:7px; background:rgba(0,0,0,0.28); border:1.5px solid rgba(56,189,248,0.22); border-radius:13px; padding:9px; overflow:hidden; min-height:0; }
            :root.light-theme .ugs-col-list-box { background:var(--lt-bg,#f5efe6); border-color:var(--lt-border,#c8b69e); }
            .ugs-list-scroll { display:flex; flex-direction:column; gap:5px; overflow-y:auto; padding-left:2px; flex:1; }
            .ugs-col-item { display:flex; align-items:center; gap:6px; padding:7px 8px; border-radius:10px; border:1.5px solid rgba(255,255,255,0.08); background:rgba(255,255,255,0.03); cursor:pointer; transition:.14s; }
            .ugs-col-item:hover { border-color:rgba(56,189,248,0.45); }
            .ugs-col-item.sel { background:rgba(56,189,248,0.18); border:2px solid #38bdf8; box-shadow:0 0 12px rgba(56,189,248,0.25); }
            :root.light-theme .ugs-col-item { background:#ffffff; border-color:#d6c7b2; color:#120500; }
            :root.light-theme .ugs-col-item.sel { background:#e0f2fe; border:2px solid #0284c7; box-shadow:0 2px 10px rgba(2,132,199,0.2); }
            .ugs-mv-col { display:flex; flex-direction:column; gap:2px; }
            .ugs-mv-btn { width:22px; height:18px; border-radius:5px; border:1px solid rgba(255,255,255,0.2); background:rgba(255,255,255,0.1); color:#fff; font-size:0.65rem; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center; padding:0; }
            :root.light-theme .ugs-mv-btn { background:#ede4d6; border-color:#8d6e4c; color:#120500; }
            .ugs-mv-btn:disabled { opacity:0.25; cursor:default; }
            .ugs-col-meta { font-size:0.72rem; color:#94a3b8; font-weight:700; }
            :root.light-theme .ugs-col-meta { color:#57402a; }
            .ugs-editor-pane { display:flex; flex-direction:column; gap:10px; overflow-y:auto; padding-left:2px; min-height:0; }
            .ugs-tabs { display:grid; grid-template-columns:1fr 1fr; gap:6px; }
            .ugs-tab { padding:8px 10px; border-radius:10px; border:1.5px solid rgba(56,189,248,0.28); background:rgba(255,255,255,0.04); color:#cbd5e1; font-family:inherit; font-weight:900; font-size:0.86rem; cursor:pointer; }
            .ugs-tab.active { background:linear-gradient(135deg,#0284c7,#2563eb); border-color:#7dd3fc; color:#ffffff; }
            :root.light-theme .ugs-tab { background:#efe7da; border-color:#b8a287; color:#120500; }
            :root.light-theme .ugs-tab.active { background:linear-gradient(135deg,#0284c7,#1d4ed8); border-color:#0369a1; color:#ffffff; }
            .ugs-grid2 { display:grid; grid-template-columns:1fr 1fr; gap:9px; }
            @media (max-width:560px) { .ugs-grid2 { grid-template-columns:1fr; } }
            .ugs-card { background:rgba(255,255,255,0.04); border:1.4px solid rgba(148,163,184,0.22); border-radius:11px; padding:9px 11px; display:flex; flex-direction:column; gap:6px; }
            .ugs-card.span2 { grid-column:1 / -1; }
            :root.light-theme .ugs-card { background:#faf6ef; border-color:#cdbba4; }
            .ugs-lbl { font-size:0.8rem; font-weight:900; color:#bae6fd; display:flex; align-items:center; justify-content:space-between; }
            :root.light-theme .ugs-lbl { color:#3b1806; }
            .ugs-val-pill { padding:1px 8px; border-radius:999px; background:rgba(56,189,248,0.2); color:#7dd3fc; font-size:0.78rem; font-family:monospace; font-weight:900; }
            :root.light-theme .ugs-val-pill { background:#e0f2fe; color:#0369a1; border:1px solid #7dd3fc; }
            .ugs-stepper { display:flex; align-items:center; gap:6px; }
            .ugs-step-btn { width:34px; height:32px; border-radius:8px; border:1.5px solid #38bdf8; background:rgba(56,189,248,0.18); color:#ffffff; font-size:1rem; font-weight:900; cursor:pointer; flex-shrink:0; }
            .ugs-step-btn:hover { background:#38bdf8; color:#061022; }
            :root.light-theme .ugs-step-btn { background:#ffffff; color:#0369a1; border-color:#0284c7; }
            :root.light-theme .ugs-step-btn:hover { background:#0284c7; color:#ffffff; }
            .ugs-inp, .ugs-sel { width:100%; padding:7px 9px; border-radius:8px; border:1.5px solid rgba(148,163,184,0.35); background:#0b1326; color:#ffffff; font-family:inherit; font-size:0.88rem; font-weight:800; box-sizing:border-box; }
            :root.light-theme .ugs-inp, :root.light-theme .ugs-sel { background:#ffffff; color:#120500; border-color:#8d6e4c; }
            .ugs-pills { display:flex; flex-wrap:wrap; gap:5px; }
            .ugs-pill { flex:1 1 auto; min-width:0; white-space:nowrap; padding:6px 8px; border-radius:8px; border:1.5px solid rgba(148,163,184,0.3); background:rgba(255,255,255,0.05); color:#e2e8f0; font-family:inherit; font-size:0.76rem; line-height:1.25; font-weight:900; cursor:pointer; text-align:center; }
            .ugs-pill.on { background:#0284c7; border-color:#7dd3fc; color:#ffffff; box-shadow:0 2px 8px rgba(2,132,199,0.4); }
            :root.light-theme .ugs-pill { background:#ffffff; border-color:#b8a287; color:#120500; }
            :root.light-theme .ugs-pill.on { background:#0284c7; border-color:#0369a1; color:#ffffff; }
            .ugs-swatches { display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
            .ugs-dot { width:22px; height:22px; border-radius:50%; border:2px solid rgba(255,255,255,0.65); cursor:pointer; padding:0; }
            :root.light-theme .ugs-dot { border-color:#3b1806; }
            .ugs-dot.on { transform:scale(1.18); box-shadow:0 0 0 2.5px #38bdf8; }
            .ugs-foot { display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; padding:10px 14px; border-top:1.5px solid rgba(56,189,248,0.3); background:rgba(0,0,0,0.3); }
            :root.light-theme .ugs-foot { background:#efe7da; border-top-color:var(--lt-border,#b8a287); }
            .ugs-btn-save { padding:9px 22px; border-radius:10px; border:1.5px solid #6ee7b7; background:linear-gradient(135deg,#059669,#10b981); color:#ffffff; font-family:inherit; font-size:0.94rem; font-weight:900; cursor:pointer; box-shadow:0 4px 14px rgba(16,185,129,0.4); }
            .ugs-btn-sec { padding:8px 14px; border-radius:10px; border:1.5px solid rgba(148,163,184,0.38); background:rgba(255,255,255,0.08); color:#ffffff; font-family:inherit; font-size:0.85rem; font-weight:800; cursor:pointer; }
            :root.light-theme .ugs-btn-sec { background:#ffffff; color:#120500; border-color:#8d6e4c; }
            .ugs-btn-warn { padding:8px 14px; border-radius:10px; border:1.5px solid #fb7185; background:rgba(225,29,72,0.18); color:#fecdd3; font-family:inherit; font-size:0.85rem; font-weight:800; cursor:pointer; }
            :root.light-theme .ugs-btn-warn { background:#ffe4e6; color:#9f1239; border-color:#e11d48; }
            .ugs-btn-all { width:100%; padding:8px; border-radius:9px; border:1.5px solid #818cf8; background:rgba(99,102,241,0.2); color:#e0e7ff; font-family:inherit; font-weight:900; font-size:0.83rem; cursor:pointer; }
            :root.light-theme .ugs-btn-all { background:#eef2ff; color:#312e81; border-color:#6366f1; }
        `;
        document.head.appendChild(st);
    }

    function ensureStudioDOM() {
        injectStudioStyles();
        let bd = document.getElementById('ugs-backdrop');
        if (bd) return bd;
        bd = document.createElement('div');
        bd.id = 'ugs-backdrop';
        bd.innerHTML = `
            <div id="ugs-panel">
                <div class="ugs-hdr" id="ugs-drag-hdr" title="اسحب لتحريك النافذة بحرية فوق الشاشة">
                    <div class="ugs-hdr-title"><span>🎨</span><span id="ugs-title-txt">استوديو خصائص الأعمدة الموحد</span></div>
                    <div class="ugs-hdr-btns">
                        <button type="button" class="ugs-hbtn" data-ugs-dock="right" title="إزاحة لليمين">➡️ يمين</button>
                        <button type="button" class="ugs-hbtn" data-ugs-dock="center" title="توسيط">📐 وسط</button>
                        <button type="button" class="ugs-hbtn" data-ugs-dock="left" title="إزاحة لليسار">⬅️ يسار</button>
                        <button type="button" class="ugs-hbtn" data-ugs-act="collapse" id="ugs-btn-collapse" title="طي/فتح لمعاينة الجدول">🔽 طي</button>
                        <button type="button" class="ugs-hbtn close" data-ugs-act="close" title="إغلاق">✕</button>
                    </div>
                </div>
                <div class="ugs-body">
                    <div class="ugs-col-list-box">
                        <div style="display:flex;align-items:center;justify-content:space-between;font-weight:900;font-size:0.84rem;padding:0 2px;">
                            <span>📋 الأعمدة (▲▼ للترتيب)</span>
                            <span id="ugs-col-cnt" class="ugs-val-pill">0</span>
                        </div>
                        <div class="ugs-list-scroll" id="ugs-col-list"></div>
                    </div>
                    <div class="ugs-editor-pane">
                        <div class="ugs-tabs">
                            <button type="button" class="ugs-tab active" data-ugs-tab="col" id="ugs-tab-col">🎯 خصائص العمود المحدد</button>
                            <button type="button" class="ugs-tab" data-ugs-tab="global" id="ugs-tab-global">🌐 الإعدادات الافتراضية للجدول</button>
                        </div>
                        <div id="ugs-tab-content"></div>
                    </div>
                </div>
                <div class="ugs-foot">
                    <div style="display:flex;gap:7px;flex-wrap:wrap;">
                        <button type="button" class="ugs-btn-warn" data-ugs-act="reset">🔄 استعادة الافتراضي</button>
                        <button type="button" class="ugs-btn-sec" data-ugs-act="close">إلغاء / إغلاق</button>
                    </div>
                    <button type="button" class="ugs-btn-save" data-ugs-act="save">💾 حفظ الإعدادات نهائياً</button>
                </div>
            </div>
        `;
        document.body.appendChild(bd);

        // Dragging support
        const panel = bd.querySelector('#ugs-panel');
        const hdr = bd.querySelector('#ugs-drag-hdr');
        hdr.addEventListener('mousedown', (ev) => {
            if (ev.target.closest('button')) return;
            ev.preventDefault();
            const r = panel.getBoundingClientRect();
            panel.style.position = 'fixed';
            panel.style.left = r.left + 'px';
            panel.style.top = r.top + 'px';
            panel.style.margin = '0';
            const ox = ev.clientX - r.left, oy = ev.clientY - r.top;
            const mv = (e) => {
                panel.style.left = Math.max(4, Math.min(window.innerWidth - 140, e.clientX - ox)) + 'px';
                panel.style.top = Math.max(4, Math.min(window.innerHeight - 54, e.clientY - oy)) + 'px';
            };
            const up = () => { document.removeEventListener('mousemove', mv); document.removeEventListener('mouseup', up); };
            document.addEventListener('mousemove', mv);
            document.addEventListener('mouseup', up);
        });

        bd.addEventListener('click', (ev) => {
            const dockBtn = ev.target.closest('[data-ugs-dock]');
            if (dockBtn) {
                const pos = dockBtn.getAttribute('data-ugs-dock');
                panel.style.position = '';
                panel.style.left = '';
                panel.style.top = '';
                bd.style.alignItems = pos === 'center' ? 'center' : 'flex-end';
                bd.style.justifyContent = pos === 'right' ? 'flex-start' : (pos === 'left' ? 'flex-end' : 'center');
                return;
            }
            const tabBtn = ev.target.closest('[data-ugs-tab]');
            if (tabBtn) {
                activeTab = tabBtn.getAttribute('data-ugs-tab');
                renderStudio();
                return;
            }
            const actBtn = ev.target.closest('[data-ugs-act]');
            if (!actBtn) return;
            const act = actBtn.getAttribute('data-ugs-act');
            if (act === 'close') closeStudio(true);
            else if (act === 'save') saveStudio();
            else if (act === 'reset') resetStudio();
            else if (act === 'collapse') {
                isCollapsed = !isCollapsed;
                panel.classList.toggle('collapsed', isCollapsed);
                const cb = document.getElementById('ugs-btn-collapse');
                if (cb) cb.textContent = isCollapsed ? '🔼 فتح' : '🔽 طي';
            }
        });
        return bd;
    }

    function applyLive(reformatNums) {
        dirty = true;
        window.CurrentGridConfig = JSON.parse(JSON.stringify(draft));
        window.applyGridSettings();
        if (reformatNums) {
            if (typeof window.recalcAll === 'function') { try { window.recalcAll(); } catch (_) {} }
            reformatNumericCells(window.CurrentGridConfig);
        }
    }

    function renderColList() {
        const list = document.getElementById('ugs-col-list');
        const cnt = document.getElementById('ugs-col-cnt');
        if (!list || !draft) return;
        const visCnt = draft.columns.filter(c => c.visible !== false).length;
        if (cnt) cnt.textContent = `${visCnt}/${draft.columns.length}`;
        const isLight = document.documentElement.classList.contains('light-theme');

        list.innerHTML = draft.columns.map((col, idx) => {
            const isSel = idx === selIdx;
            const fSz = col.fontSize || draft.fontSize || 16;
            const wPx = parseInt(String(col.width || '').replace(/[^\d]/g, ''), 10) || 100;
            const rawClr = col.color || draft.fontColor || '#ffffff';
            const dispClr = (isLight && ['#ffffff', '#fff'].includes(rawClr.toLowerCase())) ? '#120500' : rawClr;
            return `<div class="ugs-col-item ${isSel ? 'sel' : ''}" data-ugs-sel="${idx}">
                <div class="ugs-mv-col">
                    <button type="button" class="ugs-mv-btn" data-ugs-mv="up" data-idx="${idx}" ${idx === 0 ? 'disabled' : ''}>▲</button>
                    <button type="button" class="ugs-mv-btn" data-ugs-mv="down" data-idx="${idx}" ${idx === draft.columns.length - 1 ? 'disabled' : ''}>▼</button>
                </div>
                <input type="checkbox" data-ugs-vis="${idx}" ${col.visible !== false ? 'checked' : ''} style="width:16px;height:16px;accent-color:#10b981;cursor:pointer;">
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:900;font-size:0.86rem;color:${dispClr};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(col.name || col.id)}</div>
                    <div class="ugs-col-meta">${wPx}px • ${fSz}px</div>
                </div>
                <span style="width:12px;height:12px;border-radius:50%;background:${rawClr};border:1.5px solid ${isLight ? '#120500' : 'rgba(255,255,255,0.5)'};flex-shrink:0;"></span>
            </div>`;
        }).join('');

        list.querySelectorAll('.ugs-col-item').forEach(el => {
            el.onclick = (e) => {
                if (e.target.closest('button, input')) return;
                selIdx = parseInt(el.getAttribute('data-ugs-sel'), 10) || 0;
                activeTab = 'col';
                renderStudio();
                window.applyGridSettings();
            };
        });
        list.querySelectorAll('[data-ugs-mv]').forEach(btn => {
            btn.onclick = (e) => {
                e.stopPropagation();
                const i = parseInt(btn.getAttribute('data-idx'), 10);
                const dir = btn.getAttribute('data-ugs-mv');
                const t = dir === 'up' ? i - 1 : i + 1;
                if (t < 0 || t >= draft.columns.length) return;
                const tmp = draft.columns[i];
                draft.columns[i] = draft.columns[t];
                draft.columns[t] = tmp;
                if (selIdx === i) selIdx = t;
                else if (selIdx === t) selIdx = i;
                applyLive(false);
                renderStudio();
            };
        });
        list.querySelectorAll('[data-ugs-vis]').forEach(chk => {
            chk.onchange = (e) => {
                e.stopPropagation();
                const i = parseInt(chk.getAttribute('data-ugs-vis'), 10);
                draft.columns[i].visible = chk.checked;
                applyLive(false);
                renderColList();
            };
        });
    }

    function renderEditorContent() {
        const box = document.getElementById('ugs-tab-content');
        if (!box || !draft) return;
        document.getElementById('ugs-tab-col')?.classList.toggle('active', activeTab === 'col');
        document.getElementById('ugs-tab-global')?.classList.toggle('active', activeTab === 'global');

        if (activeTab === 'col') {
            const col = draft.columns[selIdx] || draft.columns[0];
            if (!col) return;
            const fSz = parseInt(col.fontSize || draft.fontSize || 16, 10) || 16;
            const wPx = parseInt(String(col.width || '').replace(/[^\d]/g, ''), 10) || ((col.id === 'item' || col.id === 'col_item') ? 260 : 100);
            const wt = normWt(col.fontWeight);
            const al = col.align || draft.align || 'center';
            const clr = col.color || draft.fontColor || '#ffffff';
            const sep = col.thousandSep ? normSep(col.thousandSep, false) : 'default';
            const dec = (col.decimals !== undefined && col.decimals !== '' && col.decimals !== null) ? String(col.decimals) : '';
            const ff = col.fontFamily || '';

            box.innerHTML = `<div class="ugs-grid2">
                <div class="ugs-card span2">
                    <div class="ugs-lbl"><span>🏷️ العنوان الرأسي للعمود</span><span class="ugs-val-pill">${esc(col.id)}</span></div>
                    <input type="text" class="ugs-inp" id="ugs-c-name" value="${esc(col.name || '')}">
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>🔤 حجم الخط (العنوان + القيم)</span><span class="ugs-val-pill" id="ugs-c-fs-lbl">${fSz}px</span></div>
                    <div class="ugs-stepper">
                        <button type="button" class="ugs-step-btn" data-c-fs="-1">➖</button>
                        <input type="range" id="ugs-c-fs-rng" min="8" max="42" value="${fSz}" style="flex:1;accent-color:#38bdf8;cursor:pointer;">
                        <button type="button" class="ugs-step-btn" data-c-fs="1">➕</button>
                    </div>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>↔️ عرض العمود</span><span class="ugs-val-pill" id="ugs-c-w-lbl">${wPx}px</span></div>
                    <div class="ugs-stepper">
                        <button type="button" class="ugs-step-btn" data-c-w="-15">➖</button>
                        <input type="range" id="ugs-c-w-rng" min="40" max="500" value="${wPx}" style="flex:1;accent-color:#10b981;cursor:pointer;">
                        <button type="button" class="ugs-step-btn" data-c-w="15">➕</button>
                    </div>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>✍️ سُمك الخط (تخين / عادي)</span></div>
                    <div class="ugs-pills">${WEIGHTS.map(w => `<button type="button" class="ugs-pill ${wt === w.v ? 'on' : ''}" data-c-wt="${w.v}">${w.lbl}</button>`).join('')}</div>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>📐 محاذاة العمود</span></div>
                    <div class="ugs-pills">${ALIGNS.map(a => `<button type="button" class="ugs-pill ${al === a.v ? 'on' : ''}" data-c-al="${a.v}">${a.lbl}</button>`).join('')}</div>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>🎨 لون الخط</span><span class="ugs-val-pill" id="ugs-c-clr-lbl">${esc(clr)}</span></div>
                    <div class="ugs-swatches">
                        <input type="color" id="ugs-c-clr" value="${/^#[0-9a-f]{6}$/i.test(clr) ? clr : '#ffffff'}" style="width:32px;height:28px;border:none;border-radius:6px;cursor:pointer;background:transparent;">
                        ${SWATCHES.map(sw => `<button type="button" class="ugs-dot ${clr.toLowerCase() === sw ? 'on' : ''}" data-c-clr="${sw}" style="background:${sw};" title="${sw}"></button>`).join('')}
                        <button type="button" class="ugs-pill" style="flex:0 0 auto;padding:3px 8px;" data-c-clr-def="1">افتراضي</button>
                    </div>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>🔠 نوع الخط لهذا العمود</span></div>
                    <select class="ugs-sel" id="ugs-c-ff">${FONTS.map(f => `<option value="${esc(f.v)}" ${ff === f.v ? 'selected' : ''}>${f.lbl}</option>`).join('')}</select>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>🔢 الفاصلة الألفية (,)</span></div>
                    <div class="ugs-pills">${SEPS.map(sp => `<button type="button" class="ugs-pill ${sep === sp.v ? 'on' : ''}" data-c-sep="${sp.v}">${sp.lbl}</button>`).join('')}</div>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>🎯 الخانات العشرية</span></div>
                    <div class="ugs-pills">
                        <button type="button" class="ugs-pill ${dec === '' ? 'on' : ''}" data-c-dec="">افتراضي</button>
                        ${[0, 1, 2, 3, 4].map(d => `<button type="button" class="ugs-pill ${dec === String(d) ? 'on' : ''}" data-c-dec="${d}">${d}</button>`).join('')}
                    </div>
                </div>

                <div class="ugs-card span2" style="padding:7px;">
                    <button type="button" class="ugs-btn-all" id="ugs-apply-all">⚡ تعميم (حجم وسُمك ولون ونوع ومحاذاة) هذا العمود على كافة الأعمدة</button>
                </div>
            </div>`;

            // Bind column controls (live immediate apply!)
            box.querySelector('#ugs-c-name').oninput = (e) => { col.name = e.target.value; applyLive(false); renderColList(); };
            const setFs = (v) => {
                const n = Math.max(8, Math.min(42, parseInt(v, 10) || 16));
                col.fontSize = n;
                const rng = box.querySelector('#ugs-c-fs-rng'); if (rng) rng.value = n;
                const lb = box.querySelector('#ugs-c-fs-lbl'); if (lb) lb.textContent = n + 'px';
                applyLive(false); renderColList();
            };
            box.querySelectorAll('[data-c-fs]').forEach(b => b.onclick = () => setFs((parseInt(col.fontSize || draft.fontSize || 16, 10) || 16) + parseInt(b.getAttribute('data-c-fs'), 10)));
            box.querySelector('#ugs-c-fs-rng').oninput = (e) => setFs(e.target.value);

            const setW = (v) => {
                const n = Math.max(40, Math.min(500, parseInt(v, 10) || 100));
                col.width = n + 'px';
                const rng = box.querySelector('#ugs-c-w-rng'); if (rng) rng.value = n;
                const lb = box.querySelector('#ugs-c-w-lbl'); if (lb) lb.textContent = n + 'px';
                applyLive(false); renderColList();
            };
            box.querySelectorAll('[data-c-w]').forEach(b => b.onclick = () => setW((parseInt(String(col.width || '').replace(/[^\d]/g, ''), 10) || 100) + parseInt(b.getAttribute('data-c-w'), 10)));
            box.querySelector('#ugs-c-w-rng').oninput = (e) => setW(e.target.value);

            box.querySelectorAll('[data-c-wt]').forEach(b => b.onclick = () => { col.fontWeight = b.getAttribute('data-c-wt'); applyLive(false); renderEditorContent(); });
            box.querySelectorAll('[data-c-al]').forEach(b => b.onclick = () => { col.align = b.getAttribute('data-c-al'); applyLive(false); renderEditorContent(); });
            const setClr = (hex, isDef) => {
                if (isDef) { delete col.color; col.customColor = false; }
                else { col.color = hex; col.customColor = true; }
                applyLive(false); renderStudio();
            };
            box.querySelector('#ugs-c-clr').oninput = (e) => { col.color = e.target.value; col.customColor = true; const lb = box.querySelector('#ugs-c-clr-lbl'); if (lb) lb.textContent = e.target.value; applyLive(false); renderColList(); };
            box.querySelectorAll('[data-c-clr]').forEach(b => b.onclick = () => setClr(b.getAttribute('data-c-clr'), false));
            box.querySelector('[data-c-clr-def]').onclick = () => setClr('', true);
            box.querySelector('#ugs-c-ff').onchange = (e) => { col.fontFamily = e.target.value; applyLive(false); };
            box.querySelectorAll('[data-c-sep]').forEach(b => b.onclick = () => { col.thousandSep = b.getAttribute('data-c-sep'); applyLive(true); renderEditorContent(); });
            box.querySelectorAll('[data-c-dec]').forEach(b => b.onclick = () => { const v = b.getAttribute('data-c-dec'); col.decimals = v === '' ? '' : parseInt(v, 10); applyLive(true); renderEditorContent(); });
            box.querySelector('#ugs-apply-all').onclick = () => {
                draft.columns.forEach(c => {
                    if (col.fontSize) c.fontSize = col.fontSize;
                    if (col.fontWeight !== undefined) c.fontWeight = col.fontWeight;
                    if (col.fontFamily !== undefined) c.fontFamily = col.fontFamily;
                    if (col.customColor && col.color) { c.color = col.color; c.customColor = true; }
                    if (col.align) c.align = col.align;
                });
                applyLive(false); renderStudio();
                if (typeof window.showToast === 'function') window.showToast('⚡ تم تعميم تنسيق العمود على كافة الأعمدة بنجاح', 'success', 2200);
            };
        } else {
            // Global table defaults tab
            const gFs = parseInt(draft.fontSize || 16, 10) || 16;
            const gWt = normWt(draft.fontWeight) || '700';
            const gAl = draft.align || 'center';
            const gClr = draft.fontColor || '#ffffff';
            const gSep = normSep(draft.thousandSep, true);
            const gDec = draft.decimalPlaces !== undefined ? parseInt(draft.decimalPlaces, 10) : 2;
            const gFf = draft.fontFamily || "'Cairo', sans-serif";

            box.innerHTML = `<div class="ugs-grid2">
                <div class="ugs-card span2">
                    <div class="ugs-lbl"><span>🔠 نوع الخط الافتراضي للجدول بالكامل</span></div>
                    <select class="ugs-sel" id="ugs-g-ff">${FONTS.slice(1).map(f => `<option value="${esc(f.v)}" ${gFf === f.v ? 'selected' : ''}>${f.lbl}</option>`).join('')}</select>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>🔤 حجم الخط العام الافتراضي</span><span class="ugs-val-pill" id="ugs-g-fs-lbl">${gFs}px</span></div>
                    <div class="ugs-stepper">
                        <button type="button" class="ugs-step-btn" data-g-fs="-1">➖</button>
                        <input type="range" id="ugs-g-fs-rng" min="8" max="42" value="${gFs}" style="flex:1;accent-color:#38bdf8;cursor:pointer;">
                        <button type="button" class="ugs-step-btn" data-g-fs="1">➕</button>
                    </div>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>✍️ سُمك الخط العام الافتراضي</span></div>
                    <div class="ugs-pills">${WEIGHTS.slice(1).map(w => `<button type="button" class="ugs-pill ${gWt === w.v ? 'on' : ''}" data-g-wt="${w.v}">${w.lbl}</button>`).join('')}</div>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>🎨 لون الخط العام الافتراضي</span><span class="ugs-val-pill" id="ugs-g-clr-lbl">${esc(gClr)}</span></div>
                    <div class="ugs-swatches">
                        <input type="color" id="ugs-g-clr" value="${/^#[0-9a-f]{6}$/i.test(gClr) ? gClr : '#ffffff'}" style="width:32px;height:28px;border:none;border-radius:6px;cursor:pointer;background:transparent;">
                        ${SWATCHES.map(sw => `<button type="button" class="ugs-dot ${gClr.toLowerCase() === sw ? 'on' : ''}" data-g-clr="${sw}" style="background:${sw};"></button>`).join('')}
                    </div>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>📐 المحاذاة العامة الافتراضية</span></div>
                    <div class="ugs-pills">${ALIGNS.map(a => `<button type="button" class="ugs-pill ${gAl === a.v ? 'on' : ''}" data-g-al="${a.v}">${a.lbl}</button>`).join('')}</div>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>🔢 الفاصلة الألفية العامة (,)</span></div>
                    <div class="ugs-pills">${GLOBAL_SEPS.map(sp => `<button type="button" class="ugs-pill ${gSep === sp.v ? 'on' : ''}" data-g-sep="${sp.v}">${sp.lbl}</button>`).join('')}</div>
                </div>

                <div class="ugs-card">
                    <div class="ugs-lbl"><span>🎯 الخانات العشرية العامة</span></div>
                    <div class="ugs-pills">${[0, 1, 2, 3, 4].map(d => `<button type="button" class="ugs-pill ${gDec === d ? 'on' : ''}" data-g-dec="${d}">${d}</button>`).join('')}</div>
                </div>
            </div>`;

            box.querySelector('#ugs-g-ff').onchange = (e) => { draft.fontFamily = e.target.value; draft.columns.forEach(c => { if (c.fontFamily) delete c.fontFamily; }); applyLive(false); };
            const setGFs = (v) => {
                const n = Math.max(8, Math.min(42, parseInt(v, 10) || 16));
                draft.fontSize = n;
                draft.columns.forEach(c => { delete c.fontSize; });
                const rng = box.querySelector('#ugs-g-fs-rng'); if (rng) rng.value = n;
                const lb = box.querySelector('#ugs-g-fs-lbl'); if (lb) lb.textContent = n + 'px';
                applyLive(false); renderColList();
            };
            box.querySelectorAll('[data-g-fs]').forEach(b => b.onclick = () => setGFs((parseInt(draft.fontSize || 16, 10) || 16) + parseInt(b.getAttribute('data-g-fs'), 10)));
            box.querySelector('#ugs-g-fs-rng').oninput = (e) => setGFs(e.target.value);
            box.querySelectorAll('[data-g-wt]').forEach(b => b.onclick = () => { draft.fontWeight = b.getAttribute('data-g-wt'); draft.columns.forEach(c => { c.fontWeight = ''; }); applyLive(false); renderEditorContent(); });
            const setGClr = (hex) => { draft.fontColor = hex; draft.columns.forEach(c => { if (!c.customColor) delete c.color; }); applyLive(false); renderStudio(); };
            box.querySelector('#ugs-g-clr').oninput = (e) => { draft.fontColor = e.target.value; const lb = box.querySelector('#ugs-g-clr-lbl'); if (lb) lb.textContent = e.target.value; applyLive(false); renderColList(); };
            box.querySelectorAll('[data-g-clr]').forEach(b => b.onclick = () => setGClr(b.getAttribute('data-g-clr')));
            box.querySelectorAll('[data-g-al]').forEach(b => b.onclick = () => { draft.align = b.getAttribute('data-g-al'); draft.columns.forEach(c => { c.align = draft.align; }); applyLive(false); renderEditorContent(); });
            box.querySelectorAll('[data-g-sep]').forEach(b => b.onclick = () => { draft.thousandSep = b.getAttribute('data-g-sep'); draft.columns.forEach(c => { c.thousandSep = 'default'; }); applyLive(true); renderEditorContent(); });
            box.querySelectorAll('[data-g-dec]').forEach(b => b.onclick = () => { draft.decimalPlaces = parseInt(b.getAttribute('data-g-dec'), 10); draft.columns.forEach(c => { c.decimals = ''; }); applyLive(true); renderEditorContent(); });
        }
    }

    function renderStudio() {
        renderColList();
        renderEditorContent();
    }

    async function saveStudio() {
        if (!draft) return;
        draft.grid_id = getGridId();
        window.CurrentGridConfig = JSON.parse(JSON.stringify(draft));
        backupSnap = JSON.parse(JSON.stringify(draft));
        dirty = false;
        window.applyGridSettings();
        if (typeof window.recalcAll === 'function') { try { window.recalcAll(); } catch (_) {} }
        reformatNumericCells(window.CurrentGridConfig);
        try { localStorage.setItem('erp_grid_config_' + draft.grid_id, JSON.stringify(window.CurrentGridConfig)); } catch (_) {}
        if (typeof window.saveGridConfigToDB === 'function') {
            await window.saveGridConfigToDB(window.CurrentGridConfig);
        } else {
            await fetch('api/save_grid_config.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ grid_id: draft.grid_id, config: window.CurrentGridConfig }) }).catch(() => {});
        }
        closeStudio(false);
        if (typeof window.showToast === 'function') window.showToast('💾 تم حفظ خصائص الأعمدة نهائياً في قاعدة البيانات بنجاح ✅', 'success', 2600);
    }

    async function resetStudio() {
        const balanced = buildBalancedDefaultConfig();
        draft = JSON.parse(JSON.stringify(balanced));
        backupSnap = JSON.parse(JSON.stringify(balanced));
        window.CurrentGridConfig = JSON.parse(JSON.stringify(balanced));
        dirty = false;
        window.applyGridSettings();
        if (typeof window.recalcAll === 'function') { try { window.recalcAll(); } catch (_) {} }
        reformatNumericCells(window.CurrentGridConfig);
        try { localStorage.setItem('erp_grid_config_' + balanced.grid_id, JSON.stringify(balanced)); } catch (_) {}
        if (typeof window.saveGridConfigToDB === 'function') {
            await window.saveGridConfigToDB(balanced);
        } else {
            await fetch('api/save_grid_config.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ grid_id: balanced.grid_id, config: balanced }) }).catch(() => {});
        }
        renderStudio();
        if (typeof window.showToast === 'function') window.showToast('⚖️ تم استعادة وحفظ الضبط الافتراضي المتوازن (الصنف في المنتصف + مقاسات موزونة) ✅', 'success', 2600);
    }

    function closeStudio(revertIfUnsaved) {
        if (revertIfUnsaved && dirty && backupSnap) {
            window.CurrentGridConfig = JSON.parse(JSON.stringify(backupSnap));
            dirty = false;
        }
        isOpen = false;
        const bd = document.getElementById('ugs-backdrop');
        if (bd) bd.classList.remove('open');
        const oldM = document.getElementById('grid-settings-modal');
        if (oldM) oldM.style.setProperty('display', 'none', 'important');
        window.applyGridSettings();
        if (revertIfUnsaved) reformatNumericCells(window.CurrentGridConfig);
    }

    window.openGridSettingsModal = function openUnifiedGridStudio(targetColId) {
        ['col-context-menu', 'num-context-menu', 'grid-settings-modal'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.style.setProperty('display', 'none', 'important');
        });
        const cfg = ensureConfig();
        backupSnap = JSON.parse(JSON.stringify(cfg));
        draft = JSON.parse(JSON.stringify(cfg));
        dirty = false;
        isOpen = true;
        isCollapsed = false;

        const pickId = targetColId || window._lastRightClickedColId || '';
        const idx = pickId ? draft.columns.findIndex(c => String(c.id) === String(pickId)) : -1;
        selIdx = idx >= 0 ? idx : 0;
        activeTab = 'col';

        const bd = ensureStudioDOM();
        const panel = bd.querySelector('#ugs-panel');
        if (panel) panel.classList.remove('collapsed');
        const cb = document.getElementById('ugs-btn-collapse');
        if (cb) cb.textContent = '🔽 طي';
        const ttl = document.getElementById('ugs-title-txt');
        if (ttl) ttl.textContent = isSalesPage() ? 'خصائص أعمدة المبيعات الموحدة' : 'خصائص أعمدة المشتريات الموحدة';

        bd.classList.add('open');
        renderStudio();
        window.applyGridSettings();
    };

    window.closeGridSettingsModal = function () { closeStudio(true); };

    // Suppress legacy duplicate #col-context-menu / #num-context-menu popups on #pos-grid
    document.addEventListener('contextmenu', function (e) {
        if (e.target && e.target.closest && e.target.closest('#pos-grid')) {
            ['col-context-menu', 'num-context-menu'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.style.setProperty('display', 'none', 'important');
            });
        }
    }, false);

    // Live blur formatting for numeric inputs in #pos-grid (runs AFTER inline onblur via setTimeout 0)
    document.addEventListener('focusout', function (e) {
        const inp = e.target;
        if (!inp || inp.tagName !== 'INPUT' || inp.type === 'number' || !inp.closest) return;
        const td = inp.closest('#pos-grid tbody td[data-col-id]');
        if (!td || !window.CurrentGridConfig || !Array.isArray(window.CurrentGridConfig.columns)) return;
        const cid = String(td.getAttribute('data-col-id') || '');
        if (!['qty', 'quantity', 'price', 'col_qty', 'col_price', 'col_discount', 'discount'].includes(cid)) return;
        setTimeout(() => {
            if (document.activeElement === inp || !window.CurrentGridConfig) return;
            const col = window.CurrentGridConfig.columns.find(c => String(c.id) === cid);
            const fmt = formatLiveCellNumber(inp.value, col, window.CurrentGridConfig);
            if (fmt !== null) inp.value = fmt;
        }, 0);
    }, false);

    // Protect #pos-grid inputs from legacy autoFitSingleInput shrinking/overwriting user column fontSize
    function guardAutoFit() {
        if (typeof window.autoFitSingleInput === 'function' && !window.autoFitSingleInput._ugsGuarded) {
            const origAutoFit = window.autoFitSingleInput;
            window.autoFitSingleInput = function (el, maxPx, minPx) {
                if (el && el.closest && el.closest('#pos-grid')) return;
                return origAutoFit.apply(this, arguments);
            };
            window.autoFitSingleInput._ugsGuarded = true;
        }
    }

    // Re-apply unified grid rules cleanly after page load, new rows, and theme switches
    function attachGridObservers() {
        guardAutoFit();
        const tbody = document.querySelector('#pos-grid tbody');
        if (tbody && !tbody._ugsObs) {
            tbody._ugsObs = true;
            let tmr = 0;
            new MutationObserver(() => {
                if (!window.CurrentGridConfig) return;
                clearTimeout(tmr);
                tmr = setTimeout(() => window.applyGridSettings(), 40);
            }).observe(tbody, { childList: true });
        }
        if (!document.documentElement._ugsThemeObs) {
            document.documentElement._ugsThemeObs = true;
            new MutationObserver(() => {
                if (window.CurrentGridConfig) setTimeout(() => window.applyGridSettings(), 30);
            }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        }
    }
    window.addEventListener('DOMContentLoaded', () => {
        setTimeout(() => { attachGridObservers(); if (window.CurrentGridConfig) window.applyGridSettings(); }, 250);
    });
})();
