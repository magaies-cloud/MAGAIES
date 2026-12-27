<?php
if (PHP_SAPI === 'cli-server' && !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && ob_get_level() === 0 && (int)ob_get_length() === 0 && stripos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && !in_array('ob_gzhandler', ob_list_handlers(), true)) { @ob_start('ob_gzhandler'); }

$channelKey = isset($_GET['ch']) ? htmlspecialchars($_GET['ch']) : 'majd';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بث مباشر في الخلفية | السيطرة</title>
    <link rel="stylesheet" href="css/local-fonts.css?v=2027">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Tajawal', system-ui, sans-serif;
            background: #020617;
            color: #f8fafc;
            padding: 14px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 100vh;
            overflow: hidden;
            border: 2px solid #d97706;
            border-radius: 12px;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding-bottom: 8px;
        }
        .title-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 800;
            color: #fde047;
        }
        .ping {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #ef4444;
            box-shadow: 0 0 10px #ef4444;
            animation: none; /* cpu-opt */
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.4); opacity: 0.6; }
        }
        .center-card {
            background: linear-gradient(135deg, rgba(15,23,42,0.9), rgba(30,27,75,0.8));
            border: 1px solid rgba(245,158,11,0.4);
            border-radius: 14px;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 10px 0;
        }
        .icon-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(245,158,11,0.2);
            border: 1px solid rgba(245,158,11,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: #fde047;
            flex-shrink: 0;
        }
        .info { flex: 1; overflow: hidden; }
        .channel-name { font-size: 13px; font-weight: 900; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .channel-sub { font-size: 11px; font-weight: 600; color: #cbd5e1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px; }
        .waves { display: flex; align-items: center; gap: 3px; height: 18px; }
        .bar { width: 3px; background: #f59e0b; border-radius: 2px; animation: none; /* cpu-opt */ }
        .bar:nth-child(1) { height: 8px; animation-delay: 0.1s; }
        .bar:nth-child(2) { height: 16px; animation-delay: 0.3s; background: #fbbf24; }
        .bar:nth-child(3) { height: 12px; animation-delay: 0.5s; background: #fde047; }
        .bar:nth-child(4) { height: 18px; animation-delay: 0.2s; background: #f59e0b; }
        @keyframes eq {
            0%, 100% { transform: scaleY(0.4); }
            50% { transform: scaleY(1.3); }
        }
        audio {
            width: 100%;
            height: 34px;
            border-radius: 10px;
            outline: none;
            background: #020617;
        }
        .footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 11px;
            font-weight: 700;
            color: #94a3b8;
            margin-top: 6px;
        }
        .badge-live {
            color: #ef4444;
            font-family: monospace;
            font-weight: 900;
        }
        .tabs-switch {
            display: flex;
            gap: 6px;
            margin-bottom: 6px;
        }
        .tab-btn {
            flex: 1;
            padding: 4px 6px;
            border-radius: 8px;
            background: rgba(30,41,59,0.7);
            border: 1px solid rgba(255,255,255,0.1);
            color: #cbd5e1;
            font-size: 10px;
            font-weight: 800;
            cursor: pointer;
            text-align: center;
            transition: 0.2s;
        }
        .tab-btn:hover, .tab-btn.active {
            background: #f59e0b;
            color: #020617;
            border-color: #f59e0b;
        }
    </style>
    <style id="global-zero-lag-css">.ambient-bg,.ambient-bg .orb,.preset-ribbon-btn::after,.preset-btn::after,.btn-action-hero::after,.btn-run::after,.action-tab.active::before,.sticky-footer::before{display:none!important;content:none!important}*,*::before,*::after{backdrop-filter:none!important;-webkit-backdrop-filter:none!important;animation:none!important}button,a,input,select,[role="button"]{touch-action:manipulation;-webkit-tap-highlight-color:transparent}button,.btn,.modern-btn,.preset-ribbon-btn,.preset-btn,.btn-action-hero,.btn-run,.action-tab,.fin-card,.pos-grid tbody tr{transition:background-color .08s ease,border-color .08s ease,opacity .08s ease!important}button:hover,.btn:hover,.modern-btn:hover,.preset-ribbon-btn:hover,.preset-btn:hover,.btn-action-hero:hover,.del-btn:hover,.modal-close:hover{transform:none!important}</style>
    <link id="magaies-ophthalmic-ergo-css" rel="stylesheet" href="css/ophthalmic-ergonomics-2027.css?v=2027_gold_v8">
    <script src="js/lang.js?v=2027"></script>
</head>
<body>

    <div class="header">
        <div class="title-badge">
            <span class="ping"></span>
            <span>مشغل البث الخلفي المستقل 24/7</span>
        </div>
        <span class="badge-live">🔴 LIVE</span>
    </div>

    <div class="tabs-switch">
        <button type="button" onclick="switchChannel('makkah')" id="btn-makkah" class="tab-btn">مكة</button>
        <button type="button" onclick="switchChannel('madinah')" id="btn-madinah" class="tab-btn">المدينة</button>
        <button type="button" onclick="switchChannel('majd')" id="btn-majd" class="tab-btn">المجد</button>
        <button type="button" onclick="switchChannel('hadith')" id="btn-hadith" class="tab-btn">الحديث الشريف</button>
    </div>

    <div class="center-card">
        <div class="icon-box" id="ch-icon">📺</div>
        <div class="info">
            <div class="channel-name" id="ch-title">تلفزيون وإذاعة المجد للقرآن الكريم</div>
            <div class="channel-sub" id="ch-sub">بث مباشر متواصل بدون انقطاع</div>
        </div>
        <div class="waves">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </div>
    </div>

    <div>
        <audio id="popout-audio" controls preload="auto" autoplay></audio>
    </div>

    <div class="footer">
        <span style="color: #34d399;">✓ يعمل بشكل متواصل في خلفية الويندوز</span>
        <span style="color: #cbd5e1;">Al-Saytara ERP</span>
    </div>

    <script>
        const CHANNELS = {
            majd: { title: "إذاعة المجد للقرآن الكريم", sub: "تلاوات عطرة خاشعة متواصلة 24/7", url: "https://backup.qurango.net/radio/tarateel", backup: "https://qurango.net/radio/tarateel", emoji: "📻" },
            makkah: { title: "إذاعة مكة المكرمة — الشيخ ماهر المعيقلي", sub: "بث حي ومباشر من بيت الله الحرام 24/7", url: "https://backup.qurango.net/radio/maher", backup: "https://qurango.net/radio/maher", emoji: "🕋" },
            madinah: { title: "إذاعة المدينة المنورة — الشيخ علي الحذيفي", sub: "بث حي ومباشر من الروضة الشريفة 24/7", url: "https://backup.qurango.net/radio/ali_alhuthaifi", backup: "https://qurango.net/radio/ali_alhuthaifi", emoji: "🕌" },
            quran_mp3: { title: "إذاعة القرآن الكريم MP3", sub: "تلاوات خاشعة لكبار القراء 24/7", url: "https://backup.qurango.net/radio/tarateel", backup: "https://qurango.net/radio/tarateel", emoji: "🎧" },
            hadith: { title: "إذاعة صحيح البخاري والحديث الشريف", sub: "أحاديث النبي ﷺ والسنة النبوية المطهرة 24/7", url: "https://backup.qurango.net/radio/saheh-bokharee", backup: "https://qurango.net/radio/saheh-bokharee", emoji: "📜" },
            hadith_bukhari: { title: "إذاعة صحيح البخاري", sub: "قراءة أحاديث الجامع الصحيح للإمام البخاري", url: "https://backup.qurango.net/radio/saheh-bokharee", backup: "https://qurango.net/radio/saheh-bokharee", emoji: "📜" },
            hadith_muslim: { title: "إذاعة صحيح مسلم", sub: "قراءة أحاديث صحيح مسلم رحمه الله", url: "https://backup.qurango.net/radio/saheh-muslim", backup: "https://qurango.net/radio/saheh-muslim", emoji: "📗" },
            hadith_riyad: { title: "إذاعة رياض الصالحين", sub: "كتاب رياض الصالحين للإمام النووي", url: "https://backup.qurango.net/radio/riyad", backup: "https://qurango.net/radio/riyad_assaliheen", emoji: "🌿" },
            hadith_shmaeel: { title: "إذاعة الشمائل المحمدية", sub: "أحاديث صفات وأخلاق النبي ﷺ", url: "https://backup.qurango.net/radio/shmaeel", backup: "https://qurango.net/radio/shmaeel", emoji: "✨" },
            hadith_siyra: { title: "إذاعة في ظلال السيرة النبوية", sub: "400 حلقة متواصلة في سيرة الحبيب ﷺ", url: "https://backup.qurango.net/radio/fi_zilal_alsiyra", backup: "https://backup.qurango.net/radio/almukhtasar_fi_alsiyra", emoji: "🕌" },
            hadith_sahabah: { title: "إذاعة صور من حياة الصحابة", sub: "مواقف وأحاديث جيل الصحابة", url: "https://backup.qurango.net/radio/sahabah", backup: "https://qurango.net/radio/sahabah", emoji: "👥" },
            aljazeera: { title: "قناة الجزيرة الإخبارية (صوتي مباشر)", sub: "تغطية إخبارية حية 24/7", url: "https://live-hls-audio-web-aja.getaj.net/VOICE-AJA/index.m3u8", backup: "https://live-hls-web-aja.getaj.net/AJA/index.m3u8", emoji: "🔴" },
            bbc_arabic: { title: "إذاعة BBC عربي (بث مباشر)", sub: "الأخبار والبرامج المباشرة 24/7", url: "https://vs-hls-pushb-ww-live.akamaized.net/x=4/i=urn:bbc:pips:service:bbc_arabic_tv/mobile_wifi_main_hd_abr_v2.m3u8", backup: "https://vs-hls-pushb-ww.live.cf.md.bbci.co.uk/x=4/i=urn:bbc:pips:service:bbc_arabic_tv/pc_hd_abr_v2.m3u8", emoji: "🌐" }
        };

        const initialKey = '<?= $channelKey ?>' || 'majd';
        const audio = document.getElementById('popout-audio');
        const titleEl = document.getElementById('ch-title');
        const subEl = document.getElementById('ch-sub');
        const iconEl = document.getElementById('ch-icon');
        let currentUrl = '', backupUrl = '', failoverTimer = null, reconnectTimer = null, popHls = null, playToken = 0;

        function getStorageKeys() {
            const keys = ['elsajana_global_media_state'];
            try {
                const tid = localStorage.getItem('currentTenantId');
                if (tid) keys.push('tenant_' + tid + '_elsajana_global_media_state');
            } catch(_) {}
            return keys;
        }

        function ensureHls(cb) {
            if (typeof Hls !== 'undefined') { cb(); return; }
            const s = document.createElement('script');
            s.src = 'js/hls.light.min.js';
            s.onload = s.onerror = cb;
            document.head.appendChild(s);
        }

        function startStreamUrl(url, fallback, token) {
            clearTimeout(failoverTimer);
            clearTimeout(reconnectTimer);
            if (popHls) { try { popHls.destroy(); } catch(_) {} popHls = null; }
            currentUrl = url;
            backupUrl = fallback || '';

            if (url.indexOf('.m3u8') !== -1 && !audio.canPlayType('application/vnd.apple.mpegurl')) {
                ensureHls(function() {
                    if (token !== playToken) return;
                    if (typeof Hls !== 'undefined' && Hls.isSupported()) {
                        popHls = new Hls({ enableWorker: true, startLevel: 0, autoLevelCapping: 0, maxBufferLength: 18, maxMaxBufferLength: 36, liveSyncDurationCount: 2, manifestLoadingTimeOut: 7000, fragLoadingTimeOut: 10000 });
                        popHls.loadSource(url);
                        popHls.attachMedia(audio);
                        popHls.on(Hls.Events.MANIFEST_PARSED, function() { audio.play().catch(function(){}); });
                        popHls.on(Hls.Events.ERROR, function(ev, data) {
                            if (data && data.fatal) {
                                if (backupUrl && currentUrl !== backupUrl) startStreamUrl(backupUrl, url, token);
                                else try { popHls.startLoad(); } catch(_) {}
                            }
                        });
                    }
                });
                return;
            }

            audio.pause();
            audio.removeAttribute('src');
            audio.load();
            audio.src = url;
            audio.play().catch(function(){});

            if (backupUrl && backupUrl !== url) {
                failoverTimer = setTimeout(function() {
                    if (token === playToken && (audio.readyState < 2 || audio.paused)) {
                        startStreamUrl(backupUrl, url, token);
                    }
                }, 4000);
            }
        }

        audio.addEventListener('playing', function() { clearTimeout(failoverTimer); clearTimeout(reconnectTimer); });
        ['error', 'stalled', 'ended'].forEach(function(evName) {
            audio.addEventListener(evName, function() {
                if (!currentUrl) return;
                clearTimeout(reconnectTimer);
                const tok = playToken;
                reconnectTimer = setTimeout(function() {
                    if (tok !== playToken) return;
                    const nextUrl = (backupUrl && backupUrl !== currentUrl) ? backupUrl : currentUrl;
                    startStreamUrl(nextUrl, currentUrl, tok);
                }, evName === 'stalled' ? 5000 : 1800);
            });
        });
        window.addEventListener('online', function() {
            if (currentUrl && (audio.paused || audio.readyState < 2)) startStreamUrl(currentUrl, backupUrl, ++playToken);
        });

        let bc = null;
        try {
            bc = new BroadcastChannel('elsajana_media_broadcast');
            bc.onmessage = function(ev) {
                if (ev.data && ev.data.type === 'STATE_CHANGED' && ev.data.state) {
                    const st = ev.data.state;
                    if (st.extraMeta && st.extraMeta.channelKey && CHANNELS[st.extraMeta.channelKey]) {
                        switchChannel(st.extraMeta.channelKey, false);
                    } else if (st.sourceUrl) {
                        titleEl.innerText = st.title || 'بث مباشر';
                        if (st.extraMeta && st.extraMeta.sub) subEl.innerText = st.extraMeta.sub;
                        startStreamUrl(st.sourceUrl, (st.extraMeta && st.extraMeta.backupAudioUrl) || '', ++playToken);
                    }
                } else if (ev.data && ev.data.type === 'STOP_ALL') {
                    clearTimeout(failoverTimer);
                    clearTimeout(reconnectTimer);
                    currentUrl = '';
                    if (popHls) { try { popHls.destroy(); } catch(_) {} popHls = null; }
                    audio.pause();
                }
            };
        } catch(e) {}

        function switchChannel(key, notify = true) {
            const ch = CHANNELS[key] || CHANNELS.majd;
            titleEl.innerText = ch.title;
            subEl.innerText = ch.sub;
            iconEl.innerText = ch.emoji;
            startStreamUrl(ch.url, ch.backup || '', ++playToken);

            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            const activeBtn = document.getElementById('btn-' + key);
            if (activeBtn) activeBtn.classList.add('active');

            if (notify) {
                try {
                    const payload = {
                        active: true,
                        type: 'tv',
                        sourceUrl: ch.url,
                        title: ch.title,
                        extraMeta: { channelKey: key, sub: ch.sub, backupAudioUrl: ch.backup || '' },
                        startedAt: Date.now(),
                        usePopout: true,
                        activeTabId: 'POPOUT_PLAYER'
                    };
                    const json = JSON.stringify(payload);
                    getStorageKeys().forEach(function(k) { localStorage.setItem(k, json); });
                    localStorage.setItem('erp_bg_media_playing', '1');
                    if (bc) bc.postMessage({ type: 'STATE_CHANGED', state: payload });
                } catch(e) {}
            }
        }

        window.addEventListener('beforeunload', function() {
            try {
                getStorageKeys().forEach(function(k) {
                    const raw = localStorage.getItem(k);
                    if (!raw) return;
                    const st = JSON.parse(raw);
                    st.usePopout = false;
                    st.activeTabId = '';
                    localStorage.setItem(k, JSON.stringify(st));
                });
                if (bc) bc.postMessage({ type: 'POPOUT_CLOSED' });
            } catch(e) {}
        });

        // Initialize with requested channel
        switchChannel(initialKey, true);
    </script>
<script>(function(){var m=document.cookie.match(/(?:^|;\s*)erp_lang=(ar|en|zh)(?:;|$)/),lg=localStorage.getItem('erp_lang')||(m?m[1]:'ar')||'ar';if(lg!=='ar'){document.documentElement.setAttribute('dir','ltr');document.documentElement.setAttribute('lang',lg);var s=document.createElement('script');s.src='js/lang-6pack.js?v=2027_v6_oxford';document.head.appendChild(s);}})();</script>
</body>
</html>
