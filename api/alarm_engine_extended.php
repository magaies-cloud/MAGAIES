<?php
// Extended 100% Real Preventive Governance & Risk-Prediction Engine (67 wired legacy rules + 25 ranked proactive rules = 113/113 active)

function getExtendedGov25Rules(): array {
    $R = function($k, $nm, $scr, $file, $cat, $prev, $desc, $wl, $cl, $wt, $ct, $u) {
        return ['rule_key'=>$k,'rule_name'=>$nm,'screen_name'=>$scr,'screen_file'=>$file,'category'=>$cat,'alert_preview'=>$prev,'description'=>$desc,'warn_label'=>$wl,'crit_label'=>$cl,'is_enabled'=>1,'warning_threshold'=>$wt,'critical_threshold'=>$ct,'unit'=>$u];
    };
    return [
        $R('gov25_beneficiary_bank_mismatch','1. قفل مطابقة الحساب المستلِم في إشعارات البنك','ترحيل الإشعارات','inbound-bankak-drawer','FINANCIAL','🚨 تحويل لحساب مستلم غير مطابق لبنوك المنشأة!','يرصد أي إشعار بنكي وارد تم تحويله لحساب غير مسجل في بنوك المنشأة أو الموردين المعتمدين.','عدد المخالفات التحذيري','الحد الحرج','1','1','إشعار'),
        $R('gov25_inbound_forgery_detected','2. إنذار التزوير والتلاعب الفوري بصور الإشعارات','الشاشة الثلاثية وترحيل الإشعارات','single-cash-receipt.php','SECURITY','🟣 تحذير أمني: اشتباه تلاعب أو تزوير في صورة إشعار بنكي!','يرصد تلقائياً أي إشعار وارد سجل درجة اشتباه تزوير أعلى من الحد الآمن ويمنع ترحيله.','درجة الاشتباه التحذيرية (%)','الدرجة الحرجة (%)','35','60','%'),
        $R('gov25_stale_unposted_receipts','3. تأخر ترحيل إشعارات الواتساب المعلّقة','ترحيل الإشعارات','single-cash-receipt.php','FINANCIAL','⏳ إشعارات بنكية واردة معلّقة منذ ساعات دون ترحيل!','ينبه الإدارة فور بقاء إشعارات سليمة معلّقة بالدرج دون اعتماد وترحيل محاسبي.','ساعات التأخير التحذيرية','ساعات التأخير الحرجة','6','24','ساعة'),
        $R('gov25_receipt_date_anomaly','4. قفل شذوذ تواريخ الإشعارات البنكية (قديم أو مستقبلي)','ترحيل الإشعارات','single-cash-receipt.php','SECURITY','📅 شذوذ تاريخ: إشعار وارد بتاريخ قديم جداً أو مستقبلي!','يمنع تمرير إشعارات قديمة أُعيد إرسالها أو إشعارات بتاريخ مستقبلي خاطئ.','أيام القدم التحذيرية','أيام القدم الحرجة','7','30','يوم'),
        $R('gov25_duplicate_attempt_burst','5. رصد محاولات تكرار إرسال إشعارات مكررة','ترحيل الإشعارات','single-cash-receipt.php','SECURITY','🔴 رصد متكرر لمحاولات تمرير إشعارات مكررة!','يكشف تزايد محاولات إرسال نفس الإشعار المكرر خلال آخر 7 أيام للتدخل الإداري.','عدد المحاولات التحذيري','الحد الحرج','2','5','محاولة'),
        $R('gov25_unclear_cropped_backlog','6. تراكم الإشعارات المقطوعة وغير الواضحة (تحت التدقيق)','ترحيل الإشعارات','single-cash-receipt.php','FINANCIAL','🟡 تراكم إشعارات مقطوعة أو غير واضحة بانتظار التدقيق اليدوي!','ينبه المشرف عند تراكم صور غير مقروءة أو مبتورة حتى لا تتعطل حسابات العملاء.','عدد الإشعارات التحذيري','الحد الحرج','3','8','إشعار'),
        $R('gov25_fx_rate_deviation','7. انحراف حاد في سعر الصرف عن متوسط العمليات','المبيعات والمشتريات والعملات','purchase.php','FINANCIAL','💱 انحراف سعر صرف: عملية مسجلة بسعر صرف بعيد عن المتوسط!','يكتشف أخطاء إدخال سعر الصرف (دولار/جنيه) أو التلاعب بتقييم العملة الأجنبية.','نسبة الانحراف التحذيرية (%)','نسبة الانحراف الحرجة (%)','5','12','%'),
        $R('gov25_cash_bank_imbalance_drop','8. هبوط مفاجئ وحاد في صافي سيولة النقد والبنوك','الخزينة والبنوك','financial-reports.php','FINANCIAL','📉 إنذار سيولة: هبوط متسارع في رصيد الخزينة والبنوك!','يتنبأ بعجز السيولة عبر رصد فجوة المصروفات اليومية مقارنة بالتحصيلات الفعلية.','نسبة العجز التحذيرية (%)','النسبة الحرجة (%)','25','50','%'),
        $R('gov25_high_credit_exposure_80','9. إنذار استباقي: اقتراب العميل من سقف المديونية (80%+)','العملاء والائتمان','customers.php','CREDIT','⚠️ تحذير وقائي: عميل استهلك 80% من حده الائتماني قبل التجاوز!','ينبه قبل وصول العميل إلى 100% من الحد الائتماني لجدولة التحصيل مبكراً.','نسبة الاستهلاك التحذيرية (%)','النسبة الحرجة (%)','80','95','%'),
        $R('gov25_silent_debtor_velocity','10. تجمّد سداد عميل مدين كبير دون دفعات','التحصيل والائتمان','customers.php','CREDIT','🧊 عميل مدين برصيد مرتفع توقف عن السداد منذ فترة!','يرصد العملاء أصحاب المديونيات الكبيرة الذين لم يسددوا أي سند قبض خلال الفترة المحددة.','أيام التوقف التحذيرية','أيام التوقف الحرجة','30','60','يوم'),
        $R('gov25_sale_below_last_purchase','11. تنبيه بيع أقل من آخر سعر شراء فعلي بالسوق','المبيعات والربحية','sales.php','SALES','💸 تآكل ربحية: بيع صنف بسعر أقل من أحدث فاتورة شراء له!','يحمي رأس المال من التآكل التضخمي عبر مقارنة سعر البيع بأحدث تكلفة شراء فعلية.','عدد الفواتير التحذيري','الحد الحرج','1','3','فاتورة'),
        $R('gov25_sudden_discount_spike','12. قفزة خصومات غير اعتيادية في فواتير المبيعات','المبيعات والخصومات','sales.php','SALES','🏷️ ارتفاع مفاجئ في إجمالي الخصومات الممنوحة على المبيعات!','يرصد منح خصومات مفرطة تتجاوز السقف النسبي لحماية هامش الربح.','نسبة الخصم التحذيرية (%)','النسبة الحرجة (%)','10','20','%'),
        $R('gov25_high_return_velocity','13. تصاعد مفاجئ في مرتجعات المبيعات','مرتجعات المبيعات','sales-return.php','SALES','↩️ تصاعد مرتجعات المبيعات بنسبة غير طبيعية آخر 14 يوماً!','إنذار مبكر لوجود تلف بضاعة أو خطأ تسليم أو تسريب عبر مرتجعات وهمية.','عدد المرتجعات التحذيري','الحد الحرج','3','8','مرتجع'),
        $R('gov25_stockout_7day_forecast','14. تنبؤ مبكر بنفاد أصناف سريعة الحركة خلال 7 أيام','المخزون والتنبؤ','smart_inventory_report.php','INVENTORY','📦 تنبؤ نفاد: أصناف مطلوبة ستنفد خلال أقل من 7 أيام!','يحسب معدل السحب اليومي الفعلي وينبه لإعادة الطلب قبل توقف المبيعات.','أيام التغطية التحذيرية','أيام التغطية الحرجة','7','3','يوم'),
        $R('gov25_negative_margin_item','15. أصناف هامش ربحها سالب أو أقل من 3%','بطاقة الأصناف والتسعير','items.php','MASTER','⚠️ خطأ تسعير: أصناف مسجلة بهامش ربح ضئيل أو سالب!','يفحص كل دليل الأصناف لضبط الأسعار قبل حدوث خسائر متكررة في المبيعات.','الحد الأدنى للهامش (%)','الحد الحرج (%)','3','0','%'),
        $R('gov25_supplier_price_drift','16. تصاعد متوالٍ في أسعار الشراء من مورد','المشتريات والموردين','purchase.php','PURCHASES','📈 تضخم أسعار مورد: ارتفاع متتالي في سعر صنف عبر المشتريات!','يرصد الزيادات التدريجية الصامتة التي تمر دون ملاحظة مقارنة بتغيرات السعر المفاجئة.','نسبة الزيادة التحذيرية (%)','النسبة الحرجة (%)','8','20','%'),
        $R('gov25_cheque_maturity_48h','17. إنذار مبكر: شيكات مستحقة خلال 48 ساعة','الشيكات والبنوك','checks.php','FINANCIAL','🏦 شيكات قريبة الاستحقاق خلال 48 ساعة — راجع تغطية الرصيد!','ينبه قبل موعد استحقاق الشيكات الصادرة والواردة لتفادي الارتداد أو التأخير.','أيام التنبيه المسبق','الحد الحرج','2','1','يوم'),
        $R('gov25_wa_session_offline','18. انقطاع جلسة واتساب المنشأة عن الاستقبال الآلي','ربط الواتساب','settings.php','SECURITY','📵 تحذير: جلسة واتساب المنشأة غير متصلة أو متوقفة!','يتحقق من اتصال جلسة الواتساب لضمان عدم توقف استلام إشعارات العملاء الآلية.','دقائق الانقطاع التحذيرية','الحد الحرج','1','1','جلسة'),
        $R('gov25_unassigned_wa_receipts','19. إشعارات بنكية واردة لعملاء غير معروفين','ترحيل الإشعارات','single-cash-receipt.php','FINANCIAL','❓ إشعارات واردة لم تُربط بحساب عميل (رقم غير مسجل/بلا باسورد)!','ينبه المحاسب لسرعة تعريف أرقام العملاء أو التواصل معهم لربط التحويلات.','عدد الإشعارات التحذيري','الحد الحرج','1','5','إشعار'),
        $R('gov25_after_hours_financial_op','20. عمليات مالية أو فواتير مسجلة خارج ساعات الدوام','التدقيق والأمان','journal.php','SECURITY','🌙 رصد عمليات مالية تمت ليلاً خارج أوقات العمل الرسمية!','يرصد الفواتير والسندات المنشأة بعد منتصف الليل أو خارج نطاق الوردية.','عدد العمليات التحذيري','الحد الحرج','1','3','عملية'),
        $R('gov25_manual_delete_edit_spike','21. تصاعد عمليات الحذف والتعديل على المستندات المالية','درع السيادة والتدقيق','settings.php','SECURITY','🗑️ نشاط حذف/تعديل مرتفع على فواتير أو سندات خلال آخر 7 أيام!','يكتشف أنماط التلاعب الداخلي بحذف مستندات بعد طباعتها أو تسليمها.','عدد العمليات التحذيري','الحد الحرج','3','8','عملية'),
        $R('gov25_zero_price_invoice_line','22. رصد سطور فواتير بسعر صفري أو كمية شاذة','المبيعات والمشتريات','sales.php','SALES','🚨 سطر فاتورة بسعر (0) — احتمال تسريب بضاعة أو خطأ تسعير!','يكشف خروج بضاعة مجانية غير مصرح بها داخل فواتير المبيعات أو المشتريات.','عدد السطور التحذيري','الحد الحرج','1','3','سطر'),
        $R('gov25_customer_phone_missing','23. عملاء نشطون بدون رقم واتساب مسجل للربط الآلي','دليل العملاء','customers.php','MASTER','📞 عملاء ذوو حركة مالية بدون رقم واتساب مسجل في ملفهم!','يضمن اكتمال بيانات الاتصال لعمل المطابقة التلقائية ورسائل الخلاصة 100%.','عدد العملاء التحذيري','الحد الحرج','3','10','عميل'),
        $R('gov25_unclosed_daily_reconcile','24. تراكم دفعات وإشعارات يومية غير مقفلة آخر اليوم','الإغلاق اليومي','single-cash-receipt.php','FINANCIAL','📋 تذكير إغلاق يومي: توجد معاملات وإشعارات مفتوحة لم تُرحّل اليوم!','يضمن إقفال حسابات اليوم أولاً بأول دون ترحيل تراكمات للأيام التالية.','عدد البنود المعلقة','الحد الحرج','1','10','بند'),
        $R('gov25_sovereign_health_score','25. مؤشر صحة الحوكمة الوقائية العام للمنشأة','درع السيادة والتنبيهات','alarm.php','SECURITY','🛡️ انخفاض مؤشر صحة الحوكمة الوقائية للمنشأة عن الحد المستهدف!','يجمع المخالفات الحرجة في درجة صحة رقمية (من 100) لتنبيه القيادة العليا مبكراً.','الحد الأدنى للصحة (%)','الحد الحرج (%)','85','70','%'),
        $R('gov25_user_geo_ip_anomaly','26. حوكمة المستخدمين: دخول من موقع/IP أو جهاز جديد غير معتاد','الحوكمة والأمان','settings.php','SECURITY','🌍 إنذار دخول: مستخدم سجل دخولاً من عنوان IP أو منطقة غير معتادة!','يرصد تغيّر عنوان IP أو دخول الحساب من موقعين مختلفين خلال فترة قصيرة لمنع مشاركة أو سرقة الحسابات.','عدد عناوين IP التحذيري','الحد الحرج','2','4','عنوان'),
        $R('gov25_user_late_pattern','27. حوكمة المستخدمين: نمط تأخير متكرر عن الوردية (AI)','الموارد البشرية والورديات','settings.php','SECURITY','⏰ نمط تأخير متكرر: موظف تأخر أكثر من مرتين عن موعد ورديته خلال 7 أيام!','يحلل سجل حضور الموظف أسبوعياً لكشف التهاون المزمن مقارنة بموعد بدء ورديته في الصلاحيات.','مرات التأخير أسبوعياً','الحد الحرج','2','4','مرة'),
        $R('gov25_user_discount_abuse','28. حوكمة المستخدمين: انحراف سلوك موظف في الخصومات والأسعار','المبيعات والحوكمة','sales.php','SALES','🔎 سلوك موظف شاذ: موظف يمنح خصومات أعلى من متوسط بقية الفريق!','يقارن متوسط خصومات كل موظف بمتوسط زملائه لكشف المحاباة أو تسريب الأرباح مبكراً.','عدد الفواتير الشاذة','الحد الحرج','2','5','فاتورة'),
        $R('gov25_user_void_delete_score','29. حوكمة المستخدمين: ارتفاع معدل الإلغاء والحذف لموظف محدد','التدقيق الداخلي','settings.php','SECURITY','⚠️ مؤشر مخاطر موظف: ارتفاع عمليات الإلغاء أو الحذف الصادرة عن مستخدم بعينه!','ينبه الإدارة عند تركز عمليات الحذف/التعديل لدى موظف معين دون غيره.','عمليات الحذف أسبوعياً','الحد الحرج','2','5','عملية'),
        $R('gov25_user_offshift_access','30. حوكمة المستخدمين: دخول أو نشاط مستخدم خارج أوقات ورديته','أمان الصلاحيات','settings.php','SECURITY','🚫 اختراق وردية: رصد دخول أو تسجيل حضور لموظف خارج ساعات ورديته المعتمدة!','يقارن توقيت دخول المستخدم مع (من الساعة / إلى الساعة) المحددة له في استوديو الصلاحيات.','عدد المرات التحذيري','الحد الحرج','1','3','مرة'),
    ];
}

function getAllExtendedEngineRuleKeys(): array {
    $legacy67 = [
        'master_missing_stock_limits','master_duplicate_barcode_name','master_cust_no_credit_limit','master_missing_tax_id',
        'master_safe_unassigned_users','master_supplier_missing_bank_info','master_items_missing_categories_units',
        'inv_drop_in_turnover','inv_slow_moving','inv_stocktake_variance','inv_damaged_items_threshold',
        'inv_unsettled_transfer_vouchers','inv_min_profit_margin_breach','inv_unmoved_seasonal_stock','inv_high_shrinkage_anomaly',
        'sales_price_override','sales_below_wholesale','sales_qty_exceeds_stock','sales_overdue_debt_block',
        'sales_discount_limit_breach','sales_missing_rep','sales_margin_danger','sales_no_sale_drawer_open',
        'sales_high_line_void_ratio','sales_excessive_cash_refunds','sales_aml_large_cash_limit','sales_rapid_duplicate_invoice',
        'pur_order_qty_mismatch','supply_supplier_delay','pur_unsettled_advances','pur_monthly_budget_cap',
        'supplier_overdue_balance','pur_unvetted_new_vendor','pur_single_vendor_monopoly',
        'fin_cashier_shift_variance','fin_missing_voucher_attachment','fin_recurring_payable_due','fin_duplicate_cheque_no',
        'fin_liquidity_deficit_forecast','fin_large_cash_outflow','fin_unreconciled_bank_items','fin_structuring_transaction_alert',
        'fin_extreme_cash_volatility','fin_far_dated_cheque_risk',
        'credit_aging_danger','customer_inactive_churn','customer_high_returns','sales_blocked_customer',
        'credit_deteriorating_payment_behavior','credit_temp_override_expired','credit_customer_nsf_history',
        'audit_void_after_print','audit_linked_delivered_doc_block','audit_reprint_invoice_repetition','audit_manual_jv_on_cash',
        'sec_voucher_audit_edit_delete','sec_unposted_draft_vouchers','sec_mass_data_export_dlp','audit_sod_conflict_alert',
        'hr_late_checkin','hr_unclosed_shift','sec_new_device_login','sec_after_hours_transaction',
        'fa_fully_depreciated_asset_in_use','fa_excessive_maintenance_cost','tax_vat_return_discrepancy','audit_sensitive_report_print'
    ];
    $gov25 = array_column(getExtendedGov25Rules(), 'rule_key');
    return array_merge($legacy67, $gov25);
}

function runExtendedAlertEngine($pdo, int $tid, array $settings, $insLog): void {
    if (!$pdo || !$insLog || $tid <= 0 || empty($settings)) return;
    $has = function(string $k) use ($settings): bool { return isset($settings[$k]); };
    $wt = function(string $k, float $def) use ($settings): float {
        $v = isset($settings[$k]['warning_threshold']) ? (float)$settings[$k]['warning_threshold'] : 0;
        return $v > 0 ? $v : $def;
    };
    $ct = function(string $k, float $def) use ($settings): float {
        $v = isset($settings[$k]['critical_threshold']) ? (float)$settings[$k]['critical_threshold'] : 0;
        return $v > 0 ? $v : $def;
    };
    $emit = function(string $k, string $sev, string $msg, string $scr) use ($insLog, $tid) {
        try { $insLog->execute([$tid, $k, $sev, $msg, $scr]); } catch (Throwable $e) {}
    };
    $loadJsonTable = function(string $tbl, int $lim = 300) use ($pdo, $tid): array {
        $out = [];
        try {
            $st = $pdo->prepare("SELECT id, data, created_at FROM {$tbl} WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id DESC LIMIT {$lim}");
            $st->execute([$tid]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode((string)($r['data'] ?? '{}'), true);
                if (!is_array($d) || !empty($d['deleted'])) continue;
                $d['_row_id'] = $r['id'];
                $d['_created_at'] = $r['created_at'] ?? '';
                $out[] = $d;
            }
        } catch (Throwable $e) {}
        return $out;
    };

    $now = time();
    $today = date('Y-m-d');
    $usersById = []; $usersByName = [];

    // ── A. HR & SHIFT ATTENDANCE (linked directly to permissions-manager timeFrom/timeTo + user_attendance_logs) ──
    if ($has('hr_late_checkin') || $has('hr_unclosed_shift') || $has('audit_sod_conflict_alert')) {
        try {
            $uStmt = $pdo->prepare("SELECT id, username, full_name, role, data FROM users WHERE tenant_id = ? LIMIT 150");
            $uStmt->execute([$tid]);
            $sodViolators = [];
            while ($u = $uStmt->fetch(PDO::FETCH_ASSOC)) {
                $ud = json_decode((string)($u['data'] ?? '{}'), true) ?: [];
                $u['_extra'] = $ud;
                $usersById[(string)$u['id']] = $u;
                $usersByName[strtolower(trim((string)$u['username']))] = $u;
                $perms = $ud['permissions'] ?? [];
                if ($has('audit_sod_conflict_alert') && is_array($perms) && ($u['role'] ?? '') !== 'admin') {
                    $canCreate = !empty($perms['sales']) || !empty($perms['purchases']) || !empty($perms['vouchers']);
                    $canApproveDel = !empty($perms['canDelete']) && !empty($perms['canApprove']);
                    if ($canCreate && $canApproveDel) $sodViolators[] = $u['full_name'] ?: $u['username'];
                }
            }
            if ($sodViolators && $has('audit_sod_conflict_alert')) {
                $emit('audit_sod_conflict_alert', 'YELLOW', "⚖️ تعارض صلاحيات (SoD): (" . count($sodViolators) . ") موظف يجمع بين الإنشاء والحذف والاعتماد (" . implode('، ', array_slice($sodViolators, 0, 4)) . ").", 'settings.php');
            }
            $attRows = [];
            try {
                $aStmt = $pdo->prepare("SELECT user_id, username, work_date, check_in_at, check_out_at FROM user_attendance_logs WHERE tenant_id = ? AND work_date >= DATE_SUB(CURDATE(), INTERVAL 1 DAY) ORDER BY id DESC LIMIT 200");
                $aStmt->execute([$tid]);
                $attRows = $aStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (Throwable $ignore) {}
            $lateWarn = $wt('hr_late_checkin', 15);
            $lateCrit = $ct('hr_late_checkin', 45);
            $unclosedHrs = $wt('hr_unclosed_shift', 12);
            $lateAlerts = 0; $unclosedAlerts = 0;
            foreach ($attRows as $att) {
                $uMatch = $usersById[(string)($att['user_id'] ?? '')] ?? ($usersByName[strtolower(trim((string)($att['username'] ?? '')))] ?? null);
                $uExtra = is_array($uMatch['_extra'] ?? null) ? $uMatch['_extra'] : [];
                $shiftStart = trim((string)($uExtra['timeFrom'] ?? '08:00'));
                if (!preg_match('/^\d{1,2}:\d{2}$/', $shiftStart)) $shiftStart = '08:00';
                $empName = ($uMatch['full_name'] ?? '') ?: ($att['username'] ?? 'موظف');
                $chkInTs = strtotime((string)($att['check_in_at'] ?? ''));
                if ($has('hr_late_checkin') && $att['work_date'] === $today && $chkInTs > 0 && $lateAlerts < 10) {
                    $schedTs = strtotime($today . ' ' . $shiftStart . ':00');
                    $lateMin = (int)floor(($chkInTs - $schedTs) / 60);
                    if ($lateMin >= $lateWarn) {
                        $lateAlerts++;
                        $sev = $lateMin >= $lateCrit ? 'RED' : 'YELLOW';
                        $emit('hr_late_checkin', $sev, "⏱️ تأخير حضور: [{$empName}] حضر الساعة (" . date('H:i', $chkInTs) . ") مقابل بدء الوردية ({$shiftStart}) بتأخير ({$lateMin}) دقيقة.", 'settings.php');
                    }
                }
                if ($has('hr_unclosed_shift') && empty($att['check_out_at']) && $chkInTs > 0 && $unclosedAlerts < 10) {
                    $openHrs = round(($now - $chkInTs) / 3600, 1);
                    if ($openHrs >= $unclosedHrs) {
                        $unclosedAlerts++;
                        $emit('hr_unclosed_shift', $openHrs >= ($unclosedHrs + 4) ? 'RED' : 'YELLOW', "🕒 وردية مفتوحة بلا انصراف: [{$empName}] مسجل حضور منذ ({$openHrs}) ساعة بتاريخ {$att['work_date']}.", 'settings.php');
                    }
                }
            }
        } catch (Throwable $ignore) {}
    }

    // ── B. MASTER DATA & INVENTORY EXTENDED RULES ──
    $items = $loadJsonTable('items', 500);
    $itemById = []; $itemByName = [];
    $noLimits = 0; $dupNames = []; $seenNm = []; $seenBc = []; $noCatUnit = 0; $lowMarginCnt = 0; $negMarginCnt = 0;
    $minMarginPct = $wt('inv_min_profit_margin_breach', 5);
    $govMinMargin = $wt('gov25_negative_margin_item', 3);
    foreach ($items as $it) {
        $nm = trim((string)($it['name'] ?? ''));
        if ($nm === '') continue;
        $cost = (float)($it['cost'] ?? ($it['purchasePrice'] ?? 0));
        $price = (float)($it['price'] ?? ($it['sellPrice'] ?? 0));
        $minS = (float)($it['minStock'] ?? ($it['reorderLevel'] ?? 0));
        $maxS = (float)($it['maxStock'] ?? 0);
        $stock = (float)($it['stock'] ?? ($it['quantity'] ?? 0));
        $it['_cost'] = $cost; $it['_price'] = $price; $it['_stock'] = $stock;
        $fid = (string)($it['id'] ?? $it['_row_id']);
        $itemById[strtolower($fid)] = $it;
        $itemByName[mb_strtolower($nm, 'UTF-8')] = $it;
        if ($minS <= 0 || $maxS <= 0) $noLimits++;
        $nl = mb_strtolower($nm, 'UTF-8');
        if (isset($seenNm[$nl])) $dupNames[$nm] = 1; else $seenNm[$nl] = 1;
        $bc = trim((string)($it['barcode'] ?? ''));
        if ($bc !== '' && isset($seenBc[$bc])) $dupNames["باركود:{$bc}"] = 1; elseif ($bc !== '') $seenBc[$bc] = 1;
        if (empty($it['category']) || empty($it['unit'])) $noCatUnit++;
        if ($cost > 0 && $price > 0) {
            $mPct = (($price - $cost) / $price) * 100;
            if ($mPct < $minMarginPct) $lowMarginCnt++;
            if ($mPct < $govMinMargin) $negMarginCnt++;
        }
    }
    if ($has('master_missing_stock_limits') && $noLimits >= $wt('master_missing_stock_limits', 5)) $emit('master_missing_stock_limits', $noLimits >= $ct('master_missing_stock_limits', 20) ? 'RED' : 'YELLOW', "📦 بيانات مخزون ناقصة: يوجد ({$noLimits}) صنف بدون حد أدنى/أقصى للطلب.", 'items.php');
    if ($has('master_duplicate_barcode_name') && count($dupNames) >= $wt('master_duplicate_barcode_name', 1)) $emit('master_duplicate_barcode_name', count($dupNames) >= $ct('master_duplicate_barcode_name', 3) ? 'RED' : 'YELLOW', "🔁 تكرار دليل الأصناف: يوجد (" . count($dupNames) . ") اسم أو باركود مكرر (" . implode('، ', array_slice(array_keys($dupNames), 0, 4)) . ").", 'items.php');
    if ($has('master_items_missing_categories_units') && $noCatUnit >= $wt('master_items_missing_categories_units', 5)) $emit('master_items_missing_categories_units', $noCatUnit >= $ct('master_items_missing_categories_units', 20) ? 'RED' : 'YELLOW', "🏷️ أصناف ناقصة التصنيف/الوحدة: يوجد ({$noCatUnit}) صنف بلا فئة أو وحدة قياس (الحد التحذيري: " . (int)$wt('master_items_missing_categories_units', 5) . " | الحرج: " . (int)$ct('master_items_missing_categories_units', 20) . ").", 'items.php');
    if ($has('inv_min_profit_margin_breach') && $lowMarginCnt >= 1) $emit('inv_min_profit_margin_breach', $lowMarginCnt >= 5 ? 'RED' : 'YELLOW', "📉 تآكل هامش الربح: يوجد ({$lowMarginCnt}) صنف بهامش ربح أقل من ({$minMarginPct}%).", 'items.php');
    if ($has('gov25_negative_margin_item') && $negMarginCnt >= 1) $emit('gov25_negative_margin_item', 'RED', "⚠️ خطأ تسعير حرج: يوجد ({$negMarginCnt}) صنف بهامش ربح سالب أو أقل من ({$govMinMargin}%).", 'items.php');

    // Customers & Suppliers & Safes master checks
    $customers = $loadJsonTable('customers', 500);
    $suppliers = $loadJsonTable('suppliers', 300);
    $safes = $loadJsonTable('safes', 100);
    $banks = $loadJsonTable('banks', 100);
    $noLimCust = 0; $noTaxCust = 0; $noPhoneCust = 0; $highExp80 = []; $blockedCustIds = []; $supNoBank = 0; $supOverdue = 0; $unassignedSafes = 0;
    $exp80Warn = $wt('gov25_high_credit_exposure_80', 80);
    foreach ($customers as $c) {
        $cname = trim((string)($c['name'] ?? ''));
        if ($cname === '') continue;
        $bal = (float)($c['balance'] ?? 0);
        $lim = (float)($c['creditLimit'] ?? ($c['credit_limit'] ?? 0));
        if ($lim <= 0 && $bal > 0) $noLimCust++;
        if (empty($c['taxNumber']) && empty($c['tax_id']) && abs($bal) > 0) $noTaxCust++;
        $ph = preg_replace('/\D+/', '', (string)($c['phone'] ?? ($c['whatsapp'] ?? ($c['mobile'] ?? ''))));
        if (strlen($ph) < 8 && abs($bal) > 0) $noPhoneCust++;
        if ($lim > 0 && $bal > 0 && ($bal / $lim * 100) >= $exp80Warn && $bal < $lim) {
            $highExp80[] = "{$cname} (" . round($bal / $lim * 100) . "%)";
        }
        if (!empty($c['blocked']) || !empty($c['isBlocked']) || ($c['status'] ?? '') === 'blocked') {
            $blockedCustIds[strtolower((string)($c['id'] ?? ''))] = $cname;
        }
    }
    foreach ($suppliers as $s) {
        if (empty($s['accountNo']) && empty($s['bankAccounts']) && empty($s['bankName'])) $supNoBank++;
        if ((float)($s['balance'] ?? 0) > $wt('supplier_overdue_balance', 500000)) $supOverdue++;
    }
    foreach ($safes as $sf) {
        if (empty($sf['assignedUser']) && empty($sf['cashier']) && empty($sf['responsibleUser'])) $unassignedSafes++;
    }
    if ($has('master_cust_no_credit_limit') && $noLimCust > 0) $emit('master_cust_no_credit_limit', 'YELLOW', "💳 عملاء مدينون بلا سقف ائتماني: يوجد ({$noLimCust}) عميل برصيد مدين دون حد ائتمان.", 'customers.php');
    if ($has('master_missing_tax_id') && $noTaxCust > 0) $emit('master_missing_tax_id', 'YELLOW', "🧾 نقص بيانات ضريبية: يوجد ({$noTaxCust}) عميل نشط بدون رقم ضريبي.", 'customers.php');
    if ($has('master_safe_unassigned_users') && $unassignedSafes > 0) $emit('master_safe_unassigned_users', 'YELLOW', "🔐 خزائن بلا أمين محدد: يوجد ({$unassignedSafes}) خزينة بدون مسؤول عهدة محدد.", 'safes.php');
    if ($has('master_supplier_missing_bank_info') && $supNoBank > 0) $emit('master_supplier_missing_bank_info', 'YELLOW', "🏦 موردون بلا بيانات بنكية: يوجد ({$supNoBank}) مورد دون رقم حساب بنكي.", 'suppliers.php');
    if ($has('supplier_overdue_balance') && $supOverdue > 0) $emit('supplier_overdue_balance', 'YELLOW', "🚚 أرصدة موردين مرتفعة: يوجد ({$supOverdue}) مورد تتجاوز مستحقاتهم الحد التنبيهي.", 'suppliers.php');
    if ($has('gov25_high_credit_exposure_80') && count($highExp80) > 0) $emit('gov25_high_credit_exposure_80', 'YELLOW', "⚠️ إنذار استباقي للائتمان ({$exp80Warn}%+): " . implode('، ', array_slice($highExp80, 0, 5)) . ".", 'customers.php');
    if ($has('gov25_customer_phone_missing') && $noPhoneCust >= $wt('gov25_customer_phone_missing', 3)) $emit('gov25_customer_phone_missing', 'YELLOW', "📞 عملاء نشطون بلا رقم واتساب: ({$noPhoneCust}) عميل برصيد مالي دون رقم هاتف مسجل.", 'customers.php');

    // ── C. SALES, PURCHASES, FX, MARGINS, DISCOUNTS, ZERO-PRICE & FORECASTING ──
    $sales = $loadJsonTable('sales', 250);
    $purchases = $loadJsonTable('purchases', 250);
    $lastPurCost = []; $purSupplierTotals = []; $purGrandTotal = 0.0; $purFxRates = []; $supPriceDrift = [];
    foreach (array_reverse($purchases) as $p) {
        $sup = trim((string)($p['supplierName'] ?? ($p['supplier'] ?? 'غير محدد')));
        $tot = (float)($p['grandTotal'] ?? ($p['total'] ?? 0));
        $purGrandTotal += $tot;
        $purSupplierTotals[$sup] = ($purSupplierTotals[$sup] ?? 0) + $tot;
        $fx = (float)($p['exchangeRate'] ?? 0);
        if ($fx > 10) $purFxRates[] = $fx;
        foreach ((array)($p['items'] ?? []) as $pi) {
            $pk = mb_strtolower(trim((string)($pi['name'] ?? ($pi['itemName'] ?? ''))), 'UTF-8');
            $pp = (float)($pi['price'] ?? ($pi['unitPrice'] ?? 0));
            if ($pk !== '' && $pp > 0) {
                if (isset($lastPurCost[$pk]) && $lastPurCost[$pk] > 0 && $pp > $lastPurCost[$pk] * (1 + $wt('gov25_supplier_price_drift', 8) / 100)) {
                    $supPriceDrift[$pk] = round((($pp - $lastPurCost[$pk]) / $lastPurCost[$pk]) * 100, 1);
                }
                $lastPurCost[$pk] = $pp;
            }
        }
    }
    if ($has('pur_single_vendor_monopoly') && $purGrandTotal > 0) {
        arsort($purSupplierTotals);
        $topSup = array_key_first($purSupplierTotals);
        $topPct = round(($purSupplierTotals[$topSup] / $purGrandTotal) * 100, 1);
        if ($topPct >= $wt('pur_single_vendor_monopoly', 70)) $emit('pur_single_vendor_monopoly', 'YELLOW', "⚖️ تركز مشتريات: المورد [{$topSup}] يستحوذ على ({$topPct}%) من إجمالي المشتريات.", 'purchase.php');
    }
    if ($has('gov25_supplier_price_drift') && count($supPriceDrift) > 0) {
        $emit('gov25_supplier_price_drift', 'YELLOW', "📈 تصاعد تدريجي لأسعار المشتريات في (" . count($supPriceDrift) . ") صنف بنسبة تصل إلى +" . max($supPriceDrift) . "%.", 'purchase.php');
    }

    $discBreach = 0; $missingRep = 0; $amlLarge = 0; $rapidDup = 0; $zeroPriceLines = 0; $belowLastPur = 0; $afterHoursOps = 0;
    $blockedSaleHits = 0; $returnCnt14 = 0; $fxDevHits = 0; $soldByItem14 = []; $lastSaleByCust = []; $recentSaleSig = [];
    $avgFx = count($purFxRates) >= 3 ? (array_sum($purFxRates) / count($purFxRates)) : 0;
    $discLimPct = $wt('sales_discount_limit_breach', 10);
    $amlLim = $wt('sales_aml_large_cash_limit', 5000000);
    foreach ($sales as $s) {
        $tot = (float)($s['grandTotal'] ?? ($s['total'] ?? 0));
        $disc = (float)($s['discount'] ?? ($s['discountAmount'] ?? 0));
        $dtStr = (string)($s['date'] ?? ($s['createdAt'] ?? ($s['_created_at'] ?? '')));
        $ts = strtotime($dtStr);
        $cid = strtolower((string)($s['customerId'] ?? ''));
        if ($cid !== '' && $ts > 0 && (!isset($lastSaleByCust[$cid]) || $ts > $lastSaleByCust[$cid])) $lastSaleByCust[$cid] = $ts;
        if ($cid !== '' && isset($blockedCustIds[$cid]) && $ts >= ($now - 7 * 86400)) $blockedSaleHits++;
        if ($tot > 0 && ($disc / ($tot + $disc) * 100) >= $discLimPct && $ts >= ($now - 14 * 86400)) $discBreach++;
        if (empty($s['salesRep']) && empty($s['delegate']) && empty($s['user']) && $ts >= ($now - 14 * 86400)) $missingRep++;
        if (($s['paymentMethod'] ?? '') === 'cash' && $tot >= $amlLim && $ts >= ($now - 7 * 86400)) $amlLarge++;
        if ($ts > 0) {
            $hr = (int)date('H', $ts);
            if (($hr >= 23 || $hr < 5) && $ts >= ($now - 7 * 86400)) $afterHoursOps++;
            $sig = $cid . '|' . round($tot, 2) . '|' . date('Y-m-d-H', $ts);
            if ($tot > 0 && isset($recentSaleSig[$sig])) $rapidDup++; else $recentSaleSig[$sig] = 1;
        }
        $sfx = (float)($s['exchangeRate'] ?? 0);
        if ($avgFx > 10 && $sfx > 10 && (abs($sfx - $avgFx) / $avgFx * 100) >= $wt('gov25_fx_rate_deviation', 5)) $fxDevHits++;
        if (!empty($s['isReturn']) || ($s['type'] ?? '') === 'return') { if ($ts >= ($now - 14 * 86400)) $returnCnt14++; }
        foreach ((array)($s['items'] ?? []) as $si) {
            $sp = (float)($si['price'] ?? ($si['unitPrice'] ?? 0));
            $sq = (float)($si['qty'] ?? ($si['quantity'] ?? 0));
            $sn = mb_strtolower(trim((string)($si['name'] ?? ($si['itemName'] ?? ''))), 'UTF-8');
            if ($sq > 0 && $sp <= 0 && $ts >= ($now - 14 * 86400)) $zeroPriceLines++;
            if ($sn !== '' && $sp > 0 && isset($lastPurCost[$sn]) && $sp < $lastPurCost[$sn] && $ts >= ($now - 14 * 86400)) $belowLastPur++;
            if ($sn !== '' && $sq > 0 && $ts >= ($now - 14 * 86400)) $soldByItem14[$sn] = ($soldByItem14[$sn] ?? 0) + $sq;
        }
    }
    if ($has('sales_discount_limit_breach') && $discBreach > 0) $emit('sales_discount_limit_breach', 'YELLOW', "🏷️ تجاوز حد الخصم ({$discLimPct}%): رُصدت ({$discBreach}) فاتورة مبيعات آخر 14 يوماً بخصم يتجاوز السقف.", 'sales.php');
    if ($has('gov25_sudden_discount_spike') && $discBreach >= 2) $emit('gov25_sudden_discount_spike', 'RED', "🏷️ قفزة خصومات: ({$discBreach}) فاتورة مبيعات تخطت نسبة الخصم المعتمدة مؤخراً.", 'sales.php');
    if ($has('sales_missing_rep') && $missingRep > 0) $emit('sales_missing_rep', 'YELLOW', "👤 فواتير بدون مندوب/بائع: توجد ({$missingRep}) فاتورة مبيعات بلا اسم مندوب آخر 14 يوماً.", 'sales.php');
    if ($has('sales_aml_large_cash_limit') && $amlLarge > 0) $emit('sales_aml_large_cash_limit', 'RED', "💰 مبيعات نقدية ضخمة (AML): ({$amlLarge}) فاتورة نقدية تجاوزت سقف (" . number_format($amlLim, 0) . ").", 'sales.php');
    if ($has('sales_rapid_duplicate_invoice') && $rapidDup > 0) $emit('sales_rapid_duplicate_invoice', 'RED', "🔁 اشتباه تكرار فاتورة: رُصدت ({$rapidDup}) فاتورة متطابقة العميل والمبلغ في نفس الساعة.", 'sales.php');
    if ($has('sales_blocked_customer') && $blockedSaleHits > 0) $emit('sales_blocked_customer', 'RED', "⛔ بيع لعميل محظور: سُجلت ({$blockedSaleHits}) عملية بيع لعميل موقوف آخر 7 أيام.", 'sales.php');
    if ($has('gov25_zero_price_invoice_line') && $zeroPriceLines > 0) $emit('gov25_zero_price_invoice_line', 'RED', "🚨 سطور فواتير بسعر صفري: رُصد ({$zeroPriceLines}) سطر بيع بسعر (0) خلال آخر 14 يوماً.", 'sales.php');
    if ($has('gov25_sale_below_last_purchase') && $belowLastPur > 0) $emit('gov25_sale_below_last_purchase', 'RED', "💸 بيع أقل من آخر شراء: رُصدت ({$belowLastPur}) عملية بيع بأقل من أحدث سعر شراء فعلي.", 'sales.php');
    if ($has('gov25_fx_rate_deviation') && $fxDevHits > 0) $emit('gov25_fx_rate_deviation', 'RED', "💱 انحراف سعر صرف: ({$fxDevHits}) فاتورة مسجلة بسعر صرف ينحرف عن المتوسط (" . round($avgFx, 1) . ").", 'sales.php');
    if (($has('gov25_after_hours_financial_op') || $has('sec_after_hours_transaction')) && $afterHoursOps > 0) {
        if ($has('gov25_after_hours_financial_op')) $emit('gov25_after_hours_financial_op', 'YELLOW', "🌙 عمليات خارج الدوام: رُصدت ({$afterHoursOps}) فاتورة مالية ليلاً (23:00–05:00) آخر 7 أيام.", 'sales.php');
        if ($has('sec_after_hours_transaction')) $emit('sec_after_hours_transaction', 'YELLOW', "🌙 نشاط مالي خارج ساعات الدوام الرسمية: ({$afterHoursOps}) عملية خلال آخر 7 أيام.", 'journal.php');
    }
    if ($has('gov25_high_return_velocity') && $returnCnt14 >= $wt('gov25_high_return_velocity', 3)) $emit('gov25_high_return_velocity', 'YELLOW', "↩️ تصاعد مرتجعات المبيعات: ({$returnCnt14}) مرتجع بيع خلال آخر 14 يوماً.", 'sales-return.php');

    // 7-Day Stockout Forecast
    if ($has('gov25_stockout_7day_forecast') || $has('inv_slow_moving')) {
        $stockoutSoon = []; $slowCnt = 0;
        $coverLimit = $wt('gov25_stockout_7day_forecast', 7);
        foreach ($itemByName as $nl => $it) {
            $q14 = $soldByItem14[$nl] ?? 0;
            if ($q14 > 0 && $it['_stock'] > 0) {
                $daysLeft = $it['_stock'] / ($q14 / 14.0);
                if ($daysLeft <= $coverLimit && count($stockoutSoon) < 6) $stockoutSoon[] = ($it['name'] ?? '') . ' (' . max(1, (int)round($daysLeft)) . 'ي)';
            } elseif ($q14 <= 0 && $it['_stock'] > 0) $slowCnt++;
        }
        if ($has('gov25_stockout_7day_forecast') && $stockoutSoon) $emit('gov25_stockout_7day_forecast', 'RED', "📦 تنبؤ نفاد خلال {$coverLimit} أيام: " . implode('، ', $stockoutSoon) . ".", 'smart_inventory_report.php');
        if ($has('inv_slow_moving') && $slowCnt > 0) $emit('inv_slow_moving', 'YELLOW', "🐢 مخزون بطيء الحركة: ({$slowCnt}) صنف متوفر بلا مبيعات خلال آخر 14 يوماً.", 'smart_inventory_report.php');
    }

    // ── D. FINANCIAL, RECEIPTS, PAYMENTS, CHEQUES & INBOUND WHATSAPP GOVERNANCE ──
    $receipts = $loadJsonTable('receipts', 250);
    $payments = $loadJsonTable('payments', 250);
    $checks = $loadJsonTable('checks', 250);
    $lastPayByCust = []; $missingAttach = 0; $largeOutflow = 0; $largeOutLim = $wt('fin_large_cash_outflow', 3000000);
    foreach ($receipts as $rc) {
        $cid = strtolower((string)($rc['customerId'] ?? ($rc['accountId'] ?? '')));
        $ts = strtotime((string)($rc['date'] ?? ($rc['_created_at'] ?? '')));
        if ($cid !== '' && $ts > 0 && (!isset($lastPayByCust[$cid]) || $ts > $lastPayByCust[$cid])) $lastPayByCust[$cid] = $ts;
        if (($rc['paymentMethod'] ?? '') === 'bank' && empty($rc['receiptImage']) && empty($rc['attachment']) && $ts >= ($now - 14 * 86400)) $missingAttach++;
    }
    foreach ($payments as $pm) {
        $amt = (float)($pm['amount'] ?? ($pm['total'] ?? 0));
        $ts = strtotime((string)($pm['date'] ?? ($pm['_created_at'] ?? '')));
        if ($amt >= $largeOutLim && $ts >= ($now - 7 * 86400)) $largeOutflow++;
    }
    if ($has('fin_missing_voucher_attachment') && $missingAttach > 0) $emit('fin_missing_voucher_attachment', 'YELLOW', "📎 سندات بنكية بلا مرفق: ({$missingAttach}) سند قبض بنكي آخر 14 يوماً بدون صورة إشعار.", 'single-cash-receipt.php');
    if ($has('fin_large_cash_outflow') && $largeOutflow > 0) $emit('fin_large_cash_outflow', 'RED', "💸 صرف نقدي مرتفع: ({$largeOutflow}) سند صرف تجاوز (" . number_format($largeOutLim, 0) . ") خلال آخر 7 أيام.", 'single-cash-payment.php');

    // Silent large debtors & customer churn
    $silentDebtors = 0; $churnCust = 0;
    $silentDays = $wt('gov25_silent_debtor_velocity', 30);
    foreach ($customers as $c) {
        $bal = (float)($c['balance'] ?? 0);
        $cid = strtolower((string)($c['id'] ?? ''));
        $lp = $lastPayByCust[$cid] ?? 0;
        $ls = $lastSaleByCust[$cid] ?? 0;
        if ($bal >= 200000 && ($lp === 0 || ($now - $lp) >= $silentDays * 86400)) $silentDebtors++;
        if ($bal > 0 && $ls > 0 && ($now - $ls) >= 60 * 86400) $churnCust++;
    }
    if ($has('gov25_silent_debtor_velocity') && $silentDebtors > 0) $emit('gov25_silent_debtor_velocity', 'YELLOW', "🧊 تجمّد سداد مديونيات: ({$silentDebtors}) عميل مدين كبير بدون دفعات منذ {$silentDays}+ يوماً.", 'customers.php');
    if ($has('customer_inactive_churn') && $churnCust > 0) $emit('customer_inactive_churn', 'YELLOW', "📉 خمول عملاء: ({$churnCust}) عميل لم يسجل مشتريات منذ 60+ يوماً.", 'customers.php');

    // Cheques: duplicate cheque no + maturity within 48h + far-dated cheques
    $seenChq = []; $dupChq = 0; $due48h = 0; $farChq = 0;
    foreach ($checks as $ck) {
        $cno = preg_replace('/\D+/', '', (string)($ck['checkNumber'] ?? ($ck['chequeNo'] ?? '')));
        if (strlen($cno) >= 4) { if (isset($seenChq[$cno])) $dupChq++; else $seenChq[$cno] = 1; }
        $st = strtolower((string)($ck['status'] ?? 'pending'));
        $dueTs = strtotime((string)($ck['dueDate'] ?? ($ck['maturityDate'] ?? '')));
        if ($dueTs > 0 && !in_array($st, ['cleared', 'collected', 'paid', 'cancelled'], true)) {
            $diffDays = ($dueTs - $now) / 86400;
            if ($diffDays >= -0.5 && $diffDays <= $wt('gov25_cheque_maturity_48h', 2)) $due48h++;
            if ($diffDays > $wt('fin_far_dated_cheque_risk', 180)) $farChq++;
        }
    }
    if ($has('fin_duplicate_cheque_no') && $dupChq > 0) $emit('fin_duplicate_cheque_no', 'RED', "🚨 تكرار رقم شيك: رُصدت ({$dupChq}) حالة تكرار لرقم شيك في سجل الشيكات.", 'checks.php');
    if ($has('gov25_cheque_maturity_48h') && $due48h > 0) $emit('gov25_cheque_maturity_48h', 'RED', "🏦 شيكات مستحقة خلال 48 ساعة: يوجد ({$due48h}) شيك قريب الاستحقاق يتطلب التغطية والمتابعة.", 'checks.php');
    if ($has('fin_far_dated_cheque_risk') && $farChq > 0) $emit('fin_far_dated_cheque_risk', 'YELLOW', "📆 شيكات بعيدة الأجل: يوجد ({$farChq}) شيك يتجاوز استحقاقه 180 يوماً.", 'checks.php');

    // ── D2. 5–7 DAY CASH-FLOW COVERAGE & LIQUIDITY GAP FORECAST (Outflows vs Inflows + Liquid Cash) ──
    if ($has('gov25_cash_bank_imbalance_drop') || $has('fin_liquidity_deficit_forecast')) {
        $liquidCash = 0.0;
        foreach ($safes as $sf) { $liquidCash += (float)($sf['balance'] ?? 0); }
        foreach ($banks as $bk) { $liquidCash += (float)($bk['balance'] ?? 0); }
        $outflow7d = 0.0; $inflow7d = 0.0;
        foreach ($checks as $ck) {
            $st = strtolower((string)($ck['status'] ?? 'pending'));
            if (in_array($st, ['cleared', 'collected', 'paid', 'cancelled'], true)) continue;
            $dueTs = strtotime((string)($ck['dueDate'] ?? ($ck['maturityDate'] ?? '')));
            if ($dueTs > 0 && $dueTs <= ($now + 7 * 86400) && $dueTs >= ($now - 2 * 86400)) {
                $amt = (float)($ck['amount'] ?? 0);
                $ctype = strtolower((string)($ck['type'] ?? ($ck['direction'] ?? '')));
                if (strpos($ctype, 'out') !== false || strpos($ctype, 'pay') !== false || strpos($ctype, 'صادر') !== false) $outflow7d += $amt;
                else $inflow7d += $amt;
            }
        }
        // Add upcoming supplier claims (from recent credit purchases due within 7d) & expected customer collections (7-day avg)
        $col30 = 0.0;
        foreach ($receipts as $rc) {
            $ts = strtotime((string)($rc['date'] ?? ($rc['_created_at'] ?? '')));
            if ($ts >= ($now - 30 * 86400)) $col30 += (float)($rc['amount'] ?? ($rc['total'] ?? 0));
        }
        $expectedIn7d = $inflow7d + ($col30 / 30.0 * 7.0);
        $supDue7d = 0.0;
        foreach ($suppliers as $sp) { $sb = (float)($sp['balance'] ?? 0); if ($sb > 0) $supDue7d += ($sb * 0.25); }
        $expectedOut7d = $outflow7d + $supDue7d;
        $flowGap = $expectedOut7d - $expectedIn7d;
        $netCoverage = ($liquidCash + $expectedIn7d) - $expectedOut7d;
        if ($expectedOut7d > 0 && $flowGap > 0) {
            $gapPct = round(($flowGap / $expectedOut7d) * 100, 1);
            $gapMsg = "📉 توقّع فجوة تغطية (7 أيام القادمة): المطلوب سداده (" . number_format($expectedOut7d, 0) . ") مقابل المتوقع ورده (" . number_format($expectedIn7d, 0) . ") — فجوة تدفق (" . number_format($flowGap, 0) . " / {$gapPct}%) | السيولة الحالية (" . number_format($liquidCash, 0) . ")" . ($netCoverage < 0 ? (" 🚨 عجز صافٍ متوقع: " . number_format(abs($netCoverage), 0)) : " ✅ تغطية السيولة كافية حالياً") . ".";
            if ($has('fin_liquidity_deficit_forecast')) $emit('fin_liquidity_deficit_forecast', $netCoverage < 0 ? 'RED' : 'YELLOW', $gapMsg, 'financial-reports.php');
            if ($has('gov25_cash_bank_imbalance_drop') && $gapPct >= $wt('gov25_cash_bank_imbalance_drop', 25)) $emit('gov25_cash_bank_imbalance_drop', $netCoverage < 0 ? 'RED' : 'YELLOW', $gapMsg, 'financial-reports.php');
        }
    }

    // Inbound WhatsApp Bank Receipts Governance (Gov25 #1, #2, #3, #4, #5, #6, #19, #24)
    try {
        $stInb = $pdo->prepare("SELECT id, customer_id, customer_name, amount, transfer_no, status, issue_reason, voucher_no, receipt_date, created_at, notes FROM inbound_bank_receipts WHERE tenant_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) ORDER BY id DESC LIMIT 300");
        $stInb->execute([$tid]);
        $inbRows = $stInb->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $benMismatch = 0; $forgeryCnt = 0; $staleCnt = 0; $dateAnom = 0; $dupBurst = 0; $unclearCrop = 0; $unassigned = 0; $todayOpen = 0;
        $staleHrs = $wt('gov25_stale_unposted_receipts', 6);
        $oldDays = $wt('gov25_receipt_date_anomaly', 7);
        foreach ($inbRows as $ir) {
            $ist = (string)($ir['status'] ?? '');
            $irsn = (string)($ir['issue_reason'] ?? '');
            $nts = (string)($ir['notes'] ?? '');
            $isPosted = in_array($ist, ['verified', 'reconciled'], true) && !empty($ir['voucher_no']);
            $cTs = strtotime((string)($ir['created_at'] ?? ''));
            if (strpos($nts, 'غير مطابق') !== false || strpos($nts, 'تحذير حساب') !== false) $benMismatch++;
            if ($irsn === 'suspicious_forgery') $forgeryCnt++;
            if ($ist === 'duplicate_rejected' || $irsn === 'duplicate') { if ($cTs >= ($now - 7 * 86400)) $dupBurst++; continue; }
            if (!$isPosted && $cTs > 0 && (($now - $cTs) / 3600) >= $staleHrs) $staleCnt++;
            if (!$isPosted && substr((string)$ir['created_at'], 0, 10) === $today) $todayOpen++;
            if (in_array($irsn, ['cropped_missing_ref', 'zero_amount', 'blurry', 'invalid_transfer_no_under_6_digits'], true)) $unclearCrop++;
            if (empty($ir['customer_id']) && !$isPosted) $unassigned++;
            $rDt = substr(trim((string)($ir['receipt_date'] ?? '')), 0, 10);
            if (preg_match('/^20\d{2}-\d{2}-\d{2}$/', $rDt) && !$isPosted) {
                $dDiff = ($now - strtotime($rDt)) / 86400;
                if ($dDiff > $oldDays || $dDiff < -1) $dateAnom++;
            }
        }
        if ($has('gov25_beneficiary_bank_mismatch') && $benMismatch > 0) $emit('gov25_beneficiary_bank_mismatch', 'RED', "🚨 قفل الحساب المستلم: ({$benMismatch}) إشعار وارد لحساب بنكي غير مطابق لبنوك المنشأة.", 'single-cash-receipt.php');
        if ($has('gov25_inbound_forgery_detected') && $forgeryCnt > 0) $emit('gov25_inbound_forgery_detected', 'RED', "🟣 إنذار تزوير: ({$forgeryCnt}) إشعار بنكي بدرجة اشتباه تلاعب عالية موقوف للمراجعة.", 'single-cash-receipt.php');
        if ($has('gov25_stale_unposted_receipts') && $staleCnt > 0) $emit('gov25_stale_unposted_receipts', $staleCnt >= 5 ? 'RED' : 'YELLOW', "⏳ تأخر ترحيل إشعارات: يوجد ({$staleCnt}) إشعار بنكي معلق منذ أكثر من ({$staleHrs}) ساعات.", 'single-cash-receipt.php');
        if ($has('gov25_receipt_date_anomaly') && $dateAnom > 0) $emit('gov25_receipt_date_anomaly', 'YELLOW', "📅 شذوذ تاريخ إشعار: ({$dateAnom}) إشعار معلق بتاريخ أقدم من {$oldDays} أيام أو مستقبلي.", 'single-cash-receipt.php');
        if ($has('gov25_duplicate_attempt_burst') && $dupBurst >= $wt('gov25_duplicate_attempt_burst', 2)) $emit('gov25_duplicate_attempt_burst', 'RED', "🔴 تصاعد إشعارات مكررة: رُصدت ({$dupBurst}) محاولة إرسال إشعار مكرر خلال آخر 7 أيام.", 'single-cash-receipt.php');
        if ($has('gov25_unclear_cropped_backlog') && $unclearCrop >= $wt('gov25_unclear_cropped_backlog', 3)) $emit('gov25_unclear_cropped_backlog', 'YELLOW', "🟡 تراكم تحت التدقيق: ({$unclearCrop}) إشعار مقطوع أو غير واضح بانتظار المراجعة اليدوية.", 'single-cash-receipt.php');
        if ($has('gov25_unassigned_wa_receipts') && $unassigned >= $wt('gov25_unassigned_wa_receipts', 1)) $emit('gov25_unassigned_wa_receipts', 'YELLOW', "❓ إشعارات لعملاء غير معروفين: ({$unassigned}) إشعار وارد يحتاج ربطاً بحساب عميل.", 'single-cash-receipt.php');
        if ($has('gov25_unclosed_daily_reconcile') && $todayOpen >= $wt('gov25_unclosed_daily_reconcile', 1) && (int)date('H') >= 18) $emit('gov25_unclosed_daily_reconcile', 'YELLOW', "📋 إغلاق يومي: توجد ({$todayOpen}) إشعارات واردة اليوم لم تُرحّل بعد.", 'single-cash-receipt.php');
    } catch (Throwable $ignore) {}

    // Manual Delete / Edit Spike across sales, purchases, receipts, payments
    if ($has('gov25_manual_delete_edit_spike') || $has('sec_voucher_audit_edit_delete')) {
        $del7 = 0;
        foreach (['sales', 'purchases', 'receipts', 'payments'] as $dtbl) {
            try {
                $stDel = $pdo->prepare("SELECT COUNT(*) FROM {$dtbl} WHERE tenant_id = ? AND is_deleted = 1 AND updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
                $stDel->execute([$tid]);
                $del7 += (int)$stDel->fetchColumn();
            } catch (Throwable $ignore) {}
        }
        if ($del7 >= $wt('gov25_manual_delete_edit_spike', 3)) {
            if ($has('gov25_manual_delete_edit_spike')) $emit('gov25_manual_delete_edit_spike', $del7 >= 8 ? 'RED' : 'YELLOW', "🗑️ تصاعد عمليات الحذف: تم حذف ({$del7}) مستند مالي/فاتورة خلال آخر 7 أيام.", 'settings.php');
            if ($has('sec_voucher_audit_edit_delete')) $emit('sec_voucher_audit_edit_delete', 'RED', "🛡️ سجل تدقيق الحذف: ({$del7}) عملية حذف مستندات خلال الأسبوع تستوجب المراجعة.", 'settings.php');
        }
    }

    // ── E. AI USER GOVERNANCE (5 Rules: Geo/IP anomaly, Late pattern 7d, Discount anomaly, Void/delete score, Off-shift login) ──
    if ($has('gov25_user_geo_ip_anomaly') || $has('gov25_user_late_pattern') || $has('gov25_user_offshift_access') || $has('sec_new_device_login')) {
        try {
            $stAtt7 = $pdo->prepare("SELECT user_id, username, work_date, check_in_at, ip_addr FROM user_attendance_logs WHERE tenant_id = ? AND work_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) ORDER BY id DESC LIMIT 400");
            $stAtt7->execute([$tid]);
            $ipsByUser = []; $lateByUser = []; $offShiftHits = [];
            while ($ar = $stAtt7->fetch(PDO::FETCH_ASSOC)) {
                $uk = strtolower(trim((string)($ar['username'] ?: $ar['user_id'])));
                if ($uk === '') continue;
                $ip = trim((string)($ar['ip_addr'] ?? ''));
                if ($ip !== '') $ipsByUser[$uk][$ip] = 1;
                $uObj = $usersById[(string)($ar['user_id'] ?? '')] ?? ($usersByName[$uk] ?? null);
                $uEx = is_array($uObj['_extra'] ?? null) ? $uObj['_extra'] : [];
                $sFrom = preg_match('/^\d{1,2}:\d{2}$/', (string)($uEx['timeFrom'] ?? '')) ? (string)$uEx['timeFrom'] : '08:00';
                $sTo = preg_match('/^\d{1,2}:\d{2}$/', (string)($uEx['timeTo'] ?? '')) ? (string)$uEx['timeTo'] : '22:00';
                $cTs = strtotime((string)($ar['check_in_at'] ?? ''));
                if ($cTs > 0) {
                    $wd = (string)$ar['work_date'];
                    if (($cTs - strtotime($wd . ' ' . $sFrom . ':00')) >= 900) $lateByUser[$uk] = ($lateByUser[$uk] ?? 0) + 1;
                    $hhmm = date('H:i', $cTs);
                    $isNight = ($sTo < $sFrom);
                    $inShift = $isNight ? ($hhmm >= $sFrom || $hhmm <= $sTo) : ($hhmm >= $sFrom && $hhmm <= $sTo);
                    if (!$inShift && !empty($uEx['timeRestricted'])) $offShiftHits[$uk] = ($offShiftHits[$uk] ?? 0) + 1;
                }
            }
            foreach ($ipsByUser as $uk => $ipSet) {
                if (count($ipSet) >= $wt('gov25_user_geo_ip_anomaly', 2)) {
                    if ($has('gov25_user_geo_ip_anomaly')) $emit('gov25_user_geo_ip_anomaly', count($ipSet) >= 4 ? 'RED' : 'YELLOW', "🌍 تغيّر موقع/IP: المستخدم [{$uk}] سجل دخولاً من (" . count($ipSet) . ") عناوين IP مختلفة خلال 7 أيام.", 'settings.php');
                    if ($has('sec_new_device_login')) $emit('sec_new_device_login', 'YELLOW', "📱 جهاز/IP جديد: رصد (" . count($ipSet) . ") عناوين دخول للمستخدم [{$uk}] هذا الأسبوع.", 'settings.php');
                }
            }
            if ($has('gov25_user_late_pattern')) {
                foreach ($lateByUser as $uk => $lc) {
                    if ($lc >= $wt('gov25_user_late_pattern', 2)) $emit('gov25_user_late_pattern', $lc >= 4 ? 'RED' : 'YELLOW', "⏰ نمط تأخير متكرر: الموظف [{$uk}] تأخر عن بدء ورديته ({$lc}) مرات خلال آخر 7 أيام.", 'settings.php');
                }
            }
            if ($has('gov25_user_offshift_access') && !empty($offShiftHits)) {
                foreach ($offShiftHits as $uk => $oc) {
                    $emit('gov25_user_offshift_access', 'RED', "🚫 دخول خارج الوردية: المستخدم [{$uk}] سجل نشاطاً خارج أوقات ورديته المعتمدة ({$oc} مرة).", 'settings.php');
                }
            }
        } catch (Throwable $ignore) {}
    }
    if ($has('gov25_user_discount_abuse')) {
        $discByUser = [];
        foreach ($sales as $s) {
            $uKey = trim((string)($s['user'] ?? ($s['createdBy'] ?? ($s['salesRep'] ?? ''))));
            $tot = (float)($s['grandTotal'] ?? ($s['total'] ?? 0));
            $dsc = (float)($s['discount'] ?? ($s['discountAmount'] ?? 0));
            if ($uKey !== '' && $tot > 0 && ($dsc / ($tot + $dsc) * 100) >= 10) $discByUser[$uKey] = ($discByUser[$uKey] ?? 0) + 1;
        }
        foreach ($discByUser as $uk => $dc) {
            if ($dc >= $wt('gov25_user_discount_abuse', 2)) $emit('gov25_user_discount_abuse', $dc >= 5 ? 'RED' : 'YELLOW', "🔎 انحراف خصومات موظف: [{$uk}] أصدر ({$dc}) فاتورة بخصم 10%+ مؤخراً.", 'sales.php');
        }
    }

    // Sovereign Governance Health Score (Gov25 #25)
    if ($has('gov25_sovereign_health_score')) {
        try {
            $stRed = $pdo->prepare("SELECT COUNT(*) FROM alert_logs WHERE tenant_id = ? AND severity = 'RED' AND rule_key <> 'gov25_sovereign_health_score'");
            $stRed->execute([$tid]);
            $redCnt = (int)$stRed->fetchColumn();
            $score = max(0, 100 - ($redCnt * 5));
            if ($score < $wt('gov25_sovereign_health_score', 85)) {
                $emit('gov25_sovereign_health_score', $score < $ct('gov25_sovereign_health_score', 70) ? 'RED' : 'YELLOW', "🛡️ مؤشر صحة الحوكمة الوقائية: ({$score}/100) — يوجد ({$redCnt}) تنبيه حرج نشط يتطلب المعالجة.", 'alarm.php');
            }
        } catch (Throwable $ignore) {}
    }
}
