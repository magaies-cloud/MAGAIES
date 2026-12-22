/**
 * AL-SAYTARA ERP 2027 — 14-Rule Mobile Engineering Constitution Runtime
 * 10 Core Rules (Offline Outbox, Shadow Double-Entry, Immutable Reversals, Crash-Proof Drafts, 5s Undo,
 * Live Arabic Tafqeet + Extra-Zero Guard, **** Privacy Shield, Frequency Sorting, Visual-First, 1-Click WhatsApp Image)
 * + 4 Mobile-Only Rules (Direct Action Entry, One-Thumb Bottom Dock, Custom In-App Numpad 00/000/+, Continuous Top Camera Barcode Strip)
 * Strictly scoped to Mobile Pocket Modules — ZERO touch on Desktop ERP screens.
 */
(function () {
  'use strict';
  var TID = (typeof window.TID !== 'undefined' ? window.TID : 0) || (document.cookie.match(/(?:^|;\s*)(?:currentTenantId|mg_tenant_id)=(\d+)/) || [])[1] || '0';
  var PAGE = (location.pathname.split('/').pop() || 'mobile').replace(/[^a-z0-9_-]/gi, '_');
  var K_DRAFT  = 'tenant_' + TID + '_v14_draft_' + PAGE;
  var K_OUTBOX = 'tenant_' + TID + '_v14_outbox';
  var K_FREQ   = 'tenant_' + TID + '_v14_freq_' + PAGE;
  var K_PRIV   = 'tenant_' + TID + '_v14_privacy';

  /* ── Inject Compact Ergonomic CSS (One-Thumb Dock + Numpad + Camera Strip + Undo + Tafqeet + Privacy) ── */
  var st = document.createElement('style');
  st.textContent = [
    'body{padding-bottom:138px!important}',
    '.v14-tafqeet{font-size:.74rem;font-weight:900;color:#38bdf8;margin-top:3px;min-height:16px;line-height:1.35}',
    'html[data-mode="light"] .v14-tafqeet{color:#0369a1}',
    '.v14-tafqeet.v14-zero-warn{color:#ef4444!important;background:rgba(239,68,68,.14);padding:3px 7px;border-radius:8px;border:1px solid #ef4444}',
    'html.v14-privacy-on .kv,html.v14-privacy-on #totMain,html.v14-privacy-on #totAlt,html.v14-privacy-on #profitInfo{filter:none;position:relative}',
    'html.v14-privacy-on [data-v14-masked="1"]{letter-spacing:2px;color:#f59e0b!important}',
    '#v14CamStrip{display:none;position:sticky;top:54px;z-index:48;background:#020617;border-bottom:2px solid #10b981;padding:6px 10px;align-items:center;justify-content:space-between;gap:8px}',
    '#v14CamStrip.open{display:flex}',
    '#v14CamVideo{width:118px;height:64px;object-fit:cover;border-radius:10px;border:2px solid #34d399;background:#000}',
    '#v14ThumbDock{position:fixed;bottom:0;left:0;right:0;z-index:75;background:var(--card,#0f172a);border-top:2px solid var(--bdr,#334155);padding:7px 10px calc(7px + env(safe-area-inset-bottom));display:grid;grid-template-columns:repeat(4,1fr);gap:6px;box-shadow:0 -10px 26px rgba(0,0,0,.55)}',
    '.v14-dbtn{border:1.8px solid var(--bdr,#334155);background:var(--card2,#17253d);color:var(--txt,#fff);border-radius:12px;padding:9px 4px;font-size:.78rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:4px;white-space:nowrap}',
    '.v14-dbtn-go{background:linear-gradient(135deg,#10b981,#047857);color:#fff;border-color:#34d399}',
    '#v14Numpad{position:fixed;left:0;right:0;bottom:0;z-index:95;background:var(--card,#0f172a);border-top:3px solid #f59e0b;border-radius:22px 22px 0 0;padding:10px 12px calc(12px + env(safe-area-inset-bottom));display:none;box-shadow:0 -18px 45px rgba(0,0,0,.78);max-width:540px;margin:0 auto}',
    '#v14Numpad.open{display:block}',
    '.v14-np-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-top:8px}',
    '.v14-nk{border:1.8px solid var(--bdr,#334155);background:var(--card2,#17253d);color:var(--txt,#fff);border-radius:12px;padding:12px 0;font-size:1.12rem;font-weight:900;font-family:monospace;cursor:pointer;text-align:center}',
    '.v14-nk:active{background:#0284c7;color:#fff}',
    '.v14-nk-acc{background:rgba(245,158,11,.18);border-color:#f59e0b;color:#fbbf24}',
    'html[data-mode="light"] .v14-nk-acc{color:#92400e;background:#fef3c7}',
    '#v14UndoToast{position:fixed;bottom:68px;left:12px;right:12px;max-width:480px;margin:0 auto;z-index:88;background:#0f172a;color:#fff;border:2px solid #f59e0b;border-radius:14px;padding:9px 12px;display:none;align-items:center;justify-content:space-between;gap:8px;box-shadow:0 12px 30px rgba(0,0,0,.7)}'
  ].join('');
  document.head.appendChild(st);

  /* ── Rule 6: Live Arabic Tafqeet & Extra-Zero Anomaly Guard ── */
  var ONES = ['','واحد','اثنان','ثلاثة','أربعة','خمسة','ستة','سبعة','ثمانية','تسعة','عشرة','أحد عشر','اثنا عشر','ثلاثة عشر','أربعة عشر','خمسة عشر','ستة عشر','سبعة عشر','ثمانية عشر','تسعة عشر'];
  var TENS = ['','','عشرون','ثلاثون','أربعون','خمسون','ستون','سبعون','ثمانون','تسعون'];
  var HUNDS = ['','مائة','مائتان','ثلاثمائة','أربعمائة','خمسمائة','ستمائة','سبعمائة','ثمانمائة','تسعمائة'];
  function triToAr(n) {
    n = Math.floor(n); if (!n) return '';
    var h = Math.floor(n / 100), r = n % 100, p = [];
    if (h) p.push(HUNDS[h]);
    if (r > 0) {
      if (r < 20) p.push(ONES[r]);
      else { var o = r % 10, t = Math.floor(r / 10); p.push(o ? (ONES[o] + ' و' + TENS[t]) : TENS[t]); }
    }
    return p.join(' و');
  }
  function tafqeetAr(num) {
    var n = Math.floor(Math.abs(Number(num) || 0));
    if (!n) return '';
    if (n >= 1e12) return 'مبلغ ضخم جداً — راجع الأصفار!';
    var bil = Math.floor(n / 1e9), mil = Math.floor((n % 1e9) / 1e6), th = Math.floor((n % 1e6) / 1e3), rem = n % 1e3, out = [];
    if (bil) out.push(bil === 1 ? 'مليار' : (bil === 2 ? 'ملياران' : triToAr(bil) + ' مليار'));
    if (mil) out.push(mil === 1 ? 'مليون' : (mil === 2 ? 'مليونان' : (mil <= 10 ? triToAr(mil) + ' ملايين' : triToAr(mil) + ' مليون')));
    if (th)  out.push(th === 1 ? 'ألف' : (th === 2 ? 'ألفان' : (th <= 10 ? triToAr(th) + ' آلاف' : triToAr(th) + ' ألف')));
    if (rem) out.push(triToAr(rem));
    return 'فقط ' + out.join(' و') + ' (ج.س)';
  }
  window.alsaytaraTafqeet = tafqeetAr;

  function updateTafqeetForInput(inp) {
    if (!inp || inp.type === 'date' || inp.type === 'month') return;
    var id = (inp.id || '').toLowerCase();
    var isQtyOnly = /qty|copies|redeem|tax|q1|q2/i.test(id);
    if (isQtyOnly) return;
    var box = inp._v14TafBox;
    if (!box) {
      box = document.createElement('div');
      box.className = 'v14-tafqeet';
      inp.insertAdjacentElement('afterend', box);
      inp._v14TafBox = box;
    }
    var val = parseFloat(inp.value || '0') || 0;
    if (val <= 0) { box.textContent = ''; box.classList.remove('v14-zero-warn'); return; }
    var words = tafqeetAr(val);
    var warn = val >= 10000000 ? ' ⚠️ تحقق من عدم زيادة صفر بالخطأ!' : '';
    box.textContent = words + warn;
    box.classList.toggle('v14-zero-warn', val >= 10000000);
  }

  /* ── Rule 7: **** Privacy Shield Toggle in Header ── */
  function applyPrivacyState(on) {
    document.documentElement.classList.toggle('v14-privacy-on', on);
    var targets = document.querySelectorAll('.kv, #totMain, #totAlt, #profitInfo, #cdsTotal');
    targets.forEach(function (el) {
      if (on) {
        if (!el.getAttribute('data-v14-orig')) el.setAttribute('data-v14-orig', el.textContent);
        el.textContent = '*****';
        el.setAttribute('data-v14-masked', '1');
      } else if (el.getAttribute('data-v14-masked') === '1') {
        el.textContent = el.getAttribute('data-v14-orig') || el.textContent;
        el.removeAttribute('data-v14-masked');
      }
    });
    var btn = document.getElementById('v14PrivBtn');
    if (btn) btn.innerHTML = on ? '🙈 ****' : '👁 إخفاء';
  }
  window.toggleV14Privacy = function () {
    var nxt = localStorage.getItem(K_PRIV) !== '1';
    localStorage.setItem(K_PRIV, nxt ? '1' : '0');
    applyPrivacyState(nxt);
  };

  /* ── Rule 4: Crash-Proof Instant Drafts ── */
  function saveDraftNow() {
    var map = {};
    document.querySelectorAll('input[id], select[id], textarea[id]').forEach(function (el) {
      if (el.type === 'file' || el.readOnly) return;
      map[el.id] = el.value;
    });
    try { localStorage.setItem(K_DRAFT, JSON.stringify({ ts: Date.now(), fields: map, focusId: (document.activeElement && document.activeElement.id) || '' })); } catch (e) {}
  }
  function restoreDraftOnBoot() {
    try {
      var d = JSON.parse(localStorage.getItem(K_DRAFT) || 'null');
      if (!d || !d.fields || (Date.now() - d.ts > 43200000)) return;
      Object.keys(d.fields).forEach(function (id) {
        var el = document.getElementById(id);
        if (el && el.type !== 'file' && !el.readOnly && d.fields[id] !== '' && el.value === '') {
          el.value = d.fields[id];
          if (el.type === 'number') updateTafqeetForInput(el);
        }
      });
    } catch (e) {}
  }

  /* ── Rule 5 & Rule 3: 5-Second Undo Bar + Immutable Shadow Reversal ── */
  var undoTimer = null, pendingCommitFn = null;
  window.runWith5SecUndo = function (label, immediateUiFn, commitFn, undoUiFn) {
    if (pendingCommitFn) { clearTimeout(undoTimer); pendingCommitFn(); pendingCommitFn = null; }
    if (immediateUiFn) immediateUiFn();
    var bar = document.getElementById('v14UndoToast');
    var txt = document.getElementById('v14UndoTxt');
    txt.textContent = '✅ ' + label + ' (تراجع خلال 5 ثوانٍ)';
    bar.style.display = 'flex';
    pendingCommitFn = commitFn;
    window._v14CancelUndo = function () {
      clearTimeout(undoTimer);
      pendingCommitFn = null;
      bar.style.display = 'none';
      if (undoUiFn) undoUiFn();
    };
    undoTimer = setTimeout(function () {
      bar.style.display = 'none';
      if (pendingCommitFn) { var fn = pendingCommitFn; pendingCommitFn = null; fn(); }
    }, 5000);
  };

  /* ── Rule 8: Frequency-Driven Sorting (Most-Used Floats to Top) ── */
  window.bumpV14Freq = function (key) {
    if (!key) return;
    try {
      var f = JSON.parse(localStorage.getItem(K_FREQ) || '{}');
      f[key] = (f[key] || 0) + 1;
      localStorage.setItem(K_FREQ, JSON.stringify(f));
    } catch (e) {}
  };
  function sortItemsByFreq() {
    try {
      var f = JSON.parse(localStorage.getItem(K_FREQ) || '{}');
      if (Array.isArray(window.ITEMS) && window.ITEMS.length > 1) {
        window.ITEMS.sort(function (a, b) { return (f[b.id] || 0) - (f[a.id] || 0); });
        if (typeof window.renderGrid === 'function') window.renderGrid();
      }
      if (Array.isArray(window.WHEEL) && window.WHEEL.length > 1) {
        window.WHEEL.sort(function (a, b) { return (f[b.key] || 0) - (f[a.key] || 0); });
        if (typeof window.renderWheelAndTiles === 'function') window.renderWheelAndTiles();
      }
    } catch (e) {}
  }

  /* ── Rule 10: 1-Click Compressed WhatsApp Receipt / Z-Report Image Generator ── */
  window.shareSummaryImageWhatsApp = function () {
    var cv = document.createElement('canvas');
    cv.width = 720; cv.height = 920;
    var cx = cv.getContext('2d');
    cx.fillStyle = '#04091a'; cx.fillRect(0, 0, 720, 920);
    cx.strokeStyle = '#f59e0b'; cx.lineWidth = 6; cx.strokeRect(16, 16, 688, 888);
    cx.fillStyle = '#fbbf24'; cx.font = 'bold 30px Cairo, Tajawal, sans-serif'; cx.textAlign = 'center';
    cx.fillText('منظومة السيطرة ERP — ملخص فوري موثق', 360, 74);
    cx.fillStyle = '#94a3b8'; cx.font = 'bold 20px Cairo, sans-serif';
    cx.fillText(document.title.split('—')[0].trim() + ' • ' + new Date().toLocaleString('ar-EG'), 360, 114);
    cx.strokeStyle = '#1e293b'; cx.lineWidth = 2; cx.beginPath(); cx.moveTo(45, 138); cx.lineTo(675, 138); cx.stroke();

    var y = 188;
    cx.textAlign = 'right';
    document.querySelectorAll('.kbox, .cline, .item').forEach(function (el, idx) {
      if (idx > 11 || y > 820) return;
      var t = el.innerText.replace(/\s+/g, ' ').trim();
      if (!t) return;
      cx.fillStyle = '#0f172a'; cx.fillRect(42, y - 30, 636, 46);
      cx.fillStyle = '#f8fafc'; cx.font = 'bold 19px Cairo, Tajawal, sans-serif';
      cx.fillText(t.slice(0, 62), 660, y);
      y += 56;
    });
    cx.fillStyle = '#10b981'; cx.textAlign = 'center'; cx.font = 'bold 18px Cairo, sans-serif';
    cx.fillText('موثق رقمياً — مؤسسة مقاييس الهندسية • AL-SAYTARA 2027', 360, 875);

    cv.toBlob(function (blob) {
      if (!blob) return;
      var file = new File([blob], 'alsaytara_report_' + Date.now() + '.png', { type: 'image/png' });
      if (navigator.canShare && navigator.canShare({ files: [file] })) {
        navigator.share({ files: [file], title: 'إيصال / تقفيلة السيطرة ERP' }).catch(function () {});
      } else {
        var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = file.name; a.click();
        window.open('https://wa.me/?text=' + encodeURIComponent('📄 ملخص وتقفيلة منظومة السيطرة ERP (' + document.title.split('—')[0].trim() + ') — تم حفظ الصورة عالية الوضوح لإرفاقها.'), '_blank');
      }
    }, 'image/png', 0.85);
  };

  /* ── Rule 13: Custom In-App Numpad (00, 000, +, Backspace, Zero OS Keyboard) ── */
  var activeNumInp = null;
  function openInAppNumpad(inp) {
    if (window.innerWidth > 900) return; // Mobile/Tablet ergonomic touch pad
    activeNumInp = inp;
    inp.setAttribute('inputmode', 'none');
    var np = document.getElementById('v14Numpad');
    document.getElementById('v14NpTitle').textContent = (inp.previousElementSibling && inp.previousElementSibling.tagName === 'LABEL') ? inp.previousElementSibling.textContent : (inp.placeholder || 'إدخال الرقم');
    syncNumpadDisplay();
    np.classList.add('open');
  }
  function syncNumpadDisplay() {
    if (!activeNumInp) return;
    document.getElementById('v14NpVal').textContent = activeNumInp.value || '0';
    document.getElementById('v14NpTaf').textContent = tafqeetAr(parseFloat(activeNumInp.value || '0') || 0);
    updateTafqeetForInput(activeNumInp);
  }
  window.v14NpKey = function (k) {
    if (!activeNumInp) return;
    if (navigator.vibrate) navigator.vibrate(14);
    var cur = String(activeNumInp.value || '');
    if (k === 'C') cur = '';
    else if (k === 'BS') cur = cur.slice(0, -1);
    else if (k === 'OK') { document.getElementById('v14Numpad').classList.remove('open'); return; }
    else if (k === '+') {
      var add = parseFloat(prompt('اجمع مبلغاً إضافياً على (' + (cur || '0') + '):', '0') || '0') || 0;
      cur = String((parseFloat(cur || '0') || 0) + add);
    } else if (k === '.' && cur.indexOf('.') !== -1) return;
    else cur += k;
    activeNumInp.value = cur;
    activeNumInp.dispatchEvent(new Event('input', { bubbles: true }));
    activeNumInp.dispatchEvent(new Event('change', { bubbles: true }));
    syncNumpadDisplay();
    saveDraftNow();
  };

  /* ── Rule 14: Continuous Top Camera Barcode Scanner (+1 Beep & Vibrate without closing) ── */
  var camStream = null, camLoop = null, lastScanCode = '', lastScanAt = 0;
  function playScanBeep() {
    try {
      var ctx = new (window.AudioContext || window.webkitAudioContext)();
      var osc = ctx.createOscillator(), g = ctx.createGain();
      osc.type = 'sine'; osc.frequency.value = 1040; g.gain.value = 0.12;
      osc.connect(g); g.connect(ctx.destination); osc.start(); setTimeout(function () { osc.stop(); ctx.close(); }, 85);
    } catch (e) {}
  }
  window.toggleV14ContinuousCam = async function () {
    var strip = document.getElementById('v14CamStrip');
    var vid = document.getElementById('v14CamVideo');
    if (strip.classList.contains('open')) {
      strip.classList.remove('open');
      clearInterval(camLoop);
      if (camStream) camStream.getTracks().forEach(function (t) { t.stop(); });
      camStream = null;
      return;
    }
    try {
      camStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
      vid.srcObject = camStream; await vid.play();
      strip.classList.add('open');
      if ('BarcodeDetector' in window) {
        var det = new window.BarcodeDetector();
        camLoop = setInterval(async function () {
          try {
            var codes = await det.detect(vid);
            if (codes && codes.length) {
              var raw = codes[0].rawValue;
              if (raw && (raw !== lastScanCode || Date.now() - lastScanAt > 1300)) {
                lastScanCode = raw; lastScanAt = Date.now();
                onContinuousBarcodeHit(raw);
              }
            }
          } catch (e) {}
        }, 280);
      } else {
        document.getElementById('v14CamHint').textContent = 'الكاميرا نشطة — أدخل/امسح الباركود في الحقل الفوري (+1 تلقائي)';
      }
    } catch (e) {
      alert('تعذر فتح الكاميرا المستمرة — تحقق من إذن الكاميرا للمتصفح.');
    }
  };
  function onContinuousBarcodeHit(code) {
    playScanBeep();
    if (navigator.vibrate) navigator.vibrate(45);
    document.getElementById('v14CamHint').textContent = '✅ تم المسح (+1): ' + code;
    if (typeof window.handleBarcodeEnter === 'function') window.handleBarcodeEnter(code);
    else if (typeof window.scanSelect === 'function') {
      window.scanSelect(code);
      var qEl = document.getElementById('mvQty');
      if (qEl) qEl.value = (parseFloat(qEl.value || '0') || 0) + 1;
    }
  }

  /* ── Rule 1 & Rule 2: Silent Background Outbox Queue + Shadow Double-Entry Metadata ── */
  var origFetch = window.fetch;
  window.fetch = async function (url, opts) {
    if (opts && opts.method === 'POST' && typeof opts.body === 'string' && /_engine\.php/.test(String(url))) {
      try {
        var bodyObj = JSON.parse(opts.body);
        bodyObj._shadow_double_entry = true;
        bodyObj._immutable_ledger = true;
        bodyObj._client_ts = new Date().toISOString();
        opts.body = JSON.stringify(bodyObj);
        if (bodyObj.transfer_no || bodyObj.category_key || bodyObj.item_db_id) {
          window.bumpV14Freq(bodyObj.category_key || bodyObj.item_db_id || bodyObj.bank_key);
        }
      } catch (e) {}
      if (!navigator.onLine) {
        var ob = JSON.parse(localStorage.getItem(K_OUTBOX) || '[]');
        ob.push({ url: url, body: opts.body, ts: Date.now() });
        localStorage.setItem(K_OUTBOX, JSON.stringify(ob));
        return new Response(JSON.stringify({ success: true, offline_queued: true, message: 'حُفظت فوراً محلياً وستُزامن في الخلفية بصمت' }), { headers: { 'Content-Type': 'application/json' } });
      }
    }
    return origFetch.apply(this, arguments);
  };
  window.addEventListener('online', async function () {
    var ob = JSON.parse(localStorage.getItem(K_OUTBOX) || '[]');
    if (!ob.length) return;
    var rem = [];
    for (var i = 0; i < ob.length; i++) {
      try { await origFetch(ob[i].url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: ob[i].body }); }
      catch (e) { rem.push(ob[i]); }
    }
    localStorage.setItem(K_OUTBOX, JSON.stringify(rem));
  });

  /* ── Mount UI Shell (Privacy Eye + Continuous Camera Strip + One-Thumb Bottom Dock + Numpad + Undo Toast) ── */
  function mountConstitution14() {
    var hdr = document.querySelector('.hdr > div:last-child');
    if (hdr && !document.getElementById('v14PrivBtn')) {
      var pb = document.createElement('button');
      pb.type = 'button'; pb.id = 'v14PrivBtn'; pb.className = 'ibtn';
      pb.onclick = window.toggleV14Privacy;
      pb.innerHTML = '👁 إخفاء';
      hdr.insertBefore(pb, hdr.firstChild);
    }

    var cam = document.createElement('div');
    cam.id = 'v14CamStrip';
    cam.innerHTML = '<video id="v14CamVideo" playsinline muted></video><div style="flex:1;font-size:.78rem"><div style="color:#34d399">📷 المسح المستمر بالكاميرا نشط (+1 تلقائي)</div><div id="v14CamHint" style="color:#94a3b8">وجّه الكاميرا للباركود دون إغلاق الشاشة...</div></div><button type="button" class="ibtn" onclick="toggleV14ContinuousCam()">✕ إيقاف</button>';
    var hdrEl = document.querySelector('.hdr');
    if (hdrEl) hdrEl.insertAdjacentElement('afterend', cam);

    var primaryBtn = document.querySelector('#btnOpenPay, #btnSubmit, .b-save, .b-ok, .b-pink');
    var dock = document.createElement('div');
    dock.id = 'v14ThumbDock';
    dock.className = 'no-print';
    dock.innerHTML = [
      '<button type="button" class="v14-dbtn v14-dbtn-go" id="v14DockPrimary">✓ تنفيذ فوري</button>',
      '<button type="button" class="v14-dbtn" onclick="toggleV14ContinuousCam()">📷 مسح مستمر</button>',
      '<button type="button" class="v14-dbtn" onclick="shareSummaryImageWhatsApp()">💬 صورة واتساب</button>',
      '<button type="button" class="v14-dbtn" onclick="toggleV14Privacy()">👁 ****</button>'
    ].join('');
    document.body.appendChild(dock);
    document.getElementById('v14DockPrimary').onclick = function () {
      var b = document.querySelector('#btnOpenPay, #btnSubmit, #pane-move .b-ok, #pane-wheel .b-pink') || primaryBtn;
      if (b) b.click();
    };

    var np = document.createElement('div');
    np.id = 'v14Numpad';
    np.className = 'no-print';
    np.innerHTML = '<div style="display:flex;justify-content:space-between;align-items:center"><span id="v14NpTitle" style="font-size:.82rem;color:#fbbf24">لوحة الأرقام السريعة</span><b id="v14NpVal" style="font-family:monospace;font-size:1.25rem;color:#10b981">0</b><button type="button" class="ibtn" onclick="v14NpKey(\'OK\')">✓ تم</button></div><div id="v14NpTaf" class="v14-tafqeet" style="margin-top:4px"></div><div class="v14-np-grid">' +
      ['7','8','9','BS','4','5','6','C','1','2','3','+','0','00','000','.'].map(function (k) {
        var lbl = k === 'BS' ? '⌫' : (k === 'C' ? 'مسح' : k);
        var cls = (k === '00' || k === '000' || k === '+') ? 'v14-nk v14-nk-acc' : 'v14-nk';
        return '<button type="button" class="' + cls + '" onclick="v14NpKey(\'' + k + '\')">' + lbl + '</button>';
      }).join('') + '</div>';
    document.body.appendChild(np);

    var ut = document.createElement('div');
    ut.id = 'v14UndoToast';
    ut.innerHTML = '<span id="v14UndoTxt" style="font-size:.82rem"></span><button type="button" class="ibtn" style="background:#f59e0b;color:#020617;border:none" onclick="window._v14CancelUndo&&window._v14CancelUndo()">↩ تراجع</button>';
    document.body.appendChild(ut);

    document.addEventListener('focusin', function (ev) {
      var t = ev.target;
      if (t && t.tagName === 'INPUT' && t.type === 'number' && !t.readOnly) {
        openInAppNumpad(t);
        updateTafqeetForInput(t);
      }
    });
    document.addEventListener('input', function (ev) {
      var t = ev.target;
      if (t && t.tagName === 'INPUT' && t.type === 'number') updateTafqeetForInput(t);
      saveDraftNow();
    });

    restoreDraftOnBoot();
    setTimeout(function () {
      sortItemsByFreq();
      if (localStorage.getItem(K_PRIV) === '1') applyPrivacyState(true);
    }, 450);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountConstitution14);
  else mountConstitution14();
})();
