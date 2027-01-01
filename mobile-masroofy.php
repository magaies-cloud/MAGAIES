<?php
if (file_exists(__DIR__ . '/db_bridge.php')) require_once __DIR__ . '/db_bridge.php';
if (file_exists(__DIR__ . '/mobile_auth_guard.php')) require_once __DIR__ . '/mobile_auth_guard.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (function_exists('requireMobileAuth')) requireMobileAuth($pdo, false);
$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo) : 0;
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>مصروفي — عجلة المصروفات والموازنات والمحافظ المشتركة | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:80px}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:36px;height:36px;border-radius:11px;background:linear-gradient(135deg,#ec4899,#f59e0b);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:0 0 14px rgba(236,72,153,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.8rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.nav5{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav5::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#db2777,#f59e0b);color:#fff;border-color:#fbcfe8}
.wrap{max-width:1100px;margin:0 auto;padding:12px;display:grid;gap:12px}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px}
.kbox{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:16px;padding:10px 12px;display:grid;gap:3px}
.kl{font-size:.74rem;color:var(--mut)}.kv{font-size:1.22rem;font-family:monospace}
.card{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:18px;padding:14px;display:grid;gap:10px}
.wheel-grid{display:grid;grid-template-columns:1fr;gap:14px;align-items:center}
@media(min-width:820px){.wheel-grid{grid-template-columns:280px 1fr}}
.cats8{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:8px}
.cbtn{background:var(--card2);border:var(--bw) solid var(--bdr);border-radius:14px;padding:10px;cursor:pointer;text-align:right;display:grid;gap:4px}
.cbtn.sel{border-color:#f59e0b;box-shadow:0 0 12px rgba(245,158,11,.35)}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.row3{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
@media(max-width:600px){.row3{grid-template-columns:1fr}}
label{font-size:.74rem;color:var(--mut);display:block;margin-bottom:3px}
input,select{width:100%;background:var(--inp);color:var(--txt);border:var(--bw) solid var(--bdr);border-radius:11px;padding:9px 10px;font-size:.9rem;font-weight:900}
.btn{width:100%;border:none;border-radius:13px;padding:12px;font-size:.95rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px}
.b-pink{background:linear-gradient(135deg,#db2777,#9d174d);color:#fff}
.b-ok{background:linear-gradient(135deg,#10b981,#047857);color:#fff}
.b-gold{background:linear-gradient(135deg,#f59e0b,#b45309);color:#fff}
.item{background:var(--card2);border:1.6px solid var(--bdr);border-radius:14px;padding:10px 12px;display:grid;gap:5px}
.itop{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
.imeta{font-size:.74rem;color:var(--mut);display:flex;gap:10px;flex-wrap:wrap}
.bar{height:8px;border-radius:999px;background:rgba(148,163,184,.2);overflow:hidden}
@media print{.hdr,.nav5,.no-print{display:none!important}body{background:#fff;color:#000}.card,.item,.kbox{border:1px solid #000;background:#fff;color:#000}}
</style>
</head>
<body>
<header class="hdr">
  <div class="brand">
    <div class="gem">👛</div>
    <div>
      <div style="font-size:1.05rem">مصروفي — عجلة المصروفات والموازنات والمحافظ المشتركة</div>
      <div style="font-size:.71rem;color:var(--mut)">عجلة Monefy بلمستين • موازنات 1Money بترحيل الفائض • تقويم Cashew • محافظ Spendee • دفتر PDF Passbook</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <input type="month" id="fltMonth" value="<?php echo date('Y-m'); ?>" onchange="loadMasroofy()" style="width:auto;padding:5px 8px;font-size:.8rem">
    <button type="button" class="ibtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <a class="ibtn" href="vouchers-hub.php">💰 المعاملات المالية</a>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<nav class="nav5">
  <button type="button" class="ntab on" id="tb-wheel" onclick="showTab('wheel')">🍩 عجلة التسجيل بلمستين + مسح AI</button>
  <button type="button" class="ntab" id="tb-budgets" onclick="showTab('budgets')">🎯 سقوف الموازنات وترحيل الفائض</button>
  <button type="button" class="ntab" id="tb-wallets" onclick="showTab('wallets')">👥 المحافظ المشتركة ومراكز الكلفة</button>
  <button type="button" class="ntab" id="tb-cal" onclick="showTab('cal')">📅 تقويم الإنفاق والالتزامات الدورية</button>
  <button type="button" class="ntab" id="tb-passbook" onclick="showTab('passbook')">📖 دفتر الكشف PDF Passbook وإكسل</button>
</nav>

<main class="wrap">
  <section class="kpis">
    <div class="kbox" style="border-color:#ef4444"><div class="kl">📤 إجمالي مصروفات الشهر</div><div class="kv" id="kExp" style="color:var(--err)">0</div></div>
    <div class="kbox" style="border-color:#10b981"><div class="kl">📥 تغذيات المحافظ والإيرادات</div><div class="kv" id="kInc" style="color:var(--ok)">0</div></div>
    <div class="kbox" style="border-color:#38bdf8"><div class="kl">⚖️ صافي الرصيد المتبقي</div><div class="kv" id="kNet">0</div></div>
    <div class="kbox" style="border-color:#f59e0b"><div class="kl">🎯 سقف الموازنة المعتمد للشهر</div><div class="kv" id="kCap" style="color:var(--gold)">0</div></div>
  </section>

  <!-- TAB 1: MONEFY 2-TAP WHEEL + SPENDEE AI OCR -->
  <section id="pane-wheel" class="card">
    <div class="wheel-grid">
      <div style="text-align:center" id="svgWheelBox"></div>
      <div class="cats8" id="catTiles"></div>
    </div>

    <div style="border-top:1.5px solid var(--bdr);padding-top:10px;display:grid;gap:8px" class="no-print">
      <div class="row3">
        <div><label>النوع</label><select id="inKind"><option value="expense">➖ تسجيل مصروف فوري</option><option value="income">➕ تغذية محفظة / إيراد</option></select></div>
        <div><label>💵 المبلغ</label><input id="inAmt" type="number" step="0.01" placeholder="0.00"></div>
        <div><label>📷 أو مسح فاتورة مصروف بالذكاء الاصطناعي</label><input type="file" accept="image/*" onchange="scanExpenseReceipt(this.files[0])"></div>
      </div>
      <div class="row3">
        <div><label>👥 المحفظة المشتركة (Spendee Wallet)</label><input id="inWallet" list="wlList" value="محفظة الإدارة العامة"><datalist id="wlList"><option value="محفظة الإدارة العامة"><option value="محفظة التشغيل والفرع الرئيسي"><option value="محفظة الترحيل والوقود"><option value="محفظة المشتريات النثرية"></datalist></div>
        <div><label>🏢 مركز الكلفة / الفرع</label><input id="inCC" value="الفرع الرئيسي"></div>
        <div><label>📅 التاريخ</label><input id="inDate" type="date" value="<?php echo date('Y-m-d'); ?>"></div>
      </div>
      <div class="row3">
        <div><label>👤 المستفيد / المورد</label><input id="inPayee" placeholder="لمن دُفع المبلغ؟"></div>
        <div><label>📝 البيان</label><input id="inNotes" placeholder="تفاصيل المصروف"></div>
        <div><label>🔄 التزام دوري متكرر؟ (Cashew)</label><select id="inRecur"><option value="0">لا (مرة واحدة)</option><option value="monthly">شهري ثابت (إيجار/رواتب/اشتراك)</option><option value="weekly">أسبوعي متكرر</option></select></div>
      </div>
      <button type="button" class="btn b-pink" onclick="submitExpense()">✓ تسجيل فوري في «مصروفي» ومركز الكلفة</button>
    </div>
  </section>

  <!-- TAB 2: 1MONEY BUDGETS & ROLLOVER -->
  <section id="pane-budgets" class="card" style="display:none">
    <div style="font-size:.96rem">🎯 ضبط سقوف الموازنات الشهرية وترحيل الفائض (1Money Rollover Engine)</div>
    <div class="row3">
      <div><label>البند</label><select id="bgCat"></select></div>
      <div><label>السقف الشهري (ج.س)</label><input id="bgLim" type="number" placeholder="0.00"></div>
      <div><label>فائض مرحّل من الشهر السابق</label><input id="bgCarry" type="number" value="0"></div>
    </div>
    <button type="button" class="btn b-gold" onclick="saveBudget()">💾 حفظ سقف الموازنة وتفعيل التنبيه عند 80% و100%</button>
    <div id="budgetBars" style="display:grid;gap:8px"></div>
  </section>

  <!-- TAB 3: SPENDEE SHARED WALLETS -->
  <section id="pane-wallets" class="card" style="display:none">
    <div style="font-size:.96rem">👥 المحافظ المشتركة للأقسام والفروع والترحيل الجماعي للأستاذ العام</div>
    <button type="button" class="btn b-ok" onclick="postMonthToGL()">🏛️ ترحيل وقفل مصروفات الشهر في الحسابات والأستاذ العام بختم حوكمة</button>
    <div id="glMsg" style="font-size:.84rem;color:var(--ok)"></div>
    <div id="walletsBox" style="display:grid;gap:8px"></div>
  </section>

  <!-- TAB 4: CASHEW CALENDAR & RECURRING BILLS -->
  <section id="pane-cal" class="card" style="display:none">
    <div style="font-size:.96rem">🔄 الالتزامات والفواتير الدورية الثابتة القادمة (Cashew Subscriptions & Rent)</div>
    <div id="recurBox" style="display:grid;gap:7px"></div>
    <div style="font-size:.96rem;margin-top:8px">📅 تقويم الإنفاق اليومي للشهر المختار</div>
    <div id="calBox" class="cats8"></div>
  </section>

  <!-- TAB 5: DAY-TO-DAY EXPENSES PDF PASSBOOK & EXCEL -->
  <section id="pane-passbook" class="card" style="display:block">
    <div class="itop">
      <span>📖 دفتر كشف المصروفات الرسمي (Day-to-Day Passbook)</span>
      <div style="display:flex;gap:6px" class="no-print">
        <button type="button" class="ibtn" onclick="window.print()">🖨️ طباعة / حفظ PDF Passbook</button>
        <button type="button" class="ibtn" onclick="exportMasroofyCsv()">📥 تصدير Excel/CSV</button>
      </div>
    </div>
    <div id="passbookRows" style="display:grid;gap:7px"></div>
  </section>
</main>

<script>
const TID = <?php echo (int)$activeTid; ?>;
let FX = 2600, CUR = 'SDG', SEL_CAT = 'fuel_freight', CACHED_ENTRIES = [], WHEEL = [];

function fmt(n) { return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); }
function money(sdg) { return CUR === 'USD' ? ('$' + fmt(sdg / FX)) : (fmt(sdg) + ' ج.س'); }
function toggleMode() { const n = document.documentElement.getAttribute('data-mode') === 'light' ? 'dark' : 'light'; document.documentElement.setAttribute('data-mode', n); localStorage.setItem('magaies_takeed_mode', n); }
function toggleCur() { CUR = (CUR === 'SDG') ? 'USD' : 'SDG'; loadMasroofy(); }
function showTab(t) {
  ['wheel','budgets','wallets','cal','passbook'].forEach(k => {
    document.getElementById('pane-' + k).style.display = (k === t || (t === 'wheel' && k === 'passbook')) ? 'grid' : 'none';
    document.getElementById('tb-' + k).classList.toggle('on', k === t);
  });
}

function buildDonutSvg(items, total) {
  let acc = 0; const r = 74, c = 2 * Math.PI * r;
  const segs = items.filter(x => x.spent > 0).map(x => {
    const pct = total > 0 ? (x.spent / total) : 0;
    const len = pct * c;
    const s = `<circle cx="100" cy="100" r="${r}" fill="transparent" stroke="${x.color}" stroke-width="26" stroke-dasharray="${len} ${c - len}" stroke-dashoffset="${-acc}" style="cursor:pointer" onclick="SEL_CAT='${x.key}';renderWheelAndTiles()"/>`;
    acc += len;
    return s;
  }).join('');
  return `<svg width="210" height="210" viewBox="0 0 200 200" style="margin:0 auto;display:block"><circle cx="100" cy="100" r="${r}" fill="transparent" stroke="rgba(148,163,184,.18)" stroke-width="26"/><g transform="rotate(-90 100 100)">${segs}</g><text x="100" y="96" text-anchor="middle" fill="currentColor" font-size="13" font-weight="900">إجمالي الصرف</text><text x="100" y="116" text-anchor="middle" fill="#ef4444" font-size="14" font-family="monospace" font-weight="900">${money(total)}</text></svg>`;
}

function renderWheelAndTiles() {
  const tot = WHEEL.reduce((a, b) => a + b.spent, 0);
  document.getElementById('svgWheelBox').innerHTML = buildDonutSvg(WHEEL, tot);
  document.getElementById('catTiles').innerHTML = WHEEL.map(c => `<button type="button" class="cbtn ${SEL_CAT === c.key ? 'sel' : ''}" onclick="SEL_CAT='${c.key}';renderWheelAndTiles();document.getElementById('inAmt').focus()">
    <div style="display:flex;justify-content:space-between;align-items:center"><span style="color:${c.color}">● ${c.label}</span><small style="color:var(--mut)">${tot > 0 ? Math.round(c.spent / tot * 100) : 0}%</small></div>
    <div style="font-family:monospace;font-size:.98rem">${money(c.spent)}</div>
    ${c.effective_cap > 0 ? `<div class="bar"><div style="height:100%;width:${Math.min(100, c.usage_pct)}%;background:${c.alert_level==='over_100'?'#ef4444':(c.alert_level==='warn_80'?'#f59e0b':c.color)}"></div></div>` : ''}
  </button>`).join('');
}

async function scanExpenseReceipt(file) {
  if (!file) return;
  const rd = new FileReader();
  rd.onload = async () => {
    try {
      const r = await fetch('api/ocr-financial.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ image: rd.result }) });
      const j = await r.json();
      const d = j.data || j || {};
      if (d.amount || d.total) document.getElementById('inAmt').value = parseFloat(String(d.amount || d.total).replace(/,/g, '')) || '';
      if (d.sender_name || d.beneficiary_name) document.getElementById('inPayee').value = d.beneficiary_name || d.sender_name || '';
      document.getElementById('inNotes').value = 'ممسوح بالذكاء الاصطناعي ' + (d.reference_number || '');
    } catch (e) {}
  };
  rd.readAsDataURL(file);
}

async function submitExpense() {
  const rec = document.getElementById('inRecur').value;
  const r = await fetch('api/masroofy_engine.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'add_entry',
      entry_kind: document.getElementById('inKind').value,
      category_key: SEL_CAT,
      amount_sdg: document.getElementById('inAmt').value,
      wallet_name: document.getElementById('inWallet').value.trim(),
      cost_center: document.getElementById('inCC').value.trim(),
      entry_date: document.getElementById('inDate').value,
      payee_name: document.getElementById('inPayee').value.trim(),
      notes: document.getElementById('inNotes').value.trim(),
      is_recurring: rec !== '0',
      recur_cycle: rec !== '0' ? rec : null
    })
  });
  const j = await r.json();
  if (j.success) { document.getElementById('inAmt').value = ''; document.getElementById('inNotes').value = ''; loadMasroofy(); }
}

async function saveBudget() {
  await fetch('api/masroofy_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'save_budget', category_key: document.getElementById('bgCat').value, monthly_limit_sdg: document.getElementById('bgLim').value, rollover_enabled: 1, rollover_carry_sdg: document.getElementById('bgCarry').value }) });
  loadMasroofy();
}
async function postMonthToGL() {
  const r = await fetch('api/masroofy_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'post_month_to_gl', month: document.getElementById('fltMonth').value }) });
  const j = await r.json();
  if (j.success) { document.getElementById('glMsg').textContent = '✅ تم ترحيل (' + j.posted_count + ') حركة بإجمالي (' + money(j.posted_sum) + ') للأستاذ العام • ختم الحوكمة #' + j.seal; loadMasroofy(); }
}

function exportMasroofyCsv() {
  if (!CACHED_ENTRIES.length) return;
  const rows = [['التاريخ','النوع','التصنيف','المحفظة','مركز الكلفة','المبلغ','المستفيد','البيان']].concat(CACHED_ENTRIES.map(e => [e.entry_date, e.entry_kind, e.category_label, e.wallet_name, e.cost_center, e.amount_sdg, e.payee_name || '', e.notes || '']));
  const csv = '\uFEFF' + rows.map(r => r.map(v => '"' + String(v ?? '').replace(/"/g, '""') + '"').join(',')).join('\n');
  const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })); a.download = 'masroofy_passbook.csv'; a.click();
}

async function loadMasroofy() {
  const m = document.getElementById('fltMonth').value;
  const r = await fetch('api/masroofy_engine.php?action=bootstrap&month=' + encodeURIComponent(m));
  const j = await r.json();
  if (!j.success) return;
  FX = j.fx_rate || 2600; WHEEL = j.wheel_categories || []; CACHED_ENTRIES = j.entries || [];
  const s = j.summary || {};
  document.getElementById('kExp').textContent = money(s.total_expense || 0);
  document.getElementById('kInc').textContent = money(s.total_income || 0);
  document.getElementById('kNet').textContent = money(s.net_balance || 0);
  document.getElementById('kCap').textContent = money(s.total_budget_cap || 0);

  renderWheelAndTiles();
  document.getElementById('bgCat').innerHTML = WHEEL.map(c => `<option value="${c.key}">${c.label}</option>`).join('');
  document.getElementById('budgetBars').innerHTML = WHEEL.map(c => `<div class="item"><div class="itop"><span>● ${c.label}</span><b>${money(c.spent)} / ${money(c.effective_cap)} (${c.usage_pct}%)</b></div><div class="bar"><div style="height:100%;width:${Math.min(100,c.usage_pct)}%;background:${c.alert_level==='over_100'?'#ef4444':(c.alert_level==='warn_80'?'#f59e0b':c.color)}"></div></div></div>`).join('');
  document.getElementById('walletsBox').innerHTML = (j.shared_wallets || []).map(w => `<div class="item"><div class="itop"><span>👥 ${w.wallet} (${w.count} حركة)</span><b style="color:var(--err)">صرف: ${money(w.expense)}</b></div><div class="imeta"><span>تغذية واردة: ${money(w.income)}</span><span>صافي المحفظة: ${money(w.income - w.expense)}</span></div></div>`).join('') || '<div style="color:var(--mut);font-size:.8rem">لا توجد محافظ مسجلة في هذا الشهر.</div>';
  document.getElementById('recurBox').innerHTML = (j.recurring_bills || []).map(rc => `<div class="item"><div class="itop"><span>🔄 ${rc.category_label}: ${rc.notes || rc.payee_name || '-'}</span><b>${money(rc.amount_sdg)}</b></div><div class="imeta"><span>الدورة: ${rc.recur_cycle}</span><span>الاستحقاق القادم: <b>${rc.next_due_date || '-'}</b></span></div></div>`).join('') || '<div style="color:var(--mut);font-size:.8rem">لا توجد التزامات دورية مجدولة حالياً.</div>';
  const days = j.calendar_days || {};
  document.getElementById('calBox').innerHTML = Object.keys(days).map(d => `<div class="cbtn"><div style="font-size:.76rem;color:var(--mut)">📅 ${d}</div><div style="font-family:monospace;color:var(--err)">${money(days[d])}</div></div>`).join('') || '<div style="color:var(--mut);font-size:.8rem">لا يوجد إنفاق مسجل في تقويم هذا الشهر.</div>';
  document.getElementById('passbookRows').innerHTML = CACHED_ENTRIES.map(e => `<div class="item"><div class="itop"><span>${e.entry_kind==='income'?'🟢 +':'🔴 -'} <b>${e.category_label}</b> — ${e.notes || e.payee_name || ''}</span><b style="font-family:monospace;color:${e.entry_kind==='income'?'var(--ok)':'var(--err)'}">${money(e.amount_sdg)}</b></div><div class="imeta"><span>📅 ${e.entry_date}</span><span>👥 ${e.wallet_name}</span><span>🏢 ${e.cost_center}</span><span>${Number(e.posted_to_gl)?'✅ مرحّل للأستاذ':'⏳ مسودة'}</span></div></div>`).join('') || '<div style="color:var(--mut);text-align:center;padding:12px">لا توجد قيود مصروفات في هذا الشهر — المس إحدى شرائح العجلة أعلاه للتسجيل في ثانيتين.</div>';
}

document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');
loadMasroofy();
</script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_12_31_v213" defer></script>
</body>
</html>
