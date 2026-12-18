<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
if (!headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() <= 1 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

$channel = preg_replace('/[^a-zA-Z0-9_-]/', '', $_GET['channel'] ?? 'fin_qr_default');
$waPhone = preg_replace('/[^0-9]/', '', $_GET['wa'] ?? '');
$tidBridge = (int)($_GET['t'] ?? $_COOKIE['currentTenantId'] ?? $_COOKIE['mg_tenant_id'] ?? 0);
if ($waPhone === '') {
    try {
        if (file_exists(__DIR__ . '/db_bridge.php')) {
            require_once __DIR__ . '/db_bridge.php';
            $pdoB = function_exists('getDBConnection') ? getDBConnection() : null;
            if ($pdoB && $tidBridge > 0) {
                $stW = $pdoB->prepare("SELECT setting_value FROM global_settings WHERE setting_key = ? LIMIT 1");
                $stW->execute(['tenant_' . $tidBridge . '_wa_channel_phones']);
                if ($rvW = $stW->fetchColumn()) {
                    $mapW = json_decode((string)$rvW, true) ?: [];
                    foreach ($mapW as $phV) { $d = preg_replace('/\D+/', '', (string)$phV); if (strlen($d) >= 8) { $waPhone = $d; break; } }
                }
            }
        }
    } catch (Throwable $e) {}
}
if ($waPhone === '') {
    $candDirs = $tidBridge > 0 ? glob(__DIR__ . '/baileys_auth_wa_tenant_' . $tidBridge . '*/creds.json') : glob(__DIR__ . '/baileys_auth_wa_tenant_*/creds.json');
    foreach (($candDirs ?: []) as $cf) {
        $cj = @json_decode((string)@file_get_contents($cf), true);
        $mePh = preg_replace('/\D+/', '', explode('@', explode(':', (string)($cj['me']['id'] ?? ''))[0])[0]);
        if (strlen($mePh) >= 8) { $waPhone = $mePh; break; }
    }
}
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
.wa-picker{display:none;margin:-4px 0 12px;padding:10px;border-radius:16px;background:rgba(2,6,23,0.88);border:1.5px solid rgba(37,211,102,0.55);text-align:right}
.wa-picker.open{display:block}
.wa-picker-ttl{font-size:0.84rem;font-weight:900;color:#86efac;margin-bottom:8px;text-align:center}
.wa-opt{width:100%;border:1.4px solid rgba(148,163,184,0.35);border-radius:12px;padding:10px 12px;margin-bottom:7px;background:rgba(30,41,59,0.92);color:#fff;font-size:0.92rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:space-between}
.wa-opt:last-child{margin-bottom:0}
.wa-opt-std{border-color:#22c55e;background:linear-gradient(135deg,rgba(22,163,74,0.35),rgba(21,128,61,0.45))}
.wa-opt-biz{border-color:#14b8a6;background:linear-gradient(135deg,rgba(13,148,136,0.35),rgba(15,118,110,0.45))}
.wa-opt-all{border-color:#38bdf8;background:linear-gradient(135deg,rgba(2,132,199,0.35),rgba(3,105,161,0.45))}
#status{margin-top:14px;padding:12px;border-radius:14px;font-weight:800;font-size:1rem;display:none}
.ok{display:block!important;background:rgba(16,185,129,0.2);border:1.5px solid #34d399;color:#6ee7b7}
.wait{display:block!important;background:rgba(56,189,248,0.18);border:1.5px solid #38bdf8;color:#bae6fd}
.err{display:block!important;background:rgba(239,68,68,0.2);border:1.5px solid #f87171;color:#fecaca}
.cap-bar{display:flex;align-items:center;justify-content:space-between;gap:8px;background:rgba(15,23,42,0.85);border:1.5px solid rgba(56,189,248,0.45);border-radius:12px;padding:7px 12px;margin-bottom:12px;font-size:0.86rem;font-weight:900;color:#bae6fd}
.cap-bar.full{background:rgba(185,28,28,0.28);border-color:#f87171;color:#fecaca}
.cap-reset{border:1px solid #38bdf8;background:rgba(56,189,248,0.18);color:#e0f2fe;border-radius:8px;padding:3px 9px;font-size:0.78rem;font-weight:900;cursor:pointer;display:none}
.btn:disabled{opacity:0.42;cursor:not-allowed;filter:grayscale(0.4)}
.preview-hint{margin-top:12px;font-size:0.84rem;font-weight:800;color:#7dd3fc;display:none}
.preview-row{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:8px}
.pv-item{position:relative;width:74px;height:74px;border-radius:12px;overflow:hidden;border:2px solid #22d3ee;cursor:pointer;box-shadow:0 4px 12px rgba(0,0,0,0.45);transition:transform .15s}
.pv-item:active{transform:scale(0.94)}
.pv-item img{width:100%;height:100%;object-fit:cover;display:block}
.pv-num{position:absolute;top:3px;right:3px;background:rgba(2,6,23,0.82);color:#38bdf8;font-size:0.7rem;font-weight:900;padding:1px 6px;border-radius:99px;border:1px solid rgba(56,189,248,0.5)}
#lb{position:fixed;inset:0;z-index:9999;background:rgba(2,6,23,0.96);display:none;flex-direction:column;align-items:center;justify-content:space-between;padding:14px 12px 18px;backdrop-filter:blur(8px)}
#lb.open{display:flex}
.lb-top{width:100%;max-width:560px;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-shrink:0}
.lb-counter{background:rgba(56,189,248,0.16);border:1.5px solid #38bdf8;color:#e0f2fe;padding:5px 10px;border-radius:99px;font-weight:900;font-size:0.86rem;white-space:nowrap}
.lb-actions{display:flex;align-items:center;gap:5px}
.lb-btn{border:1.5px solid rgba(148,163,184,0.45);background:rgba(30,41,59,0.9);color:#fff;border-radius:10px;padding:6px 10px;font-size:0.88rem;font-weight:900;cursor:pointer;line-height:1}
.lb-btn-arrow{background:linear-gradient(135deg,#0284c7,#0369a1);border-color:#38bdf8;padding:6px 11px;font-size:0.95rem}
.lb-btn-arrow:disabled{opacity:0.32;cursor:not-allowed}
.lb-btn-close{background:rgba(239,68,68,0.22);border-color:#f87171;color:#fecaca}
.lb-stage{flex:1;width:100%;display:flex;align-items:center;justify-content:center;overflow:auto;margin:6px 0 0;-webkit-overflow-scrolling:touch}
.lb-stage.is-zoomed{display:block;text-align:center}
#lb-img{max-width:97vw;max-height:89vh;border-radius:10px;border:2px solid rgba(56,189,248,0.55);box-shadow:0 16px 40px rgba(0,0,0,0.8);object-fit:contain;transition:transform .2s;cursor:zoom-in}
#lb-img.zoomed{max-width:none;max-height:none;width:175vw;cursor:zoom-out}
.lb-nav{width:100%;max-width:560px;display:flex;align-items:center;justify-content:space-between;gap:10px}
.lb-nav .lb-btn{flex:1;padding:12px;font-size:1.05rem;background:linear-gradient(135deg,#0284c7,#0369a1);border-color:#38bdf8}
.lb-nav .lb-btn:disabled{opacity:0.35;cursor:not-allowed}
</style>
    <link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=2027_gold_v8">
    <script src="js/lang.js?v=2027"></script>
</head>
<body>
<div class="card">
    <div class="badge"><span class="dot"></span> <span>متصل بشاشة الحركة المالية</span></div>
    <h1>📱 إرسال الإشعار للكمبيوتر</h1>
    <p class="sub">اختر صورة التحويل (بنكك / فوري / أوكاش) من الاستوديو أو صوّرها بالكاميرا ليتم فحصها وإدراجها فوراً في الكمبيوتر.</p>

    <div class="cap-bar" id="cap-bar">
        <span id="cap-text">📦 عداد الدفعة: 0 إشعار (مفتوح بلا حد)</span>
        <button type="button" class="cap-reset" id="cap-reset-btn" onclick="resetMobileBatchCap()">🔄 دفعة جديدة</button>
    </div>

    <input type="file" id="inp-gallery" accept="image/*" multiple style="display:none">
    <input type="file" id="inp-cam" accept="image/*" capture="environment" style="display:none">

    <button type="button" class="btn btn-gallery" id="btn-gal" onclick="document.getElementById('inp-gallery').click()">🖼️ اختيار من الاستوديو</button>
    <button type="button" class="btn btn-cam" id="btn-cm" onclick="document.getElementById('inp-cam').click()">📷 تصوير الإشعار بالكاميرا</button>
    <button type="button" class="btn btn-wa" id="btn-wa" onclick="openWhatsAppSession()">
        <span>💬 الذهاب إلى واتساب الهاتف</span>
        <span class="wa-pill <?php echo $waPhone ? 'wa-pill-on' : 'wa-pill-off'; ?>"><?php echo $waPhone ? '🟢 مربوط' : '🔴 غير مربوط'; ?></span>
    </button>
    <div id="wa-picker" class="wa-picker">
        <div class="wa-picker-ttl">اختر نسخة الواتساب المطلوبة من جهازك:</div>
        <button type="button" class="wa-opt wa-opt-std" onclick="launchWhatsAppVariant('standard')"><span>💚 واتساب العادي (WhatsApp)</span><span>فتح ◀</span></button>
        <button type="button" class="wa-opt wa-opt-biz" onclick="launchWhatsAppVariant('business')"><span>💼 واتساب الأعمال (Business)</span><span>فتح ◀</span></button>
        <button type="button" class="wa-opt wa-opt-all" onclick="launchWhatsAppVariant('chooser')"><span>📱 إظهار كل نسخ الواتساب (الـ 4 تطبيقات)</span><span>اختيار ◀</span></button>
        <button type="button" class="wa-opt" onclick="launchWhatsAppVariant('copy')"><span>📋 نسخ كود الجلسة لأي واتساب مستنسخ</span><span>نسخ</span></button>
    </div>
    <button type="button" class="btn" id="btn-disc" onclick="disconnectPhone()" style="background:rgba(239,68,68,0.16);border:1.6px solid rgba(239,68,68,0.75);color:#fca5a5;padding:12px;font-size:0.98rem;margin-bottom:2px;">🔌 إلغاء ربط الجوال</button>

    <div id="status"></div>
    <div id="preview-hint" class="preview-hint">👆 اضغط على أي إشعار لتكبيره ومراجعته</div>
    <div class="preview-row" id="previews"></div>
</div>
<div id="lb" onclick="if(event.target===this)closeLightbox()">
    <div class="lb-top">
        <div class="lb-actions">
            <button type="button" class="lb-btn lb-btn-arrow" id="lb-prev" onclick="stepLb(-1)" title="السابق">▶</button>
            <span class="lb-counter" id="lb-counter">1 / 1</span>
            <button type="button" class="lb-btn lb-btn-arrow" id="lb-next" onclick="stepLb(1)" title="التالي">◀</button>
        </div>
        <div class="lb-actions">
            <button type="button" class="lb-btn" id="lb-zoom-btn" onclick="toggleLbZoom()">🔍</button>
            <button type="button" class="lb-btn lb-btn-close" onclick="closeLightbox()">✕</button>
        </div>
    </div>
    <div class="lb-stage" id="lb-stage" onclick="if(event.target===this)closeLightbox()">
        <img id="lb-img" alt="معاينة الإشعار" onclick="toggleLbZoom()">
    </div>
</div>
<script>
const CHANNEL = <?php echo json_encode($channel); ?>;
const WA_PHONE = <?php echo json_encode($waPhone); ?>;
function openWhatsAppSession(){
    const pk = document.getElementById('wa-picker');
    if (pk) pk.classList.toggle('open');
}
function launchWhatsAppVariant(mode){
    const ph = encodeURIComponent(WA_PHONE || '');
    const txt = encodeURIComponent('#SESSION_' + CHANNEL);
    const phoneParam = ph ? ('phone=' + ph + '&') : '';
    const fallbackUrl = ph ? ('https://wa.me/' + ph + '?text=' + txt) : ('https://api.whatsapp.com/send?text=' + txt);
    const isAndroid = /Android/i.test(navigator.userAgent || '');
    if (mode === 'copy') {
        const msg = '#SESSION_' + CHANNEL;
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(msg).catch(()=>{});
        const st = document.getElementById('status');
        st.className = 'ok';
        st.textContent = '📋 تم نسخ كود الجلسة (' + msg + ')' + (WA_PHONE ? (' — الصقه وأرسله للرقم ' + WA_PHONE) : ' — الصقه في محادثة واتساب المؤسسة.');
        return;
    }
    if (mode === 'standard') {
        window.location.href = isAndroid
            ? ('intent://send?' + phoneParam + 'text=' + txt + '#Intent;scheme=whatsapp;package=com.whatsapp;S.browser_fallback_url=' + encodeURIComponent(fallbackUrl) + ';end')
            : ('whatsapp://send?' + phoneParam + 'text=' + txt);
    } else if (mode === 'business') {
        window.location.href = isAndroid
            ? ('intent://send?' + phoneParam + 'text=' + txt + '#Intent;scheme=whatsapp;package=com.whatsapp.w4b;S.browser_fallback_url=' + encodeURIComponent(fallbackUrl) + ';end')
            : fallbackUrl;
    } else {
        window.location.href = 'whatsapp://send?' + phoneParam + 'text=' + txt;
    }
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

function getMobileBatchCap(){ return { cap: 9999, left: 0 }; }
let uploadedGallery = [];
let lbIdx = 0;
function updateBatchCapUI(){
    const cnt = uploadedGallery.filter(Boolean).length;
    const bar = document.getElementById('cap-bar');
    const txt = document.getElementById('cap-text');
    const rst = document.getElementById('cap-reset-btn');
    if (bar) bar.classList.remove('full');
    if (txt) {
        txt.textContent = cnt > 0 ? ('📦 عداد الدفعة: ' + cnt + ' إشعار (مفتوح بلا حد)') : '📦 عداد الدفعة: 0 إشعار (مفتوح بلا حد)';
    }
    if (rst) rst.style.display = cnt > 0 ? 'inline-block' : 'none';
    ['btn-gal','btn-cm'].forEach(id => { const b = document.getElementById(id); if (b) b.disabled = false; });
}
function resetMobileBatchCap(){
    uploadedGallery = [];
    renderGallery();
    updateBatchCapUI();
    const st = document.getElementById('status');
    st.className = 'wait';
    st.textContent = '🔄 تم تصفير العداد — جاهز لدفعة جديدة مفتوحة بلا حد.';
}
updateBatchCapUI();
function renderGallery(){
    const pv = document.getElementById('previews');
    const hint = document.getElementById('preview-hint');
    pv.innerHTML = '';
    uploadedGallery.forEach((src, i) => {
        if (!src) return;
        const box = document.createElement('div');
        box.className = 'pv-item';
        box.onclick = () => openLightbox(i);
        const im = document.createElement('img');
        im.src = src;
        im.alt = 'إشعار ' + (i + 1);
        const badge = document.createElement('span');
        badge.className = 'pv-num';
        badge.textContent = i + 1;
        box.appendChild(im);
        box.appendChild(badge);
        pv.appendChild(box);
    });
    if (hint) hint.style.display = uploadedGallery.filter(Boolean).length ? 'block' : 'none';
    updateBatchCapUI();
}
function openLightbox(index){
    const valid = uploadedGallery.map((s,i)=>s?i:-1).filter(i=>i>=0);
    if (!valid.length) return;
    lbIdx = uploadedGallery[index] ? index : valid[0];
    const img = document.getElementById('lb-img');
    img.classList.remove('zoomed');
    document.getElementById('lb-stage').classList.remove('is-zoomed');
    document.getElementById('lb-zoom-btn').textContent = '🔍 تكبير';
    updateLightbox();
    document.getElementById('lb').classList.add('open');
}
function updateLightbox(){
    const valid = uploadedGallery.map((s,i)=>s?i:-1).filter(i=>i>=0);
    const pos = Math.max(0, valid.indexOf(lbIdx));
    lbIdx = valid[pos] ?? 0;
    document.getElementById('lb-img').src = uploadedGallery[lbIdx] || '';
    document.getElementById('lb-counter').textContent = 'إشعار ' + (pos + 1) + ' من ' + valid.length;
    document.getElementById('lb-prev').disabled = pos <= 0;
    document.getElementById('lb-next').disabled = pos >= valid.length - 1;
}
function stepLb(dir){
    const valid = uploadedGallery.map((s,i)=>s?i:-1).filter(i=>i>=0);
    const pos = valid.indexOf(lbIdx);
    const nextPos = pos + dir;
    if (nextPos >= 0 && nextPos < valid.length) {
        lbIdx = valid[nextPos];
        const img = document.getElementById('lb-img');
        img.classList.remove('zoomed');
    document.getElementById('lb-stage').classList.remove('is-zoomed');
        document.getElementById('lb-zoom-btn').textContent = '🔍 تكبير';
        updateLightbox();
    }
}
function toggleLbZoom(){
    const img = document.getElementById('lb-img');
    const zoomed = img.classList.toggle('zoomed');
    document.getElementById('lb-stage').classList.toggle('is-zoomed', zoomed);
    document.getElementById('lb-zoom-btn').textContent = zoomed ? '🔎 تصغير' : '🔍 تكبير';
}
function closeLightbox(){
    document.getElementById('lb').classList.remove('open');
    document.getElementById('lb-img').classList.remove('zoomed');
    document.getElementById('lb-stage').classList.remove('is-zoomed');
}
(function(){
    let sx = 0, sy = 0;
    const stg = document.getElementById('lb-stage');
    if (stg) {
        stg.addEventListener('touchstart', e => { if (e.touches.length === 1) { sx = e.touches[0].clientX; sy = e.touches[0].clientY; } }, {passive:true});
        stg.addEventListener('touchend', e => {
            if (!e.changedTouches.length || document.getElementById('lb-img').classList.contains('zoomed')) return;
            const dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy;
            if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) stepLb(dx > 0 ? 1 : -1);
        }, {passive:true});
    }
    document.addEventListener('keydown', e => {
        if (!document.getElementById('lb').classList.contains('open')) return;
        if (e.key === 'Escape') closeLightbox();
        else if (e.key === 'ArrowLeft') stepLb(1);
        else if (e.key === 'ArrowRight') stepLb(-1);
    });
})();

async function sendFiles(fileList){
    if(!fileList || !fileList.length) return;
    const st = document.getElementById('status');
    const filesArr = Array.from(fileList);
    st.className = 'wait';
    st.textContent = '⚡ جاري الرفع السريع (0 / ' + filesArr.length + ')...';
    const baseOffset = uploadedGallery.length;
    try {
        let done = 0, totalSent = 0, nextIdx = 0;
        const failed = [];
        const concurrency = Math.min(3, filesArr.length);
        const worker = async () => {
            while (nextIdx < filesArr.length) {
                const idx = nextIdx++;
                try {
                    const item = await compressToBlob(filesArr[idx]);
                    uploadedGallery[baseOffset + idx] = item.preview;
                    renderGallery();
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
            const totalNow = uploadedGallery.filter(Boolean).length;
            st.textContent = '✅ تم رفع ' + totalSent + ' إشعار (الإجمالي: ' + totalNow + ')! انظر الآن لشاشة الكمبيوتر.';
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
