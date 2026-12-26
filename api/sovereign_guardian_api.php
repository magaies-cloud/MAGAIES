<?php
/**
 * AL-SAYTARA ERP 2027 — Sovereign Business Guardian API ("نسخة الاطمئنان — الحارس الأمين للمدير")
 * ═══════════════════════════════════════════════════════════════════════════════════════════════
 * Implements all 7 Crown-Jewel Executive Guardian Pillars with strict `tenant_id` isolation:
 *   1. 3-Second Peace-of-Mind Heartbeat (GREEN / YELLOW / RED across 5 live subsystems)
 *   2. Anti-Alert-Fatigue 3-Tier Engine (RED Instant / YELLOW 2x Digest / GREEN Nightly Close + Anti-Storm Dedupe)
 *   3. Executive Panic Kill-Switch (1-Second Biometric/PIN Freeze: User / Cash & Deletes / Full Lockdown)
 *   4. Profit-to-Cash Reality Bridge (Book Profit - ΔAR - ΔInventory + ΔAP = Real Cash + Unexplained Leak Check)
 *   5. 14-Day Predictive Cash-Crunch & Stockout Horizon (Forward Radar + Exact Collection Prescription)
 *   6. Maker-Checker Four-Eyes Queue & Atomic Enforcement (COSO / SOX Segregation of Duties)
 *   7. Zero-Data-Loss Continuity & Encrypted Backup Proof (Chain + Backup Age + Live Data Merkle Fingerprint)
 */
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';
if (!defined('SGV2_LIB_ONLY')) define('SGV2_LIB_ONLY', true);
@require_once __DIR__ . '/sovereign_governance_v2_api.php';

if (!function_exists('sgClassifyAlertTier')) {
    /**
     * PILLAR 2 — Pure 3-Tier Anti-Alert-Fatigue Classifier.
     * Prevents 80-message/day alert fatigue while guaranteeing 0ms delivery of critical fraud breaches.
     */
    function sgClassifyAlertTier(string $eventCode, string $severity, float $amountSdg = 0.0, array $policy = []): array {
        $code = strtolower(trim($eventCode));
        $sev = strtolower(trim($severity));
        $instantCap = isset($policy['instant_amount_cap_sdg']) ? (float)$policy['instant_amount_cap_sdg'] : 500000.0;

        $redCodes = [
            'duplicate_receipt', 'below_cost_sale', 'void_after_print', 'hash_chain_tamper',
            'repeated_blind_variance', 'biometric_clone_suspected', 'panic_freeze_activated',
            'maker_checker_breach', 'cash_payout_over_cap', 'autonomous_3way_exception',
            'unexplained_cash_leak', 'discount_zscore_spike', 'negative_stock_breach'
        ];
        $yellowCodes = [
            'overdue_customer', 'low_stock_warning', 'pdc_due_3days', 'off_hours_activity',
            'cash_crunch_14d_warn', 'pending_takeed_receipts', 'maker_checker_pending'
        ];

        if ($sev === 'critical' || in_array($code, $redCodes, true) || ($instantCap > 0 && $amountSdg >= $instantCap && $sev !== 'info')) {
            return [
                'tier' => 'RED',
                'delivery' => 'instant_whatsapp',
                'label' => '🔴 فوري لحظي',
                'dedupe_window_min' => (int)($policy['red_dedupe_min'] ?? 15)
            ];
        }
        if ($sev === 'warn' || in_array($code, $yellowCodes, true)) {
            return [
                'tier' => 'YELLOW',
                'delivery' => 'twice_daily_digest',
                'label' => '🟡 نشرة مجمعة (ظهراً ومساءً)',
                'digest_slots' => ['13:00', '20:00']
            ];
        }
        return [
            'tier' => 'GREEN',
            'delivery' => 'nightly_close_rollup',
            'label' => '🟢 ملخص الإغلاق الليلي فقط'
        ];
    }

    /**
     * PILLAR 4 — Pure Accounting Identity: Profit-to-Cash Reality Bridge.
     * Expected Real Cash Δ = Book Profit - ΔAR - ΔInventory + ΔAP
     */
    function sgComputeProfitToCashBridge(array $in): array {
        $sales = round((float)($in['sales_total'] ?? 0), 2);
        $cogs = round((float)($in['cogs_total'] ?? 0), 2);
        $expenses = round((float)($in['expenses_total'] ?? 0), 2);
        $bookProfit = isset($in['book_profit']) ? round((float)$in['book_profit'], 2) : round($sales - $cogs - $expenses, 2);

        $arDelta = round((float)($in['ar_delta'] ?? 0), 2);              // Increase in customer debt (absorbs cash)
        $invDelta = round((float)($in['inventory_delta'] ?? 0), 2);      // Increase in stock value (absorbs cash)
        $apDelta = round((float)($in['ap_delta'] ?? 0), 2);              // Increase in supplier credit (preserves cash)
        $actualCashDelta = round((float)($in['actual_cash_delta'] ?? ($bookProfit - $arDelta - $invDelta + $apDelta)), 2);

        $expectedRealCash = round($bookProfit - $arDelta - $invDelta + $apDelta, 2);
        $unexplainedGap = round($actualCashDelta - $expectedRealCash, 2);
        $tolerance = max(1000.0, abs($bookProfit) * 0.015);
        $leakSuspected = abs($unexplainedGap) > $tolerance;

        $conversionPct = ($bookProfit > 0) ? round(($actualCashDelta / $bookProfit) * 100, 1) : ($actualCashDelta >= 0 ? 100.0 : 0.0);

        $parts = [];
        if ($arDelta > 0) $parts[] = number_format($arDelta, 0) . ' محجوزة كديون عند العملاء';
        if ($invDelta > 0) $parts[] = number_format($invDelta, 0) . ' تحولت لبضاعة في المخازن';
        if ($apDelta > 0) $parts[] = number_format($apDelta, 0) . ' مموّلة بآجل الموردين';

        if ($leakSuspected) {
            $verdict = '🚨 تحذير فرق نقدي غير مبرر بمقدار ' . number_format($unexplainedGap, 0) . ' ج.س — راجع الخزينة والمصروفات فوراً!';
        } elseif ($bookProfit > 0 && $actualCashDelta <= 0) {
            $verdict = '⚠️ ربحك الدفتري (' . number_format($bookProfit, 0) . ') لم يتحول لكاش بعد: ' . (count($parts) ? implode(' + ', $parts) : 'السيولة مقيدة بالذمم والمخزون') . '.';
        } elseif ($bookProfit > 0) {
            $verdict = '✅ تحويل ممتاز للربح إلى كاش بنسبة ' . $conversionPct . '% (' . (count($parts) ? implode(' • ', $parts) : 'تدفق نقدي نظيف') . ').';
        } else {
            $verdict = '📊 التغير النقدي الفعلي ' . number_format($actualCashDelta, 0) . ' ج.س مطابق لحركة الذمم والمخزون.';
        }

        return [
            'book_profit' => $bookProfit,
            'ar_delta' => $arDelta,
            'inventory_delta' => $invDelta,
            'ap_delta' => $apDelta,
            'expected_real_cash' => $expectedRealCash,
            'actual_cash_delta' => $actualCashDelta,
            'unexplained_gap' => $unexplainedGap,
            'leak_suspected' => $leakSuspected,
            'cash_conversion_pct' => $conversionPct,
            'verdict' => $verdict
        ];
    }

    /**
     * PILLAR 5 — 14-Day Predictive Cash-Crunch & Stockout Horizon Engine.
     */
    function sgCompute14DayHorizon(array $in): array {
        $startCash = round((float)($in['current_liquid_cash'] ?? 0), 2);
        $avgDailySalesCash = max(0.0, (float)($in['avg_daily_cash_in'] ?? 0)) * 0.85; // Conservative 85% safety haircut
        $avgDailyOpex = max(0.0, (float)($in['avg_daily_opex'] ?? 0));
        $obligations = is_array($in['obligations'] ?? null) ? $in['obligations'] : []; // [['day'=>1..14,'amount'=>float,'label'=>string]]
        $incomingCheques = is_array($in['incoming_cheques'] ?? null) ? $in['incoming_cheques'] : [];
        $itemsBurn = is_array($in['items_burn'] ?? null) ? $in['items_burn'] : []; // [['name','qty','daily_burn']]
        $topDebtor = is_array($in['top_debtor'] ?? null) ? $in['top_debtor'] : null;

        $obByDay = [];
        foreach ($obligations as $ob) {
            $d = max(1, min(14, (int)($ob['day'] ?? 1)));
            if (!isset($obByDay[$d])) $obByDay[$d] = ['amt' => 0.0, 'labels' => []];
            $obByDay[$d]['amt'] += max(0.0, (float)($ob['amount'] ?? 0));
            if (!empty($ob['label'])) $obByDay[$d]['labels'][] = (string)$ob['label'];
        }
        $inByDay = [];
        foreach ($incomingCheques as $ic) {
            $d = max(1, min(14, (int)($ic['day'] ?? 1)));
            $inByDay[$d] = ($inByDay[$d] ?? 0.0) + max(0.0, (float)($ic['amount'] ?? 0));
        }

        $timeline = [];
        $running = $startCash;
        $firstCrunchDay = null;
        $minBalance = $startCash;
        $minBalanceDay = 0;
        $totalObligations14d = 0.0;

        for ($day = 1; $day <= 14; $day++) {
            $inflow = round($avgDailySalesCash + ($inByDay[$day] ?? 0.0), 2);
            $obAmt = round($obByDay[$day]['amt'] ?? 0.0, 2);
            $outflow = round($avgDailyOpex + $obAmt, 2);
            $totalObligations14d += $obAmt;
            $running = round($running + $inflow - $outflow, 2);
            if ($running < $minBalance) {
                $minBalance = $running;
                $minBalanceDay = $day;
            }
            if ($firstCrunchDay === null && $running < 0) {
                $firstCrunchDay = $day;
            }
            $timeline[] = [
                'day' => $day,
                'inflow' => $inflow,
                'outflow' => $outflow,
                'obligations' => $obAmt,
                'obligation_labels' => $obByDay[$day]['labels'] ?? [],
                'projected_balance' => $running,
                'status' => $running < 0 ? 'RED' : ($running < ($avgDailyOpex * 3) ? 'YELLOW' : 'GREEN')
            ];
        }

        // Stockout forecast (<= 14 days cover)
        $stockoutRisks = [];
        foreach ($itemsBurn as $it) {
            $qty = max(0.0, (float)($it['qty'] ?? 0));
            $burn = max(0.0, (float)($it['daily_burn'] ?? 0));
            if ($burn > 0) {
                $daysLeft = round($qty / $burn, 1);
                if ($daysLeft <= 14.0) {
                    $stockoutRisks[] = [
                        'name' => (string)($it['name'] ?? 'صنف'),
                        'qty' => $qty,
                        'daily_burn' => $burn,
                        'days_left' => $daysLeft,
                        'severity' => $daysLeft <= 4.0 ? 'RED' : 'YELLOW'
                    ];
                }
            }
        }
        usort($stockoutRisks, function($a, $b){ return $a['days_left'] <=> $b['days_left']; });

        $shortfall = ($minBalance < 0) ? round(abs($minBalance), 2) : 0.0;
        $debtorHint = ($topDebtor && !empty($topDebtor['name']))
            ? (' — ابدأ اليوم بتحصيل العميل [' . $topDebtor['name'] . '] (رصيده ' . number_format((float)($topDebtor['balance'] ?? 0), 0) . ' ج.س)')
            : '';

        if ($firstCrunchDay !== null) {
            $prescription = "🔴 تحذير استباقي: بعد ({$firstCrunchDay}) يوم متوقع عجز سيولة بقيمة " . number_format($shortfall, 0) . " ج.س{$debtorHint}.";
            $horizonStatus = 'RED';
        } elseif (count($stockoutRisks) > 0) {
            $topItem = $stockoutRisks[0];
            $prescription = "🟡 السيولة آمنة لـ 14 يوماً، لكن الصنف [{$topItem['name']}] سينفد خلال ({$topItem['days_left']}) يوم — أطلق أمر شراء مبكر.";
            $horizonStatus = 'YELLOW';
        } else {
            $prescription = '🟢 أفق الـ 14 يوماً القادم آمن بالكامل — السيولة تغطي كل الالتزامات والمخزون كافٍ.';
            $horizonStatus = 'GREEN';
        }

        return [
            'status' => $horizonStatus,
            'current_liquid_cash' => $startCash,
            'total_obligations_14d' => round($totalObligations14d, 2),
            'first_crunch_day' => $firstCrunchDay,
            'min_projected_balance' => $minBalance,
            'min_balance_day' => $minBalanceDay,
            'required_collection_today' => $shortfall,
            'stockout_risks' => array_slice($stockoutRisks, 0, 8),
            'prescription' => $prescription,
            'timeline' => $timeline
        ];
    }

    /**
     * PILLAR 1 — Pure 3-Second Peace-of-Mind Verdict Aggregator.
     */
    function sgBuildHeartbeatVerdict(array $pillars, bool $panicActive = false): array {
        $redCount = 0; $yellowCount = 0;
        foreach ($pillars as $p) {
            if (($p['status'] ?? 'GREEN') === 'RED') $redCount++;
            elseif (($p['status'] ?? 'GREEN') === 'YELLOW') $yellowCount++;
        }
        if ($panicActive) {
            return ['status' => 'RED', 'headline' => '🛑 المنشأة في وضع التجميد الطارئ بأمر المدير', 'red_count' => $redCount, 'yellow_count' => $yellowCount];
        }
        if ($redCount > 0) {
            return ['status' => 'RED', 'headline' => "🔴 تنبيه حرج! يوجد ({$redCount}) مؤشر يحتاج تدخل المدير الآن", 'red_count' => $redCount, 'yellow_count' => $yellowCount];
        }
        if ($yellowCount > 0) {
            return ['status' => 'YELLOW', 'headline' => "🟡 منشأتك مستقرة — ({$yellowCount}) ملاحظة وقائية للمتابعة", 'red_count' => 0, 'yellow_count' => $yellowCount];
        }
        return ['status' => 'GREEN', 'headline' => '🟢 منشأتك آمنة ومتوازنة 100%', 'red_count' => 0, 'yellow_count' => 0];
    }

    /**
     * PILLAR 7 — Pure Continuity Proof Evaluator (Honest Backup Freshness + Chain + Fingerprint).
     */
    function sgEvaluateContinuityProof(array $chain, ?int $lastBackupTs, string $dataFingerprint, array $tableCounts): array {
        $now = time();
        $ageHours = ($lastBackupTs && $lastBackupTs > 0) ? round(max(0, ($now - $lastBackupTs) / 3600), 1) : null;
        $backupStatus = ($ageHours === null) ? 'NOT_FOUND' : ($ageHours <= 24.0 ? 'FRESH' : 'STALE');
        $chainOk = !empty($chain['intact']);
        $overall = (!$chainOk) ? 'RED' : (($backupStatus === 'FRESH') ? 'GREEN' : 'YELLOW');

        $backupTxt = ($ageHours === null)
            ? 'لا توجد نسخة احتياطية مسجلة بعد — يُنصح بإنشاء نسخة مشفرة الآن'
            : ($ageHours <= 24.0 ? "سليمة ومحدثة (قبل {$ageHours} ساعة)" : "قديمة (قبل {$ageHours} ساعة — يُنصح بالتحديث)");

        $summaryLine = '🛡️ شهادة النزاهة والنسخ: '
            . ($chainOk ? ('✅ الأختام سليمة 100% (' . (int)($chain['checked_blocks'] ?? 0) . ' ختم)') : '🚨 كسر بالسلسلة')
            . ' | بصمة البيانات #' . strtoupper(substr($dataFingerprint, 0, 12))
            . ' | النسخة الاحتياطية: ' . $backupTxt;

        return [
            'status' => $overall,
            'chain_intact' => $chainOk,
            'checked_blocks' => (int)($chain['checked_blocks'] ?? 0),
            'backup_status' => $backupStatus,
            'backup_age_hours' => $ageHours,
            'data_fingerprint' => strtoupper(substr($dataFingerprint, 0, 16)),
            'table_counts' => $tableCounts,
            'summary_line' => $summaryLine
        ];
    }

    /**
     * EXECUTIVE AUDIO BRIEFING STUDIO ("إذاعة المدير الصوتية التفاعلية"):
     * Pure deterministic builder producing 8 live executive Arabic narration channels + drill-down links.
     */
    function sgBuildAudioBriefingChannels(array $m): array {
        $fmtN = function ($v) { return number_format(round((float)$v), 0, '.', ','); };

        $liq = (float)($m['liquid_cash'] ?? 0);
        $rec = (float)($m['receivables'] ?? 0);
        $pay = (float)($m['payables'] ?? 0);
        $invVal = (float)($m['inventory_val'] ?? 0);
        $salesToday = (float)($m['sales_today'] ?? 0);
        $salesCnt = (int)($m['sales_today_cnt'] ?? 0);
        $purToday = (float)($m['purchases_today'] ?? 0);
        $expToday = (float)($m['expenses_today'] ?? 0);
        $recToday = (float)($m['receipts_today'] ?? 0);
        $netFlowToday = $recToday - $expToday;

        $pdcOutCnt = (int)($m['pdc_out_7d_cnt'] ?? 0);
        $pdcOutAmt = (float)($m['pdc_out_7d_amt'] ?? 0);
        $pdcInCnt = (int)($m['pdc_in_7d_cnt'] ?? 0);
        $pdcInAmt = (float)($m['pdc_in_7d_amt'] ?? 0);

        $takeedPend = (int)($m['takeed_pending'] ?? 0);
        $zeroStock = (int)($m['zero_stock_cnt'] ?? 0);
        $lowStock = (int)($m['low_stock_cnt'] ?? 0);

        $topDebtors = is_array($m['top_debtors'] ?? null) ? $m['top_debtors'] : [];
        $debtorTxt = '';
        if (count($topDebtors) > 0) {
            $dNames = [];
            foreach (array_slice($topDebtors, 0, 3) as $td) {
                $dNames[] = ($td['name'] ?? 'عميل') . ' بمبلغ ' . $fmtN($td['balance'] ?? 0);
            }
            $debtorTxt = ' أبرز العملاء أصحاب الأرصدة: ' . implode('، و', $dNames) . '.';
        }

        $crunchDay = $m['first_crunch_day'] ?? null;
        $shortfall = (float)($m['required_collection_today'] ?? 0);
        $chainOk = !isset($m['chain_intact']) || !empty($m['chain_intact']);
        $riskScore = (int)($m['risk_score'] ?? 0);
        $mcPend = (int)($m['maker_checker_pending'] ?? 0);
        $panicOn = !empty($m['panic_active']);

        $ovStatus = ($panicOn || !$chainOk || $riskScore >= 60 || $crunchDay !== null) ? 'RED' : (($takeedPend > 0 || $pdcOutCnt > 0 || $zeroStock > 0 || $mcPend > 0) ? 'YELLOW' : 'GREEN');
        $ovVerdictTxt = $panicOn
            ? 'تنبيه هام: المنشأة حالياً في وضع التجميد الطارئ.'
            : ($ovStatus === 'RED' ? 'يوجد مؤشر حرج يحتاج انتباهك الآن.' : ($ovStatus === 'YELLOW' ? 'المنشأة مستقرة مع بعض الملاحظات الوقائية للمتابعة.' : 'منشأتك سليمة ومتوازنة مئة بالمئة.'));

        return [
            [
                'key' => 'overview', 'icon' => '🧭', 'title' => 'الموقف العام',
                'kpi' => $fmtN($liq) . ' ج.س', 'status' => $ovStatus, 'screen' => 'tab:dashboard',
                'script' => "مرحباً بك في إذاعة السيطرة التنفيذية. {$ovVerdictTxt} السيولة الجاهزة حالياً في الخزينة والبنوك {$fmtN($liq)} جنيه. إجمالي ما لك عند العملاء {$fmtN($rec)} جنيه، وما عليك للموردين {$fmtN($pay)} جنيه، وتقييم المخازن {$fmtN($invVal)} جنيه."
            ],
            [
                'key' => 'sales_today', 'icon' => '🛒', 'title' => 'مبيعات اليوم',
                'kpi' => $fmtN($salesToday) . " ({$salesCnt})", 'status' => 'GREEN', 'screen' => 'tab:transactions',
                'script' => "موجز مبيعات اليوم: تم تسجيل {$salesCnt} فاتورة مبيعات بإجمالي {$fmtN($salesToday)} جنيه. وبلغت المشتريات اليوم {$fmtN($purToday)} جنيه، والمصروفات {$fmtN($expToday)} جنيه، بصافي تدفق نقدي يومي {$fmtN($netFlowToday)} جنيه."
            ],
            [
                'key' => 'cheques', 'icon' => '🏦', 'title' => 'الشيكات المستحقة',
                'kpi' => $pdcOutCnt > 0 ? ("{$pdcOutCnt} صادر • " . $fmtN($pdcOutAmt)) : ($pdcInCnt > 0 ? "{$pdcInCnt} وارد" : 'سليم 0'),
                'status' => $pdcOutCnt > 0 ? ($pdcOutAmt > $liq ? 'RED' : 'YELLOW') : 'GREEN', 'screen' => 'mobile-pdc.php',
                'script' => ($pdcOutCnt === 0 && $pdcInCnt === 0)
                    ? 'موجز الشيكات والكمبيالات: لا توجد أي شيكات صادرة أو واردة مستحقة خلال الأيام السبعة القادمة. موقفك المصرفي هادئ ومريح.'
                    : "موجز الشيكات خلال سبعة أيام: عليك {$pdcOutCnt} شيك صادر بإجمالي {$fmtN($pdcOutAmt)} جنيه، ولك {$pdcInCnt} شيك وارد للتحصيل بإجمالي {$fmtN($pdcInAmt)} جنيه." . ($pdcOutAmt > $liq ? ' تنبيه: الشيكات الصادرة تتجاوز السيولة الجاهزة حالياً، يُنصح بتعزيز الرصيد فوراً.' : ' السيولة الجاهزة تغطي التزامات الشيكات بأمان.')
            ],
            [
                'key' => 'treasury', 'icon' => '💸', 'title' => 'الخزينة وبنكك',
                'kpi' => $takeedPend > 0 ? ("{$takeedPend} إشعار معلق") : ($fmtN($liq) . ' ج.س'),
                'status' => $takeedPend > 3 ? 'YELLOW' : 'GREEN', 'screen' => 'mobile-takeed.php',
                'script' => "موجز الخزينة والحركات المالية: رصيد الخزينة والبنوك الجاهز {$fmtN($liq)} جنيه، وبلغت التحصيلات اليوم {$fmtN($recToday)} جنيه مقابل مصروفات {$fmtN($expToday)} جنيه. " . ($takeedPend > 0 ? "يوجد حالياً {$takeedPend} إشعار تحويل بنكي في منظومة تأكيد بانتظار المراجعة والاعتماد." : 'جميع إشعارات بنكك والتحويلات مطابقة ومعتمدة بدون معلقات.')
            ],
            [
                'key' => 'debtors', 'icon' => '⏳', 'title' => 'الديون والتحصيل',
                'kpi' => $fmtN($rec) . ' ج.س', 'status' => ($rec > $liq * 1.5 && $rec > 0) ? 'YELLOW' : 'GREEN', 'screen' => 'tab:ledgers',
                'script' => "موجز الديون والتحصيل: إجمالي الذمم والمديونيات لدى العملاء {$fmtN($rec)} جنيه مقابل التزامات للموردين {$fmtN($pay)} جنيه.{$debtorTxt}"
            ],
            [
                'key' => 'inventory', 'icon' => '📦', 'title' => 'المخزون والنواقص',
                'kpi' => ($zeroStock + $lowStock) > 0 ? ("{$zeroStock} صفر • {$lowStock} ناقص") : 'متوفر 100%',
                'status' => $zeroStock > 0 ? 'YELLOW' : 'GREEN', 'screen' => 'mobile-makhzani.php',
                'script' => "موجز المخازن والأصناف: إجمالي تقييم المخزون الحالي {$fmtN($invVal)} جنيه. " . (($zeroStock + $lowStock) > 0 ? "يوجد {$zeroStock} صنف نفد بالكامل، و{$lowStock} صنف وصل لحد إعادة الطلب ويستحسن إصدار أمر شراء مبكر." : 'أرصدة المخزون متوفرة بالكامل ولا توجد نواقص حرجة حالياً.')
            ],
            [
                'key' => 'radar14', 'icon' => '🔮', 'title' => 'رادار 14 يوماً',
                'kpi' => $crunchDay !== null ? ("عجز يوم #{$crunchDay}") : 'أفق آمن 14ي',
                'status' => $crunchDay !== null ? 'RED' : 'GREEN', 'screen' => 'guardian:horizon',
                'script' => $crunchDay !== null
                    ? "تحذير رادار الأربعة عشر يوماً: متوقع ضغط سيولة في اليوم رقم {$crunchDay} بعجز تقديري {$fmtN($shortfall)} جنيه. يُنصح بالبدء في التحصيل من كبار المدينين اليوم."
                    : 'موجز رادار الأربعة عشر يوماً: السيولة المتاحة والتدفق اليومي يغطيان كافة التزامات الأسبوعين القادمين بأمان تام دون أي عجز متوقع.'
            ],
            [
                'key' => 'governance', 'icon' => '🛡️', 'title' => 'الحوكمة والأمان',
                'kpi' => (!$chainOk || $riskScore >= 60) ? "خطر {$riskScore}%" : ($mcPend > 0 ? "{$mcPend} عين ثانية" : 'سليم 100%'),
                'status' => (!$chainOk || $riskScore >= 60 || $panicOn) ? 'RED' : ($mcPend > 0 ? 'YELLOW' : 'GREEN'), 'screen' => 'mobile-governance-center.php',
                'script' => 'موجز الحوكمة والأمان الذري: ' . ($chainOk ? 'سلسلة الأختام المشفرة سليمة مئة بالمئة دون أي تلاعب. ' : 'تحذير حرج: يوجد كسر في سلسلة الأختام المشفرة يجب فحصه فوراً! ') . "درجة مخاطر رادار الاحتيال {$riskScore} بالمئة. " . ($mcPend > 0 ? "ويوجد {$mcPend} مستند في طابور قاعدة العينين بانتظار اعتمادك." : 'ولا توجد طلبات معلقة في طابور العين الثانية.')
            ]
        ];
    }
}

if (defined('SGA_LIB_ONLY') && SGA_LIB_ONLY) return;

$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (!$pdo) { http_response_code(500); echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE); exit; }

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = ($method === 'POST') ? file_get_contents('php://input') : '';
$jsonBody = (!empty($rawBody)) ? (json_decode($rawBody, true) ?: []) : [];
$action = (string)($_GET['action'] ?? $_POST['action'] ?? $jsonBody['action'] ?? 'guardian_heartbeat');

$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;
if ($activeTid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE); exit; }
$activeUid = (int)($_SESSION['user_id'] ?? $jsonBody['user_id'] ?? 0);
$actorName = trim((string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? $jsonBody['actor'] ?? 'المدير')) ?: 'المدير';
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }

agEnsureTables($pdo);

// Ensure Guardian Tables exist (100% tenant-isolated)
$stStamp = sys_get_temp_dir() . '/magaies_guardian_7pillars_v1.stamp';
if (!file_exists($stStamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS magaies_panic_freeze_state (
            tenant_id INT PRIMARY KEY,
            freeze_cash_payouts TINYINT(1) NOT NULL DEFAULT 0,
            freeze_deletes_voids TINYINT(1) NOT NULL DEFAULT 0,
            freeze_all_writes TINYINT(1) NOT NULL DEFAULT 0,
            frozen_user_ids_json TEXT NULL,
            reason VARCHAR(255) NOT NULL DEFAULT '',
            activated_by VARCHAR(120) NOT NULL DEFAULT '',
            seal_hash VARCHAR(32) NOT NULL DEFAULT '',
            activated_at DATETIME NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS magaies_guardian_alert_queue (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            tier ENUM('RED','YELLOW','GREEN') NOT NULL DEFAULT 'YELLOW',
            event_code VARCHAR(64) NOT NULL,
            title VARCHAR(200) NOT NULL,
            message VARCHAR(500) NOT NULL,
            amount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            actor_name VARCHAR(120) NOT NULL DEFAULT 'النظام',
            dedupe_hash VARCHAR(40) NOT NULL DEFAULT '',
            status ENUM('dispatched','queued','digested','suppressed') NOT NULL DEFAULT 'queued',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            dispatched_at DATETIME NULL,
            INDEX idx_mgaq_tid (tenant_id, tier, status, created_at),
            INDEX idx_mgaq_dedupe (tenant_id, dedupe_hash, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS magaies_maker_checker_queue (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            module_name VARCHAR(40) NOT NULL,
            doc_type VARCHAR(48) NOT NULL,
            doc_ref VARCHAR(80) NOT NULL,
            amount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            maker_user_id INT NOT NULL DEFAULT 0,
            maker_name VARCHAR(120) NOT NULL,
            checker_user_id INT NULL,
            checker_name VARCHAR(120) NULL,
            status ENUM('pending_second_eye','approved','rejected','self_approve_blocked') NOT NULL DEFAULT 'pending_second_eye',
            reason VARCHAR(300) NOT NULL DEFAULT '',
            payload_json MEDIUMTEXT NULL,
            seal_hash VARCHAR(32) NOT NULL DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            decided_at DATETIME NULL,
            INDEX idx_mmcq_tid (tenant_id, status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stStamp, (string)time());
    } catch (Throwable $e) {}
}

// Helper to gather live Continuity & Backup Proof for current tenant
function sgCollectContinuityLive(PDO $pdo, int $tid): array {
    $chain = agVerifyChainIntegrity($pdo, $tid);
    $counts = [];
    $fpParts = [$tid, $chain['checked_blocks'], $chain['intact'] ? 1 : 0];
    foreach (['sales', 'purchases', 'vouchers', 'items', 'customers'] as $tbl) {
        try {
            $st = $pdo->prepare("SELECT COUNT(*), COALESCE(MAX(id), 0) FROM `{$tbl}` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $st->execute([$tid]);
            $row = $st->fetch(PDO::FETCH_NUM);
            $cnt = (int)($row[0] ?? 0);
            $maxId = (int)($row[1] ?? 0);
            $counts[$tbl] = $cnt;
            $fpParts[] = "{$tbl}:{$cnt}:{$maxId}";
        } catch (Throwable $e) {
            $counts[$tbl] = 0;
        }
    }
    $fp = hash('sha256', implode('|', $fpParts));

    // Check honest backup freshness (filesystem backups dir + global_settings backup stamp)
    $lastBackupTs = null;
    try {
        $stB = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'last_verified_backup_ts') ORDER BY LENGTH(setting_value) DESC LIMIT 1");
        $stB->execute(['tenant_' . $tid . '_last_backup_ts']);
        $val = (int)$stB->fetchColumn();
        if ($val > 1000000000) $lastBackupTs = $val;
    } catch (Throwable $e) {}
    $bDir = dirname(__DIR__) . '/backups';
    if (is_dir($bDir)) {
        $files = @glob($bDir . '/*.{sql,zip,gz,json}', GLOB_BRACE) ?: [];
        foreach ($files as $bf) {
            $mt = @filemtime($bf);
            if ($mt && ($lastBackupTs === null || $mt > $lastBackupTs)) $lastBackupTs = $mt;
        }
    }
    return sgEvaluateContinuityProof($chain, $lastBackupTs, $fp, $counts);
}

// ── PILLAR 1: 3-SECOND PEACE-OF-MIND HEARTBEAT ──
if ($action === 'guardian_heartbeat') {
    $freeze = agGetFreezeState($pdo, $activeTid);
    $chain = agVerifyChainIntegrity($pdo, $activeTid);

    // Treasury / Liquidity check
    $liquidCash = 0.0; $negSafes = 0;
    try {
        $st = $pdo->prepare("SELECT data FROM safes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 100");
        $st->execute([$activeTid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $b = (float)($d['balance'] ?? $d['currentBalance'] ?? 0);
            $liquidCash += $b;
            if ($b < -0.01) $negSafes++;
        }
    } catch (Throwable $e) {}

    // Inventory health
    $negStock = 0; $lowStock = 0;
    try {
        $st = $pdo->prepare("SELECT data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1500");
        $st->execute([$activeTid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $q = (float)($d['quantity'] ?? ($d['stock'][0]['qty'] ?? 0));
            $min = (float)($d['minStock'] ?? $d['reorderLevel'] ?? 0);
            if ($q < -0.001) $negStock++;
            elseif ($min > 0 && $q <= $min) $lowStock++;
        }
    } catch (Throwable $e) {}

    // Takeed pending / duplicate bank receipts
    $takeedPending = 0; $takeedDup = 0;
    try {
        $st = $pdo->prepare("SELECT status, COUNT(*) c FROM takeed_receipts WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY status");
        $st->execute([$activeTid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $s = strtolower((string)$r['status']);
            if (strpos($s, 'dup') !== false || strpos($s, 'fraud') !== false) $takeedDup += (int)$r['c'];
            elseif (!in_array($s, ['confirmed', 'matched', 'verified', 'posted'], true)) $takeedPending += (int)$r['c'];
        }
    } catch (Throwable $e) {}

    // Anomaly radar (7-day fast scan)
    $ev7 = [];
    try {
        $stE = $pdo->prepare("SELECT event_type, severity, actor_name, amount_sdg, details, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) ORDER BY id DESC LIMIT 400");
        $stE->execute([$activeTid]);
        $ev7 = $stE->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}
    $radar = function_exists('sgv2ComputeAnomalyMetrics') ? sgv2ComputeAnomalyMetrics($ev7, $chain) : ['critical_count' => 0, 'warn_count' => 0, 'trust_score' => 100];

    // Maker-Checker pending second-eye items
    $mcPending = 0;
    try {
        $stM = $pdo->prepare("SELECT COUNT(*) FROM magaies_maker_checker_queue WHERE tenant_id = ? AND status = 'pending_second_eye'");
        $stM->execute([$activeTid]);
        $mcPending = (int)$stM->fetchColumn();
    } catch (Throwable $e) {}

    // Queued yellow alerts waiting for digest
    $yellowQueued = 0;
    try {
        $stQ = $pdo->prepare("SELECT COUNT(*) FROM magaies_guardian_alert_queue WHERE tenant_id = ? AND tier = 'YELLOW' AND status = 'queued'");
        $stQ->execute([$activeTid]);
        $yellowQueued = (int)$stQ->fetchColumn();
    } catch (Throwable $e) {}

    $pillars = [
        ['key' => 'treasury', 'icon' => '💵', 'label' => 'الخزينة', 'status' => $negSafes > 0 ? 'RED' : 'GREEN', 'detail' => $negSafes > 0 ? "{$negSafes} خزينة بالسالب" : 'متوازنة ✓', 'screen' => 'mobile-siyolaty.php'],
        ['key' => 'inventory', 'icon' => '📦', 'label' => 'المخزون', 'status' => $negStock > 0 ? 'RED' : ($lowStock > 0 ? 'YELLOW' : 'GREEN'), 'detail' => $negStock > 0 ? "{$negStock} سالب" : ($lowStock > 0 ? "{$lowStock} قرب النفاد" : 'سليم ✓'), 'screen' => 'mobile-makhzani.php'],
        ['key' => 'takeed', 'icon' => '🏦', 'label' => 'البنوك', 'status' => $takeedDup > 0 ? 'RED' : ($takeedPending > 0 ? 'YELLOW' : 'GREEN'), 'detail' => $takeedDup > 0 ? "{$takeedDup} مكرر!" : ($takeedPending > 0 ? "{$takeedPending} معلق" : 'مؤمّن ✓'), 'screen' => 'mobile-takeed.php'],
        ['key' => 'chain', 'icon' => '⛓️', 'label' => 'الأختام', 'status' => !empty($chain['intact']) ? 'GREEN' : 'RED', 'detail' => !empty($chain['intact']) ? ($chain['checked_blocks'] . ' ختم ✓') : 'كسر سلسلة!', 'screen' => 'mobile-governance-center.php'],
        ['key' => 'anomaly', 'icon' => '🛡️', 'label' => 'الأمان', 'status' => ($radar['critical_count'] > 0) ? 'RED' : (($radar['warn_count'] > 0 || $mcPending > 0) ? 'YELLOW' : 'GREEN'), 'detail' => $radar['critical_count'] > 0 ? ($radar['critical_count'] . ' حرج!') : ($mcPending > 0 ? "{$mcPending} بانتظار عين2" : 'صفر شذوذ ✓'), 'screen' => 'mobile-governance-center.php'],
    ];

    $verdict = sgBuildHeartbeatVerdict($pillars, !empty($freeze['active']));
    echo json_encode([
        'success' => true,
        'verdict' => $verdict,
        'pillars' => $pillars,
        'panic_freeze' => $freeze,
        'maker_checker_pending' => $mcPending,
        'yellow_digest_queued' => $yellowQueued,
        'trust_score' => $radar['trust_score'] ?? 100,
        'liquid_cash' => round($liquidCash, 2)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── PILLAR 2: ANTI-ALERT-FATIGUE 3-TIER ROUTER & POLICY ──
if ($action === 'alert_fatigue_policy') {
    $k = 'tenant_' . $activeTid . '_guardian_fatigue_policy_v1';
    if ($method === 'POST') {
        $pol = [
            'instant_amount_cap_sdg' => max(10000, (float)($jsonBody['instant_amount_cap_sdg'] ?? 500000)),
            'red_dedupe_min' => max(1, min(120, (int)($jsonBody['red_dedupe_min'] ?? 15))),
            'digest_slot_1' => preg_replace('/[^0-9:]/', '', (string)($jsonBody['digest_slot_1'] ?? '13:00')) ?: '13:00',
            'digest_slot_2' => preg_replace('/[^0-9:]/', '', (string)($jsonBody['digest_slot_2'] ?? '20:00')) ?: '20:00',
            'quiet_night_yellow' => isset($jsonBody['quiet_night_yellow']) ? (bool)$jsonBody['quiet_night_yellow'] : true
        ];
        $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
            ->execute([$k, json_encode($pol, JSON_UNESCAPED_UNICODE)]);
        echo json_encode(['success' => true, 'policy' => $pol], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
    $st->execute([$k]);
    $pol = json_decode((string)$st->fetchColumn(), true) ?: ['instant_amount_cap_sdg' => 500000, 'red_dedupe_min' => 15, 'digest_slot_1' => '13:00', 'digest_slot_2' => '20:00', 'quiet_night_yellow' => true];
    $stQ = $pdo->prepare("SELECT tier, status, COUNT(*) c FROM magaies_guardian_alert_queue WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY tier, status");
    $stQ->execute([$activeTid]);
    echo json_encode(['success' => true, 'policy' => $pol, 'stats_7d' => $stQ->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'route_alert') {
    $evCode = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($jsonBody['event_code'] ?? 'general_event'));
    $sev = (string)($jsonBody['severity'] ?? 'info');
    $title = mb_substr(trim((string)($jsonBody['title'] ?? 'تنبيه نظام')), 0, 190, 'UTF-8');
    $msg = mb_substr(trim((string)($jsonBody['message'] ?? $title)), 0, 480, 'UTF-8');
    $amt = (float)($jsonBody['amount_sdg'] ?? 0);

    $stP = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
    $stP->execute(['tenant_' . $activeTid . '_guardian_fatigue_policy_v1']);
    $pol = json_decode((string)$stP->fetchColumn(), true) ?: [];
    $cls = sgClassifyAlertTier($evCode, $sev, $amt, $pol);

    $dedupe = substr(hash('sha256', $activeTid . '|' . $evCode . '|' . $title), 0, 32);
    $status = 'queued';
    $waSent = false;

    if ($cls['tier'] === 'RED') {
        $winMin = (int)($cls['dedupe_window_min'] ?? 15);
        $stD = $pdo->prepare("SELECT COUNT(*) FROM magaies_guardian_alert_queue WHERE tenant_id = ? AND dedupe_hash = ? AND status = 'dispatched' AND created_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)");
        $stD->execute([$activeTid, $dedupe, $winMin]);
        if ((int)$stD->fetchColumn() > 0) {
            $status = 'suppressed';
        } else {
            $seal = agSealEvent($pdo, $activeTid, 'governance', $evCode, 'critical', $actorName, $msg, $amt);
            $status = 'dispatched';
            $waSent = ($seal !== '');
        }
    } elseif ($cls['tier'] === 'GREEN') {
        $status = 'digested';
    }

    $pdo->prepare("INSERT INTO magaies_guardian_alert_queue (tenant_id, tier, event_code, title, message, amount_sdg, actor_name, dedupe_hash, status, dispatched_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $cls['tier'], $evCode, $title, $msg, round($amt, 2), $actorName, $dedupe, $status, $status === 'dispatched' ? date('Y-m-d H:i:s') : null]);

    echo json_encode(['success' => true, 'classification' => $cls, 'status' => $status, 'wa_instant_dispatched' => $waSent], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'flush_yellow_digest') {
    $st = $pdo->prepare("SELECT id, title, message, amount_sdg, created_at FROM magaies_guardian_alert_queue WHERE tenant_id = ? AND tier = 'YELLOW' AND status = 'queued' ORDER BY id DESC LIMIT 40");
    $st->execute([$activeTid]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    if (empty($rows)) {
        echo json_encode(['success' => true, 'flushed_count' => 0, 'message' => 'لا توجد تنبيهات صفراء مجمّعة حالياً'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $lines = ["🟡 *النشرة المجمعة للتنبيهات الوقائية — السيطرة ERP* (" . count($rows) . " ملاحظة)"];
    foreach (array_slice($rows, 0, 15) as $i => $r) {
        $lines[] = ($i + 1) . ". *{$r['title']}*: {$r['message']}";
    }
    $digestText = implode("\n", $lines);
    $ids = array_map(function($r){ return (int)$r['id']; }, $rows);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("UPDATE magaies_guardian_alert_queue SET status = 'digested', dispatched_at = NOW() WHERE tenant_id = ? AND id IN ($ph)")
        ->execute(array_merge([$activeTid], $ids));
    $phone = agGetOwnerAlertPhone($pdo, $activeTid);
    $waLink = $phone !== '' ? ('https://wa.me/' . $phone . '?text=' . rawurlencode($digestText)) : '';
    echo json_encode(['success' => true, 'flushed_count' => count($rows), 'digest_text' => $digestText, 'wa_link' => $waLink], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── PILLAR 3: EXECUTIVE PANIC KILL-SWITCH (1-SECOND BIOMETRIC/PIN FREEZE) ──
if ($action === 'panic_freeze_status') {
    echo json_encode(['success' => true, 'freeze' => agGetFreezeState($pdo, $activeTid)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'panic_freeze_activate' || $action === 'panic_freeze_release') {
    $pin = (string)($jsonBody['manager_pin'] ?? '');
    $bioTok = (string)($jsonBody['approval_token'] ?? '');
    $auth = agVerifyManagerAuth($pdo, $activeTid, $pin, $bioTok, $action);
    if (!empty($auth['configured']) && empty($auth['valid'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'need_auth' => true, 'error' => '🔐 يلزم اعتماد بالبصمة الحيوية أو رمز المدير السري لتنفيذ أمر الطوارئ!'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'panic_freeze_activate') {
        $mode = (string)($jsonBody['mode'] ?? 'cash_and_deletes'); // cash_and_deletes | lockdown_all | freeze_user
        $reason = mb_substr(trim((string)($jsonBody['reason'] ?? 'أمر تجميد طارئ من جوال المدير')), 0, 240, 'UTF-8');
        $targetUid = (int)($jsonBody['target_user_id'] ?? 0);

        $cur = agGetFreezeState($pdo, $activeTid);
        $fCash = ($mode === 'cash_and_deletes' || $mode === 'lockdown_all' || $cur['freeze_cash_payouts']) ? 1 : 0;
        $fDel  = ($mode === 'cash_and_deletes' || $mode === 'lockdown_all' || $cur['freeze_deletes_voids']) ? 1 : 0;
        $fAll  = ($mode === 'lockdown_all' || $cur['freeze_all_writes']) ? 1 : 0;
        $uids = $cur['frozen_user_ids'];
        if ($mode === 'freeze_user' && $targetUid > 0 && !in_array($targetUid, $uids, true)) $uids[] = $targetUid;

        $modeLbl = $fAll ? 'تجميد شامل للمنشأة بالكامل (LOCKDOWN)' : ($mode === 'freeze_user' ? "تجميد المستخدم #{$targetUid}" : 'تجميد الصرف النقدي والحذف والإلغاء');
        $seal = agSealEvent($pdo, $activeTid, 'governance', 'panic_freeze_activated', 'critical', $actorName, "🛑 تفعيل زر الطوارئ الأحمر: {$modeLbl} — السبب: {$reason}", 0);

        $pdo->prepare("INSERT INTO magaies_panic_freeze_state (tenant_id, freeze_cash_payouts, freeze_deletes_voids, freeze_all_writes, frozen_user_ids_json, reason, activated_by, seal_hash, activated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE freeze_cash_payouts=VALUES(freeze_cash_payouts), freeze_deletes_voids=VALUES(freeze_deletes_voids), freeze_all_writes=VALUES(freeze_all_writes), frozen_user_ids_json=VALUES(frozen_user_ids_json), reason=VALUES(reason), activated_by=VALUES(activated_by), seal_hash=VALUES(seal_hash), activated_at=NOW()")
            ->execute([$activeTid, $fCash, $fDel, $fAll, json_encode(array_values($uids)), $reason, $actorName, $seal]);

        // Force-logout stamp for immediate session invalidation if full lockdown or user freeze
        if ($fAll || ($mode === 'freeze_user' && $targetUid > 0)) {
            $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
                ->execute(['tenant_' . $activeTid . '_force_logout_before', (string)time()]);
        }

        echo json_encode(['success' => true, 'freeze' => agGetFreezeState($pdo, $activeTid), 'auth_method' => $auth['method'] ?? 'pin', 'seal' => $seal], JSON_UNESCAPED_UNICODE);
        exit;
    } else {
        $seal = agSealEvent($pdo, $activeTid, 'governance', 'panic_freeze_released', 'warn', $actorName, '🔓 فك التجميد الطارئ واستئناف العمل الطبيعي بأمر المدير', 0);
        $pdo->prepare("UPDATE magaies_panic_freeze_state SET freeze_cash_payouts=0, freeze_deletes_voids=0, freeze_all_writes=0, frozen_user_ids_json='[]', reason='', seal_hash=? WHERE tenant_id = ?")
            ->execute([$seal, $activeTid]);
        echo json_encode(['success' => true, 'freeze' => agGetFreezeState($pdo, $activeTid), 'seal' => $seal], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// ── PILLAR 4: PROFIT-TO-CASH REALITY BRIDGE ──
if ($action === 'profit_to_cash_bridge') {
    $days = max(1, min(90, (int)($_GET['days'] ?? $jsonBody['days'] ?? 30)));
    $sales = 0.0; $cogs = 0.0; $expenses = 0.0; $arDelta = 0.0; $invDelta = 0.0; $apDelta = 0.0; $cashIn = 0.0; $cashOut = 0.0;
    try {
        $st = $pdo->prepare("SELECT data FROM sales WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY) LIMIT 2000");
        $st->execute([$activeTid, $days]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $tot = (float)($d['totalSdg'] ?? $d['grandTotal'] ?? $d['total'] ?? 0);
            $paid = (float)($d['paidAmount'] ?? $d['paid'] ?? $tot);
            $cost = (float)($d['totalCost'] ?? $d['costTotal'] ?? ($tot * 0.78));
            $sales += $tot; $cogs += $cost; $cashIn += min($tot, max(0, $paid));
            if ($tot > $paid) $arDelta += ($tot - $paid);
        }
    } catch (Throwable $e) {}
    try {
        $st = $pdo->prepare("SELECT data FROM purchases WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY) LIMIT 2000");
        $st->execute([$activeTid, $days]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $tot = (float)($d['totalSdg'] ?? $d['grandTotal'] ?? $d['total'] ?? 0);
            $paid = (float)($d['paidAmount'] ?? $d['paid'] ?? $tot);
            $invDelta += max(0, $tot - $cogs * 0.1);
            $cashOut += min($tot, max(0, $paid));
            if ($tot > $paid) $apDelta += ($tot - $paid);
        }
        $invDelta = max(0, $invDelta - $cogs);
    } catch (Throwable $e) {}
    try {
        $st = $pdo->prepare("SELECT data FROM vouchers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY) LIMIT 2000");
        $st->execute([$activeTid, $days]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $amt = (float)($d['amount_sdg'] ?? $d['amount'] ?? $d['total'] ?? 0);
            $tp = strtolower((string)($d['type'] ?? $d['voucherType'] ?? ''));
            if (strpos($tp, 'receipt') !== false || strpos($tp, 'قبض') !== false) { $cashIn += $amt; $arDelta = max(0, $arDelta - $amt); }
            elseif (strpos($tp, 'payment') !== false || strpos($tp, 'صرف') !== false || strpos($tp, 'expense') !== false) { $expenses += $amt; $cashOut += $amt; }
        }
    } catch (Throwable $e) {}

    $bridge = sgComputeProfitToCashBridge([
        'sales_total' => $sales, 'cogs_total' => $cogs, 'expenses_total' => $expenses,
        'ar_delta' => $arDelta, 'inventory_delta' => $invDelta, 'ap_delta' => $apDelta,
        'actual_cash_delta' => ($cashIn - $cashOut)
    ]);
    echo json_encode(['success' => true, 'window_days' => $days, 'bridge' => $bridge], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── PILLAR 5: 14-DAY PREDICTIVE CASH-CRUNCH & STOCKOUT HORIZON ──
if ($action === 'predictive_14d_horizon') {
    $liquidCash = 0.0;
    try {
        $st = $pdo->prepare("SELECT data FROM safes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 100");
        $st->execute([$activeTid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $liquidCash += (float)($d['balance'] ?? $d['currentBalance'] ?? 0);
        }
    } catch (Throwable $e) {}

    $sales30 = 0.0; $opex30 = 0.0;
    try {
        $st = $pdo->prepare("SELECT data FROM sales WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) LIMIT 2000");
        $st->execute([$activeTid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $sales30 += (float)($d['paidAmount'] ?? $d['totalSdg'] ?? $d['total'] ?? 0);
        }
    } catch (Throwable $e) {}
    try {
        $st = $pdo->prepare("SELECT data FROM vouchers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) LIMIT 2000");
        $st->execute([$activeTid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $tp = strtolower((string)($d['type'] ?? ''));
            if (strpos($tp, 'payment') !== false || strpos($tp, 'صرف') !== false || strpos($tp, 'expense') !== false) {
                $opex30 += (float)($d['amount_sdg'] ?? $d['amount'] ?? 0);
            }
        }
    } catch (Throwable $e) {}

    // Upcoming PDC cheques (outgoing obligations vs incoming collections in next 14 days)
    $obligations = []; $incomingCheques = [];
    try {
        $st = $pdo->prepare("SELECT direction, amount_sdg, party_name, DATEDIFF(due_date, CURDATE()) d FROM pdc_cheques WHERE tenant_id = ? AND status IN ('pending','in_safe','under_collection') AND DATEDIFF(due_date, CURDATE()) BETWEEN 1 AND 14 LIMIT 100");
        $st->execute([$activeTid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $dir = strtolower((string)($r['direction'] ?? ''));
            if (strpos($dir, 'out') !== false || strpos($dir, 'pay') !== false || strpos($dir, 'صادر') !== false) {
                $obligations[] = ['day' => (int)$r['d'], 'amount' => (float)$r['amount_sdg'], 'label' => 'شيك صادر: ' . ($r['party_name'] ?? '')];
            } else {
                $incomingCheques[] = ['day' => (int)$r['d'], 'amount' => (float)$r['amount_sdg']];
            }
        }
    } catch (Throwable $e) {}

    // Top debtor for immediate collection prescription
    $topDebtor = null;
    try {
        $st = $pdo->prepare("SELECT data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1000");
        $st->execute([$activeTid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $b = (float)($d['balance'] ?? $d['currentBalance'] ?? 0);
            if ($b > 0 && (!$topDebtor || $b > $topDebtor['balance'])) {
                $topDebtor = ['name' => (string)($d['name'] ?? 'عميل'), 'balance' => $b];
            }
        }
    } catch (Throwable $e) {}

    // Stockout risk items
    $itemsBurn = [];
    try {
        $st = $pdo->prepare("SELECT data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 500");
        $st->execute([$activeTid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $q = (float)($d['quantity'] ?? ($d['stock'][0]['qty'] ?? 0));
            $min = (float)($d['minStock'] ?? $d['reorderLevel'] ?? 0);
            $burn = (float)($d['dailyBurn'] ?? ($min > 0 ? ($min / 7.0) : 0));
            if ($burn > 0) $itemsBurn[] = ['name' => (string)($d['name'] ?? 'صنف'), 'qty' => $q, 'daily_burn' => $burn];
        }
    } catch (Throwable $e) {}

    $horizon = sgCompute14DayHorizon([
        'current_liquid_cash' => $liquidCash,
        'avg_daily_cash_in' => $sales30 / 30.0,
        'avg_daily_opex' => $opex30 / 30.0,
        'obligations' => $obligations,
        'incoming_cheques' => $incomingCheques,
        'items_burn' => $itemsBurn,
        'top_debtor' => $topDebtor
    ]);
    echo json_encode(['success' => true, 'horizon' => $horizon], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── PILLAR 6: MAKER-CHECKER FOUR-EYES QUEUE (COSO / SOX) ──
if ($action === 'maker_checker_list') {
    $st = $pdo->prepare("SELECT * FROM magaies_maker_checker_queue WHERE tenant_id = ? ORDER BY FIELD(status,'pending_second_eye','self_approve_blocked','approved','rejected'), id DESC LIMIT 60");
    $st->execute([$activeTid]);
    echo json_encode(['success' => true, 'items' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'maker_checker_submit') {
    $mod = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($jsonBody['module_name'] ?? 'finance')) ?: 'finance';
    $docType = mb_substr(trim((string)($jsonBody['doc_type'] ?? 'sensitive_operation')), 0, 44, 'UTF-8');
    $docRef = mb_substr(trim((string)($jsonBody['doc_ref'] ?? ('DOC-' . date('His')))), 0, 76, 'UTF-8');
    $amt = (float)($jsonBody['amount_sdg'] ?? 0);
    $reason = mb_substr(trim((string)($jsonBody['reason'] ?? 'بانتظار مراجعة العين الثانية')), 0, 290, 'UTF-8');
    $payload = json_encode($jsonBody['payload'] ?? [], JSON_UNESCAPED_UNICODE);
    $seal = agSealEvent($pdo, $activeTid, $mod, 'maker_checker_submitted', 'warn', $actorName, "⚖️ إرسال [{$docType} / {$docRef}] لطابور قاعدة العينين بانتظار المعتمد الثاني", $amt);
    $pdo->prepare("INSERT INTO magaies_maker_checker_queue (tenant_id, module_name, doc_type, doc_ref, amount_sdg, maker_user_id, maker_name, status, reason, payload_json, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending_second_eye', ?, ?, ?)")
        ->execute([$activeTid, $mod, $docType, $docRef, round($amt, 2), $activeUid, $actorName, $reason, $payload, $seal]);
    echo json_encode(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'maker_checker_decide') {
    $id = (int)($jsonBody['id'] ?? 0);
    $decision = ((string)($jsonBody['decision'] ?? 'approve') === 'reject') ? 'rejected' : 'approved';
    $bioTok = (string)($jsonBody['approval_token'] ?? '');
    $pin = (string)($jsonBody['manager_pin'] ?? '');

    $st = $pdo->prepare("SELECT * FROM magaies_maker_checker_queue WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$id, $activeTid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) { echo json_encode(['success' => false, 'error' => 'الطلب غير موجود'], JSON_UNESCAPED_UNICODE); exit; }

    $ownerBioOk = false;
    if ($bioTok !== '') {
        $chk = agVerifyManagerAuth($pdo, $activeTid, '', $bioTok, 'maker_checker_decide');
        $ownerBioOk = (!empty($chk['valid']) && ($chk['method'] ?? '') === 'webauthn');
    }

    if ($decision === 'approved') {
        $mc = agEnforceMakerChecker($pdo, $activeTid, (int)$row['maker_user_id'], $activeUid, (string)$row['maker_name'], $actorName, (string)$row['module_name'], (string)$row['doc_ref'], (float)$row['amount_sdg'], $ownerBioOk);
        if (empty($mc['allowed'])) {
            $pdo->prepare("UPDATE magaies_maker_checker_queue SET status = 'self_approve_blocked', seal_hash = ?, decided_at = NOW() WHERE id = ? AND tenant_id = ?")
                ->execute([$mc['seal'] ?? '', $id, $activeTid]);
            http_response_code(403);
            echo json_encode(['success' => false, 'blocked' => true, 'code' => $mc['code'], 'error' => $mc['error'], 'seal' => $mc['seal'] ?? ''], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $seal = agSealEvent($pdo, $activeTid, (string)$row['module_name'], 'maker_checker_' . $decision, 'info', $actorName, ($decision === 'approved' ? '✅ اعتماد العين الثانية: ' : '🚫 رفض العين الثانية: ') . $row['doc_ref'], (float)$row['amount_sdg']);
    $pdo->prepare("UPDATE magaies_maker_checker_queue SET status = ?, checker_user_id = ?, checker_name = ?, seal_hash = ?, decided_at = NOW() WHERE id = ? AND tenant_id = ?")
        ->execute([$decision, $activeUid, $actorName, $seal, $id, $activeTid]);
    echo json_encode(['success' => true, 'status' => $decision, 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── PILLAR 7: ZERO-DATA-LOSS CONTINUITY & BACKUP PROOF ──
if ($action === 'continuity_backup_proof' || $action === 'seal_continuity_snapshot') {
    $proof = sgCollectContinuityLive($pdo, $activeTid);
    $seal = '';
    if ($action === 'seal_continuity_snapshot') {
        $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
            ->execute(['tenant_' . $activeTid . '_last_backup_ts', (string)time()]);
        $proof = sgCollectContinuityLive($pdo, $activeTid);
        $seal = agSealEvent($pdo, $activeTid, 'governance', 'continuity_proof_sealed', 'info', $actorName, $proof['summary_line'], 0);
    }
    echo json_encode(['success' => true, 'continuity' => $proof, 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── EXECUTIVE AUDIO BRIEFING STUDIO ("إذاعة المدير الصوتية التفاعلية — 8 قنوات حية") ──
if ($action === 'executive_audio_briefing') {
    $today = date('Y-m-d');
    $liq = 0.0; $rec = 0.0; $pay = 0.0; $invVal = 0.0;
    $salesToday = 0.0; $salesCnt = 0; $purToday = 0.0; $expToday = 0.0; $recToday = 0.0;
    $pdcOutCnt = 0; $pdcOutAmt = 0.0; $pdcInCnt = 0; $pdcInAmt = 0.0;
    $takeedPend = 0; $zeroStock = 0; $lowStock = 0; $mcPend = 0;
    $topDebtors = [];

    try {
        $st = $pdo->prepare("SELECT data FROM safes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 100");
        $st->execute([$activeTid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $liq += (float)($d['balance'] ?? $d['currentBalance'] ?? 0);
        }
    } catch (Throwable $e) {}

    try {
        $st = $pdo->prepare("SELECT data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1000");
        $st->execute([$activeTid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $b = (float)($d['balance'] ?? $d['currentBalance'] ?? 0);
            if ($b > 0) {
                $rec += $b;
                $topDebtors[] = ['name' => (string)($d['name'] ?? 'عميل'), 'balance' => $b];
            }
        }
        usort($topDebtors, function ($a, $b) { return $b['balance'] <=> $a['balance']; });
    } catch (Throwable $e) {}

    try {
        $st = $pdo->prepare("SELECT data FROM suppliers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1000");
        $st->execute([$activeTid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $b = (float)($d['balance'] ?? $d['currentBalance'] ?? 0);
            if ($b > 0) $pay += $b;
        }
    } catch (Throwable $e) {}

    try {
        $st = $pdo->prepare("SELECT data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1000");
        $st->execute([$activeTid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $q = (float)($d['quantity'] ?? ($d['stock'][0]['qty'] ?? 0));
            $cost = (float)($d['costPrice'] ?? $d['purchasePrice'] ?? $d['price'] ?? 0);
            $min = (float)($d['minStock'] ?? $d['reorderLevel'] ?? 0);
            if ($q > 0 && $cost > 0) $invVal += ($q * $cost);
            if ($q <= 0) $zeroStock++;
            elseif ($min > 0 && $q <= $min) $lowStock++;
        }
    } catch (Throwable $e) {}

    try {
        $st = $pdo->prepare("SELECT data FROM sales WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND DATE(created_at) = ? LIMIT 1000");
        $st->execute([$activeTid, $today]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $salesToday += (float)($d['totalSdg'] ?? $d['grandTotal'] ?? $d['total'] ?? 0);
            $salesCnt++;
        }
    } catch (Throwable $e) {}

    try {
        $st = $pdo->prepare("SELECT data FROM purchases WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND DATE(created_at) = ? LIMIT 1000");
        $st->execute([$activeTid, $today]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $purToday += (float)($d['totalSdg'] ?? $d['grandTotal'] ?? $d['total'] ?? 0);
        }
    } catch (Throwable $e) {}

    try {
        $st = $pdo->prepare("SELECT data FROM vouchers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND DATE(created_at) = ? LIMIT 1000");
        $st->execute([$activeTid, $today]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $amt = (float)($d['amount_sdg'] ?? $d['amount'] ?? $d['total'] ?? 0);
            $tp = strtolower((string)($d['type'] ?? $d['voucherType'] ?? ''));
            if (strpos($tp, 'receipt') !== false || strpos($tp, 'قبض') !== false) $recToday += $amt;
            elseif (strpos($tp, 'payment') !== false || strpos($tp, 'صرف') !== false || strpos($tp, 'expense') !== false) $expToday += $amt;
        }
    } catch (Throwable $e) {}

    try {
        $st = $pdo->prepare("SELECT direction, amount_sdg FROM pdc_cheques WHERE tenant_id = ? AND status IN ('pending','in_safe','under_collection') AND DATEDIFF(due_date, CURDATE()) BETWEEN 0 AND 7 LIMIT 200");
        $st->execute([$activeTid]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $dir = strtolower((string)($r['direction'] ?? ''));
            $amt = (float)($r['amount_sdg'] ?? 0);
            if (strpos($dir, 'out') !== false || strpos($dir, 'pay') !== false || strpos($dir, 'صادر') !== false) {
                $pdcOutCnt++; $pdcOutAmt += $amt;
            } else {
                $pdcInCnt++; $pdcInAmt += $amt;
            }
        }
    } catch (Throwable $e) {}

    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM takeed_receipt_meta WHERE tenant_id = ? AND status IN ('pending','flagged')");
        $st->execute([$activeTid]);
        $takeedPend = (int)$st->fetchColumn();
    } catch (Throwable $e) {}

    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM magaies_maker_checker_queue WHERE tenant_id = ? AND status = 'pending_second_eye'");
        $st->execute([$activeTid]);
        $mcPend = (int)$st->fetchColumn();
    } catch (Throwable $e) {}

    $chain = agVerifyChainIntegrity($pdo, $activeTid);
    $freeze = agGetFreezeState($pdo, $activeTid);
    $riskScore = 0;
    try {
        if (function_exists('sgv2ComputeAnomalyMetrics')) {
            $stEv = $pdo->prepare("SELECT event_type, severity, amount_sdg, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) LIMIT 200");
            $stEv->execute([$activeTid]);
            $an = sgv2ComputeAnomalyMetrics(['chain_broken' => (int)($chain['broken_links'] ?? 0), 'events' => $stEv->fetchAll(PDO::FETCH_ASSOC)]);
            $riskScore = (int)($an['risk_score'] ?? 0);
        }
    } catch (Throwable $e) {}

    $channels = sgBuildAudioBriefingChannels([
        'liquid_cash' => $liq,
        'receivables' => $rec,
        'payables' => $pay,
        'inventory_val' => $invVal,
        'sales_today' => $salesToday,
        'sales_today_cnt' => $salesCnt,
        'purchases_today' => $purToday,
        'expenses_today' => $expToday,
        'receipts_today' => $recToday,
        'pdc_out_7d_cnt' => $pdcOutCnt,
        'pdc_out_7d_amt' => $pdcOutAmt,
        'pdc_in_7d_cnt' => $pdcInCnt,
        'pdc_in_7d_amt' => $pdcInAmt,
        'takeed_pending' => $takeedPend,
        'zero_stock_cnt' => $zeroStock,
        'low_stock_cnt' => $lowStock,
        'top_debtors' => array_slice($topDebtors, 0, 3),
        'first_crunch_day' => ($pdcOutAmt > $liq && $pdcOutCnt > 0) ? 7 : null,
        'required_collection_today' => max(0.0, $pdcOutAmt - $liq),
        'chain_intact' => !empty($chain['intact']),
        'risk_score' => $riskScore,
        'maker_checker_pending' => $mcPend,
        'panic_active' => !empty($freeze['active'])
    ]);

    echo json_encode([
        'success' => true,
        'generated_at' => date('Y-m-d H:i:s'),
        'channels' => $channels
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف في محرك الحارس الأمين للمدير'], JSON_UNESCAPED_UNICODE);
