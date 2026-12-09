/* Governed Per-Screen & Per-Table Column Customizer (Strict Isolation Engine 2027) */
(function () {
  if (window.__SCOPED_COL_CUSTOMIZER_INIT__) return;
  window.__SCOPED_COL_CUSTOMIZER_INIT__ = true;

  const STATE = { configs: {}, observers: {}, active: null, temp: null, selIdx: 0 };
  const EXCLUDED_TABLES = new Set(['pos-grid', 'grn-items-table', 'receive-items-table']);
  const pageSlug = () => ((location.pathname.split('/').pop() || 'index').replace(/\.php$/i, '').replace(/[^a-zA-Z0-9_-]/g, '_') || 'page');
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  const lsKey = gid => 'erp_scoped_grid_v1_' + gid;

  function findTable(target) {
    if (target instanceof HTMLTableElement) return target;
    if (typeof target === 'string' && target !== 'auto') {
      const el = document.querySelector(target);
      if (el && el.tagName === 'TABLE') return el;
      if (el) { const sub = el.querySelector('table'); if (sub) return sub; }
    }
    const cands = Array.from(document.querySelectorAll('table')).filter(t => {
      if (EXCLUDED_TABLES.has(t.id) || t.closest('#uni-col-props-modal, #grid-settings-modal, .modal-overlay')) return false;
      const ths = t.querySelectorAll('thead tr:first-child th');
      if (ths.length < 3) return false;
      const r = t.getBoundingClientRect();
      return r.width > 120 && (r.height > 20 || t.offsetParent !== null);
    });
    cands.sort((a, b) => (b.getBoundingClientRect().width * Math.max(1, b.querySelectorAll('thead th').length)) - (a.getBoundingClientRect().width * Math.max(1, a.querySelectorAll('thead th').length)));
    return cands[0] || null;
  }

  function ensureTableMeta(table, forcedGridId, forcedTitle) {
    if (!table) return null;
    if (!table.id) table.id = 'sc_tbl_' + pageSlug() + '_' + Math.random().toString(36).slice(2, 7);
    const gid = (forcedGridId || table.dataset.scopedGrid || ('scoped_' + pageSlug() + '_' + table.id)).replace(/[^a-zA-Z0-9_\-:.]/g, '_');
    const title = forcedTitle || table.dataset.scopedTitle || (document.title.split('|')[0].trim() + ' — ' + table.id);
    table.dataset.scopedGrid = gid;
    table.dataset.scopedTitle = title;
    const ths = Array.from(table.querySelectorAll('thead tr:first-child th'));
    ths.forEach((th, i) => {
      if (!th.dataset.scol) th.dataset.scol = th.getAttribute('data-col-id') || th.getAttribute('data-col') || ('c' + i);
      if (!th.dataset.origLabel) th.dataset.origLabel = th.textContent.trim() || ('عمود ' + (i + 1));
    });
    tagRows(table);
    return { gid, title, table };
  }

  function tagRows(table) {
    const ths = Array.from(table.querySelectorAll('thead tr:first-child th'));
    if (!ths.length) return;
    // Map original DOM order (saved on first discovery) -> scol id
    if (!table._origColOrder) table._origColOrder = ths.map((th, i) => th.dataset.scol || ('c' + i));
    const origIds = table._origColOrder;
    table.querySelectorAll('tbody tr').forEach(tr => {
      const tds = Array.from(tr.children).filter(c => c.tagName === 'TD' || c.tagName === 'TH');
      if (tds.length !== origIds.length) return;
      tds.forEach((td, i) => {
        if (!td.dataset.scol) td.dataset.scol = td.getAttribute('data-col-id') || td.getAttribute('data-col') || origIds[i];
      });
    });
  }

  function defaultConfig(table, gid, title) {
    const ths = Array.from(table.querySelectorAll('thead tr:first-child th'));
    const origIds = table._origColOrder || ths.map((th, i) => th.dataset.scol || ('c' + i));
    const thById = {};
    ths.forEach(th => { thById[th.dataset.scol] = th; });
    return {
      grid_id: gid, title, version: 1,
      fontFamily: "'Cairo', 'Tajawal', sans-serif", fontSize: 15, fontWeight: '800', align: 'center', fontColor: '',
      columns: origIds.map((cid, idx) => {
        const th = thById[cid];
        const w = th ? Math.round(th.getBoundingClientRect().width || 0) : 0;
        const ta = th ? (th.style.textAlign || '') : '';
        return {
          id: cid, label: (th && th.dataset.origLabel) || ('عمود ' + (idx + 1)),
          visible: true, width: w > 40 ? (w + 'px') : 'auto',
          fontSize: '', fontWeight: '', align: ta || '', color: ''
        };
      })
    };
  }

  function mergeConfig(def, saved) {
    if (!saved || !Array.isArray(saved.columns) || !saved.columns.length) return def;
    const defMap = {}; def.columns.forEach(c => { defMap[c.id] = c; });
    const outCols = []; const seen = new Set();
    saved.columns.forEach(sc => {
      if (!sc || !sc.id || !defMap[sc.id] || seen.has(sc.id)) return;
      seen.add(sc.id);
      outCols.push(Object.assign({}, defMap[sc.id], sc));
    });
    def.columns.forEach(dc => { if (!seen.has(dc.id)) outCols.push(Object.assign({}, dc)); });
    return Object.assign({}, def, saved, { grid_id: def.grid_id, title: def.title, columns: outCols });
  }

  function applyConfig(table, cfg) {
    if (!table || !cfg || !Array.isArray(cfg.columns)) return;
    tagRows(table);
    const tid = table.id;
    const styleId = 'scoped-grid-css-' + cfg.grid_id.replace(/[^a-zA-Z0-9_-]/g, '_');
    let st = document.getElementById(styleId);
    if (!st) { st = document.createElement('style'); st.id = styleId; document.head.appendChild(st); }

    const gFont = cfg.fontFamily || "'Cairo', 'Tajawal', sans-serif";
    const gSize = (parseInt(cfg.fontSize, 10) || 15) + 'px';
    const gWt = cfg.fontWeight || '800';
    const gAlign = cfg.align || 'center';
    const gClr = (cfg.fontColor || '').trim();

    let css = `html body table#${tid}, html body table#${tid} th, html body table#${tid} td { font-family: ${gFont} !important; }`;
    cfg.columns.forEach(col => {
      const selTh = `html body table#${tid} thead tr th[data-scol="${col.id}"]`;
      const selTd = `html body table#${tid} tbody tr td[data-scol="${col.id}"]`;
      if (col.visible === false) {
        css += `${selTh}, ${selTd} { display: none !important; }`;
        return;
      }
      const wRaw = String(col.width || '').trim();
      const wPx = (wRaw && wRaw !== 'auto' && parseInt(wRaw, 10) > 25) ? (parseInt(wRaw, 10) + 'px') : '';
      const wRule = wPx ? `width:${wPx} !important;min-width:${wPx} !important;max-width:${wPx} !important;` : '';
      const al = col.align || gAlign;
      const fs = col.fontSize ? (parseInt(col.fontSize, 10) + 'px') : gSize;
      const fw = col.fontWeight || gWt;
      const clr = (col.color || gClr || '').trim();
      const clrRule = clr ? `color:${clr} !important;-webkit-text-fill-color:${clr} !important;` : '';
      css += `${selTh} { display:table-cell !important; position:relative; ${wRule} text-align:${al} !important; font-size:${fs} !important; font-weight:900 !important; ${clrRule} }`;
      css += `${selTd} { display:table-cell !important; ${wRule} text-align:${al} !important; font-size:${fs} !important; font-weight:${fw} !important; ${clrRule} }`;
      if (clr) {
        css += `${selTd} > span, ${selTd} > div > span { color:${clr} !important;-webkit-text-fill-color:${clr} !important; }`;
      }
    });
    st.textContent = css;

    // Reorder thead & tbody cells strictly inside THIS table
    const theadTr = table.querySelector('thead tr:first-child');
    if (theadTr) {
      cfg.columns.forEach(col => {
        const th = theadTr.querySelector(`th[data-scol="${col.id}"]`);
        if (th) {
          const resizer = th.querySelector('.sc-col-resizer');
          if (col.label && th.dataset.appliedLabel !== col.label) {
            th.dataset.appliedLabel = col.label;
            // Preserve only text label cleanly
            Array.from(th.childNodes).forEach(n => { if (n !== resizer) n.remove(); });
            th.insertBefore(document.createTextNode(col.label), resizer || null);
          }
          theadTr.appendChild(th);
        }
      });
    }
    table.querySelectorAll('tbody tr').forEach(tr => {
      const cells = Array.from(tr.children).filter(c => c.dataset && c.dataset.scol);
      if (cells.length < 2) return;
      const byId = {}; cells.forEach(c => { byId[c.dataset.scol] = c; });
      cfg.columns.forEach(col => { if (byId[col.id]) tr.appendChild(byId[col.id]); });
    });

    bindTableInteractions(table, cfg.grid_id);
    watchTbody(table, cfg.grid_id);
  }

  function watchTbody(table, gid) {
    const tbody = table.querySelector('tbody');
    if (!tbody || STATE.observers[gid]) return;
    let raf = 0;
    const obs = new MutationObserver(() => {
      if (raf) return;
      raf = requestAnimationFrame(() => {
        raf = 0;
        const cfg = STATE.configs[gid];
        if (!cfg) return;
        obs.disconnect();
        tagRows(table);
        table.querySelectorAll('tbody tr').forEach(tr => {
          const cells = Array.from(tr.children).filter(c => c.dataset && c.dataset.scol);
          if (cells.length < 2) return;
          const byId = {}; cells.forEach(c => { byId[c.dataset.scol] = c; });
          cfg.columns.forEach(col => { if (byId[col.id]) tr.appendChild(byId[col.id]); });
        });
        obs.observe(tbody, { childList: true });
      });
    });
    obs.observe(tbody, { childList: true });
    STATE.observers[gid] = obs;
  }

  function bindTableInteractions(table, gid) {
    // Live mouse drag resizers on thead th
    table.querySelectorAll('thead tr:first-child th[data-scol]').forEach(th => {
      if (th.querySelector('.sc-col-resizer')) return;
      const h = document.createElement('span');
      h.className = 'sc-col-resizer';
      h.title = 'اسحب لتغيير عرض العمود';
      h.style.cssText = 'position:absolute;left:0;top:0;width:6px;height:100%;cursor:col-resize;z-index:5;';
      h.addEventListener('mousedown', e => {
        e.preventDefault(); e.stopPropagation();
        const startX = e.clientX, startW = th.getBoundingClientRect().width || 100;
        const cid = th.dataset.scol;
        const onMove = mv => {
          const nw = Math.max(48, Math.round(startW + (startX - mv.clientX))); // RTL: dragging left widens
          th.style.setProperty('width', nw + 'px', 'important');
          th.style.setProperty('min-width', nw + 'px', 'important');
        };
        const onUp = () => {
          document.removeEventListener('mousemove', onMove);
          document.removeEventListener('mouseup', onUp);
          const cfg = STATE.configs[gid];
          if (!cfg) return;
          const col = cfg.columns.find(c => c.id === cid);
          if (col) {
            col.width = Math.max(48, Math.round(th.getBoundingClientRect().width)) + 'px';
            applyConfig(table, cfg);
            persistConfig(gid, cfg, false);
          }
        };
        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
      });
      th.appendChild(h);
    });

    // Right-click on table header opens THIS table's isolated customizer on the clicked column
    if (!table._scCtxBound) {
      table._scCtxBound = true;
      table.addEventListener('contextmenu', e => {
        const th = e.target && e.target.closest ? e.target.closest('thead th[data-scol]') : null;
        if (!th) return;
        e.preventDefault(); e.stopPropagation();
        window.openScopedTableCustomizer(table, gid, table.dataset.scopedTitle, th.dataset.scol);
      });
    }
  }

  async function persistConfig(gid, cfg, notify) {
    try { localStorage.setItem(lsKey(gid), JSON.stringify(cfg)); } catch (_) {}
    try {
      const headers = { 'Content-Type': 'application/json' };
      const tok = localStorage.getItem('magaies_auth_token') || localStorage.getItem('auth_token') || '';
      if (tok) { headers['Authorization'] = 'Bearer ' + tok; headers['X-Auth-Token'] = tok; }
      await fetch('api/save_grid_config.php', { method: 'POST', headers, body: JSON.stringify({ grid_id: gid, config: cfg }) });
    } catch (_) {}
    if (notify && typeof window.logSystemAction === 'function') {
      try { window.logSystemAction('GRID_COL_CUSTOMIZE', `تخصيص أعمدة الجدول المعزول [${gid}] (${cfg.title || ''})`, { grid_id: gid, cols: cfg.columns.length }); } catch (_) {}
    }
  }

  async function loadConfig(table, gid, title) {
    const def = defaultConfig(table, gid, title);
    let saved = null;
    try { const raw = localStorage.getItem(lsKey(gid)); if (raw) saved = JSON.parse(raw); } catch (_) {}
    if (saved) {
      const merged = mergeConfig(def, saved);
      STATE.configs[gid] = merged;
      applyConfig(table, merged);
    }
    try {
      const res = await fetch('api/get_grid_config.php?grid_id=' + encodeURIComponent(gid) + '&_t=' + Date.now(), { cache: 'no-store' });
      const data = await res.json();
      if (data && data.config && Array.isArray(data.config.columns)) {
        const merged = mergeConfig(def, data.config);
        STATE.configs[gid] = merged;
        try { localStorage.setItem(lsKey(gid), JSON.stringify(merged)); } catch (_) {}
        applyConfig(table, merged);
        return merged;
      }
    } catch (_) {}
    if (!STATE.configs[gid]) STATE.configs[gid] = def;
    return STATE.configs[gid];
  }

  function ensureModal() {
    let m = document.getElementById('uni-col-props-modal');
    if (m) return m;
    const css = document.createElement('style');
    css.id = 'uni-col-props-style';
    css.textContent = `
      #uni-col-props-modal{display:none;position:fixed;inset:0;z-index:2147483645;background:rgba(2,6,23,.65);align-items:center;justify-content:center;padding:12px;direction:rtl;font-family:'Cairo','Tajawal',sans-serif}
      #uni-col-props-modal .ucp-box{width:min(940px,96vw);max-height:90vh;background:#0f172a;color:#fff;border:2px solid #38bdf8;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.65);display:flex;flex-direction:column;overflow:hidden}
      :root.light-theme #uni-col-props-modal .ucp-box{background:var(--lt-surface,#faf6ef);color:#120500;border-color:var(--lt-border,#8b5a2b)}
      #uni-col-props-modal .ucp-hdr{padding:12px 18px;background:linear-gradient(135deg,#1e3a8a,#0f172a);color:#fff;display:flex;align-items:center;justify-content:space-between;gap:10px;border-bottom:2px solid rgba(56,189,248,.4);cursor:move}
      #uni-col-props-modal .ucp-badge{font-size:11px;font-weight:900;background:rgba(16,185,129,.22);border:1px solid #34d399;color:#a7f3d0;padding:3px 9px;border-radius:20px}
      #uni-col-props-modal .ucp-body{display:grid;grid-template-columns:1fr 1.25fr;gap:14px;padding:14px 16px;overflow-y:auto;flex:1}
      @media(max-width:740px){#uni-col-props-modal .ucp-body{grid-template-columns:1fr}}
      #uni-col-props-modal .ucp-list{display:flex;flex-direction:column;gap:6px;max-height:54vh;overflow-y:auto;padding-left:4px}
      #uni-col-props-modal .ucp-row{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:10px;background:rgba(255,255,255,.06);border:1.5px solid rgba(148,163,184,.25);cursor:pointer;font-weight:800;font-size:.9rem}
      :root.light-theme #uni-col-props-modal .ucp-row{background:#fff;color:#120500;border-color:var(--lt-border,#c8b496)}
      #uni-col-props-modal .ucp-row.sel{border-color:#38bdf8;background:rgba(14,165,233,.18)}
      :root.light-theme #uni-col-props-modal .ucp-row.sel{background:#e0f2fe;border-color:#0284c7}
      #uni-col-props-modal .ucp-mv{width:28px;height:28px;border-radius:7px;border:1.5px solid #64748b;background:#1e293b;color:#fff;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center}
      :root.light-theme #uni-col-props-modal .ucp-mv{background:#f1f5f9;color:#0f172a;border-color:#64748b}
      #uni-col-props-modal .ucp-panel{background:rgba(255,255,255,.04);border:1.5px solid rgba(148,163,184,.25);border-radius:12px;padding:12px 14px;display:flex;flex-direction:column;gap:10px}
      :root.light-theme #uni-col-props-modal .ucp-panel{background:#fff;border-color:var(--lt-border,#c8b496);color:#120500}
      #uni-col-props-modal .ucp-g2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
      #uni-col-props-modal label{display:flex;flex-direction:column;gap:4px;font-size:.8rem;font-weight:900}
      #uni-col-props-modal input[type=text],#uni-col-props-modal input[type=number],#uni-col-props-modal select{height:36px;padding:0 10px;border-radius:8px;border:1.5px solid #475569;background:#0b1120;color:#fff;font-weight:800;font-family:inherit}
      :root.light-theme #uni-col-props-modal input[type=text],:root.light-theme #uni-col-props-modal input[type=number],:root.light-theme #uni-col-props-modal select{background:#fff;color:#000;border-color:#8b5a2b}
      #uni-col-props-modal .ucp-ftr{padding:11px 16px;border-top:1.5px solid rgba(148,163,184,.25);display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
      #uni-col-props-modal .ucp-btn{height:38px;padding:0 16px;border-radius:10px;font-weight:900;font-size:.9rem;cursor:pointer;border:none;font-family:inherit;display:inline-flex;align-items:center;gap:6px}
    `;
    document.head.appendChild(css);

    m = document.createElement('div');
    m.id = 'uni-col-props-modal';
    m.innerHTML = `
      <div class="ucp-box">
        <div class="ucp-hdr">
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <span style="font-size:1.35rem">⚙️</span>
            <div>
              <div id="ucp-title" style="font-weight:900;font-size:1.05rem">خصائص الأعمدة المستقلة</div>
              <div style="font-size:.75rem;opacity:.85">التخصيص محصور ومعزول تماماً لهذا الجدول فقط دون التأثير على أي شاشة أخرى</div>
            </div>
            <span id="ucp-gid-badge" class="ucp-badge"></span>
          </div>
          <button type="button" id="ucp-close" style="background:transparent;border:none;color:#fff;font-size:1.4rem;cursor:pointer;font-weight:900">✕</button>
        </div>
        <div class="ucp-body">
          <div>
            <div style="font-weight:900;font-size:.88rem;margin-bottom:7px;display:flex;justify-content:space-between;align-items:center">
              <span>📋 أعمدة هذا الجدول (إظهار / إخفاء / ترتيب)</span>
              <span style="font-size:.74rem;opacity:.75">اضغط على عمود لتنسيقه</span>
            </div>
            <div id="ucp-col-list" class="ucp-list"></div>
          </div>
          <div class="ucp-panel">
            <div style="font-weight:900;font-size:.9rem;border-bottom:1px solid rgba(148,163,184,.25);padding-bottom:6px">🎨 تنسيق العمود المحدد: <span id="ucp-cur-lbl" style="color:#38bdf8"></span></div>
            <div class="ucp-g2">
              <label>عنوان العمود<input type="text" id="ucp-c-label"></label>
              <label>عرض العمود (px أو auto)<input type="text" id="ucp-c-width" placeholder="auto أو 160px"></label>
              <label>حجم خط العمود (px)<input type="number" id="ucp-c-size" min="10" max="34" placeholder="افتراضي الجدول"></label>
              <label>سُمك خط العمود<select id="ucp-c-weight"><option value="">افتراضي الجدول</option><option value="400">عادي</option><option value="700">عريض</option><option value="900">فائق (900)</option></select></label>
              <label>المحاذاة<select id="ucp-c-align"><option value="">افتراضي الجدول</option><option value="right">يمين</option><option value="center">وسط</option><option value="left">يسار</option></select></label>
              <label>لون العمود (اختر أو اتركه فارغاً للتلقائي)
                <div style="display:flex;gap:6px;align-items:center">
                  <input type="color" id="ucp-c-color-pick" value="#38bdf8" style="width:42px;height:36px;padding:2px;border-radius:8px;cursor:pointer">
                  <input type="text" id="ucp-c-color" placeholder="تلقائي" style="flex:1;direction:ltr">
                  <button type="button" id="ucp-c-color-clr" title="لون تلقائي" style="height:36px;padding:0 8px;border-radius:8px;border:1px solid #64748b;background:transparent;color:inherit;cursor:pointer;font-weight:900">↺</button>
                </div>
              </label>
            </div>
            <div style="font-weight:900;font-size:.86rem;border-top:1px solid rgba(148,163,184,.25);padding-top:8px;margin-top:2px">🌐 الإعدادات العامة لهذا الجدول فقط</div>
            <div class="ucp-g2">
              <label>نوع الخط<select id="ucp-g-font"><option value="'Cairo', 'Tajawal', sans-serif">Cairo (مقترح)</option><option value="'Tajawal', sans-serif">Tajawal</option><option value="'Outfit', 'Cairo', sans-serif">Outfit أرقام</option><option value="Tahoma, Arial, sans-serif">Tahoma</option></select></label>
              <label>حجم الخط العام (px)<input type="number" id="ucp-g-size" min="11" max="28"></label>
              <label>سُمك الخط العام<select id="ucp-g-weight"><option value="400">عادي</option><option value="700">عريض</option><option value="800">قوي (800)</option><option value="900">فائق (900)</option></select></label>
              <label>المحاذاة العامة<select id="ucp-g-align"><option value="right">يمين</option><option value="center">وسط</option><option value="left">يسار</option></select></label>
            </div>
          </div>
        </div>
        <div class="ucp-ftr">
          <button type="button" id="ucp-reset" class="ucp-btn" style="background:rgba(239,68,68,.18);color:#f87171;border:1.5px solid rgba(239,68,68,.45)">↺ استعادة افتراضي هذا الجدول</button>
          <div style="display:flex;gap:8px">
            <button type="button" id="ucp-cancel" class="ucp-btn" style="background:rgba(148,163,184,.2);color:inherit">إلغاء</button>
            <button type="button" id="ucp-save" class="ucp-btn" style="background:linear-gradient(135deg,#059669,#10b981);color:#fff;box-shadow:0 4px 14px rgba(16,185,129,.35)">💾 حفظ نهائي في قاعدة البيانات</button>
          </div>
        </div>
      </div>`;
    document.body.appendChild(m);

    const close = () => { m.style.display = 'none'; };
    m.querySelector('#ucp-close').onclick = close;
    m.querySelector('#ucp-cancel').onclick = () => {
      if (STATE.active && STATE.configs[STATE.active.gid]) applyConfig(STATE.active.table, STATE.configs[STATE.active.gid]);
      close();
    };
    m.addEventListener('click', e => { if (e.target === m) m.querySelector('#ucp-cancel').click(); });

    const liveSync = () => {
      if (!STATE.active || !STATE.temp) return;
      const col = STATE.temp.columns[STATE.selIdx];
      if (col) {
        col.label = m.querySelector('#ucp-c-label').value.trim() || col.label;
        col.width = m.querySelector('#ucp-c-width').value.trim() || 'auto';
        col.fontSize = m.querySelector('#ucp-c-size').value.trim();
        col.fontWeight = m.querySelector('#ucp-c-weight').value;
        col.align = m.querySelector('#ucp-c-align').value;
        col.color = m.querySelector('#ucp-c-color').value.trim();
      }
      STATE.temp.fontFamily = m.querySelector('#ucp-g-font').value;
      STATE.temp.fontSize = parseInt(m.querySelector('#ucp-g-size').value, 10) || 15;
      STATE.temp.fontWeight = m.querySelector('#ucp-g-weight').value;
      STATE.temp.align = m.querySelector('#ucp-g-align').value;
      applyConfig(STATE.active.table, STATE.temp);
      renderList();
    };

    ['#ucp-c-label', '#ucp-c-width', '#ucp-c-size', '#ucp-c-weight', '#ucp-c-align', '#ucp-c-color', '#ucp-g-font', '#ucp-g-size', '#ucp-g-weight', '#ucp-g-align'].forEach(sel => {
      const el = m.querySelector(sel);
      el.addEventListener('input', liveSync);
      el.addEventListener('change', liveSync);
    });
    m.querySelector('#ucp-c-color-pick').addEventListener('input', e => { m.querySelector('#ucp-c-color').value = e.target.value; liveSync(); });
    m.querySelector('#ucp-c-color-clr').onclick = () => { m.querySelector('#ucp-c-color').value = ''; liveSync(); };

    m.querySelector('#ucp-save').onclick = async () => {
      if (!STATE.active || !STATE.temp) return;
      const gid = STATE.active.gid;
      STATE.configs[gid] = JSON.parse(JSON.stringify(STATE.temp));
      applyConfig(STATE.active.table, STATE.configs[gid]);
      await persistConfig(gid, STATE.configs[gid], true);
      close();
      if (typeof window.showToast === 'function') window.showToast('✅ تم حفظ خصائص أعمدة هذا الجدول نهائياً بشكل مستقل', 'success');
    };

    m.querySelector('#ucp-reset').onclick = async () => {
      if (!STATE.active) return;
      const { table, gid, title } = STATE.active;
      const def = defaultConfig(table, gid, title);
      STATE.temp = JSON.parse(JSON.stringify(def));
      STATE.configs[gid] = JSON.parse(JSON.stringify(def));
      STATE.selIdx = 0;
      applyConfig(table, def);
      await persistConfig(gid, def, true);
      populatePanel(); renderList();
    };

    return m;
  }

  function populatePanel() {
    const m = document.getElementById('uni-col-props-modal');
    if (!m || !STATE.temp) return;
    const col = STATE.temp.columns[STATE.selIdx] || STATE.temp.columns[0];
    if (!col) return;
    m.querySelector('#ucp-cur-lbl').textContent = col.label;
    m.querySelector('#ucp-c-label').value = col.label || '';
    m.querySelector('#ucp-c-width').value = col.width || 'auto';
    m.querySelector('#ucp-c-size').value = col.fontSize || '';
    m.querySelector('#ucp-c-weight').value = col.fontWeight || '';
    m.querySelector('#ucp-c-align').value = col.align || '';
    m.querySelector('#ucp-c-color').value = col.color || '';
    if (/^#[0-9a-f]{6}$/i.test(col.color || '')) m.querySelector('#ucp-c-color-pick').value = col.color;
    m.querySelector('#ucp-g-font').value = STATE.temp.fontFamily || "'Cairo', 'Tajawal', sans-serif";
    m.querySelector('#ucp-g-size').value = STATE.temp.fontSize || 15;
    m.querySelector('#ucp-g-weight').value = STATE.temp.fontWeight || '800';
    m.querySelector('#ucp-g-align').value = STATE.temp.align || 'center';
  }

  function renderList() {
    const list = document.getElementById('ucp-col-list');
    if (!list || !STATE.temp) return;
    list.innerHTML = STATE.temp.columns.map((c, idx) => `
      <div class="ucp-row${idx === STATE.selIdx ? ' sel' : ''}" data-idx="${idx}">
        <input type="checkbox" class="ucp-chk" data-idx="${idx}" ${c.visible !== false ? 'checked' : ''} style="width:18px;height:18px;cursor:pointer">
        <span style="flex:1">${esc(c.label)}</span>
        <button type="button" class="ucp-mv" data-dir="-1" data-idx="${idx}" title="تحريك لأعلى" ${idx === 0 ? 'disabled style="opacity:.35"' : ''}>▲</button>
        <button type="button" class="ucp-mv" data-dir="1" data-idx="${idx}" title="تحريك لأسفل" ${idx === STATE.temp.columns.length - 1 ? 'disabled style="opacity:.35"' : ''}>▼</button>
      </div>`).join('');
    list.querySelectorAll('.ucp-row').forEach(r => {
      r.onclick = e => {
        if (e.target.closest('.ucp-chk, .ucp-mv')) return;
        STATE.selIdx = +r.dataset.idx;
        renderList(); populatePanel();
      };
    });
    list.querySelectorAll('.ucp-chk').forEach(chk => {
      chk.onchange = e => {
        e.stopPropagation();
        const i = +chk.dataset.idx;
        const visCount = STATE.temp.columns.filter(c => c.visible !== false).length;
        if (!chk.checked && visCount <= 1) { chk.checked = true; return; }
        STATE.temp.columns[i].visible = chk.checked;
        applyConfig(STATE.active.table, STATE.temp);
      };
    });
    list.querySelectorAll('.ucp-mv').forEach(btn => {
      btn.onclick = e => {
        e.stopPropagation();
        const i = +btn.dataset.idx, d = +btn.dataset.dir, j = i + d;
        if (j < 0 || j >= STATE.temp.columns.length) return;
        const arr = STATE.temp.columns;
        [arr[i], arr[j]] = [arr[j], arr[i]];
        if (STATE.selIdx === i) STATE.selIdx = j;
        else if (STATE.selIdx === j) STATE.selIdx = i;
        applyConfig(STATE.active.table, STATE.temp);
        renderList(); populatePanel();
      };
    });
  }

  window.openScopedTableCustomizer = async function (target, gridId, title, focusColId) {
    const table = findTable(target);
    if (!table) {
      if (typeof window.showToast === 'function') window.showToast('⚠️ لم يتم العثور على جدول نشط للتخصيص في هذه الشاشة', 'warning');
      return;
    }
    const meta = ensureTableMeta(table, gridId, title);
    const cfg = STATE.configs[meta.gid] || await loadConfig(meta.table, meta.gid, meta.title);
    STATE.active = meta;
    STATE.temp = JSON.parse(JSON.stringify(cfg));
    STATE.selIdx = focusColId ? Math.max(0, STATE.temp.columns.findIndex(c => c.id === focusColId)) : 0;
    const m = ensureModal();
    m.querySelector('#ucp-title').textContent = '⚙️ خصائص أعمدة: ' + meta.title;
    m.querySelector('#ucp-gid-badge').textContent = 'معزول: ' + meta.gid;
    m.style.display = 'flex';
    renderList(); populatePanel();
  };

  window.initScopedTables = function () {
    document.querySelectorAll('table[data-scoped-grid]').forEach(t => {
      const meta = ensureTableMeta(t, t.dataset.scopedGrid, t.dataset.scopedTitle);
      if (meta) loadConfig(meta.table, meta.gid, meta.title);
    });
    // Also restore any previously customized generic table on this page
    const pref = 'erp_scoped_grid_v1_scoped_' + pageSlug() + '_';
    for (let i = 0; i < localStorage.length; i++) {
      const k = localStorage.key(i);
      if (k && k.startsWith(pref)) {
        const gid = k.slice('erp_scoped_grid_v1_'.length);
        const tblId = gid.slice(('scoped_' + pageSlug() + '_').length);
        const t = document.getElementById(tblId);
        if (t && !STATE.configs[gid]) {
          const meta = ensureTableMeta(t, gid, t.dataset.scopedTitle);
          if (meta) loadConfig(meta.table, meta.gid, meta.title);
        }
      }
    }
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => setTimeout(window.initScopedTables, 120));
  else setTimeout(window.initScopedTables, 120);

  // Global governed right-click on any non-excluded data table header across all ERP screens
  document.addEventListener('contextmenu', e => {
    const th = e.target && e.target.closest ? e.target.closest('table thead th') : null;
    if (!th) return;
    const tbl = th.closest('table');
    if (!tbl || EXCLUDED_TABLES.has(tbl.id) || tbl._scCtxBound || tbl.closest('#uni-col-props-modal, #grid-settings-modal, .modal-overlay')) return;
    if (tbl.querySelectorAll('thead tr:first-child th').length < 3) return;
    e.preventDefault(); e.stopPropagation();
    const meta = ensureTableMeta(tbl, tbl.dataset.scopedGrid, tbl.dataset.scopedTitle);
    window.openScopedTableCustomizer(tbl, meta.gid, meta.title, th.dataset.scol);
  });
})();
