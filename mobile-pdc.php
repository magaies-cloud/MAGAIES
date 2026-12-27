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
<title>درع الشيكات والكمبيالات وأعمار الديون | السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{--bg:#020617;--card:#0f172a;--card2:#17253d;--inp:#090f1f;--bdr:#334155;--txt:#ffffff;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#ef4444;--sky:#0284c7;--vio:#8b5cf6;--bw:2px}
html[data-mode="light"]{--bg:#F1F5F9;--card:#FFFFFF;--card2:#E2E8F0;--inp:#FFFFFF;--bdr:#0f172a;--txt:#090400;--mut:#334155;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0369a1;--vio:#6d28d9;--bw:2.4px}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:900;padding-bottom:84px}
.hdr{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:var(--bw) solid var(--bdr);padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:8px}
.gem{width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#059669,#0284c7);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;box-shadow:0 0 14px rgba(5,150,105,.45)}
.ibtn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:6px 10px;font-size:.79rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.nav6{display:flex;gap:6px;overflow-x:auto;padding:8px 12px;background:var(--card2);border-bottom:var(--bw) solid var(--bdr);scrollbar-width:none}
.nav6::-webkit-scrollbar{display:none}
.ntab{border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.ntab.on{background:linear-gradient(135deg,#059669,#0284c7);color:#fff;border-color:#6ee7b7}
.wrap{max-width:1240px;margin:0 auto;padding:12px;display:grid;gap:12px}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:8px}
.kbox{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:16px;padding:10px 12px;display:grid;gap:3px}
.kl{font-size:.73rem;color:var(--mut)}.kv{font-size:1.22rem;font-family:monospace}
.card{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:18px;padding:14px;display:grid;gap:10px}
.chdr{display:flex;justify-content:space-between;align-items:center;font-size:.94rem;border-bottom:1.5px solid var(--bdr);padding-bottom:8px;flex-wrap:wrap;gap:6px}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.row3{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.row4{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
@media(max-width:680px){.row3,.row4{grid-template-columns:1fr 1fr}}
@media(max-width:460px){.row2,.row3,.row4{grid-template-columns:1fr}}
label{font-size:.74rem;color:var(--mut);display:block;margin-bottom:3px}
input,select{width:100%;background:var(--inp);color:var(--txt);border:var(--bw) solid var(--bdr);border-radius:11px;padding:8px 10px;font-size:.88rem;font-weight:900}
.btn{width:100%;border:none;border-radius:13px;padding:11px 14px;font-size:.9rem;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;text-decoration:none}
.b-ok{background:linear-gradient(135deg,#10b981,#047857);color:#fff}
.b-sky{background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff}
.b-gold{background:linear-gradient(135deg,#f59e0b,#b45309);color:#fff}
.b-err{background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff}
.pill{padding:3px 9px;border-radius:999px;font-size:.72rem;border:1.5px solid currentColor;white-space:nowrap;display:inline-flex;align-items:center;gap:3px}
.p-ok{color:#10b981;background:rgba(16,185,129,.12)}.p-err{color:#ef4444;background:rgba(239,68,68,.12)}.p-warn{color:#f59e0b;background:rgba(245,158,11,.12)}.p-sky{color:#38bdf8;background:rgba(56,189,248,.12)}
.tbl-wrap{overflow-x:auto;border:1.5px solid var(--bdr);border-radius:13px}
table{width:100%;border-collapse:collapse;font-size:.82rem}
th,td{padding:8px 9px;border-bottom:1px solid var(--bdr);text-align:right}
th{background:var(--card2);color:var(--mut);font-size:.76rem}
.lst{display:grid;gap:8px}
.lrow{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:10px 12px;border-radius:13px;background:var(--card2);border:1.5px solid var(--bdr);flex-wrap:wrap}
.hide{display:none!important}
.toast{position:fixed;bottom:16px;right:16px;z-index:9999;background:#0f172a;color:#fff;border:2px solid #10b981;padding:10px 15px;border-radius:13px;font-size:.84rem;box-shadow:0 10px 26px rgba(0,0,0,.45);display:none;max-width:92vw}
</style>
</head>
<body>
<header class="hdr">
  <div class="brand">
    <div class="gem">🏦</div>
    <div>
      <div style="font-size:1.03rem">درع الشيكات والكمبيالات وأعمار الديون (12×1 AI)</div>
      <div style="font-size:.7rem;color:var(--mut)">منع ارتداد الشيكات (Kyriba) • الشيكات الراجعة وأعمار الديون (HighRadius AI) • التظهير والأقساط (Odoo + الأمين) • دفاتر الشيكات (Onyx) • Positive Pay</div>
    </div>
  </div>
  <div style="display:flex;gap:5px;flex-wrap:wrap">
    <button type="button" class="ibtn" id="curBtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <a class="ibtn" href="mobile-fleet.php" style="border-color:#ea580c;color:#fdba74">🚛 أسطولي</a>
    <a class="ibtn" href="mobile-jv.php" style="border-color:#6366f1;color:#a5b4fc">⚖️ ميزان الشراكات</a>
    <a class="ibtn" href="mobile-pricing.php" style="border-color:#0ea5e9;color:#38bdf8">⚡ التسعير</a>
    <a class="ibtn" href="mobile-procurement.php" style="border-color:#f59e0b;color:#fde68a">🛡️ المشتريات</a>
    <a class="ibtn" href="mobile-governance-center.php" style="border-color:#10b981;color:#34d399">🛡️ الحوكمة</a>
    <a class="ibtn" href="mobile-dashboard.php">📱 الجوال</a>
    <button type="button" class="ibtn" onclick="toggleMode()">🌓</button>
  </div>
</header>

<nav class="nav6">
  <button type="button" class="ntab on" id="tb-cal" onclick="showTab('cal')">📅 تقويم الاستحقاق ومنع الارتداد</button>
  <button type="button" class="ntab" id="tb-aging" onclick="showTab('aging')">🚨 الشيكات الراجعة وأعمار الديون AI</button>
  <button type="button" class="ntab" id="tb-new" onclick="showTab('new')">➕ إصدار / استلام شيك أو سلسلة كمبيالات</button>
  <button type="button" class="ntab" id="tb-all" onclick="showTab('all')">📜 كل الحافظة (تظهير / تحصيل / استبدال)</button>
  <button type="button" class="ntab" id="tb-books" onclick="showTab('books')">📘 دفاتر الشيكات وتغطية البنوك</button>
</nav>

<main class="wrap">
  <section class="kpis">
    <div class="kbox" style="border-color:#ef4444"><div class="kl">🚨 شيكات راجعة / مرتدة</div><div class="kv" id="kBnc" style="color:var(--err)">0</div></div>
    <div class="kbox" style="border-color:#f59e0b"><div class="kl">📤 صادر يستحق خلال 7 أيام</div><div class="kv" id="kOut7" style="color:var(--gold)">0</div></div>
    <div class="kbox" style="border-color:#10b981"><div class="kl">📥 وارد يستحق خلال 7 أيام</div><div class="kv" id="kIn7" style="color:var(--ok)">0</div></div>
    <div class="kbox" style="border-color:#8b5cf6"><div class="kl">⏳ ديون متأخرة (أعمار الديون)</div><div class="kv" id="kOver" style="color:var(--vio)">0</div></div>
    <div class="kbox" style="border-color:#38bdf8"><div class="kl">🔒 شيكات ضمان معزولة</div><div class="kv" id="kSec" style="color:var(--sky)">0</div></div>
  </section>

  <!-- TAB 1: MATURITY CALENDAR & KYRIBA PRE-BOUNCE RADAR -->
  <section id="pane-cal" class="lst">
    <div class="card">
      <div class="chdr">
        <span>🛡️ رادار تغطية البنوك قبل 7 أيام (Kyriba + Tally Projected Balance)</span>
        <span id="ppBadge" class="pill p-ok">🔒 Positive Pay سليم 100%</span>
      </div>
      <div id="bankCovArea" class="tbl-wrap"></div>
    </div>
    <div class="card">
      <div class="chdr"><span>🔥 مستحق اليوم وخلال 7 أيام (تفادي الارتداد والنسيان)</span></div>
      <div id="calUrgentArea" class="lst"></div>
    </div>
  </section>

  <!-- TAB 2: BOUNCED CHECKS, DEBT AGING & HIGHRADIUS AI RISK -->
  <section id="pane-aging" class="lst hide">
    <div class="card">
      <div class="chdr"><span>📊 توزيع أعمار الديون للشيكات والكمبيالات غير المسددة (0-30 / 31-60 / 61-90 / +90 يوم)</span></div>
      <div class="row4">
        <div class="kbox" style="border-color:#10b981"><div class="kl">🟢 0 - 30 يوم</div><div class="kv" id="ag0">0</div></div>
        <div class="kbox" style="border-color:#f59e0b"><div class="kl">🟠 31 - 60 يوم</div><div class="kv" id="ag31">0</div></div>
        <div class="kbox" style="border-color:#ea580c"><div class="kl">🔥 61 - 90 يوم</div><div class="kv" id="ag61">0</div></div>
        <div class="kbox" style="border-color:#ef4444"><div class="kl">🚨 +90 يوم (حرج)</div><div class="kv" id="ag90" style="color:var(--err)">0</div></div>
      </div>
    </div>
    <div class="card">
      <div class="chdr"><span>🤖 مصفوفة مخاطر الارتداد واستهلاك الديون بالذكاء الاصطناعي (HighRadius AI Blacklist)</span></div>
      <div id="riskTableArea" class="tbl-wrap"></div>
    </div>
    <div class="card">
      <div class="chdr"><span>⛓️ سجل إنذارات الحوكمة الذرية للشيكات والكمبيالات (SHA-256)</span></div>
      <div id="govAlertsArea" class="lst"></div>
    </div>
  </section>

  <!-- TAB 3: CREATE SINGLE CHECK OR AUTO-INSTALLMENT PROMISSORY NOTES -->
  <section id="pane-new" class="card hide">
    <div class="chdr"><span>➕ تسجيل شيك صادر / وارد / كمبيالة / شيك ضمان — مع مولّد سلسلة الأقساط الشهرية (الأمين)</span></div>
    <div class="row4">
      <div><label>نوع الورقة المالية</label>
        <select id="cType">
          <option value="outgoing_check">📤 شيك صادر (علينا لمورد/جهة)</option>
          <option value="incoming_check">📥 شيك وارد (لنا من عميل)</option>
          <option value="promissory_note">📜 كمبيالة / سند لأمر</option>
          <option value="security_check">🔒 شيك ضمان (لا يؤثر على السيولة)</option>
        </select>
      </div>
      <div><label>اسم البنك / الخزينة</label><input id="cBank" list="banksDatalist" placeholder="مثال: بنك الخرطوم / بنك فيصل"></div>
      <div><label>رقم الشيك / بداية تسلسل الكمبيالات</label><input id="cNo" placeholder="مثال: 100501 أو NOTE-01"></div>
      <div><label>عدد الأقساط الشهرية (1 = شيك واحد)</label><input id="cInst" type="number" min="1" max="36" value="1"></div>
    </div>
    <div class="row4">
      <div><label>نوع الطرف</label><select id="cPType"><option value="customer">عميل</option><option value="supplier">مورد</option><option value="other">جهة أخرى</option></select></div>
      <div><label>اسم المستفيد / الساحب</label><input id="cParty" list="partiesDatalist" placeholder="اختر أو اكتب الاسم"></div>
      <div><label>رقم الواتساب (للتذكير التلقائي)</label><input id="cPhone" dir="ltr" placeholder="2499..."></div>
      <div><label>العملة</label><select id="cCur"><option value="SDG">ج.س (SDG)</option><option value="USD">دولار ($)</option></select></div>
    </div>
    <div class="row4">
      <div><label>إجمالي المبلغ (يُقسم على الأقساط تلقائياً)</label><input id="cAmt" type="number" step="1" value="0"></div>
      <div><label>تاريخ الإصدار</label><input id="cIss" type="date"></div>
      <div><label>تاريخ الاستحقاق (أو أول قسط)</label><input id="cDue" type="date"></div>
      <div><label>رمز المدير السري (عند تجاوز القائمة السوداء)</label><input id="cPin" type="password" dir="ltr" maxlength="8" placeholder="PIN اختياري"></div>
    </div>
    <div><label>ملاحظات / مرجع الفاتورة</label><input id="cNotes" placeholder="مثال: سداد فاتورة #204 أو إيجار مخزن"></div>
    <datalist id="banksDatalist"></datalist>
    <datalist id="partiesDatalist"></datalist>
    <button type="button" class="btn b-ok" onclick="createInstrument()">💾 حفظ وتوثيق الورقة بختم Positive Pay الذري</button>
  </section>

  <!-- TAB 4: FULL PORTFOLIO WITH LIFECYCLE ACTIONS -->
  <section id="pane-all" class="card hide">
    <div class="chdr"><span>📜 حافظة الشيكات والكمبيالات الكاملة (تحصيل / سداد جزئي / تظهير / ارتداد / استبدال)</span></div>
    <div id="allListArea" class="lst"></div>
  </section>

  <!-- TAB 5: ONYX CHECKBOOK SERIAL VAULT -->
  <section id="pane-books" class="lst hide">
    <div class="card">
      <div class="chdr"><span>📘 تسجيل دفتر شيكات جديد (Onyx Pro Serial Control — منع التكرار والضبط)</span></div>
      <div class="row4">
        <div><label>البنك</label><input id="bBank" list="banksDatalist" placeholder="مثال: بنك الخرطوم"></div>
        <div><label>من رقم شيك</label><input id="bFrom" type="number" placeholder="100501"></div>
        <div><label>إلى رقم شيك</label><input id="bTo" type="number" placeholder="100550"></div>
        <div><label>رقم الحساب</label><input id="bAcc" placeholder="اختياري"></div>
      </div>
      <button type="button" class="btn b-sky" onclick="registerCheckbook()">📘 حفظ دفتر الشيكات</button>
    </div>
    <div class="card">
      <div class="chdr"><span>📋 دفاتر الشيكات المسجلة والمتبقي منها</span></div>
      <div id="booksTableArea" class="tbl-wrap"></div>
    </div>
  </section>
</main>
<div class="toast" id="toast"></div>

<script>
window.TID = <?= (int)$activeTid ?>;
let D = { usd_rate: 2500, kpis: {}, bank_coverage: [], aging_buckets: {}, debt_risk_list: [], calendar: {}, checkbooks: [], instruments: [], parties: [], gov_alerts: [] };
let CUR = 'SDG';

const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
function fmt(n){ const v = CUR === 'USD' ? (Number(n||0) / (D.usd_rate||2500)) : Number(n||0); return v.toLocaleString('en-US',{maximumFractionDigits:2}) + (CUR==='USD'?' $':' ج.س'); }
function toast(msg, err){ const t=document.getElementById('toast'); t.textContent=msg; t.style.borderColor=err?'#ef4444':'#10b981'; t.style.display='block'; clearTimeout(t._tm); t._tm=setTimeout(()=>t.style.display='none', 4500); }
function toggleMode(){ const n=document.documentElement.getAttribute('data-mode')==='light'?'dark':'light'; document.documentElement.setAttribute('data-mode',n); localStorage.setItem('magaies_takeed_mode',n); }
document.documentElement.setAttribute('data-mode', localStorage.getItem('magaies_takeed_mode') || 'dark');
function toggleCur(){ CUR = CUR === 'SDG' ? 'USD' : 'SDG'; document.getElementById('curBtn').textContent = CUR === 'USD' ? '$ ⇄ ج.س' : 'ج.س ⇄ $'; renderAll(); }
function showTab(id){ ['cal','aging','new','all','books'].forEach(k=>{ document.getElementById('pane-'+k).classList.toggle('hide', k!==id); document.getElementById('tb-'+k).classList.toggle('on', k===id); }); }

const todayStr = new Date().toISOString().slice(0,10);
document.getElementById('cIss').value = todayStr;
document.getElementById('cDue').value = new Date(Date.now()+7*86400000).toISOString().slice(0,10);

async function apiPost(payload){
  const r = await fetch('api/pdc_engine.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
  return await r.json();
}

async function loadData(){
  try {
    const r = await fetch('api/pdc_engine.php?action=bootstrap');
    const j = await r.json();
    if(!j.success){ toast(j.error||'تعذر التحميل', true); return; }
    D = j;
    renderAll();
  } catch(e){ toast('تعذر الاتصال بمحرك الشيكات والكمبيالات', true); }
}

const typeLbl = t => ({outgoing_check:'📤 شيك صادر',incoming_check:'📥 شيك وارد',promissory_note:'📜 كمبيالة',security_check:'🔒 شيك ضمان'}[t]||t);
const stLbl = s => ({in_vault:'في الحافظة',under_collection:'تحت التحصيل',cleared:'✅ محصّل/مصروف',endorsed:'🔄 مظهّر لمورد',bounced:'🚨 راجع/مرتد',replaced:'♻️ مستبدل',cancelled:'🗑️ ملغى'}[s]||s);

function renderInstrumentRow(x){
  const active = (x.status==='in_vault'||x.status==='under_collection'||x.status==='bounced');
  const dueBadge = x.status==='bounced' ? '<span class="pill p-err">🚨 راجع/مرتد</span>' : (x.days_until_due<0 ? `<span class="pill p-err">متأخر ${Math.abs(x.days_until_due)}ي</span>` : (x.days_until_due===0 ? '<span class="pill p-warn">🔥 يستحق اليوم</span>' : `<span class="pill p-sky">بعد ${x.days_until_due}ي (${esc(x.due_date)})</span>`));
  return `<div class="lrow" style="border-color:${x.status==='bounced'||x.days_until_due<0?'#ef4444':(x.days_until_due<=7?'#f59e0b':'#334155')}">
    <div style="display:grid;gap:3px">
      <div><b>${typeLbl(x.instrument_type)} #${esc(x.check_no)}</b> — ${esc(x.party_name)} <span class="pill p-sky">${esc(x.bank_name)}</span> ${dueBadge}</div>
      <small style="color:var(--mut)">المبلغ: <b>${fmt(x.amount_sdg)}</b> • المسدد: ${fmt(x.paid_sdg)} (${x.amortization_pct}%) • المتبقي: <b>${fmt(x.remaining_sdg)}</b> • الحالة: <b>${stLbl(x.status)}</b> ${x.endorsed_to_name?('➔ '+esc(x.endorsed_to_name)):''}</small>
    </div>
    <div style="display:flex;gap:5px;flex-wrap:wrap">
      ${active?`<button type="button" class="ibtn" style="border-color:#10b981;color:#34d399" onclick="doOp(${x.id},'clear')">✅ تحصيل/صرف</button>`:''}
      ${active?`<button type="button" class="ibtn" style="border-color:#38bdf8;color:#7dd3fc" onclick="doPartial(${x.id})">💵 سداد جزئي</button>`:''}
      ${(x.instrument_type==='incoming_check'&&x.status==='in_vault')?`<button type="button" class="ibtn" style="border-color:#8b5cf6;color:#c4b5fd" onclick="doEndorse(${x.id})">🔄 تظهير</button>`:''}
      ${(x.status==='in_vault'||x.status==='under_collection')?`<button type="button" class="ibtn" style="border-color:#ef4444;color:#f87171" onclick="doBounce(${x.id})">🚨 ارتداد</button>`:''}
      ${active?`<button type="button" class="ibtn" style="border-color:#f59e0b;color:#fde68a" onclick="doReplace(${x.id})">♻️ استبدال</button>`:''}
      <a class="ibtn" target="_blank" href="${esc(x.wa_link)}">📲 واتساب</a>
    </div>
  </div>`;
}

function renderAll(){
  const k = D.kpis || {};
  document.getElementById('kBnc').textContent = (k.bounced_count||0) + ' (' + fmt(k.bounced_total_sdg||0) + ')';
  document.getElementById('kOut7').textContent = fmt(k.due_7d_outgoing_sdg || 0);
  document.getElementById('kIn7').textContent = fmt(k.due_7d_incoming_sdg || 0);
  document.getElementById('kOver').textContent = fmt(k.overdue_debt_sdg || 0);
  document.getElementById('kSec').textContent = (k.security_count||0) + ' (' + fmt(k.security_total_sdg||0) + ')';

  const pp = document.getElementById('ppBadge');
  pp.textContent = D.positive_pay_intact ? '🔒 Positive Pay سليم 100% (0 تلاعب)' : ('🚨 كسر Positive Pay: ' + D.positive_pay_broken);
  pp.className = 'pill ' + (D.positive_pay_intact ? 'p-ok' : 'p-err');

  document.getElementById('banksDatalist').innerHTML = (D.bank_coverage||[]).map(b=>`<option value="${esc(b.bank_name)}">`).join('');
  document.getElementById('partiesDatalist').innerHTML = (D.parties||[]).map(p=>`<option value="${esc(p.name)}">`).join('');

  // Bank coverage table
  document.getElementById('bankCovArea').innerHTML = D.bank_coverage.length ? `<table><thead><tr><th>البنك</th><th>الرصيد الفعلي</th><th>شيكات صادرة (7 أيام)</th><th>الرصيد المتوقّع (Tally)</th><th>حالة التغطية (Kyriba)</th></tr></thead><tbody>
    ${D.bank_coverage.map(b=>`<tr style="${b.deficit_7d?'background:rgba(239,68,68,.16)':''}"><td><b>${esc(b.bank_name)}</b></td><td>${fmt(b.actual_balance_sdg)}</td><td style="color:#f59e0b">${fmt(b.out_7d_sdg)}</td><td><b>${fmt(b.projected_7d_sdg)}</b></td><td>${b.deficit_7d?'<span class="pill p-err">🚨 خطر ارتداد — غطِّ الحساب!</span>':'<span class="pill p-ok">✅ تغطية آمنة</span>'}</td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">تظهر هنا تغطية كل بنك تلقائياً فور تسجيل أول شيك صادر.</div>';

  // Urgent calendar
  const urg = [...(D.calendar.overdue_bounced||[]), ...(D.calendar.due_today||[]), ...(D.calendar.due_7d||[])];
  document.getElementById('calUrgentArea').innerHTML = urg.map(renderInstrumentRow).join('') || '<div style="text-align:center;color:var(--ok);padding:12px">✅ لا توجد شيكات متأخرة أو مستحقة خلال الأيام السبعة القادمة.</div>';

  // Debt Aging
  const ag = D.aging_buckets || {};
  document.getElementById('ag0').textContent = fmt(ag.b0_30 || 0);
  document.getElementById('ag31').textContent = fmt(ag.b31_60 || 0);
  document.getElementById('ag61').textContent = fmt(ag.b61_90 || 0);
  document.getElementById('ag90').textContent = fmt(ag.b90_plus || 0);

  // Risk & Debt Consumption table
  document.getElementById('riskTableArea').innerHTML = D.debt_risk_list.length ? `<table><thead><tr><th>العميل / الطرف</th><th>شيكات راجعة</th><th>المديونية النشطة</th><th>المسدد (الاستهلاك)</th><th>أقصى تأخير</th><th>خطر AI</th><th>توصية الحوكمة</th></tr></thead><tbody>
    ${D.debt_risk_list.map(r=>`<tr style="${r.tier==='blacklisted'?'background:rgba(239,68,68,.16)':''}"><td><b>${esc(r.party_name)}</b></td><td style="color:${r.bounced_count>0?'#ef4444':'#10b981'}">${r.bounced_count} (${fmt(r.bounced_sdg)})</td><td><b>${fmt(r.active_debt_sdg)}</b></td><td>${fmt(r.paid_sdg)}</td><td>${r.max_overdue_days} يوم</td><td><span class="pill ${r.tier==='blacklisted'?'p-err':(r.tier==='warning'?'p-warn':'p-ok')}">${r.ai_risk_score}/100</span></td><td><small>${esc(r.ai_advice)}</small></td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد بيانات أعمار ديون أو مخاطر ارتداد بعد.</div>';

  document.getElementById('allListArea').innerHTML = D.instruments.map(renderInstrumentRow).join('') || '<div style="text-align:center;color:var(--mut);padding:14px">الحافظة فارغة — سجّل أول شيك أو كمبيالة من تبويب ➕.</div>';

  document.getElementById('booksTableArea').innerHTML = D.checkbooks.length ? `<table><thead><tr><th>البنك</th><th>من رقم</th><th>إلى رقم</th><th>آخر رقم مستخدم</th><th>المتبقي</th><th>الحالة</th></tr></thead><tbody>
    ${D.checkbooks.map(b=>`<tr><td><b>${esc(b.bank_name)}</b></td><td>${b.serial_from}</td><td>${b.serial_to}</td><td>${b.last_used_serial}</td><td><b>${Math.max(0, b.serial_to - b.last_used_serial)}</b></td><td><span class="pill ${b.status==='active'?'p-ok':'p-warn'}">${esc(b.status)}</span></td></tr>`).join('')}
  </tbody></table>` : '<div style="padding:12px;text-align:center;color:var(--mut)">لا توجد دفاتر شيكات مسجلة بعد.</div>';

  document.getElementById('govAlertsArea').innerHTML = D.gov_alerts.map(a=>`
    <div class="lrow" style="border-color:${a.severity==='critical'?'#ef4444':'#334155'}"><div><div>${esc(a.details)}</div><small style="color:var(--mut)">${esc(a.created_at)} • ⛓️ #${esc((a.seal_hash||'').slice(0,10))}</small></div><span class="pill ${a.severity==='critical'?'p-err':'p-ok'}">${esc(a.event_type)}</span></div>`).join('') || '<div style="text-align:center;color:var(--mut)">سجل حوكمة الشيكات نظيف.</div>';
}

async function createInstrument(){
  const j = await apiPost({
    action:'create_instrument', instrument_type: document.getElementById('cType').value,
    bank_name: document.getElementById('cBank').value.trim(), check_no: document.getElementById('cNo').value.trim(),
    installments_count: Number(document.getElementById('cInst').value || 1), party_type: document.getElementById('cPType').value,
    party_name: document.getElementById('cParty').value.trim(), party_phone: document.getElementById('cPhone').value.trim(),
    currency: document.getElementById('cCur').value, amount: Number(document.getElementById('cAmt').value || 0),
    issue_date: document.getElementById('cIss').value, due_date: document.getElementById('cDue').value,
    notes: document.getElementById('cNotes').value.trim(), manager_pin: document.getElementById('cPin').value.trim()
  });
  if(!j.success){ toast(j.error||'تم الحظر الوقائي', true); await loadData(); return; }
  toast(j.pre_bounce_warning ? j.pre_bounce_warning : ('✅ تم توثيق ' + j.count + ' ورقة مالية بختم Positive Pay'), !!j.pre_bounce_warning);
  document.getElementById('cNo').value=''; document.getElementById('cPin').value='';
  await loadData(); showTab('cal');
}

async function doOp(id, op, extra={}){
  const j = await apiPost(Object.assign({ action:'transition_status', instrument_id: id, operation: op }, extra));
  if(!j.success){ toast(j.error||'فشلت العملية', true); return; }
  toast(j.message || '✅ تم التحديث');
  await loadData();
}
function doPartial(id){ const a=Number(prompt('أدخل مبلغ السداد/الاستهلاك الجزئي (ج.س):')||0); if(a>0) doOp(id,'partial_pay',{pay_amount_sdg:a}); }
function doEndorse(id){ const n=prompt('اسم المورد الذي ظُهّر له الشيك:'); if(n&&n.trim()) doOp(id,'endorse',{endorsed_to_name:n.trim()}); }
function doBounce(id){ const r=prompt('سبب ارتداد/رجوع الشيك:','عدم كفاية الرصيد (NSF)'); if(r===null)return; const f=Number(prompt('رسوم/غرامة الارتداد (ج.س):','0')||0); doOp(id,'bounce',{bounce_reason:r,bounce_fee_sdg:f}); }
function doReplace(id){ const n=prompt('رقم الشيك/الكمبيالة البديلة:'); if(!n)return; const d=prompt('تاريخ الاستحقاق الجديد (YYYY-MM-DD):', todayStr); if(!d)return; const p=prompt('رمز المدير السري (Manager PIN):')||''; doOp(id,'replace',{new_check_no:n.trim(),new_due_date:d.trim(),manager_pin:p.trim()}); }

async function registerCheckbook(){
  const j = await apiPost({ action:'register_checkbook', bank_name: document.getElementById('bBank').value.trim(), serial_from: Number(document.getElementById('bFrom').value||0), serial_to: Number(document.getElementById('bTo').value||0), account_ref: document.getElementById('bAcc').value.trim() });
  if(!j.success){ toast(j.error||'فشل التسجيل', true); return; }
  toast('✅ تم تسجيل دفتر الشيكات بنجاح');
  await loadData();
}

loadData();
</script>
<script src="js/mobile-offline-5suite.js?v=2027_12_27_v182"></script>
<script src="js/mobile-top-chrome-2027.js?v=2027_12_27_v182" defer></script>
<script src="js/mobile-14-constitution.js?v=2027_12_27_v182" defer></script>
</body>
</html>
