<?php
if (!headers_sent()) { header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); header('Pragma: no-cache'); }
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }
 $page_title = 'تسجيل شركة جديدة - السيطرة (AL-SAYTARA) SaaS'; ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="manifest" href="manifest-live.php?v=2027_24k_v13">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="السيطرة">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/alsaytara-glow-192.png?v=2027_glow10">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/alsaytara-glow-192.png?v=2027_glow10">
    <link rel="icon" type="image/x-icon" href="assets/alsaytara-glow-2027.ico?v=2027_glow10">
    <script src="js/saytara-auto-install-2027.js?v=<?= @filemtime(__DIR__ . '/js/saytara-auto-install-2027.js') ?: '2027_glow10' ?>"></script>
    <title>تسجيل شركة جديدة - السيطرة (AL-SAYTARA) SaaS</title>
    <link rel="stylesheet" href="css/design-system.css">
    <link rel="stylesheet" href="css/theme.css">
    <script src="js/magaiees_back.js?v=2026_back_universal" defer></script>
    <style>
        .otp-digit:focus {
            border-color: #10b981 !important;
            box-shadow: 0 0 12px rgba(16, 185, 129, 0.5);
            background: rgba(0, 0, 0, 0.4) !important;
        }
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 40px 20px;
            box-sizing: border-box;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: white;
            font-family: 'Inter', sans-serif;
            margin: 0;
        }
        .register-card {
            width: 90%;
            max-width: 800px;
            padding: 30px;
            background: rgba(255, 255, 255, 0.05);
            /* gpu-opt */
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .input-group { position: relative; text-align: right; margin-bottom: 16px; background: transparent !important; border: none !important; padding: 0 !important; }
        .form-grid { display: grid; grid-template-columns: 1fr; gap: 14px; }
        .input-group > label {
            position: static !important; top: auto !important; right: auto !important;
            display: block !important; margin: 0 0 6px 0 !important; padding: 0 !important;
            color: #e2e8f0 !important; -webkit-text-fill-color: #e2e8f0 !important;
            font-size: 0.94rem !important; font-weight: 800 !important;
            background: transparent !important; pointer-events: auto !important;
        }
        .input-field {
            width: 100%; padding: 13px 14px; border-radius: 11px;
            border: 1.8px solid rgba(56, 189, 248, 0.42) !important;
            background: #060b16 !important; background-color: #060b16 !important;
            color: #ffffff !important; -webkit-text-fill-color: #ffffff !important;
            caret-color: #38bdf8 !important; font-size: 1rem; font-weight: 700;
            box-sizing: border-box; position: relative; z-index: 5;
        }
        .input-field::placeholder { color: #64748b !important; -webkit-text-fill-color: #64748b !important; font-weight: 500; opacity: 1; }
        .input-field:focus::placeholder { opacity: 0.45; }
        .input-field:focus { border-color: #fbbf24 !important; background: #091020 !important; box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.22) !important; outline: none; }
        .subdomain-group {
            display: flex;
            align-items: center;
        }
        .subdomain-group .input-field {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
            text-align: left;
            direction: ltr;
        }
        .subdomain-addon {
            background: #334155;
            padding: 12px;
            border: 1px solid #334155;
            border-top-left-radius: 8px;
            border-bottom-left-radius: 8px;
            color: #94a3b8;
            direction: ltr;
        }
        .btn-submit {
            width: 100%;
            padding: 15px;
            background: #38bdf8;
            color: #0f172a;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-submit:hover {
            background: #0ea5e9;
        }
        .link {
            color: #38bdf8;
            text-decoration: none;
            font-size: 0.9rem;
            display: block;
            margin-top: 15px;
        }

        /* Steps CSS */
        .step { display: none; }
        .step.active { display: block; animation: fadeIn 0.4s ease; }
        .step-indicators { display: flex; justify-content: center; margin-bottom: 25px; gap: 10px; }
        .step-dot { width: 30px; height: 30px; border-radius: 50%; background: rgba(255,255,255,0.1); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: bold; border: 1px solid #334155; }
        .step-dot.active { background: #38bdf8; color: #0f172a; border-color: #38bdf8; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        /* Password Strength Indicator */
        .strength-bar-container {
            height: 6px; background: rgba(255, 255, 255, 0.1); border-radius: 3px; margin-top: 8px; overflow: hidden;
            display: flex; gap: 2px;
        }
        .strength-segment {
            flex: 1; height: 100%; background: transparent; transition: background 0.3s;
        }
        .strength-text {
            font-size: 0.8rem; margin-top: 5px; text-align: left; height: 14px;
        }

        /* Custom Modal Styles */
        .custom-modal-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.8);
            /* gpu-opt */
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }
        .custom-modal-overlay.active {
            opacity: 1;
            pointer-events: all;
        }
        @keyframes logoSparkleGlow {
            0%, 100% { transform: scale(1); filter: drop-shadow(0 0 10px rgba(56,189,248,0.55)) drop-shadow(0 0 20px rgba(251,191,36,0.35)) brightness(1.04); }
            50% { transform: scale(1.08); filter: drop-shadow(0 0 18px rgba(251,191,36,0.85)) drop-shadow(0 0 30px rgba(56,189,248,0.75)) brightness(1.22); }
        }
        .saytara-sparkle-logo {
            animation: logoSparkleGlow 2.1s ease-in-out infinite;
        }
        .custom-modal {
            background: rgba(15, 23, 42, 0.98);
            border: 1.5px solid rgba(56, 189, 248, 0.42);
            border-radius: 20px;
            padding: 14px 22px;
            text-align: center;
            max-width: 620px;
            width: 92vw;
            overflow: hidden !important;
            box-sizing: border-box;
            transform: translateY(20px) scale(0.95);
            transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), opacity 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), background-color 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), border-color 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), color 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.65);
        }
        .custom-modal-overlay.active .custom-modal {
            transform: translateY(0) scale(1);
        }
        .custom-modal-icon {
            font-size: 46px;
            margin-bottom: 6px;
            display: inline-block;
        }
        .custom-modal-icon.success {
            color: #10b981;
            animation: bounceIn 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .custom-modal-icon.error {
            color: #ef4444;
            animation: shake 0.5s;
        }
        .custom-modal-title {
            color: #f8fafc;
            font-size: 1.32rem;
            margin-bottom: 6px;
            font-weight: 900;
        }
        .custom-modal-message {
            color: #94a3b8;
            font-size: 0.94rem;
            line-height: 1.48;
            margin-bottom: 14px;
        }
        .whatsapp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #25D366, #128C7E);
            color: white;
            padding: 12px 24px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: bold;
            font-size: 1rem;
            transition: transform 0.2s, box-shadow 0.2s;
            margin-bottom: 15px;
            width: 100%;
        }
        .whatsapp-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(37, 211, 102, 0.3);
            color: white;
        }
        .whatsapp-icon {
            margin-left: 10px;
            font-size: 1.2rem;
        }
        .modal-action-btn {
            background: transparent;
            color: #38bdf8;
            border: 1px solid #38bdf8;
            padding: 10px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            transition: transform 0.2s, opacity 0.2s, background-color 0.2s, border-color 0.2s, color 0.2s;
            width: 100%;
        }
        .modal-action-btn:hover {
            background: rgba(56, 189, 248, 0.1);
        }

        @keyframes bounceIn {
            0% { transform: scale(0); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            50% { transform: translateX(10px); }
            75% { transform: translateX(-10px); }
        }
    </style>
    <style id="global-zero-lag-css">.ambient-bg,.ambient-bg .orb,.preset-ribbon-btn::after,.preset-btn::after,.btn-action-hero::after,.btn-run::after,.action-tab.active::before,.sticky-footer::before{display:none!important;content:none!important}*,*::before,*::after{backdrop-filter:none!important;-webkit-backdrop-filter:none!important;animation:none!important}button,a,input,select,[role="button"]{touch-action:manipulation;-webkit-tap-highlight-color:transparent}button,.btn,.modern-btn,.preset-ribbon-btn,.preset-btn,.btn-action-hero,.btn-run,.action-tab,.fin-card,.pos-grid tbody tr{transition:background-color .08s ease,border-color .08s ease,opacity .08s ease!important}button:hover,.btn:hover,.modern-btn:hover,.preset-ribbon-btn:hover,.preset-btn:hover,.btn-action-hero:hover,.del-btn:hover,.modal-close:hover{transform:none!important}</style>
    <style>.saytara-sparkle-logo{animation:logoSparkleGlow 2.1s ease-in-out infinite !important;}</style>
    <link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=2027_gold_v8">
    <script src="js/lang.js?v=2027"></script>
</head>
<body>

    <!-- Ambient Animated Background -->
    <div class="ambient-bg">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>


    <div class="register-card">
        <h2 style="margin-top:0;">🚀 إنشاء حساب جديد</h2>
        <p style="color: #94a3b8; font-size:0.9rem; margin-bottom:10px;">أنشئ حساب شركتك في ثوانٍ عبر منظومة السيطرة السيادية</p>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px;">
            <a href="login.php" style="height:42px;padding:0 12px;border-radius:11px;border:1.8px solid #38bdf8;background:rgba(2,132,199,0.22);color:#e0f2fe;font-size:12.6px;font-weight:900;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:6px;box-sizing:border-box;">🔐 تسجيل الدخول</a>
            <button type="button" data-expert-scope="register_account_guide" data-expert-label="شرح إنشاء الحساب" title="اضغط لسماع شرح إنشاء الحساب" style="height:42px;padding:0 12px;border-radius:11px;border:1.8px solid #fbbf24;background:linear-gradient(135deg,#d97706,#78350f);color:#fef08a;font-family:inherit;font-size:12.6px;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;user-select:none;box-sizing:border-box;">🎙️ شرح إنشاء الحساب</button>
        </div>
        <div data-exp-soc-wrap="register_account_guide" style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;height:42px;margin-bottom:15px;">
            <button type="button" data-exp-soc-plat="yt" title="YouTube" style="height:42px;padding:0;border-radius:11px;border:1.6px solid rgba(255,255,255,0.22);background:linear-gradient(145deg,#ff0033,#b91c1c);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;box-sizing:border-box;"><svg width="20" height="20" viewBox="0 0 24 24" fill="#fff"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/></svg></button>
            <button type="button" data-exp-soc-plat="fb" title="Facebook" style="height:42px;padding:0;border-radius:11px;border:1.6px solid rgba(255,255,255,0.22);background:linear-gradient(145deg,#1877f2,#0c5dc7);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;box-sizing:border-box;"><svg width="19" height="19" viewBox="0 0 24 24" fill="#fff"><path d="M15.12 5.32H17V2.14A26.11 26.11 0 0 0 14.26 2c-2.72 0-4.58 1.66-4.58 4.7v2.62H6.61v3.56h3.07V22h3.68v-9.12h3.06l.46-3.56h-3.52V6.95c0-1.05.29-1.63 1.76-1.63z"/></svg></button>
            <button type="button" data-exp-soc-plat="tt" title="TikTok" style="height:42px;padding:0;border-radius:11px;border:1.6px solid rgba(37,244,238,0.55);background:linear-gradient(145deg,#0f172a,#000000);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;box-sizing:border-box;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.3 0 .6.05.88.13V9.4a6.33 6.33 0 0 0-1-.08A6.34 6.34 0 0 0 3 15.66 6.34 6.34 0 0 0 9.34 22a6.34 6.34 0 0 0 6.34-6.34V9.05a8.16 8.16 0 0 0 4.76 1.52V7.12c-.29 0-.58-.15-.85-.43z" fill="#25F4EE" transform="translate(-0.7,-0.5)"/><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.3 0 .6.05.88.13V9.4a6.33 6.33 0 0 0-1-.08A6.34 6.34 0 0 0 3 15.66 6.34 6.34 0 0 0 9.34 22a6.34 6.34 0 0 0 6.34-6.34V9.05a8.16 8.16 0 0 0 4.76 1.52V7.12c-.29 0-.58-.15-.85-.43z" fill="#FE2C55" transform="translate(0.7,0.5)"/><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.3 0 .6.05.88.13V9.4a6.33 6.33 0 0 0-1-.08A6.34 6.34 0 0 0 3 15.66 6.34 6.34 0 0 0 9.34 22a6.34 6.34 0 0 0 6.34-6.34V9.05a8.16 8.16 0 0 0 4.76 1.52V7.12c-.29 0-.58-.15-.85-.43z" fill="#ffffff"/></svg></button>
            <button type="button" data-exp-soc-plat="ig" title="Instagram" style="height:42px;padding:0;border-radius:11px;border:1.6px solid rgba(255,255,255,0.25);background:radial-gradient(circle at 30% 107%,#fdf497 0%,#fdf497 5%,#fd5949 45%,#d6249f 60%,#285AEB 90%);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;box-sizing:border-box;"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></button>
        </div>
        
        <div id="plan-info" style="display:none; background:rgba(56,189,248,0.1); border:1px solid rgba(56,189,248,0.3); padding:10px; border-radius:10px; margin-bottom:15px; color:#38bdf8; font-weight:bold;">
            الباقة المختارة: <span id="plan-name-display">جاري التحميل...</span>
        </div>

        <!-- Step Indicators -->
        <div class="step-indicators">
            <div class="step-dot active" id="dot-1">1</div>
            <div class="step-dot" id="dot-2">2</div>
            <div class="step-dot" id="dot-3">3</div>
            <div class="step-dot" id="dot-4" style="font-size: 14px;">✉️</div>
        </div>

        <form autocomplete="off" onsubmit="event.preventDefault();">
            <div class="step active" id="step-1">
                <h3 style="margin-top:0; color:#38bdf8; text-align:right;">بيانات الشركة</h3>
                <div class="input-group">
                    <label for="company_name">🏢 اسم الشركة</label>
                    <input type="text" class="input-field step-1-input" id="company_name" placeholder="اكتب اسم الشركة (عربي أو إنجليزي)">
                </div>

                <div class="input-group" style="margin-bottom: 25px; text-align: right;">
                    <label style="position: static; font-size: 1rem; color: #0ea5e9; background: none; padding: 0; margin-bottom: 5px; display: block; pointer-events: auto;">
                        الرابط المخصص للشركة
                    </label>
                    <p style="color: #64748b; font-size: 0.85rem; margin-top: 0; margin-bottom: 10px; line-height: 1.4;">
                        (يجب أن يكون <span style="color: #f97316; font-weight: bold;">باللغة الإنجليزية</span> وبدون مسافات. هذا هو الرابط الفريد الذي ستدخل من خلاله أنت وموظفيك إلى النظام)
                    </p>
                    <div class="subdomain-group">
                        <input type="text" class="input-field step-1-input" id="subdomain" placeholder="مثال: alofoq" style="text-align:right;" oninput="this.value = this.value.toLowerCase().replace(/[^a-z0-9\-]/g, ''); debounceCheckUnique('subdomain', 'subdomain', 'هذا الرابط مستخدم مسبقاً، يرجى اختيار رابط آخر')">
                        <div class="subdomain-addon">.elsajana.com</div>
                    </div>
                </div>

                <button type="button" class="btn-submit" onclick="nextStep(2)">التالي ⬅️</button>
            </div>

            <!-- الخطوة 2: معلومات التواصل -->
            <div class="step" id="step-2">
                <h3 style="margin-top:0; color:#fff; text-align:right; font-size:1.3rem;">بيانات التواصل</h3>
                <p style="color:#94a3b8; text-align:right; font-size:0.9rem; margin-bottom:20px;">هذه البيانات ضرورية لكي نتمكن من التواصل معك</p>

                <div class="input-group">
                    <label for="owner_name">👤 الاسم الكامل لمالك الحساب</label>
                    <input type="text" class="input-field step-2-input" id="owner_name" placeholder="اكتب الاسم الكامل لمالك الحساب">
                </div>
                <div class="input-group">
                    <label for="owner_email">✉️ البريد الإلكتروني للإدارة</label>
                    <input type="email" class="input-field step-2-input" id="owner_email" placeholder="example@company.com">
                </div>
                <div class="input-group">
                    <label for="owner_phone">💬 رقم الواتساب لاستلام رمز التحقق (OTP)</label>
                    <div style="position: relative; display: flex; align-items: center;">
                        <input type="tel" class="input-field step-2-input" id="owner_phone" placeholder="مثال: 09xxxxxxxx أو 05xxxxxxxx" style="padding-left: 46px;">
                        <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); z-index: 15; pointer-events: none; display: flex; align-items: center;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="#25D366"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946C.06 5.348 5.397.01 12.008.01c3.202.001 6.212 1.246 8.477 3.514 2.266 2.268 3.507 5.28 3.505 8.484-.004 6.657-5.34 11.997-11.953 11.997-2.005-.001-3.973-.502-5.724-1.455L0 24zm6.59-4.846c1.6.95 3.188 1.449 4.625 1.451 5.436 0 9.86-4.418 9.863-9.848.002-2.63-1.019-5.101-2.874-6.958C16.405 1.982 13.926.96 11.3.96 5.86.96 1.436 5.38 1.433 10.81c-.001 1.564.417 3.09 1.21 4.453l-.994 3.63 3.733-.979zm11.433-5.234c-.22-.11-1.306-.644-1.506-.719-.2-.075-.346-.112-.492.11-.146.22-.566.719-.694.869-.128.15-.256.169-.476.059-.22-.11-.93-.343-1.77-1.093-.655-.584-1.096-1.305-1.225-1.525-.128-.22-.014-.339.096-.449.1-.1.22-.256.33-.385.11-.128.146-.22.22-.366.075-.147.037-.275-.018-.385-.056-.11-.492-1.186-.674-1.62-.177-.428-.355-.37-.492-.377-.127-.007-.273-.008-.42-.008-.146 0-.384.055-.585.275-.2.22-.766.75-.766 1.83 0 1.078.783 2.119.892 2.269.11.15 1.542 2.355 3.736 3.3.522.226.93.36 1.246.46.524.167 1.002.143 1.379.087.42-.063 1.306-.534 1.489-1.05.183-.515.183-.956.128-1.05-.055-.094-.2-.15-.42-.26z"/></svg>
                        </span>
                    </div>
                </div>
                <div class="input-group" style="margin-bottom: 24px;">
                    <label for="owner_phone2">📞 رقم هاتف إضافي (اختياري)</label>
                    <input type="tel" class="input-field step-2-input" id="owner_phone2" placeholder="رقم هاتف إضافي (اختياري)">
                </div>

                <div style="display:flex; gap:10px;">
                    <button type="button" class="btn-submit" style="background:#334155; color:white;" onclick="prevStep(1)">➡️ السابق</button>
                    <button type="button" class="btn-submit" onclick="nextStep(3)">التالي ⬅️</button>
                </div>
            </div>

            <!-- الخطوة 3: بيانات الحماية والتأمين -->
            <div class="step" id="step-3">
                <h3 style="margin-top:0; color:#fff; text-align:right; font-size:1.3rem;">بيانات الدخول والأمان</h3>
                <p style="color:#94a3b8; text-align:right; font-size:0.9rem; margin-bottom:20px;">يرجى حفظ هذه البيانات جيداً لتتمكن من الدخول لنظامك</p>

                <div class="input-group">
                    <label for="username">🛡️ اسم المستخدم (للدخول كمدير)</label>
                    <input type="text" class="input-field step-3-input" id="username" placeholder="اكتب اسم المستخدم للدخول" oninput="debounceCheckUnique('username', 'username', 'اسم المستخدم هذا غير متاح، يرجى اختيار اسم آخر')" onblur="checkUnique('username', 'username', 'اسم المستخدم هذا غير متاح، يرجى اختيار اسم آخر')" autocomplete="new-password">
                </div>

                <div class="input-group" style="margin-bottom: 10px;">
                    <label for="password">🔑 كلمة المرور</label>
                    <input type="password" class="input-field step-3-input" id="password" placeholder="أدخل كلمة مرور قوية" oninput="checkPasswordStrength(this.value)" autocomplete="new-password">
                    <div class="strength-bar-container" id="strength-bar">
                        <div class="strength-segment" id="seg-1"></div>
                        <div class="strength-segment" id="seg-2"></div>
                        <div class="strength-segment" id="seg-3"></div>
                        <div class="strength-segment" id="seg-4"></div>
                    </div>
                    <div class="strength-text" id="strength-text"></div>
                </div>

                <div class="input-group">
                    <label for="confirm_password">🔐 تأكيد كلمة المرور <span style="color: #ef4444;">*</span></label>
                    <input type="password" class="input-field" id="confirm_password" placeholder="أعد كتابة كلمة المرور للتأكيد" autocomplete="new-password">
                </div>

                <div class="input-group" id="receipt-group" style="display: none;">
                    <label for="receipt_file">📎 إشعار الدفع (اختياري)</label>
                    <input type="file" class="input-field" id="receipt_file" accept="image/*,.pdf" style="padding: 9px;">
                </div>

                <div style="display:flex; gap:10px;">
                    <button type="button" class="btn-submit" style="background:#334155; color:white;" onclick="prevStep(2)">➡️ السابق</button>
                    <button type="button" class="btn-submit" onclick="sendOtpAndGoToStep4()">التحقق وإرسال الكود ✉️</button>
                </div>
            </div>

            <div class="step" id="step-4">
                <h3 style="margin-top:0; color:#10b981; display: flex; align-items: center; justify-content: center; gap: 10px; font-size: 1.4rem;" id="otp-header">
                    <span id="otp-header-icon" style="display: flex; align-items: center;"></span>
                    <span id="otp-header-text">تأكيد البريد الإلكتروني</span>
                </h3>
                <p id="otp-description" style="font-size: 1.05rem; font-weight: bold; margin-bottom: 20px; line-height: 1.6; font-family: Tajawal, sans-serif; text-shadow: 0 1px 3px rgba(0,0,0,0.3);">
                    أرسلنا رمز تحقق (OTP) مكون من 6 أرقام إلى بريدك الإلكتروني.
                </p>
                
                <!-- Count-down Timer -->
                <div id="otp-timer-container" style="margin-top: 5px; margin-bottom: 20px; font-size: 0.95rem; color: #f43f5e; font-weight: bold; display: flex; align-items: center; justify-content: center; gap: 8px; font-family: Tajawal, sans-serif;">
                    <span>⏳ تنتهي صلاحية الرمز خلال:</span>
                    <span id="otp-timer" style="background: rgba(244,63,94,0.15); padding: 4px 8px; border-radius: 6px; font-size: 1.1rem; letter-spacing: 1px; border: 1px solid rgba(244,63,94,0.2);">10:00</span>
                </div>
                <div style="direction: ltr; display: flex; justify-content: center; gap: 10px; margin-bottom: 25px;">
                    <input type="text" class="otp-digit" id="otp-1" maxlength="1" pattern="[0-9]" inputmode="numeric" required style="width: 48px; height: 52px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); color: #fff; text-align: center; font-size: 1.5rem; font-weight: bold; transition: all 0.2s ease; outline: none; font-family: Tajawal;">
                    <input type="text" class="otp-digit" id="otp-2" maxlength="1" pattern="[0-9]" inputmode="numeric" required style="width: 48px; height: 52px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); color: #fff; text-align: center; font-size: 1.5rem; font-weight: bold; transition: all 0.2s ease; outline: none; font-family: Tajawal;">
                    <input type="text" class="otp-digit" id="otp-3" maxlength="1" pattern="[0-9]" inputmode="numeric" required style="width: 48px; height: 52px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); color: #fff; text-align: center; font-size: 1.5rem; font-weight: bold; transition: all 0.2s ease; outline: none; font-family: Tajawal;">
                    <input type="text" class="otp-digit" id="otp-4" maxlength="1" pattern="[0-9]" inputmode="numeric" required style="width: 48px; height: 52px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); color: #fff; text-align: center; font-size: 1.5rem; font-weight: bold; transition: all 0.2s ease; outline: none; font-family: Tajawal;">
                    <input type="text" class="otp-digit" id="otp-5" maxlength="1" pattern="[0-9]" inputmode="numeric" required style="width: 48px; height: 52px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); color: #fff; text-align: center; font-size: 1.5rem; font-weight: bold; transition: all 0.2s ease; outline: none; font-family: Tajawal;">
                    <input type="text" class="otp-digit" id="otp-6" maxlength="1" pattern="[0-9]" inputmode="numeric" required style="width: 48px; height: 52px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); color: #fff; text-align: center; font-size: 1.5rem; font-weight: bold; transition: all 0.2s ease; outline: none; font-family: Tajawal;">
                </div>
                <div style="display:flex; gap:10px;">
                    <button type="button" class="btn-submit" style="background:#334155; color:white;" onclick="prevStep(3)">➡️ تعديل البيانات</button>
                    <button type="button" class="btn-submit" onclick="handleRegister()">تأكيد وإنشاء الحساب 🚀</button>
                </div>
            </div>
        </form>
        <a data-href="login.php" onclick="window.location.href='login.php'" class="link">لديك حساب بالفعل؟ تسجيل الدخول</a>
    </div>

    <!-- Custom Modal -->
    <div class="custom-modal-overlay" id="custom-modal">
        <div class="custom-modal">
            <div class="custom-modal-icon" id="modal-icon">✅</div>
            <div class="custom-modal-title" id="modal-title">نجاح</div>
            <div class="custom-modal-message" id="modal-message">تمت العملية بنجاح.</div>
            
            <a href="javascript:void(0)" onclick="showInquiryForm()" class="whatsapp-btn" id="modal-whatsapp" style="display:none;">
                <span class="whatsapp-icon">💬</span>
                للاستفسار: 0912385958
            </a>
            
            <!-- Inline Inquiry Form Container -->
            <div id="modal-inquiry-container" style="display:none; margin-top: 15px; text-align: right; width: 100%;">
                <label style="color: #fff; font-size: 0.95rem; font-weight: bold; display: block; margin-bottom: 8px; font-family: Tajawal;">اكتب استفسارك هنا للدعم الفني:</label>
                <textarea id="inquiry-message" style="width: 100%; height: 90px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.15); background: rgba(0,0,0,0.3); color: #fff; padding: 12px; font-family: Tajawal; font-size: 0.9rem; resize: none; box-sizing: border-box; outline: none; transition: border 0.3s ease; line-height: 1.5;" placeholder="اكتب استفسارك بالتفصيل..."></textarea>
                <div style="display: flex; gap: 8px; margin-top: 12px; direction: rtl;">
                    <button class="modal-action-btn" style="background:#334155; margin:0; flex: 1;" onclick="hideInquiryForm()">تراجع</button>
                    <button class="modal-action-btn" style="background: linear-gradient(135deg, #10b981, #059669); margin:0; flex: 2; box-shadow: 0 4px 12px rgba(16,185,129,0.25);" onclick="submitInquiryForm()">إرسال الاستفسار 💬</button>
                </div>
            </div>
            
            <button class="modal-action-btn" id="modal-action-btn" onclick="closeModal()">حسناً</button>
        </div>
    </div>

    <!-- Verification Channel Selection Modal -->
    <div class="custom-modal-overlay" id="otp-channel-modal">
        <div class="custom-modal" style="max-width: 400px; text-align: center; padding: 25px;">
            <h3 style="color: #fff; margin-top: 0; margin-bottom: 10px; font-size: 1.3rem;">طريقة استلام الرمز (OTP)</h3>
            <p style="color: #94a3b8; font-size: 0.9rem; margin-bottom: 25px; line-height: 1.5; text-align: center;">
                اختر طريقة استلام رمز التحقق لتأكيد حسابك:
            </p>
            
            <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 15px;">
                <button type="button" onclick="requestOtpViaChannel('whatsapp')" class="modal-action-btn" style="background: linear-gradient(135deg, #10b981, #059669); border: none; box-shadow: 0 4px 12px rgba(16,185,129,0.3); display: flex; align-items: center; justify-content: center; gap: 10px; padding: 12px; font-weight: bold; color: #fff; border-radius: 8px; cursor: pointer; font-family: Tajawal;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="#fff"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946C.06 5.348 5.397.01 12.008.01c3.202.001 6.212 1.246 8.477 3.514 2.266 2.268 3.507 5.28 3.505 8.484-.004 6.657-5.34 11.997-11.953 11.997-2.005-.001-3.973-.502-5.724-1.455L0 24zm6.59-4.846c1.6.95 3.188 1.449 4.625 1.451 5.436 0 9.86-4.418 9.863-9.848.002-2.63-1.019-5.101-2.874-6.958C16.405 1.982 13.926.96 11.3.96 5.86.96 1.436 5.38 1.433 10.81c-.001 1.564.417 3.09 1.21 4.453l-.994 3.63 3.733-.979zm11.433-5.234c-.22-.11-1.306-.644-1.506-.719-.2-.075-.346-.112-.492.11-.146.22-.566.719-.694.869-.128.15-.256.169-.476.059-.22-.11-.93-.343-1.77-1.093-.655-.584-1.096-1.305-1.225-1.525-.128-.22-.014-.339.096-.449.1-.1.22-.256.33-.385.11-.128.146-.22.22-.366.075-.147.037-.275-.018-.385-.056-.11-.492-1.186-.674-1.62-.177-.428-.355-.37-.492-.377-.127-.007-.273-.008-.42-.008-.146 0-.384.055-.585.275-.2.22-.766.75-.766 1.83 0 1.078.783 2.119.892 2.269.11.15 1.542 2.355 3.736 3.3.522.226.93.36 1.246.46.524.167 1.002.143 1.379.087.42-.063 1.306-.534 1.489-1.05.183-.515.183-.956.128-1.05-.055-.094-.2-.15-.42-.26z"/></svg>
                    <span>عبر الواتساب</span>
                </button>
                <button type="button" id="otp-btn-sms" onclick="requestOtpViaChannel('sms')" class="modal-action-btn" style="display: none; background: linear-gradient(135deg, #f59e0b, #d97706); border: none; box-shadow: 0 4px 12px rgba(245,158,11,0.3); align-items: center; justify-content: center; gap: 10px; padding: 12px; font-weight: bold; color: #fff; border-radius: 8px; cursor: pointer; font-family: Tajawal;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#fff" viewBox="0 0 16 16"><path d="M2 2a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2.5a1 1 0 0 1 .8.4l1.9 2.533a1 1 0 0 0 1.6 0l1.9-2.533a1 1 0 0 1 .8-.4H14a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2zM3.5 5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1 0-1m0 2.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1 0-1m0 2.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1 0-1"/></svg>
                    <span>عبر رسالة نصية (SMS)</span>
                </button>
                <button type="button" onclick="requestOtpViaChannel('email')" class="modal-action-btn" style="background: linear-gradient(135deg, #3b82f6, #2563eb); border: none; box-shadow: 0 4px 12px rgba(37,99,235,0.3); display: flex; align-items: center; justify-content: center; gap: 10px; padding: 12px; font-weight: bold; color: #fff; border-radius: 8px; cursor: pointer; font-family: Tajawal;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-envelope-fill" viewBox="0 0 16 16"><path d="M.05 3.555A2 2 0 0 1 2 2h12a2 2 0 0 1 1.95 1.555L8 8.414zM0 4.697v7.104l5.803-3.558zM6.761 8.83l-6.57 4.027A2 2 0 0 0 2 14h12a2 2 0 0 0 1.808-1.144l-6.57-4.027L8 9.586zm5.436-.56L16 11.801V4.697z"/></svg>
                    <span>عبر البريد الإلكتروني</span>
                </button>
            </div>
            <button type="button" onclick="closeOtpChannelModal()" class="modal-action-btn" style="background: #334155; margin-top: 10px; width: 100%; padding: 10px; border-radius: 8px; cursor: pointer; font-family: Tajawal;">إلغاء</button>
        </div>
    </div>

    <script defer src="js/api.js"></script>
    <script>
        try {
            if (!localStorage.getItem('saytara_sw_flush_v95')) {
                localStorage.setItem('saytara_sw_flush_v95', '1');
                if ('caches' in window) caches.keys().then(ks => ks.forEach(k => { if (k !== 'saytara-sovereign-v2027-12-01-clean-v95') caches.delete(k); })).catch(()=>{});
                if ('serviceWorker' in navigator) navigator.serviceWorker.getRegistrations().then(rs => rs.forEach(r => r.update())).catch(()=>{});
            }
        } catch(_) {}
        const urlParams = new URLSearchParams(window.location.search);
        let selectedPlanId = urlParams.get('plan');

        async function loadPlanInfo() {
            try {
                const r = await fetch('api_index.php?r=public&_=' + Date.now());
                const data = await r.json();
                if(data.plans) {
                    const activePlans = data.plans.filter(p => p.status !== 'suspended');
                    window.allPlans = activePlans;
                    if (selectedPlanId) {
                        const p = activePlans.find(x => x.id == selectedPlanId);
                        if(p) {
                            document.getElementById('plan-name-display').innerText = p.name;
                            const isTrial = p.isTrial || p.name.includes('تجريب');
                            if (!isTrial) document.getElementById('receipt-group').style.display = 'block';
                            else document.getElementById('receipt-group').style.display = 'none';
                        }
                    } else {
                        // Create a dropdown if no plan was selected
                        let selectHTML = '<select id="manual-plan-select" class="input-field" onchange="changeManualPlan(this.value)" style="margin-top:10px; padding:5px;">';
                        selectHTML += '<option value="">-- يرجى اختيار الباقة --</option>';
                        activePlans.forEach(plan => {
                            selectHTML += `<option value="${plan.id}">${plan.name} - ${plan.price}$</option>`;
                        });
                        selectHTML += '</select>';
                        document.getElementById('plan-name-display').innerHTML = selectHTML;
                    }
                }
            } catch (e) {
                document.getElementById('plan-name-display').innerHTML = '<span style="color:#ef4444;">حدث خطأ في تحميل الباقة. يرجى تحديث الصفحة.</span>';
                document.getElementById('receipt-group').style.display = 'block'; // Fallback to show it just in case
            }
        }
        
        window.changeManualPlan = function(val) {
            selectedPlanId = val;
            if(!val) {
                document.getElementById('receipt-group').style.display = 'none';
                return;
            }
            const p = window.allPlans.find(x => x.id == val);
            if(p) {
                const isTrial = p.isTrial || p.name.includes('تجريب');
                if (!isTrial) document.getElementById('receipt-group').style.display = 'block';
                else document.getElementById('receipt-group').style.display = 'none';
            }
        };

        // Always show plan-info block to either show selected plan or the dropdown
        document.getElementById('plan-info').style.display = 'block';
        loadPlanInfo();

        function checkPasswordStrength(val) {
            let strength = 0;
            if(val.length > 5) strength += 1;
            if(val.match(/[a-z]+/)) strength += 1;
            if(val.match(/[0-9]+/)) strength += 1;
            if(val.match(/[$@#&!]+/)) strength += 1;
            
            for(let i=1; i<=4; i++) document.getElementById('seg-'+i).style.background = 'transparent';
            
            let color = ''; let text = '';
            if(strength === 1) { color = '#ef4444'; text = 'ضعيفة'; }
            else if(strength === 2) { color = '#eab308'; text = 'متوسطة'; }
            else if(strength === 3) { color = '#3b82f6'; text = 'جيدة'; }
            else if(strength === 4) { color = '#22c55e'; text = 'قوية'; }
            else { text = ''; }
            
            for(let i=1; i<=strength; i++) document.getElementById('seg-'+i).style.background = color;
            document.getElementById('strength-text').innerText = text;
            document.getElementById('strength-text').style.color = color;
        }

        async function nextStep(step) {
            if (step === 2) {
                if (!document.getElementById('company_name').value || !document.getElementById('subdomain').value) {
                    showModal('error', 'نقص البيانات', 'يرجى إدخال اسم الشركة والرابط المخصص');
                    return;
                }
                
                const subdomain = document.getElementById('subdomain').value.trim();
                const subReg = /^[a-z0-9][a-z0-9\-]{1,18}[a-z0-9]$/;
                if (!subReg.test(subdomain)) {
                    showModal('error', 'خطأ في الرابط المخصص', 'الرابط المخصص يجب أن يكون بين 3 و 20 حرفاً، يحتوي على أحرف صغيرة وأرقام فقط، ولا يبدأ أو ينتهي بشرطة');
                    return;
                }
                
                document.querySelector('#step-1 .btn-submit').innerText = 'جاري التحقق...';
                const isSubUnique = await checkUnique('subdomain', 'subdomain', 'هذا الرابط مستخدم مسبقاً، يرجى اختيار رابط آخر');
                document.querySelector('#step-1 .btn-submit').innerText = 'التالي ⬅️';
                if (!isSubUnique) {
                    showModal('error', 'الرابط محجوز', 'الرابط المخصص الذي أدخلته محجوز لشركة أخرى. يرجى كتابة رابط مختلف.');
                    return;
                }
            } else if (step === 3) {
                if (!document.getElementById('owner_name').value || !document.getElementById('owner_phone').value || !document.getElementById('owner_email').value) {
                    showModal('error', 'نقص البيانات', 'يرجى إكمال بيانات التواصل الأساسية');
                    return;
                }
                // Strict Tenant Isolation: Same phone/WhatsApp/email can own multiple independent companies
            }
            
            document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));
            document.querySelectorAll('.step-dot').forEach(d => d.classList.remove('active'));
            
            document.getElementById('step-' + step).classList.add('active');
            for(let i=1; i<=step; i++) {
                if(document.getElementById('dot-' + i)) document.getElementById('dot-' + i).classList.add('active');
            }
            
            if (step === 4) {
                for (let i = 1; i <= 6; i++) {
                    const el = document.getElementById(`otp-${i}`);
                    if (el) el.value = '';
                }
                setTimeout(() => {
                    const firstInput = document.getElementById('otp-1');
                    if (firstInput) firstInput.focus();
                }, 100);
            }
        }

        function prevStep(step) {
            if (step === 3) {
                clearInterval(otpInterval);
            }
            document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));
            document.querySelectorAll('.step-dot').forEach(d => d.classList.remove('active'));
            
            document.getElementById('step-' + step).classList.add('active');
            for(let i=1; i<=step; i++) {
                if(document.getElementById('dot-' + i)) document.getElementById('dot-' + i).classList.add('active');
            }
        }

        async function sendOtpAndGoToStep4() {
            const p1 = document.getElementById('password').value;
            const p2 = document.getElementById('confirm_password').value;
            if (!document.getElementById('username').value || !p1) {
                showModal('error', 'نقص البيانات', 'يرجى إدخال اسم المستخدم وكلمة المرور');
                return;
            }
            if(p1 !== p2) {
                showModal('error', 'خطأ', 'كلمة المرور غير متطابقة');
                return;
            }
            
            // Re-verify uniqueness strictly for subdomain & login username only (phone/email are tenant-independent)
            const uSub = await checkUnique('subdomain', 'subdomain', '');
            const uUser = await checkUnique('username', 'username', '');
            if(!uSub || !uUser) {
                showModal('error', 'خطأ', 'يرجى تصحيح الأخطاء (النطاق أو اسم المستخدم مكرر)');
                return;
            }
            
            // Check live SaaS Admin OTP toggle & SMS gateway status before opening OTP modal
            let otpRequired = true;
            let smsOtpEnabled = false;
            try {
                const cfgRes = await fetch('api_index.php?r=public&a=registration-config');
                const cfgData = await cfgRes.json();
                if (cfgData && cfgData.otp_enabled === false) otpRequired = false;
                if (cfgData && cfgData.sms_otp_enabled === true) smsOtpEnabled = true;
            } catch (eCfg) {}

            if (!otpRequired) {
                await handleRegister(true);
                return;
            }

            const smsBtn = document.getElementById('otp-btn-sms');
            if (smsBtn) smsBtn.style.display = smsOtpEnabled ? 'flex' : 'none';
            
            // Show the channel selection modal
            document.getElementById('otp-channel-modal').classList.add('active');
        }

        function closeOtpChannelModal() {
            document.getElementById('otp-channel-modal').classList.remove('active');
        }

        async function requestOtpViaChannel(channel) {
            closeOtpChannelModal();
            
            const btn = document.querySelector('#step-3 .btn-submit:nth-child(2)');
            const originalText = btn.innerText;
            btn.innerText = 'جاري الإرسال...';
            btn.disabled = true;
            
            // transition to step 4 immediately
            const headerIcon = document.getElementById('otp-header-icon');
            const headerText = document.getElementById('otp-header-text');
            const otpDesc = document.getElementById('otp-description');
            
            if (channel === 'whatsapp') {
                if (headerIcon) {
                    headerIcon.innerHTML = `
                        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="#10b981" style="display: block;">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946C.06 5.348 5.397.01 12.008.01c3.202.001 6.212 1.246 8.477 3.514 2.266 2.268 3.507 5.28 3.505 8.484-.004 6.657-5.34 11.997-11.953 11.997-2.005-.001-3.973-.502-5.724-1.455L0 24zm6.59-4.846c1.6.95 3.188 1.449 4.625 1.451 5.436 0 9.86-4.418 9.863-9.848.002-2.63-1.019-5.101-2.874-6.958C16.405 1.982 13.926.96 11.3.96 5.86.96 1.436 5.38 1.433 10.81c-.001 1.564.417 3.09 1.21 4.453l-.994 3.63 3.733-.979zm11.433-5.234c-.22-.11-1.306-.644-1.506-.719-.2-.075-.346-.112-.492.11-.146.22-.566.719-.694.869-.128.15-.256.169-.476.059-.22-.11-.93-.343-1.77-1.093-.655-.584-1.096-1.305-1.225-1.525-.128-.22-.014-.339.096-.449.1-.1.22-.256.33-.385.11-.128.146-.22.22-.366.075-.147.037-.275-.018-.385-.056-.11-.492-1.186-.674-1.62-.177-.428-.355-.37-.492-.377-.127-.007-.273-.008-.42-.008-.146 0-.384.055-.585.275-.2.22-.766.75-.766 1.83 0 1.078.783 2.119.892 2.269.11.15 1.542 2.355 3.736 3.3.522.226.93.36 1.246.46.524.167 1.002.143 1.379.087.42-.063 1.306-.534 1.489-1.05.183-.515.183-.956.128-1.05-.055-.094-.2-.15-.42-.26z"/>
                        </svg>`;
                }
                if (headerText) {
                    headerText.innerText = 'تأكيد حساب الواتساب';
                    headerText.parentElement.style.color = '#10b981';
                }
                if (otpDesc) {
                    otpDesc.innerText = `أرسلنا رمز تحقق (OTP) مكون من 6 أرقام إلى حساب الواتساب الخاص بك: ${document.getElementById('owner_phone').value}`;
                    otpDesc.style.color = '#10b981';
                }
            } else if (channel === 'sms') {
                if (headerIcon) {
                    headerIcon.innerHTML = `
                        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="#f59e0b" viewBox="0 0 16 16" style="display: block;">
                            <path d="M2 2a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2.5a1 1 0 0 1 .8.4l1.9 2.533a1 1 0 0 0 1.6 0l1.9-2.533a1 1 0 0 1 .8-.4H14a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2zM3.5 5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1 0-1m0 2.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1 0-1m0 2.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1 0-1"/>
                        </svg>`;
                }
                if (headerText) {
                    headerText.innerText = 'تأكيد رقم الهاتف (SMS)';
                    headerText.parentElement.style.color = '#f59e0b';
                }
                if (otpDesc) {
                    otpDesc.innerText = `أرسلنا رمز تحقق (OTP) مكون من 6 أرقام عبر رسالة نصية (SMS) إلى: ${document.getElementById('owner_phone').value}`;
                    otpDesc.style.color = '#fbbf24';
                }
            } else {
                if (headerIcon) {
                    headerIcon.innerHTML = `
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="#3b82f6" class="bi bi-envelope-fill" viewBox="0 0 16 16" style="display: block;">
                            <path d="M.05 3.555A2 2 0 0 1 2 2h12a2 2 0 0 1 1.95 1.555L8 8.414zM0 4.697v7.104l5.803-3.558zM6.761 8.83l-6.57 4.027A2 2 0 0 0 2 14h12a2 2 0 0 0 1.808-1.144l-6.57-4.027L8 9.586zm5.436-.56L16 11.801V4.697z"/>
                        </svg>`;
                }
                if (headerText) {
                    headerText.innerText = 'تأكيد البريد الإلكتروني';
                    headerText.parentElement.style.color = '#38bdf8';
                }
                if (otpDesc) {
                    otpDesc.innerText = `أرسلنا رمز تحقق (OTP) مكون من 6 أرقام إلى بريدك الإلكتروني: ${document.getElementById('owner_email').value}`;
                    otpDesc.style.color = '#38bdf8';
                }
            }
            
            nextStep(4);
            startOtpCountdown();
            
            try {
                let localSmtpConfig = null;
                try {
                    for (let i = 0; i < localStorage.length; i++) {
                        const k = localStorage.key(i);
                        if (k && k.includes('erp_settings_v1')) {
                            const parsed = JSON.parse(localStorage.getItem(k) || '{}');
                            if (parsed && parsed.smtpServer && parsed.smtpUser && parsed.smtpPass) {
                                localSmtpConfig = {
                                    smtpServer: parsed.smtpServer,
                                    smtpPort: parsed.smtpPort || '587',
                                    smtpUser: parsed.smtpUser,
                                    smtpPass: parsed.smtpPass,
                                    backupEmail: parsed.backupEmail || ''
                                };
                                break;
                            }
                        }
                    }
                } catch (e) {}

                const fetchOtpOnce = async () => {
                    const ctrl = new AbortController();
                    const tid = setTimeout(() => ctrl.abort(), 25000);
                    try {
                        const r = await fetch('api_index.php?r=public&a=send-otp', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({ 
                                email: document.getElementById('owner_email').value,
                                phone: document.getElementById('owner_phone').value,
                                channel: channel,
                                smtp_config: localSmtpConfig
                            }),
                            signal: ctrl.signal
                        });
                        return await r.json();
                    } finally { clearTimeout(tid); }
                };
                let data;
                try { data = await fetchOtpOnce(); }
                catch (firstNetErr) { data = await fetchOtpOnce(); }
                window._pendingApprovalToken = '';
                document.querySelectorAll('.otp-digit').forEach(inp => { inp.disabled = false; inp.style.opacity = ''; });
                if(data.success) {
                    if (data.channel_used === 'pending_approval' && data.pending_token) {
                        window._pendingApprovalToken = data.pending_token;
                        if (headerText) {
                            headerText.innerText = 'طلب إنشاء منشأة (مراجعة أمنية)';
                            headerText.parentElement.style.color = '#f59e0b';
                        }
                        if (otpDesc) {
                            otpDesc.innerHTML = '🛡️ تعذر التسليم الفوري عبر الواتساب والبريد حالياً؛ حفاظاً على أمان حسابك سيُنشأ الطلب بحالة <strong style="color:#fbbf24;">معلّق للمراجعة</strong> حتى توافق عليه الإدارة. اضغط <strong>تأكيد وإنشاء الحساب</strong> للمتابعة.';
                            otpDesc.style.color = '#fbbf24';
                        }
                        document.querySelectorAll('.otp-digit').forEach(inp => { inp.value = '•'; inp.disabled = true; inp.style.opacity = '0.45'; });
                    } else if (data.auto_failover && otpDesc) {
                        if (data.channel_used === 'email') {
                            otpDesc.innerText = `تم التحويل التلقائي وإرسال رمز التحقق (6 أرقام) إلى بريدك الإلكتروني: ${document.getElementById('owner_email').value}`;
                            otpDesc.style.color = '#38bdf8';
                        } else if (data.channel_used === 'whatsapp') {
                            otpDesc.innerText = `تم التحويل التلقائي وإرسال رمز التحقق (6 أرقام) إلى واتساب: ${document.getElementById('owner_phone').value}`;
                            otpDesc.style.color = '#10b981';
                        } else if (data.channel_used === 'sms') {
                            otpDesc.innerText = `تم التحويل التلقائي وإرسال رمز التحقق (6 أرقام) عبر رسالة نصية (SMS) إلى: ${document.getElementById('owner_phone').value}`;
                            otpDesc.style.color = '#fbbf24';
                        }
                    }
                } else {
                    showModal('error', 'فشل الإرسال', data.error || 'حدث خطأ أثناء إرسال الرمز');
                    prevStep(3);
                }
            } catch (e) {
                showModal('error', 'خطأ في الاتصال', 'يرجى المحاولة مرة أخرى');
                prevStep(3);
            } finally {
                btn.innerText = originalText;
                btn.disabled = false;
            }
        }

        // Setup OTP auto-tabbing, Arabic/Persian digit normalization, and paste events
        document.addEventListener('DOMContentLoaded', () => {
            const normDigits = s => String(s || '').replace(/[٠-٩]/g, d => String(d.charCodeAt(0) - 0x0660)).replace(/[۰-۹]/g, d => String(d.charCodeAt(0) - 0x06F0)).replace(/\D/g, '');
            const inputs = document.querySelectorAll('.otp-digit');
            inputs.forEach((input, index) => {
                input.addEventListener('input', (e) => {
                    const cleaned = normDigits(e.target.value);
                    if (!cleaned) { e.target.value = ''; return; }
                    if (cleaned.length > 1) {
                        cleaned.slice(0, 6).split('').forEach((ch, i) => { if (inputs[i]) inputs[i].value = ch; });
                        inputs[Math.min(5, cleaned.length - 1)].focus();
                        return;
                    }
                    e.target.value = cleaned;
                    if (index < inputs.length - 1) inputs[index + 1].focus();
                });
                
                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace') {
                        if (e.target.value === '' && index > 0) {
                            inputs[index - 1].focus();
                            inputs[index - 1].value = '';
                        } else {
                            e.target.value = '';
                        }
                    }
                });
                
                input.addEventListener('paste', (e) => {
                    e.preventDefault();
                    const pasteData = normDigits(e.clipboardData.getData('text').trim());
                    if (/^\d{6}$/.test(pasteData)) {
                        inputs.forEach((inp, i) => { inp.value = pasteData[i]; });
                        inputs[5].focus();
                    }
                });
            });
        });

        const checkTimeouts = {};
        function debounceCheckUnique(fieldId, fieldType, errorMsg) {
            clearTimeout(checkTimeouts[fieldId]);
            checkTimeouts[fieldId] = setTimeout(() => {
                checkUnique(fieldId, fieldType, errorMsg);
            }, 450); // 450ms delay
        }

        async function checkUnique(fieldId, fieldType, errorMsg) {
            const el = document.getElementById(fieldId);
            
            // دائماً احذف رسالة الخطأ السابقة (إن وجدت) قبل البدء بفحص جديد
            const existingError = document.getElementById('error-' + fieldId);
            if (existingError) {
                existingError.remove();
            }

            if (!el || !el.value.trim()) {
                if (el) {
                    el.style.borderColor = '#334155';
                    el.style.backgroundColor = '';
                }
                return true;
            }
            
            // Local format checks for subdomain
            if (fieldId === 'subdomain') {
                const subVal = el.value.trim();
                const subReg = /^[a-z0-9][a-z0-9\-]{1,18}[a-z0-9]$/;
                if (!subReg.test(subVal)) {
                    el.style.borderColor = '#ef4444';
                    el.style.backgroundColor = 'rgba(239, 68, 68, 0.15)';
                    const err = document.createElement('div');
                    err.id = 'error-' + fieldId;
                    err.style.color = '#ef4444';
                    err.style.fontWeight = 'bold';
                    err.style.fontSize = '0.85rem';
                    err.style.marginTop = '5px';
                    err.style.textAlign = 'right';
                    err.innerText = 'الرابط المخصص يجب أن يكون بين 3 و 20 حرفاً، يحتوي على أحرف صغيرة وأرقام فقط، ولا يبدأ أو ينتهي بشرطة';
                    
                    el.parentElement.parentElement.appendChild(err);
                    return false;
                }
            }
            
            try {
                const res = await fetch(`api_index.php?r=public&a=check-unique&field=${fieldType}&value=${encodeURIComponent(el.value.trim())}`);
                const data = await res.json();
                
                // للحماية الإضافية، تأكد من إزالة أي رسالة خطأ ظهرت أثناء الانتظار
                const doubleCheckError = document.getElementById('error-' + fieldId);
                if (doubleCheckError) {
                    doubleCheckError.remove();
                }

                if (data.exists) {
                    el.style.borderColor = '#ef4444';
                    el.style.backgroundColor = 'rgba(239, 68, 68, 0.15)'; // خلفية حمراء داكنة شفافة تناسب الثيم المظلم
                    const err = document.createElement('div');
                    err.id = 'error-' + fieldId;
                    err.style.color = '#ef4444';
                    err.style.fontWeight = 'bold';
                    err.style.fontSize = '0.85rem';
                    err.style.marginTop = '5px';
                    err.style.textAlign = 'right';
                    err.innerText = errorMsg;
                    
                    if (fieldId === 'subdomain') {
                        el.parentElement.parentElement.appendChild(err);
                    } else {
                        el.parentElement.appendChild(err);
                    }
                    
                    return false;
                } else {
                    el.style.borderColor = '#22c55e';
                    el.style.backgroundColor = '';
                    return true;
                }
            } catch (e) {
                console.error("Uniqueness check failed", e);
                return true;
            }
        }

        function getOtpValue() {
            let code = '';
            for (let i = 1; i <= 6; i++) {
                const el = document.getElementById(`otp-${i}`);
                if (el) code += el.value.trim();
            }
            return code.replace(/[٠-٩]/g, d => String(d.charCodeAt(0) - 0x0660)).replace(/[۰-۹]/g, d => String(d.charCodeAt(0) - 0x06F0)).replace(/\D/g, '');
        }

        let otpInterval;
        function startOtpCountdown() {
            clearInterval(otpInterval);
            let duration = 900; // 15 minutes in seconds
            const timerDisplay = document.getElementById('otp-timer');
            
            function updateTimer() {
                let minutes = Math.floor(duration / 60);
                let seconds = duration % 60;
                
                minutes = minutes < 10 ? '0' + minutes : minutes;
                seconds = seconds < 10 ? '0' + seconds : seconds;
                
                if (timerDisplay) {
                    timerDisplay.innerText = `${minutes}:${seconds}`;
                }
                
                if (duration <= 0) {
                    clearInterval(otpInterval);
                    if (timerDisplay) {
                        timerDisplay.innerText = 'منتهي الصلاحية ❌';
                    }
                    showModal('error', 'انتهت صلاحية الرمز', 'انتهت صلاحية رمز التحقق. يرجى العودة للخلف وإعادة إرسال رمز جديد.');
                }
                duration--;
            }
            
            updateTimer();
            otpInterval = setInterval(updateTimer, 1000);
        }

        async function handleRegister(skipOtpBypass = false) {
            const company_name = document.getElementById('company_name').value;
            const subdomain = document.getElementById('subdomain').value;
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            const owner_name = document.getElementById('owner_name').value;
            const owner_phone = document.getElementById('owner_phone').value;
            const owner_email = document.getElementById('owner_email').value;
            const owner_phone2 = document.getElementById('owner_phone2') ? document.getElementById('owner_phone2').value : '';
            const hp_field = document.getElementById('hp_field') ? document.getElementById('hp_field').value : '';
            const otp = skipOtpBypass ? '' : getOtpValue();
            const pending_token = skipOtpBypass ? '' : (window._pendingApprovalToken || '');

            if(!skipOtpBypass && !pending_token && otp.length < 6) {
                showModal('error', 'نقص البيانات', 'يرجى إدخال رمز التحقق كاملاً (6 أرقام)');
                return;
            }

            const btnSubmit = skipOtpBypass
                ? document.querySelector('#step-3 .btn-submit:nth-child(2)')
                : document.querySelector('#step-4 .btn-submit:nth-child(2)');
            const prevBtnText = btnSubmit ? btnSubmit.innerHTML : 'تأكيد وإنشاء الحساب 🚀';
            if (btnSubmit) {
                btnSubmit.innerHTML = 'جاري الإنشاء... 🚀';
                btnSubmit.disabled = true;
            }

            // قراءة الإشعار كـ Base64
            let receipt_base64 = null;
            const fileInput = document.getElementById('receipt_file');
            if (fileInput && fileInput.files.length > 0) {
                const file = fileInput.files[0];
                receipt_base64 = await new Promise((resolve) => {
                    const reader = new FileReader();
                    reader.onload = (e) => resolve(e.target.result);
                    reader.readAsDataURL(file);
                });
            }

            try {
                const res = await apiFetch('?r=auth&a=register', 'POST', {
                    company_name, subdomain, username, password, owner_name, owner_phone, owner_phone2, owner_email, plan_id: selectedPlanId, receipt_base64, hp_field, otp, pending_token
                });

                if(res.success) {
                    if (selectedPlanId && res.tenant_id) {
                        localStorage.setItem('tenant_plan_' + res.tenant_id, selectedPlanId);
                    }
                    const isLocalHostEnv = (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1');
                    const targetSubdomainUrl = isLocalHostEnv
                        ? `${window.location.origin}${window.location.pathname.replace(/register\.php.*$/i, 'login.php')}?tenant=${encodeURIComponent(subdomain)}`
                        : `https://${subdomain}.elsajana.com/login.php`;
                    let regRemSecs = 900;
                    const successMsg = `
                        <div style="font-size: 0.92rem; line-height: 1.5; margin-bottom: 10px;">
                            تم إنشاء حساب شركتك بنجاح على الرابط المخصص الاحترافي:<br>
                            <span style="color: #38bdf8; font-weight: bold; word-break: break-all;">${targetSubdomainUrl}</span>
                        </div>
                        <div id="reg-prov-card" style="color: #fbbf24; background: rgba(245, 158, 11, 0.12); border: 1.5px solid rgba(251, 191, 36, 0.45); padding: 12px 15px; border-radius: 14px; font-weight: 800; font-size: 0.86rem; line-height: 1.55; margin-top: 6px; box-shadow: 0 6px 18px rgba(245, 158, 11, 0.16); text-align:center;">
                            <style>.reg-sov-btn{padding:6px 13px;border-radius:999px;font-size:0.86rem;font-weight:900;font-family:inherit;cursor:pointer;transition:transform .2s ease,box-shadow .2s ease;display:inline-flex;align-items:center;gap:5px}.reg-sov-btn:hover{transform:scale(1.16) translateY(-2px);filter:brightness(1.18)}</style>
                            <div id="reg-prov-title" style="color:#fb923c;font-size:0.96rem;font-weight:900;margin-bottom:7px;">🛡️ جاري تفعيل بروتوكولات التشفير السيادي وشهادة الأمان</div>
                            <div style="display:flex;justify-content:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                                <button type="button" class="reg-sov-btn" style="background:rgba(16,185,129,0.2);border:1.8px solid #34d399;color:#6ee7b7;" onclick="window.toggleRegSovInfo('aes256')">🔒 AES-256</button>
                                <button type="button" class="reg-sov-btn" style="background:rgba(56,189,248,0.2);border:1.8px solid #38bdf8;color:#7dd3fc;" onclick="window.toggleRegSovInfo('tls13')">🛡️ TLS 1.3</button>
                                <button type="button" class="reg-sov-btn" style="background:rgba(245,158,11,0.2);border:1.8px solid #fbbf24;color:#fcd34d;" onclick="window.toggleRegSovInfo('zk')">🔐 Zero-Knowledge</button>
                            </div>
                            <div id="reg-sov-brief" style="display:none;margin:0 0 8px 0;padding:9px 12px;border-radius:11px;background:rgba(2,6,23,0.92);border:1.5px solid #38bdf8;color:#e2e8f0;text-align:right;font-size:0.81rem;line-height:1.6;"></div>
                            <div style="color:#e2e8f0;font-weight:600;font-size:0.82rem;margin-bottom:6px;">يتم الآن عزل قاعدة بياناتك المالية وتوليد مفاتيح التشفير الفردية لمرة واحدة فقط لضمان تحصين حسابك بنسبة 100%.</div>
                            <div id="reg-prov-timer" style="display:block;width:100%;padding:6px 10px;border-radius:10px;background:rgba(2,6,23,0.45);border:1px solid rgba(251,191,36,0.4);color:#fbbf24;font-weight:900;box-sizing:border-box;direction:rtl;">⏳ المتبقي لاكتمال التشفير وجهوزية الدخول: <span id="reg-prov-clock" style="font-family:monospace;font-size:1.02rem;letter-spacing:0.5px;">15:00</span> دقيقة</div>
                            <div style="width:100%;height:5px;border-radius:999px;background:rgba(148,163,184,0.2);overflow:hidden;margin-top:7px;">
                                <div id="reg-prov-bar" style="width:8%;height:100%;border-radius:999px;background:linear-gradient(90deg,#f59e0b,#10b981,#38bdf8);transition:width 0.8s ease;"></div>
                            </div>
                        </div>
                    `;
                    window.toggleRegSovInfo = function(key) {
                        const box = document.getElementById('reg-sov-brief');
                        if (!box) return;
                        if (box.dataset.k === key && box.style.display === 'block') { box.style.display = 'none'; box.dataset.k = ''; return; }
                        const m = {
                            aes256: { t: '🔒 تشفير AES-256 العسكري والمصرفي', c: '#34d399', b: 'معيار التشفير العالمي المعتمد لدى البنوك المركزية؛ يُشفّر فواتيرك وأرصدتك وكشوفاتك بمفتاح 256-بت مستحيل الكسر.' },
                            tls13: { t: '🛡️ بروتوكول النقل الآمن TLS 1.3', c: '#38bdf8', b: 'أحدث طبقة حماية سحابية تمنع التنصّت أو تعديل البيانات أثناء انتقالها بين جهازك والخادم مع استجابة لحظية.' },
                            zk: { t: '🔐 معمارية Zero-Knowledge والعزل 100%', c: '#fbbf24', b: 'خزينة رقمية ومفاتيح مستقلة لكل منشأة تمنع أي جهة أو شركة أخرى من الوصول لبياناتك أو الاطلاع عليها نهائياً.' }
                        };
                        const d = m[key] || m.aes256;
                        box.style.borderColor = d.c;
                        box.innerHTML = `<strong style="color:${d.c};">${d.t}:</strong> ${d.b}`;
                        box.dataset.k = key;
                        box.style.display = 'block';
                    };
                    if (window._regProvInterval) clearInterval(window._regProvInterval);
                    showModal('success', 'تهانينا! 🎉', successMsg, true, () => {
                        window.toggleRegSovInfo = function(key) {
                        const box = document.getElementById('reg-sov-brief');
                        if (!box) return;
                        if (box.dataset.k === key && box.style.display === 'block') { box.style.display = 'none'; box.dataset.k = ''; return; }
                        const m = {
                            aes256: { t: '🔒 تشفير AES-256 العسكري والمصرفي', c: '#34d399', b: 'معيار التشفير العالمي المعتمد لدى البنوك المركزية؛ يُشفّر فواتيرك وأرصدتك وكشوفاتك بمفتاح 256-بت مستحيل الكسر.' },
                            tls13: { t: '🛡️ بروتوكول النقل الآمن TLS 1.3', c: '#38bdf8', b: 'أحدث طبقة حماية سحابية تمنع التنصّت أو تعديل البيانات أثناء انتقالها بين جهازك والخادم مع استجابة لحظية.' },
                            zk: { t: '🔐 معمارية Zero-Knowledge والعزل 100%', c: '#fbbf24', b: 'خزينة رقمية ومفاتيح مستقلة لكل منشأة تمنع أي جهة أو شركة أخرى من الوصول لبياناتك أو الاطلاع عليها نهائياً.' }
                        };
                        const d = m[key] || m.aes256;
                        box.style.borderColor = d.c;
                        box.innerHTML = `<strong style="color:${d.c};">${d.t}:</strong> ${d.b}`;
                        box.dataset.k = key;
                        box.style.display = 'block';
                    };
                    if (window._regProvInterval) clearInterval(window._regProvInterval);
                        const waitQ = regRemSecs > 0 ? ('&wait=' + regRemSecs) : '';
                        window.location.href = 'login.php?tenant=' + encodeURIComponent(subdomain) + waitQ;
                    });
                    const regEndAt = Date.now() + 900000;
                    window._regProvInterval = setInterval(() => {
                        regRemSecs = Math.max(0, Math.ceil((regEndAt - Date.now()) / 1000));
                        const clk = document.getElementById('reg-prov-clock');
                        const bar = document.getElementById('reg-prov-bar');
                        const tmr = document.getElementById('reg-prov-timer');
                        const ttl = document.getElementById('reg-prov-title');
                        const crd = document.getElementById('reg-prov-card');
                        if (!tmr) { clearInterval(window._regProvInterval); return; }
                        if (regRemSecs <= 0) {
                            clearInterval(window._regProvInterval);
                            tmr.innerHTML = '✅ اكتمل التشفير السيادي 100% — المنشأة جاهزة للدخول الآن!';
                            tmr.style.color = '#ffffff';
                            tmr.style.background = '#065f46';
                            tmr.style.borderColor = '#34d399';
                            if (ttl) { ttl.innerText = '🛡️ اكتمل توثيق وعزل قاعدة بيانات منشأتك بنجاح'; ttl.style.color = '#ffffff'; }
                            if (crd) { crd.style.borderColor = '#34d399'; crd.style.background = 'rgba(6,78,59,0.88)'; crd.style.color = '#ffffff'; }
                            if (bar) bar.style.width = '100%';
                            return;
                        }
                        const mm = String(Math.floor(regRemSecs / 60)).padStart(2, '0');
                        const ss = String(regRemSecs % 60).padStart(2, '0');
                        if (clk) clk.textContent = mm + ':' + ss;
                        if (bar) bar.style.width = Math.min(99, Math.max(8, Math.round(((900 - regRemSecs) / 900) * 100))) + '%';
                    }, 1000);
                }
            } catch(e) {
                showModal('error', 'حدث خطأ', e.message);
                if (btnSubmit) {
                    btnSubmit.innerHTML = prevBtnText;
                    btnSubmit.disabled = false;
                }
            }
        }

        // Modal Logic
        function showModal(type, title, message, showWhatsapp = false, onAction = null) {
            const modal = document.getElementById('custom-modal');
            const icon = document.getElementById('modal-icon');
            const titleEl = document.getElementById('modal-title');
            const msgEl = document.getElementById('modal-message');
            const waBtn = document.getElementById('modal-whatsapp');
            const actionBtn = document.getElementById('modal-action-btn');

            if (type === 'success') {
                icon.innerHTML = '<div style="display:inline-flex;flex-direction:column;align-items:center;gap:4px;"><img src="assets/logo.png?v=saytara_gold_v4" class="saytara-sparkle-logo" alt="شعار السيطرة" style="width:56px;height:56px;object-fit:contain;"><span style="font-size:0.86rem;font-weight:900;color:#38bdf8;letter-spacing:0.3px;text-shadow:0 0 12px rgba(56,189,248,0.45);">منظومة السيطرة السيادية</span></div>';
                icon.className = 'custom-modal-icon success';
            } else {
                icon.innerHTML = '⚠️';
                icon.className = 'custom-modal-icon error';
            }

            titleEl.innerText = title;
            msgEl.innerHTML = message;
            waBtn.style.display = showWhatsapp ? 'inline-flex' : 'none';

            window.modalActionCallback = onAction;
            if (onAction) {
                actionBtn.innerText = 'الانتقال لتسجيل الدخول';
            } else {
                actionBtn.innerText = 'حسناً';
            }

            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            const modal = document.getElementById('custom-modal');
            modal.classList.remove('active');
            document.body.style.overflow = '';
            // Restore default modal state when closed
            hideInquiryForm();
            if (window.modalActionCallback) {
                window.modalActionCallback();
            }
        }

        function showInquiryForm() {
            document.getElementById('modal-whatsapp').style.display = 'none';
            document.getElementById('modal-action-btn').style.display = 'none';
            document.getElementById('modal-message').style.display = 'none';
            document.getElementById('modal-inquiry-container').style.display = 'block';
            document.getElementById('inquiry-message').focus();
        }

        function hideInquiryForm() {
            const container = document.getElementById('modal-inquiry-container');
            if (container) {
                container.style.display = 'none';
                // Reset content inside in case it was a success message
                container.innerHTML = `
                    <label style="color: #fff; font-size: 0.95rem; font-weight: bold; display: block; margin-bottom: 8px; font-family: Tajawal;">اكتب استفسارك هنا للدعم الفني:</label>
                    <textarea id="inquiry-message" style="width: 100%; height: 90px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.15); background: rgba(0,0,0,0.3); color: #fff; padding: 12px; font-family: Tajawal; font-size: 0.9rem; resize: none; box-sizing: border-box; outline: none; transition: border 0.3s ease; line-height: 1.5;" placeholder="اكتب استفسارك بالتفصيل..."></textarea>
                    <div style="display: flex; gap: 8px; margin-top: 12px; direction: rtl;">
                        <button class="modal-action-btn" style="background:#334155; margin:0; flex: 1;" onclick="hideInquiryForm()">تراجع</button>
                        <button class="modal-action-btn" style="background: linear-gradient(135deg, #10b981, #059669); margin:0; flex: 2; box-shadow: 0 4px 12px rgba(16,185,129,0.25);" onclick="submitInquiryForm()">إرسال الاستفسار 💬</button>
                    </div>
                `;
            }
            const waBtn = document.getElementById('modal-whatsapp');
            const actionBtn = document.getElementById('modal-action-btn');
            const msgEl = document.getElementById('modal-message');
            
            if (waBtn) waBtn.style.display = 'inline-flex';
            if (actionBtn) actionBtn.style.display = 'inline-block';
            if (msgEl) msgEl.style.display = 'block';
        }

        async function submitInquiryForm() {
            const msg = document.getElementById('inquiry-message').value.trim();
            if (!msg) {
                alert('يرجى كتابة نص الاستفسار أولاً');
                return;
            }

            const sendBtn = document.querySelector('#modal-inquiry-container button[onclick="submitInquiryForm()"]');
            const originalText = sendBtn ? sendBtn.innerText : 'إرسال الاستفسار 💬';
            if (sendBtn) {
                sendBtn.innerText = 'جاري الإرسال...';
                sendBtn.disabled = true;
            }

            const company_name = document.getElementById('company_name').value;
            const owner_name = document.getElementById('owner_name').value;
            const owner_phone = document.getElementById('owner_phone').value;

            try {
                const res = await fetch('api_index.php?r=public&a=send-inquiry', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        message: msg,
                        company_name: company_name,
                        owner_name: owner_name,
                        owner_phone: owner_phone
                    })
                });
                const data = await res.json();
                if (data.success) {
                    document.getElementById('modal-inquiry-container').innerHTML = `
                        <div style="text-align:center; color:#10b981; font-weight:bold; margin-top:15px; font-size:1rem; font-family: Tajawal;">
                            ✅ تم إرسال استفسارك بنجاح! وسيتواصل معك الدعم الفني قريباً.
                        </div>
                        <button class="modal-action-btn" style="margin-top:15px; width:100%;" onclick="closeModal()">حسناً</button>
                    `;
                } else {
                    alert(data.error || 'فشل إرسال الاستفسار');
                    if (sendBtn) {
                        sendBtn.innerText = originalText;
                        sendBtn.disabled = false;
                    }
                }
            } catch(e) {
                alert('حدث خطأ في الاتصال بالخادم');
                if (sendBtn) {
                    sendBtn.innerText = originalText;
                    sendBtn.disabled = false;
                }
            }
        }
    </script>

<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh)(?:;|$)/),lg=localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar';if(lg!=='ar'){document.documentElement.setAttribute('dir','ltr');document.documentElement.setAttribute('lang',lg);var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v6_oxford';document.head.appendChild(s);}})();</script>
<script src="js/expert-explanation-studio.js?v=<?php echo @filemtime(__DIR__ . '/js/expert-explanation-studio.js'); ?>" defer></script>
</body>
</html>

