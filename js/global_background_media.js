/**
 * ════════════════════════════════════════════════════════════════════════════
 * 📡 GLOBAL CROSS-SCREEN BACKGROUND MEDIA & TV CHANNELS ENGINE (v2026.5)
 * ════════════════════════════════════════════════════════════════════════════
 * Al-Sajana Smart ERP 2026 - Global Islamic Live Streaming & Quran Engine
 * Keeps live TV & Quran MP3 playing continuously across ALL ERP screens
 * (Sales, Purchases, Inventory, Vouchers, General Ledger, Reports, Tools, etc.)
 * 
 * 🏆 ZERO-CUT & ZERO-ECHO ARCHITECTURE:
 * 1. ZERO-CUT SEAMLESS CARRIER: window.top maintains the persistent audio stream
 *    while sub-pages load inside a full-viewport zero-margin seamless carrier container.
 *    Result: 0.000s audio cut during screen transitions!
 * 2. SINGLE-MASTER AUDIO MUTEX (القضاء التام على الصدى والازدواجية):
 *    - Every window/tab possesses a unique WINDOW_INSTANCE_ID.
 *    - Only ONE window or tab is EVER permitted to output audio at any given millisecond.
 *    - If another tab, window, or popout starts playing, all other tabs INSTANTLY PAUSE.
 *    - Eliminates doubled audio ("صوت مدبل أو صدى") across all multi-tab or navigation scenarios.
 * 3. TRANSIENT OVERLAP PREVENTION: Outgoing pages pause immediately on unload so they never
 *    overlap with incoming pages.
 * 4. IFRAME SANITIZATION: Child frames never instantiate or retain audio elements.
 * 5. COMPANION POPOUT HARMONIZATION: background_player.php coordinates seamlessly without conflict.
 * 6. AUTOPLAY RESILIENCE (STANDALONE): Glowing prompt bar & universal interaction listeners.
 * ════════════════════════════════════════════════════════════════════════════
 */

(function() {
    'use strict';

    const STORAGE_KEY = 'elsajana_global_media_state';
    const _curPage = ((window.location.pathname || '').toLowerCase().split('/').pop() || '');
    if (['login.php', 'login.html', 'register.php', 'saas-admin.php', 'saas-admin.html'].includes(_curPage)) return;
    const BROADCAST_CHANNEL_NAME = 'elsajana_media_broadcast';
    const isTopWindow = (window.self === window.top);

    // 🛡️ Unique Window / Tab Instance Identifier for Audio Mutex
    const WINDOW_INSTANCE_ID = 'win_' + Date.now() + '_' + Math.random().toString(36).substring(2, 9);

    let activeHlsInstance = null;

    function destroyActiveHls() {
        if (activeHlsInstance) {
            try {
                activeHlsInstance.destroy();
            } catch (e) {}
            activeHlsInstance = null;
        }
    }

    const CHANNELS_INFO = {
        abdulbasit: { title: "إذاعة الشيخ عبدالباسط عبدالصمد", sub: "تلاوة خاشعة هادئة", audioUrl: "https://backup.qurango.net/radio/abdulbasit_abdulsamad_mojawwad", backupAudioUrl: "https://qurango.net/radio/abdulbasit_abdulsamad_mojawwad", icon: "headphones", color: "#38bdf8" },
        minshawi: { title: "إذاعة الشيخ محمد صديق المنشاوي", sub: "تلاوة خاشعة هادئة", audioUrl: "https://backup.qurango.net/radio/mohammed_siddiq_alminshawi", backupAudioUrl: "https://qurango.net/radio/mohammed_siddiq_alminshawi", icon: "headphones", color: "#a78bfa" },
        husary: { title: "إذاعة الشيخ محمود خليل الحصري", sub: "المصحف المرتل بصوت هادئ", audioUrl: "https://backup.qurango.net/radio/mahmoud_khalil_alhussary", backupAudioUrl: "https://qurango.net/radio/mahmoud_khalil_alhussary", icon: "headphones", color: "#fbbf24" },
        quran_mp3: {
            title: "القرآن الكريم MP3 - تلاوات خاشعة لكبار القراء",
            sub: "تلاوات عطرة متواصلة في الخلفية",
            audioUrl: "https://backup.qurango.net/radio/tarateel",
            backupAudioUrl: "https://qurango.net/radio/tarateel",
            icon: "headphones",
            color: "#06b6d4"
        },
        majd: {
            title: "إذاعة القرآن الكريم — تلاوات خاشعة",
            sub: "تلاوات عطرة خاشعة متواصلة 24/7",
            audioUrl: "https://backup.qurango.net/radio/tarateel",
            backupAudioUrl: "https://qurango.net/radio/tarateel",
            icon: "tv",
            color: "#f59e0b"
        },
        makkah: {
            title: "إذاعة القرآن الكريم — الشيخ ماهر المعيقلي",
            sub: "بث حي ومباشر من بيت الله الحرام 24/7",
            audioUrl: "https://backup.qurango.net/radio/maher",
            backupAudioUrl: "https://qurango.net/radio/maher",
            icon: "kaaba",
            color: "#eab308"
        },
        madinah: {
            title: "إذاعة القرآن الكريم — الشيخ علي الحذيفي",
            sub: "بث حي ومباشر من الروضة الشريفة 24/7",
            audioUrl: "https://backup.qurango.net/radio/ali_alhuthaifi",
            backupAudioUrl: "https://qurango.net/radio/ali_alhuthaifi",
            icon: "mosque",
            color: "#10b981"
        },
        hadith: {
            title: "إذاعة صحيح البخاري والحديث الشريف (24/7)",
            sub: "أحاديث النبي ﷺ والسنة النبوية المطهرة",
            audioUrl: "https://backup.qurango.net/radio/saheh-bokharee",
            backupAudioUrl: "https://qurango.net/radio/saheh-bokharee",
            icon: "book-open",
            color: "#a855f7"
        },
        hadith_bukhari: {
            title: "إذاعة صحيح البخاري (بث مباشر 24/7)",
            sub: "قراءة أحاديث الجامع الصحيح للإمام البخاري",
            audioUrl: "https://backup.qurango.net/radio/saheh-bokharee",
            backupAudioUrl: "https://qurango.net/radio/saheh-bokharee",
            icon: "book-open",
            color: "#a855f7"
        },
        hadith_muslim: {
            title: "إذاعة صحيح مسلم (بث مباشر 24/7)",
            sub: "قراءة أحاديث صحيح مسلم رحمه الله",
            audioUrl: "https://backup.qurango.net/radio/saheh-muslim",
            backupAudioUrl: "https://qurango.net/radio/saheh-muslim",
            icon: "book-bookmark",
            color: "#10b981"
        },
        hadith_riyad: {
            title: "إذاعة رياض الصالحين (بث مباشر 24/7)",
            sub: "كتاب رياض الصالحين للإمام النووي",
            audioUrl: "https://backup.qurango.net/radio/riyad",
            backupAudioUrl: "https://qurango.net/radio/riyad_assaliheen",
            icon: "leaf",
            color: "#059669"
        },
        hadith_shmaeel: {
            title: "إذاعة الشمائل المحمدية (بث مباشر 24/7)",
            sub: "أحاديث صفات وأخلاق النبي ﷺ للترمذي",
            audioUrl: "https://backup.qurango.net/radio/shmaeel",
            backupAudioUrl: "https://qurango.net/radio/shmaeel",
            icon: "star-and-crescent",
            color: "#8b5cf6"
        },
        hadith_siyra: {
            title: "إذاعة في ظلال السيرة النبوية (بث مباشر 24/7)",
            sub: "400 حلقة متواصلة في سيرة الحبيب ﷺ",
            audioUrl: "https://backup.qurango.net/radio/fi_zilal_alsiyra",
            backupAudioUrl: "https://backup.qurango.net/radio/almukhtasar_fi_alsiyra",
            icon: "mosque",
            color: "#d97706"
        },
        hadith_sahabah: {
            title: "إذاعة صور من حياة الصحابة (24/7)",
            sub: "مواقف وأحاديث جيل الصحابة رضوان الله عليهم",
            audioUrl: "https://backup.qurango.net/radio/sahabah",
            backupAudioUrl: "https://qurango.net/radio/sahabah",
            icon: "users",
            color: "#0284c7"
        },
        aljazeera: {
            title: "قناة الجزيرة الإخبارية (البث الصوتي المباشر)",
            sub: "تغطية إخبارية حية ومتواصلة على مدار الساعة 24/7",
            audioUrl: "https://live-hls-audio-web-aja.getaj.net/VOICE-AJA/index.m3u8",
            backupAudioUrl: "https://live-hls-web-aja.getaj.net/AJA/index.m3u8",
            icon: "tower-broadcast",
            color: "#ef4444"
        },
        bbc_arabic: {
            title: "قناة بي بي سي عربي الإخبارية - BBC News Arabic (بث مباشر باللغة العربية)",
            sub: "الأخبار والبرامج الإخبارية المباشرة 24/7 باللغة العربية من لندن",
            audioUrl: "https://vs-hls-pushb-ww-live.akamaized.net/x=4/i=urn:bbc:pips:service:bbc_arabic_tv/mobile_wifi_main_hd_abr_v2.m3u8",
            backupAudioUrl: "https://vs-hls-pushb-ww.live.cf.md.bbci.co.uk/x=4/i=urn:bbc:pips:service:bbc_arabic_tv/pc_hd_abr_v2.m3u8",
            icon: "radio",
            color: "#f43f5e"
        }
    };

    let broadcastChannel = null;
    try {
        if (typeof window.BroadcastChannel !== 'undefined') {
            broadcastChannel = new BroadcastChannel(BROADCAST_CHANNEL_NAME);
            broadcastChannel.onmessage = handleBroadcastMessage;
        }
    } catch (e) {}

    // ════════════════════════════════════════════════════════════════════════
    // 🎨 Self-Contained Styles for Media Dock & Header Controls (Cross-Screen)
    // ════════════════════════════════════════════════════════════════════════
    function injectDockStyles() {
        if (document.getElementById('pm-dock-styles')) return;

        const style = document.createElement('style');
        style.id = 'pm-dock-styles';
        style.textContent = `
            html.elsajana-carrier-active,
            html.elsajana-carrier-active body {
                overflow: hidden !important;
                height: 100vh !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            html.elsajana-carrier-active > body > :not(#persistent-media-dock):not(#header-media-popover):not(#header-media-backdrop) {
                display: none !important;
            }
            #persistent-media-dock {
                display: none;
                position: fixed !important;
                bottom: 22px !important;
                left: 50% !important;
                transform: translateX(-50%) !important;
                z-index: 2147483646 !important;
                width: auto !important;
                max-width: calc(100vw - 32px) !important;
                box-sizing: border-box !important;
                direction: rtl !important;
                text-align: right !important;
                font-family: 'Tajawal', system-ui, -apple-system, sans-serif !important;
            }
            #persistent-media-dock.pm-prompt-active {
                display: block !important;
                animation: pmPromptFadeIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) !important;
            }
            @keyframes pmPromptFadeIn {
                from { opacity: 0; transform: translate(-50%, 15px) scale(0.95); }
                to { opacity: 1; transform: translate(-50%, 0) scale(1); }
            }
            .pm-audio-player {
                display: none !important;
            }
            .pm-prompt-resume {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                gap: 14px !important;
                background: linear-gradient(135deg, rgba(20, 10, 35, 0.98), rgba(30, 20, 50, 0.98)) !important;
                border: 2px solid #f59e0b !important;
                color: #ffffff !important;
                font-size: 13px !important;
                font-weight: 800 !important;
                padding: 10px 18px !important;
                border-radius: 50px !important;
                cursor: pointer !important;
                box-shadow: 0 10px 35px rgba(0, 0, 0, 0.85), 0 0 25px rgba(245, 158, 11, 0.65), inset 0 0 12px rgba(245, 158, 11, 0.25) !important;
                backdrop-filter: blur(16px) !important;
                -webkit-backdrop-filter: blur(16px) !important;
                user-select: none !important;
                white-space: nowrap !important;
                transition: transform 0.2s, box-shadow 0.2s !important;
            }
            .pm-prompt-resume:hover {
                transform: scale(1.03) !important;
                box-shadow: 0 12px 40px rgba(0, 0, 0, 0.95), 0 0 35px rgba(245, 158, 11, 0.85) !important;
                border-color: #fde047 !important;
            }
            .pm-prompt-pulse-dot {
                width: 10px !important;
                height: 10px !important;
                border-radius: 50% !important;
                background: #f59e0b !important;
                box-shadow: 0 0 10px #f59e0b !important;
                animation: pmDotPulse 1.2s infinite ease-in-out !important;
                flex-shrink: 0 !important;
            }
            @keyframes pmDotPulse {
                0%, 100% { transform: scale(0.9); opacity: 1; }
                50% { transform: scale(1.4); opacity: 0.5; }
            }
            .pm-prompt-btn {
                background: linear-gradient(135deg, #f59e0b, #d97706) !important;
                color: #000000 !important;
                font-weight: 900 !important;
                font-size: 12px !important;
                padding: 5px 14px !important;
                border-radius: 20px !important;
                border: 1px solid #fef08a !important;
                box-shadow: 0 2px 8px rgba(0,0,0,0.3) !important;
            }

            .header-tv-mini-btn {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 6px !important;
                height: 34px !important;
                padding: 4px 13px !important;
                border-radius: 12px !important;
                background: linear-gradient(135deg, rgba(30, 20, 50, 0.92), rgba(15, 23, 42, 0.98)) !important;
                border: 1.5px solid rgba(245, 158, 11, 0.45) !important;
                color: #f8fafc !important;
                font-family: 'Tajawal', system-ui, -apple-system, sans-serif !important;
                font-size: 12.5px !important;
                font-weight: 800 !important;
                cursor: pointer !important;
                transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
                position: relative !important;
                box-shadow: 0 4px 14px rgba(0,0,0,0.45) !important;
                white-space: nowrap !important;
                user-select: none !important;
                text-decoration: none !important;
            }
            .header-tv-mini-btn:hover {
                transform: translateY(-2px) scale(1.02) !important;
                border-color: #f59e0b !important;
                box-shadow: 0 6px 20px rgba(245, 158, 11, 0.45) !important;
                color: #fef08a !important;
            }
            @keyframes header-tv-pulse-glow {
                0%, 100% {
                    box-shadow: 0 0 16px #f59e0b, 0 0 32px rgba(245, 158, 11, 0.8), inset 0 0 10px rgba(245, 158, 11, 0.4) !important;
                    border-color: #f59e0b !important;
                }
                50% {
                    box-shadow: 0 0 28px #fbbf24, 0 0 50px rgba(251, 191, 36, 0.95), inset 0 0 16px rgba(251, 191, 36, 0.7) !important;
                    border-color: #ffffff !important;
                }
            }
            .header-tv-mini-btn.is-playing {
                border-color: #f59e0b !important;
                background: linear-gradient(135deg, rgba(180, 83, 9, 0.92), rgba(15, 23, 42, 0.98)) !important;
                animation: header-tv-pulse-glow 1.8s infinite ease-in-out !important;
                color: #ffffff !important;
                font-weight: 900 !important;
            }
            .header-tv-mini-btn.is-waiting-gesture {
                border-color: #fbbf24 !important;
                animation: headerTvGestureBlink 1s infinite alternate !important;
            }
            @keyframes headerTvGestureBlink {
                from { box-shadow: 0 0 10px rgba(245, 158, 11, 0.4); }
                to { box-shadow: 0 0 24px rgba(245, 158, 11, 0.95), inset 0 0 8px rgba(254, 240, 138, 0.6); }
            }
            .header-tv-mini-btn.is-playing .header-tv-icon {
                filter: drop-shadow(0 0 8px #fbbf24) !important;
            }
            .header-tv-icon {
                font-size: 15px !important;
                line-height: 1 !important;
            }
            .header-tv-label {
                font-weight: 800 !important;
                color: inherit !important;
            }
            .header-tv-status-dot {
                width: 8px !important;
                height: 8px !important;
                border-radius: 50% !important;
                background-color: #ef4444 !important;
                box-shadow: 0 0 8px #ef4444 !important;
                animation: headerTvPulse 1.4s infinite !important;
                display: inline-block !important;
                flex-shrink: 0 !important;
            }
            @keyframes headerTvPulse {
                0% { transform: scale(0.85); opacity: 1; }
                50% { transform: scale(1.3); opacity: 0.6; }
                100% { transform: scale(0.85); opacity: 1; }
            }

            .subscreen-floating-tv-wrap {
                position: fixed !important;
                top: 15px !important;
                left: 175px !important;
                z-index: 99999 !important;
                display: flex !important;
                align-items: center !important;
                gap: 8px !important;
                animation: tvFloatIn 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
            }
            @keyframes tvFloatIn {
                from { opacity: 0; transform: translateY(-10px) scale(0.9); }
                to { opacity: 1; transform: translateY(0) scale(1); }
            }

            .header-tv-popover {
                position: fixed !important;
                top: 50% !important;
                left: 50% !important;
                transform: translate(-50%, -50%) !important;
                z-index: 2147483647 !important;
                width: 460px !important;
                max-width: calc(100vw - 20px) !important;
                max-height: calc(100vh - 30px) !important;
                overflow-y: auto !important;
                background: linear-gradient(155deg, rgba(15, 23, 42, 0.99), rgba(5, 10, 24, 0.99)) !important;
                border: 2px solid #f59e0b !important;
                border-radius: 24px !important;
                padding: 18px 20px !important;
                box-shadow: 0 25px 80px rgba(0,0,0,0.95), 0 0 50px rgba(245, 158, 11, 0.45) !important;
                backdrop-filter: blur(25px) !important;
                -webkit-backdrop-filter: blur(25px) !important;
                font-family: 'Tajawal', system-ui, -apple-system, sans-serif !important;
                direction: rtl !important;
                text-align: right !important;
                color: #f8fafc !important;
                box-sizing: border-box !important;
                animation: popoverCenterZoom 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
            }
            @keyframes popoverCenterZoom {
                from { opacity: 0; transform: translate(-50%, -46%) scale(0.95); }
                to { opacity: 1; transform: translate(-50%, -50%) scale(1); }
            }
            #header-media-backdrop {
                position: fixed !important;
                inset: 0 !important;
                background: rgba(0, 0, 0, 0.72) !important;
                backdrop-filter: blur(8px) !important;
                -webkit-backdrop-filter: blur(8px) !important;
                z-index: 2147483640 !important;
                transition: opacity 0.2s ease !important;
            }

            .header-pop-ch-btn {
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 3px !important;
                padding: 7px 3px !important;
                border-radius: 11px !important;
                background: rgba(255,255,255,0.05) !important;
                border: 1px solid rgba(255,255,255,0.12) !important;
                color: #f8fafc !important;
                font-size: 10.5px !important;
                font-weight: 800 !important;
                cursor: pointer !important;
                transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
                box-sizing: border-box !important;
                font-family: inherit !important;
                white-space: nowrap !important;
            }
            .header-pop-ch-btn:hover {
                background: rgba(255,255,255,0.14) !important;
                border-color: var(--ch-c) !important;
                color: var(--ch-c) !important;
                transform: translateY(-2px) !important;
                box-shadow: 0 4px 12px rgba(0,0,0,0.3), 0 0 12px var(--ch-c) !important;
            }
            .header-pop-ch-btn.active-ch {
                background: linear-gradient(135deg, rgba(245, 158, 11, 0.3), rgba(15, 23, 42, 0.95)) !important;
                border-color: var(--ch-c) !important;
                box-shadow: 0 0 15px var(--ch-c), inset 0 0 8px var(--ch-c) !important;
                color: #fff !important;
                transform: translateY(-1px) !important;
            }
        `;
        document.head.appendChild(style);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 💾 Storage State Synchronization (Multi-Tenant & Mutex-Aware)
    // ════════════════════════════════════════════════════════════════════════
    const VOLUME_KEY = 'elsajana_global_media_volume';
    const HOST_PREF_KEY = 'elsajana_radio_host_pref';

    function getSavedVolume() {
        try {
            const raw = localStorage.getItem(VOLUME_KEY);
            if (raw !== null) {
                const v = parseFloat(raw);
                if (!isNaN(v) && v >= 0 && v <= 1) return v;
            }
            const slider = document.getElementById('header-media-vol');
            if (slider) {
                const sv = parseFloat(slider.value);
                if (!isNaN(sv) && sv >= 0 && sv <= 1) return sv;
            }
        } catch (e) {}
        return 0.8;
    }

    function saveVolume(val) {
        const v = Math.min(1, Math.max(0, parseFloat(val)));
        if (isNaN(v)) return 0.8;
        try { localStorage.setItem(VOLUME_KEY, String(v)); } catch (e) {}
        return v;
    }

    function getHostFromUrl(url) {
        try { return new URL(url).host.toLowerCase(); } catch (e) { return ''; }
    }

    function markFastestHost(url) {
        const h = getHostFromUrl(url);
        if (!h || (h !== 'backup.qurango.net' && h !== 'qurango.net')) return;
        try {
            localStorage.setItem(HOST_PREF_KEY, JSON.stringify({ host: h, ts: Date.now() }));
        } catch (e) {}
    }

    function getOrderedLiveUrls(primaryUrl, backupUrl) {
        if (!backupUrl || backupUrl === primaryUrl) return [primaryUrl];
        try {
            const raw = localStorage.getItem(HOST_PREF_KEY);
            if (raw) {
                const pref = JSON.parse(raw);
                if (pref && pref.host && pref.ts && (Date.now() - pref.ts) < 6 * 3600 * 1000) {
                    const pHost = getHostFromUrl(primaryUrl);
                    const bHost = getHostFromUrl(backupUrl);
                    if (bHost === pref.host && pHost !== pref.host) {
                        return [backupUrl, primaryUrl];
                    }
                }
            }
        } catch (e) {}
        return [primaryUrl, backupUrl];
    }

    function getScopedMediaKey() {
        return (typeof window.getTenantKey === 'function') ? window.getTenantKey(STORAGE_KEY) : STORAGE_KEY;
    }

    function getStoredMediaState() {
        try {
            if (!isTopWindow && window.top && window.top.getStoredMediaState) {
                try { return window.top.getStoredMediaState(); } catch(e) {}
            }
            const scopedKey = getScopedMediaKey();
            let raw = localStorage.getItem(scopedKey);
            if (!raw && scopedKey !== STORAGE_KEY) {
                raw = localStorage.getItem(STORAGE_KEY);
            }
            return raw ? JSON.parse(raw) : null;
        } catch (e) {
            return null;
        }
    }

    function saveMediaState(state, shouldBroadcast = true) {
        try {
            const json = JSON.stringify(state);
            const scopedKey = getScopedMediaKey();
            localStorage.setItem(scopedKey, json);
            if (scopedKey !== STORAGE_KEY) {
                localStorage.setItem(STORAGE_KEY, json);
            }
            if (state && state.active) {
                localStorage.setItem('erp_bg_media_playing', '1');
            } else {
                localStorage.removeItem('erp_bg_media_playing');
                localStorage.removeItem('magaies_live_tv_active');
            }
            if (shouldBroadcast && broadcastChannel) {
                broadcastChannel.postMessage({ type: 'STATE_CHANGED', state: state });
            }
        } catch (e) {}
    }

    function clearMediaState() {
        try {
            localStorage.removeItem(getScopedMediaKey());
            localStorage.removeItem(STORAGE_KEY);
            localStorage.removeItem('erp_bg_media_playing');
            localStorage.removeItem('magaies_live_tv_active');
            if (broadcastChannel) {
                broadcastChannel.postMessage({ type: 'STOP_ALL' });
            }
        } catch (e) {}
    }

    // ════════════════════════════════════════════════════════════════════════
    // 🧱 Build or Ensure Persistent Audio Player & Live Resilience Engine
    // ════════════════════════════════════════════════════════════════════════
    let lastTimeSaveTimestamp = 0;
    let playSessionId = 0;
    let connectFailoverTimer = null;
    let stallWatchdogTimer = null;
    let reconnectTimer = null;
    let liveHeartbeatInterval = null;
    let reconnectAttempts = 0;
    let lastHeartbeatAudioTime = -1;
    let lastHeartbeatStuckCount = 0;
    let currentPlaybackStatus = 'idle'; // 'idle' | 'connecting' | 'playing' | 'reconnecting'
    let activeStreamUrls = [];
    let activeStreamUrlIndex = 0;
    let activeHlsSourceUrl = '';
    let isIntentionalStop = false;

    function clearStreamTimers() {
        if (connectFailoverTimer) { clearTimeout(connectFailoverTimer); connectFailoverTimer = null; }
        if (stallWatchdogTimer) { clearTimeout(stallWatchdogTimer); stallWatchdogTimer = null; }
        if (reconnectTimer) { clearTimeout(reconnectTimer); reconnectTimer = null; }
        if (liveHeartbeatInterval) { clearInterval(liveHeartbeatInterval); liveHeartbeatInterval = null; }
        lastHeartbeatAudioTime = -1;
        lastHeartbeatStuckCount = 0;
    }

    function setPlaybackStatus(status) {
        if (currentPlaybackStatus === status) return;
        currentPlaybackStatus = status;
        syncHeaderPopoverUI();
    }

    function startLiveHeartbeat(sessionId) {
        if (liveHeartbeatInterval) { clearInterval(liveHeartbeatInterval); liveHeartbeatInterval = null; }
        lastHeartbeatAudioTime = -1;
        lastHeartbeatStuckCount = 0;
        liveHeartbeatInterval = setInterval(function() {
            if (sessionId !== playSessionId || isIntentionalStop) {
                clearInterval(liveHeartbeatInterval);
                liveHeartbeatInterval = null;
                return;
            }
            const audioPlayer = document.getElementById('persistent-audio-player');
            const st = getStoredMediaState();
            if (!audioPlayer || !st || !st.active || st.usePopout || !isLiveStreamState(st)) {
                clearInterval(liveHeartbeatInterval);
                liveHeartbeatInterval = null;
                return;
            }
            if (audioPlayer.paused) return;
            const curT = audioPlayer.currentTime || 0;
            if (lastHeartbeatAudioTime >= 0 && Math.abs(curT - lastHeartbeatAudioTime) < 0.05) {
                lastHeartbeatStuckCount++;
                if (lastHeartbeatStuckCount >= 1) {
                    lastHeartbeatStuckCount = 0;
                    scheduleLiveReconnect('heartbeat_stalled', true, sessionId);
                }
            } else {
                lastHeartbeatAudioTime = curT;
                lastHeartbeatStuckCount = 0;
            }
        }, 12000);
    }

    function scheduleLiveReconnect(reason, switchMirror, sessionId) {
        if (!isTopWindow || isIntentionalStop) return;
        const tok = (typeof sessionId === 'number') ? sessionId : playSessionId;
        if (tok !== playSessionId) return;
        const st = getStoredMediaState();
        if (!st || !st.active || st.usePopout || (st.activeTabId && st.activeTabId !== WINDOW_INSTANCE_ID)) return;
        if (!activeStreamUrls.length && st.sourceUrl) {
            activeStreamUrls = getOrderedLiveUrls(st.sourceUrl, st.extraMeta && st.extraMeta.backupAudioUrl);
            activeStreamUrlIndex = 0;
        }
        if (!activeStreamUrls.length) return;
        if (reconnectAttempts >= 12) return;

        if (connectFailoverTimer) { clearTimeout(connectFailoverTimer); connectFailoverTimer = null; }
        if (stallWatchdogTimer) { clearTimeout(stallWatchdogTimer); stallWatchdogTimer = null; }
        if (reconnectTimer) { clearTimeout(reconnectTimer); reconnectTimer = null; }

        if (switchMirror && activeStreamUrls.length > 1) {
            activeStreamUrlIndex = (activeStreamUrlIndex + 1) % activeStreamUrls.length;
        }
        const delayMs = (reason === 'fast_failover')
            ? 50
            : Math.min(10000, [900, 1800, 3000, 5000, 7500, 10000][Math.min(reconnectAttempts, 5)]);
        reconnectAttempts++;
        setPlaybackStatus('reconnecting');

        reconnectTimer = setTimeout(function() {
            reconnectTimer = null;
            if (tok !== playSessionId || isIntentionalStop) return;
            const audioPlayer = document.getElementById('persistent-audio-player');
            const latest = getStoredMediaState();
            if (!audioPlayer || !latest || !latest.active || latest.usePopout) return;
            const targetUrl = activeStreamUrls[activeStreamUrlIndex] || latest.sourceUrl;
            const isHls = (typeof targetUrl === 'string' && targetUrl.indexOf('.m3u8') !== -1);
            if (isHls) {
                loadAndPlayStream(audioPlayer, targetUrl, latest.extraMeta && latest.extraMeta.backupAudioUrl, true, 0, false, tok);
            } else {
                loadAndPlayDirectAudio(audioPlayer, targetUrl, true, 0, false, tok, true);
            }
        }, delayMs);
    }

    function ensureMediaDock() {
        if (!isTopWindow) {
            // 🛡️ ZERO-ECHO GUARD: Purge any accidental audio player inside child iframes
            const rogue = document.getElementById('persistent-audio-player');
            if (rogue) {
                rogue.pause();
                rogue.removeAttribute('src');
                rogue.remove();
            }
            return null;
        }

        injectDockStyles();
        let dock = document.getElementById('persistent-media-dock');
        if (dock) {
            dock.style.display = '';
            attachAudioEventListeners();
            return dock;
        }

        dock = document.createElement('div');
        dock.id = 'persistent-media-dock';

        dock.innerHTML = `
            <audio id="persistent-audio-player" class="pm-audio-player" preload="auto"></audio>
            <div id="pm-resume-prompt" class="pm-prompt-resume" onclick="resumeBackgroundPlayback()">
                <div class="pm-prompt-pulse-dot"></div>
                <span>🔊 اضغط هنا لمواصلة استماع الإذاعة بالخلفية</span>
                <span class="pm-prompt-btn">متابعة ▶</span>
            </div>
        `;

        if (document.body) {
            document.body.appendChild(dock);
        } else {
            document.addEventListener('DOMContentLoaded', () => {
                if (!document.getElementById('persistent-media-dock')) {
                    document.body.appendChild(dock);
                }
            });
        }

        attachAudioEventListeners();
        return dock;
    }

    function attachAudioEventListeners() {
        if (!isTopWindow) return;
        const audioPlayer = document.getElementById('persistent-audio-player');
        if (!audioPlayer || audioPlayer.__listenersAttached) return;
        audioPlayer.__listenersAttached = true;

        audioPlayer.addEventListener('playing', function() {
            if (connectFailoverTimer) { clearTimeout(connectFailoverTimer); connectFailoverTimer = null; }
            if (stallWatchdogTimer) { clearTimeout(stallWatchdogTimer); stallWatchdogTimer = null; }
            if (reconnectTimer) { clearTimeout(reconnectTimer); reconnectTimer = null; }
            reconnectAttempts = 0;
            lastHeartbeatAudioTime = audioPlayer.currentTime || 0;
            lastHeartbeatStuckCount = 0;
            markFastestHost(audioPlayer.currentSrc || audioPlayer.src);
            const dock = document.getElementById('persistent-media-dock');
            if (dock) dock.classList.remove('pm-prompt-active');
            clearInteractionListeners();
            setPlaybackStatus('playing');
        });

        audioPlayer.addEventListener('canplay', function() {
            if (connectFailoverTimer) { clearTimeout(connectFailoverTimer); connectFailoverTimer = null; }
        });

        audioPlayer.addEventListener('waiting', function() {
            if (isIntentionalStop) return;
            const st = getStoredMediaState();
            if (!st || !st.active || !isLiveStreamState(st)) return;
            if (currentPlaybackStatus === 'playing') setPlaybackStatus('reconnecting');
            const tok = playSessionId;
            if (stallWatchdogTimer) clearTimeout(stallWatchdogTimer);
            stallWatchdogTimer = setTimeout(function() {
                stallWatchdogTimer = null;
                if (tok !== playSessionId || isIntentionalStop) return;
                if (!audioPlayer.paused && audioPlayer.readyState < 3) {
                    scheduleLiveReconnect('waiting_timeout', true, tok);
                }
            }, 6500);
        });

        audioPlayer.addEventListener('stalled', function() {
            if (isIntentionalStop) return;
            const st = getStoredMediaState();
            if (!st || !st.active || !isLiveStreamState(st)) return;
            const tok = playSessionId;
            if (stallWatchdogTimer) clearTimeout(stallWatchdogTimer);
            stallWatchdogTimer = setTimeout(function() {
                stallWatchdogTimer = null;
                if (tok !== playSessionId || isIntentionalStop) return;
                if (!audioPlayer.paused && audioPlayer.readyState < 3) {
                    scheduleLiveReconnect('stalled', true, tok);
                }
            }, 5500);
        });

        audioPlayer.addEventListener('timeupdate', function() {
            const now = Date.now();
            // Throttle recorded Quran MP3 position saves to every 5s (zero overhead for live radio streams!)
            if (now - lastTimeSaveTimestamp > 5000) {
                lastTimeSaveTimestamp = now;
                saveGlobalMediaPlaybackPosition(audioPlayer);
            }
        });

        audioPlayer.addEventListener('pause', function() {
            saveGlobalMediaPlaybackPosition(audioPlayer);
        });
        audioPlayer.addEventListener('seeked', function() {
            saveGlobalMediaPlaybackPosition(audioPlayer);
        });

        audioPlayer.addEventListener('ended', function() {
            if (isIntentionalStop) return;
            const st = getStoredMediaState();
            if (!st || !st.active) return;
            // 🛡️ CRITICAL FIX: Live radio streams emit 'ended' when Icecast resets a TCP socket — NEVER stop! Auto-reconnect!
            if (isLiveStreamState(st)) {
                scheduleLiveReconnect('live_ended', true, playSessionId);
                return;
            }
            st.currentTime = 0;
            st.active = false;
            saveMediaState(st, true);
            setPlaybackStatus('idle');
        });

        audioPlayer.addEventListener('error', function() {
            if (isIntentionalStop || !audioPlayer.getAttribute('src')) return;
            const st = getStoredMediaState();
            if (st && st.active) {
                scheduleLiveReconnect('error', true, playSessionId);
            }
        });
    }

    if (isTopWindow) {
        window.addEventListener('online', function() {
            if (isIntentionalStop) return;
            const st = getStoredMediaState();
            const audioPlayer = document.getElementById('persistent-audio-player');
            if (st && st.active && !st.usePopout && audioPlayer && (audioPlayer.paused || audioPlayer.readyState < 2)) {
                reconnectAttempts = 0;
                scheduleLiveReconnect('network_online', false, playSessionId);
            }
        });
    }

    function isLiveStreamState(state) {
        if (!state) return false;
        if (state.type === 'tv') return true;
        if (state.channelKey && state.channelKey !== 'quran_mp3') return true;
        if (state.extraMeta && state.extraMeta.channelKey && state.extraMeta.channelKey !== 'quran_mp3') return true;
        // Even for quran_mp3, if no specific surahNum is set, it's the live tarateel radio stream
        if (!state.extraMeta || !state.extraMeta.surahNum) return true;
        return false;
    }
    window.isLiveStreamState = isLiveStreamState;

    function saveGlobalMediaPlaybackPosition(explicitAudio) {
        if (!isTopWindow) return;
        try {
            const state = getStoredMediaState();
            if (!state || !state.active || state.type !== 'audio') return;

            // 🛡️ Live radio/TV stations are continuous 24/7 streams — NEVER spam localStorage or BroadcastChannel!
            if (isLiveStreamState(state)) return;

            const audio = explicitAudio || document.getElementById('persistent-audio-player');
            if (!audio || !audio.src) return;

            const t = audio.currentTime;
            if (isNaN(t) || t <= 0.5) return;

            state.currentTime = t;
            state.duration = isNaN(audio.duration) ? 0 : audio.duration;
            state.lastSavedAt = Date.now();
            // Save silently without flooding BroadcastChannel every tick
            saveMediaState(state, false);
        } catch (e) {}
    }
    window.saveGlobalMediaPlaybackPosition = saveGlobalMediaPlaybackPosition;

    // 🛡️ ZERO-STUTTER LIFECYCLE: Keep audio running until the exact moment of new document takeover
    window.addEventListener('beforeunload', function() {
        saveGlobalMediaPlaybackPosition();
    }, true);

    window.addEventListener('pagehide', function() {
        saveGlobalMediaPlaybackPosition();
    }, true);

    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'hidden') {
            saveGlobalMediaPlaybackPosition();
        }
    });

    // ════════════════════════════════════════════════════════════════════════
    // 🛡️ SINGLE-MASTER AUDIO MUTEX & BROADCAST COORDINATION
    // ════════════════════════════════════════════════════════════════════════
    function handleBroadcastMessage(event) {
        const msg = event.data;
        if (!msg) return;

        if (msg.type === 'STATE_CHANGED' && msg.state) {
            const st = msg.state;
            const audioPlayer = document.getElementById('persistent-audio-player');

            // 🛡️ MUTEX CHECK: If another window or popout is the active leader, PAUSE THIS TAB IMMEDIATELY!
            if (st.usePopout || (st.activeTabId && st.activeTabId !== WINDOW_INSTANCE_ID)) {
                clearStreamTimers();
                if (audioPlayer && !audioPlayer.paused) {
                    audioPlayer.pause();
                }
            } else if (isTopWindow && (!st.activeTabId || st.activeTabId === WINDOW_INSTANCE_ID)) {
                applyMediaState(st, false);
            }
            syncHeaderPopoverUI();
        } else if (msg.type === 'POPOUT_CLOSED') {
            syncHeaderPopoverUI();
        } else if (msg.type === 'STOP_ALL') {
            stopPersistentMedia(false);
        }
    }

    window.addEventListener('storage', function(e) {
        if (e.key && e.key.endsWith(STORAGE_KEY)) {
            try {
                const newState = e.newValue ? JSON.parse(e.newValue) : null;
                const audioPlayer = document.getElementById('persistent-audio-player');

                if (newState && newState.active) {
                    if (newState.usePopout || (newState.activeTabId && newState.activeTabId !== WINDOW_INSTANCE_ID)) {
                        clearStreamTimers();
                        if (audioPlayer && !audioPlayer.paused) {
                            audioPlayer.pause();
                        }
                    }
                    syncHeaderPopoverUI();
                } else {
                    stopPersistentMedia(false);
                }
            } catch (err) {}
        }
    });

    // ════════════════════════════════════════════════════════════════════════
    // 🌐 SEAMLESS CARRIER ENGINE (True 0.000s Zero-Cut Cross-Screen Playback)
    // ════════════════════════════════════════════════════════════════════════
    function isInternalNavigationUrl(url) {
        if (!url || typeof url !== 'string') return false;
        url = url.trim();
        if (!url || url.startsWith('#') || url.startsWith('javascript:') || url.startsWith('mailto:') || url.startsWith('tel:') || url.startsWith('whatsapp:')) return false;
        if (/(login|logout|register|saas-admin|background_player)\.php/i.test(url)) return false;
        if (/(print|export|pdf|barcode|qr-gun)/i.test(url)) return false;

        try {
            const u = new URL(url, window.location.href);
            if (u.origin !== window.location.origin) return false;
            const path = u.pathname.toLowerCase();
            if (!path.endsWith('.php') && !path.includes('.php?')) return false;
            return true;
        } catch (e) {
            return false;
        }
    }

    function ensureMediaOverlaysOnBody() {
        if (!document.body) return;
        ['persistent-media-dock', 'header-media-backdrop', 'header-media-popover'].forEach(function(id) {
            const el = document.getElementById(id);
            if (el && el.parentNode !== document.body) {
                document.body.appendChild(el);
            }
        });
    }

    function activateSeamlessCarrier(destUrl) {
        if (!isTopWindow) {
            window.location.href = destUrl;
            return;
        }

        ensureMediaDock();
        ensureHeaderMediaElements();
        ensureMediaOverlaysOnBody();

        const isLight = document.documentElement.classList.contains('light-theme');
        const bgFallback = isLight ? '#fbf7ee' : '#0b1120';

        let carrier = document.getElementById('elsajana-seamless-carrier');
        if (!carrier) {
            carrier = document.createElement('iframe');
            carrier.id = 'elsajana-seamless-carrier';
            carrier.setAttribute('allow', 'autoplay; clipboard-read; clipboard-write; fullscreen');
            carrier.style.cssText = 'position:fixed;top:0;left:0;width:100vw;height:100vh;border:none;margin:0;padding:0;z-index:2147483600;background:' + bgFallback + ';';

            carrier.addEventListener('load', function() {
                try {
                    const doc = carrier.contentDocument;
                    const win = carrier.contentWindow;
                    if (win && win.location && win.location.href) {
                        const fileLow = (win.location.pathname || '').toLowerCase();
                        if (/(login|logout|register|saas-admin)\.php$/.test(fileLow)) {
                            window.location.href = win.location.href;
                            return;
                        }
                        const targetPath = win.location.pathname.split('/').pop() + win.location.search + win.location.hash;
                        if (targetPath && !targetPath.includes('about:blank')) {
                            window.history.replaceState({ carrier: true, path: targetPath }, '', targetPath);
                        }
                    }
                    if (doc && doc.title) {
                        document.title = doc.title;
                    }
                    // Immediately sync the newly loaded child page's header radio button
                    syncHeaderPopoverUI();
                } catch (err) {}
            });

            document.documentElement.appendChild(carrier);
        } else {
            carrier.style.background = bgFallback;
        }

        // Freeze background top-page layout/paint so child page renders at 100% speed with zero audio stutter
        document.documentElement.classList.add('elsajana-carrier-active');

        carrier.src = destUrl;
        try {
            window.history.pushState({ carrier: true, path: destUrl }, '', destUrl);
        } catch (e) {}
    }
    window.activateSeamlessCarrier = activateSeamlessCarrier;

    function trySeamlessNavigate(destUrl) {
        if (!isTopWindow) return false;
        const state = getStoredMediaState();
        if (!state || !state.active || state.usePopout) return false;
        if (!isInternalNavigationUrl(destUrl)) return false;
        activateSeamlessCarrier(destUrl);
        return true;
    }
    window.trySeamlessNavigate = trySeamlessNavigate;

    if (isTopWindow) {
        window.addEventListener('popstate', function(e) {
            const carrier = document.getElementById('elsajana-seamless-carrier');
            if (carrier) {
                if (e.state && e.state.carrier && carrier.contentWindow) {
                    try {
                        carrier.contentWindow.history.back();
                    } catch (err) {}
                } else {
                    try { carrier.remove(); } catch (err) {}
                    document.documentElement.classList.remove('elsajana-carrier-active');
                }
            }
        });

        // Intercept top-window navigation clicks when radio is active (0.000s audio cut!)
        document.addEventListener('click', function(e) {
            if (e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || (typeof e.button === 'number' && e.button !== 0)) return;
            const state = getStoredMediaState();
            if (!state || !state.active || state.usePopout) return;

            const el = e.target && e.target.closest ? e.target.closest('a[href], [data-href], .sidebar-item, .hub-btn, .bento-card, button[onclick], [onclick*="location"]') : null;
            if (!el) return;
            if (el.getAttribute('target') === '_blank' || el.hasAttribute('download')) return;

            // Let sidebar-panoramic-flyout.js handle flyout opening & same-page actions cleanly
            if (el.classList.contains('pf-bento-card')) return;
            if (el.closest('.global-sidebar')) {
                const isSidebarUnlocked = document.body.classList.contains('sidebar-open');
                if (!isSidebarUnlocked || el.querySelector('.sb-panoramic-chevron')) return;
            }

            let dest = el.getAttribute('data-href') || el.getAttribute('href') || (el.dataset ? el.dataset.href : '');
            if (!dest || dest === '#' || dest.startsWith('javascript:')) {
                const onclickStr = el.getAttribute('onclick') || '';
                // Skip complex conditional onclicks that run modals unless pure navigation
                if (/open[A-Z]|Modal|show[A-Z]|toggle[A-Z]|magaiesGoBackStepLIFO|magaieesGoBack|magaiesExitToMainDashboard/.test(onclickStr)) return;
                const match = onclickStr.match(/(?:window\.)?location(?:\.href\s*=\s*|\.assign\s*\(\s*)['"]([^'"]+)['"]/);
                if (match && match[1]) {
                    dest = match[1];
                }
            }

            if (!dest || !isInternalNavigationUrl(dest)) return;

            e.preventDefault();
            e.stopImmediatePropagation();
            activateSeamlessCarrier(dest);
        }, true);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 🚀 Universal Floating TV Button & Popover Builder (for ALL Screens)
    // ════════════════════════════════════════════════════════════════════════
    function ensureHeaderMediaElements() {
        injectDockStyles();

        if (!document.getElementById('header-media-btn')) {
            let wrap = document.getElementById('header-media-control-wrap');
            if (!wrap) {
                wrap = document.createElement('div');
                wrap.id = 'header-media-control-wrap';
                wrap.className = 'subscreen-floating-tv-wrap';
                wrap.innerHTML = `
                    <button id="header-media-btn" type="button" onclick="toggleHeaderMediaPopover(event)" class="header-tv-mini-btn" title="قنوات التلفاز والقرآن الكريم (بث حي في الخلفية)">
                        <span id="header-media-icon" class="header-tv-icon">📺</span>
                        <span id="header-media-label" class="header-tv-label">التلفاز</span>
                        <span id="header-media-dot" class="header-tv-status-dot" style="display: none;"></span>
                    </button>
                `;

                if (document.body) {
                    document.body.appendChild(wrap);
                } else {
                    document.addEventListener('DOMContentLoaded', () => {
                        if (!document.getElementById('header-media-control-wrap')) {
                            document.body.appendChild(wrap);
                        }
                    });
                }
            }
        }

        let pop = document.getElementById('header-media-popover');
        if (!pop) {
            pop = document.createElement('div');
            pop.id = 'header-media-popover';
            pop.className = 'header-tv-popover';
            pop.style.display = 'none';
            pop.setAttribute('onclick', 'event.stopPropagation()');
            pop.innerHTML = `
                <!-- Popover Header -->
                <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.12); padding-bottom: 8px; margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 8px; font-weight: 900; font-size: 13px; color: #fde047;">
                        <span id="popover-status-dot" class="header-tv-status-dot"></span>
                        <span>📺 تحكم البث المباشر (فوق الشاشة)</span>
                    </div>
                    <button type="button" onclick="closeHeaderMediaPopover(event)" style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2); color: #f8fafc; border-radius: 8px; width: 26px; height: 26px; font-size: 13px; font-weight: 900; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s;" title="إخفاء النافذة (مع استمرار البث بالخلفية)">✕</button>
                </div>

                <!-- Current Broadcast Status Card -->
                <div id="popover-broadcast-status-card" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(15, 23, 42, 0.98)); border: 1.5px solid rgba(245, 158, 11, 0.55); border-radius: 14px; padding: 10px 12px; margin-bottom: 12px; box-shadow: inset 0 0 15px rgba(245, 158, 11, 0.15);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
                        <span style="font-size: 11px; font-weight: 800; color: #94a3b8;">📡 حالة البث الحالية:</span>
                        <span id="popover-status-badge" style="font-size: 10.5px; font-weight: 900; padding: 2px 8px; border-radius: 6px; background: rgba(16, 185, 129, 0.25); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.5);">
                            🟢 شغال الآن
                        </span>
                    </div>
                    <div id="popover-media-title" style="font-size: 13.5px; font-weight: 900; color: #ffffff; line-height: 1.35; text-shadow: 0 0 12px rgba(245, 158, 11, 0.6); word-break: break-word;">
                        البث المباشر يعمل بالخلفية
                    </div>
                </div>

                <!-- 12 Sacred & News Channel Quick Buttons in 2 Rows of 6 (صفين كل صف به 6 أزرار عصرية) -->
                <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 4px; margin-bottom: 12px;">
                    <!-- Row 1: مكة · المدينة · المجد · القرآن · الجزيرة · BBC -->
                    <button type="button" id="hdr-ch-makkah" onclick="quickHeaderPlay('makkah')" class="header-pop-ch-btn" style="--ch-c: #f59e0b;" title="تشغيل مكة المكرمة">
                        <span style="font-size: 14px;">🕋</span>
                        <span>مكة</span>
                    </button>
                    <button type="button" id="hdr-ch-madinah" onclick="quickHeaderPlay('madinah')" class="header-pop-ch-btn" style="--ch-c: #10b981;" title="تشغيل المدينة المنورة">
                        <span style="font-size: 14px;">🕌</span>
                        <span>المدينة</span>
                    </button>
                    <button type="button" id="hdr-ch-majd" onclick="quickHeaderPlay('majd')" class="header-pop-ch-btn" style="--ch-c: #fbbf24;" title="تشغيل قناة المجد">
                        <span style="font-size: 14px;">📺</span>
                        <span>المجد</span>
                    </button>
                    <button type="button" id="hdr-ch-quran_mp3" onclick="quickHeaderPlay('quran_mp3')" class="header-pop-ch-btn" style="--ch-c: #06b6d4;" title="تشغيل القرآن MP3">
                        <span style="font-size: 14px;">🎧</span>
                        <span>القرآن</span>
                    </button>
                    <button type="button" id="hdr-ch-aljazeera" onclick="quickHeaderPlay('aljazeera')" class="header-pop-ch-btn" style="--ch-c: #ef4444;" title="قناة الجزيرة - البث الصوتي المباشر">
                        <span style="font-size: 14px;">🔴</span>
                        <span>الجزيرة</span>
                    </button>
                    <button type="button" id="hdr-ch-bbc_arabic" onclick="quickHeaderPlay('bbc_arabic')" class="header-pop-ch-btn" style="--ch-c: #f43f5e;" title="قناة وإذاعة بي بي سي عربي - بث مباشر باللغة العربية 24/7">
                        <span style="font-size: 14px;">🌐</span>
                        <span>BBC</span>
                    </button>

                    <!-- Row 2: البخاري · مسلم · رياض الصالحين · الشمائل · السيرة · الصحابة -->
                    <button type="button" id="hdr-ch-hadith_bukhari" onclick="quickHeaderPlay('hadith_bukhari')" class="header-pop-ch-btn" style="--ch-c: #a855f7;" title="صحيح البخاري">
                        <span style="font-size: 14px;">📜</span>
                        <span>البخاري</span>
                    </button>
                    <button type="button" id="hdr-ch-hadith_muslim" onclick="quickHeaderPlay('hadith_muslim')" class="header-pop-ch-btn" style="--ch-c: #10b981;" title="صحيح مسلم">
                        <span style="font-size: 14px;">📗</span>
                        <span>مسلم</span>
                    </button>
                    <button type="button" id="hdr-ch-hadith_riyad" onclick="quickHeaderPlay('hadith_riyad')" class="header-pop-ch-btn" style="--ch-c: #059669;" title="رياض الصالحين">
                        <span style="font-size: 14px;">🌿</span>
                        <span>الرياض</span>
                    </button>
                    <button type="button" id="hdr-ch-hadith_shmaeel" onclick="quickHeaderPlay('hadith_shmaeel')" class="header-pop-ch-btn" style="--ch-c: #c084fc;" title="الشمائل المحمدية">
                        <span style="font-size: 14px;">✨</span>
                        <span>الشمائل</span>
                    </button>
                    <button type="button" id="hdr-ch-hadith_siyra" onclick="quickHeaderPlay('hadith_siyra')" class="header-pop-ch-btn" style="--ch-c: #f59e0b;" title="في ظلال السيرة النبوية">
                        <span style="font-size: 14px;">🕌</span>
                        <span>السيرة</span>
                    </button>
                    <button type="button" id="hdr-ch-hadith_sahabah" onclick="quickHeaderPlay('hadith_sahabah')" class="header-pop-ch-btn" style="--ch-c: #38bdf8;" title="صور من حياة الصحابة">
                        <span style="font-size: 14px;">👥</span>
                        <span>الصحابة</span>
                    </button>
                </div>

                <!-- Volume & Stop Controls -->
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; background: rgba(0,0,0,0.5); padding: 8px 12px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1); margin-bottom: 10px;">
                    <div style="display: flex; align-items: center; gap: 7px;">
                        <span style="font-size: 14px; color: #94a3b8;">🔊</span>
                        <input id="header-media-vol" type="range" min="0" max="1" step="0.05" value="1" oninput="setHeaderMediaVolume(this.value)" style="width: 85px; height: 5px; accent-color: #f59e0b; cursor: pointer;">
                    </div>
                    <button type="button" onclick="quickHeaderStop(event)" style="background: rgba(225, 29, 72, 0.35); border: 1.5px solid rgba(244, 63, 94, 0.6); color: #ffffff; padding: 5px 12px; border-radius: 9px; font-size: 12px; font-weight: 900; cursor: pointer; transition: 0.2s;" title="إيقاف البث تماماً">⏹️ إيقاف</button>
                </div>

                <!-- Companion Window & Full Studio Links -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <button type="button" onclick="openBackgroundPopout()" style="width: 100%; background: rgba(56, 189, 248, 0.12); border: 1px solid rgba(56, 189, 248, 0.4); color: #38bdf8; border-radius: 9px; padding: 6px 10px; font-size: 11.5px; font-weight: 800; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; transition: 0.2s;" title="تشغيل في نافذة منفصلة مستقلة تماماً بدون أي انقطاع">
                        <span>🗗</span>
                        <span>تشغيل بنافذة مستقلة (صفر انقطاع نهائياً)</span>
                    </button>
                    <a href="engineering_tools.php?tab=quran_mp3" style="display: block; text-align: center; font-size: 11.5px; font-weight: 900; color: #a78bfa; text-decoration: none; padding-top: 2px;" class="hover:underline">
                        📖 استوديو القرآن الكريم وكبار القراء ↗
                    </a>
                </div>
            `;

            if (document.body) {
                document.body.appendChild(pop);
            } else {
                document.addEventListener('DOMContentLoaded', () => {
                    if (!document.getElementById('header-media-popover')) {
                        document.body.appendChild(pop);
                    }
                });
            }
        } else if (pop.parentNode !== document.body && document.body) {
            document.body.appendChild(pop);
        }

        let backdrop = document.getElementById('header-media-backdrop');
        if (!backdrop && document.body) {
            backdrop = document.createElement('div');
            backdrop.id = 'header-media-backdrop';
            backdrop.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.72);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);z-index:2147483640;display:none;';
            backdrop.onclick = function(ev) { closeHeaderMediaPopover(ev); };
            document.body.appendChild(backdrop);
        } else if (backdrop && backdrop.parentNode !== document.body && document.body) {
            document.body.appendChild(backdrop);
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // 🚀 Media Playback Controllers (Master / Child Delegated)
    // ════════════════════════════════════════════════════════════════════════
    function playTvChannel(channelKey) {
        if (!isTopWindow && window.top && window.top.playTvChannel) {
            try { window.top.playTvChannel(channelKey); return; } catch(e) {}
        }

        const ch = CHANNELS_INFO[channelKey];
        if (!ch) return;

        playPersistentMedia('tv', ch.audioUrl, ch.title, {
            channelKey: channelKey,
            sub: ch.sub,
            icon: ch.icon,
            color: ch.color,
            backupAudioUrl: ch.backupAudioUrl || null
        });
    }

    function playQuranAudio(url, title, reciterName) {
        if (!isTopWindow && window.top && window.top.playQuranAudio) {
            try { window.top.playQuranAudio(url, title, reciterName); return; } catch(e) {}
        }

        playPersistentMedia('audio', url, title, {
            channelKey: 'quran_mp3',
            sub: reciterName || 'تلاوة عطرة خاشعة من القرآن الكريم',
            icon: 'headphones',
            color: '#06b6d4'
        });
    }

    let _hlsLoadPromise = null;
    function ensureHlsReady(cb) {
        if (typeof Hls !== 'undefined') { cb(); return; }
        if (!_hlsLoadPromise) {
            _hlsLoadPromise = new Promise((resolve) => {
                const s = document.createElement('script');
                s.src = 'js/hls.light.min.js';
                s.async = true;
                s.onload = s.onerror = () => resolve();
                (document.head || document.documentElement).appendChild(s);
            });
        }
        _hlsLoadPromise.then(cb);
    }

    function createOptimizedHlsInstance() {
        const baseCfg = {
            enableWorker: true,
            lowLatencyMode: false,
            startLevel: 0,
            autoLevelCapping: 0,
            maxBufferLength: 18,
            maxMaxBufferLength: 36,
            backBufferLength: 8,
            liveSyncDurationCount: 2,
            liveMaxLatencyDurationCount: 6,
            manifestLoadingTimeOut: 7000,
            manifestLoadingMaxRetry: 4,
            manifestLoadingRetryDelay: 700,
            levelLoadingTimeOut: 7000,
            levelLoadingMaxRetry: 4,
            fragLoadingTimeOut: 10000,
            fragLoadingMaxRetry: 6,
            fragLoadingRetryDelay: 700
        };
        try {
            return new Hls(baseCfg);
        } catch (err) {
            baseCfg.enableWorker = false;
            return new Hls(baseCfg);
        }
    }

    function loadAndPlayDirectAudio(audioPlayer, targetUrl, isLive, targetTime, allowAutoplayPrompt, sessionId, forceReset) {
        if (!audioPlayer || sessionId !== playSessionId) return;
        const dock = document.getElementById('persistent-media-dock');
        const currentSrc = audioPlayer.getAttribute('src') || audioPlayer.src || '';
        const isSameUrl = (currentSrc === targetUrl);

        if (connectFailoverTimer) { clearTimeout(connectFailoverTimer); connectFailoverTimer = null; }

        const triggerPlay = () => {
            if (sessionId !== playSessionId) return;
            const playPromise = audioPlayer.play();
            if (playPromise !== undefined) {
                playPromise.then(() => {
                    if (sessionId !== playSessionId) return;
                    if (dock) dock.classList.remove('pm-prompt-active');
                    clearInteractionListeners();
                }).catch(err => {
                    if (sessionId !== playSessionId) return;
                    if (err && err.name === 'AbortError') return;
                    if (allowAutoplayPrompt && dock) {
                        dock.classList.add('pm-prompt-active');
                    }
                    attachUniversalInteractionListener();
                });
            }
        };

        if (isLive) {
            if (forceReset || !isSameUrl || audioPlayer.readyState === 0 || audioPlayer.error) {
                try { audioPlayer.pause(); } catch (_) {}
                audioPlayer.preload = 'auto';
                if (forceReset) {
                    audioPlayer.removeAttribute('src');
                    try { audioPlayer.load(); } catch (_) {}
                }
                audioPlayer.src = targetUrl;
            }
            triggerPlay();

            // ⚡ Fast-Failover Watchdog: if primary live mirror hasn't buffered in 3.5s, switch instantly to alternate mirror!
            if (activeStreamUrls.length > 1) {
                connectFailoverTimer = setTimeout(function() {
                    connectFailoverTimer = null;
                    if (sessionId !== playSessionId || isIntentionalStop) return;
                    if (audioPlayer.readyState < 2 || (audioPlayer.paused && !interactionListenerAttached)) {
                        scheduleLiveReconnect('fast_failover', true, sessionId);
                    }
                }, 3500);
            }
            startLiveHeartbeat(sessionId);
            return;
        }

        // Recorded Quran MP3 track with optional resume position
        if (targetTime > 0 && (!isSameUrl || forceReset)) {
            let playbackStarted = false;
            audioPlayer.src = targetUrl;
            audioPlayer.preload = 'auto';
            const onReadyToResume = () => {
                if (playbackStarted || sessionId !== playSessionId) return;
                playbackStarted = true;
                try { audioPlayer.currentTime = targetTime; } catch (e) {}
                triggerPlay();
            };
            audioPlayer.addEventListener('loadedmetadata', onReadyToResume, { once: true });
            audioPlayer.addEventListener('canplay', onReadyToResume, { once: true });
            setTimeout(() => { if (!playbackStarted) onReadyToResume(); }, 900);
        } else {
            if (!isSameUrl || forceReset) {
                audioPlayer.src = targetUrl;
                audioPlayer.preload = 'auto';
            }
            if (targetTime > 0 && Math.abs((audioPlayer.currentTime || 0) - targetTime) > 1.5) {
                try { audioPlayer.currentTime = targetTime; } catch (e) {}
            }
            triggerPlay();
        }
    }

    function loadAndPlayStream(audioPlayer, sourceUrl, backupUrl, isLive, targetTime, allowAutoplayPrompt, sessionId) {
        if (!audioPlayer || sessionId !== playSessionId) return;
        const dock = document.getElementById('persistent-media-dock');
        const isHls = (typeof sourceUrl === 'string' && sourceUrl.indexOf('.m3u8') !== -1);

        audioPlayer.volume = getSavedVolume();

        const triggerPlay = () => {
            if (sessionId !== playSessionId) return;
            const playPromise = audioPlayer.play();
            if (playPromise !== undefined) {
                playPromise.then(() => {
                    if (sessionId !== playSessionId) return;
                    if (dock) dock.classList.remove('pm-prompt-active');
                    clearInteractionListeners();
                }).catch(err => {
                    if (sessionId !== playSessionId) return;
                    if (err && err.name === 'AbortError') return;
                    if (allowAutoplayPrompt && dock) {
                        dock.classList.add('pm-prompt-active');
                    }
                    attachUniversalInteractionListener();
                });
            }
        };

        if (isHls) {
            // If exact same HLS stream is already playing smoothly, do NOT tear it down and rebuffer!
            if (activeHlsInstance && activeHlsSourceUrl === sourceUrl && !audioPlayer.paused && audioPlayer.readyState >= 2) {
                setPlaybackStatus('playing');
                return;
            }
            if (audioPlayer.canPlayType('application/vnd.apple.mpegurl')) {
                destroyActiveHls();
                activeHlsSourceUrl = sourceUrl;
                if (audioPlayer.src !== sourceUrl) audioPlayer.src = sourceUrl;
                triggerPlay();
                if (isLive) startLiveHeartbeat(sessionId);
            } else if (typeof Hls !== 'undefined' && Hls.isSupported()) {
                destroyActiveHls();
                activeHlsSourceUrl = sourceUrl;
                activeHlsInstance = createOptimizedHlsInstance();
                activeHlsInstance.loadSource(sourceUrl);
                activeHlsInstance.attachMedia(audioPlayer);
                activeHlsInstance.on(Hls.Events.MANIFEST_PARSED, function() {
                    if (sessionId !== playSessionId) return;
                    triggerPlay();
                });
                let triedFallback = false;
                let mediaRecoveries = 0;
                activeHlsInstance.on(Hls.Events.ERROR, function(event, data) {
                    if (sessionId !== playSessionId || isIntentionalStop) return;
                    if (data && data.fatal) {
                        if (!triedFallback && backupUrl && backupUrl !== sourceUrl) {
                            triedFallback = true;
                            activeHlsSourceUrl = backupUrl;
                            try {
                                activeHlsInstance.loadSource(backupUrl);
                                activeHlsInstance.startLoad();
                                return;
                            } catch (e) {}
                        }
                        switch (data.type) {
                            case Hls.ErrorTypes.NETWORK_ERROR:
                                setPlaybackStatus('reconnecting');
                                try { activeHlsInstance.startLoad(); } catch (e) {}
                                break;
                            case Hls.ErrorTypes.MEDIA_ERROR:
                                if (mediaRecoveries < 3) {
                                    mediaRecoveries++;
                                    try { activeHlsInstance.recoverMediaError(); } catch (e) {}
                                } else {
                                    scheduleLiveReconnect('hls_media_error', true, sessionId);
                                }
                                break;
                            default:
                                scheduleLiveReconnect('hls_fatal', true, sessionId);
                                break;
                        }
                    }
                });
                if (isLive) startLiveHeartbeat(sessionId);
            } else {
                destroyActiveHls();
                activeHlsSourceUrl = '';
                loadAndPlayDirectAudio(audioPlayer, sourceUrl, isLive, targetTime, allowAutoplayPrompt, sessionId, false);
            }
            return;
        }

        destroyActiveHls();
        activeHlsSourceUrl = '';
        const chosenUrl = (isLive && activeStreamUrls.length) ? activeStreamUrls[activeStreamUrlIndex] : sourceUrl;
        loadAndPlayDirectAudio(audioPlayer, chosenUrl, isLive, targetTime, allowAutoplayPrompt, sessionId, false);
    }

    function playPersistentMedia(type, sourceUrl, title, extraMeta) {
        if (!isTopWindow && window.top && window.top.playPersistentMedia) {
            try { window.top.playPersistentMedia(type, sourceUrl, title, extraMeta); return; } catch(e) {}
        }

        ensureMediaDock();
        ensureHeaderMediaElements();

        isIntentionalStop = false;
        clearStreamTimers();
        reconnectAttempts = 0;
        const sessionId = ++playSessionId;
        const meta = extraMeta || {};
        const backupUrl = meta.backupAudioUrl || null;

        const nextState = {
            active: true,
            activeTabId: WINDOW_INSTANCE_ID,
            usePopout: false,
            type: type,
            sourceUrl: sourceUrl,
            title: title,
            extraMeta: meta,
            currentTime: 0,
            startedAt: Date.now()
        };
        const isLive = isLiveStreamState(nextState);
        activeStreamUrls = isLive ? getOrderedLiveUrls(sourceUrl, backupUrl) : [sourceUrl];
        activeStreamUrlIndex = 0;

        // Show immediate connecting feedback & claim leadership right away
        currentPlaybackStatus = 'connecting';
        saveMediaState(nextState, true);
        syncHeaderPopoverUI();

        const audioPlayer = document.getElementById('persistent-audio-player');
        if (!audioPlayer) return;

        const isHls = (typeof sourceUrl === 'string' && sourceUrl.indexOf('.m3u8') !== -1);
        if (isHls && typeof Hls === 'undefined' && !audioPlayer.canPlayType('application/vnd.apple.mpegurl')) {
            ensureHlsReady(() => {
                if (sessionId !== playSessionId || isIntentionalStop) return;
                loadAndPlayStream(audioPlayer, sourceUrl, backupUrl, isLive, 0, true, sessionId);
            });
            return;
        }

        loadAndPlayStream(audioPlayer, sourceUrl, backupUrl, isLive, 0, true, sessionId);
    }

    function applyMediaState(state, allowAutoplayPrompt = true) {
        if (!state || !state.active || !state.sourceUrl) return;

        if (!isTopWindow && window.top && window.top.applyMediaState) {
            try { window.top.applyMediaState(state, allowAutoplayPrompt); return; } catch(e) {}
        }

        ensureMediaDock();
        ensureHeaderMediaElements();

        const audioPlayer = document.getElementById('persistent-audio-player');

        // 🛡️ MUTEX CHECK: If another tab or popout is the audio leader, DO NOT PLAY HERE!
        if (state.usePopout || (state.activeTabId && state.activeTabId !== WINDOW_INSTANCE_ID)) {
            clearStreamTimers();
            if (audioPlayer && !audioPlayer.paused) {
                audioPlayer.pause();
            }
            syncHeaderPopoverUI();
            return;
        }

        if (!audioPlayer) return;

        const isLive = isLiveStreamState(state);
        const backupUrl = (state.extraMeta && state.extraMeta.backupAudioUrl) ? state.extraMeta.backupAudioUrl : null;
        const isHls = (typeof state.sourceUrl === 'string' && state.sourceUrl.indexOf('.m3u8') !== -1);

        // If exact same stream is already playing smoothly in this window, keep it untouched (0 stutter!)
        const curSrc = audioPlayer.currentSrc || audioPlayer.src || '';
        const matchesActiveUrl = (curSrc === state.sourceUrl || (backupUrl && curSrc === backupUrl) || (isHls && activeHlsSourceUrl === state.sourceUrl));
        if (matchesActiveUrl && !audioPlayer.paused && audioPlayer.readyState >= 2) {
            setPlaybackStatus('playing');
            return;
        }

        isIntentionalStop = false;
        clearStreamTimers();
        reconnectAttempts = 0;
        const sessionId = ++playSessionId;
        activeStreamUrls = isLive ? getOrderedLiveUrls(state.sourceUrl, backupUrl) : [state.sourceUrl];
        activeStreamUrlIndex = 0;

        // 🛡️ Live radio/TV stations must NEVER seek — only seek recorded Quran MP3 tracks!
        const targetTime = (!isLive && state.type === 'audio' && typeof state.currentTime === 'number' && state.currentTime > 0) ? state.currentTime : 0;

        currentPlaybackStatus = 'connecting';
        syncHeaderPopoverUI();

        if (isHls && typeof Hls === 'undefined' && !audioPlayer.canPlayType('application/vnd.apple.mpegurl')) {
            ensureHlsReady(() => {
                if (sessionId !== playSessionId || isIntentionalStop) return;
                const latest = getStoredMediaState();
                if (latest && latest.active) applyMediaState(latest, allowAutoplayPrompt);
            });
            return;
        }

        loadAndPlayStream(audioPlayer, state.sourceUrl, backupUrl, isLive, targetTime, allowAutoplayPrompt, sessionId);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 🛡️ Universal Autoplay Interaction Listeners (Trusted Gestures ONLY!)
    // ════════════════════════════════════════════════════════════════════════
    let interactionListenerAttached = false;

    function universalResumeAction() {
        // Keep listeners armed until play() actually resolves! (Never clear on failed/non-gesture attempt)
        resumeBackgroundPlayback();
    }

    function attachUniversalInteractionListener() {
        if (interactionListenerAttached) return;
        interactionListenerAttached = true;

        const btn = document.getElementById('header-media-btn');
        if (btn) btn.classList.add('is-waiting-gesture');

        // ONLY trusted user-activation events (mousemove/scroll/wheel fail play() and used to destroy the listeners!)
        const opts = { capture: true, passive: true };
        window.addEventListener('pointerdown', universalResumeAction, opts);
        window.addEventListener('click', universalResumeAction, opts);
        window.addEventListener('keydown', universalResumeAction, opts);
        window.addEventListener('touchstart', universalResumeAction, opts);
    }

    function clearInteractionListeners() {
        interactionListenerAttached = false;
        const btn = document.getElementById('header-media-btn');
        if (btn) btn.classList.remove('is-waiting-gesture');

        const opts = { capture: true, passive: true };
        window.removeEventListener('pointerdown', universalResumeAction, opts);
        window.removeEventListener('click', universalResumeAction, opts);
        window.removeEventListener('keydown', universalResumeAction, opts);
        window.removeEventListener('touchstart', universalResumeAction, opts);
    }

    function resumeBackgroundPlayback() {
        if (!isTopWindow && window.top && window.top.resumeBackgroundPlayback) {
            try { window.top.resumeBackgroundPlayback(); return; } catch(e) {}
        }

        const audioPlayer = document.getElementById('persistent-audio-player');
        const dock = document.getElementById('persistent-media-dock');

        if (audioPlayer) {
            const state = getStoredMediaState();
            if (!state || !state.active) {
                clearInteractionListeners();
                if (dock) dock.classList.remove('pm-prompt-active');
                return;
            }
            // Re-claim leadership
            state.activeTabId = WINDOW_INSTANCE_ID;
            state.usePopout = false;
            saveMediaState(state, false);

            const isLive = isLiveStreamState(state);
            const targetTime = (!isLive && state.type === 'audio' && typeof state.currentTime === 'number') ? state.currentTime : 0;

            if (!audioPlayer.src && !activeHlsInstance) {
                applyMediaState(state, true);
                return;
            }

            audioPlayer.play().then(() => {
                if (dock) dock.classList.remove('pm-prompt-active');
                clearInteractionListeners();
                if (targetTime > 0 && Math.abs(audioPlayer.currentTime - targetTime) > 2) {
                    try { audioPlayer.currentTime = targetTime; } catch(e) {}
                }
            }).catch(() => {
                // Stay armed for the next real click/tap
            });
        }
    }

    function stopPersistentMedia(shouldBroadcast = true) {
        if (!isTopWindow && window.top && window.top.stopPersistentMedia) {
            try { window.top.stopPersistentMedia(shouldBroadcast); return; } catch(e) {}
        }

        isIntentionalStop = true;
        playSessionId++;
        clearStreamTimers();
        reconnectAttempts = 0;
        activeStreamUrls = [];
        activeStreamUrlIndex = 0;
        activeHlsSourceUrl = '';
        currentPlaybackStatus = 'idle';

        const audioPlayer = document.getElementById('persistent-audio-player');
        const mainQuranPlayer = document.getElementById('main-quran-audio-player');
        const dock = document.getElementById('persistent-media-dock');

        if (dock) dock.classList.remove('pm-prompt-active');
        clearInteractionListeners();

        destroyActiveHls();
        if (audioPlayer) {
            audioPlayer.pause();
            audioPlayer.removeAttribute('src');
            audioPlayer.load();
        }
        if (mainQuranPlayer) {
            mainQuranPlayer.pause();
            mainQuranPlayer.removeAttribute('src');
            mainQuranPlayer.load();
        }

        if (shouldBroadcast) {
            clearMediaState();
        }

        syncHeaderPopoverUI();
    }

    function openBackgroundPopout() {
        const state = getStoredMediaState();
        const channelKey = (state && state.extraMeta && state.extraMeta.channelKey) ? state.extraMeta.channelKey : 'majd';
        const w = 420;
        const h = 240;
        const left = (screen.width - w) - 20;
        const top = (screen.height - h) - 60;
        const popoutUrl = 'background_player.php?ch=' + encodeURIComponent(channelKey);

        const pop = window.open(
            popoutUrl,
            'ElsajanaBackgroundMediaWindow',
            `width=${w},height=${h},top=${top},left=${left},status=no,menubar=no,toolbar=no,location=no,resizable=yes`
        );

        if (pop) {
            pop.focus();
            clearStreamTimers();
            const audioPlayer = document.getElementById('persistent-audio-player');
            if (audioPlayer) audioPlayer.pause();
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // 📺 Header & Sub-Screen Mini TV Popover Interactions
    // ════════════════════════════════════════════════════════════════════════
    function toggleHeaderMediaPopover(e) {
        if (e) {
            if (typeof e.stopPropagation === 'function') e.stopPropagation();
            if (typeof e.preventDefault === 'function') e.preventDefault();
        }

        // If inside carrier/iframe, route through window.top
        if (!isTopWindow && window.top && typeof window.top.toggleHeaderMediaPopover === 'function') {
            try {
                window.top.toggleHeaderMediaPopover(e);
                return;
            } catch (err) {}
        }

        ensureHeaderMediaElements();

        const pop = document.getElementById('header-media-popover');
        let backdrop = document.getElementById('header-media-backdrop');
        if (!pop) return;

        if (!backdrop && document.body) {
            backdrop = document.createElement('div');
            backdrop.id = 'header-media-backdrop';
            backdrop.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.72);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);z-index:2147483640;display:none;';
            backdrop.onclick = function(ev) { closeHeaderMediaPopover(ev); };
            document.body.appendChild(backdrop);
        }

        if (pop.parentNode !== document.body && document.body) {
            document.body.appendChild(pop);
        }
        if (backdrop && backdrop.parentNode !== document.body && document.body) {
            document.body.appendChild(backdrop);
        }

        const isCurrentlyOpen = (pop.style.display === 'block');

        if (isCurrentlyOpen) {
            pop.style.display = 'none';
            if (backdrop) backdrop.style.display = 'none';
        } else {
            pop.style.position = 'fixed';
            pop.style.top = '50%';
            pop.style.left = '50%';
            pop.style.transform = 'translate(-50%, -50%)';
            pop.style.zIndex = '2147483647';
            pop.style.display = 'block';
            if (backdrop) {
                backdrop.style.display = 'block';
            }
            syncHeaderPopoverUI();
        }
    }

    function closeHeaderMediaPopover(e) {
        if (e) {
            if (typeof e.stopPropagation === 'function') e.stopPropagation();
            if (typeof e.preventDefault === 'function') e.preventDefault();
        }
        if (!isTopWindow && window.top && typeof window.top.closeHeaderMediaPopover === 'function') {
            try { window.top.closeHeaderMediaPopover(e); return; } catch(err) {}
        }
        const pop = document.getElementById('header-media-popover');
        const backdrop = document.getElementById('header-media-backdrop');
        if (pop) pop.style.display = 'none';
        if (backdrop) backdrop.style.display = 'none';
    }

    // Close on Escape key
    window.addEventListener('keydown', function(ev) {
        if (ev.key === 'Escape' || ev.keyCode === 27) {
            const pop = document.getElementById('header-media-popover');
            if (pop && pop.style.display === 'block') {
                closeHeaderMediaPopover(ev);
            }
        }
    });

    function setHeaderMediaVolume(val) {
        if (!isTopWindow && window.top && window.top.setHeaderMediaVolume) {
            try { window.top.setHeaderMediaVolume(val); return; } catch(e) {}
        }
        const v = saveVolume(val);
        const audioPlayer = document.getElementById('persistent-audio-player');
        if (audioPlayer) {
            audioPlayer.volume = v;
        }
    }

    function quickHeaderPlay(channelKey) {
        if (!isTopWindow && window.top && window.top.quickHeaderPlay) {
            try { window.top.quickHeaderPlay(channelKey); return; } catch(e) {}
        }

        const state = getStoredMediaState();
        const chKey = (state && state.extraMeta && state.extraMeta.channelKey) ? state.extraMeta.channelKey : null;

        // Toggle OFF if already playing this channel or Hadith category
        if (state && state.active) {
            const isHadithActive = (chKey === 'hadith' || (chKey && chKey.startsWith('hadith_')));
            if (chKey === channelKey || (isHadithActive && channelKey === 'hadith')) {
                stopPersistentMedia(true);
                syncHeaderPopoverUI();
                return;
            }
        }

        if (channelKey === 'hadith') {
            channelKey = 'hadith_bukhari';
        }

        if (channelKey === 'quran_mp3') {
            if (state && state.type === 'audio' && state.sourceUrl) {
                state.active = true;
                state.activeTabId = WINDOW_INSTANCE_ID;
                saveMediaState(state, true);
                applyMediaState(state, true);
                syncHeaderPopoverUI();
                return;
            }
            if (typeof window.openQuranMp3Studio === 'function') {
                window.openQuranMp3Studio();
                closeHeaderMediaPopover();
                return;
            } else {
                playTvChannel('quran_mp3');
                syncHeaderPopoverUI();
                return;
            }
        }
        playTvChannel(channelKey);
        syncHeaderPopoverUI();
    }

    function quickHeaderStop(e) {
        if (e) e.stopPropagation();
        if (!isTopWindow && window.top && window.top.quickHeaderStop) {
            try { window.top.quickHeaderStop(e); return; } catch(err) {}
        }
        stopPersistentMedia(true);
        syncHeaderPopoverUI();
    }

    function applyHeaderButtonStateToDoc(doc, isPlaying, chKey, stateType) {
        if (!doc) return;
        const btn = doc.getElementById('header-media-btn');
        const label = doc.getElementById('header-media-label');
        const dot = doc.getElementById('header-media-dot');
        if (!btn) return;
        if (isPlaying) {
            btn.classList.add('is-playing');
            if (dot) dot.style.display = 'inline-block';
            if (label) {
                if (chKey === 'makkah') label.innerText = 'مكة 🔴';
                else if (chKey === 'madinah') label.innerText = 'المدينة 🔴';
                else if (chKey === 'majd') label.innerText = 'المجد 🔴';
                else if (chKey === 'hadith' || (chKey && chKey.startsWith('hadith_'))) {
                    if (chKey === 'hadith_bukhari') label.innerText = 'البخاري 📜';
                    else if (chKey === 'hadith_muslim') label.innerText = 'مسلم 📗';
                    else if (chKey === 'hadith_riyad') label.innerText = 'الرياض 🌿';
                    else if (chKey === 'hadith_shmaeel') label.innerText = 'الشمائل ✨';
                    else if (chKey === 'hadith_siyra') label.innerText = 'السيرة 🕌';
                    else if (chKey === 'hadith_sahabah') label.innerText = 'الصحابة 👥';
                    else label.innerText = 'الحديث 📜';
                }
                else if (chKey === 'aljazeera') label.innerText = 'الجزيرة 🔴';
                else if (chKey === 'bbc_arabic') label.innerText = 'BBC 🔴';
                else if (chKey === 'quran_mp3' || stateType === 'audio') label.innerText = 'القرآن 🟢';
                else label.innerText = 'شغال 🔴';
            }
        } else {
            btn.classList.remove('is-playing');
            if (dot) dot.style.display = 'none';
            if (label) label.innerText = 'الإذاعة';
        }
    }

    function syncHeaderPopoverUI() {
        const state = getStoredMediaState();
        const isPlaying = !!(state && state.active);

        const popTitle = document.getElementById('popover-media-title');
        const popDot = document.getElementById('popover-status-dot');
        const volSlider = document.getElementById('header-media-vol');
        const chKey = (state && state.extraMeta && state.extraMeta.channelKey) ? state.extraMeta.channelKey : null;

        // Sync top-window button AND active seamless-carrier iframe button instantaneously
        applyHeaderButtonStateToDoc(document, isPlaying, chKey, state ? state.type : null);
        if (isTopWindow) {
            try {
                const carrier = document.getElementById('elsajana-seamless-carrier');
                if (carrier && carrier.contentDocument) {
                    applyHeaderButtonStateToDoc(carrier.contentDocument, isPlaying, chKey, state ? state.type : null);
                }
            } catch (_) {}
        }

        if (volSlider) {
            const sv = getSavedVolume();
            if (Math.abs(parseFloat(volSlider.value) - sv) > 0.01) {
                volSlider.value = String(sv);
            }
        }

        if (popTitle) {
            popTitle.innerText = isPlaying ? (state.title || 'بث حي شغال بالخلفية') : 'البث متوقف حالياً (انقر على أي قناة للتشغيل)';
        }
        const popBadge = document.getElementById('popover-status-badge');
        if (popBadge) {
            if (isPlaying) {
                if (currentPlaybackStatus === 'connecting') {
                    popBadge.innerHTML = '⏳ جاري الاتصال بالإذاعة...';
                    popBadge.style.background = 'rgba(245, 158, 11, 0.25)';
                    popBadge.style.color = '#fde047';
                    popBadge.style.borderColor = 'rgba(245, 158, 11, 0.6)';
                } else if (currentPlaybackStatus === 'reconnecting') {
                    popBadge.innerHTML = '🔄 جاري إعادة الاتصال...';
                    popBadge.style.background = 'rgba(245, 158, 11, 0.25)';
                    popBadge.style.color = '#fbbf24';
                    popBadge.style.borderColor = 'rgba(245, 158, 11, 0.6)';
                } else {
                    popBadge.innerHTML = '🟢 شغال الآن بالخلفية';
                    popBadge.style.background = 'rgba(16, 185, 129, 0.25)';
                    popBadge.style.color = '#34d399';
                    popBadge.style.borderColor = 'rgba(16, 185, 129, 0.5)';
                }
            } else {
                popBadge.innerHTML = '⏹️ متوقف حالياً';
                popBadge.style.background = 'rgba(100, 116, 139, 0.25)';
                popBadge.style.color = '#94a3b8';
                popBadge.style.borderColor = 'rgba(100, 116, 139, 0.4)';
            }
        }
        if (popDot) {
            popDot.style.display = isPlaying ? 'inline-block' : 'none';
        }

        const allHdrKeys = [
            'makkah', 'madinah', 'majd', 'quran_mp3', 'aljazeera', 'bbc_arabic',
            'hadith_bukhari', 'hadith_muslim', 'hadith_riyad',
            'hadith_shmaeel', 'hadith_siyra', 'hadith_sahabah'
        ];
        allHdrKeys.forEach(k => {
            const chBtn = document.getElementById('hdr-ch-' + k);
            if (chBtn) {
                const isMatch = isPlaying && (chKey === k || (k === 'quran_mp3' && state.type === 'audio') || (k === 'hadith_bukhari' && chKey === 'hadith'));
                if (isMatch) {
                    chBtn.classList.add('active-ch');
                } else {
                    chBtn.classList.remove('active-ch');
                }
            }
        });

        if (typeof window.renderQuickChannelVisuals === 'function') {
            window.renderQuickChannelVisuals(isPlaying ? (chKey || (state.type === 'audio' ? 'quran_mp3' : null)) : null);
        }
    }

    // Close popover (and backdrop) when clicking anywhere outside
    document.addEventListener('click', function(e) {
        const wrap = document.getElementById('header-media-control-wrap');
        const btn = document.getElementById('header-media-btn');
        const pop = document.getElementById('header-media-popover');
        if (pop && pop.style.display !== 'none') {
            const isClickInsideBtn = (wrap && wrap.contains(e.target)) || (btn && btn.contains(e.target));
            const isClickInsidePop = pop.contains(e.target);
            if (!isClickInsideBtn && !isClickInsidePop) {
                closeHeaderMediaPopover();
            }
        }
    });

    // ════════════════════════════════════════════════════════════════════════
    // 🌐 Initial Auto-Resume on Page Load (Across All Screens)
    // ════════════════════════════════════════════════════════════════════════
    function initGlobalMedia() {
        ensureHeaderMediaElements();
        if (isTopWindow) {
            ensureMediaDock();
            const saved = getStoredMediaState();
            if (saved && saved.active) {
                if (saved.usePopout || (saved.activeTabId && saved.activeTabId !== WINDOW_INSTANCE_ID && saved.activeTabId === 'POPOUT_PLAYER')) {
                    syncHeaderPopoverUI();
                } else {
                    saved.activeTabId = WINDOW_INSTANCE_ID;
                    saveMediaState(saved, true);
                    applyMediaState(saved, true);
                }
            } else {
                syncHeaderPopoverUI();
            }
        } else {
            const rogue = document.getElementById('persistent-audio-player');
            if (rogue) rogue.remove();
            syncHeaderPopoverUI();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGlobalMedia);
    } else {
        initGlobalMedia();
    }

    // Expose all necessary APIs to window
    window.__BGM_ENGINE_READY = true;
    window.initGlobalMedia = initGlobalMedia;
    window.applyMediaState = applyMediaState;
    window.toggleHeaderMediaPopover = toggleHeaderMediaPopover;
    window.closeHeaderMediaPopover = closeHeaderMediaPopover;
    window.setHeaderMediaVolume = setHeaderMediaVolume;
    window.quickHeaderPlay = quickHeaderPlay;
    window.quickHeaderStop = quickHeaderStop;
    window.syncHeaderPopoverUI = syncHeaderPopoverUI;
    window.getStoredMediaState = getStoredMediaState;
    window.WINDOW_INSTANCE_ID = WINDOW_INSTANCE_ID;

    window.playTvChannel = playTvChannel;
    window.playQuranAudio = playQuranAudio;
    window.playPersistentMedia = playPersistentMedia;
    window.stopPersistentMedia = stopPersistentMedia;
    window.openBackgroundPopout = openBackgroundPopout;
    window.resumeBackgroundPlayback = resumeBackgroundPlayback;
    window.startBackgroundAudio = function(url, label) { playPersistentMedia('audio', url, label); };
    window.stopBackgroundAudio = function() { stopPersistentMedia(); };

})();
