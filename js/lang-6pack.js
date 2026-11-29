/**
 * MAGAIEES ERP — Full-System 3-Language Translator (ar, en, zh)
 * Translates 100% of Main Screens, Sub-Screens, and Popup Modals (preserving ONLY the Quranic Verse in Arabic).
 * Zero-Lag Architecture: Never loaded or executed when Arabic ('ar') is active.
 */
(function () {
    'use strict';
    if (window.__magaiesLang6PackLoaded) return;
    window.__magaiesLang6PackLoaded = true;

    const PAIRS = {
        'السيطرة': ['AL-SAYTARA', '统御系统'],
        'نظام إدارة الشركات': ['Enterprise ERP System', '企业管理ERP系统'],
        'لوحة التحكم': ['Dashboard', '控制面板'],
        'المبيعات': ['Sales', '销售管理'],
        'المبيعات المباشرة': ['Direct Sales', '直接销售'],
        'المشتريات': ['Purchases', '采购管理'],
        'استلام بضاعة': ['Goods Receipt', '收货管理'],
        'مردود مشتريات': ['Purchase Return', '采购退货'],
        'المخازن': ['Warehouses', '仓库管理'],
        'تقارير المخزون والجرد': ['Inventory & Stock Reports', '库存与盘点报表'],
        'المعاملات المالية': ['Financial Transactions', '财务往来'],
        'البيانات الأساسية': ['Master Data', '基础资料'],
        'تقارير مالية': ['Financial Reports', '财务报表'],
        'دفتر الأستاذ العام': ['General Ledger', '总分类账'],
        'ميزان المراجعة': ['Trial Balance', '试算平衡表'],
        'الأرباح والخسائر': ['Profit & Loss', '损益表'],
        'الميزانية العمومية': ['Balance Sheet', '资产负债表'],
        'كشف حساب': ['Account Statement', '对账单'],
        'التدفقات النقدية': ['Cash Flow', '现金流量'],
        'ترحيل الحسابات': ['Account Posting', '账户过账'],
        'ترحيل الإشعارات': ['Notifications Posting', '通知单过账'],
        'التنبيهات': ['Alerts', '系统提醒'],
        'الإعدادات': ['Settings', '系统设置'],
        'أدوات مساعدة': ['Helper Tools', '辅助工具'],
        'الصندوق الأسود': ['Audit Log', '审计黑匣子'],
        'درع السيادة': ['Sovereign Shield', '主权护盾'],
        'درع الحماية': ['Security Shield', '安全护盾'],
        'المرشد': ['Smart Guide', '智能向导'],
        'الإذاعة': ['Live Radio', '语音电台'],
        'الحوار': ['Voice AI', '语音对话'],
        'السمات': ['Themes', '主题外观'],
        'الرجوع': ['Back', '返回'],
        'رجوع': ['Back', '返回'],
        'المهام': ['Tasks', '任务清单'],
        'بورصة السيطرة': ['Market Ticker', '行情看板'],
        'الدولار:': ['USD:', '美元:'],
        'حفظ': ['Save', '保存'],
        'إلغاء': ['Cancel', '取消'],
        'حذف': ['Delete', '删除'],
        'تعديل': ['Edit', '编辑'],
        'إضافة': ['Add', '添加'],
        'بحث': ['Search', '搜索'],
        'طباعة': ['Print', '打印'],
        'تصدير': ['Export', '导出'],
        'تحديث': ['Refresh', '刷新'],
        'ترحيل الحسابات والقيود المجمعة': ['Account Posting & Aggregated Entries', '账户过账与汇总分录'],
        'إشعارات واتساب': ['WhatsApp Receipts', 'WhatsApp通知单'],
        '📲 إشعارات واتساب': ['📲 WhatsApp Receipts', '📲 WhatsApp通知单'],
        'ترحيل الكل': ['Post All', '全部过账'],
        'ترحيل المحدد': ['Post Selected', '过账所选'],
        'إلغاء التحديد': ['Clear Selection', '取消选择'],
        '🛒 المبيعات': ['🛒 Sales', '🛒 销售'],
        '📦 المشتريات': ['📦 Purchases', '📦 采购'],
        '📥 حركة مالية / قبض مجمع': ['📥 Receipts (Single & Grouped)', '📥 收款与汇总收款'],
        '📤 حركة مالية / صرف مجمع': ['📤 Payments (Single & Grouped)', '📤 付款与汇总付款'],
        '🏦 تحويلات بنكية وخزن': ['🏦 Bank & Safe Transfers', '🏦 银行与金库转账'],
        '📒 قيود يومية': ['📒 Journal Entries', '📒 日记账分录'],
        'القيد المزدوج متوازن 100%': ['Double-Entry 100% Balanced', '复式记账100%平衡'],
        '⚖️ القيد المزدوج متوازن 100%': ['⚖️ Double-Entry 100% Balanced', '⚖️ 复式记账100%平衡'],
        'النوع': ['Type', '类型'],
        'التاريخ': ['Date', '日期'],
        'رقم المرجع': ['Ref No.', '参考编号'],
        'العميل / المورد / البيان': ['Party / Statement', '客户 / 供应商 / 摘要'],
        'الصنف': ['Item', '商品'],
        'الكمية': ['Qty', '数量'],
        'سعر الوحدة': ['Unit Price', '单价'],
        'الاستحقاق': ['Due Date', '到期日'],
        'طريقة الدفع': ['Payment Method', '付款方式'],
        'المبلغ الإجمالي': ['Total Amount', '总金额'],
        'اختر عملية للمراجعة': ['Select an entry to review', '选择一条记录进行审核'],
        'مبيعات': ['Sales', '销售'],
        'مشتريات': ['Purchases', '采购'],
        'حركة قبض مفردة': ['Single Receipt', '单笔收款'],
        'حركة قبض مجمعة': ['Grouped Receipt', '汇总收款'],
        'حركة صرف مفردة': ['Single Payment', '单笔付款'],
        'حركة صرف مجمعة': ['Grouped Payment', '汇总付款'],
        'قيد يومية': ['Journal Entry', '日记账分录'],
        'نقدي': ['Cash', '现金'],
        'آجل': ['Credit', '赊账'],
        'شيك': ['Cheque', '支票'],
        'تحويل بنكي': ['Bank Transfer', '银行转账'],
        'دفع مشترك': ['Split Payment', '混合付款'],
        'من': ['From', '从'],
        'إلى': ['To', '至'],
        'غرف القيادة وميزانية المطابقة': ['Command Rooms & Matching Balance', '指挥室与对账资产负债'],
        'مؤشرات التدفق والمبيعات والمخزون': ['Cash Flow, Sales & Inventory KPIs', '现金流、销售与库存指标'],
        'الأصناف الـ 6 الأكثر مبيعاً': ['Top 6 Best-Selling Items', '前6名畅销商品'],
        'رادار دوريات شراء العملاء': ['Customer Purchase Cycle Radar', '客户采购周期雷达'],
        'سجل الديون والسقوفات والأرباح': ['Debts, Credit Limits & Profits', '债务、授信额度与利润'],
        'الخلطة الذكية': ['Smart Hybrid Mix', '智能混合图表'],
        'وضع البورصة العالمي': ['Global Exchange Pro', '全球交易所模式'],
        'الوضع الكلاسيكي': ['Classic Mode', '经典模式'],
        'الكل': ['All', '全部']
    };

    const LANG_IDX = { en: 0, zh: 1 };
    const AR_RE = /[\u0600-\u06FF]/;

    function getCache(lang) {
        try { return JSON.parse(localStorage.getItem('magaies_ui_tr_v2_' + lang) || '{}') || {}; } catch (e) { return {}; }
    }
    function saveCache(lang, obj) {
        try { localStorage.setItem('magaies_ui_tr_v2_' + lang, JSON.stringify(obj)); } catch (e) {}
    }

    function isProtectedQuranNode(el) {
        if (!el || !el.closest) return false;
        return !!el.closest('#dashboard-athkar-container, .quran-seamless-track, [data-keep-arabic="1"]');
    }

    let pendingNodes = new Map();
    let batchTimer = 0;

    async function flushRemoteTranslations(lang) {
        const entries = Array.from(pendingNodes.entries());
        pendingNodes.clear();
        if (!entries.length) return;
        const cache = getCache(lang);
        const toFetch = entries.map(e => e[0]).filter(k => !cache[k]);
        if (toFetch.length) {
            try {
                const res = await fetch('api/translate_ui.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ tl: lang, texts: toFetch.slice(0, 140) })
                });
                const j = await res.json();
                if (j && j.map) {
                    Object.assign(cache, j.map);
                    saveCache(lang, cache);
                }
            } catch (e) {}
        }
        entries.forEach(([arTxt, targets]) => {
            const tr = cache[arTxt];
            if (!tr) return;
            targets.forEach(item => {
                if (item.type === 'text' && item.node.parentElement) {
                    item.node.nodeValue = item.lead + tr + item.trail;
                } else if (item.type === 'attr' && item.el) {
                    item.el.setAttribute(item.attr, tr);
                } else if (item.type === 'val' && item.el) {
                    item.el.value = tr;
                }
            });
        });
    }

    function queueRemote(arTxt, targetObj, lang) {
        if (!pendingNodes.has(arTxt)) pendingNodes.set(arTxt, []);
        pendingNodes.get(arTxt).push(targetObj);
        if (!batchTimer) {
            batchTimer = setTimeout(() => {
                batchTimer = 0;
                flushRemoteTranslations(lang);
            }, 90);
        }
    }

    function lookupSync(trimmed, lang, cache) {
        const idx = LANG_IDX[lang];
        if (idx === undefined) return null;
        if (PAIRS[trimmed] && PAIRS[trimmed][idx]) return PAIRS[trimmed][idx];
        if (cache[trimmed]) return cache[trimmed];
        return null;
    }

    function translateSubtree(root, lang) {
        if (!root || LANG_IDX[lang] === undefined) return;
        const cache = getCache(lang);
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
        let n;
        while ((n = walker.nextNode())) {
            const p = n.parentElement;
            if (!p) continue;
            const tag = p.tagName;
            if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || isProtectedQuranNode(p)) continue;
            const raw = n.nodeValue || '';
            if (!AR_RE.test(raw)) continue;
            const trimmed = raw.trim();
            if (!trimmed || trimmed.length > 220) continue;
            const lead = (raw.match(/^\s*/) || [''])[0];
            const trail = (raw.match(/\s*$/) || [''])[0];
            const syncTr = lookupSync(trimmed, lang, cache);
            if (syncTr) {
                n.nodeValue = lead + syncTr + trail;
            } else {
                queueRemote(trimmed, { type: 'text', node: n, lead, trail }, lang);
            }
        }
        if (root.querySelectorAll) {
            root.querySelectorAll('[placeholder],[title],input[type="button"],input[type="submit"]').forEach(el => {
                if (isProtectedQuranNode(el)) return;
                ['placeholder', 'title'].forEach(attr => {
                    if (el.hasAttribute(attr)) {
                        const v = (el.getAttribute(attr) || '').trim();
                        if (v && AR_RE.test(v) && v.length <= 220) {
                            const s = lookupSync(v, lang, cache);
                            if (s) el.setAttribute(attr, s);
                            else queueRemote(v, { type: 'attr', el, attr }, lang);
                        }
                    }
                });
                if (el.tagName === 'INPUT' && (el.type === 'button' || el.type === 'submit')) {
                    const v = (el.value || '').trim();
                    if (v && AR_RE.test(v) && v.length <= 220) {
                        const s = lookupSync(v, lang, cache);
                        if (s) el.value = s;
                        else queueRemote(v, { type: 'val', el }, lang);
                    }
                }
            });
        }
    }

    window.applyMagaiesMultiLang = function (lang) {
        if (!lang || lang === 'ar' || LANG_IDX[lang] === undefined) return;
        if (document.body) translateSubtree(document.body, lang);
        if (!window.__magaiesFullLangObs && document.body) {
            let mutQ = [];
            let mutT = 0;
            window.__magaiesFullLangObs = new MutationObserver(muts => {
                const cur = (window.getLang && window.getLang()) || 'ar';
                if (cur === 'ar') return;
                for (let i = 0; i < muts.length; i++) {
                    const m = muts[i];
                    if (m.type === 'childList') {
                        m.addedNodes.forEach(nd => {
                            if (nd.nodeType === 1) mutQ.push(nd);
                            else if (nd.nodeType === 3 && nd.parentElement) mutQ.push(nd.parentElement);
                        });
                    }
                }
                if (!mutQ.length || mutT) return;
                mutT = setTimeout(() => {
                    mutT = 0;
                    const batch = mutQ.splice(0);
                    batch.forEach(el => { if (el && el.isConnected) translateSubtree(el, cur); });
                }, 90);
            });
            window.__magaiesFullLangObs.observe(document.body, { childList: true, subtree: true });
        }
    };

    const active = (window.getLang && window.getLang()) || localStorage.getItem('erp_lang') || 'ar';
    if (active !== 'ar') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => window.applyMagaiesMultiLang(active), { once: true });
        } else {
            window.applyMagaiesMultiLang(active);
        }
    }
})();
