<?php
/**
 * ⚖️ MAGAIEES ERP 2027 — PUBLIC SIGNED SUPPLIER RFQ QUOTE PORTAL (Coupa + Ariba)
 * Allows external suppliers to submit unit prices & lead times directly via signed link/QR
 * into `procurement_rfq_bids` with strict HMAC verification & zero internal data leak!
 */
@ini_set('display_errors', '0');
require_once __DIR__ . '/db_bridge.php';
require_once __DIR__ . '/api/atomic_governance_core.php';

$pdo = function_exists('getDBConnection') ? getDBConnection() : null;
$tid = (int)($_GET['t'] ?? $_POST['t'] ?? 0);
$rfqId = (int)($_GET['rfq'] ?? $_POST['rfq'] ?? 0);
$sig = trim((string)($_GET['sig'] ?? $_POST['sig'] ?? ''));

$secret = (defined('SAAS_ADMIN_TOKEN') ? SAAS_ADMIN_TOKEN : (getenv('SAAS_ADMIN_TOKEN') ?: 'MAGAIEES_RFQ_2027')) . '_RFQ';
$expectedSig = substr(hash_hmac('sha256', "RFQ|{$tid}|{$rfqId}", $secret), 0, 22);
$sigValid = ($tid > 0 && $rfqId > 0 && $sig !== '' && hash_equals($expectedSig, $sig));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $body = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $tid = (int)($body['t'] ?? $tid);
    $rfqId = (int)($body['rfq'] ?? $rfqId);
    $sig = trim((string)($body['sig'] ?? $sig));
    $expectedSig = substr(hash_hmac('sha256', "RFQ|{$tid}|{$rfqId}", $secret), 0, 22);
    if (!$pdo || $tid <= 0 || $rfqId <= 0 || !hash_equals($expectedSig, $sig)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'رابط بوابة المورد غير صالح أو منتهي الصلاحية'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $suppName = trim((string)($body['supplier_name'] ?? ''));
    $suppPhone = preg_replace('/[^0-9+]/', '', (string)($body['supplier_phone'] ?? ''));
    $leadDays = max(0, min(180, (int)($body['lead_days'] ?? 3)));
    $payTerms = trim((string)($body['payment_terms'] ?? 'نقدي عند التسليم'));
    $lines = is_array($body['lines'] ?? null) ? $body['lines'] : [];
    if ($suppName === '' || empty($lines)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'أدخل اسم المورد وأسعار الأصناف'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $tot = 0.0;
    foreach ($lines as &$ln) {
        $q = max(0.001, (float)($ln['qty'] ?? 1));
        $p = max(0.0, (float)($ln['unit_price'] ?? 0));
        $ln['line_total'] = round($q * $p, 2);
        $tot += $ln['line_total'];
    }
    unset($ln);
    $pdo->exec("CREATE TABLE IF NOT EXISTS procurement_rfq_bids (
        id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL, rfq_id INT NOT NULL,
        supplier_id VARCHAR(80) DEFAULT '', supplier_name VARCHAR(180) NOT NULL,
        supplier_phone VARCHAR(60) NULL, lines_json LONGTEXT NOT NULL,
        total_amount_sdg DECIMAL(18,2) DEFAULT 0, delivery_days INT DEFAULT 3,
        payment_terms VARCHAR(120) DEFAULT '', status VARCHAR(30) DEFAULT 'submitted',
        seal_hash VARCHAR(32) NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_prb_t (tenant_id, rfq_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $seal = agSealEvent($pdo, $tid, 'procurement', 'supplier_portal_bid', 'info', $suppName, "عرض سعر إلكتروني عبر البوابة لـ RFQ #{$rfqId} من المورد {$suppName} بإجمالي " . number_format($tot, 2), $tot);
    $cols = [];
    try { foreach ($pdo->query("SHOW COLUMNS FROM procurement_rfq_bids") as $r) $cols[strtolower((string)$r['Field'])] = true; } catch (Throwable $e) {}
    $suppId = 'PORTAL-' . substr(md5($suppName . '|' . $suppPhone), 0, 10);
    $notesTxt = trim("بوابة المورد | شروط الدفع: {$payTerms} | ختم: #{$seal}");
    if (isset($cols['total_landed_sdg'])) {
        $pdo->prepare("INSERT INTO procurement_rfq_bids (tenant_id, rfq_id, supplier_id, supplier_name, supplier_phone, lines_json, total_base_sdg, total_landed_sdg, delivery_days, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE supplier_name = VALUES(supplier_name), supplier_phone = VALUES(supplier_phone), lines_json = VALUES(lines_json), total_base_sdg = VALUES(total_base_sdg), total_landed_sdg = VALUES(total_landed_sdg), delivery_days = VALUES(delivery_days), notes = VALUES(notes)")
            ->execute([$tid, $rfqId, $suppId, $suppName, $suppPhone ?: null, json_encode($lines, JSON_UNESCAPED_UNICODE), round($tot, 2), round($tot, 2), $leadDays, $notesTxt]);
    } else {
        $pdo->prepare("INSERT INTO procurement_rfq_bids (tenant_id, rfq_id, supplier_id, supplier_name, supplier_phone, lines_json, total_amount_sdg, delivery_days, payment_terms, seal_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$tid, $rfqId, $suppId, $suppName, $suppPhone ?: null, json_encode($lines, JSON_UNESCAPED_UNICODE), round($tot, 2), $leadDays, $payTerms, $seal]);
    }
    echo json_encode(['success' => true, 'bid_id' => (int)$pdo->lastInsertId(), 'total_sdg' => round($tot, 2), 'seal' => $seal], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
$rfq = null; $items = [];
if ($sigValid && $pdo) {
    $st = $pdo->prepare("SELECT id, rfq_no, title, items_json, status FROM procurement_rfqs WHERE id = ? AND tenant_id = ? LIMIT 1");
    $st->execute([$rfqId, $tid]);
    $rfq = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($rfq) $items = json_decode((string)$rfq['items_json'], true) ?: [];
}
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>بوابة عروض أسعار الموردين — الدرع الذكي للمشتريات</title>
<style>
body{margin:0;background:#020617;color:#f8fafc;font-family:'Cairo',system-ui,sans-serif;padding:16px}
.box{max-width:680px;margin:0 auto;background:#0f172a;border:2px solid #f59e0b;border-radius:20px;padding:18px;display:grid;gap:12px}
input,select{width:100%;box-sizing:border-box;background:#090f1f;color:#fff;border:1.6px solid #334155;border-radius:11px;padding:9px 11px;font-weight:800}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.line{background:#17253d;border:1.4px solid #334155;border-radius:12px;padding:10px;display:grid;grid-template-columns:1.5fr 1fr;gap:8px;align-items:center}
button{background:linear-gradient(135deg,#10b981,#047857);color:#fff;border:none;border-radius:13px;padding:13px;font-size:1rem;font-weight:900;cursor:pointer}
</style>
</head>
<body>
<div class="box">
<?php if (!$sigValid || !$rfq): ?>
  <h2 style="margin:0;color:#ef4444">⛔ رابط طلب عرض الأسعار غير صالح أو مغلق</h2>
<?php else: ?>
  <h2 style="margin:0;color:#fbbf24">⚖️ بوابة تقديم عرض سعر — <?= htmlspecialchars($rfq['rfq_no'], ENT_QUOTES, 'UTF-8') ?></h2>
  <div style="color:#94a3b8;font-size:.86rem"><?= htmlspecialchars($rfq['title'], ENT_QUOTES, 'UTF-8') ?></div>
  <div class="row2">
    <input id="sName" placeholder="اسم الشركة / المورد *">
    <input id="sPhone" dir="ltr" placeholder="رقم الواتساب / الهاتف">
  </div>
  <div class="row2">
    <input id="sDays" type="number" value="3" placeholder="مدة التوريد بالأيام">
    <input id="sTerms" value="نقدي عند الاستلام" placeholder="شروط الدفع (نقدي / آجل 30 يوم)">
  </div>
  <div id="rfqLines" style="display:grid;gap:7px">
    <?php foreach ($items as $idx => $it):
      $nm = (string)($it['item_name'] ?? $it['name'] ?? 'صنف');
      $qty = (float)($it['shortage_qty'] ?? $it['suggested_order_qty'] ?? $it['qty'] ?? 1);
    ?>
    <div class="line" data-name="<?= htmlspecialchars($nm, ENT_QUOTES, 'UTF-8') ?>" data-qty="<?= $qty ?>">
      <div><b><?= htmlspecialchars($nm, ENT_QUOTES, 'UTF-8') ?></b><div style="font-size:.78rem;color:#94a3b8">الكمية المطلوبة: <?= $qty ?></div></div>
      <input class="uprice" type="number" step="0.01" placeholder="سعر الوحدة">
    </div>
    <?php endforeach; ?>
  </div>
  <button type="button" onclick="sendQuote()">✅ إرسال عرض السعر الرسمي للمنشأة</button>
  <div id="resMsg" style="font-weight:900"></div>
<script>
async function sendQuote(){
  const lines = Array.from(document.querySelectorAll('#rfqLines .line')).map(el => ({
    item_name: el.dataset.name, qty: parseFloat(el.dataset.qty) || 1,
    unit_price: parseFloat(el.querySelector('.uprice').value) || 0
  }));
  const r = await fetch('rfq-portal.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({
    t: <?= (int)$tid ?>, rfq: <?= (int)$rfqId ?>, sig: <?= json_encode($sig) ?>,
    supplier_name: document.getElementById('sName').value.trim(),
    supplier_phone: document.getElementById('sPhone').value.trim(),
    lead_days: document.getElementById('sDays').value,
    payment_terms: document.getElementById('sTerms').value.trim(), lines
  })});
  const j = await r.json();
  document.getElementById('resMsg').style.color = j.success ? '#10b981' : '#ef4444';
  document.getElementById('resMsg').textContent = j.success ? ('✅ تم استلام عرض السعر بنجاح بإجمالي ' + j.total_sdg + ' • ختم التوثيق: #' + j.seal) : (j.error || 'تعذر الإرسال');
}
</script>
<?php endif; ?>
</div>
</body>
</html>
