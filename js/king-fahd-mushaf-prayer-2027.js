/* ═══════════════════════════════════════════════════════════════════════════
   AL-SAYTARA 2027 — World Prayer Studio (ISNA Default) & King Fahd Madinah Mushaf (604 Pages)
   Zero-Conflict, 0ms Solar Engine + Full 604-Page King Fahd Complex Design
   ═══════════════════════════════════════════════════════════════════════════ */
(function () {
    if (window.__MAGAIES_MUSHAF_PRAYER_2027__) return;
    window.__MAGAIES_MUSHAF_PRAYER_2027__ = true;

    const CALC_METHODS = {
        isna:    { id: 'isna',    name: 'الجمعية الإسلامية لأمريكا الشمالية (ISNA — 15°)', fajr: -15.0, isha: -15.0 },
        egypt:   { id: 'egypt',   name: 'الهيئة العامة للمساحة (السودان ومصر — 19.5°/17.5°)', fajr: -19.5, isha: -17.5 },
        makkah:  { id: 'makkah',  name: 'تقويم أم القرى — مكة المكرمة (18.5°)', fajr: -18.5, isha: -18.5, ishaFixedMin: 90 },
        mwl:     { id: 'mwl',     name: 'رابطة العالم الإسلامي (MWL — 18°/17°)', fajr: -18.0, isha: -17.0 },
        karachi: { id: 'karachi', name: 'جامعة العلوم الإسلامية بكراتشي (18°/18°)', fajr: -18.0, isha: -18.0 }
    };

    const CITIES = [
        { id: 'khartoum',  name: 'الخرطوم — السودان', short: 'الخرطوم', lat: 15.5007, lng: 32.5599, tz: 2 },
        { id: 'omdurman',  name: 'أم درمان — السودان', short: 'أم درمان', lat: 15.6445, lng: 32.4777, tz: 2 },
        { id: 'bahri',     name: 'الخرطوم بحري — السودان', short: 'بحري', lat: 15.6333, lng: 32.5500, tz: 2 },
        { id: 'lamab',     name: 'اللاماب / الشجرة — الخرطوم', short: 'اللاماب', lat: 15.5390, lng: 32.4960, tz: 2 },
        { id: 'portsudan', name: 'بورتسودان — السودان', short: 'بورتسودان', lat: 19.6158, lng: 37.2164, tz: 2 },
        { id: 'atbara',    name: 'عطبرة — السودان', short: 'عطبرة', lat: 17.7022, lng: 33.9864, tz: 2 },
        { id: 'shendi',    name: 'شندي — السودان', short: 'شندي', lat: 16.6915, lng: 33.4341, tz: 2 },
        { id: 'eddamar',   name: 'الدامر — السودان', short: 'الدامر', lat: 17.5990, lng: 33.9720, tz: 2 },
        { id: 'madani',    name: 'ود مدني — السودان', short: 'مدني', lat: 14.4012, lng: 33.5199, tz: 2 },
        { id: 'sennar',    name: 'سنار — السودان', short: 'سنار', lat: 13.5674, lng: 33.5672, tz: 2 },
        { id: 'kosti',     name: 'كوستي / ربك — السودان', short: 'كوستي', lat: 13.1629, lng: 32.6635, tz: 2 },
        { id: 'gedaref',   name: 'القضارف — السودان', short: 'القضارف', lat: 14.0349, lng: 35.3834, tz: 2 },
        { id: 'kassala',   name: 'كسلا — السودان', short: 'كسلا', lat: 15.4510, lng: 36.4000, tz: 2 },
        { id: 'dongola',   name: 'دنقلا — السودان', short: 'دنقلا', lat: 19.1698, lng: 30.4749, tz: 2 },
        { id: 'merowe',    name: 'مروي / كريمة — السودان', short: 'مروي', lat: 18.4704, lng: 31.8113, tz: 2 },
        { id: 'halfa',     name: 'وادي حلفا — السودان', short: 'حلفا', lat: 21.7991, lng: 31.3713, tz: 2 },
        { id: 'elobeid',   name: 'الأبيض — السودان', short: 'الأبيض', lat: 13.1842, lng: 30.2167, tz: 2 },
        { id: 'nyala',     name: 'نيالا — السودان', short: 'نيالا', lat: 12.0489, lng: 24.8807, tz: 2 },
        { id: 'elfasher',  name: 'الفاشر — السودان', short: 'الفاشر', lat: 13.6279, lng: 25.3494, tz: 2 },
        { id: 'damazin',   name: 'الدمازين — السودان', short: 'الدمازين', lat: 11.7891, lng: 34.3592, tz: 2 },
        { id: 'cairo',     name: 'القاهرة — مصر', short: 'القاهرة', lat: 30.0444, lng: 31.2357, tz: 2 },
        { id: 'giza',      name: 'الجيزة — مصر', short: 'الجيزة', lat: 30.0131, lng: 31.2089, tz: 2 },
        { id: 'abdeen',    name: 'عابدين — القاهرة، مصر', short: 'عابدين', lat: 30.0434, lng: 31.2462, tz: 2 },
        { id: 'alex',      name: 'الإسكندرية — مصر', short: 'الإسكندرية', lat: 31.2001, lng: 29.9187, tz: 2 },
        { id: 'riyadh',    name: 'الرياض — السعودية', short: 'الرياض', lat: 24.7136, lng: 46.6753, tz: 3 },
        { id: 'dammam',    name: 'الدمام / الخبر — السعودية', short: 'الدمام', lat: 26.4207, lng: 50.0888, tz: 3 },
        { id: 'jeddah',    name: 'جدة — السعودية', short: 'جدة', lat: 21.5433, lng: 39.1728, tz: 3 },
        { id: 'makkah',    name: 'مكة المكرمة — السعودية', short: 'مكة', lat: 21.4225, lng: 39.8262, tz: 3 },
        { id: 'madinah',   name: 'المدينة المنورة — السعودية', short: 'المدينة', lat: 24.4672, lng: 39.6111, tz: 3 },
        { id: 'bahrain',   name: 'المنامة — البحرين', short: 'البحرين', lat: 26.2285, lng: 50.5860, tz: 3 },
        { id: 'dubai',     name: 'دبي — الإمارات', short: 'دبي', lat: 25.2048, lng: 55.2708, tz: 4 },
        { id: 'doha',      name: 'الدوحة — قطر', short: 'الدوحة', lat: 25.2854, lng: 51.5310, tz: 3 },
        { id: 'istanbul',  name: 'إسطنبول — تركيا', short: 'إسطنبول', lat: 41.0082, lng: 28.9784, tz: 3 },
        { id: 'guangzhou', name: 'قوانغتشو — الصين', short: 'قوانغتشو', lat: 23.1291, lng: 113.2644, tz: 8 },
        { id: 'yiwu',      name: 'إيوو (Yiwu) — الصين', short: 'إيوو', lat: 29.3068, lng: 120.0750, tz: 8 },
        { id: 'london',    name: 'لندن — بريطانيا', short: 'لندن', lat: 51.5074, lng: -0.1278, tz: 0 },
        { id: 'chicago',   name: 'شيكاغو (Chicago) — أمريكا', short: 'شيكاغو', lat: 41.8781, lng: -87.6298, tz: -6 },
        { id: 'newyork',   name: 'نيويورك — أمريكا', short: 'نيويورك', lat: 40.7128, lng: -74.0060, tz: -5 }
    ];

    const SURAH_PAGES = [
        [1,'الفاتحة',1],[2,'البقرة',2],[3,'آل عمران',50],[4,'النساء',77],[5,'المائدة',106],[6,'الأنعام',128],[7,'الأعراف',151],[8,'الأنفال',177],[9,'التوبة',187],[10,'يونس',208],
        [11,'هود',221],[12,'يوسف',235],[13,'الرعد',249],[14,'إبراهيم',255],[15,'الحجر',262],[16,'النحل',267],[17,'الإسراء',282],[18,'الكهف',293],[19,'مريم',305],[20,'طه',312],
        [21,'الأنبياء',322],[22,'الحج',332],[23,'المؤمنون',342],[24,'النور',350],[25,'الفرقان',359],[26,'الشعراء',367],[27,'النمل',377],[28,'القصص',385],[29,'العنكبوت',396],[30,'الروم',404],
        [31,'لقمان',411],[32,'السجدة',415],[33,'الأحزاب',418],[34,'سبأ',428],[35,'فاطر',434],[36,'يس',440],[37,'الصافات',446],[38,'ص',453],[39,'الزمر',458],[40,'غافر',467],
        [41,'فصلت',477],[42,'الشورى',483],[43,'الزخرف',489],[44,'الدخان',496],[45,'الجاثية',499],[46,'الأحقاف',502],[47,'محمد',507],[48,'الفتح',511],[49,'الحجرات',515],[50,'ق',518],
        [51,'الذاريات',520],[52,'الطور',523],[53,'النجم',526],[54,'القمر',528],[55,'الرحمن',531],[56,'الواقعة',534],[57,'الحديد',537],[58,'المجادلة',542],[59,'الحشر',545],[60,'الممتحنة',549],
        [61,'الصف',551],[62,'الجمعة',553],[63,'المنافقون',554],[64,'التغابن',556],[65,'الطلاق',558],[66,'التحريم',560],[67,'الملك',562],[68,'القلم',564],[69,'الحاقة',566],[70,'المعارج',568],
        [71,'نوح',570],[72,'الجن',572],[73,'المزمل',574],[74,'المدثر',575],[75,'القيامة',577],[76,'الإنسان',578],[77,'المرسلات',580],[78,'النبأ',582],[79,'النازعات',583],[80,'عبس',585],
        [81,'التكوير',586],[82,'الانفطار',587],[83,'المطففين',587],[84,'الانشقاق',589],[85,'البروج',590],[86,'الطارق',591],[87,'الأعلى',591],[88,'الغاشية',592],[89,'الفجر',593],[90,'البلد',594],
        [91,'الشمس',595],[92,'الليل',595],[93,'الضحى',596],[94,'الشرح',596],[95,'التين',597],[96,'العلق',597],[97,'القدر',598],[98,'البينة',598],[99,'الزلزلة',599],[100,'العاديات',599],
        [101,'القارعة',600],[102,'التكاثر',600],[103,'العصر',601],[104,'الهمزة',601],[105,'الفيل',601],[106,'قريش',602],[107,'الماعون',602],[108,'الكوثر',602],[109,'الكافرون',603],[110,'النصر',603],
        [111,'المسد',603],[112,'الإخلاص',604],[113,'الفلق',604],[114,'الناس',604]
    ];

    let activeAdhanAudio = null;
    let modalLiveTimer = null;
    let lastAdhanKey = '';

    function getCalcMethod() {
        const k = localStorage.getItem('magaiees_prayer_calc_method') || 'isna';
        return CALC_METHODS[k] || CALC_METHODS.isna;
    }

    function getAlertMode() {
        if (localStorage.getItem('magaiees_prayer_alert_off') === '1') return 'off';
        return localStorage.getItem('magaiees_adhan_alert_mode') || 'takbir_voice';
    }

    function getActiveCity() {
        const cid = localStorage.getItem('magaiees_prayer_city') || 'khartoum';
        if (cid === 'gps_custom') {
            try {
                const g = JSON.parse(localStorage.getItem('magaiees_prayer_gps_obj') || 'null');
                if (g && typeof g.lat === 'number') return g;
            } catch (_) {}
        }
        return CITIES.find(c => c.id === cid) || CITIES[0];
    }

    function fmtHM(decH) {
        const norm = ((decH % 24) + 24) % 24;
        const totalM = Math.round(norm * 60) % 1440;
        const h24 = Math.floor(totalM / 60), m = totalM % 60;
        let h12 = h24 % 12; if (h12 === 0) h12 = 12;
        return String(h12).padStart(2, '0') + ':' + String(m).padStart(2, '0');
    }

    function fmtCountdownHMS(diffHours) {
        const totSec = Math.max(0, Math.floor(diffHours * 3600));
        const hh = Math.floor(totSec / 3600);
        const mm = Math.floor((totSec % 3600) / 60);
        const ss = totSec % 60;
        return `${hh} ساعة و ${String(mm).padStart(2, '0')} دقيقة و ${String(ss).padStart(2, '0')} ثانية`;
    }

    function getHijriAndGregorianStrings(dateObj) {
        let hijri = '', greg = '';
        try {
            hijri = new Intl.DateTimeFormat('ar-SA-u-ca-islamic-umalqura', { day: 'numeric', month: 'long', year: 'numeric' }).format(dateObj);
        } catch (_) {
            try { hijri = new Intl.DateTimeFormat('ar-SA-u-ca-islamic', { day: 'numeric', month: 'long', year: 'numeric' }).format(dateObj); } catch (_2) {}
        }
        try {
            greg = new Intl.DateTimeFormat('ar-EG', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(dateObj);
        } catch (_) {
            greg = dateObj.toLocaleDateString('ar');
        }
        return { hijri, greg };
    }

    function calcSchedule(now, c) {
        const mth = getCalcMethod();
        const cityMs = now.getTime() + (now.getTimezoneOffset() + c.tz * 60) * 60000;
        const cd = new Date(cityMs);
        const doy = Math.floor((cd - new Date(cd.getFullYear(), 0, 0)) / 86400000);
        const rad = Math.PI / 180, deg = 180 / Math.PI, lat = c.lat * rad;
        const g = (357.529 + 0.98560028 * doy) * rad;
        const q = 280.459 + 0.98564736 * doy;
        const L = (q + 1.915 * Math.sin(g) + 0.020 * Math.sin(2 * g)) * rad;
        const e = (23.439 - 0.00000036 * doy) * rad;
        const decl = Math.asin(Math.sin(e) * Math.sin(L));
        const ra = Math.atan2(Math.cos(e) * Math.sin(L), Math.cos(L)) * deg / 15;
        let eqt = (((q % 360) + 360) % 360 / 15) - (((ra % 24) + 24) % 24);
        if (eqt > 12) eqt -= 24; else if (eqt < -12) eqt += 24;
        const dhuhr = 12 + c.tz - (c.lng / 15) - eqt + (2 / 60);
        const ha = (altDeg) => {
            const v = (Math.sin(altDeg * rad) - Math.sin(lat) * Math.sin(decl)) / (Math.cos(lat) * Math.cos(decl));
            return Math.acos(Math.max(-1, Math.min(1, v))) * deg / 15;
        };
        const asrAlt = Math.atan(1 / (1 + Math.tan(Math.abs(lat - decl)))) * deg;
        const sunrise = dhuhr - ha(-0.833);
        const maghrib = dhuhr + ha(-0.833);
        const isha = mth.ishaFixedMin ? (maghrib + mth.ishaFixedMin / 60) : (dhuhr + ha(mth.isha));
        const all6 = [
            { key: 'fajr',    name: 'الفجر',       h: dhuhr - ha(mth.fajr), isPrayer: true },
            { key: 'sunrise', name: 'شروق الشمس',  h: sunrise,              isPrayer: false },
            { key: 'dhuhr',   name: 'الظهر',       h: dhuhr,                isPrayer: true },
            { key: 'asr',     name: 'العصر',       h: dhuhr + ha(asrAlt),   isPrayer: true },
            { key: 'maghrib', name: 'المغرب (الغروب)', shortName: 'المغرب', h: maghrib, isPrayer: true },
            { key: 'isha',    name: 'العشاء',      h: isha,                 isPrayer: true }
        ];
        const curH = cd.getHours() + cd.getMinutes() / 60 + cd.getSeconds() / 3600;
        const prayersOnly = all6.filter(x => x.isPrayer);
        let nextP = prayersOnly.find(x => x.h > curH);
        let diffH = 0;
        if (nextP) {
            diffH = nextP.h - curH;
        } else {
            nextP = prayersOnly[0];
            diffH = (24 - curH) + nextP.h;
        }
        return { cityTime: cd, curH, all6, prayersOnly, nextP, diffH };
    }

    function applyHeaderVisibility() {
        const hideClock = localStorage.getItem('magaiees_hide_hdr_clock') === '1';
        const hidePrayer = localStorage.getItem('magaiees_hide_hdr_prayer') === '1';
        const clkWrap = document.querySelector('.header-enterprise-meta-pod .clock-container');
        const pryPill = document.getElementById('khartoum-next-prayer-pill');
        if (clkWrap) {
            clkWrap.style.setProperty('display', hideClock ? 'none' : 'inline-flex', 'important');
            clkWrap.style.cursor = 'pointer';
            clkWrap.title = 'الساعة الحية — اضغط لفتح إعدادات الوقت ومواقيت الصلاة';
            if (!clkWrap._pryBound) {
                clkWrap._pryBound = true;
                clkWrap.addEventListener('click', () => window.openMagaieesPrayerCityModal());
            }
        }
        if (pryPill) {
            pryPill.style.setProperty('display', hidePrayer ? 'none' : 'inline-flex', 'important');
        }
    }

    window.stopMagaieesAdhanAudio = function () {
        try { if (window.speechSynthesis) window.speechSynthesis.cancel(); } catch (_) {}
        if (activeAdhanAudio) {
            try { activeAdhanAudio.pause(); activeAdhanAudio.currentTime = 0; } catch (_) {}
            activeAdhanAudio = null;
        }
    };

    window.triggerMagaieesTakbirAdhan = function (prayerName, forcePreview) {
        const mode = getAlertMode();
        if (!forcePreview && mode === 'off') return;
        const effMode = (forcePreview && mode === 'off') ? 'takbir_voice' : mode;

        // Majestic Spiritual "اللَّهُ أَكْبَرُ" Full-Screen Overlay + Resonant Recorded Makkah Al-Haram Audio
        const oldFl = document.getElementById('mg-takbir-2s-overlay');
        if (oldFl) oldFl.remove();
        const fl = document.createElement('div');
        fl.id = 'mg-takbir-2s-overlay';
        fl.style.cssText = 'position:fixed;inset:0;z-index:2147483647;cursor:pointer;display:flex;align-items:center;justify-content:center;background:radial-gradient(circle at 50% 45%,rgba(6,95,70,0.93) 0%,rgba(2,44,34,0.89) 48%,rgba(2,6,23,0.86) 100%);transition:opacity 0.4s ease;opacity:1;direction:rtl;font-family:Amiri,Cairo,Tajawal,serif;';
        fl.innerHTML = '<div style="position:relative;padding:30px 58px;border-radius:999px 999px 28px 28px;border:2.5px solid #fbbf24;box-shadow:0 0 70px rgba(251,191,36,0.65),inset 0 0 38px rgba(16,185,129,0.48);background:linear-gradient(180deg,rgba(4,120,87,0.64),rgba(2,6,23,0.82));text-align:center;">'
            + '<div style="font-size:1.5rem;color:#6ee7b7;letter-spacing:8px;margin-bottom:4px;">۞ 🕋 ۞</div>'
            + '<div style="font-size:clamp(3.6rem,8.2vw,6.6rem);font-weight:900;color:#fef08a;text-shadow:0 4px 24px rgba(0,0,0,0.95),0 0 42px rgba(251,191,36,0.92),0 0 70px rgba(16,185,129,0.88);line-height:1.15;">﴿ اللَّهُ أَكْبَرُ ﴾</div>'
            + (prayerName ? '<div style="margin-top:10px;font-size:1.25rem;font-weight:900;color:#ffffff;font-family:Cairo,sans-serif;background:rgba(6,95,70,0.92);border:1.5px solid #fde047;padding:4px 22px;border-radius:999px;display:inline-block;">حان الآن موعد أذان ' + prayerName + '</div>' : '')
            + '<div style="margin-top:8px;font-size:0.82rem;font-weight:800;color:#a7f3d0;font-family:Cairo,sans-serif;">(اضغط في أي مكان للإغلاق وإيقاف الصوت)</div>'
            + '</div>';
        const dismissOverlay = () => {
            fl.style.opacity = '0';
            setTimeout(() => { if (fl.parentNode) fl.remove(); }, 360);
        };
        fl.onclick = () => { window.stopMagaieesAdhanAudio(); dismissOverlay(); };
        document.body.appendChild(fl);
        const overlayMs = effMode === 'visual_only' ? 3200 : 7500;
        setTimeout(dismissOverlay, overlayMs);

        if (effMode === 'visual_only') return;

        window.stopMagaieesAdhanAudio();
        const playRecordedHaram = (primaryUrl, fallbackUrl, maxSec) => {
            const aud = new Audio(primaryUrl);
            aud.volume = 1.0;
            activeAdhanAudio = aud;
            if (maxSec && maxSec > 0) {
                aud.ontimeupdate = () => {
                    if (activeAdhanAudio !== aud) return;
                    if (aud.currentTime >= maxSec - 0.8 && aud.currentTime < maxSec) {
                        aud.volume = Math.max(0.08, (maxSec - aud.currentTime) / 0.8);
                    } else if (aud.currentTime >= maxSec) {
                        aud.pause();
                        activeAdhanAudio = null;
                    }
                };
            }
            aud.play().catch(() => {
                if (fallbackUrl) {
                    const aud2 = new Audio(fallbackUrl);
                    aud2.volume = 1.0;
                    activeAdhanAudio = aud2;
                    aud2.play().catch(() => {});
                }
            });
        };

        if (effMode === 'full_adhan') {
            playRecordedHaram('assets/audio/adhan_makkah_haram.mp3', 'https://cdn.aladhan.com/audio/adhans/a1.mp3', 0);
        } else {
            // Resonant, majestic recorded Makkah Al-Haram Muezzin Takbir ("اللَّهُ أَكْبَرُ اللَّهُ أَكْبَر")!
            playRecordedHaram('assets/audio/takbir_haram.mp3', 'assets/audio/adhan_makkah_haram.mp3', 10.8);
        }
    };

    function masterTick() {
        applyHeaderVisibility();
        const now = new Date(), c = getActiveCity();
        const clk = document.getElementById('header-clock');
        if (clk) clk.textContent = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
        const sc = calcSchedule(now, c);
        const dayKey = sc.cityTime.getFullYear() + '-' + sc.cityTime.getMonth() + '-' + sc.cityTime.getDate();
        for (let i = 0; i < sc.prayersOnly.length; i++) {
            const p = sc.prayersOnly[i];
            const diffSec = (sc.curH - p.h) * 3600;
            if (diffSec >= 0 && diffSec < 4) {
                const pKey = dayKey + ':' + c.id + ':' + p.key;
                if (lastAdhanKey !== pKey) {
                    lastAdhanKey = pKey;
                    window.triggerMagaieesTakbirAdhan(p.shortName || p.name, false);
                }
            }
        }
        const pNameEl = document.getElementById('khartoum-prayer-name');
        const pTimeEl = document.getElementById('khartoum-prayer-time');
        const lbl = document.getElementById('khartoum-prayer-lbl');
        const rem = document.getElementById('khartoum-prayer-rem');
        const pill = document.getElementById('khartoum-next-prayer-pill');
        const totSec = Math.max(0, Math.floor(sc.diffH * 3600));
        const rH = Math.floor(totSec / 3600);
        const rM = Math.floor((totSec % 3600) / 60);
        const rS = totSec % 60;
        const liveCd = `${String(rH).padStart(2, '0')}:${String(rM).padStart(2, '0')}:${String(rS).padStart(2, '0')}`;
        const pTitle = sc.nextP.shortName || sc.nextP.name;
        const pClock = fmtHM(sc.nextP.h);
        if (pNameEl && pTimeEl) {
            pNameEl.textContent = pTitle;
            pTimeEl.textContent = pClock;
        } else if (lbl) {
            lbl.textContent = pTitle + ' ' + pClock;
        }
        if (rem) rem.textContent = liveCd;
        if (pill) pill.title = `الصلاة القادمة: ${sc.nextP.shortName || sc.nextP.name} (${fmtHM(sc.nextP.h)}) — المتبقي: ${fmtCountdownHMS(sc.diffH)} — ${c.name}`;
    }

    function applyHeaderQuranTickerSpeed() {
        const tr = document.getElementById('sahih-athkar-seamless-track') || document.querySelector('.quran-seamless-track');
        if (!tr) return;
        const paused = localStorage.getItem('magaiees_quran_bar_paused') === '1';
        tr.style.removeProperty('animation');
        if (paused) {
            tr.style.setProperty('animation-play-state', 'paused', 'important');
        } else {
            tr.style.removeProperty('animation-play-state');
        }
        if (typeof window.calibrateAthkarMarqueeSpeed === 'function') {
            window.calibrateAthkarMarqueeSpeed();
        }
    }

    // ── 1. World Prayer Studio Modal ──
    window.openMagaieesPrayerCityModal = function () {
        if (modalLiveTimer) { clearInterval(modalLiveTimer); modalLiveTimer = null; }
        const old = document.getElementById('magaiees-prayer-cities-modal');
        if (old) old.remove();

        const ov = document.createElement('div');
        ov.id = 'magaiees-prayer-cities-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483645;background:rgba(2,6,23,0.82);display:flex;align-items:center;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif;padding:12px;';

        const renderModalBody = () => {
            const now = new Date(), c = getActiveCity(), sc = calcSchedule(now, c);
            const dtStr = getHijriAndGregorianStrings(sc.cityTime);
            const curMethod = getCalcMethod().id;
            const curAlert = getAlertMode();
            const hideClock = localStorage.getItem('magaiees_hide_hdr_clock') === '1';
            const hidePrayer = localStorage.getItem('magaiees_hide_hdr_prayer') === '1';

            const cards6 = sc.all6.map(t => {
                const isNext = sc.nextP && sc.nextP.key === t.key;
                return `<div style="padding:7px 6px;border-radius:10px;text-align:center;background:${isNext ? 'linear-gradient(135deg,#065f46,#059669)' : '#0f172a'};border:1.5px solid ${isNext ? '#fde047' : 'rgba(56,189,248,0.32)'};">
                    <div style="font-size:11.5px;font-weight:900;color:${t.isPrayer ? '#fef08a' : '#7dd3fc'};">${t.name}</div>
                    <div style="font-size:14px;font-weight:900;color:#fff;font-family:Outfit,sans-serif;margin-top:2px;">${fmtHM(t.h)}</div>
                </div>`;
            }).join('');

            const methodOpts = Object.values(CALC_METHODS).map(m =>
                `<option value="${m.id}" ${m.id === curMethod ? 'selected' : ''}>${m.name}</option>`
            ).join('');

            const citiesHtml = CITIES.map(ct => {
                const act = ct.id === c.id;
                return `<button type="button" data-city-id="${ct.id}" data-city-name="${ct.name}" style="padding:6px 9px;border-radius:8px;cursor:pointer;text-align:right;font-family:inherit;font-size:11.5px;font-weight:900;background:${act ? 'linear-gradient(135deg,#065f46,#047857)' : '#1e293b'};border:1.5px solid ${act ? '#fde047' : 'rgba(148,163,184,0.28)'};color:#fff;display:flex;align-items:center;justify-content:space-between;"><span>🕌 ${ct.name}</span>${act ? '<span style="color:#fde047;">✓</span>' : ''}</button>`;
            }).join('');

            ov.innerHTML = `<div onclick="event.stopPropagation()" style="width:100%;max-width:560px;max-height:92vh;overflow-y:auto;background:#0b1222;border:2px solid #fbbf24;border-radius:16px;padding:14px;box-shadow:0 20px 50px rgba(0,0,0,0.9);color:#fff;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">
                    <div>
                        <div style="font-size:15px;font-weight:900;color:#fde047;">🕌 مواقيت الصلاة والتقويم — ${c.name}</div>
                        <div style="font-size:11.5px;font-weight:800;color:#6ee7b7;margin-top:2px;">📅 ${dtStr.hijri}  •  ${dtStr.greg}</div>
                    </div>
                    <div style="display:flex;gap:5px;">
                        <button type="button" id="mg-open-mushaf-from-pry" style="height:30px;padding:0 10px;border-radius:8px;background:linear-gradient(135deg,#065f46,#047857);border:1.5px solid #fde047;color:#fef08a;font-family:inherit;font-size:12px;font-weight:900;cursor:pointer;">📖 مصحف الملك فهد</button>
                        <button type="button" id="mg-pry-close" style="width:30px;height:30px;border-radius:8px;background:#7f1d1d;border:1px solid #f87171;color:#fff;font-weight:900;cursor:pointer;">✕</button>
                    </div>
                </div>

                <div style="padding:10px 12px;border-radius:12px;background:linear-gradient(135deg,#022c22,#064e3b);border:1.6px solid #34d399;margin-bottom:10px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px;">
                    <div style="font-size:13.5px;font-weight:900;color:#fff;">الصلاة التالية: <span style="color:#fde047;">${sc.nextP.shortName || sc.nextP.name}</span> — تبدأ الساعة <span style="color:#fde047;font-family:Outfit,sans-serif;font-size:15px;">${fmtHM(sc.nextP.h)}</span></div>
                    <div style="font-size:14px;font-weight:900;color:#a7f3d0;">⏳ المتبقي: <span id="mg-pry-live-cd" style="font-size:14.5px;">${fmtCountdownHMS(sc.diffH)}</span></div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-bottom:10px;">${cards6}</div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px;margin-bottom:9px;">
                    <div>
                        <label style="display:block;font-size:11px;font-weight:900;color:#93c5fd;margin-bottom:3px;">🧭 طريقة حساب الفجر والعشاء:</label>
                        <select id="mg-pry-method-sel" style="width:100%;height:33px;border-radius:8px;background:#020617;border:1.4px solid #38bdf8;color:#fff;font-family:inherit;font-size:11.5px;font-weight:800;padding:0 6px;">${methodOpts}</select>
                    </div>
                    <div>
                        <label style="display:block;font-size:11px;font-weight:900;color:#fde047;margin-bottom:3px;">🔔 نوع تنبيه الأذان عند حلول الوقت:</label>
                        <select id="mg-pry-alert-sel" style="width:100%;height:33px;border-radius:8px;background:#020617;border:1.4px solid #fbbf24;color:#fff;font-family:inherit;font-size:11.5px;font-weight:800;padding:0 6px;">
                            <option value="takbir_voice" ${curAlert === 'takbir_voice' ? 'selected' : ''}>🔊 صوت وشاشة «الله أكبر» فقط (ثانيتان)</option>
                            <option value="full_adhan" ${curAlert === 'full_adhan' ? 'selected' : ''}>🕌 الأذان كاملاً + شاشة «الله أكبر»</option>
                            <option value="visual_only" ${curAlert === 'visual_only' ? 'selected' : ''}>✨ «الله أكبر» مكتوبة في الشاشة فقط (صامت)</option>
                            <option value="off" ${curAlert === 'off' ? 'selected' : ''}>🔕 إيقاف التنبيه نهائياً</option>
                        </select>
                    </div>
                </div>

                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;">
                    <button type="button" id="mg-pry-test-btn" style="flex:1;height:31px;border-radius:8px;background:#0369a1;border:1.4px solid #38bdf8;color:#fff;font-family:inherit;font-size:11.5px;font-weight:900;cursor:pointer;">▶️ معاينة التنبيه</button>
                    <button type="button" id="mg-pry-stop-aud" style="height:31px;padding:0 10px;border-radius:8px;background:#7f1d1d;border:1.4px solid #f87171;color:#fff;font-family:inherit;font-size:11.5px;font-weight:900;cursor:pointer;">⏹️ إيقاف الصوت</button>
                    <button type="button" id="mg-pry-tog-clock" style="height:31px;padding:0 10px;border-radius:8px;background:#1e293b;border:1.4px solid #94a3b8;color:#fff;font-family:inherit;font-size:11.5px;font-weight:900;cursor:pointer;">${hideClock ? '🕒 إظهار الساعة' : '🙈 إخفاء الساعة'}</button>
                    <button type="button" id="mg-pry-tog-pill" style="height:31px;padding:0 10px;border-radius:8px;background:#1e293b;border:1.4px solid #94a3b8;color:#fff;font-family:inherit;font-size:11.5px;font-weight:900;cursor:pointer;">${hidePrayer ? '🕌 إظهار المؤقت' : '🙈 إخفاء المؤقت'}</button>
                    <button type="button" id="mg-pry-gps-btn" style="height:31px;padding:0 10px;border-radius:8px;background:#065f46;border:1.4px solid #34d399;color:#fef08a;font-family:inherit;font-size:11.5px;font-weight:900;cursor:pointer;">📍 موقعي الحالي</button>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;padding:6px 10px;margin-bottom:9px;border-radius:9px;background:#0f172a;border:1px solid rgba(251,191,36,0.35);">
                    <span style="font-size:11.5px;font-weight:900;color:#fde047;">🕌 حركة الآية القرآنية بالشريط العلوي:</span>
                    <div style="display:flex;gap:5px;align-items:center;">
                        <button type="button" id="mg-qbar-slower" style="height:26px;padding:0 8px;border-radius:6px;background:#1e293b;border:1px solid #38bdf8;color:#fff;font-size:11px;font-weight:900;cursor:pointer;">🐢 أبطأ</button>
                        <button type="button" id="mg-qbar-faster" style="height:26px;padding:0 8px;border-radius:6px;background:#1e293b;border:1px solid #38bdf8;color:#fff;font-size:11px;font-weight:900;cursor:pointer;">🐇 أسرع</button>
                        <button type="button" id="mg-qbar-toggle" style="height:26px;padding:0 10px;border-radius:6px;background:${localStorage.getItem('magaiees_quran_bar_paused') === '1' ? '#065f46' : '#7f1d1d'};border:1px solid #fbbf24;color:#fff;font-size:11px;font-weight:900;cursor:pointer;">${localStorage.getItem('magaiees_quran_bar_paused') === '1' ? '▶️ تشغيل الحركة' : '⏸️ إيقاف الحركة'}</button>
                    </div>
                </div>

                <input id="mg-pry-search" type="text" placeholder="🔍 ابحث عن مدينة (الخرطوم، أم درمان، بورتسودان، جدة، مكة، القاهرة، قوانغتشو...)" style="width:100%;height:33px;padding:0 10px;margin-bottom:7px;border-radius:8px;background:#020617;border:1.4px solid #38bdf8;color:#fff;font-family:inherit;font-size:12px;font-weight:800;box-sizing:border-box;">
                <div id="mg-pry-list" style="display:grid;grid-template-columns:1fr 1fr;gap:5px;max-height:175px;overflow-y:auto;">${citiesHtml}</div>
            </div>`;

            ov.querySelector('#mg-pry-close').onclick = () => { if (modalLiveTimer) clearInterval(modalLiveTimer); ov.remove(); };
            ov.querySelector('#mg-open-mushaf-from-pry').onclick = () => { if (modalLiveTimer) clearInterval(modalLiveTimer); ov.remove(); window.openKingFahdMushafModal(); };
            ov.querySelector('#mg-pry-method-sel').onchange = function () {
                localStorage.setItem('magaiees_prayer_calc_method', this.value);
                masterTick();
                renderModalBody();
            };
            ov.querySelector('#mg-pry-alert-sel').onchange = function () {
                localStorage.setItem('magaiees_adhan_alert_mode', this.value);
                localStorage.setItem('magaiees_prayer_alert_off', this.value === 'off' ? '1' : '0');
            };
            ov.querySelector('#mg-pry-test-btn').onclick = () => window.triggerMagaieesTakbirAdhan(sc.nextP.shortName || sc.nextP.name, true);
            ov.querySelector('#mg-pry-stop-aud').onclick = () => window.stopMagaieesAdhanAudio();
            ov.querySelector('#mg-pry-tog-clock').onclick = () => {
                localStorage.setItem('magaiees_hide_hdr_clock', hideClock ? '0' : '1');
                applyHeaderVisibility();
                renderModalBody();
            };
            ov.querySelector('#mg-pry-tog-pill').onclick = () => {
                localStorage.setItem('magaiees_hide_hdr_prayer', hidePrayer ? '0' : '1');
                applyHeaderVisibility();
                renderModalBody();
            };
            ov.querySelector('#mg-qbar-slower').onclick = () => {
                const cur = parseInt(localStorage.getItem('magaies_athkar_speed_px') || '26', 10) || 26;
                const nxt = Math.max(8, cur - 8);
                localStorage.setItem('magaies_athkar_speed_px', String(nxt));
                localStorage.setItem('magaiees_quran_bar_paused', '0');
                applyHeaderQuranTickerSpeed();
                renderModalBody();
            };
            ov.querySelector('#mg-qbar-faster').onclick = () => {
                const cur = parseInt(localStorage.getItem('magaies_athkar_speed_px') || '26', 10) || 26;
                const nxt = Math.min(150, cur + 10);
                localStorage.setItem('magaies_athkar_speed_px', String(nxt));
                localStorage.setItem('magaiees_quran_bar_paused', '0');
                applyHeaderQuranTickerSpeed();
                renderModalBody();
            };
            ov.querySelector('#mg-qbar-toggle').onclick = () => {
                const p = localStorage.getItem('magaiees_quran_bar_paused') === '1';
                localStorage.setItem('magaiees_quran_bar_paused', p ? '0' : '1');
                applyHeaderQuranTickerSpeed();
                renderModalBody();
            };
            ov.querySelector('#mg-pry-gps-btn').onclick = function () {
                if (!navigator.geolocation) return;
                this.textContent = '⏳ جاري تحديد الموقع...';
                navigator.geolocation.getCurrentPosition((pos) => {
                    const tz = -Math.round(new Date().getTimezoneOffset() / 60);
                    const gObj = { id: 'gps_custom', name: `موقعي الحالي (${pos.coords.latitude.toFixed(2)}°, ${pos.coords.longitude.toFixed(2)}°)`, short: 'موقعي', lat: pos.coords.latitude, lng: pos.coords.longitude, tz };
                    localStorage.setItem('magaiees_prayer_gps_obj', JSON.stringify(gObj));
                    localStorage.setItem('magaiees_prayer_city', 'gps_custom');
                    masterTick();
                    renderModalBody();
                }, () => { this.textContent = '⚠️ تعذر تحديد الموقع'; });
            };
            let geoTimer = null;
            function computeTzFromIana(iana, lngFallback) {
                try {
                    if (iana) {
                        const now = new Date();
                        const utcStr = now.toLocaleString('en-US', { timeZone: 'UTC' });
                        const locStr = now.toLocaleString('en-US', { timeZone: iana });
                        return Math.round(((new Date(locStr) - new Date(utcStr)) / 3600000) * 2) / 2;
                    }
                } catch (_) {}
                return Math.round((lngFallback || 30) / 15);
            }
            ov.querySelector('#mg-pry-search').oninput = function () {
                const q = this.value.trim();
                const qLow = q.toLowerCase();
                let localHits = 0;
                ov.querySelectorAll('[data-city-id]').forEach(b => {
                    if (b.hasAttribute('data-geo-dyn')) { b.remove(); return; }
                    const show = !qLow || b.getAttribute('data-city-name').toLowerCase().indexOf(qLow) !== -1;
                    b.style.display = show ? 'flex' : 'none';
                    if (show) localHits++;
                });
                if (geoTimer) clearTimeout(geoTimer);
                if (q.length >= 2) {
                    geoTimer = setTimeout(async () => {
                        try {
                            const r = await fetch(`https://geocoding-api.open-meteo.com/v1/search?name=${encodeURIComponent(q)}&count=12&language=ar&format=json`);
                            const j = await r.json();
                            const listEl = ov.querySelector('#mg-pry-list');
                            if (!listEl || !j || !Array.isArray(j.results)) return;
                            listEl.querySelectorAll('[data-geo-dyn]').forEach(el => el.remove());
                            j.results.forEach(g => {
                                const tz = computeTzFromIana(g.timezone, g.longitude);
                                const fullLbl = [g.name, g.admin1, g.country].filter(Boolean).join(' — ');
                                const btn = document.createElement('button');
                                btn.type = 'button';
                                btn.setAttribute('data-city-id', 'gps_custom');
                                btn.setAttribute('data-geo-dyn', '1');
                                btn.style.cssText = 'padding:6px 9px;border-radius:8px;cursor:pointer;text-align:right;font-family:inherit;font-size:11.5px;font-weight:900;background:#0f172a;border:1.5px solid #38bdf8;color:#fef08a;display:flex;align-items:center;justify-content:space-between;';
                                btn.innerHTML = `<span>🌍 ${fullLbl}</span>`;
                                btn.onclick = () => {
                                    const gObj = { id: 'gps_custom', name: fullLbl, short: g.name, lat: g.latitude, lng: g.longitude, tz };
                                    localStorage.setItem('magaiees_prayer_gps_obj', JSON.stringify(gObj));
                                    localStorage.setItem('magaiees_prayer_city', 'gps_custom');
                                    masterTick();
                                    renderModalBody();
                                };
                                listEl.appendChild(btn);
                            });
                        } catch (_) {}
                    }, 260);
                }
            };
            ov.querySelectorAll('[data-city-id]').forEach(b => {
                b.onclick = () => {
                    localStorage.setItem('magaiees_prayer_city', b.getAttribute('data-city-id'));
                    masterTick();
                    renderModalBody();
                };
            });
        };

        ov.onclick = () => { if (modalLiveTimer) clearInterval(modalLiveTimer); ov.remove(); };
        document.body.appendChild(ov);
        renderModalBody();
        modalLiveTimer = setInterval(() => {
            const cdEl = document.getElementById('mg-pry-live-cd');
            if (!cdEl) { clearInterval(modalLiveTimer); modalLiveTimer = null; return; }
            const sc2 = calcSchedule(new Date(), getActiveCity());
            cdEl.textContent = fmtCountdownHMS(sc2.diffH);
        }, 1000);
    };

    // ── 2. King Fahd Complex Madinah Mushaf Reader (604 Pages — Flip Page-by-Page) ──
    const pageCache = {};
    function toArabicIndic(num) {
        return String(num).replace(/\d/g, d => '٠١٢٣٤٥٦٧٨٩'[d]);
    }

    
    const tajweedPageCache = {};
    let activeAyahAudio = null;

    function parseTajweedMarkup(rawText) {
        if (!rawText) return '';
        let s = String(rawText);
        // api.alquran.cloud quran-tajweed uses nested/flat [code:num[arabic]] or [code[arabic]]
        for (let pass = 0; pass < 4; pass++) {
            const next = s.replace(/\[([a-z])(?::\d+)?\[([^\[\]]+)\]\]/gi, (_, code, inner) => {
                return `<span class="kf-tj-${code.toLowerCase()}">${inner}</span>`;
            });
            if (next === s) break;
            s = next;
        }
        return s.replace(/\[[a-z](?::\d+)?\[/gi, '').replace(/\]/g, '');
    }

    const FONT_FAMILIES = {
        uthmani_kfgqpc: "'KFGQPCUthmanicHafs','Amiri Quran','Amiri',serif",
        tajweed:        "'KFGQPCUthmanicHafs','Amiri Quran','Amiri',serif",
        uthmani_amiri:  "'Amiri Quran','Amiri',serif",
        uthmani_naskh:  "'Scheherazade New','Amiri Quran',serif",
        uthmani_modern: "'Noto Naskh Arabic','Cairo',sans-serif"
    };

    window.openKingFahdMushafModal = function () {
        const old = document.getElementById('king-fahd-mushaf-modal');
        if (old) {
            if (activeAyahAudio) { try { activeAyahAudio.pause(); } catch (_) {} activeAyahAudio = null; }
            old.remove();
            return;
        }

        if (!document.getElementById('kf-mushaf-font-css')) {
            const st = document.createElement('style');
            st.id = 'kf-mushaf-font-css';
            st.textContent = `
                @import url('https://fonts.googleapis.com/css2?family=Amiri+Quran&family=Amiri:wght@400;700&family=Noto+Naskh+Arabic:wght@500;700&family=Scheherazade+New:wght@400;700&display=swap');
                @font-face {
                    font-family: 'KFGQPCUthmanicHafs';
                    src: url('https://cdn.jsdelivr.net/gh/mustafa0x/qpc-fonts@f93bf5f3/mushaf-v2/KFGQPC%20Uthmanic%20Script%20HAFS%20Regular.otf') format('opentype');
                    font-display: swap;
                }
                #kf-continuous-stream {
                    background: radial-gradient(circle at 50% 50%, #fffdf6 0%, #fbf3dc 72%, #f4e5bf 100%);
                    border-right: 6px solid #064e3b;
                    border-left: 6px solid #064e3b;
                    box-shadow: inset 0 0 0 3px #d97706, inset 0 0 32px rgba(180,83,9,0.2);
                    scroll-behavior: auto;
                }
                .kf-page-sheet {
                    padding: 18px 28px 22px;
                    border-bottom: 3px double #b45309;
                    position: relative;
                    text-align: justify;
                    text-align-last: center;
                    direction: rtl;
                    color: #120600;
                    font-family: var(--kf-font-family, 'KFGQPCUthmanicHafs','Amiri Quran',serif) !important;
                    font-size: var(--kf-font-px, 30px) !important;
                    line-height: 2.12 !important;
                }
                .kf-page-sheet .kf-ayah-span,
                .kf-page-sheet .kf-ayah-span span {
                    font-family: inherit !important;
                    font-size: inherit !important;
                    line-height: inherit !important;
                }
                .kf-ayah-span {
                    cursor: pointer;
                    border-radius: 6px;
                    padding: 2px 3px;
                    transition: background 0.16s ease, box-shadow 0.16s ease;
                }
                .kf-ayah-span:hover {
                    background: rgba(251, 191, 36, 0.22);
                }
                .kf-ayah-span.is-selected-ayah {
                    background: rgba(16, 185, 129, 0.22) !important;
                    box-shadow: 0 0 0 2px #059669;
                }
                .kf-ayah-span.is-playing-ayah {
                    background: linear-gradient(180deg, rgba(253, 230, 138, 0.52), rgba(217, 119, 6, 0.22)) !important;
                    box-shadow: 0 0 0 2px #d97706, 0 2px 10px rgba(217, 119, 6, 0.22);
                }
                @keyframes kfSpiritualEq { 0%,100%{transform:scaleY(0.32);opacity:0.55} 50%{transform:scaleY(1);opacity:1} }
                #kf-right-control-panel select, #kf-right-control-panel input[type="number"] {
                    background: #021610 !important; background-color: #021610 !important;
                    border: 1.4px solid rgba(212,175,55,0.72) !important;
                    color: #fef3c7 !important; -webkit-text-fill-color: #fef3c7 !important;
                    border-radius: 9px !important; font-size: 12px !important; font-weight: 900 !important;
                    line-height: 1.25 !important; height: 34px !important;
                    padding: 0 7px !important; min-height: 0 !important; outline: none; box-sizing: border-box !important;
                }
                #kf-right-control-panel select option {
                    background: #021610 !important; color: #fef3c7 !important;
                }
                #kf-right-control-panel button {
                    font-size: 11.5px !important; line-height: 1.15 !important; min-height: 0 !important;
                    letter-spacing: 0 !important; white-space: nowrap !important; box-sizing: border-box !important;
                }
                #kf-right-control-panel button span { font-size: inherit !important; line-height: inherit !important; }
                #kf-right-control-panel select:focus, #kf-right-control-panel input[type="number"]:focus {
                    border-color: #fde047 !important; box-shadow: 0 0 0 2px rgba(253,224,71,0.22) !important;
                }
                #kf-mobile-topbar, #kf-drawer-backdrop, #kf-panel-close-btn { display: none; }
                @media screen and (max-width: 920px) {
                    #king-fahd-mushaf-modal {
                        flex-direction: column !important;
                        width: 100vw !important;
                        max-width: 100vw !important;
                        height: 100dvh !important;
                        overflow: hidden !important;
                    }
                    #kf-mobile-topbar {
                        display: flex !important;
                        align-items: center !important;
                        justify-content: space-between !important;
                        gap: 8px !important;
                        width: 100% !important;
                        min-height: 46px !important;
                        padding: calc(env(safe-area-inset-top, 0px) + 5px) 10px 5px 10px !important;
                        background: linear-gradient(135deg, #03241a 0%, #064e3b 55%, #02150f 100%) !important;
                        border-bottom: 2px solid #d4af37 !important;
                        box-sizing: border-box !important;
                        flex-shrink: 0 !important;
                        z-index: 6 !important;
                    }
                    #kf-mobile-topbar button {
                        height: 33px !important;
                        min-height: 33px !important;
                        padding: 0 11px !important;
                        border-radius: 9px !important;
                        font-family: 'Cairo', 'Tajawal', sans-serif !important;
                        font-size: 12px !important;
                        font-weight: 900 !important;
                        cursor: pointer !important;
                        display: inline-flex !important;
                        align-items: center !important;
                        justify-content: center !important;
                        gap: 5px !important;
                        white-space: nowrap !important;
                    }
                    #kf-continuous-stream {
                        flex: 1 1 auto !important;
                        width: 100% !important;
                        max-width: 100vw !important;
                        height: auto !important;
                        min-height: 0 !important;
                        border-right-width: 3px !important;
                        border-left-width: 3px !important;
                    }
                    .kf-page-sheet {
                        padding: 12px 14px 20px !important;
                        font-size: clamp(20px, 6.2vw, var(--kf-font-px, 28px)) !important;
                        line-height: 2.02 !important;
                    }
                    #kf-right-control-panel {
                        position: fixed !important;
                        top: 0 !important;
                        bottom: 0 !important;
                        right: 0 !important;
                        width: min(86vw, 304px) !important;
                        min-width: 0 !important;
                        max-width: 86vw !important;
                        height: 100dvh !important;
                        z-index: 20 !important;
                        transform: translateX(108%) !important;
                        transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1) !important;
                        visibility: hidden !important;
                        pointer-events: none !important;
                    }
                    #king-fahd-mushaf-modal.kf-panel-open #kf-right-control-panel {
                        transform: translateX(0) !important;
                        visibility: visible !important;
                        pointer-events: auto !important;
                    }
                    #king-fahd-mushaf-modal.kf-panel-open #kf-drawer-backdrop {
                        display: block !important;
                        position: fixed !important;
                        inset: 0 !important;
                        background: rgba(2, 6, 23, 0.68) !important;
                        z-index: 15 !important;
                    }
                    #kf-panel-close-btn {
                        display: inline-flex !important;
                        align-items: center !important;
                        justify-content: center !important;
                    }
                }
                html.mg-dom-enabled #king-fahd-mushaf-modal {
                    flex-direction: column !important;
                    width: 100% !important;
                    max-width: 100% !important;
                    height: 100dvh !important;
                    overflow: hidden !important;
                }
                html.mg-dom-enabled #kf-mobile-topbar {
                    display: flex !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    gap: 8px !important;
                    width: 100% !important;
                    min-height: 46px !important;
                    padding: calc(env(safe-area-inset-top, 0px) + 5px) 10px 5px 10px !important;
                    background: linear-gradient(135deg, #03241a 0%, #064e3b 55%, #02150f 100%) !important;
                    border-bottom: 2px solid #d4af37 !important;
                    box-sizing: border-box !important;
                    flex-shrink: 0 !important;
                    z-index: 6 !important;
                }
                html.mg-dom-enabled #kf-continuous-stream {
                    flex: 1 1 auto !important;
                    width: 100% !important;
                    max-width: 100% !important;
                    height: auto !important;
                    min-height: 0 !important;
                }
                html.mg-dom-enabled #kf-right-control-panel {
                    position: fixed !important;
                    top: 0 !important;
                    bottom: 0 !important;
                    right: 0 !important;
                    width: min(86vw, 310px) !important;
                    min-width: 0 !important;
                    max-width: 86vw !important;
                    height: 100dvh !important;
                    z-index: 20 !important;
                    transform: translateX(108%) !important;
                    transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1) !important;
                    visibility: hidden !important;
                    pointer-events: none !important;
                }
                html.mg-dom-enabled #king-fahd-mushaf-modal.kf-panel-open #kf-right-control-panel {
                    transform: translateX(0) !important;
                    visibility: visible !important;
                    pointer-events: auto !important;
                }
                html.mg-dom-enabled #king-fahd-mushaf-modal.kf-panel-open #kf-drawer-backdrop {
                    display: block !important;
                    position: fixed !important;
                    inset: 0 !important;
                    background: rgba(2, 6, 23, 0.68) !important;
                    z-index: 15 !important;
                }
                html.mg-dom-enabled #kf-panel-close-btn {
                    display: inline-flex !important;
                    align-items: center !important;
                    justify-content: center !important;
                }
                html.light-theme #kf-right-control-panel label,
                html.light-theme #kf-right-control-panel span:not(.kf-tj-g):not(.kf-tj-q):not(.kf-tj-m):not(.kf-tj-n),
                html.light-theme #kf-right-control-panel #kf-spd-lbl,
                html.light-theme #kf-right-control-panel #kf-zoom-val-lbl {
                    color: #fef3c7 !important;
                    -webkit-text-fill-color: #fef3c7 !important;
                }
                html.light-theme #kf-right-control-panel #kf-tajweed-legend,
                html.light-theme #kf-right-control-panel #kf-tajweed-legend span {
                    color: #0f172a !important;
                    -webkit-text-fill-color: #0f172a !important;
                }
                html.light-theme #kf-right-control-panel #kf-tajweed-legend .kf-tj-m {
                    color: #dc2626 !important;
                    -webkit-text-fill-color: #dc2626 !important;
                }
                html.light-theme #kf-right-control-panel #kf-tajweed-legend .kf-tj-n {
                    color: #9333ea !important;
                    -webkit-text-fill-color: #9333ea !important;
                }
                .kf-mihrab-card {
                    position: relative; padding: 12px 11px 11px; border-radius: 20px 20px 12px 12px;
                    background: radial-gradient(circle at 50% 0%, rgba(212,175,55,0.22) 0%, rgba(4,58,42,0.94) 46%, rgba(2,24,17,0.98) 100%);
                    border: 1.6px solid rgba(245,208,97,0.82);
                    box-shadow: inset 0 0 0 2px rgba(254,240,138,0.14), 0 8px 22px rgba(0,0,0,0.55);
                    display: flex; flex-direction: column; gap: 8px;
                }
                .kf-mihrab-card.is-reciting {
                    border-color: #fde047;
                    box-shadow: inset 0 0 0 2px rgba(253,224,71,0.28), 0 0 22px rgba(212,175,55,0.32), 0 8px 22px rgba(0,0,0,0.6);
                }
                .kf-eq-bars { display:inline-flex; align-items:flex-end; gap:2px; height:13px; }
                .kf-eq-bars i { display:block; width:2.5px; height:12px; border-radius:2px; background:#f5d061; transform:scaleY(0.3); transform-origin:bottom; opacity:0.45; }
                .kf-mihrab-card.is-reciting .kf-eq-bars i:nth-child(1) { animation: kfSpiritualEq 0.9s ease-in-out infinite; }
                .kf-mihrab-card.is-reciting .kf-eq-bars i:nth-child(2) { animation: kfSpiritualEq 0.7s ease-in-out 0.2s infinite; }
                .kf-mihrab-card.is-reciting .kf-eq-bars i:nth-child(3) { animation: kfSpiritualEq 1.05s ease-in-out 0.35s infinite; }
                .kf-mihrab-card.is-reciting .kf-eq-bars i:nth-child(4) { animation: kfSpiritualEq 0.8s ease-in-out 0.12s infinite; }
                .kf-ayah-end {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    color: #92400e;
                    font-family: 'Amiri', serif !important;
                    font-weight: 700;
                    margin: 0 4px;
                    padding: 0 6px;
                    background: radial-gradient(circle, #fef3c7 45%, #fde68a 80%, #d97706 100%);
                    border: 1.4px solid #b45309;
                    border-radius: 999px;
                    font-size: 0.68em !important;
                    line-height: 1.25 !important;
                    vertical-align: middle;
                }
                .kf-surah-ornament {
                    margin: 10px 0 12px;
                    padding: 7px 22px;
                    border-radius: 14px;
                    background: linear-gradient(90deg, #03281e 0%, #065f46 50%, #03281e 100%);
                    border: 2px solid #d4af37;
                    box-shadow: inset 0 0 0 2px rgba(254,240,138,0.42), 0 3px 10px rgba(6,78,59,0.22);
                    color: #fef3c7;
                    text-align: center;
                    font-family: 'Amiri', 'Cairo', serif !important;
                    font-size: 0.88em !important;
                    line-height: 1.5 !important;
                    font-weight: 700;
                    letter-spacing: 0.4px;
                }
                .kf-page-divider-ribbon {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    padding: 4px 16px;
                    margin-bottom: 10px;
                    border-radius: 999px;
                    background: linear-gradient(90deg, rgba(6,78,59,0.12), rgba(217,119,6,0.18), rgba(6,78,59,0.12));
                    border: 1px solid rgba(180,83,9,0.45);
                    color: #064e3b;
                    font-family: 'Amiri','Cairo',serif !important;
                    font-size: 14px !important;
                    line-height: 1.4 !important;
                    font-weight: 900;
                }
                /* Authentic Dar-Al-Maarifah Color-Coded Tajweed Palette (<tajweed class="..."> + fallback) */
                tajweed.ghunnah, tajweed.idgham_ghunnah, tajweed.idgham_shafawi, .kf-tj-g, .kf-tj-n { color: #059669 !important; font-weight: 700; }
                tajweed.idgham_wo_ghunnah, tajweed.idgham_mutajanisayn, tajweed.idgham_mutaqaribayn { color: #475569 !important; }
                tajweed.qalaqah, .kf-tj-q { color: #0284c7 !important; font-weight: 700; }
                tajweed.madda_necessary, .kf-tj-m { color: #991b1b !important; font-weight: 700; }
                tajweed.madda_obligatory, .kf-tj-o { color: #dc2626 !important; font-weight: 700; }
                tajweed.madda_permissible { color: #ea580c !important; }
                tajweed.madda_normal, .kf-tj-p { color: #b45309 !important; }
                tajweed.ikhafa, tajweed.ikhafa_shafawi, tajweed.iqlab, .kf-tj-i, .kf-tj-f, .kf-tj-c { color: #9333ea !important; font-weight: 700; }
                tajweed.ham_wasl, tajweed.slnt, tajweed.laam_shamsiyah, .kf-tj-h, .kf-tj-s, .kf-tj-l { color: #94a3b8 !important; }
                .kf-page-sheet tajweed { font-family: inherit !important; font-size: inherit !important; line-height: inherit !important; }
                .kf-page-sheet span.end { display: none !important; }
            `;
            document.head.appendChild(st);
        }

        let startPage = Math.min(604, Math.max(1, parseInt(localStorage.getItem('magaiees_mushaf_page') || '1', 10) || 1));
        let highestLoadedPage = startPage - 1;
        let isLoadingNext = false;
        let fontPx = Math.min(64, Math.max(18, parseInt(localStorage.getItem('magaiees_mushaf_fs') || '30', 10) || 30));
        let imgZoomPct = Math.min(220, Math.max(55, parseInt(localStorage.getItem('magaiees_mushaf_img_zoom') || '100', 10) || 100));
        let styleMode = localStorage.getItem('magaiees_mushaf_style') || 'tajweed'; // 'tajweed' | 'uthmani_kfgqpc' | 'uthmani_amiri' | 'uthmani_naskh' | 'uthmani_modern' | 'image'
        if (!FONT_FAMILIES[styleMode] && styleMode !== 'image') styleMode = 'tajweed';
        let reciterId = localStorage.getItem('magaiees_mushaf_reciter') || 'ar.mahermuaiqly';
        if (reciterId === 'sd.awadjabra') { reciterId = 'sd.alzain'; localStorage.setItem('magaiees_mushaf_reciter', reciterId); }
        let autoContinueRecite = localStorage.getItem('magaiees_mushaf_autorecite') !== '0';
        let syncVoiceWithAyahs = true;
        const voiceNaturalRate = 1.0;
        let ayahRepeatMode = parseInt(localStorage.getItem('magaiees_mushaf_repeat') || '1', 10) || 1;
        let selectedAyahGlobal = null;
        let selectedSurahNo = 1;
        let selectedAyahInSurah = 1;
        let selectedSurahTotalAyahs = 7;
        let selectedAyahLabel = 'حدد أي آية ثم اضغط اقرأ للتلاوة المستمرة';

        let autoScrollOn = false;
        let scrollSpeedLvl = Math.min(15, Math.max(1, parseInt(localStorage.getItem('magaiees_mushaf_spd') || '4', 10) || 4));
        let scrollRafId = null;
        let scrollAccum = 0;
        let lastFrameTs = 0;

        const ov = document.createElement('div');
        ov.id = 'king-fahd-mushaf-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483646;background:rgba(2,6,23,0.92);display:flex;flex-direction:row;align-items:stretch;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif;padding:0;margin:0;';

        const surahOptions = SURAH_PAGES.map(s => `<option value="${s[2]}">${s[0]}. سورة ${s[1]} (ص ${s[2]})</option>`).join('');
        const juzOptions = Array.from({ length: 30 }, (_, i) => {
            const p = i === 0 ? 1 : (i * 20 + 2);
            return `<option value="${Math.min(604, p)}">الجزء ${i + 1} (ص ${Math.min(604, p)})</option>`;
        }).join('');

        // RTL flex-direction: row on desktop; column + off-canvas swipe drawer on mobile/tablet!
        ov.innerHTML = `
            <div id="kf-mobile-topbar" onclick="event.stopPropagation()">
                <button type="button" id="kf-mobile-menu-btn" style="background:linear-gradient(135deg,#047857,#065f46);border:1.5px solid #fde047;color:#fef3c7;">☰ أدوات المصحف</button>
                <span id="kf-mobile-title-lbl" style="font-family:'Amiri','Cairo',serif;font-size:15px;font-weight:900;color:#fef08a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">القرآن الكريم • ص ${startPage}</span>
                <button type="button" id="kf-mobile-close-btn" style="background:rgba(127,29,29,0.85);border:1.4px solid #fca5a5;color:#ffffff;">↩️ رجوع</button>
            </div>
            <div id="kf-drawer-backdrop" onclick="event.stopPropagation()"></div>
            <aside id="kf-right-control-panel" onclick="event.stopPropagation()" style="width:282px;min-width:268px;max-width:292px;height:100vh;overflow-y:auto;background:linear-gradient(180deg,#03241a 0%,#042f22 46%,#02150f 100%);border-left:2px solid #d4af37;box-shadow:inset 2px 0 0 rgba(254,240,138,0.16),-8px 0 28px rgba(0,0,0,0.78);padding:13px 12px;box-sizing:border-box;display:flex;flex-direction:column;gap:9px;color:#fef3c7;z-index:2;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;border-bottom:1px solid rgba(212,175,55,0.42);padding-bottom:9px;">
                    <div style="display:flex;align-items:center;gap:7px;">
                        <svg width="24" height="26" viewBox="0 0 24 26" fill="none" style="flex-shrink:0;"><path d="M12 1.5C8.5 5 5 8.5 5 13.5V24.5H19V13.5C19 8.5 15.5 5 12 1.5Z" fill="rgba(212,175,55,0.16)" stroke="#f5d061" stroke-width="1.6"/><circle cx="12" cy="14" r="2.6" fill="#fde047"/></svg>
                        <div>
                            <div style="font-size:15px;font-weight:900;color:#fef08a;font-family:'Amiri','Cairo',serif;line-height:1.15;">القرآن الكريم</div>
                            <div style="font-size:10px;font-weight:800;color:#a7f3d0;">مصحف الملك فهد والتجويد</div>
                        </div>
                    </div>
                    <div style="display:flex;gap:4px;">
                        <button type="button" id="kf-panel-close-btn" title="إخفاء القائمة الجانبية للمصحف" style="height:29px;padding:0 9px;border-radius:8px;background:rgba(127,29,29,0.78);border:1.3px solid #fca5a5;color:#ffffff;font-family:inherit;font-size:11.5px;font-weight:900;cursor:pointer;">✕ إخفاء</button>
                        <button type="button" id="kf-back-step-btn" title="رجوع خطوة واحدة لداخل البرنامج دون الخروج" style="height:29px;padding:0 10px;border-radius:8px;background:linear-gradient(135deg,#065f46,#047857);border:1.3px solid #d4af37;color:#fef3c7;font-family:inherit;font-size:11.5px;font-weight:900;cursor:pointer;">رجوع</button>
                        <button type="button" id="kf-home-dash-btn" title="الانتقال للشاشة الرئيسية للبرنامج" style="width:29px;height:29px;border-radius:8px;background:#032219;border:1.3px solid rgba(212,175,55,0.65);color:#fde047;font-size:12px;cursor:pointer;">⌂</button>
                    </div>
                </div>

                <div>
                    <label style="display:block;font-size:11px;font-weight:900;color:#fde047;margin-bottom:3px;">نوع المصحف والخط (شامل المجوّد والمصور):</label>
                    <select id="kf-style-sel" style="width:100%;height:32px;border-radius:8px;background:#020617;border:1.4px solid #fbbf24;color:#fef08a;font-family:inherit;font-size:11.5px;font-weight:900;padding:0 6px;">
                        <option value="tajweed" ${styleMode === 'tajweed' ? 'selected' : ''}>المصحف المجوّد الملوّن (أحكام التجويد)</option>
                        <option value="uthmani_kfgqpc" ${styleMode === 'uthmani_kfgqpc' ? 'selected' : ''}>📜 خط مصحف الملك فهد العثماني (حفص)</option>
                        <option value="uthmani_amiri" ${styleMode === 'uthmani_amiri' ? 'selected' : ''}>✒️ خط أميري قرآني كلاسيكي</option>
                        <option value="uthmani_naskh" ${styleMode === 'uthmani_naskh' ? 'selected' : ''}>🖋️ خط النسخ القرآني الواضح (شهرزاد)</option>
                        <option value="uthmani_modern" ${styleMode === 'uthmani_modern' ? 'selected' : ''}>📘 خط النسخ الحديث فائق الوضوح</option>
                        <option value="image" ${styleMode === 'image' ? 'selected' : ''}>🖼️ المصحف المصور (صفحات المدينة المنورة)</option>
                    </select>
                </div>

                <div id="kf-tajweed-legend" style="display:${styleMode === 'tajweed' ? 'flex' : 'none'};flex-wrap:wrap;gap:4px;padding:5px 6px;border-radius:8px;background:rgba(255,255,255,0.95);color:#0f172a;font-size:10px;font-weight:900;">
                    <span style="color:#059669;">● غنة/إدغام</span>
                    <span style="color:#0284c7;">● قلقلة</span>
                    <span style="color:#dc2626;">● مد لازم/واجب</span>
                    <span style="color:#d97706;">● مد طبيعي</span>
                    <span style="color:#9333ea;">● إخفاء/إقلاب</span>
                </div>

                <div style="padding:8px 9px;border-radius:11px;background:rgba(3,29,21,0.75);border:1px solid rgba(212,175,55,0.38);">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:5px;">
                        <span style="font-size:11px;font-weight:900;color:#fde68a;">حجم الخط والعرض:</span>
                        <span id="kf-zoom-val-lbl" style="font-size:11.5px;font-weight:900;color:#fde047;font-family:Outfit,sans-serif;">${styleMode === 'image' ? imgZoomPct + '%' : fontPx + 'px'}</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:5px;">
                        <button type="button" id="kf-fs-minus" style="width:34px;height:29px;border-radius:8px;background:#064e3b;border:1px solid rgba(212,175,55,0.6);color:#fef3c7;font-size:12px;font-weight:900;cursor:pointer;">A−</button>
                        <input id="kf-zoom-slider" type="range" min="${styleMode === 'image' ? 55 : 18}" max="${styleMode === 'image' ? 220 : 64}" value="${styleMode === 'image' ? imgZoomPct : fontPx}" style="flex:1;accent-color:#d4af37;cursor:pointer;">
                        <button type="button" id="kf-fs-plus" style="width:34px;height:29px;border-radius:8px;background:#064e3b;border:1px solid rgba(212,175,55,0.6);color:#fef3c7;font-size:12px;font-weight:900;cursor:pointer;">A+</button>
                    </div>
                </div>

                <div style="padding:8px 9px;border-radius:11px;background:rgba(4,54,39,0.55);border:1px solid rgba(212,175,55,0.38);">
                    <button type="button" id="kf-auto-scroll-btn" style="width:100%;height:31px;border-radius:8px;background:linear-gradient(135deg,#065f46,#047857);border:1.3px solid #d4af37;color:#fef3c7;font-family:inherit;font-size:11.5px;font-weight:900;cursor:pointer;margin-bottom:6px;">تشغيل التمرير الهادئ للأعلى</button>
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:5px;">
                        <span style="font-size:11px;font-weight:900;color:#a7f3d0;">سرعة التمرير:</span>
                        <button type="button" id="kf-spd-minus" style="width:28px;height:25px;border-radius:7px;background:#032219;border:1px solid rgba(212,175,55,0.55);color:#fef3c7;font-weight:900;cursor:pointer;">−</button>
                        <span id="kf-spd-lbl" style="font-size:12px;font-weight:900;color:#fde047;font-family:Outfit,sans-serif;">${scrollSpeedLvl}</span>
                        <button type="button" id="kf-spd-plus" style="width:28px;height:25px;border-radius:7px;background:#032219;border:1px solid rgba(212,175,55,0.55);color:#fef3c7;font-weight:900;cursor:pointer;">+</button>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr;gap:6px;">
                    <div>
                        <label style="display:block;font-size:10.5px;font-weight:900;color:#a7f3d0;margin-bottom:2px;">السورة:</label>
                        <select id="kf-surah-sel" style="width:100%;height:30px;border-radius:7px;background:#020617;border:1.3px solid #34d399;color:#fef08a;font-family:inherit;font-size:11.5px;font-weight:900;padding:0 5px;">${surahOptions}</select>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 78px;gap:5px;">
                        <div>
                            <label style="display:block;font-size:10.5px;font-weight:900;color:#93c5fd;margin-bottom:2px;">الجزء:</label>
                            <select id="kf-juz-sel" style="width:100%;height:30px;border-radius:7px;background:#020617;border:1.3px solid #38bdf8;color:#fff;font-family:inherit;font-size:11px;font-weight:900;padding:0 4px;">${juzOptions}</select>
                        </div>
                        <div>
                            <label style="display:block;font-size:10.5px;font-weight:900;color:#fde047;margin-bottom:2px;">الصفحة:</label>
                            <input id="kf-page-inp" type="number" min="1" max="604" value="${startPage}" style="width:100%;height:30px;border-radius:7px;background:#020617;border:1.3px solid #fbbf24;color:#fde047;font-family:Outfit,sans-serif;font-size:12.5px;font-weight:900;text-align:center;box-sizing:border-box;">
                        </div>
                    </div>
                </div>

                <div id="kf-mihrab-recite-card" class="kf-mihrab-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(245,208,97,0.28);padding-bottom:6px;">
                        <span style="display:inline-flex;align-items:center;gap:6px;font-family:'Amiri','Cairo',serif;font-size:14px;font-weight:900;color:#fef08a;">
                            <svg width="14" height="16" viewBox="0 0 16 18" fill="none"><path d="M8 1C5.2 3.6 2.5 6.4 2.5 10.2V17H13.5V10.2C13.5 6.4 10.8 3.6 8 1Z" stroke="#f5d061" stroke-width="1.5" fill="rgba(245,208,97,0.18)"/></svg>
                            <span>محراب التلاوة والترتيل</span>
                        </span>
                        <span class="kf-eq-bars" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                    </div>
                    <div>
                        <label style="display:block;font-size:10.5px;font-weight:800;color:#d1fae5;margin-bottom:3px;">القارئ المرتل:</label>
                        <select id="kf-reciter-sel" style="width:100%;height:32px;font-family:inherit;font-size:11.5px;font-weight:900;padding:0 7px;">
                            <option value="ar.mahermuaiqly" ${reciterId === 'ar.mahermuaiqly' ? 'selected' : ''}>الشيخ ماهر المعيقلي — مرتبط بالآيات</option>
                            <option value="ar.abdulbasitmurattal" ${reciterId === 'ar.abdulbasitmurattal' ? 'selected' : ''}>الشيخ عبد الباسط (مرتل) — مرتبط بالآيات</option>
                            <option value="ar.abdulsamad" ${reciterId === 'ar.abdulsamad' ? 'selected' : ''}>الشيخ عبد الباسط (مجوّد) — مرتبط بالآيات</option>
                            <option value="ar.husary" ${reciterId === 'ar.husary' ? 'selected' : ''}>الشيخ محمود خليل الحصري (مرتل) — مرتبط بالآيات</option>
                            <option value="ar.husarymujawwad" ${reciterId === 'ar.husarymujawwad' ? 'selected' : ''}>الشيخ محمود خليل الحصري (مجوّد) — مرتبط بالآيات</option>
                            <option value="ar.minshawimujawwad" ${reciterId === 'ar.minshawimujawwad' ? 'selected' : ''}>الشيخ محمد صديق المنشاوي (مجوّد) — مرتبط بالآيات</option>
                            <option value="sd.alzain" ${reciterId === 'sd.alzain' ? 'selected' : ''}>الشيخ الزين محمد أحمد — مرتبط بالآيات</option>
                            <option value="ar.alafasy" ${reciterId === 'ar.alafasy' ? 'selected' : ''}>الشيخ مشاري راشد العفاسي — مرتبط بالآيات</option>
                            <option value="ar.abdurrahmaansudais" ${reciterId === 'ar.abdurrahmaansudais' ? 'selected' : ''}>الشيخ عبد الرحمن السديس — مرتبط بالآيات</option>
                            <option value="sd.noreen" ${reciterId === 'sd.noreen' ? 'selected' : ''}>الشيخ نورين محمد صديق — تلاوة متصلة</option>
                            <option value="sd.ahmedtaher" ${reciterId === 'sd.ahmedtaher' ? 'selected' : ''}>الشيخ أحمد محمد طاهر — تلاوة متصلة</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:10.5px;font-weight:800;color:#d1fae5;margin-bottom:3px;">نظام التكرار:</label>
                        <select id="kf-repeat-sel" style="width:100%;font-family:inherit;font-weight:800;">
                            <option value="1" ${ayahRepeatMode === 1 ? 'selected' : ''}>تلاوة متصلة بدون تكرار</option>
                            <option value="2" ${ayahRepeatMode === 2 ? 'selected' : ''}>تكرار الآية مرتين ثم متابعة</option>
                            <option value="3" ${ayahRepeatMode === 3 ? 'selected' : ''}>تكرار الآية ٣ مرات ثم متابعة</option>
                            <option value="5" ${ayahRepeatMode === 5 ? 'selected' : ''}>تكرار الآية ٥ مرات ثم متابعة</option>
                            <option value="999" ${ayahRepeatMode === 999 ? 'selected' : ''}>تكرار الآية المحددة باستمرار</option>
                        </select>
                    </div>
                    <div id="kf-sel-ayah-info" style="padding:4px 7px;border-radius:8px;background:rgba(254,243,199,0.08);border:1px solid rgba(245,208,97,0.32);font-family:'Amiri','Cairo',serif;font-size:11.5px !important;font-weight:700;color:#fef08a;text-align:center;min-height:18px;line-height:1.35;">${selectedAyahLabel}</div>
                    <div style="display:flex;gap:6px;">
                        <button type="button" id="kf-play-ayah-btn" style="flex:1;height:32px !important;padding:0 6px !important;border-radius:9px;background:linear-gradient(135deg,#065f46 0%,#047857 55%,#064e3b 100%);border:1.4px solid #f5d061;box-shadow:inset 0 1px 0 rgba(255,255,255,0.22),0 3px 8px rgba(0,0,0,0.38);color:#fef3c7 !important;font-family:inherit;font-size:10.5px !important;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:4px;"><span>۞</span><span>بدء التلاوة المتصلة</span></button>
                        <button type="button" id="kf-stop-ayah-btn" title="إيقاف التلاوة" style="padding:0 9px !important;height:32px !important;border-radius:9px;background:rgba(69,10,10,0.72);border:1.3px solid rgba(252,165,165,0.55);color:#fecaca !important;font-family:inherit;font-size:10.5px !important;font-weight:900;cursor:pointer;">إيقاف</button>
                    </div>
                    <label style="display:flex;align-items:center;justify-content:center;gap:6px;padding-top:2px;font-size:10.5px;font-weight:800;color:#a7f3d0;cursor:pointer;">
                        <input type="checkbox" id="kf-autorecite-chk" ${autoContinueRecite ? 'checked' : ''} style="accent-color:#d4af37;width:14px;height:14px;cursor:pointer;">
                        <span>مواصلة التلاوة تلقائياً للآيات التالية</span>
                    </label>
                </div>
            </aside>

            <main id="kf-continuous-stream" onclick="event.stopPropagation()" style="flex:1;max-width:960px;height:100vh;overflow-y:auto;overflow-x:auto;margin:0;padding:0;box-sizing:border-box;"><div id="kf-gpu-track" style="will-change:transform;transform:translate3d(0,0,0);backface-visibility:hidden;"></div></main>
        `;

        document.body.appendChild(ov);

        const streamEl = ov.querySelector('#kf-continuous-stream');
        const gpuTrackEl = ov.querySelector('#kf-gpu-track');
        const pageInp = ov.querySelector('#kf-page-inp');
        const surahSel = ov.querySelector('#kf-surah-sel');
        const juzSel = ov.querySelector('#kf-juz-sel');
        const styleSel = ov.querySelector('#kf-style-sel');
        const zoomSlider = ov.querySelector('#kf-zoom-slider');
        const zoomLbl = ov.querySelector('#kf-zoom-val-lbl');
        const legendEl = ov.querySelector('#kf-tajweed-legend');
        const ayahInfoEl = ov.querySelector('#kf-sel-ayah-info');

        function applyVisualStyleVars() {
            const fam = FONT_FAMILIES[styleMode] || FONT_FAMILIES.uthmani_kfgqpc;
            streamEl.style.setProperty('--kf-font-family', fam);
            streamEl.style.setProperty('--kf-font-px', fontPx + 'px');
            streamEl.querySelectorAll('.kf-mushaf-img').forEach(img => {
                img.style.width = imgZoomPct + '%';
                img.style.maxWidth = 'none';
            });
            legendEl.style.display = styleMode === 'tajweed' ? 'flex' : 'none';
            if (styleMode === 'image') {
                zoomSlider.min = '55'; zoomSlider.max = '220'; zoomSlider.value = String(imgZoomPct);
                zoomLbl.textContent = imgZoomPct + '%';
            } else {
                zoomSlider.min = '18'; zoomSlider.max = '64'; zoomSlider.value = String(fontPx);
                zoomLbl.textContent = fontPx + 'px';
            }
        }
        applyVisualStyleVars();

        function findSurahForPage(pNum) {
            let m = SURAH_PAGES[0];
            for (let i = 0; i < SURAH_PAGES.length; i++) {
                if (SURAH_PAGES[i][2] <= pNum) m = SURAH_PAGES[i];
            }
            return m;
        }

        function syncSidebarToPage(pNum) {
            localStorage.setItem('magaiees_mushaf_page', String(pNum));
            if (document.activeElement !== pageInp) pageInp.value = pNum;
            const ms = findSurahForPage(pNum);
            surahSel.value = String(ms[2]);
        }

        // Studio Continuous Surah Streams WITH Exact Millisecond Ayah & Page Timing (MP3Quran v3 — 100% Natural Unaccelerated Voice + Live Ayah Sync!)
        const TIMED_SURAH_READS = {
            'ar.mahermuaiqly':       { read: 133, base: 'https://cdn.mp3quran.net/audio/maher-muaiqly/r3/' },
            'sd.alzain':             { read: 13,  base: 'https://cdn.mp3quran.net/audio/zain-ahmad/r1/' },
            'ar.abdurrahmaansudais': { read: 54,  base: 'https://cdn.mp3quran.net/audio/abdulrahman-sudais/r1/' },
            'ar.alafasy':            { read: 123, base: 'https://cdn.mp3quran.net/audio/mishary-alafasy/r1/' },
            'ar.husary':             { read: 118, base: 'https://cdn.mp3quran.net/audio/mahmoud-husary/r1/' }
        };
        // Un-segmented Sudanese Surah Streams (Play at 100% Natural Voice Independently while user controls Mushaf scroll manually!)
        const SURAH_STREAM_SERVERS = {
            'sd.noreen':     'https://server16.mp3quran.net/nourin_siddig/Rewayat-Aldori-A-n-Abi-Amr/',
            'sd.ahmedtaher': 'https://archive.org/download/64---kb---alsodany--ahmad--mohammad---taher--mp3--full--mushaf--quran--106----/'
        };
        const timingCache = {};
        let curRepeatPlayed = 0;

        function setReciteGlow(on) {
            const mc = ov.querySelector('#kf-mihrab-recite-card');
            if (mc) mc.classList.toggle('is-reciting', !!on);
        }
        function applyNaturalAudioRate(aud) {
            if (!aud) return;
            setReciteGlow(true);
            aud.addEventListener('pause', () => { if (activeAyahAudio === aud && aud.ended) setReciteGlow(false); });
            try {
                aud.preservesPitch = true;
                aud.mozPreservesPitch = true;
                aud.webkitPreservesPitch = true;
                aud.defaultPlaybackRate = voiceNaturalRate;
                aud.playbackRate = voiceNaturalRate;
            } catch (_) {}
        }

        async function highlightSyncedAyahInMushaf(surahNo, ayahInSurah, optPageNum) {
            if (!syncVoiceWithAyahs) return;
            if (optPageNum && optPageNum > highestLoadedPage && optPageNum <= startPage + 12) {
                while (highestLoadedPage < optPageNum && highestLoadedPage < 604) await appendNextPage();
            }
            if (styleMode === 'image') {
                const targetPage = optPageNum || (SURAH_PAGES.find(x => x[0] === surahNo) || SURAH_PAGES[0])[2];
                const sheet = streamEl.querySelector(`.kf-page-sheet[data-page-num="${targetPage}"]`);
                if (sheet && !autoScrollOn) sheet.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }
            streamEl.querySelectorAll('.kf-ayah-span.is-playing-ayah').forEach(el => el.classList.remove('is-playing-ayah'));
            let sp = streamEl.querySelector(`.kf-ayah-span[data-surah-no="${surahNo}"][data-ayah-in-surah="${ayahInSurah}"]`);
            if (!sp && highestLoadedPage < 604) {
                await appendNextPage();
                sp = streamEl.querySelector(`.kf-ayah-span[data-surah-no="${surahNo}"][data-ayah-in-surah="${ayahInSurah}"]`);
            }
            if (sp) {
                sp.classList.add('is-playing-ayah');
                selectAyahElement(sp, false);
                if (!autoScrollOn) sp.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }

        function selectAyahElement(spanEl, playNow) {
            if (!spanEl) return;
            streamEl.querySelectorAll('.kf-ayah-span.is-selected-ayah').forEach(el => el.classList.remove('is-selected-ayah'));
            spanEl.classList.add('is-selected-ayah');
            selectedAyahGlobal = parseInt(spanEl.getAttribute('data-ayah-global'), 10);
            selectedSurahNo = parseInt(spanEl.getAttribute('data-surah-no') || '1', 10) || 1;
            selectedAyahInSurah = parseInt(spanEl.getAttribute('data-ayah-in-surah') || '1', 10) || 1;
            selectedSurahTotalAyahs = parseInt(spanEl.getAttribute('data-surah-total') || '7', 10) || 7;
            const sName = spanEl.getAttribute('data-surah-name') || '';
            ayahInfoEl.textContent = `✓ محددة: ${sName} — الآية ﴿${toArabicIndic(selectedAyahInSurah)}﴾`;
            if (playNow) { curRepeatPlayed = 0; playAyahByGlobalNumber(selectedAyahGlobal); }
        }

        async function playTimedSurahWithAyahSync(sNo, startAyahInSurah) {
            const cfg = TIMED_SURAH_READS[reciterId];
            if (!cfg) return;
            const cleanSurah = ((sNo - 1) % 114) + 1;
            const padS = String(cleanSurah).padStart(3, '0');
            if (activeAyahAudio) { try { activeAyahAudio.pause(); } catch (_) {} activeAyahAudio = null; }
            const cacheKey = `${cfg.read}_${cleanSurah}`;
            let timings = timingCache[cacheKey];
            if (!timings) {
                try {
                    const res = await fetch(`https://www.mp3quran.net/api/v3/ayat_timing?surah=${cleanSurah}&read=${cfg.read}`).then(r => r.json());
                    if (Array.isArray(res) && res.length) { timings = res; timingCache[cacheKey] = res; }
                } catch (_) {}
            }
            const aud = new Audio(`${cfg.base}${padS}.mp3`);
            applyNaturalAudioRate(aud);
            activeAyahAudio = aud;
            const sMeta = SURAH_PAGES.find(x => x[0] === cleanSurah) || SURAH_PAGES[0];
            let activeTimedAyah = startAyahInSurah || 1;
            let repeatTargetRow = null;
            if (timings && startAyahInSurah > 1) {
                const row = timings.find(t => Number(t.ayah) === Number(startAyahInSurah));
                if (row && row.start_time != null) {
                    repeatTargetRow = row;
                    const seekSec = Math.max(0, Number(row.start_time) / 1000);
                    aud.addEventListener('loadedmetadata', () => { try { aud.currentTime = seekSec; applyNaturalAudioRate(aud); } catch (_) {} }, { once: true });
                }
            } else if (timings) {
                repeatTargetRow = timings.find(t => Number(t.ayah) === 1) || null;
            }
            let lastSyncedAyah = -1;
            aud.ontimeupdate = () => {
                if (activeAyahAudio !== aud || !timings) return;
                const ms = aud.currentTime * 1000;
                if (repeatTargetRow && (ayahRepeatMode === 999 || ayahRepeatMode > 1) && ms >= Number(repeatTargetRow.end_time) - 45) {
                    curRepeatPlayed++;
                    if (ayahRepeatMode === 999 || curRepeatPlayed < ayahRepeatMode) {
                        aud.currentTime = Math.max(0, Number(repeatTargetRow.start_time) / 1000);
                        return;
                    }
                    curRepeatPlayed = 0;
                    if (!autoContinueRecite) { aud.pause(); return; }
                    const nxt = timings.find(t => Number(t.ayah) === Number(repeatTargetRow.ayah) + 1);
                    repeatTargetRow = nxt || null;
                }
                for (let i = 0; i < timings.length; i++) {
                    const t = timings[i];
                    const ay = Number(t.ayah);
                    if (ay > 0 && ms >= Number(t.start_time) && ms < Number(t.end_time)) {
                        if (ay !== lastSyncedAyah) {
                            lastSyncedAyah = ay;
                            activeTimedAyah = ay;
                            const pgMatch = typeof t.page === 'string' ? t.page.match(/(\d+)\.svg/) : null;
                            const pgNo = pgMatch ? parseInt(pgMatch[1], 10) : null;
                            ayahInfoEl.textContent = `🔗 متزامن طبيعياً: سورة ${sMeta[1]} — الآية ﴿${toArabicIndic(ay)}﴾`;
                            highlightSyncedAyahInMushaf(cleanSurah, ay, pgNo);
                        }
                        break;
                    }
                }
            };
            aud.onplay = () => applyNaturalAudioRate(aud);
            aud.onended = async () => {
                if (!document.getElementById('king-fahd-mushaf-modal') || activeAyahAudio !== aud) return;
                if (autoContinueRecite) {
                    const nextS = cleanSurah >= 114 ? 1 : (cleanSurah + 1);
                    const nextMeta = SURAH_PAGES.find(x => x[0] === nextS);
                    if (syncVoiceWithAyahs && nextMeta && nextMeta[2] > highestLoadedPage) await resetStreamAtPage(nextMeta[2]);
                    playTimedSurahWithAyahSync(nextS, 1);
                }
            };
            aud.play().catch(() => {});
        }

        function playSurahContinuousStream(sNo) {
            const base = SURAH_STREAM_SERVERS[reciterId];
            if (!base) return;
            const cleanSurah = ((sNo - 1) % 114) + 1;
            const padS = String(cleanSurah).padStart(3, '0');
            if (activeAyahAudio) { try { activeAyahAudio.pause(); } catch (_) {} activeAyahAudio = null; }
            const aud = new Audio(`${base}${padS}.mp3`);
            applyNaturalAudioRate(aud);
            activeAyahAudio = aud;
            const sMeta = SURAH_PAGES.find(x => x[0] === cleanSurah) || SURAH_PAGES[0];
            ayahInfoEl.textContent = `🔓 تلاوة طبيعية مستقلة: سورة ${sMeta[1]} (اضبط سرعة الآيات ⚡ يدوياً)`;
            aud.onplay = () => applyNaturalAudioRate(aud);
            aud.onended = () => {
                if (!document.getElementById('king-fahd-mushaf-modal') || activeAyahAudio !== aud) return;
                if (ayahRepeatMode === 999) { playSurahContinuousStream(cleanSurah); return; }
                if (autoContinueRecite) {
                    const nextS = cleanSurah >= 114 ? 1 : (cleanSurah + 1);
                    playSurahContinuousStream(nextS);
                }
            };
            aud.play().catch(() => {});
        }

        function playAyahByGlobalNumber(gNum, isRepeatPass) {
            if (!gNum || gNum < 1) gNum = 1;
            if (gNum > 6236) gNum = 1;
            if (!isRepeatPass) curRepeatPlayed = 0;
            if (activeAyahAudio) { try { activeAyahAudio.pause(); } catch (_) {} activeAyahAudio = null; }
            if (TIMED_SURAH_READS[reciterId]) {
                playTimedSurahWithAyahSync(selectedSurahNo || 1, selectedAyahInSurah || 1);
                return;
            }
            if (SURAH_STREAM_SERVERS[reciterId]) {
                streamEl.querySelectorAll('.kf-ayah-span.is-playing-ayah').forEach(el => el.classList.remove('is-playing-ayah'));
                playSurahContinuousStream(selectedSurahNo || 1);
                return;
            }
            streamEl.querySelectorAll('.kf-ayah-span.is-playing-ayah').forEach(el => el.classList.remove('is-playing-ayah'));
            const targetSpan = streamEl.querySelector(`.kf-ayah-span[data-ayah-global="${gNum}"]`);
            if (targetSpan) {
                if (syncVoiceWithAyahs) targetSpan.classList.add('is-playing-ayah');
                selectAyahElement(targetSpan, false);
                if (syncVoiceWithAyahs && !autoScrollOn) targetSpan.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            let audioUrl = '';
            if (reciterId === 'ar.abdulbasitmurattal') {
                const padS = String(selectedSurahNo || 1).padStart(3, '0');
                const padA = String(selectedAyahInSurah || 1).padStart(3, '0');
                audioUrl = `https://everyayah.com/data/Abdul_Basit_Murattal_192kbps/${padS}${padA}.mp3`;
            } else {
                const bitrates = { 'ar.husarymujawwad': 128, 'ar.abdulsamad': 64, 'ar.minshawimujawwad': 64 };
                const br = bitrates[reciterId] || 128;
                audioUrl = `https://cdn.islamic.network/quran/audio/${br}/${reciterId}/${gNum}.mp3`;
            }
            const aud = new Audio(audioUrl);
            applyNaturalAudioRate(aud);
            activeAyahAudio = aud;
            aud.onplay = () => applyNaturalAudioRate(aud);
            aud.onended = async () => {
                if (!document.getElementById('king-fahd-mushaf-modal') || activeAyahAudio !== aud) return;
                curRepeatPlayed++;
                if (ayahRepeatMode === 999 || curRepeatPlayed < ayahRepeatMode) {
                    setTimeout(() => { if (activeAyahAudio === aud) playAyahByGlobalNumber(gNum, true); }, 260);
                    return;
                }
                if (targetSpan) targetSpan.classList.remove('is-playing-ayah');
                if (autoContinueRecite) {
                    const nextG = gNum >= 6236 ? 1 : (gNum + 1);
                    if (syncVoiceWithAyahs) {
                        if (nextG === 1) await resetStreamAtPage(1);
                        else if (!streamEl.querySelector(`.kf-ayah-span[data-ayah-global="${nextG}"]`) && highestLoadedPage < 604) {
                            await appendNextPage();
                        }
                    }
                    setTimeout(() => { if (document.getElementById('king-fahd-mushaf-modal')) playAyahByGlobalNumber(nextG, false); }, 260);
                }
            };
            aud.onerror = () => {
                const aud2 = new Audio(`https://cdn.islamic.network/quran/audio/64/${reciterId}/${gNum}.mp3`);
                applyNaturalAudioRate(aud2);
                activeAyahAudio = aud2;
                aud2.onended = aud.onended;
                aud2.play().catch(() => {});
            };
            aud.play().catch(() => {});
        }

        async function fetchPageAyahs(pNum, wantTajweed) {
            const cacheObj = wantTajweed ? tajweedPageCache : pageCache;
            if (cacheObj[pNum]) return cacheObj[pNum];
            try {
                const [rBase, rTj] = await Promise.all([
                    fetch(`https://api.alquran.cloud/v1/page/${pNum}/quran-uthmani`).then(r => r.json()),
                    wantTajweed ? fetch(`https://api.quran.com/api/v4/quran/verses/uthmani_tajweed?page_number=${pNum}`).then(r => r.json()).catch(() => null) : Promise.resolve(null)
                ]);
                if (rBase && rBase.data && Array.isArray(rBase.data.ayahs)) {
                    const baseAyahs = rBase.data.ayahs;
                    if (wantTajweed && rTj && Array.isArray(rTj.verses)) {
                        const tjMap = {};
                        rTj.verses.forEach(v => { if (v && v.verse_key && v.text_uthmani_tajweed) tjMap[v.verse_key] = v.text_uthmani_tajweed; });
                        const merged = baseAyahs.map(a => {
                            const vk = `${a.surah?.number}:${a.numberInSurah}`;
                            return Object.assign({}, a, { tjHtml: tjMap[vk] || null });
                        });
                        cacheObj[pNum] = merged;
                        return merged;
                    }
                    cacheObj[pNum] = baseAyahs;
                    return baseAyahs;
                }
            } catch (_) {}
            return null;
        }

        async function appendNextPage() {
            if (isLoadingNext || highestLoadedPage >= 604) return;
            isLoadingNext = true;
            const pNum = highestLoadedPage + 1;
            highestLoadedPage = pNum;

            const sheet = document.createElement('section');
            sheet.className = 'kf-page-sheet';
            sheet.setAttribute('data-page-num', String(pNum));

            const ms = findSurahForPage(pNum);
            const estJuz = Math.min(30, Math.max(1, Math.ceil((pNum - 1) / 20) || 1));

            if (styleMode === 'image') {
                const pad3 = String(pNum).padStart(3, '0');
                sheet.innerHTML = `<div class="kf-page-divider-ribbon"><span>الجزء ${toArabicIndic(estJuz)}</span><span>۞ صفحة ${toArabicIndic(pNum)} من ٦٠٤ ۞</span><span>سورة ${ms[1]}</span></div>`
                    + `<div style="text-align:center;overflow-x:auto;"><img class="kf-mushaf-img" src="https://cdn.jsdelivr.net/gh/GovarJabbar/Quran-PNG@master/${pad3}.png" alt="صفحة ${pNum}" style="width:${imgZoomPct}%;max-width:none;height:auto;display:inline-block;filter:contrast(1.08);"></div>`;
                gpuTrackEl.appendChild(sheet);
                isLoadingNext = false;
                return;
            }

            sheet.innerHTML = `<div style="text-align:center;padding:18px;color:#065f46;font-family:Cairo,sans-serif;font-size:14px;font-weight:900;">⏳ جاري تحميل صفحة ${toArabicIndic(pNum)}...</div>`;
            gpuTrackEl.appendChild(sheet);

            const wantTj = styleMode === 'tajweed';
            const ayahs = await fetchPageAyahs(pNum, wantTj);
            if (!ayahs || !ayahs.length) {
                const pad3 = String(pNum).padStart(3, '0');
                sheet.innerHTML = `<div class="kf-page-divider-ribbon"><span>الجزء ${toArabicIndic(estJuz)}</span><span>۞ صفحة ${toArabicIndic(pNum)} ۞</span><span>سورة ${ms[1]}</span></div>`
                    + `<div style="text-align:center;"><img class="kf-mushaf-img" src="https://cdn.jsdelivr.net/gh/GovarJabbar/Quran-PNG@master/${pad3}.png" style="width:${imgZoomPct}%;max-width:none;height:auto;"></div>`;
                isLoadingNext = false;
                return;
            }

            const juzNo = ayahs[0].juz || estJuz;
            const sTitle = ayahs[0].surah?.name || ('سورة ' + ms[1]);
            let html = `<div class="kf-page-divider-ribbon"><span>الجزء ${toArabicIndic(juzNo)}</span><span>۞ صفحة ${toArabicIndic(pNum)} من ٦٠٤ ۞</span><span>${sTitle}</span></div>`;
            let lastSurahNo = null;

            ayahs.forEach(a => {
                const sNo = a.surah?.number;
                if (sNo !== lastSurahNo) {
                    lastSurahNo = sNo;
                    if (a.numberInSurah === 1) {
                        html += `<div class="kf-surah-ornament">۞ ${a.surah?.name || ''} ۞</div>`;
                        if (sNo !== 1 && sNo !== 9) {
                            html += `<div style="text-align:center;color:#064e3b;font-weight:700;margin-bottom:6px;">بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ</div>`;
                        }
                    }
                }
                let renderedTxt = '';
                if (wantTj && a.tjHtml) {
                    renderedTxt = a.tjHtml.replace(/<span class=["']?end["']?>[\s\S]*?<\/span>/gi, '');
                } else {
                    let rawTxt = a.text || '';
                    if (a.numberInSurah === 1 && sNo !== 1 && sNo !== 9) {
                        rawTxt = rawTxt.replace(/^بِسْمِ\s*\[[^\]]+\]?\s*ٱللَّهِ[\s\S]{0,65}?ٱلرَّحِيمِ\s*/, '').replace(/^بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ\s*/, '');
                    }
                    renderedTxt = wantTj ? parseTajweedMarkup(rawTxt) : rawTxt;
                }
                const totInS = a.surah?.numberOfAyahs || 7;
                html += `<span class="kf-ayah-span" data-ayah-global="${a.number}" data-surah-no="${sNo || 1}" data-surah-total="${totInS}" data-surah-name="${a.surah?.name || ''}" data-ayah-in-surah="${a.numberInSurah}" title="اضغط لتحديد الآية، أو انقر مرتين / اضغط Enter لقراءتها مستمرة">${renderedTxt}<span class="kf-ayah-end">﴿${toArabicIndic(a.numberInSurah)}﴾</span></span> `;
            });

            sheet.innerHTML = html;
            sheet.querySelectorAll('.kf-ayah-span').forEach(sp => {
                sp.onclick = () => selectAyahElement(sp, false);
                sp.ondblclick = () => selectAyahElement(sp, true);
            });
            if (!selectedAyahGlobal) {
                const firstSp = sheet.querySelector('.kf-ayah-span');
                if (firstSp) selectAyahElement(firstSp, false);
            }
            isLoadingNext = false;
        }

        let gpuOffsetPx = 0;
        let lastPreloadCheckTs = 0;

        function commitGpuOffsetToNativeScroll() {
            if (gpuOffsetPx !== 0) {
                const add = Math.round(gpuOffsetPx);
                gpuOffsetPx = 0;
                gpuTrackEl.style.transform = 'translate3d(0,0,0)';
                streamEl.scrollTop += add;
            }
        }

        async function resetStreamAtPage(pNum) {
            commitGpuOffsetToNativeScroll();
            startPage = Math.min(604, Math.max(1, pNum));
            highestLoadedPage = startPage - 1;
            isLoadingNext = false;
            selectedAyahGlobal = null;
            gpuTrackEl.innerHTML = '';
            streamEl.scrollTop = 0;
            syncSidebarToPage(startPage);
            await appendNextPage();
            if (highestLoadedPage < 604) await appendNextPage();
        }

        function checkTrackVisibleAndPreload() {
            const effScrollY = streamEl.scrollTop + gpuOffsetPx;
            if (effScrollY + streamEl.clientHeight >= gpuTrackEl.offsetHeight - 900 && highestLoadedPage < 604) {
                appendNextPage();
            }
            const sheets = gpuTrackEl.querySelectorAll('.kf-page-sheet');
            const midY = effScrollY + 140;
            for (let i = sheets.length - 1; i >= 0; i--) {
                if (sheets[i].offsetTop <= midY) {
                    const p = parseInt(sheets[i].getAttribute('data-page-num'), 10);
                    if (p) syncSidebarToPage(p);
                    break;
                }
            }
        }

        let manualScrollTimer = null;
        streamEl.addEventListener('scroll', () => {
            if (autoScrollOn) return;
            if (manualScrollTimer) return;
            manualScrollTimer = setTimeout(() => {
                manualScrollTimer = null;
                checkTrackVisibleAndPreload();
            }, 180);
        }, { passive: true });

        // Allow smooth mouse wheel adjustment even while GPU auto-scroll is active!
        streamEl.addEventListener('wheel', (e) => {
            if (autoScrollOn) {
                e.preventDefault();
                gpuOffsetPx = Math.max(-streamEl.scrollTop, gpuOffsetPx + e.deltaY * 0.85);
                gpuTrackEl.style.transform = `translate3d(0,${(-gpuOffsetPx).toFixed(2)}px,0)`;
            }
        }, { passive: false });

        function stopAutoScroll() {
            autoScrollOn = false;
            if (scrollRafId) { cancelAnimationFrame(scrollRafId); scrollRafId = null; }
            commitGpuOffsetToNativeScroll();
            checkTrackVisibleAndPreload();
            const b = ov.querySelector('#kf-auto-scroll-btn');
            if (b) { b.textContent = '▶️ تشغيل الصعود التلقائي للأعلى'; b.style.background = '#0284c7'; }
        }
        function stepAutoScroll(ts) {
            if (!autoScrollOn || !document.getElementById('king-fahd-mushaf-modal')) { stopAutoScroll(); return; }
            if (!lastFrameTs) lastFrameTs = ts;
            const dt = Math.min(0.06, (ts - lastFrameTs) / 1000);
            lastFrameTs = ts;
            // 120fps Silky-Smooth Sub-Pixel GPU translate3d (ZERO 1px integer snapping, ZERO layout jitter!)
            const pxPerSec = 9 + scrollSpeedLvl * 7.5;
            gpuOffsetPx += pxPerSec * dt;
            gpuTrackEl.style.transform = `translate3d(0,${(-gpuOffsetPx).toFixed(3)}px,0)`;

            if (ts - lastPreloadCheckTs > 480) {
                lastPreloadCheckTs = ts;
                checkTrackVisibleAndPreload();
                const maxOff = Math.max(0, gpuTrackEl.offsetHeight - streamEl.clientHeight - streamEl.scrollTop);
                if (highestLoadedPage >= 604 && gpuOffsetPx >= maxOff) {
                    stopAutoScroll();
                    return;
                }
            }
            scrollRafId = requestAnimationFrame(stepAutoScroll);
        }

        // Trap Browser Back Button (popstate) so pressing Back closes Mushaf 1 step back INSIDE the ERP screen instead of leaving the program!
        let pushedHistoryState = false;
        try {
            history.pushState({ kfMushafModalOpen: 1 }, '');
            pushedHistoryState = true;
        } catch (_) {}

        const closeMushaf = (fromPopState) => {
            stopAutoScroll();
            if (activeAyahAudio) { try { activeAyahAudio.pause(); } catch (_) {} activeAyahAudio = null; }
            window.removeEventListener('popstate', onPopState);
            document.removeEventListener('keydown', onKey);
            if (ov.parentNode) ov.remove();
            if (pushedHistoryState && !fromPopState) {
                pushedHistoryState = false;
                try { history.back(); } catch (_) {}
            }
        };
        const onPopState = () => {
            pushedHistoryState = false;
            closeMushaf(true);
        };
        window.addEventListener('popstate', onPopState);

        const onKey = (e) => {
            if (!document.getElementById('king-fahd-mushaf-modal')) { document.removeEventListener('keydown', onKey); return; }
            if (e.target && (e.target.tagName === 'INPUT' || e.target.tagName === 'SELECT')) return;
            if (e.key === 'Enter' && selectedAyahGlobal) { e.preventDefault(); playAyahByGlobalNumber(selectedAyahGlobal, false); }
            else if (e.key === ' ') { e.preventDefault(); ov.querySelector('#kf-auto-scroll-btn').click(); }
            else if (e.key === '+' || e.key === '=') { e.preventDefault(); ov.querySelector('#kf-fs-plus').click(); }
            else if (e.key === '-') { e.preventDefault(); ov.querySelector('#kf-fs-minus').click(); }
            else if (e.key === 'Escape' || e.key === 'Backspace') { e.preventDefault(); closeMushaf(false); }
        };
        document.addEventListener('keydown', onKey);

        const toggleKfDrawer = (forceState) => {
            const next = typeof forceState === 'boolean' ? forceState : !ov.classList.contains('kf-panel-open');
            ov.classList.toggle('kf-panel-open', next);
            return next;
        };
        window.__mgToggleKfMushafDrawer = toggleKfDrawer;

        const mobileTitleLbl = ov.querySelector('#kf-mobile-title-lbl');
        const syncKfMobileTitle = (pg) => {
            if (!mobileTitleLbl) return;
            const s = findSurahForPage(pg);
            mobileTitleLbl.textContent = `سورة ${s[1]} • ص ${pg}`;
        };
        syncKfMobileTitle(startPage);

        ov.querySelector('#kf-mobile-menu-btn')?.addEventListener('click', (e) => { e.stopPropagation(); toggleKfDrawer(); });
        ov.querySelector('#kf-mobile-close-btn')?.addEventListener('click', (e) => { e.stopPropagation(); closeMushaf(false); });
        ov.querySelector('#kf-panel-close-btn')?.addEventListener('click', (e) => { e.stopPropagation(); toggleKfDrawer(false); });
        ov.querySelector('#kf-drawer-backdrop')?.addEventListener('click', (e) => { e.stopPropagation(); toggleKfDrawer(false); });

        // Self-contained touch edge-swipe inside Quran modal (works even standalone!)
        let kfTouchStartX = 0, kfTouchStartY = 0, kfTouchEligible = false;
        ov.addEventListener('touchstart', (ev) => {
            if (!ev.touches || ev.touches.length !== 1) return;
            const t = ev.touches[0];
            kfTouchStartX = t.clientX;
            kfTouchStartY = t.clientY;
            const vw = window.innerWidth || 375;
            const isOpen = ov.classList.contains('kf-panel-open');
            kfTouchEligible = isOpen || (kfTouchStartX >= vw - Math.max(46, vw * 0.16));
        }, { passive: true });
        ov.addEventListener('touchend', (ev) => {
            if (!kfTouchEligible || !ev.changedTouches || !ev.changedTouches.length) return;
            kfTouchEligible = false;
            const t = ev.changedTouches[0];
            const dx = t.clientX - kfTouchStartX;
            const dy = t.clientY - kfTouchStartY;
            if (Math.abs(dx) < 34 || Math.abs(dx) < Math.abs(dy) * 1.25) return;
            const isOpen = ov.classList.contains('kf-panel-open');
            if (!isOpen && dx <= -34) toggleKfDrawer(true);
            else if (isOpen && dx >= 34) toggleKfDrawer(false);
        }, { passive: true });

        ov.onclick = () => closeMushaf(false);
        ov.querySelector('#kf-back-step-btn').onclick = () => closeMushaf(false);
        ov.querySelector('#kf-home-dash-btn').onclick = () => {
            pushedHistoryState = false;
            closeMushaf(true);
            if (location.pathname.indexOf('magaiees_unified_dashboard.php') === -1) {
                window.location.href = 'magaiees_unified_dashboard.php';
            }
        };
        ov.querySelector('#kf-repeat-sel').onchange = function () {
            ayahRepeatMode = parseInt(this.value, 10) || 1;
            localStorage.setItem('magaiees_mushaf_repeat', String(ayahRepeatMode));
        };
        styleSel.onchange = function () {
            styleMode = this.value;
            localStorage.setItem('magaiees_mushaf_style', styleMode);
            applyVisualStyleVars();
            resetStreamAtPage(parseInt(pageInp.value, 10) || startPage);
        };
        const stepZoom = (delta) => {
            if (styleMode === 'image') {
                imgZoomPct = Math.min(220, Math.max(55, imgZoomPct + delta * 12));
                localStorage.setItem('magaiees_mushaf_img_zoom', String(imgZoomPct));
            } else {
                fontPx = Math.min(64, Math.max(18, fontPx + delta * 2));
                localStorage.setItem('magaiees_mushaf_fs', String(fontPx));
            }
            applyVisualStyleVars();
        };
        ov.querySelector('#kf-fs-plus').onclick = () => stepZoom(1);
        ov.querySelector('#kf-fs-minus').onclick = () => stepZoom(-1);
        zoomSlider.oninput = function () {
            const v = parseInt(this.value, 10);
            if (styleMode === 'image') { imgZoomPct = v; localStorage.setItem('magaiees_mushaf_img_zoom', String(v)); }
            else { fontPx = v; localStorage.setItem('magaiees_mushaf_fs', String(v)); }
            applyVisualStyleVars();
        };
        ov.querySelector('#kf-auto-scroll-btn').onclick = function () {
            if (autoScrollOn) stopAutoScroll();
            else {
                autoScrollOn = true; lastFrameTs = 0; scrollAccum = 0;
                this.textContent = '⏸️ إيقاف الصعود التلقائي';
                this.style.background = '#b45309';
                scrollRafId = requestAnimationFrame(stepAutoScroll);
            }
        };
        ov.querySelector('#kf-spd-plus').onclick = () => { scrollSpeedLvl = Math.min(15, scrollSpeedLvl + 1); localStorage.setItem('magaiees_mushaf_spd', String(scrollSpeedLvl)); ov.querySelector('#kf-spd-lbl').textContent = '⚡ ' + scrollSpeedLvl; };
        ov.querySelector('#kf-spd-minus').onclick = () => { scrollSpeedLvl = Math.max(1, scrollSpeedLvl - 1); localStorage.setItem('magaiees_mushaf_spd', String(scrollSpeedLvl)); ov.querySelector('#kf-spd-lbl').textContent = '⚡ ' + scrollSpeedLvl; };
        surahSel.onchange = function () { const p = parseInt(this.value, 10) || 1; resetStreamAtPage(p); syncKfMobileTitle(p); toggleKfDrawer(false); };
        juzSel.onchange = function () { const p = parseInt(this.value, 10) || 1; resetStreamAtPage(p); syncKfMobileTitle(p); toggleKfDrawer(false); };
        pageInp.onchange = function () { const p = parseInt(this.value, 10) || 1; resetStreamAtPage(p); syncKfMobileTitle(p); toggleKfDrawer(false); };
        ov.querySelector('#kf-reciter-sel').onchange = function () {
            reciterId = this.value;
            localStorage.setItem('magaiees_mushaf_reciter', reciterId);
            if (activeAyahAudio) playAyahByGlobalNumber(selectedAyahGlobal || 1);
        };
        ov.querySelector('#kf-play-ayah-btn').onclick = () => {
            if (!selectedAyahGlobal) {
                const firstSp = streamEl.querySelector('.kf-ayah-span');
                if (firstSp) selectAyahElement(firstSp, false);
                else {
                    const curPg = parseInt(pageInp.value, 10) || startPage;
                    const ms = findSurahForPage(curPg);
                    selectedSurahNo = ms[0]; selectedAyahInSurah = 1; selectedAyahGlobal = 1;
                }
            }
            playAyahByGlobalNumber(selectedAyahGlobal || 1);
        };
        ov.querySelector('#kf-stop-ayah-btn').onclick = () => {
            if (activeAyahAudio) { try { activeAyahAudio.pause(); activeAyahAudio.currentTime = 0; } catch (_) {} activeAyahAudio = null; }
            setReciteGlow(false);
            streamEl.querySelectorAll('.kf-ayah-span.is-playing-ayah').forEach(el => el.classList.remove('is-playing-ayah'));
        };
        ov.querySelector('#kf-autorecite-chk').onchange = function () {
            autoContinueRecite = this.checked;
            localStorage.setItem('magaiees_mushaf_autorecite', autoContinueRecite ? '1' : '0');
        };

        resetStreamAtPage(startPage);
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => { masterTick(); applyHeaderQuranTickerSpeed(); });
    else { masterTick(); applyHeaderQuranTickerSpeed(); }
    setInterval(masterTick, 1000);
})();
