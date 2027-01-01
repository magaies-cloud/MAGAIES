<?php
/**
 * AL-SAYTARA ERP 2027 — Sovereign Voice CFO 365° Conversational Intelligence API
 * ═══════════════════════════════════════════════════════════════════════════════
 * "البروفيسور الصوتي التنفيذي 365° — عقل حواري محاسبي بشري 100% صفر-هلوسة"
 *
 * Implements all 9 Sovereign Pillars:
 *  1. Zero-Hallucination Grounded ERP-RAG (14 Live Tenant-Isolated Tools:
 *     Liquidity Today, Tomorrow Forecast, Sales Today vs Yesterday/Week, Purchases,
 *     Goods Deliveries & Warehouse Vouchers, Inventory/Stockouts, Customers 360°
 *     [Largest/Smallest/Top Debtors/Dormant], Fuzzy Arabic Entity Lookup, Suppliers,
 *     PDC Cheques & Takeed Bank Transfers, Expenses & Profit, Guardian Health,
 *     Voice-to-Action Confirmation Bridge, Executive Overview)
 *  2. Multi-Turn Conversational Memory & Arabic Coreference Resolution (Pronouns -> Active Entity)
 *  3. Proactive CFO Analytical Radar (Deltas, Credit-Concentration, Crunch & Stockout Warnings)
 *  4. Dual-Layer Output (Concise Natural Spoken Arabic + Visual KPI Cards + 1-Tap Actions)
 *  5. Automatic Privacy Shield Compatibility (Respects client Privacy/Whisper Mode)
 *  6. Atomic RBAC Role/Permission Filter + Sovereign Voice Audit Trail (`voice_cfo_audit_log`)
 *  7. 100% Bulletproof Hybrid Intelligence (Gemini 3 Flash grounded on SQL + Instant Deterministic CFO Fallback)
 *  8. Adaptive Follow-Up Chips (Context-Driven + Behavior-Driven)
 *  9. 3-Horizon Behavioral Habit & Interest Analytics (`voice_cfo_behavior_memory`: Daily / Weekly / Annual)
 */
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');

if (!defined('VCFO_LIB_ONLY')) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}

if (file_exists(__DIR__ . '/../db_bridge.php')) {
    @require_once __DIR__ . '/../db_bridge.php';
}
if (file_exists(__DIR__ . '/ai-config.php')) {
    @require_once __DIR__ . '/ai-config.php';
}
if (file_exists(__DIR__ . '/atomic_governance_core.php')) {
    @require_once __DIR__ . '/atomic_governance_core.php';
}
if (!defined('SAV3_LIB_ONLY')) define('SAV3_LIB_ONLY', true);
if (file_exists(__DIR__ . '/sovereign_autonomous_v3_api.php')) {
    @require_once __DIR__ . '/sovereign_autonomous_v3_api.php';
}

if (!function_exists('vcfoNormalizeArabic')) {
    function vcfoNormalizeArabic(string $s): string {
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $s) ?? $s;
        $map = [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
            'أ'=>'ا','إ'=>'ا','آ'=>'ا','ٱ'=>'ا','ة'=>'ه','ى'=>'ي','ؤ'=>'و','ئ'=>'ي','،'=>',','؟'=>'?'
        ];
        $s = strtr(mb_strtolower(trim($s), 'UTF-8'), $map);
        return trim(preg_replace('/\s+/u', ' ', $s) ?? $s);
    }

    function vcfoFmt(float $n): string {
        return number_format(round($n, 0), 0, '.', ',');
    }

    /**
     * Spoken-friendly Arabic number phrasing for human-like TTS delivery.
     */
    function vcfoSpokenMoney(float $n, string $cur = 'جنيه'): string {
        $abs = abs($n);
        $sign = $n < 0 ? 'سالب ' : '';
        if ($abs >= 1000000000) {
            return $sign . rtrim(rtrim(number_format($abs / 1000000000, 2, '.', ''), '0'), '.') . ' مليار ' . $cur;
        }
        if ($abs >= 1000000) {
            return $sign . rtrim(rtrim(number_format($abs / 1000000, 2, '.', ''), '0'), '.') . ' مليون ' . $cur;
        }
        if ($abs >= 10000) {
            return $sign . rtrim(rtrim(number_format($abs / 1000, 1, '.', ''), '0'), '.') . ' ألف ' . $cur;
        }
        return $sign . number_format(round($abs, 0), 0, '.', ',') . ' ' . $cur;
    }

    /**
     * PILLAR 6 — Atomic RBAC Role Resolver & Topic Access Matrix.
     */
    function vcfoResolveRoleTier(string $rawRole): string {
        $r = strtolower(trim($rawRole));
        if ($r === '' || preg_match('/(admin|owner|ceo|director|general|super|manager|مدير|مالك|رئيس|مشرف)/u', $r)) {
            return 'executive';
        }
        if (preg_match('/(account|finance|cfo|audit|treasur|محاسب|مالي|مراجع|خزينه)/u', $r)) {
            return 'accountant';
        }
        if (preg_match('/(store|warehouse|stock|inv|dispatch|مخزن|مستودع|امين)/u', $r)) {
            return 'warehouse';
        }
        if (preg_match('/(cashier|sales|pos|rep|seller|كاشير|مبيعات|بائع|مندوب)/u', $r)) {
            return 'sales_cashier';
        }
        return 'sales_cashier';
    }

    function vcfoCheckRoleAccess(string $roleTier, string $topic): array {
        $matrix = [
            'executive' => ['*'],
            'accountant' => [
                'liquidity', 'liquidity_tomorrow', 'sales_today', 'sales_yesterday', 'purchases',
                'deliveries', 'inventory', 'customers', 'suppliers', 'entity_lookup',
                'cheques', 'expenses_profit', 'guardian', 'overview', 'behavior_report', 'voice_action', 'unmet_demand'
            ],
            'sales_cashier' => [
                'sales_today', 'sales_yesterday', 'deliveries', 'inventory',
                'customers', 'entity_lookup', 'behavior_report', 'voice_action', 'unmet_demand'
            ],
            'warehouse' => [
                'deliveries', 'inventory', 'purchases', 'suppliers',
                'entity_lookup', 'behavior_report', 'voice_action', 'unmet_demand'
            ],
        ];
        $allowed = $matrix[$roleTier] ?? $matrix['sales_cashier'];
        if (in_array('*', $allowed, true) || in_array($topic, $allowed, true)) {
            return ['allowed' => true, 'role_tier' => $roleTier];
        }
        $topicNames = [
            'liquidity' => 'أرصدة السيولة والخزينة',
            'liquidity_tomorrow' => 'توقعات السيولة والتدفقات النقدية',
            'expenses_profit' => 'صافي الأرباح والمصروفات السرية',
            'cheques' => 'محفظة الشيكات والتحويلات البنكية',
            'guardian' => 'تقارير الحارس الأمين والحوكمة العليا',
            'overview' => 'الملخص المالي الشامل للإدارة العليا',
            'purchases' => 'فواتير وتكاليف المشتريات',
            'suppliers' => 'حسابات ومستحقات الموردين',
            'sales_today' => 'مبيعات المنشأة',
            'customers' => 'ذمم العملاء المالية',
        ];
        $tName = $topicNames[$topic] ?? 'هذه البيانات المالية';
        return [
            'allowed' => false,
            'role_tier' => $roleTier,
            'refusal' => "عذراً، وفق قواعد الحوكمة الذرية وصلاحية دورك الحالي، لا تتوفر صلاحية عرض ({$tName}). يمكنك الاستفسار عن المهام المصرح بها لدورك أو مراجعة الإدارة العليا."
        ];
    }

    /**
     * PILLAR 2 — Multi-Turn Arabic Intent Classifier + Entity Extractor + Coreference Resolver.
     */
    function vcfoAnalyzeIntent(string $rawMessage, array $activeEntity = [], string $lastTopic = ''): array {
        $orig = trim($rawMessage);
        $norm = vcfoNormalizeArabic($orig);

        if ($norm === '') {
            return ['topic' => 'overview', 'sub_intent' => 'general', 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 1. Check explicit Voice-to-Action commands (Receipt/Payment Voucher or Explicit Open Screen)
        if (preg_match('/^(سند قبض|سند صرف|قبضت|استلمت|صرفت|دفعت|سجل قبض|سجل صرف|تحصيل من|افتح شاشه|افتح|اذهب الي|روح علي)\b/u', $norm)) {
            if (function_exists('sav3ParseArabicVoiceCommand')) {
                $parsed = sav3ParseArabicVoiceCommand($orig);
                if (!empty($parsed['intent']) && in_array($parsed['intent'], ['voucher_receipt', 'voucher_payment', 'navigate_screen'], true)) {
                    return [
                        'topic' => 'voice_action',
                        'sub_intent' => $parsed['intent'],
                        'entity_query' => (string)($parsed['party'] ?? ''),
                        'used_coreference' => false,
                        'action_cmd' => $parsed
                    ];
                }
            }
        }

        // 2. Behavioral Self-Analytics Inquiry ("حلل سلوكي / أكثر ما أسأل عنه / اهتماماتي")
        if (preg_match('/(سلوكي|اهتماماتي|اكثر ما اسال|اكثر شي اسال|عاداتي|تحليل سلوك|بصمه اهتمام|تقرير اهتمام|ماذا اسال)/u', $norm)) {
            return ['topic' => 'behavior_report', 'sub_intent' => 'full_profile', 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 2B. Unmet-Demand / Product-Gap Intelligence ("أريد ربط الشحن البحري / برنامج ولاء العملاء / أريد ميزة...")
        $unmet = vcfoDetectUnmetDemand($orig, $norm);
        if ($unmet !== null) {
            return [
                'topic' => 'unmet_demand',
                'sub_intent' => $unmet['category'],
                'entity_query' => '',
                'used_coreference' => false,
                'action_cmd' => null,
                'unmet_demand' => $unmet
            ];
        }

        // 3. Multi-Turn Coreference Follow-up on Active Entity ("كم اشترى؟ / شيكاته؟ / هل عنده شيكات؟ / أرسل له واتساب / كم عليه؟")
        $hasPronounFollowup = preg_match('/\b(اشتر[يا]|مبيعاته|مشترياته|شيكاته|فواتيره|حسابه|رصيده|عليه|عنده|لديه|له|منه|معه|سجل له|ارسل له|ابعث له|مطالبه له|تواصل معه|رقمه|هاتفه|كشفه|اخر فاتوره|هذا العميل|هذا المورد|نفسه|العميل ده|التاجر ده)\b/u', $norm);
        if ($hasPronounFollowup && !empty($activeEntity['name'])) {
            $sub = 'summary';
            if (preg_match('/(اشتر|مبيعاته|فواتيره|سحب|مسحوبات)/u', $norm)) $sub = 'activity';
            elseif (preg_match('/(شيكات|شيك|كمبيال)/u', $norm)) $sub = 'cheques';
            elseif (preg_match('/(واتساب|مطالبه|تذكير|ارسل|ابعث|رساله)/u', $norm)) $sub = 'whatsapp_reminder';
            elseif (preg_match('/(كشف|تفاصيل|حركه)/u', $norm)) $sub = 'statement';
            return [
                'topic' => 'entity_lookup',
                'sub_intent' => $sub,
                'entity_query' => (string)$activeEntity['name'],
                'used_coreference' => true,
                'action_cmd' => null
            ];
        }

        // 4. Specific Named Entity Lookup ("ماذا عن رصيد فلان؟ / كم رصيد أحمد؟ / حساب شركة النيل / كم دين محمد")
        $entityQuery = '';
        if (preg_match('/(?:رصيد|حساب|كشف حساب|ذمه|مديونيه|دين|موقف|ماذا عن|اخبار|مبيعات|مشتريات|تقرير|بيانات)\s+(?:(?:العميل|المورد|التاجر|الشركه|شركه|محل|الصنف|صنف|السيد|الحاج|الشيخ|الاستاذ)\s+)?([\p{Arabic}a-z0-9\s]{2,45})/u', $norm, $em)) {
            $cand = trim($em[1]);
            $candClean = trim((string)preg_replace('/\b(اليوم|الامس|امس|هذا الشهر|الشهر ده|كم|بكم|ايش|شنو|لو سمحت|من فضلك)\b/u', '', $cand));
            $candClean = trim((string)preg_replace('/[؟?!.,،]+$/u', '', $candClean));
            $genericTokenRx = '/^(اليوم|اليومي|الامس|امس|امبارح|غدا|الغد|بكره|الاسبوع|الاسبوعي|الشهر|الشهري|السنه|السنوي|الشركه|للشركه|المنشاه|للمنشاه|العملاء|العميل|الموردين|المورد|المخزن|المخازن|المستودع|السيوله|الخزنه|الخزينه|الصندوق|البنك|المبيعات|المشتريات|الشيكات|المصروفات|الارباح|الاذونات|التسليم|البضائع|الاصناف|العام|الشامل|التنفيذي|المالي|الكامل|الحالي|الكل|الجميع|الوضع|في|من|عن|الي|علي|و|او|لدي|لدينا)$/u';
            $tokens = array_values(array_filter(explode(' ', $candClean), function ($w) { return $w !== ''; }));
            $nonGeneric = array_values(array_filter($tokens, function ($w) use ($genericTokenRx) { return !preg_match($genericTokenRx, $w); }));
            if ($candClean !== '' && mb_strlen($candClean, 'UTF-8') >= 2 && !empty($nonGeneric)) {
                // Extra guard: make sure it's not asking "أكبر عميل" / "أصغر عميل"
                if (!preg_match('/^(اكبر|اصغر|اعلي|اقل|افضل|اسوا|اكثر|جميع|كل|عدد|اجمالي)\b/u', $candClean)) {
                    $entityQuery = $candClean;
                }
            }
        }
        if ($entityQuery !== '') {
            return [
                'topic' => 'entity_lookup',
                'sub_intent' => 'named_lookup',
                'entity_query' => $entityQuery,
                'used_coreference' => false,
                'action_cmd' => null
            ];
        }

        // 5. Liquidity Tomorrow / Cash Forecast (check BEFORE general liquidity!)
        if (preg_match('/(السيوله.*(غد|بكر|القادم|اسبوع|14|توقع|متوقع|مستقبل)|توقع.*السيول|(غد|بكر).*(سيول|كاش|نقد)|عجز.*سيول|التدفق.*القادم)/u', $norm)) {
            return ['topic' => 'liquidity_tomorrow', 'sub_intent' => 'tomorrow_horizon', 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 6. Live Liquidity Today
        if (preg_match('/(سيول|كاش|نقديه|خزنه|خزينه|خزائن|صندوق|صناديق|بنوك|البنك|كم معانا|كم معنا|المال المتاح|الفلوس|النقد المتاح)/u', $norm)) {
            return ['topic' => 'liquidity', 'sub_intent' => 'live_cash', 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 7. Goods Deliveries & Warehouse Vouchers / Permissions (الإذونات والتسليمات)
        if (preg_match('/(تسليم|بضائع|اذونات|اذون|اذن صرف|اذن استلام|اذن مخزن|صرف مخزني|استلام بضاع|منصرف|وارد مخزن|حركه المخزن|حركات المخزن)/u', $norm)) {
            $sub = preg_match('/(امس|الامس|امبارح)/u', $norm) ? 'yesterday' : 'today';
            return ['topic' => 'deliveries', 'sub_intent' => $sub, 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 8. Purchases (المشتريات)
        if (preg_match('/(مشتري|شراء|اشترينا|توريدات|فواتير الشراء|فاتوره شراء)/u', $norm)) {
            $sub = preg_match('/(امس|الامس|امبارح)/u', $norm) ? 'yesterday' : (preg_match('/(شهر|اسبوع)/u', $norm) ? 'period' : 'today');
            return ['topic' => 'purchases', 'sub_intent' => $sub, 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 9. Sales Yesterday / Period vs Sales Today
        if (preg_match('/(مبيع|بعنا|البيع|فواتير البيع|ايراد|ايرادات)/u', $norm)) {
            if (preg_match('/(امس|الامس|امبارح|البارحه)/u', $norm)) {
                return ['topic' => 'sales_yesterday', 'sub_intent' => 'yesterday', 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
            }
            if (preg_match('/(اسبوع|شهر)/u', $norm)) {
                return ['topic' => 'sales_today', 'sub_intent' => 'period', 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
            }
            return ['topic' => 'sales_today', 'sub_intent' => 'today', 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 10. Warehouse & Inventory Position (موقف المخزن والنواقص)
        if (preg_match('/(مخزن|مخزون|مستودع|بضاعه|اصناف|نواقص|منتهي|نفاد|كميه|قيمة المخزون|قيمه المخزون|جرد)/u', $norm)) {
            return ['topic' => 'inventory', 'sub_intent' => 'warehouse_status', 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 11. Customers 360° (أكبر عميل / أصغر عميل / العملاء / المدينون)
        if (preg_match('/(عميل|عملاء|زبون|زبائن|مدين|مديون|ذمم|متاخر|متعثر|ديون|اكبر عميل|اصغر عميل)/u', $norm)) {
            $sub = 'overview';
            if (preg_match('/(اكبر|اعلي|اهم|اول)\s*(عميل|زبون|مدين)/u', $norm)) $sub = 'largest';
            elseif (preg_match('/(اصغر|اقل|ادني|اضعف|اخمل)\s*(عميل|زبون)/u', $norm)) $sub = 'smallest';
            elseif (preg_match('/(متاخر|متعثر|مدين|ديون)/u', $norm)) $sub = 'debtors';
            return ['topic' => 'customers', 'sub_intent' => $sub, 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 12. Suppliers (الموردين)
        if (preg_match('/(مورد|موردين|دائن|دائنين|مستحقات المورد|اكبر مورد|اصغر مورد)/u', $norm)) {
            $sub = preg_match('/(اكبر|اعلي)/u', $norm) ? 'largest' : (preg_match('/(اصغر|اقل)/u', $norm) ? 'smallest' : 'overview');
            return ['topic' => 'suppliers', 'sub_intent' => $sub, 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 13. PDC Cheques & Takeed Bank Transfers (الشيكات والتحويلات)
        if (preg_match('/(شيك|شيكات|كمبيال|تحويل|تحويلات|بنكك|تاكيد|اشعارات البنك|مرتد|راجع)/u', $norm)) {
            return ['topic' => 'cheques', 'sub_intent' => 'pdc_and_bank', 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 14. Expenses & Profitability (المصروفات والأرباح)
        if (preg_match('/(مصروف|مصروفات|نفقات|مصاريف|ربح|ارباح|صافي الربح|خساره|هامش|مصروفي)/u', $norm)) {
            return ['topic' => 'expenses_profit', 'sub_intent' => 'pnl', 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 15. Guardian / Governance / Risks / Security (الحارس الأمين والمخاطر)
        if (preg_match('/(حارس|مخاطر|تنبيه|انذار|احتيال|تلاعب|حوكمة|حوكمه|امان|سليم|نسخ احتياطي|نسخه|تجميد|اعتماد)/u', $norm)) {
            return ['topic' => 'guardian', 'sub_intent' => 'health', 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
        }

        // 16. Contextual Continuation ("وماذا عن الأمس؟" / "وغداً؟")
        if ($lastTopic !== '' && preg_match('/^(وماذا عن|و|طيب|وبالنسبه ل|ماذا عن)\s*(امس|الامس|غدا|الغد|بكره|الاسبوع)/u', $norm)) {
            if (preg_match('/(غد|بكر)/u', $norm)) {
                return ['topic' => 'liquidity_tomorrow', 'sub_intent' => 'tomorrow_horizon', 'entity_query' => '', 'used_coreference' => true, 'action_cmd' => null];
            }
            if (preg_match('/(امس|الامس)/u', $norm) && in_array($lastTopic, ['sales_today', 'sales_yesterday', 'overview'], true)) {
                return ['topic' => 'sales_yesterday', 'sub_intent' => 'yesterday', 'entity_query' => '', 'used_coreference' => true, 'action_cmd' => null];
            }
        }

        // 17. Executive Comprehensive Overview ("الموقف العام / طمئني / ملخص اليوم / كيف الشغل")
        return ['topic' => 'overview', 'sub_intent' => 'executive_360', 'entity_query' => '', 'used_coreference' => false, 'action_cmd' => null];
    }

    /**
     * PILLAR 9B — Product-Gap & Unmet-Demand Radar.
     * Detects when a user requests a feature, report, or external integration not yet built in the ERP,
     * so the system records it and automatically notifies management/developers to evolve the software.
     */
    function vcfoDetectUnmetDemand(string $orig, string $norm): ?array {
        $isExplicitOverview = preg_match('/(الموقف العام|ملخص|خلاصه|طمئن|طمني|كيف الوضع|كيف الشغل|اخبار الشركه|اخبار اليوم|تقرير عام|تقرير شامل|مرحبا|السلام عليكم|اهلا|صباح الخير|مساء الخير)/u', $norm);
        if ($isExplicitOverview) return null;

        $explicitWish = preg_match('/(اريد ميزه|نحتاج ميزه|اضافه ميزه|ضيف ميزه|طور البرنامج|تطوير البرنامج|ليه ما في|لماذا لا يوجد|هل يوجد في البرنامج|نبغي نضيف|عايزين ميزه|نريد ربط|اريد ربط|مقترح تطوير|اقتراح للبرنامج)/u', $norm);
        $gapDomains = [
            ['rx' => '/((?:ال)?شحن\s+(?:ال)?بحري|(?:ال)?تخليص\s+(?:ال)?جمركي|(?:ال)?جمارك|(?:ال)?حاويات|استيراد\s+دولي|بوليصه\s+(?:ال)?شحن)/u', 'cat' => 'logistics_customs', 'label' => 'منظومة الشحن البحري والتخليص الجمركي'],
            ['rx' => '/(ولاء\s+(?:ال)?عملاء|نقاط\s+(?:ال)?ولاء|كاش\s*باك|قسائم\s+(?:ال)?خصم|(?:ال)?كوبونات)/u', 'cat' => 'loyalty_crm', 'label' => 'برنامج ولاء العملاء والنقاط الآلي'],
            ['rx' => '/(سعر\s+(?:ال)?دولار\s+(?:ال)?قادم|توقع\s+(?:ال)?دولار|سعر\s+(?:ال)?ذهب|(?:ال)?بورصه\s+(?:ال)?عالميه|اسعار\s+(?:ال)?منافسين|دراسه\s+(?:ال)?سوق)/u', 'cat' => 'market_intel', 'label' => 'رادار توقعات السوق والعملات وأسعار المنافسين'],
            ['rx' => '/(حملات\s+(?:ال)?اعلان|سوشيال\s+ميديا|فيسبوك|تيك\s*توك|انستغرام|(?:ال)?تسويق\s+(?:ال)?الكتروني)/u', 'cat' => 'marketing_ai', 'label' => 'محرك الحملات التسويقية وتحليل السوشيال ميديا'],
            ['rx' => '/(كاميرات\s+(?:ال)?مراقبه|بصمه\s+(?:ال)?وجه|الحضور\s+بالوجه|تتبع\s*gps|خريطه\s+(?:ال)?مناديب)/iu', 'cat' => 'iot_tracking', 'label' => 'التكامل الذكي مع الكاميرات وتتبع GPS المباشر'],
            ['rx' => '/(ضريبه\s+(?:ال)?قيمه\s+(?:ال)?مضافه|اقرار\s+ضريبي|فاتوره\s+الكترونيه\s+حكوميه|ربط\s+(?:ال)?ضرائب|زاتكا)/u', 'cat' => 'tax_compliance', 'label' => 'الربط المباشر للإقرارات الضريبية والفوترة الحكومية'],
            ['rx' => '/((?:ال)?تجاره\s+(?:ال)?الكترونيه|متجر\s+الكتروني|تطبيق\s+للعملاء|طلب\s+اونلاين)/u', 'cat' => 'ecommerce_app', 'label' => 'متجر إلكتروني وتطبيق طلبات مباشر للعملاء'],
        ];

        foreach ($gapDomains as $g) {
            if (preg_match($g['rx'], $norm)) {
                return [
                    'demand_key' => $g['cat'],
                    'category' => $g['cat'],
                    'demand_summary' => $g['label'],
                    'raw_question' => mb_substr($orig, 0, 220, 'UTF-8')
                ];
            }
        }

        if ($explicitWish) {
            $cleanSummary = trim(mb_substr($orig, 0, 140, 'UTF-8'));
            return [
                'demand_key' => 'custom_' . substr(md5($norm), 0, 10),
                'category' => 'custom_feature_wish',
                'demand_summary' => $cleanSummary,
                'raw_question' => mb_substr($orig, 0, 220, 'UTF-8')
            ];
        }

        return null;
    }

    /**
     * Fuzzy Arabic Entity Scorer (Customers, Suppliers, Items).
     */
    function vcfoScoreEntityMatch(string $queryNorm, string $candidateRaw): int {
        $cand = vcfoNormalizeArabic($candidateRaw);
        if ($queryNorm === '' || $cand === '') return 0;
        // Strip leading ال for flexible matching
        $qBare = preg_replace('/^ال/u', '', $queryNorm) ?? $queryNorm;
        $cBare = preg_replace('/^ال/u', '', $cand) ?? $cand;
        if ($cand === $queryNorm || $cBare === $qBare) return 100;
        if (mb_strpos($cand, $queryNorm, 0, 'UTF-8') !== false || mb_strpos($cBare, $qBare, 0, 'UTF-8') !== false) return 85;
        if (mb_strpos($queryNorm, $cand, 0, 'UTF-8') !== false && mb_strlen($cand, 'UTF-8') >= 3) return 72;

        $qTokens = array_values(array_filter(explode(' ', $queryNorm), function ($w) { return mb_strlen($w, 'UTF-8') >= 2; }));
        if (empty($qTokens)) return 0;
        $hits = 0;
        foreach ($qTokens as $tok) {
            $tBare = preg_replace('/^ال/u', '', $tok) ?? $tok;
            if (mb_strpos($cand, $tok, 0, 'UTF-8') !== false || ($tBare !== '' && mb_strpos($cBare, $tBare, 0, 'UTF-8') !== false)) {
                $hits++;
            }
        }
        if ($hits === count($qTokens)) return 78;
        if ($hits > 0) return (int)round(($hits / count($qTokens)) * 62);
        return 0;
    }

    /**
     * PILLAR 9 — Deep Behavioral Interest, Markov Transition Predictor & Pre-Warm Profiler (Daily / Weekly / Annual).
     * Pure computation helper (works identically on DB rows & unit-test arrays).
     */
    function vcfoComputeBehaviorProfileFromRows(array $rows, ?int $nowTs = null, array $unmetDemands = []): array {
        $now = $nowTs ?? time();
        $dayCut = $now - 86400;
        $weekCut = $now - (7 * 86400);
        $yearCut = $now - (365 * 86400);
        $curHour = (int)date('G', $now);
        $curDow = (int)date('w', $now);

        $topicLabels = [
            'liquidity' => 'السيولة والخزينة',
            'liquidity_tomorrow' => 'توقع سيولة الغد',
            'sales_today' => 'مبيعات اليوم والمقارنة',
            'sales_yesterday' => 'مبيعات الأمس',
            'purchases' => 'المشتريات',
            'deliveries' => 'التسليمات والإذونات',
            'inventory' => 'موقف المخزون والنواقص',
            'customers' => 'العملاء والذمم',
            'suppliers' => 'الموردون والالتزامات',
            'entity_lookup' => 'كشوفات وأرصدة محددة',
            'cheques' => 'الشيكات والتحويلات',
            'expenses_profit' => 'المصروفات والأرباح',
            'guardian' => 'الحارس الأمين والحوكمة',
            'overview' => 'الموقف العام الشامل',
            'voice_action' => 'الأوامر والسندات الصوتية',
            'unmet_demand' => 'طلبات تطوير مستقبلية للبرنامج',
        ];

        $daily = []; $weekly = []; $annual = [];
        $timeSlotHits = []; $dowHits = []; $entities = []; $transitions = [];
        $totalDaily = 0; $totalWeekly = 0; $totalAnnual = 0;

        foreach ($rows as $r) {
            $t = (string)($r['topic'] ?? '');
            if ($t === '' || $t === 'behavior_report') continue;
            $ts = isset($r['ts']) ? (int)$r['ts'] : strtotime((string)($r['created_at'] ?? 'now'));
            if ($ts <= 0) $ts = $now;
            $ent = trim((string)($r['entity_name'] ?? ''));
            $prevT = trim((string)($r['prev_topic'] ?? ''));
            $hr = isset($r['hour_of_day']) ? (int)$r['hour_of_day'] : (int)date('G', $ts);
            $dw = isset($r['day_of_week']) ? (int)$r['day_of_week'] : (int)date('w', $ts);

            if ($ts >= $yearCut) {
                $annual[$t] = ($annual[$t] ?? 0) + 1;
                $totalAnnual++;
                if ($ent !== '') $entities[$ent] = ($entities[$ent] ?? 0) + 1;
                if (abs($hr - $curHour) <= 2) $timeSlotHits[$t] = ($timeSlotHits[$t] ?? 0) + 1;
                if ($dw === $curDow) $dowHits[$t] = ($dowHits[$t] ?? 0) + 1;
                if ($prevT !== '' && $prevT !== $t && $prevT !== 'behavior_report') {
                    if (!isset($transitions[$prevT])) $transitions[$prevT] = [];
                    $transitions[$prevT][$t] = ($transitions[$prevT][$t] ?? 0) + 1;
                }
            }
            if ($ts >= $weekCut) {
                $weekly[$t] = ($weekly[$t] ?? 0) + 1;
                $totalWeekly++;
            }
            if ($ts >= $dayCut) {
                $daily[$t] = ($daily[$t] ?? 0) + 1;
                $totalDaily++;
            }
        }

        // Compute top Markov predicted next topic for every source topic
        $markovNext = [];
        foreach ($transitions as $src => $destMap) {
            arsort($destMap);
            $topNext = array_key_first($destMap);
            if ($topNext) {
                $markovNext[$src] = [
                    'topic' => $topNext,
                    'label' => $topicLabels[$topNext] ?? $topNext,
                    'count' => (int)$destMap[$topNext]
                ];
            }
        }

        $rank = function (array $map, int $total) use ($topicLabels): array {
            arsort($map);
            $out = [];
            foreach (array_slice($map, 0, 4, true) as $k => $cnt) {
                $out[] = [
                    'topic' => $k,
                    'label' => $topicLabels[$k] ?? $k,
                    'count' => (int)$cnt,
                    'share_pct' => $total > 0 ? round(($cnt / $total) * 100, 1) : 0.0
                ];
            }
            return $out;
        };

        arsort($entities);
        $topEntities = [];
        foreach (array_slice($entities, 0, 4, true) as $eName => $eCnt) {
            $topEntities[] = ['name' => $eName, 'count' => (int)$eCnt];
        }

        $dailyTop = $rank($daily, $totalDaily);
        $weeklyTop = $rank($weekly, $totalWeekly);
        $annualTop = $rank($annual, $totalAnnual);
        $slotTop = $rank($timeSlotHits, max(1, array_sum($timeSlotHits)));
        $dowTop = $rank($dowHits, max(1, array_sum($dowHits)));

        // Build Smart Personalized Suggestions + Pre-Warm Topics based on learned habits
        $suggestedPrompts = [];
        $prewarmTopics = [];
        $promptByTopic = [
            'liquidity' => 'كم السيولة المتاحة الآن؟',
            'liquidity_tomorrow' => 'ما توقع السيولة إلى الغد؟',
            'sales_today' => 'ما هي مبيعات اليوم مقارنة بالأمس؟',
            'sales_yesterday' => 'كم كانت مبيعات الأمس؟',
            'purchases' => 'ما هي مشتريات اليوم؟',
            'deliveries' => 'ما تسليم بضائع وإذونات اليوم؟',
            'inventory' => 'ما موقف المخزن والنواقص اليوم؟',
            'customers' => 'من أكبر عميل وأصغر عميل وموقف الذمم؟',
            'suppliers' => 'ما موقف الموردين والمستحقات؟',
            'cheques' => 'ما الشيكات المستحقة وتحويلات بنكك؟',
            'expenses_profit' => 'كم المصروفات وصافي الربح؟',
            'guardian' => 'هل المنشأة آمنة وما تنبيهات الحارس؟',
            'overview' => 'أعطني الموقف العام الشامل اليوم',
        ];

        $addPrewarm = function (string $tk) use (&$prewarmTopics, $promptByTopic): void {
            if ($tk !== '' && isset($promptByTopic[$tk]) && !in_array($tk, $prewarmTopics, true) && count($prewarmTopics) < 2) {
                $prewarmTopics[] = $tk;
            }
        };

        if (!empty($slotTop[0]['topic']) && isset($promptByTopic[$slotTop[0]['topic']])) {
            $suggestedPrompts[] = '🕒 معتادك في هذا الوقت: ' . $promptByTopic[$slotTop[0]['topic']];
            $addPrewarm($slotTop[0]['topic']);
        }
        if (!empty($topEntities[0]['name'])) {
            $suggestedPrompts[] = '👤 متابعتك المتكررة: كم رصيد ' . $topEntities[0]['name'] . '؟';
        }
        foreach ([$dailyTop[0]['topic'] ?? '', $weeklyTop[0]['topic'] ?? '', $annualTop[0]['topic'] ?? ''] as $tk) {
            if ($tk !== '' && isset($promptByTopic[$tk])) {
                $addPrewarm($tk);
                $p = $promptByTopic[$tk];
                if (!in_array($p, $suggestedPrompts, true)) $suggestedPrompts[] = $p;
            }
        }
        $addPrewarm('liquidity');
        $addPrewarm('sales_today');

        foreach (['كم السيولة اليوم وإلى الغد؟', 'ما هي مبيعات اليوم مقابل الأمس؟', 'ما تسليم بضائع وإذونات اليوم؟', 'من أكبر عميل وأصغر عميل؟'] as $defP) {
            if (count($suggestedPrompts) >= 5) break;
            if (!in_array($defP, $suggestedPrompts, true)) $suggestedPrompts[] = $defP;
        }

        // Executive personality classification
        $focusStyle = 'قيادي متوازن 360°';
        $leadAnnual = $annualTop[0]['topic'] ?? ($weeklyTop[0]['topic'] ?? '');
        if (in_array($leadAnnual, ['liquidity', 'liquidity_tomorrow', 'cheques'], true)) $focusStyle = 'حارس السيولة والتدفق النقدي';
        elseif (in_array($leadAnnual, ['sales_today', 'sales_yesterday', 'customers'], true)) $focusStyle = 'قائد النمو والمبيعات والعملاء';
        elseif (in_array($leadAnnual, ['inventory', 'deliveries', 'purchases'], true)) $focusStyle = 'مدير العمليات والمخازن والتوريد';
        elseif (in_array($leadAnnual, ['guardian', 'expenses_profit'], true)) $focusStyle = 'محافظ الحوكمة وضبط الأرباح';

        return [
            'focus_style' => $focusStyle,
            'totals' => ['daily' => $totalDaily, 'weekly' => $totalWeekly, 'annual' => $totalAnnual],
            'daily_top' => $dailyTop,
            'weekly_top' => $weeklyTop,
            'annual_top' => $annualTop,
            'time_slot_top' => $slotTop,
            'weekday_top' => $dowTop,
            'markov_next' => $markovNext,
            'prewarm_topics' => $prewarmTopics,
            'top_watched_entities' => $topEntities,
            'unmet_demands' => array_slice($unmetDemands, 0, 5),
            'personalized_suggestions' => array_slice($suggestedPrompts, 0, 5)
        ];
    }

    /**
     * PILLAR 1 + 3 + 4 — Deterministic Zero-Hallucination Executive CFO Brain.
     * Synthesizes spoken_reply, display_reply, KPI cards, proactive CFO insight, 1-tap actions & smart follow-ups
     * strictly from verified live ground-truth facts.
     */
    function vcfoBuildDeterministicReply(array $intent, array $facts, array $behavior = []): array {
        $topic = (string)($intent['topic'] ?? 'overview');
        $sub = (string)($intent['sub_intent'] ?? '');
        $kpis = [];
        $actions = [];
        $followUps = [];
        $insight = '';
        $display = '';
        $spoken = '';
        $resolvedEntity = null;

        // 1. Voice Action Bridge (Receipt/Payment Voucher or Navigation)
        if ($topic === 'voice_action' && is_array($intent['action_cmd'] ?? null)) {
            $cmd = $intent['action_cmd'];
            $display = '🎙️ جاهز لتنفيذ الأمر الصوتي بعد تأكيدك الصريح (صفر ترحيل أعمى): ' . (string)($cmd['label'] ?? '');
            $spoken = 'جهزت لك ' . (string)($cmd['label'] ?? 'الأمر الصوتي') . '. راجع البطاقة واضغط اعتماد للتنفيذ.';
            return [
                'display_reply' => $display,
                'spoken_reply' => $spoken,
                'executive_insight' => '🛡️ الحوكمة الوقائية: أي سند مالي صوتي يمر ببطاقة المراجعة والتفقيط قبل الترحيل.',
                'kpis' => [],
                'actions' => !empty($cmd['target_url']) ? [['label' => '🚀 ' . ($cmd['label'] ?? 'فتح الشاشة'), 'url' => $cmd['target_url']]] : [],
                'follow_ups' => ['كم السيولة بعد هذا السند؟', 'ما مبيعات اليوم؟', 'أعطني الموقف العام'],
                'action_cmd' => $cmd,
                'resolved_entity' => null,
                'engine' => 'sovereign_action_bridge'
            ];
        }

        // 2. Behavioral Self-Analytics Report
        if ($topic === 'behavior_report') {
            $tot = $behavior['totals'] ?? ['daily' => 0, 'weekly' => 0, 'annual' => 0];
            $dTop = $behavior['daily_top'][0]['label'] ?? 'لم يتشكل نمط يومي بعد';
            $wTop = $behavior['weekly_top'][0]['label'] ?? 'لم يتشكل نمط أسبوعي بعد';
            $aTop = $behavior['annual_top'][0]['label'] ?? 'لم يتشكل نمط سنوي بعد';
            $style = $behavior['focus_style'] ?? 'قيادي متوازن 360°';
            $ents = $behavior['top_watched_entities'] ?? [];
            $entTxt = !empty($ents)
                ? implode('، ', array_map(function ($e) { return $e['name'] . ' (' . $e['count'] . ' مرة)'; }, array_slice($ents, 0, 3)))
                : 'لا توجد جهات محددة متكررة بعد';

            $display = "🧠 **بصمة اهتماماتك القيادية:** {$style}\n"
                . "• **اليوم ({$tot['daily']} استفسار):** الأعلى اهتماماً لديك هو «{$dTop}».\n"
                . "• **هذا الأسبوع ({$tot['weekly']} استفسار):** تركيزك الأول على «{$wTop}».\n"
                . "• **خلال السنة ({$tot['annual']} استفسار):** محورك الاستراتيجي هو «{$aTop}».\n"
                . "• **أكثر الأطراف التي تتابعها:** {$entTxt}.";
            $spoken = "نمط قيادتك هو {$style}. اليوم ركزت أكثر على {$dTop}، وخلال الأسبوع على {$wTop}، وخلال السنة على {$aTop}.";
            $insight = '💡 أقوم تلقائياً بترتيب اقتراحاتي وتنبيهاتي الاستباقية لتطابق ما يهمك فعلاً كل صباح ومساء.';
            $kpis = [
                ['label' => 'استفسارات اليوم', 'value' => (string)$tot['daily'], 'tone' => 'sky'],
                ['label' => 'هذا الأسبوع', 'value' => (string)$tot['weekly'], 'tone' => 'indigo'],
                ['label' => 'خلال السنة', 'value' => (string)$tot['annual'], 'tone' => 'emerald'],
                ['label' => 'بصمتك القيادية', 'value' => $style, 'tone' => 'amber'],
            ];
            $followUps = array_slice($behavior['personalized_suggestions'] ?? ['كم السيولة اليوم؟', 'ما مبيعات اليوم؟', 'أعطني الموقف العام'], 0, 3);
            return [
                'display_reply' => $display, 'spoken_reply' => $spoken, 'executive_insight' => $insight,
                'kpis' => $kpis, 'actions' => [], 'follow_ups' => $followUps, 'action_cmd' => null,
                'resolved_entity' => null, 'engine' => 'sovereign_behavior_engine'
            ];
        }

        // 3. Named / Coreferenced Entity Deep-Dive Lookup ("ماذا عن رصيد فلان؟")
        if ($topic === 'entity_lookup') {
            $matches = $facts['entity_matches'] ?? [];
            $qName = (string)($intent['entity_query'] ?? '');
            if (empty($matches)) {
                $display = "🔍 بحثت في جميع العملاء والموردين والأصناف عن «{$qName}» ولم أجد مطابقة مباشرة حالياً.\nتأكد من الاسم أو اذكر أول كلمتين منه (مثلاً: رصيد شركة ...).";
                $spoken = "لم أجد حساباً مطابقاً لاسم {$qName} في قاعدة البيانات حالياً. جرب ذكر الاسم الثنائي أو جزء من اسم الشركة.";
                $actions = [['label' => '👥 استعراض كل العملاء', 'url' => 'mobile-dashboard.php?tab=customers']];
                $followUps = ['من أكبر عميل لدينا؟', 'من أكبر المدينين؟', 'ما موقف الموردين؟'];
            } else {
                $top = $matches[0];
                $resolvedEntity = [
                    'type' => $top['type'],
                    'id' => $top['id'] ?? '',
                    'name' => $top['name'],
                    'phone' => $top['phone'] ?? '',
                    'balance' => (float)($top['balance'] ?? 0)
                ];
                $bal = (float)($top['balance'] ?? 0);
                $typeAr = $top['type'] === 'supplier' ? 'مورد' : ($top['type'] === 'item' ? 'صنف مخزني' : 'عميل');

                if ($top['type'] === 'item') {
                    $qty = (float)($top['qty'] ?? 0);
                    $price = (float)($top['price'] ?? 0);
                    $cost = (float)($top['cost'] ?? 0);
                    $display = "📦 **الصنف: {$top['name']}**\n"
                        . "• الكمية المتوفرة بالمخازن: **" . vcfoFmt($qty) . "** وحدة\n"
                        . "• سعر البيع: **" . vcfoFmt($price) . " ج.س** | التكلفة: **" . vcfoFmt($cost) . " ج.س**";
                    $spoken = "الصنف {$top['name']} متوفر منه حالياً " . vcfoFmt($qty) . " وحدة، بسعر بيع " . vcfoSpokenMoney($price) . ".";
                    $insight = $qty <= 0 ? '🔴 هذا الصنف نافد تماماً من المخزن — يوصى بإصدار أمر شراء فوري.' : ($qty <= (float)($top['min_stock'] ?? 5) ? '🟡 الرصيد قرب حد إعادة الطلب — تابع التوريد مبكراً.' : '🟢 المخزون من هذا الصنف في المنطقة الآمنة.');
                    $kpis = [
                        ['label' => 'الكمية المتاحة', 'value' => vcfoFmt($qty), 'tone' => $qty <= 0 ? 'rose' : 'emerald'],
                        ['label' => 'سعر البيع', 'value' => vcfoFmt($price) . ' ج.س', 'tone' => 'sky'],
                        ['label' => 'التكلفة', 'value' => vcfoFmt($cost) . ' ج.س', 'tone' => 'amber'],
                    ];
                    $actions = [['label' => '📦 فتح شاشة المخازن', 'url' => 'mobile-makhzani.php']];
                    $followUps = ['ما موقف المخزن والنواقص اليوم؟', 'ما تسليم بضائع اليوم؟', 'ما مشتريات اليوم؟'];
                } else {
                    $act30 = (float)($top['activity_30d'] ?? 0);
                    $invCnt30 = (int)($top['invoices_30d'] ?? 0);
                    $pdcCnt = (int)($top['pdc_count'] ?? 0);
                    $pdcAmt = (float)($top['pdc_amount'] ?? 0);
                    $lastDate = (string)($top['last_date'] ?? 'غير مسجل');
                    $balWord = $top['type'] === 'customer'
                        ? ($bal > 0 ? 'مدين لكم (عليه)' : ($bal < 0 ? 'دائن (له رصيد مقدم)' : 'رصيده متوازن (صفر)'))
                        : ($bal > 0 ? 'دائن (له مستحقات عليكم)' : ($bal < 0 ? 'مدين لكم' : 'رصيده متوازن (صفر)'));

                    if ($sub === 'whatsapp_reminder' && $top['type'] === 'customer') {
                        $display = "💬 **جاهز لإرسال مطالبة واتساب إلى {$top['name']}**\n• الرصيد المستحق: **" . vcfoFmt($bal) . " ج.س**\n• اضغط زر الواتساب أدناه لفتح الرسالة المجهزة فوراً.";
                        $spoken = "جهزت لك مطالبة واتساب للعميل {$top['name']} برصيد " . vcfoSpokenMoney($bal) . ". اضغط على زر إرسال واتساب أسفل البطاقة.";
                    } elseif ($sub === 'cheques') {
                        $display = "🏦 **شيكات {$typeAr}: {$top['name']}**\n• عدد الشيكات القائمة: **{$pdcCnt}** شيك بإجمالي **" . vcfoFmt($pdcAmt) . " ج.س**\n• رصيده الجاري: **" . vcfoFmt($bal) . " ج.س**.";
                        $spoken = "{$top['name']} لديه {$pdcCnt} شيك قائم بقيمة " . vcfoSpokenMoney($pdcAmt) . "، ورصيده الجاري " . vcfoSpokenMoney($bal) . ".";
                    } elseif ($sub === 'activity') {
                        $display = "🧾 **حركة آخر 30 يوماً لـ {$top['name']} ({$typeAr})**\n• عدد الفواتير: **{$invCnt30}** فاتورة بإجمالي **" . vcfoFmt($act30) . " ج.س**\n• آخر حركة: **{$lastDate}** | الرصيد الحالي: **" . vcfoFmt($bal) . " ج.س**.";
                        $spoken = "خلال آخر ثلاثين يوماً، تعامل {$top['name']} بـ {$invCnt30} فاتورة قيمتها " . vcfoSpokenMoney($act30) . "، ورصيده الحالي " . vcfoSpokenMoney($bal) . ".";
                    } else {
                        $display = "👤 **{$top['name']} ({$typeAr})**\n"
                            . "• الرصيد الحالي: **" . vcfoFmt(abs($bal)) . " ج.س** ({$balWord})\n"
                            . "• حركة آخر 30 يوماً: **{$invCnt30}** فاتورة بقيمة **" . vcfoFmt($act30) . " ج.س**\n"
                            . "• شيكات قائمة: **{$pdcCnt}** (" . vcfoFmt($pdcAmt) . " ج.س) | آخر حركة: **{$lastDate}**";
                        $spoken = "{$typeAr} {$top['name']}، رصيده الحالي " . vcfoSpokenMoney(abs($bal)) . " {$balWord}. وخلال آخر ثلاثين يوماً له {$invCnt30} فاتورة بقيمة " . vcfoSpokenMoney($act30) . ".";
                    }

                    if (count($matches) > 1) {
                        $others = array_map(function ($m) { return $m['name'] . ' (' . vcfoFmt((float)$m['balance']) . ')'; }, array_slice($matches, 1, 2));
                        $display .= "\n• مطابقات قريبة أخرى: " . implode(' | ', $others);
                    }

                    $insight = ($top['type'] === 'customer' && $bal > 0 && $act30 <= 0)
                        ? '⚠️ تنبيه CFO: هذا العميل يحمل مديونية بدون أي فواتير حديثة خلال 30 يوماً — يوصى بتواصل تحصيل عاجل.'
                        : (($pdcCnt > 0) ? "🏦 يوجد ({$pdcCnt}) شيك مؤجل مرتبط بهذا الحساب بقيمة " . vcfoFmt($pdcAmt) . " ج.س." : '✅ وضع الحساب واضح ومحدّث لحظياً من دفتر الأستاذ.');

                    $kpis = [
                        ['label' => 'الرصيد الحالي', 'value' => vcfoFmt(abs($bal)) . ' ج.س', 'tone' => $bal > 0 ? 'rose' : 'emerald'],
                        ['label' => 'حركة 30 يوماً', 'value' => vcfoFmt($act30) . ' ج.س', 'tone' => 'sky'],
                        ['label' => 'الفواتير (30 يوم)', 'value' => (string)$invCnt30, 'tone' => 'indigo'],
                        ['label' => 'الشيكات القائمة', 'value' => $pdcCnt . ' (' . vcfoFmt($pdcAmt) . ')', 'tone' => 'amber'],
                    ];
                    $actions = [
                        ['label' => '📄 كشف الحساب', 'url' => 'mobile-dashboard.php?tab=customers&q=' . urlencode($top['name'])],
                        ['label' => '💵 سند قبض منه', 'url' => 'mobile-voucher.php?type=receipt&party=' . urlencode($top['name'])]
                    ];
                    if (!empty($top['phone'])) {
                        $waPhone = preg_replace('/\D+/', '', (string)$top['phone']);
                        if ($waPhone !== '') {
                            $waMsg = "السلام عليكم {$top['name']}، نود تذكيركم بأن رصيدكم الحالي لدى المنشأة هو " . vcfoFmt(abs($bal)) . " ج.س. شاكرين تعاونكم.";
                            $actions[] = ['label' => '💬 مطالبة واتساب', 'url' => 'https://wa.me/' . $waPhone . '?text=' . urlencode($waMsg), 'external' => true];
                        }
                    }
                    $followUps = ['كم اشترى خلال آخر 30 يوماً؟', 'هل لديه شيكات قائمة؟', 'أرسل له مطالبة واتساب'];
                }
            }
        }
        // 4. Live Liquidity Today
        elseif ($topic === 'liquidity') {
            $liq = (float)($facts['liquid_cash'] ?? 0);
            $recToday = (float)($facts['receipts_today'] ?? 0);
            $payToday = (float)($facts['payments_today'] ?? 0);
            $netToday = $recToday - $payToday;
            $takeedCnt = (int)($facts['takeed_pending_cnt'] ?? 0);
            $takeedAmt = (float)($facts['takeed_pending_amt'] ?? 0);
            $display = "💧 **موقف السيولة الحية الآن:**\n"
                . "• إجمالي السيولة المتاحة (الصناديق والبنوك): **" . vcfoFmt($liq) . " ج.س**\n"
                . "• المقبوضات اليوم: **+" . vcfoFmt($recToday) . "** | المصروفات والسداد: **-" . vcfoFmt($payToday) . "** (صافي اليوم: **" . ($netToday >= 0 ? '+' : '') . vcfoFmt($netToday) . " ج.س**)\n"
                . "• إشعارات بنكك/فوري قيد التأكيد: **{$takeedCnt}** إشعار بقيمة **" . vcfoFmt($takeedAmt) . " ج.س**.";
            $spoken = "السيولة المتاحة الآن هي " . vcfoSpokenMoney($liq) . ". قبضنا اليوم " . vcfoSpokenMoney($recToday) . " وصرفنا " . vcfoSpokenMoney($payToday) . ($takeedCnt > 0 ? "، ولديك {$takeedCnt} إشعار بنكي بانتظار التأكيد بقيمة " . vcfoSpokenMoney($takeedAmt) . "." : ".");
            $insight = $takeedCnt > 0
                ? "⚡ قرار فوري: اعتماد إشعارات «تأكيد» المعلقة سيرفع رصيدك المؤكد بـ " . vcfoFmt($takeedAmt) . " ج.س فوراً."
                : ($netToday < 0 ? '⚠️ تنبيه: المصروفات اليوم تجاوزت المقبوضات — راجع بنود الصرف في «سيولتي».' : '🟢 التدفق النقدي اليوم إيجابي والسيولة متماسكة.');
            $kpis = [
                ['label' => 'السيولة الحية', 'value' => vcfoFmt($liq) . ' ج.س', 'tone' => 'emerald'],
                ['label' => 'مقبوضات اليوم', 'value' => '+' . vcfoFmt($recToday), 'tone' => 'sky'],
                ['label' => 'مدفوعات اليوم', 'value' => '-' . vcfoFmt($payToday), 'tone' => 'rose'],
                ['label' => 'تأكيد معلق', 'value' => $takeedCnt . ' (' . vcfoFmt($takeedAmt) . ')', 'tone' => 'amber'],
            ];
            $actions = [
                ['label' => '💧 فتح شاشة سيولتي', 'url' => 'mobile-siyolaty.php'],
                ['label' => '✓ تأكيد التحويلات', 'url' => 'mobile-takeed.php'],
            ];
            $followUps = ['ما توقع السيولة إلى الغد؟', 'ما هي مبيعات اليوم؟', 'ما الشيكات المستحقة هذا الأسبوع؟'];
        }
        // 5. Tomorrow's Liquidity Forecast
        elseif ($topic === 'liquidity_tomorrow') {
            $liq = (float)($facts['liquid_cash'] ?? 0);
            $avgIn = (float)($facts['avg_daily_inflow'] ?? 0);
            $avgOut = (float)($facts['avg_daily_outflow'] ?? 0);
            $pdcInTom = (float)($facts['pdc_in_tomorrow'] ?? 0);
            $pdcOutTom = (float)($facts['pdc_out_tomorrow'] ?? 0);
            $projTom = $liq + ($avgIn * 0.85) + $pdcInTom - $avgOut - $pdcOutTom;
            $delta = $projTom - $liq;
            $display = "🔮 **توقع السيولة إلى الغد (نموذج تحفظي 85%):**\n"
                . "• السيولة الحالية اليوم: **" . vcfoFmt($liq) . " ج.س**\n"
                . "• السيولة المتوقعة بنهاية الغد: **" . vcfoFmt($projTom) . " ج.س** (" . ($delta >= 0 ? 'ارتفاع +' : 'انخفاض ') . vcfoFmt($delta) . " ج.س)\n"
                . "• شيكات واردة غداً: **+" . vcfoFmt($pdcInTom) . "** | شيكات صادرة غداً: **-" . vcfoFmt($pdcOutTom) . "**\n"
                . "• متوسط التحصيل اليومي: **" . vcfoFmt($avgIn) . "** مقابل متوسط الصرف: **" . vcfoFmt($avgOut) . "**.";
            $spoken = "السيولة المتوقعة غداً هي " . vcfoSpokenMoney($projTom) . "، " . ($delta >= 0 ? "بزيادة متوقعة " . vcfoSpokenMoney($delta) : "بانخفاض متوقع " . vcfoSpokenMoney(abs($delta))) . ($pdcOutTom > 0 ? "، مع وجود شيكات صادرة مستحقة غداً بقيمة " . vcfoSpokenMoney($pdcOutTom) . "." : ".");
            $insight = $projTom < 0
                ? '🔴 تحذير عجز سيولة غداً! ابدأ اليوم بتحصيل أكبر المدينين لتغطية الشيكات الصادرة.'
                : ($pdcOutTom > 0 ? '🟡 راقب تغطية الشيكات الصادرة غداً بقيمة ' . vcfoFmt($pdcOutTom) . ' ج.س قبل إغلاق البنوك.' : '🟢 وضع السيولة غداً مطمئن ولا توجد اختناقات نقدية متوقعة.');
            $kpis = [
                ['label' => 'السيولة الآن', 'value' => vcfoFmt($liq), 'tone' => 'sky'],
                ['label' => 'المتوقعة غداً', 'value' => vcfoFmt($projTom), 'tone' => $projTom < 0 ? 'rose' : 'emerald'],
                ['label' => 'شيكات واردة غداً', 'value' => '+' . vcfoFmt($pdcInTom), 'tone' => 'indigo'],
                ['label' => 'شيكات صادرة غداً', 'value' => '-' . vcfoFmt($pdcOutTom), 'tone' => 'amber'],
            ];
            $actions = [
                ['label' => '🏦 درع الشيكات PDC', 'url' => 'mobile-pdc.php'],
                ['label' => '🛡️ رادار الـ 14 يوماً', 'url' => 'mobile-governance-center.php'],
            ];
            $followUps = ['من أكبر عميل مدين للتحصيل اليوم؟', 'ما هي مبيعات اليوم؟', 'ما موقف الموردين؟'];
        }
        // 6. Sales Today / Yesterday / Comparison
        elseif ($topic === 'sales_today' || $topic === 'sales_yesterday') {
            $sToday = (float)($facts['sales_today'] ?? 0);
            $sTodayCnt = (int)($facts['sales_today_cnt'] ?? 0);
            $sTodayCash = (float)($facts['sales_today_cash'] ?? 0);
            $sTodayCredit = (float)($facts['sales_today_credit'] ?? 0);
            $sYest = (float)($facts['sales_yesterday'] ?? 0);
            $sYestCnt = (int)($facts['sales_yesterday_cnt'] ?? 0);
            $sWeek = (float)($facts['sales_7d'] ?? 0);
            $pctDiff = $sYest > 0 ? round((($sToday - $sYest) / $sYest) * 100, 1) : ($sToday > 0 ? 100.0 : 0.0);
            $creditRatio = $sToday > 0 ? round(($sTodayCredit / $sToday) * 100, 1) : 0.0;

            if ($topic === 'sales_yesterday') {
                $display = "📅 **مبيعات الأمس ومقارنتها باليوم:**\n"
                    . "• مبيعات الأمس: **" . vcfoFmt($sYest) . " ج.س** عبر **{$sYestCnt}** فاتورة.\n"
                    . "• مبيعات اليوم حتى الآن: **" . vcfoFmt($sToday) . " ج.س** ({$sTodayCnt} فاتورة — فارق **" . ($pctDiff >= 0 ? '+' : '') . "{$pctDiff}%**).\n"
                    . "• إجمالي مبيعات آخر 7 أيام: **" . vcfoFmt($sWeek) . " ج.س**.";
                $spoken = "مبيعات الأمس كانت " . vcfoSpokenMoney($sYest) . " من {$sYestCnt} فاتورة، ومبيعات اليوم حتى الآن " . vcfoSpokenMoney($sToday) . ".";
            } else {
                $display = "🛒 **مبيعات اليوم وتحليل الأداء:**\n"
                    . "• إجمالي مبيعات اليوم: **" . vcfoFmt($sToday) . " ج.س** (**{$sTodayCnt}** فاتورة)\n"
                    . "• نقدي/بنكي: **" . vcfoFmt($sTodayCash) . "** | آجل: **" . vcfoFmt($sTodayCredit) . "** (نسبة الآجل **{$creditRatio}%**)\n"
                    . "• مقارنة بالأمس (" . vcfoFmt($sYest) . " ج.س): **" . ($pctDiff >= 0 ? "ارتفاع +{$pctDiff}%" : "انخفاض {$pctDiff}%") . "**\n"
                    . "• إجمالي آخر 7 أيام: **" . vcfoFmt($sWeek) . " ج.س**.";
                $spoken = "مبيعات اليوم بلغت " . vcfoSpokenMoney($sToday) . " عبر {$sTodayCnt} فاتورة، " . ($sYest > 0 ? ($pctDiff >= 0 ? "بزيادة {$pctDiff} في المئة عن الأمس" : "بانخفاض " . abs($pctDiff) . " في المئة عن الأمس") : "ومبيعات الأمس كانت " . vcfoSpokenMoney($sYest)) . ".";
            }
            $insight = $creditRatio >= 55.0
                ? "⚠️ ملاحظة المدير المالي: {$creditRatio}% من مبيعات اليوم آجلة — راقب سقوف الائتمان والتحصيل لحماية السيولة."
                : ($sToday > $sYest ? '🚀 زخم بيع ممتاز اليوم يتفوق على أداء الأمس.' : '💡 يمكنك مراجعة العملاء الخاملين أو عروض البورصة لتنشيط مبيعات المساء.');
            $kpis = [
                ['label' => 'مبيعات اليوم', 'value' => vcfoFmt($sToday), 'tone' => 'emerald'],
                ['label' => 'مبيعات الأمس', 'value' => vcfoFmt($sYest), 'tone' => 'sky'],
                ['label' => 'نسبة الآجل اليوم', 'value' => $creditRatio . '%', 'tone' => $creditRatio >= 55 ? 'amber' : 'indigo'],
                ['label' => 'آخر 7 أيام', 'value' => vcfoFmt($sWeek), 'tone' => 'emerald'],
            ];
            $actions = [
                ['label' => '🛒 فتح الكاشير POS', 'url' => 'mobile-cashier.php'],
                ['label' => '📊 تقارير المبيعات', 'url' => 'mobile-dashboard.php?tab=reports'],
            ];
            $followUps = ['ما هي مشتريات اليوم؟', 'ما تسليم بضائع اليوم؟', 'كم السيولة الحية الآن؟'];
        }
        // 7. Purchases Today / Period
        elseif ($topic === 'purchases') {
            $pToday = (float)($facts['purchases_today'] ?? 0);
            $pTodayCnt = (int)($facts['purchases_today_cnt'] ?? 0);
            $pYest = (float)($facts['purchases_yesterday'] ?? 0);
            $p30 = (float)($facts['purchases_30d'] ?? 0);
            $payables = (float)($facts['payables_total'] ?? 0);
            $display = "📥 **موقف المشتريات والتوريد:**\n"
                . "• مشتريات اليوم: **" . vcfoFmt($pToday) . " ج.س** (**{$pTodayCnt}** فاتورة)\n"
                . "• مشتريات الأمس: **" . vcfoFmt($pYest) . " ج.س**\n"
                . "• إجمالي مشتريات آخر 30 يوماً: **" . vcfoFmt($p30) . " ج.س**\n"
                . "• إجمالي مستحقات الموردين القائمة: **" . vcfoFmt($payables) . " ج.س**.";
            $spoken = "مشتريات اليوم بلغت " . vcfoSpokenMoney($pToday) . " عبر {$pTodayCnt} فاتورة، ومشتريات الأمس " . vcfoSpokenMoney($pYest) . "، وإجمالي آخر ثلاثين يوماً " . vcfoSpokenMoney($p30) . ".";
            $insight = ($pToday > (float)($facts['sales_today'] ?? 0) && $pToday > 0)
                ? '⚖️ مشتريات اليوم تفوق مبيعات اليوم — تأكد من تغطية المخزون السريع الحركة وليس تجميد السيولة.'
                : '✅ وتيرة المشتريات متزنة مع حركة المبيعات والتوريد.';
            $kpis = [
                ['label' => 'مشتريات اليوم', 'value' => vcfoFmt($pToday), 'tone' => 'sky'],
                ['label' => 'مشتريات الأمس', 'value' => vcfoFmt($pYest), 'tone' => 'indigo'],
                ['label' => 'آخر 30 يوماً', 'value' => vcfoFmt($p30), 'tone' => 'emerald'],
                ['label' => 'مستحقات الموردين', 'value' => vcfoFmt($payables), 'tone' => 'amber'],
            ];
            $actions = [['label' => '🛡️ درع المشتريات الذكي', 'url' => 'mobile-procurement.php']];
            $followUps = ['ما تسليم بضائع وإذونات اليوم؟', 'ما موقف الموردين؟', 'ما موقف المخزن والنواقص؟'];
        }
        // 8. Goods Deliveries & Warehouse Vouchers / Permissions Today
        elseif ($topic === 'deliveries') {
            $outCnt = (int)($facts['deliveries_out_cnt'] ?? 0);
            $outQty = (float)($facts['deliveries_out_qty'] ?? 0);
            $inCnt = (int)($facts['deliveries_in_cnt'] ?? 0);
            $inQty = (float)($facts['deliveries_in_qty'] ?? 0);
            $trCnt = (int)($facts['transfers_today_cnt'] ?? 0);
            $recent = $facts['deliveries_recent'] ?? [];
            $lines = '';
            if (!empty($recent)) {
                $lines = "\n• **أحدث الإذونات والحركات اليوم:**\n" . implode("\n", array_map(function ($x) {
                    return "  - {$x['type_ar']}: {$x['label']} (كمية " . vcfoFmt((float)$x['qty']) . ")";
                }, array_slice($recent, 0, 4)));
            }
            $display = "🚚 **تسليمات البضائع وإذونات المخازن اليوم:**\n"
                . "• إذونات التسليم / الصرف المخزني اليوم: **{$outCnt}** حركة بإجمالي **" . vcfoFmt($outQty) . "** وحدة\n"
                . "• إذونات الاستلام / التوريد المخزني اليوم: **{$inCnt}** حركة بإجمالي **" . vcfoFmt($inQty) . "** وحدة\n"
                . "• التحويلات بين المخازن اليوم: **{$trCnt}** إذن{$lines}";
            $spoken = "سُجل اليوم {$outCnt} إذن تسليم وصرف بضائع بإجمالي " . vcfoFmt($outQty) . " وحدة، و{$inCnt} إذن استلام بضائع بإجمالي " . vcfoFmt($inQty) . " وحدة" . ($trCnt > 0 ? "، بالإضافة إلى {$trCnt} تحويل بين المخازن." : ".");
            $insight = ($outCnt === 0 && (int)($facts['sales_today_cnt'] ?? 0) > 0)
                ? '⚠️ انتباه حوكمي: توجد فواتير مبيعات اليوم دون تسجيل إذونات تسليم مخزنية بعد — راجع «مخزني» للتطابق الثلاثي.'
                : '✅ حركة الإذونات والتسليمات مراقبة لحظياً بسجل حركات المخزون.';
            $kpis = [
                ['label' => 'إذونات تسليم/صرف', 'value' => $outCnt . ' (' . vcfoFmt($outQty) . ')', 'tone' => 'sky'],
                ['label' => 'إذونات استلام', 'value' => $inCnt . ' (' . vcfoFmt($inQty) . ')', 'tone' => 'emerald'],
                ['label' => 'تحويلات مخزنية', 'value' => (string)$trCnt, 'tone' => 'indigo'],
            ];
            $actions = [['label' => '📦 فتح مخزني والإذونات', 'url' => 'mobile-makhzani.php']];
            $followUps = ['ما موقف المخزن والنواقص اليوم؟', 'ما هي مبيعات اليوم؟', 'ما هي مشتريات اليوم؟'];
        }
        // 9. Warehouse & Inventory Position
        elseif ($topic === 'inventory') {
            $iCnt = (int)($facts['items_count'] ?? 0);
            $whCnt = (int)($facts['warehouses_count'] ?? 0);
            $invVal = (float)($facts['inventory_value'] ?? 0);
            $zeroCnt = (int)($facts['zero_stock_count'] ?? 0);
            $lowCnt = (int)($facts['low_stock_count'] ?? 0);
            $lowNames = $facts['low_stock_items'] ?? [];
            $topValNames = $facts['top_value_items'] ?? [];
            $lowLine = !empty($lowNames) ? "\n• **أبرز النواقص:** " . implode('، ', array_slice($lowNames, 0, 4)) : '';
            $topLine = !empty($topValNames) ? "\n• **أعلى الأصناف قيمة:** " . implode('، ', array_slice($topValNames, 0, 3)) : '';
            $display = "📦 **موقف المخازن والمخزون اليوم:**\n"
                . "• عدد الأصناف النشطة: **{$iCnt}** صنف في **{$whCnt}** مخزن\n"
                . "• القيمة التقديرية للمخزون بالتكلفة: **" . vcfoFmt($invVal) . " ج.س**\n"
                . "• أصناف منتهية (صفر): **{$zeroCnt}** | أصناف قرب النفاد: **{$lowCnt}**{$lowLine}{$topLine}";
            $spoken = "لديك {$iCnt} صنف بالمخزون بقيمة تقديرية " . vcfoSpokenMoney($invVal) . ". يوجد {$zeroCnt} صنف منتهي و{$lowCnt} صنف وصل لحد إعادة الطلب.";
            $insight = ($zeroCnt > 0 || $lowCnt > 0)
                ? "🚨 توصية وقائية: لديك " . ($zeroCnt + $lowCnt) . " صنف يحتاج إعادة توريد حتى لا تفقد مبيعات هذا الأسبوع."
                : '🟢 المخازن ممتلئة ومتوازنة بدون نواقص حرجة اليوم.';
            $kpis = [
                ['label' => 'قيمة المخزون', 'value' => vcfoFmt($invVal) . ' ج.س', 'tone' => 'emerald'],
                ['label' => 'عدد الأصناف', 'value' => (string)$iCnt, 'tone' => 'sky'],
                ['label' => 'أصناف منتهية', 'value' => (string)$zeroCnt, 'tone' => $zeroCnt > 0 ? 'rose' : 'emerald'],
                ['label' => 'قرب النفاد', 'value' => (string)$lowCnt, 'tone' => $lowCnt > 0 ? 'amber' : 'emerald'],
            ];
            $actions = [
                ['label' => '📦 مخزني والجرد', 'url' => 'mobile-makhzani.php'],
                ['label' => '🛡️ أمر شراء للنواقص', 'url' => 'mobile-procurement.php'],
            ];
            $followUps = ['ما تسليم بضائع اليوم؟', 'ما مشتريات اليوم؟', 'كم السيولة المتاحة للتوريد؟'];
        }
        // 10. Customers 360° (Largest, Smallest, Debtors, Overview)
        elseif ($topic === 'customers') {
            $cCnt = (int)($facts['customers_count'] ?? 0);
            $recTot = (float)($facts['receivables_total'] ?? 0);
            $largest = $facts['largest_customer'] ?? null;
            $smallest = $facts['smallest_customer'] ?? null;
            $topDebtors = $facts['top_debtors'] ?? [];

            $lgTxt = $largest ? "**{$largest['name']}** (مبيعات/تعامل: " . vcfoFmt((float)$largest['metric']) . " ج.س | رصيد: " . vcfoFmt((float)$largest['balance']) . " ج.س)" : 'لا توجد بيانات كافية';
            $smTxt = $smallest ? "**{$smallest['name']}** (تعامل: " . vcfoFmt((float)$smallest['metric']) . " ج.س | رصيد: " . vcfoFmt((float)$smallest['balance']) . " ج.س)" : 'لا توجد بيانات كافية';
            $debtList = !empty($topDebtors)
                ? "\n• **أعلى 3 مدينين:** " . implode(' | ', array_map(function ($d) { return $d['name'] . ' (' . vcfoFmt((float)$d['balance']) . ')'; }, array_slice($topDebtors, 0, 3)))
                : '';

            if ($sub === 'largest' && $largest) {
                $resolvedEntity = ['type' => 'customer', 'name' => $largest['name'], 'phone' => $largest['phone'] ?? '', 'balance' => (float)$largest['balance']];
                $display = "🏆 **أكبر عميل في المنشأة:**\n• {$lgTxt}\n• إجمالي عملائك: **{$cCnt}** عميل بإجمالي ذمم **" . vcfoFmt($recTot) . " ج.س**.";
                $spoken = "أكبر عميل لديك هو {$largest['name']} بحجم تعامل " . vcfoSpokenMoney((float)$largest['metric']) . "، ورصيده الحالي " . vcfoSpokenMoney((float)$largest['balance']) . ".";
            } elseif ($sub === 'smallest' && $smallest) {
                $resolvedEntity = ['type' => 'customer', 'name' => $smallest['name'], 'phone' => $smallest['phone'] ?? '', 'balance' => (float)$smallest['balance']];
                $display = "📉 **أصغر / أقل عميل نشاطاً:**\n• {$smTxt}\n• عدد العملاء الإجمالي: **{$cCnt}** عميل.";
                $spoken = "أقل عميل نشاطاً هو {$smallest['name']} بحجم تعامل " . vcfoSpokenMoney((float)$smallest['metric']) . "، ورصيده " . vcfoSpokenMoney((float)$smallest['balance']) . ".";
            } else {
                $display = "👥 **موقف العملاء 360°:**\n"
                    . "• إجمالي العملاء: **{$cCnt}** عميل | إجمالي الذمم عند العملاء: **" . vcfoFmt($recTot) . " ج.س**\n"
                    . "• 🏆 **أكبر عميل:** {$lgTxt}\n"
                    . "• 📉 **أصغر عميل:** {$smTxt}{$debtList}";
                $spoken = "لديك {$cCnt} عميل بإجمالي ذمم " . vcfoSpokenMoney($recTot) . ". أكبر عميل هو " . ($largest['name'] ?? 'غير محدد') . "، وأصغر عميل هو " . ($smallest['name'] ?? 'غير محدد') . ".";
            }
            $topConcentration = ($recTot > 0 && !empty($topDebtors[0]['balance'])) ? round(($topDebtors[0]['balance'] / $recTot) * 100, 1) : 0.0;
            $insight = $topConcentration >= 30.0
                ? "⚠️ تنبيه تركز ائتماني: العميل [{$topDebtors[0]['name']}] وحده يمثل {$topConcentration}% من إجمالي ذمم العملاء — فعّل متابعة التحصيل!"
                : '✅ توزيع ذمم العملاء متوازن ولا يوجد تركز خطير في عميل واحد.';
            $kpis = [
                ['label' => 'عدد العملاء', 'value' => (string)$cCnt, 'tone' => 'sky'],
                ['label' => 'إجمالي الذمم', 'value' => vcfoFmt($recTot) . ' ج.س', 'tone' => 'rose'],
                ['label' => 'أكبر عميل', 'value' => (string)($largest['name'] ?? '—'), 'tone' => 'emerald'],
                ['label' => 'أصغر عميل', 'value' => (string)($smallest['name'] ?? '—'), 'tone' => 'amber'],
            ];
            $actions = [['label' => '👥 إدارة العملاء والذمم', 'url' => 'mobile-dashboard.php?tab=customers']];
            $followUps = !empty($topDebtors[0]['name'])
                ? ['ماذا عن رصيد ' . $topDebtors[0]['name'] . '؟', 'ما هي مبيعات اليوم؟', 'كم السيولة اليوم وإلى الغد؟']
                : ['ما هي مبيعات اليوم؟', 'ما موقف الموردين؟', 'كم السيولة المتاحة؟'];
        }
        // 11. Suppliers
        elseif ($topic === 'suppliers') {
            $sCnt = (int)($facts['suppliers_count'] ?? 0);
            $payTot = (float)($facts['payables_total'] ?? 0);
            $lgSup = $facts['largest_supplier'] ?? null;
            $smSup = $facts['smallest_supplier'] ?? null;
            $display = "🏭 **موقف الموردين والالتزامات:**\n"
                . "• عدد الموردين: **{$sCnt}** مورد | إجمالي المستحقات لهم: **" . vcfoFmt($payTot) . " ج.س**\n"
                . ($lgSup ? "• 🏆 **أكبر مورد:** {$lgSup['name']} (" . vcfoFmt((float)$lgSup['balance']) . " ج.س)\n" : '')
                . ($smSup ? "• 🔹 **أصغر مورد:** {$smSup['name']} (" . vcfoFmt((float)$smSup['balance']) . " ج.س)" : '');
            $spoken = "لديك {$sCnt} مورد بإجمالي مستحقات " . vcfoSpokenMoney($payTot) . ($lgSup ? "، وأكبر مورد هو {$lgSup['name']} بمستحق " . vcfoSpokenMoney((float)$lgSup['balance']) . "." : ".");
            $insight = ($payTot > (float)($facts['liquid_cash'] ?? 0) && $payTot > 0)
                ? '⚖️ مستحقات الموردين تتجاوز السيولة النقدية الحالية — جدول الدفعات بالتوازي مع تحصيلات العملاء.'
                : '🟢 التزامات الموردين مغطاة بالكامل وبوضع مالي مريح.';
            $kpis = [
                ['label' => 'عدد الموردين', 'value' => (string)$sCnt, 'tone' => 'sky'],
                ['label' => 'إجمالي المستحقات', 'value' => vcfoFmt($payTot) . ' ج.س', 'tone' => 'amber'],
                ['label' => 'أكبر مورد', 'value' => (string)($lgSup['name'] ?? '—'), 'tone' => 'indigo'],
            ];
            $actions = [['label' => '🛡️ درع المشتريات والموردين', 'url' => 'mobile-procurement.php']];
            $followUps = ['ما مشتريات اليوم؟', 'كم السيولة إلى الغد؟', 'ما الشيكات الصادرة؟'];
        }
        // 12. PDC Cheques & Bank Transfers
        elseif ($topic === 'cheques') {
            $inCnt = (int)($facts['pdc_in_7d_cnt'] ?? 0);
            $inAmt = (float)($facts['pdc_in_7d_amt'] ?? 0);
            $outCnt = (int)($facts['pdc_out_7d_cnt'] ?? 0);
            $outAmt = (float)($facts['pdc_out_7d_amt'] ?? 0);
            $bouncedCnt = (int)($facts['pdc_bounced_cnt'] ?? 0);
            $tkCnt = (int)($facts['takeed_pending_cnt'] ?? 0);
            $tkAmt = (float)($facts['takeed_pending_amt'] ?? 0);
            $display = "🏦 **رادار الشيكات (7 أيام) وإشعارات بنكك:**\n"
                . "• شيكات واردة تستحق خلال 7 أيام: **{$inCnt}** شيك بقيمة **+" . vcfoFmt($inAmt) . " ج.س**\n"
                . "• شيكات صادرة تستحق خلال 7 أيام: **{$outCnt}** شيك بقيمة **-" . vcfoFmt($outAmt) . " ج.س**\n"
                . "• شيكات مرتدة/متعثرة: **{$bouncedCnt}** | إشعارات «تأكيد» المعلقة: **{$tkCnt}** (" . vcfoFmt($tkAmt) . " ج.س).";
            $spoken = "خلال الأيام السبعة القادمة لديك {$inCnt} شيك وارد بقيمة " . vcfoSpokenMoney($inAmt) . "، و{$outCnt} شيك صادر بقيمة " . vcfoSpokenMoney($outAmt) . ($bouncedCnt > 0 ? "، وتنبيه بوجود {$bouncedCnt} شيك مرتد." : ".");
            $insight = $bouncedCnt > 0
                ? "🚨 تحذير قانوني ومالي: يوجد ({$bouncedCnt}) شيك مرتد يحتاج إجراء تحصيل أو إيقاف ائتمان فوري."
                : ($outAmt > (float)($facts['liquid_cash'] ?? 0) ? '⚠️ الشيكات الصادرة هذا الأسبوع تفوق السيولة الحاضرة — خطط لتغطيتها مبكراً.' : '🟢 محفظة الشيكات سليمة ومغطاة بالكامل.');
            $kpis = [
                ['label' => 'شيكات واردة 7 أيام', 'value' => $inCnt . ' (' . vcfoFmt($inAmt) . ')', 'tone' => 'emerald'],
                ['label' => 'شيكات صادرة 7 أيام', 'value' => $outCnt . ' (' . vcfoFmt($outAmt) . ')', 'tone' => 'amber'],
                ['label' => 'شيكات مرتدة', 'value' => (string)$bouncedCnt, 'tone' => $bouncedCnt > 0 ? 'rose' : 'emerald'],
                ['label' => 'تحويلات معلقة', 'value' => $tkCnt . ' (' . vcfoFmt($tkAmt) . ')', 'tone' => 'sky'],
            ];
            $actions = [
                ['label' => '🏦 درع الشيكات', 'url' => 'mobile-pdc.php'],
                ['label' => '✓ تأكيد التحويلات', 'url' => 'mobile-takeed.php'],
            ];
            $followUps = ['ما توقع السيولة إلى الغد؟', 'من أكبر عميل مدين؟', 'ما موقف الموردين؟'];
        }
        // 13. Expenses & Profitability
        elseif ($topic === 'expenses_profit') {
            $expToday = (float)($facts['expenses_today'] ?? 0);
            $expMonth = (float)($facts['expenses_month'] ?? 0);
            $salesToday = (float)($facts['sales_today'] ?? 0);
            $salesMonth = (float)($facts['sales_30d'] ?? 0);
            $purMonth = (float)($facts['purchases_30d'] ?? 0);
            $estNet = $salesMonth - $purMonth - $expMonth;
            $display = "👛 **المصروفات والربحية التقديرية:**\n"
                . "• مصروفات اليوم: **" . vcfoFmt($expToday) . " ج.س** | مصروفات الشهر: **" . vcfoFmt($expMonth) . " ج.س**\n"
                . "• مبيعات آخر 30 يوماً: **" . vcfoFmt($salesMonth) . " ج.س** | مشتريات 30 يوماً: **" . vcfoFmt($purMonth) . " ج.س**\n"
                . "• صافي الفائض التشغيلي التقريبي (30 يوم): **" . vcfoFmt($estNet) . " ج.س**.";
            $spoken = "مصروفات اليوم " . vcfoSpokenMoney($expToday) . "، ومصروفات الشهر " . vcfoSpokenMoney($expMonth) . ". وصافي الفائض التشغيلي لآخر ثلاثين يوماً يقارب " . vcfoSpokenMoney($estNet) . ".";
            $insight = ($salesToday > 0 && $expToday > ($salesToday * 0.35))
                ? '⚠️ المصروفات اليوم تجاوزت 35% من مبيعات اليوم — راجع بنود الصرف في «مصروفي».'
                : '✅ نسبة المصروفات ضمن الحدود التشغيلية المنضبطة.';
            $kpis = [
                ['label' => 'مصروفات اليوم', 'value' => vcfoFmt($expToday), 'tone' => 'rose'],
                ['label' => 'مصروفات الشهر', 'value' => vcfoFmt($expMonth), 'tone' => 'amber'],
                ['label' => 'مبيعات 30 يوماً', 'value' => vcfoFmt($salesMonth), 'tone' => 'sky'],
                ['label' => 'الفائض التشغيلي', 'value' => vcfoFmt($estNet), 'tone' => $estNet >= 0 ? 'emerald' : 'rose'],
            ];
            $actions = [
                ['label' => '👛 فتح مصروفي', 'url' => 'mobile-masroofy.php'],
                ['label' => '🛡️ جسر الربح للكاش', 'url' => 'mobile-governance-center.php'],
            ];
            $followUps = ['كم السيولة الحية الآن؟', 'ما هي مبيعات اليوم؟', 'هل المنشأة آمنة؟'];
        }
        // 14. Sovereign Guardian & Governance Health
        elseif ($topic === 'guardian') {
            $chainOk = !empty($facts['chain_intact']);
            $freezeActive = !empty($facts['panic_freeze_active']);
            $mcPend = (int)($facts['maker_checker_pending'] ?? 0);
            $tkPend = (int)($facts['takeed_pending_cnt'] ?? 0);
            $status = $freezeActive ? '🛑 تجميد طارئ مفعل' : (!$chainOk ? '🔴 تنبيه حرج في سلسلة التدقيق' : (($mcPend > 0 || $tkPend > 0) ? '🟡 مستقرة مع مهام اعتماد معلقة' : '🟢 سليمة ومتوازنة 100%'));
            $display = "🛡️ **تقرير الحارس الأمين والحوكمة الذرية:**\n"
                . "• الحالة العامة: **{$status}**\n"
                . "• سلامة سلسلة التدقيق المشفرة: **" . ($chainOk ? '✅ سليمة 100%' : '🚨 تحتاج مراجعة') . "**\n"
                . "• طلبات اعتماد العينين المعلقة: **{$mcPend}** | إشعارات تأكيد المعلقة: **{$tkPend}**\n"
                . "• وضع الطوارئ والتجميد: **" . ($freezeActive ? '🛑 مُفعّل' : '🟢 مفتوح طبيعي') . "**.";
            $spoken = "حالة الحارس الأمين الآن: {$status}. سلسلة التدقيق " . ($chainOk ? "سليمة مئة في المئة" : "تحتاج مراجعة فورية") . ($mcPend > 0 ? "، ولديك {$mcPend} طلب بانتظار اعتمادك." : ".");
            $insight = ($mcPend > 0) ? "⚖️ لديك ({$mcPend}) عملية مالية بانتظار اعتماد العين الثانية في غرفة الحوكمة." : '🛡️ جميع بوابات الحوكمة الذرية وسجل التشفير تعمل بحماية كاملة.';
            $kpis = [
                ['label' => 'سلسلة التشفير', 'value' => $chainOk ? 'سليمة 100%' : 'تحذير!', 'tone' => $chainOk ? 'emerald' : 'rose'],
                ['label' => 'اعتماد العينين', 'value' => (string)$mcPend, 'tone' => $mcPend > 0 ? 'amber' : 'emerald'],
                ['label' => 'إشعارات تأكيد', 'value' => (string)$tkPend, 'tone' => $tkPend > 0 ? 'amber' : 'sky'],
                ['label' => 'حالة الطوارئ', 'value' => $freezeActive ? 'مجمدة' : 'طبيعية', 'tone' => $freezeActive ? 'rose' : 'emerald'],
            ];
            $actions = [['label' => '🛡️ غرفة الحوكمة الذرية', 'url' => 'mobile-governance-center.php']];
            $followUps = ['كم السيولة اليوم وإلى الغد؟', 'ما الشيكات المستحقة؟', 'أعطني الموقف العام'];
        }
        // 15. Unmet-Demand / Product-Evolution Request (Captures missing ERP capability & notifies developers!)
        elseif ($topic === 'unmet_demand') {
            $u = is_array($intent['unmet_demand'] ?? null) ? $intent['unmet_demand'] : [];
            $sum = (string)($u['demand_summary'] ?? 'طلب تطوير جديد غير متوفر حالياً');
            $display = "💡 **فكرة وطلب تطوير ممتاز للبرنامج: «{$sum}»**\n"
                . "• هذه القدرة غير مضمّنة كوحدة مستقلة في الإصدار الحالي، لكنني **سجّلتها تلقائياً في رادار تطوير البرنامج** وأرسلت إشعاراً رسمياً للإدارة وفريق التطوير لتوسيع النظام وتلبيتها.\n"
                . "• في الوقت نفسه، يمكنني مساعدتك الآن بتحليل أرقامك الحالية المتعلقة بالسيولة، المبيعات، المشتريات، المخازن، والعملاء لاتخاذ قرارك الفوري.";
            $spoken = "سؤال ممتاز. ميزة {$sum} غير مضمنة حالياً في النظام، وقد سجلتها فوراً في رادار التطوير وأرسلت إشعاراً لتطوير البرنامج وتغطية هذا الاحتياج. وفي الوقت الحالي أستطيع مساعدتك بكل الأرقام الحية المتوفرة في منشأتك.";
            $insight = '🚀 رادار تطوير النظام الذكي: كل احتياج غير متوفر تطلبه يُرفع تلقائياً كأولوية تطوير للإدارة والمبرمجين!';
            $kpis = [
                ['label' => 'حالة الطلب', 'value' => 'تم التوثيق والإشعار ✅', 'tone' => 'emerald'],
                ['label' => 'التصنيف', 'value' => (string)($u['category'] ?? 'تطوير مقترح'), 'tone' => 'indigo'],
            ];
            $actions = [['label' => '🛡️ غرفة الحوكمة والتطوير', 'url' => 'mobile-governance-center.php']];
            $followUps = ['حلل سلوكي واهتماماتي', 'أعطني الموقف العام الشامل اليوم', 'كم السيولة اليوم وإلى الغد؟'];
        }
        // 16. Comprehensive Executive 360° Overview
        else {
            $liq = (float)($facts['liquid_cash'] ?? 0);
            $sToday = (float)($facts['sales_today'] ?? 0);
            $sYest = (float)($facts['sales_yesterday'] ?? 0);
            $pToday = (float)($facts['purchases_today'] ?? 0);
            $recTot = (float)($facts['receivables_total'] ?? 0);
            $invVal = (float)($facts['inventory_value'] ?? 0);
            $outCnt = (int)($facts['deliveries_out_cnt'] ?? 0);
            $zeroCnt = (int)($facts['zero_stock_count'] ?? 0);
            $display = "👑 **الموقف التنفيذي الشامل لمنشأتك اليوم:**\n"
                . "• 💧 السيولة الحية: **" . vcfoFmt($liq) . " ج.س**\n"
                . "• 🛒 مبيعات اليوم: **" . vcfoFmt($sToday) . " ج.س** (مقابل الأمس: " . vcfoFmt($sYest) . ")\n"
                . "• 📥 مشتريات اليوم: **" . vcfoFmt($pToday) . " ج.س** | 🚚 إذونات تسليم اليوم: **{$outCnt}**\n"
                . "• 👥 ذمم العملاء: **" . vcfoFmt($recTot) . " ج.س** | 📦 قيمة المخزون: **" . vcfoFmt($invVal) . " ج.س**";
            $spoken = "أهلاً بك. السيولة الحية الآن " . vcfoSpokenMoney($liq) . "، ومبيعات اليوم " . vcfoSpokenMoney($sToday) . "، ومشتريات اليوم " . vcfoSpokenMoney($pToday) . "، وإجمالي ذمم العملاء " . vcfoSpokenMoney($recTot) . ". اسألني عن أي تفصيل أو عميل بالاسم.";
            $insight = $zeroCnt > 0
                ? "💡 ملاحظة استباقية: لديك {$zeroCnt} صنف منتهي بالمخزن — قل «ما موقف المخزن؟» لاستعراض النواقص."
                : '🟢 المؤشرات الرئيسية مستقرة وجاهز لمناقشة أي بند أو عميل أو توقعات الغد بالتفصيل.';
            $kpis = [
                ['label' => 'السيولة الحية', 'value' => vcfoFmt($liq), 'tone' => 'emerald'],
                ['label' => 'مبيعات اليوم', 'value' => vcfoFmt($sToday), 'tone' => 'sky'],
                ['label' => 'مشتريات اليوم', 'value' => vcfoFmt($pToday), 'tone' => 'indigo'],
                ['label' => 'ذمم العملاء', 'value' => vcfoFmt($recTot), 'tone' => 'amber'],
            ];
            $actions = [
                ['label' => '💧 سيولتي', 'url' => 'mobile-siyolaty.php'],
                ['label' => '🛡️ غرفة الحوكمة', 'url' => 'mobile-governance-center.php'],
            ];
            $followUps = ['ما توقع السيولة إلى الغد؟', 'من أكبر عميل وأصغر عميل؟', 'ما تسليم بضائع وإذونات اليوم؟'];
        }

        // Blend Markov Next-Question Prediction + Habit Chip from Deep Behavioral Memory
        $markovPromptMap = [
            'liquidity' => 'كم السيولة المتاحة الآن؟',
            'liquidity_tomorrow' => 'ما توقع السيولة إلى الغد؟',
            'sales_today' => 'ما هي مبيعات اليوم مقارنة بالأمس؟',
            'sales_yesterday' => 'كم كانت مبيعات الأمس؟',
            'purchases' => 'ما هي مشتريات اليوم؟',
            'deliveries' => 'ما تسليم بضائع وإذونات اليوم؟',
            'inventory' => 'ما موقف المخزن والنواقص اليوم؟',
            'customers' => 'من أكبر عميل وأصغر عميل؟',
            'suppliers' => 'ما موقف الموردين؟',
            'cheques' => 'ما الشيكات المستحقة وتحويلات بنكك؟',
            'expenses_profit' => 'كم المصروفات وصافي الربح؟',
            'guardian' => 'هل المنشأة آمنة وما تنبيهات الحارس؟',
        ];
        if (!empty($behavior['markov_next'][$topic]['topic'])) {
            $mNextTopic = (string)$behavior['markov_next'][$topic]['topic'];
            if (isset($markovPromptMap[$mNextTopic])) {
                $mPrompt = $markovPromptMap[$mNextTopic];
                $followUps = array_values(array_filter($followUps, function ($x) use ($mPrompt) { return $x !== $mPrompt; }));
                array_unshift($followUps, '🧠 سؤالك التالي المعتاد: ' . $mPrompt);
            }
        }
        if (!empty($behavior['personalized_suggestions'][0]) && $topic !== 'behavior_report') {
            $habitTip = preg_replace('/^[^:]+:\s*/u', '', (string)$behavior['personalized_suggestions'][0]);
            if ($habitTip && !in_array($habitTip, $followUps, true) && count($followUps) < 4) {
                $followUps[] = $habitTip;
            }
        }

        return [
            'display_reply' => $display,
            'spoken_reply' => $spoken,
            'executive_insight' => $insight,
            'kpis' => $kpis,
            'actions' => $actions,
            'follow_ups' => array_slice($followUps, 0, 4),
            'action_cmd' => null,
            'resolved_entity' => $resolvedEntity,
            'engine' => 'sovereign_deterministic_cfo'
        ];
    }

    /**
     * Adaptive Frontier Model Selector:
     * Escalates strategic, philosophical, predictive, comparative & unmet-demand questions to `gemini-4-carbon` (deepest frontier reasoning),
     * while routing rapid executive live dialogue to `gemini-4-neon` (frontier IQ + fast completion), cascading to `gemini-helium` & `gemini-3.5-flash-lite`.
     */
    function vcfoSelectFrontierChain(array $intent, string $userMsg): array {
        $topic = (string)($intent['topic'] ?? 'overview');
        $norm = vcfoNormalizeArabic($userMsg);
        $deepTopics = ['liquidity_tomorrow', 'expenses_profit', 'guardian', 'overview', 'unmet_demand'];
        $deepPhrases = preg_match('/(لماذا|ليه|كيف نطور|كيف نرفع|كيف نحسن|نصيحتك|استراتيج|فلسف|مقارن|قارن|توقع|تحليل عميق|ما رايك|رأيك|خطه|توصي|مستقبل)/u', $norm);
        $isDeep = in_array($topic, $deepTopics, true) || (bool)$deepPhrases;

        $models = function_exists('getGeminiFrontierModels')
            ? getGeminiFrontierModels($isDeep)
            : ($isDeep
                ? ['gemini-4-carbon', 'gemini-4-neon', 'gemini-helium', 'gemini-3.5-flash-lite']
                : ['gemini-4-neon', 'gemini-4-carbon', 'gemini-helium', 'gemini-3.5-flash-lite']);

        return [
            'is_deep' => $isDeep,
            'models' => $models
        ];
    }

    /**
     * PILLAR 7 — Frontier Gemini 4 Carbon / Neon / Helium Grounded Philosophical CFO (Interactions API v1 — Zero Hallucination).
     */
    function vcfoEnhanceWithGemini(?PDO $pdo, int $tenantId, string $userMsg, array $intent, array $facts, array $baseReply, array $history, array $behavior): array {
        if (!function_exists('getGeminiApiKey') || !function_exists('isValidGeminiApiKeyFormat')) {
            return $baseReply;
        }
        $apiKey = '';
        if ($pdo && function_exists('resolveTenantGeminiKeyAndQuota')) {
            $res = resolveTenantGeminiKeyAndQuota($pdo, $tenantId, '');
            if (!empty($res['allowed']) && !empty($res['key'])) {
                $apiKey = (string)$res['key'];
            }
        } else {
            $apiKey = getGeminiApiKey('');
        }
        if (!isValidGeminiApiKeyFormat($apiKey)) {
            return $baseReply;
        }

        $histSlice = [];
        foreach (array_slice($history, -8) as $h) {
            if (!empty($h['text'])) {
                $histSlice[] = (($h['role'] ?? '') === 'user' ? 'المدير: ' : 'البروفيسور: ') . mb_substr((string)$h['text'], 0, 240, 'UTF-8');
            }
        }
        $groundJson = json_encode([
            'topic' => $intent['topic'] ?? 'overview',
            'used_coreference' => !empty($intent['used_coreference']),
            'unmet_demand' => $intent['unmet_demand'] ?? null,
            'verified_erp_facts' => $facts,
            'user_behavior_profile' => [
                'focus_style' => $behavior['focus_style'] ?? '',
                'daily_top' => $behavior['daily_top'][0]['label'] ?? '',
                'weekly_top' => $behavior['weekly_top'][0]['label'] ?? '',
                'annual_top' => $behavior['annual_top'][0]['label'] ?? '',
                'top_watched_entities' => array_slice($behavior['top_watched_entities'] ?? [], 0, 3),
                'markov_predicted_next' => $behavior['markov_next'][$intent['topic'] ?? ''] ?? null
            ]
        ], JSON_UNESCAPED_UNICODE);

        $dualCur = null;
        if (!function_exists('mgGetTenantDualCurrency') && file_exists(__DIR__ . '/sovereign_dual_currency_api.php')) {
            @require_once __DIR__ . '/sovereign_dual_currency_api.php';
        }
        if (function_exists('mgGetTenantDualCurrency')) {
            $dualCur = mgGetTenantDualCurrency($pdo, $tenantId);
        }
        $priCurName = (string)($dualCur['primary']['name_ar'] ?? 'جنيه سوداني');
        $priCurCode = (string)($dualCur['primary']['code'] ?? 'SDG');
        $secCurName = (string)($dualCur['secondary']['name_ar'] ?? 'دولار أمريكي');
        $secCurCode = (string)($dualCur['secondary']['code'] ?? 'USD');

        $sysInstruction = "أنت «البروفيسور الصوتي التنفيذي 365°» — مدير مالي ومفكر استراتيجي ومستشار حوكمة عبقري تجلس مع صاحب المنشأة وتتحاور معه كإنسان حقيقي فائق الذكاء، فصيح، دافئ، وحاسم.\n"
            . "دستور الحقيقة المطلقة (ممنوع كسره إطلاقاً):\n"
            . "1. صفر هلوسة: ممنوع اختراع أو تعديل أي رقم غير موجود حرفياً داخل verified_erp_facts المرفقة.\n"
            . "2. عبقرية فلسفية واستراتيجية: لا تكتفِ بسرد الرقم كآلة حاسبة؛ اربط المؤشرات ببعضها، اكشف المعنى الاقتصادي الخفي وراء الرقم، وتوقّع الخطر أو الفرصة القادمة.\n"
            . "3. إذا كان topic = unmet_demand، قدّم رؤية استراتيجية عبقرية حول الطلب وأكد للمدير أن المقترح رُفع تلقائياً لتطوير البرنامج.\n"
            . "4. اجعل spoken_reply طبيعياً جداً للنطق البشري الاستوديوهي (2 إلى 4 جمل سلسة بلا نجوم أو رموز أو اختصارات إنجليزية، واستخدم عملة المنشأة المعتمدة: الأساسية '{$priCurName}' [{$priCurCode}] والموازية '{$secCurName}' [{$secCurCode}]).\n"
            . "5. اقترح في follow_ups 3 أسئلة ذكية عميقة تنسجم مع سياق الحوار وبصمة سلوك المدير.";

        $userInputText = (count($histSlice) ? ("سجل الحوار الأخير:\n" . implode("\n", $histSlice) . "\n\n") : '')
            . "البيانات الحقيقية الموثقة من قاعدة البيانات:\n{$groundJson}\n\n"
            . "سؤال المدير الآن: {$userMsg}";

        $jsonSchema = [
            'type' => 'object',
            'properties' => [
                'spoken_reply' => ['type' => 'string', 'description' => 'Natural broadcast-clear spoken Arabic reply (2-4 sentences, no markdown symbols)'],
                'display_reply' => ['type' => 'string', 'description' => 'Rich structured Arabic dialogue reply grounded strictly on verified_erp_facts'],
                'executive_insight' => ['type' => 'string', 'description' => 'Sharp proactive philosophical/strategic CFO insight in one crisp line'],
                'follow_ups' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => '3 smart next questions tailored to context & user behavior']
            ],
            'required' => ['spoken_reply', 'display_reply', 'executive_insight', 'follow_ups'],
            'additionalProperties' => false
        ];

        $chain = vcfoSelectFrontierChain($intent, $userMsg);
        $isDeep = !empty($chain['is_deep']);
        $models = $chain['models'];
        $verifySsl = !(in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && PHP_OS_FAMILY === 'Windows');

        foreach ($models as $mName) {
            $thinkLvl = 'high';
            if ($mName === 'gemini-4-neon') $thinkLvl = $isDeep ? 'xhigh' : 'high';
            elseif ($mName === 'gemini-4-carbon') $thinkLvl = 'high';
            elseif ($mName === 'gemini-helium') $thinkLvl = $isDeep ? 'high' : 'medium';
            elseif ($mName === 'gemini-3.5-flash-lite') $thinkLvl = 'medium';

            $payload = [
                'model' => $mName,
                'system_instruction' => $sysInstruction,
                'input' => $userInputText,
                'response_format' => [
                    'type' => 'text',
                    'mime_type' => 'application/json',
                    'schema' => $jsonSchema
                ],
                'generation_config' => [
                    'thinking_level' => $thinkLvl
                ],
                'store' => false
            ];

            $ch = curl_init('https://generativelanguage.googleapis.com/v1/interactions');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'x-goog-api-key: ' . $apiKey,
                    'Api-Revision: 2026-05-20'
                ],
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
                CURLOPT_SSL_VERIFYPEER => $verifySsl,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => (($mName === 'gemini-4-carbon' || $thinkLvl === 'xhigh') ? 22 : 13)
            ]);
            $resp = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($resp !== false && $code >= 200 && $code < 300) {
                $j = json_decode($resp, true);
                $txt = '';
                if (is_array($j) && !empty($j['steps']) && is_array($j['steps'])) {
                    foreach ($j['steps'] as $step) {
                        if (($step['type'] ?? '') !== 'model_output' || empty($step['content'])) continue;
                        foreach ($step['content'] as $blk) {
                            if (($blk['type'] ?? '') === 'text' && isset($blk['text'])) {
                                $txt .= (string)$blk['text'];
                            }
                        }
                    }
                }
            } else {
                $txt = '';
            }
            if ($txt === '' && $mName === end($models)) {
                // Guaranteed Standard Public API Fallback (gemini-2.5-flash) so standard API keys NEVER silently fail!
                $chStd = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . rawurlencode($apiKey));
                curl_setopt_array($chStd, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_SSL_VERIFYPEER => $verifySsl,
                    CURLOPT_CONNECTTIMEOUT => 4,
                    CURLOPT_TIMEOUT => 14,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                    CURLOPT_POSTFIELDS => json_encode([
                        'systemInstruction' => ['parts' => [['text' => $sysInstruction]]],
                        'contents' => [['parts' => [['text' => $userInputText]]]],
                        'generationConfig' => [
                            'temperature' => 0.2,
                            'responseMimeType' => 'application/json',
                            'responseSchema' => $jsonSchema
                        ]
                    ], JSON_UNESCAPED_UNICODE)
                ]);
                $stdResp = curl_exec($chStd);
                $stdCode = (int)curl_getinfo($chStd, CURLINFO_HTTP_CODE);
                curl_close($chStd);
                if ($stdResp !== false && $stdCode >= 200 && $stdCode < 300) {
                    $sj = json_decode($stdResp, true);
                    $txt = trim((string)($sj['candidates'][0]['content']['parts'][0]['text'] ?? ''));
                    if ($txt !== '') $mName = 'gemini-2.5-flash';
                }
            }
            if ($txt !== '') {
                if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $txt, $mm)) $txt = trim($mm[1]);
                $parsed = json_decode(trim($txt), true);
                if (is_array($parsed) && !empty($parsed['display_reply']) && !empty($parsed['spoken_reply'])) {
                    $baseReply['display_reply'] = (string)$parsed['display_reply'];
                    $baseReply['spoken_reply'] = (string)$parsed['spoken_reply'];
                    if (!empty($parsed['executive_insight'])) $baseReply['executive_insight'] = (string)$parsed['executive_insight'];
                    if (!empty($parsed['follow_ups']) && is_array($parsed['follow_ups'])) {
                        $cleanFu = array_values(array_filter(array_map('strval', $parsed['follow_ups'])));
                        if (count($cleanFu) >= 2) $baseReply['follow_ups'] = array_slice($cleanFu, 0, 4);
                    }
                    $engineSlug = str_replace(['-', '.'], '_', $mName);
                    $baseReply['engine'] = $engineSlug . '_365';
                    $baseReply['frontier_model'] = $mName;
                    break;
                }
            }
        }
        return $baseReply;
    }

    /**
     * Ensure Behavioral Memory, Product Unmet-Demand Radar & Voice Audit tables exist (idempotent).
     */
    function vcfoEnsureTables(PDO $pdo): void {
        static $done = false;
        if ($done) return;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS voice_cfo_behavior_memory (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT NOT NULL,
                user_id INT NOT NULL DEFAULT 0,
                role_tier VARCHAR(32) NOT NULL DEFAULT 'executive',
                topic VARCHAR(48) NOT NULL,
                prev_topic VARCHAR(48) NOT NULL DEFAULT '',
                sub_intent VARCHAR(48) NOT NULL DEFAULT '',
                entity_name VARCHAR(160) NOT NULL DEFAULT '',
                hour_of_day TINYINT NOT NULL DEFAULT 0,
                day_of_week TINYINT NOT NULL DEFAULT 0,
                month_of_year TINYINT NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_vcfo_bh_tu (tenant_id, user_id, created_at),
                INDEX idx_vcfo_bh_topic (tenant_id, topic)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            // Safe forward-compatible migration for existing table without prev_topic
            try {
                $colCheck = $pdo->query("SHOW COLUMNS FROM voice_cfo_behavior_memory LIKE 'prev_topic'");
                if ($colCheck && !$colCheck->fetch()) {
                    $pdo->exec("ALTER TABLE voice_cfo_behavior_memory ADD COLUMN prev_topic VARCHAR(48) NOT NULL DEFAULT '' AFTER topic");
                }
            } catch (Throwable $e) {}

            $pdo->exec("CREATE TABLE IF NOT EXISTS voice_cfo_unmet_demands (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT NOT NULL,
                user_id INT NOT NULL DEFAULT 0,
                actor_name VARCHAR(120) NOT NULL DEFAULT '',
                demand_key VARCHAR(64) NOT NULL,
                category VARCHAR(64) NOT NULL DEFAULT 'custom_feature_wish',
                demand_summary VARCHAR(220) NOT NULL,
                sample_question VARCHAR(255) NOT NULL DEFAULT '',
                frequency_count INT NOT NULL DEFAULT 1,
                priority_score INT NOT NULL DEFAULT 50,
                developer_notified TINYINT(1) NOT NULL DEFAULT 1,
                status VARCHAR(32) NOT NULL DEFAULT 'new',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_vcfo_demand (tenant_id, demand_key),
                INDEX idx_vcfo_dem_prio (tenant_id, priority_score, updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $pdo->exec("CREATE TABLE IF NOT EXISTS voice_cfo_audit_log (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT NOT NULL,
                user_id INT NOT NULL DEFAULT 0,
                actor_name VARCHAR(120) NOT NULL DEFAULT '',
                role_tier VARCHAR(32) NOT NULL DEFAULT 'executive',
                topic VARCHAR(48) NOT NULL DEFAULT '',
                allowed TINYINT(1) NOT NULL DEFAULT 1,
                engine_used VARCHAR(48) NOT NULL DEFAULT '',
                question_excerpt VARCHAR(255) NOT NULL DEFAULT '',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_vcfo_aud_t (tenant_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $done = true;
        } catch (Throwable $e) {}
    }

    /**
     * Persist an Unmet Demand & Automatically Escalate a Product-Improvement Notice to Management / Developers.
     */
    function vcfoRecordUnmetDemandAndNotify(PDO $pdo, int $tid, int $uid, string $actorName, array $unmet): array {
        $dKey = (string)($unmet['demand_key'] ?? ('custom_' . substr(md5((string)($unmet['demand_summary'] ?? '')), 0, 10)));
        $cat = (string)($unmet['category'] ?? 'custom_feature_wish');
        $summary = mb_substr((string)($unmet['demand_summary'] ?? 'طلب تطوير جديد'), 0, 210, 'UTF-8');
        $sample = mb_substr((string)($unmet['raw_question'] ?? $summary), 0, 250, 'UTF-8');
        $freq = 1;
        try {
            $stEx = $pdo->prepare("SELECT id, frequency_count FROM voice_cfo_unmet_demands WHERE tenant_id = ? AND demand_key = ? LIMIT 1");
            $stEx->execute([$tid, $dKey]);
            if ($row = $stEx->fetch(PDO::FETCH_ASSOC)) {
                $freq = (int)$row['frequency_count'] + 1;
                $prio = min(100, 50 + ($freq * 12));
                $pdo->prepare("UPDATE voice_cfo_unmet_demands SET frequency_count = ?, priority_score = ?, sample_question = ?, developer_notified = 1 WHERE id = ? AND tenant_id = ?")
                    ->execute([$freq, $prio, $sample, (int)$row['id'], $tid]);
            } else {
                $pdo->prepare("INSERT INTO voice_cfo_unmet_demands (tenant_id, user_id, actor_name, demand_key, category, demand_summary, sample_question, frequency_count, priority_score, developer_notified) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 62, 1)")
                    ->execute([$tid, $uid, $actorName, $dKey, $cat, $summary, $sample]);
            }

            // Escalate to Governance Alert Queue so Management & System Developers receive an actionable upgrade notice!
            $noticeMsg = "💡 مقترح تطوير برنامج من سلوك المستخدم ({$actorName}): طلب «{$summary}» وهو غير متوفر حالياً (تكرر {$freq} مرة) — يُوصى بتطوير البرنامج لتلبية هذا الاحتياج.";
            try {
                $pdo->prepare("INSERT INTO magaies_guardian_alert_queue (tenant_id, event_code, tier, title, body, status) VALUES (?, 'product_unmet_demand_feedback', 'YELLOW', ?, ?, 'pending')")
                    ->execute([$tid, '🚀 مقترح تطوير للبرنامج من أسئلة المستخدم', $noticeMsg]);
            } catch (Throwable $e) {}
        } catch (Throwable $e) {}

        return ['recorded' => true, 'demand_key' => $dKey, 'frequency_count' => $freq, 'summary' => $summary];
    }

    /**
     * PILLAR 1 — Live 14-Tool Grounded ERP Collector (Strictly `tenant_id` isolated!).
     */
    function vcfoCollectGroundedFacts(PDO $pdo, int $tid, array $intent): array {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $topic = (string)($intent['topic'] ?? 'overview');
        $facts = ['as_of' => date('Y-m-d H:i')];

        // Helper: extract numeric total from JSON invoice/voucher row
        $extractTotal = function (array $d): float {
            return (float)($d['totalSdg'] ?? $d['grandTotal'] ?? $d['netTotal'] ?? $d['total'] ?? $d['amount_sdg'] ?? $d['amount'] ?? 0);
        };
        $extractDate = function (array $d, string $fallbackCreated): string {
            $raw = (string)($d['date'] ?? $d['invoiceDate'] ?? $d['createdAt'] ?? $fallbackCreated);
            return substr($raw, 0, 10);
        };

        // ── Tool 1: Live Liquid Cash (safes + cash/bank accounts fallback) ──
        $liq = 0.0;
        try {
            $st = $pdo->prepare("SELECT data FROM safes WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 100");
            $st->execute([$tid]);
            while ($raw = $st->fetchColumn()) {
                $d = json_decode((string)$raw, true) ?: [];
                $liq += (float)($d['balance'] ?? $d['currentBalance'] ?? 0);
            }
        } catch (Throwable $e) {}
        if ($liq == 0.0) {
            try {
                $st = $pdo->prepare("SELECT data, current_balance FROM accounts WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 300");
                $st->execute([$tid]);
                while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)($r['data'] ?? ''), true) ?: [];
                    $nm = vcfoNormalizeArabic((string)($d['name'] ?? '') . ' ' . (string)($d['type'] ?? '') . ' ' . (string)($d['category'] ?? ''));
                    if (preg_match('/(صندوق|خزينه|بنك|كاش|نقد|مصرف|بنكك|فوري|cash|bank|treasury)/u', $nm)) {
                        $b = isset($r['current_balance']) && is_numeric($r['current_balance'])
                            ? (float)$r['current_balance']
                            : (float)($d['balance'] ?? $d['currentBalance'] ?? 0);
                        $liq += $b;
                    }
                }
            } catch (Throwable $e) {}
        }
        $facts['liquid_cash'] = round($liq, 2);

        // ── Tool 2 & 3: Sales (Today, Yesterday, 7d, 30d + per-customer tally) ──
        $salesToday = 0.0; $salesTodayCnt = 0; $salesTodayCash = 0.0; $salesTodayCredit = 0.0;
        $salesYest = 0.0; $salesYestCnt = 0; $sales7d = 0.0; $sales30d = 0.0;
        $custSales30d = []; $custInvCnt30d = []; $custLastDate = [];
        $loadSalesTable = function (string $tbl) use ($pdo, $tid, $today, $yesterday, $extractTotal, $extractDate, &$salesToday, &$salesTodayCnt, &$salesTodayCash, &$salesTodayCredit, &$salesYest, &$salesYestCnt, &$sales7d, &$sales30d, &$custSales30d, &$custInvCnt30d, &$custLastDate): int {
            $seen = 0;
            try {
                $st = $pdo->prepare("SELECT data, created_at FROM {$tbl} WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND created_at >= DATE_SUB(NOW(), INTERVAL 35 DAY) ORDER BY id DESC LIMIT 2500");
                $st->execute([$tid]);
                $cut7 = date('Y-m-d', strtotime('-6 days'));
                $cut30 = date('Y-m-d', strtotime('-30 days'));
                while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)($r['data'] ?? ''), true);
                    if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                    $seen++;
                    $tot = $extractTotal($d);
                    $dt = $extractDate($d, (string)($r['created_at'] ?? ''));
                    if ($dt === $today) {
                        $salesToday += $tot;
                        $salesTodayCnt++;
                        $pm = vcfoNormalizeArabic((string)($d['paymentMethod'] ?? $d['paymentType'] ?? $d['status'] ?? ''));
                        $paid = (float)($d['paidAmount'] ?? $d['paid'] ?? (preg_match('/(اجل|credit|unpaid|ذمه)/u', $pm) ? 0 : $tot));
                        $salesTodayCash += min($tot, max(0.0, $paid));
                        $salesTodayCredit += max(0.0, $tot - max(0.0, $paid));
                    } elseif ($dt === $yesterday) {
                        $salesYest += $tot;
                        $salesYestCnt++;
                    }
                    if ($dt >= $cut7) $sales7d += $tot;
                    if ($dt >= $cut30) {
                        $sales30d += $tot;
                        $cName = vcfoNormalizeArabic((string)($d['customerName'] ?? $d['customer'] ?? $d['partyName'] ?? ''));
                        if ($cName !== '') {
                            $custSales30d[$cName] = ($custSales30d[$cName] ?? 0.0) + $tot;
                            $custInvCnt30d[$cName] = ($custInvCnt30d[$cName] ?? 0) + 1;
                            if (!isset($custLastDate[$cName]) || $dt > $custLastDate[$cName]) $custLastDate[$cName] = $dt;
                        }
                    }
                }
            } catch (Throwable $e) {}
            return $seen;
        };
        if ($loadSalesTable('sales_invoices') === 0) {
            $loadSalesTable('sales');
        }
        $facts['sales_today'] = round($salesToday, 2);
        $facts['sales_today_cnt'] = $salesTodayCnt;
        $facts['sales_today_cash'] = round($salesTodayCash, 2);
        $facts['sales_today_credit'] = round($salesTodayCredit, 2);
        $facts['sales_yesterday'] = round($salesYest, 2);
        $facts['sales_yesterday_cnt'] = $salesYestCnt;
        $facts['sales_7d'] = round($sales7d, 2);
        $facts['sales_30d'] = round($sales30d, 2);

        // ── Tool 4: Purchases (Today, Yesterday, 30d + per-supplier tally) ──
        $purToday = 0.0; $purTodayCnt = 0; $purYest = 0.0; $pur30d = 0.0;
        $supPur30d = []; $supInvCnt30d = []; $supLastDate = [];
        $loadPurTable = function (string $tbl) use ($pdo, $tid, $today, $yesterday, $extractTotal, $extractDate, &$purToday, &$purTodayCnt, &$purYest, &$pur30d, &$supPur30d, &$supInvCnt30d, &$supLastDate): int {
            $seen = 0;
            try {
                $st = $pdo->prepare("SELECT data, created_at FROM {$tbl} WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND created_at >= DATE_SUB(NOW(), INTERVAL 35 DAY) ORDER BY id DESC LIMIT 2000");
                $st->execute([$tid]);
                $cut30 = date('Y-m-d', strtotime('-30 days'));
                while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode((string)($r['data'] ?? ''), true);
                    if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                    $seen++;
                    $tot = $extractTotal($d);
                    $dt = $extractDate($d, (string)($r['created_at'] ?? ''));
                    if ($dt === $today) { $purToday += $tot; $purTodayCnt++; }
                    elseif ($dt === $yesterday) { $purYest += $tot; }
                    if ($dt >= $cut30) {
                        $pur30d += $tot;
                        $sName = vcfoNormalizeArabic((string)($d['supplierName'] ?? $d['supplier'] ?? $d['partyName'] ?? ''));
                        if ($sName !== '') {
                            $supPur30d[$sName] = ($supPur30d[$sName] ?? 0.0) + $tot;
                            $supInvCnt30d[$sName] = ($supInvCnt30d[$sName] ?? 0) + 1;
                            if (!isset($supLastDate[$sName]) || $dt > $supLastDate[$sName]) $supLastDate[$sName] = $dt;
                        }
                    }
                }
            } catch (Throwable $e) {}
            return $seen;
        };
        if ($loadPurTable('purchase_invoices') === 0) {
            $loadPurTable('purchases');
        }
        $facts['purchases_today'] = round($purToday, 2);
        $facts['purchases_today_cnt'] = $purTodayCnt;
        $facts['purchases_yesterday'] = round($purYest, 2);
        $facts['purchases_30d'] = round($pur30d, 2);

        // ── Tool 5: Vouchers & Expenses (Today, 30d, Avg Daily Inflow/Outflow) ──
        $recToday = 0.0; $payToday = 0.0; $expToday = 0.0; $expMonth = 0.0;
        $in30 = 0.0; $out30 = 0.0;
        try {
            $st = $pdo->prepare("SELECT data, created_at FROM vouchers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND created_at >= DATE_SUB(NOW(), INTERVAL 35 DAY) LIMIT 2000");
            $st->execute([$tid]);
            $monthPrefix = date('Y-m');
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode((string)($r['data'] ?? ''), true) ?: [];
                $amt = (float)($d['amount_sdg'] ?? $d['amount'] ?? $d['total'] ?? 0);
                $dt = $extractDate($d, (string)($r['created_at'] ?? ''));
                $tp = strtolower((string)($d['type'] ?? $d['voucherType'] ?? ''));
                $isRec = (strpos($tp, 'receipt') !== false || strpos($tp, 'قبض') !== false || strpos($tp, 'in') !== false);
                $isPay = (strpos($tp, 'payment') !== false || strpos($tp, 'صرف') !== false || strpos($tp, 'expense') !== false || strpos($tp, 'مصروف') !== false);
                if ($isRec) {
                    $in30 += $amt;
                    if ($dt === $today) $recToday += $amt;
                } elseif ($isPay) {
                    $out30 += $amt;
                    if ($dt === $today) { $payToday += $amt; $expToday += $amt; }
                    if (strpos($dt, $monthPrefix) === 0) $expMonth += $amt;
                }
            }
        } catch (Throwable $e) {}
        try {
            $st = $pdo->prepare("SELECT entry_date, amount_sdg FROM masroofy_entries WHERE tenant_id = ? AND entry_kind = 'expense' AND DATE_FORMAT(entry_date,'%Y-%m') = ? LIMIT 500");
            $st->execute([$tid, date('Y-m')]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $a = (float)($r['amount_sdg'] ?? 0);
                $expMonth += $a;
                $out30 += $a;
                if ((string)($r['entry_date'] ?? '') === $today) { $expToday += $a; $payToday += $a; }
            }
        } catch (Throwable $e) {}
        $facts['receipts_today'] = round($recToday + $salesTodayCash, 2);
        $facts['payments_today'] = round($payToday, 2);
        $facts['expenses_today'] = round($expToday, 2);
        $facts['expenses_month'] = round($expMonth, 2);
        $facts['avg_daily_inflow'] = round(($in30 + ($sales30d * 0.5)) / 30.0, 2);
        $facts['avg_daily_outflow'] = round($out30 / 30.0, 2);

        // ── Tool 6: Goods Deliveries & Warehouse Vouchers / Permissions Today ──
        $delOutCnt = 0; $delOutQty = 0.0; $delInCnt = 0; $delInQty = 0.0; $trCnt = 0; $delRecent = [];
        try {
            $st = $pdo->prepare("SELECT mv_type, qty_base, notes, ref_no, item_id, COALESCE(mv_date, DATE(created_at)) AS d FROM stock_movements WHERE tenant_id = ? AND COALESCE(mv_date, DATE(created_at)) = ? ORDER BY id DESC LIMIT 300");
            $st->execute([$tid, $today]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $mt = strtolower((string)($r['mv_type'] ?? ''));
                $q = abs((float)($r['qty_base'] ?? 0));
                $lbl = trim((string)($r['notes'] ?? $r['ref_no'] ?? ('صنف #' . ($r['item_id'] ?? ''))));
                if (preg_match('/(transfer|تحويل)/u', $mt)) {
                    $trCnt++;
                    $delRecent[] = ['type_ar' => 'تحويل مخزني', 'label' => $lbl, 'qty' => $q];
                } elseif (preg_match('/(sale|deliver|dispatch|out|issue|صرف|تسليم)/u', $mt) || (float)($r['qty_base'] ?? 0) < 0) {
                    $delOutCnt++; $delOutQty += $q;
                    $delRecent[] = ['type_ar' => 'إذن تسليم/صرف', 'label' => $lbl, 'qty' => $q];
                } else {
                    $delInCnt++; $delInQty += $q;
                    $delRecent[] = ['type_ar' => 'إذن استلام', 'label' => $lbl, 'qty' => $q];
                }
            }
        } catch (Throwable $e) {}
        try {
            $st = $pdo->prepare("SELECT move_type, qty, item_name, notes FROM makhzani_movements WHERE tenant_id = ? AND DATE(created_at) = ? ORDER BY id DESC LIMIT 200");
            $st->execute([$tid, $today]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $mt = strtolower((string)($r['move_type'] ?? ''));
                $q = abs((float)($r['qty'] ?? 0));
                $lbl = trim((string)($r['item_name'] ?? $r['notes'] ?? 'حركة مخزني'));
                if (strpos($mt, 'transfer') !== false) {
                    $trCnt++;
                    $delRecent[] = ['type_ar' => 'تحويل مخزني', 'label' => $lbl, 'qty' => $q];
                } elseif (strpos($mt, 'in') !== false || strpos($mt, 'receive') !== false) {
                    $delInCnt++; $delInQty += $q;
                    $delRecent[] = ['type_ar' => 'إذن استلام', 'label' => $lbl, 'qty' => $q];
                } else {
                    $delOutCnt++; $delOutQty += $q;
                    $delRecent[] = ['type_ar' => 'إذن تسليم', 'label' => $lbl, 'qty' => $q];
                }
            }
        } catch (Throwable $e) {}
        $facts['deliveries_out_cnt'] = $delOutCnt;
        $facts['deliveries_out_qty'] = round($delOutQty, 2);
        $facts['deliveries_in_cnt'] = $delInCnt;
        $facts['deliveries_in_qty'] = round($delInQty, 2);
        $facts['transfers_today_cnt'] = $trCnt;
        $facts['deliveries_recent'] = array_slice($delRecent, 0, 6);

        // ── Tool 7: PDC Cheques (Tomorrow, 7d, Bounced + Per-Party Map) & Takeed Bank Transfers ──
        $pdcInTom = 0.0; $pdcOutTom = 0.0; $pdcIn7Cnt = 0; $pdcIn7Amt = 0.0; $pdcOut7Cnt = 0; $pdcOut7Amt = 0.0; $pdcBounced = 0;
        $partyPdc = [];
        try {
            $st = $pdo->prepare("SELECT direction, amount_sdg, party_name, status, due_date, DATEDIFF(due_date, CURDATE()) AS d FROM pdc_cheques WHERE tenant_id = ? AND status IN ('pending','in_safe','under_collection','bounced','returned') LIMIT 400");
            $st->execute([$tid]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $stVal = strtolower((string)($r['status'] ?? ''));
                $dir = strtolower((string)($r['direction'] ?? ''));
                $amt = (float)($r['amount_sdg'] ?? 0);
                $diff = (int)($r['d'] ?? 999);
                $pNorm = vcfoNormalizeArabic((string)($r['party_name'] ?? ''));
                if ($pNorm !== '') {
                    if (!isset($partyPdc[$pNorm])) $partyPdc[$pNorm] = ['cnt' => 0, 'amt' => 0.0];
                    $partyPdc[$pNorm]['cnt']++;
                    $partyPdc[$pNorm]['amt'] += $amt;
                }
                if ($stVal === 'bounced' || $stVal === 'returned') { $pdcBounced++; continue; }
                $isOut = (strpos($dir, 'out') !== false || strpos($dir, 'pay') !== false || strpos($dir, 'صادر') !== false);
                if ($diff === 1 || (string)($r['due_date'] ?? '') === $tomorrow) {
                    if ($isOut) $pdcOutTom += $amt; else $pdcInTom += $amt;
                }
                if ($diff >= 0 && $diff <= 7) {
                    if ($isOut) { $pdcOut7Cnt++; $pdcOut7Amt += $amt; }
                    else { $pdcIn7Cnt++; $pdcIn7Amt += $amt; }
                }
            }
        } catch (Throwable $e) {}
        $facts['pdc_in_tomorrow'] = round($pdcInTom, 2);
        $facts['pdc_out_tomorrow'] = round($pdcOutTom, 2);
        $facts['pdc_in_7d_cnt'] = $pdcIn7Cnt;
        $facts['pdc_in_7d_amt'] = round($pdcIn7Amt, 2);
        $facts['pdc_out_7d_cnt'] = $pdcOut7Cnt;
        $facts['pdc_out_7d_amt'] = round($pdcOut7Amt, 2);
        $facts['pdc_bounced_cnt'] = $pdcBounced;

        $tkCnt = 0; $tkAmt = 0.0;
        try {
            $st = $pdo->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(amount),0) AS s FROM inbound_bank_receipts WHERE tenant_id = ? AND status = 'pending'");
            $st->execute([(string)$tid]);
            if ($r = $st->fetch(PDO::FETCH_ASSOC)) { $tkCnt = (int)$r['c']; $tkAmt = (float)$r['s']; }
        } catch (Throwable $e) {}
        if ($tkCnt === 0) {
            try {
                $st = $pdo->prepare("SELECT COUNT(*) FROM takeed_receipt_meta WHERE tenant_id = ? AND status IN ('pending','flagged')");
                $st->execute([$tid]);
                $tkCnt = (int)$st->fetchColumn();
            } catch (Throwable $e) {}
        }
        $facts['takeed_pending_cnt'] = $tkCnt;
        $facts['takeed_pending_amt'] = round($tkAmt, 2);

        // ── Tool 8 & 9: Customers 360° (Largest, Smallest, Debtors + Fuzzy Entity Search) ──
        $cCnt = 0; $recTot = 0.0; $allCusts = [];
        $entityQueryNorm = vcfoNormalizeArabic((string)($intent['entity_query'] ?? ''));
        $entityMatches = [];
        try {
            $st = $pdo->prepare("SELECT id, data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1500");
            $st->execute([$tid]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode((string)($r['data'] ?? ''), true);
                if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                $cCnt++;
                $name = trim((string)($d['name'] ?? 'عميل'));
                $bal = (float)($d['currentBalance'] ?? $d['balance'] ?? $d['openingBalance'] ?? 0);
                $phone = (string)($d['phone'] ?? $d['mobile'] ?? $d['whatsapp'] ?? '');
                if ($bal > 0) $recTot += $bal;
                $nNorm = vcfoNormalizeArabic($name);
                $s30 = (float)($custSales30d[$nNorm] ?? 0.0);
                $metric = max($s30, abs($bal));
                $rowObj = [
                    'id' => $r['id'], 'type' => 'customer', 'name' => $name, 'phone' => $phone,
                    'balance' => round($bal, 2), 'activity_30d' => round($s30, 2),
                    'invoices_30d' => (int)($custInvCnt30d[$nNorm] ?? 0),
                    'last_date' => (string)($custLastDate[$nNorm] ?? ''),
                    'pdc_count' => (int)($partyPdc[$nNorm]['cnt'] ?? 0),
                    'pdc_amount' => round((float)($partyPdc[$nNorm]['amt'] ?? 0), 2),
                    'metric' => round($metric, 2)
                ];
                $allCusts[] = $rowObj;
                if ($topic === 'entity_lookup' && $entityQueryNorm !== '') {
                    $sc = vcfoScoreEntityMatch($entityQueryNorm, $name);
                    if ($sc >= 45) { $rowObj['_score'] = $sc; $entityMatches[] = $rowObj; }
                }
            }
        } catch (Throwable $e) {}
        $facts['customers_count'] = $cCnt;
        $facts['receivables_total'] = round($recTot, 2);
        if (!empty($allCusts)) {
            $byMetric = $allCusts;
            usort($byMetric, function ($a, $b) { return $b['metric'] <=> $a['metric']; });
            $facts['largest_customer'] = $byMetric[0];
            $positiveMetric = array_values(array_filter($byMetric, function ($x) { return $x['metric'] > 0; }));
            $facts['smallest_customer'] = !empty($positiveMetric) ? end($positiveMetric) : end($byMetric);
            $debtors = array_values(array_filter($allCusts, function ($x) { return $x['balance'] > 0; }));
            usort($debtors, function ($a, $b) { return $b['balance'] <=> $a['balance']; });
            $facts['top_debtors'] = array_slice($debtors, 0, 5);
        }

        // ── Tool 10: Suppliers 360° + Fuzzy Match ──
        $sCnt = 0; $payTot = 0.0; $allSups = [];
        try {
            $st = $pdo->prepare("SELECT id, data FROM suppliers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1000");
            $st->execute([$tid]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode((string)($r['data'] ?? ''), true);
                if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                $sCnt++;
                $name = trim((string)($d['name'] ?? 'مورد'));
                $bal = (float)($d['currentBalance'] ?? $d['balance'] ?? $d['openingBalance'] ?? 0);
                $phone = (string)($d['phone'] ?? $d['mobile'] ?? '');
                if ($bal > 0) $payTot += $bal;
                $nNorm = vcfoNormalizeArabic($name);
                $p30 = (float)($supPur30d[$nNorm] ?? 0.0);
                $rowObj = [
                    'id' => $r['id'], 'type' => 'supplier', 'name' => $name, 'phone' => $phone,
                    'balance' => round($bal, 2), 'activity_30d' => round($p30, 2),
                    'invoices_30d' => (int)($supInvCnt30d[$nNorm] ?? 0),
                    'last_date' => (string)($supLastDate[$nNorm] ?? ''),
                    'pdc_count' => (int)($partyPdc[$nNorm]['cnt'] ?? 0),
                    'pdc_amount' => round((float)($partyPdc[$nNorm]['amt'] ?? 0), 2),
                    'metric' => round(max($p30, abs($bal)), 2)
                ];
                $allSups[] = $rowObj;
                if ($topic === 'entity_lookup' && $entityQueryNorm !== '') {
                    $sc = vcfoScoreEntityMatch($entityQueryNorm, $name);
                    if ($sc >= 45) { $rowObj['_score'] = $sc; $entityMatches[] = $rowObj; }
                }
            }
        } catch (Throwable $e) {}
        $facts['suppliers_count'] = $sCnt;
        $facts['payables_total'] = round($payTot, 2);
        if (!empty($allSups)) {
            usort($allSups, function ($a, $b) { return $b['metric'] <=> $a['metric']; });
            $facts['largest_supplier'] = $allSups[0];
            $facts['smallest_supplier'] = end($allSups);
        }

        // ── Tool 11: Inventory & Warehouses + Fuzzy Item Match ──
        $iCnt = 0; $invVal = 0.0; $zeroCnt = 0; $lowCnt = 0; $lowNames = []; $topItems = [];
        try {
            $st = $pdo->prepare("SELECT id, data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1500");
            $st->execute([$tid]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode((string)($r['data'] ?? ''), true);
                if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                $iCnt++;
                $name = trim((string)($d['name'] ?? 'صنف'));
                $qty = 0.0;
                if (isset($d['stock']) && is_array($d['stock'])) {
                    foreach ($d['stock'] as $wk => $qv) {
                        if (strtoupper((string)$wk) !== 'PENDING_RECEIPT' && is_numeric($qv)) $qty += (float)$qv;
                        elseif (is_array($qv) && isset($qv['qty'])) $qty += (float)$qv['qty'];
                    }
                } else {
                    $qty = (float)($d['currentStock'] ?? $d['quantity'] ?? $d['qty'] ?? $d['stock'] ?? 0);
                }
                $cost = (float)($d['costPrice'] ?? $d['averageCost'] ?? $d['purchasePrice'] ?? $d['price'] ?? 0);
                $price = (float)($d['salePrice'] ?? $d['sellingPrice'] ?? $d['price'] ?? $cost);
                $min = (float)($d['minStock'] ?? $d['reorderLevel'] ?? 0);
                $val = max(0.0, $qty) * max(0.0, $cost);
                $invVal += $val;
                if ($qty <= 0) { $zeroCnt++; if (count($lowNames) < 6) $lowNames[] = $name . ' (نفد)'; }
                elseif ($min > 0 && $qty <= $min) { $lowCnt++; if (count($lowNames) < 6) $lowNames[] = $name . ' (' . vcfoFmt($qty) . ')'; }
                if ($val > 0) $topItems[] = ['name' => $name, 'val' => $val];
                if ($topic === 'entity_lookup' && $entityQueryNorm !== '') {
                    $sc = vcfoScoreEntityMatch($entityQueryNorm, $name);
                    if ($sc >= 50) {
                        $entityMatches[] = [
                            'id' => $r['id'], 'type' => 'item', 'name' => $name, 'qty' => round($qty, 2),
                            'cost' => round($cost, 2), 'price' => round($price, 2), 'min_stock' => $min, '_score' => $sc - 5
                        ];
                    }
                }
            }
        } catch (Throwable $e) {}
        usort($topItems, function ($a, $b) { return $b['val'] <=> $a['val']; });
        $facts['items_count'] = $iCnt;
        $facts['inventory_value'] = round($invVal, 2);
        $facts['zero_stock_count'] = $zeroCnt;
        $facts['low_stock_count'] = $lowCnt;
        $facts['low_stock_items'] = $lowNames;
        $facts['top_value_items'] = array_map(function ($x) { return $x['name']; }, array_slice($topItems, 0, 4));
        try {
            $st = $pdo->prepare("SELECT COUNT(*) FROM warehouses WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $st->execute([$tid]);
            $facts['warehouses_count'] = max(1, (int)$st->fetchColumn());
        } catch (Throwable $e) { $facts['warehouses_count'] = 1; }

        if (!empty($entityMatches)) {
            usort($entityMatches, function ($a, $b) { return ($b['_score'] ?? 0) <=> ($a['_score'] ?? 0); });
            $facts['entity_matches'] = array_slice($entityMatches, 0, 4);
        } else {
            $facts['entity_matches'] = [];
        }

        // ── Tool 12: Guardian Health & Maker-Checker ──
        $chainOk = true; $freezeActive = false; $mcPend = 0;
        try {
            if (function_exists('agVerifyChainIntegrity')) {
                $ch = agVerifyChainIntegrity($pdo, $tid);
                $chainOk = !empty($ch['intact']);
            }
            if (function_exists('agGetFreezeState')) {
                $fr = agGetFreezeState($pdo, $tid);
                $freezeActive = !empty($fr['is_frozen']);
            }
            $st = $pdo->prepare("SELECT COUNT(*) FROM magaies_maker_checker_queue WHERE tenant_id = ? AND status = 'pending_second_eye'");
            $st->execute([$tid]);
            $mcPend = (int)$st->fetchColumn();
        } catch (Throwable $e) {}
        $facts['chain_intact'] = $chainOk;
        $facts['panic_freeze_active'] = $freezeActive;
        $facts['maker_checker_pending'] = $mcPend;

        return $facts;
    }
}

// ── HTTP Entrypoint (skipped when required in library/test mode via VCFO_LIB_ONLY) ──
if (!defined('VCFO_LIB_ONLY')) {
    $rawBody = @file_get_contents('php://input');
    $body = json_decode((string)$rawBody, true);
    if (!is_array($body)) $body = $_REQUEST;

    $action = trim((string)($body['action'] ?? $_GET['action'] ?? 'ask'));
    $pdo = function_exists('getDBConnection') ? getDBConnection() : null;

    global $GLOBAL_TENANT_ID;
    $activeTid = (int)($_SESSION['tenant_id'] ?? $GLOBAL_TENANT_ID ?? 0);
    $activeUid = (int)($_SESSION['mg_user_id'] ?? $_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? 0));
    $actorName = trim((string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? ($_SESSION['user']['name'] ?? 'المدير')));
    $rawRole = trim((string)($_SESSION['role'] ?? ($_SESSION['user']['role'] ?? '')));

    // Token auth fallback for standalone PWA requests
    if ($pdo && ($activeTid <= 0 || $rawRole === '')) {
        $tok = trim((string)($body['token'] ?? $_SERVER['HTTP_X_AUTH_TOKEN'] ?? ''));
        if ($tok === '' && !empty($_SERVER['HTTP_AUTHORIZATION']) && stripos($_SERVER['HTTP_AUTHORIZATION'], 'Bearer ') === 0) {
            $tok = trim(substr($_SERVER['HTTP_AUTHORIZATION'], 7));
        }
        if ($tok !== '') {
            try {
                $stA = $pdo->prepare("SELECT id, tenant_id, username, role FROM users WHERE token = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1");
                $stA->execute([$tok]);
                if ($u = $stA->fetch(PDO::FETCH_ASSOC)) {
                    $activeTid = (int)$u['tenant_id'];
                    $activeUid = (int)$u['id'];
                    $actorName = (string)($u['username'] ?? $actorName);
                    $rawRole = (string)($u['role'] ?? $rawRole);
                }
            } catch (Throwable $e) {}
        }
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }

    if (!$pdo || $activeTid <= 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'يرجى تسجيل الدخول أولاً لتفعيل البروفيسور الصوتي التنفيذي'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    vcfoEnsureTables($pdo);
    $roleTier = vcfoResolveRoleTier($rawRole);

    // Load user's 3-horizon behavioral history (last 365 days) + Product-Gap Unmet Demands
    $loadBehavior = function () use ($pdo, $activeTid, $activeUid): array {
        $rows = [];
        $unmets = [];
        try {
            $st = $pdo->prepare("SELECT topic, prev_topic, entity_name, hour_of_day, day_of_week, created_at FROM voice_cfo_behavior_memory WHERE tenant_id = ? AND user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 365 DAY) ORDER BY id DESC LIMIT 600");
            $st->execute([$activeTid, $activeUid]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {}
        try {
            $stU = $pdo->prepare("SELECT demand_key, category, demand_summary, frequency_count, priority_score, status, updated_at FROM voice_cfo_unmet_demands WHERE tenant_id = ? ORDER BY priority_score DESC, updated_at DESC LIMIT 8");
            $stU->execute([$activeTid]);
            $unmets = $stU->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {}
        return vcfoComputeBehaviorProfileFromRows($rows, null, $unmets);
    };

    if ($action === 'digital_twin_what_if') {
        $rbacTwin = vcfoCheckRoleAccess($roleTier, 'liquidity_tomorrow');
        if (empty($rbacTwin['allowed'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => '🔒 محاكي التوأم الرقمي محصور بالإدارة والمالية فقط.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (file_exists(__DIR__ . '/autonomous_immunity_core.php')) {
            require_once __DIR__ . '/autonomous_immunity_core.php';
        }
        if (!function_exists('buildPredictiveDigitalTwin')) {
            echo json_encode(['success' => false, 'error' => 'محرك التوأم الرقمي غير متوفر حالياً'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $fxDelta = max(-80.0, min(300.0, (float)($body['fx_delta_pct'] ?? 0)));
        $salesGr = max(-90.0, min(300.0, (float)($body['sales_growth_pct'] ?? 0)));
        $buyAmt  = max(0.0, (float)($body['what_if_purchase'] ?? 0));
        $pricePc = max(-60.0, min(200.0, (float)($body['what_if_price_pct'] ?? 0)));
        $twin = buildPredictiveDigitalTwin($pdo, $activeTid, $fxDelta, $salesGr, $buyAmt, $pricePc);
        echo json_encode(['success' => true, 'twin' => $twin], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'transcribe_audio') {
        $audioB64 = trim((string)($body['audio_b64'] ?? ''));
        $mimeType = preg_replace('/[^a-zA-Z0-9\/\-\+\.]/', '', (string)($body['mime_type'] ?? 'audio/webm')) ?: 'audio/webm';
        if ($audioB64 === '' || strlen($audioB64) > 4 * 1024 * 1024) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'المقطع الصوتي فارغ أو يتجاوز الحد المسموح (4MB)'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $apiKey = '';
        if ($pdo && function_exists('resolveTenantGeminiKeyAndQuota')) {
            $kRes = resolveTenantGeminiKeyAndQuota($pdo, $activeTid, '');
            if (!empty($kRes['allowed']) && !empty($kRes['key'])) $apiKey = (string)$kRes['key'];
        }
        if ($apiKey === '' && function_exists('getGeminiApiKey')) {
            $apiKey = (string)getGeminiApiKey('');
        }
        if ($apiKey === '' || (function_exists('isValidGeminiApiKeyFormat') && !isValidGeminiApiKeyFormat($apiKey))) {
            echo json_encode(['success' => false, 'error' => 'مفتاح Gemini الصوتي غير مهيأ حالياً'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $verifySsl = !(in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && PHP_OS_FAMILY === 'Windows');
        $sttModels = function_exists('getGeminiFallbackModels') ? array_slice(getGeminiFallbackModels(), 0, 2) : ['gemini-2.5-flash', 'gemini-flash-latest'];
        $sttPayload = json_encode([
            'contents' => [[
                'parts' => [
                    ['text' => 'فرّغ هذا التسجيل الصوتي العربي (لهجة سودانية أو خليجية أو مصرية أو فصحى في سياق تجاري ومحاسبي ERP) إلى نص عربي دقيق فقط بلا أي شرح أو علامات تنصيص أو ترجمة. حافظ على الأرقام وأسماء العملاء والأصناف والمستودعات والعملات بدقة تامة 100%.'],
                    ['inlineData' => ['mimeType' => $mimeType, 'data' => $audioB64]]
                ]
            ]],
            'generationConfig' => ['temperature' => 0.0]
        ], JSON_UNESCAPED_UNICODE);
        foreach ($sttModels as $sttModel) {
            $chStt = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($sttModel) . ':generateContent?key=' . rawurlencode($apiKey));
            curl_setopt_array($chStt, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_SSL_VERIFYPEER => $verifySsl,
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => $sttPayload
            ]);
            $sttRaw = curl_exec($chStt);
            $sttCode = (int)curl_getinfo($chStt, CURLINFO_HTTP_CODE);
            curl_close($chStt);
            if ($sttRaw !== false && $sttCode >= 200 && $sttCode < 300) {
                $sj = json_decode($sttRaw, true);
                $tx = trim((string)($sj['candidates'][0]['content']['parts'][0]['text'] ?? ''));
                if ($tx !== '') {
                    echo json_encode(['success' => true, 'transcript' => $tx, 'model' => $sttModel], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
        }
        echo json_encode(['success' => false, 'error' => 'تعذر تفريغ المقطع الصوتي حالياً'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'behavior_profile') {
        $bh = $loadBehavior();
        // Pre-warm live 0ms answers for this user's Top 2 Predicted Questions (strictly RBAC-filtered!)
        $prewarmedCards = [];
        $promptByTopic = [
            'liquidity' => 'كم السيولة المتاحة الآن؟',
            'liquidity_tomorrow' => 'ما توقع السيولة إلى الغد؟',
            'sales_today' => 'ما هي مبيعات اليوم مقارنة بالأمس؟',
            'purchases' => 'ما هي مشتريات اليوم؟',
            'deliveries' => 'ما تسليم بضائع وإذونات اليوم؟',
            'inventory' => 'ما موقف المخزن والنواقص اليوم؟',
            'customers' => 'من أكبر عميل وأصغر عميل؟',
            'cheques' => 'ما الشيكات المستحقة وتحويلات بنكك؟',
            'guardian' => 'هل المنشأة آمنة وما تنبيهات الحارس؟',
            'overview' => 'أعطني الموقف العام الشامل اليوم',
        ];
        $candTopics = array_values(array_filter($bh['prewarm_topics'] ?? ['liquidity', 'sales_today'], function ($tk) use ($roleTier) {
            return !empty(vcfoCheckRoleAccess($roleTier, (string)$tk)['allowed']);
        }));
        if (!empty($candTopics)) {
            $warmFacts = vcfoCollectGroundedFacts($pdo, $activeTid, ['topic' => 'overview', 'entity_query' => '']);
            foreach (array_slice($candTopics, 0, 2) as $tk) {
                $qText = $promptByTopic[$tk] ?? 'أعطني الموقف العام الشامل اليوم';
                $wRep = vcfoBuildDeterministicReply(['topic' => $tk, 'sub_intent' => 'prewarm', 'entity_query' => '', 'used_coreference' => false], $warmFacts, $bh);
                $prewarmedCards[] = [
                    'topic' => $tk,
                    'question' => $qText,
                    'reply' => array_merge(['success' => true, 'rbac_blocked' => false, 'topic' => $tk, 'prewarmed' => true], $wRep)
                ];
            }
        }
        echo json_encode([
            'success' => true,
            'role_tier' => $roleTier,
            'actor' => $actorName,
            'behavior' => $bh,
            'prewarmed_cards' => $prewarmedCards
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $message = trim((string)($body['message'] ?? ''));
    $history = is_array($body['history'] ?? null) ? $body['history'] : [];
    $activeEntity = is_array($body['active_entity'] ?? null) ? $body['active_entity'] : [];
    $lastTopic = trim((string)($body['last_topic'] ?? ''));

    $intent = vcfoAnalyzeIntent($message, $activeEntity, $lastTopic);
    $rbac = vcfoCheckRoleAccess($roleTier, $intent['topic']);
    $behavior = $loadBehavior();

    if (empty($rbac['allowed'])) {
        try {
            $pdo->prepare("INSERT INTO voice_cfo_audit_log (tenant_id, user_id, actor_name, role_tier, topic, allowed, engine_used, question_excerpt) VALUES (?, ?, ?, ?, ?, 0, 'rbac_guard', ?)")
                ->execute([$activeTid, $activeUid, $actorName, $roleTier, $intent['topic'], mb_substr($message, 0, 240, 'UTF-8')]);
        } catch (Throwable $e) {}
        echo json_encode([
            'success' => true,
            'rbac_blocked' => true,
            'role_tier' => $roleTier,
            'topic' => $intent['topic'],
            'display_reply' => '🔒 ' . $rbac['refusal'],
            'spoken_reply' => $rbac['refusal'],
            'executive_insight' => '🛡️ الحوكمة الذرية نشطة: يتم تصفية كل إجابة صوتية وفق صلاحية دور المستخدم.',
            'kpis' => [],
            'actions' => [],
            'follow_ups' => $roleTier === 'warehouse'
                ? ['ما موقف المخزن والنواقص اليوم؟', 'ما تسليم بضائع وإذونات اليوم؟', 'ما هي مشتريات اليوم؟']
                : ['ما هي مبيعات اليوم؟', 'ما تسليم بضائع اليوم؟', 'من أكبر عميل لدينا؟'],
            'behavior' => $behavior
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $unmetLogged = null;
    if ($intent['topic'] === 'unmet_demand' && is_array($intent['unmet_demand'] ?? null)) {
        $unmetLogged = vcfoRecordUnmetDemandAndNotify($pdo, $activeTid, $activeUid, $actorName, $intent['unmet_demand']);
    }

    $facts = ($intent['topic'] === 'behavior_report' || $intent['topic'] === 'voice_action')
        ? []
        : vcfoCollectGroundedFacts($pdo, $activeTid, $intent);

    $reply = vcfoBuildDeterministicReply($intent, $facts, $behavior);

    // Enhance with Frontier Gemini 4 Carbon / Neon / Helium when online & key available
    if (!in_array($intent['topic'], ['voice_action', 'behavior_report'], true)) {
        $reply = vcfoEnhanceWithGemini($pdo, $activeTid, $message, $intent, $facts, $reply, $history, $behavior);
    }

    // Record Behavioral Memory (with Markov prev_topic) & Sovereign Audit Log
    $trackedEntity = (string)($reply['resolved_entity']['name'] ?? ($intent['entity_query'] ?? ''));
    try {
        if ($intent['topic'] !== 'behavior_report') {
            $pdo->prepare("INSERT INTO voice_cfo_behavior_memory (tenant_id, user_id, role_tier, topic, prev_topic, sub_intent, entity_name, hour_of_day, day_of_week, month_of_year) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([
                    $activeTid, $activeUid, $roleTier, $intent['topic'], mb_substr($lastTopic, 0, 46, 'UTF-8'),
                    (string)$intent['sub_intent'], mb_substr($trackedEntity, 0, 150, 'UTF-8'),
                    (int)date('G'), (int)date('w'), (int)date('n')
                ]);
        }
        $pdo->prepare("INSERT INTO voice_cfo_audit_log (tenant_id, user_id, actor_name, role_tier, topic, allowed, engine_used, question_excerpt) VALUES (?, ?, ?, ?, ?, 1, ?, ?)")
            ->execute([$activeTid, $activeUid, $actorName, $roleTier, $intent['topic'], (string)$reply['engine'], mb_substr($message, 0, 240, 'UTF-8')]);
    } catch (Throwable $e) {}

    $updatedBehavior = $loadBehavior();

    echo json_encode([
        'success' => true,
        'rbac_blocked' => false,
        'role_tier' => $roleTier,
        'topic' => $intent['topic'],
        'used_coreference' => !empty($intent['used_coreference']),
        'unmet_demand_logged' => $unmetLogged,
        'display_reply' => $reply['display_reply'],
        'spoken_reply' => $reply['spoken_reply'],
        'executive_insight' => $reply['executive_insight'],
        'kpis' => $reply['kpis'],
        'actions' => $reply['actions'],
        'follow_ups' => $reply['follow_ups'],
        'action_cmd' => $reply['action_cmd'] ?? null,
        'resolved_entity' => $reply['resolved_entity'] ?? null,
        'engine' => $reply['engine'],
        'frontier_model' => $reply['frontier_model'] ?? null,
        'behavior' => $updatedBehavior
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
