<?php
require_once __DIR__ . '/db_bridge.php';
$pageTitle = 'مركز سلسلة الإمداد والمخازن العالمية | السيطرة ERP 2027';
$activePage = 'supply-chain-pro.php';
include __DIR__ . '/includes/header.php';
?>
<style>
.sc-wrap{max-width:1460px;margin:14px auto 40px;padding:0 16px;direction:rtl;font-family:'Cairo','Tajawal',sans-serif}
.sc-hero{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;padding:14px 18px;border-radius:14px;background:var(--lt-card,#152342);border:2px solid var(--lt-border,#283c63);margin-bottom:14px}
.sc-hero h1{margin:0;font-size:1.3rem;font-weight:900;color:var(--lt-text,#fff)}
.sc-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.sc-tab{padding:9px 14px;border-radius:10px;border:2px solid var(--lt-border,#2d436e);background:var(--lt-card,#152342);color:var(--lt-text,#e2e8f0);font-weight:800;cursor:pointer;font-size:.85rem}
.sc-tab.active{background:linear-gradient(135deg,#10b981,#0284c7);color:#fff;border-color:#34d399}
.sc-panel{display:none;background:var(--lt-card,#152342);border:2px solid var(--lt-border,#283c63);border-radius:14px;padding:16px}
.sc-panel.active{display:block}
.sc-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:12px}
.sc-row input,.sc-row select{padding:8px 11px;border-radius:9px;border:2px solid var(--lt-border,#334e7e);background:var(--lt-input,#0b1120);color:var(--lt-text,#fff);font-family:inherit;font-weight:800}
.sc-btn{padding:8px 14px;border-radius:9px;border:none;background:#0ea5e9;color:#fff;font-weight:900;cursor:pointer;font-family:inherit}
.sc-btn.ok{background:#059669}.sc-btn.amb{background:#d97706}
table.sc{width:100%;border-collapse:collapse;font-size:.83rem;margin-top:8px}
table.sc th{background:rgba(16,185,129,.15);padding:9px 8px;font-weight:900;border-bottom:2px solid var(--lt-border,#283c63);text-align:center}
table.sc td{padding:8px;border-bottom:1px solid rgba(148,163,184,.18);text-align:center;font-weight:700}
.sc-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;margin-bottom:12px}
.sc-k{padding:12px;border-radius:12px;background:rgba(14,165,233,.09);border:1px solid var(--lt-border,#283c63)}
.sc-k .t{font-size:.78rem;opacity:.8}.sc-k .v{font-size:1.25rem;font-weight:900;margin-top:3px}
.bc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px}
.bc-card{background:#fff;color:#000;border:2px dashed #334155;border-radius:10px;padding:10px;text-align:center}
</style>

<div class="sc-wrap">
  <div class="sc-hero">
    <div>
      <h1>📦 مركز سلسلة الإمداد والمخازن العالمية (مربوط بكود الشجرة 1105)</h1>
      <div style="font-size:.82rem;opacity:.8;margin-top:3px">FEFO تشغيلات وصلاحية • تقييم FIFO مقابل المتوسط المرجّح • الجرد المجمد (5207/4202) • تحويلات بمرحلتين • موثوقية الموردين • باركود ورفوف • زكاة المخزون 2.5%</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="sc-btn" href="stock-ledger.php" style="text-decoration:none">📒 سجل المخزون الموحد</a>
      <a class="sc-btn amb" href="governance-center.php" style="text-decoration:none">🛡️ مركز الحوكمة</a>
      <button class="sc-btn ok" onclick="loadSC()">🔄 تحديث</button>
    </div>
  </div>

  <div class="sc-tabs">
    <button class="sc-tab active" data-t="val" onclick="scTab('val',this)">⚖️ FIFO مقابل المتوسط (#8)</button>
    <button class="sc-tab" data-t="fefo" onclick="scTab('fefo',this)">⏳ التشغيلات والصلاحية FEFO (#7)</button>
    <button class="sc-tab" data-t="trf" onclick="scTab('trf',this)">🚚 تحويلات بمرحلتين (#10)</button>
    <button class="sc-tab" data-t="stk" onclick="scTab('stk',this)">📸 الجرد المجمد (#9)</button>
    <button class="sc-tab" data-t="vnd" onclick="scTab('vnd',this)">🚢 موثوقية الموردين (#11)</button>
    <button class="sc-tab" data-t="bc" onclick="scTab('bc',this)">🏷️ باركود والرفوف (#12)</button>
    <button class="sc-tab" data-t="zkt" onclick="scTab('zkt',this)">🕌 زكاة المخزون والأصول (#13)</button>
  </div>

  <div id="sp-val" class="sc-panel active">
    <div class="sc-kpis" id="val-kpis"></div>
    <table class="sc"><thead><tr><th>#</th><th>الصنف</th><th>SKU / الرف</th><th>الرصيد</th><th>تكلفة الوحدة</th><th>قيمة المتوسط المرجّح</th><th>قيمة FIFO + التكاليف الموزعة</th><th>الفرق</th><th>القيمة السوقية</th></tr></thead><tbody id="tb-val"></tbody></table>
  </div>

  <div id="sp-fefo" class="sc-panel">
    <div class="sc-row">
      <input id="f-iid" placeholder="معرف الصنف" style="width:110px">
      <input id="f-inm" placeholder="اسم الصنف">
      <input id="f-bno" placeholder="رقم التشغيلة" value="LOT-<?= date('ymd') ?>">
      <input id="f-bin" placeholder="موقع الرف (مثال A-01)" value="A-01" style="width:120px">
      <input id="f-qty" type="number" placeholder="الكمية" style="width:95px">
      <input id="f-cost" type="number" placeholder="التكلفة" style="width:105px">
      <input id="f-exp" type="date" value="<?= date('Y-m-d', strtotime('+45 days')) ?>">
      <button class="sc-btn ok" onclick="addFefo()">➕ تسجيل تشغيلة FEFO</button>
    </div>
    <table class="sc"><thead><tr><th>التشغيلة</th><th>الصنف</th><th>الرف</th><th>الكمية</th><th>التكلفة</th><th>تاريخ الانتهاء</th><th>حالة التنبيه (30/60/90)</th></tr></thead><tbody id="tb-fefo"></tbody></table>
  </div>

  <div id="sp-trf" class="sc-panel">
    <div class="sc-row">
      <input id="t-from" placeholder="من مخزن (مثال المخزن الرئيسي)">
      <input id="t-to" placeholder="إلى مخزن (مثال فرع السوق)">
      <input id="t-iid" placeholder="معرف الصنف" style="width:100px">
      <input id="t-inm" placeholder="اسم الصنف">
      <input id="t-qty" type="number" placeholder="الكمية" style="width:95px">
      <button class="sc-btn amb" onclick="dispatchTrf()">🚚 إرسال (في الطريق)</button>
    </div>
    <table class="sc"><thead><tr><th>رقم التحويل</th><th>من</th><th>إلى</th><th>الصنف</th><th>الكمية</th><th>الحالة</th><th>إجراء المستلم</th></tr></thead><tbody id="tb-trf"></tbody></table>
  </div>

  <div id="sp-stk" class="sc-panel">
    <div class="sc-row">
      <input id="k-wh" placeholder="اسم المخزن" value="الكل">
      <button class="sc-btn ok" onclick="createSnap()">📸 أخذ لقطة جرد مجمدة الآن</button>
      <span style="font-size:.82rem;opacity:.85">عند الترحيل يُنشئ النظام قيداً آلياً يفصل العجز (5207) عن الزيادة (4202) مقابل المخزون (1105).</span>
    </div>
    <table class="sc"><thead><tr><th>رقم اللقطة</th><th>المخزن</th><th>التاريخ</th><th>الحالة</th><th>قيمة العجز (5207)</th><th>قيمة الزيادة (4202)</th><th>ترحيل</th></tr></thead><tbody id="tb-stk"></tbody></table>
  </div>

  <div id="sp-vnd" class="sc-panel">
    <table class="sc"><thead><tr><th>المورد</th><th>عدد الطلبات</th><th>المكتملة</th><th>نسبة الموثوقية %</th><th>متوسط زمن التوريد (يوم)</th><th>إجمالي التوريد</th><th>التكاليف الإضافية الموزعة</th></tr></thead><tbody id="tb-vnd"></tbody></table>
  </div>

  <div id="sp-bc" class="sc-panel">
    <div class="sc-row no-print">
      <input id="bc-scan" placeholder="📷 امسح الباركود أو ابحث بالصنف/الرف..." oninput="renderBarcodes()" style="min-width:280px">
      <button class="sc-btn ok" onclick="window.print()">🖨️ طباعة ملصقات الباركود والرفوف</button>
    </div>
    <div class="bc-grid" id="bc-grid"></div>
  </div>

  <div id="sp-zkt" class="sc-panel">
    <div class="sc-kpis" id="zkt-kpis"></div>
    <table class="sc"><thead><tr><th>البند الزكوي (من السجلات الموحدة الأربعة)</th><th>كود الشجرة</th><th>القيمة (ج.س)</th></tr></thead><tbody id="tb-zkt"></tbody></table>
  </div>
</div>

<script>
let SC = {};
const nf = n => Number(n||0).toLocaleString('en-US', {maximumFractionDigits:2});
function scTab(id, btn){
  document.querySelectorAll('.sc-tab').forEach(b=>b.classList.remove('active'));
  document.querySelectorAll('.sc-panel').forEach(p=>p.classList.remove('active'));
  if (btn) btn.classList.add('active');
  const p = document.getElementById('sp-'+id); if (p) p.classList.add('active');
}
function scAuthHdrs(extra={}){
  const t = localStorage.getItem('authToken') || '';
  return Object.assign(t ? { 'Authorization': 'Bearer ' + t, 'X-Auth-Token': t } : {}, extra);
}
async function scPost(act, body={}){
  const r = await fetch('api/supply_chain_pro.php?action='+encodeURIComponent(act), { method:'POST', credentials:'same-origin', headers:scAuthHdrs({'Content-Type':'application/json'}), body:JSON.stringify(body) });
  return r.json();
}
async function loadSC(){
  const r = await fetch('api/supply_chain_pro.php?action=dashboard&_t='+Date.now(), { credentials:'same-origin', headers:scAuthHdrs() });
  const j = await r.json();
  if (!j.success) return;
  SC = j;
  const vt = j.valuation_totals || {};
  document.getElementById('val-kpis').innerHTML = `
    <div class="sc-k"><div class="t">تقييم المتوسط المرجّح (WAC)</div><div class="v">${nf(vt.wac)} ج.س</div></div>
    <div class="sc-k"><div class="t">تقييم FIFO + التكاليف الموزعة</div><div class="v" style="color:#38bdf8">${nf(vt.fifo)} ج.س</div></div>
    <div class="sc-k"><div class="t">فارق التقييم (FIFO − WAC)</div><div class="v" style="color:${(vt.diff||0)>=0?'#10b981':'#f43f5e'}">${nf(vt.diff)} ج.س</div></div>
    <div class="sc-k"><div class="t">القيمة السوقية المقدرة</div><div class="v" style="color:#fbbf24">${nf(vt.market)} ج.س</div></div>`;
  document.getElementById('tb-val').innerHTML = (j.valuation||[]).map((v,i)=>`<tr><td>${i+1}</td><td style="text-align:right">${v.name}</td><td style="font-family:monospace">${v.sku} / ${v.bin}</td><td>${v.stock}</td><td>${nf(v.wac_unit)}</td><td>${nf(v.wac_total)}</td><td>${nf(v.fifo_total)}</td><td style="color:${v.diff>=0?'#10b981':'#f43f5e'}">${nf(v.diff)}</td><td>${nf(v.market_total)}</td></tr>`).join('') || '<tr><td colspan="9">لا توجد أصناف</td></tr>';

  const bMap = {expired:'🚨 منتهي الصلاحية','30d':'🔴 خلال 30 يوماً','60d':'🟠 خلال 60 يوماً','90d':'🟡 خلال 90 يوماً',safe:'🟢 آمن'};
  document.getElementById('tb-fefo').innerHTML = (j.batches_fefo||[]).map(b=>`<tr><td style="font-family:monospace">${b.batch_no}</td><td>${b.item_name}</td><td>${b.bin_location}</td><td>${b.qty}</td><td>${nf(b.unit_cost)}</td><td>${b.expiry_date}</td><td>${bMap[b.bucket]||b.bucket}</td></tr>`).join('') || '<tr><td colspan="7">لم تُسجّل تشغيلات بعد — أضف أول تشغيلة أعلاه</td></tr>';

  document.getElementById('tb-trf').innerHTML = (j.transfers_2stage||[]).map(t=>`<tr><td style="font-family:monospace">${t.transfer_no}</td><td>${t.from_wh}</td><td>${t.to_wh}</td><td>${t.item_name}</td><td>${t.qty}</td><td>${t.status==='confirmed'?'✅ مستلم مؤكد':'🚚 في الطريق'}</td><td>${t.status==='in_transit'?`<button class="sc-btn ok" onclick="confirmTrf('${t.transfer_no}')">تأكيد الاستلام</button>`:(t.received_by||'—')}</td></tr>`).join('') || '<tr><td colspan="7">لا توجد تحويلات بمرحلتين بعد</td></tr>';

  document.getElementById('tb-stk').innerHTML = (j.frozen_stocktakes||[]).map(s=>`<tr><td style="font-family:monospace">${s.stocktake_no}</td><td>${s.warehouse_name}</td><td>${s.snapshot_at}</td><td>${s.status==='posted'?'✅ مرحّل للشجرة':'📸 لقطة مفتوحة'}</td><td style="color:#f43f5e">${nf(s.shortage_value)}</td><td style="color:#10b981">${nf(s.surplus_value)}</td><td>${s.status==='open'?`<button class="sc-btn ok" onclick="postSnap('${s.stocktake_no}')">ترحيل قيد الجرد</button>`:(s.posted_by||'—')}</td></tr>`).join('') || '<tr><td colspan="7">لا توجد لقطات جرد مجمدة بعد</td></tr>';

  document.getElementById('tb-vnd').innerHTML = (j.vendor_reliability||[]).map(v=>`<tr><td style="text-align:right">${v.vendor}</td><td>${v.orders}</td><td>${v.completed}</td><td style="font-weight:900;color:${v.on_time_pct>=80?'#10b981':'#f59e0b'}">${v.on_time_pct}%</td><td>${v.avg_lead_days} يوم</td><td>${nf(v.total_value)}</td><td>${nf(v.landed_costs)}</td></tr>`).join('') || '<tr><td colspan="7">لا توجد بيانات موردين</td></tr>';

  renderBarcodes();

  const z = j.zakat || {};
  document.getElementById('zkt-kpis').innerHTML = `
    <div class="sc-k"><div class="t">الوعاء الزكوي الصافي (بالتكلفة)</div><div class="v">${nf(z.net_zakatable_cost)} ج.س</div></div>
    <div class="sc-k"><div class="t">🕌 الزكاة المستحقة 2.5% (بالتكلفة)</div><div class="v" style="color:#10b981">${nf(z.zakat_due_cost_2_5)} ج.س</div></div>
    <div class="sc-k"><div class="t">الوعاء الزكوي الصافي (بالسوقية)</div><div class="v">${nf(z.net_zakatable_market)} ج.س</div></div>
    <div class="sc-k"><div class="t">🕌 الزكاة المستحقة 2.5% (بالسوقية)</div><div class="v" style="color:#fbbf24">${nf(z.zakat_due_market_2_5)} ج.س</div></div>`;
  document.getElementById('tb-zkt').innerHTML = [
    ['النقدية بالخزائن والبنوك', '1101 + 1102', z.cash_and_banks],
    ['قيمة المخزون بالتكلفة الفعلية', '1105', z.inventory_cost],
    ['قيمة المخزون بالسعر السوقي', '1105 (سوقي)', z.inventory_market],
    ['ذمم العملاء المرجوة (+)', '1103', z.receivables_ar],
    ['ذمم الموردين المستحقة (−)', '2101', -1*(z.payables_ap||0)]
  ].map(([a,b,c])=>`<tr><td style="text-align:right">${a}</td><td style="font-family:monospace">${b}</td><td style="font-weight:900">${nf(c)}</td></tr>`).join('');
}
function renderBarcodes(){
  const q = (document.getElementById('bc-scan').value||'').toLowerCase().trim();
  const list = (SC.valuation||[]).filter(v => !q || v.name.toLowerCase().includes(q) || v.sku.toLowerCase().includes(q) || v.bin.toLowerCase().includes(q)).slice(0, 36);
  document.getElementById('bc-grid').innerHTML = list.map(v => {
    const bars = Array.from(v.sku).map((ch,idx)=>`<rect x="${6+idx*11}" y="2" width="${(ch.charCodeAt(0)%3)+2}" height="32" fill="#000"/>`).join('');
    return `<div class="bc-card"><div style="font-weight:900;font-size:.85rem">${v.name}</div><svg width="160" height="38" style="margin:4px auto;display:block">${bars}</svg><div style="font-family:monospace;font-weight:900;font-size:.8rem">${v.sku} | رف: ${v.bin}</div></div>`;
  }).join('');
}
async function addFefo(){
  const j = await scPost('add_batch_fefo', { item_id: document.getElementById('f-iid').value, item_name: document.getElementById('f-inm').value, batch_no: document.getElementById('f-bno').value, bin_location: document.getElementById('f-bin').value, qty: parseFloat(document.getElementById('f-qty').value)||0, unit_cost: parseFloat(document.getElementById('f-cost').value)||0, expiry_date: document.getElementById('f-exp').value });
  alert(j.success ? '✅ تم تسجيل التشغيلة: ' + j.batch_no : '❌ ' + j.error); loadSC();
}
async function dispatchTrf(){
  const j = await scPost('dispatch_transfer', { from_wh: document.getElementById('t-from').value, to_wh: document.getElementById('t-to').value, item_id: document.getElementById('t-iid').value, item_name: document.getElementById('t-inm').value, qty: parseFloat(document.getElementById('t-qty').value)||0 });
  alert(j.success ? '🚚 تم الإرسال بحالة في الطريق: ' + j.transfer_no : '❌ ' + j.error); loadSC();
}
async function confirmTrf(no){
  const j = await scPost('confirm_transfer', { transfer_no: no });
  alert(j.success ? '✅ تم تأكيد استلام التحويل: ' + no : '❌ ' + j.error); loadSC();
}
async function createSnap(){
  const j = await scPost('create_frozen_stocktake', { warehouse_name: document.getElementById('k-wh').value });
  alert(j.success ? '📸 تم تجميد لقطة الجرد: ' + j.stocktake_no + ' (' + j.items_count + ' صنف)' : '❌ ' + j.error); loadSC();
}
async function postSnap(no){
  const j = await scPost('post_frozen_stocktake', { stocktake_no: no, counted: {} });
  alert(j.success ? '✅ تم الترحيل بنجاح — عجز 5207: ' + j.shortage_value + ' | زيادة 4202: ' + j.surplus_value : '❌ ' + j.error); loadSC();
}
document.addEventListener('DOMContentLoaded', loadSC);
</script>
<script src="js/rtl-dmy-date-2027.js?v=2027_dmy1" defer></script>
</body></html>
