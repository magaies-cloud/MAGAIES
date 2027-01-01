/* Universal AI Voice Field Filter 2027 — Unified Zero-Motion Jewel Mic + Strict DB-Only Hybrid AI + Spoken-Word Color Highlighter */
(function () {
    if (window.__MG_VOICE_FIELD_FILTER_INIT__) return;
    window.__MG_VOICE_FIELD_FILTER_INIT__ = true;

    const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
    const MIC_SVG = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" x2="12" y1="19" y2="22"/></svg>';

    function normAr(s) {
        return String(s || '')
            .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
            .replace(/[أإآٱ]/g, 'ا')
            .replace(/[ىئ]/g, 'ي')
            .replace(/ة/g, 'ه')
            .replace(/ؤ/g, 'و')
            .replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)))
            .replace(/[.,،؛:?؟!"'()[\]{}]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim()
            .toLowerCase();
    }

    function phoneticAr(s) {
        return normAr(s)
            .replace(/\bال/g, '')
            .replace(/[قغك]/g, 'ك')
            .replace(/[ضظذزد]/g, 'د')
            .replace(/[ثسص]/g, 'س')
            .replace(/[طت]/g, 'ت')
            .replace(/[حخه]/g, 'ه')
            .replace(/ع/g, 'ا')
            .replace(/(.)\1+/g, '$1');
    }

    function cleanSpokenQuery(raw) {
        let s = String(raw || '').trim().replace(/[.,،؛:?؟!]+$/g, '').trim();
        s = s.replace(/^(?:ابحث\s+عن|بحث\s+عن|ابحث|بحث|فلتر|فلترة|صفّي|صفي|هات|جيب|شوف\s+لي|افتح|اعرض|العميل|عميل|المورد|مورد|الصنف|صنف|حساب|الحساب|مخزن|المخزن|اسم|اسمه)\s+/i, '').trim();
        const numMap = { 'واحد': '1', 'اتنين': '2', 'اثنين': '2', 'تلاته': '3', 'تلاتة': '3', 'ثلاثه': '3', 'ثلاثة': '3', 'اربعه': '4', 'أربعة': '4', 'خمسه': '5', 'خمسة': '5', 'سته': '6', 'ستة': '6', 'سبعه': '7', 'سبعة': '7', 'تمانية': '8', 'ثمانية': '8', 'تسعه': '9', 'تسعة': '9', 'عشره': '10', 'عشرة': '10', 'طناشر': '12', 'اثنا عشر': '12', 'ستة عشر': '16', 'سطاشر': '16' };
        return s.split(/\s+/).map(w => numMap[normAr(w)] || w).join(' ').trim();
    }

    function levenshtein(a, b) {
        if (!a) return b.length;
        if (!b) return a.length;
        const m = a.length, n = b.length;
        const dp = Array.from({ length: m + 1 }, (_, i) => [i]);
        for (let j = 1; j <= n; j++) dp[0][j] = j;
        for (let i = 1; i <= m; i++) {
            for (let j = 1; j <= n; j++) {
                dp[i][j] = a[i - 1] === b[j - 1] ? dp[i - 1][j - 1] : 1 + Math.min(dp[i - 1][j], dp[i][j - 1], dp[i - 1][j - 1]);
            }
        }
        return dp[m][n];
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

    function isPaymentAmountField(el) {
        const meta = ((el.id || '') + ' ' + (el.name || '') + ' ' + (el.className || '') + ' ' + (el.placeholder || '')).toLowerCase();
        if (/qty|quantity|price|rate|t-transport|t-labor|tax-amt|discount|addition-amt|pay-credit-amount|subtotal|grand-total|amount-local|amount-foreign/.test(meta)) return false;
        return /(pay-cash-amount|bt-amount-input|ch-amount-input|cash-amount|transfer-amount|cheque-amount|check-amount|voucher-amount|opening[-_]?bal|init[-_]?bal|credit[-_]?limit|max[-_]?credit|مبلغ\s*الكاش|مبلغ\s*التحويل|مبلغ\s*الشيك|الرصيد\s*الافتتاحي|حد\s*الائتمان)/.test(meta);
    }

    function isPaymentRefOrPhoneField(el) {
        const meta = ((el.id || '') + ' ' + (el.name || '') + ' ' + (el.className || '') + ' ' + (el.placeholder || '')).toLowerCase();
        if (/sgov-bourse-wa|saas-mgv-wa|inv-number|serial|password|otp|pin|email/.test(meta)) return false;
        return /(pay-cash-ref|bt-ref-input|ch-no-input|mobile-transfer-no|transfer[-_]?ref|transfer[-_]?no|cheque[-_]?no|check[-_]?no|ref[-_]?no|رقم\s*المرجع|رقم\s*التحويل|رقم\s*الشيك|واتساب|whatsapp|cust[-_]?phone|supp[-_]?phone|supplier[-_]?phone|customer[-_]?phone|phone|mobile|رقم\s*الهاتف|رقم\s*الجوال)/.test(meta);
    }

    function parseSpokenArabicAmount(raw) {
        let s = String(raw || '').replace(/[٠-٩]/g, d => String(d.charCodeAt(0) - 0x0660)).replace(/[۰-۹]/g, d => String(d.charCodeAt(0) - 0x06F0)).replace(/[,،]/g, '').trim();
        if (!s) return '';
        if (/^\d+(?:\.\d+)?$/.test(s)) return s;
        const unitMap = { 'صفر':0,'واحد':1,'واحده':1,'اثنين':2,'اتنين':2,'اثنان':2,'ثلاثه':3,'تلاته':3,'اربعه':4,'خمسه':5,'سته':6,'سبعه':7,'ثمانيه':8,'تمانيه':8,'تسعه':9,'عشره':10,'احد عشر':11,'احداشر':11,'حداشر':11,'اثنا عشر':12,'اتناشر':12,'طناشر':12,'ثلاثه عشر':13,'تلاتاشر':13,'اربعه عشر':14,'اربعتاشر':14,'خمسه عشر':15,'خمستاشر':15,'سته عشر':16,'ستاشر':16,'سطاشر':16,'سبعه عشر':17,'سبعتاشر':17,'ثمانيه عشر':18,'تمنتاشر':18,'تسعه عشر':19,'تسعتاشر':19,'عشرين':20,'عشرون':20,'ثلاثين':30,'تلاتين':30,'ثلاثون':30,'اربعين':40,'اربعون':40,'خمسين':50,'خمسون':50,'ستين':60,'ستون':60,'سبعين':70,'سبعون':70,'ثمانين':80,'تمانين':80,'ثمانون':80,'تسعين':90,'تسعون':90,'ميه':100,'مايه':100,'مئه':100,'مائه':100,'ميتين':200,'مايتين':200,'مائتين':200,'مئتين':200,'ثلاثمئه':300,'تلاتميه':300,'ثلاثميه':300,'ثلاثمايه':300,'ثلاثمائه':300,'اربعمئه':400,'اربعميه':400,'اربعمايه':400,'اربعمائه':400,'خمسمئه':500,'خمسميه':500,'خمسمايه':500,'خمسمائه':500,'ستمئه':600,'ستميه':600,'ستمايه':600,'ستمائه':600,'سبعمئه':700,'سبعميه':700,'سبعمايه':700,'سبعمائه':700,'ثمانمئه':800,'تمنميه':800,'ثمانميه':800,'ثمانمايه':800,'تمنمايه':800,'ثمانمائه':800,'تسعمئه':900,'تسعميه':900,'تسعمايه':900,'تسعمائه':900 };
        const norm = normAr(s).replace(/\bو(?=[\u0600-\u06FF\d])/g, ' ');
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
                if (total >= 1000000 && current === 0) { total += 250000; hasNum = true; continue; }
                if (total >= 1000 && current === 0) { total += 250; hasNum = true; continue; }
                current += 0.25; hasNum = true; continue;
            }
            if (Object.prototype.hasOwnProperty.call(unitMap, w)) { current += unitMap[w]; hasNum = true; continue; }
            if (i + 1 < words.length && Object.prototype.hasOwnProperty.call(unitMap, w + ' ' + words[i + 1])) { current += unitMap[w + ' ' + words[i + 1]]; i++; hasNum = true; continue; }
        }
        total += current;
        if (hasNum && total >= 0) return String(Math.round(total * 100) / 100);
        const fallback = s.replace(/[^0-9.]/g, '');
        return fallback || '';
    }

    function parseSpokenRefDigits(raw) {
        let s = String(raw || '').replace(/[٠-٩]/g, d => String(d.charCodeAt(0) - 0x0660)).replace(/[۰-۹]/g, d => String(d.charCodeAt(0) - 0x06F0));
        const dMap = { 'صفر':'0','واحد':'1','اثنين':'2','اتنين':'2','اثنان':'2','ثلاثه':'3','تلاته':'3','اربعه':'4','خمسه':'5','سته':'6','سبعه':'7','ثمانيه':'8','تمانيه':'8','تسعه':'9' };
        const norm = normAr(s).split(/\s+/).map(w => Object.prototype.hasOwnProperty.call(dMap, w) ? dMap[w] : w).join('');
        const digits = norm.replace(/[^0-9a-zA-Z\-+]/g, '');
        return digits || s.replace(/\s+/g, '').trim();
    }

    function getFieldKind(el) {
        if (isPaymentAmountField(el)) return 'pay_amount';
        if (isPaymentRefOrPhoneField(el)) return 'pay_ref';
        const meta = ((el.id || '') + ' ' + (el.name || '') + ' ' + (el.className || '') + ' ' + (el.placeholder || '')).toLowerCase();
        if (/description|note|memo|remark|بيان|ملاحظ|ملحوظ|تفاصيل|وصف|شرح/.test(meta)) return 'notes';
        if (/item|product|sku|صنف|أصناف|اصناف|بضاعة|منتج|مادة|باركود/.test(meta)) return 'item';
        if (/supplier|vendor|مورد/.test(meta)) return 'supplier';
        if (/customer|client|عميل|زبون/.test(meta)) return 'customer';
        if (/account|ledger|gl-|أستاذ|استاذ|حساب|طرف|شريك|جهة|party/.test(meta)) return 'account';
        if (/warehouse|store|مخزن|مستودع/.test(meta)) return 'warehouse';
        if (/safe|bank|treasury|خزينة|خزنة|بنك/.test(meta)) return 'treasury';
        return 'generic';
    }

    function readLSJson(key) {
        const out = [];
        const keys = [key];
        try { if (typeof window.getTenantKey === 'function') keys.unshift(window.getTenantKey(key)); } catch (_) {}
        for (const k of keys) {
            try {
                const raw = localStorage.getItem(k);
                if (!raw) continue;
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed) && parsed.length) return parsed;
            } catch (_) {}
        }
        return out;
    }

    function collectCandidateNames(el) {
        const kind = getFieldKind(el);
        const names = [];
        const add = v => { if (v && typeof v === 'string' && v.trim().length > 1) names.push(v.trim()); };
        const pull = arr => { if (Array.isArray(arr)) arr.forEach(x => x && !x.deleted && !x.isDeleted && add(x.name || x.title || x.label || x.accountName || x.companyName)); };
        try {
            const db = window.DB || window.appData || window.masterData || {};
            if (kind === 'item') {
                pull(db.items); pull(db.products); pull(window.ITEMS); pull(window.allItems); pull(readLSJson('erp_items_v1'));
            } else if (kind === 'supplier') {
                pull(db.suppliers); pull(window.SUPPLIERS); pull(window.VENDORS); pull(window.allSuppliers); pull(readLSJson('erp_suppliers_v1'));
                if (!names.length) pull(window.CUSTOMERS);
            } else if (kind === 'customer') {
                pull(db.customers); pull(window.CUSTOMERS); pull(window.allCustomers); pull(readLSJson('erp_customers_v1'));
                // Purchase page reuses hdr-customer-search for suppliers!
                if (/مورد/.test(el.placeholder || '') || /purchase/i.test(location.pathname)) {
                    pull(db.suppliers); pull(window.SUPPLIERS); pull(readLSJson('erp_suppliers_v1'));
                }
            } else if (kind === 'warehouse') {
                pull(db.warehouses); pull(window.WAREHOUSES); pull(readLSJson('erp_warehouses_v1'));
            } else if (kind === 'treasury') {
                pull(db.safes); pull(db.banks); pull(window.SAFES); pull(window.BANKS); pull(readLSJson('erp_safes_v1')); pull(readLSJson('erp_banks_v1'));
            } else {
                pull(db.customers); pull(db.suppliers); pull(db.accounts); pull(db.items); pull(db.banks); pull(db.safes);
                pull(window.CUSTOMERS); pull(window.SUPPLIERS); pull(window.ITEMS); pull(window.ACCOUNTS); pull(window.allAccounts);
                pull(readLSJson('erp_customers_v1')); pull(readLSJson('erp_suppliers_v1')); pull(readLSJson('erp_items_v1')); pull(readLSJson('erp_accounts_v1'));
            }
            if (el.list && el.list.options) Array.from(el.list.options).forEach(o => add(o.value || o.textContent));
            const drop = el.parentElement && el.parentElement.querySelector('.custom-dropdown-list, .autocomplete-list, #autocomplete-list');
            if (drop) drop.querySelectorAll('.dropdown-item, li').forEach(node => {
                const t = (node.dataset.name || node.querySelector('.acc-name-text, .item-name, strong, span')?.textContent || node.textContent || '').trim();
                if (t && !/لا يوجد/.test(t)) add(t.split('\n')[0].trim());
            });
        } catch (_) {}
        return Array.from(new Set(names));
    }

    function tokenMatchesCandWord(qTokNorm, qTokPhon, candNorm, candWords, candOrigWords) {
        if (!qTokNorm) return null;
        if (candNorm.includes(qTokNorm)) return qTokNorm;
        for (let i = 0; i < candWords.length; i++) {
            const cw = candWords[i];
            if (cw.includes(qTokNorm)) return candOrigWords[i] || qTokNorm;
            const cPhon = phoneticAr(cw);
            const lSim = 1 - levenshtein(qTokNorm, cw) / Math.max(qTokNorm.length, cw.length, 1);
            const pSim = 1 - levenshtein(qTokPhon, cPhon) / Math.max(qTokPhon.length, cPhon.length, 1);
            const bSim = bigramSim(qTokPhon, cPhon);
            if (Math.max(lSim, pSim * 0.96, bSim * 0.94) >= 0.72) return candOrigWords[i] || qTokNorm;
        }
        return null;
    }

    // Strict DB-Only AI Resolver:
    // - Notes/Description ('notes') accepts ANY speech freely.
    // - Data-backed fields (customers, suppliers, items, banks, accounts) keep ONLY words/tokens that actually exist in DB records!
    //   e.g. DB has "مهدي محمد مكي عبد الكريم", user says "مهدي مكي عبد الكريم" -> returns "مهدي مكي عبد الكريم" (all match non-contiguously).
    //   e.g. DB has "محمد", NO "حسن", user says "محمد حسن" -> returns "محمد" ONLY.
    //   e.g. user talks aside "اليوم يوم عرفة" -> returns "" (rejected, nothing written!).
    function isMasterDataEntryInput(el) {
        if (/master-data\.php/i.test(location.pathname)) {
            const hay = ((el.id || '') + ' ' + (el.className || '') + ' ' + (el.placeholder || '')).toLowerCase();
            if (!/search|filter|بحث|فلتر/.test(hay)) return true;
        }
        return Boolean(el.closest('#add-customer-modal, #add-supplier-modal, #add-item-modal, #item-modal, #customer-modal, #supplier-modal, .master-entry-form'));
    }

    function aiRefineLocal(el, spoken) {
        const kind = getFieldKind(el);
        if (kind === 'pay_amount') {
            const num = parseSpokenArabicAmount(spoken);
            return { query: num, matchedTokens: [], exactHit: Boolean(num), rejected: !num, freeText: true, candidates: [] };
        }
        if (kind === 'pay_ref') {
            const ref = parseSpokenRefDigits(spoken);
            return { query: ref, matchedTokens: [], exactHit: Boolean(ref), rejected: !ref, freeText: true, candidates: [] };
        }
        const isFree = kind === 'notes' || isMasterDataEntryInput(el);
        const clean = isFree ? String(spoken || '').replace(/[.,،؛:?؟!]+$/g, '').trim() : cleanSpokenQuery(spoken);
        if (!clean) return { query: '', matchedTokens: [], exactHit: false, rejected: false, freeText: isFree, candidates: [] };
        if (isFree) return { query: clean, matchedTokens: [], exactHit: true, rejected: false, freeText: true, candidates: [] };

        const candidates = collectCandidateNames(el);
        if (!candidates.length) {
            // If DB list is empty on a new/blank tenant, allow clean search ONLY if user typed/spoke short non-chatter or return empty for strict fields
            return { query: clean, matchedTokens: clean.split(/\s+/), exactHit: true, rejected: false, freeText: false, candidates: [] };
        }

        const rawTokens = clean.split(/\s+/).filter(Boolean);
        const stopWords = new Set(['من', 'في', 'الى', 'على', 'عن', 'و', 'او', 'ال']);
        const tokens = rawTokens.filter(t => !stopWords.has(normAr(t)));
        if (!tokens.length) return { query: '', matchedTokens: [], exactHit: false, rejected: true, freeText: false, candidates };

        const parsedCands = candidates.map(c => {
            const cNorm = normAr(c);
            return { orig: c, cNorm, cWords: cNorm.split(' ').filter(Boolean), oWords: c.split(/\s+/).filter(Boolean) };
        });

        // Score every candidate against all spoken tokens (supports non-contiguous multi-word matches!)
        let bestCand = null, bestMatches = [];
        for (const c of parsedCands) {
            const matchedHere = [];
            for (const tok of tokens) {
                const tn = normAr(tok), tp = phoneticAr(tok);
                const hit = tokenMatchesCandWord(tn, tp, c.cNorm, c.cWords, c.oWords);
                if (hit) matchedHere.push(c.cNorm.includes(tn) ? tok : hit);
            }
            if (matchedHere.length > bestMatches.length) {
                bestMatches = matchedHere;
                bestCand = c;
                if (matchedHere.length === tokens.length) break;
            }
        }

        if (bestMatches.length === 0) {
            return { query: '', matchedTokens: [], exactHit: false, rejected: true, freeText: false, candidates };
        }

        // Preserve original clean token when directly included in best candidate, else AI-corrected word from candidate
        const finalTokens = Array.from(new Set(bestMatches));
        const finalQuery = finalTokens.join(' ');
        const fullExact = bestMatches.length === tokens.length;
        return { query: finalQuery, matchedTokens: finalTokens, exactHit: fullExact, rejected: false, freeText: false, candidates };
    }

    async function aiRefineCloudGemini(el, spoken, candidates) {
        try {
            const ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
            const t = ctrl ? setTimeout(() => ctrl.abort(), 3200) : null;
            const r = await fetch('api/ai_voice_field_resolve.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                signal: ctrl ? ctrl.signal : undefined,
                body: JSON.stringify({ spoken, fieldKind: getFieldKind(el), candidates: candidates.slice(0, 140) })
            }).then(x => x.json()).catch(() => null);
            if (t) clearTimeout(t);
            if (r && r.success && r.query && typeof r.query === 'string') {
                const q = r.query.trim();
                if (!q) return null;
                // Strictly verify Cloud Gemini output actually matches >=1 DB record!
                const verified = aiRefineLocal(el, q);
                return verified.rejected ? null : verified;
            }
        } catch (_) {}
        return null;
    }

    function escapeRegExp(s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }

    function makeFlexArPattern(tok) {
        const clean = normAr(tok);
        if (!clean || clean.length < 2) return null;
        const mapChar = ch => {
            if (ch === 'ا') return '[اأإآٱ]';
            if (ch === 'ي') return '[يىئ]';
            if (ch === 'ه') return '[هة]';
            if (ch === 'و') return '[وؤ]';
            return escapeRegExp(ch);
        };
        return clean.split('').map(mapChar).join('[\\u064B-\\u065F\\u0670\\u0640]*');
    }

    // Color-highlight spoken words distinctly inside dropdown items (leaving unspoken middle words in a different color!)
    function highlightDropdownMatches(inputEl, tokensOrQuery) {
        const toks = (Array.isArray(tokensOrQuery) ? tokensOrQuery : String(tokensOrQuery || '').split(/\s+/)).map(t => t.trim()).filter(t => t.length >= 2);
        if (!toks.length) return;
        const pats = toks.map(makeFlexArPattern).filter(Boolean);
        if (!pats.length) return;
        const rx = new RegExp('(' + pats.join('|') + ')', 'gi');

        const containers = [];
        if (inputEl.parentElement) containers.push(...inputEl.parentElement.querySelectorAll('.custom-dropdown-list, .autocomplete-list, #autocomplete-list'));
        if (inputEl.id === 'hdr-customer-search') { const c = document.getElementById('customer-dropdown-list'); if (c) containers.push(c); }
        if (inputEl.id === 'quick-item-search') { const c = document.getElementById('quick-item-dropdown-list'); if (c) containers.push(c); }
        const mItem = inputEl.id && inputEl.id.match(/^(m-)?item-search-(.+)$/);
        if (mItem) { const c = document.getElementById((mItem[1] || '') + 'item-dropdown-list-' + mItem[2]); if (c) containers.push(c); }
        if (inputEl.id === 'account-search-input') { const c = document.getElementById('autocomplete-list'); if (c) containers.push(c); }

        const seen = new Set();
        containers.forEach(box => {
            if (!box || seen.has(box)) return;
            seen.add(box);
            const highlightBox = () => {
                box.querySelectorAll('.custom-dropdown-item, .dropdown-item, li').forEach(item => {
                    const walker = document.createTreeWalker(item, NodeFilter.SHOW_TEXT, null);
                    const textNodes = [];
                    let nd;
                    while ((nd = walker.nextNode())) {
                        if (!nd.nodeValue || !nd.nodeValue.trim()) continue;
                        if (nd.parentElement && nd.parentElement.closest('.mg-vf-spoken-hit, .dropdown-item-badge')) continue;
                        textNodes.push(nd);
                    }
                    textNodes.forEach(tn => {
                        const val = tn.nodeValue;
                        rx.lastIndex = 0;
                        if (!rx.test(val)) return;
                        rx.lastIndex = 0;
                        const frag = document.createDocumentFragment();
                        let lastIdx = 0, match;
                        while ((match = rx.exec(val)) !== null) {
                            if (match.index > lastIdx) frag.appendChild(document.createTextNode(val.slice(lastIdx, match.index)));
                            const sp = document.createElement('span');
                            sp.className = 'mg-vf-spoken-hit';
                            sp.textContent = match[0];
                            frag.appendChild(sp);
                            lastIdx = rx.lastIndex;
                        }
                        if (lastIdx < val.length) frag.appendChild(document.createTextNode(val.slice(lastIdx)));
                        tn.parentNode.replaceChild(frag, tn);
                    });
                });
            };
            requestAnimationFrame(highlightBox);
            setTimeout(highlightBox, 90);
        });
    }

    function hasExistingMicNearby(el) {
        const p = el.parentElement;
        if (!p) return false;
        return Array.from(p.children).some(ch => ch !== el && ch.matches && ch.matches('.mg-vf-mic-btn, .gl-voice-mic-btn, [id*="voice" i][id*="mic" i], [onclick*="Voice" i], [onclick*="Mic" i]'));
    }

    function isTargetField(el) {
        if (!el || el.tagName !== 'INPUT') return false;
        if (el.readOnly || el.disabled || el.dataset.noVoiceMic === '1' || el.dataset.mgVoiceAttached === '1') return false;
        if (el.closest('form[action*="login"], .login-card, #loginForm, #ocr-col-form, #modalOpSales, #modalOpPurchase')) return false;
        const t = (el.type || 'text').toLowerCase();
        if (isPaymentAmountField(el)) return ['text', 'number', 'tel', 'search', ''].includes(t);
        if (isPaymentRefOrPhoneField(el)) return ['text', 'number', 'tel', 'search', ''].includes(t);
        if (!['text', 'search', ''].includes(t)) return false;
        const id = (el.id || '').toLowerCase();
        const cls = (el.className || '').toLowerCase();
        const ph = (el.placeholder || '').toLowerCase();
        const name = (el.name || '').toLowerCase();
        const hay = id + ' ' + cls + ' ' + ph + ' ' + name;
        if (/password|pass|pin|otp|email|date|time|rate|price|qty|quantity|amount|total|color|hex|sgov-bourse-wa|saas-mgv-wa|inv-number|serial|code/.test(id + ' ' + name)) return false;
        return /(hdr-customer-search|hdr-description|quick-item-search|item-search-|customer|supplier|vendor|client|party|account|ledger|product|category|unit|warehouse|safe|bank|treasury|cheque|check|drawer|beneficiary|journal|description|note|remark|search|filter|lookup|name|title|عميل|مورد|صنف|أصناف|اصناف|فئة|فئه|تصنيف|وحدة|وحده|وحدات|حساب|أستاذ|استاذ|مخزن|خزينة|خزنة|بنك|شيك|ساحب|مستفيد|ملاحظ|ملحوظ|بيان|ابحث عن|بحث عن|فلتر|تصفية|الاسم|اسم)/.test(hay);
    }

    function injectStyles() {
        if (document.getElementById('mg-voice-field-css')) return;
        const st = document.createElement('style');
        st.id = 'mg-voice-field-css';
        st.textContent = `
.mg-vf-wrap{position:relative!important;display:inline-flex!important;align-items:center!important;min-width:0!important;margin:0!important;padding:0!important;vertical-align:middle!important;box-sizing:border-box!important}
html body button.mg-vf-mic-btn,html body #purchase-editor-view button.mg-vf-mic-btn,html body #invoice-editor-view button.mg-vf-mic-btn,html body button#gl-voice-mic-btn.gl-voice-mic-btn{position:absolute!important;top:50%!important;left:6px!important;right:auto!important;bottom:auto!important;transform:translateY(-50%)!important;scale:1!important;translate:none!important;z-index:14!important;width:27px!important;height:27px!important;min-width:27px!important;max-width:27px!important;min-height:27px!important;max-height:27px!important;flex:0 0 auto!important;float:none!important;margin:0!important;padding:0!important;box-sizing:border-box!important;border-radius:7px!important;border:1.5px solid rgba(16,185,129,.78)!important;background:linear-gradient(135deg,#059669,#047857)!important;color:#ffffff!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;cursor:pointer!important;box-shadow:0 2px 7px rgba(5,150,105,.38)!important;transition:background .15s,color .15s,border-color .15s,box-shadow .15s!important;line-height:1!important;animation:none!important}
html body button.mg-vf-mic-btn.mg-vf-paired-ledger{width:31px!important;height:31px!important;min-width:31px!important;max-width:31px!important;min-height:31px!important;max-height:31px!important;border-radius:7px!important}
html body button#gl-voice-mic-btn.gl-voice-mic-btn{left:48px!important}
@media (max-width:768px){html body button.mg-vf-mic-btn,html body button#gl-voice-mic-btn.gl-voice-mic-btn{width:28px!important;height:28px!important;min-width:28px!important;max-width:28px!important;min-height:28px!important;max-height:28px!important;border-radius:7px!important}html body button#gl-voice-mic-btn.gl-voice-mic-btn{left:46px!important}}
html body button.mg-vf-mic-btn:hover,html body button.mg-vf-mic-btn:focus,html body button.mg-vf-mic-btn:active,html body #purchase-editor-view button.mg-vf-mic-btn:hover,html body #purchase-editor-view button.mg-vf-mic-btn:focus,html body #purchase-editor-view button.mg-vf-mic-btn:active,html body #invoice-editor-view button.mg-vf-mic-btn:hover,html body #invoice-editor-view button.mg-vf-mic-btn:focus,html body #invoice-editor-view button.mg-vf-mic-btn:active,html body button#gl-voice-mic-btn.gl-voice-mic-btn:hover,html body button#gl-voice-mic-btn.gl-voice-mic-btn:focus,html body button#gl-voice-mic-btn.gl-voice-mic-btn:active{transform:translateY(-50%)!important;margin:0!important;scale:1!important;translate:none!important}
html body button.mg-vf-mic-btn:hover,html body #purchase-editor-view button.mg-vf-mic-btn:hover,html body #invoice-editor-view button.mg-vf-mic-btn:hover,html body button#gl-voice-mic-btn.gl-voice-mic-btn:hover{background:linear-gradient(135deg,#facc15,#eab308)!important;color:#1e293b!important;border-color:#fef08a!important;box-shadow:0 0 10px 2px rgba(250,204,21,.82)!important;filter:none!important}
html body button.mg-vf-mic-btn:active,html body button.mg-vf-mic-btn.is-listening,html body #purchase-editor-view button.mg-vf-mic-btn:active,html body #purchase-editor-view button.mg-vf-mic-btn.is-listening,html body #invoice-editor-view button.mg-vf-mic-btn:active,html body #invoice-editor-view button.mg-vf-mic-btn.is-listening,html body button#gl-voice-mic-btn.gl-voice-mic-btn:active,html body button#gl-voice-mic-btn.gl-voice-mic-btn.is-listening{background:linear-gradient(135deg,#ef4444,#b91c1c)!important;color:#ffffff!important;border-color:#fca5a5!important;transform:translateY(-50%)!important;box-shadow:0 0 11px 2px rgba(239,68,68,.88)!important;animation:mgVfPulse 1s infinite!important}
html.mg-dom-adaptive .mg-vf-wrap{display:flex!important;align-items:stretch!important;gap:4px!important;width:100%!important;max-width:100%!important}
html.mg-dom-adaptive .mg-vf-wrap>input,html.mg-dom-adaptive .mg-vf-wrap>textarea{flex:1 1 0%!important;min-width:0!important;width:auto!important;padding-left:10px!important;padding-right:10px!important}
html.mg-dom-adaptive .mg-vf-wrap>button.mg-vf-mic-btn,html.mg-dom-adaptive body .mg-vf-wrap>button.mg-vf-mic-btn,html.mg-dom-adaptive body #purchase-editor-view .mg-vf-wrap>button.mg-vf-mic-btn,html.mg-dom-adaptive body #invoice-editor-view .mg-vf-wrap>button.mg-vf-mic-btn,html.mg-dom-adaptive .mg-vf-wrap>button.mg-vf-mic-btn:hover,html.mg-dom-adaptive .mg-vf-wrap>button.mg-vf-mic-btn:focus,html.mg-dom-adaptive .mg-vf-wrap>button.mg-vf-mic-btn:active,html.mg-dom-adaptive .mg-vf-wrap>button.mg-vf-mic-btn.is-listening{position:static!important;top:auto!important;left:auto!important;right:auto!important;bottom:auto!important;transform:none!important;flex:0 0 32px!important;width:32px!important;min-width:32px!important;max-width:32px!important;height:auto!important;min-height:34px!important;max-height:44px!important;align-self:stretch!important;border-radius:8px!important}
html.mg-dom-adaptive body #account-search-wrap button#gl-voice-mic-btn.gl-voice-mic-btn,html.mg-dom-adaptive body #account-search-wrap button#gl-voice-mic-btn.gl-voice-mic-btn:hover,html.mg-dom-adaptive body #account-search-wrap button#gl-voice-mic-btn.gl-voice-mic-btn:focus,html.mg-dom-adaptive body #account-search-wrap button#gl-voice-mic-btn.gl-voice-mic-btn:active,html.mg-dom-adaptive body #account-search-wrap button#gl-voice-mic-btn.gl-voice-mic-btn.is-listening{position:static!important;top:auto!important;left:auto!important;right:auto!important;bottom:auto!important;transform:none!important;flex:0 0 38px!important;width:38px!important;min-width:38px!important;max-width:38px!important;height:38px!important;min-height:38px!important;max-height:38px!important;border-radius:9px!important}
@keyframes mgVfPulse{0%,100%{box-shadow:0 0 0 0 rgba(239,68,68,.55)}50%{box-shadow:0 0 0 6px rgba(239,68,68,0)}}
.mg-vf-spoken-hit{color:#fb923c!important;background:rgba(249,115,22,.18)!important;border-radius:4px!important;padding:0 3px!important;font-weight:900!important;text-decoration:underline!important;text-decoration-color:rgba(251,146,60,.65)!important}
:root.light-theme .mg-vf-spoken-hit,html.light-theme .mg-vf-spoken-hit{color:#c2410c!important;background:rgba(251,146,60,.25)!important}
#mg-vf-live-pill{position:fixed!important;z-index:999999!important;pointer-events:none!important;background:rgba(15,23,42,.96)!important;color:#f8fafc!important;border:1.5px solid #38bdf8!important;border-radius:9px!important;padding:5px 12px!important;font-family:Cairo,Tajawal,sans-serif!important;font-size:12px!important;font-weight:800!important;box-shadow:0 6px 18px rgba(0,0,0,.45)!important;display:none;max-width:300px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
`;
        document.head.appendChild(st);
    }

    let activeRec = null, activeBtn = null, livePill = null;

    function showPill(targetEl, text, isErr) {
        if (!livePill) {
            livePill = document.createElement('div');
            livePill.id = 'mg-vf-live-pill';
            document.body.appendChild(livePill);
        }
        if (!text) { livePill.style.display = 'none'; return; }
        const r = targetEl.getBoundingClientRect();
        livePill.textContent = text;
        livePill.style.borderColor = isErr ? '#ef4444' : '#38bdf8';
        livePill.style.left = Math.max(8, Math.min(window.innerWidth - 280, r.left)) + 'px';
        livePill.style.top = Math.max(8, r.top - 34) + 'px';
        livePill.style.display = 'block';
    }

    function stopActive() {
        if (activeRec) { try { activeRec.abort(); } catch (_) {} activeRec = null; }
        if (activeBtn) { activeBtn.classList.remove('is-listening'); activeBtn = null; }
        if (livePill) livePill.style.display = 'none';
    }

    function applyFilterToField(inputEl, value, matchedTokens) {
        if (!value) return;
        inputEl.focus();
        const proto = Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, 'value');
        if (proto && proto.set) proto.set.call(inputEl, value);
        else inputEl.value = value;
        inputEl.dispatchEvent(new Event('focus', { bubbles: true }));
        inputEl.dispatchEvent(new Event('input', { bubbles: true }));
        inputEl.dispatchEvent(new KeyboardEvent('keyup', { bubbles: true, key: 'a' }));
        if (inputEl.id === 'hdr-customer-search' && typeof window.filterCustomerDropdown === 'function') {
            if (typeof window.showCustomerDropdown === 'function') window.showCustomerDropdown();
            window.filterCustomerDropdown();
        } else if (inputEl.id === 'quick-item-search' && typeof window.filterQuickItemDropdown === 'function') {
            window.filterQuickItemDropdown();
        } else if (/^(m-)?item-search-/.test(inputEl.id) && typeof window.filterItemDropdown === 'function') {
            const isMob = inputEl.id.startsWith('m-');
            const rowId = inputEl.id.replace(/^(m-)?item-search-/, '');
            window.filterItemDropdown(isNaN(Number(rowId)) ? rowId : Number(rowId), isMob);
        } else if (inputEl.id === 'account-search-input' && typeof window.onAccountSearch === 'function') {
            window.onAccountSearch();
        }
        highlightDropdownMatches(inputEl, matchedTokens && matchedTokens.length ? matchedTokens : value);
    }

    function startVoiceForField(inputEl, btnEl) {
        if (activeBtn === btnEl) { stopActive(); return; }
        stopActive();
        if (!SpeechRec) {
            showPill(inputEl, '⚠️ المتصفح لا يدعم الإدخال الصوتي', true);
            setTimeout(() => showPill(inputEl, ''), 2200);
            return;
        }
        try {
            const rec = new SpeechRec();
            rec.lang = 'ar-SD';
            rec.interimResults = true;
            rec.continuous = false;
            rec.maxAlternatives = 5;
            activeRec = rec;
            activeBtn = btnEl;
            btnEl.classList.add('is-listening');
            const fKind = getFieldKind(inputEl);
            showPill(inputEl, fKind === 'pay_amount' ? '🎙️ اذكر المبلغ الآن...' : (fKind === 'pay_ref' ? '🎙️ اذكر الرقم الآن...' : '🎙️ تحدّث للإدخال/الفلترة في هذا الحقل...'));

            let finalTxt = '';
            const pickBestFieldAlt = (resItem) => {
                if (!resItem || !resItem.length) return '';
                if (resItem.length === 1) return (resItem[0]?.transcript || '').trim();
                let bestTr = (resItem[0]?.transcript || '').trim();
                let bestSc = -1;
                const len = Math.min(resItem.length, 5);
                for (let k = 0; k < len; k++) {
                    const tr = (resItem[k]?.transcript || '').trim();
                    if (!tr) continue;
                    const c = typeof resItem[k].confidence === 'number' && resItem[k].confidence > 0 ? resItem[k].confidence : Math.exp(-0.11 * k);
                    const arChars = (tr.match(/[\u0600-\u06FF0-9]/g) || []).length;
                    const arRatio = arChars / Math.max(1, tr.replace(/\s+/g, '').length);
                    const loc = aiRefineLocal(inputEl, tr);
                    const domBonus = (!loc.rejected && loc.exactHit) ? 0.65 : ((!loc.rejected && loc.query) ? 0.35 : 0);
                    const sc = (0.35 * c) + (0.25 * arRatio) + domBonus;
                    if (sc > bestSc) { bestSc = sc; bestTr = tr; }
                }
                return bestTr;
            };
            rec.onresult = ev => {
                let interim = '';
                for (let i = ev.resultIndex; i < ev.results.length; i++) {
                    const tr = pickBestFieldAlt(ev.results[i]);
                    if (ev.results[i].isFinal) finalTxt += ' ' + tr;
                    else interim += ' ' + tr;
                }
                const live = (finalTxt || interim).trim();
                if (!live) return;
                const localRes = aiRefineLocal(inputEl, live);
                if (localRes.rejected) {
                    showPill(inputEl, '🎙️ جاري المطابقة مع السجلات: ' + live);
                } else {
                    showPill(inputEl, '🎙️ ' + localRes.query);
                    applyFilterToField(inputEl, localRes.query, localRes.matchedTokens);
                }
            };
            rec.onerror = ev => {
                if (ev.error === 'language-not-supported' && rec.lang === 'ar-SD') {
                    rec.lang = 'ar-SA';
                    try { rec.start(); return; } catch (_) {}
                }
                if (ev.error !== 'aborted') {
                    showPill(inputEl, ev.error === 'not-allowed' ? '⚠️ يرجى السماح بالمايكروفون' : '⚠️ لم يُلتقط صوت واضح', true);
                    setTimeout(() => showPill(inputEl, ''), 1800);
                }
                stopActive();
            };
            rec.onend = async () => {
                const spokenFinal = finalTxt.trim();
                if (activeBtn === btnEl) btnEl.classList.remove('is-listening');
                if (activeRec === rec) { activeRec = null; activeBtn = null; }
                if (!spokenFinal) { if (livePill) livePill.style.display = 'none'; return; }

                const localRes = aiRefineLocal(inputEl, spokenFinal);
                if (localRes.freeText) {
                    applyFilterToField(inputEl, localRes.query, []);
                    showPill(inputEl, '✅ تم الإدراج: ' + localRes.query);
                    setTimeout(() => { if (!activeRec) showPill(inputEl, ''); }, 1300);
                    return;
                }
                if (!localRes.rejected && localRes.exactHit) {
                    applyFilterToField(inputEl, localRes.query, localRes.matchedTokens);
                    showPill(inputEl, '✅ ' + localRes.query);
                    setTimeout(() => { if (!activeRec) showPill(inputEl, ''); }, 1300);
                    return;
                }
                if (localRes.candidates.length > 0) {
                    showPill(inputEl, '✨ ذكاء اصطناعي: مطابقة السجل الفعلي...');
                    const cloudRes = await aiRefineCloudGemini(inputEl, spokenFinal, localRes.candidates);
                    if (cloudRes && !cloudRes.rejected && cloudRes.query) {
                        applyFilterToField(inputEl, cloudRes.query, cloudRes.matchedTokens);
                        showPill(inputEl, '✨ AI: ' + cloudRes.query);
                        setTimeout(() => { if (!activeRec) showPill(inputEl, ''); }, 1400);
                        return;
                    }
                }
                if (!localRes.rejected && localRes.query) {
                    applyFilterToField(inputEl, localRes.query, localRes.matchedTokens);
                    showPill(inputEl, '✅ الموجود فقط: ' + localRes.query);
                } else {
                    showPill(inputEl, '⚠️ غير مسجل في السجلات — تم التجاهل', true);
                }
                setTimeout(() => { if (!activeRec) showPill(inputEl, ''); }, 1600);
            };
            rec.start();
        } catch (_) {
            stopActive();
        }
    }

    function positionMic(inputEl, host, btn) {
        if (document.documentElement && document.documentElement.classList.contains('mg-dom-adaptive') && host && host.classList.contains('mg-vf-wrap')) {
            btn.style.removeProperty('position');
            btn.style.removeProperty('top');
            btn.style.removeProperty('left');
            btn.style.removeProperty('right');
            btn.style.removeProperty('bottom');
            btn.style.removeProperty('transform');
            inputEl.style.removeProperty('padding-left');
            return;
        }
        const inpRect = inputEl.getBoundingClientRect();
        const hostRect = host.getBoundingClientRect();
        const isSmallScreen = window.innerWidth <= 768;
        const btnW = isSmallScreen ? 28 : 27;

        let innerLeft = 6;
        let hasLedgerSib = false;
        let ledgerCenterTop = null;
        // Detect any visible left-side sibling button inside the same host (e.g. "أستاذ", search, clear)
        Array.from(host.children).forEach(ch => {
            if (ch === inputEl || ch === btn || ch.tagName === 'INPUT' || ch.matches('.custom-dropdown-list, .dropdown-list, [id*="dropdown"], .autocomplete-list')) return;
            const cs = window.getComputedStyle(ch);
            if (cs.display === 'none' || cs.visibility === 'hidden' || cs.position !== 'absolute') return;
            const chRect = ch.getBoundingClientRect();
            const isNearLeft = inpRect.width > 0 ? (chRect.left - inpRect.left) < (inpRect.width * 0.48) : true;
            if (isNearLeft && chRect.width > 0) {
                const rightEdge = (chRect.right - inpRect.left) + 5;
                if (rightEdge > innerLeft && rightEdge < 140) innerLeft = Math.round(rightEdge);
                if (ch.matches('#hdr-customer-ledger-btn, .ledger-btn-2027, #sl-supplier-ledger-btn, #from-account-ledger-btn, #to-account-ledger-btn, [id$="-ledger-btn"]')) {
                    hasLedgerSib = true;
                    if (hostRect.height > 0 && chRect.height > 0) {
                        ledgerCenterTop = (chRect.top - hostRect.top) + (chRect.height / 2);
                    }
                }
            }
        });
        btn.classList.toggle('mg-vf-paired-ledger', hasLedgerSib);
        const effBtnW = hasLedgerSib && !isSmallScreen ? 31 : btnW;

        // Lock coordinates strictly to the exact rendered bounding box of inputEl (or paired ledger button) relative to host!
        const relLeft = (inpRect.width > 0 && hostRect.width > 0) ? (inpRect.left - hostRect.left) : (inputEl.offsetLeft || 0);
        const relTopCenter = ledgerCenterTop !== null
            ? ledgerCenterTop
            : ((inpRect.height > 0 && hostRect.height > 0) ? ((inpRect.top - hostRect.top) + (inpRect.height / 2)) : null);

        btn.style.setProperty('position', 'absolute', 'important');
        btn.style.setProperty('transform', 'translateY(-50%)', 'important');
        btn.style.setProperty('scale', '1', 'important');
        btn.style.setProperty('translate', 'none', 'important');
        btn.style.setProperty('margin', '0', 'important');
        btn.style.setProperty('left', Math.round(relLeft + innerLeft) + 'px', 'important');
        if (relTopCenter !== null) btn.style.setProperty('top', Math.round(relTopCenter) + 'px', 'important');
        else btn.style.setProperty('top', '50%', 'important');
        btn.style.setProperty('right', 'auto', 'important');

        const curPadL = parseFloat(window.getComputedStyle(inputEl).paddingLeft) || 8;
        const needPadL = innerLeft + effBtnW + 6;
        if (curPadL < needPadL) inputEl.style.setProperty('padding-left', needPadL + 'px', 'important');
    }

    function attachMic(inputEl) {
        if (!isTargetField(inputEl) || hasExistingMicNearby(inputEl)) return;
        const cs = window.getComputedStyle(inputEl);
        if (cs.display === 'none' || cs.visibility === 'hidden') return;
        const rect = inputEl.getBoundingClientRect();
        const minW = window.innerWidth <= 768 ? 95 : 120;
        if (rect.width > 0 && rect.width < minW) return;

        inputEl.dataset.mgVoiceAttached = '1';
        const parent = inputEl.parentElement;
        if (!parent) return;

        const parentPos = window.getComputedStyle(parent).position;
        const isDomAdaptive = Boolean(document.documentElement && document.documentElement.classList.contains('mg-dom-adaptive'));
        const hasSiblingsOtherThanLedger = Array.from(parent.children).some(ch => ch !== inputEl && !ch.matches('#hdr-customer-ledger-btn, .ledger-btn-2027, #sl-supplier-ledger-btn, #from-account-ledger-btn, #to-account-ledger-btn, [id$="-ledger-btn"], input[type="hidden"], .dropdown-list, .custom-dropdown, [id*="dropdown"], .autocomplete-list'));
        const canShareParent = !isDomAdaptive && (parentPos === 'relative' || parentPos === 'absolute') && !hasSiblingsOtherThanLedger;
        let host = parent;
        if (!canShareParent) {
            const wrap = document.createElement('span');
            wrap.className = 'mg-vf-wrap';
            const parentCs = window.getComputedStyle(parent);
            const isFlexChild = parentCs.display.includes('flex');
            const inlineW = inputEl.style.width || '';
            if (isFlexChild && cs.flex && cs.flex !== '0 1 auto') {
                wrap.style.flex = cs.flex;
                if (cs.minWidth && cs.minWidth !== 'auto') wrap.style.minWidth = cs.minWidth;
                if (cs.maxWidth && cs.maxWidth !== 'none') wrap.style.maxWidth = cs.maxWidth;
                inputEl.style.setProperty('width', '100%', 'important');
            } else if (inlineW && inlineW !== '100%') {
                wrap.style.width = inlineW;
                inputEl.style.setProperty('width', '100%', 'important');
            } else {
                wrap.style.width = '100%';
            }
            parent.insertBefore(wrap, inputEl);
            wrap.appendChild(inputEl);
            host = wrap;
        }

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'mg-vf-mic-btn';
        btn.title = 'فلترة صوتية بالذكاء الاصطناعي داخل هذا الحقل فقط';
        btn.setAttribute('aria-label', 'فلترة صوتية ذكية');
        btn.innerHTML = MIC_SVG;
        host.appendChild(btn);

        const syncPos = () => positionMic(inputEl, host, btn);
        syncPos();
        requestAnimationFrame(syncPos);
        setTimeout(syncPos, 150);

        if (typeof ResizeObserver !== 'undefined') new ResizeObserver(syncPos).observe(inputEl);
        const ledgerBtn = host.querySelector('#hdr-customer-ledger-btn, .ledger-btn-2027, #sl-supplier-ledger-btn, #from-account-ledger-btn, #to-account-ledger-btn, [id$="-ledger-btn"]');
        if (ledgerBtn && typeof MutationObserver !== 'undefined') {
            new MutationObserver(syncPos).observe(ledgerBtn, { attributes: true, attributeFilter: ['style', 'class'] });
        }

        btn.addEventListener('mousedown', e => e.preventDefault());
        btn.addEventListener('click', e => { e.preventDefault(); e.stopPropagation(); startVoiceForField(inputEl, btn); });
    }

    // Also attach spoken-word color highlight on normal typing inside any voice-enabled dropdown field!
    document.addEventListener('input', ev => {
        const el = ev.target;
        if (el && el.tagName === 'INPUT' && el.dataset && el.dataset.mgVoiceAttached === '1' && getFieldKind(el) !== 'notes') {
            highlightDropdownMatches(el, el.value);
        }
    }, true);

    let scanTimer = null;
    function scanAllFields(rootNode) {
        try {
            const scope = rootNode && rootNode.querySelectorAll ? rootNode : document;
            scope.querySelectorAll('input:not([data-mg-voice-attached="1"])').forEach(attachMic);
        } catch (_) {}
    }

    function scheduleScan() {
        syncGlMicDock();
        if (scanTimer) return;
        scanTimer = setTimeout(() => { scanTimer = null; syncGlMicDock(); scanAllFields(document); }, 160);
    }

    function syncGlMicDock() {
        const glMic = document.getElementById('gl-voice-mic-btn');
        if (!glMic) return;
        if (document.documentElement.classList.contains('mg-dom-adaptive')) {
            glMic.style.removeProperty('position');
            glMic.style.removeProperty('top');
            glMic.style.removeProperty('transform');
            glMic.style.removeProperty('left');
            return;
        }
        glMic.style.setProperty('position', 'absolute', 'important');
        glMic.style.setProperty('top', '50%', 'important');
        glMic.style.setProperty('transform', 'translateY(-50%)', 'important');
        glMic.style.setProperty('scale', '1', 'important');
        glMic.style.setProperty('translate', 'none', 'important');
        glMic.style.setProperty('margin', '0', 'important');
    }

    function boot() {
        injectStyles();
        syncGlMicDock();
        if (typeof window.requestIdleCallback === 'function') {
            window.requestIdleCallback(() => scanAllFields(document), { timeout: 600 });
        } else {
            setTimeout(() => scanAllFields(document), 180);
        }
        if (document.body) new MutationObserver(scheduleScan).observe(document.body, { childList: true, subtree: true });
        document.addEventListener('focusin', ev => {
            if (ev.target && ev.target.tagName === 'INPUT' && ev.target.dataset.mgVoiceAttached !== '1') attachMic(ev.target);
        }, true);
        window.addEventListener('resize', scheduleScan);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();

    window.MgVoiceAIGovernance = {
        version: '2027.5',
        autoUpgrade: true,
        engine: (window.SpeechRecognition ? 'NativeSpeechAI' : (window.webkitSpeechRecognition ? 'WebKitSpeechAI' : 'Unsupported')),
        cloudResolver: 'api/ai_voice_field_resolve.php',
        capabilities: ['ar-SD', 'ar-SA', 'maxAlternatives:5', 'pay_amount_parser', 'pay_ref_digits', 'master_data_free_text', 'zero_jitter_lock'],
        rescan: () => scanAllFields(document)
    };
    window.MgVoiceFieldFilter = {
        version: '2027.5',
        scan: scanAllFields,
        stop: stopActive,
        refine: aiRefineLocal,
        resolveCloud: aiRefineCloudGemini,
        parseAmount: parseSpokenArabicAmount,
        parseRef: parseSpokenRefDigits,
        highlight: highlightDropdownMatches,
        collectCandidates: collectCandidateNames,
        governance: window.MgVoiceAIGovernance,
        MIC_SVG
    };
})();
