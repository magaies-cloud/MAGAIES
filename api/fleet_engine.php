<?php
// MAGAIEES ERP 2027 - Unified Atomic Smart Fleet, Fuel, Diesel Theft AI & Maintenance Shield (7x1 + Sudan/MENA Layer)
// Synthesizes: Fleetio + Samsara + Geotab + Motive + Verizon Connect + Webfleet + Chevin FleetWave
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';

$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (!$pdo) { http_response_code(500); echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE); exit; }

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = ($method === 'POST') ? file_get_contents('php://input') : '';
$jsonBody = (!empty($rawBody)) ? (json_decode($rawBody, true) ?: []) : [];
$action = (string)($_GET['action'] ?? $_POST['action'] ?? $jsonBody['action'] ?? 'bootstrap');

$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;
if ($activeTid <= 0) { http_response_code(401); echo json_encode(['success' => false, 'error' => 'يلزم تسجيل الدخول للمنشأة أولاً'], JSON_UNESCAPED_UNICODE); exit; }
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
if (function_exists("agEnforcePanicLockOnPost")) { agEnforcePanicLockOnPost($pdo, $activeTid, $method, $action, [], [], ["bootstrap", "status", "summary"]); }
agEnsureTables($pdo);

// Zero-Clean Tenant-Isolated Fleet Tables (6 Normalized ACID Tables — Zero demo seeds!)
$stamp = sys_get_temp_dir() . '/magaies_fleet_v1.stamp';
if (!file_exists($stamp)) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS fleet_vehicles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            plate_no VARCHAR(60) NOT NULL,
            vehicle_name VARCHAR(160) NOT NULL,
            asset_type ENUM('truck','van','car','generator','heavy_machinery') NOT NULL DEFAULT 'truck',
            meter_unit ENUM('km','hours') NOT NULL DEFAULT 'km',
            fuel_type ENUM('diesel','petrol','hybrid') NOT NULL DEFAULT 'diesel',
            driver_name VARCHAR(120) NOT NULL DEFAULT '',
            tank_capacity_l DECIMAL(10,2) NOT NULL DEFAULT 120.00,
            std_efficiency DECIMAL(10,2) NOT NULL DEFAULT 6.00,
            current_meter DECIMAL(12,1) NOT NULL DEFAULT 0.0,
            oil_interval DECIMAL(10,1) NOT NULL DEFAULT 5000.0,
            last_oil_meter DECIMAL(12,1) NOT NULL DEFAULT 0.0,
            last_oil_date DATE NULL,
            harsh_climate TINYINT(1) NOT NULL DEFAULT 1,
            license_expiry DATE NULL,
            insurance_expiry DATE NULL,
            status ENUM('active','maintenance','blocked_safety') NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_fv_t_plate (tenant_id, plate_no),
            INDEX idx_fv_t (tenant_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS fleet_fuel_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            vehicle_id INT NOT NULL,
            driver_name VARCHAR(120) NOT NULL DEFAULT '',
            receipt_no VARCHAR(80) NOT NULL DEFAULT '',
            fuel_source ENUM('pump','private_barrel','parallel_highway') NOT NULL DEFAULT 'pump',
            input_unit ENUM('liter','gallon_imp','gallon_us','barrel') NOT NULL DEFAULT 'liter',
            input_qty DECIMAL(12,3) NOT NULL DEFAULT 0.000,
            liters DECIMAL(12,3) NOT NULL DEFAULT 0.000,
            currency VARCHAR(10) NOT NULL DEFAULT 'SDG',
            fx_rate DECIMAL(15,4) NOT NULL DEFAULT 1.0000,
            unit_price_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            total_cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            prev_meter DECIMAL(12,1) NOT NULL DEFAULT 0.0,
            new_meter DECIMAL(12,1) NOT NULL DEFAULT 0.0,
            delta_meter DECIMAL(12,1) NOT NULL DEFAULT 0.0,
            actual_efficiency DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            anomaly_pct DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            fraud_flagged TINYINT(1) NOT NULL DEFAULT 0,
            fraud_reason VARCHAR(255) NULL,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ffl_t_v (tenant_id, vehicle_id, created_at),
            INDEX idx_ffl_rcpt (tenant_id, receipt_no)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS fleet_maintenance (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            vehicle_id INT NOT NULL,
            service_type ENUM('oil_change','filter_diesel','tires','battery','engine_repair','brakes','license_renew','other') NOT NULL DEFAULT 'oil_change',
            workshop_name VARCHAR(160) NOT NULL DEFAULT '',
            meter_at_service DECIMAL(12,1) NOT NULL DEFAULT 0.0,
            parts_cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            labor_cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            total_cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            next_due_meter DECIMAL(12,1) NULL,
            notes VARCHAR(255) NULL,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_fm_t_v (tenant_id, vehicle_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS fleet_trips (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            trip_no VARCHAR(60) NOT NULL,
            vehicle_id INT NOT NULL,
            driver_name VARCHAR(120) NOT NULL DEFAULT '',
            route_from VARCHAR(120) NOT NULL DEFAULT '',
            route_to VARCHAR(120) NOT NULL DEFAULT '',
            start_meter DECIMAL(12,1) NOT NULL DEFAULT 0.0,
            end_meter DECIMAL(12,1) NOT NULL DEFAULT 0.0,
            distance_units DECIMAL(12,1) NOT NULL DEFAULT 0.0,
            revenue_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            imprest_given_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            fuel_cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            tolls_transit_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            driver_allowance_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            scale_labor_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            commission_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            road_repair_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            total_cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            net_profit_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            imprest_balance_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            cost_per_unit_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            is_loss TINYINT(1) NOT NULL DEFAULT 0,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ft_t_v (tenant_id, vehicle_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS fleet_dvir_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            vehicle_id INT NOT NULL,
            driver_name VARCHAR(120) NOT NULL DEFAULT '',
            meter_reading DECIMAL(12,1) NOT NULL DEFAULT 0.0,
            oil_ok TINYINT(1) NOT NULL DEFAULT 1,
            radiator_ok TINYINT(1) NOT NULL DEFAULT 1,
            brakes_ok TINYINT(1) NOT NULL DEFAULT 1,
            tires_ok TINYINT(1) NOT NULL DEFAULT 1,
            lights_ok TINYINT(1) NOT NULL DEFAULT 1,
            steering_ok TINYINT(1) NOT NULL DEFAULT 1,
            passed TINYINT(1) NOT NULL DEFAULT 1,
            defect_notes VARCHAR(255) NULL,
            seal_hash VARCHAR(32) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_fd_t_v (tenant_id, vehicle_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS fleet_tires (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            vehicle_id INT NOT NULL,
            component_type ENUM('tire','battery') NOT NULL DEFAULT 'tire',
            position_label VARCHAR(60) NOT NULL DEFAULT 'أمامي يمين',
            brand_serial VARCHAR(120) NOT NULL DEFAULT '',
            install_meter DECIMAL(12,1) NOT NULL DEFAULT 0.0,
            expected_life_units DECIMAL(12,1) NOT NULL DEFAULT 60000.0,
            cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            status ENUM('mounted','replaced') NOT NULL DEFAULT 'mounted',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_fti_t_v (tenant_id, vehicle_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($stamp, (string)time());
    } catch (Throwable $e) {}
}

function flLoadUsdRate($pdo, $tid) {
    try {
        $st = $pdo->prepare("SELECT setting_value FROM global_settings WHERE setting_key IN (?, ?, ?) LIMIT 1");
        $st->execute(['tenant_' . $tid . '_usd_rate', 'tenant_' . $tid . '_exchange_rate', 'usd_rate']);
        $v = (float)$st->fetchColumn();
        return ($v > 1) ? $v : 2500.0;
    } catch (Throwable $e) { return 2500.0; }
}

function flUnitToLiters($unit, $qty) {
    $q = max(0.0, (float)$qty);
    if ($unit === 'gallon_imp') return round($q * 4.546, 3);
    if ($unit === 'gallon_us') return round($q * 3.785, 3);
    if ($unit === 'barrel') return round($q * 200.0, 3);
    return round($q, 3);
}

// AI Intelligence Evaluator per Vehicle (Fleetio PM + Samsara Theft Risk + Geotab Bleeding Asset + Chevin TCO + MENA Harsh Climate)
function flEnrichVehicles($pdo, $tid, $vehicles) {
    if (empty($vehicles)) return [];
    $fuelAgg = []; $maintAgg = []; $tripAgg = [];
    $stF = $pdo->prepare("SELECT vehicle_id, COUNT(*) AS cnt, COALESCE(SUM(liters),0) AS tot_l, COALESCE(SUM(total_cost_sdg),0) AS tot_cost, COALESCE(SUM(delta_meter),0) AS tot_dist, COALESCE(SUM(fraud_flagged),0) AS frauds, MIN(created_at) AS first_at, MAX(created_at) AS last_at FROM fleet_fuel_logs WHERE tenant_id = ? GROUP BY vehicle_id");
    $stF->execute([$tid]);
    while ($r = $stF->fetch(PDO::FETCH_ASSOC)) $fuelAgg[(int)$r['vehicle_id']] = $r;

    $stM = $pdo->prepare("SELECT vehicle_id, COUNT(*) AS cnt, COALESCE(SUM(total_cost_sdg),0) AS tot_cost FROM fleet_maintenance WHERE tenant_id = ? GROUP BY vehicle_id");
    $stM->execute([$tid]);
    while ($r = $stM->fetch(PDO::FETCH_ASSOC)) $maintAgg[(int)$r['vehicle_id']] = $r;

    $stT = $pdo->prepare("SELECT vehicle_id, COUNT(*) AS cnt, COALESCE(SUM(revenue_sdg),0) AS tot_rev, COALESCE(SUM(total_cost_sdg),0) AS tot_cost, COALESCE(SUM(net_profit_sdg),0) AS tot_net, COALESCE(SUM(is_loss),0) AS losses FROM fleet_trips WHERE tenant_id = ? GROUP BY vehicle_id");
    $stT->execute([$tid]);
    while ($r = $stT->fetch(PDO::FETCH_ASSOC)) $tripAgg[(int)$r['vehicle_id']] = $r;

    $todayTs = time();
    $out = [];
    foreach ($vehicles as $v) {
        $vid = (int)$v['id'];
        $fa = $fuelAgg[$vid] ?? ['cnt'=>0,'tot_l'=>0,'tot_cost'=>0,'tot_dist'=>0,'frauds'=>0];
        $ma = $maintAgg[$vid] ?? ['cnt'=>0,'tot_cost'=>0];
        $ta = $tripAgg[$vid] ?? ['cnt'=>0,'tot_rev'=>0,'tot_cost'=>0,'tot_net'=>0,'losses'=>0];

        // MENA Harsh-Climate Factor: reduces oil interval by 15% automatically to protect engine/pump
        $effInterval = ((int)$v['harsh_climate'] === 1) ? round((float)$v['oil_interval'] * 0.85, 1) : (float)$v['oil_interval'];
        $nextOilMeter = round((float)$v['last_oil_meter'] + $effInterval, 1);
        $oilRemain = round($nextOilMeter - (float)$v['current_meter'], 1);
        $oilStatus = ($oilRemain <= 0) ? 'overdue' : (($oilRemain <= ($effInterval * 0.15)) ? 'due_soon' : 'ok');

        // Document expiry alerts (Verizon Vault)
        $docAlerts = [];
        foreach (['license_expiry' => 'الترخيص', 'insurance_expiry' => 'التأمين'] as $col => $lbl) {
            if (!empty($v[$col]) && strtotime($v[$col]) !== false) {
                $dLeft = (int)floor((strtotime($v[$col]) - $todayTs) / 86400);
                if ($dLeft <= 30) $docAlerts[] = ($dLeft < 0) ? ("⛔ {$lbl} منتهي منذ " . abs($dLeft) . " يوم") : ("⚠️ {$lbl} ينتهي خلال {$dLeft} يوم");
            }
        }

        // Chevin TCO + Fleetio Cost per KM/Hour
        $tco = round((float)$fa['tot_cost'] + (float)$ma['tot_cost'], 2);
        $totDist = max(0.0, (float)$fa['tot_dist']);
        $costPerUnit = ($totDist > 0) ? round($tco / $totDist, 2) : 0.0;
        $avgEff = 0.0;
        if ((float)$fa['tot_l'] > 0 && $totDist > 0) {
            $avgEff = ($v['meter_unit'] === 'hours') ? round((float)$fa['tot_l'] / $totDist, 2) : round($totDist / (float)$fa['tot_l'], 2);
        }

        // AI Risk Score (0-100) + Bleeding Asset Diagnosis (Samsara + Geotab AI)
        $risk = 0;
        $risk += min(50, (int)$fa['frauds'] * 25);
        if ($oilStatus === 'overdue') $risk += 25; elseif ($oilStatus === 'due_soon') $risk += 10;
        if ($v['status'] === 'blocked_safety') $risk += 30;
        if (!empty($docAlerts)) $risk += 15;
        $bleeding = ((float)$ta['tot_rev'] > 0 && ((float)$ma['tot_cost'] / (float)$ta['tot_rev']) > 0.35) || ((int)$ta['losses'] >= 2);
        if ($bleeding) $risk += 20;
        $risk = min(100, $risk);

        $aiAdvice = '✅ أداء المركبة ممتاز ومستقر';
        if ($v['status'] === 'blocked_safety') $aiAdvice = '🛑 محظور التحرك (فشل فحص السلامة DVIR) — يلزم صيانة فورية';
        elseif ((int)$fa['frauds'] > 0) $aiAdvice = '🚨 إنذار AI: رُصدت مخالفات وقود/ديزل (' . $fa['frauds'] . ') — راجع العداد والإيصالات فوراً';
        elseif ($oilStatus === 'overdue') $aiAdvice = '🛢️ خطر تلف المحرك: تجاوز موعد غيار الزيت بـ ' . abs($oilRemain) . ' ' . ($v['meter_unit']==='hours'?'ساعة':'كم');
        elseif ($bleeding) $aiAdvice = '🩸 أصل نازف (Geotab AI): مصاريف الصيانة/الخسائر مرتفعة — يُوصى بمراجعة العمرة أو الإحلال';
        elseif (!empty($docAlerts)) $aiAdvice = $docAlerts[0];

        $v['effective_oil_interval'] = $effInterval;
        $v['next_oil_meter'] = $nextOilMeter;
        $v['oil_remain'] = $oilRemain;
        $v['oil_status'] = $oilStatus;
        $v['doc_alerts'] = $docAlerts;
        $v['fuel_liters_total'] = round((float)$fa['tot_l'], 2);
        $v['fuel_cost_total'] = round((float)$fa['tot_cost'], 2);
        $v['maint_cost_total'] = round((float)$ma['tot_cost'], 2);
        $v['tco_sdg'] = $tco;
        $v['cost_per_unit'] = $costPerUnit;
        $v['actual_avg_efficiency'] = $avgEff;
        $v['fraud_hits'] = (int)$fa['frauds'];
        $v['trips_count'] = (int)$ta['cnt'];
        $v['trips_revenue'] = round((float)$ta['tot_rev'], 2);
        $v['trips_net_profit'] = round((float)$ta['tot_net'], 2);
        $v['is_bleeding'] = $bleeding;
        $v['ai_risk_score'] = $risk;
        $v['ai_advice'] = $aiAdvice;
        $out[] = $v;
    }
    return $out;
}

// ============================================================================
// 1. BOOTSTRAP — Full Smart Fleet & Fuel AI Dashboard
// ============================================================================
if ($action === 'bootstrap') {
    $usdRate = flLoadUsdRate($pdo, $activeTid);
    $stV = $pdo->prepare("SELECT * FROM fleet_vehicles WHERE tenant_id = ? ORDER BY id DESC");
    $stV->execute([$activeTid]);
    $vehicles = flEnrichVehicles($pdo, $activeTid, $stV->fetchAll(PDO::FETCH_ASSOC));

    $stF = $pdo->prepare("SELECT f.*, v.plate_no, v.vehicle_name, v.meter_unit FROM fleet_fuel_logs f LEFT JOIN fleet_vehicles v ON v.id = f.vehicle_id WHERE f.tenant_id = ? ORDER BY f.id DESC LIMIT 50");
    $stF->execute([$activeTid]);
    $fuelLogs = $stF->fetchAll(PDO::FETCH_ASSOC);

    $stM = $pdo->prepare("SELECT m.*, v.plate_no, v.vehicle_name, v.meter_unit FROM fleet_maintenance m LEFT JOIN fleet_vehicles v ON v.id = m.vehicle_id WHERE m.tenant_id = ? ORDER BY m.id DESC LIMIT 40");
    $stM->execute([$activeTid]);
    $maintLogs = $stM->fetchAll(PDO::FETCH_ASSOC);

    $stT = $pdo->prepare("SELECT t.*, v.plate_no, v.vehicle_name, v.meter_unit FROM fleet_trips t LEFT JOIN fleet_vehicles v ON v.id = t.vehicle_id WHERE t.tenant_id = ? ORDER BY t.id DESC LIMIT 40");
    $stT->execute([$activeTid]);
    $trips = $stT->fetchAll(PDO::FETCH_ASSOC);

    $stD = $pdo->prepare("SELECT d.*, v.plate_no, v.vehicle_name FROM fleet_dvir_logs d LEFT JOIN fleet_vehicles v ON v.id = d.vehicle_id WHERE d.tenant_id = ? ORDER BY d.id DESC LIMIT 30");
    $stD->execute([$activeTid]);
    $dvirs = $stD->fetchAll(PDO::FETCH_ASSOC);

    $stTi = $pdo->prepare("SELECT ti.*, v.plate_no, v.vehicle_name, v.current_meter, v.meter_unit FROM fleet_tires ti LEFT JOIN fleet_vehicles v ON v.id = ti.vehicle_id WHERE ti.tenant_id = ? ORDER BY ti.id DESC LIMIT 50");
    $stTi->execute([$activeTid]);
    $tires = [];
    while ($tr = $stTi->fetch(PDO::FETCH_ASSOC)) {
        $lived = max(0.0, round((float)$tr['current_meter'] - (float)$tr['install_meter'], 1));
        $exp = max(1.0, (float)$tr['expected_life_units']);
        $tr['lived_units'] = $lived;
        $tr['wear_pct'] = min(100, round(($lived / $exp) * 100, 1));
        $tr['cost_per_1k'] = ($lived > 0) ? round(((float)$tr['cost_sdg'] / $lived) * 1000, 2) : 0.0;
        $tires[] = $tr;
    }

    $alerts = [];
    try {
        $stA = $pdo->prepare("SELECT event_type, severity, actor_name, amount_sdg, details, seal_hash, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND module_name = 'fleet' ORDER BY id DESC LIMIT 25");
        $stA->execute([$activeTid]);
        $alerts = $stA->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}

    $totTco = 0.0; $oilOverdue = 0; $fraudHits = 0; $tripNet = 0.0; $blockedSafe = 0;
    foreach ($vehicles as $v) {
        $totTco += (float)$v['tco_sdg'];
        if ($v['oil_status'] === 'overdue') $oilOverdue++;
        $fraudHits += (int)$v['fraud_hits'];
        $tripNet += (float)$v['trips_net_profit'];
        if ($v['status'] === 'blocked_safety') $blockedSafe++;
    }

    echo json_encode([
        'success' => true,
        'usd_rate' => $usdRate,
        'kpis' => [
            'vehicles_count' => count($vehicles),
            'oil_overdue_count' => $oilOverdue,
            'fraud_alerts_count' => $fraudHits,
            'blocked_safety_count' => $blockedSafe,
            'total_tco_sdg' => round($totTco, 2),
            'trips_net_profit_sdg' => round($tripNet, 2)
        ],
        'vehicles' => $vehicles,
        'fuel_logs' => $fuelLogs,
        'maintenance' => $maintLogs,
        'trips' => $trips,
        'dvirs' => $dvirs,
        'tires' => $tires,
        'gov_alerts' => $alerts
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Idempotency guard for POST mutations
$txUuid = trim((string)($jsonBody['tx_uuid'] ?? ''));
if ($method === 'POST' && $txUuid !== '') {
    $cached = agCheckIdempotency($pdo, $activeTid, 'fleet', $txUuid);
    if ($cached) { echo json_encode($cached, JSON_UNESCAPED_UNICODE); exit; }
}

// ============================================================================
// 2. SAVE VEHICLE / GENERATOR / HEAVY MACHINE (Dual KM / Engine Hours)
// ============================================================================
if ($action === 'save_vehicle') {
    $plate = trim((string)($jsonBody['plate_no'] ?? ''));
    $name = trim((string)($jsonBody['vehicle_name'] ?? ''));
    if ($plate === '' || $name === '') { echo json_encode(['success' => false, 'error' => 'أدخل رقم اللوحة/الكود واسم المركبة أو المولد'], JSON_UNESCAPED_UNICODE); exit; }
    $assetType = in_array((string)($jsonBody['asset_type'] ?? 'truck'), ['truck','van','car','generator','heavy_machinery'], true) ? (string)$jsonBody['asset_type'] : 'truck';
    $meterUnit = ($assetType === 'generator' || $assetType === 'heavy_machinery' || ($jsonBody['meter_unit'] ?? '') === 'hours') ? 'hours' : 'km';
    $fuelType = in_array((string)($jsonBody['fuel_type'] ?? 'diesel'), ['diesel','petrol','hybrid'], true) ? (string)$jsonBody['fuel_type'] : 'diesel';
    $driver = trim((string)($jsonBody['driver_name'] ?? ''));
    $tankCap = max(5.0, (float)($jsonBody['tank_capacity_l'] ?? 120));
    $stdEff = max(0.2, (float)($jsonBody['std_efficiency'] ?? ($meterUnit === 'hours' ? 12.0 : 6.0))); // km/L for trucks OR L/hour for generators!
    $curMeter = max(0.0, (float)($jsonBody['current_meter'] ?? 0));
    $oilInt = max(50.0, (float)($jsonBody['oil_interval'] ?? ($meterUnit === 'hours' ? 250.0 : 5000.0)));
    $lastOilM = isset($jsonBody['last_oil_meter']) && is_numeric($jsonBody['last_oil_meter']) ? (float)$jsonBody['last_oil_meter'] : $curMeter;
    $harsh = isset($jsonBody['harsh_climate']) ? ((int)!empty($jsonBody['harsh_climate'])) : 1;
    $licExp = trim((string)($jsonBody['license_expiry'] ?? '')) ?: null;
    $insExp = trim((string)($jsonBody['insurance_expiry'] ?? '')) ?: null;

    $pdo->prepare("INSERT INTO fleet_vehicles (tenant_id, plate_no, vehicle_name, asset_type, meter_unit, fuel_type, driver_name, tank_capacity_l, std_efficiency, current_meter, oil_interval, last_oil_meter, last_oil_date, harsh_climate, license_expiry, insurance_expiry)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, ?)
        ON DUPLICATE KEY UPDATE vehicle_name=VALUES(vehicle_name), asset_type=VALUES(asset_type), meter_unit=VALUES(meter_unit), fuel_type=VALUES(fuel_type), driver_name=VALUES(driver_name), tank_capacity_l=VALUES(tank_capacity_l), std_efficiency=VALUES(std_efficiency), oil_interval=VALUES(oil_interval), harsh_climate=VALUES(harsh_climate), license_expiry=VALUES(license_expiry), insurance_expiry=VALUES(insurance_expiry)")
        ->execute([$activeTid, $plate, $name, $assetType, $meterUnit, $fuelType, $driver, $tankCap, $stdEff, $curMeter, $oilInt, $lastOilM, $harsh, $licExp, $insExp]);
    $stId = $pdo->prepare("SELECT id FROM fleet_vehicles WHERE tenant_id = ? AND plate_no = ? LIMIT 1");
    $stId->execute([$activeTid, $plate]);
    $vid = (int)$stId->fetchColumn();
    $seal = agSealEvent($pdo, $activeTid, 'fleet', 'vehicle_registered', 'info', $driver ?: 'مدير الأسطول', "تسجيل/تحديث آلية {$name} ({$plate}) | عداد {$curMeter} {$meterUnit} | خزان {$tankCap} لتر", 0);
    $resp = ['success' => true, 'vehicle_id' => $vid, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'fleet', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 3. LOG FUEL FILL-UP WITH TRIPLE PREVENTIVE FRAUD SHIELD (Samsara + Motive + Sudan Units)
// ============================================================================
if ($action === 'log_fuel') {
    $vid = (int)($jsonBody['vehicle_id'] ?? 0);
    $inputUnit = in_array((string)($jsonBody['input_unit'] ?? 'liter'), ['liter','gallon_imp','gallon_us','barrel'], true) ? (string)$jsonBody['input_unit'] : 'liter';
    $inputQty = (float)($jsonBody['input_qty'] ?? $jsonBody['liters'] ?? 0);
    $liters = flUnitToLiters($inputUnit, $inputQty);
    $fuelSource = in_array((string)($jsonBody['fuel_source'] ?? 'pump'), ['pump','private_barrel','parallel_highway'], true) ? (string)$jsonBody['fuel_source'] : 'pump';
    $receiptNo = trim((string)($jsonBody['receipt_no'] ?? ''));
    $newMeter = (float)($jsonBody['new_meter'] ?? 0);
    $cur = strtoupper(trim((string)($jsonBody['currency'] ?? 'SDG')));
    $usdRate = flLoadUsdRate($pdo, $activeTid);
    $fx = ($cur === 'USD') ? max(1.0, (float)($jsonBody['fx_rate'] ?? $usdRate)) : 1.0;
    $totalOrig = (float)($jsonBody['total_cost'] ?? 0);
    $totalSdg = round($totalOrig * $fx, 2);
    $driver = trim((string)($jsonBody['driver_name'] ?? ''));
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));

    if ($vid <= 0 || $liters <= 0 || $totalSdg <= 0) {
        echo json_encode(['success' => false, 'error' => 'اختر المركبة وأدخل كمية الوقود والتكلفة الصحيحة'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stV = $pdo->prepare("SELECT * FROM fleet_vehicles WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stV->execute([$vid, $activeTid]);
    $v = $stV->fetch(PDO::FETCH_ASSOC);
    if (!$v) { echo json_encode(['success' => false, 'error' => 'المركبة غير موجودة'], JSON_UNESCAPED_UNICODE); exit; }
    if ($driver === '') $driver = (string)$v['driver_name'] ?: 'السائق';

    // PREVENTIVE SHIELD 1 (Motive): Duplicate Fuel Pump Receipt HARD BLOCK!
    if ($receiptNo !== '') {
        $stDup = $pdo->prepare("SELECT id, created_at FROM fleet_fuel_logs WHERE tenant_id = ? AND receipt_no = ? LIMIT 1");
        $stDup->execute([$activeTid, $receiptNo]);
        if ($dup = $stDup->fetch(PDO::FETCH_ASSOC)) {
            $seal = agSealEvent($pdo, $activeTid, 'fleet', 'duplicate_fuel_receipt_blocked', 'critical', $driver, "🛑 حظر تزوير وقود (Motive): محاولة صرف إيصال طلمبة مكرر ({$receiptNo}) للمركبة {$v['vehicle_name']} ({$v['plate_no']}) — مسجل مسبقاً بتاريخ {$dup['created_at']}", $totalSdg);
            echo json_encode(['success' => false, 'blocked' => true, 'reason' => 'duplicate_receipt', 'error' => "🛑 حظر وقائي: رقم إيصال الوقود ({$receiptNo}) مستخدم مسبقاً! تم إرسال إنذار لغرفة الحوكمة.", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // PREVENTIVE SHIELD 2 (Samsara): Odometer / Engine-Hours Rollback HARD BLOCK!
    $prevMeter = (float)$v['current_meter'];
    if ($newMeter < $prevMeter) {
        $check = ($pin !== '') ? agVerifyManagerPin($pdo, $activeTid, $pin) : ['valid' => false];
        if (empty($check['valid'])) {
            $seal = agSealEvent($pdo, $activeTid, 'fleet', 'odometer_rollback_blocked', 'critical', $driver, "🛑 حظر تلاعب بالعداد (Samsara): محاولة إدخال عداد ({$newMeter}) أقل من المسجل ({$prevMeter}) للمركبة {$v['vehicle_name']} ({$v['plate_no']})", $totalSdg);
            echo json_encode(['success' => false, 'blocked' => true, 'need_pin' => true, 'reason' => 'odometer_rollback', 'error' => "🛑 حظر تراجع العداد: القراءة ({$newMeter}) أقل من آخر عداد مسجل ({$prevMeter})! يلزم رمز المدير السري (Manager PIN).", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // PREVENTIVE SHIELD 3 (Samsara): Tank Capacity Overflow HARD BLOCK (> 105% of tank unless PIN or private barrel stock)
    $tankCap = (float)$v['tank_capacity_l'];
    if ($fuelSource !== 'private_barrel' && $liters > ($tankCap * 1.05)) {
        $check = ($pin !== '') ? agVerifyManagerPin($pdo, $activeTid, $pin) : ['valid' => false];
        if (empty($check['valid'])) {
            $seal = agSealEvent($pdo, $activeTid, 'fleet', 'tank_overflow_fraud_blocked', 'critical', $driver, "🛑 حظر تجاوز سعة الخزان (Samsara): طلب تعبئة ({$liters} لتر) يتجاوز سعة خزان {$v['vehicle_name']} ({$tankCap} لتر)!", $totalSdg);
            echo json_encode(['success' => false, 'blocked' => true, 'need_pin' => true, 'reason' => 'tank_overflow', 'error' => "🛑 حظر تجاوز سعة الخزان: الكمية ({$liters} لتر) أكبر من سعة خزان المركبة ({$tankCap} لتر)! يلزم Manager PIN.", 'seal' => $seal], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // AI Diesel Siphoning / Abnormal Consumption Detector (> +25% excess fuel over vehicle baseline!)
    $delta = max(0.0, round($newMeter - $prevMeter, 1));
    $stdEff = max(0.2, (float)$v['std_efficiency']);
    $actualEff = 0.0; $anomalyPct = 0.0; $fraudFlag = 0; $fraudReason = '';
    if ($delta > 0 && $liters > 0) {
        if ($v['meter_unit'] === 'hours') {
            // Generators/Heavy machinery: std_efficiency = Liters per Hour (higher = worse/theft!)
            $actualEff = round($liters / $delta, 2);
            $anomalyPct = round((($actualEff - $stdEff) / $stdEff) * 100, 1);
        } else {
            // Trucks/Vans: std_efficiency = KM per Liter (lower = excess fuel/theft!)
            $actualEff = round($delta / $liters, 2);
            $expectedLiters = $delta / $stdEff;
            $anomalyPct = ($expectedLiters > 0) ? round((($liters - $expectedLiters) / $expectedLiters) * 100, 1) : 0.0;
        }
        if ($anomalyPct > 25.0) {
            $fraudFlag = 1;
            $fraudReason = "🚨 اشتباه سرقة/تسريب ديزل (+{$anomalyPct}% استهلاك زائد عن المعيار: الفعلي {$actualEff} مقابل المعيار {$stdEff})";
        }
    }

    $unitPriceSdg = round($totalSdg / max(0.001, $liters), 2);
    $logId = 0; $seal = '';
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $vid, $v, $driver, $receiptNo, $fuelSource, $inputUnit, $inputQty, $liters, $cur, $fx, $unitPriceSdg, $totalSdg, $prevMeter, $newMeter, $delta, $actualEff, $anomalyPct, $fraudFlag, $fraudReason, &$logId, &$seal) {
        $pdo->prepare("SELECT id FROM fleet_vehicles WHERE id = ? AND tenant_id = ? FOR UPDATE")->execute([$vid, $activeTid]);
        if ($newMeter > $prevMeter) {
            $pdo->prepare("UPDATE fleet_vehicles SET current_meter = ? WHERE id = ? AND tenant_id = ?")->execute([$newMeter, $vid, $activeTid]);
        }
        $sev = $fraudFlag ? 'critical' : 'info';
        $det = $fraudFlag
            ? ("{$fraudReason} — {$v['vehicle_name']} ({$v['plate_no']}) | {$liters} لتر بمبلغ " . number_format($totalSdg, 2) . " ج.س")
            : ("تعبئة وقود {$v['vehicle_name']} ({$v['plate_no']}): {$liters} لتر | عداد {$prevMeter}->{$newMeter} | الكفاءة {$actualEff}");
        $seal = agSealEvent($pdo, $activeTid, 'fleet', $fraudFlag ? 'diesel_theft_spike_alert' : 'fuel_logged', $sev, $driver, $det, $totalSdg);

        $pdo->prepare("INSERT INTO fleet_fuel_logs (tenant_id, vehicle_id, driver_name, receipt_no, fuel_source, input_unit, input_qty, liters, currency, fx_rate, unit_price_sdg, total_cost_sdg, prev_meter, new_meter, delta_meter, actual_efficiency, anomaly_pct, fraud_flagged, fraud_reason, seal_hash)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $vid, $driver, $receiptNo, $fuelSource, $inputUnit, $inputQty, $liters, $cur, $fx, $unitPriceSdg, $totalSdg, $prevMeter, $newMeter, $delta, $actualEff, $anomalyPct, $fraudFlag, $fraudReason ?: null, $seal]);
        $logId = (int)$pdo->lastInsertId();
    });

    $resp = ['success' => true, 'fuel_log_id' => $logId, 'liters' => $liters, 'actual_efficiency' => $actualEff, 'anomaly_pct' => $anomalyPct, 'fraud_flagged' => $fraudFlag, 'fraud_reason' => $fraudReason, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'fleet', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 4. LOG MAINTENANCE / OIL CHANGE / WORK ORDER (Fleetio PM Reset + Safety Unblock)
// ============================================================================
if ($action === 'log_maintenance') {
    $vid = (int)($jsonBody['vehicle_id'] ?? 0);
    $svc = in_array((string)($jsonBody['service_type'] ?? 'oil_change'), ['oil_change','filter_diesel','tires','battery','engine_repair','brakes','license_renew','other'], true) ? (string)$jsonBody['service_type'] : 'oil_change';
    $workshop = trim((string)($jsonBody['workshop_name'] ?? 'ورشة معتمدة'));
    $parts = max(0.0, (float)($jsonBody['parts_cost_sdg'] ?? 0));
    $labor = max(0.0, (float)($jsonBody['labor_cost_sdg'] ?? 0));
    $total = round($parts + $labor, 2);
    $meter = (float)($jsonBody['meter_at_service'] ?? 0);
    $notes = trim((string)($jsonBody['notes'] ?? ''));

    $stV = $pdo->prepare("SELECT * FROM fleet_vehicles WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stV->execute([$vid, $activeTid]);
    $v = $stV->fetch(PDO::FETCH_ASSOC);
    if (!$v) { echo json_encode(['success' => false, 'error' => 'المركبة غير موجودة'], JSON_UNESCAPED_UNICODE); exit; }
    if ($meter <= 0) $meter = (float)$v['current_meter'];

    $effInt = ((int)$v['harsh_climate'] === 1) ? round((float)$v['oil_interval'] * 0.85, 1) : (float)$v['oil_interval'];
    $nextDue = ($svc === 'oil_change') ? round($meter + $effInt, 1) : null;
    $mid = 0; $seal = '';

    agRunAtomic($pdo, function() use ($pdo, $activeTid, $vid, $v, $svc, $workshop, $meter, $parts, $labor, $total, $nextDue, $notes, &$mid, &$seal) {
        $pdo->prepare("SELECT id FROM fleet_vehicles WHERE id = ? AND tenant_id = ? FOR UPDATE")->execute([$vid, $activeTid]);
        $newCur = max((float)$v['current_meter'], $meter);
        if ($svc === 'oil_change') {
            $pdo->prepare("UPDATE fleet_vehicles SET current_meter = ?, last_oil_meter = ?, last_oil_date = CURDATE(), status = IF(status='maintenance','active',status) WHERE id = ? AND tenant_id = ?")
                ->execute([$newCur, $meter, $vid, $activeTid]);
        } elseif ($svc === 'brakes' || $svc === 'engine_repair') {
            $pdo->prepare("UPDATE fleet_vehicles SET current_meter = ?, status = 'active' WHERE id = ? AND tenant_id = ?")
                ->execute([$newCur, $vid, $activeTid]);
        } elseif ($newCur > (float)$v['current_meter']) {
            $pdo->prepare("UPDATE fleet_vehicles SET current_meter = ? WHERE id = ? AND tenant_id = ?")->execute([$newCur, $vid, $activeTid]);
        }

        $seal = agSealEvent($pdo, $activeTid, 'fleet', 'maintenance_logged', 'info', $workshop, "صيانة ({$svc}) للمركبة {$v['vehicle_name']} ({$v['plate_no']}) عند عداد {$meter} — التكلفة " . number_format($total, 2) . " ج.س", $total);
        $pdo->prepare("INSERT INTO fleet_maintenance (tenant_id, vehicle_id, service_type, workshop_name, meter_at_service, parts_cost_sdg, labor_cost_sdg, total_cost_sdg, next_due_meter, notes, seal_hash)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $vid, $svc, $workshop, $meter, $parts, $labor, $total, $nextDue, $notes ?: null, $seal]);
        $mid = (int)$pdo->lastInsertId();
    });

    $resp = ['success' => true, 'maintenance_id' => $mid, 'next_due_meter' => $nextDue, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'fleet', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 5. LOG TRIP P&L & SUDAN/MENA IMPREST SETTLEMENT (Motive + Route Ledger)
// ============================================================================
if ($action === 'log_trip') {
    $vid = (int)($jsonBody['vehicle_id'] ?? 0);
    $stV = $pdo->prepare("SELECT * FROM fleet_vehicles WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stV->execute([$vid, $activeTid]);
    $v = $stV->fetch(PDO::FETCH_ASSOC);
    if (!$v) { echo json_encode(['success' => false, 'error' => 'المركبة غير موجودة'], JSON_UNESCAPED_UNICODE); exit; }

    // Preventive Safety Lock: Block dispatching a vehicle that failed critical DVIR safety check unless Manager PIN!
    $pin = trim((string)($jsonBody['manager_pin'] ?? ''));
    if ($v['status'] === 'blocked_safety') {
        $check = ($pin !== '') ? agVerifyManagerPin($pdo, $activeTid, $pin) : ['valid' => false];
        if (empty($check['valid'])) {
            echo json_encode(['success' => false, 'blocked' => true, 'need_pin' => true, 'error' => '🛑 حظر سلامة وقائي (DVIR): هذه المركبة محظورة عن التحرك لوجود عطل حرج في الفرامل أو التوجيه! يلزم صيانة أو Manager PIN.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $driver = trim((string)($jsonBody['driver_name'] ?? '')) ?: ((string)$v['driver_name'] ?: 'السائق');
    $rFrom = trim((string)($jsonBody['route_from'] ?? 'المستودع'));
    $rTo = trim((string)($jsonBody['route_to'] ?? 'السوق'));
    $startM = isset($jsonBody['start_meter']) && is_numeric($jsonBody['start_meter']) ? (float)$jsonBody['start_meter'] : (float)$v['current_meter'];
    $endM = max($startM, (float)($jsonBody['end_meter'] ?? $startM));
    $dist = round($endM - $startM, 1);

    $rev = max(0.0, (float)($jsonBody['revenue_sdg'] ?? 0));
    $imprest = max(0.0, (float)($jsonBody['imprest_given_sdg'] ?? 0));
    $fuelC = max(0.0, (float)($jsonBody['fuel_cost_sdg'] ?? 0));
    $tollsC = max(0.0, (float)($jsonBody['tolls_transit_sdg'] ?? 0));
    $allowC = max(0.0, (float)($jsonBody['driver_allowance_sdg'] ?? 0));
    $scaleC = max(0.0, (float)($jsonBody['scale_labor_sdg'] ?? 0));
    $commC = max(0.0, (float)($jsonBody['commission_sdg'] ?? 0));
    $repC = max(0.0, (float)($jsonBody['road_repair_sdg'] ?? 0));

    $totCost = round($fuelC + $tollsC + $allowC + $scaleC + $commC + $repC, 2);
    $netProfit = round($rev - $totCost, 2);
    $imprestBal = round($imprest - $totCost, 2); // Positive = driver owes cash back; Negative = company reimburses driver
    $costPerUnit = ($dist > 0) ? round($totCost / $dist, 2) : 0.0;
    $isLoss = ($rev > 0 && $netProfit < 0) ? 1 : 0;
    $tripNo = 'TRP-' . date('ymd-His');

    $tidRow = 0; $seal = '';
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $tripNo, $vid, $v, $driver, $rFrom, $rTo, $startM, $endM, $dist, $rev, $imprest, $fuelC, $tollsC, $allowC, $scaleC, $commC, $repC, $totCost, $netProfit, $imprestBal, $costPerUnit, $isLoss, &$tidRow, &$seal) {
        if ($endM > (float)$v['current_meter']) {
            $pdo->prepare("UPDATE fleet_vehicles SET current_meter = ? WHERE id = ? AND tenant_id = ?")->execute([$endM, $vid, $activeTid]);
        }
        $sev = $isLoss ? 'critical' : 'info';
        $det = $isLoss
            ? ("🚨 إنذار نقلة خاسرة ({$tripNo}): {$v['vehicle_name']} ({$rFrom}➔{$rTo}) إيراد " . number_format($rev, 0) . " مقابل مصروف " . number_format($totCost, 0) . " = صافي خسارة " . number_format($netProfit, 0) . " ج.س")
            : ("تصفية نقلة {$tripNo}: {$v['vehicle_name']} ({$rFrom}➔{$rTo}) مسافة {$dist} | صافي الربح " . number_format($netProfit, 0) . " ج.س | متبقي العهدة " . number_format($imprestBal, 0));
        $seal = agSealEvent($pdo, $activeTid, 'fleet', $isLoss ? 'loss_trip_alert' : 'trip_settled', $sev, $driver, $det, $totCost);

        $pdo->prepare("INSERT INTO fleet_trips (tenant_id, trip_no, vehicle_id, driver_name, route_from, route_to, start_meter, end_meter, distance_units, revenue_sdg, imprest_given_sdg, fuel_cost_sdg, tolls_transit_sdg, driver_allowance_sdg, scale_labor_sdg, commission_sdg, road_repair_sdg, total_cost_sdg, net_profit_sdg, imprest_balance_sdg, cost_per_unit_sdg, is_loss, seal_hash)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $tripNo, $vid, $driver, $rFrom, $rTo, $startM, $endM, $dist, $rev, $imprest, $fuelC, $tollsC, $allowC, $scaleC, $commC, $repC, $totCost, $netProfit, $imprestBal, $costPerUnit, $isLoss, $seal]);
        $tidRow = (int)$pdo->lastInsertId();
    });

    $resp = ['success' => true, 'trip_id' => $tidRow, 'trip_no' => $tripNo, 'total_cost_sdg' => $totCost, 'net_profit_sdg' => $netProfit, 'imprest_balance_sdg' => $imprestBal, 'cost_per_unit_sdg' => $costPerUnit, 'is_loss' => $isLoss, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'fleet', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 6. PRE-TRIP DVIR SAFETY INSPECTION (Verizon Connect — Auto-Locks Vehicle on Critical Fail!)
// ============================================================================
if ($action === 'log_dvir') {
    $vid = (int)($jsonBody['vehicle_id'] ?? 0);
    $stV = $pdo->prepare("SELECT * FROM fleet_vehicles WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stV->execute([$vid, $activeTid]);
    $v = $stV->fetch(PDO::FETCH_ASSOC);
    if (!$v) { echo json_encode(['success' => false, 'error' => 'المركبة غير موجودة'], JSON_UNESCAPED_UNICODE); exit; }

    $driver = trim((string)($jsonBody['driver_name'] ?? '')) ?: ((string)$v['driver_name'] ?: 'السائق');
    $oil = !empty($jsonBody['oil_ok']) ? 1 : 0;
    $rad = !empty($jsonBody['radiator_ok']) ? 1 : 0;
    $brk = !empty($jsonBody['brakes_ok']) ? 1 : 0;
    $tir = !empty($jsonBody['tires_ok']) ? 1 : 0;
    $lgt = !empty($jsonBody['lights_ok']) ? 1 : 0;
    $str = !empty($jsonBody['steering_ok']) ? 1 : 0;
    $notes = trim((string)($jsonBody['defect_notes'] ?? ''));
    $criticalFail = (!$brk || !$str); // Critical safety lock on brakes or steering failure!
    $passed = ($oil && $rad && $brk && $tir && $lgt && $str) ? 1 : 0;

    $seal = '';
    agRunAtomic($pdo, function() use ($pdo, $activeTid, $vid, $v, $driver, $oil, $rad, $brk, $tir, $lgt, $str, $passed, $criticalFail, $notes, &$seal) {
        if ($criticalFail) {
            $pdo->prepare("UPDATE fleet_vehicles SET status = 'blocked_safety' WHERE id = ? AND tenant_id = ?")->execute([$vid, $activeTid]);
        } elseif ($passed && $v['status'] === 'blocked_safety') {
            $pdo->prepare("UPDATE fleet_vehicles SET status = 'active' WHERE id = ? AND tenant_id = ?")->execute([$vid, $activeTid]);
        }
        $sev = $criticalFail ? 'critical' : ($passed ? 'info' : 'warn');
        $det = $criticalFail
            ? ("🛑 حظر سلامة فوري (DVIR): عطل حرج في الفرامل/التوجيه للمركبة {$v['vehicle_name']} ({$v['plate_no']}) — تم إيقاف تشغيلها وقائياً! {$notes}")
            : ("فحص ما قبل الانطلاق DVIR للمركبة {$v['vehicle_name']} ({$v['plate_no']}): " . ($passed ? 'سليمة 100%' : ('ملاحظة: ' . $notes)));
        $seal = agSealEvent($pdo, $activeTid, 'fleet', $criticalFail ? 'dvir_critical_safety_lock' : 'dvir_logged', $sev, $driver, $det, 0);
        $pdo->prepare("INSERT INTO fleet_dvir_logs (tenant_id, vehicle_id, driver_name, meter_reading, oil_ok, radiator_ok, brakes_ok, tires_ok, lights_ok, steering_ok, passed, defect_notes, seal_hash)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $vid, $driver, (float)$v['current_meter'], $oil, $rad, $brk, $tir, $lgt, $str, $passed, $notes ?: null, $seal]);
    });

    $resp = ['success' => true, 'passed' => $passed, 'safety_locked' => $criticalFail, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'fleet', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 7. TIRE & BATTERY SERIAL LIFECYCLE TRACKER (Webfleet Bridgestone)
// ============================================================================
if ($action === 'log_tire') {
    $vid = (int)($jsonBody['vehicle_id'] ?? 0);
    $stV = $pdo->prepare("SELECT * FROM fleet_vehicles WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stV->execute([$vid, $activeTid]);
    $v = $stV->fetch(PDO::FETCH_ASSOC);
    if (!$v) { echo json_encode(['success' => false, 'error' => 'المركبة غير موجودة'], JSON_UNESCAPED_UNICODE); exit; }

    $ctype = (($jsonBody['component_type'] ?? 'tire') === 'battery') ? 'battery' : 'tire';
    $pos = trim((string)($jsonBody['position_label'] ?? ($ctype === 'battery' ? 'البطارية الرئيسية' : 'أمامي يمين')));
    $brand = trim((string)($jsonBody['brand_serial'] ?? ''));
    if ($brand === '') { echo json_encode(['success' => false, 'error' => 'أدخل ماركة أو الرقم التسلسلي للإطار/البطارية لمنع التبديل والسرقة'], JSON_UNESCAPED_UNICODE); exit; }
    $instM = isset($jsonBody['install_meter']) && is_numeric($jsonBody['install_meter']) ? (float)$jsonBody['install_meter'] : (float)$v['current_meter'];
    $expLife = max(100.0, (float)($jsonBody['expected_life_units'] ?? ($ctype === 'battery' ? 40000 : 60000)));
    $cost = max(0.0, (float)($jsonBody['cost_sdg'] ?? 0));

    $pdo->prepare("INSERT INTO fleet_tires (tenant_id, vehicle_id, component_type, position_label, brand_serial, install_meter, expected_life_units, cost_sdg) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $vid, $ctype, $pos, $brand, $instM, $expLife, $cost]);
    $seal = agSealEvent($pdo, $activeTid, 'fleet', 'tire_battery_mounted', 'info', 'أمين الورشة', "توثيق تركيب {$ctype} ({$brand}) موقع ({$pos}) على {$v['vehicle_name']} عند عداد {$instM}", $cost);
    $resp = ['success' => true, 'seal' => $seal];
    agSaveIdempotency($pdo, $activeTid, 'fleet', $txUuid, $resp);
    echo json_encode($resp, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 8. WORLD-CLASS KM/L FUEL ANOMALY & THEFT GUARD + TRUE TCO PER KM & COMPLIANCE RADAR
// ============================================================================
if ($action === 'log_fuel_guarded') {
    $vid = (int)($jsonBody['vehicle_id'] ?? 0);
    $stV = $pdo->prepare("SELECT * FROM fleet_vehicles WHERE id = ? AND tenant_id = ? LIMIT 1");
    $stV->execute([$vid, $activeTid]);
    $v = $stV->fetch(PDO::FETCH_ASSOC);
    if (!$v) { echo json_encode(['success' => false, 'error' => 'المركبة غير موجودة'], JSON_UNESCAPED_UNICODE); exit; }

    $prevOdo = (float)($jsonBody['prev_meter'] ?? $v['current_meter'] ?? 0);
    $newOdo = (float)($jsonBody['new_meter'] ?? 0);
    $liters = max(0.01, (float)($jsonBody['liters'] ?? 0));
    $pricePerL = max(0.0, (float)($jsonBody['price_per_liter'] ?? 0));
    $totCost = round($liters * $pricePerL, 2);
    $driver = trim((string)($jsonBody['driver_name'] ?? $v['driver_name'] ?? 'السائق'));
    $dist = round($newOdo - $prevOdo, 2);
    if ($dist <= 0) {
        echo json_encode(['success' => false, 'error' => 'قراءة العداد الجديدة يجب أن تكون أكبر من القراءة السابقة (' . $prevOdo . ')'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $baselineKml = max(0.5, (float)($jsonBody['baseline_kml'] ?? $v['std_efficiency'] ?? $v['std_km_per_liter'] ?? 6.0));
    $actualKml = round($dist / $liters, 2);
    $dropPct = round((($baselineKml - $actualKml) / $baselineKml) * 100, 1);
    $theftFlag = ($dropPct > 20.0);
    $expectedLiters = round($dist / $baselineKml, 2);
    $excessLiters = max(0.0, round($liters - $expectedLiters, 2));
    $lossSdg = round($excessLiters * $pricePerL, 2);

    $pdo->prepare("UPDATE fleet_vehicles SET current_meter = GREATEST(current_meter, ?) WHERE id = ? AND tenant_id = ?")
        ->execute([$newOdo, $vid, $activeTid]);

    $sev = $theftFlag ? 'critical' : 'info';
    $det = $theftFlag
        ? ("🚨 حارس كفاءة الوقود (Km/L Anomaly): المركبة {$v['vehicle_name']} ({$v['plate_no']}) سجلت {$actualKml} كم/لتر مقارنة بالمعدل {$baselineKml} (انخفاض {$dropPct}% / فاقد تقديري {$excessLiters} لتر = " . number_format($lossSdg, 0) . " ج.س)!")
        : ("تعبئة وقود سليمة للمركبة {$v['vehicle_name']}: {$liters} لتر لمسافة {$dist} كم (كفاءة {$actualKml} كم/لتر)");
    $seal = agSealEvent($pdo, $activeTid, 'fleet', $theftFlag ? 'fuel_kml_theft_anomaly' : 'fuel_logged_verified', $sev, $driver, $det, $theftFlag ? $lossSdg : $totCost);

    try {
        $pdo->prepare("INSERT INTO fleet_fuel_logs (tenant_id, vehicle_id, driver_name, input_qty, liters, unit_price_sdg, total_cost_sdg, prev_meter, new_meter, delta_meter, actual_efficiency, anomaly_pct, fraud_flagged, fraud_reason, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $vid, $driver, $liters, $liters, $pricePerL, $totCost, $prevOdo, $newOdo, $dist, $actualKml, $dropPct, $theftFlag ? 1 : 0, $theftFlag ? $det : null, $seal]);
    } catch (Throwable $e) {
        try {
            $pdo->prepare("INSERT INTO fleet_fuel_logs (tenant_id, vehicle_id, liters, total_cost_sdg, seal_hash) VALUES (?, ?, ?, ?, ?)")
                ->execute([$activeTid, $vid, $liters, $totCost, $seal]);
        } catch (Throwable $e2) {}
    }

    echo json_encode([
        'success' => true, 'vehicle_id' => $vid, 'distance_km' => $dist, 'liters' => $liters,
        'baseline_kml' => $baselineKml, 'actual_kml' => $actualKml, 'efficiency_drop_pct' => $dropPct,
        'theft_anomaly' => $theftFlag, 'excess_liters' => $excessLiters, 'estimated_loss_sdg' => $lossSdg,
        'total_cost_sdg' => $totCost, 'seal' => $seal
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'tco_compliance_radar') {
    $stV = $pdo->prepare("SELECT * FROM fleet_vehicles WHERE tenant_id = ? ORDER BY id DESC");
    $stV->execute([$activeTid]);
    $vehicles = $stV->fetchAll(PDO::FETCH_ASSOC);
    $report = [];
    foreach ($vehicles as $v) {
        $vid = (int)$v['id'];
        $fuelSum = (float)$pdo->query("SELECT COALESCE(SUM(total_cost_sdg),0) FROM fleet_fuel_logs WHERE tenant_id = {$activeTid} AND vehicle_id = {$vid}")->fetchColumn();
        $maintSum = (float)$pdo->query("SELECT COALESCE(SUM(total_cost_sdg),0) FROM fleet_maintenance WHERE tenant_id = {$activeTid} AND vehicle_id = {$vid}")->fetchColumn();
        $tireSum = (float)$pdo->query("SELECT COALESCE(SUM(cost_sdg),0) FROM fleet_tires WHERE tenant_id = {$activeTid} AND vehicle_id = {$vid}")->fetchColumn();
        $trRow = $pdo->query("SELECT COALESCE(SUM(revenue_sdg),0) AS rev, COALESCE(SUM(total_cost_sdg),0) AS tc, COALESCE(SUM(distance_units),0) AS dist FROM fleet_trips WHERE tenant_id = {$activeTid} AND vehicle_id = {$vid}")->fetch(PDO::FETCH_ASSOC) ?: ['rev' => 0, 'tc' => 0, 'dist' => 0];
        $dist = max(0.0, (float)$trRow['dist']);
        if ($dist <= 0) $dist = max(1.0, (float)$v['current_meter']);
        $totalTco = round($fuelSum + $maintSum + $tireSum + (float)$trRow['tc'], 2);
        $tcoPerKm = round($totalTco / max(1.0, $dist), 2);
        $netProfit = round((float)$trRow['rev'] - $totalTco, 2);
        $oilInt = max(1000.0, (float)($v['oil_interval'] ?? $v['oil_interval_units'] ?? 5000));
        $sinceOil = max(0.0, (float)$v['current_meter'] - (float)($v['last_oil_meter'] ?? 0));
        $oilDue = ($sinceOil >= $oilInt * 0.9);
        $report[] = [
            'vehicle_id' => $vid, 'vehicle_name' => $v['vehicle_name'], 'plate_no' => $v['plate_no'],
            'status' => $v['status'], 'total_distance' => round($dist, 1),
            'fuel_cost_sdg' => round($fuelSum, 2), 'maint_cost_sdg' => round($maintSum, 2),
            'tire_cost_sdg' => round($tireSum, 2), 'trip_ops_sdg' => round((float)$trRow['tc'], 2),
            'total_tco_sdg' => $totalTco, 'tco_per_km_sdg' => $tcoPerKm,
            'total_revenue_sdg' => round((float)$trRow['rev'], 2), 'net_profit_sdg' => $netProfit,
            'oil_service_due' => $oilDue, 'km_since_oil' => round($sinceOil, 1)
        ];
    }
    echo json_encode(['success' => true, 'vehicles_tco' => $report], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => false, 'error' => 'إجراء غير معروف في محرك درع الأسطول والوقود'], JSON_UNESCAPED_UNICODE);
