<?php
if (!headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() <= 1 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}
$page_title = 'سجل الأصناف';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="has-sidebar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>سجل الأصناف | Al-Sajana ERP</title>
<script>
(function initIrrThemeEarly() {
    try {
        var raw = localStorage.getItem('magaies_active_theme') || 'midnight_obsidian';
        var ckM = document.cookie.match(/(?:^|; )magaies_light_tone=([^;]*)/);
        var savedTone = (ckM ? decodeURIComponent(ckM[1]) : '') || localStorage.getItem('magaies_light_tone') || 'dark_midnight';
        var lightThemes = { warm_cream: 1, ultra_white: 1, exec_gray: 1, light: 1 };
        var darkTones = { dark_midnight: 1, pure_oled: 1, mocha_brown: 1, slate_twilight: 1 };
        var isLight = !!lightThemes[raw] || (!darkTones[savedTone] && savedTone !== '');
        if (raw === 'midnight_obsidian' && darkTones[savedTone]) isLight = false;
        var root = document.documentElement;
        root.setAttribute('data-theme', isLight ? 'light' : 'midnight_obsidian');
        root.setAttribute('data-light-tone', isLight ? (darkTones[savedTone] ? 'ivory_default' : savedTone) : 'dark_midnight');
        root.classList.toggle('light-theme', isLight);
        root.classList.toggle('dark-theme', !isLight);
    } catch (e) {}
})();
</script>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<link rel="stylesheet" href="css/design-system.css?v=<?php echo file_exists('css/design-system.css') ? filemtime('css/design-system.css') : 1; ?>">
<link rel="stylesheet" href="css/theme.css?v=<?php echo file_exists('css/theme.css') ? filemtime('css/theme.css') : 1; ?>">
<link rel="stylesheet" href="css/components.css?v=<?php echo file_exists('css/components.css') ? filemtime('css/components.css') : 1; ?>">
<style>
:root{
  --gl-bg:#030712;--gl-hdr:linear-gradient(135deg,rgba(56,189,248,.16),rgba(15,23,42,.95));
  --gl-card:#0f172a;--gl-card2:#16223b;--gl-inp:#090f1f;--gl-brd:rgba(56,189,248,.34);
  --gl-ink:#ffffff;--gl-mut:#cbd5e1;--gl-lbl:#fb923c;--gl-gold:#ffd700;
}
:root.light-theme,body.light-theme{
  --gl-bg:var(--lt-bg,#f4f1ea);--gl-hdr:linear-gradient(135deg,#ffffff,#f8fafc);
  --gl-card:var(--lt-card-1,#ffffff);--gl-card2:var(--lt-card-2,#f1f5f9);--gl-inp:#ffffff;--gl-brd:var(--lt-border,#94a3b8);
  --gl-ink:#000000;--gl-mut:#1e293b;--gl-lbl:#c2410c;--gl-gold:#b45309;
}
#auto-scroll-header-pill,.auto-scroll-return-pill{display:none !important}
.irr-wrap{padding:12px 18px 42px;font-family:'Cairo','Tajawal',sans-serif;color:var(--gl-ink);min-height:100vh}
/* General Ledger Header Launcher Card */
.irr-hdr-card{background:var(--gl-hdr);border:2px solid var(--gl-brd);border-radius:15px;padding:14px 18px;margin-bottom:12px;box-shadow:0 10px 30px rgba(0,0,0,.35)}
:root.light-theme .irr-hdr-card{box-shadow:0 6px 20px rgba(15,23,42,.08);border-color:#94a3b8}
.irr-top-bar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding-bottom:10px;margin-bottom:12px;border-bottom:1.5px solid rgba(148,163,184,.25)}
.irr-title{margin:0;font-size:1.38rem;font-weight:900;color:var(--gl-ink);display:flex;align-items:center;gap:9px;letter-spacing:.2px}
.irr-title .badge-gl{font-size:.82rem;padding:3px 10px;border-radius:999px;background:rgba(250,204,21,.16);border:1.5px solid #eab308;color:var(--gl-gold);font-weight:900}
.irr-actions{display:flex;gap:7px;flex-wrap:wrap;align-items:center}
.irr-btn{height:41px;padding:0 14px;border-radius:10px;border:2px solid var(--gl-brd);background:var(--gl-card2);color:var(--gl-ink);font-family:'Cairo','Tajawal',sans-serif;font-weight:900;font-size:.92rem;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;transition:.16s;white-space:nowrap}
.irr-btn:hover{transform:translateY(-2px);border-color:#ffd700}
.irr-btn.col{background:linear-gradient(135deg,#1e3a8a,#0f172a);border-color:#38bdf8;color:#fff}
.irr-btn.cur{background:linear-gradient(135deg,#059669,#047857);border-color:#34d399;color:#fff}
.irr-btn.prt{background:linear-gradient(135deg,#0284c7,#0369a1);border-color:#7dd3fc;color:#fff}
.irr-btn.xls{background:linear-gradient(135deg,#0d9488,#0f766e);border-color:#5eead4;color:#fff}
.irr-btn.wa{background:linear-gradient(135deg,#16a34a,#15803d);border-color:#86efac;color:#fff}
.irr-btn.ai{background:linear-gradient(135deg,#7c3aed,#5b21b6);border-color:#c4b5fd;color:#fff}
.irr-btn.all-btn{background:linear-gradient(135deg,#d97706,#b45309);border-color:#fde047;color:#fff;width:100%}
/* Filters Grid — Strong & Bold Typography */
.irr-filters{display:grid;grid-template-columns:1.35fr 1fr 1.45fr 1fr .95fr .95fr .85fr .85fr .75fr;gap:9px;align-items:end}
@media(max-width:1380px){.irr-filters{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:760px){.irr-filters{grid-template-columns:repeat(2,minmax(0,1fr))}}
.irr-fgrp{display:flex;flex-direction:column;gap:5px;min-width:0}
.irr-fgrp label{font-size:.92rem;font-weight:900;color:var(--gl-lbl);display:flex;align-items:center;gap:4px;white-space:nowrap}
.irr-inp{height:44px;width:100%;padding:5px 11px;border-radius:9px;border:2px solid rgba(148,163,184,.42);background:var(--gl-inp);color:var(--gl-ink);font-family:'Cairo','Tajawal',sans-serif;font-size:1.02rem;font-weight:900;box-sizing:border-box;outline:none;transition:.15s}
.irr-inp:focus{border-color:#fb923c;box-shadow:0 0 0 3px rgba(251,146,60,.25)}
#irr-item,#irr-search{color:var(--gl-gold);border-color:rgba(250,204,21,.55);font-size:1.05rem}
:root.light-theme .irr-inp{border-color:#64748b;color:#000000;background:#ffffff}
:root.light-theme #irr-item,:root.light-theme #irr-search{color:#9a3412;border-color:#d97706}
/* General Ledger Preset Ribbon */
.irr-presets{margin-top:11px;padding:7px 10px;border-radius:11px;background:rgba(9,15,31,.65);border:1.5px solid rgba(56,189,248,.28);display:flex;gap:7px;align-items:center;flex-wrap:wrap}
:root.light-theme .irr-presets{background:#f1f5f9;border-color:#94a3b8}
.irr-plbl{font-size:.88rem;font-weight:900;color:var(--gl-gold);margin-left:6px;white-space:nowrap}
.irr-pbtn{height:35px;padding:0 14px;border-radius:9px;border:2px solid rgba(148,163,184,.4);background:rgba(255,255,255,.07);color:#f8fafc;font-family:inherit;font-size:.88rem;font-weight:900;cursor:pointer;transition:.15s}
:root.light-theme .irr-pbtn{background:#ffffff;color:#000000;border-color:#64748b}
.irr-pbtn.active{background:linear-gradient(135deg,#eab308,#ca8a04) !important;color:#000000 !important;border-color:#fef08a !important;box-shadow:0 3px 12px rgba(234,179,8,.45)}
/* 7 General-Ledger 3D Glass Capsules */
.irr-kpis{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:10px;margin-bottom:13px}
@media(max-width:1280px){.irr-kpis{grid-template-columns:repeat(auto-fit,minmax(175px,1fr))}}
.irr-cap{position:relative;overflow:hidden;border-radius:15px;padding:11px 13px;border:2.6px solid var(--cb,#38bdf8);background:var(--cbg,linear-gradient(135deg,#0f172a,#1e293b));color:#ffffff;cursor:pointer;transition:transform .2s,box-shadow .2s;box-shadow:0 8px 22px rgba(0,0,0,.32)}
.irr-cap:hover{transform:translateY(-4px);border-color:#fde047 !important}
.irr-cap.active-mode{outline:3px solid #fde047;transform:translateY(-3px)}
.irr-cap .cl{font-size:.86rem;font-weight:900;opacity:.96;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.irr-cap .cv{font-size:1.42rem;font-weight:900;font-family:'Outfit','Cairo',sans-serif;display:block;margin-top:4px;letter-spacing:.3px;font-variant-numeric:tabular-nums;text-shadow:0 2px 6px rgba(0,0,0,.35)}
.irr-cap .cs{font-size:.80rem;font-weight:800;opacity:.92;display:block;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cap-cost{--cb:#38bdf8;--cbg:linear-gradient(135deg,#0c4a6e,#0f172a)}
.cap-mkt{--cb:#a78bfa;--cbg:linear-gradient(135deg,#4c1d95,#1e1b4b)}
.cap-act{--cb:#34d399;--cbg:linear-gradient(135deg,#065f46,#064e3b)}
.cap-pend{--cb:#fbbf24;--cbg:linear-gradient(135deg,#92400e,#451a03)}
.cap-res{--cb:#fb7185;--cbg:linear-gradient(135deg,#9f1239,#4c0519)}
.cap-avail{--cb:#22d3ee;--cbg:linear-gradient(135deg,#155e75,#083344)}
.cap-net{--cb:#facc15;--cbg:linear-gradient(135deg,#1e3a8a,#0f172a)}
/* Smart Guide Banner */
.irr-guide{background:var(--gl-card);border:2px solid #38bdf8;border-radius:12px;padding:9px 15px;margin-bottom:11px;font-size:.96rem;font-weight:900;line-height:1.65;color:var(--gl-ink);display:flex;align-items:center;justify-content:space-between;gap:10px}
/* Main Ledger Sheet & Ultra-Clear Bold Table */
.irr-sheet{border-radius:15px;padding:16px 18px;border:2.5px solid var(--gl-brd);box-shadow:0 14px 38px rgba(0,0,0,.35);margin-bottom:18px}
.irr-sheet-hdr{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding-bottom:12px;margin-bottom:12px;border-bottom:2.5px solid #eab308}
.irr-sheet-title{text-align:center;padding:6px 20px;border:2.2px solid #eab308;border-radius:10px;background:rgba(234,179,8,.1)}
.irr-sheet-title h2{margin:0;font-size:1.24rem;font-weight:900}
.irr-sheet-meta{font-size:.95rem;font-weight:900}
.irr-tbox{overflow-x:auto;border-radius:11px}
table.irr-tbl{width:100%;border-collapse:collapse;font-family:'Cairo','Tajawal',sans-serif}
table.irr-tbl th{padding:12px 10px;text-align:center;font-size:1.02rem;font-weight:900;white-space:nowrap;border:1.8px solid #1e293b}
table.irr-tbl td{padding:10px 10px;text-align:center;font-size:1.00rem;font-weight:900;white-space:nowrap;border:1.6px solid rgba(148,163,184,.32)}
table.irr-tbl td.t{text-align:right;white-space:normal;min-width:170px}
table.irr-tbl td.num{font-family:'Outfit','Cairo',sans-serif;font-size:1.15rem;font-weight:900;font-variant-numeric:tabular-nums;letter-spacing:.25px}
table.irr-tbl tfoot td{padding:12px 10px;font-size:1.12rem;font-weight:900;border-top:3px solid #eab308 !important}
.doc-lnk{display:inline-block;padding:2px 9px;border-radius:7px;font-family:'Outfit','Cairo',sans-serif;font-size:1.06rem;font-weight:900;text-decoration:none;border:1.6px solid currentColor;cursor:pointer}
.mv-pill{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.88rem;font-weight:900}
.mv-in{background:rgba(16,185,129,.18);color:#34d399;border:1.5px solid #10b981}
.mv-out{background:rgba(244,63,94,.18);color:#fb7185;border:1.5px solid #f43f5e}
.mv-res{background:rgba(245,158,11,.2);color:#fbbf24;border:1.5px solid #f59e0b}
.mv-pend{background:rgba(56,189,248,.18);color:#38bdf8;border:1.5px solid #0284c7}
/* Preset 1: General Ledger Royal Dark (دفتر الأستاذ العام الملكي — الافتراضي) */
.irr-sheet.preset-gl{background:#0b1222;color:#ffffff;border-color:rgba(56,189,248,.4)}
.irr-sheet.preset-gl .irr-sheet-title h2{color:#ffd700}
.irr-sheet.preset-gl .irr-sheet-meta{color:#e2e8f0}
.irr-sheet.preset-gl table.irr-tbl th{background:#152342;color:#ffd700;border-color:#263b66;border-bottom:3px solid #eab308}
.irr-sheet.preset-gl table.irr-tbl tbody tr:nth-child(odd) td{background:#0b1324;color:#ffffff}
.irr-sheet.preset-gl table.irr-tbl tbody tr:nth-child(even) td{background:#121f3a;color:#ffffff}
.irr-sheet.preset-gl table.irr-tbl tfoot td{background:#152342;color:#ffffff}
.irr-sheet.preset-gl .c-in{color:#34d399 !important}
.irr-sheet.preset-gl .c-out{color:#fb7185 !important}
.irr-sheet.preset-gl .c-bal{color:#38bdf8 !important}
.irr-sheet.preset-gl .c-gold{color:#ffd700 !important}
.irr-sheet.preset-gl table.irr-tbl tbody tr:hover td{background:rgba(56,189,248,.22) !important}
/* Paper Presets (Navy / Gold / Emerald / Pure B&W) */
.irr-sheet.preset-navy,.irr-sheet.preset-gold,.irr-sheet.preset-emerald,.irr-sheet.preset-bw{background:#ffffff;color:#000000;border-color:#475569}
.irr-sheet:not(.preset-gl) .irr-sheet-hdr{border-bottom-color:#0f172a}
.irr-sheet:not(.preset-gl) .irr-sheet-title{border-color:#0f172a;background:#f8fafc}
.irr-sheet:not(.preset-gl) .irr-sheet-title h2,.irr-sheet:not(.preset-gl) .irr-sheet-meta{color:#000000}
.irr-sheet:not(.preset-gl) table.irr-tbl td{color:#000000;border-color:#94a3b8}
.irr-sheet:not(.preset-gl) .mv-in{background:#dcfce7;color:#065f46;border-color:#059669}
.irr-sheet:not(.preset-gl) .mv-out{background:#ffe4e6;color:#9f1239;border-color:#e11d48}
.irr-sheet:not(.preset-gl) .mv-res{background:#fef3c7;color:#92400e;border-color:#d97706}
.irr-sheet:not(.preset-gl) .mv-pend{background:#e0f2fe;color:#075985;border-color:#0284c7}
.irr-sheet:not(.preset-gl):not(.preset-bw) .c-in{color:#047857 !important}
.irr-sheet:not(.preset-gl):not(.preset-bw) .c-out{color:#be123c !important}
.irr-sheet:not(.preset-gl):not(.preset-bw) .c-bal{color:#0369a1 !important}
.irr-sheet:not(.preset-gl):not(.preset-bw) .c-gold{color:#9a3412 !important}
.irr-sheet.preset-navy table.irr-tbl th{background:#1e3a8a;color:#ffffff;border-color:#172554}
.irr-sheet.preset-navy table.irr-tbl tbody tr:nth-child(even) td{background:#f1f5f9}
.irr-sheet.preset-navy table.irr-tbl tfoot td{background:#e2e8f0;color:#000000}
.irr-sheet.preset-gold table.irr-tbl th{background:#b45309;color:#ffffff;border-color:#78350f}
.irr-sheet.preset-gold table.irr-tbl tbody tr:nth-child(even) td{background:#fffbeb}
.irr-sheet.preset-gold table.irr-tbl tfoot td{background:#fef3c7;color:#000000}
.irr-sheet.preset-emerald table.irr-tbl th{background:#065f46;color:#ffffff;border-color:#022c22}
.irr-sheet.preset-emerald table.irr-tbl tbody tr:nth-child(even) td{background:#ecfdf5}
.irr-sheet.preset-emerald table.irr-tbl tfoot td{background:#d1fae5;color:#000000}
.irr-sheet.preset-bw{border:3px solid #000 !important}
.irr-sheet.preset-bw table.irr-tbl th,.irr-sheet.preset-bw table.irr-tbl td{background:#ffffff !important;color:#000000 !important;border:2.2px solid #000000 !important}
.irr-sheet:not(.preset-gl) table.irr-tbl tbody tr:hover td{background:#dbeafe !important;color:#000000 !important}
/* Locked Auditor Black x Yellow Cell Mark (Exact General Ledger Parity) */
td.aud{cursor:pointer}
td.aud.irr-aud-on,table.irr-tbl tbody tr td.aud.irr-aud-on,table.irr-tbl tbody tr:hover td.aud.irr-aud-on{
  background:#000000 !important;color:#facc15 !important;-webkit-text-fill-color:#facc15 !important;
  font-size:1.25rem !important;font-weight:900 !important;box-shadow:inset 0 0 0 2.5px #facc15 !important;
}
/* Column Customizer Modal */
.irr-mbg{position:fixed;inset:0;z-index:9999;background:rgba(2,6,23,.78);display:none;align-items:center;justify-content:center;padding:14px}
.irr-mbg.open{display:flex}
.irr-modal{width:min(680px,95vw);background:var(--gl-card);border:2.5px solid #38bdf8;border-radius:16px;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,.6)}
.irr-mhdr{padding:12px 16px;background:var(--gl-card2);border-bottom:2px solid var(--gl-brd);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.irr-mhdr h3{margin:0;font-size:1.08rem;font-weight:900;color:var(--gl-ink)}
.irr-mbody{padding:14px 16px;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px}
@media(max-width:640px){.irr-mbody{grid-template-columns:repeat(2,minmax(0,1fr))}}
.irr-chk{display:flex;align-items:center;gap:8px;padding:9px 11px;border-radius:10px;border:1.8px solid var(--gl-brd);background:var(--gl-card2);font-size:.94rem;font-weight:900;cursor:pointer;color:var(--gl-ink)}
.irr-chk input{width:18px;height:18px;accent-color:#eab308;cursor:pointer}
@media print{
  body *{visibility:hidden}
  #irr-sheet,#irr-sheet *{visibility:visible}
  #irr-sheet{position:absolute;left:0;top:0;width:100%;background:#fff !important;color:#000 !important;border:none !important;box-shadow:none !important;padding:5mm}
  table.irr-tbl th,table.irr-tbl td{color:#000 !important;background:#fff !important;border:1.6px solid #000 !important;font-size:12px;font-weight:900;padding:5px}
}
</style>
</head>
<body class="has-sidebar">
<?php include 'includes/header.php'; ?>
<div class="irr-wrap">

  <!-- General Ledger Style Top Filter Launcher -->
  <div class="irr-hdr-card no-print">
    <div class="irr-top-bar">
      <h1 class="irr-title">📑 سجل الأصناف <span class="badge-gl">كشف حركة وأرصدة الأصناف الموثّق</span></h1>
      <div class="irr-actions">
        <button type="button" class="irr-btn col" id="irr-btn-cols">⚙️ خصائص الأعمدة</button>
        <button type="button" class="irr-btn cur" id="irr-btn-cur">💱 جنيه ⇄ $</button>
        <button type="button" class="irr-btn ai" id="irr-btn-speak">🔊 شرح صوتي</button>
        <button type="button" class="irr-btn" id="irr-btn-clear-aud" title="مسح تظليل المراجعة">🧹 مسح التظليل</button>
        <button type="button" class="irr-btn" id="irr-btn-reload">🔄 تحديث</button>
        <button type="button" class="irr-btn prt" id="irr-btn-print">🖨️ طباعة</button>
        <button type="button" class="irr-btn xls" id="irr-btn-xls">📊 Excel</button>
        <button type="button" class="irr-btn wa" id="irr-btn-wa">💬 واتساب</button>
      </div>
    </div>

    <div class="irr-filters">
      <div class="irr-fgrp">
        <label for="irr-search">🔎 بحث شامل</label>
        <input type="search" class="irr-inp" id="irr-search" placeholder="ابحث بالصنف، الفاتورة، الإذن، الطرف، البيان…">
      </div>
      <div class="irr-fgrp">
        <label for="irr-cat">📂 الفئات والتصنيفات</label>
        <select class="irr-inp" id="irr-cat"><option value="">كل الفئات والتصنيفات</option></select>
      </div>
      <div class="irr-fgrp">
        <label for="irr-item">📦 الصنف</label>
        <select class="irr-inp" id="irr-item"><option value="">كل الأصناف</option></select>
      </div>
      <div class="irr-fgrp">
        <label for="irr-wh">🏭 المخزن</label>
        <select class="irr-inp" id="irr-wh"><option value="">كل المخازن</option></select>
      </div>
      <div class="irr-fgrp">
        <label for="irr-unit">⚖️ الوحدات</label>
        <select class="irr-inp" id="irr-unit"><option value="__base">الوحدة الأساسية</option></select>
      </div>
      <div class="irr-fgrp">
        <label for="irr-mode">📌 نوع الحركة / الرصيد</label>
        <select class="irr-inp" id="irr-mode">
          <option value="all">🌐 كل الحركات</option>
          <option value="actual">📦 الرصيد الفعلي (وارد وصادر)</option>
          <option value="available">✅ المتاح (الفعلي − المحجوز)</option>
          <option value="reserved">🔒 المحجوز (قيد التسليم)</option>
          <option value="pending_in">🚚 قيد الاستلام (مشتريات)</option>
          <option value="in">⬇️ الوارد فقط</option>
          <option value="out">⬆️ الصادر / المنصرف فقط</option>
        </select>
      </div>
      <div class="irr-fgrp">
        <label for="irr-from">📅 من تاريخ</label>
        <input type="date" class="irr-inp" id="irr-from">
      </div>
      <div class="irr-fgrp">
        <label for="irr-to">📅 إلى تاريخ</label>
        <input type="date" class="irr-inp" id="irr-to">
      </div>
      <div class="irr-fgrp">
        <label>&nbsp;</label>
        <button type="button" class="irr-btn all-btn" id="irr-btn-all" title="إظهار كل الحركات وكل التواريخ">📅 الكل</button>
      </div>
    </div>

    <div class="irr-presets">
      <span class="irr-plbl">🎨 نمط العرض والطباعة (نفس الأستاذ العام):</span>
      <button type="button" class="irr-pbtn active" data-preset="preset-gl">أستاذ عام ملكي داكن</button>
      <button type="button" class="irr-pbtn" data-preset="preset-navy">ورقي أزرق كلاسيكي</button>
      <button type="button" class="irr-pbtn" data-preset="preset-gold">ورقي ذهبي فاخر</button>
      <button type="button" class="irr-pbtn" data-preset="preset-emerald">ورقي زمردي</button>
      <button type="button" class="irr-pbtn" data-preset="preset-bw">ورقي أبيض وأسود عريض</button>
    </div>
  </div>

  <!-- 7 Bold General-Ledger 3D Glass Capsules -->
  <div class="irr-kpis no-print" id="irr-kpis"></div>

  <!-- Smart Guide Strip -->
  <div class="irr-guide no-print" id="irr-guide">⏳ جارٍ تحميل سجل الأصناف وحركات المخازن…</div>

  <!-- Direct Ledger Table (Zero Clutter) -->
  <div class="irr-sheet preset-gl" id="irr-sheet">
    <div class="irr-sheet-hdr">
      <div class="irr-sheet-meta" id="irr-meta-right">المخزن: كل المخازن | الفئة: كل الفئات</div>
      <div class="irr-sheet-title"><h2 id="irr-sheet-h2">📑 سجل الأصناف — كشف الحركة والأرصدة الموثّق</h2></div>
      <div class="irr-sheet-meta" id="irr-meta-left">التاريخ: <?php echo date('Y-m-d'); ?></div>
    </div>
    <div class="irr-tbox">
      <table class="irr-tbl" id="irr-table"></table>
    </div>
  </div>
</div>

<!-- Column Visibility Modal -->
<div class="irr-mbg" id="irr-cols-modal">
  <div class="irr-modal">
    <div class="irr-mhdr">
      <h3>⚙️ إظهار وإخفاء أعمدة سجل الأصناف (حفظ دائم)</h3>
      <div class="irr-actions">
        <button type="button" class="irr-btn prt" id="irr-cols-save">💾 حفظ</button>
        <button type="button" class="irr-btn cur" id="irr-cols-all">✅ إظهار الكل</button>
        <button type="button" class="irr-btn" id="irr-cols-close">✖ إغلاق</button>
      </div>
    </div>
    <div class="irr-mbody" id="irr-cols-grid"></div>
  </div>
</div>

<script>
(function () {
  const API = 'api/stock_ledger.php';
  const $ = id => document.getElementById(id);
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  const num = (v, d = 2) => (+v || 0).toLocaleString('en-US', { maximumFractionDigits: d });

  const TYPE_LABELS = {
    purchase: 'شراء مباشر', grn: 'إذن استلام مخزني', pur_return: 'مرتجع مشتريات', adjustment: 'تسوية جردية',
    sale: 'بيع مباشر', gdn: 'إذن تسليم مخزني', sale_return: 'مرتجع مبيعات',
    pending_in: 'قيد الاستلام', reserved: 'محجوز (قيد التسليم)',
    transfer_in: 'تحويل وارد', transfer_out: 'تحويل صادر'
  };

  const COLS = [
    ['seq', '#'], ['date', 'التاريخ'], ['item', 'الصنف'], ['wh', 'المخزن'], ['type', 'نوع الحركة'],
    ['inv', 'رقم الفاتورة'], ['perm', 'رقم الإذن / الاستلام'], ['unit', 'الوحدة'],
    ['in', 'الوارد (+)'], ['out', 'الصادر / المنصرف (−)'], ['bal', 'الرصيد التراكمي'],
    ['val', 'القيمة المالية'], ['party', 'الطرف (المورد / العميل)'], ['notes', 'البيان وملحوظة الحركة']
  ];

  let HIDDEN = new Set(JSON.parse(localStorage.getItem('irr_hidden_cols_v1') || '[]'));
  let ITEMS = [], ITEM_MAP = {}, CATS = [], WH = {}, USD_RATE = 12000, CUR = 'SDG';
  let LAST_DRILL = null, LAST_BAL_TOT = null, AUD_MARKS = new Set(JSON.parse(localStorage.getItem('irr_aud_marks_v1') || '[]'));

  const showCol = k => !HIDDEN.has(k);
  const money = sdg => {
    const v = (+sdg || 0) / (CUR === 'USD' ? (USD_RATE || 12000) : 1);
    return num(v, CUR === 'USD' ? 2 : 0) + (CUR === 'USD' ? ' $' : ' ج.س');
  };

  // Paper / GL Preset Switcher
  const sheet = $('irr-sheet');
  const pBtns = document.querySelectorAll('[data-preset]');
  function applyPreset(p) {
    ['preset-gl', 'preset-navy', 'preset-gold', 'preset-emerald', 'preset-bw'].forEach(c => sheet.classList.remove(c));
    sheet.classList.add(p);
    pBtns.forEach(b => b.classList.toggle('active', b.getAttribute('data-preset') === p));
    try { localStorage.setItem('irr_preset_v1', p); } catch (e) {}
  }
  const defPreset = localStorage.getItem('irr_preset_v1') || (document.documentElement.classList.contains('light-theme') ? 'preset-navy' : 'preset-gl');
  applyPreset(defPreset);
  pBtns.forEach(b => b.addEventListener('click', () => applyPreset(b.getAttribute('data-preset'))));

  async function callApi(action, params) {
    const qs = new URLSearchParams(Object.assign({ action }, params || {}));
    const r = await fetch(API + '?' + qs.toString(), { cache: 'no-store' });
    const j = await r.json();
    if (!j.success) throw new Error(j.error || 'خطأ في التحميل');
    if (j.usd_rate > 1) USD_RATE = +j.usd_rate;
    if (j.warehouses) WH = j.warehouses;
    return j;
  }

  function populateItemsDropdown(keepVal = true) {
    const cat = $('irr-cat').value;
    const prev = keepVal ? $('irr-item').value : '';
    const list = cat ? ITEMS.filter(i => i.category === cat) : ITEMS;
    $('irr-item').innerHTML = `<option value="">📦 كل الأصناف (${list.length})</option>` +
      list.map(i => `<option value="${esc(i.id)}">${esc(i.name)}${!cat ? ' — [' + esc(i.category) + ']' : ''}</option>`).join('');
    if (prev && list.some(i => String(i.id) === String(prev))) $('irr-item').value = prev;
    populateUnitsDropdown();
  }

  function populateUnitsDropdown() {
    const itemId = $('irr-item').value;
    const prev = $('irr-unit').value;
    if (itemId && ITEM_MAP[String(itemId)]) {
      const it = ITEM_MAP[String(itemId)];
      const units = (it.units && it.units.length) ? it.units : [{ name: it.baseUnit || 'وحدة', factor: 1 }];
      $('irr-unit').innerHTML = units.map(u =>
        `<option value="${esc(u.name)}" data-factor="${+u.factor || 1}">${esc(u.name)}${u.factor > 1 ? ' (×' + num(u.factor, 2) + ')' : ' (أساسية)'}</option>`
      ).join('');
      if ([...$('irr-unit').options].some(o => o.value === prev)) $('irr-unit').value = prev;
    } else {
      const unames = new Set();
      ITEMS.forEach(i => (i.units || []).forEach(u => unames.add(u.name)));
      $('irr-unit').innerHTML = `<option value="__base">الوحدة الأساسية لكل صنف</option>` +
        Array.from(unames).sort().map(n => `<option value="${esc(n)}">${esc(n)}</option>`).join('');
      if ([...$('irr-unit').options].some(o => o.value === prev)) $('irr-unit').value = prev;
    }
  }

  function resolveUnitForItem(itemId) {
    const chosen = $('irr-unit').value;
    const it = ITEM_MAP[String(itemId)];
    const baseName = (it && it.baseUnit) || 'وحدة';
    if (!it || !chosen || chosen === '__base' || chosen === baseName) return { name: baseName, factor: 1 };
    const u = (it.units || []).find(x => x.name === chosen);
    if (!u || !(u.factor > 0)) return { name: baseName, factor: 1 };
    return { name: u.name, factor: +u.factor };
  }

  function docUrl(mvType, invNo) {
    if (!invNo || invNo === '—') return '';
    const enc = encodeURIComponent(invNo);
    if (mvType === 'purchase' || mvType === 'grn' || mvType === 'pending_in' || mvType === 'pur_return') return `purchase.php?inv=${enc}`;
    if (mvType === 'sale' || mvType === 'gdn' || mvType === 'reserved' || mvType === 'sale_return') return `direct-sales.php?inv=${enc}`;
    return '';
  }

  function renderKpis(bt, dr, unitSample) {
    const uLbl = $('irr-item').value ? unitSample.name : ($('irr-unit').value !== '__base' ? $('irr-unit').value : 'وحدة');
    const fac = $('irr-item').value ? (unitSample.factor || 1) : 1;
    const act = ((bt ? +bt.actual_base : +dr.totals.actual_base) || 0) / fac;
    const pend = ((bt ? +bt.pending_in_base : +dr.totals.pending_in_base) || 0) / fac;
    const res = ((bt ? +bt.reserved_base : +dr.totals.reserved_base) || 0) / fac;
    const avail = ((bt ? +bt.available_base : +dr.totals.available_base) || 0) / fac;
    const costV = bt ? +bt.cost_value : (+dr.totals.value_sdg || 0);
    const mktV = bt ? +bt.market_value : costV;
    const pIn = (+dr.totals.in_base || 0) / fac;
    const pOut = (+dr.totals.out_base || 0) / fac;
    const mode = $('irr-mode').value;

    const cards = [
      { cls: 'cap-cost', m: 'all', lbl: '💰 قيمة المخزون بالتكلفة', val: money(costV), sub: `سعر الصرف: ${num(USD_RATE, 0)} ج.س/$` },
      { cls: 'cap-mkt', m: 'all', lbl: '🏷️ القيمة السوقية للبيع', val: money(mktV), sub: `الربح المتوقع: ${money(mktV - costV)}` },
      { cls: 'cap-act', m: 'actual', lbl: '📦 الرصيد الفعلي بالمخزن', val: `${num(act)} ${uLbl}`, sub: `وارد منفّذ − صادر منفّذ` },
      { cls: 'cap-pend', m: 'pending_in', lbl: '🚚 قيد الاستلام (مشتريات)', val: `${num(pend)} ${uLbl}`, sub: `فواتير شراء منتظرة` },
      { cls: 'cap-res', m: 'reserved', lbl: '🔒 المحجوز (قيد التسليم)', val: `${num(res)} ${uLbl}`, sub: `مبيعات لم تُسلّم بعد` },
      { cls: 'cap-avail', m: 'available', lbl: '✅ المتاح للبيع الفوري', val: `${num(avail)} ${uLbl}`, sub: `الفعلي − المحجوز` },
      { cls: 'cap-net', m: mode, lbl: '⚖️ حركة الفترة (وارد / صادر)', val: `+${num(pIn)} / −${num(pOut)}`, sub: `${dr.totals.count || 0} حركة في السجل` }
    ];

    $('irr-kpis').innerHTML = cards.map(c => `
      <div class="irr-cap ${c.cls}${mode === c.m && c.cls !== 'cap-cost' && c.cls !== 'cap-mkt' && c.cls !== 'cap-net' ? ' active-mode' : ''}" data-go-mode="${c.m}" title="اضغط لعرض حركات هذا الرصيد مباشرة">
        <span class="cl">${c.lbl}</span>
        <span class="cv">${esc(c.val)}</span>
        <span class="cs">${esc(c.sub)}</span>
      </div>`).join('');

    $('irr-kpis').querySelectorAll('[data-go-mode]').forEach(el => {
      el.addEventListener('click', () => {
        $('irr-mode').value = el.getAttribute('data-go-mode');
        refreshData();
      });
    });
  }

  function renderTable() {
    if (!LAST_DRILL) return;
    const dr = LAST_DRILL;
    const q = $('irr-search').value.trim().toLowerCase();
    const itemSel = $('irr-item').value;
    const uSample = resolveUnitForItem(itemSel || (ITEMS[0] && ITEMS[0].id));

    renderKpis(LAST_BAL_TOT, dr, uSample);
    $('irr-guide').innerHTML = `<span>🧠 ${esc(dr.guide_text || '')}</span>`;

    const whTxt = $('irr-wh').selectedIndex > 0 ? $('irr-wh').options[$('irr-wh').selectedIndex].text : 'كل المخازن';
    const catTxt = $('irr-cat').selectedIndex > 0 ? $('irr-cat').options[$('irr-cat').selectedIndex].text : 'كل الفئات';
    const itTxt = $('irr-item').selectedIndex > 0 ? $('irr-item').options[$('irr-item').selectedIndex].text : 'كل الأصناف';
    const fD = $('irr-from').value, tD = $('irr-to').value;
    $('irr-sheet-h2').textContent = `📑 سجل الأصناف — ${dr.item_name || itTxt}`;
    $('irr-meta-right').textContent = `المخزن: ${whTxt} | الفئة: ${catTxt}`;
    $('irr-meta-left').textContent = (fD || tD) ? `الفترة: ${fD || 'البداية'} إلى ${tD || 'اليوم'}` : `كل الفترات — ${new Date().toISOString().slice(0, 10)}`;

    let mvs = dr.movements || [];
    if (q) {
      mvs = mvs.filter(m =>
        [m.item_name, m.category, m.warehouse_name, m.doc_no, m.parent_no, m.party, m.notes, TYPE_LABELS[m.mv_type] || m.mv_type]
          .some(x => String(x || '').toLowerCase().includes(q))
      );
    }

    const ths = COLS.filter(([k]) => showCol(k)).map(([, lbl]) => `<th>${esc(lbl)}</th>`).join('');
    let sumIn = 0, sumOut = 0, sumVal = 0, lastRun = (+dr.totals.opening_base || 0) / (uSample.factor || 1);

    let openRow = '';
    if (($('irr-from').value || Math.abs(+dr.totals.opening_base || 0) > 0.0001) && !q) {
      const opU = (+dr.totals.opening_base || 0) / (uSample.factor || 1);
      const opCells = [];
      if (showCol('seq')) opCells.push(`<td>0</td>`);
      if (showCol('date')) opCells.push(`<td><b>${esc($('irr-from').value || 'افتتاحي')}</b></td>`);
      if (showCol('item')) opCells.push(`<td class="t"><b>رصيد سابق مرحّل قبل الفترة</b></td>`);
      if (showCol('wh')) opCells.push(`<td>${esc(whTxt)}</td>`);
      if (showCol('type')) opCells.push(`<td><span class="mv-pill mv-pend">رصيد افتتاحي</span></td>`);
      if (showCol('inv')) opCells.push(`<td>—</td>`);
      if (showCol('perm')) opCells.push(`<td>—</td>`);
      if (showCol('unit')) opCells.push(`<td><b>${esc(uSample.name)}</b></td>`);
      if (showCol('in')) opCells.push(`<td class="num">—</td>`);
      if (showCol('out')) opCells.push(`<td class="num">—</td>`);
      if (showCol('bal')) opCells.push(`<td class="num aud c-bal" data-ak="open_bal">${num(opU)}</td>`);
      if (showCol('val')) opCells.push(`<td class="num">—</td>`);
      if (showCol('party')) opCells.push(`<td>—</td>`);
      if (showCol('notes')) opCells.push(`<td class="t">رصيد ما قبل تاريخ البداية</td>`);
      openRow = `<tr>${opCells.join('')}</tr>`;
    }

    const bodyRows = mvs.map((m, idx) => {
      const ui = resolveUnitForItem(m.item_id);
      const qb = (+m.qty_base || 0) / ui.factor;
      const isPend = m.bucket === 'pending_in';
      const isRes = m.bucket === 'reserved';
      const inQ = qb > 0 ? qb : 0;
      const outQ = qb < 0 ? Math.abs(qb) : 0;
      sumIn += inQ; sumOut += outQ;
      const valSdg = +m.calc_value || +m.line_value || 0;
      sumVal += valSdg;
      const runQ = (+m.running_base || 0) / ui.factor;
      lastRun = runQ;

      const invNo = m.parent_no ? m.parent_no : (m.doc_no || '—');
      const permNo = m.parent_no ? (m.doc_no || '—') : (m.mv_type === 'grn' || m.mv_type === 'gdn' || m.mv_type === 'adjustment' ? (m.doc_no || '—') : '—');
      const link = docUrl(m.mv_type, invNo);
      const pillCls = isRes ? 'mv-res' : (isPend ? 'mv-pend' : (inQ > 0 ? 'mv-in' : 'mv-out'));
      const rk = `${m.id || idx}`;
      const cells = [];

      if (showCol('seq')) cells.push(`<td class="num">${idx + 1}</td>`);
      if (showCol('date')) cells.push(`<td class="num">${esc(m.mv_date || '—')}</td>`);
      if (showCol('item')) cells.push(`<td class="t"><b>${esc(m.item_name || (ITEM_MAP[m.item_id] && ITEM_MAP[m.item_id].name) || m.item_id)}</b></td>`);
      if (showCol('wh')) cells.push(`<td><b>${esc(m.warehouse_name || '—')}</b></td>`);
      if (showCol('type')) cells.push(`<td><span class="mv-pill ${pillCls}">${esc(TYPE_LABELS[m.mv_type] || m.mv_type)}</span></td>`);
      if (showCol('inv')) cells.push(`<td class="num">${link ? `<a class="doc-lnk c-gold" href="${esc(link)}" target="_blank" title="فتح الفاتورة الأصلية">${esc(invNo)}</a>` : `<span class="c-gold">${esc(invNo)}</span>`}</td>`);
      if (showCol('perm')) cells.push(`<td class="num">${esc(permNo)}</td>`);
      if (showCol('unit')) cells.push(`<td><b>${esc(ui.name)}</b></td>`);
      if (showCol('in')) cells.push(`<td class="num aud c-in${AUD_MARKS.has(rk + '_in') ? ' irr-aud-on' : ''}" data-ak="${rk}_in">${inQ > 0 ? '+' + num(inQ) : '—'}</td>`);
      if (showCol('out')) cells.push(`<td class="num aud c-out${AUD_MARKS.has(rk + '_out') ? ' irr-aud-on' : ''}" data-ak="${rk}_out">${outQ > 0 ? '−' + num(outQ) : '—'}</td>`);
      if (showCol('bal')) cells.push(`<td class="num aud c-bal${AUD_MARKS.has(rk + '_bal') ? ' irr-aud-on' : ''}" data-ak="${rk}_bal">${num(runQ)}</td>`);
      if (showCol('val')) cells.push(`<td class="num aud${AUD_MARKS.has(rk + '_val') ? ' irr-aud-on' : ''}" data-ak="${rk}_val">${money(valSdg)}</td>`);
      if (showCol('party')) cells.push(`<td class="t">${esc(m.party || '—')}</td>`);
      if (showCol('notes')) {
        const autoNote = inQ > 0 ? `وارد ${num(inQ)} ${ui.name}` : `صادر/حجز ${num(outQ)} ${ui.name}`;
        cells.push(`<td class="t">${esc(m.notes ? m.notes : autoNote)}</td>`);
      }
      return `<tr>${cells.join('')}</tr>`;
    }).join('');

    // Footer totals row
    const visCols = COLS.filter(([k]) => showCol(k)).map(([k]) => k);
    const fCells = visCols.map((k, i) => {
      if (i === 0) return `<td>Σ</td>`;
      if (i === 1) return `<td class="t">الإجمالي الصافي (${mvs.length} حركة)</td>`;
      if (k === 'in') return `<td class="num aud c-in" data-ak="tot_in">+${num(sumIn)}</td>`;
      if (k === 'out') return `<td class="num aud c-out" data-ak="tot_out">−${num(sumOut)}</td>`;
      if (k === 'bal') return `<td class="num aud c-bal" data-ak="tot_bal">${num(itemSel ? lastRun : (sumIn - sumOut))}</td>`;
      if (k === 'val') return `<td class="num aud c-gold" data-ak="tot_val">${money(sumVal)}</td>`;
      return `<td>—</td>`;
    }).join('');

    const colCount = Math.max(visCols.length, 1);
    $('irr-table').innerHTML =
      `<thead><tr>${ths}</tr></thead>` +
      `<tbody>${openRow}${bodyRows || `<tr><td colspan="${colCount}" style="padding:28px;font-size:1.1rem">لا توجد حركات مطابقة للفلاتر المحددة حالياً</td></tr>`}</tbody>` +
      (mvs.length ? `<tfoot><tr>${fCells}</tr></tfoot>` : '');
  }

  async function refreshData(forceRebuild = false) {
    try {
      if (!ITEMS.length || forceRebuild) {
        const s = await callApi(forceRebuild ? 'rebuild' : 'summary');
        ITEMS = s.items || [];
        ITEM_MAP = {}; ITEMS.forEach(i => ITEM_MAP[String(i.id)] = i);
        CATS = s.categories || [];
        $('irr-cat').innerHTML = `<option value="">📂 كل الفئات والتصنيفات (${CATS.length})</option>` + CATS.map(c => `<option value="${esc(c)}">${esc(c)}</option>`).join('');
        $('irr-wh').innerHTML = `<option value="">🏭 كل المخازن</option>` + Object.entries(WH).map(([id, n]) => `<option value="${esc(id)}">${esc(n)}</option>`).join('') + '<option value="UNKNOWN">مخزن غير محدد</option>';
        populateItemsDropdown(false);
        const urlQ = new URLSearchParams(location.search);
        if (urlQ.get('item') && ITEM_MAP[urlQ.get('item')]) { $('irr-item').value = urlQ.get('item'); populateUnitsDropdown(); }
        if (urlQ.get('wh')) $('irr-wh').value = urlQ.get('wh');
        if (urlQ.get('mode')) $('irr-mode').value = urlQ.get('mode');
        if (urlQ.get('q')) $('irr-search').value = urlQ.get('q');
      }

      const params = {
        mode: $('irr-mode').value,
        cat: $('irr-cat').value,
        item: $('irr-item').value,
        wh: $('irr-wh').value,
        from: $('irr-from').value,
        to: $('irr-to').value
      };
      const [drRes, balRes] = await Promise.all([
        callApi('drilldown', params),
        callApi('balances', params)
      ]);
      LAST_DRILL = drRes.drill;
      LAST_BAL_TOT = balRes.totals || null;
      renderTable();
    } catch (e) {
      $('irr-guide').textContent = '⚠️ تعذر تحميل السجل: ' + e.message;
    }
  }

  // Auditor Black/Yellow Cell Toggle
  $('irr-table').addEventListener('click', e => {
    const td = e.target.closest('td.aud');
    if (!td || e.target.closest('a')) return;
    const ak = td.getAttribute('data-ak');
    td.classList.toggle('irr-aud-on');
    if (ak) {
      if (td.classList.contains('irr-aud-on')) AUD_MARKS.add(ak); else AUD_MARKS.delete(ak);
      try { localStorage.setItem('irr_aud_marks_v1', JSON.stringify([...AUD_MARKS])); } catch (err) {}
    }
  });

  $('irr-btn-clear-aud').addEventListener('click', () => {
    AUD_MARKS.clear();
    try { localStorage.removeItem('irr_aud_marks_v1'); } catch (e) {}
    document.querySelectorAll('td.irr-aud-on').forEach(el => el.classList.remove('irr-aud-on'));
  });

  // Filter Events
  $('irr-cat').addEventListener('change', () => { populateItemsDropdown(true); refreshData(); });
  $('irr-item').addEventListener('change', () => { populateUnitsDropdown(); refreshData(); });
  ['irr-wh', 'irr-mode', 'irr-from', 'irr-to'].forEach(id => $(id).addEventListener('change', () => refreshData()));
  $('irr-unit').addEventListener('change', () => renderTable());
  $('irr-search').addEventListener('input', () => renderTable());

  $('irr-btn-all').addEventListener('click', () => {
    $('irr-search').value = ''; $('irr-cat').value = ''; populateItemsDropdown(false);
    $('irr-wh').value = ''; $('irr-mode').value = 'all'; $('irr-from').value = ''; $('irr-to').value = '';
    refreshData();
  });

  $('irr-btn-reload').addEventListener('click', () => refreshData(true));
  $('irr-btn-cur').addEventListener('click', () => { CUR = CUR === 'SDG' ? 'USD' : 'SDG'; renderTable(); });
  $('irr-btn-print').addEventListener('click', () => window.print());

  $('irr-btn-xls').addEventListener('click', () => {
    const rows = [...$('irr-table').querySelectorAll('tr')].map(tr =>
      [...tr.children].map(td => `"${td.innerText.replace(/"/g, '""').trim()}"`).join(',')
    ).join('\r\n');
    const blob = new Blob(['\uFEFF' + rows], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `سجل_الأصناف_${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
  });

  $('irr-btn-wa').addEventListener('click', () => {
    const txt = `📑 *${$('irr-sheet-h2').textContent}*\n${$('irr-meta-right').textContent}\n${$('irr-meta-left').textContent}\n${$('irr-guide').innerText}`;
    window.open('https://wa.me/?text=' + encodeURIComponent(txt), '_blank');
  });

  $('irr-btn-speak').addEventListener('click', () => {
    if (!window.speechSynthesis || !LAST_DRILL) return;
    if (speechSynthesis.speaking) { speechSynthesis.cancel(); return; }
    const u = new SpeechSynthesisUtterance(LAST_DRILL.guide_text || '');
    u.lang = 'ar-SA'; u.rate = 0.98;
    speechSynthesis.speak(u);
  });

  // Column Customizer
  function openColsModal() {
    $('irr-cols-grid').innerHTML = COLS.map(([k, lbl]) => `
      <label class="irr-chk">
        <input type="checkbox" data-col="${esc(k)}"${showCol(k) ? ' checked' : ''}>
        <span>${esc(lbl)}</span>
      </label>`).join('');
    $('irr-cols-modal').classList.add('open');
  }
  $('irr-btn-cols').addEventListener('click', openColsModal);
  $('irr-cols-close').addEventListener('click', () => $('irr-cols-modal').classList.remove('open'));
  $('irr-cols-all').addEventListener('click', () => {
    $('irr-cols-grid').querySelectorAll('input[type="checkbox"]').forEach(c => c.checked = true);
  });
  $('irr-cols-save').addEventListener('click', () => {
    HIDDEN = new Set();
    $('irr-cols-grid').querySelectorAll('input[type="checkbox"]').forEach(c => {
      if (!c.checked) HIDDEN.add(c.getAttribute('data-col'));
    });
    try { localStorage.setItem('irr_hidden_cols_v1', JSON.stringify([...HIDDEN])); } catch (e) {}
    $('irr-cols-modal').classList.remove('open');
    renderTable();
  });

  refreshData();
})();
</script>
<script defer src="js/localforage.min.js"></script>
<script defer src="js/app.js?v=<?php echo file_exists('js/app.js') ? filemtime('js/app.js') : 1; ?>"></script>
</body>
</html>
