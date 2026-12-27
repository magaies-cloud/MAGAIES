<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

// preview-balances-design.php
// Excel-Style Preview Page for Balances - Pro Edition with Studio Tabs & Page Setup
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>معاينة وتصميم الفواتير | السيطرة ERP</title>
    <!-- Professional Arabic & Number Fonts Suite -->
    <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;600;800&family=Almarai:wght@400;700;800&family=Amiri:ital,wght@0,400;0,700;1,400&family=Cairo:wght@400;600;800;900&family=Changa:wght@400;600;800&family=Tajawal:wght@400;500;700;800;900&family=JetBrains+Mono:wght@400;600;800&family=Roboto+Mono:wght@400;600;800&family=Fira+Code:wght@400;600;800&family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Roboto:wght@400;500;700&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    
    <!-- Invoice Base Styles -->
    <link rel="stylesheet" href="css/print-invoice.css?v=20261029_fast">
    
    <style id="dynamic-paper-style">
        @page { size: A4 portrait; margin: 10mm; }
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
        .inv-doc {
            width: 100%;
            max-width: 800px;
            margin: 0 auto 30px auto;
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
            border-radius: 8px;
            overflow: hidden;
        }
        @media print {
            .inv-doc { box-shadow: none !important; border-radius: 0 !important; max-width: none !important; margin: 0 !important; }
        }

        table.inv-table.theme-gold th { background: #b45309 !important; color: #ffffff !important; border-color: #78350f !important; font-weight: 800 !important; text-shadow: none !important; }
        table.inv-table.theme-gold td { border-color: #fde68a !important; }
        table.inv-table.theme-gold tbody tr:nth-child(even) { background: #fffde7 !important; }
        table.inv-table.theme-gold tbody tr:nth-child(odd) { background: #ffffff !important; }
        
        table.inv-table.theme-lightblue th { background: #0284c7 !important; color: #ffffff !important; border-color: #0369a1 !important; }
        table.inv-table.theme-lightblue td { border-color: #bae6fd !important; }
        
        table.inv-table.theme-slate th { background: #475569 !important; color: #ffffff !important; border-color: #334155 !important; }
        table.inv-table.theme-slate td { border-color: #cbd5e1 !important; }

        table.inv-table.theme-classic-navy th { background: #1e3a8a !important; color: #ffffff !important; border-color: #172554 !important; }
        table.inv-table.theme-classic-navy td { border-color: #dbeafe !important; }

        table.inv-table.theme-emerald-pro th { background: #065f46 !important; color: #ffffff !important; border-color: #022c22 !important; }
        table.inv-table.theme-emerald-pro td { border-color: #d1fae5 !important; }

        table.inv-table.theme-modern-slate th { background: #334155 !important; color: #ffffff !important; border-color: #0f172a !important; }
        table.inv-table.theme-modern-slate td { border-color: #e2e8f0 !important; }

        table.inv-table.theme-luxury-gold th { background: #78350f !important; color: #ffffff !important; border-color: #451a03 !important; }
        table.inv-table.theme-luxury-gold td { border-color: #fef3c7 !important; }

        table.inv-table.theme-luxury-black th { background: #0a0a0a !important; color: #f5f5f5 !important; border-color: #000000 !important; font-weight: 900 !important; text-shadow: 0 1px 2px rgba(0,0,0,0.5); letter-spacing: 0.3px; }
        table.inv-table.theme-luxury-black td { border-color: #1a1a1a !important; color: #171717 !important; font-weight: 600 !important; }
        table.inv-table.theme-luxury-black tbody tr:nth-child(even) { background: #fafafa !important; }
        table.inv-table.theme-luxury-black tbody tr:nth-child(odd) { background: #ffffff !important; }
        table.inv-table.theme-luxury-black tfoot td { background: #171717 !important; color: #f5f5f5 !important; font-weight: 900 !important; border-color: #000000 !important; }
        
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

        /* Studio Tabs Dark-Gold Header Bar */
        .studio-tabs {
            display: flex; justify-content: space-between; align-items: center;
            background: linear-gradient(135deg, #ca8a04, #854d0e);
            color: #ffffff; padding: 8px 14px; border-radius: 10px;
            margin-bottom: 12px; box-shadow: 0 4px 12px rgba(133, 77, 14, 0.25);
        }
        body.dark-mode .studio-tabs {
            background: linear-gradient(135deg, #854d0e, #451a03);
        }
        .studio-tab-btn {
            background: rgba(255, 255, 255, 0.15); border: 1px solid rgba(255, 255, 255, 0.3);
            color: #ffffff !important; padding: 6px 18px; border-radius: 18px;
            font-family: inherit; font-weight: 800; cursor: pointer; transition: transform 0.25s, opacity 0.25s, background-color 0.25s, border-color 0.25s, color 0.25s; font-size: 0.88rem;
        }
        .studio-tab-btn.active {
            background: #ffffff !important; color: #854d0e !important; font-weight: 900;
            box-shadow: 0 3px 10px rgba(0,0,0,0.25); border-color: #ffffff; transform: translateY(-1px);
        }
        .studio-tab-btn:hover:not(.active) {
            background: rgba(255, 255, 255, 0.3); color: #ffffff !important;
        }

        /* Yellow Studio Dropdown Panel with Slide-Down Animation */
        @keyframes studioSlideDown {
            from { opacity: 0; transform: translateY(-12px); max-height: 0; }
            to { opacity: 1; transform: translateY(0); max-height: 500px; }
        }


        
        .panel-card {
            background: rgba(255,255,255,0.7);
            border: 1px solid rgba(202, 138, 4, 0.4);
            border-radius: 8px; padding: 10px 14px;
            display: flex; flex-wrap: wrap; gap: 15px; align-items: center; justify-content: space-between;
        }
        body.dark-mode .panel-card {
            background: rgba(0,0,0,0.4); border-color: rgba(202, 138, 4, 0.3);
        }
        
        .panel-group { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .panel-group span { font-size: 0.95rem; font-weight: 900; }
        .panel-input {
            padding: 6px 12px; border-radius: 6px; border: 1px solid #ca8a04; font-family: inherit;
            background: #ffffff; color: #000; font-weight: 800; font-size: 0.9rem; outline: none;
        }
        .panel-input:focus { border-color: #0284c7; box-shadow: 0 0 0 2px rgba(2,132,199,0.2); }

        /* Printable Area - Realistic Solid Paper Sheet Boundary */
        .print-area {
            padding: 35px 40px;
            margin: 25px auto 50px auto;
            background: var(--table-bg);
            color: var(--text-color);
            border: 1px solid var(--table-border);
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

        .print-area.paper-portrait { max-width: 1000px; width: 94%; }
        .print-area.paper-landscape { max-width: 98%; width: 98%; }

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

        /* Excel-like Flat Table */
        table.excel-table {
            width: 100%; border-collapse: collapse; table-layout: auto;
            background: var(--table-bg); color: inherit;
        }
        table.excel-table th, table.excel-table td {
            border: 1px solid var(--table-border);
            padding: 7px 10px; text-align: center; font-size: 0.9rem; color: inherit;
            white-space: nowrap !important; word-break: keep-all !important;
        }
        table.excel-table th {
            background: var(--table-header-bg); font-weight: 800; cursor: pointer; position: relative; user-select: none;
            white-space: nowrap !important; word-break: keep-all !important;
        }
        table.excel-table th:hover { background: rgba(56,189,248,0.25); }
        table.excel-table th.selected-col { background: #bae6fd !important; color: #0369a1 !important; border-bottom: 3px solid #0284c7 !important; }
        body.dark-mode table.excel-table th.selected-col { background: #0369a1 !important; color: #ffffff !important; border-bottom-color: #38bdf8 !important; }
        
        table.excel-table td.num-cell { font-family: var(--num-font-family); font-weight: 600; direction: ltr; }
        table.excel-table tfoot td { font-weight: 900; background: var(--table-header-bg); }
        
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
    <style id="global-zero-lag-css">.ambient-bg,.ambient-bg .orb,.preset-ribbon-btn::after,.preset-btn::after,.btn-action-hero::after,.btn-run::after,.action-tab.active::before,.sticky-footer::before{display:none!important;content:none!important}*,*::before,*::after{backdrop-filter:none!important;-webkit-backdrop-filter:none!important;animation:none!important}button,a,input,select,[role="button"]{touch-action:manipulation;-webkit-tap-highlight-color:transparent}button,.btn,.modern-btn,.preset-ribbon-btn,.preset-btn,.btn-action-hero,.btn-run,.action-tab,.fin-card,.pos-grid tbody tr{transition:background-color .08s ease,border-color .08s ease,opacity .08s ease!important}button:hover,.btn:hover,.modern-btn:hover,.preset-ribbon-btn:hover,.preset-btn:hover,.btn-action-hero:hover,.del-btn:hover,.modal-close:hover{transform:none!important}</style>
    <link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=2027_gold_v8">
    <script src="js/lang.js?v=2027"></script>
</head>
<body>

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

        <button class="ribbon-btn" onclick="window.print()" style="background: linear-gradient(135deg, #0284c7, #0369a1); border:none; box-shadow:0 2px 8px rgba(3,105,161,0.4);">
            🖨️ طباعة الفاتورة
        </button>
        <button class="ribbon-btn" onclick="toggleSettingsPanel()" style="background: linear-gradient(135deg, #eab308, #ca8a04); border:none; box-shadow:0 2px 8px rgba(202,138,4,0.4);">
            ⚙️ إعدادات الأعمدة
        </button>
        <button class="ribbon-btn" onclick="toggleDarkMode()">🌙 عكس الألوان</button>
        <button class="ribbon-btn" onclick="window.history.back()" style="color:#f87171; border-color:rgba(239,68,68,0.5);">❌ إغلاق / رجوع</button>
    </div>
</div>

<!-- Pro Studio Dropdown Panel with Slide Animation -->
<?php include 'includes/studio-settings-panel.php'; ?>
<!-- Print Area - Paper Sheet Layout View -->
<div style="flex: 1; overflow-y: auto; padding: 30px; display: flex; flex-direction: column; align-items: center;">
    <div id="studio-live-preview-container" style="width: 100%; display: flex; flex-direction: column; align-items: center;">
        <!-- Invoice HTML injected here -->
        <div style="text-align: center; margin-top: 100px; color: #475569; font-weight: bold; font-size: 1.2rem; background: #fff; width: 100%; max-width: 800px; min-height: 1122px; padding: 40px; box-shadow: 0 15px 35px rgba(0,0,0,0.2);">
            جاري تجهيز الفاتورة... ⏳
        </div>
    </div>
</div>

<!-- Long Press HUD Overlay for 8-second Save & Lock -->
<?php include 'includes/studio-modals.php'; ?>
<script src="js/localforage.min.js"></script>
<script src="js/app.js?v=<?php echo filemtime('js/app.js'); ?>"></script>
<script src="js/print-engine.js?v=20261029_fast"></script>
<script src="js/direct-sales-preview-studio.js?v=20261029_fast"></script>

<script>(function(){if(window.self!==window.top){try{if(window.top&&typeof window.top.toggleHeaderMediaPopover==='function'){['toggleHeaderMediaPopover','closeHeaderMediaPopover','quickHeaderPlay','setHeaderMediaVolume','quickHeaderStop','openBackgroundPopout','playPersistentMedia','playTvChannel','stopPersistentMedia','getStoredMediaState'].forEach(function(fn){window[fn]=function(){try{return window.top[fn].apply(window.top,arguments);}catch(_){}};});window.ensureGlobalBgMedia=function(c){if(c)try{c();}catch(_){}};return;}}catch(_){}}var l=0,q=[];window.ensureGlobalBgMedia=function(c){if(l&&window.__BGM_ENGINE_READY){if(c)c();return;}if(c)q.push(c);if(document.querySelector('script[data-lazy-bgm]'))return;var s=document.createElement('script');s.src='js/global_background_media.js?v=<?= @filemtime(__DIR__."/js/global_background_media.js")?:2027 ?>';s.dataset.lazyBgm='1';s.async=true;s.onload=function(){l=1;q.splice(0).forEach(function(fn){try{fn();}catch(_){}});};(document.head||document.body).appendChild(s);};['quickHeaderPlay','setHeaderMediaVolume','quickHeaderStop','openBackgroundPopout','toggleHeaderMediaDropdown','playPersistentMedia','toggleHeaderMediaPopover'].forEach(function(fn){if(typeof window[fn]!=='function'){var st=function(){var a=arguments;window.ensureGlobalBgMedia(function(){if(typeof window[fn]==='function'&&window[fn]!==st)window[fn].apply(window,a);});};window[fn]=st;}});try{var act=localStorage.getItem('erp_bg_media_playing')==='1'||localStorage.getItem('magaies_live_tv_active')==='1';if(!act){var r=localStorage.getItem('elsajana_global_media_state');if(r&&r.indexOf('"active":true')!==-1)act=true;}if(!act){var tid=localStorage.getItem('currentTenantId')||'';if(tid){var tr=localStorage.getItem('tenant_'+tid+'_elsajana_global_media_state');if(tr&&tr.indexOf('"active":true')!==-1)act=true;}}if(act)window.ensureGlobalBgMedia();}catch(_){}})();</script>
<script src="js/magaiees_back.js?v=2026_back_v2" defer></script>
<script>(function(){var l=0;window.loadMagaiesSmartGuide=function(c){if(l){if(c)c();return;}l=1;var s=document.createElement('script');s.src='js/magaies-smart-guide.js?v=<?= @filemtime(__DIR__."/js/magaies-smart-guide.js")?:2027 ?>';s.onload=function(){if(c)c();};document.body.appendChild(s);};window.addEventListener('keydown',function(e){if(e.key==='F1'){e.preventDefault();window.loadMagaiesSmartGuide();}});})();</script>
<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh)(?:;|$)/),lg=localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar';if(lg!=='ar'){document.documentElement.setAttribute('dir','ltr');document.documentElement.setAttribute('lang',lg);var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v6_oxford';document.head.appendChild(s);}})();</script>
</body>
</html>
