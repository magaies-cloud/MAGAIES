<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
 $page_title = 'الحسابات'; ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<script src="js/lang.js"></script>
<script>
(function(){
    var l = localStorage.getItem('erp_lang') || 'ar';
    if(l==='en') {
        document.documentElement.setAttribute('dir','ltr');
        document.documentElement.setAttribute('lang','en');
    }
})();
</script>
<head>

<script>
(function initScreenMaster7ThemeEarly() {
  var raw = localStorage.getItem('magaies_active_theme') || 
            localStorage.getItem('magaiees_global_theme') || 
            localStorage.getItem('magaiees_mobile_theme') || 
            localStorage.getItem('ui_theme') || 
            'warm_cream';
  var aliasMap = {
    'warm-alabaster': 'warm_cream', 'beige': 'warm_cream', 'ivory': 'warm_cream', 'light-linen': 'warm_cream',
    'pure-platinum': 'ultra_white', 'offwhite': 'ultra_white', 'white': 'ultra_white', 'light': 'ultra_white',
    'pearl-platinum': 'exec_gray', 'nordic-paper': 'warm_cream', 'solar_contrast': 'warm_cream',
    'midnight-executive': 'midnight_obsidian', 'navy-kohl': 'midnight_obsidian', 'royal-blue': 'midnight_obsidian', 'ocean-navy': 'midnight_obsidian', 'navy': 'midnight_obsidian',
    'sepia-brown': 'mocha_brown', 'desert-mocha': 'mocha_brown', 'brown': 'mocha_brown',
    'obsidian-charcoal': 'pure_oled', 'midnight': 'pure_oled', 'black': 'pure_oled', 'dark': 'pure_oled',
    'twilight-indigo': 'slate_twilight', 'emerald-forest': 'slate_twilight', 'forest': 'slate_twilight'
  };
  var activeKey = aliasMap[raw] || raw;
  var valid7 = ['warm_cream', 'ultra_white', 'exec_gray', 'midnight_obsidian', 'mocha_brown', 'pure_oled', 'slate_twilight'];
  if (!valid7.includes(activeKey)) activeKey = 'warm_cream';
  var isLight = ['warm_cream', 'ultra_white', 'exec_gray'].includes(activeKey);

  document.documentElement.setAttribute('data-theme', activeKey);
  if (isLight) document.documentElement.classList.add('light-theme');
  else document.documentElement.classList.remove('light-theme');

  document.addEventListener("DOMContentLoaded", function() {
    if (document.body) {
      document.body.setAttribute('data-theme', activeKey);
      if (isLight) document.body.classList.add('light-theme');
      else document.body.classList.remove('light-theme');
    }
  });
})();
</script>
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الحسابات | السيطرة ERP</title>
    <link rel="stylesheet" href="css/design-system.css">
    <link rel="stylesheet" href="css/theme.css?v=<?php echo file_exists('css/theme.css') ? filemtime('css/theme.css') : '12'; ?>">
    <link rel="stylesheet" href="css/components.css?v=20260723_v14">
    <style>
        :root {
            --bg-color: #050308;
            --surface: rgba(18, 15, 25, 0.65);
            --surface-hover: rgba(28, 24, 38, 0.85);
            --border: rgba(255, 255, 255, 0.08);
            --border-highlight: rgba(255, 255, 255, 0.2);
            --gold-primary: #38bdf8;
            --text-main: #f3f4f6;
            --text-dim: #9ca3af;
            
            --theme-receipt-single: #10b981;
            --theme-receipt-batch: #38bdf8;
            --theme-payment-single: #f43f5e;
            --theme-payment-batch: #f59e0b;
        }

        body {
            background-color: var(--bg-color);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            font-family: 'Tajawal', sans-serif;
            position: relative;
        }

        /* Override double sidebar spacing like in purchase/sales */
        body.has-sidebar { padding-right: 0 !important; }

        /* Ambient Animated Background Orbs */
        .ambient-bg {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100vh;
            overflow: hidden;
            z-index: -1;
            pointer-events: none;
            background: radial-gradient(circle at 50% 50%, #08080c 0%, #000000 100%);
        }

        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.15;
            animation: none; /* cpu-opt */
        }

        .orb-1 { width: 600px; height: 600px; background: #10b981; top: -10%; right: -5%; }
        .orb-2 { width: 500px; height: 500px; background: #f43f5e; bottom: -10%; left: -10%; animation-delay: -5s; }
        .orb-3 { width: 400px; height: 400px; background: #0ea5e9; top: 40%; left: 40%; animation-duration: 25s; opacity: 0.1; }

        @keyframes floatOrb {
            0% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -50px) scale(1.1); }
            66% { transform: translate(-20px, 20px) scale(0.9); }
            100% { transform: translate(0, 0) scale(1); }
        }

        /* Layout Container taking full width with small equal padding */
        .hub-container {
            width: 100%; max-width: 1600px; margin: 0 auto; margin: 0 auto;
            padding: 0px 30px 20px 30px; box-sizing: border-box;
            display: flex; flex-direction: column; gap: 15px; flex: 1;
        }

        /* Ultra Premium Header */
        

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        
        .premium-header {
            background: linear-gradient(135deg, rgba(236, 72, 153, 0.15), rgba(139, 92, 246, 0.15), rgba(168, 85, 247, 0.15), rgba(217, 70, 239, 0.15));
            background-size: 300% 300%;
            /* gpu-opt */ /* gpu-opt */
            border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 20px; padding: 12px 20px;
            display: flex; justify-content: space-between; align-items: center;
            height: 110px; box-sizing: border-box;
            margin-bottom: 20px; width: 100%;
            box-shadow: 0 15px 30px rgba(0,0,0,0.4), inset 0 1px 1px rgba(255,255,255,0.2), inset 0 -1px 1px rgba(0,0,0,0.3);
            animation: none; /* cpu-opt */
            position: relative;
            overflow: hidden;
            margin: 0;
        }

        .premium-header::after {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 40%; height: 100%;
            background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.04) 50%, rgba(255,255,255,0) 100%);
            transform: skewX(-25deg);
            animation: none; /* cpu-opt */
            pointer-events: none;
        }

        @keyframes animateGradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        @keyframes shimmer {
            0% { left: -100%; }
            25% { left: 200%; }
            100% { left: 200%; }
        }
        

        .header-brand {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .brand-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #a855f7, #6366f1);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 8px 20px rgba(168, 85, 247, 0.4), inset 0 2px 5px rgba(255,255,255,0.3);
            border: 1px solid rgba(255,255,255,0.2);
        }

        .brand-text h1 {
            margin: 0;
            font-size: 1.4rem;
            font-weight: 900;
            color: #fff;
            letter-spacing: 0.5px;
            text-shadow: 0 2px 10px rgba(255,255,255,0.1);
        }
        
        .brand-text p {
            margin: 0;
            font-size: 0.85rem;
            color: #94a3b8;
            font-weight: 500;
        }

        .header-center {
            text-align: center;
        }

        .header-center h2 {
            margin: 0;
            font-size: 1.6rem;
            font-weight: 900;
            background: linear-gradient(to right, #fff, #94a3b8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 1px;
        }

        .header-controls {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .clock-widget {
            background: rgba(0,0,0,0.3);
            border: 1px solid var(--border);
            padding: 8px 20px;
            border-radius: 14px;
            text-align: center;
            box-shadow: inset 0 2px 10px rgba(0,0,0,0.5);
        }

        .clock-widget #header-clock {
            color: #e2e8f0;
            font-size: 1.25rem;
            font-weight: 800;
            font-family: 'Outfit', sans-serif;
            letter-spacing: 1.5px;
        }

        .clock-widget #header-date-mini {
            color: #64748b;
            font-size: 0.7rem;
            display: block;
            margin-top: 2px;
            font-weight: 600;
        }

        .icon-btn {
            background: rgba(255,255,255,0.03);
            border: 1px solid var(--border);
            width: 46px; height: 46px;
            border-radius: 14px;
            color: #fff;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.3s ease, opacity 0.3s ease, background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
        }

        .icon-btn:hover {
            background: rgba(255,255,255,0.1);
            border-color: rgba(255,255,255,0.2);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }

        /* Content Grid */
        .vouchers-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 15px;
            width: 100%;
        }

        @media (max-width: 1400px) {
            .vouchers-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 768px) {
            .vouchers-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Premium Card Design */
        .premium-card {
            background: var(--surface);
            /* gpu-opt */
            /* gpu-opt */
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 16px 18px;
            text-decoration: none;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.5s cubic-bezier(0.2, 0.8, 0.2, 1), opacity 0.5s cubic-bezier(0.2, 0.8, 0.2, 1), background-color 0.5s cubic-bezier(0.2, 0.8, 0.2, 1), border-color 0.5s cubic-bezier(0.2, 0.8, 0.2, 1), color 0.5s cubic-bezier(0.2, 0.8, 0.2, 1);
            height: 100%;
            min-height: 145px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2), inset 0 1px 1px rgba(255,255,255,0.03);
            transform-style: preserve-3d;
            animation: fadeUpIn 0.6s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        @keyframes fadeUpIn {
            from { opacity: 0; transform: translateY(40px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .premium-card:nth-child(1) { animation-delay: 0.1s; }
        .premium-card:nth-child(2) { animation-delay: 0.2s; }
        .premium-card:nth-child(3) { animation-delay: 0.3s; }
        .premium-card:nth-child(4) { animation-delay: 0.4s; }

        /* Colored Glows */
        .card-glow {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: radial-gradient(circle at 50% 0%, var(--card-color), transparent 70%);
            opacity: 0.08;
            transition: opacity 0.5s ease, transform 0.5s ease;
            z-index: 0;
            pointer-events: none;
        }

        .premium-card:hover .card-glow {
            opacity: 0.2;
            transform: scale(1.1) translateY(-20px);
        }

        .premium-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 2px;
            background: linear-gradient(90deg, transparent, var(--card-color), transparent);
            opacity: 0.5;
            transition: opacity 0.3s ease;
        }

        .premium-card:hover {
            transform: translateY(-8px) scale(1.02);
            border-color: var(--border-highlight);
            box-shadow: 0 30px 60px rgba(0,0,0,0.4), 0 0 40px rgba(var(--card-rgb), 0.15);
        }

        .card-content {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .icon-wrapper {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.05);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 12px;
            box-shadow: inset 0 2px 10px rgba(0,0,0,0.5), 0 10px 20px rgba(0,0,0,0.2);
            transition: transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.5s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.5s cubic-bezier(0.34, 1.56, 0.64, 1), border-color 0.5s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
        }
        
        .icon-wrapper::after {
            content: '';
            position: absolute;
            inset: -2px;
            border-radius: 26px;
            background: linear-gradient(135deg, var(--card-color), transparent);
            z-index: -1;
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .premium-card:hover .icon-wrapper {
            transform: scale(1.1) rotate(-5deg);
            background: rgba(0,0,0,0.5);
            border-color: rgba(255,255,255,0.15);
        }
        
        .premium-card:hover .icon-wrapper::after {
            opacity: 0.5;
        }

        .v-title {
            color: var(--text-primary, #fff);
            font-size: 1.1rem;
            font-weight: 800;
            margin: 0 0 6px 0;
            letter-spacing: 0.3px;
            transition: color 0.3s ease;
            line-height: 1.35;
        }

        .premium-card:hover .v-title {
            color: var(--card-color);
        }

        .v-subtitle {
            display: none !important;
        }

        .v-footer {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            margin-top: auto;
            padding-top: 4px;
            border-top: none;
            transition: transform 0.3s ease, opacity 0.3s ease, background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
        }

        .premium-card:hover .v-footer {
            border-top: none;
        }

        .v-badge {
            display: none !important;
        }

        .v-arrow {
            width: 32px; height: 32px;
            border-radius: 50%;
            background: #fff;
            color: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transform: translateX(8px) scale(0.8);
            opacity: 0;
            transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), border-color 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            font-family: 'Inter', sans-serif;
        }

        .premium-card:hover .v-arrow {
            transform: translateX(0) scale(1);
            opacity: 1;
            background: var(--card-color);
            color: #fff;
            box-shadow: 0 5px 15px rgba(var(--card-rgb), 0.4);
        }

        /* Unified Card Theme */
        .premium-card { --card-color: #fbbf24; --card-rgb: 251, 191, 36; }

        .flow-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 4px;
            background: rgba(var(--card-rgb), 0.1);
            color: var(--card-color);
            border: 1px solid rgba(var(--card-rgb), 0.2);
        }

    </style>
    <style>
        :root.light-theme {
            --bg-color: #f1f5f9;
            --surface: #ffffff;
            --text-main: #0f172a;
            --text-secondary: #475569;
            --border-color: #e2e8f0;
        }
        :root.light-theme body { background-color: var(--bg-color); color: var(--text-main); }
        :root.light-theme .premium-header {
            background: linear-gradient(135deg, rgba(255,255,255,0.9), rgba(241,245,249,0.9));
            border: 1px solid rgba(0,0,0,0.1);
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        }
        :root.light-theme .header-center h2 { background: linear-gradient(to right, #0f172a, #334155); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        :root.light-theme .brand-text h1 { color: #0f172a; text-shadow: none; }
        :root.light-theme .brand-text p { color: #475569; text-shadow: none; }
        :root.light-theme .icon-btn, :root.light-theme .user-info, :root.light-theme .clock-container { background: rgba(255,255,255,0.8); color: #0f172a; border-color: rgba(0,0,0,0.1); }
        :root.light-theme .icon-btn:hover { background: #f8fafc; color: #000; box-shadow: 0 5px 10px rgba(0,0,0,0.1); }
        :root.light-theme #header-user-name { color: #0f172a !important; }
        :root.light-theme .online-users { background: rgba(16,185,129,0.1) !important; border-color: rgba(16,185,129,0.2) !important; }
    </style>
    
</head>
<body>

<!-- Ambient Animated Background -->
<div class="ambient-bg">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
</div>

<div class="hub-container">

    <!-- Unified Premium Header -->
    <?php $header_theme_class = 'header-theme-sales'; ?>
    <?php include 'includes/header.php'; ?>

    <!-- Live Treasury, Liquidity & Cross-Integration Strip -->
    <div style="display:flex; flex-direction:column; gap:10px; margin-bottom:14px;">
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; background:var(--surface, rgba(18,15,25,0.82)); border:1px solid var(--border, rgba(255,255,255,0.1)); border-radius:14px; padding:10px 14px;">
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <span style="font-weight:900; font-size:0.9rem; color:var(--primary-accent, #a855f7);">🔗 التكامل المالي والمحاسبي المباشر 360°:</span>
                <a href="general-ledger.php" style="text-decoration:none; padding:5px 11px; border-radius:8px; background:rgba(56,189,248,0.14); border:1px solid rgba(56,189,248,0.35); color:#38bdf8; font-size:0.78rem; font-weight:800;">📖 دفتر الأستاذ العام</a>
                <a href="journal.php" style="text-decoration:none; padding:5px 11px; border-radius:8px; background:rgba(168,85,247,0.14); border:1px solid rgba(168,85,247,0.35); color:#c084fc; font-size:0.78rem; font-weight:800;">📒 سجل القيود اليومية</a>
                <a href="aging-report.php" style="text-decoration:none; padding:5px 11px; border-radius:8px; background:rgba(244,63,94,0.14); border:1px solid rgba(244,63,94,0.35); color:#fb7185; font-size:0.78rem; font-weight:800;">⏳ أعمار الديون والائتمان</a>
                <a href="balances_modern_hub.php" style="text-decoration:none; padding:5px 11px; border-radius:8px; background:rgba(16,185,129,0.14); border:1px solid rgba(16,185,129,0.35); color:#34d399; font-size:0.78rem; font-weight:800;">⚖️ مركز الأرصدة والخزائن</a>
                <a href="payroll.php" style="text-decoration:none; padding:5px 11px; border-radius:8px; background:rgba(245,158,11,0.14); border:1px solid rgba(245,158,11,0.35); color:#fbbf24; font-size:0.78rem; font-weight:800;">💼 مسير الرواتب والأجور</a>
                <a href="audit-log.php" style="text-decoration:none; padding:5px 11px; border-radius:8px; background:rgba(148,163,184,0.14); border:1px solid rgba(148,163,184,0.35); color:#cbd5e1; font-size:0.78rem; font-weight:800;">🛡️ الرقابة وسجل التدقيق</a>
            </div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <button type="button" id="vh-tone-picker-btn" onclick="if(window.openPurchaseLightTonePopover) window.openPurchaseLightTonePopover(this);" style="padding:5px 12px; border-radius:8px; background:linear-gradient(135deg,#1e3a8a,#1d4ed8); border:2px solid #93c5fd; color:#fff; font-family:'Tajawal',sans-serif; font-size:0.8rem; font-weight:900; cursor:pointer; box-shadow:0 3px 8px rgba(29,78,216,0.3);">🎨 النغمة</button>
                <button type="button" id="vh-fin-currency-toggle" onclick="if(window.toggleVouchersHubCurrency) window.toggleVouchersHubCurrency();" style="padding:5px 12px; border-radius:8px; background:linear-gradient(135deg,#f59e0b,#d97706); border:2px solid #fde68a; color:#000; font-family:'Tajawal',sans-serif; font-size:0.8rem; font-weight:900; cursor:pointer; box-shadow:0 3px 8px rgba(245,158,11,0.3);">💱 جنيه ⇄ دولار</button>
                <span id="hub-fx-badge" style="padding:5px 12px; border-radius:8px; background:rgba(245,158,11,0.15); border:1px solid rgba(245,158,11,0.4); color:#fbbf24; font-size:0.8rem; font-weight:900;">💱 1 USD = 600 SDG</span>
                <button type="button" onclick="window.location.href='ai_money_advisor.php'" style="padding:6px 13px; border-radius:8px; background:linear-gradient(135deg,#059669,#10b981); border:none; color:#fff; font-family:'Tajawal',sans-serif; font-size:0.8rem; font-weight:900; cursor:pointer; box-shadow:0 4px 12px rgba(16,185,129,0.25);">🤖 تشخيص السيولة والمخاطر AI</button>
            </div>
        </div>
        <div class="vh-kpi-strip" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:10px;">
            <div class="vh-kpi-card vh-kpi-emerald" style="background:var(--surface, rgba(18,15,25,0.82)); border:1px solid rgba(16,185,129,0.3); border-right:4px solid #10b981; border-radius:12px; padding:10px 14px;">
                <div class="vh-kpi-lbl" style="font-size:0.76rem; color:var(--text-secondary, #94a3b8); font-weight:700;">📥 إجمالي المقبوضات المسجلة</div>
                <div id="hub-kpi-receipts" class="vh-kpi-val" style="font-size:1.45rem; font-weight:900; color:#10b981; margin-top:2px;">0 SDG</div>
                <div id="hub-kpi-receipts-sub" class="vh-kpi-sub" style="font-size:0.72rem; color:var(--text-muted, #64748b); font-weight:700;">0 سند قبض</div>
            </div>
            <div class="vh-kpi-card vh-kpi-crimson" style="background:var(--surface, rgba(18,15,25,0.82)); border:1px solid rgba(244,63,94,0.3); border-right:4px solid #f43f5e; border-radius:12px; padding:10px 14px;">
                <div class="vh-kpi-lbl" style="font-size:0.76rem; color:var(--text-secondary, #94a3b8); font-weight:700;">📤 إجمالي المدفوعات المسجلة</div>
                <div id="hub-kpi-payments" class="vh-kpi-val" style="font-size:1.45rem; font-weight:900; color:#f43f5e; margin-top:2px;">0 SDG</div>
                <div id="hub-kpi-payments-sub" class="vh-kpi-sub" style="font-size:0.72rem; color:var(--text-muted, #64748b); font-weight:700;">0 سند صرف</div>
            </div>
            <div class="vh-kpi-card vh-kpi-sky" style="background:var(--surface, rgba(18,15,25,0.82)); border:1px solid rgba(56,189,248,0.3); border-right:4px solid #38bdf8; border-radius:12px; padding:10px 14px;">
                <div class="vh-kpi-lbl" style="font-size:0.76rem; color:var(--text-secondary, #94a3b8); font-weight:700;">🏦 صافي التدفق النقدي والخزائن</div>
                <div id="hub-kpi-netflow" class="vh-kpi-val" style="font-size:1.45rem; font-weight:900; color:#38bdf8; margin-top:2px;">0 SDG</div>
                <div id="hub-kpi-netflow-sub" class="vh-kpi-sub" style="font-size:0.72rem; color:var(--text-muted, #64748b); font-weight:700;">مؤشر السيولة الفوري</div>
            </div>
            <div class="vh-kpi-card vh-kpi-amber" style="background:var(--surface, rgba(18,15,25,0.82)); border:1px solid rgba(245,158,11,0.3); border-right:4px solid #f59e0b; border-radius:12px; padding:10px 14px; cursor:pointer;" onclick="window.location.href='checks-cycle.php'">
                <div class="vh-kpi-lbl" style="font-size:0.76rem; color:var(--text-secondary, #94a3b8); font-weight:700;">💳 الشيكات والقيود اليومية</div>
                <div id="hub-kpi-checks" class="vh-kpi-val" style="font-size:1.45rem; font-weight:900; color:#f59e0b; margin-top:2px;">0 شيك / 0 قيد</div>
                <div id="hub-kpi-checks-sub" class="vh-kpi-sub" style="font-size:0.72rem; color:var(--text-muted, #64748b); font-weight:700;">انقر لفتح دورة الشيكات ←</div>
            </div>
        </div>
    </div>

    <!-- Vouchers Grid - Full Width -->
    <div class="vouchers-grid">

        <!-- 3. Single Payment -->
        <a href="single-cash-payment.php" data-href="single-cash-payment.php" onclick="if(/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) && window.innerWidth < 768) { window.location.href='mobile-voucher.php'; return false; } else { window.location.href='single-cash-payment.php'; return false; }" class="premium-card" style="--card-color: #f43f5e; --card-rgb: 244, 63, 94;">
            <div class="card-glow"></div>
            <div class="flow-badge" style="background: rgba(244, 63, 94, 0.1); color: #f43f5e; border: 1px solid rgba(244, 63, 94, 0.2);">
                <span>🔴</span> مدفوعات
            </div>
            <div class="card-content">
                <div class="icon-wrapper">
                    <span class="v-icon">💸</span>
                </div>
                <h3 class="v-title">حركة مالية</h3>
                <div class="v-footer">
                    <span class="v-arrow" style="background: #f43f5e; color: #fff;">←</span>
                </div>
            </div>
        </a>

        <!-- Grouped Payment -->
        <a href="multi-cash-payment.php" data-href="multi-cash-payment.php" onclick="window.location.href='multi-cash-payment.php'" class="premium-card" style="--card-color: #f97316; --card-rgb: 249, 115, 22;">
            <div class="card-glow"></div>
            <div class="flow-badge" style="background: rgba(249,115,22,0.1); color: #f97316; border: 1px solid rgba(249,115,22,0.2);">
                <span>👥</span> متعددة
            </div>
            <div class="card-content">
                <div class="icon-wrapper">
                    <span class="v-icon">🧾</span>
                </div>
                <h3 class="v-title">حركة مالية مجمعة</h3>
                <div class="v-footer">
                    <span class="v-arrow" style="background: #f97316; color: #fff;">←</span>
                </div>
            </div>
        </a>

        <!-- Journal Voucher -->
        <a href="journal-voucher.php" data-href="journal-voucher.php" onclick="window.location.href='journal-voucher.php'" class="premium-card" style="--card-color: #a855f7; --card-rgb: 168, 85, 247;">
            <div class="card-glow"></div>
            <div class="flow-badge" style="background: rgba(168,85,247,0.1); color: #a855f7; border: 1px solid rgba(168,85,247,0.2);">
                <span>📈</span> قيود
            </div>
            <div class="card-content">
                <div class="icon-wrapper">
                    <span class="v-icon">📝</span>
                </div>
                <h3 class="v-title">قيد يومية</h3>
                <div class="v-footer">
                    <span class="v-arrow" style="background: #a855f7; color: #fff;">←</span>
                </div>
            </div>
        </a>

        <!-- Notifications Audit Platform -->
        <a href="posting-accounts.php?open_platform=1" data-href="posting-accounts.php?open_platform=1" onclick="window.location.href='posting-accounts.php?open_platform=1'" class="premium-card" style="--card-color: #10b981; --card-rgb: 16, 185, 129;">
            <div class="card-glow"></div>
            <div class="flow-badge" style="background: rgba(16,185,129,0.12); color: #34d399; border: 1px solid rgba(16,185,129,0.28);"><span>📥</span> فحص وترحيل</div>
            <div class="card-content"><div class="icon-wrapper"><span class="v-icon">📥</span></div><h3 class="v-title">منصة الإشعارات</h3><div class="v-footer"><span class="v-arrow" style="background: #10b981; color: #fff;">←</span></div></div>
        </a>

        <!-- Checks Cycle -->
        <a href="checks-cycle.php" data-href="checks-cycle.php" onclick="window.location.href='checks-cycle.php'" class="premium-card" style="--card-color: #f59e0b; --card-rgb: 245, 158, 11;">
            <div class="card-glow"></div>
            <div class="flow-badge" style="background: rgba(245,158,11,0.1); color: #f59e0b; border: 1px solid rgba(245,158,11,0.2);">
                <span>🧾</span> شيكات
            </div>
            <div class="card-content">
                <div class="icon-wrapper">
                    <span class="v-icon">💳</span>
                </div>
                <h3 class="v-title">دورة الشيكات</h3>
                <div class="v-footer">
                    <span class="v-arrow" style="background: #f59e0b; color: #fff;">←</span>
                </div>
            </div>
        </a>

        <!-- Posting Accounts -->
        <a href="posting-accounts.php" data-href="posting-accounts.php" onclick="window.location.href='posting-accounts.php'" class="premium-card" style="--card-color: #38bdf8; --card-rgb: 56, 189, 248;">
            <div class="card-glow"></div>
            <div class="flow-badge" style="background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2);">
                <span>🔄</span> ترحيل
            </div>
            <div class="card-content">
                <div class="icon-wrapper">
                    <span class="v-icon">🔄</span>
                </div>
                <h3 class="v-title">ترحيل الحسابات</h3>
                <div class="v-footer">
                    <span class="v-arrow" style="background: #38bdf8; color: #fff;">←</span>
                </div>
            </div>
        </a>

        <!-- AI Money Advisor -->
        <a href="ai_money_advisor.php" data-href="ai_money_advisor.php" onclick="window.location.href='ai_money_advisor.php'" class="premium-card" style="--card-color: #10b981; --card-rgb: 16, 185, 129;">
            <div class="card-glow"></div>
            <div class="flow-badge" style="background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2);">
                <span>🤖</span> ذكاء اصطناعي
            </div>
            <div class="card-content">
                <div class="icon-wrapper">
                    <span class="v-icon">🤖</span>
                </div>
                <h3 class="v-title">مستشار AI للأموال والسيولة</h3>
                <div class="v-footer">
                    <span class="v-arrow" style="background: #10b981; color: #fff;">←</span>
                </div>
            </div>
        </a>

    </div>

    <!-- Recent Transactions -->
    <div class="premium-card recent-transactions-card" style="flex: 1; min-height: 250px; display: flex; flex-direction: column; margin-top: 15px; background: var(--surface, rgba(18, 15, 25, 0.85)); border: 1px solid var(--border, rgba(255,255,255,0.1)); cursor: default; transform: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15); padding: 20px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;border-bottom:1px solid var(--border, rgba(255,255,255,0.1));padding-bottom:10px;margin-bottom:10px;">
            <h3 style="color: var(--text-primary, #fff); margin: 0;">🕒 أحدث العمليات المالية والسندات</h3>
            <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                <select id="hub-type-filter" onchange="filterHubVouchers()" style="background:rgba(15,23,42,0.75);border:1px solid rgba(168,85,247,0.35);color:#fff;padding:6px 10px;border-radius:8px;font-family:'Tajawal',sans-serif;font-size:0.82rem;font-weight:700;">
                    <option value="all">📂 كل السندات والقيود</option>
                    <option value="قبض">📥 سندات القبض</option>
                    <option value="صرف">📤 سندات الصرف</option>
                    <option value="قيد يومية">📝 قيود اليومية</option>
                </select>
                <input type="text" id="hub-voucher-search" oninput="filterHubVouchers(this.value)" placeholder="🔍 بحث برقم السند أو الحساب أو البيان..." style="background:rgba(15,23,42,0.75);border:1px solid rgba(56,189,248,0.35);color:#fff;padding:6px 12px;border-radius:8px;font-family:'Tajawal',sans-serif;font-size:0.85rem;min-width:210px;">
                <button type="button" onclick="if(window.openVoucherBarcodeScannerModal) window.openVoucherBarcodeScannerModal()" style="background:rgba(168,85,247,0.2);border:1px solid rgba(192,132,252,0.5);color:#e9d5ff;padding:6px 12px;border-radius:8px;font-family:'Tajawal',sans-serif;font-weight:800;cursor:pointer;font-size:0.82rem;">📷 مسح باركود / QR سند (Alt+B)</button>
                <button type="button" onclick="exportHubVouchersCSV()" style="background:rgba(16,185,129,0.18);border:1px solid rgba(16,185,129,0.45);color:#34d399;padding:6px 12px;border-radius:8px;font-family:'Tajawal',sans-serif;font-weight:800;cursor:pointer;font-size:0.82rem;">📥 تصدير Excel</button>
                <button type="button" onclick="window.print()" style="background:rgba(56,189,248,0.16);border:1px solid rgba(56,189,248,0.4);color:#38bdf8;padding:6px 12px;border-radius:8px;font-family:'Tajawal',sans-serif;font-weight:800;cursor:pointer;font-size:0.82rem;">🖨️ طباعة</button>
            </div>
        </div>
        <div style="overflow-y: auto; flex: 1; padding-right: 5px;" class="custom-scrollbar">
            <table class="pro-table" style="width: 100%; border-collapse: collapse; text-align: right; color: var(--text-primary, #fff);">
                <thead>
                    <tr style="background: var(--surface-hover, rgba(255,255,255,0.05));">
                        <th style="padding: 10px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.1)); color: var(--text-primary, #fff);">رقم السند</th>
                        <th style="padding: 10px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.1)); color: var(--text-primary, #fff);">النوع</th>
                        <th style="padding: 10px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.1)); color: var(--text-primary, #fff);">التاريخ</th>
                        <th style="padding: 10px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.1)); color: var(--text-primary, #fff);">البيان</th>
                        <th style="padding: 10px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.1)); color: var(--text-primary, #fff);">من حساب (صُرف منه)</th>
                        <th style="padding: 10px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.1)); color: var(--text-primary, #fff);">إلى حساب (تم الاستلام فيه)</th>
                        <th style="padding: 10px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.1)); color: var(--text-primary, #fff);">المبلغ</th>
                        <th style="padding: 10px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.1)); color: var(--text-primary, #fff);">المستخدم</th>
                        <th style="padding: 10px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.1)); color: var(--text-primary, #fff);">إجراءات</th>
                    </tr>
                </thead>
                <tbody id="recent-transactions-body">
                    <tr><td colspan='9' style='text-align:center; padding:20px; color:var(--text-muted, #94a3b8);'>جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script defer src="js/localforage.min.js"></script>
    <script defer src="js/app.js?v=<?php echo filemtime('js/app.js'); ?>"></script>
    <script defer src="js/voucher-qr-barcode-suite.js?v=20261103"></script>
    <script>
    document.addEventListener('DBReady', async () => {
        try {
            const tkSR = window.getTenantKey ? window.getTenantKey('erp_single_receipts_v1') : 'erp_single_receipts_v1';
            const tkBR = window.getTenantKey ? window.getTenantKey('erp_receipts_v1') : 'erp_receipts_v1';
            const tkSP = window.getTenantKey ? window.getTenantKey('erp_single_payments_v1') : 'erp_single_payments_v1';
            const tkBP = window.getTenantKey ? window.getTenantKey('erp_payments_v1') : 'erp_payments_v1';
            const tkCR = window.getTenantKey ? window.getTenantKey('erp_comprehensive_receipts_v1') : 'erp_comprehensive_receipts_v1';
            const tkCP = window.getTenantKey ? window.getTenantKey('erp_comprehensive_payments_v1') : 'erp_comprehensive_payments_v1';

            let sr = [], br = [], sp = [], bp = [], cr = [], cp = [];
            
            if (typeof localforage !== 'undefined') {
                sr = (await localforage.getItem(tkSR)) || [];
                br = (await localforage.getItem(tkBR)) || [];
                sp = (await localforage.getItem(tkSP)) || [];
                bp = (await localforage.getItem(tkBP)) || [];
                cr = (await localforage.getItem(tkCR)) || [];
                cp = (await localforage.getItem(tkCP)) || [];
            }

            if (!Array.isArray(sr) || sr.length === 0) sr = JSON.parse(localStorage.getItem(tkSR) || '[]');
            if (!Array.isArray(br) || br.length === 0) br = JSON.parse(localStorage.getItem(tkBR) || '[]');
            if (!Array.isArray(sp) || sp.length === 0) sp = JSON.parse(localStorage.getItem(tkSP) || '[]');
            if (!Array.isArray(bp) || bp.length === 0) bp = JSON.parse(localStorage.getItem(tkBP) || '[]');
            if (!Array.isArray(cr) || cr.length === 0) cr = JSON.parse(localStorage.getItem(tkCR) || '[]');
            if (!Array.isArray(cp) || cp.length === 0) cp = JSON.parse(localStorage.getItem(tkCP) || '[]');

            sr = Array.isArray(sr) ? sr : Object.values(sr);
            br = Array.isArray(br) ? br : Object.values(br);
            sp = Array.isArray(sp) ? sp : Object.values(sp);
            bp = Array.isArray(bp) ? bp : Object.values(bp);
            cr = Array.isArray(cr) ? cr : Object.values(cr);
            cp = Array.isArray(cp) ? cp : Object.values(cp);
            
            if (navigator.onLine) {
                try {
                    const resV = await fetch('api/mirror_sync.php?action=get_recent_vouchers&_t=' + Date.now());
                    if (resV.ok) {
                        const dataV = await resV.json();
                        if (dataV && dataV.success && Array.isArray(dataV.vouchers)) {
                            const existingIds = new Set(sp.map(x => String(x?.voucherNo || x?.id || '').trim()));
                            let addedSp = false;
                            dataV.vouchers.forEach(v => {
                                const vId = String(v?.voucherNo || v?.id || '').trim();
                                if (vId && !existingIds.has(vId)) {
                                    sp.unshift(v);
                                    existingIds.add(vId);
                                    addedSp = true;
                                }
                            });
                            if (addedSp) {
                                localStorage.setItem(tkSP, JSON.stringify(sp));
                                if (typeof localforage !== 'undefined') await localforage.setItem(tkSP, sp);
                            }
                        }
                    }
                } catch (eSync) {}
            }
            
            let all = [];
            sr.forEach(x => { if(x && !x.deleted) all.push({...x, _type: 'سند قبض مفرد', _color: '#10b981', _date: new Date(x.date || x.createdAt || 0), _storeKey: tkSR, _source: 'sr'})});
            br.forEach(x => { if(x && !x.deleted) all.push({...x, _type: 'سند قبض متعدد', _color: '#38bdf8', _date: new Date(x.date || x.createdAt || 0), _storeKey: tkBR, _source: 'br'})});
            sp.forEach(x => {
                if(x && !x.deleted) {
                    const isReceipt = (x.voucherType === 'receipt' || x.type === 'receipt' || (x.notes && String(x.notes).includes('استلام')) || (x.description && String(x.description).includes('استلام')));
                    all.push({
                        ...x,
                        _type: isReceipt ? 'سند قبض مفرد' : 'سند صرف مفرد',
                        _color: isReceipt ? '#10b981' : '#f43f5e',
                        _date: new Date(x.date || x.createdAt || 0),
                        _storeKey: tkSP,
                        _source: 'sp'
                    });
                }
            });
            bp.forEach(x => { if(x && !x.deleted) all.push({...x, _type: 'سند صرف متعدد', _color: '#f59e0b', _date: new Date(x.date || x.createdAt || 0), _storeKey: tkBP, _source: 'bp'})});
            cr.forEach(x => { if(x && !x.deleted) all.push({...x, _type: 'سند قبض مجمع', _color: '#0ea5e9', _date: new Date(x.date || x.createdAt || 0), _storeKey: tkCR, _source: 'cr'})});
            cp.forEach(x => { if(x && !x.deleted) all.push({...x, _type: 'سند صرف مجمع', _color: '#eab308', _date: new Date(x.date || x.createdAt || 0), _storeKey: tkCP, _source: 'cp'})});

            const tkJV = window.getTenantKey ? window.getTenantKey('erp_journal_vouchers_v1') : 'erp_journal_vouchers_v1';
            let jvList = [];
            try {
                if (typeof localforage !== 'undefined') jvList = (await localforage.getItem(tkJV)) || [];
                if (!Array.isArray(jvList) || jvList.length === 0) jvList = JSON.parse(localStorage.getItem(tkJV) || '[]');
                if (!Array.isArray(jvList)) jvList = Object.values(jvList || {});
            } catch(e) { jvList = []; }
            jvList.forEach(x => {
                if (x && !x.deleted) {
                    const lines = Array.isArray(x.lines || x.entries) ? (x.lines || x.entries) : [];
                    const totDebit = Number(x.totalDebit || x.amount || lines.reduce((s, l) => s + Number(l.debit || 0), 0) || 0);
                    all.push({
                        ...x,
                        amount: totDebit,
                        fromAccount: lines.find(l => Number(l.credit || 0) > 0)?.accountName || 'حسابات دائنة',
                        toAccount: lines.find(l => Number(l.debit || 0) > 0)?.accountName || 'حسابات مدينة',
                        _type: 'قيد يومية',
                        _color: '#a855f7',
                        _date: new Date(x.date || x.createdAt || 0),
                        _storeKey: tkJV,
                        _source: 'jv'
                    });
                }
            });

            // Update Live Financial KPIs
            try {
                const fxRate = Number(localStorage.getItem('erp_exchange_rate_usd') || localStorage.getItem('usd_exchange_rate') || 600) || 600;
                const fxEl = document.getElementById('hub-fx-badge');
                if (fxEl) fxEl.textContent = `💱 1 USD = ${fxRate.toLocaleString()} SDG`;

                let recSum = 0, recCnt = 0, paySum = 0, payCnt = 0;
                all.forEach(v => {
                    const val = Number(v.amount || v.totalAmount || v.amountLocal || 0) || 0;
                    if (String(v._type || '').includes('قبض')) { recSum += val; recCnt++; }
                    else if (String(v._type || '').includes('صرف')) { paySum += val; payCnt++; }
                });
                const netFlow = recSum - paySum;
                const checksRaw = JSON.parse(localStorage.getItem('erp_checks_v1') || '[]');
                const checksCnt = Array.isArray(checksRaw) ? checksRaw.filter(c => c && !c.deleted).length : 0;
                const jvCnt = jvList.filter(j => j && !j.deleted).length;

                const elRec = document.getElementById('hub-kpi-receipts');
                const elRecSub = document.getElementById('hub-kpi-receipts-sub');
                const elPay = document.getElementById('hub-kpi-payments');
                const elPaySub = document.getElementById('hub-kpi-payments-sub');
                const elNet = document.getElementById('hub-kpi-netflow');
                const elNetSub = document.getElementById('hub-kpi-netflow-sub');
                const elChk = document.getElementById('hub-kpi-checks');
                if (elRec) { elRec.dataset.rawSdg = recSum; elRec.classList.toggle('is-zero-val', recSum === 0); elRec.textContent = `${recSum.toLocaleString()} SDG`; }
                if (elRecSub) elRecSub.textContent = `${recCnt} سند قبض (≈ $${Math.round(recSum / fxRate).toLocaleString()})`;
                if (elPay) { elPay.dataset.rawSdg = paySum; elPay.classList.toggle('is-zero-val', paySum === 0); elPay.textContent = `${paySum.toLocaleString()} SDG`; }
                if (elPaySub) elPaySub.textContent = `${payCnt} سند صرف (≈ $${Math.round(paySum / fxRate).toLocaleString()})`;
                if (elNet) {
                    elNet.dataset.rawSdg = netFlow;
                    elNet.classList.toggle('is-zero-val', netFlow === 0);
                    elNet.textContent = `${netFlow.toLocaleString()} SDG`;
                    elNet.style.color = netFlow >= 0 ? '#10b981' : '#f43f5e';
                }
                if (elNetSub) elNetSub.textContent = `صافي التدفق (≈ $${Math.round(netFlow / fxRate).toLocaleString()})`;
                if (elChk) elChk.textContent = `${checksCnt} شيك / ${jvCnt} قيد يومية`;
            } catch(eKpi) {}
            
            function sanitizeList(list, storeKey) {
                if (!Array.isArray(list)) return;
                let changed = false;
                list.forEach(x => {
                    if (!x) return;
                    const isTimestampId = (id) => !id || String(id).startsWith('MV-') || String(id).startsWith('MV17') || String(id).startsWith('TEMP_');
                    if (isTimestampId(x.id) && !isTimestampId(x.voucherNo)) {
                        x.id = x.voucherNo;
                        changed = true;
                    } else if (isTimestampId(x.voucherNo) && !isTimestampId(x.id)) {
                        x.voucherNo = x.id;
                        changed = true;
                    } else if (isTimestampId(x.id) && isTimestampId(x.voucherNo)) {
                        const yymm = (x.date || x.createdAt || '').replace(/-/g, '').substring(2, 6) || '2608';
                        const cleanNo = 'M' + yymm + String(Math.floor(Math.random() * 8999) + 1000);
                        x.id = cleanNo;
                        x.voucherNo = cleanNo;
                        changed = true;
                    }
                });
                if (changed) {
                    try {
                        localStorage.setItem(storeKey, JSON.stringify(list));
                        if (typeof localforage !== 'undefined') localforage.setItem(storeKey, list);
                    } catch(e) {}
                }
            }

            sanitizeList(sr, tkSR);
            sanitizeList(br, tkBR);
            sanitizeList(sp, tkSP);
            sanitizeList(bp, tkBP);
            sanitizeList(cr, tkCR);
            sanitizeList(cp, tkCP);

            if (window.rebuildGLFromAllTables) {
                try { window.rebuildGLFromAllTables(false); } catch(e) {}
            }

            all.sort((a,b) => {
                const dateA = isNaN(a._date.getTime()) ? 0 : a._date.getTime();
                const dateB = isNaN(b._date.getTime()) ? 0 : b._date.getTime();
                return dateB - dateA;
            });
            let top = all.slice(0, 50);
            
            let tbody = document.getElementById('recent-transactions-body');
            if(top.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding:20px; color:#94a3b8;">لا توجد عمليات مسجلة</td></tr>';
                return;
            }

            let localAccountMap = new Map();
            try {
                let keysToFetch = ['erp_customers_v1', 'erp_suppliers_v1', 'erp_banks_v1', 'erp_safes_v1', 'erp_employees_v1', 'erp_accounts_v1', 'erp_cost_centers_v1'];
                for (let k of keysToFetch) {
                    let tk = window.getTenantKey ? window.getTenantKey(k) : k;
                    let items = JSON.parse(localStorage.getItem(tk) || localStorage.getItem(k) || '[]');
                    items.forEach(item => {
                        if (item && item.id) localAccountMap.set(String(item.id).toLowerCase(), item.name || item.nameAr || item.accountName);
                    });
                }
            } catch(e) {}

            function resolveAccName(accId) {
                if (!accId || accId === 'متعدد') return accId;
                let idStr = String(accId).toLowerCase().trim();
                if (localAccountMap.has(idStr)) return localAccountMap.get(idStr);
                let cleanId = idStr.replace(/^[a-zA-Z]+\s*[-_:/]\s*/, '').trim();
                if (localAccountMap.has(cleanId)) return localAccountMap.get(cleanId);
                return accId;
            }
            
            tbody.innerHTML = top.map((x, rowIdx) => {
                let fromAcc = x.fromAccount || x.withdrawalAccount || x.cashSafe || x.bankSourceName || x.mobileWallet || 'متعدد';
                let toAcc = x.toAccount || x.depositAccount || x.accountId || 'متعدد';
                let fromName = resolveAccName(fromAcc);
                let toName = resolveAccName(toAcc);
                let userName = x.createdByName || x.createdByUsername || x.createdBy || '—';
                let vid = (x.voucherNo && !String(x.voucherNo).startsWith('MV-') && !String(x.voucherNo).startsWith('MV17')) 
                          ? x.voucherNo 
                          : ((x.id && !String(x.id).startsWith('MV-') && !String(x.id).startsWith('MV17')) 
                              ? x.id 
                              : (x.voucherNo || x.id || ''));
                
                // Store full voucher data for reliable drill-down
                try { sessionStorage.setItem('_hub_voucher_' + rowIdx, JSON.stringify(x)); } catch(e) {}
                
                const rawAmt = Number(x.amount || x.totalAmount || x.amountLocal || 0) || 0;
                const ledgerTarget = (toName && toName !== 'متعدد' && toName !== '-') ? toName : ((fromName && fromName !== 'متعدد' && fromName !== '-') ? fromName : '');
                return `
                <tr style="border-bottom: 1px solid var(--border, rgba(255,255,255,0.05)); transition: 0.2s; cursor: pointer;" onmouseover="this.style.background='var(--surface-hover, rgba(255,255,255,0.05))'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 12px 10px; font-weight: 900; color: ${x._color}; text-decoration: underline;" onclick="editHubVoucher('${vid}', '${x._source}', ${rowIdx})" title="انقر لتعديل السند">${vid || '-'}</td>
                    <td style="padding: 12px 10px;"><span style="background: ${x._color}20; color: ${x._color}; padding: 3px 8px; border-radius: 6px; font-size: 0.85rem; font-weight: 900;">${x._type}</span></td>
                    <td style="padding: 12px 10px; color: var(--text-secondary, #cbd5e1); font-weight: 800;">${!isNaN(x._date.getTime()) ? x._date.toLocaleDateString('en-GB') : '-'}</td>
                    <td style="padding: 12px 10px; color: var(--text-secondary, #cbd5e1); font-weight: 800;">${x.description || x.notes || x.statement || '-'}</td>
                    <td style="padding: 12px 10px; color: var(--text-secondary, #cbd5e1); font-weight: 800;">${fromName}</td>
                    <td style="padding: 12px 10px; color: var(--text-secondary, #cbd5e1); font-weight: 800;">${toName}</td>
                    <td class="vh-amt-cell ${rawAmt === 0 ? 'is-zero-val' : ''}" data-raw-sdg="${rawAmt}" style="padding: 12px 10px; font-weight: 900; font-family:'Outfit',monospace; font-size:1.05rem; color: var(--text-primary, #fff);">${rawAmt.toLocaleString()}</td>
                    <td style="padding: 12px 10px; color: var(--text-secondary, #cbd5e1); font-size: 0.85rem;"><span style="background: rgba(167,139,250,0.15); color: var(--primary-accent, #7c3aed); padding: 2px 8px; border-radius: 6px; font-weight: 900;">👤 ${userName}</span></td>
                    <td style="padding: 12px 10px; white-space: nowrap;">
                        <button type="button" onclick="window.location.href='general-ledger.php?search=' + encodeURIComponent('${String(ledgerTarget).replace(/'/g, "\\'")}')" title="كشف حساب / دفتر الأستاذ" style="background: linear-gradient(135deg,#0284c7,#0369a1); color: #fff; border: 1.5px solid #bae6fd; border-radius: 6px; padding: 4px 8px; cursor: pointer; margin-left: 4px; font-family: 'Tajawal', sans-serif; font-weight: 900;">📖 أستاذ</button>
                        <button onclick="showHubVoucherQR(${rowIdx})" title="عرض الباركود ورمز QR للسند" style="background: rgba(168,85,247,0.14); color: #c084fc; border: 1px solid rgba(168,85,247,0.35); border-radius: 4px; padding: 4px 7px; cursor: pointer; margin-left: 4px; font-family: 'Tajawal', sans-serif; font-weight: 700;">🔳 QR</button>
                        <button onclick="sendHubVoucherWA(${rowIdx})" title="إرسال إشعار السند عبر واتساب" style="background: rgba(16,185,129,0.14); color: #34d399; border: 1px solid rgba(16,185,129,0.35); border-radius: 4px; padding: 4px 7px; cursor: pointer; margin-left: 4px; font-family: 'Tajawal', sans-serif; font-weight: 700;">💬 واتساب</button>
                        <button onclick="editHubVoucher('${vid}', '${x._source}', ${rowIdx})" style="background: rgba(56,189,248,0.12); color: var(--blue, #0284c7); border: 1px solid rgba(56,189,248,0.35); border-radius: 4px; padding: 4px 8px; cursor: pointer; margin-left: 4px; font-family: 'Tajawal', sans-serif; font-weight: 700;">تعديل</button>
                        <button onclick="deleteHubVoucher('${vid}', '${x._storeKey}')" style="background: rgba(244,63,94,0.12); color: var(--red, #e11d48); border: 1px solid rgba(244,63,94,0.35); border-radius: 4px; padding: 4px 8px; cursor: pointer; font-family: 'Tajawal', sans-serif; font-weight: 700;">حذف</button>
                    </td>
                </tr>
            `}).join('');
        } catch(e) {
            console.error(e);
            document.getElementById('recent-transactions-body').innerHTML = '<tr><td colspan="9" style="text-align:center; padding:20px; color:#ef4444;">خطأ في جلب البيانات: ' + (e.message || e) + '</td></tr>';
        }
    });

    window.filterHubVouchers = function(q) {
        const searchInput = document.getElementById('hub-voucher-search');
        const typeSelect = document.getElementById('hub-type-filter');
        const term = String((q !== undefined ? q : (searchInput ? searchInput.value : '')) || '').trim().toLowerCase();
        const typeFilter = typeSelect ? typeSelect.value : 'all';
        const rows = document.querySelectorAll('#recent-transactions-body tr');
        rows.forEach(r => {
            const txt = (r.textContent || '').toLowerCase();
            const typeCell = r.children[1] ? r.children[1].textContent : '';
            const matchSearch = !term || txt.includes(term);
            const matchType = typeFilter === 'all' || typeCell.includes(typeFilter);
            r.style.display = (matchSearch && matchType) ? '' : 'none';
        });
    };
    window.exportHubVouchersCSV = function() {
        const rows = [['رقم السند','النوع','التاريخ','البيان','من حساب','إلى حساب','المبلغ','المستخدم']];
        document.querySelectorAll('#recent-transactions-body tr').forEach(tr => {
            if (tr.style.display === 'none') return;
            const tds = tr.querySelectorAll('td');
            if (tds.length >= 8) {
                rows.push([
                    tds[0].innerText.trim(),
                    tds[1].innerText.trim(),
                    tds[2].innerText.trim(),
                    tds[3].innerText.trim(),
                    tds[4].innerText.trim(),
                    tds[5].innerText.trim(),
                    tds[6].innerText.trim(),
                    tds[7].innerText.trim()
                ]);
            }
        });
        const csv = '\uFEFF' + rows.map(r => r.map(v => '"' + String(v ?? '').replace(/"/g, '""') + '"').join(',')).join('\r\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'Financial_Vouchers_' + new Date().toISOString().slice(0,10) + '.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    };
    window.showHubVoucherQR = function(rowIdx) {
        try {
            const raw = sessionStorage.getItem('_hub_voucher_' + rowIdx);
            if (!raw) return;
            const x = JSON.parse(raw);
            const vid = x.voucherNo || x.id || 'M260000';
            const amt = Number(x.amount || x.totalAmount || x.amountLocal || 0).toLocaleString();
            if (window.openVoucherQRBarcodeModal) {
                window.openVoucherQRBarcodeModal({
                    id: vid,
                    typeLabel: x._type || 'سند مالي معتمد',
                    date: (x.date || x.createdAt || '').slice(0, 10),
                    fromAccount: x.fromAccount || x.withdrawalAccount || 'متعدد',
                    toAccount: x.toAccount || x.depositAccount || 'متعدد',
                    amount: amt,
                    currency: x.currency || 'SDG',
                    statement: x.description || x.notes || x.statement || '—'
                });
            }
        } catch(e) { console.error(e); }
    };
    window.sendHubVoucherWA = function(rowIdx) {
        try {
            const raw = sessionStorage.getItem('_hub_voucher_' + rowIdx);
            if (!raw) return;
            const x = JSON.parse(raw);
            const vid = x.voucherNo || x.id || 'M260000';
            const amt = Number(x.amount || x.totalAmount || x.amountLocal || 0).toLocaleString();
            const vObj = {
                id: vid,
                typeLabel: x._type || 'سند مالي معتمد',
                date: (x.date || x.createdAt || '').slice(0, 10),
                fromAccount: x.fromAccount || x.withdrawalAccount || 'متعدد',
                toAccount: x.toAccount || x.depositAccount || 'متعدد',
                amount: amt,
                currency: x.currency || 'SDG',
                statement: x.description || x.notes || x.statement || '—'
            };
            const baseOrigin = window.location.origin + window.location.pathname.replace(/\/[^\/]*$/, '');
            const verifyUrl = baseOrigin + '/verify-voucher.php?id=' + encodeURIComponent(vid) + '&amt=' + encodeURIComponent(amt) + '&date=' + encodeURIComponent(vObj.date) + '&type=' + encodeURIComponent(vObj.typeLabel);
            if (window.sendVoucherQRWhatsApp) {
                window.sendVoucherQRWhatsApp(vObj, verifyUrl);
            }
        } catch(e) { console.error(e); }
    };
    window.editHubVoucher = function(id, source, rowIdx) {
        // Store the full voucher data so the target page can load it reliably
        try {
            let storedData = sessionStorage.getItem('_hub_voucher_' + rowIdx);
            if (storedData) {
                sessionStorage.setItem('_edit_voucher_data', storedData);
            }
        } catch(e) { console.error('Failed to store voucher for edit:', e); }
        
        let route = '';
        if (source === 'sr') route = 'single-cash-payment.php?type=receipt&id=' + id;
        else if (source === 'br') route = 'multi-cash-payment.php?type=receipt&id=' + id;
        else if (source === 'sp') route = 'single-cash-payment.php?id=' + id;
        else if (source === 'bp') route = 'multi-cash-payment.php?id=' + id;
        else if (source === 'cr') route = 'multi-cash-payment.php?type=receipt&id=' + id;
        else if (source === 'cp') route = 'multi-cash-payment.php?id=' + id;
        else if (source === 'jv') route = 'journal-voucher.php?id=' + encodeURIComponent(id);
        
        if (route) window.location.href = route;
    };

    window.showVividRedVoucherDeleteModal = function(titleTxt, bodyTxt, onConfirmFn) {
        document.getElementById('vh-red-del-modal')?.remove();
        const ov = document.createElement('div');
        ov.id = 'vh-red-del-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:100060;background:rgba(5,5,10,0.82);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Tajawal,Cairo,sans-serif;';
        ov.innerHTML = `<div style="width:100%;max-width:460px;background:#1c0b0e;border:3px solid #ff1a1a;border-radius:16px;box-shadow:0 28px 60px rgba(220,38,38,0.72),0 0 0 1px rgba(252,165,165,0.45);overflow:hidden;">
            <div style="background:linear-gradient(135deg,#dc2626,#7f1d1d);border-bottom:2px solid #fca5a5;padding:14px 18px;display:flex;justify-content:space-between;align-items:center;">
                <h3 style="color:#ffffff;font-weight:900;margin:0;font-size:1.05rem;display:flex;align-items:center;gap:8px;"><span>🚨</span> ${titleTxt}</h3>
                <button type="button" onclick="document.getElementById('vh-red-del-modal')?.remove()" style="background:none;border:none;color:#ffffff;font-size:1.15rem;font-weight:900;cursor:pointer;">✕</button>
            </div>
            <div style="padding:20px;color:#fef2f2;text-align:center;line-height:1.7;font-size:0.97rem;font-weight:800;">${bodyTxt}<div style="color:#fca5a5;font-size:0.84rem;margin-top:8px;">⚠️ سيتم حذف السند نهائياً وتحديث الحسابات وفك ارتباطه بأي فاتورة تلقائياً.</div></div>
            <div style="display:flex;justify-content:center;gap:12px;background:rgba(69,10,10,0.75);border-top:1.5px solid rgba(239,68,68,0.45);padding:13px;">
                <button type="button" onclick="document.getElementById('vh-red-del-modal')?.remove()" style="padding:9px 20px;border-radius:10px;background:transparent;border:1.5px solid rgba(252,165,165,0.45);color:#fecaca;font-weight:800;cursor:pointer;">✕ تراجع</button>
                <button type="button" id="vh-red-del-ok" style="padding:9px 22px;border-radius:10px;background:linear-gradient(135deg,#ff1a1a,#dc2626);border:2px solid #fca5a5;color:#ffffff;font-weight:900;cursor:pointer;box-shadow:0 0 22px rgba(255,26,26,0.7);">🚨 نعم، حذف السند نهائياً</button>
            </div>
        </div>`;
        document.body.appendChild(ov);
        ov.querySelector('#vh-red-del-ok').onclick = () => { ov.remove(); onConfirmFn(); };
    };

    window.deleteHubVoucher = async function(id, storeKey, confirmed = false) {
        if (!confirmed) {
            return window.showVividRedVoucherDeleteModal('تأكيد حذف السند المالي', `هل أنت متأكد من حذف السند المالي رقم <strong style="color:#fde047;">(${id})</strong> نهائياً؟`, () => window.deleteHubVoucher(id, storeKey, true));
        }
        try {
            const getTK = window.getTenantKey || ((k) => k);
            let data = (await localforage.getItem(storeKey)) || JSON.parse(localStorage.getItem(storeKey) || '[]') || [];
            if (!Array.isArray(data) && data) data = Object.values(data);
            let idx = data.findIndex(v => v && (String(v.id) === String(id) || String(v.voucherNo) === String(id)));
            const targetRec = idx > -1 ? data[idx] : { id, voucherNo: id, type: String(storeKey).includes('receipt') ? 'receipt' : 'payment' };
            const delPayload = Object.assign({}, targetRec, { id, voucherNo: id, isEdit: true, deleted: 1, isDeleted: true });
            delete delPayload.idempotencyKey; delete delPayload.idempotency_key;
            const mirrorAction = (storeKey === 'erp_journal_vouchers_v1') ? 'save_journal_entry' : 'save_voucher';
            const srvResp = await fetch('api/mirror_sync.php?action=' + mirrorAction, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(delPayload) });
            const srvJson = await srvResp.json().catch(() => ({}));
            if (!srvResp.ok || srvJson.governance_blocked || srvJson.rbac_denied || srvJson.fiscal_locked || srvJson.success === false) {
                alert('🚫 ' + (srvJson.error || 'تعذر حذف السند من الخادم (صلاحية أو ارتباط أو فترة مقفلة).'));
                return;
            }
            const allKeys = Array.from(new Set([storeKey, getTK(storeKey), 'erp_single_receipts_v1', getTK('erp_single_receipts_v1'), 'erp_single_payments_v1', getTK('erp_single_payments_v1'), 'magaies_vouchers_cache', 'magaiees_vouchers_history']));
            for (const k of allKeys) {
                try {
                    let arr = JSON.parse(localStorage.getItem(k) || '[]');
                    if (Array.isArray(arr)) { arr = arr.filter(v => !(v && (String(v.id) === String(id) || String(v.voucherNo) === String(id)))); localStorage.setItem(k, JSON.stringify(arr)); }
                    let lfArr = await localforage.getItem(k);
                    if (Array.isArray(lfArr)) await localforage.setItem(k, lfArr.filter(v => !(v && (String(v.id) === String(id) || String(v.voucherNo) === String(id)))));
                } catch (_) {}
            }
            const refInv = String(targetRec.refInvoice || '').trim();
            if (refInv) {
                ['erp_sales_invoices_v1', getTK('erp_sales_invoices_v1'), 'magaies_local_sales_invoices_v1', 'erp_purchase_invoices_v1', getTK('erp_purchase_invoices_v1'), 'erp_purchases_v1', 'erp_purchases_v5', 'magaies_local_purchase_invoices_v1'].forEach(ik => {
                    try {
                        let ia = JSON.parse(localStorage.getItem(ik) || '[]');
                        if (Array.isArray(ia)) { ia.forEach(inv => { if (inv && String(inv.invoiceNo || inv.id) === refInv && (targetRec.autoFromSales || targetRec.autoFromPurchase || String(inv.linkedFinancialVoucherNo || '') === String(id))) { inv.paidAmount = 0; inv.cashAmount = 0; inv.bankTransfers = []; inv.cheques = []; inv.linkedFinancialVoucherNo = ''; } }); localStorage.setItem(ik, JSON.stringify(ia)); }
                    } catch (_) {}
                });
                ['erp_inv_' + refInv, 'erp_pur_' + refInv].forEach(sk => { try { const o = JSON.parse(localStorage.getItem(sk) || 'null'); if (o) { o.paidAmount = 0; o.cashAmount = 0; o.bankTransfers = []; o.cheques = []; o.linkedFinancialVoucherNo = ''; localStorage.setItem(sk, JSON.stringify(o)); } } catch (_) {} });
            }
            if (typeof window.updateAllLiveBalances === 'function') { try { window.updateAllLiveBalances(); } catch(_eb){} }
            if (window.rebuildGLFromAllTables) window.rebuildGLFromAllTables(false);
            if (typeof showToast === 'function') showToast('تم حذف السند نهائياً وفك ارتباطه وتحديث الحسابات.', 'success');
            setTimeout(() => window.location.reload(), 700);
        } catch(e) {
            console.error(e);
            alert('حدث خطأ أثناء الحذف.');
        }
    };
    </script>
    <style>
        @keyframes shakeEdit {
            0% { transform: rotate(-1deg); }
            50% { transform: rotate(1.5deg); }
            100% { transform: rotate(-1deg); }
        }
        .vouchers-grid.edit-mode .premium-card {
            animation: none; /* cpu-opt */
            cursor: grab !important;
            box-shadow: 0 0 15px rgba(234,179,8,0.5);
            /* Disable normal hover effects during edit mode */
            transform: none !important;
        }
        .vouchers-grid.edit-mode .premium-card:active {
            cursor: grabbing !important;
        }
        .sortable-ghost {
            opacity: 0.4;
            background: rgba(255,255,255,0.1);
        }
    
        
        /* Universal Light Theme Overrides for Internal Screens */
        :root.light-theme body,
        :root.light-theme .ambient-bg {
            background: #f8fafc !important;
        }
        :root.light-theme .glass-panel,
        :root.light-theme .neo-card,
        :root.light-theme .summary-card,
        :root.light-theme .filter-panel,
        :root.light-theme .chart-card,
        :root.light-theme .kpi-card,
        :root.light-theme .premium-header,
        :root.light-theme .top-header,
        :root.light-theme .header-area {
            background: #ffffff !important;
            border-color: rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05) !important;
            color: #0f172a !important;
        }
        :root.light-theme .glass-panel *,
        :root.light-theme .neo-card *,
        :root.light-theme .summary-card * {
            text-shadow: none !important;
        }
        :root.light-theme table.pro-table th,
        :root.light-theme .pos-grid thead th,
        :root.light-theme .ledger-table th,
        :root.light-theme .report-table th {
            background: #f1f5f9 !important;
            color: #0f172a !important;
            border-bottom: 2px solid #cbd5e1 !important;
        }
        :root.light-theme table.pro-table td,
        :root.light-theme .pos-grid tbody td,
        :root.light-theme .ledger-table td,
        :root.light-theme .report-table td {
            color: #1e293b !important;
            border-bottom: 1px solid rgba(0,0,0,0.08) !important;
        }
        :root.light-theme table.pro-table tbody tr:hover td,
        :root.light-theme .pos-grid tbody tr:hover td,
        :root.light-theme .ledger-table tbody tr:hover td,
        :root.light-theme .report-table tbody tr:hover td {
            background: rgba(0,0,0,0.02) !important;
        }
        :root.light-theme .h-label,
        :root.light-theme .form-label,
        :root.light-theme .tot-lbl,
        :root.light-theme .lbl,
        :root.light-theme label,
        :root.light-theme .table-header {
            color: #334155 !important;
        }
        :root.light-theme .tot-val,
        :root.light-theme .val {
            color: #0f172a !important;
        }
        :root.light-theme .h-form-group,
        :root.light-theme .control-panel {
            background: transparent !important;
            border-color: rgba(0,0,0,0.08) !important;
        }
        :root.light-theme .modern-btn {
            color: #1e293b !important;
        }
        :root.light-theme .modern-btn:hover {
            color: #0f172a !important;
        }
        /* Neon text colors correction for light theme */
        :root.light-theme .text-emerald-400, :root.light-theme span[style*="color: #34d399"], :root.light-theme span[style*="color:#34d399"] { color: #059669 !important; }
        :root.light-theme .text-rose-400, :root.light-theme span[style*="color: #f87171"], :root.light-theme span[style*="color:#f87171"] { color: #e11d48 !important; }
        :root.light-theme .text-sky-400, :root.light-theme span[style*="color: #38bdf8"], :root.light-theme span[style*="color:#38bdf8"] { color: #0284c7 !important; }
        :root.light-theme .text-purple-400, :root.light-theme span[style*="color: #c084fc"], :root.light-theme span[style*="color:#c084fc"] { color: #7c3aed !important; }
        :root.light-theme .text-amber-400, :root.light-theme span[style*="color: #fbbf24"], :root.light-theme span[style*="color:#fbbf24"] { color: #b45309 !important; }
\n</style>
    <!-- SortableJS for Drag and Drop -->
    <script defer src="js/vendor/Sortable.min.js"></script>
    <script>
        let isEditMode = false;
        let sortableInstance = null;

        document.addEventListener('DOMContentLoaded', () => {
            const grid = document.querySelector('.vouchers-grid');
            const savedOrder = JSON.parse(localStorage.getItem('vouchers_hub_order') || '[]');
            
            if (savedOrder && savedOrder.length > 0) {
                const cards = Array.from(grid.children);
                cards.sort((a, b) => {
                    const idA = a.getAttribute('data-href');
                    const idB = b.getAttribute('data-href');
                    if(!idA || !idB) return 0;
                    const indexA = savedOrder.indexOf(idA);
                    const indexB = savedOrder.indexOf(idB);
                    const posA = indexA === -1 ? 999 : indexA;
                    const posB = indexB === -1 ? 999 : indexB;
                    return posA - posB;
                });
                cards.forEach(card => grid.appendChild(card));
            }

            if (typeof Sortable !== 'undefined') {
                sortableInstance = new Sortable(grid, {
                    animation: 150,
                    disabled: true,
                    ghostClass: 'sortable-ghost',
                    onEnd: function () {
                        const newOrder = Array.from(grid.children)
                            .map(c => c.getAttribute('data-href'))
                            .filter(href => href);
                        localStorage.setItem('vouchers_hub_order', JSON.stringify(newOrder));
                    }
                });
            }

            // Prevent clicks when in edit mode
            grid.addEventListener('click', (e) => {
                if (isEditMode) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            }, true);
            
            // Override onclick attributes during edit mode to prevent navigation
            const cards = grid.querySelectorAll('.premium-card');
            cards.forEach(card => {
                const originalOnClick = card.getAttribute('onclick');
                if (originalOnClick) {
                    card.setAttribute('data-onclick', originalOnClick);
                    card.onclick = function(e) {
                        if (isEditMode) {
                            e.preventDefault();
                            return false;
                        } else {
                            // execute original onclick
                            window.location.href = card.getAttribute('data-href');
                        }
                    };
                }
            });
        });

        function toggleEditMode() {
            isEditMode = !isEditMode;
            const btn = document.getElementById('edit-order-btn');
            const grid = document.querySelector('.vouchers-grid');
            
            if (isEditMode) {
                btn.innerHTML = '✔️ حفظ الترتيب';
                btn.style.background = '#10b981';
                btn.style.color = '#fff';
                btn.style.borderColor = '#059669';
                grid.classList.add('edit-mode');
                if (sortableInstance) sortableInstance.option('disabled', false);
            } else {
                btn.innerHTML = '⚙️ ترتيب';
                btn.style.background = 'rgba(234,179,8,0.2)';
                btn.style.color = '#fbbf24';
                btn.style.borderColor = 'rgba(234,179,8,0.4)';
                grid.classList.remove('edit-mode');
                if (sortableInstance) sortableInstance.option('disabled', true);
            }
        }
    </script>
    <style id="vh-purchase-constitution-2027">
        :root, html.light-theme, body.light-theme { --lt-bg-main: #e4d7c5; --lt-bg-card: #f2eadf; --lt-bg-strip: #d8c8b2; --lt-bg-input: #ffffff; --lt-border: #85684a; --lt-text: #120500; --lt-subtext: #2a1004; }
        html.light-theme[data-light-tone="royal_bronze"], body.light-theme[data-light-tone="royal_bronze"] { --lt-bg-main: #d8c3a5; --lt-bg-card: #eae0d2; --lt-bg-strip: #cbb28f; --lt-bg-input: #ffffff; --lt-border: #705232; --lt-text: #120500; }
        html.light-theme[data-light-tone="platinum_gray"], body.light-theme[data-light-tone="platinum_gray"] { --lt-bg-main: #cbd5e1; --lt-bg-card: #e2e8f0; --lt-bg-strip: #b8c4d4; --lt-bg-input: #ffffff; --lt-border: #475569; --lt-text: #020617; }
        html.light-theme[data-light-tone="crystal_silver"], body.light-theme[data-light-tone="crystal_silver"] { --lt-bg-main: #dcdfe4; --lt-bg-card: #eef0f4; --lt-bg-strip: #cfd4dc; --lt-bg-input: #ffffff; --lt-border: #64748b; --lt-text: #000000; }
        html.light-theme[data-light-tone="sage_pearl"], body.light-theme[data-light-tone="sage_pearl"] { --lt-bg-main: #cfded6; --lt-bg-card: #e3ece7; --lt-bg-strip: #bed2c7; --lt-bg-input: #ffffff; --lt-border: #3d6b58; --lt-text: #021a10; }
        html.light-theme[data-light-tone="sky_alabaster"], body.light-theme[data-light-tone="sky_alabaster"] { --lt-bg-main: #cad9e8; --lt-bg-card: #e1ebf5; --lt-bg-strip: #b7cce0; --lt-bg-input: #ffffff; --lt-border: #3b668c; --lt-text: #031526; }
        html.light-theme[data-light-tone="warm_mocha_dark"], body.light-theme[data-light-tone="warm_mocha_dark"] { --lt-bg-main: #c7b299; --lt-bg-card: #dcd0c0; --lt-bg-strip: #b89f82; --lt-bg-input: #ffffff; --lt-border: #593e25; --lt-text: #120500; }
        html.light-theme[data-light-tone="deep_slate_dark"], body.light-theme[data-light-tone="deep_slate_dark"] { --lt-bg-main: #b0bec5; --lt-bg-card: #cfd8dc; --lt-bg-strip: #90a4ae; --lt-bg-input: #ffffff; --lt-border: #37474f; --lt-text: #000000; }
        html:not(.light-theme) body, html:not(.light-theme) .ambient-bg { background: #010308 !important; color: #ffffff !important; }
        html:not(.light-theme) .premium-header, html:not(.light-theme) .premium-card, html:not(.light-theme) .vh-kpi-card { background: #152342 !important; border: 2px solid #2b4570 !important; color: #ffffff !important; box-shadow: 0 8px 22px rgba(0,0,0,0.6) !important; }
        html:not(.light-theme) #hub-voucher-search, html:not(.light-theme) #hub-type-filter { background: #0b1120 !important; color: #ffffff !important; border: 2px solid #38bdf8 !important; font-weight: 900 !important; }
        html.light-theme body, html.light-theme .ambient-bg { background: var(--lt-bg-main) !important; color: var(--lt-text) !important; }
        html.light-theme .premium-header, html.light-theme .premium-card, html.light-theme .recent-transactions-card { background: var(--lt-bg-card) !important; border: 3px solid var(--lt-border) !important; color: var(--lt-text) !important; box-shadow: 0 6px 18px rgba(0,0,0,0.12) !important; }
        html.light-theme .v-title, html.light-theme .recent-transactions-card h3, html.light-theme table.pro-table th, html.light-theme table.pro-table td { color: var(--lt-text) !important; font-weight: 900 !important; }
        html.light-theme table.pro-table thead tr, html.light-theme table.pro-table th { background: var(--lt-bg-strip) !important; border-bottom: 3px solid var(--lt-border) !important; font-size: 0.96rem !important; }
        html.light-theme #hub-voucher-search, html.light-theme #hub-type-filter { background: #ffffff !important; color: #120500 !important; border: 2.5px solid var(--lt-border) !important; font-weight: 900 !important; }
        .vh-kpi-card { border-radius: 14px !important; box-shadow: 0 4px 12px rgba(0,0,0,0.25) !important; }
        .vh-kpi-emerald { background: linear-gradient(135deg, #065f46, #047857) !important; border: 2px solid #34d399 !important; }
        .vh-kpi-crimson { background: linear-gradient(135deg, #9f1239, #be123c) !important; border: 2px solid #fb7185 !important; }
        .vh-kpi-sky { background: linear-gradient(135deg, #075985, #0369a1) !important; border: 2px solid #38bdf8 !important; }
        .vh-kpi-amber { background: linear-gradient(135deg, #92400e, #b45309) !important; border: 2px solid #fbbf24 !important; }
        .vh-kpi-card .vh-kpi-lbl, .vh-kpi-card .vh-kpi-val, .vh-kpi-card .vh-kpi-sub { color: #ffffff !important; font-weight: 900 !important; }
        .vh-kpi-card .vh-kpi-val { font-size: 1.58rem !important; font-family: 'Outfit', 'Tajawal', monospace !important; }
        .is-zero-val { opacity: 0.38 !important; }
    </style>
    <script>
    (function(){
        const TONES = [
            { id: 'ivory_default', label: 'عاجي ملكي (افتراضي)', swatch: '#e4d7c5', isDark: false },
            { id: 'royal_bronze', label: 'برونزي دافئ', swatch: '#d8c3a5', isDark: false },
            { id: 'platinum_gray', label: 'بلاتينيوم صخري', swatch: '#cbd5e1', isDark: false },
            { id: 'crystal_silver', label: 'فضي كريستال', swatch: '#dcdfe4', isDark: false },
            { id: 'sage_pearl', label: 'لؤلؤي عشبي', swatch: '#cfded6', isDark: false },
            { id: 'sky_alabaster', label: 'مرمر سماوي', swatch: '#cad9e8', isDark: false },
            { id: 'warm_mocha_dark', label: 'موكا غامق دافئ', swatch: '#c7b299', isDark: false },
            { id: 'deep_slate_dark', label: 'رصاصي داكن', swatch: '#b0bec5', isDark: false },
            { id: 'dark_midnight', label: 'الوضع الليلي الملكي', swatch: '#010308', isDark: true }
        ];
        window.applyPurchaseLightTone = function(toneId) {
            const t = TONES.find(x => x.id === toneId) || TONES[0];
            localStorage.setItem('magaies_light_tone', t.id);
            document.cookie = 'magaies_light_tone=' + t.id + ';path=/;max-age=31536000';
            if (t.isDark) {
                document.documentElement.classList.remove('light-theme');
                if (document.body) document.body.classList.remove('light-theme');
                document.documentElement.removeAttribute('data-light-tone');
                if (document.body) document.body.removeAttribute('data-light-tone');
                localStorage.setItem('magaies_active_theme', 'midnight_obsidian');
            } else {
                document.documentElement.classList.add('light-theme');
                if (document.body) document.body.classList.add('light-theme');
                document.documentElement.setAttribute('data-light-tone', t.id);
                if (document.body) document.body.setAttribute('data-light-tone', t.id);
                localStorage.setItem('magaies_active_theme', 'warm_cream');
            }
        };
        window.openPurchaseLightTonePopover = function(btnEl) {
            if (typeof window.openUniversalErpTonePopover === "function" && window.openUniversalErpTonePopover !== window.openPurchaseLightTonePopover) {
                window.openUniversalErpTonePopover(btnEl);
                return;
            }
        };
        let vhCurMode = 'SDG';
        window.toggleVouchersHubCurrency = function() {
            vhCurMode = (vhCurMode === 'SDG') ? 'USD' : 'SDG';
            const fx = Number(localStorage.getItem('erp_exchange_rate_usd') || localStorage.getItem('usd_exchange_rate') || 600) || 600;
            const btn = document.getElementById('vh-fin-currency-toggle');
            if (btn) btn.textContent = vhCurMode === 'USD' ? '💱 دولار ($) ⇄ جنيه' : '💱 جنيه (ج.س) ⇄ دولار';
            ['hub-kpi-receipts', 'hub-kpi-payments', 'hub-kpi-netflow'].forEach(id => {
                const el = document.getElementById(id);
                if (!el || el.dataset.rawSdg === undefined) return;
                const raw = Number(el.dataset.rawSdg) || 0;
                el.textContent = vhCurMode === 'USD' ? ('$' + (raw / fx).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })) : (raw.toLocaleString() + ' SDG');
            });
            document.querySelectorAll('.vh-amt-cell').forEach(td => {
                const raw = Number(td.dataset.rawSdg) || 0;
                td.textContent = vhCurMode === 'USD' ? ('$' + (raw / fx).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })) : raw.toLocaleString();
            });
        };
        const getCkVh = () => { const m = document.cookie.match(/(?:^|; )magaies_light_tone=([^;]*)/); return m ? decodeURIComponent(m[1]) : ""; };
        window.applyPurchaseLightTone(getCkVh() || localStorage.getItem("magaies_light_tone") || "ivory_default");
    })();
    </script>
</body>
</html>
