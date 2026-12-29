<?php
/**
 * 🕌 زكاتي — محرك الزكاة الشرعية وتطهير الأموال (وفق الكتاب والسنة + معيار AAOIFI FAS 9)
 * 100% Zero-Clean Tenant Isolated | ACID + FOR UPDATE | SHA-256 Governance Seal | Manager PIN
 * Covers: Trade Inventory (عروض التجارة), Cash & Banks (السيولة), Good vs Doubtful Debts (الديون المرجوة),
 * Deductible Payables (الالتزامات الحالة), Gold & Silver (24k/21k/18k + 85g/595g Nisab),
 * Agriculture & Crops (10% rain-fed / 5% irrigated / 7.5% mixed, 653kg Nisab), Livestock (الأنعام),
 * Hijri (2.5%) vs Gregorian (2.577%) Hawl, Money Purification (تطهير الأموال المفصول شرعياً),
 * & 8 Quranic Distribution Channels (مصارف الزكاة الثمانية - سورة التوبة 60).
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';

if (session_status() === PHP_SESSION_NONE) @session_start();

function zkJson($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function zkEnsureTables($pdo) {
    static $done = false;
    if ($done) return;
    agEnsureTables($pdo);

    $pdo->exec("CREATE TABLE IF NOT EXISTS zakat_settings (
        tenant_id BIGINT PRIMARY KEY,
        nisab_standard VARCHAR(16) NOT NULL DEFAULT 'gold',
        gold_24k_price_sdg DOUBLE NOT NULL DEFAULT 220000,
        silver_price_sdg DOUBLE NOT NULL DEFAULT 2600,
        calendar_mode VARCHAR(16) NOT NULL DEFAULT 'hijri',
        inventory_valuation VARCHAR(16) NOT NULL DEFAULT 'market',
        hawl_hijri_label VARCHAR(80) NOT NULL DEFAULT '',
        next_hawl_date DATE DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS zakat_manual_assets (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        category VARCHAR(32) NOT NULL,
        title VARCHAR(180) NOT NULL,
        weight_grams DOUBLE NOT NULL DEFAULT 0,
        karat INT NOT NULL DEFAULT 24,
        quantity DOUBLE NOT NULL DEFAULT 0,
        irrigation_type VARCHAR(24) NOT NULL DEFAULT 'rain',
        livestock_type VARCHAR(24) NOT NULL DEFAULT 'sheep',
        amount_sdg DOUBLE NOT NULL DEFAULT 0,
        unit_price_sdg DOUBLE NOT NULL DEFAULT 0,
        notes TEXT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_zma_t (tenant_id, category, is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS zakat_debt_flags (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        customer_key VARCHAR(120) NOT NULL,
        customer_name VARCHAR(180) NOT NULL DEFAULT '',
        classification VARCHAR(24) NOT NULL DEFAULT 'good',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_zdf_t (tenant_id, customer_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS zakat_cycles (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        cycle_label VARCHAR(120) NOT NULL,
        calendar_mode VARCHAR(16) NOT NULL DEFAULT 'hijri',
        nisab_standard VARCHAR(16) NOT NULL DEFAULT 'gold',
        nisab_value_sdg DOUBLE NOT NULL DEFAULT 0,
        wealth_base_sdg DOUBLE NOT NULL DEFAULT 0,
        wealth_zakat_sdg DOUBLE NOT NULL DEFAULT 0,
        agri_zakat_sdg DOUBLE NOT NULL DEFAULT 0,
        livestock_zakat_sdg DOUBLE NOT NULL DEFAULT 0,
        total_zakat_due_sdg DOUBLE NOT NULL DEFAULT 0,
        purification_due_sdg DOUBLE NOT NULL DEFAULT 0,
        snapshot_json LONGTEXT NULL,
        status VARCHAR(24) NOT NULL DEFAULT 'open',
        closed_at TIMESTAMP NULL DEFAULT NULL,
        created_by VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_zc_t (tenant_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS zakat_distributions (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        cycle_id BIGINT NULL,
        entry_kind VARCHAR(24) NOT NULL DEFAULT 'zakat',
        masraf_code VARCHAR(32) NOT NULL DEFAULT 'fuqara',
        beneficiary_name VARCHAR(180) NOT NULL,
        amount_sdg DOUBLE NOT NULL DEFAULT 0,
        voucher_ref VARCHAR(80) NOT NULL DEFAULT '',
        disburse_date DATE NOT NULL,
        notes TEXT NULL,
        created_by VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_zd_t (tenant_id, entry_kind, cycle_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS zakat_purifications (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        tenant_id BIGINT NOT NULL,
        source_title VARCHAR(180) NOT NULL,
        source_type VARCHAR(40) NOT NULL DEFAULT 'bank_interest',
        amount_sdg DOUBLE NOT NULL DEFAULT 0,
        purified_sdg DOUBLE NOT NULL DEFAULT 0,
        status VARCHAR(24) NOT NULL DEFAULT 'pending',
        notes TEXT NULL,
        created_by VARCHAR(100) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_zp_t (tenant_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $done = true;
}

function zkEightMasarif() {
    return [
        'fuqara'      => 'الفقراء',
        'masakin'     => 'المساكين',
        'amilin'      => 'العاملون عليها',
        'muallafa'    => 'المؤلفة قلوبهم',
        'riqab'       => 'في الرقاب',
        'gharimin'    => 'الغارمون',
        'sabilillah'  => 'في سبيل الله',
        'ibn_sabil'   => 'ابن السبيل',
        'purification_charity' => 'مصالح عامة / تطهير (غير الزكاة)'
    ];
}

function zkLivestockDue($type, $count) {
    $n = (int)floor($count);
    if ($type === 'sheep') {
        if ($n < 40) return ['due_units' => 0, 'label' => 'دون النصاب (أقل من 40 شاة)'];
        if ($n <= 120) return ['due_units' => 1, 'label' => 'شاة واحدة'];
        if ($n <= 200) return ['due_units' => 2, 'label' => 'شاتان'];
        if ($n <= 399) return ['due_units' => 3, 'label' => '3 شياه'];
        $u = (int)floor($n / 100);
        return ['due_units' => $u, 'label' => $u . ' شياه (شاة في كل 100)'];
    }
    if ($type === 'cattle') {
        if ($n < 30) return ['due_units' => 0, 'label' => 'دون النصاب (أقل من 30 بقرة)'];
        if ($n <= 39) return ['due_units' => 1, 'label' => 'تبيع أو تبيعة (حول)'];
        if ($n <= 59) return ['due_units' => 1, 'label' => 'مسنّة (سنتان)'];
        $u = (int)floor($n / 30);
        return ['due_units' => $u, 'label' => $u . ' رأس (تبيع في كل 30 / مسنة في كل 40)'];
    }
    if ($type === 'camels') {
        if ($n < 5) return ['due_units' => 0, 'label' => 'دون النصاب (أقل من 5 إبل)'];
        if ($n <= 9) return ['due_units' => 1, 'label' => 'شاة واحدة'];
        if ($n <= 14) return ['due_units' => 2, 'label' => 'شاتان'];
        if ($n <= 19) return ['due_units' => 3, 'label' => '3 شياه'];
        if ($n <= 24) return ['due_units' => 4, 'label' => '4 شياه'];
        if ($n <= 35) return ['due_units' => 1, 'label' => 'بنت مخاض'];
        if ($n <= 45) return ['due_units' => 1, 'label' => 'بنت لبون'];
        $u = max(1, (int)floor($n / 40));
        return ['due_units' => $u, 'label' => $u . ' بنت لبون / حقة'];
    }
    return ['due_units' => 0, 'label' => 'غير مصنف'];
}

function zkLoadSettings($pdo, $tid) {
    $st = $pdo->prepare("SELECT * FROM zakat_settings WHERE tenant_id = ? LIMIT 1");
    $st->execute([$tid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return [
            'tenant_id' => $tid,
            'nisab_standard' => 'gold',
            'gold_24k_price_sdg' => 220000.0,
            'silver_price_sdg' => 2600.0,
            'calendar_mode' => 'hijri',
            'inventory_valuation' => 'market',
            'hawl_hijri_label' => 'حول ' . date('Y'),
            'next_hawl_date' => date('Y-m-d', strtotime('+354 days'))
        ];
    }
    $row['gold_24k_price_sdg'] = (float)$row['gold_24k_price_sdg'];
    $row['silver_price_sdg'] = (float)$row['silver_price_sdg'];
    return $row;
}

function zkComputeLive($pdo, $tid) {
    $settings = zkLoadSettings($pdo, $tid);
    $fx = 2500.0;
    try {
        $gs = $pdo->prepare("SELECT setting_value FROM global_settings WHERE tenant_id = ? AND setting_key IN ('exchange_rate','usd_rate','dollar_rate') LIMIT 1");
        $gs->execute([$tid]);
        $val = (float)$gs->fetchColumn();
        if ($val > 10) $fx = $val;
    } catch (Throwable $e) {}

    // 1. Live Trade Inventory (عروض التجارة) from tenant items
    $invTotal = 0.0; $invCount = 0; $invQty = 0.0;
    try {
        $st = $pdo->prepare("SELECT id, data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'] ?? '{}', true);
            if (!is_array($d)) continue;
            $qty = (float)($d['quantity'] ?? $d['qty'] ?? $d['stock'] ?? 0);
            if ($qty <= 0) continue;
            $sell = (float)($d['sell_price'] ?? $d['price'] ?? $d['sellingPrice'] ?? 0);
            $cost = (float)($d['purchase_price'] ?? $d['cost'] ?? $d['buy_price'] ?? 0);
            $unit = ($settings['inventory_valuation'] === 'cost') ? ($cost > 0 ? $cost : $sell) : ($sell > 0 ? $sell : $cost);
            if ($unit > 0) {
                $invTotal += ($qty * $unit);
                $invCount++;
                $invQty += $qty;
            }
        }
    } catch (Throwable $e) {}

    // 2. Live Cash & Banks (النقدية والبنوك والخزن)
    $cashTotal = 0.0; $bankTotal = 0.0;
    try {
        $st = $pdo->prepare("SELECT data FROM safes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'] ?? '{}', true);
            if (!is_array($d)) continue;
            $bal = (float)($d['balance'] ?? $d['current_balance'] ?? 0);
            if ($bal > 0) $cashTotal += $bal;
        }
    } catch (Throwable $e) {}
    try {
        $st = $pdo->prepare("SELECT data FROM banks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'] ?? '{}', true);
            if (!is_array($d)) continue;
            $bal = (float)($d['balance'] ?? $d['current_balance'] ?? 0);
            if ($bal > 0) $bankTotal += $bal;
        }
    } catch (Throwable $e) {}

    // 3. Customer Receivables (الديون المرجوة vs غير المرجوة)
    $flags = [];
    $stf = $pdo->prepare("SELECT customer_key, classification FROM zakat_debt_flags WHERE tenant_id = ?");
    $stf->execute([$tid]);
    foreach ($stf->fetchAll(PDO::FETCH_ASSOC) as $fr) $flags[$fr['customer_key']] = $fr['classification'];

    $goodDebts = 0.0; $doubtfulDebts = 0.0; $debtList = [];
    try {
        $st = $pdo->prepare("SELECT id, data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'] ?? '{}', true);
            if (!is_array($d)) continue;
            $bal = (float)($d['balance'] ?? $d['debt'] ?? $d['debit'] ?? 0);
            if ($bal <= 0) continue;
            $key = 'cust_' . $r['id'];
            $name = trim((string)($d['name'] ?? ('عميل #' . $r['id'])));
            $cls = $flags[$key] ?? 'good';
            if ($cls === 'doubtful') $doubtfulDebts += $bal; else $goodDebts += $bal;
            $debtList[] = ['customer_key' => $key, 'name' => $name, 'balance_sdg' => round($bal, 2), 'classification' => $cls];
        }
    } catch (Throwable $e) {}

    // 4. Deductible Immediate Supplier Payables (الالتزامات الحالة)
    $payablesTotal = 0.0;
    try {
        $st = $pdo->prepare("SELECT data FROM suppliers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
        $st->execute([$tid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'] ?? '{}', true);
            if (!is_array($d)) continue;
            $bal = (float)($d['balance'] ?? $d['credit'] ?? 0);
            if ($bal > 0) $payablesTotal += $bal;
        }
    } catch (Throwable $e) {}

    // 5. Manual Sharia Assets (Gold, Silver, Extra Cash, Trade Real Estate, Rental Net, Agriculture, Livestock, Extra Liabilities)
    $stm = $pdo->prepare("SELECT * FROM zakat_manual_assets WHERE tenant_id = ? AND is_active = 1 ORDER BY id DESC");
    $stm->execute([$tid]);
    $manualAssets = $stm->fetchAll(PDO::FETCH_ASSOC);

    $goldPureGrams = 0.0; $goldVal = 0.0;
    $silverGrams = 0.0; $silverVal = 0.0;
    $extraWealth = 0.0; $extraLiability = 0.0;
    $agriZakat = 0.0; $agriItems = [];
    $livestockZakat = 0.0; $livestockItems = [];

    foreach ($manualAssets as &$ma) {
        $cat = $ma['category'];
        $computedVal = 0.0; $computedZakat = 0.0; $ruleNote = '';
        if ($cat === 'gold') {
            $karat = max(1, min(24, (int)$ma['karat']));
            $pureG = (float)$ma['weight_grams'] * ($karat / 24.0);
            $computedVal = $pureG * $settings['gold_24k_price_sdg'];
            $goldPureGrams += $pureG;
            $goldVal += $computedVal;
            $ruleNote = sprintf('عيار %d -> %.2f جم ذهب صافي عيار 24', $karat, $pureG);
        } elseif ($cat === 'silver') {
            $g = (float)$ma['weight_grams'];
            $computedVal = $g * $settings['silver_price_sdg'];
            $silverGrams += $g;
            $silverVal += $computedVal;
            $ruleNote = sprintf('%.2f جم فضة خالصة', $g);
        } elseif ($cat === 'agriculture') {
            $kg = (float)$ma['quantity'];
            $val = (float)$ma['amount_sdg'] > 0 ? (float)$ma['amount_sdg'] : ($kg * (float)$ma['unit_price_sdg']);
            $computedVal = $val;
            $irr = $ma['irrigation_type'];
            $rate = ($irr === 'irrigated') ? 0.05 : (($irr === 'mixed') ? 0.075 : 0.10);
            if ($kg >= 653.0) {
                $computedZakat = $val * $rate;
                $agriZakat += $computedZakat;
                $ruleNote = sprintf('بلغ النصاب (≥653 كجم / 5 أوسق) — نسبة %.1f%% يوم الحصاد', $rate * 100);
            } else {
                $ruleNote = sprintf('دون نصاب الزروع (%.1f < 653 كجم) — لا زكاة واجبة', $kg);
            }
            $agriItems[] = ['id' => (int)$ma['id'], 'title' => $ma['title'], 'kg' => $kg, 'irrigation' => $irr, 'rate_pct' => $rate * 100, 'value_sdg' => round($val, 2), 'zakat_sdg' => round($computedZakat, 2), 'note' => $ruleNote];
        } elseif ($cat === 'livestock') {
            $res = zkLivestockDue($ma['livestock_type'], (float)$ma['quantity']);
            $unitP = (float)$ma['unit_price_sdg'];
            $computedVal = (float)$ma['quantity'] * $unitP;
            $computedZakat = $res['due_units'] * $unitP;
            $livestockZakat += $computedZakat;
            $ruleNote = $res['label'];
            $livestockItems[] = ['id' => (int)$ma['id'], 'title' => $ma['title'], 'type' => $ma['livestock_type'], 'count' => (int)$ma['quantity'], 'due_units' => $res['due_units'], 'due_label' => $res['label'], 'zakat_sdg' => round($computedZakat, 2)];
        } elseif ($cat === 'liability') {
            $computedVal = (float)$ma['amount_sdg'];
            $extraLiability += $computedVal;
            $ruleNote = 'التزام حالّ يخصم من الوعاء الزكوي';
        } else {
            // cash_extra, trade_real_estate, rental_net, shares_trade
            $computedVal = (float)$ma['amount_sdg'];
            $extraWealth += $computedVal;
            $ruleNote = 'يُضم إلى وعاء المال النقدي وعروض التجارة';
        }
        $ma['computed_value_sdg'] = round($computedVal, 2);
        $ma['computed_zakat_sdg'] = round($computedZakat, 2);
        $ma['rule_note'] = $ruleNote;
    }
    unset($ma);

    // 6. Nisab & Wealth Zakat Base (الوعاء الزكوي الشرعي)
    $nisabGoldSdg = 85.0 * $settings['gold_24k_price_sdg'];
    $nisabSilverSdg = 595.0 * $settings['silver_price_sdg'];
    $activeNisabSdg = ($settings['nisab_standard'] === 'silver') ? $nisabSilverSdg : $nisabGoldSdg;

    $grossWealthAssets = $invTotal + $cashTotal + $bankTotal + $goodDebts + $goldVal + $silverVal + $extraWealth;
    $totalDeductions = $payablesTotal + $extraLiability;
    $netWealthBase = max(0.0, $grossWealthAssets - $totalDeductions);

    $hawlRate = ($settings['calendar_mode'] === 'gregorian') ? 0.02577 : 0.025;
    $reachedNisab = ($netWealthBase >= $activeNisabSdg && $activeNisabSdg > 0);
    $wealthZakatDue = $reachedNisab ? ($netWealthBase * $hawlRate) : 0.0;

    $totalZakatDue = $wealthZakatDue + $agriZakat + $livestockZakat;

    // 7. Money Purification (تطهير الأموال المختلطة/المحرمة - مفصول تماماً عن الزكاة!)
    $stp = $pdo->prepare("SELECT * FROM zakat_purifications WHERE tenant_id = ? ORDER BY id DESC");
    $stp->execute([$tid]);
    $purifications = $stp->fetchAll(PDO::FETCH_ASSOC);
    $purTotal = 0.0; $purPaid = 0.0;
    foreach ($purifications as $p) {
        $purTotal += (float)$p['amount_sdg'];
        $purPaid += (float)$p['purified_sdg'];
    }
    $purRemaining = max(0.0, $purTotal - $purPaid);

    // 8. Distributions (مصارف الزكاة الثمانية) & Cycles
    $std = $pdo->prepare("SELECT * FROM zakat_distributions WHERE tenant_id = ? ORDER BY id DESC LIMIT 100");
    $std->execute([$tid]);
    $distributions = $std->fetchAll(PDO::FETCH_ASSOC);
    $zakatPaid = 0.0; $byMasraf = [];
    foreach ($distributions as $dist) {
        if ($dist['entry_kind'] === 'zakat') {
            $zakatPaid += (float)$dist['amount_sdg'];
            $k = $dist['masraf_code'];
            $byMasraf[$k] = ($byMasraf[$k] ?? 0.0) + (float)$dist['amount_sdg'];
        }
    }

    $stc = $pdo->prepare("SELECT * FROM zakat_cycles WHERE tenant_id = ? ORDER BY id DESC LIMIT 20");
    $stc->execute([$tid]);
    $cycles = $stc->fetchAll(PDO::FETCH_ASSOC);

    // Days to next Hawl
    $daysToHawl = null;
    if (!empty($settings['next_hawl_date'])) {
        $daysToHawl = (int)floor((strtotime($settings['next_hawl_date']) - strtotime(date('Y-m-d'))) / 86400);
    }

    $alerts = [];
    if ($daysToHawl !== null && $daysToHawl <= 30) {
        $alerts[] = ['level' => $daysToHawl <= 7 ? 'critical' : 'warn', 'msg' => "اقترب موعد تمام الحول خلال {$daysToHawl} يوماً — راجع الجرد والديون المرجوة."];
    }
    if ($purRemaining > 0) {
        $alerts[] = ['level' => 'critical', 'msg' => 'يوجد مبلغ تطهير أموال معلق (' . number_format($purRemaining, 0) . ' ج.س) يجب إخراجه فوراً في المصالح العامة ولا يُحسب من الزكاة.'];
    }
    if ($doubtfulDebts > 0) {
        $alerts[] = ['level' => 'info', 'msg' => 'تم استبعاد الديون غير المرجوة (' . number_format($doubtfulDebts, 0) . ' ج.س) من وعاء الحول الحالي وتُزكى لعام واحد عند قبضها.'];
    }

    return [
        'fx_rate' => $fx,
        'settings' => $settings,
        'nisab' => [
            'standard' => $settings['nisab_standard'],
            'gold_85g_sdg' => round($nisabGoldSdg, 2),
            'silver_595g_sdg' => round($nisabSilverSdg, 2),
            'active_nisab_sdg' => round($activeNisabSdg, 2),
            'reached_nisab' => $reachedNisab
        ],
        'wealth_breakdown' => [
            'trade_inventory_sdg' => round($invTotal, 2),
            'inventory_items_count' => $invCount,
            'cash_safes_sdg' => round($cashTotal, 2),
            'bank_balances_sdg' => round($bankTotal, 2),
            'good_debts_sdg' => round($goodDebts, 2),
            'doubtful_debts_excluded_sdg' => round($doubtfulDebts, 2),
            'gold_pure_24k_grams' => round($goldPureGrams, 3),
            'gold_value_sdg' => round($goldVal, 2),
            'silver_grams' => round($silverGrams, 3),
            'silver_value_sdg' => round($silverVal, 2),
            'extra_wealth_sdg' => round($extraWealth, 2),
            'gross_assets_sdg' => round($grossWealthAssets, 2),
            'supplier_payables_sdg' => round($payablesTotal, 2),
            'extra_liabilities_sdg' => round($extraLiability, 2),
            'total_deductions_sdg' => round($totalDeductions, 2),
            'net_zakat_base_sdg' => round($netWealthBase, 2),
            'hawl_rate_pct' => round($hawlRate * 100, 3),
            'wealth_zakat_due_sdg' => round($wealthZakatDue, 2)
        ],
        'agriculture' => ['total_zakat_sdg' => round($agriZakat, 2), 'items' => $agriItems],
        'livestock'   => ['total_zakat_sdg' => round($livestockZakat, 2), 'items' => $livestockItems],
        'summary' => [
            'total_zakat_due_sdg' => round($totalZakatDue, 2),
            'total_zakat_due_usd' => round($totalZakatDue / $fx, 2),
            'zakat_paid_sdg' => round($zakatPaid, 2),
            'zakat_remaining_sdg' => round(max(0.0, $totalZakatDue - $zakatPaid), 2),
            'purification_total_sdg' => round($purTotal, 2),
            'purification_paid_sdg' => round($purPaid, 2),
            'purification_remaining_sdg' => round($purRemaining, 2),
            'days_to_hawl' => $daysToHawl
        ],
        'masarif_labels' => zkEightMasarif(),
        'masarif_totals' => $byMasraf,
        'debt_list' => $debtList,
        'manual_assets' => $manualAssets,
        'purifications' => $purifications,
        'distributions' => $distributions,
        'cycles' => $cycles,
        'alerts' => $alerts
    ];
}

try {
    $pdo = getDbConnection();
    zkEnsureTables($pdo);

    $raw = file_get_contents('php://input');
    $body = json_decode($raw ?: '{}', true);
    if (!is_array($body)) $body = [];
    if (PHP_SAPI === 'cli' && !empty($_REQUEST['__cli_body'])) {
        $cliBody = json_decode($_REQUEST['__cli_body'], true);
        if (is_array($cliBody)) $body = $cliBody;
    }

    $tid = (int)($_SESSION['tenant_id'] ?? 0);
    if ($tid <= 0 && PHP_SAPI === 'cli' && !empty($_REQUEST['__cli_tenant_id'])) {
        $tid = (int)$_REQUEST['__cli_tenant_id'];
    }
    if ($tid <= 0 && function_exists('resolveCurrentTenantId')) {
        $tid = (int)resolveCurrentTenantId($pdo, $body);
    }
    if ($tid <= 0) zkJson(['success' => false, 'error' => 'Unauthorized: Tenant session required'], 401);

    $actor = trim((string)($_SESSION['username'] ?? $_SESSION['user_name'] ?? 'admin'));

    $action = $_GET['action'] ?? ($body['action'] ?? 'bootstrap');
    if (function_exists('agEnforcePanicLockOnPost')) { agEnforcePanicLockOnPost($pdo, $tid, $_SERVER['REQUEST_METHOD'] ?? 'GET', (string)$action, [], [], ['bootstrap', 'status', 'summary']); }
    $txUuid = trim((string)($body['tx_uuid'] ?? ''));

    if ($action === 'bootstrap') {
        zkJson(['success' => true, 'data' => zkComputeLive($pdo, $tid)]);
    }

    if ($txUuid !== '') {
        $cached = agCheckIdempotency($pdo, $tid, 'zakat', $txUuid);
        if ($cached !== null) zkJson($cached);
    }

    if ($action === 'save_settings') {
        $nisabStd = in_array($body['nisab_standard'] ?? 'gold', ['gold', 'silver'], true) ? $body['nisab_standard'] : 'gold';
        $calMode  = in_array($body['calendar_mode'] ?? 'hijri', ['hijri', 'gregorian'], true) ? $body['calendar_mode'] : 'hijri';
        $valMode  = in_array($body['inventory_valuation'] ?? 'market', ['market', 'cost'], true) ? $body['inventory_valuation'] : 'market';
        $goldP    = max(1.0, (float)($body['gold_24k_price_sdg'] ?? 220000));
        $silverP  = max(1.0, (float)($body['silver_price_sdg'] ?? 2600));
        $hawlLbl  = trim((string)($body['hawl_hijri_label'] ?? ('حول ' . date('Y'))));
        $nextDate = trim((string)($body['next_hawl_date'] ?? date('Y-m-d', strtotime('+354 days'))));

        agRunAtomic($pdo, function() use ($pdo, $tid, $nisabStd, $goldP, $silverP, $calMode, $valMode, $hawlLbl, $nextDate, $actor) {
            $st = $pdo->prepare("INSERT INTO zakat_settings (tenant_id, nisab_standard, gold_24k_price_sdg, silver_price_sdg, calendar_mode, inventory_valuation, hawl_hijri_label, next_hawl_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE nisab_standard=VALUES(nisab_standard), gold_24k_price_sdg=VALUES(gold_24k_price_sdg), silver_price_sdg=VALUES(silver_price_sdg),
                calendar_mode=VALUES(calendar_mode), inventory_valuation=VALUES(inventory_valuation), hawl_hijri_label=VALUES(hawl_hijri_label), next_hawl_date=VALUES(next_hawl_date)");
            $st->execute([$tid, $nisabStd, $goldP, $silverP, $calMode, $valMode, $hawlLbl, $nextDate]);
            agSealEvent($pdo, $tid, 'zakat', 'SETTINGS_UPDATED', 'info', $actor, ['nisab_standard' => $nisabStd, 'calendar_mode' => $calMode, 'gold_24k' => $goldP], 0);
        });

        $resp = ['success' => true, 'data' => zkComputeLive($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'zakat', $txUuid, $resp);
        zkJson($resp);
    }

    if ($action === 'add_asset') {
        $cat = trim((string)($body['category'] ?? 'gold'));
        $allowedCats = ['gold', 'silver', 'cash_extra', 'trade_real_estate', 'rental_net', 'shares_trade', 'agriculture', 'livestock', 'liability'];
        if (!in_array($cat, $allowedCats, true)) zkJson(['success' => false, 'error' => 'تصنيف شرعي غير صالح'], 422);
        $title = trim((string)($body['title'] ?? ''));
        if ($title === '') zkJson(['success' => false, 'error' => 'يرجى إدخال وصف الأصل أو البند'], 422);

        $weight = max(0.0, (float)($body['weight_grams'] ?? 0));
        $karat  = max(1, min(24, (int)($body['karat'] ?? 24)));
        $qty    = max(0.0, (float)($body['quantity'] ?? 0));
        $irr    = in_array($body['irrigation_type'] ?? 'rain', ['rain', 'irrigated', 'mixed'], true) ? ($body['irrigation_type'] ?? 'rain') : 'rain';
        $ltype  = in_array($body['livestock_type'] ?? 'sheep', ['sheep', 'cattle', 'camels'], true) ? ($body['livestock_type'] ?? 'sheep') : 'sheep';
        $amt    = max(0.0, (float)($body['amount_sdg'] ?? 0));
        $unitP  = max(0.0, (float)($body['unit_price_sdg'] ?? 0));
        $notes  = trim((string)($body['notes'] ?? ''));

        $id = agRunAtomic($pdo, function() use ($pdo, $tid, $cat, $title, $weight, $karat, $qty, $irr, $ltype, $amt, $unitP, $notes, $actor) {
            $st = $pdo->prepare("INSERT INTO zakat_manual_assets (tenant_id, category, title, weight_grams, karat, quantity, irrigation_type, livestock_type, amount_sdg, unit_price_sdg, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $st->execute([$tid, $cat, $title, $weight, $karat, $qty, $irr, $ltype, $amt, $unitP, $notes]);
            $newId = (int)$pdo->lastInsertId();
            agSealEvent($pdo, $tid, 'zakat', 'ASSET_ADDED', 'info', $actor, ['id' => $newId, 'category' => $cat, 'title' => $title], $amt);
            return $newId;
        });

        $resp = ['success' => true, 'asset_id' => $id, 'data' => zkComputeLive($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'zakat', $txUuid, $resp);
        zkJson($resp);
    }

    if ($action === 'delete_asset') {
        $id = (int)($body['id'] ?? 0);
        if ($id <= 0) zkJson(['success' => false, 'error' => 'معرف غير صالح'], 422);
        agRunAtomic($pdo, function() use ($pdo, $tid, $id, $actor) {
            $st = $pdo->prepare("UPDATE zakat_manual_assets SET is_active = 0 WHERE id = ? AND tenant_id = ?");
            $st->execute([$id, $tid]);
            agSealEvent($pdo, $tid, 'zakat', 'ASSET_REMOVED', 'warn', $actor, ['id' => $id], 0);
        });
        zkJson(['success' => true, 'data' => zkComputeLive($pdo, $tid)]);
    }

    if ($action === 'set_debt_class') {
        $key = trim((string)($body['customer_key'] ?? ''));
        $name = trim((string)($body['customer_name'] ?? ''));
        $cls = ($body['classification'] ?? 'good') === 'doubtful' ? 'doubtful' : 'good';
        if ($key === '') zkJson(['success' => false, 'error' => 'مفتاح العميل مطلوب'], 422);

        agRunAtomic($pdo, function() use ($pdo, $tid, $key, $name, $cls, $actor) {
            $st = $pdo->prepare("INSERT INTO zakat_debt_flags (tenant_id, customer_key, customer_name, classification) VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE classification=VALUES(classification), customer_name=VALUES(customer_name)");
            $st->execute([$tid, $key, $name, $cls]);
            agSealEvent($pdo, $tid, 'zakat', 'DEBT_CLASSIFIED', 'info', $actor, ['customer_key' => $key, 'classification' => $cls], 0);
        });

        $resp = ['success' => true, 'data' => zkComputeLive($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'zakat', $txUuid, $resp);
        zkJson($resp);
    }

    if ($action === 'add_purification') {
        $title = trim((string)($body['source_title'] ?? ''));
        $stype = trim((string)($body['source_type'] ?? 'bank_interest'));
        $amt   = (float)($body['amount_sdg'] ?? 0);
        $notes = trim((string)($body['notes'] ?? ''));
        if ($title === '' || $amt <= 0) zkJson(['success' => false, 'error' => 'يرجى تحديد مصدر ومبلغ التطهير'], 422);

        $id = agRunAtomic($pdo, function() use ($pdo, $tid, $title, $stype, $amt, $notes, $actor) {
            $st = $pdo->prepare("INSERT INTO zakat_purifications (tenant_id, source_title, source_type, amount_sdg, notes, created_by) VALUES (?, ?, ?, ?, ?, ?)");
            $st->execute([$tid, $title, $stype, $amt, $notes, $actor]);
            $newId = (int)$pdo->lastInsertId();
            agSealEvent($pdo, $tid, 'zakat', 'PURIFICATION_LOGGED', 'warn', $actor, ['id' => $newId, 'source' => $title], $amt);
            return $newId;
        });

        $resp = ['success' => true, 'purification_id' => $id, 'data' => zkComputeLive($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'zakat', $txUuid, $resp);
        zkJson($resp);
    }

    if ($action === 'disburse_purification') {
        $pid   = (int)($body['purification_id'] ?? 0);
        $amt   = (float)($body['amount_sdg'] ?? 0);
        $ben   = trim((string)($body['beneficiary_name'] ?? 'مصالح عامة وتطهير'));
        $ref   = trim((string)($body['voucher_ref'] ?? ''));
        if ($pid <= 0 || $amt <= 0) zkJson(['success' => false, 'error' => 'بيانات صرف التطهير غير مكتملة'], 422);

        $out = agRunAtomic($pdo, function() use ($pdo, $tid, $pid, $amt, $ben, $ref, $actor) {
            $st = $pdo->prepare("SELECT * FROM zakat_purifications WHERE id = ? AND tenant_id = ? FOR UPDATE");
            $st->execute([$pid, $tid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new RuntimeException('بند التطهير غير موجود');
            $rem = max(0.0, (float)$row['amount_sdg'] - (float)$row['purified_sdg']);
            if ($amt > $rem + 0.01) throw new RuntimeException('المبلغ يتجاوز رصيد التطهير المتبقي (' . round($rem, 2) . ')');
            $newPaid = (float)$row['purified_sdg'] + $amt;
            $newStat = ($newPaid >= (float)$row['amount_sdg'] - 0.01) ? 'purified' : 'partial';
            $pdo->prepare("UPDATE zakat_purifications SET purified_sdg = ?, status = ? WHERE id = ? AND tenant_id = ?")
                ->execute([$newPaid, $newStat, $pid, $tid]);
            $pdo->prepare("INSERT INTO zakat_distributions (tenant_id, entry_kind, masraf_code, beneficiary_name, amount_sdg, voucher_ref, disburse_date, notes, created_by)
                VALUES (?, 'purification', 'purification_charity', ?, ?, ?, ?, ?, ?)")
                ->execute([$tid, $ben, $amt, $ref, date('Y-m-d'), 'تطهير مال غير محسوب من الزكاة', $actor]);
            agSealEvent($pdo, $tid, 'zakat', 'PURIFICATION_DISBURSED', 'info', $actor, ['purification_id' => $pid, 'beneficiary' => $ben], $amt);
            return $newStat;
        });

        $resp = ['success' => true, 'status' => $out, 'data' => zkComputeLive($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'zakat', $txUuid, $resp);
        zkJson($resp);
    }

    if ($action === 'disburse_zakat') {
        $masraf = trim((string)($body['masraf_code'] ?? 'fuqara'));
        $validMasarif = ['fuqara', 'masakin', 'amilin', 'muallafa', 'riqab', 'gharimin', 'sabilillah', 'ibn_sabil'];
        if (!in_array($masraf, $validMasarif, true)) {
            zkJson(['success' => false, 'error' => 'حظر شرعي: يجب اختيار أحد مصارف الزكاة الثمانية الواردة في سورة التوبة (آية 60) فقط!'], 422);
        }
        $ben  = trim((string)($body['beneficiary_name'] ?? ''));
        $amt  = (float)($body['amount_sdg'] ?? 0);
        $ref  = trim((string)($body['voucher_ref'] ?? ''));
        $dt   = trim((string)($body['disburse_date'] ?? date('Y-m-d')));
        $note = trim((string)($body['notes'] ?? ''));
        if ($ben === '' || $amt <= 0) zkJson(['success' => false, 'error' => 'يرجى إدخال المستفيد والمبلغ'], 422);

        $id = agRunAtomic($pdo, function() use ($pdo, $tid, $masraf, $ben, $amt, $ref, $dt, $note, $actor) {
            if ($ref !== '') {
                $chk = $pdo->prepare("SELECT id FROM zakat_distributions WHERE tenant_id = ? AND voucher_ref = ? LIMIT 1");
                $chk->execute([$tid, $ref]);
                if ($chk->fetchColumn()) throw new RuntimeException('حظر تكرار سند الصرف: رقم السند (' . $ref . ') مسجل مسبقاً!');
            }
            $st = $pdo->prepare("INSERT INTO zakat_distributions (tenant_id, entry_kind, masraf_code, beneficiary_name, amount_sdg, voucher_ref, disburse_date, notes, created_by)
                VALUES (?, 'zakat', ?, ?, ?, ?, ?, ?, ?)");
            $st->execute([$tid, $masraf, $ben, $amt, $ref, $dt, $note, $actor]);
            $newId = (int)$pdo->lastInsertId();
            agSealEvent($pdo, $tid, 'zakat', 'ZAKAT_DISBURSED', 'info', $actor, ['id' => $newId, 'masraf' => $masraf, 'beneficiary' => $ben], $amt);
            return $newId;
        });

        $resp = ['success' => true, 'distribution_id' => $id, 'data' => zkComputeLive($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'zakat', $txUuid, $resp);
        zkJson($resp);
    }

    if ($action === 'close_hawl_cycle') {
        $pin = trim((string)($body['manager_pin'] ?? ''));
        $pinCheck = agVerifyManagerPin($pdo, $tid, $pin);
        if (empty($pinCheck['valid'])) {
            agSealEvent($pdo, $tid, 'zakat', 'UNAUTHORIZED_CYCLE_CLOSE', 'critical', $actor, ['reason' => 'Invalid Manager PIN'], 0);
            zkJson(['success' => false, 'error' => 'حظر حوكمة: اعتماد وإقفال حول الزكاة يتطلب رمز المدير (Manager PIN) الصحيح!'], 403);
        }

        $live = zkComputeLive($pdo, $tid);
        $label = trim((string)($body['cycle_label'] ?? $live['settings']['hawl_hijri_label'] ?: ('حول ' . date('Y'))));

        $cid = agRunAtomic($pdo, function() use ($pdo, $tid, $label, $live, $actor) {
            $dup = $pdo->prepare("SELECT id FROM zakat_cycles WHERE tenant_id = ? AND cycle_label = ? AND status = 'closed' LIMIT 1 FOR UPDATE");
            $dup->execute([$tid, $label]);
            if ($dup->fetchColumn()) throw new RuntimeException('حظر إقفال مزدوج: هذا الحول (' . $label . ') مقفل وموثق بالفعل!');

            $st = $pdo->prepare("INSERT INTO zakat_cycles (tenant_id, cycle_label, calendar_mode, nisab_standard, nisab_value_sdg, wealth_base_sdg, wealth_zakat_sdg, agri_zakat_sdg, livestock_zakat_sdg, total_zakat_due_sdg, purification_due_sdg, snapshot_json, status, closed_at, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'closed', NOW(), ?)");
            $st->execute([
                $tid,
                $label,
                $live['settings']['calendar_mode'],
                $live['nisab']['standard'],
                $live['nisab']['active_nisab_sdg'],
                $live['wealth_breakdown']['net_zakat_base_sdg'],
                $live['wealth_breakdown']['wealth_zakat_due_sdg'],
                $live['agriculture']['total_zakat_sdg'],
                $live['livestock']['total_zakat_sdg'],
                $live['summary']['total_zakat_due_sdg'],
                $live['summary']['purification_remaining_sdg'],
                json_encode($live, JSON_UNESCAPED_UNICODE),
                $actor
            ]);
            $newId = (int)$pdo->lastInsertId();
            // Advance next_hawl_date by 354 days (Hijri) or 365 days (Gregorian)
            $stepDays = ($live['settings']['calendar_mode'] === 'gregorian') ? '+365 days' : '+354 days';
            $nextDate = date('Y-m-d', strtotime($stepDays));
            $pdo->prepare("UPDATE zakat_settings SET next_hawl_date = ? WHERE tenant_id = ?")->execute([$nextDate, $tid]);
            agSealEvent($pdo, $tid, 'zakat', 'HAWL_CYCLE_CLOSED', 'critical', $actor, ['cycle_id' => $newId, 'label' => $label, 'total_zakat' => $live['summary']['total_zakat_due_sdg']], $live['summary']['total_zakat_due_sdg']);
            return $newId;
        });

        $resp = ['success' => true, 'cycle_id' => $cid, 'data' => zkComputeLive($pdo, $tid)];
        if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'zakat', $txUuid, $resp);
        zkJson($resp);
    }

    zkJson(['success' => false, 'error' => 'إجراء غير معروف: ' . $action], 400);

} catch (Throwable $e) {
    zkJson(['success' => false, 'error' => $e->getMessage()], 400);
}
