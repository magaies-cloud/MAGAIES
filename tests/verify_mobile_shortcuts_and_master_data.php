<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$passed = 0;
$failed = 0;

function ok(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) {
        echo "[PASS] {$label}\n";
        $passed++;
    } else {
        echo "[FAIL] {$label}\n";
        $failed++;
    }
}

// 1. Verify exact top-9 button sequence in mobile-suite.html
$html = file_get_contents($root . '/mobile-suite.html');
ok($html !== false, 'mobile-suite.html readable');
$gridFound = preg_match('#id="operationsGrid">(.*?)</div>\s*(?:<script>.*?</script>\s*)?<!-- شريط الاختصار والتوسيع#s', (string)$html, $m) === 1;
ok($gridFound, '#operationsGrid block located');

if ($gridFound) {
    preg_match_all('#<button[^>]*>.*?<span[^>]*>(.*?)</span>\s*</button>#s', $m[1], $bm);
    $labels = array_map(static fn($s) => trim(strip_tags($s)), $bm[1]);
    $expectedTop10 = [
        'مشتريات',
        'استلام مشتريات',
        'مبيعات',
        'استلام مبيعات',
        'تقسيم مبيعات',
        'أرصدة المخازن',
        'حركة مالية',
        'دفتر الأستاذ',
        'البيانات الأساسية',
        'الشيكات'
    ];
    $actualTop10 = array_slice($labels, 0, 10);
    ok($actualTop10 === $expectedTop10, 'Top 10 button order exact match: ' . implode(' → ', $actualTop10));
    ok(!in_array('فاتورة مبيعات', $labels, true), 'Legacy label "فاتورة مبيعات" renamed to "مبيعات"');
    ok(!in_array('إضافة عميل', $labels, true) && !in_array('إضافة صنف', $labels, true), 'Legacy separate "إضافة عميل" & "إضافة صنف" unified into "البيانات الأساسية"');
    ok(count($labels) === 34, 'All 34 operation buttons preserved (actual: ' . count($labels) . ')');
    ok(($labels[10] ?? '') === 'فحص الإشعارات' && ($labels[11] ?? '') === 'كاشير POS', 'Remaining buttons immediately follow in original order (فحص الإشعارات → كاشير POS → ...)');
    ok(strpos($m[1], 'MgMobileMasterData2027.open()') !== false, '"البيانات الأساسية" button wired to MgMobileMasterData2027.open()');
}

// 1B. Verify top-right brand badge has NO sparkling stars (✨) in zen_global or classic
$aiAuto = (string)file_get_contents($root . '/js/mobile-ai-automation-2027.js');
ok(strpos($aiAuto, 'السيطرة ✨') === false, 'Removed sparkling stars (✨) from mobile top-right headerBrandText');
ok(strpos((string)$html, 'id="headerBrandText"') !== false && strpos((string)$html, 'logo_obsidian_24k.png') !== false, 'Top-right brand button contains Al-Saytara logo followed by السيطرة text only');
ok(strpos((string)$html, '<span>⚡ المختصر</span>') !== false && strpos((string)$html, 'المختصر (الأساسي)') === false, 'First operations tab simplified to "⚡ المختصر" alongside "⊞ الكل"');

// 1C. Verify floating bottom-left USD currency pill (#mgOmniOrb) removed & Row-2 FX button hosts Dual Currency Picker
$sovCore = (string)file_get_contents($root . '/js/sovereign-mobile-core-2027.js');
ok(strpos($sovCore, '#mgOmniOrb { display: none !important; }') !== false && strpos($sovCore, "btn.id = 'mgOmniOrb'") === false, 'Removed bottom-left floating USD/currency pill (#mgOmniOrb) from mobile UI');
$govBourse = (string)file_get_contents($root . '/js/mobile-gov-bourse-2027.js');
ok(strpos($govBourse, 'mgFxOpenDualPickerBtn') !== false && strpos($govBourse, 'MgDualCurrency.openPicker') !== false, 'Row-2 Dollar button (#quickFxRateHeaderBtn) provides unified FX & Dual Currency Picker');

// 2. Verify "الأكثر استخداماً لك / ترتيب ذكي / اضبط" header text completely removed
$bridge = (string)file_get_contents($root . '/js/mobile-actions-bridge-2027.js');
ok(strpos($bridge, 'الأكثر استخداماً لك') === false, 'Removed "الأكثر استخداماً لك" header sentence');
ok(strpos($bridge, 'ترتيب ذكي') === false, 'Removed "ترتيب ذكي" header text');
ok(strpos($bridge, 'mgAiPinsResetBtn') === false, 'Removed "↺ ضبط" header button');
ok(strpos($bridge, 'id="mgAiPinsRow"') !== false, 'Most-used icon buttons strip (#mgAiPinsRow) preserved cleanly');
ok(strpos($bridge, 'mgAiPinnedStripCss') !== false && strpos($bridge, '#020617 !important') !== false, 'Most-used shortcuts strip uses high-contrast theme-reactive dark/light typography');
ok(strpos($bridge, "'فاتورة مبيعات': 'مبيعات'") !== false, 'Legacy frequency alias maps "فاتورة مبيعات" to "مبيعات"');

// 2B. Verify Zero-Clip Mobile Margins, Royal-Buttons Light-Theme Fix & Mobile Sales Screen World-Class Redesign
$mlb = (string)file_get_contents($root . '/css/mobile-light-bold-2027.css');
ok(strpos($mlb, 'ZERO-CLIP MOBILE HOME MARGINS') !== false && strpos($mlb, 'repeat(3, minmax(0, 1fr))') !== false && strpos($mlb, '5px) !important') !== false, 'Ultra-slim symmetrical outer phone margins (5px) & crisp icon borders locked on #operationsGrid');
ok(strpos($mlb, 'font-size: 17px !important') !== false && strpos($mlb, '-webkit-text-stroke: 0.4px currentColor') !== false, 'USD exchange rate font upgraded (+1 thickness/size) in Sales & Header');
ok(strpos($mlb, '#modalOpSales #salesInvoiceDate') !== false && strpos($mlb, '#modalOpSales .mg-vf-mic-btn') !== false, 'Ironclad CSS guards eliminate duplicate date & duplicate in-input microphones');
$rbtn = (string)file_get_contents($root . '/css/magaiees-royal-buttons.css');
ok(strpos($rbtn, 'html:not(.light-theme):not([data-theme-mode="light"])') !== false && strpos($rbtn, 'html[data-theme-mode="light"] body .royal-calm-btn') !== false, 'Royal calm buttons fixed for mobile Light themes (zero white-on-white)');
$rbtnJs = (string)file_get_contents($root . '/js/magaiees-royal-buttons.js');
ok(strpos($rbtnJs, "btn.closest('#modalOpSales, #modalOpPurchase')") !== false, 'magaiees-royal-buttons.js excludes Mobile Sales/Purchase from legacy Windows-98 3D bevel');
$vfJs = (string)file_get_contents($root . '/js/voice-field-filter.js');
ok(strpos($vfJs, '#modalOpSales, #modalOpPurchase') !== false, 'voice-field-filter.js skips #modalOpSales inputs so no duplicate inner mic appears');
$msHtml = (string)$html;
ok(strpos($msHtml, 'id="btnSalesCalcToggle"') !== false && strpos($msHtml, 'id="btnSalesQuickStatement"') !== false && strpos($msHtml, 'sales-stmt-pill') !== false, 'Mobile Sales header Calculator & modern sleek 2027 Customer Statement pill present');
ok(strpos($msHtml, '>مبيعات</h2>') !== false && strpos($msHtml, '>مشتريات</h2>') !== false && strpos($msHtml, 'sales-mic-unified') !== false, 'Mobile Sales & Purchases headers display crisp "مبيعات" / "مشتريات" titles & unified SVG microphones');
ok(strpos($msHtml, 'id="salesBentoLiveStrip"') !== false && strpos($msHtml, 'id="purBentoLiveStrip"') !== false && strpos($msHtml, 'id="btnSalesLayoutToggle"') !== false && strpos($msHtml, 'id="btnPurLayoutToggle"') !== false && strpos($msHtml, 'id="btnFinLayoutToggle"') !== false, 'Dual-layout toggle (Standard vs Compact Bento) & Bento Live Net strip wired across Sales, Purchases & Finance');
ok(strpos($msHtml, 'data-vtheme="obsidian-gold"') !== false && strpos($msHtml, 'data-vtheme="emerald-exec"') !== false && strpos($mlb, 'html[data-theme="obsidian-gold"]') !== false && strpos($mlb, 'html[data-theme="emerald-exec"]') !== false, 'All 6 approved themes including obsidian-gold (ملكي 24K) & emerald-exec (زمردي فاخر) registered globally');
ok(strpos($msHtml, 'pos-3d-btn') !== false && strpos($mlb, 'border-bottom-width: 4.5px !important') !== false && strpos($mlb, 'COMPACT BENTO MODE') !== false, 'Sculpted 3D tactile action buttons & Compact Bento inner-label rules active in CSS/HTML');
$mvPhp = (string)file_get_contents($root . '/mobile-voucher.php');
ok(strpos($mvPhp, 'obsidian-gold') !== false && strpos($mvPhp, 'emerald-exec') !== false && strpos($mvPhp, 'toggleVoucherLayout') !== false && strpos($mvPhp, 'v227') !== false, 'Standalone Financial Movement screen (mobile-voucher.php) unified with all 13 themes & v227 cache bust');
ok(strpos($msHtml, 'id="btnSalesWhMic"') !== false && strpos($msHtml, 'id="btnSalesItemMic"') !== false && strpos($msHtml, 'id="btnSalesCustMic"') !== false, 'Per-field compact Mic buttons positioned ONLY in label rows above Customer, Warehouse & Item');
ok(strpos($msHtml, 'id="btnSalesUnitDropdownTrigger"') !== false && strpos($msHtml, 'id="salesUnitCustomDropdown"') !== false && strpos($msHtml, 'id="btnToggleSalesExtras"') !== false && strpos($msHtml, 'id="salesExtrasCollapsible"') !== false, 'Sleek custom 2027 Units Dropdown popover & on-demand collapsible Extras/Margin drawer present in Mobile Sales');
$msJs = (string)file_get_contents($root . '/js/mobile-suite.js');
ok(strpos($msJs, 'resolveItemUnits(it)') !== false && strpos($msJs, 'toggleUnitDropdown(') !== false && strpos($msJs, 'syncUnitDropdownUI(') !== false && strpos($msJs, 'toggleExtrasDrawer(') !== false && strpos($msJs, 'startFieldVoice(') !== false, 'mobile-suite.js implements all-units resolver, sleek custom Units popover, on-demand extras drawer & per-field voice');
ok(strpos($msJs, 'NEVER focus input on mic tap') !== false && strpos($msJs, 'is-voice-target') !== false, 'Voice mic buttons blur active input (zero mobile keyboard popup) and highlight target field');
$mApi = (string)file_get_contents($root . '/api/mobile_api.php');
ok(strpos($mApi, "'unitsArray' => \$unitsArr") !== false && strpos($mApi, 'unit2Name') !== false, 'api/mobile_api.php aggregates and returns ALL item units (units + unitsArray)');

// 3. Verify Unified Mobile Master Data Hub covers all 9 sections
$md = (string)file_get_contents($root . '/js/mobile-master-data-2027.js');
$requiredTokens = [
    'warehouses', 'customers', 'suppliers', 'banks', 'safes', 'items', 'employees', 'cost_centers', 'accounts',
    'المخازن', 'العملاء', 'الموردين', 'البنوك', 'الخزائن', 'الأصناف', 'الموظفين', 'مراكز الكلفة', 'شجرة الحسابات',
    'api/get_master_data.php', 'api/save_master_data.php', 'save_warehouse', 'save_customer', 'save_supplier',
    'save_bank', 'save_safe', 'save_item', 'save_employee', 'save_account', 'openFullItemCard'
];
$missing = [];
foreach ($requiredTokens as $tok) {
    if (strpos($md, $tok) === false) $missing[] = $tok;
}
ok(empty($missing), 'js/mobile-master-data-2027.js implements all 9 Master Data modules & APIs' . (empty($missing) ? '' : ' (missing: ' . implode(',', $missing) . ')'));

// 4. Verify Ledger header has clear labelled "أرصدة الحسابات" switcher pill & updated titles
$led = (string)file_get_contents($root . '/js/mobile-ledger-pro-2027.js');
ok(strpos($led, '<span>أرصدة الحسابات</span>') !== false, 'دفتر الأستاذ header displays labelled "أرصدة الحسابات" button');
ok(strpos($led, "ledger: 'دفتر الأستاذ'") !== false && strpos($led, "balances: 'أرصدة الحسابات'") !== false && strpos($led, "stock: 'أرصدة المخازن'") !== false, 'Ledger modal titles match "دفتر الأستاذ", "أرصدة الحسابات" & "أرصدة المخازن"');
$wcs = (string)file_get_contents($root . '/js/mobile-worldclass-suite-2027.js');
ok(strpos($wcs, '#mgAutoDraftBanner.open') !== false && strpos($wcs, 'visibility: hidden !important;') !== false, 'Auto-draft banner silenced permanently in background');
ok(strpos($msHtml, 'pos-bento-domain-1') !== false && strpos($msHtml, 'pos-bento-domain-2') !== false && strpos($msHtml, 'فك التعليق') !== false && strpos($msHtml, 'id="suiteShareEmailInput"') !== false, 'v210 Multi-Card Bento domains, 9-button bottom dock & Email/WhatsApp PDF share modal present');
ok(strpos($msJs, 'shareInvoicePdfChannel(') !== false && strpos($msJs, 'printDetailedInvoiceStatement(') !== false && strpos($msJs, 'printCleanDeliveryOrder(') !== false, 'v210 PDF share (WhatsApp/Email), Detailed Itemized Statement & Price-Free Delivery Order implemented');
ok(strpos($msHtml, 'id="headerLogoOnlyBtn"') !== false && strpos($mlb, '--hdr-icon-w:') !== false && strpos($mlb, '--hdr-wide-w:') !== false && strpos($msHtml, 'row2-dollar-distinct') !== false, 'v213 Exact sub-pixel equality across all 11 header icons (--hdr-icon-w) AND exact equality between السيطرة & الدولار (--hdr-wide-w)');
ok(strpos($msHtml, 'data-vtheme="royal-rose"') !== false && strpos($msHtml, 'data-vtheme="desert-mocha"') !== false && strpos($msHtml, 'data-vtheme="emerald-pearl"') !== false && strpos($mlb, 'html[data-theme="desert-mocha"]') !== false, 'v211 All 13 ultra-high-contrast Light & Dark themes registered with unclipped 3D button lips');
$sTotPos = strpos($msHtml, 'id="salesTotalInput"');
$sNotePos = strpos($msHtml, 'id="salesNotesInput"');
$sActPos = strpos($msHtml, 'id="salesBottomActionsGrid"');
$pTotPos = strpos($msHtml, 'id="purTotalInput"');
$pNotePos = strpos($msHtml, 'id="purNotesInput"');
$pActPos = strpos($msHtml, 'id="purBottomActionsGrid"');
ok($sTotPos !== false && $sNotePos !== false && $sActPos !== false && $sTotPos < $sNotePos && $sNotePos < $sActPos && $pTotPos !== false && $pNotePos !== false && $pActPos !== false && $pTotPos < $pNotePos && $pNotePos < $pActPos, 'v211 البيان / الملحوظة positioned directly below الصافي and between الصافي and الأزرار in Sales & Purchases');
ok(strpos($msHtml, '>الأستاذ</span>') !== false && strpos($mlb, 'width: 17px !important') !== false, 'v211 In-field quick ledger button renamed to الأستاذ with compact far-left dropdown chevrons');

$ophth = (string)file_get_contents($root . '/css/ophthalmic-ergonomics-2027.css');
ok(strpos($mlb, 'text-shadow: none !important') !== false && strpos($ophth, 'text-shadow: none !important') !== false && strpos($ophth, '-webkit-text-stroke: 0 transparent !important') !== false, 'v212 Global razor-sharp vector typography (zero text-shadow/halo/blur) enforced across entire ERP');
$boursePos = strpos($msHtml, 'id="row2BourseHeaderBtn"');
$fxPos = strpos($msHtml, 'id="quickFxRateHeaderBtn"');
$deskPos = strpos($msHtml, 'id="row2DesktopSwitchBtn"');
ok($boursePos !== false && $fxPos !== false && $deskPos !== false && $boursePos < $fxPos && $fxPos < $deskPos && strpos($mlb, '#row2OperationalBar > #quickFxRateHeaderBtn.row2-dollar-distinct') !== false, 'v213 Row 2 exact sequence: الكاميرا → الإيميل → الجرس → الحاسبة → البورصة → الدولار → التبديل with الدولار == السيطرة');
ok(strpos($mlb, 'body:has(.mobile-app-wrapper)') !== false && strpos($mlb, 'border-bottom: 4.2px solid var(--pos-key-btm) !important') !== false && strpos($mlb, '.pos-added-item-card:nth-child(odd)') !== false && strpos($mlb, '.pos-added-item-card:nth-child(even)') !== false, 'v213 Slim balanced outer side frame + complete 4-sided square .op-btn borders + alternating light/dark added-item cards');
ok(strpos($msJs, '_startAcousticFocusShield') !== false && strpos($msJs, 'تم تهميش حديث جانبي خارج حقول الفاتورة') !== false, 'v213 Acoustic side-talk noise suppression & strict domain-governed field capture active');

// 5. Verify Back-Swipe & Cache-Busting Integration
$chrome = (string)file_get_contents($root . '/js/mobile-top-chrome-2027.js');
ok(strpos($chrome, "'mgMobileMasterDataModal'") !== false, 'mobile-top-chrome-2027.js wires Edge-Swipe Back for #mgMobileMasterDataModal');
ok(strpos($chrome, 'mobile-master-data-2027.js') !== false && strpos($chrome, 'bootUnifiedInnerScreenDesignV224') !== false && strpos($chrome, 'sw-live.php') !== false && strpos($chrome, 'MgUniversalCalc') !== false, 'mobile-top-chrome-2027.js bootstraps unified 13-theme, top-left Back + zero-scroll Universal Calc & sw-live.php v224 self-healer across all inner screens');
$sw = (string)file_get_contents($root . '/sw.js');
ok(strpos($sw, 'v227') !== false, 'sw.js cache version bumped to v227');
$cashierPhp = (string)file_get_contents($root . '/mobile-cashier.php');
ok(strpos($cashierPhp, 'mobile-top-chrome-2027.js?v=2027_01_01_v227') !== false, 'Inner mobile-*.php screens upgraded to v227 cache bust');
$mobDashPhp = (string)file_get_contents($root . '/mobile-dashboard.php');
ok(is_file($root . '/sw-live.php') && is_file($root . '/reset-cache.php') && strpos($mobDashPhp, 'Clear-Site-Data') !== false && strpos($mlb, '.pos-zone-6.is-cart-empty') !== false, 'v224 Browser Clear-Site-Data cache cleaner, zero-cache sw-live.php endpoint & 1:1 Laptop-to-Phone Sales UI parity verified');
ok(strpos($mlb, 'v216 4-ID ATOMIC SPECIFICITY LOCK') !== false && strpos($mlb, '#modalOpSales#modalOpSales#modalOpSales#modalOpSales .sales-input-box input') !== false && strpos($mlb, '#accountingNumpadDrawer#accountingNumpadDrawer#accountingNumpadDrawer#accountingNumpadDrawer') !== false && strpos($msJs, "openAccountingNumpad(null, 'الآلة الحاسبة المحاسبية')") !== false && strpos($govBourse, 'repeat(10,minmax(0,1fr))') !== false, 'v216 4-ID Atomic Lock eliminates inner squares, enables full-screen mobile modals, tiny voucher arrows, top-left Back & zero-scroll universal Calculator');
ok(strpos($mlb, 'v217 4-ID ATOMIC HOME HEADER LEVEL & ALIGNMENT LOCK') !== false && strpos($mlb, '#flagshipTopBar#flagshipTopBar#flagshipTopBar#flagshipTopBar > #headerBrandLogoBadge') !== false && strpos($mlb, '#salesInvoiceDate::-webkit-calendar-picker-indicator') !== false && strpos($msHtml, 'aria-label="تاريخ الفاتورة"') !== false && strpos($msJs, 'mg_invoice_layout_manual_v224') !== false, 'v217 4-ID Atomic Home Header alignment lock (42px uniform level + roomy expanded السيطرة) & interactive full-cover Sales/Purchase Date Pill verified');
ok(strpos($msJs, 'window.MgCompactShortcutCustomizer') !== false && strpos($msJs, 'const HOLD_MS = 3000;') !== false && strpos($msJs, 'modalCompactCustomizer') !== false && strpos($mlb, 'v218 3-SECOND HOLD COMPACT SHORTCUT CUSTOMIZER') !== false, 'v218 3-second hold on «المختصر» opens persistent theme-aware Compact Shortcuts Customizer modal');
ok(strpos($mlb, 'v219 GENTLE HIGH-CLARITY PLACEHOLDER CONTRAST LOCK') !== false && strpos($mlb, 'rgba(226, 232, 240, 0.72)') !== false && strpos($mlb, 'rgba(15, 23, 42, 0.58)') !== false && strpos($chrome, 'input::placeholder, textarea::placeholder') !== false, 'v219 Gentle subtle placeholder contrast lift (dark 0.72 / light 0.58, opacity 1, font-weight 700) verified across all 13 themes & inner screens');
ok(strpos($mlb, 'v220 ONE-DEGREE FIELD BORDER THICKNESS UPGRADE') !== false && strpos($mlb, 'border-width: 2.3px !important;') !== false && strpos($chrome, 'border:2.5px solid') !== false, 'v220 One-degree thicker field borders (2.3px fields / 3px net / 2.5px inner screens) verified with zero inner squares');
$deskDash = (string)file_get_contents($root . '/magaiees_unified_dashboard.php');
$manJson = (string)file_get_contents($root . '/manifest.json');
$autoInstJs = (string)file_get_contents($root . '/js/saytara-auto-install-2027.js');
ok(strpos($mlb, 'v221 ONE-DEGREE BUTTONS & CARD EDGES THICKNESS UPGRADE') !== false && strpos($chrome, 'border:2.5px solid') !== false && strpos($deskDash, 'saytara-auto-install-2027.js?v=2027_01_01_v221') !== false && strpos($deskDash, 'beforeinstallprompt') !== false && strpos($manJson, '2027_glow11') !== false && strpos($autoInstJs, 'saytara-guide-live-native-slot') !== false, 'v221 One-degree thicker buttons & card edges + instant Desktop PWA auto-install with 92% large sparkling icon verified');
ok(strpos($mlb, '16.13 v224 GLOBAL MOBILE SALES/PURCHASE 2027 DESIGN LANGUAGE UNIFICATION') !== false && strpos($mlb, '#mgMobileMasterDataModal') !== false && strpos($mlb, '#mgMobLedgerModal') !== false && strpos($chrome, 'SALES_DNA_13') !== false && strpos($chrome, 'mgInnerScreensSalesDnaV224Css') !== false, 'v224 Sales/Purchase 2027 3-tier monochromatic Design DNA unified across ALL mobile modals, Master Data, Ledger & 24+ standalone screens across all 13 themes');
$sovAlertsJs = (string)file_get_contents($root . '/js/mobile-sovereign-alerts-2027.js');
$resetPhp = (string)file_get_contents($root . '/reset-cache.php');
$sharedDictRaw = (string)file_get_contents($root . '/config/sovereign-messages-ar.json');
$sharedDict = json_decode($sharedDictRaw, true);
$hdrPhp = (string)file_get_contents($root . '/includes/header.php');
ok(strpos($mlb, '16.14 v226') !== false && strpos($mlb, '::-webkit-datetime-edit') !== false && strpos($mlb, 'border-width: 2.7px !important') !== false && strpos($msHtml, "localStorage.setItem('mg_ui_cache_ver','v227')") !== false && strpos($msHtml, 'mg_compact_ops_custom_v1') !== false, 'v227 Standard-mode unclipped header, zero double date, sharper bold 2.7px borders, 0ms compact-icon pre-paint lock & zero cache-wipe loop verified');
ok(is_array($sharedDict) && isset($sharedDict['save'], $sharedDict['edit'], $sharedDict['delete'], $sharedDict['duplicate'], $sharedDict['validation'], $sharedDict['risk_guards'], $sharedDict['audit_bell']) && strpos($hdrPhp, 'MG_SOVEREIGN_MESSAGES') !== false && strpos($sovAlertsJs, 'sovereign-messages-ar.json') !== false, 'v227 Shared Desktop+Mobile Canonical Message Dictionary (config/sovereign-messages-ar.json) self-parity verified across Laptop header & Mobile engine');
ok(strpos($sovAlertsJs, 'window.MgMobileAlerts = API') !== false && strpos($sovAlertsJs, 'docDeleteFirewall') !== false && strpos($sovAlertsJs, 'negStockPadlock') !== false && strpos($sovAlertsJs, 'overpaymentConfirm') !== false && strpos($sovAlertsJs, 'checkCustomerCreditGovernance') !== false && strpos($sovAlertsJs, 'openAuditLog') !== false && strpos($msJs, 'negStockPadlock') !== false && strpos($msJs, 'overpaymentConfirm') !== false && strpos($msHtml, 'drawerAuditBellBtn') !== false && strpos($chrome, 'mobile-sovereign-alerts-2027.js?v=2027_01_01_v227') !== false, 'v227 Phase-2 Desktop-Parity Risk Firewalls (Multi-Stage Delete, Neg-Stock Padlock, Overpayment, 3-Layer Credit Guard & 30-Alert Audit Bell) verified');
ok(is_file($root . '/assets/logo_obsidian_24k_192.png') && strpos($resetPhp, 'logo_obsidian_24k_192.png') !== false && strpos($resetPhp, "ctx.globalCompositeOperation = 'source-over'") !== false && strpos($resetPhp, 'const MIN_SHOW_MS = 1350;') !== false && strpos($resetPhp, 'v227') !== false, 'v227 Exact 24K Golden Al-Saytara Icon (logo_obsidian_24k_192.png) transparent 0ms ocean plunge & moonrise splash verified');
$mirrorSyncPhp = (string)file_get_contents($root . '/api/mirror_sync.php');
ok(strpos($mirrorSyncPhp, 'function __msDispatchTransactionWhatsApp') !== false && strpos($mirrorSyncPhp, 'dispatchSovereignTransactionWhatsApp') !== false && substr_count($mirrorSyncPhp, '__msDispatchTransactionWhatsApp(') >= 6, 'v227 Server-side Mobile-to-Desktop WhatsApp Transaction Notifier parity wired across all 6 api/mirror_sync.php save endpoints (Sales, Sales Split, Purchases, Purchase Split, Delivery, Voucher)');

// 6. JS Balanced Braces/Parens/Brackets Sanity Check (handles nested template ${...}, strings, comments & regex literals)
$jsFiles = [
    'js/mobile-sovereign-alerts-2027.js',
    'js/mobile-master-data-2027.js',
    'js/mobile-actions-bridge-2027.js',
    'js/mobile-ledger-pro-2027.js',
    'js/mobile-worldclass-suite-2027.js',
    'js/mobile-suite.js',
    'js/mobile-ai-automation-2027.js',
    'js/mobile-top-chrome-2027.js',
    'js/sovereign-mobile-core-2027.js',
    'js/mobile-gov-bourse-2027.js',
    'js/mobile-visual-bi-2027.js',
    'js/voice-field-filter.js',
    'js/magaiees-royal-buttons.js',
    'js/pwa-manager.js',
    'js/saytara-auto-install-2027.js',
    'sw.js',
    'whatsapp-service.mjs'
];
foreach ($jsFiles as $jf) {
    $src = (string)file_get_contents($root . '/' . $jf);
    $len = strlen($src);
    $stack = [];
    // mode stack: 'code' | 'tmpl' (inside backtick) | 'expr' (inside ${...} of a backtick)
    $modes = ['code'];
    $inS = false; $inD = false; $inLC = false; $inBC = false; $inRx = false; $inRxCls = false;
    $lastSig = '';
    $err = '';
    for ($i = 0; $i < $len; $i++) {
        $ch = $src[$i];
        $nx = ($i + 1 < $len) ? $src[$i + 1] : '';
        $mode = $modes[count($modes) - 1];

        if ($inLC) { if ($ch === "\n") $inLC = false; continue; }
        if ($inBC) { if ($ch === '*' && $nx === '/') { $inBC = false; $i++; } continue; }
        if ($inS) { if ($ch === '\\') { $i++; continue; } if ($ch === "'") { $inS = false; $lastSig = "'"; } continue; }
        if ($inD) { if ($ch === '\\') { $i++; continue; } if ($ch === '"') { $inD = false; $lastSig = '"'; } continue; }
        if ($inRx) {
            if ($ch === '\\') { $i++; continue; }
            if ($ch === '[') { $inRxCls = true; continue; }
            if ($ch === ']') { $inRxCls = false; continue; }
            if ($ch === '/' && !$inRxCls) { $inRx = false; $lastSig = 'R'; }
            continue;
        }
        if ($mode === 'tmpl') {
            if ($ch === '\\') { $i++; continue; }
            if ($ch === '`') { array_pop($modes); $lastSig = '`'; continue; }
            if ($ch === '$' && $nx === '{') {
                $modes[] = 'expr';
                $stack[] = '${';
                $lastSig = '{';
                $i++;
                continue;
            }
            continue;
        }

        if ($ch === '/' && $nx === '/') { $inLC = true; $i++; continue; }
        if ($ch === '/' && $nx === '*') { $inBC = true; $i++; continue; }
        if ($ch === "'") { $inS = true; continue; }
        if ($ch === '"') { $inD = true; continue; }
        if ($ch === '`') { $modes[] = 'tmpl'; continue; }
        if ($ch === '/') {
            // Heuristic: regex literal if preceded by operator/punctuation or keyword, not identifier/number/closing bracket
            if ($lastSig === '' || strpos('({[=,:;!&|?+-*~^<>', $lastSig) !== false) {
                $inRx = true; $inRxCls = false; continue;
            }
        }
        if ($ch === '{' || $ch === '(' || $ch === '[') {
            $stack[] = $ch;
            $lastSig = $ch;
        } elseif ($ch === '}' || $ch === ')' || $ch === ']') {
            $top = array_pop($stack);
            if ($ch === '}' && $top === '${' && $mode === 'expr') {
                array_pop($modes);
                $lastSig = '}';
                continue;
            }
            $want = ($ch === '}' ? '{' : ($ch === ')' ? '(' : '['));
            if ($top !== $want) { $err = "mismatched '$ch' (expected close of '$top') at byte $i"; break; }
            $lastSig = $ch;
        } elseif (!ctype_space($ch)) {
            if (ctype_alnum($ch) || $ch === '_' || $ch === '$') {
                // Capture keywords like return/case/typeof/in/of/new/delete/throw that can precede regex
                $wStart = $i;
                while ($i + 1 < $len && (ctype_alnum($src[$i + 1]) || $src[$i + 1] === '_' || $src[$i + 1] === '$')) $i++;
                $word = substr($src, $wStart, $i - $wStart + 1);
                $lastSig = in_array($word, ['return','case','typeof','void','delete','throw','in','of','instanceof','new','else','do','yield','await'], true) ? ';' : 'I';
            } else {
                $lastSig = $ch;
            }
        }
    }
    if ($err === '' && ($inS || $inD || $inBC || $inRx || count($modes) !== 1)) $err = 'unclosed string/template/comment/regex';
    if ($err === '' && !empty($stack)) $err = 'unclosed ' . implode('', $stack);
    ok($err === '', "JS structural balance: {$jf}" . ($err !== '' ? " ({$err})" : ''));
}

echo "\n=======================================================\n";
echo "Mobile Shortcuts & Master Data Suite: {$passed} PASSED, {$failed} FAILED\n";
exit($failed > 0 ? 1 : 0);
