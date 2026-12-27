<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}
$page_title = 'أرصدة الأصناف والمخازن';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="has-sidebar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>أرصدة الأصناف والمخازن | السيطرة ERP</title>
<script>
(function initIbrToneEarly() {
    try {
        var ckM = document.cookie.match(/(?:^|; )magaies_light_tone=([^;]*)/);
        var savedTone = (ckM ? decodeURIComponent(ckM[1]) : '') || localStorage.getItem('magaies_light_tone') || localStorage.getItem('pur_light_tone_palette') || 'ivory_default';
        var darkSet = { dark_midnight: 1, pure_oled: 1, mocha_brown: 1, slate_twilight: 1 };
        var root = document.documentElement;
        root.setAttribute('data-light-tone', savedTone);
        if (darkSet[savedTone]) { root.classList.remove('light-theme'); root.setAttribute('data-theme', savedTone === 'dark_midnight' ? 'dark' : savedTone); }
        else { root.classList.add('light-theme'); root.setAttribute('data-theme', 'light'); }
    } catch (e) {}
})();
</script>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<link rel="stylesheet" href="css/design-system.css?v=<?php echo file_exists('css/design-system.css') ? filemtime('css/design-system.css') : 1; ?>">
<link rel="stylesheet" href="css/theme.css?v=<?php echo file_exists('css/theme.css') ? filemtime('css/theme.css') : 1; ?>">
<link rel="stylesheet" href="css/components.css?v=<?php echo file_exists('css/components.css') ? filemtime('css/components.css') : 1; ?>">
<style>
:root{
  --usl-bg:#060c1a;--usl-card:#0f172a;--usl-card2:#152238;--usl-inp:#0b1120;--usl-brd:rgba(56,189,248,.28);
  --usl-ink:#f8fafc;--usl-mut:#94a3b8;--usl-th-bg:#0f172a;--usl-th-ink:#eab308;--usl-row-hov:rgba(56,189,248,.12);
  --usl-pos:#10b981;--usl-neg:#f43f5e;--usl-warn:#f59e0b;--usl-info:#38bdf8;--usl-acc:#0284c7;
  --kp-sky:rgba(2,132,199,.16);--kp-em:rgba(16,185,129,.16);--kp-ind:rgba(99,102,241,.16);
  --kp-amb:rgba(245,158,11,.16);--kp-org:rgba(249,115,22,.16);--kp-cyn:rgba(6,182,212,.16);--kp-ros:rgba(244,63,94,.16);
}
:root.light-theme,body.light-theme{
  --usl-bg:var(--lt-bg,#f4f1ea);--usl-card:var(--lt-card-1,#ffffff);--usl-card2:var(--lt-card-2,#f8fafc);
  --usl-inp:#ffffff;--usl-brd:var(--lt-border,#cbd5e1);
  --usl-ink:#0f172a;--usl-mut:#475569;--usl-th-bg:#1e293b;--usl-th-ink:#ffffff;--usl-row-hov:#e0f2fe;
  --usl-pos:#047857;--usl-neg:#be123c;--usl-warn:#b45309;--usl-info:#0369a1;--usl-acc:#0369a1;
  --kp-sky:linear-gradient(135deg,#f0f9ff,#e0f2fe);--kp-em:linear-gradient(135deg,#ecfdf5,#d1fae5);
  --kp-ind:linear-gradient(135deg,#eef2ff,#e0e7ff);--kp-amb:linear-gradient(135deg,#fffbeb,#fef3c7);
  --kp-org:linear-gradient(135deg,#fff7ed,#ffedd5);--kp-cyn:linear-gradient(135deg,#ecfeff,#cffafe);
  --kp-ros:linear-gradient(135deg,#fff1f2,#ffe4e6);
}
#auto-scroll-header-pill,.auto-scroll-return-pill{display:none !important}
.usl-hidden{display:none !important}
.usl-wrap{padding:12px 16px 40px;font-family:'Cairo','Tajawal',sans-serif;color:var(--usl-ink);min-height:100vh}
/* Account-Balances Top Header & Filter Card */
.ibr-hdr-card{background:var(--usl-card);border:1.5px solid var(--usl-brd);border-radius:14px;padding:12px 16px;margin-bottom:10px;box-shadow:0 8px 28px rgba(0,0,0,.18)}
.ibr-top-row{display:flex;align-items:center;justify-content:space-between;gap:7px;flex-wrap:wrap;margin-bottom:5px;padding-bottom:4px;border-bottom:1px solid rgba(148,163,184,.18)}
.ibr-title{margin:0;font-size:.78rem;font-weight:900;color:var(--usl-ink);display:flex;align-items:center;gap:4px;white-space:nowrap}
.ibr-top-search{flex:1 1 220px;max-width:360px;min-width:160px}
.ibr-top-search input{height:31px;width:100%;padding:2px 10px;border-radius:7px;border:1.3px solid rgba(148,163,184,.48);background:var(--usl-inp);color:var(--usl-ink);font-family:'Cairo','Tajawal',sans-serif;font-size:.70rem;font-weight:800;text-align:center;box-sizing:border-box;outline:none}
.ibr-top-search input::placeholder{text-align:center;font-size:.66rem}
.ibr-top-search input:focus{border-color:#38bdf8;box-shadow:0 0 0 2px rgba(56,189,248,.18)}
.usl-actions{display:flex;gap:4px;flex-wrap:wrap;align-items:center}
.usl-btn{height:25px;padding:0 8px;border-radius:6px;border:1.2px solid var(--usl-brd);background:var(--usl-card2);color:var(--usl-ink);font-family:'Cairo','Tajawal',sans-serif;font-weight:800;font-size:.66rem;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:3px;transition:.14s;white-space:nowrap}
.usl-btn:hover{border-color:#38bdf8;transform:translateY(-1px)}
.usl-btn.col{background:linear-gradient(135deg,#1e3a8a,#0f172a);border-color:#38bdf8;color:#fff}
.usl-btn.cur{background:linear-gradient(135deg,#059669,#047857);border-color:#34d399;color:#fff}
.usl-btn.prt{background:linear-gradient(135deg,#0ea5e9,#0284c7);border-color:#7dd3fc;color:#fff}
.usl-btn.xls{background:linear-gradient(135deg,#0d9488,#0f766e);border-color:#5eead4;color:#fff}
.usl-btn.ai{background:linear-gradient(135deg,#7c3aed,#6d28d9);border-color:#c4b5fd;color:#fff}
.usl-btn.pri{background:linear-gradient(135deg,#0284c7,#0369a1);border-color:#7dd3fc;color:#fff}
/* Compact Refined 2-Row Filter Grid */
.ibr-hdr-card{background:var(--usl-card);border:1.5px solid var(--usl-brd);border-radius:12px;padding:8px 12px;margin-bottom:8px;box-shadow:0 6px 20px rgba(0,0,0,.16)}
.ibr-filters-grid{display:grid;grid-template-columns:1.15fr 1.65fr 1.25fr 1fr;gap:8px;margin-bottom:7px}
@media(max-width:860px){.ibr-filters-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
.ibr-fgrp{display:flex;flex-direction:column;min-width:0}
.ibr-fgrp label{font-size:.66rem;margin-bottom:3px;font-weight:800;color:#fb923c;display:flex;align-items:center;justify-content:center;gap:3px;white-space:nowrap;text-align:center}
:root.light-theme .ibr-fgrp label{color:#c2410c}
.ibr-fgrp select,.ibr-fgrp input{height:40px;padding:0 10px;line-height:normal;border-radius:8px;border:1.5px solid rgba(148,163,184,.55);background:var(--usl-inp);color:var(--usl-ink);font-family:'Cairo','Tajawal',sans-serif;font-weight:800;font-size:.78rem;width:100%;box-sizing:border-box;outline:none;text-align:center;text-align-last:center}
.ibr-fgrp input::placeholder{text-align:center;font-size:.74rem}
.ibr-fgrp select option{text-align:center;font-size:.80rem;font-weight:800}
.irr-hide{display:none !important}
.irr-col-studio{background:linear-gradient(180deg,rgba(15,23,42,.97),rgba(11,18,34,.99));border:1.5px solid rgba(56,189,248,.45);border-radius:12px;padding:12px 14px;margin-bottom:12px;color:#f1f5f9;box-shadow:0 8px 24px rgba(0,0,0,.24)}
.ibr-paper-sheet:not(.preset-royal) .irr-col-studio{background:linear-gradient(180deg,#ffffff,#f8fafc);color:#0f172a;border-color:#94a3b8;box-shadow:0 4px 14px rgba(15,23,42,.1)}
.ics-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding-bottom:8px;margin-bottom:10px;border-bottom:1.5px solid rgba(148,163,184,.25);flex-wrap:wrap}
.ics-head-title{font-size:.92rem;font-weight:900;color:#38bdf8;display:inline-flex;align-items:center;gap:6px}
.ibr-paper-sheet:not(.preset-royal) .ics-head-title{color:#0369a1}
.ics-head-acts{display:inline-flex;align-items:center;gap:8px;flex-wrap:wrap}
.ics-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:10px}
.ics-grp{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:rgba(255,255,255,.06);border:1.5px solid rgba(148,163,184,.3);border-radius:8px;padding:4px 10px;font-size:.82rem;font-weight:800;min-height:34px;box-sizing:border-box;white-space:nowrap;flex:0 0 auto}
.ibr-paper-sheet:not(.preset-royal) .ics-grp{background:#f1f5f9;border-color:#cbd5e1;color:#0f172a}
.ics-grp>span:first-child{opacity:.88;font-size:.80rem;font-weight:900}
.ics-grp select,.ics-grp input[type="text"]{height:26px;border-radius:6px;border:1px solid rgba(100,116,139,.45);background:#0b1324;color:#f8fafc;font-family:inherit;font-size:.80rem;font-weight:800;padding:0 8px;text-align:center;text-align-last:center;outline:none}
.ibr-paper-sheet:not(.preset-royal) .ics-grp select,.ibr-paper-sheet:not(.preset-royal) .ics-grp input[type="text"]{background:#ffffff;color:#0f172a;border-color:#94a3b8}
.ics-mini{height:26px;min-width:26px;padding:0 9px;border-radius:6px;border:1px solid rgba(56,189,248,.5);background:#1e3a8a;color:#fff;font-family:inherit;font-size:.78rem;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;transition:.14s;white-space:nowrap}
.ics-mini:hover{filter:brightness(1.12)}
.ibr-paper-sheet:not(.preset-royal) .ics-mini{background:#0284c7;border-color:#0369a1}
.ics-mini:disabled{opacity:.35;cursor:not-allowed}
.ics-pills{display:flex;flex-wrap:wrap;gap:8px;padding-top:10px;border-top:1.5px dashed rgba(148,163,184,.3);align-items:center}
.ics-pill{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:34px;padding:5px 13px;border-radius:8px;border:1.5px solid rgba(148,163,184,.4);background:rgba(255,255,255,.06);color:inherit;font-family:inherit;font-size:.86rem;font-weight:900;cursor:pointer;opacity:.62;transition:.14s;white-space:nowrap;overflow:visible;flex:0 0 auto;line-height:1.2}
.ics-pill:hover{opacity:.95;transform:translateY(-1px)}
.ics-pill.on{opacity:1;border-color:#10b981;background:rgba(16,185,129,.16)}
.ics-pill.sel{background:#eab308 !important;color:#0f172a !important;border-color:#ca8a04 !important;opacity:1;box-shadow:0 2px 8px rgba(234,179,8,.35)}
.ics-chk{display:inline-block;font-weight:900;font-size:.84rem}
table.usl th{cursor:pointer}
.ibr-fgrp select:focus,.ibr-fgrp input:focus{border-color:#38bdf8;box-shadow:0 0 0 2px rgba(56,189,248,.2)}
/* Row 2: Default 1..5 Presets + Date From/To + Reset */
.ibr-row2{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;padding:4px 7px;border-radius:8px;background:rgba(15,23,42,.42);border:1px solid rgba(56,189,248,.22)}
:root.light-theme .ibr-row2{background:#f1f5f9;border-color:#cbd5e1}
.ibr-presets-bar{display:flex;gap:4px;align-items:center;flex-wrap:wrap}
.ibr-preset-btn{height:28px;padding:0 10px;border-radius:6px;border:1px solid rgba(148,163,184,.38);background:rgba(255,255,255,.06);color:#e2e8f0;font-family:inherit;font-size:.69rem;font-weight:800;cursor:pointer;transition:.14s;white-space:nowrap;display:inline-flex;align-items:center;justify-content:center}
:root.light-theme .ibr-preset-btn{background:#ffffff;color:#1e293b;border-color:#cbd5e1}
.ibr-preset-btn.active{background:linear-gradient(135deg,#eab308,#ca8a04) !important;color:#0f172a !important;border-color:#fde047 !important;box-shadow:0 1px 6px rgba(234,179,8,.35)}
.ibr-dates-bar{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.ibr-dbox{display:inline-flex;align-items:center;gap:4px}
.ibr-dbox label{font-size:.66rem;font-weight:800;color:#fb923c;white-space:nowrap}
:root.light-theme .ibr-dbox label{color:#c2410c}
.ibr-dbox input[type="date"]{height:28px;padding:1px 6px;border-radius:6px;border:1.2px solid rgba(148,163,184,.45);background:var(--usl-inp);color:var(--usl-ink);font-family:'Cairo','Tajawal',sans-serif;font-size:.73rem;font-weight:800;text-align:center;outline:none;width:126px}
/* 7 Refined Compact Valuation & Stock KPI Cards */
.usl-kpis{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:5px;margin-bottom:8px}
@media(max-width:860px){.usl-kpis{grid-template-columns:repeat(auto-fit,minmax(120px,1fr))}}
.usl-kpi{background:var(--kbg,var(--usl-card));border:1.3px solid var(--kc,var(--usl-brd));border-radius:9px;padding:5px 7px;position:relative;overflow:hidden;cursor:pointer;transition:.15s;box-shadow:0 3px 10px rgba(0,0,0,.09);min-width:0;text-align:center}
.usl-kpi:hover{transform:translateY(-1px);box-shadow:0 6px 14px rgba(0,0,0,.14)}
.usl-kpi::before{content:'';position:absolute;top:0;right:0;left:0;height:2.5px;background:var(--kc,var(--usl-info))}
.usl-kpi .kl{font-size:.64rem;font-weight:800;color:var(--usl-ink);opacity:.92;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.usl-kpi .kv{font-size:.86rem;font-weight:900;font-family:'Outfit','Cairo',sans-serif;color:var(--usl-ink);display:block;margin-top:2px;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.usl-kpi .ks{font-size:.60rem;font-weight:700;color:var(--usl-mut);display:block;margin-top:1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
/* Account-Balances Paper Sheet Container & Table Styles */
.ibr-paper-sheet{background:#ffffff;color:#000000;border:2px solid #94a3b8;border-radius:12px;padding:12px 14px;box-shadow:0 10px 30px rgba(0,0,0,.16);margin-bottom:14px;transition:.2s}
.ibr-paper-hdr{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding-bottom:9px;margin-bottom:10px;border-bottom:2px solid #0f172a}
.ibr-paper-title-box{text-align:center;padding:4px 14px;border:2px solid #0f172a;border-radius:8px;background:rgba(15,23,42,.03)}
.ibr-paper-title-box h2{margin:0;font-size:1.05rem;font-weight:900;color:#000000}
.ibr-paper-meta{font-size:.82rem;font-weight:900;color:#1e293b}
.usl-box{overflow-x:auto;overflow-y:visible;border-radius:10px}
table.usl{width:100%;border-collapse:collapse;font-size:.86rem;font-family:'Cairo','Tajawal',sans-serif}
table.usl th{padding:8px 8px;text-align:center;font-size:.82rem;font-weight:900;white-space:nowrap;border:1.5px solid #1e293b}
table.usl td{padding:7px 8px;text-align:center;font-size:.88rem;font-weight:900;white-space:nowrap;border:1.4px solid #94a3b8;font-variant-numeric:tabular-nums;transition:background .12s,color .12s}
table.usl td.t{text-align:right;white-space:normal;min-width:140px;font-size:.84rem}
table.usl td.rc{cursor:context-menu}
.usl-row-unit{padding:3px 7px;border-radius:7px;border:1.6px solid #475569;background:#ffffff;color:#000000;font-family:inherit;font-weight:900;font-size:.78rem;min-width:96px;max-width:145px;cursor:pointer;text-align:center;text-align-last:center}
.usl-cat-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:.69rem;font-weight:900;background:#e0f2fe;color:#0369a1;border:1px solid #7dd3fc}
/* Paper Preset 1: Classic Navy (أزرق كلاسيكي — أرصدة الحسابات الورقي) */
.ibr-paper-sheet.preset-navy table.usl th{background:#1e3a8a !important;color:#ffffff !important;border-color:#172554 !important}
.ibr-paper-sheet.preset-navy table.usl tbody tr:nth-child(odd) td{background:#ffffff !important;color:#0f172a !important}
.ibr-paper-sheet.preset-navy table.usl tbody tr:nth-child(even) td{background:#f1f5f9 !important;color:#0f172a !important}
/* Paper Preset 2: Luxury Gold (ذهبي فاخر — أرصدة الحسابات) */
.ibr-paper-sheet.preset-gold table.usl th{background:#b45309 !important;color:#ffffff !important;border-color:#78350f !important}
.ibr-paper-sheet.preset-gold table.usl td{border-color:#fcd34d !important;color:#1c1917 !important}
.ibr-paper-sheet.preset-gold table.usl tbody tr:nth-child(odd) td{background:#ffffff !important}
.ibr-paper-sheet.preset-gold table.usl tbody tr:nth-child(even) td{background:#fffbeb !important}
/* Paper Preset 3: Emerald Pro (زمردي احترافي) */
.ibr-paper-sheet.preset-emerald table.usl th{background:#065f46 !important;color:#ffffff !important;border-color:#022c22 !important}
.ibr-paper-sheet.preset-emerald table.usl td{border-color:#a7f3d0 !important;color:#0f172a !important}
.ibr-paper-sheet.preset-emerald table.usl tbody tr:nth-child(odd) td{background:#ffffff !important}
.ibr-paper-sheet.preset-emerald table.usl tbody tr:nth-child(even) td{background:#ecfdf5 !important}
/* Paper Preset 4: Pure Black & White Paper (أبيض وأسود ورقي صافي للطباعة الرسمية) */
.ibr-paper-sheet.preset-bw{border:3px solid #000 !important}
.ibr-paper-sheet.preset-bw table.usl th,.ibr-paper-sheet.preset-bw table.usl td{background:#ffffff !important;color:#000000 !important;border:2px solid #000000 !important}
.ibr-paper-sheet.preset-bw table.usl th{border-bottom:3.2px solid #000000 !important}
.ibr-paper-sheet.preset-bw .usl-cat-pill{background:#fff !important;color:#000 !important;border:1.5px solid #000 !important}
/* Paper Preset 5: Royal Dark Pos-Grid (نمط شاشة أرصدة الحسابات الملكي الداكن) */
.ibr-paper-sheet.preset-royal{background:rgba(15,23,42,.92) !important;color:#f8fafc !important;border-color:rgba(56,189,248,.3) !important}
.ibr-paper-sheet.preset-royal .ibr-paper-hdr{border-bottom-color:rgba(234,179,8,.55)}
.ibr-paper-sheet.preset-royal .ibr-paper-title-box{border-color:#eab308;background:rgba(234,179,8,.08)}
.ibr-paper-sheet.preset-royal .ibr-paper-title-box h2{color:#eab308}
.ibr-paper-sheet.preset-royal .ibr-paper-meta{color:#cbd5e1}
.ibr-paper-sheet.preset-royal table.usl th{background:#0f172a !important;color:#eab308 !important;border-color:#1e293b !important;border-bottom:2.5px solid #eab308 !important}
.ibr-paper-sheet.preset-royal table.usl td{border-color:rgba(56,189,248,.22) !important;color:#f8fafc !important}
.ibr-paper-sheet.preset-royal table.usl tbody tr:nth-child(odd) td{background:#0b1324 !important}
.ibr-paper-sheet.preset-royal table.usl tbody tr:nth-child(even) td{background:#13203b !important}
.ibr-paper-sheet.preset-royal .usl-row-unit{background:#0b1120;color:#f8fafc;border-color:#38bdf8}
.ibr-paper-sheet.preset-royal .usl-cat-pill{background:rgba(56,189,248,.15);color:#7dd3fc;border-color:rgba(56,189,248,.35)}
/* Semantic Colors + Row Hover */
.ibr-paper-sheet:not(.preset-bw):not(.preset-royal) .pos{color:#047857 !important}
.ibr-paper-sheet:not(.preset-bw):not(.preset-royal) .neg{color:#be123c !important}
.ibr-paper-sheet:not(.preset-bw):not(.preset-royal) .warn{color:#b45309 !important}
.ibr-paper-sheet:not(.preset-bw):not(.preset-royal) .inf{color:#0369a1 !important}
.ibr-paper-sheet.preset-royal .pos{color:#34d399 !important}
.ibr-paper-sheet.preset-royal .neg{color:#fb7185 !important}
.ibr-paper-sheet.preset-royal .warn{color:#fbbf24 !important}
.ibr-paper-sheet.preset-royal .inf{color:#38bdf8 !important}
table.usl tbody tr:hover td{background:#e0f2fe !important;color:#0f172a !important}
.ibr-paper-sheet.preset-royal table.usl tbody tr:hover td{background:rgba(56,189,248,.18) !important;color:#ffffff !important}
/* Locked Auditor Cell Review Highlight: Pure Black #000000 BG + Vivid Yellow #facc15 Text (Exact Parity with Account Balances!) */
td.aud{cursor:pointer}
td.aud.usl-audit-mark,
table.usl tbody tr td.aud.usl-audit-mark,
table.usl tbody tr:hover td.aud.usl-audit-mark,
.ibr-paper-sheet table.usl tbody tr td.aud.usl-audit-mark{
  background:#000000 !important;
  color:#facc15 !important;
  -webkit-text-fill-color:#facc15 !important;
  font-weight:900 !important;
  font-size:1.18rem !important;
  box-shadow:inset 0 0 0 2px #facc15 !important;
}
td.aud.usl-audit-mark *{color:#facc15 !important;-webkit-text-fill-color:#facc15 !important}
/* Analytical Compass & Smart Recommendations Below Table */
.usl-stack{display:flex;flex-direction:column;gap:14px;margin-top:6px}
.usl-sec-hdr{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 14px;background:var(--usl-card);border:2px solid var(--usl-brd);border-radius:12px;margin:8px 0}
.usl-sec-hdr h2{margin:0;font-size:.98rem;font-weight:900;color:var(--usl-ink)}
.usl-grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
@media(max-width:980px){.usl-grid2{grid-template-columns:1fr}}
.usl-panel{background:var(--usl-card);border:2px solid var(--usl-brd);border-radius:14px;padding:12px 14px;box-sizing:border-box}
.usl-panel h3{margin:0 0 10px;font-size:.9rem !important;font-weight:900;display:flex;align-items:center;justify-content:space-between;gap:8px;color:var(--usl-ink)}
.usl-bar-row{margin-bottom:8px;cursor:pointer}
.usl-bar-head{display:flex;justify-content:space-between;font-size:.79rem;font-weight:900;margin-bottom:3px;color:var(--usl-ink)}
.usl-bar-track{height:10px;border-radius:999px;background:rgba(148,163,184,.22);overflow:hidden}
.usl-bar-fill{height:100%;border-radius:999px;transition:width .35s}
.usl-ai-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:8px}
.usl-ai-card{background:var(--usl-card2);border:1.5px solid var(--usl-brd);border-right:4px solid var(--ac,var(--usl-info));border-radius:10px;padding:9px 12px}
.usl-ai-card h4{margin:0 0 4px !important;font-size:.81rem !important;font-weight:900 !important;color:var(--usl-ink)}
.usl-ai-card p{margin:0 !important;font-size:.74rem !important;font-weight:700 !important;color:var(--usl-ink);opacity:.88;line-height:1.55 !important}
.usl-abc{display:inline-block;width:22px;height:22px;line-height:22px;text-align:center;border-radius:6px;font-weight:900;color:#fff;font-size:.74rem}
.usl-abc-A{background:#059669}.usl-abc-B{background:#d97706}.usl-abc-C{background:#64748b}
/* Modals & Context Menu */
.usl-ctx-bg{position:fixed;inset:0;z-index:9998;background:rgba(2,6,23,.5);display:none;align-items:center;justify-content:center;padding:16px}
.usl-ctx-bg.open{display:flex}
.usl-ctx{width:min(360px,92vw);background:var(--usl-card);border:2.5px solid #38bdf8;border-radius:16px;box-shadow:0 20px 55px rgba(0,0,0,.55);padding:10px}
.usl-ctx-hdr{padding:7px 10px;font-size:.86rem;font-weight:900;color:#38bdf8;border-bottom:1.5px solid var(--usl-brd);margin-bottom:6px;display:flex;align-items:center;justify-content:space-between;gap:8px}
.usl-ctx button.act{width:100%;text-align:right;padding:9px 11px;border:1.5px solid transparent;border-radius:10px;background:var(--usl-card2);color:var(--usl-ink);font-family:inherit;font-weight:800;font-size:.83rem;cursor:pointer;display:flex;align-items:center;gap:8px;margin-bottom:5px}
.usl-ctx button.act:hover{background:rgba(2,132,199,.2);border-color:#38bdf8}
.usl-col-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:10px 0}
@media(max-width:650px){.usl-col-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
.usl-col-chk{display:flex;align-items:center;gap:7px;padding:8px 10px;border-radius:10px;border:1.5px solid var(--usl-brd);background:var(--usl-card2);font-size:.82rem;font-weight:800;cursor:pointer;color:var(--usl-ink)}
.usl-col-chk input{width:16px;height:16px;accent-color:#0284c7;cursor:pointer}
.usl-modal-bg{position:fixed;inset:0;z-index:9999;background:rgba(2,6,23,.75);display:none;align-items:center;justify-content:center;padding:14px}
.usl-modal-bg.open{display:flex}
.usl-modal{width:min(1180px,95vw);max-height:90vh;background:var(--usl-card);border:2.5px solid var(--usl-brd);border-radius:16px;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,.55)}
.usl-mhdr{padding:11px 16px;background:var(--usl-card2);border-bottom:2px solid var(--usl-brd);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.usl-mhdr h2{margin:0;font-size:1.02rem;font-weight:900;color:var(--usl-ink)}
.usl-mbody{padding:12px 16px;overflow:auto;flex:1}
.usl-mbody .usl-box{max-height:46vh !important;overflow:auto !important;margin-bottom:0}
.usl-guide{background:var(--usl-card2);border:1.8px solid #38bdf8;border-radius:11px;padding:9px 13px;margin-bottom:10px}
.usl-guide-txt{font-size:.81rem;font-weight:800;line-height:1.6;color:var(--usl-ink)}
.usl-mtabs{display:flex;gap:5px;flex-wrap:wrap;margin-bottom:10px}
.usl-mtab{padding:5px 10px;border-radius:8px;border:1.5px solid var(--usl-brd);background:var(--usl-inp);color:var(--usl-ink);font-family:inherit;font-weight:900;font-size:.78rem;cursor:pointer}
.usl-mtab.on{background:#0284c7;color:#fff;border-color:#7dd3fc}
@media print{
  body *{visibility:hidden}
  #ibr-paper-sheet,#ibr-paper-sheet *{visibility:visible}
  #ibr-paper-sheet{position:absolute;left:0;top:0;width:100%;background:#fff !important;color:#000 !important;border:none !important;box-shadow:none !important;padding:6mm}
  table.usl th,table.usl td{color:#000 !important;background:#fff !important;border:1.4px solid #333 !important;font-size:11px;padding:4px}
}
</style>
</head>
<body class="has-sidebar">
<?php include 'includes/header.php'; ?>
<div class="usl-wrap" id="usl-print-area">

  <!-- Top Header + Filters + Paper Style Presets (Exact Account-Balances Layout) -->
  <div class="ibr-hdr-card no-print">
    <div class="ibr-top-row">
      <h1 class="ibr-title">📦 أرصدة الأصناف والمخازن</h1>
      <div class="ibr-top-search">
        <input type="search" id="usl-search" placeholder="🔎 بحث بالصنف، الفئة، المخزن…">
      </div>
      <div class="usl-actions">
        <button class="usl-btn col" id="usl-cols-btn" style="display:none" aria-hidden="true"></button>
        <button class="usl-btn cur" id="usl-cur-toggle" title="تبديل العملة جنيه ⇄ دولار">جنيه ⇄ $</button>
        <button class="usl-btn" id="usl-reload" title="تحديث الأرصدة">🔄 تحديث</button>
        <button class="usl-btn prt" id="usl-print" title="طباعة الكشف الورقي">🖨️ طباعة</button>
        <button class="usl-btn xls" id="usl-excel" title="تصدير إلى Excel">📊 Excel</button>
        <button class="usl-btn cur" id="usl-wa" title="مشاركة عبر واتساب">💬 واتساب</button>
      </div>
    </div>

    <div class="ibr-filters-grid">
      <div class="ibr-fgrp">
        <label for="usl-cat">📂 الفئات</label>
        <select id="usl-cat"><option value="">كل الفئات</option></select>
      </div>
      <div class="ibr-fgrp">
        <label for="usl-item">📦 الصنف</label>
        <select id="usl-item"><option value="">كل الأصناف</option></select>
      </div>
      <div class="ibr-fgrp">
        <label for="usl-wh">🏭 المخزن</label>
        <select id="usl-wh"><option value="">كل المخازن</option></select>
      </div>
      <div class="ibr-fgrp">
        <label for="usl-unit">⚖️ وحدة العرض</label>
        <select id="usl-unit"><option value="__base">الوحدة الأساسية</option></select>
      </div>
    </div>

    <div class="ibr-row2">
      <div class="ibr-presets-bar">
        <button type="button" class="ibr-preset-btn active" data-ibr-preset="preset-navy">افتراضي 1</button>
        <button type="button" class="ibr-preset-btn" data-ibr-preset="preset-gold">افتراضي 2</button>
        <button type="button" class="ibr-preset-btn" data-ibr-preset="preset-emerald">افتراضي 3</button>
        <button type="button" class="ibr-preset-btn" data-ibr-preset="preset-bw">افتراضي 4</button>
        <button type="button" class="ibr-preset-btn" data-ibr-preset="preset-royal">افتراضي 5</button>
      </div>
      <div class="ibr-dates-bar">
        <div class="ibr-dbox"><label for="usl-from">📅 من</label><input type="date" id="usl-from"></div>
        <div class="ibr-dbox"><label for="usl-to">إلى</label><input type="date" id="usl-to"></div>
        <button class="usl-btn" id="usl-reset" style="height:28px;padding:0 12px;font-size:.72rem;background:linear-gradient(135deg,#0284c7,#0369a1);border-color:#7dd3fc;color:#fff" title="عرض كل الحركات وكل الفترات">📅 الكل</button>
      </div>
    </div>
  </div>

  <!-- Hidden dock placeholders so stock-ledger-ui.js operates cleanly in dedicated 'bal' mode -->
  <div id="usl-footer-dock" class="usl-hidden">
    <div id="usl-tpl-bar"><button id="usl-tpl-new" type="button"></button><div id="usl-tpl-list"></div></div>
    <div id="usl-dock"><button class="usl-dock-btn on" data-rep="bal" type="button"></button></div>
  </div>

  <!-- 7 Valuation & Stock KPI Cards -->
  <div class="usl-kpis no-print" id="usl-kpis"></div>

  <!-- Paper Sheet Table matching Account Balances Report + Docked Column Studio Right Above Columns -->
  <div class="ibr-paper-sheet preset-navy" id="ibr-paper-sheet">
    <div class="ibr-paper-hdr">
      <div class="ibr-paper-meta" id="ibr-hdr-right">نظام السيطرة ERP — تقارير المخازن المعتمدة</div>
      <div class="ibr-paper-title-box">
        <h2>كشف أرصدة وحركة الأصناف والمخازن</h2>
      </div>
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <div class="ibr-paper-meta" id="ibr-hdr-left">التاريخ: <?php echo date('Y-m-d'); ?></div>
        <button type="button" class="usl-btn col no-print" id="ibr-btn-cols" style="height:28px;font-size:.71rem;padding:0 9px" title="التحكم في الأعمدة">⚙️ خصائص الأعمدة</button>
      </div>
    </div>

    <div class="irr-col-studio irr-hide no-print" id="ibr-col-studio">
      <div class="ics-head">
        <span class="ics-head-title">⚙️ تخصيص الأعمدة</span>
        <div class="ics-head-acts">
          <button type="button" class="ics-mini" id="ics-save-all" style="background:#059669;border-color:#34d399;height:23px;padding:0 10px">💾 حفظ نهائي</button>
          <button type="button" class="ics-mini" id="ics-reset-all" style="background:#9f1239;border-color:#fb7185;height:23px;padding:0 8px">↺ افتراضي</button>
          <button type="button" class="ics-mini" id="ics-close" style="background:#475569;border-color:#94a3b8;height:23px;padding:0 8px">✖</button>
        </div>
      </div>
      <div class="ics-row">
        <div class="ics-grp"><span>العمود</span><select id="ics-target"></select></div>
        <div class="ics-grp"><span>الخط</span><button type="button" class="ics-mini" id="ics-font-dec">−</button><span id="ics-font-val">15px</span><button type="button" class="ics-mini" id="ics-font-inc">+</button></div>
        <div class="ics-grp"><span>العرض</span><button type="button" class="ics-mini" id="ics-w-dec">−</button><input type="range" id="ics-width-rng" min="45" max="420" value="115" style="width:56px;height:13px"><span id="ics-width-val">تلقائي</span><button type="button" class="ics-mini" id="ics-w-inc">+</button><button type="button" class="ics-mini" id="ics-w-auto">تلقائي</button></div>
        <div class="ics-grp"><span>الصف</span><select id="ics-row-pad"><option value="5">مضغوط</option><option value="8" selected>متوسط</option><option value="12">واسع</option></select></div>
        <div class="ics-grp"><span>السماكة</span><select id="ics-weight"><option value="">افتراضي</option><option value="900">عريض جداً (900)</option><option value="800">عريض (800)</option><option value="700">متوسط (700)</option><option value="500">عادي (500)</option></select></div>
        <div class="ics-grp"><span>الفاصل الألفي</span><select id="ics-thousands"><option value="1">تفعيل (,)</option><option value="0">بدون</option></select></div>
        <div class="ics-grp"><span>الكسور العشرية</span><select id="ics-decimals"><option value="auto">تلقائي</option><option value="0">0 (صحيح)</option><option value="1">1 (.0)</option><option value="2">2 (.00)</option><option value="3">3 (.000)</option></select></div>
        <div class="ics-grp"><span>ترتيب</span><button type="button" class="ics-mini" id="ics-move-r" title="يمين">▶</button><button type="button" class="ics-mini" id="ics-move-l" title="يسار">◀</button></div>
        <div class="ics-grp"><span>لون العمود</span><input type="color" id="ics-color" value="#0f172a" style="width:19px;height:18px;border:none;padding:0;cursor:pointer;border-radius:4px"><input type="text" id="ics-color-hex" placeholder="#hex" style="width:52px"><button type="button" data-ics-sw="#ffffff" style="width:14px;height:14px;border-radius:50%;background:#ffffff;border:1px solid #64748b;cursor:pointer;padding:0" title="أبيض"></button><button type="button" data-ics-sw="#000000" style="width:14px;height:14px;border-radius:50%;background:#000000;border:1px solid #94a3b8;cursor:pointer;padding:0" title="أسود"></button><button type="button" data-ics-sw="#38bdf8" style="width:14px;height:14px;border-radius:50%;background:#38bdf8;border:none;cursor:pointer;padding:0" title="سماوي"></button><button type="button" data-ics-sw="#10b981" style="width:14px;height:14px;border-radius:50%;background:#10b981;border:none;cursor:pointer;padding:0" title="أخضر"></button><button type="button" data-ics-sw="#f43f5e" style="width:14px;height:14px;border-radius:50%;background:#f43f5e;border:none;cursor:pointer;padding:0" title="أحمر"></button><button type="button" data-ics-sw="#fbbf24" style="width:14px;height:14px;border-radius:50%;background:#fbbf24;border:none;cursor:pointer;padding:0" title="ذهبي"></button><span>خلفية</span><input type="color" id="ics-bg" value="#ffffff" style="width:19px;height:18px;border:none;padding:0;cursor:pointer;border-radius:4px"><button type="button" class="ics-mini" id="ics-clr-reset">مسح</button></div>
      </div>
      <div class="ics-pills" id="ics-pills"></div>
    </div>

    <div id="usl-main-stage">
      <div class="usl-box" id="usl-table-box"><table class="usl" id="usl-table"></table></div>
    </div>
    <div id="usl-visual-stage" class="usl-hidden"></div>
  </div>

  <!-- Analytical Compass & Smart Recommendations Directly Below Table -->
  <div id="usl-compass-below" class="no-print"></div>
</div>

<!-- Hidden Template Modal stub for stock-ledger-ui compatibility -->
<div class="usl-modal-bg" id="usl-tpl-bg">
  <div class="usl-modal" style="width:min(680px,95vw)">
    <div class="usl-mhdr"><h2>نموذج تقرير</h2><div class="usl-actions"><button class="usl-btn cur" id="usl-tpl-save">حفظ</button><button class="usl-btn" id="usl-tpl-close">إغلاق</button></div></div>
    <div class="usl-mbody"><input type="text" id="usl-tpl-name"><select id="usl-tpl-rep"><option value="bal">bal</option></select><select id="usl-tpl-cat"></select><select id="usl-tpl-wh"></select><select id="usl-tpl-item"></select><select id="usl-tpl-unit"></select><select id="usl-tpl-cur"><option value="SDG">SDG</option></select><div id="usl-tpl-cols"></div></div>
  </div>
</div>

<!-- Centered Right-Click Drill-Down Menu -->
<div class="usl-ctx-bg" id="usl-ctx-bg">
  <div class="usl-ctx" id="usl-ctx">
    <div class="usl-ctx-hdr">
      <span id="usl-ctx-hdr">تفاصيل الخلية</span>
      <button class="usl-btn" id="usl-ctx-close" style="height:28px;padding:0 8px;font-size:.74rem">✖</button>
    </div>
    <button class="act" data-act="item_register" style="background:linear-gradient(135deg,#0f766e,#0d9488);color:#ffffff;border-color:#2dd4bf;font-weight:900">📑 سجل الأصناف (فتح سجل حركة الصنف)</button>
    <button class="act" data-act="drill">🔍 فتح كشف الحركة التفصيلي</button>
    <button class="act" data-act="available">✅ تحليل المتاح (الفعلي − المحجوز)</button>
    <button class="act" data-act="reserved">🔒 كشف المحجوز وقيد التسليم</button>
    <button class="act" data-act="pending_in">🚚 كشف قيد الاستلام من الموردين</button>
    <button class="act" data-act="actual">📦 كشف حركة الرصيد الفعلي</button>
    <button class="act" data-act="item_all">🌐 قيمة وحركة الصنف في كل المخازن</button>
    <button class="act" data-act="wh_all">🏭 تقييم هذا المخزن بالكامل</button>
  </div>
</div>

<!-- Column Show/Hide Customizer Modal -->
<div class="usl-modal-bg" id="usl-cols-bg">
  <div class="usl-modal" style="width:min(640px,94vw)">
    <div class="usl-mhdr">
      <h2>⚙️ التحكم في أعمدة التقرير (إظهار / إخفاء الأعمدة)</h2>
      <div class="usl-actions">
        <button class="usl-btn pri" id="usl-cols-save">💾 حفظ التعديلات</button>
        <button class="usl-btn cur" id="usl-cols-all">✅ إظهار الكل</button>
        <button class="usl-btn" id="usl-cols-close">✖ إغلاق</button>
      </div>
    </div>
    <div class="usl-mbody">
      <div id="usl-cols-status" style="font-size:.82rem;font-weight:900;color:var(--usl-pos);margin-bottom:6px;display:none"></div>
      <div class="usl-col-grid" id="usl-col-grid"></div>
    </div>
  </div>
</div>

<!-- Drill-Down Modal + Smart Guide -->
<div class="usl-modal-bg" id="usl-modal-bg">
  <div class="usl-modal">
    <div class="usl-mhdr">
      <h2 id="usl-mtitle">كشف الحركة التفصيلي</h2>
      <div class="usl-actions">
        <button class="usl-btn prt" id="usl-m-print">🖨️ طباعة الكشف</button>
        <button class="usl-btn xls" id="usl-m-xls">📊 Excel</button>
        <button class="usl-btn cur" id="usl-m-wa">💬 واتساب</button>
        <button class="usl-btn" id="usl-m-close">✖ إغلاق</button>
      </div>
    </div>
    <div class="usl-mbody">
      <div class="usl-mtabs" id="usl-mtabs">
        <button class="usl-mtab" data-m="all">الكل</button>
        <button class="usl-mtab" data-m="actual">الفعلي</button>
        <button class="usl-mtab" data-m="in">الوارد</button>
        <button class="usl-mtab" data-m="out">الصادر</button>
        <button class="usl-mtab" data-m="reserved">المحجوز</button>
        <button class="usl-mtab" data-m="pending_in">قيد الاستلام</button>
        <button class="usl-mtab" data-m="available">المتاح</button>
      </div>
      <div class="usl-kpis" id="usl-m-kpis"></div>
      <div class="usl-box"><table class="usl" id="usl-m-table"></table></div>
    </div>
  </div>
</div>

<script>
(function initIbrPaperPresets() {
    var sheet = document.getElementById('ibr-paper-sheet');
    var btns = document.querySelectorAll('[data-ibr-preset]');
    var saved = localStorage.getItem('ibr_paper_preset_v1') || 'preset-navy';
    function applyPreset(p, persist) {
        if (!sheet) return;
        ['preset-navy', 'preset-gold', 'preset-emerald', 'preset-bw', 'preset-royal'].forEach(function(c) { sheet.classList.remove(c); });
        sheet.classList.add(p);
        btns.forEach(function(b) { b.classList.toggle('active', b.getAttribute('data-ibr-preset') === p); });
        try { localStorage.setItem('ibr_paper_preset_v1', p); } catch (e) {}
        if (persist !== false && typeof window.persistReportPreset === 'function') {
            window.persistReportPreset('ibr_paper_preset_v1', p);
        }
    }
    applyPreset(saved, false);
    btns.forEach(function(b) {
        b.addEventListener('click', function() { applyPreset(b.getAttribute('data-ibr-preset'), true); });
    });
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof window.hydrateReportPreset === 'function') {
            window.hydrateReportPreset('ibr_paper_preset_v1', applyPreset);
        }
    });
    function syncPaperMeta() {
        var whSel = document.getElementById('usl-wh');
        var catSel = document.getElementById('usl-cat');
        var fD = document.getElementById('usl-from')?.value || '';
        var tD = document.getElementById('usl-to')?.value || '';
        var whTxt = whSel && whSel.selectedIndex > 0 ? whSel.options[whSel.selectedIndex].text : 'كل المخازن';
        var catTxt = catSel && catSel.selectedIndex > 0 ? catSel.options[catSel.selectedIndex].text : 'كل الفئات';
        var rEl = document.getElementById('ibr-hdr-right');
        var lEl = document.getElementById('ibr-hdr-left');
        if (rEl) rEl.textContent = 'المخزن: ' + whTxt + ' | الفئة: ' + catTxt;
        if (lEl) lEl.textContent = (fD || tD) ? ('الفترة: ' + (fD || 'البداية') + ' إلى ' + (tD || 'اليوم')) : ('كل الفترات — ' + new Date().toISOString().slice(0, 10));
    }
    function fitFilterFont(el) {
        if (!el || el.tagName !== 'SELECT') return;
        var txt = el.selectedIndex >= 0 && el.options[el.selectedIndex] ? el.options[el.selectedIndex].text : '';
        var len = txt.trim().length;
        el.style.fontSize = len > 28 ? '10px' : (len > 20 ? '11px' : (len > 13 ? '12px' : '12.8px'));
    }
    ['usl-wh', 'usl-cat', 'usl-item', 'usl-unit', 'usl-from', 'usl-to'].forEach(function(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('change', function() { syncPaperMeta(); fitFilterFont(el); });
        fitFilterFont(el);
    });
    setTimeout(function() { ['usl-wh', 'usl-cat', 'usl-item', 'usl-unit'].forEach(function(id) { fitFilterFont(document.getElementById(id)); }); }, 900);
})();
</script>
<script src="js/item-register-studio.js?v=<?php echo file_exists('js/item-register-studio.js') ? filemtime('js/item-register-studio.js') : time(); ?>"></script>
<script src="js/stock-ledger-ui.js?v=<?php echo file_exists('js/stock-ledger-ui.js') ? filemtime('js/stock-ledger-ui.js') : time(); ?>"></script>
<script defer src="js/localforage.min.js"></script>
<script defer src="js/app.js?v=<?php echo file_exists('js/app.js') ? filemtime('js/app.js') : 1; ?>"></script>
</body>
</html>
