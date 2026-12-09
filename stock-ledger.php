<?php
if (!headers_sent()) { header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); }
$page_title = 'سجل الحركة الموحد للمخزون';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl" class="has-sidebar">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>سجل الحركة الموحد للمخزون</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<link rel="stylesheet" href="css/theme.css?v=20261029_fast">
<link rel="stylesheet" href="css/components.css?v=20261029_fast">
<style>
:root{
  --usl-bg:#060c1a;--usl-card:#111c34;--usl-card2:#162442;--usl-inp:#0b1326;--usl-brd:#2c3e63;--usl-cell-brd:#26395e;
  --usl-row-odd:#0f1a31;--usl-row-even:#162544;
  --usl-ink:#f8fafc;--usl-mut:#94a3b8;--usl-th-bg:#0a1224;--usl-th-ink:#7dd3fc;--usl-row-hov:rgba(56,189,248,.16);
  --usl-pos:#10b981;--usl-neg:#f43f5e;--usl-warn:#f59e0b;--usl-info:#38bdf8;--usl-acc:#0284c7;
  --kp-sky:rgba(2,132,199,.18);--kp-em:rgba(16,185,129,.17);--kp-ind:rgba(99,102,241,.18);
  --kp-amb:rgba(245,158,11,.18);--kp-org:rgba(249,115,22,.18);--kp-cyn:rgba(6,182,212,.18);--kp-ros:rgba(244,63,94,.18);
}
:root.light-theme,body.light-theme{
  --usl-bg:var(--lt-bg,#f6f3ee);--usl-card:var(--lt-card-1,#ffffff);--usl-card2:var(--lt-card-2,#f1ece3);
  --usl-inp:#ffffff;--usl-brd:var(--lt-border,#bfa888);--usl-cell-brd:#cbbba0;
  --usl-row-odd:#ffffff;--usl-row-even:#f3ede2;
  --usl-ink:var(--lt-ink,#120500);--usl-mut:#57534e;
  --usl-th-bg:var(--lt-hdr-2,#e5d8c3);--usl-th-ink:var(--lt-ink,#120500);--usl-row-hov:#e0f2fe;
  --usl-pos:#047857;--usl-neg:#be123c;--usl-warn:#b45309;--usl-info:#0369a1;--usl-acc:#0369a1;
  --kp-sky:linear-gradient(135deg,#f0f9ff,#e0f2fe);--kp-em:linear-gradient(135deg,#ecfdf5,#d1fae5);
  --kp-ind:linear-gradient(135deg,#eef2ff,#e0e7ff);--kp-amb:linear-gradient(135deg,#fffbeb,#fef3c7);
  --kp-org:linear-gradient(135deg,#fff7ed,#ffedd5);--kp-cyn:linear-gradient(135deg,#ecfeff,#cffafe);
  --kp-ros:linear-gradient(135deg,#fff1f2,#ffe4e6);
}
/* ONE single outer page scrollbar — zero nested vertical scrollbars */
.usl-wrap{padding:12px 16px 40px;font-family:'Cairo','Tajawal',sans-serif;color:var(--usl-ink);min-height:100vh}
.usl-top{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;background:var(--usl-card);border:2px solid var(--usl-brd);border-radius:14px;padding:10px 14px;margin-bottom:10px}
.usl-top h1{margin:0;font-size:1.22rem;font-weight:900;color:var(--usl-ink);display:flex;align-items:center;gap:8px}
.usl-actions{display:flex;gap:7px;flex-wrap:wrap;align-items:center}
.usl-btn{padding:6px 12px;border-radius:10px;border:1.8px solid var(--usl-brd);background:var(--usl-card2);color:var(--usl-ink);font-family:inherit;font-weight:900;font-size:.81rem;cursor:pointer;display:inline-flex;align-items:center;gap:5px;transition:.14s;white-space:nowrap}
.usl-btn:hover{border-color:var(--usl-info);transform:translateY(-1px)}
.usl-btn.on,.usl-btn.pri{background:var(--usl-acc);border-color:#7dd3fc;color:#fff}
.usl-btn.cur{background:linear-gradient(135deg,#059669,#047857);border-color:#6ee7b7;color:#fff}
.usl-btn.prt{background:linear-gradient(135deg,#2563eb,#1d4ed8);border-color:#93c5fd;color:#fff}
.usl-btn.xls{background:linear-gradient(135deg,#0d9488,#0f766e);border-color:#5eead4;color:#fff}
.usl-btn.ai{background:linear-gradient(135deg,#7c3aed,#6d28d9);border-color:#c4b5fd;color:#fff}
.usl-btn.col{background:linear-gradient(135deg,#475569,#334155);border-color:#94a3b8;color:#fff}
/* Executive Sculpted 4×2 Filter Ribbon (Luxury 2027 Design Constitution) */
.usl-filters{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px 12px;background:var(--usl-card2);border:2px solid var(--usl-brd);border-radius:16px;padding:11px 14px;margin-bottom:12px;box-shadow:0 4px 14px rgba(0,0,0,.08)}
@media(max-width:1050px){.usl-filters{grid-template-columns:repeat(2,minmax(0,1fr))}}
.usl-fgrp{display:flex;flex-direction:column;gap:4px;background:var(--usl-card);border:1.5px solid var(--usl-brd);border-radius:12px;padding:6px 9px 7px;transition:.15s;box-shadow:0 1px 4px rgba(0,0,0,.04)}
.usl-fgrp:focus-within{border-color:var(--usl-info);box-shadow:0 0 0 3px rgba(2,132,199,.18)}
.usl-fgrp label{font-size:.7rem;font-weight:900;color:var(--usl-info);letter-spacing:.1px;display:flex;align-items:center;gap:4px}
.usl-filters select,.usl-filters input{width:100% !important;max-width:100% !important;min-width:0 !important;height:40px !important;line-height:1.4 !important;padding:4px 10px !important;border-radius:8px;border:1.4px solid rgba(148,163,184,.38);background:var(--usl-inp);color:var(--usl-ink);font-family:inherit;font-weight:800;font-size:.84rem;box-sizing:border-box;outline:none}
.usl-filters select:focus,.usl-filters input:focus{border-color:var(--usl-info)}
.usl-fbtn-wrap{display:flex;align-items:stretch}
.usl-fbtn-wrap .usl-btn{width:100%;justify-content:center;border-radius:12px;background:linear-gradient(135deg,#fff1f2,#ffe4e6);border:1.8px solid #fb7185;color:#be123c;font-size:.83rem}
html:not(.light-theme) .usl-fbtn-wrap .usl-btn{background:rgba(244,63,94,.18);border-color:#fb7185;color:#fecdd3}
.usl-fbtn-wrap .usl-btn:hover{background:#e11d48 !important;color:#fff !important;border-color:#fda4af !important}
/* Soft Pastel Luxury KPI Cards */
.usl-kpis{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:9px;margin-bottom:12px}
@media(max-width:1200px){.usl-kpis{grid-template-columns:repeat(auto-fit,minmax(155px,1fr))}}
.usl-kpi{background:var(--kbg,var(--usl-card));border:1.8px solid var(--kc,var(--usl-brd));border-radius:14px;padding:10px 11px;position:relative;overflow:hidden;cursor:pointer;transition:.16s;box-shadow:0 3px 10px rgba(0,0,0,.07)}
.usl-kpi:hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(0,0,0,.14)}
.usl-kpi::before{content:'';position:absolute;top:0;right:0;left:0;height:3.5px;background:var(--kc,var(--usl-info))}
.usl-kpi .kl{font-size:.72rem;font-weight:900;color:var(--usl-ink);opacity:.82;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.usl-kpi .kv{font-size:1.12rem;font-weight:900;font-family:'Outfit','Cairo',sans-serif;color:var(--usl-ink);display:block;margin-top:3px}
.usl-kpi .ks{font-size:.69rem;font-weight:800;color:var(--usl-mut);display:block;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
/* Tables — NO inner vertical scrollbar! Exact Smart-Logistics (استلام المشتريات) sculpted zebra rows + crisp dividers */
.usl-box{overflow-x:auto;overflow-y:visible;max-height:none !important;border:2.2px solid var(--usl-brd);border-radius:13px;background:var(--usl-card);margin-bottom:14px}
table.usl{width:100%;border-collapse:collapse;font-size:.83rem}
table.usl th{background:var(--usl-th-bg);color:var(--usl-th-ink);padding:9px 8px;border-bottom:2.4px solid rgba(56,189,248,.65) !important;border-left:2px solid rgba(125,211,252,.52) !important;text-align:center;font-weight:900;white-space:nowrap}
table.usl td{padding:7px 8px;border-bottom:2px solid rgba(56,189,248,.58) !important;border-left:2px solid rgba(125,211,252,.52) !important;text-align:center;font-weight:900;color:var(--usl-ink);white-space:nowrap}
table.usl th:last-child,table.usl td:last-child{border-left:none !important}
table.usl tbody tr:nth-child(odd) td{background:#070e1d !important}
table.usl tbody tr:nth-child(even) td{background:#162a47 !important}
:root.light-theme table.usl th,body.light-theme table.usl th{border-left:2px solid rgba(59,20,3,.52) !important;border-bottom:2.4px solid rgba(59,20,3,.65) !important;color:#120500 !important}
:root.light-theme table.usl td,body.light-theme table.usl td{border-left:2px solid rgba(59,20,3,.52) !important;border-bottom:2.2px solid rgba(59,20,3,.58) !important;color:#120500 !important}
:root.light-theme table.usl tbody tr:nth-child(odd) td,body.light-theme table.usl tbody tr:nth-child(odd) td{background:#ffffff !important}
:root.light-theme table.usl tbody tr:nth-child(even) td,body.light-theme table.usl tbody tr:nth-child(even) td{background:#ecdcc4 !important}
table.usl tbody tr:hover td{background:var(--usl-row-hov) !important}
table.usl td.t{text-align:right;white-space:normal;min-width:140px}
table.usl td.rc{cursor:context-menu;position:relative}
table.usl td.rc:hover{outline:1.5px dashed var(--usl-info);outline-offset:-2px;background:rgba(2,132,199,.12)}
.usl-row-unit{padding:3px 6px;border-radius:7px;border:1.5px solid var(--usl-brd);background:var(--usl-inp);color:var(--usl-ink);font-family:inherit;font-weight:900;font-size:.77rem;min-width:96px;max-width:145px;cursor:pointer}
.usl-cat-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:.72rem;font-weight:900;background:rgba(2,132,199,.15);color:var(--usl-info);border:1px solid rgba(56,189,248,.35)}
.pos{color:var(--usl-pos) !important}.neg{color:var(--usl-neg) !important}.warn{color:var(--usl-warn) !important}.mut{color:var(--usl-mut) !important}.inf{color:var(--usl-info) !important}
.usl-abc{display:inline-block;width:22px;height:22px;line-height:22px;border-radius:6px;font-weight:900;color:#fff;font-size:.74rem}
.usl-abc-A{background:#059669}.usl-abc-B{background:#d97706}.usl-abc-C{background:#64748b}
.usl-sev-high{background:#be123c;color:#fff;padding:2px 8px;border-radius:999px;font-size:.71rem;font-weight:900}
.usl-sev-medium{background:#d97706;color:#fff;padding:2px 8px;border-radius:999px;font-size:.71rem;font-weight:900}
/* Full-Width Stacked Sections & Compass Below Classic */
.usl-stack{display:flex;flex-direction:column;gap:14px;margin-top:4px}
.usl-sec-hdr{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 14px;background:var(--usl-th-bg);border:2px solid var(--usl-brd);border-radius:12px;margin:16px 0 10px}
.usl-sec-hdr h2{margin:0;font-size:.96rem;font-weight:900;color:var(--usl-ink)}
.usl-grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
@media(max-width:980px){.usl-grid2{grid-template-columns:1fr}}
.usl-panel{background:var(--usl-card);border:2px solid var(--usl-brd);border-radius:14px;padding:12px 14px;width:100%;box-sizing:border-box}
.usl-panel h3{margin:0 0 10px;font-size:.9rem !important;font-weight:900;display:flex;align-items:center;justify-content:space-between;gap:8px;color:var(--usl-ink)}
.usl-bar-row{margin-bottom:8px;cursor:pointer}
.usl-bar-head{display:flex;justify-content:space-between;font-size:.79rem;font-weight:900;margin-bottom:3px;color:var(--usl-ink)}
.usl-bar-track{height:10px;border-radius:999px;background:rgba(148,163,184,.22);overflow:hidden}
.usl-bar-fill{height:100%;border-radius:999px;transition:width .35s}
/* Sleek Compact AI Recommendations (strict compact typography) */
.usl-ai-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:8px}
.usl-ai-card{background:var(--usl-card2);border:1.5px solid var(--usl-brd);border-right:4px solid var(--ac,var(--usl-info));border-radius:10px;padding:8px 11px}
.usl-ai-card h4{margin:0 0 4px !important;font-size:.79rem !important;font-weight:900 !important;color:var(--usl-ink);line-height:1.35 !important}
.usl-ai-card p{margin:0 !important;font-size:.72rem !important;font-weight:700 !important;color:var(--usl-ink);opacity:.86;line-height:1.5 !important}
/* Hide floating auto-scroll header pill on this screen */
#auto-scroll-header-pill,.auto-scroll-return-pill{display:none !important}
/* Top Report Command Bar: sits cleanly at top and scrolls smoothly with the page */
.usl-footer-dock{position:static;background:var(--usl-card);border:2px solid var(--usl-brd);border-radius:15px;padding:7px 10px 8px;margin-bottom:12px;box-shadow:0 4px 16px rgba(0,0,0,.12);display:flex;flex-direction:column;gap:6px}
.usl-tpl-bar{display:flex;align-items:center;gap:6px;overflow-x:auto;padding-bottom:4px;border-bottom:1.5px dashed var(--usl-brd)}
.usl-tpl-lbl{font-size:.72rem;font-weight:900;color:var(--usl-mut);white-space:nowrap;flex:0 0 auto}
.usl-tpl-add{padding:4px 10px;border-radius:999px;border:1.6px solid #7dd3fc;background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff;font-family:inherit;font-weight:900;font-size:.73rem;cursor:pointer;white-space:nowrap;flex:0 0 auto}
.usl-tpl-add:hover{filter:brightness(1.1)}
.usl-tpl-pill{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;border:1.6px solid var(--usl-brd);background:var(--usl-card2);color:var(--usl-ink);font-family:inherit;font-weight:900;font-size:.73rem;cursor:pointer;white-space:nowrap;flex:0 0 auto;transition:.14s}
.usl-tpl-pill:hover{border-color:var(--usl-info);background:rgba(2,132,199,.15)}
.usl-tpl-pill.on{background:linear-gradient(135deg,#7c3aed,#6d28d9);border-color:#c4b5fd;color:#fff}
.usl-tpl-del{font-size:.7rem;opacity:.75;padding:0 3px;border-radius:50%}
.usl-tpl-del:hover{opacity:1;background:rgba(244,63,94,.25);color:#f43f5e}
.usl-dock{display:grid;grid-template-columns:repeat(11,minmax(0,1fr));gap:5px;align-items:stretch}
@media(max-width:1320px){.usl-dock{grid-template-columns:repeat(6,minmax(0,1fr))}}
@media(max-width:860px){.usl-dock{grid-template-columns:repeat(3,minmax(0,1fr))}}
/* Interactive Audit Review: Dramatic Enlarge + High-Contrast Color on Click & Total-Contrast Row Hover */
td.aud{cursor:pointer;transition:font-size .15s,background .14s,color .14s}
td.aud.usl-audit-mark,
:root.light-theme td.aud.usl-audit-mark,
body.light-theme td.aud.usl-audit-mark{font-size:1.58rem !important;font-weight:900 !important;background:#1e1b4b !important;color:#fde047 !important;box-shadow:inset 0 0 0 2.5px #f59e0b !important;letter-spacing:.3px}
table.usl tbody tr:hover td,
:root.light-theme table.usl tbody tr:hover td,
table.usl-ptbl tbody tr:hover td,
:root.light-theme table.usl-ptbl tbody tr:hover td{background:#0369a1 !important;color:#ffffff !important}
table.usl tbody tr:hover td *,
table.usl-ptbl tbody tr:hover td *{color:#ffffff !important}
table.usl tbody tr:hover td select,
table.usl-ptbl tbody tr:hover td select{background:#ffffff !important;color:#0f172a !important}
table.usl tbody tr:hover td.usl-audit-mark,
table.usl-ptbl tbody tr:hover td.usl-audit-mark{background:#1e1b4b !important;color:#fde047 !important}
/* Foreign General Ledger White-Paper Executive Report Sheet */
.usl-paper{background:#ffffff !important;color:#0f172a !important;border:2px solid #cbd5e1;border-radius:16px;padding:18px 20px;box-shadow:0 12px 36px rgba(15,23,42,.14);margin-bottom:16px}
.usl-paper-hdr{background:linear-gradient(135deg,#0f172a 0%,#1e3a8a 55%,#0284c7 100%);color:#ffffff !important;border-radius:13px;padding:14px 18px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.usl-paper-hdr h2,:root.light-theme .usl-paper-hdr h2{margin:0;font-size:1.18rem !important;font-weight:900 !important;color:#ffffff !important}
.usl-paper-hdr .sub,:root.light-theme .usl-paper-hdr .sub{font-size:.82rem !important;opacity:.95;font-weight:700;margin-top:2px;color:#e0f2fe !important}
.usl-paper-ctrl{display:flex;gap:8px;flex-wrap:wrap;align-items:center;background:#f8fafc;border:1.5px solid #cbd5e1;border-radius:12px;padding:10px 12px;margin-bottom:14px}
.usl-paper-ctrl select,.usl-paper-ctrl input{height:38px !important;padding:4px 10px !important;border-radius:9px;border:1.6px solid #94a3b8;background:#ffffff !important;color:#0f172a !important;font-family:inherit;font-weight:800;font-size:.84rem;min-width:165px;flex:1 1 170px}
.usl-paper-grp{margin-bottom:18px;border:1.8px solid #cbd5e1;border-radius:12px;overflow:hidden}
.usl-paper-ghdr{background:linear-gradient(90deg,#e0f2fe,#f1f5f9);color:#0f172a !important;padding:10px 14px;font-size:.96rem;font-weight:900;border-bottom:2px solid #0284c7;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px}
table.usl-ptbl{width:100%;border-collapse:collapse;font-size:.86rem;background:#ffffff !important;color:#0f172a !important}
table.usl-ptbl th{background:#1e293b !important;color:#ffffff !important;padding:9px 8px;border-left:1.5px solid #475569 !important;border-bottom:2px solid #0f172a !important;text-align:center;font-weight:900;white-space:nowrap}
table.usl-ptbl th:last-child,table.usl-ptbl td:last-child{border-left:none !important}
table.usl-ptbl td{padding:8px 8px;border-left:1.5px solid #cbd5e1 !important;border-bottom:1.5px solid #cbd5e1 !important;text-align:center;font-weight:800;color:#0f172a !important}
table.usl-ptbl tbody tr:nth-child(odd) td{background:#ffffff !important}
table.usl-ptbl tbody tr:nth-child(even) td{background:#f8fafc !important}
table.usl-ptbl tbody tr:hover td{background:#e0f2fe !important}
table.usl-ptbl tfoot td{background:#eff6ff !important;color:#0f172a !important;font-weight:900;border-top:2.5px solid #0284c7 !important;padding:9px 8px}
table.usl-ptbl td.t{text-align:right}
.usl-pbadge{display:inline-block;padding:3px 9px;border-radius:999px;font-size:.76rem;font-weight:900}
.pb-in{background:#dcfce7;color:#166534}.pb-out{background:#ffe4e6;color:#9f1239}.pb-res{background:#ffedd5;color:#9a3412}.pb-pend{background:#fef3c7;color:#92400e}.pb-act{background:#e0f2fe;color:#075985}
.usl-dock-btn{padding:6px 5px;border-radius:11px;border:1.6px solid var(--db,var(--usl-brd));background:var(--dbg,var(--usl-card2));color:var(--usl-ink);font-family:inherit;font-weight:900;font-size:.73rem;cursor:pointer;text-align:center;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;line-height:1.2;transition:.16s}
.usl-dock-btn .di{font-size:1rem;line-height:1}
.usl-dock-btn:hover{transform:translateY(-2px);border-color:var(--usl-info);box-shadow:0 4px 12px rgba(2,132,199,.22)}
.usl-dock-btn.on{background:linear-gradient(135deg,#0284c7,#0369a1) !important;border-color:#7dd3fc !important;color:#fff !important;box-shadow:0 5px 15px rgba(2,132,199,.38)}
/* Centered Floating Right-Click Menu (ALWAYS 100% visible — never cut off at edges!) */
.usl-ctx-bg{position:fixed;inset:0;z-index:9998;background:rgba(2,6,23,.45);display:none;align-items:center;justify-content:center;padding:16px}
.usl-ctx-bg.open{display:flex}
.usl-ctx{width:min(360px,92vw);background:var(--usl-card);border:2.5px solid var(--usl-info);border-radius:16px;box-shadow:0 20px 55px rgba(0,0,0,.55);padding:10px}
.usl-ctx-hdr{padding:7px 10px;font-size:.86rem;font-weight:900;color:var(--usl-info);border-bottom:1.5px solid var(--usl-brd);margin-bottom:6px;display:flex;align-items:center;justify-content:space-between;gap:8px}
.usl-ctx button.act{width:100%;text-align:right;padding:9px 11px;border:1.5px solid transparent;border-radius:10px;background:var(--usl-card2);color:var(--usl-ink);font-family:inherit;font-weight:800;font-size:.83rem;cursor:pointer;display:flex;align-items:center;gap:8px;margin-bottom:5px;transition:.12s}
.usl-ctx button.act:hover{background:rgba(2,132,199,.2);border-color:var(--usl-info)}
/* Column Customizer Modal */
.usl-col-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:10px 0}
@media(max-width:650px){.usl-col-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
.usl-col-chk{display:flex;align-items:center;gap:7px;padding:8px 10px;border-radius:10px;border:1.5px solid var(--usl-brd);background:var(--usl-card2);font-size:.82rem;font-weight:800;cursor:pointer}
.usl-col-chk input{width:16px;height:16px;accent-color:#0284c7;cursor:pointer}
/* Drill-Down Modal + Smart Guide (Always Dead-Center) */
.usl-modal-bg{position:fixed;inset:0;z-index:9999;background:rgba(2,6,23,.72);display:none;align-items:center;justify-content:center;padding:14px}
.usl-modal-bg.open{display:flex}
.usl-modal{width:min(1180px,95vw);max-height:90vh;background:var(--usl-card);border:2.5px solid var(--usl-brd);border-radius:16px;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,.55)}
.usl-mhdr{padding:11px 16px;background:var(--usl-th-bg);border-bottom:2px solid var(--usl-brd);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.usl-mhdr h2{margin:0;font-size:1.02rem;font-weight:900;color:var(--usl-ink)}
.usl-mbody{padding:12px 16px;overflow:auto;flex:1}
.usl-mbody .usl-box{max-height:46vh !important;overflow:auto !important;margin-bottom:0}
.usl-guide{background:var(--usl-card2);border:1.8px solid var(--usl-info);border-radius:11px;padding:9px 13px;margin-bottom:10px}
.usl-guide-txt{font-size:.81rem;font-weight:800;line-height:1.6;color:var(--usl-ink)}
.usl-guide-txt b{color:var(--usl-info)}
.usl-mtabs{display:flex;gap:5px;flex-wrap:wrap;margin-bottom:10px}
.usl-mtab{padding:5px 10px;border-radius:8px;border:1.5px solid var(--usl-brd);background:var(--usl-inp);color:var(--usl-ink);font-family:inherit;font-weight:900;font-size:.78rem;cursor:pointer}
.usl-mtab.on{background:var(--usl-acc);color:#fff;border-color:#7dd3fc}
.usl-hidden{display:none !important}
@media print{
  body *{visibility:hidden}
  #usl-print-area,#usl-print-area *{visibility:visible}
  #usl-print-area{position:absolute;left:0;top:0;width:100%;background:#fff !important;color:#000 !important;padding:10px}
  .usl-dock,.usl-actions,.usl-filters,.usl-ctx-bg{display:none !important}
  table.usl th,table.usl td{color:#000 !important;background:#fff !important;border:1px solid #555 !important;font-size:11px;padding:4px}
}
</style>
</head>
<body class="has-sidebar">
<?php include 'includes/header.php'; ?>
<div class="usl-wrap" id="usl-print-area">
  <div class="usl-top">
    <h1>📒 سجل الحركة الموحد للمخزون</h1>
    <div class="usl-actions">
      <button class="usl-btn col" id="usl-cols-btn" title="إظهار وإخفاء أعمدة الجدول">⚙️ الأعمدة</button>
      <button class="usl-btn cur" id="usl-cur-toggle" title="تبديل العملة جنيه ⇄ دولار">💱 ج.س ⇄ $</button>
      <button class="usl-btn" id="usl-reload" title="تحديث فوري">🔄 تحديث</button>
      <button class="usl-btn prt" id="usl-print" title="طباعة التقرير الحالي">🖨️ طباعة</button>
      <button class="usl-btn xls" id="usl-excel" title="تصدير ملف Excel">📊 Excel</button>
      <button class="usl-btn cur" id="usl-wa" title="مشاركة ملخص التقرير عبر واتساب">💬 واتساب</button>
    </div>
  </div>

  <!-- Sticky Top Command Bar: Saved Report Templates + All 9 Report Buttons (scrolls smoothly with page!) -->
  <div class="usl-footer-dock" id="usl-footer-dock">
    <div class="usl-tpl-bar" id="usl-tpl-bar">
      <span class="usl-tpl-lbl">📌 نماذج التقارير الجاهزة:</span>
      <button class="usl-tpl-add" id="usl-tpl-new">➕ إنشاء نموذج تقرير</button>
      <div id="usl-tpl-list" style="display:flex;gap:6px;align-items:center"></div>
    </div>
    <div class="usl-dock" id="usl-dock">
      <button class="usl-dock-btn on" data-rep="bal" style="--db:#0284c7;--dbg:var(--kp-sky)"><span class="di">📦</span><span>الأرصدة</span></button>
      <button class="usl-dock-btn" data-rep="values" style="--db:#0d9488;--dbg:var(--kp-cyn)"><span class="di">💎</span><span>القيم</span></button>
      <button class="usl-dock-btn" data-rep="wh_sheet" style="--db:#1d4ed8;--dbg:var(--kp-sky)"><span class="di">📄</span><span>ملخص الأرصدة الشامل</span></button>
      <button class="usl-dock-btn" data-rep="item_reg" style="--db:#0f766e;--dbg:var(--kp-em)"><span class="di">📑</span><span>سجل الأصناف</span></button>
      <button class="usl-dock-btn" data-rep="val" style="--db:#10b981;--dbg:var(--kp-em)"><span class="di">🏭</span><span>المخازن والفئات</span></button>
      <button class="usl-dock-btn" data-rep="profit" style="--db:#f59e0b;--dbg:var(--kp-amb)"><span class="di">💰</span><span>الأرباح والهوامش</span></button>
      <button class="usl-dock-btn" data-rep="moves" style="--db:#6366f1;--dbg:var(--kp-ind)"><span class="di">📋</span><span>الحركة التفصيلية</span></button>
      <button class="usl-dock-btn" data-rep="comm" style="--db:#06b6d4;--dbg:var(--kp-cyn)"><span class="di">🔄</span><span>الحركة التجارية</span></button>
      <button class="usl-dock-btn" data-rep="abc" style="--db:#f97316;--dbg:var(--kp-org)"><span class="di">⚡</span><span>الدوران وABC</span></button>
      <button class="usl-dock-btn" data-rep="risks" style="--db:#f43f5e;--dbg:var(--kp-ros)"><span class="di">🛡️</span><span>المخاطر والجرد</span></button>
      <button class="usl-dock-btn" data-rep="ai" style="--db:#7c3aed;--dbg:var(--kp-ind)"><span class="di">🤖</span><span>الذكاء التنبؤي</span></button>
    </div>
  </div>

  <!-- 2 Clean Rows × 4 Columns Filter Grid -->
  <div class="usl-filters">
    <div class="usl-fgrp">
      <label for="usl-search">بحث شامل</label>
      <input type="search" id="usl-search" placeholder="🔎 بحث بالصنف، المخزن، الفئة، المستند…">
    </div>
    <div class="usl-fgrp">
      <label for="usl-cat">الفئات والتصنيفات</label>
      <select id="usl-cat"><option value="">📂 كل الفئات والتصنيفات</option></select>
    </div>
    <div class="usl-fgrp">
      <label for="usl-item">الصنف</label>
      <select id="usl-item"><option value="">📦 كل الأصناف</option></select>
    </div>
    <div class="usl-fgrp">
      <label for="usl-wh">المخزن</label>
      <select id="usl-wh"><option value="">🏭 كل المخازن</option></select>
    </div>
    <div class="usl-fgrp">
      <label for="usl-unit">وحدة العرض الموحّدة</label>
      <select id="usl-unit"><option value="__base">⚖️ الوحدة الأساسية (أو مخصصة لكل صف)</option></select>
    </div>
    <div class="usl-fgrp">
      <label for="usl-from">من تاريخ</label>
      <input type="date" id="usl-from">
    </div>
    <div class="usl-fgrp">
      <label for="usl-to">إلى تاريخ</label>
      <input type="date" id="usl-to">
    </div>
    <div class="usl-fbtn-wrap">
      <button class="usl-btn" id="usl-reset" title="إعادة تعيين الفلاتر">✖ مسح الفلاتر</button>
    </div>
  </div>

  <div class="usl-kpis" id="usl-kpis"></div>

  <!-- Classic Primary Table Stage (Top — Single Outer Scroll) -->
  <div id="usl-main-stage">
    <div class="usl-box" id="usl-table-box"><table class="usl" id="usl-table"></table></div>
  </div>

  <!-- Full-Width Panels / Stacked Reports Stage -->
  <div id="usl-visual-stage" class="usl-hidden"></div>

  <!-- Compass & Visual Analytics Stage (Directly Underneath Classic Table) -->
  <div id="usl-compass-below"></div>
</div>

<!-- Custom Report Template Builder Modal -->
<div class="usl-modal-bg" id="usl-tpl-bg">
  <div class="usl-modal" style="width:min(720px,95vw)">
    <div class="usl-mhdr">
      <h2>📌 إنشاء وحفظ نموذج تقرير مخصّص (زر جاهز بضغطة واحدة)</h2>
      <div class="usl-actions">
        <button class="usl-btn cur" id="usl-tpl-save">💾 حفظ النموذج</button>
        <button class="usl-btn" id="usl-tpl-close">✖ إغلاق</button>
      </div>
    </div>
    <div class="usl-mbody">
      <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:10px">
        <div class="usl-fgrp"><label>اسم النموذج / الزر</label><input type="text" id="usl-tpl-name" placeholder="مثال: تقرير السيخ بالطن — دره اللاماب"></div>
        <div class="usl-fgrp"><label>نوع التقرير الأساسي</label>
          <select id="usl-tpl-rep">
            <option value="bal">📦 الأرصدة</option>
            <option value="values">💎 القيم</option>
            <option value="val">🏭 المخازن والفئات</option>
            <option value="profit">💰 الأرباح والهوامش</option>
            <option value="moves">📋 الحركة التفصيلية</option>
            <option value="comm">🔄 الحركة التجارية</option>
            <option value="abc">⚡ الدوران وABC</option>
            <option value="risks">🛡️ المخاطر والجرد</option>
            <option value="ai">🤖 الذكاء التنبؤي</option>
          </select>
        </div>
        <div class="usl-fgrp"><label>الفئة المحددة (اختياري)</label><select id="usl-tpl-cat"></select></div>
        <div class="usl-fgrp"><label>المخزن المحدد (اختياري)</label><select id="usl-tpl-wh"></select></div>
        <div class="usl-fgrp"><label>الصنف المحدد (اختياري)</label><select id="usl-tpl-item"></select></div>
        <div class="usl-fgrp"><label>وحدة العرض والعملة</label>
          <div style="display:flex;gap:6px;min-width:0"><select id="usl-tpl-unit" style="flex:1 1 0;min-width:0 !important;width:auto !important"></select><select id="usl-tpl-cur" style="flex:0 0 92px;width:92px !important;min-width:92px !important"><option value="SDG">ج.س</option><option value="USD">دولار $</option></select></div>
        </div>
      </div>
      <div style="font-size:.8rem;font-weight:900;color:var(--usl-info);margin-bottom:6px">اختر الأعمدة التي تريد ظهورها في هذا النموذج:</div>
      <div class="usl-col-grid" id="usl-tpl-cols"></div>
    </div>
  </div>
</div>

<!-- Centered Floating Right-Click Action Menu (Always Centered & 100% Visible) -->
<div class="usl-ctx-bg" id="usl-ctx-bg">
  <div class="usl-ctx" id="usl-ctx">
    <div class="usl-ctx-hdr">
      <span id="usl-ctx-hdr">تفاصيل الخلية</span>
      <button class="usl-btn" id="usl-ctx-close" style="padding:2px 8px;font-size:.74rem">✖</button>
    </div>
    <button class="act" data-act="item_register" style="background:linear-gradient(135deg,#0f766e,#0d9488);color:#ffffff;border-color:#2dd4bf;font-weight:900">📑 سجل الأصناف (فتح سجل حركة الصنف)</button>
    <button class="act" data-act="drill">🔍 فتح كشف الحركة + المرشد الذكي</button>
    <button class="act" data-act="speak">🔊 شرح صوتي فوري للخلية</button>
    <button class="act" data-act="available">✅ تحليل المتاح (الفعلي − المحجوز)</button>
    <button class="act" data-act="reserved">🔒 كشف المحجوز وقيد التسليم</button>
    <button class="act" data-act="pending_in">🚚 كشف قيد الاستلام من الموردين</button>
    <button class="act" data-act="actual">📦 كشف حركة الرصيد الفعلي</button>
    <button class="act" data-act="item_all">🌐 قيمة وحركة الصنف في كل المخازن</button>
    <button class="act" data-act="wh_all">🏭 تقييم هذا المخزن بالكامل</button>
  </div>
</div>

<!-- Column Visibility Customizer Modal -->
<div class="usl-modal-bg" id="usl-cols-bg">
  <div class="usl-modal" style="width:min(640px,94vw)">
    <div class="usl-mhdr">
      <h2>⚙️ التحكم في أعمدة الجدول (إظهار / إخفاء)</h2>
      <div class="usl-actions">
        <button class="usl-btn pri" id="usl-cols-save">💾 حفظ التعديلات</button>
        <button class="usl-btn cur" id="usl-cols-all">✅ إظهار الكل</button>
        <button class="usl-btn" id="usl-cols-close">✖ إغلاق</button>
      </div>
    </div>
    <div class="usl-mbody">
      <div id="usl-cols-status" style="font-size:.8rem;font-weight:900;color:var(--usl-pos);margin-bottom:6px;display:none"></div>
      <div class="usl-col-grid" id="usl-col-grid"></div>
    </div>
  </div>
</div>

<!-- Drill-Down Modal + Smart Guide (Always Dead-Center) -->
<div class="usl-modal-bg" id="usl-modal-bg">
  <div class="usl-modal">
    <div class="usl-mhdr">
      <h2 id="usl-mtitle">كشف الحركة التفصيلي</h2>
      <div class="usl-actions">
        <button class="usl-btn ai" id="usl-m-speak">🔊 شرح صوتي</button>
        <button class="usl-btn prt" id="usl-m-print">🖨️ طباعة الكشف</button>
        <button class="usl-btn xls" id="usl-m-xls">📊 Excel</button>
        <button class="usl-btn cur" id="usl-m-wa">💬 واتساب</button>
        <button class="usl-btn" id="usl-m-close">✖ إغلاق</button>
      </div>
    </div>
    <div class="usl-mbody">
      <div class="usl-guide">
        <div class="usl-guide-txt" id="usl-m-guide">جارٍ تحليل البيانات…</div>
      </div>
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

<script src="js/stock-ledger-ui.js?v=<?php echo file_exists('js/stock-ledger-ui.js') ? filemtime('js/stock-ledger-ui.js') : time(); ?>"></script>
<script defer src="js/localforage.min.js"></script>
<script defer src="js/app.js?v=<?php echo filemtime('js/app.js'); ?>"></script>
</body>
</html>
