(function () {
    const PREF_KEY = 'magaies_full_rcv_cols_v1';
    const WIDTH_KEY = 'magaies_full_rcv_widths_v1';
    const COLS = [
        { k: 'origQty', lbl: 'كمية الشراء' },
        { k: 'unit', lbl: 'وحدة الشراء' },
        { k: 'prevQty', lbl: 'مستلم بأذونات سابقة' },
        { k: 'remQty', lbl: 'الكمية المتبقية' },
        { k: 'factor', lbl: 'كمية التعادل' },
        { k: 'baseUnit', lbl: 'الوحدة الأساسية' },
        { k: 'rcvNow', lbl: 'الكمية المستلمة الآن' },
        { k: 'rcvBase', lbl: 'المستلمة بالوحدة الأساسية' },
        { k: 'wh', lbl: 'المخزن' }
    ];

    function getColVis() {
        try { return Object.assign({ origQty: true, unit: true, prevQty: true, remQty: true, factor: true, baseUnit: true, rcvNow: true, rcvBase: true, wh: true }, JSON.parse(localStorage.getItem(PREF_KEY) || '{}')); }
        catch (_) { return { origQty: true, unit: true, prevQty: true, remQty: true, factor: true, baseUnit: true, rcvNow: true, rcvBase: true, wh: true }; }
    }
    function getColWidths() {
        try { return JSON.parse(localStorage.getItem(WIDTH_KEY) || '{}') || {}; } catch (_) { return {}; }
    }
    const FONT_KEY = 'magaies_full_rcv_font_v1';
    function getItemFontRem() {
        const v = parseFloat(localStorage.getItem(FONT_KEY) || '0.78');
        return (v >= 0.62 && v <= 1.15) ? v : 0.78;
    }
    let _pendingVis = null, _pendingWidths = null, _pendingFontRem = null;

    window.stepFullRcvColW2027 = function (rKey, deltaPx) {
        const th = document.querySelector(`#fr-ops-tbl-2027 th[data-rkey="${rKey}"]`);
        if (!th) return;
        const curW = th.getBoundingClientRect().width || 110;
        const newW = Math.max(54, Math.min(480, Math.round(curW + deltaPx)));
        th.style.width = newW + 'px'; th.style.minWidth = newW + 'px';
        if (!_pendingWidths) _pendingWidths = getColWidths();
        _pendingWidths[rKey] = newW;
        const lbl = document.getElementById('fr-wlbl-' + rKey);
        if (lbl) lbl.textContent = newW + 'px';
        const sb = document.getElementById('fr-btn-save-cols-2027');
        if (sb) sb.style.display = 'inline-flex';
    };

    window.stepFullRcvItemFont2027 = function (delta) {
        const cur = _pendingFontRem || getItemFontRem();
        _pendingFontRem = +(Math.max(0.64, Math.min(1.10, cur + delta))).toFixed(2);
        document.querySelectorAll('.fr-item-name-cell').forEach(el => { el.style.fontSize = _pendingFontRem + 'rem'; });
        const fl = document.getElementById('fr-item-font-lbl');
        if (fl) fl.textContent = Math.round(_pendingFontRem * 100) + '%';
        const sb = document.getElementById('fr-btn-save-cols-2027');
        if (sb) sb.style.display = 'inline-flex';
    };

    window.toggleFullRcvCol2027 = function (colKey, checked) {
        if (!_pendingVis) _pendingVis = getColVis();
        _pendingVis[colKey] = !!checked;
        try { localStorage.setItem(PREF_KEY, JSON.stringify(_pendingVis)); } catch (_) {}
        document.querySelectorAll(`[data-frcol="${colKey}"]`).forEach(el => { el.style.display = checked ? '' : 'none'; });
        const sb = document.getElementById('fr-btn-save-cols-2027');
        if (sb) sb.style.display = 'inline-flex';
    };

    window.saveFullRcvColLayout2027 = function () {
        const vis = _pendingVis || getColVis();
        const widths = _pendingWidths || getColWidths();
        const itemFont = _pendingFontRem || getItemFontRem();
        try {
            localStorage.setItem(PREF_KEY, JSON.stringify(vis));
            localStorage.setItem(WIDTH_KEY, JSON.stringify(widths));
            localStorage.setItem(FONT_KEY, String(itemFont));
            fetch('api/save_grid_config.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ grid_id: 'full_rcv_layout_2027', config: { vis, widths, itemFont } })
            }).catch(() => {});
        } catch (_) {}
        if (typeof window.showSlToast === 'function') window.showSlToast('💾 تم حفظ تنسيق وأحجام الأعمدة والخطوط نهائياً في قاعدة البيانات', 'success', 2000);
        else if (typeof window.showToast === 'function') window.showToast('💾 تم حفظ تنسيق وأحجام الأعمدة والخطوط نهائياً في قاعدة البيانات', 'success');
    };

    fetch('api/get_grid_config.php?grid_id=full_rcv_layout_2027').then(r => r.json()).then(d => {
        if (d && d.config) {
            if (d.config.vis) localStorage.setItem(PREF_KEY, JSON.stringify(d.config.vis));
            if (d.config.widths) localStorage.setItem(WIDTH_KEY, JSON.stringify(d.config.widths));
            if (d.config.itemFont) localStorage.setItem(FONT_KEY, String(d.config.itemFont));
        }
    }).catch(() => {});

    function fmtN(n, maxD = 3) {
        const v = +(parseFloat(n) || 0).toFixed(maxD);
        return v.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: maxD });
    }

    function restoreSlCard3ToHost() {
        const card3 = document.getElementById('sl-doc-meta-card');
        const host = document.getElementById('sl-inspection-cockpit');
        if (card3 && host && card3.parentElement !== host) {
            card3.style.margin = '';
            host.appendChild(card3);
        }
    }

    window.closeLuxuryFullReceiptModal2027 = function () {
        restoreSlCard3ToHost();
        document.getElementById('magaies-luxury-full-rcv-modal')?.remove();
    };

    window.openLuxuryFullReceiptModal2027 = function (cfg) {
        window.closeLuxuryFullReceiptModal2027();
        const isLight = document.documentElement.classList.contains('light-theme') || (document.body && document.body.classList.contains('light-theme')) || ['warm_cream','ultra_white','exec_gray','light'].includes(document.documentElement.getAttribute('data-theme') || '');
        const vis = getColVis();
        const savedW = getColWidths();
        _pendingVis = { ...vis }; _pendingWidths = { ...savedW };
        const wSty = (k, defW) => savedW[k] ? `width:${savedW[k]}px;min-width:${savedW[k]}px;` : (defW ? `width:${defW};` : '');
        const c = isLight ? {
            overlay: 'rgba(15,23,42,0.58)', cardBg: 'var(--lt-canvas, #e9eef5)', subBarBg: 'var(--lt-sub-2, #dbe3ee)',
            stripBg: '#ffffff', tblFrameBg: 'var(--lt-card-2, #f1f5f9)', tblHead: 'var(--lt-sub-2, #d8e1ec)', rowEven: '#ffffff', rowOdd: 'var(--lt-sub-1, #f4f7fb)', footBg: 'var(--lt-sub-2, #d8e1ec)',
            ink: '#000000', muted: '#334155', border: 'var(--lt-border, #1e293b)', vLine: 'rgba(15,23,42,0.48)', hLine: 'rgba(15,23,42,0.50)',
            numOrig: '#000000', numPrev: '#6d28d9', numRem: '#b45309', numFactor: '#1e3a8a', numNow: '#0369a1', numBase: '#047857', inpBg: '#ffffff'
        } : {
            overlay: 'rgba(1,4,12,0.90)', cardBg: '#070e1c', subBarBg: '#10203b',
            stripBg: '#0b1629', tblFrameBg: '#0a1426', tblHead: '#172b4d', rowEven: '#0c182d', rowOdd: '#142747', footBg: '#182f54',
            ink: '#ffffff', muted: '#cbd5e1', border: '#38bdf8', vLine: 'rgba(125,211,252,0.54)', hLine: 'rgba(56,189,248,0.58)',
            numOrig: '#ffffff', numPrev: '#e9d5ff', numRem: '#fde047', numFactor: '#c7d2fe', numNow: '#38bdf8', numBase: '#34d399', inpBg: '#243f6b'
        };

        const whOpts = (selId) => (cfg.warehouses || []).map(w => `<option value="${w.id}" ${String(w.id) === String(selId) ? 'selected' : ''}>${w.name}</option>`).join('');
        let sOrig = 0, sPrev = 0, sRem = 0, sNow = 0, sBase = 0;
        const vSep = `border-left:2px solid ${c.vLine};`;

        const rowsHtml = (cfg.lines || []).map((ln, idx) => {
            const origQ = +(parseFloat(ln.origQty) || 0).toFixed(3);
            const prevQ = +(parseFloat(ln.prevQty) || 0).toFixed(3);
            const remQ = +(parseFloat(ln.remQty) || 0).toFixed(3);
            const factor = +(parseFloat(ln.factor) || 1).toFixed(3);
            const rcvNow = remQ;
            const rcvBase = +(rcvNow * factor).toFixed(2);
            sOrig += origQ; sPrev += prevQ; sRem += remQ; sNow += rcvNow; sBase += rcvBase;
            const disp = (k) => vis[k] === false ? 'display:none;' : '';
            const numCss = "font-family:'Outfit','Cairo',sans-serif;font-size:1.14rem;font-weight:900;letter-spacing:0.3px;";
            const itemFs = getItemFontRem();
            return `<tr style="background:${idx % 2 === 0 ? c.rowEven : c.rowOdd};border-bottom:1.5px solid ${c.hLine};">
                <td style="${vSep}padding:7px 6px;text-align:center;font-weight:900;color:${c.muted};width:34px;">${idx + 1}</td>
                <td class="fr-item-name-cell" data-rc-item-id="${ln.itemId || ''}" data-rc-item-name="${String(ln.itemName || '').replace(/"/g, '&quot;')}" data-md-tip="الصنف (${String(ln.itemName || '').replace(/"/g, '&quot;')}): كليك يمين للشرح الصوتي أو الشرح الكتابي أو المرشد الذكي أو فتح كرت الصنف وحركة المخازن." style="${vSep}padding:7px 9px;text-align:center;font-weight:800;font-size:${itemFs}rem;color:${c.ink};white-space:normal;line-height:1.34;cursor:context-menu;">
                    <span>${ln.itemName}</span>
                </td>
                <td data-frcol="origQty" style="${disp('origQty')}${vSep}padding:8px 6px;text-align:center;${numCss}color:${c.numOrig};">${fmtN(origQ)}</td>
                <td data-frcol="unit" style="${disp('unit')}${vSep}padding:8px 6px;text-align:center;font-weight:800;font-size:0.82rem;color:${c.ink};">${ln.unit}</td>
                <td data-frcol="prevQty" style="${disp('prevQty')}${vSep}padding:8px 6px;text-align:center;${numCss}color:${c.numPrev};opacity:${prevQ > 0 ? 1 : 0.35};">${fmtN(prevQ)}</td>
                <td data-frcol="remQty" style="${disp('remQty')}${vSep}padding:8px 6px;text-align:center;${numCss}color:${c.numRem};">${fmtN(remQ)}</td>
                <td data-frcol="factor" style="${disp('factor')}${vSep}padding:8px 6px;text-align:center;${numCss}color:${c.numFactor};">${fmtN(factor)}</td>
                <td data-frcol="baseUnit" style="${disp('baseUnit')}${vSep}padding:8px 6px;text-align:center;font-weight:800;font-size:0.82rem;color:${c.ink};">${ln.baseUnit}</td>
                <td data-frcol="rcvNow" style="${disp('rcvNow')}${vSep}padding:7px 6px;text-align:center;"><span style="display:inline-block;padding:3px 10px;border-radius:8px;background:${isLight ? '#e0f2fe' : '#0c2d48'};border:1.8px solid ${c.numNow};${numCss}color:${c.numNow};">${fmtN(rcvNow)}</span></td>
                <td data-frcol="rcvBase" style="${disp('rcvBase')}${vSep}padding:7px 6px;text-align:center;"><span style="display:inline-block;padding:3px 10px;border-radius:8px;background:${isLight ? '#d1fae5' : '#063729'};border:1.8px solid ${c.numBase};${numCss}color:${c.numBase};">${fmtN(rcvBase, 2)}</span></td>
                <td data-frcol="wh" style="${disp('wh')}padding:5px 4px;text-align:center;width:115px;max-width:130px;">
                    <select class="${cfg.rowWhClass}" data-ridx="${idx}" style="width:100%;min-width:98px;max-width:128px;height:34px;padding:2px 5px;border-radius:7px;font-size:0.8rem;font-weight:900;background:${c.inpBg};color:${c.ink};border:1.8px solid ${c.border};">${whOpts(ln.warehouseId)}</select>
                </td>
            </tr>`;
        }).join('');

        const prevBanner = (cfg.prevGrns && cfg.prevGrns.length) ? `<div style="margin:8px 16px 0;padding:7px 12px;border-radius:9px;background:${isLight ? '#fef3c7' : 'rgba(245,158,11,0.11)'};border:1px solid rgba(245,158,11,0.4);display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <strong style="font-size:0.82rem;color:${c.numRem};">📦 أذونات مستلمة سابقاً (${cfg.prevGrns.length}):</strong>
            ${cfg.prevGrns.map(g => `<span style="padding:2px 8px;border-radius:6px;font-size:0.78rem;font-weight:800;background:${c.stripBg};border:1px solid ${c.vLine};color:${c.ink};">#${g.id} • ${String(g.date || '').slice(0, 10)} • ${g.warehouseName || g.warehouse || 'مخزن'}</span>`).join('')}
        </div>` : '';

        const allResizeCols = [{ k: 'item', lbl: 'اسم الصنف', alwaysVis: true }, ...COLS];
        const colTogglesHtml = allResizeCols.map(col => `<div style="display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:7px;background:${c.stripBg};border:1px solid ${c.vLine};font-size:0.76rem;font-weight:800;color:${c.ink};">
            ${col.alwaysVis ? '' : `<input type="checkbox" ${vis[col.k] !== false ? 'checked' : ''} onchange="window.toggleFullRcvCol2027('${col.k}', this.checked)" style="cursor:pointer;">`}
            <span>${col.lbl}</span>
            <button type="button" onclick="window.stepFullRcvColW2027('${col.k}', -14)" style="padding:1px 6px;border-radius:5px;border:1px solid ${c.vLine};background:${c.subBarBg};color:${c.ink};cursor:pointer;font-weight:900;" title="تصغير العمود">➖</button>
            <button type="button" onclick="window.stepFullRcvColW2027('${col.k}', 14)" style="padding:1px 6px;border-radius:5px;border:1px solid ${c.vLine};background:${c.subBarBg};color:${c.ink};cursor:pointer;font-weight:900;" title="تكبير العمود">➕</button>
        </div>`).join('');
        const disp = (k) => vis[k] === false ? 'display:none;' : '';
        const isSales = !!cfg.isSales;
        const fromWhValue = cfg.fromWarehouseName || (isSales ? 'المخزن الرئيسي' : '⏳ قيد الاستلام (المشتريات)');
        const liveCard3 = cfg.useLiveSlCard3 ? document.getElementById('sl-doc-meta-card') : null;

        // Fallback replica of Card 3 (2-Zone Visual Identity Isolation: Zone 1 Primary Solid Rounded + Zone 2 Secondary Dashed Compact)
        const fbInp = `width:100%;height:38px;padding:5px 10px;border-radius:6px;background:${c.inpBg};color:${c.ink};border:1.6px solid ${c.border};font-family:inherit;font-size:0.9rem;font-weight:900;`;
        const nCard = `display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;gap:3px;min-height:54px;padding:6px 10px;border-radius:12px;background:${c.inpBg};border:2px solid ${c.border};overflow:hidden;`;
        const priLbl = `font-size:0.86rem;font-weight:900;color:${isLight ? '#1e3a8a' : '#38bdf8'};`;
        const docNoCol = isLight ? '#0369a1' : '#38bdf8';
        const bandLbl = `font-size:0.90rem;font-weight:900;color:${isLight ? '#0f172a' : '#e2e8f0'};white-space:nowrap;`;
        const fallbackCard3Html = !liveCard3 ? `<div style="display:flex;flex-direction:column;gap:8px;">
            <div style="padding:9px 12px;background:${isLight ? '#ffffff' : 'rgba(14,32,62,0.85)'};border:2.5px solid ${c.border};border-radius:13px;display:flex;flex-direction:column;gap:8px;box-shadow:0 4px 14px rgba(0,0,0,0.14);">
                <div style="display:grid;grid-template-columns:1fr 1fr 1.7fr 1.1fr 1fr;gap:8px;align-items:stretch;">
                    <div style="${nCard}"><span style="${priLbl}">رقم الفاتورة</span><strong style="font-size:1.15rem;font-weight:900;color:${docNoCol};font-family:'Outfit','Cairo',sans-serif;">#${cfg.invoiceNo}</strong></div>
                    <div style="${nCard}"><span style="${priLbl}">تاريخ الفاتورة</span><strong style="font-size:1.10rem;font-weight:900;color:${c.ink};font-family:'Outfit','Cairo',sans-serif;">${cfg.invoiceDate || '---'}</strong></div>
                    <div style="${nCard}"><span style="${priLbl}">${cfg.partyLabel || 'المورد'}</span><strong style="font-size:1.06rem;font-weight:900;color:${c.ink};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%;">${cfg.partyName || '---'}${cfg.partyPhone ? ' • ' + cfg.partyPhone : ''}</strong></div>
                    <div style="${nCard}"><span style="${priLbl}">رقم الاستلام</span><strong style="font-size:1.15rem;font-weight:900;color:${docNoCol};font-family:'Outfit','Cairo',sans-serif;">${cfg.expectedNoteNo || '---'}</strong></div>
                    <div style="${nCard}"><span style="${priLbl}">تاريخ الاستلام</span><strong style="font-size:1.10rem;font-weight:900;color:${c.ink};font-family:'Outfit','Cairo',sans-serif;">${new Date().toISOString().slice(0, 10)}</strong></div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1.15fr 1.15fr;gap:12px;align-items:center;padding:7px 10px;border-radius:11px;background:${isLight ? '#e2e8f0' : 'rgba(56,189,248,0.10)'};border:2px solid ${c.vLine};">
                    <div style="display:flex;align-items:center;gap:7px;white-space:nowrap;padding:4px 10px;border-radius:9px;background:${isLight ? '#fef08a' : 'rgba(250,204,21,0.16)'};border:2px solid ${isLight ? '#ca8a04' : '#facc15'};"><span style="font-size:0.88rem;font-weight:900;color:${isLight ? '#713f12' : '#fde047'};">من مخزن المشتريات:</span><strong style="font-size:1.02rem;font-weight:900;color:${isLight ? '#854d0e' : '#facc15'};">${fromWhValue}</strong></div>
                    <div style="display:flex;align-items:center;gap:8px;"><span style="font-size:0.90rem;font-weight:900;color:${isLight ? '#047857' : '#34d399'};white-space:nowrap;">إلى المخزن المستلم:</span><select onchange="document.querySelectorAll('.${cfg.rowWhClass}').forEach(s=>s.value=this.value)" style="${fbInp}flex:1;background:${isLight ? '#ecfdf5' : '#064e3b'};color:${isLight ? '#064e3b' : '#ecfdf5'};border:2.2px solid ${isLight ? '#059669' : '#34d399'};">${whOpts(cfg.defaultWhId)}</select></div>
                    <div style="display:flex;align-items:center;gap:8px;"><span style="${bandLbl}">المخزنجي:</span><input id="grn-fb-receiver" class="fr-fb-inp" type="text" placeholder="اكتب اسم المخزنجي..." style="${fbInp}flex:1;"></div>
                </div>
            </div>
            <div style="padding:7px 10px;background:${isLight ? '#f1f5f9' : 'rgba(6,13,26,0.72)'};border:1.8px dashed ${isLight ? '#64748b' : 'rgba(148,163,184,0.52)'};border-radius:9px;display:flex;flex-direction:column;gap:7px;">
                <div style="display:grid;grid-template-columns:1.15fr 1fr 0.9fr 0.9fr 0.75fr;gap:7px;align-items:center;">
                    <input id="grn-fb-driver" class="fr-fb-inp" type="text" placeholder="اسم السائق" style="${fbInp}">
                    <input id="grn-fb-driver-phone" class="fr-fb-inp" type="text" placeholder="رقم هاتف السائق" style="${fbInp}">
                    <input id="grn-fb-plate" class="fr-fb-inp" type="text" placeholder="رقم اللوحة" style="${fbInp}">
                    <input id="grn-fb-driver-rec" class="fr-fb-inp" type="text" placeholder="رقم الإذن" style="${fbInp}">
                    <input id="grn-fb-bundles" class="fr-fb-inp" type="text" placeholder="العدد / الطرود" style="${fbInp}">
                </div>
                <div style="display:grid;grid-template-columns:0.9fr 0.95fr 1fr 0.95fr 2.2fr;gap:7px;align-items:center;">
                    <input id="grn-fb-ref" class="fr-fb-inp" type="text" placeholder="رقم المرجع" style="${fbInp}">
                    <input id="grn-fb-manifesto" class="fr-fb-inp" type="text" placeholder="رقم المنافيستو" style="${fbInp}">
                    <input id="grn-fb-final-inv" class="fr-fb-inp" type="text" placeholder="رقم الفاتورة النهائية" style="${fbInp}">
                    <input id="grn-fb-permit" class="fr-fb-inp" type="text" placeholder="تصريح المرور" style="${fbInp}">
                    <input id="grn-fb-notes" class="fr-fb-inp" type="text" placeholder="ملحوظة الاستلام..." style="${fbInp}">
                </div>
            </div>
        </div>` : '';

        const modal = document.createElement('div');
        modal.id = 'magaies-luxury-full-rcv-modal';
        const curZoom = window.__slPropZoom || 1;
        const sbOff = (window.innerWidth > 768 && (document.documentElement.classList.contains('has-sidebar') || (document.body && document.body.classList.contains('has-sidebar')))) ? 62 : 0;
        modal.style.cssText = `position:fixed;top:0;bottom:0;left:0;right:${sbOff}px;width:calc(100% - ${sbOff}px);height:100dvh;max-width:calc(100% - ${sbOff}px);background:${c.overlay};z-index:999999;display:flex;align-items:flex-start;justify-content:center;padding:0;box-sizing:border-box;direction:rtl;font-family:'Cairo','Tajawal',sans-serif;overflow-y:auto;overflow-x:hidden;`;
        modal.innerHTML = `<div id="magaies-luxury-full-rcv-box" style="width:100%;min-height:100dvh;height:auto;max-width:100%;background:${c.cardBg};color:${c.ink};border:2px solid ${c.border};border-radius:${curZoom < 0.995 ? '14px' : '0'};display:flex;flex-direction:column;overflow:visible;box-sizing:border-box;transform:scale(${curZoom});transform-origin:center top;transition:transform 0.12s ease;">
            <!-- 1. عنوان تأكيد الاستلام في الأعلى بخط صغير أنيق -->
            <div style="padding:6px 16px;background:${c.subBarBg};border-bottom:1px solid ${c.hLine};display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <span style="font-size:0.96rem;font-weight:900;color:${c.numNow};">📥 ${cfg.headerMainTitle || (isSales ? 'تأكيد التسليم الكامل للمبيعات' : 'تأكيد الاستلام الكامل للمشتريات')}</span>
                <button type="button" onclick="window.closeLuxuryFullReceiptModal2027()" style="width:26px;height:26px;border-radius:7px;border:1px solid #ef4444;background:rgba(239,68,68,0.14);color:#ef4444;font-weight:900;cursor:pointer;">✕</button>
            </div>
            <!-- 2. البطاقة في الأعلى كما هي بلونها وتصميمها المميز -->
            <div id="fr-card3-top-slot" style="padding:8px 10px 4px;">${fallbackCard3Html}</div>
            <!-- 3. زر تنسيق وإظهار الأعمدة + زر الحفظ النهائي مباشرة قبل الجدول -->
            <div style="padding:5px 14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;border-top:1px solid ${c.hLine};">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <button type="button" onclick="const d=document.getElementById('fr-col-drawer-2027');d.style.display=d.style.display==='none'?'flex':'none';" style="padding:4px 12px;border-radius:7px;font-size:0.8rem;font-weight:800;cursor:pointer;background:${c.stripBg};color:${c.numNow};border:1.5px solid ${c.border};font-family:inherit;">⚙️ تنسيق وإظهار الأعمدة</button>
                    <button type="button" id="fr-btn-save-cols-2027" onclick="window.saveFullRcvColLayout2027()" style="display:none;align-items:center;gap:5px;padding:4px 12px;border-radius:7px;font-size:0.8rem;font-weight:900;cursor:pointer;background:linear-gradient(135deg,#059669,#047857);color:#ffffff;border:1.5px solid #34d399;font-family:inherit;">💾 حفظ تنسيق الأعمدة نهائياً</button>
                </div>
                ${cfg.totalText ? `<span style="font-size:0.82rem;font-weight:800;color:${c.muted};">إجمالي الفاتورة: <strong style="color:${c.numRem};font-family:'Outfit',sans-serif;">${cfg.totalText}</strong></span>` : ''}
            </div>
            <div id="fr-col-drawer-2027" style="display:none;padding:8px 14px;background:${c.stripBg};border-top:1px solid ${c.hLine};border-bottom:1px solid ${c.hLine};flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;">
                <div style="display:flex;flex-wrap:wrap;gap:5px;align-items:center;"><strong style="font-size:0.78rem;color:${c.numNow};">📐 الأعمدة والأحجام:</strong> ${colTogglesHtml}</div>
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                    <span style="font-size:0.76rem;font-weight:900;color:${c.muted};">خط الصنف:</span>
                    <button type="button" onclick="window.stepFullRcvItemFont2027(-0.04)" style="padding:2px 8px;border-radius:6px;border:1px solid ${c.border};background:${c.subBarBg};color:${c.ink};font-weight:900;cursor:pointer;">A-</button>
                    <span id="fr-item-font-lbl" style="font-size:0.75rem;font-weight:900;color:${c.numRem};min-width:34px;text-align:center;">${Math.round(getItemFontRem() * 100)}%</span>
                    <button type="button" onclick="window.stepFullRcvItemFont2027(0.04)" style="padding:2px 8px;border-radius:6px;border:1px solid ${c.border};background:${c.subBarBg};color:${c.ink};font-weight:900;cursor:pointer;">A+</button>
                    <button type="button" onclick="window.saveFullRcvColLayout2027(); document.getElementById('fr-col-drawer-2027').style.display='none';" style="padding:5px 14px;border-radius:7px;font-size:0.8rem;font-weight:900;cursor:pointer;background:linear-gradient(135deg,#059669,#047857);color:#ffffff;border:1.5px solid #34d399;font-family:inherit;">💾 حفظ التنسيق نهائياً</button>
                </div>
            </div>
            ${prevBanner}
            <style>#fr-ops-scroll-box::-webkit-scrollbar{display:none!important;width:0!important;height:0!important;} #fr-ops-tbl-2027 th{position:relative;} .fr-col-resizer{position:absolute;left:0;top:0;bottom:0;width:6px;cursor:col-resize;z-index:5;} .fr-col-resizer:hover{background:rgba(56,189,248,0.55);} #magaies-luxury-full-rcv-modal input::placeholder{color:${isLight ? 'rgba(15,23,42,0.36)' : 'rgba(226,232,240,0.40)'}!important;-webkit-text-fill-color:${isLight ? 'rgba(15,23,42,0.36)' : 'rgba(226,232,240,0.40)'}!important;font-weight:500!important;opacity:0.38!important;}</style>
            <!-- 3. القسم الثالث (الجزء السفلي — حاوية جدول الأصناف والكميات بهوية بصرية خضراء متميزة ومعزولة تماماً عن القسمين العلويين) -->
            <div id="fr-ops-scroll-box" style="margin:6px 12px 8px;padding:8px;flex:1 1 auto;overflow:visible;background:${isLight ? '#f0fdf4' : '#061a1b'};border:3px solid ${isLight ? '#047857' : '#10b981'};border-radius:14px;box-shadow:0 6px 20px rgba(16,185,129,0.18), inset 0 2px 8px rgba(0,0,0,0.16);">
                <table id="fr-ops-tbl-2027" style="width:100%;border-collapse:collapse;border:2px solid ${isLight ? '#059669' : '#10b981'};">
                    <thead><tr style="background:${isLight ? '#d1fae5' : '#0b352d'};color:${isLight ? '#064e3b' : '#ecfdf5'};font-weight:900;font-size:0.86rem;border-bottom:2.5px solid ${isLight ? '#047857' : '#34d399'};">
                        <th style="${vSep}padding:9px 6px;text-align:center;width:34px;">#</th>
                        <th data-rkey="item" style="${vSep}${wSty('item')}padding:9px 10px;text-align:center;">اسم الصنف<span class="fr-col-resizer" data-rkey="item"></span></th>
                        <th data-frcol="origQty" data-rkey="origQty" style="${disp('origQty')}${vSep}${wSty('origQty')}padding:9px 6px;text-align:center;">كمية الشراء<span class="fr-col-resizer" data-rkey="origQty"></span></th>
                        <th data-frcol="unit" data-rkey="unit" style="${disp('unit')}${vSep}${wSty('unit')}padding:9px 6px;text-align:center;">وحدة الشراء<span class="fr-col-resizer" data-rkey="unit"></span></th>
                        <th data-frcol="prevQty" data-rkey="prevQty" style="${disp('prevQty')}${vSep}${wSty('prevQty')}padding:9px 6px;text-align:center;">مستلم بأذونات سابقة<span class="fr-col-resizer" data-rkey="prevQty"></span></th>
                        <th data-frcol="remQty" data-rkey="remQty" style="${disp('remQty')}${vSep}${wSty('remQty')}padding:9px 6px;text-align:center;">الكمية المتبقية<span class="fr-col-resizer" data-rkey="remQty"></span></th>
                        <th data-frcol="factor" data-rkey="factor" style="${disp('factor')}${vSep}${wSty('factor')}padding:9px 6px;text-align:center;">كمية التعادل<span class="fr-col-resizer" data-rkey="factor"></span></th>
                        <th data-frcol="baseUnit" data-rkey="baseUnit" style="${disp('baseUnit')}${vSep}${wSty('baseUnit')}padding:9px 6px;text-align:center;">الوحدة الأساسية<span class="fr-col-resizer" data-rkey="baseUnit"></span></th>
                        <th data-frcol="rcvNow" data-rkey="rcvNow" style="${disp('rcvNow')}${vSep}${wSty('rcvNow')}padding:9px 6px;text-align:center;">الكمية المستلمة الآن<span class="fr-col-resizer" data-rkey="rcvNow"></span></th>
                        <th data-frcol="rcvBase" data-rkey="rcvBase" style="${disp('rcvBase')}${vSep}${wSty('rcvBase')}padding:9px 6px;text-align:center;">المستلمة بالوحدة الأساسية<span class="fr-col-resizer" data-rkey="rcvBase"></span></th>
                        <th data-frcol="wh" data-rkey="wh" style="${disp('wh')}${wSty('wh', '115px')}padding:9px 5px;text-align:center;">المخزن<span class="fr-col-resizer" data-rkey="wh"></span></th>
                    </tr></thead>
                    <tbody>${rowsHtml}</tbody>
                    <tfoot><tr style="background:${c.footBg};font-weight:900;border-top:2.5px solid ${c.border};font-family:'Outfit','Cairo',sans-serif;font-size:1.18rem;">
                        <td colspan="2" style="${vSep}padding:9px 12px;text-align:right;font-family:'Cairo',sans-serif;font-size:0.9rem;">Σ الإجمالي (${(cfg.lines || []).length} أصناف)</td>
                        <td data-frcol="origQty" style="${disp('origQty')}${vSep}padding:9px 8px;text-align:center;color:${c.numOrig};">${fmtN(sOrig)}</td>
                        <td data-frcol="unit" style="${disp('unit')}${vSep}text-align:center;">—</td>
                        <td data-frcol="prevQty" style="${disp('prevQty')}${vSep}padding:9px 8px;text-align:center;color:${c.numPrev};">${fmtN(sPrev)}</td>
                        <td data-frcol="remQty" style="${disp('remQty')}${vSep}padding:9px 8px;text-align:center;color:${c.numRem};">${fmtN(sRem)}</td>
                        <td data-frcol="factor" style="${disp('factor')}${vSep}text-align:center;">—</td>
                        <td data-frcol="baseUnit" style="${disp('baseUnit')}${vSep}text-align:center;">—</td>
                        <td data-frcol="rcvNow" style="${disp('rcvNow')}${vSep}padding:9px 8px;text-align:center;color:${c.numNow};">${fmtN(sNow)}</td>
                        <td data-frcol="rcvBase" style="${disp('rcvBase')}${vSep}padding:9px 8px;text-align:center;color:${c.numBase};">${fmtN(sBase, 2)}</td>
                        <td data-frcol="wh" style="${disp('wh')}text-align:center;font-size:0.8rem;font-family:'Cairo',sans-serif;">جاهز</td>
                    </tr></tfoot>
                </table>
            </div>
            <!-- 4. شريط الإجراءات السفلي المتكامل -->
            <div style="padding:10px 18px;background:${c.subBarBg};border-top:1.5px solid ${c.border};display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" onclick="window.closeLuxuryFullReceiptModal2027()" style="padding:7px 18px;border-radius:8px;font-size:0.86rem;font-weight:800;cursor:pointer;background:rgba(239,68,68,0.13);border:1.5px solid #ef4444;color:${isLight ? '#991b1b' : '#fca5a5'};font-family:inherit;">إلغاء</button>
                    <button type="button" id="fr-btn-print-now-2027" style="padding:7px 16px;border-radius:8px;font-size:0.86rem;font-weight:800;cursor:pointer;background:rgba(16,185,129,0.14);border:1.5px solid #10b981;color:${c.numBase};font-family:inherit;">طباعة الإذن</button>
                    <button type="button" onclick="if(typeof window.printSlBarcodeStickers==='function') window.printSlBarcodeStickers();" style="padding:7px 16px;border-radius:8px;font-size:0.86rem;font-weight:800;cursor:pointer;background:rgba(124,58,237,0.16);border:1.5px solid #8b5cf6;color:${isLight ? '#5b21b6' : '#ddd6fe'};font-family:inherit;">ملصق باركود</button>
                    <button type="button" id="fr-btn-whatsapp-2027" style="padding:7px 16px;border-radius:8px;font-size:0.86rem;font-weight:800;cursor:pointer;background:rgba(34,197,94,0.14);border:1.5px solid #22c55e;color:${isLight ? '#166534' : '#86efac'};font-family:inherit;">مشاركة واتساب</button>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" id="fr-btn-go-partial-2027" style="padding:7px 16px;border-radius:8px;font-size:0.86rem;font-weight:800;cursor:pointer;background:rgba(14,165,233,0.14);border:1.5px solid #0284c7;color:${c.numNow};font-family:inherit;" title="ينقلك إلى جدول توزيع الدفعات لتعديل الكمية المستلمة أو تقسيم الصنف بين مخزنين">تقسيم جزئي</button>
                    <button type="button" id="fr-btn-save-print-2027" style="padding:8px 18px;border-radius:8px;font-size:0.88rem;font-weight:900;cursor:pointer;background:linear-gradient(135deg,#0284c7,#0369a1);border:1.5px solid #7dd3fc;color:#ffffff;font-family:inherit;">حفظ وطباعة</button>
                    <button type="button" id="fr-btn-confirm-exec-2027" style="padding:8px 22px;border-radius:8px;font-size:0.94rem;font-weight:900;cursor:pointer;background:linear-gradient(135deg,#059669,#047857);border:1.5px solid #34d399;color:#ffffff;box-shadow:0 4px 14px rgba(5,150,105,0.32);font-family:inherit;">${cfg.confirmBtnText || (isSales ? 'حفظ وتسليم من المخزن' : 'حفظ واستلام في المخزن')}</button>
                </div>
            </div>
        </div>`;
        document.body.appendChild(modal);

        if (liveCard3) {
            const fromLbl = document.getElementById('sl-lbl-from-wh');
            const fromVal = document.getElementById('sl-val-from-wh');
            const toLbl = document.getElementById('sl-lbl-wh-select');
            if (fromLbl) fromLbl.textContent = isSales ? 'من المخزن الصارف:' : 'من مخزن المشتريات:';
            if (fromVal) fromVal.textContent = fromWhValue;
            if (toLbl) toLbl.textContent = isSales ? 'إلى جهة التسليم:' : 'إلى المخزن المستلم:';
            liveCard3.style.margin = '0';
            document.getElementById('fr-card3-top-slot')?.appendChild(liveCard3);
        }

        document.getElementById('fr-btn-go-partial-2027').onclick = () => { window.closeLuxuryFullReceiptModal2027(); if (cfg.onOpenPartial) cfg.onOpenPartial(); };
        document.getElementById('fr-btn-confirm-exec-2027').onclick = () => { if (cfg.onConfirm) cfg.onConfirm(modal); };
        document.getElementById('fr-btn-save-print-2027').onclick = () => {
            if (cfg.onConfirm) cfg.onConfirm(modal);
            setTimeout(() => { if (typeof window.printSlOfficialNote === 'function') window.printSlOfficialNote(); }, 350);
        };
        document.getElementById('fr-btn-print-now-2027').onclick = () => {
            if (typeof window.printSlOfficialNote === 'function') window.printSlOfficialNote();
            else window.print();
        };
        document.getElementById('fr-btn-whatsapp-2027').onclick = () => {
            if (typeof window.shareSlWhatsApp === 'function') window.shareSlWhatsApp();
        };

        // Manual drag-to-resize columns (RTL: dragging left widens column)
        modal.querySelectorAll('.fr-col-resizer').forEach(handle => {
            handle.addEventListener('mousedown', (ev) => {
                ev.preventDefault(); ev.stopPropagation();
                const th = handle.parentElement;
                const rKey = handle.getAttribute('data-rkey');
                const startX = ev.clientX;
                const startW = th.getBoundingClientRect().width;
                const onMove = (mEv) => {
                    const newW = Math.max(58, Math.round(startW + (startX - mEv.clientX)));
                    th.style.width = newW + 'px'; th.style.minWidth = newW + 'px';
                    if (!_pendingWidths) _pendingWidths = getColWidths();
                    _pendingWidths[rKey] = newW;
                    const sb = document.getElementById('fr-btn-save-cols-2027');
                    if (sb) sb.style.display = 'inline-flex';
                };
                const onUp = () => { document.removeEventListener('mousemove', onMove); document.removeEventListener('mouseup', onUp); };
                document.addEventListener('mousemove', onMove); document.addEventListener('mouseup', onUp);
            });
        });
    };

    window.launchSlFullReceipt2027 = function (doc, slCurrentMode, whs, defWhId, partyName, parties, resolveMetaFn, onPartial, onExec) {
        const isSales = (slCurrentMode === 'sales');
        const pObj = (parties || []).find(p => p && (String(p.name || '').trim() === partyName || String(p.id) === String(doc.customerId || doc.supplierId || ''))) || {};
        const phone = doc.phone || doc.supplierPhone || doc.customerPhone || pObj.phone || pObj.mobile || '';
        const dRaw = String(doc.date || doc.invoiceDate || doc.createdAt || '').slice(0, 10);
        const totVal = parseFloat(doc.grandTotal ?? doc.total ?? doc.netTotal ?? 0) || 0;
        const origWhRaw = String(doc.warehouseName || doc.warehouse || '');
        const fromWh = (!origWhRaw || origWhRaw === 'PENDING_RECEIPT' || origWhRaw.includes('قيد الاستلام'))
            ? (isSales ? (whs[0]?.name || 'المخزن الرئيسي') : '⏳ قيد الاستلام (المشتريات)')
            : origWhRaw;
        window.openLuxuryFullReceiptModal2027({
            useLiveSlCard3: true,
            isSales,
            headerMainTitle: isSales ? 'تأكيد التسليم الكامل للمبيعات' : 'تأكيد الاستلام الكامل للمشتريات',
            fromWarehouseName: fromWh,
            invoiceNo: doc.invoiceNo, invoiceDate: dRaw, partyLabel: isSales ? 'المشتري' : 'المورد', partyName, partyPhone: phone,
            totalText: totVal > 0 ? Math.round(totVal).toLocaleString('en-US') + ' ج.س' : '',
            warehouses: whs, defaultWhId: defWhId, rowWhClass: 'sl-full-rcv-row-wh', prevGrns: Array.isArray(doc._slGrns) ? doc._slGrns : [],
            confirmBtnText: isSales ? 'حفظ وتسليم من المخزن' : 'حفظ واستلام في المخزن',
            lines: (doc.items || []).map(row => {
                const m = resolveMetaFn(row);
                const origQty = +(parseFloat(row.qty ?? m.qty) || 0).toFixed(3);
                const prevQty = +(parseFloat(row.receivedQty ?? row.deliveredQty ?? 0) || 0).toFixed(3);
                return { itemId: m.itemId, itemName: m.name, origQty, unit: m.unit, prevQty, remQty: +(parseFloat(row.remainingQty ?? Math.max(0, origQty - prevQty)) || 0).toFixed(3), factor: m.factor || 1, baseUnit: m.baseUnit, warehouseId: (row.warehouseId && row.warehouseId !== 'PENDING_RECEIPT') ? row.warehouseId : defWhId };
            }),
            onOpenPartial: onPartial,
            onConfirm: () => { onExec(); window.closeLuxuryFullReceiptModal2027(); }
        });
    };

    window.launchGrnHubFullReceipt2027 = function (cleanId, invData, validWhs, supName, suppliersList, purchasesList, itemsList, getItemNameFn, genGrnFn, onPartial, onExec) {
        const defWh = validWhs[0]?.id || 'w-main';
        const supObj = (suppliersList || []).find(s => s && (String(s.id) === String(invData.supplierId) || String(s.name || '').trim() === supName)) || {};
        const origInv = (purchasesList || []).find(p => p && !p.isGRN && String(p.invoiceNo || p.id) === cleanId) || {};
        const dRaw = String(invData.date || origInv.date || '').slice(0, 10);
        const prevGrns = (purchasesList || []).filter(p => p && !p.deleted && !p.isDeleted && p.isGRN && String(p.originalInvoiceId || '').trim() === cleanId);
        const totVal = parseFloat(origInv.grandTotal ?? origInv.total ?? 0) || 0;
        window.openLuxuryFullReceiptModal2027({
            useLiveSlCard3: false,
            isSales: false,
            headerMainTitle: 'تأكيد استلام كامل للمشتريات',
            fromWarehouseName: '⏳ قيد الاستلام (المشتريات)',
            invoiceNo: cleanId, invoiceDate: dRaw, partyLabel: 'المورد', partyName: supName,
            partyPhone: origInv.supplierPhone || origInv.phone || supObj.phone || supObj.mobile || '',
            totalText: totVal > 0 ? Math.round(totVal).toLocaleString('en-US') + ' ج.س' : '',
            expectedNoteNo: typeof genGrnFn === 'function' ? genGrnFn() : '',
            warehouses: validWhs, defaultWhId: defWh, rowWhClass: 'grn-twostep-row-wh', prevGrns,
            confirmBtnText: 'حفظ واستلام في المخزن',
            lines: (invData.lines || []).map(ln => {
                const origQty = +(parseFloat(ln.origQty ?? ln.pendingQty ?? 0) || 0).toFixed(3);
                const remQty = +(parseFloat(ln.pendingQty ?? origQty) || 0).toFixed(3);
                const itemObj = (itemsList || []).find(i => String(i.id) === String(ln.itemId)) || {};
                const baseUnit = itemObj.baseUnit || itemObj.unit || 'قطعة';
                return { itemId: ln.itemId, itemName: getItemNameFn(ln.itemId), origQty, unit: ln.unitName || ln.unit || baseUnit, prevQty: Math.max(0, +(origQty - remQty).toFixed(3)), remQty, factor: parseFloat(ln.factor || ln.customFactor || 1) || 1, baseUnit, warehouseId: (ln.warehouseId && ln.warehouseId !== 'PENDING_RECEIPT') ? ln.warehouseId : defWh };
            }),
            onOpenPartial: onPartial,
            onConfirm: () => { onExec(); window.closeLuxuryFullReceiptModal2027(); }
        });
    };
})();
