<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

// ====================================================================
// نظام السيطرة الذكي ERP 2026 - كاشف التدفقات النقدية الفعلي V2
// ====================================================================
$selected_currency = isset($_COOKIE['currency']) ? $_COOKIE['currency'] : (isset($_GET['currency']) ? $_GET['currency'] : 'SDG');
$page_title = 'كاشف التدفقات النقدية الفعلي (IAS 7)';
$header_theme_class = 'header-theme-reports';
$rate = ($selected_currency === 'SDG') ? 600000 : 1000;

// فلاتر البحث والتاريخ
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

$current_cash = 0;
$upcoming_collection = 0;
$upcoming_payable = 0;

$monthly_inflows = [];
$monthly_outflows = [];
$labels = [];

$db_connected = false;
$is_mock_data = false;
$tenant_usd_rate = 600.0;

// دالة تحويل العملة للتدفقات النقدية الفعلية (قسمة حقيقية على سعر الصرف عند التحويل لـ USD)
function convertCashflowAmount($amount, $txCurrency, $txRate, $selectedCurrency, $defaultRate = 600.0) {
    $txCur = strtoupper(trim((string)($txCurrency ?: 'SDG')));
    $selCur = strtoupper(trim((string)($selectedCurrency ?: 'SDG')));
    if ($txCur === 'ج.س') $txCur = 'SDG';
    if ($selCur === 'ج.س') $selCur = 'SDG';
    if ($txCur === $selCur) return (float)$amount;
    $rate = (float)$txRate;
    if ($rate <= 1.0) $rate = max(1.0, (float)$defaultRate);
    if ($txCur === 'USD' && $selCur === 'SDG') return (float)$amount * $rate;
    if ($txCur === 'SDG' && $selCur === 'USD') return (float)$amount / $rate;
    return (float)$amount;
}

try {
    require_once __DIR__ . '/db_bridge.php';
    $pdo = getDBConnection();
    if (isset($pdo)) {
        $db_connected = true;
        $tid = (int)($GLOBAL_TENANT_ID ?? 0);
        // Load real tenant USD exchange rate
        try {
            $fxSt = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?, 'currency_rate_usd', 'erp_rate_usd', 'erp_currency_rates_v1') ORDER BY updated_at DESC");
            $fxSt->execute(['tenant_rate_' . $tid, 'tenant_' . $tid . '_erp_currency_rates_v1']);
            foreach ($fxSt->fetchAll(PDO::FETCH_ASSOC) as $fr) {
                $val = $fr['setting_value'] ?? '';
                if (is_numeric($val) && (float)$val > 1) { $tenant_usd_rate = (float)$val; break; }
                $dec = json_decode((string)$val, true);
                if (is_array($dec) && (float)($dec['USD'] ?? $dec['usd'] ?? $dec['rate'] ?? 0) > 1) {
                    $tenant_usd_rate = (float)($dec['USD'] ?? $dec['usd'] ?? $dec['rate']);
                    break;
                }
            }
        } catch (Throwable $eFx) {}

        // 1. حساب الرصيد النقدي الحالي (safes + banks)
        foreach (['safes', 'banks'] as $tb) {
            $st = $pdo->prepare("SELECT data FROM `$tb` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $st->execute([$tid]);
            while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                $data = json_decode($row['data'] ?? '', true);
                if (!is_array($data) || !empty($data['deleted'])) continue;
                $amt = (float)($data['currentBalance'] ?? ($data['balance'] ?? ($data['openingBalance'] ?? 0)));
                $curr = $data['currency'] ?? 'SDG';
                $ex_rate = (float)($data['exchangeRate'] ?? ($data['exRate'] ?? ($data['rate'] ?? 0)));
                $current_cash += convertCashflowAmount($amt, $curr, $ex_rate, $selected_currency, $tenant_usd_rate);
            }
        }

        $inflows = [];
        $outflows = [];
        $addFlow = static function(array &$bucket, string $ym, float $amt): void {
            if ($ym === '' || $amt == 0.0) return;
            if (!isset($bucket[$ym])) $bucket[$ym] = 0.0;
            $bucket[$ym] += $amt;
        };

        // 2. التحصيل الفعلي من المبيعات (فقط paidAmount / cashAmount + bankTransfers؛ استبعاد المبيعات الآجلة غير المحصلة والملغاة)
        $sales_stmt = $pdo->prepare("SELECT date_val, data FROM sales_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $sales_stmt->execute([$tid]);
        while ($row = $sales_stmt->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($row['data'] ?? '', true);
            if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted']) || !empty($d['wasSplit']) || !empty($d['isGDN']) || !empty($d['linkedFinancialVoucherNo'])) continue;
            $stStr = strtolower((string)($d['status'] ?? ''));
            if (in_array($stStr, ['preliminary','draft','split','archived','cancelled','void'], true) || ($d['saleType'] ?? '') === 'preliminary') continue;
            $rawDate = (string)($d['date'] ?? $row['date_val'] ?? '');
            $ym = $rawDate ? date('Y-m', strtotime($rawDate)) : '';
            $paid = (float)($d['paidAmount'] ?? 0);
            if ($paid <= 0) {
                $paid = (float)($d['cashAmount'] ?? 0);
                foreach (($d['bankTransfers'] ?? []) as $bt) { if (is_array($bt)) $paid += (float)($bt['amount'] ?? 0); }
            }
            $pm = strtolower((string)($d['paymentMethod'] ?? $d['paymentType'] ?? ''));
            if ($paid <= 0 && $pm !== 'credit' && $pm !== 'آجل' && $pm !== '') {
                $paid = (float)($d['grandTotal'] ?? ($d['totalAmount'] ?? ($d['total'] ?? 0)));
            }
            if ($paid <= 0) continue;
            $curr = $d['currency'] ?? 'SDG';
            $ex_rate = (float)($d['exchangeRate'] ?? ($d['exRate'] ?? 0));
            $conv = convertCashflowAmount(abs($paid), $curr, $ex_rate, $selected_currency, $tenant_usd_rate);
            $isRet = !empty($d['isReturn']) || $stStr === 'returned';
            if ($isRet) $addFlow($outflows, $ym, $conv); else $addFlow($inflows, $ym, $conv);
        }

        // 3. المدفوعات الفعلية من المشتريات (فقط paidAmount / cashAmount + bankTransfers؛ استبعاد المشتريات الآجلة والـ GRN والتسويات)
        $purchases_stmt = $pdo->prepare("SELECT date_val, data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $purchases_stmt->execute([$tid]);
        while ($row = $purchases_stmt->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($row['data'] ?? '', true);
            if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted']) || !empty($d['isGRN']) || !empty($d['isAdjustment']) || !empty($d['wasSplit']) || !empty($d['linkedFinancialVoucherNo'])) continue;
            $stStr = strtolower((string)($d['status'] ?? ''));
            if (in_array($stStr, ['preliminary','draft','split','archived','cancelled','void'], true)) continue;
            $rawDate = (string)($d['date'] ?? $row['date_val'] ?? '');
            $ym = $rawDate ? date('Y-m', strtotime($rawDate)) : '';
            $paid = (float)($d['paidAmount'] ?? 0);
            if ($paid <= 0) {
                $paid = (float)($d['cashAmount'] ?? 0);
                foreach (($d['bankTransfers'] ?? []) as $bt) { if (is_array($bt)) $paid += (float)($bt['amount'] ?? 0); }
            }
            $pm = strtolower((string)($d['paymentMethod'] ?? $d['paymentType'] ?? ''));
            if ($paid <= 0 && $pm !== 'credit' && $pm !== 'آجل' && $pm !== '') {
                $paid = (float)($d['grandTotal'] ?? ($d['totalAmount'] ?? ($d['total'] ?? 0)));
            }
            if ($paid <= 0) continue;
            $curr = $d['currency'] ?? 'SDG';
            $ex_rate = (float)($d['exchangeRate'] ?? ($d['exRate'] ?? 0));
            $conv = convertCashflowAmount(abs($paid), $curr, $ex_rate, $selected_currency, $tenant_usd_rate);
            $isRet = !empty($d['isReturn']) || $stStr === 'returned';
            if ($isRet) $addFlow($inflows, $ym, $conv); else $addFlow($outflows, $ym, $conv);
        }

        // 4. سندات القبض والصرف الفعلية (مفردة ومجمعة مع منع الازدواجية)
        $seenV = [];
        foreach (['single_receipts' => true, 'receipts' => true, 'single_payments' => false, 'payments' => false] as $vt => $isIn) {
            try {
                $stV = $pdo->prepare("SELECT date_val, data FROM `$vt` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stV->execute([$tid]);
                while ($row = $stV->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode($row['data'] ?? '', true);
                    if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                    $vno = trim((string)($d['voucherNo'] ?? ($d['id'] ?? '')));
                    if ($vno !== '' && isset($seenV[$vno])) continue;
                    if ($vno !== '') $seenV[$vno] = true;
                    $rawDate = (string)($d['date'] ?? $row['date_val'] ?? '');
                    $ym = $rawDate ? date('Y-m', strtotime($rawDate)) : '';
                    $curr = $d['currency'] ?? 'SDG';
                    $ex_rate = (float)($d['exchangeRate'] ?? ($d['rate'] ?? 0));
                    $rawLoc = (float)($d['amountLocal'] ?? 0);
                    $amt = $rawLoc > 0 ? $rawLoc : (float)($d['amount'] ?? ($d['totalAmount'] ?? 0));
                    if ($amt <= 0 && !empty($d['items']) && is_array($d['items'])) {
                        foreach ($d['items'] as $it) $amt += (float)($it['amount'] ?? ((float)($it['cashAmount'] ?? 0) + (float)($it['bankAmount'] ?? 0)));
                    }
                    if ($amt <= 0) continue;
                    $effCur = $rawLoc > 0 ? 'SDG' : $curr;
                    $conv = convertCashflowAmount($amt, $effCur, $ex_rate, $selected_currency, $tenant_usd_rate);
                    if ($isIn) $addFlow($inflows, $ym, $conv); else $addFlow($outflows, $ym, $conv);
                }
            } catch (Throwable $eV) {}
        }
        
        // تجهيز بيانات الرسم البياني
        $all_months = array_unique(array_merge(array_keys($inflows), array_keys($outflows)));
        sort($all_months);
        
        // فلترة التاريخ إذا وجد
        if (!empty($date_from) || !empty($date_to)) {
            $filtered_months = [];
            foreach ($all_months as $m) {
                $m_date = $m . '-01';
                $keep = true;
                if (!empty($date_from) && $m_date < substr($date_from, 0, 7) . '-01') $keep = false;
                if (!empty($date_to) && $m_date > substr($date_to, 0, 7) . '-31') $keep = false;
                if ($keep) $filtered_months[] = $m;
            }
            $all_months = $filtered_months;
        }
        
        // أخذ آخر 12 شهر للعرض
        $all_months = array_slice($all_months, -12);
        
        foreach ($all_months as $m) {
            $labels[] = date('M Y', strtotime($m . '-01'));
            $monthly_inflows[] = round($inflows[$m] ?? 0, 2);
            $monthly_outflows[] = round($outflows[$m] ?? 0, 2);
        }
        
        // --- حساب التحصيل والدفع القادم من الشيكات المعلقة الحقيقية (30 يوم) ---
        try {
            $checks_stmt = $pdo->prepare("SELECT data FROM `checks` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $checks_stmt->execute([$tid]);
            while ($crow = $checks_stmt->fetch(PDO::FETCH_ASSOC)) {
                $cd = json_decode($crow['data'] ?? '', true);
                if (!is_array($cd) || !empty($cd['deleted'])) continue;
                $stC = strtolower(trim((string)($cd['status'] ?? 'pending')));
                if (!in_array($stC, ['pending', 'في الخزينة', 'في الخزنة', 'تحت التحصيل', 'برسم التحصيل'], true)) continue;
                $due = substr((string)($cd['dueDate'] ?? ($cd['due_date'] ?? '')), 0, 10);
                if (!$due) continue;
                if ($due >= date('Y-m-d') && $due <= date('Y-m-d', strtotime('+30 days'))) {
                    $amt = (float)($cd['amount'] ?? 0);
                    $curr = $cd['currency'] ?? 'SDG';
                    $ex_rate = (float)($cd['rate'] ?? ($cd['exchangeRate'] ?? 0));
                    $convertedAmt = convertCashflowAmount($amt, $curr, $ex_rate, $selected_currency, $tenant_usd_rate);
                    $tpC = strtolower((string)($cd['type'] ?? $cd['direction'] ?? 'incoming'));
                    if (in_array($tpC, ['inbound', 'incoming', 'in', 'receivable', 'وارد', 'قبض'], true)) {
                        $upcoming_collection += $convertedAmt;
                    } else {
                        $upcoming_payable += $convertedAmt;
                    }
                }
            }
        } catch (Exception $ex) {}
    }
} catch (Exception $e) {}

// Zero-Demo Policy: Never inject mock data when tenant has no transactions — show real zeros!
$current_cash = round($current_cash, 2);
$upcoming_collection = round($upcoming_collection, 2);
$upcoming_payable = round($upcoming_payable, 2);

$projected_liquidity = $current_cash + $upcoming_collection - $upcoming_payable;
$trend_inflow = count($monthly_inflows) > 1 ? (($monthly_inflows[count($monthly_inflows)-1] - $monthly_inflows[count($monthly_inflows)-2]) / ($monthly_inflows[count($monthly_inflows)-2] ?: 1)) * 100 : 0;
$trend_outflow = count($monthly_outflows) > 1 ? (($monthly_outflows[count($monthly_outflows)-1] - $monthly_outflows[count($monthly_outflows)-2]) / ($monthly_outflows[count($monthly_outflows)-2] ?: 1)) * 100 : 0;
?>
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
    <meta charset="UTF-8">
    <title>كاشف التدفقات النقدية | السيطرة ERP</title>
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <link rel="stylesheet" href="css/design-system.css">
    <link rel="stylesheet" href="css/theme.css">
    <link rel="stylesheet" href="css/components.css?v=20260723_v14">
    <script src="js/vendor/chart.umd.min.js"></script>
    <style>
        :root {
            --bg-dark: #090514;
            --panel-bg: rgba(20, 15, 38, 0.7);
            --border-neon: rgba(0, 255, 127, 0.2);
            --text-main: #ffffff;
            --text-muted: #a0aec0;
        }
        body {
            background-color: var(--bg-dark);
            color: var(--text-main);
            font-family: 'Cairo', sans-serif;
            margin: 0; padding: 0;
            background-image: radial-gradient(circle at top left, rgba(0, 255, 127, 0.08), transparent 40%);
            overflow-x: hidden;
        }
        .cashflow-container {
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
            padding: 0px 30px 20px 30px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .glass-panel {
            background: var(--panel-bg);
            /* gpu-opt */
            border: 1px solid var(--border-neon);
            border-radius: 24px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
            animation: fadeIn 0.8s ease-out;
        }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .btn-back { background: transparent; color: var(--text-muted); border: 1px solid rgba(255, 255, 255, 0.1); padding: 8px 16px; border-radius: 12px; text-decoration: none; font-size: 13px; transition: transform 0.3s, opacity 0.3s, background-color 0.3s, border-color 0.3s, color 0.3s; }
        .btn-back:hover { background: rgba(255,255,255,0.05); color: #fff; }
        
        .filter-container { background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); border-radius: 16px; padding: 15px 20px; margin-bottom: 30px; display: flex; gap: 15px; align-items: center; flex-wrap: wrap; animation: slideUp 0.6s ease-out 0.2s backwards; }
        .filter-input { background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 8px 15px; border-radius: 8px; font-family: 'Cairo'; outline: none; }
        .filter-input:focus { border-color: #00ff7f; }
        .btn-filter { background: linear-gradient(135deg, #00ff7f, #00ffff); color: #000; border: none; padding: 8px 20px; border-radius: 8px; font-weight: bold; cursor: pointer; font-family: 'Cairo'; }
        
        .ticker-card {
            background: rgba(255,255,255,0.02);
            border: 1px solid rgba(255,255,255,0.05);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            animation: slideUp 0.6s ease-out backwards;
        }
        .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 35px; }
        .up-trend { color: #00ff7f; font-weight: bold; }
        .down-trend { color: #ff0055; font-weight: bold; }
        .chart-container { position: relative; height: 350px; margin-bottom: 30px; background: rgba(0,0,0,0.2); border-radius: 20px; padding: 20px; border: 1px solid rgba(255,255,255,0.05); animation: slideUp 0.6s ease-out 0.6s backwards; }
        
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <!-- Ambient Background -->
    <div class="ambient-bg">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>

    <div class="cashflow-container">
        <?php include 'includes/header.php'; ?>
        <div class="glass-panel">
            <?php if ($is_mock_data): ?>
            <div style="background: rgba(245,158,11,0.12); border: 1px solid rgba(245,158,11,0.3); color: #fbbf24; padding: 10px 20px; border-radius: 14px; text-align: center; font-size: 13px; font-weight: bold; margin-bottom: 20px; animation: fadeIn 1s ease-out;">
                ⚠️ الشاشة تعرض بيانات تجريبية حالياً — سيتم عرض البيانات الحقيقية عند توفر عمليات بيعية في النظام
            </div>
            <?php endif; ?>

            <form method="GET" class="filter-container">
                <input type="hidden" name="currency" value="<?php echo htmlspecialchars($selected_currency); ?>">
                
                <!-- زر تبديل العملة في نص السطر -->
                <div style="display: flex; align-items: center; gap: 10px;">
                    <label style="color: var(--text-muted); font-size: 13px;">العملة:</label>
                    <div style="display:flex; background:rgba(0,0,0,0.25); padding:3px; border-radius:10px; border:1px solid rgba(255,255,255,0.06); align-items:center; gap:3px; height: 36px; box-sizing: border-box;">
                        <button type="button" onclick="setCurrencyAndSubmit('SDG')" style="border:none; background:<?php echo $selected_currency === 'SDG' ? 'linear-gradient(135deg, #10b981, #34d399)' : 'transparent'; ?>; color:<?php echo $selected_currency === 'SDG' ? '#000' : '#94a3b8'; ?>; font-size:0.72rem; font-weight:800; padding:4px 10px; border-radius:7px; cursor:pointer; transition:all 0.3s; font-family:'Cairo'; height: 28px; line-height: 20px;">جنيه</button>
                        <button type="button" onclick="setCurrencyAndSubmit('USD')" style="border:none; background:<?php echo $selected_currency === 'USD' ? 'linear-gradient(135deg, #00ffff, #3b82f6)' : 'transparent'; ?>; color:<?php echo $selected_currency === 'USD' ? '#000' : '#94a3b8'; ?>; font-size:0.72rem; font-weight:800; padding:4px 10px; border-radius:7px; cursor:pointer; transition:all 0.3s; font-family:'Cairo'; height: 28px; line-height: 20px;">دولار</button>
                    </div>
                </div>
                <script>
                function setCurrencyAndSubmit(curr) {
                    document.cookie = "currency=" + curr + "; path=/; max-age=" + (30 * 24 * 60 * 60);
                    const form = document.querySelector('.filter-container');
                    form.querySelector('input[name="currency"]').value = curr;
                    form.submit();
                }
                </script>
            <div style="display: flex; align-items: center; gap: 10px;">
                <label style="color: var(--text-muted); font-size: 13px;">من شهر:</label>
                <input type="month" name="date_from" class="filter-input" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div style="display: flex; align-items: center; gap: 10px;">
                <label style="color: var(--text-muted); font-size: 13px;">إلى شهر:</label>
                <input type="month" name="date_to" class="filter-input" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            <button type="submit" class="btn-filter">تطبيق الفرز</button>
            <?php if(!empty($date_from) || !empty($date_to)): ?>
                <a href="cashflow_modern.php?currency=<?php echo $selected_currency; ?>" style="color:#ff0055; text-decoration:none; font-size:13px; margin-right:10px;">إلغاء الفلتر</a>
            <?php endif; ?>
        </form>

        <!-- كروت مؤشرات البورصة السريعة -->
        <div class="grid-3">
            <div class="ticker-card" style="animation-delay: 0.3s;">
                <span style="color: var(--text-muted); font-size:13px;">▲ التدفقات الداخلة المتوقعة (تحصيل)</span>
                <h2 class="up-trend" style="margin: 10px 0 5px 0;">+<span class="counter" data-target="<?php echo $upcoming_collection; ?>">0</span> <span style="font-size:12px;"><?php echo $selected_currency; ?></span></h2>
                <span style="font-size:11px; color:<?php echo $trend_inflow >= 0 ? '#00ff7f' : '#ff0055'; ?>;">
                    <?php echo $trend_inflow >= 0 ? '▲ صعود' : '▼ تراجع'; ?> بنسبة <?php echo number_format(abs($trend_inflow), 1); ?>% مقارنة بالشهر السابق
                </span>
            </div>
            <div class="ticker-card" style="animation-delay: 0.4s;">
                <span style="color: var(--text-muted); font-size:13px;">▼ التدفقات الخارجة المتوقعة (مدفوعات)</span>
                <h2 class="down-trend" style="margin: 10px 0 5px 0;">-<span class="counter" data-target="<?php echo $upcoming_payable; ?>">0</span> <span style="font-size:12px;"><?php echo $selected_currency; ?></span></h2>
                <span style="font-size:11px; color:<?php echo $trend_outflow <= 0 ? '#00ff7f' : '#ff0055'; ?>;">
                    <?php echo $trend_outflow > 0 ? '▲ ارتفاع النفقات بـ ' : '▼ انخفاض النفقات بـ '; ?><?php echo number_format(abs($trend_outflow), 1); ?>%
                </span>
            </div>
            <div class="ticker-card" style="border-color: rgba(0, 255, 255, 0.2); animation-delay: 0.5s;">
                <span style="color: var(--text-muted); font-size:13px;">💎 صافي السيولة المتوفرة (الخزائن والبنوك)</span>
                <h2 style="margin: 10px 0 5px 0; color:#00ffff;"><span class="counter" data-target="<?php echo $current_cash; ?>">0</span> <span style="font-size:12px;"><?php echo $selected_currency; ?></span></h2>
                <span style="font-size:11px; color:#00ffff;">● رصيد حقيقي مستخرج من الحسابات المالية</span>
            </div>
        </div>

        <!-- توقعات السيولة لـ 30 يوماً القادمة -->
        <div style="background: rgba(0, 255, 255, 0.04); border: 1.5px dashed #00ffff; border-radius: 16px; padding: 20px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; animation: slideUp 0.6s ease-out 0.6s backwards;">
            <div style="font-size: 30px; animation: pulse 2s infinite;">🔮</div>
            <div>
                <strong style="color: #00ffff; font-size: 15px; display: block; margin-bottom: 5px;">توقعات السيولة النقدية لـ 30 يوماً القادمة (Live Cash Flow Forecast)</strong>
                <span style="font-size: 13px; color: #e2e8f0; line-height: 1.6;">
                    الرصيد النقدي الحالي: <strong><?php echo number_format($current_cash, 2); ?> <?php echo $selected_currency; ?></strong>، 
                    يضاف إليه تحصيلات متوقعة بقيمة: <strong><?php echo number_format($upcoming_collection, 2); ?> <?php echo $selected_currency; ?></strong>، 
                    ويخصم منه مدفوعات مجدولة بقيمة: <strong><?php echo number_format($upcoming_payable, 2); ?> <?php echo $selected_currency; ?></strong>.
                    السيولة المتوقعة بعد 30 يوماً: <strong style="color: <?php echo $projected_liquidity >= 0 ? '#00ff7f' : '#ff0055'; ?>;"><?php echo number_format($projected_liquidity, 2); ?> <?php echo $selected_currency; ?></strong>.
                </span>
            </div>
        </div>

        <!-- الرسم البياني للبورصة -->
        <div class="chart-container">
            <canvas id="cashflowChart"></canvas>
        </div>
    </div>
    </div>

    <script>
        // Counter Animation
        document.querySelectorAll('.counter').forEach(counter => {
            const target = +counter.getAttribute('data-target');
            const duration = 1500;
            const inc = target / (duration / 16);
            let current = 0;
            const isFloat = target % 1 !== 0 || target > 1000;
            
            if (target === 0) return;
            
            const updateCounter = () => {
                current += inc;
                if (current < target) {
                    counter.innerText = isFloat ? current.toLocaleString(undefined, {maximumFractionDigits:0}) : Math.ceil(current);
                    requestAnimationFrame(updateCounter);
                } else {
                    counter.innerText = isFloat ? target.toLocaleString(undefined, {maximumFractionDigits:2}) : target;
                }
            };
            updateCounter();
        });

        // Chart.js Setup
        const ctx = document.getElementById('cashflowChart').getContext('2d');
        
        // حساب صافي التدفق
        const inflows = <?php echo json_encode($monthly_inflows); ?>;
        const outflows = <?php echo json_encode($monthly_outflows); ?>;
        const netFlows = inflows.map((inf, idx) => inf - outflows[idx]);
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    label: 'الكاش الداخل (+)',
                    data: inflows,
                    borderColor: '#00ff7f',
                    backgroundColor: 'rgba(0, 255, 127, 0.05)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 3
                }, {
                    label: 'الكاش الخارج (-)',
                    data: outflows,
                    borderColor: '#ff0055',
                    backgroundColor: 'rgba(255, 0, 85, 0.05)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 3
                }, {
                    label: 'صافي التدفق (Net)',
                    data: netFlows,
                    type: 'bar',
                    backgroundColor: netFlows.map(val => val >= 0 ? 'rgba(0, 255, 255, 0.5)' : 'rgba(255, 165, 0, 0.5)'),
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { labels: { color: '#ffffff', font: { family: 'Cairo' } } } },
                scales: {
                    x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#a0aec0', font: { family: 'Cairo' } } },
                    y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#a0aec0', font: { family: 'Cairo' } } }
                }
            }
        });
    </script>
    <script defer src="js/app.js?v=<?php echo filemtime('js/app.js'); ?>"></script>
</body>
</html>

