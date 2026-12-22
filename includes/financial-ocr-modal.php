<?php
// =============================================================
// MAGAIEES ERP - Unified Financial OCR Scanner Modal & Overlay
// واجهة واستوديو تدريب مسح إشعارات التحويل والشيكات بالذكاء الاصطناعي
// =============================================================
if (defined('MAGAIEES_FINANCIAL_OCR_MODAL_RENDERED')) return;
define('MAGAIEES_FINANCIAL_OCR_MODAL_RENDERED', true);
$db_ocr_props_json = '{}';
try {
    if (!isset($pdo) || !$pdo) {
        if (function_exists('getDBConnection')) {
            $pdo = getDBConnection();
        }
    }
    if (isset($pdo) && $pdo) {
        $tId = !empty($GLOBAL_TENANT_ID) ? (string)$GLOBAL_TENANT_ID : '1';
        $stmt = $pdo->prepare("SELECT pref_value FROM ui_preferences WHERE tenant_id IN (?, 'default', '1') AND pref_key = 'ocr_left_col_props' ORDER BY CASE WHEN tenant_id = ? THEN 1 WHEN tenant_id = '1' THEN 2 ELSE 3 END LIMIT 1");
        $stmt->execute([$tId, $tId]);
        $res = $stmt->fetchColumn();
        if ($res) $db_ocr_props_json = $res;

        // Fetch closed financial periods for Fiscal Date Check
        $db_closed_periods_json = '[]';
        try {
            $stmtP = $pdo->prepare("SELECT start_date, end_date FROM financial_periods WHERE tenant_id IN (?, '1') AND is_closed = 1");
            $stmtP->execute([$tId]);
            $closedPeriods = $stmtP->fetchAll(PDO::FETCH_ASSOC);
            if ($closedPeriods) $db_closed_periods_json = json_encode($closedPeriods);
        } catch(Exception $eP) {}

        // Fetch approved SAAS ads from global_settings for the modern waiting lounge
        $db_saas_ads_json = '[]';
        try {
            $stmtAds = $pdo->query("SELECT setting_value FROM global_settings WHERE setting_key = 'saas_ads' LIMIT 1");
            $resAds = $stmtAds ? $stmtAds->fetchColumn() : null;
            if ($resAds) $db_saas_ads_json = $resAds;
        } catch(Exception $eAds) {}
    }
} catch(Exception $e) {}
?>
<script>
if (!window.DB_OCR_PROPS || Object.keys(window.DB_OCR_PROPS).length === 0) {
    window.DB_OCR_PROPS = <?= !empty($db_ocr_props_json) ? $db_ocr_props_json : '{}' ?>;
}
if (!window.DB_CLOSED_PERIODS) {
    window.DB_CLOSED_PERIODS = <?= !empty($db_closed_periods_json) ? $db_closed_periods_json : '[]' ?>;
}
if (!window.SYSTEM_APPROVED_ADS || window.SYSTEM_APPROVED_ADS.length === 0) {
    window.SYSTEM_APPROVED_ADS = <?= !empty($db_saas_ads_json) ? $db_saas_ads_json : '[]' ?>;
}
</script>
<!-- Hidden File Input for Camera / Image Upload (Supports Single & Multiple Selection) -->
<input type="file" id="financial-ocr-file-input" accept="image/*" multiple="multiple" style="display:none;" onchange="FinancialOCR.handleFileSelected(this)">

<!-- High-Speed OCR Scanning Loading Overlay & Modern Animated Ads Waiting Lounge -->
<style>
html body #financial-ocr-loading,html.light-theme body #financial-ocr-loading,html.light-theme #financial-ocr-loading{color:#f8fafc !important;-webkit-text-fill-color:#f8fafc !important}
html body #financial-ocr-loading *,html.light-theme body #financial-ocr-loading *,html.light-theme #financial-ocr-loading *{color:#f8fafc !important;-webkit-text-fill-color:#f8fafc !important;text-shadow:none !important;opacity:1 !important}
html body #financial-ocr-loading span,html.light-theme body #financial-ocr-loading span,html.light-theme #financial-ocr-loading span{color:#e0f2fe !important;-webkit-text-fill-color:#e0f2fe !important}
html body #financial-ocr-loading h2,html.light-theme body #financial-ocr-loading h2{color:#7dd3fc !important;-webkit-text-fill-color:#7dd3fc !important;background:none !important;-webkit-background-clip:border-box !important}
html body #financial-ocr-loading h4,html.light-theme body #financial-ocr-loading h4,html.light-theme #ocr-ad-company-0,html.light-theme #ocr-ad-company-1{color:#ffffff !important;-webkit-text-fill-color:#ffffff !important}
html body #financial-ocr-loading #ocr-ad-subtitle-0,html.light-theme #financial-ocr-loading #ocr-ad-subtitle-0,html body #financial-ocr-loading #ocr-ad-subtitle-1,html.light-theme #financial-ocr-loading #ocr-ad-subtitle-1,html.light-theme #financial-ocr-loading-msg{color:#cbd5e1 !important;-webkit-text-fill-color:#cbd5e1 !important}
html.light-theme #financial-ocr-loading-timer,html.light-theme #ocr-ad-orbit-name-2{color:#6ee7b7 !important;-webkit-text-fill-color:#6ee7b7 !important}
html.light-theme #financial-ocr-loading-count{color:#fde047 !important;-webkit-text-fill-color:#fde047 !important}
html.light-theme #ocr-ad-badge-0,html.light-theme #ocr-ad-orbit-name-1{color:#7dd3fc !important;-webkit-text-fill-color:#7dd3fc !important}
html.light-theme #ocr-ad-badge-1{color:#e9d5ff !important;-webkit-text-fill-color:#e9d5ff !important}
html.light-theme #financial-ocr-loading-disclaimer p{color:#fca5a5 !important;-webkit-text-fill-color:#fca5a5 !important}
</style>
<div id="financial-ocr-loading" style="display:none; position:fixed; inset:0; background:radial-gradient(ellipse at 50% 30%, rgba(15,23,42,0.98) 0%, rgba(2,6,23,0.99) 100%); z-index:9999999; flex-direction:column; align-items:center; justify-content:center; color:#fff; font-family:'Tajawal',sans-serif; direction:rtl; padding:15px; overflow-y:auto; overflow-x:hidden; user-select:none; box-sizing:border-box;">
    <button type="button" id="btn-ocr-loading-exit-top" onclick="FinancialOCR.cancelAndExitLoading()" title="خروج وإلغاء الفحص فوراً" style="position:fixed; top:16px; left:18px; z-index:10000005; display:inline-flex; align-items:center; gap:6px; padding:8px 16px; border-radius:10px; background:linear-gradient(135deg,#dc2626,#991b1b) !important; border:2px solid #fecaca !important; color:#ffffff !important; -webkit-text-fill-color:#ffffff !important; font-family:'Tajawal',sans-serif; font-size:0.92rem; font-weight:900; cursor:pointer; box-shadow:0 4px 16px rgba(220,38,38,0.55);">✕ خروج</button>

    <!-- Background Ambient Glows & Mesh (إيماءات ضوئية خلفية بدون فلاتر blur ثقيلة) -->
    <div style="position:absolute; top:-10%; right:-10%; width:480px; height:480px; border-radius:50%; background:radial-gradient(circle, rgba(56,189,248,0.14) 0%, transparent 70%); pointer-events:none;"></div>
    <div style="position:absolute; bottom:-10%; left:-10%; width:480px; height:480px; border-radius:50%; background:radial-gradient(circle, rgba(16,185,129,0.12) 0%, transparent 70%); pointer-events:none;"></div>

    <!-- Floating Animated Circles (دوائر متحركة عصرية طافية في أرجاء الشاشة مع شعارات الشركاء) -->
    <!-- Circle 1: Top-Right Orbiting Bubble with Enlarged Circular Logo -->
    <div class="ocr-ad-float-circle ocr-ad-float-1" style="position:absolute; top:7%; right:5%; display:flex; flex-direction:column; align-items:center; animation:ocrAdFloatSine1 5s ease-in-out infinite alternate; pointer-events:none; z-index:10;">
        <div style="position:relative; width:95px; height:95px; border-radius:50%; background:rgba(15,23,42,0.92); border:2.5px solid rgba(56,189,248,0.7); box-shadow:0 0 28px rgba(56,189,248,0.35); display:flex; align-items:center; justify-content:center;">
            <div style="position:absolute; inset:-5px; border:2px dashed rgba(56,189,248,0.55); border-radius:50%; animation:ocrSpinRing 14s linear infinite;"></div>
            <div style="width:64px; height:64px; border-radius:50%; background:#ffffff; padding:3px; display:flex; align-items:center; justify-content:center; box-shadow:0 4px 12px rgba(0,0,0,0.5); overflow:hidden;">
                <img id="ocr-ad-orbit-img-1" src="assets/logo_alasaad.png" style="width:100%; height:100%; object-fit:contain; border-radius:50%;">
            </div>
        </div>
        <span id="ocr-ad-orbit-name-1" style="margin-top:6px; background:rgba(15,23,42,0.92); border:1px solid rgba(56,189,248,0.5); color:#7dd3fc; padding:2px 10px; border-radius:14px; font-size:0.72rem; font-weight:800; white-space:nowrap; box-shadow:0 4px 10px rgba(0,0,0,0.5);">مصنع الأسعد 🏗️</span>
    </div>

    <!-- Circle 2: Bottom-Left Orbiting Bubble with Enlarged Circular Logo -->
    <div class="ocr-ad-float-circle ocr-ad-float-2" style="position:absolute; bottom:7%; left:5%; display:flex; flex-direction:column; align-items:center; animation:ocrAdFloatSine2 5.5s ease-in-out infinite alternate; pointer-events:none; z-index:10;">
        <div style="position:relative; width:95px; height:95px; border-radius:50%; background:rgba(15,23,42,0.92); border:2.5px solid rgba(16,185,129,0.7); box-shadow:0 0 28px rgba(16,185,129,0.35); display:flex; align-items:center; justify-content:center;">
            <div style="position:absolute; inset:-5px; border:2px dashed rgba(16,185,129,0.55); border-radius:50%; animation:ocrSpinRingReverse 16s linear infinite;"></div>
            <div style="width:64px; height:64px; border-radius:50%; background:#ffffff; padding:3px; display:flex; align-items:center; justify-content:center; box-shadow:0 4px 12px rgba(0,0,0,0.5); overflow:hidden;">
                <img id="ocr-ad-orbit-img-2" src="assets/logo_omega.png" style="width:100%; height:100%; object-fit:contain; border-radius:50%;">
            </div>
        </div>
        <span id="ocr-ad-orbit-name-2" style="margin-top:6px; background:rgba(15,23,42,0.92); border:1px solid rgba(16,185,129,0.5); color:#34d399; padding:2px 10px; border-radius:14px; font-size:0.72rem; font-weight:800; white-space:nowrap; box-shadow:0 4px 10px rgba(0,0,0,0.5);">أوميغا للحلول 💻</span>
    </div>

    <!-- Floating Animated Rectangles & Pills (مستطيلات متحركة عصرية طافية في أرجاء الشاشة) -->
    <!-- Rectangle 1: Top-Left Floating Capsule -->
    <div class="ocr-ad-float-rect ocr-ad-rect-1" style="position:absolute; top:8%; left:5%; background:linear-gradient(135deg, rgba(14,165,233,0.18), rgba(15,23,42,0.94)); border:1.2px solid rgba(56,189,248,0.45); border-radius:30px; padding:6px 16px; display:flex; align-items:center; gap:8px; box-shadow:0 8px 20px rgba(0,0,0,0.55); animation:ocrAdFloatSine3 4.5s ease-in-out infinite alternate; z-index:10; pointer-events:none;">
        <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#38bdf8; box-shadow:0 0 12px #38bdf8; animation:pulseScale 1.2s infinite alternate;"></span>
        <span style="font-size:0.82rem; font-weight:900; color:#e0f2fe;">إعلانات وشركاء السيطرة المعتمدين ✨</span>
    </div>

    <!-- Rectangle 2: Bottom-Right Floating Glass Badge -->
    <div class="ocr-ad-float-rect ocr-ad-rect-2" style="position:absolute; bottom:8%; right:5%; background:linear-gradient(135deg, rgba(168,85,247,0.18), rgba(15,23,42,0.94)); border:1.2px solid rgba(192,132,252,0.45); border-radius:14px; padding:7px 16px; display:flex; align-items:center; gap:8px; box-shadow:0 8px 20px rgba(0,0,0,0.55); animation:ocrAdFloatSine4 5s ease-in-out infinite alternate; z-index:10; pointer-events:none;">
        <span style="font-size:1.1rem;">⚡</span>
        <span style="font-size:0.82rem; font-weight:900; color:#f5d0fe;">رؤية حاسوبية فائقة السرعة (Ultra-Fast)</span>
    </div>

    <!-- SECTION 1: High-Speed Scanning Header Indicator (مع تكبير دائرة شعار السيطرة بشكل مميز وملفت) -->
    <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; margin-bottom:12px; z-index:20;">
        
        <!-- Magnified MAGAIEES Logo Circle (دائرة شعار السيطرة المكبرة والفخمة مع هالة ضوئية وحلقات نيون مزدوجة) -->
        <div style="position:relative; width:106px; height:106px; margin-bottom:10px; display:flex; align-items:center; justify-content:center;">
            <!-- Outer Glow Aura -->
            <div style="position:absolute; inset:-8px; border-radius:50%; background:radial-gradient(circle, rgba(56,189,248,0.32) 0%, rgba(16,185,129,0.18) 50%, transparent 70%); animation:pulseScale 2s infinite ease-in-out; pointer-events:none;"></div>
            <!-- Outer Neon Ring -->
            <div style="position:absolute; inset:0; border:4px solid rgba(56,189,248,0.22); border-top-color:#38bdf8; border-right-color:#0ea5e9; border-radius:50%; animation:ocrSpinRing 1s linear infinite;"></div>
            <!-- Inner Counter-Spinning Ring -->
            <div style="position:absolute; inset:9px; border:3px dashed rgba(16,185,129,0.5); border-bottom-color:#10b981; border-radius:50%; animation:ocrSpinRingReverse 1.5s linear infinite;"></div>
            <!-- Center Glass Badge -->
            <div style="position:absolute; inset:18px; border-radius:50%; background:linear-gradient(135deg, rgba(15,23,42,0.96) 0%, rgba(30,41,59,0.92) 100%); border:2px solid rgba(56,189,248,0.5); box-shadow:inset 0 2px 10px rgba(0,0,0,0.8), 0 0 20px rgba(56,189,248,0.35); display:flex; align-items:center; justify-content:center;">
                <img src="assets/logo.png?v=saytara_gold_v4" style="width:54px; height:54px; object-fit:contain; border-radius:50%; filter:drop-shadow(0 2px 8px rgba(0,0,0,0.7)); animation:pulseScale 1.8s ease-in-out infinite;">
            </div>
        </div>
        
        <div style="display:flex; align-items:center; justify-content:center; gap:8px; margin-bottom:4px;">
            <span style="background:rgba(56,189,248,0.16); border:1px solid #38bdf8; color:#7dd3fc; padding:3px 12px; border-radius:20px; font-size:0.82rem; font-weight:900;">
                ⚡ محرك السيطرة الذكي فائق الدقة والسرعة
            </span>
            <span id="financial-ocr-loading-timer" style="background:rgba(16,185,129,0.15); border:1px solid #10b981; color:#34d399; padding:3px 12px; border-radius:20px; font-size:0.82rem; font-weight:800; font-family:'Consolas',monospace;">0.0s</span>
        </div>

        <h2 id="financial-ocr-loading-title" style="margin:0 0 6px 0; font-size:1.42rem; font-weight:900; background:linear-gradient(135deg, #38bdf8, #34d399, #fbbf24); -webkit-background-clip:text; -webkit-text-fill-color:transparent; text-shadow:0 0 25px rgba(56,189,248,0.5); text-align:center;">جاري فحص الإشعار بالذكاء الاصطناعي فائق السرعة... ⚡</h2>

        <!-- Disclaimer Text (Shown ONLY on forensic fraud check) -->
        <div id="financial-ocr-loading-disclaimer" style="display:none; margin-bottom:8px; text-align:center; max-width:80%; padding:8px 14px; background:rgba(220, 38, 38, 0.1); border:1px solid rgba(220, 38, 38, 0.3); border-radius:8px;">
            <p style="color:#ef4444; font-size:0.95rem; font-weight:bold; margin:0; line-height:1.4;">السيطرة غير مسؤولة عن كشف التزوير، وإنما هو اجتهاد بالذكاء الاصطناعي لمساعدة المحاسب.</p>
        </div>
        
        <!-- Batch Progress Bar -->
        <div style="width:100%; max-width:420px; background:rgba(255,255,255,0.08); border-radius:10px; height:8px; overflow:hidden; margin-bottom:6px; box-shadow:inset 0 2px 4px rgba(0,0,0,0.5); border:1px solid rgba(255,255,255,0.1);">
            <div id="financial-ocr-loading-progress-bar" style="width:10%; height:100%; background:linear-gradient(90deg, #38bdf8, #10b981); border-radius:10px; transition:width 0.25s ease;"></div>
        </div>

        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; justify-content:center;">
            <span id="financial-ocr-loading-count" style="color:#fbbf24; font-size:0.95rem; font-weight:900;">1 / 1</span>
            <span id="financial-ocr-loading-msg" style="color:#cbd5e1; font-size:0.86rem; font-weight:700;">يتم الآن قراءة بصمة الإشعار وتفريغ البيانات بدقة...</span>
            <button type="button" onclick="FinancialOCR.cancelAndExitLoading()" style="margin-right:8px; padding:4px 14px; border-radius:8px; background:linear-gradient(135deg,#dc2626,#b91c1c) !important; border:1.5px solid #fca5a5 !important; color:#ffffff !important; -webkit-text-fill-color:#ffffff !important; font-family:'Tajawal',sans-serif; font-size:0.82rem; font-weight:900; cursor:pointer;">✕ خروج</button>
        </div>
    </div>

    <!-- SECTION 2: إنزال اللوحتين الإعلانيتين للأسفل قليلاً مع تكبير حجمهما بجمالية فاخرة -->
    <div id="ocr-loading-ads-container" style="width:100%; max-width:1080px; margin-top:22px; display:flex; flex-direction:column; align-items:center; gap:10px; z-index:20;">
        
        <!-- Twin Ads Grid: Card 1 & Card 2 side-by-side -->
        <div class="ocr-twin-ads-grid" style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:14px; width:100%; box-sizing:border-box;">
            
            <!-- Ad Card 1 (Cyan / Emerald Glow) -->
            <div id="ocr-ad-card-0" class="ocr-twin-ad-card" style="position:relative; background:linear-gradient(145deg, rgba(15,23,42,0.95) 0%, rgba(30,41,59,0.92) 100%); border:1.8px solid rgba(56,189,248,0.45); border-radius:18px; overflow:hidden; box-shadow:0 20px 50px rgba(0,0,0,0.85), 0 0 25px rgba(56,189,248,0.18); backdrop-filter:blur(14px); transition:all 0.3s ease; cursor:pointer; display:flex; flex-direction:column;" onmouseenter="FinancialOCR.pauseAds(true)" onmouseleave="FinancialOCR.pauseAds(false)">
                
                <!-- Shimmer Top Neon Border -->
                <div style="position:absolute; top:0; left:0; right:0; height:3px; background:linear-gradient(90deg, transparent, #38bdf8, #10b981, transparent); animation:ocrAdGlowBar 3s linear infinite; z-index:7;"></div>

                <!-- Card Header with Large Circular Logo -->
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 12px 6px 12px; z-index:6;">
                    <!-- Circular Logo + Name + Subtitle -->
                    <div style="display:flex; align-items:center; gap:10px; min-width:0; flex:1;">
                        <!-- Enlarged Circular Logo Badge -->
                        <div style="width:54px; height:54px; min-width:54px; border-radius:50%; background:#ffffff; border:2.5px solid #38bdf8; box-shadow:0 0 16px rgba(56,189,248,0.45); display:flex; align-items:center; justify-content:center; overflow:hidden; padding:3px; flex-shrink:0;">
                            <img id="ocr-ad-logo-0" src="assets/logo_alasaad.png" style="width:100%; height:100%; object-fit:contain; border-radius:50%;">
                        </div>
                        <!-- Company Info -->
                        <div style="display:flex; flex-direction:column; min-width:0;">
                            <h4 id="ocr-ad-company-0" style="margin:0; font-size:0.96rem; font-weight:900; color:#f8fafc; line-height:1.25; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">مصنع الأسعد لحديد التسليح</h4>
                            <span id="ocr-ad-subtitle-0" style="font-size:0.73rem; font-weight:700; color:#94a3b8; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:2px;">حديد تسليح عالي الجودة - فخر الصناعة الوطنية</span>
                        </div>
                    </div>
                    <!-- Category Badge -->
                    <div id="ocr-ad-badge-0" style="background:rgba(56,189,248,0.15); border:1px solid #38bdf8; color:#7dd3fc; border-radius:16px; padding:2px 10px; font-size:0.72rem; font-weight:800; white-space:nowrap; flex-shrink:0;">
                        حديد وتعدين 🏗️
                    </div>
                </div>

                <!-- Ad Media Stage -->
                <div id="ocr-ad-stage-0" style="position:relative; height:135px; margin:4px 10px 10px 10px; border-radius:12px; overflow:hidden; background:radial-gradient(circle at center, rgba(30,41,59,0.7), rgba(2,6,23,0.98)); display:flex; align-items:center; justify-content:center; border:1px solid rgba(255,255,255,0.08);">
                    <img src="uploads/ads/ad_1783415187_8748.webp" style="width:100%; height:100%; object-fit:contain; animation:ocrKenBurns 4s ease-out forwards; filter:drop-shadow(0 6px 16px rgba(0,0,0,0.7));">
                </div>

                <!-- Auto-Advance Bottom Progress Bar -->
                <div style="position:absolute; bottom:0; left:0; right:0; height:3px; background:rgba(255,255,255,0.1); z-index:8;">
                    <div id="ocr-loading-ad-timer-bar-0" style="height:100%; width:0%; background:linear-gradient(90deg, #38bdf8, #10b981); transition:width 0.1s linear;"></div>
                </div>
            </div>

            <!-- Ad Card 2 (Purple / Amber Glow) -->
            <div id="ocr-ad-card-1" class="ocr-twin-ad-card" style="position:relative; background:linear-gradient(145deg, rgba(15,23,42,0.95) 0%, rgba(30,41,59,0.92) 100%); border:1.8px solid rgba(168,85,247,0.45); border-radius:18px; overflow:hidden; box-shadow:0 20px 50px rgba(0,0,0,0.85), 0 0 25px rgba(168,85,247,0.18); backdrop-filter:blur(14px); transition:all 0.3s ease; cursor:pointer; display:flex; flex-direction:column;" onmouseenter="FinancialOCR.pauseAds(true)" onmouseleave="FinancialOCR.pauseAds(false)">
                
                <!-- Shimmer Top Neon Border -->
                <div style="position:absolute; top:0; left:0; right:0; height:3px; background:linear-gradient(90deg, transparent, #c084fc, #fbbf24, transparent); animation:ocrAdGlowBar 3s linear infinite; z-index:7;"></div>

                <!-- Card Header with Large Circular Logo -->
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 12px 6px 12px; z-index:6;">
                    <!-- Circular Logo + Name + Subtitle -->
                    <div style="display:flex; align-items:center; gap:10px; min-width:0; flex:1;">
                        <!-- Enlarged Circular Logo Badge -->
                        <div style="width:54px; height:54px; min-width:54px; border-radius:50%; background:#ffffff; border:2.5px solid #c084fc; box-shadow:0 0 16px rgba(192,132,252,0.45); display:flex; align-items:center; justify-content:center; overflow:hidden; padding:3px; flex-shrink:0;">
                            <img id="ocr-ad-logo-1" src="uploads/ads/ad_1781951845_2666.jpg" style="width:100%; height:100%; object-fit:contain; border-radius:50%;">
                        </div>
                        <!-- Company Info -->
                        <div style="display:flex; flex-direction:column; min-width:0;">
                            <h4 id="ocr-ad-company-1" style="margin:0; font-size:0.96rem; font-weight:900; color:#f8fafc; line-height:1.25; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">زينا لايت للكهرباء والإنارة</h4>
                            <span id="ocr-ad-subtitle-1" style="font-size:0.73rem; font-weight:700; color:#94a3b8; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:2px;">حلول الإنارة الذكية والإشارة الحديثة - Zenalight</span>
                        </div>
                    </div>
                    <!-- Category Badge -->
                    <div id="ocr-ad-badge-1" style="background:rgba(168,85,247,0.15); border:1px solid #c084fc; color:#e9d5ff; border-radius:16px; padding:2px 10px; font-size:0.72rem; font-weight:800; white-space:nowrap; flex-shrink:0;">
                        إنارة وكهرباء ⚡
                    </div>
                </div>

                <!-- Ad Media Stage -->
                <div id="ocr-ad-stage-1" style="position:relative; height:135px; margin:4px 10px 10px 10px; border-radius:12px; overflow:hidden; background:radial-gradient(circle at center, rgba(30,41,59,0.7), rgba(2,6,23,0.98)); display:flex; align-items:center; justify-content:center; border:1px solid rgba(255,255,255,0.08);">
                    <img src="uploads/ads/ad_1781951845_2666.jpg" style="width:100%; height:100%; object-fit:contain; animation:ocrKenBurns 4s ease-out forwards; filter:drop-shadow(0 6px 16px rgba(0,0,0,0.7));">
                </div>

                <!-- Auto-Advance Bottom Progress Bar -->
                <div style="position:absolute; bottom:0; left:0; right:0; height:3px; background:rgba(255,255,255,0.1); z-index:8;">
                    <div id="ocr-loading-ad-timer-bar-1" style="height:100%; width:0%; background:linear-gradient(90deg, #c084fc, #fbbf24); transition:width 0.1s linear;"></div>
                </div>
            </div>

        </div>

        <!-- Ad Dots & Footer Note -->
        <div style="display:flex; align-items:center; justify-content:space-between; width:100%; padding:2px 8px;">
            <div id="ocr-loading-ad-dots" style="display:flex; align-items:center; gap:6px;">
                <!-- Injected dynamically via JS -->
            </div>
            <div style="font-size:0.76rem; color:#94a3b8; font-weight:700; display:flex; align-items:center; gap:5px;">
                <span>💡</span> <span>إعلانات الشركاء المعتمدة في السيطرة ERP - شاشة انتظار المعالجة الذكية</span>
            </div>
        </div>
    </div>

</div>

<!-- OCR Review & Confirmation Modal (Edge-to-Edge 100% Full Screen 3-Column Dashboard) -->
<div id="financial-ocr-review-modal" style="display:none; position:fixed; top:0; left:0; right:var(--sb-collapsed, 62px); bottom:0; width:calc(100vw - var(--sb-collapsed, 62px)); height:100vh; max-width:calc(100vw - var(--sb-collapsed, 62px)); max-height:100vh; background:#020617; z-index:2147483605; padding:6px 8px; margin:0; font-family:'Tajawal',sans-serif; direction:rtl; box-sizing:border-box; overflow:hidden;">
    
    <!-- Modern Expressive Fraud Disclaimer Modal (نافذة إخلاء مسؤولية كشف التزوير العصرية ذات الطابع البنفسجي الفاخر) -->
    <div id="financial-ocr-fraud-disclaimer-modal" style="display:none; position:fixed !important; inset:0 !important; top:0; left:0; width:100vw; height:100vh; background:rgba(2,6,23,0.85); backdrop-filter:blur(18px); -webkit-backdrop-filter:blur(18px); z-index:9999999 !important; align-items:center; justify-content:center; padding:16px; font-family:'Tajawal',sans-serif; direction:rtl; box-sizing:border-box; animation:ocrModalFadeIn 0.25s ease-out;">
        <div style="width:100%; max-width:530px; background:linear-gradient(145deg, rgba(15,23,42,0.98) 0%, rgba(30,16,56,0.98) 55%, rgba(15,23,42,0.98) 100%); border:1.8px solid rgba(192,132,252,0.65); border-radius:24px; box-shadow:0 30px 80px rgba(0,0,0,0.88), 0 0 50px rgba(168,85,247,0.35), inset 0 1px 0 rgba(255,255,255,0.15); padding:26px 24px; color:#fff; display:flex; flex-direction:column; gap:16px; position:relative; animation:ocrModalPopIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
            
            <!-- Glowing Top Ambient Light Bar -->
            <div style="position:absolute; top:0; left:15%; right:15%; height:3px; background:linear-gradient(90deg, transparent, #c084fc, #fbbf24, #c084fc, transparent); border-radius:3px; filter:drop-shadow(0 0 6px rgba(192,132,252,0.8));"></div>

            <!-- Top Header & Icon -->
            <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px;">
                <div style="display:flex; align-items:center; gap:14px;">
                    <!-- Animated Floating Forensic Badge -->
                    <div style="width:54px; height:54px; min-width:54px; border-radius:18px; background:linear-gradient(135deg, rgba(168,85,247,0.35), rgba(126,34,206,0.65)); border:2px solid #d8b4fe; display:flex; align-items:center; justify-content:center; font-size:1.9rem; box-shadow:0 0 25px rgba(168,85,247,0.6); animation:ocrWarningPulse 1.4s infinite alternate;">
                        🕵️‍♂️
                    </div>
                    <div>
                        <div style="display:flex; align-items:center; gap:6px;">
                            <span style="background:rgba(245,158,11,0.22); border:1px solid #fbbf24; color:#fef08a; padding:2px 10px; border-radius:20px; font-size:0.78rem; font-weight:900; letter-spacing:0.3px; display:inline-flex; align-items:center; gap:4px;">
                                <span>⚠️</span> تنبيه:
                            </span>
                            <span style="color:#94a3b8; font-size:0.75rem; font-weight:700;">ذكاء اصطناعي جنائي</span>
                        </div>
                        <h3 style="margin:4px 0 0 0; font-size:1.3rem; font-weight:900; color:#f5d0fe; letter-spacing:-0.3px; line-height:1.2;">كشف التزوير وتدقيق المستندات</h3>
                    </div>
                </div>
                <!-- Close Button -->
                <button type="button" id="btn-fraud-disclaimer-close" style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.15); color:#cbd5e1; width:34px; height:34px; border-radius:10px; font-size:1.1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:all 0.15s ease;" title="إغلاق">✕</button>
            </div>

            <!-- Expressive Core Disclaimer Box -->
            <div style="background:linear-gradient(135deg, rgba(88,28,135,0.35), rgba(30,15,55,0.55)); border:1.8px solid rgba(192,132,252,0.45); border-radius:16px; padding:18px 20px; display:flex; flex-direction:column; gap:12px; box-shadow:0 8px 30px rgba(0,0,0,0.35), inset 0 0 20px rgba(168,85,247,0.15);">
                <div style="display:flex; align-items:flex-start; gap:12px;">
                    <span style="font-size:1.6rem; line-height:1; flex-shrink:0; filter:drop-shadow(0 0 8px rgba(251,191,36,0.8));">⚖️</span>
                    <div style="font-size:1.14rem; font-weight:900; color:#ffffff; line-height:1.65;">
                        <span style="color:#fbbf24; text-shadow:0 0 14px rgba(251,191,36,0.7); font-size:1.24rem;">السيطرة</span> غير مسؤولة عن النتيجة، إنما هو <span style="color:#f5d0fe; background:rgba(168,85,247,0.25); border:1px solid rgba(192,132,252,0.4); padding:1px 8px; border-radius:6px; text-decoration:none;">اجتهاد بالذكاء الاصطناعي</span>.
                    </div>
                </div>
                <div style="color:#cbd5e1; font-size:0.86rem; font-weight:700; line-height:1.6; border-top:1px dashed rgba(255,255,255,0.15); padding-top:10px; display:flex; flex-direction:column; gap:6px;">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="color:#c084fc; font-size:0.9rem;">✦</span>
                        <span>يفحص الذكاء الاصطناعي بيكسلات الصورة، وهندسة الخطوط، وتطابق التفقيط بالحروف مع الأرقام.</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="color:#38bdf8; font-size:0.9rem;">✦</span>
                        <span>النتيجة استرشادية لمساعدة المحاسب، والاعتماد والقرار المالي النهائي يظل دائماً بمسؤولية المنشأة.</span>
                    </div>
                </div>
            </div>

            <!-- Question Prompt Banner -->
            <div style="background:rgba(15,23,42,0.85); border:1.5px solid rgba(56,189,248,0.35); border-radius:14px; padding:12px 16px; display:flex; align-items:center; gap:10px; box-shadow:0 4px 15px rgba(0,0,0,0.3);">
                <span style="font-size:1.35rem; animation:pulseScale 1.2s infinite ease-in-out;">❓</span>
                <span id="ocr-fraud-disclaimer-question" style="color:#7dd3fc; font-size:1.02rem; font-weight:900; line-height:1.4;">هل ترغب في المتابعة وبدء كشف التزوير لهذا المستند؟</span>
            </div>

            <!-- Action Buttons -->
            <div style="display:flex; align-items:center; gap:12px; padding-top:4px;">
                <button type="button" id="btn-fraud-disclaimer-confirm" style="flex:1.5; height:48px; background:linear-gradient(135deg, #9333ea 0%, #7e22ce 50%, #6b21a8 100%); border:2px solid #d8b4fe; color:#ffffff; border-radius:14px; font-size:1.02rem; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; box-shadow:0 4px 25px rgba(168,85,247,0.65); transition:all 0.2s ease;">
                    <span>🔍 نعم، متابعة كشف التزوير</span>
                </button>
                <button type="button" id="btn-fraud-disclaimer-cancel" style="flex:1; height:48px; background:rgba(255,255,255,0.08); border:1.8px solid rgba(255,255,255,0.25); color:#e2e8f0; border-radius:14px; font-size:1rem; font-weight:800; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:6px; transition:all 0.2s ease;">
                    <span>✕ تراجع وإلغاء</span>
                </button>
            </div>

        </div>
    </div>

    <style>
        #ocr-col-middle.ocr-focus-max #ocr-color-legend-bar,
        #ocr-col-middle.ocr-focus-max #ocr-ref-warning-box,
        #ocr-col-middle.ocr-focus-max #ocr-suspicion-warning-box,
        #ocr-col-middle.ocr-focus-max #ocr-sequence-warning-box,
        #ocr-col-middle.ocr-focus-max #ocr-golden-autorefresh-bar { display: none !important; }
        .ocr-batch-card { position: relative; }
        .ocr-batch-card .ocr-hover-ref-pill { opacity: 0; pointer-events: none; transition: opacity 0.14s ease, transform 0.14s ease; transform: translateY(3px); }
        .ocr-batch-card:hover .ocr-hover-ref-pill { opacity: 1; transform: translateY(0); }
        #ocr-col-form .ocr-field-box { padding: 2px 8px !important; border-width: 1px !important; box-shadow: none !important; border-radius: 6px !important; }
        #ocr-col-form .ocr-field-box input { border: none !important; border-right: 1px solid rgba(255,255,255,0.12) !important; border-radius: 0 !important; box-shadow: none !important; background: transparent !important; height: 29px !important; }
        #ocr-col-form #ocr-field-amount { height: 33px !important; font-size: 1.38rem; }
        #ocr-col-form #ocr-amount-tafqeet-box { padding: 2px 6px !important; border-width: 1px !important; box-shadow: none !important; margin-top: 0 !important; }
        #ocr-date-fiscal-warning { display: none !important; }
        #ocr-ad-stage-0, #ocr-ad-stage-1 { height: 175px !important; }
        html.light-theme #financial-ocr-review-modal { background: linear-gradient(155deg, var(--lt-canvas-1, #dfd0b4) 0%, var(--lt-canvas-2, #cbb58e) 100%) !important; color: var(--lt-ink, #000000) !important; }
        html.light-theme #financial-ocr-review-modal .ocr-dashboard-col,
        html.light-theme #financial-ocr-review-modal .ocr-responsive-grid > div { background: linear-gradient(160deg, var(--lt-card-1, #fffcf5) 0%, var(--lt-card-2, #f2e4cc) 100%) !important; border: 2px solid var(--lt-border, #3a1402) !important; color: var(--lt-ink, #000000) !important; box-shadow: 0 6px 20px rgba(0,0,0,0.08) !important; }
        html.light-theme #financial-ocr-review-modal #ocr-batch-container,
        html.light-theme #financial-ocr-review-modal #ocr-color-legend-bar,
        html.light-theme #financial-ocr-review-modal #ocr-reconciliation-bar,
        html.light-theme #financial-ocr-review-modal #ocr-preview-container { background: var(--lt-sub-1, #ffffff) !important; border: 1.5px solid var(--lt-border, #3a1402) !important; color: #000000 !important; }
        html.light-theme #financial-ocr-review-modal #ocr-col-form .ocr-field-box { background: var(--lt-sub-2, #f1e5cf) !important; border: 2px solid var(--lt-border, #3a1402) !important; box-shadow: none !important; }
        html.light-theme #financial-ocr-review-modal #ocr-col-form .ocr-field-box label { color: #000000 !important; -webkit-text-fill-color: #000000 !important; font-weight: 900 !important; }
        html.light-theme #financial-ocr-review-modal #ocr-col-form .ocr-field-box input,
        html.light-theme #financial-ocr-review-modal #ocr-reconcile-target-input { background: #ffffff !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; border: 1.5px solid var(--lt-border, #3a1402) !important; border-radius: 6px !important; font-weight: 900 !important; box-shadow: none !important; }
        html.light-theme #financial-ocr-review-modal #ocr-col-form #ocr-field-amount { background: #ffffff !important; color: #064e3b !important; -webkit-text-fill-color: #064e3b !important; border: 2.5px solid #047857 !important; }
        html.light-theme #financial-ocr-review-modal #ocr-amount-tafqeet-box { background: var(--lt-th-1, #e8d3b0) !important; border: 1.5px solid var(--lt-border, #3a1402) !important; }
        html.light-theme #financial-ocr-review-modal #ocr-field-amount-tafqeet,
        html.light-theme #financial-ocr-review-modal #ocr-field-days-ago,
        html.light-theme #financial-ocr-review-modal #ocr-field-time { color: #000000 !important; -webkit-text-fill-color: #000000 !important; background: #ffffff !important; border-color: var(--lt-border, #3a1402) !important; }
        html.light-theme #financial-ocr-review-modal #ocr-batch-counter-badge,
        html.light-theme #financial-ocr-review-modal #ocr-batch-sum-badge { color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; }
        html.light-theme #financial-ocr-review-modal #ocr-color-legend-bar span { color: #000000 !important; -webkit-text-fill-color: #000000 !important; font-weight: 900 !important; }
        html.light-theme #financial-ocr-review-modal #btn-ocr-filter-all,
        html.light-theme #financial-ocr-review-modal #btn-ocr-focus-mode,
        html.light-theme #financial-ocr-review-modal #btn-batch-refresh-all,
        html.light-theme #financial-ocr-review-modal #btn-restore-original-ocr,
        html.light-theme #financial-ocr-review-modal #btn-ocr-filter-all *,
        html.light-theme #financial-ocr-review-modal #btn-ocr-focus-mode * { background: var(--lt-sub-1, #ffffff) !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; border-color: var(--lt-border, #3a1402) !important; }
        html.light-theme #financial-ocr-review-modal #btn-batch-fraud-current,
        html.light-theme #financial-ocr-review-modal #btn-batch-fraud-current *,
        html.light-theme #financial-ocr-review-modal #btn-batch-fraud-all { background: #6d28d9 !important; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; border-color: #4c1d95 !important; }
        html.light-theme #financial-ocr-review-modal #btn-apply-financial-ocr,
        html.light-theme #financial-ocr-review-modal #btn-apply-financial-ocr *,
        html.light-theme #financial-ocr-review-modal #btn-apply-single-financial-ocr,
        html.light-theme #financial-ocr-review-modal #btn-apply-single-financial-ocr *,
        html.light-theme #financial-ocr-review-modal #ocr-preview-status-banner,
        html.light-theme #financial-ocr-review-modal #ocr-preview-status-banner *,
        html.light-theme #financial-ocr-review-modal #ocr-ai-reason-box,
        html.light-theme #financial-ocr-review-modal #ocr-ai-reason-box * { color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; }
        html.light-theme #financial-ocr-review-modal #ocr-col-form > div > div:last-child button,
        html.light-theme #financial-ocr-review-modal #ocr-col-form > div > div:last-child div { background: var(--lt-sub-1, #ffffff) !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; border: 1.5px solid var(--lt-border, #3a1402) !important; }
        html.light-theme #financial-ocr-review-modal #ocr-col-form > div > div:last-child span { color: #000000 !important; -webkit-text-fill-color: #000000 !important; }
        /* Full-Height Batch Receipts Default Clean Mode (الوضع الافتراضي النظيف: إظهار البحث والفلاتر والإشعارات والأزرار السفلية فقط، وإظهار التفاصيل عند الطلب) */
        #ocr-col-middle.ocr-batch-fullheight { padding: 5px 6px !important; }
        #ocr-col-middle.ocr-batch-fullheight #ocr-col-middle-summary-row,
        #ocr-col-middle.ocr-batch-fullheight #ocr-col-middle-actions-row,
        #ocr-col-middle.ocr-batch-fullheight #ocr-smart-analytics-bar,
        #ocr-col-middle.ocr-batch-fullheight #ocr-color-legend-bar { display: none !important; }
        #ocr-col-middle.ocr-batch-fullheight #ocr-batch-container { margin-bottom: 4px !important; flex: 1 1 100% !important; height: 100% !important; border-color: #38bdf8 !important; }
        #ocr-col-middle:not(.ocr-batch-fullheight) #btn-ocr-expand-batch { background: linear-gradient(135deg, #f59e0b, #d97706) !important; border-color: #fde68a !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; }
        #ocr-smart-search-bar button { height: 23px !important; font-size: 0.58rem !important; padding: 0 5px !important; line-height: 1 !important; }
        #ocr-smart-search-bar #btn-ocr-top-mini-refresh { width: 22px !important; min-width: 22px !important; padding: 0 !important; font-size: 0.66rem !important; }
        #ocr-smart-search-bar #ocr-batch-search-input { height: 23px !important; font-size: 0.62rem !important; padding: 0 6px !important; }
        #ocr-col-middle-footer-row button { height: 31px !important; font-size: 0.72rem !important; font-weight: 900 !important; padding: 0 4px !important; line-height: 1.1 !important; letter-spacing: 0 !important; border-radius: 7px !important; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; text-shadow: 0 1px 2px rgba(0,0,0,0.45) !important; box-shadow: 0 2px 6px rgba(0,0,0,0.35), inset 0 1px 0 rgba(255,255,255,0.22) !important; }
        #ocr-col-middle-footer-row button span { font-size: 0.72rem !important; font-weight: 900 !important; line-height: 1.1 !important; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; }
        #ocr-col-middle-footer-row #btn-apply-financial-ocr { background: linear-gradient(135deg, #059669, #047857) !important; border: 1.5px solid #34d399 !important; }
        #ocr-col-middle-footer-row #btn-purge-duplicates { background: linear-gradient(135deg, #dc2626, #991b1b) !important; border: 1.5px solid #f87171 !important; }
        #ocr-col-middle-footer-row #btn-purge-all { background: linear-gradient(135deg, #334155, #0f172a) !important; border: 1.5px solid #94a3b8 !important; }
        #ocr-col-middle-footer-row #btn-apply-single-financial-ocr { background: linear-gradient(135deg, #0284c7, #0369a1) !important; border: 1.5px solid #38bdf8 !important; }
        #ocr-col-middle-footer-row #btn-footer-fraud-check { background: linear-gradient(135deg, #7e22ce, #581c87) !important; border: 1.5px solid #c084fc !important; }
        #ocr-card-hover-bar,
        #ocr-golden-autorefresh-bar,
        #ocr-ref-warning-box,
        #ocr-suspicion-warning-box,
        #ocr-sequence-warning-box,
        html body #ocr-col-form button.mg-vf-mic-btn { display: none !important; }
    </style>
    <!-- Three-Column Master Grid: زيادة اليمين 5% (1.78fr) وإنقاصها من اليسار (0.965fr) -->
    <div class="ocr-responsive-grid" style="width:100%; height:100%; min-height:0; display:grid; grid-template-columns: minmax(0, 1.78fr) minmax(0, 1.255fr) minmax(0, 0.965fr); gap:8px; overflow:hidden; overflow-x:auto; direction:rtl; box-sizing:border-box;">
            
            <!-- PART 1 (القسم الأول الأيمن الأوسع): السندات، الإجمالي، معرض الكروت الحمراء الموسع، وأزرار الحفظ والاعتماد -->
            <div id="ocr-col-middle" class="ocr-dashboard-col ocr-batch-fullheight" style="height:100%; min-height:0; max-height:100%; display:flex; flex-direction:column; justify-content:space-between; background:rgba(15,23,42,0.98); border:1.5px solid rgba(56,189,248,0.25); border-radius:10px; padding:8px 10px; overflow:hidden; direction:rtl; box-sizing:border-box; min-width:300px;">
                
                <div style="display:flex; flex-direction:column; height:100%; min-height:0; max-height:100%; overflow:hidden; justify-content:space-between;">
                    
                    <!-- Section Top Elements -->
                    <div style="display:flex; flex-direction:column; flex:1 1 0; min-height:0; overflow:hidden;">

                        <!-- شريط علوي مهذب وأنيق: (من | إلى) + خروج + إضافة وتحديث في صف واحد متناسق -->
                        <div id="ocr-3col-from-to-bar" style="display:grid; grid-template-columns:1fr 1fr auto; align-items:center; gap:5px; background:linear-gradient(135deg,rgba(15,23,42,0.98),rgba(2,6,23,0.99)); border:1.3px solid rgba(56,189,248,0.42); border-radius:8px; padding:4px 6px; margin-bottom:4px; direction:rtl; flex-shrink:0; box-sizing:border-box;">
                            <div style="display:flex; align-items:center; gap:4px; min-width:0; background:rgba(2,6,23,0.82); border:1px solid rgba(56,189,248,0.4); border-radius:6px; padding:0 7px; height:25px; box-sizing:border-box;">
                                <span style="font-size:0.72rem; font-weight:900; color:#7dd3fc; white-space:nowrap;">من:</span>
                                <input type="hidden" id="ocr-3col-from-id" value="">
                                <input type="text" id="ocr-3col-from-name" readonly tabindex="-1" value="" placeholder="—" style="flex:1; min-width:0; background:transparent; color:#fde047; border:none; padding:0; font-family:'Cairo','Tajawal',sans-serif; font-size:0.80rem; font-weight:900; outline:none; cursor:default; pointer-events:none;">
                            </div>
                            <div style="display:flex; align-items:center; gap:4px; min-width:0; background:rgba(2,6,23,0.82); border:1px solid rgba(245,158,11,0.4); border-radius:6px; padding:0 7px; height:25px; box-sizing:border-box;">
                                <span style="font-size:0.72rem; font-weight:900; color:#fde047; white-space:nowrap;">إلى:</span>
                                <input type="hidden" id="ocr-3col-to-id" value="">
                                <input type="text" id="ocr-3col-to-name" readonly tabindex="-1" value="" placeholder="—" style="flex:1; min-width:0; background:transparent; color:#6ee7b7; border:none; padding:0; font-family:'Cairo','Tajawal',sans-serif; font-size:0.80rem; font-weight:900; outline:none; cursor:default; pointer-events:none;">
                            </div>
                            <div style="display:flex; align-items:center; gap:3px; flex-shrink:0;">
                                <button type="button" onclick="FinancialOCR.triggerUploadAgain()" style="width:25px; height:25px; border-radius:6px; background:rgba(16,185,129,0.22); border:1px solid #10b981; color:#34d399; font-size:0.74rem; font-weight:900; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; padding:0;" title="إضافة إشعارات للدفعة">➕</button>
                                <button type="button" id="btn-ocr-top-mini-refresh" onclick="FinancialOCR.rescanAllBatchItems(false)" style="width:25px; height:25px; border-radius:6px; background:rgba(56,189,248,0.2); border:1px solid #38bdf8; color:#e0f2fe; font-size:0.72rem; font-weight:900; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; padding:0;" title="إعادة فحص الدفعة">🔄</button>
                                <button type="button" onclick="FinancialOCR.closeReviewModal()" style="height:25px; padding:0 8px; border-radius:6px; background:linear-gradient(135deg,#dc2626,#991b1b) !important; border:1px solid #fecaca !important; color:#ffffff !important; -webkit-text-fill-color:#ffffff !important; font-size:0.68rem !important; font-weight:900; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; white-space:nowrap;" title="خروج وإغلاق الشاشة">✕ خروج</button>
                            </div>
                        </div>
                        
                        <!-- Row 1: إجمالي السندات والمبلغ والمطالب واضحة بالكامل في الشريط الأخضر بدون أي اختفاء -->
                        <div id="ocr-col-middle-summary-row" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px; background:linear-gradient(135deg, rgba(6,78,59,0.85), rgba(15,23,42,0.96)); border:1.5px solid #10b981; border-radius:10px; padding:6px 10px; box-shadow:0 0 16px rgba(16,185,129,0.32); flex-shrink:0; box-sizing:border-box;">
                            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; min-width:0;">
                                <span style="font-size:0.82rem; font-weight:900; color:#a7f3d0; white-space:nowrap; display:inline-flex; align-items:center; gap:3px;">
                                    <span>💰</span> <span id="ocr-batch-counter-badge">إجمالي (1 سند):</span>
                                </span>
                                <div id="ocr-batch-sum-badge" style="font-size:1.26rem; font-weight:900; color:#34d399; font-family:'Bahnschrift','Segoe UI','Tajawal',sans-serif; font-variant-numeric:tabular-nums; letter-spacing:-0.2px; text-shadow:0 0 14px rgba(16,185,129,0.6); line-height:1.1; white-space:nowrap;">
                                    0 SDG
                                </div>
                            </div>
                            <div id="ocr-reconciliation-bar" style="display:flex; align-items:center; gap:5px; background:rgba(15,23,42,0.8); border:1.2px solid rgba(56,189,248,0.45); border-radius:7px; padding:3px 7px; flex-shrink:0; box-sizing:border-box;">
                                <span style="font-size:0.74rem; color:#38bdf8; font-weight:900; white-space:nowrap;">⚖️ المطالب:</span>
                                <input type="text" id="ocr-reconcile-target-input" oninput="FinancialOCR.handleReconciliationInput(this)" placeholder="المبلغ..." style="width:94px; height:22px; background:#0f172a; border:1.2px solid #38bdf8; border-radius:5px; color:#ffffff; font-family:'Consolas','Bahnschrift',monospace; font-size:0.80rem; font-weight:900; padding:0 5px; text-align:center; outline:none; direction:ltr !important;" title="أدخل إجمالي كشف الحساب لمطابقته مع الدفعة">
                                <div id="ocr-reconcile-status" style="display:flex; align-items:center; gap:3px; font-size:0.70rem; font-weight:900; white-space:nowrap;">
                                    <span style="color:#94a3b8; font-size:0.68rem;">مطابقة</span>
                                </div>
                            </div>
                        </div>

                        <div id="ocr-col-middle-actions-row" style="display:none;"><span id="ocr-count-all-pills">0</span><span id="ocr-count-issues-pills">0</span><span id="ocr-focus-status-text"></span></div>

                        <!-- Live Background Streaming Progress Indicator (Option B) -->
                        <div id="ocr-streaming-indicator" style="display:none; align-items:center; justify-content:space-between; gap:8px; background:linear-gradient(135deg, rgba(14,165,233,0.2), rgba(2,132,199,0.3)); border:1.5px solid #38bdf8; border-radius:8px; padding:5px 10px; margin-bottom:6px; flex-shrink:0; box-shadow:0 0 15px rgba(56,189,248,0.35);">
                            <div style="display:flex; align-items:center; gap:6px;">
                                <span style="display:inline-block; animation:pulseScale 1s ease-in-out infinite;">
                                    <img src="assets/logo.png?v=saytara_gold_v4" style="width:16px; height:16px; object-fit:contain; border-radius:50%; vertical-align:middle;">
                                </span>
                                <span id="ocr-streaming-text" style="font-size:0.83rem; font-weight:900; color:#e0f2fe;">جاري استكمال مسح بقية المستندات في الخلفية...</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:5px; flex-shrink:0;">
                                <span id="ocr-streaming-badge" style="background:#0284c7; color:#fff; padding:2px 8px; border-radius:12px; font-size:0.75rem; font-weight:900; font-family:'Consolas',monospace; box-shadow:0 0 8px rgba(56,189,248,0.5);">4 / 7</span>
                                <button type="button" onclick="FinancialOCR.cancelAndExitLoading(true)" title="إيقاف الفحص والخروج" style="padding:2px 8px; border-radius:7px; background:#dc2626; border:1px solid #fecaca; color:#ffffff; font-size:0.72rem; font-weight:900; cursor:pointer;">✕ خروج</button>
                            </div>
                        </div>

                        <!-- شريط البحث والفلاتر الموحد المهذب -->
                        <div id="ocr-smart-search-bar" style="display:flex; align-items:center; gap:4px; margin:4px 0; flex-shrink:0; direction:rtl;">
                            <div style="position:relative; flex:1; min-width:0;">
                                <input type="text" id="ocr-batch-search-input" oninput="FinancialOCR.setBatchSearch(this.value)" placeholder="🔍 بحث في الإشعارات..." style="width:100%; height:25px; background:rgba(2,6,23,0.88); border:1.2px solid rgba(56,189,248,0.42); border-radius:6px; color:#f8fafc; font-size:0.70rem !important; font-weight:800; padding:0 8px; outline:none; box-sizing:border-box;" />
                            </div>
                            <button type="button" id="btn-ocr-rev-all" onclick="FinancialOCR.setReviewFilter('all')" style="height:25px; padding:0 7px; border-radius:6px; background:rgba(56,189,248,0.26); border:1px solid #38bdf8; color:#e0f2fe; font-size:0.64rem !important; font-weight:900; cursor:pointer; white-space:nowrap; flex-shrink:0;">الكل</button>
                            <button type="button" id="btn-ocr-rev-done" onclick="FinancialOCR.setReviewFilter('reviewed')" style="height:25px; padding:0 6px; border-radius:6px; background:#02040a; border:1px solid rgba(250,204,21,0.55); color:#facc15; font-size:0.64rem !important; font-weight:900; cursor:pointer; white-space:nowrap; flex-shrink:0;">✓ مراجعة</button>
                            <button type="button" id="btn-ocr-rev-pending" onclick="FinancialOCR.setReviewFilter('unreviewed')" style="height:25px; padding:0 6px; border-radius:6px; background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.2); color:#cbd5e1; font-size:0.64rem !important; font-weight:900; cursor:pointer; white-space:nowrap; flex-shrink:0;">غير مراجعة</button>
                            <button type="button" id="btn-ocr-focus-mode" onclick="FinancialOCR.toggleFocusMode()" style="height:25px; padding:0 7px; border-radius:6px; background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.22); color:#cbd5e1; font-size:0.64rem !important; font-weight:900; cursor:pointer; white-space:nowrap; flex-shrink:0;" title="تركيز على البطاقات">⚡ تركيز</button>
                            <button type="button" id="btn-ocr-expand-batch" onclick="FinancialOCR.toggleBatchFullHeight()" style="height:25px; padding:0 7px; border-radius:6px; background:linear-gradient(135deg,#0284c7,#0369a1); border:1px solid #38bdf8; color:#ffffff; font-size:0.64rem !important; font-weight:900; cursor:pointer; white-space:nowrap; flex-shrink:0;" title="إظهار أو إخفاء التفاصيل ودلالات الألوان">تفاصيل</button>
                        </div>

                        <!-- Smart Anomaly Detection & Financial Trend Strip (رصد الانحرافات وتحليل الدفعة) -->
                        <div id="ocr-smart-analytics-bar" style="display:flex; align-items:center; justify-content:space-between; gap:6px; background:linear-gradient(135deg, rgba(15,23,42,0.92), rgba(2,6,23,0.95)); border:1px solid rgba(250,204,21,0.28); border-radius:6px; padding:3px 7px; margin-bottom:4px; font-size:0.67rem; font-weight:800; color:#cbd5e1; direction:rtl; flex-shrink:0; flex-wrap:wrap;">
                            <span id="ocr-analytics-progress" style="color:#facc15;">✓ مراجعة: 0 / 0</span>
                            <span id="ocr-analytics-stats" style="color:#7dd3fc;">المتوسط: 0 | الأعلى: 0</span>
                            <span id="ocr-analytics-anomaly" style="color:#34d399;">🛡️ لا توجد انحرافات</span>
                        </div>

                        <!-- Row 3: Gallery of Cards (معرض الشيكات والإشعارات الموسع - يتمدد ديناميكياً ويحتوي شريط تمرير داخلي) -->
                        <div id="ocr-batch-container" style="display:flex; flex-direction:column; flex:1 1 0; min-height:80px; overflow:hidden; background:rgba(10,15,30,0.6); border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:4px; margin-bottom:4px; box-sizing:border-box;">
                            <div id="ocr-batch-tabs" style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:5px; align-content:start; width:100%; height:100%; overflow-y:auto; padding:3px; scrollbar-width:thin; box-sizing:border-box;">
                            </div>
                            <style>.ocr-batch-card.ocr-card-reviewed,html.light-theme .ocr-batch-card.ocr-card-reviewed{background:#000000 !important;background-image:linear-gradient(135deg,#000000 0%,#0f172a 100%) !important;border:2px solid #facc15 !important;border-right:5px solid #facc15 !important;box-shadow:0 0 12px rgba(250,204,21,0.55) !important;color:#facc15 !important;}.ocr-batch-card.ocr-card-reviewed .ocr-card-amt-txt,html.light-theme .ocr-batch-card.ocr-card-reviewed .ocr-card-amt-txt{color:#facc15 !important;-webkit-text-fill-color:#facc15 !important;}</style>
                            <div id="ocr-card-hover-popover" style="display:none; position:fixed; z-index:2147483646; max-width:290px; padding:7px 10px; border-radius:8px; background:rgba(2,6,23,0.97); border:1.5px solid #38bdf8; box-shadow:0 10px 28px rgba(0,0,0,0.85); color:#f8fafc; font-size:0.70rem; font-weight:800; line-height:1.45; direction:rtl; pointer-events:none; backdrop-filter:blur(10px);"></div>
                        </div>

                        <!-- دليل دلالات ألوان البطاقات المعتمد (يختفي في وضع التركيز لتوسيع مساحة البطاقات) -->
                        <div id="ocr-color-legend-bar" style="display:flex; align-items:center; justify-content:space-between; gap:4px; background:rgba(15,23,42,0.92); border:1px solid rgba(255,255,255,0.12); border-radius:8px; padding:4px 8px; margin-bottom:5px; font-size:0.68rem; font-weight:800; direction:rtl; flex-shrink:0; box-sizing:border-box;">
                            <div style="display:flex; align-items:center; gap:3px; color:#34d399;" title="المستند سليم ومكتمل بنسبة 100% وجاهز للاعتماد الفوري">
                                <span style="width:8px; height:8px; border-radius:50%; background:#10b981; box-shadow:0 0 6px #10b981; display:inline-block;"></span>
                                <span>أخضر: سليم (مار طوالي)</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:3px; color:#67e8f9;" title="المستند سليم ومار ولكن مقطوع في التصوير أو ناقص رقم العملية">
                                <span style="width:8px; height:8px; border-radius:50%; background:#06b6d4; box-shadow:0 0 6px #06b6d4; display:inline-block;"></span>
                                <span>🔷 أزرق: ✂️ مقطوع / 🔢 رقم غير ظاهر</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:3px; color:#f87171;" title="رقم المعاملة مسجل مسبقاً في النظام أو متكرر بالدفعة">
                                <span style="width:8px; height:8px; border-radius:50%; background:#ef4444; box-shadow:0 0 6px #ef4444; display:inline-block;"></span>
                                <span>أحمر: مكرر</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:3px; color:#fbbf24;" title="المبلغ صفري أو بيانات الإشعار غير واضحة ويحتاج مراجعة">
                                <span style="width:8px; height:8px; border-radius:50%; background:#f59e0b; box-shadow:0 0 6px #f59e0b; display:inline-block;"></span>
                                <span>ذهبي: غير واضح</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:3px; color:#c084fc;" title="اشتباه تزوير أو تعديل رقمي أو عدم تطابق في تفقيط ومبالغ الشيك/الإشعار">
                                <span style="width:8px; height:8px; border-radius:50%; background:#a855f7; box-shadow:0 0 6px #a855f7; display:inline-block;"></span>
                                <span>🟣 بنفسجي: تزوير (%)</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:3px; color:#f9a8d4;" title="شاشة تفاصيل حركة بنكية (سليمة ومارة ومميزة بصرياً عن إشعار التحويل المباشر)">
                                <span style="width:8px; height:8px; border-radius:50%; background:#ec4899; box-shadow:0 0 6px #ec4899; display:inline-block;"></span>
                                <span>🩷 فوشيا: 📋 تفاصيل حركة</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:3px; color:#fdba74;" title="إشعار بنكي ورقي مصور بالكاميرا: برتقالي فاتح للورقة المستقيمة، ونحاسي غامق للورقة المائلة أو المقوسة">
                                <span style="width:8px; height:8px; border-radius:50%; background:linear-gradient(135deg,#fb923c 50%,#9a3412 50%); box-shadow:0 0 6px #ea580c; display:inline-block;"></span>
                                <span>🟧 نحاسي: 📄 ورقي (فاتح مستقيم/غامق مائل)</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:3px; color:#facc15;" title="البطاقة التي تم النقر عليها ومراجعتها (كليك يمين لإلغاء التمييز)">
                                <span style="width:8px; height:8px; border-radius:50%; background:#02040a; border:1.5px solid #facc15; box-shadow:0 0 6px #facc15; display:inline-block;"></span>
                                <span>✓ أسود/أصفر: تمت مراجعتها</span>
                            </div>
                        </div>

                        <!-- شريط التنبيه اللحظي للتدقيق التلقائي للإشعارات الذهبية غير الواضحة -->
                        <div id="ocr-golden-autorefresh-bar" style="display:none; align-items:center; justify-content:space-between; gap:6px; background:linear-gradient(135deg, rgba(180,83,9,0.35), rgba(120,53,15,0.45)); border:1.2px solid #f59e0b; border-radius:8px; padding:4px 10px; margin-bottom:6px; font-size:0.73rem; font-weight:800; color:#fef3c7; direction:rtl; flex-shrink:0; box-shadow:0 0 12px rgba(245,158,11,0.3);">
                            <div style="display:flex; align-items:center; gap:6px;">
                                <span style="display:inline-block; animation:ocrSpinRing 1s linear infinite; font-size:0.85rem;">🔄</span>
                                <span id="ocr-golden-autorefresh-text">جاري التدقيق والريفريش التلقائي للإشعارات الذهبية غير الواضحة للتأكد منها...</span>
                            </div>
                            <span id="ocr-golden-autorefresh-badge" style="background:#b45309; color:#fff; padding:2px 7px; border-radius:4px; font-size:0.68rem; font-weight:900;">تدقيق تلقائي ⚡</span>
                        </div>

                        <!-- Row 4: Emergency Duplicate Warning Banner (تحت التحويلات مباشرة) -->
                        <div id="ocr-ref-warning-box" style="display:none; flex-direction:column; gap:3px; background:linear-gradient(135deg, rgba(220,38,38,0.45), rgba(153,27,27,0.55)); border:1.5px solid #ef4444; color:#fff; padding:6px 10px; border-radius:8px; box-shadow:0 0 20px rgba(239,68,68,0.7); animation:ocrEmergencyGlow 0.9s infinite alternate; margin-bottom:6px; flex-shrink:0;">
                            <div style="display:flex; align-items:center; justify-content:space-between;">
                                <div style="display:flex; align-items:center; gap:6px; font-size:0.82rem; font-weight:900; color:#fef2f2;">
                                    <span>🚨</span>
                                    <span>تحذير مالي: رقم التحويلة مسجل مسبقاً!</span>
                                </div>
                                <span style="background:#b91c1c; color:#fff; padding:2px 6px; border-radius:4px; font-size:0.7rem; font-weight:900;">خطر ازدواجية الصرف</span>
                            </div>
                            <div id="ocr-ref-warning-text" style="font-size:0.76rem; font-weight:800; color:#fee2e2; line-height:1.2; background:rgba(0,0,0,0.35); padding:3px 8px; border-radius:4px; border-right:3px solid #ef4444;">
                                رقم التحويلة مكرر في النظام!
                            </div>
                        </div>

                        <!-- Row 4-B: Forensic Tampering Warning Banner (تحذير اشتباه تزوير وتلاعب) -->
                        <div id="ocr-suspicion-warning-box" style="display:none; flex-direction:column; gap:4px; background:linear-gradient(135deg, rgba(88,28,135,0.85), rgba(59,7,100,0.92)); border:1.5px solid #a855f7; color:#fff; padding:6px 10px; border-radius:8px; box-shadow:0 0 20px rgba(168,85,247,0.7); animation:ocrWarningPulse 1.2s infinite alternate; margin-bottom:6px; flex-shrink:0;">
                            <div style="display:flex; align-items:center; justify-content:space-between;">
                                <div style="display:flex; align-items:center; gap:6px; font-size:0.82rem; font-weight:900; color:#f3e8ff;">
                                    <span>🕵️‍♂️</span>
                                    <span>فحص الأمان: اشتباه تزوير وتلاعب رقمي!</span>
                                </div>
                                <span id="ocr-suspicion-badge-percent" style="background:#7e22ce; color:#fdf4ff; border:1px solid #c084fc; padding:2px 8px; border-radius:4px; font-size:0.75rem; font-weight:900;">نسبة الاشتباه: 0%</span>
                            </div>
                            <div id="ocr-suspicion-warning-text" style="font-size:0.76rem; font-weight:700; color:#e9d5ff; line-height:1.3; background:rgba(0,0,0,0.4); padding:4px 8px; border-radius:4px; border-right:3px solid #a855f7;">
                                تم رصد مؤشرات تلاعب رقمي أو عدم تطابق في بيانات المستند.
                            </div>
                            <div style="display:flex; gap:6px; margin-top:3px;">
                                <button type="button" onclick="FinancialOCR.openSuspicionDetailsModal()" style="flex:1; background:linear-gradient(135deg, #9333ea, #7e22ce); border:1px solid #c084fc; color:#fff; font-size:0.75rem; font-weight:800; padding:4px 8px; border-radius:5px; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:4px;">
                                    <span>🔍</span> <span>تفاصيل الفحص الجنائي</span>
                                </button>
                                <button type="button" onclick="FinancialOCR.openWhatsAppCustomerCheck()" style="background:#25d366; border:1px solid #4ade80; color:#fff; font-size:0.75rem; font-weight:800; padding:4px 10px; border-radius:5px; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:4px;">
                                    <span>💬</span> <span>مراسلة العميل</span>
                                </button>
                            </div>
                        </div>

                        <!-- Row 4-C: Sequence Anomaly Warning Banner (تحذير شذوذ التسلسل الزمني لرقم العملية) -->
                        <div id="ocr-sequence-warning-box" style="display:none; flex-direction:column; gap:4px; background:linear-gradient(135deg, rgba(112,26,117,0.92), rgba(74,4,78,0.96)); border:1.8px solid #f472b6; color:#fff; padding:6px 10px; border-radius:8px; box-shadow:0 0 20px rgba(244,114,182,0.65); animation:ocrWarningPulse 1.2s infinite alternate; margin-bottom:6px; flex-shrink:0;">
                            <div style="display:flex; align-items:center; justify-content:space-between;">
                                <div style="display:flex; align-items:center; gap:6px; font-size:0.82rem; font-weight:900; color:#fdf2f8;">
                                    <span>📉</span>
                                    <span>شذوذ تسلسل رقم العملية مع التاريخ (انعكاس مريب)!</span>
                                </div>
                                <span id="ocr-sequence-badge" style="background:#be185d; color:#fff; border:1px solid #f472b6; padding:2px 8px; border-radius:4px; font-size:0.72rem; font-weight:900;">تراجع تسلسلي ⚠️</span>
                            </div>
                            <div id="ocr-sequence-warning-text" style="font-size:0.76rem; font-weight:700; color:#fce7f3; line-height:1.3; background:rgba(0,0,0,0.4); padding:4px 8px; border-radius:4px; border-right:3px solid #f472b6;">
                                رقم العملية في هذا الإشعار أصغر من عملية سابقة بتاريخ أقدم لنفس البنك!
                            </div>
                        </div>

                    </div>

                    <!-- Row 5: 5 أزرار متساوية المقاس تماماً ومختصرة وبخط مصغر متناسق (حفظ الكل، المكرر، حذف الكل، حفظ السند، التزوير) -->
                    <div id="ocr-col-middle-footer-row" style="display:flex; flex-direction:column; flex-shrink:0; margin-top:auto; padding-top:4px; border-top:1px solid rgba(255,255,255,0.12); background:rgba(15,23,42,0.98); z-index:20;">
                        <div style="display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:3px; width:100%;">
                            <button type="button" id="btn-apply-financial-ocr" onclick="FinancialOCR.applyToActiveScreen()" style="width:100%; height:27px; background:linear-gradient(135deg, #059669, #047857); border:1px solid rgba(52,211,153,0.5); color:#fff; padding:0 2px; border-radius:6px; font-size:0.60rem; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:2px; white-space:nowrap; overflow:hidden;" title="حفظ واعتماد السندات السليمة">
                                <span style="font-size:0.66rem;">💾</span> <span id="btn-apply-text">حفظ الكل</span>
                            </button>
                            <button type="button" id="btn-purge-duplicates" onclick="FinancialOCR.purgeDuplicateItems()" style="width:100%; height:27px; background:linear-gradient(135deg, rgba(220,38,38,0.35), rgba(185,28,28,0.55)); border:1px solid #ef4444; color:#fca5a5; padding:0 2px; border-radius:6px; font-size:0.60rem; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:2px; white-space:nowrap; overflow:hidden;" title="استبعاد جميع الإشعارات المكررة">
                                <span style="font-size:0.66rem;">🚨</span> <span>المكرر</span>
                            </button>
                            <button type="button" id="btn-purge-all" onclick="FinancialOCR.purgeAllItems()" style="width:100%; height:27px; background:linear-gradient(135deg, rgba(71,85,105,0.4), rgba(30,41,59,0.6)); border:1px solid rgba(239,68,68,0.45); color:#cbd5e1; padding:0 2px; border-radius:6px; font-size:0.60rem; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:2px; white-space:nowrap; overflow:hidden;" title="استبعاد الكل">
                                <span style="font-size:0.66rem;">🗑️</span> <span>حذف الكل</span>
                            </button>
                            <button type="button" id="btn-apply-single-financial-ocr" onclick="FinancialOCR.applyCurrentItemOnly()" style="width:100%; height:27px; background:linear-gradient(135deg, rgba(14,165,233,0.35), rgba(2,132,199,0.5)); border:1px solid #38bdf8; color:#ffffff; padding:0 2px; border-radius:6px; font-size:0.60rem; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:2px; white-space:nowrap; overflow:hidden;" title="حفظ واعتماد هذا السند فقط">
                                <span id="btn-apply-single-text">حفظ السند</span>
                            </button>
                            <button type="button" id="btn-footer-fraud-check" onclick="FinancialOCR.rescanCurrentItem(true)" style="width:100%; height:27px; background:linear-gradient(135deg, rgba(168,85,247,0.35), rgba(126,34,206,0.52)); border:1px solid #c084fc; color:#f5d0fe; padding:0 2px; border-radius:6px; font-size:0.60rem; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:2px; white-space:nowrap; overflow:hidden;" title="فحص جنائي للتزوير للإشعار الحالي">
                                <span style="font-size:0.66rem;">🕵️‍♂️</span> <span>التزوير</span>
                            </button>
                        </div>
                        <span id="ocr-doc-summary" style="display:none;"></span>
                    </div>

            </div>

            </div>

            <!-- PART 2 (الثلث الأوسط - المنتصف): صورة التحويل أو الشيك المصرفي (100% Height Top-to-Bottom in the Center) -->
            <div id="ocr-col-image" class="ocr-dashboard-col" style="height:100%; min-height:0; display:flex; flex-direction:column; background:#010409; border:1.5px solid rgba(56,189,248,0.25); border-radius:10px; position:relative; overflow:hidden; direction:rtl; box-sizing:border-box;">
                <!-- Floating Controls: Top Left (Rotate, Rescan, In-Place Zoom & Lightbox Zoom) -->
                <div style="position:absolute; top:8px; left:8px; z-index:20; display:flex; align-items:center; gap:5px;">
                    <button type="button" onclick="FinancialOCR.rotatePreviewImage()" style="background:rgba(15,23,42,0.88); border:1px solid rgba(255,255,255,0.25); color:#e2e8f0; font-size:0.78rem; padding:4px 9px; border-radius:6px; cursor:pointer; font-weight:800; backdrop-filter:blur(10px); display:flex; align-items:center; gap:3px; box-shadow:0 4px 15px rgba(0,0,0,0.6);" title="تدوير الصورة 90 درجة">
                        <span>🔄</span> تدوير
                    </button>
                    <button type="button" onclick="FinancialOCR.rescanCurrentItem(false)" style="background:linear-gradient(135deg, rgba(56,189,248,0.35), rgba(14,165,233,0.45)); border:1.5px solid #38bdf8; color:#e0f2fe; font-size:0.78rem; padding:4px 9px; border-radius:6px; cursor:pointer; font-weight:900; backdrop-filter:blur(10px); display:flex; align-items:center; gap:3px; box-shadow:0 0 12px rgba(56,189,248,0.4);" title="إعادة قراءة المستند بدون فحص جنائي">
                        <span><img src="assets/logo.png?v=saytara_gold_v4" style="width:14px; height:14px; object-fit:contain; border-radius:50%; vertical-align:middle; display:inline-block;"></span> إعادة قراءة
                    </button>
                    <button type="button" id="btn-ocr-crop-copy" onclick="FinancialOCR.startImageTextCopySelection()" style="background:linear-gradient(135deg, rgba(245,158,11,0.38), rgba(217,119,6,0.52)); border:1.5px solid #fbbf24; color:#fef08a; font-size:0.78rem; padding:4px 9px; border-radius:6px; cursor:pointer; font-weight:900; backdrop-filter:blur(10px); display:flex; align-items:center; gap:3px; box-shadow:0 0 12px rgba(245,158,11,0.4);" title="حدّد بالماوس على أي رقم أو نص في الصورة لنسخه مباشرة (مثل رقم العملية أو التاريخ)">
                        <span>✂️</span> نسخ من الصورة
                    </button>
                    <!-- زر الحجم الكامل / تركيز البيانات -->
                    <button type="button" id="btn-full-size-preview" onclick="FinancialOCR.toggleFullSizeView()" style="background:rgba(15,23,42,0.88); border:1.2px solid #10b981; color:#a7f3d0; font-size:0.78rem; padding:4px 9px; border-radius:6px; cursor:pointer; font-weight:800; backdrop-filter:blur(10px); display:flex; align-items:center; gap:3px; box-shadow:0 4px 15px rgba(0,0,0,0.6);" title="عرض الإشعار بالحجم الكامل أو تركيز البيانات">
                        <span>⛶</span> <span id="btn-full-size-text">الحجم الكامل</span>
                    </button>
                    <!-- In-Place Zoom Bar (تكبير / تصغير / إعادة ضبط / نسبة التكبير بالرولا) -->
                    <div style="display:flex; align-items:center; gap:2px; background:rgba(15,23,42,0.88); border:1.2px solid rgba(56,189,248,0.4); border-radius:6px; padding:2px 4px; backdrop-filter:blur(10px); box-shadow:0 4px 15px rgba(0,0,0,0.5);">
                        <button type="button" onclick="FinancialOCR.zoomInPreview()" style="background:none; border:none; color:#7dd3fc; font-weight:900; font-size:0.85rem; cursor:pointer; padding:2px 5px; line-height:1;" title="تكبير بالماوس أو الرولا (+)">🔍+</button>
                        <button type="button" onclick="FinancialOCR.zoomOutPreview()" style="background:none; border:none; color:#7dd3fc; font-weight:900; font-size:0.85rem; cursor:pointer; padding:2px 5px; line-height:1;" title="تصغير بالماوس أو الرولا (-)">🔍-</button>
                        <button type="button" id="ocr-preview-zoom-badge" onclick="FinancialOCR.resetPreviewZoom()" style="background:rgba(56,189,248,0.22); border:1px solid #38bdf8; color:#e0f2fe; font-weight:900; font-size:0.75rem; border-radius:4px; cursor:pointer; padding:1px 6px; font-family:'Consolas',monospace; line-height:1.2;" title="نسبة التكبير - انقر لإعادة الضبط 100%">100%</button>
                    </div>
                    <button type="button" onclick="FinancialOCR.openZoomViewer()" style="background:linear-gradient(135deg, rgba(56,189,248,0.4), rgba(14,165,233,0.55)); border:1.5px solid #38bdf8; color:#fff; font-size:0.78rem; padding:4px 10px; border-radius:6px; cursor:pointer; font-weight:900; backdrop-filter:blur(10px); display:flex; align-items:center; gap:3px; box-shadow:0 0 15px rgba(56,189,248,0.5);" title="تكبير كامل للشاشة وتدقيق الأختام والتوقيعات">
                        <span>⛶</span> تكبير كامل
                    </button>
                </div>

                <!-- Floating Controls: Top Right (Document Badge, Counter & Tiny Prev/Next Arrows) -->
                <div style="position:absolute; top:6px; right:8px; z-index:20; display:flex; align-items:center; gap:4px; background:rgba(15,23,42,0.88); border:1px solid rgba(255,255,255,0.2); backdrop-filter:blur(10px); padding:3px 7px; border-radius:6px; box-shadow:0 4px 15px rgba(0,0,0,0.6);">
                    <button type="button" onclick="FinancialOCR.prevItem()" style="width:22px; height:22px; padding:0; background:rgba(56,189,248,0.22); border:1px solid #38bdf8; color:#fff; font-size:0.78rem; font-weight:900; border-radius:5px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; line-height:1;" title="الإشعار السابق">▶</button>
                    <span id="ocr-current-doc-index-badge" style="background:rgba(56,189,248,0.25); color:#7dd3fc; border:1px solid #38bdf8; padding:1px 6px; border-radius:6px; font-size:0.73rem; font-weight:900; white-space:nowrap;">1 / 1</span>
                    <button type="button" onclick="FinancialOCR.nextItem()" style="width:22px; height:22px; padding:0; background:rgba(56,189,248,0.22); border:1px solid #38bdf8; color:#fff; font-size:0.78rem; font-weight:900; border-radius:5px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; line-height:1;" title="الإشعار التالي">◀</button>
                </div>

                <!-- Floating AI Status Banner on Center Preview (يوضح للمحاسب بدقة تشخيص الذكاء الاصطناعي) -->
                <div id="ocr-preview-status-banner" style="display:none; position:absolute; top:42px; left:8px; right:8px; z-index:22; backdrop-filter:blur(14px); border-radius:8px; padding:4px 10px; font-size:0.75rem; font-weight:800; align-items:center; justify-content:space-between; gap:6px; box-shadow:0 4px 16px rgba(0,0,0,0.6); direction:rtl; transition:all 0.2s ease;">
                    <div style="display:flex; align-items:center; gap:6px; flex:1; min-width:0;">
                        <span id="ocr-preview-status-icon" style="font-size:1.05rem; flex-shrink:0;"></span>
                        <div style="display:flex; flex-direction:column; line-height:1.2; flex:1; min-width:0;">
                            <strong id="ocr-preview-status-title" style="font-size:0.78rem; font-weight:900;"></strong>
                            <span id="ocr-preview-status-desc" style="font-size:0.71rem; font-weight:700; opacity:0.95; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"></span>
                        </div>
                    </div>
                    <div style="display:flex; align-items:center; gap:5px; flex-shrink:0;">
                        <span id="ocr-preview-status-badge" style="padding:2px 7px; border-radius:5px; font-size:0.68rem; font-weight:900; white-space:nowrap;"></span>
                        <button type="button" onclick="document.getElementById('ocr-preview-status-banner').style.display='none'" style="background:rgba(0,0,0,0.35); border:1px solid rgba(255,255,255,0.25); color:#fff; border-radius:4px; width:22px; height:22px; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:0.82rem; font-weight:900;" title="إخفاء التنبيه لمعاينة الصورة">✕</button>
                    </div>
                </div>

                <!-- Main Top-to-Bottom Full Viewport Image Container with Interactive Mouse Wheel Zoom & Drag/Pan -->
                <div id="ocr-preview-container" style="width:100%; height:100%; padding:38px 4px 4px 4px; box-sizing:border-box; display:flex; align-items:center; justify-content:center; cursor:zoom-in; overflow:hidden; position:relative; user-select:none;" title="عجلة الماوس (الرولا) للتكبير والتصغير، انقر مرتين للتبديل، واسحب للتحريك">
                    <img id="ocr-preview-img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="صورة المستند المالي" style="max-width:100%; max-height:100%; object-fit:contain; display:block; transform-origin:center center; transition:transform 0.05s ease-out; pointer-events:none; box-shadow:0 6px 20px rgba(0,0,0,0.5);">
                </div>
            </div>

            <!-- PART 3 (الجهة اليسرى): حقول موحدة أنيقة بدون أزرار علوية زائدة وبدون خطوط مزدوجة -->
            <div id="ocr-col-form" class="ocr-dashboard-col" style="height:100%; min-height:0; display:flex; flex-direction:column; justify-content:space-between; background:rgba(15,23,42,0.98); border:1.5px solid rgba(56,189,248,0.35); border-radius:10px; padding:6px 8px; overflow-y:auto; overflow-x:hidden; scrollbar-width:thin; direction:rtl; box-sizing:border-box;">
                <div style="display:flex; flex-direction:column; gap:4px; width:100%; height:100%;">
                    <div style="display:none;"><span id="rescan-icon"></span><span id="rescan-text"></span><h3 id="ocr-header-title"></h3><span id="ocr-layout-side-indicator"></span></div>
                    <div id="ocr-ai-reason-box" style="display:none; border-radius:6px; padding:4px 8px; font-size:0.72rem; font-weight:800; direction:rtl; line-height:1.2; margin-bottom:2px; flex-shrink:0;">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:2px;">
                            <div style="display:flex; align-items:center; gap:4px;"><span id="ocr-ai-reason-icon" style="font-size:0.85rem;">🤖</span><span id="ocr-ai-reason-title" style="font-weight:900; font-size:0.74rem;">تشخيص الذكاء الاصطناعي:</span></div>
                            <div style="display:flex; align-items:center; gap:4px;"><span id="ocr-ai-reason-badge" style="padding:1px 5px; border-radius:4px; font-size:0.66rem; font-weight:900;"></span><button type="button" onclick="document.getElementById('ocr-ai-reason-box').style.display='none'" style="background:transparent; border:none; color:inherit; font-size:0.82rem; font-weight:900; cursor:pointer; padding:0 3px;">✕</button></div>
                        </div>
                        <div id="ocr-ai-reason-desc" style="opacity:0.95; font-size:0.70rem; line-height:1.2;"></div>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:4px;">
                        
                        <!-- 1. التاريخ وبجواره الزمن بالدقيقة والثانية باللون الأصفر -->
                        <div class="ocr-field-box" style="display:flex; align-items:center; justify-content:space-between; gap:5px; background:linear-gradient(135deg, rgba(14,165,233,0.15), rgba(15,23,42,0.9)); padding:5px 8px; border-radius:8px; border:2px solid #38bdf8; flex-shrink:0; min-width:0;">
                            <label style="color:#7dd3fc; font-size:0.86rem; font-weight:900; white-space:nowrap; margin:0; flex-shrink:0;">التاريخ:</label>
                            <div style="display:flex; align-items:center; justify-content:center; gap:4px; flex:1; min-width:0; width:100%;">
                                <input type="text" id="ocr-field-date" oninput="FinancialOCR.handleDateInput(this)" placeholder="16/11/2026" style="flex:1; min-width:0; width:100%; height:30px; background:transparent; color:#ffffff; font-size:0.96rem; font-weight:900; font-family:'Consolas',monospace; padding:0 4px; outline:none; text-align:center; direction:ltr !important; box-sizing:border-box; margin:0 auto;" title="تاريخ الإشعار بصيغة يوم/شهر/سنة">
                                <span id="ocr-field-time" style="display:none; color:#fde047; font-size:0.74rem; font-weight:900; font-family:'Consolas',monospace; direction:ltr; white-space:nowrap; padding:1px 5px; background:rgba(250,204,21,0.14); border:1px solid rgba(250,204,21,0.4); border-radius:4px; flex-shrink:0;" title="زمن الإشعار"></span>
                                <div id="ocr-box-due-date" style="display:none; align-items:center; gap:4px; min-width:0;">
                                    <label style="color:#c084fc; font-size:0.74rem; font-weight:900; white-space:nowrap; margin:0;">الاستحقاق:</label>
                                    <input type="date" id="ocr-field-due-date" oninput="FinancialOCR.syncCurrentItemFromForm()" style="width:110px; min-width:0; height:30px; color:#e9d5ff; font-size:0.84rem; font-weight:900; font-family:'Consolas',monospace; padding:0 2px; outline:none; text-align:center; direction:ltr !important; box-sizing:border-box;">
                                </div>
                            </div>
                        </div>

                        <!-- شريط تنبيه صلاحية التاريخ والفترة المحاسبية (Fiscal Date Check Warning) -->
                        <div id="ocr-date-fiscal-warning" style="display:none; align-items:center; justify-content:space-between; gap:6px; background:linear-gradient(135deg, rgba(239,68,68,0.2), rgba(15,23,42,0.95)); border:1.5px solid #ef4444; border-radius:6px; padding:4px 8px; margin-top:-3px; flex-shrink:0; font-size:0.75rem; font-weight:800; color:#fca5a5; box-shadow:0 0 10px rgba(239,68,68,0.3);">
                            <div style="display:flex; align-items:center; gap:5px; flex:1; min-width:0;">
                                <span id="ocr-date-fiscal-icon" style="font-size:0.85rem;">⚠️</span>
                                <span id="ocr-date-fiscal-text" style="line-height:1.2; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">تاريخ الإشعار قديم (أكثر من شهر)</span>
                            </div>
                            <button type="button" onclick="FinancialOCR.setDateToToday()" style="background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.25); color:#ffffff; font-size:0.68rem; font-weight:900; padding:1px 6px; border-radius:4px; cursor:pointer; white-space:nowrap;" title="تغيير تاريخ المستند لتاريخ اليوم">
                                📅 تعيين لتاريخ اليوم
                            </button>
                        </div>

                        <!-- 2. السند واسم البنك وبجواره مباشرة رقم واضح لعدد أيام الإشعار -->
                        <div class="ocr-field-box" style="display:flex; align-items:center; justify-content:space-between; gap:6px; background:linear-gradient(135deg, rgba(6,182,212,0.14), rgba(15,23,42,0.85)); padding:5px 8px; border-radius:8px; border:2px solid #06b6d4; flex-shrink:0; min-width:0;">
                            <input type="hidden" id="ocr-field-doc-type" value="bank_transfer">
                            <label id="ocr-badge-doc-type" style="color:#d8b4fe; font-size:0.88rem; font-weight:900; white-space:nowrap; margin:0; flex-shrink:0;">السند:</label>
                            <input type="text" id="ocr-field-bank-name" autocomplete="off" list="master-banks-datalist" oninput="FinancialOCR.fitOcrDynamicFields();FinancialOCR.syncCurrentItemFromForm()" placeholder="اسم البنك" style="flex:1; min-width:0; width:100%; height:30px; color:#ffffff; font-size:0.94rem; font-weight:800; padding:0 4px; outline:none; text-align:center; box-sizing:border-box; margin:0 auto;">
                            <span id="ocr-field-days-ago" style="color:#fde047; font-size:0.80rem; font-weight:900; white-space:nowrap; padding:2px 7px; background:rgba(245,158,11,0.18); border:1px solid rgba(251,191,36,0.5); border-radius:5px; flex-shrink:0;" title="عدد أيام الإشعار">0 يوم</span>
                        </div>

                        <!-- 3. الرقم: ترك كل المساحة للرقم موسط في النص بخط عريض وواضح -->
                        <div class="ocr-field-box" style="display:flex; align-items:center; justify-content:space-between; gap:6px; background:linear-gradient(135deg, rgba(2,132,199,0.18), rgba(15,23,42,0.9)); padding:5px 8px; border-radius:8px; border:2px solid #0284c7; box-shadow:0 0 14px rgba(2,132,199,0.4); flex-shrink:0; min-width:0;">
                            <label id="ocr-label-ref-no" style="color:#38bdf8; font-size:0.90rem; font-weight:900; white-space:nowrap; margin:0; flex-shrink:0;">الرقم:</label>
                            <input type="text" id="ocr-field-ref-no" oninput="FinancialOCR.fitOcrDynamicFields();FinancialOCR.syncCurrentItemFromForm()" placeholder="الرقم" style="flex:1; min-width:0; width:100%; height:38px; background:#0f172a; border:2px solid #38bdf8; border-radius:6px; color:#38bdf8; font-size:1.08rem; font-weight:900; padding:0 6px; font-family:'Consolas',monospace; text-align:center; direction:ltr !important; unicode-bidi:plaintext; outline:none; box-sizing:border-box; box-shadow:0 0 12px rgba(56,189,248,0.4); letter-spacing:0px; margin:0;" title="رقم العملية (ضبط ديناميكي)">
                        </div>

                        <!-- شريط تنبيه شذوذ التسلسل الزمني تحت خانة رقم العملية مباشرة -->
                        <div id="ocr-ref-sequence-warning" style="display:none; align-items:center; justify-content:space-between; gap:6px; background:linear-gradient(135deg, rgba(168,85,247,0.25), rgba(88,28,135,0.92)); border:1.8px solid #c084fc; border-radius:6px; padding:5px 8px; margin-top:-3px; flex-shrink:0; font-size:0.75rem; font-weight:800; color:#f5d0fe; box-shadow:0 0 12px rgba(168,85,247,0.4);">
                            <div style="display:flex; align-items:center; gap:5px; flex:1; min-width:0;">
                                <span style="font-size:0.85rem;">📉</span>
                                <span id="ocr-ref-sequence-text" style="line-height:1.25; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">شذوذ تسلسل رقم العملية مع التاريخ!</span>
                            </div>
                            <span style="background:#7e22ce; border:1px solid #d8b4fe; color:#ffffff; font-size:0.68rem; font-weight:900; padding:1px 6px; border-radius:4px; white-space:nowrap;">
                                انعكاس تسلسلي ⚠️
                            </span>
                        </div>

                        <!-- 4. المبلغ: موسط في النص وإنقاص درجتين (2.30rem) بارتفاع 44px باللون الذهبي وبدون خانات عشرية -->
                        <div class="ocr-field-box" style="display:flex; align-items:center; justify-content:space-between; gap:6px; background:#000000; padding:6px 8px; border-radius:8px; border:2.5px solid #fbbf24; box-shadow:0 0 20px rgba(251,191,36,0.45); flex-shrink:0;">
                            <div style="display:flex; align-items:center; gap:4px; white-space:nowrap;">
                                <label style="color:#fbbf24; font-size:1.02rem; font-weight:900; margin:0; text-shadow:0 0 8px rgba(251,191,36,0.4);">المبلغ:</label>
                                <span id="ocr-amount-unclear-badge" style="display:none; background:#262626; border:1px solid #ef4444; color:#fca5a5; font-size:0.70rem; padding:1px 5px; border-radius:4px; font-weight:900;">غير واضح</span>
                            </div>
                            <input type="text" id="ocr-field-amount" oninput="FinancialOCR.handleAmountInput(this);FinancialOCR.fitOcrDynamicFields()" onblur="FinancialOCR.formatAmountField(this);FinancialOCR.fitOcrDynamicFields()" placeholder="0" style="flex:1; height:42px; min-width:0; width:100%; background:#000000; border:2.5px solid #fbbf24; border-radius:8px; color:#fef08a; font-size:1.85rem; font-weight:900; padding:0 6px; font-family:'Inter','Bahnschrift','Segoe UI','Tajawal',sans-serif; font-variant-numeric:tabular-nums; text-align:center; direction:ltr !important; unicode-bidi:plaintext; outline:none; box-shadow:0 0 20px rgba(251,191,36,0.45); text-shadow:0 0 14px rgba(251,191,36,0.5); box-sizing:border-box; letter-spacing:-0.4px;" title="المبلغ المالي (ضبط ديناميكي)">
                        </div>

                        <!-- 4-B. تفقيط المبلغ بالعربية بخط عريض وواضح لإلغاء القلق من الصفر الزائد تماماً -->
                        <div id="ocr-amount-tafqeet-box" style="display:flex; align-items:center; justify-content:center; gap:6px; background:linear-gradient(135deg, rgba(251,191,36,0.12), rgba(15,23,42,0.95)); border:1.5px solid rgba(251,191,36,0.45); border-radius:7px; padding:4px 10px; margin-top:-2px; flex-shrink:0; box-shadow:0 0 10px rgba(251,191,36,0.15);">
                            <span style="font-size:0.90rem; flex-shrink:0;">✍️</span>
                            <span id="ocr-field-amount-tafqeet" style="color:#fde047; font-size:0.90rem; font-weight:900; line-height:1.3; text-align:center; word-break:break-word; font-family:'Tajawal',sans-serif;">فقط صفر جنيه سوداني لا غير</span>
                        </div>

                        <!-- 5. من: ضبط ديناميكي في المساحة المخصصة -->
                        <div class="ocr-field-box" style="display:flex; align-items:center; justify-content:space-between; gap:6px; background:linear-gradient(135deg, rgba(2,132,199,0.18), rgba(15,23,42,0.85)); padding:5px 8px; border-radius:8px; border:2px solid #0284c7; box-shadow:0 0 14px rgba(2,132,199,0.4); flex-shrink:0; min-width:0;">
                            <label style="color:#7dd3fc; font-size:0.92rem; font-weight:900; white-space:nowrap; margin:0; flex-shrink:0;">من:</label>
                            <input type="text" id="ocr-field-sender-acc" oninput="FinancialOCR.fitOcrDynamicFields();FinancialOCR.syncCurrentItemFromForm()" placeholder="رقم الحساب" style="flex:1; min-width:0; width:100%; height:36px; background:#0f172a; border:2px solid #0284c7; border-radius:6px; color:#bae6fd; font-family:'Consolas',monospace; font-size:1.02rem; font-weight:900; padding:0 6px; outline:none; text-align:center; direction:ltr !important; unicode-bidi:plaintext; box-sizing:border-box; box-shadow:0 0 10px rgba(2,132,199,0.3); margin:0;" title="من حساب (ضبط ديناميكي)">
                        </div>

                        <!-- 6. إلى: رقم حساب المستلم ضبط ديناميكي -->
                        <div class="ocr-field-box" style="display:flex; align-items:center; justify-content:space-between; gap:6px; background:linear-gradient(135deg, rgba(16,185,129,0.18), rgba(15,23,42,0.85)); padding:5px 8px; border-radius:8px; border:2px solid #10b981; box-shadow:0 0 14px rgba(16,185,129,0.4); flex-shrink:0; min-width:0;">
                            <label style="color:#6ee7b7; font-size:0.92rem; font-weight:900; white-space:nowrap; margin:0; flex-shrink:0;">إلى:</label>
                            <input type="text" id="ocr-field-receiver-acc" oninput="FinancialOCR.fitOcrDynamicFields();FinancialOCR.syncCurrentItemFromForm()" placeholder="رقم الحساب" style="flex:1; min-width:0; width:100%; height:36px; background:#0f172a; border:2px solid #059669; border-radius:6px; color:#a7f3d0; font-family:'Consolas',monospace; font-size:1.02rem; font-weight:900; padding:0 6px; outline:none; text-align:center; direction:ltr !important; unicode-bidi:plaintext; box-sizing:border-box; box-shadow:0 0 10px rgba(16,185,129,0.3); margin:0;" title="إلى حساب (ضبط ديناميكي)">
                        </div>

                        <!-- 7. إلى: اسم المستلم ضبط ديناميكي -->
                        <div class="ocr-field-box" style="display:flex; align-items:center; justify-content:space-between; gap:6px; background:linear-gradient(135deg, rgba(99,102,241,0.15), rgba(15,23,42,0.85)); padding:5px 8px; border-radius:8px; border:2px solid #6366f1; box-shadow:0 0 14px rgba(99,102,241,0.4); flex-shrink:0; min-width:0;">
                            <label style="color:#c7d2fe; font-size:0.92rem; font-weight:900; white-space:nowrap; margin:0; flex-shrink:0;">إلى:</label>
                            <input type="text" id="ocr-field-receiver" oninput="FinancialOCR.fitOcrDynamicFields();FinancialOCR.syncCurrentItemFromForm()" placeholder="اسم المستلم" style="flex:1; min-width:0; width:100%; height:36px; background:#0f172a; border:2px solid #818cf8; border-radius:6px; color:#ffffff; font-size:0.92rem; font-weight:800; padding:0 6px; outline:none; text-align:center; box-sizing:border-box; margin:0;" title="اسم المستلم (ضبط ديناميكي)">
                        </div>

                        <!-- 8. الجوال: ضبط ديناميكي -->
                        <div class="ocr-field-box" style="display:flex; align-items:center; justify-content:space-between; gap:6px; background:linear-gradient(135deg, rgba(236,72,153,0.15), rgba(15,23,42,0.85)); padding:5px 8px; border-radius:8px; border:2.5px solid #ec4899; box-shadow:0 0 16px rgba(236,72,153,0.4); flex-shrink:0; min-width:0;">
                            <label style="color:#f472b6; font-size:0.92rem; font-weight:900; white-space:nowrap; margin:0; flex-shrink:0;">الجوال:</label>
                            <input type="text" id="ocr-field-phone" oninput="FinancialOCR.fitOcrDynamicFields();FinancialOCR.syncCurrentItemFromForm()" placeholder="" style="flex:1; min-width:0; width:100%; height:36px; background:#0f172a; border:2px solid #f472b6; border-radius:6px; color:#fbcfe8; font-family:'Consolas',monospace; font-size:1.06rem; font-weight:800; padding:0 6px; outline:none; text-align:center; direction:ltr !important; unicode-bidi:plaintext; box-sizing:border-box;">
                        </div>

                        <!-- 9. التعليق: استبدال السرد والبيان والتحويلة بكتابة "التعليق" فقط في سطر أفقي موحد -->
                        <div class="ocr-field-box" style="display:flex; align-items:center; justify-content:space-between; gap:8px; background:linear-gradient(135deg, rgba(20,184,166,0.15), rgba(15,23,42,0.85)); padding:7px 10px; border-radius:8px; border:2.5px solid #14b8a6; box-shadow:0 0 16px rgba(20,184,166,0.4); flex-shrink:0;">
                            <label style="color:#5eead4; font-size:0.95rem; font-weight:900; white-space:nowrap; margin:0; text-shadow:0 0 6px rgba(20,184,166,0.5);">التعليق:</label>
                            <input type="text" id="ocr-field-notes" oninput="FinancialOCR.syncCurrentItemFromForm()" placeholder="" style="flex:1; height:38px; background:#0f172a; border:2px solid #2dd4bf; border-radius:6px; color:#f0fdfa; font-size:0.95rem; font-weight:700; padding:0 10px; outline:none; box-sizing:border-box; direction:rtl; text-align:right;">
                        </div>

                        <!-- Hidden helper input to keep full backward compatibility -->
                        <input type="hidden" id="ocr-field-sender">

                    </div>

                        <!-- الشريط السفلي المختصر والواضح: رجوع، متاح، استبدال -->
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:auto; padding-top:8px; border-top:1px solid rgba(255,255,255,0.1); gap:6px; width:100%; box-sizing:border-box;">
                            <button type="button" id="btn-restore-original-ocr" onclick="FinancialOCR.restoreOriginalItemData()" style="flex:1; height:34px; background:linear-gradient(135deg, rgba(245,158,11,0.3), rgba(217,119,6,0.45)); border:1.5px solid #fbbf24; color:#fef08a; padding:0 8px; border-radius:7px; font-weight:900; font-size:0.86rem; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:4px; box-shadow:0 0 10px rgba(245,158,11,0.3); white-space:nowrap;" title="استعادة القيم الأصلية المستخرجة بالذكاء الاصطناعي">
                                <span>↺</span> <span>رجوع</span>
                            </button>
                            <div style="flex:1; height:34px; box-sizing:border-box; background:rgba(16,185,129,0.16); border:1.5px solid #10b981; color:#34d399; padding:0 8px; border-radius:7px; font-size:0.86rem; font-weight:900; white-space:nowrap; display:flex; align-items:center; justify-content:center; gap:4px;" title="متاح التعديل المباشر">
                                <span>✏️</span> <span>متاح</span>
                            </div>
                            <button type="button" onclick="FinancialOCR.triggerUploadAgain()" style="flex:1; height:34px; background:rgba(56,189,248,0.16); border:1.5px solid #38bdf8; color:#7dd3fc; border-radius:7px; padding:0 8px; font-size:0.84rem; font-weight:900; cursor:pointer; white-space:nowrap; display:flex; align-items:center; justify-content:center; gap:4px;" title="استبدال الصورة">
                                <span>🔄</span> <span>استبدال</span>
                            </button>
                        </div>

                </div>

            </div>
    </div>
</div>

<!-- AI Trainer & Interactive Knowledge Studio Modal -->
<div id="financial-ocr-trainer-modal" style="display:none; position:fixed !important; inset:0 !important; background:rgba(0,0,0,0.92) !important; backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px); z-index:2147483647 !important; align-items:center; justify-content:center; padding:15px; font-family:'Tajawal',sans-serif; direction:rtl;">
    <div style="background:#0f172a; border:2px solid rgba(168,85,247,0.6); border-radius:22px; width:100%; max-width:920px; max-height:92vh; display:flex; flex-direction:column; box-shadow:0 25px 60px rgba(0,0,0,0.9), 0 0 45px rgba(168,85,247,0.3); overflow:hidden;">
        
        <!-- Header -->
        <div style="padding:16px 24px; background:linear-gradient(135deg, rgba(88,28,135,0.4), rgba(15,23,42,0.9)); border-bottom:1px solid rgba(255,255,255,0.1); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <span style="font-size:2rem; filter:drop-shadow(0 0 10px rgba(168,85,247,0.8));">🧠</span>
                <div>
                    <h3 style="margin:0; color:#fff; font-size:1.3rem; font-weight:900; letter-spacing:0.5px;">استوديو تدريب الذكاء الاصطناعي المالي (AI OCR Trainer)</h3>
                    <p style="margin:2px 0 0 0; color:#d8b4fe; font-size:0.85rem; font-weight:600;">اشرح للبرنامج معالم ونماذج الإشعارات والشيكات ليتعرف عليها ويفرقها تلقائياً</p>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <button type="button" onclick="FinancialOCR.openKeyModal()" style="background:rgba(56,189,248,0.15); border:1px solid #38bdf8; color:#7dd3fc; padding:6px 14px; border-radius:10px; font-size:0.85rem; font-weight:800; cursor:pointer;" title="إعداد مفتاح Gemini">
                    <span>🔑</span> مفتاح API
                </button>
                <button type="button" onclick="FinancialOCR.closeTrainer()" style="background:transparent; border:none; color:#94a3b8; font-size:1.8rem; cursor:pointer; padding:0 5px; line-height:1;">✕</button>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div style="display:flex; background:rgba(15,23,42,0.7); border-bottom:1px solid rgba(255,255,255,0.08); padding:8px 20px; gap:10px; overflow-x:auto;">
            <button type="button" id="tab-btn-templates" onclick="FinancialOCR.switchTrainerTab('templates')" style="background:rgba(168,85,247,0.25); border:1px solid #c084fc; color:#fff; padding:8px 18px; border-radius:12px; font-weight:900; font-size:0.95rem; cursor:pointer; display:flex; align-items:center; gap:8px;">
                <span>📋</span> النماذج المدربة النشطة (<span id="trainer-templates-count">4</span>)
            </button>
            <button type="button" id="tab-btn-add-template" onclick="FinancialOCR.switchTrainerTab('add')" style="background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.15); color:#94a3b8; padding:8px 18px; border-radius:12px; font-weight:800; font-size:0.95rem; cursor:pointer; display:flex; align-items:center; gap:8px;">
                <span>➕</span> شرح وإضافة نموذج بنك جديد
            </button>
            <button type="button" id="tab-btn-guidelines" onclick="FinancialOCR.switchTrainerTab('guidelines')" style="background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.15); color:#94a3b8; padding:8px 18px; border-radius:12px; font-weight:800; font-size:0.95rem; cursor:pointer; display:flex; align-items:center; gap:8px;">
                <span>💡</span> القواعد والتوجيهات العامة
            </button>
        </div>

        <!-- Body -->
        <div style="padding:20px; overflow-y:auto; flex:1; display:flex; flex-direction:column; gap:16px;">
            
            <!-- SECTION 1: Active Templates Grid -->
            <div id="trainer-tab-templates" style="display:flex; flex-direction:column; gap:14px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                    <span style="color:#cbd5e1; font-size:0.9rem; font-weight:700;">هذه هي النماذج التي يعرفها ويفهم معالمها الذكاء الاصطناعي حالياً:</span>
                    <button type="button" onclick="FinancialOCR.switchTrainerTab('add')" style="background:linear-gradient(135deg, #8b5cf6, #6d28d9); border:none; color:#fff; padding:6px 14px; border-radius:8px; font-size:0.85rem; font-weight:800; cursor:pointer;">
                        ➕ اشرح نموذجاً إضافياً الآن
                    </button>
                </div>
                <div id="trainer-templates-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:12px;">
                    <!-- Injected dynamically via JS -->
                </div>
            </div>

            <!-- SECTION 2: Add New Template Form -->
            <div id="trainer-tab-add" style="display:none; flex-direction:column; gap:14px;">
                <div style="background:rgba(168,85,247,0.08); border:1px solid rgba(168,85,247,0.3); border-radius:14px; padding:16px; display:flex; flex-direction:column; gap:12px;">
                    <h4 style="margin:0; color:#d8b4fe; font-size:1.1rem; font-weight:900;">📝 شرح نموذج بنكي أو شيك جديد للذكاء الاصطناعي</h4>
                    <p style="margin:0; color:#94a3b8; font-size:0.85rem;">اشرح للذكاء الاصطناعي كيف يتعرف على هذا الإشعار (موقع رقم العملية، اسم البنك، كيفية كتابة المبالغ):</p>
                    
                    <input type="hidden" id="edit-template-id" value="">

                    <!-- Quick Bank Presets -->
                    <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center; background:rgba(0,0,0,0.25); padding:8px 12px; border-radius:10px;">
                        <span style="font-size:0.8rem; color:#d8b4fe; font-weight:800;"><img src="assets/logo.png?v=saytara_gold_v4" style="width:14px; height:14px; object-fit:contain; border-radius:50%; vertical-align:middle; display:inline-block;"> اقتراحات بنكية جاهزة:</span>
                        <button type="button" onclick="FinancialOCR.applyBankSuggestion('مصرف السلام', 'bank_transfer', 'إشعار تحويل مصرف السلام، شعار البنك أعلى الإشعار، كود المعاملة المرجعي يتكون من 10 أرقام، المبلغ بالجنيه السوداني SDG، اسم المستفيد ورقم حسابه.')" style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.15); color:#cbd5e1; border-radius:15px; padding:3px 10px; font-size:0.8rem; cursor:pointer;">مصرف السلام</button>
                        <button type="button" onclick="FinancialOCR.applyBankSuggestion('بنك النيل للتجارة والتنمية', 'bank_transfer', 'إشعار تطبيق بنك النيل، كود المعاملة المرجعي، المبلغ، اسم المحول، وتاريخ التحويل.')" style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.15); color:#cbd5e1; border-radius:15px; padding:3px 10px; font-size:0.8rem; cursor:pointer;">بنك النيل</button>
                        <button type="button" onclick="FinancialOCR.applyBankSuggestion('بنك العمال الوطني', 'cheque', 'شيك مصرفي بنك العمال الوطني، رقم الشيك في شريط MICR السفلي بين علامتي ⑈، اسم المستفيد بعد (ادفعوا لأمر)، المبلغ بالأرقام والحروف، تاريخ الاستحقاق.')" style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.15); color:#cbd5e1; border-radius:15px; padding:3px 10px; font-size:0.8rem; cursor:pointer;">شيك بنك العمال</button>
                        <button type="button" onclick="FinancialOCR.applyBankSuggestion('بنك التضامن الإسلامي', 'bank_transfer', 'إشعار تحويل بنك التضامن، رقم المرجع، التاريخ، اسم المستفيد والمبلغ المحول.')" style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.15); color:#cbd5e1; border-radius:15px; padding:3px 10px; font-size:0.8rem; cursor:pointer;">بنك التضامن</button>
                        <button type="button" onclick="FinancialOCR.applyBankSuggestion('بنك الجزيرة السوداني الأردني', 'bank_transfer', 'إشعار تطبيق بنك الجزيرة السوداني الأردني، الرقم المرجعي، المبلغ بالجنيه SDG، التاريخ واسم المستلم.')" style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.15); color:#cbd5e1; border-radius:15px; padding:3px 10px; font-size:0.8rem; cursor:pointer;">بنك الجزيرة</button>
                        <button type="button" onclick="FinancialOCR.applyBankSuggestion('بنك البركة السوداني', 'bank_transfer', 'إشعار تحويل بنك البركة، رقم العملية، المبلغ، اسم المحول والمستفيد.')" style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.15); color:#cbd5e1; border-radius:15px; padding:3px 10px; font-size:0.8rem; cursor:pointer;">بنك البركة</button>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                        <div>
                            <label style="display:block; color:#cbd5e1; font-size:0.85rem; font-weight:800; margin-bottom:4px;">اسم النموذج التوضيحي *</label>
                            <input type="text" id="new-template-name" placeholder="مثال: إشعار مصرف السلام أو شيك بنك النيل" style="width:100%; height:44px; background:#1e293b; border:1px solid rgba(255,255,255,0.15); border-radius:8px; color:#fff; font-size:0.95rem; padding:0 10px; outline:none;">
                        </div>
                        <div>
                            <label style="display:block; color:#cbd5e1; font-size:0.85rem; font-weight:800; margin-bottom:4px;">اسم البنك المستهدف *</label>
                            <input type="text" id="new-template-bank" autocomplete="off" list="master-banks-datalist" placeholder="مثال: مصرف السلام، بنك العمال، بنك النيل" style="width:100%; height:44px; background:#1e293b; border:1px solid rgba(255,255,255,0.15); border-radius:8px; color:#fff; font-size:0.95rem; padding:0 10px; outline:none;">
                        </div>
                    </div>

                    <div>
                        <label style="display:block; color:#cbd5e1; font-size:0.85rem; font-weight:800; margin-bottom:4px;">نوع المستند</label>
                        <select id="new-template-type" style="width:100%; height:44px; background:#1e293b; border:1px solid rgba(255,255,255,0.15); border-radius:8px; color:#fff; font-size:0.95rem; padding:0 10px; outline:none;">
                            <option value="bank_transfer">🏦 إشعار تحويل بنكي (تطبيق جوال)</option>
                            <option value="cheque">✍️ شيك مصرفي (ورقي / إلكتروني)</option>
                            <option value="deposit_slip">📄 قسيمة إيداع نقدي بنكي</option>
                        </select>
                    </div>

                    <div>
                        <label style="display:block; color:#cbd5e1; font-size:0.85rem; font-weight:800; margin-bottom:4px;">
                            شرح معالم وقواعد الفحص الخاصة بهذا النموذج (تعليمات واضحة للذكاء الاصطناعي) *
                        </label>
                        <textarea id="new-template-rules" rows="4" placeholder="مثال:&#10;- لون الإشعار أزرق في أعلاه شعار مصرف السلام.&#10;- رقم العملية يتكون من 10 أرقام ويبدأ بـ 404.&#10;- المبلغ يظهر في وسط الإشعار بجانبه SDG.&#10;- اسم المستفيد المعتمد لحسابنا هو مؤسسة السجانة ورقم الحساب 887766." style="width:100%; background:#1e293b; border:1.5px solid rgba(168,85,247,0.4); border-radius:10px; color:#fff; font-size:0.95rem; font-family:'Tajawal',sans-serif; padding:12px; outline:none; resize:vertical;"></textarea>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:5px;">
                        <button type="button" onclick="FinancialOCR.switchTrainerTab('templates')" style="background:rgba(255,255,255,0.08); border:none; color:#cbd5e1; padding:8px 18px; border-radius:8px; font-weight:700; cursor:pointer;">إلغاء</button>
                        <button type="button" onclick="FinancialOCR.submitNewTemplate()" style="background:linear-gradient(135deg, #10b981, #059669); border:none; color:#fff; padding:10px 24px; border-radius:8px; font-weight:900; font-size:1rem; cursor:pointer; box-shadow:0 4px 15px rgba(16,185,129,0.3); display:flex; align-items:center; gap:8px;">
                            <span>💾</span> حفظ وتعليم النموذج في عقل الذكاء الاصطناعي
                        </button>
                    </div>
                </div>
            </div>

            <!-- SECTION 3: General Guidelines -->
            <div id="trainer-tab-guidelines" style="display:none; flex-direction:column; gap:14px;">
                <div style="background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.1); border-radius:14px; padding:16px;">
                    <label style="display:block; color:#f8fafc; font-size:0.95rem; font-weight:800; margin-bottom:6px;">
                        💡 قواعد عامة لجميع الإشعارات (تُرسل دائماً لتوجيه الذكاء الاصطناعي):
                    </label>
                    <textarea id="financial-ocr-custom-guidelines" rows="6" placeholder="اكتب هنا أي تعليمات إضافية، مثال:&#10;- رقم حساب شركتنا في بنكك هو 1234567 باسم مؤسسة السجانة.&#10;- إذا لم يظهر اسم البنك بوضوح وكان رقم المعاملة يبدأ بـ 28 فهو بنك الخرطوم.&#10;- شيكات بنك العمال الوطني يتم صرفها في فرع بحري." style="width:100%; background:#1e293b; border:1px solid rgba(255,255,255,0.15); border-radius:10px; color:#fff; font-size:0.95rem; font-family:'Tajawal',sans-serif; padding:12px; resize:vertical; outline:none;"></textarea>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px;">
                        <span id="financial-ocr-save-status" style="color:#10b981; font-size:0.85rem; font-weight:700; display:none;">✓ تم حفظ القواعد في الذاكرة بنجاح</span>
                        <button type="button" onclick="FinancialOCR.saveCustomGuidelines()" style="background:linear-gradient(135deg, #8b5cf6, #6d28d9); border:none; color:#fff; padding:10px 22px; border-radius:8px; font-weight:800; cursor:pointer; font-size:0.95rem; margin-right:auto;">
                            💾 حفظ القواعد العامة
                        </button>
                    </div>
                </div>
            </div>

        </div>

        <!-- Footer -->
        <div style="padding:14px 24px; background:rgba(15,23,42,0.95); border-top:1px solid rgba(255,255,255,0.1); display:flex; justify-content:space-between; align-items:center;">
            <span style="color:#94a3b8; font-size:0.8rem;">يتم تطبيق جميع هذه النماذج تلقائياً أثناء فحص أي إشعار أو شيك.</span>
            <button type="button" onclick="FinancialOCR.closeTrainer()" style="background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2); color:#fff; padding:8px 24px; border-radius:8px; font-weight:800; cursor:pointer;">إغلاق</button>
        </div>

    </div>
</div>

<!-- Gemini API Key Setup Modal -->
<div id="financial-ocr-key-modal" style="display:none; position:fixed !important; inset:0 !important; background:rgba(0,0,0,0.92) !important; backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px); z-index:2147483647 !important; align-items:center; justify-content:center; padding:15px; font-family:'Tajawal',sans-serif; direction:rtl;">
    <div style="background:#0f172a; border:2px solid #38bdf8; border-radius:20px; width:100%; max-width:620px; box-shadow:0 25px 60px rgba(0,0,0,0.9), 0 0 40px rgba(56,189,248,0.3); overflow:hidden;">
        <!-- Header -->
        <div style="padding:18px 24px; background:linear-gradient(135deg, rgba(14,165,233,0.25), rgba(15,23,42,0.9)); border-bottom:1px solid rgba(255,255,255,0.1); display:flex; justify-content:space-between; align-items:center;">
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-size:1.8rem;">🔑</span>
                <div>
                    <h3 style="margin:0; color:#fff; font-size:1.25rem; font-weight:900;">تهيئة مفتاح الذكاء الاصطناعي (Gemini AI Key)</h3>
                    <p style="margin:2px 0 0 0; color:#7dd3fc; font-size:0.85rem;">مطلوب لتفعيل الفحص المباشر لإشعارات بنكك والشيكات والفواتير</p>
                </div>
            </div>
            <button type="button" onclick="FinancialOCR.closeKeyModal()" style="background:transparent; border:none; color:#94a3b8; font-size:1.6rem; cursor:pointer;">✕</button>
        </div>
        <!-- Body -->
        <div style="padding:22px 24px; display:flex; flex-direction:column; gap:16px;">
            <div style="background:rgba(56,189,248,0.08); border:1px solid rgba(56,189,248,0.25); border-radius:12px; padding:14px; font-size:0.9rem; color:#cbd5e1; line-height:1.6;">
                للاستفادة من ميزة الرؤية الحاسوبية بدقة كاملة، الصق مفتاحك من Google AI Studio أدناه. المفتاح <strong>مجاني 100%</strong> ويتم استخراجه بنقرة زر واحدة:
                <div style="margin-top:8px;">
                    <a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener" style="display:inline-flex; align-items:center; gap:6px; color:#38bdf8; font-weight:800; text-decoration:underline;">
                        <span>🔗</span> اضغط هنا لفتح صفحة الحصول على المفتاح المجاني (Google AI Studio) ↗
                    </a>
                </div>
            </div>

            <div>
                <label style="display:block; color:#f8fafc; font-size:0.9rem; font-weight:800; margin-bottom:6px;">
                    أدخل مفتاح Gemini API Key (يبدأ عادة بـ AIzaSy...):
                </label>
                <div style="display:flex; gap:8px;">
                    <input type="text" id="gemini-api-key-input" placeholder="AIzaSy..." style="flex:1; height:46px; background:#1e293b; border:1.5px solid #38bdf8; border-radius:10px; color:#fff; font-size:1rem; font-family:'Consolas',monospace; padding:0 12px; outline:none; text-align:left; direction:ltr;">
                </div>
                <span id="gemini-key-save-status" style="color:#10b981; font-size:0.85rem; font-weight:700; display:none; margin-top:6px;">✓ تم حفظ وتفعيل المفتاح بنجاح!</span>
            </div>

            <div style="display:flex; flex-direction:column; gap:10px; margin-top:5px;">
                <button type="button" onclick="FinancialOCR.saveAndActivateKey()" style="background:linear-gradient(135deg, #10b981, #059669); border:none; color:#fff; padding:12px 20px; border-radius:10px; font-size:1.05rem; font-weight:900; cursor:pointer; box-shadow:0 4px 15px rgba(16,185,129,0.35); display:flex; align-items:center; justify-content:center; gap:8px;">
                    <span>💾</span> حفظ وتفعيل المسح المباشر الآن
                </button>
                <button type="button" onclick="FinancialOCR.useSimulationMode()" style="background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.18); color:#fbbf24; padding:10px 20px; border-radius:10px; font-size:0.95rem; font-weight:800; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;">
                    <span>🧪</span> تجربة المسح بالوضع الافتراضي (Simulation Demo)
                </button>
            </div>
        </div>
    </div>
</div>
<!-- WhatsApp AI Ingest Modal (النظام الهجين المتكامل لاستيراد إشعارات الواتساب) -->
<div id="financial-ocr-whatsapp-modal" style="display:none; position:fixed !important; inset:0 !important; background:rgba(0,0,0,0.92) !important; backdrop-filter:blur(14px); -webkit-backdrop-filter:blur(14px); z-index:2147483647 !important; align-items:center; justify-content:center; padding:15px; font-family:'Tajawal',sans-serif; direction:rtl;">
    <div style="background:#0f172a; border:2px solid #25D366; border-radius:20px; width:100%; max-width:680px; max-height:92vh; display:flex; flex-direction:column; box-shadow:0 25px 60px rgba(0,0,0,0.9), 0 0 45px rgba(37,211,102,0.3); overflow:hidden;">
        
        <!-- Header -->
        <div style="padding:16px 22px; background:linear-gradient(135deg, rgba(37,211,102,0.25), rgba(15,23,42,0.95)); border-bottom:1.5px solid rgba(37,211,102,0.3); display:flex; justify-content:space-between; align-items:center;">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:42px; height:42px; border-radius:12px; background:linear-gradient(135deg,#25D366,#128C7E); display:flex; align-items:center; justify-content:center; font-size:1.5rem; color:#fff; box-shadow:0 0 15px rgba(37,211,102,0.5);">
                    💬
                </div>
                <div>
                    <h3 style="margin:0; color:#fff; font-size:1.25rem; font-weight:900; letter-spacing:0.3px;">استيراد إشعارات الواتساب بالذكاء الاصطناعي (WhatsApp AI)</h3>
                    <p style="margin:2px 0 0 0; color:#86efac; font-size:0.82rem; font-weight:700;">اسحب وأفلت صور الإشعارات دفعة واحدة أو الصقها بـ Ctrl+V</p>
                </div>
            </div>
            <button type="button" onclick="FinancialOCR.closeWhatsAppIngest()" style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.15); color:#94a3b8; width:34px; height:34px; border-radius:8px; font-size:1.3rem; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:all 0.2s;" onmouseover="this.style.color='#ef4444'; this.style.borderColor='#ef4444';" onmouseout="this.style.color='#94a3b8'; this.style.borderColor='rgba(255,255,255,0.15)';" title="إغلاق النافذة">✕</button>
        </div>

        <!-- Body -->
        <div style="padding:18px 22px; overflow-y:auto; display:flex; flex-direction:column; gap:14px; flex:1;">
            
            <!-- Drag & Drop Zone -->
            <div id="whatsapp-dropzone" onclick="document.getElementById('whatsapp-file-input').click()" style="border:2.5px dashed #25D366; background:rgba(37,211,102,0.06); border-radius:16px; padding:22px 16px; text-align:center; cursor:pointer; transition:all 0.25s ease; position:relative; overflow:hidden;" ondragover="event.preventDefault(); this.style.background='rgba(37,211,102,0.18)'; this.style.borderColor='#4ade80';" ondragleave="this.style.background='rgba(37,211,102,0.06)'; this.style.borderColor='#25D366';" ondrop="FinancialOCR.handleWhatsAppDrop(event)">
                <input type="file" id="whatsapp-file-input" multiple accept="image/*" style="display:none;" onchange="FinancialOCR.handleWhatsAppFiles(this.files)">
                
                <div style="font-size:2.4rem; margin-bottom:6px; filter:drop-shadow(0 0 12px rgba(37,211,102,0.6));">📥</div>
                <div style="color:#ffffff; font-weight:900; font-size:1.15rem; margin-bottom:4px;">
                    اسحب وأفلت إشعارات الواتساب هنا (إشعار واحد أو حتى 30 إشعاراً)
                </div>
                <div style="color:#86efac; font-size:0.85rem; font-weight:800;">
                    أو اضغط <kbd style="background:#1e293b; color:#fbbf24; padding:2px 8px; border-radius:6px; border:1px solid rgba(255,255,255,0.2); font-family:monospace; font-size:0.9rem;">Ctrl + V</kbd> للصق السريع المتتابع من الواتساب
                </div>
                <div style="margin-top:8px; color:#94a3b8; font-size:0.75rem;">
                    (يدعم إشعارات بنكك، فوري، أوكاش، إشعارات بنك فيصل، والشيكات)
                </div>
            </div>

            <!-- Quick Action Toolbar -->
            <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; justify-content:space-between;">
                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                    <button type="button" onclick="FinancialOCR.pasteFromClipboard()" style="background:linear-gradient(135deg, #25D366, #128C7E); border:1.5px solid #4ade80; color:#ffffff; padding:8px 16px; border-radius:10px; font-weight:900; font-size:0.9rem; cursor:pointer; display:inline-flex; align-items:center; gap:6px; box-shadow:0 0 15px rgba(37,211,102,0.45); transition:all 0.2s;" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='scale(1)'" title="لصق صورة الإشعار المنسوخة من الحافظة مباشرة">
                        <span>📋</span> لصق الإشعار المنسوخ فوراً (Paste)
                    </button>
                    <button type="button" onclick="document.getElementById('whatsapp-file-input').click()" style="background:rgba(56,189,248,0.15); border:1.5px solid #38bdf8; color:#7dd3fc; padding:8px 14px; border-radius:10px; font-weight:800; font-size:0.85rem; cursor:pointer; display:inline-flex; align-items:center; gap:6px; transition:all 0.2s;" onmouseover="this.style.background='rgba(56,189,248,0.28)'" onmouseout="this.style.background='rgba(56,189,248,0.15)'">
                        <span>📂</span> اختيار صور من الجهاز / التنزيلات
                    </button>
                    <button type="button" onclick="FinancialOCR.openWhatsAppWebPopup()" style="background:linear-gradient(135deg, rgba(37,211,102,0.22), rgba(18,140,126,0.22)); border:1.5px solid #25D366; color:#86efac; padding:8px 14px; border-radius:10px; font-weight:800; font-size:0.85rem; cursor:pointer; display:inline-flex; align-items:center; gap:6px; transition:all 0.2s;" onmouseover="this.style.background='rgba(37,211,102,0.35)'" onmouseout="this.style.background='rgba(37,211,102,0.22)'" title="فتح واتساب ويب في نافذة جانبية فورية لسحب الإشعارات منها">
                        <span>🌐</span> فتح واتساب ويب في نافذة جانبية ↗
                    </button>
                </div>
                <button type="button" id="btn-clear-whatsapp-tray" onclick="FinancialOCR.clearWhatsAppTray()" style="display:none; background:rgba(239,68,68,0.12); border:1.5px solid #ef4444; color:#fca5a5; padding:8px 12px; border-radius:10px; font-weight:800; font-size:0.82rem; cursor:pointer;">
                    <span>🧹</span> مسح القائمة
                </button>
            </div>

            <!-- Collected Receipts Container -->
            <div id="whatsapp-tray-wrapper" style="display:none; background:rgba(0,0,0,0.35); border:1px solid rgba(255,255,255,0.1); border-radius:14px; padding:12px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <span id="whatsapp-tray-count-badge" style="color:#86efac; font-size:0.85rem; font-weight:900;">
                        🖼️ الإشعارات الجاهزة للمسح: ( 0 إشعار )
                    </span>
                    <span style="color:#94a3b8; font-size:0.75rem;">انقر على ✕ لحذف أي صورة</span>
                </div>
                <div id="whatsapp-tray-gallery" style="display:flex; gap:10px; overflow-x:auto; padding:6px 2px; scrollbar-width:thin;">
                    <!-- Dynamically populated thumbnails -->
                </div>
            </div>

        </div>

        <!-- Footer / Action CTA -->
        <div style="padding:14px 22px; background:rgba(15,23,42,0.98); border-top:1.5px solid rgba(255,255,255,0.1); display:flex; justify-content:space-between; align-items:center; gap:12px;">
            <button type="button" onclick="FinancialOCR.closeWhatsAppIngest()" style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.18); color:#cbd5e1; padding:10px 18px; border-radius:10px; font-weight:800; font-size:0.9rem; cursor:pointer;">
                إلغاء
            </button>
            <button type="button" id="btn-start-whatsapp-scan" onclick="FinancialOCR.startWhatsAppScan()" disabled style="flex:1; background:linear-gradient(135deg, #10b981, #059669); opacity:0.5; cursor:not-allowed; border:none; color:#ffffff; padding:12px 22px; border-radius:10px; font-weight:900; font-size:1.05rem; display:flex; align-items:center; justify-content:center; gap:8px; box-shadow:0 4px 18px rgba(16,185,129,0.35); transition:all 0.2s;">
                <span>🚀</span> <span id="btn-start-whatsapp-scan-text">ابدأ المسح وتفريغ البيانات في السند (0 إشعار)</span>
            </button>
        </div>

    </div>
</div>

<!-- Interactive High-Resolution Image Zoom & Pan Lightbox Modal -->
<div id="financial-ocr-zoom-modal" style="display:none; position:fixed !important; inset:0 !important; top:0 !important; left:0 !important; right:0 !important; bottom:0 !important; width:100vw !important; height:100vh !important; background:rgba(2,6,23,0.97) !important; backdrop-filter:blur(18px); -webkit-backdrop-filter:blur(18px); z-index:2147483647 !important; flex-direction:column; font-family:'Tajawal',sans-serif; direction:rtl; user-select:none; box-sizing:border-box;">
    
    <!-- Top Floating Toolbar -->
    <div style="padding:12px 24px; background:linear-gradient(180deg, rgba(15,23,42,0.95), rgba(15,23,42,0.7)); border-bottom:1px solid rgba(255,255,255,0.1); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; z-index:10;">
        <div style="display:flex; align-items:center; gap:12px;">
            <span style="font-size:1.6rem; filter:drop-shadow(0 0 10px #38bdf8);">🔍</span>
            <div>
                <h3 id="ocr-zoom-title" style="margin:0; color:#fff; font-size:1.2rem; font-weight:900;">تدقيق وتكبير صورة الشيك / الإشعار</h3>
                <span id="ocr-zoom-meta" style="color:#94a3b8; font-size:0.85rem; font-weight:700;">المستند 1 من 1</span>
            </div>
        </div>

        <!-- Zoom Controls -->
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <button type="button" onclick="FinancialOCR.zoomIn()" style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.2); color:#fff; padding:6px 14px; border-radius:8px; font-weight:800; font-size:1rem; cursor:pointer;" title="تكبير (+)">🔍 +</button>
            <button type="button" onclick="FinancialOCR.zoomOut()" style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.2); color:#fff; padding:6px 14px; border-radius:8px; font-weight:800; font-size:1rem; cursor:pointer;" title="تصغير (-)">🔍 -</button>
            <span id="ocr-zoom-scale-badge" style="background:rgba(56,189,248,0.22); border:1px solid #38bdf8; color:#7dd3fc; padding:5px 12px; border-radius:8px; font-weight:900; font-size:0.92rem; font-family:'Consolas',monospace;" title="نسبة التكبير الحالية">100%</span>
            <button type="button" onclick="FinancialOCR.zoomReset()" style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.2); color:#fff; padding:6px 12px; border-radius:8px; font-weight:800; font-size:0.9rem; cursor:pointer;" title="إعادة ضبط الحجم (100%)">100%</button>
            <button type="button" onclick="FinancialOCR.zoomFit()" style="background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.2); color:#fff; padding:6px 12px; border-radius:8px; font-weight:800; font-size:0.9rem; cursor:pointer;" title="ملاءمة الشاشة">⊡ ملاءمة</button>
            <button type="button" onclick="FinancialOCR.rotateImage()" style="background:rgba(56,189,248,0.15); border:1px solid #38bdf8; color:#7dd3fc; padding:6px 14px; border-radius:8px; font-weight:800; font-size:0.9rem; cursor:pointer; display:flex; align-items:center; gap:5px;" title="تدوير الصورة 90 درجة">🔄 تدوير 90°</button>
            <button type="button" id="btn-toggle-contrast" onclick="FinancialOCR.toggleContrastFilter()" style="background:rgba(168,85,247,0.15); border:1px solid #c084fc; color:#d8b4fe; padding:6px 14px; border-radius:8px; font-weight:800; font-size:0.9rem; cursor:pointer; display:flex; align-items:center; gap:5px;" title="توضيح خط اليد والأختام">🌓 تباين عالي</button>
            
            <button type="button" onclick="FinancialOCR.closeZoomViewer()" style="background:rgba(239,68,68,0.2); border:1px solid #ef4444; color:#fca5a5; padding:6px 16px; border-radius:8px; font-weight:900; font-size:1.1rem; cursor:pointer; margin-right:6px;" title="إغلاق المعاينة (Esc)">✕</button>
        </div>
    </div>

    <!-- Viewport Container for Panning & Zooming -->
    <div id="ocr-zoom-viewport" style="flex:1; width:100%; height:100%; position:relative; overflow:hidden; display:flex; align-items:center; justify-content:center; cursor:grab;">
        <img id="ocr-zoom-img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="معاينة المستند المالي المكبر" style="max-width:90%; max-height:90%; object-fit:contain; transform-origin:center center; transition:transform 0.05s ease-out; pointer-events:auto; box-shadow:0 15px 35px rgba(0,0,0,0.65);">
    </div>

    <!-- Bottom Verification Helper Bar -->
    <div style="padding:10px 24px; background:linear-gradient(0deg, rgba(15,23,42,0.95), rgba(15,23,42,0.7)); border-top:1px solid rgba(255,255,255,0.1); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; z-index:10;">
        <span style="color:#94a3b8; font-size:0.85rem; display:flex; align-items:center; gap:6px;">
            <span>💡</span> يمكنك استخدام <strong>عجلة الفأرة للتكبير والتصغير</strong>، وسحب الصورة بالماوس لمعاينة التوقيع والمبلغ والأرقام بدقة.
        </span>
        <button type="button" onclick="FinancialOCR.closeZoomViewer()" style="background:linear-gradient(135deg, #10b981, #059669); border:none; color:#fff; padding:8px 24px; border-radius:8px; font-weight:900; font-size:1rem; cursor:pointer; box-shadow:0 4px 15px rgba(16,185,129,0.4); display:flex; align-items:center; gap:6px;">
            <span>✓</span> تم التحقق من الشيك
        </button>
    </div>

</div>

<!-- Central Batch Audit & Warning Modal (الرسائل التحذيرية التلخيصية الكبرى في منتصف الشاشة) -->
<div id="financial-ocr-batch-alert-modal" style="display:none; position:fixed; inset:0; background:rgba(2,6,23,0.85); backdrop-filter:blur(10px); -webkit-backdrop-filter:blur(10px); z-index:2147483647; align-items:center; justify-content:center; padding:16px; font-family:'Tajawal',sans-serif; direction:rtl; box-sizing:border-box;">
    <div style="width:100%; max-width:620px; background:linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.98)); border:2px solid rgba(239,68,68,0.6); border-radius:16px; box-shadow:0 25px 60px rgba(0,0,0,0.8), 0 0 35px rgba(239,68,68,0.3); padding:24px; color:#fff; display:flex; flex-direction:column; gap:16px; position:relative;">
        
        <!-- Header -->
        <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:12px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-size:1.8rem; animation:ocrEmergencyGlow 0.8s infinite alternate;">⚠️</span>
                <div>
                    <h3 style="margin:0; font-size:1.3rem; font-weight:900; color:#f87171;">تقرير تدقيق وتنبيهات الدفعة المصرفية</h3>
                    <span style="color:#94a3b8; font-size:0.85rem; font-weight:700;">فحص محاسبي فوري لكافة السندات قبل الحفظ والاعتماد</span>
                </div>
            </div>
            <button type="button" onclick="FinancialOCR.closeBatchAlertModal()" style="background:rgba(255,255,255,0.08); border:none; color:#cbd5e1; width:34px; height:34px; border-radius:8px; font-size:1.1rem; cursor:pointer; display:flex; align-items:center; justify-content:center;">✕</button>
        </div>

        <!-- Alert Items Container -->
        <div id="ocr-batch-alert-body" style="display:flex; flex-direction:column; gap:10px; max-height:360px; overflow-y:auto; padding:2px;">
            <!-- Injected dynamically via JS: counts of duplicate, unclear, and non-financial items -->
        </div>

        <!-- Guidance Message -->
        <div style="background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.1); border-radius:10px; padding:10px 14px; font-size:0.84rem; color:#cbd5e1; line-height:1.4;">
            💡 <strong>توجيه محاسبي:</strong> يمكنك النقر على أي تنبيه أعلاه للانتقال فوراً للمستند وتصحيحه، أو استبعاد المستندات غير الصالحة، أو إعادة قراءتها بالذكاء الاصطناعي.
        </div>

        <!-- Actions -->
        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding-top:8px;">
            <button type="button" onclick="FinancialOCR.closeBatchAlertModal()" style="flex:1; height:42px; background:linear-gradient(135deg, #0284c7, #0369a1); border:none; color:#fff; border-radius:10px; font-size:0.95rem; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:6px;">
                <span>🔍</span> تدقيق ومراجعة المستندات
            </button>
            <button type="button" onclick="FinancialOCR.rescanAllBatchItems(); FinancialOCR.closeBatchAlertModal();" style="flex:1; height:42px; background:linear-gradient(135deg, rgba(56,189,248,0.25), rgba(14,165,233,0.35)); border:1.5px solid #38bdf8; color:#7dd3fc; border-radius:10px; font-size:0.95rem; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:6px;">
                <span>🔄</span> إعادة فحص الجميع
            </button>
        </div>
    </div>
</div>


<!-- OCR Left Column Custom Properties Context Menu (قائمة خصائص الخط والمظهر للحقول المفرغة كليك يمين) -->
<div id="ocr-custom-props-menu" style="display:none; position:fixed; z-index:2147483647; width:330px; background:linear-gradient(135deg, rgba(15,23,42,0.98), rgba(30,41,59,0.98)); border:2px solid #38bdf8; border-radius:14px; box-shadow:0 15px 40px rgba(0,0,0,0.85), 0 0 25px rgba(56,189,248,0.35); padding:14px 16px; font-family:'Tajawal',sans-serif; direction:rtl; box-sizing:border-box; color:#fff; backdrop-filter:blur(14px); -webkit-backdrop-filter:blur(14px); user-select:none;">
    
    <!-- Menu Header -->
    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid rgba(255,255,255,0.15); padding-bottom:8px; margin-bottom:12px;">
        <div style="display:flex; align-items:center; gap:6px;">
            <span style="font-size:1.2rem;">🎨</span>
            <strong id="ocr-prop-menu-title" style="font-size:0.96rem; font-weight:900; color:#38bdf8;">خصائص المظهر والخط</strong>
        </div>
        <button type="button" onclick="FinancialOCR.closePropsMenu()" style="background:rgba(239,68,68,0.2); border:1px solid #ef4444; color:#fca5a5; width:24px; height:24px; border-radius:6px; font-size:0.9rem; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center;" title="إغلاق">✕</button>
    </div>

    <!-- Active Field Indicator Badge -->
    <div style="background:rgba(56,189,248,0.1); border:1px solid rgba(56,189,248,0.25); border-radius:6px; padding:4px 8px; margin-bottom:12px; display:flex; align-items:center; justify-content:space-between; font-size:0.80rem;">
        <span style="color:#94a3b8;">الحقل المحدد:</span>
        <span id="ocr-prop-field-name-badge" style="color:#fef08a; font-weight:900;">المبلغ</span>
    </div>

    <!-- Section 1: حجم الخط (Font Size) -->
    <div style="display:flex; flex-direction:column; gap:6px; margin-bottom:14px;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <label style="font-size:0.86rem; font-weight:800; color:#e2e8f0; margin:0;">حجم الخط:</label>
            <span id="ocr-prop-size-badge" style="font-size:0.86rem; font-weight:900; color:#38bdf8; font-family:'Consolas',monospace; background:rgba(15,23,42,0.8); padding:2px 8px; border-radius:6px; border:1px solid rgba(56,189,248,0.4);">5.60rem</span>
        </div>
        <div style="display:flex; align-items:center; gap:8px;">
            <button type="button" onclick="FinancialOCR.stepPropFontSize(-0.1)" style="width:34px; height:32px; background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.2); color:#fff; border-radius:6px; font-size:1.1rem; font-weight:900; cursor:pointer;" title="تصغير الخط (-)">−</button>
            <input type="range" id="ocr-prop-size-range" min="0.8" max="7.5" step="0.05" value="5.60" oninput="FinancialOCR.onPropSizeSlider(this.value)" style="flex:1; cursor:pointer; accent-color:#38bdf8;">
            <button type="button" onclick="FinancialOCR.stepPropFontSize(0.1)" style="width:34px; height:32px; background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.2); color:#fff; border-radius:6px; font-size:1.1rem; font-weight:900; cursor:pointer;" title="تكبير الخط (+)">+</button>
        </div>
    </div>

    <!-- Section 2: لون الخط (Font Color) -->
    <div style="display:flex; flex-direction:column; gap:6px; margin-bottom:14px;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <label style="font-size:0.86rem; font-weight:800; color:#e2e8f0; margin:0;">لون الخط:</label>
            <div style="display:flex; align-items:center; gap:6px;">
                <span id="ocr-prop-color-code" style="font-size:0.82rem; font-weight:800; color:#cbd5e1; font-family:'Consolas',monospace;">#fef08a</span>
                <span id="ocr-prop-color-preview-circle" style="width:16px; height:16px; border-radius:50%; background:#fef08a; display:inline-block; border:1px solid #fff;"></span>
            </div>
        </div>
        <!-- Color Palette Quick Pick Swatches -->
        <div style="display:flex; align-items:center; justify-content:space-between; gap:4px; margin-top:2px;">
            <button type="button" onclick="FinancialOCR.setPropColor('#fef08a')" style="width:26px; height:26px; border-radius:50%; background:#fef08a; border:2px solid rgba(255,255,255,0.4); cursor:pointer; transition:transform 0.1s;" title="ذهبي ناصع"></button>
            <button type="button" onclick="FinancialOCR.setPropColor('#fbbf24')" style="width:26px; height:26px; border-radius:50%; background:#fbbf24; border:2px solid rgba(255,255,255,0.4); cursor:pointer; transition:transform 0.1s;" title="كهرماني"></button>
            <button type="button" onclick="FinancialOCR.setPropColor('#ffffff')" style="width:26px; height:26px; border-radius:50%; background:#ffffff; border:2px solid rgba(255,255,255,0.4); cursor:pointer; transition:transform 0.1s;" title="أبيض ناصع"></button>
            <button type="button" onclick="FinancialOCR.setPropColor('#38bdf8')" style="width:26px; height:26px; border-radius:50%; background:#38bdf8; border:2px solid rgba(255,255,255,0.4); cursor:pointer; transition:transform 0.1s;" title="سماوي نيون"></button>
            <button type="button" onclick="FinancialOCR.setPropColor('#34d399')" style="width:26px; height:26px; border-radius:50%; background:#34d399; border:2px solid rgba(255,255,255,0.4); cursor:pointer; transition:transform 0.1s;" title="زمردي أخضر"></button>
            <button type="button" onclick="FinancialOCR.setPropColor('#f87171')" style="width:26px; height:26px; border-radius:50%; background:#f87171; border:2px solid rgba(255,255,255,0.4); cursor:pointer; transition:transform 0.1s;" title="أحمر ساطع"></button>
            <button type="button" onclick="FinancialOCR.setPropColor('#c084fc')" style="width:26px; height:26px; border-radius:50%; background:#c084fc; border:2px solid rgba(255,255,255,0.4); cursor:pointer; transition:transform 0.1s;" title="بنفسجي"></button>
            <button type="button" onclick="FinancialOCR.setPropColor('#f472b6')" style="width:26px; height:26px; border-radius:50%; background:#f472b6; border:2px solid rgba(255,255,255,0.4); cursor:pointer; transition:transform 0.1s;" title="وردي"></button>
            <!-- Native Color Picker Input -->
            <label style="position:relative; width:26px; height:26px; border-radius:50%; overflow:hidden; border:2px solid rgba(255,255,255,0.6); cursor:pointer; display:inline-flex; align-items:center; justify-content:center; background:conic-gradient(red, yellow, lime, aqua, blue, magenta, red);" title="لوحة ألوان مخصصة">
                <input type="color" id="ocr-prop-color-picker" onchange="FinancialOCR.setPropColor(this.value)" style="position:absolute; opacity:0; width:100%; height:100%; cursor:pointer;">
            </label>
        </div>
    </div>

    <!-- Section 3: الفاصلة الألفية (Thousands Separator) -->
    <div id="ocr-prop-thousands-row" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:6px 10px;">
        <div style="display:flex; align-items:center; gap:6px;">
            <span style="font-size:1.05rem;">🔢</span>
            <span style="font-size:0.86rem; font-weight:800; color:#e2e8f0;">الفاصلة الألفية (،):</span>
        </div>
        <button type="button" id="ocr-prop-sep-btn" onclick="FinancialOCR.togglePropThousandsSep()" style="background:rgba(16,185,129,0.2); border:1.5px solid #10b981; color:#34d399; padding:4px 12px; border-radius:6px; font-weight:900; font-size:0.84rem; cursor:pointer; display:flex; align-items:center; gap:4px; transition:all 0.15s ease;">
            <span id="ocr-prop-sep-icon">✓</span> <span id="ocr-prop-sep-text">مفعل (مثال: 20,000)</span>
        </button>
    </div>

    <!-- Section 4: الخانات العشرية (Decimals) -->
    <div id="ocr-prop-decimals-row" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:6px 10px;">
        <div style="display:flex; align-items:center; gap:6px;">
            <span style="font-size:1.05rem;">✨</span>
            <span style="font-size:0.86rem; font-weight:800; color:#e2e8f0;">الخانات العشرية:</span>
        </div>
        <div style="display:flex; align-items:center; gap:6px;">
            <button type="button" id="ocr-prop-dec-0-btn" onclick="FinancialOCR.setPropDecimals(0)" style="background:#1e293b; border:1.5px solid #38bdf8; color:#7dd3fc; border-radius:6px; padding:3px 10px; cursor:pointer; font-weight:900; font-size:0.82rem;">بدون (.0)</button>
            <button type="button" id="ocr-prop-dec-2-btn" onclick="FinancialOCR.setPropDecimals(2)" style="background:#1e293b; border:1px solid rgba(255,255,255,0.2); color:#cbd5e1; border-radius:6px; padding:3px 10px; cursor:pointer; font-weight:800; font-size:0.82rem;">خانتين (.00)</button>
        </div>
    </div>

    <!-- Section 5: سمك الخط (Font Weight) -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.1); border-radius:8px; padding:6px 10px;">
        <div style="display:flex; align-items:center; gap:6px;">
            <span style="font-size:1.0rem;">💪</span>
            <span style="font-size:0.86rem; font-weight:800; color:#e2e8f0;">سمك الخط:</span>
        </div>
        <div style="display:flex; align-items:center; gap:4px;" id="ocr-prop-weight-group">
            <button type="button" id="ocr-prop-weight-600" onclick="FinancialOCR.setPropWeight('600')" style="background:#1e293b; border:1px solid rgba(255,255,255,0.2); color:#cbd5e1; border-radius:5px; padding:2px 8px; cursor:pointer; font-size:0.78rem;">عادي</button>
            <button type="button" id="ocr-prop-weight-800" onclick="FinancialOCR.setPropWeight('800')" style="background:#1e293b; border:1px solid rgba(255,255,255,0.2); color:#cbd5e1; border-radius:5px; padding:2px 8px; cursor:pointer; font-size:0.78rem;">عريض</button>
            <button type="button" id="ocr-prop-weight-900" onclick="FinancialOCR.setPropWeight('900')" style="background:rgba(56,189,248,0.25); border:1.5px solid #38bdf8; color:#7dd3fc; border-radius:5px; padding:2px 8px; cursor:pointer; font-weight:900; font-size:0.78rem;">ضخم</button>
        </div>
    </div>

    <!-- Section 6: الأزرار الرئيسية (حفظ دائم واستعادة) -->
    <div style="display:flex; flex-direction:column; gap:8px; margin-top:8px; border-top:1px solid rgba(255,255,255,0.1); padding-top:10px;">
        <button type="button" id="ocr-prop-save-btn" onclick="FinancialOCR.saveFieldPreferences()" style="height:40px; background:linear-gradient(135deg, #10b981 0%, #059669 100%); border:1.5px solid #34d399; color:#fff; border-radius:8px; font-size:0.95rem; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:6px; box-shadow:0 4px 15px rgba(16,185,129,0.4); transition:all 0.2s;">
            <span>💾</span> <span id="ocr-prop-save-text">حفظ الخصائص وتثبيتها</span>
        </button>
        <button type="button" onclick="FinancialOCR.resetCurrentFieldProp()" style="height:30px; background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.18); color:#cbd5e1; border-radius:6px; font-size:0.78rem; font-weight:800; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:4px;">
            <span>↺</span> <span>استعادة الحجم واللون الافتراضي</span>
        </button>
    </div>

</div>

<script>
// Global Fallback Bridge to ensure openTrainer always works from any screen or timing
window.openFinancialOCRTrainer = function() {
    if (window.FinancialOCR && typeof window.FinancialOCR.openTrainer === 'function') {
        window.FinancialOCR.openTrainer();
    } else {
        var m = document.getElementById('financial-ocr-trainer-modal');
        if (m) m.style.display = 'flex';
    }
};

if (!window.FinancialOCR) {
    window.FinancialOCR = {
        openTrainer: function() { window.openFinancialOCRTrainer(); },
        openScanner: function(opts) {
            var fi = document.getElementById('financial-ocr-file-input');
            if (fi) fi.click();
        },
        openKeyModal: function() {
            var m = document.getElementById('financial-ocr-key-modal');
            if (m) m.style.display = 'flex';
        },
        closeTrainer: function() {
            var m = document.getElementById('financial-ocr-trainer-modal');
            if (m) m.style.display = 'none';
        },
        closeKeyModal: function() {
            var m = document.getElementById('financial-ocr-key-modal');
            if (m) m.style.display = 'none';
        },
        closeReviewModal: function() {
            var m = document.getElementById('financial-ocr-review-modal');
            if (m) m.style.display = 'none';
            document.body.classList.remove('ocr-modal-active');
        },
        cancelAndExitLoading: function(alsoCloseReview) {
            var l = document.getElementById('financial-ocr-loading');
            if (l) l.style.display = 'none';
            if (alsoCloseReview) this.closeReviewModal();
            else if (document.getElementById('financial-ocr-review-modal')?.style.display !== 'flex') document.body.classList.remove('ocr-modal-active');
        }
    };
}
</script>

<style>
@keyframes ocrSpinRing { to { transform: rotate(360deg); } }
@keyframes ocrSpinRingReverse { to { transform: rotate(-360deg); } }
@keyframes pulseScale { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.15); } }
@keyframes ocrEmergencyGlow {
    0% { transform: scale(1); box-shadow: 0 0 6px rgba(239, 68, 68, 0.7); filter: brightness(1); }
    100% { transform: scale(1.08); box-shadow: 0 0 16px rgba(239, 68, 68, 1), 0 0 24px rgba(220, 38, 38, 0.85); filter: brightness(1.2); }
}
@keyframes ocrWarningPulse {
    0% { transform: scale(1); box-shadow: 0 0 5px rgba(245, 158, 11, 0.6); }
    100% { transform: scale(1.06); box-shadow: 0 0 14px rgba(245, 158, 11, 0.95); }
}
@keyframes ocrModalPopIn {
    0% { opacity: 0; transform: scale(0.9) translateY(20px); }
    100% { opacity: 1; transform: scale(1) translateY(0); }
}
@keyframes ocrModalFadeIn {
    0% { opacity: 0; }
    100% { opacity: 1; }
}
#btn-fraud-disclaimer-confirm:hover {
    transform: translateY(-2px) scale(1.02) !important;
    box-shadow: 0 6px 32px rgba(168, 85, 247, 0.85) !important;
    filter: brightness(1.1) !important;
}
#btn-fraud-disclaimer-cancel:hover {
    background: rgba(255, 255, 255, 0.15) !important;
    border-color: rgba(255, 255, 255, 0.4) !important;
    color: #ffffff !important;
    transform: translateY(-2px) !important;
}
#btn-fraud-disclaimer-close:hover {
    background: rgba(239, 68, 68, 0.25) !important;
    border-color: #ef4444 !important;
    color: #fca5a5 !important;
}

.ocr-dashboard-col {
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s ease, border-color 0.25s ease !important;
}
.ocr-dashboard-col:hover {
    transform: translateY(-3px) scale(1.004) !important;
    border-color: rgba(56, 189, 248, 0.7) !important;
    box-shadow: 0 14px 35px rgba(0, 0, 0, 0.7), 0 0 25px rgba(56, 189, 248, 0.25) !important;
    z-index: 10;
}
.ocr-field-box {
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease !important;
    flex-shrink: 0 !important;
}
.ocr-field-box:hover, .ocr-field-box:focus-within {
    transform: translateY(-1.5px) !important;
    filter: brightness(1.08) !important;
}
#ocr-field-date,
#ocr-field-date::-webkit-datetime-edit,
#ocr-field-date::-webkit-datetime-edit-fields-wrapper,
#ocr-field-date::-webkit-date-and-time-value {
    display: inline-flex !important;
    justify-content: center !important;
    text-align: center !important;
    width: 100% !important;
    margin: 0 auto !important;
    font-size: 0.98rem;
    font-weight: 900 !important;
    height: 36px !important;
    line-height: 36px !important;
}
#ocr-field-date::-webkit-calendar-picker-indicator {
    transform: scale(1.0) !important;
    cursor: pointer !important;
    margin: 0 2px !important;
}
#ocr-field-ref-no {
    font-size: 1.08rem;
    font-weight: 900 !important;
    height: 38px !important;
    text-align: center !important;
    direction: ltr !important;
    margin: 0 auto !important;
}
#ocr-field-amount {
    color: #fef08a !important;
    background: #000000 !important;
    border: 2.5px solid #fbbf24 !important;
    font-weight: 900 !important;
    font-size: 1.85rem;
    height: 42px !important;
    text-shadow: 0 0 14px rgba(251, 191, 36, 0.5) !important;
    font-family: 'Inter', 'Bahnschrift', 'Segoe UI', 'Tajawal', sans-serif !important;
    font-variant-numeric: tabular-nums !important;
    letter-spacing: -0.4px !important;
    text-align: center !important;
    direction: ltr !important;
}
#ocr-field-amount::placeholder {
    color: rgba(254, 240, 138, 0.35) !important;
}
#ocr-field-sender-acc {
    font-size: 1.00rem;
    height: 36px !important;
    text-align: center !important;
    direction: ltr !important;
    margin: 0 auto !important;
}
#ocr-field-receiver-acc {
    font-size: 1.00rem;
    height: 36px !important;
    text-align: center !important;
    direction: ltr !important;
    margin: 0 auto !important;
}
#ocr-field-receiver {
    font-size: 0.92rem;
    height: 36px !important;
    text-align: center !important;
    margin: 0 auto !important;
}
.ocr-responsive-grid {
    grid-template-columns: minmax(0, 1.78fr) minmax(0, 1.255fr) minmax(0, 0.965fr) !important;
    height: 100% !important;
    max-height: 100% !important;
    box-sizing: border-box !important;
    overflow-x: auto !important;
}

/* Total Viewport Domination: When OCR Modal is active, HIDE EVERYTHING else in the page */
html.ocr-modal-active, body.ocr-modal-active {
    overflow: hidden !important;
    margin: 0 !important;
    padding: 0 !important;
    width: 100vw !important;
    height: 100vh !important;
    max-width: 100vw !important;
    max-height: 100vh !important;
    background: #020617 !important;
}

body.ocr-modal-active > *:not(#financial-ocr-review-modal):not(#financial-ocr-loading):not(#financial-ocr-zoom-modal):not(#financial-ocr-key-modal):not(#financial-ocr-trainer-modal):not(#financial-ocr-whatsapp-modal):not(#financial-ocr-batch-alert-modal):not(#financial-ocr-file-input):not(.ocr-toast) {
    display: none !important;
    visibility: hidden !important;
    opacity: 0 !important;
    pointer-events: none !important;
}

#financial-ocr-zoom-modal,
#financial-ocr-batch-alert-modal,
#financial-ocr-trainer-modal,
#financial-ocr-whatsapp-modal,
#financial-ocr-key-modal {
    z-index: 2147483647 !important;
}

/* Modern Animated Ads Waiting Screen Animations & Motion Gestures */
@keyframes ocrAdFloatSine1 {
    0% { transform: translateY(0px) rotate(0deg) scale(1); }
    50% { transform: translateY(-16px) rotate(4deg) scale(1.04); }
    100% { transform: translateY(0px) rotate(0deg) scale(1); }
}
@keyframes ocrAdFloatSine2 {
    0% { transform: translateY(0px) rotate(0deg) scale(1); }
    50% { transform: translateY(18px) rotate(-5deg) scale(1.05); }
    100% { transform: translateY(0px) rotate(0deg) scale(1); }
}
@keyframes ocrAdFloatSine3 {
    0% { transform: translateX(0px) translateY(0px); }
    50% { transform: translateX(12px) translateY(-10px); }
    100% { transform: translateX(0px) translateY(0px); }
}
@keyframes ocrAdFloatSine4 {
    0% { transform: translateX(0px) translateY(0px); }
    50% { transform: translateX(-12px) translateY(10px); }
    100% { transform: translateX(0px) translateY(0px); }
}
@keyframes ocrAdGlowBar {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}
@keyframes ocrKenBurns {
    0% { transform: scale(1); opacity: 0.85; }
    50% { transform: scale(1.035); opacity: 1; }
    100% { transform: scale(1.02); opacity: 1; }
}
.ocr-twin-ad-card:hover {
    transform: translateY(-3px) scale(1.012);
    border-color: #38bdf8 !important;
    box-shadow: 0 28px 65px rgba(0,0,0,0.92), 0 0 35px rgba(56,189,248,0.3) !important;
}
#ocr-ad-card-1.ocr-twin-ad-card:hover {
    border-color: #c084fc !important;
    box-shadow: 0 28px 65px rgba(0,0,0,0.92), 0 0 35px rgba(168,85,247,0.35) !important;
}
@media (max-width: 900px) {
    .ocr-twin-ads-grid {
        grid-template-columns: 1fr !important;
    }
    .ocr-ad-float-circle, .ocr-ad-float-rect {
        display: none !important;
    }
    #financial-ocr-loading {
        padding: 10px !important;
    }
}
</style>
