<?php
if (!headers_sent()) { header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); }
$page_title = 'سجل النقدية والبنوك والشيكات الموحد';
require_once __DIR__ . '/db_bridge.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="has-sidebar">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>سجل النقدية والبنوك والشيكات الموحد</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<link rel="stylesheet" href="css/theme.css?v=20261029_fast">
<link rel="stylesheet" href="css/components.css?v=20261029_fast">
<style>
:root{--tr-bg:#060c1a;--tr-card:#111c34;--tr-card2:#162442;--tr-inp:#0b1326;--tr-brd:#2c3e63;--tr-ink:#f8fafc;--tr-mut:#94a3b8;--tr-th:#0a1224;--tr-th-ink:#7dd3fc}
:root.light-theme,body.light-theme{--tr-bg:var(--lt-bg,#f6f3ee);--tr-card:var(--lt-card-1,#fff);--tr-card2:var(--lt-card-2,#f1ece3);--tr-inp:#fff;--tr-brd:var(--lt-border,#bfa888);--tr-ink:var(--lt-ink,#120500);--tr-mut:#57534e;--tr-th:var(--lt-hdr-2,#e5d8c3);--tr-th-ink:#120500}
.tr-wrap{padding:12px 16px 40px;font-family:'Cairo','Tajawal',sans-serif;color:var(--tr-ink);min-height:100vh}
.tr-top{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;background:var(--tr-card);border:2px solid var(--tr-brd);border-radius:14px;padding:10px 14px;margin-bottom:10px}
.tr-top h1{margin:0;font-size:1.15rem;font-weight:900;display:flex;align-items:center;gap:8px}
.tr-btns{display:flex;gap:7px;flex-wrap:wrap}
.tr-btn{padding:6px 12px;border-radius:10px;border:1.8px solid var(--tr-brd);background:var(--tr-card2);color:var(--tr-ink);font-family:inherit;font-weight:900;font-size:.81rem;cursor:pointer;display:inline-flex;align-items:center;gap:5px;text-decoration:none}
.tr-btn.on{background:#0284c7;border-color:#7dd3fc;color:#fff}
.tr-btn.cur{background:linear-gradient(135deg,#059669,#047857);border-color:#6ee7b7;color:#fff}
.tr-btn.prt{background:linear-gradient(135deg,#2563eb,#1d4ed8);border-color:#93c5fd;color:#fff}
.tr-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:9px;margin-bottom:12px}
@media(max-width:1100px){.tr-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
.tr-kpi{background:var(--tr-card);border:2px solid var(--kc,var(--tr-brd));border-radius:14px;padding:10px 12px}
.tr-kpi .kl{font-size:.72rem;font-weight:900;opacity:.85;display:block}
.tr-kpi .kv{font-size:1.12rem;font-weight:900;font-family:'Outfit','Cairo',sans-serif;display:block;margin-top:3px}
.tr-kpi .ks{font-size:.69rem;font-weight:800;color:var(--tr-mut);display:block;margin-top:2px}
.tr-flt{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;background:var(--tr-card2);border:2px solid var(--tr-brd);border-radius:14px;padding:10px 12px;margin-bottom:12px}
@media(max-width:950px){.tr-flt{grid-template-columns:repeat(2,minmax(0,1fr))}}
.tr-flt input,.tr-flt select{width:100%;height:38px;padding:4px 10px;border-radius:9px;border:1.6px solid var(--tr-brd);background:var(--tr-inp);color:var(--tr-ink);font-family:inherit;font-weight:800;font-size:.83rem;box-sizing:border-box}
.tr-box{overflow-x:auto;border:2.2px solid var(--tr-brd);border-radius:13px;background:var(--tr-card);margin-bottom:14px}
.tr-hdr{padding:9px 14px;background:var(--tr-th);color:var(--tr-th-ink);font-weight:900;border-bottom:2px solid var(--tr-brd);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
table.tr{width:100%;border-collapse:collapse;font-size:.81rem}
table.tr th{background:var(--tr-th);color:var(--tr-th-ink);padding:8px 7px;border-bottom:2px solid rgba(56,189,248,.55);border-left:1.5px solid rgba(125,211,252,.35);text-align:center;font-weight:900;white-space:nowrap}
table.tr td{padding:7px 7px;border-bottom:1.6px solid rgba(56,189,248,.3);border-left:1.5px solid rgba(125,211,252,.25);text-align:center;font-weight:800;color:var(--tr-ink);white-space:nowrap}
table.tr tbody tr:nth-child(odd) td{background:#070e1d}
table.tr tbody tr:nth-child(even) td{background:#162a47}
table.tr tbody tr:hover td{background:rgba(56,189,248,.16) !important}
:root.light-theme table.tr th,body.light-theme table.tr th{border-color:rgba(59,20,3,.45) !important;color:#120500 !important}
:root.light-theme table.tr td,body.light-theme table.tr td{border-color:rgba(59,20,3,.32) !important;color:#120500 !important}
:root.light-theme table.tr tbody tr:nth-child(odd) td{background:#ffffff !important}
:root.light-theme table.tr tbody tr:nth-child(even) td{background:#ecdcc4 !important}
table.tr td.nm{text-align:right;white-space:normal;font-weight:900}
.pill-g{display:inline-block;padding:2px 8px;border-radius:8px;font-size:.72rem;font-weight:900;background:rgba(16,185,129,.18);color:#34d399;border:1px solid #10b981}
@media print{.no-print,.tr-btns,.tr-flt{display:none !important}}
</style>
</head>
<body class="has-sidebar">
<?php include 'includes/header.php'; ?>
<div class="tr-wrap">
  <div class="tr-top">
    <h1><span>🏦</span> سجل النقدية والبنوك والشيكات الموحد (<code>1101</code> · <code>1102</code> · <code>1104</code> · <code>2102</code>) <span class="pill-g" id="tr-src">MySQL حي</span></h1>
    <div class="tr-btns no-print">
      <button class="tr-btn cur" id="btn-tr-cur" onclick="toggleCur()">💱 جنيه ⇄ دولار</button>
      <a class="tr-btn" href="master-data.php?tab=accounts">🌳 شجرة الحسابات</a>
      <a class="tr-btn" href="ar-ap-ledger.php">👥 سجل الذمم</a>
      <a class="tr-btn" href="checks-cycle.php">🧾 دورة الشيكات</a>
      <button class="tr-btn prt" onclick="window.print()">🖨️ طباعة</button>
    </div>
  </div>

  <div class="tr-kpis">
    <div class="tr-kpi" style="--kc:#10b981"><span class="kl">💰 الخزائن النقدية (1101)</span><span class="kv" id="tk-safes">...</span><span class="ks" id="tk-safes-c">—</span></div>
    <div class="tr-kpi" style="--kc:#38bdf8"><span class="kl">🏦 الأرصدة البنكية (1102)</span><span class="kv" id="tk-banks">...</span><span class="ks" id="tk-banks-c">—</span></div>
    <div class="tr-kpi" style="--kc:#14b8a6"><span class="kl">💎 السيولة الجاهزة الآن</span><span class="kv" id="tk-liq">...</span><span class="ks">خزائن + بنوك</span></div>
    <div class="tr-kpi" style="--kc:#a78bfa"><span class="kl">📥 أوراق قبض قيد التحصيل (1104)</span><span class="kv" id="tk-chin">...</span><span class="ks" id="tk-chin-c">—</span></div>
    <div class="tr-kpi" style="--kc:#f59e0b"><span class="kl">📤 أوراق دفع تحت الصرف (2102)</span><span class="kv" id="tk-chout">...</span><span class="ks" id="tk-chout-c">—</span></div>
    <div class="tr-kpi" style="--kc:#0ea5e9"><span class="kl">🔮 السيولة المتوقعة (30 / 60 / 90 يوماً)</span><span class="kv" id="tk-fc">...</span><span class="ks" id="tk-chbad">متأخرة/مرتدة: 0</span></div>
  </div>

  <div class="tr-box">
    <div class="tr-hdr"><span>💹 قائمة التدفقات النقدية الحية (تشغيلي / استثماري / تمويلي) + توقع السيولة 60/90 يوماً</span><a class="tr-btn no-print" href="governance-center.php?tab=recon">🏦 المطابقة البنكية الآلية (بنكك/فوري) ↗</a></div>
    <table class="tr">
      <thead><tr><th>النشاط النقدي</th><th>أكواد الشجرة</th><th>التدفقات الواردة (+)</th><th>التدفقات الصادرة (−)</th><th>صافي التدفق النقدي</th></tr></thead>
      <tbody id="tr-cf-body"><tr><td colspan="5" style="padding:14px;">⏳ جاري الحساب...</td></tr></tbody>
    </table>
  </div>

  <div class="tr-box">
    <div class="tr-hdr"><span>💰🏦 أرصدة الخزائن والبنوك الحية (اضغط أي حساب لتصفية حركته)</span><button class="tr-btn no-print" onclick="selectAccount('')">🌐 عرض كل الحسابات</button></div>
    <table class="tr">
      <thead><tr><th>#</th><th>كود الشجرة</th><th>النوع</th><th>الاسم</th><th>الافتتاحي</th><th>إجمالي الوارد</th><th>إجمالي المنصرف</th><th>الرصيد الحالي</th><th>الحركات</th></tr></thead>
      <tbody id="tr-accounts-body"><tr><td colspan="9" style="padding:22px;">⏳ جاري التحميل من MySQL...</td></tr></tbody>
    </table>
  </div>

  <div class="tr-flt no-print">
    <select id="f-acc" onchange="loadTreasury()"><option value="">كل الخزائن والبنوك</option></select>
    <input type="date" id="f-from" onchange="loadTreasury()">
    <input type="date" id="f-to" onchange="loadTreasury()">
    <input type="text" id="f-q" oninput="renderMovements()" placeholder="🔍 بحث بالمرجع أو الطرف أو البيان...">
    <button class="tr-btn" onclick="exportMovCsv()">📤 تصدير التدفق النقدي</button>
  </div>

  <div class="tr-box">
    <div class="tr-hdr"><span>📒 سجل التدفق النقدي والبنكي التفصيلي (حركة بحركة)</span><span id="mv-cnt">0 حركة</span></div>
    <table class="tr">
      <thead><tr><th>#</th><th>التاريخ</th><th>المرجع</th><th>كود الشجرة</th><th>الخزينة / البنك</th><th>الطرف المقابل</th><th>وارد (+)</th><th>منصرف (−)</th><th>البيان</th></tr></thead>
      <tbody id="tr-mov-body"></tbody>
    </table>
  </div>

  <div class="tr-box">
    <div class="tr-hdr"><span>🧾 حافظة الشيكات النشطة (أوراق القبض 1104 وأوراق الدفع 2102)</span><a class="tr-btn no-print" href="checks-cycle.php">إدارة الشيكات ↗</a></div>
    <table class="tr">
      <thead><tr><th>#</th><th>كود الشجرة</th><th>رقم الشيك</th><th>النوع</th><th>الطرف</th><th>البنك</th><th>الاستحقاق</th><th>المبلغ</th><th>الحالة</th></tr></thead>
      <tbody id="tr-checks-body"></tbody>
    </table>
  </div>
</div>

<script>
let FX_RATE = 6000, SHOW_USD = false, DATA = { kpis:{}, accounts:[], movements:[], checks:[] };
const fmt = (n) => {
  const v = SHOW_USD ? ((Number(n)||0) / Math.max(1, FX_RATE)) : (Number(n)||0);
  return (SHOW_USD ? '$' : '') + v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + (SHOW_USD ? '' : ' ج.س');
};
function toggleCur(){
  SHOW_USD = !SHOW_USD;
  document.getElementById('btn-tr-cur').textContent = SHOW_USD ? '💱 دولار ⇄ جنيه ($)' : '💱 جنيه ⇄ دولار';
  renderAll();
}
function selectAccount(key){
  document.getElementById('f-acc').value = key;
  loadTreasury();
}
function renderAll(){
  const k = DATA.kpis || {};
  document.getElementById('tk-safes').textContent = fmt(k.safes_total||0);
  document.getElementById('tk-safes-c').textContent = (k.safes_count||0) + ' خزينة (1101)';
  document.getElementById('tk-banks').textContent = fmt(k.banks_total||0);
  document.getElementById('tk-banks-c').textContent = (k.banks_count||0) + ' بنك (1102)';
  document.getElementById('tk-liq').textContent = fmt(k.liquidity_now||0);
  document.getElementById('tk-chin').textContent = fmt(k.checks_in_total||0);
  document.getElementById('tk-chin-c').textContent = (k.checks_in_count||0) + ' شيك مقبوض';
  document.getElementById('tk-chout').textContent = fmt(k.checks_out_total||0);
  document.getElementById('tk-chout-c').textContent = (k.checks_out_count||0) + ' شيك صادر';
  document.getElementById('tk-fc').textContent = fmt(k.forecast_30d||0);
  document.getElementById('tk-chbad').textContent = '60ي: ' + fmt(k.forecast_60d||0) + ' | 90ي: ' + fmt(k.forecast_90d||0) + ' | مرتدة: ' + (k.checks_bad_count||0);
  const cf = DATA.cash_flow_statement || {};
  const cfRows = [
    ['⚙️ الأنشطة التشغيلية (مبيعات، مشتريات، مصروفات)', cf.operating],
    ['🏗️ الأنشطة الاستثمارية (أصول ثابتة ومعدات)', cf.investing],
    ['🏛️ الأنشطة التمويلية (رأس مال، شركاء، تمويل)', cf.financing]
  ];
  const cfTb = document.getElementById('tr-cf-body');
  if (cfTb) {
    cfTb.innerHTML = cfRows.map(([lbl, o]) => o ? `<tr><td class="nm">${lbl}</td><td style="font-family:Outfit,monospace">${o.coa||'-'}</td><td style="color:#10b981">${fmt(o.inflow||0)}</td><td style="color:#f43f5e">${fmt(o.outflow||0)}</td><td style="font-weight:900;color:${(o.net||0)>=0?'#10b981':'#f43f5e'}">${fmt(o.net||0)}</td></tr>` : '').join('')
      + `<tr style="background:rgba(14,165,233,.08)"><td class="nm">📌 صافي التغير في النقدية والبنوك</td><td>1101+1102</td><td>—</td><td>—</td><td style="font-weight:900;color:${(cf.net_change||0)>=0?'#10b981':'#f43f5e'}">${fmt(cf.net_change||0)}</td></tr>`;
  }

  const accs = DATA.accounts || [];
  document.getElementById('tr-accounts-body').innerHTML = accs.length ? accs.map((r,i) => `<tr style="cursor:pointer" onclick="selectAccount('${r.key}')">
    <td>${i+1}</td><td style="font-family:Outfit,monospace">${r.coa_code}</td><td>${r.kind==='safe'?'💰 خزينة':'🏦 بنك'}</td><td class="nm">${r.name}</td>
    <td>${fmt(r.opening)}</td><td style="color:#10b981">${fmt(r.total_in)}</td><td style="color:#f43f5e">${fmt(r.total_out)}</td>
    <td style="font-weight:900;color:${r.balance>=0?'#10b981':'#f43f5e'}">${fmt(r.balance)}</td><td>${r.tx_count}</td>
  </tr>`).join('') : '<tr><td colspan="9" style="padding:20px;">لا توجد خزائن أو بنوك</td></tr>';

  renderMovements();

  const chs = DATA.checks || [];
  document.getElementById('tr-checks-body').innerHTML = chs.length ? chs.map((c,i) => `<tr>
    <td>${i+1}</td><td style="font-family:Outfit,monospace">${c.coa_code}</td><td style="font-family:Outfit,monospace">${c.checkNo}</td>
    <td>${c.type==='incoming'?'📥 مقبوض':'📤 صادر'}</td><td class="nm">${c.partner}</td><td>${c.bank}</td><td>${c.dueDate}</td>
    <td style="font-weight:900">${fmt(c.amount)}</td><td style="color:${c.overdue?'#f43f5e':'inherit'}">${c.status}${c.overdue?' ⚠️':''}</td>
  </tr>`).join('') : '<tr><td colspan="9" style="padding:20px;">لا توجد شيكات مسجلة</td></tr>';
}
function renderMovements(){
  const q = (document.getElementById('f-q').value || '').trim().toLowerCase();
  const list = (DATA.movements || []).filter(m => !q || String(m.ref).toLowerCase().includes(q) || String(m.acc_name).toLowerCase().includes(q) || String(m.counter).toLowerCase().includes(q) || String(m.note).toLowerCase().includes(q));
  document.getElementById('mv-cnt').textContent = list.length + ' حركة';
  document.getElementById('tr-mov-body').innerHTML = list.length ? list.map((m,i) => `<tr>
    <td>${i+1}</td><td>${m.date}</td><td style="font-family:Outfit,monospace">${m.ref}</td><td style="font-family:Outfit,monospace">${m.coa_code}</td>
    <td class="nm">${m.acc_name}</td><td class="nm">${m.counter}</td>
    <td style="color:#10b981;font-weight:900">${m.in>0?'+'+fmt(m.in):'—'}</td>
    <td style="color:#f43f5e;font-weight:900">${m.out>0?'-'+fmt(m.out):'—'}</td>
    <td class="nm">${m.note}</td>
  </tr>`).join('') : '<tr><td colspan="9" style="padding:20px;">لا توجد حركات مطابقة</td></tr>';
}
async function loadTreasury(){
  const acc = document.getElementById('f-acc').value;
  const from = document.getElementById('f-from').value;
  const to = document.getElementById('f-to').value;
  const qs = new URLSearchParams({ account_key: acc, from, to, _t: Date.now() }).toString();
  try {
    const res = await fetch('api/treasury_ledger.php?' + qs);
    const j = await res.json();
    if (j && j.success) {
      FX_RATE = j.usd_rate || 6000;
      DATA = j;
      const sel = document.getElementById('f-acc');
      if (sel.options.length <= 1 && Array.isArray(j.accounts)) {
        j.accounts.forEach(a => { const o = document.createElement('option'); o.value = a.key; o.textContent = `[${a.coa_code}] ${a.name}`; sel.appendChild(o); });
        sel.value = acc;
      }
      renderAll();
    }
  } catch(e) {
    document.getElementById('tr-accounts-body').innerHTML = '<tr><td colspan="9" style="padding:20px;color:#f87171;">خطأ: ' + e.message + '</td></tr>';
  }
}
function exportMovCsv(){
  const hdr = ['التاريخ','المرجع','كود الشجرة','الحساب','الطرف المقابل','وارد','منصرف','البيان'];
  const lines = [hdr.join(','), ...(DATA.movements||[]).map(m => [m.date, m.ref, m.coa_code, `"${m.acc_name}"`, `"${m.counter}"`, m.in, m.out, `"${m.note}"`].join(','))];
  const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(["\uFEFF"+lines.join('\n')], {type:'text/csv;charset=utf-8;'})); a.download = 'treasury_unified_cashflow.csv'; a.click();
}
document.addEventListener('DOMContentLoaded', loadTreasury);
</script>
<script src="js/rtl-dmy-date-2027.js?v=2027_dmy3" defer></script>
</body>
</html>
