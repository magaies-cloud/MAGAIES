<?php
/**
 * 🛍️ MAGAIEES ERP 2027 — PUBLIC ATOMIC BRAND STOREFRONT & LIVE TRACKER
 * Supports: ?s=<slug> OR ?t=<tid>&sig=<sig> AND ?track=<order_no>&tok=<token>
 */
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
$qSlug = htmlspecialchars((string)($_GET['s'] ?? $_GET['slug'] ?? ''), ENT_QUOTES, 'UTF-8');
$qTid = (int)($_GET['t'] ?? 0);
$qSig = htmlspecialchars((string)($_GET['sig'] ?? ''), ENT_QUOTES, 'UTF-8');
$qTrack = htmlspecialchars((string)($_GET['track'] ?? ''), ENT_QUOTES, 'UTF-8');
$qTok = htmlspecialchars((string)($_GET['tok'] ?? ''), ENT_QUOTES, 'UTF-8');
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,viewport-fit=cover">
<title>المتجر الإلكتروني الذري — السيطرة ERP</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
:root{
  --bg:#060b16;--card:#0f172a;--card2:#162238;--inp:#0b1324;--bdr:#28364e;
  --txt:#f8fafc;--mut:#94a3b8;--pri:#10b981;--acc:#0284c7;--gold:#f59e0b;--err:#ef4444;
}
html[data-mode="light"]{
  --bg:#f8fafc;--card:#ffffff;--card2:#f1f5f9;--inp:#ffffff;--bdr:#cbd5e1;
  --txt:#0f172a;--mut:#475569;
}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
body{background:var(--bg);color:var(--txt);min-height:100dvh;font-weight:800;padding-bottom:92px}
.ann{background:linear-gradient(90deg,var(--pri),var(--acc));color:#fff;text-align:center;padding:7px 12px;font-size:.8rem;font-weight:900;display:none}
.hdr{position:sticky;top:0;z-index:45;background:var(--card);border-bottom:1.5px solid var(--bdr);padding:10px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;backdrop-filter:blur(10px)}
.brand{display:flex;align-items:center;gap:9px;min-width:0}
.logo{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,var(--pri),var(--acc));color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;overflow:hidden;flex-shrink:0}
.logo img{width:100%;height:100%;object-fit:cover}
.ibtn{border:1.6px solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:7px 10px;font-size:.8rem;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;gap:5px;text-decoration:none}
.wrap{max-width:1180px;margin:0 auto;padding:12px}
.hero{background:linear-gradient(135deg,rgba(16,185,129,.18),rgba(2,132,199,.18));border:1.6px solid var(--pri);border-radius:22px;padding:22px 18px;margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}
.hero h1{font-size:1.45rem;font-weight:900;margin-bottom:5px}
.hero p{font-size:.86rem;color:var(--mut);max-width:600px;line-height:1.55}
.btn{border:none;border-radius:13px;padding:11px 16px;font-size:.9rem;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;transition:transform .08s}
.btn:active{transform:scale(.97)}
.b-pri{background:linear-gradient(135deg,var(--pri),#047857);color:#fff}
.b-acc{background:linear-gradient(135deg,var(--acc),#0369a1);color:#fff}
.b-out{background:var(--card2);color:var(--txt);border:1.6px solid var(--bdr)}
.sbar{display:flex;gap:8px;margin-bottom:10px;flex-wrap:wrap}
input,select,textarea{width:100%;background:var(--inp);color:var(--txt);border:1.6px solid var(--bdr);border-radius:12px;padding:10px 12px;font-size:.9rem;font-weight:800}
.cats{display:flex;gap:7px;overflow-x:auto;padding-bottom:6px;margin-bottom:12px;scrollbar-width:none}
.cats::-webkit-scrollbar{display:none}
.chip{border:1.6px solid var(--bdr);background:var(--card);color:var(--txt);border-radius:999px;padding:6px 14px;font-size:.8rem;font-weight:900;cursor:pointer;white-space:nowrap}
.chip.on{background:var(--pri);color:#fff;border-color:var(--pri)}
.pgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
@media(min-width:740px){.pgrid{grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}}
.pcard{background:var(--card);border:1.6px solid var(--bdr);border-radius:18px;overflow:hidden;display:flex;flex-direction:column;transition:transform .14s,border-color .14s;cursor:pointer}
.pcard:hover{transform:translateY(-2px);border-color:var(--pri)}
.pimg{position:relative;aspect-ratio:1/1;background:var(--card2);display:flex;align-items:center;justify-content:center;overflow:hidden}
.pimg img{width:100%;height:100%;object-fit:cover}
.pbadge{position:absolute;top:8px;right:8px;background:var(--err);color:#fff;border-radius:999px;padding:2px 8px;font-size:.72rem;font-weight:900}
.pstock{position:absolute;bottom:8px;left:8px;background:rgba(2,6,23,.78);color:#fff;border-radius:999px;padding:2px 8px;font-size:.68rem}
.pbody{padding:10px;display:flex;flex-direction:column;gap:6px;flex:1}
.pname{font-size:.88rem;line-height:1.3;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.pprice{display:flex;align-items:baseline;gap:6px;flex-wrap:wrap}
.pnow{font-family:monospace;font-size:1.05rem;color:var(--pri);font-weight:900}
.pold{font-family:monospace;font-size:.76rem;color:var(--mut);text-decoration:line-through}
.prate{font-size:.74rem;color:var(--gold)}
.fab-cart{position:fixed;bottom:14px;left:50%;transform:translateX(-50%);z-index:55;background:linear-gradient(135deg,var(--pri),#047857);color:#fff;border:2px solid #6ee7b7;border-radius:999px;padding:12px 22px;font-size:.94rem;font-weight:900;box-shadow:0 10px 30px rgba(16,185,129,.45);cursor:pointer;display:none;align-items:center;gap:10px;white-space:nowrap}
.modal{position:fixed;inset:0;z-index:85;background:rgba(2,6,23,.84);display:none;align-items:flex-end;justify-content:center;padding:0}
@media(min-width:640px){.modal{align-items:center;padding:16px}}
.modal.open{display:flex}
.mbox{background:var(--card);border:2px solid var(--pri);border-radius:22px 22px 0 0;padding:16px;width:100%;max-width:540px;max-height:92dvh;overflow-y:auto;display:grid;gap:11px}
@media(min-width:640px){.mbox{border-radius:22px}}
.vchips{display:flex;gap:6px;flex-wrap:wrap}
.vchip{border:1.6px solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:7px 11px;font-size:.8rem;font-weight:900;cursor:pointer}
.vchip.on{border-color:var(--pri);background:rgba(16,185,129,.22);color:var(--pri)}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.cline{background:var(--card2);border:1.4px solid var(--bdr);border-radius:13px;padding:9px 11px;display:grid;gap:5px}
.steps{display:grid;grid-template-columns:repeat(5,1fr);gap:4px;margin:10px 0}
.stp{text-align:center;font-size:.7rem;padding:7px 3px;border-radius:11px;background:var(--card2);border:1.5px solid var(--bdr);color:var(--mut)}
.stp.done{background:rgba(16,185,129,.2);border-color:var(--pri);color:var(--pri)}
.pill{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:999px;font-size:.74rem;font-weight:900}
.p-ok{background:rgba(16,185,129,.18);color:#10b981;border:1px solid #10b981}
.p-warn{background:rgba(245,158,11,.18);color:#f59e0b;border:1px solid #f59e0b}
</style>
</head>
<body>
<div id="annBar" class="ann"></div>
<header class="hdr">
  <div class="brand">
    <div class="logo" id="brandLogo">🛍️</div>
    <div style="min-width:0">
      <div id="brandTitle" style="font-size:1.02rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">جاري تحميل المتجر...</div>
      <div style="font-size:.7rem;color:var(--mut)" id="brandTag">متجر إلكتروني ذري حي • مخزون محدث لحظياً</div>
    </div>
  </div>
  <div style="display:flex;gap:6px;align-items:center">
    <button type="button" class="ibtn" id="curBtn" onclick="toggleCur()">ج.س ⇄ $</button>
    <button type="button" class="ibtn" id="langBtn" onclick="toggleLang()">EN</button>
    <button type="button" class="ibtn" onclick="openTrackPrompt()" title="تتبع طلبك">📦</button>
    <button type="button" class="ibtn" onclick="toggleTheme()">🌓</button>
    <button type="button" class="ibtn" style="border-color:var(--pri)" onclick="openCart()">🛒 <span id="hdrCartCnt">0</span></button>
  </div>
</header>

<main class="wrap">
  <!-- LIVE ORDER TRACKING VIEW (Shown when ?track=...&tok=... or triggered) -->
  <section id="trackView" style="display:none;max-width:620px;margin:8px auto">
    <div class="cline" style="background:var(--card);border:2px solid var(--pri);padding:16px;gap:10px" id="trackBody"></div>
    <button type="button" class="btn b-out" style="width:100%;margin-top:10px" onclick="closeTrackView()">🛍️ العودة لتصفح المتجر</button>
  </section>

  <!-- MAIN STOREFRONT -->
  <div id="shopView">
    <section class="hero" id="heroBox">
      <div>
        <h1 id="heroTitle">أهلاً بك في متجرنا</h1>
        <p id="heroSub">كل المنتجات متصلة لحظياً بالمخزن — اطلب الآن وتابع طلبك خطوة بخطوة.</p>
        <div id="promoBadges" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px"></div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" class="btn b-pri" id="heroCtaBtn" onclick="document.getElementById('prodSearch').focus()">تسوق الآن ↓</button>
        <a id="waContactBtn" href="#" target="_blank" class="btn b-out" style="display:none">💬 واتساب المتجر</a>
      </div>
    </section>

    <div class="sbar">
      <input id="prodSearch" style="flex:1;min-width:190px" placeholder="🔍 ابحث عن منتج بالاسم أو الصنف..." oninput="renderProducts()">
      <select id="prodSort" style="width:auto;min-width:140px" onchange="renderProducts()">
        <option value="featured">الأكثر تميزاً</option>
        <option value="price_asc">الأقل سعراً</option>
        <option value="price_desc">الأعلى سعراً</option>
        <option value="rating">الأعلى تقييماً</option>
      </select>
    </div>

    <div id="catBar" class="cats"></div>
    <div id="prodGrid" class="pgrid"></div>
    <div id="emptyMsg" style="display:none;text-align:center;padding:38px 16px;color:var(--mut)">لا توجد منتجات منشورة تطابق البحث حالياً.</div>
  </div>
</main>

<button type="button" class="fab-cart" id="fabCart" onclick="openCart()">
  <span>🛒 عرض السلة (<span id="fabCnt">0</span>)</span>
  <span id="fabTot" style="font-family:monospace">0</span>
</button>

<!-- PRODUCT DETAIL + VARIANTS + REVIEWS MODAL -->
<div class="modal" id="prodModal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="mbox" id="prodModalBody"></div>
</div>

<!-- CART & ATOMIC CHECKOUT MODAL -->
<div class="modal" id="cartModal" onclick="if(event.target===this)this.classList.remove('open')">
  <div class="mbox">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <span style="font-size:1.08rem">🛒 سلة المشتريات وإتمام الطلب</span>
      <button type="button" class="ibtn" onclick="document.getElementById('cartModal').classList.remove('open')">✕</button>
    </div>
    <div id="freeShipBar" style="display:none;background:rgba(16,185,129,.14);border:1.5px solid var(--pri);border-radius:11px;padding:8px 10px;font-size:.78rem"></div>
    <div id="cartItemsBox" style="display:grid;gap:7px"></div>

    <div id="checkoutForm" style="display:grid;gap:8px;border-top:1.5px dashed var(--bdr);padding-top:10px">
      <div style="font-size:.86rem;color:var(--pri)">📍 بيانات التوصيل والتواصل</div>
      <div class="row2">
        <input id="ckName" placeholder="الاسم الكامل *" oninput="beaconAbandoned()">
        <input id="ckPhone" dir="ltr" placeholder="رقم الواتساب / الهاتف *" oninput="beaconAbandoned()">
      </div>
      <div class="row2">
        <select id="ckGov" onchange="updateCheckoutTotals()"><option value="">اختر المنطقة / المحافظة</option></select>
        <input id="ckAddr" placeholder="العنوان التفصيلي (الشارع / العمارة)">
      </div>

      <div style="display:flex;gap:6px">
        <input id="ckCoupon" dir="ltr" placeholder="🎟️ كود كوبون الخصم أو عرض 2+1" style="text-transform:uppercase">
        <button type="button" class="btn b-acc" style="white-space:nowrap" onclick="applyCoupon()">تطبيق</button>
      </div>
      <div id="couponMsg" style="font-size:.77rem;display:none"></div>

      <div style="font-size:.86rem;color:var(--pri)">💳 طريقة الدفع</div>
      <div id="payMethodsBox" style="display:flex;gap:6px;flex-wrap:wrap"></div>
      <div id="bankPayBox" style="display:none;gap:7px" class="cline">
        <div id="bankAccsInfo" style="font-size:.76rem;color:var(--mut);line-height:1.5"></div>
        <div class="row2">
          <select id="ckBankKey"><option value="bankak">بنك الخرطوم (بنكك)</option><option value="instapay">إنستاباي / محفظة</option><option value="fawry">مصرف فيصل (فوري)</option><option value="ocash">أوكاش</option></select>
          <input id="ckBankRef" dir="ltr" placeholder="رقم عملية التحويل (محمي بدرع تأكيد)">
        </div>
      </div>

      <input id="ckNotes" placeholder="ملاحظات إضافية للمندوب (اختياري)">

      <div class="cline" style="border-color:var(--pri)">
        <div style="display:flex;justify-content:space-between;font-size:.82rem"><span>قيمة المنتجات:</span><b id="ckSub" style="font-family:monospace">0</b></div>
        <div style="display:flex;justify-content:space-between;font-size:.82rem;color:var(--gold)" id="ckDiscRow" hidden><span>الخصم / الكوبون:</span><b id="ckDisc" style="font-family:monospace">-0</b></div>
        <div style="display:flex;justify-content:space-between;font-size:.82rem"><span>الشحن والتوصيل:</span><b id="ckShip" style="font-family:monospace">0</b></div>
        <hr style="border:none;border-top:1px solid var(--bdr)">
        <div style="display:flex;justify-content:space-between;font-size:1.1rem"><span>الإجمالي النهائي:</span><b id="ckGrand" style="font-family:monospace;color:var(--pri)">0</b></div>
      </div>

      <div id="ckErr" style="color:var(--err);font-size:.82rem;display:none"></div>
      <button type="button" class="btn b-pri" id="btnSubmitOrder" style="width:100%;padding:14px;font-size:1rem" onclick="submitOrder()">✅ تأكيد وإرسال الطلب الآن</button>
    </div>
  </div>
</div>

<!-- ORDER SUCCESS MODAL -->
<div class="modal" id="okModal">
  <div class="mbox" style="text-align:center" id="okModalBody"></div>
</div>

<script>
const Q_SLUG = <?php echo json_encode($qSlug); ?>;
const Q_TID = <?php echo (int)$qTid; ?>;
const Q_SIG = <?php echo json_encode($qSig); ?>;
const Q_TRACK = <?php echo json_encode($qTrack); ?>;
const Q_TOK = <?php echo json_encode($qTok); ?>;

let CFG = {}, ITEMS = [], ZONES = [], REVIEWS = [], PROMOS = [];
let CART = [], CUR_CAT = 'all', SHOW_USD = false, LANG = 'ar', PAY_M = 'cod';
let APPLIED_COUPON = null;
const SESS_KEY = localStorage.getItem('mg_sf_sess') || ('S-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8));
localStorage.setItem('mg_sf_sess', SESS_KEY);

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}
function qsAuth() {
  return Q_SLUG ? ('s=' + encodeURIComponent(Q_SLUG)) : ('t=' + Q_TID + '&sig=' + encodeURIComponent(Q_SIG));
}
function bodyAuth() {
  return Q_SLUG ? { slug: Q_SLUG } : { tenant_id: Q_TID, sig: Q_SIG };
}
function fmt(n) { return Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); }
function money(v) {
  const n = Number(v || 0);
  if (SHOW_USD && Number(CFG.fx_rate) > 1) return '$' + (n / Number(CFG.fx_rate)).toFixed(2);
  return fmt(n) + ' ' + (CFG.currency_symbol || 'ج.س');
}
function toggleTheme() {
  const cur = document.documentElement.getAttribute('data-mode') === 'light' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-mode', cur);
  localStorage.setItem('mg_sf_theme', cur);
}
if (localStorage.getItem('mg_sf_theme') === 'light') document.documentElement.setAttribute('data-mode', 'light');
function toggleCur() {
  SHOW_USD = !SHOW_USD;
  document.getElementById('curBtn').textContent = SHOW_USD ? '$ ⇄ ' + (CFG.currency_symbol || 'ج.س') : (CFG.currency_symbol || 'ج.س') + ' ⇄ $';
  renderProducts(); renderCartUI();
}
function toggleLang() {
  LANG = LANG === 'ar' ? 'en' : 'ar';
  document.documentElement.lang = LANG;
  document.documentElement.dir = LANG === 'ar' ? 'rtl' : 'ltr';
  document.getElementById('langBtn').textContent = LANG === 'ar' ? 'EN' : 'عربي';
  document.getElementById('prodSearch').placeholder = LANG === 'ar' ? '🔍 ابحث عن منتج بالاسم أو الصنف...' : '🔍 Search products...';
  document.getElementById('heroCtaBtn').textContent = LANG === 'ar' ? (CFG.hero_cta || 'تسوق الآن ↓') : 'Shop Now ↓';
}

function sendFunnel(event_type, extra = {}) {
  const sub = CART.reduce((s, x) => s + x.price * x.qty, 0);
  fetch('api/storefront_engine.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(Object.assign({ action: 'track_funnel', session_key: SESS_KEY, event_type, cart_value: sub }, bodyAuth(), extra))
  }).catch(() => {});
}
let abTimer = null;
function beaconAbandoned() {
  if (!CART.length) return;
  clearTimeout(abTimer);
  abTimer = setTimeout(() => {
    sendFunnel('begin_checkout', {
      customer_name: document.getElementById('ckName')?.value || '',
      customer_phone: document.getElementById('ckPhone')?.value || '',
      governorate: document.getElementById('ckGov')?.value || '',
      cart_items: CART
    });
  }, 600);
}

async function loadStore() {
  if (Q_TRACK && Q_TOK) {
    await loadPublicTrack(Q_TRACK, Q_TOK);
  }
  const r = await fetch('api/storefront_engine.php?action=public_store&' + qsAuth());
  const j = await r.json();
  if (!j.success) {
    document.getElementById('brandTitle').textContent = 'متجر غير متاح';
    document.getElementById('shopView').innerHTML = `<div class="cline" style="max-width:480px;margin:40px auto;text-align:center;padding:24px"><div style="font-size:2rem">🛍️</div><div>${esc(j.error || 'تعذر تحميل المتجر')}</div></div>`;
    return;
  }
  CFG = j.config || {};
  ITEMS = j.items || [];
  ZONES = j.zones || [];
  REVIEWS = j.reviews || [];
  PROMOS = j.promos || [];

  if (CFG.primary_color) document.documentElement.style.setProperty('--pri', CFG.primary_color);
  if (CFG.accent_color) document.documentElement.style.setProperty('--acc', CFG.accent_color);
  document.title = (CFG.brand_name || 'متجر إلكتروني') + ' — المتجر الذري';
  document.getElementById('brandTitle').textContent = CFG.brand_name || 'متجر المنشأة';
  if (CFG.logo_url) document.getElementById('brandLogo').innerHTML = `<img src="${esc(CFG.logo_url)}" alt="logo">`;
  if (CFG.announcement_bar) {
    const ab = document.getElementById('annBar');
    ab.textContent = CFG.announcement_bar; ab.style.display = 'block';
  }
  document.getElementById('heroTitle').textContent = CFG.hero_title || CFG.brand_name;
  document.getElementById('heroSub').textContent = CFG.hero_subtitle || '';
  document.getElementById('heroCtaBtn').textContent = CFG.hero_cta || 'تسوق الآن ↓';
  if (CFG.whatsapp_phone) {
    const wb = document.getElementById('waContactBtn');
    wb.href = 'https://wa.me/' + String(CFG.whatsapp_phone).replace(/[^\d]/g, '');
    wb.style.display = 'inline-flex';
  }
  document.getElementById('curBtn').textContent = (CFG.currency_symbol || 'ج.س') + ' ⇄ $';

  // Active promo badges
  document.getElementById('promoBadges').innerHTML = PROMOS.map(p => {
    const lbl = p.coupon_type === 'bogo_2_1' ? '🎁 اشتري 2 والثالثة هدية' : (p.coupon_type === 'free_ship' ? '🚚 شحن مجاني' : (p.coupon_type === 'pct' ? `خصم ${p.discount_value}%` : `خصم ${money(p.discount_value)}`));
    return `<span class="pill p-warn" style="cursor:pointer" onclick="navigator.clipboard?.writeText('${esc(p.code)}');alert('تم نسخ كود الخصم: ${esc(p.code)}')">🎟️ ${lbl} • كود: <b>${esc(p.code)}</b></span>`;
  }).join('');

  // Shipping zones dropdown
  const govSel = document.getElementById('ckGov');
  govSel.innerHTML = `<option value="">اختر المنطقة / المحافظة</option>` + ZONES.map(z => `<option value="${esc(z.zone_name)}" data-fee="${z.shipping_fee}">${esc(z.zone_name)} (${Number(z.shipping_fee) > 0 ? money(z.shipping_fee) : 'مجاني'} • ${esc(z.eta_days)})</option>`).join('');

  // Payment methods
  const pms = [];
  if (CFG.allow_cod) pms.push({ k: 'cod', l: '💵 الدفع عند الاستلام' });
  if (CFG.allow_bank_transfer) pms.push({ k: 'bank_transfer', l: '🏦 تحويل بنكي (درع تأكيد)' });
  if (CFG.allow_card_gateway) pms.push({ k: 'card_online', l: '💳 بطاقة أونلاين' });
  if (!pms.length) pms.push({ k: 'cod', l: '💵 الدفع عند الاستلام' });
  PAY_M = pms[0].k;
  document.getElementById('payMethodsBox').innerHTML = pms.map(m => `<button type="button" class="vchip ${m.k===PAY_M?'on':''}" id="pm-${m.k}" onclick="selectPayMethod('${m.k}')">${m.l}</button>`).join('');
  if (Array.isArray(CFG.bank_accounts) && CFG.bank_accounts.length) {
    document.getElementById('bankAccsInfo').innerHTML = '<b>حسابات التحويل المعتمدة:</b><br>' + CFG.bank_accounts.map(b => `• ${esc(b.bank)}: <span dir="ltr">${esc(b.account)}</span> (${esc(b.holder || '')})`).join('<br>');
  } else {
    document.getElementById('bankAccsInfo').textContent = 'أدخل رقم عملية التحويل البنكي بعد التحويل ليتم مطابقته تلقائياً عبر درع «تأكيد».';
  }
  selectPayMethod(PAY_M);

  try { CART = JSON.parse(localStorage.getItem('mg_sf_cart_' + (CFG.slug || Q_TID)) || '[]') || []; } catch (e) { CART = []; }
  renderCats(); renderProducts(); renderCartUI();
  sendFunnel('store_view');
}

function renderCats() {
  const cats = ['all', ...Array.from(new Set(ITEMS.map(x => x.category || 'عام')))];
  document.getElementById('catBar').innerHTML = cats.map(c => `<button type="button" class="chip ${CUR_CAT===c?'on':''}" onclick="CUR_CAT='${esc(c)}';renderCats();renderProducts()">${c==='all'?'🌟 الكل':esc(c)}</button>`).join('');
}

function renderProducts() {
  const q = (document.getElementById('prodSearch').value || '').trim().toLowerCase();
  const sort = document.getElementById('prodSort').value;
  let list = ITEMS.filter(x => (CUR_CAT === 'all' || (x.category || 'عام') === CUR_CAT) && (!q || x.name.toLowerCase().includes(q) || (x.category || '').toLowerCase().includes(q)));
  if (sort === 'price_asc') list.sort((a, b) => a.price - b.price);
  else if (sort === 'price_desc') list.sort((a, b) => b.price - a.price);
  else if (sort === 'rating') list.sort((a, b) => (b.avg_rating || 0) - (a.avg_rating || 0));
  else list.sort((a, b) => (b.featured || 0) - (a.featured || 0));

  document.getElementById('emptyMsg').style.display = list.length ? 'none' : 'block';
  document.getElementById('prodGrid').innerHTML = list.map(it => {
    const discPct = (it.compare_price > it.price) ? Math.round((1 - it.price / it.compare_price) * 100) : 0;
    const outOfStock = Number(it.stock) <= 0;
    return `<article class="pcard" onclick="openProduct(${it.db_id})">
      <div class="pimg">
        ${it.image ? `<img src="${esc(it.image)}" alt="${esc(it.name)}" loading="lazy">` : `<div style="font-size:2.4rem">📦</div>`}
        ${discPct > 0 ? `<span class="pbadge">-${discPct}%</span>` : ''}
        <span class="pstock">${outOfStock ? 'نفدت الكمية' : ('متاح: ' + it.stock)}</span>
      </div>
      <div class="pbody">
        <div class="pname">${esc(it.name)}</div>
        ${it.review_count > 0 ? `<div class="prate">★ ${it.avg_rating} <span style="color:var(--mut)">(${it.review_count})</span></div>` : ''}
        <div class="pprice">
          <span class="pnow">${money(it.price)}</span>
          ${it.compare_price > it.price ? `<span class="pold">${money(it.compare_price)}</span>` : ''}
        </div>
        <button type="button" class="btn ${outOfStock?'b-out':'b-pri'}" style="width:100%;padding:8px;font-size:.82rem;margin-top:auto" ${outOfStock?'disabled':''} onclick="event.stopPropagation();${it.variants&&it.variants.length?`openProduct(${it.db_id})`:`addToCart(${it.db_id},'',1)`}">
          ${outOfStock ? 'غير متوفر' : (it.variants && it.variants.length ? 'اختر المقاس/اللون' : '+ أضف للسلة')}
        </button>
      </div>
    </article>`;
  }).join('');
}

let SEL_VARIANT = '';
function openProduct(dbId) {
  const it = ITEMS.find(x => x.db_id === dbId);
  if (!it) return;
  sendFunnel('product_view', { item_id: it.id });
  const vars = Array.isArray(it.variants) ? it.variants : [];
  SEL_VARIANT = vars.length ? (vars[0].label || '') : '';
  const revs = REVIEWS.filter(r => r.item_id === it.id);
  document.getElementById('prodModalBody').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center">
      <b style="font-size:1.05rem">${esc(it.name)}</b>
      <button type="button" class="ibtn" onclick="document.getElementById('prodModal').classList.remove('open')">✕</button>
    </div>
    <div style="border-radius:16px;overflow:hidden;background:var(--card2);max-height:260px;display:flex;align-items:center;justify-content:center">
      ${it.image ? `<img src="${esc(it.image)}" style="width:100%;max-height:260px;object-fit:contain">` : `<div style="padding:40px;font-size:3rem">📦</div>`}
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center">
      <span id="mdPrice" style="font-size:1.25rem;color:var(--pri);font-family:monospace">${money(it.price)}</span>
      <span class="pill p-ok">المخزون الحي: ${it.stock} ${esc(it.unit)}</span>
    </div>
    ${it.description ? `<p style="font-size:.82rem;color:var(--mut);line-height:1.55">${esc(it.description)}</p>` : ''}
    ${vars.length ? `<div><div style="font-size:.8rem;margin-bottom:6px">اختر الخيار (المقاس / اللون):</div>
      <div class="vchips">${vars.map((v, i) => `<button type="button" class="vchip ${i===0?'on':''}" onclick="pickVariant(this,'${esc(v.label)}',${Number(v.price||it.price)})">${esc(v.label)} (${v.stock})</button>`).join('')}</div></div>` : ''}
    <div class="row2">
      <input id="mdQty" type="number" min="1" max="${Math.max(1, it.stock)}" value="1">
      <button type="button" class="btn b-pri" ${it.stock<=0?'disabled':''} onclick="addToCart(${it.db_id},SEL_VARIANT,parseFloat(document.getElementById('mdQty').value)||1);document.getElementById('prodModal').classList.remove('open')">🛒 إضافة للسلة</button>
    </div>
    ${CFG.allow_reviews ? `<div style="border-top:1.5px dashed var(--bdr);padding-top:10px;display:grid;gap:7px">
      <div style="font-size:.84rem">⭐ آراء العملاء (${revs.length})</div>
      ${revs.slice(0, 5).map(r => `<div class="cline"><div style="display:flex;justify-content:space-between"><b>${esc(r.customer_name)} ${r.verified_purchase?'<span class="pill p-ok">مشتري موثق</span>':''}</b><span style="color:var(--gold)">${'★'.repeat(r.rating)}</span></div><div style="font-size:.78rem;color:var(--mut)">${esc(r.comment)}</div></div>`).join('') || '<div style="font-size:.76rem;color:var(--mut)">كن أول من يقيّم هذا المنتج.</div>'}
      <div class="row2"><input id="rvName" placeholder="اسمك"><select id="rvRate"><option value="5">★★★★★ ممتاز</option><option value="4">★★★★ جيد جداً</option><option value="3">★★★ جيد</option><option value="2">★★ مقبول</option><option value="1">★ ضعيف</option></select></div>
      <div style="display:flex;gap:6px"><input id="rvText" placeholder="اكتب تجربتك مع المنتج..."><button type="button" class="btn b-acc" onclick="sendReview('${esc(it.id)}')">نشر</button></div>
    </div>` : ''}
  `;
  document.getElementById('prodModal').classList.add('open');
}
function pickVariant(el, lbl, pr) {
  SEL_VARIANT = lbl;
  el.parentElement.querySelectorAll('.vchip').forEach(b => b.classList.remove('on'));
  el.classList.add('on');
  document.getElementById('mdPrice').textContent = money(pr);
}
async function sendReview(itemId) {
  const nm = document.getElementById('rvName').value.trim();
  const rt = parseInt(document.getElementById('rvRate').value, 10) || 5;
  const cm = document.getElementById('rvText').value.trim();
  if (!nm) return alert('أدخل اسمك أولاً');
  const r = await fetch('api/storefront_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(Object.assign({ action: 'submit_review', item_id: itemId, customer_name: nm, rating: rt, comment: cm }, bodyAuth())) });
  const j = await r.json();
  if (j.success) { alert('✅ شكراً لتقييمك!'); document.getElementById('prodModal').classList.remove('open'); loadStore(); }
  else alert(j.error || 'تعذر حفظ التقييم');
}

function addToCart(dbId, variant, qty) {
  const it = ITEMS.find(x => x.db_id === dbId);
  if (!it) return;
  let pr = it.price;
  if (variant && Array.isArray(it.variants)) {
    const vr = it.variants.find(v => v.label === variant);
    if (vr && Number(vr.price) > 0) pr = Number(vr.price);
  }
  const ex = CART.find(c => c.db_id === dbId && c.variant === variant);
  if (ex) ex.qty = Math.min(Number(it.stock), ex.qty + qty);
  else CART.push({ db_id: dbId, id: it.id, name: it.name, variant, price: pr, qty: Math.min(Number(it.stock), qty), image: it.image });
  saveCart();
  sendFunnel('add_to_cart', { item_id: it.id, cart_items: CART });
}
function saveCart() {
  localStorage.setItem('mg_sf_cart_' + (CFG.slug || Q_TID), JSON.stringify(CART));
  renderCartUI();
}
function chgQty(idx, d) {
  CART[idx].qty += d;
  if (CART[idx].qty <= 0) CART.splice(idx, 1);
  APPLIED_COUPON = null;
  saveCart();
}
function selectPayMethod(m) {
  PAY_M = m;
  document.querySelectorAll('#payMethodsBox .vchip').forEach(b => b.classList.remove('on'));
  document.getElementById('pm-' + m)?.classList.add('on');
  document.getElementById('bankPayBox').style.display = (m === 'bank_transfer') ? 'grid' : 'none';
}
function openCart() {
  renderCartUI();
  document.getElementById('cartModal').classList.add('open');
  if (CART.length) sendFunnel('begin_checkout', { cart_items: CART });
}
function getSelectedShippingFee(sub) {
  if (Number(CFG.free_shipping_threshold) > 0 && sub >= Number(CFG.free_shipping_threshold)) return 0;
  const sel = document.getElementById('ckGov');
  const opt = sel && sel.selectedOptions[0];
  if (opt && opt.dataset.fee !== undefined) return Number(opt.dataset.fee || 0);
  return Number(CFG.flat_shipping_fee || 0);
}
function updateCheckoutTotals() {
  const sub = CART.reduce((s, x) => s + x.price * x.qty, 0);
  let ship = getSelectedShippingFee(sub);
  let disc = 0;
  if (APPLIED_COUPON && APPLIED_COUPON.valid) {
    disc = Number(APPLIED_COUPON.discount || 0);
    if (APPLIED_COUPON.type === 'free_ship') ship = 0;
  }
  const grand = Math.max(0, sub - disc) + ship;
  document.getElementById('ckSub').textContent = money(sub);
  document.getElementById('ckShip').textContent = ship > 0 ? money(ship) : 'مجاني 🎉';
  document.getElementById('ckGrand').textContent = money(grand);
  const dr = document.getElementById('ckDiscRow');
  if (disc > 0) { dr.hidden = false; document.getElementById('ckDisc').textContent = '-' + money(disc); }
  else dr.hidden = true;

  const fsb = document.getElementById('freeShipBar');
  const thr = Number(CFG.free_shipping_threshold || 0);
  if (thr > 0 && CART.length) {
    fsb.style.display = 'block';
    fsb.textContent = sub >= thr ? '🎉 مبروك! حصلت على شحن مجاني لهذا الطلب.' : ('🚚 أضف بقيمة ' + money(thr - sub) + ' للحصول على شحن مجاني!');
  } else fsb.style.display = 'none';
}
function renderCartUI() {
  const cnt = CART.reduce((s, x) => s + x.qty, 0);
  const sub = CART.reduce((s, x) => s + x.price * x.qty, 0);
  document.getElementById('hdrCartCnt').textContent = cnt;
  document.getElementById('fabCnt').textContent = cnt;
  document.getElementById('fabTot').textContent = money(sub);
  document.getElementById('fabCart').style.display = cnt > 0 ? 'flex' : 'none';

  document.getElementById('cartItemsBox').innerHTML = CART.map((c, i) => `
    <div class="cline" style="grid-template-columns:1fr auto;align-items:center">
      <div><b>${esc(c.name)}</b> ${c.variant?`<small style="color:var(--pri)">[${esc(c.variant)}]</small>`:''}<div style="font-size:.78rem;color:var(--mut)">${money(c.price)} × ${c.qty} = <b style="color:var(--txt)">${money(c.price*c.qty)}</b></div></div>
      <div style="display:flex;gap:5px;align-items:center"><button type="button" class="ibtn" onclick="chgQty(${i},-1)">-</button><span>${c.qty}</span><button type="button" class="ibtn" onclick="chgQty(${i},1)">+</button></div>
    </div>`).join('') || '<div style="text-align:center;color:var(--mut);padding:18px">السلة فارغة — أضف منتجات للطلب.</div>';
  document.getElementById('checkoutForm').style.display = CART.length ? 'grid' : 'none';
  updateCheckoutTotals();
}
async function applyCoupon() {
  const code = document.getElementById('ckCoupon').value.trim();
  const msg = document.getElementById('couponMsg');
  if (!code) return;
  const sub = CART.reduce((s, x) => s + x.price * x.qty, 0);
  const r = await fetch('api/storefront_engine.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(Object.assign({ action: 'validate_coupon', code, shipping_fee: getSelectedShippingFee(sub), items: CART }, bodyAuth()))
  });
  const j = await r.json();
  msg.style.display = 'block';
  if (j.success && j.result && j.result.valid) {
    APPLIED_COUPON = j.result;
    msg.style.color = 'var(--pri)';
    msg.textContent = '✅ ' + j.result.reason;
  } else {
    APPLIED_COUPON = null;
    msg.style.color = 'var(--err)';
    msg.textContent = '❌ ' + (j.result?.reason || j.error || 'كوبون غير صالح');
  }
  updateCheckoutTotals();
}
async function submitOrder() {
  const errEl = document.getElementById('ckErr');
  errEl.style.display = 'none';
  const btn = document.getElementById('btnSubmitOrder');
  btn.disabled = true; btn.textContent = '⏳ جاري تأكيد الطلب وحجز المخزون ذرياً...';
  try {
    const payload = Object.assign({
      action: 'place_order',
      tx_uuid: 'SF-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7),
      session_key: SESS_KEY,
      customer_name: document.getElementById('ckName').value.trim(),
      customer_phone: document.getElementById('ckPhone').value.trim(),
      governorate: document.getElementById('ckGov').value,
      address_detail: document.getElementById('ckAddr').value.trim(),
      coupon_code: APPLIED_COUPON?.code || '',
      pay_method: PAY_M,
      bank_key: document.getElementById('ckBankKey').value,
      bank_ref: document.getElementById('ckBankRef').value.trim(),
      notes: document.getElementById('ckNotes').value.trim(),
      items: CART
    }, bodyAuth());
    const r = await fetch('api/storefront_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
    const j = await r.json();
    if (!j.success) {
      errEl.textContent = j.error || 'تعذر إتمام الطلب'; errEl.style.display = 'block'; return;
    }
    CART = []; APPLIED_COUPON = null; saveCart();
    document.getElementById('cartModal').classList.remove('open');
    const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' + encodeURIComponent(j.track_url);
    document.getElementById('okModalBody').innerHTML = `
      <div style="font-size:2.6rem">🎉</div>
      <div style="font-size:1.18rem;color:var(--pri)">تم استلام طلبك بنجاح!</div>
      <div style="font-family:monospace;font-size:1.05rem">#${esc(j.order_no)}</div>
      <div class="cline"><div>الإجمالي النهائي: <b style="color:var(--pri)">${money(j.grand_total)}</b></div>
        <div style="font-size:.76rem;color:var(--mut)">ختم التوثيق: #${esc(j.seal_hash)}</div></div>
      <img src="${qrUrl}" alt="QR" style="width:150px;height:150px;margin:0 auto;border-radius:14px;background:#fff;padding:6px">
      <div class="row2">
        <button type="button" class="btn b-pri" onclick="document.getElementById('okModal').classList.remove('open');loadPublicTrack('${esc(j.order_no)}','${esc(j.track_token)}')">📦 تتبع طلبي الآن</button>
        <button type="button" class="btn b-out" onclick="document.getElementById('okModal').classList.remove('open');loadStore()">🛍️ متابعة التسوق</button>
      </div>`;
    document.getElementById('okModal').classList.add('open');
  } finally {
    btn.disabled = false; btn.textContent = '✅ تأكيد وإرسال الطلب الآن';
  }
}

async function openTrackPrompt() {
  const no = prompt('أدخل رقم الطلب (مثال: ORD-261231-XXXXX):');
  if (!no) return;
  const tok = prompt('أدخل رمز التتبع المرسل لك:');
  if (!tok) return;
  loadPublicTrack(no.trim(), tok.trim());
}
async function loadPublicTrack(ordNo, tok) {
  const r = await fetch('api/storefront_engine.php?action=public_track_order&' + qsAuth() + '&order_no=' + encodeURIComponent(ordNo) + '&tok=' + encodeURIComponent(tok));
  const j = await r.json();
  if (!j.success) { alert(j.error || 'تعذر العثور على الطلب'); return; }
  const o = j.order;
  const stageIdx = { new: 0, confirmed: 1, preparing: 2, shipped: 3, delivered: 4 }[o.order_status] ?? -1;
  const labels = ['جديد', 'تم التأكيد', 'التجهيز', 'في الشحن', 'تم التسليم'];
  document.getElementById('shopView').style.display = 'none';
  document.getElementById('trackView').style.display = 'block';
  document.getElementById('trackBody').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center">
      <b>📦 تتبع الطلب #${esc(o.order_no)}</b>
      <span class="pill ${o.order_status==='delivered'?'p-ok':'p-warn'}">${esc(o.courier_status || o.order_status)}</span>
    </div>
    <div style="font-size:.82rem;color:var(--mut)">👤 ${esc(o.customer_name)} • 📍 ${esc(o.governorate)} ${esc(o.address_detail)}</div>
    <div class="steps">${labels.map((lb, i) => `<div class="stp ${stageIdx>=i?'done':''}">${i+1}. ${lb}</div>`).join('')}</div>
    ${o.tracking_no ? `<div class="cline" style="border-color:var(--acc)">🚚 شركة الشحن: <b>${esc(o.courier_provider)}</b> • رقم البوليصة: <b dir="ltr">${esc(o.tracking_no)}</b></div>` : ''}
    <div style="display:grid;gap:5px">${(o.items||[]).map(x => `<div class="cline" style="display:flex;justify-content:space-between"><span>${esc(x.name)} ${x.variant?`[${esc(x.variant)}]`:''} × ${x.qty}</span><b>${fmt(x.line_total)} ${esc(j.currency_symbol)}</b></div>`).join('')}</div>
    <div style="display:flex;justify-content:space-between;font-size:1.05rem"><span>الإجمالي (شامل الشحن ${fmt(o.shipping_sdg)}):</span><b style="color:var(--pri)">${fmt(o.grand_total_sdg)} ${esc(j.currency_symbol)}</b></div>
    ${o.order_status === 'new' && o.wa_confirm_state !== 'customer_confirmed' ? `<button type="button" class="btn b-pri" onclick="confirmFromTrack('${esc(o.order_no)}','${esc(tok)}')">✅ أؤكد طلبي وجاهز للاستلام</button>` : ''}
  `;
}
async function confirmFromTrack(ordNo, tok) {
  const r = await fetch('api/storefront_engine.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(Object.assign({ action: 'public_customer_confirm', order_no: ordNo, tok, decision: 'confirm' }, bodyAuth())) });
  const j = await r.json();
  if (j.success) { alert('✅ تم تأكيد طلبك بنجاح وجاري تجهيزه للشحن!'); loadPublicTrack(ordNo, tok); }
  else alert(j.error || 'تنبيه');
}
function closeTrackView() {
  document.getElementById('trackView').style.display = 'none';
  document.getElementById('shopView').style.display = 'block';
}
loadStore();
</script>
</body>
</html>
