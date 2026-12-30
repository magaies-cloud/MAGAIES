<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

// =============================================================
// MAGAIEES ERP 2026 - Customer Inbound Bankak Receipt Submission Portal
// بوابة العميل لإرسال إشعار تحويل بنكك وتأكيد السداد للشركة
// =============================================================
require_once 'db_bridge.php';
$pdo = getDBConnection();

global $GLOBAL_TENANT_ID;
$tenantId = $_GET['tenant_id'] ?? $_GET['t'] ?? (!empty($GLOBAL_TENANT_ID) ? (string)$GLOBAL_TENANT_ID : '12');
$companyName = 'السيطرة لإدارة الأعمال والحلول الذكية';
try {
    if ($pdo) {
        $cName = null;
        try {
            $stmt = $pdo->prepare("SELECT COALESCE(NULLIF(company_name, ''), name) FROM tenants WHERE id = ?");
            $stmt->execute([$tenantId]);
            $cName = $stmt->fetchColumn();
        } catch (Exception $e1) {
            try {
                $stmt = $pdo->prepare("SELECT company_name FROM tenants WHERE id = ?");
                $stmt->execute([$tenantId]);
                $cName = $stmt->fetchColumn();
            } catch (Exception $e2) {
                $stmt = $pdo->prepare("SELECT name FROM tenants WHERE id = ?");
                $stmt->execute([$tenantId]);
                $cName = $stmt->fetchColumn();
            }
        }
        if ($cName) $companyName = $cName;
    }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>بوابة إرسال إشعار الدفع - <?= htmlspecialchars($companyName) ?></title>
    <link rel="manifest" href="receipt-portal-manifest.php?t=<?= urlencode($tenantId) ?>&name=<?= urlencode($_GET['name'] ?? '') ?>&phone=<?= urlencode($_GET['phone'] ?? '') ?>">
    <meta name="theme-color" content="#047857">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="السيطرة إشعارات">
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <script src="js/magaiees_back.js?v=2026_back_universal" defer></script>
    <style>
        :root {
            --bg-color: #050308;
            --surface: rgba(18, 15, 25, 0.85);
            --primary: #10b981;
            --accent: #38bdf8;
            --border: rgba(255, 255, 255, 0.12);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background-color: var(--bg-color);
            font-family: 'Tajawal', sans-serif;
            color: #fff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            direction: rtl;
        }
        .container {
            width: 100%;
            max-width: 520px;
            background: linear-gradient(145deg, rgba(30, 41, 59, 0.75) 0%, rgba(15, 23, 42, 0.95) 100%);
            border: 2px solid rgba(16, 185, 129, 0.45);
            border-radius: 24px;
            padding: 24px 20px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.85), 0 0 35px rgba(16, 185, 129, 0.25);
            /* gpu-opt */
            /* gpu-opt */
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 1.5px solid var(--border);
            padding-bottom: 16px;
        }
        .logo-badge {
            width: 65px;
            height: 65px;
            margin: 0 auto 10px auto;
            border-radius: 20px;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.3), rgba(56, 189, 248, 0.3));
            border: 2px solid #34d399;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            box-shadow: 0 0 25px rgba(16, 185, 129, 0.45);
        }
        .form-group {
            margin-bottom: 14px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        label {
            font-size: 0.88rem;
            font-weight: 800;
            color: #cbd5e1;
        }
        input, select, textarea {
            width: 100%;
            background: rgba(0, 0, 0, 0.4);
            border: 1.5px solid var(--border);
            border-radius: 12px;
            padding: 12px 14px;
            color: #fff;
            font-family: 'Tajawal', sans-serif;
            font-size: 0.96rem;
            outline: none;
            transition: transform 0.25s ease, opacity 0.25s ease, background-color 0.25s ease, border-color 0.25s ease, color 0.25s ease;
        }
        input:focus, select:focus, textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 15px rgba(16, 185, 129, 0.4);
            background: rgba(0, 0, 0, 0.6);
        }
        .file-upload-box {
            border: 2px dashed rgba(56, 189, 248, 0.5);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            background: rgba(56, 189, 248, 0.05);
            cursor: pointer;
            transition: transform 0.3s ease, opacity 0.3s ease, background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
            position: relative;
        }
        .file-upload-box:hover {
            border-color: #38bdf8;
            background: rgba(56, 189, 248, 0.12);
        }
        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: 2px solid #34d399;
            color: #fff;
            font-family: 'Tajawal', sans-serif;
            font-size: 1.15rem;
            font-weight: 900;
            padding: 14px;
            border-radius: 14px;
            cursor: pointer;
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.5);
            transition: transform 0.25s ease, opacity 0.25s ease, background-color 0.25s ease, border-color 0.25s ease, color 0.25s ease;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(16, 185, 129, 0.7);
        }
        .success-card {
            display: none;
            text-align: center;
            padding: 30px 10px;
            animation: fadeIn 0.4s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
    </style>
    <style id="global-zero-lag-css">.ambient-bg,.ambient-bg .orb,.preset-ribbon-btn::after,.preset-btn::after,.btn-action-hero::after,.btn-run::after,.action-tab.active::before,.sticky-footer::before{display:none!important;content:none!important}*,*::before,*::after{backdrop-filter:none!important;-webkit-backdrop-filter:none!important;animation:none!important}button,a,input,select,[role="button"]{touch-action:manipulation;-webkit-tap-highlight-color:transparent}button,.btn,.modern-btn,.preset-ribbon-btn,.preset-btn,.btn-action-hero,.btn-run,.action-tab,.fin-card,.pos-grid tbody tr{transition:background-color .08s ease,border-color .08s ease,opacity .08s ease!important}button:hover,.btn:hover,.modern-btn:hover,.preset-ribbon-btn:hover,.preset-btn:hover,.btn-action-hero:hover,.del-btn:hover,.modal-close:hover{transform:none!important}</style>
    <link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=2027_gold_v8">
    <script src="js/lang.js?v=2027"></script>
</head>
<body>

    <div class="container">
        
        <!-- Header -->
        <div class="header">
            <div class="logo-badge">📥</div>
            <h2 style="font-size: 1.35rem; font-weight: 900; color: #f8fafc; margin-bottom: 4px;">
                بوابة إرسال إشعار السداد البنكي
            </h2>
            <p style="font-size: 0.85rem; color: #94a3b8; font-weight: 700;">
                إلى: <strong style="color: #38bdf8;"><?= htmlspecialchars($companyName) ?></strong>
            </p>
        </div>

        <!-- Submission Form -->
        <form id="receiptForm" onsubmit="submitReceipt(event)">
            <input type="hidden" name="tenant_id" value="<?= htmlspecialchars($tenantId) ?>">
            <div id="pwaInstallBanner" style="margin-bottom:14px;padding:10px 12px;border-radius:14px;background:linear-gradient(135deg,rgba(4,120,87,0.32),rgba(15,23,42,0.9));border:1.8px solid #fbbf24;display:flex;align-items:center;justify-content:space-between;gap:10px;">
                <div style="text-align:right;"><strong style="color:#fde047;font-size:0.9rem;display:block;">📲 أيقونة السيطرة السريعة</strong><span style="font-size:0.76rem;color:#e2e8f0;">ثبّت الأيقونة على شاشة هاتفك لإرسال الإشعارات بضغطة واحدة</span></div>
                <button type="button" id="btnInstallPwa" onclick="installSaitaraIcon()" style="background:linear-gradient(135deg,#f59e0b,#d97706);color:#000;border:none;border-radius:10px;padding:8px 13px;font-weight:900;font-size:0.82rem;cursor:pointer;white-space:nowrap;">تثبيت الأيقونة ⬇️</button>
            </div>

            <div class="form-group">
                <label>اسم العميل / المؤسسة: <span style="color:#ef4444;">*</span></label>
                <input type="text" id="custName" name="customer_name" value="<?= htmlspecialchars($_GET['name'] ?? '') ?>" placeholder="مثال: شركة البركة للمقاولات" required>
            </div>

            <div class="form-group">
                <label>رقم هاتف الواتساب: <span style="color:#ef4444;">*</span></label>
                <input type="tel" id="custPhone" name="customer_phone" value="<?= htmlspecialchars($_GET['phone'] ?? '') ?>" placeholder="مثال: 0912345678" required style="font-family:'Consolas',monospace; direction:ltr; text-align:right;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div class="form-group">
                    <label>البنك المحول منه:</label>
                    <select name="bank_name" id="bankName">
                        <option value="بنك الخرطوم (بنكك)" selected>بنك الخرطوم (بنكك)</option>
                        <option value="بنك فيصل الإسلامي (فوري)">بنك فيصل (فوري)</option>
                        <option value="بنك أمدرمان الوطني (أوكاش)">أمدرمان (أوكاش)</option>
                        <option value="بنك النيل (سريع)">بنك النيل (سريع)</option>
                        <option value="بنك آخر">بنك آخر</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>المبلغ المحول (SDG):</label>
                    <input type="number" step="any" id="amount" name="amount" placeholder="مثال: 150000 (أو ارفع الصورة)" style="font-family:'Consolas',monospace;">
                </div>
            </div>

            <div class="form-group">
                <label>رقم المعاملة / العملية المصرفية:</label>
                <input type="text" id="transferNo" name="transfer_no" placeholder="مثال: 84920184 (أو يُقرأ تلقائياً من الصورة)" style="font-family:'Consolas',monospace; letter-spacing:1px;">
            </div>

            <div class="form-group">
                <label>صورة إشعار التحويل (لقطة الشاشة):</label>
                <div class="file-upload-box" onclick="document.getElementById('receiptFile').click()">
                    <input type="file" id="receiptFile" name="receipt_file" accept="image/*" style="display:none;" onchange="previewFile(this)">
                    <div id="uploadPlaceholder">
                        <span style="font-size: 2.2rem; display: block; margin-bottom: 6px;">📷</span>
                        <strong style="color: #7dd3fc; font-size: 0.92rem; display: block;">انقر لاختيار أو تصوير إشعار بنكك</strong>
                        <span style="font-size: 0.76rem; color: #94a3b8;">يتم فحص الصورة بالذكاء الاصطناعي وتنزيلها في الحسابات فوراً</span>
                    </div>
                    <img id="filePreview" style="display:none; max-height:160px; max-width:100%; border-radius:10px; margin:0 auto; object-fit:contain;">
                </div>
            </div>

            <button type="submit" id="btnSubmit" class="btn-submit">
                <span>🚀 إرسال الإشعار وتأكيد السداد</span>
            </button>
        </form>

        <!-- Success Result Card -->
        <div id="successCard" class="success-card">
            <div id="resIconBox" style="width: 80px; height: 80px; border-radius: 50%; background: rgba(16, 185, 129, 0.2); border: 2.5px solid #10b981; display: flex; align-items: center; justify-content: center; font-size: 2.6rem; margin: 0 auto 16px auto; box-shadow: 0 0 35px rgba(16, 185, 129, 0.5);">
                ✅
            </div>
            <h3 id="resTitle" style="font-size: 1.35rem; font-weight: 900; color: #f8fafc; margin-bottom: 8px;">
                تم استلام وفحص إشعارك بنجاح!
            </h3>
            <p id="resMessage" style="font-size: 0.90rem; color: #cbd5e1; line-height: 1.5; margin-bottom: 16px;">
                تم فحص إشعار التحويل المالي وتنزيله في حسابكم لدى <strong style="color:#38bdf8;"><?= htmlspecialchars($companyName) ?></strong>.
            </p>
            <div style="background: rgba(0,0,0,0.4); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 12px; font-size: 0.85rem; margin-bottom: 20px; text-align: right;">
                <div style="margin-bottom: 4px;">رقم المعاملة: <strong id="resTransferNo" style="color:#fef08a; font-family:'Consolas',monospace;"></strong></div>
                <div style="margin-bottom: 4px;">المبلغ المعتمد: <strong id="resAmount" style="color:#38bdf8; font-family:'Consolas',monospace;"></strong> SDG</div>
                <div id="resVoucherRow" style="display:none;">رقم سند القبض بالحسابات: <strong id="resVoucherNo" style="color:#34d399; font-family:'Consolas',monospace;"></strong></div>
            </div>
            <button type="button" onclick="location.reload()" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.2); color: #fff; padding: 10px 24px; border-radius: 10px; font-weight: 800; cursor: pointer;">
                إرسال إشعار آخر ➕
            </button>
        </div>

    </div>

    <script>
    let deferredSaitaraPrompt = null;
    try {
        const cn = document.getElementById('custName'), cp = document.getElementById('custPhone');
        if (cn && !cn.value && localStorage.getItem('saitara_cust_name')) cn.value = localStorage.getItem('saitara_cust_name');
        if (cp && !cp.value && localStorage.getItem('saitara_cust_phone')) cp.value = localStorage.getItem('saitara_cust_phone');
    } catch (_) {}
    if ('serviceWorker' in navigator) {
        (window.__mgSwRegPromise = window.__mgSwRegPromise || navigator.serviceWorker.register('./sw.js', { scope: './', updateViaCache: 'none' })).catch(() => {});
    }
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredSaitaraPrompt = e;
        const b = document.getElementById('btnInstallPwa');
        if (b) b.textContent = 'تثبيت فوري بضغطة ⬇️';
    });
    async function installSaitaraIcon() {
        if (deferredSaitaraPrompt) {
            deferredSaitaraPrompt.prompt();
            await deferredSaitaraPrompt.userChoice;
            deferredSaitaraPrompt = null;
        } else {
            alert('📲 لتثبيت أيقونة «السيطرة» على هاتفك:\n• في أندرويد (Chrome): اضغط القائمة (⋮) أعلى المتصفح ثم اختر «تثبيت التطبيق» أو «إضافة إلى الشاشة الرئيسية».\n• في آيفون (Safari): اضغط زر المشاركة (⬆️) بالأسفل ثم اختر «إضافة إلى الشاشة الرئيسية».');
        }
    }

    function previewFile(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('uploadPlaceholder').style.display = 'none';
                const img = document.getElementById('filePreview');
                img.src = e.target.result;
                img.style.display = 'block';
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    async function submitReceipt(e) {
        e.preventDefault();
        const fileIn = document.getElementById('receiptFile');
        const amtIn = document.getElementById('amount');
        const tnoIn = document.getElementById('transferNo');
        const hasFile = fileIn && fileIn.files && fileIn.files.length > 0;
        if (!hasFile && (!amtIn.value || !tnoIn.value.trim())) {
            alert('يرجى إما رفع صورة إشعار البنك أو إدخال المبلغ ورقم العملية المصرفية.');
            return;
        }

        const btn = document.getElementById('btnSubmit');
        btn.disabled = true;
        btn.style.opacity = '0.7';
        btn.innerHTML = '<span>🔄 جاري فحص الإشعار وتنزيله في الحسابات...</span>';

        const form = document.getElementById('receiptForm');
        try {
            localStorage.setItem('saitara_cust_name', document.getElementById('custName')?.value.trim() || '');
            localStorage.setItem('saitara_cust_phone', document.getElementById('custPhone')?.value.trim() || '');
        } catch (_) {}
        const formData = new FormData(form);
        formData.append('action', 'upload');
        formData.append('from_portal', '1');

        try {
            const res = await fetch('api/inbound_receipts.php?action=upload', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data.success) {
                form.style.display = 'none';
                document.getElementById('resTransferNo').textContent = data.transfer_no || tnoIn.value || '---';
                document.getElementById('resAmount').textContent = Number(data.amount || amtIn.value || 0).toLocaleString();
                if (data.status === 'duplicate_rejected') {
                    const iconBox = document.getElementById('resIconBox');
                    iconBox.textContent = '⚠️';
                    iconBox.style.borderColor = '#ef4444';
                    iconBox.style.background = 'rgba(239,68,68,0.2)';
                    document.getElementById('resTitle').textContent = 'تنبيه: إشعار مكرر مسجل مسبقاً!';
                    document.getElementById('resMessage').textContent = 'رقم العملية المصرفية المرسل مسجل ومعتمد مسبقاً في النظام المالي.';
                } else if (['rejected', 'invalid', 'failed', 'fraud_rejected', 'error'].includes(String(data.status || '').toLowerCase()) || (!data.voucher_no && data.approval_mode !== 'review_first' && data.approval_mode !== 'session_review' && data.status !== 'pending_review' && data.issue_reason)) {
                    const iconBox = document.getElementById('resIconBox');
                    iconBox.textContent = '❌';
                    iconBox.style.borderColor = '#ef4444';
                    iconBox.style.background = 'rgba(239,68,68,0.2)';
                    document.getElementById('resTitle').textContent = 'تعذّر اعتماد الإشعار!';
                    document.getElementById('resMessage').textContent = data.message || data.error || data.issue_reason || 'الإشعار غير مكتمل أو مرفوض من نظام التحقق.';
                } else if (data.voucher_no) {
                    document.getElementById('resVoucherRow').style.display = 'block';
                    document.getElementById('resVoucherNo').textContent = data.voucher_no;
                }
                document.getElementById('successCard').style.display = 'block';
            } else {
                alert('خطأ: ' + (data.error || 'تعذر إرسال الإشعار'));
                btn.disabled = false;
                btn.style.opacity = '1';
                btn.innerHTML = '<span>🚀 إرسال الإشعار وتأكيد السداد</span>';
            }
        } catch(err) {
            alert('حدث خطأ في الاتصال بالخادم: ' + err.message);
            btn.disabled = false;
            btn.style.opacity = '1';
            btn.innerHTML = '<span>🚀 إرسال الإشعار وتأكيد السداد</span>';
        }
    }
    </script>
<script>(function(){var l=0;window.loadMagaiesSmartGuide=function(c){if(l){if(c)c();return;}l=1;var s=document.createElement('script');s.src='js/magaies-smart-guide.js?v=<?= @filemtime(__DIR__."/js/magaies-smart-guide.js")?:2027 ?>';s.onload=function(){if(c)c();};document.body.appendChild(s);};window.addEventListener('keydown',function(e){if(e.key==='F1'){e.preventDefault();window.loadMagaiesSmartGuide();}});})();</script>
<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh)(?:;|$)/),lg=localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar';if(lg!=='ar'){document.documentElement.setAttribute('dir','ltr');document.documentElement.setAttribute('lang',lg);var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v6_oxford';document.head.appendChild(s);}})();</script>
</body>
</html>
