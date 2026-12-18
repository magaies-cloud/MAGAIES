<?php
if (!headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() <= 1 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

// ====================================================================
// نظام السيطرة الذكي ERP 2026 - مصفوفة الرقابة والتنبيهات العالمية Titanium V8
// أقوى منظومة رقابية استراتيجية متكاملة تضم 88 قاعدة تنبيه ورقابة جنائية ومنع تلاعب
// ====================================================================
$page_title = 'مصفوفة الرقابة وإدارة التنبيهات العالمية (88 قاعدة)';
$header_theme_class = 'header-theme-alarm';

require_once 'db_bridge.php';
if (file_exists(__DIR__ . '/api/erp_governance_lib.php')) {
    require_once __DIR__ . '/api/erp_governance_lib.php';
}
$selected_currency = isset($_COOKIE['currency']) ? $_COOKIE['currency'] : (isset($_GET['currency']) ? $_GET['currency'] : 'SDG');
$pdo = getDBConnection();

// -------------------------------------------------------------
// 1. التحرّي وتأكيد وجود جداول التنبيهات وترقية الأعمدة تلقائياً
// -------------------------------------------------------------
function ensureAlertTablesExist($pdo, $tenant_id) {
    $tenant_id = (int)$tenant_id;
    if (!$pdo || $tenant_id <= 0) return;
    $stampSig = @filemtime(__FILE__) . '_' . (@filemtime(__DIR__ . '/api/alarm_engine_extended.php') ?: '0');
    $stampFile = sys_get_temp_dir() . '/magaies_alarm_init_t' . $tenant_id . '.stamp';
    if (is_file($stampFile) && trim((string)@file_get_contents($stampFile)) === $stampSig) {
        return;
    }
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS alert_settings (
            tenant_id INT(11) NOT NULL,
            rule_key VARCHAR(50) NOT NULL,
            rule_name VARCHAR(100) NOT NULL,
            description TEXT,
            is_enabled TINYINT(1) DEFAULT 1,
            warning_threshold DECIMAL(15,2) DEFAULT 0,
            critical_threshold DECIMAL(15,2) DEFAULT 0,
            category VARCHAR(50) DEFAULT 'GENERAL',
            screen_name VARCHAR(100) DEFAULT '',
            screen_file VARCHAR(100) DEFAULT '',
            warn_label VARCHAR(100) DEFAULT '',
            crit_label VARCHAR(100) DEFAULT '',
            unit VARCHAR(20) DEFAULT '',
            alert_preview VARCHAR(255) DEFAULT '',
            PRIMARY KEY (tenant_id, rule_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $colsStmt = $pdo->query("SELECT * FROM alert_settings LIMIT 0");
        $cols = [];
        for ($ci = 0; $ci < $colsStmt->columnCount(); $ci++) { $cols[] = $colsStmt->getColumnMeta($ci)['name']; }
        if (!in_array('tenant_id', $cols)) {
            $defaultTid = (int)($tenant_id ?: 12);
            $pdo->exec("ALTER TABLE alert_settings ADD COLUMN tenant_id INT(11) NOT NULL DEFAULT {$defaultTid} FIRST");
            try {
                $pdo->exec("ALTER TABLE alert_settings DROP PRIMARY KEY, ADD PRIMARY KEY (tenant_id, rule_key)");
            } catch (Exception $pkEx) {}
        }
        $neededCols = [
            'category' => "VARCHAR(50) DEFAULT 'GENERAL'",
            'screen_name' => "VARCHAR(100) DEFAULT ''",
            'screen_file' => "VARCHAR(100) DEFAULT ''",
            'warn_label' => "VARCHAR(100) DEFAULT ''",
            'crit_label' => "VARCHAR(100) DEFAULT ''",
            'unit' => "VARCHAR(20) DEFAULT ''",
            'alert_preview' => "VARCHAR(255) DEFAULT ''"
        ];
        foreach ($neededCols as $col => $type) {
            if (!in_array($col, $cols)) {
                $pdo->exec("ALTER TABLE alert_settings ADD COLUMN {$col} {$type}");
            }
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS alert_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT(11) NOT NULL,
            rule_key VARCHAR(50) NOT NULL,
            severity VARCHAR(20) NOT NULL,
            message TEXT NOT NULL,
            screen_file VARCHAR(100) DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $lcStmt = $pdo->query("SELECT * FROM alert_logs LIMIT 0");
        $logCols = [];
        for ($ci = 0; $ci < $lcStmt->columnCount(); $ci++) { $logCols[] = $lcStmt->getColumnMeta($ci)['name']; }
        if (!in_array('tenant_id', $logCols)) {
            $defaultTid = (int)($tenant_id ?: 12);
            $pdo->exec("ALTER TABLE alert_logs ADD COLUMN tenant_id INT(11) NOT NULL DEFAULT {$defaultTid} AFTER id");
        }
        if (!in_array('screen_file', $logCols)) {
            $pdo->exec("ALTER TABLE alert_logs ADD COLUMN screen_file VARCHAR(100) DEFAULT '' AFTER message");
        }

        $allRules = [
            [
                'rule_key' => 'master_selling_below_cost',
                'rule_name' => 'تسجيل سعر بيع افتراضي أقل من التكلفة في بطاقة الصنف',
                'screen_name' => 'البيانات الأساسية وتعاريف الأصناف',
                'screen_file' => 'master-data.php',
                'category' => 'MASTER',
                'alert_preview' => '⚠️ تنبيه تسعير: سعر البيع الافتراضي المسجل في بطاقة الصنف يقل عن سعر التكلفة/الشراء المعتمد!',
                'description' => 'يراقب بطاقات الأصناف عند إدخالها أو تعديلها وينبه فوراً إذا كان سعر البيع أقل من التكلفة لتفادي الخسائر الأولية.',
                'warn_label' => 'الحد الأدنى للتكلفة المسموح به',
                'crit_label' => 'حد الخسارة الحرج بالصنف',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'صنف',
            ],
            [
                'rule_key' => 'master_missing_stock_limits',
                'rule_name' => 'أصناف مسجلة بدون تحديد الحد الأدنى والأعلى وحد الطلب',
                'screen_name' => 'بطاقة الصنف والبيانات الأساسية',
                'screen_file' => 'master-data.php / inventory-report.php',
                'category' => 'MASTER',
                'alert_preview' => '⚠️ تنبيه رقابي: صنف مسجل في النظام دون تحديد حدود الأمان المخزني (الحد الأدنى والأعلى وحد الطلب)!',
                'description' => 'يحصر الأصناف التي تفتقر لإعدادات حدود المخزون لإلزام مسؤول المستودع بضبط مستويات التخزين الآمنة.',
                'warn_label' => 'عدد الأصناف التحذيري بدون حدود',
                'crit_label' => 'الحد الحرج للأصناف غير المعرفة',
                'is_enabled' => 1,
                'warning_threshold' => 5,
                'critical_threshold' => 20,
                'unit' => 'صنف',
            ],
            [
                'rule_key' => 'master_duplicate_barcode_name',
                'rule_name' => 'تكرار الباركود أو اسم الصنف التجاري في بطاقات أخرى',
                'screen_name' => 'البيانات الأساسية والباركود',
                'screen_file' => 'master-data.php',
                'category' => 'MASTER',
                'alert_preview' => '🚨 تكرار باركود: هذا الباركود أو الاسم مسجل مسبقاً لصنف آخر ويجب تعديله منعاً للتضارب!',
                'description' => 'منع وتنبيه استخدام نفس الباركود الدولي أو الاسم لأكثر من صنف لتفادي الخلط في الفواتير والجرد.',
                'warn_label' => 'عدد مرات التكرار التحذيرية',
                'crit_label' => 'حد الحظر الفوري التام',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'تكرار',
            ],
            [
                'rule_key' => 'master_cust_no_credit_limit',
                'rule_name' => 'عملاء آجلون مسجلون دون سقف ائتماني أو فترة سماح معتمدة',
                'screen_name' => 'بطاقة العملاء والبيانات الأساسية',
                'screen_file' => 'master-data.php / credit_limits_dashboard.php',
                'category' => 'MASTER',
                'alert_preview' => '⚠️ تنبيه ائتمان: حساب عميل آجل مفتوح دون تحديد سقف مديونية أو فترة سماح معتمدة من الإدارة المالية!',
                'description' => 'ينبه عند إنشاء أو تعديل بطاقة عميل آجل دون اعتماد سقف ائتماني محدد لتفادي فتح مديونيات عشوائية.',
                'warn_label' => 'عدد الحسابات التحذيري',
                'crit_label' => 'الحد الحرج للحسابات المفتوحة',
                'is_enabled' => 1,
                'warning_threshold' => 3,
                'critical_threshold' => 10,
                'unit' => 'عميل',
            ],
            [
                'rule_key' => 'master_missing_tax_id',
                'rule_name' => 'غياب الرقم الضريبي للمؤسسات والشركات التجارية (B2B)',
                'screen_name' => 'بيانات العملاء والموردين الأساسية',
                'screen_file' => 'master-data.php',
                'category' => 'MASTER',
                'alert_preview' => '⚠️ تنبيه ضريبي: عميل/مورد تجاري مسجل دون إدخال الرقم الضريبي المعتمد للفوترة الإلكترونية!',
                'description' => 'يراقب اكتمال البيانات الضريبية للشركات لضمان الامتثال للوائح الفوترة الإلكترونية والضريبة المضافة.',
                'warn_label' => 'عدد السجلات بدون رقم ضريبي',
                'crit_label' => 'الحد الحرج للإلزام الضريبي',
                'is_enabled' => 1,
                'warning_threshold' => 5,
                'critical_threshold' => 15,
                'unit' => 'سجل',
            ],
            [
                'rule_key' => 'master_safe_unassigned_users',
                'rule_name' => 'خزائن أو بنوك غير مخصصة لأمناء عهدة ومستخدمين محددين',
                'screen_name' => 'تعريفات الخزائن والحسابات المصرفية',
                'screen_file' => 'master-data.php / settings.php',
                'category' => 'MASTER',
                'alert_preview' => '🚨 تنبيه أمني: خزينة أو صندوق نقد غير مربوط بمستخدمين محددين ومتاح للصرف من أي مستخدم!',
                'description' => 'يمنع فتح الصرف من الخزائن لغير الأمناء المعينين رسمياً لتحديد المسؤولية المالية بدقة.',
                'warn_label' => 'عدد الخزائن المفتوحة',
                'crit_label' => 'حد الخطر الأمني الحرج',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'خزينة',
            ],
            [
                'rule_key' => 'master_supplier_missing_bank_info',
                'rule_name' => 'بطاقات موردين بدون بيانات حسابات بنكية أو شروط سداد رسمية',
                'screen_name' => 'بطاقة الموردين والبيانات الأساسية',
                'screen_file' => 'master-data.php / purchase.php',
                'category' => 'MASTER',
                'alert_preview' => '⚠️ تنبيه موردين: بطاقة مورد معتمدة دون توثيق حسابه المصرفي أو شروط السداد المعتمدة!',
                'description' => 'يلزم بتسجيل بيانات الحسابات البنكية للموردين قبل اعتمادهم لمنع الأخطاء في التحويلات المالية.',
                'warn_label' => 'عدد الموردين غير الموثقين',
                'crit_label' => 'الحد الحرج للموردين غير المكتملين',
                'is_enabled' => 1,
                'warning_threshold' => 3,
                'critical_threshold' => 10,
                'unit' => 'مورد',
            ],
            [
                'rule_key' => 'master_items_missing_categories_units',
                'rule_name' => 'أصناف مسجلة بدون تصنيف رئيسي أو بدون وحدات قياس معتمدة',
                'screen_name' => 'البيانات الأساسية وشجرة الأصناف',
                'screen_file' => 'master-data.php',
                'category' => 'MASTER',
                'alert_preview' => '⚠️ تنبيه شجرة الأصناف: أصناف مسجلة بدون ربطها بمجموعات تصنيف أو بدون تحديد وحدة القياس!',
                'description' => 'يراقب اكتمال تصنيف الأصناف لضمان دقة التقارير التجميعية والمخزنية.',
                'warn_label' => 'عدد الأصناف غير المصنفة',
                'crit_label' => 'الحد الحرج للأصناف التائهة',
                'is_enabled' => 1,
                'warning_threshold' => 5,
                'critical_threshold' => 20,
                'unit' => 'صنف',
            ],
            [
                'rule_key' => 'inv_ai_anomaly_fast_surge',
                'rule_name' => 'سحب وسرعة دوران فجائية غير معتادة على الصنف (سحب مريب)',
                'screen_name' => 'المخزون الذكي وتحليلات حركة الأصناف',
                'screen_file' => 'smart_inventory_report.php / inventory-report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '🚀 تنبيه ذكي: صنف يشهد سحباً فجائياً متسارعاً غير معتاد! يرجى مراجعة صحة التسعير وأمر التوريد.',
                'description' => 'خوارزمية ذكية ترصد الأصناف التي تشهد قفزة غير مبررة في المبيعات لاكتشاف أخطاء التسعير أو طلبات التوريد الاستباقية.',
                'warn_label' => 'نسبة القفزة التحذيرية في السحب',
                'crit_label' => 'نسبة القفزة الحرجة للمراجعة العاجلة',
                'is_enabled' => 1,
                'warning_threshold' => 150,
                'critical_threshold' => 300,
                'unit' => '%',
            ],
            [
                'rule_key' => 'inv_ai_deadstock_capital_freeze',
                'rule_name' => 'ركود البضائع وتجميد رأس المال في المخزن (Deadstock Capital)',
                'screen_name' => 'المخزون الذكي وتحليل رأس المال المجمد',
                'screen_file' => 'smart_inventory_report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '⚠️ تنبيه سيولة وركود: بضائع راكدة تجمد رأس مال في المخزن دون حركة بيع وتتطلب تسييلاً عاجلاً!',
                'description' => 'يحسب القيمة المالية المجمدة في الأصناف التي لم تتحرك لأكثر من الفترة المحددة ويقترح عروض ترويجية لتصريفها.',
                'warn_label' => 'أيام الركود التحذيرية',
                'crit_label' => 'أيام الركود الحرجة للتسييل',
                'is_enabled' => 1,
                'warning_threshold' => 60,
                'critical_threshold' => 120,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'inv_low_stock',
                'rule_name' => 'الحد الأدنى للأصناف ونقطة إعادة الطلب (Reorder Point)',
                'screen_name' => 'تقرير وإدارة المخزون والمستودعات',
                'screen_file' => 'inventory-report.php / smart_inventory_report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '⚠️ تنبيه مخزني: رصيد الصنف وصل إلى حد الطلب الأدنى ويجب بدء إجراءات التوريد!',
                'description' => 'إشعار مبكر ومستمر للأصناف التي اقترب رصيدها من النفاد لإصدار طلبات شراء قبل توقف المبيعات.',
                'warn_label' => 'الحد الأدنى الآمن للطلب',
                'crit_label' => 'الحد الأدنى الحرج وشيك النفاد',
                'is_enabled' => 1,
                'warning_threshold' => 10,
                'critical_threshold' => 5,
                'unit' => 'كمية',
            ],
            [
                'rule_key' => 'inv_critical_zero_stock',
                'rule_name' => 'النفاد التام لرصيد الصنف بالمستودع (Zero Stock)',
                'screen_name' => 'حركة المخزون والعنابر',
                'screen_file' => 'inventory-report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '🚨 إنذار نفاد كامل: رصيد الصنف أصبح صفراً (0 وحدة) في جميع العنابر والمستودعات!',
                'description' => 'إنذار حرج يعلن نفاد الصنف تماماً لمنع ضياع فرص البيع وتوجيه مسؤولي التوريد بسرعة تأمينه.',
                'warn_label' => 'حد الخطر الوشيك للكمية',
                'crit_label' => 'حد النفاد التام الحرج (صفر)',
                'is_enabled' => 1,
                'warning_threshold' => 3,
                'critical_threshold' => 0,
                'unit' => 'كمية',
            ],
            [
                'rule_key' => 'inv_overstock_capacity',
                'rule_name' => 'تجاوز الحد الأعلى للمخزون وسعة التخزين (Max Overstock)',
                'screen_name' => 'المخزون الذكي ومراقبة السعة',
                'screen_file' => 'smart_inventory_report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '⚠️ تنبيه فائض مخزني: كمية الصنف تجاوزت السقف الأعلى للتخزين وتتسبب في تجميد السيولة!',
                'description' => 'ينبه عند تكدس كميات كبيرة من الصنف تفوق الطاقة الاستيعابية للتخزين أو تؤدي لتجميد السيولة النقدية.',
                'warn_label' => 'الحد الأعلى لسعة التخزين',
                'crit_label' => 'الحد الأقصى الحرج للتكدس',
                'is_enabled' => 1,
                'warning_threshold' => 300,
                'critical_threshold' => 500,
                'unit' => 'وحدة',
            ],
            [
                'rule_key' => 'inv_drop_in_turnover',
                'rule_name' => 'انخفاض حاد في معدل دوران وسحب الصنف الرئيسي',
                'screen_name' => 'تحليلات دوران المخزون والربحية',
                'screen_file' => 'inventory-report.php / smart_inventory_report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '⚠️ تنبيه مبيعات: انخفاض حاد في سحب صنف رئيسي مقارنة بالأشهر السابقة يستوجب مراجعة المنافسين!',
                'description' => 'يرصد هبوط حركة سحب الأصناف الاستراتيجية الأكثر مبيعاً لمراجعة الأسعار والتسويق.',
                'warn_label' => 'نسبة الهبوط التحذيرية في السحب',
                'crit_label' => 'نسبة الهبوط الحرجة في المبيعات',
                'is_enabled' => 1,
                'warning_threshold' => 30,
                'critical_threshold' => 60,
                'unit' => '%',
            ],
            [
                'rule_key' => 'inv_slow_moving',
                'rule_name' => 'أصناف بطيئة الحركة وضعيفة السحب التجاري',
                'screen_name' => 'تحليل المخزون ومعدل الدوران',
                'screen_file' => 'smart_inventory_report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '⚠️ تنبيه بطء دوران: معدل سحب الصنف ضعيف جداً ويتطلب عروض ترويجية أو مراجعة التسعير!',
                'description' => 'ينبه بالأصناف التي انخفض معدل دورانها التجاري لمراجعة تسعيرها وتنشيط مبيعاتها.',
                'warn_label' => 'أيام ضعف السحب التحذيرية',
                'crit_label' => 'أيام الجمود التجاري الحرجة',
                'is_enabled' => 1,
                'warning_threshold' => 45,
                'critical_threshold' => 90,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'inv_expiring_soon',
                'rule_name' => 'قرب انتهاء تاريخ الصلاحية للأصناف المخزنة',
                'screen_name' => 'إدارة تواريخ الصلاحية والمخازن',
                'screen_file' => 'inventory-report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '🚨 إنذار صلاحية: أصناف تقترب فترة صلاحيتها من الانتهاء ويجب إعادتها للمورد أو تصريفها!',
                'description' => 'متابعة دورية لتفادي تلف المنتجات ذات الصلاحية بإنذار مبكر قبل تاريخ الانتهاء بمدة كافية.',
                'warn_label' => 'أيام الصلاحية التحذيرية المتبقية',
                'crit_label' => 'أيام الصلاحية الحرجة للوقف',
                'is_enabled' => 1,
                'warning_threshold' => 60,
                'critical_threshold' => 30,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'inv_stocktake_variance',
                'rule_name' => 'وجود فروقات وعجز بين الجرد الفعلي والدفتري',
                'screen_name' => 'تسويات وجرد المخازن السنوية والدورية',
                'screen_file' => 'inventory-report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '🚨 تنبيه جرد: تباين غير مطابق بين الجرد الفعلي على الرفوف والرصيد الدفتري المسجل!',
                'description' => 'يكشف التباين والعجز بين كميات الجرد الفعلي بالمخازن والرصيد المحاسبي بالنظام لاتخاذ إجراء فوري.',
                'warn_label' => 'نسبة التباين التحذيرية المقبولة',
                'crit_label' => 'نسبة العجز الحرجة للتحقيق',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 5,
                'unit' => '%',
            ],
            [
                'rule_key' => 'inv_negative_stock_balance',
                'rule_name' => 'وجود أرصدة كميات سالبة في أي عنبر أو مستودع',
                'screen_name' => 'حركة المخزون وتقارير العنابر',
                'screen_file' => 'inventory-report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '🚨 خطر مخزني: رصد كميات سالبة في المستودع تتطلب تسوية جردية فورية لمنع تشويه التكلفة!',
                'description' => 'يكشف أي صنف أصبح رصيده سالباً نتيجة عمليات صرف سابقة دون تسجيل فواتير الشراء المقابلة.',
                'warn_label' => 'الرصيد السالب التحذيري',
                'crit_label' => 'الحد الحرج للإيقاف',
                'is_enabled' => 1,
                'warning_threshold' => 0,
                'critical_threshold' => 0,
                'unit' => 'وحدة',
            ],
            [
                'rule_key' => 'inv_damaged_items_threshold',
                'rule_name' => 'ارتفاع نسبة التوالف والهالك المخزني عن الحد المسموح',
                'screen_name' => 'محاضر التوالف والهالك بالمستودع',
                'screen_file' => 'inventory-report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '⚠️ تنبيه توالف: نسبة البضائع التالفة والهالكة في المخزن تجاوزت النسبة المعيارية المعتمدة!',
                'description' => 'يراقب محاضر الهالك والتوالف وينبه عند تجاوزها نسبة الفاقد الطبيعي المعتمدة للنشاط.',
                'warn_label' => 'نسبة التوالف التحذيرية',
                'crit_label' => 'نسبة التوالف الحرجة للتحقيق',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 3,
                'unit' => '%',
            ],
            [
                'rule_key' => 'inv_unsettled_transfer_vouchers',
                'rule_name' => 'سندات مناقلة بضاعة بين المخازن معلقة دون تأكيد الاستلام',
                'screen_name' => 'المناقلات والتحويلات بين الفروع والمخازن',
                'screen_file' => 'inventory-report.php / master-data.php',
                'category' => 'INVENTORY',
                'alert_preview' => '⚠️ تنبيه مناقلة: بضائع تم تحويلها بين المستودعات ولم يتم تأكيد استلامها في المستودع المستلم!',
                'description' => 'يراقب البضائع في الطريق بين الفروع والمستودعات لمنع ضياعها أو تأخر إثباتها دفترياً.',
                'warn_label' => 'أيام التعليق التحذيرية في الطريق',
                'crit_label' => 'أيام التعليق الحرجة للتحقيق',
                'is_enabled' => 1,
                'warning_threshold' => 2,
                'critical_threshold' => 5,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'inv_min_profit_margin_breach',
                'rule_name' => 'انخفاض متوسط هامش ربح الصنف عن النسبة المستهدفة',
                'screen_name' => 'تقارير ربحية الأصناف',
                'screen_file' => 'smart_inventory_report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '⚠️ تنبيه ربحية: متوسط هامش الربح المحقق على الصنف أقل من النسبة المستهدفة للنشاط!',
                'description' => 'يحسب ربحية مبيعات كل صنف وينبه عند تدني هامش ربحه الفعلي عن المستهدف.',
                'warn_label' => 'أدنى هامش ربح مقبول',
                'crit_label' => 'هامش الربح الحرج الخاسر',
                'is_enabled' => 1,
                'warning_threshold' => 10,
                'critical_threshold' => 3,
                'unit' => '%',
            ],
            [
                'rule_key' => 'inv_unmoved_seasonal_stock',
                'rule_name' => 'بضائع موسمية لم يتم تصريفها مع قرب انتهاء موسمها',
                'screen_name' => 'المخزون الموسمي والتحليلات',
                'screen_file' => 'smart_inventory_report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '⚠️ تنبيه موسمي: مخزون بضائع موسمية متبقٍ بكميات كبيرة مع اقتراب نهاية الموسم التجاري!',
                'description' => 'تنبيه استباقي لتصريف البضائع الموسمية بخصومات ترويجية قبل انتهاء موسم رواجها.',
                'warn_label' => 'أيام التنبيه قبل نهاية الموسم',
                'crit_label' => 'أيام الخطر الحرج للتكدس الموسمي',
                'is_enabled' => 1,
                'warning_threshold' => 30,
                'critical_threshold' => 15,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'inv_high_shrinkage_anomaly',
                'rule_name' => 'اكتشاف عجز وفاقد مخزني متكرر ومريب في صنف معين',
                'screen_name' => 'تحليلات أمن المستودعات والفاقد',
                'screen_file' => 'inventory-report.php',
                'category' => 'INVENTORY',
                'alert_preview' => '🚨 إنذار فاقد متكرر: تكرار تسجيل عجز في نفس الصنف خلال فترات جرد متقاربة يستوجب التحقيق الأمني!',
                'description' => 'خوارزمية ترصد تكرار العجز في أصناف غالية الثمن وصغيرة الحجم لاكتشاف السرقات الممنهجة.',
                'warn_label' => 'مرات تكرار العجز التحذيري',
                'crit_label' => 'حد الخطر الأمني للتحقيق الفوري',
                'is_enabled' => 1,
                'warning_threshold' => 2,
                'critical_threshold' => 3,
                'unit' => 'مرات',
            ],
            [
                'rule_key' => 'sales_below_cost',
                'rule_name' => 'البيع بأقل من سعر التكلفة المرجحة أو سعر الشراء (WAC)',
                'screen_name' => 'شاشة المبيعات المباشرة وفواتير البيع',
                'screen_file' => 'direct-sales.php / sales-invoice.php',
                'category' => 'SALES',
                'alert_preview' => '⚠️ تنبيه رقابي في شاشة المبيعات: سعر بيع الصنف أقل من سعر التكلفة/الشراء المعتمد!',
                'description' => 'يراقب سعر البيع المدخل في الفاتورة لحظياً، وإذا كان أقل من متوسط تكلفة الصنف يظهر تنبيه فوري لمنع الخسائر.',
                'warn_label' => 'الحد الأدنى المسموح للتكلفة',
                'crit_label' => 'حد الخسارة الحرج للعمليات',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 3,
                'unit' => 'عملية',
            ],
            [
                'rule_key' => 'sales_price_override',
                'rule_name' => 'تعديل وتغيير سعر البيع المسجل للصنف يدوياً بالفاتورة',
                'screen_name' => 'شاشات المبيعات والكاشير ونقاط البيع',
                'screen_file' => 'direct-sales.php / sales-invoice.php',
                'category' => 'SALES',
                'alert_preview' => '⚠️ تنبيه تسعير: تم تعديل السعر الافتراضي المعتمد للصنف يدوياً أثناء إصدار الفاتورة!',
                'description' => 'يراقب أي تغيير يدوي يقوم به البائع أو الكاشير على السعر الرسمي للصنف المحدد في قائمة الأسعار.',
                'warn_label' => 'نسبة التغيير التحذيرية المسموحة',
                'crit_label' => 'نسبة التغيير الحرجة للإيقاف',
                'is_enabled' => 1,
                'warning_threshold' => 5,
                'critical_threshold' => 15,
                'unit' => '%',
            ],
            [
                'rule_key' => 'sales_below_wholesale',
                'rule_name' => 'البيع بأقل من سعر الجملة المعتمد للكميات الكبيرة',
                'screen_name' => 'المبيعات المباشرة وفواتير الجملة',
                'screen_file' => 'sales-invoice.php / reserved-sales.php',
                'category' => 'SALES',
                'alert_preview' => '⚠️ تنبيه جملة: السعر المدخل يقل عن الحد الأدنى لسعر بيع الجملة المعتمد للكمية المطلوبة!',
                'description' => 'ينبه عند بيع كميات تجارية كبيرة بسعر يقل عن تسعيرة الجملة الرسمية لحماية هوامش الأرباح.',
                'warn_label' => 'الكمية الدنيا لاعتبارها جملة',
                'crit_label' => 'الحد الحرج للخصم من سعر الجملة',
                'is_enabled' => 1,
                'warning_threshold' => 50,
                'critical_threshold' => 5,
                'unit' => 'قطعة',
            ],
            [
                'rule_key' => 'sales_qty_exceeds_stock',
                'rule_name' => 'البيع بكمية تتجاوز الرصيد المتوفر بالمستودع',
                'screen_name' => 'شاشة المبيعات المباشرة ونقاط البيع POS',
                'screen_file' => 'direct-sales.php / sales-invoice.php',
                'category' => 'SALES',
                'alert_preview' => '⚠️ تنبيه مخزني في شاشة المبيعات: الكمية المدخلة تتجاوز الرصيد المتوفر فعلياً بالمستودع!',
                'description' => 'يقارن الكمية المطلوبة بالرصيد الفعلي المتوفر على الرفوف والعنابر وينبه البائع فوراً قبل حفظ الفاتورة لمنع العجز.',
                'warn_label' => 'حد العجز التحذيري المسموح',
                'crit_label' => 'حد العجز الحرج للإيقاف',
                'is_enabled' => 1,
                'warning_threshold' => 0,
                'critical_threshold' => 0,
                'unit' => 'وحدة',
            ],
            [
                'rule_key' => 'sales_negative_stock',
                'rule_name' => 'إصدار فاتورة بيع برصيد مخزني سالب',
                'screen_name' => 'شاشات المبيعات وفواتير الكاشير',
                'screen_file' => 'direct-sales.php / reserved-sales.php',
                'category' => 'SALES',
                'alert_preview' => '🚨 خطر مخزني حرج: رصيد الصنف صفر أو سالب بالمستودع ويُمنع البيع منعاً لتشويه التكلفة!',
                'description' => 'يمنع بيع أي صنف رصيده صفر أو أقل من الصفر لمنع حدوث أرصدة سالبة وتشويه حساب تكلفة المبيعات في القوائم المالية.',
                'warn_label' => 'الرصيد السالب التحذيري',
                'crit_label' => 'حد الإيقاف التام للبيع',
                'is_enabled' => 1,
                'warning_threshold' => 0,
                'critical_threshold' => 0,
                'unit' => 'وحدة',
            ],
            [
                'rule_key' => 'sales_credit_limit_exceeded',
                'rule_name' => 'تجاوز الحد والسقف الائتماني للعميل الآجل',
                'screen_name' => 'المبيعات الآجلة والعقود والفوترة',
                'screen_file' => 'direct-sales.php / sales-invoice.php',
                'category' => 'SALES',
                'alert_preview' => '🚨 تنبيه ائتماني في شاشة المبيعات: العميل تجاوز السقف الائتماني المسموح به للمديونية!',
                'description' => 'يحسب إجمالي مديونية العميل مضافاً إليها مبلغ الفاتورة الحالية، وينبه إذا تجاوز سقف الائتمان المعتمد بحسابه.',
                'warn_label' => 'نسبة استهلاك الائتمان التحذيرية',
                'crit_label' => 'نسبة الإيقاف التام للبيع الآجل',
                'is_enabled' => 1,
                'warning_threshold' => 80,
                'critical_threshold' => 100,
                'unit' => '%',
            ],
            [
                'rule_key' => 'sales_overdue_debt_block',
                'rule_name' => 'حظر البيع للعملاء الذين لديهم فواتير سابقة متأخرة',
                'screen_name' => 'شاشة المبيعات المباشرة',
                'screen_file' => 'direct-sales.php',
                'category' => 'SALES',
                'alert_preview' => '⚠️ تنبيه تحصيل: العميل لديه فواتير آجلة سابقة تجاوزت فترة السماح ولم يتم سدادها!',
                'description' => 'يكشف فواتير العميل السابقة غير المسددة، وينبه إذا تجاوزت تاريخ الاستحقاق بأكثر من فترة السماح المحددة.',
                'warn_label' => 'أيام التأخر التحذيرية المسموحة',
                'crit_label' => 'أيام التأخر الحرجة لإيقاف العميل',
                'is_enabled' => 1,
                'warning_threshold' => 30,
                'critical_threshold' => 60,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'sales_discount_limit_breach',
                'rule_name' => 'تجاوز نسبة الخصم التجاري المسموحة للبائع',
                'screen_name' => 'شاشات المبيعات وفواتير الكاشير',
                'screen_file' => 'direct-sales.php / sales-invoice.php',
                'category' => 'SALES',
                'alert_preview' => '⚠️ تنبيه الصلاحيات: نسبة الخصم الممنوحة تتجاوز الحد الأقصى المسموح لموظف المبيعات!',
                'description' => 'يراقب نسبة الخصم المدخلة على الفاتورة، وينبه عند تجاوزها الصلاحية المحددة للبائع دون إذن الإدارة.',
                'warn_label' => 'الحد الأقصى للخصم التحذيري',
                'crit_label' => 'سقف الخصم الحرج الممنوع',
                'is_enabled' => 1,
                'warning_threshold' => 5,
                'critical_threshold' => 10,
                'unit' => '%',
            ],
            [
                'rule_key' => 'sales_missing_rep',
                'rule_name' => 'إصدار فاتورة بيع دون تحديد مندوب المبيعات أو البائع',
                'screen_name' => 'شاشات المبيعات وإصدار الفواتير',
                'screen_file' => 'direct-sales.php / sales-invoice.php',
                'category' => 'SALES',
                'alert_preview' => '⚠️ تنبيه إداري: لم يتم تحديد مندوب المبيعات أو البائع المسؤول عن الفاتورة لاحتساب العمولات!',
                'description' => 'ينبه بضرورة ربط كل عملية بيع بمندوب أو بائع لضمان صحة تقارير الأداء وحساب العمولات بدقة.',
                'warn_label' => 'عدد الفواتير غير المربوطة التحذيري',
                'crit_label' => 'حد الإلزام الفوري',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'فاتورة',
            ],
            [
                'rule_key' => 'sales_margin_danger',
                'rule_name' => 'تدني هامش الربح الإجمالي للفاتورة عن الحد الآمن',
                'screen_name' => 'المبيعات والفوترة المتقدمة',
                'screen_file' => 'reserved-sales.php / sales-invoice.php',
                'category' => 'SALES',
                'alert_preview' => '⚠️ تنبيه الربحية: هامش ربح الفاتورة الإجمالي متدنٍ جداً ويقترب من نقطة التعادل/الخسارة!',
                'description' => 'يحسب نسبة الربح الصافي للفاتورة ككل وينبه إذا كانت أقل من النسبة الآمنة للنشاط التجاري.',
                'warn_label' => 'أدنى نسبة ربح مقبولة',
                'crit_label' => 'نسبة الربح الحرجة الخاسرة',
                'is_enabled' => 1,
                'warning_threshold' => 5,
                'critical_threshold' => 2,
                'unit' => '%',
            ],
            [
                'rule_key' => 'sales_no_sale_drawer_open',
                'rule_name' => 'فتح درج الكاشير يدوياً بدون تسجيل عملية بيع (No-Sale Drawer Kick)',
                'screen_name' => 'نقاط البيع والكاشير والدرج',
                'screen_file' => 'sales-invoice.php / direct-sales.php',
                'category' => 'SALES',
                'alert_preview' => '🚨 إنذار كاشير: تم فتح درج النقدية يدوياً بدون تسجيل فاتورة بيع ويستوجب المراقبة!',
                'description' => 'يرصد عدد مرات فتح درج النقدية بدون حفظ فاتورة لكشف ثغرات اختلاس النقد في نقاط البيع.',
                'warn_label' => 'مرات فتح الدرج التحذيرية بدون بيع',
                'crit_label' => 'الحد الحرج لفتح الدرج المشبوه',
                'is_enabled' => 1,
                'warning_threshold' => 2,
                'critical_threshold' => 5,
                'unit' => 'مرات',
            ],
            [
                'rule_key' => 'sales_high_line_void_ratio',
                'rule_name' => 'تكرار إلغاء وحذف أسطر من الفاتورة قبل حفظها (Line Voids)',
                'screen_name' => 'شاشات الكاشير وإدخال الفواتير',
                'screen_file' => 'direct-sales.php / sales-invoice.php',
                'category' => 'SALES',
                'alert_preview' => '⚠️ تنبيه تدقيق: تكرار حذف أصناف من الفاتورة بعد مسحها بالباركود يستوجب مراجعة الكاشير!',
                'description' => 'يكشف مسح السلع واستلام النقد من العميل ثم حذف السلعة قبل الضغط على حفظ.',
                'warn_label' => 'نسبة حذف الأسطر التحذيرية',
                'crit_label' => 'نسبة الحذف الحرجة للتحقيق',
                'is_enabled' => 1,
                'warning_threshold' => 10,
                'critical_threshold' => 25,
                'unit' => '%',
            ],
            [
                'rule_key' => 'sales_excessive_cash_refunds',
                'rule_name' => 'ارتفاع غير طبيعي في المرتجعات النقدية لنفس الكاشير في يوم واحد',
                'screen_name' => 'مرتجعات المبيعات والكاشير',
                'screen_file' => 'sales-invoice.php / direct-sales.php',
                'category' => 'SALES',
                'alert_preview' => '🚨 تنبيه احتيال: كاشير سجل مبالغ مرتجعات نقدية مرتفعة جداً بشكل استثنائي خلال اليوم!',
                'description' => 'رصد المرتجعات النقدية الوهمية التي يجريها الكاشير لسحب المبالغ نقداً من الصندوق.',
                'warn_label' => 'مبلغ المرتجع التحذيري بالوردية',
                'crit_label' => 'مبلغ المرتجع الحرج للتحقيق',
                'is_enabled' => 1,
                'warning_threshold' => 20000,
                'critical_threshold' => 50000,
                'unit' => 'SDG',
            ],
            [
                'rule_key' => 'sales_aml_large_cash_limit',
                'rule_name' => 'مبيعات نقدية مباشرة بمبالغ ضخمة تتجاوز سقف الامتثال المالي (AML)',
                'screen_name' => 'المبيعات النقدية والفوترة الكبرى',
                'screen_file' => 'sales-invoice.php / single-cash-receipt.php',
                'category' => 'SALES',
                'alert_preview' => '⚠️ تنبيه امتثال مالي: فاتورة بيع نقدي بمبلغ ضخم جداً يستوجب التحصيل عبر تحويل أو شيك بنكي!',
                'description' => 'يراقب الالتزام بسقف التحصيل النقدي والامتثال للوائح غسيل الأموال وضبط السيولة.',
                'warn_label' => 'الحد التحذيري للبيع النقدي',
                'crit_label' => 'الحد الأقصى الحرج للإلزام المصرفي',
                'is_enabled' => 1,
                'warning_threshold' => 1000000,
                'critical_threshold' => 3000000,
                'unit' => 'SDG',
            ],
            [
                'rule_key' => 'sales_rapid_duplicate_invoice',
                'rule_name' => 'تكرار إصدار فواتير متطابقة لنفس العميل خلال دقائق معدودة',
                'screen_name' => 'شاشات الفوترة والمبيعات السريعة',
                'screen_file' => 'direct-sales.php / sales-invoice.php',
                'category' => 'SALES',
                'alert_preview' => '⚠️ تنبيه تكرار: تم إصدار فاتورتين بنفس القيمة والأصناف لنفس العميل في وقت متقارب جداً!',
                'description' => 'يكشف تكرار إصدار الفاتورة مرتين بالخطأ أو التكرار المريب لنفس المعاملة.',
                'warn_label' => 'الفارق الزمني التحذيري للتكرار',
                'crit_label' => 'الفارق الزمني الحرج للتحقيق',
                'is_enabled' => 1,
                'warning_threshold' => 5,
                'critical_threshold' => 2,
                'unit' => 'دقائق',
            ],
            [
                'rule_key' => 'pur_price_hike_alert',
                'rule_name' => 'ارتفاع سعر الشراء عن آخر توريد مسجل من المورد أو المصنع',
                'screen_name' => 'شاشة المشتريات وفواتير التوريد والمصانع',
                'screen_file' => 'purchase.php / purchase-receipt.php',
                'category' => 'PURCHASE',
                'alert_preview' => '⚠️ تنبيه تكلفة: سعر شراء الصنف في هذه الفاتورة أعلى من آخر سعر شراء سابق مسجل بالنظام!',
                'description' => 'يقارن سعر الشراء المدخل بآخر سعر شراء مسجل لنفس الصنف وينبه الإدارة بنسبة الزيادة السعرية.',
                'warn_label' => 'نسبة الزيادة السعرية التحذيرية',
                'crit_label' => 'نسبة الزيادة الحرجة غير المقبولة',
                'is_enabled' => 1,
                'warning_threshold' => 5,
                'critical_threshold' => 15,
                'unit' => '%',
            ],
            [
                'rule_key' => 'pur_order_qty_mismatch',
                'rule_name' => 'فروقات الكميات المستلمة بين أمر الشراء وفاتورة التوريد',
                'screen_name' => 'استلام البضائع وأوامر الشراء',
                'screen_file' => 'purchase-receipt.php / purchase.php',
                'category' => 'PURCHASE',
                'alert_preview' => '⚠️ تنبيه استلام: الكمية المستلمة في فاتورة الشراء تختلف عن الكمية المتفق عليها بأمر الشراء!',
                'description' => 'يكشف أي تباين بالزيادة أو النقصان بين الكميات المعتمدة بأمر الشراء والكمية الفعلية الموردة.',
                'warn_label' => 'نسبة التباين التحذيرية المسموحة',
                'crit_label' => 'نسبة التباين الحرجة للإيقاف',
                'is_enabled' => 1,
                'warning_threshold' => 2,
                'critical_threshold' => 10,
                'unit' => '%',
            ],
            [
                'rule_key' => 'supply_supplier_delay',
                'rule_name' => 'تأخر استلام طلبيات الشراء من الموردين والمصانع عن موعدها',
                'screen_name' => 'المشتريات ومتابعة أوامر التوريد',
                'screen_file' => 'purchase.php / purchase-receipt.php',
                'category' => 'PURCHASE',
                'alert_preview' => '⚠️ تنبيه توريد: أمر الشراء تجاوز فترة التوريد المتوقعة دون وصول البضاعة من المصنع!',
                'description' => 'مراقبة أوامر الشراء المعلقة التي تجاوزت موعد التسليم المحدد ($Lead Time$) دون توريد.',
                'warn_label' => 'أيام التأخر التحذيرية',
                'crit_label' => 'أيام التأخر الحرجة للمورد',
                'is_enabled' => 1,
                'warning_threshold' => 7,
                'critical_threshold' => 14,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'pur_unsettled_advances',
                'rule_name' => 'دفعات نقدية مقدمة للموردين معلقة لفترة طويلة دون استلام بضاعة',
                'screen_name' => 'حسابات الموردين والدفعات المقدمة',
                'screen_file' => 'purchase.php / single-cash-payment.php',
                'category' => 'PURCHASE',
                'alert_preview' => '⚠️ تنبيه مالي: توجد مبالغ مدفوعة مقدماً لموردين تجاوزت المدة المتفق عليها دون توريد بضاعة!',
                'description' => 'يراقب الدفعات النقدية المقدمة للمصانع والموردين وينبه إذا تأخر توريد البضاعة المقابلة لها.',
                'warn_label' => 'أيام التعليق التحذيرية',
                'crit_label' => 'أيام التعليق الحرجة للمطالبة',
                'is_enabled' => 1,
                'warning_threshold' => 15,
                'critical_threshold' => 30,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'pur_monthly_budget_cap',
                'rule_name' => 'تجاوز سقف الموازنة التقديرية الشهرية لمشتريات المنشأة',
                'screen_name' => 'الموازنات التقديرية والمشتريات',
                'screen_file' => 'purchase.php / cashflow_modern.php',
                'category' => 'PURCHASE',
                'alert_preview' => '⚠️ تنبيه موازنة: إجمالي فواتير المشتريات لهذا الشهر اقترب من تجاوز سقف الموازنة المعتمد!',
                'description' => 'يحسب تراكم مشتريات الشهر وينبه الإدارة عند الوصول إلى السقف المالي المحدد للمشتريات.',
                'warn_label' => 'نسبة استهلاك الموازنة التحذيرية',
                'crit_label' => 'نسبة تجاوز الموازنة الحرجة',
                'is_enabled' => 1,
                'warning_threshold' => 85,
                'critical_threshold' => 100,
                'unit' => '%',
            ],
            [
                'rule_key' => 'supplier_overdue_balance',
                'rule_name' => 'مستحقات متأخرة لمورد تجاوزت تاريخ الاستحقاق المعتمد',
                'screen_name' => 'حسابات الموردين والمشتريات والمصانع',
                'screen_file' => 'purchase.php / master-data.php',
                'category' => 'PURCHASE',
                'alert_preview' => '⚠️ تنبيه موردين: مستحقات متأخرة لمورد تجاوزت تاريخ السداد المعتمد وتستوجب الصرف!',
                'description' => 'تنبيه بالأرصدة الدائنة للموردين التي تجاوزت فترة السداد المتفق عليها لتفادي وقف التوريد والمصانع.',
                'warn_label' => 'أيام التأخر التحذيرية للسداد',
                'crit_label' => 'أيام التأخر الحرجة لوقف التوريد',
                'is_enabled' => 1,
                'warning_threshold' => 30,
                'critical_threshold' => 60,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'pur_three_way_matching_mismatch',
                'rule_name' => 'عدم مطابقة الفاتورة الثلاثية 3-Way Matching (أمر الشراء vs الاستلام vs الفاتورة)',
                'screen_name' => 'المطابقة الثلاثية ومراجعة المشتريات',
                'screen_file' => 'purchase.php / purchase-receipt.php',
                'category' => 'PURCHASE',
                'alert_preview' => '🚨 تنبيه تدقيق: تباين بين أمر الشراء المعتمد وإذن استلام المخزن الفعلي وفاتورة المورد!',
                'description' => 'أقوى قاعدة رقابية عالمية تفحص السعر والكمية بين مستندات الشراء الثلاثة قبل صرف المستحقات.',
                'warn_label' => 'نسبة التباين التحذيرية المسموحة',
                'crit_label' => 'حد الرفض التام للصرف',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 5,
                'unit' => '%',
            ],
            [
                'rule_key' => 'pur_unvetted_new_vendor',
                'rule_name' => 'إصدار فاتورة شراء لمورد جديد غير معتمد من إدارة المشتريات',
                'screen_name' => 'المشتريات وإدارة الموردين الجدد',
                'screen_file' => 'purchase.php / master-data.php',
                'category' => 'PURCHASE',
                'alert_preview' => '⚠️ تنبيه رقابي: محاولة الشراء من مورد جديد لم يتم اعتماده وتوثيق سجله رسمياً بالنظام!',
                'description' => 'يلزم باعتماد الموردين الجدد من الإدارة قبل تسجيل عمليات شراء منهم لمنع المشتريات الوهمية.',
                'warn_label' => 'عدد الفواتير التحذيري',
                'crit_label' => 'حد الإلزام باعتماد المورد',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'فاتورة',
            ],
            [
                'rule_key' => 'pur_single_vendor_monopoly',
                'rule_name' => 'تركز مشتريات صنف معين على مورد واحد دون عروض أسعار منافسة',
                'screen_name' => 'تحليلات المشتريات والمناقصات',
                'screen_file' => 'purchase.php / smart_inventory_report.php',
                'category' => 'PURCHASE',
                'alert_preview' => '⚠️ تنبيه تركز توريد: أكثر من 80% من مشتريات الصنف محتكرة لدى مورد واحد دون مقارنة أسعار!',
                'description' => 'ينبه الإدارة بضرورة استدراج عروض أسعار بديلة لكسر الاحتكار والحصول على أفضل أسعار.',
                'warn_label' => 'نسبة تركز التوريد التحذيرية',
                'crit_label' => 'نسبة الاحتكار الحرجة للمورد',
                'is_enabled' => 1,
                'warning_threshold' => 75,
                'critical_threshold' => 90,
                'unit' => '%',
            ],
            [
                'rule_key' => 'fin_negative_cash_balance',
                'rule_name' => 'الرصيد السالب للخزائن والصناديق والحسابات البنكية',
                'screen_name' => 'سندات الصرف الفردية والمتعددة والخزينة',
                'screen_file' => 'single-cash-payment.php / multi-cash-payment.php',
                'category' => 'FINANCE',
                'alert_preview' => '🚨 عجز نقدي حرج: رصيد الخزينة/الحساب البنكي أصبح سالباً ويُمنع صرف السند!',
                'description' => 'إنذار فوري لمنع صرف مبالغ تتسبب في جعل رصيد الخزينة أو الحساب البنكي سالباً.',
                'warn_label' => 'الرصيد التحذيري الأدنى',
                'crit_label' => 'حد العجز الحرج للإيقاف',
                'is_enabled' => 1,
                'warning_threshold' => 0,
                'critical_threshold' => 0,
                'unit' => 'SDG',
            ],
            [
                'rule_key' => 'fin_cashier_shift_variance',
                'rule_name' => 'فروقات وعجز إغلاق وردية الكاشير وجرد الصندوق (Z-Report)',
                'screen_name' => 'إغلاق الوردية وجرد الصناديق اليومي',
                'screen_file' => 'vouchers-hub.php / single-cash-payment.php',
                'category' => 'FINANCE',
                'alert_preview' => '⚠️ تنبيه عجز صندوق: وجود فرق مالي بين النقد الفعلي بالدرج وإجمالي مبيعات الوردية المسجلة!',
                'description' => 'يكشف العجز أو الزيادة النقدية عند تسليم وردية الكاشير ومطابقة النقدية مع تقرير الـ Z-Report.',
                'warn_label' => 'مبلغ الفارق التحذيري المسموح',
                'crit_label' => 'حد العجز الحرج للتحقيق الفوري',
                'is_enabled' => 1,
                'warning_threshold' => 100,
                'critical_threshold' => 1000,
                'unit' => 'SDG',
            ],
            [
                'rule_key' => 'fin_missing_voucher_attachment',
                'rule_name' => 'سندات صرف مالي بدون إرفاق مستند أو صورة فاتورة المصروف',
                'screen_name' => 'سندات الصرف المالي والعهدة',
                'screen_file' => 'single-cash-payment.php / multi-cash-payment.php',
                'category' => 'FINANCE',
                'alert_preview' => '⚠️ تنبيه تدقيق: سند الصرف تم حفظه دون إرفاق المستند المؤيد أو صورة فاتورة المصروف!',
                'description' => 'يراقب سندات الصرف للمصروفات والعهد ويلزم الموظف بإرفاق صورة المستند لإحكام الرقابة.',
                'warn_label' => 'المبلغ الذي يوجب الإرفاق التحذيري',
                'crit_label' => 'المبلغ الحرج للإلزام التام',
                'is_enabled' => 1,
                'warning_threshold' => 5000,
                'critical_threshold' => 50000,
                'unit' => 'SDG',
            ],
            [
                'rule_key' => 'fin_recurring_payable_due',
                'rule_name' => 'اقتراب موعد سداد التزام شهري دوري (إيجار، أقساط، رواتب)',
                'screen_name' => 'التدفقات النقدية والمصروفات الدورية',
                'screen_file' => 'cashflow_modern.php / vouchers-hub.php',
                'category' => 'FINANCE',
                'alert_preview' => '⚠️ تنبيه التزامات: اقترب موعد سداد التزام دوري مستحق (إيجار مقرات، أقساط، مستحقات رواتب)!',
                'description' => 'تذكير مبكر قبل موعد سداد الالتزامات الدورية الثابتة لتجهيز السيولة النقدية الكافية.',
                'warn_label' => 'أيام التنبيه المسبق قبل الموعد',
                'crit_label' => 'أيام الإنذار الحرج الوشيك',
                'is_enabled' => 1,
                'warning_threshold' => 5,
                'critical_threshold' => 2,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'fin_min_liquidity_threshold',
                'rule_name' => 'الحد الأدنى للسيولة النقدية التشغيلية (Safety Cash)',
                'screen_name' => 'إدارة الخزينة والسيولة والتدفقات النقدية',
                'screen_file' => 'cashflow_modern.php / vouchers-hub.php',
                'category' => 'FINANCE',
                'alert_preview' => '⚠️ تنبيه سيولة: رصيد النقد بالخزينة الرئيسية هبط عن حد الأمان للمصروفات اليومية!',
                'description' => 'تنبيه للإدارة المالية عند هبوط النقد المتوفر بالخزينة عن الحد الأدنى اللازم للالتزامات التشغيلية.',
                'warn_label' => 'حد أمان السيولة التحذيري',
                'crit_label' => 'حد الخطر النقدي الحرج',
                'is_enabled' => 1,
                'warning_threshold' => 50000,
                'critical_threshold' => 10000,
                'unit' => 'SDG',
            ],
            [
                'rule_key' => 'fin_duplicate_transfer_no',
                'rule_name' => 'تكرار رقم التحويلة البنكية في سندات أخرى',
                'screen_name' => 'سندات الصرف والقبض والتحويلات البنكية',
                'screen_file' => 'single-cash-payment.php / single-cash-receipt.php',
                'category' => 'FINANCE',
                'alert_preview' => '🚨 تحذير مالي: رقم التحويلة البنكية مسجل مسبقاً في سند آخر لمنع الازدواجية والتلاعب!',
                'description' => 'فحص فوري يمنع تكرار استخدام نفس رقم إشعار التحويل البنكي في أكثر من سند مالي.',
                'warn_label' => 'مرات التكرار التحذيرية',
                'crit_label' => 'حد الحظر الفوري المباشر',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 2,
                'unit' => 'تكرار',
            ],
            [
                'rule_key' => 'fin_duplicate_cheque_no',
                'rule_name' => 'تكرار رقم الشيك البنكي في المعاملات المالية',
                'screen_name' => 'سندات الشيكات والمدفوعات والمقبوضات',
                'screen_file' => 'single-cash-payment.php / multi-cash-payment.php',
                'category' => 'FINANCE',
                'alert_preview' => '🚨 تحذير مصرفي: رقم الشيك تم استخدامه مسبقاً في معاملة أخرى لمنع الازدواجية!',
                'description' => 'إنذار فوري عند إدخال رقم شيك تم استخدامه مسبقاً في سند أو حساب مصرفي آخر.',
                'warn_label' => 'مرات التكرار التحذيرية',
                'crit_label' => 'حد الحظر الفوري المباشر',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 2,
                'unit' => 'تكرار',
            ],
            [
                'rule_key' => 'fin_overdue_checks',
                'rule_name' => 'تأخر تحصيل أو صرف الشيكات المستحقة (الشيكات الراكدة)',
                'screen_name' => 'إدارة الشيكات والسندات البنكية',
                'screen_file' => 'vouchers-hub.php / alarm.php',
                'category' => 'FINANCE',
                'alert_preview' => '⚠️ تنبيه شيكات: شيكات حان أو تجاوزت تاريخ استحقاقها البنكي دون تحصيل أو صرف!',
                'description' => 'مراقبة الشيكات الصادرة والواردة المعلقة وتنبيه الإدارة المالية بمواعيد استحقاقها وتأخرها.',
                'warn_label' => 'أيام التنبيه قبل الاستحقاق',
                'crit_label' => 'أيام التأخر الحرجة بعد الاستحقاق',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 3,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'fin_bounced_cheques',
                'rule_name' => 'الشيكات المرتدة أو المرفوضة من المصارف',
                'screen_name' => 'متابعة الشيكات والتحصيل ومخاطر العملاء',
                'screen_file' => 'vouchers-hub.php / customer_exposure.php',
                'category' => 'FINANCE',
                'alert_preview' => '🚨 إنذار حرج: شيك مرتد من البنك! يجب اتخاذ الإجراء القانوني وتجميد حساب العميل فوراً!',
                'description' => 'إشعار فوري بالشيكات المرتدة من البنك لاتخاذ الإجراء القانوني الفوري وحظر حساب العميل.',
                'warn_label' => 'عدد الشيكات المرتدة التحذيري',
                'crit_label' => 'حد الإيقاف الفوري التام',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'شيك',
            ],
            [
                'rule_key' => 'fin_liquidity_deficit_forecast',
                'rule_name' => 'توقع عجز السيولة النقدية (الالتزامات > السيولة المتوفرة)',
                'screen_name' => 'التدفقات النقدية والموازنة التقديرية',
                'screen_file' => 'cashflow_modern.php',
                'category' => 'FINANCE',
                'alert_preview' => '⚠️ إنذار تنبؤي: عجز سيولة متوقع خلال الأيام القادمة (الشيكات والالتزامات تفوق الرصيد المتاح)!',
                'description' => 'تحليل تنبؤي بوجود عجز سيولة إذا كانت الشيكات والالتزامات المستحقة قريباً تفوق الرصيد المتوفر.',
                'warn_label' => 'أفق التوقع التحذيري',
                'crit_label' => 'أفق التوقع الحرج الوشيك',
                'is_enabled' => 1,
                'warning_threshold' => 7,
                'critical_threshold' => 3,
                'unit' => 'أيام مقبلة',
            ],
            [
                'rule_key' => 'fin_large_cash_outflow',
                'rule_name' => 'سندات صرف ذات مبالغ نقدية ضخمة واستثنائية',
                'screen_name' => 'سندات الصرف المالي والمدفوعات',
                'screen_file' => 'single-cash-payment.php / multi-cash-payment.php',
                'category' => 'FINANCE',
                'alert_preview' => 'ℹ️ إشعار تدقيق: سند صرف بمبلغ ضخم غير معتاد ويتطلب اعتماداً خاصاً من المدير المالي!',
                'description' => 'إشعار فوري لمدير النظام عند إصدار سند صرف نقدي يتجاوز السقف العادي للمصروفات اليومية.',
                'warn_label' => 'الحد التحذيري للمبلغ',
                'crit_label' => 'الحد الحرج للمبلغ الاستثنائي',
                'is_enabled' => 1,
                'warning_threshold' => 500000,
                'critical_threshold' => 1000000,
                'unit' => 'SDG',
            ],
            [
                'rule_key' => 'fin_unreconciled_bank_items',
                'rule_name' => 'فروقات وعناصر معلقة في مذكرة تسوية البنك لأكثر من فترة السماح',
                'screen_name' => 'التسويات البنكية ومطابقة كشوف الحساب',
                'screen_file' => 'cashflow_modern.php / general-ledger.php',
                'category' => 'FINANCE',
                'alert_preview' => '⚠️ تنبيه تسوية بنكية: توجد عمليات معلقة بكشف حساب البنك لم تطابق الدفاتر لأكثر من 15 يوماً!',
                'description' => 'يراقب الفروقات بين الرصيد الدفتري ورصيد كشف الحساب البنكي الفعلي لسرعة تسويتها.',
                'warn_label' => 'أيام التعليق التحذيرية للتسوية',
                'crit_label' => 'أيام التعليق الحرجة للتحقيق',
                'is_enabled' => 1,
                'warning_threshold' => 15,
                'critical_threshold' => 30,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'fin_structuring_transaction_alert',
                'rule_name' => 'تجزئة المبالغ وسندات الصرف المتتالية للتحايل على سقف الاعتماد (Structuring)',
                'screen_name' => 'سجل التدقيق وسندات الصرف اليومية',
                'screen_file' => 'single-cash-payment.php / vouchers-hub.php',
                'category' => 'FINANCE',
                'alert_preview' => '🚨 إنذار تحايل: رصد إصدار سندات صرف متعددة متتالية بمبالغ صغيرة للتحايل على سقف اعتماد المدير!',
                'description' => 'خوارزمية جنائية تكشف تقسيم المصروفات الكبيرة إلى سندات صغيرة لتفادي اشتراط توقيع المدير.',
                'warn_label' => 'عدد السندات المتتالية التحذيري',
                'crit_label' => 'الحد الحرج لرصد التحايل',
                'is_enabled' => 1,
                'warning_threshold' => 3,
                'critical_threshold' => 5,
                'unit' => 'سندات',
            ],
            [
                'rule_key' => 'fin_extreme_cash_volatility',
                'rule_name' => 'تذبذب حاد وسحب استثنائي في رصيد الخزينة خلال يوم واحد',
                'screen_name' => 'حركة الخزينة والسيولة اليومية',
                'screen_file' => 'cashflow_modern.php / single-cash-payment.php',
                'category' => 'FINANCE',
                'alert_preview' => '⚠️ تنبيه سيولة استثنائي: رصيد الخزينة شهد سحباً أو هبوطاً مفاجئاً بأكثر من 50% في يوم واحد!',
                'description' => 'ينبه الإدارة المالية عند حدوث تغير دراماتيكي مفاجئ في حجم النقدية المتاحة بالصندوق.',
                'warn_label' => 'نسبة التذبذب اليومي التحذيرية',
                'crit_label' => 'نسبة الهبوط الحرجة في السيولة',
                'is_enabled' => 1,
                'warning_threshold' => 40,
                'critical_threshold' => 65,
                'unit' => '%',
            ],
            [
                'rule_key' => 'fin_far_dated_cheque_risk',
                'rule_name' => 'استلام شيكات آجلة بتواريخ استحقاق بعيدة جداً تفوق فترة الأمان',
                'screen_name' => 'إدارة الشيكات والائتمان المصرفي',
                'screen_file' => 'vouchers-hub.php / single-cash-receipt.php',
                'category' => 'FINANCE',
                'alert_preview' => '⚠️ مخاطر شيكات: تم استلام شيك بتاريخ استحقاق يتجاوز 6 أشهر مما يعرض الشركة لمخاطر التعثر!',
                'description' => 'يراقب فترات استحقاق الشيكات الواردة لتفادي تجميد السيولة وتقليل مخاطر تعثر محرري الشيكات.',
                'warn_label' => 'أشهر الاستحقاق التحذيرية',
                'crit_label' => 'أشهر الاستحقاق الحرجة للرفض',
                'is_enabled' => 1,
                'warning_threshold' => 4,
                'critical_threshold' => 6,
                'unit' => 'أشهر',
            ],
            [
                'rule_key' => 'credit_aging_danger',
                'rule_name' => 'تراكم وأعمار الديون غير المسددة للعملاء (Aging Debts)',
                'screen_name' => 'أعمار الديون والائتمان والتحصيل',
                'screen_file' => 'credit_limits_dashboard.php / customer_exposure.php',
                'category' => 'CREDIT',
                'alert_preview' => '⚠️ إنذار ديون: مديونيات متراكمة لعملاء تجاوزت فترات ائتمان حرجة دون سداد لتفادي الديون الهالكة!',
                'description' => 'إنذار بأرصدة العملاء المدينة التي تجاوزت فترات ائتمان حرجة دون سداد لتفادي الديون الهالكة.',
                'warn_label' => 'عمر الدين التحذيري',
                'crit_label' => 'عمر الدين الحرج الهالك',
                'is_enabled' => 1,
                'warning_threshold' => 60,
                'critical_threshold' => 90,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'customer_inactive_churn',
                'rule_name' => 'انقطاع وركود العملاء الدائمين والمميزين (VIP Churn)',
                'screen_name' => 'تحليل ولاء وركود العملاء الدائمين',
                'screen_file' => 'customer_churn.php / customer_exposure.php',
                'category' => 'CREDIT',
                'alert_preview' => '⚠️ تنبيه عملاء: عميل دائم/رئيسي انقطع عن الشراء منذ فترة غير معتادة ويتطلب متابعة فورية!',
                'description' => 'تنبيه إدارة المبيعات بأن عميلاً رئيسياً توقف عن الشراء منذ فترة غير معتادة لمتابعته وإعادته.',
                'warn_label' => 'أيام الانقطاع التحذيرية',
                'crit_label' => 'أيام الركود الحرجة للعميل',
                'is_enabled' => 1,
                'warning_threshold' => 30,
                'critical_threshold' => 60,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'customer_high_returns',
                'rule_name' => 'ارتفاع غير طبيعي في نسبة مرتجعات العميل',
                'screen_name' => 'مرتجعات المبيعات وتحليل جودة العملاء',
                'screen_file' => 'sales-invoice.php / direct-sales.php',
                'category' => 'CREDIT',
                'alert_preview' => '⚠️ تنبيه مرتجعات: نسبة مرتجعات هذا العميل مرتفعة جداً وتتطلب مراجعة الجودة والتسعير!',
                'description' => 'تنبيه عند تجاوز نسبة مرتجعات مبيعات عميل معين للحد المقبول لمراجعة جودة التوريد والأسعار.',
                'warn_label' => 'نسبة المرتجعات التحذيرية',
                'crit_label' => 'نسبة المرتجعات الحرجة للمراجعة',
                'is_enabled' => 1,
                'warning_threshold' => 10,
                'critical_threshold' => 20,
                'unit' => '%',
            ],
            [
                'rule_key' => 'credit_debt_concentration_risk',
                'rule_name' => 'تركز المديونية العالية في عدد محدود جداً من العملاء',
                'screen_name' => 'انكشاف العملاء وعمق الائتمان',
                'screen_file' => 'customer_exposure.php / credit_limits_dashboard.php',
                'category' => 'CREDIT',
                'alert_preview' => '⚠️ تنبيه مخاطر ائتمان: نسبة تركز ديون الشركة في عميل واحد أو عملاء قلائل تجاوزت حد الأمان!',
                'description' => 'يقيس تركز الديون ($Debt Concentration$) لتفادي تعرض المنشأة لأزمة سيولة في حال تعثر عميل رئيسي.',
                'warn_label' => 'نسبة تركز الدين التحذيرية بالعميل',
                'crit_label' => 'نسبة تركز الدين الحرجة للمنشأة',
                'is_enabled' => 1,
                'warning_threshold' => 25,
                'critical_threshold' => 40,
                'unit' => '%',
            ],
            [
                'rule_key' => 'sales_blocked_customer',
                'rule_name' => 'محاولة إصدار فاتورة أو سند لعميل محظور أو موقوف إدارياً',
                'screen_name' => 'شاشات المبيعات والائتمان وإصدار الفواتير',
                'screen_file' => 'direct-sales.php / sales-invoice.php',
                'category' => 'CREDIT',
                'alert_preview' => '🚫 حظر مبيعات: هذا العميل موقوف ومحظور التعامل معه بموجب قرار الإدارة المالية!',
                'description' => 'يحظر إصدار أي فاتورة أو سند بيع لعميل تم وضع علامة إيقاف أو تجميد في بطاقة حسابه.',
                'warn_label' => 'عدد محاولات الاختراق',
                'crit_label' => 'حد الحظر الفوري التام',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'محاولة',
            ],
            [
                'rule_key' => 'credit_deteriorating_payment_behavior',
                'rule_name' => 'تدهور مفاجئ في منحنى سرعة ومعدل سداد العميل (تباطؤ السداد)',
                'screen_name' => 'تحليلات سلوك سداد العملاء',
                'screen_file' => 'customer_exposure.php / credit_limits_dashboard.php',
                'category' => 'CREDIT',
                'alert_preview' => '⚠️ تنبيه سلوكي: متوسط سرعة سداد العميل تباطأ بشكل ملحوظ مقارنة بسجله التاريخي!',
                'description' => 'خوارزمية ذكية تقارن متوسط أيام السداد التاريخية للعميل مع أدائه الحالي للإنذار المبكر بالتعثر.',
                'warn_label' => 'نسبة التباطؤ التحذيرية في السداد',
                'crit_label' => 'نسبة التباطؤ الحرجة لخفض الائتمان',
                'is_enabled' => 1,
                'warning_threshold' => 40,
                'critical_threshold' => 80,
                'unit' => '%',
            ],
            [
                'rule_key' => 'credit_temp_override_expired',
                'rule_name' => 'انتهاء فترة السماح للائتمان الاستثنائي المؤقت الممنوح للعميل',
                'screen_name' => 'إدارة الاستثناءات الائتمانية',
                'screen_file' => 'credit_limits_dashboard.php',
                'category' => 'CREDIT',
                'alert_preview' => '⚠️ تنبيه استثناء ائتماني: انتهت صلاحية التجاوز الائتماني المؤقت ويجب إعادة الائتمان لسقفه الأصلي!',
                'description' => 'ينبه بانتهاء مهلة الاستثناء المالي الممنوح لعميل للشراء فوق سقف الائتمان.',
                'warn_label' => 'أيام التنبيه قبل الانتهاء',
                'crit_label' => 'أيام انتهاء الصلاحية الحرجة',
                'is_enabled' => 1,
                'warning_threshold' => 2,
                'critical_threshold' => 0,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'credit_customer_nsf_history',
                'rule_name' => 'محاولة التعامل أو استلام شيكات من عميل لديه سوابق شيكات بدون رصيد',
                'screen_name' => 'شاشات القبض والمبيعات الآجلة',
                'screen_file' => 'single-cash-receipt.php / customer_exposure.php',
                'category' => 'CREDIT',
                'alert_preview' => '🚨 تحذير مخاطر شيكات: هذا العميل لديه سوابق ارتداد شيكات بدون رصيد ويُمنع استلام شيكات منه!',
                'description' => 'فحص فوري لسجل العميل المصرفي لمنع استلام شيكات جديدة من عملاء تعثرت شيكاتهم سابقاً.',
                'warn_label' => 'عدد الشيكات المرتدة السابقة',
                'crit_label' => 'حد الحظر التام للشيكات',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 2,
                'unit' => 'شيكات سابقة',
            ],
            [
                'rule_key' => 'audit_void_after_print',
                'rule_name' => 'إلغاء أو حذف فاتورة مبيعات بعد طباعتها للعميل (Post-Print Void)',
                'screen_name' => 'سجل الرقابة ونقاط البيع POS',
                'screen_file' => 'direct-sales.php / sales-invoice.php',
                'category' => 'SECURITY',
                'alert_preview' => '🚨 إنذار احتيال حرج: تم إلغاء فاتورة مبيعات بعد طباعة الإيصال للعميل ويستوجب التحقيق!',
                'description' => 'يرصد أي محاولة لحذف أو إلغاء فاتورة بعد طباعتها لمنع التلاعب بالنقدية المستلمة من العملاء.',
                'warn_label' => 'عدد محاولات الإلغاء التحذيري',
                'crit_label' => 'حد الخطر الحرج للتحقيق الفوري',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'محاولة',
            ],
            [
                'rule_key' => 'audit_linked_delivered_doc_block',
                'rule_name' => 'منع وحظر حذف الفواتير المرتبطة بتسليم/استلام مخزني فعلي',
                'screen_name' => 'شاشات الفواتير والمخازن وسندات الصرف',
                'screen_file' => 'sales-invoice.php / purchase.php / inventory-report.php',
                'category' => 'SECURITY',
                'alert_preview' => '🚫 حظر أمني صارم: يُمنع منعاً باتاً حذف هذه الفاتورة لأن بضاعتها سُلمت/استُلمت مخزنياً! يجب عمل مرتجع رسمي.',
                'description' => 'يمنع حذف أي فاتورة بيع أو شراء تم تسليم بضاعتها بالمستودع ويلزم بعمل مردودات رسمية للحفاظ على دقة الأرصدة والقيود.',
                'warn_label' => 'محاولات الحذف الممنوعة',
                'crit_label' => 'حد الحظر التام الصارم',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'محاولة',
            ],
            [
                'rule_key' => 'audit_reprint_invoice_repetition',
                'rule_name' => 'تكرار إعادة طباعة إيصال الفاتورة أكثر من مرة (Duplicate Reprint)',
                'screen_name' => 'طباعة الكاشير ونقاط البيع',
                'screen_file' => 'sales-invoice.php / direct-sales.php',
                'category' => 'SECURITY',
                'alert_preview' => '⚠️ تنبيه تدقيق: تم تكرار إعادة طباعة إيصال هذه الفاتورة لعدة مرات لمنع استخدام الإيصال لعميل آخر!',
                'description' => 'يراقب عدد مرات طباعة نفس الإيصال لمنع إعطاء وصل مطبوع مسبقاً لعميل جديد وسرقة المبلغ.',
                'warn_label' => 'عدد مرات إعادة الطباعة التحذيري',
                'crit_label' => 'الحد الحرج للتكرار المريب',
                'is_enabled' => 1,
                'warning_threshold' => 2,
                'critical_threshold' => 4,
                'unit' => 'مرات طباعة',
            ],
            [
                'rule_key' => 'audit_manual_jv_on_cash',
                'rule_name' => 'إجراء قيد محاسبي يدوي مباشر على حسابات الخزينة أو البنك',
                'screen_name' => 'دفتر القيود اليومية والأستاذ العام',
                'screen_file' => 'general-ledger.php / vouchers-hub.php',
                'category' => 'SECURITY',
                'alert_preview' => '🚨 تنبيه تدقيق: محاولة إجراء قيد يومية يدوي مباشر على حساب نقدي دون استخدام سند صرف/قبض رسمي!',
                'description' => 'يلزم المحاسبين بإجراء حركات النقدية عبر سندات رسمية ويمنع تجاوز الدورة المحاسبية عبر قيود التسوية.',
                'warn_label' => 'عدد القيود اليدوية المسموحة',
                'crit_label' => 'حد الإلزام بالسندات الرسمية',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'قيد',
            ],
            [
                'rule_key' => 'sec_voucher_audit_edit_delete',
                'rule_name' => 'تعديل أو حذف أي سند مالي أو فاتورة سابقة مرحلة ومقفلة',
                'screen_name' => 'سجل التدقيق المحاسبي وسندات الصرف والقبض',
                'screen_file' => 'vouchers-hub.php / single-cash-payment.php',
                'category' => 'SECURITY',
                'alert_preview' => '🚨 إشعار تدقيق رقابي: تم تعديل أو حذف مستند مالي بعد ترحيله واعتماده دفترياً!',
                'description' => 'إشعار رقابي فوري للإدارة عند تعديل أو إلغاء أي مستند مالي بعد ترحيله واعتماده دفترياً.',
                'warn_label' => 'عدد التعديلات المسموح بها',
                'crit_label' => 'حد الخطر الفوري التام',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'عملية',
            ],
            [
                'rule_key' => 'sec_unposted_draft_vouchers',
                'rule_name' => 'السندات والفواتير المعلقة أو المسودة غير المرحلة (> 24 ساعة)',
                'screen_name' => 'السندات المعلقة والفواتير غير المرحلة',
                'screen_file' => 'vouchers-hub.php / sales-invoice.php',
                'category' => 'SECURITY',
                'alert_preview' => '⚠️ تنبيه ترحيل: مستندات مالية وفواتير ظلت بحالة مسودة لأكثر من 24 ساعة دون ترحيل!',
                'description' => 'مراقبة المستندات المالية التي ظلت بحالة مسودة لأكثر من 24 ساعة دون ترحيل للقوائم المالية.',
                'warn_label' => 'عدد السندات المعلقة التحذيري',
                'crit_label' => 'الحد الحرج للسندات غير المرحلة',
                'is_enabled' => 1,
                'warning_threshold' => 5,
                'critical_threshold' => 10,
                'unit' => 'سند معلق',
            ],
            [
                'rule_key' => 'sec_missed_db_backup',
                'rule_name' => 'تأخر النسخ الاحتياطي لقاعدة البيانات (> 24 ساعة)',
                'screen_name' => 'لوحة التحكم وإدارة النسخ الاحتياطي للأمان',
                'screen_file' => 'settings.php / magaiees_unified_dashboard.php',
                'category' => 'SECURITY',
                'alert_preview' => '🚨 إنذار أمان حرج: لم يتم إنشاء نسخة احتياطية لقاعدة البيانات خلال آخر 24 ساعة!',
                'description' => 'إنذار أمني حرج في لوحة التحكم عند عدم تنفيذ نسخة احتياطية لقاعدة البيانات خلال آخر 24 ساعة.',
                'warn_label' => 'أيام التأخر التحذيرية للنسخ',
                'crit_label' => 'أيام التأخر الحرجة للنسخ الاحتياطي',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 2,
                'unit' => 'يوم',
            ],
            [
                'rule_key' => 'sec_unbalanced_entries',
                'rule_name' => 'عدم اتزان القيود المحاسبية (المدين لا يساوي الدائن)',
                'screen_name' => 'دفتر الأستاذ العام وميزان المراجعة المحاسبي',
                'screen_file' => 'general-ledger.php / analytics.php',
                'category' => 'SECURITY',
                'alert_preview' => '🚨 إنذار محاسبي حرج: وجود قيود غير متزنة (المدين لا يساوي الدائن) في القوائم!',
                'description' => 'فحص فوري لأي قيد محاسبي أو سند غير متوازن في ميزان المراجعة ودفتر الأستاذ العام.',
                'warn_label' => 'عدد القيود غير المتزنة التحذيري',
                'crit_label' => 'حد الخطر المحاسبي الحرج',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'قيد غير متزن',
            ],
            [
                'rule_key' => 'sec_mass_data_export_dlp',
                'rule_name' => 'تصدير كميات ضخمة من البيانات وقوائم العملاء لملفات Excel/PDF (حماية DLP)',
                'screen_name' => 'شاشات التقارير وتصدير الجداول',
                'screen_file' => 'analytics.php / master-data.php / inventory-report.php',
                'category' => 'SECURITY',
                'alert_preview' => '🚨 إنذار أمن بيانات (DLP): رصد محاولة تصدير كمية ضخمة من سجلات العملاء/الأسعار إلى ملف خارجي!',
                'description' => 'أقوى نظام حماية لمنع تسريب بيانات العملاء وقوائم الأسعار والأسماء للمنافسين عبر التصدير الجماعي.',
                'warn_label' => 'عدد السجلات التحذيري للتصدير',
                'crit_label' => 'الحد الحرج للإغلاق والتحقيق الأمني',
                'is_enabled' => 1,
                'warning_threshold' => 100,
                'critical_threshold' => 500,
                'unit' => 'سجل مصدر',
            ],
            [
                'rule_key' => 'audit_sod_conflict_alert',
                'rule_name' => 'انتهاك مبدأ فصل المهام الرقابي المحاسبي (Maker-Checker Conflict)',
                'screen_name' => 'سجل الحركات والصلاحيات الإدارية',
                'screen_file' => 'settings.php / vouchers-hub.php',
                'category' => 'SECURITY',
                'alert_preview' => '🚨 إنذار رقابة SoD: قام نفس المستخدم بإنشاء المستند المالي واعتماده وصرفه بنفسه دون تدقيق طرف ثانٍ!',
                'description' => 'يطبق معيار الرقابة الدولية بفصل مهام الإدخال عن الاعتماد والصرف لضمان عدم التواطؤ الفردي.',
                'warn_label' => 'مرات الانتهاك التحذيرية',
                'crit_label' => 'حد الحظر الرقابي الصارم',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'عملية',
            ],
            [
                'rule_key' => 'hr_late_checkin',
                'rule_name' => 'تأخر حضور الكاشير أو موظف المبيعات عن موعد بداية الوردية',
                'screen_name' => 'سجل الحضور والورديات ونقاط البيع',
                'screen_file' => 'settings.php / vouchers-hub.php',
                'category' => 'HR',
                'alert_preview' => '⚠️ تنبيه حضور: تأخر موظف الكاشير/المبيعات عن موعد بدء الوردية المحددة بالنظام!',
                'description' => 'يراقب أوقات فتح الورديات وتسجيل الدخول وينبه الإدارة عند تأخر الموظف عن الدوام.',
                'warn_label' => 'دقائق التأخير التحذيرية المسموحة',
                'crit_label' => 'دقائق التأخير الحرجة للخصم',
                'is_enabled' => 1,
                'warning_threshold' => 15,
                'critical_threshold' => 45,
                'unit' => 'دقيقة',
            ],
            [
                'rule_key' => 'hr_unclosed_shift',
                'rule_name' => 'بقاء وردية الكاشير مفتوحة بعد انتهاء ساعات العمل الرسمية',
                'screen_name' => 'إغلاق الورديات اليومية وتقارير الكاشير',
                'screen_file' => 'vouchers-hub.php / single-cash-payment.php',
                'category' => 'HR',
                'alert_preview' => '⚠️ تنبيه وردية معلقة: وردية كاشير ما زالت مفتوحة ولم يتم تسليم الصندوق وإغلاقها بعد انتهاء الدوام!',
                'description' => 'ينبه بضرورة تسليم النقد وإجراء الإغلاق اليومي للدرج في موعده لمنع تداخل العمليات.',
                'warn_label' => 'ساعات التأخر التحذيرية للإغلاق',
                'crit_label' => 'ساعات التأخر الحرجة للتحقيق',
                'is_enabled' => 1,
                'warning_threshold' => 2,
                'critical_threshold' => 6,
                'unit' => 'ساعة',
            ],
            [
                'rule_key' => 'sec_new_device_login',
                'rule_name' => 'تسجيل دخول للمستخدم من جهاز أو متصفح أو IP جديد غير مسجل',
                'screen_name' => 'شاشة تسجيل الدخول وأمان النظام',
                'screen_file' => 'login.php / settings.php',
                'category' => 'HR',
                'alert_preview' => '🚨 تنبيه أمان: محاولة تسجيل دخول لحساب مستخدم من جهاز أو عنوان IP جديد غير معتمد!',
                'description' => 'يرصد أي دخول من أجهزة غير معروفة ويرسل إشعاراً أمنياً للمدير لمنع اختراق الحسابات.',
                'warn_label' => 'عدد الأجهزة الجديدة التحذيري',
                'crit_label' => 'حد الخطر الأمني للإغلاق',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'جهاز',
            ],
            [
                'rule_key' => 'sec_after_hours_transaction',
                'rule_name' => 'إجراء عمليات بيع أو صرف نقدي خارج ساعات الدوام (بعد منتصف الليل)',
                'screen_name' => 'سجل العمليات والرقابة العامة',
                'screen_file' => 'direct-sales.php / single-cash-payment.php',
                'category' => 'HR',
                'alert_preview' => '🚨 إشعار رقابي: تم تسجيل معاملة مالية/بيعية خارج أوقات العمل الرسمية للمنشأة!',
                'description' => 'ينبه الإدارة عند تسجيل فواتير أو سندات صرف في أوقات متأخرة من الليل بعد إغلاق الفروع.',
                'warn_label' => 'عدد المعاملات التحذيرية خارج الدوام',
                'crit_label' => 'حد الخطر الحرج للمراجعة',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'معاملة',
            ],
            [
                'rule_key' => 'fa_fully_depreciated_asset_in_use',
                'rule_name' => 'استمرار تشغيل واستخدام أصل ثابت تم إهلاكه دفترياً بالكامل',
                'screen_name' => 'سجل الأصول الثابتة وجداول الإهلاك',
                'screen_file' => 'master-data.php / analytics.php',
                'category' => 'FIXEDASSETS',
                'alert_preview' => '⚠️ تنبيه أصول ثابتة: أصل ثابت مسجل تم إهلاكه دفترياً بنسبة 100% وما زال يعمل بالخدمة!',
                'description' => 'يحصر الأصول المنتهية دفترياً لإجراء إعادة التقييم المحاسبي أو التخريد وفق المعايير الدولية.',
                'warn_label' => 'عدد الأصول المهلكة بالكامل',
                'crit_label' => 'الحد الحرج لإعادة التقييم',
                'is_enabled' => 1,
                'warning_threshold' => 3,
                'critical_threshold' => 10,
                'unit' => 'أصل',
            ],
            [
                'rule_key' => 'fa_excessive_maintenance_cost',
                'rule_name' => 'تراكم مصاريف صيانة الأصل الثابت بما يقارب قيمته الاستبدالية',
                'screen_name' => 'مصاريف الصيانة والتشغيل للأصول',
                'screen_file' => 'single-cash-payment.php / analytics.php',
                'category' => 'FIXEDASSETS',
                'alert_preview' => '⚠️ تنبيه كفاءة أصول: إجمالي مصاريف صيانة الأصل قاربت تكلفة شراء بديل جديد له!',
                'description' => 'ينبه الإدارة المالية بجدوى استبدال الآلة أو السيارة بدلاً من استنزاف النقدية في صيانة متكررة.',
                'warn_label' => 'نسبة تكاليف الصيانة التحذيرية من قيمة الأصل',
                'crit_label' => 'نسبة الصيانة الحرجة للاستبدال الفوري',
                'is_enabled' => 1,
                'warning_threshold' => 50,
                'critical_threshold' => 80,
                'unit' => '%',
            ],
            [
                'rule_key' => 'tax_vat_return_discrepancy',
                'rule_name' => 'فروقات في احتساب ضريبة القيمة المضافة بين المبيعات والمشتريات',
                'screen_name' => 'الإقرارات الضريبية وضريبة القيمة المضافة',
                'screen_file' => 'analytics.php / general-ledger.php',
                'category' => 'FIXEDASSETS',
                'alert_preview' => '🚨 تنبيه ضريبي: وجود تباين في ضريبة القيمة المضافة المحتسبة يستوجب التدقيق قبل رفع الإقرار!',
                'description' => 'مطابقة فورية آلية بين ضرائب المخرجات والمدخلات لضمان عدم التعرض لغرامات ضريبية.',
                'warn_label' => 'مبلغ التباين الضريبي التحذيري',
                'crit_label' => 'حد الخطر الضريبي الحرج',
                'is_enabled' => 1,
                'warning_threshold' => 1000,
                'critical_threshold' => 10000,
                'unit' => 'SDG',
            ],
            [
                'rule_key' => 'audit_sensitive_report_print',
                'rule_name' => 'طباعة تقارير مالية سرية (قائمة الدخل، الأرباح، الميزانية) خارج الدوام',
                'screen_name' => 'سجل طباعة القوائم المالية والتحليلات',
                'screen_file' => 'analytics.php / financial-reports.php',
                'category' => 'FIXEDASSETS',
                'alert_preview' => '🚨 إنذار تدقيق مالي: تم رصد طباعة تقرير مالي حساس/قائمة أرباح في غير أوقات الدوام الرسمي!',
                'description' => 'يسجل كل عملية طباعة للقوائم المالية الحساسة ويرسل إشعاراً أمنياً للإدارة لمنع تسريب الأرقام.',
                'warn_label' => 'مرات الطباعة التحذيرية خارج الدوام',
                'crit_label' => 'حد الخطر الحرج للمراجعة الفورية',
                'is_enabled' => 1,
                'warning_threshold' => 1,
                'critical_threshold' => 1,
                'unit' => 'تقرير',
            ]
        ];
        require_once __DIR__ . '/api/alarm_engine_extended.php';
        $allRules = array_merge($allRules, getExtendedGov25Rules());

        $stmt = $pdo->prepare("INSERT INTO alert_settings (tenant_id, rule_key, rule_name, description, alert_preview, category, screen_name, screen_file, warn_label, crit_label, is_enabled, warning_threshold, critical_threshold, unit) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) 
                                ON DUPLICATE KEY UPDATE 
                                    rule_name = VALUES(rule_name), 
                                    description = VALUES(description), 
                                    alert_preview = VALUES(alert_preview),
                                    category = VALUES(category),
                                    screen_name = VALUES(screen_name),
                                    screen_file = VALUES(screen_file),
                                    warn_label = VALUES(warn_label),
                                    crit_label = VALUES(crit_label),
                                    unit = VALUES(unit)");
        foreach ($allRules as $r) {
            $stmt->execute([
                $tenant_id, 
                $r['rule_key'], 
                $r['rule_name'], 
                $r['description'], 
                $r['alert_preview'] ?? '', 
                $r['category'], 
                $r['screen_name'], 
                $r['screen_file'], 
                $r['warn_label'] ?? '', 
                $r['crit_label'] ?? '', 
                $r['is_enabled'], 
                $r['warning_threshold'], 
                $r['critical_threshold'], 
                $r['unit']
            ]);
        }
        @file_put_contents($stampFile, $stampSig, LOCK_EX);
    } catch (Throwable $e) {
        error_log("Error initializing alert tables: " . $e->getMessage());
    }
}

ensureAlertTablesExist($pdo, $GLOBAL_TENANT_ID);

// -------------------------------------------------------------
// 2. محرك فحص البيانات الحية والذكاء التحليلي الشامل (الأبواب السبعة)
// -------------------------------------------------------------
require_once __DIR__ . '/api/alarm_engine_lib.php';

function requireAlarmAdminOrForbid(PDO $pdo, int $tenantId): void {
    $actor = function_exists('resolveAuthenticatedErpActor')
        ? resolveAuthenticatedErpActor($pdo, $tenantId)
        : ['authenticated' => false, 'is_admin' => false];
    if (empty($actor['authenticated']) || empty($actor['is_admin'])) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'مرفوض أمنياً: تعديل أو تعطيل قواعد مصفوفة التنبيهات يتطلب صلاحية المدير (admin) فقط.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// -------------------------------------------------------------
// 3. معالجة طلبات AJAX و POST
// -------------------------------------------------------------
// مراقبة تسليم تنبيهات الواتساب (آخر 24 ساعة + آخر الإخفاقات) — معزولة بالمنشأة وللمدير فقط
if (isset($_GET['wa_delivery_log'])) {
    requireAlarmAdminOrForbid($pdo, (int)$GLOBAL_TENANT_ID);
    header('Content-Type: application/json; charset=UTF-8');
    $tidL = intval($GLOBAL_TENANT_ID);
    $lfTenant = __DIR__ . '/uploads/receipts_inbox/' . $tidL . '/alert_wa_delivery_' . $tidL . '.json';
    $lfLegacy = __DIR__ . '/uploads/receipts_inbox/alert_wa_delivery_' . $tidL . '.json';
    if (!empty($_GET['clear_failures'])) {
        foreach ([$lfTenant, $lfLegacy] as $fDel) {
            if (is_file($fDel)) {
                $arr = json_decode((string)@file_get_contents($fDel), true) ?: [];
                $arr = array_values(array_filter($arr, fn($x) => !empty($x['ok'])));
                @file_put_contents($fDel, json_encode($arr, JSON_UNESCAPED_UNICODE));
            }
        }
        $ff = __DIR__ . '/uploads/receipts_inbox/' . $tidL . '/alert_wa_fail_' . $tidL . '.json';
        if (is_file($ff)) @file_put_contents($ff, '{}');
    }
    $lf = is_file($lfTenant) ? $lfTenant : $lfLegacy;
    $log = is_file($lf) ? (json_decode((string)@file_get_contents($lf), true) ?: []) : [];
    $cut = time() - 86400; $ok = 0; $bad = 0; $fails = []; $lastSentAt = '';
    foreach ($log as $e) {
        if (strtotime((string)($e['ts'] ?? '')) < $cut) continue;
        if (!empty($e['ok'])) { $ok++; $lastSentAt = (string)($e['ts'] ?? $lastSentAt); }
        else { $bad++; $fails[] = $e; }
    }
    echo json_encode(['success' => true, 'sent_24h' => $ok, 'failed_24h' => $bad, 'last_sent_at' => $lastSentAt, 'last_failures' => array_slice(array_reverse($fails), 0, 8)], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // AJAX Toggle Rule (Admin Only)
    if ($action === 'toggle_rule_ajax') {
        requireAlarmAdminOrForbid($pdo, (int)$GLOBAL_TENANT_ID);
        header('Content-Type: application/json');
        $rule_key = $_POST['rule_key'] ?? '';
        $is_enabled = !empty($_POST['is_enabled']) ? 1 : 0;
        
        $stmt = $pdo->prepare("UPDATE alert_settings SET is_enabled = ? WHERE tenant_id = ? AND rule_key = ?");
        $stmt->execute([$is_enabled, $GLOBAL_TENANT_ID, $rule_key]);
        
        runAlertEngine($pdo);
        
        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM alert_settings WHERE is_enabled = 1 AND tenant_id = ?");
        $stmtCount->execute([$GLOBAL_TENANT_ID]);
        $enabledCount = $stmtCount->fetchColumn();

        $stmtLogs = $pdo->prepare("SELECT * FROM alert_logs WHERE tenant_id = ? ORDER BY severity DESC, id DESC");
        $stmtLogs->execute([$GLOBAL_TENANT_ID]);
        $logs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

        $red = 0; $yellow = 0;
        foreach ($logs as $l) {
            if (($l['severity'] ?? '') === 'RED') $red++; else $yellow++;
        }

        echo json_encode([
            'success' => true,
            'is_enabled' => $is_enabled,
            'enabled_count' => (int)$enabledCount,
            'red_count' => $red,
            'yellow_count' => $yellow,
            'logs' => $logs
        ]);
        exit;
    }

    // AJAX Toggle All (Enable All / Disable All / By Category — Admin Only)
    if ($action === 'bulk_toggle_ajax') {
        requireAlarmAdminOrForbid($pdo, (int)$GLOBAL_TENANT_ID);
        header('Content-Type: application/json');
        $enable_state = !empty($_POST['is_enabled']) ? 1 : 0;
        $category = $_POST['category'] ?? 'ALL';

        if ($category === 'ALL') {
            $stmt = $pdo->prepare("UPDATE alert_settings SET is_enabled = ? WHERE tenant_id = ?");
            $stmt->execute([$enable_state, $GLOBAL_TENANT_ID]);
        } else {
            $stmt = $pdo->prepare("UPDATE alert_settings SET is_enabled = ? WHERE tenant_id = ? AND category = ?");
            $stmt->execute([$enable_state, $GLOBAL_TENANT_ID, $category]);
        }

        runAlertEngine($pdo);

        echo json_encode(['success' => true, 'message' => 'تم تحديث حالة القواعد بنجاح']);
        exit;
    }

    // AJAX Update Thresholds (Admin Only)
    if ($action === 'update_thresholds_ajax') {
        requireAlarmAdminOrForbid($pdo, (int)$GLOBAL_TENANT_ID);
        header('Content-Type: application/json');
        $rule_key = $_POST['rule_key'] ?? '';
        $warn = (float)($_POST['warning_threshold'] ?? 0);
        $crit = (float)($_POST['critical_threshold'] ?? 0);

        $stmt = $pdo->prepare("UPDATE alert_settings SET warning_threshold = ?, critical_threshold = ? WHERE tenant_id = ? AND rule_key = ?");
        $stmt->execute([$warn, $crit, $GLOBAL_TENANT_ID, $rule_key]);

        runAlertEngine($pdo);

        echo json_encode(['success' => true, 'message' => 'تم حفظ الشروط بنجاح']);
        exit;
    }
}

// -------------------------------------------------------------
// 4. معالجة طلب جلب التنبيهات والقواعد بصيغة JSON
// -------------------------------------------------------------
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'get_live_alerts_json') {
        header('Content-Type: application/json');
        runAlertEngine($pdo);
        
        $stmtL = $pdo->prepare("SELECT * FROM alert_logs WHERE tenant_id = ? ORDER BY severity DESC, id DESC");
        $stmtL->execute([$GLOBAL_TENANT_ID]);
        $logs = $stmtL->fetchAll(PDO::FETCH_ASSOC);
        
        $red = 0; $yellow = 0;
        foreach ($logs as $l) {
            if (($l['severity'] ?? '') === 'RED') $red++; else $yellow++;
        }
        
        echo json_encode([
            'success' => true,
            'total' => count($logs),
            'red_count' => $red,
            'yellow_count' => $yellow,
            'alerts' => $logs
        ]);
        exit;
    }

    if ($_GET['action'] === 'get_rules_json') {
        header('Content-Type: application/json');
        $stmtR = $pdo->prepare("SELECT * FROM alert_settings WHERE tenant_id = ? ORDER BY category ASC, rule_key ASC");
        $stmtR->execute([$GLOBAL_TENANT_ID]);
        $rules = $stmtR->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode([
            'success' => true,
            'rules' => $rules
        ]);
        exit;
    }
}

// تشغيل المحرك لجلب البيانات للعرض الأولي
runAlertEngine($pdo);

$rules = [];
$logs = [];
try {
    $stmtR = $pdo->prepare("SELECT * FROM alert_settings WHERE tenant_id = ? ORDER BY category ASC, rule_key ASC");
    $stmtR->execute([$GLOBAL_TENANT_ID]);
    $rules = $stmtR->fetchAll(PDO::FETCH_ASSOC);

    $stmtL = $pdo->prepare("SELECT * FROM alert_logs WHERE tenant_id = ? ORDER BY severity DESC, id DESC");
    $stmtL->execute([$GLOBAL_TENANT_ID]);
    $logs = $stmtL->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$red_count = 0; $yellow_count = 0; $enabled_rules = 0;
foreach ($logs as $l) {
    if (($l['severity'] ?? '') === 'RED') $red_count++;
    else $yellow_count++;
}
foreach ($rules as $r) {
    if ($r['is_enabled']) $enabled_rules++;
}

// تقسيم التنبيهات حسب الأقسام التسعة المعتمدة للقمة العالمية
$sections = [
    'MASTER' => [
        'id' => 'sec-master',
        'category' => 'MASTER',
        'title' => '🏛️ البيانات الأساسية وتعريفات الأصناف والعملاء والخزائن',
        'screens' => 'البيانات الأساسية master-data.php / بطاقات الأصناف والعملاء والموردين',
        'icon' => 'fa-database',
        'color' => '#38bdf8',
        'border' => 'rgba(56, 189, 248, 0.4)',
        'rules' => []
    ],
    'INVENTORY' => [
        'id' => 'sec-inventory',
        'category' => 'INVENTORY',
        'title' => '🧠 المخازن والأصناف والذكاء التحليلي وحركة البضائع',
        'screens' => 'تقرير وإدارة المخزون inventory-report.php / المخزون الذكي والرواكد smart_inventory_report.php / الجرد والعنابر',
        'icon' => 'fa-warehouse',
        'color' => '#a78bfa',
        'border' => 'rgba(167, 139, 250, 0.4)',
        'rules' => []
    ],
    'SALES' => [
        'id' => 'sec-sales',
        'category' => 'SALES',
        'title' => '🛒 شاشات المبيعات وفواتير البيع ونقاط البيع POS والكاشير',
        'screens' => 'المبيعات المباشرة direct-sales.php / فواتير المبيعات sales-invoice.php / الفاتورة الاحترافية reserved-sales.php / طباعة الكاشير sales-invoice.php',
        'icon' => 'fa-cash-register',
        'color' => '#22d3ee',
        'border' => 'rgba(34, 211, 238, 0.4)',
        'rules' => []
    ],
    'PURCHASE' => [
        'id' => 'sec-purchase',
        'category' => 'PURCHASE',
        'title' => '📦 شاشات المشتريات وأوامر التوريد وسلاسل الإمداد والمصانع',
        'screens' => 'المشتريات purchase.php / أوامر الشراء purchase-receipt.php / المطابقة الثلاثية 3-Way',
        'icon' => 'fa-truck-ramp-box',
        'color' => '#fb923c',
        'border' => 'rgba(251, 146, 60, 0.4)',
        'rules' => []
    ],
    'FINANCE' => [
        'id' => 'sec-finance',
        'category' => 'FINANCE',
        'title' => '💰 شاشات الخزينة والمصارف وسندات القبض والصرف وإدارة النقد',
        'screens' => 'سند الصرف الفردي single-cash-payment.php / سند الصرف المتعدد multi-cash-payment.php / سند القبض single-cash-receipt.php / مركز السندات vouchers-hub.php / التدفقات cashflow_modern.php',
        'icon' => 'fa-vault',
        'color' => '#34d399',
        'border' => 'rgba(52, 211, 153, 0.4)',
        'rules' => []
    ],
    'CREDIT' => [
        'id' => 'sec-credit',
        'category' => 'CREDIT',
        'title' => '👥 شاشات العملاء والمديونيات وسلوك السداد والتحصيل',
        'screens' => 'لوحة الائتمان credit_limits_dashboard.php / انكشاف العملاء customer_exposure.php / ركود العملاء customer_churn.php',
        'icon' => 'fa-users-gear',
        'color' => '#fbbf24',
        'border' => 'rgba(251, 191, 36, 0.4)',
        'rules' => []
    ],
    'SECURITY' => [
        'id' => 'sec-security',
        'category' => 'SECURITY',
        'title' => '🛡️ شاشات الأمان والرقابة ومنع التلاعب وحماية البيانات DLP وفصل المهام SoD',
        'screens' => 'لوحة التحكم magaiees_unified_dashboard.php / الإعدادات والنسخ الاحتياطي settings.php / دفتر الأستاذ general-ledger.php / سجل التدقيق المحاسبي',
        'icon' => 'fa-shield-halved',
        'color' => '#f87171',
        'border' => 'rgba(248, 113, 113, 0.4)',
        'rules' => []
    ],
    'HR' => [
        'id' => 'sec-hr',
        'category' => 'HR',
        'title' => '⏱️ شاشات المستخدمين والورديات وساعات الحضور والانصراف',
        'screens' => 'إدارة الورديات vouchers-hub.php / شاشة الدخول login.php / إعدادات المستخدمين settings.php',
        'icon' => 'fa-user-clock',
        'color' => '#e879f9',
        'border' => 'rgba(232, 121, 249, 0.4)',
        'rules' => []
    ],
    'FIXEDASSETS' => [
        'id' => 'sec-fixedassets',
        'category' => 'FIXEDASSETS',
        'title' => '🏢 شاشات الأصول الثابتة والإهلاك والضرائب والتقارير السرية',
        'screens' => 'سجل الأصول master-data.php / التقارير المالية analytics.php / قائمة الدخل financial-reports.php',
        'icon' => 'fa-building-columns',
        'color' => '#f472b6',
        'border' => 'rgba(244, 114, 182, 0.4)',
        'rules' => []
    ]
];

$screenFixMap = [
    'pos-invoice-print.php' => 'sales-invoice.php',
    'pro-invoice.php' => 'reserved-sales.php',
    'sales.php' => 'sales-invoice.php',
    'purchase-order.php' => 'purchase-receipt.php',
    'general_ledger_v2.php' => 'general-ledger.php',
    'income_statement_v2.php' => 'financial-reports.php',
    'treasury_dashboard.php' => 'vouchers-hub.php'
];
foreach ($rules as $r) {
    if (!empty($r['screen_file'])) {
        $r['screen_file'] = str_replace(array_keys($screenFixMap), array_values($screenFixMap), $r['screen_file']);
    }
    $cat = $r['category'];
    if ($cat === 'SUPPLY') $cat = 'PURCHASE';
    if (isset($sections[$cat])) {
        $sections[$cat]['rules'][] = $r;
    } else {
        $sections['SECURITY']['rules'][] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<script src="js/lang.js"></script>
<script>
(function(){
    var l = localStorage.getItem("erp_lang") || "ar";
    if(l==="en") {
        document.documentElement.setAttribute("dir","ltr");
        document.documentElement.setAttribute("lang","en");
    }
})();
</script>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مصفوفة الرقابة وإدارة التنبيهات العالمية Titanium (88 قاعدة) | السيطرة ERP</title>

    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <link rel="stylesheet" href="css/design-system.css">
    <link rel="stylesheet" href="css/theme.css">
    <link rel="stylesheet" href="css/components.css?v=20260723_v14">
    <link rel="stylesheet" href="css/tailwind.min.css">
    <link rel="stylesheet" href="css/all.min.css">
    <link rel="stylesheet" href="css/all.min.css?v=2027" crossorigin="anonymous" referrerpolicy="no-referrer">

    <style>
        :root {
            --bg-color: #050308;
            --surface: rgba(14, 10, 24, 0.85);
            --border-glass: rgba(255, 255, 255, 0.1);
            --text-main: #ffffff;
            --text-muted: #94a3b8;
            --theme-danger: #f43f5e;
            --theme-warning: #f59e0b;
            --theme-success: #10b981;
            --theme-info: #38bdf8;
        }

        :root.light-theme {
            --bg-color: #f8fafc;
            --surface: #ffffff;
            --border-glass: #000000;
            --text-main: #000000;
            --text-muted: #334155;
        }

        body {
            background-color: var(--bg-color);
            margin: 0; padding: 0;
            min-height: 100vh;
            font-family: 'Cairo', 'Tajawal', sans-serif;
            color: var(--text-main);
            overflow-x: hidden;
        }

        .ambient-bg {
            position: fixed; top: 0; left: 0; width: 100%; height: 100vh;
            overflow: hidden; z-index: -1; pointer-events: none;
            background: radial-gradient(circle at 50% 50%, #0c0812 0%, #000000 100%);
        }

        .alarm-master-wrapper {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 auto !important;
            padding: 10px 15px 60px 15px !important;
            box-sizing: border-box !important;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .stat-card-v4 {
            background: var(--surface);
            border: 2px solid var(--border-glow, rgba(255, 255, 255, 0.1));
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.3s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.3s cubic-bezier(0.16, 1, 0.3, 1), color 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
            /* gpu-opt */
        }

        .stat-card-v4:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px var(--border-glow, rgba(239, 68, 68, 0.3));
        }

        .stat-card-v4::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 3.5px;
            background: linear-gradient(90deg, transparent, var(--bar-color, #ef4444), transparent);
        }

        /* ── أزرار التبويبات العشرة البارزة ثلاثية الأبعاد (3D Prominent Centered Buttons) ── */
        .pillar-card {
            padding: 16px 10px;
            border-radius: 22px;
            min-height: 135px;
            cursor: pointer;
            transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.35s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.35s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.35s cubic-bezier(0.16, 1, 0.3, 1), color 0.35s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            border: 2.5px solid var(--p-border, rgba(255, 255, 255, 0.15));
            background: linear-gradient(145deg, rgba(20, 27, 45, 0.92), rgba(10, 15, 28, 0.98));
            color: #ffffff;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5), inset 0 1px 2px rgba(255, 255, 255, 0.15), 0 0 15px var(--p-glow, transparent);
            position: relative;
            overflow: hidden;
            /* gpu-opt */
        }

        .pillar-card:hover {
            transform: translateY(-6px) scale(1.02);
            border-color: var(--p-color, #38bdf8);
            box-shadow: 0 18px 35px rgba(0, 0, 0, 0.6), 0 0 25px var(--p-color);
        }

        .pillar-card.active {
            background: linear-gradient(145deg, rgba(244, 63, 94, 0.35), rgba(225, 29, 72, 0.5)) !important;
            border-color: #f43f5e !important;
            box-shadow: 0 15px 35px rgba(244, 63, 94, 0.55), 0 0 30px #f43f5e !important;
            transform: translateY(-4px) scale(1.03);
        }

        .pillar-icon-box {
            font-size: 2rem;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            filter: drop-shadow(0 4px 10px var(--p-color, #38bdf8));
            transition: transform 0.3s ease, opacity 0.3s ease, background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
        }

        .pillar-card:hover .pillar-icon-box {
            transform: scale(1.15);
        }

        .pillar-title {
            font-size: 1.12rem;
            font-weight: 900;
            color: #ffffff;
            letter-spacing: -0.3px;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.8);
            margin: 2px 0;
            line-height: 1.2;
        }

        .pillar-subtitle {
            font-size: 0.72rem;
            color: #94a3b8;
            font-weight: 700;
            margin-bottom: 6px;
            white-space: nowrap;
        }

        .pillar-badge {
            font-size: 0.75rem;
            font-weight: 900;
            padding: 3px 12px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #ffffff;
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.3);
        }

        /* ── كروت التنبيهات التفصيلية الفردية (واحدة تلو الأخرى) ── */
        .alert-detail-card {
            background: rgba(15, 23, 42, 0.8);
            border: 2px solid var(--card-border, rgba(255, 255, 255, 0.08));
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            transition: transform 0.25s ease, opacity 0.25s ease, background-color 0.25s ease, border-color 0.25s ease, color 0.25s ease;
            /* gpu-opt */
        }

        .alert-detail-card:hover {
            border-color: var(--card-color, #38bdf8);
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.45);
        }

        .alert-preview-box {
            background: rgba(0, 0, 0, 0.45);
            border: 1.5px dashed var(--card-color, #38bdf8);
            border-radius: 14px;
            padding: 12px 16px;
            margin: 12px 0;
            font-size: 0.88rem;
            font-weight: 800;
            line-height: 1.5;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .ios-switch {
            position: relative;
            display: inline-block;
            width: 56px;
            height: 30px;
            flex-shrink: 0;
            margin: 0;
        }

        .ios-switch input { opacity: 0; width: 0; height: 0; }

        .ios-slider {
            position: absolute; cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #334155;
            transition: 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            border-radius: 34px;
            border: 1.5px solid rgba(255, 255, 255, 0.2);
        }

        .ios-slider:before {
            position: absolute; content: "";
            height: 22px; width: 22px;
            left: 4px; bottom: 2.5px;
            background-color: white;
            transition: 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            border-radius: 50%;
            box-shadow: 0 2px 6px rgba(0,0,0,0.4);
        }

        input:checked + .ios-slider {
            background-color: #10b981;
            border-color: #10b981;
            box-shadow: 0 0 16px rgba(16, 185, 129, 0.7);
        }

        input:checked + .ios-slider:before {
            transform: translateX(26px);
        }

        .section-block {
            background: var(--surface);
            border: 2px solid var(--border-color, rgba(255, 255, 255, 0.1));
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
            /* gpu-opt */
            margin-bottom: 26px;
            transition: transform 0.3s ease, opacity 0.3s ease, background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
        }

        /* ═══════════════════════════════════════════════════════════════════
           🛡️ TITANIUM ALARM COMMAND BAR (شريط التحكم والرقابة التنفيذي الفاخر)
           ═══════════════════════════════════════════════════════════════════ */
        .alarm-command-bar {
            position: relative;
            background: 
                linear-gradient(135deg, rgba(15, 23, 42, 0.96) 0%, rgba(20, 26, 48, 0.94) 50%, rgba(13, 17, 34, 0.98) 100%) padding-box,
                linear-gradient(135deg, rgba(244, 63, 94, 0.75) 0%, rgba(139, 92, 246, 0.55) 35%, rgba(56, 189, 248, 0.45) 70%, rgba(16, 185, 129, 0.45) 100%) border-box;
            border: 2px solid transparent;
            border-radius: 22px;
            /* gpu-opt */
            /* gpu-opt */
            padding: 18px 24px;
            box-shadow: 
                0 18px 45px rgba(0, 0, 0, 0.65),
                0 0 35px rgba(244, 63, 94, 0.15),
                inset 0 1px 1px rgba(255, 255, 255, 0.15),
                inset 0 -1px 1px rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            margin-top: 36px;
            margin-bottom: 24px;
            z-index: 10;
            overflow: hidden;
            transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.35s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.35s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.35s cubic-bezier(0.16, 1, 0.3, 1), color 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .alarm-command-bar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 3%;
            right: 3%;
            height: 2px;
            background: linear-gradient(90deg, 
                transparent 0%, 
                rgba(244, 63, 94, 0.95) 20%, 
                rgba(139, 92, 246, 0.95) 50%, 
                rgba(56, 189, 248, 0.9) 80%, 
                transparent 100%
            );
            border-radius: 2px;
            pointer-events: none;
            box-shadow: 0 0 14px rgba(244, 63, 94, 0.7);
        }

        .alarm-command-bar:hover {
            box-shadow: 
                0 22px 52px rgba(0, 0, 0, 0.75),
                0 0 42px rgba(244, 63, 94, 0.25),
                inset 0 1px 1px rgba(255, 255, 255, 0.25);
            transform: translateY(-1px);
        }

        .alarm-cmd-brand {
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
            flex: 1 1 540px;
        }

        .alarm-cmd-icon {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            background: linear-gradient(135deg, #f43f5e 0%, #be123c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #ffffff;
            box-shadow: 0 8px 22px rgba(244, 63, 94, 0.45), inset 0 1px 2px rgba(255, 255, 255, 0.35);
            flex-shrink: 0;
            transition: transform 0.35s ease, box-shadow 0.35s ease;
        }

        .alarm-command-bar:hover .alarm-cmd-icon {
            transform: scale(1.06) rotate(-3deg);
            box-shadow: 0 10px 28px rgba(244, 63, 94, 0.6);
        }

        .alarm-cmd-info {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }

        .alarm-cmd-header {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .alarm-cmd-title {
            font-size: 1.35rem;
            font-weight: 900;
            color: #ffffff;
            letter-spacing: -0.4px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.6);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            line-height: 1.25;
        }

        .alarm-badge-titanium {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.72rem;
            font-weight: 900;
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, rgba(244, 63, 94, 0.22), rgba(139, 92, 246, 0.28));
            color: #fda4af;
            border: 1px solid rgba(244, 63, 94, 0.45);
            padding: 3px 10px;
            border-radius: 999px;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        .alarm-badge-count {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.72rem;
            font-weight: 800;
            background: rgba(16, 185, 129, 0.16);
            color: #6ee7b7;
            border: 1px solid rgba(16, 185, 129, 0.35);
            padding: 3px 10px;
            border-radius: 999px;
        }

        .alarm-cmd-sub {
            font-size: 0.82rem;
            color: #94a3b8;
            font-weight: 600;
            line-height: 1.6;
            margin: 0;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }

        .alarm-chip {
            display: inline-flex;
            align-items: center;
            font-size: 0.74rem;
            font-weight: 800;
            padding: 1.5px 7px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            letter-spacing: -0.2px;
        }

        /* ── مجموعة الأزرار التنفيذية الفاخرة (Executive Action Toolbar) ── */
        .alarm-cmd-actions {
            display: flex;
            align-items: center;
            gap: 9px;
            flex-wrap: wrap;
        }

        .alarm-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-family: inherit;
            font-size: 0.82rem;
            font-weight: 800;
            padding: 9px 15px;
            border-radius: 13px;
            cursor: pointer;
            transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.25s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.25s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.25s cubic-bezier(0.16, 1, 0.3, 1), color 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            white-space: nowrap;
            user-select: none;
            outline: none;
            text-decoration: none;
        }

        .alarm-btn:active {
            transform: scale(0.97);
        }

        /* 1. زر تفعيل الكل (Emerald) */
        .alarm-btn-success {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.18) 0%, rgba(5, 150, 105, 0.28) 100%);
            border: 1.5px solid rgba(52, 211, 153, 0.55);
            color: #34d399;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.18);
        }
        .alarm-btn-success:hover {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.3) 0%, rgba(5, 150, 105, 0.42) 100%);
            border-color: #34d399;
            color: #ffffff;
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.35);
            transform: translateY(-1.5px);
        }

        /* 2. زر تعطيل وتجاوز الكل (Rose) */
        .alarm-btn-danger {
            background: linear-gradient(135deg, rgba(244, 63, 94, 0.15) 0%, rgba(225, 29, 72, 0.25) 100%);
            border: 1.5px solid rgba(251, 113, 133, 0.48);
            color: #fb7185;
            box-shadow: 0 4px 14px rgba(244, 63, 94, 0.18);
        }
        .alarm-btn-danger:hover {
            background: linear-gradient(135deg, rgba(244, 63, 94, 0.28) 0%, rgba(225, 29, 72, 0.4) 100%);
            border-color: #fb7185;
            color: #ffffff;
            box-shadow: 0 6px 20px rgba(244, 63, 94, 0.35);
            transform: translateY(-1.5px);
        }

        /* 3. زر طباعة المصفوفة (Slate) */
        .alarm-btn-neutral {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.85) 0%, rgba(15, 23, 42, 0.95) 100%);
            border: 1.5px solid rgba(148, 163, 184, 0.4);
            color: #f1f5f9;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }
        .alarm-btn-neutral:hover {
            background: linear-gradient(135deg, rgba(51, 65, 85, 0.9) 0%, rgba(30, 41, 59, 0.95) 100%);
            border-color: #cbd5e1;
            color: #ffffff;
            box-shadow: 0 6px 18px rgba(148, 163, 184, 0.25);
            transform: translateY(-1.5px);
        }

        /* 4. زر معاينة قبل الطباعة (Cyan) */
        .alarm-btn-preview {
            background: linear-gradient(135deg, rgba(6, 182, 212, 0.18) 0%, rgba(14, 165, 233, 0.28) 100%);
            border: 1.5px solid rgba(56, 189, 248, 0.55);
            color: #38bdf8;
            box-shadow: 0 4px 14px rgba(6, 182, 212, 0.18);
        }
        .alarm-btn-preview:hover {
            background: linear-gradient(135deg, rgba(6, 182, 212, 0.32) 0%, rgba(14, 165, 233, 0.42) 100%);
            border-color: #38bdf8;
            color: #ffffff;
            box-shadow: 0 6px 20px rgba(6, 182, 212, 0.35);
            transform: translateY(-1.5px);
        }

        /* 5. زر فحص حي الآن (Crimson Pulse) */
        .alarm-btn-pulse {
            background: linear-gradient(135deg, #f43f5e 0%, #e11d48 50%, #be123c 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.25);
            color: #ffffff;
            box-shadow: 0 4px 18px rgba(244, 63, 94, 0.45);
        }
        .alarm-btn-pulse:hover {
            background: linear-gradient(135deg, #fb7185 0%, #f43f5e 50%, #e11d48 100%);
            box-shadow: 0 6px 24px rgba(244, 63, 94, 0.65);
            transform: translateY(-1.5px);
        }

        .alarm-pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #ffffff;
            display: inline-block;
            box-shadow: 0 0 8px #ffffff;
            animation: alarmRadarPulse 1.8s infinite;
        }

        @keyframes alarmRadarPulse {
            0% { transform: scale(0.9); opacity: 0.8; }
            50% { transform: scale(1.35); opacity: 1; box-shadow: 0 0 12px #ffffff; }
            100% { transform: scale(0.9); opacity: 0.8; }
        }

        /* ── الوضع الفاتح (Light Theme Overrides) ── */
        :root.light-theme .alarm-command-bar {
            background: 
                linear-gradient(145deg, #ffffff 0%, #f8fafc 100%) padding-box,
                linear-gradient(135deg, rgba(244, 63, 94, 0.65) 0%, rgba(139, 92, 246, 0.5) 35%, rgba(56, 189, 248, 0.45) 70%, rgba(16, 185, 129, 0.45) 100%) border-box !important;
            border: 2px solid transparent !important;
            box-shadow: 
                0 10px 28px rgba(15, 23, 42, 0.08),
                0 0 20px rgba(244, 63, 94, 0.1),
                inset 0 1px 1px rgba(255, 255, 255, 1) !important;
        }
        :root.light-theme .alarm-cmd-title {
            color: #0f172a !important;
            text-shadow: none !important;
        }
        :root.light-theme .alarm-cmd-sub {
            color: #475569 !important;
        }
        :root.light-theme .alarm-chip {
            background: rgba(15, 23, 42, 0.05) !important;
            border-color: rgba(15, 23, 42, 0.12) !important;
        }
        :root.light-theme .alarm-btn-neutral {
            background: #f1f5f9 !important;
            color: #0f172a !important;
            border-color: #cbd5e1 !important;
        }
        html[data-magaies-theme="warm_cream"],
        body[data-magaies-theme="warm_cream"] {
            --bg-color: #f5efe6 !important;
            --surface: #fbf7f0 !important;
            --border-glass: rgba(120, 90, 60, 0.28) !important;
            --text-main: #2c221e !important;
            --text-muted: #5c4938 !important;
        }
        html[data-magaies-theme="ultra_white"],
        body[data-magaies-theme="ultra_white"] {
            --bg-color: #f8fafc !important;
            --surface: #ffffff !important;
            --border-glass: rgba(15, 23, 42, 0.2) !important;
            --text-main: #0f172a !important;
            --text-muted: #334155 !important;
        }
        html[data-magaies-theme="exec_gray"],
        body[data-magaies-theme="exec_gray"] {
            --bg-color: #e2e8f0 !important;
            --surface: #f8fafc !important;
            --border-glass: rgba(15, 23, 42, 0.22) !important;
            --text-main: #0f172a !important;
            --text-muted: #334155 !important;
        }
        html[data-magaies-theme="warm_cream"] .ambient-bg,
        html[data-magaies-theme="ultra_white"] .ambient-bg,
        html[data-magaies-theme="exec_gray"] .ambient-bg,
        :root.light-theme .ambient-bg {
            display: none !important;
        }
        html[data-magaies-theme="warm_cream"] .alarm-command-bar,
        html[data-magaies-theme="ultra_white"] .alarm-command-bar,
        html[data-magaies-theme="exec_gray"] .alarm-command-bar,
        html[data-magaies-theme="warm_cream"] .section-block,
        html[data-magaies-theme="ultra_white"] .section-block,
        html[data-magaies-theme="exec_gray"] .section-block,
        html[data-magaies-theme="warm_cream"] .alert-detail-card,
        html[data-magaies-theme="ultra_white"] .alert-detail-card,
        html[data-magaies-theme="exec_gray"] .alert-detail-card,
        html[data-magaies-theme="warm_cream"] .pillar-card,
        html[data-magaies-theme="ultra_white"] .pillar-card,
        html[data-magaies-theme="exec_gray"] .pillar-card {
            background: var(--surface) !important;
            color: var(--text-main) !important;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.07) !important;
        }
        html[data-magaies-theme="warm_cream"] .alarm-cmd-title,
        html[data-magaies-theme="ultra_white"] .alarm-cmd-title,
        html[data-magaies-theme="exec_gray"] .alarm-cmd-title,
        html[data-magaies-theme="warm_cream"] .pillar-title,
        html[data-magaies-theme="ultra_white"] .pillar-title,
        html[data-magaies-theme="exec_gray"] .pillar-title,
        html[data-magaies-theme="warm_cream"] h3,
        html[data-magaies-theme="ultra_white"] h3,
        html[data-magaies-theme="exec_gray"] h3 {
            color: var(--text-main) !important;
            text-shadow: none !important;
        }
    </style>
</head>

<body class="no-page-transition">

    <div class="ambient-bg"></div>

    <div class="alarm-master-wrapper">
        
        <?php include "includes/header.php"; ?>

        <!-- 🌟 TITANIUM EXECUTIVE ALARM COMMAND BAR (منظومة الرقابة والتنبيهات الموحدة) 🌟 -->
        <div class="alarm-command-bar no-print">
            <div class="alarm-cmd-brand">
                <div class="alarm-cmd-icon">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div class="alarm-cmd-info">
                    <div class="alarm-cmd-header">
                        <h1 class="alarm-cmd-title">مصفوفة الرقابة وإدارة التنبيهات العالمية</h1>
                        <span class="alarm-badge-titanium"><i class="fa-solid fa-microchip"></i> Titanium V8</span>
                        <span class="alarm-badge-count"><i class="fa-solid fa-list-check"></i> 88 قاعدة معتمدة</span>
                    </div>
                    <div class="alarm-cmd-sub">
                        <span>منظومة رقابة ومكافحة احتيال استباقية عالمية تتفوق على أعتى البرامج</span>
                        <span class="alarm-chip text-rose-400">DLP</span>
                        <span class="alarm-chip text-amber-400">فصل المهام SoD</span>
                        <span class="alarm-chip text-cyan-400">فتح الدرج</span>
                        <span class="alarm-chip text-emerald-400">المطابقة الثلاثية 3-Way</span>
                        <span class="alarm-chip text-purple-400">حظر الحذف</span>
                        <span class="alarm-chip text-sky-400">الذكاء السلوكي</span>
                    </div>
                </div>
            </div>

            <!-- مجموعة الأزرار التنفيذية الفاخرة المنسقة -->
            <div class="alarm-cmd-actions">
                <button type="button" onclick="window.openAlarmAIPredictiveCenter()" class="alarm-btn" style="background:linear-gradient(135deg,#8b5cf6,#6d28d9); color:#fff; border:1px solid rgba(192,132,252,0.6); box-shadow:0 6px 20px rgba(139,92,246,0.35);" title="فتح مركز التنبؤ بالمخاطر والذكاء الاصطناعي الشامل (40 مؤشراً رقابياً واستباقياً)">
                    <i class="fa-solid fa-robot"></i>
                    <span>🤖 الحارس الذكي والتنبؤ بالمخاطر AI (40 فحصاً)</span>
                </button>
                <button type="button" onclick="window.exportAlarmMatrixAndViolationsExcel()" class="alarm-btn alarm-btn-preview" title="تصدير مصفوفة التنبيهات والإنذارات الحية إلى ملف Excel">
                    <i class="fa-solid fa-file-excel"></i>
                    <span>📤 تصدير Excel</span>
                </button>
                <button type="button" onclick="window.shareFullAlarmSummaryWhatsApp()" class="alarm-btn alarm-btn-success" title="إرسال التقرير التنفيذي للإنذارات عبر واتساب للإدارة">
                    <i class="fa-brands fa-whatsapp"></i>
                    <span>📲 تقرير واتساب</span>
                </button>
                <button type="button" onclick="bulkToggle('ALL', 1)" class="alarm-btn alarm-btn-success" title="تفعيل جميع قواعد الرقابة الـ 88 فورياً">
                    <i class="fa-solid fa-check-double"></i>
                    <span>تفعيل الكل (88 قاعدة)</span>
                </button>
                <button type="button" onclick="bulkToggle('ALL', 0)" class="alarm-btn alarm-btn-danger" title="تعطيل وتجاوز جميع القواعد مؤقتاً">
                    <i class="fa-solid fa-ban"></i>
                    <span>تعطيل وتجاوز الكل</span>
                </button>
                <button type="button" onclick="if (typeof window.prepareForPrint === 'function') window.prepareForPrint(); window.print();" class="alarm-btn alarm-btn-preview" title="معاينة تقرير مصفوفة الرقابة قبل الطباعة">
                    <i class="fa-solid fa-eye"></i>
                    <span>معاينة قبل الطباعة</span>
                </button>
                <button type="button" onclick="window.print();" class="alarm-btn alarm-btn-neutral" title="طباعة مصفوفة الرقابة والتنبيهات المباشرة">
                    <i class="fa-solid fa-print"></i>
                    <span>طباعة المصفوفة</span>
                </button>
                <button type="button" onclick="refreshLiveEngine()" class="alarm-btn alarm-btn-pulse" title="إجراء فحص جنائي ورقابي حي ومباشر لكافة الشاشات الآن">
                    <span class="alarm-pulse-dot"></span>
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span>فحص حي الآن</span>
                </button>
            </div>
        </div>

        <!-- 🔗 شريط الربط الشامل مع جميع شاشات وتقارير النظام 360° 🔗 -->
        <div class="no-print" style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; padding:10px 14px; border-radius:16px; background:rgba(15,23,42,0.85); border:1.5px solid rgba(244,63,94,0.35);">
            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                <span style="font-size:0.78rem; font-weight:900; color:#fda4af;">🛡️ الانتقال السريع للشاشات والتقارير الخاضعة للحراسة:</span>
                <a href="magaiees_unified_dashboard.php" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-900 text-sky-300 border border-sky-500/30 hover:bg-slate-800">🏠 لوحة التحكم</a>
                <a href="master-data.php" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-900 text-cyan-300 border border-cyan-500/30 hover:bg-slate-800">🏛️ البيانات الأساسية</a>
                <a href="sales-invoice.php" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-900 text-emerald-300 border border-emerald-500/30 hover:bg-slate-800">🛒 المبيعات</a>
                <a href="purchase.php" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-900 text-orange-300 border border-orange-500/30 hover:bg-slate-800">🚛 المشتريات</a>
                <a href="inventory-report.php" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-900 text-purple-300 border border-purple-500/30 hover:bg-slate-800">📦 مركز المخازن</a>
                <a href="vouchers-hub.php" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-900 text-teal-300 border border-teal-500/30 hover:bg-slate-800">💰 مركز السندات</a>
                <a href="checks-cycle.php" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-900 text-amber-300 border border-amber-500/30 hover:bg-slate-800">📝 دورة الشيكات</a>
                <a href="balances_modern_hub.php" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-900 text-lime-300 border border-lime-500/30 hover:bg-slate-800">⚖️ الأرصدة والمقاصة</a>
                <a href="credit_limits_dashboard.php" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-900 text-rose-300 border border-rose-500/30 hover:bg-slate-800">🚨 مراقبة الائتمان</a>
                <a href="audit-log.php" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-900 text-pink-300 border border-pink-500/30 hover:bg-slate-800">🕵️ سجل الرقابة الجنائي</a>
                <a href="ai_executive_advisor.php" class="px-2.5 py-1 rounded-lg text-xs font-black bg-purple-950/80 text-purple-200 border border-purple-400/40 hover:bg-purple-900">🧠 المستشار التنفيذي AI</a>
            </div>
        </div>

        <!-- 📊 KPI SUMMARY CARDS 📊 -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="stat-card-v4" style="--border-glow: rgba(239, 68, 68, 0.4); --bar-color: #ef4444;">
                <span class="text-xs text-rose-400 font-bold block">🚨 الإنذارات الحرجـة النشطة</span>
                <span class="text-3xl font-black text-rose-400 mt-2 block" id="kpi-red-count"><?php echo $red_count; ?></span>
                <span class="text-xs text-rose-400/80 mt-1 block">مخاطر تتطلب معالجة فورية</span>
            </div>

            <div class="stat-card-v4" style="--border-glow: rgba(245, 158, 11, 0.4); --bar-color: #f59e0b;">
                <span class="text-xs text-amber-400 font-bold block">⚠️ التحذيرات والتنبيهات المتوسطة</span>
                <span class="text-3xl font-black text-amber-400 mt-2 block" id="kpi-yellow-count"><?php echo $yellow_count; ?></span>
                <span class="text-xs text-amber-400/80 mt-1 block">تنبيهات للمتابعة الدورية</span>
            </div>

            <div class="stat-card-v4" style="--border-glow: rgba(16, 185, 129, 0.4); --bar-color: #10b981;">
                <span class="text-xs text-emerald-400 font-bold block">⚙️ التنبيهات المفعلة بالنظام</span>
                <span class="text-3xl font-black text-emerald-400 mt-2 block" id="kpi-enabled-rules"><?php echo $enabled_rules; ?> / <?php echo count($rules); ?></span>
                <span class="text-xs text-emerald-400/80 mt-1 block">تنبيهات نشطة تعمل في الشاشات</span>
            </div>

            <div class="stat-card-v4" style="--border-glow: rgba(56, 189, 248, 0.4); --bar-color: #38bdf8;">
                <span class="text-xs text-sky-400 font-bold block">🏢 الأقسام الخاضعة للرقابة</span>
                <span class="text-3xl font-black text-sky-400 mt-2 block">9 قطاعات</span>
                <span class="text-xs text-slate-400 mt-1 block">شاملة الـ DLP والأصول والـ SoD</span>
            </div>
        </div>

        <!-- 🎛️ 10 PROMINENT CENTERED 3D PILLARS NAVIGATION 🎛️ -->
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 lg:grid-cols-10 gap-3" id="pillars-container">
            
            <!-- 1. الكل -->
            <div class="pillar-card active" style="--p-color:#f43f5e; --p-border:rgba(244,63,94,0.6); --p-glow:rgba(244,63,94,0.3);" onclick="filterPillar('ALL', this)">
                <div class="pillar-icon-box"><i class="fa-solid fa-layer-group text-rose-400"></i></div>
                <div class="pillar-title">🌟 الكـل</div>
                <div class="pillar-subtitle">عرض جميع التنبيهات</div>
                <span class="pillar-badge">88 قاعدة</span>
            </div>

            <!-- 2. الأساسية -->
            <div class="pillar-card" style="--p-color:#38bdf8; --p-border:rgba(56,189,248,0.5); --p-glow:rgba(56,189,248,0.25);" onclick="filterPillar('MASTER', this)">
                <div class="pillar-icon-box"><i class="fa-solid fa-database text-sky-400"></i></div>
                <div class="pillar-title">🏛️ الأساسية</div>
                <div class="pillar-subtitle">الباركود والحدود</div>
                <span class="pillar-badge"><?php echo count($sections['MASTER']['rules']); ?> تنبيهات</span>
            </div>

            <!-- 3. المخازن -->
            <div class="pillar-card" style="--p-color:#a78bfa; --p-border:rgba(167,139,250,0.5); --p-glow:rgba(167,139,250,0.25);" onclick="filterPillar('INVENTORY', this)">
                <div class="pillar-icon-box"><i class="fa-solid fa-warehouse text-purple-400"></i></div>
                <div class="pillar-title">🧠 المخازن</div>
                <div class="pillar-subtitle">الذكاء والرواكد</div>
                <span class="pillar-badge"><?php echo count($sections['INVENTORY']['rules']); ?> تنبيهاً</span>
            </div>

            <!-- 4. المبيعات -->
            <div class="pillar-card" style="--p-color:#22d3ee; --p-border:rgba(34,211,238,0.5); --p-glow:rgba(34,211,238,0.25);" onclick="filterPillar('SALES', this)">
                <div class="pillar-icon-box"><i class="fa-solid fa-cash-register text-cyan-400"></i></div>
                <div class="pillar-title">🛒 المبيعات</div>
                <div class="pillar-subtitle">الكاشير والأسعار</div>
                <span class="pillar-badge"><?php echo count($sections['SALES']['rules']); ?> تنبيهاً</span>
            </div>

            <!-- 5. المشتريات -->
            <div class="pillar-card" style="--p-color:#fb923c; --p-border:rgba(251,146,60,0.5); --p-glow:rgba(251,146,60,0.25);" onclick="filterPillar('PURCHASE', this)">
                <div class="pillar-icon-box"><i class="fa-solid fa-truck-ramp-box text-orange-400"></i></div>
                <div class="pillar-title">📦 المشتريات</div>
                <div class="pillar-subtitle">المطابقة 3-Way</div>
                <span class="pillar-badge"><?php echo count($sections['PURCHASE']['rules']); ?> تنبيهات</span>
            </div>

            <!-- 6. الخزينة -->
            <div class="pillar-card" style="--p-color:#34d399; --p-border:rgba(52,211,153,0.5); --p-glow:rgba(52,211,153,0.25);" onclick="filterPillar('FINANCE', this)">
                <div class="pillar-icon-box"><i class="fa-solid fa-vault text-emerald-400"></i></div>
                <div class="pillar-title">💰 الخزينة</div>
                <div class="pillar-subtitle">السيولة وإدارة النقد</div>
                <span class="pillar-badge"><?php echo count($sections['FINANCE']['rules']); ?> تنبيهاً</span>
            </div>

            <!-- 7. العملاء -->
            <div class="pillar-card" style="--p-color:#fbbf24; --p-border:rgba(251,191,36,0.5); --p-glow:rgba(251,191,36,0.25);" onclick="filterPillar('CREDIT', this)">
                <div class="pillar-icon-box"><i class="fa-solid fa-users-gear text-amber-400"></i></div>
                <div class="pillar-title">👥 العملاء</div>
                <div class="pillar-subtitle">الائتمان والسلوك</div>
                <span class="pillar-badge"><?php echo count($sections['CREDIT']['rules']); ?> تنبيهات</span>
            </div>

            <!-- 8. الأمان DLP -->
            <div class="pillar-card" style="--p-color:#f87171; --p-border:rgba(248,113,113,0.5); --p-glow:rgba(248,113,113,0.25);" onclick="filterPillar('SECURITY', this)">
                <div class="pillar-icon-box"><i class="fa-solid fa-shield-halved text-rose-400"></i></div>
                <div class="pillar-title">🛡️ الأمان DLP</div>
                <div class="pillar-subtitle">منع الحذف و SoD</div>
                <span class="pillar-badge"><?php echo count($sections['SECURITY']['rules']); ?> تنبيهات</span>
            </div>

            <!-- 9. الورديات -->
            <div class="pillar-card" style="--p-color:#e879f9; --p-border:rgba(232,121,249,0.5); --p-glow:rgba(232,121,249,0.25);" onclick="filterPillar('HR', this)">
                <div class="pillar-icon-box"><i class="fa-solid fa-user-clock text-fuchsia-400"></i></div>
                <div class="pillar-title">⏱️ الورديات</div>
                <div class="pillar-subtitle">التأخير والـ HR</div>
                <span class="pillar-badge"><?php echo count($sections['HR']['rules']); ?> تنبيهات</span>
            </div>

            <!-- 10. الأصول -->
            <div class="pillar-card" style="--p-color:#f472b6; --p-border:rgba(244,114,182,0.5); --p-glow:rgba(244,114,182,0.25);" onclick="filterPillar('FIXEDASSETS', this)">
                <div class="pillar-icon-box"><i class="fa-solid fa-building-columns text-pink-400"></i></div>
                <div class="pillar-title">🏢 الأصول</div>
                <div class="pillar-subtitle">الإهلاك والضرائب</div>
                <span class="pillar-badge"><?php echo count($sections['FIXEDASSETS']['rules']); ?> تنبيهات</span>
            </div>
        </div>

        <!-- 🚨 LIVE VIOLATIONS RADAR AT TOP OF SCREEN (رادار الإنذارات والمخالفات الحية المباشر) 🚨 -->
        <div class="section-block" id="live-violations-section" style="--border-color: rgba(244, 63, 94, 0.55);">
            <div class="flex items-center justify-between mb-3 border-b border-slate-800 pb-3 flex-wrap gap-3">
                <div class="flex items-center gap-3 flex-wrap">
                    <h3 class="text-lg font-black text-slate-100 flex items-center gap-2">
                        <span class="alarm-pulse-dot" style="background:#f43f5e;"></span>
                        <i class="fa-solid fa-satellite-dish text-rose-400"></i>
                        رادار الإنذارات والمخالفات الحية المرصودة الآن (فحص مزدوج: السيرفر + حركات المتصفح الحية)
                    </h3>
                    <span class="text-xs font-bold text-rose-400 bg-rose-500/15 px-3 py-1 rounded-lg border border-rose-500/30" id="live-violations-badge">
                        <?php echo count($logs); ?> إنذار نشط
                    </span>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button" onclick="filterLiveRadar('ALL')" id="radar-flt-all" class="px-3 py-1 rounded-xl text-xs font-black bg-rose-600 text-white border border-rose-400">الكل</button>
                    <button type="button" onclick="filterLiveRadar('RED')" id="radar-flt-red" class="px-3 py-1 rounded-xl text-xs font-black bg-slate-900 text-rose-300 border border-rose-500/40">🚨 الحرج فقط</button>
                    <button type="button" onclick="filterLiveRadar('YELLOW')" id="radar-flt-yellow" class="px-3 py-1 rounded-xl text-xs font-black bg-slate-900 text-amber-300 border border-amber-500/40">⚠️ التحذيرات</button>
                    <button type="button" onclick="clearSnoozedAlerts()" class="px-3 py-1 rounded-xl text-xs font-black bg-slate-800 text-sky-300 border border-sky-500/30" title="إظهار التنبيهات التي تم كتمها مؤقتاً">👁️ إظهار المكتومة</button>
                    <button type="button" onclick="runHybridLiveScanner(true)" class="px-3 py-1 rounded-xl text-xs font-black bg-emerald-600/25 text-emerald-300 border border-emerald-500/40">🔄 تحديث الرادار</button>
                </div>
            </div>

            <div id="wa-tray-routing-card" style="margin-bottom:14px; padding:14px 16px; border-radius:16px; background:linear-gradient(135deg,rgba(16,185,129,0.16),rgba(15,23,42,0.95)); border:2px solid rgba(16,185,129,0.5); display:flex; flex-direction:column; gap:10px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                    <div style="font-weight:900; color:#6ee7b7; font-size:0.95rem;">📥 تنبيه رسائل وإشعارات الواتساب الواردة (إرسال صورة الإشعار وبيانات العميل تلقائياً للمحددين أدناه):</div>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <button type="button" onclick="window._mgrAlerts12.alertMap={}; localStorage.setItem(getMgrAlertsKey(), JSON.stringify(window._mgrAlerts12)); fetch('api/inbound_receipts.php?action=save_manager_alerts',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({alertMap:{}})}).catch(()=>{}); window.renderAllRuleCardsSlots12(); renderLiveViolations(window._allHybridAlerts||[]);" style="padding:5px 12px; border-radius:10px; background:rgba(239,68,68,0.18); border:1px solid rgba(239,68,68,0.45); color:#fca5a5; font-size:0.78rem; font-weight:900; cursor:pointer;">🗑️ تفريغ كافة علامات الصح</button>
                        <a href="settings.php" onclick="localStorage.setItem('open_settings_tab','manager-alerts')" style="padding:5px 12px; border-radius:10px; background:rgba(245,158,11,0.2); border:1px solid rgba(245,158,11,0.5); color:#fde68a; font-size:0.78rem; font-weight:900; text-decoration:none;">⚙️ تعريف أرقام الـ 28 مستلم في الإعدادات ↗</a>
                    </div>
                </div>
                <div id="wa-tray-slots-strip"></div>
                <div style="margin-top:6px; padding:10px 12px; border-radius:12px; background:rgba(15,23,42,0.85); border:1.5px solid rgba(56,189,248,0.45); display:flex; flex-direction:column; gap:8px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                        <div style="font-weight:900; color:#7dd3fc; font-size:0.92rem;">📊 التقرير التنفيذي اليومي (ملخص التحصيلات والمعلقات للمحددين أدناه):</div>
                        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                            <label style="display:inline-flex; align-items:center; gap:5px; font-size:0.76rem; font-weight:900; color:#fde68a; background:rgba(245,158,11,0.16); border:1px solid rgba(245,158,11,0.45); padding:4px 9px; border-radius:9px;">
                                ⏰ التوقيت:
                                <input type="time" id="wa-daily-exec-time" value="21:00" onchange="window.saveDailyExecConfig()" style="background:#020617; color:#fde047; border:1px solid #475569; border-radius:6px; padding:1px 5px; font-weight:900; font-size:0.78rem;">
                            </label>
                            <button type="button" id="wa-ai-pattern-global-btn" onclick="window.toggleGlobalAiOption('aiPatternGlobal')" style="padding:5px 10px; border-radius:9px; background:rgba(148,163,184,0.16); border:1.4px solid rgba(148,163,184,0.5); color:#e2e8f0; font-size:0.74rem; font-weight:900; cursor:pointer;">✂️ المقطوع: فردي</button>
                            <button type="button" id="wa-ai-banklock-global-btn" onclick="window.toggleGlobalAiOption('aiBankLockGlobal')" style="padding:5px 10px; border-radius:9px; background:rgba(148,163,184,0.16); border:1.4px solid rgba(148,163,184,0.5); color:#e2e8f0; font-size:0.74rem; font-weight:900; cursor:pointer;">🔒 قفل الحساب: فردي</button>
                            <button type="button" id="wa-ai-supmatch-global-btn" onclick="window.toggleGlobalAiOption('aiSupplierMatchGlobal')" style="padding:5px 10px; border-radius:9px; background:rgba(14,165,233,0.28); border:1.4px solid #38bdf8; color:#bae6fd; font-size:0.74rem; font-weight:900; cursor:pointer;">🚚 تحويلات الموردين: شغّال</button>
                            <button type="button" onclick="window.sendDailyExecSummaryNow(this)" style="padding:5px 12px; border-radius:9px; background:linear-gradient(135deg,#0284c7,#10b981); border:1.4px solid #7dd3fc; color:#ffffff; font-size:0.78rem; font-weight:900; cursor:pointer;">📤 إرسال التقرير اليومي الآن</button>
                        </div>
                    </div>
                    <div id="wa-daily-exec-slots-strip"></div>
                </div>
                <div style="margin-top:6px; padding:10px 12px; border-radius:12px; background:rgba(15,23,42,0.88); border:1.5px solid rgba(168,85,247,0.48); display:flex; flex-direction:column; gap:8px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                        <div style="font-weight:900; color:#d8b4fe; font-size:0.92rem;">👑 تقرير المدير البعيد الشامل وجدولة التنبيهات (مبيعات، مشتريات، تحويلات، يومية وتدفق مالي، وبضائع):</div>
                        <button type="button" onclick="window.sendOpsTradeSummaryNow('all', this)" style="padding:5px 12px; border-radius:9px; background:linear-gradient(135deg,#7c3aed,#2563eb); border:1.4px solid #c4b5fd; color:#fff; font-size:0.76rem; font-weight:900; cursor:pointer;">👑 إرسال تقرير المدير البعيد الآن</button>
                    </div>
                    <div id="wa-ops-cadence-grid" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:8px;"></div>
                </div>
                <div id="wa-delivery-monitor" style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; padding:7px 10px; border-radius:12px; background:rgba(2,6,23,0.7); border:1px dashed rgba(148,163,184,0.3); font-size:0.78rem; font-weight:800; color:#cbd5e1;">📡 مراقبة التسليم: جارٍ التحميل...</div>
                <script>
                (function(){
                    const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
                    async function loadWaDelivery(clearFails){
                        const box = document.getElementById('wa-delivery-monitor'); if (!box) return;
                        try {
                            const tok = localStorage.getItem('authToken') || localStorage.getItem('token') || sessionStorage.getItem('token') || '';
                            const hdrs = tok ? { 'Authorization': 'Bearer ' + tok, 'X-Auth-Token': tok } : {};
                            const url = 'alarm.php?wa_delivery_log=1' + (clearFails ? '&clear_failures=1' : '');
                            const res = await fetch(url, { cache:'no-store', credentials:'same-origin', headers: hdrs });
                            const d = await res.json();
                            if (!d || !d.success) { box.innerHTML = '📡 مراقبة التسليم: متاحة للمدير فقط'; return; }
                            const bad = d.failed_24h > 0;
                            box.style.borderColor = bad ? 'rgba(239,68,68,0.7)' : 'rgba(16,185,129,0.55)';
                            let html = `📡 <span>مراقبة تسليم التنبيهات (24 ساعة):</span> <span style="color:#34d399;">✅ وصلت ${d.sent_24h}</span> <span style="color:${bad?'#f87171':'#94a3b8'};">❌ فشلت ${d.failed_24h}</span>`;
                            html += `<button type="button" onclick="window.reloadWaDeliveryMonitor(false)" style="margin-right:auto; padding:2px 8px; border-radius:7px; background:rgba(56,189,248,0.16); border:1px solid rgba(56,189,248,0.45); color:#7dd3fc; font-size:0.72rem; font-weight:900; cursor:pointer;">🔄 تحديث</button>`;
                            if (bad) {
                                html += `<button type="button" onclick="window.reloadWaDeliveryMonitor(true)" style="padding:2px 8px; border-radius:7px; background:rgba(239,68,68,0.18); border:1px solid rgba(239,68,68,0.45); color:#fca5a5; font-size:0.72rem; font-weight:900; cursor:pointer;">🧹 تصفير الإخفاقات</button>`;
                                html += '<div style="flex-basis:100%; color:#fca5a5; font-weight:700;">' + d.last_failures.map(f => `• ${esc((f.ts||'').slice(11,16))} رقم (${esc(f.slot)}) ${esc(f.phone)} — ${esc(f.error || 'فشل')} (إعادة محاولة تلقائية كل 3 دقائق)`).join('<br>') + '</div>';
                            }
                            box.innerHTML = html;
                        } catch (_) { box.innerHTML = '📡 مراقبة التسليم: تعذر التحميل <button type="button" onclick="window.reloadWaDeliveryMonitor(false)" style="margin-right:8px; padding:2px 8px; border-radius:7px; background:rgba(56,189,248,0.2); border:1px solid #38bdf8; color:#fff; cursor:pointer;">إعادة المحاولة</button>'; }
                    }
                    window.reloadWaDeliveryMonitor = loadWaDelivery;
                    document.addEventListener('DOMContentLoaded', () => loadWaDelivery(false));
                    setInterval(() => loadWaDelivery(false), 60000);
                })();
                </script>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3" id="live-violations-grid"></div>
        </div>

        <!-- Search & Quick Status Filter Bar -->
        <div class="flex flex-wrap items-center gap-3 w-full">
            <div class="relative flex-1 min-w-[260px]">
                <input type="text" id="matrix-search" oninput="searchMatrix(this.value)" placeholder="🔍 ابحث في الـ 118 قاعدة رقابية واستباقية (السيولة، المخزون، المبيعات، المشتريات، الإشعارات، حوكمة المستخدمين)..." class="w-full bg-slate-900 border-2 border-slate-700 rounded-2xl px-5 py-3 text-sm font-bold text-slate-100 outline-none focus:border-rose-500 pr-12 shadow-lg">
                <i class="fa-solid fa-search absolute right-4 top-4 text-slate-400 text-base"></i>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" onclick="filterRuleCardsByState('ALL')" class="px-3.5 py-2.5 rounded-xl text-xs font-black bg-slate-800 text-white border border-slate-600">📋 كل القواعد (118)</button>
                <button type="button" onclick="filterRuleCardsByState('GOV25')" class="px-3.5 py-2.5 rounded-xl text-xs font-black bg-amber-500/20 text-amber-300 border border-amber-400/60">🌟 الاستباقية الجديدة (30)</button>
                <button type="button" onclick="filterRuleCardsByState('ENABLED')" class="px-3.5 py-2.5 rounded-xl text-xs font-black bg-emerald-950/80 text-emerald-300 border border-emerald-500/40">🟢 المفعّلة فقط</button>
                <button type="button" onclick="filterRuleCardsByState('DISABLED')" class="px-3.5 py-2.5 rounded-xl text-xs font-black bg-slate-900 text-slate-400 border border-slate-700">⚫ المعطّلة فقط</button>
            </div>
        </div>

        <!-- 📋 DETAIL SECTIONS WITH CARDS ONE BY ONE 📋 -->
        <?php foreach ($sections as $secKey => $sec): ?>
            <div class="section-block" id="<?php echo $sec['id']; ?>" data-sec-category="<?php echo $sec['category']; ?>" style="--border-color: <?php echo $sec['border']; ?>;">
                
                <!-- Section Title Banner -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-4 mb-5">
                    <div>
                        <h2 class="text-xl md:text-2xl font-black flex items-center gap-3" style="color: <?php echo $sec['color']; ?>;">
                            <i class="fa-solid <?php echo $sec['icon']; ?>"></i>
                            <?php echo $sec['title']; ?>
                            <span class="text-xs bg-white/10 px-3 py-1 rounded-full text-white font-mono font-bold">
                                <?php echo count($sec['rules']); ?> تنبيهات
                            </span>
                        </h2>
                        <div class="text-xs font-bold text-slate-400 mt-1">
                            🏢 الشاشات المرتبطة: <span class="text-slate-200"><?php echo htmlspecialchars($sec['screens']); ?></span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" onclick="bulkToggle('<?php echo $sec['category']; ?>', 1)" class="px-3.5 py-1.5 bg-emerald-600/20 hover:bg-emerald-600/30 text-emerald-300 border border-emerald-500/40 rounded-xl text-xs font-black transition">
                            ✓ تفعيل تنبيهات هذا القسم (<?php echo count($sec['rules']); ?>)
                        </button>
                        <button type="button" onclick="bulkToggle('<?php echo $sec['category']; ?>', 0)" class="px-3.5 py-1.5 bg-rose-600/20 hover:bg-rose-600/30 text-rose-300 border border-rose-500/40 rounded-xl text-xs font-black transition">
                            ✕ تعطيل وتجاوز هذا القسم
                        </button>
                    </div>
                </div>

                <!-- Alert Cards (One by One) -->
                <div class="flex flex-col gap-4">
                    <?php 
                    $cardIdx = 1;
                    foreach ($sec['rules'] as $rule): 
                        $isViolated = false;
                        $violSeverity = '';
                        foreach ($logs as $l) {
                            if (($l['rule_key'] ?? '') === $rule['rule_key']) {
                                $isViolated = true;
                                $violSeverity = $l['severity'];
                                break;
                            }
                        }
                        $warnLabel = !empty($rule['warn_label']) ? $rule['warn_label'] : 'الحد الأدنى / التحذيري';
                        $critLabel = !empty($rule['crit_label']) ? $rule['crit_label'] : 'الحد الأعلى / الحرج';
                        $previewText = !empty($rule['alert_preview']) ? $rule['alert_preview'] : ('⚠️ تنبيه رقابي في ' . $rule['screen_name'] . ': ' . $rule['rule_name']);
                    ?>
                        <div class="alert-detail-card" data-search="<?php echo htmlspecialchars(strtolower($rule['screen_name'] . ' ' . $rule['screen_file'] . ' ' . $rule['rule_name'] . ' ' . $rule['description'] . ' ' . $previewText)); ?>" style="--card-color: <?php echo $sec['color']; ?>; --card-border: <?php echo $sec['border']; ?>;">
                            
                            <!-- Card Header: Title + Screen Link + On/Off Switch -->
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="w-7 h-7 rounded-full bg-white/10 text-white font-black text-xs flex items-center justify-center font-mono">
                                            <?php echo $cardIdx++; ?>
                                        </span>
                                        <h3 class="text-base md:text-lg font-black text-white">
                                            <?php echo htmlspecialchars($rule['rule_name']); ?>
                                        </h3>
                                        <span class="text-[11px] font-mono px-2.5 py-0.5 rounded-lg font-bold" style="background: <?php echo $sec['border']; ?>; color: <?php echo $sec['color']; ?>;">
                                            🏢 <?php echo htmlspecialchars($rule['screen_name']); ?>
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap mt-1.5 mr-9">
                                        <?php
                                        $screenParts = array_filter(array_map('trim', explode('/', $rule['screen_file'])));
                                        foreach ($screenParts as $sp):
                                            $spHref = explode(' ', $sp)[0];
                                        ?>
                                            <a href="<?php echo htmlspecialchars($spHref); ?>" class="inline-flex items-center gap-1 text-xs font-mono font-bold text-sky-300 bg-sky-950/60 border border-sky-500/30 px-2.5 py-0.5 rounded-lg hover:bg-sky-900/70 transition">
                                                📄 <?php echo htmlspecialchars($sp); ?> ↗
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <!-- Big Clear On/Off Switch Button -->
                                <div class="flex items-center gap-3 bg-slate-950/80 px-4 py-2 rounded-2xl border border-slate-800">
                                    <div class="text-left">
                                        <span class="text-[10px] text-slate-400 block font-bold">حالة التنبيه:</span>
                                        <span class="text-xs font-black" id="tstatus-<?php echo $rule['rule_key']; ?>" style="color: <?php echo $rule['is_enabled'] ? '#34d399' : '#94a3b8'; ?>;">
                                            <?php echo $rule['is_enabled'] ? '🟢 مفعّل ويعمل بالشاشة' : '⚫ معطّل ويتم تجاوزه'; ?>
                                        </span>
                                    </div>
                                    <label class="ios-switch">
                                        <input type="checkbox" id="tcheck-<?php echo $rule['rule_key']; ?>" <?php echo $rule['is_enabled'] ? 'checked' : ''; ?> onchange="toggleRuleDetail('<?php echo $rule['rule_key']; ?>', this.checked)">
                                        <span class="ios-slider"></span>
                                    </label>
                                </div>
                            </div>

                            <!-- Alert Preview Box (Exactly what user sees in the screen) -->
                            <div class="alert-preview-box text-amber-300">
                                <span class="text-xl">🔔</span>
                                <div>
                                    <span class="text-[11px] text-slate-400 block font-bold">نص رسالة التنبيه التي تظهر للمستخدم في الشاشة:</span>
                                    <span class="font-black text-sm"><?php echo htmlspecialchars($previewText); ?></span>
                                </div>
                            </div>

                            <!-- Description & Control Purpose -->
                            <p class="text-xs md:text-sm text-slate-300 font-bold leading-relaxed mt-1">
                                <i class="fa-solid fa-circle-info text-sky-400 ml-1"></i>
                                <?php echo htmlspecialchars($rule['description']); ?>
                            </p>

                            <!-- Thresholds Config Row -->
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-4 pt-3 border-t border-slate-800/80 items-center">
                                
                                <!-- ⚠️ Min/Warn Threshold Input -->
                                <div class="flex items-center justify-between gap-2 bg-slate-950/60 p-2.5 rounded-xl border border-slate-800">
                                    <span class="text-xs text-amber-400 font-black">
                                        ⚠️ <?php echo htmlspecialchars($warnLabel); ?>:
                                    </span>
                                    <div class="flex items-center gap-1.5">
                                        <input type="number" step="any" id="twarn-<?php echo $rule['rule_key']; ?>" value="<?php echo (float)$rule['warning_threshold']; ?>" class="w-16 bg-slate-900 border-2 border-amber-500/40 text-center py-1 rounded-lg text-amber-400 font-black text-xs outline-none focus:border-amber-400">
                                        <span class="text-xs text-slate-400 font-mono font-bold"><?php echo htmlspecialchars($rule['unit'] ?? ''); ?></span>
                                    </div>
                                </div>

                                <!-- 🚨 Max/Crit Threshold Input -->
                                <div class="flex items-center justify-between gap-2 bg-slate-950/60 p-2.5 rounded-xl border border-slate-800">
                                    <span class="text-xs text-rose-400 font-black">
                                        🚨 <?php echo htmlspecialchars($critLabel); ?>:
                                    </span>
                                    <div class="flex items-center gap-1.5">
                                        <input type="number" step="any" id="tcrit-<?php echo $rule['rule_key']; ?>" value="<?php echo (float)$rule['critical_threshold']; ?>" class="w-16 bg-slate-900 border-2 border-rose-500/40 text-center py-1 rounded-lg text-rose-400 font-black text-xs outline-none focus:border-rose-400">
                                        <span class="text-xs text-slate-400 font-mono font-bold"><?php echo htmlspecialchars($rule['unit'] ?? ''); ?></span>
                                    </div>
                                </div>

                                <!-- Save Button + Live Status Badge -->
                                <div class="flex items-center gap-2">
                                    <button type="button" onclick="saveThresholdsDetail('<?php echo $rule['rule_key']; ?>')" class="flex-1 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-black transition border border-slate-700 flex items-center justify-center gap-1.5 shadow-md">
                                        💾 حفظ الشروط
                                    </button>
                                    
                                    <?php if (!$rule['is_enabled']): ?>
                                        <span class="text-xs font-black px-3 py-1.5 rounded-xl bg-slate-800 text-slate-400 border border-slate-700 whitespace-nowrap">معطّل ✕</span>
                                    <?php elseif ($isViolated && $violSeverity === 'RED'): ?>
                                        <span class="text-xs font-black px-3 py-1.5 rounded-xl bg-rose-950/80 text-rose-300 border border-rose-500/50 whitespace-nowrap animate-pulse">🚨 خطر نشط!</span>
                                    <?php elseif ($isViolated && $violSeverity === 'YELLOW'): ?>
                                        <span class="text-xs font-black px-3 py-1.5 rounded-xl bg-amber-950/80 text-amber-300 border border-amber-500/50 whitespace-nowrap">⚠️ تنبيه نشط</span>
                                    <?php else: ?>
                                        <span class="text-xs font-black px-3 py-1.5 rounded-xl bg-emerald-950/60 text-emerald-300 border border-emerald-500/40 whitespace-nowrap">🟢 آمن تماماً</span>
                                    <?php endif; ?>
                                </div>

                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>

            </div>
        <?php endforeach; ?>



        <div class="text-center text-xs text-slate-500 font-bold mt-2 no-print">
            نظام السيطرة الذكي ERP 2026 · مصفوفة الرقابة والتنبيهات الموحدة العالمية (Titanium Tier-1)
        </div>

    </div>

    <!-- JavaScript Controllers -->
    <script>
    function toggleRuleDetail(ruleKey, isChecked) {
        const formData = new FormData();
        formData.append('action', 'toggle_rule_ajax');
        formData.append('rule_key', ruleKey);
        formData.append('is_enabled', isChecked ? 1 : 0);

        fetch('alarm.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const statusTxt = document.getElementById('tstatus-' + ruleKey);
                if (statusTxt) {
                    statusTxt.textContent = isChecked ? '🟢 مفعّل ويعمل بالشاشة' : '⚫ معطّل ويتم تجاوزه';
                    statusTxt.style.color = isChecked ? '#34d399' : '#94a3b8';
                }
                updateCounters(res);
                renderLiveViolations(res.logs);
                if (window.ERPAlertsGuard) window.ERPAlertsGuard.loadRules();
            }
        });
    }

    function bulkToggle(category, state) {
        const formData = new FormData();
        formData.append('action', 'bulk_toggle_ajax');
        formData.append('is_enabled', state);
        formData.append('category', category);

        fetch('alarm.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                window.location.reload();
            }
        });
    }

    function saveThresholdsDetail(ruleKey) {
        const warn = document.getElementById('twarn-' + ruleKey).value;
        const crit = document.getElementById('tcrit-' + ruleKey).value;

        const formData = new FormData();
        formData.append('action', 'update_thresholds_ajax');
        formData.append('rule_key', ruleKey);
        formData.append('warning_threshold', warn);
        formData.append('critical_threshold', crit);

        fetch('alarm.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const btn = event.target;
                const orig = btn.innerHTML;
                btn.innerHTML = '✓ تم الحفظ بنجاح';
                btn.classList.add('bg-emerald-600');
                setTimeout(() => {
                    btn.innerHTML = orig;
                    btn.classList.remove('bg-emerald-600');
                }, 1200);
                refreshLiveEngine();
                if (window.ERPAlertsGuard) window.ERPAlertsGuard.loadRules();
            }
        });
    }

    function filterPillar(cat, el) {
        document.querySelectorAll('#pillars-container .pillar-card').forEach(p => p.classList.remove('active'));
        el.classList.add('active');

        const sections = document.querySelectorAll('.section-block[data-sec-category]');
        sections.forEach(sec => {
            if (cat === 'ALL' || sec.getAttribute('data-sec-category') === cat) {
                sec.style.display = 'block';
            } else {
                sec.style.display = 'none';
            }
        });
        
        if (cat !== 'ALL') {
            const targetSec = document.querySelector('.section-block[data-sec-category="' + cat + '"]');
            if (targetSec) {
                targetSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    }

        window.filterAlarmPillarByCode = function(cat) {
        if (cat === 'AI' && typeof window.openAlarmAIPredictiveCenter === 'function') {
            window.openAlarmAIPredictiveCenter();
            return true;
        }
        if (cat === 'LIVE') {
            const liveSec = document.getElementById('live-violations-section');
            if (liveSec) {
                liveSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return true;
            }
            return false;
        }
        const card = document.querySelector('#pillars-container .pillar-card[onclick*="\'' + cat + '\'"]');
        if (card) {
            filterPillar(cat, card);
            return true;
        }
        return false;
    };
    document.addEventListener('DOMContentLoaded', function() {
        try {
            const p = new URLSearchParams(window.location.search).get('pillar');
            if (p) setTimeout(() => window.filterAlarmPillarByCode(p.toUpperCase()), 80);
        } catch(e) {}
    });
    function searchMatrix(q) {
        const query = q.trim().toLowerCase();
        const cards = document.querySelectorAll('.alert-detail-card');
        cards.forEach(c => {
            const text = c.getAttribute('data-search') || '';
            c.style.display = (query === '' || text.includes(query)) ? 'block' : 'none';
        });
    }

    function refreshLiveEngine() {
        fetch('alarm.php?action=get_live_alerts_json')
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const kpiRed = document.getElementById('kpi-red-count');
                if (kpiRed) kpiRed.textContent = res.red_count;

                const kpiYellow = document.getElementById('kpi-yellow-count');
                if (kpiYellow) kpiYellow.textContent = res.yellow_count;

                const liveBadge = document.getElementById('live-violations-badge');
                if (liveBadge) liveBadge.textContent = res.total + ' إنذار نشط';

                renderLiveViolations(res.alerts);
            }
        });
    }

    function updateCounters(res) {
        const kpiRed = document.getElementById('kpi-red-count');
        if (kpiRed) kpiRed.textContent = res.red_count;

        const kpiYellow = document.getElementById('kpi-yellow-count');
        if (kpiYellow) kpiYellow.textContent = res.yellow_count;

        const kpiEnabled = document.getElementById('kpi-enabled-rules');
        if (kpiEnabled) kpiEnabled.textContent = res.enabled_count + ' / 88';

        const liveBadge = document.getElementById('live-violations-badge');
        if (liveBadge) liveBadge.textContent = (res.red_count + res.yellow_count) + ' إنذار نشط';
    }

    window._serverAlertsSeed = <?php echo json_encode($logs, JSON_UNESCAPED_UNICODE); ?> || [];
    window._allHybridAlerts = [];
    window._liveRadarFilter = 'ALL';
    window.CURRENT_TENANT_ID = window.CURRENT_TENANT_ID || <?php echo (int)$GLOBAL_TENANT_ID; ?>;

    function resolveAlarmTenantId() {
        try {
            if (window.CURRENT_TENANT_ID) return String(window.CURRENT_TENANT_ID).trim();
            const u = JSON.parse(localStorage.getItem('user') || '{}');
            if (u && (u.tenant_id || u.tenantId)) return String(u.tenant_id || u.tenantId).trim();
            const s = localStorage.getItem('currentTenantId') || localStorage.getItem('tenant_id') || localStorage.getItem('erp_tenant_id') || sessionStorage.getItem('tenant_id') || '';
            if (s) return String(s).trim();
            const m = document.cookie.match(/(?:^|;\s*)tenant_id=([^;]+)/);
            if (m && m[1]) return decodeURIComponent(m[1]).trim();
        } catch (_) {}
        return '';
    }

    function alarmTenantKey(baseKey) {
        if (typeof window.getTenantKey === 'function') return window.getTenantKey(baseKey);
        const tid = resolveAlarmTenantId();
        return tid ? ('tenant_' + tid + '_' + baseKey) : baseKey;
    }

    function alarmGetLS(baseKey, fallbackStr) {
        const tk = alarmTenantKey(baseKey);
        const v = localStorage.getItem(tk);
        return v !== null ? v : (fallbackStr !== undefined ? fallbackStr : null);
    }

    function alarmSetLS(baseKey, valStr) {
        localStorage.setItem(alarmTenantKey(baseKey), valStr);
    }

    function resolveItemStockInAlarm(it) {
        if (!it) return 0;
        if (typeof it.stock === 'object' && it.stock !== null) {
            const s = Object.entries(it.stock).reduce((acc, [k, v]) => k === 'PENDING_RECEIPT' ? acc : acc + (parseFloat(v) || 0), 0);
            if (!isNaN(s)) return s;
        } else if (it.currentStock !== undefined && it.currentStock !== null && it.currentStock !== '') {
            const c = parseFloat(it.currentStock);
            if (!isNaN(c)) return c;
        } else if (it.stock !== undefined && it.stock !== null && it.stock !== '') {
            const n = parseFloat(it.stock);
            if (!isNaN(n)) return n;
        }
        return parseFloat(it.quantity ?? it.stockQuantity ?? it.qty ?? it.openingQty ?? (it.units && it.units[0] ? it.units[0].stock : 0)) || 0;
    }

    function scanLocalStorageViolations() {
        const localLogs = [];
        try {
            // 1. فحص المخازن والأصناف والتسعير والتنبؤ بنفاد المخزون (معزول بمفتاح المنشأة)
            const items = JSON.parse(alarmGetLS('erp_items_v1', '[]') || '[]');
            const salesAll = JSON.parse(alarmGetLS('erp_sales_invoices_v1') || alarmGetLS('erp_invoices_v1', '[]') || '[]').filter(i => i && !i.deleted && i.status !== 'draft' && i.status !== 'proforma');
            const salesVelMap = {};
            salesAll.forEach(inv => {
                (inv.items || []).forEach(ln => {
                    const k = String(ln.itemId || ln.name || '').trim().toLowerCase();
                    if (k) salesVelMap[k] = (salesVelMap[k] || 0) + (parseFloat(ln.qty || ln.quantity) || 0);
                });
            });

            let negStockCount = 0;
            let zeroStockCount = 0;
            let lowReorderCount = 0;
            let predictedStockoutCount = 0;
            items.forEach(it => {
                if (!it || it.deleted) return;
                const name = it.name || 'صنف';
                const qty = resolveItemStockInAlarm(it);
                const cost = parseFloat(it.costPrice ?? it.avgCost ?? it.purchasePrice ?? it.cost ?? (it.units && it.units[0] ? it.units[0].purchasePrice : 0)) || 0;
                const price = parseFloat(it.sellingPrice ?? it.price ?? (it.units && it.units[0] ? it.units[0].cashPrice : 0)) || 0;
                const reorder = parseFloat(it.reorderLevel || it.minLimit || 5) || 5;

                if (qty < 0) {
                    negStockCount++;
                    if (negStockCount <= 6) {
                        localLogs.push({ id: 'neg_' + (it.id || name), severity: 'RED', category: 'INVENTORY', message: `🚨 رصيد مخزني سالب! الصنف [${name}] رصيده الفعلي (${qty}) في المستودع — يتطلب تسوية جردية فورية.`, screen_file: 'inventory-stocktake.php' });
                    }
                } else if (qty === 0) {
                    zeroStockCount++;
                } else if (qty <= reorder) {
                    lowReorderCount++;
                }

                const sold30 = salesVelMap[String(it.id || '').toLowerCase()] || salesVelMap[String(name).trim().toLowerCase()] || 0;
                if (sold30 > 0 && qty > 0 && (qty / (sold30 / 30)) <= 7) {
                    predictedStockoutCount++;
                }

                if (cost > 0 && price > 0 && price <= cost) {
                    localLogs.push({ id: 'below_cost_' + (it.id || name), severity: 'RED', category: 'SALES', message: `🚨 تسعير أقل أو يساوي التكلفة! الصنف [${name}] سعر بيعه (${price.toLocaleString()}) مقابل تكلفته (${cost.toLocaleString()}).`, screen_file: 'master-data.php?tab=items' });
                }
            });
            if (zeroStockCount > 0) {
                localLogs.push({ id: 'zero_stock_summary', severity: 'YELLOW', category: 'INVENTORY', message: `⚠️ تنبيه نفاد مخزني: يوجد (${zeroStockCount}) صنف رصيدها الحالي صفر (0) في المخازن وتحتاج لإعادة طلب.`, screen_file: 'inventory-report.php' });
            }
            if (lowReorderCount > 0) {
                localLogs.push({ id: 'low_reorder_summary', severity: 'YELLOW', category: 'INVENTORY', message: `📦 حد إعادة الطلب: يوجد (${lowReorderCount}) صنف وصلت للحد الأدنى للطلب وتحتاج لتعزيز المخزون.`, screen_file: 'smart_inventory_report.php' });
            }
            if (predictedStockoutCount > 0) {
                localLogs.push({ id: 'pred_stockout_ai', severity: 'RED', category: 'INVENTORY', message: `🤖 تنبؤ الذكاء الاصطناعي: يوجد (${predictedStockoutCount}) صنف سريع الدوران متوقع نفادها خلال أقل من 7 أيام بناءً على سرعة السحب!`, screen_file: 'ai_goods_advisor.php' });
            }

            // 2. فحص فواتير المبيعات والتسليم المخزني (فواتير معلقة أو بانتظار اعتماد L4)
            const pendingDel = salesAll.filter(i => !i.isDelivered && i.deliveryStatus !== 'delivered' && i.deliveryStatus !== 'Admin_Closed');
            const pendingL4 = salesAll.filter(i => i.deliveryStatus === 'Delivered_Pending_Admin');
            if (pendingDel.length > 0) {
                localLogs.push({ id: 'sales_pend_del', severity: 'YELLOW', category: 'SALES', message: `📦 بوابة تسليم المبيعات: يوجد (${pendingDel.length}) فاتورة مبيعات معتمدة لم يتم صرفها وتسليمها من المخزن بعد.`, screen_file: 'smart-logistics.php?mode=sales' });
            }
            if (pendingL4.length > 0) {
                localLogs.push({ id: 'sales_pend_l4', severity: 'YELLOW', category: 'SALES', message: `👑 بانتظار اعتماد المدير (L4): يوجد (${pendingL4.length}) إذن صرف مبيعات خرج من البوابة وينتظر الإغلاق الإداري النهائي.`, screen_file: 'sales-delivery.php' });
            }

            // 3. فحص فواتير المشتريات غير المستلمة مخزنياً (GRN)
            const p1 = JSON.parse(alarmGetLS('erp_purchases_v1', '[]') || '[]');
            const p2 = JSON.parse(alarmGetLS('erp_purchase_invoices_v1', '[]') || '[]');
            const seenPurIds = new Set();
            const purchases = [...p1, ...p2].filter(p => {
                if (!p || p.deleted || p.isGRN || p.isReturn || p.status === 'draft' || p.status === 'proforma') return false;
                const k = p.id || p.invoiceNo || p.number;
                if (k && seenPurIds.has(k)) return false;
                if (k) seenPurIds.add(k);
                return true;
            });
            const unreceivedPur = purchases.filter(p => p.status === 'PENDING_RECEIPT' || (p.receiptStatus !== 'received' && p.status !== 'received' && p.status !== 'COMPLETED'));
            if (unreceivedPur.length > 0) {
                localLogs.push({ id: 'pur_pend_grn', severity: 'YELLOW', category: 'PURCHASE', message: `🚛 بوابة استلام المشتريات (GRN): يوجد (${unreceivedPur.length}) فاتورة مشتريات بانتظار الاستلام والفحص المخزني.`, screen_file: 'smart-logistics.php?mode=purchases' });
            }

            // 4. فحص الخزائن والبنوك ودورة الشيكات والسندات غير المرحلة
            const safes = JSON.parse(alarmGetLS('erp_safes_v1', '[]') || '[]');
            safes.forEach(s => {
                if (!s || s.deleted) return;
                const b = parseFloat(s.currentBalance ?? s.balance ?? s.openingBalance ?? 0);
                if (b < 0) {
                    localLogs.push({ id: 'safe_neg_' + (s.id || s.name), severity: 'RED', category: 'FINANCE', message: `🚨 رصيد خزينة مكشوف (سالب)! الخزينة [${s.name || 'خزينة'}] رصيدها الحالي (${b.toLocaleString()}).`, screen_file: 'vouchers-hub.php' });
                }
            });

            const banks = JSON.parse(alarmGetLS('erp_banks_v1', '[]') || '[]');
            banks.forEach(bk => {
                if (!bk || bk.deleted) return;
                const b = parseFloat(bk.currentBalance ?? bk.balance ?? bk.openingBalance ?? 0);
                if (b < 0) {
                    localLogs.push({ id: 'bank_neg_' + (bk.id || bk.name), severity: 'RED', category: 'FINANCE', message: `🚨 حساب بنكي مكشوف (سالب)! البنك [${bk.name || 'بنك'}] رصيده الحالي (${b.toLocaleString()}).`, screen_file: 'master-data.php?tab=banks' });
                }
            });

            const c1 = JSON.parse(alarmGetLS('erp_checks_v1', '[]') || '[]');
            const c2 = JSON.parse(alarmGetLS('elsajana_md_c11_cheques', '[]') || '[]');
            const todayStr = new Date().toISOString().slice(0, 10);
            const in3DaysStr = new Date(Date.now() + 3 * 86400000).toISOString().slice(0, 10);
            let bouncedCnt = 0, overdueCnt = 0, dueSoonCnt = 0;
            [...c1, ...c2].forEach(ch => {
                if (!ch || ch.deleted) return;
                const st = String(ch.status || '').toLowerCase();
                const due = String(ch.dueDate || ch.maturityDate || '').slice(0, 10);
                if (st.includes('مرتد') || st.includes('bounced') || st.includes('rejected')) bouncedCnt++;
                else if ((st.includes('خزينة') || st.includes('تحصيل') || st === 'portfolio' || st === 'pending') && due) {
                    if (due < todayStr) overdueCnt++;
                    else if (due <= in3DaysStr) dueSoonCnt++;
                }
            });
            if (bouncedCnt > 0) {
                localLogs.push({ id: 'chk_bounced_live', severity: 'RED', category: 'FINANCE', message: `🚨 شيكات مرتدة بدون رصيد: يوجد (${bouncedCnt}) شيك مرتد في دورة الشيكات يتطلب ملاحقة قانونية ومالية فورية!`, screen_file: 'checks-cycle.php' });
            }
            if (overdueCnt > 0) {
                localLogs.push({ id: 'chk_overdue_live', severity: 'RED', category: 'FINANCE', message: `⏰ شيكات تجاوزت تاريخ الاستحقاق: يوجد (${overdueCnt}) شيك متأخر لم يتم تحصيله بعد!`, screen_file: 'checks-cycle.php' });
            }
            if (dueSoonCnt > 0) {
                localLogs.push({ id: 'chk_duesoon_ai', severity: 'YELLOW', category: 'FINANCE', message: `🤖 تنبؤ استحقاق شيكات: يوجد (${dueSoonCnt}) شيك يستحق التحصيل أو السداد خلال الـ 72 ساعة القادمة.`, screen_file: 'checks-cycle.php' });
            }

            // 5. فحص العملاء والموردين والمقاصة الذكية
            const customers = JSON.parse(alarmGetLS('erp_customers_v1', '[]') || '[]').filter(c => c && !c.deleted);
            const suppliers = JSON.parse(alarmGetLS('erp_suppliers_v1', '[]') || '[]').filter(s => s && !s.deleted);
            const supNamesSet = new Set(suppliers.map(s => String(s.name || '').trim().toLowerCase()));
            let dualPartnersCnt = 0;
            customers.forEach(c => {
                const bal = parseFloat(c.currentBalance ?? c.balance ?? ((parseFloat(c.openingDebit) || 0) - (parseFloat(c.openingCredit) || 0)));
                const lim = parseFloat(c.creditLimit ?? 0);
                if (lim > 0 && bal > lim) {
                    localLogs.push({ id: 'cust_lim_' + (c.id || c.name), severity: 'RED', category: 'CREDIT', message: `🚨 تجاوز سقف الائتمان! العميل [${c.name}] مديونيته (${bal.toLocaleString()}) تجاوزت الحد المسموح (${lim.toLocaleString()}).`, screen_file: 'credit_limits_dashboard.php' });
                }
                if (c.name && supNamesSet.has(String(c.name).trim().toLowerCase())) dualPartnersCnt++;
            });
            if (dualPartnersCnt > 0) {
                localLogs.push({ id: 'dual_netting_ai', severity: 'YELLOW', category: 'CREDIT', message: `⚖️ فرصة مقاصة ذكية: يوجد (${dualPartnersCnt}) شريك مسجل كعميل ومورد معاً — يمكنك تسوية أرصدتهم بضغطة زر في شاشة الأرصدة والمقاصة.`, screen_file: 'balances_modern_hub.php' });
            }

            // 6. فحص قيود اليومية غير المتوازنة أو السندات غير المرحلة
            const jvs = JSON.parse(alarmGetLS('erp_journal_vouchers_v1', '[]') || '[]').filter(j => j && !j.deleted);
            let unbalJvCnt = 0;
            jvs.forEach(j => {
                const d = parseFloat(j.totalDebit ?? j.debit ?? 0);
                const c = parseFloat(j.totalCredit ?? j.credit ?? 0);
                if (Math.abs(d - c) > 0.05) unbalJvCnt++;
            });
            if (unbalJvCnt > 0) {
                localLogs.push({ id: 'jv_unbalanced_live', severity: 'RED', category: 'SECURITY', message: `🚨 خلل توازن محاسبي! يوجد (${unbalJvCnt}) قيد يومية غير متوازن بين المدين والدائن — يتطلب مراجعة فورية!`, screen_file: 'journal.php' });
            }
        } catch (e) {}
        return localLogs;
    }

    window.autoFixDetectedViolationsAI = function () {
        let fixedItems = 0;
        try {
            const items = JSON.parse(alarmGetLS('erp_items_v1', '[]') || '[]');
            items.forEach(it => {
                if (!it || it.deleted) return;
                const cost = parseFloat(it.costPrice ?? it.avgCost ?? it.purchasePrice ?? it.cost ?? 0);
                const price = parseFloat(it.sellingPrice ?? it.price ?? 0);
                if (cost > 0 && price <= cost) {
                    it.sellingPrice = Math.ceil(cost * 1.15);
                    if (Array.isArray(it.units) && it.units[0]) it.units[0].cashPrice = it.sellingPrice;
                    fixedItems++;
                }
            });
            if (fixedItems > 0) {
                alarmSetLS('erp_items_v1', JSON.stringify(items));
            }
        } catch (e) {}
        runHybridLiveScanner(false);
        if (document.getElementById('alarm-ai-predictive-modal')?.style.display === 'flex') {
            window.openAlarmAIPredictiveCenter();
        }
        alert(fixedItems > 0
            ? `✅ تم بواسطة الذكاء الاصطناعي تصحيح تسعير (${fixedItems}) صنف كانت تباع بأقل أو مساوي للتكلفة (تم ضبط هامش ربح آمن +15%) وتحديث الرادار الحي فوراً!`
            : `✅ كافة أسعار البيع الحالية تتجاوز التكلفة بأمان — لا توجد مخالفات تسعير سالبة.`);
    };

    window.exportAlarmMatrixAndViolationsExcel = function () {
        const alerts = window._allHybridAlerts || [];
        const rows = [['الخطورة', 'القسم', 'رسالة التنبيه / المخالفة المرصودة', 'الشاشة المرتبطة']];
        alerts.forEach(a => {
            rows.push([a.severity === 'RED' ? 'حرج (RED)' : 'تحذيري (YELLOW)', a.category || 'GENERAL', a.message || '', a.screen_file || 'alarm.php']);
        });
        document.querySelectorAll('.alert-detail-card').forEach(c => {
            const title = c.querySelector('h3')?.textContent?.trim() || '';
            const status = c.querySelector('input[type="checkbox"]')?.checked ? 'مفعّل' : 'معطّل';
            const link = c.querySelector('a')?.getAttribute('href') || '';
            rows.push(['قاعدة رقابية', status, title, link]);
        });
        const csv = '\uFEFF' + rows.map(r => r.map(v => `"${String(v || '').replace(/"/g, '""')}"`).join(',')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `Magaiees_Guardian_Alerts_${new Date().toISOString().slice(0, 10)}.csv`;
        a.click();
    };

    window.shareFullAlarmSummaryWhatsApp = function () {
        const alerts = window._allHybridAlerts || [];
        const red = alerts.filter(a => a.severity === 'RED').length;
        const yel = alerts.filter(a => a.severity !== 'RED').length;
        const topMsgs = alerts.slice(0, 6).map((a, i) => `${i + 1}. ${a.message}`).join('\n');
        const text = `🛡️ *تقرير الحارس الأمين والإنذارات الحية — نظام السيطرة ERP*\n📅 التاريخ: ${new Date().toISOString().slice(0, 10)}\n🚨 إنذارات حرجة: ${red}\n⚠️ تحذيرات متوسطة: ${yel}\n\n📌 *أبرز الملاحظات المرصودة:*\n${topMsgs || '✅ جميع العمليات آمنة ومطابقة 100%.'}`;
        window.dispatchAlertToSelectedSlots('wa_receipts_tray', text);
    };

    window.openAlarmAIPredictiveCenter = function () {
        runHybridLiveScanner(false);
        const alerts = window._allHybridAlerts || [];
        const redCnt = alerts.filter(a => a.severity === 'RED').length;
        const yelCnt = alerts.filter(a => a.severity !== 'RED').length;
        const totalRules = document.querySelectorAll('.alert-detail-card').length || 88;
        const enabledRules = Array.from(document.querySelectorAll('.alert-detail-card .ios-switch input[type="checkbox"]')).filter(c => c.checked).length;
        const healthScore = Math.max(15, Math.min(100, Math.round(100 - (redCnt * 8) - (yelCnt * 2) - ((totalRules - enabledRules) * 0.5))));

        let modal = document.getElementById('alarm-ai-predictive-modal');
        if (!modal) {
            document.body.insertAdjacentHTML('beforeend', `
                <div id="alarm-ai-predictive-modal" style="display:none; position:fixed; inset:0; z-index:999999; background:rgba(2,6,23,0.88);  align-items:center; justify-content:center; padding:16px; direction:rtl; font-family:'Cairo','Tajawal',sans-serif;">
                    <div style="width:100%; max-width:920px; max-height:90vh; background:#0f172a; border:2px solid #f43f5e; border-radius:20px; overflow:hidden; box-shadow:0 25px 70px rgba(0,0,0,0.85); display:flex; flex-direction:column;">
                        <div style="padding:14px 20px; background:linear-gradient(135deg,rgba(244,63,94,0.25),rgba(139,92,246,0.2)); border-bottom:1.5px solid rgba(244,63,94,0.4); display:flex; justify-content:space-between; align-items:center;">
                            <h3 style="margin:0; font-size:1.08rem; font-weight:900; color:#fda4af;">🛡️ الحارس الأمين ومركز الذكاء الاصطناعي للتنبؤ بالمخاطر الشامل (40 مؤشراً استباقياً)</h3>
                            <button type="button" onclick="document.getElementById('alarm-ai-predictive-modal').style.display='none'" style="background:rgba(239,68,68,0.2); color:#fca5a5; border:1px solid rgba(239,68,68,0.45); border-radius:8px; padding:4px 12px; font-weight:800; cursor:pointer;">✖ إغلاق</button>
                        </div>
                        <div id="alarm-ai-predictive-body" style="padding:18px 20px; overflow-y:auto; display:flex; flex-direction:column; gap:14px; color:#f8fafc;"></div>
                    </div>
                </div>
            `);
            modal = document.getElementById('alarm-ai-predictive-modal');
        }

        const scoreColor = healthScore >= 85 ? '#34d399' : (healthScore >= 65 ? '#fbbf24' : '#f87171');
        document.getElementById('alarm-ai-predictive-body').innerHTML = `
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:10px;">
                <div style="padding:12px; border-radius:14px; background:rgba(16,185,129,0.1); border:1px solid rgba(16,185,129,0.35); text-align:center;">
                    <div style="font-size:0.78rem; color:#6ee7b7; font-weight:800;">🛡️ مؤشر الحصانة والأمان العام</div>
                    <div style="font-size:1.6rem; font-weight:900; color:${scoreColor}; margin-top:4px;">${healthScore}%</div>
                    <div style="font-size:0.73rem; color:#cbd5e1;">القواعد النشطة: ${enabledRules} / ${totalRules}</div>
                </div>
                <div style="padding:12px; border-radius:14px; background:rgba(244,63,94,0.12); border:1px solid rgba(244,63,94,0.4); text-align:center;">
                    <div style="font-size:0.78rem; color:#fda4af; font-weight:800;">🚨 مخاطر حرجة تتطلب تدخلاً</div>
                    <div style="font-size:1.6rem; font-weight:900; color:#f87171; margin-top:4px;">${redCnt}</div>
                    <div style="font-size:0.73rem; color:#fecdd3;">مراقبة لحظية عبر 9 قطاعات</div>
                </div>
                <div style="padding:12px; border-radius:14px; background:rgba(245,158,11,0.12); border:1px solid rgba(245,158,11,0.4); text-align:center;">
                    <div style="font-size:0.78rem; color:#fde047; font-weight:800;">⚠️ تنبؤات وتحذيرات مبكرة</div>
                    <div style="font-size:1.6rem; font-weight:900; color:#fbbf24; margin-top:4px;">${yelCnt}</div>
                    <div style="font-size:0.73rem; color:#fef08a;">إنذار استباقي قبل وقوع الخطر</div>
                </div>
                <div style="padding:12px; border-radius:14px; background:rgba(56,189,248,0.12); border:1px solid rgba(56,189,248,0.4); text-align:center;">
                    <div style="font-size:0.78rem; color:#7dd3fc; font-weight:800;">📡 تغطية الحارس الأمين</div>
                    <div style="font-size:1.3rem; font-weight:900; color:#38bdf8; margin-top:6px;">100% شامل</div>
                    <div style="font-size:0.73rem; color:#bae6fd;">جميع الشاشات والتقارير والأزرار</div>
                </div>
            </div>

            <div style="padding:14px; border-radius:14px; background:rgba(15,23,42,0.85); border:1px solid rgba(139,92,246,0.4);">
                <h4 style="margin:0 0 8px 0; color:#c084fc; font-size:0.95rem; font-weight:900;">🧠 محاور الحراسة الذكية الـ 40 المربوطة بجميع الشاشات والتقارير:</h4>
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:8px; font-size:0.8rem; color:#e2e8f0;">
                    <div style="padding:8px 10px; background:rgba(255,255,255,0.03); border-radius:8px;">🛒 <b>المبيعات والكاشير:</b> منع البيع دون التكلفة، كشف تجاوز الخصم، منع حذف الفاتورة بعد الطباعة أو التسليم، ورصد فتح الدرج بدون بيع.</div>
                    <div style="padding:8px 10px; background:rgba(255,255,255,0.03); border-radius:8px;">📦 <b>المخازن والـ GRN:</b> التنبؤ بنفاد الأصناف حسب سرعة السحب، كشف الرصيد السالب، ومراقبة فواتير المشتريات غير المستلمة.</div>
                    <div style="padding:8px 10px; background:rgba(255,255,255,0.03); border-radius:8px;">💰 <b>الخزينة والشيكات:</b> حراسة كشف الخزائن بالسالب، منع تكرار أرقام الإشعارات والشيكات، والتنبؤ باستحقاق الشيكات قبل 72 ساعة.</div>
                    <div style="padding:8px 10px; background:rgba(255,255,255,0.03); border-radius:8px;">👥 <b>الائتمان والقيود:</b> حظر البيع الآجل للمتجاوزين لسقف الائتمان، كشف فرص المقاصة الذكية، وفحص توازن قيود اليومية 100%.</div>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding-top:8px; border-top:1px solid rgba(148,163,184,0.2);">
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <button type="button" onclick="window.autoFixDetectedViolationsAI()" style="padding:8px 14px; border-radius:10px; background:linear-gradient(135deg,#10b981,#059669); color:#fff; border:none; font-weight:900; font-size:0.82rem; cursor:pointer;">⚡ تصحيح آلي لهوامش التسعير السالبة (+15%)</button>
                    <button type="button" onclick="bulkToggle('ALL', 1)" style="padding:8px 14px; border-radius:10px; background:rgba(56,189,248,0.18); color:#38bdf8; border:1px solid rgba(56,189,248,0.45); font-weight:800; font-size:0.82rem; cursor:pointer;">🛡️ تفعيل جميع الـ 88 قاعدة</button>
                    <button type="button" onclick="window.exportAlarmMatrixAndViolationsExcel()" style="padding:8px 14px; border-radius:10px; background:rgba(245,158,11,0.18); color:#fbbf24; border:1px solid rgba(245,158,11,0.45); font-weight:800; font-size:0.82rem; cursor:pointer;">📤 تصدير التقرير الرقابي Excel</button>
                </div>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <a href="ai_executive_advisor.php" style="padding:8px 12px; border-radius:10px; background:rgba(168,85,247,0.2); color:#e9d5ff; border:1px solid rgba(168,85,247,0.45); text-decoration:none; font-weight:800; font-size:0.8rem;">🧠 المستشار التنفيذي</a>
                    <a href="ai_money_advisor.php" style="padding:8px 12px; border-radius:10px; background:rgba(16,185,129,0.2); color:#6ee7b7; border:1px solid rgba(16,185,129,0.45); text-decoration:none; font-weight:800; font-size:0.8rem;">💵 مستشار الأموال</a>
                    <a href="ai_goods_advisor.php" style="padding:8px 12px; border-radius:10px; background:rgba(59,130,246,0.2); color:#93c5fd; border:1px solid rgba(59,130,246,0.45); text-decoration:none; font-weight:800; font-size:0.8rem;">📦 مستشار البضائع</a>
                </div>
            </div>
        `;
        modal.style.display = 'flex';
    };

    function runHybridLiveScanner(fromServer = false) {
        if (fromServer) {
            refreshLiveEngine();
            return;
        }
        const snoozed = JSON.parse(alarmGetLS('erp_snoozed_alerts_v1', '{}') || '{}');
        const localLogs = scanLocalStorageViolations();
        const combined = [...(window._serverAlertsSeed || []), ...localLogs];

        // Deduplicate by message
        const seen = new Set();
        window._allHybridAlerts = combined.filter(item => {
            if (!item || !item.message) return false;
            const key = item.id || item.message;
            if (snoozed[key]) return false;
            if (seen.has(item.message)) return false;
            seen.add(item.message);
            return true;
        });

        const redCnt = window._allHybridAlerts.filter(a => a.severity === 'RED').length;
        const yelCnt = window._allHybridAlerts.filter(a => a.severity !== 'RED').length;

        const kpiRed = document.getElementById('kpi-red-count');
        if (kpiRed) kpiRed.textContent = redCnt;
        const kpiYel = document.getElementById('kpi-yellow-count');
        if (kpiYel) kpiYel.textContent = yelCnt;
        const badge = document.getElementById('live-violations-badge');
        if (badge) badge.textContent = (redCnt + yelCnt) + ' إنذار نشط الآن';

        renderLiveViolations(window._allHybridAlerts);
    }

    function filterLiveRadar(flt) {
        window._liveRadarFilter = flt;
        renderLiveViolations(window._allHybridAlerts);
    }

    function snoozeLiveAlert(key) {
        const snoozed = JSON.parse(alarmGetLS('erp_snoozed_alerts_v1', '{}') || '{}');
        snoozed[key] = Date.now();
        alarmSetLS('erp_snoozed_alerts_v1', JSON.stringify(snoozed));
        runHybridLiveScanner(false);
    }

    function clearSnoozedAlerts() {
        localStorage.removeItem(alarmTenantKey('erp_snoozed_alerts_v1'));
        runHybridLiveScanner(false);
    }

    window._mgrAlerts12 = { recipients: Array.from({length:28}, (_,i)=>({slot:i+1, role:i<8?`مدير ${i+1}`:`موظف ${i-7}`, name:'', phone:''})), alertMap: {} };
    function getMgrAlertsKey() { return alarmTenantKey('erp_manager_alerts_v1'); }
    window.buildSlots12StripHtml = function(alertKey) {
        const cleanKey = String(alertKey || 'default_alert').replace(/[^a-zA-Z0-9_-]/g, '_');
        const selected = (window._mgrAlerts12.alertMap && Array.isArray(window._mgrAlerts12.alertMap[cleanKey])) ? window._mgrAlerts12.alertMap[cleanKey] : [];
        let boxes = '';
        for (let i = 1; i <= 28; i++) {
            const rcp = (window._mgrAlerts12.recipients || []).find(r => Number(r.slot) === i) || {};
            const isMgr = i <= 8;
            const chk = selected.includes(i) ? 'checked' : '';
            const clr = isMgr ? '#fbbf24' : '#38bdf8';
            const bdr = isMgr ? 'rgba(245,158,11,0.45)' : 'rgba(56,189,248,0.35)';
            const nm = rcp.name ? ` — ${rcp.name}` : '';
            const tip = `${isMgr ? 'مدير ' + i : 'موظف ' + (i - 8)}${nm}${rcp.phone ? ' (' + rcp.phone + ')' : ' (لم يُسجّل رقمه بعد في الإعدادات)'}`;
            boxes += `<label title="${tip}" style="display:inline-flex; flex-direction:column; align-items:center; justify-content:center; min-width:28px; padding:3px 4px; border-radius:8px; background:rgba(2,6,23,0.75); border:1px solid ${bdr}; cursor:pointer; user-select:none; gap:2px;">
                <span style="font-size:11px; font-weight:900; color:${clr}; line-height:1;">${i}</span>
                <input type="checkbox" class="mgr-slot-chk" data-alert-key="${cleanKey}" data-slot="${i}" ${chk} onchange="window.toggleAlertSlot12('${cleanKey}', ${i}, this.checked)" style="width:14px; height:14px; accent-color:${isMgr?'#f59e0b':'#0284c7'}; cursor:pointer;">
            </label>`;
        }
        return `<div class="mgr-12-bar" style="display:flex; align-items:center; gap:4px; flex-wrap:wrap; margin-top:8px; padding:6px 10px; border-radius:12px; background:rgba(15,23,42,0.75); border:1px dashed rgba(148,163,184,0.28);">
            <span style="font-size:11px; font-weight:900; color:#cbd5e1; margin-left:4px;">📲 واتساب (1-8 مدراء | 9-28 موظفين):</span>${boxes}
        </div>`;
    };
    window.toggleAlertSlot12 = function(alertKey, slot, isChecked) {
        if (!window._mgrAlerts12.alertMap) window._mgrAlerts12.alertMap = {};
        const cur = new Set(Array.isArray(window._mgrAlerts12.alertMap[alertKey]) ? window._mgrAlerts12.alertMap[alertKey] : []);
        if (isChecked) cur.add(slot); else cur.delete(slot);
        window._mgrAlerts12.alertMap[alertKey] = Array.from(cur).sort((a,b)=>a-b);
        localStorage.setItem(getMgrAlertsKey(), JSON.stringify(window._mgrAlerts12));
        document.querySelectorAll(`.mgr-slot-chk[data-alert-key="${alertKey}"][data-slot="${slot}"]`).forEach(el => { el.checked = isChecked; });
        fetch('api/inbound_receipts.php?action=save_manager_alerts', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ alertMap: window._mgrAlerts12.alertMap }) }).catch(()=>{});
    };
    window.dispatchAlertToSelectedSlots = async function(alertKey, text) {
        const cleanKey = String(alertKey || 'wa_receipts_tray').replace(/[^a-zA-Z0-9_-]/g, '_');
        const slots = (window._mgrAlerts12.alertMap && Array.isArray(window._mgrAlerts12.alertMap[cleanKey])) ? window._mgrAlerts12.alertMap[cleanKey] : [];
        if (!slots.length) {
            alert('⚠️ يرجى أولاً وضع علامة صح ☑️ تحت رقم المدير (1–8) أو الموظف (9–28) الذي تريد إرسال هذا التنبيه إليه.');
            return;
        }
        const targets = (window._mgrAlerts12.recipients || []).filter(r => slots.includes(Number(r.slot)) && String(r.phone || '').replace(/\D/g, '').length >= 8);
        if (!targets.length) {
            alert('⚠️ يرجى أولاً إدخال رقم واتساب للمدير أو الموظف المحدد بعلامة صح (1–28) في شاشة الإعدادات.');
            return;
        }
        const activeTid = resolveAlarmTenantId();
        const waUid = activeTid ? ('wa_tenant_' + activeTid) : '';
        const tok = localStorage.getItem('authToken') || localStorage.getItem('token') || sessionStorage.getItem('token') || '';
        const hdrs = { 'Content-Type': 'application/json' };
        if (tok) { hdrs['Authorization'] = 'Bearer ' + tok; hdrs['X-Auth-Token'] = tok; }
        const normPh = (p) => {
            let d = String(p || '').replace(/\D+/g, '');
            if (d.startsWith('00')) d = d.slice(2);
            if (d.length === 10 && d.startsWith('09')) d = '249' + d.slice(1);
            else if (d.length === 11 && d.startsWith('01')) d = '20' + d.slice(1);
            else if (d.length === 10 && d.startsWith('05')) d = '966' + d.slice(1);
            return d || p;
        };
        let sent = 0, lastErr = '';
        for (const t of targets) {
            try {
                const ep = waUid ? (`api_index.php?r=wa-tenant&endpoint=send&userId=${encodeURIComponent(waUid)}`) : 'api_index.php?r=wa-tenant&endpoint=send';
                const r = await fetch(ep, { method:'POST', credentials:'same-origin', headers: hdrs, body: JSON.stringify({ userId: waUid, phone: normPh(t.phone), message: text }) });
                const d = await r.json().catch(() => null);
                if (r.ok && d && (d.success || d.ok)) sent++;
                else lastErr = (d && (d.error || d.message)) || ('HTTP ' + r.status);
            } catch (ex) { lastErr = ex?.message || 'network_error'; }
        }
        alert(sent > 0 ? `✅ تم إرسال التنبيه مباشرة من واتساب المؤسسة إلى (${sent}) من المستلمين المحددين.` : (`⚠️ تعذر الإرسال (${lastErr || 'تأكد من اتصال الواتساب بالباركود'}).`));
    };
    function shareAlertViaWhatsApp(msg, screenFile, alertKey) {
        const text = `🚨 *تنبيه رقابي عاجل — نظام السيطرة ERP*\n\n${msg}\n\n📄 الشاشة المختصة: ${screenFile || 'alarm.php'}`;
        window.dispatchAlertToSelectedSlots(alertKey || 'wa_receipts_tray', text);
    }

    function filterRuleCardsByState(state) {
        document.querySelectorAll('.alert-detail-card').forEach(card => {
            const chk = card.querySelector('.ios-switch input[type="checkbox"]');
            const isEn = chk ? chk.checked : true;
            const isGov25 = !!(chk && String(chk.id || '').indexOf('tcheck-gov25_') === 0);
            if (state === 'ALL') card.style.display = 'block';
            else if (state === 'GOV25') card.style.display = isGov25 ? 'block' : 'none';
            else if (state === 'ENABLED') card.style.display = isEn ? 'block' : 'none';
            else if (state === 'DISABLED') card.style.display = !isEn ? 'block' : 'none';
        });
        document.querySelectorAll('.section-block').forEach(sec => {
            const visibleCards = sec.querySelectorAll('.alert-detail-card[style*="display: block"], .alert-detail-card:not([style*="display: none"])').length;
            sec.style.display = (state === 'ALL' || visibleCards > 0) ? 'block' : 'none';
        });
    }

    function renderLiveViolations(logs) {
        const container = document.getElementById('live-violations-grid');
        if (!container) return;

        if (Array.isArray(logs) && logs !== window._allHybridAlerts) {
            window._serverAlertsSeed = logs;
            runHybridLiveScanner(false);
            return;
        }

        const list = (logs || []).filter(l => {
            if (window._liveRadarFilter === 'RED') return l.severity === 'RED';
            if (window._liveRadarFilter === 'YELLOW') return l.severity !== 'RED';
            return true;
        });

        if (list.length === 0) {
            container.innerHTML = '<div class="col-span-2 text-center p-6 text-slate-400 text-xs border border-dashed border-slate-800 rounded-2xl"><i class="fa-solid fa-circle-check text-emerald-400 text-3xl mb-2 block"></i>جميع العمليات والشاشات آمنة ومطابقة 100% للشروط الرقابية الحالية.</div>';
            return;
        }

        let html = '';
        list.forEach((l, idx) => {
            const isRed = l.severity === 'RED';
            const bgCls = isRed ? 'bg-rose-950/40 border-rose-500/40 text-rose-200' : 'bg-amber-950/40 border-amber-500/40 text-amber-200';
            const key = String(l.rule_key || l.id || ('alert_' + idx)).replace(/'/g, '');
            const safeMsg = String(l.message || '').replace(/'/g, "\\'");
            const safeScreen = String(l.screen_file || '').replace(/'/g, "\\'");
            const linkBtn = l.screen_file ? `<a href="${l.screen_file}" title="فتح الشاشة التي حدثت فيها هذه الملاحظة لمعالجتها وتصحيحها فوراً" class="px-2.5 py-1.5 bg-slate-900/90 hover:bg-slate-800 text-sky-300 rounded-xl text-[11px] font-black transition border border-sky-500/30 whitespace-nowrap flex items-center gap-1">معالجة ↗</a>` : '';
            const waBtn = `<button type="button" onclick="shareAlertViaWhatsApp('${safeMsg}', '${safeScreen}', '${key}')" class="px-2.5 py-1.5 bg-emerald-950/80 hover:bg-emerald-900 text-emerald-300 rounded-xl text-[11px] font-black transition border border-emerald-500/30 whitespace-nowrap" title="إرسال مباشر من واتساب المؤسسة للأرقام المحددة بعلامة صح (1-12)">📲 واتساب</button>`;
            const ackBtn = `<button type="button" onclick="snoozeLiveAlert('${key}')" class="px-2 py-1.5 bg-slate-900/70 hover:bg-slate-800 text-slate-400 rounded-xl text-[11px] font-black transition border border-white/10" title="تم الاطلاع / كتم مؤقت">✓</button>`;
            html += `<div class="p-3.5 rounded-2xl border text-xs font-bold leading-relaxed ${bgCls} flex flex-col gap-1"><div class="flex justify-between items-center gap-2 flex-wrap"><div class="flex-1 min-w-[200px]">${l.message}</div><div class="flex items-center gap-1.5">${waBtn}${linkBtn}${ackBtn}</div></div>${window.buildSlots12StripHtml(key)}</div>`;
        });
        container.innerHTML = html;
    }

    window.renderAllRuleCardsSlots12 = function() {
        const trayEl = document.getElementById('wa-tray-slots-strip');
        if (trayEl) trayEl.innerHTML = window.buildSlots12StripHtml('wa_receipts_tray');
        document.querySelectorAll('.alert-detail-card').forEach(card => {
            const sw = card.querySelector('.ios-switch input[type="checkbox"]');
            const rKey = sw && sw.id ? sw.id.replace(/^tcheck-/, '') : 'rule_default';
            let holder = card.querySelector('.rule-card-slots12-holder');
            if (!holder) {
                holder = document.createElement('div');
                holder.className = 'rule-card-slots12-holder';
                card.appendChild(holder);
            }
            const titleTxt = (card.querySelector('h3') ? card.querySelector('h3').textContent.trim() : rKey).replace(/'/g, "\\'");
            holder.innerHTML = `<div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; margin-top:8px;">
                <div style="flex:1;">${window.buildSlots12StripHtml(rKey)}</div>
                <button type="button" onclick="shareAlertViaWhatsApp('${titleTxt}', 'alarm.php', '${rKey}')" class="px-3 py-1.5 bg-emerald-950/90 hover:bg-emerald-900 text-emerald-300 rounded-xl text-xs font-black border border-emerald-500/40 whitespace-nowrap" style="margin-top:8px;">📲 إرسال للمحددين</button>
            </div>`;
        });
        const dailyStrip = document.getElementById('wa-daily-exec-slots-strip');
        if (dailyStrip && typeof window.buildSlots12StripHtml === 'function') {
            dailyStrip.innerHTML = window.buildSlots12StripHtml('daily_exec_report');
        }
        window.renderOpsCadenceGrid && window.renderOpsCadenceGrid();
    };

    window.renderOpsCadenceGrid = function() {
        const g = document.getElementById('wa-ops-cadence-grid');
        if (!g || typeof window.buildSlots12StripHtml !== 'function') return;
        const sch = window._mgrAlerts12.opsAlertSchedule || {};
        const defs = [
            { k: 'sales_ops_alert', icon: '🛒', label: 'تقرير المبيعات والأذونات', defMode: 'daily', defTime: '21:00', domain: 'sales' },
            { k: 'purchase_ops_alert', icon: '📦', label: 'تقرير المشتريات والتوريد', defMode: 'daily', defTime: '21:00', domain: 'purchase' },
            { k: 'transfers_ops_alert', icon: '💳', label: 'تقرير التحويلات والحركة المالية', defMode: 'instant', defTime: '21:00', domain: 'transfers' },
            { k: 'journal_ops_alert', icon: '📒', label: 'تقرير اليومية والتدفق النقدي', defMode: 'daily', defTime: '21:00', domain: 'journal' },
            { k: 'inventory_ops_alert', icon: '🏬', label: 'تقرير البضائع والمخازن والنواقص', defMode: 'daily', defTime: '21:00', domain: 'inventory' },
            { k: 'ceo_closing_ops_alert', icon: '👑', label: 'كشف الإغلاق التنفيذي الشامل (للمدير البعيد)', defMode: 'daily', defTime: '21:00', domain: 'all' }
        ];
        const opts = [
            ['instant', '⚡ فوري (عملية بعملية)'],
            ['every_5', '📦 كل 5 عمليات/فواتير'],
            ['every_30m', '⏱️ كل نصف ساعة'],
            ['every_1h', '⏱️ كل ساعة'],
            ['every_2h', '⏱️ كل ساعتين'],
            ['every_3h', '⏱️ كل 3 ساعات'],
            ['every_4h', '⏱️ كل 4 ساعات'],
            ['every_5h', '⏱️ كل 5 ساعات'],
            ['daily', '📅 يومياً (في الساعة المحددة)'],
            ['weekly', '🗓️ أسبوعياً (تقرير الأسبوع)'],
            ['monthly', '📆 شهرياً (تقرير الشهر)']
        ];
        g.innerHTML = defs.map(d => {
            const cur = sch[d.k] || { mode: d.defMode, time: d.defTime };
            const optHtml = opts.map(([v, t]) => `<option value="${v}" ${cur.mode === v ? 'selected' : ''}>${t}</option>`).join('');
            return `<div style="padding:8px 10px; border-radius:11px; background:rgba(2,6,23,0.75); border:1px solid rgba(148,163,184,0.3); display:flex; flex-direction:column; gap:6px;">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:6px; flex-wrap:wrap;">
                    <span style="font-weight:900; color:#f8fafc; font-size:0.82rem;">${d.icon} ${d.label}</span>
                    <button type="button" onclick="window.sendOpsTradeSummaryNow('${d.domain}', this)" style="padding:2px 8px; border-radius:7px; background:rgba(16,185,129,0.22); border:1px solid #34d399; color:#a7f3d0; font-size:0.70rem; font-weight:900; cursor:pointer;">📤 إرسال الآن</button>
                </div>
                <div style="display:flex; align-items:center; gap:5px; flex-wrap:wrap;">
                    <select onchange="window.saveOpsScheduleField('${d.k}','mode',this.value)" style="flex:1; min-width:140px; background:#0f172a; color:#fde047; border:1px solid #475569; border-radius:7px; padding:3px 6px; font-size:0.75rem; font-weight:900;">${optHtml}</select>
                    <input type="time" value="${cur.time || d.defTime}" onchange="window.saveOpsScheduleField('${d.k}','time',this.value)" title="الساعة المحددة للإرسال" style="background:#0f172a; color:#7dd3fc; border:1px solid #475569; border-radius:7px; padding:2px 5px; font-size:0.74rem; font-weight:900;">
                </div>
                <div>${window.buildSlots12StripHtml(d.k)}</div>
            </div>`;
        }).join('');
    };
    window.saveOpsScheduleField = function(ruleKey, field, val) {
        if (!window._mgrAlerts12.opsAlertSchedule) window._mgrAlerts12.opsAlertSchedule = {};
        if (!window._mgrAlerts12.opsAlertSchedule[ruleKey]) window._mgrAlerts12.opsAlertSchedule[ruleKey] = { mode: 'daily', time: '21:00' };
        window._mgrAlerts12.opsAlertSchedule[ruleKey][field] = val;
        localStorage.setItem(getMgrAlertsKey(), JSON.stringify(window._mgrAlerts12));
        fetch('api/inbound_receipts.php?action=save_manager_alerts', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ opsAlertSchedule: window._mgrAlerts12.opsAlertSchedule }) }).catch(()=>{});
    };
    window.sendOpsTradeSummaryNow = async function(domain, btn) {
        const orig = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '⏳...'; }
        try {
            const ruleKey = domain === 'all' ? 'daily_exec_report' : (domain + '_ops_alert');
            const mode = (window._mgrAlerts12.opsAlertSchedule?.[ruleKey]?.mode) || 'daily';
            const r = await fetch(`api/inbound_receipts.php?action=ops_trade_summary&domain=${encodeURIComponent(domain)}&period=${encodeURIComponent(mode)}`);
            const d = await r.json();
            if (!d || !d.success || !d.message) { alert('⚠️ تعذر تجهيز التقرير.'); return; }
            await window.dispatchAlertToSelectedSlots(ruleKey, d.message);
        } catch (_) { alert('⚠️ تعذر الاتصال بالخادم.'); }
        finally { if (btn) { btn.disabled = false; btn.innerHTML = orig; } }
    };

    window.syncDailyExecControlsUI = function() {
        const tmEl = document.getElementById('wa-daily-exec-time');
        if (tmEl && window._mgrAlerts12.dailyReportTime) tmEl.value = window._mgrAlerts12.dailyReportTime;
        const paint = (id, on, onTxt, offTxt, bg, bdr, col) => {
            const b = document.getElementById(id); if (!b) return;
            b.textContent = on ? onTxt : offTxt;
            b.style.background = on ? bg : 'rgba(148,163,184,0.16)';
            b.style.borderColor = on ? bdr : 'rgba(148,163,184,0.5)';
            b.style.color = on ? col : '#e2e8f0';
        };
        paint('wa-ai-pattern-global-btn', !!window._mgrAlerts12.aiPatternGlobal, '✂️ المقطوع: شغّال للجميع', '✂️ المقطوع: فردي', 'rgba(139,92,246,0.34)', '#a78bfa', '#ede9fe');
        paint('wa-ai-banklock-global-btn', !!window._mgrAlerts12.aiBankLockGlobal, '🔒 قفل الحساب: شغّال للجميع', '🔒 قفل الحساب: فردي', 'rgba(245,158,11,0.32)', '#fbbf24', '#fef3c7');
        paint('wa-ai-supmatch-global-btn', window._mgrAlerts12.aiSupplierMatchGlobal !== false, '🚚 تحويلات الموردين: شغّال', '🚚 تحويلات الموردين: متوقف', 'rgba(14,165,233,0.32)', '#38bdf8', '#bae6fd');
    };
    window.saveDailyExecConfig = function() {
        const tm = document.getElementById('wa-daily-exec-time')?.value || '21:00';
        window._mgrAlerts12.dailyReportTime = tm;
        localStorage.setItem(getMgrAlertsKey(), JSON.stringify(window._mgrAlerts12));
        fetch('api/inbound_receipts.php?action=save_manager_alerts', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ dailyReportTime: tm, aiPatternGlobal: !!window._mgrAlerts12.aiPatternGlobal, aiBankLockGlobal: !!window._mgrAlerts12.aiBankLockGlobal, aiSupplierMatchGlobal: window._mgrAlerts12.aiSupplierMatchGlobal !== false }) }).catch(()=>{});
    };
    window.toggleGlobalAiOption = function(key) {
        const cur = key === 'aiSupplierMatchGlobal' ? (window._mgrAlerts12[key] !== false) : !!window._mgrAlerts12[key];
        window._mgrAlerts12[key] = !cur;
        window.syncDailyExecControlsUI();
        window.saveDailyExecConfig();
    };
    window.sendDailyExecSummaryNow = async function(btn) {
        const orig = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '⏳ جاري تجهيز وإرسال التقرير...'; }
        try {
            const r = await fetch('api/inbound_receipts.php?action=daily_exec_summary');
            const d = await r.json();
            if (!d || !d.success || !d.message) { alert('⚠️ تعذر تجهيز التقرير اليومي.'); return; }
            await window.dispatchAlertToSelectedSlots('daily_exec_report', d.message);
        } catch (_) { alert('⚠️ تعذر الاتصال بالخادم لتجهيز التقرير.'); }
        finally { if (btn) { btn.disabled = false; btn.innerHTML = orig || '📤 إرسال التقرير اليومي الآن'; } }
    };

    document.addEventListener('DOMContentLoaded', async function() {
        try {
            const loc = JSON.parse(localStorage.getItem(getMgrAlertsKey()) || '{}');
            if (loc.recipients) window._mgrAlerts12.recipients = loc.recipients;
            if (loc.alertMap) window._mgrAlerts12.alertMap = loc.alertMap;
        } catch (_) {}
        window.renderAllRuleCardsSlots12();
        runHybridLiveScanner(false);
        try {
            const res = await fetch('api/inbound_receipts.php?action=get_manager_alerts');
            const d = await res.json();
            if (d && d.success) {
                window._mgrAlerts12.recipients = d.recipients || window._mgrAlerts12.recipients;
                window._mgrAlerts12.alertMap = d.alertMap || window._mgrAlerts12.alertMap;
                if (d.dailyReportTime) window._mgrAlerts12.dailyReportTime = d.dailyReportTime;
                if (d.opsAlertSchedule && typeof d.opsAlertSchedule === 'object') window._mgrAlerts12.opsAlertSchedule = d.opsAlertSchedule;
                window._mgrAlerts12.aiPatternGlobal = !!d.aiPatternGlobal;
                window._mgrAlerts12.aiBankLockGlobal = !!d.aiBankLockGlobal;
                window._mgrAlerts12.aiSupplierMatchGlobal = (d.aiSupplierMatchGlobal !== false);
                localStorage.setItem(getMgrAlertsKey(), JSON.stringify(window._mgrAlerts12));
                window.syncDailyExecControlsUI();
                window.renderAllRuleCardsSlots12();
                renderLiveViolations(window._allHybridAlerts || []);
            }
        } catch (_) {}
    });
    </script>
    <script defer src="js/resort-alerts-invoices-2027.js?v=<?php echo file_exists('js/resort-alerts-invoices-2027.js') ? filemtime('js/resort-alerts-invoices-2027.js') : '2027'; ?>"></script>
    <script defer src="js/app.js?v=<?php echo filemtime('js/app.js'); ?>"></script>
</body>
</html>