<?php
if (!headers_sent()) { header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); }
$page_title = 'سجل الذمم الموحد (العملاء والموردين)';
require_once __DIR__ . '/db_bridge.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="has-sidebar">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>سجل الذمم الموحد (العملاء والموردين)</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<link rel="stylesheet" href="css/theme.css?v=20261029_fast">
<link rel="stylesheet" href="css/components.css?v=20261029_fast">
<style>
:root{--ul-bg:#060c1a;--ul-card:#111c34;--ul-card2:#162442;--ul-inp:#0b1326;--ul-brd:#2c3e63;--ul-ink:#f8fafc;--ul-mut:#94a3b8;--ul-th:#0a1224;--ul-th-ink:#7dd3fc;--ul-pos:#10b981;--ul-neg:#f43f5e;--ul-warn:#f59e0b;--ul-info:#38bdf8}
:root.light-theme,body.light-theme{--ul-bg:var(--lt-bg,#f6f3ee);--ul-card:var(--lt-card-1,#fff);--ul-card2:var(--lt-card-2,#f1ece3);--ul-inp:#fff;--ul-brd:var(--lt-border,#bfa888);--ul-ink:var(--lt-ink,#120500);--ul-mut:#57534e;--ul-th:var(--lt-hdr-2,#e5d8c3);--ul-th-ink:#120500;--ul-pos:#047857;--ul-neg:#be123c;--ul-warn:#b45309;--ul-info:#0369a1}
.ul-wrap{padding:12px 16px 40px;font-family:'Cairo','Tajawal',sans-serif;color:var(--ul-ink);min-height:100vh}
.ul-top{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;background:var(--ul-card);border:2px solid var(--ul-brd);border-radius:14px;padding:10px 14px;margin-bottom:10px}
.ul-top h1{margin:0;font-size:1.16rem;font-weight:900;display:flex;align-items:center;gap:8px}
.ul-btns{display:flex;gap:7px;flex-wrap:wrap}
.ul-btn{padding:6px 12px;border-radius:10px;border:1.8px solid var(--ul-brd);background:var(--ul-card2);color:var(--ul-ink);font-family:inherit;font-weight:900;font-size:.81rem;cursor:pointer;display:inline-flex;align-items:center;gap:5px;text-decoration:none}
.ul-btn.on,.ul-btn.pri{background:#0284c7;border-color:#7dd3fc;color:#fff}
.ul-btn.cur{background:linear-gradient(135deg,#059669,#047857);border-color:#6ee7b7;color:#fff}
.ul-btn.prt{background:linear-gradient(135deg,#2563eb,#1d4ed8);border-color:#93c5fd;color:#fff}
.ul-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:9px;margin-bottom:12px}
@media(max-width:1100px){.ul-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
.ul-kpi{background:var(--ul-card);border:2px solid var(--kc,var(--ul-brd));border-radius:14px;padding:10px 12px}
.ul-kpi .kl{font-size:.72rem;font-weight:900;opacity:.85;display:block}
.ul-kpi .kv{font-size:1.12rem;font-weight:900;font-family:'Outfit','Cairo',sans-serif;display:block;margin-top:3px}
.ul-kpi .ks{font-size:.69rem;font-weight:800;color:var(--ul-mut);display:block;margin-top:2px}
.ul-flt{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;background:var(--ul-card2);border:2px solid var(--ul-brd);border-radius:14px;padding:10px 12px;margin-bottom:12px}
@media(max-width:950px){.ul-flt{grid-template-columns:repeat(2,minmax(0,1fr))}}
.ul-flt input,.ul-flt select{width:100%;height:38px;padding:4px 10px;border-radius:9px;border:1.6px solid var(--ul-brd);background:var(--ul-inp);color:var(--ul-ink);font-family:inherit;font-weight:800;font-size:.83rem;box-sizing:border-box}
.ul-box{overflow-x:auto;border:2.2px solid var(--ul-brd);border-radius:13px;background:var(--ul-card)}
table.ul{width:100%;border-collapse:collapse;font-size:.81rem}
table.ul th{background:var(--ul-th);color:var(--ul-th-ink);padding:8px 7px;border-bottom:2.4px solid rgba(56,189,248,.6);border-left:1.5px solid rgba(125,211,252,.35);text-align:center;font-weight:900;white-space:nowrap}
table.ul td{padding:7px 7px;border-bottom:1.8px solid rgba(56,189,248,.32);border-left:1.5px solid rgba(125,211,252,.25);text-align:center;font-weight:800;color:var(--ul-ink);white-space:nowrap}
table.ul tbody tr:nth-child(odd) td{background:#070e1d}
table.ul tbody tr:nth-child(even) td{background:#162a47}
table.ul tbody tr:hover td{background:rgba(56,189,248,.16) !important;cursor:pointer}
:root.light-theme table.ul th,body.light-theme table.ul th{border-color:rgba(59,20,3,.45) !important;color:#120500 !important}
:root.light-theme table.ul td,body.light-theme table.ul td{border-color:rgba(59,20,3,.32) !important;color:#120500 !important}
:root.light-theme table.ul tbody tr:nth-child(odd) td{background:#ffffff !important}
:root.light-theme table.ul tbody tr:nth-child(even) td{background:#ecdcc4 !important}
table.ul td.nm{text-align:right;white-space:normal;min-width:155px;font-weight:900}
.pill{display:inline-block;padding:2px 7px;border-radius:8px;font-size:.72rem;font-weight:900}
.pill-c{background:rgba(56,189,248,.18);color:#38bdf8;border:1px solid #38bdf8}
.pill-s{background:rgba(245,158,11,.18);color:#f59e0b;border:1px solid #f59e0b}
.pill-r{background:rgba(244,63,94,.22);color:#fb7185;border:1px solid #f43f5e}
.pill-g{background:rgba(16,185,129,.18);color:#34d399;border:1px solid #10b981}
.ul-modal{display:none;position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.78);align-items:center;justify-content:center;padding:16px}
.ul-modal.open{display:flex}
.ul-mcard{width:100%;max-width:980px;max-height:88vh;background:var(--ul-card);border:2.5px solid #38bdf8;border-radius:16px;display:flex;flex-direction:column;overflow:hidden}
.ul-mhdr{padding:12px 16px;background:var(--ul-th);border-bottom:2px solid var(--ul-brd);display:flex;justify-content:space-between;align-items:center;font-weight:900}
.ul-mbody{padding:14px;overflow-y:auto;flex:1}
@media print{.no-print,.ul-flt,.ul-btns{display:none !important}}
</style>
</head>
<body class="has-sidebar">
<?php include 'includes/header.php'; ?>
<div class="ul-wrap">
  <div class="ul-top">
    <h1><span>👥</span> سجل الذمم الموحد — العملاء (<code>1103</code>) والموردون (<code>2101</code>) <span id="src-badge" class="pill pill-g">MySQL حي</span></h1>
    <div class="ul-btns no-print">
      <button class="ul-btn on" id="btn-scope-all" onclick="setScope('all')">🌐 الكل</button>
      <button class="ul-btn" id="btn-scope-cust" onclick="setScope('customer')">👥 العملاء (1103)</button>
      <button class="ul-btn" id="btn-scope-supp" onclick="setScope('supplier')">🏭 الموردون (2101)</button>
      <button class="ul-btn cur" id="btn-cur-toggle" onclick="toggleCur()">💱 جنيه ⇄ دولار</button>
      <a class="ul-btn" href="master-data.php?tab=accounts">🌳 شجرة الحسابات</a>
      <a class="ul-btn" href="treasury-ledger.php">🏦 سجل النقدية</a>
      <button class="ul-btn prt" onclick="window.print()">🖨️ طباعة</button>
    </div>
  </div>

  <div class="ul-kpis">
    <div class="ul-kpi" style="--kc:#38bdf8"><span class="kl">👥 إجمالي ذمم العملاء (1103)</span><span class="kv" id="k-ar">...</span><span class="ks" id="k-ar-c">—</span></div>
    <div class="ul-kpi" style="--kc:#f59e0b"><span class="kl">🏭 إجمالي ذمم الموردين (2101)</span><span class="kv" id="k-ap">...</span><span class="ks" id="k-ap-c">—</span></div>
    <div class="ul-kpi" style="--kc:#10b981"><span class="kl">⚖️ صافي مركز الذمم</span><span class="kv" id="k-net">...</span><span class="ks">مطابق لشجرة الحسابات</span></div>
    <div class="ul-kpi" style="--kc:#f43f5e"><span class="kl">🚨 تجاوز الحد الائتماني</span><span class="kv" id="k-ov">0</span><span class="ks">يتطلب متابعة ائتمانية</span></div>
    <div class="ul-kpi" style="--kc:#a78bfa"><span class="kl">⏳ أعمار ديون (+90 يوماً)</span><span class="kv" id="k-90">...</span><span class="ks">ذمم قديمة متأخرة</span></div>
    <div class="ul-kpi" style="--kc:#14b8a6"><span class="kl">💱 سعر الصرف الموحد</span><span class="kv" id="k-fx">...</span><span class="ks">مصدر واحد من MySQL</span></div>
  </div>

  <div class="ul-flt no-print">
    <input type="text" id="f-q" oninput="renderRows()" placeholder="🔍 بحث بالاسم أو الهاتف أو كود الشجرة...">
    <select id="f-bal" onchange="renderRows()">
      <option value="all">كل الأرصدة</option>
      <option value="nonzero" selected>أرصدة غير صفرية فقط</option>
      <option value="overlimit">تجاوز الحد الائتماني 🚨</option>
    </select>
    <select id="f-sort" onchange="renderRows()">
      <option value="bal_desc">الأعلى رصيداً</option>
      <option value="bal_asc">الأقل رصيداً</option>
      <option value="name">أبجدياً</option>
    </select>
    <button class="ul-btn" onclick="exportCsv()">📤 تصدير Excel</button>
    <button class="ul-btn" onclick="loadFromServer()">🔄 تحديث حي من القاعدة</button>
  </div>

  <div class="ul-box">
    <table class="ul">
      <thead>
        <tr>
          <th>#</th><th>كود الشجرة</th><th>النوع</th><th>الاسم (اضغط للتفاصيل)</th><th>الافتتاحي</th>
          <th>الفواتير</th><th>السداد/القبض</th><th>الرصيد الحالي</th>
          <th>0–30 يوم</th><th>31–60</th><th>61–90</th><th>+90 يوم</th><th>الحالة</th><th class="no-print">إجراءات</th>
        </tr>
      </thead>
      <tbody id="ar-ap-body"><tr><td colspan="14" style="padding:28px;">⏳ جاري تحميل سجل الذمم الموحد من MySQL...</td></tr></tbody>
    </table>
  </div>
</div>

<div class="ul-modal" id="drill-modal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="ul-mcard">
    <div class="ul-mhdr">
      <span id="drill-title">📄 كشف حركة الحساب التفصيلي</span>
      <button class="ul-btn" onclick="document.getElementById('drill-modal').classList.remove('open')">✖ إغلاق</button>
    </div>
    <div class="ul-mbody" id="drill-body">⏳ جاري التحميل...</div>
  </div>
</div>

<script>
let FX_RATE = 6000, SCOPE = 'all', SHOW_USD = false, ROWS = [], KPIS = {};
const fmt = (n) => {
  const v = SHOW_USD ? ((Number(n)||0) / Math.max(1, FX_RATE)) : (Number(n)||0);
  return (SHOW_USD ? '$' : '') + v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + (SHOW_USD ? '' : ' ج.س');
};
function setScope(s){
  SCOPE = s;
  ['all','cust','supp'].forEach(k => document.getElementById('btn-scope-'+k)?.classList.toggle('on', (k==='all'&&s==='all')||(k==='cust'&&s==='customer')||(k==='supp'&&s==='supplier')));
  renderRows();
}
function toggleCur(){
  SHOW_USD = !SHOW_USD;
  document.getElementById('btn-cur-toggle').textContent = SHOW_USD ? '💱 دولار ⇄ جنيه ($)' : '💱 جنيه ⇄ دولار';
  renderKpis(); renderRows();
}
function renderKpis(){
  document.getElementById('k-ar').textContent = fmt(KPIS.total_ar || 0);
  document.getElementById('k-ar-c').textContent = (KPIS.count_ar || 0) + ' عميل (1103)';
  document.getElementById('k-ap').textContent = fmt(KPIS.total_ap || 0);
  document.getElementById('k-ap-c').textContent = (KPIS.count_ap || 0) + ' مورد (2101)';
  document.getElementById('k-net').textContent = fmt(KPIS.net_position || 0);
  document.getElementById('k-ov').textContent = KPIS.over_limit_count || 0;
  document.getElementById('k-90').textContent = fmt(KPIS.overdue_90p || 0);
  document.getElementById('k-fx').textContent = Number(FX_RATE).toLocaleString() + ' ج.س/$';
}
function renderRows(){
  const q = (document.getElementById('f-q').value || '').trim().toLowerCase();
  const fBal = document.getElementById('f-bal').value;
  const fSort = document.getElementById('f-sort').value;
  let list = ROWS.filter(r => {
    if (SCOPE !== 'all' && r.kind !== SCOPE) return false;
    if (fBal === 'nonzero' && Math.abs(r.balance) < 0.01) return false;
    if (fBal === 'overlimit' && !r.over_limit) return false;
    if (q && !(String(r.name||'').toLowerCase().includes(q) || String(r.phone||'').toLowerCase().includes(q) || String(r.coa_code||'').toLowerCase().includes(q))) return false;
    return true;
  });
  if (fSort === 'bal_desc') list.sort((a,b) => Math.abs(b.balance) - Math.abs(a.balance));
  else if (fSort === 'bal_asc') list.sort((a,b) => Math.abs(a.balance) - Math.abs(b.balance));
  else list.sort((a,b) => String(a.name).localeCompare(String(b.name), 'ar'));

  const tb = document.getElementById('ar-ap-body');
  if (!list.length) { tb.innerHTML = '<tr><td colspan="14" style="padding:26px;">لا توجد ذمم مطابقة للفلتر</td></tr>'; return; }
  tb.innerHTML = list.map((r, i) => `<tr onclick="openDrill('${r.key}','${String(r.name).replace(/'/g,"\\'")}')">
    <td>${i+1}</td>
    <td style="font-family:Outfit,monospace">${r.coa_code}</td>
    <td><span class="pill ${r.kind==='customer'?'pill-c':'pill-s'}">${r.kind==='customer'?'👥 عميل':'🏭 مورد'}</span></td>
    <td class="nm">${r.name}</td>
    <td>${fmt(r.opening)}</td>
    <td>${fmt(r.invoices_total)}</td>
    <td>${fmt(r.payments_total)}</td>
    <td style="font-weight:900;color:${r.balance>0?(r.kind==='customer'?'#38bdf8':'#f59e0b'):'#10b981'}">${fmt(r.balance)}</td>
    <td>${fmt(r.aging?.d0_30||0)}</td>
    <td>${fmt(r.aging?.d31_60||0)}</td>
    <td>${fmt(r.aging?.d61_90||0)}</td>
    <td style="color:${(r.aging?.d90p||0)>0?'#f43f5e':'inherit'}">${fmt(r.aging?.d90p||0)}</td>
    <td>${r.over_limit?'<span class="pill pill-r">🚨 فوق السقف</span>':'<span class="pill pill-g">✅ سليم</span>'}</td>
    <td class="no-print" onclick="event.stopPropagation()">
      <button class="ul-btn" style="padding:3px 8px;font-size:.74rem" onclick="openDrill('${r.key}','${String(r.name).replace(/'/g,"\\'")}')">🔍 حركات</button>
      <a class="ul-btn" style="padding:3px 8px;font-size:.74rem" href="account-statement.php?account=${encodeURIComponent((r.kind==='customer'?'cust-':'supp-')+r.id)}">📄 كشف</a>
    </td>
  </tr>`).join('');
}
async function openDrill(partyKey, name){
  const m = document.getElementById('drill-modal');
  document.getElementById('drill-title').textContent = '🔍 كشف حركة الذمة التفصيلي: ' + name;
  document.getElementById('drill-body').innerHTML = '⏳ جاري جلب كافة الفواتير والسندات من MySQL...';
  m.classList.add('open');
  try {
    const res = await fetch('api/ar_ap_ledger.php?action=drilldown&party_id=' + encodeURIComponent(partyKey));
    const j = await res.json();
    if (!j.success || !j.party) { document.getElementById('drill-body').innerHTML = '❌ تعذر الجلب'; return; }
    const p = j.party;
    const rows = (p.txns || []).map((t,i) => `<tr><td>${i+1}</td><td>${t.date}</td><td style="font-family:Outfit,monospace">${t.ref}</td><td>${t.type}</td><td><code>${t.coa_contra}</code></td><td>${fmt(t.debit)}</td><td>${fmt(t.credit)}</td><td style="font-weight:900">${fmt(t.running)}</td><td class="nm">${t.note||'-'}</td></tr>`).join('');
    document.getElementById('drill-body').innerHTML = `<div style="margin-bottom:10px;display:flex;gap:14px;flex-wrap:wrap;font-weight:900">
      <span>🌳 كود الشجرة: <code>${p.coa_code}</code></span><span>الافتتاحي: ${fmt(p.opening)}</span><span>الرصيد الحالي: ${fmt(p.balance)}</span><span>عدد الحركات: ${(p.txns||[]).length}</span>
    </div>
    <table class="ul"><thead><tr><th>#</th><th>التاريخ</th><th>المرجع</th><th>النوع</th><th>الحساب المقابل</th><th>مدين</th><th>دائن</th><th>الرصيد المتحرك</th><th>البيان</th></tr></thead>
    <tbody>${rows || '<tr><td colspan="9" style="padding:20px;">لا توجد حركات مسجلة</td></tr>'}</tbody></table>`;
  } catch(e) { document.getElementById('drill-body').innerHTML = '❌ خطأ في الاتصال: ' + e.message; }
}
async function loadFromServer(){
  try {
    const res = await fetch('api/ar_ap_ledger.php?action=summary&_t=' + Date.now());
    const j = await res.json();
    if (j && j.success) {
      FX_RATE = j.usd_rate || 6000;
      KPIS = j.kpis || {};
      ROWS = j.rows || [];
      document.getElementById('src-badge').textContent = 'MySQL حي (' + ROWS.length + ')';
      renderKpis(); renderRows();
    }
  } catch(e) {
    document.getElementById('ar-ap-body').innerHTML = '<tr><td colspan="14" style="padding:20px;color:#f87171;">تعذر الاتصال بمحرك الذمم: ' + e.message + '</td></tr>';
  }
}
function exportCsv(){
  const hdr = ['كود الشجرة','النوع','الاسم','الهاتف','الافتتاحي','الفواتير','السداد','الرصيد','0-30','31-60','61-90','+90'];
  const lines = [hdr.join(','), ...ROWS.map(r => [r.coa_code, r.kind==='customer'?'عميل':'مورد', `"${r.name}"`, r.phone, r.opening, r.invoices_total, r.payments_total, r.balance, r.aging?.d0_30||0, r.aging?.d31_60||0, r.aging?.d61_90||0, r.aging?.d90p||0].join(','))];
  const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(["\uFEFF"+lines.join('\n')], {type:'text/csv;charset=utf-8;'})); a.download = 'ar_ap_unified_ledger.csv'; a.click();
}
document.addEventListener('DOMContentLoaded', loadFromServer);
</script>
</body>
</html>
