<?php
/**
 * AL-SAYTARA ERP 2027 — Instant Browser Memory, Disk Cache & Service Worker Cleaner (v216)
 * Preserves authentication cookies/tokens and IndexedDB offline outbox 100% intact.
 */
@ini_set('display_errors', '0');
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Clear-Site-Data: "cache"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
    @setcookie('mg_csd_v216', '1', time() + 31536000, '/');
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>تنظيف الذاكرة المؤقتة — السيطرة</title>
</head>
<body style="background:#01030a;color:#f8fafc;font-family:system-ui,Tahoma,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;text-align:center">
  <div style="max-width:360px;width:100%;background:#091428;border:2px solid #38bdf8;border-radius:20px;padding:24px 18px">
    <div style="font-size:18px;font-weight:900;color:#fef08a;margin-bottom:8px">جاري تنظيف الذاكرة المؤقتة وتحديث الشاشات (v216)...</div>
    <div style="font-size:13px;color:#bae6fd">يتم الآن تفريغ الملفات القديمة وتحميل النسخة الجديدة مع الحفاظ الكامل على بياناتك وجلسة الدخول.</div>
  </div>
  <script>
    (async function () {
      let redirected = false;
      const finish = function () {
        if (redirected) return;
        redirected = true;
        try { localStorage.setItem('mg_ui_cache_ver', 'v216'); } catch (_) {}
        window.location.replace('mobile-dashboard.php?force_mobile=1&_fresh=v216_' + Date.now());
      };
      setTimeout(finish, 2600);
      try {
        try { sessionStorage.clear(); } catch (_) {}
        if ('caches' in window) {
          const keys = await caches.keys();
          await Promise.allSettled(keys.map((k) => caches.delete(k)));
        }
        if ('serviceWorker' in navigator) {
          const regs = await navigator.serviceWorker.getRegistrations();
          await Promise.allSettled(regs.map((r) => r.unregister()));
          await navigator.serviceWorker.register('./sw-live.php?v=2027_01_01_v216', { scope: './', updateViaCache: 'none' });
        }
      } catch (_) {}
      finish();
    })();
  </script>
</body>
</html>
