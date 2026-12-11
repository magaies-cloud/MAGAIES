<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
if (!headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() <= 1 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

$channel = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['channel'] ?? 'fin_qr_default');
$waPhone = preg_replace('/[^0-9]/', '', $_GET['wa'] ?? '');
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>رفع الإشعارات الفوري للكمبيوتر</title>
<link rel="stylesheet" href="css/local-fonts.css?v=2027">
<style>
*{box-sizing:border-box;margin:0;padding:0;font-family:'Tajawal',sans-serif}
body{background:radial-gradient(circle at top,#0f172a 0%,#020617 70%);color:#f8fafc;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:18px}
.card{width:100%;max-width:420px;background:linear-gradient(160deg,rgba(15,23,42,0.96),rgba(30,41,59,0.92));border:1.8px solid rgba(56,189,248,0.38);border-radius:26px;padding:22px 18px;box-shadow:0 24px 60px rgba(0,0,0,0.78),0 0 32px rgba(56,189,248,0.12);text-align:center;backdrop-filter:blur(14px)}
.badge{display:inline-flex;align-items:center;gap:8px;background:rgba(16,185,129,0.16);border:1.5px solid #10b981;color:#34d399;padding:5px 14px;border-radius:99px;font-weight:900;font-size:0.88rem;margin-bottom:12px}
.dot{width:9px;height:9px;border-radius:50%;background:#10b981;box-shadow:0 0 10px #10b981}
h1{font-size:1.38rem;font-weight:900;margin-bottom:6px;color:#fff;letter-spacing:-0.2px}
p.sub{color:#cbd5e1;font-size:0.90rem;font-weight:700;margin-bottom:18px;line-height:1.5}
.btn{width:100%;border:none;border-radius:16px;padding:16px 16px;font-size:1.12rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:12px;transition:transform 0.15s,box-shadow 0.15s;position:relative}
.btn:active{transform:scale(0.97)}
.btn-gallery{background:linear-gradient(135deg,#06b6d4,#0284c7);color:#fff;box-shadow:0 10px 24px rgba(6,182,212,0.32)}
.btn-cam{background:linear-gradient(135deg,#8b5cf6,#6d28d9);color:#fff;box-shadow:0 10px 24px rgba(139,92,246,0.34)}
.btn-wa{background:linear-gradient(135deg,#25d366,#128c7e);color:#fff;box-shadow:0 10px 24px rgba(37,211,102,0.32);justify-content:space-between;padding:15px 16px}
.wa-pill{font-size:0.74rem;font-weight:900;padding:3px 9px;border-radius:99px;white-space:nowrap}
.wa-pill-on{background:rgba(2,44,34,0.45);border:1px solid rgba(167,243,208,0.6);color:#d1fae5}
.wa-pill-off{background:rgba(127,29,29,0.75);border:1px solid #fca5a5;color:#fee2e2}
#status{margin-top:14px;padding:12px;border-radius:14px;font-weight:800;font-size:1rem;display:none}
.ok{display:block!important;background:rgba(16,185,129,0.2);border:1.5px solid #34d399;color:#6ee7b7}
.wait{display:block!important;background:rgba(56,189,248,0.18);border:1.5px solid #38bdf8;color:#bae6fd}
.err{display:block!important;background:rgba(239,68,68,0.2);border:1.5px solid #f87171;color:#fecaca}
.preview-row{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:12px}
.preview-row img{width:68px;height:68px;object-fit:cover;border-radius:10px;border:2px solid #22d3ee}
</style>
    <link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=2027_gold_v8">
</head>
<body>
<div class="card">
    <div class="badge"><span class="dot"></span> <span>متصل بشاشة الحركة المالية</span></div>
    <h1>📱 إرسال الإشعار للكمبيوتر</h1>
    <p class="sub">اختر صورة التحويل (بنكك / فوري / أوكاش) من الاستوديو أو صوّرها بالكاميرا ليتم فحصها وإدراجها فوراً في الكمبيوتر.</p>

    <input type="file" id="inp-gallery" accept="image/*" multiple style="display:none">
    <input type="file" id="inp-cam" accept="image/*" capture="environment" style="display:none">

    <button type="button" class="btn btn-gallery" id="btn-gal" onclick="document.getElementById('inp-gallery').click()">🖼️ اختيار من الاستوديو</button>
    <button type="button" class="btn btn-cam" id="btn-cm" onclick="document.getElementById('inp-cam').click()">📷 تصوير الإشعار بالكاميرا</button>
    <button type="button" class="btn btn-wa" id="btn-wa" onclick="openWhatsAppSession()">
        <span>💬 الذهاب إلى واتساب الهاتف</span>
        <span class="wa-pill <?php echo $waPhone ? 'wa-pill-on' : 'wa-pill-off'; ?>"><?php echo $waPhone ? '🟢 مربوط' : '🔴 غير مربوط'; ?></span>
    </button>
    <button type="button" class="btn" id="btn-disc" onclick="disconnectPhone()" style="background:rgba(239,68,68,0.16);border:1.6px solid rgba(239,68,68,0.75);color:#fca5a5;padding:12px;font-size:0.98rem;margin-bottom:2px;">🔌 إلغاء ربط الجوال</button>

    <div id="status"></div>
    <div class="preview-row" id="previews"></div>
</div>
<script>
const CHANNEL = <?php echo json_encode($channel); ?>;
const WA_PHONE = <?php echo json_encode($waPhone); ?>;
function openWhatsAppSession(){
    if (!WA_PHONE) {
        const st = document.getElementById('status');
        st.className = 'err';
        st.textContent = '⚠️ واتساب المؤسسة غير مربوط حالياً على الكمبيوتر — استخدم الاستوديو أو الكاميرا، أو اربط واتساب المؤسسة أولاً.';
        return;
    }
    window.location.href = 'https://wa.me/' + encodeURIComponent(WA_PHONE) + '?text=' + encodeURIComponent('#SESSION_' + CHANNEL);
}
let pingTimer = null;
function markDisconnectedUI(){
    if (pingTimer) clearInterval(pingTimer);
    document.querySelector('.badge').innerHTML = '<span>🔌 تم إلغاء ربط الجوال</span>';
    document.querySelector('.badge').style.cssText = 'display:inline-flex;align-items:center;gap:8px;background:rgba(239,68,68,0.2);border:1.5px solid #ef4444;color:#fca5a5;padding:6px 14px;border-radius:99px;font-weight:900;font-size:0.92rem;margin-bottom:14px';
    document.getElementById('btn-gal').style.display = 'none';
    document.getElementById('btn-cm').style.display = 'none';
    const bWa = document.getElementById('btn-wa'); if (bWa) bWa.style.display = 'none';
    document.getElementById('btn-disc').style.display = 'none';
    const st = document.getElementById('status');
    st.className = 'err';
    st.textContent = '🔌 تم فصل ارتباط الجوال بنجاح. للربط مجدداً امسح الباركود الجديد من شاشة الكمبيوتر.';
}
async function disconnectPhone(){
    try { await fetch('api/qr_live_bridge.php?action=disconnect&channel='+encodeURIComponent(CHANNEL),{method:'POST'}); } catch(e){}
    markDisconnectedUI();
}
function pingConnect(){
    fetch('api/qr_live_bridge.php?action=connect&channel='+encodeURIComponent(CHANNEL),{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({device:navigator.userAgent})}).then(r=>r.json()).then(d=>{ if(d && d.disconnected) markDisconnectedUI(); }).catch(()=>{});
}
pingConnect();
pingTimer = setInterval(pingConnect, 6000);

function compressToBlob(file){
    return new Promise((resolve)=>{
        const fallback = () => resolve({ blob: file, preview: URL.createObjectURL(file), name: file.name || 'receipt.jpg' });
        try {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = ()=>{
                try {
                    const maxSide = 1800;
                    let w = img.width, h = img.height;
                    if (w > maxSide || h > maxSide) {
                        if (w > h) { h = Math.round(h * maxSide / w); w = maxSide; }
                        else { w = Math.round(w * maxSide / h); h = maxSide; }
                    }
                    const c = document.createElement('canvas');
                    c.width = w; c.height = h;
                    const ctx = c.getContext('2d');
                    if (ctx) {
                        ctx.imageSmoothingEnabled = true;
                        ctx.imageSmoothingQuality = 'high';
                        ctx.drawImage(img, 0, 0, w, h);
                    }
                    URL.revokeObjectURL(url);
                    c.toBlob((blob)=>{
                        if (blob && blob.size > 0 && blob.size <= 3.5 * 1024 * 1024) resolve({ blob, preview: URL.createObjectURL(blob), name: 'receipt.jpg' });
                        else if (blob && blob.size > 3.5 * 1024 * 1024) {
                            c.toBlob((b2)=>resolve(b2 ? { blob: b2, preview: URL.createObjectURL(b2), name: 'receipt.jpg' } : fallback()), 'image/jpeg', 0.82);
                        } else fallback();
                    }, 'image/jpeg', 0.90);
                } catch (_) { URL.revokeObjectURL(url); fallback(); }
            };
            img.onerror = ()=>{ URL.revokeObjectURL(url); fallback(); };
            img.src = url;
        } catch (_) { fallback(); }
    });
}

async function sendFiles(fileList){
    if(!fileList || !fileList.length) return;
    const st = document.getElementById('status');
    const pv = document.getElementById('previews');
    const filesArr = Array.from(fileList);
    st.className = 'wait';
    st.textContent = '⚡ جاري الرفع السريع (0 / ' + filesArr.length + ')...';
    pv.innerHTML = '';
    try {
        let done = 0, totalSent = 0, nextIdx = 0;
        const failed = [];
        const concurrency = Math.min(4, filesArr.length);
        const worker = async () => {
            while (nextIdx < filesArr.length) {
                const idx = nextIdx++;
                try {
                    const item = await compressToBlob(filesArr[idx]);
                    if (pv.children.length < 18) {
                        const im = document.createElement('img');
                        im.src = item.preview;
                        pv.appendChild(im);
                    }
                    const fd = new FormData();
                    fd.append('images[]', item.blob, item.name);
                    const res = await fetch('api/qr_live_bridge.php?action=push_receipt&channel='+encodeURIComponent(CHANNEL), {
                        method: 'POST',
                        body: fd
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    if (!data || !data.ok) throw new Error(data && data.error ? data.error : 'فشل الحفظ');
                    totalSent += (data.count || 1);
                } catch (e) {
                    failed.push(idx + 1);
                } finally {
                    done++;
                    st.textContent = '⚡ جاري الرفع السريع (' + done + ' / ' + filesArr.length + ')...';
                }
            }
        };
        await Promise.all(Array.from({ length: concurrency }, worker));
        if (totalSent > 0 && !failed.length) {
            st.className = 'ok';
            st.textContent = '✅ تم رفع ' + totalSent + ' إشعار بسرعة فائقة! انظر الآن لشاشة الكمبيوتر.';
        } else if (totalSent > 0) {
            st.className = 'ok';
            st.textContent = '✅ تم رفع ' + totalSent + ' من ' + filesArr.length + ' إشعار (تعذر: #' + failed.join(',') + ').';
        } else {
            throw new Error('تعذر رفع الصور');
        }
    } catch (err) {
        st.className = 'err';
        st.textContent = '❌ تعذر الإرسال (' + (err && err.message ? err.message : 'خطأ اتصال') + ') — حاول مجدداً أو أعد مسح الباركود.';
    }
}
document.getElementById('inp-gallery').addEventListener('change', e=>{ sendFiles(e.target.files); e.target.value=''; });
document.getElementById('inp-cam').addEventListener('change', e=>{ sendFiles(e.target.files); e.target.value=''; });
</script>
<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh)(?:;|$)/),lg=localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar';if(lg!=='ar'){document.documentElement.setAttribute('dir','ltr');document.documentElement.setAttribute('lang',lg);var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v6_oxford';document.head.appendChild(s);}})();</script>
</body>
</html>
