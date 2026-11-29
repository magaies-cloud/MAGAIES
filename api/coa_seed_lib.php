<?php
/**
 * 🌳 Standard Hierarchical Chart of Accounts Seeder (شجرة الحسابات القياسية الموحدة)
 * Auto-seeds core accounting tree for any tenant with empty `accounts` table.
 */
if (!function_exists('getStandardChartOfAccounts')) {
    function getStandardChartOfAccounts(): array {
        return [
            // 1. الأصول (Assets)
            ['id'=>'acc-1','code'=>'1','name'=>'الأصول','parentCode'=>'','type'=>'asset','nature'=>'debit','isGroup'=>true,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'مجموعة الأصول الرئيسية'],
            ['id'=>'acc-11','code'=>'11','name'=>'الأصول المتداولة','parentCode'=>'1','type'=>'asset','nature'=>'debit','isGroup'=>true,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'النقدية والبنوك والعملاء والمخزون'],
            ['id'=>'acc-1101','code'=>'1101','name'=>'النقدية بالخزائن','parentCode'=>'11','type'=>'asset','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'حساب الرقابة لجميع الخزائن النقدية'],
            ['id'=>'acc-1102','code'=>'1102','name'=>'النقدية بالبنوك','parentCode'=>'11','type'=>'asset','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'حساب الرقابة للحسابات البنكية'],
            ['id'=>'acc-1103','code'=>'1103','name'=>'ذمم العملاء (المدينون)','parentCode'=>'11','type'=>'asset','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'مديونيات العملاء التجارية'],
            ['id'=>'acc-1104','code'=>'1104','name'=>'أوراق القبض والشيكات الواردة','parentCode'=>'11','type'=>'asset','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'شيكات بالخزينة وتحت التحصيل'],
            ['id'=>'acc-1105','code'=>'1105','name'=>'المخزون السلعي','parentCode'=>'11','type'=>'asset','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'رصيد البضاعة بالمستودعات بالتكلفة'],
            ['id'=>'acc-1106','code'=>'1106','name'=>'بضاعة بالطريق (قيد الاستلام)','parentCode'=>'11','type'=>'asset','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'مشتريات معتمدة قيد الاستلام المخزني'],
            ['id'=>'acc-1107','code'=>'1107','name'=>'عهد وسلف الموظفين','parentCode'=>'11','type'=>'asset','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'السلف والعهد النقدية للموظفين'],
            ['id'=>'acc-12','code'=>'12','name'=>'الأصول الثابتة','parentCode'=>'1','type'=>'asset','nature'=>'debit','isGroup'=>true,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'العقارات والآليات والتجهيزات'],
            ['id'=>'acc-1201','code'=>'1201','name'=>'الأراضي والمباني والمخازن','parentCode'=>'12','type'=>'asset','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-1202','code'=>'1202','name'=>'السيارات والشاحنات والمعدات','parentCode'=>'12','type'=>'asset','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-1203','code'=>'1203','name'=>'الأثاث والأجهزة الحاسوبية','parentCode'=>'12','type'=>'asset','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],

            // 2. الالتزامات (Liabilities)
            ['id'=>'acc-2','code'=>'2','name'=>'الالتزامات والخصوم','parentCode'=>'','type'=>'liability','nature'=>'credit','isGroup'=>true,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'مجموعة الالتزامات الرئيسية'],
            ['id'=>'acc-21','code'=>'21','name'=>'الالتزامات المتداولة','parentCode'=>'2','type'=>'liability','nature'=>'credit','isGroup'=>true,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'الموردون وأوراق الدفع والمستحقات'],
            ['id'=>'acc-2101','code'=>'2101','name'=>'ذمم الموردين (الدائنون)','parentCode'=>'21','type'=>'liability','nature'=>'credit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'التزامات الموردين والمصانع'],
            ['id'=>'acc-2102','code'=>'2102','name'=>'أوراق الدفع والشيكات الصادرة','parentCode'=>'21','type'=>'liability','nature'=>'credit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'شيكات صادرة تحت الصرف'],
            ['id'=>'acc-2103','code'=>'2103','name'=>'ضريبة القيمة المضافة والزكاة المستحقة','parentCode'=>'21','type'=>'liability','nature'=>'credit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-2104','code'=>'2104','name'=>'رواتب ومصروفات مستحقة الدفع','parentCode'=>'21','type'=>'liability','nature'=>'credit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-2105','code'=>'2105','name'=>'دفعات مقدمة وحجوزات العملاء','parentCode'=>'21','type'=>'liability','nature'=>'credit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],

            // 3. حقوق الملكية (Equity)
            ['id'=>'acc-3','code'=>'3','name'=>'حقوق الملكية','parentCode'=>'','type'=>'equity','nature'=>'credit','isGroup'=>true,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'رأس المال والأرباح المحتجزة'],
            ['id'=>'acc-3101','code'=>'3101','name'=>'رأس المال المدفوع','parentCode'=>'3','type'=>'equity','nature'=>'credit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-3102','code'=>'3102','name'=>'الأرباح والخسائر المحتجزة','parentCode'=>'3','type'=>'equity','nature'=>'credit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-3103','code'=>'3103','name'=>'حساب الأرصدة الافتتاحية الوسيط','parentCode'=>'3','type'=>'equity','nature'=>'credit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'مقابل القيد المزدوج للأرصدة الافتتاحية'],
            ['id'=>'acc-3104','code'=>'3104','name'=>'جاري الشركاء والمسحوبات الشخصية','parentCode'=>'3','type'=>'equity','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],

            // 4. الإيرادات (Revenue)
            ['id'=>'acc-4','code'=>'4','name'=>'الإيرادات','parentCode'=>'','type'=>'revenue','nature'=>'credit','isGroup'=>true,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'إيرادات النشاط والإيرادات الأخرى'],
            ['id'=>'acc-4101','code'=>'4101','name'=>'إيرادات المبيعات','parentCode'=>'4','type'=>'revenue','nature'=>'credit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'إجمالي المبيعات المعتمدة'],
            ['id'=>'acc-4102','code'=>'4102','name'=>'مردودات ومسموحات المبيعات','parentCode'=>'4','type'=>'revenue','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-4103','code'=>'4103','name'=>'خصم مسموح به للعملاء','parentCode'=>'4','type'=>'revenue','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-4201','code'=>'4201','name'=>'إيرادات أخرى وأرباح فروق عملة','parentCode'=>'4','type'=>'revenue','nature'=>'credit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],

            // 5. التكاليف والمصروفات (Expenses & COGS)
            ['id'=>'acc-5','code'=>'5','name'=>'التكاليف والمصروفات','parentCode'=>'','type'=>'expense','nature'=>'debit','isGroup'=>true,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'تكلفة البضاعة والمصروفات التشغيلية'],
            ['id'=>'acc-5101','code'=>'5101','name'=>'تكلفة البضاعة المباعة (COGS)','parentCode'=>'5','type'=>'expense','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'تكلفة الأصناف المباعة من السجل الموحد'],
            ['id'=>'acc-5102','code'=>'5102','name'=>'المشتريات وتكاليف التوريد','parentCode'=>'5','type'=>'expense','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-5103','code'=>'5103','name'=>'مصاريف الترحيل والشحن والعمالة','parentCode'=>'5','type'=>'expense','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>'الترحيل والعتالة والتخليص'],
            ['id'=>'acc-5104','code'=>'5104','name'=>'فروقات الجرد وتلف المخزون','parentCode'=>'5','type'=>'expense','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-5201','code'=>'5201','name'=>'الرواتب والأجور والحوافز','parentCode'=>'5','type'=>'expense','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-5202','code'=>'5202','name'=>'الإيجارات والكهرباء والاتصالات','parentCode'=>'5','type'=>'expense','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-5203','code'=>'5203','name'=>'مصروفات إدارية وعمومية ونثرية','parentCode'=>'5','type'=>'expense','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
            ['id'=>'acc-5204','code'=>'5204','name'=>'عمولات بنكية وخسائر فروق عملة','parentCode'=>'5','type'=>'expense','nature'=>'debit','isGroup'=>false,'isSystem'=>true,'openingBalance'=>0,'currentBalance'=>0,'notes'=>''],
        ];
    }

    function ensureTenantChartOfAccounts(PDO $pdo, int $tenantId): array {
        if ($tenantId <= 0) return [];
        $stmt = $pdo->prepare("SELECT data FROM accounts WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) ORDER BY id ASC");
        $stmt->execute([$tenantId]);
        $list = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($row['data'])) {
                $d = json_decode($row['data'], true);
                if ($d && empty($d['deleted'])) $list[] = $d;
            }
        }
        if (count($list) > 0) return $list;

        $defaults = getStandardChartOfAccounts();
        $ins = $pdo->prepare("INSERT INTO accounts (tenant_id, frontend_id, data, is_deleted) VALUES (?, ?, ?, 0)");
        foreach ($defaults as $acc) {
            $acc['status'] = 'active';
            $acc['deleted'] = 0;
            $acc['createdAt'] = date('Y-m-d H:i:s');
            $ins->execute([$tenantId, $acc['id'], json_encode($acc, JSON_UNESCAPED_UNICODE)]);
            $list[] = $acc;
        }
        return $list;
    }

    /**
     * أتمتة كاملة لأرصدة شجرة الحسابات الحية من الخزائن والبنوك والعملاء والموردين والمخزون والفواتير تلقائياً
     */
    function computeAutomatedCoaBalances(PDO $pdo, int $tenantId, array $accounts): array {
        $sumBal = static function(PDO $pdo, string $tbl, int $tid): float {
            try {
                $st = $pdo->prepare("SELECT data FROM `$tbl` WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
                $st->execute([$tid]);
                $tot = 0.0;
                while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                    $d = json_decode($r['data'] ?? '{}', true);
                    if (!is_array($d) || !empty($d['deleted'])) continue;
                    $tot += (float)($d['currentBalance'] ?? ($d['balance'] ?? ($d['openingBalance'] ?? 0)));
                }
                return round($tot, 2);
            } catch (Throwable $e) { return 0.0; }
        };

        $invVal = 0.0;
        try {
            $stI = $pdo->prepare("SELECT data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $stI->execute([$tenantId]);
            while ($r = $stI->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '{}', true);
                if (!is_array($d) || !empty($d['deleted'])) continue;
                $cost = (float)($d['costPrice'] ?? ($d['averageCost'] ?? ($d['lastPurchaseCost'] ?? ($d['purchasePrice'] ?? 0))));
                $qty = 0.0;
                if (isset($d['stock']) && is_array($d['stock'])) {
                    foreach ($d['stock'] as $wk => $qv) if ($wk !== 'PENDING_RECEIPT' && is_numeric($qv)) $qty += (float)$qv;
                } else {
                    $qty = (float)($d['currentStock'] ?? ($d['quantity'] ?? 0));
                }
                $invVal += ($qty * $cost);
            }
        } catch (Throwable $e) {}

        $autoMap = [
            '1101' => $sumBal($pdo, 'safes', $tenantId),
            '1102' => $sumBal($pdo, 'banks', $tenantId),
            '1103' => $sumBal($pdo, 'customers', $tenantId),
            '1105' => round($invVal, 2),
            '2101' => $sumBal($pdo, 'suppliers', $tenantId),
        ];

        // Sales & Purchases live rollups (excluding preliminary/draft/GRN/deleted)
        try {
            $stS = $pdo->prepare("SELECT data FROM sales_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $stS->execute([$tenantId]);
            $sTot = 0.0; $sRet = 0.0;
            while ($r = $stS->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '{}', true);
                if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
                $stStr = strtolower((string)($d['status'] ?? ''));
                if (in_array($stStr, ['preliminary','draft','split','archived','cancelled'], true) || ($d['saleType'] ?? '') === 'preliminary') continue;
                $cur = strtoupper((string)($d['currency'] ?? 'SDG'));
                $rt = (float)($d['exchangeRate'] ?? 1);
                $g = abs((float)($d['grandTotal'] ?? ($d['netTotal'] ?? ($d['total'] ?? 0))));
                $sdg = ($cur !== 'SDG' && $rt > 1) ? ($g * $rt) : $g;
                if (!empty($d['isReturn']) || $stStr === 'returned') $sRet += $sdg; else $sTot += $sdg;
            }
            $autoMap['4101'] = round($sTot, 2);
            $autoMap['4102'] = round($sRet, 2);
        } catch (Throwable $e) {}

        try {
            $stP = $pdo->prepare("SELECT data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $stP->execute([$tenantId]);
            $pTot = 0.0;
            while ($r = $stP->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '{}', true);
                if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted']) || !empty($d['isGRN'])) continue;
                $stStr = strtolower((string)($d['status'] ?? ''));
                if (in_array($stStr, ['preliminary','draft','split','archived','cancelled'], true)) continue;
                $cur = strtoupper((string)($d['currency'] ?? 'SDG'));
                $rt = (float)($d['exchangeRate'] ?? 1);
                $g = abs((float)($d['grandTotal'] ?? ($d['netTotal'] ?? ($d['total'] ?? 0))));
                $sdg = ($cur !== 'SDG' && $rt > 1) ? ($g * $rt) : $g;
                $pTot += (!empty($d['isReturn']) || $stStr === 'returned') ? -$sdg : $sdg;
            }
            $autoMap['5102'] = round($pTot, 2);
        } catch (Throwable $e) {}

        foreach ($accounts as &$a) {
            $c = (string)($a['code'] ?? '');
            if (isset($autoMap[$c])) {
                $a['currentBalance'] = $autoMap[$c];
                $a['autoComputed'] = true;
            }
        }
        unset($a);
        // Roll up parent groups automatically
        foreach ($accounts as &$a) {
            if (!empty($a['isGroup'])) {
                $p = (string)($a['code'] ?? '');
                $sum = 0.0;
                foreach ($accounts as $child) {
                    if (empty($child['isGroup']) && strpos((string)($child['code'] ?? ''), $p) === 0) {
                        $sum += (float)($child['currentBalance'] ?? 0);
                    }
                }
                $a['currentBalance'] = round($sum, 2);
                $a['autoComputed'] = true;
            }
        }
        unset($a);
        return $accounts;
    }
}
