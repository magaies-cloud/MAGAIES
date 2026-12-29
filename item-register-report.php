<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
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
<title>سجل الأصناف | السيطرة ERP</title>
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
.irr-wrap{padding:8px 12px 32px;font-family:'Cairo','Tajawal',sans-serif;color:var(--gl-ink);min-height:100vh}
/* General Ledger Compact Header Launcher Card */
.irr-hdr-card{background:var(--gl-hdr);border:1.4px solid var(--gl-brd);border-radius:10px;padding:6px 10px;margin-bottom:6px;box-shadow:0 5px 15px rgba(0,0,0,.2)}
:root.light-theme .irr-hdr-card{box-shadow:0 3px 10px rgba(15,23,42,.06);border-color:#94a3b8}
.irr-top-bar{display:flex;align-items:center;justify-content:space-between;gap:7px;flex-wrap:wrap;padding-bottom:4px;margin-bottom:5px;border-bottom:1px solid rgba(148,163,184,.18)}
.irr-title{margin:0;font-size:.78rem;font-weight:900;color:var(--gl-ink);display:flex;align-items:center;gap:4px;white-space:nowrap}
.irr-top-search{flex:1 1 220px;max-width:360px;min-width:160px}
.irr-top-search input{height:31px;width:100%;padding:2px 10px;border-radius:7px;border:1.3px solid rgba(250,204,21,.48);background:var(--gl-inp);color:var(--gl-gold);font-family:'Cairo','Tajawal',sans-serif;font-size:.70rem;font-weight:800;text-align:center;box-sizing:border-box;outline:none}
.irr-top-search input::placeholder{text-align:center;font-size:.66rem}
:root.light-theme .irr-top-search input{color:#9a3412;border-color:#d97706;background:#fff}
.irr-actions{display:flex;gap:4px;flex-wrap:wrap;align-items:center}
.irr-btn{height:25px;padding:0 8px;border-radius:6px;border:1.2px solid var(--gl-brd);background:var(--gl-card2);color:var(--gl-ink);font-family:'Cairo','Tajawal',sans-serif;font-weight:800;font-size:.66rem;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:3px;transition:.14s;white-space:nowrap}
.irr-btn:hover{transform:translateY(-1px);border-color:#ffd700}
.irr-btn.col{background:linear-gradient(135deg,#1e3a8a,#0f172a);border-color:#38bdf8;color:#fff}
.irr-btn.cur{background:linear-gradient(135deg,#059669,#047857);border-color:#34d399;color:#fff}
.irr-btn.prt{background:linear-gradient(135deg,#0284c7,#0369a1);border-color:#7dd3fc;color:#fff}
.irr-btn.xls{background:linear-gradient(135deg,#0d9488,#0f766e);border-color:#5eead4;color:#fff}
.irr-btn.wa{background:linear-gradient(135deg,#16a34a,#15803d);border-color:#86efac;color:#fff}
.irr-btn.ai{background:linear-gradient(135deg,#7c3aed,#5b21b6);border-color:#c4b5fd;color:#fff}
.irr-btn.all-btn{background:linear-gradient(135deg,#d97706,#b45309);border-color:#fde047;color:#fff;width:100%;height:28px;font-size:.69rem}
/* Refined 2-Row Executive Filter & Preset Layout */
.irr-filters-r1{display:grid;grid-template-columns:1.1fr 1.65fr 1.25fr 1fr 1fr;gap:8px;align-items:end;margin-bottom:7px}
@media(max-width:860px){.irr-filters-r1{grid-template-columns:repeat(2,minmax(0,1fr))}}
.irr-fgrp{display:flex;flex-direction:column;gap:3px;min-width:0}
.irr-fgrp label{font-size:.66rem;font-weight:800;color:var(--gl-lbl);display:flex;align-items:center;justify-content:center;gap:3px;white-space:nowrap;text-align:center}
.irr-inp{height:40px;width:100%;padding:0 10px;line-height:normal;border-radius:8px;border:1.5px solid rgba(148,163,184,.55);background:var(--gl-inp);color:var(--gl-ink);font-family:'Cairo','Tajawal',sans-serif;font-size:.78rem;font-weight:800;box-sizing:border-box;outline:none;transition:.15s;text-align:center;text-align-last:center}
.irr-inp::placeholder{text-align:center;font-size:.74rem}
.irr-inp option{text-align:center;font-size:.80rem;font-weight:800}
.irr-inp:focus{border-color:#fb923c;box-shadow:0 0 0 2px rgba(251,146,60,.22)}
#irr-item,#irr-search{color:var(--gl-gold);border-color:rgba(250,204,21,.5)}
:root.light-theme .irr-inp{border-color:#64748b;color:#000000;background:#ffffff}
:root.light-theme #irr-item,:root.light-theme #irr-search{color:#9a3412;border-color:#d97706}
/* Row 2: Default 1..5 Presets + Date From/To + All Button */
.irr-row2{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;padding:4px 7px;border-radius:8px;background:rgba(9,15,31,.45);border:1px solid rgba(56,189,248,.22)}
:root.light-theme .irr-row2{background:#f1f5f9;border-color:#cbd5e1}
.irr-presets{display:flex;gap:4px;align-items:center;flex-wrap:wrap}
.irr-pbtn{height:28px;padding:0 10px;border-radius:6px;border:1px solid rgba(148,163,184,.38);background:rgba(255,255,255,.06);color:#f8fafc;font-family:inherit;font-size:.69rem;font-weight:800;cursor:pointer;transition:.14s;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap}
:root.light-theme .irr-pbtn{background:#ffffff;color:#1e293b;border-color:#cbd5e1}
.irr-pbtn.active{background:linear-gradient(135deg,#eab308,#ca8a04) !important;color:#000000 !important;border-color:#fef08a !important;box-shadow:0 1px 6px rgba(234,179,8,.38)}
.irr-dates-bar{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.irr-dbox{display:inline-flex;align-items:center;gap:4px}
.irr-dbox label{font-size:.66rem;font-weight:800;color:var(--gl-lbl);white-space:nowrap}
.irr-dbox input[type="date"]{height:28px;padding:1px 6px;border-radius:6px;border:1.2px solid rgba(148,163,184,.45);background:var(--gl-inp);color:var(--gl-ink);font-family:'Cairo','Tajawal',sans-serif;font-size:.73rem;font-weight:800;text-align:center;outline:none;width:126px}
:root.light-theme .irr-dbox input[type="date"]{background:#ffffff;color:#000000;border-color:#64748b}
.irr-btn.all-btn{width:auto;height:28px;padding:0 12px;font-size:.72rem}
/* 7 Refined Compact 3D Glass Capsules */
.irr-kpis{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:5px;margin-bottom:8px}
@media(max-width:860px){.irr-kpis{grid-template-columns:repeat(auto-fit,minmax(120px,1fr))}}
.irr-cap{position:relative;overflow:hidden;border-radius:9px;padding:5px 7px;border:1.4px solid var(--cb,#38bdf8);background:var(--cbg,linear-gradient(135deg,#0f172a,#1e293b));color:#ffffff;cursor:pointer;transition:transform .15s,box-shadow .15s;box-shadow:0 3px 10px rgba(0,0,0,.2);min-width:0;text-align:center}
.irr-cap:hover{transform:translateY(-1px);border-color:#fde047 !important}
.irr-cap.active-mode{outline:2px solid #fde047;transform:translateY(-1px)}
.irr-cap .cl{font-size:.64rem;font-weight:800;opacity:.92;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.irr-cap .cv{font-size:.86rem;font-weight:900;font-family:'Outfit','Cairo',sans-serif;display:block;margin-top:2px;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.irr-cap .cs{font-size:.60rem;font-weight:700;opacity:.84;display:block;margin-top:1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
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
/* Sleek Executive Inline Column Studio */
.irr-hide{display:none !important}
.irr-col-studio{background:linear-gradient(180deg,rgba(15,23,42,.97),rgba(11,18,34,.99));border:1.5px solid rgba(56,189,248,.45);border-radius:12px;padding:12px 14px;margin-bottom:12px;color:#f1f5f9;box-shadow:0 8px 24px rgba(0,0,0,.24)}
:root.light-theme .irr-col-studio,.irr-sheet:not(.preset-gl) .irr-col-studio{background:linear-gradient(180deg,#ffffff,#f8fafc);color:#0f172a;border-color:#94a3b8;box-shadow:0 4px 14px rgba(15,23,42,.1)}
.ics-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding-bottom:8px;margin-bottom:10px;border-bottom:1.5px solid rgba(148,163,184,.25);flex-wrap:wrap}
.ics-head-title{font-size:.92rem;font-weight:900;color:#38bdf8;display:inline-flex;align-items:center;gap:6px}
:root.light-theme .ics-head-title,.irr-sheet:not(.preset-gl) .ics-head-title{color:#0369a1}
.ics-head-acts{display:inline-flex;align-items:center;gap:8px;flex-wrap:wrap}
.ics-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:10px}
.ics-grp{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:rgba(255,255,255,.06);border:1.5px solid rgba(148,163,184,.3);border-radius:8px;padding:4px 10px;font-size:.82rem;font-weight:800;min-height:34px;box-sizing:border-box;white-space:nowrap;flex:0 0 auto}
:root.light-theme .ics-grp,.irr-sheet:not(.preset-gl) .ics-grp{background:#f1f5f9;border-color:#cbd5e1;color:#0f172a}
.ics-grp>span:first-child{opacity:.88;font-size:.80rem;font-weight:900}
.ics-grp select,.ics-grp input[type="text"]{height:26px;border-radius:6px;border:1px solid rgba(100,116,139,.45);background:#0b1324;color:#f8fafc;font-family:inherit;font-size:.80rem;font-weight:800;padding:0 8px;text-align:center;text-align-last:center;outline:none}
:root.light-theme .ics-grp select,.irr-sheet:not(.preset-gl) .ics-grp select,:root.light-theme .ics-grp input[type="text"],.irr-sheet:not(.preset-gl) .ics-grp input[type="text"]{background:#ffffff;color:#0f172a;border-color:#94a3b8}
.ics-mini{height:26px;min-width:26px;padding:0 9px;border-radius:6px;border:1px solid rgba(56,189,248,.5);background:#1e3a8a;color:#fff;font-family:inherit;font-size:.78rem;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;transition:.14s;white-space:nowrap}
.ics-mini:hover{filter:brightness(1.12)}
.irr-sheet:not(.preset-gl) .ics-mini{background:#0284c7;border-color:#0369a1}
.ics-mini:disabled{opacity:.35;cursor:not-allowed}
.ics-pills{display:flex;flex-wrap:wrap;gap:8px;padding-top:10px;border-top:1.5px dashed rgba(148,163,184,.3);align-items:center}
.ics-pill{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:34px;padding:5px 13px;border-radius:8px;border:1.5px solid rgba(148,163,184,.4);background:rgba(255,255,255,.06);color:inherit;font-family:inherit;font-size:.86rem;font-weight:900;cursor:pointer;opacity:.62;transition:.14s;white-space:nowrap;overflow:visible;flex:0 0 auto;line-height:1.2}
.ics-pill:hover{opacity:.95;transform:translateY(-1px)}
.ics-pill.on{opacity:1;border-color:#10b981;background:rgba(16,185,129,.16)}
.ics-pill.sel{background:#eab308 !important;color:#0f172a !important;border-color:#ca8a04 !important;opacity:1;box-shadow:0 2px 8px rgba(234,179,8,.35)}
.ics-chk{display:inline-block;font-weight:900;font-size:.84rem}
table.irr-tbl th{cursor:pointer}
.irr-ctx-bg{position:fixed;inset:0;z-index:10050;background:rgba(2,6,23,.52);display:none;align-items:center;justify-content:center;padding:16px}
.irr-ctx-bg.open{display:flex}
.irr-ctx{width:min(380px,94vw);background:#0f172a;border:2.5px solid #38bdf8;border-radius:16px;box-shadow:0 22px 58px rgba(0,0,0,.62);padding:12px;color:#f8fafc}
:root.light-theme .irr-ctx{background:#ffffff;color:#0f172a;border-color:#0284c7}
.irr-ctx-hdr{padding:7px 10px;font-size:.90rem;font-weight:900;color:#38bdf8;border-bottom:1.5px solid rgba(148,163,184,.28);margin-bottom:8px;display:flex;align-items:center;justify-content:space-between;gap:8px}
:root.light-theme .irr-ctx-hdr{color:#0369a1}
.irr-ctx a.act,.irr-ctx button.act{width:100%;box-sizing:border-box;text-decoration:none;text-align:right;padding:10px 12px;border:1.5px solid rgba(148,163,184,.28);border-radius:10px;background:rgba(255,255,255,.06);color:inherit;font-family:inherit;font-weight:900;font-size:.86rem;cursor:pointer;display:flex;align-items:center;gap:8px;margin-bottom:6px;transition:.14s}
:root.light-theme .irr-ctx a.act,:root.light-theme .irr-ctx button.act{background:#f1f5f9;border-color:#cbd5e1;color:#0f172a}
.irr-ctx a.act:hover,.irr-ctx button.act:hover{background:rgba(2,132,199,.22);border-color:#38bdf8}
.irr-ctx a.act.pri{background:linear-gradient(135deg,#0f766e,#0d9488) !important;color:#ffffff !important;border-color:#2dd4bf !important}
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

  <!-- Compact Top Filter Launcher -->
  <div class="irr-hdr-card no-print">
    <div class="irr-top-bar">
      <h1 class="irr-title">📑 سجل الأصناف</h1>
      <div class="irr-top-search">
        <input type="search" id="irr-search" placeholder="🔎 بحث بالصنف، الفاتورة، الإذن…">
      </div>
      <div class="irr-actions">
        <button type="button" class="irr-btn cur" id="irr-btn-cur">💱 جنيه ⇄ $</button>
        <button type="button" class="irr-btn" id="irr-btn-reload">🔄 تحديث</button>
        <button type="button" class="irr-btn prt" id="irr-btn-print">🖨️ طباعة</button>
        <button type="button" class="irr-btn xls" id="irr-btn-xls">📊 Excel</button>
        <button type="button" class="irr-btn wa" id="irr-btn-wa">💬 واتساب</button>
      </div>
    </div>

    <div class="irr-filters-r1">
      <div class="irr-fgrp">
        <label for="irr-cat">📂 الفئات</label>
        <select class="irr-inp" id="irr-cat"><option value="">كل الفئات</option></select>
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
        <label for="irr-mode">📌 الحركة</label>
        <select class="irr-inp" id="irr-mode">
          <option value="actual" selected>الرصيد الفعلي (وارد وصادر)</option>
          <option value="all">كل الحركات (شامل المعلق)</option>
          <option value="available">المتاح</option>
          <option value="reserved">المحجوز</option>
          <option value="pending_in">قيد الاستلام</option>
          <option value="in">الوارد فقط</option>
          <option value="out">الصادر فقط</option>
        </select>
      </div>
    </div>

    <div class="irr-row2">
      <div class="irr-presets">
        <button type="button" class="irr-pbtn active" data-preset="preset-gl">افتراضي 1</button>
        <button type="button" class="irr-pbtn" data-preset="preset-navy">افتراضي 2</button>
        <button type="button" class="irr-pbtn" data-preset="preset-gold">افتراضي 3</button>
        <button type="button" class="irr-pbtn" data-preset="preset-emerald">افتراضي 4</button>
        <button type="button" class="irr-pbtn" data-preset="preset-bw">افتراضي 5</button>
      </div>
      <div class="irr-dates-bar">
        <div class="irr-dbox"><label for="irr-from">📅 من</label><input type="date" id="irr-from"></div>
        <div class="irr-dbox"><label for="irr-to">إلى</label><input type="date" id="irr-to"></div>
        <button type="button" class="irr-btn all-btn" id="irr-btn-all" title="إظهار كل الحركات وكل التواريخ">📅 الكل</button>
      </div>
    </div>
  </div>

  <!-- 7 Bold General-Ledger 3D Glass Capsules -->
  <div class="irr-kpis no-print" id="irr-kpis"></div>

  <!-- Direct Ledger Table with Docked Column Properties Bar Right Above Columns -->
  <div class="irr-sheet preset-gl" id="irr-sheet">
    <div class="irr-sheet-hdr">
      <div class="irr-sheet-meta" id="irr-meta-right">المخزن: كل المخازن | الفئة: كل الفئات</div>
      <div class="irr-sheet-title"><h2 id="irr-sheet-h2">📑 سجل الأصناف</h2></div>
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <span class="irr-sheet-meta" id="irr-meta-left">التاريخ: <?php echo date('Y-m-d'); ?></span>
        <button type="button" class="irr-btn col no-print" id="irr-btn-cols" title="التحكم في الأعمدة">⚙️ خصائص الأعمدة</button>
      </div>
    </div>

    <div class="irr-col-studio irr-hide no-print" id="irr-col-studio">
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
        <div class="ics-grp"><span>العرض</span><button type="button" class="ics-mini" id="ics-w-dec">−</button><input type="range" id="ics-width-rng" min="45" max="420" value="110" style="width:56px;height:13px"><span id="ics-width-val">تلقائي</span><button type="button" class="ics-mini" id="ics-w-inc">+</button><button type="button" class="ics-mini" id="ics-w-auto">تلقائي</button></div>
        <div class="ics-grp"><span>الصف</span><select id="ics-row-pad"><option value="5">مضغوط</option><option value="8" selected>متوسط</option><option value="12">واسع</option></select></div>
        <div class="ics-grp"><span>السماكة</span><select id="ics-weight"><option value="">افتراضي</option><option value="900">عريض جداً (900)</option><option value="800">عريض (800)</option><option value="700">متوسط (700)</option><option value="500">عادي (500)</option></select></div>
        <div class="ics-grp"><span>الفاصل الألفي</span><select id="ics-thousands"><option value="1">تفعيل (,)</option><option value="0">بدون</option></select></div>
        <div class="ics-grp"><span>الكسور العشرية</span><select id="ics-decimals"><option value="auto">تلقائي</option><option value="0">0 (صحيح)</option><option value="1">1 (.0)</option><option value="2">2 (.00)</option><option value="3">3 (.000)</option></select></div>
        <div class="ics-grp"><span>ترتيب</span><button type="button" class="ics-mini" id="ics-move-r" title="يمين">▶</button><button type="button" class="ics-mini" id="ics-move-l" title="يسار">◀</button></div>
        <div class="ics-grp"><span>لون العمود</span><input type="color" id="ics-color" value="#ffffff" style="width:19px;height:18px;border:none;padding:0;cursor:pointer;border-radius:4px"><input type="text" id="ics-color-hex" placeholder="#hex" style="width:52px"><button type="button" data-ics-sw="#ffffff" style="width:14px;height:14px;border-radius:50%;background:#ffffff;border:1px solid #64748b;cursor:pointer;padding:0" title="أبيض"></button><button type="button" data-ics-sw="#000000" style="width:14px;height:14px;border-radius:50%;background:#000000;border:1px solid #94a3b8;cursor:pointer;padding:0" title="أسود"></button><button type="button" data-ics-sw="#38bdf8" style="width:14px;height:14px;border-radius:50%;background:#38bdf8;border:none;cursor:pointer;padding:0" title="سماوي"></button><button type="button" data-ics-sw="#10b981" style="width:14px;height:14px;border-radius:50%;background:#10b981;border:none;cursor:pointer;padding:0" title="أخضر"></button><button type="button" data-ics-sw="#f43f5e" style="width:14px;height:14px;border-radius:50%;background:#f43f5e;border:none;cursor:pointer;padding:0" title="أحمر"></button><button type="button" data-ics-sw="#fbbf24" style="width:14px;height:14px;border-radius:50%;background:#fbbf24;border:none;cursor:pointer;padding:0" title="ذهبي"></button><span>خلفية</span><input type="color" id="ics-bg" value="#0f172a" style="width:19px;height:18px;border:none;padding:0;cursor:pointer;border-radius:4px"><button type="button" class="ics-mini" id="ics-clr-reset">مسح</button></div>
      </div>
      <div class="ics-pills" id="ics-pills"></div>
    </div>

    <div class="irr-tbox">
      <table class="irr-tbl" id="irr-table"></table>
    </div>
  </div>
</div>

<div id="irr-unit-tip" class="no-print" style="display:none;position:fixed;z-index:100020;pointer-events:none;background:linear-gradient(135deg,#0f172a,#1e293b);color:#f8fafc;border:1.8px solid #38bdf8;border-radius:9px;padding:7px 12px;font-size:12.5px;font-weight:900;box-shadow:0 10px 26px rgba(0,0,0,.55);max-width:360px;line-height:1.45;direction:rtl;"></div>
<div class="irr-ctx-bg no-print" id="irr-ctx-bg">
  <div class="irr-ctx" id="irr-ctx">
    <div class="irr-ctx-hdr">
      <span id="irr-ctx-title">📌 خيارات السند</span>
      <button type="button" class="ics-mini" id="irr-ctx-close" style="background:#475569;border-color:#94a3b8">✖</button>
    </div>
    <div id="irr-ctx-body"></div>
  </div>
</div>

<script>
(function () {
  const API = 'api/stock_ledger.php';
  const $ = id => document.getElementById(id);
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  const num = (v, d = 2) => window.IRR_STUDIO && typeof window.IRR_STUDIO.formatNum === 'function' ? window.IRR_STUDIO.formatNum(v, d) : (+v || 0).toLocaleString('en-US', { maximumFractionDigits: d });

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
  window.IRR_BASE_COLS = COLS;

  let ITEMS = [], ITEM_MAP = {}, CATS = [], WH = {}, USD_RATE = 12000, CUR = 'SDG';
  let LAST_DRILL = null, LAST_BAL_TOT = null, AUD_MARKS = new Set(JSON.parse(localStorage.getItem('irr_aud_marks_v1') || '[]'));

  const activeCols = () => (window.IRR_STUDIO ? window.IRR_STUDIO.getOrderedCols(COLS) : COLS).filter(([k]) => !window.IRR_STUDIO || window.IRR_STUDIO.isVisible(k));
  const money = sdg => {
    const v = (+sdg || 0) / (CUR === 'USD' ? (USD_RATE || 12000) : 1);
    return num(v, CUR === 'USD' ? 2 : 0) + (CUR === 'USD' ? ' $' : ' ج.س');
  };

  // Paper / GL Preset Switcher (Persisted Permanently in MySQL + localStorage)
  const sheet = $('irr-sheet');
  const pBtns = document.querySelectorAll('[data-preset]');
  function applyPreset(p, persist) {
    ['preset-gl', 'preset-navy', 'preset-gold', 'preset-emerald', 'preset-bw'].forEach(c => sheet.classList.remove(c));
    sheet.classList.add(p);
    pBtns.forEach(b => b.classList.toggle('active', b.getAttribute('data-preset') === p));
    try { localStorage.setItem('irr_preset_v1', p); } catch (e) {}
    if (persist !== false && typeof window.persistReportPreset === 'function') {
      window.persistReportPreset('irr_preset_v1', p);
    }
  }
  const defPreset = localStorage.getItem('irr_preset_v1') || (document.documentElement.classList.contains('light-theme') ? 'preset-navy' : 'preset-gl');
  applyPreset(defPreset, false);
  pBtns.forEach(b => b.addEventListener('click', () => applyPreset(b.getAttribute('data-preset'), true)));
  document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.hydrateReportPreset === 'function') window.hydrateReportPreset('irr_preset_v1', applyPreset);
  });

  async function callApi(action, params) {
    const qs = new URLSearchParams(Object.assign({ action }, params || {}));
    const tok = localStorage.getItem('magaies_auth_token') || localStorage.getItem('auth_token') || localStorage.getItem('saas_token') || localStorage.getItem('authToken') || '';
    const hdrs = tok ? { 'Authorization': 'Bearer ' + tok, 'X-Auth-Token': tok } : {};
    const r = await fetch(API + '?' + qs.toString(), { cache: 'no-store', headers: hdrs });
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

  function normUnitKey(s) {
    return String(s || '').trim().toLowerCase().replace(/[\u064b-\u065f\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/^الطن/, 'طن');
  }

  function resolveUnitForItem(itemId) {
    const chosen = $('irr-unit').value;
    const it = ITEM_MAP[String(itemId)];
    const baseName = (it && it.baseUnit) || 'وحدة';
    if (!it || !chosen || chosen === '__base' || normUnitKey(chosen) === normUnitKey(baseName)) return { name: baseName, factor: 1 };
    const ck = normUnitKey(chosen);
    const u = (it.units || []).find(x => x.name === chosen || normUnitKey(x.name) === ck);
    if (!u || !(u.factor > 0)) return { name: baseName, factor: 1 };
    return { name: u.name, factor: +u.factor };
  }

  function allUnitsTipText(itemId, baseQty, activeQty, activeUnitName, origQty, origUnit) {
    const bq = Math.abs(+baseQty || 0);
    const it = ITEM_MAP[String(itemId)];
    const chunks = [];
    if (origUnit && normUnitKey(origUnit) !== normUnitKey(activeUnitName) && Math.abs(+origQty || 0) > 1e-6) {
      chunks.push(`أصل السند: ${num(Math.abs(+origQty || 0), 2)} ${origUnit}`);
    }
    if (it && it.units && it.units.length >= 2 && bq > 1e-6) {
      const ak = normUnitKey(activeUnitName);
      const parts = it.units.filter(u => u.factor > 0 && normUnitKey(u.name) !== ak).map(u => `${num(bq / u.factor, 2)} ${u.name}`);
      if (parts.length) chunks.push(`⚖️ معادل (${num(Math.abs(+activeQty || 0), 2)} ${activeUnitName}): ${parts.join(' • ')}`);
    }
    return chunks.join(' | ');
  }

  function docUrl(mvType, invNo, permNo, itemName) {
    const rawInv = String(invNo || '').trim();
    const rawPerm = String(permNo || '').trim();
    const hasInv = rawInv && rawInv !== '—';
    const hasPerm = rawPerm && rawPerm !== '—';
    if (mvType === 'opening') {
      return itemName ? `inventory.php?search=${encodeURIComponent(String(itemName).trim())}` : 'inventory.php';
    }
    if (!hasInv && !hasPerm) return '';
    const encInv = encodeURIComponent(hasInv ? rawInv : rawPerm);
    const encPerm = encodeURIComponent(hasPerm ? rawPerm : rawInv);
    const up = (hasInv ? rawInv : rawPerm).toUpperCase();
    if (mvType === 'grn' || mvType === 'pending_in') return `smart-logistics.php?mode=purchases&inv=${encInv}&doc=${encPerm}`;
    if (mvType === 'purchase') return `purchase.php?inv=${encInv}`;
    if (mvType === 'pur_return') return `purchase-return.php?search=${encInv}`;
    if (mvType === 'gdn' || mvType === 'reserved') return `smart-logistics.php?mode=sales&inv=${encInv}&doc=${encPerm}`;
    if (mvType === 'sale') return `direct-sales.php?inv=${encInv}`;
    if (mvType === 'sale_return') return `sales-return.php?search=${encInv}`;
    if (mvType === 'transfer_in' || mvType === 'transfer_out') return `warehouse-transfer.php?search=${encInv}`;
    if (mvType === 'adjustment') return `stock-adjustment.php?search=${encInv}`;
    if (up.startsWith('GRN') || up.startsWith('Z')) return `smart-logistics.php?mode=purchases&inv=${encInv}&doc=${encPerm}`;
    if (up.startsWith('P')) return `purchase.php?inv=${encInv}`;
    if (up.startsWith('DLV') || up.startsWith('GDN')) return `smart-logistics.php?mode=sales&inv=${encInv}&doc=${encPerm}`;
    if (up.startsWith('S') || up.startsWith('INV')) return `direct-sales.php?inv=${encInv}`;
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
    if ($('irr-guide')) $('irr-guide').innerHTML = `<span>🧠 ${esc(dr.guide_text || '')}</span>`;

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

    const ordVis = activeCols();
    const ths = ordVis.map(([k, lbl]) => `<th data-col="${k}" title="اضغط لتحديد هذا العمود وتنسيق عرضه وخطه ولونه">${esc(lbl)}</th>`).join('');
    let sumIn = 0, sumOut = 0, sumVal = 0;
    let runAcc = !q ? ((+dr.totals.opening_base || 0) / (uSample.factor || 1)) : 0;
    let runAccBase = !q ? (+dr.totals.opening_base || 0) : 0;
    let lastRun = runAcc;

    let openRow = '';
    if (($('irr-from').value || Math.abs(+dr.totals.opening_base || 0) > 0.0001) && !q) {
      const opU = (+dr.totals.opening_base || 0) / (uSample.factor || 1);
      const opMap = {
        seq: `<td data-col="seq">0</td>`,
        date: `<td data-col="date"><b>${esc($('irr-from').value || 'افتتاحي')}</b></td>`,
        item: `<td data-col="item" class="t"><b>رصيد سابق مرحّل قبل الفترة</b></td>`,
        wh: `<td data-col="wh">${esc(whTxt)}</td>`,
        type: `<td data-col="type"><span class="mv-pill mv-pend">رصيد افتتاحي</span></td>`,
        inv: `<td data-col="inv">—</td>`, perm: `<td data-col="perm">—</td>`,
        unit: `<td data-col="unit"><b>${esc(uSample.name)}</b></td>`,
        in: `<td data-col="in" class="num">—</td>`, out: `<td data-col="out" class="num">—</td>`,
        bal: `<td data-col="bal" class="num aud c-bal" data-ak="open_bal">${num(opU)}</td>`,
        val: `<td data-col="val" class="num">—</td>`, party: `<td data-col="party">—</td>`,
        notes: `<td data-col="notes" class="t">رصيد ما قبل تاريخ البداية</td>`
      };
      openRow = `<tr>${ordVis.map(([k]) => opMap[k] || '<td>—</td>').join('')}</tr>`;
    }

    const bodyRows = mvs.map((m, idx) => {
      const ui = resolveUnitForItem(m.item_id);
      const qb = (+m.qty_base || 0) / ui.factor;
      const isPend = m.bucket === 'pending_in', isRes = m.bucket === 'reserved';
      const inQ = qb > 0 ? qb : 0, outQ = qb < 0 ? Math.abs(qb) : 0;
      sumIn += inQ; sumOut += outQ;
      const valSdg = +m.calc_value || +m.line_value || 0;
      sumVal += valSdg;
      runAccBase = +(runAccBase + (+m.qty_base || 0)).toFixed(4);
      runAcc = +(runAcc + inQ - outQ).toFixed(4);
      const runBase = runAccBase;
      const runQ = runAcc;
      lastRun = runQ;

      const invNo = m.parent_no ? m.parent_no : (m.doc_no || '—');
      const permNo = m.parent_no ? (m.doc_no || '—') : (m.mv_type === 'grn' || m.mv_type === 'gdn' || m.mv_type === 'adjustment' ? (m.doc_no || '—') : '—');
      const itemDispName = m.item_name || (ITEM_MAP[m.item_id] && ITEM_MAP[m.item_id].name) || m.item_id;
      const link = docUrl(m.mv_type, invNo, permNo, itemDispName);
      const invLink = (m.mv_type === 'grn') ? (invNo && invNo !== '—' ? `purchase.php?inv=${encodeURIComponent(invNo)}` : link)
        : (m.mv_type === 'gdn' ? (invNo && invNo !== '—' ? `direct-sales.php?inv=${encodeURIComponent(invNo)}` : link) : link);
      const pillCls = isRes ? 'mv-res' : (isPend ? 'mv-pend' : (inQ > 0 ? 'mv-in' : 'mv-out'));
      const rk = `${m.id || idx}`;
      const autoNote = inQ > 0 ? `وارد ${num(inQ)} ${ui.name}` : `صادر/حجز ${num(outQ)} ${ui.name}`;
      const absBase = Math.abs(+m.qty_base || 0);
      const inTip = inQ > 0 ? allUnitsTipText(m.item_id, absBase, inQ, ui.name, m.qty, m.unit) : '';
      const outTip = outQ > 0 ? allUnitsTipText(m.item_id, absBase, outQ, ui.name, m.qty, m.unit) : '';
      const balTip = Math.abs(runBase) > 1e-6 ? allUnitsTipText(m.item_id, Math.abs(runBase), runQ, ui.name, 0, '') : '';
      const unitTip = inTip || outTip;
      const cellMap = {
        seq: `<td data-col="seq" class="num">${idx + 1}</td>`,
        date: `<td data-col="date" class="num">${esc(m.mv_date || '—')}</td>`,
        item: `<td data-col="item" class="t"><b>${esc(itemDispName)}</b></td>`,
        wh: `<td data-col="wh"><b>${esc(m.warehouse_name || '—')}</b></td>`,
        type: `<td data-col="type"><span class="mv-pill ${pillCls}">${esc(TYPE_LABELS[m.mv_type] || m.mv_type)}</span></td>`,
        inv: `<td data-col="inv" class="num">${invLink ? `<a class="doc-lnk c-gold" href="${esc(invLink)}" target="_blank" title="فتح الفاتورة الأصلية">${esc(invNo)}</a>` : `<span class="c-gold">${esc(invNo)}</span>`}</td>`,
        perm: `<td data-col="perm" class="num">${permNo !== '—' && link ? `<a class="doc-lnk" href="${esc(link)}" target="_blank" title="فتح أصل الإذن مباشرة">${esc(permNo)}</a>` : esc(permNo)}</td>`,
        unit: `<td data-col="unit"${unitTip ? ` data-utip="${esc(unitTip)}"` : ''}><b>${esc(ui.name)}</b></td>`,
        in: `<td data-col="in" class="num aud c-in${AUD_MARKS.has(rk + '_in') ? ' irr-aud-on' : ''}" data-ak="${rk}_in"${inTip ? ` data-utip="${esc(inTip)}"` : ''}>${inQ > 0 ? '+' + num(inQ) : '—'}</td>`,
        out: `<td data-col="out" class="num aud c-out${AUD_MARKS.has(rk + '_out') ? ' irr-aud-on' : ''}" data-ak="${rk}_out"${outTip ? ` data-utip="${esc(outTip)}"` : ''}>${outQ > 0 ? '−' + num(outQ) : '—'}</td>`,
        bal: `<td data-col="bal" class="num aud c-bal${AUD_MARKS.has(rk + '_bal') ? ' irr-aud-on' : ''}" data-ak="${rk}_bal"${balTip ? ` data-utip="${esc(balTip)}"` : ''}>${num(runQ)}</td>`,
        val: `<td data-col="val" class="num aud${AUD_MARKS.has(rk + '_val') ? ' irr-aud-on' : ''}" data-ak="${rk}_val">${money(valSdg)}</td>`,
        party: `<td data-col="party" class="t">${esc(m.party || '—')}</td>`,
        notes: `<td data-col="notes" class="t">${esc(m.notes ? m.notes : autoNote)}</td>`
      };
      const docLbl = `${TYPE_LABELS[m.mv_type] || m.mv_type} (${permNo !== '—' ? permNo : invNo})`;
      const rowExplain = `حركة رقم ${idx + 1} بتاريخ ${m.mv_date || '—'} لصنف (${itemDispName}) في (${m.warehouse_name || '—'}): نوع الحركة (${TYPE_LABELS[m.mv_type] || m.mv_type})، سند (${permNo !== '—' ? permNo : invNo})، ${inQ > 0 ? 'وارد +' + num(inQ) : 'صادر −' + num(outQ)} ${ui.name}، ليصبح الرصيد التراكمي ${num(runQ)} ${ui.name} بقيمة ${money(valSdg)}، الطرف (${m.party || 'غير محدد'}).`;
      const fallbackUrl = link || (m.mv_type === 'grn' || m.mv_type === 'pending_in' ? 'smart-logistics.php?mode=purchases' : (m.mv_type === 'gdn' || m.mv_type === 'reserved' ? 'smart-logistics.php?mode=sales' : `inventory.php?search=${encodeURIComponent(itemDispName)}`));
      return `<tr data-row-idx="${idx}" data-doc-url="${esc(fallbackUrl)}" data-inv-url="${esc(invLink || '')}" data-doc-lbl="${esc(docLbl)}" data-inv-no="${esc(invNo)}" data-item-id="${esc(m.item_id || '')}" data-item-name="${esc(itemDispName)}" data-wh-id="${esc(m.warehouse_id || '')}" data-explain="${esc(rowExplain)}" data-utip-all="${esc(unitTip || balTip || '')}" style="cursor:context-menu" title="كليك يمين في أي مكان بالسطر للخيارات والانتقال إلى أصل السند">${ordVis.map(([k]) => cellMap[k] || '<td>—</td>').join('')}</tr>`;
    }).join('');

    const visCols = ordVis.map(([k]) => k);
    const fCells = visCols.map((k, i) => {
      if (i === 0) return `<td data-col="${k}">Σ</td>`;
      if (i === 1) return `<td data-col="${k}" class="t">الإجمالي الصافي (${mvs.length} حركة)</td>`;
      if (k === 'in') return `<td data-col="in" class="num aud c-in" data-ak="tot_in">+${num(sumIn)}</td>`;
      if (k === 'out') return `<td data-col="out" class="num aud c-out" data-ak="tot_out">−${num(sumOut)}</td>`;
      if (k === 'bal') return `<td data-col="bal" class="num aud c-bal" data-ak="tot_bal">${num(lastRun)}</td>`;
      if (k === 'val') return `<td data-col="val" class="num aud c-gold" data-ak="tot_val">${money(sumVal)}</td>`;
      return `<td data-col="${k}">—</td>`;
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
        $('irr-cat').innerHTML = `<option value="">كل الفئات (${CATS.length})</option>` + CATS.map(c => `<option value="${esc(c)}">${esc(c)}</option>`).join('');
        $('irr-wh').innerHTML = `<option value="">كل المخازن</option>` + Object.entries(WH).map(([id, n]) => `<option value="${esc(id)}">${esc(n)}</option>`).join('') + '<option value="UNKNOWN">مخزن غير محدد</option>';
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
      if ($('irr-guide')) $('irr-guide').textContent = '⚠️ تعذر تحميل السجل: ' + e.message;
      if ($('irr-table')) $('irr-table').innerHTML = `<tbody><tr><td style="padding:24px;text-align:center;color:#fb7185;font-weight:900">⚠️ تعذر تحميل السجل: ${esc(e && e.message ? e.message : String(e))}</td></tr></tbody>`;
    }
  }

  // Right-Click on any row opens instant context menu with #1 Option = Go directly to Original Document
  const irrCtxBg = $('irr-ctx-bg'), irrCtxBody = $('irr-ctx-body'), irrCtxTitle = $('irr-ctx-title');
  $('irr-ctx-close')?.addEventListener('click', () => irrCtxBg?.classList.remove('open'));
  irrCtxBg?.addEventListener('click', e => { if (e.target === irrCtxBg) irrCtxBg.classList.remove('open'); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') irrCtxBg?.classList.remove('open'); });

  $('irr-table').addEventListener('contextmenu', e => {
    const tr = e.target.closest('tbody tr[data-row-idx]');
    if (!tr) return;
    e.preventDefault();
    e.stopPropagation();
    const url = tr.getAttribute('data-doc-url') || '';
    const docLbl = tr.getAttribute('data-doc-lbl') || 'السند الأصلي';
    const invUrl = tr.getAttribute('data-inv-url') || '';
    const invNo = tr.getAttribute('data-inv-no') || '';
    const itId = tr.getAttribute('data-item-id') || '';
    const itNm = tr.getAttribute('data-item-name') || '';
    const whId = tr.getAttribute('data-wh-id') || '';
    const explain = tr.getAttribute('data-explain') || '';
    const utipAll = tr.getAttribute('data-utip-all') || '';
    if (irrCtxTitle) irrCtxTitle.textContent = `📌 ${itNm || docLbl}`;
    let html = `<a class="act pri" href="${esc(url)}" target="_blank" rel="noopener">📄 الذهاب إلى أصل السند: ${esc(docLbl)}</a>`;
    if (invUrl && invUrl !== url && invNo && invNo !== '—') {
      html += `<a class="act" href="${esc(invUrl)}" target="_blank" rel="noopener">🧾 فتح الفاتورة الأم (${esc(invNo)})</a>`;
    }
    html += `<button type="button" class="act" data-ctx-act="voice" style="width:100%;text-align:right;cursor:pointer;font-family:inherit">🔊 شرح صوتي كامل</button>`;
    html += `<button type="button" class="act" data-ctx-act="text" style="width:100%;text-align:right;cursor:pointer;font-family:inherit">📝 شرح كتابي كامل</button>`;
    html += `<button type="button" class="act" data-ctx-act="guide" style="width:100%;text-align:right;cursor:pointer;font-family:inherit">🧭 المرشد الذكي التفاعلي</button>`;
    html += `<button type="button" class="act" data-ctx-act="ai" style="width:100%;text-align:right;cursor:pointer;font-family:inherit">🤖 التحليل والتنبؤ بالذكاء الاصطناعي</button>`;
    const balQs = new URLSearchParams();
    if (itId) balQs.set('item', itId);
    if (whId && whId !== 'PENDING_RECEIPT' && whId !== 'UNKNOWN') balQs.set('wh', whId);
    html += `<a class="act" href="item-balances-report.php${balQs.toString() ? '?' + balQs.toString() : ''}" target="_blank" rel="noopener">📊 أرصدة هذا الصنف في المخازن</a>`;
    if (itNm) html += `<a class="act" href="inventory.php?search=${encodeURIComponent(itNm)}" target="_blank" rel="noopener">📦 فتح بطاقة الصنف (${esc(itNm)})</a>`;
    html += `<div id="irr-ctx-info" style="display:none;margin-top:6px;padding:9px 11px;border-radius:8px;background:rgba(15,23,42,.92);border:1.5px solid #38bdf8;color:#f8fafc;font-size:.78rem;line-height:1.55;font-weight:800"></div>`;
    if (irrCtxBody) {
      irrCtxBody.innerHTML = html;
      irrCtxBody.querySelectorAll('a.act').forEach(a => a.addEventListener('click', () => irrCtxBg.classList.remove('open')));
      const infoBox = $('irr-ctx-info');
      irrCtxBody.querySelectorAll('[data-ctx-act]').forEach(btn => btn.addEventListener('click', () => {
        const act = btn.getAttribute('data-ctx-act');
        const allMvs = (LAST_DRILL && LAST_DRILL.movements || []).filter(x => !itId || String(x.item_id) === String(itId));
        let tIn = 0, tOut = 0;
        allMvs.forEach(x => { const q = +x.qty_base || 0; if (q > 0 && x.mv_type !== 'pending_in') tIn += q; else if (q < 0 || x.mv_type === 'reserved') tOut += Math.abs(q); });
        const ui = resolveUnitForItem(itId), f = ui.factor || 1;
        if (act === 'voice') {
          if (window.speechSynthesis) { speechSynthesis.cancel(); const u = new SpeechSynthesisUtterance(explain + (utipAll ? ' . ' + utipAll : '')); u.lang = 'ar-SA'; u.rate = 0.98; speechSynthesis.speak(u); }
          if (infoBox) { infoBox.style.display = 'block'; infoBox.textContent = '🔊 جاري القراءة الصوتية: ' + explain; }
        } else if (act === 'text' && infoBox) {
          infoBox.style.display = 'block';
          infoBox.innerHTML = `📝 <b>الشرح الكتابي الكامل:</b><br>${esc(explain)}${utipAll ? `<br><span style="color:#7dd3fc">${esc(utipAll)}</span>` : ''}`;
        } else if (act === 'guide' && infoBox) {
          infoBox.style.display = 'block';
          infoBox.innerHTML = `🧭 <b>المرشد الذكي التفاعلي:</b><br>• المصدر المباشر: <b>${esc(docLbl)}</b> (اضغط الخيار الأول لفتحه مباشرة).<br>• إجمالي حركات الصنف المعروضة: <b>${allMvs.length} حركة</b> (وارد: +${num(tIn / f)} ${esc(ui.name)} | صادر: −${num(tOut / f)} ${esc(ui.name)}).${utipAll ? `<br>• ${esc(utipAll)}` : ''}`;
        } else if (act === 'ai' && infoBox) {
          const net = (tIn - tOut) / f, burnRatio = tIn > 0 ? Math.round((tOut / tIn) * 100) : 0;
          const rec = net <= 0 ? '⚠️ الرصيد صفري أو مستنفد — يُوصى بإصدار طلب شراء أو استلام الأذونات المعلقة.' : (burnRatio >= 75 ? '📈 دوران سحب مرتفع (' + burnRatio + '%) — يُوصى بتعزيز المخزون قريباً.' : '✅ رصيد مستقر ومغطى بنسبة سحب (' + burnRatio + '%).');
          infoBox.style.display = 'block';
          infoBox.innerHTML = `🤖 <b>التحليل والتنبؤ بالذكاء الاصطناعي (${esc(itNm)}):</b><br>• صافي الرصيد الفعلي: <b>${num(net)} ${esc(ui.name)}</b> | معدل السحب من الوارد: <b>${burnRatio}%</b>.<br>• التوصية الذكية: <span style="color:#fde047">${rec}</span>`;
        }
      }));
    }
    irrCtxBg?.classList.add('open');
  });

  $('irr-table').addEventListener('dblclick', e => {
    if (e.target.closest('td.aud,a')) return;
    const tr = e.target.closest('tbody tr[data-doc-url]');
    const url = tr && tr.getAttribute('data-doc-url');
    if (url) { const w = window.open(url, '_blank'); if (!w) window.location.href = url; }
  });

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

  $('irr-btn-clear-aud')?.addEventListener('click', () => {
    AUD_MARKS.clear();
    try { localStorage.removeItem('irr_aud_marks_v1'); } catch (e) {}
    document.querySelectorAll('td.irr-aud-on').forEach(el => el.classList.remove('irr-aud-on'));
  });

  // Filter Events
  function fitIrrSelectFont(el) {
    if (!el || el.tagName !== 'SELECT') return;
    const txt = el.selectedIndex >= 0 && el.options[el.selectedIndex] ? el.options[el.selectedIndex].text : '';
    const len = txt.trim().length;
    el.style.fontSize = len > 28 ? '10px' : (len > 20 ? '11px' : (len > 13 ? '12px' : '12.8px'));
  }
  const fitAllIrrSelects = () => ['irr-cat', 'irr-item', 'irr-wh', 'irr-unit', 'irr-mode'].forEach(id => fitIrrSelectFont($(id)));
  $('irr-cat').addEventListener('change', () => { populateItemsDropdown(true); fitAllIrrSelects(); refreshData(); });
  $('irr-item').addEventListener('change', () => { populateUnitsDropdown(); fitAllIrrSelects(); refreshData(); });
  ['irr-wh', 'irr-mode', 'irr-from', 'irr-to'].forEach(id => $(id).addEventListener('change', () => { fitIrrSelectFont($(id)); refreshData(); }));
  $('irr-unit').addEventListener('change', () => { fitIrrSelectFont($('irr-unit')); renderTable(); });
  setTimeout(fitAllIrrSelects, 900);
  $('irr-search').addEventListener('input', () => renderTable());

  $('irr-btn-all').addEventListener('click', () => {
    $('irr-search').value = ''; $('irr-cat').value = ''; populateItemsDropdown(false);
    $('irr-wh').value = ''; $('irr-mode').value = 'actual'; $('irr-from').value = ''; $('irr-to').value = '';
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

  $('irr-btn-wa')?.addEventListener('click', () => {
    const txt = `📑 *${$('irr-sheet-h2').textContent}*\n${$('irr-meta-right').textContent}\n${$('irr-meta-left').textContent}`;
    window.open('https://wa.me/?text=' + encodeURIComponent(txt), '_blank');
  });

  $('irr-btn-speak')?.addEventListener('click', () => {
    if (!window.speechSynthesis || !LAST_DRILL) return;
    if (speechSynthesis.speaking) { speechSynthesis.cancel(); return; }
    const u = new SpeechSynthesisUtterance(LAST_DRILL.guide_text || '');
    u.lang = 'ar-SA'; u.rate = 0.98;
    speechSynthesis.speak(u);
  });

  window.IRR_RERENDER = renderTable;
  const uTipEl = $('irr-unit-tip');
  $('irr-table').addEventListener('mouseover', e => {
    const td = e.target.closest('td[data-utip]');
    if (!uTipEl) return;
    if (!td) { uTipEl.style.display = 'none'; return; }
    uTipEl.textContent = td.getAttribute('data-utip') || '';
    uTipEl.style.display = uTipEl.textContent ? 'block' : 'none';
  });
  $('irr-table').addEventListener('mousemove', e => {
    if (!uTipEl || uTipEl.style.display === 'none') return;
    uTipEl.style.left = Math.max(12, Math.min(window.innerWidth - 340, e.clientX - 150)) + 'px';
    uTipEl.style.top = Math.max(10, e.clientY - 48) + 'px';
  });
  $('irr-table').addEventListener('mouseleave', () => { if (uTipEl) uTipEl.style.display = 'none'; });
  $('irr-table').addEventListener('click', e => {
    const th = e.target.closest('th[data-col]');
    if (th && window.IRR_STUDIO) {
      window.IRR_STUDIO.selectColumnFromHeader(th.getAttribute('data-col'));
    }
  });

  refreshData();
  if (typeof BroadcastChannel !== 'undefined') {
    try {
      const bc = new BroadcastChannel('erp_live_sync');
      bc.onmessage = (ev) => {
        const t = ev && ev.data && ev.data.type;
        if (t === 'ledger_rebuilt' || t === 'grn_saved' || t === 'gdn_saved' || t === 'invoice_saved') refreshData(false);
      };
    } catch (_) {}
  }
  document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') refreshData(false); });
})();
</script>
<script src="js/item-register-studio.js?v=<?php echo file_exists('js/item-register-studio.js') ? filemtime('js/item-register-studio.js') : time(); ?>"></script>
<script defer src="js/localforage.min.js"></script>
<script defer src="js/app.js?v=<?php echo file_exists('js/app.js') ? filemtime('js/app.js') : 1; ?>"></script>
</body>
</html>
