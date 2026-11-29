/* ═══ POSTING ACCOUNTS PERMANENT COLUMN CUSTOMIZER 2027 (Purchase Constitution 6) ═══ */
(function () {
    const GRID_ID = 'posting_accounts_grid_v1';
    const LS_KEY = 'erp_' + GRID_ID;
    const DEFAULT_COLS = [
        { key: 'chk', label: 'تحديد', origIdx: 0, visible: true, width: 40, fontSize: 13, color: '', align: 'center' },
        { key: 'type', label: 'النوع', origIdx: 1, visible: true, width: 105, fontSize: 13, color: '', align: 'center' },
        { key: 'date', label: 'التاريخ', origIdx: 2, visible: true, width: 100, fontSize: 13, color: '', align: 'center' },
        { key: 'ref', label: 'الرقم', origIdx: 3, visible: true, width: 96, fontSize: 13, color: '', align: 'center' },
        { key: 'party', label: 'العميل / المورد / البيان', origIdx: 4, visible: true, width: 230, fontSize: 13, color: '', align: 'right' },
        { key: 'item', label: 'الصنف', origIdx: 5, visible: true, width: 165, fontSize: 13, color: '', align: 'right' },
        { key: 'qty', label: 'الكمية', origIdx: 6, visible: true, width: 70, fontSize: 13, color: '', align: 'center' },
        { key: 'price', label: 'سعر الوحدة', origIdx: 7, visible: true, width: 100, fontSize: 13, color: '', align: 'left' },
        { key: 'due', label: 'الاستحقاق', origIdx: 8, visible: true, width: 100, fontSize: 13, color: '', align: 'center' },
        { key: 'pay', label: 'طريقة الدفع', origIdx: 9, visible: true, width: 105, fontSize: 13, color: '', align: 'center' },
        { key: 'total', label: 'المبلغ الإجمالي', origIdx: 10, visible: true, width: 135, fontSize: 14, color: '', align: 'left' }
    ];

    function getHeaders() {
        const h = { 'Content-Type': 'application/json' };
        try {
            const tok = localStorage.getItem('erp_auth_token') || localStorage.getItem('auth_token') || '';
            const tid = localStorage.getItem('erp_tenant_id') || localStorage.getItem('tenant_id') || '';
            if (tok) h['Authorization'] = 'Bearer ' + tok;
            if (tid) h['X-Tenant-Id'] = tid;
        } catch (_) {}
        return h;
    }

    function normalizeConfig(arr) {
        if (!Array.isArray(arr) || arr.length !== DEFAULT_COLS.length) return DEFAULT_COLS.map(c => Object.assign({}, c));
        const defMap = new Map(DEFAULT_COLS.map(c => [c.origIdx, c]));
        const seen = new Set();
        const out = [];
        for (const item of arr) {
            const oi = Number(item && item.origIdx);
            if (!defMap.has(oi) || seen.has(oi)) return DEFAULT_COLS.map(c => Object.assign({}, c));
            seen.add(oi);
            const d = defMap.get(oi);
            out.push({
                key: d.key,
                label: d.label,
                origIdx: oi,
                visible: item.visible !== false,
                width: Math.max(36, Math.min(600, parseInt(item.width, 10) || d.width)),
                fontSize: Math.max(10, Math.min(28, parseInt(item.fontSize, 10) || d.fontSize)),
                color: (typeof item.color === 'string' && /^#[0-9a-fA-F]{6}$/.test(item.color)) ? item.color : '',
                align: ['right', 'center', 'left'].includes(item.align) ? item.align : d.align
            });
        }
        return out;
    }

    function loadConfig() {
        try {
            const raw = localStorage.getItem(LS_KEY);
            return raw ? normalizeConfig(JSON.parse(raw)) : DEFAULT_COLS.map(c => Object.assign({}, c));
        } catch (_) { return DEFAULT_COLS.map(c => Object.assign({}, c)); }
    }

    async function saveConfig(cfg) {
        const clean = normalizeConfig(cfg);
        try { localStorage.setItem(LS_KEY, JSON.stringify(clean)); } catch (_) {}
        try {
            const res = await fetch('api/save_grid_config.php', {
                method: 'POST',
                headers: getHeaders(),
                body: JSON.stringify({ grid_id: GRID_ID, config: clean })
            });
            const data = await res.json().catch(() => ({}));
            return !!(res.ok && data && data.status === 'success');
        } catch (_) { return false; }
    }

    function injectColumnStyleSheet(cfg) {
        let st = document.getElementById('pa-col-custom-css');
        if (!st) {
            st = document.createElement('style');
            st.id = 'pa-col-custom-css';
            document.body.appendChild(st);
        }
        let css = '#data-table { table-layout: fixed !important; width: max-content !important; min-width: 100% !important; }\n';
        for (const c of cfg) {
            const selTh = `#data-table thead th[data-pa-orig-idx="${c.origIdx}"]`;
            const selTd = `#data-table tbody td[data-pa-orig-idx="${c.origIdx}"]`;
            if (!c.visible) {
                css += `${selTh}, ${selTd} { display: none !important; }\n`;
            } else {
                const al = ['right', 'center', 'left'].includes(c.align) ? c.align : 'right';
                css += `${selTh}, ${selTd} { display: table-cell !important; width: ${c.width}px !important; min-width: ${c.width}px !important; max-width: ${c.width}px !important; font-size: ${c.fontSize}px !important; text-align: ${al} !important; overflow: hidden !important; text-overflow: ellipsis !important; }\n`;
                css += `${selTd} * { font-size: ${c.fontSize}px !important; }\n`;
                if (c.color) {
                    css += `${selTd}, ${selTd} *, html.light-theme ${selTd}, html.light-theme ${selTd} * { color: ${c.color} !important; -webkit-text-fill-color: ${c.color} !important; }\n`;
                }
            }
        }
        st.textContent = css;
    }

    function applyConfigToTable(cfg) {
        const clean = normalizeConfig(cfg);
        injectColumnStyleSheet(clean);
        const table = document.getElementById('data-table');
        if (!table) return;
        const headRow = table.querySelector('thead tr');
        if (headRow) {
            const ths = Array.from(headRow.children);
            if (ths.length === DEFAULT_COLS.length) {
                ths.forEach((th, i) => { if (th.dataset.paOrigIdx === undefined) th.dataset.paOrigIdx = String(i); });
                const byOrig = new Map(ths.map(th => [Number(th.dataset.paOrigIdx), th]));
                clean.forEach(c => {
                    const th = byOrig.get(c.origIdx);
                    if (th) headRow.appendChild(th);
                });
            }
        }
        table.querySelectorAll('tbody tr').forEach(tr => {
            const tds = Array.from(tr.children);
            if (tds.length !== DEFAULT_COLS.length) return;
            tds.forEach((td, i) => { if (td.dataset.paOrigIdx === undefined) td.dataset.paOrigIdx = String(i); });
            const byOrig = new Map(tds.map(td => [Number(td.dataset.paOrigIdx), td]));
            clean.forEach(c => {
                const td = byOrig.get(c.origIdx);
                if (td) tr.appendChild(td);
            });
        });
    }

    function hookRenderMasterTable() {
        const orig = window.renderMasterTable;
        if (typeof orig === 'function' && !orig.__paColWrapped) {
            const wrapped = function () {
                const res = orig.apply(this, arguments);
                applyConfigToTable(loadConfig());
                return res;
            };
            wrapped.__paColWrapped = true;
            window.renderMasterTable = wrapped;
        }
    }

    function showToast(msg, ok) {
        if (typeof window.showToast === 'function') { window.showToast(msg, ok ? 'success' : 'warning'); return; }
        const t = document.createElement('div');
        t.textContent = msg;
        t.style.cssText = 'position:fixed;bottom:20px;left:50%;transform:translateX(-50%);z-index:100001;padding:10px 20px;border-radius:10px;font-family:Cairo,sans-serif;font-weight:900;font-size:13px;color:#fff;box-shadow:0 8px 24px rgba(0,0,0,0.4);background:' + (ok ? '#059669' : '#d97706');
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 2600);
    }

    window.openPaColumnCustomizerModal = function () {
        let modal = document.getElementById('pa-col-customizer-modal');
        if (modal) modal.remove();
        let cfg = loadConfig();
        const isLight = document.documentElement.classList.contains('light-theme');
        modal = document.createElement('div');
        modal.id = 'pa-col-customizer-modal';
        modal.style.cssText = 'position:fixed;inset:0;z-index:99999;pointer-events:none;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';

        let mStyle = document.getElementById('pa-col-modal-css');
        if (!mStyle) { mStyle = document.createElement('style'); mStyle.id = 'pa-col-modal-css'; document.body.appendChild(mStyle); }
        mStyle.textContent = `
            #pa-col-drag-card, #pa-col-drag-card * { box-sizing: border-box !important; font-family: 'Cairo', 'Tajawal', sans-serif !important; }
            #pa-col-drag-card { position: fixed !important; top: 56px; left: 50%; transform: translateX(-50%); pointer-events: auto !important; width: min(880px, 96vw) !important; max-height: 86vh !important; display: flex !important; flex-direction: column !important; border-radius: 16px !important; overflow: hidden !important; box-shadow: 0 24px 64px rgba(0,0,0,0.62) !important; background: #0f172a !important; color: #ffffff !important; border: 2.5px solid #38bdf8 !important; }
            #pa-col-drag-handle { padding: 12px 18px !important; display: flex !important; justify-content: space-between !important; align-items: center !important; background: linear-gradient(135deg, #172546, #0b1326) !important; border-bottom: 2px solid #38bdf8 !important; cursor: move !important; user-select: none !important; }
            #pa-col-drag-handle strong { font-size: 14.5px !important; font-weight: 900 !important; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; }
            .pa-cm-grid { display: grid !important; grid-template-columns: 38px minmax(150px, 1fr) 82px 74px 156px 104px 76px !important; gap: 10px !important; align-items: center !important; }
            .pa-cm-head { padding: 9px 18px 7px !important; font-size: 12px !important; font-weight: 900 !important; color: #7dd3fc !important; border-bottom: 1.5px solid rgba(56,189,248,0.28) !important; text-align: center !important; }
            .pa-cm-head span:nth-child(2) { text-align: right !important; }
            #pa-col-list { padding: 10px 18px 14px !important; overflow-y: auto !important; display: flex !important; flex-direction: column !important; gap: 7px !important; flex: 1 !important; }
            .pa-cm-row { padding: 7px 10px !important; border-radius: 10px !important; background: #162340 !important; border: 1.5px solid rgba(56,189,248,0.28) !important; }
            .pa-cm-lbl { font-size: 13px !important; font-weight: 900 !important; color: #ffffff !important; white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; }
            .pa-cm-num { width: 100% !important; min-width: 0 !important; height: 30px !important; padding: 0 6px !important; margin: 0 !important; border-radius: 7px !important; text-align: center !important; font-size: 12.5px !important; font-weight: 900 !important; background: #0b1120 !important; color: #ffffff !important; border: 1.8px solid #38bdf8 !important; }
            .pa-cm-al-grp { display: grid !important; grid-template-columns: repeat(3, 1fr) !important; gap: 3px !important; padding: 2px !important; border-radius: 8px !important; background: #0b1120 !important; border: 1.5px solid rgba(56,189,248,0.4) !important; }
            .pa-cm-al-btn { height: 26px !important; padding: 0 !important; margin: 0 !important; border-radius: 6px !important; font-size: 11px !important; font-weight: 900 !important; cursor: pointer !important; border: 1px solid transparent !important; background: transparent !important; color: #cbd5e1 !important; }
            .pa-cm-al-btn.is-act { background: #0284c7 !important; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; border-color: #7dd3fc !important; }
            .pa-cm-col-grp { display: flex !important; gap: 5px !important; align-items: center !important; justify-content: center !important; }
            .pa-cm-color { width: 54px !important; min-width: 54px !important; height: 30px !important; padding: 2px !important; margin: 0 !important; border-radius: 7px !important; border: 1.8px solid #38bdf8 !important; cursor: pointer !important; background: #0b1120 !important; }
            .pa-cm-ord-grp { display: flex !important; gap: 5px !important; justify-content: center !important; }
            .pa-cm-mini-btn { width: 32px !important; height: 30px !important; padding: 0 !important; margin: 0 !important; border-radius: 7px !important; font-size: 12px !important; font-weight: 900 !important; cursor: pointer !important; background: #1e293b !important; color: #ffffff !important; border: 1.6px solid #38bdf8 !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; }
            .pa-cm-mini-btn:disabled { opacity: 0.32 !important; cursor: not-allowed !important; }
            .pa-cm-foot { padding: 11px 18px !important; display: flex !important; justify-content: space-between !important; align-items: center !important; gap: 10px !important; border-top: 2px solid rgba(56,189,248,0.32) !important; background: #0b1326 !important; }
            html.light-theme #pa-col-drag-card { background: #faf3e8 !important; color: #000000 !important; border: 3px solid #1a0902 !important; box-shadow: 0 20px 52px rgba(26,9,2,0.38) !important; }
            html.light-theme #pa-col-drag-handle { background: linear-gradient(135deg, #2b1204, #451a03) !important; border-bottom: 3px solid #1a0902 !important; }
            html.light-theme .pa-cm-head { background: #ebd9be !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; border-bottom: 2px solid #2b1204 !important; }
            html.light-theme .pa-cm-row { background: #ffffff !important; border: 2px solid #3f1d0b !important; box-shadow: 0 2px 0 rgba(26,9,2,0.12) !important; }
            html.light-theme .pa-cm-lbl { color: #000000 !important; -webkit-text-fill-color: #000000 !important; }
            html.light-theme .pa-cm-num { background: #ffffff !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; border: 2px solid #1a0902 !important; }
            html.light-theme .pa-cm-al-grp { background: #ede0cc !important; border: 2px solid #1a0902 !important; }
            html.light-theme .pa-cm-al-btn { color: #000000 !important; -webkit-text-fill-color: #000000 !important; }
            html.light-theme .pa-cm-al-btn.is-act { background: #075985 !important; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; border: 1.5px solid #082f49 !important; }
            html.light-theme .pa-cm-color { background: #ffffff !important; border: 2px solid #1a0902 !important; }
            html.light-theme .pa-cm-mini-btn { background: #f3e5cf !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; border: 2px solid #1a0902 !important; }
            html.light-theme .pa-cm-foot { background: #ebd9be !important; border-top: 2.5px solid #1a0902 !important; }
        `;

        const alBtn = (idx, cur, val, lbl) => `<button type="button" class="pa-cm-al-btn ${cur === val ? 'is-act' : ''}" data-pa-act="align" data-val="${val}" data-idx="${idx}" title="محاذاة ${lbl}">${lbl}</button>`;
        const renderRows = () => cfg.map((c, idx) => `
            <div class="pa-cm-grid pa-cm-row">
                <div style="display:flex;justify-content:center;"><input type="checkbox" ${c.visible ? 'checked' : ''} data-pa-act="vis" data-idx="${idx}" title="إظهار / إخفاء العمود" style="width:18px;height:18px;cursor:pointer;accent-color:#059669;"></div>
                <span class="pa-cm-lbl">${c.label}</span>
                <input type="number" class="pa-cm-num" min="36" max="600" step="10" value="${c.width}" data-pa-act="width" data-idx="${idx}" title="عرض العمود (px)">
                <input type="number" class="pa-cm-num" min="10" max="28" value="${c.fontSize}" data-pa-act="fs" data-idx="${idx}" title="حجم الخط (px)">
                <div class="pa-cm-al-grp">${alBtn(idx, c.align, 'right', 'يمين')}${alBtn(idx, c.align, 'center', 'وسط')}${alBtn(idx, c.align, 'left', 'يسار')}</div>
                <div class="pa-cm-col-grp">
                    <input type="color" class="pa-cm-color" value="${c.color || (isLight ? '#000000' : '#ffffff')}" data-pa-act="col" data-idx="${idx}" title="لون نص العمود">
                    <button type="button" class="pa-cm-mini-btn" data-pa-act="clrcol" data-idx="${idx}" title="استعادة اللون الافتراضي">${c.color ? '✖' : '—'}</button>
                </div>
                <div class="pa-cm-ord-grp">
                    <button type="button" class="pa-cm-mini-btn" data-pa-act="up" data-idx="${idx}" ${idx === 0 ? 'disabled' : ''} title="تحريك يمين">▲</button>
                    <button type="button" class="pa-cm-mini-btn" data-pa-act="dn" data-idx="${idx}" ${idx === cfg.length - 1 ? 'disabled' : ''} title="تحريك يسار">▼</button>
                </div>
            </div>`).join('');

        modal.innerHTML = `<div id="pa-col-drag-card">
            <div id="pa-col-drag-handle" title="اسحب لتحريك النافذة يميناً ويساراً">
                <strong>✥ تخصيص الأعمدة (اسحب من هنا للتحريك يميناً ويساراً)</strong>
                <button type="button" id="pa-col-close" style="padding:5px 12px;border-radius:8px;cursor:pointer;font-weight:900;background:#b91c1c;color:#fff;-webkit-text-fill-color:#fff;border:1.8px solid #fecaca;">✖ إغلاق</button>
            </div>
            <div class="pa-cm-grid pa-cm-head">
                <span>إظهار</span><span>العمود</span><span>العرض px</span><span>الخط px</span><span>المحاذاة</span><span>اللون</span><span>الترتيب</span>
            </div>
            <div id="pa-col-list">${renderRows()}</div>
            <div class="pa-cm-foot">
                <button type="button" id="pa-col-reset" style="padding:8px 16px;border-radius:9px;cursor:pointer;font-weight:900;font-size:13px;background:#b45309;color:#fff;-webkit-text-fill-color:#fff;border:2px solid #451a03;">استعادة الافتراضي</button>
                <button type="button" id="pa-col-save" style="padding:8px 22px;border-radius:9px;cursor:pointer;font-weight:900;font-size:13px;background:#047857;color:#fff;-webkit-text-fill-color:#fff;border:2px solid #022c22;">حفظ وتطبيق نهائياً</button>
            </div>
        </div>`;

        document.body.appendChild(modal);
        // Enable free dragging (left/right/up/down) by header handle
        const dragCard = modal.querySelector('#pa-col-drag-card');
        const dragHandle = modal.querySelector('#pa-col-drag-handle');
        let dragging = false, sx = 0, sy = 0, origL = 0, origT = 0;
        const onMove = (ev) => {
            if (!dragging) return;
            const pt = ev.touches ? ev.touches[0] : ev;
            const nl = Math.max(8, Math.min(window.innerWidth - dragCard.offsetWidth - 8, origL + (pt.clientX - sx)));
            const nt = Math.max(8, Math.min(window.innerHeight - 60, origT + (pt.clientY - sy)));
            dragCard.style.left = nl + 'px'; dragCard.style.top = nt + 'px';
        };
        const onUp = () => { dragging = false; document.removeEventListener('mousemove', onMove); document.removeEventListener('mouseup', onUp); document.removeEventListener('touchmove', onMove); document.removeEventListener('touchend', onUp); };
        const onDown = (ev) => {
            if (ev.target.closest('button')) return;
            const rect = dragCard.getBoundingClientRect();
            dragCard.style.transform = 'none'; dragCard.style.left = rect.left + 'px'; dragCard.style.top = rect.top + 'px';
            const pt = ev.touches ? ev.touches[0] : ev;
            dragging = true; sx = pt.clientX; sy = pt.clientY; origL = rect.left; origT = rect.top;
            document.addEventListener('mousemove', onMove); document.addEventListener('mouseup', onUp);
            document.addEventListener('touchmove', onMove, { passive: true }); document.addEventListener('touchend', onUp);
        };
        dragHandle.addEventListener('mousedown', onDown);
        dragHandle.addEventListener('touchstart', onDown, { passive: true });
        const listEl = modal.querySelector('#pa-col-list');
        const refreshList = () => { listEl.innerHTML = renderRows(); applyConfigToTable(cfg); };

        const handleField = (e) => {
            const act = e.target.dataset.paAct, idx = Number(e.target.dataset.idx);
            if (!act || isNaN(idx) || !cfg[idx]) return;
            if (act === 'vis') cfg[idx].visible = e.target.checked;
            else if (act === 'width') cfg[idx].width = Math.max(36, Math.min(600, parseInt(e.target.value, 10) || 90));
            else if (act === 'fs') cfg[idx].fontSize = Math.max(10, Math.min(28, parseInt(e.target.value, 10) || 13));
            else if (act === 'col') { cfg[idx].color = e.target.value; refreshList(); return; }
            applyConfigToTable(cfg);
        };
        listEl.addEventListener('input', handleField);
        listEl.addEventListener('change', handleField);
        listEl.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-pa-act]');
            if (!btn) return;
            const act = btn.dataset.paAct, idx = Number(btn.dataset.idx);
            if (isNaN(idx) || !cfg[idx]) return;
            if (act === 'up' && idx > 0) { [cfg[idx - 1], cfg[idx]] = [cfg[idx], cfg[idx - 1]]; refreshList(); }
            else if (act === 'dn' && idx < cfg.length - 1) { [cfg[idx + 1], cfg[idx]] = [cfg[idx], cfg[idx + 1]]; refreshList(); }
            else if (act === 'clrcol') { cfg[idx].color = ''; refreshList(); }
            else if (act === 'align') { cfg[idx].align = btn.dataset.val || 'right'; refreshList(); }
        });

        modal.querySelector('#pa-col-close').onclick = () => { applyConfigToTable(loadConfig()); modal.remove(); };
        modal.onclick = (e) => { if (e.target === modal) { applyConfigToTable(loadConfig()); modal.remove(); } };
        modal.querySelector('#pa-col-reset').onclick = async () => {
            cfg = DEFAULT_COLS.map(c => Object.assign({}, c));
            await saveConfig(cfg);
            refreshList();
            showToast('تمت استعادة الإعدادات الافتراضية للأعمدة', true);
        };
        modal.querySelector('#pa-col-save').onclick = async (e) => {
            const btn = e.currentTarget;
            btn.disabled = true; btn.textContent = 'جاري الحفظ...';
            applyConfigToTable(cfg);
            const ok = await saveConfig(cfg);
            modal.remove();
            showToast(ok ? 'تم حفظ وتطبيق إعدادات الأعمدة نهائياً' : 'تم الحفظ محلياً في المتصفح', ok);
        };
    };

    // Hydrate from MySQL server once on load & apply cleanly
    fetch('api/get_grid_config.php?grid_id=' + encodeURIComponent(GRID_ID) + '&_t=' + Date.now(), { headers: getHeaders() })
        .then(r => r.json())
        .then(d => {
            if (d && Array.isArray(d.config) && d.config.length === DEFAULT_COLS.length) {
                const clean = normalizeConfig(d.config);
                localStorage.setItem(LS_KEY, JSON.stringify(clean));
                applyConfigToTable(clean);
            }
        }).catch(() => {});

    const init = () => { hookRenderMasterTable(); applyConfigToTable(loadConfig()); };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
    else init();
    window.addEventListener('load', init, { once: true });
})();
