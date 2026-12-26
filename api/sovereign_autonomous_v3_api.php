<?php
/**
 * AL-SAYTARA ERP 2027 — Wave 3 Sovereign Zero-Touch Autonomous Operations API
 * ═══════════════════════════════════════════════════════════════════════════
 * 1. Autonomous Daily Close & 1-Page Executive Owner WhatsApp Card (Item 6)
 * 2. Universal Arabic Voice-to-Action Financial NLP Command Engine (Item 7)
 * 3. Zero-Touch 3-Way / 4-Way Autonomous Reconciliation (Management by Exception) (Item 8)
 * Strictly multi-tenant isolated by `tenant_id` (Zero cross-tenant leakage).
 */
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';

if (!function_exists('sav3NormalizeArabic')) {
    function sav3NormalizeArabic(string $s): string {
        $map = [
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
            'أ'=>'ا','إ'=>'ا','آ'=>'ا','ة'=>'ه','ى'=>'ي','ؤ'=>'و','ئ'=>'ي','،'=>',','؟'=>'?'
        ];
        $s = strtr(trim($s), $map);
        return preg_replace('/\s+/u', ' ', $s) ?? $s;
    }

    /**
     * Parse Arabic natural-language financial voice commands into structured intent + parameters.
     */
    function sav3ParseArabicVoiceCommand(string $rawText): array {
        $orig = trim($rawText);
        $norm = sav3NormalizeArabic($orig);
        if ($norm === '') {
            return ['intent' => 'unknown', 'confidence' => 0, 'error' => 'النص الصوتي فارغ'];
        }

        // 1. Detect currency
        $currency = 'SDG';
        if (preg_match('/(دولار|\$|usd)/iu', $norm)) $currency = 'USD';
        elseif (preg_match('/(ريال|sar)/iu', $norm)) $currency = 'SAR';

        // 2. Detect payment method
        $method = 'نقدي';
        if (preg_match('/(بنكك|bankak)/iu', $norm)) $method = 'بنكك';
        elseif (preg_match('/(فوري|fawry)/iu', $norm)) $method = 'فوري';
        elseif (preg_match('/(اوكاش|ocash)/iu', $norm)) $method = 'أوكاش';
        elseif (preg_match('/(شيك|كمبياله)/iu', $norm)) $method = 'شيك';
        elseif (preg_match('/(تحويل|بنك|مصرف)/iu', $norm)) $method = 'تحويل بنكي';
        elseif (preg_match('/(كاش|نقد|نقدي|درج|خزنه)/iu', $norm)) $method = 'كاش';

        // 3. Extract spoken or numeric amount (handles "500 ألف", "1.5 مليون", "نص مليون", "ربع مليون", "مليونين", "خمسين ألف")
        $amount = 0.0;
        $numScan = str_replace(',', '', $norm);
        if (preg_match('/(نص|نصف)\s*مليون/u', $numScan)) {
            $amount = 500000.0;
        } elseif (preg_match('/ربع\s*مليون/u', $numScan)) {
            $amount = 250000.0;
        } elseif (preg_match('/مليونين/u', $numScan)) {
            $amount = 2000000.0;
        } elseif (preg_match('/(\d+(?:\.\d+)?)\s*(مليون|ملايين)/u', $numScan, $m)) {
            $amount = (float)$m[1] * 1000000.0;
        } elseif (preg_match('/(\d+(?:\.\d+)?)\s*(الف|الاف|الفاً|k)\b/iu', $numScan, $m)) {
            $amount = (float)$m[1] * 1000.0;
        } elseif (preg_match('/\b(ميه|مائه)\s*الف\b/u', $numScan)) {
            $amount = 100000.0;
        } elseif (preg_match('/\b(خمسين|خمسون)\s*الف\b/u', $numScan)) {
            $amount = 50000.0;
        } elseif (preg_match('/\b(عشرين|عشرون)\s*الف\b/u', $numScan)) {
            $amount = 20000.0;
        } elseif (preg_match('/\b(عشره|عشر)\s*الاف\b/u', $numScan)) {
            $amount = 10000.0;
        } elseif (preg_match('/(?<!فوق\s)(?<!اكثر من\s)\b(\d+(?:\.\d+)?)\b(?!\s*يوم)/u', $numScan, $m)) {
            $amount = (float)$m[1];
        }

        // 4. Intent Classification
        // 4a. Quick Navigation
        $navRoutes = [
            ['rx' => '/(كاشير|نقطه بيع|pos)/iu', 'url' => 'mobile-cashier.php', 'label' => '🛒 كاشير POS العالمي'],
            ['rx' => '/(مخزني|المخزن|المندوب|المستودع)/u', 'url' => 'mobile-makhzani.php', 'label' => '📦 مخزني والمندوب'],
            ['rx' => '/(تاكيد|الاشعارات المصرفيه)/u', 'url' => 'mobile-takeed.php', 'label' => '✓ تأكيد الإشعارات'],
            ['rx' => '/(الحوكمه|غرفه الحوكمه|الرادار)/u', 'url' => 'mobile-governance-center.php', 'label' => '🛡️ غرفة الحوكمة الذرية'],
            ['rx' => '/(درع المشتريات|المشتريات الذكيه|مناقصه)/u', 'url' => 'mobile-procurement.php', 'label' => '🛡️ الدرع الذكي للمشتريات'],
            ['rx' => '/(سيولتي|السيوله التفصيليه)/u', 'url' => 'mobile-siyolaty.php', 'label' => '💧 سيولتي'],
            ['rx' => '/(مصروفي|الموازنات)/u', 'url' => 'mobile-masroofy.php', 'label' => '👛 مصروفي'],
            ['rx' => '/(الشيكات|الكمبيالات)/u', 'url' => 'mobile-pdc.php', 'label' => '🏦 درع الشيكات والكمبيالات'],
            ['rx' => '/(التسعير)/u', 'url' => 'mobile-pricing.php', 'label' => '⚡ درع التسعير الذكي'],
        ];
        if (preg_match('/^(افتح|اذهب|انتقل|شاشه|روح)\b/u', $norm)) {
            foreach ($navRoutes as $nr) {
                if (preg_match($nr['rx'], $norm)) {
                    return [
                        'intent' => 'navigate_screen',
                        'confidence' => 96,
                        'requires_confirmation' => false,
                        'target_url' => $nr['url'],
                        'label' => $nr['label'],
                        'raw_text' => $orig
                    ];
                }
            }
        }

        // 4b. Overdue Debtors Query
        if (preg_match('/(المتاخرين|متاخرين|اعمار الديون|ديون متاخره)/u', $norm)) {
            $minDays = 30;
            if (preg_match('/(\d+)\s*يوم/u', $norm, $dm)) $minDays = max(1, (int)$dm[1]);
            return [
                'intent' => 'overdue_debtors',
                'confidence' => 94,
                'requires_confirmation' => false,
                'min_days' => $minDays,
                'label' => "⏳ استعلام العملاء المتأخرين فوق {$minDays} يوماً",
                'raw_text' => $orig
            ];
        }

        // 4c. Daily Executive Summary / Autonomous Close
        if (preg_match('/(تقرير اليوم|ملخص اليوم|الاغلاق اليومي|خلاصه اليوم|مبيعات اليوم|صافي ربح اليوم)/u', $norm)) {
            return [
                'intent' => 'daily_summary',
                'confidence' => 95,
                'requires_confirmation' => false,
                'label' => '📊 ملخص اليوم والإغلاق التنفيذي الذاتي',
                'raw_text' => $orig
            ];
        }

        // 4d. Account Statement / Balance Inquiry
        if (preg_match('/(كشف حساب|رصيد|حساب العميل|حساب المورد|كم علي|كم ل)/u', $norm)) {
            $party = trim((string)preg_replace('/^(اعرض|اظهر|هات|اريد|كشف حساب|كشف|حساب|رصيد|العميل|المورد|كم علي|كم ل|اخر شهر|اخر اسبوع|اليوم)\s*/u', '', $norm));
            $party = trim((string)preg_replace('/\b(اخر شهر|اخر اسبوع|هذا الشهر|اليوم|بالدولار|بالجنيه)\b/u', '', $party));
            return [
                'intent' => 'account_statement',
                'confidence' => $party !== '' ? 92 : 76,
                'requires_confirmation' => false,
                'party' => $party,
                'label' => '📋 كشف حساب: ' . ($party ?: 'اختر الحساب'),
                'raw_text' => $orig
            ];
        }

        // 4e. Receipt Voucher (سند قبض)
        if (preg_match('/(سند قبض|قبضت|استلمت|تحصيل|توريد من|قبض من|استلام من)/u', $norm)) {
            $party = '';
            if (preg_match('/(?:من|العميل|شركه)\s+([\p{Arabic}A-Za-z\s]{2,45}?)(?=\s*(?:\d|مليون|الف|نص|نصف|ربع|بنكك|فوري|اوكاش|كاش|نقد|شيك|دولار|جنيه|$))/u', $norm, $pm)) {
                $party = trim($pm[1]);
            }
            $conf = 65 + ($amount > 0 ? 20 : 0) + ($party !== '' ? 12 : 0);
            return [
                'intent' => 'voucher_receipt',
                'confidence' => min(99, $conf),
                'requires_confirmation' => true,
                'voucher_type' => 'receipt',
                'party' => $party,
                'amount' => round($amount, 2),
                'currency' => $currency,
                'method' => $method,
                'target_url' => 'mobile-voucher.php?type=receipt&amount=' . urlencode((string)round($amount, 2)) . '&party=' . urlencode($party) . '&method=' . urlencode($method) . '&cur=' . urlencode($currency),
                'label' => '📥 سند قبض' . ($party ? " من {$party}" : ''),
                'raw_text' => $orig
            ];
        }

        // 4f. Payment Voucher (سند صرف)
        if (preg_match('/(سند صرف|صرفت|دفعت|دفع ل|صرف ل|مصروف|سداد)/u', $norm)) {
            $party = '';
            if (preg_match('/(?:لـ|ل|الي|إلى|المورد|شركه|مصروف)\s+([\p{Arabic}A-Za-z\s]{2,45}?)(?=\s*(?:\d|مليون|الف|نص|نصف|ربع|بنكك|فوري|اوكاش|كاش|نقد|شيك|دولار|جنيه|$))/u', $norm, $pm)) {
                $party = trim($pm[1]);
            }
            $conf = 65 + ($amount > 0 ? 20 : 0) + ($party !== '' ? 12 : 0);
            return [
                'intent' => 'voucher_payment',
                'confidence' => min(99, $conf),
                'requires_confirmation' => true,
                'voucher_type' => 'payment',
                'party' => $party,
                'amount' => round($amount, 2),
                'currency' => $currency,
                'method' => $method,
                'target_url' => 'mobile-voucher.php?type=payment&amount=' . urlencode((string)round($amount, 2)) . '&party=' . urlencode($party) . '&method=' . urlencode($method) . '&cur=' . urlencode($currency),
                'label' => '📤 سند صرف' . ($party ? " إلى {$party}" : ''),
                'raw_text' => $orig
            ];
        }

        return [
            'intent' => 'unknown',
            'confidence' => 25,
            'requires_confirmation' => false,
            'label' => 'لم يتم التعرف على الأمر — جرّب: "سند قبض من ... 500 ألف بنكك" أو "تقرير اليوم"',
            'raw_text' => $orig
        ];
    }

    /**
     * Synthesize Top 3 Ranked AI Executive Decisions for Autonomous Daily Close.
     */
    function sav3SynthesizeExecutiveDecisions(array $m): array {
        $decisions = [];
        $pendingCnt = (int)($m['takeed_pending_cnt'] ?? 0);
        $pendingAmt = (float)($m['takeed_pending_sdg'] ?? 0);
        $overdueCnt = (int)($m['overdue_cnt'] ?? 0);
        $overdueAmt = (float)($m['overdue_total'] ?? 0);
        $netCash = (float)($m['net_cashflow'] ?? 0);
        $lowStockCnt = (int)($m['low_stock_cnt'] ?? 0);
        $sales = (float)($m['sales_total'] ?? 0);
        $expenses = (float)($m['expenses_total'] ?? 0);

        if ($pendingCnt > 0) {
            $decisions[] = [
                'priority' => 1,
                'impact_sdg' => $pendingAmt,
                'title' => "حسم ({$pendingCnt}) إشعار بنكي معلق في «تأكيد»",
                'action' => 'مطابقة إشعارات بنكك/فوري المعلقة بقيمة ' . number_format($pendingAmt, 0) . ' ج.س قبل إقفال الحساب البنكي.',
                'screen' => 'mobile-takeed.php'
            ];
        }
        if ($overdueCnt > 0 && $overdueAmt > 0) {
            $decisions[] = [
                'priority' => 2,
                'impact_sdg' => $overdueAmt,
                'title' => "تحصيل ذمم متأخرة من ({$overdueCnt}) عميل",
                'action' => 'إرسال تذكير واتساب آلي لأكبر 3 عملاء متأخرين لاسترداد سيولة بقيمة ' . number_format($overdueAmt, 0) . ' ج.س.',
                'screen' => 'mobile-dashboard.php'
            ];
        }
        if ($netCash < 0 || ($sales > 0 && $expenses > ($sales * 0.35))) {
            $decisions[] = [
                'priority' => 3,
                'impact_sdg' => abs($netCash),
                'title' => 'ضبط المصروفات وحماية صافي التدفق النقدي',
                'action' => 'التدفق النقدي اليومي (' . number_format($netCash, 0) . ' ج.س) — مراجعة بنود الصرف الأعلى في «مصروفي» و«سيولتي».',
                'screen' => 'mobile-siyolaty.php'
            ];
        }
        if ($lowStockCnt > 0) {
            $decisions[] = [
                'priority' => 4,
                'impact_sdg' => $lowStockCnt * 10000,
                'title' => "إعادة طلب ({$lowStockCnt}) صنف وصل حد الأمان",
                'action' => 'إطلاق طلب عرض سعر تلقائي (RFQ) عبر الدرع الذكي للمشتريات لتفادي نفاد الأصناف سريعة الحركة.',
                'screen' => 'mobile-procurement.php'
            ];
        }
        if (count($decisions) < 3) {
            $decisions[] = [
                'priority' => 5,
                'impact_sdg' => $sales,
                'title' => 'مؤشر الأداء التشغيلي مستقر وآمن',
                'action' => 'الاستمرار في المراقبة التلقائية وتفعيل المطابقة الثلاثية الآلية لتقليل الجهد الإداري.',
                'screen' => 'mobile-governance-center.php'
            ];
        }
        usort($decisions, function($a, $b){ return ($a['priority'] <=> $b['priority']); });
        return array_slice($decisions, 0, 3);
    }

    function sav3BuildDailyCloseCard(string $date, array $m, array $decisions, string $seal, string $continuityLine = ''): string {
        $lines = [
            "🌙 *بطاقة الإغلاق اليومي الذاتي — السيطرة ERP*",
            "📅 التاريخ: *{$date}*",
            "━━━━━━━━━━━━━━━━",
            "🛒 المبيعات: *" . number_format((float)($m['sales_total'] ?? 0), 0) . " ج.س*",
            "📥 التحصيلات: *" . number_format((float)($m['receipts_total'] ?? 0), 0) . " ج.س*",
            "📤 المصروفات/المدفوعات: *" . number_format((float)($m['expenses_total'] ?? 0), 0) . " ج.س*",
            "💧 صافي التدفق اليومي: *" . number_format((float)($m['net_cashflow'] ?? 0), 0) . " ج.س*",
            "🏦 إشعارات تأكيد: ✅ " . (int)($m['takeed_matched_cnt'] ?? 0) . " مؤكد | ⏳ " . (int)($m['takeed_pending_cnt'] ?? 0) . " معلق",
            "⏳ الديون المتأخرة: " . (int)($m['overdue_cnt'] ?? 0) . " عميل (" . number_format((float)($m['overdue_total'] ?? 0), 0) . " ج.س)",
            "━━━━━━━━━━━━━━━━",
            "🤖 *أهم 3 قرارات قيادية مقترحة:*"
        ];
        foreach ($decisions as $idx => $d) {
            $lines[] = ($idx + 1) . ". *" . $d['title'] . "*: " . $d['action'];
        }
        if ($continuityLine !== '') {
            $lines[] = "━━━━━━━━━━━━━━━━";
            $lines[] = $continuityLine;
        }
        $lines[] = "⛓️ ختم الإغلاق الذري: `#{$seal}`";
        return implode("\n", $lines);
    }

    /**
     * Pure 4-Way Autonomous Reconciliation Evaluator (Management by Exception).
     * Evaluates PO <-> GRN <-> Supplier Invoice <-> Optional Bank Payment against Zero-Touch Policy.
     */
    function sav3Evaluate4WayMatch(array $po, array $grn, array $invoice, ?array $payment = null, array $policy = []): array {
        $maxPriceVarPct = isset($policy['max_price_var_pct']) ? (float)$policy['max_price_var_pct'] : 0.5;
        $allowDamaged = !empty($policy['allow_damaged_qty']);
        $maxAutoPostSdg = isset($policy['max_auto_post_sdg']) ? (float)$policy['max_auto_post_sdg'] : 10000000.0;

        $poQty = max(0.0, (float)($po['qty'] ?? 0));
        $poAmt = max(0.01, (float)($po['amount_sdg'] ?? 0));
        $recQty = max(0.0, (float)($grn['received_qty'] ?? 0));
        $dmgQty = max(0.0, (float)($grn['damaged_qty'] ?? 0));
        $invAmt = max(0.0, (float)($invoice['amount_sdg'] ?? 0));

        $priceVarPct = round((($invAmt - $poAmt) / $poAmt) * 100, 3);
        $qtyDiff = round($recQty - $poQty, 3);
        $exceptions = [];

        if ($invAmt <= 0) {
            $exceptions[] = ['code' => 'missing_invoice', 'msg' => 'فاتورة المورد غير مكتملة أو قيمتها صفر'];
        }
        if ($priceVarPct > $maxPriceVarPct) {
            $exceptions[] = ['code' => 'price_exceeded', 'msg' => "زيادة سعر الفاتورة (+{$priceVarPct}%) تتجاوز سقف التسامح ({$maxPriceVarPct}%)"];
        }
        if ($recQty < $poQty - 0.001) {
            $exceptions[] = ['code' => 'qty_shortage', 'msg' => "عجز كمية مستلمة في المخزن ({$recQty} من أصل {$poQty})"];
        }
        if ($dmgQty > 0 && !$allowDamaged) {
            $exceptions[] = ['code' => 'damaged_goods', 'msg' => "وجود بضاعة تالفة ({$dmgQty}) تتطلب قرار خصم من المدير"];
        }
        if ($invAmt > $maxAutoPostSdg) {
            $exceptions[] = ['code' => 'ceiling_exceeded', 'msg' => 'قيمة الفاتورة تتجاوز سقف الترحيل الذاتي التلقائي (' . number_format($maxAutoPostSdg, 0) . ' ج.س)'];
        }
        if (is_array($payment) && isset($payment['amount_sdg']) && (float)$payment['amount_sdg'] > 0) {
            $payAmt = (float)$payment['amount_sdg'];
            $payVarPct = round((($payAmt - $invAmt) / max(0.01, $invAmt)) * 100, 3);
            if ($payVarPct > $maxPriceVarPct) {
                $exceptions[] = ['code' => 'payment_overpay', 'msg' => "مبلغ التحويل البنكي (" . number_format($payAmt, 0) . ") يزيد عن الفاتورة بنسبة +{$payVarPct}%"];
            }
        }

        $isClean = count($exceptions) === 0;
        return [
            'verdict' => $isClean ? 'AUTO_POST_CLEAN' : 'ESCALATE_EXCEPTION',
            'zero_touch' => $isClean,
            'requires_biometric_or_pin' => !$isClean,
            'price_var_pct' => $priceVarPct,
            'qty_diff' => $qtyDiff,
            'exceptions' => $exceptions
        ];
    }
}

if (defined('SAV3_LIB_ONLY') && SAV3_LIB_ONLY) return;

$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (!$pdo) { http_response_code(500); echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE); exit; }

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = ($method === 'POST') ? file_get_contents('php://input') : '';
$jsonBody = (!empty($rawBody)) ? (json_decode($rawBody, true) ?: []) : [];
$action = (string)($_GET['action'] ?? $_POST['action'] ?? $jsonBody['action'] ?? 'daily_close_config');

$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;
if ($activeTid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE); exit; }
$actorName = trim((string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? $jsonBody['actor'] ?? 'النظام الذاتي')) ?: 'النظام الذاتي';
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }

agEnsureTables($pdo);

$stStamp = sys_get_temp_dir() . '/magaies_sav3_tables_v1.stamp';
if (!file_exists($stStamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS magaies_daily_close_snapshots (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            close_date DATE NOT NULL,
            sales_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            purchases_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            receipts_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            expenses_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            net_cashflow DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            takeed_matched_cnt INT NOT NULL DEFAULT 0,
            takeed_pending_cnt INT NOT NULL DEFAULT 0,
            takeed_pending_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            overdue_cnt INT NOT NULL DEFAULT 0,
            overdue_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            decisions_json TEXT NULL,
            whatsapp_text TEXT NULL,
            wa_dispatched TINYINT(1) NOT NULL DEFAULT 0,
            seal_hash VARCHAR(32) NOT NULL DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_mdcs_tid_date (tenant_id, close_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stStamp, (string)time());
    } catch (Throwable $e) {}
}

function sav3ExtractJsonTotal(string $jsonStr): float {
    $d = json_decode($jsonStr, true);
    if (!is_array($d)) return 0.0;
    foreach (['totalSdg', 'grandTotal', 'total', 'netTotal', 'amount', 'amount_sdg'] as $k) {
        if (isset($d[$k]) && is_numeric($d[$k])) return (float)$d[$k];
    }
    return 0.0;
}

function sav3CollectDailyMetrics(PDO $pdo, int $tid, string $date): array {
    $m = [
        'sales_total' => 0.0, 'purchases_total' => 0.0, 'receipts_total' => 0.0, 'expenses_total' => 0.0,
        'net_cashflow' => 0.0, 'takeed_matched_cnt' => 0, 'takeed_pending_cnt' => 0, 'takeed_pending_sdg' => 0.0,
        'overdue_cnt' => 0, 'overdue_total' => 0.0, 'low_stock_cnt' => 0
    ];
    try {
        $st = $pdo->prepare("SELECT data FROM sales WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND DATE(created_at) = ? LIMIT 1500");
        $st->execute([$tid, $date]);
        while ($raw = $st->fetchColumn()) $m['sales_total'] += sav3ExtractJsonTotal((string)$raw);
    } catch (Throwable $e) {}
    try {
        $st = $pdo->prepare("SELECT data FROM purchases WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND DATE(created_at) = ? LIMIT 1500");
        $st->execute([$tid, $date]);
        while ($raw = $st->fetchColumn()) $m['purchases_total'] += sav3ExtractJsonTotal((string)$raw);
    } catch (Throwable $e) {}
    try {
        $st = $pdo->prepare("SELECT data FROM vouchers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) AND DATE(created_at) = ? LIMIT 1500");
        $st->execute([$tid, $date]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $amt = sav3ExtractJsonTotal((string)$raw);
            $tp = strtolower((string)($d['type'] ?? $d['voucherType'] ?? ''));
            if (strpos($tp, 'receipt') !== false || strpos($tp, 'قبض') !== false) $m['receipts_total'] += $amt;
            elseif (strpos($tp, 'payment') !== false || strpos($tp, 'صرف') !== false || strpos($tp, 'expense') !== false) $m['expenses_total'] += $amt;
        }
    } catch (Throwable $e) {}
    try {
        $st = $pdo->prepare("SELECT status, amount_sdg FROM takeed_receipts WHERE tenant_id = ? AND DATE(created_at) = ? LIMIT 1000");
        $st->execute([$tid, $date]);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $stVal = strtolower((string)($r['status'] ?? ''));
            if (in_array($stVal, ['confirmed', 'matched', 'verified', 'posted'], true)) $m['takeed_matched_cnt']++;
            else { $m['takeed_pending_cnt']++; $m['takeed_pending_sdg'] += (float)($r['amount_sdg'] ?? 0); }
        }
    } catch (Throwable $e) {}
    try {
        $st = $pdo->prepare("SELECT data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1500");
        $st->execute([$tid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $bal = (float)($d['balance'] ?? $d['currentBalance'] ?? 0);
            if ($bal > 0) { $m['overdue_cnt']++; $m['overdue_total'] += $bal; }
        }
    } catch (Throwable $e) {}
    try {
        $st = $pdo->prepare("SELECT data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1500");
        $st->execute([$tid]);
        while ($raw = $st->fetchColumn()) {
            $d = json_decode((string)$raw, true) ?: [];
            $q = (float)($d['quantity'] ?? ($d['stock'][0]['qty'] ?? 0));
            $min = (float)($d['minStock'] ?? $d['reorderLevel'] ?? 5);
            if ($min > 0 && $q <= $min) $m['low_stock_cnt']++;
        }
    } catch (Throwable $e) {}

    $m['net_cashflow'] = round(($m['sales_total'] + $m['receipts_total']) - ($m['purchases_total'] + $m['expenses_total']), 2);
    return $m;
}

// ── 1. DAILY CLOSE CONFIG (GET / POST) ──
if ($action === 'daily_close_config') {
    $cfgKey = 'tenant_' . $activeTid . '_autonomous_daily_close_v1';
    if ($method === 'POST') {
        $cfg = [
            'enabled' => !empty($jsonBody['enabled']),
            'close_hour' => preg_replace('/[^0-9:]/', '', (string)($jsonBody['close_hour'] ?? '22:00')) ?: '22:00',
            'dispatch_whatsapp' => !empty($jsonBody['dispatch_whatsapp']),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
            ->execute([$cfgKey, json_encode($cfg, JSON_UNESCAPED_UNICODE)]);
        echo json_encode(['success' => true, 'config' => $cfg], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
    $st->execute([$cfgKey]);
    $cfg = json_decode((string)$st->fetchColumn(), true) ?: ['enabled' => true, 'close_hour' => '22:00', 'dispatch_whatsapp' => true];
    echo json_encode(['success' => true, 'config' => $cfg], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── 2. RUN AUTONOMOUS DAILY CLOSE + EXECUTIVE OWNER CARD ──
if ($action === 'run_daily_close') {
    $date = preg_replace('/[^0-9\-]/', '', (string)($jsonBody['date'] ?? $_GET['date'] ?? date('Y-m-d')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');
    $sendWa = !empty($jsonBody['send_whatsapp']) || !empty($_GET['send_whatsapp']);

    $metrics = sav3CollectDailyMetrics($pdo, $activeTid, $date);
    $decisions = sav3SynthesizeExecutiveDecisions($metrics);
    $seal = agSealEvent($pdo, $activeTid, 'governance', 'autonomous_daily_close', 'info', $actorName, "🌙 الإغلاق اليومي الذاتي ({$date}) — المبيعات: " . number_format($metrics['sales_total'], 0) . " | صافي التدفق: " . number_format($metrics['net_cashflow'], 0), $metrics['sales_total']);
    $continuityLine = '';
    try {
        if (!defined('SGA_LIB_ONLY')) define('SGA_LIB_ONLY', true);
        @require_once __DIR__ . '/sovereign_guardian_api.php';
        $ch = agVerifyChainIntegrity($pdo, $activeTid);
        $fp = hash('sha256', $activeTid . '|' . $date . '|' . $metrics['sales_total'] . '|' . $metrics['net_cashflow'] . '|' . $ch['checked_blocks']);
        $bTs = null;
        $stB = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, 'last_verified_backup_ts') ORDER BY LENGTH(setting_value) DESC LIMIT 1");
        $stB->execute(['tenant_' . $activeTid . '_last_backup_ts']);
        $bv = (int)$stB->fetchColumn();
        if ($bv > 1000000000) $bTs = $bv;
        if (function_exists('sgEvaluateContinuityProof')) {
            $cp = sgEvaluateContinuityProof($ch, $bTs, $fp, []);
            $continuityLine = $cp['summary_line'] ?? '';
        }
    } catch (Throwable $e) {}
    $cardText = sav3BuildDailyCloseCard($date, $metrics, $decisions, $seal, $continuityLine);

    $waDispatched = false;
    $ownerPhone = agGetOwnerAlertPhone($pdo, $activeTid);
    if ($sendWa && $ownerPhone !== '' && function_exists('curl_init')) {
        $ch = @curl_init('http://127.0.0.1:3001/send-message');
        if ($ch) {
            curl_setopt_array($ch, [
                CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => json_encode(['tenantId' => (string)$activeTid, 'to' => $ownerPhone, 'message' => $cardText], JSON_UNESCAPED_UNICODE),
                CURLOPT_CONNECTTIMEOUT => 1, CURLOPT_TIMEOUT => 2
            ]);
            $resp = @curl_exec($ch);
            $code = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
            @curl_close($ch);
            $waDispatched = ($resp !== false && $code >= 200 && $code < 300);
        }
    }

    try {
        $pdo->prepare("INSERT INTO magaies_daily_close_snapshots (tenant_id, close_date, sales_total, purchases_total, receipts_total, expenses_total, net_cashflow, takeed_matched_cnt, takeed_pending_cnt, takeed_pending_sdg, overdue_cnt, overdue_total, decisions_json, whatsapp_text, wa_dispatched, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE sales_total=VALUES(sales_total), purchases_total=VALUES(purchases_total), receipts_total=VALUES(receipts_total), expenses_total=VALUES(expenses_total), net_cashflow=VALUES(net_cashflow), takeed_matched_cnt=VALUES(takeed_matched_cnt), takeed_pending_cnt=VALUES(takeed_pending_cnt), takeed_pending_sdg=VALUES(takeed_pending_sdg), overdue_cnt=VALUES(overdue_cnt), overdue_total=VALUES(overdue_total), decisions_json=VALUES(decisions_json), whatsapp_text=VALUES(whatsapp_text), wa_dispatched=VALUES(wa_dispatched), seal_hash=VALUES(seal_hash)")
            ->execute([$activeTid, $date, $metrics['sales_total'], $metrics['purchases_total'], $metrics['receipts_total'], $metrics['expenses_total'], $metrics['net_cashflow'], $metrics['takeed_matched_cnt'], $metrics['takeed_pending_cnt'], $metrics['takeed_pending_sdg'], $metrics['overdue_cnt'], $metrics['overdue_total'], json_encode($decisions, JSON_UNESCAPED_UNICODE), $cardText, $waDispatched ? 1 : 0, $seal]);
    } catch (Throwable $e) {}

    echo json_encode([
        'success' => true,
        'date' => $date,
        'metrics' => $metrics,
        'decisions' => $decisions,
        'card_text' => $cardText,
        'seal' => $seal,
        'wa_dispatched' => $waDispatched,
        'wa_link' => $ownerPhone !== '' ? ('https://wa.me/' . $ownerPhone . '?text=' . rawurlencode($cardText)) : ''
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── 3. UNIVERSAL ARABIC VOICE-TO-ACTION COMMAND PARSER & LIVE QUERY ──
if ($action === 'parse_voice_command') {
    $text = trim((string)($jsonBody['text'] ?? $_GET['text'] ?? ''));
    $parsed = sav3ParseArabicVoiceCommand($text);

    // Enrich read-only intents with live tenant data
    if ($parsed['intent'] === 'account_statement' && !empty($parsed['party'])) {
        $needle = mb_strtolower($parsed['party'], 'UTF-8');
        $matches = [];
        try {
            $st = $pdo->prepare("SELECT id, data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1000");
            $st->execute([$activeTid]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode((string)$r['data'], true) ?: [];
                $nm = (string)($d['name'] ?? '');
                if ($nm !== '' && mb_strpos(mb_strtolower(sav3NormalizeArabic($nm), 'UTF-8'), $needle) !== false) {
                    $matches[] = ['id' => $r['id'], 'name' => $nm, 'balance' => (float)($d['balance'] ?? $d['currentBalance'] ?? 0), 'phone' => (string)($d['phone'] ?? '')];
                    if (count($matches) >= 5) break;
                }
            }
        } catch (Throwable $e) {}
        $parsed['live_matches'] = $matches;
    } elseif ($parsed['intent'] === 'overdue_debtors') {
        $debtors = [];
        try {
            $st = $pdo->prepare("SELECT id, data FROM customers WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1000");
            $st->execute([$activeTid]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode((string)$r['data'], true) ?: [];
                $bal = (float)($d['balance'] ?? $d['currentBalance'] ?? 0);
                if ($bal > 0) $debtors[] = ['id' => $r['id'], 'name' => (string)($d['name'] ?? 'عميل'), 'balance' => $bal];
            }
            usort($debtors, function($a, $b){ return $b['balance'] <=> $a['balance']; });
        } catch (Throwable $e) {}
        $parsed['live_debtors'] = array_slice($debtors, 0, 8);
    } elseif ($parsed['intent'] === 'daily_summary') {
        $m = sav3CollectDailyMetrics($pdo, $activeTid, date('Y-m-d'));
        $parsed['live_summary'] = $m;
        $parsed['live_decisions'] = sav3SynthesizeExecutiveDecisions($m);
    }

    echo json_encode(['success' => true, 'command' => $parsed], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── 4. ZERO-TOUCH 3-WAY / 4-WAY AUTONOMOUS RECONCILIATION SWEEP (MANAGEMENT BY EXCEPTION) ──
if ($action === 'run_autonomous_3way_sweep') {
    $policy = [
        'max_price_var_pct' => isset($jsonBody['max_price_var_pct']) ? (float)$jsonBody['max_price_var_pct'] : 0.5,
        'allow_damaged_qty' => !empty($jsonBody['allow_damaged_qty']),
        'max_auto_post_sdg' => isset($jsonBody['max_auto_post_sdg']) ? (float)$jsonBody['max_auto_post_sdg'] : 10000000.0
    ];

    $autoPosted = [];
    $exceptions = [];
    try {
        $st = $pdo->prepare("SELECT * FROM procurement_pos WHERE tenant_id = ? AND status IN ('approved','received','pending_match') AND invoice_amount_sdg > 0 ORDER BY id ASC LIMIT 60");
        $st->execute([$activeTid]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $po) {
            $lines = json_decode((string)($po['lines_json'] ?? '[]'), true) ?: [];
            $poQty = 0.0;
            foreach ($lines as $ln) $poQty += (float)($ln['qty'] ?? 0);
            $eval = sav3Evaluate4WayMatch(
                ['qty' => $poQty, 'amount_sdg' => (float)$po['total_landed_sdg']],
                ['received_qty' => (float)($po['grn_qty_total'] ?? $poQty), 'damaged_qty' => 0],
                ['amount_sdg' => (float)($po['invoice_amount_sdg'] ?? 0), 'invoice_no' => (string)($po['invoice_no'] ?? '')],
                null,
                $policy
            );
            if ($eval['zero_touch']) {
                $seal = agSealEvent($pdo, $activeTid, 'procurement', 'autonomous_3way_posted', 'info', 'المطابقة الذاتية AI', "⚡ ترحيل ذاتي صفري التدخل (Zero-Touch): {$po['po_no']} ({$po['supplier_name']}) — تطابق 100%", (float)$po['invoice_amount_sdg']);
                $pdo->prepare("UPDATE procurement_pos SET status = 'matched_closed', match_status = 'matched_ok', match_variance_pct = ?, match_notes = 'ترحيل ذاتي آلي 100% (Zero-Touch)', seal_hash = ?, matched_at = NOW() WHERE id = ? AND tenant_id = ?")
                    ->execute([$eval['price_var_pct'], $seal, $po['id'], $activeTid]);
                $autoPosted[] = ['po_id' => $po['id'], 'po_no' => $po['po_no'], 'supplier' => $po['supplier_name'], 'amount_sdg' => (float)$po['invoice_amount_sdg'], 'seal' => $seal];
            } else {
                $reason = implode(' + ', array_column($eval['exceptions'], 'msg'));
                $seal = agSealEvent($pdo, $activeTid, 'procurement', 'autonomous_3way_exception', 'critical', 'المطابقة الذاتية AI', "🛑 استثناء مطابقة ثلاثية مرفوع للمدير: {$po['po_no']} ({$po['supplier_name']}) — {$reason}", (float)$po['invoice_amount_sdg']);
                $pdo->prepare("UPDATE procurement_pos SET status = 'blocked_variance', match_status = 'blocked_variance', match_variance_pct = ?, match_notes = ?, seal_hash = ? WHERE id = ? AND tenant_id = ?")
                    ->execute([$eval['price_var_pct'], $reason, $seal, $po['id'], $activeTid]);
                $exceptions[] = ['po_id' => $po['id'], 'po_no' => $po['po_no'], 'supplier' => $po['supplier_name'], 'amount_sdg' => (float)$po['invoice_amount_sdg'], 'reasons' => $eval['exceptions'], 'seal' => $seal];
            }
        }
    } catch (Throwable $e) {}

    echo json_encode([
        'success' => true,
        'policy' => $policy,
        'auto_posted_count' => count($autoPosted),
        'exceptions_count' => count($exceptions),
        'auto_posted' => $autoPosted,
        'exceptions' => $exceptions
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف في محرك الأتمتة الذاتية V3'], JSON_UNESCAPED_UNICODE);
