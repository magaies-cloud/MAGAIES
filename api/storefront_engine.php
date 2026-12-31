<?php
/**
 * ═════════════════════════════════════════════════════════════════════════════
 * 🛍️ MAGAIEES ERP 2027 — ATOMIC BRAND STOREFRONT & TALABAT ENGINE (v201)
 * ═════════════════════════════════════════════════════════════════════════════
 * World-Class Dual-Mode Online Store Engine:
 *  - Mode A (integrated_erp): 100% Live Atomic Mirror with Inventory (`items`),
 *    Double-Entry Accounting (`sales_invoices` + balanced `journal_vouchers`),
 *    Cashier POS/KDS (`cashier_kds_orders`), Ta'keed Transfer Shield
 *    (`takeed_receipt_meta`), Loyalty Points & Free WhatsApp Confirmation.
 *  - Mode B (standalone_brand): Scoped Brand Owner mode (Long Store style)
 *    with instant toggle to full ERP Accounting Mirror anytime.
 *
 * Sovereign Pillars Compliance:
 *  - Zero-State Governance: Zero hardcoded demo seeds for new tenants.
 *  - Zero-Overselling: Transactional row locking (`FOR UPDATE`) on stock.
 *  - Strict Double-Entry Law: `agVerifyDoubleEntryStrict` (0.00 variance).
 *  - Post-Shipment Atomic Lock: Prevents tampering after courier handover.
 *  - Margin-Safe Coupons: Blocks coupons/promos from forcing sales below COGS.
 *  - Dry-Run Safe WhatsApp: Respects `agIsDryRunMode` during simulations.
 * ═════════════════════════════════════════════════════════════════════════════
 */
@ini_set('display_errors', '0');
@date_default_timezone_set('Africa/Khartoum');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../db_bridge.php';
require_once __DIR__ . '/atomic_governance_core.php';

$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
if (!$pdo) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'تعذر الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = ($method === 'POST') ? (string)file_get_contents('php://input') : '';
$jsonBody = ($rawBody !== '') ? (json_decode($rawBody, true) ?: []) : [];
$action = (string)($_GET['action'] ?? $_POST['action'] ?? $jsonBody['action'] ?? 'bootstrap');

// ─── 1. Schema Bootstrap (Outside any transaction — idempotent & zero-clean) ───
function sfEnsureTables(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS store_configs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            brand_name VARCHAR(160) NOT NULL DEFAULT '',
            slug VARCHAR(90) NOT NULL,
            custom_domain VARCHAR(180) NULL,
            store_mode ENUM('integrated_erp','standalone_brand') NOT NULL DEFAULT 'integrated_erp',
            erp_accounting_mirror TINYINT(1) NOT NULL DEFAULT 1,
            logo_url VARCHAR(400) NULL,
            primary_color VARCHAR(24) NOT NULL DEFAULT '#10b981',
            accent_color VARCHAR(24) NOT NULL DEFAULT '#0284c7',
            theme_preset VARCHAR(32) NOT NULL DEFAULT 'royal_emerald',
            announcement_bar VARCHAR(255) NOT NULL DEFAULT '',
            hero_title VARCHAR(200) NOT NULL DEFAULT '',
            hero_subtitle VARCHAR(320) NOT NULL DEFAULT '',
            hero_cta VARCHAR(80) NOT NULL DEFAULT 'تسوق الآن',
            whatsapp_phone VARCHAR(40) NOT NULL DEFAULT '',
            wa_auto_confirm TINYINT(1) NOT NULL DEFAULT 1,
            currency_primary VARCHAR(16) NOT NULL DEFAULT 'SDG',
            currency_symbol VARCHAR(16) NOT NULL DEFAULT 'ج.س',
            currency_secondary VARCHAR(16) NOT NULL DEFAULT 'USD',
            fx_rate DECIMAL(15,4) NOT NULL DEFAULT 2600.0000,
            default_lang ENUM('ar','en') NOT NULL DEFAULT 'ar',
            allow_cod TINYINT(1) NOT NULL DEFAULT 1,
            allow_bank_transfer TINYINT(1) NOT NULL DEFAULT 1,
            allow_card_gateway TINYINT(1) NOT NULL DEFAULT 0,
            card_gateway_name VARCHAR(80) NULL,
            bank_accounts_json TEXT NULL,
            free_shipping_threshold DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            flat_shipping_fee DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            min_margin_lock TINYINT(1) NOT NULL DEFAULT 1,
            allow_reviews TINYINT(1) NOT NULL DEFAULT 1,
            is_published TINYINT(1) NOT NULL DEFAULT 1,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_sf_cfg_tenant (tenant_id),
            UNIQUE KEY uq_sf_cfg_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS store_shipping_zones (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            zone_name VARCHAR(120) NOT NULL,
            shipping_fee DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            eta_days VARCHAR(40) NOT NULL DEFAULT '1-3 أيام',
            cod_allowed TINYINT(1) NOT NULL DEFAULT 1,
            courier_provider VARCHAR(40) NOT NULL DEFAULT 'local',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_sfz_tenant (tenant_id, is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS store_coupons (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            code VARCHAR(48) NOT NULL,
            coupon_type ENUM('pct','fixed','free_ship','bogo_2_1') NOT NULL DEFAULT 'pct',
            discount_value DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            min_order_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            max_discount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            usage_limit INT NOT NULL DEFAULT 0,
            used_count INT NOT NULL DEFAULT 0,
            expires_at DATE NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_sfc_code (tenant_id, code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS store_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            order_no VARCHAR(60) NOT NULL,
            tx_uuid VARCHAR(80) NULL,
            track_token VARCHAR(40) NOT NULL,
            order_source ENUM('online_store','whatsapp_manual','instagram_manual','facebook_manual','phone_manual') NOT NULL DEFAULT 'online_store',
            customer_name VARCHAR(160) NOT NULL,
            customer_phone VARCHAR(50) NOT NULL,
            customer_email VARCHAR(140) NULL,
            governorate VARCHAR(120) NOT NULL DEFAULT '',
            address_detail VARCHAR(400) NOT NULL DEFAULT '',
            items_json LONGTEXT NOT NULL,
            subtotal_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            discount_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            coupon_code VARCHAR(48) NULL,
            shipping_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            grand_total_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            cogs_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            net_profit_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            currency VARCHAR(16) NOT NULL DEFAULT 'SDG',
            fx_rate DECIMAL(15,4) NOT NULL DEFAULT 2600.0000,
            pay_method ENUM('cod','bank_transfer','card_online') NOT NULL DEFAULT 'cod',
            payment_status ENUM('unpaid','pending_verify','paid','cod_with_courier','cod_settled','refunded') NOT NULL DEFAULT 'unpaid',
            bank_ref VARCHAR(100) NULL,
            bank_key VARCHAR(40) NULL,
            takeed_verified TINYINT(1) NOT NULL DEFAULT 0,
            order_status ENUM('new','confirmed','preparing','shipped','delivered','cancelled','returned') NOT NULL DEFAULT 'new',
            locked_after_ship TINYINT(1) NOT NULL DEFAULT 0,
            wa_confirm_state ENUM('not_sent','sent','customer_confirmed','customer_cancelled') NOT NULL DEFAULT 'not_sent',
            courier_provider VARCHAR(48) NULL,
            tracking_no VARCHAR(100) NULL,
            courier_status VARCHAR(120) NULL,
            awb_printed TINYINT(1) NOT NULL DEFAULT 0,
            erp_invoice_no VARCHAR(80) NULL,
            erp_jv_no VARCHAR(80) NULL,
            cod_settled_jv_no VARCHAR(80) NULL,
            stock_reserved TINYINT(1) NOT NULL DEFAULT 0,
            assigned_staff VARCHAR(120) NULL,
            notes VARCHAR(500) NULL,
            seal_hash VARCHAR(40) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_sfo_no (tenant_id, order_no),
            UNIQUE KEY uq_sfo_tx (tenant_id, tx_uuid),
            INDEX idx_sfo_status (tenant_id, order_status, created_at),
            INDEX idx_sfo_phone (tenant_id, customer_phone)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS store_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            item_id VARCHAR(80) NOT NULL,
            order_no VARCHAR(60) NULL,
            customer_name VARCHAR(120) NOT NULL,
            customer_phone VARCHAR(50) NULL,
            rating TINYINT NOT NULL DEFAULT 5,
            comment VARCHAR(600) NOT NULL DEFAULT '',
            verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
            status ENUM('pending','approved','hidden') NOT NULL DEFAULT 'approved',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_sfr_item (tenant_id, item_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS store_funnel_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            session_key VARCHAR(80) NOT NULL,
            event_type ENUM('store_view','product_view','add_to_cart','begin_checkout','order_placed') NOT NULL,
            item_id VARCHAR(80) NULL,
            cart_value_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            governorate VARCHAR(120) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_sffe_tenant (tenant_id, event_type, created_at),
            INDEX idx_sffe_sess (tenant_id, session_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS store_abandoned_carts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            session_key VARCHAR(80) NOT NULL,
            customer_name VARCHAR(140) NULL,
            customer_phone VARCHAR(50) NULL,
            governorate VARCHAR(120) NULL,
            items_json LONGTEXT NOT NULL,
            cart_total_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            status ENUM('abandoned','recovered','dismissed') NOT NULL DEFAULT 'abandoned',
            wa_reminded_at DATETIME NULL,
            recovered_order_no VARCHAR(60) NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_sfac_sess (tenant_id, session_key),
            INDEX idx_sfac_status (tenant_id, status, updated_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS store_staff_roles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            staff_name VARCHAR(120) NOT NULL,
            staff_phone VARCHAR(50) NULL,
            role_label VARCHAR(80) NOT NULL DEFAULT 'مسؤول طلبات',
            perm_orders TINYINT(1) NOT NULL DEFAULT 1,
            perm_products TINYINT(1) NOT NULL DEFAULT 0,
            perm_shipping TINYINT(1) NOT NULL DEFAULT 0,
            perm_coupons TINYINT(1) NOT NULL DEFAULT 0,
            perm_reports TINYINT(1) NOT NULL DEFAULT 0,
            perm_settings TINYINT(1) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_sfs_tenant (tenant_id, is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Ensure core ERP mirror tables exist defensively (for clean standalone/test environments)
        $pdo->exec("CREATE TABLE IF NOT EXISTS global_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(190) NOT NULL,
            setting_value LONGTEXT NULL,
            UNIQUE KEY uq_gs_key (setting_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            data LONGTEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_itm_t (tenant_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS sales_invoices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            data LONGTEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_si_t (tenant_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS journal_vouchers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            data LONGTEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_jv_t (tenant_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            data LONGTEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cu_t (tenant_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS cashier_kds_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            invoice_no VARCHAR(80) NOT NULL,
            tx_uuid VARCHAR(64) NULL,
            order_source VARCHAR(32) NOT NULL DEFAULT 'pos',
            customer_name VARCHAR(160) NOT NULL DEFAULT 'عميل نقدي',
            customer_phone VARCHAR(60) NULL,
            items_json LONGTEXT NOT NULL,
            total_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            cost_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            profit_sdg DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            pay_method VARCHAR(40) NOT NULL DEFAULT 'cash',
            bank_ref VARCHAR(100) NULL,
            kds_status VARCHAR(32) NOT NULL DEFAULT 'preparing',
            branch_name VARCHAR(120) NOT NULL DEFAULT 'الفرع الرئيسي',
            cashier_name VARCHAR(120) NOT NULL DEFAULT 'المتجر الأونلاين',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_kds_t (tenant_id, kds_status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS cashier_loyalty_ledger (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            customer_phone VARCHAR(60) NOT NULL,
            customer_name VARCHAR(160) NULL,
            points_balance INT NOT NULL DEFAULT 0,
            total_spent DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_loy_p (tenant_id, customer_phone)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS takeed_receipt_meta (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            transfer_no VARCHAR(100) NOT NULL,
            bank_key VARCHAR(40) NOT NULL DEFAULT 'bankak',
            bank_label VARCHAR(120) NOT NULL DEFAULT 'تحويل بنكي',
            amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            currency VARCHAR(16) NOT NULL DEFAULT 'SDG',
            branch_name VARCHAR(120) NOT NULL DEFAULT 'المتجر الأونلاين',
            cashier_name VARCHAR(120) NOT NULL DEFAULT 'المتجر الأونلاين',
            shift_name VARCHAR(80) NOT NULL DEFAULT 'أونلاين',
            capture_mode VARCHAR(40) NOT NULL DEFAULT 'online_store',
            verify_state VARCHAR(40) NOT NULL DEFAULT 'pending_bank',
            customer_name VARCHAR(160) NULL,
            notes VARCHAR(400) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tk_t (tenant_id, transfer_no)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        agEnsureTables($pdo);
    } catch (Throwable $e) {}
}

sfEnsureTables($pdo);

// ─── 2. Signing & Tenant Resolution Helpers ───
function sfSignTenant(int $tid): string {
    $secret = (defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'MAGAIEES_STORE_2027')) . '_SF';
    return substr(hash_hmac('sha256', 'STOREFRONT|' . $tid, $secret), 0, 22);
}

function sfLegacyCatalogSig(int $tid): string {
    $secret = (defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'MAGAIEES_CASHIER_2027')) . '_CAT';
    return substr(hash_hmac('sha256', 'CATALOG|' . $tid, $secret), 0, 22);
}

function sfSanitizeSlug(string $raw, int $tid): string {
    $s = strtolower(trim($raw));
    $s = preg_replace('/[^a-z0-9\-]/', '-', $s);
    $s = preg_replace('/-+/', '-', (string)$s);
    $s = trim((string)$s, '-');
    if (strlen($s) < 2) $s = 'store-' . $tid;
    return substr($s, 0, 60);
}

function sfJsonResponse(array $payload, int $code = 200): void {
    if ($code !== 200) http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

$publicActions = ['public_store', 'validate_coupon', 'track_funnel', 'place_order', 'public_track_order', 'public_customer_confirm', 'submit_review'];
$isPublicAction = in_array($action, $publicActions, true);

$activeTid = function_exists('resolveCurrentTenantId') ? (int)resolveCurrentTenantId($pdo, $jsonBody) : 0;

if ($isPublicAction) {
    $qSlug = trim((string)($_GET['s'] ?? $_GET['slug'] ?? $jsonBody['slug'] ?? ''));
    $qTid = (int)($_GET['t'] ?? $jsonBody['tenant_id'] ?? 0);
    $qSig = trim((string)($_GET['sig'] ?? $jsonBody['sig'] ?? ''));
    if ($qSlug !== '') {
        $stSl = $pdo->prepare("SELECT tenant_id FROM store_configs WHERE slug = ? AND is_published = 1 LIMIT 1");
        $stSl->execute([strtolower($qSlug)]);
        $slTid = (int)$stSl->fetchColumn();
        if ($slTid > 0) $activeTid = $slTid;
    } elseif ($qTid > 0 && $qSig !== '' && (hash_equals(sfSignTenant($qTid), $qSig) || hash_equals(sfLegacyCatalogSig($qTid), $qSig))) {
        $activeTid = $qTid;
    }
}

if ($activeTid <= 0) {
    sfJsonResponse(['success' => false, 'error' => $isPublicAction ? 'رابط المتجر غير صالح أو المتجر غير منشور حالياً' : 'يلزم تسجيل الدخول للمنشأة أولاً'], 401);
}
if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }

if (!$isPublicAction) {
    agEnforcePanicLockOnPost($pdo, $activeTid, $method, $action, ['save_config', 'save_product', 'create_manual_order', 'transition_order', 'settle_cod'], ['delete_zone', 'delete_staff', 'edit_order'], ['bootstrap', 'analytics_report', 'export_csv']);
}

// ─── 3. Defensive Multi-Schema ERP Mirror Helpers ───
function sfTableColumns(PDO $pdo, string $table): array {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    $cols = [];
    try {
        $st = $pdo->query("SHOW COLUMNS FROM `{$table}`");
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $cols[strtolower((string)$r['Field'])] = true;
        }
    } catch (Throwable $e) {}
    $cache[$table] = $cols;
    return $cols;
}

function sfGetOrInitConfig(PDO $pdo, int $tid): array {
    $st = $pdo->prepare("SELECT * FROM store_configs WHERE tenant_id = ? LIMIT 1");
    $st->execute([$tid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $row['bank_accounts'] = json_decode((string)($row['bank_accounts_json'] ?? '[]'), true) ?: [];
        return $row;
    }
    // Zero-clean auto-derived defaults from tenant settings (NO hardcoded demo data!)
    $brandName = '';
    $fx = 2600.0;
    try {
        $stG = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?, 'usd_exchange_rate', 'exchange_rate')");
        $stG->execute(['tenant_' . $tid . '_company_name', 'tenant_' . $tid . '_exchange_rate']);
        while ($g = $stG->fetch(PDO::FETCH_ASSOC)) {
            if ($g['setting_key'] === 'tenant_' . $tid . '_company_name' && trim((string)$g['setting_value']) !== '') {
                $brandName = trim((string)$g['setting_value']);
            } elseif (is_numeric($g['setting_value']) && (float)$g['setting_value'] > 0) {
                $fx = (float)$g['setting_value'];
            }
        }
    } catch (Throwable $e) {}
    if ($brandName === '') $brandName = 'متجر المنشأة #' . $tid;
    $slug = 'brand-' . $tid;
    try {
        $pdo->prepare("INSERT IGNORE INTO store_configs (tenant_id, brand_name, slug, fx_rate) VALUES (?, ?, ?, ?)")
            ->execute([$tid, $brandName, $slug, $fx]);
        $st->execute([$tid]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $row['bank_accounts'] = json_decode((string)($row['bank_accounts_json'] ?? '[]'), true) ?: [];
            return $row;
        }
    } catch (Throwable $e) {}
    return [
        'tenant_id' => $tid, 'brand_name' => $brandName, 'slug' => $slug, 'custom_domain' => '',
        'store_mode' => 'integrated_erp', 'erp_accounting_mirror' => 1, 'logo_url' => '',
        'primary_color' => '#10b981', 'accent_color' => '#0284c7', 'theme_preset' => 'royal_emerald',
        'announcement_bar' => '', 'hero_title' => '', 'hero_subtitle' => '', 'hero_cta' => 'تسوق الآن',
        'whatsapp_phone' => '', 'wa_auto_confirm' => 1, 'currency_primary' => 'SDG', 'currency_symbol' => 'ج.س',
        'currency_secondary' => 'USD', 'fx_rate' => $fx, 'default_lang' => 'ar',
        'allow_cod' => 1, 'allow_bank_transfer' => 1, 'allow_card_gateway' => 0, 'card_gateway_name' => '',
        'bank_accounts' => [], 'free_shipping_threshold' => 0.0, 'flat_shipping_fee' => 0.0,
        'min_margin_lock' => 1, 'allow_reviews' => 1, 'is_published' => 1
    ];
}

function sfLoadItems(PDO $pdo, int $tid, bool $onlyPublished = false): array {
    $cols = sfTableColumns($pdo, 'items');
    $hasDel = isset($cols['is_deleted']);
    $sql = "SELECT id, data" . (isset($cols['frontend_id']) ? ", frontend_id" : "") . " FROM items WHERE tenant_id = ?" . ($hasDel ? " AND (is_deleted = 0 OR is_deleted IS NULL)" : "") . " ORDER BY id DESC LIMIT 600";
    $st = $pdo->prepare($sql);
    $st->execute([$tid]);
    $out = [];
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $d = json_decode((string)$r['data'], true);
        if (!is_array($d) || !empty($d['deleted']) || !empty($d['isDeleted'])) continue;
        $name = trim((string)($d['name'] ?? ''));
        if ($name === '') continue;
        $published = !array_key_exists('storePublished', $d) || !empty($d['storePublished']);
        if ($onlyPublished && !$published) continue;
        $price = (float)($d['sellPrice'] ?? $d['sellingPrice'] ?? $d['price'] ?? 0);
        $comparePrice = (float)($d['compareAtPrice'] ?? 0);
        $cost = (float)($d['avgCost'] ?? $d['costPrice'] ?? $d['buyPrice'] ?? $d['purchasePrice'] ?? 0);
        $qty = 0.0;
        if (isset($d['quantity']) && is_numeric($d['quantity'])) $qty = (float)$d['quantity'];
        elseif (!empty($d['stock']) && is_array($d['stock'])) {
            foreach ($d['stock'] as $sk) $qty += (float)($sk['qty'] ?? $sk['quantity'] ?? 0);
        }
        $variants = (!empty($d['variants']) && is_array($d['variants'])) ? $d['variants'] : [];
        $out[] = [
            'db_id' => (int)$r['id'],
            'id' => (string)($d['id'] ?? $r['frontend_id'] ?? ('ITM-' . $r['id'])),
            'name' => $name,
            'description' => (string)($d['storeDescription'] ?? $d['description'] ?? ''),
            'barcode' => (string)($d['barcode'] ?? ''),
            'category' => (string)($d['category'] ?? 'عام'),
            'unit' => (string)($d['unit'] ?? 'قطعة'),
            'price' => round($price, 2),
            'compare_price' => round($comparePrice, 2),
            'wholesale_price' => round((float)($d['wholesalePrice'] ?? $d['minSellPrice'] ?? $price), 2),
            'cost' => round($cost, 2),
            'stock' => round($qty, 3),
            'low_stock_alert' => (float)($d['lowStockAlert'] ?? 5),
            'variants' => $variants,
            'image' => (string)($d['image'] ?? ''),
            'gallery' => (!empty($d['gallery']) && is_array($d['gallery'])) ? $d['gallery'] : [],
            'published' => $published ? 1 : 0,
            'featured' => !empty($d['storeFeatured']) ? 1 : 0
        ];
    }
    return $out;
}

function sfGetItemStockFromJson(array $d): float {
    if (isset($d['quantity']) && is_numeric($d['quantity'])) return (float)$d['quantity'];
    if (!empty($d['stock']) && is_array($d['stock'])) {
        $sum = 0.0;
        foreach ($d['stock'] as $sk) $sum += (float)($sk['qty'] ?? $sk['quantity'] ?? 0);
        return $sum;
    }
    return 0.0;
}

function sfApplyStockDeltaLocked(PDO $pdo, int $tid, int $dbId, float $delta, ?string $variantKey = null): array {
    $st = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
    $st->execute([$dbId, $tid]);
    $raw = $st->fetchColumn();
    if (!$raw) return ['ok' => false, 'error' => 'الصنف غير موجود في المخزن'];
    $d = json_decode((string)$raw, true) ?: [];
    $curStock = sfGetItemStockFromJson($d);

    // Check variant-level stock if variant matches
    if ($variantKey !== null && $variantKey !== '' && !empty($d['variants']) && is_array($d['variants'])) {
        foreach ($d['variants'] as &$vr) {
            $vk = trim((string)($vr['label'] ?? (($vr['size'] ?? '') . '/' . ($vr['color'] ?? ''))));
            if ($vk === $variantKey || (string)($vr['sku'] ?? '') === $variantKey) {
                $vStock = (float)($vr['stock'] ?? 0);
                if ($delta < 0 && ($vStock + $delta) < -0.0001) {
                    return ['ok' => false, 'error' => 'الكمية غير متوفرة للخيار (' . $variantKey . ') — المتاح: ' . $vStock];
                }
                $vr['stock'] = round($vStock + $delta, 3);
                break;
            }
        }
        unset($vr);
    }

    if ($delta < 0 && ($curStock + $delta) < -0.0001) {
        return ['ok' => false, 'error' => 'نفدت الكمية المطلوبة للصنف (' . ($d['name'] ?? '') . ') — المتاح حالياً: ' . $curStock];
    }

    if (isset($d['quantity']) && is_numeric($d['quantity'])) {
        $d['quantity'] = round((float)$d['quantity'] + $delta, 3);
    } elseif (!empty($d['stock']) && is_array($d['stock']) && isset($d['stock'][0])) {
        $kQ = isset($d['stock'][0]['qty']) ? 'qty' : 'quantity';
        $d['stock'][0][$kQ] = round((float)($d['stock'][0][$kQ] ?? 0) + $delta, 3);
    } else {
        $d['quantity'] = round($curStock + $delta, 3);
    }

    $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")
        ->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $dbId, $tid]);
    return ['ok' => true, 'item' => $d, 'new_stock' => round($curStock + $delta, 3)];
}

function sfInsertErpDoc(PDO $pdo, string $table, int $tid, string $refCol, string $refVal, array $doc): void {
    $cols = sfTableColumns($pdo, $table);
    $json = json_encode($doc, JSON_UNESCAPED_UNICODE);
    if ($refCol !== '' && isset($cols[strtolower($refCol)])) {
        $pdo->prepare("INSERT INTO `{$table}` (tenant_id, `{$refCol}`, data) VALUES (?, ?, ?)")
            ->execute([$tid, $refVal, $json]);
    } else {
        $pdo->prepare("INSERT INTO `{$table}` (tenant_id, data) VALUES (?, ?)")
            ->execute([$tid, $json]);
    }
}

function sfDispatchCustomerWhatsApp(PDO $pdo, int $tid, string $toPhone, string $message): bool {
    // Sovereign Pillar 4: strict Dry-Run protection (zero external messages during simulations)
    if (agIsDryRunMode($pdo, $tid)) return false;
    $clean = preg_replace('/[^\d]/', '', $toPhone);
    if (strlen($clean) < 9 || !function_exists('curl_init')) return false;
    $ch = @curl_init('http://127.0.0.1:3001/send-message');
    if (!$ch) return false;
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['tenantId' => (string)$tid, 'to' => $clean, 'message' => $message], JSON_UNESCAPED_UNICODE),
        CURLOPT_CONNECTTIMEOUT_MS => 350, CURLOPT_TIMEOUT_MS => 900
    ]);
    $resp = @curl_exec($ch);
    $code = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
    @curl_close($ch);
    return ($resp !== false && $code >= 200 && $code < 300);
}

/**
 * Atomic Coupon + BOGO (2+1) + Margin-Floor Engine
 * Guarantees no coupon can cause negative net margin when `min_margin_lock` is enabled.
 */
function sfEvaluateCoupon(PDO $pdo, int $tid, string $rawCode, array $pricedItems, float $subtotal, float $totalCogs, float $shippingFee, bool $minMarginLock): array {
    $code = strtoupper(trim($rawCode));
    if ($code === '') {
        return ['valid' => false, 'discount' => 0.0, 'shipping_after' => $shippingFee, 'reason' => ''];
    }
    $st = $pdo->prepare("SELECT * FROM store_coupons WHERE tenant_id = ? AND code = ? AND is_active = 1 LIMIT 1");
    $st->execute([$tid, $code]);
    $cp = $st->fetch(PDO::FETCH_ASSOC);
    if (!$cp) return ['valid' => false, 'discount' => 0.0, 'shipping_after' => $shippingFee, 'reason' => 'كود الكوبون غير صحيح أو معطّل'];
    if (!empty($cp['expires_at']) && $cp['expires_at'] < date('Y-m-d')) {
        return ['valid' => false, 'discount' => 0.0, 'shipping_after' => $shippingFee, 'reason' => 'انتهت صلاحية هذا الكوبون'];
    }
    if ((int)$cp['usage_limit'] > 0 && (int)$cp['used_count'] >= (int)$cp['usage_limit']) {
        return ['valid' => false, 'discount' => 0.0, 'shipping_after' => $shippingFee, 'reason' => 'تم استنفاد الحد الأقصى لاستخدام الكوبون'];
    }
    if ((float)$cp['min_order_sdg'] > 0 && $subtotal < (float)$cp['min_order_sdg']) {
        return ['valid' => false, 'discount' => 0.0, 'shipping_after' => $shippingFee, 'reason' => 'الحد الأدنى للطلب لتفعيل الكوبون هو ' . number_format((float)$cp['min_order_sdg'], 2)];
    }

    $disc = 0.0;
    $shipAfter = $shippingFee;
    $type = (string)$cp['coupon_type'];
    if ($type === 'pct') {
        $disc = round($subtotal * (min(100.0, max(0.0, (float)$cp['discount_value'])) / 100.0), 2);
    } elseif ($type === 'fixed') {
        $disc = round(min($subtotal, max(0.0, (float)$cp['discount_value'])), 2);
    } elseif ($type === 'free_ship') {
        $shipAfter = 0.0;
    } elseif ($type === 'bogo_2_1') {
        // Buy 2 get 3rd free (cheapest unit(s) free for every 3 items in cart)
        $unitPrices = [];
        foreach ($pricedItems as $pi) {
            $qInt = max(0, (int)floor((float)($pi['qty'] ?? 0)));
            for ($k = 0; $k < $qInt; $k++) $unitPrices[] = (float)($pi['price'] ?? 0);
        }
        sort($unitPrices);
        $freeCnt = (int)floor(count($unitPrices) / 3);
        if ($freeCnt <= 0) {
            return ['valid' => false, 'discount' => 0.0, 'shipping_after' => $shippingFee, 'reason' => 'عرض (اشترِ 2 والثالثة هدية) يتطلب 3 قطع على الأقل في السلة'];
        }
        for ($k = 0; $k < $freeCnt; $k++) $disc += $unitPrices[$k];
        $disc = round($disc, 2);
    }

    if ((float)$cp['max_discount_sdg'] > 0 && $disc > (float)$cp['max_discount_sdg']) {
        $disc = round((float)$cp['max_discount_sdg'], 2);
    }

    $marginCapped = false;
    if ($minMarginLock && $totalCogs > 0 && ($subtotal - $disc) < $totalCogs) {
        $maxSafeDisc = max(0.0, round($subtotal - $totalCogs, 2));
        $disc = $maxSafeDisc;
        $marginCapped = true;
    }

    return [
        'valid' => true,
        'coupon' => $cp,
        'code' => $code,
        'type' => $type,
        'discount' => round($disc, 2),
        'shipping_after' => round($shipAfter, 2),
        'margin_capped' => $marginCapped,
        'reason' => $marginCapped ? 'تم تطبيق الكوبون مع تفعيل درع حماية التكلفة (منع البيع بخسارة)' : 'تم تفعيل الكوبون بنجاح'
    ];
}

function sfBuildStoreUrls(int $tid, array $cfg): array {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    $baseDir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/api/storefront_engine.php'))), '/');
    if ($baseDir === '.' || $baseDir === '/') $baseDir = '';
    $sig = sfSignTenant($tid);
    $slug = (string)($cfg['slug'] ?? ('brand-' . $tid));
    return [
        'store_url' => $scheme . '://' . $host . $baseDir . '/store.php?s=' . rawurlencode($slug),
        'signed_url' => $scheme . '://' . $host . $baseDir . '/store.php?t=' . $tid . '&sig=' . $sig,
        'sig' => $sig,
        'base_url' => $scheme . '://' . $host . $baseDir
    ];
}

/**
 * Atomic Double-Entry ERP Mirror Posting for Delivered Store Orders
 * Strictly validates Debit === Credit (0.00 diff) before committing!
 */
function sfPostOrderToErpAccounting(PDO $pdo, int $tid, array $ord, array $cfg): array {
    if (!empty($ord['erp_invoice_no'])) {
        return ['posted' => true, 'invoice_no' => $ord['erp_invoice_no'], 'jv_no' => $ord['erp_jv_no']];
    }
    $items = json_decode((string)$ord['items_json'], true) ?: [];
    $grand = round((float)$ord['grand_total_sdg'], 2);
    $sub = round((float)$ord['subtotal_sdg'], 2);
    $disc = round((float)$ord['discount_sdg'], 2);
    $ship = round((float)$ord['shipping_sdg'], 2);
    $cogs = round((float)$ord['cogs_sdg'], 2);
    $netMerch = round(max(0.0, $sub - $disc), 2);
    $fx = max(1.0, (float)($ord['fx_rate'] ?: ($cfg['fx_rate'] ?? 2600)));
    $payMethod = (string)$ord['pay_method'];
    $invNo = 'STR-' . $ord['order_no'];
    $jvNo = 'JV-STR-' . $ord['order_no'];
    $today = date('Y-m-d');
    $nowTime = date('H:i');

    // Construct balanced double-entry lines (strictly Debit == Credit)
    $debitAccId = ($payMethod === 'cod') ? 'exp-courier-cod' : 'bank-001';
    $debitAccName = ($payMethod === 'cod') ? ('ذمة تحصيل الشحن COD (' . ($ord['courier_provider'] ?: 'مندوب') . ')') : 'البنك / بوابة الدفع الإلكتروني';
    $entries = [
        ['accountId' => $debitAccId, 'accountName' => $debitAccName, 'debit' => $grand, 'credit' => 0.0, 'debitLocal' => $grand, 'creditLocal' => 0.0, 'description' => 'طلب متجر أونلاين #' . $ord['order_no']],
    ];
    if ($netMerch > 0) {
        $entries[] = ['accountId' => 'rev-online-store', 'accountName' => 'إيرادات مبيعات المتجر الأونلاين', 'debit' => 0.0, 'credit' => $netMerch, 'debitLocal' => 0.0, 'creditLocal' => $netMerch, 'description' => 'صافي مبيعات بضاعة #' . $ord['order_no']];
    }
    if ($ship > 0) {
        $entries[] = ['accountId' => 'rev-shipping', 'accountName' => 'إيرادات / رسوم الشحن والتوصيل', 'debit' => 0.0, 'credit' => $ship, 'debitLocal' => 0.0, 'creditLocal' => $ship, 'description' => 'شحن منطقة ' . ($ord['governorate'] ?: 'عام') . ' #' . $ord['order_no']];
    }
    // Rounding reconciliation guard if sub-disc+ship differs by 0.01
    $merchPlusShip = round($netMerch + $ship, 2);
    if (abs($grand - $merchPlusShip) > 0.001) {
        $delta = round($grand - $merchPlusShip, 2);
        if ($delta > 0) {
            $entries[] = ['accountId' => 'rev-online-store', 'accountName' => 'تسوية فروقات المتجر', 'debit' => 0.0, 'credit' => $delta, 'debitLocal' => 0.0, 'creditLocal' => $delta, 'description' => 'تسوية تقريب #' . $ord['order_no']];
        } else {
            $entries[] = ['accountId' => 'exp-store-disc', 'accountName' => 'خصم مسموح به - المتجر', 'debit' => abs($delta), 'credit' => 0.0, 'debitLocal' => abs($delta), 'creditLocal' => 0.0, 'description' => 'خصم تقريب #' . $ord['order_no']];
        }
    }
    // Perpetual Inventory COGS Double-Entry Pair
    if ($cogs > 0) {
        $entries[] = ['accountId' => 'exp-cogs-store', 'accountName' => 'تكلفة البضاعة المباعة (المتجر)', 'debit' => $cogs, 'credit' => 0.0, 'debitLocal' => $cogs, 'creditLocal' => 0.0, 'description' => 'تكلفة مبيعات #' . $ord['order_no']];
        $entries[] = ['accountId' => 'asset-inventory', 'accountName' => 'مخزون البضاعة بالمستودع', 'debit' => 0.0, 'credit' => $cogs, 'debitLocal' => 0.0, 'creditLocal' => $cogs, 'description' => 'صرف مخزني لطلب #' . $ord['order_no']];
    }

    $chk = agVerifyDoubleEntryStrict($entries, 0.005);
    if (!$chk['balanced']) {
        throw new RuntimeException('خرق قانون القيد المزدوج الذري: مدين=' . $chk['debit'] . ' دائن=' . $chk['credit']);
    }

    $invDoc = [
        'id' => $invNo,
        'invoiceNo' => $invNo,
        'date' => $today,
        'time' => $nowTime,
        'isPosted' => true,
        'source' => 'atomic_storefront_2027',
        'storeOrderNo' => $ord['order_no'],
        'orderSource' => $ord['order_source'],
        'customerId' => 'STR-CUST-' . preg_replace('/[^\d]/', '', (string)$ord['customer_phone']),
        'customerName' => $ord['customer_name'],
        'customerPhone' => $ord['customer_phone'],
        'governorate' => $ord['governorate'],
        'currency' => (string)$ord['currency'],
        'exchangeRate' => $fx,
        'items' => $items,
        'subTotal' => $sub,
        'discount' => $disc,
        'shippingFee' => $ship,
        'grandTotal' => $grand,
        'netTotal' => $grand,
        'totalAmount' => $grand,
        'cashAmount' => 0,
        'bankTransfers' => ($payMethod !== 'cod') ? [['amount' => $grand, 'amountLocal' => $grand, 'transferNo' => $ord['bank_ref'] ?: $ord['order_no'], 'bankName' => $ord['bank_key'] ?: 'bank-001']] : [],
        'paidAmount' => ($payMethod !== 'cod') ? $grand : 0,
        'remainingAmount' => ($payMethod === 'cod') ? $grand : 0,
        'paymentMethod' => $payMethod === 'cod' ? 'credit' : 'bank',
        'linkedFinancialVoucherNo' => $jvNo,
        'status' => ($payMethod === 'cod') ? 'cod_pending' : 'paid',
        'cogsAmount' => $cogs,
        'profitAmount' => round((float)$ord['net_profit_sdg'], 2),
        'deleted' => false
    ];
    sfInsertErpDoc($pdo, 'sales_invoices', $tid, 'invoice_no', $invNo, $invDoc);

    $jvDoc = [
        'id' => $jvNo,
        'voucherNo' => $jvNo,
        'date' => $today,
        'time' => $nowTime,
        'source' => 'atomic_storefront_2027',
        'storeOrderNo' => $ord['order_no'],
        'currency' => (string)$ord['currency'],
        'exchangeRate' => $fx,
        'totalDebit' => $chk['debit'],
        'totalCredit' => $chk['credit'],
        'entries' => $entries,
        'notes' => 'قيد إثبات مبيعات وشحن وتكلفة طلب المتجر #' . $ord['order_no'],
        'isPosted' => true,
        'deleted' => false
    ];
    sfInsertErpDoc($pdo, 'journal_vouchers', $tid, 'voucher_no', $jvNo, $jvDoc);

    // Award loyalty points (1 point per 1,000 primary currency spent on merchandise)
    $earnedPts = ($ord['customer_phone'] !== '' && $netMerch > 0) ? (int)floor($netMerch / 1000) : 0;
    if ($earnedPts > 0) {
        try {
            $pdo->prepare("INSERT INTO cashier_loyalty_ledger (tenant_id, customer_phone, customer_name, points_balance, total_spent) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE customer_name = VALUES(customer_name), points_balance = points_balance + ?, total_spent = total_spent + ?")
                ->execute([$tid, $ord['customer_phone'], $ord['customer_name'], $earnedPts, $grand, $earnedPts, $grand]);
        } catch (Throwable $e) {}
    }

    return ['posted' => true, 'invoice_no' => $invNo, 'jv_no' => $jvNo, 'debit' => $chk['debit'], 'credit' => $chk['credit']];
}

function sfPostReturnReversalToErp(PDO $pdo, int $tid, array $ord, array $cfg): ?string {
    if (empty($ord['erp_jv_no'])) return null;
    $grand = round((float)$ord['grand_total_sdg'], 2);
    $sub = round((float)$ord['subtotal_sdg'], 2);
    $disc = round((float)$ord['discount_sdg'], 2);
    $ship = round((float)$ord['shipping_sdg'], 2);
    $cogs = round((float)$ord['cogs_sdg'], 2);
    $netMerch = round(max(0.0, $sub - $disc), 2);
    $creditAccId = ($ord['payment_status'] === 'cod_settled') ? 'safe-001' : (($ord['pay_method'] === 'cod') ? 'exp-courier-cod' : 'bank-001');
    $revJvNo = 'JV-RET-' . $ord['order_no'];

    $entries = [
        ['accountId' => 'rev-online-store', 'accountName' => 'مرتجع مبيعات المتجر الأونلاين', 'debit' => $netMerch, 'credit' => 0.0, 'debitLocal' => $netMerch, 'creditLocal' => 0.0, 'description' => 'عكس مبيعات مرتجع #' . $ord['order_no']],
    ];
    if ($ship > 0) {
        $entries[] = ['accountId' => 'rev-shipping', 'accountName' => 'عكس رسوم الشحن', 'debit' => $ship, 'credit' => 0.0, 'debitLocal' => $ship, 'creditLocal' => 0.0, 'description' => 'عكس شحن #' . $ord['order_no']];
    }
    $entries[] = ['accountId' => $creditAccId, 'accountName' => 'تسوية استرداد / إلغاء ذمة الشحن', 'debit' => 0.0, 'credit' => $grand, 'debitLocal' => 0.0, 'creditLocal' => $grand, 'description' => 'مرتجع طلب #' . $ord['order_no']];
    if ($cogs > 0) {
        $entries[] = ['accountId' => 'asset-inventory', 'accountName' => 'إرجاع بضاعة للمخزون', 'debit' => $cogs, 'credit' => 0.0, 'debitLocal' => $cogs, 'creditLocal' => 0.0, 'description' => 'استرداد مخزون #' . $ord['order_no']];
        $entries[] = ['accountId' => 'exp-cogs-store', 'accountName' => 'عكس تكلفة البضاعة المباعة', 'debit' => 0.0, 'credit' => $cogs, 'debitLocal' => 0.0, 'creditLocal' => $cogs, 'description' => 'عكس تكلفة #' . $ord['order_no']];
    }
    $chk = agVerifyDoubleEntryStrict($entries, 0.005);
    if (!$chk['balanced']) {
        throw new RuntimeException('عدم توازن قيد المرتجع العكسي');
    }
    sfInsertErpDoc($pdo, 'journal_vouchers', $tid, 'voucher_no', $revJvNo, [
        'id' => $revJvNo, 'voucherNo' => $revJvNo, 'date' => date('Y-m-d'), 'time' => date('H:i'),
        'source' => 'atomic_storefront_return_2027', 'storeOrderNo' => $ord['order_no'],
        'currency' => (string)$ord['currency'], 'exchangeRate' => max(1.0, (float)$ord['fx_rate']),
        'totalDebit' => $chk['debit'], 'totalCredit' => $chk['credit'], 'entries' => $entries,
        'notes' => 'قيد عكسي ذري لمرتجع طلب المتجر #' . $ord['order_no'], 'isPosted' => true, 'deleted' => false
    ]);
    return $revJvNo;
}

// ═════════════════════════════════════════════════════════════════════════════
// 4. PUBLIC STOREFRONT & CUSTOMER TRACKING ENDPOINTS
// ═════════════════════════════════════════════════════════════════════════════

if ($action === 'public_store') {
    $cfg = sfGetOrInitConfig($pdo, $activeTid);
    if (empty($cfg['is_published'])) {
        sfJsonResponse(['success' => false, 'error' => 'المتجر مغلق مؤقتاً للصيانة'], 403);
    }
    $items = sfLoadItems($pdo, $activeTid, true);
    // Strip sensitive cost price from public storefront payload!
    $publicItems = array_map(static function (array $it): array {
        unset($it['cost'], $it['wholesale_price']);
        return $it;
    }, $items);

    $stZ = $pdo->prepare("SELECT id, zone_name, shipping_fee, eta_days, cod_allowed, courier_provider FROM store_shipping_zones WHERE tenant_id = ? AND is_active = 1 ORDER BY id ASC");
    $stZ->execute([$activeTid]);
    $zones = $stZ->fetchAll(PDO::FETCH_ASSOC);

    $stR = $pdo->prepare("SELECT id, item_id, customer_name, rating, comment, verified_purchase, created_at FROM store_reviews WHERE tenant_id = ? AND status = 'approved' ORDER BY id DESC LIMIT 120");
    $stR->execute([$activeTid]);
    $reviews = $stR->fetchAll(PDO::FETCH_ASSOC);

    $ratingMap = [];
    foreach ($reviews as $rv) {
        $iid = (string)$rv['item_id'];
        if (!isset($ratingMap[$iid])) $ratingMap[$iid] = ['sum' => 0, 'cnt' => 0];
        $ratingMap[$iid]['sum'] += (int)$rv['rating'];
        $ratingMap[$iid]['cnt']++;
    }
    foreach ($publicItems as &$pi) {
        $rm = $ratingMap[$pi['id']] ?? null;
        $pi['avg_rating'] = $rm ? round($rm['sum'] / $rm['cnt'], 1) : 0;
        $pi['review_count'] = $rm ? $rm['cnt'] : 0;
    }
    unset($pi);

    $stCp = $pdo->prepare("SELECT code, coupon_type, discount_value, min_order_sdg FROM store_coupons WHERE tenant_id = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE()) AND (usage_limit = 0 OR used_count < usage_limit) ORDER BY id DESC LIMIT 5");
    $stCp->execute([$activeTid]);
    $promos = $stCp->fetchAll(PDO::FETCH_ASSOC);

    sfJsonResponse([
        'success' => true,
        'tenant_id' => $activeTid,
        'config' => [
            'brand_name' => $cfg['brand_name'],
            'slug' => $cfg['slug'],
            'logo_url' => $cfg['logo_url'],
            'primary_color' => $cfg['primary_color'],
            'accent_color' => $cfg['accent_color'],
            'theme_preset' => $cfg['theme_preset'],
            'announcement_bar' => $cfg['announcement_bar'],
            'hero_title' => $cfg['hero_title'] ?: ('مرحباً بك في ' . $cfg['brand_name']),
            'hero_subtitle' => $cfg['hero_subtitle'] ?: 'تصفح المنتجات المتوفرة لحظياً واطلب مباشرة مع تتبع حي لطلبك',
            'hero_cta' => $cfg['hero_cta'] ?: 'تسوق الآن',
            'whatsapp_phone' => $cfg['whatsapp_phone'],
            'currency_primary' => $cfg['currency_primary'],
            'currency_symbol' => $cfg['currency_symbol'],
            'currency_secondary' => $cfg['currency_secondary'],
            'fx_rate' => (float)$cfg['fx_rate'],
            'default_lang' => $cfg['default_lang'],
            'allow_cod' => (int)$cfg['allow_cod'],
            'allow_bank_transfer' => (int)$cfg['allow_bank_transfer'],
            'allow_card_gateway' => (int)$cfg['allow_card_gateway'],
            'card_gateway_name' => $cfg['card_gateway_name'],
            'bank_accounts' => $cfg['bank_accounts'],
            'free_shipping_threshold' => (float)$cfg['free_shipping_threshold'],
            'flat_shipping_fee' => (float)$cfg['flat_shipping_fee'],
            'allow_reviews' => (int)$cfg['allow_reviews']
        ],
        'items' => $publicItems,
        'zones' => $zones,
        'reviews' => $reviews,
        'promos' => $promos
    ]);
}

if ($action === 'validate_coupon') {
    $cfg = sfGetOrInitConfig($pdo, $activeTid);
    $code = trim((string)($jsonBody['code'] ?? $_GET['code'] ?? ''));
    $rawItems = is_array($jsonBody['items'] ?? null) ? $jsonBody['items'] : [];
    $shipFee = max(0.0, (float)($jsonBody['shipping_fee'] ?? 0));
    $allItems = sfLoadItems($pdo, $activeTid, false);
    $byId = [];
    foreach ($allItems as $it) { $byId[$it['id']] = $it; $byId[(string)$it['db_id']] = $it; }
    $priced = []; $sub = 0.0; $cogs = 0.0;
    foreach ($rawItems as $ri) {
        $src = $byId[(string)($ri['id'] ?? '')] ?? $byId[(string)($ri['db_id'] ?? '')] ?? null;
        if (!$src) continue;
        $q = max(0.001, (float)($ri['qty'] ?? 1));
        $p = (float)$src['price'];
        $c = (float)$src['cost'];
        $priced[] = ['id' => $src['id'], 'price' => $p, 'cost' => $c, 'qty' => $q];
        $sub += round($p * $q, 2);
        $cogs += round($c * $q, 2);
    }
    if ((float)$cfg['free_shipping_threshold'] > 0 && $sub >= (float)$cfg['free_shipping_threshold']) {
        $shipFee = 0.0;
    }
    $res = sfEvaluateCoupon($pdo, $activeTid, $code, $priced, $sub, $cogs, $shipFee, !empty($cfg['min_margin_lock']));
    sfJsonResponse(['success' => true, 'result' => $res, 'subtotal' => round($sub, 2)]);
}

if ($action === 'track_funnel') {
    $sess = preg_replace('/[^A-Za-z0-9\-_]/', '', (string)($jsonBody['session_key'] ?? ''));
    $ev = (string)($jsonBody['event_type'] ?? 'store_view');
    $allowedEv = ['store_view', 'product_view', 'add_to_cart', 'begin_checkout', 'order_placed'];
    if ($sess === '' || !in_array($ev, $allowedEv, true)) {
        sfJsonResponse(['success' => false, 'error' => 'Invalid funnel payload'], 400);
    }
    $itemId = substr(trim((string)($jsonBody['item_id'] ?? '')), 0, 80);
    $cartVal = max(0.0, round((float)($jsonBody['cart_value'] ?? 0), 2));
    $gov = substr(trim((string)($jsonBody['governorate'] ?? '')), 0, 120);
    $pdo->prepare("INSERT INTO store_funnel_events (tenant_id, session_key, event_type, item_id, cart_value_sdg, governorate) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute([$activeTid, $sess, $ev, $itemId ?: null, $cartVal, $gov ?: null]);

    // Capture Abandoned Cart snapshot whenever items are in cart
    if (in_array($ev, ['add_to_cart', 'begin_checkout'], true) && !empty($jsonBody['cart_items']) && is_array($jsonBody['cart_items'])) {
        $cName = substr(trim((string)($jsonBody['customer_name'] ?? '')), 0, 140);
        $cPhone = preg_replace('/[^0-9+]/', '', (string)($jsonBody['customer_phone'] ?? ''));
        $pdo->prepare("INSERT INTO store_abandoned_carts (tenant_id, session_key, customer_name, customer_phone, governorate, items_json, cart_total_sdg, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'abandoned')
            ON DUPLICATE KEY UPDATE
              customer_name = IF(VALUES(customer_name) != '', VALUES(customer_name), customer_name),
              customer_phone = IF(VALUES(customer_phone) != '', VALUES(customer_phone), customer_phone),
              governorate = IF(VALUES(governorate) != '', VALUES(governorate), governorate),
              items_json = VALUES(items_json),
              cart_total_sdg = VALUES(cart_total_sdg),
              status = IF(status = 'recovered', 'recovered', 'abandoned')")
            ->execute([$activeTid, $sess, $cName, $cPhone, $gov, json_encode($jsonBody['cart_items'], JSON_UNESCAPED_UNICODE), $cartVal]);
    }
    sfJsonResponse(['success' => true]);
}

function sfProcessAtomicOrderCreation(PDO $pdo, int $tid, array $body, string $forcedSource = 'online_store', string $actorName = 'العميل'): array {
    $cfg = sfGetOrInitConfig($pdo, $tid);
    $txUuid = preg_replace('/[^A-Za-z0-9\-_]/', '', (string)($body['tx_uuid'] ?? ''));
    if ($txUuid !== '') {
        if ($replay = agCheckIdempotency($pdo, $tid, 'storefront_order', $txUuid)) {
            return $replay;
        }
    }

    $custName = trim((string)($body['customer_name'] ?? ''));
    $custPhone = preg_replace('/[^0-9+]/', '', (string)($body['customer_phone'] ?? ''));
    $custEmail = trim((string)($body['customer_email'] ?? ''));
    $gov = trim((string)($body['governorate'] ?? ''));
    $addr = trim((string)($body['address_detail'] ?? ''));
    $rawItems = is_array($body['items'] ?? null) ? $body['items'] : [];
    $payMethod = in_array($body['pay_method'] ?? '', ['cod', 'bank_transfer', 'card_online'], true) ? (string)$body['pay_method'] : 'cod';
    $bankRef = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($body['bank_ref'] ?? '')));
    $bankKey = substr(preg_replace('/[^a-z0-9_]/', '', strtolower((string)($body['bank_key'] ?? 'bankak'))), 0, 40) ?: 'bankak';
    $couponCode = strtoupper(trim((string)($body['coupon_code'] ?? '')));
    $notes = substr(trim((string)($body['notes'] ?? '')), 0, 480);
    $sessKey = preg_replace('/[^A-Za-z0-9\-_]/', '', (string)($body['session_key'] ?? ''));

    if ($custName === '' || strlen(preg_replace('/\D/', '', $custPhone)) < 7) {
        return ['success' => false, 'code' => 422, 'error' => 'يرجى إدخال اسم العميل ورقم الهاتف/الواتساب الصحيح'];
    }
    if (empty($rawItems)) {
        return ['success' => false, 'code' => 422, 'error' => 'سلة الطلب فارغة'];
    }

    // Resolve shipping fee from zone (server-side authoritative)
    $shippingFee = round(max(0.0, (float)($cfg['flat_shipping_fee'] ?? 0)), 2);
    $zoneCourier = 'local';
    if ($gov !== '') {
        $stZ = $pdo->prepare("SELECT shipping_fee, cod_allowed, courier_provider FROM store_shipping_zones WHERE tenant_id = ? AND zone_name = ? AND is_active = 1 LIMIT 1");
        $stZ->execute([$tid, $gov]);
        if ($zr = $stZ->fetch(PDO::FETCH_ASSOC)) {
            $shippingFee = round((float)$zr['shipping_fee'], 2);
            $zoneCourier = (string)($zr['courier_provider'] ?: 'local');
            if ($payMethod === 'cod' && empty($zr['cod_allowed'])) {
                return ['success' => false, 'code' => 422, 'error' => 'الدفع عند الاستلام غير متاح لمنطقة (' . $gov . ') — يرجى اختيار التحويل البنكي'];
            }
        }
    }
    // Manual orders may override shipping explicitly
    if ($forcedSource !== 'online_store' && isset($body['shipping_override']) && is_numeric($body['shipping_override'])) {
        $shippingFee = round(max(0.0, (float)$body['shipping_override']), 2);
    }

    // Ta'keed Duplicate Guard on Bank Transfers!
    if ($payMethod === 'bank_transfer' && $bankRef !== '') {
        if (strlen($bankRef) < 6) {
            return ['success' => false, 'code' => 422, 'error' => 'درع «تأكيد»: رقم عملية التحويل البنكي يجب ألا يقل عن 6 خانات'];
        }
        $stDup = $pdo->prepare("SELECT branch_name, cashier_name FROM takeed_receipt_meta WHERE tenant_id = ? AND transfer_no = ? AND verify_state != 'duplicate_blocked' LIMIT 1");
        $stDup->execute([$tid, $bankRef]);
        if ($dup = $stDup->fetch(PDO::FETCH_ASSOC)) {
            agSealEvent($pdo, $tid, 'store', 'duplicate_bank_ref_blocked', 'critical', $custName, 'حظر رقم إشعار تحويل مكرر (' . $bankRef . ') في المتجر الأونلاين', 0);
            return ['success' => false, 'code' => 409, 'error' => '🚨 رفض فوري من درع «تأكيد»: رقم التحويل (' . $bankRef . ') مستخدم مسبقاً في [' . $dup['branch_name'] . ']!'];
        }
    }

    // Load items map for ID resolution
    $allItems = sfLoadItems($pdo, $tid, false);
    $itemMap = [];
    foreach ($allItems as $ai) {
        $itemMap[(string)$ai['db_id']] = $ai;
        $itemMap[$ai['id']] = $ai;
    }

    $orderNo = 'ORD-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    $trackToken = bin2hex(random_bytes(10));

    $pricedItems = [];
    $subtotal = 0.0;
    $totalCogs = 0.0;

    try {
        $pdo->beginTransaction();

        foreach ($rawItems as $ri) {
            $key = (string)($ri['db_id'] ?? $ri['id'] ?? '');
            $meta = $itemMap[$key] ?? ($itemMap[(string)($ri['id'] ?? '')] ?? null);
            if (!$meta) {
                throw new RuntimeException('أحد الأصناف في السلة لم يعد متوفراً');
            }
            $qty = round(max(0.001, (float)($ri['qty'] ?? 1)), 3);
            $variant = trim((string)($ri['variant'] ?? ''));

            // Variant price override if defined in catalog
            $unitPrice = (float)$meta['price'];
            if ($variant !== '' && !empty($meta['variants'])) {
                foreach ($meta['variants'] as $vr) {
                    $vk = trim((string)($vr['label'] ?? (($vr['size'] ?? '') . '/' . ($vr['color'] ?? ''))));
                    if (($vk === $variant || (string)($vr['sku'] ?? '') === $variant) && isset($vr['price']) && (float)$vr['price'] > 0) {
                        $unitPrice = (float)$vr['price'];
                        break;
                    }
                }
            }
            $unitCost = (float)$meta['cost'];

            // ATOMIC ROW-LOCKED STOCK RESERVATION (Zero Overselling!)
            $stk = sfApplyStockDeltaLocked($pdo, $tid, (int)$meta['db_id'], -$qty, $variant !== '' ? $variant : null);
            if (empty($stk['ok'])) {
                throw new RuntimeException((string)$stk['error']);
            }

            $lineTotal = round($unitPrice * $qty, 2);
            $lineCogs = round($unitCost * $qty, 2);
            $subtotal += $lineTotal;
            $totalCogs += $lineCogs;
            $pricedItems[] = [
                'db_id' => (int)$meta['db_id'],
                'id' => $meta['id'],
                'name' => $meta['name'],
                'variant' => $variant,
                'unit' => $meta['unit'],
                'image' => $meta['image'],
                'qty' => $qty,
                'price' => round($unitPrice, 2),
                'cost' => round($unitCost, 2),
                'line_total' => $lineTotal
            ];
        }

        // Free shipping threshold check
        if ((float)$cfg['free_shipping_threshold'] > 0 && $subtotal >= (float)$cfg['free_shipping_threshold']) {
            $shippingFee = 0.0;
        }

        // Evaluate Coupon / BOGO (with Atomic Margin Floor!)
        $discount = 0.0;
        $appliedCoupon = null;
        $marginCapped = false;
        if ($couponCode !== '') {
            $cpEval = sfEvaluateCoupon($pdo, $tid, $couponCode, $pricedItems, $subtotal, $totalCogs, $shippingFee, !empty($cfg['min_margin_lock']));
            if (empty($cpEval['valid'])) {
                throw new RuntimeException((string)$cpEval['reason']);
            }
            $discount = (float)$cpEval['discount'];
            $shippingFee = (float)$cpEval['shipping_after'];
            $appliedCoupon = $couponCode;
            $marginCapped = !empty($cpEval['margin_capped']);
            $pdo->prepare("UPDATE store_coupons SET used_count = used_count + 1 WHERE tenant_id = ? AND code = ?")
                ->execute([$tid, $couponCode]);
        }

        // Manual direct discount (also governed by Margin Floor!)
        if ($forcedSource !== 'online_store' && !empty($body['manual_discount'])) {
            $mDisc = round(max(0.0, (float)$body['manual_discount']), 2);
            if (!empty($cfg['min_margin_lock']) && $totalCogs > 0 && ($subtotal - ($discount + $mDisc)) < $totalCogs) {
                throw new RuntimeException('🔒 درع حماية التكلفة: الخصم اليدوي يتجاوز هامش الربح ويهبط بالسعر تحت التكلفة!');
            }
            $discount = round($discount + $mDisc, 2);
        }

        $grandTotal = round(max(0.0, $subtotal - $discount) + $shippingFee, 2);
        // True Net Profit = Merchandise Net Revenue - COGS (Shipping is separate!)
        $netProfit = round(max(0.0, $subtotal - $discount) - $totalCogs, 2);
        $payStatus = ($payMethod === 'bank_transfer') ? ($bankRef !== '' ? 'pending_verify' : 'unpaid') : (($payMethod === 'card_online') ? 'paid' : 'unpaid');
        $sealHash = strtoupper(substr(hash('sha256', $tid . '|' . $orderNo . '|' . $grandTotal . '|' . $custPhone . '|' . microtime(true)), 0, 20));

        $pdo->prepare("INSERT INTO store_orders (
            tenant_id, order_no, tx_uuid, track_token, order_source,
            customer_name, customer_phone, customer_email, governorate, address_detail,
            items_json, subtotal_sdg, discount_sdg, coupon_code, shipping_sdg,
            grand_total_sdg, cogs_sdg, net_profit_sdg, currency, fx_rate,
            pay_method, payment_status, bank_ref, bank_key, order_status,
            courier_provider, stock_reserved, notes, seal_hash
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', ?, 1, ?, ?)")
            ->execute([
                $tid, $orderNo, $txUuid ?: null, $trackToken, $forcedSource,
                $custName, $custPhone, $custEmail ?: null, $gov, $addr,
                json_encode($pricedItems, JSON_UNESCAPED_UNICODE), round($subtotal, 2), round($discount, 2), $appliedCoupon, round($shippingFee, 2),
                $grandTotal, round($totalCogs, 2), $netProfit, (string)$cfg['currency_primary'], (float)$cfg['fx_rate'],
                $payMethod, $payStatus, $bankRef ?: null, $bankKey,
                $zoneCourier, $notes ?: null, $sealHash
            ]);
        $orderId = (int)$pdo->lastInsertId();

        // Register Bank Transfer into Ta'keed Shield automatically
        if ($payMethod === 'bank_transfer' && $bankRef !== '') {
            $bankLbl = $bankKey === 'instapay' ? 'إنستاباي / محفظة' : ($bankKey === 'fawry' ? 'مصرف فيصل (فوري)' : ($bankKey === 'ocash' ? 'أوكاش' : 'بنك الخرطوم (بنكك)'));
            $pdo->prepare("INSERT INTO takeed_receipt_meta (tenant_id, transfer_no, bank_key, bank_label, amount, currency, branch_name, cashier_name, shift_name, capture_mode, verify_state, customer_name, notes) VALUES (?, ?, ?, ?, ?, ?, 'المتجر الأونلاين', 'المتجر الأونلاين', 'أونلاين', 'online_store', 'pending_bank', ?, ?)")
                ->execute([$tid, $bankRef, $bankKey, $bankLbl, $grandTotal, (string)$cfg['currency_primary'], $custName, 'تحويل طلب متجر #' . $orderNo]);
        }

        // Live Mirror into Cashier / Warehouse KDS Queue
        $pdo->prepare("INSERT INTO cashier_kds_orders (tenant_id, invoice_no, order_source, customer_name, customer_phone, items_json, total_sdg, cost_sdg, profit_sdg, pay_method, bank_ref, kds_status, branch_name, cashier_name) VALUES (?, ?, 'online_store', ?, ?, ?, ?, ?, ?, ?, ?, 'catalog_pending', 'المتجر الأونلاين', ?)")
            ->execute([$tid, $orderNo, $custName . ($gov ? ' [' . $gov . ']' : ''), $custPhone, json_encode($pricedItems, JSON_UNESCAPED_UNICODE), $grandTotal, round($totalCogs, 2), $netProfit, $payMethod, $bankRef ?: null, $actorName]);

        // Funnel & Abandoned Cart Recovery closure
        if ($sessKey !== '') {
            $pdo->prepare("INSERT INTO store_funnel_events (tenant_id, session_key, event_type, cart_value_sdg, governorate) VALUES (?, ?, 'order_placed', ?, ?)")
                ->execute([$tid, $sessKey, $grandTotal, $gov ?: null]);
            $pdo->prepare("UPDATE store_abandoned_carts SET status = 'recovered', recovered_order_no = ? WHERE tenant_id = ? AND session_key = ?")
                ->execute([$orderNo, $tid, $sessKey]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['success' => false, 'code' => 422, 'error' => $e->getMessage()];
    }

    // Seal forensic audit chain (outside main stock lock)
    agSealEvent($pdo, $tid, 'store', 'order_created', 'info', $actorName, 'طلب جديد #' . $orderNo . ' (' . $forcedSource . ') — العميل: ' . $custName . ($marginCapped ? ' [حماية هامش]' : ''), $grandTotal);

    $urls = sfBuildStoreUrls($tid, $cfg);
    $trackUrl = $urls['base_url'] . '/store.php?t=' . $tid . '&sig=' . $urls['sig'] . '&track=' . rawurlencode($orderNo) . '&tok=' . rawurlencode($trackToken);

    // Free Automatic WhatsApp Order Confirmation (respecting Dry-Run!)
    $waSent = false;
    if (!empty($cfg['wa_auto_confirm'])) {
        $sym = (string)($cfg['currency_symbol'] ?: 'ج.س');
        $waTxt = "🛍️ *تأكيد طلبك من {$cfg['brand_name']}*\n"
            . "رقم الطلب: *#{$orderNo}*\n"
            . "الاسم: {$custName}\n"
            . "المنتجات: " . count($pricedItems) . " صنف\n"
            . "الشحن ({$gov}): " . number_format($shippingFee, 2) . " {$sym}\n"
            . "💰 الإجمالي: *" . number_format($grandTotal, 2) . " {$sym}*\n"
            . "🔗 رابط التتبع والتأكيد الفوري:\n{$trackUrl}";
        $waSent = sfDispatchCustomerWhatsApp($pdo, $tid, $custPhone, $waTxt);
        if ($waSent) {
            @$pdo->prepare("UPDATE store_orders SET wa_confirm_state = 'sent' WHERE id = ? AND tenant_id = ?")->execute([$orderId, $tid]);
        }
    }

    $resp = [
        'success' => true,
        'order_id' => $orderId,
        'order_no' => $orderNo,
        'track_token' => $trackToken,
        'track_url' => $trackUrl,
        'subtotal' => round($subtotal, 2),
        'discount' => round($discount, 2),
        'shipping' => round($shippingFee, 2),
        'grand_total' => $grandTotal,
        'net_profit' => $netProfit,
        'margin_capped' => $marginCapped,
        'wa_dispatched' => $waSent,
        'seal_hash' => $sealHash
    ];
    if ($txUuid !== '') agSaveIdempotency($pdo, $tid, 'storefront_order', $txUuid, $resp);
    return $resp;
}

if ($action === 'place_order') {
    $res = sfProcessAtomicOrderCreation($pdo, $activeTid, $jsonBody, 'online_store', 'عميل المتجر');
    sfJsonResponse($res, (int)($res['code'] ?? ($res['success'] ? 200 : 422)));
}

if ($action === 'public_track_order') {
    $ordNo = trim((string)($_GET['order_no'] ?? $jsonBody['order_no'] ?? ''));
    $tok = trim((string)($_GET['tok'] ?? $jsonBody['tok'] ?? ''));
    if ($ordNo === '' || $tok === '') sfJsonResponse(['success' => false, 'error' => 'بيانات التتبع غير مكتملة'], 400);
    $st = $pdo->prepare("SELECT order_no, customer_name, governorate, address_detail, items_json, subtotal_sdg, discount_sdg, shipping_sdg, grand_total_sdg, currency, pay_method, payment_status, order_status, wa_confirm_state, courier_provider, tracking_no, courier_status, created_at, updated_at FROM store_orders WHERE tenant_id = ? AND order_no = ? AND track_token = ? LIMIT 1");
    $st->execute([$activeTid, $ordNo, $tok]);
    $ord = $st->fetch(PDO::FETCH_ASSOC);
    if (!$ord) sfJsonResponse(['success' => false, 'error' => 'الطلب غير موجود أو رمز التتبع غير صحيح'], 404);
    $ord['items'] = array_map(static function ($x) { unset($x['cost']); return $x; }, json_decode((string)$ord['items_json'], true) ?: []);
    unset($ord['items_json']);
    $cfg = sfGetOrInitConfig($pdo, $activeTid);
    sfJsonResponse(['success' => true, 'brand_name' => $cfg['brand_name'], 'currency_symbol' => $cfg['currency_symbol'], 'whatsapp_phone' => $cfg['whatsapp_phone'], 'order' => $ord]);
}

if ($action === 'public_customer_confirm') {
    $ordNo = trim((string)($jsonBody['order_no'] ?? ''));
    $tok = trim((string)($jsonBody['tok'] ?? ''));
    $decision = ($jsonBody['decision'] ?? 'confirm') === 'cancel' ? 'customer_cancelled' : 'customer_confirmed';
    $st = $pdo->prepare("SELECT id, order_status, locked_after_ship FROM store_orders WHERE tenant_id = ? AND order_no = ? AND track_token = ? LIMIT 1");
    $st->execute([$activeTid, $ordNo, $tok]);
    $ord = $st->fetch(PDO::FETCH_ASSOC);
    if (!$ord) sfJsonResponse(['success' => false, 'error' => 'الطلب غير موجود'], 404);
    if (!empty($ord['locked_after_ship'])) sfJsonResponse(['success' => false, 'error' => 'الطلب خرج للشحن بالفعل — تواصل مع خدمة العملاء'], 409);
    $newStatus = ($decision === 'customer_confirmed' && $ord['order_status'] === 'new') ? 'confirmed' : $ord['order_status'];
    $pdo->prepare("UPDATE store_orders SET wa_confirm_state = ?, order_status = ? WHERE id = ? AND tenant_id = ?")
        ->execute([$decision, $newStatus, (int)$ord['id'], $activeTid]);
    sfJsonResponse(['success' => true, 'wa_confirm_state' => $decision, 'order_status' => $newStatus]);
}

if ($action === 'submit_review') {
    $cfg = sfGetOrInitConfig($pdo, $activeTid);
    if (empty($cfg['allow_reviews'])) sfJsonResponse(['success' => false, 'error' => 'التقييمات معطّلة حالياً'], 403);
    $itemId = substr(trim((string)($jsonBody['item_id'] ?? '')), 0, 80);
    $cName = substr(trim((string)($jsonBody['customer_name'] ?? '')), 0, 120);
    $cPhone = preg_replace('/[^0-9+]/', '', (string)($jsonBody['customer_phone'] ?? ''));
    $ordNo = substr(trim((string)($jsonBody['order_no'] ?? '')), 0, 60);
    $rating = max(1, min(5, (int)($jsonBody['rating'] ?? 5)));
    $comment = substr(trim((string)($jsonBody['comment'] ?? '')), 0, 580);
    if ($itemId === '' || $cName === '') sfJsonResponse(['success' => false, 'error' => 'أدخل الاسم والمنتج للتقييم'], 422);
    $verified = 0;
    if ($ordNo !== '' || $cPhone !== '') {
        $stV = $pdo->prepare("SELECT id FROM store_orders WHERE tenant_id = ? AND order_status IN ('delivered','shipped','confirmed') AND (order_no = ? OR (customer_phone != '' AND customer_phone = ?)) LIMIT 1");
        $stV->execute([$activeTid, $ordNo, $cPhone]);
        if ($stV->fetchColumn()) $verified = 1;
    }
    $pdo->prepare("INSERT INTO store_reviews (tenant_id, item_id, order_no, customer_name, customer_phone, rating, comment, verified_purchase, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'approved')")
        ->execute([$activeTid, $itemId, $ordNo ?: null, $cName, $cPhone ?: null, $rating, $comment, $verified]);
    sfJsonResponse(['success' => true, 'verified_purchase' => $verified]);
}

// ═════════════════════════════════════════════════════════════════════════════
// 5. MERCHANT COMMAND CENTER ENDPOINTS (Authenticated + Governed)
// ═════════════════════════════════════════════════════════════════════════════

if ($action === 'save_config') {
    $cur = sfGetOrInitConfig($pdo, $activeTid);
    $brand = substr(trim((string)($jsonBody['brand_name'] ?? $cur['brand_name'])), 0, 160) ?: $cur['brand_name'];
    $slug = sfSanitizeSlug((string)($jsonBody['slug'] ?? $cur['slug']), $activeTid);
    // Ensure slug uniqueness across tenants
    $stChk = $pdo->prepare("SELECT tenant_id FROM store_configs WHERE slug = ? AND tenant_id != ? LIMIT 1");
    $stChk->execute([$slug, $activeTid]);
    if ($stChk->fetchColumn()) {
        sfJsonResponse(['success' => false, 'error' => 'الرابط المختصر (' . $slug . ') محجوز لمتجر آخر — اختر اسماً آخر'], 409);
    }
    $mode = in_array($jsonBody['store_mode'] ?? '', ['integrated_erp', 'standalone_brand'], true) ? (string)$jsonBody['store_mode'] : (string)$cur['store_mode'];
    $erpMirror = isset($jsonBody['erp_accounting_mirror']) ? (int)!empty($jsonBody['erp_accounting_mirror']) : ($mode === 'integrated_erp' ? 1 : (int)$cur['erp_accounting_mirror']);
    $banks = isset($jsonBody['bank_accounts']) && is_array($jsonBody['bank_accounts']) ? $jsonBody['bank_accounts'] : $cur['bank_accounts'];

    $pdo->prepare("UPDATE store_configs SET
        brand_name = ?, slug = ?, custom_domain = ?, store_mode = ?, erp_accounting_mirror = ?,
        logo_url = ?, primary_color = ?, accent_color = ?, theme_preset = ?,
        announcement_bar = ?, hero_title = ?, hero_subtitle = ?, hero_cta = ?,
        whatsapp_phone = ?, wa_auto_confirm = ?, currency_primary = ?, currency_symbol = ?,
        currency_secondary = ?, fx_rate = ?, default_lang = ?,
        allow_cod = ?, allow_bank_transfer = ?, allow_card_gateway = ?, card_gateway_name = ?,
        bank_accounts_json = ?, free_shipping_threshold = ?, flat_shipping_fee = ?,
        min_margin_lock = ?, allow_reviews = ?, is_published = ?
        WHERE tenant_id = ?")
        ->execute([
            $brand, $slug, substr(trim((string)($jsonBody['custom_domain'] ?? $cur['custom_domain'] ?? '')), 0, 180) ?: null,
            $mode, $erpMirror,
            substr(trim((string)($jsonBody['logo_url'] ?? $cur['logo_url'] ?? '')), 0, 400) ?: null,
            substr(trim((string)($jsonBody['primary_color'] ?? $cur['primary_color'])), 0, 24),
            substr(trim((string)($jsonBody['accent_color'] ?? $cur['accent_color'])), 0, 24),
            substr(trim((string)($jsonBody['theme_preset'] ?? $cur['theme_preset'])), 0, 32),
            substr(trim((string)($jsonBody['announcement_bar'] ?? $cur['announcement_bar'])), 0, 255),
            substr(trim((string)($jsonBody['hero_title'] ?? $cur['hero_title'])), 0, 200),
            substr(trim((string)($jsonBody['hero_subtitle'] ?? $cur['hero_subtitle'])), 0, 320),
            substr(trim((string)($jsonBody['hero_cta'] ?? $cur['hero_cta'])), 0, 80) ?: 'تسوق الآن',
            preg_replace('/[^0-9+]/', '', (string)($jsonBody['whatsapp_phone'] ?? $cur['whatsapp_phone'])),
            isset($jsonBody['wa_auto_confirm']) ? (int)!empty($jsonBody['wa_auto_confirm']) : (int)$cur['wa_auto_confirm'],
            strtoupper(substr(trim((string)($jsonBody['currency_primary'] ?? $cur['currency_primary'])), 0, 16)) ?: 'SDG',
            substr(trim((string)($jsonBody['currency_symbol'] ?? $cur['currency_symbol'])), 0, 16) ?: 'ج.س',
            strtoupper(substr(trim((string)($jsonBody['currency_secondary'] ?? $cur['currency_secondary'])), 0, 16)) ?: 'USD',
            max(1.0, (float)($jsonBody['fx_rate'] ?? $cur['fx_rate'])),
            in_array($jsonBody['default_lang'] ?? '', ['ar', 'en'], true) ? (string)$jsonBody['default_lang'] : (string)$cur['default_lang'],
            isset($jsonBody['allow_cod']) ? (int)!empty($jsonBody['allow_cod']) : (int)$cur['allow_cod'],
            isset($jsonBody['allow_bank_transfer']) ? (int)!empty($jsonBody['allow_bank_transfer']) : (int)$cur['allow_bank_transfer'],
            isset($jsonBody['allow_card_gateway']) ? (int)!empty($jsonBody['allow_card_gateway']) : (int)$cur['allow_card_gateway'],
            substr(trim((string)($jsonBody['card_gateway_name'] ?? $cur['card_gateway_name'] ?? '')), 0, 80) ?: null,
            json_encode($banks, JSON_UNESCAPED_UNICODE),
            max(0.0, round((float)($jsonBody['free_shipping_threshold'] ?? $cur['free_shipping_threshold']), 2)),
            max(0.0, round((float)($jsonBody['flat_shipping_fee'] ?? $cur['flat_shipping_fee']), 2)),
            isset($jsonBody['min_margin_lock']) ? (int)!empty($jsonBody['min_margin_lock']) : (int)$cur['min_margin_lock'],
            isset($jsonBody['allow_reviews']) ? (int)!empty($jsonBody['allow_reviews']) : (int)$cur['allow_reviews'],
            isset($jsonBody['is_published']) ? (int)!empty($jsonBody['is_published']) : (int)$cur['is_published'],
            $activeTid
        ]);

    $fresh = sfGetOrInitConfig($pdo, $activeTid);
    agSealEvent($pdo, $activeTid, 'store', 'config_updated', 'info', 'مدير المتجر', 'تحديث إعدادات المتجر (' . $brand . ' / وضع: ' . $mode . ')', 0);
    sfJsonResponse(['success' => true, 'config' => $fresh, 'urls' => sfBuildStoreUrls($activeTid, $fresh)]);
}

if ($action === 'upload_product_photo') {
    $dataUrl = (string)($jsonBody['image_data'] ?? '');
    if (!preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/s', $dataUrl, $m)) {
        sfJsonResponse(['success' => false, 'error' => 'صيغة الصورة غير مدعومة (PNG/JPG/WebP فقط)'], 422);
    }
    $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
    $bin = base64_decode($m[2], true);
    if ($bin === false || strlen($bin) < 64 || strlen($bin) > 4 * 1024 * 1024) {
        sfJsonResponse(['success' => false, 'error' => 'حجم الصورة يجب ألا يتجاوز 4 ميجابايت'], 422);
    }
    $relDir = 'uploads/store_media/t_' . $activeTid;
    $absDir = dirname(__DIR__) . '/' . $relDir;
    if (!is_dir($absDir)) @mkdir($absDir, 0775, true);
    $fname = 'prod_' . date('ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (@file_put_contents($absDir . '/' . $fname, $bin) === false) {
        sfJsonResponse(['success' => false, 'error' => 'تعذر حفظ الصورة على القرص'], 500);
    }
    sfJsonResponse(['success' => true, 'image_url' => $relDir . '/' . $fname]);
}

if ($action === 'save_product') {
    $dbId = (int)($jsonBody['db_id'] ?? 0);
    $name = trim((string)($jsonBody['name'] ?? ''));
    $price = round(max(0.0, (float)($jsonBody['price'] ?? 0)), 2);
    $comparePrice = round(max(0.0, (float)($jsonBody['compare_price'] ?? 0)), 2);
    $cost = round(max(0.0, (float)($jsonBody['cost'] ?? 0)), 2);
    $stock = round(max(0.0, (float)($jsonBody['stock'] ?? 0)), 3);
    $cat = trim((string)($jsonBody['category'] ?? 'عام')) ?: 'عام';
    $unit = trim((string)($jsonBody['unit'] ?? 'قطعة')) ?: 'قطعة';
    $barcode = trim((string)($jsonBody['barcode'] ?? ''));
    $desc = substr(trim((string)($jsonBody['description'] ?? '')), 0, 1200);
    $img = substr(trim((string)($jsonBody['image'] ?? '')), 0, 500);
    $published = !array_key_exists('published', $jsonBody) || !empty($jsonBody['published']);
    $featured = !empty($jsonBody['featured']);
    $lowAlert = max(0.0, (float)($jsonBody['low_stock_alert'] ?? 5));
    $variants = [];
    if (!empty($jsonBody['variants']) && is_array($jsonBody['variants'])) {
        foreach ($jsonBody['variants'] as $v) {
            if (!is_array($v)) continue;
            $sz = trim((string)($v['size'] ?? ''));
            $cl = trim((string)($v['color'] ?? ''));
            $lbl = trim((string)($v['label'] ?? trim($sz . ($sz && $cl ? ' / ' : '') . $cl)));
            if ($lbl === '') continue;
            $variants[] = [
                'label' => $lbl,
                'size' => $sz,
                'color' => $cl,
                'sku' => trim((string)($v['sku'] ?? '')),
                'price' => round(max(0.0, (float)($v['price'] ?? $price)), 2),
                'stock' => round(max(0.0, (float)($v['stock'] ?? 0)), 3)
            ];
        }
        // If variants carry stock and main stock wasn't manually higher, align total stock
        if (!empty($variants) && isset($jsonBody['sync_stock_from_variants']) && !empty($jsonBody['sync_stock_from_variants'])) {
            $stock = 0.0;
            foreach ($variants as $vv) $stock += (float)$vv['stock'];
        }
    }

    if ($name === '') sfJsonResponse(['success' => false, 'error' => 'أدخل اسم المنتج'], 422);

    if ($dbId > 0) {
        $st = $pdo->prepare("SELECT data FROM items WHERE id = ? AND tenant_id = ? LIMIT 1");
        $st->execute([$dbId, $activeTid]);
        $raw = $st->fetchColumn();
        if (!$raw) sfJsonResponse(['success' => false, 'error' => 'المنتج غير موجود'], 404);
        $d = json_decode((string)$raw, true) ?: [];
        $d['name'] = $name; $d['price'] = $price; $d['sellPrice'] = $price;
        $d['compareAtPrice'] = $comparePrice; $d['costPrice'] = $cost; $d['avgCost'] = $cost;
        $d['quantity'] = $stock; $d['category'] = $cat; $d['unit'] = $unit; $d['barcode'] = $barcode;
        $d['storeDescription'] = $desc; $d['image'] = $img; $d['variants'] = $variants;
        $d['storePublished'] = $published; $d['storeFeatured'] = $featured; $d['lowStockAlert'] = $lowAlert;
        $pdo->prepare("UPDATE items SET data = ? WHERE id = ? AND tenant_id = ?")
            ->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $dbId, $activeTid]);
    } else {
        $fid = 'ITEM-' . round(microtime(true) * 1000) . '-' . mt_rand(10, 99);
        $d = [
            'id' => $fid, 'name' => $name, 'unit' => $unit, 'baseUnit' => $unit,
            'price' => $price, 'sellPrice' => $price, 'compareAtPrice' => $comparePrice,
            'costPrice' => $cost, 'avgCost' => $cost, 'quantity' => $stock,
            'category' => $cat, 'barcode' => $barcode, 'storeDescription' => $desc,
            'image' => $img, 'variants' => $variants, 'storePublished' => $published,
            'storeFeatured' => $featured, 'lowStockAlert' => $lowAlert,
            'status' => 'active', 'deleted' => false,
            'unitsArray' => [['name' => $unit, 'factor' => 1, 'price' => $price]]
        ];
        $pdo->prepare("INSERT INTO items (tenant_id, data) VALUES (?, ?)")
            ->execute([$activeTid, json_encode($d, JSON_UNESCAPED_UNICODE)]);
        $dbId = (int)$pdo->lastInsertId();
    }
    sfJsonResponse(['success' => true, 'db_id' => $dbId, 'items' => sfLoadItems($pdo, $activeTid, false)]);
}

if ($action === 'create_manual_order') {
    $src = in_array($jsonBody['order_source'] ?? '', ['whatsapp_manual', 'instagram_manual', 'facebook_manual', 'phone_manual'], true)
        ? (string)$jsonBody['order_source'] : 'whatsapp_manual';
    $staff = trim((string)($jsonBody['staff_name'] ?? 'موظف الطلبات')) ?: 'موظف الطلبات';
    $res = sfProcessAtomicOrderCreation($pdo, $activeTid, $jsonBody, $src, $staff);
    sfJsonResponse($res, (int)($res['code'] ?? ($res['success'] ? 200 : 422)));
}

if ($action === 'edit_order') {
    $orderId = (int)($jsonBody['order_id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM store_orders WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$orderId, $activeTid]);
    $ord = $st->fetch(PDO::FETCH_ASSOC);
    if (!$ord) sfJsonResponse(['success' => false, 'error' => 'الطلب غير موجود'], 404);
    if (!empty($ord['locked_after_ship']) || in_array($ord['order_status'], ['shipped', 'delivered'], true)) {
        agSealEvent($pdo, $activeTid, 'store', 'post_ship_edit_blocked', 'warn', 'مستخدم', 'محاولة تعديل طلب مشحون #' . $ord['order_no'] . ' — تم الحظر ذرياً', (float)$ord['grand_total_sdg']);
        sfJsonResponse(['success' => false, 'locked' => true, 'error' => '🔒 الطلب اتشحن خلاص — التعديل مسموح قبل الشحن فقط لحماية بوليصة الشحن والحسابات!'], 409);
    }
    $cName = trim((string)($jsonBody['customer_name'] ?? $ord['customer_name'])) ?: $ord['customer_name'];
    $cPhone = preg_replace('/[^0-9+]/', '', (string)($jsonBody['customer_phone'] ?? $ord['customer_phone'])) ?: $ord['customer_phone'];
    $gov = trim((string)($jsonBody['governorate'] ?? $ord['governorate']));
    $addr = trim((string)($jsonBody['address_detail'] ?? $ord['address_detail']));
    $notes = substr(trim((string)($jsonBody['notes'] ?? $ord['notes'] ?? '')), 0, 480);
    $ship = isset($jsonBody['shipping_sdg']) ? round(max(0.0, (float)$jsonBody['shipping_sdg']), 2) : (float)$ord['shipping_sdg'];
    $grand = round(max(0.0, (float)$ord['subtotal_sdg'] - (float)$ord['discount_sdg']) + $ship, 2);
    $pdo->prepare("UPDATE store_orders SET customer_name = ?, customer_phone = ?, governorate = ?, address_detail = ?, shipping_sdg = ?, grand_total_sdg = ?, notes = ? WHERE id = ? AND tenant_id = ?")
        ->execute([$cName, $cPhone, $gov, $addr, $ship, $grand, $notes ?: null, $orderId, $activeTid]);
    sfJsonResponse(['success' => true, 'grand_total_sdg' => $grand]);
}

if ($action === 'transition_order') {
    $orderId = (int)($jsonBody['order_id'] ?? 0);
    $target = (string)($jsonBody['target_status'] ?? '');
    $actor = trim((string)($jsonBody['actor_name'] ?? 'مدير المتجر')) ?: 'مدير المتجر';
    $validStatuses = ['confirmed', 'preparing', 'shipped', 'delivered', 'cancelled', 'returned'];
    if ($orderId <= 0 || !in_array($target, $validStatuses, true)) {
        sfJsonResponse(['success' => false, 'error' => 'حالة الطلب المستهدفة غير صالحة'], 422);
    }

    $cfg = sfGetOrInitConfig($pdo, $activeTid);
    $erpRes = null;
    $revJv = null;

    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT * FROM store_orders WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
        $st->execute([$orderId, $activeTid]);
        $ord = $st->fetch(PDO::FETCH_ASSOC);
        if (!$ord) throw new RuntimeException('الطلب غير موجود');
        $curSt = (string)$ord['order_status'];

        // Prevent re-cancelling or re-returning an already cancelled/returned order (protects against double restock!)
        if (in_array($curSt, ['cancelled', 'returned'], true)) {
            throw new RuntimeException('الطلب بالفعل في حالة (' . $curSt . ') وتمت تسويته مسبقاً');
        }
        // Require Manager PIN if returning an already delivered order (when PIN configured)
        if ($target === 'returned' && $curSt === 'delivered') {
            $pinRes = agVerifyManagerPin($pdo, $activeTid, (string)($jsonBody['manager_pin'] ?? ''));
            if (!empty($pinRes['configured']) && empty($pinRes['valid'])) {
                $pdo->rollBack();
                sfJsonResponse(['success' => false, 'requires_manager_pin' => true, 'error' => '🔐 إرجاع طلب تم تسليمه يتطلب رمز المدير السري المعتمد!'], 403);
            }
        }

        $courier = trim((string)($jsonBody['courier_provider'] ?? $ord['courier_provider'] ?? 'local'));
        $trackNo = trim((string)($jsonBody['tracking_no'] ?? $ord['tracking_no'] ?? ''));
        $courierSt = trim((string)($jsonBody['courier_status'] ?? $ord['courier_status'] ?? ''));
        $lockedAfterShip = (int)$ord['locked_after_ship'];
        $payStatus = (string)$ord['payment_status'];
        $waState = (string)$ord['wa_confirm_state'];
        $stockReserved = (int)$ord['stock_reserved'];
        $erpInvNo = $ord['erp_invoice_no'];
        $erpJvNo = $ord['erp_jv_no'];

        if ($target === 'confirmed') {
            $waState = 'customer_confirmed';
            $pdo->prepare("UPDATE cashier_kds_orders SET kds_status = 'preparing' WHERE tenant_id = ? AND invoice_no = ?")
                ->execute([$activeTid, $ord['order_no']]);
        } elseif ($target === 'preparing') {
            $pdo->prepare("UPDATE cashier_kds_orders SET kds_status = 'preparing' WHERE tenant_id = ? AND invoice_no = ?")
                ->execute([$activeTid, $ord['order_no']]);
        } elseif ($target === 'shipped') {
            $lockedAfterShip = 1;
            if ($trackNo === '') $trackNo = strtoupper(substr($courier, 0, 3)) . '-' . date('ymd') . '-' . mt_rand(10000, 99999);
            if ($courierSt === '') $courierSt = 'في الطريق للعميل';
            if ($ord['pay_method'] === 'cod' && $payStatus === 'unpaid') $payStatus = 'cod_with_courier';
            $pdo->prepare("UPDATE cashier_kds_orders SET kds_status = 'ready' WHERE tenant_id = ? AND invoice_no = ?")
                ->execute([$activeTid, $ord['order_no']]);
        } elseif ($target === 'delivered') {
            $lockedAfterShip = 1;
            $courierSt = 'تم التسليم للعميل';
            if ($ord['pay_method'] === 'cod' && $payStatus !== 'cod_settled') $payStatus = 'cod_with_courier';
            elseif ($ord['pay_method'] !== 'cod') $payStatus = 'paid';
            $pdo->prepare("UPDATE cashier_kds_orders SET kds_status = 'handed_over' WHERE tenant_id = ? AND invoice_no = ?")
                ->execute([$activeTid, $ord['order_no']]);
            // ATOMIC ERP DOUBLE-ENTRY ACCOUNTING MIRROR
            if (!empty($cfg['erp_accounting_mirror']) && empty($erpInvNo)) {
                $ordForPost = $ord;
                $ordForPost['courier_provider'] = $courier;
                $erpRes = sfPostOrderToErpAccounting($pdo, $activeTid, $ordForPost, $cfg);
                $erpInvNo = $erpRes['invoice_no'];
                $erpJvNo = $erpRes['jv_no'];
            }
        } elseif ($target === 'cancelled' || $target === 'returned') {
            // ATOMIC RESTOCK: return reserved stock to `items`
            if ($stockReserved === 1) {
                $itemsArr = json_decode((string)$ord['items_json'], true) ?: [];
                foreach ($itemsArr as $it) {
                    if (!empty($it['db_id'])) {
                        sfApplyStockDeltaLocked($pdo, $activeTid, (int)$it['db_id'], abs((float)($it['qty'] ?? 1)), !empty($it['variant']) ? (string)$it['variant'] : null);
                    }
                }
                $stockReserved = 0;
            }
            if (!empty($cfg['erp_accounting_mirror']) && !empty($ord['erp_jv_no'])) {
                $revJv = sfPostReturnReversalToErp($pdo, $activeTid, $ord, $cfg);
            }
            $payStatus = ($payStatus === 'paid' || $payStatus === 'cod_settled') ? 'refunded' : 'unpaid';
            $courierSt = ($target === 'returned') ? 'مرتجع للمستودع' : 'ملغي';
            $pdo->prepare("UPDATE cashier_kds_orders SET kds_status = 'handed_over' WHERE tenant_id = ? AND invoice_no = ?")
                ->execute([$activeTid, $ord['order_no']]);
        }

        $pdo->prepare("UPDATE store_orders SET order_status = ?, locked_after_ship = ?, payment_status = ?, wa_confirm_state = ?, courier_provider = ?, tracking_no = ?, courier_status = ?, stock_reserved = ?, erp_invoice_no = ?, erp_jv_no = ? WHERE id = ? AND tenant_id = ?")
            ->execute([$target, $lockedAfterShip, $payStatus, $waState, $courier ?: null, $trackNo ?: null, $courierSt ?: null, $stockReserved, $erpInvNo, $erpJvNo, $orderId, $activeTid]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        sfJsonResponse(['success' => false, 'error' => $e->getMessage()], 422);
    }

    $sev = in_array($target, ['cancelled', 'returned'], true) ? 'warn' : 'info';
    agSealEvent($pdo, $activeTid, 'store', 'order_' . $target, $sev, $actor, 'تغيير حالة الطلب #' . $ord['order_no'] . ' إلى [' . $target . ']' . ($erpJvNo ? ' (قيد ' . $erpJvNo . ')' : ''), (float)$ord['grand_total_sdg']);

    // Notify customer on shipment via WhatsApp (Dry-Run safe)
    if ($target === 'shipped' && !empty($cfg['wa_auto_confirm'])) {
        $urls = sfBuildStoreUrls($activeTid, $cfg);
        $tUrl = $urls['base_url'] . '/store.php?t=' . $activeTid . '&sig=' . $urls['sig'] . '&track=' . rawurlencode($ord['order_no']) . '&tok=' . rawurlencode($ord['track_token']);
        sfDispatchCustomerWhatsApp($pdo, $activeTid, (string)$ord['customer_phone'], "🚚 *تم شحن طلبك #{$ord['order_no']} من {$cfg['brand_name']}*\nشركة الشحن: {$courier}\nرقم التتبع: `{$trackNo}`\nتتبع طلبك لحظياً: {$tUrl}");
    }

    sfJsonResponse([
        'success' => true,
        'order_status' => $target,
        'locked_after_ship' => $lockedAfterShip,
        'payment_status' => $payStatus,
        'tracking_no' => $trackNo,
        'erp_invoice_no' => $erpInvNo,
        'erp_jv_no' => $erpJvNo,
        'reversal_jv_no' => $revJv,
        'erp_accounting' => $erpRes
    ]);
}

if ($action === 'settle_cod') {
    $orderId = (int)($jsonBody['order_id'] ?? 0);
    $destAcc = trim((string)($jsonBody['dest_account'] ?? 'safe-001')) ?: 'safe-001';
    $actor = trim((string)($jsonBody['actor_name'] ?? 'أمين الخزينة')) ?: 'أمين الخزينة';
    $cfg = sfGetOrInitConfig($pdo, $activeTid);

    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT * FROM store_orders WHERE id = ? AND tenant_id = ? LIMIT 1 FOR UPDATE");
        $st->execute([$orderId, $activeTid]);
        $ord = $st->fetch(PDO::FETCH_ASSOC);
        if (!$ord) throw new RuntimeException('الطلب غير موجود');
        if ($ord['pay_method'] !== 'cod') throw new RuntimeException('هذا الطلب ليس دفعاً عند الاستلام (COD)');
        if ($ord['payment_status'] === 'cod_settled') throw new RuntimeException('تم توريد تحصيل هذا الطلب للخزينة مسبقاً');
        if ($ord['order_status'] !== 'delivered') throw new RuntimeException('يجب تسليم الطلب للعميل أولاً قبل توريد تحصيل الـ COD');

        $amt = round((float)$ord['grand_total_sdg'], 2);
        $settleJvNo = 'JV-COD-' . $ord['order_no'];
        if (!empty($cfg['erp_accounting_mirror'])) {
            $entries = [
                ['accountId' => $destAcc, 'accountName' => $destAcc === 'bank-001' ? 'البنك الرئيسي' : 'الخزينة الرئيسية', 'debit' => $amt, 'credit' => 0.0, 'debitLocal' => $amt, 'creditLocal' => 0.0, 'description' => 'توريد تحصيل COD طلب #' . $ord['order_no']],
                ['accountId' => 'exp-courier-cod', 'accountName' => 'تسوية ذمة شركة الشحن COD', 'debit' => 0.0, 'credit' => $amt, 'debitLocal' => 0.0, 'creditLocal' => $amt, 'description' => 'إقفال عهدة تحصيل #' . $ord['order_no']]
            ];
            $chk = agVerifyDoubleEntryStrict($entries, 0.005);
            if (!$chk['balanced']) throw new RuntimeException('فشل توازن قيد توريد COD');
            sfInsertErpDoc($pdo, 'journal_vouchers', $activeTid, 'voucher_no', $settleJvNo, [
                'id' => $settleJvNo, 'voucherNo' => $settleJvNo, 'date' => date('Y-m-d'), 'time' => date('H:i'),
                'source' => 'atomic_storefront_cod_2027', 'storeOrderNo' => $ord['order_no'],
                'currency' => (string)$ord['currency'], 'exchangeRate' => max(1.0, (float)$ord['fx_rate']),
                'totalDebit' => $chk['debit'], 'totalCredit' => $chk['credit'], 'entries' => $entries,
                'notes' => 'توريد نقدية تحصيل COD من ' . ($ord['courier_provider'] ?: 'المندوب') . ' للطلب #' . $ord['order_no'],
                'isPosted' => true, 'deleted' => false
            ]);
        }
        $pdo->prepare("UPDATE store_orders SET payment_status = 'cod_settled', cod_settled_jv_no = ? WHERE id = ? AND tenant_id = ?")
            ->execute([$settleJvNo, $orderId, $activeTid]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        sfJsonResponse(['success' => false, 'error' => $e->getMessage()], 422);
    }

    agSealEvent($pdo, $activeTid, 'store', 'cod_settled', 'info', $actor, 'توريد تحصيل COD للطلب #' . $ord['order_no'] . ' بقيد ' . $settleJvNo, (float)$ord['grand_total_sdg']);
    sfJsonResponse(['success' => true, 'payment_status' => 'cod_settled', 'cod_settled_jv_no' => $settleJvNo]);
}

if ($action === 'verify_bank_payment') {
    $orderId = (int)($jsonBody['order_id'] ?? 0);
    $st = $pdo->prepare("SELECT id, order_no, bank_ref, grand_total_sdg FROM store_orders WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$orderId, $activeTid]);
    $ord = $st->fetch(PDO::FETCH_ASSOC);
    if (!$ord) sfJsonResponse(['success' => false, 'error' => 'الطلب غير موجود'], 404);
    $pdo->prepare("UPDATE store_orders SET payment_status = 'paid', takeed_verified = 1 WHERE id = ? AND tenant_id = ?")->execute([$orderId, $activeTid]);
    if (!empty($ord['bank_ref'])) {
        @$pdo->prepare("UPDATE takeed_receipt_meta SET verify_state = 'matched_verified' WHERE tenant_id = ? AND transfer_no = ?")->execute([$activeTid, $ord['bank_ref']]);
    }
    agSealEvent($pdo, $activeTid, 'store', 'bank_verified', 'info', 'المراجع المالي', 'توثيق تحويل بنكي عبر تأكيد للطلب #' . $ord['order_no'] . ' (' . $ord['bank_ref'] . ')', (float)$ord['grand_total_sdg']);
    sfJsonResponse(['success' => true, 'payment_status' => 'paid', 'takeed_verified' => 1]);
}

if ($action === 'save_zone') {
    $id = (int)($jsonBody['id'] ?? 0);
    $name = substr(trim((string)($jsonBody['zone_name'] ?? '')), 0, 120);
    $fee = round(max(0.0, (float)($jsonBody['shipping_fee'] ?? 0)), 2);
    $eta = substr(trim((string)($jsonBody['eta_days'] ?? '1-3 أيام')), 0, 40) ?: '1-3 أيام';
    $cod = !array_key_exists('cod_allowed', $jsonBody) || !empty($jsonBody['cod_allowed']) ? 1 : 0;
    $prov = substr(trim((string)($jsonBody['courier_provider'] ?? 'local')), 0, 40) ?: 'local';
    if ($name === '') sfJsonResponse(['success' => false, 'error' => 'أدخل اسم المحافظة أو المنطقة'], 422);
    if ($id > 0) {
        $pdo->prepare("UPDATE store_shipping_zones SET zone_name = ?, shipping_fee = ?, eta_days = ?, cod_allowed = ?, courier_provider = ? WHERE id = ? AND tenant_id = ?")
            ->execute([$name, $fee, $eta, $cod, $prov, $id, $activeTid]);
    } else {
        $pdo->prepare("INSERT INTO store_shipping_zones (tenant_id, zone_name, shipping_fee, eta_days, cod_allowed, courier_provider) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $name, $fee, $eta, $cod, $prov]);
        $id = (int)$pdo->lastInsertId();
    }
    sfJsonResponse(['success' => true, 'id' => $id]);
}

if ($action === 'delete_zone') {
    $id = (int)($jsonBody['id'] ?? 0);
    $pdo->prepare("DELETE FROM store_shipping_zones WHERE id = ? AND tenant_id = ?")->execute([$id, $activeTid]);
    sfJsonResponse(['success' => true]);
}

if ($action === 'save_coupon') {
    $code = strtoupper(preg_replace('/[^A-Za-z0-9_\-]/', '', (string)($jsonBody['code'] ?? '')));
    $type = in_array($jsonBody['coupon_type'] ?? '', ['pct', 'fixed', 'free_ship', 'bogo_2_1'], true) ? (string)$jsonBody['coupon_type'] : 'pct';
    $val = round(max(0.0, (float)($jsonBody['discount_value'] ?? 0)), 2);
    $minOrd = round(max(0.0, (float)($jsonBody['min_order_sdg'] ?? 0)), 2);
    $maxDisc = round(max(0.0, (float)($jsonBody['max_discount_sdg'] ?? 0)), 2);
    $limit = max(0, (int)($jsonBody['usage_limit'] ?? 0));
    $exp = trim((string)($jsonBody['expires_at'] ?? '')) ?: null;
    if (strlen($code) < 2) sfJsonResponse(['success' => false, 'error' => 'أدخل كود الكوبون (حرفين أو أكثر بالإنجليزية/أرقام)'], 422);
    $pdo->prepare("INSERT INTO store_coupons (tenant_id, code, coupon_type, discount_value, min_order_sdg, max_discount_sdg, usage_limit, expires_at, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
        ON DUPLICATE KEY UPDATE coupon_type = VALUES(coupon_type), discount_value = VALUES(discount_value), min_order_sdg = VALUES(min_order_sdg), max_discount_sdg = VALUES(max_discount_sdg), usage_limit = VALUES(usage_limit), expires_at = VALUES(expires_at), is_active = 1")
        ->execute([$activeTid, $code, $type, $val, $minOrd, $maxDisc, $limit, $exp]);
    sfJsonResponse(['success' => true, 'code' => $code]);
}

if ($action === 'toggle_coupon') {
    $id = (int)($jsonBody['id'] ?? 0);
    $pdo->prepare("UPDATE store_coupons SET is_active = IF(is_active = 1, 0, 1) WHERE id = ? AND tenant_id = ?")->execute([$id, $activeTid]);
    sfJsonResponse(['success' => true]);
}

if ($action === 'moderate_review') {
    $id = (int)($jsonBody['id'] ?? 0);
    $stVal = in_array($jsonBody['status'] ?? '', ['approved', 'hidden', 'pending'], true) ? (string)$jsonBody['status'] : 'approved';
    $pdo->prepare("UPDATE store_reviews SET status = ? WHERE id = ? AND tenant_id = ?")->execute([$stVal, $id, $activeTid]);
    sfJsonResponse(['success' => true]);
}

if ($action === 'recover_abandoned_cart') {
    $id = (int)($jsonBody['id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM store_abandoned_carts WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$id, $activeTid]);
    $cart = $st->fetch(PDO::FETCH_ASSOC);
    if (!$cart) sfJsonResponse(['success' => false, 'error' => 'السلة غير موجودة'], 404);
    $cfg = sfGetOrInitConfig($pdo, $activeTid);
    $urls = sfBuildStoreUrls($activeTid, $cfg);
    $sym = (string)($cfg['currency_symbol'] ?: 'ج.س');
    $msg = "👋 أهلاً {$cart['customer_name']}، ما زالت منتجاتك في سلة *{$cfg['brand_name']}* بقيمة " . number_format((float)$cart['cart_total_sdg'], 2) . " {$sym} بانتظارك!\nأكمل طلبك الآن بضغطة واحدة:\n{$urls['store_url']}";
    $sent = false;
    if (!empty($cart['customer_phone'])) {
        $sent = sfDispatchCustomerWhatsApp($pdo, $activeTid, (string)$cart['customer_phone'], $msg);
    }
    $pdo->prepare("UPDATE store_abandoned_carts SET wa_reminded_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([$id, $activeTid]);
    $waLink = !empty($cart['customer_phone']) ? ('https://wa.me/' . preg_replace('/[^\d]/', '', (string)$cart['customer_phone']) . '?text=' . rawurlencode($msg)) : '';
    sfJsonResponse(['success' => true, 'wa_dispatched' => $sent, 'wa_link' => $waLink, 'message' => $msg]);
}

if ($action === 'save_staff') {
    $cfg = sfGetOrInitConfig($pdo, $activeTid);
    $id = (int)($jsonBody['id'] ?? 0);
    $name = substr(trim((string)($jsonBody['staff_name'] ?? '')), 0, 120);
    $phone = preg_replace('/[^0-9+]/', '', (string)($jsonBody['staff_phone'] ?? ''));
    $role = substr(trim((string)($jsonBody['role_label'] ?? 'مسؤول طلبات')), 0, 80);
    if ($name === '') sfJsonResponse(['success' => false, 'error' => 'أدخل اسم عضو الفريق'], 422);
    if ($id <= 0 && $cfg['store_mode'] === 'standalone_brand') {
        $cnt = (int)$pdo->query("SELECT COUNT(*) FROM store_staff_roles WHERE tenant_id = " . (int)$activeTid . " AND is_active = 1")->fetchColumn();
        if ($cnt >= 5) sfJsonResponse(['success' => false, 'error' => 'وضع البراند المستقل يدعم حتى 5 مستخدمين — فعّل الوضع المتكامل ERP لعدد غير محدود'], 422);
    }
    $pOrd = !empty($jsonBody['perm_orders']) ? 1 : 0;
    $pPrd = !empty($jsonBody['perm_products']) ? 1 : 0;
    $pShp = !empty($jsonBody['perm_shipping']) ? 1 : 0;
    $pCpn = !empty($jsonBody['perm_coupons']) ? 1 : 0;
    $pRep = !empty($jsonBody['perm_reports']) ? 1 : 0;
    $pSet = !empty($jsonBody['perm_settings']) ? 1 : 0;
    if ($id > 0) {
        $pdo->prepare("UPDATE store_staff_roles SET staff_name=?, staff_phone=?, role_label=?, perm_orders=?, perm_products=?, perm_shipping=?, perm_coupons=?, perm_reports=?, perm_settings=? WHERE id=? AND tenant_id=?")
            ->execute([$name, $phone ?: null, $role, $pOrd, $pPrd, $pShp, $pCpn, $pRep, $pSet, $id, $activeTid]);
    } else {
        $pdo->prepare("INSERT INTO store_staff_roles (tenant_id, staff_name, staff_phone, role_label, perm_orders, perm_products, perm_shipping, perm_coupons, perm_reports, perm_settings) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$activeTid, $name, $phone ?: null, $role, $pOrd, $pPrd, $pShp, $pCpn, $pRep, $pSet]);
        $id = (int)$pdo->lastInsertId();
    }
    sfJsonResponse(['success' => true, 'id' => $id]);
}

if ($action === 'delete_staff') {
    $id = (int)($jsonBody['id'] ?? 0);
    $pdo->prepare("DELETE FROM store_staff_roles WHERE id = ? AND tenant_id = ?")->execute([$id, $activeTid]);
    sfJsonResponse(['success' => true]);
}

// ─── Analytics Engine (Period Comparison + True Profit + Funnel + Bottleneck AI Advisor) ───
function sfComputeAnalytics(PDO $pdo, int $tid, string $range = '30d'): array {
    $days = ($range === 'today') ? 1 : (($range === '7d') ? 7 : 30);
    $curStart = ($days === 1) ? date('Y-m-d 00:00:00') : date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
    $prevStart = date('Y-m-d 00:00:00', strtotime($curStart . ' -' . $days . ' days'));
    $prevEnd = date('Y-m-d 23:59:59', strtotime($curStart . ' -1 second'));

    $stCur = $pdo->prepare("SELECT * FROM store_orders WHERE tenant_id = ? AND created_at >= ? ORDER BY id DESC");
    $stCur->execute([$tid, $curStart]);
    $curOrds = $stCur->fetchAll(PDO::FETCH_ASSOC);

    $stPrev = $pdo->prepare("SELECT grand_total_sdg, shipping_sdg, net_profit_sdg, order_status FROM store_orders WHERE tenant_id = ? AND created_at BETWEEN ? AND ?");
    $stPrev->execute([$tid, $prevStart, $prevEnd]);
    $prevOrds = $stPrev->fetchAll(PDO::FETCH_ASSOC);

    $sumFn = static function (array $list): array {
        $gross = 0.0; $ship = 0.0; $disc = 0.0; $cogs = 0.0; $profit = 0.0; $validCnt = 0; $codPending = 0.0;
        foreach ($list as $o) {
            if (in_array($o['order_status'], ['cancelled', 'returned'], true)) continue;
            $validCnt++;
            $gross += (float)$o['grand_total_sdg'];
            $ship += (float)($o['shipping_sdg'] ?? 0);
            $disc += (float)($o['discount_sdg'] ?? 0);
            $cogs += (float)($o['cogs_sdg'] ?? 0);
            $profit += (float)($o['net_profit_sdg'] ?? 0);
            if (($o['pay_method'] ?? '') === 'cod' && ($o['payment_status'] ?? '') === 'cod_with_courier') {
                $codPending += (float)$o['grand_total_sdg'];
            }
        }
        return [
            'orders_count' => $validCnt,
            'gross_total' => round($gross, 2),
            'shipping_total' => round($ship, 2),
            'merch_net' => round($gross - $ship, 2),
            'discount_total' => round($disc, 2),
            'cogs_total' => round($cogs, 2),
            'net_profit' => round($profit, 2),
            'cod_with_courier' => round($codPending, 2)
        ];
    };

    $c = $sumFn($curOrds);
    $p = $sumFn($prevOrds);
    $growthPct = ($p['gross_total'] > 0) ? round((($c['gross_total'] - $p['gross_total']) / $p['gross_total']) * 100, 1) : ($c['gross_total'] > 0 ? 100.0 : 0.0);

    $byStatus = []; $byGov = []; $byProd = []; $bySource = [];
    foreach ($curOrds as $o) {
        $stK = (string)$o['order_status'];
        $byStatus[$stK] = ($byStatus[$stK] ?? 0) + 1;
        $srcK = (string)$o['order_source'];
        $bySource[$srcK] = ($bySource[$srcK] ?? 0) + 1;
        if (!in_array($stK, ['cancelled', 'returned'], true)) {
            $gK = trim((string)$o['governorate']) ?: 'غير محدد';
            if (!isset($byGov[$gK])) $byGov[$gK] = ['governorate' => $gK, 'orders' => 0, 'total' => 0.0];
            $byGov[$gK]['orders']++;
            $byGov[$gK]['total'] = round($byGov[$gK]['total'] + (float)$o['grand_total_sdg'], 2);
            foreach (json_decode((string)$o['items_json'], true) ?: [] as $it) {
                $pn = (string)($it['name'] ?? 'صنف');
                if (!isset($byProd[$pn])) $byProd[$pn] = ['name' => $pn, 'qty' => 0.0, 'revenue' => 0.0, 'profit' => 0.0];
                $q = (float)($it['qty'] ?? 1);
                $rev = (float)($it['line_total'] ?? ((float)($it['price'] ?? 0) * $q));
                $cg = (float)($it['cost'] ?? 0) * $q;
                $byProd[$pn]['qty'] += $q;
                $byProd[$pn]['revenue'] = round($byProd[$pn]['revenue'] + $rev, 2);
                $byProd[$pn]['profit'] = round($byProd[$pn]['profit'] + ($rev - $cg), 2);
            }
        }
    }
    usort($byGov, static fn($a, $b) => $b['total'] <=> $a['total']);
    usort($byProd, static fn($a, $b) => $b['revenue'] <=> $a['revenue']);

    // Funnel metrics
    $stF = $pdo->prepare("SELECT event_type, COUNT(DISTINCT session_key) AS sess_cnt FROM store_funnel_events WHERE tenant_id = ? AND created_at >= ? GROUP BY event_type");
    $stF->execute([$tid, $curStart]);
    $funnel = ['store_view' => 0, 'product_view' => 0, 'add_to_cart' => 0, 'begin_checkout' => 0, 'order_placed' => 0];
    while ($fr = $stF->fetch(PDO::FETCH_ASSOC)) {
        $funnel[$fr['event_type']] = (int)$fr['sess_cnt'];
    }
    $advice = 'قمع المبيعات مستقر — واصل نشر رابط متجرك وتفعيل الكوبونات الذكية.';
    if ($funnel['begin_checkout'] > 0 && ($funnel['order_placed'] / $funnel['begin_checkout']) < 0.5) {
        $advice = '⚠️ نسبة عالية توقفت عند خطوة إتمام الطلب — راجع مصاريف الشحن أو فعّل خيار الدفع عند الاستلام وجرّب إتمام طلب بنفسك!';
    } elseif ($funnel['product_view'] > 0 && ($funnel['add_to_cart'] / $funnel['product_view']) < 0.25) {
        $advice = '💡 الزوار يتصفحون المنتجات دون إضافتها للسلة — حسّن صور المنتجات عبر استوديو إزالة الخلفية وأضف عرض كوبون ترحيبي.';
    }

    $stAb = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(cart_total_sdg),0) AS val FROM store_abandoned_carts WHERE tenant_id = ? AND status = 'abandoned'");
    $stAb->execute([$tid]);
    $abRow = $stAb->fetch(PDO::FETCH_ASSOC) ?: ['cnt' => 0, 'val' => 0];

    return [
        'range' => $range,
        'current' => $c,
        'previous' => $p,
        'growth_pct' => $growthPct,
        'by_status' => $byStatus,
        'by_source' => $bySource,
        'top_governorates' => array_slice(array_values($byGov), 0, 10),
        'top_products' => array_slice(array_values($byProd), 0, 10),
        'funnel' => $funnel,
        'funnel_advice' => $advice,
        'abandoned_count' => (int)$abRow['cnt'],
        'abandoned_value' => round((float)$abRow['val'], 2)
    ];
}

if ($action === 'analytics_report') {
    $rng = in_array($_GET['range'] ?? $jsonBody['range'] ?? '30d', ['today', '7d', '30d'], true) ? (string)($_GET['range'] ?? $jsonBody['range'] ?? '30d') : '30d';
    sfJsonResponse(['success' => true, 'analytics' => sfComputeAnalytics($pdo, $activeTid, $rng)]);
}

if ($action === 'export_csv') {
    $rng = in_array($_GET['range'] ?? '30d', ['today', '7d', '30d'], true) ? (string)$_GET['range'] : '30d';
    $days = ($rng === 'today') ? 1 : (($rng === '7d') ? 7 : 30);
    $since = ($days === 1) ? date('Y-m-d 00:00:00') : date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
    $st = $pdo->prepare("SELECT order_no, created_at, order_source, customer_name, customer_phone, governorate, order_status, pay_method, payment_status, subtotal_sdg, discount_sdg, shipping_sdg, grand_total_sdg, cogs_sdg, net_profit_sdg, courier_provider, tracking_no, erp_invoice_no, erp_jv_no FROM store_orders WHERE tenant_id = ? AND created_at >= ? ORDER BY id DESC");
    $st->execute([$activeTid, $since]);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="atomic_store_report_' . $rng . '_' . date('Ymd') . '.csv"');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM for Arabic Excel compatibility
    $out = fopen('php://output', 'w');
    fputcsv($out, ['رقم الطلب', 'التاريخ', 'المصدر', 'العميل', 'الهاتف', 'المحافظة', 'الحالة', 'الدفع', 'حالة السداد', 'قيمة البضاعة', 'الخصم', 'الشحن', 'الإجمالي', 'التكلفة COGS', 'صافي الربح الحقيقي', 'شركة الشحن', 'رقم التتبع', 'فاتورة ERP', 'قيد اليومية']);
    while ($r = $st->fetch(PDO::FETCH_NUM)) fputcsv($out, $r);
    fclose($out);
    exit;
}

// ─── DEFAULT: BOOTSTRAP MERCHANT COMMAND CENTER ───
$cfg = sfGetOrInitConfig($pdo, $activeTid);
$urls = sfBuildStoreUrls($activeTid, $cfg);
$items = sfLoadItems($pdo, $activeTid, false);
$lowStock = array_values(array_filter($items, static fn($x) => (float)$x['stock'] <= (float)($x['low_stock_alert'] ?? 5)));

$stO = $pdo->prepare("SELECT * FROM store_orders WHERE tenant_id = ? ORDER BY id DESC LIMIT 120");
$stO->execute([$activeTid]);
$orders = $stO->fetchAll(PDO::FETCH_ASSOC);
foreach ($orders as &$o) {
    $o['items'] = json_decode((string)$o['items_json'], true) ?: [];
    $o['track_url'] = $urls['base_url'] . '/store.php?t=' . $activeTid . '&sig=' . $urls['sig'] . '&track=' . rawurlencode($o['order_no']) . '&tok=' . rawurlencode($o['track_token']);
}
unset($o);

$stZ = $pdo->prepare("SELECT * FROM store_shipping_zones WHERE tenant_id = ? ORDER BY id ASC");
$stZ->execute([$activeTid]);
$zones = $stZ->fetchAll(PDO::FETCH_ASSOC);

$stC = $pdo->prepare("SELECT * FROM store_coupons WHERE tenant_id = ? ORDER BY id DESC");
$stC->execute([$activeTid]);
$coupons = $stC->fetchAll(PDO::FETCH_ASSOC);

$stAb = $pdo->prepare("SELECT * FROM store_abandoned_carts WHERE tenant_id = ? AND status = 'abandoned' ORDER BY updated_at DESC LIMIT 60");
$stAb->execute([$activeTid]);
$abandoned = $stAb->fetchAll(PDO::FETCH_ASSOC);
foreach ($abandoned as &$ab) { $ab['items'] = json_decode((string)$ab['items_json'], true) ?: []; }
unset($ab);

$stRv = $pdo->prepare("SELECT * FROM store_reviews WHERE tenant_id = ? ORDER BY id DESC LIMIT 60");
$stRv->execute([$activeTid]);
$reviews = $stRv->fetchAll(PDO::FETCH_ASSOC);

$stSf = $pdo->prepare("SELECT * FROM store_staff_roles WHERE tenant_id = ? ORDER BY id ASC");
$stSf->execute([$activeTid]);
$staff = $stSf->fetchAll(PDO::FETCH_ASSOC);

$stGov = $pdo->prepare("SELECT event_type, severity, actor_name, amount_sdg, details, seal_hash, created_at FROM magaies_atomic_gov_chain WHERE tenant_id = ? AND module_name = 'store' ORDER BY id DESC LIMIT 25");
$stGov->execute([$activeTid]);
$govLogs = $stGov->fetchAll(PDO::FETCH_ASSOC);

$rng = in_array($_GET['range'] ?? '30d', ['today', '7d', '30d'], true) ? (string)$_GET['range'] : '30d';

sfJsonResponse([
    'success' => true,
    'tenant_id' => $activeTid,
    'config' => $cfg,
    'urls' => $urls,
    'items' => $items,
    'low_stock' => array_slice($lowStock, 0, 12),
    'orders' => $orders,
    'zones' => $zones,
    'coupons' => $coupons,
    'abandoned_carts' => $abandoned,
    'reviews' => $reviews,
    'staff' => $staff,
    'governance_logs' => $govLogs,
    'analytics' => sfComputeAnalytics($pdo, $activeTid, $rng),
    'today_analytics' => sfComputeAnalytics($pdo, $activeTid, 'today')
]);
