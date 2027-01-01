/* ═══════════════════════════════════════════════════════════════════════════
   Purchase Screen Dedicated AI Voice Pilot 2027 (Professor-Grade Governance)
   100% Scoped ONLY to purchase.php — Zero Cross-Field Confusion, 0ms Hybrid Edge + Gemini AI
   ═══════════════════════════════════════════════════════════════════════════ */
(function () {
    if (window.__PURCHASE_AI_VOICE_PILOT_2027__) return;
    window.__PURCHASE_AI_VOICE_PILOT_2027__ = true;

    const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
    let recognition = null;
    let isListening = false;
    let keepListening = false;
    let activePayContext = 'cash'; // 'cash' | 'bank' | 'cheque' | 'credit'
    let pendingChoices = null; // [{label, apply}]
    let hudHideTimer = null;
    const undoStack = []; // [{label, restoreFn}] — Preventive 0ms Voice Undo ("تراجع" / "undo" / "撤销")
    const VOICE_LANG_MAP = {
        ar: { bcp: 'ar-SA', badge: '🇸🇦 عربي' },
        en: { bcp: 'en-US', badge: '🇬🇧 EN' },
        zh: { bcp: 'zh-CN', badge: '🇨🇳 中文' }
    };
    function resolveInitialVoiceLang() {
        const cur = localStorage.getItem('erp_voice_pilot_lang') || localStorage.getItem('erp_lang') || 'ar';
        return VOICE_LANG_MAP[cur] ? cur : 'ar';
    }
    let voiceLang = resolveInitialVoiceLang();
    let silenceAutoOffTimer = null;
    let interimFlushTimer = null;
    let latestInterimText = '';

    function setVoicePilotLang(code) {
        if (!VOICE_LANG_MAP[code]) return;
        voiceLang = code;
        try { localStorage.setItem('erp_voice_pilot_lang', code); } catch (_) {}
        const lBtn = document.getElementById('pur-vhud-lang-btn');
        if (lBtn) lBtn.textContent = VOICE_LANG_MAP[code].badge;
        if (isListening && recognition) {
            try { recognition.stop(); } catch (_) {} // onend will auto-restart immediately with new rec.lang!
        }
        showHudUpdate('🌐 لغة المايك الذكي: ' + VOICE_LANG_MAP[code].badge, '', ['🌐 ' + VOICE_LANG_MAP[code].badge], null, 3000);
    }

    function pushUndoSnapshot(label, restoreFn) {
        if (typeof restoreFn === 'function') {
            undoStack.push({ label, restoreFn });
            if (undoStack.length > 25) undoStack.shift();
        }
    }

    function normAr(s) {
        return String(s || '')
            .replace(/[\u064B-\u065F\u0670\u0640\u200f\u200e]/g, '')
            .replace(/[أإآٱ]/g, 'ا')
            .replace(/[ىئ]/g, 'ي')
            .replace(/ة/g, 'ه')
            .replace(/ؤ/g, 'و')
            .replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)))
            .replace(/[۰-۹]/g, d => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)))
            .replace(/[.,،؛:?؟!"'()[\]{}]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim()
            .toLowerCase();
    }

    function normalizeSpokenSteelAndDigits(raw) {
        const wordDigits = {
            'واحد': '1', 'واحده': '1', 'اتنين': '2', 'اثنين': '2', 'اثنان': '2',
            'تلاته': '3', 'تلاتة': '3', 'ثلاثه': '3', 'ثلاثة': '3', 'تلات': '3', 'ثلاث': '3',
            'اربعه': '4', 'أربعة': '4', 'اربع': '4', 'أربع': '4',
            'خمسه': '5', 'خمسة': '5', 'خمس': '5',
            'سته': '6', 'ستة': '6', 'ست': '6',
            'سبعه': '7', 'سبعة': '7', 'سبع': '7',
            'تمانيه': '8', 'ثمانيه': '8', 'تمانية': '8', 'ثمانية': '8', 'تمان': '8', 'ثمان': '8',
            'تسعه': '9', 'تسعة': '9', 'تسع': '9',
            'عشره': '10', 'عشرة': '10', 'عشر': '10',
            'حداشر': '11', 'احداشر': '11', 'طناشر': '12', 'اتناشر': '12', 'اثناشر': '12',
            'اربعتاشر': '14', 'ستاشر': '16', 'سطاشر': '16', 'عشرين': '20'
        };
        let s = String(raw || '').replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)));
        s = s.split(/\s+/).map(w => {
            const nw = normAr(w);
            return wordDigits[nw] || w;
        }).join(' ');
        // Common ASR mishearings in Sudanese steel/construction trade ("صيغة 3 لينية" -> "سيخ 3 لينية")
        s = s.replace(/\b(?:صيغه|صيغة|صيغ|صيخ|شيخ)\b(?=\s*(?:\d+|لينيه|لينية|لينيا|مم|حديد|ماستر|الاسعد|الأسعد))/gi, 'سيخ');
        s = s.replace(/\b(?:لينيا|ليني|الينيه|عدلينيه|عدليني)\b/gi, 'لينية');
        return s.replace(/\s+/g, ' ').trim();
    }

    function phoneticAr(s) {
        return normAr(normalizeSpokenSteelAndDigits(s))
            .replace(/\bال/g, '')
            .replace(/[قغك]/g, 'ك')
            .replace(/[ضظذزد]/g, 'د')
            .replace(/[ثسص]/g, 'س')
            .replace(/[طت]/g, 'ت')
            .replace(/[حخه]/g, 'ه')
            .replace(/(.)\1+/g, '$1');
    }

    function bigramSim(a, b) {
        if (!a || !b) return 0;
        if (a === b) return 1;
        if (a.length < 2 || b.length < 2) return a === b ? 1 : 0;
        const m = new Map();
        for (let i = 0; i < a.length - 1; i++) { const bg = a.slice(i, i + 2); m.set(bg, (m.get(bg) || 0) + 1); }
        let hit = 0;
        for (let i = 0; i < b.length - 1; i++) { const bg = b.slice(i, i + 2); const c = m.get(bg) || 0; if (c > 0) { hit++; m.set(bg, c - 1); } }
        return (2 * hit) / (a.length + b.length - 2);
    }

    function parseSpokenNumber(raw) {
        let s = String(raw || '').replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d))).replace(/[,،]/g, '').trim();
        if (!s) return null;
        const directMatch = s.match(/^-?\d+(?:\.\d+)?$/);
        if (directMatch) return parseFloat(s);

        const unitMap = {
            'صفر':0,'واحد':1,'واحده':1,'اثنين':2,'اتنين':2,'اثنان':2,'ثلاثه':3,'تلاته':3,'ثلاث':3,'تلات':3,
            'اربعه':4,'اربع':4,'خمسه':5,'خمس':5,'سته':6,'ست':6,'سبعه':7,'سبع':7,'ثمانيه':8,'تمانيه':8,'ثمان':8,
            'تسعه':9,'تسع':9,'عشره':10,'عشر':10,'احد عشر':11,'احداشر':11,'حداشر':11,'اثنا عشر':12,'اتناشر':12,'طناشر':12,
            'ثلاثه عشر':13,'تلاتاشر':13,'اربعه عشر':14,'اربعتاشر':14,'خمسه عشر':15,'خمستاشر':15,'سته عشر':16,'ستاشر':16,'سطاشر':16,
            'سبعه عشر':17,'سبعتاشر':17,'ثمانيه عشر':18,'تمنتاشر':18,'تسعه عشر':19,'تسعتاشر':19,
            'عشرين':20,'عشرون':20,'ثلاثين':30,'تلاتين':30,'ثلاثون':30,'اربعين':40,'اربعون':40,'خمسين':50,'خمسون':50,
            'ستين':60,'ستون':60,'سبعين':70,'سبعون':70,'ثمانين':80,'تمانين':80,'ثمانون':80,'تسعين':90,'تسعون':90,
            'ميه':100,'مايه':100,'مئه':100,'مائه':100,'ميتين':200,'مايتين':200,'مائتين':200,'مئتين':200,
            'ثلاثمئه':300,'تلاتميه':300,'ثلاثميه':300,'ثلاثمايه':300,'ثلاثمائه':300,'اربعمئه':400,'اربعميه':400,'اربعمايه':400,'اربعمائه':400,
            'خمسمئه':500,'خمسميه':500,'خمسمايه':500,'خمسمائه':500,'ستمئه':600,'ستميه':600,'ستمايه':600,'ستمائه':600,
            'سبعمئه':700,'سبعميه':700,'سبعمايه':700,'سبعمائه':700,'ثمانمئه':800,'تمنميه':800,'ثمانميه':800,'ثمانمايه':800,'تمنمايه':800,'ثمانمائه':800,'تسعمئه':900,'تسعميه':900,'تسعمايه':900,'تسعمائه':900
        };
        const norm = normAr(s)
            .replace(/\b(?:جنيه|سوداني|دولار|امريكي|فقط|مبلغ|بقيمه|قيمه)\b/g, ' ')
            .replace(/\bو(?=[\u0600-\u06FF\d])/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        const words = norm.split(/\s+/).filter(Boolean);
        let total = 0, current = 0, hasNum = false;
        for (let i = 0; i < words.length; i++) {
            const w = words[i];
            if (/^\d+(?:\.\d+)?$/.test(w)) { current += parseFloat(w); hasNum = true; continue; }
            if (w === 'مليون' || w === 'ملايين') { total += (current || 1) * 1000000; current = 0; hasNum = true; continue; }
            if (w === 'مليونين') { total += 2000000; current = 0; hasNum = true; continue; }
            if (w === 'الف' || w === 'الاف') { total += (current || 1) * 1000; current = 0; hasNum = true; continue; }
            if (w === 'الفين' || w === 'الفان') { total += 2000; current = 0; hasNum = true; continue; }
            if (w === 'مليار') { total += (current || 1) * 1000000000; current = 0; hasNum = true; continue; }
            if (w === 'نص' || w === 'نصف') {
                const next = words[i + 1] || '';
                if (next === 'مليون') { total += 500000; i++; hasNum = true; continue; }
                if (next === 'الف') { total += 500; i++; hasNum = true; continue; }
                if (total >= 1000000 && current === 0) { total += 500000; hasNum = true; continue; }
                if (total >= 1000 && current === 0) { total += 500; hasNum = true; continue; }
                current += 0.5; hasNum = true; continue;
            }
            if (w === 'ربع') {
                const next = words[i + 1] || '';
                if (next === 'مليون') { total += 250000; i++; hasNum = true; continue; }
                if (next === 'الف') { total += 250; i++; hasNum = true; continue; }
                current += 0.25; hasNum = true; continue;
            }
            if (Object.prototype.hasOwnProperty.call(unitMap, w)) { current += unitMap[w]; hasNum = true; continue; }
            if (i + 1 < words.length && Object.prototype.hasOwnProperty.call(unitMap, w + ' ' + words[i + 1])) {
                current += unitMap[w + ' ' + words[i + 1]]; i++; hasNum = true; continue;
            }
        }
        total += current;
        if (hasNum) return Math.round(total * 100) / 100;
        const numInText = norm.match(/\d+(?:\.\d+)?/);
        return numInText ? parseFloat(numInText[0]) : null;
    }

    function parseSpokenRefDigits(raw) {
        const wordDigits = { 'صفر':'0','واحد':'1','اثنين':'2','اتنين':'2','ثلاثه':'3','تلاته':'3','اربعه':'4','خمسه':'5','سته':'6','سبعه':'7','ثمانيه':'8','تمانيه':'8','تسعه':'9' };
        let s = normAr(raw);
        s = s.split(/\s+/).map(w => wordDigits[w] !== undefined ? wordDigits[w] : w).join('');
        return s.replace(/\D/g, '');
    }

    function parseSpokenDateIso(raw) {
        const n = normAr(raw);
        const now = new Date();
        if (/\b(?:اليوم|الليله|الان)\b/.test(n)) {
            return now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
        }
        if (/\b(?:امس|امبارح|اول امس)\b/.test(n)) {
            const d = new Date(now.getTime() - (n.includes('اول') ? 2 : 1) * 86400000);
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }
        const cleaned = normalizeSpokenSteelAndDigits(raw);
        const m = cleaned.match(/(\d{1,2})\s*[\/\-. ]\s*(\d{1,2})\s*[\/\-. ]\s*(\d{2,4})/);
        if (m) {
            let dd = parseInt(m[1], 10), mm = parseInt(m[2], 10), yy = parseInt(m[3], 10);
            if (yy < 100) yy += 2000;
            if (mm >= 1 && mm <= 12 && dd >= 1 && dd <= 31) {
                return String(yy).padStart(4, '0') + '-' + String(mm).padStart(2, '0') + '-' + String(dd).padStart(2, '0');
            }
        }
        const isoM = cleaned.match(/(\d{4})-(\d{1,2})-(\d{1,2})/);
        if (isoM) return isoM[1] + '-' + String(isoM[2]).padStart(2, '0') + '-' + String(isoM[3]).padStart(2, '0');
        return null;
    }

    const IS_SALES_SCREEN = !!document.getElementById('sales-top-container') || location.pathname.indexOf('direct-sales.php') !== -1;
    const IS_SCP_SCREEN = !!document.getElementById('from-account-search') && location.pathname.indexOf('single-cash-payment.php') !== -1;
    const IS_MCP_SCREEN = !!document.getElementById('main-account-search') && location.pathname.indexOf('multi-cash-payment.php') !== -1;
    const PARTY_LABEL = IS_SALES_SCREEN ? 'العميل' : 'المورد';

    // Read LIVE Screen Master Catalogs Strictly From Active Screen Runtime Only
    function getPurchaseCatalogs() {
        const vendors = IS_SALES_SCREEN
            ? ((typeof CUSTOMERS !== 'undefined' && Array.isArray(CUSTOMERS) && CUSTOMERS.length) ? CUSTOMERS : (JSON.parse(localStorage.getItem('erp_customers_v1') || '[]') || []))
            : ((typeof VENDORS !== 'undefined' && Array.isArray(VENDORS) && VENDORS.length) ? VENDORS : (JSON.parse(localStorage.getItem('erp_suppliers_v1') || '[]') || []));
        const items = (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS) && ITEMS.length)
            ? ITEMS
            : (JSON.parse(localStorage.getItem('erp_items_v1') || '[]') || []);

        const whSel = document.getElementById('hdr-warehouse');
        const warehouses = [];
        if (whSel && whSel.options) {
            Array.from(whSel.options).forEach(o => {
                if (o.value) warehouses.push({ id: o.value, name: (o.text || '').trim() });
            });
        } else if (typeof WAREHOUSES !== 'undefined' && Array.isArray(WAREHOUSES)) {
            WAREHOUSES.forEach(w => warehouses.push({ id: w.id, name: w.name }));
        }

        const unitSet = new Map();
        ['سيخه', 'سيخة', 'طن عددي', 'طن وزني', 'شيله', 'شيلة', 'قطعة', 'قطعه', 'كرتونة', 'كرتونه', 'جوال', 'كيس', 'كيلو', 'متر', 'لتر', 'صندوق', 'دستة', 'لفة', 'ربطة', 'بكت'].forEach(u => {
            unitSet.set(normAr(u), u);
        });
        if (typeof rows !== 'undefined' && Array.isArray(rows)) {
            rows.forEach(r => {
                const it = items.find(i => String(i.id) === String(r.itemId));
                if (it && typeof extractItemUnits === 'function') {
                    extractItemUnits(it).forEach(u => { if (u && u.name) unitSet.set(normAr(u.name), u.name); });
                }
            });
        }
        document.querySelectorAll('#pos-grid select[data-unit-select] option').forEach(o => {
            const t = (o.value || o.text || '').trim();
            if (t) unitSet.set(normAr(t), t);
        });

        const banks = [];
        document.querySelectorAll('#hdr-payment-account option, .bt-bank-select option, .ch-bank-select option, .bt-cp-bank-select option').forEach(o => {
            const t = (o.text || '').replace(/[🏛️🏦💵]/g, '').trim();
            if (o.value && t && !banks.some(b => b.text === t)) banks.push({ value: o.value, text: t });
        });

        return { vendors, items, warehouses, units: Array.from(unitSet.values()), banks };
    }

    // High-Precision Candidate Scorer (Exact > All-Tokens > Prefix > Phonetic > Bigram)
    function scoreCatalogMatch(query, candidateName) {
        const qn = normAr(normalizeSpokenSteelAndDigits(query));
        const cn = normAr(normalizeSpokenSteelAndDigits(candidateName));
        if (!qn || !cn) return 0;
        if (qn === cn) return 1.0;

        const qTokens = qn.split(/\s+/).filter(Boolean);
        const cTokens = cn.split(/\s+/).filter(Boolean);

        // Digit guard: if query specifies a gauge/size number (e.g. "3" in "سيخ 3 لينية"), candidate MUST contain "3"
        const qNums = qTokens.filter(t => /^\d+$/.test(t));
        if (qNums.length > 0) {
            for (const num of qNums) {
                if (!cTokens.includes(num) && !cn.includes(num)) return 0.15;
            }
        }

        // Prefix & First-Name Boost ("التجاني" -> "التجاني محمد أحمد", "الملكية" -> "مخزن الملكية")
        if (qTokens.length === 1 && qTokens[0].length >= 3) {
            if (cTokens[0] === qTokens[0]) return 0.94;
            if (cTokens.includes(qTokens[0])) return 0.91;
            if (cTokens.some(ct => ct.startsWith(qTokens[0]) || (phoneticAr(ct) === phoneticAr(qTokens[0])))) return 0.88;
        }

        const allTokensPresent = qTokens.every(qt => cTokens.some(ct => ct === qt || ct.includes(qt) || (qt.length >= 3 && phoneticAr(ct) === phoneticAr(qt))));
        if (allTokensPresent) {
            const ratio = qTokens.length / Math.max(qTokens.length, cTokens.length);
            return 0.86 + (0.13 * ratio);
        }

        if (cn.includes(qn)) return 0.88 + (0.10 * (qn.length / cn.length));

        const qp = phoneticAr(query);
        const cp = phoneticAr(candidateName);
        if (qp && cp && qp === cp) return 0.94;
        if (qp && cp && cp.includes(qp) && qp.length >= 4) return 0.84;

        let tokenHits = 0;
        qTokens.forEach(qt => {
            let bestTok = 0;
            cTokens.forEach(ct => {
                if (ct === qt) bestTok = 1;
                else if (ct.includes(qt) || qt.includes(ct)) bestTok = Math.max(bestTok, 0.82);
                else bestTok = Math.max(bestTok, bigramSim(phoneticAr(qt), phoneticAr(ct)));
            });
            if (bestTok >= 0.72) tokenHits += bestTok;
        });
        const tokCoverage = qTokens.length ? (tokenHits / qTokens.length) : 0;
        const bg = bigramSim(qp || qn, cp || cn);
        return Math.max(tokCoverage * 0.85, bg * 0.82);
    }

    function rankCandidates(query, list, getName) {
        const scored = [];
        for (let i = 0; i < list.length; i++) {
            const name = getName(list[i]);
            const sc = scoreCatalogMatch(query, name);
            if (sc >= 0.54) scored.push({ item: list[i], name, score: sc });
        }
        scored.sort((a, b) => b.score - a.score || a.name.length - b.name.length);
        return scored;
    }

    function flashFieldSuccess(el) {
        if (!el) return;
        const target = el.closest('.magaies-rtl-dmy-wrap, .custom-dropdown-input-wrap, .h-form-group') || el;
        const prev = target.style.boxShadow;
        target.style.transition = 'box-shadow 0.22s ease';
        target.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.85), 0 0 22px rgba(52, 211, 153, 0.75)';
        setTimeout(() => { target.style.boxShadow = prev || ''; }, 1400);
    }

    // ── HUD & Choice Pills ──
    function ensureHud() {
        if (!document.getElementById('pur-ai-vhud-base-css')) {
            const st = document.createElement('style');
            st.id = 'pur-ai-vhud-base-css';
            st.textContent = '#scp-screen-ai-mic-btn.is-listening,#mcp-screen-ai-mic-btn.is-listening{background:linear-gradient(145deg,#991b1b,#dc2626,#f59e0b)!important;border-color:#fde047!important;box-shadow:0 0 16px rgba(239,68,68,0.85)!important}#pur-ai-voice-hud{display:flex;flex-direction:column;gap:5px;width:100%;margin:6px 0;padding:6px 10px;border-radius:10px;background:linear-gradient(135deg,rgba(2,6,23,0.96),rgba(15,23,42,0.95));border:1.6px solid rgba(56,189,248,0.7);box-shadow:0 6px 18px rgba(0,0,0,0.45);box-sizing:border-box;direction:rtl}#pur-ai-voice-hud .pur-vhud-main{display:flex;align-items:center;gap:7px;flex-wrap:wrap;width:100%}#pur-ai-voice-hud .pur-vhud-dot{width:9px;height:9px;border-radius:50%;background:#64748b;flex-shrink:0}#pur-ai-voice-hud .pur-vhud-dot.is-live{background:#ef4444;box-shadow:0 0 8px #ef4444}#pur-ai-voice-hud .pur-vhud-status{font-size:0.82rem;font-weight:900;color:#7dd3fc}#pur-ai-voice-hud .pur-vhud-transcript{font-size:0.84rem;font-weight:900;color:#fde047}#pur-ai-voice-hud .pur-vhud-tags{display:inline-flex;align-items:center;gap:5px;flex-wrap:wrap;margin-right:auto}#pur-ai-voice-hud .pur-vhud-tag{padding:2px 8px;border-radius:6px;background:rgba(16,185,129,0.2);border:1px solid #34d399;color:#a7f3d0;font-size:0.78rem;font-weight:900}#pur-ai-voice-hud .pur-vhud-lang-btn,#pur-ai-voice-hud .pur-vhud-undo-btn,#pur-ai-voice-hud .pur-vhud-help-btn,#pur-ai-voice-hud .pur-vhud-close-btn{height:24px;padding:0 8px;border-radius:6px;background:#1e293b;border:1px solid #94a3b8;color:#fff;font-size:0.75rem;font-weight:900;cursor:pointer}#pur-ai-voice-hud .pur-vhud-lang-btn{border-color:#38bdf8;background:#0f172a;color:#fde047}#pur-ai-voice-hud .pur-vhud-choices{display:flex;align-items:center;gap:6px;flex-wrap:wrap;padding-top:4px;border-top:1px dashed rgba(148,163,184,0.3)}#pur-ai-voice-hud .pur-vhud-ch-pill{height:26px;padding:0 9px;border-radius:7px;background:#1e3a8a;border:1.4px solid #38bdf8;color:#fff;font-size:0.78rem;font-weight:900;cursor:pointer}';
            (document.head || document.documentElement).appendChild(st);
        }
        let hud = document.getElementById('pur-ai-voice-hud');
        if (!hud) {
            const topBar = document.getElementById('purchase-row0-bar') || document.getElementById('sales-row0-bar') || document.querySelector('.scp-top-amount-row') || document.getElementById('primary-inputs-container');
            if (!topBar || !topBar.parentNode) return null;
            hud = document.createElement('div');
            hud.id = 'pur-ai-voice-hud';
            hud.style.display = 'none';
            hud.innerHTML =
                '<div class="pur-vhud-main">' +
                    '<span class="pur-vhud-dot" id="pur-vhud-dot"></span>' +
                    '<span class="pur-vhud-status" id="pur-vhud-status">🎙️ مايك المشتريات الذكي جاهز...</span>' +
                    '<span class="pur-vhud-transcript" id="pur-vhud-transcript"></span>' +
                    '<div class="pur-vhud-tags" id="pur-vhud-tags"></div>' +
                    '<button type="button" class="pur-vhud-lang-btn" id="pur-vhud-lang-btn" title="اضغط للتبديل بين اللغات: العربية 🇸🇦 / English 🇬🇧 / 中文 🇨🇳 / Français 🇫🇷">' + VOICE_LANG_MAP[voiceLang].badge + '</button>' +
                    '<button type="button" class="pur-vhud-undo-btn" id="pur-vhud-undo-btn" title="تراجع عن آخر إدخال صوتي (أو قل: تراجع / Undo / 撤销)">↩ تراجع</button>' +
                    '<button type="button" class="pur-vhud-help-btn" id="pur-vhud-help-btn" title="قاموس الأوامر الصوتية لشاشة المشتريات">؟</button>' +
                    '<button type="button" class="pur-vhud-close-btn" id="pur-vhud-close-btn" title="إيقاف وإخفاء">✕</button>' +
                '</div>' +
                '<div class="pur-vhud-choices" id="pur-vhud-choices" style="display:none;"></div>' +
                '<div class="pur-vhud-guide" id="pur-vhud-guide" style="display:none;">' +
                    '<span><b>أمثلة فورية:</b> «محمد علي حسن» (المورد)</span> • ' +
                    '<span>«درة اللاماب» (المخزن)</span> • ' +
                    '<span>«بيان توريد حديد»</span> • ' +
                    '<span>«سيخ 3 لينية الأسعد» + «طن عددي» + «الكمية 5» + «السعر 10000»</span> • ' +
                    '<span>«ترحيل 50000» / «ضريبة 5» / «خصم 1000» / «عمالة 6000»</span> • ' +
                    '<span>«نقدي 100000» / «تحويلة مبلغ 250000 رقم التحويلة 99412 بنك الخرطوم» / «إضافة تحويلة» / «شيك»</span> • ' +
                    '<span>«حفظ» / «جديد» / «إذن» / «كشف حساب» / «مشاركة»</span>' +
                '</div>';
            topBar.parentNode.insertBefore(hud, topBar.nextSibling);
            hud.querySelector('#pur-vhud-close-btn').onclick = () => { stopVoicePilot(); hud.style.display = 'none'; };
            hud.querySelector('#pur-vhud-undo-btn').onclick = () => performVoiceUndo();
            hud.querySelector('#pur-vhud-lang-btn').onclick = () => {
                const order = ['ar', 'en', 'zh'];
                const next = order[(order.indexOf(voiceLang) + 1) % order.length];
                setVoicePilotLang(next);
            };
            hud.querySelector('#pur-vhud-help-btn').onclick = () => {
                const g = hud.querySelector('#pur-vhud-guide');
                g.style.display = g.style.display === 'none' ? 'flex' : 'none';
            };
        }
        return hud;
    }

    function showHudUpdate(statusTxt, transcriptTxt, tagsArr, choicesArr, autoHideMs) {
        // Silent Background Governance Mode: Keep 15-layer governance working invisibly in background!
        // Only display HUD when disambiguation choice pills are needed, or on critical errors (⚠️ / ⏹️ if HUD already open).
        const hasChoices = Array.isArray(choicesArr) && choicesArr.length > 0;
        const isWarn = typeof statusTxt === 'string' && statusTxt.indexOf('⚠️') !== -1;
        const existingHud = document.getElementById('pur-ai-voice-hud');
        if (!hasChoices && !isWarn) {
            if (choicesArr === false) {
                pendingChoices = null;
                if (existingHud) existingHud.style.display = 'none';
            }
            return;
        }
        const hud = ensureHud();
        if (!hud) return;
        if (hudHideTimer) { clearTimeout(hudHideTimer); hudHideTimer = null; }
        hud.style.display = 'flex';
        const stEl = document.getElementById('pur-vhud-status');
        const trEl = document.getElementById('pur-vhud-transcript');
        const tgEl = document.getElementById('pur-vhud-tags');
        const chEl = document.getElementById('pur-vhud-choices');
        const dotEl = document.getElementById('pur-vhud-dot');

        if (stEl && statusTxt !== null) stEl.textContent = statusTxt;
        if (trEl && transcriptTxt !== null) trEl.textContent = transcriptTxt ? '«' + transcriptTxt + '»' : '';
        if (dotEl) dotEl.className = 'pur-vhud-dot' + (isListening ? ' is-live' : '');

        if (tgEl && Array.isArray(tagsArr)) {
            tgEl.innerHTML = tagsArr.map(t => `<span class="pur-vhud-tag">${t}</span>`).join('');
        }
        if (chEl) {
            if (Array.isArray(choicesArr) && choicesArr.length > 0) {
                pendingChoices = choicesArr;
                chEl.style.display = 'flex';
                chEl.innerHTML = '<span class="pur-vhud-ch-lbl">🛡️ حوكمة وقائية — اختر بالضغط أو قل (رقم 1 / 2):</span>' +
                    choicesArr.slice(0, 6).map((c, idx) =>
                        `<button type="button" class="pur-vhud-ch-pill" data-ch-idx="${idx}"><b>${idx + 1}</b> ${c.label}</button>`
                    ).join('');
                chEl.querySelectorAll('.pur-vhud-ch-pill').forEach(btn => {
                    btn.onclick = () => {
                        const i = parseInt(btn.getAttribute('data-ch-idx'), 10);
                        if (pendingChoices && pendingChoices[i]) {
                            const chosen = pendingChoices[i];
                            pendingChoices = null;
                            chEl.style.display = 'none';
                            chosen.apply();
                        }
                    };
                });
            } else if (choicesArr === false) {
                pendingChoices = null;
                chEl.style.display = 'none';
                chEl.innerHTML = '';
            }
        }
        if (autoHideMs && !isListening && (!pendingChoices || !pendingChoices.length)) {
            hudHideTimer = setTimeout(() => { if (!isListening) hud.style.display = 'none'; }, autoHideMs);
        }
    }

    // ── Active Row Resolver ──
    function getTargetPurchaseRowId(forNewItem) {
        if (typeof rows === 'undefined' || !Array.isArray(rows)) return null;
        if (rows.length === 0 && typeof addRow === 'function') addRow(true, false);
        if (rows.length === 0) return null;
        if (forNewItem) {
            const emptyRow = rows.find(r => !r.itemId);
            if (emptyRow) return emptyRow.id;
            const lastRow = rows[rows.length - 1];
            // If last row already has an item AND quantity > 0, add a fresh row automatically!
            if (lastRow && lastRow.itemId && parseFloat(lastRow.quantity) > 0 && typeof addRow === 'function') {
                addRow(true, false);
                return rows[rows.length - 1].id;
            }
            return lastRow.id;
        }
        // For unit / qty / price: target the last row that has an item, or the first row
        for (let i = rows.length - 1; i >= 0; i--) {
            if (rows[i].itemId) return rows[i].id;
        }
        return rows[rows.length - 1].id;
    }

    // ── Field Executors (100% Native purchase.php Integration) ──
    function applyVendorQuery(query, allowAutoSelect, tagsOut) {
        const { vendors } = getPurchaseCatalogs();
        const cleaned = query.replace(/^(?:المورد|مورد|العميل|عميل|حساب|اسم|السيد|شركه|شركة)\s+/i, '').trim() || query.trim();
        const ranked = rankCandidates(cleaned, vendors, v => v.name || '');
        const searchEl = document.getElementById('hdr-customer-search');

        const prevId = document.getElementById('hdr-customer')?.value || '';
        const prevName = searchEl ? searchEl.value : '';
        if (ranked.length === 1 || (allowAutoSelect && ranked.length > 1 && ranked[0].score >= 0.84 && (ranked[0].score - ranked[1].score) >= 0.05)) {
            const v = ranked[0].item;
            pushUndoSnapshot('المورد', () => {
                if (prevId && typeof selectCustomer === 'function') selectCustomer(prevId, prevName);
                else { if (document.getElementById('hdr-customer')) document.getElementById('hdr-customer').value = ''; if (searchEl) searchEl.value = prevName; if (typeof onCustomerChange === 'function') onCustomerChange(); }
            });
            if (typeof selectCustomer === 'function') selectCustomer(v.id, v.name);
            flashFieldSuccess(searchEl);
            tagsOut.push('👤 ' + PARTY_LABEL + ': ' + v.name);
            return null;
        }
        // Preventive Governance: Multiple equal matches -> Open & Filter live dropdown + offer numbered pills
        if (searchEl) {
            searchEl.value = cleaned;
            searchEl.focus();
            if (typeof showCustomerDropdown === 'function') showCustomerDropdown();
            if (typeof filterCustomerDropdown === 'function') filterCustomerDropdown();
            flashFieldSuccess(searchEl);
        }
        if (ranked.length > 1) {
            tagsOut.push(`🔍 فلترة ${PARTY_LABEL} (${ranked.length}): ${cleaned}`);
            return ranked.slice(0, 5).map(r => ({
                label: '👤 ' + r.name,
                apply: () => {
                    if (typeof selectCustomer === 'function') selectCustomer(r.item.id, r.item.name);
                    flashFieldSuccess(searchEl);
                    showHudUpdate('✅ تم اختيار ' + PARTY_LABEL + ' بدقة', null, ['👤 ' + PARTY_LABEL + ': ' + r.name], false, 3200);
                }
            }));
        }
        tagsOut.push('🔍 بحث ' + PARTY_LABEL + ': ' + cleaned);
        return null;
    }

    function applyWarehouseQuery(query, tagsOut) {
        const { warehouses } = getPurchaseCatalogs();
        const cleaned = query.replace(/^(?:المخزن|مخزن|فرع|مستودع)\s+/i, '').trim() || query.trim();
        const ranked = rankCandidates(cleaned, warehouses, w => w.name || '');
        const whSel = document.getElementById('hdr-warehouse');
        if (!whSel || ranked.length === 0) return null;

        if (ranked.length === 1 || (ranked[0].score >= 0.80 && (ranked[0].score - (ranked[1]?.score || 0)) >= 0.05)) {
            const prevWh = whSel.value;
            pushUndoSnapshot('المخزن', () => { whSel.value = prevWh; whSel.dispatchEvent(new Event('change', { bubbles: true })); });
            whSel.value = ranked[0].item.id;
            whSel.dispatchEvent(new Event('change', { bubbles: true }));
            flashFieldSuccess(whSel);
            tagsOut.push('🏬 المخزن: ' + ranked[0].name);
            return null;
        }
        return ranked.slice(0, 5).map(r => ({
            label: '🏬 ' + r.name,
            apply: () => {
                whSel.value = r.item.id;
                whSel.dispatchEvent(new Event('change', { bubbles: true }));
                flashFieldSuccess(whSel);
                showHudUpdate('✅ تم اختيار المخزن', null, ['🏬 المخزن: ' + r.name], false, 3200);
            }
        }));
    }

    function applyItemQuery(query, forceNewRow, tagsOut) {
        const { items } = getPurchaseCatalogs();
        const cleaned = normalizeSpokenSteelAndDigits(query).replace(/^(?:الصنف|صنف|ماده|مادة|منتج)\s+/i, '').trim();
        const ranked = rankCandidates(cleaned, items, it => it.name || '');
        const rowId = getTargetPurchaseRowId(forceNewRow !== false);
        if (!rowId) return null;

        if (ranked.length === 1 || (ranked.length > 1 && ranked[0].score >= 0.84 && (ranked[0].score - ranked[1].score) >= 0.05)) {
            const it = ranked[0].item;
            const rowObj = (typeof rows !== 'undefined' && Array.isArray(rows)) ? rows.find(r => r.id === rowId) : null;
            const prevItemId = rowObj ? rowObj.itemId : '';
            pushUndoSnapshot('الصنف', () => { if (typeof updateRow === 'function') updateRow(rowId, 'itemId', prevItemId); if (typeof renderGrid === 'function') renderGrid(); if (typeof recalcAll === 'function') recalcAll(); });
            if (typeof selectRowItem === 'function') selectRowItem(rowId, it.id, false);
            else {
                if (typeof updateRow === 'function') updateRow(rowId, 'itemId', it.id);
                if (typeof renderGrid === 'function') renderGrid();
            }
            if (typeof recalcAll === 'function') recalcAll();
            flashFieldSuccess(document.getElementById('item-search-' + rowId));
            tagsOut.push('📦 الصنف: ' + it.name);
            return null;
        }

        // Preventive Governance: Multiple items match (e.g. "سيخ 3 لينية" -> الأسعد / ماستر) -> Filter row dropdown live!
        const searchEl = document.getElementById('item-search-' + rowId);
        if (searchEl) {
            const tr = searchEl.closest('tr');
            if (tr) { tr.style.zIndex = '999999'; tr.style.position = 'relative'; }
            searchEl.value = cleaned;
            if (typeof filterItemDropdown === 'function') filterItemDropdown(rowId, false);
            const listEl = document.getElementById('item-dropdown-list-' + rowId);
            if (listEl) { listEl.classList.add('show'); listEl.style.display = 'block'; }
            flashFieldSuccess(searchEl);
        }
        if (ranked.length > 1) {
            tagsOut.push(`🔍 فلترة الأصناف (${ranked.length}): ${cleaned}`);
            return ranked.slice(0, 6).map(r => ({
                label: '📦 ' + r.name,
                apply: () => {
                    if (typeof updateRow === 'function') updateRow(rowId, 'itemId', r.item.id);
                    if (typeof renderGrid === 'function') renderGrid();
                    if (typeof recalcAll === 'function') recalcAll();
                    flashFieldSuccess(document.getElementById('item-search-' + rowId));
                    showHudUpdate('✅ تم اختيار الصنف بدقة', null, ['📦 الصنف: ' + r.name], false, 3200);
                }
            }));
        }
        tagsOut.push('🔍 بحث الصنف: ' + cleaned);
        return null;
    }

    function applyUnitName(unitQuery, tagsOut) {
        const rowId = getTargetPurchaseRowId(false);
        if (!rowId) return false;
        const unitSel = document.querySelector(`select[data-unit-select="${rowId}"]`);
        const unitPlurals = { 'سيخات':'سيخه', 'سيختين':'سيخه', 'سيخه':'سيخه', 'شوال':'جوال', 'شوالات':'جوال', 'جوالات':'جوال', 'جوالين':'جوال', 'شيلات':'شيله', 'شيلتين':'شيله', 'شيله':'شيله', 'طن':'طن عددي', 'اطنان':'طن عددي', 'كراتين':'كرتونه', 'كرتونتين':'كرتونه', 'قطع':'قطعه', 'قطعتين':'قطعه' };
        let cleaned = unitQuery.replace(/^(?:الوحده|الوحدة|وحده|وحدة|بوحده|بوحدة)\s+/i, '').trim();
        if (unitPlurals[normAr(cleaned)]) cleaned = unitPlurals[normAr(cleaned)];
        if (unitSel && unitSel.options && unitSel.options.length) {
            const opts = Array.from(unitSel.options).map(o => ({ value: o.value, name: (o.text || o.value || '').trim() }));
            const ranked = rankCandidates(cleaned, opts, o => o.name);
            if (ranked.length > 0 && ranked[0].score >= 0.62) {
                const chosen = ranked[0].item.value;
                if (typeof updateRow === 'function') updateRow(rowId, 'selectedUnit', chosen);
                if (typeof renderGrid === 'function') renderGrid();
                if (typeof recalcAll === 'function') recalcAll();
                flashFieldSuccess(document.querySelector(`select[data-unit-select="${rowId}"]`));
                tagsOut.push('⚖️ الوحدة: ' + ranked[0].name);
                return true;
            }
        }
        return false;
    }

    function applyRowNumber(field, amount, tagsOut) {
        if (amount === null || isNaN(amount)) return false;
        const rowId = getTargetPurchaseRowId(false);
        if (!rowId) return false;
        if (typeof updateRow === 'function') updateRow(rowId, field, amount);
        const sel = field === 'quantity' ? `[data-qty-input="${rowId}"]` : `[data-price-input="${rowId}"]`;
        const inp = document.querySelector(sel);
        if (inp) {
            inp.value = typeof fmtNum === 'function' ? fmtNum(amount, field) : String(amount);
            inp.dispatchEvent(new Event('input', { bubbles: true }));
            flashFieldSuccess(inp);
        }
        if (typeof recalcAll === 'function') recalcAll();
        // Layer 11 & 12 Preventive Guard: Reference Price 5x Variance Alert & Zero/Negative Guard
        if (field === 'price') {
            const rObj = (typeof rows !== 'undefined' && Array.isArray(rows)) ? rows.find(x => String(x.id) === String(rowId)) : null;
            const refP = Number(rObj && (rObj.refPrice || rObj.lastPrice || rObj.cost_price) || 0);
            if (refP > 0 && (amount >= refP * 5 || amount <= refP * 0.2)) {
                tagsOut.push('⚠️ تنبيه حوكمة السعر: فرق كبير عن المرجعي (' + refP.toLocaleString('en-US') + ')');
            }
        }
        tagsOut.push((field === 'quantity' ? '🔢 الكمية: ' : '💰 السعر: ') + amount.toLocaleString('en-US'));
        return true;
    }

    function applyExtraCost(kind, amount, tagsOut) {
        const map = {
            transport: { rowId: 'row-tot-transport', inpId: 't-transport', fcId: 't-transport-fc', lbl: '🚚 الترحيل' },
            labor:     { rowId: 'row-tot-labor',     inpId: 't-labor',     fcId: 't-labor-fc',     lbl: '💪 العمالة' },
            additions: { rowId: 'row-tot-additions', inpId: 't-additions-loc', fcId: 't-additions-fc', lbl: '➕ الإضافات' },
            tax:       { rowId: 'row-tot-tax',       inpId: 't-tax-loc',   fcId: 't-tax-fc',       lbl: '🏛️ الضريبة' },
            discount:  { rowId: 'row-tot-discount',  inpId: 't-discount-loc', fcId: 't-discount-fc', lbl: '➖ الخصم' }
        };
        const cfg = map[kind];
        if (!cfg) return;
        const rowEl = document.getElementById(cfg.rowId);
        if (rowEl && (rowEl.style.display === 'none' || window.getComputedStyle(rowEl).display === 'none')) {
            if (typeof toggleTotRow === 'function') toggleTotRow(kind);
            else rowEl.style.display = 'table-row';
        }
        const isUsd = (document.getElementById('hdr-currency')?.value || 'SDG') !== 'SDG';
        const targetInp = document.getElementById(isUsd ? cfg.fcId : cfg.inpId) || document.getElementById(cfg.inpId);
        if (targetInp && amount !== null && !isNaN(amount)) {
            targetInp.value = amount;
            if (isUsd && typeof syncLocal === 'function') syncLocal(kind);
            else if (typeof syncFc === 'function') syncFc(kind);
            targetInp.dispatchEvent(new Event('blur'));
            if (typeof recalcAll === 'function') recalcAll();
            flashFieldSuccess(targetInp);
            tagsOut.push(`${cfg.lbl}: ${amount.toLocaleString('en-US')}`);
        } else {
            if (targetInp) { targetInp.focus(); flashFieldSuccess(targetInp); }
            tagsOut.push(`فتح خانة ${cfg.lbl}`);
        }
    }

    function ensurePaymentPanelOpen(mode) {
        const panel = document.getElementById('payment-panel');
        const layout = document.getElementById('payment-layout');
        if (panel) panel.style.display = 'block';
        if (layout) layout.style.display = 'flex';
        if (mode) {
            activePayContext = mode;
            const btn = document.getElementById('toggle-' + mode);
            if (mode === 'credit') {
                if (typeof togglePaymentSection === 'function') togglePaymentSection('credit');
            } else if (btn && !btn.classList.contains('active')) {
                if (typeof togglePaymentSection === 'function') togglePaymentSection(mode);
            }
        }
    }

    function selectMatchingBankInSelect(selEl, bankQuery) {
        if (!selEl || !bankQuery) return null;
        const opts = Array.from(selEl.options).filter(o => o.value).map(o => ({
            value: o.value,
            name: (o.text || '').replace(/[🏛️🏦💵*]/g, '').trim()
        }));
        const ranked = rankCandidates(bankQuery, opts, o => o.name);
        if (ranked.length > 0 && ranked[0].score >= 0.56) {
            selEl.value = ranked[0].item.value;
            selEl.dispatchEvent(new Event('change', { bubbles: true }));
            flashFieldSuccess(selEl);
            return ranked[0].name;
        }
        return null;
    }

    function applyBankTransferAction(act, tagsOut) {
        ensurePaymentPanelOpen('bank');
        const list = document.getElementById('bank-transfers-list');
        if (!list) return;
        let rowsEls = list.querySelectorAll('.payment-row-item');
        if (rowsEls.length === 0 || act.add_new) {
            if (typeof addBankTransferRow === 'function') addBankTransferRow();
            rowsEls = list.querySelectorAll('.payment-row-item');
            if (act.add_new) tagsOut.push(`➕ إضافة تحويلة رقم (${rowsEls.length})`);
        }
        const activeRow = rowsEls[rowsEls.length - 1];
        if (!activeRow) return;

        if (act.amount !== undefined && act.amount !== null && !isNaN(act.amount)) {
            const amtEl = activeRow.querySelector('.bt-amount-input');
            if (amtEl) {
                amtEl.value = act.amount;
                amtEl.dispatchEvent(new Event('input', { bubbles: true }));
                if (typeof onPaymentAmountInput === 'function') onPaymentAmountInput();
                flashFieldSuccess(amtEl);
                tagsOut.push(`🏦 مبلغ التحويلة: ${Number(act.amount).toLocaleString('en-US')}`);
            }
        }
        if (act.ref) {
            const refEl = activeRow.querySelector('.bt-ref-input');
            const digits = parseSpokenRefDigits(act.ref) || String(act.ref).trim();
            if (refEl && digits) {
                // Layer 13 Preventive Guard: Duplicate Transfer Reference Check in Current Invoice
                const dupRef = Array.from(list.querySelectorAll('.bt-ref-input')).some(el => el !== refEl && String(el.value || '').trim() === digits);
                refEl.value = digits;
                refEl.dispatchEvent(new Event('input', { bubbles: true }));
                flashFieldSuccess(refEl);
                tagsOut.push(dupRef ? `⚠️ رقم تحويلة مكرر بنفس الفاتورة: ${digits}` : `🔢 رقم التحويلة: ${digits}`);
            }
        }
        if (act.bank) {
            const bSel = activeRow.querySelector('.bt-bank-select');
            const matched = selectMatchingBankInSelect(bSel, act.bank) || selectMatchingBankInSelect(activeRow.querySelector('.bt-cp-bank-select'), act.bank);
            if (matched) tagsOut.push(`🏛️ البنك: ${matched}`);
        }
        if (act.cp_bank) {
            const matchedCp = selectMatchingBankInSelect(activeRow.querySelector('.bt-cp-bank-select'), act.cp_bank);
            if (matchedCp) tagsOut.push(`🏛️ بنك المستفيد: ${matchedCp}`);
        }
        if (act.note) {
            const nEl = activeRow.querySelector('.bt-note-input');
            if (nEl) { nEl.value = act.note; flashFieldSuccess(nEl); }
        }
    }

    function applyChequeAction(act, tagsOut) {
        ensurePaymentPanelOpen('cheque');
        const list = document.getElementById('cheques-list');
        if (!list) return;
        let rowsEls = list.querySelectorAll('.payment-row-item');
        if (rowsEls.length === 0 || act.add_new) {
            if (typeof addChequeRow === 'function') addChequeRow();
            rowsEls = list.querySelectorAll('.payment-row-item');
            if (act.add_new) tagsOut.push(`➕ إضافة شيك رقم (${rowsEls.length})`);
        }
        const activeRow = rowsEls[rowsEls.length - 1];
        if (!activeRow) return;

        if (act.amount !== undefined && act.amount !== null && !isNaN(act.amount)) {
            const amtEl = activeRow.querySelector('.ch-amount-input');
            if (amtEl) {
                amtEl.value = act.amount;
                amtEl.dispatchEvent(new Event('input', { bubbles: true }));
                if (typeof onPaymentAmountInput === 'function') onPaymentAmountInput();
                flashFieldSuccess(amtEl);
                tagsOut.push(`🧾 مبلغ الشيك: ${Number(act.amount).toLocaleString('en-US')}`);
            }
        }
        if (act.no) {
            const noEl = activeRow.querySelector('.ch-no-input');
            const digits = parseSpokenRefDigits(act.no) || String(act.no).trim();
            if (noEl && digits) {
                // Layer 14 Preventive Guard: Duplicate Cheque Number Check in Current Invoice
                const chList = document.getElementById('cheques-list');
                const dupCh = chList && Array.from(chList.querySelectorAll('.ch-no-input')).some(el => el !== noEl && String(el.value || '').trim() === digits);
                noEl.value = digits;
                noEl.dispatchEvent(new Event('input', { bubbles: true }));
                flashFieldSuccess(noEl);
                tagsOut.push(dupCh ? `⚠️ رقم شيك مكرر بنفس الفاتورة: ${digits}` : `🔢 رقم الشيك: ${digits}`);
            }
        }
        if (act.bank) {
            const matched = selectMatchingBankInSelect(activeRow.querySelector('.ch-bank-select'), act.bank) || selectMatchingBankInSelect(activeRow.querySelector('.ch-cp-bank-select'), act.bank);
            if (matched) tagsOut.push(`🏛️ بنك الشيك: ${matched}`);
        }
        if (act.due_date) {
            const dtEl = activeRow.querySelector('.ch-date-input');
            if (dtEl) { dtEl.value = act.due_date; dtEl.dispatchEvent(new Event('change', { bubbles: true })); flashFieldSuccess(dtEl); tagsOut.push(`📅 استحقاق الشيك: ${act.due_date}`); }
        }
    }

    function executeScreenCommand(cmd, tagsOut) {
        const clickId = id => { const el = document.getElementById(id); if (el) { el.click(); return true; } return false; };
        switch (cmd) {
            case 'save': if (!clickId('btn-submit-purchase-invoice')) clickId('btn-submit-invoice'); tagsOut.push('💾 حفظ واعتماد الفاتورة'); return true;
            case 'new': if (typeof onSuccessNewInvoice === 'function') onSuccessNewInvoice(false); tagsOut.push('➕ فاتورة جديدة'); return true;
            case 'delete': if (!clickId('btn-delete-purchase-invoice')) clickId('btn-delete-invoice'); tagsOut.push('🛡️ طلب حذف (تأكيد وقائي)'); return true;
            case 'ezn': clickId('btn-preview-invoice'); tagsOut.push('🖨️ طباعة إذن استلام'); return true;
            case 'statement': clickId('btn-purchase-fin-statement'); tagsOut.push('📄 كشف حساب مالي'); return true;
            case 'share': clickId('btn-share-invoice'); tagsOut.push('📤 فتح قائمة المشاركة'); return true;
            case 'share_wa': if (typeof sendCurrentInvoiceWA === 'function') sendCurrentInvoiceWA(); tagsOut.push('💬 مشاركة عبر واتساب'); return true;
            case 'share_email': if (typeof sendCurrentInvoiceEmail === 'function') sendCurrentInvoiceEmail(); tagsOut.push('📧 مشاركة عبر الإيميل'); return true;
            case 'export_excel': if (typeof window.exportCurrentPurchaseInvoiceExcel === 'function') window.exportCurrentPurchaseInvoiceExcel(); tagsOut.push('📊 تصدير Excel'); return true;
            case 'print_thermal': if (typeof window.printThermalPurchaseReceipt80mm === 'function') window.printThermalPurchaseReceipt80mm(); tagsOut.push('🧾 طباعة حرارية 80mm'); return true;
            case 'print_barcode': if (typeof window.printPurchaseItemsBarcodeLabels === 'function') window.printPurchaseItemsBarcodeLabels(); tagsOut.push('🏷️ طباعة الباركود'); return true;
            case 'back': if (typeof window.magaiesGoBackStepLIFO === 'function') window.magaiesGoBackStepLIFO(); else if (typeof showPurchaseHub === 'function') showPurchaseHub(); tagsOut.push('↩️ رجوع'); return true;
            case 'exit': if (typeof window.magaiesExitToMainDashboard === 'function') window.magaiesExitToMainDashboard(); else window.location.href = 'magaiees_unified_dashboard.php'; tagsOut.push('🚪 خروج للرئيسية'); return true;
            case 'prev_invoice': if (typeof loadPreviousInvoice === 'function') loadPreviousInvoice(); tagsOut.push('❯ الفاتورة السابقة'); return true;
            case 'next_invoice': if (typeof loadNextInvoice === 'function') loadNextInvoice(); tagsOut.push('❮ الفاتورة التالية'); return true;
            case 'scan_receipt': if (window.FinancialOCR && typeof window.FinancialOCR.openScanner === 'function') { window.FinancialOCR.openScanner({ target: IS_SALES_SCREEN ? 'sales' : 'purchase' }); tagsOut.push('📷 فتح ماسح إشعارات الصور الذكي'); return true; } return false;
            case 'ledger': clickId('hdr-customer-ledger-btn'); tagsOut.push('📒 دفتر أستاذ المورد'); return true;
            case 'add_vendor': clickId('btn-quick-add-supplier'); tagsOut.push('➕ إضافة مورد جديد'); return true;
            case 'baskool': clickId('btn-purchase-alsajana'); tagsOut.push('⚖️ حاسبة البسكول'); return true;
            case 'ai_prices': clickId('btn-purchase-ai-prices'); tagsOut.push('🤖 رادار الأسعار'); return true;
            case 'col_props': if (typeof openGridSettingsModal === 'function') openGridSettingsModal(); tagsOut.push('⚙️ خصائص الأعمدة'); return true;
            case 'add_row': if (typeof addRow === 'function') addRow(); tagsOut.push('➕ إضافة سطر صنف'); return true;
            case 'clear_payments': clickId('btn-clear-all-payments'); tagsOut.push('🗑️ مسح الدفعيات'); return true;
            case 'promissory': if (typeof previewCurrentPromissoryNote === 'function') previewCurrentPromissoryNote(); tagsOut.push('📄 معاينة الكمبيالة'); return true;
        }
        return false;
    }

    function performVoiceUndo() {
        const last = undoStack.pop();
        if (!last) {
            showHudUpdate('ℹ️ لا توجد عملية صوتية سابقة للتراجع عنها', '', [], false, 2500);
            return;
        }
        try { last.restoreFn(); } catch (_) {}
        showHudUpdate('↩️ تم التراجع بنجاح عن: ' + last.label, '', ['↩️ تراجع: ' + last.label], false, 3000);
    }

    // Greedy Non-Overlapping Multi-Entity Sliding-Window Span Extractor (Handles Scattered Order: Item + Vendor + Warehouse + Unit + Qty in 1 breath!)
    function extractScatteredMultiEntities(text, catalogs) {
        const cleaned = normAr(normalizeSpokenSteelAndDigits(text));
        const tokens = cleaned.split(/\s+/).filter(Boolean);
        if (tokens.length < 2) return null;
        const stopSingleWords = new Set(['طن','وزني','عددي','سيخه','سيخ','شيله','شوال','جوال','كرتونه','قطعه','كيس','كيلو','متر','سعر','كميه','عدد','جنيه','دولار','من','في','الي','على']);
        const candidates = [];
        const maxSpan = Math.min(6, tokens.length);
        for (let i = 0; i < tokens.length; i++) {
            for (let len = maxSpan; len >= 1; len--) {
                if (i + len > tokens.length) continue;
                const phrase = tokens.slice(i, i + len).join(' ');
                if (/^\d+(?:\.\d+)?(?:\s+\d+(?:\.\d+)?)*$/.test(phrase)) continue;
                if (len === 1 && (phrase.length < 3 || stopSingleWords.has(phrase))) continue;

                const minSc = len === 1 ? 0.87 : 0.84;
                const wTop = rankCandidates(phrase, catalogs.warehouses, w => w.name || '')[0];
                if (wTop && wTop.score >= minSc) candidates.push({ kind: 'warehouse', start: i, end: i + len - 1, len, score: wTop.score + len * 0.02, phrase, match: wTop });

                const iTop = rankCandidates(phrase, catalogs.items, it => it.name || '')[0];
                if (iTop && iTop.score >= minSc) candidates.push({ kind: 'item', start: i, end: i + len - 1, len, score: iTop.score + len * 0.02, phrase, match: iTop });

                const vTop = rankCandidates(phrase, catalogs.vendors, v => v.name || '')[0];
                if (vTop && vTop.score >= minSc) candidates.push({ kind: 'vendor', start: i, end: i + len - 1, len, score: vTop.score + len * 0.02, phrase, match: vTop });
            }
        }
        candidates.sort((a, b) => b.score - a.score || b.len - a.len);

        const used = new Array(tokens.length).fill(false);
        const pickedKinds = new Set();
        const picked = [];
        for (const c of candidates) {
            if (pickedKinds.has(c.kind)) continue;
            let overlap = false;
            for (let k = c.start; k <= c.end; k++) { if (used[k]) { overlap = true; break; } }
            if (overlap) continue;
            for (let k = c.start; k <= c.end; k++) used[k] = true;
            pickedKinds.add(c.kind);
            picked.push(c);
        }
        if (picked.length < 2) return null;

        const leftoverNums = [];
        for (let k = 0; k < tokens.length; k++) {
            if (!used[k] && /^\d+(?:\.\d+)?$/.test(tokens[k])) leftoverNums.push(parseFloat(tokens[k]));
        }
        return { picked, leftoverNums };
    }
    // ── Execute Structured Actions Array (Used by Cloud AI & Local Parser) ──
    function executeStructuredActions(actions, tagsOut) {
        let choices = null;
        for (const act of actions) {
            if (!act || !act.type) continue;
            if (act.type === 'vendor' && act.query) choices = applyVendorQuery(act.query, !!act.exact, tagsOut) || choices;
            else if (act.type === 'warehouse' && act.name) choices = applyWarehouseQuery(act.name, tagsOut) || choices;
            else if (act.type === 'description' && act.text) {
                const dEl = document.getElementById('hdr-description');
                if (dEl) { dEl.value = act.text; dEl.dispatchEvent(new Event('input', { bubbles: true })); flashFieldSuccess(dEl); tagsOut.push('📝 البيان: ' + act.text); }
            } else if (act.type === 'date' && act.iso) {
                const dtEl = document.getElementById('hdr-date');
                if (dtEl) { dtEl.value = act.iso; dtEl.dispatchEvent(new Event('change', { bubbles: true })); flashFieldSuccess(dtEl); tagsOut.push('📅 التاريخ: ' + act.iso); }
            } else if (act.type === 'currency' && act.code) {
                const cSel = document.getElementById('hdr-currency');
                const cBtn = document.getElementById('hdr-currency-toggle-btn');
                if (cSel) {
                    cSel.value = act.code === 'USD' ? 'USD' : 'SDG';
                    if (cBtn) { cBtn.textContent = cSel.value === 'USD' ? 'دولار' : 'جنيه'; cBtn.dataset.cur = cSel.value; }
                    cSel.dispatchEvent(new Event('change', { bubbles: true }));
                    tagsOut.push('💱 العملة: ' + (cSel.value === 'USD' ? 'دولار' : 'جنيه'));
                }
            } else if (act.type === 'exchange_rate' && act.amount) {
                const exEl = document.getElementById('hdr-exchange-rate');
                if (exEl) { exEl.value = act.amount; exEl.dataset.userEdited = '1'; if (typeof recalcAll === 'function') recalcAll(); flashFieldSuccess(exEl); tagsOut.push('💵 سعر الصرف: ' + act.amount); }
            } else if (act.type === 'cost_center' && act.query) {
                const ccSel = document.getElementById('hdr-cost-center');
                if (ccSel) {
                    const m = selectMatchingBankInSelect(ccSel, act.query);
                    if (m) tagsOut.push('🏷️ مركز الكلفة: ' + m);
                }
            } else if (act.type === 'item' && act.query) {
                choices = applyItemQuery(act.query, act.new_row !== false, tagsOut) || choices;
            } else if (act.type === 'unit' && act.name) {
                applyUnitName(act.name, tagsOut);
            } else if (act.type === 'quantity' && act.amount !== undefined) {
                applyRowNumber('quantity', Number(act.amount), tagsOut);
            } else if (act.type === 'price' && act.amount !== undefined) {
                applyRowNumber('price', Number(act.amount), tagsOut);
            } else if (act.type === 'extra_cost' && act.field) {
                applyExtraCost(act.field, act.amount !== undefined && act.amount !== null ? Number(act.amount) : null, tagsOut);
            } else if (act.type === 'allocation_mode') {
                if (typeof window.toggleLandedCostAllocationMode === 'function') window.toggleLandedCostAllocationMode();
                tagsOut.push('⚖️ تبديل طريقة التوزيع');
            } else if (act.type === 'payment_mode' && act.mode) {
                ensurePaymentPanelOpen(act.mode);
                tagsOut.push('💳 الدفع: ' + ({ credit:'آجل', cash:'نقدي', bank:'تحويل بنكي', cheque:'شيك' }[act.mode] || act.mode));
            } else if (act.type === 'cash_payment') {
                ensurePaymentPanelOpen('cash');
                if (act.amount !== undefined && act.amount !== null) {
                    const cAmt = document.getElementById('pay-cash-amount');
                    if (cAmt) { cAmt.value = act.amount; cAmt.dispatchEvent(new Event('input', { bubbles: true })); if (typeof onPaymentAmountInput === 'function') onPaymentAmountInput(); flashFieldSuccess(cAmt); tagsOut.push('💵 نقدي: ' + Number(act.amount).toLocaleString('en-US')); }
                }
                if (act.safe) { const m = selectMatchingBankInSelect(document.getElementById('hdr-payment-account'), act.safe); if (m) tagsOut.push('🗄️ الخزنة: ' + m); }
                if (act.ref) { const r = document.getElementById('pay-cash-ref'); if (r) { r.value = parseSpokenRefDigits(act.ref) || act.ref; flashFieldSuccess(r); } }
                if (act.note) { const nt = document.getElementById('pay-cash-note'); if (nt) { nt.value = act.note; flashFieldSuccess(nt); } }
            } else if (act.type === 'bank_transfer') {
                applyBankTransferAction(act, tagsOut);
            } else if (act.type === 'cheque_payment') {
                applyChequeAction(act, tagsOut);
            } else if (act.type === 'credit_due_date' && act.iso) {
                ensurePaymentPanelOpen('credit');
                const dueEl = document.getElementById('pay-credit-due-date');
                if (dueEl) { dueEl.value = act.iso; dueEl.dispatchEvent(new Event('change', { bubbles: true })); flashFieldSuccess(dueEl); tagsOut.push('📅 استحقاق الآجل: ' + act.iso); }
            } else if (act.type === 'command' && act.cmd) {
                executeScreenCommand(act.cmd, tagsOut);
            }
        }
        return choices;
    }

    // Normalize Multilingual Spoken Commands (English, Chinese 中文, French -> Canonical Arabic Tokens for 0ms Local Execution)
    function normalizeMultilingualToCanonical(raw) {
        let s = String(raw || '').trim();
        const exactLangSwitch = {
            'english': 'en', 'انجليزي': 'en', 'اللغه الانجليزيه': 'en', '英文': 'en', '英语': 'en',
            'chinese': 'zh', 'صيني': 'zh', 'اللغه الصينيه': 'zh', '中文': 'zh', '汉语': 'zh',
            'arabic': 'ar', 'عربي': 'ar', 'اللغه العربيه': 'ar', '阿拉伯语': 'ar'
        };
        const low = normAr(s);
        if (exactLangSwitch[low] || exactLangSwitch[s.toLowerCase()]) {
            return { switchLang: exactLangSwitch[low] || exactLangSwitch[s.toLowerCase()] };
        }
        // Chinese & English fast lexical bridge -> canonical Arabic triggers (Zero manual alert needed!)
        const lexMap = [
            [/^(?:undo|revert|撤销|撤回)$/i, 'تراجع'],
            [/^(?:save|submit|save invoice|保存|提交|保存发票)$/i, 'حفظ'],
            [/^(?:new|new invoice|新建|新发票)$/i, 'جديد'],
            [/^(?:delete|clear invoice|删除|清空)$/i, 'حذف'],
            [/^(?:print|delivery note|receipt note|打印|打印单据)$/i, 'اذن'],
            [/^(?:statement|account statement|对账单|账单)$/i, 'كشف حساب'],
            [/^(?:share|分享)$/i, 'مشاركه'],
            [/^(?:excel|export excel|导出表格|导出excel)$/i, 'تصدير اكسل'],
            [/^(?:back|go back|返回)$/i, 'رجوع'],
            [/^(?:exit|close|dashboard|退出|关闭)$/i, 'خروج'],
            [/^(?:previous|previous invoice|上一张)$/i, 'السابق'],
            [/^(?:next|next invoice|下一张)$/i, 'التالي'],
            [/^(?:add row|new row|添加行|新增一行)$/i, 'سطر جديد'],
            [/^(?:dollar|usd|美元|美金)$/i, 'دولار'],
            [/^(?:pound|sdg|苏丹镑|镑)$/i, 'جنيه'],
            [/^(?:credit|on account|赊账|挂账)$/i, 'اجل'],
            [/^(?:add transfer|new transfer|添加转账|新增转账)/i, 'اضافه تحويله'],
            [/^(?:add check|add cheque|new check|添加支票|新增支票)/i, 'اضافه شيك'],
            [/^(?:note|description|remark|备注|说明|摘要)\s*[:：]?\s*/i, 'بيان '],
            [/\b(?:supplier|vendor|customer|client)\b\s*[:：]?\s*/gi, 'المورد '],
            [/(?:供应商|客户)\s*[:：]?\s*/g, 'المورد '],
            [/\b(?:warehouse|store|depot)\b\s*[:：]?\s*/gi, 'المخزن '],
            [/(?:仓库|库房)\s*[:：]?\s*/g, 'المخزن '],
            [/\b(?:item|product)\b\s*[:：]?\s*/gi, 'الصنف '],
            [/(?:商品|品名|产品)\s*[:：]?\s*/g, 'الصنف '],
            [/\b(?:quantity|qty)\b\s*[:：]?\s*/gi, 'الكمية '],
            [/(?:数量)\s*[:：]?\s*/g, 'الكمية '],
            [/\b(?:price|unit price|rate)\b\s*[:：]?\s*/gi, 'السعر '],
            [/(?:价格|单价)\s*[:：]?\s*/g, 'السعر '],
            [/\b(?:unit)\b\s*[:：]?\s*/gi, 'الوحدة '],
            [/(?:单位)\s*[:：]?\s*/g, 'الوحدة '],
            [/\b(?:transport|shipping|freight|delivery)\b\s*[:：]?\s*/gi, 'ترحيل '],
            [/(?:运费|运输|搬运费)\s*[:：]?\s*/g, 'ترحيل '],
            [/\b(?:labor|labour|workers)\b\s*[:：]?\s*/gi, 'عمالة '],
            [/(?:人工|工费|装卸费)\s*[:：]?\s*/g, 'عمالة '],
            [/\b(?:tax|vat)\b\s*[:：]?\s*/gi, 'ضريبة '],
            [/(?:税|税费|增值税)\s*[:：]?\s*/g, 'ضريبة '],
            [/\b(?:discount)\b\s*[:：]?\s*/gi, 'خصم '],
            [/(?:折扣|优惠)\s*[:：]?\s*/g, 'خصم '],
            [/\b(?:addition|additions|extra)\b\s*[:：]?\s*/gi, 'إضافات '],
            [/(?:附加费|其他费用)\s*[:：]?\s*/g, 'إضافات '],
            [/\b(?:cash)\b\s*[:：]?\s*/gi, 'نقدي '],
            [/(?:现金)\s*[:：]?\s*/g, 'نقدي '],
            [/\b(?:bank transfer|transfer)\b\s*[:：]?\s*/gi, 'تحويلة '],
            [/(?:银行转账|转账)\s*[:：]?\s*/g, 'تحويلة '],
            [/\b(?:cheque|check)\b\s*[:：]?\s*/gi, 'شيك '],
            [/(?:支票)\s*[:：]?\s*/g, 'شيك '],
            [/\b(?:reference|ref)\b\s*[:：]?\s*/gi, 'رقم التحويلة '],
            [/(?:流水号|参考号|单号)\s*[:：]?\s*/g, 'رقم التحويلة '],
            [/\b(?:bank)\b\s*[:：]?\s*/gi, 'بنك '],
            [/(?:银行)\s*[:：]?\s*/g, 'بنك '],
            [/\b(?:tons?|metric tons?)\b/gi, 'طن عددي'],
            [/(?:吨)/g, 'طن عددي'],
            [/\b(?:bags?|sacks?)\b/gi, 'جوال'],
            [/(?:袋|包)/g, 'جوال'],
            [/\b(?:pieces?|pcs)\b/gi, 'قطعه'],
            [/(?:件|个|根)/g, 'سيخه'],
            [/\b(?:cartons?|boxes?)\b/gi, 'كرتونه'],
            [/(?:箱)/g, 'كرتونه']
        ];
        for (const [rx, rep] of lexMap) {
            s = s.replace(rx, rep);
        }
        return { text: s.trim() };
    }

    // ── Tier-1 0ms Deterministic & Cross-Catalog Preventive Router ──
    async function routePurchaseVoiceUtterance(rawTranscript) {
        const origRaw = String(rawTranscript || '').trim();
        if (!origRaw) return;
        const bridged = normalizeMultilingualToCanonical(origRaw);
        if (bridged.switchLang) {
            setVoicePilotLang(bridged.switchLang);
            return;
        }
        const raw = bridged.text || origRaw;
        const n = normAr(normalizeSpokenSteelAndDigits(raw));
        const tags = [];
        let choices = null;

        // Dedicated Isolated Handler for Financial Movement Screens (حركة مالية & حركة مالية مجمعة)
        if (IS_SCP_SCREEN || IS_MCP_SCREEN) {
            if (/^(?:تراجع|ارجع خطوه)$/.test(n)) { performVoiceUndo(); return; }
            if (/^(?:حفظ|اعتماد|حفظ السند)$/.test(n)) { const b = document.querySelector('#btn-save, button[onclick*="saveVoucher"], button[onclick*="submitVoucher"]'); if (b) b.click(); showHudUpdate('✅ حفظ السند المالي', raw, ['💾 حفظ السند'], false, 3000); return; }
            if (/^(?:جديد|سند جديد)$/.test(n)) { const b = document.querySelector('button[onclick*="resetForm"], button[onclick*="newVoucher"]'); if (b) b.click(); showHudUpdate('✅ سند جديد', raw, ['➕ سند جديد'], false, 3000); return; }
            if (/^(?:السابق|السند السابق)$/.test(n)) { if (typeof loadPreviousVoucher === 'function') loadPreviousVoucher(); else if (typeof navigateVoucher === 'function') navigateVoucher(-1); showHudUpdate('❯ السند السابق', raw, ['❯ السابق'], false, 2800); return; }
            if (/^(?:التالي|السند التالي)$/.test(n)) { if (typeof loadNextVoucher === 'function') loadNextVoucher(); else if (typeof navigateVoucher === 'function') navigateVoucher(1); showHudUpdate('❮ السند التالي', raw, ['❮ التالي'], false, 2800); return; }
            if (IS_SCP_SCREEN && /^(?:عكس|عكس الحسابات|تبديل الحسابات)$/.test(n) && typeof swapAccounts === 'function') { swapAccounts(); showHudUpdate('⇄ تم عكس الحسابات', raw, ['⇄ عكس الحسابات'], false, 2800); return; }
            if (/^(?:دولار|جنيه)$/.test(n)) { const c = document.getElementById('currency'); if (c) { c.value = n === 'دولار' ? 'USD' : 'SDG'; c.dispatchEvent(new Event('change', { bubbles: true })); showHudUpdate('✅ تغيير العملة', raw, ['💱 ' + c.value], false, 2800); return; } }
            const bayanFin = raw.match(/^(?:البيان|بيان|ملاحظه|ملاحظة)\s+([\s\S]+)$/i);
            if (bayanFin) {
                const dEl = document.getElementById(IS_SCP_SCREEN ? 'to-statement' : 'voucher-desc');
                if (dEl) { const prev = dEl.value; pushUndoSnapshot('البيان', () => { dEl.value = prev; }); dEl.value = bayanFin[1].trim(); dEl.dispatchEvent(new Event('input', { bubbles: true })); flashFieldSuccess(dEl); showHudUpdate('✅ تم تسجيل بيان الحركة المالية', raw, ['📝 البيان: ' + dEl.value], false, 3200); return; }
            }
            if (IS_SCP_SCREEN && /^(?:المستفيد|مستفيد)\s+/.test(n)) {
                const bEl = document.getElementById('beneficiary-name');
                if (bEl) { bEl.value = raw.replace(/^(?:المستفيد|مستفيد)\s+/i, '').trim(); flashFieldSuccess(bEl); showHudUpdate('✅ تم تسجيل المستفيد', raw, ['👨‍💼 ' + bEl.value], false, 3200); return; }
            }
            if (IS_SCP_SCREEN && /^(?:الى حساب|لصالح|استلام)\s+/.test(n)) {
                const q = raw.replace(/^(?:الى حساب|إلى حساب|لصالح|استلام)\s+/i, '').trim();
                const inp = document.getElementById('to-account-search');
                if (inp) { inp.value = q; inp.focus(); if (typeof filterAccountDropdown === 'function') filterAccountDropdown('to'); flashFieldSuccess(inp); showHudUpdate('✅ فلترة إلى حساب (استلام)', raw, ['📥 إلى حساب: ' + q], false, 3500); return; }
            }
            if (/^(?:من حساب|حساب الصرف|صرف)\s+/.test(n)) {
                const q = raw.replace(/^(?:من حساب|حساب الصرف|صرف)\s+/i, '').trim();
                const inp = document.getElementById(IS_SCP_SCREEN ? 'from-account-search' : 'main-account-search');
                if (inp) { inp.value = q; inp.focus(); if (typeof filterAccountDropdown === 'function') filterAccountDropdown(IS_SCP_SCREEN ? 'from' : 'main-account'); flashFieldSuccess(inp); showHudUpdate('✅ فلترة من حساب (صرف)', raw, ['📤 من حساب: ' + q], false, 3500); return; }
            }
            // Fallback narrative or account filter on financial movement screens
            if (raw.trim().split(/\s+/).length >= 4 && /(?:مقابل|دفعه|سداد|توريد|ايجار|منصرف|مرتب|عبر|بواسطه)/.test(n)) {
                const dEl = document.getElementById(IS_SCP_SCREEN ? 'to-statement' : 'voucher-desc');
                if (dEl) { const prev = dEl.value; pushUndoSnapshot('البيان', () => { dEl.value = prev; }); dEl.value = raw.trim(); dEl.dispatchEvent(new Event('input', { bubbles: true })); flashFieldSuccess(dEl); showHudUpdate('✅ تم توجيه الصيغة لخانة البيان تلقائياً', raw, ['📝 البيان: ' + dEl.value], false, 3400); return; }
            }
            const defAccInp = document.getElementById(IS_SCP_SCREEN ? (document.getElementById('from-account')?.value ? 'to-account-search' : 'from-account-search') : 'main-account-search');
            if (defAccInp) { defAccInp.value = raw.trim(); defAccInp.focus(); defAccInp.dispatchEvent(new Event('input', { bubbles: true })); flashFieldSuccess(defAccInp); showHudUpdate('🔍 فلترة الحساب المالي بالصوت', raw, ['🔍 ' + raw.trim()], false, 3500); return; }
        }

        // Ensure Editor View is visible if user speaks an invoice command from Hub
        const editorView = document.getElementById('purchase-editor-view') || document.getElementById('invoice-editor-view');
        if (editorView && window.getComputedStyle(editorView).display === 'none') {
            if (typeof showNewPurchaseEditor === 'function') showNewPurchaseEditor();
            else if (typeof showInvoiceEditor === 'function') showInvoiceEditor();
        }

        // 0a. Instant Voice Undo ("تراجع")
        if (/^(?:تراجع|ارجع خطوه|الغاء اخر امر|امسح اخر امر)$/.test(n)) {
            performVoiceUndo();
            return;
        }

        // 0. Check if user is answering a numbered Preventive Choice Pill ("رقم 1", "الاول", "ثاني", "2")
        if (pendingChoices && pendingChoices.length > 0) {
            const ordMap = { '1':0, 'واحد':0, 'الاول':0, 'اول':0, '2':1, 'اثنين':1, 'اتنين':1, 'الثاني':1, 'تاني':1, '3':2, 'ثلاثه':2, 'تلاته':2, 'الثالث':2, '4':3, 'اربعه':3, 'الرابع':3, '5':4, 'خمسه':4, 'الخامس':4 };
            const cleanOrd = n.replace(/^(?:رقم|خيار|الاختيار|اختر)\s+/, '').trim();
            if (Object.prototype.hasOwnProperty.call(ordMap, cleanOrd) && pendingChoices[ordMap[cleanOrd]]) {
                const picked = pendingChoices[ordMap[cleanOrd]];
                pendingChoices = null;
                picked.apply();
                return;
            }
        }

        // 1. Direct Single-Phrase Toolbar / Action Commands
        const exactCmdMap = [
            [/^(?:حفظ|احفظ|اعتماد|حفظ واعتماد|اعتمد الفاتوره|حفظ الفاتوره)$/, 'save'],
            [/^(?:جديد|فاتوره جديده|ابدا فاتوره جديده)$/, 'new'],
            [/^(?:حذف|مسح الفاتوره|احذف الفاتوره)$/, 'delete'],
            [/^(?:اذن|طباعه اذن|اطبع اذن|اذن استلام|طباعه|اطبع)$/, 'ezn'],
            [/^(?:كشف حساب|كشف مالي|طباعه كشف حساب)$/, 'statement'],
            [/^(?:مشاركه|افتح المشاركه)$/, 'share'],
            [/^(?:مشاركه واتساب|ارسال واتساب|ارسل واتساب)$/, 'share_wa'],
            [/^(?:مشاركه ايميل|ارسال ايميل)$/, 'share_email'],
            [/^(?:تصدير اكسل|اكسل)$/, 'export_excel'],
            [/^(?:طباعه حراريه|ايصال حراري)$/, 'print_thermal'],
            [/^(?:ملصقات باركود|طباعه باركود|طباعه ملصقات الباركود)$/, 'print_barcode'],
            [/^(?:رجوع|ارجع|للخلف)$/, 'back'],
            [/^(?:خروج|قفل الشاشه|اغلاق الشاشه|اقفل الشاشه|الرئيسيه|الشاشه الرئيسيه)$/, 'exit'],
            [/^(?:الفاتوره السابقه|السابق|السابقه)$/, 'prev_invoice'],
            [/^(?:الفاتوره التاليه|التالي|التاليه)$/, 'next_invoice'],
            [/^(?:استاذ|دفتر الاستاذ|استاذ المورد)$/, 'ledger'],
            [/^(?:اضافه مورد|مورد جديد)$/, 'add_vendor'],
            [/^(?:البسكول|بسكول|حاسبه البسكول)$/, 'baskool'],
            [/^(?:الاسعار|فحص الاسعار|رادار الاسعار)$/, 'ai_prices'],
            [/^(?:خصائص الاعمده|تخصيص الاعمده)$/, 'col_props'],
            [/^(?:سطر جديد|اضافه سطر|اضف سطر|صنف جديد)$/, 'add_row'],
            [/^(?:حذف الدفعيات|مسح الدفعيات)$/, 'clear_payments'],
            [/^(?:كمبياله|معاينه الكمبياله)$/, 'promissory']
        ];
        for (const [rx, cmd] of exactCmdMap) {
            if (rx.test(n)) {
                executeScreenCommand(cmd, tags);
                showHudUpdate('✅ تم تنفيذ الأمر الصوتي', raw, tags, false, 3500);
                return;
            }
        }

        // Auto-send mode voice switch
        if (/^(?:ارسال تلقائي|الارسال التلقائي|حفظ فقط|مستند استلام|اذن نصي|صوره الفاتوره|نص الفاتوره والرصيد)/.test(n)) {
            let mode = 'disabled';
            if (n.includes('مستند استلام')) mode = 'receipt_order_doc';
            else if (n.includes('اذن نصي')) mode = 'receipt_order_text';
            else if (n.includes('صوره الفاتوره')) mode = 'invoice_doc';
            else if (n.includes('نص الفاتوره')) mode = 'invoice';
            if (typeof window.selectPurchaseAutoSendOption === 'function') window.selectPurchaseAutoSendOption(mode);
            tags.push('⚙️ الإرسال التلقائي: ' + mode);
            showHudUpdate('✅ تم ضبط الإرسال التلقائي', raw, tags, false, 3500);
            return;
        }

        // 2. Explicit "بيان ..." / "ملاحظة ..." / "ملحوظة ..." (100% Locked to #hdr-description)
        const bayanMatch = raw.match(/^(?:البيان|بيان|ملاحظه|ملاحظة|الملاحظه|الملاحظة|ملحوظه|ملحوظة|الملحوظه|الملحوظة|اكتب بيان)\s+([\s\S]+)$/i);
        if (bayanMatch && bayanMatch[1].trim()) {
            const descTxt = bayanMatch[1].trim();
            const dEl = document.getElementById('hdr-description');
            if (dEl) {
                dEl.value = descTxt;
                dEl.dispatchEvent(new Event('input', { bubbles: true }));
                flashFieldSuccess(dEl);
                tags.push('📝 البيان: ' + descTxt);
                showHudUpdate('✅ تم تسجيل البيان في خانته', raw, tags, false, 3500);
                return;
            }
        }

        // 3. Currency & Exchange Rate
        if (/^(?:العمله\s+)?(?:دولار|بالدولار)$/.test(n) || /^(?:العمله\s+)?(?:جنيه|بالجنيه)$/.test(n)) {
            executeStructuredActions([{ type: 'currency', code: n.includes('دولار') ? 'USD' : 'SDG' }], tags);
            showHudUpdate('✅ تم تغيير عملة الفاتورة', raw, tags, false, 3200);
            return;
        }
        const fxMatch = n.match(/^(?:سعر الصرف|الصرف)\s+([\s\S]+)$/);
        if (fxMatch) {
            const amt = parseSpokenNumber(fxMatch[1]);
            if (amt) {
                executeStructuredActions([{ type: 'exchange_rate', amount: amt }], tags);
                showHudUpdate('✅ تم تحديث سعر الصرف', raw, tags, false, 3200);
                return;
            }
        }

        // 4. Date & Credit Due Date
        if (/^(?:تاريخ الاستحقاق|استحقاق)\s+/.test(n)) {
            const iso = parseSpokenDateIso(raw);
            if (iso) {
                executeStructuredActions([{ type: 'credit_due_date', iso }], tags);
                showHudUpdate('✅ تم ضبط تاريخ الاستحقاق', raw, tags, false, 3200);
                return;
            }
        }
        if (/^(?:التاريخ|تاريخ الفاتوره|تاريخ)\s+/.test(n)) {
            const iso = parseSpokenDateIso(raw);
            if (iso) {
                executeStructuredActions([{ type: 'date', iso }], tags);
                showHudUpdate('✅ تم ضبط تاريخ الفاتورة', raw, tags, false, 3200);
                return;
            }
        }

        // 5. Extra Costs (ترحيل / عمالة / إضافات / ضريبة / خصم / توزيع) — Supports multiple in one utterance!
        if (/(?:^|\s)(?:ترحيل|الترحيل|عماله|العماله|عتاله|اضافات|اضافه|الاضافات|ضريبه|الضريبه|خصم|الخصم|التوزيع|توزيع)(?:\s|$)/.test(n) &&
            !/^(?:اضافه تحويله|اضافه شيك|اضافه سطر|اضافه مورد|اضافه صنف)/.test(n)) {
            let matchedExtra = false;
            const extraDefs = [
                { rx: /(?:الترحيل|ترحيل)\s*([^\s]*(?:\s+(?:الف|مليون|ميه|مائه|و|\d+|عشر\w*|خمس\w*|ست\w*|سبع\w*|ثمان\w*|تمان\w*|تسع\w*|ثلاث\w*|تلات\w*|اربع\w*|اثنين|اتنين|نص|ربع))*)/g, kind: 'transport' },
                { rx: /(?:العماله|عماله|عتاله)\s*([^\s]*(?:\s+(?:الف|مليون|ميه|مائه|و|\d+|عشر\w*|خمس\w*|ست\w*|سبع\w*|ثمان\w*|تمان\w*|تسع\w*|ثلاث\w*|تلات\w*|اربع\w*|اثنين|اتنين|نص|ربع))*)/g, kind: 'labor' },
                { rx: /(?:الاضافات|اضافات|اضافه)\s*([^\s]*(?:\s+(?:الف|مليون|ميه|مائه|و|\d+|عشر\w*|خمس\w*|ست\w*|سبع\w*|ثمان\w*|تمان\w*|تسع\w*|ثلاث\w*|تلات\w*|اربع\w*|اثنين|اتنين|نص|ربع))*)/g, kind: 'additions' },
                { rx: /(?:الضريبه|ضريبه)\s*([^\s]*(?:\s+(?:الف|مليون|ميه|مائه|و|\d+|عشر\w*|خمس\w*|ست\w*|سبع\w*|ثمان\w*|تمان\w*|تسع\w*|ثلاث\w*|تلات\w*|اربع\w*|اثنين|اتنين|نص|ربع))*)/g, kind: 'tax' },
                { rx: /(?:الخصم|خصم)\s*([^\s]*(?:\s+(?:الف|مليون|ميه|مائه|و|\d+|عشر\w*|خمس\w*|ست\w*|سبع\w*|ثمان\w*|تمان\w*|تسع\w*|ثلاث\w*|تلات\w*|اربع\w*|اثنين|اتنين|نص|ربع))*)/g, kind: 'discount' }
            ];
            for (const def of extraDefs) {
                let m;
                while ((m = def.rx.exec(n)) !== null) {
                    matchedExtra = true;
                    const amt = m[1] ? parseSpokenNumber(m[1]) : null;
                    applyExtraCost(def.kind, amt, tags);
                }
            }
            if (/(?:^|\s)(?:التوزيع|توزيع)(?:\s|$)/.test(n)) {
                matchedExtra = true;
                if (typeof window.toggleLandedCostAllocationMode === 'function') window.toggleLandedCostAllocationMode();
                tags.push('⚖️ طريقة التوزيع');
            }
            if (matchedExtra) {
                showHudUpdate('✅ تم تطبيق المصروفات/الإضافات', raw, tags, false, 3500);
                return;
            }
        }

        // 6. Payment Panel Commands (آجل / نقدي / تحويلة / إضافة تحويلة / رقم التحويلة / البنك / شيك / إضافة شيك)
        if (/^(?:اجل|فاتوره اجله|على الحساب)$/.test(n)) {
            executeStructuredActions([{ type: 'payment_mode', mode: 'credit' }], tags);
            showHudUpdate('✅ تم تفعيل الدفع الآجل', raw, tags, false, 3200);
            return;
        }
        if (/^(?:اضافه تحويله|اضف تحويله|تحويله اخرى|تحويله تانيه|تحويله ثانيه|تحويله جديده)/.test(n)) {
            const rest = n.replace(/^(?:اضافه تحويله|اضف تحويله|تحويله اخرى|تحويله تانيه|تحويله ثانيه|تحويله جديده)\s*/, '');
            const act = { add_new: true };
            const amtM = rest.match(/(?:مبلغ\s+)?(\d[\d.]*)/);
            if (amtM) act.amount = parseFloat(amtM[1]);
            applyBankTransferAction(act, tags);
            showHudUpdate('✅ تمت إضافة سطر تحويلة جديد', raw, tags, false, 3500);
            return;
        }
        if (/^(?:اضافه شيك|اضف شيك|شيك اخر|شيك تاني|شيك ثاني|شيك جديد)/.test(n)) {
            applyChequeAction({ add_new: true }, tags);
            showHudUpdate('✅ تمت إضافة سطر شيك جديد', raw, tags, false, 3500);
            return;
        }
        if (/^(?:تحويله|تحويل بنكي|تحويل|بنكك)(?:\s|$)/.test(n) || /^(?:رقم التحويله|رقم الاشعار|اشعار)(?:\s|$)/.test(n)) {
            const act = { add_new: false };
            const refM = n.match(/(?:رقم التحويله|رقم الاشعار|اشعار|رقم)\s+([0-9\s\u0600-\u06FF]+?)(?=\s+(?:بنك|من حساب|الى بنك|مبلغ)|$)/);
            if (refM) act.ref = parseSpokenRefDigits(refM[1]);
            const bnkM = n.match(/(?:بنك|حساب)\s+([\u0600-\u06FF\s]+?)(?=\s+(?:مبلغ|رقم)|$)/);
            if (bnkM) act.bank = bnkM[1].trim();
            let amtTarget = n.replace(/(?:رقم التحويله|رقم الاشعار|اشعار)\s+\S+/g, '').replace(/(?:بنك|حساب)\s+[\u0600-\u06FF]+/g, '');
            const amtM = amtTarget.match(/(?:مبلغ\s+|تحويله\s+|تحويل\s+|بنكك\s+)([\d\s\u0600-\u06FF]+)/);
            if (amtM && !act.ref) {
                const parsedAmt = parseSpokenNumber(amtM[1]);
                if (parsedAmt !== null) act.amount = parsedAmt;
            } else {
                const explicitAmt = n.match(/مبلغ\s+([\d.]+|(?:[\u0600-\u06FF]+\s*){1,4})/);
                if (explicitAmt) {
                    const pa = parseSpokenNumber(explicitAmt[1]);
                    if (pa !== null) act.amount = pa;
                }
            }
            applyBankTransferAction(act, tags);
            showHudUpdate('✅ تم تحديث خانة التحويل البنكي', raw, tags, false, 3500);
            return;
        }
        if (/^(?:شيك|رقم الشيك)(?:\s|$)/.test(n)) {
            const act = { add_new: false };
            const noM = n.match(/(?:رقم الشيك|رقم)\s+([0-9\s\u0600-\u06FF]+?)(?=\s+(?:بنك|مبلغ|استحقاق)|$)/);
            if (noM) act.no = parseSpokenRefDigits(noM[1]);
            const bnkM = n.match(/(?:بنك)\s+([\u0600-\u06FF\s]+?)(?=\s+(?:مبلغ|رقم|استحقاق)|$)/);
            if (bnkM) act.bank = bnkM[1].trim();
            const explicitAmt = n.match(/(?:مبلغ|^شيك)\s+([\d.]+|(?:[\u0600-\u06FF]+\s*){1,4})/);
            if (explicitAmt && !/^شيك\s+رقم/.test(n)) {
                const pa = parseSpokenNumber(explicitAmt[1]);
                if (pa !== null) act.amount = pa;
            }
            applyChequeAction(act, tags);
            showHudUpdate('✅ تم تحديث خانة الشيك', raw, tags, false, 3500);
            return;
        }
        if (/^(?:نقدي|نقدا|كاش)(?:\s|$)/.test(n)) {
            const rest = n.replace(/^(?:نقدي|نقدا|كاش)\s*/, '');
            const amt = rest ? parseSpokenNumber(rest) : null;
            executeStructuredActions([{ type: 'cash_payment', amount: amt }], tags);
            showHudUpdate('✅ تم تحديث الدفع النقدي', raw, tags, false, 3500);
            return;
        }
        if (/^(?:بنك|البنك|اختر البنك|اختار البنك|حساب البنك)\s+/.test(n)) {
            const bName = n.replace(/^(?:بنك|البنك|اختر البنك|اختار البنك|حساب البنك)\s+/, '').trim();
            if (activePayContext === 'cheque') applyChequeAction({ bank: bName }, tags);
            else applyBankTransferAction({ bank: bName }, tags);
            showHudUpdate('✅ تم اختيار البنك', raw, tags, false, 3200);
            return;
        }
        if (/^(?:خزنه|الخزنه)\s+/.test(n)) {
            const sName = n.replace(/^(?:خزنه|الخزنه)\s+/, '').trim();
            executeStructuredActions([{ type: 'cash_payment', safe: sName }], tags);
            showHudUpdate('✅ تم اختيار الخزنة', raw, tags, false, 3200);
            return;
        }

        // 7a-0. Natural "[Number] + [Unit] + [Item]" (+ optional Unit/Price, e.g., "3 طن ماستر", "5 طن وزني سيخ 3 لينية", "15 شوال اسمنت عطبرة")
        const qtyUnitItemM = n.match(/^(\d+(?:\.\d+)?|(?:(?:واحد|واحده|اثنين|اتنين|ثلاث\w*|تلات\w*|اربع\w*|خمس\w*|ست\w*|سبع\w*|ثمان\w*|تمان\w*|تسع\w*|عشر\w*|حداشر|طناشر|خمستاشر|عشرين)\s*)+)\s+(طن عددي|طن وزني|طن|اطنان|سيخات|سيخه|شوال|شوالات|جوال|جوالات|شيله|شيلات|كرتونه|كراتين|قطعه|قطع|كيس|كيلو|لفه|ربطه)\s+([\u0600-\u06FF0-9\s]{2,})$/);
        if (qtyUnitItemM) {
            const qNum0 = parseSpokenNumber(qtyUnitItemM[1]);
            const uSpoken0 = qtyUnitItemM[2];
            const itemTail0 = qtyUnitItemM[3].trim();
            const cat0 = getPurchaseCatalogs();
            const iCheck0 = rankCandidates(itemTail0, cat0.items, it => it.name || '');
            if (qNum0 !== null && qNum0 > 0 && iCheck0.length > 0 && iCheck0[0].score >= 0.65) {
                choices = applyItemQuery(itemTail0, true, tags);
                applyUnitName(uSpoken0, tags);
                applyRowNumber('quantity', qNum0, tags);
                showHudUpdate('✅ تم تسجيل الصنف والوحدة والكمية', raw, tags, choices || false, 2800);
                return;
            }
        }

        // 7a. Keywordless "[Number] + [Unit]" (e.g., "5 طن", "5 طن وزني", "6 سيخات", "15 شوال", "10 شيلة", "20 كرتونة")
        const kwLessQtyUnit = n.match(/^(\d+(?:\.\d+)?|(?:(?:واحد|واحده|اثنين|اتنين|ثلاث\w*|تلات\w*|اربع\w*|خمس\w*|ست\w*|سبع\w*|ثمان\w*|تمان\w*|تسع\w*|عشر\w*|حداشر|طناشر|خمستاشر|ستاشر|عشرين|ثلاثين|اربعين|خمسين|ميه|مائه|ميتين|الف|نص|ربع|و)\s*)+)\s*(طن عددي|طن وزني|طن|اطنان|سيخات|سيخه|سيختين|شوال|شوالات|جوال|جوالات|شيله|شيلات|كرتونه|كراتين|قطعه|قطع|كيس|كيلو|متر|لتر|لفه|ربطه)$/);
        if (kwLessQtyUnit) {
            const qNum = parseSpokenNumber(kwLessQtyUnit[1]);
            if (qNum !== null && qNum > 0) {
                applyUnitName(kwLessQtyUnit[2], tags);
                applyRowNumber('quantity', qNum, tags);
                showHudUpdate('✅ تم التعرف التلقائي على الكمية والوحدة بدون كلمة مفتاحية', raw, tags, false, 3400);
                return;
            }
        }

        // 7b. Keywordless Bare Number / Currency Amount -> Smart Magnitude & Reference-Price Disambiguation (Price vs Quantity!)
        const bareNumVal = (/^(?:[\d.,]+|(?:(?:واحد|اثنين|اتنين|ثلاث\w*|تلات\w*|اربع\w*|خمس\w*|ست\w*|سبع\w*|ثمان\w*|تمان\w*|تسع\w*|عشر\w*|حداشر|طناشر|خمستاشر|عشرين|ثلاثين|اربعين|خمسين|ستين|سبعين|ثمانين|تسعين|ميه|مائه|ميتين|ثلاثم\w*|اربعم\w*|خمسم\w*|ستم\w*|سبعم\w*|ثمانم\w*|تسعم\w*|الف|الاف|الفين|مليون|ملايين|نص|ربع|جنيه|دولار|و)\s*)+)$/.test(n))
            ? parseSpokenNumber(n)
            : null;
        if (bareNumVal !== null && bareNumVal > 0) {
            const rId = getTargetPurchaseRowId(false);
            const rObj = (typeof rows !== 'undefined' && Array.isArray(rows)) ? rows.find(r => r.id === rId) : null;
            const itObj = (rObj && rObj.itemId) ? getPurchaseCatalogs().items.find(i => String(i.id) === String(rObj.itemId)) : null;
            const refP = itObj ? (parseFloat(itObj.lastPurchaseCost || itObj.costPrice || itObj.sellingPrice || itObj.price) || 0) : 0;
            const hasCurrencyWord = /\b(?:جنيه|دولار|الف|الاف|مليون)\b/.test(n);
            const isLikelyPrice = hasCurrencyWord || bareNumVal >= 1000 || (refP > 0 && bareNumVal >= refP * 0.3) || (rObj && parseFloat(rObj.quantity) > 0 && (!rObj.price || parseFloat(rObj.price) === 0));
            applyRowNumber(isLikelyPrice ? 'price' : 'quantity', bareNumVal, tags);
            showHudUpdate(isLikelyPrice ? '✅ تم التعرف التلقائي على السعر بالذكاء السياقي' : '✅ تم التعرف التلقائي على الكمية بالذكاء السياقي', raw, tags, false, 3200);
            return;
        }

        // 7. Explicit Quantity / Price / Unit Keywords (Supports both in one breath: "الكمية 5 السعر 10000")
        let handledRowField = false;
        const unitKwMatch = n.match(/(?:^|\s)(?:الوحده|وحده)\s+(طن عددي|طن وزني|سيخه|شيله|قطعه|كرتونه|جوال|كيس|كيلو|متر|لتر|صندوق|لفه|ربطه)/);
        if (unitKwMatch) {
            if (applyUnitName(unitKwMatch[1], tags)) handledRowField = true;
        }
        const qtyMatch = n.match(/(?:^|\s)(?:الكميه|كميه|العدد|عدد)\s+([\d.]+|(?:(?:واحد|اثنين|اتنين|ثلاث\w*|تلات\w*|اربع\w*|خمس\w*|ست\w*|سبع\w*|ثمان\w*|تمان\w*|تسع\w*|عشر\w*|ميه|مائه|ميتين|الف|نص|ربع|و)\s*)+)/);
        if (qtyMatch) {
            const qv = parseSpokenNumber(qtyMatch[1]);
            if (qv !== null && applyRowNumber('quantity', qv, tags)) handledRowField = true;
        }
        const priceMatch = n.match(/(?:^|\s)(?:السعر|سعر|بسعر)\s+([\d.]+|(?:(?:واحد|اثنين|اتنين|ثلاث\w*|تلات\w*|اربع\w*|خمس\w*|ست\w*|سبع\w*|ثمان\w*|تمان\w*|تسع\w*|عشر\w*|ميه|مائه|ميتين|ثلاثم\w*|اربعم\w*|خمسم\w*|ستم\w*|سبعم\w*|ثمانم\w*|تسعم\w*|الف|الاف|الفين|مليون|ملايين|نص|ربع|و)\s*)+)/);
        if (priceMatch) {
            const pv = parseSpokenNumber(priceMatch[1]);
            if (pv !== null && applyRowNumber('price', pv, tags)) handledRowField = true;
        }
        // Contextual "المبلغ ..." when inside bank/cheque/cash payment context
        const payAmtOnly = !handledRowField && n.match(/^(?:المبلغ|مبلغ)\s+([\s\S]+)$/);
        if (payAmtOnly) {
            const av = parseSpokenNumber(payAmtOnly[1]);
            if (av !== null) {
                if (activePayContext === 'bank') applyBankTransferAction({ amount: av }, tags);
                else if (activePayContext === 'cheque') applyChequeAction({ amount: av }, tags);
                else executeStructuredActions([{ type: 'cash_payment', amount: av }], tags);
                showHudUpdate('✅ تم تسجيل المبلغ في خانة الدفع النشطة', raw, tags, false, 3200);
                return;
            }
        }
        if (handledRowField && !/^(?:سيخ|اسمنت|حديد|صنف|مورد|مخزن)/.test(n)) {
            showHudUpdate('✅ تم تحديث بيانات سطر الصنف', raw, tags, false, 3200);
            return;
        }

        // 8. Explicit Prefix Routing ("المورد ...", "المخزن ...", "الصنف ...")
        if (/^(?:المورد|مورد|العميل|عميل)\s+/.test(n)) {
            choices = applyVendorQuery(raw, true, tags);
            showHudUpdate('✅ توجيه لخانة المورد', raw, tags, choices || false, 3800);
            return;
        }
        if (/^(?:المخزن|مخزن|مستودع)\s+/.test(n)) {
            choices = applyWarehouseQuery(raw, tags);
            showHudUpdate('✅ توجيه لخانة المخزن', raw, tags, choices || false, 3800);
            return;
        }
        if (/^(?:الصنف|صنف)\s+/.test(n)) {
            choices = applyItemQuery(raw, true, tags);
            showHudUpdate('✅ توجيه لخانة الصنف', raw, tags, choices || false, 3800);
            return;
        }

        // 9. Standalone Unit Detection WITHOUT keyword ("طن عددي", "طن وزني", "شيلة", "سيخة")
        const catalogs = getPurchaseCatalogs();
        const unitRanked = rankCandidates(n, catalogs.units, u => u);
        if (unitRanked.length > 0 && unitRanked[0].score >= 0.88 && n.split(/\s+/).length <= 3) {
            if (applyUnitName(unitRanked[0].name, tags)) {
                showHudUpdate('✅ تم اختيار الوحدة في خانتها تلقائياً', raw, tags, false, 3200);
                return;
            }
        }

        // 10. Compound Item + Unit + Qty (+ Price) in One Breath (e.g. "سيخ 3 لينية الأسعد طن عددي 560")
        let residualForCatalog = normalizeSpokenSteelAndDigits(raw);
        let inlineUnit = null, inlineNumbers = [];
        for (const uName of ['طن عددي', 'طن وزني', 'شيلة', 'شيله', 'سيخة', 'سيخه', 'كرتونة', 'كرتونه', 'جوال', 'قطعة', 'قطعه']) {
            const uNorm = normAr(uName);
            const rxU = new RegExp('(?:^|\\s)' + uNorm.replace(/\s+/g, '\\s+') + '(?:\\s|$)');
            if (rxU.test(normAr(residualForCatalog)) && normAr(residualForCatalog) !== uNorm) {
                inlineUnit = uName;
                residualForCatalog = normAr(residualForCatalog).replace(rxU, ' ').trim();
                break;
            }
        }
        // Extract spoken "5 طن في 727 ألف" / "5 في 727000" / trailing qty & price
        const multQtyPrice = residualForCatalog.match(/^(.*?)\s+(\d+(?:\.\d+)?)\s*(?:طن|شيله|شيلة|سيخه|سيخة|قطعه|قطعة|جوال|كرتونه|كرتونة)?\s+(?:في|×|\*|بسعر|سعر)\s+([\d.]+(?:\s*(?:الف|الاف|ألف|آلاف|مليون))?)(?:\s+(.*))?$/i);
        if (multQtyPrice) {
            residualForCatalog = (multQtyPrice[1] + ' ' + (multQtyPrice[4] || '')).trim();
            inlineNumbers.push(parseFloat(multQtyPrice[2]));
            const parsedP = parseSpokenNumber(multQtyPrice[3]);
            if (parsedP !== null) inlineNumbers.push(parsedP);
        } else {
            const trailingNumsMatch = residualForCatalog.match(/^(.*?(?:لينيه|لينية|مم|بوصه|بوصة|ماستر|الاسعد|الأسعد|عطبره|عطبرة|اسمنت|أسمنت|حديد|سيخ|صاج|مواسير|ماسوره|زاويه|كمر)[\u0600-\u06FF\s]*?)\s+(\d+(?:\.\d+)?)(?:\s+(?:سعر|بسعر)?\s*(\d+(?:\.\d+)?))?$/i);
            if (trailingNumsMatch) {
                residualForCatalog = trailingNumsMatch[1].trim();
                inlineNumbers.push(parseFloat(trailingNumsMatch[2]));
                if (trailingNumsMatch[3]) inlineNumbers.push(parseFloat(trailingNumsMatch[3]));
            }
        }

        // 10b. Scattered Multi-Entity Span Extraction (e.g. "سيخ 3 لينية محمد حسن عبد الله درة اللاماب طن عددي 5")
        const multi = extractScatteredMultiEntities(residualForCatalog, catalogs);
        if (multi && multi.picked.length >= 2) {
            const order = { vendor: 1, warehouse: 2, item: 3 };
            multi.picked.sort((a, b) => (order[a.kind] || 9) - (order[b.kind] || 9));
            for (const p of multi.picked) {
                if (p.kind === 'vendor') choices = applyVendorQuery(p.phrase, true, tags) || choices;
                else if (p.kind === 'warehouse') choices = applyWarehouseQuery(p.phrase, tags) || choices;
                else if (p.kind === 'item') choices = applyItemQuery(p.phrase, true, tags) || choices;
            }
            if (inlineUnit) applyUnitName(inlineUnit, tags);
            const allNums = inlineNumbers.concat(multi.leftoverNums);
            if (allNums.length >= 1) applyRowNumber('quantity', allNums[0], tags);
            if (allNums.length >= 2) applyRowNumber('price', allNums[1], tags);
            showHudUpdate('✅ تم تفكيك الجملة المبعثرة وتوجيه كل كيان لخانته بدقة 100%', raw, tags, choices || false, 4200);
            return;
        }

        // 11. Smart Cross-Catalog Preventive Classifier (VENDORS vs WAREHOUSES vs ITEMS — Zero Keyword Needed!)
        const vRank = rankCandidates(residualForCatalog, catalogs.vendors, v => v.name || '');
        const wRank = rankCandidates(residualForCatalog, catalogs.warehouses, w => w.name || '');
        const iRank = rankCandidates(residualForCatalog, catalogs.items, it => it.name || '');

        const bestV = vRank[0]?.score || 0;
        const bestW = wRank[0]?.score || 0;
        const bestI = iRank[0]?.score || 0;
        const topScore = Math.max(bestV, bestW, bestI);

        if (topScore >= 0.68) {
            if (bestW >= bestV && bestW >= bestI && bestW >= 0.72 && !inlineUnit && inlineNumbers.length === 0) {
                choices = applyWarehouseQuery(residualForCatalog, tags);
                showHudUpdate('✅ تم التعرف تلقائياً على المخزن', raw, tags, choices || false, 3600);
                return;
            }
            if (bestI >= bestV && bestI >= 0.68) {
                choices = applyItemQuery(residualForCatalog, true, tags);
                if (inlineUnit) applyUnitName(inlineUnit, tags);
                if (inlineNumbers.length >= 1) applyRowNumber('quantity', inlineNumbers[0], tags);
                if (inlineNumbers.length >= 2) applyRowNumber('price', inlineNumbers[1], tags);
                showHudUpdate('✅ تم التعرف تلقائياً على الصنف وتوجيهه لجدول الأصناف', raw, tags, choices || false, 3800);
                return;
            }
            if (bestV > bestI && bestV >= 0.68) {
                choices = applyVendorQuery(residualForCatalog, true, tags);
                showHudUpdate('✅ تم التعرف تلقائياً على المورد وتوجيهه لخانة المورد', raw, tags, choices || false, 3800);
                return;
            }
        }

        // 11b. Keywordless Narrative Description Detector ("صيغة البيان بدون كلمة بيان") — Only when topCatalogScore < 0.60 so zero collision with DB records!
        if (topScore < 0.60 && n.split(/\s+/).length >= 3 && /(?:توريد|شراء|بيع|مقابل|بواسطه|عباره عن|لصالح|مشروع|مستلم|تسليم|سائق|عربه|شاحنه|دفعه|تحت الحساب|بموجب|ترحيل بضاعه|عقد|فاتوره خاصه)/.test(n)) {
            const dEl = document.getElementById('hdr-description');
            if (dEl) {
                const prevD = dEl.value;
                pushUndoSnapshot('البيان', () => { dEl.value = prevD; });
                dEl.value = raw.trim();
                dEl.dispatchEvent(new Event('input', { bubbles: true }));
                flashFieldSuccess(dEl);
                tags.push('📝 البيان: ' + dEl.value);
                showHudUpdate('✅ تم التعرف على صيغة البيان وإضافتها لخانة البيان تلقائياً', raw, tags, false, 3600);
                return;
            }
        }

        // 12. Tier-2 Cloud Gemini AI Fallback (For Complex Colloquial / Multi-Field Sentences)
        showHudUpdate('🧠 الذكاء الاصطناعي يحلل الجملة ويوزع الحقول بدقة...', raw, [], false);
        try {
            const resp = await fetch('api/ai_purchase_voice_pilot.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    spoken: origRaw,
                    lang: voiceLang,
                    screen: IS_SALES_SCREEN ? 'sales' : 'purchase',
                    vendors: catalogs.vendors.map(v => v.name).filter(Boolean),
                    warehouses: catalogs.warehouses.map(w => w.name).filter(Boolean),
                    items: catalogs.items.map(i => i.name).filter(Boolean),
                    units: catalogs.units,
                    banks: catalogs.banks.map(b => b.text)
                })
            });
            const data = await resp.json();
            if (data && Array.isArray(data.actions) && data.actions.length > 0) {
                choices = executeStructuredActions(data.actions, tags);
                showHudUpdate('✅ تم توزيع الحقول بالذكاء الاصطناعي الوقائي', raw, tags, choices || false, 4200);
                return;
            }
        } catch (_) {}

        showHudUpdate('⚠️ لم يطابق سجل مسجل في شاشة المشتريات — أعد النطق أو اضغط (؟) للأمثلة', raw, [], false, 4200);
    }

    // ── Microphone Lifecycle (Continuous Smart Session Scoped Exclusively to Purchase Screen) ──
    function syncMicBtnState() {
        document.querySelectorAll('#pur-screen-ai-mic-btn, #sal-screen-ai-mic-btn, #scp-screen-ai-mic-btn, #mcp-screen-ai-mic-btn').forEach(btn => {
            btn.classList.toggle('is-listening', isListening);
            btn.setAttribute('aria-pressed', isListening ? 'true' : 'false');
        });
        const dot = document.getElementById('pur-vhud-dot');
        if (dot) dot.className = 'pur-vhud-dot' + (isListening ? ' is-live' : '');
    }

    function clearPilotTimers() {
        if (silenceAutoOffTimer) { clearTimeout(silenceAutoOffTimer); silenceAutoOffTimer = null; }
        if (interimFlushTimer) { clearTimeout(interimFlushTimer); interimFlushTimer = null; }
    }

    function stopVoicePilot() {
        clearPilotTimers();
        if (latestInterimText.trim()) {
            const leftover = latestInterimText.trim();
            latestInterimText = '';
            routePurchaseVoiceUtterance(leftover);
        }
        keepListening = false;
        isListening = false;
        if (recognition) {
            try { recognition.onend = null; recognition.stop(); } catch (_) {}
            recognition = null;
        }
        syncMicBtnState();
    }

    function armSilenceAutoOff(ms) {
        if (silenceAutoOffTimer) clearTimeout(silenceAutoOffTimer);
        silenceAutoOffTimer = setTimeout(() => {
            if (isListening) stopVoicePilot();
        }, ms || 12000);
    }

    function startVoicePilot() {
        if (!SpeechRec) {
            showHudUpdate('⚠️ المتصفح لا يدعم Web Speech API — استخدم Chrome أو Edge لتشغيل المايك الصوتي', '', [], false, 5000);
            return;
        }
        // Auto-sync voice language with active screen language (ar / en / zh) if user didn't explicitly lock another
        const curErpLang = localStorage.getItem('erp_lang');
        if (curErpLang && VOICE_LANG_MAP[curErpLang] && !localStorage.getItem('erp_voice_pilot_lang')) {
            voiceLang = curErpLang;
        }
        const activeFieldMic = document.querySelector('.mg-vf-mic-btn.is-listening');
        if (activeFieldMic) { try { activeFieldMic.click(); } catch (_) {} }

        latestInterimText = '';
        keepListening = true;
        isListening = true;
        syncMicBtnState();
        // 15-layer governance runs 100% silently in background (only red glowing mic indicator!). Auto-off after 5s if no speech starts, 3s after speech stops!
        armSilenceAutoOff(5000);

        const launchRec = () => {
            if (!keepListening) return;
            const rec = new SpeechRec();
            recognition = rec;
            rec.lang = (VOICE_LANG_MAP[voiceLang] && VOICE_LANG_MAP[voiceLang].bcp) || 'ar-SA';
            rec.continuous = true;
            rec.interimResults = true;
            rec.maxAlternatives = 5;

            const pickBestPilotAlt = (resItem) => {
                if (!resItem || !resItem.length) return '';
                if (window.MgMathematicalVoiceDSP && typeof window.MgMathematicalVoiceDSP.selectBestHypothesis === 'function') {
                    return window.MgMathematicalVoiceDSP.selectBestHypothesis(resItem, null, Boolean(resItem.isFinal)).transcript;
                }
                let bestTxt = (resItem[0] && resItem[0].transcript) ? resItem[0].transcript.trim() : '';
                if (resItem.length <= 1) return bestTxt;
                let bestSc = -1;
                const catalogs = getPurchaseCatalogs();
                for (let k = 0; k < Math.min(resItem.length, 5); k++) {
                    const cand = (resItem[k] && resItem[k].transcript) ? resItem[k].transcript.trim() : '';
                    if (!cand) continue;
                    const cHat = (typeof resItem[k].confidence === 'number' && resItem[k].confidence > 0) ? resItem[k].confidence : Math.exp(-0.11 * k);
                    const nCand = normAr(normalizeSpokenSteelAndDigits(cand));
                    let catHit = 0;
                    if (/(?:مورد|عميل|مخزن|مستودع|صنف|سيخ|لينيه|اسمنت|طن|شيله|كميه|سعر|حفظ|كاش|تحويل|بنكك|شيك)/.test(nCand)) catHit += 0.35;
                    if (/\b\d+\b/.test(nCand)) catHit += 0.2;
                    for (let idx = 0; idx < Math.min(catalogs.items.length, 80); idx++) {
                        const iname = normAr(catalogs.items[idx]?.name || '');
                        if (iname && iname.length >= 3 && nCand.includes(iname)) { catHit += 0.45; break; }
                    }
                    const sc = (0.4 * cHat) + catHit;
                    if (sc > bestSc) { bestSc = sc; bestTxt = cand; }
                }
                return bestTxt;
            };

            rec.onresult = (event) => {
                // Reset 3-second silence auto-off timer on every speech packet!
                armSilenceAutoOff(3000);
                if (interimFlushTimer) { clearTimeout(interimFlushTimer); interimFlushTimer = null; }

                let interim = '';
                for (let i = event.resultIndex; i < event.results.length; i++) {
                    const res = event.results[i];
                    const txt = pickBestPilotAlt(res);
                    if (res.isFinal) {
                        latestInterimText = '';
                        if (txt) {
                            if (/^(?:ايقاف المايك|اغلاق المايك|اقفل المايك|توقف|stop mic|stop listening|关闭麦克风|停止)$/.test(normAr(txt))) {
                                latestInterimText = '';
                                stopVoicePilot();
                                return;
                            }
                            routePurchaseVoiceUtterance(txt);
                        }
                    } else {
                        interim += ' ' + txt;
                    }
                }
                latestInterimText = interim.trim();
                if (latestInterimText) {
                    const trEl = document.getElementById('pur-vhud-transcript');
                    if (trEl) trEl.textContent = '«' + latestInterimText + ' ...»';
                    // Live Interim Execution During Speech: if speaker pauses 1.3s mid-sentence while Chrome holds interim words, force segment commit immediately!
                    interimFlushTimer = setTimeout(() => {
                        if (keepListening && latestInterimText && recognition === rec) {
                            try { rec.stop(); } catch (_) {} // fires final onresult or onend -> instant execution while continuing to listen until 3s silence!
                        }
                    }, 1300);
                }
            };

            rec.onerror = (e) => {
                if (e && (e.error === 'not-allowed' || e.error === 'service-not-allowed' || e.error === 'audio-capture')) {
                    stopVoicePilot();
                    showHudUpdate('⚠️ تعذر الوصول للمايكروفون — يرجى السماح بالمايك من أيقونة القفل بجوار الرابط', '', [], false, 5000);
                }
            };

            rec.onend = () => {
                if (keepListening) {
                    setTimeout(() => { if (keepListening) { try { launchRec(); } catch (_) { stopVoicePilot(); } } }, 180);
                } else {
                    isListening = false;
                    syncMicBtnState();
                }
            };

            try { rec.start(); } catch (_) { stopVoicePilot(); }
        };

        launchRec();
    }

    window.togglePurchaseScreenAiVoicePilot = function (ev) {
        if (ev) { ev.preventDefault(); ev.stopPropagation(); }
        if (isListening) {
            stopVoicePilot();
            showHudUpdate('⏹️ تم إيقاف المايك الصوتي مؤقتاً', '', [], false, 2200);
        } else {
            startVoicePilot();
        }
    };

    window.toggleDedicatedScreenAiVoicePilot = window.togglePurchaseScreenAiVoicePilot;

    // Keyboard shortcut Alt+M on the 4 governed screens to toggle Dedicated Screen AI Mic instantly
    document.addEventListener('keydown', (e) => {
        if (e.altKey && (e.key === 'm' || e.key === 'M' || e.key === 'ة')) {
            const btn = document.querySelector('#pur-screen-ai-mic-btn, #sal-screen-ai-mic-btn, #scp-screen-ai-mic-btn, #mcp-screen-ai-mic-btn');
            if (btn) {
                e.preventDefault();
                window.togglePurchaseScreenAiVoicePilot();
            }
        }
    });
    window.addEventListener('pagehide', stopVoicePilot);
})();
