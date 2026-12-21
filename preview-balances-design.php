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
    <title>معاينة وتصميم الأرصدة | السيطرة ERP</title>
    <!-- Non-blocking font load for weak/offline internet + instant zero-animation popup render -->
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <style id="popup-zero-lag">*,*::before,*::after{backdrop-filter:none!important;-webkit-backdrop-filter:none!important;animation:none!important;}</style>
    
    <style id="dynamic-paper-style">
        @page { size: A4 portrait; margin: 6mm; }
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
        table.excel-table.theme-gold th { 
            background: #b45309 !important; 
            color: #ffffff !important; 
            border-color: #78350f !important; 
            font-weight: 800 !important; 
            text-shadow: none !important; 
        }
        table.excel-table.theme-gold td { 
            border-color: #fde68a !important; 
        }
        table.excel-table.theme-gold tbody tr:nth-child(even) { 
            background: #fffde7 !important; 
        }
        table.excel-table.theme-gold tbody tr:nth-child(odd) { 
            background: #ffffff !important; 
        }
        table.excel-table.theme-gold tfoot td { 
            background: #fef3c7 !important; 
            color: #78350f !important; 
            font-weight: 900 !important; 
            border-color: #d97706 !important; 
        }
        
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

        /* Pure Black & White Theme (Zero Colors, Pure White BG, Pure Black Text & Borders) */
        table.excel-table.theme-pure-bw { background: #ffffff !important; color: #000000 !important; border: 4px solid #000000 !important; }
        table.excel-table.theme-pure-bw th, table.excel-table.theme-pure-bw td { background: #ffffff !important; background-image: none !important; color: #000000 !important; border: 2.2px solid #000000 !important; filter: none !important; text-shadow: none !important; }
        table.excel-table.theme-pure-bw thead tr { border-bottom: 3.5px solid #000000 !important; background: #ffffff !important; }
        table.excel-table.theme-pure-bw thead th:hover { background: #f8fafc !important; color: #000000 !important; }
        table.excel-table.theme-pure-bw tbody tr, table.excel-table.theme-pure-bw tbody tr:nth-child(even) td, table.excel-table.theme-pure-bw tbody tr:nth-child(odd) td { background: #ffffff !important; color: #000000 !important; filter: none !important; }
        table.excel-table.theme-pure-bw tfoot tr { border-top: 3.5px solid #000000 !important; background: #ffffff !important; }
        table.excel-table.theme-pure-bw tfoot td { background: #ffffff !important; color: #000000 !important; border-color: #000000 !important; font-weight: 900 !important; }
        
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

        /* Auditor Review Cell Toggle (Permanent Black BG + Vivid Yellow Text until clicked again) */
        html body table.excel-table tbody tr td.auditor-cell-checked,
        html body table.excel-table tbody tr td.focused-num,
        html body table.excel-table tfoot tr td.auditor-cell-checked,
        html body table.excel-table.theme-pure-bw tbody tr td.auditor-cell-checked,
        html body table.excel-table.theme-pure-bw tbody tr td.focused-num,
        html body table tbody tr td.auditor-cell-checked *,
        html body table tbody tr td.focused-num * {
            background: #000000 !important;
            background-color: #000000 !important;
            background-image: none !important;
            color: #facc15 !important;
            -webkit-text-fill-color: #facc15 !important;
            font-weight: 900 !important;
            box-shadow: inset 0 0 0 1.5px #facc15 !important;
            text-shadow: none !important;
            transform: none !important;
        }
        @media print {
            html body table.excel-table tbody tr td.auditor-cell-checked,
            html body table.excel-table tbody tr td.focused-num,
            html body table.excel-table tfoot tr td.auditor-cell-checked,
            html body table tbody tr td.auditor-cell-checked *,
            html body table tbody tr td.focused-num * {
                background: transparent !important; box-shadow: none !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important;
            }
        }

        /* Hide injected global navigation header on preview page */
        header.premium-header, .global-header, .navbar<?= !empty($_GET['inModal']) ? ', .global-sidebar' : '' ?> {
            display: none !important;
        }

        body {
            margin: 0; padding: 0;
            font-family: 'Tajawal', sans-serif;
            background-color: var(--bg-page);
            color: var(--text-color);
            transition: background 0.3s, color 0.3s;
        }

        /* Luxury Ribbon Toolbar with Pill Buttons */
        .ribbon {
            position: sticky; top: 0; z-index: 1000;
            background: var(--ribbon-bg); color: var(--ribbon-text);
            padding: 10px 20px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            border-bottom: 3px solid #0284c7;
            flex-wrap: wrap; gap: 10px;
        }
        @keyframes shimmer-sweep {
            0% { transform: translateX(-150%) skewX(-25deg); }
            100% { transform: translateX(250%) skewX(-25deg); }
        }

        .ribbon-btn {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.12), rgba(30, 41, 59, 0.7));
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: white; padding: 8px 18px; border-radius: 22px; font-family: inherit; font-weight: 900;
            cursor: pointer; transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), border-color 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); font-size: 0.88rem; display: inline-flex; align-items: center; gap: 6px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25), inset 0 1px 1px rgba(255, 255, 255, 0.3);
            /* gpu-opt */
        }
        .ribbon-btn::after {
            content: ''; position: absolute; top: 0; left: 0; width: 50%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.45), transparent);
            transform: translateX(-150%) skewX(-25deg); pointer-events: none;
        }
        .ribbon-btn:hover::after { animation: shimmer-sweep 0.75s ease-in-out forwards; }
        .ribbon-btn:hover {
            transform: translateY(-4px) scale(1.06);
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.35), rgba(3, 105, 161, 0.8)); border-color: #38bdf8;
            box-shadow: 0 10px 25px rgba(56, 189, 248, 0.45);
        }
        .ribbon-btn:active { transform: translateY(0); }
        
        .preset-btn {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, rgba(255,255,255,0.12), rgba(15,23,42,0.8));
            border: 1.5px solid rgba(255,255,255,0.25);
            color: #f1f5f9; padding: 8px 18px; border-radius: 24px; font-family: inherit; font-size: 0.92rem;
            cursor: pointer; transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), border-color 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.35s cubic-bezier(0.34, 1.56, 0.64, 1); font-weight: 900; display: inline-flex; align-items: center; gap: 8px;
            box-shadow: 0 6px 18px rgba(0,0,0,0.3), inset 0 1px 1px rgba(255,255,255,0.3);
            /* gpu-opt */ /* gpu-opt */
        }
        .preset-btn::after {
            content: ''; position: absolute; top: 0; left: 0; width: 50%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.45), transparent);
            transform: translateX(-150%) skewX(-25deg); pointer-events: none;
        }
        .preset-btn:hover::after { animation: shimmer-sweep 0.75s ease-in-out forwards; }
        .preset-btn:hover:not(.active) {
            background: linear-gradient(135deg, rgba(56,189,248,0.35), rgba(3,105,161,0.8));
            border-color: #38bdf8; color: #ffffff !important; transform: translateY(-4px) scale(1.08);
            box-shadow: 0 12px 28px rgba(56,189,248,0.5), 0 0 20px rgba(56,189,248,0.3);
        }
        .preset-btn.active {
            background: linear-gradient(135deg, rgba(16,185,129,0.5), rgba(4,120,87,0.9)) !important;
            border-color: #34d399 !important; color: #ffffff !important;
            box-shadow: 0 8px 25px rgba(16,185,129,0.55), inset 0 1px 1px rgba(255,255,255,0.5);
            transform: scale(1.05);
        }

        /* Old panel styles removed - now controlled by css/studio-panel.css */

        /* Printable Area - Realistic Solid Paper Sheet Boundary */
        .print-area {
            padding: 16px 14px;
            margin: 14px auto 35px auto;
            background: var(--table-bg);
            color: var(--text-color);
            border: 2px solid #2b1d0e;
            border-radius: 4px;
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15), 0 2px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, opacity 0.3s ease, background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
            box-sizing: border-box;
            position: relative;
        }

        body.dark-mode .print-area {
            border-color: #334155;
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.6);
        }

        .print-area.paper-portrait { max-width: 920px !important; width: 92% !important; min-height: 297mm; }
        .print-area.paper-landscape { max-width: 99% !important; width: 99% !important; }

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

        /* Royal Beige & Sculpted Frame Table (Outer +4 = 4px, Inner +3 = 2.2px, Distinct Header Row) */
        table.excel-table {
            width: 100%; border-collapse: collapse; table-layout: auto;
            background: #fdfaf5; color: #1c1208;
            border: 4px solid #2b1d0e !important;
            font-family: 'Cairo', 'Tajawal', sans-serif !important;
            letter-spacing: -0.2px;
        }
        table.excel-table th, table.excel-table td {
            border: 2.2px solid #6b533b !important;
            padding: 7px 10px; text-align: center; font-size: 0.94rem; color: #1c1208;
            font-family: 'Cairo', 'Tajawal', sans-serif !important;
            letter-spacing: -0.18px;
            white-space: nowrap !important; word-break: keep-all !important;
        }
        table.excel-table thead tr {
            border-bottom: 3.5px solid #2b1d0e !important;
        }
        table.excel-table thead th {
            background: linear-gradient(180deg, #eadbc4 0%, #dcc7a6 100%);
            color: #1c1208;
            font-weight: 900 !important;
            font-size: 0.80rem;
            letter-spacing: -0.25px;
            padding: 7px 3px !important;
            text-align: center !important;
            cursor: pointer; position: relative; user-select: none;
            white-space: nowrap !important; word-break: keep-all !important;
        }
        table.excel-table thead th[data-col-idx="0"] { font-size: 0.98rem; text-align: center !important; }
        table.excel-table thead th:hover { background: #d4bc94 !important; }
        table.excel-table thead th.selected-col { background: #fef3c7 !important; color: #78350f !important; border-bottom: 3.5px solid #b45309 !important; }
        body.dark-mode table.excel-table thead th.selected-col { background: #78532a !important; color: #fde68a !important; border-bottom-color: #fbbf24 !important; }
        
        table.excel-table td.num-cell { font-family: 'Cairo', 'Inter', sans-serif !important; font-weight: 900 !important; direction: ltr; letter-spacing: -0.15px; white-space: nowrap !important; padding: 6px 6px; }
        table.excel-table td[data-col-idx="1"] { font-family: 'Cairo', 'Inter', sans-serif !important; font-weight: 900 !important; direction: ltr; letter-spacing: -0.2px; white-space: nowrap !important; padding: 6px 6px; }
        table.excel-table td[data-col-idx="0"] { font-family: 'Tajawal', sans-serif !important; letter-spacing: -0.1px; white-space: normal !important; line-height: 1.3; padding: 6px 10px; }

        /* Elegant Warm Beige Palette (No Harsh Blue Overrides) */
        table.excel-table tbody tr:nth-child(even) td { filter: brightness(0.985); }
        table.excel-table tfoot tr { border-top: 3.5px solid #2b1d0e !important; }
        table.excel-table tfoot td { font-weight: 900 !important; background: #e8dcc8 !important; color: #1c1208 !important; font-size: 1.12rem; padding: 7px 6px; }
        
        @page { size: A4 portrait; margin: 6mm; }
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
                table-layout: auto !important;
                border: 4px solid #2b1d0e !important;
            }
            table.excel-table th, table.excel-table td {
                border: 2.2px solid #6b533b !important;
                white-space: nowrap !important;
                word-break: keep-all !important;
                padding: 6px 8px !important;
            }
            table.excel-table thead tr { border-bottom: 3.5px solid #2b1d0e !important; }
            table.excel-table tfoot tr { border-top: 3.5px solid #2b1d0e !important; }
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
    <!-- Right Side: 6 Presets -->
    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
        <div id="presets-container" style="display:flex; gap:8px; flex-wrap: wrap;">
            <!-- Preset buttons rendered via JS -->
        </div>
    </div>

    <!-- Center/Left Side: Controls & Live Search -->
    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
        <!-- Live Quick Search Box -->
        <input type="text" id="live-search-input" placeholder="🔍 بحث سريع..." oninput="filterTableRows(this.value)" style="padding: 6px 14px; border-radius: 18px; border: 1px solid rgba(255,255,255,0.3); background: rgba(0,0,0,0.3); color: #fff; font-family: inherit; font-size: 0.85rem; outline: none; width: 140px;">

        
        <script>
        function saveCurrentPresetAndLock() {
            const activeIdx = (typeof currentPresetIndex === 'number') ? currentPresetIndex : (window.currentPresetIndex || 0);
            if (activeIdx < (typeof FIXED_FACTORY_COUNT_BAL !== 'undefined' ? FIXED_FACTORY_COUNT_BAL : 9)) {
                if (typeof saveCurrentPreset === 'function') saveCurrentPreset(activeIdx);
                return;
            }
            if (typeof saveCurrentPreset === 'function') {
                saveCurrentPreset(activeIdx);
                let presets = getSavedPresets();
                if (presets[activeIdx]) {
                    presets[activeIdx].isLocked = false;
                    savePresets(presets);
                    syncPresetsToDB(typeof PRESETS_STORAGE_KEY !== 'undefined' ? PRESETS_STORAGE_KEY : 'balances_preview_presets_v32', presets);
                }
            }
        }
        </script>
                <!-- Settings and Save Group -->
        <div style="display: flex; align-items: center; gap: 6px; background: rgba(255,255,255,0.06); padding: 2px 6px; border-radius: 14px; border: 1px solid rgba(255,255,255,0.12);">
            <button class="ribbon-btn" onclick="toggleSettingsPanel()" style="background: linear-gradient(135deg, #eab308, #ca8a04); border:none; margin:0;">
                <span>⚙️</span> إعدادات التصميم
            </button>
            <button class="ribbon-btn" id="mega-save-btn" onclick="saveCurrentPresetAndLock()" style="background: linear-gradient(135deg, #10b981, #059669); color: #fff; border:none; margin:0;">
                <span>💾</span> حفظ التصميم وتعميمه للكل
            </button>
        </div>
        <button class="ribbon-btn" onclick="executePrintWithPermission()" style="background: linear-gradient(135deg, #0ea5e9, #0284c7); border:none;">🖨️ طباعة</button>
        <button class="ribbon-btn" onclick="toggleDarkMode()">🌙 عكس الألوان</button>
        <button class="ribbon-btn" onclick="if(window.parent && window.parent !== window && typeof window.parent.closeBalancesPresetModal==='function'){window.parent.closeBalancesPresetModal();}else if(window.parent && window.parent !== window && window.parent.document.getElementById('preset-preview-modal')){window.parent.document.getElementById('preset-preview-modal').style.display='none';}else if(typeof window.magaiesGoBackStepLIFO==='function'){window.magaiesGoBackStepLIFO();}else{window.location.href='mainbalances-report.php';}" style="background: linear-gradient(135deg, #ef4444, #dc2626) !important; color: #ffffff !important; border: 2px solid #fca5a5 !important; font-weight: 900 !important; font-size: 0.96rem !important; padding: 6px 18px !important; border-radius: 12px !important; box-shadow: 0 4px 14px rgba(239,68,68,0.5) !important; flex-shrink: 0;">⬅ رجوع</button>
    </div>
</div>

<!-- Pro Studio Dropdown Panel with Slide Animation -->
<?php include 'includes/studio-settings-panel.php'; ?>
<!-- Print Area - Paper Sheet Layout View -->
<div class="print-area paper-portrait" id="print-area-wrapper">
    <div id="print-top-bar" class="print-meta-bar" style="display:none;"></div>
    
    <!-- Company Header Area -->
    <div class="company-header report-header" id="main-company-header">
        <!-- Right Side: Company Details -->
        <div id="company-info-block" style="flex: 1; text-align: right; color: var(--text-color);">
            <h2 id="hdr-c-name" style="margin: 0 0 4px 0; font-size: 1.18rem; font-weight: 900;"></h2>
            <p id="hdr-c-reg" style="margin: 0 0 2px 0; font-size: 0.9rem; font-weight: 600;"></p>
            <p id="hdr-c-vat" style="margin: 0 0 2px 0; font-size: 0.9rem; font-weight: 600;"></p>
            <p id="hdr-c-phone" style="margin: 0 0 2px 0; font-size: 0.9rem; font-weight: 600;"></p>
            <p id="hdr-c-addr" style="margin: 0 0 2px 0; font-size: 0.9rem; font-weight: 600;"></p>
        </div>

        <!-- Center Side: Report Title -->
        <div style="flex: 1; text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%;">
            <h2 style="margin: 0; padding: 8px 18px; background: rgba(0,0,0,0.04); border-radius: 8px; border: 2px solid var(--text-color); font-size: 1.3rem;">تقرير الأرصدة التجميعية</h2>
            <p style="margin: 6px 0 0 0; font-size: 0.95rem; opacity: 0.85;" id="report-date-lbl"></p>
        </div>

        <!-- Left Side: Logo Area -->
        <div id="company-logo-block" style="flex: 1; text-align: left; display: flex; align-items: center; justify-content: flex-end; height: 100%;">
            <div class="company-logo-wrap">
                <img id="company-logo" src="" alt="شعار الشركة" style="max-height: 100%; max-width: 100%; object-fit: contain;">
            </div>
        </div>
    </div>

    <!-- Subheader Row matching General Ledger Multi-Currency Design -->
    <div id="report-subheader-row" style="display: flex; justify-content: space-between; align-items: center; margin: 12px 0 16px 0; padding: 10px 18px; background: rgba(0,0,0,0.02); border-radius: 8px; border: 1px solid rgba(0,0,0,0.12); font-family: 'Tajawal', sans-serif;">
        <div style="flex: 1; text-align: right;"><span id="report-customer-name-lbl" style="font-size: 1.25rem; font-weight: 900; color: var(--text-color);">الأرصدة التجميعية متعددة العملات</span></div>
        <div style="flex: 1; text-align: center;"><span id="report-date-sub-lbl" style="font-size: 1.2rem; font-weight: 900; color: var(--text-color);"><?= date('Y-m-d') ?></span></div>
        <div style="flex: 1; text-align: left;"><span id="report-period-lbl" style="font-size: 1.1rem; font-weight: 800; color: var(--text-color);">محلي (SDG) ⇄ أجنبي (USD)</span></div>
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

<!-- Right-Click Context Menu for Partner Rows in Preview Page -->
<div id="partnerContextMenu" style="display:none; position:fixed; z-index:1000000; background:rgba(15, 23, 42, 0.98);   border:1px solid rgba(56, 189, 248, 0.4); border-radius:12px; box-shadow:0 20px 50px rgba(0,0,0,0.8), 0 0 20px rgba(56,189,248,0.3); padding:8px; width:260px; color:#f8fafc; font-family:'Tajawal', sans-serif; text-align:right;">
    <div id="partnerMenuHeader" style="font-weight:bold; font-size:0.88rem; color:#38bdf8; padding:8px 12px; border-bottom:1px solid rgba(255,255,255,0.1); margin-bottom:6px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">اسم الحساب</div>
    <div id="gotoLedgerItem" onclick="window.goToPartnerLedgerFromPreview()" style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:8px; cursor:pointer; font-weight:bold; font-size:0.9rem; transition:all 0.2s;" onmouseover="this.style.background='rgba(56,189,248,0.2)'; this.style.color='#38bdf8';" onmouseout="this.style.background='transparent'; this.style.color='#f8fafc';">
        <span style="font-size:1.2rem;">📖</span>
        <span>الذهاب إلى دفتر الأستاذ العام (GL)</span>
    </div>
</div>

<!-- Long Press HUD Overlay for 8-second Save & Lock -->
<?php include 'includes/studio-modals.php'; ?>
<script src="js/localforage.min.js"></script>
<script>if ('caches' in window) { caches.keys().then(ks => ks.forEach(k => { if (!k.includes('bal-sync-v10')) caches.delete(k); })).catch(()=>{}); }</script>
<script src="js/app.js?v=<?= file_exists(__DIR__ . '/js/app.js') ? filemtime(__DIR__ . '/js/app.js') : time() ?>_v30"></script>
<script src="js/preview-balances.js?v=<?= file_exists(__DIR__ . '/js/preview-balances.js') ? filemtime(__DIR__ . '/js/preview-balances.js') : time() ?>_v30"></script>

<!-- bg-media lazy-loaded via includes/header.php -->
<script src="js/magaiees_back.js?v=2026_back_v2" defer></script>
<script src="js/entity-smart-ai-context.js?v=<?= file_exists(__DIR__ . '/js/entity-smart-ai-context.js') ? filemtime(__DIR__ . '/js/entity-smart-ai-context.js') : time() ?>" defer></script>
<script src="js/md-delayed-tooltips.js?v=<?= file_exists(__DIR__ . '/js/md-delayed-tooltips.js') ? filemtime(__DIR__ . '/js/md-delayed-tooltips.js') : time() ?>" defer></script>
</body>
</html>
