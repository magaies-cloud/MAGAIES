<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
$page_title = 'دفتر الأستاذ (SGL) - Launcher';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
<script src="js/lang.js?v=20261029_fast"></script>
<script>
(function(){
    var l = localStorage.getItem('erp_lang') || 'ar';
    if(l==='en') {
        document.documentElement.setAttribute('dir','ltr');
        document.documentElement.setAttribute('lang','en');
    }
    // Activate Royal Navy (نفس كحلي شاشة المشتريات) by default unless user explicitly picked another tone in GL
    if (!localStorage.getItem('magaies_gl_navy_boot_20261112')) {
        localStorage.setItem('magaies_active_theme', 'midnight_obsidian');
        localStorage.setItem('magaies_light_tone', 'dark_midnight');
        document.cookie = 'magaies_active_theme=midnight_obsidian; path=/; max-age=31536000';
        document.cookie = 'magaies_light_tone=dark_midnight; path=/; max-age=31536000';
        localStorage.setItem('magaies_gl_navy_boot_20261112', '1');
    }
    var raw = localStorage.getItem('magaies_active_theme') || 'midnight_obsidian';
    var rawTone = localStorage.getItem('magaies_light_tone') || 'dark_midnight';
    var isLight = ['warm_cream', 'ultra_white', 'exec_gray'].includes(raw);
    document.documentElement.setAttribute('data-theme', isLight ? raw : 'midnight_obsidian');
    document.documentElement.setAttribute('data-light-tone', isLight ? rawTone : 'dark_midnight');
    document.documentElement.classList.toggle('light-theme', isLight);
    document.documentElement.classList.toggle('dark-theme', !isLight);
})();
</script>

    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800;900&family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;800&family=Fira+Code:wght@400;600;700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دفتر الأستاذ | السيطرة ERP</title>
    <link rel="stylesheet" href="css/design-system.css?v=20260726">
    <link rel="stylesheet" href="css/theme.css?v=20260726">
    <link rel="stylesheet" href="css/components.css?v=20260726">
    <link rel="stylesheet" href="css/sales-invoice.css?v=20260726">
    <link rel="stylesheet" href="css/purchase-module-v2.css?v=<?php echo file_exists('css/purchase-module-v2.css') ? filemtime('css/purchase-module-v2.css') : '2027'; ?>">
    <!-- STRICT 2G LAZY RULE: ApexCharts loads strictly on demand via MagaiesLazy -->
    <style>
        /* ── Modern Launcher Styling ── */
        .report-header { 
            background: linear-gradient(135deg, rgba(56, 189, 248,0.15), rgba(15,23,42,0.9)); 
            border: 1px solid rgba(56, 189, 248,0.2); 
            border-radius: 14px; 
            padding: 18px 24px; 
            margin-bottom: 12px; 
            box-shadow: 0 8px 25px rgba(0,0,0,0.4);
            position: relative;
            z-index: 100;
        }
        :root.light-theme .report-header {
            background: linear-gradient(135deg, #ffffff, #f8fafc) !important;
            border-color: rgba(56, 189, 248,0.3) !important;
        }
        
        .filter-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 14px; }
        .filter-group { display: flex; flex-direction: column; gap: 6px; position: relative; }
        .filter-group label { font-size:0.85rem; font-weight:800; color:#fb923c; display:flex; align-items:center; gap:4px; }
        :root.light-theme .filter-group label { color:#c2410c !important; }
        
        .filter-input { 
            width: 100%; 
            background: rgba(0,0,0,0.3); 
            border: 1px solid rgba(255,255,255,0.1); 
            color: #f8fafc; 
            padding: 8px 12px; 
            border-radius: 8px; 
            font-family: inherit; 
            font-size: 0.9rem; 
            font-weight: 700;
            transition: transform 0.2s, opacity 0.2s, background-color 0.2s, border-color 0.2s, color 0.2s; 
            box-sizing: border-box;
            height: 40px;
        }
        .filter-input:focus { border-color: #fb923c; outline: none; background: rgba(0,0,0,0.5); box-shadow: 0 0 0 3px rgba(56, 189, 248,0.15); }
        :root.light-theme .filter-input { background: #ffffff !important; color: #0f172a !important; border-color: rgba(0,0,0,0.1) !important; }
        
        /* AutoComplete Styles */
        .search-wrap { display:flex; width: 100%; align-items: center; position: relative; }
        .gl-voice-mic-btn {
            position: absolute; left: 44px; top: 50%; transform: translateY(-50%);
            background: linear-gradient(135deg, #0284c7, #6366f1);
            border: 1px solid rgba(255,255,255,0.25); color: #fff; border-radius: 8px;
            width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;
            cursor: pointer; font-size: 0.92rem; z-index: 12; transition: transform 0.15s ease;
            box-shadow: 0 2px 8px rgba(56, 189, 248,0.35);
        }
        .gl-voice-mic-btn:hover { transform: translateY(-50%) !important; background: linear-gradient(135deg, #facc15, #eab308) !important; color: #1e293b !important; border-color: #fef08a !important; box-shadow: 0 0 12px rgba(250, 204, 21, 0.85) !important; }
        .gl-voice-mic-btn.is-listening { background: linear-gradient(135deg, #ef4444, #dc2626); }
        .search-transfer-btn {
            position: absolute;
            left: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: linear-gradient(135deg, #0284c7, #6366f1);
            border: 1px solid rgba(255,255,255,0.25);
            color: #fff;
            border-radius: 8px;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 0.95rem;
            z-index: 12;
            transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.2s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.2s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.2s cubic-bezier(0.4, 0, 0.2, 1), color 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 2px 8px rgba(56, 189, 248,0.35);
        }
        .search-transfer-btn:hover {
            transform: translateY(-50%) scale(1.08);
            background: linear-gradient(135deg, #fb923c, #818cf8);
            box-shadow: 0 4px 14px rgba(56, 189, 248,0.6);
        }
        .search-clear-btn { position:absolute; left:46px; top:50%; transform:translateY(-50%); background:none; border:none; color:#f87171; cursor:pointer; display:none; padding:4px; z-index:10; font-size:1.2rem; }
        .autocomplete-list { position:absolute; top:calc(100% + 4px); right:0; left:0; background:#1e293b; border:1.5px solid #475569; border-radius:10px; list-style:none; margin:0; padding:6px; display:none; max-height:280px; overflow-y:auto; z-index:1000; box-shadow:0 10px 30px rgba(0,0,0,0.6); }
        .autocomplete-list li { padding:10px 14px; cursor:pointer; color:#f8fafc; font-size:1.25rem; border-radius:8px; margin-bottom:3px; font-weight:800; display:flex; justify-content:space-between; align-items:center; transition: background 0.15s ease; }
        .autocomplete-list li:hover, .autocomplete-list li.active { background:rgba(56, 189, 248, 0.2); }
        .autocomplete-list li .acc-name-text { color: #ffd700 !important; font-size: 1.25rem !important; font-weight: 800 !important; text-shadow: 0 0 10px rgba(250, 204, 21, 0.35); font-family: 'Cairo', 'Tajawal', sans-serif; }
        .search-highlight-match {
            color: #ff9800 !important;
            font-weight: 900 !important;
            background: transparent !important;
            box-shadow: none !important;
            border: none !important;
            padding: 0 !important;
            display: inline !important;
            text-decoration: underline;
        }
        .autocomplete-list li:hover .search-highlight-match,
        .autocomplete-list li.active .search-highlight-match {
            color: #ffaa00 !important;
            font-weight: 900 !important;
            background: transparent !important;
            text-shadow: none !important;
        }
        :root.light-theme .autocomplete-list { background:#ffffff !important; border-color:#e2e8f0 !important; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        :root.light-theme .autocomplete-list li { color:#1e293b !important; }
        :root.light-theme .autocomplete-list li .acc-name-text { color: #b45309 !important; text-shadow: none; }
        :root.light-theme .autocomplete-list li:hover { background:#fef3c7 !important; }
        
        .selected-account-chip { display:none; align-items:center; gap:10px; width:100%; background:#0f172a !important; border:1.5px solid rgba(250,204,21,0.5) !important; border-radius:8px; padding:0 14px; height:44px; box-sizing:border-box; }
        .selected-account-chip #chip-name { color: #ffd700 !important; font-size: 1.38rem !important; font-weight: 900 !important; text-shadow: 0 0 10px rgba(250, 204, 21, 0.4); font-family: 'Cairo', 'Tajawal', sans-serif; }
        :root.light-theme .selected-account-chip { background:#f8fafc !important; border-color:rgba(217,119,6,0.5) !important; }
        :root.light-theme .selected-account-chip #chip-name { color: #b45309 !important; text-shadow: none; }
        #account-search-input { font-size: 1.28rem !important; font-weight: 800 !important; color: #ffd700 !important; height: 44px; background: #0f172a !important; border: 1.5px solid rgba(250, 204, 21, 0.4) !important; border-radius: 8px; padding-left: 80px !important; }
        #account-search-input::placeholder { color: rgba(250, 204, 21, 0.7) !important; font-size: 1.05rem; }
        #account-search-input:focus { background: #0b1120 !important; border-color: #ffd700 !important; box-shadow: 0 0 0 3px rgba(250, 204, 21, 0.25) !important; }
        :root.light-theme #account-search-input { background: #f8fafc !important; color: #b45309 !important; border-color: rgba(217, 119, 6, 0.4) !important; }
        :root.light-theme #account-search-input::placeholder { color: rgba(180, 83, 9, 0.6) !important; }

        /* ── Transfer Inquiry & Verification Card ── */
        .transfer-inquiry-card {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.96), rgba(15, 23, 42, 0.98));
            border: 2px solid #0284c7;
            border-radius: 16px;
            padding: 18px 22px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5), 0 0 25px rgba(56, 189, 248, 0.25);
            color: #f8fafc;
            animation: ctxFadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            z-index: 50;
            font-family: 'Tajawal', sans-serif;
        }
        :root.light-theme .transfer-inquiry-card {
            background: linear-gradient(135deg, #ffffff, #f8fafc) !important;
            border-color: #0284c7 !important;
            color: #0f172a !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1), 0 0 15px rgba(56, 189, 248, 0.15) !important;
        }
        .transfer-info-box {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 10px 14px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        :root.light-theme .transfer-info-box {
            background: rgba(0, 0, 0, 0.03) !important;
            border-color: rgba(0, 0, 0, 0.08) !important;
        }
        .transfer-info-box .info-label {
            font-size: 0.78rem;
            color: #94a3b8;
            font-weight: 700;
        }
        .transfer-info-box .info-val {
            font-size: 1.05rem;
            font-weight: 900;
            color: #f8fafc;
            font-family: 'Tajawal', sans-serif;
        }
        :root.light-theme .transfer-info-box .info-val {
            color: #0f172a !important;
        }
        .transfer-matched-row td {
            background: rgba(234, 179, 8, 0.25) !important;
            border-top: 2.5px solid #eab308 !important;
            border-bottom: 2.5px solid #eab308 !important;
            animation: none; /* cpu-opt */
        }
        @keyframes transferPulse {
            0%, 100% { background: rgba(234, 179, 8, 0.2); box-shadow: inset 0 0 10px rgba(234, 179, 8, 0.3); }
            50% { background: rgba(234, 179, 8, 0.42); box-shadow: inset 0 0 20px rgba(234, 179, 8, 0.6); }
        }
        
        .btn-run { background: linear-gradient(135deg, #0284c7, #0369a1); color: #ffffff; border: none; padding: 8px 20px; border-radius: 8px; font-weight: 900; cursor: pointer; display: flex; align-items: center; justify-content:center; gap: 8px; transition: transform 0.3s, opacity 0.3s, background-color 0.3s, border-color 0.3s, color 0.3s; font-family: inherit; font-size: 0.95rem; height: 40px; box-shadow: 0 4px 15px rgba(126, 34, 206, 0.4); }
        .btn-run:hover { background: linear-gradient(135deg, #fb923c, #c2410c); transform: translateY(-2px); box-shadow: 0 8px 25px rgba(126, 34, 206, 0.6); }

        .btn-action-secondary { background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.2); color: #f8fafc; padding: 8px 16px; border-radius: 8px; font-weight: 800; cursor: pointer; display: flex; align-items: center; justify-content:center; gap: 6px; transition: transform 0.3s, opacity 0.3s, background-color 0.3s, border-color 0.3s, color 0.3s; font-family: inherit; font-size: 0.88rem; height: 40px; }
        .btn-action-secondary:hover { background: rgba(255,255,255,0.18); transform: translateY(-2px); }
        :root.light-theme .btn-action-secondary { background: #ffffff !important; border-color: rgba(0,0,0,0.15) !important; color: #0f172a !important; }
        
        .luxury-action-btn { 
    position: relative; 
    overflow: hidden; 
    background: linear-gradient(135deg, color-mix(in srgb, var(--btn-color, #fff) 12%, rgba(255,255,255,0.06)), rgba(0,0,0,0.25)); 
    background-image: radial-gradient(circle at 50% 50%, rgba(255,255,255,0.08) 1px, transparent 1px), linear-gradient(135deg, color-mix(in srgb, var(--btn-color, #fff) 14%, rgba(255,255,255,0.06)), rgba(0,0,0,0.25)); 
    background-size: 3px 3px, auto; 
    border: 1.5px solid color-mix(in srgb, var(--btn-color, #fff) 45%, rgba(255,255,255,0.25)); 
    /* gpu-opt */ 
    color: #f8fafc; 
    padding: 0 16px; 
    border-radius: 12px; 
    font-weight: 800; 
    cursor: pointer; 
    display: inline-flex; 
    align-items: center; 
    justify-content: center; 
    gap: 6px; 
    transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), border-color 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); 
    font-family: inherit; 
    font-size: 0.95rem; 
    height: 42px; 
    box-shadow: 0 3px 12px rgba(0,0,0,0.2), 0 0 10px color-mix(in srgb, var(--btn-color, #fff) 20%, transparent); 
    z-index: 1; 
    white-space: nowrap; 
    flex-shrink: 0; 
}
        @keyframes luxuryBreathe { 0% { box-shadow: 0 4px 15px rgba(0,0,0,0.2), 0 0 8px color-mix(in srgb, var(--btn-color, #fff) 15%, transparent); } 100% { box-shadow: 0 4px 15px rgba(0,0,0,0.2), 0 0 25px color-mix(in srgb, var(--btn-color, #fff) 50%, transparent); } }
        .luxury-action-btn::before { content: ''; position: absolute; inset: 0; border-radius: inherit; padding: 2px; background: linear-gradient(135deg, var(--btn-color, rgba(255,255,255,0.8)), transparent 40%, var(--btn-color, rgba(255,255,255,0.5))); -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0); -webkit-mask-composite: xor; mask-composite: exclude; opacity: 0.9; transition: opacity 0.4s; }
        .luxury-action-btn::after { content: ''; position: absolute; top: 0; left: -100%; width: 75%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.65), transparent); transform: skewX(-25deg); animation: none; /* cpu-opt */ z-index: -1; }
        .luxury-action-btn:hover { transform: translateY(-4px) scale(1.06); background-image: radial-gradient(circle at 50% 50%, rgba(255,255,255,0.15) 1px, transparent 1px), linear-gradient(135deg, color-mix(in srgb, var(--btn-color, #fff) 30%, transparent), color-mix(in srgb, var(--btn-color, #fff) 10%, rgba(0,0,0,0.3))); border-color: var(--btn-color, #fff); box-shadow: 0 15px 30px rgba(0,0,0,0.4), 0 0 30px var(--btn-color, rgba(255,255,255,0.5)), inset 0 0 20px color-mix(in srgb, var(--btn-color, #fff) 40%, transparent); color: #fff; text-shadow: 0 0 12px rgba(255,255,255,0.6); animation: none; }
        .luxury-action-btn:hover::before { opacity: 1; background: linear-gradient(135deg, #fff, var(--btn-color, #fff)); }
        
        .luxury-btn-primary { --btn-color: #0284c7; }
        
        @keyframes luxurySweep { 0% { left: -100%; } 15% { left: 200%; } 100% { left: 200%; } }
        
        :root.light-theme .luxury-action-btn { background-image: radial-gradient(circle at 50% 50%, rgba(0,0,0,0.03) 1px, transparent 1px), linear-gradient(135deg, #ffffff, color-mix(in srgb, var(--btn-color, #fff) 5%, #f8fafc)); color: #0f172a; border-color: color-mix(in srgb, var(--btn-color, #000) 20%, rgba(0,0,0,0.1)); box-shadow: 0 4px 10px rgba(0,0,0,0.05), 0 0 10px color-mix(in srgb, var(--btn-color, #fff) 20%, transparent); }
        :root.light-theme .luxury-action-btn::before { background: linear-gradient(135deg, var(--btn-color, rgba(0,0,0,0.3)), transparent); opacity: 0.5; }
        :root.light-theme .luxury-action-btn:hover { background-image: radial-gradient(circle at 50% 50%, rgba(0,0,0,0.05) 1px, transparent 1px), linear-gradient(135deg, #ffffff, color-mix(in srgb, var(--btn-color, #fff) 15%, #f8fafc)); border-color: var(--btn-color, rgba(0,0,0,0.2)); box-shadow: 0 12px 25px rgba(0,0,0,0.1), 0 0 20px color-mix(in srgb, var(--btn-color, #fff) 40%, transparent); color: #000; text-shadow: 0 0 2px rgba(255,255,255,0.8); }
        :root.light-theme .luxury-action-btn::after { background: linear-gradient(90deg, transparent, rgba(255,255,255,1), transparent); }
        
        /* Preset Buttons styles */
        .preset-slots-container {
            background: rgba(15, 23, 42, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            /* gpu-opt */
            box-shadow: inset 0 2px 10px rgba(0, 0, 0, 0.2);
            flex-wrap: wrap;
            gap: 10px;
        }
        :root.light-theme .preset-slots-container {
            background: #ffffff !important;
            border-color: rgba(0,0,0,0.1) !important;
        }
        .presets-slots-wrap { flex-grow: 1; display: flex; gap: 8px; align-items: center; }
        .preset-slot-btn {
            position: relative; display: inline-flex; align-items: center; justify-content: center; height: 38px; font-size: 0.85rem; padding: 0 14px; border-radius: 10px; font-weight: 700; font-family: inherit; cursor: pointer; flex: 1; min-width: 80px; transition: transform 0.3s, opacity 0.3s, background-color 0.3s, border-color 0.3s, color 0.3s; user-select: none; text-align: center; box-sizing: border-box; overflow:hidden;
        }
        .preset-slot-btn .hold-bar { position: absolute; bottom: 0; left: 0; height: 3px; width: 0%; border-bottom-left-radius: 9px; border-bottom-right-radius: 9px; }
        
        /* 2027 Unified 3D Sculpted Royal-Gray Luminous-Border Presets (Old Rainbow Layers Removed) */
        .preset-slot-btn, .preset-slot-btn[data-id], .preset-slot-btn.has-data,
        #presets-container .gl-preset-locked-btn, #presets-container .gl-pattern-custom-btn {
            background: linear-gradient(180deg, #334155 0%, #1e293b 58%, #0f172a 100%) !important;
            border: 1.8px solid rgba(148, 163, 184, 0.8) !important; border-top-color: rgba(226, 232, 240, 0.9) !important; border-bottom: 3.5px solid #020617 !important;
            color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; font-weight: 900 !important; text-shadow: none !important; border-radius: 9px !important;
            box-shadow: 0 4px 0 #020617, 0 6px 14px rgba(0, 0, 0, 0.45), 0 0 10px rgba(56, 189, 248, 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.25) !important;
            animation: none !important;
        }
        .preset-slot-btn:hover, .preset-slot-btn.active,
        #presets-container .gl-preset-locked-btn:hover, #presets-container .gl-pattern-custom-btn:hover {
            background: linear-gradient(180deg, #475569 0%, #27364f 60%, #172554 100%) !important;
            border: 2px solid #7dd3fc !important; border-bottom: 3.5px solid #0284c7 !important;
            color: #ffffff !important; -webkit-text-fill-color: #ffffff !important;
            box-shadow: 0 4px 0 #082f49, 0 0 16px rgba(125, 211, 252, 0.6) !important;
        }
        .preset-slot-btn .hold-bar { background: #38bdf8 !important; }
        :root.light-theme .preset-slot-btn, :root.light-theme .preset-slot-btn[data-id], :root.light-theme .preset-slot-btn.has-data,
        :root.light-theme #presets-container .gl-preset-locked-btn, :root.light-theme #presets-container .gl-pattern-custom-btn {
            background: linear-gradient(180deg, #f8fafc 0%, #e2e8f0 68%, #cbd5e1 100%) !important;
            border: 2px solid #0f172a !important; border-top-color: #334155 !important; border-bottom: 3.5px solid #020617 !important;
            color: #000000 !important; -webkit-text-fill-color: #000000 !important; font-weight: 900 !important; text-shadow: none !important;
            box-shadow: 0 3px 0 #1e293b, 0 5px 10px rgba(15, 23, 42, 0.16), inset 0 1px 0 #ffffff !important;
        }
        :root.light-theme .preset-slot-btn:hover,
        :root.light-theme #presets-container .gl-preset-locked-btn:hover, :root.light-theme #presets-container .gl-pattern-custom-btn:hover {
            background: linear-gradient(180deg, #ffffff 0%, #dbeafe 70%, #bfdbfe 100%) !important;
            border: 2px solid #0369a1 !important; border-bottom: 3.5px solid #0c4a6e !important;
            color: #000000 !important; -webkit-text-fill-color: #000000 !important;
        }
        :root.light-theme .preset-slot-btn.active {
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%) !important;
            border: 2px solid #0284c7 !important; border-bottom: 3.5px solid #020617 !important;
            color: #ffffff !important; -webkit-text-fill-color: #ffffff !important;
        }
        /* ── Auditor Cell Toggle-Check Mark (Black BG + Vivid Yellow Text, no size change) ── */
        html body .pos-grid tbody tr td.auditor-cell-checked,
        html.light-theme body .pos-grid tbody tr td.auditor-cell-checked,
        :root.light-theme body .pos-grid tbody tr td.auditor-cell-checked,
        html body .pos-grid tbody tr td.auditor-cell-checked *,
        html.light-theme body .pos-grid tbody tr td.auditor-cell-checked *,
        :root.light-theme body .pos-grid tbody tr td.auditor-cell-checked * {
            background: #000000 !important; background-color: #000000 !important;
            color: #facc15 !important; -webkit-text-fill-color: #facc15 !important;
            font-weight: 900 !important; text-shadow: none !important;
        }
        html body .pos-grid tbody tr td.auditor-cell-checked,
        :root.light-theme body .pos-grid tbody tr td.auditor-cell-checked {
            box-shadow: inset 0 0 0 1.5px #facc15 !important;
        }
        @keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.02); } }

        .pos-grid { width: 100%; border-collapse: collapse; font-family: 'Tajawal', sans-serif; }
        .pos-grid th, .pos-grid td { padding: 8px 10px; font-size: 0.85rem; text-align: right; border-bottom: 1px solid rgba(255,255,255,0.05); color:#f8fafc; white-space: nowrap; }
        .pos-grid thead th { background: rgba(15, 23, 42, 0.95); color: #fb923c; font-weight: 800; border-bottom: 2px solid #0284c7; position: sticky; top: 0; z-index: 10; }
        :root.light-theme .pos-grid th, :root.light-theme .pos-grid td { color: #0f172a !important; font-weight: 800 !important; border: 1.5px solid var(--lt-border, #5c2808) !important; }
        :root.light-theme .pos-grid thead th { background: linear-gradient(180deg, var(--lt-th-1, #f5ead4) 0%, var(--lt-th-2, #e6d4b5) 100%) !important; color: var(--lt-ink, #0f172a) !important; font-weight: 900 !important; border-bottom: 2.5px solid var(--lt-border, #5c2808) !important; }
        :root.light-theme .pos-grid tbody td[data-col-id="debit"], :root.light-theme .pos-grid tbody td[data-col-id="debitForeign"] { color: #047857 !important; -webkit-text-fill-color: #047857 !important; font-weight: 900 !important; }
        :root.light-theme .pos-grid tbody td[data-col-id="credit"], :root.light-theme .pos-grid tbody td[data-col-id="creditForeign"] { color: #be123c !important; -webkit-text-fill-color: #be123c !important; font-weight: 900 !important; }
        :root.light-theme .pos-grid tbody td[data-col-id="exchangeRate"] { color: #9a3412 !important; -webkit-text-fill-color: #9a3412 !important; font-weight: 900 !important; }
        :root.light-theme .pos-grid tbody td[data-col-id="transferNo"] { color: #0369a1 !important; -webkit-text-fill-color: #0369a1 !important; font-weight: 900 !important; }
        :root.light-theme .pos-grid tbody td[data-col-id="bankName"] { color: #6d28d9 !important; -webkit-text-fill-color: #6d28d9 !important; font-weight: 900 !important; }
        :root.light-theme .pos-grid tbody td[data-col-id="balance"], :root.light-theme .pos-grid tbody td[data-col-id="balanceForeign"] { color: #0f172a !important; -webkit-text-fill-color: #0f172a !important; font-weight: 900 !important; }
        :root.light-theme .pos-grid tbody td[data-col-id="balance"][style*="#34d399"], :root.light-theme .pos-grid tbody td[data-col-id="balanceForeign"][style*="#34d399"] { color: #047857 !important; -webkit-text-fill-color: #047857 !important; }
        :root.light-theme .pos-grid tbody td[data-col-id="balance"][style*="#f87171"], :root.light-theme .pos-grid tbody td[data-col-id="balanceForeign"][style*="#f87171"] { color: #be123c !important; -webkit-text-fill-color: #be123c !important; }
        :root.light-theme .pos-grid tbody td[data-col-id="typeLabel"] span { background: #ede9fe !important; color: #5b21b6 !important; -webkit-text-fill-color: #5b21b6 !important; border: 1.5px solid #6d28d9 !important; font-weight: 900 !important; }
        .pos-grid tbody tr:nth-child(even) td { background: rgba(255,255,255,0.06); }
        :root.light-theme .pos-grid tbody tr:nth-child(even) td { background: var(--lt-row-even, #f8f2e4) !important; }
        .pos-grid tbody tr:hover td { background: rgba(56, 189, 248,0.08) !important; }
        :root.light-theme .pos-grid tbody tr:hover td { background: var(--lt-th-1, #fef3c7) !important; }
        
        .pos-grid tbody tr { transform: none !important; opacity: 1; }
        
        .resizer {
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 7px;
            user-select: none;
            z-index: 30;
            background: transparent;
            transition: background 0.2s, box-shadow 0.2s;
        }
        .resizer:hover, .resizer.resizing {
            background: #38bdf8 !important;
            box-shadow: 0 0 10px #38bdf8;
        }
        
        .grid-scroll-wrap {
            background: rgba(15, 23, 42, 0.6);
            /* gpu-opt */
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            overflow-x: auto;
        }
        :root.light-theme .grid-scroll-wrap { background:#ffffff !important; border-color:rgba(0,0,0,0.1) !important; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }

        .summary-card-val {
            font-size: 1.4rem; font-weight: 900; color: #f8fafc; font-family: 'JetBrains Mono', monospace;
        }
        :root.light-theme .summary-card-val {
            color: #0f172a !important;
        }

        /* ── Magnified Number Audit Effect (Enlarge + Distinct Review Color Shift) ── */
        table#recent-table tbody td.num-magnified, table#preview-table tbody td.num-magnified,
        .pos-grid tbody td.num-magnified, .excel-table tbody td.num-magnified, .excel-table td.num-magnified, td.num-magnified {
            font-size: 1.45rem !important;
            font-weight: 900 !important;
            font-variant-numeric: tabular-nums !important;
            background: rgba(250, 204, 21, 0.22) !important;
            color: #fef08a !important;
            -webkit-text-fill-color: #fef08a !important;
            border-radius: 5px !important;
            box-shadow: inset 0 0 0 2px #facc15 !important;
            padding: 4px 7px !important;
            white-space: nowrap !important;
            display: table-cell !important;
            box-sizing: border-box !important;
            letter-spacing: 0 !important;
            transform: none !important;
            line-height: 1.18 !important;
            cursor: pointer !important;
            transition: font-size 0.14s ease, background-color 0.14s ease, color 0.14s ease !important;
        }
        :root.light-theme table#recent-table tbody td.num-magnified, :root.light-theme table#preview-table tbody td.num-magnified,
        :root.light-theme .pos-grid tbody td.num-magnified, :root.light-theme .excel-table tbody td.num-magnified, :root.light-theme .excel-table td.num-magnified, :root.light-theme td.num-magnified {
            background: #fef3c7 !important;
            color: #9a3412 !important;
            -webkit-text-fill-color: #9a3412 !important;
            box-shadow: inset 0 0 0 2.5px #d97706 !important;
        }

        /* ── Custom Context Menu Styling ── */
        .gl-ctx-menu {
            position: fixed;
            z-index: 1000000;
            background: rgba(15, 23, 42, 0.97);
            border: 1.5px solid rgba(56, 189, 248, 0.5);
            border-radius: 16px;
            padding: 10px 0;
            width: 290px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.85), 0 0 25px rgba(56, 189, 248, 0.35);
            /* gpu-opt */
            /* gpu-opt */
            display: none;
            direction: rtl;
            font-family: 'Tajawal', 'Cairo', sans-serif;
            user-select: none;
            animation: ctxFadeIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes ctxFadeIn {
            from { opacity: 0; transform: scale(0.95) translateY(-5px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .gl-ctx-item {
            padding: 11px 20px;
            color: #f8fafc;
            font-size: 0.95rem;
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            transition: transform 0.2s ease, opacity 0.2s ease, background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
        }
        .gl-ctx-item:hover {
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.25), rgba(56, 189, 248, 0.25));
            color: #38bdf8;
            padding-right: 25px;
        }
        .gl-ctx-item#gl-ctx-drilldown {
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.15), rgba(99, 102, 241, 0.15));
            border-top: 1px solid rgba(56, 189, 248, 0.2);
            border-bottom: 1px solid rgba(56, 189, 248, 0.2);
            color: #38bdf8;
            margin-bottom: 4px;
        }
        .gl-ctx-item#gl-ctx-drilldown:hover {
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.35), rgba(99, 102, 241, 0.35));
            color: #ffffff;
        }
        .gl-ctx-item.disabled {
            opacity: 0.45;
            cursor: not-allowed;
            pointer-events: none;
            background: transparent !important;
        }
        .gl-ctx-divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.12);
            margin: 6px 0;
        }
        .gl-ctx-submenu {
            position: relative;
        }
        .gl-ctx-submenu-content {
            position: absolute;
            right: 100%;
            top: -4px;
            background: rgba(15, 23, 42, 0.96);
            border: 1px solid rgba(56, 189, 248, 0.4);
            border-radius: 14px;
            padding: 8px 0;
            width: 220px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.7);
            display: none;
            /* gpu-opt */
        }
        .gl-ctx-submenu:hover .gl-ctx-submenu-content {
            display: block;
        }

        /* ── Draggable Luxury Master Column Customizer ── */
        .gl-modal-overlay {
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(15, 23, 42, 0.25); /* gpu-opt */
            z-index: 100000; display: none;
            direction: rtl; font-family: 'Tajawal', sans-serif;
            pointer-events: auto;
        }
        .gl-modal-content {
            position: fixed;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            background: linear-gradient(145deg, rgba(30, 41, 59, 0.96), rgba(15, 23, 42, 0.98));
            border: 1px solid rgba(56, 189, 248, 0.5);
            border-radius: 20px; padding: 14px 18px; width: 94%; max-width: 620px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.8), 0 0 30px rgba(56, 189, 248, 0.3);
            color: #f8fafc;
            /* gpu-opt */
            z-index: 100001;
            user-select: none;
            max-height: 90vh;
            overflow-y: auto;
            transition: width 0.3s, height 0.3s, max-width 0.3s;
        }

        .gl-col-chip {
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 4px 10px; border-radius: 8px; font-size: 0.78rem; font-weight: 700;
            color: #cbd5e1; cursor: pointer; transition: transform 0.2s, opacity 0.2s, background-color 0.2s, border-color 0.2s, color 0.2s;
        }
        .gl-col-chip:hover {
            background: rgba(56, 189, 248, 0.2); border-color: rgba(56, 189, 248, 0.5); color: #fff;
        }
        .gl-col-chip.active {
            background: rgba(56, 189, 248, 0.25); border-color: #38bdf8; color: #38bdf8;
            box-shadow: 0 0 10px rgba(56, 189, 248, 0.3);
        }
        .gl-col-chip input[type="checkbox"] {
            cursor: pointer; width: 14px; height: 14px; accent-color: #38bdf8; margin: 0;
        }

        /* Minimize & Maximize States */
        .gl-modal-content.minimized {
            height: 52px !important;
            overflow: hidden !important;
            padding-bottom: 0 !important;
            max-width: 440px !important;
            box-shadow: 0 10px 30px rgba(0,0,0,0.6) !important;
        }
        .gl-modal-content.minimized .gl-preview-box,
        .gl-modal-content.minimized .gl-form-row,
        .gl-modal-content.minimized .gl-btn-group,
        .gl-modal-content.minimized #gl-quick-actions-bar {
            display: none !important;
        }

        .gl-modal-content.maximized {
            width: 95vw !important;
            max-width: 95vw !important;
            height: 92vh !important;
            top: 50% !important; left: 50% !important;
            transform: translate(-50%, -50%) !important;
            overflow-y: auto !important;
        }

        .gl-modal-ctrl-btn {
            background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.2);
            color: #cbd5e1; border-radius: 8px; width: 28px; height: 28px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.8rem; cursor: pointer; transition: transform 0.2s, opacity 0.2s, background-color 0.2s, border-color 0.2s, color 0.2s;
        }
        .gl-modal-ctrl-btn:hover {
            background: rgba(56, 189, 248, 0.25); color: #38bdf8; border-color: #38bdf8; transform: scale(1.08);
        }

        .gl-modal-header {
            display: flex; justify-content: space-between; align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.12); padding-bottom: 8px; margin-bottom: 10px;
            cursor: grab;
            background: rgba(255,255,255,0.03);
            padding: 6px 10px;
            border-radius: 12px;
        }
        .gl-modal-header:active { cursor: grabbing; }
        .gl-modal-title { font-size: 1.05rem; font-weight: 900; color: #fb923c; display: flex; align-items: center; gap: 6px; }
        
        .gl-modal-close-btn {
            background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.5);
            color: #f87171; border-radius: 50%; width: 30px; height: 30px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.05rem; cursor: pointer; transition: transform 0.25s, opacity 0.25s, background-color 0.25s, border-color 0.25s, color 0.25s; font-weight: bold;
        }
        .gl-modal-close-btn:hover {
            background: #ef4444; color: #fff; transform: scale(1.1) rotate(90deg);
        }

        .gl-preview-box {
            background: rgba(0,0,0,0.4); border: 1px dashed rgba(56, 189, 248,0.4);
            border-radius: 12px; padding: 6px 10px; margin-bottom: 10px; text-align: center;
        }
        .gl-preview-table {
            width: 100%; border-collapse: collapse; margin-top: 4px;
        }
        .gl-preview-table th, .gl-preview-table td {
            padding: 6px 10px; border: 1px solid rgba(255,255,255,0.15); text-align: center; font-size: 0.85rem;
        }

        .gl-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px; }
        .gl-form-group { display: flex; flex-direction: column; gap: 4px; }
        .gl-form-group label { font-size: 0.78rem; font-weight: 800; color: #94a3b8; }
        .gl-input {
            background: rgba(0,0,0,0.35); border: 1px solid rgba(255,255,255,0.15);
            color: #fff; padding: 6px 10px; border-radius: 8px; font-family: inherit; font-size: 0.84rem; font-weight: 700;
        }
        .gl-input:focus { border-color: #fb923c; outline: none; box-shadow: 0 0 0 3px rgba(56, 189, 248,0.2); }
        .gl-input-color { height: 32px; padding: 2px; cursor: pointer; width: 100%; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(0,0,0,0.35); }
        .gl-btn-group { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-top: 10px; border-top: 1px solid rgba(255,255,255,0.12); padding-top: 10px; }
    </style>

        <style id="gl-purchase-constitution-2027">
        /* ══ دستور المشتريات 2027 المهذب المختصر على شاشة دفتر الأستاذ العام ══ */
        :root:not(.light-theme), :root:not(.light-theme)[data-light-tone="dark_midnight"] {
            --dk-canvas: #010308;
            --dk-card-1: #152342;
            --dk-card-2: #0f1a33;
            --dk-sub-1: #0b1120;
            --dk-th: #0d182c;
            --dk-border: rgba(56, 189, 248, 0.42);
        }
        html:not(.light-theme), html:not(.light-theme) body, html:not(.light-theme) .sgl-master-container {
            background: var(--dk-canvas, #010308) !important;
            color: #ffffff !important;
        }
        html:not(.light-theme) .report-header,
        html:not(.light-theme) .grid-scroll-wrap,
        html:not(.light-theme) #gl-v2-credit-drawer,
        html:not(.light-theme) .transfer-inquiry-card,
        html:not(.light-theme) .gl-modal-content,
        html:not(.light-theme) .filter-row[style*="backdrop-filter"] {
            background: linear-gradient(145deg, var(--dk-card-1, #152342) 0%, var(--dk-card-2, #0f1a33) 100%) !important;
            border: 1.5px solid var(--dk-border, rgba(56, 189, 248, 0.42)) !important;
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.65), inset 0 1px 0 rgba(255, 255, 255, 0.12) !important;
            border-radius: 13px !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
        }

        /* عناوين مختصرة بلون فضي/أبيض هادئ — وداخل الحقل أبيض صريح على كحلي داكن بدون أي أصفر مزدوج */
        html:not(.light-theme) .filter-group label {
            color: #cbd5e1 !important;
            font-weight: 800 !important;
            font-size: 0.8rem !important;
            margin-bottom: 1px;
        }
        html:not(.light-theme) .filter-input,
        html:not(.light-theme) #account-search-input,
        html:not(.light-theme) .gl-input {
            background: #0b1120 !important;
            border: 1.5px solid rgba(148, 163, 184, 0.35) !important;
            color: #ffffff !important;
            -webkit-text-fill-color: #ffffff !important;
            font-weight: 800 !important;
            font-size: 0.9rem !important;
            border-radius: 8px !important;
            height: 38px !important;
            padding: 4px 10px !important;
        }
        html:not(.light-theme) #account-search-input {
            padding-left: 72px !important;
        }
        html:not(.light-theme) .filter-input::placeholder,
        html:not(.light-theme) #account-search-input::placeholder {
            color: rgba(148, 163, 184, 0.6) !important;
            -webkit-text-fill-color: rgba(148, 163, 184, 0.6) !important;
            font-size: 0.82rem !important;
            font-weight: 600 !important;
        }
        html:not(.light-theme) .filter-input:focus,
        html:not(.light-theme) #account-search-input:focus {
            background: #060b16 !important;
            border-color: #38bdf8 !important;
            box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.22) !important;
            outline: none !important;
        }
        html:not(.light-theme) .selected-account-chip {
            background: #0b1120 !important;
            border: 1.5px solid #38bdf8 !important;
            height: 38px !important;
        }
        html:not(.light-theme) .selected-account-chip #chip-name {
            color: #ffffff !important;
            text-shadow: none !important;
            font-size: 0.96rem !important;
        }
        html:not(.light-theme) .autocomplete-list li .acc-name-text {
            color: #f8fafc !important;
            font-size: 0.98rem !important;
            text-shadow: none !important;
        }

        .gl-all-btn {
            height: 38px;
            padding: 0 12px;
            border-radius: 8px;
            background: #0b1120;
            border: 1.5px solid rgba(148, 163, 184, 0.38);
            color: #e2e8f0;
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 900;
            cursor: pointer;
            transition: transform 0.15s ease, opacity 0.15s ease, background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
            white-space: nowrap;
        }
        .gl-all-btn:hover { border-color: #38bdf8; color: #ffffff; }
        .gl-all-btn.is-active {
            background: linear-gradient(135deg, #059669, #047857) !important;
            border-color: #34d399 !important;
            color: #ffffff !important;
        }

        html:not(.light-theme) .gl-voice-mic-btn,
        html:not(.light-theme) .search-transfer-btn {
            width: 28px !important;
            height: 28px !important;
            background: #1e293b !important;
            border: 1px solid rgba(148, 163, 184, 0.35) !important;
            box-shadow: none !important;
        }
        html:not(.light-theme) .gl-voice-mic-btn { left: 40px !important; }
        html:not(.light-theme) .search-transfer-btn { left: 6px !important; }

        .gl-pur-capsule {
            border-radius: 12px;
            padding: 8px 14px;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(0,0,0,0.4), inset 0 1px 0 rgba(255,255,255,0.22);
        }
        .gl-cap-emerald { background: linear-gradient(145deg, #059669 0%, #065f46 100%) !important; border: 1.5px solid #34d399 !important; }
        .gl-cap-crimson { background: linear-gradient(145deg, #e11d48 0%, #9f1239 100%) !important; border: 1.5px solid #fda4af !important; }
        .gl-cap-sky     { background: linear-gradient(145deg, #0284c7 0%, #1e3a8a 100%) !important; border: 1.5px solid #7dd3fc !important; }
        .gl-pur-capsule .gl-cap-lbl { color: rgba(255,255,255,0.92) !important; font-size: 0.82rem !important; font-weight: 800 !important; margin-bottom: 2px; }
        .gl-pur-capsule .summary-card-val { color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; font-size: 1.4rem !important; font-weight: 900 !important; }
        .gl-pur-capsule .gl-cap-sub { color: rgba(255,255,255,0.88) !important; font-size: 0.82rem !important; font-weight: 700 !important; margin-top: 2px; font-family: 'JetBrains Mono', monospace; }

        html:not(.light-theme) .grid-scroll-wrap > h4 {
            background: #0d182c !important;
            color: #e2e8f0 !important;
            font-weight: 800 !important;
            border-bottom: 1.5px solid rgba(56, 189, 248, 0.28) !important;
            border-radius: 13px 13px 0 0;
            padding: 10px 14px !important;
        }
        html:not(.light-theme) .pos-grid thead th {
            background: #0d182c !important;
            color: #f8fafc !important;
            font-weight: 900 !important;
            font-size: 0.88rem !important;
            border-bottom: 2px solid #38bdf8 !important;
            border-left: 1px solid rgba(56, 189, 248, 0.16) !important;
            padding: 9px 10px !important;
        }
        html:not(.light-theme) .pos-grid tbody tr td {
            background: #0b1326 !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            font-size: 0.88rem !important;
            border-bottom: 1px solid rgba(56, 189, 248, 0.15) !important;
            border-left: 1px solid rgba(56, 189, 248, 0.1) !important;
            padding: 8px 10px !important;
        }
        html:not(.light-theme) .pos-grid tbody tr:nth-child(even) td { background: #101c36 !important; }
        html:not(.light-theme) .pos-grid tbody tr:hover td { background: #1b3159 !important; }
        .luxury-action-btn, .luxury-action-btn::after, .preset-slot-btn.has-data, .btn-transfer-live { animation: none !important; }
        .sgl-master-container *, .report-header, .preset-slots-container, .gl-modal, .gl-modal-content, .gl-ctx-menu, .filter-row { backdrop-filter: none !important; -webkit-backdrop-filter: none !important; }

        html.light-theme, html.light-theme body, html.light-theme .sgl-master-container {
            background: linear-gradient(180deg, var(--lt-canvas-1, #dfd0b4) 0%, var(--lt-canvas-2, #d2be9a) 100%) !important;
            color: var(--lt-ink, #120500) !important;
        }
        html.light-theme .report-header, html.light-theme .grid-scroll-wrap, html.light-theme .gl-modal-content {
            background: linear-gradient(145deg, var(--lt-card-1, #fffdf8) 0%, var(--lt-card-2, #f7efe0) 100%) !important;
            border: 2.5px solid var(--lt-border, #5c2808) !important;
            color: var(--lt-ink, #120500) !important;
        }
        html.light-theme .filter-group label { color: var(--lt-ink, #120500) !important; font-weight: 900 !important; }
        html.light-theme .filter-input, html.light-theme #account-search-input, html.light-theme .gl-all-btn {
            background: #ffffff !important; color: #000000 !important; border: 2px solid var(--lt-border, #5c2808) !important; font-weight: 900 !important;
        }
        html.light-theme .pos-grid thead th { background: var(--lt-sub-2, #efe2c8) !important; color: #120500 !important; font-weight: 900 !important; border-bottom: 2.5px solid var(--lt-border, #5c2808) !important; }
        html.light-theme .pos-grid tbody tr td { color: #000000 !important; font-weight: 800 !important; }
    
        /* زر (الكل) الأنيق وزر العملة (جنيه ⇄ دولار) */
        .gl-elegant-pill-btn {
            height: 38px;
            padding: 0 15px;
            border-radius: 8px;
            background: linear-gradient(145deg, #1e3a8a, #0f172a);
            border: 1.5px solid rgba(56, 189, 248, 0.55);
            color: #ffffff;
            font-family: inherit;
            font-size: 0.86rem;
            font-weight: 900;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            white-space: nowrap;
            transition: transform 0.15s ease, opacity 0.15s ease, background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.35);
        }
        .gl-elegant-pill-btn:hover { border-color: #38bdf8; transform: translateY(-1px); }
        .gl-elegant-pill-btn.is-active {
            background: linear-gradient(135deg, #059669, #047857) !important;
            border-color: #6ee7b7 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
        }

        .gl-currency-toggle-btn {
            width: 100%;
            height: 38px;
            padding: 0 10px;
            border-radius: 8px;
            background: linear-gradient(145deg, #ea580c, #9a3412) !important;
            border: 1.5px solid #fdba74 !important;
            color: #ffffff !important;
            font-family: inherit;
            font-size: 0.88rem;
            font-weight: 900;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            white-space: nowrap;
            box-shadow: 0 3px 10px rgba(234, 88, 12, 0.35);
            transition: transform 0.15s ease;
        }
        .gl-currency-toggle-btn:hover { transform: translateY(-1px); border-color: #fde047 !important; }
        .gl-currency-toggle-btn.is-usd {
            background: linear-gradient(145deg, #059669, #065f46) !important;
            border-color: #6ee7b7 !important;
        }

        /* شريط النماذج الافتراضية 1..6 أفقياً بالكامل من اليمين إلى الشمال */
        .gl-presets-horizontal-ribbon {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            direction: rtl !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 10px !important;
            padding: 8px 12px !important;
            margin-bottom: 12px !important;
            border-radius: 13px !important;
            background: linear-gradient(145deg, var(--dk-card-1, #152342) 0%, var(--dk-card-2, #0f1a33) 100%) !important;
            border: 1.5px solid var(--dk-border, rgba(56, 189, 248, 0.42)) !important;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.55) !important;
            overflow-x: auto !important;
        }
        html.light-theme .gl-presets-horizontal-ribbon {
            background: linear-gradient(145deg, var(--lt-card-1, #fffdf8) 0%, var(--lt-card-2, #f7efe0) 100%) !important;
            border: 2.5px solid var(--lt-border, #5c2808) !important;
        }
        #presets-container.gl-presets-row-rtl {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            direction: rtl !important;
            align-items: center !important;
            justify-content: flex-start !important;
            gap: 7px !important;
            flex: 1 1 auto !important;
            margin: 0 !important;
            padding: 0 !important;
            background: transparent !important;
            border: none !important;
        }
        #presets-container.gl-presets-row-rtl > button {
            flex: 1 1 0 !important;
            min-width: 96px !important;
            max-width: 155px !important;
            height: 36px !important;
            padding: 0 10px !important;
            font-size: 0.85rem !important;
            font-weight: 800 !important;
            border-radius: 9px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            white-space: nowrap !important;
        }
        .gl-ribbon-actions-left {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            align-items: center !important;
            gap: 7px !important;
            flex-shrink: 0 !important;
            border-right: 1px solid rgba(148, 163, 184, 0.25);
            padding-right: 10px;
        }
        .gl-compact-act-btn {
            height: 36px !important;
            padding: 0 13px !important;
            font-size: 0.85rem !important;
            font-weight: 800 !important;
            border-radius: 9px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 6px !important;
        }
        .gl-wa-harmonized-btn {
            --btn-color: #10b981 !important;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.28), rgba(5, 150, 105, 0.42)) !important;
            border: 1.5px solid rgba(52, 211, 153, 0.7) !important;
            color: #ffffff !important;
            box-shadow: 0 3px 10px rgba(16, 185, 129, 0.28) !important;
        }
        .gl-wa-harmonized-btn:hover {
            background: linear-gradient(135deg, #10b981, #059669) !important;
            border-color: #a7f3d0 !important;
            transform: translateY(-1px) !important;
        }
        html.light-theme .gl-wa-harmonized-btn {
            background: linear-gradient(135deg, #10b981, #059669) !important;
            color: #ffffff !important;
            border-color: #047857 !important;
        }

    </style>
    <style id="gl-micro-motion-portrait-2027">
        /* 1. القائمة المنسدلة لأسماء الحسابات: معتمة 100% وفوق جميع العناصر والشاشة بدون أي شفافية */
        .report-header {
            position: relative !important;
            z-index: 99990 !important;
            overflow: visible !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
            filter: none !important;
            contain: none !important;
            isolation: auto !important;
            border-width: 3px !important;
            transition: border-color 0.22s ease, box-shadow 0.22s ease, transform 0.22s cubic-bezier(0.22, 1, 0.36, 1) !important;
        }
        .report-header:hover {
            border-color: #38bdf8 !important;
            box-shadow: 0 14px 36px rgba(0, 0, 0, 0.45), 0 0 24px rgba(56, 189, 248, 0.35), inset 0 0 18px rgba(56, 189, 248, 0.08) !important;
        }
        html.light-theme .report-header {
            border: 3.2px solid #1e293b !important;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14), inset 0 1px 0 #ffffff !important;
        }
        html.light-theme .report-header:hover {
            border-color: #0284c7 !important;
            box-shadow: 0 14px 34px rgba(2, 132, 199, 0.24), 0 0 0 3px rgba(56, 189, 248, 0.28) !important;
        }
        .gl-top-row-1 {
            position: relative !important;
            z-index: 99995 !important;
            overflow: visible !important;
        }
        .gl-top-row-1 > .filter-group:first-child,
        .gl-top-row-1 > .filter-group:first-child:hover,
        #account-search-wrap {
            position: relative !important;
            z-index: 99999 !important;
            overflow: visible !important;
            transform: none !important;
        }
        .gl-top-row-2,
        .gl-presets-horizontal-ribbon,
        .gl-pur-fin-strip,
        .grid-scroll-wrap {
            position: relative !important;
            z-index: 1 !important;
        }
        #autocomplete-list,
        ul.autocomplete-list {
            position: absolute !important;
            top: calc(100% + 6px) !important;
            right: 0 !important;
            left: 0 !important;
            width: 100% !important;
            min-width: 360px !important;
            background: #040914 !important;
            background-color: #040914 !important;
            opacity: 1 !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
            border: 3.2px solid #38bdf8 !important;
            border-radius: 14px !important;
            padding: 8px !important;
            max-height: 340px !important;
            overflow-y: auto !important;
            z-index: 2147483640 !important;
            transform: none !important;
            transition: none !important;
            box-shadow: 0 30px 80px #000000, 0 0 0 4px #010308, 0 0 28px rgba(56, 189, 248, 0.55) !important;
        }
        #autocomplete-list li,
        ul.autocomplete-list li {
            background: #0b162e !important;
            background-color: #0b162e !important;
            opacity: 1 !important;
            border: 1.8px solid rgba(56, 189, 248, 0.35) !important;
            border-radius: 9px !important;
            padding: 10px 14px !important;
            margin-bottom: 5px !important;
            color: #ffffff !important;
            transform: none !important;
            transition: background-color 0.12s ease, border-color 0.12s ease !important;
        }
        #autocomplete-list li:hover,
        #autocomplete-list li.active {
            background: #1e3a8a !important;
            background-color: #1e3a8a !important;
            border-color: #fb923c !important;
            box-shadow: 0 0 14px rgba(251, 146, 60, 0.45) !important;
        }
        html.light-theme #autocomplete-list,
        :root.light-theme #autocomplete-list {
            background: #ffffff !important;
            background-color: #ffffff !important;
            border: 3.5px solid #0f172a !important;
            box-shadow: 0 26px 65px rgba(0, 0, 0, 0.35), 0 0 0 3px #ffffff !important;
        }
        html.light-theme #autocomplete-list li,
        :root.light-theme #autocomplete-list li {
            background: #ffffff !important;
            border: 2px solid #94a3b8 !important;
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
            font-weight: 900 !important;
            transform: none !important;
            transition: none !important;
        }
        html.light-theme #autocomplete-list li .acc-name-text,
        :root.light-theme #autocomplete-list li .acc-name-text {
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
            text-shadow: none !important;
            font-weight: 900 !important;
        }
        html.light-theme #autocomplete-list li:hover,
        :root.light-theme #autocomplete-list li:hover,
        html.light-theme #autocomplete-list li.active,
        :root.light-theme #autocomplete-list li.active {
            background: linear-gradient(180deg, #fef9c3 0%, #fde047 100%) !important;
            border: 2.5px solid #0284c7 !important;
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
            box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.25) !important;
        }
        html.light-theme #autocomplete-list li:hover .acc-name-text,
        :root.light-theme #autocomplete-list li:hover .acc-name-text {
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
        }

        /* 2. أزرار المايك والبحث والإلغاء: واضحة وبارزة بألوان جوهرية في الوضعين النهاري والليلي */
        #gl-voice-mic-btn.gl-voice-mic-btn {
            position: absolute !important;
            left: 44px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            width: 32px !important;
            height: 32px !important;
            border-radius: 9px !important;
            background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
            border: 2px solid #6ee7b7 !important;
            color: #ffffff !important;
            font-size: 1rem !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            box-shadow: 0 3px 10px rgba(5, 150, 105, 0.45) !important;
            z-index: 14 !important;
            transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease !important;
        }
        #gl-voice-mic-btn.gl-voice-mic-btn:hover,
        #gl-voice-mic-btn.gl-voice-mic-btn:focus,
        #gl-voice-mic-btn.gl-voice-mic-btn:active {
            transform: translateY(-50%) !important;
            scale: 1 !important;
            translate: none !important;
            background: linear-gradient(135deg, #facc15 0%, #eab308 100%) !important;
            color: #1e293b !important;
            border-color: #fef08a !important;
            box-shadow: 0 0 12px rgba(250, 204, 21, 0.85) !important;
        }
        #search-transfer-btn.search-transfer-btn {
            position: absolute !important;
            left: 7px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            width: 32px !important;
            height: 32px !important;
            border-radius: 9px !important;
            background: linear-gradient(135deg, #0284c7 0%, #1d4ed8 100%) !important;
            border: 2px solid #7dd3fc !important;
            color: #ffffff !important;
            font-size: 0.96rem !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            box-shadow: 0 3px 10px rgba(2, 132, 199, 0.45) !important;
            z-index: 14 !important;
            transition: transform 0.16s ease, box-shadow 0.16s ease !important;
        }
        #search-transfer-btn.search-transfer-btn:hover {
            transform: translateY(-50%) scale(1.08) !important;
            background: linear-gradient(135deg, #ea580c 0%, #c2410c 100%) !important;
            border-color: #fde047 !important;
            box-shadow: 0 0 16px rgba(249, 115, 22, 0.85) !important;
        }
        #search-clear-btn.search-clear-btn {
            position: absolute !important;
            left: 81px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            width: 28px !important;
            height: 28px !important;
            border-radius: 8px !important;
            background: linear-gradient(135deg, #e11d48 0%, #be123c 100%) !important;
            border: 2px solid #fda4af !important;
            color: #ffffff !important;
            font-size: 0.92rem !important;
            font-weight: 900 !important;
            line-height: 1 !important;
            padding: 0 !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 3px 10px rgba(225, 29, 72, 0.45) !important;
            z-index: 15 !important;
        }
        #account-search-input {
            padding-left: 114px !important;
        }
        #chip-remove-btn.chip-remove {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 4px !important;
            height: 30px !important;
            padding: 0 12px !important;
            border-radius: 8px !important;
            background: linear-gradient(135deg, #e11d48 0%, #be123c 100%) !important;
            border: 2px solid #fda4af !important;
            color: #ffffff !important;
            font-family: 'Cairo', 'Tajawal', sans-serif !important;
            font-size: 0.84rem !important;
            font-weight: 900 !important;
            cursor: pointer !important;
            flex-shrink: 0 !important;
            box-shadow: 0 3px 10px rgba(225, 29, 72, 0.45) !important;
        }
        #chip-remove-btn.chip-remove::after {
            content: ' إلغاء';
            font-size: 0.82rem;
        }

        /* 3. تثبيت حجم زر العملة جنيه/دولار بالكامل بحيث يتغير لونه فقط دون تغير حجمه */
        #gl-fin-strip-currency-btn.gl-currency-toggle-btn {
            width: 132px !important;
            min-width: 132px !important;
            max-width: 132px !important;
            height: 50px !important;
            min-height: 50px !important;
            max-height: 50px !important;
            padding: 0 10px !important;
            font-size: 0.96rem !important;
            border-width: 2.8px !important;
            box-sizing: border-box !important;
            transform: none !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            transition: background 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease, color 0.18s ease !important;
        }
        #gl-fin-strip-currency-btn.gl-currency-toggle-btn:hover,
        #gl-fin-strip-currency-btn.gl-currency-toggle-btn:active,
        #gl-fin-strip-currency-btn.gl-currency-toggle-btn:focus {
            transform: none !important;
        }

        /* 4. الحقول والمربعات: زيادة الارتفاع (50px) لتناسب الشاشات العريضة + حواف سميكة وتباين فائق */
        .report-header {
            padding: 16px 20px !important;
        }
        .report-header .filter-group {
            position: relative;
            transition: transform 0.18s ease;
        }
        .report-header .filter-group:hover {
            transform: translateY(-2px);
        }
        .report-header .filter-group > label {
            font-size: 0.96rem !important;
            font-weight: 900 !important;
            margin-bottom: 2px !important;
            transition: color 0.16s ease, text-shadow 0.16s ease;
        }
        html:not(.light-theme) .report-header .filter-group:hover > label,
        html:not(.light-theme) .report-header .filter-group:focus-within > label {
            color: #fde047 !important;
            text-shadow: 0 0 12px rgba(250, 204, 21, 0.65) !important;
        }
        html.light-theme .report-header .filter-group > label {
            color: #090d16 !important;
            font-weight: 900 !important;
        }
        html.light-theme .report-header .filter-group:hover > label,
        html.light-theme .report-header .filter-group:focus-within > label {
            color: #9a3412 !important;
        }

        .report-header .filter-input,
        #account-search-input,
        .selected-account-chip,
        .gl-elegant-pill-btn {
            border: 2.8px solid #38bdf8 !important;
            height: 50px !important;
            min-height: 50px !important;
            border-radius: 11px !important;
            font-size: 1.05rem !important;
            font-weight: 900 !important;
            transition: border-color 0.16s ease, border-width 0.12s ease, box-shadow 0.16s ease, background 0.16s ease, color 0.14s ease !important;
        }
        #account-search-input {
            font-size: 1.32rem !important;
        }
        html.light-theme .report-header .filter-input,
        html.light-theme #account-search-input {
            background: #ffffff !important;
            background-color: #ffffff !important;
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
            border: 3.4px solid #0f172a !important;
            box-shadow: inset 0 2px 4px rgba(15, 23, 42, 0.06), 0 2px 6px rgba(15, 23, 42, 0.08) !important;
            color-scheme: light !important;
        }
        html.light-theme #account-search-input::placeholder,
        html.light-theme .report-header .filter-input::placeholder {
            color: #1e293b !important;
            -webkit-text-fill-color: #1e293b !important;
            font-weight: 800 !important;
        }

        /* الوضع الليلي عند الإشارة أو التركيز */
        html:not(.light-theme) .report-header .filter-group:hover .filter-input,
        html:not(.light-theme) .report-header .filter-input:hover,
        html:not(.light-theme) #account-search-input:hover {
            border-width: 3.5px !important;
            border-color: #38bdf8 !important;
            background: linear-gradient(180deg, #0d1b38 0%, #060d1d 100%) !important;
            color: #ffffff !important;
            -webkit-text-fill-color: #ffffff !important;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.38), 0 0 22px rgba(14, 165, 233, 0.6) !important;
        }
        html:not(.light-theme) .report-header .filter-input:focus,
        html:not(.light-theme) #account-search-input:focus,
        html:not(.light-theme) .report-header .search-wrap:focus-within #account-search-input {
            border-width: 3.8px !important;
            border-color: #fb923c !important;
            background: linear-gradient(180deg, #091328 0%, #030712 100%) !important;
            color: #ffffff !important;
            -webkit-text-fill-color: #ffffff !important;
            box-shadow: 0 0 0 4px rgba(251, 146, 60, 0.48), 0 0 28px rgba(251, 146, 60, 0.7) !important;
        }

        /* الوضع النهاري عند الإشارة أو التركيز: خلفية بيضاء ناصعة دائماً وكتابة سوداء داكنة مع إضاءة الحواف السميكة فقط */
        html.light-theme .report-header .filter-group:hover .filter-input,
        html.light-theme .report-header .filter-input:hover,
        html.light-theme #account-search-input:hover {
            border-width: 3.8px !important;
            border-color: #0284c7 !important;
            background: #ffffff !important;
            background-color: #ffffff !important;
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
            color-scheme: light !important;
            box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.35), 0 0 20px rgba(2, 132, 199, 0.45) !important;
        }
        html.light-theme .report-header .filter-input:focus,
        html.light-theme #account-search-input:focus,
        html.light-theme .report-header .search-wrap:focus-within #account-search-input {
            border-width: 4px !important;
            border-color: #ea580c !important;
            background: #ffffff !important;
            background-color: #ffffff !important;
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
            color-scheme: light !important;
            box-shadow: 0 0 0 4px rgba(234, 88, 12, 0.38), 0 0 24px rgba(234, 88, 12, 0.5) !important;
        }
        html.light-theme .report-header select.filter-input option {
            background: #ffffff !important;
            color: #000000 !important;
            font-weight: 900 !important;
        }
        html:not(.light-theme) .report-header select.filter-input option {
            background: #0b1528 !important;
            color: #ffffff !important;
            font-weight: 800 !important;
        }
        /* تباين جدول كشف الحساب ونوع السند والقوائم في الوضع النهاري */
        html.light-theme #recent-table tbody td[data-col-id="typeLabel"] span,
        html.light-theme #statement-table tbody td[data-col-id="typeLabel"] span {
            background: #ede9fe !important;
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
            border: 1.8px solid #6d28d9 !important;
            font-weight: 900 !important;
        }
        html.light-theme .gl-ctx-menu,
        html.light-theme .gl-ctx-submenu-content {
            background: #ffffff !important;
            border: 2.5px solid #0f172a !important;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.25) !important;
        }
        html.light-theme .gl-ctx-item {
            color: #000000 !important;
            -webkit-text-fill-color: #000000 !important;
            font-weight: 900 !important;
        }
        html.light-theme .gl-ctx-item:hover {
            background: #fef08a !important;
            color: #000000 !important;
        }

        /* 5. أزرار افتراضي 1..6 وأزرار الطباعة والمشاركة والواتساب: ألوان جوهرية فخمة وحواف سميكة متوهجة وتكبير عند الاقتراب */
        .gl-presets-horizontal-ribbon {
            border-width: 2.8px !important;
            transition: border-color 0.2s ease, box-shadow 0.2s ease !important;
        }
        .gl-presets-horizontal-ribbon:hover {
            border-color: #38bdf8 !important;
            box-shadow: 0 10px 28px rgba(14, 165, 233, 0.28), 0 0 0 2px rgba(56, 189, 248, 0.25) !important;
        }
        html.light-theme .gl-presets-horizontal-ribbon {
            border: 3px solid #0f172a !important;
            background: linear-gradient(145deg, #ffffff 0%, #f1f5f9 100%) !important;
        }
        #presets-container.gl-presets-row-rtl { display: grid !important; grid-template-columns: repeat(8, minmax(0, 1fr)) !important; gap: 8px !important; width: 100% !important; }
        #presets-container.gl-presets-row-rtl > button {
            position: relative !important; overflow: hidden !important; height: 42px !important; border-radius: 10px !important;
            font-size: 0.92rem !important; font-weight: 900 !important; text-shadow: none !important;
            background: linear-gradient(180deg, #334155 0%, #1e293b 58%, #0f172a 100%) !important;
            border: 1.8px solid rgba(148, 163, 184, 0.8) !important; border-top-color: rgba(226, 232, 240, 0.9) !important; border-bottom: 3.5px solid #020617 !important;
            color: #ffffff !important; -webkit-text-fill-color: #ffffff !important;
            box-shadow: 0 4px 0 #020617, 0 6px 14px rgba(0, 0, 0, 0.45), 0 0 10px rgba(56, 189, 248, 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.26) !important;
            transition: transform 0.14s ease, box-shadow 0.14s ease, border-color 0.14s ease !important;
        }
        #presets-container.gl-presets-row-rtl > button:hover,
        .gl-compact-act-btn:hover,
        #btn-gl-columns-cfg:hover {
            transform: translateY(-1.5px) !important;
            background: linear-gradient(180deg, #475569 0%, #27364f 60%, #172554 100%) !important;
            border: 2px solid #7dd3fc !important; border-bottom: 3.5px solid #0284c7 !important;
            box-shadow: 0 4px 0 #082f49, 0 0 16px rgba(125, 211, 252, 0.6) !important;
        }
        html.light-theme #presets-container.gl-presets-row-rtl > button,
        :root.light-theme #presets-container.gl-presets-row-rtl > button {
            background: linear-gradient(180deg, #f8fafc 0%, #e2e8f0 68%, #cbd5e1 100%) !important;
            border: 2px solid #0f172a !important; border-top-color: #334155 !important; border-bottom: 3.5px solid #020617 !important;
            color: #000000 !important; -webkit-text-fill-color: #000000 !important; text-shadow: none !important;
            box-shadow: 0 3px 0 #1e293b, 0 5px 10px rgba(15, 23, 42, 0.16), inset 0 1px 0 #ffffff !important;
        }
        html.light-theme #presets-container.gl-presets-row-rtl > button:hover,
        :root.light-theme #presets-container.gl-presets-row-rtl > button:hover {
            background: linear-gradient(180deg, #ffffff 0%, #dbeafe 70%, #bfdbfe 100%) !important;
            border: 2px solid #0369a1 !important; border-bottom: 3.5px solid #0c4a6e !important;
            color: #000000 !important; -webkit-text-fill-color: #000000 !important;
            box-shadow: 0 4px 0 #0c4a6e, 0 0 14px rgba(56, 189, 248, 0.48) !important;
        }
        .gl-compact-act-btn {
            height: 39px !important;
            border-width: 2.6px !important;
            font-weight: 900 !important;
            transition: transform 0.18s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.18s ease !important;
        }
        html.light-theme .royal-btn-print.gl-compact-act-btn {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%) !important;
            color: #ffffff !important;
            border: 2.6px solid #0f172a !important;
        }
        html.light-theme .royal-btn-new.gl-compact-act-btn {
            background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%) !important;
            color: #ffffff !important;
            border: 2.6px solid #0c4a6e !important;
        }

        /* 6. كبسولات إجمالي المدين / الدائن / صافي الرصيد التراكمي: لمعات زجاجية، إضاءة خلفية، حواف متوهجة، وحركة ثلاثية الأبعاد */
        .gl-pur-fin-strip .gl-pur-capsule {
            position: relative !important;
            overflow: hidden !important;
            border-width: 3px !important;
            border-style: solid !important;
            border-radius: 16px !important;
            transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.24s ease, border-color 0.24s ease !important;
        }
        .gl-pur-fin-strip .gl-pur-capsule::before {
            content: '' !important;
            position: absolute !important;
            inset: 0 !important;
            background: radial-gradient(circle at 85% 20%, rgba(255, 255, 255, 0.24) 0%, transparent 55%) !important;
            pointer-events: none !important;
            z-index: 0 !important;
        }
        .gl-pur-fin-strip .gl-pur-capsule::after {
            content: '' !important;
            position: absolute !important;
            top: -50% !important;
            left: -120% !important;
            width: 65% !important;
            height: 200% !important;
            background: linear-gradient(90deg, transparent 0%, rgba(255, 255, 255, 0.38) 50%, transparent 100%) !important;
            transform: rotate(25deg) !important;
            transition: left 0.55s ease !important;
            pointer-events: none !important;
            z-index: 1 !important;
        }
        .gl-pur-fin-strip .gl-pur-capsule:hover::after {
            left: 140% !important;
        }
        .gl-pur-fin-strip .gl-pur-capsule > * {
            position: relative !important;
            z-index: 2 !important;
        }
        .gl-pur-fin-strip .gl-cap-emerald {
            border-color: #34d399 !important;
            box-shadow: 0 10px 28px rgba(5, 150, 105, 0.42), 0 0 22px rgba(16, 185, 129, 0.28), inset 0 2px 3px rgba(255, 255, 255, 0.38) !important;
        }
        .gl-pur-fin-strip .gl-cap-crimson {
            border-color: #fb7185 !important;
            box-shadow: 0 10px 28px rgba(225, 29, 72, 0.42), 0 0 22px rgba(244, 63, 94, 0.28), inset 0 2px 3px rgba(255, 255, 255, 0.38) !important;
        }
        .gl-pur-fin-strip .gl-cap-sky {
            border-color: #38bdf8 !important;
            box-shadow: 0 10px 28px rgba(2, 132, 199, 0.42), 0 0 22px rgba(56, 189, 248, 0.28), inset 0 2px 3px rgba(255, 255, 255, 0.38) !important;
        }
        .gl-pur-fin-strip .gl-pur-capsule:hover {
            transform: translateY(-5px) scale(1.022) !important;
            border-color: #fde047 !important;
        }
        .gl-pur-fin-strip .gl-cap-emerald:hover {
            box-shadow: 0 18px 40px rgba(5, 150, 105, 0.65), 0 0 36px rgba(52, 211, 153, 0.75), inset 0 2px 5px #ffffff !important;
        }
        .gl-pur-fin-strip .gl-cap-crimson:hover {
            box-shadow: 0 18px 40px rgba(225, 29, 72, 0.65), 0 0 36px rgba(251, 113, 133, 0.75), inset 0 2px 5px #ffffff !important;
        }
        .gl-pur-fin-strip .gl-cap-sky:hover {
            box-shadow: 0 18px 40px rgba(2, 132, 199, 0.65), 0 0 36px rgba(56, 189, 248, 0.75), inset 0 2px 5px #ffffff !important;
        }

        /* توافق كامل مع الشاشات الطولية (Portrait) والمتوسطة */
        @media (max-width: 1220px), (orientation: portrait) {
            .gl-top-row-1 {
                flex-wrap: wrap !important;
            }
            .gl-top-row-1 > .filter-group:first-child {
                flex: 1 1 280px !important;
            }
            .gl-top-row-2 {
                grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)) !important;
            }
            .gl-presets-horizontal-ribbon {
                flex-wrap: wrap !important;
                gap: 8px !important;
            }
        }</style>
</head>
<body class="has-sidebar">
<div class="sgl-master-container" style="padding: 10px 20px;">
    <?php $header_theme_class = 'header-theme-reports'; ?>
    <?php if(file_exists(__DIR__ . '/includes/header.php')) include __DIR__ . '/includes/header.php'; ?>

    <!-- Filter Launcher Panel (المنطقة العليا بالترتيب المعتمد من اليمين لليسار) -->
    <div class="report-header no-print" style="padding: 12px 16px; margin-bottom: 12px;">
        <!-- السطر الأول: اسم الحساب + زر الكل الأنيق + من + إلى + زر التحويل جنيه/دولار + مركز الكلفة -->
        <div class="gl-top-row-1" style="display: flex; flex-direction: row; flex-wrap: nowrap; gap: 9px; align-items: flex-end; margin-bottom: 10px; direction: rtl;">
            <!-- 1. اسم الحساب (مساحة واسعة ومريحة مضافة من تقليص مركز الكلفة) -->
            <div class="filter-group" style="flex: 2.65 1 310px; min-width: 250px;">
                <label>اسم الحساب</label>
                <div class="search-wrap" id="account-search-wrap">
                    <input type="text" class="filter-input" id="account-search-input" placeholder="ابحث باسم الحساب أو العميل أو المورد..." autocomplete="off" onfocus="if(typeof onAccountSearch==='function')onAccountSearch()" oninput="if(typeof onAccountSearch==='function')onAccountSearch()" onclick="if(typeof onAccountSearch==='function')onAccountSearch()">
                    <button type="button" class="gl-voice-mic-btn" id="gl-voice-mic-btn" onclick="if(window.startGLAccountVoiceSearch) startGLAccountVoiceSearch()" title="بحث وفلترة صوتية بالذكاء الاصطناعي"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" x2="12" y1="19" y2="22"/></svg></button>
                    <button type="button" class="search-transfer-btn" id="search-transfer-btn" onclick="triggerTransferOrAccountSearch()" title="بحث">🔍</button>
                    <button class="search-clear-btn" id="search-clear-btn" onclick="clearAccountSearch()">✕</button>
                    <ul class="autocomplete-list" id="autocomplete-list"></ul>
                </div>
                <div class="selected-account-chip" id="selected-chip">
                    <span id="chip-icon" style="font-size:1.1rem;">🏷️</span>
                    <span id="chip-name" style="flex:1; font-size:1.02rem; font-weight:900; color:#ffffff; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"></span>
                    <button class="chip-remove" id="chip-remove-btn" title="إلغاء" style="background:none;border:none;color:#f87171;cursor:pointer;font-size:1.15rem;font-weight:900;" onclick="clearAccountSearch()">✕</button>
                </div>
                <input type="hidden" id="filter-account" value="ALL">
            </div>

            <!-- 2. زر أنيق للكل -->
            <div class="filter-group" style="flex: 0 0 auto;">
                <label>&nbsp;</label>
                <input type="checkbox" id="gl-all-periods-chk" style="display:none;" onchange="if(window.toggleGLAllPeriods) toggleGLAllPeriods(this.checked)">
                <button type="button" id="gl-all-periods-btn" onclick="var c=document.getElementById('gl-all-periods-chk'); c.checked=!c.checked; this.classList.toggle('is-active', c.checked); if(window.toggleGLAllPeriods) window.toggleGLAllPeriods(c.checked);" title="عرض كل الفترات" class="gl-elegant-pill-btn">📅 الكل</button>
            </div>

            <!-- 3. من -->
            <div class="filter-group" style="flex: 0 0 168px; width: 168px;">
                <label style="display:block; text-align:center !important; font-size:0.94rem !important; font-weight:900 !important;">من</label>
                <input type="date" class="filter-input" id="filter-date-from" value="<?php echo date('Y-m-01'); ?>" style="text-align:center !important; justify-content:center !important; font-size:1.02rem !important; font-weight:900 !important; padding-inline:6px !important;">
            </div>

            <!-- 4. إلى -->
            <div class="filter-group" style="flex: 0 0 168px; width: 168px;">
                <label style="display:block; text-align:center !important; font-size:0.94rem !important; font-weight:900 !important;">إلى</label>
                <input type="date" class="filter-input" id="filter-date-to" value="<?php echo date('Y-m-t'); ?>" style="text-align:center !important; justify-content:center !important; font-size:1.02rem !important; font-weight:900 !important; padding-inline:6px !important;">
            </div>

            <!-- 5. زر التحويل ما بين الجنيه والدولار -->
            <div class="filter-group" style="flex: 0 0 128px; width: 128px;">
                <label>العملة</label>
                <select id="filter-currency" style="display:none;"><option value="ALL" selected>ALL</option></select>
                <button type="button" id="gl-fin-strip-currency-btn" onclick="window.toggleGLStripCurrencyMode && window.toggleGLStripCurrencyMode()" title="التحويل الفوري بين الجنيه السوداني والدولار" class="gl-currency-toggle-btn">
                    <span>💱</span>
                    <span id="gl-fin-strip-cur-lbl">جنيه ⇄</span>
                </button>
            </div>

            <!-- 6. مركز الكلفة -->
            <div class="filter-group" style="flex: 0 1 132px; min-width: 112px; max-width: 138px;">
                <label style="white-space:nowrap;">مركز الكلفة</label>
                <select class="filter-input" id="filter-costcenter" style="padding-inline:6px !important; font-size:0.82rem !important;">
                    <option value="ALL">كل المراكز</option>
                </select>
            </div>
        </div>

        <!-- السطر الثاني: نوع السند (مقلص 40%) + حالة الترحيل (مقلص 40%) + البحث الموسع + طباعة + مشاركة + واتساب في نفس المستوى -->
        <div class="gl-top-row-2" style="display: grid; grid-template-columns: 0.6fr 0.6fr 1.85fr auto; gap: 10px; align-items: end; direction: rtl; padding-top: 9px; border-top: 1px solid rgba(148, 163, 184, 0.16);">
            <div class="filter-group" style="min-width: 0;">
                <label>نوع السند داخل كشف الحساب</label>
                <select class="filter-input" id="filter-type">
                    <option value="ALL">كل السندات والفواتير</option>
                    <option value="sales">فواتير المبيعات</option>
                    <option value="purchases">فواتير المشتريات</option>
                    <option value="receipt">سندات القبض</option>
                    <option value="payment">سندات الصرف</option>
                    <option value="journal">قيود اليومية</option>
                </select>
            </div>
            <div class="filter-group" style="min-width: 0;">
                <label>حالة الترحيل</label>
                <select class="filter-input" id="filter-posted">
                    <option value="ALL">الكل (مرحّل وغير مرحّل)</option>
                    <option value="POSTED">المرحّلة فقط (المعتمدة)</option>
                    <option value="UNPOSTED">غير المرحّلة فقط (للمراجعة)</option>
                </select>
            </div>
            <div class="filter-group" style="min-width: 0;">
                <label>البحث</label>
                <input type="text" class="filter-input" id="filter-smart" placeholder="ابحث في البيان، رقم السند، الشيك أو التحويلة...">
            </div>
            <div class="gl-ribbon-actions-left no-print" style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                <button type="button" id="gl-reconcile-health-badge" onclick="window.refreshUnifiedGLHealthBadge && window.refreshUnifiedGLHealthBadge(true)" title="حالة المطابقة المالية الموحدة — اضغط للتحديث" style="display:inline-flex;align-items:center;gap:5px;height:39px;padding:0 12px;border-radius:10px;border:2px solid #64748b;background:rgba(15,23,42,0.75);color:#cbd5e1;font-weight:900;font-size:0.84rem;cursor:pointer;font-family:inherit;white-space:nowrap;">⏳ فحص التطابق</button>
                <button type="button" class="royal-calm-btn gl-compact-act-btn" onclick="window.print()" title="طباعة كشف الحساب الحالي"><span>طباعة</span></button>
                <button type="button" class="royal-calm-btn gl-compact-act-btn" onclick="shareCurrentLedgerReport()" title="مشاركة كشف الحساب"><span>مشاركة</span></button>
                <button type="button" class="royal-calm-btn royal-wa-mini-icon gl-compact-act-btn" id="btn-whatsapp-master-ledger" onclick="openLedgerWhatsAppModal()" title="إرسال كشف الحساب عبر واتساب">
                    <svg class="wa-mini-svg" width="15" height="15" viewBox="0 0 24 24" fill="none" style="flex-shrink:0;"><path fill-rule="evenodd" clip-rule="evenodd" d="M12 0C5.373 0 0 5.373 0 12c0 2.115.552 4.103 1.516 5.832L.057 24l6.34-1.662A11.95 11.95 0 0 0 12 24c6.627 0 12-5.373 12-12S18.627 0 12 0z" fill="#25D366"/><path fill-rule="evenodd" clip-rule="evenodd" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z" fill="#ffffff"/></svg>
                    <span>واتساب</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ── Bank Transfer Inspection & Inquiry Result Container ── -->
    <div id="transfer-search-result-container" style="display:none; margin-bottom: 12px;"></div>

    <!-- شريط النماذج الثمانية: افتراضي 1..4 (مثبتة) + نمط 1..4 (قابلة للتخصيص والحفظ) -->
    <div class="gl-presets-horizontal-ribbon no-print">
        <div id="presets-container" class="gl-presets-row-rtl" style="width:100%;"></div>
    </div>

    <!-- شريط الأرصدة الثلاثي الأبعاد (إجمالي المدين | إجمالي الدائن | صافي الرصيد التراكمي) -->
    <div class="gl-pur-fin-strip no-print" style="display:grid; grid-template-columns: repeat(3, minmax(180px, 1fr)); gap:12px; align-items:stretch; margin-bottom:14px;">
        <div class="gl-pur-capsule gl-cap-emerald">
            <div class="gl-cap-lbl">📥 إجمالي المدين (لنا)</div>
            <div id="launcher-total-debit" class="summary-card-val">0.00</div>
            <div id="launcher-total-debit-foreign" class="gl-cap-sub">0.00</div>
        </div>
        <div class="gl-pur-capsule gl-cap-crimson">
            <div class="gl-cap-lbl">📤 إجمالي الدائن (له)</div>
            <div id="launcher-total-credit" class="summary-card-val">0.00</div>
            <div id="launcher-total-credit-foreign" class="gl-cap-sub">0.00</div>
        </div>
        <div class="gl-pur-capsule gl-cap-sky">
            <div class="gl-cap-lbl">⚖️ صافي الرصيد التراكمي</div>
            <div id="launcher-total-balance" class="summary-card-val">0.00</div>
            <div id="launcher-total-balance-foreign" class="gl-cap-sub">0.00</div>
        </div>
    </div>

    <!-- Recent Transactions Table -->
    <div class="grid-scroll-wrap">
        <h4 style="padding: 10px 16px; margin:0; color:#fb923c; font-family:'Tajawal'; border-bottom:1px solid rgba(255,255,255,0.08); display:flex; justify-content:space-between; align-items:center; gap:12px;">
            <span style="font-size:1.05rem; font-weight:900;">🕒 أحدث العمليات</span>
            <button type="button" id="btn-gl-columns-cfg" onclick="if(typeof openGLColumnModal==='function') openGLColumnModal('date')" title="تخصيص وتنسيق وإظهار/إخفاء الأعمدة" style="display:inline-flex; align-items:center; gap:7px; height:36px; padding:0 16px; border-radius:10px; background:linear-gradient(135deg, #1e3a8a 0%, #0f172a 100%); border:1.8px solid #38bdf8; color:#ffffff; font-family:'Cairo','Tajawal',sans-serif; font-size:0.9rem; font-weight:900; cursor:pointer; box-shadow:0 4px 12px rgba(14,165,233,0.25);">
                <span>⚙️</span><span>خصائص الأعمدة</span>
            </button>
        </h4>
        <table class="pos-grid" id="recent-table">
            <thead>
                <tr>
                    <th width="40" style="position: relative; white-space: nowrap;">م<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="90" style="position: relative; white-space: nowrap;">التاريخ<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="90" style="position: relative; white-space: nowrap;">الرقم المرجعي<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="140" style="position: relative; white-space: nowrap;">الحساب<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="90" style="position: relative; white-space: nowrap;">نوع الحركة<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th style="position: relative; white-space: nowrap;">البيان<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="100" style="position: relative; white-space: nowrap;">رقم التحويلة<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="120" style="position: relative; white-space: nowrap;">اسم البنك<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="140" style="position: relative; white-space: nowrap;">الحساب المقابل<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="90" style="position: relative; white-space: nowrap;">مدين محلي (لنا)<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="90" style="position: relative; white-space: nowrap;">دائن محلي (له)<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="100" style="position: relative; white-space: nowrap;">الرصيد المحلي<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="90" style="position: relative; white-space: nowrap;">سعر الصرف<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="90" style="position: relative; white-space: nowrap;">مدين أجنبي (لنا)<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="90" style="position: relative; white-space: nowrap;">دائن أجنبي (له)<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                    <th width="120" style="position: relative; white-space: nowrap;">الرصيد الأجنبي<div class="resizer" title="اسحب لتغيير عرض العمود، انقر مرتين للتكيف الأوتوماتيكي"></div></th>
                </tr>
            </thead>
            <tbody id="recent-tbody">
                <!-- Populated via JS -->
                <tr><td colspan="14" style="text-align:center; padding: 20px;">جاري تحميل البيانات...</td></tr>
            </tbody>
        </table>
    </div>

</div>

<!-- Context Menu HTML -->
<div id="gl-context-menu" class="gl-ctx-menu">
    <div class="gl-ctx-item" id="gl-ctx-drilldown">
        <span>🔗 الذهاب إلى أصل السند</span>
        <span style="font-size:0.75rem; color:#38bdf8;">◀</span>
    </div>
    <div class="gl-ctx-item" id="gl-ctx-toggle-zoom">
        <span>🔍 تكبير/تصغير الرقم للمراجعة</span>
        <span style="font-size:0.75rem; color:#fbbf24;">🔍</span>
    </div>
    <div class="gl-ctx-divider"></div>
    <div class="gl-ctx-item" id="gl-ctx-custom-col">
        <span>🎨 تخصيص العمود الحالي (ألوان وخطوط)</span>
        <span style="font-size:0.75rem; color:#fb923c;">⚙️</span>
    </div>
    <div class="gl-ctx-item" id="gl-ctx-hide-col">
        <span>👁️ إخفاء هذا العمود</span>
        <span style="font-size:0.75rem; color:#f87171;">✕</span>
    </div>
    <div class="gl-ctx-submenu gl-ctx-item">
        <span>👁️‍🗨️ إظهار الأعمدة المخفية</span>
        <span style="font-size:0.75rem; color:#34d399;">◀</span>
        <div class="gl-ctx-submenu-content" id="gl-ctx-hidden-list">
            <!-- Populated via JS -->
        </div>
    </div>
    <div class="gl-ctx-divider"></div>
    <div class="gl-ctx-item" id="gl-ctx-move-left">
        <span>➡️ تحريك العمود لليستار / لليمين</span>
        <span style="font-size:0.75rem; color:#38bdf8;">➡️</span>
    </div>
    <div class="gl-ctx-item" id="gl-ctx-move-right">
        <span>⬅️ تحريك العمود لليمين / لليسار</span>
        <span style="font-size:0.75rem; color:#38bdf8;">⬅️</span>
    </div>
    <div class="gl-ctx-divider"></div>
    <div class="gl-ctx-item" onclick="resetMagnifiedNumbers()">
        <span>✨ تصغير جميع الأرقام المكبرة</span>
        <span style="font-size:0.75rem; color:#38bdf8;">🔄</span>
    </div>
    <div class="gl-ctx-item" onclick="resetGLColumnsToDefault()">
        <span>🔄 إعادة ضبط كافة الأعمدة للافتراضي</span>
        <span style="font-size:0.75rem; color:#f87171;">🔄</span>
    </div>
</div>

<!-- Modal Customizer Container -->
<div id="gl-column-modal" class="gl-modal-overlay" onclick="if(event.target === this) closeGLColumnModal()">
    <div class="gl-modal-content" id="gl-modal-window">
        <div class="gl-modal-header" id="gl-draggable-header" title="انقر واسحب لتحريك النافذة في أرجاء الشاشة">
            <div class="gl-modal-title">
                <span style="font-size:1.1rem; color:#fb923c;">⋮⋮</span>
                <span>🎨 تخصيص العمود:</span>
                <span id="gl-modal-col-name" style="color:#38bdf8; font-weight:900;"></span>
            </div>
            <div style="display:flex; align-items:center; gap:5px;" onclick="event.stopPropagation()">
                <button type="button" class="gl-modal-ctrl-btn" onclick="positionGLModal('right')" title="تحريك إلى أقصى اليمين">↗️</button>
                <button type="button" class="gl-modal-ctrl-btn" onclick="positionGLModal('center')" title="تمركز في المنتصف">🎯</button>
                <button type="button" class="gl-modal-ctrl-btn" onclick="positionGLModal('left')" title="تحريك إلى أقصى اليسار">↖️</button>
                <button type="button" class="gl-modal-ctrl-btn" onclick="toggleMinimizeGLModal()" title="تصغير / طي النافذة">🗕</button>
                <button type="button" class="gl-modal-ctrl-btn" onclick="toggleMaximizeGLModal()" title="تكبير / استعادة">🗖</button>
                <button type="button" onclick="closeGLColumnModal()" class="gl-modal-close-btn" title="إغلاق النافذة العلوي (Esc)">✕</button>
            </div>
        </div>

        <input type="hidden" id="gl-modal-col-id">

        <!-- All Columns Selector Bar -->
        <div style="margin-bottom: 10px; background: rgba(0,0,0,0.35); border-radius: 12px; padding: 10px; border: 1px solid rgba(255,255,255,0.1);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                <span style="font-size:0.8rem; font-weight:bold; color:#38bdf8;">📋 الأعمدة المتاحة (تحديد لإظهار/إخفاء أو انقر للتنسيق):</span>
                <span style="font-size:0.75rem; color:#94a3b8;">انقر اسم العمود لتنسيقه ⚙️</span>
            </div>
            <div id="gl-modal-columns-list" style="display:flex; gap:6px; flex-wrap:wrap; max-height:100px; overflow-y:auto; padding:2px;">
                <!-- Populated via JS -->
            </div>
        </div>

        <!-- Quick Action Buttons Bar inside Modal -->
        <div id="gl-quick-actions-bar" style="margin-bottom: 10px; display: flex; gap: 6px; flex-wrap: wrap;">
            <button type="button" id="gl-modal-action-zoom" class="btn-action-secondary" style="font-size:0.75rem; height:30px; padding:0 10px; background:rgba(245,158,11,0.15); border-color:rgba(245,158,11,0.4); color:#fbbf24;">
                🔍 تكبير الرقم للمراجعة
            </button>
            <button type="button" id="gl-modal-action-hide" class="btn-action-secondary" style="font-size:0.75rem; height:30px; padding:0 10px; color:#f87171; border-color:rgba(239,68,68,0.4);">
                👁️ إخفاء العمود الحالي
            </button>
            <button type="button" id="gl-modal-action-move-left" class="btn-action-secondary" style="font-size:0.75rem; height:30px; padding:0 10px;">
                ➡️ تحريك يسار
            </button>
            <button type="button" id="gl-modal-action-move-right" class="btn-action-secondary" style="font-size:0.75rem; height:30px; padding:0 10px;">
                ⬅️ تحريك يمين
            </button>
        </div>

        <!-- Live Preview Box -->
        <div class="gl-preview-box" id="gl-preview-box">
            <div style="font-size:0.75rem; color:#fb923c; font-weight:bold; margin-bottom:4px;">👁️ المعاينة الحية المباشرة (Live Preview)</div>
            <table class="gl-preview-table">
                <thead>
                    <tr>
                        <th id="gl-prev-th" style="background:#0f172a; color:#fb923c; font-family:'Tajawal';">اسم العمود</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td id="gl-prev-td" style="background:#0f172a; color:#f87171; font-family:'Tajawal';">12,500.00</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="gl-form-row">
            <div class="gl-form-group">
                <label>خلفية ترويسة العمود</label>
                <input type="color" id="gl-cfg-header-bg" class="gl-input-color" value="#0f172a" oninput="updateGLModalLivePreview()">
            </div>
            <div class="gl-form-group">
                <label>لون نص ترويسة العمود</label>
                <input type="color" id="gl-cfg-header-color" class="gl-input-color" value="#fb923c" oninput="updateGLModalLivePreview()">
            </div>
        </div>
        <div class="gl-form-row">
            <div class="gl-form-group">
                <label>خلفية خلايا العمود</label>
                <input type="color" id="gl-cfg-cell-bg" class="gl-input-color" value="#0f172a" oninput="updateGLModalLivePreview()">
            </div>
            <div class="gl-form-group">
                <label>لون نص خلايا العمود</label>
                <input type="color" id="gl-cfg-cell-color" class="gl-input-color" value="#f8fafc" oninput="updateGLModalLivePreview()">
            </div>
        </div>
        <div class="gl-form-row">
            <div class="gl-form-group">
                <label>نوع الخط (Font Family)</label>
                <select id="gl-cfg-font" class="gl-input" onchange="updateGLModalLivePreview()">
                    <option value="Tajawal">Tajawal (تاواجل)</option>
                    <option value="Cairo">Cairo (القاهرة)</option>
                    <option value="Inter">Inter</option>
                    <option value="JetBrains Mono">JetBrains Mono</option>
                    <option value="Fira Code">Fira Code</option>
                    <option value="Alexandria">Alexandria</option>
                    <option value="Almarai">Almarai</option>
                </select>
            </div>
            <div class="gl-form-group">
                <label>سمك الخط (Font Weight)</label>
                <select id="gl-cfg-weight" class="gl-input" onchange="updateGLModalLivePreview()">
                    <option value="400">عادي (Normal)</option>
                    <option value="600">متوسط (Semi Bold)</option>
                    <option value="700">عريض (Bold)</option>
                    <option value="800">عريض جداً (Extra Bold)</option>
                    <option value="900">سماكة فائقة (Black)</option>
                </select>
            </div>
        </div>
        <div class="gl-form-row">
            <div class="gl-form-group">
                <label>مقاس الخط (Font Size)</label>
                <select id="gl-cfg-size-select" class="gl-input" onchange="document.getElementById('gl-cfg-size').value=this.value; updateGLModalLivePreview();">
                    <option value="0.85rem">0.85rem (قياسي - 14px)</option>
                    <option value="0.75rem">0.75rem (صغير - 12px)</option>
                    <option value="0.95rem">0.95rem (متوسط - 15px)</option>
                    <option value="1.1rem">1.1rem (كبير - 17px)</option>
                    <option value="1.25rem">1.25rem (كبير جداً - 20px)</option>
                </select>
                <input type="hidden" id="gl-cfg-size" value="0.85rem">
            </div>
            <div class="gl-form-group">
                <label>محاذاة النص</label>
                <select id="gl-cfg-align" class="gl-input" onchange="updateGLModalLivePreview()">
                    <option value="right">يمين (Right)</option>
                    <option value="center">وسط (Center)</option>
                    <option value="left">يسار (Left)</option>
                </select>
            </div>
        </div>
        <div class="gl-form-row">
            <div class="gl-form-group">
                <label>الفاصلة العشرية (Decimal Places)</label>
                <select id="gl-cfg-decimals" class="gl-input" onchange="updateGLModalLivePreview()">
                    <option value="2">خانتين عشرية (0.00)</option>
                    <option value="0">بدون أعداد عشرية (0)</option>
                    <option value="1">خانة واحدة (0.0)</option>
                    <option value="3">ثلاث خانات (0.000)</option>
                    <option value="4">أربع خانات (0.0000)</option>
                </select>
            </div>
            <div class="gl-form-group">
                <label>الفاصلة الألفية (Thousands Separator)</label>
                <select id="gl-cfg-thousands" class="gl-input" onchange="updateGLModalLivePreview()">
                    <option value="comma">كومة (1,234.56)</option>
                    <option value="space">مسافة (1 234.56)</option>
                    <option value="none">بدون فاصلة (1234.56)</option>
                </select>
            </div>
        </div>
        <div class="gl-form-row">
            <div class="gl-form-group" style="grid-column: span 2;">
                <label>لون الأرقام الخاص بالعمود</label>
                <input type="color" id="gl-cfg-num-color" class="gl-input-color" value="#34d399" oninput="updateGLModalLivePreview()">
            </div>
        </div>
        <div class="gl-btn-group">
            <button type="button" onclick="closeGLColumnModal()" class="btn-action-secondary" style="background:rgba(239,68,68,0.18); border-color:rgba(239,68,68,0.5); color:#f87171; font-weight:bold;">
                ✕ إغلاق النافذة
            </button>
            <button type="button" onclick="saveGLColumnCustomization()" class="btn-run">
                💾 حفظ التخصيص
            </button>
        </div>
    </div>
</div>

<!-- Core JS -->
<script src="js/localforage.min.js"></script>
<script src="js/app.js?v=<?= file_exists(__DIR__ . '/js/app.js') ? filemtime(__DIR__ . '/js/app.js') : time() ?>"></script>
<!-- STRICT 2G LAZY RULE: html2pdf loads strictly on demand via MagaiesLazy -->
<script defer src="js/whatsapp-integration.js?v=<?php echo filemtime('js/whatsapp-integration.js'); ?>"></script>
<script defer src="js/erp-whatsapp-suite.js?v=20261029_fast"></script>
<script src="js/general-ledger.js?v=<?= file_exists(__DIR__ . '/js/general-ledger.js') ? filemtime(__DIR__ . '/js/general-ledger.js') : time() ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.renderLedgerPresets === 'function') {
        window.renderLedgerPresets();
    }
});
</script>
<div id="toast-container" style="position:fixed;top:20px;left:50%;transform:translateX(-50%);z-index:99999;"></div>
<!-- 👑 BULLETPROOF REAL-TIME CHEQUE FORMATTING SCANNER 👑 -->
<script id="bulletproof-cheque-scanner">
(function() {
    function cleanChequeText(text) {
        if (!text) return text;
        return text.replace(/(?:رقم\s*الشيك|شيك\s*رقم|الشيك\s*رقم|رقم\s*الشيط|شيك|شيط|الشيك)\s*(\d+)/gi, 'الشيك $1');
    }

    function scanAndCleanCells() {
        try {
            const table = document.getElementById('recent-table');
            if (!table) return;
            const cells = table.querySelectorAll('td[data-col-id="transferNo"], td[data-col-id="statement"], td');
            cells.forEach(td => {
                if (td.getAttribute('data-col-id') === 'transferNo') {
                    const txt = td.textContent.trim();
                    if (/رقم\s*الشيك|شيك\s*رقم|الشيك\s*رقم|رقم\s*الشيط|شيك\s*\d+|الشيك\s*\d+/i.test(txt)) {
                        const cleaned = cleanChequeText(txt);
                        if (cleaned !== txt) td.textContent = cleaned;
                    }
                } else if (td.getAttribute('data-col-id') === 'statement') {
                    const html = td.innerHTML;
                    if (/رقم\s*الشيك|شيك\s*رقم|الشيك\s*رقم|رقم\s*الشيط|شيك\s*\d+/i.test(html)) {
                        const cleaned = cleanChequeText(html);
                        if (cleaned !== html) td.innerHTML = cleaned;
                    }
                }
            });
        } catch(e) {}
    }

    // Run throttled when tab visible (still fires immediately on DOMContentLoaded & load)
    setInterval(function() { if (!document.hidden) scanAndCleanCells(); }, 25000);
    document.addEventListener('DOMContentLoaded', scanAndCleanCells);
    window.addEventListener('load', scanAndCleanCells);
})();
</script>
<script>
function toggleGLCreditProfileDrawer() {
    const drawer = document.getElementById('gl-v2-credit-drawer');
    if (!drawer) return;
    const isHidden = drawer.style.display === 'none';
    drawer.style.display = isHidden ? 'block' : 'none';
    if (isHidden) renderGLCreditProfileAndConcentration();
}

function renderGLCreditProfileAndConcentration() {
    const profEl = document.getElementById('gl-v2-profile-box');
    const concEl = document.getElementById('gl-v2-concentration-box');
    if (!profEl || !concEl) return;

    const _tkGL = (k) => (typeof window.getTenantKey === 'function' ? window.getTenantKey(k) : k);
    const custs = (JSON.parse(localStorage.getItem(_tkGL('erp_customers_v1')) || '[]')).filter(c => !c.deleted);
    const checks = (JSON.parse(localStorage.getItem(_tkGL('erp_checks_v1')) || '[]')).filter(c => !c.deleted);
    const usdRate = parseFloat(window.SYSTEM_USD_RATE || localStorage.getItem('erp_usd_rate') || 600);

    let totalMarketDebt = 0;
    const debtors = [];
    custs.forEach(c => {
        const bal = parseFloat(c.currentBalance ?? c.balance ?? c.ledger ?? 0) || 0;
        if (bal > 0) {
            totalMarketDebt += bal;
            debtors.push({ id: c.id, name: c.name || 'عميل', debt: bal, creditLimit: parseFloat(c.creditLimit || 0) || 0 });
        }
    });
    debtors.sort((a, b) => b.debt - a.debt);

    const selectedAccId = document.getElementById('filter-account')?.value || 'ALL';
    const chipName = document.getElementById('chip-name')?.textContent?.trim() || 'جميع الحسابات (الكل)';
    const cleanId = String(selectedAccId).replace(/^cust-|^supp-/, '');
    const matchCust = custs.find(c => String(c.id) === cleanId || c.name === chipName);

    const curBal = matchCust ? (parseFloat(matchCust.currentBalance ?? matchCust.balance ?? 0) || 0) : totalMarketDebt;
    const sharePct = totalMarketDebt > 0 ? ((Math.max(0, curBal) / totalMarketDebt) * 100).toFixed(1) : '0.0';
    const bouncedCount = checks.filter(ch => (String(ch.customerId || ch.customer) === cleanId) && (String(ch.status).toUpperCase() === 'BOUNCED' || ch.status === 'مرتجع')).length;
    const pendingCount = checks.filter(ch => (String(ch.customerId || ch.customer) === cleanId) && (String(ch.status).toUpperCase() === 'PENDING' || ch.status === 'معلق')).length;

    profEl.innerHTML = `
        <div style="font-weight:900; color:#38bdf8; margin-bottom:10px; font-size:0.95rem;">👤 بطاقة الجدارة الائتمانية: ${matchCust ? matchCust.name : chipName}</div>
        <div style="display:flex; flex-direction:column; gap:8px; font-size:0.86rem;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px solid rgba(255,255,255,0.06); padding-bottom:5px;">
                <span style="color:#94a3b8;">الرصيد القائم (محلي / أجنبي):</span>
                <strong style="color:#f8fafc;">${curBal.toLocaleString('en-US')} SDG <span style="color:#34d399;">($${(curBal / usdRate).toLocaleString('en-US', {maximumFractionDigits:2})})</span></strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px solid rgba(255,255,255,0.06); padding-bottom:5px;">
                <span style="color:#94a3b8;">حصة الحساب من إجمالي ديون السوق:</span>
                <strong style="color:#fb923c;">${sharePct}%</strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px solid rgba(255,255,255,0.06); padding-bottom:5px;">
                <span style="color:#94a3b8;">الشيكات المعلقة / المرتجعة:</span>
                <strong style="color:${bouncedCount > 0 ? '#f87171' : '#34d399'};">${pendingCount} معلقة | ${bouncedCount} مرتجعة</strong>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span style="color:#94a3b8;">سقف الائتمان المسموح:</span>
                <strong style="color:#fbbf24;">${matchCust && matchCust.creditLimit ? Number(matchCust.creditLimit).toLocaleString('en-US') + ' SDG' : 'غير محدد'}</strong>
            </div>
        </div>
    `;

    const top5 = debtors.slice(0, 5);
    const colors = ['#f43f5e', '#38bdf8', '#f59e0b', '#10b981', '#0284c7'];
    concEl.innerHTML = `
        <div style="font-weight:900; color:#fb923c; margin-bottom:10px; font-size:0.95rem;">🍩 التمركز الائتماني لأكبر مديونيات السوق</div>
        ${top5.length === 0 ? '<div style="color:#94a3b8; font-size:0.85rem; padding:15px 0; text-align:center;">لا توجد مديونيات قائمة حالياً</div>' : top5.map((d, i) => {
            const pct = totalMarketDebt > 0 ? ((d.debt / totalMarketDebt) * 100).toFixed(1) : 0;
            return `
                <div style="margin-bottom:8px;">
                    <div style="display:flex; justify-content:space-between; font-size:0.82rem; margin-bottom:3px;">
                        <span style="font-weight:700; color:#f1f5f9;">${i+1}. ${d.name}</span>
                        <span style="font-weight:800; color:${colors[i % colors.length]};">${d.debt.toLocaleString('en-US')} SDG (${pct}%)</span>
                    </div>
                    <div style="width:100%; height:6px; background:rgba(255,255,255,0.08); border-radius:8px; overflow:hidden;">
                        <div style="width:${Math.min(100, pct)}%; height:100%; background:${colors[i % colors.length]}; border-radius:8px;"></div>
                    </div>
                </div>
            `;
        }).join('')}
    `;
}
</script>

<script>
window._glStripUsdMode = false;
window.toggleGLStripCurrencyMode = function() {
    window._glStripUsdMode = !window._glStripUsdMode;
    const btn = document.getElementById('gl-fin-strip-currency-btn');
    const lbl = document.getElementById('gl-fin-strip-cur-lbl');
    if (lbl) lbl.textContent = window._glStripUsdMode ? 'دولار ⇄' : 'جنيه ⇄';
    if (btn) {
        btn.classList.toggle('is-usd', window._glStripUsdMode);
    }

    const rate = parseFloat(window.SYSTEM_USD_RATE || (typeof ledgerExchangeRate !== 'undefined' && ledgerExchangeRate > 1 ? ledgerExchangeRate : 0) || localStorage.getItem('erp_usd_rate') || 2850) || 2850;
    const USD_SYM = String.fromCharCode(36);
    const parseVal = (txt) => {
        const s = String(txt || '0').replace(/[^0-9.]/g, '');
        const neg = String(txt || '').includes('-') || String(txt || '').includes('(');
        const n = parseFloat(s) || 0;
        return neg ? -Math.abs(n) : n;
    };
    const fmt = (v, sym) => {
        const abs = Math.abs(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        return (v < 0 ? '-(' + abs + ')' : abs) + (sym ? ' ' + sym : '');
    };

    ['debit', 'credit', 'balance'].forEach(k => {
        const mainEl = document.getElementById('launcher-total-' + k);
        const subEl = document.getElementById('launcher-total-' + k + '-foreign');
        if (!mainEl) return;
        if (window._glStripUsdMode) {
            const sdgVal = mainEl.dataset.rawSdg !== undefined ? parseFloat(mainEl.dataset.rawSdg) : parseVal(mainEl.textContent);
            mainEl.dataset.rawSdg = String(sdgVal);
            const usdVal = rate > 0 ? (sdgVal / rate) : 0;
            mainEl.textContent = fmt(usdVal, USD_SYM);
            if (subEl) subEl.textContent = fmt(sdgVal, 'ج.س');
        } else {
            const sdgVal = mainEl.dataset.rawSdg !== undefined ? parseFloat(mainEl.dataset.rawSdg) : parseVal(mainEl.textContent);
            mainEl.textContent = fmt(sdgVal, '');
            if (subEl) subEl.textContent = fmt(rate > 0 ? (sdgVal / rate) : 0, USD_SYM);
        }
    });

    // تحويل أرقام جدول كشف الحساب الظاهرة لحظياً بين الجنيه والدولار
    document.querySelectorAll('#statement-body td[data-col-id="debit"], #statement-body td[data-col-id="credit"], #statement-body td[data-col-id="balance"]').forEach(td => {
        const txt = (td.textContent || '').trim();
        if (!txt || txt === '-' || txt === '—') return;
        if (window._glStripUsdMode) {
            if (td.dataset.origHtml === undefined) {
                td.dataset.origHtml = td.innerHTML;
                td.dataset.rawSdg = String(parseVal(txt));
            }
            const sdg = parseFloat(td.dataset.rawSdg) || 0;
            td.textContent = fmt(rate > 0 ? (sdg / rate) : 0, USD_SYM);
        } else if (td.dataset.origHtml !== undefined) {
            td.innerHTML = td.dataset.origHtml;
            delete td.dataset.origHtml;
        }
    });
};
document.addEventListener('DOMContentLoaded', function() {
    const debEl = document.getElementById('launcher-total-debit');
    if (debEl && window.MutationObserver) {
        let _inSync = false;
        const USD_SYM = String.fromCharCode(36);
        new MutationObserver(() => {
            if (_inSync || window._glStripUsdMode) return;
            _inSync = true;
            const rate = parseFloat(window.SYSTEM_USD_RATE || 2850) || 2850;
            ['debit', 'credit', 'balance'].forEach(k => {
                const m = document.getElementById('launcher-total-' + k);
                const s = document.getElementById('launcher-total-' + k + '-foreign');
                if (!m) return;
                const clean = String(m.textContent || '0').replace(/[^0-9.]/g, '');
                const neg = String(m.textContent || '').includes('-');
                const v = (parseFloat(clean) || 0) * (neg ? -1 : 1);
                m.dataset.rawSdg = String(v);
                if (s && (parseFloat(String(s.textContent || '0').replace(/[^0-9.]/g, '')) || 0) === 0 && v !== 0) {
                    const absUsd = Math.abs(v / rate).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    s.textContent = (v < 0 ? '-(' + absUsd + ')' : absUsd) + ' ' + USD_SYM;
                }
            });
            _inSync = false;
        }).observe(debEl, { childList: true, characterData: true, subtree: true });
    }
});
</script>
<style>
/* توسيع الخانات والأزرار وتوحيد ألوان أعمدة الجدول بالخط الأسود الفاحم */
.filter-input, #account-search-input, .selected-account-chip { height: 58px !important; min-height: 58px !important; font-size: 1.18rem !important; font-weight: 900 !important; }
#recent-tbody tr { cursor: pointer; transition: background-color 0.16s ease; }
#recent-tbody tr.gl-row-selected, #recent-tbody tr.gl-row-selected td { background: linear-gradient(90deg, rgba(14,165,233,0.32), rgba(30,58,138,0.52)) !important; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; font-weight: 900 !important; box-shadow: inset 0 1px 0 rgba(125,211,252,0.55), inset 0 -1px 0 rgba(125,211,252,0.55) !important; }
#recent-tbody tr.gl-row-selected td:first-child { border-right: 4px solid #38bdf8 !important; }
:root.light-theme #recent-tbody tr.gl-row-selected, :root.light-theme #recent-tbody tr.gl-row-selected td, html.light-theme #recent-tbody tr.gl-row-selected, html.light-theme #recent-tbody tr.gl-row-selected td { background: #fef3c7 !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; font-weight: 900 !important; box-shadow: inset 0 1.5px 0 #d97706, inset 0 -1.5px 0 #d97706 !important; }
:root.light-theme #recent-tbody tr.gl-row-selected td:first-child, html.light-theme #recent-tbody tr.gl-row-selected td:first-child { border-right: 4px solid #b45309 !important; }
#presets-container.gl-presets-row-rtl > button { height: 50px !important; min-height: 50px !important; min-width: 0 !important; padding: 0 10px !important; font-size: 1.02rem !important; font-weight: 900 !important; }
.gl-compact-act-btn { height: 58px !important; min-height: 58px !important; min-width: 112px !important; padding: 0 16px !important; font-size: 1.04rem !important; font-weight: 900 !important; }
#btn-gl-columns-cfg, #btn-gl-custom-cols { height: 48px !important; min-height: 48px !important; min-width: 190px !important; padding: 0 24px !important; font-size: 1.05rem !important; font-weight: 900 !important; }
html.light-theme .pos-grid tbody tr td, html.light-theme .pos-grid tbody tr td *:not(.badge) { color: #000000 !important; -webkit-text-fill-color: #000000 !important; font-weight: 900 !important; background-color: transparent !important; }
html.light-theme .pos-grid tbody tr:nth-child(odd) td { background-color: #ffffff !important; }
html.light-theme .pos-grid tbody tr:nth-child(even) td { background-color: #f8fafc !important; }
html:not(.light-theme) .pos-grid tbody tr:nth-child(odd) td { background-color: #0b1326 !important; }
html:not(.light-theme) .pos-grid tbody tr:nth-child(even) td { background-color: #101c36 !important; }
html body #recent-tbody tr td.auditor-cell-checked,
html body #recent-tbody tr.gl-row-selected td.auditor-cell-checked,
html.light-theme body #recent-tbody tr td.auditor-cell-checked,
html.light-theme body #recent-tbody tr.gl-row-selected td.auditor-cell-checked,
:root.light-theme body #recent-tbody tr td.auditor-cell-checked,
html body .pos-grid tbody tr td.auditor-cell-checked,
html.light-theme body .pos-grid tbody tr td.auditor-cell-checked,
html body .pos-grid tbody tr td.auditor-cell-checked *,
html.light-theme body .pos-grid tbody tr td.auditor-cell-checked * {
    background: #000000 !important; background-color: #000000 !important; background-image: none !important;
    color: #facc15 !important; -webkit-text-fill-color: #facc15 !important;
    font-weight: 900 !important; box-shadow: inset 0 0 0 1.5px #facc15 !important; text-shadow: none !important;
}
</style>
</body>
</html>
