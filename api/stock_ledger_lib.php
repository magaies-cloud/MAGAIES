<?php
/**
 * سجل الحركة الموحد (Unified Stock Movement Ledger) — World-Class Engine v2.
 * Single source of truth `stock_movements` (per tenant) in BASE units + Warehouse ID + SDG valuation.
 * Buckets: actual (فعلي) | pending_in (قيد الاستلام) | reserved (محجوز/قيد التسليم).
 */

define('SL_SCHEMA_VER', 'v13_unified_legacy_received_selfheal');

function sl_ensure_schema(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS stock_movements (
        id BIGINT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, bucket VARCHAR(12) NOT NULL, mv_type VARCHAR(20) NOT NULL,
        doc_no VARCHAR(100) NOT NULL, parent_no VARCHAR(100) NULL, mv_date DATE NULL,
        item_id VARCHAR(100) NOT NULL, item_name VARCHAR(190) NULL, warehouse_id VARCHAR(100) NOT NULL,
        qty DECIMAL(18,4) NOT NULL DEFAULT 0, unit VARCHAR(60) NULL, factor DECIMAL(18,6) NOT NULL DEFAULT 1,
        qty_base DECIMAL(18,4) NOT NULL DEFAULT 0, base_unit VARCHAR(60) NULL, unit_cost DECIMAL(18,4) NULL, party VARCHAR(190) NULL,
        currency VARCHAR(12) NULL DEFAULT 'SDG', exchange_rate DECIMAL(18,4) NOT NULL DEFAULT 1,
        base_unit_cost DECIMAL(18,6) NULL, line_value DECIMAL(20,4) NULL, notes VARCHAR(255) NULL,
        KEY k_item (tenant_id, item_id), KEY k_wh (tenant_id, warehouse_id), KEY k_doc (tenant_id, doc_no), KEY k_date (tenant_id, mv_date)
    ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS stock_ledger_meta (
        tenant_id INT PRIMARY KEY, built_at DATETIME NOT NULL, src_sig VARCHAR(255) NOT NULL, rows_count INT NOT NULL DEFAULT 0
    ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // Auto-migrate v1 -> v2 columns safely
    $cols = $pdo->query("SHOW COLUMNS FROM stock_movements")->fetchAll(PDO::FETCH_COLUMN);
    $add = [
        'currency' => "VARCHAR(12) NULL DEFAULT 'SDG'",
        'exchange_rate' => "DECIMAL(18,4) NOT NULL DEFAULT 1",
        'base_unit_cost' => "DECIMAL(18,6) NULL",
        'line_value' => "DECIMAL(20,4) NULL",
        'notes' => "VARCHAR(255) NULL"
    ];
    foreach ($add as $c => $def) {
        if (!in_array($c, $cols, true)) {
            $pdo->exec("ALTER TABLE stock_movements ADD COLUMN `$c` $def");
        }
    }
}

function sl_get_usd_rate(PDO $pdo, int $tenant = 0): float {
    if ($tenant > 0) {
        try {
            $tRateKey = 'tenant_rate_' . $tenant;
            $tJsonKey = 'tenant_' . $tenant . '_erp_currency_rates_v1';
            $st = $pdo->prepare("SELECT setting_key, setting_value FROM global_settings WHERE setting_key IN (?, ?) ORDER BY (setting_key = ?) DESC LIMIT 2");
            $st->execute([$tRateKey, $tJsonKey, $tRateKey]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $v = $r['setting_value'] ?? '';
                if (is_numeric($v) && (float)$v > 1) return (float)$v;
                $d = json_decode((string)$v, true);
                if (is_array($d)) {
                    $cand = (float)($d['USD'] ?? $d['usd'] ?? $d['rate'] ?? $d['current'] ?? $d['rateUSD'] ?? 0);
                    if ($cand > 1) return $cand;
                }
            }
        } catch (Throwable $e) {}
    }
    if (function_exists('getSystemUsdExchangeRate')) {
        $r = (float)getSystemUsdExchangeRate($pdo);
        if ($r > 1) return $r;
    }
    try {
        $v = $pdo->query("SELECT setting_value FROM global_settings WHERE setting_key IN ('currency_rate_usd','exchange_rate','erp_rate_usd') ORDER BY updated_at DESC LIMIT 1")->fetchColumn();
        if (is_numeric($v) && (float)$v > 1) return (float)$v;
        $d = json_decode((string)$v, true);
        if (is_array($d)) {
            $r = (float)($d['USD'] ?? $d['rate'] ?? $d['current'] ?? $d['rateUSD'] ?? 0);
            if ($r > 1) return $r;
        }
    } catch (Throwable $e) {}
    return 12000.0;
}

function sl_source_signature(PDO $pdo, int $tenant): string {
    $parts = [SL_SCHEMA_VER];
    foreach (['items', 'warehouses', 'purchase_invoices', 'purchase_receipts', 'purchase_returns', 'sales_invoices', 'sales_returns', 'delivery_notes', 'reserved_sales', 'stock_transfers', 'stock_transfers_v2', 'warehouse_transfers', 'inventory'] as $t) {
        try {
            if ($t === 'stock_transfers_v2') {
                $st = $pdo->prepare("SELECT COUNT(*) c, COALESCE(MAX(COALESCE(received_at, dispatched_at)), '') m FROM `stock_transfers_v2` WHERE tenant_id = ?");
            } else {
                $st = $pdo->prepare("SELECT COUNT(*) c, COALESCE(MAX(updated_at), '') m FROM `$t` WHERE tenant_id = ?");
            }
            $st->execute([$tenant]); $r = $st->fetch(PDO::FETCH_ASSOC);
            $parts[] = $t . ':' . ($r['c'] ?? 0) . '@' . ($r['m'] ?? '');
        } catch (Throwable $e) {}
    }
    return md5(implode('|', $parts));
}

function sl_load(PDO $pdo, string $table, int $tenant): array {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
        $hasDel = in_array('is_deleted', $cols, true);
        $sql = "SELECT data FROM `$table` WHERE tenant_id = ?" . ($hasDel ? " AND (is_deleted = 0 OR is_deleted IS NULL)" : "");
        $st = $pdo->prepare($sql);
        $st->execute([$tenant]); $out = [];
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $d = json_decode($r['data'], true);
            if (is_array($d) && empty($d['deleted']) && empty($d['isDeleted']) && empty($d['is_deleted'])) $out[] = $d;
        }
        return $out;
    } catch (Throwable $e) { return []; }
}

/** Shared exclusion predicate (Rules 2027) for purchases, sales, GRNs and GDNs. */
function sl_doc_excluded(array $d): bool {
    if (!empty($d['deleted']) || !empty($d['isDeleted']) || !empty($d['is_deleted']) || !empty($d['isCancelled']) || !empty($d['isVoided']) || !empty($d['wasSplit'])) return true;
    $st = strtolower(trim((string)($d['status'] ?? '')));
    if (in_array($st, ['draft', 'proforma', 'preliminary', 'cancelled', 'canceled', 'voided', 'void'], true)) return true;
    $tp = strtolower(trim((string)($d['saleType'] ?? $d['type'] ?? '')));
    return in_array($tp, ['preliminary', 'draft', 'proforma'], true);
}

/** First non-zero opening quantity from the item card. */
function sl_opening_qty(array $it): float {
    foreach (['openingQty', 'opening_qty', 'openingBalance', 'opening_balance', 'openBalance', 'initialBalance', 'openingStock'] as $k) {
        if (isset($it[$k]) && is_numeric($it[$k]) && abs((float)$it[$k]) > 0.00001) return (float)$it[$k];
    }
    return 0.0;
}

/** Transfers from stock_transfers + warehouse_transfers (erp_warehouse_transfers_v1), deduped by id/transferNo. */
function sl_load_transfers(PDO $pdo, int $tenant): array {
    $out = []; $seen = [];
    foreach (['stock_transfers', 'warehouse_transfers'] as $tb) {
        foreach (sl_load($pdo, $tb, $tenant) as $tr) {
            $keys = array_filter([trim((string)($tr['id'] ?? '')), trim((string)($tr['transferNo'] ?? ''))], fn($x) => $x !== '');
            $dup = false;
            foreach ($keys as $k) { if (isset($seen[$k])) { $dup = true; break; } }
            if ($dup) continue;
            foreach ($keys as $k) $seen[$k] = true;
            $out[] = $tr;
        }
    }
    // Relational stock_transfers_v2 (transfer_no, from_wh, to_wh, item_id, item_name, qty, status)
    try {
        $st = $pdo->prepare("SELECT id, transfer_no, from_wh, to_wh, item_id, item_name, qty, status, dispatched_at, received_at, notes FROM stock_transfers_v2 WHERE tenant_id = ?");
        $st->execute([$tenant]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $stt = strtolower(trim((string)($r['status'] ?? '')));
            if (in_array($stt, ['cancelled', 'canceled', 'rejected', 'void', 'deleted'], true)) continue;
            $tNo = trim((string)($r['transfer_no'] ?? ('TRV2-' . $r['id'])));
            if (isset($seen[$tNo])) continue;
            $seen[$tNo] = true;
            $out[] = [
                'id' => $tNo, 'transferNo' => $tNo,
                'date' => substr((string)($r['received_at'] ?? $r['dispatched_at'] ?? date('Y-m-d')), 0, 10),
                'fromWarehouseId' => (string)$r['from_wh'], 'toWarehouseId' => (string)$r['to_wh'],
                'itemId' => (string)$r['item_id'], 'itemName' => (string)$r['item_name'],
                'qty' => (float)$r['qty'], 'notes' => (string)($r['notes'] ?? '')
            ];
        }
    } catch (Throwable $e) {}
    return $out;
}

/** Category resolver: uses card category first, falls back to smart Arabic/English family classification. */
function sl_classify_item(array $it): array {
    $cat = trim((string)($it['category'] ?? $it['categoryName'] ?? $it['group'] ?? ''));
    $sub = trim((string)($it['subCategory'] ?? $it['brand'] ?? ''));
    if ($cat !== '') return ['category' => $cat, 'sub_category' => $sub, 'source' => 'card'];
    $n = mb_strtolower(trim((string)($it['name'] ?? '')), 'UTF-8');
    $rules = [
        'حديد وسيخ' => ['سيخ', 'حديد', 'لينيا', 'تسليح', 'steel', 'rebar'],
        'كمر وزوايا' => ['كمر', 'زاوي', 'زوايا', 'مواسير', 'مربع', 'صاج', 'تيوب', 'شباك'],
        'مواد بناء' => ['اسمنت', 'أسمنت', 'طوب', 'بلوك', 'رمل', 'خرسان', 'جبس', 'بلاط', 'سيراميك'],
        'كهرباء' => ['كهرب', 'سلك', 'كيبل', 'كابل', 'مفتاح', 'لمب', 'قاطع', 'فيش'],
        'سباكة' => ['سباك', 'ماسور', 'خلاط', 'محبس', 'كوع', 'بلاستيك'],
        'دهانات' => ['دهان', 'بوي', 'طلاء', 'معجون', 'ورنيش'],
        'أدوات ومستلزمات' => ['أدوات', 'ادوات', 'مسمار', 'مسامير', 'مفك', 'شاكوش', 'عدة', 'سلك رباط']
    ];
    foreach ($rules as $label => $kws) {
        foreach ($kws as $kw) {
            if (mb_strpos($n, $kw, 0, 'UTF-8') !== false) {
                return ['category' => $label, 'sub_category' => $sub, 'source' => 'auto'];
            }
        }
    }
    return ['category' => 'أصناف عامة', 'sub_category' => $sub, 'source' => 'auto'];
}

/** Derive every movement from ALL source documents (opening balances, purchases, GRN, purchase returns, adjustments, sales, GDN, sales returns, reserved sales, transfers, inventory adjustments/transfers). */
function sl_derive(array $items, array $whs, array $pur, array $sales, array $gdns, float $defaultUsdRate = 12000.0, array $resSales = [], array $transfers = [], array $inventoryRows = []): array {
    $byId = []; $byName = [];
    foreach ($items as $it) { $byId[(string)($it['id'] ?? '')] = $it; $byName[trim((string)($it['name'] ?? ''))] = $it; }
    $whIds = []; $whByName = [];
    foreach ($whs as $w) { $whIds[(string)$w['id']] = true; $whByName[trim((string)($w['name'] ?? ''))] = (string)$w['id']; }
    $whNorm = function ($w) use ($whIds, $whByName) {
        $w = trim((string)$w);
        if ($w === '' || isset($whIds[$w]) || $w === 'PENDING_RECEIPT') return $w;
        if (strpos($w, 'قيد الاستلام') !== false) return 'PENDING_RECEIPT';
        return $whByName[$w] ?? $w;
    };
    $itemOf = function ($l) use ($byId, $byName) {
        return $byId[(string)($l['itemId'] ?? '')] ?? $byName[trim((string)($l['name'] ?? $l['itemName'] ?? ''))] ?? null;
    };
    $q = fn($l) => (float)($l['quantity'] ?? $l['qty'] ?? 0);
    $unitOf = fn($l) => trim((string)($l['selectedUnit'] ?? $l['unitName'] ?? $l['unit'] ?? ''));
    $normU = static function (string $s): string {
        $s = mb_strtolower(trim($s), 'UTF-8');
        return str_replace(['أ', 'إ', 'آ', 'ة', 'ى', 'الطن'], ['ا', 'ا', 'ا', 'ه', 'ي', 'طن'], $s);
    };
    $factor = function ($l) use ($itemOf, $unitOf, $normU) {
        $f = (float)($l['customFactor'] ?? $l['factor'] ?? $l['unitFactor'] ?? $l['conversionFactor'] ?? $l['equiv'] ?? 0); if ($f > 0) return $f;
        $it = $itemOf($l); $un = $normU($unitOf($l));
        if ($it && $un !== '') {
            $uList = array_merge(
                is_array($it['unitsArray'] ?? null) ? $it['unitsArray'] : [],
                is_array($it['units'] ?? null) ? $it['units'] : [],
                is_array($it['unitConversions'] ?? null) ? $it['unitConversions'] : []
            );
            foreach ($uList as $u) {
                if (!is_array($u)) continue;
                $cand = $normU((string)($u['name'] ?? $u['unitName'] ?? $u['unit'] ?? ''));
                $uf = (float)($u['factor'] ?? $u['equiv'] ?? $u['conversionFactor'] ?? $u['ratio'] ?? 0);
                if ($cand !== '' && $cand === $un && $uf > 0) return $uf;
            }
        }
        $rawU = $unitOf($l);
        if ($rawU !== '') {
            if (mb_strpos($rawU, 'طن عددي', 0, 'UTF-8') !== false) return 135.0;
            if ($rawU === 'طن' || mb_strpos($rawU, 'طن وزني', 0, 'UTF-8') !== false) {
                $nmC = (string)($l['name'] ?? $l['itemName'] ?? ($it['name'] ?? ''));
                if (preg_match('/(سيخ|حديد|تسليح|steel|rebar)/iu', $nmC)) return 140.0;
            }
            if (mb_strpos($rawU, 'شيلة', 0, 'UTF-8') !== false) return 15.0;
        }
        return 1.0;
    };
    $base = function ($l, $qty) use ($factor, $q) {
        if (isset($l['customBaseQty']) && abs($qty - $q($l)) < 0.0001 && is_numeric($l['customBaseQty'])) return (float)$l['customBaseQty'];
        return $qty * $factor($l);
    };
    $docCur = function ($doc) use ($defaultUsdRate) {
        $c = strtoupper(trim((string)($doc['currency'] ?? 'SDG')));
        if ($c === '$' || $c === 'US') $c = 'USD';
        $r = (float)($doc['exchangeRate'] ?? $doc['rate'] ?? 1);
        if ($c === 'USD') { if ($r <= 1) $r = $defaultUsdRate; } else { $c = 'SDG'; $r = 1.0; }
        return [$c, $r];
    };
    $mv = []; $date = fn($d) => substr((string)($d['date'] ?? $d['savedAt'] ?? $d['createdAt'] ?? ''), 0, 10) ?: null;
    $push = function ($bucket, $type, $doc, $parent, $dt, $l, $qty, $wh, $sign, $party, $cur = 'SDG', $rate = 1.0, $notes = null, $fallbackPrice = null) use (&$mv, $itemOf, $unitOf, $factor, $base, $whNorm) {
        if (abs($qty) < 0.00001) return;
        $it = $itemOf($l); $f = $factor($l); $qb = $base($l, $qty);
        $rawPrice = isset($l['price']) && is_numeric($l['price']) ? (float)$l['price'] : (isset($l['unitPrice']) && is_numeric($l['unitPrice']) ? (float)$l['unitPrice'] : $fallbackPrice);
        $priceSdg = ($rawPrice !== null && $rawPrice > 0) ? $rawPrice * ($cur === 'USD' ? $rate : 1.0) : null;
        $baseUnitCost = ($priceSdg !== null && $f > 0) ? round($priceSdg / $f, 6) : null;
        $lineVal = ($baseUnitCost !== null) ? round(abs($qb) * $baseUnitCost, 4) : null;
        $mv[] = [
            'bucket' => $bucket, 'mv_type' => $type, 'doc_no' => (string)$doc, 'parent_no' => $parent ? (string)$parent : null, 'mv_date' => $dt,
            'item_id' => (string)($it['id'] ?? $l['itemId'] ?? $l['name'] ?? ''), 'item_name' => (string)($it['name'] ?? $l['name'] ?? $l['itemName'] ?? ''),
            'warehouse_id' => $whNorm($wh) ?: 'UNKNOWN', 'qty' => round($sign * $qty, 4), 'unit' => $unitOf($l), 'factor' => $f,
            'qty_base' => round($sign * $qb, 4), 'base_unit' => (string)($it['baseUnit'] ?? $it['unit'] ?? ''),
            'unit_cost' => $priceSdg !== null ? round($priceSdg, 4) : null, 'party' => $party,
            'currency' => $cur, 'exchange_rate' => $rate, 'base_unit_cost' => $baseUnitCost, 'line_value' => $lineVal,
            'notes' => $notes ? mb_substr((string)$notes, 0, 250, 'UTF-8') : null
        ];
    };
    $key = function ($l) use ($itemOf) { $it = $itemOf($l); return (string)($it['id'] ?? $l['itemId'] ?? $l['name'] ?? ''); };
    $defaultWhId = !empty($whs[0]['id']) ? (string)$whs[0]['id'] : 'UNKNOWN';

    // 0. Item Opening Balances (openingBalance / openingQty / opening_balance / openingStock) so ledger matches card stock with zero card_diff
    foreach ($items as $it) {
        $iid = (string)($it['id'] ?? '');
        if ($iid === '') continue;
        $opQty = sl_opening_qty($it);
        if (abs($opQty) <= 0.00001) continue;
        $opWh = (string)($it['openingBalanceWarehouseId'] ?? $it['warehouseId'] ?? $it['warehouse'] ?? $it['defaultWarehouse'] ?? $defaultWhId);
        if (strtoupper($opWh) === 'PENDING_RECEIPT') $opWh = $defaultWhId;
        $opCost = (float)($it['costPrice'] ?? $it['averageCost'] ?? $it['purchasePrice'] ?? 0);
        if ($opCost <= 0 && !empty($it['openingValue']) && $opQty > 0) $opCost = (float)$it['openingValue'] / $opQty;
        $opLine = [
            'itemId' => $iid,
            'name' => (string)($it['name'] ?? ''),
            'quantity' => abs($opQty),
            'customBaseQty' => abs($opQty),
            'customFactor' => 1.0,
            'unit' => (string)($it['baseUnit'] ?? $it['unit'] ?? ''),
            'price' => $opCost > 0 ? $opCost : null
        ];
        $opDate = substr((string)($it['openingDate'] ?? $it['createdAt'] ?? $it['created_at'] ?? '2000-01-01'), 0, 10) ?: null;
        $push('actual', 'opening', 'OPEN-' . $iid, null, $opDate, $opLine, abs($opQty), $opWh, $opQty >= 0 ? 1 : -1, 'رصيد افتتاحي', 'SDG', 1.0, 'رصيد أول المدة لبطاقة الصنف', $opCost > 0 ? $opCost : null);
    }

    // Track already-emitted adjustment/transfer doc numbers to prevent double counting with inventory table
    $seenAdjDocs = [];

    // Purchases, receipt notes (GRN), purchase returns, and stocktake adjustments
    $isGrnDoc = static function (array $d): bool {
        if (!empty($d['isGRN']) || strtolower((string)($d['type'] ?? '')) === 'purchase_receipt') return true;
        $idStr = strtoupper(trim((string)($d['invoiceNo'] ?? $d['id'] ?? '')));
        return (strpos($idStr, 'GRN') === 0 || strpos($idStr, 'Z') === 0) && (!empty($d['originalInvoiceId']) || !empty($d['parentInvoiceNo']) || !empty($d['originalInvoiceNo']));
    };
    $grnBy = [];
    $allGrns = [];
    $consumedGrnIdx = [];
    foreach ($pur as $gi => $p) {
        if (!$isGrnDoc($p) || sl_doc_excluded($p)) continue;
        $allGrns[$gi] = $p;
        $refs = array_unique(array_filter(array_map(fn($v) => trim((string)$v), [
            $p['originalInvoiceId'] ?? '', $p['originalInvoiceNo'] ?? '', $p['parentInvoiceNo'] ?? '', $p['parentInvoiceId'] ?? '', $p['purchaseInvoiceNo'] ?? '', $p['relatedInvoice'] ?? '', $p['invoiceId'] ?? '', $p['refInvoice'] ?? ''
        ]), fn($v) => $v !== ''));
        foreach ($refs as $ref) $grnBy[$ref][$gi] = $p;
    }
    foreach ($pur as $p) {
        if ($isGrnDoc($p) || sl_doc_excluded($p)) continue;
        $no = (string)($p['invoiceNo'] ?? $p['id'] ?? ''); $party = (string)($p['supplierName'] ?? $p['vendorName'] ?? $p['supplier'] ?? '');
        [$cur, $rate] = $docCur($p);
        // Purchase return -> actual stock out (-1)
        if (!empty($p['isReturn'])) {
            foreach (($p['items'] ?? $p['lines'] ?? []) as $l) {
                $wh = $l['warehouseId'] ?? $p['warehouseId'] ?? $p['warehouse'] ?? '';
                if ($whNorm($wh) === 'PENDING_RECEIPT') continue;
                $push('actual', 'pur_return', $no, $p['originalInvoiceId'] ?? null, $date($p), $l, abs($q($l)), $wh, -1, $party, $cur, $rate, 'مرتجع مشتريات');
            }
            continue;
        }
        // Inventory adjustment voucher saved in purchases -> signed actual adjustment
        if (!empty($p['isAdjustment']) || ($p['type'] ?? '') === 'stocktake_adjustment') {
            if ($no !== '') $seenAdjDocs[$no] = true;
            foreach (($p['items'] ?? []) as $l) {
                $wh = $l['warehouseId'] ?? $p['warehouseId'] ?? $p['warehouse'] ?? '';
                $qv = $q($l); $sign = $qv >= 0 ? 1 : -1;
                $push('actual', 'adjustment', $no, null, $date($p), $l, abs($qv), $wh, $sign, $party ?: 'تسوية جردية', $cur, $rate, (string)($p['notes'] ?? 'تسوية جردية'));
            }
            continue;
        }
        $parentPrices = [];
        foreach (($p['items'] ?? []) as $pl) { $pk = $key($pl); if (!isset($parentPrices[$pk]) && isset($pl['price']) && (float)$pl['price'] > 0) $parentPrices[$pk] = (float)$pl['price']; }
        // Match GRNs by BOTH invoiceNo and id (deduped by GRN index)
        $pInvNo = trim((string)($p['invoiceNo'] ?? '')); $pId = trim((string)($p['id'] ?? ''));
        $grnsMap = ($pInvNo !== '' ? ($grnBy[$pInvNo] ?? []) : []) + ($pId !== '' ? ($grnBy[$pId] ?? []) : []);
        foreach (array_keys($grnsMap) as $gIdxHit) $consumedGrnIdx[$gIdxHit] = true;
        $grns = array_values($grnsMap);
        $recSt = strtolower(trim((string)($p['receiptStatus'] ?? '')));
        $isDocPendingRec = in_array($recSt, ['pending_receipt', 'pending', 'partially_received', 'partial_received'], true)
            || (!empty($p['isSplit']) && empty($p['isReceived']) && $recSt !== 'received');
        if (!$grns) {
            $isMarkedReceivedNoGrn = ($recSt === 'received' || strtolower(trim((string)($p['status'] ?? ''))) === 'received' || !empty($p['receiptNo']) || !empty($p['receivedAt']));
            foreach (($p['items'] ?? $p['lines'] ?? []) as $l) {
                $wh = $l['warehouseId'] ?? $p['warehouseId'] ?? $p['warehouse'] ?? '';
                $nWh = $whNorm($wh);
                if ($isMarkedReceivedNoGrn) {
                    $recWh = '';
                    foreach ([$l['deliveredWarehouseId'] ?? '', $l['targetWarehouseId'] ?? '', $p['deliveredWarehouse'] ?? '', $p['targetWarehouseId'] ?? '', $wh, $defaultWhId] as $cw) {
                        $ncw = $whNorm($cw);
                        if ($ncw !== '' && $ncw !== 'PENDING_RECEIPT') { $recWh = $ncw; break; }
                    }
                    $rDocNo = trim((string)($p['receiptNo'] ?? $p['grnNo'] ?? '')) ?: $no;
                    $rDate = !empty($p['receivedAt']) ? substr((string)$p['receivedAt'], 0, 10) : $date($p);
                    $push('actual', 'grn', $rDocNo, $no, $rDate, $l, $q($l), $recWh ?: $defaultWhId, 1, $party, $cur, $rate, 'استلام مكتمل لفاتورة ' . $no);
                } elseif ($nWh === '' || $nWh === 'PENDING_RECEIPT' || $isDocPendingRec || preg_match('/(قيد الاستلام|بالطريق|تحت الاستلام)/u', (string)$wh)) {
                    $push('pending_in', 'pending_in', $no, null, $date($p), $l, $q($l), 'PENDING_RECEIPT', 1, $party, $cur, $rate, 'مطلوب كاملاً: ' . round($q($l), 2) . ' ' . $unitOf($l));
                } else {
                    $push('actual', 'purchase', $no, null, $date($p), $l, $q($l), $wh, 1, $party, $cur, $rate, 'شراء مباشر للمخزن');
                }
            }
            continue;
        }
        $rcvBase = [];
        foreach ($grns as $g) {
            [$gc, $gr] = (!empty($g['currency']) ? $docCur($g) : [$cur, $rate]);
            $gWh = '';
            foreach ([$g['targetWarehouseId'] ?? '', $g['warehouseId'] ?? '', $g['warehouse'] ?? '', $g['warehouseName'] ?? ''] as $gw) {
                $ngw = $whNorm($gw);
                if ($ngw !== '' && $ngw !== 'PENDING_RECEIPT') { $gWh = $ngw; break; }
            }
            $gDocNo = (string)($g['receiptNo'] ?? $g['grnNo'] ?? $g['id'] ?? $g['invoiceNo'] ?? '');
            foreach (($g['items'] ?? $g['lines'] ?? []) as $l) {
                $lWh = '';
                foreach ([$l['targetWarehouseId'] ?? '', $l['warehouseId'] ?? '', $l['warehouse'] ?? '', $l['warehouseName'] ?? ''] as $lw) {
                    $nlw = $whNorm($lw);
                    if ($nlw !== '' && $nlw !== 'PENDING_RECEIPT') { $lWh = $nlw; break; }
                }
                $finalWh = $lWh !== '' ? $lWh : $gWh;
                $lq = $q($l);
                if ($lq <= 0) $lq = (float)($l['receivedQty'] ?? $l['receiveQty'] ?? $l['qtyReceived'] ?? 0);
                if ($lq <= 0 && isset($l['customBaseQty']) && (float)$l['customBaseQty'] > 0) {
                    $fTmp = $factor($l);
                    $lq = (float)$l['customBaseQty'] / ($fTmp > 0 ? $fTmp : 1.0);
                }
                if ($finalWh === '' || $finalWh === 'PENDING_RECEIPT' || $lq <= 0) continue;
                $fb = $parentPrices[$key($l)] ?? null;
                $push('actual', 'grn', $gDocNo, $no, $date($g), $l, $lq, $finalWh, 1, $party, $gc, $gr, 'استلام من فاتورة ' . $no, $fb);
                $rcvBase[$key($l)] = ($rcvBase[$key($l)] ?? 0) + $base($l, $lq);
            }
        }
        foreach (($p['items'] ?? []) as $l) {
            $ordB = $base($l, $q($l)); $k = $key($l); $use = min($ordB, $rcvBase[$k] ?? 0); $rcvBase[$k] = ($rcvBase[$k] ?? 0) - $use;
            $remB = $ordB - $use;
            if ($remB > 0.0001) {
                $f = $factor($l) ?: 1;
                $note = 'مطلوب ' . round($q($l), 2) . ' • مستلم ' . round($use / $f, 2) . ' • متبقي ' . round($remB / $f, 2) . ' ' . $unitOf($l);
                $push('pending_in', 'pending_in', $no, null, $date($p), $l, $remB / $f, 'PENDING_RECEIPT', 1, $party, $cur, $rate, $note);
            }
        }
    }
    // Emit any standalone / unmatched GRNs so no completed receipt ever disappears from warehouse stock
    foreach ($allGrns as $gi => $g) {
        if (!empty($consumedGrnIdx[$gi])) continue;
        [$gc, $gr] = $docCur($g);
        $gParty = (string)($g['supplierName'] ?? $g['vendorName'] ?? $g['supplier'] ?? 'استلام مخزني');
        $gWh = '';
        foreach ([$g['targetWarehouseId'] ?? '', $g['warehouseId'] ?? '', $g['warehouse'] ?? '', $g['warehouseName'] ?? ''] as $gw) {
            $ngw = $whNorm($gw);
            if ($ngw !== '' && $ngw !== 'PENDING_RECEIPT') { $gWh = $ngw; break; }
        }
        $gDocNo = (string)($g['receiptNo'] ?? $g['grnNo'] ?? $g['id'] ?? $g['invoiceNo'] ?? 'GRN');
        $gParent = trim((string)($g['originalInvoiceId'] ?? $g['originalInvoiceNo'] ?? $g['parentInvoiceNo'] ?? '')) ?: null;
        foreach (($g['items'] ?? $g['lines'] ?? []) as $l) {
            $lWh = '';
            foreach ([$l['targetWarehouseId'] ?? '', $l['warehouseId'] ?? '', $l['warehouse'] ?? '', $l['warehouseName'] ?? ''] as $lw) {
                $nlw = $whNorm($lw);
                if ($nlw !== '' && $nlw !== 'PENDING_RECEIPT') { $lWh = $nlw; break; }
            }
            $finalWh = $lWh !== '' ? $lWh : $gWh;
            $lq = $q($l);
            if ($lq <= 0) $lq = (float)($l['receivedQty'] ?? $l['receiveQty'] ?? $l['qtyReceived'] ?? 0);
            if ($lq <= 0 && isset($l['customBaseQty']) && (float)$l['customBaseQty'] > 0) {
                $fTmp = $factor($l);
                $lq = (float)$l['customBaseQty'] / ($fTmp > 0 ? $fTmp : 1.0);
            }
            if ($finalWh === '' || $finalWh === 'PENDING_RECEIPT' || $lq <= 0) continue;
            $push('actual', 'grn', $gDocNo, $gParent, $date($g), $l, $lq, $finalWh, 1, $gParty, $gc, $gr, 'استلام مخزني ' . ($gParent ? ('من فاتورة ' . $gParent) : 'مباشر'));
        }
    }

    // Sales, delivery notes (GDN), and sales returns
    $gdnBy = []; $allGdns = []; $consumedGdnIdx = [];
    foreach ($gdns as $gi => $g) {
        if (sl_doc_excluded($g)) continue;
        $allGdns[$gi] = $g;
        $refs = array_unique(array_filter(array_map(fn($v) => trim((string)$v), [
            $g['invoiceNo'] ?? '', $g['relatedInvoice'] ?? '', $g['invoiceId'] ?? '', $g['originalInvoiceId'] ?? ''
        ]), fn($v) => $v !== ''));
        foreach ($refs as $ref) $gdnBy[$ref][$gi] = $g;
    }
    // Sales warehouse priority (Rules 2027): line.deliveredWarehouseId > inv.deliveredWarehouse > line.warehouseId > inv.warehouseId
    $salesWh = function ($s, $l) {
        foreach ([$l['deliveredWarehouseId'] ?? '', $s['deliveredWarehouse'] ?? '', $l['warehouseId'] ?? '', $s['warehouseId'] ?? '', $s['warehouse'] ?? ''] as $w) if (trim((string)$w) !== '') return $w;
        return '';
    };
    foreach ($sales as $s) {
        if (sl_doc_excluded($s)) continue;
        $no = (string)($s['invoiceNo'] ?? $s['id'] ?? ''); $party = (string)($s['customerName'] ?? $s['customer'] ?? '');
        $invWh = $salesWh($s, []);
        [$cur, $rate] = $docCur($s);
        // Sales return -> actual stock in (+1)
        if (!empty($s['isReturn']) || ($s['type'] ?? '') === 'sales_return') {
            foreach (($s['items'] ?? []) as $l) {
                $push('actual', 'sale_return', $no, $s['originalInvoiceId'] ?? null, $date($s), $l, abs($q($l)), $salesWh($s, $l), 1, $party, $cur, $rate, 'مرتجع مبيعات');
            }
            continue;
        }
        // Match delivery notes (GDNs) FIRST so reserved/split invoices accurately reduce reserved qty when partially or fully delivered
        $parentPrices = [];
        foreach (($s['items'] ?? []) as $sl) { $sk = $key($sl); $pr = (float)($sl['price'] ?? $sl['unitPrice'] ?? 0); if (!isset($parentPrices[$sk]) && $pr > 0) $parentPrices[$sk] = $pr; }
        $sInvNo = trim((string)($s['invoiceNo'] ?? '')); $sId = trim((string)($s['id'] ?? ''));
        $notesMap = ($sInvNo !== '' ? ($gdnBy[$sInvNo] ?? []) : []) + ($sId !== '' ? ($gdnBy[$sId] ?? []) : []);
        foreach (array_keys($notesMap) as $dIdxHit) $consumedGdnIdx[$dIdxHit] = true;
        $notes = array_values($notesMap);
        if ($notes) {
            $delB = [];
            foreach ($notes as $g) {
                foreach (($g['items'] ?? $g['lines'] ?? []) as $l) {
                    $dq = $q($l);
                    if ($dq <= 0) $dq = (float)($l['deliveredQty'] ?? 0);
                    if ($dq <= 0 && isset($l['customBaseQty']) && (float)$l['customBaseQty'] > 0) {
                        $fTmpD = $factor($l);
                        $dq = (float)$l['customBaseQty'] / ($fTmpD > 0 ? $fTmpD : 1.0);
                    }
                    if ($dq <= 0) continue;
                    $fb = $parentPrices[$key($l)] ?? null;
                    $push('actual', 'gdn', (string)($g['id'] ?? $g['deliveryNo'] ?? ''), $no, $date($g), $l, $dq, $l['warehouseId'] ?? $l['warehouse'] ?? $g['warehouseId'] ?? $g['warehouse'] ?? $invWh, -1, $party, $cur, $rate, 'تسليم لفاتورة ' . $no, $fb);
                    $delB[$key($l)] = ($delB[$key($l)] ?? 0) + $base($l, $dq);
                }
            }
            foreach (($s['items'] ?? []) as $l) {
                $ordB = $base($l, $q($l)); $k = $key($l); $use = min($ordB, $delB[$k] ?? 0); $delB[$k] = ($delB[$k] ?? 0) - $use;
                $remB = $ordB - $use;
                if ($remB > 0.0001) {
                    $f = $factor($l) ?: 1;
                    $note = 'فاتورة ' . round($q($l), 2) . ' • مُسلَّم ' . round($use / $f, 2) . ' • متبقي محجوز ' . round($remB / $f, 2) . ' ' . $unitOf($l);
                    $push('reserved', 'reserved', $no, null, $date($s), $l, $remB / $f, $salesWh($s, $l), -1, $party, $cur, $rate, $note);
                }
            }
            continue;
        }
        // Reserved sales invoice (with no delivery notes yet) -> full reserved bucket
        if (($s['status'] ?? '') === 'reserved') {
            foreach (($s['items'] ?? []) as $l) {
                $push('reserved', 'reserved', $no, null, $date($s), $l, abs($q($l)), $salesWh($s, $l), -1, $party, $cur, $rate, 'فاتورة حجز مبيعات');
            }
            continue;
        }
        $st = strtolower(trim((string)($s['deliveryStatus'] ?? $s['status'] ?? '')));
        $isPendingSplit = in_array($st, ['pending_delivery', 'pending', 'split_pending', 'awaiting_delivery', 'undelivered'], true)
            || (!empty($s['isSplit']) && empty($s['isDelivered']) && in_array($st, ['', 'split'], true));
        $isPartialDel = in_array($st, ['partial', 'partial_delivery', 'partially_delivered'], true);
        foreach (($s['items'] ?? []) as $l) {
            $wh = $salesWh($s, $l); $o = $q($l);
            if ($isPendingSplit) {
                $push('reserved', 'reserved', $no, null, $date($s), $l, $o, $wh, -1, $party, $cur, $rate, 'حجز كامل قيد التسليم/التقسيم: ' . round($o, 2) . ' ' . $unitOf($l));
                continue;
            }
            if ($isPartialDel) {
                $d = min($o, (float)($l['deliveredQty'] ?? 0));
                $push('actual', 'sale', $no, null, $date($s), $l, $d, $wh, -1, $party, $cur, $rate, 'تسليم جزئي من فاتورة ' . $no);
                if ($o - $d > 0.0001) $push('reserved', 'reserved', $no, null, $date($s), $l, $o - $d, $wh, -1, $party, $cur, $rate, 'فاتورة ' . round($o, 2) . ' • مُسلَّم ' . round($d, 2) . ' • متبقي محجوز ' . round($o - $d, 2) . ' ' . $unitOf($l));
                continue;
            }
            $push('actual', 'sale', $no, null, $date($s), $l, $o, $wh, -1, $party, $cur, $rate, 'بيع مباشر وتسليم فوري');
        }
    }
    // Emit any standalone / unmatched GDNs so no completed sales delivery ever disappears from stock reports
    foreach ($allGdns as $gi => $g) {
        if (!empty($consumedGdnIdx[$gi])) continue;
        [$gc, $gr] = $docCur($g);
        $gParty = (string)($g['customerName'] ?? $g['customer'] ?? 'تسليم مخزني');
        $gDocNo = (string)($g['deliveryNo'] ?? $g['id'] ?? 'DLV');
        $gParent = trim((string)($g['invoiceNo'] ?? $g['relatedInvoice'] ?? $g['invoiceId'] ?? '')) ?: null;
        foreach (($g['items'] ?? $g['lines'] ?? []) as $l) {
            $dq = $q($l);
            if ($dq <= 0) $dq = (float)($l['deliveredQty'] ?? 0);
            if ($dq <= 0 && isset($l['customBaseQty']) && (float)$l['customBaseQty'] > 0) {
                $fTmpD = $factor($l);
                $dq = (float)$l['customBaseQty'] / ($fTmpD > 0 ? $fTmpD : 1.0);
            }
            if ($dq <= 0) continue;
            $dWh = $l['warehouseId'] ?? $l['warehouse'] ?? $g['warehouseId'] ?? $g['warehouse'] ?? $defaultWhId;
            $push('actual', 'gdn', $gDocNo, $gParent, $date($g), $l, $dq, $dWh, -1, $gParty, $gc, $gr, 'تسليم مبيعات ' . ($gParent ? ('لفاتورة ' . $gParent) : 'مباشر'));
        }
    }
    // Dedicated reserved_sales table (active reservations not yet converted/cancelled)
    foreach ($resSales as $rs) {
        if (sl_doc_excluded($rs)) continue;
        $st = strtolower((string)($rs['status'] ?? 'active'));
        if (in_array($st, ['cancelled', 'converted', 'completed', 'closed', 'delivered', 'admin_closed'], true)) continue;
        $no = (string)($rs['reservationNo'] ?? $rs['invoiceNo'] ?? $rs['id'] ?? 'RES');
        $party = (string)($rs['customerName'] ?? $rs['customer'] ?? '');
        $rWh = $rs['warehouseId'] ?? $rs['warehouse'] ?? '';
        [$cur, $rate] = $docCur($rs);
        foreach (($rs['items'] ?? []) as $l) {
            $rem = isset($l['remainingQty']) ? (float)$l['remainingQty'] : max(0, $q($l) - (float)($l['deliveredQty'] ?? 0));
            if ($rem > 0.0001) $push('reserved', 'reserved', $no, null, $date($rs), $l, $rem, $l['warehouseId'] ?? $rWh, -1, $party, $cur, $rate, 'حجز مبيعات نشط');
        }
    }

    // Warehouse transfers (stock_transfers + warehouse_transfers)
    foreach ($transfers as $tr) {
        if (sl_doc_excluded($tr)) continue;
        $no = (string)($tr['transferNo'] ?? $tr['id'] ?? 'TRF');
        if ($no !== '') $seenAdjDocs[$no] = true;
        $fromWh = trim((string)($tr['fromWarehouseId'] ?? '')) ?: (trim((string)($tr['fromWarehouse'] ?? '')) ?: trim((string)($tr['fromName'] ?? '')));
        $toWh = trim((string)($tr['toWarehouseId'] ?? '')) ?: (trim((string)($tr['toWarehouse'] ?? '')) ?: trim((string)($tr['toName'] ?? '')));
        $trItems = (!empty($tr['items']) && is_array($tr['items'])) ? $tr['items'] : ((!empty($tr['itemId']) || !empty($tr['itemName']) || !empty($tr['name'])) ? [$tr] : []);
        foreach ($trItems as $l) {
            $qv = abs($q($l)); if ($qv <= 0.0001) continue;
            if ($fromWh) $push('actual', 'transfer_out', $no, null, $date($tr), $l, $qv, $fromWh, -1, 'تحويل مخزني', 'SDG', 1.0, 'تحويل صادر إلى ' . $toWh);
            if ($toWh) $push('actual', 'transfer_in', $no, null, $date($tr), $l, $qv, $toWh, 1, 'تحويل مخزني', 'SDG', 1.0, 'تحويل وارد من ' . $fromWh);
        }
    }

    // Inventory table adjustments & transfers (so adjustments/transfers saved directly in `inventory` table are reflected with zero card_diff)
    foreach ($inventoryRows as $ir) {
        if (!is_array($ir) || sl_doc_excluded($ir)) continue;
        $irType = strtolower(trim((string)($ir['type'] ?? $ir['movementType'] ?? $ir['mv_type'] ?? '')));
        $isAdj = !empty($ir['isAdjustment']) || in_array($irType, ['adjustment', 'stocktake_adjustment', 'stock_adjustment', 'damage', 'shrinkage'], true);
        $isTrf = !empty($ir['isTransfer']) || in_array($irType, ['transfer', 'transfer_in', 'transfer_out', 'warehouse_transfer'], true);
        if (!$isAdj && !$isTrf) continue;
        $docNo = (string)($ir['voucherNo'] ?? $ir['refNo'] ?? $ir['transferNo'] ?? $ir['docNo'] ?? $ir['id'] ?? '');
        if ($docNo !== '' && isset($seenAdjDocs[$docNo])) continue;
        if ($docNo !== '') $seenAdjDocs[$docNo] = true;
        $dtIr = $date($ir);
        if (!empty($ir['items']) && is_array($ir['items'])) {
            foreach ($ir['items'] as $l) {
                $qv = $q($l);
                if (abs($qv) <= 0.00001) continue;
                if ($isTrf) {
                    $fW = $ir['fromWarehouseId'] ?? $ir['fromWarehouse'] ?? '';
                    $tW = $ir['toWarehouseId'] ?? $ir['toWarehouse'] ?? '';
                    if ($fW) $push('actual', 'transfer_out', $docNo ?: 'TRF-INV', null, $dtIr, $l, abs($qv), $fW, -1, 'تحويل مخزني', 'SDG', 1.0, 'تحويل صادر (سجل المخزون)');
                    if ($tW) $push('actual', 'transfer_in', $docNo ?: 'TRF-INV', null, $dtIr, $l, abs($qv), $tW, 1, 'تحويل مخزني', 'SDG', 1.0, 'تحويل وارد (سجل المخزون)');
                } else {
                    $wh = $l['warehouseId'] ?? $ir['warehouseId'] ?? $ir['warehouse'] ?? $defaultWhId;
                    $push('actual', 'adjustment', $docNo ?: 'ADJ-INV', null, $dtIr, $l, abs($qv), $wh, $qv >= 0 ? 1 : -1, 'تسوية جردية', 'SDG', 1.0, (string)($ir['notes'] ?? 'تسوية من جدول المخزون'));
                }
            }
        } else {
            $qv = (float)($ir['diff'] ?? $ir['delta'] ?? $ir['quantity'] ?? $ir['qty'] ?? 0);
            if (abs($qv) <= 0.00001) continue;
            $lineIr = ['itemId' => $ir['itemId'] ?? $ir['productId'] ?? '', 'name' => $ir['itemName'] ?? $ir['name'] ?? '', 'quantity' => abs($qv), 'factor' => (float)($ir['factor'] ?? 1) ?: 1.0, 'price' => isset($ir['costPrice']) ? (float)$ir['costPrice'] : null];
            if ($isTrf) {
                $fW = $ir['fromWarehouseId'] ?? $ir['fromWarehouse'] ?? ($irType === 'transfer_out' ? ($ir['warehouseId'] ?? $ir['warehouse'] ?? '') : '');
                $tW = $ir['toWarehouseId'] ?? $ir['toWarehouse'] ?? ($irType === 'transfer_in' ? ($ir['warehouseId'] ?? $ir['warehouse'] ?? '') : '');
                if ($fW) $push('actual', 'transfer_out', $docNo ?: 'TRF-INV', null, $dtIr, $lineIr, abs($qv), $fW, -1, 'تحويل مخزني', 'SDG', 1.0, 'تحويل صادر');
                if ($tW) $push('actual', 'transfer_in', $docNo ?: 'TRF-INV', null, $dtIr, $lineIr, abs($qv), $tW, 1, 'تحويل مخزني', 'SDG', 1.0, 'تحويل وارد');
            } else {
                $wh = $ir['warehouseId'] ?? $ir['warehouse'] ?? $defaultWhId;
                $push('actual', 'adjustment', $docNo ?: 'ADJ-INV', null, $dtIr, $lineIr, abs($qv), $wh, $qv >= 0 ? 1 : -1, 'تسوية جردية', 'SDG', 1.0, (string)($ir['notes'] ?? 'تسوية مخزنية'));
            }
        }
    }
    return $mv;
}

function sl_rebuild(PDO $pdo, int $tenant): int {
    sl_ensure_schema($pdo);
    $rate = sl_get_usd_rate($pdo, $tenant);
    $pur = sl_load($pdo, 'purchase_invoices', $tenant);
    $seenPur = [];
    foreach ($pur as $p) {
        foreach ([$p['id'] ?? '', $p['invoiceNo'] ?? ''] as $k) { $k = trim((string)$k); if ($k !== '') $seenPur[$k] = true; }
    }
    foreach (sl_load($pdo, 'purchase_receipts', $tenant) as $gr) {
        $gid = trim((string)($gr['id'] ?? $gr['receiptNo'] ?? $gr['invoiceNo'] ?? ''));
        if ($gid !== '' && !isset($seenPur[$gid])) { $seenPur[$gid] = true; $gr['id'] = $gid; $gr['isGRN'] = true; $pur[] = $gr; }
    }
    foreach (sl_load($pdo, 'purchase_returns', $tenant) as $pr) {
        if (!empty($pr['reversed'])) continue;
        $rid = trim((string)($pr['id'] ?? $pr['returnNo'] ?? $pr['invoiceNo'] ?? ''));
        if ($rid !== '' && !isset($seenPur[$rid])) { $seenPur[$rid] = true; $pr['id'] = $rid; $pr['invoiceNo'] = $rid; $pr['isReturn'] = true; $pur[] = $pr; }
    }
    $sales = sl_load($pdo, 'sales_invoices', $tenant);
    $seenSal = [];
    foreach ($sales as $s) {
        foreach ([$s['id'] ?? '', $s['invoiceNo'] ?? ''] as $k) { $k = trim((string)$k); if ($k !== '') $seenSal[$k] = true; }
    }
    foreach (sl_load($pdo, 'sales_returns', $tenant) as $sr) {
        if (!empty($sr['reversed'])) continue;
        $rid = trim((string)($sr['id'] ?? $sr['returnNo'] ?? $sr['invoiceNo'] ?? ''));
        if ($rid !== '' && !isset($seenSal[$rid])) { $seenSal[$rid] = true; $sr['id'] = $rid; $sr['invoiceNo'] = $rid; $sr['isReturn'] = true; $sales[] = $sr; }
    }
    $mv = sl_derive(
        sl_load($pdo, 'items', $tenant),
        sl_load($pdo, 'warehouses', $tenant),
        $pur,
        $sales,
        sl_load($pdo, 'delivery_notes', $tenant),
        $rate,
        sl_load($pdo, 'reserved_sales', $tenant),
        sl_load_transfers($pdo, $tenant),
        sl_load($pdo, 'inventory', $tenant)
    );
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM stock_movements WHERE tenant_id = ?")->execute([$tenant]);
        $cols = ['bucket', 'mv_type', 'doc_no', 'parent_no', 'mv_date', 'item_id', 'item_name', 'warehouse_id', 'qty', 'unit', 'factor', 'qty_base', 'base_unit', 'unit_cost', 'party', 'currency', 'exchange_rate', 'base_unit_cost', 'line_value', 'notes'];
        foreach (array_chunk($mv, 250) as $chunk) {
            $ph = []; $vals = [];
            foreach ($chunk as $m) { $ph[] = '(?' . str_repeat(',?', count($cols)) . ')'; $vals[] = $tenant; foreach ($cols as $c) $vals[] = $m[$c]; }
            $pdo->prepare("INSERT INTO stock_movements (tenant_id," . implode(',', $cols) . ") VALUES " . implode(',', $ph))->execute($vals);
        }
        $pdo->prepare("REPLACE INTO stock_ledger_meta (tenant_id, built_at, src_sig, rows_count) VALUES (?, NOW(), ?, ?)")->execute([$tenant, sl_source_signature($pdo, $tenant), count($mv)]);
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    return count($mv);
}

/** Auto-sync MySQL `items` card stock maps (`stock[wh]`, `currentStock`, `quantity`) directly from authoritative `stock_movements` so item accounting & all reports stay 100% identical with zero drift. */
function sl_sync_item_cards_from_ledger(PDO $pdo, int $tenant): int {
    $st = $pdo->prepare("SELECT item_id, warehouse_id, bucket, ROUND(SUM(qty_base), 4) q FROM stock_movements WHERE tenant_id = ? AND bucket IN ('actual','pending_in') GROUP BY item_id, warehouse_id, bucket");
    $st->execute([$tenant]);
    $byItem = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $iid = (string)$r['item_id']; if ($iid === '') continue;
        $wh = (string)$r['warehouse_id']; $q = (float)$r['q'];
        if ($r['bucket'] === 'pending_in') {
            $byItem[$iid]['PENDING_RECEIPT'] = round(($byItem[$iid]['PENDING_RECEIPT'] ?? 0.0) + $q, 4);
        } elseif ($wh !== '' && $wh !== 'PENDING_RECEIPT') {
            $byItem[$iid][$wh] = round(($byItem[$iid][$wh] ?? 0.0) + $q, 4);
        }
    }
    $stIt = $pdo->prepare("SELECT id, frontend_id, data FROM items WHERE tenant_id = ? AND (is_deleted = 0 OR is_deleted IS NULL)");
    $stIt->execute([$tenant]);
    $updated = 0;
    foreach ($stIt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $d = json_decode((string)$row['data'], true); if (!is_array($d)) continue;
        $iid = trim((string)($d['id'] ?? $row['frontend_id'] ?? '')); if ($iid === '') continue;
        $targetMap = $byItem[$iid] ?? [];
        $realTot = 0.0;
        foreach ($targetMap as $wk => $wv) { if ($wk !== 'PENDING_RECEIPT') $realTot += (float)$wv; }
        $realTot = round($realTot, 4);
        $curStock = is_array($d['stock'] ?? null) ? $d['stock'] : [];
        $curTot = round((float)($d['currentStock'] ?? $d['quantity'] ?? 0), 4);
        $diff = abs($curTot - $realTot) > 0.0005;
        if (!$diff) {
            $allKeys = array_unique(array_merge(array_keys($curStock), array_keys($targetMap)));
            foreach ($allKeys as $k) {
                if (abs((float)($curStock[$k] ?? 0) - (float)($targetMap[$k] ?? 0)) > 0.0005) { $diff = true; break; }
            }
        }
        if (!$diff) continue;
        $d['stock'] = $targetMap;
        $d['currentStock'] = $realTot;
        $d['quantity'] = $realTot;
        $pdo->prepare("UPDATE items SET data = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $row['id'], $tenant]);
        $updated++;
    }
    if ($updated > 0) {
        try {
            $pdo->prepare("UPDATE stock_ledger_meta SET src_sig = ? WHERE tenant_id = ?")->execute([sl_source_signature($pdo, $tenant), $tenant]);
        } catch (Throwable $eS) {}
    }
    return $updated;
}

function sl_ensure_fresh(PDO $pdo, int $tenant): array {
    sl_ensure_schema($pdo);
    $sig = sl_source_signature($pdo, $tenant);
    $st = $pdo->prepare("SELECT built_at, src_sig, rows_count FROM stock_ledger_meta WHERE tenant_id = ?"); $st->execute([$tenant]);
    $meta = $st->fetch(PDO::FETCH_ASSOC);
    if (!$meta || $meta['src_sig'] !== $sig) { $n = sl_rebuild($pdo, $tenant); return ['rebuilt' => true, 'rows' => $n, 'built_at' => date('Y-m-d H:i:s')]; }
    return ['rebuilt' => false, 'rows' => (int)$meta['rows_count'], 'built_at' => $meta['built_at']];
}

/** Build per-item valuation metadata (cost/base, sell/base, category, units, card stock). */
function sl_item_catalog(PDO $pdo, int $tenant): array {
    $items = sl_load($pdo, 'items', $tenant);
    // Weighted average purchase cost & latest selling price from RECEIVED actual movements only (excludes unreceived pending_in)
    $st = $pdo->prepare("SELECT item_id,
        SUM(CASE WHEN bucket = 'actual' AND mv_type IN ('purchase','grn') AND base_unit_cost > 0 AND base_unit_cost < 100000000 THEN ABS(qty_base) * base_unit_cost ELSE 0 END) pur_val,
        SUM(CASE WHEN bucket = 'actual' AND mv_type IN ('purchase','grn') AND base_unit_cost > 0 AND base_unit_cost < 100000000 THEN ABS(qty_base) ELSE 0 END) pur_qty,
        SUM(CASE WHEN mv_type IN ('sale','gdn','reserved') AND base_unit_cost > 0 AND base_unit_cost < 100000000 THEN ABS(qty_base) * base_unit_cost ELSE 0 END) sal_val,
        SUM(CASE WHEN mv_type IN ('sale','gdn','reserved') AND base_unit_cost > 0 AND base_unit_cost < 100000000 THEN ABS(qty_base) ELSE 0 END) sal_qty,
        MAX(CASE WHEN bucket = 'actual' AND mv_type IN ('sale','gdn') THEN mv_date ELSE NULL END) last_sale,
        MAX(CASE WHEN bucket = 'actual' AND mv_type IN ('purchase','grn') THEN mv_date ELSE NULL END) last_pur
        FROM stock_movements WHERE tenant_id = ? GROUP BY item_id");
    $st->execute([$tenant]);
    $mvAgg = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $mvAgg[(string)$r['item_id']] = $r;

    $mvUnits = [];
    try {
        $stMu = $pdo->prepare("SELECT item_id, unit, MAX(factor) f FROM stock_movements WHERE tenant_id = ? AND unit IS NOT NULL AND unit <> '' GROUP BY item_id, unit");
        $stMu->execute([$tenant]);
        foreach ($stMu->fetchAll(PDO::FETCH_ASSOC) as $mu) {
            $mvUnits[(string)$mu['item_id']][] = ['name' => trim((string)$mu['unit']), 'factor' => max(0.000001, (float)$mu['f'])];
        }
    } catch (Throwable $eMu) {}

    $normCatU = static function (string $s): string {
        return str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], mb_strtolower(trim($s), 'UTF-8'));
    };
    $cat = [];
    foreach ($items as $it) {
        $id = (string)($it['id'] ?? ''); if ($id === '') continue;
        $cl = sl_classify_item($it);
        $baseUnit = trim((string)($it['baseUnit'] ?? $it['unit'] ?? ''));
        $units = []; $seenU = [];
        if ($baseUnit !== '') { $units[] = ['name' => $baseUnit, 'factor' => 1.0]; $seenU[$normCatU($baseUnit)] = true; }
        $rawUList = array_merge(
            is_array($it['unitsArray'] ?? null) ? $it['unitsArray'] : [],
            is_array($it['units'] ?? null) ? $it['units'] : [],
            is_array($it['unitConversions'] ?? null) ? $it['unitConversions'] : []
        );
        foreach ($rawUList as $u) {
            if (!is_array($u)) continue;
            $un = trim((string)($u['name'] ?? $u['unitName'] ?? $u['unit'] ?? ''));
            $uf = (float)($u['factor'] ?? $u['equiv'] ?? $u['conversionFactor'] ?? $u['ratio'] ?? 0);
            $nk = $normCatU($un);
            if ($un !== '' && $uf > 0 && !isset($seenU[$nk])) { $units[] = ['name' => $un, 'factor' => $uf]; $seenU[$nk] = true; }
        }
        foreach (($mvUnits[$id] ?? []) as $mu) {
            $nk = $normCatU($mu['name']);
            if ($mu['name'] !== '' && $mu['factor'] > 0 && !isset($seenU[$nk])) { $units[] = $mu; $seenU[$nk] = true; }
        }
        $m = $mvAgg[$id] ?? null;
        // Cost per 1 base unit (SDG): prioritize ledger weighted avg, then card averageCost, then lastPurchaseCost normalized, then sane costPrice
        $avgCost = 0.0; $costSrc = 'none';
        if ($m && (float)$m['pur_qty'] > 0 && (float)$m['pur_val'] > 0) {
            $avgCost = (float)$m['pur_val'] / (float)$m['pur_qty']; $costSrc = 'ledger_wavg';
        } elseif (!empty($it['averageCost']) && (float)$it['averageCost'] > 0 && (float)$it['averageCost'] < 100000000) {
            $avgCost = (float)$it['averageCost']; $costSrc = 'card_avg';
        } elseif (!empty($it['lastPurchaseCost']) && (float)$it['lastPurchaseCost'] > 0 && (float)$it['lastPurchaseCost'] < 100000000) {
            $lpu = trim((string)($it['lastPurchaseUnit'] ?? '')); $lf = 1.0;
            foreach ($units as $u) if ($u['name'] === $lpu) { $lf = $u['factor']; break; }
            $avgCost = (float)$it['lastPurchaseCost'] / ($lf > 0 ? $lf : 1.0); $costSrc = 'card_last';
        } elseif (!empty($it['costPrice']) && (float)$it['costPrice'] > 0 && (float)$it['costPrice'] < 100000000) {
            $avgCost = (float)$it['costPrice']; $costSrc = 'card_cost';
        } elseif (!empty($it['purchasePrice']) && (float)$it['purchasePrice'] > 0 && (float)$it['purchasePrice'] < 100000000) {
            $avgCost = (float)$it['purchasePrice']; $costSrc = 'card_pur';
        }
        // Selling price per 1 base unit (SDG): card sellingPrice/salePrice/price, fallback to ledger weighted avg sale price
        $sellPrice = 0.0; $sellSrc = 'none';
        $cardSell = (float)($it['sellingPrice'] ?? $it['salePrice'] ?? $it['price'] ?? 0);
        if ($cardSell > 0 && $cardSell < 100000000) {
            $sellPrice = $cardSell; $sellSrc = 'card';
        } elseif ($m && (float)$m['sal_qty'] > 0 && (float)$m['sal_val'] > 0) {
            $sellPrice = (float)$m['sal_val'] / (float)$m['sal_qty']; $sellSrc = 'ledger_wavg';
        }
        $cat[$id] = [
            'id' => $id, 'name' => (string)($it['name'] ?? ''), 'baseUnit' => $baseUnit, 'units' => $units,
            'category' => $cl['category'], 'sub_category' => $cl['sub_category'], 'cat_source' => $cl['source'],
            'avg_cost_base' => round($avgCost, 6), 'cost_source' => $costSrc,
            'sell_price_base' => round($sellPrice, 6), 'sell_source' => $sellSrc,
            'min_limit' => (float)($it['minLimit'] ?? $it['reorderLevel'] ?? 0),
            'card_stock' => is_array($it['stock'] ?? null) ? $it['stock'] : [],
            'last_sale' => $m['last_sale'] ?? null, 'last_purchase' => $m['last_pur'] ?? null,
            'pur_val_total' => round((float)($m['pur_val'] ?? 0), 2), 'sal_val_total' => round((float)($m['sal_val'] ?? 0), 2)
        ];
    }
    return $cat;
}

function sl_balances(PDO $pdo, int $tenant, ?string $item = null, ?string $wh = null, ?string $catFilter = null, ?string $from = null, ?string $to = null): array {
    $catalog = sl_item_catalog($pdo, $tenant);
    // Closing/actual/reserved/pending are cumulative up to `to` (no from-filter); period in/out/moves use the from-filter
    $pc = $from ? "(mv_date IS NULL OR mv_date >= " . $pdo->quote($from) . ")" : "(1=1)";
    $sql = "SELECT item_id, MAX(item_name) item_name, warehouse_id, MAX(base_unit) base_unit,
              ROUND(SUM(CASE WHEN bucket='actual' THEN qty_base ELSE 0 END),4) actual,
              ROUND(SUM(CASE WHEN bucket='actual' AND NOT $pc THEN qty_base ELSE 0 END),4) opening_base,
              ROUND(SUM(CASE WHEN bucket='pending_in' THEN qty_base ELSE 0 END),4) pending_in,
              ROUND(-SUM(CASE WHEN bucket='reserved' THEN qty_base ELSE 0 END),4) reserved,
              ROUND(SUM(CASE WHEN bucket='actual' AND qty_base>0 AND $pc THEN qty_base ELSE 0 END),4) total_in,
              ROUND(-SUM(CASE WHEN bucket='actual' AND qty_base<0 AND $pc THEN qty_base ELSE 0 END),4) total_out,
              ROUND(SUM(CASE WHEN bucket='actual' AND qty_base>0 AND $pc THEN COALESCE(line_value,0) ELSE 0 END),2) total_in_val,
              ROUND(SUM(CASE WHEN bucket='actual' AND qty_base<0 AND $pc THEN COALESCE(line_value,0) ELSE 0 END),2) total_out_val,
              SUM(CASE WHEN $pc THEN 1 ELSE 0 END) moves_count, MAX(CASE WHEN $pc THEN mv_date ELSE NULL END) last_move
            FROM stock_movements WHERE tenant_id = ?";
    $args = [$tenant];
    if ($item) { $sql .= " AND item_id = ?"; $args[] = $item; }
    if ($wh) { $sql .= " AND warehouse_id = ?"; $args[] = $wh; }
    if ($to) { $sql .= " AND (mv_date IS NULL OR mv_date <= ?)"; $args[] = $to; }
    $st = $pdo->prepare($sql . " GROUP BY item_id, warehouse_id ORDER BY item_name, warehouse_id"); $st->execute($args);
    $rows = []; $today = new DateTimeImmutable('today');
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $id = (string)$r['item_id']; $meta = $catalog[$id] ?? null;
        $category = $meta['category'] ?? 'أصناف عامة';
        if ($catFilter && $category !== $catFilter) continue;
        $actual = round((float)$r['actual'], 4);
        $pending = round((float)$r['pending_in'], 4);
        $reserved = round((float)$r['reserved'], 4);
        $avail = round($actual - $reserved, 4);
        $avgC = (float)($meta['avg_cost_base'] ?? 0);
        $sellP = (float)($meta['sell_price_base'] ?? 0);
        $costVal = round($actual * $avgC, 2);
        $mktVal = round($actual * $sellP, 2);
        $expProfit = ($sellP > 0 && $avgC > 0) ? round($mktVal - $costVal, 2) : 0.0;
        $marginPct = ($sellP > 0 && $avgC > 0) ? round((($sellP - $avgC) / $sellP) * 100, 1) : 0.0;
        $cardQty = isset($meta['card_stock'][$r['warehouse_id']]) ? (float)$meta['card_stock'][$r['warehouse_id']] : 0.0;
        $daysSince = null;
        if (!empty($r['last_move'])) { try { $daysSince = (int)$today->diff(new DateTimeImmutable($r['last_move']))->format('%a'); } catch (Throwable $e) {} }
        $r['opening_qty'] = round((float)$r['opening_base'], 4);
        $r['period_in'] = round((float)$r['total_in'], 4);
        $r['period_out'] = round((float)$r['total_out'], 4);
        $r['closing_qty'] = $actual;
        $r['actual_qty'] = $actual;
        $r['reserved_qty'] = $reserved;
        $r['available'] = $avail;
        $r['available_to_sell'] = $avail;
        $r['category'] = $category;
        $r['sub_category'] = $meta['sub_category'] ?? '';
        $r['avg_cost_base'] = round($avgC, 4);
        $r['sell_price_base'] = round($sellP, 4);
        $r['cost_value'] = $costVal;
        $r['market_value'] = $mktVal;
        $r['expected_profit'] = $expProfit;
        $r['margin_pct'] = $marginPct;
        $r['pending_in_value'] = round($pending * $avgC, 2);
        $r['reserved_value'] = round($reserved * ($sellP > 0 ? $sellP : $avgC), 2);
        $r['available_value'] = round($avail * $avgC, 2);
        $r['card_actual'] = round($cardQty, 4);
        $r['card_diff'] = round($cardQty - $actual, 4);
        $r['min_limit'] = (float)($meta['min_limit'] ?? 0);
        $r['days_since_move'] = $daysSince;
        $rows[] = $r;
    }
        return $rows;
}

/** 2-Stage Split/Delivery Governance check: returns exact actual_qty, reserved_qty, available_to_sell & allow verdict. */
function sl_check_available_to_sell(PDO $pdo, int $tenant, string $itemId, ?string $whId, float $requestedBaseQty, bool $allowNegative = false): array {
    sl_ensure_fresh($pdo, $tenant);
    $rows = sl_balances($pdo, $tenant, $itemId, $whId !== '' ? $whId : null);
    $actual = 0.0; $reserved = 0.0; $pendingIn = 0.0;
    foreach ($rows as $r) {
        if (($r['warehouse_id'] ?? '') === 'PENDING_RECEIPT') {
            $pendingIn += (float)($r['pending_in'] ?? 0);
            continue;
        }
        $actual += (float)($r['actual_qty'] ?? $r['actual'] ?? 0);
        $reserved += (float)($r['reserved_qty'] ?? $r['reserved'] ?? 0);
    }
    $actual = round($actual, 4);
    $reserved = round($reserved, 4);
    $availToSell = round($actual - $reserved, 4);
    $req = round(max(0.0, $requestedBaseQty), 4);
    $shortage = round(max(0.0, $req - $availToSell), 4);
    $allowed = $allowNegative || ($req <= $availToSell + 0.0001);
    return [
        'allowed' => $allowed,
        'item_id' => $itemId,
        'warehouse_id' => $whId ?: '',
        'actual_qty' => $actual,
        'reserved_qty' => $reserved,
        'available_to_sell' => $availToSell,
        'pending_in_qty' => round($pendingIn, 4),
        'requested_qty' => $req,
        'shortage' => $shortage
    ];
}

function sl_item_card(PDO $pdo, int $tenant, string $item, ?string $wh = null, ?string $from = null, ?string $to = null): array {
    $sql = "SELECT * FROM stock_movements WHERE tenant_id = ? AND item_id = ? AND bucket = 'actual'"; $args = [$tenant, $item];
    if ($wh) { $sql .= " AND warehouse_id = ?"; $args[] = $wh; }
    $st = $pdo->prepare($sql . " ORDER BY COALESCE(mv_date,'0000-00-00'), id"); $st->execute($args);
    $run = 0; $opening = 0; $out = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $m) {
        if ($from && $m['mv_date'] && $m['mv_date'] < $from) { $opening += (float)$m['qty_base']; $run += (float)$m['qty_base']; continue; }
        if ($to && $m['mv_date'] && $m['mv_date'] > $to) continue;
        $run += (float)$m['qty_base']; $m['running_base'] = round($run, 4); $out[] = $m;
    }
    return ['opening_base' => round($opening, 4), 'closing_base' => round($run, 4), 'movements' => $out];
}

/** Right-click drill-down statement + Arabic Smart Guide narrative for any column/cell. */
function sl_drilldown(PDO $pdo, int $tenant, string $mode, ?string $item, ?string $wh, ?string $cat, ?string $from, ?string $to, array $whNames): array {
    $catalog = sl_item_catalog($pdo, $tenant);
    $conds = ["tenant_id = ?"]; $args = [$tenant];
    if ($item) { $conds[] = "item_id = ?"; $args[] = $item; }
    if ($wh && $mode !== 'pending_in') { $conds[] = "warehouse_id = ?"; $args[] = $wh; }
    // Opening as of `from` so the running balance does not restart at 0 (same as sl_item_card)
    $openAct = 0.0; $openRes = 0.0; $openPend = 0.0;
    if ($from) {
        $os = $pdo->prepare("SELECT bucket, item_id, SUM(qty_base) q FROM stock_movements WHERE " . implode(' AND ', $conds) . " AND mv_date IS NOT NULL AND mv_date < ? GROUP BY bucket, item_id");
        $os->execute(array_merge($args, [$from]));
        foreach ($os->fetchAll(PDO::FETCH_ASSOC) as $o) {
            if ($cat && (($catalog[(string)$o['item_id']]['category'] ?? 'أصناف عامة') !== $cat)) continue;
            if ($o['bucket'] === 'actual') $openAct += (float)$o['q']; elseif ($o['bucket'] === 'reserved') $openRes += (float)$o['q']; elseif ($o['bucket'] === 'pending_in') $openPend += (float)$o['q'];
        }
    }
    if ($from) { $conds[] = "(mv_date IS NULL OR mv_date >= ?)"; $args[] = $from; }
    if ($to) { $conds[] = "(mv_date IS NULL OR mv_date <= ?)"; $args[] = $to; }

    $modeLabels = [
        'all' => 'كشف الحركة الشامل للصنف',
        'actual' => 'كشف حركة الرصيد الفعلي (الوارد والصادر المنفّذ)',
        'in' => 'كشف حركات الوارد (المشتريات وأذونات الاستلام)',
        'out' => 'كشف حركات الصادر (المبيعات وأذونات التسليم)',
        'reserved' => 'كشف المحجوز وقيد التسليم للعملاء',
        'pending_in' => 'كشف البضاعة قيد الاستلام من الموردين',
        'available' => 'تحليل وكشف الرصيد المتاح للبيع (الفعلي − المحجوز)',
        'warehouse' => 'كشف حركة وتقييم المخزن بالكامل'
    ];
    if ($mode === 'actual') { $conds[] = "bucket = 'actual'"; }
    elseif ($mode === 'in') { $conds[] = "bucket = 'actual' AND qty_base > 0"; }
    elseif ($mode === 'out') { $conds[] = "bucket = 'actual' AND qty_base < 0"; }
    elseif ($mode === 'reserved') { $conds[] = "bucket = 'reserved'"; }
    elseif ($mode === 'pending_in') { $conds[] = "bucket = 'pending_in'"; }
    elseif ($mode === 'available') { $conds[] = "bucket IN ('actual','reserved')"; }

    $st = $pdo->prepare("SELECT * FROM stock_movements WHERE " . implode(' AND ', $conds) . " ORDER BY COALESCE(mv_date,'0000-00-00'), id LIMIT 1500");
    $st->execute($args);
    $raw = $st->fetchAll(PDO::FETCH_ASSOC);

    $rows = []; $sumIn = 0.0; $sumOut = 0.0; $sumRes = 0.0; $sumPend = 0.0; $sumVal = 0.0;
    $run = in_array($mode, ['in', 'out'], true) ? 0.0 : ($mode === 'reserved' ? $openRes : ($mode === 'pending_in' ? $openPend : ($mode === 'available' ? $openAct + $openRes : $openAct)));
    $openingRun = $run;
    foreach ($raw as $m) {
        $meta = $catalog[(string)$m['item_id']] ?? null;
        if ($cat && ($meta['category'] ?? 'أصناف عامة') !== $cat) continue;
        $qb = (float)$m['qty_base'];
        $avgC = (float)($meta['avg_cost_base'] ?? 0);
        $val = ($m['line_value'] !== null && (float)$m['line_value'] > 0) ? (float)$m['line_value'] : round(abs($qb) * $avgC, 2);
        if ($m['bucket'] === 'actual') {
            if ($qb > 0) $sumIn += $qb; else $sumOut += abs($qb);
            $run += $qb;
        } elseif ($m['bucket'] === 'reserved') {
            $sumRes += abs($qb);
            if ($mode === 'available' || $mode === 'reserved' || $mode === 'all') $run += $qb;
        } elseif ($m['bucket'] === 'pending_in') {
            $sumPend += $qb;
            if ($mode === 'pending_in' || $mode === 'all') $run += $qb;
        }
        $sumVal += $val;
        $m['running_base'] = round($run, 4);
        $m['calc_value'] = round($val, 2);
        $m['category'] = $meta['category'] ?? 'أصناف عامة';
        $m['warehouse_name'] = $m['warehouse_id'] === 'UNKNOWN' ? 'مخزن غير محدد' : ($whNames[$m['warehouse_id']] ?? $m['warehouse_id']);
        $rows[] = $m;
    }

    $itMeta = $item ? ($catalog[$item] ?? null) : null;
    $itLabel = $itMeta ? $itMeta['name'] : ($cat ? "فئة $cat" : 'جميع الأصناف');
    $bu = $itMeta ? $itMeta['baseUnit'] : 'وحدة أساسية';
    $whLabel = $wh ? ($wh === 'UNKNOWN' ? 'مخزن غير محدد' : ($whNames[$wh] ?? $wh)) : 'جميع المخازن';
    $actualNet = round($openAct + $sumIn - $sumOut, 4);
    $cumRes = round(abs($openRes) + $sumRes, 4);
    $cumPend = round($openPend + $sumPend, 4);
    $availNet = round($actualNet - $cumRes, 4);
    $fmt = fn($n) => number_format((float)$n, 2);

    // Build rich Arabic Smart Guide («المرشد الذكي») explanation for written + voice readout
    $guide = '';
    if ($mode === 'available') {
        $guide = "المرشد الذكي لتحليل المتاح للصنف ($itLabel) في ($whLabel): إجمالي الوارد الفعلي {$fmt($sumIn)} {$bu}، وإجمالي الصادر الفعلي {$fmt($sumOut)} {$bu}، ليصبح الرصيد الفعلي الحالي {$fmt($actualNet)} {$bu}. وبخصم الكمية المحجوزة قيد التسليم للعملاء وقدرها {$fmt($sumRes)} {$bu}، يكون الرصيد الصافي المتاح للبيع الفوري هو {$fmt($availNet)} {$bu}" . ($availNet < 0 ? " — تنبيه: المتاح بالسالب مما يستدعي مراجعة الحجوزات أو توريد بضاعة فورية." : ".");
    } elseif ($mode === 'reserved') {
        $guide = "المرشد الذكي للمحجوز للصنف ($itLabel) في ($whLabel): توجد " . count($rows) . " حركة حجز مفتوحة لفواتير مبيعات لم يُستكمل تسليمها بعد، بإجمالي كمية محجوزة {$fmt($sumRes)} {$bu} وقيمة تقديرية {$fmt($sumVal)} ج.س. يوضح الجدول أدناه رقم كل فاتورة وتاريخها واسم العميل والكمية المسلّمة والمتبقية.";
    } elseif ($mode === 'pending_in') {
        $guide = "المرشد الذكي لقيد الاستلام للصنف ($itLabel): توجد " . count($rows) . " حركة مشتريات مفتوحة لم تُستلم بالمخزن بعد، بإجمالي كمية منتظرة {$fmt($sumPend)} {$bu} وقيمة تقديرية {$fmt($sumVal)} ج.س. يمكنك مراجعة رقم الفاتورة والمورد والكمية المستلمة والمتبقية أدناه.";
    } elseif ($mode === 'actual') {
        $guide = "المرشد الذكي للرصيد الفعلي للصنف ($itLabel) في ($whLabel): دخل المخزن فعلياً {$fmt($sumIn)} {$bu} وخرج منه فعلياً {$fmt($sumOut)} {$bu} عبر " . count($rows) . " حركة موثقة بأذونات وفواتير، ليصل الرصيد الفعلي التراكمي إلى {$fmt($actualNet)} {$bu}.";
    } elseif ($mode === 'in') {
        $guide = "المرشد الذكي للوارد للصنف ($itLabel) في ($whLabel): تم توريد إجمالي {$fmt($sumIn)} {$bu} عبر " . count($rows) . " فاتورة شراء وإذن استلام بقيمة إجمالية {$fmt($sumVal)} ج.س.";
    } elseif ($mode === 'out') {
        $guide = "المرشد الذكي للصادر للصنف ($itLabel) في ($whLabel): تم صرف وتسليم إجمالي {$fmt($sumOut)} {$bu} عبر " . count($rows) . " فاتورة بيع وإذن تسليم بقيمة إجمالية {$fmt($sumVal)} ج.س.";
    } else {
        $guide = "المرشد الذكي للسجل الشامل ($itLabel — $whLabel): يشمل الكشف " . count($rows) . " حركة تشمل الفعلي (وارد {$fmt($sumIn)} / صادر {$fmt($sumOut)} = {$fmt($actualNet)} {$bu})، ومحجوز قيد التسليم ({$fmt($sumRes)} {$bu})، وقيد الاستلام ({$fmt($sumPend)} {$bu}).";
    }

    return [
        'mode' => $mode, 'title' => $modeLabels[$mode] ?? $modeLabels['all'],
        'item_id' => $item, 'item_name' => $itLabel, 'base_unit' => $bu, 'warehouse_name' => $whLabel,
        'guide_text' => $guide,
        'totals' => [
            'count' => count($rows), 'opening_base' => round($openingRun, 4), 'opening_qty' => round($openingRun, 4),
            'in_base' => round($sumIn, 4), 'period_in' => round($sumIn, 4),
            'out_base' => round($sumOut, 4), 'period_out' => round($sumOut, 4),
            'closing_qty' => round($run, 4),
            'actual_base' => $actualNet, 'reserved_base' => $cumRes,
            'pending_in_base' => $cumPend, 'available_base' => $availNet,
            'total_value_sdg' => round($sumVal, 2)
        ],
        'movements' => $rows
    ];
}

/** Comprehensive real-data analytics for Compass Mode & Bottom Reports (zero fake data). */
function sl_analytics(PDO $pdo, int $tenant, ?string $item, ?string $wh, ?string $cat, ?string $from, ?string $to, array $whNames): array {
    $bal = sl_balances($pdo, $tenant, $item, $wh, $cat, $from, $to);
    $catalog = sl_item_catalog($pdo, $tenant);
    $byWh = []; $byCat = []; $byItem = []; $risks = [];
    $totCost = 0.0; $totMkt = 0.0; $totProfit = 0.0; $totActual = 0.0; $totPend = 0.0; $totRes = 0.0; $totAvail = 0.0;

    foreach ($bal as $r) {
        $wid = $r['warehouse_id']; $wn = $wid === 'UNKNOWN' ? 'مخزن غير محدد' : ($whNames[$wid] ?? $wid);
        $cn = $r['category']; $iid = $r['item_id'];
        $isPendRow = ($wid === 'PENDING_RECEIPT');
        if (!$isPendRow) {
            $totCost += $r['cost_value']; $totMkt += $r['market_value']; $totProfit += $r['expected_profit'];
            $totActual += (float)$r['actual']; $totRes += (float)$r['reserved']; $totAvail += (float)$r['available'];
        }
        $totPend += (float)$r['pending_in'];

        // Warehouse aggregation
        if (!isset($byWh[$wid])) $byWh[$wid] = ['warehouse_id' => $wid, 'warehouse_name' => $wn, 'items_count' => 0, 'actual_base' => 0, 'reserved_base' => 0, 'pending_base' => 0, 'available_base' => 0, 'cost_value' => 0, 'market_value' => 0, 'expected_profit' => 0, 'negative_count' => 0];
        $byWh[$wid]['items_count']++;
        $byWh[$wid]['actual_base'] += (float)$r['actual'];
        $byWh[$wid]['reserved_base'] += (float)$r['reserved'];
        $byWh[$wid]['pending_base'] += (float)$r['pending_in'];
        $byWh[$wid]['available_base'] += (float)$r['available'];
        $byWh[$wid]['cost_value'] += $r['cost_value'];
        $byWh[$wid]['market_value'] += $r['market_value'];
        $byWh[$wid]['expected_profit'] += $r['expected_profit'];
        if ((float)$r['actual'] < -0.0001) $byWh[$wid]['negative_count']++;

        // Category aggregation
        if (!isset($byCat[$cn])) $byCat[$cn] = ['category' => $cn, 'items_set' => [], 'actual_base' => 0, 'reserved_base' => 0, 'pending_base' => 0, 'available_base' => 0, 'cost_value' => 0, 'market_value' => 0, 'expected_profit' => 0];
        $byCat[$cn]['items_set'][$iid] = true;
        if (!$isPendRow) {
            $byCat[$cn]['actual_base'] += (float)$r['actual'];
            $byCat[$cn]['reserved_base'] += (float)$r['reserved'];
            $byCat[$cn]['available_base'] += (float)$r['available'];
            $byCat[$cn]['cost_value'] += $r['cost_value'];
            $byCat[$cn]['market_value'] += $r['market_value'];
            $byCat[$cn]['expected_profit'] += $r['expected_profit'];
        }
        $byCat[$cn]['pending_base'] += (float)$r['pending_in'];

        // Item across ALL warehouses aggregation
        if (!isset($byItem[$iid])) $byItem[$iid] = [
            'item_id' => $iid, 'item_name' => $r['item_name'], 'category' => $cn, 'base_unit' => $r['base_unit'],
            'warehouses_count' => 0, 'total_in' => 0, 'total_out' => 0, 'actual' => 0, 'pending_in' => 0, 'reserved' => 0, 'available' => 0,
            'total_in_val' => 0, 'total_out_val' => 0, 'cost_value' => 0, 'market_value' => 0, 'expected_profit' => 0,
            'avg_cost_base' => $r['avg_cost_base'], 'sell_price_base' => $r['sell_price_base'], 'margin_pct' => $r['margin_pct'],
            'last_move' => $r['last_move'], 'days_since_move' => $r['days_since_move'], 'min_limit' => $r['min_limit']
        ];
        if (!$isPendRow) {
            $byItem[$iid]['warehouses_count']++;
            $byItem[$iid]['total_in'] += (float)$r['total_in'];
            $byItem[$iid]['total_out'] += (float)$r['total_out'];
            $byItem[$iid]['actual'] += (float)$r['actual'];
            $byItem[$iid]['reserved'] += (float)$r['reserved'];
            $byItem[$iid]['available'] += (float)$r['available'];
            $byItem[$iid]['total_in_val'] += (float)$r['total_in_val'];
            $byItem[$iid]['total_out_val'] += (float)$r['total_out_val'];
            $byItem[$iid]['cost_value'] += $r['cost_value'];
            $byItem[$iid]['market_value'] += $r['market_value'];
            $byItem[$iid]['expected_profit'] += $r['expected_profit'];
        }
        $byItem[$iid]['pending_in'] += (float)$r['pending_in'];
        if (($r['last_move'] ?? '') > ($byItem[$iid]['last_move'] ?? '')) { $byItem[$iid]['last_move'] = $r['last_move']; $byItem[$iid]['days_since_move'] = $r['days_since_move']; }

        // Risks detection
        if (!$isPendRow && (float)$r['actual'] < -0.0001) {
            $risks[] = ['severity' => 'high', 'type' => 'رصيد سالب', 'item_id' => $iid, 'item_name' => $r['item_name'], 'warehouse_id' => $wid, 'warehouse_name' => $wn, 'metric' => round((float)$r['actual'], 2) . ' ' . $r['base_unit'], 'detail' => 'الرصيد الفعلي بالسالب؛ يتطلب جرداً فعلياً أو تصحيح مستندات التسليم.'];
        }
        if ($wid === 'UNKNOWN' && abs((float)$r['actual']) > 0.0001) {
            $risks[] = ['severity' => 'medium', 'type' => 'مخزن غير محدد', 'item_id' => $iid, 'item_name' => $r['item_name'], 'warehouse_id' => $wid, 'warehouse_name' => $wn, 'metric' => round((float)$r['actual'], 2) . ' ' . $r['base_unit'], 'detail' => 'مستندات قديمة مسجّلة بدون اختيار مخزن.'];
        }
        if (!$isPendRow && abs((float)$r['card_diff']) > 0.0001) {
            $risks[] = ['severity' => 'medium', 'type' => 'فرق بطاقة وسجل', 'item_id' => $iid, 'item_name' => $r['item_name'], 'warehouse_id' => $wid, 'warehouse_name' => $wn, 'metric' => 'فرق ' . round((float)$r['card_diff'], 2) . ' ' . $r['base_unit'], 'detail' => 'رصيد البطاقة (' . round($r['card_actual'], 2) . ') يختلف عن السجل (' . round((float)$r['actual'], 2) . ').'];
        }
        if (!$isPendRow && (float)$r['available'] < 0 && (float)$r['reserved'] > 0) {
            $risks[] = ['severity' => 'high', 'type' => 'عجز تغطية محجوز', 'item_id' => $iid, 'item_name' => $r['item_name'], 'warehouse_id' => $wid, 'warehouse_name' => $wn, 'metric' => 'متاح ' . round((float)$r['available'], 2), 'detail' => 'الحجوزات المفتوحة تتجاوز الرصيد الفعلي بالمخزن.'];
        }
    }

    // Finalize Categories & ABC Pareto + Turnover
    $catList = [];
    foreach ($byCat as $c) { $c['items_count'] = count($c['items_set']); unset($c['items_set']); $catList[] = $c; }
    usort($catList, fn($a, $b) => abs($b['cost_value']) <=> abs($a['cost_value']));
    $whList = array_values($byWh);
    usort($whList, fn($a, $b) => abs($b['cost_value']) <=> abs($a['cost_value']));

    $itemList = array_values($byItem);
    usort($itemList, fn($a, $b) => max(0, $b['cost_value']) <=> max(0, $a['cost_value']));
    $posTotalVal = array_sum(array_map(fn($x) => max(0, $x['cost_value']), $itemList));
    // Compute real per-item sales span for predictive daily burn rate & reorder forecasting
    $stSpan = $pdo->prepare("SELECT item_id, MIN(mv_date) first_dt, MAX(mv_date) last_dt,
        SUM(CASE WHEN bucket='actual' AND qty_base<0 AND mv_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN ABS(qty_base) ELSE 0 END) out_30d,
        SUM(CASE WHEN bucket='actual' AND qty_base<0 THEN ABS(qty_base) ELSE 0 END) out_all
        FROM stock_movements WHERE tenant_id = ? AND mv_date IS NOT NULL GROUP BY item_id");
    $stSpan->execute([$tenant]);
    $spans = []; foreach ($stSpan->fetchAll(PDO::FETCH_ASSOC) as $sp) $spans[(string)$sp['item_id']] = $sp;
    $cum = 0.0; $predictive = []; $totalCashNeed = 0.0; $stockoutCritical = 0; $todayDt = new DateTimeImmutable('today');
    foreach ($itemList as &$it) {
        $v = max(0, $it['cost_value']);
        $share = $posTotalVal > 0 ? ($v / $posTotalVal) * 100 : 0;
        $cum += $share;
        $it['value_share_pct'] = round($share, 1);
        $it['abc_class'] = $v <= 0 ? 'C' : ($cum <= 80.5 ? 'A' : ($cum <= 95.5 ? 'B' : 'C'));
        $avgInv = max(1, ($it['total_in'] + max(0, $it['actual'])) / 2);
        $it['turnover_ratio'] = round($it['total_out'] / $avgInv, 2);
        $days = $it['days_since_move'];
        $it['status_label'] = ($it['actual'] < 0) ? 'رصيد سالب' : ($it['total_out'] <= 0 && $it['actual'] > 0 ? 'راكد (بلا مبيعات)' : ($days !== null && $days > 45 && $it['actual'] > 0 ? 'بطيء الحركة' : ($it['turnover_ratio'] >= 0.7 ? 'سريع الدوران' : 'متوازن')));
        if ($it['sell_price_base'] > 0 && $it['avg_cost_base'] > $it['sell_price_base']) {
            $risks[] = ['severity' => 'high', 'type' => 'هامش ربح سالب', 'item_id' => $it['item_id'], 'item_name' => $it['item_name'], 'warehouse_id' => '', 'warehouse_name' => 'كل المخازن', 'metric' => $it['margin_pct'] . '%', 'detail' => 'متوسط التكلفة أعلى من سعر البيع الحالي.'];
        }
        // Predictive burn rate, days-to-stockout, dynamic reorder point (14d lead+safety), 30d target, cash needed
        $sp = $spans[$it['item_id']] ?? null;
        $spanDays = 30;
        if ($sp && !empty($sp['first_dt'])) {
            try { $spanDays = max(7, (int)$todayDt->diff(new DateTimeImmutable($sp['first_dt']))->format('%a')); } catch (Throwable $e) {}
        }
        $out30 = (float)($sp['out_30d'] ?? 0);
        $dailyBurn = $out30 > 0 ? ($out30 / 30.0) : ($it['total_out'] > 0 ? ($it['total_out'] / max(30, $spanDays)) : 0.0);
        $netSupply = $it['available'] + $it['pending_in'];
        $reorderPt = $it['min_limit'] > 0 ? $it['min_limit'] : round($dailyBurn * 14, 2);
        $daysCover = $dailyBurn > 0.0001 ? round($it['available'] / $dailyBurn, 1) : ($it['available'] < 0 ? 0.0 : 999.0);
        $target30 = max($reorderPt * 1.5, $dailyBurn * 30);
        $suggestedOrder = ($netSupply < $reorderPt || $it['available'] < 0) ? round(max(0, $target30 - $netSupply), 2) : 0.0;
        $cashNeed = round($suggestedOrder * (float)$it['avg_cost_base'], 2);
        $totalCashNeed += $cashNeed;
        $urgency = ($it['available'] < 0 || $daysCover <= 7) ? 'critical' : (($daysCover <= 21 || $suggestedOrder > 0) ? 'warn' : 'ok');
        if ($urgency === 'critical') $stockoutCritical++;
        $predictive[] = [
            'item_id' => $it['item_id'], 'item_name' => $it['item_name'], 'category' => $it['category'], 'base_unit' => $it['base_unit'],
            'available' => $it['available'], 'pending_in' => $it['pending_in'], 'daily_burn' => round($dailyBurn, 2),
            'days_cover' => $daysCover >= 999 ? null : $daysCover, 'reorder_point' => round($reorderPt, 2),
            'suggested_order' => $suggestedOrder, 'cash_needed' => $cashNeed, 'urgency' => $urgency
        ];
    }
    unset($it);
    usort($predictive, fn($a, $b) => (($a['urgency'] === 'critical' ? 0 : ($a['urgency'] === 'warn' ? 1 : 2)) <=> ($b['urgency'] === 'critical' ? 0 : ($b['urgency'] === 'warn' ? 1 : 2))) ?: ($b['cash_needed'] <=> $a['cash_needed']));

    // Monthly inbound vs outbound flow
    $mSql = "SELECT LEFT(mv_date, 7) ym,
               ROUND(SUM(CASE WHEN bucket='actual' AND qty_base>0 THEN qty_base ELSE 0 END),2) in_qty,
               ROUND(SUM(CASE WHEN bucket='actual' AND qty_base<0 THEN ABS(qty_base) ELSE 0 END),2) out_qty,
               ROUND(SUM(CASE WHEN bucket='actual' AND qty_base>0 THEN COALESCE(line_value,0) ELSE 0 END),2) in_val,
               ROUND(SUM(CASE WHEN bucket='actual' AND qty_base<0 THEN COALESCE(line_value,0) ELSE 0 END),2) out_val
             FROM stock_movements WHERE tenant_id = ? AND mv_date IS NOT NULL";
    $mArgs = [$tenant];
    if ($item) { $mSql .= " AND item_id = ?"; $mArgs[] = $item; }
    if ($wh) { $mSql .= " AND warehouse_id = ?"; $mArgs[] = $wh; }
    $stM = $pdo->prepare($mSql . " GROUP BY LEFT(mv_date, 7) ORDER BY ym DESC LIMIT 12");
    $stM->execute($mArgs);
    $monthly = array_reverse($stM->fetchAll(PDO::FETCH_ASSOC));

    // Smart AI Advisor insights (100% real data)
    $ai = [];
    $negRows = array_filter($bal, fn($r) => $r['warehouse_id'] !== 'PENDING_RECEIPT' && (float)$r['actual'] < -0.0001);
    if (count($negRows) > 0) {
        $ai[] = ['level' => 'critical', 'icon' => '🚨', 'title' => 'معالجة ' . count($negRows) . ' أرصدة مخزنية سالبة', 'text' => 'توجد أصناف برصيد فعلي سالب ناتج عن تسليمات قبل إثبات التوريد أو تداخل وحدات قديم. اضغط كليك يمين على أي رصيد سالب لمراجعة أذوناته فوراً وإجراء تسوية جردية.'];
    }
    $classA = array_filter($itemList, fn($x) => $x['abc_class'] === 'A');
    if (count($classA) > 0) {
        $topA = array_slice(array_values($classA), 0, 3);
        $namesA = implode('، ', array_map(fn($x) => $x['item_name'], $topA));
        $ai[] = ['level' => 'info', 'icon' => '💎', 'title' => 'تركّز رأس المال المخزني (تصنيف A)', 'text' => count($classA) . ' أصناف فقط تمثّل نحو 80% من القيمة المالية للمخزون، أبرزها: ' . $namesA . '. يُنصح بمراقبة أسعار تكلفتها وهوامش بيعها أسبوعياً.'];
    }
    $dead = array_filter($itemList, fn($x) => $x['status_label'] === 'راكد (بلا مبيعات)' || $x['status_label'] === 'بطيء الحركة');
    if (count($dead) > 0) {
        $deadVal = array_sum(array_map(fn($x) => max(0, $x['cost_value']), $dead));
        $ai[] = ['level' => 'warn', 'icon' => '🧊', 'title' => 'رصد ' . count($dead) . ' أصناف راكدة أو بطيئة الحركة', 'text' => 'تبلغ القيمة المجمدة في الأصناف الراكدة نحو ' . number_format($deadVal, 0) . ' ج.س. يُقترح تنشيط بيعها بعروض تسويقية أو إعادة توزيعها بين المخازن النشطة.'];
    }
    if ($totPend > 0) {
        $ai[] = ['level' => 'info', 'icon' => '🚚', 'title' => 'بضاعة قيد الاستلام تنتظر الإدخال المخزني', 'text' => 'توجد كمية إجمالية قدرها ' . number_format($totPend, 2) . ' وحدة أساسية قيد الاستلام من فواتير مشتريات مفتوحة. متابعتها ترفع المتاح الفعلي وتغلق العجوزات.'];
    }
    if ($totRes > 0) {
        $ai[] = ['level' => 'warn', 'icon' => '🔒', 'title' => 'التزامات محجوزة قيد التسليم للعملاء', 'text' => 'توجد ' . number_format($totRes, 2) . ' وحدة أساسية محجوزة لفواتير مبيعات لم تُسلَّم بالكامل بعد. اضغط كليك يمين على عمود المحجوز لمتابعة كل عميل وتاريخ حجزه.'];
    }
    $noSell = array_filter($itemList, fn($x) => $x['sell_price_base'] <= 0 && $x['actual'] > 0);
    if (count($noSell) > 0) {
        $ai[] = ['level' => 'warn', 'icon' => '🏷️', 'title' => count($noSell) . ' أصناف بدون سعر بيع محدد', 'text' => 'توجد أصناف لها رصيد فعلي ولكن ليس لها سعر بيع في البطاقة ولا فواتير بيع سابقة، مما يجعل القيمة السوقية التقديرية أقل من الواقع.'];
    }
    if ($stockoutCritical > 0 || $totalCashNeed > 0) {
        array_unshift($ai, ['level' => $stockoutCritical > 0 ? 'critical' : 'warn', 'icon' => '🔮', 'title' => 'توقّع العجز المخزني والمالي (الذكاء التنبؤي)', 'text' => "رصد المحرك التنبؤي {$stockoutCritical} أصناف مهددة بالعجز أو نفاد الرصيد المتاح خلال أقل من 7 أيام، والسيولة المالية التقديرية اللازمة لتغطية حدود الطلب المقترحة تبلغ " . number_format($totalCashNeed, 0) . " ج.س."]);
    }
    if (!$ai) {
        $ai[] = ['level' => 'ok', 'icon' => '✅', 'title' => 'استقرار مخزني ومالي ممتاز', 'text' => 'جميع الأرصدة والهوامش وحركات الاستلام والتسليم متوازنة حالياً بدون مؤشرات خطر حرجة.'];
    }

    usort($risks, fn($a, $b) => ($a['severity'] === 'high' ? 0 : 1) <=> ($b['severity'] === 'high' ? 0 : 1));

    return [
        'totals' => [
            'cost_value' => round($totCost, 2), 'market_value' => round($totMkt, 2), 'expected_profit' => round($totProfit, 2),
            'margin_pct' => $totMkt > 0 ? round(($totProfit / $totMkt) * 100, 1) : 0,
            'actual_base' => round($totActual, 2), 'pending_in_base' => round($totPend, 2),
            'reserved_base' => round($totRes, 2), 'available_base' => round($totAvail, 2),
            'risks_count' => count($risks), 'high_risks' => count(array_filter($risks, fn($x) => $x['severity'] === 'high')),
            'stockout_critical' => $stockoutCritical, 'cash_needed_sdg' => round($totalCashNeed, 2)
        ],
        'by_warehouse' => $whList, 'by_category' => $catList, 'by_item' => $itemList,
        'monthly_flow' => $monthly, 'risks' => $risks, 'ai_insights' => $ai, 'predictive' => $predictive
    ];
}

function sl_reconcile(PDO $pdo, int $tenant): array {
    $bal = []; foreach (sl_balances($pdo, $tenant) as $b) $bal[$b['item_id'] . '|' . $b['warehouse_id']] = $b;
    $out = [];
    foreach (sl_load($pdo, 'items', $tenant) as $it) {
        $id = (string)($it['id'] ?? ''); $seen = [];
        foreach ((is_array($it['stock'] ?? null) ? $it['stock'] : []) as $w => $v) {
            if ($w === 'PENDING_RECEIPT') continue; $seen[$w] = true; $l = (float)($bal[$id . '|' . $w]['actual'] ?? 0);
            $out[] = ['item_id' => $id, 'item_name' => $it['name'] ?? '', 'warehouse_id' => $w, 'card' => round((float)$v, 4), 'ledger' => round($l, 4), 'diff' => round((float)$v - $l, 4)];
        }
        foreach ($bal as $b) if ($b['item_id'] === $id && !isset($seen[$b['warehouse_id']]) && $b['warehouse_id'] !== 'PENDING_RECEIPT' && abs((float)$b['actual']) > 0.0001)
            $out[] = ['item_id' => $id, 'item_name' => $it['name'] ?? '', 'warehouse_id' => $b['warehouse_id'], 'card' => 0, 'ledger' => (float)$b['actual'], 'diff' => round(-(float)$b['actual'], 4)];
    }
    return $out;
}
