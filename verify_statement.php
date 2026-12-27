<?php
/**
 * 🔐 Public Live QR Statement Verification & 1-Click Customer Balance Confirmation Portal
 * URL: verify_statement.php?sig=SIG-XXXX-XXXX
 * Allows any customer or external auditor to verify statement authenticity and confirm/dispute the balance with 1 tap.
 */
header('Cache-Control: no-store, no-cache, must-revalidate');
require_once __DIR__ . '/api/db.php';

getDBConnection();
global $pdo;

function h_esc($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$sig = strtoupper(trim((string)($_GET['sig'] ?? ($_POST['sig'] ?? ''))));
$seal = null;
$dbErr = '';
$flashMsg = '';
$flashType = '';

try {
    if ($sig !== '') {
        // Ensure table exists gracefully if accessed before first seal
        $pdo->exec("CREATE TABLE IF NOT EXISTS statement_seals (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL DEFAULT 1,
            sig_code VARCHAR(64) NOT NULL,
            account_id VARCHAR(120) NOT NULL,
            account_code VARCHAR(120) DEFAULT '',
            account_name VARCHAR(255) NOT NULL,
            company_name VARCHAR(255) DEFAULT '',
            issuer_name VARCHAR(160) DEFAULT '',
            signed_sdg DECIMAL(20,2) NOT NULL DEFAULT 0.00,
            signed_usd DECIMAL(20,2) NOT NULL DEFAULT 0.00,
            nature_txt VARCHAR(80) DEFAULT '',
            rows_count INT NOT NULL DEFAULT 0,
            fx_rate DECIMAL(16,4) NOT NULL DEFAULT 0.0000,
            period_label VARCHAR(120) DEFAULT '',
            issued_at VARCHAR(64) DEFAULT '',
            confirm_status ENUM('pending','confirmed','disputed') NOT NULL DEFAULT 'pending',
            confirmed_by VARCHAR(160) DEFAULT NULL,
            confirm_note TEXT DEFAULT NULL,
            confirmed_at DATETIME DEFAULT NULL,
            confirm_ip VARCHAR(64) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_sig_code (sig_code),
            KEY idx_tenant_acc (tenant_id, account_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array((string)($_POST['decision'] ?? ''), ['confirmed', 'disputed'], true)) {
            $decision = (string)$_POST['decision'];
            $signer = mb_substr(trim((string)($_POST['confirmed_by'] ?? '')), 0, 150);
            $note = mb_substr(trim((string)($_POST['confirm_note'] ?? '')), 0, 1000);
            $ip = substr((string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 64);

            $chk = $pdo->prepare("SELECT id, confirm_status FROM statement_seals WHERE sig_code = ? LIMIT 1");
            $chk->execute([$sig]);
            $ex = $chk->fetch(PDO::FETCH_ASSOC);
            if ($ex) {
                $upd = $pdo->prepare("UPDATE statement_seals
                    SET confirm_status = ?,
                        confirmed_by = ?,
                        confirm_note = ?,
                        confirmed_at = NOW(),
                        confirm_ip = ?
                    WHERE sig_code = ? LIMIT 1");
                $upd->execute([$decision, $signer !== '' ? $signer : 'العميل (مصادقة إلكترونية)', $note !== '' ? $note : null, $ip, $sig]);
                $flashType = $decision === 'confirmed' ? 'ok' : 'warn';
                $flashMsg = $decision === 'confirmed'
                    ? '✅ تم تسجيل مصادقتكم الرسمية على صحة الرصيد بنجاح وتوثيقها بالوقت والتاريخ.'
                    : '⚠️ تم تسجيل ملاحظتكم بنجاح وإشعار الإدارة المالية للمراجعة الفورية.';
            }
        }

        $q = $pdo->prepare("SELECT * FROM statement_seals WHERE sig_code = ? LIMIT 1");
        $q->execute([$sig]);
        $seal = $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (Throwable $e) {
    $dbErr = $e->getMessage();
}

$sdgVal = $seal ? (float)$seal['signed_sdg'] : 0.0;
$usdVal = $seal ? (float)$seal['signed_usd'] : 0.0;
$sdgFmt = ($sdgVal < -0.005 ? '−' : '') . number_format(abs($sdgVal), 0, '.', ',');
$usdFmt = ($usdVal < -0.005 ? '−$' : '$') . number_format(abs($usdVal), 2, '.', ',');
$status = $seal ? (string)$seal['confirm_status'] : '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=3.0">
  <title>التحقق الذري من كشف الحساب — <?php echo h_esc($sig ?: 'بوابة المصادقة'); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@700;800;900&family=Outfit:wght@700;800;900&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box}
    body{margin:0;padding:14px;min-height:100dvh;background:linear-gradient(160deg,#061126,#0b1d40);color:#ffffff;font-family:Cairo,Tahoma,sans-serif;display:flex;align-items:center;justify-content:center}
    .card{width:100%;max-width:480px;background:#ffffff;color:#090d16;border-radius:22px;overflow:hidden;box-shadow:0 24px 60px rgba(0,0,0,.55);border:2.5px solid #fde047}
    .hdr{background:linear-gradient(135deg,#08205b,#065f46);color:#ffffff;padding:18px 16px;text-align:center;border-bottom:3px solid #fde047}
    .hdr .co{font-size:12px;font-weight:900;color:#fde047}
    .hdr h1{margin:4px 0 0;font-size:18px;font-weight:900}
    .badge{display:inline-flex;align-items:center;gap:6px;margin-top:8px;padding:5px 14px;border-radius:999px;font-size:12px;font-weight:900}
    .badge.ok{background:#dcfce7;color:#065f46;border:1.5px solid #16a34a}
    .badge.bad{background:#fee2e2;color:#991b1b;border:1.5px solid #dc2626}
    .body{padding:16px;display:grid;gap:12px}
    .sig-box{background:#08205b;color:#fde047;border-radius:12px;padding:9px 12px;display:flex;justify-content:space-between;align-items:center;font-size:12px;font-weight:900}
    .sig-code{font-family:Outfit,monospace;font-size:14px;background:#fde047;color:#090d16;padding:3px 10px;border-radius:8px}
    .kv-grid{display:grid;gap:7px;background:#f8fafc;border:1.5px solid #cbd5e1;border-radius:14px;padding:12px}
    .kv{display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12.5px;border-bottom:1px dashed #cbd5e1;padding-bottom:6px}
    .kv:last-child{border-bottom:none;padding-bottom:0}
    .kv span{color:#334155;font-weight:800}
    .kv b{color:#090d16;font-weight:900;text-align:left}
    .bal-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
    .bal-box{border-radius:14px;padding:11px 10px;text-align:center;border:2px solid}
    .bal-box.sdg{background:#fefce8;border-color:#d97706}
    .bal-box.usd{background:#f0f9ff;border-color:#0284c7}
    .bal-box small{display:block;font-size:10.5px;font-weight:900;color:#1e293b}
    .bal-box b{display:block;margin-top:3px;font-family:Outfit,Cairo,monospace;font-size:17px;font-weight:900;color:#08205b}
    .flash{padding:11px 12px;border-radius:12px;font-size:12.5px;font-weight:900;line-height:1.5}
    .flash.ok{background:#dcfce7;color:#065f46;border:1.5px solid #16a34a}
    .flash.warn{background:#fef3c7;color:#78350f;border:1.5px solid #d97706}
    .conf-box{background:#f1f5f9;border:2px solid #08205b;border-radius:15px;padding:13px;display:grid;gap:9px}
    .conf-box h2{margin:0;font-size:14px;font-weight:900;color:#08205b}
    .inp{width:100%;padding:9px 11px;border-radius:10px;border:1.5px solid #64748b;font-family:inherit;font-size:13px;font-weight:800;color:#090d16;background:#ffffff}
    .btn{width:100%;padding:12px;border:none;border-radius:12px;font-family:inherit;font-size:13.5px;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px}
    .btn-ok{background:linear-gradient(135deg,#059669,#16a34a);color:#ffffff;box-shadow:0 6px 16px rgba(5,150,105,.35)}
    .btn-warn{background:linear-gradient(135deg,#b45309,#d97706);color:#ffffff}
    .stamp{border-radius:14px;padding:13px;text-align:center;display:grid;gap:5px}
    .stamp.ok{background:#ecfdf5;border:2.5px solid #16a34a;color:#065f46}
    .stamp.disputed{background:#fffbeb;border:2.5px solid #d97706;color:#78350f}
    .foot{text-align:center;font-size:10.5px;font-weight:800;color:#475569;padding:0 14px 14px}
  </style>
</head>
<body>
  <div class="card">
    <div class="hdr">
      <div class="co">🏛️ <?php echo h_esc($seal['company_name'] ?? 'منظومة السيطرة ERP — بوابة التحقق الذري'); ?></div>
      <h1>شهادة التحقق والمصادقة الإلكترونية</h1>
      <?php if ($seal): ?>
        <div class="badge ok">✅ كشف حساب أصلي وموثّق ذرياً</div>
      <?php else: ?>
        <div class="badge bad">❌ رمز تحقق غير مسجل أو غير صالح</div>
      <?php endif; ?>
    </div>

    <div class="body">
      <?php if ($flashMsg): ?>
        <div class="flash <?php echo h_esc($flashType); ?>"><?php echo h_esc($flashMsg); ?></div>
      <?php endif; ?>

      <?php if (!$seal): ?>
        <div style="text-align:center;padding:16px 8px;display:grid;gap:8px">
          <div style="font-size:38px">🛡️</div>
          <b style="font-size:15px;color:#991b1b">لم يتم العثور على شهادة مطابقة لهذا الرمز</b>
          <p style="margin:0;font-size:12.5px;font-weight:700;color:#334155;line-height:1.6">
            الرمز المطلوب: <b style="font-family:Outfit,monospace"><?php echo h_esc($sig ?: '—'); ?></b><br>
            تأكد من مسح رمز QR من الكشف الرسمي الصادر من النظام أو تواصل مع الإدارة المالية.
          </p>
        </div>
      <?php else: ?>
        <div class="sig-box">
          <span>🔏 رمز الختم الذري</span>
          <span class="sig-code"><?php echo h_esc($seal['sig_code']); ?></span>
        </div>

        <div class="bal-grid">
          <div class="bal-box sdg">
            <small>🇸🇩 الرصيد المحلي الموثّق (ج.س)</small>
            <b><?php echo h_esc($sdgFmt); ?></b>
          </div>
          <div class="bal-box usd">
            <small>🇺🇸 الرصيد الأجنبي الموثّق ($)</small>
            <b><?php echo h_esc($usdFmt); ?></b>
          </div>
        </div>

        <div class="kv-grid">
          <div class="kv"><span>👤 اسم الحساب</span><b><?php echo h_esc($seal['account_name']); ?></b></div>
          <div class="kv"><span>🏷️ رمز الحساب</span><b style="font-family:Outfit,monospace"><?php echo h_esc($seal['account_code'] ?: $seal['account_id']); ?></b></div>
          <div class="kv"><span>⚖️ طبيعة الرصيد</span><b><?php echo h_esc($seal['nature_txt'] ?: '—'); ?></b></div>
          <div class="kv"><span>📅 الفترة وعدد الحركات</span><b><?php echo h_esc($seal['period_label']); ?> (<?php echo (int)$seal['rows_count']; ?> حركة)</b></div>
          <div class="kv"><span>💱 سعر الصرف المرجعي</span><b style="font-family:Outfit,monospace"><?php echo number_format((float)$seal['fx_rate'], 0, '.', ','); ?> ج.س</b></div>
          <div class="kv"><span>🕒 تاريخ ووقت التوثيق</span><b style="font-family:Outfit,monospace"><?php echo h_esc($seal['issued_at']); ?></b></div>
          <div class="kv"><span>✍️ المُصدِر المعتمد</span><b><?php echo h_esc($seal['issuer_name']); ?></b></div>
        </div>

        <?php if ($status === 'confirmed'): ?>
          <div class="stamp ok">
            <div style="font-size:26px">✅</div>
            <b style="font-size:15px">تمّت المصادقة الرسمية على صحة الرصيد</b>
            <div style="font-size:12px;font-weight:800">المصادِق: <b><?php echo h_esc($seal['confirmed_by']); ?></b></div>
            <div style="font-size:11.5px;font-weight:800;font-family:Outfit,monospace">التوقيت: <?php echo h_esc($seal['confirmed_at']); ?></div>
          </div>
        <?php elseif ($status === 'disputed'): ?>
          <div class="stamp disputed">
            <div style="font-size:26px">⚠️</div>
            <b style="font-size:15px">تم تسجيل ملاحظة عميل للمراجعة المالية</b>
            <div style="font-size:12px;font-weight:800">المُرسِل: <b><?php echo h_esc($seal['confirmed_by']); ?></b> • <?php echo h_esc($seal['confirmed_at']); ?></div>
            <?php if (!empty($seal['confirm_note'])): ?>
              <div style="background:#ffffff;border:1px solid #d97706;border-radius:10px;padding:8px;font-size:12.5px;font-weight:800;color:#090d16;margin-top:4px"><?php echo nl2br(h_esc($seal['confirm_note'])); ?></div>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <form method="POST" class="conf-box" id="confForm">
            <input type="hidden" name="sig" value="<?php echo h_esc($seal['sig_code']); ?>">
            <h2>✍️ مصادقة العميل على الرصيد (بنقرة واحدة)</h2>
            <input type="text" name="confirmed_by" class="inp" placeholder="اسم المصادِق أو صفته (اختياري)..." maxlength="140">
            <button type="submit" name="decision" value="confirmed" class="btn btn-ok">✅ أُصادق على صحة الرصيد (مطابق 100%)</button>
            <div id="disputeBox" style="display:none;gap:7px">
              <textarea name="confirm_note" class="inp" rows="3" placeholder="اكتب رقم القيد أو تفاصيل الملاحظة هنا..."></textarea>
              <button type="submit" name="decision" value="disputed" class="btn btn-warn">📩 إرسال الملاحظة للإدارة المالية</button>
            </div>
            <button type="button" id="showDisputeBtn" class="btn btn-warn" onclick="document.getElementById('disputeBox').style.display='grid';this.style.display='none'">⚠️ لديّ ملاحظة / اختلاف على قيد</button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <div class="foot">🔒 محمي ببصمة الحوكمة الذرية • أي تعديل يدوي على الكشف يُبطل تطابق هذه الشهادة</div>
  </div>
</body>
</html>
