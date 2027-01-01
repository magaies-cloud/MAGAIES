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
<title>سيولتي — شلالات السيولة وصافي الثروة والتنبؤ الذكي | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:36px;height:36px;border-radius:11px;background:linear-gradient(135deg,#0284c7,#10b981);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:0 0 14px rgba(2,132,199,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.8rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.wrap{max-width:1100px;margin:0 auto;padding:12px;display:grid;gap:12px}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px}
.kbox{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:16px;padding:10px 12px;display:grid;gap:3px}
.kl{font-size:.74rem;color:var(--mut)}.kv{font-size:1.2rem;font-family:monospace}
.card{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:18px;padding:14px;display:grid;gap:10px}
.row3{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
@media(max-width:600px){.row3{grid-template-columns:1fr}}
input,select{width:100%;background:var(--inp);color:var(--txt);border:var(--bw) solid var(--bdr);border-radius:11px;padding:9px 10px;font-size:.9rem;font-weight:900}
.btn{width:100%;border:none;border-radius:13px;padding:12px;font-size:.94rem;font-weight:900;cursor:pointer;background:linear-gradient(135deg,#0284c7,#047857);color:#fff}
.item{background:var(--card2);border:1.6px solid var(--bdr);border-radius:14px;padding:10px 12px;display:grid;gap:4px}
.itop{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
.bar{height:11px;border-radius:999px;background:rgba(148,163,184,.2);overflow:hidden}
</style>
</head>
<body>
<header class="hdr">
  <div class="brand">
    <div class="gem">💧</div>
    <div>
      <div style="font-size:1.05rem">سيولتي — شلالات السيولة والميزانية والتنبؤ الذكي</div>
      <div style="font-size:.71rem;color:var(--mut)">مخطط سانكي Monarch • نهر السيولة Toshl • ميزانية Bluecoins • تنبؤ Wallet 90 يوم • إيقاع Money Lover</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <button type="button" class="ibtn" onclick="PCT_ONLY=!PCT_ONLY;loadSiyolaty()">% نسب فقط</button>
    <button type="button" class="ibtn" onclick="cycleAnchor()" id="ancBtn">ج.س ⇄ $ ⇄ ذهب</button>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<main class="wrap">
  <!-- 1. MULTI-ANCHOR NET WORTH & LIQUIDITY STRIP -->
  <section class="kpis">
    <div class="kbox" style="border-color:#10b981"><div class="kl">💧 السيولة النقدية والبنكية الفورية</div><div class="kv" id="kLiq" style="color:var(--ok)">0</div></div>
    <div class="kbox" style="border-color:#8b5cf6"><div class="kl">📦 قيمة بضاعة «مخزني» الحالية</div><div class="kv" id="kInv">0</div></div>
    <div class="kbox" style="border-color:#f59e0b"><div class="kl">🤝 ديون وإشعارات لنا بالخارج</div><div class="kv" id="kAr" style="color:var(--gold)">0</div></div>
    <div class="kbox" style="border-color:#38bdf8"><div class="kl">👑 صافي الثروة الحقيقي (بعد الالتزامات)</div><div class="kv" id="kNw" style="color:#38bdf8">0</div></div>
  </section>

  <!-- 2. MONARCH SANKEY + TOSHL RIVER FLOW -->
  <section class="card">
    <div class="itop"><span>🌊 شلالات ونهر تدفق السيولة التفاعلي (Monarch Sankey & Toshl River)</span><small style="color:var(--mut)" id="paceBadge"></small></div>
    <div id="sankeySvg" style="width:100%;overflow-x:auto"></div>
  </section>

  <!-- 3. PROFESSOR EXCLUSIVE: PROFIT VS. CASH TRAP DETECTOR -->
  <section class="card">
    <div style="font-size:.96rem">🔍 كاشف فجوة (الربح الدفتري مقابل الكاش الفعلي في الخزنة — Bluecoins Engine)</div>
    <div id="gapBox" class="row3"></div>
  </section>

  <!-- 4. WALLET 30/60/90-DAY PREDICTIVE HORIZON & WHAT-IF DEAL SIMULATOR -->
  <section class="card">
    <div class="itop"><span>🔮 التنبؤ المستقبلي بالسيولة (30 / 60 / 90 يوماً) ومحاكي الصفقات (ماذا لو؟)</span></div>
    <div class="row3">
      <input id="whatIfInp" type="number" step="0.01" placeholder="محاكاة: ماذا لو اشتريت صفقة اليوم بمبلغ..." oninput="clearTimeout(window._syTm);window._syTm=setTimeout(loadSiyolaty,340)">
      <div class="item"><span style="font-size:.74rem;color:var(--mut)">بعد 30 يوماً</span><b class="kv" id="f30">0</b></div>
      <div class="item"><span style="font-size:.74rem;color:var(--mut)">بعد 60 / 90 يوماً</span><b class="kv" id="f6090">0</b></div>
    </div>
  </section>

  <!-- 5. DIRECT ENTRY OF LIQUID SAFES, FIXED ASSETS & UPCOMING OBLIGATIONS -->
  <section class="card">
    <div style="font-size:.95rem">➕ تسجيل أصل ثابت / سيولة افتتاحية / التزام مستقبلي للميزانية</div>
    <div class="row3">
      <select id="pType">
        <option value="liquid_cash">💧 رصيد سيولة جاهزة (خزنة/بنك)</option>
        <option value="fixed_asset">🏢 أصل ثابت (عقار/سيارة/معدات)</option>
        <option value="receivable_ar">📥 مديونية لنا عند الغير</option>
        <option value="payable_ap">📤 التزام / قرض علينا</option>
        <option value="planned_bill">📅 دفعة مستقبلية مخططة</option>
      </select>
      <input id="pTitle" placeholder="البيان (مثال: خزنة الإدارة / شيك إيجار)">
      <input id="pAmt" type="number" step="0.01" placeholder="المبلغ (ج.س)">
    </div>
    <button type="button" class="btn b-save" id="btnSubmit" onclick="addPos()">✓ حفظ في ميزانية «سيولتي» فوراً</button>
    <div id="posList" style="display:grid;gap:6px"></div>
  </section>

  <!-- 6. UNIFIED 30-DAY AI LIQUIDITY GAP RADAR (Cash + PDC + «طلب» COD + Projects) -->
  <section class="card" style="border-color:#0284c7">
    <div style="font-size:.95rem">📡 رادار توقع السيولة اليومي لـ 30 يوماً (شيكات PDC + عهد COD «طلب» + مستخلصات مشاريعي)</div>
    <div id="radar30Box" style="display:grid;gap:7px"></div>
  </section>
</main>

<script>
const TID = <?php echo (int)$activeTid; ?>;
let ANCHOR = 'SDG', PCT_ONLY = false, FX = 2600, GOLD_SDG = 221000;

function fmt(n) { return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); }
function valStr(sdg, baseForPct) {
  if (PCT_ONLY && baseForPct > 0) return Math.round((sdg / baseForPct) * 100) + '%';
  if (ANCHOR === 'USD') return '$' + fmt(sdg / FX);
  if (ANCHOR === 'GOLD') return fmt(sdg / Math.max(1, GOLD_SDG)) + ' جم ذهب';
  return fmt(sdg) + ' ج.س';
}
function cycleAnchor() { ANCHOR = ANCHOR === 'SDG' ? 'USD' : (ANCHOR === 'USD' ? 'GOLD' : 'SDG'); loadSiyolaty(); }
function toggleMode() { const n = document.documentElement.getAttribute('data-mode') === 'light' ? 'dark' : 'light'; document.documentElement.setAttribute('data-mode', n); localStorage.setItem('magaies_takeed_mode', n); }

function renderSankey(sr) {
  const rev = Math.max(1, sr.inflow_revenue || 0);
  const rows = [
    { lbl: 'تكلفة البضاعة (COGS)', v: sr.cogs_stream, c: '#38bdf8' },
    { lbl: 'مصروفات التشغيل (مصروفي)', v: sr.opex_stream, c: '#ef4444' },
    { lbl: 'التزامات قادمة محجوزة', v: sr.upcoming_reserved, c: '#f59e0b' },
    { lbl: 'صافي الفائض المحتجز', v: sr.retained_net, c: '#10b981' }
  ];
  document.getElementById('sankeySvg').innerHTML = rows.map(r => {
    const pct = Math.min(100, Math.round((r.v / rev) * 100));
    return `<div style="margin-bottom:8px"><div class="itop" style="font-size:.82rem"><span>● ${r.lbl}</span><b style="color:${r.c};font-family:monospace">${valStr(r.v, rev)} (${pct}%)</b></div><div class="bar"><div style="height:100%;width:${Math.max(4, pct)}%;background:${r.c}"></div></div></div>`;
  }).join('');
}

async function addPos() {
  const r = await fetch('api/siyolaty_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'add_position', pos_type: document.getElementById('pType').value, title: document.getElementById('pTitle').value, amount_sdg: document.getElementById('pAmt').value }) });
  const j = await r.json();
  if (j.success) { document.getElementById('pTitle').value = ''; document.getElementById('pAmt').value = ''; loadSiyolaty(); }
}
async function revPos(id) {
  if (window.runWith5SecUndo) {
    window.runWith5SecUndo('تم عكس البند بقيد عكسي', null, async () => {
      await fetch('api/siyolaty_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'reverse_position', id }) });
      loadSiyolaty();
    });
  }
}

async function loadSiyolaty() {
  const wi = parseFloat(document.getElementById('whatIfInp')?.value || '0') || 0;
  const r = await fetch('api/siyolaty_engine.php?action=bootstrap&what_if=' + encodeURIComponent(wi));
  const j = await r.json();
  if (!j.success) return;
  FX = j.fx_rate || 2600; GOLD_SDG = j.gold_gram_sdg || (85 * FX);
  const b = j.balance_sheet || {}, totA = Math.max(1, b.total_assets || 1);
  document.getElementById('kLiq').textContent = valStr(b.liquid_cash, totA);
  document.getElementById('kInv').textContent = valStr(b.inventory_value, totA);
  document.getElementById('kAr').textContent = valStr(b.receivables_ar, totA);
  document.getElementById('kNw').textContent = valStr(b.net_worth_sdg, totA);

  const pg = j.pacing_gauge || {};
  document.getElementById('paceBadge').textContent = '⏱ مضى ' + pg.time_elapsed_pct + '% من الشهر • استهلاك الموازنة: ' + pg.budget_used_pct + '%';
  renderSankey(j.sankey_river || {});

  const g = j.profit_vs_cash_detector || {};
  document.getElementById('gapBox').innerHTML = `
    <div class="item"><span class="kl">📈 الربح الدفتري للشهر</span><b class="kv" style="color:var(--ok)">${valStr(g.book_profit, totA)}</b></div>
    <div class="item"><span class="kl">💵 صافي النقد الفعلي الداخل</span><b class="kv" style="color:#38bdf8">${valStr(g.actual_cash_net, totA)}</b></div>
    <div class="item"><span class="kl">🔒 محبوس في المخزون والذمم</span><b class="kv" style="color:var(--gold)">${valStr(g.locked_in_inventory + g.locked_in_receivables, totA)}</b></div>`;

  const r30 = j.radar_30d;
  const rBox = document.getElementById('radar30Box');
  if (r30 && rBox) {
    rBox.innerHTML = `
      <div class="item" style="border-color:${r30.has_liquidity_gap?'#ef4444':'#10b981'}">
        <span>${r30.has_liquidity_gap ? ('🚨 فجوة سيولة متوقعة في اليوم ' + r30.first_gap_day + ' (' + r30.first_gap_date + ')') : '✅ لا توجد فجوة سيولة خلال الـ 30 يوماً القادمة'}</span>
        <b style="color:${r30.min_balance_30d_sdg<0?'#ef4444':'#10b981'}">أدنى رصيد: ${valStr(r30.min_balance_30d_sdg, totA)}</b>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:6px;font-size:.78rem">
        <div class="item"><span>شيكات PDC واردة:</span><b style="color:var(--ok)">+${valStr(r30.pdc_incoming_30d, totA)}</b></div>
        <div class="item"><span>شيكات PDC صادرة:</span><b style="color:var(--err)">-${valStr(r30.pdc_outgoing_30d, totA)}</b></div>
        <div class="item"><span>عهد COD «طلب»:</span><b style="color:#38bdf8">+${valStr(r30.store_cod_expected, totA)}</b></div>
        <div class="item"><span>مستخلصات مشاريعي:</span><b style="color:var(--gold)">+${valStr(r30.project_claims_expected, totA)}</b></div>
      </div>`;
  }

  const fh = j.forecast_horizon || {};
  document.getElementById('f30').textContent = valStr(fh.day_30_sdg, totA);
  document.getElementById('f30').style.color = fh.day_30_sdg < 0 ? 'var(--err)' : 'var(--ok)';
  document.getElementById('f6090').textContent = valStr(fh.day_60_sdg, totA) + ' / ' + valStr(fh.day_90_sdg, totA);

  document.getElementById('posList').innerHTML = (j.positions || []).map(p => `<div class="item"><div class="itop"><span>${p.title} <small style="color:var(--mut)">(${p.pos_type})</small></span><div><b style="font-family:monospace;margin-left:8px">${valStr(p.amount_sdg, totA)}</b><button class="ibtn" onclick="revPos(${p.id})">↩ عكس</button></div></div></div>`).join('');
}

document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');
loadSiyolaty();
</script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v217" defer></script>
</body>
</html>
