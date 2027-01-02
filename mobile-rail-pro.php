<?php
if (file_exists(__DIR__ . '/db_bridge.php')) require_once __DIR__ . '/db_bridge.php';
if (file_exists(__DIR__ . '/mobile_auth_guard.php')) require_once __DIR__ . '/mobile_auth_guard.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (function_exists('requireMobileAuth')) requireMobileAuth($pdo, false);
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: private, max-age=0, must-revalidate');
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<meta name="theme-color" content="#07101f">
<title>السيطرة ERP — الواجهة الجانبية التنفيذية (Rail OS)</title>
<link rel="manifest" href="manifest-live.php?v=2027_24k_v13">
<style>
:root{--bg:#060d1c;--rail:#0b152a;--card:#0f1d38;--card2:#142547;--bdr:#2a4068;--txt:#f8fafc;--mut:#94a3b8;--acc:#38bdf8;--ok:#10b981;--warn:#f59e0b;--err:#ef4444;--bw:1.8px}
html[data-mode="light"]{--bg:#F2E7D0;--rail:#FFFDF7;--card:#FFFFFF;--card2:#F8EFE0;--bdr:#1E293B;--txt:#090400;--mut:#2B1707;--acc:#0369a1;--ok:#047857;--warn:#b45309;--err:#b91c1c;--bw:3px}
*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
html,body{height:100%;max-width:100vw;overflow:hidden;font-family:var(--magaiees-active-font, Cairo, Tajawal, system-ui, sans-serif);background:var(--bg);color:var(--txt);font-weight:900;font-size:calc(15px * var(--magaiees-font-scale, 1))}
.app{display:flex;height:100dvh;width:100%}
/* Right Vertical Smart Rail (School #3: Sidebar OS — Unified Bold Typography) */
.rail{width:78px;flex-shrink:0;background:var(--rail);border-left:var(--bw) solid var(--bdr);display:flex;flex-direction:column;align-items:center;padding:10px 5px;gap:8px;overflow-y:auto;scrollbar-width:none}
.rail::-webkit-scrollbar{display:none}
.rail-logo{width:48px;height:48px;border-radius:15px;background:linear-gradient(135deg,#0284c7,#0f172a);border:2.5px solid #10b981;display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0}
.rail-logo img{width:30px;height:30px;object-fit:contain}
.rail-btn{width:66px;min-height:58px;border-radius:15px;border:var(--bw) solid transparent;background:transparent;color:var(--mut);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;font-size:12px;font-weight:900;line-height:1.15;cursor:pointer;transition:.12s}
.rail-btn .ic{font-size:21px;line-height:1}
.rail-btn.active{background:var(--card2);border-color:var(--acc);color:var(--txt);box-shadow:0 4px 12px rgba(2,132,199,.25)}
.rail-spacer{flex:1}
/* Main Workspace */
.main{flex:1;min-width:0;display:flex;flex-direction:column;height:100%;position:relative;overflow:hidden}
.topbar{height:44px;flex-shrink:0;padding:0 10px;background:var(--rail);border-bottom:var(--bw) solid var(--bdr);display:flex;align-items:center;justify-content:space-between;gap:6px}
.top-title{font-size:14.5px;font-weight:900;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.top-acts{display:flex;align-items:center;gap:5px}
.pill{height:31px;padding:0 8px;border-radius:9px;border:var(--bw) solid var(--bdr);background:var(--card);color:var(--txt);font-size:12.5px;font-weight:900;display:inline-flex;align-items:center;gap:4px;cursor:pointer;text-decoration:none}
.fx-pill{font-family:monospace;font-size:14px;color:var(--ok);border-color:var(--ok)}
.canvas{flex:1;overflow-y:auto;padding:10px;display:grid;gap:10px;align-content:start}
.card{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:18px;padding:13px;display:grid;gap:9px;box-shadow:0 4px 14px rgba(0,0,0,.14)}
.card-h{display:flex;justify-content:space-between;align-items:center;font-size:15px;font-weight:900}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.grid3{display:grid;grid-template-columns:repeat(3,1fr);gap:7px}
.kpi{background:var(--card2);border:var(--bw) solid var(--bdr);border-radius:14px;padding:10px;display:grid;gap:3px}
.kpi .lb{font-size:12.5px;font-weight:900;color:var(--mut)}
.kpi .vl{font-size:19px;font-weight:900;font-family:monospace}
.act{padding:12px 6px;border-radius:14px;border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);text-align:center;font-size:13.5px;font-weight:900;display:flex;flex-direction:column;align-items:center;gap:5px;cursor:pointer;text-decoration:none}
.act .bi{font-size:22px}
.row-item{display:flex;justify-content:space-between;align-items:center;padding:10px 11px;border-radius:12px;background:var(--card2);border:var(--bw) solid var(--bdr);font-size:13.5px;font-weight:900;gap:8px}
.bar-bg{height:12px;border-radius:999px;background:rgba(148,163,184,.22);overflow:hidden;border:1px solid rgba(148,163,184,.28)}
.bar-fill{height:100%;border-radius:999px;box-shadow:inset 0 2px 0 rgba(255,255,255,.35)}
.switcher{position:fixed;inset:0;z-index:9999;background:rgba(2,6,23,.82);display:none;align-items:center;justify-content:center;padding:16px}
.switcher.open{display:flex}
.sw-box{width:100%;max-width:360px;background:var(--card);border:var(--bw) solid var(--acc);border-radius:22px;padding:16px;display:grid;gap:10px}
.sw-opt{padding:12px;border-radius:14px;border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);text-decoration:none;display:flex;align-items:center;gap:10px;font-size:13px;font-weight:900}
.sw-opt.cur{border-color:var(--ok)}
.inp{width:100%;padding:9px 12px;border-radius:12px;border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);font-size:13px;font-weight:900;outline:none}
</style>
<script>(function(){var m=localStorage.getItem('mg_v3_mode')||(localStorage.getItem('ui_theme')==='light'?'light':'dark');document.documentElement.setAttribute('data-mode',m);})();</script>
    <script src="js/lang.js?v=2027"></script>
</head>
<body>
<div class="app">
  <!-- Right Executive Vertical Rail -->
  <aside class="rail" aria-label="الشريط الجانبي">
    <div class="rail-logo" onclick="window.location.href='mobile-fintech-cards.php'" title="الانتقال للواجهة 4"><img src="assets/logo.png?v=saytara_gold_v4" alt="السيطرة"></div>
    <button class="rail-btn active" data-sec="home" onclick="go('home')"><span class="ic">🍩</span><span>نظرة عامة</span></button>
    <button class="rail-btn" data-sec="aging" onclick="go('aging')"><span class="ic">🔻</span><span>الديون</span></button>
    <button class="rail-btn" onclick="if(window.openMobileVisualReports)window.openMobileVisualReports('risks')"><span class="ic">🛡️</span><span>المخاطر</span></button>
    <button class="rail-btn" data-sec="items" onclick="go('items')"><span class="ic">📦</span><span>الأصناف</span></button>
    <button class="rail-btn" data-sec="ledger" onclick="go('ledger')"><span class="ic">📖</span><span>الأستاذ</span></button>
    <button class="rail-btn" data-sec="ops" onclick="go('ops')"><span class="ic">⚡</span><span>العمليات</span></button>
    <div class="rail-spacer"></div>
    <button class="rail-btn" onclick="toggleMode()" title="فاتح / داكن"><span class="ic" id="modeIc">☀️</span><span>السمة</span></button>
    <button class="rail-btn" onclick="openSwitcher()" title="تبديل الواجهات"><span class="ic">⇄</span><span>الواجهات</span></button>
  </aside>

  <div class="main">
    <div id="mgMobileTopChrome" class="mg-top-chrome">
      <header class="topbar">
        <div class="top-title" id="secTitle">🧭 لوحة القيادة الجانبية</div>
        <div class="top-acts">
          <span class="pill fx-pill" id="fxBox">$ ...</span>
          <button class="pill" onclick="togglePrivacy()" id="eyeBtn" title="إخفاء الأرقام">👁️</button>
          <button class="pill" onclick="loadData(true)" title="تحديث حي">🔄</button>
          <a class="pill" href="mobile-dashboard.php?layout=classic" style="background:#dc2626;border-color:#fca5a5;color:#fff;text-decoration:none" title="خروج للرئيسية" aria-label="خروج">✕</a>
        </div>
      </header>
    </div>
    <div id="guardianMountSlot" style="padding:8px 10px 0"></div>
    <main class="canvas" id="canvas"><div class="card" style="text-align:center">⏳ جاري تحميل المؤشرات الحية من قاعدة البيانات...</div></main>
  </div>
</div>

<!-- Zero-Overhead UI School Switcher -->
<div class="switcher" id="uiSwitcher" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="sw-box">
    <div class="card-h"><span>🎨 اختر مدرسة الواجهة (ملف مستقل بصفر ثقل)</span><button class="pill" onclick="document.getElementById('uiSwitcher').classList.remove('open')">✕</button></div>
    <a class="sw-opt cur" href="mobile-rail-pro.php"><span>🧭</span><div><div>3. الشريط الجانبي التنفيذي (الحالية)</div><small style="opacity:.7">شريط أيقونات جانبي + تقارير بصرية فورية</small></div></a>
    <a class="sw-opt" href="mobile-fintech-cards.php"><span>💳</span><div><div>4. واجهة البطاقات البنكية (Fintech)</div><small style="opacity:.7">بطاقة سيولة 3D + أزرار دائرية + حركات بنكية</small></div></a>
    <a class="sw-opt" href="mobile-dashboard.php?layout=classic"><span>🏛️</span><div><div>1. الواجهة الكلاسيكية الشاملة</div><small style="opacity:.7">كافة النماذج والأدوات المحاسبية الكاملة</small></div></a>
    <a class="sw-opt" href="mobile-dashboard.php?layout=zen_global"><span>✨</span><div><div>2. الواجهة العالمية المبسّطة</div><small style="opacity:.7">بطاقات كبيرة 2×3 بصفر تشتت</small></div></a>
  </div>
</div>

<script>
const S={data:null,sec:'home',priv:false,q:''};
const fmt=n=>{if(S.priv)return'••••';const v=Number(n||0);if(Math.abs(v)>=1e6)return(v/1e6).toFixed(1)+'M';if(Math.abs(v)>=1e4)return(v/1e3).toFixed(1)+'K';return Math.round(v).toLocaleString('en-US');};
const esc=s=>String(s??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
function hdrs(){const h={Accept:'application/json'},t=localStorage.getItem('saas_token')||localStorage.getItem('authToken')||'',tid=localStorage.getItem('currentTenantId')||'';if(t){h.Authorization='Bearer '+t;h['X-Auth-Token']=t;}if(tid)h['X-Tenant-Id']=tid;return h;}
function openSwitcher(){document.getElementById('uiSwitcher').classList.add('open');}
function toggleMode(){const cur=document.documentElement.getAttribute('data-mode')==='light'?'dark':'light';document.documentElement.setAttribute('data-mode',cur);localStorage.setItem('mg_v3_mode',cur);document.getElementById('modeIc').textContent=cur==='light'?'🌙':'☀️';}
function togglePrivacy(){S.priv=!S.priv;document.getElementById('eyeBtn').textContent=S.priv?'🙈':'👁️';render();}

function svgDonut(segs,top,sub,sz=126){const r=46,c=2*Math.PI*r,tot=Math.max(1,segs.reduce((a,x)=>a+Math.max(0,x.v),0));let o=0;const p=segs.filter(x=>x.v>0).map(x=>{const l=(x.v/tot)*c;const s=`<circle cx="64" cy="64" r="${r}" fill="none" stroke="${x.c}" stroke-width="18" stroke-dasharray="${l.toFixed(1)} ${(c-l).toFixed(1)}" stroke-dashoffset="${(-o).toFixed(1)}" transform="rotate(-90 64 64)"/>`;o+=l;return s;}).join('');return `<svg viewBox="0 0 128 128" width="${sz}" height="${sz}" style="flex-shrink:0"><circle cx="64" cy="64" r="${r}" fill="none" stroke="rgba(148,163,184,.2)" stroke-width="18"/>${p}<text x="64" y="61" text-anchor="middle" fill="currentColor" font-size="14" font-weight="900">${esc(top)}</text><text x="64" y="76" text-anchor="middle" fill="currentColor" opacity=".7" font-size="9.5" font-weight="800">${esc(sub)}</text></svg>`;}
function svgFunnel(st){const w=260,h=36,g=6;return `<svg viewBox="0 0 ${w} ${st.length*(h+g)}" style="width:100%;max-width:280px;display:block;margin:0 auto">${st.map((s,i)=>{const tw=w-i*42,bw=w-(i+1)*42,x1=(w-tw)/2,x2=x1+tw,x3=(w-bw)/2+bw,x4=(w-bw)/2,y=i*(h+g);return `<polygon points="${x1},${y} ${x2},${y} ${x3},${y+h} ${x4},${y+h}" fill="${s.c}"/><text x="${w/2}" y="${y+15}" text-anchor="middle" fill="#fff" font-size="11" font-weight="900">${esc(s.l)}</text><text x="${w/2}" y="${y+29}" text-anchor="middle" fill="#fff" font-size="10.5" font-weight="800">${fmt(s.v)} (${s.n})</text>`;}).join('')}</svg>`;}
function blocks(list,cols){if(!list.length)return'<div style="text-align:center;opacity:.7;font-size:12px">لا توجد بيانات بعد</div>';const mx=Math.max(1,...list.map(x=>x.v));return list.map((x,i)=>`<div style="display:grid;gap:3px"><div style="display:flex;justify-content:space-between;font-size:11.5px"><span>${i+1}. ${esc(x.l)}</span><b style="font-family:monospace">${esc(x.d||fmt(x.v))}</b></div><div class="bar-bg"><div class="bar-fill" style="width:${Math.max(8,Math.round(x.v/mx*100))}%;background:${cols[i%cols.length]}"></div></div></div>`).join('');}

function metrics(){
  const d=S.data||{},rate=Number(d.currency_rate_usd||2850)||2850;
  const cash=(d.safes||[]).reduce((a,x)=>a+Number(x.balance_sdg??x.balance??0),0);
  const bank=(d.banks||[]).reduce((a,x)=>a+Number(x.balance_sdg??x.balance??0),0);
  const sales=(d.sales_invoices||[]).reduce((a,x)=>a+Number(x.total_val??x.total??0),0);
  const pur=(d.purchase_invoices||[]).reduce((a,x)=>a+Number(x.total_val??x.total??0),0);
  const recv=(d.customers||[]).reduce((a,x)=>a+Math.max(0,Number(x.balance_sdg??x.balance??0)),0);
  const pay=(d.suppliers||[]).reduce((a,x)=>a+Math.max(0,Number(x.balance_sdg??x.balance??0)),0);
  const ag=d.aging_debtors||[];
  const b0=ag.filter(x=>x.bucket==='0_30'),b31=ag.filter(x=>x.bucket==='31_60'),b90=ag.filter(x=>x.bucket==='90_plus');
  const sumA=a=>a.reduce((s,x)=>s+Number(x.amountSdg||0),0);
  const imap={};(d.items||[]).forEach(i=>{if(i.name)imap[i.name]={l:i.name,q:0,r:0,st:Number(i.stock??i.quantity??0)};});
  (d.sales_invoices||[]).forEach(iv=>(iv.items||iv.lines||[]).forEach(l=>{const n=l.name||l.item_name||'';if(!n)return;if(!imap[n])imap[n]={l:n,q:0,r:0,st:0};imap[n].q+=Number(l.qty||1);imap[n].r+=Number(l.total||(l.qty||1)*(l.price||0));}));
  const arr=Object.values(imap);
  const topI=[...arr].sort((a,b)=>(b.r||b.q)-(a.r||a.q)).slice(0,6).map(x=>({l:x.l,v:x.r||x.q||x.st,d:x.r>0?fmt(x.r)+' ('+x.q+')':'مخزون '+x.st}));
  const lowI=[...arr].sort((a,b)=>(a.q-b.q)||(b.st-a.st)).slice(0,6).map(x=>({l:x.l,v:Math.max(1,x.st),d:'مباع '+x.q+' • متاح '+x.st}));
  return {rate,cash,bank,liq:cash+bank,sales,pur,recv,pay,ag,b0,b31,b90,sumA,topI,lowI,customers:d.customers||[],suppliers:d.suppliers||[]};
}

function go(sec){S.sec=sec;document.querySelectorAll('.rail-btn[data-sec]').forEach(b=>b.classList.toggle('active',b.dataset.sec===sec));const t={home:'🧭 لوحة القيادة البصرية',aging:'🔻 قرطاس أعمار الديون',items:'📦 تحليل الأصناف والمخزن',ledger:'📖 دفتر الأستاذ العام',ops:'⚡ العمليات السريعة'};document.getElementById('secTitle').textContent=t[sec]||'السيطرة';render();}

function render(){
  const c=document.getElementById('canvas'),m=metrics();
  document.getElementById('fxBox').textContent='$ '+Math.round(m.rate).toLocaleString('en-US');
  if(S.sec==='home'){
    c.innerHTML=`
      <div class="card"><div class="card-h"><span>🍩 المركز المالي بلمحة واحدة</span><span style="color:var(--ok);font-size:11px">● حي</span></div>
        <div style="display:flex;align-items:center;gap:12px">${svgDonut([{c:'#10b981',v:m.cash},{c:'#0284c7',v:m.bank},{c:'#f59e0b',v:m.recv},{c:'#ef4444',v:m.pay}],fmt(m.liq),'السيولة')}
          <div style="flex:1;display:grid;gap:6px;font-size:12px">
            <div>🟢 الخزينة: <b>${fmt(m.cash)}</b></div><div>🔵 البنوك: <b>${fmt(m.bank)}</b></div>
            <div>🟠 لنا (عملاء): <b>${fmt(m.recv)}</b></div><div>🔴 علينا (موردين): <b>${fmt(m.pay)}</b></div>
          </div></div></div>
      <div class="grid2">
        <div class="kpi" style="border-right:4px solid var(--ok)"><span class="lb">📈 إجمالي المبيعات</span><span class="vl" style="color:var(--ok)">${fmt(m.sales)}</span></div>
        <div class="kpi" style="border-right:4px solid var(--warn)"><span class="lb">🛒 إجمالي المشتريات</span><span class="vl" style="color:var(--warn)">${fmt(m.pur)}</span></div>
      </div>
      <div class="card"><div class="card-h"><span>⚡ اختصارات تنفيذية</span></div>
        <div class="grid3">
          <a class="act" href="mobile-takeed.php" style="border-color:#f59e0b"><span class="bi">✓</span><span>تأكيد</span></a>
          <a class="act" href="mobile-cashier.php" style="border-color:#10b981"><span class="bi">🛒</span><span>كاشير POS</span></a>
          <a class="act" href="mobile-makhzani.php" style="border-color:#8b5cf6"><span class="bi">📦</span><span>مخزني والمندوب</span></a>
        <a class="act" href="mobile-procurement.php" style="border-color:#f59e0b"><span class="bi">🛡️</span><span>الدرع الذكي للمشتريات</span></a>
        <a class="act" href="mobile-pricing.php" style="border-color:#0ea5e9"><span class="bi">⚡</span><span>درع التسعير الذكي</span></a>
        <a class="act" href="mobile-fleet.php" style="border-color:#ea580c"><span class="bi">🚛</span><span>أسطولي الذكي</span></a>
        <a class="act" href="mobile-pdc.php" style="border-color:#059669"><span class="bi">🏦</span><span>درع الشيكات والكمبيالات</span></a>
        <a class="act" href="mobile-jv.php" style="border-color:#6366f1"><span class="bi">⚖️</span><span>ميزان الشراكات</span></a>
        <a class="act" href="mobile-labor.php" style="border-color:#eab308"><span class="bi">👷</span><span>أجور العمال</span></a>
        <a class="act" href="mobile-projects.php" style="border-color:#0284c7"><span class="bi">🏗️</span><span>مشاريعي</span></a>
        <a class="act" href="mobile-mfg.php" style="border-color:#ec4899"><span class="bi">🏭</span><span>مصنعي</span></a>
        <a class="act" href="mobile-rentals.php" style="border-color:#14b8a6"><span class="bi">🔑</span><span>إيجاراتي</span></a>
        <a class="act" href="mobile-zakat.php" style="border-color:#10b981"><span class="bi">🕌</span><span>زكاتي</span></a>
        <a class="act" href="mobile-schedule.php" style="border-color:#6366f1"><span class="bi">🗓️</span><span>مواعيدي</span></a>
        <a class="act" href="mobile-crm.php" style="border-color:#f97316"><span class="bi">🤝</span><span>عملائي</span></a>
        <a class="act" href="mobile-bookings.php" style="border-color:#06b6d4"><span class="bi">📅</span><span>حجوزاتي</span></a>
        </div></div>`;
  }else if(S.sec==='aging'){
    c.innerHTML=`
      <div class="card"><div class="card-h"><span>🔻 قرطاس أعمار الديون</span><b>${m.ag.length} عميل</b></div>
        ${svgFunnel([{l:'جاري 0-30 يوم',v:m.sumA(m.b0),n:m.b0.length,c:'#059669'},{l:'متأخر 31-60 يوم',v:m.sumA(m.b31),n:m.b31.length,c:'#d97706'},{l:'حرج +90 يوم',v:m.sumA(m.b90),n:m.b90.length,c:'#dc2626'}])}
      </div>
      <div class="card"><div class="card-h"><span>🧱 أعلى العملاء مديونية</span></div>
        ${blocks(m.ag.slice(0,8).map(x=>({l:x.name,v:Number(x.amountSdg||0),d:fmt(x.amountSdg)+' ('+x.daysOverdue+'ي)'})),['#dc2626','#ea580c','#d97706','#0284c7','#059669'])}
      </div>`;
  }else if(S.sec==='items'){
    c.innerHTML=`
      <div class="card"><div class="card-h"><span>🔥 الأصناف الأكثر مبيعاً (مكعبات)</span></div>${blocks(m.topI,['#059669','#10b981','#0284c7','#6366f1','#8b5cf6','#0ea5e9'])}</div>
      <div class="card"><div class="card-h"><span>🧊 الأصناف الأقل حركة / الراكدة</span></div>${blocks(m.lowI,['#dc2626','#e11d48','#d97706','#f59e0b','#64748b','#475569'])}</div>`;
  }else if(S.sec==='ledger'){
    c.innerHTML=`
      <div class="card"><div class="card-h"><span>📖 دفتر الأستاذ العام (كشف الحساب)</span></div>
        <input id="railLedgerSearchInp" type="search" class="inp" placeholder="🔍 ابحث باسم العميل أو المورد..." value="${esc(S.q)}" autocomplete="off" oninput="onRailLedgerSearch(this.value)">
        <div id="glDetail"></div>
        <div id="railLedgerList"></div>
      </div>`;
    renderRailLedgerList();
  }else{
    c.innerHTML=`<div class="card"><div class="card-h"><span>⚡ كافة الشاشات التشغيلية</span></div>
      <div class="grid2">
        <a class="act" href="mobile-takeed.php" style="border-color:#f59e0b"><span class="bi">✓</span><span>تأكيد الإشعارات</span></a>
        <a class="act" href="mobile-cashier.php" style="border-color:#10b981"><span class="bi">🛒</span><span>منظومة كاشير POS</span></a>
        <a class="act" href="mobile-governance-center.php" style="border-color:#f59e0b"><span class="bi">🛡️</span><span>غرفة الحوكمة 5×1</span></a>
        <a class="act" href="mobile-makhzani.php" style="border-color:#8b5cf6"><span class="bi">📦</span><span>مخزني والمندوب</span></a>
        <a class="act" href="mobile-procurement.php" style="border-color:#f59e0b"><span class="bi">🛡️</span><span>الدرع الذكي للمشتريات</span></a>
        <a class="act" href="mobile-pricing.php" style="border-color:#0ea5e9"><span class="bi">⚡</span><span>درع التسعير الذكي</span></a>
        <a class="act" href="mobile-fleet.php" style="border-color:#ea580c"><span class="bi">🚛</span><span>أسطولي الذكي</span></a>
        <a class="act" href="mobile-pdc.php" style="border-color:#059669"><span class="bi">🏦</span><span>درع الشيكات والكمبيالات</span></a>
        <a class="act" href="mobile-jv.php" style="border-color:#6366f1"><span class="bi">⚖️</span><span>ميزان الشراكات</span></a>
        <a class="act" href="mobile-labor.php" style="border-color:#eab308"><span class="bi">👷</span><span>أجور العمال</span></a>
        <a class="act" href="mobile-projects.php" style="border-color:#0284c7"><span class="bi">🏗️</span><span>مشاريعي</span></a>
        <a class="act" href="mobile-mfg.php" style="border-color:#ec4899"><span class="bi">🏭</span><span>مصنعي</span></a>
        <a class="act" href="mobile-rentals.php" style="border-color:#14b8a6"><span class="bi">🔑</span><span>إيجاراتي</span></a>
        <a class="act" href="mobile-zakat.php" style="border-color:#10b981"><span class="bi">🕌</span><span>زكاتي</span></a>
        <a class="act" href="mobile-schedule.php" style="border-color:#6366f1"><span class="bi">🗓️</span><span>مواعيدي</span></a>
        <a class="act" href="mobile-crm.php" style="border-color:#f97316"><span class="bi">🤝</span><span>عملائي</span></a>
        <a class="act" href="mobile-bookings.php" style="border-color:#06b6d4"><span class="bi">📅</span><span>حجوزاتي</span></a>
        <a class="act" href="mobile-masroofy.php" style="border-color:#ec4899"><span class="bi">👛</span><span>منظومة مصروفي</span></a>
        <a class="act" href="mobile-siyolaty.php" style="border-color:#06b6d4"><span class="bi">💧</span><span>منظومة سيولتي</span></a>
        <a class="act" href="mobile-dashboard.php?op=purchase"><span class="bi">🛒</span><span>فاتورة مشتريات</span></a>
        <a class="act" href="mobile-voucher.php"><span class="bi">💵</span><span>سند قبض / صرف</span></a>
        <button class="act" onclick="go('ledger')"><span class="bi">📖</span><span>دفتر الأستاذ العام</span></button>
        <button class="act" onclick="go('aging')"><span class="bi">🔻</span><span>أعمار الديون</span></button>
        <a class="act" href="dashboard.php?force_desktop=1"><span class="bi">💻</span><span>نسخة اللابتوب</span></a>
      </div></div>`;
  }
}

let _railSearchTm=null;
function normAr(s){return String(s||'').toLowerCase().replace(/[\u064B-\u065F\u0670\u0640]/g,'').replace(/[أإآ]/g,'ا').replace(/ة/g,'ه').replace(/ى/g,'ي').replace(/\s+/g,' ').trim();}
function onRailLedgerSearch(v){S.q=String(v||'');clearTimeout(_railSearchTm);_railSearchTm=setTimeout(renderRailLedgerList,180);}
function renderRailLedgerList(){
  const box=document.getElementById('railLedgerList');if(!box)return;
  const m=metrics(),q=normAr(S.q);
  const all=[...m.customers.map(x=>({id:x.id,name:x.name,type:'customer',lb:'عميل',bal:Number(x.balance_sdg??x.balance??0)})),...m.suppliers.map(x=>({id:x.id,name:x.name,type:'supplier',lb:'مورد',bal:Number(x.balance_sdg??x.balance??0)}))].filter(x=>!q||normAr(x.name).includes(q));
  box.innerHTML=all.slice(0,30).map(a=>`<div class="row-item" style="cursor:pointer" onclick="openGL('${esc(a.type)}','${esc(a.id)}','${esc(a.name)}')"><div><div>${esc(a.name)}</div><small style="color:var(--mut)">${a.lb} — دفتر الأستاذ العام</small></div><b style="font-family:monospace;color:${a.bal>=0?'var(--ok)':'var(--err)'}">${fmt(a.bal)}</b></div>`).join('')||'<div style="text-align:center;opacity:.7;padding:12px">لا توجد حسابات مطابقة</div>';
}

async function openGL(type,id,name){
  const box=document.getElementById('glDetail');if(!box)return;
  box.innerHTML='<div class="kpi">⏳ جاري جلب حركات دفتر الأستاذ العام لـ '+esc(name)+'...</div>';
  try{
    const r=await fetch(`api/ar_ap_ledger.php?type=${encodeURIComponent(type)}&party_id=${encodeURIComponent(id)}&name=${encodeURIComponent(name)}`,{credentials:'same-origin',headers:hdrs()}).then(x=>x.json());
    const rows=r?.entries||r?.rows||r?.ledger||[];
    box.innerHTML=`<div class="kpi" style="border-color:var(--acc)"><div class="card-h"><span>📖 أستاذ عام: ${esc(name)}</span><div style="display:flex;align-items:center;gap:6px"><b>الرصيد: ${fmt(r?.balance||0)}</b><button type="button" class="pill" style="background:#dc2626;color:#fff;border-color:#fca5a5" onclick="document.getElementById('glDetail').innerHTML=''">✕</button></div></div>${rows.slice(0,15).map(x=>`<div style="display:flex;justify-content:space-between;font-size:11px;border-top:1px solid rgba(148,163,184,.2);padding-top:4px"><span>${esc(x.description||x.ref_no||'قيد')} (${esc((x.date||x.created_at||'').slice(0,10))})</span><b style="font-family:monospace">${x.debit>0?'+'+fmt(x.debit):'-'+fmt(x.credit)}</b></div>`).join('')||'<small>لا توجد حركات مسجلة</small>'}</div>`;
  }catch(e){box.innerHTML='<div class="kpi">تعذر الاتصال بالخادم</div>';}
}

async function loadData(force){
  try{const r=await fetch('api/mobile_api.php?action=dashboard_summary&_t='+Date.now(),{credentials:'same-origin',cache:'no-store',headers:hdrs()}).then(x=>x.json());if(r)S.data=r;}catch(e){}
  render();
}
document.getElementById('modeIc').textContent=document.documentElement.getAttribute('data-mode')==='light'?'🌙':'☀️';
// Back-button guard (never exit accidentally)
try{history.replaceState({r:1},'');history.pushState({s:1},'');window.addEventListener('popstate',()=>{if(S.sec!=='home'){go('home');history.pushState({s:1},'');}});}catch(e){}
loadData(false);
</script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v230" defer></script>
<script src="js/mobile-visual-bi-2027.js?v=2027_12_02_v2" defer></script>
<script src="js/mobile-gov-bourse-2027.js?v=2027_12_27_gl20" defer></script>
<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh-tw|zh|ur|tr|hi)(?:;|$)/i),lg=(localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar').toLowerCase();document.documentElement.setAttribute('dir',(lg==='ar'||lg==='ur')?'rtl':'ltr');document.documentElement.setAttribute('lang',lg);if(lg!=='ar'){var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v10_atomic_charter';document.head.appendChild(s);}})();</script>
</body>
</html>
