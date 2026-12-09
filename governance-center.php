<?php
require_once __DIR__ . '/db_bridge.php';
$pageTitle = 'مركز الحوكمة والرقابة المالية | السيطرة ERP 2027';
$activePage = 'governance-center.php';
include __DIR__ . '/includes/header.php';
?>
<style>
.gov-wrap{max-width:1460px;margin:14px auto 40px;padding:0 16px;direction:rtl;font-family:'Cairo','Tajawal',sans-serif}
.gov-hero{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;padding:14px 18px;border-radius:14px;background:var(--lt-card,#152342);border:2px solid var(--lt-border,#283c63);margin-bottom:14px}
.gov-hero h1{margin:0;font-size:1.3rem;font-weight:900;color:var(--lt-text,#fff)}
.gov-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.gov-tab{padding:9px 15px;border-radius:10px;border:2px solid var(--lt-border,#2d436e);background:var(--lt-card,#152342);color:var(--lt-text,#e2e8f0);font-weight:800;cursor:pointer;font-size:.86rem}
.gov-tab.active{background:linear-gradient(135deg,#0ea5e9,#2563eb);color:#fff;border-color:#38bdf8}
.gov-panel{display:none;background:var(--lt-card,#152342);border:2px solid var(--lt-border,#283c63);border-radius:14px;padding:16px}
.gov-panel.active{display:block}
.gov-row{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:12px}
.gov-row input,.gov-row select,.gov-row textarea{padding:8px 12px;border-radius:9px;border:2px solid var(--lt-border,#334e7e);background:var(--lt-input,#0b1120);color:var(--lt-text,#fff);font-family:inherit;font-weight:800}
.gov-btn{padding:8px 14px;border-radius:9px;border:none;background:#0ea5e9;color:#fff;font-weight:900;cursor:pointer;font-family:inherit}
.gov-btn.danger{background:#e11d48}.gov-btn.ok{background:#059669}.gov-btn.amber{background:#d97706}
table.gov{width:100%;border-collapse:collapse;font-size:.84rem;margin-top:8px}
table.gov th{background:rgba(14,165,233,.15);padding:9px 8px;font-weight:900;border-bottom:2px solid var(--lt-border,#283c63);text-align:center}
table.gov td{padding:8px;border-bottom:1px solid rgba(148,163,184,.18);text-align:center;font-weight:700}
.badge-lock{padding:3px 9px;border-radius:999px;font-size:.75rem;font-weight:900;color:#fff}
.bg-red{background:#e11d48}.bg-grn{background:#059669}.bg-amb{background:#d97706}
</style>

<div class="gov-wrap">
  <div class="gov-hero">
    <div>
      <h1>🛡️ مركز الحوكمة، الإقفال المحاسبي، المطابقة البنكية، والتدقيق الجنائي</h1>
      <div style="font-size:.82rem;opacity:.8;margin-top:3px">إغلاق الفترات • بوابة الموافقات والائتمان • نظام العملتين فقط • مطابقة بنكك/فوري • سلسلة SHA-256 • نسخ احتياطي AES-256</div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="gov-btn" href="treasury-ledger.php" style="text-decoration:none">🏦 سجل النقدية</a>
      <a class="gov-btn ok" href="supply-chain-pro.php" style="text-decoration:none">📦 سلسلة الإمداد العالمية</a>
      <button class="gov-btn amber" onclick="loadGov()">🔄 تحديث حي</button>
    </div>
  </div>

  <div class="gov-tabs">
    <button class="gov-tab active" data-t="periods" onclick="swTab('periods',this)">🔒 إغلاق الفترات (#4)</button>
    <button class="gov-tab" data-t="approvals" onclick="swTab('approvals',this)">✅ الموافقات والائتمان (#18/#19)</button>
    <button class="gov-tab" data-t="recon" onclick="swTab('recon',this)">🏦 المطابقة البنكية (#16)</button>
    <button class="gov-tab" data-t="fxseq" onclick="swTab('fxseq',this)">💱 العملتان والترقيم الذرّي (#5/#6)</button>
    <button class="gov-tab" data-t="audit" onclick="swTab('audit',this)">🔍 التدقيق الجنائي (#22)</button>
    <button class="gov-tab" data-t="backup" onclick="swTab('backup',this)">🔐 النسخ المشفر AES-256 (#23)</button>
  </div>

  <div id="p-periods" class="gov-panel active">
    <div class="gov-row">
      <input id="fp-key" placeholder="الفترة (مثال 2026-10)" value="<?= date('Y-m', strtotime('first day of last month')) ?>">
      <input id="fp-notes" placeholder="ملاحظة الإقفال (اختياري)" style="min-width:240px">
      <button class="gov-btn danger" onclick="setPeriod('lock_period')">🔒 قفل الفترة نهائياً</button>
      <button class="gov-btn ok" onclick="setPeriod('unlock_period')">🔓 فتح الفترة</button>
    </div>
    <table class="gov"><thead><tr><th>الفترة</th><th>من</th><th>إلى</th><th>الحالة</th><th>بواسطة</th><th>التاريخ</th><th>ملاحظات</th></tr></thead><tbody id="tb-periods"></tbody></table>
  </div>

  <div id="p-approvals" class="gov-panel">
    <div class="gov-row">
      <select id="ap-cat"><option value="credit_override">تجاوز سقف ائتمان / شيك مرتد</option><option value="discount">خصم استثنائي</option><option value="return_override">مرتجع فاتورة</option><option value="stock_adj">تسوية جردية</option></select>
      <input id="ap-ref" placeholder="المرجع / العميل">
      <input id="ap-amt" type="number" placeholder="المبلغ">
      <input id="ap-reason" placeholder="السبب" style="min-width:220px">
      <button class="gov-btn" onclick="createApproval()">➕ رفع طلب موافقة</button>
    </div>
    <table class="gov"><thead><tr><th>الكود</th><th>النوع</th><th>المرجع</th><th>الطالب</th><th>المبلغ</th><th>السبب</th><th>الحالة</th><th>إجراء المدير</th></tr></thead><tbody id="tb-approvals"></tbody></table>
  </div>

  <div id="p-recon" class="gov-panel">
    <div style="margin-bottom:8px;font-weight:800">الصق أسطر كشف «بنكك» أو «فوري» بصيغة: <code>التاريخ,المرجع,المبلغ,in|out</code> (سطر لكل عملية)</div>
    <div class="gov-row">
      <textarea id="rc-lines" rows="4" style="width:100%;direction:ltr" placeholder="2026-11-28,TRX99812,150000,in&#10;2026-11-28,TRX99815,45000,out"></textarea>
    </div>
    <div class="gov-row"><button class="gov-btn ok" onclick="runRecon()">⚡ تشغيل المطابقة البنكية الآلية</button><span id="rc-msg" style="font-weight:900"></span></div>
    <table class="gov"><thead><tr><th>التاريخ</th><th>مرجع الكشف</th><th>المبلغ</th><th>الاتجاه</th><th>الحالة</th><th>المصدر المطابق</th></tr></thead><tbody id="tb-recon"></tbody></table>
  </div>

  <div id="p-fxseq" class="gov-panel">
    <div style="font-weight:900;margin-bottom:8px;color:#38bdf8">💱 سياسة العملتين فقط (Primary + Secondary) — بدون تعدد عملات</div>
    <div class="gov-row">
      <input id="fx-base" value="SDG" style="width:90px" readonly>
      <input id="fx-quote" value="USD" style="width:90px" readonly>
      <input id="fx-rate" type="number" step="0.01" placeholder="سعر الصرف الحي">
      <button class="gov-btn ok" onclick="saveFx()">💾 تسجيل سعر الصرف الموحد</button>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
      <div><h3 style="margin:6px 0">📜 تاريخ سعر الصرف</h3><table class="gov"><thead><tr><th>العملتين</th><th>السعر</th><th>بواسطة</th><th>الوقت</th></tr></thead><tbody id="tb-fx"></tbody></table></div>
      <div><h3 style="margin:6px 0">🔢 الترقيم الذرّي المتسلسل (SELECT FOR UPDATE)</h3><table class="gov"><thead><tr><th>النوع</th><th>البادئة</th><th>آخر رقم</th><th>اختبار</th></tr></thead><tbody id="tb-seq"></tbody></table></div>
    </div>
  </div>

  <div id="p-audit" class="gov-panel">
    <div class="gov-row">
      <button class="gov-btn ok" onclick="verifyAuditChain()">🛡️ التحقق من سلامة سلسلة التشفير (SHA-256)</button>
      <span id="aud-status" style="font-weight:900"></span>
    </div>
    <table class="gov"><thead><tr><th>#</th><th>الوقت</th><th>المستخدم</th><th>IP</th><th>العملية</th><th>الجدول</th><th>المعرف</th><th>بصمة SHA-256</th></tr></thead><tbody id="tb-audit"></tbody></table>
  </div>

  <div id="p-backup" class="gov-panel">
    <div class="gov-row">
      <input id="bk-pass" type="password" placeholder="كلمة مرور التشفير (6 أحرف+)" style="min-width:240px">
      <button class="gov-btn ok" onclick="runEncBackup()">🔐 إنشاء وتحميل نسخة احتياطية مشفرة (.menc)</button>
      <button class="gov-btn amber" onclick="verifyLastBackup()">✅ فحص سلامة آخر نسخة</button>
    </div>
    <div id="bk-out" style="margin-top:10px;font-weight:800;line-height:1.8"></div>
  </div>
</div>

<script>
let LAST_ENC_BLOB = '';
function swTab(id, btn){
  document.querySelectorAll('.gov-tab').forEach(b=>b.classList.remove('active'));
  document.querySelectorAll('.gov-panel').forEach(p=>p.classList.remove('active'));
  if (btn) btn.classList.add('active');
  const p = document.getElementById('p-'+id); if (p) p.classList.add('active');
}
function authHdrs(extra={}){
  const t = localStorage.getItem('authToken') || '';
  return Object.assign(t ? { 'Authorization': 'Bearer ' + t, 'X-Auth-Token': t } : {}, extra);
}
async function govPost(action, payload={}){
  const r = await fetch('api/governance_api.php?action='+encodeURIComponent(action), { method:'POST', credentials:'same-origin', headers:authHdrs({'Content-Type':'application/json'}), body: JSON.stringify(payload) });
  return r.json();
}
async function loadGov(){
  const r = await fetch('api/governance_api.php?action=summary&_t='+Date.now(), { credentials:'same-origin', headers:authHdrs() });
  const j = await r.json();
  if (!j.success) return;
  if (j.two_currency) {
    document.getElementById('fx-base').value = j.two_currency.primary || 'SDG';
    document.getElementById('fx-quote').value = j.two_currency.secondary || 'USD';
    document.getElementById('fx-rate').value = j.two_currency.rate || 3500;
  }
  document.getElementById('tb-periods').innerHTML = (j.fiscal_periods||[]).map(p=>`<tr><td>${p.period_key}</td><td>${p.start_date}</td><td>${p.end_date}</td><td><span class="badge-lock ${p.status==='locked'?'bg-red':'bg-grn'}">${p.status==='locked'?'🔒 مقفلة':'🔓 مفتوحة'}</span></td><td>${p.locked_by||'-'}</td><td>${p.locked_at||'-'}</td><td>${p.notes||''}</td></tr>`).join('') || '<tr><td colspan="7">لا توجد فترات مسجلة بعد</td></tr>';
  document.getElementById('tb-approvals').innerHTML = (j.approvals||[]).map(a=>`<tr><td style="font-family:monospace">${a.req_code}</td><td>${a.category}</td><td>${a.entity_ref}</td><td>${a.requested_by}</td><td>${Number(a.amount||0).toLocaleString()}</td><td>${a.reason}</td><td><span class="badge-lock ${a.status==='approved'?'bg-grn':(a.status==='rejected'?'bg-red':'bg-amb')}">${a.status}</span></td><td>${a.status==='pending'?`<button class="gov-btn ok" onclick="decideAppr('${a.req_code}','approved')">اعتماد</button> <button class="gov-btn danger" onclick="decideAppr('${a.req_code}','rejected')">رفض</button>`:(a.decided_by||'-')}</td></tr>`).join('') || '<tr><td colspan="8">لا توجد طلبات موافقة</td></tr>';
  document.getElementById('tb-recon').innerHTML = (j.bank_reconciliations||[]).map(r=>`<tr><td>${r.stmt_date}</td><td style="font-family:monospace">${r.stmt_ref}</td><td>${Number(r.stmt_amount||0).toLocaleString()}</td><td>${r.direction==='in'?'وارد':'صادر'}</td><td><span class="badge-lock ${r.status==='matched'?'bg-grn':'bg-amb'}">${r.status==='matched'?'✅ مطابق':'⚠️ غير مطابق'}</span></td><td>${r.matched_source?r.matched_source+' #'+r.matched_id:'—'}</td></tr>`).join('') || '<tr><td colspan="6">لم يتم تشغيل مطابقة بنكية بعد</td></tr>';
  document.getElementById('tb-fx').innerHTML = (j.fx_history||[]).map(f=>`<tr><td>${f.base_currency}/${f.quote_currency}</td><td style="font-weight:900">${Number(f.rate).toLocaleString()}</td><td>${f.recorded_by}</td><td>${f.recorded_at}</td></tr>`).join('') || '<tr><td colspan="4">لا يوجد سجل تاريخي بعد</td></tr>';
  const seqTypes = ['sale','delivery','purchase','grn','receipt','payment','journal'];
  const sMap = {}; (j.doc_sequences||[]).forEach(s=>sMap[s.doc_type]=s);
  document.getElementById('tb-seq').innerHTML = seqTypes.map(t=>{ const s=sMap[t]||{prefix:t.toUpperCase(),last_seq:0}; return `<tr><td>${t}</td><td>${s.prefix}</td><td>${s.last_seq}</td><td><button class="gov-btn" onclick="genSeq('${t}')">توليد رقم</button></td></tr>`; }).join('');
  document.getElementById('tb-audit').innerHTML = (j.audit_logs||[]).map(l=>`<tr><td>${l.id}</td><td>${l.created_at}</td><td>${l.actor_user}</td><td>${l.actor_ip}</td><td>${l.action_type}</td><td>${l.entity_table}</td><td>${l.entity_id}</td><td style="font-family:monospace;font-size:.72rem">${String(l.row_hash||'').slice(0,18)}…</td></tr>`).join('') || '<tr><td colspan="8">لا توجد سجلات تدقيق بعد</td></tr>';
}
async function setPeriod(act){
  const j = await govPost(act, { period_key: document.getElementById('fp-key').value, notes: document.getElementById('fp-notes').value });
  alert(j.success ? '✅ تم تحديث حالة الفترة: ' + j.period_key : '❌ ' + j.error); loadGov();
}
async function createApproval(){
  const j = await govPost('create_approval', { category: document.getElementById('ap-cat').value, entity_ref: document.getElementById('ap-ref').value, amount: document.getElementById('ap-amt').value, reason: document.getElementById('ap-reason').value });
  alert(j.success ? '✅ تم إنشاء الطلب: ' + j.req_code : '❌ ' + j.error); loadGov();
}
async function decideAppr(code, decision){
  const j = await govPost('decide_approval', { req_code: code, decision });
  if (!j.success) alert('❌ ' + j.error); loadGov();
}
async function runRecon(){
  const lines = document.getElementById('rc-lines').value.trim().split('\n').filter(Boolean).map(l=>{ const [date,ref,amount,direction]=l.split(','); return {date,ref,amount:parseFloat(amount)||0,direction:(direction||'in').trim()}; });
  const j = await govPost('bank_reconcile_auto', { bank_id: 'all', lines });
  document.getElementById('rc-msg').textContent = j.success ? `✅ مطابق: ${j.matched} | غير مطابق: ${j.unmatched}` : ('❌ ' + j.error);
  loadGov();
}
async function saveFx(){
  const j = await govPost('record_fx_rate', { primary: document.getElementById('fx-base').value, secondary: document.getElementById('fx-quote').value, rate: parseFloat(document.getElementById('fx-rate').value)||0 });
  alert(j.success ? '✅ تم توثيق سعر الصرف للعملتين' : '❌ ' + j.error); loadGov();
}
async function genSeq(dt){
  const j = await govPost('next_doc_number', { doc_type: dt });
  alert(j.success ? '🔢 الرقم الذرّي التالي: ' + j.doc_number : '❌ ' + j.error); loadGov();
}
async function verifyAuditChain(){
  const j = await govPost('verify_audit_chain', {});
  document.getElementById('aud-status').textContent = j.chain_valid ? `✅ السلسلة سليمة 100% (${j.checked_rows} قيد بدون أي تلاعب)` : `🚨 كسر في السلسلة عند القيد #${j.broken_id}`;
}
async function runEncBackup(){
  const pass = document.getElementById('bk-pass').value;
  const j = await govPost('encrypted_backup', { passphrase: pass });
  if (!j.success) { alert('❌ ' + j.error); return; }
  LAST_ENC_BLOB = j.encrypted_blob;
  document.getElementById('bk-out').innerHTML = `✅ تم إنشاء النسخة المشفرة (${j.cipher_alg}) — عدد الجداول: ${j.tables_count} — الملف: <code>${j.filename}</code>`;
  const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([j.encrypted_blob], {type:'text/plain'})); a.download = j.filename; a.click();
}
async function verifyLastBackup(){
  if (!LAST_ENC_BLOB) { alert('أنشئ نسخة مشفرة أولاً'); return; }
  const j = await govPost('verify_encrypted_backup', { passphrase: document.getElementById('bk-pass').value, encrypted_blob: LAST_ENC_BLOB });
  document.getElementById('bk-out').innerHTML = j.success ? `✅ التحقق ناجح 100% — الشركة #${j.meta.tenant_id} — جداول سليمة: ${Object.keys(j.table_counts).length}` : ('❌ ' + j.error);
}
document.addEventListener('DOMContentLoaded', () => {
  const qTab = new URLSearchParams(location.search).get('tab');
  if (qTab) { const b = document.querySelector(`.gov-tab[data-t="${qTab}"]`); if (b) swTab(qTab, b); }
  loadGov();
});
</script>
</body></html>
