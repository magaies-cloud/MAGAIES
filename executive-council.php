<?php
/**
 * AL-SAYTARA ERP 2027 — Sovereign Executive Council 365°
 * («مجلس البروفيسور للقرار 365° — خلوة المصارحة والحلول الاستراتيجية»)
 * Dual-Device Responsive War-Room (Mobile + Laptop/Desktop)
 * Powered by Gemini 4 Neon (xhigh) + Gemini 4 Carbon (high) + Gemini 3.8 Human-Breath TTS + Gemini Live 1
 */
if (file_exists(__DIR__ . '/db_bridge.php')) require_once __DIR__ . '/db_bridge.php';
if (file_exists(__DIR__ . '/mobile_auth_guard.php')) require_once __DIR__ . '/mobile_auth_guard.php';
$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (function_exists('requireMobileAuth')) requireMobileAuth($pdo, false);
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>مجلس البروفيسور للقرار 365° — خلوة المصارحة والحلول الاستراتيجية | السيطرة ERP 2027</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<link id="magaies-desktop-on-mobile-pro-css" rel="stylesheet" href="css/desktop-on-mobile-pro-2027.css?v=<?= @filemtime(__DIR__ . '/css/desktop-on-mobile-pro-2027.css') ?: '2027_v193' ?>">
<link id="magaies-sovereign-multidevice-css" rel="stylesheet" href="css/sovereign-multidevice-2027.css?v=<?= @filemtime(__DIR__ . '/css/sovereign-multidevice-2027.css') ?: '2027_v193' ?>">
<link id="magaies-sovereign-theme-contrast-css" rel="stylesheet" href="css/sovereign-theme-contrast-2027.css?v=<?= @filemtime(__DIR__ . '/css/sovereign-theme-contrast-2027.css') ?: '2027_v193' ?>">
<script src="js/sovereign-device-bridge-2027.js?v=<?= @filemtime(__DIR__ . '/js/sovereign-device-bridge-2027.js') ?: '2027_v193' ?>" defer></script>
<style>
:root{
  --bg:#020617;--bg2:#071024;--card:#0b1328;--card2:#131f3a;--inp:#081020;--bdr:#263759;
  --txt:#f8fafc;--mut:#94a3b8;--ok:#10b981;--gold:#f59e0b;--err:#f43f5e;--sky:#38bdf8;--ind:#818cf8;
  --bw:1.8px;--shadow:0 16px 40px rgba(0,0,0,.45);
}
html[data-mode="light"]{
  --bg:#f1f5f9;--bg2:#e2e8f0;--card:#ffffff;--card2:#f8fafc;--inp:#ffffff;--bdr:#cbd5e1;
  --txt:#0f172a;--mut:#475569;--ok:#047857;--gold:#b45309;--err:#be123c;--sky:#0284c7;--ind:#4f46e5;
  --bw:2px;--shadow:0 12px 30px rgba(15,23,42,.1);
}
*{box-sizing:border-box;margin:0;padding:0;font-family:'Cairo','Tajawal',system-ui,sans-serif}
body{background:radial-gradient(circle at top right,rgba(56,189,248,.11),transparent 36%),radial-gradient(circle at top left,rgba(16,185,129,.09),transparent 34%),var(--bg);color:var(--txt);min-height:100dvh;font-weight:800;padding-bottom:84px;line-height:1.55}

/* Header */
.hdr{position:sticky;top:0;z-index:45;background:rgba(11,19,40,.92);backdrop-filter:blur(14px);border-bottom:var(--bw) solid var(--bdr);padding:10px 14px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
html[data-mode="light"] .hdr{background:rgba(255,255,255,.94)}
.brand{display:flex;align-items:center;gap:10px}
.brand-orb{width:42px;height:42px;border-radius:14px;background:linear-gradient(135deg,#0284c7,#10b981,#f59e0b);display:grid;place-items:center;font-size:1.35rem;box-shadow:0 6px 20px rgba(56,189,248,.35);flex-shrink:0}
.brand-title{font-size:1.02rem;font-weight:900;letter-spacing:-.01em}
.brand-sub{font-size:.7rem;color:var(--mut);font-weight:800}
.hdr-actions{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.btn{border:var(--bw) solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:12px;padding:7px 12px;font-size:.78rem;font-weight:900;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:6px;transition:transform .14s,border-color .14s,box-shadow .14s;white-space:nowrap}
.btn:hover{border-color:var(--sky);transform:translateY(-1px)}
.btn:active{transform:scale(.97)}
.btn.primary{background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff;border-color:#38bdf8;box-shadow:0 6px 20px rgba(2,132,199,.32)}
.btn.emerald{background:linear-gradient(135deg,#059669,#047857);color:#fff;border-color:#34d399;box-shadow:0 6px 20px rgba(16,185,129,.3)}
.btn.gold{background:linear-gradient(135deg,#d97706,#b45309);color:#fff;border-color:#fbbf24}
.btn.rose{background:linear-gradient(135deg,#e11d48,#be123c);color:#fff;border-color:#fb7185}
.btn.sm{padding:5px 9px;font-size:.72rem;border-radius:10px}

/* Container & Responsive Dual-Device Grid */
.wrap{max-width:1440px;margin:14px auto;padding:0 12px;display:grid;gap:14px}
.war-grid{display:grid;grid-template-columns:1fr;gap:14px;align-items:start}
@media(min-width:1060px){
  .wrap{padding:0 20px}
  .war-grid{grid-template-columns:minmax(0,1.42fr) minmax(370px,.88fr);gap:18px}
  .sticky-col{position:sticky;top:76px;display:grid;gap:14px}
}
.main-col{display:grid;gap:14px}
.card{background:var(--card);border:var(--bw) solid var(--bdr);border-radius:20px;padding:15px;display:grid;gap:12px;box-shadow:var(--shadow)}
.card-hd{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.card-ttl{font-size:.96rem;font-weight:900;display:flex;align-items:center;gap:7px}
.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:999px;font-size:.7rem;font-weight:900;border:1px solid transparent}
.b-ok{background:rgba(16,185,129,.16);color:#34d399;border-color:rgba(16,185,129,.45)}
.b-warn{background:rgba(245,158,11,.16);color:#fbbf24;border-color:rgba(245,158,11,.45)}
.b-err{background:rgba(244,63,94,.16);color:#fb7185;border-color:rgba(244,63,94,.45)}
.b-sky{background:rgba(56,189,248,.16);color:#38bdf8;border-color:rgba(56,189,248,.45)}
html[data-mode="light"] .b-ok{color:#047857}
html[data-mode="light"] .b-warn{color:#b45309}
html[data-mode="light"] .b-err{color:#be123c}
html[data-mode="light"] .b-sky{color:#0369a1}

/* Hero Peace-of-Mind Gauge */
.hero{background:linear-gradient(135deg,rgba(14,165,233,.13),rgba(16,185,129,.09),rgba(245,158,11,.08)),var(--card);border-color:rgba(56,189,248,.48)}
.hero-top{display:grid;grid-template-columns:1fr;gap:14px;align-items:center}
@media(min-width:860px){.hero-top{grid-template-columns:auto 1fr auto;gap:18px}}
.gauge-box{position:relative;width:112px;height:112px;margin:0 auto;display:grid;place-items:center}
.gauge-box svg{transform:rotate(-90deg);width:112px;height:112px}
.gauge-val{position:absolute;text-align:center}
.gauge-num{font-size:1.7rem;font-weight:900;line-height:1;font-family:monospace}
.gauge-lbl{font-size:.66rem;color:var(--mut);font-weight:900}
.hero-controls{display:flex;flex-wrap:wrap;gap:7px;align-items:center}
.hero-select{background:var(--inp);color:var(--txt);border:var(--bw) solid var(--bdr);border-radius:11px;padding:7px 10px;font-size:.76rem;font-weight:900;outline:none}
.kpi-strip{display:grid;grid-template-columns:repeat(2,1fr);gap:9px}
@media(min-width:740px){.kpi-strip{grid-template-columns:repeat(3,1fr)}}
@media(min-width:1200px){.kpi-strip{grid-template-columns:repeat(6,1fr)}}
.kpi{background:var(--card2);border:1.6px solid var(--bdr);border-radius:15px;padding:10px 11px;display:grid;gap:3px}
.kpi-l{font-size:.7rem;color:var(--mut);font-weight:800}
.kpi-v{font-size:1.03rem;font-weight:900;font-family:monospace}
.kpi-s{font-size:.67rem;color:var(--mut)}

/* Pressures strip */
.pressures-list{display:flex;flex-wrap:wrap;gap:6px}
.p-chip{padding:5px 10px;border-radius:11px;font-size:.74rem;font-weight:900;display:inline-flex;align-items:center;gap:5px;border:1.4px solid}
.p-chip.RED{background:rgba(244,63,94,.14);border-color:rgba(244,63,94,.55);color:#fda4af}
.p-chip.AMBER{background:rgba(245,158,11,.14);border-color:rgba(245,158,11,.55);color:#fcd34d}
html[data-mode="light"] .p-chip.RED{color:#be123c}
html[data-mode="light"] .p-chip.AMBER{color:#b45309}

/* Top-3 Calm Rescue Protocol */
.rescue-grid{display:grid;grid-template-columns:1fr;gap:9px}
@media(min-width:760px){.rescue-grid{grid-template-columns:repeat(3,1fr)}}
.rescue-card{background:linear-gradient(135deg,rgba(16,185,129,.08),var(--card2));border:1.6px solid rgba(56,189,248,.45);border-radius:15px;padding:11px 12px;display:grid;gap:6px;align-content:space-between}

/* 6-Professor Council Grid */
.council-grid{display:grid;grid-template-columns:1fr;gap:10px}
@media(min-width:680px){.council-grid{grid-template-columns:repeat(2,1fr)}}
.prof-card{background:var(--card2);border:1.6px solid var(--bdr);border-right:4px solid var(--sky);border-radius:16px;padding:12px 13px;display:grid;gap:6px}
.prof-card[data-role="cfo"]{border-right-color:#10b981}
.prof-card[data-role="cro"]{border-right-color:#38bdf8}
.prof-card[data-role="coo"]{border-right-color:#f59e0b}
.prof-card[data-role="gov"]{border-right-color:#a855f7}
.prof-card[data-role="cao"]{border-right-color:#06b6d4}
.prof-card[data-role="guardian"]{border-right-color:#ec4899}
.prof-hd{display:flex;align-items:center;gap:7px;font-size:.85rem;font-weight:900}
.prof-txt{font-size:.79rem;color:var(--txt);opacity:.94;font-weight:700;line-height:1.6}
.audit-grid{display:grid;grid-template-columns:1fr;gap:6px}
@media(min-width:720px){.audit-grid{grid-template-columns:repeat(2,1fr)}}
.audit-row{background:var(--card2);border:1.4px solid var(--bdr);border-radius:12px;padding:7px 10px;font-size:.75rem;display:flex;align-items:center;gap:7px}

/* 24h Concrete Playbook */
.play-grid{display:grid;grid-template-columns:1fr;gap:9px}
@media(min-width:680px){.play-grid{grid-template-columns:repeat(2,1fr)}}
.play-item{background:var(--card2);border:1.6px solid var(--bdr);border-radius:15px;padding:11px 12px;display:grid;gap:4px}
.play-tag{font-size:.74rem;font-weight:900;display:inline-flex;align-items:center;gap:5px}
.play-body{font-size:.8rem;font-weight:700;line-height:1.58}

/* Confessions */
.conf-list{display:grid;gap:7px}
.conf-item{background:linear-gradient(90deg,rgba(56,189,248,.07),var(--card2));border:1.5px solid var(--bdr);border-radius:13px;padding:9px 12px;font-size:.8rem;font-weight:700;line-height:1.6}

/* Tabs */
.tabs{display:flex;gap:6px;flex-wrap:wrap}
.tab-btn{border:1.6px solid var(--bdr);background:var(--card2);color:var(--txt);border-radius:11px;padding:7px 11px;font-size:.75rem;font-weight:900;cursor:pointer;transition:.14s}
.tab-btn.on{background:linear-gradient(135deg,#0284c7,#059669);color:#fff;border-color:#38bdf8;box-shadow:0 4px 14px rgba(2,132,199,.3)}
.tab-pane{display:none}
.tab-pane.on{display:grid;gap:10px}

/* Pure CSS Bar Charts (Zero CDN!) */
.bars-wrap{display:flex;align-items:flex-end;gap:4px;height:142px;padding:12px 8px 6px;background:var(--inp);border:1.5px solid var(--bdr);border-radius:14px;overflow-x:auto}
.bar-col{flex:1;min-width:20px;display:flex;flex-direction:column;align-items:center;gap:4px;height:100%;justify-content:flex-end}
.bar-fill{width:100%;max-width:26px;border-radius:6px 6px 2px 2px;background:linear-gradient(180deg,#38bdf8,#0284c7);min-height:4px;transition:height .3s}
.bar-fill.peak{background:linear-gradient(180deg,#34d399,#059669);box-shadow:0 0 12px rgba(16,185,129,.45)}
.bar-fill.crunch{background:linear-gradient(180deg,#fb7185,#e11d48)}
.bar-lbl{font-size:.63rem;color:var(--mut);font-weight:900;white-space:nowrap}

/* Tables & DNA rows */
.tbl-wrap{overflow-x:auto;border:1.5px solid var(--bdr);border-radius:14px}
table{width:100%;border-collapse:collapse;font-size:.78rem}
th,td{padding:8px 10px;text-align:right;border-bottom:1px solid var(--bdr)}
th{background:var(--card2);color:var(--sky);font-weight:900;font-size:.73rem}
tr:last-child td{border-bottom:none}
.dna-list{display:grid;gap:7px}
.dna-row{background:var(--card2);border:1.5px solid var(--bdr);border-radius:13px;padding:9px 11px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;font-size:.79rem}

/* Strategic Council Chat (Right Sticky Column) */
.chat-card{border-color:rgba(16,185,129,.52)}
.chat-thread{max-height:360px;min-height:175px;overflow-y:auto;background:var(--inp);border:1.5px solid var(--bdr);border-radius:15px;padding:10px;display:grid;gap:9px;align-content:start}
.msg{padding:10px 12px;border-radius:14px;font-size:.8rem;line-height:1.62;font-weight:700;display:grid;gap:6px}
.msg.user{background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff;margin-right:16%;border-bottom-left-radius:4px}
.msg.ai{background:var(--card2);border:1.5px solid rgba(56,189,248,.38);margin-left:6%;border-bottom-right-radius:4px}
.msg-steps{display:grid;gap:4px;margin-top:4px;padding-top:6px;border-top:1px dashed var(--bdr);font-size:.75rem}
.chips-row{display:flex;gap:5px;flex-wrap:wrap}
.q-chip{border:1.4px solid rgba(56,189,248,.45);background:rgba(56,189,248,.1);color:var(--txt);border-radius:999px;padding:5px 10px;font-size:.71rem;font-weight:900;cursor:pointer;transition:.14s}
.q-chip:hover{background:rgba(56,189,248,.24)}
.chat-form{display:flex;gap:6px;align-items:center}
.chat-inp{flex:1;background:var(--inp);color:var(--txt);border:var(--bw) solid var(--bdr);border-radius:13px;padding:10px 12px;font-size:.82rem;font-weight:800;outline:none}
.chat-inp:focus{border-color:var(--sky)}
.mic-btn{width:42px;height:42px;border-radius:13px;border:var(--bw) solid #10b981;background:linear-gradient(135deg,#059669,#047857);color:#fff;font-size:1.1rem;cursor:pointer;flex-shrink:0}
.mic-btn.rec{background:linear-gradient(135deg,#e11d48,#be123c);border-color:#fda4af;animation:ecPulse 1s infinite}
@keyframes ecPulse{0%,100%{box-shadow:0 0 0 0 rgba(244,63,94,.6)}50%{box-shadow:0 0 0 10px rgba(244,63,94,0)}}

/* What-If Simulator */
.sim-card{border-color:rgba(245,158,11,.48)}
.slider-row{display:grid;gap:4px}
.slider-hd{display:flex;justify-content:space-between;font-size:.76rem;font-weight:900}
.slider-hd b{color:var(--gold);font-family:monospace}
input[type=range]{width:100%;accent-color:#f59e0b;cursor:pointer;height:6px}
.sim-res{display:grid;grid-template-columns:repeat(2,1fr);gap:7px;background:var(--inp);border:1.5px solid rgba(245,158,11,.4);border-radius:14px;padding:10px}
.sim-box{display:grid;gap:2px}
.sim-box span{font-size:.68rem;color:var(--mut)}
.sim-box b{font-size:.95rem;font-family:monospace;color:var(--ok)}
.sim-verdict{font-size:.76rem;color:var(--txt);background:rgba(16,185,129,.12);border:1.4px solid rgba(16,185,129,.4);border-radius:11px;padding:8px 10px;line-height:1.55}

.toast{position:fixed;bottom:18px;left:50%;transform:translateX(-50%);z-index:999;background:#0f172a;color:#f8fafc;border:1.8px solid #38bdf8;border-radius:999px;padding:8px 16px;font-size:.78rem;font-weight:900;box-shadow:0 12px 32px rgba(0,0,0,.5);display:none}
</style>
</head>
<body>

<header class="hdr">
  <div class="brand">
    <div class="brand-orb">👑</div>
    <div>
      <div class="brand-title">مجلس البروفيسور للقرار 365°</div>
      <div class="brand-sub">خلوة المصارحة والحلول الاستراتيجية • 5D سوق + مواسم + احتواء أزمات • Gemini 4 Neon (xhigh) &amp; 3.8 HD</div>
    </div>
  </div>
  <div class="hdr-actions">
    <a class="btn sm" href="mobile-dashboard.php">📱 الجوال</a>
    <a class="btn sm" href="magaiees_unified_dashboard.php">🖥️ اللابتوب</a>
    <a class="btn sm" href="mobile-governance-center.php">🛡️ الحوكمة</a>
    <button type="button" class="btn sm" id="ecThemeBtn" onclick="ecToggleTheme()">☀️/🌙</button>
    <button type="button" class="btn sm primary" onclick="ecLoadSnapshot(true)">🔄 تحديث حي</button>
  </div>
</header>

<div class="wrap">
  <!-- 1. HERO SANCTUARY & PRESSURE GAUGE -->
  <section class="card hero">
    <div class="hero-top">
      <div class="gauge-box">
        <svg viewBox="0 0 112 112">
          <circle cx="56" cy="56" r="46" fill="none" stroke="rgba(148,163,184,.2)" stroke-width="10"/>
          <circle id="ecGaugeArc" cx="56" cy="56" r="46" fill="none" stroke="#10b981" stroke-width="10" stroke-linecap="round" stroke-dasharray="289" stroke-dashoffset="250"/>
        </svg>
        <div class="gauge-val">
          <div class="gauge-num" id="ecPressureNum">--</div>
          <div class="gauge-lbl">مؤشر الضغط</div>
        </div>
      </div>

      <div style="display:grid;gap:7px">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
          <span class="badge b-sky" id="ecModeBadge">⏳ جاري قراءة نبض المنشأة خماسي الأبعاد...</span>
          <span class="badge b-ok" id="ecAudioEngineBadge">🎙️ Gemini 3.8 HD 24kHz (أنفاس بشرية)</span>
        </div>
        <div style="font-size:.82rem;color:var(--mut);font-weight:700">
          مساحتك الخاصة الهادئة: ندرس لك حركة السوق بالساعة والأسبوع والشهر والسنة ومواسم الأصناف، ونحوّل أي ضغط مالي أو تشغيلي إلى <b>خطة إنقاذ عملية خلال 24 ساعة</b>.
        </div>
        <div class="pressures-list" id="ecPressuresList"></div>
      </div>

      <div class="hero-controls">
        <button type="button" class="btn emerald" id="ecSpeakBriefBtn" onclick="ecSpeakExecutiveBrief()">🎙️ استمع لخلوة القرار</button>
        <button type="button" class="btn rose sm" id="ecStopAudioBtn" style="display:none" onclick="ecStopAudio()">⏹️ إيقاف الصوت</button>
        <button type="button" class="btn gold sm" id="ecLiveTokenBtn" onclick="ecStartLiveVoiceSession()">📞 حوار حي متواصل</button>
        <select id="ecDialectSel" class="hero-select" title="نبرة صوت البروفيسور">
          <option value="warm_professor">🎙️ بروفيسور دافئ حكيم</option>
          <option value="sudanese">🇸🇩 لهجة سودانية رصينة</option>
          <option value="gulf">🇸🇦 نبرة خليجية قيادية</option>
          <option value="egyptian">🇪🇬 نبرة مصرية ودودة</option>
        </select>
        <button type="button" class="btn sm" id="ecPrivacyBtn" onclick="ecTogglePrivacy()" title="وضع الخصوصية الصامت">🔊 الصوت نشط</button>
      </div>
    </div>

    <div class="kpi-strip" id="ecKpiStrip">
      <div class="kpi"><div class="kpi-l">💧 السيولة الحاضرة</div><div class="kpi-v" id="kLiq">--</div><div class="kpi-s" id="kRunway">صمود: -- يوم</div></div>
      <div class="kpi" style="border-color:rgba(16,185,129,.55)"><div class="kpi-l">🛡️ سقف الصرف الآمن اليوم</div><div class="kpi-v" id="kSafeSpend" style="color:var(--ok)">--</div><div class="kpi-s">بعد حجز الشيكات والتشغيل</div></div>
      <div class="kpi"><div class="kpi-l">📈 مبيعات 30 يوم</div><div class="kpi-v" id="kSales30">--</div><div class="kpi-s" id="kCredRatio">نسبة الآجل: --%</div></div>
      <div class="kpi"><div class="kpi-l">💰 هامش الربح الإجمالي</div><div class="kpi-v" id="kMargin">--%</div><div class="kpi-s" id="kCustActive">عملاء نشطون: --</div></div>
      <div class="kpi"><div class="kpi-l">🧊 سيولة مجمدة بالراكد</div><div class="kpi-v" id="kDead">--</div><div class="kpi-s" id="kDeadRatio">من المخزون: --%</div></div>
      <div class="kpi"><div class="kpi-l">🏦 شيكات 7 أيام (صادر/وارد)</div><div class="kpi-v" id="kPdc">--</div><div class="kpi-s" id="kRecPay">ذمم / موردين</div></div>
    </div>
  </section>

  <!-- 1B. TOP-3 CALM RESCUE PROTOCOL (ANTI-ALERT-FATIGUE SHIELD) -->
  <section class="card" id="ecTop3RescueCard" style="border-color:rgba(16,185,129,.52)">
    <div class="card-hd">
      <div class="card-ttl">🧭 درع الاحتواء النفسي: 3 قرارات إنقاذ فقط خلال 24 ساعة (بلا ضجيج 40 تنبيهاً)</div>
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        <button type="button" class="btn sm gold" onclick="ecDispatchGuardianShield()">🛡️ تثبيت في طابور الحارس الأمين</button>
      </div>
    </div>
    <div class="rescue-grid" id="ecTop3Grid"></div>
  </section>

  <!-- 2. DUAL-DEVICE WAR ROOM SPLIT -->
  <div class="war-grid">
    <!-- LEFT / PRIMARY INTELLIGENCE COLUMN -->
    <div class="main-col">

      <!-- 6-PROFESSOR SOVEREIGN COUNCIL -->
      <section class="card">
        <div class="card-hd">
          <div class="card-ttl">🎩 مجلس البروفيسورات الستة بعقول منفصلة (المالي • المبيعات • المخازن • الحوكمة • الأتمتة • الحارس الشخصي)</div>
          <span class="badge b-sky">صفر هلوسة • 100% بيانات منشأتك</span>
        </div>
        <div class="council-grid" id="ecCouncilGrid"></div>
      </section>

      <!-- 24-HOUR CONCRETE PLAYBOOK -->
      <section class="card">
        <div class="card-hd">
          <div class="card-ttl">⚡ خريطة القرار التنفيذي (قلّل هنا • زِد هنا • أوقف/سيّل • نفّذ الآن)</div>
          <span class="badge b-ok">اضغط «اعتماد» لتوثيق أي قرار بختم SHA-256</span>
        </div>
        <div class="play-grid" id="ecPlaybookGrid"></div>
      </section>

      <!-- UNPROMPTED DEEP CONFESSIONS -->
      <section class="card">
        <div class="card-hd">
          <div class="card-ttl">💎 مصارحات استراتيجية لم تخطر ببالك</div>
          <span class="badge b-warn">ذكاء استباقي 365°</span>
        </div>
        <div class="conf-list" id="ecConfessionsList"></div>
      </section>

      <!-- 5D TEMPORAL MARKET PULSE -->
      <section class="card">
        <div class="card-hd">
          <div class="card-ttl">🕰️ نبض السوق خماسي الأبعاد (الساعة • الأسبوع • الشهر • السنة ومواسم الأصناف)</div>
        </div>
        <div class="tabs" id="ecTimeTabs">
          <button type="button" class="tab-btn on" data-pane="t-hour">⏰ ساعات اليوم (0–23)</button>
          <button type="button" class="tab-btn" data-pane="t-week">📅 إيقاع الأسبوع</button>
          <button type="button" class="tab-btn" data-pane="t-month">📆 دورات الشهر</button>
          <button type="button" class="tab-btn" data-pane="t-year">🌍 السنة ومواسم البضائع (الحديد وغيرها)</button>
        </div>

        <div class="tab-pane on" id="t-hour">
          <div style="font-size:.78rem;color:var(--mut)" id="ecHourSummary">--</div>
          <div class="bars-wrap" id="ecHourBars"></div>
        </div>

        <div class="tab-pane" id="t-week">
          <div style="font-size:.78rem;color:var(--mut)" id="ecWeekSummary">--</div>
          <div class="tbl-wrap"><table><thead><tr><th>اليوم</th><th>المبيعات</th><th>المشتريات</th><th>صافي السيولة</th></tr></thead><tbody id="ecWeekBody"></tbody></table></div>
        </div>

        <div class="tab-pane" id="t-month">
          <div class="kpi-strip" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))" id="ecMonthPhases"></div>
        </div>

        <div class="tab-pane" id="t-year">
          <div style="font-size:.78rem;color:var(--mut)" id="ecYearSummary">--</div>
          <div class="bars-wrap" id="ecYearBars"></div>
          <div style="font-size:.82rem;font-weight:900;margin-top:4px">🔥 خريطة مواسم الأصناف (شهور الذروة والهدوء + نبوءة الشهر القادم):</div>
          <div class="tbl-wrap"><table><thead><tr><th>الصنف</th><th>كمية سنوية</th><th>شهور الذروة (سحب عالٍ)</th><th>شهور الهدوء</th><th>تنبيه الشهر القادم</th></tr></thead><tbody id="ecSeasonBody"></tbody></table></div>
        </div>
      </section>

      <!-- INVENTORY, PROFIT MARGINS, CUSTOMER & SUPPLIER DNA -->
      <section class="card">
        <div class="card-hd">
          <div class="card-ttl">🧬 رادار الأصناف والأرباح وسلوكيات العملاء والموردين</div>
        </div>
        <div class="tabs" id="ecDnaTabs">
          <button type="button" class="tab-btn on" data-pane="d-margins">💰 الأرباح العالية والمنخفضة</button>
          <button type="button" class="tab-btn" data-pane="d-rockets">🚀 صواريخ البيع</button>
          <button type="button" class="tab-btn" data-pane="d-dead">🧊 البضاعة الراكدة</button>
          <button type="button" class="tab-btn" data-pane="d-scarce">⚠️ الشح والنفاد</button>
          <button type="button" class="tab-btn" data-pane="d-people">🤝 العملاء المنقطعون والموردون</button>
        </div>
        <div class="tab-pane on dna-list" id="d-margins"></div>
        <div class="tab-pane dna-list" id="d-rockets"></div>
        <div class="tab-pane dna-list" id="d-dead"></div>
        <div class="tab-pane dna-list" id="d-scarce"></div>
        <div class="tab-pane dna-list" id="d-people"></div>
      </section>

      <!-- LIVE 8-POINT SOVEREIGN SELF-AUDIT & SIMULATION MONITOR -->
      <section class="card" id="ecAuditCard" style="border-color:rgba(56,189,248,.48)">
        <div class="card-hd">
          <div class="card-ttl">🧪 مرصد الفحص الذاتي وكفاءة الحارس الأمين الحي</div>
          <div style="display:flex;gap:6px;align-items:center">
            <span class="badge b-ok" id="ecAuditScoreBadge">جاري الفحص...</span>
            <button type="button" class="btn sm primary" onclick="ecRunSelfAuditNow()">🔄 فحص الكفاءة الآن</button>
          </div>
        </div>
        <div class="audit-grid" id="ecAuditGrid"></div>
      </section>
    </div>

    <!-- RIGHT / STICKY DIALOGUE, WHAT-IF SIMULATOR & CRYPTOGRAPHIC DECISION JOURNAL -->
    <aside class="sticky-col">
      <!-- EMPATHETIC CRISIS & STRATEGY DIALOGUE -->
      <section class="card chat-card">
        <div class="card-hd">
          <div class="card-ttl">💬 خلوة المصارحة والحلول (Gemini 4 Neon xhigh)</div>
          <span class="badge b-ok" id="ecChatModelBadge">💎 Neon xhigh + Carbon</span>
        </div>

        <div class="chat-thread" id="ecChatThread">
          <div class="msg ai">
            <div>🎩 <b>أهلاً بك يا سيدي المدير في خلوة القرار.</b><br>تحدث معي أو اكتب بحرية عن أي ضغط يواجهك الآن (ضغط سيولة، شيكات، ركود أصناف، شح بضاعة، هوامش ربح، حجب موردين، أو تأخر عملاء) وسأناقشك بهدوء وأضع معك خطة عملية بأرقام منشأتك الحية.</div>
          </div>
        </div>

        <div class="chips-row">
          <button type="button" class="q-chip" onclick="ecQuickAsk(this.textContent)">عندي ضغط سيولة وشيكات — أرتّبها كيف الآن؟</button>
          <button type="button" class="q-chip" onclick="ecQuickAsk(this.textContent)">كيف أتعامل مع ركود المخزن وشح الأصناف؟</button>
          <button type="button" class="q-chip" onclick="ecQuickAsk(this.textContent)">العملاء متأخرين والموردين ضاغطين — الحل شنو؟</button>
          <button type="button" class="q-chip" onclick="ecQuickAsk(this.textContent)">متى أفضل وقت للشراء قبل موسم الذروة؟</button>
        </div>

        <form class="chat-form" onsubmit="event.preventDefault(); ecSendChat();">
          <button type="button" class="mic-btn" id="ecChatMicBtn" onclick="ecToggleChatMic()" title="تحدث بالصوت مع البروفيسور">🎙️</button>
          <input type="text" id="ecChatInp" class="chat-inp" placeholder="فضفض للمجلس أو اسأل عن أي قرار استراتيجي...">
          <button type="submit" class="btn emerald">إرسال</button>
        </form>
      </section>

      <!-- INTERACTIVE WHAT-IF FINANCIAL SIMULATOR -->
      <section class="card sim-card">
        <div class="card-hd">
          <div class="card-ttl">🎛️ محاكي القرارات «ماذا لو؟» (غرفة اختبار الأثر المالي)</div>
          <button type="button" class="btn sm gold" onclick="ecSpeakWhatIf()">🔊 اسمع الأثر</button>
        </div>

        <div class="slider-row">
          <div class="slider-hd"><span>✂️ تقليص البيع الآجل وتحويله لكاش</span><b id="vCredit">15%</b></div>
          <input type="range" id="sCredit" min="0" max="50" step="5" value="15" oninput="ecRunWhatIf()">
        </div>
        <div class="slider-row">
          <div class="slider-hd"><span>🧊 تصفية وتسييل المخزون الراكد</span><b id="vDead">40%</b></div>
          <input type="range" id="sDead" min="0" max="90" step="5" value="40" oninput="ecRunWhatIf()">
        </div>
        <div class="slider-row">
          <div class="slider-hd"><span>📦 شراء مبكر قبل الموسم بخصم نقدي</span><b id="vEarly">6%</b></div>
          <input type="range" id="sEarly" min="0" max="20" step="1" value="6" oninput="ecRunWhatIf()">
        </div>
        <div class="slider-row">
          <div class="slider-hd"><span>🛡️ ترشيد المصروفات غير المنتجة</span><b id="vOpex">10%</b></div>
          <input type="range" id="sOpex" min="0" max="35" step="5" value="10" oninput="ecRunWhatIf()">
        </div>

        <div class="sim-res">
          <div class="sim-box"><span>💵 كاش فوري محرّر</span><b id="rFreed">--</b></div>
          <div class="sim-box"><span>💧 السيولة الجديدة المتوقعة</span><b id="rProj" style="color:var(--sky)">--</b></div>
          <div class="sim-box"><span>📈 تعزيز صافي الربح</span><b id="rProfit" style="color:var(--gold)">--</b></div>
          <div class="sim-box"><span>🛡️ أيام أمان مضافة</span><b id="rDays">--</b></div>
        </div>
        <div class="sim-verdict" id="rVerdict">حرّك أي شريط أعلاه لاختبار أثر القرار على السيولة والأرباح قبل تنفيذه.</div>
        <button type="button" class="btn emerald sm" onclick="ecCommitWhatIfDecision()">📌 اعتماد خطة المحاكاة بختم SHA-256 ومتابعة الأثر</button>
      </section>

      <!-- SHA-256 DECISION ACCOUNTABILITY JOURNAL -->
      <section class="card" id="ecDecisionsCard">
        <div class="card-hd">
          <div class="card-ttl">📜 سجل القرارات المختومة (SHA-256) ورصد النتائج</div>
          <span class="badge b-sky" id="ecDecCountBadge">0 قرارات</span>
        </div>
        <div class="dna-list" id="ecDecisionsList">
          <div class="dna-row" style="color:var(--mut)">اضغط «اعتماد» على أي قرار إنقاذ أو محاكاة لتوثيقه ورصد أثره الفعلي على السيولة.</div>
        </div>
      </section>
    </aside>
  </div>
</div>

<div class="toast" id="ecToast"></div>

<script>
(function(){
  const API = 'api/executive_council_api.php';
  const TTS_API = 'api/tts_male.php';
  let SNAP = null;
  let LAST_SIM = null;
  let CHAT_HIST = [];
  let AUDIO = null;
  let PRIVACY_MUTE = false;
  let LIVE_CALL = false;
  let REC = null;
  let REC_ON = false;
  let SIM_TIMER = null;
  let LAST_VERDICT_SPOKEN = '';

  const fmt = (n) => Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (m) => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
  const fmtRich = (s) => esc(s).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>').replace(/\n/g, '<br>');

  function toast(msg) {
    const el = document.getElementById('ecToast');
    if (!el) return;
    el.textContent = msg;
    el.style.display = 'block';
    clearTimeout(el._t);
    el._t = setTimeout(() => { el.style.display = 'none'; }, 3600);
  }

  function getToken() {
    try { return localStorage.getItem('token') || localStorage.getItem('magaiees_token') || localStorage.getItem('auth_token') || ''; } catch (_) { return ''; }
  }

  async function apiPost(payload) {
    const tok = getToken();
    const hdrs = { 'Content-Type': 'application/json' };
    if (tok) hdrs['X-Auth-Token'] = tok;
    const r = await fetch(API, { method: 'POST', credentials: 'same-origin', headers: hdrs, body: JSON.stringify(Object.assign({ token: tok }, payload)) });
    return await r.json();
  }

  // Theme sync
  (function initTheme(){
    try {
      const m = localStorage.getItem('ec_theme') || localStorage.getItem('mg_mode') || 'dark';
      if (m === 'light') document.documentElement.setAttribute('data-mode', 'light');
    } catch (_) {}
  })();
  window.ecToggleTheme = function(){
    const isLight = document.documentElement.getAttribute('data-mode') === 'light';
    if (isLight) { document.documentElement.removeAttribute('data-mode'); localStorage.setItem('ec_theme', 'dark'); }
    else { document.documentElement.setAttribute('data-mode', 'light'); localStorage.setItem('ec_theme', 'light'); }
  };

  // Tab bindings
  function bindTabs(containerId) {
    const wrap = document.getElementById(containerId);
    if (!wrap) return;
    wrap.querySelectorAll('.tab-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const card = wrap.closest('.card');
        wrap.querySelectorAll('.tab-btn').forEach((b) => b.classList.remove('on'));
        btn.classList.add('on');
        const target = btn.getAttribute('data-pane');
        card.querySelectorAll('.tab-pane').forEach((p) => p.classList.toggle('on', p.id === target));
      });
    });
  }
  bindTabs('ecTimeTabs');
  bindTabs('ecDnaTabs');

  // Privacy Shield
  window.ecTogglePrivacy = function(){
    PRIVACY_MUTE = !PRIVACY_MUTE;
    const b = document.getElementById('ecPrivacyBtn');
    if (b) b.textContent = PRIVACY_MUTE ? '🔇 صامت (خصوصية)' : '🔊 الصوت نشط';
    if (PRIVACY_MUTE) ecStopAudio();
  };

  // Studio-HD Gemini 3.8 Human-Breath Audio Engine
  window.ecStopAudio = function(){
    try { if (AUDIO) { AUDIO.pause(); AUDIO.src = ''; AUDIO = null; } } catch (_) {}
    try { if (window.speechSynthesis) window.speechSynthesis.cancel(); } catch (_) {}
    const sb = document.getElementById('ecStopAudioBtn');
    if (sb) sb.style.display = 'none';
  };

  function speakHuman(text, onDone) {
    if (PRIVACY_MUTE || !text) { if (onDone) onDone(); return; }
    ecStopAudio();
    const clean = String(text).replace(/[*#`]/g, '').replace(/\s+/g, ' ').trim().slice(0, 750);
    if (!clean) { if (onDone) onDone(); return; }
    const dialect = (document.getElementById('ecDialectSel') || {}).value || 'warm_professor';
    const sb = document.getElementById('ecStopAudioBtn');
    if (sb) sb.style.display = 'inline-flex';

    const url = `${TTS_API}?dialect=${encodeURIComponent(dialect)}&text=${encodeURIComponent(clean)}`;
    const audio = new Audio(url);
    AUDIO = audio;
    let done = false;
    const finish = () => {
      if (done) return;
      done = true;
      if (sb) sb.style.display = 'none';
      if (onDone) onDone();
    };
    audio.onended = finish;
    audio.onerror = () => {
      if (window.speechSynthesis) {
        try {
          const u = new SpeechSynthesisUtterance(clean);
          u.lang = dialect === 'egyptian' ? 'ar-EG' : (dialect === 'gulf' ? 'ar-SA' : 'ar-SD');
          u.onend = finish; u.onerror = finish;
          window.speechSynthesis.speak(u);
          return;
        } catch (_) {}
      }
      finish();
    };
    const p = audio.play();
    if (p && p.catch) p.catch(() => audio.onerror());
  }

  window.ecSpeakExecutiveBrief = function(){
    if (!SNAP || !SNAP.spoken_brief) { toast('جاري تحميل بيانات المنشأة أولاً...'); return; }
    speakHuman(SNAP.spoken_brief);
    toast('🎙️ يقرأ البروفيسور خلوة القرار بصوت بشري دافئ...');
  };

  window.ecSpeakWhatIf = function(){
    if (!LAST_VERDICT_SPOKEN) ecRunWhatIf();
    speakHuman(LAST_VERDICT_SPOKEN);
  };

  // Continuous Hands-Free Live Call (Gemini Live 1 Token Check + Seamless Duplex Voice)
  window.ecStartLiveVoiceSession = async function(){
    const btn = document.getElementById('ecLiveTokenBtn');
    if (LIVE_CALL) {
      LIVE_CALL = false;
      ecStopAudio();
      if (REC && REC_ON) { try { REC.stop(); } catch (_) {} }
      if (btn) btn.textContent = '📞 حوار حي متواصل';
      toast('تم إنهاء جلسة الحوار الحي.');
      return;
    }
    LIVE_CALL = true;
    if (btn) btn.textContent = '🔴 إنهاء الحوار الحي';
    toast('⚡ جاري تجهيز قناة Gemini Live 1 + الصوت الاستوديوهي 3.8 HD...');
    try {
      const j = await apiPost({ action: 'mint_live_token' });
      const badge = document.getElementById('ecAudioEngineBadge');
      if (j && j.ok && badge) badge.textContent = '⚡ Gemini Live 1 متصل + 3.8 HD 24kHz';
    } catch (_) {}
    speakHuman('أهلاً بك يا سيدي المدير، الحوار المتواصل مفتوح الآن. تحدث معي بحرية عن أي قرار أو ضغط وسأرد عليك فوراً.', () => {
      if (LIVE_CALL) startMicListen();
    });
  };

  function startMicListen() {
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SR) { toast('متصفحك لا يدعم المايك المباشر — اكتب سؤالك وسيرد البروفيسور صوتياً.'); return; }
    ecStopAudio();
    REC = new SR();
    const d = (document.getElementById('ecDialectSel') || {}).value || 'warm_professor';
    REC.lang = d === 'egyptian' ? 'ar-EG' : (d === 'gulf' ? 'ar-SA' : 'ar-SD');
    REC.interimResults = true;
    REC.continuous = false;
    REC_ON = true;
    const mb = document.getElementById('ecChatMicBtn');
    if (mb) mb.classList.add('rec');
    REC.onresult = (ev) => {
      const txt = Array.from(ev.results).map((x) => x[0].transcript).join(' ').trim();
      const inp = document.getElementById('ecChatInp');
      if (inp) inp.value = txt;
      if (ev.results[ev.results.length - 1].isFinal) {
        REC_ON = false;
        if (mb) mb.classList.remove('rec');
        ecSendChat();
      }
    };
    REC.onerror = () => { REC_ON = false; if (mb) mb.classList.remove('rec'); };
    REC.onend = () => { REC_ON = false; if (mb) mb.classList.remove('rec'); };
    try { REC.start(); } catch (_) { REC_ON = false; if (mb) mb.classList.remove('rec'); }
  }

  window.ecToggleChatMic = function(){
    if (REC_ON && REC) { try { REC.stop(); } catch (_) {} return; }
    startMicListen();
  };

  // Load 5D Live Snapshot + Decisions + Live Self-Audit
  window.ecLoadSnapshot = async function(manual){
    try {
      const j = await apiPost({ action: 'snapshot' });
      if (!j || !j.success || !j.analysis) {
        document.getElementById('ecModeBadge').textContent = '⚠️ ' + ((j && j.error) || 'تعذر تحميل البيانات');
        return;
      }
      SNAP = j.analysis;
      renderSnapshot(SNAP);
      if (Array.isArray(j.decisions)) renderDecisions(j.decisions);
      if (j.audit) renderAudit(j.audit);
      ecRunWhatIf(true);
      if (manual) toast('✅ تم تحديث نبض السوق خماسي الأبعاد والحارس الشخصي بنجاح');
    } catch (e) {
      document.getElementById('ecModeBadge').textContent = '⚠️ تعذر الاتصال بالخادم حالياً';
    }
  };

  window.ecCommitDecision = async function(title, category, targetImpact){
    if (!title) return;
    try {
      const j = await apiPost({ action: 'commit_decision', title: title, category: category || 'playbook', target_impact_sdg: Number(targetImpact || 0) });
      if (j && j.success) {
        if (Array.isArray(j.decisions)) renderDecisions(j.decisions);
        toast('🔒 تم اعتماد القرار وختمه تشفيرياً SHA-256 (' + (j.seal_short || '') + ')');
      } else {
        toast('⚠️ ' + ((j && j.error) || 'تعذر حفظ القرار'));
      }
    } catch (_) { toast('⚠️ تعذر الاتصال بالخادم'); }
  };

  window.ecCommitWhatIfDecision = function(){
    const c = Number(document.getElementById('sCredit').value || 0);
    const d = Number(document.getElementById('sDead').value || 0);
    const e = Number(document.getElementById('sEarly').value || 0);
    const o = Number(document.getElementById('sOpex').value || 0);
    const freed = LAST_SIM ? Number(LAST_SIM.cash_freed_sdg || 0) : 0;
    const title = `خطة «ماذا لو؟»: خفض الآجل ${c}% + تصفية الراكد ${d}% + شراء مبكر ${e}% + ترشيد مصروفات ${o}% (أثر مستهدف: ${fmt(freed)} ج.س)`;
    ecCommitDecision(title, 'what_if', freed);
  };

  window.ecCompleteDecision = async function(id, status){
    try {
      const j = await apiPost({ action: 'complete_decision', id: id, status: status || 'completed' });
      if (j && Array.isArray(j.decisions)) renderDecisions(j.decisions);
      toast(status === 'completed' ? '✅ تم إغلاق القرار كمنفّذ بنجاح!' : 'تم تحديث حالة القرار');
    } catch (_) {}
  };

  window.ecDispatchGuardianShield = async function(){
    try {
      const j = await apiPost({ action: 'dispatch_guardian_shield' });
      toast((j && j.message) || '🛡️ تم التثبيت في طابور الحارس الأمين');
    } catch (_) { toast('⚠️ تعذر الإرسال حالياً'); }
  };

  window.ecRunSelfAuditNow = async function(){
    try {
      const j = await apiPost({ action: 'self_audit' });
      if (j && j.success && j.audit) {
        renderAudit(j.audit);
        toast(`🧪 نتيجة الفحص الذاتي الحي: ${j.audit.passed}/${j.audit.total} (${j.audit.score_pct}%)`);
      }
    } catch (_) { toast('⚠️ تعذر الفحص حالياً'); }
  };

  function renderAudit(au) {
    const b = document.getElementById('ecAuditScoreBadge');
    if (b) {
      b.textContent = `✅ ${au.passed}/${au.total} (${au.score_pct}%)`;
      b.className = 'badge ' + (au.score_pct === 100 ? 'b-ok' : 'b-warn');
    }
    const g = document.getElementById('ecAuditGrid');
    if (!g) return;
    g.innerHTML = (au.checks || []).map((c) => `
      <div class="audit-row" style="border-color:${c.ok ? 'rgba(16,185,129,.45)' : 'rgba(244,63,94,.55)'}">
        <span>${c.ok ? '✅' : '❌'}</span>
        <span>${esc(c.label)}</span>
      </div>`).join('');
  }

  function renderDecisions(list) {
    const cnt = document.getElementById('ecDecCountBadge');
    if (cnt) cnt.textContent = list.length + ' قرارات';
    const box = document.getElementById('ecDecisionsList');
    if (!box) return;
    if (!list.length) {
      box.innerHTML = '<div class="dna-row" style="color:var(--mut)">اضغط «اعتماد» على أي قرار إنقاذ أو محاكاة لتوثيقه بختم SHA-256 ورصد أثره الفعلي على السيولة.</div>';
      return;
    }
    box.innerHTML = list.map((d) => {
      const done = d.status === 'completed';
      const deltaC = Number(d.cash_delta_since || 0);
      const deltaP = Number(d.pressure_improved_by || 0);
      return `<div class="dna-row" style="align-items:flex-start;border-color:${done ? 'rgba(16,185,129,.5)' : 'rgba(56,189,248,.4)'}">
        <div style="flex:1;min-width:190px">
          <div style="font-size:.78rem">${done ? '✅' : '📌'} <b>${esc(d.title)}</b></div>
          <div style="font-size:.69rem;color:var(--mut);margin-top:3px">
            🔒 SHA-256: <code style="font-family:monospace">${esc(d.seal_short)}</code>
            • أثر الكاش: <b style="color:${deltaC >= 0 ? 'var(--ok)' : 'var(--err)'}">${deltaC >= 0 ? '+' : ''}${fmt(deltaC)} ج.س</b>
            • تحسن الضغط: <b style="color:${deltaP >= 0 ? 'var(--ok)' : 'var(--gold)'}">${deltaP >= 0 ? '↓' : '↑'}${Math.abs(deltaP)}</b>
          </div>
        </div>
        ${done ? '<span class="badge b-ok">مُنفَّذ</span>' : `<button type="button" class="btn sm emerald" onclick="ecCompleteDecision(${Number(d.id)},'completed')">✅ تم التنفيذ</button>`}
      </div>`;
    }).join('');
  }

  function renderSnapshot(a) {
    const p = Math.max(0, Math.min(100, Number(a.pressure_index || 0)));
    const arc = document.getElementById('ecGaugeArc');
    const color = a.mode === 'CRISIS_CONTAINMENT' ? '#f43f5e' : (a.mode === 'PRESSURE' ? '#f59e0b' : '#10b981');
    if (arc) {
      arc.setAttribute('stroke', color);
      arc.setAttribute('stroke-dashoffset', String(Math.round(289 - (289 * p / 100))));
    }
    document.getElementById('ecPressureNum').textContent = String(p);
    document.getElementById('ecPressureNum').style.color = color;

    const mb = document.getElementById('ecModeBadge');
    mb.textContent = a.mode_label || '';
    mb.className = 'badge ' + (a.mode === 'CRISIS_CONTAINMENT' ? 'b-err' : (a.mode === 'PRESSURE' ? 'b-warn' : 'b-ok'));

    const pl = document.getElementById('ecPressuresList');
    const prs = Array.isArray(a.pressures) ? a.pressures : [];
    pl.innerHTML = prs.length
      ? prs.map((x) => `<span class="p-chip ${esc(x.severity)}" title="${esc(x.detail)}">${x.severity === 'RED' ? '🚨' : '⚠️'} ${esc(x.label)}</span>`).join('')
      : '<span class="badge b-ok">🛡️ لا توجد ضغوط حرجة اليوم — الأوضاع تحت السيطرة الكاملة</span>';

    const m = a.headline_metrics || {};
    document.getElementById('kLiq').textContent = fmt(m.liquid_cash) + ' ج.س';
    document.getElementById('kRunway').textContent = 'أيام صمود الكاش: ' + (m.cash_runway_days || 0) + ' يوم';
    document.getElementById('kSafeSpend').textContent = fmt(m.safe_spend_limit) + ' ج.س';
    document.getElementById('kSales30').textContent = fmt(m.sales_30d) + ' ج.س';
    document.getElementById('kCredRatio').textContent = 'نسبة البيع الآجل: ' + (m.credit_ratio_30d || 0) + '%';
    document.getElementById('kMargin').textContent = (m.overall_gross_margin_pct || 0) + '%';
    document.getElementById('kCustActive').textContent = 'عملاء نشطون (30ي): ' + (m.active_customers_30d || 0);
    document.getElementById('kDead').textContent = fmt(m.dead_stock_value) + ' ج.س';
    document.getElementById('kDeadRatio').textContent = 'من قيمة المخزون: ' + (m.dead_stock_ratio || 0) + '%';
    document.getElementById('kPdc').textContent = fmt(m.pdc_out_7d) + ' / ' + fmt(m.pdc_in_7d);
    document.getElementById('kRecPay').textContent = 'ذمم: ' + fmt(m.receivables_total) + ' | موردين: ' + fmt(m.payables_total);

    // Top-3 Calm Rescue Cards
    const t3 = document.getElementById('ecTop3Grid');
    t3.innerHTML = (a.top3_rescue_actions || []).map((r) => `
      <div class="rescue-card">
        <div>
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:5px">
            <span class="badge b-sky">خطوة #${Number(r.rank)}</span>
            <span>${esc(r.icon)}</span>
          </div>
          <div style="font-size:.83rem;font-weight:900;margin-bottom:4px">${esc(r.title)}</div>
          <div style="font-size:.77rem;font-weight:700;opacity:.92">${esc(r.action)}</div>
        </div>
        <button type="button" class="btn sm emerald" data-commit-title="${esc(r.title + ': ' + r.action)}" onclick="ecCommitDecision(this.getAttribute('data-commit-title'),'crisis_rescue',0)">📌 اعتماد القرار #${Number(r.rank)}</button>
      </div>`).join('');

    // 6-Professor Council
    const cg = document.getElementById('ecCouncilGrid');
    cg.innerHTML = (a.council || []).map((c) => `
      <div class="prof-card" data-role="${esc(c.role)}">
        <div class="prof-hd"><span>${esc(c.icon)}</span><span>${esc(c.title)}</span></div>
        <div class="prof-txt">${esc(c.verdict)}</div>
      </div>`).join('');

    // 24h Playbook with 1-tap SHA-256 Commit
    const pb = a.playbook || {};
    const pbItems = [
      { k: 'reduce_here', clr: 'rgba(245,158,11,.5)', tc: 'var(--gold)', tag: '✂️ قلّل هنا' },
      { k: 'increase_here', clr: 'rgba(16,185,129,.5)', tc: 'var(--ok)', tag: '🚀 زِد هنا' },
      { k: 'stop_or_liquidate', clr: 'rgba(244,63,94,.5)', tc: 'var(--err)', tag: '🛑 أوقف / سيّل هنا' },
      { k: 'execute_now_24h', clr: 'rgba(56,189,248,.5)', tc: 'var(--sky)', tag: '⚡ نفّذ خلال 24 ساعة' }
    ];
    document.getElementById('ecPlaybookGrid').innerHTML = pbItems.map((it) => `
      <div class="play-item" style="border-color:${it.clr};justify-content:space-between">
        <div style="display:grid;gap:4px">
          <div class="play-tag" style="color:${it.tc}">${it.tag}</div>
          <div class="play-body">${esc(pb[it.k])}</div>
        </div>
        <div style="margin-top:6px"><button type="button" class="btn sm" data-commit-title="${esc(it.tag + ' — ' + (pb[it.k] || ''))}" onclick="ecCommitDecision(this.getAttribute('data-commit-title'),'playbook',0)">📌 اعتماد بختم SHA-256</button></div>
      </div>`).join('');

    // Confessions
    document.getElementById('ecConfessionsList').innerHTML = (a.confessions || []).map((c) => `<div class="conf-item">${fmtRich(c)}</div>`).join('');

    // 5D Temporal Pulse
    const t = a.temporal_5d || {};
    document.getElementById('ecHourSummary').innerHTML = `أعلى ساعة بيع يومياً: <b style="color:var(--ok)">${t.peak_hour}:00</b> • أهدأ ساعة تشغيل: <b>${t.quiet_hour}:00</b>`;
    const hrs = t.hourly_sales || [];
    const maxH = Math.max(1, ...hrs);
    document.getElementById('ecHourBars').innerHTML = hrs.map((v, i) => {
      const pct = Math.max(4, Math.round((v / maxH) * 100));
      return `<div class="bar-col" title="الساعة ${i}:00 — ${fmt(v)} ج.س"><div class="bar-fill ${i === t.peak_hour ? 'peak' : ''}" style="height:${pct}%"></div><div class="bar-lbl">${i}</div></div>`;
    }).join('');

    document.getElementById('ecWeekSummary').innerHTML = `ذروة البيع الأسبوعية: <b style="color:var(--ok)">${esc(t.peak_weekday)}</b> • أهدأ يوم: <b>${esc(t.slow_weekday)}</b> • أشد يوم ضغطاً على السيولة: <b style="color:var(--err)">${esc(t.cash_crunch_weekday)}</b>`;
    document.getElementById('ecWeekBody').innerHTML = (t.weekly_breakdown || []).map((w) => {
      const isCrunch = w.day === t.cash_crunch_weekday;
      return `<tr><td><b>${esc(w.day)}</b>${isCrunch ? ' <span class="badge b-err">ضغط كاش</span>' : ''}</td><td style="font-family:monospace">${fmt(w.sales)}</td><td style="font-family:monospace">${fmt(w.purchases)}</td><td style="font-family:monospace;color:${w.cash_net >= 0 ? 'var(--ok)' : 'var(--err)'}">${w.cash_net >= 0 ? '+' : ''}${fmt(w.cash_net)}</td></tr>`;
    }).join('');

    document.getElementById('ecMonthPhases').innerHTML = (t.month_phases || []).map((mp) => `
      <div class="kpi"><div class="kpi-l">${esc(mp.phase)}</div><div class="kpi-v">${fmt(mp.sales)} ج.س</div><div class="kpi-s">صافي نقدي: <b style="color:${mp.cash_net >= 0 ? 'var(--ok)' : 'var(--err)'}">${mp.cash_net >= 0 ? '+' : ''}${fmt(mp.cash_net)}</b></div></div>
    `).join('');

    document.getElementById('ecYearSummary').innerHTML = `أقوى شهر سنوياً: <b style="color:var(--ok)">${esc(t.peak_month)}</b> • أهدأ شهر: <b style="color:var(--gold)">${esc(t.slow_month)}</b>`;
    const mos = t.annual_months || [];
    const maxM = Math.max(1, ...mos.map((x) => x.sales));
    document.getElementById('ecYearBars').innerHTML = mos.map((x) => {
      const pct = Math.max(4, Math.round((x.sales / maxM) * 100));
      return `<div class="bar-col" title="${esc(x.month)} — مبيعات ${fmt(x.sales)} | مشتريات ${fmt(x.purchases)}"><div class="bar-fill ${x.month === t.peak_month ? 'peak' : ''}" style="height:${pct}%"></div><div class="bar-lbl">${esc(x.month.slice(0, 4))}</div></div>`;
    }).join('');

    const seasons = a.commodity_seasonality || [];
    document.getElementById('ecSeasonBody').innerHTML = seasons.length
      ? seasons.map((s) => `<tr>
          <td><b>${esc(s.name)}</b></td>
          <td style="font-family:monospace">${fmt(s.annual_qty)}</td>
          <td>${(s.boom_months || []).length ? esc(s.boom_months.join('، ')) : 'مستقر'}</td>
          <td>${(s.slow_months || []).length ? esc(s.slow_months.join('، ')) : '—'}</td>
          <td>${s.upcoming_boom ? `<span class="badge b-ok">🔥 ذروة في ${esc(s.next_month_label)} (+${s.next_month_surge_pct}%)</span>` : '<span class="badge b-sky">مستقر</span>'}</td>
        </tr>`).join('')
      : '<tr><td colspan="5" style="text-align:center;color:var(--mut)">تتراكم مواسم الأصناف تلقائياً مع فواتير المبيعات عبر الأشهر.</td></tr>';

    // DNA: Profit Margins (High vs Low / Below-Cost Bleeders)
    const stars = a.high_margin_stars || [];
    const bleeders = a.low_margin_bleeders || [];
    let mHtml = '<div style="font-size:.78rem;color:var(--err)">🚨 أصناف ذات هامش ربح منخفض (&lt;8%) أو بيع بخسارة:</div>';
    mHtml += bleeders.length
      ? bleeders.map((x) => `<div class="dna-row" style="border-color:rgba(244,63,94,.5)"><div>📉 <b>${esc(x.name)}</b><div style="font-size:.71rem;color:var(--mut)">متوسط البيع: ${fmt(x.avg_price)} | التكلفة: ${fmt(x.unit_cost)} | صافي الربح: ${fmt(x.gross_profit)} ج.س</div></div><span class="badge b-err">هامش ${x.margin_pct}%</span></div>`).join('')
      : '<div class="dna-row">✅ ممتاز — لا توجد أصناف تُباع بخسارة أو هامش نزيف حالياً!</div>';
    mHtml += '<div style="font-size:.78rem;color:var(--ok);margin-top:6px">🏆 أبطال الأرباح العالية (هامش ≥20%):</div>';
    mHtml += stars.length
      ? stars.map((x) => `<div class="dna-row" style="border-color:rgba(16,185,129,.45)"><div>💰 <b>${esc(x.name)}</b><div style="font-size:.71rem;color:var(--mut)">مبيعات: ${fmt(x.revenue)} | إجمالي الربح: ${fmt(x.gross_profit)} ج.س</div></div><span class="badge b-ok">هامش +${x.margin_pct}%</span></div>`).join('')
      : '<div class="dna-row">تظهر أبطال الأرباح تلقائياً عند تسجيل تكلفة الأصناف والمبيعات.</div>';
    document.getElementById('d-margins').innerHTML = mHtml;

    const rockets = a.fast_rockets || [];
    document.getElementById('d-rockets').innerHTML = rockets.length
      ? rockets.map((x) => `<div class="dna-row"><div>🚀 <b>${esc(x.name)}</b><div style="font-size:.71rem;color:var(--mut)">مبيعات سنوية: ${fmt(x.revenue)} ج.س (${fmt(x.annual_qty)} وحدة)</div></div><span class="badge b-ok">متوفر: ${fmt(x.qty_on_hand)} • يكفي ${x.days_cover} يوم</span></div>`).join('')
      : '<div class="dna-row">لا توجد بيانات أصناف سريعة بعد.</div>';

    const deads = a.dead_stock_items || [];
    document.getElementById('d-dead').innerHTML = deads.length
      ? deads.map((x) => `<div class="dna-row"><div>🧊 <b>${esc(x.name)}</b><div style="font-size:.71rem;color:var(--mut)">راكد منذ ${x.days_idle} يوماً • الكمية: ${fmt(x.qty)}</div></div><span class="badge b-warn">مجمد: ${fmt(x.frozen_value)} ج.س</span></div>`).join('')
      : '<div class="dna-row">✅ ممتاز — لا توجد بضائع راكدة مجمدة حالياً!</div>';

    const scarces = a.scarcity_items || [];
    document.getElementById('d-scarce').innerHTML = scarces.length
      ? scarces.map((x) => `<div class="dna-row"><div>⚠️ <b>${esc(x.name)}</b><div style="font-size:.71rem;color:var(--mut)">الرصيد المتبقي: ${fmt(x.qty)} • يكفي ${x.days_cover} يوم</div></div><span class="badge b-err">${esc(x.status)}</span></div>`).join('')
      : '<div class="dna-row">✅ ممتاز — جميع الأصناف فوق حد الأمان حالياً.</div>';

    const churns = a.silent_churn_customers || [];
    const sups = a.top_suppliers || [];
    let pplHtml = `<div style="font-size:.78rem;color:var(--gold)">🚨 عملاء نشطون انقطعوا فجأة (+21 يوم) — تركز العميل الأول: <b>${m.top_customer_share_pct || 0}%</b>:</div>`;
    pplHtml += churns.length
      ? churns.map((c) => {
          const cleanPh = String(c.phone || '').replace(/[^\d]/g, '');
          const waMsg = encodeURIComponent(`السلام عليكم أستاذ ${c.name}، نطمئن عليك ومشتاقون للتعامل معكم، لدينا عروض مميزة لك هذا الأسبوع.`);
          const waBtn = cleanPh ? `<a class="btn sm emerald" target="_blank" href="https://wa.me/${cleanPh}?text=${waMsg}">📲 واتساب استعادة</a>` : '';
          return `<div class="dna-row"><div>👤 <b>${esc(c.name)}</b><div style="font-size:.71rem;color:var(--mut)">غائب ${c.days_absent} يوم • مبيعاته السابقة: ${fmt(c.historical_sales)} ج.س • يومه المعتاد: ${esc(c.usual_day || '—')}</div></div><div style="display:flex;gap:6px;align-items:center"><span class="badge b-err">رصيد ${fmt(c.balance)}</span>${waBtn}</div></div>`;
        }).join('')
      : '<div class="dna-row">✅ لا يوجد عملاء كبار منقطعون حالياً.</div>';

    pplHtml += `<div style="font-size:.78rem;color:var(--sky);margin-top:6px">🏭 الموردون الكبار (تركز المورد الأول: <b>${a.top_supplier_share_pct || 0}%</b>):</div>`;
    pplHtml += sups.length
      ? sups.map((s) => `<div class="dna-row"><div>🏭 <b>${esc(s.name)}</b><div style="font-size:.71rem;color:var(--mut)">مشتريات سنوية: ${fmt(s.annual_purchases)} ج.س</div></div><span class="badge ${(a.top_supplier_share_pct || 0) >= 50 ? 'b-err' : 'b-sky'}">مستحقات: ${fmt(s.balance)} ج.س</span></div>`).join('')
      : '<div class="dna-row">لا توجد بيانات موردين بعد.</div>';
    document.getElementById('d-people').innerHTML = pplHtml;
  }

  // Interactive What-If Simulator (0ms live math + server confirmation)
  window.ecRunWhatIf = function(skipServer){
    const c = Number(document.getElementById('sCredit').value || 0);
    const d = Number(document.getElementById('sDead').value || 0);
    const e = Number(document.getElementById('sEarly').value || 0);
    const o = Number(document.getElementById('sOpex').value || 0);
    document.getElementById('vCredit').textContent = c + '%';
    document.getElementById('vDead').textContent = d + '%';
    document.getElementById('vEarly').textContent = e + '%';
    document.getElementById('vOpex').textContent = o + '%';
    if (!SNAP || !SNAP.headline_metrics) return;

    const m = SNAP.headline_metrics;
    const cashCred = (m.sales_30d * (m.credit_ratio_30d / 100)) * (c / 100);
    const cashDead = m.dead_stock_value * (d / 100) * 0.92;
    const cashOpex = Math.max(1, m.expenses_30d) * (o / 100);
    const profEarly = Math.max(m.payables_total * 0.25, m.sales_30d * 0.45) * (e / 100);
    const freed = Math.round(cashCred + cashDead + cashOpex);
    const proj = Math.round(m.liquid_cash + freed);
    const days = Math.round((freed / Math.max(1000, m.expenses_30d / 30)) * 10) / 10;
    const profit = Math.round(cashOpex + profEarly - (m.dead_stock_value * (d / 100) * 0.08));
    paintSim({ cash_freed_sdg: freed, projected_liquid_cash: proj, profit_boost_sdg: profit, safety_days_gained: days, verdict: `🎯 تطبيق هذه القرارات الأربعة يحرر لك فوراً ${fmt(freed)} ج.س كاش إضافي (+${days} يوم أمان تشغيلي) ويعزز أرباحك بـ ${profit >= 0 ? '+' : ''}${fmt(profit)} ج.س!` });

    if (skipServer) return;
    clearTimeout(SIM_TIMER);
    SIM_TIMER = setTimeout(async () => {
      try {
        const j = await apiPost({ action: 'what_if', levers: { credit_cut_pct: c, dead_stock_liquidate_pct: d, early_buy_discount_pct: e, expense_trim_pct: o } });
        if (j && j.success && j.simulation) paintSim(j.simulation);
      } catch (_) {}
    }, 350);
  };

  function paintSim(s) {
    LAST_SIM = s;
    document.getElementById('rFreed').textContent = '+' + fmt(s.cash_freed_sdg) + ' ج.س';
    document.getElementById('rProj').textContent = fmt(s.projected_liquid_cash) + ' ج.س';
    document.getElementById('rProfit').textContent = (s.profit_boost_sdg >= 0 ? '+' : '') + fmt(s.profit_boost_sdg) + ' ج.س';
    document.getElementById('rDays').textContent = '+' + s.safety_days_gained + ' يوم';
    document.getElementById('rVerdict').textContent = s.verdict || '';
    LAST_VERDICT_SPOKEN = s.verdict || '';
  }

  // Strategic Dialogue (Gemini 4 Neon xhigh + Carbon high)
  window.ecQuickAsk = function(txt){
    const inp = document.getElementById('ecChatInp');
    if (inp) inp.value = txt;
    ecSendChat();
  };

  window.ecSendChat = async function(){
    const inp = document.getElementById('ecChatInp');
    const txt = String((inp && inp.value) || '').trim();
    if (!txt) return;
    inp.value = '';

    const thread = document.getElementById('ecChatThread');
    const uDiv = document.createElement('div');
    uDiv.className = 'msg user';
    uDiv.textContent = txt;
    thread.appendChild(uDiv);

    const think = document.createElement('div');
    think.className = 'msg ai';
    think.innerHTML = '<div style="color:var(--sky)">💎 يفكر مجلس البروفيسور بعمق (Gemini 4 Neon xhigh)...</div>';
    thread.appendChild(think);
    thread.scrollTop = thread.scrollHeight;

    CHAT_HIST.push({ role: 'user', text: txt });
    if (CHAT_HIST.length > 12) CHAT_HIST = CHAT_HIST.slice(-12);

    try {
      const j = await apiPost({ action: 'discuss', message: txt, history: CHAT_HIST.slice(-6) });
      think.remove();
      const rep = (j && j.success && j.reply) ? j.reply : { display_reply: '⚠️ ' + ((j && j.error) || 'تعذر الرد حالياً'), spoken_reply: '', action_steps: [] };

      if (rep.frontier_model) {
        const b = document.getElementById('ecChatModelBadge');
        if (b) b.textContent = '💎 ' + rep.frontier_model;
      }

      const aiDiv = document.createElement('div');
      aiDiv.className = 'msg ai';
      const stepsHtml = (rep.action_steps && rep.action_steps.length)
        ? '<div class="msg-steps">' + rep.action_steps.map((st) => `<div>• ${esc(st)}</div>`).join('') + '</div>'
        : '';
      aiDiv.innerHTML = `<div>${fmtRich(rep.display_reply)}</div>${stepsHtml}
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap;margin-top:3px">
          <span style="font-size:.66rem;color:var(--mut)">${esc(rep.frontier_model || 'المحرك الاستراتيجي السيادي')}</span>
          <div style="display:flex;gap:5px">
            <button type="button" class="btn sm ec-commit-chat-btn">📌 اعتماد</button>
            <button type="button" class="btn sm ec-speak-chat-btn">🔊 استمع (3.8 HD)</button>
          </div>
        </div>`;
      const spokenText = rep.spoken_reply || rep.display_reply || '';
      aiDiv.querySelector('.ec-speak-chat-btn').onclick = () => speakHuman(spokenText);
      aiDiv.querySelector('.ec-commit-chat-btn').onclick = () => ecCommitDecision((rep.action_steps && rep.action_steps[0]) || txt, 'council_chat', 0);
      thread.appendChild(aiDiv);
      thread.scrollTop = thread.scrollHeight;

      CHAT_HIST.push({ role: 'assistant', text: rep.display_reply || '' });
      speakHuman(spokenText, () => {
        if (LIVE_CALL) setTimeout(() => { if (LIVE_CALL) startMicListen(); }, 450);
      });
    } catch (_) {
      think.remove();
      toast('تعذر الاتصال بالمجلس حالياً — تأكد من الشبكة.');
    }
  };

  ecLoadSnapshot(false);
})();
</script>
<script>
// Load Mobile Top-Chrome + Pull-to-Refresh + Sovereign Voice FAB automatically on Mobile/Tablet viewports
if (window.innerWidth <= 980 || /Mobi|Android|iPhone|iPad/i.test(navigator.userAgent || '')) {
  const s = document.createElement('script');
  s.src = 'js/mobile-top-chrome-2027.js?v=2027_12_27_gl19';
  s.defer = true;
  document.body.appendChild(s);
}
</script>
</body>
</html>
