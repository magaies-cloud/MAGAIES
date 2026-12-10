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
        { id: 'portsudan', name: 'بورتسودان — السودان', short: 'بورتسودان', lat: 19.6158, lng: 37.2164, tz: 2 },
        { id: 'atbara',    name: 'عطبرة — السودان', short: 'عطبرة', lat: 17.7022, lng: 33.9864, tz: 2 },
        { id: 'madani',    name: 'ود مدني — السودان', short: 'مدني', lat: 14.4012, lng: 33.5199, tz: 2 },
        { id: 'elobeid',   name: 'الأبيض — السودان', short: 'الأبيض', lat: 13.1842, lng: 30.2167, tz: 2 },
        { id: 'kassala',   name: 'كسلا — السودان', short: 'كسلا', lat: 15.4510, lng: 36.4000, tz: 2 },
        { id: 'dongola',   name: 'دنقلا — السودان', short: 'دنقلا', lat: 19.1698, lng: 30.4749, tz: 2 },
        { id: 'jeddah',    name: 'جدة — السعودية', short: 'جدة', lat: 21.5433, lng: 39.1728, tz: 3 },
        { id: 'makkah',    name: 'مكة المكرمة — السعودية', short: 'مكة', lat: 21.4225, lng: 39.8262, tz: 3 },
        { id: 'madinah',   name: 'المدينة المنورة — السعودية', short: 'المدينة', lat: 24.4672, lng: 39.6111, tz: 3 },
        { id: 'riyadh',    name: 'الرياض — السعودية', short: 'الرياض', lat: 24.7136, lng: 46.6753, tz: 3 },
        { id: 'cairo',     name: 'القاهرة — مصر', short: 'القاهرة', lat: 30.0444, lng: 31.2357, tz: 2 },
        { id: 'dubai',     name: 'دبي — الإمارات', short: 'دبي', lat: 25.2048, lng: 55.2708, tz: 4 },
        { id: 'doha',      name: 'الدوحة — قطر', short: 'الدوحة', lat: 25.2854, lng: 51.5310, tz: 3 },
        { id: 'istanbul',  name: 'إسطنبول — تركيا', short: 'إسطنبول', lat: 41.0082, lng: 28.9784, tz: 3 },
        { id: 'guangzhou', name: 'قوانغتشو — الصين', short: 'قوانغتشو', lat: 23.1291, lng: 113.2644, tz: 8 },
        { id: 'yiwu',      name: 'إيوو (Yiwu) — الصين', short: 'إيوو', lat: 29.3068, lng: 120.0750, tz: 8 },
        { id: 'london',    name: 'لندن — بريطانيا', short: 'لندن', lat: 51.5074, lng: -0.1278, tz: 0 },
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

        // 2-Second Reverent Spiritual "اللَّهُ أَكْبَرُ" Full-Screen Overlay
        const oldFl = document.getElementById('mg-takbir-2s-overlay');
        if (oldFl) oldFl.remove();
        const fl = document.createElement('div');
        fl.id = 'mg-takbir-2s-overlay';
        fl.style.cssText = 'position:fixed;inset:0;z-index:2147483647;pointer-events:none;display:flex;align-items:center;justify-content:center;background:radial-gradient(circle at 50% 45%,rgba(6,95,70,0.92) 0%,rgba(2,44,34,0.88) 48%,rgba(2,6,23,0.85) 100%);transition:opacity 0.32s ease;opacity:1;direction:rtl;font-family:Amiri,Cairo,Tajawal,serif;';
        fl.innerHTML = '<div style="position:relative;padding:28px 56px;border-radius:999px 999px 28px 28px;border:2.5px solid #fbbf24;box-shadow:0 0 65px rgba(251,191,36,0.6),inset 0 0 38px rgba(16,185,129,0.48);background:linear-gradient(180deg,rgba(4,120,87,0.6),rgba(2,6,23,0.78));text-align:center;">'
            + '<div style="font-size:1.5rem;color:#6ee7b7;letter-spacing:8px;margin-bottom:4px;">۞ 🕌 ۞</div>'
            + '<div style="font-size:clamp(3.5rem,8vw,6.4rem);font-weight:900;color:#fef08a;text-shadow:0 4px 24px rgba(0,0,0,0.95),0 0 42px rgba(251,191,36,0.9),0 0 70px rgba(16,185,129,0.85);line-height:1.15;">﴿ اللَّهُ أَكْبَرُ ﴾</div>'
            + (prayerName ? '<div style="margin-top:10px;font-size:1.25rem;font-weight:900;color:#ffffff;font-family:Cairo,sans-serif;background:rgba(6,95,70,0.92);border:1.5px solid #fde047;padding:4px 20px;border-radius:999px;display:inline-block;">حان الآن موعد أذان ' + prayerName + '</div>' : '')
            + '</div>';
        document.body.appendChild(fl);
        setTimeout(() => { fl.style.opacity = '0'; setTimeout(() => { if (fl.parentNode) fl.remove(); }, 320); }, 2000);

        if (effMode === 'visual_only') return;

        window.stopMagaieesAdhanAudio();
        const speakArabic = (txt, rate) => {
            try {
                if (!window.speechSynthesis) return;
                const utt = new SpeechSynthesisUtterance(txt);
                utt.lang = 'ar-SA';
                utt.rate = rate || 0.76;
                utt.pitch = 0.88;
                utt.volume = 1.0;
                const vcs = window.speechSynthesis.getVoices() || [];
                const arV = vcs.find(v => /^ar/i.test(v.lang));
                if (arV) utt.voice = arV;
                window.speechSynthesis.speak(utt);
            } catch (_) {}
        };

        if (effMode === 'full_adhan') {
            try {
                const aud = new Audio('https://cdn.islamic.network/adhan/makkah.mp3');
                activeAdhanAudio = aud;
                aud.play().catch(() => {
                    speakArabic('اللَّهُ أَكْبَر، اللَّهُ أَكْبَر. اللَّهُ أَكْبَر، اللَّهُ أَكْبَر. أَشْهَدُ أَنْ لَا إِلَهَ إِلَّا اللَّه. أَشْهَدُ أَنَّ مُحَمَّدًا رَسُولُ اللَّه. حَيَّ عَلَى الصَّلَاة. حَيَّ عَلَى الْفَلَاح. اللَّهُ أَكْبَر، اللَّهُ أَكْبَر. لَا إِلَهَ إِلَّا اللَّه.', 0.74);
                });
            } catch (_) {
                speakArabic('اللَّهُ أَكْبَر، اللَّهُ أَكْبَر، حَيَّ عَلَى الصَّلَاة، حَيَّ عَلَى الْفَلَاح، اللَّهُ أَكْبَر، لَا إِلَهَ إِلَّا اللَّه', 0.74);
            }
        } else {
            speakArabic('اللَّهُ أَكْبَر', 0.78);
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
        const lbl = document.getElementById('khartoum-prayer-lbl');
        const rem = document.getElementById('khartoum-prayer-rem');
        const pill = document.getElementById('khartoum-next-prayer-pill');
        const totMin = Math.max(1, Math.ceil(sc.diffH * 60));
        const rH = Math.floor(totMin / 60), rM = totMin % 60;
        const remShort = rH > 0 ? `${rH}:${String(rM).padStart(2, '0')}` : `${rM}د`;
        if (lbl) lbl.textContent = (sc.nextP.shortName || sc.nextP.name) + ' ' + fmtHM(sc.nextP.h);
        if (rem) rem.textContent = '(' + remShort + ')';
        if (pill) pill.title = `الصلاة التالية: ${sc.nextP.shortName || sc.nextP.name} (${fmtHM(sc.nextP.h)}) — المتبقي: ${fmtCountdownHMS(sc.diffH)} — ${c.name}`;
    }

    function applyHeaderQuranTickerSpeed() {
        const tr = document.querySelector('.quran-seamless-track');
        if (!tr) return;
        const paused = localStorage.getItem('magaiees_quran_bar_paused') === '1';
        const dur = Math.max(12, Math.min(120, parseInt(localStorage.getItem('magaiees_quran_bar_dur') || '38', 10) || 38));
        if (paused) {
            tr.style.setProperty('animation', 'none', 'important');
        } else {
            tr.style.setProperty('animation', `quranRoyalContinuousFlow ${dur}s linear 0.2s infinite`, 'important');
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
                    <div style="font-size:13.5px;font-weight:900;color:#fff;">الصلاة التالية: <span style="color:#fde047;">${sc.nextP.shortName || sc.nextP.name}</span> — تبدأ الساعة <span style="color:#fde047;font-family:Outfit,sans-serif;">${fmtHM(sc.nextP.h)}</span></div>
                    <div style="font-size:12.5px;font-weight:900;color:#a7f3d0;">⏳ المتبقي: <span id="mg-pry-live-cd">${fmtCountdownHMS(sc.diffH)}</span></div>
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
                const cur = parseInt(localStorage.getItem('magaiees_quran_bar_dur') || '38', 10) || 38;
                localStorage.setItem('magaiees_quran_bar_dur', String(Math.min(110, cur + 10)));
                localStorage.setItem('magaiees_quran_bar_paused', '0');
                applyHeaderQuranTickerSpeed();
                renderModalBody();
            };
            ov.querySelector('#mg-qbar-faster').onclick = () => {
                const cur = parseInt(localStorage.getItem('magaiees_quran_bar_dur') || '38', 10) || 38;
                localStorage.setItem('magaiees_quran_bar_dur', String(Math.max(14, cur - 8)));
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
            ov.querySelector('#mg-pry-search').oninput = function () {
                const q = this.value.trim().toLowerCase();
                ov.querySelectorAll('[data-city-id]').forEach(b => {
                    b.style.display = (!q || b.getAttribute('data-city-name').toLowerCase().indexOf(q) !== -1) ? 'flex' : 'none';
                });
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

    window.openKingFahdMushafModal = function () {
        const old = document.getElementById('king-fahd-mushaf-modal');
        if (old) { old.remove(); return; }

        if (!document.getElementById('kf-mushaf-font-css')) {
            const st = document.createElement('style');
            st.id = 'kf-mushaf-font-css';
            st.textContent = `
                @import url('https://fonts.googleapis.com/css2?family=Amiri+Quran&family=Amiri:wght@400;700&display=swap');
                @font-face {
                    font-family: 'KFGQPCUthmanicHafs';
                    src: url('https://cdn.jsdelivr.net/gh/mustafa0x/qpc-fonts@f93bf5f3/mushaf-v2/KFGQPC%20Uthmanic%20Script%20HAFS%20Regular.otf') format('opentype');
                    font-display: swap;
                }
                #kf-mushaf-page-frame {
                    background: radial-gradient(circle at 50% 50%, #fffdf5 0%, #fbf3dc 75%, #f5e7c4 100%);
                    border: 8px solid #064e3b;
                    outline: 3px solid #d97706;
                    box-shadow: inset 0 0 0 4px #d97706, inset 0 0 0 8px #065f46, inset 0 0 28px rgba(180,83,9,0.22), 0 18px 50px rgba(0,0,0,0.85);
                    border-radius: 14px;
                    position: relative;
                }
                .kf-ayah-end {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    color: #92400e;
                    font-family: 'Amiri', serif;
                    font-weight: 700;
                    margin: 0 4px;
                    padding: 0 5px;
                    background: radial-gradient(circle, #fef3c7 45%, #fde68a 80%, #d97706 100%);
                    border: 1.4px solid #b45309;
                    border-radius: 999px;
                    font-size: 0.72em;
                    line-height: 1.25;
                    vertical-align: middle;
                }
                .kf-surah-ornament {
                    margin: 10px 0 8px;
                    padding: 6px 18px;
                    border-radius: 10px;
                    background: linear-gradient(90deg, #064e3b 0%, #047857 50%, #064e3b 100%);
                    border: 2px solid #fbbf24;
                    box-shadow: inset 0 0 0 2px rgba(254,240,138,0.45);
                    color: #fef08a;
                    text-align: center;
                    font-family: 'Amiri', 'Cairo', serif;
                    font-size: 1.25rem;
                    font-weight: 700;
                }
            `;
            document.head.appendChild(st);
        }

        let curPage = Math.min(604, Math.max(1, parseInt(localStorage.getItem('magaiees_mushaf_page') || '1', 10) || 1));
        let fontPx = Math.min(56, Math.max(18, parseInt(localStorage.getItem('magaiees_mushaf_fs') || '28', 10) || 28));
        let viewMode = localStorage.getItem('magaiees_mushaf_mode') || 'uthmani'; // 'uthmani' | 'image'
        let autoScrollOn = false;
        let scrollSpeedLvl = Math.min(10, Math.max(1, parseInt(localStorage.getItem('magaiees_mushaf_spd') || '3', 10) || 3));
        let scrollRafId = null;
        let scrollAccum = 0;
        let lastFrameTs = 0;
        let isWideFull = false;

        const ov = document.createElement('div');
        ov.id = 'king-fahd-mushaf-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483646;background:rgba(2,6,23,0.9);display:flex;align-items:center;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif;padding:8px;';

        const surahOptions = SURAH_PAGES.map(s => `<option value="${s[2]}">${s[0]}. سورة ${s[1]} (ص ${s[2]})</option>`).join('');
        const juzOptions = Array.from({ length: 30 }, (_, i) => {
            const p = i === 0 ? 1 : (i * 20 + 2);
            return `<option value="${Math.min(604, p)}">الجزء ${i + 1} (ص ${Math.min(604, p)})</option>`;
        }).join('');

        ov.innerHTML = `<div id="kf-modal-shell" onclick="event.stopPropagation()" style="width:100%;max-width:740px;height:95vh;display:flex;flex-direction:column;gap:7px;transition:max-width 0.2s ease;">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px;padding:8px 12px;border-radius:12px;background:linear-gradient(135deg,#022c22,#064e3b,#0f172a);border:1.8px solid #fbbf24;color:#fff;">
                <div style="display:flex;align-items:center;gap:6px;">
                    <span style="font-size:14.5px;font-weight:900;color:#fde047;">📖 القرآن المجيد — مصحف الملك فهد</span>
                </div>
                <div style="display:flex;align-items:center;gap:4px;flex-wrap:wrap;">
                    <select id="kf-surah-sel" title="انتقال للسورة" style="height:29px;border-radius:7px;background:#020617;border:1.4px solid #34d399;color:#fef08a;font-family:inherit;font-size:11px;font-weight:900;padding:0 5px;">${surahOptions}</select>
                    <select id="kf-juz-sel" title="انتقال للجزء" style="height:29px;border-radius:7px;background:#020617;border:1.4px solid #38bdf8;color:#fff;font-family:inherit;font-size:11px;font-weight:900;padding:0 5px;">${juzOptions}</select>
                    <input id="kf-page-inp" type="number" min="1" max="604" value="${curPage}" title="رقم الصفحة (1 - 604)" style="width:54px;height:29px;border-radius:7px;background:#020617;border:1.4px solid #fbbf24;color:#fde047;font-family:Outfit,sans-serif;font-size:12.5px;font-weight:900;text-align:center;">
                    <button type="button" id="kf-auto-scroll-btn" title="صعود تلقائي للآيات للأعلى أثناء القراءة (مثل القرآن المجيد)" style="height:29px;padding:0 9px;border-radius:7px;background:#0369a1;border:1.4px solid #38bdf8;color:#fff;font-family:inherit;font-size:11px;font-weight:900;cursor:pointer;">▶️ تمرير لأعلى</button>
                    <button type="button" id="kf-spd-minus" title="تبطيء سرعة الصعود" style="width:25px;height:29px;border-radius:7px;background:#1e293b;border:1px solid #38bdf8;color:#7dd3fc;font-weight:900;cursor:pointer;">−</button>
                    <span id="kf-spd-lbl" title="سرعة صعود الآيات (1-10)" style="min-width:26px;text-align:center;font-size:11px;font-weight:900;color:#fde047;">⚡${scrollSpeedLvl}</span>
                    <button type="button" id="kf-spd-plus" title="تسريع صعود الآيات" style="width:25px;height:29px;border-radius:7px;background:#1e293b;border:1px solid #38bdf8;color:#7dd3fc;font-weight:900;cursor:pointer;">+</button>
                    <button type="button" id="kf-mode-btn" title="التبديل بين الرسم العثماني وصورة صفحة مصحف الملك فهد" style="height:29px;padding:0 7px;border-radius:7px;background:#1e293b;border:1.4px solid #fbbf24;color:#fde047;font-family:inherit;font-size:11px;font-weight:900;cursor:pointer;">${viewMode === 'image' ? '📜 خط عثماني' : '🖼️ مصحف مصور'}</button>
                    <button type="button" id="kf-fs-plus" title="تكبير الكتابة" style="height:29px;padding:0 7px;border-radius:7px;background:#065f46;border:1px solid #34d399;color:#fff;font-size:11.5px;font-weight:900;cursor:pointer;">A+</button>
                    <button type="button" id="kf-fs-minus" title="تصغير الكتابة" style="height:29px;padding:0 7px;border-radius:7px;background:#065f46;border:1px solid #34d399;color:#fff;font-size:11.5px;font-weight:900;cursor:pointer;">A−</button>
                    <button type="button" id="kf-wide-btn" title="توسيع ملء الشاشة" style="width:28px;height:29px;border-radius:7px;background:#1e293b;border:1px solid #94a3b8;color:#fff;font-weight:900;cursor:pointer;">⛶</button>
                    <button type="button" id="kf-close-btn" style="width:29px;height:29px;border-radius:7px;background:#7f1d1d;border:1px solid #f87171;color:#fff;font-weight:900;cursor:pointer;">✕</button>
                </div>
            </div>

            <div id="kf-mushaf-page-frame" style="flex:1;min-height:0;display:flex;flex-direction:column;justify-content:space-between;padding:16px 22px;overflow:hidden;">
                <div style="display:flex;align-items:center;justify-content:space-between;border-bottom:1.5px solid rgba(180,83,9,0.4);padding-bottom:5px;font-family:Amiri,Cairo,serif;font-size:14px;font-weight:700;color:#064e3b;">
                    <span id="kf-hdr-juz">الجزء الأول</span>
                    <span style="color:#b45309;">۞ مصحف المدينة النبوية ۞</span>
                    <span id="kf-hdr-surah">سورة الفاتحة</span>
                </div>
                <div id="kf-page-content" style="flex:1;overflow-y:auto;padding:10px 6px;text-align:justify;text-align-last:center;direction:rtl;color:#110700;font-family:'KFGQPCUthmanicHafs','Amiri Quran','Amiri','Traditional Arabic',serif;font-size:${fontPx}px;line-height:2.05;"></div>
                <div style="display:flex;align-items:center;justify-content:space-between;border-top:1.5px solid rgba(180,83,9,0.4);padding-top:6px;">
                    <button type="button" id="kf-prev-page" style="height:32px;padding:0 14px;border-radius:8px;background:linear-gradient(135deg,#064e3b,#047857);border:1.5px solid #d97706;color:#fef08a;font-family:Cairo,sans-serif;font-size:12.5px;font-weight:900;cursor:pointer;">➡ الصفحة السابقة</button>
                    <span id="kf-ftr-page" style="padding:2px 16px;border-radius:999px;background:#fef3c7;border:1.5px solid #b45309;color:#78350f;font-family:Amiri,Outfit,serif;font-size:14px;font-weight:900;">صفحة ١ من ٦٠٤</span>
                    <button type="button" id="kf-next-page" style="height:32px;padding:0 14px;border-radius:8px;background:linear-gradient(135deg,#064e3b,#047857);border:1.5px solid #d97706;color:#fef08a;font-family:Cairo,sans-serif;font-size:12.5px;font-weight:900;cursor:pointer;">الصفحة التالية ⬅</button>
                </div>
            </div>
        </div>`;

        document.body.appendChild(ov);

        const contentEl = ov.querySelector('#kf-page-content');
        const pageInp = ov.querySelector('#kf-page-inp');
        const surahSel = ov.querySelector('#kf-surah-sel');
        const hdrJuz = ov.querySelector('#kf-hdr-juz');
        const hdrSurah = ov.querySelector('#kf-hdr-surah');
        const ftrPage = ov.querySelector('#kf-ftr-page');
        const modeBtn = ov.querySelector('#kf-mode-btn');

        async function loadPage(pNum) {
            curPage = Math.min(604, Math.max(1, pNum));
            localStorage.setItem('magaiees_mushaf_page', String(curPage));
            pageInp.value = curPage;
            ftrPage.textContent = `صفحة ${toArabicIndic(curPage)} من ٦٠٤`;

            let matchedSurah = SURAH_PAGES[0];
            for (let i = 0; i < SURAH_PAGES.length; i++) {
                if (SURAH_PAGES[i][2] <= curPage) matchedSurah = SURAH_PAGES[i];
            }
            hdrSurah.textContent = 'سورة ' + matchedSurah[1];
            hdrJuz.textContent = 'الجزء ' + toArabicIndic(Math.min(30, Math.max(1, Math.ceil((curPage - 1) / 20) || 1)));
            surahSel.value = String(matchedSurah[2]);

            if (viewMode === 'image') {
                const pad3 = String(curPage).padStart(3, '0');
                contentEl.innerHTML = `<div style="display:flex;align-items:center;justify-content:center;height:100%;"><img src="https://cdn.jsdelivr.net/gh/GovarJabbar/Quran-PNG@master/${pad3}.png" alt="صفحة ${curPage}" style="max-width:100%;max-height:100%;object-fit:contain;filter:contrast(1.08);" onerror="this.onerror=null;document.getElementById('kf-mode-btn').click();"></div>`;
                return;
            }

            contentEl.style.fontSize = fontPx + 'px';
            if (!pageCache[curPage]) {
                contentEl.innerHTML = '<div style="text-align:center;padding:40px 0;color:#065f46;font-family:Cairo,sans-serif;font-size:15px;font-weight:900;">⏳ جاري فتح صفحة المصحف الشريف...</div>';
                try {
                    const r = await fetch(`https://api.alquran.cloud/v1/page/${curPage}/quran-uthmani`);
                    const j = await r.json();
                    if (j && j.data && Array.isArray(j.data.ayahs)) pageCache[curPage] = j.data.ayahs;
                } catch (_) {}
            }
            const ayahs = pageCache[curPage];
            if (!ayahs || !ayahs.length) {
                const pad3 = String(curPage).padStart(3, '0');
                contentEl.innerHTML = `<div style="display:flex;align-items:center;justify-content:center;height:100%;"><img src="https://cdn.jsdelivr.net/gh/GovarJabbar/Quran-PNG@master/${pad3}.png" alt="صفحة ${curPage}" style="max-width:100%;max-height:100%;object-fit:contain;"></div>`;
                return;
            }
            hdrJuz.textContent = 'الجزء ' + toArabicIndic(ayahs[0].juz || 1);
            hdrSurah.textContent = ayahs[0].surah?.name || ('سورة ' + matchedSurah[1]);

            let html = '';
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
                let txt = a.text || '';
                if (a.numberInSurah === 1 && sNo !== 1 && sNo !== 9) {
                    txt = txt.replace(/^بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ\s*/, '');
                }
                html += `<span>${txt}</span><span class="kf-ayah-end">﴿${toArabicIndic(a.numberInSurah)}﴾</span> `;
            });
            contentEl.innerHTML = html;
            contentEl.scrollTop = 0;
        }

        function stopAutoScroll() {
            autoScrollOn = false;
            if (scrollRafId) { cancelAnimationFrame(scrollRafId); scrollRafId = null; }
            const b = ov.querySelector('#kf-auto-scroll-btn');
            if (b) { b.textContent = '▶️ تمرير لأعلى'; b.style.background = '#0369a1'; }
        }
        function stepAutoScroll(ts) {
            if (!autoScrollOn || !document.getElementById('king-fahd-mushaf-modal')) { stopAutoScroll(); return; }
            if (!lastFrameTs) lastFrameTs = ts;
            const dt = Math.min(0.1, (ts - lastFrameTs) / 1000);
            lastFrameTs = ts;
            const pxPerSec = 8 + scrollSpeedLvl * 9; // Level 1..10 -> 17..98 px/sec smooth upward reading flow
            scrollAccum += pxPerSec * dt;
            if (scrollAccum >= 1) {
                const move = Math.floor(scrollAccum);
                scrollAccum -= move;
                contentEl.scrollTop += move;
                if (contentEl.scrollTop + contentEl.clientHeight >= contentEl.scrollHeight - 2) {
                    if (curPage < 604) {
                        lastFrameTs = 0;
                        loadPage(curPage + 1);
                    } else {
                        stopAutoScroll();
                        return;
                    }
                }
            }
            scrollRafId = requestAnimationFrame(stepAutoScroll);
        }
        const closeMushaf = () => { stopAutoScroll(); ov.remove(); document.removeEventListener('keydown', onKey); };
        const onKey = (e) => {
            if (!document.getElementById('king-fahd-mushaf-modal')) { document.removeEventListener('keydown', onKey); return; }
            if (e.key === 'ArrowLeft') { e.preventDefault(); loadPage(curPage + 1); }
            else if (e.key === 'ArrowRight') { e.preventDefault(); loadPage(curPage - 1); }
            else if (e.key === ' ') { e.preventDefault(); ov.querySelector('#kf-auto-scroll-btn').click(); }
            else if (e.key === 'Escape') closeMushaf();
        };
        document.addEventListener('keydown', onKey);

        ov.onclick = closeMushaf;
        ov.querySelector('#kf-close-btn').onclick = closeMushaf;
        ov.querySelector('#kf-next-page').onclick = () => loadPage(curPage + 1);
        ov.querySelector('#kf-prev-page').onclick = () => loadPage(curPage - 1);
        surahSel.onchange = function () { loadPage(parseInt(this.value, 10) || 1); };
        ov.querySelector('#kf-juz-sel').onchange = function () { loadPage(parseInt(this.value, 10) || 1); };
        pageInp.onchange = function () { loadPage(parseInt(this.value, 10) || 1); };
        ov.querySelector('#kf-auto-scroll-btn').onclick = function () {
            if (autoScrollOn) { stopAutoScroll(); }
            else {
                autoScrollOn = true; lastFrameTs = 0; scrollAccum = 0;
                this.textContent = '⏸️ إيقاف التمرير';
                this.style.background = '#b45309';
                scrollRafId = requestAnimationFrame(stepAutoScroll);
            }
        };
        ov.querySelector('#kf-spd-plus').onclick = () => { scrollSpeedLvl = Math.min(10, scrollSpeedLvl + 1); localStorage.setItem('magaiees_mushaf_spd', String(scrollSpeedLvl)); ov.querySelector('#kf-spd-lbl').textContent = '⚡' + scrollSpeedLvl; };
        ov.querySelector('#kf-spd-minus').onclick = () => { scrollSpeedLvl = Math.max(1, scrollSpeedLvl - 1); localStorage.setItem('magaiees_mushaf_spd', String(scrollSpeedLvl)); ov.querySelector('#kf-spd-lbl').textContent = '⚡' + scrollSpeedLvl; };
        ov.querySelector('#kf-wide-btn').onclick = () => { isWideFull = !isWideFull; ov.querySelector('#kf-modal-shell').style.maxWidth = isWideFull ? '98vw' : '740px'; };
        modeBtn.onclick = function () {
            viewMode = viewMode === 'uthmani' ? 'image' : 'uthmani';
            localStorage.setItem('magaiees_mushaf_mode', viewMode);
            this.textContent = viewMode === 'image' ? '📜 خط عثماني' : '🖼️ مصحف مصور';
            loadPage(curPage);
        };
        ov.querySelector('#kf-fs-plus').onclick = () => { fontPx = Math.min(56, fontPx + 2); localStorage.setItem('magaiees_mushaf_fs', String(fontPx)); contentEl.style.fontSize = fontPx + 'px'; };
        ov.querySelector('#kf-fs-minus').onclick = () => { fontPx = Math.max(18, fontPx - 2); localStorage.setItem('magaiees_mushaf_fs', String(fontPx)); contentEl.style.fontSize = fontPx + 'px'; };

        loadPage(curPage);
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => { masterTick(); applyHeaderQuranTickerSpeed(); });
    else { masterTick(); applyHeaderQuranTickerSpeed(); }
    setInterval(masterTick, 1000);
})();
