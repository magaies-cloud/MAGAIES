/* سجل الحركة الموحد للمخزون — World-Class Refined Command UI */
(function () {
  const API = 'api/stock_ledger.php';
  const $ = id => document.getElementById(id);
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  const num = (v, d = 2) => window.IBR_STUDIO && typeof window.IBR_STUDIO.formatNum === 'function' ? window.IBR_STUDIO.formatNum(v, d) : (+v || 0).toLocaleString('en-US', { maximumFractionDigits: d });
  const cls = v => (+v > 0.0001 ? 'pos' : (+v < -0.0001 ? 'neg' : 'mut'));
  const typeName = {
    opening: 'رصيد افتتاحي',
    purchase: 'شراء مباشر', grn: 'إذن استلام', pur_return: 'مرتجع مشتريات', adjustment: 'تسوية جردية',
    sale: 'بيع مباشر', gdn: 'إذن تسليم', sale_return: 'مرتجع مبيعات',
    pending_in: 'قيد الاستلام', reserved: 'محجوز للعميل',
    transfer_in: 'تحويل وارد', transfer_out: 'تحويل صادر'
  };
  function uslDocUrl(mvType, invNo, permNo, itemName) {
    const rawInv = String(invNo || '').trim(), rawPerm = String(permNo || '').trim();
    const hasInv = rawInv && rawInv !== '—', hasPerm = rawPerm && rawPerm !== '—';
    if (mvType === 'opening') return itemName ? `items.php?search=${encodeURIComponent(String(itemName).trim())}` : 'items.php';
    if (!hasInv && !hasPerm) return '';
    const encInv = encodeURIComponent(hasInv ? rawInv : rawPerm), encPerm = encodeURIComponent(hasPerm ? rawPerm : rawInv);
    const up = (hasInv ? rawInv : rawPerm).toUpperCase();
    if (mvType === 'grn') return `smart-logistics.php?mode=purchases&inv=${encInv}&doc=${encPerm}`;
    if (mvType === 'purchase' || mvType === 'pending_in') return `purchase.php?inv=${encInv}`;
    if (mvType === 'pur_return') return `purchase-return.php?search=${encInv}`;
    if (mvType === 'gdn') return `smart-logistics.php?mode=sales&inv=${encInv}&doc=${encPerm}`;
    if (mvType === 'sale' || mvType === 'reserved') return `direct-sales.php?inv=${encInv}`;
    if (mvType === 'sale_return') return `sales-return.php?search=${encInv}`;
    if (mvType === 'transfer_in' || mvType === 'transfer_out') return `warehouse-transfer.php?search=${encInv}`;
    if (mvType === 'adjustment') return `stock-adjustment.php?search=${encInv}`;
    if (up.startsWith('GRN') || up.startsWith('Z')) return `smart-logistics.php?mode=purchases&inv=${encInv}&doc=${encPerm}`;
    if (up.startsWith('P')) return `purchase.php?inv=${encInv}`;
    if (up.startsWith('DLV') || up.startsWith('GDN')) return `smart-logistics.php?mode=sales&inv=${encInv}&doc=${encPerm}`;
    if (up.startsWith('S') || up.startsWith('INV')) return `direct-sales.php?inv=${encInv}`;
    return '';
  }

  let WH = {}, ITEMS = [], ITEM_MAP = {}, CATS = [], USD_RATE = window.SYSTEM_USD_RATE || 12000;
  let CURRENCY = 'SDG', REPORT = 'bal';
  let ROW_UNITS = {};
  let LAST_BAL = [], LAST_ANA = null, LAST_REC = [], LAST_DRILL = null;
  let CTX_TARGET = null, SPEAKING = false;

  // Persistent Per-Tab Table Column Visibility Control (separate defaults for الأرصدة vs القيم)
  const BAL_COLS = [
    ['item', 'الصنف'], ['cat', 'الفئة'], ['wh', 'المخزن'], ['unit', 'وحدة العرض'],
    ['in', 'وارد'], ['out', 'صادر'], ['actual', 'الرصيد الفعلي'], ['pend', 'قيد الاستلام'],
    ['res', 'محجوز'], ['avail', 'المتاح'], ['ucost', 'تكلفة الوحدة'],
    ['cval', 'قيمة التكلفة'], ['mval', 'القيمة السوقية'], ['margin', 'الهامش %'], ['last', 'آخر عملية']
  ];
  window.IBR_BASE_COLS = BAL_COLS;
  const DEF_HIDDEN = {
    bal: ['ucost', 'cval', 'mval', 'margin'],
    values: ['cat', 'in', 'out', 'pend', 'res', 'avail', 'last']
  };
  let HIDDEN_BY_TAB = { bal: new Set(DEF_HIDDEN.bal), values: new Set(DEF_HIDDEN.values) };
  try {
    const saved = JSON.parse(localStorage.getItem('usl_hidden_cols_v2') || 'null');
    if (saved && saved.bal) HIDDEN_BY_TAB.bal = new Set(saved.bal);
    if (saved && saved.values) HIDDEN_BY_TAB.values = new Set(saved.values);
  } catch (e) {}
  const activeColTab = () => (REPORT === 'values' ? 'values' : 'bal');
  const colShow = (k, tabKey) => !HIDDEN_BY_TAB[tabKey || activeColTab()].has(k);
  const saveHiddenCols = (syncServer = false) => {
    const payload = { bal: Array.from(HIDDEN_BY_TAB.bal), values: Array.from(HIDDEN_BY_TAB.values) };
    try { localStorage.setItem('usl_hidden_cols_v2', JSON.stringify(payload)); } catch (e) {}
    if (syncServer) {
      fetch(API + '?action=save_prefs', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ hidden_by_tab: payload, templates: getTemplates() })
      }).catch(() => {});
    }
  };

  const whName = id => (id === 'UNKNOWN' ? 'مخزن غير محدد' : (WH[id] || id || '—'));
  const money = sdg => {
    const v = (+sdg || 0) / (CURRENCY === 'USD' ? (USD_RATE || 12000) : 1);
    return num(v, CURRENCY === 'USD' ? 2 : 0) + (CURRENCY === 'USD' ? ' $' : ' ج.س');
  };
  const moneyShort = sdg => {
    const v = (+sdg || 0) / (CURRENCY === 'USD' ? (USD_RATE || 12000) : 1);
    const a = Math.abs(v);
    if (a >= 1e9) return num(v / 1e9, 2) + 'B' + (CURRENCY === 'USD' ? ' $' : ' ج.س');
    if (a >= 1e6) return num(v / 1e6, 2) + 'M' + (CURRENCY === 'USD' ? ' $' : ' ج.س');
    return num(v, CURRENCY === 'USD' ? 2 : 0) + (CURRENCY === 'USD' ? ' $' : ' ج.س');
  };

  async function api(action, extra) {
    const qs = new URLSearchParams(Object.assign({ action }, extra || {}));
    const r = await fetch(API + '?' + qs.toString(), { cache: 'no-store' });
    const j = await r.json();
    if (!j.success) throw new Error(j.error || 'API error');
    if (j.usd_rate > 1) USD_RATE = +j.usd_rate;
    if (j.warehouses) WH = j.warehouses;
    return j;
  }

  function normUnitKey(s) {
    return String(s || '').trim().toLowerCase().replace(/[\u064b-\u065f\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/^الطن/, 'طن');
  }

  function unitInfo(itemId, rowKey) {
    const it = ITEM_MAP[String(itemId)];
    const baseName = (it && it.baseUnit) || '';
    const rowChoice = rowKey && ROW_UNITS[rowKey];
    const glob = $('usl-unit').value;
    const chosen = rowChoice || (glob !== '__base' ? glob : '__base');
    if (!it || chosen === '__base' || normUnitKey(chosen) === normUnitKey(baseName)) return { name: baseName || 'وحدة', factor: 1, exact: true };
    const ck = normUnitKey(chosen);
    const u = (it.units || []).find(x => x.name === chosen || normUnitKey(x.name) === ck);
    if (!u || !(u.factor > 0)) return { name: baseName || 'وحدة', factor: 1, exact: false };
    return { name: u.name, factor: +u.factor, exact: true };
  }

  function allUnitsHint(itemId, baseQty, activeUnitName) {
    const bq = +baseQty || 0;
    const it = ITEM_MAP[String(itemId)];
    if (!it || !it.units || it.units.length < 2 || Math.abs(bq) < 1e-6) return '';
    const actK = normUnitKey(activeUnitName);
    const parts = it.units.filter(u => u.factor > 0 && normUnitKey(u.name) !== actK).map(u => `${num(bq / u.factor, 2)} ${esc(u.name)}`);
    return parts.length ? `<div style="font-size:10px;opacity:.78;font-weight:700;line-height:1.25;margin-top:2px">${parts.join(' • ')}</div>` : '';
  }

  function convQty(itemId, baseQty, rowKey) {
    const ui = unitInfo(itemId, rowKey);
    return { val: (+baseQty || 0) / ui.factor, unit: ui.name, factor: ui.factor, exact: ui.exact };
  }

  function unitSelectHtml(itemId, rowKey) {
    const it = ITEM_MAP[String(itemId)];
    const units = (it && it.units && it.units.length) ? it.units : [{ name: (it && it.baseUnit) || 'وحدة', factor: 1 }];
    const cur = unitInfo(itemId, rowKey).name;
    return `<select class="usl-row-unit" data-rk="${esc(rowKey)}" data-item="${esc(itemId)}" title="اختر وحدة العرض لهذا الصنف">${units.map(u => `<option value="${esc(u.name)}"${u.name === cur ? ' selected' : ''}>${esc(u.name)}${u.factor > 1 ? ' (×' + num(u.factor, 2) + ')' : ''}</option>`).join('')}</select>`;
  }

  function filters() {
    return {
      cat: $('usl-cat').value, item: $('usl-item').value, wh: $('usl-wh').value,
      from: $('usl-from').value, to: $('usl-to').value, q: $('usl-search').value.trim().toLowerCase()
    };
  }

  function fillFilterLists(d) {
    if (!ITEMS.length && d.items) {
      ITEMS = d.items;
      ITEM_MAP = {}; ITEMS.forEach(i => ITEM_MAP[String(i.id)] = i);
      CATS = d.categories || [];
      $('usl-cat').innerHTML = '<option value="">📂 كل الفئات والتصنيفات (' + CATS.length + ')</option>' + CATS.map(c => `<option value="${esc(c)}">${esc(c)}</option>`).join('');
      $('usl-item').innerHTML = '<option value="">📦 كل الأصناف (' + ITEMS.length + ')</option>' + ITEMS.map(i => `<option value="${esc(i.id)}">${esc(i.name)} — [${esc(i.category)}]</option>`).join('');
      const unames = new Set(); ITEMS.forEach(i => (i.units || []).forEach(u => unames.add(u.name)));
      $('usl-unit').innerHTML = '<option value="__base">⚖️ الوحدة الأساسية (أو مخصصة لكل صف)</option>' + Array.from(unames).sort().map(n => `<option value="${esc(n)}">توحيد الكل بـ: ${esc(n)}</option>`).join('');
    }
    if ($('usl-wh').options.length <= 1) {
      $('usl-wh').innerHTML = '<option value="">🏭 كل المخازن</option>' + Object.entries(WH).map(([id, n]) => `<option value="${esc(id)}">${esc(n)}</option>`).join('') + '<option value="UNKNOWN">مخزن غير محدد</option>';
    }
  }

  function renderKpis(t, rowsCount) {
    const k = [
      ['💰 قيمة المخزون (تكلفة)', moneyShort(t.cost_value), `دقيق: ${money(t.cost_value)}`, '#0284c7', 'var(--kp-sky)', () => switchRep('val')],
      ['🏷️ القيمة السوقية (بيع)', moneyShort(t.market_value), `ربح متوقع: ${moneyShort(t.expected_profit)} (${t.margin_pct}%)`, '#10b981', 'var(--kp-em)', () => switchRep('profit')],
      ['📦 الرصيد الفعلي', num(t.actual_base, 2), `${rowsCount} سطر صنف/مخزن`, '#6366f1', 'var(--kp-ind)', () => openDrill('actual')],
      ['🚚 قيد الاستلام', num(t.pending_in_base, 2), 'فواتير المشتريات المفتوحة', '#f59e0b', 'var(--kp-amb)', () => openDrill('pending_in')],
      ['🔒 محجوز قيد التسليم', num(t.reserved_base, 2), 'التزامات فواتير العملاء', '#f97316', 'var(--kp-org)', () => openDrill('reserved')],
      ['✅ المتاح للبيع الفوري', num(t.available_base, 2), 'الفعلي − المحجوز', '#06b6d4', 'var(--kp-cyn)', () => openDrill('available')],
      ['🛡️ تنبيهات ومخاطر', `${t.risks_count} تنبيه`, `${t.high_risks} حرج يحتاج تدخلاً`, '#f43f5e', 'var(--kp-ros)', () => switchRep('risks')]
    ];
    $('usl-kpis').innerHTML = k.map((x, idx) => `<div class="usl-kpi" style="--kc:${x[3]};--kbg:${x[4]}" data-kidx="${idx}"><span class="kl">${x[0]}</span><span class="kv">${x[1]}</span><span class="ks">${x[2]}</span></div>`).join('');
    $('usl-kpis').querySelectorAll('.usl-kpi').forEach(el => el.addEventListener('click', () => k[+el.dataset.kidx][5]()));
  }

  // ---------- Classic Main Table (respects Column Visibility Customizer) ----------
  function renderBalancesTable() {
    const f = filters();
    let rows = LAST_BAL.filter(r => r.warehouse_id !== 'PENDING_RECEIPT' || +r.pending_in);
    if (f.q) rows = rows.filter(r => `${r.item_name} ${r.category} ${whName(r.warehouse_id)}`.toLowerCase().includes(f.q));
    if (!rows.length) { $('usl-table').innerHTML = '<tr><td class="mut" style="padding:26px">لا توجد بيانات مطابقة للفلاتر الحالية</td></tr>'; return; }
    const ordBase = window.IBR_STUDIO ? window.IBR_STUDIO.getOrderedCols(BAL_COLS) : BAL_COLS;
    const vis = ordBase.filter(([k]) => window.IBR_STUDIO ? window.IBR_STUDIO.isVisible(k) : colShow(k));
    $('usl-table').innerHTML =
      `<thead><tr>${vis.map(([k, lbl]) => `<th data-col="${esc(k)}" title="اضغط لتحديد العمود وتعديل حجم الخط والعرض واللون">${esc(lbl)}</th>`).join('')}</tr></thead><tbody>` +
      rows.map(r => {
        const rk = `${r.item_id}|${r.warehouse_id}`;
        const ui = unitInfo(r.item_id, rk);
        const qv = v => `<span title="${num(v, 2)} ${esc(r.base_unit)}">${num((+v || 0) / ui.factor, 2)}</span>`;
        const unitCostDisp = (+r.avg_cost_base || 0) * ui.factor;
        const da = `data-item="${esc(r.item_id)}" data-wh="${esc(r.warehouse_id)}" data-rk="${esc(rk)}"`;
        const cells = {
          item: `<td data-col="item" class="t rc" ${da} data-mode="all"><b>${esc(r.item_name)}</b></td>`,
          cat: `<td data-col="cat"><span class="usl-cat-pill">${esc(r.category)}</span></td>`,
          wh: `<td data-col="wh" class="rc" ${da} data-mode="warehouse">${esc(whName(r.warehouse_id))}</td>`,
          unit: `<td data-col="unit">${unitSelectHtml(r.item_id, rk)}</td>`,
          in: `<td data-col="in" class="pos rc aud" ${da} data-mode="in">${qv(r.total_in)}</td>`,
          out: `<td data-col="out" class="neg rc aud" ${da} data-mode="out">${qv(r.total_out)}</td>`,
          actual: `<td data-col="actual" class="${cls(r.actual)} rc aud" ${da} data-mode="actual"><b>${qv(r.actual)}</b>${allUnitsHint(r.item_id, r.actual, ui.name)}</td>`,
          pend: `<td data-col="pend" class="warn rc aud" ${da} data-mode="pending_in">${qv(r.pending_in)}${allUnitsHint(r.item_id, r.pending_in, ui.name)}</td>`,
          res: `<td data-col="res" class="warn rc aud" ${da} data-mode="reserved">${qv(r.reserved)}</td>`,
          avail: `<td data-col="avail" class="${cls(r.available)} rc aud" ${da} data-mode="available"><b>${qv(r.available)}</b>${allUnitsHint(r.item_id, r.available, ui.name)}</td>`,
          ucost: `<td data-col="ucost" class="mut aud">${money(unitCostDisp)}</td>`,
          cval: `<td data-col="cval" class="${cls(r.cost_value)} rc aud" ${da} data-mode="actual"><b>${money(r.cost_value)}</b></td>`,
          mval: `<td data-col="mval" class="inf aud">${money(r.market_value)}</td>`,
          margin: `<td data-col="margin" class="aud ${r.margin_pct > 0 ? 'pos' : (r.margin_pct < 0 ? 'neg' : 'mut')}">${r.margin_pct ? r.margin_pct + '%' : '—'}</td>`,
          last: `<td data-col="last" class="mut">${esc(r.last_move || '')}</td>`
        };
        return `<tr ${da}>${vis.map(([k]) => cells[k]).join('')}</tr>`;
      }).join('') + '</tbody>';
  }
  window.IBR_RERENDER = renderBalancesTable;

  // ---------- Full-Width Vertical Stacked Cards (Zero Inner Vertical Scroll) ----------
  function renderValuationBreakdown() {
    const a = LAST_ANA; if (!a) return;
    const f = filters();
    const matchQ = s => !f.q || String(s).toLowerCase().includes(f.q);
    const whs = a.by_warehouse.filter(w => matchQ(w.warehouse_name));
    const cats = a.by_category.filter(c => matchQ(c.category));
    const its = a.by_item.filter(i => matchQ(i.item_name + ' ' + i.category));
    const dead = its.filter(i => i.status_label === 'راكد (بلا مبيعات)' || i.status_label === 'بطيء الحركة');

    $('usl-table-box').classList.add('usl-hidden');
    const host = $('usl-visual-stage');
    host.classList.remove('usl-hidden');
    host.innerHTML = `<div class="usl-stack">
      <div class="usl-panel">
        <h3><span>🏭 قيمة المخزون حسب المخزن (كل مخزن كامل — من أقصى اليمين إلى أقصى اليسار)</span><span class="inf">${whs.length} مخزن • الإجمالي: ${money(a.totals.cost_value)}</span></h3>
        <div class="usl-box" style="margin-bottom:0"><table class="usl"><thead><tr><th>المخزن</th><th>عدد الأصناف</th><th>الرصيد الفعلي</th><th>قيد الاستلام</th><th>المحجوز</th><th>المتاح</th><th>قيمة التكلفة</th><th>القيمة السوقية</th><th>الربح المتوقع</th><th>أرصدة سالبة</th></tr></thead><tbody>
        ${whs.map(w => `<tr class="rc" data-item="" data-wh="${esc(w.warehouse_id)}" data-mode="warehouse"><td class="t rc" data-item="" data-wh="${esc(w.warehouse_id)}" data-mode="warehouse"><b>${esc(w.warehouse_name)}</b></td><td>${w.items_count}</td><td class="${cls(w.actual_base)}">${num(w.actual_base)}</td><td class="warn">${num(w.pending_base)}</td><td class="warn">${num(w.reserved_base)}</td><td class="${cls(w.available_base)}">${num(w.available_base)}</td><td class="${cls(w.cost_value)}"><b>${money(w.cost_value)}</b></td><td class="inf">${money(w.market_value)}</td><td class="${cls(w.expected_profit)}">${money(w.expected_profit)}</td><td class="${w.negative_count ? 'neg' : 'pos'}">${w.negative_count}</td></tr>`).join('')}
        </tbody></table></div>
      </div>

      <div class="usl-panel">
        <h3><span>📂 قيمة المخزون حسب الفئة والتصنيف (حديد وسيخ، مواد بناء، كمر، سباكة...)</span><span class="mut">${cats.length} فئات</span></h3>
        <div class="usl-box" style="margin-bottom:0"><table class="usl"><thead><tr><th>الفئة / التصنيف</th><th>عدد الأصناف</th><th>الرصيد الفعلي</th><th>قيد الاستلام</th><th>المحجوز</th><th>المتاح</th><th>قيمة التكلفة</th><th>القيمة السوقية</th><th>الربح المتوقع</th></tr></thead><tbody>
        ${cats.map(c => `<tr><td class="t"><span class="usl-cat-pill">${esc(c.category)}</span></td><td>${c.items_count}</td><td class="${cls(c.actual_base)}">${num(c.actual_base)}</td><td class="warn">${num(c.pending_base)}</td><td class="warn">${num(c.reserved_base)}</td><td class="${cls(c.available_base)}">${num(c.available_base)}</td><td class="${cls(c.cost_value)}"><b>${money(c.cost_value)}</b></td><td class="inf">${money(c.market_value)}</td><td class="${cls(c.expected_profit)}">${money(c.expected_profit)}</td></tr>`).join('')}
        </tbody></table></div>
      </div>

      <div class="usl-panel">
        <h3><span>🌐 قيمة وكمية كل صنف في جميع المخازن (مع اختيار وحدة العرض لكل صنف)</span><span class="mut">${its.length} صنف</span></h3>
        <div class="usl-box" style="margin-bottom:0"><table class="usl"><thead><tr><th>الصنف</th><th>الفئة</th><th>المخازن</th><th>وحدة العرض</th><th>إجمالي الفعلي</th><th>قيد الاستلام</th><th>المحجوز</th><th>المتاح</th><th>إجمالي التكلفة</th><th>القيمة السوقية</th><th>الربح المتوقع</th></tr></thead><tbody>
        ${its.map(i => {
          const rk = `ALL|${i.item_id}`; const ui = unitInfo(i.item_id, rk); const da = `data-item="${esc(i.item_id)}" data-wh="" data-rk="${esc(rk)}"`;
          return `<tr><td class="t rc" ${da} data-mode="all"><b>${esc(i.item_name)}</b></td><td><span class="usl-cat-pill">${esc(i.category)}</span></td><td>${i.warehouses_count}</td><td>${unitSelectHtml(i.item_id, rk)}</td><td class="${cls(i.actual)} rc" ${da} data-mode="actual"><b>${num(i.actual / ui.factor)}</b></td><td class="warn rc" ${da} data-mode="pending_in">${num(i.pending_in / ui.factor)}</td><td class="warn rc" ${da} data-mode="reserved">${num(i.reserved / ui.factor)}</td><td class="${cls(i.available)} rc" ${da} data-mode="available">${num(i.available / ui.factor)}</td><td class="${cls(i.cost_value)}"><b>${money(i.cost_value)}</b></td><td class="inf">${money(i.market_value)}</td><td class="${cls(i.expected_profit)}">${money(i.expected_profit)}</td></tr>`;
        }).join('')}
        </tbody></table></div>
      </div>

      <div class="usl-panel">
        <h3><span>🧊 قيمة وكميات الأصناف الراكدة وبطيئة الحركة</span><span class="warn">${dead.length} صنف راكد/بطيء</span></h3>
        <div class="usl-box" style="margin-bottom:0"><table class="usl"><thead><tr><th>الصنف</th><th>الفئة</th><th>الحالة</th><th>وحدة العرض</th><th>الكمية الراكدة</th><th>القيمة المجمدة (تكلفة)</th><th>القيمة السوقية</th><th>أيام بدون حركة</th><th>آخر حركة</th></tr></thead><tbody>
        ${dead.length ? dead.map(i => {
          const rk = `DED|${i.item_id}`; const ui = unitInfo(i.item_id, rk); const da = `data-item="${esc(i.item_id)}" data-wh=""`;
          return `<tr><td class="t rc" ${da} data-mode="all"><b>${esc(i.item_name)}</b></td><td><span class="usl-cat-pill">${esc(i.category)}</span></td><td class="warn"><b>${esc(i.status_label)}</b></td><td>${unitSelectHtml(i.item_id, rk)}</td><td>${num(i.actual / ui.factor)}</td><td class="neg"><b>${money(i.cost_value)}</b></td><td class="inf">${money(i.market_value)}</td><td class="warn">${i.days_since_move != null ? i.days_since_move + ' يوم' : '—'}</td><td class="mut">${esc(i.last_move || '—')}</td></tr>`;
        }).join('') : '<tr><td colspan="9" class="pos" style="padding:14px">✅ لا توجد أصناف راكدة حالياً</td></tr>'}
        </tbody></table></div>
      </div>
    </div>`;
  }

  function renderProfitTable() {
    const a = LAST_ANA; if (!a) return;
    const q = filters().q;
    const rows = a.by_item.filter(i => !q || `${i.item_name} ${i.category}`.toLowerCase().includes(q));
    $('usl-table').innerHTML = `<thead><tr><th>الصنف</th><th>الفئة</th><th>وحدة العرض</th><th>الرصيد الفعلي</th><th>متوسط التكلفة / وحدة</th><th>سعر البيع / وحدة</th><th>ربح الوحدة</th><th>الهامش %</th><th>قيمة التكلفة</th><th>القيمة السوقية</th><th>الربح المتوقع</th></tr></thead><tbody>` +
      rows.map(i => {
        const rk = `PRF|${i.item_id}`; const ui = unitInfo(i.item_id, rk); const da = `data-item="${esc(i.item_id)}" data-wh=""`;
        const cU = i.avg_cost_base * ui.factor, sU = i.sell_price_base * ui.factor, pU = sU > 0 ? sU - cU : 0;
        return `<tr><td class="t rc" ${da} data-mode="all"><b>${esc(i.item_name)}</b></td><td><span class="usl-cat-pill">${esc(i.category)}</span></td><td>${unitSelectHtml(i.item_id, rk)}</td><td class="${cls(i.actual)}">${num(i.actual / ui.factor)}</td><td>${money(cU)}</td><td class="inf">${sU > 0 ? money(sU) : '—'}</td><td class="${cls(pU)}">${sU > 0 ? money(pU) : '—'}</td><td class="${cls(i.margin_pct)}"><b>${i.margin_pct ? i.margin_pct + '%' : '—'}</b></td><td><b>${money(i.cost_value)}</b></td><td class="inf">${money(i.market_value)}</td><td class="${cls(i.expected_profit)}"><b>${money(i.expected_profit)}</b></td></tr>`;
      }).join('') + '</tbody>';
  }

  async function renderDetailedMoves() {
    const f = filters();
    $('usl-table').innerHTML = '<tr><td class="mut" style="padding:20px">جارٍ استخلاص الحركة التفصيلية…</td></tr>';
    const d = await api('drilldown', { mode: 'all', item: f.item, wh: f.wh, cat: f.cat, from: f.from, to: f.to });
    let mvs = d.drill.movements || [];
    if (f.q) mvs = mvs.filter(m => `${m.item_name} ${m.doc_no} ${m.parent_no || ''} ${m.party || ''} ${m.warehouse_name} ${m.notes || ''}`.toLowerCase().includes(f.q));
    $('usl-table').innerHTML = `<thead><tr><th>التاريخ</th><th>النوع</th><th>رقم المستند / الإذن</th><th>الفاتورة الأم</th><th>الصنف</th><th>الفئة</th><th>المخزن</th><th>الكمية (مستند)</th><th>بالأساسية</th><th>بوحدة العرض</th><th>القيمة</th><th>الطرف</th><th>تفاصيل</th></tr></thead><tbody>` +
      mvs.map(m => {
        const c = convQty(m.item_id, m.qty_base, null);
        const invN = m.parent_no || m.doc_no || '—', prmN = m.parent_no ? (m.doc_no || '—') : (m.mv_type === 'grn' || m.mv_type === 'gdn' ? (m.doc_no || '—') : '—');
        const du = uslDocUrl(m.mv_type, invN, prmN, m.item_name);
        return `<tr${du ? ` data-doc-url="${esc(du)}" data-doc-lbl="${esc((typeName[m.mv_type] || m.mv_type) + ' ' + (prmN !== '—' ? prmN : invN))}" data-item-id="${esc(m.item_id || '')}" style="cursor:context-menu"` : ''}><td>${esc(m.mv_date || '—')}</td><td>${esc(typeName[m.mv_type] || m.mv_type)}</td><td><b>${du ? `<a href="${esc(du)}" target="_blank" style="color:inherit">${esc(m.doc_no)}</a>` : esc(m.doc_no)}</b></td><td class="mut">${esc(m.parent_no || '—')}</td><td class="t rc" data-item="${esc(m.item_id)}" data-wh="${esc(m.warehouse_id)}" data-mode="all"><b>${esc(m.item_name)}</b></td><td><span class="usl-cat-pill">${esc(m.category)}</span></td><td>${esc(m.warehouse_name)}</td><td class="${cls(m.qty)}">${num(m.qty)} ${esc(m.unit || '')}</td><td class="${cls(m.qty_base)}">${num(m.qty_base)} ${esc(m.base_unit || '')}</td><td class="${cls(m.qty_base)}">${num(c.val)} ${esc(c.unit)}</td><td class="inf">${money(m.calc_value)}</td><td class="t mut">${esc(m.party || '—')}</td><td class="t mut">${esc(m.notes || '')}</td></tr>`;
      }).join('') + '</tbody>';
  }

  function renderCommercialTable() {
    const a = LAST_ANA; if (!a) return;
    const q = filters().q;
    const rows = a.by_item.filter(i => !q || `${i.item_name} ${i.category}`.toLowerCase().includes(q));
    $('usl-table').innerHTML = `<thead><tr><th>الصنف</th><th>الفئة</th><th>وحدة العرض</th><th>إجمالي المشتريات (كمية)</th><th>قيمة المشتريات</th><th>إجمالي المبيعات (كمية)</th><th>قيمة المبيعات</th><th>صافي التدفق الكمّي</th><th>قيمة المخزون المتبقي</th><th>آخر حركة</th></tr></thead><tbody>` +
      rows.map(i => {
        const rk = `COM|${i.item_id}`; const ui = unitInfo(i.item_id, rk); const da = `data-item="${esc(i.item_id)}" data-wh=""`;
        return `<tr><td class="t rc" ${da} data-mode="all"><b>${esc(i.item_name)}</b></td><td><span class="usl-cat-pill">${esc(i.category)}</span></td><td>${unitSelectHtml(i.item_id, rk)}</td><td class="pos rc" ${da} data-mode="in">${num(i.total_in / ui.factor)}</td><td class="pos">${money(i.total_in_val)}</td><td class="neg rc" ${da} data-mode="out">${num(i.total_out / ui.factor)}</td><td class="inf">${money(i.total_out_val)}</td><td class="${cls(i.actual)}"><b>${num(i.actual / ui.factor)}</b></td><td><b>${money(i.cost_value)}</b></td><td class="mut">${esc(i.last_move || '—')}</td></tr>`;
      }).join('') + '</tbody>';
  }

  function renderAbcTurnover() {
    const a = LAST_ANA; if (!a) return;
    const q = filters().q;
    const rows = a.by_item.filter(i => !q || `${i.item_name} ${i.category} ${i.status_label}`.toLowerCase().includes(q));
    $('usl-table').innerHTML = `<thead><tr><th>تصنيف ABC</th><th>الصنف</th><th>الفئة</th><th>قيمة المخزون</th><th>الحصة %</th><th>معدل الدوران</th><th>أيام منذ آخر حركة</th><th>الحالة التحليلية</th><th>وحدة العرض</th><th>الرصيد الفعلي</th></tr></thead><tbody>` +
      rows.map(i => {
        const rk = `ABC|${i.item_id}`; const ui = unitInfo(i.item_id, rk); const da = `data-item="${esc(i.item_id)}" data-wh=""`;
        return `<tr><td><span class="usl-abc usl-abc-${i.abc_class}">${i.abc_class}</span></td><td class="t rc" ${da} data-mode="all"><b>${esc(i.item_name)}</b></td><td><span class="usl-cat-pill">${esc(i.category)}</span></td><td><b>${money(i.cost_value)}</b></td><td class="inf">${i.value_share_pct}%</td><td class="${i.turnover_ratio >= 0.7 ? 'pos' : 'warn'}"><b>${i.turnover_ratio}×</b></td><td class="${(i.days_since_move || 0) > 45 ? 'neg' : 'mut'}">${i.days_since_move != null ? i.days_since_move + ' يوم' : '—'}</td><td><b>${esc(i.status_label)}</b></td><td>${unitSelectHtml(i.item_id, rk)}</td><td class="${cls(i.actual)}">${num(i.actual / ui.factor)}</td></tr>`;
      }).join('') + '</tbody>';
  }

  async function renderRisksAndReconcile() {
    const a = LAST_ANA; if (!a) return;
    if (!LAST_REC.length) { const r = await api('reconcile'); LAST_REC = r.rows || []; }
    const f = filters();
    let rec = LAST_REC.filter(r => (!f.item || r.item_id === f.item) && (!f.wh || r.warehouse_id === f.wh));
    rec.sort((x, y) => Math.abs(y.diff) - Math.abs(x.diff));
    $('usl-table-box').classList.add('usl-hidden');
    const host = $('usl-visual-stage'); host.classList.remove('usl-hidden');
    host.innerHTML = `<div class="usl-stack">
      <div class="usl-panel">
        <h3><span>🚨 خريطة المخاطر والتدقيق المالي والمخزني</span><span class="neg">${a.risks.length} تنبيه</span></h3>
        <div class="usl-box" style="margin-bottom:0"><table class="usl"><thead><tr><th>الخطورة</th><th>النوع</th><th>الصنف</th><th>المخزن</th><th>المؤشر</th><th>التشخيص</th></tr></thead><tbody>
        ${a.risks.length ? a.risks.map(r => `<tr><td><span class="usl-sev-${r.severity}">${r.severity === 'high' ? 'حرج' : 'متوسط'}</span></td><td><b>${esc(r.type)}</b></td><td class="t rc" data-item="${esc(r.item_id)}" data-wh="${esc(r.warehouse_id)}" data-mode="actual"><b>${esc(r.item_name)}</b></td><td>${esc(r.warehouse_name)}</td><td class="neg">${esc(r.metric)}</td><td class="t mut">${esc(r.detail)}</td></tr>`).join('') : '<tr><td colspan="6" class="pos">✅ لا توجد مخاطر مخزنية مسجلة</td></tr>'}
        </tbody></table></div>
      </div>
      <div class="usl-panel">
        <h3><span>⚖️ مطابقة رصيد البطاقة مع السجل الموحد (الجرد)</span><span class="warn">${rec.filter(x => Math.abs(x.diff) > 0.0001).length} فروقات</span></h3>
        <div class="usl-box" style="margin-bottom:0"><table class="usl"><thead><tr><th>الصنف</th><th>المخزن</th><th>بطاقة الصنف</th><th>السجل الموحد</th><th>الفرق</th><th>الحالة</th></tr></thead><tbody>
        ${rec.map(r => `<tr><td class="t rc" data-item="${esc(r.item_id)}" data-wh="${esc(r.warehouse_id)}" data-mode="actual"><b>${esc(r.item_name)}</b></td><td>${esc(whName(r.warehouse_id))}</td><td>${num(r.card)}</td><td>${num(r.ledger)}</td><td class="${cls(r.diff)}"><b>${num(r.diff)}</b></td><td>${Math.abs(r.diff) > 0.0001 ? '⚠️ فرق جردي' : '✅ متطابق'}</td></tr>`).join('')}
        </tbody></table></div>
      </div>
    </div>`;
  }

  function renderAiAdvisor() {
    const a = LAST_ANA; if (!a) return;
    $('usl-table-box').classList.add('usl-hidden');
    const host = $('usl-visual-stage'); host.classList.remove('usl-hidden');
    const colMap = { critical: '#f43f5e', warn: '#f59e0b', info: '#0284c7', ok: '#10b981' };
    const fullNarration = a.ai_insights.map(x => x.title + '. ' + x.text).join(' ');
    const pred = a.predictive || [];
    host.innerHTML = `<div class="usl-stack">
      <div class="usl-panel">
        <h3><span>🤖 مستشار الذكاء الاصطناعي التنبؤي (العجز المخزني + العجز المالي + حد الطلب)</span>
        <button class="usl-btn ai" id="usl-ai-speak">🔊 قراءة التقرير صوتياً</button></h3>
        <div class="usl-kpis" style="grid-template-columns:repeat(3,minmax(0,1fr));margin-bottom:10px">
          <div class="usl-kpi" style="--kc:#f43f5e"><span class="kl">🚨 أصناف حرجة مهددة بالعجز</span><span class="kv neg">${a.totals.stockout_critical || 0}</span><span class="ks">تغطية أقل من 7 أيام أو سالب</span></div>
          <div class="usl-kpi" style="--kc:#f59e0b"><span class="kl">💵 السيولة المطلوبة لتغطية حد الطلب</span><span class="kv warn">${money(a.totals.cash_needed_sdg || 0)}</span><span class="ks">توقّع الاحتياج المالي للتوريد</span></div>
          <div class="usl-kpi" style="--kc:#0284c7"><span class="kl">🔮 أصناف قيد التنبؤ</span><span class="kv">${pred.length}</span><span class="ks">تحليل معدل السحب اليومي الحقيقي</span></div>
        </div>
        <div class="usl-ai-grid">
          ${a.ai_insights.map(x => `<div class="usl-ai-card" style="--ac:${colMap[x.level] || '#0284c7'}"><h4>${x.icon} ${esc(x.title)}</h4><p>${esc(x.text)}</p></div>`).join('')}
        </div>
      </div>
      <div class="usl-panel">
        <h3><span>🔮 جدول التنبؤ بالعجز وحد الطلب والاحتياج المالي لكل صنف</span><span class="mut">محسوب من معدل الصرف الحقيقي</span></h3>
        <div class="usl-box" style="margin-bottom:0"><table class="usl"><thead><tr><th>الحالة</th><th>الصنف</th><th>الفئة</th><th>وحدة العرض</th><th>المتاح</th><th>قيد الاستلام</th><th>معدل السحب/يوم</th><th>أيام التغطية</th><th>حد الطلب المقترح</th><th>كمية الشراء المقترحة</th><th>التمويل المطلوب</th></tr></thead><tbody>
        ${pred.map(p => {
          const rk = `AI|${p.item_id}`; const ui = unitInfo(p.item_id, rk); const da = `data-item="${esc(p.item_id)}" data-wh=""`;
          const badge = p.urgency === 'critical' ? '<span class="usl-sev-high">عجز حرج</span>' : (p.urgency === 'warn' ? '<span class="usl-sev-medium">قرب حد الطلب</span>' : '<span class="pos">✅ آمن</span>');
          return `<tr><td>${badge}</td><td class="t rc" ${da} data-mode="available"><b>${esc(p.item_name)}</b></td><td><span class="usl-cat-pill">${esc(p.category)}</span></td><td>${unitSelectHtml(p.item_id, rk)}</td><td class="${cls(p.available)} rc" ${da} data-mode="available">${num(p.available / ui.factor)}</td><td class="warn rc" ${da} data-mode="pending_in">${num(p.pending_in / ui.factor)}</td><td>${num(p.daily_burn / ui.factor)}</td><td class="${p.days_cover != null && p.days_cover <= 7 ? 'neg' : 'inf'}"><b>${p.days_cover != null ? p.days_cover + ' يوم' : 'مستقر'}</b></td><td>${num(p.reorder_point / ui.factor)}</td><td class="${p.suggested_order > 0 ? 'warn' : 'mut'}"><b>${p.suggested_order > 0 ? num(p.suggested_order / ui.factor) : '—'}</b></td><td class="${p.cash_needed > 0 ? 'neg' : 'mut'}"><b>${p.cash_needed > 0 ? money(p.cash_needed) : '—'}</b></td></tr>`;
        }).join('')}
        </tbody></table></div>
      </div>
    </div>`;
    $('usl-ai-speak').addEventListener('click', () => speakArabic(fullNarration, $('usl-ai-speak')));
  }

  // ---------- Compass & Visual Analytics (Stacked Directly Below Classic Table) ----------
  function renderCompassBelow() {
    const host = $('usl-compass-below');
    const a = LAST_ANA;
    if (!a || REPORT !== 'bal') { host.innerHTML = ''; return; }
    const maxWh = Math.max(1, ...a.by_warehouse.map(w => Math.abs(w.cost_value)));
    const maxCat = Math.max(1, ...a.by_category.map(c => Math.abs(c.cost_value)));
    const colors = ['#0284c7', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#14b8a6', '#f97316'];

    const abcCounts = { A: 0, B: 0, C: 0 }, abcVals = { A: 0, B: 0, C: 0 };
    a.by_item.forEach(i => { abcCounts[i.abc_class]++; abcVals[i.abc_class] += Math.max(0, i.cost_value); });
    const totAbc = Math.max(1, abcVals.A + abcVals.B + abcVals.C);
    const pA = (abcVals.A / totAbc) * 100, pB = (abcVals.B / totAbc) * 100, pC = Math.max(0, 100 - pA - pB);
    const R = 52, C = 2 * Math.PI * R;
    const sA = (pA / 100) * C, sB = (pB / 100) * C, sC = (pC / 100) * C;

    const mData = a.monthly_flow || [];
    const mMax = Math.max(1, ...mData.map(m => Math.max(+m.in_qty || 0, +m.out_qty || 0)));
    const svgW = Math.max(320, mData.length * 64 + 30);
    const mBars = mData.map((m, idx) => {
      const x = 18 + idx * 64;
      const hIn = Math.round(((+m.in_qty || 0) / mMax) * 110);
      const hOut = Math.round(((+m.out_qty || 0) / mMax) * 110);
      return `<rect x="${x}" y="${125 - hIn}" width="20" height="${hIn}" rx="4" fill="#10b981"><title>وارد ${m.ym}: ${num(m.in_qty)}</title></rect>
              <rect x="${x + 23}" y="${125 - hOut}" width="20" height="${hOut}" rx="4" fill="#f43f5e"><title>صادر ${m.ym}: ${num(m.out_qty)}</title></rect>
              <text x="${x + 21}" y="143" text-anchor="middle" fill="currentColor" font-size="10" font-weight="800">${esc(m.ym)}</text>`;
    }).join('');

    host.innerHTML = `
      <div class="usl-sec-hdr">
        <h2>🧭 البوصلة التحليلية والتوصيات الذكية للمخزون</h2>
        <button class="usl-btn ai" id="usl-comp-speak">🔊 استماع للتوصيات</button>
      </div>
      <div class="usl-stack">
        <div class="usl-panel">
          <h3><span>🤖 توصيات البوصلة الذكية والتنبؤية</span><span class="mut">تحديث لحظي من السجل</span></h3>
          <div class="usl-ai-grid">
            ${a.ai_insights.map(x => `<div class="usl-ai-card" style="--ac:${x.level === 'critical' ? '#f43f5e' : (x.level === 'warn' ? '#f59e0b' : '#0284c7')}"><h4>${x.icon} ${esc(x.title)}</h4><p>${esc(x.text)}</p></div>`).join('')}
          </div>
        </div>

        <div class="usl-grid2">
          <div class="usl-panel">
            <h3><span>🏭 بوصلة قيمة المخازن</span><span class="inf">${moneyShort(a.totals.cost_value)}</span></h3>
            ${a.by_warehouse.map((w, i) => {
              const pct = Math.min(100, Math.round((Math.abs(w.cost_value) / maxWh) * 100));
              return `<div class="usl-bar-row" data-wh-jump="${esc(w.warehouse_id)}">
                <div class="usl-bar-head"><span>${esc(w.warehouse_name)} (${w.items_count} صنف)</span><span class="${cls(w.cost_value)}">${money(w.cost_value)}</span></div>
                <div class="usl-bar-track"><div class="usl-bar-fill" style="width:${pct}%;background:${w.cost_value < 0 ? '#f43f5e' : colors[i % colors.length]}"></div></div>
              </div>`;
            }).join('')}
          </div>

          <div class="usl-panel">
            <h3><span>📂 توزيع القيمة حسب الفئة والتصنيف</span><span class="mut">${a.by_category.length} فئات</span></h3>
            ${a.by_category.map((c, i) => {
              const pct = Math.min(100, Math.round((Math.abs(c.cost_value) / maxCat) * 100));
              return `<div class="usl-bar-row" data-cat-jump="${esc(c.category)}">
                <div class="usl-bar-head"><span>${esc(c.category)} (${c.items_count} صنف)</span><span class="${cls(c.cost_value)}">${money(c.cost_value)}</span></div>
                <div class="usl-bar-track"><div class="usl-bar-fill" style="width:${pct}%;background:${colors[(i + 2) % colors.length]}"></div></div>
              </div>`;
            }).join('')}
          </div>

          <div class="usl-panel">
            <h3><span>🎯 بوصلة باريتو ABC لتركّز رأس المال</span><span class="pos">توزيع حقيقي</span></h3>
            <div style="display:flex;align-items:center;justify-content:space-around;gap:14px;flex-wrap:wrap">
              <svg width="146" height="146" viewBox="0 0 150 150">
                <circle cx="75" cy="75" r="${R}" fill="none" stroke="rgba(148,163,184,.25)" style="stroke-width:18px !important"/>
                <circle cx="75" cy="75" r="${R}" fill="none" stroke="#10b981" stroke-dasharray="${sA} ${C}" transform="rotate(-90 75 75)" style="stroke-width:18px !important"/>
                <circle cx="75" cy="75" r="${R}" fill="none" stroke="#f59e0b" stroke-dasharray="${sB} ${C}" stroke-dashoffset="${-sA}" transform="rotate(-90 75 75)" style="stroke-width:18px !important"/>
                <circle cx="75" cy="75" r="${R}" fill="none" stroke="#64748b" stroke-dasharray="${sC} ${C}" stroke-dashoffset="${-(sA + sB)}" transform="rotate(-90 75 75)" style="stroke-width:18px !important"/>
                <text x="75" y="72" text-anchor="middle" fill="currentColor" font-size="14" font-weight="900">ABC</text>
                <text x="75" y="90" text-anchor="middle" fill="currentColor" font-size="11" font-weight="800">${a.by_item.length} صنف</text>
              </svg>
              <div style="font-size:.82rem;font-weight:800;line-height:2">
                <div><span class="usl-abc usl-abc-A">A</span> فئة A (${abcCounts.A} صنف): <b>${num(pA, 1)}%</b> — ${moneyShort(abcVals.A)}</div>
                <div><span class="usl-abc usl-abc-B">B</span> فئة B (${abcCounts.B} صنف): <b>${num(pB, 1)}%</b> — ${moneyShort(abcVals.B)}</div>
                <div><span class="usl-abc usl-abc-C">C</span> فئة C (${abcCounts.C} صنف): <b>${num(pC, 1)}%</b> — ${moneyShort(abcVals.C)}</div>
              </div>
            </div>
          </div>

          <div class="usl-panel">
            <h3><span>📈 تدفق الوارد (أخضر) مقابل الصادر (أحمر)</span><span class="mut">شهرياً</span></h3>
            <div style="overflow-x:auto">
              ${mData.length ? `<svg width="${svgW}" height="152" viewBox="0 0 ${svgW} 152">${mBars}</svg>` : '<div class="mut">لا توجد حركات مؤرخة</div>'}
            </div>
          </div>
        </div>
      </div>`;
    $('usl-comp-speak').addEventListener('click', () => speakArabic(a.ai_insights.map(x => x.title + '. ' + x.text).join(' '), $('usl-comp-speak')));
    host.querySelectorAll('[data-wh-jump]').forEach(el => el.addEventListener('click', () => openDrill('warehouse', '', el.dataset.whJump)));
    host.querySelectorAll('[data-cat-jump]').forEach(el => el.addEventListener('click', () => { $('usl-cat').value = el.dataset.catJump; loadAll(); }));
  }

  // ---------- Arabic Voice Narration ----------
  function stopSpeech() {
    try { if ('speechSynthesis' in window) window.speechSynthesis.cancel(); } catch (e) {}
    SPEAKING = false;
  }
  function speakArabic(text, btn) {
    if (!('speechSynthesis' in window)) { alert('المتصفح لا يدعم القراءة الصوتية المباشرة، النص معروض أمامك في المرشد الذكي.'); return; }
    if (SPEAKING) { stopSpeech(); if (btn) btn.textContent = '🔊 شرح صوتي'; return; }
    stopSpeech();
    const u = new SpeechSynthesisUtterance(text);
    u.lang = 'ar-SA'; u.rate = 0.98;
    const voices = window.speechSynthesis.getVoices() || [];
    const ar = voices.find(v => /ar/i.test(v.lang));
    if (ar) u.voice = ar;
    SPEAKING = true;
    if (btn) btn.textContent = '⏹️ إيقاف الصوت';
    u.onend = u.onerror = () => { SPEAKING = false; if (btn) btn.textContent = '🔊 شرح صوتي'; };
    window.speechSynthesis.speak(u);
  }

  // ---------- Drill-Down Modal + Smart Guide ----------
  let DRILL_STATE = { mode: 'all', item: '', wh: '' };
  async function openDrill(mode, item, wh, autoSpeak = false) {
    stopSpeech();
    const f = filters();
    DRILL_STATE = { mode: mode || 'all', item: item !== undefined ? item : f.item, wh: wh !== undefined ? wh : f.wh };
    $('usl-modal-bg').classList.add('open');
    if ($('usl-m-guide')) $('usl-m-guide').innerHTML = '';
    $('usl-m-table').innerHTML = '';
    document.querySelectorAll('#usl-mtabs .usl-mtab').forEach(b => b.classList.toggle('on', b.dataset.m === DRILL_STATE.mode));

    const d = await api('drilldown', { mode: DRILL_STATE.mode, item: DRILL_STATE.item, wh: DRILL_STATE.wh, cat: f.cat, from: f.from, to: f.to });
    LAST_DRILL = d.drill;
    const dr = d.drill, t = dr.totals;
    $('usl-mtitle').textContent = `${dr.title} — ${dr.item_name} (${dr.warehouse_name})`;
    if ($('usl-m-guide')) $('usl-m-guide').innerHTML = esc(dr.guide_text || '');
    $('usl-m-kpis').innerHTML = [
      ['عدد الحركات', num(t.count, 0), '#0284c7'],
      ['الوارد', num(t.in_base, 2), '#10b981'],
      ['الصادر', num(t.out_base, 2), '#f43f5e'],
      ['الفعلي', num(t.actual_base, 2), t.actual_base >= 0 ? '#10b981' : '#f43f5e'],
      ['المحجوز', num(t.reserved_base, 2), '#f97316'],
      ['قيد الاستلام', num(t.pending_in_base, 2), '#f59e0b'],
      ['المتاح الصافي', num(t.available_base, 2), t.available_base >= 0 ? '#0ea5e9' : '#f43f5e']
    ].map(x => `<div class="usl-kpi" style="--kc:${x[2]};cursor:default"><span class="kl">${x[0]}</span><span class="kv" style="font-size:.98rem">${x[1]}</span></div>`).join('');

    const mvs = dr.movements || [];
    $('usl-m-table').innerHTML = mvs.length ?
      `<thead><tr><th>التاريخ</th><th>الحركة</th><th>رقم الإذن / الفاتورة</th><th>الفاتورة الأم</th><th>الصنف</th><th>المخزن</th><th>بوحدة المستند</th><th>بالأساسية</th><th>بوحدة العرض</th><th>التراكمي</th><th>القيمة</th><th>الطرف</th><th>تفاصيل الحركة</th></tr></thead><tbody>` +
      mvs.map(m => {
        const rk = `${m.item_id}|${m.warehouse_id}`;
        const c = convQty(m.item_id, m.qty_base, rk);
        const rc = convQty(m.item_id, m.running_base, rk);
        const invN = m.parent_no || m.doc_no || '—', prmN = m.parent_no ? (m.doc_no || '—') : (m.mv_type === 'grn' || m.mv_type === 'gdn' ? (m.doc_no || '—') : '—');
        const du = uslDocUrl(m.mv_type, invN, prmN, m.item_name);
        return `<tr${du ? ` data-doc-url="${esc(du)}" data-doc-lbl="${esc((typeName[m.mv_type] || m.mv_type) + ' ' + (prmN !== '—' ? prmN : invN))}" data-item-id="${esc(m.item_id || '')}" style="cursor:context-menu"` : ''}><td>${esc(m.mv_date || '—')}</td><td><b>${esc(typeName[m.mv_type] || m.mv_type)}</b></td><td><b>${du ? `<a href="${esc(du)}" target="_blank" style="color:inherit">${esc(m.doc_no)}</a>` : esc(m.doc_no)}</b></td><td class="mut">${esc(m.parent_no || '—')}</td><td class="t">${esc(m.item_name)}</td><td>${esc(m.warehouse_name)}</td><td class="${cls(m.qty)}">${num(m.qty)} ${esc(m.unit || '')}</td><td class="${cls(m.qty_base)}">${num(m.qty_base)} ${esc(m.base_unit || '')}</td><td class="${cls(m.qty_base)}"><b>${num(c.val)} ${esc(c.unit)}</b></td><td class="${cls(m.running_base)}"><b>${num(rc.val)}</b></td><td class="inf">${money(m.calc_value)}</td><td class="t mut">${esc(m.party || '—')}</td><td class="t mut">${esc(m.notes || '')}</td></tr>`;
      }).join('') + '</tbody>'
      : '<tr><td class="mut" style="padding:24px">لا توجد حركات مسجلة لهذا التصنيف ضمن الفلاتر الحالية.</td></tr>';
    if (autoSpeak && $('usl-m-speak')) speakArabic(dr.guide_text, $('usl-m-speak'));
  }

  // ---------- Print & Excel & WhatsApp ----------
  function exportTableCsv(tableEl, filename) {
    if (!tableEl) return;
    const rows = Array.from(tableEl.querySelectorAll('tr')).map(tr =>
      Array.from(tr.querySelectorAll('th,td')).map(td => {
        const sel = td.querySelector('select');
        const txt = sel ? sel.options[sel.selectedIndex].text : td.innerText;
        return '"' + String(txt || '').replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"';
      }).join(',')
    );
    const blob = new Blob(['\uFEFF' + rows.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = filename; a.click();
    setTimeout(() => URL.revokeObjectURL(a.href), 1500);
  }

  function printHtml(title, guideHtml, tableHtml) {
    const w = window.open('', '_blank', 'width=1100,height=780');
    if (!w) { window.print(); return; }
    w.document.write(`<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>${esc(title)}</title>
      <style>body{font-family:'Cairo','Tajawal',Tahoma,sans-serif;padding:16px;color:#000}h2{margin:0 0 6px}
      .g{background:#f1f5f9;border:1px solid #94a3b8;padding:10px;border-radius:8px;margin-bottom:10px;font-weight:700;line-height:1.6}
      table{width:100%;border-collapse:collapse;font-size:12px}th,td{border:1px solid #444;padding:5px 6px;text-align:center}
      th{background:#e2e8f0;font-weight:900}td.t{text-align:right}@media print{button{display:none}}</style></head>
      <body><h2>${esc(title)}</h2><div style="font-size:12px;margin-bottom:8px">تاريخ الطباعة: ${new Date().toLocaleString('ar-EG')} | العملة: ${CURRENCY}</div>
      ${guideHtml ? `<div class="g">${guideHtml}</div>` : ''}${tableHtml}<script>setTimeout(()=>window.print(),250);</script></body></html>`);
    w.document.close();
  }

  function switchRep(rep) {
    if (location.pathname.indexOf('item-balances-report.php') !== -1 && rep !== 'bal') { openDrill('actual'); return; }
    REPORT = rep;
    document.querySelectorAll('#usl-dock .usl-dock-btn').forEach(b => b.classList.toggle('on', b.dataset.rep === rep));
    renderActiveView();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  // ---------- Executive White-Paper Report 1: كشف المخازن والأصناف (Dual Mode: By Warehouse <-> By Item) ----------
  let WH_SHEET_MODE = 'by_wh'; // 'by_wh' | 'by_item'
  function renderWarehouseItemWhiteSheet() {
    const f = filters();
    if (f.item && !f.wh && WH_SHEET_MODE === 'by_wh') WH_SHEET_MODE = 'by_item';
    let rows = LAST_BAL.filter(r => r.warehouse_id !== 'PENDING_RECEIPT');
    if (f.q) rows = rows.filter(r => `${r.item_name} ${r.category} ${whName(r.warehouse_id)}`.toLowerCase().includes(f.q));
    $('usl-table-box').classList.add('usl-hidden');
    const host = $('usl-visual-stage'); host.classList.remove('usl-hidden');

    // Group either by Warehouse -> Items OR by Item -> Warehouses
    const groups = new Map();
    rows.forEach(r => {
      const gk = WH_SHEET_MODE === 'by_wh' ? r.warehouse_id : r.item_id;
      const gTitle = WH_SHEET_MODE === 'by_wh' ? ('🏭 المخزن: ' + whName(r.warehouse_id)) : ('📦 الصنف: ' + r.item_name + ' — [' + r.category + ']');
      if (!groups.has(gk)) groups.set(gk, { key: gk, title: gTitle, rows: [] });
      groups.get(gk).rows.push(r);
    });

    const secHtml = Array.from(groups.values()).map(g => {
      let sAct = 0, sRes = 0, sAv = 0, sPend = 0;
      const body = g.rows.map((r, idx) => {
        const rk = `WS|${r.item_id}|${r.warehouse_id}`;
        const ui = unitInfo(r.item_id, rk);
        const act = (+r.actual || 0) / ui.factor, res = (+r.reserved || 0) / ui.factor, av = (+r.available || 0) / ui.factor, pend = (+r.pending_in || 0) / ui.factor;
        sAct += act; sRes += res; sAv += av; sPend += pend;
        const da = `data-item="${esc(r.item_id)}" data-wh="${esc(r.warehouse_id)}"`;
        const firstCol = WH_SHEET_MODE === 'by_wh'
          ? `<td class="t rc" ${da} data-mode="all"><b>${esc(r.item_name)}</b> <span style="font-size:.72rem;color:#0369a1">(${esc(r.category)})</span></td>`
          : `<td class="t rc" ${da} data-mode="warehouse"><b>${esc(whName(r.warehouse_id))}</b></td>`;
        return `<tr>
          <td>${idx + 1}</td>${firstCol}
          <td>${unitSelectHtml(r.item_id, rk)}</td>
          <td class="aud rc" ${da} data-mode="actual" style="color:${act >= 0 ? '#047857' : '#be123c'}"><b>${num(act)}</b></td>
          <td class="aud rc" ${da} data-mode="reserved" style="color:#c2410c"><b>${num(res)}</b></td>
          <td class="aud rc" ${da} data-mode="available" style="color:${av >= 0 ? '#0369a1' : '#be123c'}"><b>${num(av)}</b></td>
          <td class="aud rc" ${da} data-mode="pending_in" style="color:#b45309">${num(pend)}</td>
          <td style="color:#475569">${esc(r.last_move || '—')}</td>
        </tr>`;
      }).join('');
      const colLabel = WH_SHEET_MODE === 'by_wh' ? 'الصنف والتصنيف' : 'المخزن';
      return `<div class="usl-paper-grp">
        <div class="usl-paper-ghdr"><span>${esc(g.title)}</span><span style="font-size:.8rem;color:#0369a1">عدد السطور: ${g.rows.length}</span></div>
        <table class="usl-ptbl"><thead><tr><th>#</th><th>${colLabel}</th><th>وحدة العرض</th><th>الرصيد الفعلي</th><th>المحجوز</th><th>المتاح</th><th>قيد الاستلام</th><th>آخر حركة</th></tr></thead>
        <tbody>${body}</tbody>
        <tfoot><tr><td colspan="3">الإجمالي</td><td class="aud">${num(sAct)}</td><td class="aud">${num(sRes)}</td><td class="aud">${num(sAv)}</td><td class="aud">${num(sPend)}</td><td>—</td></tr></tfoot>
        </table>
      </div>`;
    }).join('');

    host.innerHTML = `<div class="usl-paper" id="usl-wh-paper">
      <div class="usl-paper-hdr">
        <div>
          <h2>📄 ملخص الأرصدة الشامل (الفعلي • المحجوز • المتاح)</h2>
          <div class="sub">التاريخ: ${new Date().toLocaleDateString('ar-EG')} • اضغط على أي رقم لتكبيره وتمييزه أثناء المراجعة</div>
        </div>
        <div class="usl-actions">
          <button class="usl-btn ${WH_SHEET_MODE === 'by_wh' ? 'pri' : ''}" id="ws-mode-wh">🏭 حسب المخزن ← الأصناف</button>
          <button class="usl-btn ${WH_SHEET_MODE === 'by_item' ? 'pri' : ''}" id="ws-mode-it">📦 حسب الصنف ← المخازن</button>
          <button class="usl-btn" id="ws-clear-aud">🧹 مسح المراجعة</button>
          <button class="usl-btn prt" id="ws-print">🖨️ طباعة الورقة</button>
        </div>
      </div>
      <div class="usl-paper-ctrl">
        <select id="ws-wh-pick" title="اختر مخزناً لعرض كل أصنافه"><option value="">🏭 جميع المخازن</option>${Object.entries(WH).filter(([id]) => id !== 'PENDING_RECEIPT').map(([id, n]) => `<option value="${esc(id)}"${String(id) === String($('usl-wh').value) ? ' selected' : ''}>🏭 ${esc(n)}</option>`).join('')}</select>
        <select id="ws-it-pick" title="اختر صنفاً لعرضه في كل المخازن"><option value="">📦 جميع الأصناف</option>${ITEMS.map(i => `<option value="${esc(i.id)}"${String(i.id) === String($('usl-item').value) ? ' selected' : ''}>📦 ${esc(i.name)}</option>`).join('')}</select>
      </div>
      ${secHtml || '<div style="padding:26px;text-align:center;color:#64748b;font-weight:800">لا توجد بيانات مطابقة للفلاتر الحالية</div>'}
    </div>`;
    $('ws-wh-pick').addEventListener('change', e => { $('usl-wh').value = e.target.value; if (e.target.value) { $('usl-item').value = ''; WH_SHEET_MODE = 'by_wh'; } loadAll(); });
    $('ws-it-pick').addEventListener('change', e => { $('usl-item').value = e.target.value; if (e.target.value) { $('usl-wh').value = ''; WH_SHEET_MODE = 'by_item'; } loadAll(); });
    $('ws-mode-wh').addEventListener('click', () => { WH_SHEET_MODE = 'by_wh'; renderWarehouseItemWhiteSheet(); });
    $('ws-mode-it').addEventListener('click', () => { WH_SHEET_MODE = 'by_item'; renderWarehouseItemWhiteSheet(); });
    $('ws-clear-aud').addEventListener('click', () => document.querySelectorAll('.usl-audit-mark').forEach(el => el.classList.remove('usl-audit-mark')));
    $('ws-print').addEventListener('click', () => printHtml('ملخص الأرصدة الشامل (الفعلي والمحجوز والمتاح)', '', $('usl-wh-paper').innerHTML));
  }

  // ---------- Executive White-Paper Report 2: سجل الأصناف (Item + Warehouse + Movement Mode Statement) ----------
  let IREG_STATE = { item: '', wh: '', mode: 'available', unit: '__base' };
  async function renderItemRegisterWhiteSheet() {
    $('usl-table-box').classList.add('usl-hidden');
    const host = $('usl-visual-stage'); host.classList.remove('usl-hidden');
    if (!IREG_STATE.item && $('usl-item').value) IREG_STATE.item = $('usl-item').value;
    if (!IREG_STATE.item && ITEMS.length) IREG_STATE.item = String(ITEMS[0].id);
    if (!IREG_STATE.wh && $('usl-wh').value) IREG_STATE.wh = $('usl-wh').value;

    const itObj = ITEM_MAP[String(IREG_STATE.item)] || null;
    const itUnits = (itObj && itObj.units && itObj.units.length) ? itObj.units : [{ name: (itObj && itObj.baseUnit) || 'وحدة', factor: 1 }];
    const selUnitObj = itUnits.find(u => u.name === IREG_STATE.unit) || itUnits[0];
    const uFactor = selUnitObj && selUnitObj.factor > 0 ? +selUnitObj.factor : 1;
    const uName = selUnitObj ? selUnitObj.name : '';

    host.innerHTML = `<div class="usl-paper" id="usl-ireg-paper">
      <div class="usl-paper-hdr">
        <div>
          <h2>📑 سجل الأصناف — كشف الحركة الموثّق بالمستندات والأذونات</h2>
          <div class="sub" id="ireg-sub">جارٍ تحميل الحركات…</div>
        </div>
        <div class="usl-actions">
          <button class="usl-btn ai" id="ireg-speak">🔊 شرح صوتي</button>
          <button class="usl-btn" id="ireg-clear-aud">🧹 مسح المراجعة</button>
          <button class="usl-btn prt" id="ireg-print">🖨️ طباعة الورقة</button>
          <button class="usl-btn xls" id="ireg-xls">📊 Excel</button>
        </div>
      </div>
      <div class="usl-paper-ctrl">
        <select id="ireg-item" title="اختر الصنف">${ITEMS.map(i => `<option value="${esc(i.id)}"${String(i.id) === String(IREG_STATE.item) ? ' selected' : ''}>📦 ${esc(i.name)}</option>`).join('')}</select>
        <select id="ireg-wh" title="اختر المخزن"><option value="">🏭 كل المخازن</option>${Object.entries(WH).map(([id, n]) => `<option value="${esc(id)}"${String(id) === String(IREG_STATE.wh) ? ' selected' : ''}>🏭 ${esc(n)}</option>`).join('')}</select>
        <select id="ireg-mode" title="نوع الحركة / الرصيد">
          <option value="available"${IREG_STATE.mode === 'available' ? ' selected' : ''}>✅ المتاح (الفعلي − المحجوز)</option>
          <option value="actual"${IREG_STATE.mode === 'actual' ? ' selected' : ''}>📦 الرصيد الفعلي (وارد وصادر)</option>
          <option value="in"${IREG_STATE.mode === 'in' ? ' selected' : ''}>⬇️ الوارد فقط (مشتريات واستلام)</option>
          <option value="out"${IREG_STATE.mode === 'out' ? ' selected' : ''}>⬆️ الصادر فقط (مبيعات وتسليم)</option>
          <option value="reserved"${IREG_STATE.mode === 'reserved' ? ' selected' : ''}>🔒 المحجوز (قيد التسليم)</option>
          <option value="pending_in"${IREG_STATE.mode === 'pending_in' ? ' selected' : ''}>🚚 قيد الاستلام (مشتريات منتظرة)</option>
          <option value="all"${IREG_STATE.mode === 'all' ? ' selected' : ''}>🌐 جميع الحركات</option>
        </select>
        <select id="ireg-unit" title="وحدة العرض">${itUnits.map(u => `<option value="${esc(u.name)}"${u.name === uName ? ' selected' : ''}>⚖️ ${esc(u.name)}${u.factor > 1 ? ' (×' + num(u.factor, 2) + ')' : ''}</option>`).join('')}</select>
      </div>
      <div id="ireg-guide" style="background:#f0f9ff;border:1.6px solid #38bdf8;border-radius:11px;padding:10px 14px;margin-bottom:12px;font-size:.86rem;font-weight:800;color:#0f172a;line-height:1.65">⏳ جارٍ قراءة السجل…</div>
      <div id="ireg-tbl-wrap"></div>
    </div>`;

    $('ireg-item').addEventListener('change', e => { IREG_STATE.item = e.target.value; IREG_STATE.unit = '__base'; renderItemRegisterWhiteSheet(); });
    $('ireg-wh').addEventListener('change', e => { IREG_STATE.wh = e.target.value; renderItemRegisterWhiteSheet(); });
    $('ireg-mode').addEventListener('change', e => { IREG_STATE.mode = e.target.value; renderItemRegisterWhiteSheet(); });
    $('ireg-unit').addEventListener('change', e => { IREG_STATE.unit = e.target.value; renderItemRegisterWhiteSheet(); });
    $('ireg-clear-aud').addEventListener('click', () => document.querySelectorAll('.usl-audit-mark').forEach(el => el.classList.remove('usl-audit-mark')));

    const f = filters();
    const d = await api('drilldown', { mode: IREG_STATE.mode, item: IREG_STATE.item, wh: IREG_STATE.wh, from: f.from, to: f.to });
    const dr = d.drill, mvs = dr.movements || [];
    $('ireg-sub').textContent = `${dr.item_name} • ${dr.warehouse_name} • وحدة العرض: ${uName} • عدد الحركات: ${mvs.length}`;
    $('ireg-guide').innerHTML = `🧠 <b>المرشد الذكي:</b> ${esc(dr.guide_text)}`;
    $('ireg-speak').addEventListener('click', () => speakArabic(dr.guide_text, $('ireg-speak')));

    const badgeOf = t => t === 'purchase' || t === 'grn' || t === 'sale_return' || t === 'transfer_in' ? 'pb-in' : (t === 'sale' || t === 'gdn' || t === 'pur_return' || t === 'transfer_out' ? 'pb-out' : (t === 'reserved' ? 'pb-res' : 'pb-pend'));
    let sumIn = 0, sumOut = 0;
    const trs = mvs.map((m, idx) => {
      const qb = (+m.qty_base || 0) / uFactor;
      const inQ = qb > 0 ? qb : 0, outQ = qb < 0 ? Math.abs(qb) : 0;
      sumIn += inQ; sumOut += outQ;
      const runQ = (+m.running_base || 0) / uFactor;
      const invNo = m.parent_no ? m.parent_no : m.doc_no;
      const permNo = m.parent_no ? m.doc_no : (m.mv_type === 'grn' || m.mv_type === 'gdn' ? m.doc_no : '—');
      const du = uslDocUrl(m.mv_type, invNo, permNo, dr.item_name || m.item_name);
      const verb = inQ > 0 ? `تم استلام / إضافة ${num(inQ)} ${uName}` : `تم خصم / حجز ${num(outQ)} ${uName}`;
      return `<tr${du ? ` data-doc-url="${esc(du)}" data-doc-lbl="${esc((typeName[m.mv_type] || m.mv_type) + ' ' + (permNo !== '—' ? permNo : invNo))}" data-item-id="${esc(m.item_id || IREG_STATE.item || '')}" style="cursor:context-menu" title="كليك يمين للانتقال إلى أصل السند"` : ''}>
        <td>${idx + 1}</td>
        <td><b>${esc(m.mv_date || '—')}</b></td>
        <td><span class="usl-pbadge ${badgeOf(m.mv_type)}">${esc(typeName[m.mv_type] || m.mv_type)}</span></td>
        <td><b>${esc(invNo)}</b></td>
        <td><b>${du && permNo !== '—' ? `<a href="${esc(du)}" target="_blank" style="color:inherit">${esc(permNo)}</a>` : esc(permNo)}</b></td>
        <td>${esc(m.warehouse_name)}</td>
        <td class="t">${esc(verb)}${m.notes ? ' — <span style="color:#475569">' + esc(m.notes) + '</span>' : ''}</td>
        <td class="aud" style="color:#047857"><b>${inQ > 0 ? '+' + num(inQ) : '—'}</b></td>
        <td class="aud" style="color:#be123c"><b>${outQ > 0 ? '−' + num(outQ) : '—'}</b></td>
        <td class="aud" style="color:${runQ >= 0 ? '#0369a1' : '#be123c'}"><b>${num(runQ)}</b></td>
        <td class="t" style="color:#334155">${esc(m.party || '—')}</td>
      </tr>`;
    }).join('');

    $('ireg-tbl-wrap').innerHTML = `<table class="usl-ptbl" id="ireg-table">
      <thead><tr><th>#</th><th>التاريخ</th><th>نوع الحركة</th><th>رقم الفاتورة</th><th>رقم الإذن</th><th>المخزن</th><th>البيان التفصيلي</th><th>الوارد (+)</th><th>الصادر / الخصم (−)</th><th>الرصيد (${esc(uName)})</th><th>الطرف</th></tr></thead>
      <tbody>${trs || '<tr><td colspan="11" style="padding:22px;color:#64748b">لا توجد حركات مطابقة لهذا الاختيار</td></tr>'}</tbody>
      <tfoot><tr><td colspan="7">الإجمالي الصافي بوحدة (${esc(uName)})</td><td class="aud" style="color:#047857">+${num(sumIn)}</td><td class="aud" style="color:#be123c">−${num(sumOut)}</td><td class="aud" style="color:#0369a1">${num(sumIn - sumOut)}</td><td>—</td></tr></tfoot>
    </table>`;
    $('ireg-print').addEventListener('click', () => printHtml(`سجل الأصناف — ${dr.item_name} (${dr.warehouse_name})`, $('ireg-guide').innerHTML, $('ireg-table').outerHTML));
    $('ireg-xls').addEventListener('click', () => exportTableCsv($('ireg-table'), `سجل_الأصناف_${dr.item_name}.csv`));
  }

  async function renderActiveView() {
    $('usl-table-box').classList.remove('usl-hidden');
    $('usl-visual-stage').classList.add('usl-hidden');
    if (REPORT === 'bal' || REPORT === 'values') renderBalancesTable();
    else if (REPORT === 'wh_sheet') renderWarehouseItemWhiteSheet();
    else if (REPORT === 'item_reg') await renderItemRegisterWhiteSheet();
    else if (REPORT === 'val') renderValuationBreakdown();
    else if (REPORT === 'profit') renderProfitTable();
    else if (REPORT === 'moves') await renderDetailedMoves();
    else if (REPORT === 'comm') renderCommercialTable();
    else if (REPORT === 'abc') renderAbcTurnover();
    else if (REPORT === 'risks') await renderRisksAndReconcile();
    else if (REPORT === 'ai') renderAiAdvisor();
    renderCompassBelow();
  }

  async function loadAll(forceRebuild = false) {
    const f = filters();
    try {
      if (!ITEMS.length || forceRebuild) {
        const s = await api(forceRebuild ? 'rebuild' : 'summary');
        fillFilterLists(s);
        // Hydrate persisted MySQL column prefs & templates if saved
        if (s.prefs && !window.__uslPrefsLoaded) {
          window.__uslPrefsLoaded = true;
          if (s.prefs.hidden_by_tab) {
            if (Array.isArray(s.prefs.hidden_by_tab.bal)) HIDDEN_BY_TAB.bal = new Set(s.prefs.hidden_by_tab.bal);
            if (Array.isArray(s.prefs.hidden_by_tab.values)) HIDDEN_BY_TAB.values = new Set(s.prefs.hidden_by_tab.values);
            try { localStorage.setItem('usl_hidden_cols_v2', JSON.stringify(s.prefs.hidden_by_tab)); } catch (e) {}
          }
          if (Array.isArray(s.prefs.templates) && s.prefs.templates.length) {
            try { localStorage.setItem(TPL_KEY, JSON.stringify(s.prefs.templates)); } catch (e) {}
            renderTemplatesBar();
          }
        }
        // Apply URL deep-link params (?item=&wh=&cat=&rep=) on first load
        if (!window.__uslUrlApplied) {
          window.__uslUrlApplied = true;
          const up = new URLSearchParams(location.search);
          if (up.get('cat')) $('usl-cat').value = up.get('cat');
          if (up.get('item')) $('usl-item').value = up.get('item');
          if (up.get('wh')) $('usl-wh').value = up.get('wh');
          if (up.get('rep')) {
            REPORT = up.get('rep');
            document.querySelectorAll('#usl-dock .usl-dock-btn').forEach(b => b.classList.toggle('on', b.dataset.rep === REPORT));
          }
        }
      }
      const [balRes, anaRes] = await Promise.all([
        api('balances', { item: f.item, wh: f.wh, cat: f.cat, from: f.from, to: f.to }),
        api('analytics', { item: f.item, wh: f.wh, cat: f.cat, from: f.from, to: f.to })
      ]);
      LAST_BAL = balRes.rows || [];
      LAST_ANA = anaRes.analytics;
      renderKpis(LAST_ANA.totals, LAST_BAL.length);
      await renderActiveView();
    } catch (e) {
      $('usl-table').innerHTML = `<tr><td class="neg" style="padding:20px">تعذّر تحميل السجل الموحد: ${esc(e.message)}</td></tr>`;
    }
  }

  // ---------- Event Wiring ----------
  document.addEventListener('change', e => {
    if (e.target.classList.contains('usl-row-unit')) {
      ROW_UNITS[e.target.dataset.rk] = e.target.value;
      renderActiveView();
    }
  });

  const ctxBg = $('usl-ctx-bg'), ctx = $('usl-ctx');
  document.addEventListener('contextmenu', e => {
    const docTr = e.target.closest('tr[data-doc-url]');
    if (docTr && !e.target.closest('td.rc')) {
      const du = docTr.getAttribute('data-doc-url');
      if (du) {
        e.preventDefault(); e.stopPropagation();
        let dBg = $('usl-doc-ctx-bg');
        if (!dBg) {
          dBg = document.createElement('div');
          dBg.id = 'usl-doc-ctx-bg';
          dBg.className = 'usl-ctx-bg';
          dBg.innerHTML = `<div class="usl-ctx"><div class="usl-ctx-hdr"><span id="usl-doc-ctx-hdr">📌 خيارات السند</span><button type="button" class="usl-btn" id="usl-doc-ctx-close" style="height:28px;padding:0 8px;font-size:.74rem">✖</button></div><div id="usl-doc-ctx-body"></div></div>`;
          document.body.appendChild(dBg);
          $('usl-doc-ctx-close').addEventListener('click', () => dBg.classList.remove('open'));
          dBg.addEventListener('click', ev => { if (ev.target === dBg) dBg.classList.remove('open'); });
        }
        const dlbl = docTr.getAttribute('data-doc-lbl') || 'السند الأصلي';
        const itId = docTr.getAttribute('data-item-id') || '';
        $('usl-doc-ctx-hdr').textContent = `📌 ${dlbl}`;
        $('usl-doc-ctx-body').innerHTML =
          `<a class="act" href="${esc(du)}" target="_blank" rel="noopener" style="text-decoration:none;box-sizing:border-box;background:linear-gradient(135deg,#0f766e,#0d9488);color:#fff;border-color:#2dd4bf;font-weight:900">📄 الذهاب إلى أصل السند: ${esc(dlbl)}</a>` +
          (itId ? `<a class="act" href="item-register-report.php?item=${encodeURIComponent(itId)}" target="_blank" rel="noopener" style="text-decoration:none;box-sizing:border-box">📑 فتح سجل الأصناف لهذا الصنف</a>` : '');
        $('usl-doc-ctx-body').querySelectorAll('a.act').forEach(a => a.addEventListener('click', () => dBg.classList.remove('open')));
        dBg.classList.add('open');
        return;
      }
    }
    const cell = e.target.closest('td.rc, tr.rc');
    if (!cell || !cell.closest('#usl-print-area')) return;
    e.preventDefault(); e.stopPropagation();
    CTX_TARGET = { item: cell.dataset.item || '', wh: cell.dataset.wh || '', mode: cell.dataset.mode || 'all' };
    const itN = CTX_TARGET.item && ITEM_MAP[CTX_TARGET.item] ? ITEM_MAP[CTX_TARGET.item].name : (CTX_TARGET.wh ? whName(CTX_TARGET.wh) : 'الخلية');
    $('usl-ctx-hdr').textContent = `📌 ${itN} — ${whName(CTX_TARGET.wh)}`;
    ctxBg.classList.add('open');
  }, true);

  // Interactive Audit Review: Single-click on any numeric cell (.aud) enlarges & highlights it for auditing
  document.addEventListener('click', e => {
    const td = e.target.closest('td.aud');
    if (!td || !td.closest('#usl-print-area')) return;
    if (e.target.closest('select,button,a,input')) return;
    td.classList.toggle('usl-audit-mark');
  });

  document.addEventListener('dblclick', e => {
    const cell = e.target.closest('td.rc');
    if (!cell || !cell.closest('#usl-print-area')) return;
    openDrill(cell.dataset.mode || 'all', cell.dataset.item || '', cell.dataset.wh || '');
  });

  $('usl-ctx-close').addEventListener('click', () => ctxBg.classList.remove('open'));
  ctxBg.addEventListener('click', e => { if (e.target === ctxBg) ctxBg.classList.remove('open'); });
  ctx.querySelectorAll('button.act').forEach(b => b.addEventListener('click', () => {
    ctxBg.classList.remove('open');
    if (!CTX_TARGET) return;
    const act = b.dataset.act;
    if (act === 'item_register') {
      const qs = new URLSearchParams();
      if (CTX_TARGET.item) qs.set('item', CTX_TARGET.item);
      if (CTX_TARGET.wh) qs.set('wh', CTX_TARGET.wh);
      const u = 'item-register-report.php' + (qs.toString() ? '?' + qs.toString() : '');
      const w = window.open(u, '_blank');
      if (!w) window.location.href = u;
      return;
    }
    if (act === 'drill') openDrill(CTX_TARGET.mode, CTX_TARGET.item, CTX_TARGET.wh, false);
    else if (act === 'speak') openDrill(CTX_TARGET.mode, CTX_TARGET.item, CTX_TARGET.wh, true);
    else if (act === 'item_all') openDrill('all', CTX_TARGET.item, '');
    else if (act === 'wh_all') openDrill('warehouse', '', CTX_TARGET.wh);
    else openDrill(act, CTX_TARGET.item, CTX_TARGET.wh);
  }));

  // Column Customizer Modal Wiring (per-tab: الأرصدة vs القيم)
  function renderColsModal() {
    const tk = activeColTab();
    $('usl-col-grid').innerHTML = BAL_COLS.map(([k, lbl]) =>
      `<label class="usl-col-chk"><input type="checkbox" data-col="${esc(k)}"${colShow(k, tk) ? ' checked' : ''}><span>${esc(lbl)}</span></label>`
    ).join('');
    $('usl-col-grid').querySelectorAll('input').forEach(inp => inp.addEventListener('change', () => {
      if (inp.checked) HIDDEN_BY_TAB[tk].delete(inp.dataset.col); else HIDDEN_BY_TAB[tk].add(inp.dataset.col);
      saveHiddenCols();
      if (REPORT === 'bal' || REPORT === 'values') renderBalancesTable();
    }));
  }
  $('usl-cols-btn').addEventListener('click', () => { renderColsModal(); $('usl-cols-status').style.display = 'none'; $('usl-cols-bg').classList.add('open'); });
  $('usl-cols-close').addEventListener('click', () => $('usl-cols-bg').classList.remove('open'));
  $('usl-cols-bg').addEventListener('click', e => { if (e.target === $('usl-cols-bg')) $('usl-cols-bg').classList.remove('open'); });
  $('usl-cols-all').addEventListener('click', () => { HIDDEN_BY_TAB[activeColTab()].clear(); saveHiddenCols(false); renderColsModal(); if (REPORT === 'bal' || REPORT === 'values') renderBalancesTable(); });
  $('usl-cols-save').addEventListener('click', () => {
    saveHiddenCols(true);
    if (REPORT === 'bal' || REPORT === 'values') renderBalancesTable();
    const st = $('usl-cols-status');
    st.textContent = '✅ تم حفظ تخصيص الأعمدة نهائياً في قاعدة البيانات والمتصفح!';
    st.style.display = 'block';
    setTimeout(() => { $('usl-cols-bg').classList.remove('open'); }, 650);
  });

  $('usl-m-close').addEventListener('click', () => { stopSpeech(); $('usl-modal-bg').classList.remove('open'); });
  $('usl-modal-bg').addEventListener('click', e => { if (e.target === $('usl-modal-bg')) { stopSpeech(); $('usl-modal-bg').classList.remove('open'); } });
  $('usl-m-speak')?.addEventListener('click', () => { if (LAST_DRILL) speakArabic(LAST_DRILL.guide_text, $('usl-m-speak')); });
  $('usl-m-xls')?.addEventListener('click', () => exportTableCsv($('usl-m-table'), `كشف_حركة_${Date.now()}.csv`));
  $('usl-m-print')?.addEventListener('click', () => printHtml($('usl-mtitle').textContent, $('usl-m-guide') ? $('usl-m-guide').innerHTML : '', $('usl-m-table').outerHTML));
  $('usl-m-wa').addEventListener('click', () => {
    if (!LAST_DRILL) return;
    const t = LAST_DRILL.totals;
    const msg = `📒 *${LAST_DRILL.title}*\n📦 الصنف: ${LAST_DRILL.item_name} | 🏭 المخزن: ${LAST_DRILL.warehouse_name}\n🧠 ${LAST_DRILL.guide_text}\n━━━━━━━━━━\n• الوارد: ${num(t.in_base)} | الصادر: ${num(t.out_base)}\n• الفعلي: ${num(t.actual_base)} | المحجوز: ${num(t.reserved_base)}\n• قيد الاستلام: ${num(t.pending_in_base)} | المتاح: ${num(t.available_base)}\n• القيمة: ${money(t.total_value_sdg)}`;
    window.open('https://wa.me/?text=' + encodeURIComponent(msg), '_blank');
  });
  $('usl-wa').addEventListener('click', () => {
    if (!LAST_ANA) return;
    const t = LAST_ANA.totals;
    const msg = `📒 *ملخص سجل الحركة الموحد للمخزون*\n💰 قيمة المخزون (تكلفة): ${money(t.cost_value)}\n🏷️ القيمة السوقية: ${money(t.market_value)} (الربح المتوقع: ${money(t.expected_profit)})\n📦 الفعلي: ${num(t.actual_base)} | 🚚 قيد الاستلام: ${num(t.pending_in_base)}\n🔒 المحجوز: ${num(t.reserved_base)} | ✅ المتاح: ${num(t.available_base)}\n🔮 التمويل المقترح لحد الطلب: ${money(t.cash_needed_sdg || 0)} | 🛡️ تنبيهات: ${t.risks_count}`;
    window.open('https://wa.me/?text=' + encodeURIComponent(msg), '_blank');
  });
  document.querySelectorAll('#usl-mtabs .usl-mtab').forEach(b => b.addEventListener('click', () => openDrill(b.dataset.m, DRILL_STATE.item, DRILL_STATE.wh)));

  $('usl-cur-toggle').addEventListener('click', () => {
    CURRENCY = CURRENCY === 'SDG' ? 'USD' : 'SDG';
    $('usl-cur-toggle').textContent = CURRENCY === 'USD' ? '💱 دولار ($) ⇄ ج.س' : '💱 ج.س ⇄ $';
    if (LAST_ANA) renderKpis(LAST_ANA.totals, LAST_BAL.length);
    renderActiveView();
  });
  $('usl-reload').addEventListener('click', () => loadAll(true));
  $('usl-reset').addEventListener('click', () => {
    ['usl-search', 'usl-cat', 'usl-item', 'usl-wh', 'usl-from', 'usl-to'].forEach(id => $(id).value = '');
    $('usl-unit').value = '__base'; ROW_UNITS = {}; loadAll();
  });
  $('usl-print').addEventListener('click', () => {
    const activeTbl = !$('usl-table-box').classList.contains('usl-hidden') ? $('usl-table').outerHTML : $('usl-visual-stage').innerHTML;
    printHtml('سجل الحركة الموحد للمخزون — تقرير شامل', '', activeTbl);
  });
  $('usl-excel').addEventListener('click', () => {
    const tbl = !$('usl-table-box').classList.contains('usl-hidden') ? $('usl-table') : $('usl-visual-stage').querySelector('table');
    exportTableCsv(tbl, `سجل_المخزون_الموحد_${REPORT}.csv`);
  });
  document.querySelectorAll('#usl-dock .usl-dock-btn').forEach(b => b.addEventListener('click', () => switchRep(b.dataset.rep)));
  ['usl-cat', 'usl-item', 'usl-wh', 'usl-from', 'usl-to'].forEach(id => $(id).addEventListener('change', () => loadAll()));
  $('usl-unit').addEventListener('change', () => { ROW_UNITS = {}; renderActiveView(); });
  $('usl-search').addEventListener('input', () => renderActiveView());

  // ---------- Saved Custom Report Templates (1-Click Preset Buttons Above Bottom Dock) ----------
  const TPL_KEY = 'usl_saved_templates_v1';
  const DEFAULT_TPLS = [
    { id: 'def_steel', name: '📌 مخزون الحديد والسيخ', rep: 'bal', cat: 'حديد وسيخ', item: '', wh: '', unit: '__base', cur: 'SDG', hidden: ['last'] },
    { id: 'def_res', name: '🔒 متابعة المحجوز والمتاح', rep: 'bal', cat: '', item: '', wh: '', unit: '__base', cur: 'SDG', hidden: ['in', 'out', 'ucost', 'mval', 'margin', 'last'] },
    { id: 'def_usd', name: '💵 التقييم بالدولار ($)', rep: 'val', cat: '', item: '', wh: '', unit: '__base', cur: 'USD', hidden: [] }
  ];
  let ACTIVE_TPL = '';
  function getTemplates() {
    try { const raw = localStorage.getItem(TPL_KEY); if (raw) return JSON.parse(raw); } catch (e) {}
    return DEFAULT_TPLS.slice();
  }
  function saveTemplates(list) {
    try { localStorage.setItem(TPL_KEY, JSON.stringify(list)); } catch (e) {}
    saveHiddenCols(true);
  }
  function renderTemplatesBar() {
    const list = getTemplates();
    $('usl-tpl-list').innerHTML = list.map(t =>
      `<button class="usl-tpl-pill${ACTIVE_TPL === t.id ? ' on' : ''}" data-tid="${esc(t.id)}" title="تطبيق النموذج: ${esc(t.name)}"><span>${esc(t.name)}</span><span class="usl-tpl-del" data-del="${esc(t.id)}" title="حذف النموذج">✕</span></button>`
    ).join('');
    $('usl-tpl-list').querySelectorAll('.usl-tpl-pill').forEach(btn => btn.addEventListener('click', e => {
      if (e.target.dataset.del) {
        e.stopPropagation();
        const next = getTemplates().filter(x => x.id !== e.target.dataset.del);
        saveTemplates(next); if (ACTIVE_TPL === e.target.dataset.del) ACTIVE_TPL = '';
        renderTemplatesBar(); return;
      }
      const tpl = getTemplates().find(x => x.id === btn.dataset.tid);
      if (!tpl) return;
      ACTIVE_TPL = tpl.id;
      $('usl-cat').value = tpl.cat || '';
      $('usl-item').value = tpl.item || '';
      $('usl-wh').value = tpl.wh || '';
      $('usl-unit').value = tpl.unit || '__base';
      CURRENCY = tpl.cur || 'SDG';
      $('usl-cur-toggle').textContent = CURRENCY === 'USD' ? '💱 دولار ($) ⇄ ج.س' : '💱 ج.س ⇄ $';
      HIDDEN_BY_TAB[tpl.rep === 'values' ? 'values' : 'bal'] = new Set(tpl.hidden || []);
      saveHiddenCols();
      REPORT = tpl.rep || 'bal';
      document.querySelectorAll('#usl-dock .usl-dock-btn').forEach(b => b.classList.toggle('on', b.dataset.rep === REPORT));
      renderTemplatesBar();
      loadAll();
    }));
  }
  function openTplBuilder() {
    $('usl-tpl-name').value = '';
    $('usl-tpl-rep').value = REPORT;
    $('usl-tpl-cat').innerHTML = $('usl-cat').innerHTML; $('usl-tpl-cat').value = $('usl-cat').value;
    $('usl-tpl-wh').innerHTML = $('usl-wh').innerHTML; $('usl-tpl-wh').value = $('usl-wh').value;
    $('usl-tpl-item').innerHTML = $('usl-item').innerHTML; $('usl-tpl-item').value = $('usl-item').value;
    $('usl-tpl-unit').innerHTML = $('usl-unit').innerHTML; $('usl-tpl-unit').value = $('usl-unit').value;
    $('usl-tpl-cur').value = CURRENCY;
    $('usl-tpl-cols').innerHTML = BAL_COLS.map(([k, lbl]) =>
      `<label class="usl-col-chk"><input type="checkbox" data-tcol="${esc(k)}"${colShow(k) ? ' checked' : ''}><span>${esc(lbl)}</span></label>`
    ).join('');
    $('usl-tpl-bg').classList.add('open');
    setTimeout(() => $('usl-tpl-name').focus(), 80);
  }
  $('usl-tpl-new').addEventListener('click', openTplBuilder);
  $('usl-tpl-close').addEventListener('click', () => $('usl-tpl-bg').classList.remove('open'));
  $('usl-tpl-bg').addEventListener('click', e => { if (e.target === $('usl-tpl-bg')) $('usl-tpl-bg').classList.remove('open'); });
  $('usl-tpl-save').addEventListener('click', () => {
    const name = $('usl-tpl-name').value.trim();
    if (!name) { alert('يرجى كتابة اسم لنموذج التقرير أولاً'); $('usl-tpl-name').focus(); return; }
    const hidden = [];
    $('usl-tpl-cols').querySelectorAll('input').forEach(i => { if (!i.checked) hidden.push(i.dataset.tcol); });
    const list = getTemplates();
    const tpl = {
      id: 'tpl_' + Date.now(), name, rep: $('usl-tpl-rep').value,
      cat: $('usl-tpl-cat').value, wh: $('usl-tpl-wh').value, item: $('usl-tpl-item').value,
      unit: $('usl-tpl-unit').value, cur: $('usl-tpl-cur').value, hidden
    };
    list.push(tpl); saveTemplates(list); ACTIVE_TPL = tpl.id;
    $('usl-tpl-bg').classList.remove('open');
    renderTemplatesBar();
  });

  renderTemplatesBar();
  loadAll();
  if (typeof BroadcastChannel !== 'undefined') {
    try {
      const bc = new BroadcastChannel('erp_live_sync');
      bc.onmessage = (ev) => {
        const t = ev && ev.data && ev.data.type;
        if (t === 'ledger_rebuilt' || t === 'grn_saved' || t === 'gdn_saved' || t === 'invoice_saved') loadAll();
      };
    } catch (_) {}
  }
  document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') loadAll(); });
})();
