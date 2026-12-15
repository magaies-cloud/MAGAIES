<?php
// Alarm engine library: shared by alarm.php (UI) and api/cron/alerts_engine.php (24/7 scheduler)
if (defined('MAGAIES_ALARM_ENGINE_LIB')) return;
define('MAGAIES_ALARM_ENGINE_LIB', 1);

function resolveAlarmItemStock(array $item): float {
    if (isset($item['stock']) && is_array($item['stock'])) {
        $sum = 0.0;
        foreach ($item['stock'] as $whKey => $whVal) {
            if ((string)$whKey === 'PENDING_RECEIPT') continue;
            $sum += (float)$whVal;
        }
        return $sum;
    }
    if (isset($item['currentStock']) && is_numeric($item['currentStock'])) return (float)$item['currentStock'];
    if (isset($item['stock']) && is_numeric($item['stock'])) return (float)$item['stock'];
    if (isset($item['stockQuantity']) && is_numeric($item['stockQuantity'])) return (float)$item['stockQuantity'];
    if (isset($item['quantity']) && is_numeric($item['quantity'])) return (float)$item['quantity'];
    if (isset($item['qty']) && is_numeric($item['qty'])) return (float)$item['qty'];
    return 0.0;
}

require_once __DIR__ . '/alarm_engine_extended.php';

function runAlertEngine($pdo) {
    global $GLOBAL_TENANT_ID;
    try {
        // Refresh engine-computed live rule alerts across all pillars (core 21 + extended 67 + gov25 = 113/113)
        $engineKeys = array_values(array_unique(array_merge([
            'sales_credit_limit_exceeded', 'credit_debt_concentration_risk',
            'fin_negative_cash_balance', 'fin_min_liquidity_threshold', 'fin_bounced_cheques', 'fin_overdue_checks', 'fin_duplicate_transfer_no',
            'master_selling_below_cost', 'sales_below_cost',
            'sales_negative_stock', 'inv_critical_zero_stock', 'inv_low_stock', 'inv_overstock_capacity', 'inv_expiring_soon',
            'pur_three_way_matching_mismatch', 'pur_price_hike_alert',
            'sec_missed_db_backup', 'sec_unbalanced_entries',
            'inv_ai_deadstock_capital_freeze', 'inv_ai_anomaly_fast_surge'
        ], getAllExtendedEngineRuleKeys())));
        $ph = implode(',', array_fill(0, count($engineKeys), '?'));
        $pdo->prepare("DELETE FROM alert_logs WHERE tenant_id = ? AND rule_key IN ($ph)")->execute(array_merge([$GLOBAL_TENANT_ID], $engineKeys));
        $insLog = $pdo->prepare("INSERT INTO alert_logs (tenant_id, rule_key, severity, message, screen_file) VALUES (?, ?, ?, ?, ?)");

        $stmtSet = $pdo->prepare("SELECT rule_key, is_enabled, warning_threshold, critical_threshold FROM alert_settings WHERE is_enabled = 1 AND tenant_id = ?");
        $stmtSet->execute([$GLOBAL_TENANT_ID]);
        $settings = [];
        while ($row = $stmtSet->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['rule_key']] = $row;
        }

        // 1. الائتمان للعملاء: فحص تجاوز الحد الائتماني وتركز الديون
        if (isset($settings['sales_credit_limit_exceeded']) || isset($settings['credit_debt_concentration_risk'])) {
            try {
                $warnPct = isset($settings['sales_credit_limit_exceeded']) ? (float)$settings['sales_credit_limit_exceeded']['warning_threshold'] : 80;
                $critPct = isset($settings['sales_credit_limit_exceeded']) ? (float)$settings['sales_credit_limit_exceeded']['critical_threshold'] : 100;
                $stmt = $pdo->prepare("SELECT data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stmt->execute([$GLOBAL_TENANT_ID]);
                $totalCompanyDebt = 0.0;
                $customerList = [];
                while ($row = $stmt->fetch()) {
                    $c = json_decode($row['data'], true);
                    if ($c && empty($c['deleted'])) {
                        $bal = (float)($c['currentBalance'] ?? ($c['balance'] ?? 0));
                        if ($bal > 0) $totalCompanyDebt += $bal;
                        $customerList[] = $c;
                    }
                }
                foreach ($customerList as $c) {
                    $name = $c['name'] ?? 'عميل غير معروف';
                    $bal = (float)($c['currentBalance'] ?? ($c['balance'] ?? 0));
                    $limit = (float)($c['creditLimit'] ?? ($c['credit_limit'] ?? 0));
                    if ($limit > 0 && isset($settings['sales_credit_limit_exceeded'])) {
                        $pct = ($bal / $limit) * 100;
                        if ($pct >= $critPct) {
                            $insLog->execute([$GLOBAL_TENANT_ID, 'sales_credit_limit_exceeded', 'RED', "🚨 خطر ائتماني حرج! العميل [{$name}] تجاوز الحد الائتماني بنسبة " . round($pct) . "% (الرصيد: " . number_format($bal, 2) . " / الحد: " . number_format($limit, 2) . ")", 'direct-sales.php']);
                        } elseif ($pct >= $warnPct) {
                            $insLog->execute([$GLOBAL_TENANT_ID, 'sales_credit_limit_exceeded', 'YELLOW', "⚠️ تنبيه ائتماني! العميل [{$name}] اقترب من سقف الائتمان المسموح بنسبة " . round($pct) . "% (الرصيد: " . number_format($bal, 2) . ")", 'direct-sales.php']);
                        }
                    }
                    if ($totalCompanyDebt > 0 && isset($settings['credit_debt_concentration_risk'])) {
                        $concPct = ($bal / $totalCompanyDebt) * 100;
                        $concCrit = (float)($settings['credit_debt_concentration_risk']['critical_threshold'] ?: 35);
                        if ($concPct >= $concCrit && $bal > 50000) {
                            $insLog->execute([$GLOBAL_TENANT_ID, 'credit_debt_concentration_risk', 'YELLOW', "⚠️ تركز مديونية عالي! العميل [{$name}] يستحوذ على " . round($concPct) . "% من إجمالي مديونيات المنشأة (مبلغ: " . number_format($bal, 2) . ")!", 'customer_exposure.php']);
                        }
                    }
                }
            } catch (Exception $ex) {}
        }

        // 2. الخزن والسيولة: فحص الرصيد السالب + السيولة المنخفضة الإجمالية
        if (isset($settings['fin_negative_cash_balance']) || isset($settings['fin_min_liquidity_threshold'])) {
            try {
                $totalLiquidity = 0.0;
                $activeCashAccs = 0;
                foreach (['safes' => 'خزينة', 'banks' => 'بنك'] as $tbl => $lbl) {
                    $stmt = $pdo->prepare("SELECT data FROM `$tbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                    $stmt->execute([$GLOBAL_TENANT_ID]);
                    while ($row = $stmt->fetch()) {
                        $acc = json_decode($row['data'], true);
                        if ($acc && empty($acc['deleted']) && empty($acc['isInactive'])) {
                            $activeCashAccs++;
                            $name = $acc['name'] ?? $lbl;
                            $bal = (float)($acc['currentBalance'] ?? ($acc['balance'] ?? 0));
                            $totalLiquidity += $bal;
                            if ($bal < 0 && isset($settings['fin_negative_cash_balance'])) {
                                $insLog->execute([$GLOBAL_TENANT_ID, 'fin_negative_cash_balance', 'RED', "🚨 عجز نقدي حرج! رصيد {$lbl} [{$name}] أصبح سالباً بمبلغ (" . number_format($bal, 2) . ")!", 'single-cash-payment.php']);
                            }
                        }
                    }
                }
                if ($activeCashAccs > 0 && isset($settings['fin_min_liquidity_threshold'])) {
                    $liqWarn = (float)($settings['fin_min_liquidity_threshold']['warning_threshold'] ?? 0);
                    $liqCrit = (float)($settings['fin_min_liquidity_threshold']['critical_threshold'] ?? 0);
                    if ($liqCrit > 0 && $totalLiquidity <= $liqCrit) {
                        $insLog->execute([$GLOBAL_TENANT_ID, 'fin_min_liquidity_threshold', 'RED', "🚨 إنذار سيولة حرجة! إجمالي السيولة المتاحة بالخزن والبنوك (" . number_format($totalLiquidity, 2) . ") هبط تحت الحد الحرج (" . number_format($liqCrit, 2) . ").", 'vouchers-hub.php']);
                    } elseif ($liqWarn > 0 && $totalLiquidity <= $liqWarn) {
                        $insLog->execute([$GLOBAL_TENANT_ID, 'fin_min_liquidity_threshold', 'YELLOW', "⚠️ تنبيه انخفاض سيولة! إجمالي السيولة المتاحة (" . number_format($totalLiquidity, 2) . ") اقترب من الحد الأدنى (" . number_format($liqWarn, 2) . ").", 'vouchers-hub.php']);
                    }
                }
            } catch (Exception $ex) {}
        }

        // 3. المخازن والأصناف (جمع مصفوفة stock باستثناء PENDING_RECEIPT + قرب انتهاء الصلاحية خلال 30 يوماً)
        $itemsIndexById = [];
        $itemsIndexByName = [];
        $activeItemsForAi = [];
        try {
            $lowWarn = isset($settings['inv_low_stock']) ? (float)$settings['inv_low_stock']['warning_threshold'] : 10;
            $lowCrit = isset($settings['inv_low_stock']) ? (float)$settings['inv_low_stock']['critical_threshold'] : 5;
            $overCrit = isset($settings['inv_overstock_capacity']) ? (float)$settings['inv_overstock_capacity']['critical_threshold'] : 500;
            $expWarnDays = isset($settings['inv_expiring_soon']) && (float)$settings['inv_expiring_soon']['warning_threshold'] > 0 ? (int)$settings['inv_expiring_soon']['warning_threshold'] : 60;
            $expCritDays = isset($settings['inv_expiring_soon']) && (float)$settings['inv_expiring_soon']['critical_threshold'] > 0 ? (int)$settings['inv_expiring_soon']['critical_threshold'] : 30;
            $todayTs = strtotime(date('Y-m-d'));

            $stmt = $pdo->prepare("SELECT data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $stmt->execute([$GLOBAL_TENANT_ID]);
            while ($row = $stmt->fetch()) {
                $item = json_decode($row['data'], true);
                if (!$item || !empty($item['deleted'])) continue;
                $name = trim((string)($item['name'] ?? 'صنف'));
                $itemId = trim((string)($item['id'] ?? ''));
                $stock = resolveAlarmItemStock($item);
                $cost = (float)($item['costPrice'] ?? ($item['avgCost'] ?? ($item['purchasePrice'] ?? ($item['cost'] ?? 0))));
                $sellPrice = (float)($item['sellingPrice'] ?? ($item['sellPrice'] ?? ($item['price'] ?? 0)));
                $minStock = (float)($item['minStock'] ?? ($item['reorderLevel'] ?? $lowWarn));

                $itemMeta = ['id' => $itemId, 'name' => $name, 'stock' => $stock, 'cost' => $cost, 'sell' => $sellPrice];
                if ($itemId !== '') $itemsIndexById[strtolower($itemId)] = $itemMeta;
                if ($name !== '') $itemsIndexByName[mb_strtolower($name, 'UTF-8')] = $itemMeta;
                $activeItemsForAi[] = $itemMeta;

                if ($cost > 0 && $sellPrice > 0 && $sellPrice < $cost && isset($settings['master_selling_below_cost'])) {
                    $insLog->execute([$GLOBAL_TENANT_ID, 'master_selling_below_cost', 'YELLOW', "⚠️ خلل تسعير بالبيانات الأساسية! الصنف [{$name}] سعر بيعه الافتراضي ({$sellPrice}) أقل من سعر التكلفة ({$cost})!", 'master-data.php']);
                }
                if ($stock < -0.0001 && (isset($settings['sales_negative_stock']) || isset($settings['inv_negative_stock_balance']))) {
                    $insLog->execute([$GLOBAL_TENANT_ID, 'sales_negative_stock', 'RED', "🚨 رصيد مخزني سالب! الصنف [{$name}] رصيده سالب ({$stock} وحدة) في المستودع ويجب تسوية الجرد فوراً!", 'inventory-report.php']);
                } elseif (abs($stock) < 0.0001 && isset($settings['inv_critical_zero_stock'])) {
                    $insLog->execute([$GLOBAL_TENANT_ID, 'inv_critical_zero_stock', 'RED', "🚨 نفاد مخزون كامل! الصنف [{$name}] رصيده الحالي بالمخزن صفر (0 وحدة).", 'inventory-report.php']);
                } elseif ($stock <= $lowCrit && $stock > 0 && isset($settings['inv_low_stock'])) {
                    $insLog->execute([$GLOBAL_TENANT_ID, 'inv_low_stock', 'RED', "🚨 خطر نفاد وشيك! الصنف [{$name}] وصل لمستوى حرج جداً (المتبقي: {$stock} وحدة).", 'inventory-report.php']);
                } elseif ($stock <= $minStock && $stock > 0 && isset($settings['inv_low_stock'])) {
                    $insLog->execute([$GLOBAL_TENANT_ID, 'inv_low_stock', 'YELLOW', "⚠️ حد إعادة الطلب! الصنف [{$name}] وصل لحد الطلب الأدنى (المتبقي: {$stock} وحدة).", 'inventory-report.php']);
                } elseif ($stock >= $overCrit && isset($settings['inv_overstock_capacity'])) {
                    $insLog->execute([$GLOBAL_TENANT_ID, 'inv_overstock_capacity', 'YELLOW', "⚠️ تكدس وتجاوز الحد الأعلى! الصنف [{$name}] رصيده ({$stock} وحدة) يتجاوز سقف التخزين الآمن ({$overCrit} وحدة).", 'smart_inventory_report.php']);
                }

                // فحص قرب انتهاء الصلاحية (expiryDate خلال 30 يوماً)
                if (isset($settings['inv_expiring_soon']) && $stock > 0) {
                    $expRaw = trim((string)($item['expiryDate'] ?? ($item['expiry_date'] ?? ($item['expDate'] ?? ''))));
                    if ($expRaw !== '' && ($expTs = strtotime(substr($expRaw, 0, 10))) !== false) {
                        $daysLeft = (int)floor(($expTs - $todayTs) / 86400);
                        if ($daysLeft <= $expCritDays) {
                            $lblExp = $daysLeft < 0 ? ("منتهي الصلاحية منذ " . abs($daysLeft) . " يوم") : ("تنتهي صلاحيته خلال {$daysLeft} يوم");
                            $insLog->execute([$GLOBAL_TENANT_ID, 'inv_expiring_soon', 'RED', "🚨 إنذار صلاحية حرج! الصنف [{$name}] (رصيد {$stock}) {$lblExp} (التاريخ: " . substr($expRaw, 0, 10) . ").", 'inventory-report.php']);
                        } elseif ($daysLeft <= $expWarnDays) {
                            $insLog->execute([$GLOBAL_TENANT_ID, 'inv_expiring_soon', 'YELLOW', "⚠️ تنبيه صلاحية! الصنف [{$name}] (رصيد {$stock}) تنتهي صلاحيته خلال {$daysLeft} يوم (التاريخ: " . substr($expRaw, 0, 10) . ").", 'inventory-report.php']);
                        }
                    }
                }
            }
        } catch (Exception $ex) {}

        // 4. المبيعات والأسعار (البيع تحت التكلفة) + تغذية محرك AI للتنبؤ (آخر 30 يوماً مقابل الـ 30 يوماً السابقة)
        $soldLast30 = [];
        $soldPrev30 = [];
        $lastSoldTsByKey = [];
        $nowTs = time();
        $ts30Ago = $nowTs - (30 * 86400);
        $ts60Ago = $nowTs - (60 * 86400);
        try {
            $sStmt = $pdo->prepare("SELECT data, created_at FROM sales_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 400");
            $sStmt->execute([$GLOBAL_TENANT_ID]);
            $belowCostAlerted = 0;
            while ($row = $sStmt->fetch(PDO::FETCH_ASSOC)) {
                $inv = json_decode($row['data'], true);
                if (!$inv || !empty($inv['deleted'])) continue;
                $stLow = strtolower((string)($inv['status'] ?? ''));
                if (in_array($stLow, ['draft', 'proforma', 'cancelled', 'void'], true)) continue;
                $invNo = (string)($inv['invoiceNo'] ?? ($inv['number'] ?? ($inv['id'] ?? '---')));
                $invDateStr = substr((string)($inv['date'] ?? ($inv['invoiceDate'] ?? ($row['created_at'] ?? ''))), 0, 10);
                $invTs = $invDateStr !== '' ? (strtotime($invDateStr) ?: $nowTs) : $nowTs;
                $lines = is_array($inv['items'] ?? null) ? $inv['items'] : [];
                foreach ($lines as $ln) {
                    if (!is_array($ln)) continue;
                    $lnId = strtolower(trim((string)($ln['itemId'] ?? ($ln['id'] ?? ''))));
                    $lnName = trim((string)($ln['name'] ?? ($ln['itemName'] ?? 'صنف')));
                    $lnNameKey = mb_strtolower($lnName, 'UTF-8');
                    $qty = (float)($ln['qty'] ?? ($ln['quantity'] ?? 0));
                    $unitPrice = (float)($ln['price'] ?? ($ln['unitPrice'] ?? 0));
                    $itemRef = ($lnId !== '' && isset($itemsIndexById[$lnId])) ? $itemsIndexById[$lnId] : ($itemsIndexByName[$lnNameKey] ?? null);
                    $unitCost = (float)($ln['costPrice'] ?? ($ln['cost'] ?? ($itemRef['cost'] ?? 0)));

                    if (isset($settings['sales_below_cost']) && $unitCost > 0 && $unitPrice > 0 && $unitPrice < $unitCost && $belowCostAlerted < 12) {
                        $belowCostAlerted++;
                        $insLog->execute([$GLOBAL_TENANT_ID, 'sales_below_cost', 'RED', "🚨 بيع أقل من التكلفة! فاتورة المبيعات [#{$invNo}] باعت الصنف [{$lnName}] بسعر (" . number_format($unitPrice, 2) . ") أقل من التكلفة (" . number_format($unitCost, 2) . ").", 'direct-sales.php']);
                    }

                    $aiKey = $lnId !== '' ? ('id:' . $lnId) : ('nm:' . $lnNameKey);
                    if ($qty > 0) {
                        if (!isset($lastSoldTsByKey[$aiKey]) || $invTs > $lastSoldTsByKey[$aiKey]) {
                            $lastSoldTsByKey[$aiKey] = $invTs;
                        }
                        if ($invTs >= $ts30Ago) {
                            $soldLast30[$aiKey] = ($soldLast30[$aiKey] ?? 0.0) + $qty;
                        } elseif ($invTs >= $ts60Ago) {
                            $soldPrev30[$aiKey] = ($soldPrev30[$aiKey] ?? 0.0) + $qty;
                        }
                    }
                }
            }
        } catch (Exception $ex) {}

        // 5. المشتريات والمطابقة (فواتير PENDING_RECEIPT بانتظار GRN + قفزة سعر شراء > 15%)
        if (isset($settings['pur_three_way_matching_mismatch']) || isset($settings['pur_price_hike_alert'])) {
            try {
                $hikePctLimit = isset($settings['pur_price_hike_alert']) && (float)$settings['pur_price_hike_alert']['warning_threshold'] > 0
                    ? (float)$settings['pur_price_hike_alert']['warning_threshold'] : 15.0;
                $pendingGrnCount = 0;
                $hikeAlerts = 0;
                $seenPurItemPrice = [];
                $pStmt = $pdo->prepare("SELECT data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT 300");
                $pStmt->execute([$GLOBAL_TENANT_ID]);
                while ($row = $pStmt->fetch(PDO::FETCH_ASSOC)) {
                    $p = json_decode($row['data'], true);
                    if (!$p || !empty($p['deleted']) || !empty($p['isGRN']) || !empty($p['isReturn'])) continue;
                    $pStatus = strtoupper(trim((string)($p['status'] ?? '')));
                    if (in_array($pStatus, ['DRAFT', 'PROFORMA', 'CANCELLED'], true)) continue;
                    if ($pStatus === 'PENDING_RECEIPT') {
                        $pendingGrnCount++;
                    }
                    if (isset($settings['pur_price_hike_alert']) && $hikeAlerts < 10 && !empty($p['items']) && is_array($p['items'])) {
                        $pNo = (string)($p['invoiceNo'] ?? ($p['number'] ?? ($p['id'] ?? '---')));
                        foreach ($p['items'] as $ln) {
                            if (!is_array($ln)) continue;
                            $pKey = strtolower(trim((string)($ln['itemId'] ?? ($ln['name'] ?? ''))));
                            $pName = trim((string)($ln['name'] ?? ($ln['itemName'] ?? 'صنف')));
                            $pPrice = (float)($ln['price'] ?? ($ln['unitPrice'] ?? ($ln['costPrice'] ?? 0)));
                            if ($pKey === '' || $pPrice <= 0) continue;
                            if (!isset($seenPurItemPrice[$pKey])) {
                                $seenPurItemPrice[$pKey] = ['latest' => $pPrice, 'invNo' => $pNo, 'name' => $pName, 'checked' => false];
                                // Also compare against master cost if available
                                $refCost = $itemsIndexById[$pKey]['cost'] ?? ($itemsIndexByName[mb_strtolower($pName, 'UTF-8')]['cost'] ?? 0);
                                if ($refCost > 0 && $pPrice > $refCost * (1 + ($hikePctLimit / 100))) {
                                    $pctUp = round((($pPrice - $refCost) / $refCost) * 100, 1);
                                    $seenPurItemPrice[$pKey]['checked'] = true;
                                    $hikeAlerts++;
                                    $insLog->execute([$GLOBAL_TENANT_ID, 'pur_price_hike_alert', ($pctUp >= 30 ? 'RED' : 'YELLOW'), "📈 قفزة سعر شراء (+{$pctUp}%)! الصنف [{$pName}] في فاتورة الشراء [#{$pNo}] بسعر (" . number_format($pPrice, 2) . ") مقابل التكلفة المرجعية (" . number_format($refCost, 2) . ").", 'purchase.php']);
                                }
                            } elseif (!$seenPurItemPrice[$pKey]['checked']) {
                                $latestP = $seenPurItemPrice[$pKey]['latest'];
                                $seenPurItemPrice[$pKey]['checked'] = true;
                                if ($latestP > $pPrice * (1 + ($hikePctLimit / 100))) {
                                    $pctUp = round((($latestP - $pPrice) / $pPrice) * 100, 1);
                                    $hikeAlerts++;
                                    $insLog->execute([$GLOBAL_TENANT_ID, 'pur_price_hike_alert', ($pctUp >= 30 ? 'RED' : 'YELLOW'), "📈 قفزة سعر شراء (+{$pctUp}%)! الصنف [{$seenPurItemPrice[$pKey]['name']}] ارتفع في فاتورة [#{$seenPurItemPrice[$pKey]['invNo']}] إلى (" . number_format($latestP, 2) . ") مقارنة بالشراء السابق (" . number_format($pPrice, 2) . ").", 'purchase.php']);
                                }
                            }
                        }
                    }
                }
                if ($pendingGrnCount > 0 && isset($settings['pur_three_way_matching_mismatch'])) {
                    $insLog->execute([$GLOBAL_TENANT_ID, 'pur_three_way_matching_mismatch', 'YELLOW', "🚛 مطابقة المشتريات (GRN): يوجد ({$pendingGrnCount}) فاتورة مشتريات بحالة PENDING_RECEIPT لم تُستلم مخزنياً بعد.", 'smart-logistics.php?mode=purchases']);
                }
            } catch (Exception $ex) {}
        }

        // 6. الشيكات المتأخرة والمرتدة + تكرار أرقام التحويلات البنكية
        if (isset($settings['fin_overdue_checks']) || isset($settings['fin_bounced_cheques'])) {
            try {
                $stmt = $pdo->prepare("SELECT data FROM `checks` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $stmt->execute([$GLOBAL_TENANT_ID]);
                while ($row = $stmt->fetch()) {
                    $ch = json_decode($row['data'], true);
                    if ($ch && empty($ch['deleted'])) {
                        $no = $ch['checkNo'] ?? ($ch['no'] ?? '---');
                        $amt = (float)($ch['amount'] ?? 0);
                        $rawSt = trim((string)($ch['status'] ?? ''));
                        $status = strtoupper($rawSt);
                        $isBounced = in_array($status, ['BOUNCED', 'REJECTED', 'RETURNED'], true) || in_array($rawSt, ['مرتجع', 'مرتد', 'مرفوض'], true);
                        $isPending = in_array($status, ['PENDING', 'IN_SAFE', 'UNDER_COLLECTION'], true) || in_array($rawSt, ['في الخزينة', 'في الخزنة', 'تحت التحصيل', 'برسم التحصيل'], true);
                        if ($isBounced && isset($settings['fin_bounced_cheques'])) {
                            $insLog->execute([$GLOBAL_TENANT_ID, 'fin_bounced_cheques', 'RED', "🚨 شيك مرتد! الشيك رقم [{$no}] بمبلغ (" . number_format($amt, 2) . ") تم رفضه من البنك!", 'checks-cycle.php']);
                        } elseif ($isPending && isset($settings['fin_overdue_checks'])) {
                            $due = $ch['dueDate'] ?? ($ch['due_date'] ?? '');
                            if ($due && $due < date('Y-m-d')) {
                                $insLog->execute([$GLOBAL_TENANT_ID, 'fin_overdue_checks', 'YELLOW', "⚠️ شيك متأخر! الشيك رقم [{$no}] بمبلغ (" . number_format($amt, 2) . ") تجاوز تاريخ استحقاقه ({$due}).", 'checks-cycle.php']);
                            }
                        }
                    }
                }
            } catch (Exception $ex) {}
        }

        if (isset($settings['fin_duplicate_transfer_no'])) {
            try {
                $transferMap = [];
                foreach (['single_payments', 'single_receipts', 'receipts', 'payments'] as $vTbl) {
                    try {
                        $stmt = $pdo->prepare("SELECT data FROM `$vTbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                        $stmt->execute([$GLOBAL_TENANT_ID]);
                        while ($row = $stmt->fetch()) {
                            $v = json_decode($row['data'], true);
                            if (!$v || !empty($v['deleted'])) continue;
                            $transfers = $v['bankTransfers'] ?? ($v['transfers'] ?? []);
                            if (empty($transfers) && !empty($v['mobileTransferNo'])) $transfers = [['transferNo' => $v['mobileTransferNo']]];
                            if (empty($transfers) && !empty($v['transferNo'])) $transfers = [['transferNo' => $v['transferNo']]];
                            foreach ($transfers as $tr) {
                                $tNo = trim((string)($tr['transferNo'] ?? ''));
                                if ($tNo !== '' && $tNo !== '0' && strlen($tNo) >= 5) $transferMap[$tNo] = ($transferMap[$tNo] ?? 0) + 1;
                            }
                        }
                    } catch (Throwable $tEx) {}
                }
                foreach ($transferMap as $tNo => $cnt) {
                    if ($cnt > 1) {
                        $insLog->execute([$GLOBAL_TENANT_ID, 'fin_duplicate_transfer_no', 'RED', "🚨 تكرار رقم مستند مالي! رقم التحويلة البنكية [{$tNo}] مكرر في ({$cnt}) سندات مختلفة!", 'single-cash-payment.php']);
                    }
                }
            } catch (Exception $ex) {}
        }

        // 7. الأمان والرقابة: فحص النسخ الاحتياطي (مخصص للمنشأة الرئيسية 12 فقط لمنع التنبيهات الوهمية للمنشآت الجديدة) + قيود اليومية غير المتوازنة
        if (isset($settings['sec_missed_db_backup']) && (int)$GLOBAL_TENANT_ID === 12) {
            $backupDir = __DIR__ . '/backups';
            $hasRecentBackup = false;
            if (is_dir($backupDir)) {
                $files = glob($backupDir . '/*.sql');
                if (!empty($files)) {
                    $latest = max(array_map('filemtime', $files));
                    if ((time() - $latest) <= 86400) $hasRecentBackup = true;
                }
            }
            if (!$hasRecentBackup) {
                $insLog->execute([$GLOBAL_TENANT_ID, 'sec_missed_db_backup', 'RED', "🚨 تنبيه أمان حرج! لم يتم إنشاء نسخة احتياطية لقاعدة البيانات خلال آخر 24 ساعة.", 'settings.php']);
            }
        }
        if (isset($settings['sec_unbalanced_entries'])) {
            try {
                $jvStmt = $pdo->prepare("SELECT data FROM journal_vouchers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 300");
                $jvStmt->execute([$GLOBAL_TENANT_ID]);
                $unbalCnt = 0;
                while ($row = $jvStmt->fetch(PDO::FETCH_ASSOC)) {
                    $jv = json_decode($row['data'], true);
                    if (!$jv || !empty($jv['deleted'])) continue;
                    $d = (float)($jv['totalDebit'] ?? ($jv['debit'] ?? 0));
                    $c = (float)($jv['totalCredit'] ?? ($jv['credit'] ?? 0));
                    if (abs($d - $c) > 0.05) $unbalCnt++;
                }
                if ($unbalCnt > 0) {
                    $insLog->execute([$GLOBAL_TENANT_ID, 'sec_unbalanced_entries', 'RED', "🚨 خلل توازن محاسبي! يوجد ({$unbalCnt}) قيد يومية غير متوازن بين المدين والدائن.", 'journal.php']);
                }
            } catch (Throwable $ex) {}
        }

        // 8. التنبؤ بالمخاطر بالذكاء الاصطناعي (ركود مخزون + تسارع سحب خلال آخر 30 يوماً فعلياً)
        if (isset($settings['inv_ai_deadstock_capital_freeze']) || isset($settings['inv_ai_anomaly_fast_surge'])) {
            $surgeWarnPct = isset($settings['inv_ai_anomaly_fast_surge']) && (float)$settings['inv_ai_anomaly_fast_surge']['warning_threshold'] > 0
                ? (float)$settings['inv_ai_anomaly_fast_surge']['warning_threshold'] : 150.0;
            $deadstockCount = 0;
            $deadstockCapital = 0.0;
            $surgeCount = 0;
            foreach ($activeItemsForAi as $it) {
                $kId = $it['id'] !== '' ? ('id:' . strtolower($it['id'])) : '';
                $kNm = 'nm:' . mb_strtolower($it['name'], 'UTF-8');
                $q30 = ($kId !== '' && isset($soldLast30[$kId])) ? $soldLast30[$kId] : ($soldLast30[$kNm] ?? 0.0);
                $qPrev = ($kId !== '' && isset($soldPrev30[$kId])) ? $soldPrev30[$kId] : ($soldPrev30[$kNm] ?? 0.0);

                if (isset($settings['inv_ai_deadstock_capital_freeze']) && $it['stock'] > 0 && $q30 <= 0.0001 && $qPrev <= 0.0001) {
                    $deadstockCount++;
                    $deadstockCapital += ($it['stock'] * max(0, $it['cost']));
                }
                if (isset($settings['inv_ai_anomaly_fast_surge']) && $q30 > 0) {
                    $isSurge = ($qPrev > 0 && (($q30 / $qPrev) * 100) >= $surgeWarnPct);
                    $dailyRate = $q30 / 30.0;
                    // إصلاح: الصنف النافد (رصيد صفر أو سالب) مع وجود طلب هو الأكثر إلحاحاً وليس 999 يوماً
                    $daysCover = ($it['stock'] > 0) ? ($it['stock'] / $dailyRate) : 0;
                    if (($isSurge || $daysCover <= 7) && $surgeCount < 6) {
                        $surgeCount++;
                        $surgeDetail = $isSurge
                            ? ("تسارع سحب بنسبة " . round(($q30 / $qPrev) * 100) . "% آخر 30 يوماً")
                            : ($it['stock'] > 0 ? ("الرصيد يكفي " . max(1, (int)round($daysCover)) . " أيام فقط بمعدل السحب الحالي") : "الصنف نافد مع وجود طلب مستمر");
                        // اقتراح كمية إعادة الطلب: تغطية 30 يوماً + 7 أيام مخزون أمان بمعدل السحب الفعلي
                        $reorderQty = (int)max(0, ceil($dailyRate * 37 - max(0, (float)$it['stock'])));
                        $reorderTxt = $reorderQty > 0 ? " | 📦 الكمية المقترحة للطلب: {$reorderQty} (تغطية 30 يوماً + 7 أيام أمان)" : '';
                        $insLog->execute([$GLOBAL_TENANT_ID, 'inv_ai_anomaly_fast_surge', ($daysCover <= 5 ? 'RED' : 'YELLOW'), "🚀 تنبؤ AI بسحب متسارع! الصنف [{$it['name']}] — {$surgeDetail} (سحب 30 يوم: {$q30} | المتاح: {$it['stock']}){$reorderTxt}.", 'smart_inventory_report.php']);
                    }
                }
            }
            if ($deadstockCount > 0 && isset($settings['inv_ai_deadstock_capital_freeze'])) {
                $capTxt = $deadstockCapital > 0 ? (" برأس مال مجمد يُقدر بـ " . number_format($deadstockCapital, 0)) : "";
                $insLog->execute([$GLOBAL_TENANT_ID, 'inv_ai_deadstock_capital_freeze', 'YELLOW', "🧊 تنبؤ AI بركود مخزني: يوجد ({$deadstockCount}) صنف راكد بلا حركة بيع خلال آخر 60 يوماً{$capTxt}.", 'smart_inventory_report.php']);
            }
        }

        // 9. المحرك الموسّع (ربط الورديات + القواعد الـ 67 المتبقية + الـ 25 قاعدة الاستباقية للحوكمة الوقائية)
        runExtendedAlertEngine($pdo, (int)$GLOBAL_TENANT_ID, $settings, $insLog);

    } catch (Exception $e) {
        error_log("Error running alert engine: " . $e->getMessage());
    }
    try { dispatchEngineAlertsToCheckedSlots($pdo); } catch (Throwable $ignore) {}
}

// إرسال تلقائي لكل تنبيه إلى الأرقام (1-28) المحددة بعلامة صح لهذا التنبيه فقط — بدون تكرار خلال 24 ساعة
function dispatchEngineAlertsToCheckedSlots($pdo) {
    global $GLOBAL_TENANT_ID;
    $tid = intval($GLOBAL_TENANT_ID);
    if ($tid <= 0) return;
    $base = dirname(__DIR__) . '/uploads/receipts_inbox/';
    $cfgFile = is_file($base . $tid . '/manager_alerts_' . $tid . '.json') ? ($base . $tid . '/manager_alerts_' . $tid . '.json') : ($base . 'manager_alerts_' . $tid . '.json');
    $cfg = is_file($cfgFile) ? json_decode((string)@file_get_contents($cfgFile), true) : null;
    if (!is_array($cfg)) {
        try {
            $stCfg = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?) LIMIT 1");
            $stCfg->execute(['manager_alerts_' . $tid, 'erp_manager_alerts_' . $tid]);
            $rawCfg = $stCfg->fetchColumn();
            if (is_string($rawCfg) && $rawCfg !== '') $cfg = json_decode($rawCfg, true);
        } catch (Throwable $ignore) {}
    }
    if (!is_array($cfg) || empty($cfg['alertMap']) || empty($cfg['recipients'])) return;
    $phones = [];
    foreach ((array)$cfg['recipients'] as $r) {
        $s = intval($r['slot'] ?? 0); $p = preg_replace('/\D+/', '', (string)($r['phone'] ?? ''));
        if ($s >= 1 && $s <= 28 && strlen($p) >= 8) $phones[$s] = $p;
    }
    if (!$phones) return;
    $sentFile = dirname($cfgFile) . '/alert_wa_sent_' . $tid . '.json';
    $failFile = dirname($cfgFile) . '/alert_wa_fail_' . $tid . '.json';
    $sent = is_file($sentFile) ? (json_decode((string)@file_get_contents($sentFile), true) ?: []) : [];
    $fail = is_file($failFile) ? (json_decode((string)@file_get_contents($failFile), true) ?: []) : [];
    $now = time();
    foreach ($sent as $h => $ts) { if ($now - intval($ts) > 259200) unset($sent[$h]); }
    foreach ($fail as $h => $f) { if ($now - intval($f[1] ?? 0) > 86400) unset($fail[$h]); }
    $st = $pdo->prepare("SELECT rule_key, message, screen_file FROM alert_logs WHERE tenant_id = ? ORDER BY id DESC LIMIT 200");
    $st->execute([$tid]);
    $groups = []; // تجميع تنبيهات نفس القاعدة لنفس المستلم في رسالة واحدة + تتبع التسليم لكل مستلم على حدة
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $key = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)$row['rule_key']);
        $slots = array_map('intval', (array)($cfg['alertMap'][$key] ?? []));
        foreach ($slots as $s) {
            if (!isset($phones[$s])) continue;
            $h = md5($phones[$s] . '|' . $key . '|' . $row['message']);
            if (isset($sent[$h]) && $now - intval($sent[$h]) < 86400) continue;
            if (isset($fail[$h]) && intval($fail[$h][0] ?? 0) >= 6) continue; // توقف بعد 6 محاولات فاشلة خلال 24 ساعة
            $gk = $phones[$s] . '|' . $key;
            if (!isset($groups[$gk])) $groups[$gk] = ['phone' => $phones[$s], 'slot' => $s, 'rule' => $key, 'screen' => ($row['screen_file'] ?: 'alarm.php'), 'lines' => [], 'hashes' => []];
            if (count($groups[$gk]['lines']) < 15) $groups[$gk]['lines'][] = '• ' . $row['message'];
            $groups[$gk]['hashes'][] = $h;
        }
    }
    $queue = [];
    foreach ($groups as $g) {
        $g['msg'] = "🚨 *تنبيه رقابي — نظام السيطرة*\n\n" . implode("\n", $g['lines']) . "\n\n📄 الشاشة: " . $g['screen'];
        $queue[] = $g;
        if (count($queue) >= 250) break;
    }
    // الإرسال الآلي للنشرة التنفيذية اليومية في وقتها المحدد (مرة واحدة يومياً للمؤشرين على daily_exec_report)
    $dailySlots = array_map('intval', (array)($cfg['alertMap']['daily_exec_report'] ?? []));
    $dailyTime = preg_match('/^\d{2}:\d{2}$/', (string)($cfg['dailyReportTime'] ?? '')) ? (string)$cfg['dailyReportTime'] : '21:00';
    if (!empty($dailySlots) && date('H:i') >= $dailyTime) {
        $todayIso = date('Y-m-d');
        $dailyReady = [];
        foreach ($dailySlots as $ds) {
            if (!isset($phones[$ds])) continue;
            $dh = md5($phones[$ds] . '|daily_exec_report|' . $todayIso);
            if (!isset($sent[$dh])) $dailyReady[] = ['slot' => $ds, 'phone' => $phones[$ds], 'hash' => $dh];
        }
        if (!empty($dailyReady)) {
            try {
                $stD = $pdo->prepare("SELECT amount, status, voucher_no FROM inbound_bank_receipts WHERE tenant_id = ? AND (DATE(created_at) = ? OR LEFT(COALESCE(receipt_date,''),10) = ?) AND status <> 'duplicate_rejected'");
                $stD->execute([$tid, $todayIso, $todayIso]);
                $dRows = $stD->fetchAll(PDO::FETCH_ASSOC) ?: [];
                $dTot = 0.0; $dPost = 0;
                foreach ($dRows as $dr) { $dTot += (float)($dr['amount'] ?? 0); if (in_array($dr['status'] ?? '', ['verified','reconciled'], true) && !empty($dr['voucher_no'])) $dPost++; }
                $stP = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(amount),0) AS tot FROM inbound_bank_receipts WHERE tenant_id = ? AND NOT (status IN ('verified','reconciled') AND voucher_no IS NOT NULL AND voucher_no <> '') AND status <> 'duplicate_rejected'");
                $stP->execute([$tid]); $pRow = $stP->fetch(PDO::FETCH_ASSOC) ?: ['cnt' => 0, 'tot' => 0];
                $dMsg = "📊 *النشرة التنفيذية اليومية — {$todayIso}*\n━━━━━━━━━━━━━━\n💰 *إشعارات اليوم:* " . number_format($dTot, 0) . " ج.س (" . count($dRows) . " إشعار)\n✅ *المرحّل اليوم:* {$dPost} إشعار\n⏳ *المعلق للترحيل:* " . intval($pRow['cnt']) . " إشعار (" . number_format((float)$pRow['tot'], 0) . " ج.س)\n━━━━━━━━━━━━━━\n🛡️ نظام السيطرة ERP — تقرير آلي مجدول";
                foreach ($dailyReady as $drItem) {
                    $queue[] = ['phone' => $drItem['phone'], 'slot' => $drItem['slot'], 'rule' => 'daily_exec_report', 'screen' => 'alarm.php', 'msg' => $dMsg, 'hashes' => [$drItem['hash']]];
                }
            } catch (Throwable $ignore) {}
        }
    }
    if (!$queue) return;
    if (defined('MAGAIES_ALERTS_DRY_RUN')) {
        foreach ($queue as $q) { echo "  [DRY-RUN] tenant {$tid} -> slot {$q['slot']} {$q['phone']} [{$q['rule']}]: " . count($q['hashes']) . " alert(s)\n"; }
        return;
    }
    $waUid = 'wa_tenant_' . $tid;
    $logDir = $base . $tid;
    if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
    $logFile = $logDir . '/alert_wa_delivery_' . $tid . '.json';
    $sentFile = $logDir . '/alert_wa_sent_' . $tid . '.json';
    $failFile = $logDir . '/alert_wa_fail_' . $tid . '.json';
    register_shutdown_function(function () use ($queue, $waUid, $sentFile, $failFile, $logFile) {
        @ignore_user_abort(true);
        @set_time_limit(180);
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        $sent = is_file($sentFile) ? (json_decode((string)@file_get_contents($sentFile), true) ?: []) : [];
        $fail = is_file($failFile) ? (json_decode((string)@file_get_contents($failFile), true) ?: []) : [];
        $log = is_file($logFile) ? (json_decode((string)@file_get_contents($logFile), true) ?: []) : [];
        foreach ($queue as $q) {
            $err = '';
            $ok = alarmSendWhatsAppMessage($waUid, $q['phone'], $q['msg'], $err);
            foreach ($q['hashes'] as $h) {
                if ($ok) { $sent[$h] = time(); unset($fail[$h]); }
                else { $fail[$h] = [intval($fail[$h][0] ?? 0) + 1, intval($fail[$h][1] ?? time())]; }
            }
            $log[] = ['ts' => date('c'), 'slot' => $q['slot'], 'phone' => $q['phone'], 'rule' => $q['rule'], 'count' => count($q['hashes']), 'ok' => $ok, 'error' => $err];
            if (count($queue) > 1) usleep(120000);
        }
        @file_put_contents($sentFile, json_encode($sent));
        @file_put_contents($failFile, json_encode($fail));
        @file_put_contents($logFile, json_encode(array_slice($log, -300), JSON_UNESCAPED_UNICODE));
    });
}

function alarmSendWhatsAppMessage(string $waUid, string $phone, string $msg, string &$err = ''): bool {
    $digits = preg_replace('/\D+/', '', $phone);
    if (strpos($digits, '00') === 0) $digits = substr($digits, 2);
    if (strlen($digits) === 10 && $digits[0] === '0' && in_array($digits[1], ['9', '1'], true)) {
        $digits = ($digits[1] === '9') ? ('249' . substr($digits, 1)) : ('249' . substr($digits, 1));
    } elseif (strlen($digits) === 11 && strpos($digits, '01') === 0) {
        $digits = '20' . substr($digits, 1);
    } elseif (strlen($digits) === 10 && strpos($digits, '05') === 0) {
        $digits = '966' . substr($digits, 1);
    }
    $payload = json_encode(['userId' => $waUid, 'phone' => $digits ?: $phone, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    $targets = [];
    if (PHP_OS_FAMILY === 'Windows') {
        $secret = defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'SUPER_ADMIN_SECRET_2026');
        $targets[] = ['https://c.elsajana.com/api_index.php?r=wa-tenant&endpoint=send&userId=' . urlencode($waUid) . '&local_only=1', ['X-Local-Sync-Secret: ' . $secret]];
    }
    $targets[] = ['http://127.0.0.1:3001/wa/send', []];
    foreach ($targets as [$url, $extra]) {
        for ($try = 0; $try < 2; $try++) {
            if ($try > 0) usleep(400000);
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $extra),
                CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 12, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false]);
            $resp = @curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); @curl_close($ch);
            $dec = is_string($resp) ? json_decode($resp, true) : null;
            if ($code === 200 && (!empty($dec['success']) || !empty($dec['ok']))) { $err = ''; return true; }
            $errDetail = !empty($dec['details']) ? (' — ' . (string)$dec['details']) : '';
            $err = $code === 0 ? 'خدمة الواتساب غير متاحة' : ('HTTP ' . $code . ': ' . mb_substr((string)($dec['error'] ?? $dec['message'] ?? 'فشل الإرسال') . $errDetail, 0, 160));
            if ($code >= 400 && $code < 500) break;
        }
    }
    return false;
}
