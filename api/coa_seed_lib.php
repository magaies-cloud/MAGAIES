<?php
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'error' => 'Forbidden: internal library'], JSON_UNESCAPED_UNICODE);
    exit;
}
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
        $ins = $pdo->prepare("INSERT INTO accounts (tenant_id, data, is_deleted) VALUES (?, ?, 0)");
        foreach ($defaults as $acc) {
            $acc['status'] = 'active';
            $acc['deleted'] = 0;
            $acc['createdAt'] = date('Y-m-d H:i:s');
            $ins->execute([$tenantId, json_encode($acc, JSON_UNESCAPED_UNICODE)]);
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
        $pendInvVal = 0.0;
        $itemCostMap = [];
        try {
            $stI = $pdo->prepare("SELECT data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $stI->execute([$tenantId]);
            while ($r = $stI->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '{}', true);
                if (!is_array($d) || !empty($d['deleted'])) continue;
                $cost = (float)($d['costPrice'] ?? ($d['averageCost'] ?? ($d['lastPurchaseCost'] ?? ($d['purchasePrice'] ?? 0))));
                if ($cost <= 0 && !empty($d['openingQty']) && !empty($d['openingValue'])) {
                    $cost = (float)$d['openingValue'] / max(0.0001, (float)$d['openingQty']);
                }
                if (!empty($d['id'])) $itemCostMap[(string)$d['id']] = $cost;
                $qty = 0.0;
                if (isset($d['stock']) && is_array($d['stock'])) {
                    foreach ($d['stock'] as $wk => $qv) {
                        if (!is_numeric($qv)) continue;
                        if (strtoupper((string)$wk) === 'PENDING_RECEIPT') $pendInvVal += ((float)$qv * $cost);
                        else $qty += (float)$qv;
                    }
                } else {
                    $qty = (float)($d['currentStock'] ?? ($d['quantity'] ?? 0));
                }
                $invVal += ($qty * $cost);
            }
        } catch (Throwable $e) {}

        // Checks (1104 Notes Receivable & 2102 Notes Payable)
        $chkIn = 0.0; $chkOut = 0.0;
        try {
            $stC = $pdo->prepare("SELECT data FROM checks WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $stC->execute([$tenantId]);
            while ($r = $stC->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '{}', true);
                if (!is_array($d) || !empty($d['deleted'])) continue;
                $stStr = strtolower((string)($d['status'] ?? 'pending'));
                if (in_array($stStr, ['collected','paid','cleared','bounced','returned','rejected','cancelled','محصل','مصروف','ملغي','مرتد','مرتجع'], true)) continue;
                $amt = (float)($d['amount'] ?? 0);
                $dir = strtolower((string)($d['type'] ?? $d['direction'] ?? 'in'));
                if (in_array($dir, ['in','incoming','receivable','قبض','وارد'], true)) $chkIn += $amt;
                else $chkOut += $amt;
            }
        } catch (Throwable $e) {}

        $autoMap = [
            '1101' => $sumBal($pdo, 'safes', $tenantId),
            '1102' => $sumBal($pdo, 'banks', $tenantId),
            '1103' => $sumBal($pdo, 'customers', $tenantId),
            '1104' => round($chkIn, 2),
            '1105' => round($invVal, 2),
            '1106' => round($pendInvVal, 2),
            '2101' => $sumBal($pdo, 'suppliers', $tenantId),
            '2102' => round($chkOut, 2),
        ];

        // Sales, Returns, Discounts, COGS & Output VAT live rollups
        $outVat = 0.0; $inVat = 0.0;
        try {
            $stS = $pdo->prepare("SELECT data FROM sales_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $stS->execute([$tenantId]);
            $sTot = 0.0; $sRet = 0.0; $sDisc = 0.0; $cogsTot = 0.0;
            while ($r = $stS->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '{}', true);
                if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted']) || !empty($d['wasSplit']) || !empty($d['isGDN'])) continue;
                $stStr = strtolower((string)($d['status'] ?? ''));
                if (in_array($stStr, ['preliminary','draft','split','archived','cancelled'], true) || ($d['saleType'] ?? '') === 'preliminary') continue;
                $cur = strtoupper((string)($d['currency'] ?? 'SDG'));
                $rt = (float)($d['exchangeRate'] ?? 1);
                $fx = ($cur !== 'SDG' && $rt > 1) ? $rt : 1.0;
                $g = abs((float)($d['grandTotal'] ?? ($d['netTotal'] ?? ($d['total'] ?? 0))));
                $sdg = $g * $fx;
                $isRet = !empty($d['isReturn']) || $stStr === 'returned' || strtolower((string)($d['type'] ?? '')) === 'return';
                $sign = $isRet ? -1.0 : 1.0;
                if ($isRet) $sRet += $sdg; else $sTot += $sdg;
                $sDisc += ((float)($d['discount'] ?? $d['discountAmount'] ?? 0) * $fx) * $sign;
                $outVat += ((float)($d['taxAmount'] ?? $d['vatAmount'] ?? $d['tax'] ?? 0) * $fx) * $sign;
                foreach (($d['items'] ?? []) as $ln) {
                    $q = (float)($ln['qty'] ?? $ln['quantity'] ?? 0) * ((float)($ln['factor'] ?? 1) ?: 1.0);
                    $c = (float)($ln['costPrice'] ?? $ln['cost'] ?? 0);
                    if ($c > 0) $c *= $fx;
                    elseif (!empty($ln['itemId']) && isset($itemCostMap[(string)$ln['itemId']])) $c = $itemCostMap[(string)$ln['itemId']];
                    $cogsTot += $sign * ($q * $c);
                }
            }
            $autoMap['4101'] = round($sTot, 2);
            $autoMap['4102'] = round($sRet, 2);
            $autoMap['4103'] = round(max(0.0, $sDisc), 2);
            $autoMap['5101'] = round(max(0.0, $cogsTot), 2);
        } catch (Throwable $e) {}

        // Purchases (excluding GRN, inventory adjustments, wasSplit, draft/cancelled)
        try {
            $stP = $pdo->prepare("SELECT data FROM purchase_invoices WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $stP->execute([$tenantId]);
            $pTot = 0.0; $pRet = 0.0;
            while ($r = $stP->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '{}', true);
                if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted']) || !empty($d['isGRN']) || !empty($d['isAdjustment']) || !empty($d['wasSplit'])) continue;
                $stStr = strtolower((string)($d['status'] ?? ''));
                if (in_array($stStr, ['preliminary','draft','split','archived','cancelled'], true)) continue;
                $invNoU = strtoupper((string)($d['invoiceNo'] ?? $d['id'] ?? ''));
                if (strpos($invNoU, 'GRN-') === 0 || strpos($invNoU, 'ADJ-') === 0) continue;
                $cur = strtoupper((string)($d['currency'] ?? 'SDG'));
                $rt = (float)($d['exchangeRate'] ?? 1);
                $fx = ($cur !== 'SDG' && $rt > 1) ? $rt : 1.0;
                $g = abs((float)($d['grandTotal'] ?? ($d['netTotal'] ?? ($d['total'] ?? 0))));
                $sdg = $g * $fx;
                $isRet = !empty($d['isReturn']) || $stStr === 'returned' || strtolower((string)($d['type'] ?? '')) === 'return';
                if ($isRet) { $pRet += $sdg; $inVat -= ((float)($d['taxAmount'] ?? $d['vatAmount'] ?? $d['tax'] ?? 0) * $fx); }
                else { $pTot += $sdg; $inVat += ((float)($d['taxAmount'] ?? $d['vatAmount'] ?? $d['tax'] ?? 0) * $fx); }
            }
            $autoMap['5102'] = round($pTot - $pRet, 2);
            $autoMap['2103'] = round(max(0.0, $outVat - $inVat), 2);
        } catch (Throwable $e) {}

        // GL rollups for Operating Expenses, Drawings & Equity (5103, 5104, 5201..5204, 3104)
        try {
            $stG = $pdo->prepare("SELECT data FROM gl_entries WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
            $stG->execute([$tenantId]);
            $glAcc = ['5103'=>0.0,'5104'=>0.0,'5201'=>0.0,'5202'=>0.0,'5203'=>0.0,'5204'=>0.0,'3104'=>0.0];
            while ($r = $stG->fetch(PDO::FETCH_ASSOC)) {
                $d = json_decode($r['data'] ?? '{}', true);
                if (!is_array($d) || !empty($d['deleted'])) continue;
                $code = (string)($d['coaCode'] ?? '');
                $dr = (float)($d['debit'] ?? 0); $cr = (float)($d['credit'] ?? 0);
                if ($code !== '' && isset($glAcc[$code])) {
                    $glAcc[$code] += ($dr - $cr);
                } else {
                    $txt = mb_strtolower((string)(($d['account'] ?? '') . ' ' . ($d['accountName'] ?? '')), 'UTF-8');
                    if (mb_strpos($txt, 'مسحوبات') !== false || strpos($txt, 'drawings') !== false) $glAcc['3104'] += ($dr - $cr);
                    elseif (mb_strpos($txt, 'ترحيل') !== false || mb_strpos($txt, 'شحن') !== false || mb_strpos($txt, 'عتالة') !== false) $glAcc['5103'] += ($dr - $cr);
                    elseif (mb_strpos($txt, 'جرد') !== false || mb_strpos($txt, 'تلف') !== false) $glAcc['5104'] += ($dr - $cr);
                    elseif (mb_strpos($txt, 'راتب') !== false || mb_strpos($txt, 'رواتب') !== false || mb_strpos($txt, 'أجور') !== false) $glAcc['5201'] += ($dr - $cr);
                    elseif (mb_strpos($txt, 'إيجار') !== false || mb_strpos($txt, 'ايجار') !== false || mb_strpos($txt, 'كهرباء') !== false) $glAcc['5202'] += ($dr - $cr);
                    elseif (mb_strpos($txt, 'عمولة') !== false || mb_strpos($txt, 'فروق عملة') !== false) $glAcc['5204'] += ($dr - $cr);
                    elseif (strpos($txt, 'exp-') === 0 && strpos($txt, 'exp-purchases') === false && strpos($txt, 'exp-cogs') === false) $glAcc['5203'] += ($dr - $cr);
                }
            }
            foreach ($glAcc as $gc => $gv) {
                if (abs($gv) > 0.005) $autoMap[$gc] = round($gv, 2);
            }
        } catch (Throwable $e) {}

        foreach ($accounts as &$a) {
            $c = (string)($a['code'] ?? '');
            if (isset($autoMap[$c])) {
                $a['currentBalance'] = $autoMap[$c];
                $a['autoComputed'] = true;
            }
        }
        unset($a);
        // Roll up parent groups automatically — subtracting contra accounts (4102, 4103, 3104, 5102 contra returns, or opposite nature)
        foreach ($accounts as &$a) {
            if (!empty($a['isGroup'])) {
                $p = (string)($a['code'] ?? '');
                $parentNature = strtolower((string)($a['nature'] ?? ''));
                $sum = 0.0;
                foreach ($accounts as $child) {
                    if (empty($child['isGroup']) && strpos((string)($child['code'] ?? ''), $p) === 0) {
                        $cCode = (string)($child['code'] ?? '');
                        $cNature = strtolower((string)($child['nature'] ?? ''));
                        $cName = (string)($child['name'] ?? '');
                        $val = (float)($child['currentBalance'] ?? 0);
                        $isContra = ($parentNature !== '' && $cNature !== '' && $cNature !== $parentNature)
                            || in_array($cCode, ['4102', '4103', '3104'], true)
                            || ($cCode === '5102' && mb_strpos($cName, 'مردودات') !== false)
                            || mb_strpos($cName, 'مردودات') !== false
                            || mb_strpos($cName, 'مسحوبات') !== false;
                        $sum += $isContra ? -$val : $val;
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
