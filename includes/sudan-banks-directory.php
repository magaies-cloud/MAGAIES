<?php
// Permanent Global Sudanese Banks Directory (16 Official Banks from BBAN Engine)
// Stored permanently in MySQL `global_settings` under `erp_sudan_banks_directory_v1` (shared across all tenants).

if (!function_exists('getSudanBanksDirectoryDefault')) {
    function getSudanBanksDirectoryDefault(): array {
        return [
            ['code' => '040', 'name' => 'بنك الخرطوم', 'bban_pattern' => '040|XXXXXXX|0001', 'app' => 'بنكك'],
            ['code' => '240', 'name' => 'بنك أم درمان الوطني', 'bban_pattern' => '240|XXXXXXX|0001', 'app' => 'أوكاش'],
            ['code' => '02',  'name' => 'بنك فيصل الإسلامي', 'bban_pattern' => '02|XXXXXXXX|0001', 'app' => 'فوري'],
            ['code' => '150', 'name' => 'بنك النيل الأزرق المشرق', 'bban_pattern' => '150000|XXXXXXXX|', 'app' => 'مشرق'],
            ['code' => '140', 'name' => 'البنك الإسلامي السوداني', 'bban_pattern' => '14000|XXXX|00001', 'app' => 'الإسلامي'],
            ['code' => 'SAH', 'name' => 'بنك النيل', 'bban_pattern' => 'sahel', 'app' => 'ساهل / سريع'],
            ['code' => '222', 'name' => 'بنك المزارع التجاري', 'bban_pattern' => '222|XXXXXXXXXXX|', 'app' => 'المزارع'],
            ['code' => '110', 'name' => 'البنك الفرنسي السوداني', 'bban_pattern' => '110|XXXXXX|00001', 'app' => 'الفرنسي'],
            ['code' => '03',  'name' => 'البنك الزراعي السوداني', 'bban_pattern' => '03|XXXXXXX|01001', 'app' => 'الزراعي'],
            ['code' => '180', 'name' => 'بنك السلام السوداني', 'bban_pattern' => '180|XXXXXX|00001', 'app' => 'السلام'],
            ['code' => '070', 'name' => 'بنك البركة السوداني', 'bban_pattern' => '070|XXXXXX|00001', 'app' => 'البركة'],
            ['code' => '090', 'name' => 'بنك الثروة الحيوانية', 'bban_pattern' => '090|XXXXXX|00001', 'app' => 'الثروة الحيوانية'],
            ['code' => '120', 'name' => 'بنك العمال الوطني', 'bban_pattern' => '120|XXXXXX|00001', 'app' => 'العمال'],
            ['code' => '160', 'name' => 'البنك العقاري التجاري', 'bban_pattern' => '160|XXXXXX|00001', 'app' => 'العقاري'],
            ['code' => '130', 'name' => 'بنك التنمية الصناعية', 'bban_pattern' => '130|XXXXXX|00001', 'app' => 'التنمية الصناعية'],
            ['code' => '170', 'name' => 'بنك المال المتحد', 'bban_pattern' => '170|XXXXXX|00001', 'app' => 'المال المتحد'],
        ];
    }
}

if (!function_exists('getSudanBanksDirectoryFromDB')) {
    function getSudanBanksDirectoryFromDB($pdo = null): array {
        $defaults = getSudanBanksDirectoryDefault();
        try {
            if (!$pdo) {
                $dbFile = __DIR__ . '/../api/db.php';
                if (file_exists($dbFile)) require_once $dbFile;
                if (!$pdo && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) $pdo = $GLOBALS['pdo'];
                if (!$pdo && function_exists('getDBConnection')) $pdo = getDBConnection();
            }
            if ($pdo instanceof PDO) {
                $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = 'erp_sudan_banks_directory_v1' LIMIT 1");
                $stmt->execute();
                $val = $stmt->fetchColumn();
                if ($val) {
                    $decoded = json_decode($val, true);
                    if (is_array($decoded) && count($decoded) > 0) {
                        return $decoded;
                    }
                }
                // Permanently seed into MySQL global_settings so it persists across all tenants
                $jsonVal = json_encode($defaults, JSON_UNESCAPED_UNICODE);
                $ins = $pdo->prepare("INSERT INTO global_settings (setting_key, setting_value) VALUES ('erp_sudan_banks_directory_v1', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $ins->execute([$jsonVal]);
            }
        } catch (\Throwable $_e) {}
        return $defaults;
    }
}
