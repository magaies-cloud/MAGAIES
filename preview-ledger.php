<?php
if (!headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() <= 1 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

// preview-balances-design.php
// Excel-Style Preview Page for Balances - Pro Edition with Studio Tabs & Page Setup
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>معاينة وتصميم الأرصدة | Al-Sajana ERP</title>
    <!-- Professional Arabic & Number Fonts Suite -->
    <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;600;800&family=Almarai:wght@400;700;800&family=Amiri:ital,wght@0,400;0,700;1,400&family=Cairo:wght@400;600;800;900&family=Changa:wght@400;600;800&family=Tajawal:wght@400;500;700;800;900&family=JetBrains+Mono:wght@400;600;800&family=Roboto+Mono:wght@400;600;800&family=Fira+Code:wght@400;600;800&family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Roboto:wght@400;500;700&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    
    <style id="dynamic-paper-style">
        @page { size: A4 landscape; margin: 10mm; }
    </style>

    <style>
        :root {
            --bg-page: #f1f5f9;
            --text-color: #0f172a;
            --ribbon-bg: #1e293b;
            --ribbon-text: #f8fafc;
            --table-border: #cbd5e1;
            --table-header-bg: #e2e8f0;
            --table-bg: #ffffff;
            --num-font-family: 'Inter', sans-serif;
        }
        body.dark-mode {
            --bg-page: #0b0f19;
            --text-color: #f8fafc;
            --ribbon-bg: #090d16;
            --ribbon-text: #f8fafc;
            --table-border: #334155;
            --table-header-bg: #1e293b;
            --table-bg: #0f172a;
        }

        /* Themes */
        table.excel-table.theme-gold th { background: #b45309 !important; color: #ffffff !important; border-color: #78350f !important; }
        table.excel-table.theme-gold td { border-color: #fde68a !important; }
        
        table.excel-table.theme-lightblue th { background: #0284c7 !important; color: #ffffff !important; border-color: #0369a1 !important; }
        table.excel-table.theme-lightblue td { border-color: #bae6fd !important; }
        
        table.excel-table.theme-slate th { background: #475569 !important; color: #ffffff !important; border-color: #334155 !important; }
        table.excel-table.theme-slate td { border-color: #cbd5e1 !important; }

        table.excel-table.theme-classic-navy th { background: #1e3a8a !important; color: #ffffff !important; border-color: #172554 !important; }
        table.excel-table.theme-classic-navy td { border-color: #dbeafe !important; }

        table.excel-table.theme-emerald-pro th { background: #065f46 !important; color: #ffffff !important; border-color: #022c22 !important; }
        table.excel-table.theme-emerald-pro td { border-color: #d1fae5 !important; }

        table.excel-table.theme-modern-slate th { background: #334155 !important; color: #ffffff !important; border-color: #0f172a !important; }
        table.excel-table.theme-modern-slate td { border-color: #e2e8f0 !important; }

        table.excel-table.theme-luxury-gold th { background: #78350f !important; color: #ffffff !important; border-color: #451a03 !important; }
        table.excel-table.theme-luxury-gold td { border-color: #fef3c7 !important; }

        table.excel-table.theme-luxury-black th { background: #0a0a0a !important; color: #f5f5f5 !important; border-color: #000000 !important; font-weight: 900 !important; text-shadow: 0 1px 2px rgba(0,0,0,0.5); letter-spacing: 0.3px; }
        table.excel-table.theme-luxury-black td { border-color: #1a1a1a !important; color: #171717 !important; font-weight: 600 !important; }
        table.excel-table.theme-luxury-black tbody tr:nth-child(even) { background: #fafafa !important; }
        table.excel-table.theme-luxury-black tbody tr:nth-child(odd) { background: #ffffff !important; }
        table.excel-table.theme-luxury-black tfoot td { background: #171717 !important; color: #f5f5f5 !important; font-weight: 900 !important; border-color: #000000 !important; }
        
        /* ── Magnified Number Audit Effect (High-Contrast Enlarged Audit Highlight) ── */
        .excel-table tbody td.num-magnified, .excel-table td.num-magnified, td.num-magnified,
        :root.light-theme .excel-table tbody td.num-magnified, :root.light-theme .excel-table td.num-magnified {
            font-weight: 900 !important;
            font-variant-numeric: tabular-nums !important;
            background: #0f172a !important;
            background-color: #000000 !important;
            color: #facc15 !important;
            -webkit-text-fill-color: #facc15 !important;
            box-shadow: inset 0 0 0 1.5px #facc15 !important;
            text-shadow: none !important;
            cursor: pointer !important;
        }
        html body table.excel-table tbody tr td.auditor-cell-checked,
        html body table.excel-table tfoot tr td.auditor-cell-checked,
        html body table.excel-table.theme-pure-bw tbody tr td.auditor-cell-checked,
        html body table.excel-table tbody tr td.auditor-cell-checked * {
            background: #000000 !important; background-color: #000000 !important; background-image: none !important;
            color: #facc15 !important; -webkit-text-fill-color: #facc15 !important;
            font-weight: 900 !important; box-shadow: inset 0 0 0 1.5px #facc15 !important; text-shadow: none !important;
        }
        @media print {
            .excel-table tbody td.num-magnified, .excel-table td.num-magnified, td.num-magnified,
            html body table.excel-table tbody tr td.auditor-cell-checked, html body table.excel-table tbody tr td.auditor-cell-checked * {
                background: transparent !important; box-shadow: none !important; font-size: inherit !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important;
            }
        }

        /* Fonts */
        .font-newsons { font-family: 'JetBrains Mono', monospace !important; }
        .font-ribot { font-family: 'Roboto Mono', monospace !important; }
        .font-firacode { font-family: 'Fira Code', monospace !important; }
        .font-ultra { font-family: 'Inter', sans-serif !important; font-weight: 400 !important; font-variant-numeric: tabular-nums !important; }
        .font-jakarta { font-family: 'Plus Jakarta Sans', sans-serif !important; font-variant-numeric: tabular-nums !important; }
        .font-roboto { font-family: 'Roboto', sans-serif !important; font-variant-numeric: tabular-nums !important; }
        .font-outfit { font-family: 'Outfit', sans-serif !important; font-variant-numeric: tabular-nums !important; }
        .font-tajawal { font-family: 'Tajawal', sans-serif !important; font-weight: 400 !important; font-variant-numeric: tabular-nums !important; }
        .font-cairo { font-family: 'Cairo', sans-serif !important; font-weight: 400 !important; font-variant-numeric: tabular-nums !important; }

        /* Hide injected global navigation sidebar/header on preview page */
        .global-sidebar, header.premium-header, .global-header, .navbar {
            display: none !important;
        }

        body {
            margin: 0; padding: 0;
            font-family: 'Tajawal', sans-serif;
            background-color: var(--bg-page);
            color: var(--text-color);
            transition: background 0.3s, color 0.3s;
        }

        /* Luxury Ribbon Toolbar with Pill Buttons (Ultra Compact 0.8rem) */
        .ribbon {
            position: sticky; top: 0; z-index: 1000;
            background: var(--ribbon-bg); color: var(--ribbon-text);
            padding: 5px 14px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.25);
            border-bottom: 2px solid #0284c7;
            flex-wrap: nowrap; gap: 8px; overflow-x: auto;
        }
        /* Ribbon & Preset Buttons */
        .ribbon-btn {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, color-mix(in srgb, var(--btn-color, #fff) 8%, rgba(255,255,255,0.05)), rgba(0,0,0,0.2));
            border: 1px solid color-mix(in srgb, var(--btn-color, #fff) 40%, rgba(255,255,255,0.2));
            color: #f8fafc;
            padding: 4px 12px;
            border-radius: 10px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: inherit;
            font-size: 0.8rem;
            height: 32px;
            white-space: nowrap;
        }
        .ribbon-btn:hover {
            transform: translateY(-2px);
            border-color: var(--btn-color, #fff);
            box-shadow: 0 6px 16px rgba(0,0,0,0.3);
            color: #fff !important;
        }

        .preset-btn {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, rgba(30,41,59,0.95), rgba(15,23,42,0.98)) !important;
            border: 1.5px solid rgba(148,163,184,0.42) !important;
            color: #ffffff !important;
            padding: 4px 10px !important;
            border-radius: 10px !important;
            font-family: inherit;
            font-size: 0.79rem !important;
            height: 31px !important;
            cursor: pointer;
            transition: transform 0.1s ease, border-color 0.1s ease !important;
            font-weight: 900;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }
        .preset-btn:hover:not(.active) {
            background: linear-gradient(135deg, rgba(56,189,248,0.35), rgba(3,105,161,0.8)) !important;
            border-color: #38bdf8 !important;
            color: #ffffff !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(56,189,248,0.4);
        }
        .preset-btn.active {
            background: linear-gradient(135deg, rgba(16,185,129,0.5), rgba(4,120,87,0.9)) !important;
            border-color: #34d399 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 16px rgba(16,185,129,0.55), inset 0 1px 1px rgba(255,255,255,0.5) !important;
            transform: scale(1.04);
        }


        /* Old panel styles removed - now controlled by css/studio-ribbon-v4.css */

        /* Printable Area - Realistic Solid Paper Sheet Boundary */
        .print-area {
            padding: 14px 10px !important;
            margin: 10px auto 30px auto !important;
            background: var(--table-bg);
            color: var(--text-color);
            border: 2px solid #000000;
            border-radius: 4px;
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15), 0 2px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, opacity 0.3s ease, background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
            box-sizing: border-box;
            position: relative;
            overflow-x: hidden;
        }

        body.dark-mode .print-area {
            border-color: #334155;
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.6);
        }

        .print-area.paper-portrait { max-width: min(210mm, 99%) !important; width: min(210mm, 99%) !important; }
        .print-area.paper-landscape { max-width: min(297mm, 99.6%) !important; width: min(297mm, 99.6%) !important; }

        /* Paper sheet indicator badge */
        .print-area::before {
            content: '📄 ورقة طباعة رسمية (معاينة)';
            position: absolute;
            top: -12px;
            right: 25px;
            background: var(--ribbon-bg);
            color: var(--ribbon-text);
            padding: 3px 12px;
            border-radius: 12px;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
        }

        /* Company Header */
        .company-header {
            display: flex; justify-content: space-between; align-items: flex-start; height: 3.5cm;
            border-bottom: 3px solid var(--text-color); margin-bottom: 15px; padding-bottom: 10px;
            transition: transform 0.3s, opacity 0.3s, background-color 0.3s, border-color 0.3s, color 0.3s;
        }
        .company-logo-wrap { width: 3.5cm; height: 100%; border: 1px solid var(--table-border); display: flex; align-items: center; justify-content: center; overflow: hidden; border-radius: 8px; }
        .company-logo-wrap img { max-width: 100%; max-height: 100%; object-fit: contain; }

        /* Excel-like Flat Table — 3-Tier Border Hierarchy (Fine 1px Inner / 3px Section Dividers / Heavy 4.5px Outer Frame) */
        table.excel-table {
            width: 100% !important; max-width: 100% !important; border-collapse: collapse !important; table-layout: fixed !important;
            background: #ffffff; color: #000000;
            border: 4.5px solid #000000 !important;
            outline: 1.5px solid #000000 !important;
        }
        table.excel-table th, table.excel-table td {
            border-left: 1.1px solid #64748b !important;
            border-right: 1.1px solid #64748b !important;
            border-top: 1.9px solid #1e293b !important;
            border-bottom: 1.9px solid #1e293b !important;
            padding: 6px 4px; text-align: center; font-size: 1.22rem; color: #000000 !important;
            font-family: 'Tajawal', 'Cairo', sans-serif; font-weight: 900;
            white-space: nowrap; word-break: keep-all; box-sizing: border-box;
        }
        #preview-table.excel-table thead th, table.excel-table thead th {
            background: linear-gradient(180deg, #cbd5e1 0%, #94a3b8 100%) !important;
            background-color: #b0c0d4 !important;
            color: #000000 !important; -webkit-text-fill-color: #000000 !important;
            font-family: 'Tajawal', 'Cairo', sans-serif !important;
            font-weight: 900 !important; font-size: 1.04rem !important;
            letter-spacing: -0.2px !important; word-spacing: -0.5px !important;
            line-height: 1.2 !important; text-align: center !important; vertical-align: middle !important;
            padding: 7px 4px !important; border: 1.5px solid #1e293b !important;
            border-bottom: 5.5px solid #000000 !important; cursor: pointer; position: relative; user-select: none;
        }
        #preview-table.excel-table tbody tr:first-child td { border-top: 5.5px solid #000000 !important; }
        #preview-table.excel-table tbody tr:last-child td { border-bottom: 5.5px solid #000000 !important; }
        table.excel-table th[data-col-idx="0"], table.excel-table td[data-col-idx="0"] {
            border-left: 2.8px solid #000000 !important;
        }
        table.excel-table th[data-col-idx="10"], table.excel-table td[data-col-idx="10"],
        table.excel-table th[data-col-idx="11"], table.excel-table td[data-col-idx="11"] {
            border-right: 2.8px solid #000000 !important; border-left: 2.8px solid #000000 !important;
        }
        table.excel-table thead tr:first-child th { border-top: 4.5px solid #000000 !important; }
        table.excel-table tfoot tr:last-child td { border-bottom: 4.5px solid #000000 !important; }
        table.excel-table tr th:first-child, table.excel-table tr td:first-child { border-right: 4.5px solid #000000 !important; }
        table.excel-table tr th:last-child, table.excel-table tr td:last-child { border-left: 4.5px solid #000000 !important; }
        table.excel-table th:hover { background: #bfdbfe !important; }
        table.excel-table th.selected-col { background: #93c5fd !important; color: #000000 !important; border-bottom: 3.5px solid #0284c7 !important; }
        body.dark-mode table.excel-table thead th { background: #1e3a8a !important; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; border-color: #60a5fa !important; }
        table.excel-table tbody tr:nth-child(odd) td { background-color: #ffffff !important; color: #000000 !important; }
        table.excel-table tbody tr:nth-child(even) td { background-color: #fcfdff !important; color: #000000 !important; }
        body.dark-mode table.excel-table tbody tr:nth-child(odd) td { background-color: #0b1326 !important; color: #ffffff !important; border-color: #334155 !important; }
        body.dark-mode table.excel-table tbody tr:nth-child(even) td { background-color: #101c36 !important; color: #ffffff !important; border-color: #334155 !important; }
        table.excel-table td.num-cell { font-family: 'Cairo', 'Tajawal', sans-serif; font-size: 1.32rem; font-weight: 900 !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; direction: ltr; padding: 6px 4px; }
        table.excel-table td[data-col-idx="0"] {
            background-color: #f1f5f9; color: #000000 !important; font-size: 1.16rem; font-weight: 900 !important; padding: 6px 4px;
        }
        table.excel-table tbody td[data-col-idx="13"] {
            background-color: #ede9fe !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; font-size: 1.16rem; font-weight: 900 !important; padding: 6px 4px;
        }
        table.excel-table td[data-col-idx="2"], table.excel-table td[data-col-idx="12"] {
            background-color: #f1f5f9; color: #000000 !important;
            white-space: normal; word-break: break-word;
            font-family: 'Tajawal', sans-serif !important; font-size: 0.80rem !important;
            letter-spacing: -0.45px !important; word-spacing: -1.4px !important;
            line-height: 1.15 !important; font-weight: 700 !important; padding: 4px 4px;
        }
        /* زيادة درجة ألوان الخلفية درجتين مع إرجاع لون التاريخ والملحوظة ورقم التحويلة */
        table.excel-table tbody td[data-col-idx="5"], table.excel-table tbody td[data-col-idx="7"] {
            background-color: #e6f2ff !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; font-weight: 900 !important;
        }
        table.excel-table tbody td[data-col-idx="6"], table.excel-table tbody td[data-col-idx="8"] {
            background-color: #ffeef0 !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; font-weight: 900 !important;
        }
        table.excel-table tbody td[data-col-idx="9"] {
            background-color: #e8fbf0 !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; font-weight: 900 !important;
        }
        table.excel-table tbody td[data-col-idx="10"], table.excel-table tbody td[data-col-idx="11"] {
            background-color: #fef7d6 !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; font-weight: 900 !important; font-size: 1.36rem;
        }
        #preview-table.excel-table tfoot, table.excel-table tfoot { display: table-footer-group !important; }
        #preview-table.excel-table tfoot td, table.excel-table tfoot td {
            font-size: 1.32rem; font-weight: 900 !important;
            background: linear-gradient(180deg, #cbd5e1 0%, #94a3b8 100%) !important;
            background-color: #b0c0d4 !important;
            color: #000000 !important; -webkit-text-fill-color: #000000 !important;
            border: 2px solid #000000 !important; border-top: 5.5px solid #000000 !important; padding: 7px 3px !important;
        }
        table.excel-table tfoot td:first-child {
            font-size: 0.78rem !important; letter-spacing: -0.4px !important; font-weight: 900 !important; padding: 4px 3px !important;
        }
        #report-main-title { background: #eff6ff !important; color: #000000 !important; border: 2px solid #1e3a8a !important; }
        #report-subheader-row { background: #f8fafc !important; border: 1.5px solid #475569 !important; color: #000000 !important; }
        /* ⭐ افتراضي 2: تخفيف الألوان 3 درجات + زيادة سمك الفواصل والخطوط درجة واحدة خاصة في المنطقة العلوية */
        body.preset-2-mode #report-main-title { background: #f8fbff !important; border: 3px solid #000000 !important; font-weight: 900 !important; -webkit-text-stroke: 0.35px #000000; }
        body.preset-2-mode #report-subheader-row { background: #fcfdff !important; border: 2.6px solid #000000 !important; font-weight: 900 !important; -webkit-text-stroke: 0.3px #000000; }
        body.preset-2-mode table.excel-table { border: 5.5px solid #000000 !important; outline: 2px solid #000000 !important; }
        body.preset-2-mode #preview-table.excel-table thead th, body.preset-2-mode table.excel-table thead th {
            background: linear-gradient(180deg, #f3f6fa 0%, #e4ebf3 100%) !important;
            border-left: 2.6px solid #000000 !important; border-right: 2.6px solid #000000 !important;
            border-top: 5.5px solid #000000 !important; border-bottom: 6.5px solid #000000 !important;
            font-weight: 900 !important; -webkit-text-stroke: 0.35px #000000;
            text-align: center !important; vertical-align: middle !important;
        }
        body.preset-2-mode #preview-table.excel-table thead th[data-col-idx="9"], body.preset-2-mode table.excel-table thead th[data-col-idx="9"] span:last-child {
            font-size: 0.86rem !important; white-space: nowrap !important; text-align: center !important;
        }
        body.preset-2-mode table.excel-table tbody td {
            border-left: 2px solid #1e293b !important; border-right: 2px solid #1e293b !important;
            border-top: 2.7px solid #0f172a !important; border-bottom: 2.7px solid #0f172a !important;
            font-weight: 900 !important; padding-left: 3px !important; padding-right: 3px !important;
            text-align: center !important; vertical-align: middle !important;
        }
        body.preset-2-mode #preview-table.excel-table tbody tr:first-child td { border-top: 6.5px solid #000000 !important; }
        body.preset-2-mode #preview-table.excel-table tbody tr:last-child td { border-bottom: 6.5px solid #000000 !important; }
        body.preset-2-mode table.excel-table th[data-col-idx="0"], body.preset-2-mode table.excel-table td[data-col-idx="0"],
        body.preset-2-mode table.excel-table th[data-col-idx="13"], body.preset-2-mode table.excel-table td[data-col-idx="13"],
        body.preset-2-mode table.excel-table th[data-col-idx="9"], body.preset-2-mode table.excel-table td[data-col-idx="9"],
        body.preset-2-mode table.excel-table th[data-col-idx="12"], body.preset-2-mode table.excel-table td[data-col-idx="12"],
        body.preset-2-mode table.excel-table th[data-col-idx="10"], body.preset-2-mode table.excel-table td[data-col-idx="10"],
        body.preset-2-mode table.excel-table th[data-col-idx="11"], body.preset-2-mode table.excel-table td[data-col-idx="11"] {
            border-left: 3.4px solid #000000 !important; border-right: 3.4px solid #000000 !important;
        }
        body.preset-2-mode #preview-table.excel-table tfoot td, body.preset-2-mode table.excel-table tfoot td {
            background: linear-gradient(180deg, #f3f6fa 0%, #e4ebf3 100%) !important;
            border: 2.6px solid #000000 !important; border-top: 6.5px solid #000000 !important; padding-left: 3px !important; padding-right: 3px !important;
            text-align: center !important; vertical-align: middle !important;
        }
        
        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            .ribbon, .settings-panel, .print-area::before, #global-print-header {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                color: #0f172a !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .print-area {
                background: #ffffff !important;
                color: inherit !important;
                padding: 0 !important;
                margin: 0 !important;
                border: none !important;
                box-shadow: none !important;
                max-width: 100% !important;
                width: 100% !important;
            }
            table.excel-table {
                width: 100% !important;
                max-width: 100% !important;
                table-layout: fixed !important;
            }
            table.excel-table th, table.excel-table td {
                border: 1px solid var(--table-border) !important;
                white-space: nowrap !important;
                word-break: keep-all !important;
                padding: 6px 8px !important;
            }
        }

        /* Toasts container & animations */
        #studio-toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 99999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            pointer-events: none;
        }
        .studio-toast {
            pointer-events: auto;
            min-width: 250px;
            max-width: 350px;
            direction: rtl;
            font-family: 'Cairo', 'Tajawal', sans-serif;
            color: #fff;
            padding: 12px 24px;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3);
            font-weight: 800;
            font-size: 0.95rem;
            opacity: 0;
            transform: translateY(-20px) scale(0.95);
            transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), opacity 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), background-color 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), border-color 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), color 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .studio-toast.success {
            background: linear-gradient(135deg, #10b981, #059669);
            border: 1px solid #34d399;
        }
        .studio-toast.info {
            background: linear-gradient(135deg, #0284c7, #0369a1);
            border: 1px solid #38bdf8;
        }
        .studio-toast.error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            border: 1px solid #f87171;
        }
        .studio-toast.show {
            opacity: 1;
            transform: translateY(0) scale(1);
        }

        /* Custom Glassmorphic Modal */
        .reset-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(15, 23, 42, 0.45);
            /* gpu-opt */
            /* gpu-opt */
            z-index: 100000;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }
        .reset-modal-overlay.show {
            opacity: 1;
            pointer-events: auto;
        }
        .reset-modal-container {
            background: rgba(30, 41, 59, 0.65);
            /* gpu-opt */
            /* gpu-opt */
            border: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6);
            border-radius: 20px;
            padding: 30px;
            max-width: 420px;
            width: 90%;
            text-align: center;
            color: #f8fafc;
            transform: scale(0.9);
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            direction: rtl;
            font-family: 'Tajawal', sans-serif;
        }
        .reset-modal-overlay.show .reset-modal-container {
            transform: scale(1);
        }
        .reset-modal-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            animation: none; /* cpu-opt */
        }
        @keyframes pulse-warn {
            0% { transform: scale(1); }
            50% { transform: scale(1.08); filter: drop-shadow(0 0 10px rgba(239, 68, 68, 0.5)); }
            100% { transform: scale(1); }
        }
        .reset-modal-title {
            margin: 0 0 10px 0;
            font-size: 1.25rem;
            font-weight: 900;
            line-height: 1.4;
        }
        .reset-modal-desc {
            margin: 0 0 24px 0;
            font-size: 0.92rem;
            color: #cbd5e1;
            line-height: 1.6;
        }
        .reset-modal-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        .modal-btn {
            font-family: inherit;
            font-size: 0.9rem;
            font-weight: 800;
            padding: 10px 24px;
            border-radius: 14px;
            cursor: pointer;
            transition: transform 0.25s ease, opacity 0.25s ease, background-color 0.25s ease, border-color 0.25s ease, color 0.25s ease;
            border: none;
            display: flex;
            align-items: center;
            gap: 8px;
            user-select: none;
        }
        .modal-btn.cancel {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #cbd5e1;
        }
        .modal-btn.cancel:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            transform: translateY(-1px);
        }
        .modal-btn.ok {
            background: linear-gradient(135deg, #10b981, #059669);
            color: #fff;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
            position: relative;
            overflow: hidden;
        }
        .modal-btn.ok:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        }
        .modal-btn.ok:active {
            transform: translateY(0);
        }
        /* SVG Circle progress styles */
        .progress-ring {
            transform: rotate(-90deg);
        }
        .progress-ring__circle {
            transition: stroke-dashoffset 0.1s linear;
        }
    </style>
</head>
<body<?= empty($_GET['inModal']) ? ' class="has-sidebar"' : '' ?>>
<?php if (empty($_GET['inModal']) && file_exists(__DIR__ . '/includes/header.php')) { $header_theme_class = 'header-theme-reports'; include __DIR__ . '/includes/header.php'; } ?>

<!-- Luxury Ribbon Toolbar -->
<div class="ribbon no-print">
    <!-- Right Side: 8 Presets (افتراضي 1..4 + نمط 1..4) -->
    <div style="display: flex; gap: 5px; align-items: center; flex-wrap: nowrap; flex-shrink: 0;">
        <div id="presets-container" style="display:flex; gap:5px; flex-wrap: nowrap;">
            <!-- Preset buttons rendered via JS -->
        </div>
    </div>

    <!-- Center/Left Side: Controls & Live Search -->
        <div style="display: flex; gap: 5px; align-items: center; flex-wrap: nowrap; flex-shrink: 0;">
        <!-- Live Quick Search Box -->
        <input type="text" id="live-search-input" placeholder="🔍 بحث سريع..." oninput="filterTableRows(this.value)" style="padding: 4px 10px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.3); background: rgba(0,0,0,0.3); color: #fff; font-family: inherit; font-size: 0.8rem; outline: none; width: 120px; height: 30px; box-sizing: border-box;">

        <script>
        function saveCurrentPresetAndLock() {
            const activeIdx = (typeof currentPresetIndex === 'number') ? currentPresetIndex : (window.currentPresetIndex || 0);
            if (activeIdx < 4) {
                if (typeof showToast === 'function') showToast('🔒 القوالب (افتراضي 1 إلى افتراضي 4) مثبتة نهائياً — خصص واحفظ في (نمط 1 إلى نمط 4)', 'info');
                return;
            }
            if (typeof saveCurrentPreset === 'function') {
                saveCurrentPreset(activeIdx);
            }
        }
        function shareCurrentLedgerReportFromPreview() {
            if (window.parent && window.parent !== window && typeof window.parent.shareCurrentLedgerReport === 'function') {
                window.parent.shareCurrentLedgerReport(window.currentPresetIndex || 0, 'كشف الحساب');
            } else if (typeof window.shareCurrentLedgerReport === 'function') {
                window.shareCurrentLedgerReport(window.currentPresetIndex || 0, 'كشف الحساب');
            } else if (typeof window.openLedgerWhatsAppModal === 'function') {
                window.openLedgerWhatsAppModal();
            }
        }
        function openLedgerWhatsAppFromPreview() {
            if (window.parent && window.parent !== window && typeof window.parent.openLedgerWhatsAppModal === 'function') {
                window.parent.openLedgerWhatsAppModal();
            } else if (typeof window.openLedgerWhatsAppModal === 'function') {
                window.openLedgerWhatsAppModal();
            }
        }
        </script>

        <button class="ribbon-btn" onclick="executePrintWithPermission()" style="--btn-color: #0ea5e9;">
            <span style="font-size: 1.05rem;">🖨️</span> طباعة
        </button>

        <button class="ribbon-btn" onclick="shareCurrentLedgerReportFromPreview()" style="--btn-color: #3b82f6;" title="مشاركة كشف الحساب عبر مختلف التطبيقات">
            <span style="font-size: 1.05rem;">🔗</span> مشاركة
        </button>

        <button class="ribbon-btn" onclick="openLedgerWhatsAppFromPreview()" style="--btn-color: #25d366;" title="إرسال كشف الحساب عبر واتساب">
            <span style="font-size: 1.05rem;">💬</span> واتساب
        </button>

        <!-- Settings and Save Group -->
        <div style="display: flex; align-items: center; gap: 6px; background: rgba(255,255,255,0.06); padding: 2px 6px; border-radius: 14px; border: 1px solid rgba(255,255,255,0.12);">
            <button class="ribbon-btn" onclick="toggleSettingsPanel()" style="--btn-color: #eab308; margin:0;">
                <span style="font-size: 1.05rem;">⚙️</span> إعدادات التصميم
            </button>
            <button class="ribbon-btn" id="mega-save-btn" onclick="saveCurrentPresetAndLock()" style="--btn-color: #10b981; font-weight: 900; margin:0;">
                <span style="font-size: 1.05rem;">💾</span> حفظ التصميم وتعميمه للكل
            </button>
        </div>

        <button class="ribbon-btn" onclick="toggleDarkMode()" style="--btn-color: #a855f7;">
            <span style="font-size: 1.05rem;">🌙</span> الوضع الليلي
        </button>
        <button class="ribbon-btn" onclick="window.location.reload()" style="--btn-color: #10b981;">
            <span style="font-size: 1.05rem;">🔄</span> تحديث التقرير
        </button>
        <button class="ribbon-btn" onclick="try{sessionStorage.removeItem('gl_open_preset_idx');}catch(e){} if(window.parent && window.parent !== window && typeof window.parent.closeLedgerPresetModal==='function'){window.parent.closeLedgerPresetModal();}else if(window.parent && window.parent !== window && window.parent.document.getElementById('preset-preview-modal')){window.parent.document.getElementById('preset-preview-modal').style.display='none';}else if(typeof window.magaiesGoBackStepLIFO==='function'){window.magaiesGoBackStepLIFO();}else{window.history.back();}" style="background: linear-gradient(135deg, #ef4444, #dc2626) !important; color: #ffffff !important; border: 2px solid #fca5a5 !important; font-weight: 900 !important; font-size: 0.95rem !important; padding: 5px 16px !important; border-radius: 12px !important; box-shadow: 0 4px 14px rgba(239,68,68,0.5) !important; flex-shrink: 0;">
            <span style="font-size: 1.15rem; font-weight: 900; line-height: 1;">⬅</span> رجوع
        </button>
    </div>
</div>

<!-- Pro Studio Dropdown Panel with Slide Animation -->
<?php include 'includes/studio-settings-panel.php'; ?>
<!-- Print Area - Paper Sheet Layout View -->
<div class="print-area paper-landscape" id="print-area-wrapper">
    <div id="print-top-bar" class="print-meta-bar" style="display:none;"></div>
    
    <!-- Company Header Area -->
    <div class="company-header report-header" id="main-company-header">
        <!-- Right Side: Company Details -->
        <div id="company-info-block" style="flex: 1; text-align: right; color: var(--text-color);">
            <h2 id="hdr-c-name" style="margin: 0 0 4px 0; font-size: 1.5rem; font-weight: 900;"></h2>
            <p id="hdr-c-reg" style="margin: 0 0 2px 0; font-size: 0.9rem; font-weight: 600;"></p>
            <p id="hdr-c-vat" style="margin: 0 0 2px 0; font-size: 0.9rem; font-weight: 600;"></p>
            <p id="hdr-c-phone" style="margin: 0 0 2px 0; font-size: 0.9rem; font-weight: 600;"></p>
            <p id="hdr-c-addr" style="margin: 0 0 2px 0; font-size: 0.9rem; font-weight: 600;"></p>
        </div>

        <!-- Center Side: Report Title -->
        <div style="flex: 1; text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%;">
            <h2 style="margin: 0; padding: 8px 22px; background: rgba(0,0,0,0.04); border-radius: 8px; border: 2px solid var(--text-color); font-size: 1.5rem; font-weight: 900;" id="report-main-title">دفتر الأستاذ العام</h2>
        </div>

        <!-- Left Side: Logo Area -->
        <div id="company-logo-block" style="flex: 1; text-align: left; display: flex; align-items: center; justify-content: flex-end; height: 100%;">
            <div class="company-logo-wrap">
                <img id="company-logo" src="" alt="شعار الشركة" style="max-height: 100%; max-width: 100%; object-fit: contain;">
            </div>
        </div>
    </div>

    <!-- Subheader Row: 3-column flex layout (Right: Customer, Center: Date, Left: Period) -->
    <div id="report-subheader-row" style="display: flex; justify-content: space-between; align-items: center; margin: 12px 0 16px 0; padding: 10px 18px; background: rgba(0,0,0,0.02); border-radius: 8px; border: 1px solid rgba(0,0,0,0.12); font-family: 'Tajawal', sans-serif;">
        <!-- Right Column: Customer Name -->
        <div style="flex: 1; text-align: right;">
            <span id="report-customer-name-lbl" style="font-size: 1.4rem; font-weight: 900; color: var(--text-color);"></span>
        </div>
        
        <!-- Center Column: Report Date -->
        <div style="flex: 1; text-align: center;">
            <span id="report-date-lbl" style="font-size: 1.4rem; font-weight: 900; color: var(--text-color);"></span>
        </div>
        
        <!-- Left Column: Period -->
        <div style="flex: 1; text-align: left;">
            <span id="report-period-lbl" style="font-size: 1.15rem; font-weight: 800; color: var(--text-color);"></span>
        </div>
    </div>

    <!-- Table -->
    <table class="excel-table font-newsons" id="preview-table">
        <thead id="preview-thead">
            <!-- Headers rendered via JS -->
        </thead>
        <tbody id="preview-tbody">
            <!-- Body rendered via JS -->
        </tbody>
        <tfoot id="preview-tfoot">
            <!-- Summary totals row rendered via JS -->
        </tfoot>
    </table>
    
    <div id="print-footer-bar" class="print-meta-bar print-meta-footer" style="display:none;"></div>
</div>

<!-- Simple Context Menu for Preview Ledger -->
<div id="preview-context-menu" style="position: fixed; display: none; background: rgba(15, 23, 42, 0.96); border: 1px solid rgba(56, 189, 248, 0.5); border-radius: 10px; padding: 6px 0; z-index: 999999;  min-width: 220px; box-shadow: 0 15px 30px rgba(0,0,0,0.6), 0 0 15px rgba(56, 189, 248, 0.3); direction: rtl; font-family: 'Tajawal', sans-serif;">
    <div id="preview-ctx-drilldown" style="padding: 12px 18px; color: #fff; cursor: pointer; font-size: 0.95rem; font-weight: 800; display: flex; justify-content: space-between; align-items: center; transition: all 0.2s;">
        <span>🔗 الذهاب إلى أصل السند</span><span style="color:#38bdf8; font-size:0.8rem;">◀</span>
    </div>
</div>

<!-- Long Press HUD Overlay for 8-second Save & Lock -->
<?php include 'includes/studio-modals.php'; ?>
<script>
try {
    if ('caches' in window) { caches.keys().then(function(ks){ ks.forEach(function(k){ caches.delete(k); }); }); }
    window.addEventListener('keydown', function(e) {
        if (e.key === 'F5' || ((e.ctrlKey || e.metaKey) && (e.key === 'r' || e.key === 'R'))) {
            e.preventDefault();
            e.stopPropagation();
            window.location.reload();
        }
    }, true);
} catch(e){}
</script>
<script src="js/localforage.min.js"></script>
<script src="js/app.js?v=<?= file_exists(__DIR__ . '/js/app.js') ? filemtime(__DIR__ . '/js/app.js') : time() ?>"></script>
<script src="js/general-ledger.js?v=<?= file_exists(__DIR__ . '/js/general-ledger.js') ? filemtime(__DIR__ . '/js/general-ledger.js') : time() ?>"></script>
<script src="js/preview-ledger.js?v=<?= file_exists(__DIR__ . '/js/preview-ledger.js') ? filemtime(__DIR__ . '/js/preview-ledger.js') : time() ?>"></script>
<script defer src="js/erp-whatsapp-suite.js?v=20261113_v36"></script>

<!-- bg-media lazy-loaded via includes/header.php -->
<script src="js/magaiees_back.js?v=2026_back_v2" defer></script>
<!-- smart-guide lazy-loaded via includes/header.php -->
</body>
</html>
