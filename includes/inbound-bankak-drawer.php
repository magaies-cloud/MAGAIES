<?php
// =============================================================
// MAGAIEES ERP 2026 - Inbound Bankak Receipts Drawer & Controller
// صينية مراجعة وفحص إشعارات بنكك الواردة من العملاء والربط مع السند المتعدد
// =============================================================
global $GLOBAL_TENANT_ID;
$currentActiveTenant = !empty($GLOBAL_TENANT_ID) ? (string)$GLOBAL_TENANT_ID : '12';
?>
<!-- Inbound Bankak Receipts Floating Drawer Overlay -->
<div id="inbound-bankak-drawer-overlay" style="display:none; position:fixed; top:0; right:var(--sb-collapsed, 62px); bottom:0; left:0; width:calc(100% - var(--sb-collapsed, 62px)); height:100%; background:#060b16; z-index:2147483620; justify-content:center; align-items:center; padding:8px 12px; margin:0; box-sizing:border-box;">
    <div id="inbound-bankak-drawer-panel" style="width:100%; max-width:100%; height:100%; max-height:100%; background:linear-gradient(155deg, #0b1222 0%, #0f172a 55%, #060b16 100%); border:1.5px solid rgba(56,189,248,0.45); border-radius:10px; display:flex; flex-direction:column; color:#fff; font-family:'Cairo','Tajawal',sans-serif; direction:rtl; box-sizing:border-box; position:relative; overflow:hidden;">
        <div id="inbound-platform-drag-header" style="padding:8px 14px; border-bottom:1.5px solid rgba(148,163,184,0.24); background:linear-gradient(90deg, rgba(15,23,42,0.98), rgba(30,41,59,0.95)); display:flex; flex-direction:column; gap:7px; flex-shrink:0; user-select:none;">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:nowrap;">
                <div style="display:flex; align-items:center; gap:7px; flex-shrink:0;">
                    <div style="width:28px; height:28px; border-radius:7px; background:linear-gradient(135deg, #0284c7, #10b981); border:1.4px solid #7dd3fc; display:flex; align-items:center; justify-content:center; font-size:0.95rem;">📥</div>
                    <h3 style="margin:0; font-size:0.98rem; font-weight:900; color:#ffffff; display:flex; align-items:center; gap:6px; white-space:nowrap;">
                        <span>ترحيل الإشعارات</span>
                        <span id="drawer-live-pulse" style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#10b981; box-shadow:0 0 8px #10b981;"></span>
                    </h3>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; align-items:center; gap:8px; flex:1; min-width:0;">
                    <div style="display:flex; align-items:center; gap:5px; min-width:0;">
                        <span style="font-size:0.84rem; color:#7dd3fc; font-weight:900; white-space:nowrap;">من حساب:</span>
                        <div style="position:relative; flex:1; min-width:0;">
                            <input type="text" id="drawer-customer-search-input" autocomplete="off" onclick="InboundBankakManager.openCustomerSearchDropdown(this, true)" onfocus="this.select();InboundBankakManager.openCustomerSearchDropdown(this, true)" oninput="InboundBankakManager.openCustomerSearchDropdown(this, false)" placeholder="قائمة العملاء المرسلين إشعارات..." style="width:100%; height:32px; box-sizing:border-box; background:#0f172a; color:#e0f2fe; border:1.6px solid #38bdf8; border-radius:7px; padding:0 9px 0 27px; font-family:'Cairo','Tajawal',sans-serif; font-size:0.83rem; font-weight:900; outline:none; cursor:pointer;">
                            <button type="button" tabindex="-1" onclick="event.stopPropagation();InboundBankakManager.toggleCustomerSearchDropdown();" title="فتح القائمة المنسدلة للعملاء المرسلين إشعارات" style="position:absolute;left:3px;top:5px;width:21px;height:21px;border:none;border-radius:5px;background:rgba(56,189,248,0.22);color:#7dd3fc;font-size:0.80rem;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;">▾</button>
                        </div>
                    </div>
                    <div style="display:flex; align-items:center; gap:5px; min-width:0;">
                        <span style="font-size:0.84rem; color:#fde047; font-weight:900; white-space:nowrap;">إلى حساب:</span>
                        <div style="position:relative; flex:1; min-width:0;">
                            <input type="text" id="drawer-target-acc-filter" autocomplete="off" onclick="InboundBankakManager.openAccountSearchMenu(this, 'header', true)" onfocus="this.select();InboundBankakManager.openAccountSearchMenu(this, true === 'x' ? '' : 'header', true)" oninput="InboundBankakManager.openAccountSearchMenu(this, 'header', false)" placeholder="اختر الحساب المستلم أو ابحث..." style="width:100%; height:32px; box-sizing:border-box; background:#0f172a; color:#fde047; border:1.6px solid #f59e0b; border-radius:7px; padding:0 9px 0 27px; font-family:'Cairo','Tajawal',sans-serif; font-size:0.83rem; font-weight:900; outline:none; cursor:pointer;">
                            <button type="button" tabindex="-1" onclick="event.stopPropagation();const inp=document.getElementById('drawer-target-acc-filter');if(inp){InboundBankakManager.toggleAccountSearchMenu(inp,'header');}" title="فتح القائمة المنسدلة للحسابات" style="position:absolute;left:3px;top:5px;width:21px;height:21px;border:none;border-radius:5px;background:rgba(245,158,11,0.22);color:#fde047;font-size:0.80rem;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;">▾</button>
                            <input type="hidden" id="drawer-target-bank-select" value="">
                        </div>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:4px; flex-shrink:0;">
                    <button type="button" id="btn-open-wa-governance-center" onclick="InboundBankakManager.openGovernanceCommandCenter()" style="height:26px; padding:0 8px; background:linear-gradient(135deg,#0f766e,#047857); border:1.2px solid #5eead4; color:#ecfdf5; border-radius:6px; cursor:pointer; font-family:inherit; font-size:0.72rem; font-weight:900; display:inline-flex; align-items:center; gap:3px; white-space:nowrap; box-shadow:0 0 10px rgba(20,184,166,0.35);" title="فتح غرفة عمليات الحوكمة وصحة الواتساب وصندوق الصادر وسجل التدقيق">🛡️ غرفة الحوكمة</button>
                    <button type="button" onclick="InboundBankakManager.openColumnCustomizerModal()" style="height:26px; padding:0 7px; background:rgba(99,102,241,0.22); border:1.2px solid #818cf8; color:#e0e7ff; border-radius:6px; cursor:pointer; font-family:inherit; font-size:0.72rem; font-weight:900; display:inline-flex; align-items:center; gap:3px; white-space:nowrap;" title="تخصيص الأعمدة">⚙️ الأعمدة</button>
                    <button type="button" onclick="InboundBankakManager.refreshReceipts()" style="background:rgba(56,189,248,0.16); border:1.2px solid #38bdf8; color:#7dd3fc; border-radius:6px; width:26px; height:26px; cursor:pointer; font-size:0.80rem; display:inline-flex; align-items:center; justify-content:center;" title="تحديث">🔄</button>
                    <button type="button" onclick="InboundBankakManager.closeDrawer()" style="height:26px; padding:0 8px; background:linear-gradient(135deg,#1e293b,#334155); border:1.2px solid #38bdf8; color:#f8fafc; border-radius:6px; cursor:pointer; font-family:inherit; font-size:0.73rem; font-weight:900; display:inline-flex; align-items:center; gap:3px; white-space:nowrap;" title="الرجوع للشاشة السابقة">↩ رجوع</button>
                    <button type="button" onclick="InboundBankakManager.closeDrawer()" style="background:rgba(239,68,68,0.24); border:1.2px solid #ef4444; color:#fecaca; border-radius:6px; width:26px; height:26px; cursor:pointer; font-size:0.88rem; font-weight:900; display:inline-flex; align-items:center; justify-content:center;" title="إغلاق">✕</button>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr auto auto; align-items:center; gap:5px;">
                <button type="button" class="drawer-tab-btn active" data-filter="all" data-tab-color="#0284c7" onclick="InboundBankakManager.filterTab('all', this)" style="height:38px; padding:0 10px; border-radius:8px; border:1.6px solid #38bdf8; background:rgba(2,132,199,0.28); color:#ffffff; font-family:inherit; font-weight:900; font-size:0.84rem; cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:6px; min-width:0;"><span style="display:inline-flex;align-items:center;gap:5px;white-space:nowrap;">الكل <strong id="tab-all-count" style="padding:1px 7px;border-radius:999px;background:rgba(14,165,233,0.32);border:1px solid rgba(125,211,252,0.5);font-size:0.82rem;color:#e0f2fe;font-variant-numeric:tabular-nums;">0</strong></span><strong id="tab-all-sum" style="padding:2px 8px;border-radius:7px;background:rgba(2,6,23,0.52);border:1px solid rgba(253,224,71,0.55);color:#fde047;font-size:0.84rem;font-family:'Inter','Cairo',sans-serif;font-variant-numeric:tabular-nums;direction:ltr;white-space:nowrap;">0</strong></button>
                <button type="button" class="drawer-tab-btn" data-filter="awaiting_approval" data-tab-color="#7c3aed" onclick="InboundBankakManager.onAwaitingTabClick(this)" style="height:38px; padding:0 10px; border-radius:8px; border:1.6px solid #c084fc; background:rgba(124,58,237,0.26); color:#f3e8ff; font-family:inherit; font-weight:900; font-size:0.84rem; cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:6px; min-width:0;" title="اضغط لفتح إشعارات الانتظار في الشاشة الثلاثية للمراجعة والترحيل"><span style="display:inline-flex;align-items:center;gap:5px;white-space:nowrap;">انتظار <strong id="stat-awaiting-count" style="padding:1px 7px;border-radius:999px;background:rgba(168,85,247,0.34);border:1px solid rgba(216,180,254,0.5);font-size:0.82rem;color:#f3e8ff;font-variant-numeric:tabular-nums;">0</strong></span><strong id="stat-awaiting-sum" style="padding:2px 8px;border-radius:7px;background:rgba(2,6,23,0.52);border:1px solid rgba(253,224,71,0.55);color:#fde047;font-size:0.84rem;font-family:'Inter','Cairo',sans-serif;font-variant-numeric:tabular-nums;direction:ltr;white-space:nowrap;">0</strong><span id="tab-awaiting-count" style="display:none;">0</span><span id="stat-pending-count" style="display:none;">0</span></button>
                <button type="button" class="drawer-tab-btn" data-filter="verified" data-tab-color="#059669" onclick="InboundBankakManager.filterTab('verified', this)" style="height:38px; padding:0 10px; border-radius:8px; border:1.6px solid #34d399; background:rgba(5,150,105,0.24); color:#a7f3d0; font-family:inherit; font-weight:900; font-size:0.84rem; cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:6px; min-width:0;"><span style="display:inline-flex;align-items:center;gap:5px;white-space:nowrap;">مرحّل <strong id="stat-verified-count" style="padding:1px 7px;border-radius:999px;background:rgba(16,185,129,0.34);border:1px solid rgba(110,231,183,0.5);font-size:0.82rem;color:#d1fae5;font-variant-numeric:tabular-nums;">0</strong></span><strong id="stat-verified-sum" style="padding:2px 8px;border-radius:7px;background:rgba(2,6,23,0.52);border:1px solid rgba(110,231,183,0.55);color:#6ee7b7;font-size:0.84rem;font-family:'Inter','Cairo',sans-serif;font-variant-numeric:tabular-nums;direction:ltr;white-space:nowrap;">0</strong></button>
                <button type="button" id="btn-review-3col-inbound" onclick="InboundBankakManager.openPendingIn3ColReview()" style="height:38px; padding:0 10px; border-radius:8px; background:linear-gradient(135deg, #6d28d9, #4338ca); border:1.5px solid #c4b5fd; color:#ffffff; font-family:inherit; font-weight:900; font-size:0.80rem; cursor:pointer; display:flex; align-items:center; justify-content:center; white-space:nowrap;" title="فحص ومراجعة إشعارات الانتظار في الشاشة الثلاثية قبل الترحيل">فحص ثلاثي</button>
                <button type="button" id="btn-approve-all-inbound" onclick="InboundBankakManager.approveAllPendingReceipts(this)" title="اختيار العميل وترحيل إشعاراته جماعياً إلى شاشة الحركة المالية" style="height:38px; padding:0 12px; border-radius:8px; background:linear-gradient(135deg, #10b981, #047857); border:1.5px solid #6ee7b7; color:#ffffff; font-family:inherit; font-weight:900; font-size:0.82rem; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:5px; white-space:nowrap;"><span>⚡</span><span>ترحيل جماعي للحركة المالية</span></button>
            </div>
        </div>
        <div id="inbound-receipts-list-container" style="flex:1; overflow:auto; padding:8px 10px; scrollbar-width:thin;">
            <div style="display:flex; justify-content:center; align-items:center; padding:40px 0; color:#94a3b8;">
                <span style="animation:spin 1s linear infinite; font-size:1.3rem; margin-left:8px;">🔄</span> جاري تحميل جدول منصة تدقيق وترحيل الإشعارات...
            </div>
        </div>
    </div>
</div>

<!-- Modal: رفع إشعار تحويل يدوي (Manual Upload Modal) -->
<div id="inbound-manual-upload-modal" style="display:none; position:fixed; inset:0; background:rgba(2, 6, 23, 0.85); backdrop-filter:blur(10px); z-index:9999999; justify-content:center; align-items:center; padding:16px; font-family:'Tajawal',sans-serif; direction:rtl;" onclick="if(event.target===this) InboundBankakManager.closeManualUploadModal()">
    <div style="width:100%; max-width:480px; background:linear-gradient(145deg, rgba(15,23,42,0.98), rgba(30,41,59,0.98)); border:2px solid #10b981; border-radius:20px; box-shadow:0 25px 60px rgba(0,0,0,0.9); padding:20px 22px; color:#fff; display:flex; flex-direction:column; gap:12px;">
        <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:8px;">
            <h3 style="margin:0; font-size:1.15rem; font-weight:900; color:#34d399;">📥 رفع وفحص إشعار تحويل جديد</h3>
            <button type="button" onclick="InboundBankakManager.closeManualUploadModal()" style="background:none; border:none; color:#94a3b8; font-size:1.2rem; cursor:pointer;">✕</button>
        </div>
        <form id="inboundManualUploadForm" onsubmit="InboundBankakManager.handleManualUploadSubmit(event)" style="display:flex; flex-direction:column; gap:10px;">
            <div>
                <label style="font-size:0.80rem; color:#38bdf8; font-weight:800; margin-bottom:4px; display:block;">👤 اسم العميل أو كود الحساب الرقمي (مثال: 105): *</label>
                <input type="text" id="manualCustName" required oninput="InboundBankakManager.onManualCodeOrNameInput(this.value)" placeholder="مثال: 105 أو اسم العميل" style="width:100%; box-sizing:border-box; background:rgba(0,0,0,0.4); border:1px solid rgba(56,189,248,0.4); border-radius:8px; padding:8px 12px; color:#fff; font-weight:800; font-family:'Tajawal',sans-serif;">
                <div id="manualCustCodeHint" style="font-size:0.75rem; color:#34d399; margin-top:3px; display:none; font-weight:800;"></div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <div>
                    <label style="font-size:0.80rem; color:#cbd5e1; font-weight:800; margin-bottom:4px; display:block;">المبلغ (SDG):</label>
                    <input type="number" step="any" id="manualAmount" placeholder="يُقرأ تلقائياً من الصورة" style="width:100%; box-sizing:border-box; background:rgba(0,0,0,0.4); border:1px solid rgba(255,255,255,0.2); border-radius:8px; padding:8px 12px; color:#fff; font-family:'Consolas',monospace;">
                </div>
                <div>
                    <label style="font-size:0.80rem; color:#cbd5e1; font-weight:800; margin-bottom:4px; display:block;">رقم المعاملة / العملية:</label>
                    <input type="text" id="manualTransferNo" placeholder="يُقرأ تلقائياً من الصورة" style="width:100%; box-sizing:border-box; background:rgba(0,0,0,0.4); border:1px solid rgba(255,255,255,0.2); border-radius:8px; padding:8px 12px; color:#fff; font-family:'Consolas',monospace;">
                </div>
            </div>
            <div>
                <label style="font-size:0.80rem; color:#cbd5e1; font-weight:800; margin-bottom:4px; display:block;">رقم هاتف الواتساب:</label>
                <input type="tel" id="manualCustPhone" placeholder="09xxxxxxxx" style="width:100%; box-sizing:border-box; background:rgba(0,0,0,0.4); border:1px solid rgba(255,255,255,0.2); border-radius:8px; padding:8px 12px; color:#fff; font-family:'Consolas',monospace;">
            </div>
            <div>
                <label style="font-size:0.80rem; color:#cbd5e1; font-weight:800; margin-bottom:4px; display:block;">صورة الإشعار (للفحص بالذكاء الاصطناعي):</label>
                <input type="file" id="manualReceiptFile" accept="image/*" style="width:100%; box-sizing:border-box; background:rgba(0,0,0,0.4); border:1px solid rgba(255,255,255,0.2); border-radius:8px; padding:6px; color:#fff; font-size:0.82rem;">
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:8px;">
                <button type="button" onclick="InboundBankakManager.closeManualUploadModal()" style="height:36px; padding:0 16px; border-radius:8px; background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.2); color:#fff; font-weight:800; cursor:pointer;">إلغاء</button>
                <button type="submit" id="btnSubmitManualUpload" style="height:36px; padding:0 20px; border-radius:8px; background:linear-gradient(135deg, #10b981, #059669); border:1.5px solid #34d399; color:#fff; font-weight:900; cursor:pointer;">فحص وتنزيل في الحسابات 🚀</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: إخطار الزبون عبر واتساب بمشكلة الإشعار (Customer WhatsApp Notification Modal) -->
<div id="inbound-customer-alert-modal" style="display:none; position:fixed; inset:0; background:rgba(2, 6, 23, 0.85); backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px); z-index:9999999; justify-content:center; align-items:center; padding:16px; font-family:'Tajawal',sans-serif; direction:rtl;" onclick="if(event.target===this) InboundBankakManager.closeCustomerAlertModal()">
    <div style="width:100%; max-width:540px; background:linear-gradient(145deg, rgba(15,23,42,0.98) 0%, rgba(30,16,56,0.98) 60%, rgba(15,23,42,0.98) 100%); border:2px solid #38bdf8; border-radius:20px; box-shadow:0 25px 60px rgba(0,0,0,0.9), 0 0 40px rgba(56,189,248,0.3); padding:20px 22px; color:#fff; display:flex; flex-direction:column; gap:14px; position:relative; animation:ocrModalPopIn 0.25s ease-out;">
        
        <!-- Header -->
        <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1.5px solid rgba(255,255,255,0.12); padding-bottom:10px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-size:1.6rem;">📲</span>
                <div>
                    <h3 style="margin:0; font-size:1.15rem; font-weight:900; color:#25d366;">إرسال تنبيه رسمي للزبون عبر واتساب</h3>
                    <span style="font-size:0.75rem; color:#94a3b8; font-weight:700;">ابحث بالاسم أو الباسورد السري أو عدّل رقم الواتساب (يُحفظ تلقائياً للعميل)</span>
                </div>
            </div>
            <button type="button" onclick="InboundBankakManager.closeCustomerAlertModal()" style="background:none; border:none; color:#94a3b8; font-size:1.3rem; cursor:pointer; font-weight:900;">✕</button>
        </div>

        <input type="hidden" id="cust-alert-receipt-id">
        <input type="hidden" id="cust-alert-customer-id">

        <!-- Quick Lookup by Customer Password/Code or Name -->
        <div style="background:rgba(16,185,129,0.08); border:1px solid rgba(16,185,129,0.35); border-radius:10px; padding:8px 12px; display:flex; align-items:center; gap:8px; flex-wrap:wrap; position:relative;">
            <span style="font-size:0.78rem; color:#34d399; font-weight:800;">🎯 اختيار العميل (بالاسم أو الباسورد):</span>
            <input type="text" id="cust-alert-code-lookup" autocomplete="off" oninput="InboundBankakManager.lookupCustomerForAlertByCode(this.value)" onfocus="InboundBankakManager.lookupCustomerForAlertByCode(this.value)" placeholder="اكتب باسورد العميل (مثلاً: 127) أو اسمه لجلب رقم الواتساب تلقائياً..." style="flex:1; min-width:180px; background:rgba(0,0,0,0.45); border:1px solid rgba(56,189,248,0.4); border-radius:7px; padding:6px 10px; color:#fff; font-family:'Tajawal',sans-serif; font-size:0.84rem; font-weight:800;">
            <div id="cust-alert-autocomplete" style="display:none; position:absolute; top:100%; right:0; left:0; background:#0f172a; border:1.5px solid #38bdf8; border-radius:10px; max-height:190px; overflow-y:auto; z-index:99999; margin-top:4px; box-shadow:0 12px 30px rgba(0,0,0,0.85);"></div>
        </div>

        <!-- Target Customer Info & Editable WhatsApp Phone -->
        <div style="background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.1); border-radius:10px; padding:10px 14px; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
            <div style="flex:1; min-width:160px;">
                <span style="font-size:0.75rem; color:#94a3b8;">العميل المستهدف:</span>
                <strong id="cust-alert-name" style="font-size:0.95rem; color:#ffd700; margin-right:4px;"></strong>
                <span id="cust-alert-phone-display" style="display:none;"></span>
            </div>
            <div style="display:flex; align-items:center; gap:6px; flex:1.2; min-width:210px;">
                <span style="font-size:0.76rem; color:#34d399; font-weight:800; white-space:nowrap;">📱 رقم واتساب العميل:</span>
                <input type="tel" id="cust-alert-phone" placeholder="09xxxxxxxx أو 01xxxxxxxx" style="flex:1; background:rgba(0,0,0,0.55); border:1.5px solid rgba(37,211,102,0.55); border-radius:8px; padding:5px 10px; color:#7dd3fc; font-family:'Consolas',monospace; font-size:0.92rem; font-weight:900; direction:ltr; text-align:right;">
            </div>
        </div>

        <!-- Notification Reason Selector -->
        <div>
            <label style="font-size:0.82rem; font-weight:900; color:#f8fafc; margin-bottom:6px; display:block;">
                اختر نوع التنبيه المطلوب إرساله:
            </label>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <button type="button" class="alert-type-btn active" data-type="duplicate" onclick="InboundBankakManager.selectAlertTemplate('duplicate', this)" style="padding:8px 10px; border-radius:8px; border:1.5px solid #ef4444; background:rgba(239,68,68,0.2); color:#fca5a5; font-weight:900; font-size:0.80rem; cursor:pointer; text-align:right;">
                    🔴 إشعار مكرر (احتيال)
                </button>
                <button type="button" class="alert-type-btn" data-type="unclear" onclick="InboundBankakManager.selectAlertTemplate('unclear', this)" style="padding:8px 10px; border-radius:8px; border:1.5px solid rgba(255,255,255,0.15); background:rgba(255,255,255,0.04); color:#94a3b8; font-weight:800; font-size:0.80rem; cursor:pointer; text-align:right;">
                    🟡 صورة غير واضحة
                </button>
                <button type="button" class="alert-type-btn" data-type="amount_mismatch" onclick="InboundBankakManager.selectAlertTemplate('amount_mismatch', this)" style="padding:8px 10px; border-radius:8px; border:1.5px solid rgba(255,255,255,0.15); background:rgba(255,255,255,0.04); color:#94a3b8; font-weight:800; font-size:0.80rem; cursor:pointer; text-align:right;">
                    🟠 اختلاف في المبلغ
                </button>
                <button type="button" class="alert-type-btn" data-type="reconciled" onclick="InboundBankakManager.selectAlertTemplate('reconciled', this)" style="padding:8px 10px; border-radius:8px; border:1.5px solid rgba(255,255,255,0.15); background:rgba(255,255,255,0.04); color:#94a3b8; font-weight:800; font-size:0.80rem; cursor:pointer; text-align:right;">
                    🟢 تم استلام واعتماد السند
                </button>
            </div>
        </div>

        <!-- Editable Message Body -->
        <div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                <label style="font-size:0.82rem; font-weight:900; color:#f8fafc;">نص الرسالة المرسلة للزبون (قابلة للتعديل):</label>
                <span style="font-size:0.72rem; color:#94a3b8;">يمكنك الإضافة أو التعديل بحرية</span>
            </div>
            <textarea id="cust-alert-message-text" rows="5" style="width:100%; box-sizing:border-box; background:rgba(0,0,0,0.5); border:1.5px solid rgba(56,189,248,0.4); border-radius:10px; color:#fff; font-family:'Tajawal',sans-serif; font-size:0.88rem; padding:10px; resize:vertical; line-height:1.5; outline:none;"></textarea>
        </div>

        <!-- Modal Actions -->
        <div style="display:flex; align-items:center; gap:10px; justify-content:flex-end; margin-top:4px;">
            <button type="button" onclick="InboundBankakManager.closeCustomerAlertModal()" style="height:38px; padding:0 16px; border-radius:8px; background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.2); color:#fff; font-weight:800; font-size:0.85rem; cursor:pointer;">
                إلغاء
            </button>
            <button type="button" id="btn-cust-alert-send-wa" onclick="InboundBankakManager.dispatchWhatsAppAlert()" style="height:38px; padding:0 22px; border-radius:8px; background:linear-gradient(135deg, #10b981 0%, #059669 100%); border:1.8px solid #34d399; color:#ffffff; font-weight:900; font-size:0.92rem; cursor:pointer; display:inline-flex; align-items:center; gap:8px; box-shadow:0 0 20px rgba(16,185,129,0.5);">
                <span>🚀 حفظ الرقم وإرسال لواتساب الزبون الآن</span>
            </button>
        </div>
    </div>
</div>

<!-- Modal: توجيه الإشعار لحساب عميل بالاسم أو الباسورد السري (Interactive Assign Customer Modal) -->
<div id="inbound-assign-customer-modal" style="display:none; position:fixed; inset:0; background:rgba(2, 6, 23, 0.86); backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px); z-index:2147483647; justify-content:center; align-items:center; padding:16px; font-family:'Cairo','Tajawal',sans-serif; direction:rtl;" onclick="if(event.target===this) InboundBankakManager.closeAssignCustomerModal()">
    <div style="width:100%; max-width:520px; background:linear-gradient(145deg, rgba(15,23,42,0.99), rgba(17,24,39,0.99)); border:2px solid #10b981; border-radius:20px; box-shadow:0 25px 60px rgba(0,0,0,0.92), 0 0 35px rgba(16,185,129,0.3); padding:20px 22px; color:#fff; display:flex; flex-direction:column; gap:12px; position:relative;">
        <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1.5px solid rgba(255,255,255,0.12); padding-bottom:10px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-size:1.5rem;">🏷️</span>
                <div>
                    <h3 style="margin:0; font-size:1.12rem; font-weight:900; color:#34d399;">توجيه الإشعار إلى حساب عميل بدقة متناهية</h3>
                    <span id="assign-cust-receipt-subtitle" style="font-size:0.75rem; color:#94a3b8; font-weight:700;">اختر العميل بالاسم أو الباسورد السري وسيتم قيد الإشعار في كشف حسابه فوراً</span>
                </div>
            </div>
            <button type="button" onclick="InboundBankakManager.closeAssignCustomerModal()" style="background:none; border:none; color:#94a3b8; font-size:1.3rem; cursor:pointer; font-weight:900;">✕</button>
        </div>

        <input type="hidden" id="assign-cust-receipt-id">
        <input type="hidden" id="assign-cust-selected-id">
        <input type="hidden" id="assign-cust-selected-code">
        <input type="hidden" id="assign-modal-selected-code">

        <div style="position:relative;">
            <label style="font-size:0.82rem; font-weight:900; color:#38bdf8; margin-bottom:5px; display:block;">
                🔍 ابحث باسم العميل أو الباسورد السري (مثال: 127) أو الكود الرقمي: *
            </label>
            <input type="text" id="assign-cust-search-input" autocomplete="off" oninput="InboundBankakManager.onAssignCustomerSearch(this.value)" onfocus="InboundBankakManager.onAssignCustomerSearch(this.value)" placeholder="اكتب اسم العميل أو الباسورد السري (مثل 127)..." style="width:100%; box-sizing:border-box; background:rgba(0,0,0,0.5); border:1.5px solid rgba(56,189,248,0.5); border-radius:10px; padding:9px 12px; color:#ffd700; font-size:0.95rem; font-weight:900; font-family:'Tajawal',sans-serif; outline:none;">
            <div id="assign-cust-autocomplete" style="display:none; position:absolute; top:100%; right:0; left:0; background:#0f172a; border:1.5px solid #10b981; border-radius:10px; max-height:210px; overflow-y:auto; z-index:999999; margin-top:4px; box-shadow:0 15px 35px rgba(0,0,0,0.9);"></div>
            <div id="assign-cust-matched-card" style="display:none; margin-top:6px; padding:7px 10px; border-radius:8px; background:rgba(16,185,129,0.14); border:1px solid rgba(16,185,129,0.45); color:#6ee7b7; font-size:0.82rem; font-weight:800;"><div id="assign-cust-matched-name" style="font-weight:900;"></div><div id="assign-cust-matched-meta" style="font-size:0.74rem; color:#a7f3d0; margin-top:2px;"></div></div>
        </div>

        <div>
            <label style="font-size:0.80rem; font-weight:800; color:#34d399; margin-bottom:4px; display:block;">
                📱 رقم واتساب العميل (يُحفظ في بطاقة العميل ويرسل إليه إشعار التأكيد فوراً):
            </label>
            <input type="tel" id="assign-cust-phone-input" placeholder="09xxxxxxxx أو 01xxxxxxxx" style="width:100%; box-sizing:border-box; background:rgba(0,0,0,0.45); border:1.5px solid rgba(37,211,102,0.45); border-radius:9px; padding:8px 12px; color:#7dd3fc; font-family:'Consolas',monospace; font-size:0.92rem; font-weight:900; direction:ltr; text-align:right;">
        </div>

        <label style="display:flex; align-items:center; gap:8px; font-size:0.80rem; color:#cbd5e1; font-weight:700; cursor:pointer; background:rgba(255,255,255,0.04); padding:8px 10px; border-radius:8px; border:1px solid rgba(255,255,255,0.08);">
            <input type="checkbox" id="assign-cust-link-phone" checked style="width:16px; height:16px; accent-color:#10b981;">
            <span>ربط رقم المرسل بحساب هذا العميل تلقائياً للإشعارات القادمة</span>
        </label>

        <div style="display:flex; align-items:center; justify-content:flex-end; gap:8px; margin-top:6px;">
            <button type="button" onclick="InboundBankakManager.closeAssignCustomerModal()" style="height:38px; padding:0 16px; border-radius:8px; background:rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.2); color:#fff; font-weight:800; cursor:pointer;">إلغاء</button>
            <button type="button" id="btn-confirm-assign-cust" onclick="InboundBankakManager.confirmAssignCustomerModal()" style="height:38px; padding:0 20px; border-radius:8px; background:linear-gradient(135deg, #10b981, #059669); border:1.5px solid #34d399; color:#fff; font-weight:900; font-size:0.9rem; cursor:pointer; display:inline-flex; align-items:center; gap:6px; box-shadow:0 0 18px rgba(16,185,129,0.45);">
                <span>🚀 اعتماد التوجيه وتنزيل بكشف الحساب</span>
            </button>
        </div>
    </div>
</div>


<style>
#inbound-bankak-drawer-overlay, #inbound-bankak-drawer-overlay *, #inbound-bankak-drawer-overlay button, #inbound-bankak-drawer-overlay button:hover, #inbound-bankak-drawer-overlay button:active, #inbound-bankak-drawer-overlay a, #inbound-bankak-drawer-overlay a:hover, #inbound-bankak-drawer-overlay tr:hover {
    animation: none !important;
    transform: none !important;
}
#inbound-bankak-drawer-overlay button, #inbound-bankak-drawer-overlay a {
    transition: background-color 0.12s ease, border-color 0.12s ease, color 0.12s ease !important;
}
#inbound-bankak-drawer-overlay button::before, #inbound-bankak-drawer-overlay button::after, #inbound-bankak-drawer-overlay a::before, #inbound-bankak-drawer-overlay a::after {
    display: none !important; content: none !important;
}
@keyframes slideLeftDrawer {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
@keyframes slideInRightToast {
    from { transform: translateX(120%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
.inbound-receipt-card {
    background: linear-gradient(135deg, rgba(30, 41, 59, 0.7) 0%, rgba(15, 23, 42, 0.85) 100%);
    border: 1.5px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    padding: 12px 14px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    transition: transform 0.25s ease, opacity 0.25s ease, background-color 0.25s ease, border-color 0.25s ease, color 0.25s ease;
    box-shadow: 0 4px 15px rgba(0,0,0,0.4);
}
.inbound-receipt-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.6);
}
.inbound-receipt-card.card-verified {
    border-color: rgba(16, 185, 129, 0.45);
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(15, 23, 42, 0.9) 100%);
}
.inbound-receipt-card.card-duplicate {
    border-color: rgba(239, 68, 68, 0.55);
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.12) 0%, rgba(15, 23, 42, 0.95) 100%);
}
.inbound-receipt-card.card-pending {
    border-color: rgba(245, 158, 11, 0.4);
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.08) 0%, rgba(15, 23, 42, 0.9) 100%);
}
#inbound-bankak-drawer-overlay button.inb-btn-post { background: linear-gradient(135deg, #10b981, #047857) !important; border: 1.4px solid #6ee7b7 !important; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; }
#inbound-bankak-drawer-overlay button.inb-btn-edit { background: linear-gradient(135deg, #ea580c, #c2410c) !important; border: 1.4px solid #fdba74 !important; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; }
#inbound-bankak-drawer-overlay button.inb-btn-save-edit { background: linear-gradient(135deg, #0284c7, #0369a1) !important; border: 1.4px solid #7dd3fc !important; color: #ffffff !important; -webkit-text-fill-color: #ffffff !important; }
</style>

<script>window.INBOUND_ACTIVE_TENANT = '<?php echo addslashes($currentActiveTenant); ?>';</script>
<script defer src="js/inbound-bankak-drawer-core.js?v=<?php echo file_exists(__DIR__ . '/../js/inbound-bankak-drawer-core.js') ? filemtime(__DIR__ . '/../js/inbound-bankak-drawer-core.js') : '20261117'; ?>"></script>
<script defer src="js/global-notification-badges.js?v=<?php echo file_exists(__DIR__ . '/../js/global-notification-badges.js') ? filemtime(__DIR__ . '/../js/global-notification-badges.js') : '20261213'; ?>"></script>
<?php if (file_exists(__DIR__ . '/financial-ocr-modal.php')) { include_once __DIR__ . '/financial-ocr-modal.php'; } ?>
<script>
if (!window.FinancialOCR && !document.querySelector('script[src*="js/financial-ocr.js"]')) {
    var _focrS = document.createElement('script');
    _focrS.src = 'js/financial-ocr.js?v=<?php echo file_exists(__DIR__ . "/../js/financial-ocr.js") ? filemtime(__DIR__ . "/../js/financial-ocr.js") : "20261212"; ?>';
    _focrS.defer = true;
    document.head.appendChild(_focrS);
}
</script>
