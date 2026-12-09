/* Universal Live Inline Column Studio docked directly above table columns
   Powers both:
   1) سجل الأصناف (item-register-report.php -> #irr-table)
   2) أرصدة الأصناف والمخازن (item-balances-report.php -> #usl-table)
*/
(function () {
  const $ = id => document.getElementById(id);
  function authHeaders() {
    const h = { 'Content-Type': 'application/json' };
    try {
      const t = localStorage.getItem('magaies_auth_token') || localStorage.getItem('auth_token') || localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
      if (t) { h['Authorization'] = 'Bearer ' + t; h['X-Auth-Token'] = t; }
    } catch (_) {}
    return h;
  }
  let _prefsPromise = null;
  function fetchServerPrefs() {
    if (!_prefsPromise) {
      _prefsPromise = fetch('api/stock_ledger.php?action=get_prefs', { headers: authHeaders(), cache: 'no-store' })
        .then(r => r.json())
        .then(j => (j && j.prefs && typeof j.prefs === 'object') ? j.prefs : {})
        .catch(() => ({}));
    }
    return _prefsPromise;
  }
  window.persistReportPreset = function (key, val) {
    try { localStorage.setItem(key, val); } catch (_) {}
    return fetch('api/stock_ledger.php?action=save_prefs', {
      method: 'POST', headers: authHeaders(),
      body: JSON.stringify({ [key]: val })
    }).then(r => r.json()).catch(() => ({}));
  };
  window.hydrateReportPreset = function (key, applyFn) {
    fetchServerPrefs().then(prefs => {
      if (prefs && typeof prefs[key] === 'string' && prefs[key]) {
        try { localStorage.setItem(key, prefs[key]); } catch (_) {}
        if (typeof applyFn === 'function') applyFn(prefs[key], false);
      }
    });
  };

  function createStudioEngine(cfg) {
    const DEFAULT_PREFS = {
      order: cfg.defaultOrder.slice(),
      hidden: cfg.defaultHidden.slice(),
      globalFont: 15,
      rowPad: 8,
      thousandsSep: true,
      decimals: 'auto',
      cols: {}
    };

    let P = JSON.parse(JSON.stringify(DEFAULT_PREFS));
    try {
      const saved = JSON.parse(localStorage.getItem(cfg.prefKey) || 'null');
      if (saved && typeof saved === 'object') {
        P = Object.assign({}, DEFAULT_PREFS, saved);
        if (!Array.isArray(P.order) || !P.order.length) P.order = DEFAULT_PREFS.order.slice();
        DEFAULT_PREFS.order.forEach(k => { if (!P.order.includes(k)) P.order.push(k); });
        if (!Array.isArray(P.hidden)) P.hidden = DEFAULT_PREFS.hidden.slice();
        if (!P.cols || typeof P.cols !== 'object') P.cols = {};
      }
    } catch (e) {}

    let activeTarget = '__all';

    function savePrefs() {
      P._savedAt = Date.now();
      try { localStorage.setItem(cfg.prefKey, JSON.stringify(P)); } catch (e) {}
      return fetch('api/stock_ledger.php?action=save_prefs', {
        method: 'POST',
        headers: authHeaders(),
        body: JSON.stringify({ [cfg.prefKey]: P })
      }).then(r => r.json()).catch(() => ({}));
    }

    fetchServerPrefs().then(prefs => {
      const sv = prefs && prefs[cfg.prefKey];
      if (sv && typeof sv === 'object') {
        const locTs = +(P._savedAt || 0);
        const srvTs = +(sv._savedAt || 0);
        if (!locTs || srvTs >= locTs) {
          P = Object.assign({}, DEFAULT_PREFS, sv);
          if (!Array.isArray(P.order) || !P.order.length) P.order = DEFAULT_PREFS.order.slice();
          DEFAULT_PREFS.order.forEach(k => { if (!P.order.includes(k)) P.order.push(k); });
          if (!Array.isArray(P.hidden)) P.hidden = DEFAULT_PREFS.hidden.slice();
          if (!P.cols || typeof P.cols !== 'object') P.cols = {};
          try { localStorage.setItem(cfg.prefKey, JSON.stringify(P)); } catch (_) {}
          applyDynamicCss();
          const fn = window[cfg.rerenderGlobal];
          if (typeof fn === 'function') fn();
          syncControls();
        }
      }
    });

    function applyDynamicCss() {
      let st = $(cfg.styleId);
      if (!st) {
        st = document.createElement('style');
        st.id = cfg.styleId;
        document.head.appendChild(st);
      }
      const tbl = cfg.tableSel;
      const rules = [];
      const gf = +P.globalFont || 15;
      const rp = +P.rowPad || 8;
      rules.push(`${tbl} th, ${tbl} td { padding-top:${rp}px !important; padding-bottom:${rp}px !important; font-size:${gf}px !important; }`);
      rules.push(`${tbl} td.num, ${tbl} td.aud { font-size:${gf + 1}px !important; }`);

      Object.entries(P.cols || {}).forEach(([k, c]) => {
        if (!c) return;
        const sel = `${tbl} th[data-col="${k}"], ${tbl} td[data-col="${k}"], ${tbl} td.num[data-col="${k}"], ${tbl} td.aud[data-col="${k}"], ${tbl} tfoot td[data-col="${k}"]`;
        const decl = [];
        if (+c.width > 30) decl.push(`width:${+c.width}px !important; min-width:${+c.width}px !important; max-width:${+c.width}px !important; overflow:hidden; text-overflow:ellipsis;`);
        if (+c.font >= 10) decl.push(`font-size:${+c.font}px !important;`);
        if (c.weight) decl.push(`font-weight:${c.weight} !important;`);
        if (decl.length) rules.push(`${sel} { ${decl.join(' ')} }`);
        if (+c.font >= 10 || c.weight) rules.push(`${tbl} th[data-col="${k}"] *, ${tbl} td[data-col="${k}"] * { ${+c.font >= 10 ? `font-size:${+c.font}px !important;` : ''} ${c.weight ? `font-weight:${c.weight} !important;` : ''} }`);
        if (c.color) rules.push(`${tbl} tbody td[data-col="${k}"]:not(.irr-aud-on):not(.usl-audit-mark), ${tbl} tbody td[data-col="${k}"]:not(.irr-aud-on):not(.usl-audit-mark) *, ${tbl} tfoot td[data-col="${k}"], ${tbl} tfoot td[data-col="${k}"] * { color:${c.color} !important; -webkit-text-fill-color:${c.color} !important; }`);
        if (c.bg) rules.push(`${tbl} tbody td[data-col="${k}"]:not(.irr-aud-on):not(.usl-audit-mark) { background:${c.bg} !important; }`);
      });

      const box = $(cfg.studioId);
      if (activeTarget && activeTarget !== '__all' && box && !box.classList.contains('irr-hide')) {
        rules.push(`${tbl} th[data-col="${activeTarget}"] { outline: 2.5px solid #fde047 !important; outline-offset: -2px; }`);
      }
      st.textContent = rules.join('\n');
    }

    function colCfg(k) {
      if (!P.cols[k]) P.cols[k] = { width: 0, font: 0, weight: '', color: '', bg: '' };
      return P.cols[k];
    }

    const api = {
      getOrderedCols(baseCols) {
        const map = {};
        baseCols.forEach(([k, lbl]) => { map[k] = lbl; });
        const out = [];
        P.order.forEach(k => { if (map[k]) out.push([k, map[k]]); });
        baseCols.forEach(([k, lbl]) => { if (!P.order.includes(k)) out.push([k, lbl]); });
        return out;
      },
      isVisible(k) {
        return !P.hidden.includes(k);
      },
      applyCss: applyDynamicCss,
      formatNum(val, defDec = 2) {
        const n = +val || 0;
        const useGrp = P.thousandsSep !== false;
        const decMode = (P.decimals !== undefined && P.decimals !== '') ? String(P.decimals) : 'auto';
        if (decMode !== 'auto' && !isNaN(+decMode)) {
          const fd = Math.max(0, Math.min(4, +decMode));
          return n.toLocaleString('en-US', { useGrouping: useGrp, minimumFractionDigits: fd, maximumFractionDigits: fd });
        }
        return n.toLocaleString('en-US', { useGrouping: useGrp, maximumFractionDigits: defDec });
      },
      selectColumnFromHeader(k) {
        const box = $(cfg.studioId);
        if (!box) return;
        activeTarget = k;
        box.classList.remove('irr-hide');
        syncControls();
        applyDynamicCss();
      }
    };

    function baseColsList() {
      return window[cfg.baseColsGlobal] || cfg.defaultCols || [];
    }

    function syncControls() {
      const sel = $('ics-target');
      const cols = baseColsList();
      if (!sel || !cols.length) return;
      const ordered = api.getOrderedCols(cols);
      sel.innerHTML = `<option value="__all">🌐 كل الأعمدة معاً</option>` +
        ordered.map(([k, lbl]) => `<option value="${k}"${k === activeTarget ? ' selected' : ''}>📌 ${lbl}</option>`).join('');
      sel.value = activeTarget;

      const isAll = activeTarget === '__all';
      const c = isAll ? null : colCfg(activeTarget);
      const curFont = isAll ? (+P.globalFont || 15) : (+c.font || +P.globalFont || 15);
      const curW = isAll ? 0 : (+c.width || 0);

      $('ics-font-val').textContent = curFont + 'px';
      $('ics-width-rng').disabled = isAll;
      $('ics-width-rng').value = curW > 0 ? curW : 115;
      $('ics-width-val').textContent = isAll ? 'اختر عموداً' : (curW > 0 ? curW + 'px' : 'تلقائي');
      $('ics-row-pad').value = String(+P.rowPad || 8);
      $('ics-weight').value = isAll ? '' : (c.weight || '');
      if ($('ics-thousands')) $('ics-thousands').value = P.thousandsSep === false ? '0' : '1';
      if ($('ics-decimals')) $('ics-decimals').value = String(P.decimals || 'auto');
      $('ics-color').value = (!isAll && c.color) ? c.color : '#0f172a';
      $('ics-color-hex').value = (!isAll && c.color) ? c.color : '';
      $('ics-bg').value = (!isAll && c.bg) ? c.bg : '#ffffff';
      $('ics-move-r').disabled = isAll;
      $('ics-move-l').disabled = isAll;

      $('ics-pills').innerHTML = ordered.map(([k, lbl]) => {
        const vis = !P.hidden.includes(k);
        const act = k === activeTarget;
        return `<button type="button" class="ics-pill${vis ? ' on' : ''}${act ? ' sel' : ''}" data-pcol="${k}" title="اضغط لتحديد العمود للتنسيق، أو اضغط ✓ لإظهاره/إخفائه">
          <span class="ics-chk" data-tcol="${k}">${vis ? '✓' : '✕'}</span>
          <span>${lbl}</span>
        </button>`;
      }).join('');
    }

    function triggerRender() {
      applyDynamicCss();
      const fn = window[cfg.rerenderGlobal];
      if (typeof fn === 'function') fn();
      syncControls();
      savePrefs();
    }

    document.addEventListener('DOMContentLoaded', () => {
      const box = $(cfg.studioId);
      if (!box) return;
      applyDynamicCss();

      $(cfg.btnId)?.addEventListener('click', () => {
        box.classList.toggle('irr-hide');
        syncControls();
        applyDynamicCss();
      });
      $('ics-close')?.addEventListener('click', () => {
        box.classList.add('irr-hide');
        applyDynamicCss();
      });

      const tblEl = document.querySelector(cfg.tableSel);
      tblEl?.addEventListener('click', e => {
        const th = e.target.closest('th[data-col]');
        if (th) api.selectColumnFromHeader(th.getAttribute('data-col'));
      });

      $('ics-target')?.addEventListener('change', e => {
        activeTarget = e.target.value;
        syncControls();
        applyDynamicCss();
      });

      $('ics-font-dec')?.addEventListener('click', () => {
        if (activeTarget === '__all') P.globalFont = Math.max(11, (+P.globalFont || 15) - 1);
        else { const c = colCfg(activeTarget); c.font = Math.max(10, (+c.font || +P.globalFont || 15) - 1); }
        applyDynamicCss(); syncControls(); savePrefs();
      });
      $('ics-font-inc')?.addEventListener('click', () => {
        if (activeTarget === '__all') P.globalFont = Math.min(26, (+P.globalFont || 15) + 1);
        else { const c = colCfg(activeTarget); c.font = Math.min(28, (+c.font || +P.globalFont || 15) + 1); }
        applyDynamicCss(); syncControls(); savePrefs();
      });

      $('ics-w-dec')?.addEventListener('click', () => {
        if (activeTarget === '__all') {
          P.order.forEach(k => { const c = colCfg(k); c.width = Math.max(45, (+c.width || 115) - 12); });
        } else {
          const c = colCfg(activeTarget); c.width = Math.max(45, (+c.width || 115) - 15);
        }
        applyDynamicCss(); syncControls(); savePrefs();
      });
      $('ics-w-inc')?.addEventListener('click', () => {
        if (activeTarget === '__all') {
          P.order.forEach(k => { const c = colCfg(k); c.width = Math.min(450, (+c.width || 115) + 12); });
        } else {
          const c = colCfg(activeTarget); c.width = Math.min(450, (+c.width || 115) + 15);
        }
        applyDynamicCss(); syncControls(); savePrefs();
      });
      $('ics-width-rng')?.addEventListener('input', e => {
        if (activeTarget === '__all') return;
        colCfg(activeTarget).width = +e.target.value;
        $('ics-width-val').textContent = e.target.value + 'px';
        applyDynamicCss(); savePrefs();
      });
      $('ics-w-auto')?.addEventListener('click', () => {
        if (activeTarget === '__all') Object.values(P.cols).forEach(c => { if (c) c.width = 0; });
        else colCfg(activeTarget).width = 0;
        applyDynamicCss(); syncControls(); savePrefs();
      });

      $('ics-row-pad')?.addEventListener('change', e => {
        P.rowPad = +e.target.value || 8;
        applyDynamicCss(); savePrefs();
      });
      $('ics-weight')?.addEventListener('change', e => {
        if (activeTarget === '__all') P.order.forEach(k => { colCfg(k).weight = e.target.value; });
        else colCfg(activeTarget).weight = e.target.value;
        applyDynamicCss(); savePrefs();
      });

      function moveActive(delta) {
        if (activeTarget === '__all') return;
        const idx = P.order.indexOf(activeTarget);
        const nIdx = idx + delta;
        if (idx < 0 || nIdx < 0 || nIdx >= P.order.length) return;
        const tmp = P.order[idx]; P.order[idx] = P.order[nIdx]; P.order[nIdx] = tmp;
        triggerRender();
      }
      $('ics-move-r')?.addEventListener('click', () => moveActive(-1));
      $('ics-move-l')?.addEventListener('click', () => moveActive(1));

      function setColColor(hex) {
        if (!hex) return;
        if (activeTarget === '__all') P.order.forEach(k => { colCfg(k).color = hex; });
        else colCfg(activeTarget).color = hex;
        $('ics-color-hex').value = hex;
        if (/^#[0-9a-fA-F]{6}$/.test(hex)) $('ics-color').value = hex;
        applyDynamicCss(); savePrefs();
      }
      $('ics-color')?.addEventListener('input', e => setColColor(e.target.value));
      $('ics-color-hex')?.addEventListener('input', e => { const v = e.target.value.trim(); if (/^#[0-9a-fA-F]{6}$/.test(v)) setColColor(v); });
      $('ics-color-hex')?.addEventListener('change', e => setColColor(e.target.value.trim()));
      box.querySelectorAll('[data-ics-sw]').forEach(sw => sw.addEventListener('click', () => setColColor(sw.getAttribute('data-ics-sw'))));
      $('ics-thousands')?.addEventListener('change', e => { P.thousandsSep = e.target.value !== '0'; triggerRender(); });
      $('ics-decimals')?.addEventListener('change', e => { P.decimals = e.target.value; triggerRender(); });
      $('ics-bg')?.addEventListener('input', e => {
        if (activeTarget === '__all') P.order.forEach(k => { colCfg(k).bg = e.target.value; });
        else colCfg(activeTarget).bg = e.target.value;
        applyDynamicCss(); savePrefs();
      });
      $('ics-clr-reset')?.addEventListener('click', () => {
        if (activeTarget === '__all') Object.values(P.cols).forEach(c => { if (c) { c.color = ''; c.bg = ''; } });
        else { const c = colCfg(activeTarget); c.color = ''; c.bg = ''; }
        $('ics-color-hex').value = '';
        applyDynamicCss(); savePrefs();
      });

      $('ics-pills')?.addEventListener('click', e => {
        const chk = e.target.closest('[data-tcol]');
        if (chk) {
          e.stopPropagation();
          const k = chk.getAttribute('data-tcol');
          if (P.hidden.includes(k)) P.hidden = P.hidden.filter(x => x !== k);
          else if (P.order.length - P.hidden.length > 2) P.hidden.push(k);
          triggerRender();
          return;
        }
        const pill = e.target.closest('[data-pcol]');
        if (pill) {
          activeTarget = pill.getAttribute('data-pcol');
          syncControls();
          applyDynamicCss();
        }
      });

      $('ics-save-all')?.addEventListener('click', async () => {
        const b = $('ics-save-all');
        const orig = b ? b.textContent : '';
        if (b) { b.disabled = true; b.textContent = '⏳ حفظ...'; }
        await savePrefs();
        if (b) {
          b.disabled = false;
          b.textContent = '✅ تم الحفظ';
          setTimeout(() => { b.textContent = orig || '💾 حفظ'; }, 1800);
        }
      });

      $('ics-head-acts');
      const rstBtn = $('ics-reset-all');
      if (rstBtn && !box.querySelector('#ics-show-all')) {
        const showAllBtn = document.createElement('button');
        showAllBtn.type = 'button'; showAllBtn.id = 'ics-show-all'; showAllBtn.className = 'ics-mini';
        showAllBtn.style.cssText = 'background:#0284c7;border-color:#7dd3fc;height:23px;padding:0 9px';
        showAllBtn.textContent = '👁️ إظهار كل الأعمدة';
        showAllBtn.addEventListener('click', () => { P.hidden = []; triggerRender(); });
        rstBtn.parentNode.insertBefore(showAllBtn, rstBtn);
      }
      $('ics-reset-all')?.addEventListener('click', () => {
        P = JSON.parse(JSON.stringify(DEFAULT_PREFS));
        activeTarget = '__all';
        triggerRender();
      });
    });

    return api;
  }

  if (location.pathname.includes('item-balances-report.php')) {
    window.IBR_STUDIO = createStudioEngine({
      prefKey: 'ibr_col_studio_v3',
      styleId: 'ibr-col-dyn-css',
      tableSel: '#usl-table',
      studioId: 'ibr-col-studio',
      btnId: 'ibr-btn-cols',
      baseColsGlobal: 'IBR_BASE_COLS',
      rerenderGlobal: 'IBR_RERENDER',
      defaultOrder: ['item', 'cat', 'wh', 'unit', 'in', 'out', 'actual', 'pend', 'res', 'avail', 'ucost', 'cval', 'mval', 'margin', 'last'],
      defaultHidden: []
    });
  } else {
    window.IRR_STUDIO = createStudioEngine({
      prefKey: 'irr_col_studio_v2',
      styleId: 'irr-col-dyn-css',
      tableSel: '#irr-table',
      studioId: 'irr-col-studio',
      btnId: 'irr-btn-cols',
      baseColsGlobal: 'IRR_BASE_COLS',
      rerenderGlobal: 'IRR_RERENDER',
      defaultOrder: ['seq', 'date', 'item', 'wh', 'type', 'inv', 'perm', 'unit', 'in', 'out', 'bal', 'val', 'party', 'notes'],
      defaultHidden: []
    });
  }
})();
