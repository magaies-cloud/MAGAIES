<?php
require __DIR__ . '/db.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

try {
    $grid_id = preg_replace('/[^a-zA-Z0-9_\-:.]/', '', trim((string)($_GET['grid_id'] ?? '')));
    if (!$grid_id || strlen($grid_id) > 96) {
        echo json_encode(['config' => null]);
        exit;
    }

    $tenantId = (int)resolveCurrentTenantId($pdo);
    $tenantKey = 'tenant_' . $tenantId . '_grid_config_' . $grid_id;
    $allowLegacy = in_array($grid_id, ['purchase_grid', 'sales_grid', 'purchase_grid_default', 'sales_grid_default'], true) && $tenantId <= 1;

    if ($allowLegacy) {
        $legacyKey = 'grid_config_' . $grid_id;
        $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?) ORDER BY (setting_key = ?) DESC LIMIT 1");
        $stmt->execute([$tenantKey, $legacyKey, $tenantKey]);
    } else {
        $stmt = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$tenantKey]);
    }
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && $row['setting_value']) {
        echo json_encode(['config' => json_decode($row['setting_value'], true)]);
    } else {
        echo json_encode(['config' => null]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
