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
<meta name="theme-color" content="#030712">
<title>السيطرة ERP — واجهة البطاقات البنكية (Fintech 2027)</title>
<link rel="manifest" href="manifest-live.php?v=2027_24k_v13">
<style>
:root{--bg:#030712;--surf:#0f172a;--surf2:#1e293b;--bdr:#334155;--txt:#f8fafc;--mut:#94a3b8;--acc:#10b981;--bw:1.6px}
html[data-mode="light"]{--bg:#EEF3F9;--surf:#FFFFFF;--surf2:#F1F5F9;--bdr:#0F172A;--txt:#020617;--mut:#1E293B;--acc:#047857;--bw:3px}
*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
html,body{min-height:100dvh;max-width:100vw;overflow-x:hidden;font-family:var(--magaiees-active-font, Cairo, Tajawal, system-ui, sans-serif);background:var(--bg);color:var(--txt);font-weight:900;font-size:calc(15px * var(--magaiees-font-scale, 1));padding-bottom:86px}
.hdr{position:relative;padding:6px 12px;background:var(--bg);display:flex;justify-content:space-between;align-items:center}
.brand{display:flex;align-items:center;gap:6px;font-size:15.5px;font-weight:900;cursor:pointer}
.brand img{width:25px;height:25px}
.ic-btn{width:34px;height:34px;border-radius:999px;border:var(--bw) solid var(--bdr);background:var(--surf);color:var(--txt);font-size:15px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
.wrap{padding:6px 14px 0;display:grid;gap:14px;max-width:520px;margin:0 auto}
/* Hero Fintech 3D Liquidity Card (Apple Wallet / Revolut School) */
.hero-card{border-radius:26px;padding:18px;background:linear-gradient(135deg,#0f172a 0%,#064e3b 58%,#0284c7 100%);color:#fff;border:2.5px solid rgba(52,211,153,.55);box-shadow:0 14px 32px rgba(2,6,23,.45);display:grid;gap:12px;position:relative;overflow:hidden}
html[data-mode="light"] .hero-card{background:linear-gradient(135deg,#0f172a 0%,#1e3a8a 60%,#047857 100%);border:3px solid #020617}
.hero-top{display:flex;justify-content:space-between;align-items:center;font-size:13px;font-weight:900;opacity:.95}
.hero-amt{font-size:32px;font-weight:900;font-family:monospace;letter-spacing:-.5px;line-height:1.1}
.hero-sub{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;background:rgba(0,0,0,.25);border-radius:16px;padding:10px;font-size:12.5px;font-weight:900;text-align:center}
/* 4 Circular Fintech Action Orbs */
.orbs{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;text-align:center}
.orb{display:flex;flex-direction:column;align-items:center;gap:6px;text-decoration:none;color:var(--txt);font-size:13px;font-weight:900;cursor:pointer;background:none;border:none}
.orb-c{width:58px;height:58px;border-radius:999px;border:var(--bw) solid var(--bdr);background:var(--surf);display:flex;align-items:center;justify-content:center;font-size:24px;box-shadow:0 6px 14px rgba(0,0,0,.15)}
/* Swipeable Visual BI Cards */
.hscroll{display:flex;gap:10px;overflow-x:auto;padding-bottom:4px;scrollbar-width:none}
.hscroll::-webkit-scrollbar{display:none}
.v-card{min-width:265px;flex-shrink:0;background:var(--surf);border:var(--bw) solid var(--bdr);border-radius:22px;padding:14px;display:grid;gap:8px;font-size:13.5px;font-weight:900}
.card{background:var(--surf);border:var(--bw) solid var(--bdr);border-radius:22px;padding:14px;display:grid;gap:10px;font-size:13.5px;font-weight:900}
.tx-row{display:flex;justify-content:space-between;align-items:center;padding:11px;border-radius:15px;background:var(--surf2);border:var(--bw) solid var(--bdr);font-size:13.5px;font-weight:900}
/* Floating Pill Bottom Dock */
.dock{position:fixed;bottom:14px;left:50%;transform:translateX(-50%);width:calc(100% - 28px);max-width:460px;height:62px;border-radius:999px;background:var(--surf);border:var(--bw) solid var(--bdr);box-shadow:0 12px 28px rgba(0,0,0,.38);display:grid;grid-template-columns:repeat(4,1fr);align-items:center;padding:0 8px;z-index:40}
.dk-btn{border:none;background:none;color:var(--mut);display:flex;flex-direction:column;align-items:center;gap:2px;font-size:12px;font-weight:900;cursor:pointer}
.dk-btn.active{color:var(--acc)}
.dk-btn .i{font-size:20px}
.switcher{position:fixed;inset:0;z-index:9999;background:rgba(2,6,23,.82);display:none;align-items:flex-end;justify-content:center;padding:14px}
.switcher.open{display:flex}
.sw-box{width:100%;max-width:440px;background:var(--surf);border:var(--bw) solid var(--acc);border-radius:24px;padding:16px;display:grid;gap:10px}
.sw-opt{padding:12px;border-radius:15px;border:var(--bw) solid var(--bdr);background:var(--surf2);color:var(--txt);text-decoration:none;display:flex;align-items:center;gap:10px;font-size:14.5px;font-weight:900}
</style>
<script>(function(){var m=localStorage.getItem('mg_v4_mode')||(localStorage.getItem('ui_theme')==='light'?'light':'dark');document.documentElement.setAttribute('data-mode',m);})();</script>
    <script src="js/lang.js?v=2027"></script>
</head>
<body>
<div id="mgMobileTopChrome" class="mg-top-chrome mg-top-chrome-sticky">
<header class="hdr">
  <div class="brand" onclick="window.location.href='mobile-dashboard.php?layout=classic'" title="العودة للواجهة 1">
    <img src="assets/logo.png?v=saytara_gold_v4" alt="السيطرة">
    <span>السيطرة Fintech ⇄</span>
  </div>
  <div style="display:flex;gap:6px;align-items:center">
    <button class="ic-btn" onclick="togglePriv()" id="pBtn" title="إخفاء الأرقام">👁️</button>
    <button class="ic-btn" onclick="toggleMode()" id="mBtn" title="تبديل السمة">☀️</button>
    <button class="ic-btn" onclick="load()" title="تحديث">🔄</button>
    <a class="ic-btn" href="mobile-dashboard.php?layout=classic" style="background:#dc2626;border-color:#fca5a5;color:#fff;text-decoration:none;font-weight:900" title="خروج للرئيسية" aria-label="خروج">✕</a>
  </div>
</header>
</div>

<div id="guardianMountSlot" style="max-width:560px;margin:8px auto 0;padding:0 12px"></div>
<main class="wrap" id="view"><div class="card" style="text-align:center">⏳ جاري تجهيز المحفظة والتقارير البصرية...</div></main>

<nav class="dock">
  <button class="dk-btn active" data-t="wallet" onclick="tab('wallet')"><span class="i">💳</span><span>المحفظة</span></button>
  <button class="dk-btn" data-t="charts" onclick="tab('charts')"><span class="i">📊</span><span>الرسوم</span></button>
  <button class="dk-btn" data-t="gl" onclick="tab('gl')"><span class="i">📖</span><span>الأستاذ</span></button>
  <button class="dk-btn" data-t="stock" onclick="tab('stock')"><span class="i">📦</span><span>الأصناف</span></button>
</nav>

<div class="switcher" id="uiSw" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="sw-box">
    <div style="display:flex;justify-content:space-between;align-items:center;font-size:13.5px;font-weight:900"><span>✨ تبديل مدرسة الواجهة (ملفات مستقلة)</span><button class="ic-btn" onclick="document.getElementById('uiSw').classList.remove('open')">✕</button></div>
    <a class="sw-opt" style="border-color:var(--acc)" href="mobile-fintech-cards.php"><span>💳</span><div><div>4. واجهة البطاقات البنكية Fintech (الحالية)</div><small style="opacity:.7">بطاقة سيولة 3D + أزرار دائرية + حركات بنكية</small></div></a>
    <a class="sw-opt" href="mobile-rail-pro.php"><span>🧭</span><div><div>3. واجهة الشريط الجانبي التنفيذي</div><small style="opacity:.7">شريط جانبي احترافي + لوحة تقارير بصرية</small></div></a>
    <a class="sw-opt" href="mobile-dashboard.php?layout=classic"><span>🏛️</span><div><div>1. الواجهة الكلاسيكية الشاملة</div><small style="opacity:.7">كافة النماذج والأدوات المحاسبية الكاملة</small></div></a>
    <a class="sw-opt" href="mobile-dashboard.php?layout=zen_global"><span>✨</span><div><div>2. الواجهة العالمية المبسّطة</div><small style="opacity:.7">بطاقات كبيرة 2×3 بصفر تشتت</small></div></a>
  </div>
</div>

<script>
const F={d:null,t:'wallet',priv:false};
const fmt=n=>{if(F.priv)return'••••••';const v=Number(n||0);if(Math.abs(v)>=1e6)return(v/1e6).toFixed(2)+'M';return Math.round(v).toLocaleString('en-US');};
const esc=s=>String(s??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
function hdrs(){const h={Accept:'application/json'},t=localStorage.getItem('saas_token')||localStorage.getItem('authToken')||'',tid=localStorage.getItem('currentTenantId')||'';if(t){h.Authorization='Bearer '+t;h['X-Auth-Token']=t;}if(tid)h['X-Tenant-Id']=tid;return h;}
function togglePriv(){F.priv=!F.priv;document.getElementById('pBtn').textContent=F.priv?'🙈':'👁️';render();}
function toggleMode(){const n=document.documentElement.getAttribute('data-mode')==='light'?'dark':'light';document.documentElement.setAttribute('data-mode',n);localStorage.setItem('mg_v4_mode',n);document.getElementById('mBtn').textContent=n==='light'?'🌙':'☀️';}
function tab(x){F.t=x;document.querySelectorAll('.dk-btn').forEach(b=>b.classList.toggle('active',b.dataset.t===x));render();}

function donut(segs,lbl,sz=110){const r=42,c=2*Math.PI*r,tot=Math.max(1,segs.reduce((a,s)=>a+Math.max(0,s.v),0));let o=0;const ps=segs.filter(s=>s.v>0).map(s=>{const l=(s.v/tot)*c;const e=`<circle cx="56" cy="56" r="${r}" fill="none" stroke="${s.c}" stroke-width="15" stroke-dasharray="${l.toFixed(1)} ${(c-l).toFixed(1)}" stroke-dashoffset="${(-o).toFixed(1)}" transform="rotate(-90 56 56)"/>`;o+=l;return e;}).join('');return `<svg viewBox="0 0 112 112" width="${sz}" height="${sz}" style="flex-shrink:0"><circle cx="56" cy="56" r="${r}" fill="none" stroke="rgba(148,163,184,.2)" stroke-width="15"/>${ps}<text x="56" y="60" text-anchor="middle" fill="currentColor" font-size="12" font-weight="900">${esc(lbl)}</text></svg>`;}
function spark(pts,col){const a=pts.length>1?pts:[5,9,7,14,12,19];const mx=Math.max(...a,1),mn=Math.min(...a,0),sp=Math.max(1,mx-mn);const ps=a.map((v,i)=>`${(i/(a.length-1)*140+5).toFixed(1)},${(44-(v-mn)/sp*34).toFixed(1)}`).join(' ');return `<svg viewBox="0 0 150 50" style="width:100%;height:50px"><polyline points="${ps}" fill="none" stroke="${col}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>`;}

function stats(){
  const d=F.d||{},rate=Number(d.currency_rate_usd||2850)||2850;
  const cash=(d.safes||[]).reduce((a,x)=>a+Number(x.balance_sdg??x.balance??0),0);
  const bank=(d.banks||[]).reduce((a,x)=>a+Number(x.balance_sdg??x.balance??0),0);
  const sales=(d.sales_invoices||[]).reduce((a,x)=>a+Number(x.total_val??x.total??0),0);
  const pur=(d.purchase_invoices||[]).reduce((a,x)=>a+Number(x.total_val??x.total??0),0);
  const recv=(d.customers||[]).reduce((a,x)=>a+Math.max(0,Number(x.balance_sdg??x.balance??0)),0);
  const ag=d.aging_debtors||[],tx=d.recent_transactions||[],items=d.items||[];
  const b0=ag.filter(x=>x.bucket==='0_30').reduce((a,x)=>a+Number(x.amountSdg||0),0);
  const b31=ag.filter(x=>x.bucket==='31_60').reduce((a,x)=>a+Number(x.amountSdg||0),0);
  const b90=ag.filter(x=>x.bucket==='90_plus').reduce((a,x)=>a+Number(x.amountSdg||0),0);
  return {rate,cash,bank,liq:cash+bank,sales,pur,recv,ag,tx,items,b0,b31,b90,customers:d.customers||[],suppliers:d.suppliers||[],pts:(d.sales_invoices||[]).slice(0,8).reverse().map(x=>Number(x.total_val||x.total||1))};
}

function render(){
  const v=document.getElementById('view'),s=stats();
  if(F.t==='wallet'){
    v.innerHTML=`
      <section class="hero-card">
        <div class="hero-top"><span>💳 إجمالي السيولة المتاحة</span><span style="font-family:monospace;font-size:14px;font-weight:900;background:rgba(0,0,0,.35);padding:3px 9px;border-radius:999px">$ ${Math.round(s.rate).toLocaleString('en-US')}</span></div>
        <div class="hero-amt">${fmt(s.liq)} <span style="font-size:14px;opacity:.85">ج.س</span></div>
        <div class="hero-sub">
          <div><small style="opacity:.8">الخزينة</small><div style="font-family:monospace;font-size:13px">${fmt(s.cash)}</div></div>
          <div><small style="opacity:.8">البنوك</small><div style="font-family:monospace;font-size:13px">${fmt(s.bank)}</div></div>
          <div><small style="opacity:.8">لنا بالعملاء</small><div style="font-family:monospace;font-size:13px">${fmt(s.recv)}</div></div>
        </div>
      </section>
      <section class="orbs" style="grid-template-columns:repeat(5,1fr)">
        <a class="orb" href="mobile-takeed.php"><span class="orb-c" style="border-color:#f59e0b;box-shadow:0 0 14px rgba(245,158,11,.35)">✓</span><span>تأكيد</span></a>
        <a class="orb" href="mobile-cashier.php"><span class="orb-c" style="border-color:#10b981;box-shadow:0 0 14px rgba(16,185,129,.35)">🛒</span><span>كاشير POS</span></a>
        <a class="orb" href="mobile-governance-center.php"><span class="orb-c" style="border-color:#f59e0b;box-shadow:0 0 14px rgba(245,158,11,.35)">🛡️</span><span>الحوكمة</span></a>
        <a class="orb" href="mobile-makhzani.php"><span class="orb-c" style="border-color:#8b5cf6;box-shadow:0 0 14px rgba(139,92,246,.35)">📦</span><span>مخزني والمندوب</span></a>
        <a class="orb" href="mobile-procurement.php"><span class="orb-c" style="border-color:#f59e0b;box-shadow:0 0 14px rgba(245,158,11,.35)">🛡️</span><span>درع المشتريات</span></a>
        <a class="orb" href="mobile-pricing.php"><span class="orb-c" style="border-color:#0ea5e9;box-shadow:0 0 14px rgba(14,165,233,.35)">⚡</span><span>التسعير الذكي</span></a>
        <a class="orb" href="mobile-fleet.php"><span class="orb-c" style="border-color:#ea580c;box-shadow:0 0 14px rgba(234,88,12,.35)">🚛</span><span>أسطولي الذكي</span></a>
        <a class="orb" href="mobile-pdc.php"><span class="orb-c" style="border-color:#059669;box-shadow:0 0 14px rgba(5,150,105,.35)">🏦</span><span>الشيكات والكمبيالات</span></a>
        <a class="orb" href="mobile-jv.php"><span class="orb-c" style="border-color:#6366f1;box-shadow:0 0 14px rgba(99,102,241,.35)">⚖️</span><span>ميزان الشراكات</span></a>
        <a class="orb" href="mobile-labor.php"><span class="orb-c" style="border-color:#eab308;box-shadow:0 0 14px rgba(234,179,8,.35)">👷</span><span>أجور العمال</span></a>
        <a class="orb" href="mobile-projects.php"><span class="orb-c" style="border-color:#0284c7;box-shadow:0 0 14px rgba(2,132,199,.35)">🏗️</span><span>مشاريعي</span></a>
        <a class="orb" href="mobile-mfg.php"><span class="orb-c" style="border-color:#ec4899;box-shadow:0 0 14px rgba(236,72,153,.35)">🏭</span><span>مصنعي</span></a>
        <a class="orb" href="mobile-rentals.php"><span class="orb-c" style="border-color:#14b8a6;box-shadow:0 0 14px rgba(20,184,166,.35)">🔑</span><span>إيجاراتي</span></a>
        <a class="orb" href="mobile-zakat.php"><span class="orb-c" style="border-color:#10b981;box-shadow:0 0 14px rgba(16,185,129,.35)">🕌</span><span>زكاتي</span></a>
        <a class="orb" href="mobile-schedule.php"><span class="orb-c" style="border-color:#6366f1;box-shadow:0 0 14px rgba(99,102,241,.35)">🗓️</span><span>مواعيدي</span></a>
        <a class="orb" href="mobile-crm.php"><span class="orb-c" style="border-color:#f97316;box-shadow:0 0 14px rgba(249,115,22,.35)">🤝</span><span>عملائي</span></a>
        <a class="orb" href="mobile-bookings.php"><span class="orb-c" style="border-color:#06b6d4;box-shadow:0 0 14px rgba(6,182,212,.35)">📅</span><span>حجوزاتي</span></a>
        <a class="orb" href="mobile-masroofy.php"><span class="orb-c" style="border-color:#ec4899;box-shadow:0 0 14px rgba(236,72,153,.35)">👛</span><span>مصروفي</span></a>
        <a class="orb" href="mobile-siyolaty.php"><span class="orb-c" style="border-color:#06b6d4;box-shadow:0 0 14px rgba(6,182,212,.35)">💧</span><span>سيولتي</span></a>
      </section>
      <section class="hscroll">
        <div class="v-card"><div style="font-size:12.5px;font-weight:900">🍩 كعكة السيولة والمبيعات</div><div style="display:flex;align-items:center;gap:10px">${donut([{c:'#10b981',v:s.sales},{c:'#f59e0b',v:s.pur},{c:'#0284c7',v:s.liq}],fmt(s.sales))}<div style="font-size:11.5px;display:grid;gap:4px"><div>🟢 مبيعات: ${fmt(s.sales)}</div><div>🟠 مشتريات: ${fmt(s.pur)}</div><div>🔵 سيولة: ${fmt(s.liq)}</div></div></div></div>
        <div class="v-card"><div style="font-size:12.5px;font-weight:900">📈 سهم نمو المبيعات</div>${spark(s.pts,'#10b981')}<div style="font-size:11px;color:var(--mut)">آخر ${s.pts.length} فواتير مبيعات حية</div></div>
        <div class="v-card"><div style="font-size:12.5px;font-weight:900">🔻 أعمار الديون</div><div style="font-size:11.5px;display:grid;gap:4px"><div>🟢 0-30 يوم: <b>${fmt(s.b0)}</b></div><div>🟠 31-60 يوم: <b>${fmt(s.b31)}</b></div><div>🔴 +90 يوم: <b>${fmt(s.b90)}</b></div></div></div>
      </section>
      <section class="card"><div style="display:flex;justify-content:space-between;font-size:13px;font-weight:900"><span>⚡ أحدث الحركات الحية</span><button style="border:none;background:none;color:var(--acc);font-weight:900;cursor:pointer" onclick="tab('charts')">التقارير ◀</button></div>
        ${s.tx.slice(0,6).map(x=>`<div class="tx-row"><div><div>${esc(x.title||x.description||'حركة مالية')}</div><small style="color:var(--mut)">${esc(x.subtitle||x.date||'')}</small></div><b style="font-family:monospace">${esc(x.amountSdg||fmt(x.amount||0))}</b></div>`).join('')||'<div style="text-align:center;opacity:.7;font-size:12px">لا توجد حركات مسجلة اليوم</div>'}
      </section>`;
  }else if(F.t==='charts'){
    const mx=Math.max(1,s.b0,s.b31,s.b90);
    v.innerHTML=`
      <div class="card"><div style="font-size:13.5px;font-weight:900">🔻 قرطاس ومكعبات أعمار الديون</div>
        ${[['🟢 جاري (0-30 يوم)',s.b0,'#059669'],['🟠 متأخر (31-60 يوم)',s.b31,'#d97706'],['🔴 حرج (+90 يوم)',s.b90,'#dc2626']].map(([l,val,c])=>`<div><div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:3px"><span>${l}</span><b>${fmt(val)}</b></div><div style="height:13px;border-radius:999px;background:rgba(148,163,184,.2);overflow:hidden"><div style="height:100%;width:${Math.max(8,Math.round(val/mx*100))}%;background:${c}"></div></div></div>`).join('')}
      </div>
      <div class="card"><div style="font-size:13.5px;font-weight:900">🍩 كعكة التوزيع المالي</div>
        <div style="display:flex;align-items:center;gap:14px">${donut([{c:'#10b981',v:s.cash},{c:'#0284c7',v:s.bank},{c:'#f59e0b',v:s.recv}],fmt(s.liq),124)}
          <div style="font-size:12px;display:grid;gap:6px"><div>🟢 الخزينة: <b>${fmt(s.cash)}</b></div><div>🔵 البنوك: <b>${fmt(s.bank)}</b></div><div>🟠 المديونيات: <b>${fmt(s.recv)}</b></div></div>
        </div>
      </div>`;
  }else if(F.t==='gl'){
    const list=[...s.customers.map(c=>({n:c.name,b:Number(c.balance_sdg??c.balance??0),t:'عميل'})),...s.suppliers.map(u=>({n:u.name,b:Number(u.balance_sdg??u.balance??0),t:'مورد'}))];
    v.innerHTML=`<div class="card"><div style="font-size:13.5px;font-weight:900">📖 دفتر الأستاذ العام (كشوفات الحسابات)</div>${list.slice(0,25).map(a=>`<div class="tx-row"><div><div>${esc(a.n)}</div><small style="color:var(--mut)">${a.t} • دفتر الأستاذ العام</small></div><b style="font-family:monospace">${fmt(a.b)}</b></div>`).join('')||'<div style="text-align:center;opacity:.7">لا توجد حسابات</div>'}</div>`;
  }else{
    v.innerHTML=`<div class="card"><div style="font-size:13.5px;font-weight:900">📦 أرصدة الأصناف الحية</div>${s.items.slice(0,25).map(i=>`<div class="tx-row"><span>${esc(i.name)}</span><b style="font-family:monospace">مخزون: ${fmt(i.stock??i.quantity??0)}</b></div>`).join('')||'<div style="text-align:center;opacity:.7">لا توجد أصناف</div>'}</div>`;
  }
}

async function load(){try{const r=await fetch('api/mobile_api.php?action=dashboard_summary&_t='+Date.now(),{credentials:'same-origin',cache:'no-store',headers:hdrs()}).then(x=>x.json());if(r)F.d=r;}catch(e){}render();}
document.getElementById('mBtn').textContent=document.documentElement.getAttribute('data-mode')==='light'?'🌙':'☀️';
try{history.replaceState({r:1},'');history.pushState({s:1},'');window.addEventListener('popstate',()=>{if(F.t!=='wallet'){tab('wallet');history.pushState({s:1},'');}});}catch(e){}
load();
</script>
<script src="js/mobile-top-chrome-2027.js?v=2027_01_01_v230" defer></script>
<script src="js/mobile-visual-bi-2027.js?v=2027_12_02_v2" defer></script>
<script src="js/mobile-gov-bourse-2027.js?v=2027_12_27_gl20" defer></script>
<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh-tw|zh|ur|tr|hi)(?:;|$)/i),lg=(localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar').toLowerCase();document.documentElement.setAttribute('dir',(lg==='ar'||lg==='ur')?'rtl':'ltr');document.documentElement.setAttribute('lang',lg);if(lg!=='ar'){var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v10_atomic_charter';document.head.appendChild(s);}})();</script>
</body>
</html>
