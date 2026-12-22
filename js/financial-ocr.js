// =============================================================
// MAGAIEES ERP - Unified Financial OCR Engine (Frontend)
// ماسح إشعارات التحويلات والشيكات بالذكاء الاصطناعي
// =============================================================

(function (window) {
    'use strict';

    const FinancialOCR = {
        activeContext: {
            target: 'single', // 'single' | 'multi' | 'sales' | 'purchase'
            blockId: null,
            docHint: 'auto'
        },
        currentImageBase64: null,
        lastExtractedData: null,
        batchItems: [], // Array of { id, file, fileName, base64, data, applied }
        currentBatchIndex: 0,
        previewRotation: 0,
        previewZoom: {
            scale: 1.0,
            translateX: 0,
            translateY: 0,
            isDragging: false,
            startX: 0,
            startY: 0,
            hasMoved: false
        },
        _previewZoomBound: false,
        loadingTimerInterval: null,
        loadingStartTime: 0,
        isStreamingInBackground: false,
        totalFilesCount: 0,
        goldenAutoRefreshTimer: null,
        isAutoRefreshingGolden: false,
        reconciliationTarget: 0,
        isFocusMode: false,
        maxReceiptAgeDays: 30,

        // 1. Open Scanner
        openScanner(options = {}) {
            this.activeContext = Object.assign({
                target: 'single',
                blockId: null,
                docHint: 'auto'
            }, options);

            const fileInput = document.getElementById('financial-ocr-file-input');
            if (fileInput) {
                fileInput.value = '';
                fileInput.click();
            } else {
                console.error('financial-ocr-file-input element not found');
            }
        },

        triggerUploadAgain() {
            const fileInput = document.getElementById('financial-ocr-file-input');
            if (fileInput) {
                fileInput.value = '';
                fileInput.click();
            }
        },

        _qrBridgePollTimer: null,
        _qrProcessedIds: {},
        getScreenSessionMeta() {
            const path = window.location.pathname || '';
            const isSingle = /single-cash-payment\.php/i.test(path);
            const isMulti = /multi-cash-payment\.php/i.test(path);
            const tid = String((window.SERVER_TENANT && window.SERVER_TENANT.id) || (typeof window.getActiveTenantId === 'function' ? window.getActiveTenantId() : '') || '0').replace(/[^a-zA-Z0-9_-]/g, '');
            const vNo = (document.getElementById('voucher-number')?.innerText || document.getElementById('voucher-no-display')?.value || document.getElementById('inv-number')?.value || '').trim();
            const cleanV = vNo.replace(/[^a-zA-Z0-9_-]/g, '') || 'new';
            const blk = (this.activeContext && this.activeContext.blockId) ? String(this.activeContext.blockId) : '1';
            if (isSingle) return { key: `erp_qr_t${tid}_single_${cleanV}`, label: `حركة مالية فردية — مستند (${vNo || 'جديد'})`, prefix: `t${tid}_s_${cleanV}` };
            if (isMulti) return { key: `erp_qr_t${tid}_multi_${cleanV}_b${blk}`, label: `حركة مالية مجمعة (${vNo || 'جديد'}) — بلوك #${blk}`, prefix: `t${tid}_m_${cleanV}_b${blk}` };
            const pg = path.split('/').pop().replace(/\.php$/i, '') || 'screen';
            return { key: `erp_qr_t${tid}_${pg}_${cleanV}`, label: `شاشة (${pg}) — ${vNo || 'نشطة'}`, prefix: `t${tid}_${pg}_${cleanV}` };
        },
        getMobileQRChannel() {
            const meta = this.getScreenSessionMeta();
            let ch = sessionStorage.getItem(meta.key);
            if (!ch) {
                ch = ('fq_' + meta.prefix + '_' + Math.random().toString(36).slice(2, 7)).replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 42);
                sessionStorage.setItem(meta.key, ch);
            }
            return ch;
        },
        _collectUniversalAccountGroups() {
            const getTK = window.getTenantKey || ((k) => k);
            const readArr = (k) => { try { return JSON.parse(localStorage.getItem(getTK(k)) || '[]').filter(x => x && !x.deleted && (x.name || x.bankName || x.title)); } catch (_) { return []; } };
            const normId = (raw, pfx) => { const s = String(raw || '').trim(); return (!s || s.startsWith(pfx + '-')) ? s : (pfx + '-' + s); };
            const groups = [
                { label: '👥 العملاء', items: readArr('erp_customers_v1').map(x => ({ id: normId(x.id, 'cust'), name: x.name })) },
                { label: '🚚 الموردين', items: readArr('erp_suppliers_v1').map(x => ({ id: normId(x.id, 'supp'), name: x.name })) },
                { label: '🏦 البنوك', items: readArr('erp_banks_v1').map(x => ({ id: normId(x.id, 'bank'), name: x.bankName || x.name })) },
                { label: '🗄️ الخزن والصناديق', items: readArr('erp_safes_v1').map(x => ({ id: normId(x.id, 'safe'), name: x.name })) },
                { label: '💸 المصروفات والحسابات العامة', items: [...readArr('erp_expenses_v1').map(x => ({ id: normId(x.id, 'exp'), name: x.name || x.title })), ...readArr('erp_accounts_v1').map(x => ({ id: String(x.id || x.code || ''), name: x.name || x.title }))] }
            ];
            const domExtra = Array.from(document.querySelectorAll('#from-account option, #to-account option, #main-account option')).filter(o => o.value).map(o => ({ id: String(o.value), name: o.textContent.trim() }));
            const mergedPool = [...(Array.isArray(window.ACCOUNTS) ? window.ACCOUNTS.filter(a => a && a.id && a.name).map(a => ({ id: String(a.id), name: a.name })) : []), ...domExtra];
            if (mergedPool.length) {
                const seen = new Set(groups.flatMap(g => g.items.map(i => i.id)));
                mergedPool.forEach(a => { if (!seen.has(a.id)) { seen.add(a.id); groups[4].items.push(a); } });
            }
            return groups;
        },
        _normArSearch(s) { return String(s || '').toLowerCase().replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/[\u064B-\u065F]/g, '').trim(); },
        openMobileQRBridge(options = {}) {
            this.activeContext = Object.assign({ target: 'single', blockId: null, docHint: 'auto' }, options);
            this._qrPollBusy = false;
            const ch = this.getMobileQRChannel();
            const origin = window.location.origin;
            const pathDir = window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/') + 1);
            const activeTidPre = (window.SERVER_TENANT && window.SERVER_TENANT.id) || (typeof window.getActiveTenantId === 'function' ? window.getActiveTenantId() : '') || '';
            const cachedWa = this._cachedWaPhone || (activeTidPre ? (localStorage.getItem('magaies_cached_wa_phone_' + activeTidPre) || '') : '');
            const baseMobileUrl = origin + pathDir + 'mobile-receipt-bridge.php?channel=' + encodeURIComponent(ch) + (activeTidPre ? ('&t=' + encodeURIComponent(activeTidPre)) : '');
            const mobileUrl = cachedWa ? (baseMobileUrl + '&wa=' + encodeURIComponent(cachedWa)) : baseMobileUrl;
            const qrSrc = 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&margin=6&data=' + encodeURIComponent(mobileUrl);
            if (location.hostname === 'localhost' || location.hostname === '127.0.0.1') {
                fetch('api/qr_live_bridge.php?action=info&channel=' + encodeURIComponent(ch)).then(r => r.json()).then(inf => {
                    if (inf && inf.lanIp && this._qrUrls && this._qrUrls.ch === ch) {
                        const lanOrigin = location.protocol + '//' + inf.lanIp + (location.port ? ':' + location.port : '');
                        this._qrUrls.studioUrl = lanOrigin + pathDir + 'mobile-receipt-bridge.php?channel=' + encodeURIComponent(ch) + (activeTidPre ? ('&t=' + encodeURIComponent(activeTidPre)) : '');
                        this.updateWaSessionQR();
                    }
                }).catch(() => {});
            }
            let modal = document.getElementById('fin-mobile-qr-modal');
            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'fin-mobile-qr-modal';
                modal.style.cssText = 'position:fixed;inset:0;z-index:9999999;background:rgba(2,6,23,0.82);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;padding:10px;overflow-y:auto;direction:rtl;font-family:Tajawal,sans-serif;';
                document.body.appendChild(modal);
            }
            modal.onmousedown = (ev) => {
                modal._bgDown = (ev.target === modal);
                if (!ev.target.closest('.fin-sess-smart-wrap')) document.querySelectorAll('.fin-sess-smart-dd').forEach(d => d.style.display = 'none');
            };
            modal.onclick = (ev) => {
                ev.stopPropagation();
                if (!ev.target.closest('.fin-sess-smart-wrap')) document.querySelectorAll('.fin-sess-smart-dd').forEach(d => d.style.display = 'none');
                modal._bgDown = false;
            };
            const activeTid = (window.SERVER_TENANT && window.SERVER_TENANT.id) || (typeof window.getActiveTenantId === 'function' ? window.getActiveTenantId() : '') || (document.cookie.match(/(?:^|;\s*)(?:currentTenantId|mg_tenant_id)=([^;]+)/)?.[1] || '');
            const portalUrl = ((location.hostname === 'localhost' || location.hostname === '127.0.0.1') ? 'https://elsajana.com' : location.origin) + '/send-receipt.php' + (activeTid ? ('?t=' + encodeURIComponent(activeTid)) : '');
            const portalQrSrc = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&margin=6&data=' + encodeURIComponent(portalUrl);
            const meta = this.getScreenSessionMeta();
            const isLight = document.documentElement.classList.contains('light-theme');
            const bgCard = isLight ? 'linear-gradient(155deg, var(--lt-card-1, #fffdf8) 0%, var(--lt-card-2, #f3e8d2) 100%)' : 'linear-gradient(155deg,#0f172a,#162238)';
            const txtMain = isLight ? '#0f172a' : '#f8fafc';
            const subBg = isLight ? '#ffffff' : 'rgba(2,6,23,0.62)';
            const bdrMain = isLight ? 'var(--lt-border, #5c2808)' : '#38bdf8';
            const groups = this._collectUniversalAccountGroups();
            this._sessAccountFlat = groups.flatMap(g => g.items.map(it => ({ id: it.id, name: it.name, grp: g.label, norm: this._normArSearch(it.name + ' ' + g.label) })));
            const curFrom = '';
            const curTo = '';
            const curFromName = '';
            const curToName = '';
            const mkSmartBox = (side, idVal, nameVal, bdr, ph) => `<div class="fin-sess-smart-wrap" style="position:relative;" onclick="event.stopPropagation()" onmousedown="event.stopPropagation()"><input type="hidden" id="fin-sess-${side}" value="${String(idVal).replace(/"/g,'&quot;')}"><div style="position:relative;display:flex;align-items:center;"><input type="text" id="fin-sess-${side}-txt" value="${String(nameVal).replace(/"/g,'&quot;')}" autocomplete="off" placeholder="${ph}" onfocus="FinancialOCR.renderSessSmartDD('${side}',this.value)" oninput="FinancialOCR.onSessSmartInput('${side}',this.value)" onkeydown="event.stopPropagation();FinancialOCR.navSessSmartDD(event,'${side}')" onkeyup="event.stopPropagation()" style="width:100%;box-sizing:border-box;padding:9px 12px 9px 30px;border-radius:10px;background:${isLight?'#fff':'#0b1120'};color:${txtMain};border:2px solid ${bdr};font-weight:900;font-size:0.88rem;font-family:Tajawal,sans-serif;outline:none;"><button type="button" onclick="event.stopPropagation();FinancialOCR.clearSessSmart('${side}')" title="مسح" style="position:absolute;left:6px;background:transparent;border:none;color:#94a3b8;font-weight:900;font-size:0.9rem;cursor:pointer;padding:2px 5px;">✕</button></div><div id="fin-sess-${side}-dd" class="fin-sess-smart-dd" style="display:none;position:absolute;top:calc(100% + 4px);right:0;left:0;max-height:200px;overflow-y:auto;background:${isLight?'#ffffff':'#0f172a'};border:2px solid ${bdr};border-radius:12px;box-shadow:0 16px 36px rgba(0,0,0,0.5);z-index:99999999;text-align:right;"></div></div>`;
            this._qrUrls = { studioQr: qrSrc, studioUrl: baseMobileUrl, portalUrl, portalQr: portalQrSrc, ch, screenLabel: meta.label, isLight };
            modal.innerHTML = `<style>html.light-theme #fin-mobile-qr-modal #fin-qr-conn-pill[data-conn="0"]{background:#dc2626 !important;border-color:#991b1b !important;color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;}html.light-theme #fin-mobile-qr-modal #fin-qr-conn-pill[data-conn="1"]{background:#16a34a !important;border-color:#15803d !important;color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;}html.light-theme #fin-mobile-qr-modal #fin-qr-live-status,html.light-theme #fin-mobile-qr-modal #fin-qr-live-status b{color:#1c1917 !important;-webkit-text-fill-color:#1c1917 !important;}html.light-theme #fin-mobile-qr-modal #fin-qr-live-status[data-conn="1"],html.light-theme #fin-mobile-qr-modal #fin-qr-live-status[data-conn="1"] *{color:#ffffff !important;-webkit-text-fill-color:#ffffff !important;}</style><div style="width:min(94vw,440px);max-height:calc(100vh - 16px);overflow:hidden;background:${bgCard};border:2.5px solid ${bdrMain};border-radius:20px;padding:12px 16px;color:${txtMain};text-align:center;box-shadow:0 24px 60px rgba(0,0,0,0.6);">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding-bottom:8px;margin-bottom:10px;border-bottom:1.5px solid ${isLight?'var(--lt-border, #5c2808)':'rgba(148,163,184,0.18)'};">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="font-size:1.02rem;font-weight:900;color:${isLight?'#0c4a6e':'#38bdf8'};-webkit-text-fill-color:${isLight?'#0c4a6e':'#38bdf8'};">📱 ربط الجوال</span>
                        <span id="fin-qr-conn-pill" data-conn="0" style="font-size:0.70rem;font-weight:900;padding:2px 8px;border-radius:999px;background:${isLight?'#dc2626':'rgba(239,68,68,0.22)'};border:1.5px solid ${isLight?'#991b1b':'#ef4444'};color:${isLight?'#ffffff':'#fca5a5'};-webkit-text-fill-color:${isLight?'#ffffff':'#fca5a5'};line-height:1.2;">🔴 غير مرتبط</span>
                    </div>
                    <button type="button" onclick="document.getElementById('fin-mobile-qr-modal').style.display='none'" style="width:28px;height:28px;border-radius:8px;background:${isLight?'#b91c1c':'rgba(239,68,68,0.14)'};border:1.5px solid ${isLight?'#7f1d1d':'#ef4444'};color:${isLight?'#ffffff':'#fca5a5'};-webkit-text-fill-color:${isLight?'#ffffff':'#fca5a5'};font-weight:900;font-size:0.84rem;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;padding:0;" title="إغلاق">✕</button>
                </div>
                <div id="fin-qr-dynamic-stage" style="display:flex;flex-direction:column;align-items:center;gap:8px;margin-bottom:10px;padding:10px 12px;border-radius:16px;background:${subBg};border:1.5px solid ${isLight?'var(--lt-border, #5c2808)':'rgba(56,189,248,0.32)'};">
                    <div style="background:#ffffff;padding:10px;border-radius:16px;border:2px solid ${isLight?'var(--lt-border, #0f172a)':'rgba(226,232,240,0.9)'};box-shadow:0 10px 26px rgba(0,0,0,0.32);">
                        <img id="fin-qr-main-img" src="${qrSrc.replace('size=200x200','size=260x260')}" alt="QR" style="width:210px;height:210px;display:block;border-radius:6px;">
                    </div>
                    <div id="fin-qr-live-status" style="width:100%;padding:7px 10px;border-radius:10px;background:${isLight?'#fffbeb':'rgba(56,189,248,0.12)'};border:1.5px solid ${isLight?'#b45309':'rgba(56,189,248,0.45)'};color:${isLight?'#451a03':'#e0f2fe'};font-weight:800;font-size:0.80rem;line-height:1.42;">📱 افتح <b>كاميرا الهاتف العادية</b> وامسح الكود للربط المباشر.<br><span style="color:${isLight?'#92400e':'#fde047'};font-weight:900;">📶 شرط: أن يكون الموبايل والكمبيوتر على نفس شبكة الواي فاي.</span></div>
                    <button type="button" onclick="FinancialOCR.refreshActiveQRCode()" style="padding:4px 12px;border-radius:999px;background:${isLight?'#0369a1':'rgba(56,189,248,0.16)'};border:1.5px solid ${isLight?'#0c4a6e':'#38bdf8'};color:${isLight?'#ffffff':'#7dd3fc'};-webkit-text-fill-color:${isLight?'#ffffff':'#7dd3fc'};font-weight:900;font-size:0.74rem;cursor:pointer;">🔄 تحديث الباركود</button>
                </div>
                <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;">
                    <button type="button" onclick="document.getElementById('fin-mobile-qr-modal').style.display='none';FinancialOCR.pasteFromClipboardDirect();" style="background:${isLight?'linear-gradient(135deg,#047857,#065f46)':'rgba(16,185,129,0.2)'};border:1.8px solid ${isLight?'#022c22':'#10b981'};color:${isLight?'#ffffff':'#a7f3d0'};-webkit-text-fill-color:${isLight?'#ffffff':'#a7f3d0'};padding:8px;border-radius:10px;font-weight:900;font-size:0.88rem;cursor:pointer;">📋 لصق</button>
                    <button type="button" onclick="document.getElementById('fin-mobile-qr-modal').style.display='none';FinancialOCR.triggerUploadAgain();" style="background:${isLight?'linear-gradient(135deg,#0369a1,#0c4a6e)':'rgba(56,189,248,0.2)'};border:1.8px solid ${isLight?'#082f49':'#0284c7'};color:${isLight?'#ffffff':'#e0f2fe'};-webkit-text-fill-color:${isLight?'#ffffff':'#e0f2fe'};padding:8px;border-radius:10px;font-weight:900;font-size:0.88rem;cursor:pointer;">💻 اللابتوب</button>
                </div>
            </div>`;
            modal.style.display = 'flex';
            this.startMobileQRPoll();
            this.updateWaSessionQR();
        },
        refreshActiveQRCode() {
            this.disconnectMobileQRBridge();
        },
        async showRequestedQR(mode) {
            if (mode === 'icon') mode = 'studio';
            const prevMode = this._lastQrMode;
            this._lastQrMode = mode;
            const stage = document.getElementById('fin-qr-dynamic-stage');
            const ribbon = document.getElementById('fin-qr-mode-ribbon');
            const img = document.getElementById('fin-qr-main-img');
            const st = document.getElementById('fin-qr-live-status');
            const sessBox = document.getElementById('fin-qr-session-controls');
            if (!stage || !img || !st || !this._qrUrls) return;
            if (mode === 'session' && prevMode !== 'session') {
                ['from', 'to'].forEach(s => {
                    const h = document.getElementById('fin-sess-' + s), t = document.getElementById('fin-sess-' + s + '-txt'), d = document.getElementById('fin-sess-' + s + '-dd');
                    if (h) h.value = '';
                    if (t) t.value = '';
                    if (d) d.style.display = 'none';
                });
                this.activeSessionBinding = null;
            }
            const isLightQr = document.documentElement.classList.contains('light-theme');
            const tabTheme = { studio: { color: isLightQr ? '#92400e' : '#f59e0b', title: '📷 QR ربط استوديو الهاتف (بالكاميرا العادية وليست الواتساب)' }, session: { color: isLightQr ? '#5b21b6' : '#9333ea', title: '💬 QR ربط واتساب الهاتف (بالكاميرا العادية وليست الواتساب)' } };
            ['studio', 'session'].forEach(m => {
                const b = document.getElementById('fin-qr-tab-' + m);
                if (!b) return;
                if (m === mode) { b.style.transform = 'scale(1.03)'; b.style.opacity = '1'; b.style.boxShadow = `0 0 0 3px ${tabTheme[m].color}, 0 8px 20px rgba(0,0,0,0.35)`; }
                else { b.style.transform = 'scale(0.97)'; b.style.opacity = '0.55'; b.style.boxShadow = 'none'; }
            });
            stage.style.display = 'block';
            stage.style.borderColor = tabTheme[mode].color;
            if (ribbon) { ribbon.style.background = tabTheme[mode].color; ribbon.style.color = '#ffffff'; ribbon.style.webkitTextFillColor = '#ffffff'; ribbon.textContent = tabTheme[mode].title; }
            if (st) { st.removeAttribute('data-conn'); st.style.background = isLightQr ? '#fffbeb' : 'rgba(245,158,11,0.16)'; st.style.borderColor = isLightQr ? '#92400e' : '#f59e0b'; st.style.color = isLightQr ? '#1c1917' : '#fde68a'; st.style.webkitTextFillColor = isLightQr ? '#1c1917' : '#fde68a'; }
            if (sessBox) sessBox.style.display = (mode === 'session') ? 'block' : 'none';
            if (mode === 'studio') {
                st.innerHTML = '📷 افتح <b>الكاميرا العادية للهاتف وليس الواتساب</b> وامسح الكود لفتح <b>استوديو الهاتف</b> ورفع أو تصوير الإشعارات مباشرة إلى هذا السند للفحص بالذكاء الاصطناعي.';
                img.style.display = 'block';
                img.src = this._qrUrls.studioQr;
            } else if (mode === 'session') {
                await this.updateWaSessionQR();
            }
        },
        renderSessSmartDD(side, q) {
            const other = side === 'from' ? 'to' : 'from';
            const odd = document.getElementById('fin-sess-' + other + '-dd');
            if (odd) odd.style.display = 'none';
            const dd = document.getElementById('fin-sess-' + side + '-dd');
            if (!dd) return;
            const isLight = !!(this._qrUrls && this._qrUrls.isLight);
            const terms = this._normArSearch(q).split(/\s+/).filter(Boolean);
            const list = (this._sessAccountFlat || []).filter(it => !terms.length || terms.every(t => it.norm.includes(t))).slice(0, 60);
            this['_ddList_' + side] = list;
            this['_ddIdx_' + side] = list.length ? 0 : -1;
            const esc = s => String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;');
            dd.innerHTML = list.length ? list.map((it, i) => `<div class="fin-sess-dd-item" data-idx="${i}" onmousedown="event.preventDefault();event.stopPropagation();FinancialOCR.pickSessSmart('${side}',${i})" onclick="event.stopPropagation()" style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:8px 12px;cursor:pointer;border-bottom:1px solid ${isLight?'#f1f5f9':'rgba(148,163,184,0.12)'};background:${i===0?(isLight?'#e0f2fe':'rgba(56,189,248,0.18)'):'transparent'};font-size:0.86rem;font-weight:900;color:${isLight?'#0f172a':'#f8fafc'};"><span>${esc(it.name)}</span><span style="font-size:0.72rem;padding:2px 8px;border-radius:999px;background:${isLight?'#f1f5f9':'rgba(148,163,184,0.18)'};color:${isLight?'#475569':'#cbd5e1'};white-space:nowrap;">${esc(it.grp)}</span></div>`).join('') : `<div style="padding:10px 12px;font-size:0.82rem;font-weight:800;color:#94a3b8;text-align:center;">لا توجد نتائج مطابقة</div>`;
            dd.style.display = 'block';
        },
        onSessSmartInput(side, val) {
            const hid = document.getElementById('fin-sess-' + side);
            if (hid && !val.trim()) { hid.value = ''; this.updateWaSessionQR(); }
            this.renderSessSmartDD(side, val);
        },
        pickSessSmart(side, idx) {
            const it = (this['_ddList_' + side] || [])[idx];
            const hid = document.getElementById('fin-sess-' + side), txt = document.getElementById('fin-sess-' + side + '-txt'), dd = document.getElementById('fin-sess-' + side + '-dd');
            if (it && hid && txt) { hid.value = it.id; txt.value = it.name; }
            if (dd) dd.style.display = 'none';
            this.updateWaSessionQR();
        },
        clearSessSmart(side) {
            const hid = document.getElementById('fin-sess-' + side), txt = document.getElementById('fin-sess-' + side + '-txt');
            if (hid) hid.value = '';
            if (txt) { txt.value = ''; txt.focus(); }
            this.renderSessSmartDD(side, '');
            this.updateWaSessionQR();
        },
        navSessSmartDD(ev, side) {
            const dd = document.getElementById('fin-sess-' + side + '-dd'), list = this['_ddList_' + side] || [];
            if (!dd || dd.style.display === 'none' || !list.length) { if (ev.key === 'ArrowDown') this.renderSessSmartDD(side, ev.target.value); return; }
            const isLight = !!(this._qrUrls && this._qrUrls.isLight);
            if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
                ev.preventDefault();
                this['_ddIdx_' + side] = (this['_ddIdx_' + side] + (ev.key === 'ArrowDown' ? 1 : -1) + list.length) % list.length;
                Array.from(dd.children).forEach((el, i) => { el.style.background = i === this['_ddIdx_' + side] ? (isLight ? '#e0f2fe' : 'rgba(56,189,248,0.18)') : 'transparent'; if (i === this['_ddIdx_' + side]) el.scrollIntoView({ block: 'nearest' }); });
            } else if (ev.key === 'Enter') { ev.preventDefault(); this.pickSessSmart(side, Math.max(0, this['_ddIdx_' + side] || 0)); }
            else if (ev.key === 'Escape') { dd.style.display = 'none'; }
        },
        swapSessionAccounts() {
            const f = document.getElementById('fin-sess-from'), t = document.getElementById('fin-sess-to');
            const ft = document.getElementById('fin-sess-from-txt'), tt = document.getElementById('fin-sess-to-txt');
            if (f && t) { const v = f.value; f.value = t.value; t.value = v; }
            if (ft && tt) { const s = ft.value; ft.value = tt.value; tt.value = s; }
            this.updateWaSessionQR();
        },
        async updateWaSessionQR() {
            const img = document.getElementById('fin-qr-main-img');
            const st = document.getElementById('fin-qr-live-status');
            const ch = (this._qrUrls && this._qrUrls.ch) || this.getMobileQRChannel();
            const fromId = document.getElementById('fin-sess-from')?.value || document.getElementById('from-account')?.value || '';
            const fromName = (document.getElementById('fin-sess-from-txt')?.value || document.getElementById('from-account-search')?.value || '').trim();
            const toId = document.getElementById('fin-sess-to')?.value || document.getElementById('to-account')?.value || document.getElementById('main-account')?.value || '';
            const toName = (document.getElementById('fin-sess-to-txt')?.value || document.getElementById('to-account-search')?.value || document.getElementById('main-account-search')?.value || '').trim();
            this.activeSessionBinding = { fromId, fromName, toId, toName, customerId: fromId, customerName: fromName, bankId: toId, bankName: toName, channel: ch };
            let waPhone = '';
            try {
                const r = await fetch('api/inbound_receipts.php?action=bind_wa_session', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ channel: ch, customer_id: fromId, customer_name: (fromName && toName) ? `${fromName} ⬅ ${toName}` : (fromName || toName), bank_id: toId, bank_name: this._qrUrls?.screenLabel || toName }) });
                const d = await r.json();
                if (d && d.wa_phone) waPhone = String(d.wa_phone).replace(/\D+/g, '');
            } catch (_) {}
            if (!waPhone) {
                try {
                    const activeTid = String((window.SERVER_TENANT && window.SERVER_TENANT.id) || (typeof window.getActiveTenantId === 'function' ? window.getActiveTenantId() : '') || '').trim();
                    const candidates = activeTid ? ['wa_tenant_' + activeTid, ...(activeTid === '1' || activeTid === '12' ? ['default-saas-admin'] : [])] : ['default-saas-admin'];
                    for (const uid of candidates) {
                        const sr = await fetch('api_index.php?r=wa-tenant&endpoint=status&userId=' + encodeURIComponent(uid));
                        const sd = await sr.json();
                        const p = String(sd?.phoneNumber || '').replace(/\D+/g, '');
                        if (p.length >= 7) { waPhone = p; break; }
                    }
                } catch (_) {}
            }
            const tidQ = (window.SERVER_TENANT && window.SERVER_TENANT.id) || (typeof window.getActiveTenantId === 'function' ? window.getActiveTenantId() : '') || '';
            if (waPhone) {
                this._cachedWaPhone = waPhone;
                if (tidQ) { try { localStorage.setItem('magaies_cached_wa_phone_' + tidQ, waPhone); } catch (_) {} }
            } else {
                waPhone = this._cachedWaPhone || (tidQ ? (localStorage.getItem('magaies_cached_wa_phone_' + tidQ) || '') : '');
            }
            const baseStudioUrl = ((this._qrUrls && this._qrUrls.studioUrl) || (window.location.origin + window.location.pathname.replace(/[^/]+$/, '') + 'mobile-receipt-bridge.php?channel=' + encodeURIComponent(ch) + (tidQ ? ('&t=' + encodeURIComponent(tidQ)) : ''))).replace(/&wa=[^&]*/g, '');
            const unifiedUrl = waPhone ? (baseStudioUrl + (baseStudioUrl.includes('?') ? '&' : '?') + 'wa=' + encodeURIComponent(waPhone)) : baseStudioUrl;
            const newQrSrc = 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&margin=6&data=' + encodeURIComponent(unifiedUrl);
            if (img && img.src !== newQrSrc) {
                img.style.display = 'block';
                img.src = newQrSrc;
            }
            if (st) {
                const isLightSt = document.documentElement.classList.contains('light-theme');
                st.innerHTML = `📱 افتح <b>كاميرا الهاتف العادية</b> وامسح الكود للربط المباشر.<br><span style="color:${isLightSt?'#92400e':'#fde047'};font-weight:900;">📶 شرط: أن يكون الموبايل والكمبيوتر على نفس شبكة الواي فاي.</span>`;
            }
        },
        togglePortalIconQR() {
            const box = document.getElementById('fin-portal-qr-expand');
            if (box) box.style.display = (box.style.display === 'none' || !box.style.display) ? 'block' : 'none';
        },
        copyCustomerPortalIconLink() {
            const el = document.getElementById('fin-portal-icon-url');
            const tid = (window.SERVER_TENANT && window.SERVER_TENANT.id) || (typeof window.getActiveTenantId === 'function' ? window.getActiveTenantId() : '') || '';
            const url = el ? el.textContent.trim() : ('https://elsajana.com/send-receipt.php' + (tid ? ('?t=' + encodeURIComponent(tid)) : ''));
            if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(url);
            if (typeof this.showToast === 'function') this.showToast('✅ تم نسخ رابط أيقونة السيطرة! أرسله لأي شخص لتنزل له الأيقونة فوراً.', 'success');
        },
        async disconnectMobileQRBridge() {
            const meta = this.getScreenSessionMeta();
            const oldCh = sessionStorage.getItem(meta.key);
            if (this._qrBridgePollTimer) { clearInterval(this._qrBridgePollTimer); this._qrBridgePollTimer = null; }
            if (oldCh) {
                try { await fetch('api/qr_live_bridge.php?action=disconnect&channel=' + encodeURIComponent(oldCh), { method: 'POST' }); } catch (_) {}
                try { await fetch('api/inbound_receipts.php?action=bind_wa_session', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ channel: oldCh, unbind: true }) }); } catch (_) {}
            }
            this.activeSessionBinding = null;
            sessionStorage.removeItem(meta.key);
            const dot = document.getElementById('btn-fin-qr-dot');
            if (dot) { dot.style.background = '#f59e0b'; dot.style.boxShadow = 'none'; }
            if (typeof this.showToast === 'function') this.showToast('🔌 تم إلغاء ربط الجوال وتوليد رمز جديد', 'info');
            await this.openMobileQRBridge(this.activeContext || {});
        },
        startMobileQRPoll() {
            if (this._qrBridgePollTimer) return;
            this._qrBridgePollTimer = setInterval(async () => {
                if (this._qrPollBusy) return;
                this._qrPollBusy = true;
                try {
                    const ch = this.getMobileQRChannel();
                    const res = await fetch('api/qr_live_bridge.php?action=poll&channel=' + encodeURIComponent(ch));
                    const d = await res.json();
                    if (!d || !d.ok) return;
                    const pill = document.getElementById('fin-qr-conn-pill');
                    if (pill) {
                        const isLight = document.documentElement.classList.contains('light-theme');
                        if (d.mobileConnected) {
                            pill.setAttribute('data-conn', '1');
                            pill.style.background = isLight ? '#16a34a' : 'rgba(16,185,129,0.28)';
                            pill.style.borderColor = isLight ? '#15803d' : '#22c55e';
                            pill.style.color = isLight ? '#ffffff' : '#86efac';
                            pill.style.webkitTextFillColor = isLight ? '#ffffff' : '#86efac';
                            pill.style.boxShadow = '0 0 10px rgba(34,197,94,0.45)';
                            pill.textContent = '🟢 مرتبط';
                        } else {
                            pill.setAttribute('data-conn', '0');
                            pill.style.background = isLight ? '#dc2626' : 'rgba(239,68,68,0.22)';
                            pill.style.borderColor = isLight ? '#991b1b' : '#ef4444';
                            pill.style.color = isLight ? '#ffffff' : '#fca5a5';
                            pill.style.webkitTextFillColor = isLight ? '#ffffff' : '#fca5a5';
                            pill.style.boxShadow = 'none';
                            pill.textContent = '🔴 غير مرتبط';
                        }
                    }
                    const st = document.getElementById('fin-qr-live-status');
                    if (st) {
                        const isLightSt = document.documentElement.classList.contains('light-theme');
                        if (d.mobileConnected) {
                            st.setAttribute('data-conn', '1');
                            st.style.background = isLightSt ? '#065f46' : 'rgba(16,185,129,0.2)'; st.style.borderColor = '#10b981'; st.style.color = isLightSt ? '#ffffff' : '#6ee7b7'; st.style.webkitTextFillColor = isLightSt ? '#ffffff' : '#6ee7b7';
                            st.textContent = d.waBound ? `🟢 جلسة الواتساب مرتبطة ونشطة (${d.waBoundPhone || ''})! أرسل أو حوّل الإشعارات لواتساب المؤسسة لتفتح هنا فوراً.` : '🟢 الجوال متصل الآن! اختر الإشعار من الهاتف ليفتح هنا فوراً...';
                        } else {
                            st.setAttribute('data-conn', '0');
                            st.style.background = isLightSt ? '#fef2f2' : 'rgba(239,68,68,0.14)'; st.style.borderColor = isLightSt ? '#dc2626' : 'rgba(239,68,68,0.45)'; st.style.color = isLightSt ? '#991b1b' : '#fca5a5'; st.style.webkitTextFillColor = isLightSt ? '#991b1b' : '#fca5a5';
                            st.textContent = '🔴 غير مرتبط — امسح الكود بكاميرا الجوال للربط المباشر';
                        }
                    }
                    const dot = document.getElementById('btn-fin-qr-dot');
                    if (dot) { dot.style.background = d.mobileConnected ? '#22c55e' : '#f59e0b'; dot.style.boxShadow = d.mobileConnected ? '0 0 8px #22c55e' : 'none'; }
                    const recs = (Array.isArray(d.unprocessedReceipts) ? d.unprocessedReceipts : []).filter(r => r.receiptId && !this._qrProcessedIds[r.receiptId]);
                    if (!recs.length) return;
                    recs.forEach(r => { this._qrProcessedIds[r.receiptId] = true; });
                    // Download images in controlled waves of 6 so 50-100 receipts never saturate browser connections
                    const files = [];
                    const ackedIds = [];
                    for (let wi = 0; wi < recs.length; wi += 6) {
                        const chunk = recs.slice(wi, wi + 6);
                        const part = await Promise.all(chunk.map(async (rec) => {
                            try {
                                const sep = rec.fileUrl.includes('?') ? '&' : '?';
                                const imgRes = await fetch(rec.fileUrl + sep + '_t=' + Date.now());
                                if (!imgRes.ok) return null;
                                const blob = await imgRes.blob();
                                ackedIds.push(rec.receiptId);
                                const fObj = new File([blob], rec.fileName || 'mobile_receipt.jpg', { type: rec.mimeType || blob.type || 'image/jpeg' });
                                if (rec.ocrData && typeof rec.ocrData === 'object' && Number(rec.ocrData.amount) > 0) fObj._precomputedOcr = rec.ocrData;
                                return fObj;
                            } catch (_) { delete this._qrProcessedIds[rec.receiptId]; return null; }
                        }));
                        part.forEach(f => { if (f) files.push(f); });
                    }
                    if (ackedIds.length) {
                        fetch('api/qr_live_bridge.php?action=ack_receipt&channel=' + encodeURIComponent(ch), {
                            method: 'POST', headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ channel: ch, receiptIds: ackedIds })
                        }).catch(() => {});
                    }
                    if (files.length) {
                        const m = document.getElementById('fin-mobile-qr-modal');
                        if (m) m.style.display = 'none';
                        this.activeContext = Object.assign({ target: 'single', blockId: null, docHint: 'auto' }, this.activeContext || {});
                        this.enqueueBridgeFiles(files);
                    }
                } catch (e) {} finally { this._qrPollBusy = false; }
            }, 450);
            if (!this._qrVisBound) {
                this._qrVisBound = true;
                const pingNow = () => { if (this._qrBridgePollTimer && !this._qrPollBusy) fetch('api/qr_live_bridge.php?action=poll&channel=' + encodeURIComponent(this.getMobileQRChannel())).catch(() => {}); };
                document.addEventListener('visibilitychange', () => { if (!document.hidden) pingNow(); });
                window.addEventListener('focus', pingNow);
            }
        },

        enqueueBridgeFiles(files) {
            if (!files || !files.length) return;
            this._bridgeQueue = (this._bridgeQueue || []).concat(files);
            if (this._bridgeAuditTimer) { clearTimeout(this._bridgeAuditTimer); this._bridgeAuditTimer = null; }
            if (this._bridgeStreamActive) {
                this.totalFilesCount = (this.batchItems ? this.batchItems.length : 0) + this._bridgeQueue.length;
                this.showStreamingIndicator(true, this.batchItems ? this.batchItems.length : 0, this.totalFilesCount);
                return;
            }
            if (this._bridgeCoalesceTimer) clearTimeout(this._bridgeCoalesceTimer);
            const isOpen = (document.getElementById('financial-ocr-review-modal')?.style.display === 'flex');
            this._bridgeCoalesceTimer = setTimeout(() => {
                this._bridgeCoalesceTimer = null;
                if (!this._bridgeStreamActive && this._bridgeQueue && this._bridgeQueue.length) this._drainBridgeBatch();
            }, isOpen ? 120 : 40);
        },

        getEffectiveBatchCap() {
            return { cap: 250, stressLeft: 0 };
        },

        async _drainBridgeBatch() {
            if (this._bridgeStreamActive) return;
            this._bridgeStreamActive = true;
            try {
                while (this._bridgeQueue && this._bridgeQueue.length) {
                    const isOpen = (document.getElementById('financial-ocr-review-modal')?.style.display === 'flex');
                    if (!isOpen || !this.batchItems || !this.batchItems.length) {
                        const firstOne = this._bridgeQueue.splice(0, 1);
                        await this.handleFileSelected({ files: firstOne, _fromBridge: true });
                        continue;
                    }
                    this.isStreamingInBackground = true;
                    const updateTot = () => {
                        this.totalFilesCount = Math.max(this.totalFilesCount || 0, (this.batchItems.length || 0) + (this._bridgeQueue ? this._bridgeQueue.length : 0));
                        this.showStreamingIndicator(true, this.batchItems.length, this.totalFilesCount);
                    };
                    updateTot();
                    const WORKER_COUNT = 2;
                    const workers = Array.from({ length: WORKER_COUNT }, async (_, wi) => {
                        if (wi > 0) await new Promise(r => setTimeout(r, wi * 300));
                        while (this._bridgeQueue && this._bridgeQueue.length) {
                            const effCap = this.getEffectiveBatchCap(true, (this.batchItems?.length || 0) + this._bridgeQueue.length).cap;
                            if ((this.batchItems?.length || 0) >= effCap) {
                                const dropped = this._bridgeQueue.length;
                                this._bridgeQueue = [];
                                if (dropped > 0) this.showToast(`⚠️ الحد الأقصى للدفعة الواحدة هو ${effCap} إشعاراً — تم قبول ${effCap} وإيقاف الزائد (${dropped}).`, 'warning', 5500);
                                break;
                            }
                            const f = this._bridgeQueue.shift();
                            if (!f) break;
                            try {
                                const item = f.base64 ? f : await this.compressImage(f);
                                let extracted = (f._precomputedOcr && Number(f._precomputedOcr.amount) > 0) ? f._precomputedOcr : null;
                                if (!extracted) {
                                    try {
                                        extracted = await this.requestOCRData(item.base64, 0, 0, false, false);
                                    } catch (ocrErr) {
                                        extracted = { doc_type: 'bank_transfer', amount: 0, transaction_ref: '', bank_name: '', date: '', time: '', summary: 'تعذر الفحص مؤقتاً، اضغط 🔄 لإعادة القراءة', rejection_reason: '⚠️ تعذر الفحص المؤقت — اضغط 🔄 لإعادة المحاولة' };
                                    }
                                }
                                if ((this.batchItems?.length || 0) >= effCap) break;
                                this.batchItems.push({ id: 'doc_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6), fileName: item.fileName, base64: item.base64, data: extracted, originalData: JSON.parse(JSON.stringify(extracted)), applied: false });
                                updateTot();
                                this.renderBatchTabs();
                            } catch (_) {}
                            await new Promise(r => setTimeout(r, 220));
                        }
                    });
                    await Promise.all(workers);
                }
                this.isStreamingInBackground = false;
                this.showStreamingIndicator(false, this.batchItems.length, this.batchItems.length);
                this.renderBatchTabs();
                this.updateReferenceValidationUI(this.batchItems[this.currentBatchIndex]?.data || {});
            } finally {
                this._bridgeStreamActive = false;
                this.triggerGoldenAutoRefresh();
                this.scheduleSettledBatchAudit();
            }
        },

        scheduleSettledBatchAudit() {
            if (this._bridgeAuditTimer) clearTimeout(this._bridgeAuditTimer);
            const curModal = document.getElementById('financial-ocr-batch-alert-modal');
            if (curModal) curModal.style.display = 'none';
            this._bridgeAuditTimer = setTimeout(() => {
                const anyRefreshing = Array.isArray(this.batchItems) && this.batchItems.some(it => it && it.isAutoRefreshing);
                if (this.isStreamingInBackground || this._bridgeStreamActive || anyRefreshing || (this._bridgeQueue && this._bridgeQueue.length)) {
                    this.scheduleSettledBatchAudit();
                    return;
                }
                this._bridgeAuditTimer = null;
                this.checkBatchAuditAlerts();
            }, 6500);
        },

        async inspectReceiptDirect(receipt, blockId = '1') {
            if (!receipt) return;
            const isSinglePage = /single-cash-payment\.php/i.test(window.location.pathname || '');
            this.activeContext = {
                target: isSinglePage ? 'single' : 'multi',
                blockId: isSinglePage ? null : blockId,
                docHint: 'transfer'
            };

            const imageUrl = receipt.receipt_image || 'assets/sample_receipt_bok.png';
            const parsedAmount = parseFloat(receipt.amount || 0);

            const docData = {
                is_financial_doc: true,
                is_approved_template: true,
                doc_type: 'bank_transfer',
                bank_name: receipt.bank_name || 'بنك الخرطوم',
                app_name: 'بنكك',
                transaction_ref: receipt.transfer_no || '',
                amount: parsedAmount,
                currency: receipt.currency || 'SDG',
                date: (receipt.created_at || '').split(' ')[0] || new Date().toISOString().split('T')[0],
                sender_name: receipt.customer_name || '',
                sender_account: receipt.sender_account || '',
                receiver_name: receipt.receiver_name || '',
                receiver_account: receipt.receiver_account || '',
                notes: receipt.notes || '',
                confidence_score: 99,
                tampering_score: (receipt.status === 'duplicate_rejected' ? 85 : 0),
                is_suspicious: (receipt.status === 'duplicate_rejected'),
                summary: `إشعار تحويل بنكك بمبلغ ${parsedAmount.toLocaleString('en-US', {minimumFractionDigits: 2})} جنيه سوداني للعميل (${receipt.customer_name}) برقم عملية ${receipt.transfer_no || ''}`
            };

            try {
                const res = await fetch(imageUrl);
                const blob = await res.blob();
                const reader = new FileReader();
                reader.onload = (e) => {
                    const base64 = e.target.result;
                    this.batchItems = [{
                        id: 'receipt_' + receipt.id,
                        fileName: `إشعار_${receipt.customer_name || 'بنكك'}.jpg`,
                        base64: base64,
                        data: docData,
                        originalData: JSON.parse(JSON.stringify(docData)),
                        applied: false
                    }];
                    this.currentBatchIndex = 0;
                    this.selectBatchItem(0);
                };
                reader.readAsDataURL(blob);
            } catch (err) {
                this.batchItems = [{
                    id: 'receipt_' + receipt.id,
                    fileName: `إشعار_${receipt.customer_name || 'بنكك'}.jpg`,
                    base64: imageUrl,
                    data: docData,
                    originalData: JSON.parse(JSON.stringify(docData)),
                    applied: false
                }];
                this.currentBatchIndex = 0;
                this.selectBatchItem(0);
            }
        },

        // ═══ WhatsApp AI Hybrid Ingest System ═══
        whatsAppSelectedFiles: [],
        _globalPasteBound: false,

        openWhatsAppIngest(options = {}) {
            this.activeContext = Object.assign({
                target: 'multi',
                blockId: null,
                docHint: 'auto'
            }, options);

            this.whatsAppSelectedFiles = [];
            this.renderWhatsAppTray();

            const modal = document.getElementById('financial-ocr-whatsapp-modal');
            if (modal) {
                modal.style.display = 'flex';
                this.initGlobalPasteListener();
            } else {
                this.openScanner(options);
            }
        },

        closeWhatsAppIngest() {
            const modal = document.getElementById('financial-ocr-whatsapp-modal');
            if (modal) {
                modal.style.display = 'none';
            }
            this.whatsAppSelectedFiles = [];
        },

        openWhatsAppWebPopup() {
            const width = Math.min(1000, window.screen.availWidth - 100);
            const height = Math.min(800, window.screen.availHeight - 100);
            const left = Math.max(20, (window.screen.availWidth - width) / 2);
            const top = Math.max(20, (window.screen.availHeight - height) / 2);

            const popup = window.open('https://web.whatsapp.com', 'WhatsAppWebPopup', `width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes,status=no`);
            if (popup) {
                try { popup.focus(); } catch (e) {}
                this.showToast('💡 تم فتح واتساب ويب! يمكنك نسخ صورة الإشعار ولصقها هنا بـ Ctrl+V أو سحبها مباشرة إلى هذا المربع.', 'info');
            } else {
                window.open('https://web.whatsapp.com', '_blank');
                this.showToast('💡 تم فتح واتساب ويب في تبويب جديد! انسخ الإشعار ثم اضغط Ctrl+V هنا.', 'info');
            }
        },

        async pasteFromClipboard() {
            try {
                if (navigator.clipboard && navigator.clipboard.read) {
                    const items = await navigator.clipboard.read();
                    const newFiles = [];
                    for (const item of items) {
                        for (const type of item.types) {
                            if (type.startsWith('image/')) {
                                const blob = await item.getType(type);
                                const ext = type.split('/')[1] || 'png';
                                const file = new File([blob], `whatsapp_pasted_${Date.now()}_${newFiles.length + 1}.${ext}`, { type: blob.type });
                                newFiles.push(file);
                            }
                        }
                    }
                    if (newFiles.length > 0) {
                        this.handleWhatsAppFiles(newFiles);
                        this.showToast(`✅ تم لصق ${newFiles.length} ${newFiles.length === 1 ? 'إشعار' : 'إشعارات'} بنجاح من الحافظة!`, 'success');
                        return;
                    }
                }
            } catch (err) {
                console.warn('Clipboard read error:', err);
            }

            // Fallback instruction
            this.showToast('💡 قم بنسخ صورة الإشعار من الواتساب (Copy Image) ثم اضغط [Ctrl + V] في الكيبورد للصقها فوراً!', 'info', 6000);
        },

        async pasteFromClipboardDirect() {
            try {
                const newFiles = [];
                if (navigator.clipboard && navigator.clipboard.read) {
                    const items = await navigator.clipboard.read();
                    for (const item of items) {
                        for (const type of item.types) {
                            if (type.startsWith('image/')) {
                                const blob = await item.getType(type);
                                const ext = type.split('/')[1] || 'png';
                                const file = new File([blob], `whatsapp_pasted_${Date.now()}_${newFiles.length + 1}.${ext}`, { type: blob.type });
                                newFiles.push(file);
                            }
                        }
                    }
                }
                if (newFiles.length > 0) {
                    this.activeContext = Object.assign({ target: 'multi', blockId: null, docHint: 'auto' }, this.activeContext || {});
                    await this.handleFileSelected({ files: newFiles });
                    return;
                }
            } catch (err) {
                console.warn('Clipboard direct read error:', err);
            }

            this.showToast('💡 قم بنسخ صورة الإشعار من الواتساب (Copy Image) ثم اضغط [Ctrl + V] في الكيبورد للصقها وتفريغها فوراً!', 'info', 6000);
        },

        handleWhatsAppDirectFiles(filesList) {
            if (!filesList || filesList.length === 0) return;
            this.activeContext = Object.assign({ target: 'multi', blockId: null, docHint: 'auto' }, this.activeContext || {});
            this.handleFileSelected({ files: Array.from(filesList) });
        },

        handleWhatsAppDirectDrop(event) {
            event.preventDefault();
            event.stopPropagation();
            const dock = document.getElementById('mcp-whatsapp-ingest-dock');
            if (dock) {
                dock.style.borderColor = '#25D366';
                dock.style.background = 'linear-gradient(135deg, rgba(37,211,102,0.12), rgba(15,23,42,0.75))';
            }
            const files = event.dataTransfer ? event.dataTransfer.files : [];
            if (files && files.length > 0) {
                this.activeContext = Object.assign({ target: 'multi', blockId: null, docHint: 'auto' }, this.activeContext || {});
                this.handleFileSelected({ files: Array.from(files) });
            } else {
                this.handleWhatsAppDrop(event);
            }
        },

        initGlobalPasteListener() {
            if (this._globalPasteBound) return;
            this._globalPasteBound = true;

            window.addEventListener('paste', (e) => {
                const items = (e.clipboardData || e.originalEvent?.clipboardData)?.items;
                const files = (e.clipboardData || e.originalEvent?.clipboardData)?.files;
                
                let hasImage = false;
                const newFiles = [];

                // Check clipboard items
                if (items && items.length > 0) {
                    for (let i = 0; i < items.length; i++) {
                        if (items[i].type && items[i].type.indexOf('image') !== -1) {
                            hasImage = true;
                            const blob = items[i].getAsFile();
                            if (blob) {
                                const ext = blob.type.split('/')[1] || 'png';
                                const file = new File([blob], `whatsapp_pasted_${Date.now()}_${i + 1}.${ext}`, { type: blob.type });
                                newFiles.push(file);
                            }
                        }
                    }
                }

                // Check clipboard files fallback
                if (newFiles.length === 0 && files && files.length > 0) {
                    for (let i = 0; i < files.length; i++) {
                        if (files[i].type && files[i].type.startsWith('image/')) {
                            hasImage = true;
                            newFiles.push(files[i]);
                        }
                    }
                }

                if (hasImage && newFiles.length > 0) {
                    e.preventDefault();
                    
                    const whatsappModal = document.getElementById('financial-ocr-whatsapp-modal');
                    if (whatsappModal && whatsappModal.style.display === 'flex') {
                        this.handleWhatsAppFiles(newFiles);
                        this.showToast(`✅ تم التقاط ${newFiles.length} ${newFiles.length === 1 ? 'إشعار' : 'إشعارات'} من الواتساب عبر الحافظة (Paste) بنجاح!`, 'success');
                        return;
                    }

                    const reviewModal = document.getElementById('financial-ocr-review-modal');
                    const isReviewOpen = (reviewModal && reviewModal.style.display === 'flex');

                    // Direct scan & auto-fill / append to active batch
                    this.activeContext = Object.assign({ target: 'multi', blockId: null, docHint: 'auto' }, this.activeContext || {});
                    this.handleFileSelected({ files: newFiles });

                    if (isReviewOpen) {
                        this.showToast(`📋 تم التقاط ${newFiles.length} ${newFiles.length === 1 ? 'إشعار' : 'إشعارات'} من الحافظة (Ctrl+V) وإضافتها للدفعة الحالية!`, 'success');
                    } else {
                        this.showToast(`📋 تم التقاط ${newFiles.length} ${newFiles.length === 1 ? 'إشعار' : 'إشعارات'} من الحافظة (Ctrl+V) وبدء التفريغ الفوري!`, 'success');
                    }
                }
            });
        },

        async handleWhatsAppDrop(event) {
            event.preventDefault();
            event.stopPropagation();
            const dropzone = document.getElementById('whatsapp-dropzone');
            if (dropzone) {
                dropzone.style.background = 'rgba(37,211,102,0.06)';
                dropzone.style.borderColor = '#25D366';
            }

            // 1. Direct files from Windows Explorer / Desktop / Downloads
            if (event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files.length > 0) {
                this.handleWhatsAppFiles(event.dataTransfer.files);
                return;
            }

            // 2. Items with file/blob kind
            if (event.dataTransfer && event.dataTransfer.items && event.dataTransfer.items.length > 0) {
                const itemFiles = [];
                for (let i = 0; i < event.dataTransfer.items.length; i++) {
                    const item = event.dataTransfer.items[i];
                    if (item.kind === 'file') {
                        const f = item.getAsFile();
                        if (f) itemFiles.push(f);
                    }
                }
                if (itemFiles.length > 0) {
                    this.handleWhatsAppFiles(itemFiles);
                    return;
                }
            }

            // 3. HTML with <img> tags dragged directly from WhatsApp Web tabs
            const html = event.dataTransfer ? event.dataTransfer.getData('text/html') : '';
            if (html) {
                try {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const img = doc.querySelector('img');
                    if (img && img.src && (img.src.startsWith('http') || img.src.startsWith('data:image'))) {
                        const res = await fetch(img.src);
                        const blob = await res.blob();
                        const ext = blob.type.split('/')[1] || 'png';
                        const file = new File([blob], `whatsapp_dragged_${Date.now()}.${ext}`, { type: blob.type });
                        this.handleWhatsAppFiles([file]);
                        return;
                    }
                } catch (err) {
                    console.warn('Failed to parse dragged img src:', err);
                }
            }

            // 4. URL string
            const url = event.dataTransfer ? (event.dataTransfer.getData('URL') || event.dataTransfer.getData('text/uri-list')) : '';
            if (url && (url.startsWith('http') || url.startsWith('data:image'))) {
                try {
                    const res = await fetch(url);
                    const blob = await res.blob();
                    const ext = blob.type.split('/')[1] || 'png';
                    const file = new File([blob], `whatsapp_dragged_${Date.now()}.${ext}`, { type: blob.type });
                    this.handleWhatsAppFiles([file]);
                    return;
                } catch (err) {
                    console.warn('Failed to fetch dragged URL:', err);
                }
            }

            this.showToast('💡 لنسخ صورة من واتساب ويب: اضغط كليك يمين على الصورة في الواتساب واختر Copy Image ثم اضغط [📋 لصق من الحافظة] أو Ctrl+V هنا!', 'info', 6000);
        },

        handleWhatsAppFiles(filesList) {
            if (!filesList || filesList.length === 0) return;
            const incoming = Array.from(filesList).filter(f => f.type.startsWith('image/') || f.name.match(/\.(png|jpe?g|webp|gif|bmp|pdf)$/i));
            if (incoming.length === 0) {
                this.showToast('⚠️ يرجى اختيار ملفات صور لإشعارات التحويل (PNG, JPG, JPEG)', 'warning');
                return;
            }

            this.whatsAppSelectedFiles.push(...incoming);
            this.renderWhatsAppTray();
            this.playSuccessSound();
            this.showToast(`📥 تم تجميع ${incoming.length} إشعار جديد (الإجمالي: ${this.whatsAppSelectedFiles.length} إشعار جاهز للمسح)`, 'info');
        },

        removeWhatsAppFile(idx) {
            if (idx >= 0 && idx < this.whatsAppSelectedFiles.length) {
                this.whatsAppSelectedFiles.splice(idx, 1);
                this.renderWhatsAppTray();
            }
        },

        clearWhatsAppTray() {
            this.whatsAppSelectedFiles = [];
            this.renderWhatsAppTray();
        },

        renderWhatsAppTray() {
            const wrapper = document.getElementById('whatsapp-tray-wrapper');
            const gallery = document.getElementById('whatsapp-tray-gallery');
            const countBadge = document.getElementById('whatsapp-tray-count-badge');
            const startBtn = document.getElementById('btn-start-whatsapp-scan');
            const startBtnText = document.getElementById('btn-start-whatsapp-scan-text');
            const clearBtn = document.getElementById('btn-clear-whatsapp-tray');

            const count = this.whatsAppSelectedFiles.length;

            if (count > 0) {
                if (wrapper) wrapper.style.display = 'block';
                if (clearBtn) clearBtn.style.display = 'inline-flex';
                if (countBadge) countBadge.textContent = `🖼️ الإشعارات الجاهزة للمسح: ( ${count} ${count === 1 ? 'إشعار' : 'إشعارات'} )`;
                if (startBtn) {
                    startBtn.disabled = false;
                    startBtn.style.opacity = '1';
                    startBtn.style.cursor = 'pointer';
                }
                if (startBtnText) startBtnText.textContent = `🚀 ابدأ المسح وتفريغ البيانات في السند (${count} ${count === 1 ? 'إشعار' : 'إشعارات'})`;

                if (gallery) {
                    gallery.innerHTML = '';
                    this.whatsAppSelectedFiles.forEach((file, idx) => {
                        const card = document.createElement('div');
                        card.style.cssText = 'position:relative; flex:0 0 105px; width:105px; height:125px; background:#1e293b; border:1.5px solid #25D366; border-radius:10px; overflow:hidden; display:flex; flex-direction:column; box-shadow:0 4px 12px rgba(0,0,0,0.5);';

                        const delBtn = document.createElement('button');
                        delBtn.type = 'button';
                        delBtn.innerHTML = '✕';
                        delBtn.style.cssText = 'position:absolute; top:4px; right:4px; z-index:5; width:22px; height:22px; border-radius:50%; background:rgba(239,68,68,0.9); color:#fff; border:none; font-size:0.75rem; font-weight:900; cursor:pointer; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(0,0,0,0.5);';
                        delBtn.onclick = (e) => {
                            e.stopPropagation();
                            FinancialOCR.removeWhatsAppFile(idx);
                        };

                        const badge = document.createElement('div');
                        badge.style.cssText = 'position:absolute; top:4px; left:4px; z-index:5; background:rgba(15,23,42,0.85); color:#86efac; border:1px solid #25D366; font-size:0.65rem; font-weight:900; padding:1px 5px; border-radius:6px;';
                        badge.textContent = `#${idx + 1}`;

                        const imgWrap = document.createElement('div');
                        imgWrap.style.cssText = 'flex:1; width:100%; background:#0f172a; display:flex; align-items:center; justify-content:center; overflow:hidden;';

                        const img = document.createElement('img');
                        img.style.cssText = 'width:100%; height:100%; object-fit:cover;';
                        const objectUrl = URL.createObjectURL(file);
                        img.src = objectUrl;

                        const nameLbl = document.createElement('div');
                        nameLbl.style.cssText = 'padding:3px 6px; background:rgba(15,23,42,0.95); color:#e2e8f0; font-size:0.65rem; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; text-align:center; direction:ltr;';
                        nameLbl.textContent = file.name || `إشعار #${idx + 1}`;

                        card.appendChild(delBtn);
                        card.appendChild(badge);
                        imgWrap.appendChild(img);
                        card.appendChild(imgWrap);
                        card.appendChild(nameLbl);
                        gallery.appendChild(card);
                    });
                }
            } else {
                if (wrapper) wrapper.style.display = 'none';
                if (clearBtn) clearBtn.style.display = 'none';
                if (countBadge) countBadge.textContent = '🖼️ الإشعارات الجاهزة للمسح: ( 0 إشعار )';
                if (startBtn) {
                    startBtn.disabled = true;
                    startBtn.style.opacity = '0.5';
                    startBtn.style.cursor = 'not-allowed';
                }
                if (startBtnText) startBtnText.textContent = 'ابدأ المسح وتفريغ البيانات في السند (0 إشعار)';
                if (gallery) gallery.innerHTML = '';
            }
        },

        async startWhatsAppScan() {
            if (!this.whatsAppSelectedFiles || this.whatsAppSelectedFiles.length === 0) {
                this.showToast('⚠️ يرجى إضافة إشعار واحد على الأقل قبل بدء المسح', 'warning');
                return;
            }

            const filesToProcess = [...this.whatsAppSelectedFiles];
            this.closeWhatsAppIngest();
            await this.handleFileSelected({ files: filesToProcess });
        },

        // Navigation between batch items (Arrows and Tabs)
        prevItem() {
            if (!this.batchItems || this.batchItems.length <= 1) return;
            this.syncCurrentItemFromForm();
            const newIdx = (this.currentBatchIndex > 0) ? this.currentBatchIndex - 1 : this.batchItems.length - 1;
            this.selectBatchItem(newIdx);
        },

        nextItem() {
            if (!this.batchItems || this.batchItems.length <= 1) return;
            this.syncCurrentItemFromForm();
            const newIdx = (this.currentBatchIndex < this.batchItems.length - 1) ? this.currentBatchIndex + 1 : 0;
            this.selectBatchItem(newIdx);
        },

        // Update Image Preview Transform (Smooth Scale, Pan, and Rotation)
        updatePreviewTransform() {
            const img = document.getElementById('ocr-preview-img');
            const container = document.getElementById('ocr-preview-container');
            const badge = document.getElementById('ocr-preview-zoom-badge');
            if (!img) return;

            const z = this.previewZoom;
            img.style.transform = `translate(${z.translateX}px, ${z.translateY}px) scale(${z.scale}) rotate(${this.previewRotation || 0}deg)`;

            if (badge) {
                badge.textContent = `${Math.round(z.scale * 100)}%`;
                if (Math.abs(z.scale - 1) > 0.05 || (this.previewRotation % 360 !== 0)) {
                    badge.style.background = 'linear-gradient(135deg, #0284c7, #0369a1)';
                    badge.style.borderColor = '#38bdf8';
                    badge.style.color = '#ffffff';
                    badge.style.boxShadow = '0 0 10px rgba(56,189,248,0.5)';
                } else {
                    badge.style.background = 'rgba(56,189,248,0.22)';
                    badge.style.borderColor = '#38bdf8';
                    badge.style.color = '#e0f2fe';
                    badge.style.boxShadow = 'none';
                }
            }

            if (container) {
                container.style.paddingLeft = '2mm';
                container.style.paddingRight = '2mm';
                container.style.boxSizing = 'border-box';
                if (z.isDragging) {
                    container.style.cursor = 'grabbing';
                } else if (z.scale > 1.05) {
                    container.style.cursor = 'grab';
                } else {
                    container.style.cursor = 'zoom-in';
                }
            }

            const banner = document.getElementById('ocr-preview-status-banner');
            if (banner) {
                if (z.scale > 1.05 || z.isDragging) {
                    banner.style.opacity = '0.15';
                    banner.style.pointerEvents = 'none';
                } else if (banner.style.display === 'flex') {
                    banner.style.opacity = '1';
                    banner.style.pointerEvents = 'auto';
                }
            }

            this.updateFullSizeButtonState();
        },

        zoomInPreview() {
            this.previewZoom.scale = Math.min(this.previewZoom.scale * 1.25, 6.0);
            this.updatePreviewTransform();
        },

        zoomOutPreview() {
            this.previewZoom.scale = Math.max(this.previewZoom.scale / 1.25, 0.5);
            if (this.previewZoom.scale <= 1.02) {
                this.previewZoom.scale = 1.0;
                this.previewZoom.translateX = 0;
                this.previewZoom.translateY = 0;
            }
            this.updatePreviewTransform();
        },

        // Focus specifically on the vital data region at default 137% zoom with 2mm side margins
        focusDataRegion() {
            this.previewZoom.scale = 1.37;
            this.previewZoom.translateX = 0;
            this.previewZoom.translateY = 0;
            this.previewZoom.isDragging = false;
            this.previewZoom.hasMoved = false;
            this.updatePreviewTransform();
        },

        resetToFullSize() {
            this.previewZoom.scale = 1.0;
            this.previewZoom.translateX = 0;
            this.previewZoom.translateY = 0;
            this.previewZoom.isDragging = false;
            this.previewZoom.hasMoved = false;
            this.updatePreviewTransform();
        },

        toggleFullSizeView() {
            if (this.previewZoom.scale > 1.05) {
                this._userManualZoomed = true;
                this.resetToFullSize();
            } else {
                this._userManualZoomed = false;
                this.focusDataRegion();
            }
        },

        updateFullSizeButtonState() {
            const btn = document.getElementById('btn-full-size-preview');
            const textSpan = document.getElementById('btn-full-size-text');
            if (!btn || !textSpan) return;

            if (this.previewZoom.scale > 1.05) {
                textSpan.textContent = 'الحجم الكامل';
                btn.title = 'عرض المستند بالحجم الكامل (100%)';
                btn.style.borderColor = '#10b981';
                btn.style.color = '#a7f3d0';
            } else {
                textSpan.textContent = 'تركيز البيانات';
                btn.title = 'التركيز على منطقة البيانات (المبلغ ورقم التحويلة)';
                btn.style.borderColor = '#38bdf8';
                btn.style.color = '#7dd3fc';
            }
        },

        resetPreviewZoom() {
            this.previewZoom.scale = 1.37;
            this.previewZoom.translateX = 0;
            this.previewZoom.translateY = 0;
            this.previewZoom.isDragging = false;
            this.previewZoom.hasMoved = false;
            this.updatePreviewTransform();
        },

        // Rotate Image Preview 90 degrees
        rotatePreviewImage() {
            this.previewRotation = ((this.previewRotation || 0) + 90) % 360;
            this.updatePreviewTransform();
        },

        // Bind Mouse Wheel (الرولا) and Pan Events on Preview Container
        bindPreviewZoomEvents() {
            if (this._previewZoomBound) return;
            const container = document.getElementById('ocr-preview-container');
            if (!container) return;

            // 1. Mouse Wheel Zoom (عجلة الفأرة / الرولا)
            container.addEventListener('wheel', (e) => {
                e.preventDefault();
                e.stopPropagation();

                const factor = (e.deltaY < 0) ? 1.18 : (1 / 1.18);
                const currentScale = this.previewZoom.scale;
                const newScale = Math.min(Math.max(currentScale * factor, 0.6), 6.0);

                if (newScale <= 1.02 && factor < 1) {
                    this.previewZoom.scale = 1.0;
                    this.previewZoom.translateX = 0;
                    this.previewZoom.translateY = 0;
                } else {
                    const rect = container.getBoundingClientRect();
                    const mouseX = e.clientX - (rect.left + rect.width / 2);
                    const mouseY = e.clientY - (rect.top + rect.height / 2);

                    const scaleRatio = newScale / currentScale;
                    this.previewZoom.translateX = mouseX - (mouseX - this.previewZoom.translateX) * scaleRatio;
                    this.previewZoom.translateY = mouseY - (mouseY - this.previewZoom.translateY) * scaleRatio;
                    this.previewZoom.scale = newScale;
                }

                this.updatePreviewTransform();
            }, { passive: false });

            // 2. Mouse Drag / Pan (التحريك بالسحب بالماوس)
            container.addEventListener('mousedown', (e) => {
                if (e.button !== 0) return; // Left button only
                this.previewZoom.isDragging = true;
                this.previewZoom.hasMoved = false;
                this.previewZoom.startX = e.clientX - this.previewZoom.translateX;
                this.previewZoom.startY = e.clientY - this.previewZoom.translateY;
                container.style.cursor = 'grabbing';
            });

            window.addEventListener('mousemove', (e) => {
                if (!this.previewZoom.isDragging) return;
                const newX = e.clientX - this.previewZoom.startX;
                const newY = e.clientY - this.previewZoom.startY;
                if (Math.abs(newX - this.previewZoom.translateX) > 3 || Math.abs(newY - this.previewZoom.translateY) > 3) {
                    this.previewZoom.hasMoved = true;
                }
                this.previewZoom.translateX = newX;
                this.previewZoom.translateY = newY;
                this.updatePreviewTransform();
            });

            window.addEventListener('mouseup', () => {
                if (!this.previewZoom.isDragging) return;
                this.previewZoom.isDragging = false;
                container.style.cursor = (this.previewZoom.scale > 1.05) ? 'grab' : 'zoom-in';
            });

            // 3. Double Click to toggle between 100% and 220%
            container.addEventListener('dblclick', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (this.previewZoom.scale > 1.2) {
                    this.resetPreviewZoom();
                } else {
                    const rect = container.getBoundingClientRect();
                    const mouseX = e.clientX - (rect.left + rect.width / 2);
                    const mouseY = e.clientY - (rect.top + rect.height / 2);
                    this.previewZoom.scale = 2.2;
                    this.previewZoom.translateX = -mouseX * 0.7;
                    this.previewZoom.translateY = -mouseY * 0.7;
                    this.updatePreviewTransform();
                }
            });

            this._previewZoomBound = true;
        },

        // 2. Dynamic Adaptive Image Quality Engine (scales resolution, JPEG quality & contrast per receipt image)
        compressImage(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    const img = new Image();
                    img.onload = () => {
                        let width = img.width || 1, height = img.height || 1;
                        const nativeMax = Math.max(width, height);
                        let spread = 200, avgL = 180, edgeSharp = 18;
                        try {
                            const pw = Math.min(width, 160), ph = Math.min(height, 160);
                            const pc = document.createElement('canvas'); pc.width = pw; pc.height = ph;
                            const pctx = pc.getContext('2d', { willReadFrequently: true });
                            pctx.drawImage(img, 0, 0, pw, ph);
                            const pd = pctx.getImageData(0, 0, pw, ph).data;
                            let minL = 255, maxL = 0, sumL = 0, gradSum = 0, cnt = 0;
                            const lum = new Float32Array(pw * ph);
                            for (let p = 0; p < pw * ph; p++) {
                                const o = p * 4;
                                const l = 0.299 * pd[o] + 0.587 * pd[o + 1] + 0.114 * pd[o + 2];
                                lum[p] = l;
                                if (l < minL) minL = l; if (l > maxL) maxL = l; sumL += l; cnt++;
                            }
                            for (let y = 1; y < ph; y++) {
                                for (let x = 1; x < pw; x++) {
                                    const i = y * pw + x;
                                    gradSum += Math.abs(lum[i] - lum[i - 1]) + Math.abs(lum[i] - lum[i - pw]);
                                }
                            }
                            spread = maxL - minL;
                            avgL = cnt ? (sumL / cnt) : 128;
                            edgeSharp = ((pw - 1) * (ph - 1)) > 0 ? (gradSum / ((pw - 1) * (ph - 1))) : 18;
                        } catch (_) {}

                        // Dynamic 3-Tier Quality Scaling: preserve full crispness on tall phone screenshots (1680px/0.90) so top-row Ref digits stay razor sharp
                        const isWeakImg = (spread < 125 || avgL < 75 || edgeSharp < 10.5 || nativeMax < 520);
                        const isCrispScreenshot = (!isWeakImg && spread >= 165 && avgL >= 115 && edgeSharp >= 13.5);
                        const targetMaxDim = isWeakImg ? 1850 : (isCrispScreenshot ? 1680 : 1640);
                        const targetQuality = isWeakImg ? 0.94 : (isCrispScreenshot ? 0.90 : 0.92);

                        if (width > targetMaxDim || height > targetMaxDim) {
                            if (width > height) { height = Math.round((height * targetMaxDim) / width); width = targetMaxDim; }
                            else { width = Math.round((width * targetMaxDim) / height); height = targetMaxDim; }
                        } else if (isWeakImg && nativeMax > 0 && nativeMax < 640) {
                            const scaleUp = Math.min(1.75, 1080 / nativeMax);
                            width = Math.round(width * scaleUp);
                            height = Math.round(height * scaleUp);
                        }

                        const canvas = document.createElement('canvas');
                        canvas.width = width; canvas.height = height;
                        const ctx = canvas.getContext('2d', { willReadFrequently: true });
                        if (ctx) {
                            ctx.imageSmoothingEnabled = true;
                            ctx.imageSmoothingQuality = 'high';
                            if (isWeakImg) {
                                const cBoost = spread < 95 ? 1.30 : 1.18;
                                const bBoost = avgL < 70 ? 1.20 : (avgL > 225 ? 0.94 : 1.03);
                                ctx.filter = `contrast(${cBoost}) brightness(${bBoost})`;
                            } else if (!isCrispScreenshot && spread < 155) {
                                ctx.filter = 'contrast(1.08)';
                            }
                            ctx.drawImage(img, 0, 0, width, height);
                            ctx.filter = 'none';
                        }

                        let compressedBase64 = canvas.toDataURL('image/jpeg', targetQuality);
                        if (compressedBase64.length > 3.2 * 1024 * 1024) compressedBase64 = canvas.toDataURL('image/jpeg', 0.82);
                        resolve({
                            file: file,
                            fileName: file.name || 'مستند مالي',
                            base64: compressedBase64,
                            qualityProfile: { tier: isWeakImg ? 'boost' : (isCrispScreenshot ? 'fast_hd' : 'balanced'), maxDim: targetMaxDim, quality: targetQuality, spread: Math.round(spread), sharpness: +edgeSharp.toFixed(1) }
                        });
                    };
                    img.onerror = () => {
                        // In case image format isn't directly supported by Canvas (or PDF), pass raw base64
                        resolve({
                            file: file,
                            fileName: file.name || 'مستند مالي',
                            base64: e.target.result
                        });
                    };
                    img.src = e.target.result;
                };
                reader.onerror = () => reject(new Error('فشل قراءة الملف'));
                reader.readAsDataURL(file);
            });
        },

        showStreamingIndicator(show, currentCount, totalCount) {
            const ind = document.getElementById('ocr-streaming-indicator');
            const badge = document.getElementById('ocr-streaming-badge');
            const text = document.getElementById('ocr-streaming-text');
            if (!ind) return;

            if (show) {
                const rem = Math.max(0, Number(totalCount || 0) - Number(currentCount || 0));
                ind.style.display = 'flex';
                if (badge) badge.textContent = `${currentCount} / ${totalCount}`;
                if (text) text.textContent = `⏳ الطابور يعمل الآن: تم فحص ${currentCount} من ${totalCount} (متبقي ${rem})... ⚡`;
            } else {
                if (badge) badge.textContent = `${totalCount} / ${totalCount}`;
                if (text) text.innerHTML = `✅ اكتمل الطابور بالكامل (${totalCount} من ${totalCount}) — جاهز للاعتماد!`;
                setTimeout(() => {
                    if (ind && !this.isStreamingInBackground) {
                        ind.style.display = 'none';
                    }
                }, 6000);
            }
        },

        updateStreamingProgress(currentCount, totalCount) {
            const rem = Math.max(0, Number(totalCount || 0) - Number(currentCount || 0));
            const badge = document.getElementById('ocr-streaming-badge');
            const text = document.getElementById('ocr-streaming-text');
            if (badge) badge.textContent = `${currentCount} / ${totalCount}`;
            if (text) text.textContent = `⏳ الطابور يعمل الآن: تم فحص ${currentCount} من ${totalCount} (متبقي ${rem})... ⚡`;
        },

        // 3. Handle File Selected (Turbo Parallel Batch Engine - 5 Open Stress-Test Runs up to 500, then Auto-Lock to 20)
        async handleFileSelected(input) {
            let files = input.files ? Array.from(input.files) : [];
            try { input.value = ''; } catch (e) {} // Reset so selecting the same file again triggers onchange
            if (files.length === 0) return;

            const isModalAlreadyOpen = (document.getElementById('financial-ocr-review-modal')?.style.display === 'flex');
            if (!isModalAlreadyOpen) this._stressRunConsumedThisBatch = false;
            const existingCount = (isModalAlreadyOpen && Array.isArray(this.batchItems)) ? this.batchItems.length : 0;
            const capInfo = this.getEffectiveBatchCap(true, existingCount + files.length);
            const MAX_BATCH_CAP = capInfo.cap;
            const remainingCap = Math.max(0, MAX_BATCH_CAP - existingCount);
            if (remainingCap <= 0) {
                this.showToast(`⚠️ الحد الأقصى للدفعة الواحدة هو ${MAX_BATCH_CAP} إشعاراً — اعتمد الدفعة الحالية أولاً ثم ارفع الدفعة التالية.`, 'warning', 5500);
                return;
            }
            if (files.length > remainingCap) {
                const extra = files.length - remainingCap;
                files = files.slice(0, remainingCap);
                this.showToast(`⚠️ الحد الأقصى للدفعة الواحدة هو ${MAX_BATCH_CAP} إشعاراً — تم قبول أول ${files.length} وإيقاف ${extra} إشعار زائد.`, 'warning', 5500);
            }

            const total = files.length;
            this.totalFilesCount = total;
            const initialBatchSize = 1; // Open modal immediately on 1st receipt while streaming remaining batch in parallel!

            this.showLoading(true, `جاري مسح أول ${initialBatchSize} ${initialBatchSize === 1 ? 'مستند' : 'مستندات'} بالذكاء الاصطناعي فائق السرعة... ⚡`, 0, initialBatchSize, false);

            try {
                // Step 1: Immediately compress the initial batch in parallel
                const firstFiles = files.slice(0, initialBatchSize);
                const remainingFiles = files.slice(initialBatchSize);

                const firstChunk = await Promise.all(firstFiles.map(async f => { const c = await this.compressImage(f); if (f._precomputedOcr) c._precomputedOcr = f._precomputedOcr; return c; }));

                // Step 2: Scan the initial documents with a smooth stagger to avoid burst rate limits
                let completedCount = 0;
                const scanPromises = firstChunk.map(async (item, idx) => {
                    const extracted = (item._precomputedOcr && Number(item._precomputedOcr.amount) > 0) ? item._precomputedOcr : await this.requestOCRData(item.base64, 0, 0, false, false);
                    completedCount++;
                    const percent = Math.round((completedCount / initialBatchSize) * 100);
                    this.updateLoadingProgress(percent, completedCount, initialBatchSize);
                    return {
                        id: 'doc_' + Date.now() + '_' + idx + '_' + Math.random().toString(36).substring(2, 5),
                        fileName: item.fileName,
                        base64: item.base64,
                        data: extracted,
                        originalData: JSON.parse(JSON.stringify(extracted)),
                        applied: false
                    };
                });

                const firstResults = await Promise.all(scanPromises);

                // Step 3: Immediately open the review modal for the first batch!
                this.showLoading(false);

                const isModalOpen = (document.getElementById('financial-ocr-review-modal')?.style.display === 'flex');
                if (this.batchItems && this.batchItems.length > 0 && isModalOpen) {
                    this.batchItems.push(...firstResults);
                    this.currentBatchIndex = this.batchItems.length - firstResults.length;
                } else {
                    this.batchItems = firstResults;
                    this.currentBatchIndex = 0;
                }

                if (this.batchItems.length > 0) {
                    this.selectBatchItem(this.currentBatchIndex);
                    this.playSuccessSound();

                    // Check if any initial items had unclear amounts after auto-refresh
                    const unclearInitial = firstResults.map((it, i) => it.data.is_unclear_amount ? (i + 1) : null).filter(Boolean);
                    if (unclearInitial.length > 0) {
                        this.showToast(`⚠️ تنبيه: المستند رقم #${unclearInitial.join(' و #')} المبلغ غير واضح، يرجى إدخاله يدوياً.`, 'warning');
                    } else if (total > initialBatchSize) {
                        this.showToast(`⚡ تم مسح أول ${firstResults.length} مستندات بنجاح والشاشة مفتوحة، والبقية تنزل بالتوازي في الخلفية!`, 'success');
                    } else {
                        this.showToast(`⚡ تم فحص ${this.batchItems.length} ${this.batchItems.length === 1 ? 'مستند' : 'مستندات'} بنجاح فائق!`, 'success');
                        if (input && input._fromBridge) this.scheduleSettledBatchAudit();
                        else this.checkBatchAuditAlerts();
                    }
                    this.triggerGoldenAutoRefresh();
                }

                // Step 4: Background Stream the remaining documents using a 4-worker concurrent pool
                if (remainingFiles.length > 0) {
                    this.isStreamingInBackground = true;
                    this.showStreamingIndicator(true, firstResults.length, total);

                    let processedCount = firstResults.length;
                    const queue = remainingFiles.map((file, idx) => ({ file, globalIndex: initialBatchSize + idx }));

                    const CONCURRENT_WORKERS = Math.min(2, remainingFiles.length);
                    const runWorker = async (workerIdx) => {
                        if (workerIdx > 0) await new Promise(r => setTimeout(r, workerIdx * 400));
                        while (queue.length > 0) {
                            const task = queue.shift();
                            if (!task) break;
                            try {
                                const item = task.file.base64 ? task.file : await this.compressImage(task.file);
                                const extracted = await this.requestOCRData(item.base64, 0, 0, false, false);
                                const docObj = {
                                    id: 'doc_' + Date.now() + '_' + task.globalIndex + '_' + Math.random().toString(36).substring(2, 5),
                                    fileName: item.fileName,
                                    base64: item.base64,
                                    data: extracted,
                                    originalData: JSON.parse(JSON.stringify(extracted)),
                                    applied: false
                                };
                                this.batchItems.push(docObj);
                                processedCount++;
                                this.updateStreamingProgress(processedCount, total);
                                this.renderBatchTabs();

                                if (extracted.is_unclear_amount) {
                                    this.showToast(`⚠️ المستند رقم #${task.globalIndex + 1}: المبلغ غير واضح في الصورة، يرجى إدخاله يدوياً.`, 'warning');
                                }
                            } catch (itemErr) {
                                console.error('Background OCR item error:', itemErr);
                                processedCount++;
                                this.updateStreamingProgress(processedCount, total);
                            }
                        }
                    };

                    const workerPromises = [];
                    for (let w = 0; w < CONCURRENT_WORKERS; w++) {
                        workerPromises.push(runWorker(w));
                    }

                    Promise.all(workerPromises).then(() => {
                        this.isStreamingInBackground = false;
                        this.showStreamingIndicator(false, total, total);
                        this.renderBatchTabs();
                        this.playSuccessSound();
                        this.showToast(`⚡ اكتمل مسح جميع الـ ${total} مستندات بنجاح فائق!`, 'success');
                        if (input && input._fromBridge) this.scheduleSettledBatchAudit();
                        else this.checkBatchAuditAlerts();
                        this.triggerGoldenAutoRefresh();
                    }).catch(streamErr => {
                        this.isStreamingInBackground = false;
                        this.showStreamingIndicator(false, total, total);
                        this.renderBatchTabs();
                        this.triggerGoldenAutoRefresh();
                    });
                }
            } catch (err) {
                this.showLoading(false);
                console.error('Batch OCR Processing Error:', err);
                this.showToast('حدث خطأ أثناء معالجة المستندات: ' + err.message, 'error');
            }
        },

        // 4. Request OCR Data for a single base64 string (with auto-retry on 429 and auto-retry if amount is 0)
        async requestOCRData(base64Data, retryCount = 0, amountRetryCount = 0, isManualRefresh = false, fraudCheck = false) {
            const customGuidelines = localStorage.getItem('erp_financial_ocr_guidelines') || '';
            const clientApiKey = localStorage.getItem('gemini_api_key') || '';

            try {
                const response = await fetch('api/ocr-financial.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        image: base64Data,
                        tenant_id: (window.SERVER_TENANT && window.SERVER_TENANT.id) || (typeof window.getActiveTenantId === 'function' ? window.getActiveTenantId() : '') || '',
                        api_key: clientApiKey,
                        custom_guidelines: customGuidelines,
                        doc_hint: this.activeContext.docHint || 'auto',
                        retry_amount: amountRetryCount > 0,
                        is_refresh: isManualRefresh,
                        fraud_check: fraudCheck
                    })
                });

                const result = await response.json();

                // 1. Fail fast if API key is missing/invalid (avoid 3x blind retries on 30 images)
                const isAuthIssue = !!(result.is_auth_error || response.status === 401 || response.status === 403);
                const isQuotaIssue = !isAuthIssue && !!(result.is_quota_exceeded || response.status === 429 || response.status === 503 || (result.error && (result.error.includes('quota') || result.error.includes('exhausted') || result.error.includes('high demand'))));
                if (!result.success && !isAuthIssue && retryCount < 3) {
                    const delayMs = isQuotaIssue ? ((retryCount + 1) * 5500) : 1200;
                    console.warn(`[OCR API Issue] Retrying in ${delayMs}ms (attempt ${retryCount + 1}/2)...`, result.error);
                    if (isQuotaIssue && retryCount === 0) {
                        this.showToast(`⏳ ضغط على واجهة الذكاء الاصطناعي... جاري إعادة المحاولة تلقائياً...`, 'warning');
                    }
                    await new Promise(r => setTimeout(r, delayMs));
                    return await this.requestOCRData(base64Data, retryCount + 1, amountRetryCount, isManualRefresh, fraudCheck);
                }
                if (isAuthIssue && !this._authToastShown) {
                    this._authToastShown = true;
                    setTimeout(() => { this._authToastShown = false; }, 10000);
                    this.showToast('🔑 مفتاح Gemini AI غير مضبوط على هذا السيرفر — اضغط زر [🔑 المفتاح] وأدخل مفتاح AIza ليعمل بأقصى دقة', 'error');
                }

                if (result.success && result.data) {
                    if (typeof result.data.amount === 'string') {
                        result.data.amount = parseFloat(result.data.amount.replace(/[^0-9.]/g, '')) || 0;
                    }

                    // 2. AUTOMATIC RETRY IF AMOUNT IS ZERO OR TRANSACTION REF MISSED/TRUNCATED (e.g. 6 or 10 digits instead of 11 on Bankak / 12 on Fawry)
                    const parsedAmt = parseFloat(result.data.amount) || 0;
                    const rawRefStr = String(result.data.transaction_ref || result.data.cheque_number || '').trim();
                    const isAlphaRef = /^[A-Za-z]{2,6}[0-9][A-Za-z0-9]{4,}$/.test(rawRefStr);
                    const parsedRefClean = isAlphaRef ? rawRefStr : rawRefStr.replace(/\D/g, '');
                    const isChequeType = (result.data.doc_type === 'cheque');
                    const appLabel = `${result.data.app_name || ''} ${result.data.bank_name || ''}`;
                    const minRefDigits = isChequeType ? 5 : (isAlphaRef ? 8 : (/أوكاش|اوكاش|ساهل|أمدرمان|النيل/i.test(appLabel) ? 14 : (/فوري|فيصل|fawry/i.test(appLabel) ? 12 : (/بنكك|الخرطوم|bankak/i.test(appLabel) ? 11 : (/مصرفك|المزارع|masrafak/i.test(appLabel) ? 8 : 9)))));
                    const isMissingDate = (!result.data.date || !/^20\d{2}-\d{2}-\d{2}$/.test(String(result.data.date).trim()));
                    const isTransferMissingRef = (parsedAmt > 0 && (parsedRefClean.length < minRefDigits || isMissingDate) && (result.data.doc_type !== 'non_financial') && amountRetryCount < 1);
                    if ((parsedAmt <= 0 && amountRetryCount < 2) || isTransferMissingRef) {
                        console.warn(`[OCR Auto-Recheck] ${parsedAmt <= 0 ? 'Amount was 0' : `Incomplete ref (${parsedRefClean.length} digits)`}. Escalating OCR pass ${amountRetryCount + 1}...`);
                        await new Promise(r => setTimeout(r, 900 * (amountRetryCount + 1)));
                        const retried = await this.requestOCRData(base64Data, retryCount, amountRetryCount + 1, true, fraudCheck);
                        const retRef = String(retried?.transaction_ref || retried?.cheque_number || '').replace(/\D/g, '');
                        if (retRef.length >= parsedRefClean.length || (parseFloat(retried?.amount) || 0) > parsedAmt) return retried;
                    }

                    // If after auto-retrying amount is still zero:
                    if (parsedAmt <= 0) {
                        result.data.amount = 0.0;
                        result.data.is_unclear_amount = true;
                        result.data.unclear_msg = "المبلغ غير واضح في الصورة (يرجى إدخاله يدوياً)";
                    } else {
                        result.data.is_unclear_amount = false;
                    }

                    return result.data;
                } else {
                    const errorMsg = result.error || 'تعذر استخراج البيانات من المستند المالي';

                    if (isQuotaIssue) {
                        this.showToast('⚠️ تم استنفاد حد الطلبات مؤقتاً، يرجى الانتظار ثوانٍ أو النقر على 🔄 لإعادة القراءة', 'warning');
                    }

                    // CRITICAL FIX: Distinguish API/quota errors from actual unclear documents.
                    // When API fails, mark as scan_error + is_quota_exceeded + is_api_error
                    // and give clear rejection_reason so the card doesn't falsely say "غير واضح"
                    return {
                        doc_type: (this.activeContext.docHint === 'cheque') ? 'cheque' : 'bank_transfer',
                        bank_name: '',
                        app_name: '',
                        transaction_ref: '',
                        cheque_number: '',
                        amount: 0.0,
                        is_unclear_amount: false,
                        is_quota_exceeded: isQuotaIssue,
                        is_api_error: true,
                        date: new Date().toISOString().split('T')[0],
                        due_date: new Date().toISOString().split('T')[0],
                        sender_name: '',
                        receiver_name: '',
                        notes: '',
                        summary: errorMsg,
                        scan_error: errorMsg,
                        rejection_reason: isQuotaIssue ? '⚡ تعذر الفحص مؤقتاً بسبب حد الطلبات (Rate Limit)، انقر 🔄 لإعادة القراءة' : ('⚠️ خطأ مؤقت في الفحص: ' + errorMsg)
                    };
                }
            } catch (e) {
                if (retryCount < 3) {
                    const backoff = (retryCount + 1) * 2000;
                    console.warn(`[OCR Network Error] Retrying in ${backoff}ms (attempt ${retryCount + 1}/3):`, e.message);
                    await new Promise(r => setTimeout(r, backoff));
                    return await this.requestOCRData(base64Data, retryCount + 1, amountRetryCount, isManualRefresh, fraudCheck);
                }
                console.warn('OCR fetch failed after all retries, using clean empty template:', e);
                return {
                    doc_type: (this.activeContext.docHint === 'cheque') ? 'cheque' : 'bank_transfer',
                    bank_name: '',
                    app_name: '',
                    transaction_ref: '',
                    cheque_number: '',
                    amount: 0.0,
                    is_unclear_amount: false,
                    is_api_error: true,
                    date: new Date().toISOString().split('T')[0],
                    due_date: new Date().toISOString().split('T')[0],
                    sender_name: '',
                    receiver_name: '',
                    notes: '',
                    summary: 'تعذر الاتصال بمحرك الفحص، اضغط 🔄 لإعادة المحاولة',
                    scan_error: e.message,
                    rejection_reason: '⚠️ تعذر الاتصال بالشبكة، اضغط 🔄 لإعادة المحاولة'
                };
            }
        },

        pendingMockData: null,

        // Open API Key Setup Modal (Per-Tenant Private Key + Live SaaS Quota Balance)
        async openKeyModal(mockData = null) {
            this.pendingMockData = mockData;
            const modal = document.getElementById('financial-ocr-key-modal');
            const keyInput = document.getElementById('gemini-api-key-input');
            if (keyInput) keyInput.value = '';
            if (modal) {
                modal.style.display = 'flex';
                modal.style.opacity = '1';
            }
            try {
                const res = await fetch('api/save-gemini-key.php?action=get', { credentials: 'same-origin' });
                const info = await res.json();
                if (info && info.success && modal) {
                    let banner = document.getElementById('tenant-ai-quota-banner');
                    if (!banner) {
                        banner = document.createElement('div');
                        banner.id = 'tenant-ai-quota-banner';
                        banner.style.cssText = 'margin:10px 0;padding:10px 12px;border-radius:10px;background:rgba(15,23,42,0.85);border:1px solid rgba(168,85,247,0.45);color:#e2e8f0;font-size:0.85rem;line-height:1.6;';
                        if (keyInput && keyInput.parentNode) keyInput.parentNode.insertBefore(banner, keyInput);
                    }
                    const modeLbl = info.ai_mode === 'own_key' ? '🔑 مفتاح خاص بالمؤسسة' : (info.ai_mode === 'saas_quota' ? '⚡ باقة الإدارة (رصيد الساس)' : '🔀 مزدوج (مفتاحك الخاص أو باقة الساس)');
                    const lim = Number(info.ocr_quota_limit ?? -1);
                    const used = Number(info.ocr_quota_used || 0);
                    const qTxt = lim < 0 ? `مفتوح ∞ (المستهلك: ${used})` : `المتبقي ${Math.max(0, lim - used)} من ${lim} إشعار`;
                    const ownTxt = info.has_own_key
                        ? `<div style="color:#6ee7b7;">✅ لديك مفتاح خاص مفعل: <code dir="ltr">${info.own_key_masked}</code> <button type="button" onclick="window.FinancialOCR && window.FinancialOCR.clearTenantOwnKey()" style="margin-right:8px;padding:2px 8px;border-radius:6px;border:1px solid #f43f5e;background:rgba(244,63,94,0.15);color:#fda4af;cursor:pointer;font-size:0.75rem;">🗑️ إزالة المفتاح الخاص</button></div>`
                        : `<div style="color:#cbd5e1;">ℹ️ لا يوجد مفتاح خاص حالياً — المؤسسة تعمل على باقة الإدارة الرئيسية.</div>`;
                    banner.innerHTML = `<div><strong>نظام الذكاء الاصطناعي:</strong> ${modeLbl}</div><div><strong>رصيد باقة الإشعارات:</strong> <span style="color:#38bdf8;font-weight:900;">${qTxt}</span></div>${ownTxt}`;
                }
            } catch (_) {}
        },

        async clearTenantOwnKey() {
            try {
                const res = await fetch('api/save-gemini-key.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'clear' }) });
                const d = await res.json();
                if (d && d.success) {
                    try { localStorage.removeItem('gemini_api_key'); } catch (_) {}
                    this.showToast('✅ ' + (d.message || 'تمت إزالة المفتاح الخاص والعودة لباقة النظام'), 'success');
                    this.openKeyModal(this.pendingMockData);
                }
            } catch (_) {}
        },

        closeKeyModal() {
            const modal = document.getElementById('financial-ocr-key-modal');
            if (modal) {
                modal.style.display = 'none';
            }
        },

        async saveAndActivateKey() {
            const keyInput = document.getElementById('gemini-api-key-input');
            const key = keyInput ? keyInput.value.trim() : '';
            const statusSpan = document.getElementById('gemini-key-save-status');

            if (!key) {
                this.showToast('يرجى إدخال مفتاح Gemini API Key صالح', 'warning');
                return;
            }

            try {
                const res = await fetch('api/save-gemini-key.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ api_key: key })
                });
                const data = await res.json();
                if (data.success) {
                    localStorage.setItem('gemini_api_key', key);
                    if (statusSpan) statusSpan.style.display = 'block';
                    this.showToast('✅ تم حفظ وتفعيل مفتاح الذكاء الاصطناعي بنجاح!', 'success');
                    setTimeout(() => {
                        this.closeKeyModal();
                        if (this.currentImageBase64) {
                            this.sendToOCR(this.currentImageBase64);
                        }
                    }, 800);
                } else {
                    this.showToast(data.error || 'فشل حفظ المفتاح', 'error');
                }
            } catch (e) {
                localStorage.setItem('gemini_api_key', key);
                this.showToast('✅ تم حفظ المفتاح في المتصفح بنجاح!', 'success');
                this.closeKeyModal();
                if (this.currentImageBase64) {
                    this.sendToOCR(this.currentImageBase64);
                }
            }
        },

        useSimulationMode() {
            this.closeKeyModal();
            const dataToUse = this.pendingMockData || {
                doc_type: 'cheque',
                bank_name: 'بنك الخرطوم',
                app_name: '',
                transaction_ref: '',
                cheque_number: 'CHQ-894215',
                amount: 250000.0,
                currency: 'SDG',
                date: new Date().toISOString().split('T')[0],
                due_date: new Date().toISOString().split('T')[0],
                sender_name: 'شركة الوادي للتجارة',
                sender_account: '284****',
                receiver_name: 'مؤسسة السجانة التجارية',
                receiver_account: '195****',
                notes: 'شيك سداد نقدي للمشتريات',
                confidence_score: 95,
                summary: 'شيك مصرفي بنك الخرطوم بمبلغ 250,000 جنيه'
            };
            this.batchItems = [{
                id: 'sim_' + Date.now(),
                fileName: 'نموذج_تجريبي.jpg',
                base64: this.currentImageBase64 || '',
                data: dataToUse,
                applied: false
            }];
            this.currentBatchIndex = 0;
            this.selectBatchItem(0);
        },

        // Backward-compatible single send
        async sendToOCR(base64Data) {
            this.showLoading(true, 'جاري تحليل المستند عبر الرؤية الحاسوبية فائقة السرعة...', 50, 100);
            const extracted = await this.requestOCRData(base64Data);
            this.showLoading(false);
            this.batchItems = [{
                id: 'doc_' + Date.now(),
                fileName: 'مستند مالي',
                base64: base64Data,
                data: extracted,
                originalData: JSON.parse(JSON.stringify(extracted)),
                applied: false
            }];
            this.originalExtractedData = JSON.parse(JSON.stringify(extracted));
            this.currentBatchIndex = 0;
            this.selectBatchItem(0);
        },

        // 5. Select & Display an Item from the Batch
        selectBatchItem(index) {
            if (!this.batchItems || !this.batchItems[index]) return;
            this.currentBatchIndex = index;
            const item = this.batchItems[index];
            if (!item.originalData && item.data) {
                item.originalData = JSON.parse(JSON.stringify(item.data));
            }
            this.currentImageBase64 = item.base64;
            this.lastExtractedData = item.data;
            this.originalExtractedData = item.originalData;
            this.previewRotation = 0;
            if (!this._userManualZoomed) this.focusDataRegion();
            else this.updatePreviewTransform();

            this.showReviewModal(item.data);
            this.updateReferenceValidationUI(item.data);
            this.renderBatchTabs();
        },

        normalizeBankRefDigits(val) {
            if (!val) return '';
            let s = String(val).trim()
                .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
                .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
            if (/^(OUT-OFF-|IN-OFF-|OFF-|WA\d|AUTO-|TEMP-|null|none|n\/a|غير)/i.test(s)) return '';
            if (/^\d{1,2}:\d{2}(:\d{2})?(\s*(AM|PM|ص|م))?$/i.test(s)) return '';
            if (/^\d{4}\s+\d{4}(?:\s+\d{4}){1,2}$/.test(s)) return '';
            const alphaClean = s.replace(/[^A-Za-z0-9]/g, '');
            if (/[A-Za-z]/.test(alphaClean) && alphaClean.length >= 7 && alphaClean.length <= 32 && (alphaClean.match(/\d/g) || []).length >= 4 && !/^(OUTOFF|INOFF|OFF|WA\d|AUTO|TEMP|NULL|NONE)/i.test(alphaClean)) {
                return alphaClean.toUpperCase();
            }
            const digits = s.replace(/\D/g, '');
            if (digits.length < 7) return '';
            if (digits.length === 14 && digits[0] === '0' && /000[1-9]$/.test(digits)) return '';
            if (digits.length === 21 && digits.startsWith('02')) return '';
            if (digits.length === 16 && digits[0] === '0' && /(0001|0002|0101|5001)$/.test(digits)) return '';
            return digits;
        },

        areBankRefsEqual(refA, refB) {
            const dA = this.normalizeBankRefDigits(refA);
            const dB = this.normalizeBankRefDigits(refB);
            if (!dA || !dB) return false;
            if (dA === dB) return true;
            if (!/^\d+$/.test(dA) || !/^\d+$/.test(dB)) return false;
            const lenA = dA.length, lenB = dB.length, minLen = Math.min(lenA, lenB);
            if (minLen < 6) return false;
            if (lenA !== lenB) {
                const shorter = lenA < lenB ? dA : dB;
                const longer  = lenA < lenB ? dB : dA;
                if (shorter.length >= 6 && longer.slice(-shorter.length) === shorter) return true;
                if (minLen >= 9 && dA.slice(-8) === dB.slice(-8)) return true;
                return false;
            }
            if (lenA <= 8) return false;
            if (dA.slice(-8) === dB.slice(-8)) return true;
            if (dA.slice(-6) === dB.slice(-6) && dA.slice(0, 2) === dB.slice(0, 2)) return true;
            if (lenA === 11 && dA.slice(0, 5) === dB.slice(0, 5) && dA.slice(-3) === dB.slice(-3)) {
                let same = 0;
                for (let i = 0; i < 11; i++) { if (dA[i] === dB[i]) same++; }
                if (same >= 9) return true;
            }
            return false;
        },

        // Reference Number Validation: Minimum 6 digits, and non-duplication across batch & database
        validateReference(ref, currentIndex = -1) {
            const rawClean = (ref || '').toString().trim()
                .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
                .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
            const normRef = this.normalizeBankRefDigits(rawClean);
            const cleanDigits = normRef || rawClean.replace(/[^A-Za-z0-9]/g, '').toUpperCase();
            if (!rawClean || cleanDigits.length === 0) {
                return {
                    valid: false,
                    isShort: true,
                    isDuplicate: false,
                    last6: '',
                    message: 'رقم التحويلة / العملية مطلوب (يجب ألا يقل عن 7 أرقام/رموز).'
                };
            }

            // Rule 1: Length must not be less than 6 valid characters (numeric or alphanumeric bank ref)
            if (cleanDigits.length < 7) {
                return {
                    valid: false,
                    isShort: true,
                    isDuplicate: false,
                    last6: cleanDigits,
                    message: `⚠️ رقم العملية (${rawClean}) يتكون من ${cleanDigits.length} رموز فقط! يجب ألا يقل عن 7 أرقام/رموز.`
                };
            }

            const last6 = cleanDigits.slice(-7);

            // Rule 2: Intra-batch duplicate check
            if (this.batchItems && this.batchItems.length > 1) {
                for (let i = 0; i < this.batchItems.length; i++) {
                    if (i === currentIndex) continue;
                    const otherRef = (this.batchItems[i]?.data?.transaction_ref || this.batchItems[i]?.data?.cheque_number || '').toString().trim();
                    if (this.areBankRefsEqual(cleanDigits, otherRef)) {
                        return {
                            valid: false,
                            isShort: false,
                            isDuplicate: true,
                            duplicateType: 'batch',
                            otherIndex: i,
                            last6: last6,
                            message: `⚠️ تحذير: رقم العملية (${cleanDigits}) مكرر مع المستند رقم #${i + 1} في هذه الدفعة!`
                        };
                    }
                }
            }

            // Rule 3: Server MySQL Database duplicate check (returned directly by api/ocr-financial.php)
            const targetIdx = (currentIndex >= 0) ? currentIndex : this.currentBatchIndex;
            const curItemData = (this.batchItems && this.batchItems[targetIdx]) ? this.batchItems[targetIdx].data : this.lastExtractedData;
            if (curItemData && curItemData.is_duplicate_in_db && curItemData.duplicate_info) {
                const dupInfo = curItemData.duplicate_info;
                if (!dupInfo.matched_ref || this.areBankRefsEqual(cleanDigits, dupInfo.matched_ref)) {
                    const dupParts = [];
                    dupParts.push(`في ${dupInfo.source || dupInfo.source_label || 'النظام'} رقم (${dupInfo.voucher_no || 'غير محدد'})`);
                    if (dupInfo.party_name) dupParts.push(`باسم: ${dupInfo.party_name}`);
                    if (dupInfo.date) dupParts.push(`بتاريخ: ${dupInfo.date}`);
                    if (parseFloat(dupInfo.amount) > 0) dupParts.push(`بمبلغ: ${Number(dupInfo.amount).toLocaleString('en-US')}`);
                    return {
                        valid: false,
                        isShort: false,
                        isDuplicate: true,
                        duplicateType: 'system_db',
                        duplicateInfo: dupInfo,
                        last6: last6,
                        message: `⚠️ تحذير: رقم العملية (${cleanDigits}) مكرر ومسجل مسبقاً ${dupParts.join(' — ')}!`
                    };
                }
            }

            // Rule 4: Check window.DB_ALL_TRANSFER_REFS & preloaded server voucher arrays
            const isInboundReview = (this.activeContext && this.activeContext.target === 'inbound_pending');
            const ownVoucherNo = String(curItemData?.voucher_no || '').trim();
            const ownInboundId = Number(curItemData?.inbound_receipt_id || 0);
            const isSelfInboundDraft = (obj) => {
                if (!isInboundReview || !obj) return false;
                const vn = String(obj.voucherNo || obj.voucher_no || obj.refNo || obj.id || '').trim();
                if (ownVoucherNo && vn && vn === ownVoucherNo) return true;
                if (ownInboundId > 0 && Number(obj.inbound_receipt_id || obj.inboundReceiptId || 0) === ownInboundId) return true;
                if (obj.isPosted === false || obj.is_posted === 0 || obj.is_posted === false || String(obj.status || '').toLowerCase() === 'unposted' || String(obj.status || '').toLowerCase() === 'pending') return true;
                return false;
            };
            try {
                if (Array.isArray(window.DB_ALL_TRANSFER_REFS)) {
                    const tblLabels = { single_payments: 'حركة مالية منفردة (صرف)', single_receipts: 'حركة مالية منفردة (قبض)', payments: 'سند صرف', receipts: 'سند قبض', sales: 'فاتورة مبيعات', purchases: 'فاتورة مشتريات' };
                    for (const row of window.DB_ALL_TRANSFER_REFS) {
                        if (!row || isSelfInboundDraft(row)) continue;
                        if (isInboundReview && !curItemData?.is_duplicate_in_db && ownVoucherNo === '' && String(row.voucherNo || '').startsWith('E-')) continue;
                        if (this.areBankRefsEqual(cleanDigits, row.ref || row.cleanRef)) {
                            const rSrc = row.source || row.typeLabel || tblLabels[row.table] || 'السند';
                            const rParts = [`في ${rSrc} رقم (${row.voucherNo || row.id || ''})`];
                            const rParty = row.partyName || row.customerName || row.accountName || ((row.from || row.to) ? [row.from, row.to].filter(Boolean).join(' ← ') : '');
                            if (rParty) rParts.push(`(${rParty})`);
                            if (row.date) rParts.push(`بتاريخ: ${row.date}`);
                            if (parseFloat(row.amount) > 0) rParts.push(`بمبلغ: ${Number(row.amount).toLocaleString('en-US')}`);
                            return {
                                valid: false,
                                isShort: false,
                                isDuplicate: true,
                                duplicateType: 'system',
                                last6: last6,
                                message: `⚠️ تحذير: رقم العملية (${cleanDigits}) مكرر ومسجل مسبقاً ${rParts.join(' — ')}!`
                            };
                        }
                    }
                }

                const serverSources = [
                    { arr: window.SERVER_RECEIPTS, label: 'سند قبض' },
                    { arr: window.SERVER_PAYMENTS, label: 'سند صرف' },
                    { arr: window.SERVER_SINGLE_PAYMENTS, label: 'سند صرف منفرد' },
                    { arr: window.SERVER_SINGLE_RECEIPTS, label: 'سند قبض منفرد' }
                ];
                for (const srcObj of serverSources) {
                    const srvArr = srcObj.arr;
                    if (!Array.isArray(srvArr)) continue;
                    for (const v of srvArr) {
                        if (!v || v.deleted || isSelfInboundDraft(v)) continue;
                        if (isInboundReview && !curItemData?.is_duplicate_in_db && String(v.voucherNo || '').startsWith('E-') && v.isPosted !== true) continue;
                        const vRefs = [];
                        if (v.transferNo) vRefs.push(v.transferNo);
                        if (v.mobileTransferNo) vRefs.push(v.mobileTransferNo);
                        if (v.transferRef) vRefs.push(v.transferRef);
                        if (v.refNo && !/^(OUT-OFF-|IN-OFF-|OFF-)/i.test(String(v.refNo).trim())) vRefs.push(v.refNo);
                        if (Array.isArray(v.bankTransfers)) v.bankTransfers.forEach(bt => { if (bt && bt.transferNo) vRefs.push(bt.transferNo); });
                        if (Array.isArray(v.transfers)) v.transfers.forEach(bt => { if (bt && (bt.transferNo || bt.reference)) vRefs.push(bt.transferNo || bt.reference); });
                        for (const vr of vRefs) {
                            if (this.areBankRefsEqual(cleanDigits, vr)) {
                                const vParty = v.party_name || v.customer_name || v.customerName || v.supplierName || v.accountName || (v.items && v.items[0] && v.items[0].accountName) || '';
                                const vDate = v.date || v.voucherDate || '';
                                const vAmt = parseFloat(v.totalAmount || v.amount || 0);
                                const vParts = [`في ${srcObj.label} رقم (${v.voucherNo || v.id || ''})`];
                                if (vParty) vParts.push(`باسم: ${vParty}`);
                                if (vDate) vParts.push(`بتاريخ: ${vDate}`);
                                if (vAmt > 0) vParts.push(`بمبلغ: ${vAmt.toLocaleString('en-US')}`);
                                return {
                                    valid: false,
                                    isShort: false,
                                    isDuplicate: true,
                                    duplicateType: 'system',
                                    last6: last6,
                                    message: `⚠️ تحذير: رقم العملية (${cleanDigits}) مكرر ومسجل مسبقاً ${vParts.join(' — ')}!`
                                };
                            }
                        }
                    }
                }

                if (!isInboundReview && typeof window.isBankReferenceUnique === 'function') {
                    const isUnique = window.isBankReferenceUnique(cleanDigits, 'bank');
                    if (!isUnique) {
                        return {
                            valid: false,
                            isShort: false,
                            isDuplicate: true,
                            duplicateType: 'system',
                            last6: last6,
                            message: `⚠️ تحذير: رقم العملية (${cleanDigits}) مسجل مسبقاً في سندات النظام!`
                        };
                    }
                }

                // Check stored purchase invoices in localStorage safely
                const purchasesRaw = (typeof localStorage !== 'undefined' && localStorage.getItem) ? localStorage.getItem('erp_purchase_invoices_v1') : null;
                if (purchasesRaw) {
                    const purchases = JSON.parse(purchasesRaw);
                    if (Array.isArray(purchases)) {
                        for (const pur of purchases) {
                            if (pur && !pur.deleted && Array.isArray(pur.bankTransfers)) {
                                for (const bt of pur.bankTransfers) {
                                    const btRef = (bt.reference || bt.transferNo || '').toString().trim();
                                    if (this.areBankRefsEqual(cleanDigits, btRef)) {
                                        return {
                                            valid: false,
                                            isShort: false,
                                            isDuplicate: true,
                                            duplicateType: 'purchase',
                                            last6: last6,
                                            message: `⚠️ تحذير: رقم العملية (${cleanDigits}) مسجل بفاتورة مشتريات #${pur.invoiceNo || ''}!`
                                        };
                                    }
                                }
                            }
                        }
                    }
                }
                // Layer 13 & 14: Exact Image Fingerprint Dedup in Batch + Live Open-Screen Unsaved Inputs Dedup
                const myItem = (this.batchItems && currentIndex >= 0) ? this.batchItems[currentIndex] : null;
                const myHash = myItem && (myItem.data?.image_sha256 || (myItem.base64 ? myItem.base64.slice(-180) : ''));
                if (myHash && Array.isArray(this.batchItems)) {
                    for (let bi = 0; bi < this.batchItems.length; bi++) {
                        if (bi === currentIndex) continue;
                        const oth = this.batchItems[bi];
                        const othHash = oth && (oth.data?.image_sha256 || (oth.base64 ? oth.base64.slice(-180) : ''));
                        if (othHash && othHash === myHash) {
                            return { valid: false, isShort: false, isDuplicate: true, duplicateType: 'image_hash', otherIndex: bi, last6, message: `⚠️ تحذير حوكمة الصور: نفس ملف صورة الإشعار مكرر حرفياً مع المستند رقم #${bi + 1} في الدفعة!` };
                        }
                    }
                }
                const liveDomRefs = document.querySelectorAll('.bt-ref-input, .ch-no-input, #pay-cash-ref, #transfer-ref, .transfer-ref-input');
                for (const inpEl of liveDomRefs) {
                    if (!inpEl || inpEl.id === 'ocr-field-ref-no') continue;
                    const domVal = String(inpEl.value || '').trim();
                    if (domVal && this.areBankRefsEqual(cleanDigits, domVal)) {
                        return { valid: false, isShort: false, isDuplicate: true, duplicateType: 'live_screen', last6, message: `⚠️ تحذير وقائي: رقم العملية (${cleanDigits}) مُدرج بالفعل في خانات الشاشة المفتوحة حالياً!` };
                    }
                }
            } catch (e) {
                console.warn('Reference uniqueness check error:', e);
            }

            return {
                valid: true,
                isShort: false,
                isDuplicate: false,
                last6: last6,
                message: ''
            };
        },

        // Detailed interactive explanation when user clicks on [🚨 مكرر]
        showDuplicateAlert(idx) {
            const items = this.batchItems || (this.lastExtractedData ? [{ data: this.lastExtractedData }] : []);
            if (!items[idx]) return;
            const item = items[idx];
            const refVal = (item.data.transaction_ref || item.data.cheque_number || '').trim();
            const res = this.validateReference(refVal, idx);

            // Select this card so its image and form are displayed
            this.syncCurrentItemFromForm();
            this.selectBatchItem(idx);
            this.playWarningBeep();

            // Focus and glow the reference field in the form
            const refInput = document.getElementById('ocr-field-ref-no');
            if (refInput) {
                refInput.focus();
                refInput.style.borderColor = '#ef4444';
                refInput.style.backgroundColor = 'rgba(239, 68, 68, 0.2)';
                refInput.style.boxShadow = '0 0 25px rgba(239, 68, 68, 0.9)';
            }

            const amtFormatted = (parseFloat(item.data.amount) || 0).toLocaleString('en-US');
            let alertMsg = `🚨 تفاصيل تحذير ازدواجية رقم المعاملة:\n\n`;
            alertMsg += `📄 المستند رقم: #${idx + 1} (${item.data.bank_name || 'البنك'})\n`;
            alertMsg += `💰 المبلغ المالي: ${amtFormatted} SDG\n`;
            alertMsg += `🔖 رقم التحويلة / الشيك: ${refVal}\n\n`;
            alertMsg += `⚠️ سبب التنبيه المالي:\n${res.message}\n\n`;
            alertMsg += `🛡️ الإجراءات المحاسبية المتاحة:\n`;
            alertMsg += `1. تم تحديد خانة "رقم العملية" باللون الأحمر لتعديل أي رقم ملتبس يدوياً.\n`;
            alertMsg += `2. يمكنك الضغط على زر 🔄 لإعادة قراءة الإشعار بالذكاء الاصطناعي.\n`;
            alertMsg += `3. يمكنك الضغط على ✕ لاستبعاد هذا الإشعار المكرر من الدفعة.`;

            alert(alertMsg);
        },

        // Detailed interactive explanation when user clicks on [⚠️] for golden unapproved / unclear / non-financial documents
        showGoldenAlert(idx) {
            const items = this.batchItems || (this.lastExtractedData ? [{ data: this.lastExtractedData }] : []);
            if (!items[idx]) return;
            const item = items[idx];
            const amt = parseFloat(item.data.amount) || 0;
            const isUnapproved = !!(item.data.is_unapproved || item.data.is_approved_template === false || item.data.doc_type === 'unapproved');
            const isNonFin = !!(item.data.is_non_financial || item.data.doc_type === 'non_financial');

            this.syncCurrentItemFromForm();
            this.selectBatchItem(idx);
            this.playWarningBeep();

            // Focus problematic field
            if (amt === 0) {
                const amtInput = document.getElementById('ocr-field-amount');
                if (amtInput) {
                    amtInput.focus();
                    amtInput.style.borderColor = '#f59e0b';
                    amtInput.style.boxShadow = '0 0 25px rgba(245,158,11,0.9)';
                }
            }

            let alertMsg = `⚠️ تنبيه المستند الذهبي (محظور من الاعتماد نهائياً):\n\n`;
            alertMsg += `📄 المستند رقم: #${idx + 1} (${item.data.bank_name || 'البنك'})\n\n`;
            alertMsg += `⚠️ تشخيص الذكاء الاصطناعي:\n${item.data.rejection_reason || (amt === 0 ? 'المستند غير واضح، المبلغ غير ظاهر (0.00 SDG).' : 'مستند غير معتمد في النماذج المصرفية أو صورة سيارة.')}\n\n`;
            alertMsg += `🚫 قرار صمام الأمان المحاسبي:\n`;
            alertMsg += `• زر الاعتماد لا يعتمد هذا المستند نهائياً لحماية القيود المالية ومنع إدخال بيانات غير مكتملة أو غير معتمدة.\n`;
            alertMsg += `• تم استبعاده تلقائياً من مجموع السندات المعتمدة.\n\n`;
            alertMsg += `🛡️ الإجراءات المتاحة:\n`;
            alertMsg += `1. يمكنك الضغط على ✕ لاستبعاد هذا المستند نهائياً.\n`;
            alertMsg += `2. إذا كان إشعاراً مصرفياً حقيقياً، يمكنك الضغط على 🔄 لإعادة قراءته، أو إدخال المبلغ وتصحيح البيانات يدوياً في النموذج.\n`;
            alertMsg += `3. يمكنك فحص وتكبير المستند عبر زر 🔍.`;

            alert(alertMsg);
        },

        showUnclearAlert(idx) {
            return this.showGoldenAlert(idx);
        },

        showNonFinancialAlert(idx) {
            return this.showGoldenAlert(idx);
        },

        // Detailed interactive explanation when user clicks on [🕵️‍♂️] for suspicious / tampered receipts or cheques
        showSuspicionAlert(idx) {
            const items = this.batchItems || (this.lastExtractedData ? [{ data: this.lastExtractedData }] : []);
            if (!items[idx]) return;
            const item = items[idx];
            const tamperingScore = parseInt(item.data.tampering_score) || 0;
            const reasons = item.data.tampering_reasons || 'تم رصد مؤشرات تلاعب رقمي أو عدم تطابق في خطوط ومبالغ المستند.';
            const refVal = (item.data.transaction_ref || item.data.cheque_number || '').trim();
            const amtFormatted = (parseFloat(item.data.amount) || 0).toLocaleString('en-US');

            this.syncCurrentItemFromForm();
            this.selectBatchItem(idx);
            this.playWarningBeep();

            // Focus and glow reference or amount field in vibrant purple
            const refInput = document.getElementById('ocr-field-ref-no');
            if (refInput) {
                refInput.focus();
                refInput.style.borderColor = '#a855f7';
                refInput.style.backgroundColor = 'rgba(168, 85, 247, 0.2)';
                refInput.style.boxShadow = '0 0 25px rgba(168, 85, 247, 0.9)';
            }

            let alertMsg = `🕵️‍♂️ تقرير الفحص الجنائي والأمني (اشتباه تزوير وتلاعب):\n\n`;
            alertMsg += `📄 المستند رقم: #${idx + 1} (${item.data.bank_name || 'البنك'})\n`;
            alertMsg += `💰 المبلغ المسجل: ${amtFormatted} SDG\n`;
            alertMsg += `🔖 رقم المرجع / الشيك: ${refVal || 'غير محدد'}\n`;
            alertMsg += `📊 مؤشر اشتباه التزوير: ${tamperingScore}%\n\n`;
            if (item.data.sequence_anomaly && item.data.sequence_anomaly.hasAnomaly) {
                alertMsg += `📉 كشف شذوذ وانعكاس التسلسل الزمني لرقم العملية:\n${item.data.sequence_anomaly.message}\n\n`;
            }
            alertMsg += `🔍 نتائج التحليل الجنائي للذكاء الاصطناعي:\n${reasons}\n\n`;
            alertMsg += `🛡️ الإجراءات والخيارات المحاسبية المتاحة:\n`;
            alertMsg += `1. إيقاف السند مؤقتاً ومطابقة الحركة مع كشف الحساب البنكي المباشر.\n`;
            alertMsg += `2. مراسلة العميل لطلب صورة أصلية واضحة من داخل التطبيق البنكي.\n`;
            alertMsg += `3. فحص التفقيط والخطوط عبر زر المعاينة 🔍.\n`;
            alertMsg += `4. إذا تأكدت من صحة الإيداع بالبنك، يمكنك اعتماده يدوياً.\n\n`;
            alertMsg += `⚠️ تنبيه:\nالسيطرة غير مسؤولة عن النتيجة، إنما هو اجتهاد بالذكاء الاصطناعي.`;

            alert(alertMsg);
        },

        // Detailed interactive explanation when user clicks on [✂️] for cropped / missing ref receipts
        showCroppedAlert(idx) {
            const items = this.batchItems || (this.lastExtractedData ? [{ data: this.lastExtractedData }] : []);
            if (!items[idx]) return;
            const item = items[idx];
            const refVal = (item.data.transaction_ref || item.data.cheque_number || '').trim();
            const amtFormatted = (parseFloat(item.data.amount) || 0).toLocaleString('en-US');

            this.syncCurrentItemFromForm();
            this.selectBatchItem(idx);

            // Focus and glow reference field in electric cyan
            const refInput = document.getElementById('ocr-field-ref-no');
            if (refInput) {
                refInput.focus();
                refInput.style.borderColor = '#06b6d4';
                refInput.style.backgroundColor = 'rgba(6, 182, 212, 0.2)';
                refInput.style.boxShadow = '0 0 25px rgba(6, 182, 212, 0.9)';
            }

            let alertMsg = `✂️ تفاصيل إشعار سليم ومار (مقطوع في التصوير أو ناقص رقم العملية):\n\n`;
            alertMsg += `📄 المستند رقم: #${idx + 1} (${item.data.bank_name || 'البنك'})\n`;
            alertMsg += `💰 المبلغ المالي: ${amtFormatted} SDG (المبلغ سليم ومطابق 100%)\n`;
            alertMsg += `🔖 رقم العملية الحالي: ${refVal || 'غير مكتمل / ناقص'}\n\n`;
            alertMsg += `ℹ️ سبب التمييز:\n`;
            alertMsg += `تم قراءة بيانات المبلغ والتحويل بنجاح والإشعار سليم ومار طوالي، ولكن صورة الإشعار مقطوعة من الأسفل أو أن رقم العملية غير مكتمل/ناقص.\n\n`;
            alertMsg += `🛡️ الإجراء المحاسبي المطلوب:\n`;
            alertMsg += `1. تم تحديد خانة "الرقم" تلقائياً باللون الأزرق الفيروزي.\n`;
            alertMsg += `2. اكتب أو أكمل رقم العملية يدويّاً، وسيتحول الإشعار فوراً إلى اللون الأخضر (سليم ومكتمل ✓).\n`;
            alertMsg += `3. يمكنك أيضاً النقر على زر [✂️ مقطوع] بجانب الرقم للتبديل.`;

            alert(alertMsg);
        },

        toggleCroppedCurrentItem() {
            let item = null;
            if (this.batchItems && this.batchItems[this.currentBatchIndex]) {
                item = this.batchItems[this.currentBatchIndex];
            } else if (this.lastExtractedData) {
                item = { data: this.lastExtractedData };
            }
            if (!item) return;

            item.data.is_cropped = !item.data.is_cropped;
            item.data._manualCropped = item.data.is_cropped;
            this.updateReferenceValidationUI(item.data);
            this.renderBatchTabs();

            const refInput = document.getElementById('ocr-field-ref-no');
            if (item.data.is_cropped && refInput) {
                refInput.focus();
            }
        },

        openSuspicionDetailsModal() {
            this.showSuspicionAlert(this.currentBatchIndex);
        },

        openWhatsAppCustomerCheck() {
            const items = this.batchItems || (this.lastExtractedData ? [{ data: this.lastExtractedData }] : []);
            const item = items[this.currentBatchIndex];
            const amt = item ? (parseFloat(item.data.amount) || 0).toLocaleString('en-US') : '0';
            const ref = item ? (item.data.transaction_ref || item.data.cheque_number || '---') : '---';
            const bank = item ? (item.data.bank_name || 'البنك') : 'البنك';
            
            const msg = `السلام عليكم ورحمة الله،\nبخصوص الإشعار المالي / الشيك المحول بمبلغ (${amt} SDG) من (${bank}) برقم عملية (${ref})، يُرجى التكرم بتزويدنا بصورة أصلية واضحة من داخل التطبيق البنكي أو كشف الحساب لإتمام المطابقة والاعتماد في النظام.\nشكراً لتعاونكم.`;
            
            const encodedMsg = encodeURIComponent(msg);
            const waUrl = `https://web.whatsapp.com/send?text=${encodedMsg}`;
            window.open(waUrl, '_blank');
        },

        // Modern Expressive Fraud Disclaimer Confirmation Modal
        promptFraudDisclaimer(isBatch = false, count = 1) {
            return new Promise((resolve) => {
                const modal = document.getElementById('financial-ocr-fraud-disclaimer-modal');
                if (!modal) {
                    const fallbackMsg = isBatch
                        ? `⚠️ تنبيه:\n\nالسيطرة غير مسؤولة عن النتيجة، إنما هو اجتهاد بالذكاء الاصطناعي.\n\nهل ترغب في المتابعة وبدء كشف التزوير لكافة مستندات الدفعة (${count} مستند)؟`
                        : `⚠️ تنبيه:\n\nالسيطرة غير مسؤولة عن النتيجة، إنما هو اجتهاد بالذكاء الاصطناعي.\n\nهل ترغب في المتابعة وبدء كشف التزوير لهذا المستند؟`;
                    return resolve(confirm(fallbackMsg));
                }

                const questionElem = document.getElementById('ocr-fraud-disclaimer-question');
                const confirmBtn = document.getElementById('btn-fraud-disclaimer-confirm');
                const cancelBtn = document.getElementById('btn-fraud-disclaimer-cancel');
                const closeBtn = document.getElementById('btn-fraud-disclaimer-close');

                if (questionElem) {
                    questionElem.textContent = isBatch
                        ? `هل ترغب في المتابعة وبدء كشف التزوير لكافة مستندات الدفعة (${count} مستند)؟`
                        : `هل ترغب في المتابعة وبدء كشف التزوير لهذا المستند؟`;
                }

                if (confirmBtn) {
                    confirmBtn.innerHTML = isBatch
                        ? `<span>🔍 نعم، فحص تزوير الدفعة (${count})</span>`
                        : `<span>🔍 نعم، متابعة كشف التزوير</span>`;
                }

                modal.style.setProperty('display', 'flex', 'important');
                modal.style.setProperty('visibility', 'visible', 'important');
                modal.style.setProperty('opacity', '1', 'important');
                modal.style.setProperty('pointer-events', 'auto', 'important');

                let resolved = false;
                const cleanup = (result) => {
                    if (resolved) return;
                    resolved = true;
                    window.removeEventListener('keydown', onKeyDown, true);
                    modal.style.setProperty('display', 'none', 'important');
                    if (confirmBtn) confirmBtn.onclick = null;
                    if (cancelBtn) cancelBtn.onclick = null;
                    if (closeBtn) closeBtn.onclick = null;
                    modal.onclick = null;
                    resolve(result);
                };

                const onKeyDown = (e) => {
                    if (e.key === 'Escape') {
                        e.stopPropagation();
                        cleanup(false);
                    } else if (e.key === 'Enter') {
                        e.stopPropagation();
                        cleanup(true);
                    }
                };
                window.addEventListener('keydown', onKeyDown, true);

                if (confirmBtn) confirmBtn.onclick = (e) => { e.stopPropagation(); cleanup(true); };
                if (cancelBtn) cancelBtn.onclick = (e) => { e.stopPropagation(); cleanup(false); };
                if (closeBtn) closeBtn.onclick = (e) => { e.stopPropagation(); cleanup(false); };
                modal.onclick = (e) => {
                    if (e.target === modal) {
                        e.stopPropagation();
                        cleanup(false);
                    }
                };
            });
        },

        // Re-scan ALL Items in Batch
        promptModernConfirm(title, subtitle, confirmLabel = '⚡ نعم، إعادة القراءة الآن') {
            return new Promise((resolve) => {
                let dlg = document.getElementById('ocr-modern-confirm-dlg');
                if (!dlg) {
                    dlg = document.createElement('div');
                    dlg.id = 'ocr-modern-confirm-dlg';
                    dlg.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.82);backdrop-filter:blur(12px);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Tajawal,sans-serif;';
                    document.body.appendChild(dlg);
                }
                dlg.innerHTML = `<div style="width:100%;max-width:460px;background:linear-gradient(145deg,#0f172a,#1e293b);border:2px solid #38bdf8;border-radius:22px;padding:22px 24px;color:#fff;text-align:center;box-shadow:0 25px 60px rgba(0,0,0,0.85),0 0 35px rgba(56,189,248,0.3);"><div style="width:54px;height:54px;margin:0 auto 12px;border-radius:16px;background:linear-gradient(135deg,rgba(56,189,248,0.28),rgba(16,185,129,0.28));border:2px solid #38bdf8;display:flex;align-items:center;justify-content:center;font-size:1.7rem;box-shadow:0 0 20px rgba(56,189,248,0.4);">🔄</div><h3 style="margin:0 0 8px;font-size:1.22rem;font-weight:900;color:#7dd3fc;">${title}</h3><p style="margin:0 0 18px;font-size:0.92rem;font-weight:700;color:#e2e8f0;line-height:1.6;">${subtitle}</p><div style="display:flex;gap:10px;"><button type="button" id="ocr-mconf-yes" style="flex:1.4;height:44px;border-radius:12px;border:1.5px solid #34d399;background:linear-gradient(135deg,#059669,#10b981);color:#fff;font-weight:900;font-size:0.95rem;cursor:pointer;box-shadow:0 6px 20px rgba(16,185,129,0.45);">${confirmLabel}</button><button type="button" id="ocr-mconf-no" style="flex:1;height:44px;border-radius:12px;border:1.5px solid rgba(248,113,113,0.6);background:rgba(239,68,68,0.16);color:#fecaca;font-weight:900;font-size:0.92rem;cursor:pointer;">✕ إلغاء</button></div></div>`;
                dlg.style.display = 'flex';
                const done = (v) => { dlg.style.display = 'none'; resolve(v); };
                document.getElementById('ocr-mconf-yes').onclick = () => done(true);
                document.getElementById('ocr-mconf-no').onclick = () => done(false);
                dlg.onclick = (e) => { if (e.target === dlg) done(false); };
            });
        },
        async rescanAllBatchItems(fraudCheck = false) {
            const items = this.batchItems;
            if (!items || items.length === 0) {
                return this.rescanCurrentItem(fraudCheck);
            }

            if (fraudCheck) {
                const proceed = await this.promptFraudDisclaimer(true, items.length);
                if (!proceed) return;
            } else {
                const ok = await this.promptModernConfirm('إعادة القراءة بالذكاء الاصطناعي ⚡', `هل ترغب في إعادة فحص وقراءة جميع مستندات الدفعة (<b style="color:#fde047;">${items.length} مستند</b>) بأعلى دقة؟`);
                if (!ok) return;
            }

            const fraudAllBtn = document.getElementById('btn-batch-fraud-all');
            const fraudCurBtn = document.getElementById('btn-batch-fraud-current');
            const refreshAllBtn = document.getElementById('btn-batch-refresh-all');

            if (fraudAllBtn) { fraudAllBtn.disabled = true; fraudAllBtn.style.opacity = '0.6'; }
            if (fraudCurBtn) { fraudCurBtn.disabled = true; fraudCurBtn.style.opacity = '0.6'; }
            if (refreshAllBtn) { refreshAllBtn.disabled = true; refreshAllBtn.style.opacity = '0.6'; }

            const actionText = fraudCheck ? 'الفحص الجنائي لكافة مستندات الدفعة بالذكاء الاصطناعي 🕵️‍♂️' : 'إعادة قراءة بيانات جميع المستندات بالذكاء الاصطناعي ⚡';
            this.showLoading(true, `جاري ${actionText}...`, 1, items.length, fraudCheck);

            try {
                for (let i = 0; i < items.length; i++) {
                    this.updateLoadingProgress(Math.round(((i + 1) / items.length) * 100), i + 1, items.length);
                    const item = items[i];
                    if (!item.base64) continue;

                    try {
                        const extracted = await this.requestOCRData(item.base64, 0, 0, true, fraudCheck);
                        if (extracted) {
                            if (fraudCheck) {
                                item.fraudChecked = true;
                                extracted.fraud_checked = true;
                            } else {
                                item.fraudChecked = false;
                                extracted.fraud_checked = false;
                                extracted.tampering_score = 0;
                                extracted.is_suspicious = false;
                                extracted.sequence_anomaly = null;
                            }
                            item.data = extracted;
                            item.originalData = JSON.parse(JSON.stringify(extracted));
                        }
                    } catch (err) {
                        console.error('Error rescanning item ' + (i + 1), err);
                    }

                    // Small delay to prevent burst
                    await new Promise(r => setTimeout(r, 650));
                }
            } finally {
                if (fraudAllBtn) { fraudAllBtn.disabled = false; fraudAllBtn.style.opacity = '1'; }
                if (fraudCurBtn) { fraudCurBtn.disabled = false; fraudCurBtn.style.opacity = '1'; }
                if (refreshAllBtn) { refreshAllBtn.disabled = false; refreshAllBtn.style.opacity = '1'; }
                this.showLoading(false);
            }
            if (fraudCheck) {
                this.checkTransactionSequenceAnomalies(true);
            }
            this.renderBatchTabs();
            if (this.batchItems[this.currentBatchIndex]) {
                this.populateForm(this.batchItems[this.currentBatchIndex].data);
            }
            this.playSuccessSound();
            if (fraudCheck) {
                this.showToast(`✅ تم اكتمال الفحص الجنائي لكافة المستندات (${items.length}) بنجاح!`, 'success');
                this.checkBatchAuditAlerts(true);
            } else {
                this.showToast(`✅ تم اكتمال إعادة قراءة كافة المستندات (${items.length}) بنجاح!`, 'success');
            }
        },

        // Centered Batch Audit Alerts Modal (الرسائل التحذيرية التلخيصية الكبرى في منتصف الشاشة)
        checkBatchAuditAlerts(forceOpen = false) {
            const items = this.batchItems || (this.lastExtractedData ? [{ data: this.lastExtractedData }] : []);
            if (items.length === 0) return;

            let dupCount = 0;
            let unclearCount = 0;
            let nonFinCount = 0;
            let cleanCount = 0;
            let seqAnomalyCount = 0;

            items.forEach((item, idx) => {
                if (!item.data.bank_name || item.data.bank_name === 'غير محدد' || item.data.bank_name === 'غير متوفر') {
                    item.data.bank_name = (item.data.app_name && item.data.app_name.includes('فوري')) ? 'بنك فيصل الإسلامي' : 'بنك الخرطوم';
                }
                const refVal = (item.data.transaction_ref || item.data.cheque_number || '').trim();
                const valRes = this.validateReference(refVal, idx);
                const amt = parseFloat(item.data.amount) || 0;
                const isNonFin = !!(item.data.is_non_financial || item.data.doc_type === 'non_financial');
                const hasFc = Boolean(item.fraudChecked || item.data?.fraud_checked);
                const hasSeqAnomaly = hasFc && Boolean(item.data.sequence_anomaly && item.data.sequence_anomaly.hasAnomaly);

                if (hasSeqAnomaly) {
                    seqAnomalyCount++;
                }
                if (isNonFin) {
                    nonFinCount++;
                } else if (!valRes.valid && valRes.isDuplicate) {
                    dupCount++;
                } else if (amt <= 0 || Boolean(item.data.scan_error)) {
                    unclearCount++;
                } else if (!hasSeqAnomaly) {
                    cleanCount++;
                }
            });

            const hasIssues = (dupCount > 0 || unclearCount > 0 || nonFinCount > 0 || seqAnomalyCount > 0);
            if (!hasIssues && !forceOpen) return;

            const modal = document.getElementById('financial-ocr-batch-alert-modal');
            const body = document.getElementById('ocr-batch-alert-body');
            if (!modal || !body) return;

            let cardsHtml = '';

            // 1. Clean count badge
            cardsHtml += `
                <div style="background:rgba(16,185,129,0.15); border:1.5px solid #10b981; border-radius:10px; padding:10px 14px; display:flex; align-items:center; justify-content:space-between;">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="font-size:1.3rem;">🟢</span>
                        <div>
                            <strong style="color:#34d399; font-size:0.95rem;">إشعارات سليمة ومطابقة 100% (مار طوالي):</strong>
                            <div style="color:#a7f3d0; font-size:0.8rem;">مكتملة الأرقام والمبالغ وجاهزة للحفظ والاعتماد الفوري.</div>
                        </div>
                    </div>
                    <span style="background:#10b981; color:#fff; padding:4px 12px; border-radius:20px; font-weight:900; font-size:1rem; font-family:'Consolas',monospace;">${cleanCount}</span>
                </div>
            `;

            // 2. Duplicate count badge
            if (dupCount > 0) {
                cardsHtml += `
                    <div style="background:rgba(239,68,68,0.18); border:1.5px solid #ef4444; border-radius:10px; padding:10px 14px; display:flex; align-items:center; justify-content:space-between; animation:ocrEmergencyGlow 0.9s infinite alternate;">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span style="font-size:1.3rem;">🚨</span>
                            <div>
                                <strong style="color:#f87171; font-size:0.95rem;">تنبيه خطر: إشعارات مكررة في النظام:</strong>
                                <div style="color:#fca5a5; font-size:0.8rem;">يوجد ${dupCount} إشعار يحمل رقم معاملة مسجل مسبقاً في النظام أو متكرر بالدفعة!</div>
                            </div>
                        </div>
                        <span style="background:#ef4444; color:#fff; padding:4px 12px; border-radius:20px; font-weight:900; font-size:1rem; font-family:'Consolas',monospace;">${dupCount}</span>
                    </div>
                `;
            }

            // 3. Sequence Anomaly count badge (شذوذ تسلسل أرقام العمليات مع التاريخ)
            if (seqAnomalyCount > 0) {
                cardsHtml += `
                    <div style="background:rgba(192,38,211,0.22); border:1.5px solid #d946ef; border-radius:10px; padding:10px 14px; display:flex; align-items:center; justify-content:space-between; animation:ocrWarningPulse 1.2s infinite alternate;">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span style="font-size:1.3rem;">📉</span>
                            <div>
                                <strong style="color:#f5d0fe; font-size:0.95rem;">شذوذ تسلسل رقم العملية مع التاريخ (اشتباه تزوير):</strong>
                                <div style="color:#fce7f3; font-size:0.8rem;">يوجد ${seqAnomalyCount} إشعار يحمل رقم عملية تراجع بشكل مريب مقارنة بإشعار سابق بتاريخ أقدم!</div>
                            </div>
                        </div>
                        <span style="background:#c026d3; color:#fff; padding:4px 12px; border-radius:20px; font-weight:900; font-size:1rem; font-family:'Consolas',monospace;">${seqAnomalyCount}</span>
                    </div>
                `;
            }

            // 4. Unclear count badge
            if (unclearCount > 0) {
                cardsHtml += `
                    <div style="background:rgba(245,158,11,0.18); border:1.5px solid #f59e0b; border-radius:10px; padding:10px 14px; display:flex; align-items:center; justify-content:space-between;">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span style="font-size:1.3rem;">⚠️</span>
                            <div>
                                <strong style="color:#fbbf24; font-size:0.95rem;">إشعارات غير واضحة أو المبلغ صفري:</strong>
                                <div style="color:#fde68a; font-size:0.8rem;">يوجد ${unclearCount} مستند يحتاج مراجعة لتصحيح الأرقام أو إعادة قراءة بالـ 🔄.</div>
                            </div>
                        </div>
                        <span style="background:#f59e0b; color:#fff; padding:4px 12px; border-radius:20px; font-weight:900; font-size:1rem; font-family:'Consolas',monospace;">${unclearCount}</span>
                    </div>
                `;
            }

            // 5. Non-financial count badge
            if (nonFinCount > 0) {
                cardsHtml += `
                    <div style="background:rgba(71,85,105,0.25); border:1.5px solid #94a3b8; border-radius:10px; padding:10px 14px; display:flex; align-items:center; justify-content:space-between;">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span style="font-size:1.3rem;">🚫</span>
                            <div>
                                <strong style="color:#cbd5e1; font-size:0.95rem;">صور ليست إشعارات مالية (مثل صورة سيارة أو مستند عام):</strong>
                                <div style="color:#94a3b8; font-size:0.8rem;">تم استبعاد ${nonFinCount} صورة تلقائياً من مجموع السندات حتى لا تعطل المحاسبة.</div>
                            </div>
                        </div>
                        <span style="background:#64748b; color:#fff; padding:4px 12px; border-radius:20px; font-weight:900; font-size:1rem; font-family:'Consolas',monospace;">${nonFinCount}</span>
                    </div>
                `;
            }

            body.innerHTML = cardsHtml;
            modal.style.display = 'flex';
        },

        closeBatchAlertModal() {
            const modal = document.getElementById('financial-ocr-batch-alert-modal');
            if (modal) modal.style.display = 'none';
        },

        // High-Alert Audio Warning for Duplicates
        playWarningBeep() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(520, ctx.currentTime);
                osc.frequency.setValueAtTime(330, ctx.currentTime + 0.12);
                gain.gain.setValueAtTime(0.2, ctx.currentTime);
                gain.gain.linearRampToValueAtTime(0.01, ctx.currentTime + 0.3);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.3);
            } catch (e) {}
        },

        // Update Reference Input Border, Emergency Warning Box, and Floating AI Banners
        updateReferenceValidationUI(data) {
            const refNoInput = document.getElementById('ocr-field-ref-no');
            const warningBox = document.getElementById('ocr-ref-warning-box');
            const warningText = document.getElementById('ocr-ref-warning-text');
            const suspicionBox = document.getElementById('ocr-suspicion-warning-box');
            const suspicionBadge = document.getElementById('ocr-suspicion-badge-percent');
            const suspicionText = document.getElementById('ocr-suspicion-warning-text');
            const applyBtn = document.getElementById('btn-apply-financial-ocr');
            const applyText = document.getElementById('btn-apply-text');
            const applySingleBtn = document.getElementById('btn-apply-single-financial-ocr');
            const applySingleText = document.getElementById('btn-apply-single-text');

            // Floating Preview Banner elements
            const previewBanner = document.getElementById('ocr-preview-status-banner');
            const previewIcon = document.getElementById('ocr-preview-status-icon');
            const previewTitle = document.getElementById('ocr-preview-status-title');
            const previewDesc = document.getElementById('ocr-preview-status-desc');
            const previewBadge = document.getElementById('ocr-preview-status-badge');

            // Form Diagnostic Box elements
            const formReasonBox = document.getElementById('ocr-ai-reason-box');
            const formReasonIcon = document.getElementById('ocr-ai-reason-icon');
            const formReasonTitle = document.getElementById('ocr-ai-reason-title');
            const formReasonDesc = document.getElementById('ocr-ai-reason-desc');
            const formReasonBadge = document.getElementById('ocr-ai-reason-badge');
            const btnToggleCropped = document.getElementById('btn-toggle-cropped');

            if (!refNoInput) return;

            if (!data.bank_name || data.bank_name === 'غير محدد' || data.bank_name === 'غير متوفر') {
                data.bank_name = (data.app_name && data.app_name.includes('فوري')) ? 'بنك فيصل الإسلامي' : 'بنك الخرطوم';
            }
            const refVal = (data.transaction_ref || data.cheque_number || refNoInput.value || '').trim();
            const res = this.validateReference(refVal, this.currentBatchIndex);
            const amt = parseFloat(data.amount) || 0;
            const isAmtZero = (amt <= 0);
            const isNonFin = !!(data.is_non_financial || data.doc_type === 'non_financial');
            const curItem = (this.batchItems && this.batchItems[this.currentBatchIndex]) ? this.batchItems[this.currentBatchIndex] : null;
            const hasFraudCheck = Boolean((curItem && curItem.fraudChecked) || data.fraud_checked);
            const isDuplicate = !isNonFin && (!res.valid && res.isDuplicate);
            const tamperingScore = hasFraudCheck ? (parseInt(data.tampering_score) || 0) : 0;
            const isSuspicious = !isDuplicate && !isNonFin && hasFraudCheck && (Boolean(data.is_suspicious) || tamperingScore >= 35);
            const hasApiError = Boolean(data.scan_error || data.is_quota_exceeded);
            const isGolden = !isDuplicate && !isSuspicious && (isNonFin || isAmtZero || hasApiError);

            // Tier 4: Cropped or missing reference number (سليم ومار ولكن مقطوع في التصوير أو ناقص رقم العملية)
            const isRefMissing = (!refVal || refVal === '---' || refVal.length < 7 || /^(null|none|n\/?a|غير\s*متوفر|لا\s*يوجد|-)$/i.test(refVal));
            const isEffCropped = Boolean(data._manualCropped || (data.is_cropped && isRefMissing));
            const isCroppedOrMissingRef = !isDuplicate && !isSuspicious && !isGolden && (isRefMissing || isEffCropped);
            const isClean = !isDuplicate && !isSuspicious && !isGolden && !isCroppedOrMissingRef;

            // Update Chronological Sequence Anomaly UI Indicators
            this.updateReferenceSequenceUI(data);

            // Compute total clean documents in current batch
            let cleanCount = 0;
            if (this.batchItems && this.batchItems.length > 0) {
                this.batchItems.forEach((it, i) => {
                    const d = it.data;
                    const isNF = !!(d.is_non_financial || d.doc_type === 'non_financial');
                    const a = parseFloat(d.amount) || 0;
                    const r = (d.transaction_ref || d.cheque_number || '').trim();
                    const v = this.validateReference(r, i);
                    const itFc = Boolean(it.fraudChecked || d.fraud_checked);
                    const ts = itFc ? (parseInt(d.tampering_score) || 0) : 0;
                    const isSusp = itFc && (Boolean(d.is_suspicious) || ts >= 35);
                    if (!isNF && a > 0 && !v.isDuplicate && !isSusp) {
                        cleanCount++;
                    }
                });
            } else if (!isGolden && !isDuplicate && !isSuspicious) {
                cleanCount = 1;
            }

            // Background streaming lock check
            if (this.isStreamingInBackground) {
                if (applyBtn) {
                    applyBtn.disabled = true;
                    applyBtn.style.background = 'linear-gradient(135deg, #334155, #1e293b)';
                    applyBtn.style.boxShadow = 'none';
                    applyBtn.style.cursor = 'not-allowed';
                    applyBtn.style.border = '1.5px solid #64748b';
                }
                if (applyText) {
                    applyText.innerHTML = `⏳ جاري فحص بقية المستندات (${this.batchItems ? this.batchItems.length : 1} من ${this.totalFilesCount || '...'}) - تم قفل الاعتماد`;
                }
                if (applySingleBtn) {
                    applySingleBtn.disabled = true;
                    applySingleBtn.style.cursor = 'not-allowed';
                    applySingleBtn.style.opacity = '0.5';
                }
                return;
            }

            // 1. Golden Theme: Unapproved in models, Non-financial (car image), Unclear, or Zero Amount
            // "يكون الإشعار باللون الذهبي، ويكتب تنبيه: المستند غير واضح، المبلغ غير ظاهر، أو المبلغ السيارة كذا كذا كذا، وزر اعتماد لا يعتمد، أي لا يعتمد في هذه الحالة نهائيا."
            if (isGolden) {
                if (btnToggleCropped) {
                    btnToggleCropped.style.background = 'rgba(6,182,212,0.15)';
                    btnToggleCropped.style.border = '1px solid rgba(6,182,212,0.4)';
                    btnToggleCropped.style.color = '#67e8f9';
                    btnToggleCropped.style.boxShadow = 'none';
                }
                if (warningBox) warningBox.style.display = 'none';
                if (suspicionBox) suspicionBox.style.display = 'none';
                refNoInput.style.borderColor = '#f59e0b';
                refNoInput.style.backgroundColor = '#1e293b';
                refNoInput.style.boxShadow = '0 0 14px rgba(245,158,11,0.35)';

                const isApiErr = Boolean(data.scan_error || data.is_quota_exceeded);
                const alertReason = isApiErr 
                    ? 'تعذر الاتصال بالذكاء الاصطناعي (اضغط 🔄 لإعادة الفحص)'
                    : (data.rejection_reason || (isAmtZero ? 'المستند غير واضح، المبلغ غير ظاهر (0.00 SDG)' : 'مستند غير معتمد في النماذج المصرفية أو صورة سيارة'));

                if (previewBanner) {
                    previewBanner.style.display = 'flex';
                    previewBanner.style.background = isApiErr 
                        ? 'linear-gradient(135deg, rgba(2,132,199,0.92), rgba(3,105,161,0.96))'
                        : 'linear-gradient(135deg, rgba(180,83,9,0.95), rgba(120,53,15,0.98))';
                    previewBanner.style.border = isApiErr ? '1.5px solid #38bdf8' : '1.5px solid #f59e0b';
                    previewBanner.style.color = '#fef3c7';
                    if (previewIcon) previewIcon.textContent = isApiErr ? '🔄' : '⚠️';
                    if (previewTitle) previewTitle.textContent = `تنبيه: ${alertReason}`;
                    if (previewDesc) previewDesc.textContent = isApiErr 
                        ? 'اضغط زر [🔄 فحص] في الأعلى لقراءة المستند فوراً أو أدخل المبلغ يدوياً.' 
                        : `${alertReason} - زر الاعتماد لا يعتمد نهائياً لحماية الحسابات.`;
                    if (previewBadge) {
                        previewBadge.textContent = isApiErr ? 'إعادة فحص 🔄' : 'محظور من الاعتماد ⚠️';
                        previewBadge.style.background = isApiErr ? '#0284c7' : '#b45309';
                        previewBadge.style.color = '#fff';
                    }
                }

                if (formReasonBox) {
                    formReasonBox.style.display = 'block';
                    formReasonBox.style.background = isApiErr ? 'rgba(2,132,199,0.2)' : 'rgba(180,83,9,0.3)';
                    formReasonBox.style.border = isApiErr ? '1.5px solid #38bdf8' : '1.5px solid #f59e0b';
                    formReasonBox.style.color = isApiErr ? '#e0f2fe' : '#fef3c7';
                    if (formReasonIcon) formReasonIcon.textContent = isApiErr ? '🔄' : '⚠️';
                    if (formReasonTitle) formReasonTitle.textContent = isApiErr ? 'تنبيه: تعذر فحص المستند مؤقتاً' : 'تنبيه أمني: مستند غير معتمد أو غير واضح';
                    if (formReasonBadge) {
                        formReasonBadge.textContent = isApiErr ? 'إعادة فحص 🔄' : 'محظور نهائياً';
                        formReasonBadge.style.background = isApiErr ? '#0284c7' : '#d97706';
                        formReasonBadge.style.color = '#fff';
                    }
                    if (formReasonDesc) formReasonDesc.textContent = isApiErr
                        ? 'تعذر قراءة هذا المستند بسبب ضغط الطلبات. اضغط على زر [🔄 فحص] في الشريط العلوي لإعادة قراءته فوراً، أو أدخل المبلغ يدوياً.'
                        : `تشخيص الذكاء الاصطناعي: ${alertReason}. زر الاعتماد لا يعتمد هذا المستند نهائياً لحماية القيود المحاسبية. يرجى استبعاده أو تصحيح المبلغ وبيانات التحويل يدوياً.`;
                }

                // Strictly lock and disable single approval button
                if (applySingleBtn) {
                    applySingleBtn.disabled = true;
                    applySingleBtn.style.cursor = 'not-allowed';
                    if (isApiErr) {
                        // API error: blue theme with retry message
                        applySingleBtn.style.background = 'linear-gradient(135deg, #0c4a6e, #082f49)';
                        applySingleBtn.style.border = '1.5px solid #38bdf8';
                        applySingleBtn.style.color = '#e0f2fe';
                    } else {
                        // Unclear/unapproved: amber theme
                        applySingleBtn.style.background = 'linear-gradient(135deg, #78350f, #451a03)';
                        applySingleBtn.style.border = '1.5px solid #d97706';
                        applySingleBtn.style.color = '#fef3c7';
                    }
                    applySingleBtn.style.boxShadow = 'none';
                    applySingleBtn.style.opacity = '0.9';
                }
                if (applySingleText) {
                    applySingleText.textContent = isApiErr ? '🔄 فحص' : 'محظور';
                }

                // Batch Save Button State
                if (cleanCount === 0) {
                    if (applyBtn) {
                        applyBtn.disabled = true;
                        applyBtn.style.cursor = 'not-allowed';
                        applyBtn.style.background = 'linear-gradient(135deg, #78350f, #451a03)';
                        applyBtn.style.border = '1.5px solid #d97706';
                        applyBtn.style.color = '#fef3c7';
                        applyBtn.style.boxShadow = 'none';
                        applyBtn.style.opacity = '0.85';
                    }
                    if (applyText) applyText.textContent = 'محظور';
                } else {
                    if (applyBtn) {
                        applyBtn.disabled = false;
                        applyBtn.style.cursor = 'pointer';
                        applyBtn.style.background = 'linear-gradient(135deg, #10b981, #059669)';
                        applyBtn.style.border = 'none';
                        applyBtn.style.boxShadow = '0 4px 18px rgba(16,185,129,0.4)';
                        applyBtn.style.opacity = '1';
                    }
                    if (applyText) applyText.textContent = `حفظ الكل (${cleanCount})`;
                }
                return;
            }

            // 2. Duplicate Document
            if (isDuplicate) {
                if (btnToggleCropped) {
                    btnToggleCropped.style.background = 'rgba(6,182,212,0.15)';
                    btnToggleCropped.style.border = '1px solid rgba(6,182,212,0.4)';
                    btnToggleCropped.style.color = '#67e8f9';
                    btnToggleCropped.style.boxShadow = 'none';
                }
                if (warningBox) {
                    warningBox.style.display = 'flex';
                }
                if (warningText) {
                    warningText.textContent = res.message;
                }
                if (suspicionBox) suspicionBox.style.display = 'none';
                refNoInput.style.borderColor = '#ef4444';
                refNoInput.style.backgroundColor = 'rgba(239, 68, 68, 0.15)';
                refNoInput.style.boxShadow = '0 0 20px rgba(239, 68, 68, 0.7)';

                if (previewBanner) {
                    previewBanner.style.display = 'flex';
                    previewBanner.style.background = 'linear-gradient(135deg, rgba(220,38,38,0.95), rgba(153,27,27,0.98))';
                    previewBanner.style.border = '1.5px solid #ef4444';
                    previewBanner.style.color = '#fff';
                    if (previewIcon) previewIcon.textContent = '🚨';
                    if (previewTitle) previewTitle.textContent = 'تحذير مالي: رقم المعاملة مكرر مسجل مسبقاً!';
                    if (previewDesc) previewDesc.textContent = `${res.message} - محظور من الحفظ لحماية الحسابات.`;
                    if (previewBadge) {
                        previewBadge.textContent = 'مكرر محظور 🚨';
                        previewBadge.style.background = '#b91c1c';
                        previewBadge.style.color = '#fff';
                    }
                }

                if (formReasonBox) {
                    const isLightReason = document.documentElement.classList.contains('light-theme');
                    formReasonBox.style.display = 'block';
                    formReasonBox.style.background = isLightReason ? '#b91c1c' : 'rgba(220,38,38,0.35)';
                    formReasonBox.style.border = isLightReason ? '2px solid #7f1d1d' : '1.5px solid #ef4444';
                    formReasonBox.style.color = '#ffffff';
                    formReasonBox.style.webkitTextFillColor = '#ffffff';
                    if (formReasonIcon) formReasonIcon.textContent = '🚨';
                    if (formReasonTitle) { formReasonTitle.textContent = 'تحذير ازدواجية رقم التحويلة'; formReasonTitle.style.color = '#ffffff'; formReasonTitle.style.webkitTextFillColor = '#ffffff'; }
                    if (formReasonBadge) {
                        formReasonBadge.textContent = 'مكرر بالنظام';
                        formReasonBadge.style.background = isLightReason ? '#7f1d1d' : '#dc2626';
                        formReasonBadge.style.color = '#ffffff';
                        formReasonBadge.style.webkitTextFillColor = '#ffffff';
                    }
                    if (formReasonDesc) { formReasonDesc.textContent = `${res.message} — سيتم استبعاد هذا السند تلقائياً عند الضغط على "حفظ الاعتمادات" منعاً لتكرار الصرف.`; formReasonDesc.style.color = '#ffffff'; formReasonDesc.style.webkitTextFillColor = '#ffffff'; }
                }

                // Strictly lock and disable single approval button
                if (applySingleBtn) {
                    applySingleBtn.disabled = true;
                    applySingleBtn.style.cursor = 'not-allowed';
                    applySingleBtn.style.background = 'linear-gradient(135deg, #7f1d1d, #450a0a)';
                    applySingleBtn.style.border = '1.5px solid #ef4444';
                    applySingleBtn.style.color = '#fee2e2';
                    applySingleBtn.style.boxShadow = 'none';
                    applySingleBtn.style.opacity = '0.9';
                }
                if (applySingleText) {
                    applySingleText.textContent = 'محظور';
                }

                this.playWarningBeep();
                if (cleanCount === 0) {
                    if (applyBtn) {
                        applyBtn.disabled = true;
                        applyBtn.style.cursor = 'not-allowed';
                        applyBtn.style.background = 'linear-gradient(135deg, #78350f, #451a03)';
                        applyBtn.style.border = '1.5px solid #d97706';
                        applyBtn.style.color = '#fef3c7';
                        applyBtn.style.boxShadow = 'none';
                        applyBtn.style.opacity = '0.85';
                    }
                    if (applyText) applyText.textContent = 'محظور';
                } else {
                    if (applyBtn) {
                        applyBtn.disabled = false;
                        applyBtn.style.cursor = 'pointer';
                        applyBtn.style.background = 'linear-gradient(135deg, #059669 0%, #10b981 50%, #047857 100%)';
                        applyBtn.style.border = 'none';
                        applyBtn.style.boxShadow = '0 4px 18px rgba(16,185,129,0.45)';
                        applyBtn.style.opacity = '1';
                    }
                    if (applyText) applyText.textContent = `حفظ الكل (${cleanCount})`;
                }
                return;
            }

            // 3. Suspicious / Tampered Document (اشتباه تزوير وتلاعب رقمي - بنفسجي ملكي مشع)
            if (isSuspicious) {
                if (btnToggleCropped) {
                    btnToggleCropped.style.background = 'rgba(6,182,212,0.15)';
                    btnToggleCropped.style.border = '1px solid rgba(6,182,212,0.4)';
                    btnToggleCropped.style.color = '#67e8f9';
                    btnToggleCropped.style.boxShadow = 'none';
                }
                if (warningBox) warningBox.style.display = 'none';
                if (suspicionBox) {
                    suspicionBox.style.display = 'flex';
                    if (suspicionBadge) suspicionBadge.textContent = `نسبة الاشتباه: ${tamperingScore}%`;
                    if (suspicionText) suspicionText.textContent = data.tampering_reasons || 'تم رصد مؤشرات تلاعب رقمي أو عدم تطابق في خطوط ومبالغ المستند.';
                }

                refNoInput.style.borderColor = '#a855f7';
                refNoInput.style.backgroundColor = 'rgba(88, 28, 135, 0.2)';
                refNoInput.style.boxShadow = '0 0 16px rgba(168, 85, 247, 0.6)';

                if (previewBanner) {
                    previewBanner.style.display = 'flex';
                    previewBanner.style.background = 'linear-gradient(135deg, rgba(88,28,135,0.95), rgba(59,7,100,0.98))';
                    previewBanner.style.border = '1.5px solid #c084fc';
                    previewBanner.style.color = '#fdf4ff';
                    if (previewIcon) previewIcon.textContent = '🕵️‍♂️';
                    if (previewTitle) previewTitle.textContent = `اشتباه تزوير وتلاعب رقمي (مؤشر الشك: ${tamperingScore}%)`;
                    if (previewDesc) previewDesc.textContent = `${data.tampering_reasons || 'يوجد اشتباه في تعديل مبالغ المستند أو عدم تطابق التفقيط'}`;
                    if (previewBadge) {
                        previewBadge.textContent = `اشتباه ${tamperingScore}% 🕵️‍♂️`;
                        previewBadge.style.background = '#7e22ce';
                        previewBadge.style.color = '#fff';
                    }
                }

                if (formReasonBox) {
                    formReasonBox.style.display = 'block';
                    formReasonBox.style.background = 'rgba(88,28,135,0.25)';
                    formReasonBox.style.border = '1.5px solid #a855f7';
                    formReasonBox.style.color = '#f3e8ff';
                    if (formReasonIcon) formReasonIcon.textContent = '🕵️‍♂️';
                    if (formReasonTitle) formReasonTitle.textContent = `فحص الأمان ومكافحة التزوير (شك ${tamperingScore}%)`;
                    if (formReasonBadge) {
                        formReasonBadge.textContent = `شك ${tamperingScore}%`;
                        formReasonBadge.style.background = '#7e22ce';
                        formReasonBadge.style.color = '#fff';
                    }
                    if (formReasonDesc) formReasonDesc.textContent = `تشخيص الذكاء الاصطناعي الجنائي: ${data.tampering_reasons || 'تم رصد مؤشرات تلاعب رقمي'}. تم تعليق الاعتماد الآلي لحماية الحسابات. يرجى مراجعة وتأكيد التحويل مع كشف الحساب البنكي.`;
                }

                // Single button: allow manual override if verified, but colored purple
                if (applySingleBtn) {
                    applySingleBtn.disabled = false;
                    applySingleBtn.style.cursor = 'pointer';
                    applySingleBtn.style.background = 'linear-gradient(135deg, #7e22ce, #581c87)';
                    applySingleBtn.style.border = '1.5px solid #c084fc';
                    applySingleBtn.style.color = '#ffffff';
                    applySingleBtn.style.boxShadow = '0 2px 12px rgba(168,85,247,0.4)';
                    applySingleBtn.style.opacity = '1';
                }
                if (applySingleText) {
                    applySingleText.textContent = `⚠️ اعتماد يدوي (${tamperingScore}%)`;
                }

                this.playWarningBeep();
                if (cleanCount === 0) {
                    if (applyBtn) {
                        applyBtn.disabled = true;
                        applyBtn.style.cursor = 'not-allowed';
                        applyBtn.style.background = 'linear-gradient(135deg, #581c87, #3b0764)';
                        applyBtn.style.border = '1.5px solid #a855f7';
                        applyBtn.style.color = '#fdf4ff';
                        applyBtn.style.boxShadow = 'none';
                        applyBtn.style.opacity = '0.85';
                    }
                    if (applyText) applyText.textContent = `معلق (${tamperingScore}% تزوير)`;
                } else {
                    if (applyBtn) {
                        applyBtn.disabled = false;
                        applyBtn.style.cursor = 'pointer';
                        applyBtn.style.background = 'linear-gradient(135deg, #059669 0%, #10b981 50%, #047857 100%)';
                        applyBtn.style.border = 'none';
                        applyBtn.style.boxShadow = '0 4px 18px rgba(16,185,129,0.45)';
                        applyBtn.style.opacity = '1';
                    }
                    if (applyText) applyText.textContent = `حفظ الكل (${cleanCount})`;
                }
                return;
            }

            // 4. Cropped in photography or missing transaction ref (سليم ومار ولكن مقطوع في التصوير أو ناقص رقم العملية - أزرق فيروزي)
            if (isCroppedOrMissingRef) {
                if (warningBox) warningBox.style.display = 'none';
                if (suspicionBox) suspicionBox.style.display = 'none';
                refNoInput.style.borderColor = '#06b6d4';
                refNoInput.style.backgroundColor = 'rgba(6, 182, 212, 0.15)';
                refNoInput.style.boxShadow = '0 0 16px rgba(6, 182, 212, 0.6)';
                refNoInput.style.color = '#67e8f9';

                if (btnToggleCropped) {
                    btnToggleCropped.style.background = 'linear-gradient(135deg, #0891b2, #06b6d4)';
                    btnToggleCropped.style.border = '1.5px solid #67e8f9';
                    btnToggleCropped.style.color = '#ffffff';
                    btnToggleCropped.style.boxShadow = '0 0 10px rgba(6,182,212,0.85)';
                }

                const isTrulyCroppedUi = Boolean(data._manualCropped || (data.is_cropped && isRefMissing));
                if (previewBanner) {
                    previewBanner.style.display = 'flex';
                    previewBanner.style.background = 'linear-gradient(135deg, rgba(8, 145, 178, 0.95), rgba(14, 116, 144, 0.98))';
                    previewBanner.style.border = '1.5px solid #06b6d4';
                    previewBanner.style.color = '#ecfeff';
                    if (previewIcon) previewIcon.textContent = isTrulyCroppedUi ? '✂️' : '🔢';
                    if (previewTitle) previewTitle.textContent = isTrulyCroppedUi ? 'إشعار سليم ومار (مقطوع في التصوير — رقم العملية ناقص)' : 'إشعار سليم ومار — رقم العملية غير مقروء';
                    if (previewDesc) previewDesc.textContent = 'المبلغ والبيانات سليمة ومعتمدة. أدخل أو أكمل رقم العملية لتحويله تلقائياً للأخضر (مكتمل ✓).';
                    if (previewBadge) {
                        previewBadge.textContent = isTrulyCroppedUi ? 'مقطوع ✂️' : 'ناقص رقم 🔢';
                        previewBadge.style.background = '#0891b2';
                        previewBadge.style.color = '#fff';
                    }
                }

                if (formReasonBox) {
                    formReasonBox.style.display = 'block';
                    formReasonBox.style.background = 'rgba(8, 145, 178, 0.22)';
                    formReasonBox.style.border = '1.5px solid #06b6d4';
                    formReasonBox.style.color = '#cffafe';
                    if (formReasonIcon) formReasonIcon.textContent = isTrulyCroppedUi ? '✂️' : '🔢';
                    if (formReasonTitle) formReasonTitle.textContent = isTrulyCroppedUi ? 'إشعار سليم ومار — مقطوع في التصوير' : 'إشعار سليم ومار — رقم العملية غير ظاهر للقراءة التلقائية';
                    if (formReasonBadge) {
                        formReasonBadge.textContent = isTrulyCroppedUi ? 'مقطوع ✂️' : 'أدخل الرقم 🔢';
                        formReasonBadge.style.background = '#0891b2';
                        formReasonBadge.style.color = '#fff';
                    }
                    if (formReasonDesc) formReasonDesc.textContent = isTrulyCroppedUi
                        ? 'المبلغ مالي سليم ومار، ولكن صورة الإشعار مقطوعة من جهة رقم العملية. اكتب رقم العملية أعلاه وسيتحول الإشعار فوراً للون الأخضر المكتمل.'
                        : 'الصورة سليمة والمبلغ صحيح، فقط لم يُقرأ رقم العملية تلقائياً. اكتب رقم العملية في الخانة أعلاه وسيتحول الإشعار فوراً للأخضر المكتمل.';
                }

                // Enable single approval button
                if (applySingleBtn) {
                    applySingleBtn.disabled = false;
                    applySingleBtn.style.cursor = 'pointer';
                    applySingleBtn.style.background = 'linear-gradient(135deg, #0891b2, #0e7490)';
                    applySingleBtn.style.border = '1.5px solid #22d3ee';
                    applySingleBtn.style.color = '#ffffff';
                    applySingleBtn.style.boxShadow = '0 2px 10px rgba(6,182,212,0.4)';
                    applySingleBtn.style.opacity = '1';
                }
                if (applySingleText) {
                    applySingleText.textContent = 'حفظ السند';
                }

                // Batch save button enabled
                if (applyBtn) {
                    applyBtn.disabled = false;
                    applyBtn.style.cursor = 'pointer';
                    applyBtn.style.background = 'linear-gradient(135deg, #10b981, #059669)';
                    applyBtn.style.border = 'none';
                    applyBtn.style.boxShadow = '0 4px 18px rgba(16,185,129,0.4)';
                    applyBtn.style.opacity = '1';
                }
                if (applyText) {
                    applyText.textContent = `حفظ الكل (${cleanCount})`;
                }
                return;
            }

            // 5. Clean Document (سليم 100% مار طوالي)
            if (btnToggleCropped) {
                btnToggleCropped.style.background = 'rgba(6,182,212,0.15)';
                btnToggleCropped.style.border = '1px solid rgba(6,182,212,0.4)';
                btnToggleCropped.style.color = '#67e8f9';
                btnToggleCropped.style.boxShadow = 'none';
            }
            if (warningBox) warningBox.style.display = 'none';
            if (suspicionBox) suspicionBox.style.display = 'none';
            refNoInput.style.borderColor = '#38bdf8';
            refNoInput.style.backgroundColor = '#1e293b';
            refNoInput.style.boxShadow = 'none';
            refNoInput.style.color = '#38bdf8';

            if (previewBanner) {
                const screenCurEl = document.getElementById('hdr-currency') || document.getElementById('currency') || document.getElementById('voucher-currency');
                const screenCur = (screenCurEl && screenCurEl.value ? String(screenCurEl.value).toUpperCase() : 'SDG');
                const docCur = String(data.currency || 'SDG').toUpperCase();
                const govNotes = Array.isArray(data.governance_warnings) ? data.governance_warnings.slice() : [];
                if (docCur && screenCur && docCur !== screenCur && !((docCur === 'ج.س' || docCur === 'SDG') && (screenCur === 'ج.س' || screenCur === 'SDG'))) {
                    govNotes.push(`تنبيه عملة: عملة الإشعار (${docCur}) تختلف عن عملة الشاشة (${screenCur})`);
                }
                previewBanner.style.display = 'flex';
                previewBanner.style.background = 'linear-gradient(135deg, rgba(6,78,59,0.92), rgba(4,120,87,0.95))';
                previewBanner.style.border = '1.5px solid #10b981';
                previewBanner.style.color = '#ecfdf5';
                if (previewIcon) previewIcon.textContent = '🛡️';
                if (previewTitle) previewTitle.textContent = 'إشعار مالي محقق (حوكمة بصرية عالمية 18/18 طبقة)';
                if (previewDesc) previewDesc.textContent = govNotes.length ? ('⚠️ ' + govNotes.join(' | ')) : 'اجتاز 18 طبقة تدقيق بصري ومحاسبي وبصمة رقمية — جاهز للاعتماد الفوري.';
                if (previewBadge) {
                    previewBadge.textContent = 'حوكمة 18/18 ✓';
                    previewBadge.style.background = '#059669';
                    previewBadge.style.color = '#fff';
                }
            }

            if (formReasonBox) {
                formReasonBox.style.display = 'none';
            }

            // Enable single approval button
            if (applySingleBtn) {
                applySingleBtn.disabled = false;
                applySingleBtn.style.cursor = 'pointer';
                applySingleBtn.style.background = 'linear-gradient(135deg, rgba(14,165,233,0.35), rgba(2,132,199,0.5))';
                applySingleBtn.style.border = '1.5px solid #38bdf8';
                applySingleBtn.style.color = '#ffffff';
                applySingleBtn.style.boxShadow = '0 2px 10px rgba(56,189,248,0.25)';
                applySingleBtn.style.opacity = '1';
            }
            if (applySingleText) {
                applySingleText.textContent = 'حفظ السند';
            }

            // Batch save button enabled
            if (applyBtn) {
                applyBtn.disabled = false;
                applyBtn.style.cursor = 'pointer';
                applyBtn.style.background = 'linear-gradient(135deg, #10b981, #059669)';
                applyBtn.style.border = 'none';
                applyBtn.style.boxShadow = '0 4px 18px rgba(16,185,129,0.4)';
                applyBtn.style.opacity = '1';
            }
            if (applyText) {
                applyText.textContent = `حفظ الكل (${cleanCount})`;
            }
        },

        // Sync inputs back to active batch item whenever modified
        syncCurrentItemFromForm() {
            if (!this.batchItems || !this.batchItems[this.currentBatchIndex]) return;
            const item = this.batchItems[this.currentBatchIndex];
            const data = item.data;

            const docTypeSelect = document.getElementById('ocr-field-doc-type');
            if (docTypeSelect) data.doc_type = docTypeSelect.value;

            const amountInput = document.getElementById('ocr-field-amount');
            if (amountInput) {
                const cleanAmt = parseFloat((amountInput.value || '').replace(/[^0-9.]/g, '')) || 0;
                data.amount = cleanAmt;
                if (cleanAmt > 0) data.is_unclear_amount = false;
                this.updateAmountTafqeet(cleanAmt);
                this.updateReconciliationStatus();
            }

            const bankNameInput = document.getElementById('ocr-field-bank-name');
            if (bankNameInput) data.bank_name = bankNameInput.value.trim();

            const refNoInput = document.getElementById('ocr-field-ref-no');
            if (refNoInput) {
                const rVal = refNoInput.value.trim();
                data.transaction_ref = rVal;
                data.cheque_number = rVal;
                if (rVal.length >= 7 && rVal !== '---') {
                    data.is_cropped = false;
                }
            }

            const dateInput = document.getElementById('ocr-field-date');
            if (dateInput) {
                const isoD = this._toIsoYMD(dateInput.value);
                data.date = isoD;
                this.updateFiscalDateUI(isoD);
                this._updateDaysBadgeFromIso(isoD);
            }

            const dueDateInput = document.getElementById('ocr-field-due-date');
            if (dueDateInput) data.due_date = dueDateInput.value;

            const senderAccInput = document.getElementById('ocr-field-sender-acc');
            if (senderAccInput) data.sender_account = senderAccInput.value.trim();

            const receiverAccInput = document.getElementById('ocr-field-receiver-acc');
            if (receiverAccInput) data.receiver_account = receiverAccInput.value.trim();

            const senderInput = document.getElementById('ocr-field-sender');
            if (senderInput) data.sender_name = senderInput.value.trim();

            const receiverInput = document.getElementById('ocr-field-receiver');
            if (receiverInput) data.receiver_name = receiverInput.value.trim();

            const phoneInput = document.getElementById('ocr-field-phone');
            if (phoneInput) {
                let pVal = phoneInput.value.trim();
                if (/^(n\/?a|null|none|غير\s*متوفر|لا\s*يوجد|-)$/i.test(pVal)) pVal = '';
                data.receiver_phone = pVal;
            }

            const notesInput = document.getElementById('ocr-field-notes');
            if (notesInput) {
                let nVal = notesInput.value.trim();
                if (/^(n\/?a|null|none|-)$/i.test(nVal)) nVal = '';
                data.notes = nVal;
            }

            this.updateReferenceValidationUI(data);
            this.renderBatchTabs();
        },

        // Two-way mirror sync: deleting/rejecting items in 3-Column Screen immediately deletes them from Inbound Receipts Drawer & DB
        async _syncDismissInboundItems(removedItems) {
            const ids = (Array.isArray(removedItems) ? removedItems : [])
                .map(it => Number(it?.data?.inbound_receipt_id || it?.inbound_receipt_id || 0))
                .filter(id => id > 0);
            if (!ids.length) return;
            const tId = this.activeContext?.tenantId || (window.InboundBankakManager?.getActiveTenantId ? window.InboundBankakManager.getActiveTenantId() : '');
            if (window.InboundBankakManager && Array.isArray(window.InboundBankakManager.receipts)) {
                window.InboundBankakManager.receipts = window.InboundBankakManager.receipts.filter(r => !ids.includes(Number(r.id)));
                if (typeof window.InboundBankakManager.updateStats === 'function') window.InboundBankakManager.updateStats({});
                if (typeof window.InboundBankakManager.renderList === 'function') window.InboundBankakManager.renderList();
            }
            for (const rid of ids) {
                try {
                    await fetch('api/inbound_receipts.php?action=dismiss&tenant_id=' + encodeURIComponent(tId), {
                        method: 'POST', headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'dismiss', tenant_id: tId, id: rid })
                    });
                } catch (_) {}
            }
            if (window.InboundBankakManager && typeof window.InboundBankakManager.refreshReceipts === 'function') {
                window.InboundBankakManager.refreshReceipts().catch(() => {});
            }
            if (window.MagaiesGlobalBadges) window.MagaiesGlobalBadges.applyBadges();
        },

        // Delete Current Scanned Document from the batch
        deleteCurrentItem() {
            if (!this.batchItems || this.batchItems.length === 0) return;
            const removed = this.batchItems.splice(this.currentBatchIndex, 1);
            this._syncDismissInboundItems(removed);
            if (this.batchItems.length === 0) {
                // حفظ نسخة للرجوع الفوري إلى الشاشة الثلاثية عند الحاجة لأي تعديل
            try {
                this._lastAppliedBatch = {
                    items: JSON.parse(JSON.stringify(this.batchItems || [])),
                    index: this.currentBatchIndex || 0,
                    context: Object.assign({}, this.activeContext || {})
                };
            } catch (_) {}

            this.closeReviewModal();
                this.showToast('تم إفراغ قائمة المستندات الممسوحة', 'info');
                return;
            }

            this.currentBatchIndex = Math.max(0, Math.min(this.currentBatchIndex, this.batchItems.length - 1));
            this.selectBatchItem(this.currentBatchIndex);
            this.showToast('تم استبعاد المستند بنجاح', 'info');
        },

        // Dedicated Action: Purge All Duplicate Items from the Batch (استبعاد المكرر بنقرة واحدة)
        purgeDuplicateItems() {
            if (!this.batchItems || this.batchItems.length === 0) {
                this.showToast('لا توجد مستندات في الدفعة', 'info');
                return;
            }

            const originalCount = this.batchItems.length;
            const cleanItems = [];
            const removedItems = [];

            this.batchItems.forEach((item, idx) => {
                const isNonFin = !!(item.data.is_non_financial || item.data.doc_type === 'non_financial');
                const ref = (item.data.transaction_ref || item.data.cheque_number || '').trim();
                const res = this.validateReference(ref, idx);
                const isDup = !isNonFin && (!res.valid && res.isDuplicate);
                if (isDup) {
                    removedItems.push(item);
                } else {
                    cleanItems.push(item);
                }
            });

            if (removedItems.length === 0) {
                this.playSuccessSound();
                this.showToast('✅ لا توجد أي إشعارات مكررة في الدفعة الحالية، جميع السندات سليمة!', 'success');
                return;
            }

            this.batchItems = cleanItems;
            this._syncDismissInboundItems(removedItems);
            if (this.batchItems.length === 0) {
                // حفظ نسخة للرجوع الفوري إلى الشاشة الثلاثية عند الحاجة لأي تعديل
            try {
                this._lastAppliedBatch = {
                    items: JSON.parse(JSON.stringify(this.batchItems || [])),
                    index: this.currentBatchIndex || 0,
                    context: Object.assign({}, this.activeContext || {})
                };
            } catch (_) {}

            this.closeReviewModal();
                this.showToast(`🚨 تم استبعاد كافة الإشعارات (${originalCount}) لأنها كانت جميعها مكررة!`, 'warning');
                return;
            }

            this.currentBatchIndex = 0;
            this.selectBatchItem(0);
            this.renderBatchTabs();
            this.playSuccessSound();
            this.showToast(`🚨 تم استبعاد (${removedItems.length}) إشعار مكرر بنجاح! الدفعة الآن خالية تماماً من التكرار.`, 'success');
        },

        // Dedicated Action: Purge All Items with Elegant Custom Confirmation Modal
        purgeAllItems() {
            const count = (this.batchItems && this.batchItems.length) || 1;
            const old = document.getElementById('ocr-elegant-purge-confirm');
            if (old) old.remove();
            const isLight = document.documentElement.classList.contains('light-theme') || document.body.classList.contains('light-theme');
            const ov = document.createElement('div');
            ov.id = 'ocr-elegant-purge-confirm';
            ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.78);backdrop-filter:blur(8px);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
            const cardBg = isLight ? 'linear-gradient(160deg,#fffdf8,#f5ead6)' : 'linear-gradient(160deg,#0f172a,#020617)';
            const cardBdr = isLight ? '2.5px solid #dc2626' : '2px solid rgba(248,113,113,0.65)';
            const titleCol = isLight ? '#7f1d1d' : '#fecaca';
            const bodyCol = isLight ? '#1e293b' : '#cbd5e1';
            ov.innerHTML = `<div style="width:100%;max-width:410px;background:${cardBg};border:${cardBdr};border-radius:20px;padding:22px 20px;box-shadow:0 24px 60px rgba(0,0,0,0.65);text-align:center;">
                <div style="width:56px;height:56px;margin:0 auto 12px;border-radius:16px;background:linear-gradient(135deg,rgba(239,68,68,0.22),rgba(185,28,28,0.38));border:2px solid #f87171;display:flex;align-items:center;justify-content:center;font-size:1.7rem;">🗑️</div>
                <h3 style="margin:0 0 8px;font-size:1.18rem;font-weight:900;color:${titleCol};">تأكيد حذف كافة الإشعارات</h3>
                <p style="margin:0 0 18px;font-size:0.95rem;font-weight:800;color:${bodyCol};line-height:1.6;">هل ترغب في استبعاد وإلغاء كافة مستندات هذه الدفعة <span style="display:inline-block;padding:1px 9px;border-radius:99px;background:#dc2626;color:#fff;font-weight:900;margin:0 2px;">${count} مستند</span> والبدء من جديد؟</p>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <button type="button" id="ocr-purge-yes-btn" style="padding:11px 14px;border-radius:12px;border:1.5px solid #fca5a5;background:linear-gradient(135deg,#dc2626,#991b1b);color:#fff;font-family:inherit;font-size:0.95rem;font-weight:900;cursor:pointer;box-shadow:0 6px 18px rgba(220,38,38,0.4);">🗑️ نعم، حذف الكل</button>
                    <button type="button" id="ocr-purge-no-btn" style="padding:11px 14px;border-radius:12px;border:1.5px solid ${isLight ? '#475569' : 'rgba(148,163,184,0.45)'};background:${isLight ? '#ffffff' : 'rgba(30,41,59,0.9)'};color:${isLight ? '#000000' : '#f1f5f9'};font-family:inherit;font-size:0.95rem;font-weight:900;cursor:pointer;">✕ تراجع</button>
                </div>
            </div>`;
            const closeOv = () => { ov.remove(); document.removeEventListener('keydown', onEsc); };
            const onEsc = (ev) => { if (ev.key === 'Escape') closeOv(); };
            ov.onclick = (ev) => { if (ev.target === ov) closeOv(); };
            document.addEventListener('keydown', onEsc);
            document.body.appendChild(ov);
            ov.querySelector('#ocr-purge-no-btn').onclick = closeOv;
            ov.querySelector('#ocr-purge-yes-btn').onclick = () => {
                closeOv();
                const allRemoved = (this.batchItems || []).slice();
                this.batchItems = [];
                this.currentBatchIndex = 0;
                this._stressRunConsumedThisBatch = false;
                this._syncDismissInboundItems(allRemoved);
                // حفظ نسخة للرجوع الفوري إلى الشاشة الثلاثية عند الحاجة لأي تعديل
            try {
                this._lastAppliedBatch = {
                    items: JSON.parse(JSON.stringify(this.batchItems || [])),
                    index: this.currentBatchIndex || 0,
                    context: Object.assign({}, this.activeContext || {})
                };
            } catch (_) {}

            this.closeReviewModal();
                this.showToast('🗑️ تم استبعاد وإلغاء الدفعة بالكامل', 'info');
            };
        },

        // Re-scan a specific item by its batch index (Instant Refresh for any notice/cheque card)
        async rescanItemByIndex(idx, fraudCheck = false) {
            if (typeof idx !== 'number' || idx < 0) {
                idx = (typeof this.currentBatchIndex === 'number' && this.currentBatchIndex >= 0) ? this.currentBatchIndex : 0;
            }

            if (!this.batchItems || !this.batchItems[idx]) {
                const base64 = this.currentImageBase64 || (this.batchItems && this.batchItems[0]?.base64) || '';
                if (base64) {
                    this.batchItems = [{
                        id: 'doc_' + Date.now(),
                        fileName: 'مستند مالي',
                        base64: base64,
                        data: this.lastExtractedData || {},
                        originalData: this.lastExtractedData ? JSON.parse(JSON.stringify(this.lastExtractedData)) : {},
                        applied: false
                    }];
                    this.currentBatchIndex = 0;
                    idx = 0;
                } else if (this.batchItems && this.batchItems.length > 0) {
                    this.currentBatchIndex = 0;
                    idx = 0;
                } else {
                    console.warn('[FinancialOCR] No active document to rescan');
                    this.showToast('⚠️ لا يوجد مستند حالي لإجراء كشف التزوير عليه', 'warning');
                    return;
                }
            }

            if (fraudCheck) {
                const proceed = await this.promptFraudDisclaimer(false, 1);
                if (!proceed) return;
            }

            // If user clicked refresh on a different card, switch preview and form to that card first
            if (this.currentBatchIndex !== idx) {
                this.syncCurrentItemFromForm();
                this.selectBatchItem(idx);
            }

            const item = this.batchItems[idx];
            const cardRefreshBtn = document.getElementById(`card-refresh-btn-${idx}`);
            const batchFraudCurrentBtn = document.getElementById('btn-batch-fraud-current');
            const toolbarBtn = document.getElementById('btn-rescan-current-ocr');
            const toolbarIcon = document.getElementById('rescan-icon');
            const toolbarText = document.getElementById('rescan-text');
            const inlineAmtBtn = document.getElementById('btn-inline-rescan-amount');
            const inlineRefBtn = document.getElementById('btn-inline-rescan-ref');

            if (cardRefreshBtn) {
                cardRefreshBtn.innerHTML = '<span>⏳</span> <span style="font-size:0.62rem; font-weight:900;">جاري القراءة...</span>';
                cardRefreshBtn.style.pointerEvents = 'none';
            }
            if (batchFraudCurrentBtn) {
                batchFraudCurrentBtn.disabled = true;
                batchFraudCurrentBtn.style.opacity = '0.7';
            }
            if (toolbarBtn) {
                toolbarBtn.disabled = true;
                toolbarBtn.style.opacity = '0.7';
            }
            if (toolbarIcon) toolbarIcon.innerHTML = '⏳';
            if (toolbarText) toolbarText.textContent = 'جاري القراءة...';
            if (inlineAmtBtn) inlineAmtBtn.innerHTML = '<span>⏳</span> جاري...';
            if (inlineRefBtn) inlineRefBtn.innerHTML = '<span>⏳</span> جاري...';

            if (fraudCheck) {
                this.showLoading(true, 'جاري الفحص الجنائي وكشف التزوير بالذكاء الاصطناعي... 🕵️‍♂️', 50, 100, true);
                this.showToast(`🔍 جاري الفحص الجنائي لتدقيق التزوير للمستند #${idx + 1}...`, 'info');
            } else {
                this.showLoading(true, 'جاري إعادة قراءة بيانات المستند بالذكاء الاصطناعي... ⚡', 50, 100, false);
                this.showToast(`🔄 جاري إعادة قراءة بيانات المستند #${idx + 1} بالذكاء الاصطناعي...`, 'info');
            }

            try {
                const extracted = await this.requestOCRData(item.base64, 0, 0, true, fraudCheck);
                item.data = extracted;
                item.originalData = JSON.parse(JSON.stringify(extracted));
                this.lastExtractedData = extracted;
                this.originalExtractedData = item.originalData;

                if (fraudCheck) {
                    item.fraudChecked = true;
                    extracted.fraud_checked = true;

                    // Evaluate chronological sequence anomaly specifically during fraud inspection
                    const r = (extracted.transaction_ref || extracted.cheque_number || '').trim();
                    const res = this.validateTransactionSequence(r, extracted.date, extracted.bank_name, extracted.app_name, idx);
                    extracted.sequence_anomaly = res;
                    if (res.hasAnomaly) {
                        extracted.is_suspicious = true;
                        extracted.tampering_score = Math.max(parseInt(extracted.tampering_score) || 0, 75);
                        if (!extracted.tampering_reasons || !extracted.tampering_reasons.includes('شذوذ تسلسل')) {
                            extracted.tampering_reasons = extracted.tampering_reasons ? `${extracted.tampering_reasons} | ${res.message}` : res.message;
                        }
                    }
                } else {
                    item.fraudChecked = false;
                    extracted.fraud_checked = false;
                    extracted.tampering_score = 0;
                    extracted.is_suspicious = false;
                    extracted.sequence_anomaly = null;
                }

                this.showReviewModal(extracted);
                this.updateReferenceValidationUI(extracted);
                this.renderBatchTabs();
                this.playSuccessSound();

                const newAmt = (parseFloat(extracted.amount) || 0).toLocaleString('en-US');
                const newRef = extracted.transaction_ref || extracted.cheque_number || '---';
                if (fraudCheck) {
                    const tamperingScore = parseInt(extracted.tampering_score) || 0;
                    if (tamperingScore >= 35 || extracted.is_suspicious) {
                        if (extracted.sequence_anomaly && extracted.sequence_anomaly.hasAnomaly) {
                            this.showToast(`⚠️ اشتباه تزوير (${tamperingScore}%): شذوذ تسلسل رقم العملية مع التاريخ!`, 'warning');
                        } else {
                            this.showToast(`⚠️ تم الانتهاء من الفحص: اشتباه تزوير بنسبة ${tamperingScore}%!`, 'warning');
                        }
                    } else {
                        this.showToast(`✅ تم الانتهاء من الفحص: المستند أصلي وسليم (نسبة الشك ${tamperingScore}%)`, 'success');
                    }
                } else {
                    this.showToast(`✅ تمت إعادة قراءة المستند #${idx + 1} بنجاح! المبلغ: ${newAmt} SDG | الرقم: ${newRef}`, 'success');
                }
            } catch (err) {
                console.error('Item Rescan Error:', err);
                this.showToast(`تعذر إعادة قراءة المستند #${idx + 1}: ` + err.message, 'error');
            } finally {
                if (fraudCheck) {
                    this.showLoading(false);
                }
                if (batchFraudCurrentBtn) {
                    batchFraudCurrentBtn.disabled = false;
                    batchFraudCurrentBtn.style.opacity = '1';
                }
                if (toolbarBtn) {
                    toolbarBtn.disabled = false;
                    toolbarBtn.style.opacity = '1';
                }
                if (toolbarIcon) toolbarIcon.innerHTML = '🔄';
                if (toolbarText) toolbarText.textContent = 'إعادة فحص';
                if (inlineAmtBtn) inlineAmtBtn.innerHTML = '<span>🔄</span> Refresh للمبلغ';
                if (inlineRefBtn) inlineRefBtn.innerHTML = '<span>🔄</span> قراءة ثانية';
                this.renderBatchTabs();
            }
        },

        // Re-scan Current Document with AI
        async rescanCurrentItem(fraudCheck = false) {
            let idx = (typeof this.currentBatchIndex === 'number' && this.currentBatchIndex >= 0) ? this.currentBatchIndex : 0;
            return await this.rescanItemByIndex(idx, fraudCheck);
        },

        // -------------------------------------------------------------
        // Golden Unclear Auto-Refresh Engine (محرك التدقيق والريفريش التلقائي للإشعارات الذهبية غير الواضحة)
        // -------------------------------------------------------------
        triggerGoldenAutoRefresh() {
            if (!this.batchItems || this.batchItems.length === 0) {
                this.stopGoldenAutoRefresh();
                return;
            }

            // Don't interrupt if currently running a golden auto-refresh or background upload streaming
            if (this.isAutoRefreshingGolden || this.isStreamingInBackground) {
                return;
            }

            // Find candidates: cards that are Golden and have been retried < 2 times
            const candidates = [];
            this.batchItems.forEach((item, idx) => {
                const d = item.data || {};
                const isNF = !!(d.is_non_financial || d.doc_type === 'non_financial');
                const amt = parseFloat(d.amount) || 0;
                const isAmtZero = (amt <= 0);
                const refVal = (d.transaction_ref || d.cheque_number || '').trim();
                const valRes = this.validateReference(refVal, idx);
                const isDuplicate = !isNF && (!valRes.valid && valRes.isDuplicate);
                const tamperingScore = parseInt(d.tampering_score) || 0;
                const isSuspicious = !isDuplicate && !isNF && (Boolean(d.is_suspicious) || tamperingScore >= 35);
                const isGolden = !isDuplicate && !isSuspicious && (isNF || isAmtZero || Boolean(d.scan_error));
                const isRefMis = (!refVal || refVal === '---' || refVal.length < 7 || /^(null|none|n\/?a|غير\s*متوفر|لا\s*يوجد|-)$/i.test(refVal));
                const isMissingRefCyan = !isDuplicate && !isSuspicious && !isGolden && !isNF && !d._manualCropped && isRefMis;

                const attempts = item.autoRefreshAttempts || 0;
                const maxAttempts = (d.is_api_error || d.is_quota_exceeded || d.scan_error) ? 3 : (isMissingRefCyan ? 1 : 2);
                if ((isGolden && !item.isConfirmedGolden || isMissingRefCyan && !item.isConfirmedCropped) && attempts < maxAttempts && !item.isAutoRefreshing) {
                    candidates.push(idx);
                }
            });

            const bar = document.getElementById('ocr-golden-autorefresh-bar');
            const barText = document.getElementById('ocr-golden-autorefresh-text');

            if (candidates.length === 0) {
                if (bar) bar.style.display = 'none';
                return;
            }

            // Show indicator banner with pending count
            if (bar) {
                bar.style.display = 'flex';
                if (barText) {
                    barText.textContent = `جاري التدقيق والريفريش التلقائي لـ (${candidates.length}) إشعار باللون الذهبي للتأكد منها...`;
                }
            }

            // Schedule the first candidate after a 2.5-second cooldown
            if (this.goldenAutoRefreshTimer) {
                clearTimeout(this.goldenAutoRefreshTimer);
            }

            const nextIdx = candidates[0];
            this.goldenAutoRefreshTimer = setTimeout(async () => {
                await this.executeGoldenAutoRefresh(nextIdx);
            }, 2500);
        },

        async executeGoldenAutoRefresh(idx) {
            if (!this.batchItems || !this.batchItems[idx]) {
                this.isAutoRefreshingGolden = false;
                this.triggerGoldenAutoRefresh();
                return;
            }

            const item = this.batchItems[idx];
            this.isAutoRefreshingGolden = true;
            item.isAutoRefreshing = true;
            item.autoRefreshAttempts = (item.autoRefreshAttempts || 0) + 1;

            const barText = document.getElementById('ocr-golden-autorefresh-text');
            if (barText) {
                barText.textContent = `جاري التدقيق والريفريش التلقائي للإشعار رقم #${idx + 1}...`;
            }

            // Render so card shows spinning status
            this.renderBatchTabs();

            try {
                // Request OCR with retry_amount = true and is_refresh = true
                const extracted = await this.requestOCRData(item.base64, 0, item.autoRefreshAttempts, true, false);
                item.data = extracted;
                item.originalData = JSON.parse(JSON.stringify(extracted));

                const amt = parseFloat(extracted.amount) || 0;
                const refVal = (extracted.transaction_ref || extracted.cheque_number || '').trim();
                const valRes = this.validateReference(refVal, idx);
                const isDuplicate = !extracted.is_non_financial && (!valRes.valid && valRes.isDuplicate);
                const tamperingScore = parseInt(extracted.tampering_score) || 0;
                const isSuspicious = !isDuplicate && (Boolean(extracted.is_suspicious) || tamperingScore >= 35);
                const isGolden = !isDuplicate && !isSuspicious && (amt <= 0 || Boolean(extracted.scan_error) || Boolean(extracted.is_non_financial));
                const isCropped = !isDuplicate && !isSuspicious && !isGolden && (refVal.length < 7 || Boolean(extracted._manualCropped));

                if (this.currentBatchIndex === idx) {
                    this.lastExtractedData = extracted;
                    this.originalExtractedData = item.originalData;
                    this.showReviewModal(extracted);
                    this.updateReferenceValidationUI(extracted);
                }

                if (!isGolden) {
                    if (isDuplicate) {
                        this.showToast(`🚨 تم التدقيق التلقائي للمستند #${idx + 1}: رقم المعاملة مكرر مسجل مسبقاً!`, 'warning');
                    } else if (isCropped) {
                        item.isConfirmedCropped = true;
                        this.showToast(`✂️ تم التدقيق التلقائي للمستند #${idx + 1}: إشعار سليم ومار ولكن رقم العملية غير ظاهر في الصورة.`, 'info');
                    } else {
                        // Clean green!
                        this.showToast(`✅ تم التدقيق التلقائي بنجاح للإشعار #${idx + 1}: سليم ومكتمل بمبلغ ${Math.round(amt).toLocaleString('en-US')} SDG!`, 'success');
                        this.playSuccessSound();
                    }
                } else if (item.autoRefreshAttempts >= 2) {
                    item.isConfirmedGolden = true;
                }
            } catch (err) {
                console.warn(`[GoldenAutoRefresh] Error refreshing item #${idx + 1}:`, err);
            } finally {
                item.isAutoRefreshing = false;
                this.isAutoRefreshingGolden = false;
                this.renderBatchTabs();

                // Wait 2.5 seconds before processing the next candidate
                this.goldenAutoRefreshTimer = setTimeout(() => {
                    this.triggerGoldenAutoRefresh();
                }, 2500);
            }
        },

        stopGoldenAutoRefresh() {
            if (this.goldenAutoRefreshTimer) {
                clearTimeout(this.goldenAutoRefreshTimer);
                this.goldenAutoRefreshTimer = null;
            }
            this.isAutoRefreshingGolden = false;
            const bar = document.getElementById('ocr-golden-autorefresh-bar');
            if (bar) bar.style.display = 'none';
        },

        // Arabic Financial Number-to-Words Converter (التفقيط المالي باللغة العربية)
        tafqeet(amount, currency = 'جنيه سوداني') {
            const n = Math.round(parseFloat(amount) || 0);
            if (n <= 0) return `فقط صفر ${currency} لا غير`;

            const ones = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة', 'عشرة',
                'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];
            const tens = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];
            const hundreds = ['', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];

            const convertThreeDigits = (num) => {
                let str = '';
                const h = Math.floor(num / 100);
                const rem = num % 100;
                if (h > 0) {
                    str += hundreds[h];
                }
                if (rem > 0) {
                    if (str !== '') str += ' و';
                    if (rem < 20) {
                        str += ones[rem];
                    } else {
                        const t = Math.floor(rem / 10);
                        const o = rem % 10;
                        if (o > 0) {
                            str += ones[o] + ' و' + tens[t];
                        } else {
                            str += tens[t];
                        }
                    }
                }
                return str;
            };

            const scales = [
                { val: 1000000000000, single: 'تريليون', two: 'تريليونان', plural: 'تريليونات' },
                { val: 1000000000, single: 'مليار', two: 'ملياران', plural: 'مليارات' },
                { val: 1000000, single: 'مليون', two: 'مليونان', plural: 'ملايين' },
                { val: 1000, single: 'ألف', two: 'ألفان', plural: 'آلاف' }
            ];

            let remaining = n;
            let parts = [];

            for (const scale of scales) {
                if (remaining >= scale.val) {
                    const count = Math.floor(remaining / scale.val);
                    remaining = remaining % scale.val;
                    if (count === 1) {
                        parts.push(scale.single);
                    } else if (count === 2) {
                        parts.push(scale.two);
                    } else if (count >= 3 && count <= 10) {
                        parts.push(convertThreeDigits(count) + ' ' + scale.plural);
                    } else {
                        parts.push(convertThreeDigits(count) + ' ' + scale.single);
                    }
                }
            }

            if (remaining > 0) {
                parts.push(convertThreeDigits(remaining));
            }

            const text = parts.join(' و');
            return `فقط ${text} ${currency} لا غير`;
        },

        updateAmountTafqeet(amountVal) {
            const box = document.getElementById('ocr-field-amount-tafqeet');
            if (!box) return;
            const clean = parseFloat(String(amountVal).replace(/[^0-9.]/g, '')) || 0;
            box.textContent = this.tafqeet(clean);
        },

        handleReconciliationInput(input) {
            const raw = (input.value || '').replace(/[^0-9.]/g, '').trim();
            this.reconciliationTarget = parseFloat(raw) || 0;
            this.updateReconciliationStatus();
        },

        updateReconciliationStatus() {
            const statusEl = document.getElementById('ocr-reconcile-status');
            const targetInput = document.getElementById('ocr-reconcile-target-input');
            if (!statusEl) return;

            let currentTotal = 0;
            if (this.batchItems && this.batchItems.length > 0) {
                this.batchItems.forEach((it, i) => {
                    const isNF = !!(it.data.is_non_financial || it.data.doc_type === 'non_financial');
                    const a = parseFloat(it.data.amount) || 0;
                    const r = (it.data.transaction_ref || it.data.cheque_number || '').trim();
                    const v = this.validateReference(r, i);
                    const itFc = Boolean(it.fraudChecked || it.data?.fraud_checked);
                    const ts = itFc ? (parseInt(it.data.tampering_score) || 0) : 0;
                    const isSusp = itFc && (Boolean(it.data.is_suspicious) || ts >= 35);
                    if (!isNF && a > 0 && !v.isDuplicate && !isSusp) {
                        currentTotal += a;
                    }
                });
            } else if (this.lastExtractedData) {
                const d = this.lastExtractedData;
                const isNF = !!(d.is_non_financial || d.doc_type === 'non_financial');
                const a = parseFloat(d.amount) || 0;
                const r = (d.transaction_ref || d.cheque_number || '').trim();
                const v = this.validateReference(r, 0);
                const itFc = Boolean(d.fraud_checked);
                const ts = itFc ? (parseInt(d.tampering_score) || 0) : 0;
                const isSusp = itFc && (Boolean(d.is_suspicious) || ts >= 35);
                if (!isNF && a > 0 && !v.isDuplicate && !isSusp) currentTotal = a;
            }

            const target = this.reconciliationTarget || 0;
            if (target <= 0) {
                statusEl.innerHTML = `<span style="color:#94a3b8; font-size:0.72rem;">(أدخل الإجمالي للمطابقة)</span>`;
                if (targetInput) targetInput.style.borderColor = '#38bdf8';
                return;
            }

            const diff = Math.round(currentTotal - target);

            if (diff === 0) {
                statusEl.innerHTML = `
                    <span style="background:rgba(16,185,129,0.25); border:1.5px solid #10b981; color:#34d399; padding:2px 8px; border-radius:6px; font-weight:900; box-shadow:0 0 10px rgba(16,185,129,0.5); animation:pulseScale 1.5s infinite ease-in-out;">
                        ✅ متطابق 100% (الفارق: 0.00 SDG)
                    </span>
                `;
                if (targetInput) {
                    targetInput.style.borderColor = '#10b981';
                    targetInput.style.boxShadow = '0 0 10px rgba(16,185,129,0.5)';
                }
            } else if (diff < 0) {
                const remaining = Math.abs(diff);
                statusEl.innerHTML = `
                    <span style="background:rgba(239,68,68,0.2); border:1.2px solid #ef4444; color:#fca5a5; padding:2px 8px; border-radius:6px; font-weight:900;">
                        🔴 متبقي: ${remaining.toLocaleString('en-US')} SDG
                    </span>
                `;
                if (targetInput) {
                    targetInput.style.borderColor = '#ef4444';
                    targetInput.style.boxShadow = 'none';
                }
            } else {
                statusEl.innerHTML = `
                    <span style="background:rgba(245,158,11,0.2); border:1.2px solid #f59e0b; color:#fde047; padding:2px 8px; border-radius:6px; font-weight:900;">
                        ⚠️ زائد: ${diff.toLocaleString('en-US')} SDG
                    </span>
                `;
                if (targetInput) {
                    targetInput.style.borderColor = '#f59e0b';
                    targetInput.style.boxShadow = 'none';
                }
            }
        },

        toggleFocusMode() {
            this.setFocusMode(!this.isFocusMode);
        },

        setFocusMode(active) {
            this.isFocusMode = !!active;
            const colMid = document.getElementById('ocr-col-middle');
            const btnFocus = document.getElementById('btn-ocr-focus-mode');
            const btnAll = document.getElementById('btn-ocr-filter-all');
            const statusText = document.getElementById('ocr-focus-status-text');
            if (colMid) colMid.classList.toggle('ocr-focus-max', this.isFocusMode);

            if (this.isFocusMode) {
                if (btnFocus) {
                    btnFocus.style.background = 'linear-gradient(135deg, rgba(6,182,212,0.35), rgba(14,165,233,0.45))';
                    btnFocus.style.border = '1.2px solid #22d3ee';
                    btnFocus.style.color = '#67e8f9';
                    btnFocus.style.boxShadow = '0 0 10px rgba(6,182,212,0.4)';
                }
                if (btnAll) {
                    btnAll.style.background = 'rgba(255,255,255,0.08)';
                    btnAll.style.border = '1px solid rgba(255,255,255,0.2)';
                    btnAll.style.color = '#cbd5e1';
                }
                if (statusText) statusText.textContent = '⚡ وضع التركيز نشط';
            } else {
                if (btnFocus) {
                    btnFocus.style.background = 'rgba(255,255,255,0.08)';
                    btnFocus.style.border = '1px solid rgba(255,255,255,0.2)';
                    btnFocus.style.color = '#cbd5e1';
                    btnFocus.style.boxShadow = 'none';
                }
                if (btnAll) {
                    btnAll.style.background = 'rgba(56,189,248,0.25)';
                    btnAll.style.border = '1.2px solid #38bdf8';
                    btnAll.style.color = '#e0f2fe';
                }
                if (statusText) statusText.textContent = 'معروض الكل';
            }

            this.renderBatchTabs();
        },

        _toDisplayDMY(isoOrDmy) {
            const s = String(isoOrDmy || '').trim();
            const mIso = s.match(/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/);
            if (mIso) return `${mIso[3].padStart(2,'0')}/${mIso[2].padStart(2,'0')}/${mIso[1]}`;
            const mDmy = s.match(/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/);
            if (mDmy) return `${mDmy[1].padStart(2,'0')}/${mDmy[2].padStart(2,'0')}/${mDmy[3]}`;
            const n = new Date();
            return `${String(n.getDate()).padStart(2,'0')}/${String(n.getMonth()+1).padStart(2,'0')}/${n.getFullYear()}`;
        },
        _toIsoYMD(str) {
            const s = String(str || '').trim();
            const mDmy = s.match(/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/);
            if (mDmy) return `${mDmy[3]}-${mDmy[2].padStart(2,'0')}-${mDmy[1].padStart(2,'0')}`;
            const mIso = s.match(/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/);
            if (mIso) return `${mIso[1]}-${mIso[2].padStart(2,'0')}-${mIso[3].padStart(2,'0')}`;
            return new Date().toISOString().split('T')[0];
        },
        _updateDaysBadgeFromIso(isoDate) {
            const daysEl = document.getElementById('ocr-field-days-ago');
            if (!daysEl) return;
            const t0 = new Date(); t0.setHours(0,0,0,0);
            const td = new Date(String(isoDate) + 'T00:00:00');
            const dDiff = isNaN(td.getTime()) ? 0 : Math.round((t0 - td) / 86400000);
            daysEl.textContent = dDiff === 0 ? 'اليوم' : `${Math.abs(dDiff)} يوم`;
        },
        validateFiscalDate(dateStr) {
            if (!dateStr) return { valid: true, isOld: false, isClosed: false, isFuture: false, msg: '', daysDiff: 0 };
            
            const targetDate = new Date(dateStr);
            if (isNaN(targetDate.getTime())) return { valid: true, isOld: false, isClosed: false, isFuture: false, msg: '', daysDiff: 0 };

            const today = new Date();
            today.setHours(0, 0, 0, 0);
            targetDate.setHours(0, 0, 0, 0);

            const diffMs = today.getTime() - targetDate.getTime();
            const diffDays = Math.round(diffMs / (1000 * 60 * 60 * 24));

            // 1. Check Future Date
            if (diffDays < 0) {
                return {
                    valid: false,
                    isFuture: true,
                    isOld: false,
                    isClosed: false,
                    daysDiff: diffDays,
                    msg: `⚠️ تاريخ مستقبلي غير منطقي للإشعار (${Math.abs(diffDays)} يوم في المستقبل)`
                };
            }

            // 2. Check Closed Fiscal Periods
            const closedPeriods = window.DB_CLOSED_PERIODS || [];
            const dateFormatted = dateStr.substring(0, 10);
            for (const cp of closedPeriods) {
                if (cp.start_date && cp.end_date) {
                    if (dateFormatted >= cp.start_date && dateFormatted <= cp.end_date) {
                        return {
                            valid: false,
                            isClosed: true,
                            isOld: (diffDays > 30),
                            isFuture: false,
                            daysDiff: diffDays,
                            msg: `⛔ التاريخ يقع في فترة مالية مغلقة (${cp.start_date} إلى ${cp.end_date})!`
                        };
                    }
                }
            }

            // 3. Check Old Date (> 30 days)
            const maxDays = this.maxReceiptAgeDays || 30;
            if (diffDays > maxDays) {
                return {
                    valid: false,
                    isOld: true,
                    isClosed: false,
                    isFuture: false,
                    daysDiff: diffDays,
                    msg: `⚠️ تاريخ الإشعار قديم: مضى عليه ${diffDays} يوماً (أكثر من شهر)!`
                };
            }

            return { valid: true, isOld: false, isClosed: false, isFuture: false, msg: '', daysDiff: diffDays };
        },

        updateFiscalDateUI(dateStr) {
            const warningBox = document.getElementById('ocr-date-fiscal-warning');
            const iconEl = document.getElementById('ocr-date-fiscal-icon');
            const textEl = document.getElementById('ocr-date-fiscal-text');
            const dateInput = document.getElementById('ocr-field-date');
            if (!warningBox || !dateInput) return;

            const res = this.validateFiscalDate(dateStr);
            if (!res.valid) {
                warningBox.style.display = 'flex';
                if (iconEl) iconEl.textContent = res.isClosed ? '⛔' : (res.isFuture ? '🔮' : '⚠️');
                if (textEl) textEl.textContent = res.msg;

                if (res.isClosed || res.isFuture) {
                    warningBox.style.borderColor = '#ef4444';
                    warningBox.style.background = 'linear-gradient(135deg, rgba(239,68,68,0.25), rgba(15,23,42,0.95))';
                    dateInput.style.borderColor = '#ef4444';
                    dateInput.style.boxShadow = '0 0 12px rgba(239,68,68,0.5)';
                } else {
                    warningBox.style.borderColor = '#f59e0b';
                    warningBox.style.background = 'linear-gradient(135deg, rgba(245,158,11,0.2), rgba(15,23,42,0.95))';
                    dateInput.style.borderColor = '#f59e0b';
                    dateInput.style.boxShadow = '0 0 12px rgba(245,158,11,0.4)';
                }
            } else {
                warningBox.style.display = 'none';
                dateInput.style.borderColor = '#38bdf8';
                dateInput.style.boxShadow = '0 0 10px rgba(56,189,248,0.3)';
            }
        },

        handleDateInput(input) {
            this.syncCurrentItemFromForm();
            if (input) {
                this.updateFiscalDateUI(input.value);
            }
            this.renderBatchTabs();
        },

        setDateToToday() {
            const today = new Date().toISOString().split('T')[0];
            const dateInput = document.getElementById('ocr-field-date');
            if (dateInput) {
                dateInput.value = today;
                this.handleDateInput(dateInput);
                this.showToast('📅 تم ضبط تاريخ المستند لتاريخ اليوم', 'info');
            }
        },

        // ═════════════════════════════════════════════════════════════
        // Chronological Sequence Anomaly Detector for Transaction References
        // كاشف شذوذ وانعكاس التسلسل الزمني لأرقام العمليات المصرفية (كشف تزوير متقدم)
        // ═════════════════════════════════════════════════════════════
        getArabicDayName(dateStr) {
            if (!dateStr) return '';
            const m = dateStr.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
            if (!m) return '';
            const dt = new Date(parseInt(m[1], 10), parseInt(m[2], 10) - 1, parseInt(m[3], 10));
            const days = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
            return days[dt.getDay()] || '';
        },

        normalizeBankName(bankName, appName = '') {
            const s = `${bankName || ''} ${appName || ''}`.toLowerCase();
            if (s.includes('خرطوم') || s.includes('بنكك') || s.includes('bankak') || s.includes('bok')) return 'bok';
            if (s.includes('فيصل') || s.includes('فوري') || s.includes('fawry') || s.includes('fib')) return 'fib';
            if (s.includes('أمدرمان') || s.includes('امدرمان') || s.includes('أوكاش') || s.includes('اوكاش') || s.includes('ocash') || s.includes('onb')) return 'onb';
            if (s.includes('نيل') || s.includes('nile')) return 'nile';
            if (s.includes('بركة') || s.includes('baraka')) return 'baraka';
            if (s.includes('تضامن') || s.includes('tadamon')) return 'tadamon';
            return s.trim() || 'generic';
        },

        getBankDisplayName(bankKey, fallback = '') {
            switch (bankKey) {
                case 'bok': return 'بنك الخرطوم (بنكك)';
                case 'fib': return 'بنك فيصل الإسلامي (فوري)';
                case 'onb': return 'بنك أمدرمان الوطني (أوكاش)';
                case 'nile': return 'بنك النيل';
                case 'baraka': return 'بنك البركة';
                case 'tadamon': return 'بنك التضامن الإسلامي';
                default: return fallback || 'البنك';
            }
        },

        parseRefSequence(refStr) {
            if (!refStr) return null;
            const clean = refStr.toString().trim();
            const digits = clean.replace(/\D/g, '');
            if (digits.length < 3) return null;
            try {
                return {
                    raw: clean,
                    digits: digits,
                    val: BigInt(digits),
                    length: digits.length
                };
            } catch (e) {
                return null;
            }
        },

        parseDateToDays(dateStr) {
            if (!dateStr) return null;
            const m = dateStr.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
            if (!m) return null;
            return new Date(parseInt(m[1], 10), parseInt(m[2], 10) - 1, parseInt(m[3], 10)).getTime();
        },

        getSystemHistoricalTransactions() {
            if (this._cachedSystemTransactions && (Date.now() - (this._cachedSystemTransactionsTime || 0) < 10000)) {
                return this._cachedSystemTransactions;
            }

            const list = [];
            const seen = new Set();

            const addEntry = (date, ref, bankName, source) => {
                if (!date || !ref) return;
                const cleanRef = ref.toString().trim();
                const seq = this.parseRefSequence(cleanRef);
                const days = this.parseDateToDays(date);
                if (!seq || !days) return;

                const bankKey = this.normalizeBankName(bankName);
                const key = `${bankKey}|${date}|${seq.digits}`;
                if (seen.has(key)) return;
                seen.add(key);

                list.push({
                    date: date.substring(0, 10),
                    days: days,
                    ref: cleanRef,
                    seq: seq,
                    bankKey: bankKey,
                    bankName: bankName,
                    source: source || 'سند سابق بالنظام'
                });
            };

            // 1. From window.SERVER_RECEIPTS
            if (Array.isArray(window.SERVER_RECEIPTS)) {
                for (const r of window.SERVER_RECEIPTS) {
                    if (!r) continue;
                    const d = r.date || r.createdAt;
                    const b = r.mainAccount || r.toAccount || r.bankName || '';
                    if (r.mobileTransferNo) addEntry(d, r.mobileTransferNo, b, `سند قبض #${r.voucherNo || r.id || ''}`);
                    if (r.bankRef) addEntry(d, r.bankRef, b, `سند قبض #${r.voucherNo || r.id || ''}`);
                    if (Array.isArray(r.bankTransfers)) {
                        for (const bt of r.bankTransfers) {
                            if (bt.transferNo) addEntry(bt.date || d, bt.transferNo, bt.bankName || b, `سند قبض #${r.voucherNo || r.id || ''}`);
                        }
                    }
                    if (Array.isArray(r.items)) {
                        for (const it of r.items) {
                            if (it.transferNo) addEntry(it.date || d, it.transferNo, it.account || b, `سند قبض #${r.voucherNo || r.id || ''}`);
                        }
                    }
                }
            }

            // 2. From window.SERVER_PAYMENTS
            if (Array.isArray(window.SERVER_PAYMENTS)) {
                for (const p of window.SERVER_PAYMENTS) {
                    if (!p) continue;
                    const d = p.date || p.createdAt;
                    const b = p.mainAccount || p.fromAccount || p.bankName || '';
                    if (p.mobileTransferNo) addEntry(d, p.mobileTransferNo, b, `سند صرف #${p.voucherNo || p.id || ''}`);
                    if (p.bankRef) addEntry(d, p.bankRef, b, `سند صرف #${p.voucherNo || p.id || ''}`);
                    if (Array.isArray(p.bankTransfers)) {
                        for (const bt of p.bankTransfers) {
                            if (bt.transferNo) addEntry(bt.date || d, bt.transferNo, bt.bankName || b, `سند صرف #${p.voucherNo || p.id || ''}`);
                        }
                    }
                    if (Array.isArray(p.items)) {
                        for (const it of p.items) {
                            if (it.transferNo) addEntry(it.date || d, it.transferNo, it.account || b, `سند صرف #${p.voucherNo || p.id || ''}`);
                        }
                    }
                }
            }

            // 3. From localStorage
            try {
                const stores = ['erp_receipts_v1', 'erp_payments_v1', 'erp_single_receipts_v1', 'erp_single_payments_v1', 'erp_journal_vouchers_v1', 'erp_comprehensive_payments_v1'];
                for (const s of stores) {
                    const raw = localStorage.getItem(s);
                    if (!raw) continue;
                    const parsed = JSON.parse(raw);
                    const arr = Array.isArray(parsed) ? parsed : Object.values(parsed);
                    for (const item of arr) {
                        if (!item) continue;
                        const d = item.date || item.voucherDate || item.transferDate;
                        const b = item.bankName || item.bank || item.account || item.mainAccount || '';
                        if (item.mobileTransferNo) addEntry(d, item.mobileTransferNo, b, `سند #${item.voucherNo || item.id || ''}`);
                        if (item.bankRef) addEntry(d, item.bankRef, b, `سند #${item.voucherNo || item.id || ''}`);
                        if (Array.isArray(item.bankTransfers)) {
                            for (const bt of item.bankTransfers) {
                                if (bt.transferNo) addEntry(bt.date || d, bt.transferNo, bt.bankName || b, `سند #${item.voucherNo || item.id || ''}`);
                            }
                        }
                    }
                }
            } catch (e) {}

            this._cachedSystemTransactions = list;
            this._cachedSystemTransactionsTime = Date.now();
            return list;
        },

        validateTransactionSequence(ref, dateStr, bankName, appName = '', currentIndex = -1) {
            const cleanRef = (ref || '').toString().trim();
            const seqCurrent = this.parseRefSequence(cleanRef);
            const daysCurrent = this.parseDateToDays(dateStr);
            if (!seqCurrent || !daysCurrent) {
                return { hasAnomaly: false, message: '' };
            }

            const currentBankKey = this.normalizeBankName(bankName, appName);
            const currentDayName = this.getArabicDayName(dateStr);
            const bankDisplayName = this.getBankDisplayName(currentBankKey, bankName);

            // 1. Compare across other items in the batch
            if (this.batchItems && this.batchItems.length > 1) {
                for (let i = 0; i < this.batchItems.length; i++) {
                    if (i === currentIndex) continue;
                    const other = this.batchItems[i]?.data;
                    if (!other) continue;
                    const otherRef = (other.transaction_ref || other.cheque_number || '').toString().trim();
                    const seqOther = this.parseRefSequence(otherRef);
                    const daysOther = this.parseDateToDays(other.date);
                    if (!seqOther || !daysOther) continue;

                    const otherBankKey = this.normalizeBankName(other.bank_name, other.app_name);
                    if (currentBankKey !== otherBankKey) continue;

                    // Only compare if digit lengths are comparable (e.g. within 1 digit)
                    if (Math.abs(seqCurrent.length - seqOther.length) > 1) continue;

                    const otherDayName = this.getArabicDayName(other.date);

                    // Case A: Current item is dated LATER than other item, but current ref is SMALLER!
                    // (e.g. other is Thursday ref 5000, current is Saturday ref 3000)
                    if (daysOther < daysCurrent && seqOther.val > seqCurrent.val) {
                        return {
                            hasAnomaly: true,
                            isRegression: true,
                            earlierDate: other.date,
                            earlierDay: otherDayName,
                            earlierRef: otherRef,
                            laterDate: dateStr,
                            laterDay: currentDayName,
                            laterRef: cleanRef,
                            comparedBank: bankDisplayName,
                            comparedWith: `المستند رقم #${i + 1} بالدفعة`,
                            message: `⚠️ شذوذ تسلسل رقم العملية مع التاريخ (انعكاس تسلسلي مريب): إشعار يوم ${currentDayName || 'الحالي'} (${dateStr}) يحمل رقم العملية (${cleanRef}) وهو أصغر من إشعار يوم ${otherDayName || 'السابق'} (${other.date}) برقم (${otherRef}) لنفس البنك (${bankDisplayName})! في المعاملات المصرفية تتصاعد أرقام المعاملات زمنياً، وتراجع الرقم مؤشر صريح على تزوير التاريخ أو فبركة رقم الإشعار.`
                        };
                    }

                    // Case B: Current item is dated EARLIER than other item, but current ref is LARGER!
                    // (e.g. current is Thursday ref 8000, other is Saturday ref 5000)
                    if (daysCurrent < daysOther && seqCurrent.val > seqOther.val) {
                        return {
                            hasAnomaly: true,
                            isPrecession: true,
                            earlierDate: dateStr,
                            earlierDay: currentDayName,
                            earlierRef: cleanRef,
                            laterDate: other.date,
                            laterDay: otherDayName,
                            laterRef: otherRef,
                            comparedBank: bankDisplayName,
                            comparedWith: `المستند رقم #${i + 1} بالدفعة`,
                            message: `⚠️ شذوذ تسلسل رقم العملية مع التاريخ (انعكاس تسلسلي مريب): إشعار يوم ${currentDayName || 'الحالي'} (${dateStr}) يحمل رقم العملية (${cleanRef}) وهو أكبر من إشعار لاحق يوم ${otherDayName || 'التالي'} (${other.date}) برقم (${otherRef}) لنفس البنك (${bankDisplayName})!`
                        };
                    }
                }
            }

            // 2. Compare against system historical transactions
            const historical = this.getSystemHistoricalTransactions();
            for (const hist of historical) {
                if (hist.bankKey !== currentBankKey) continue;
                if (Math.abs(seqCurrent.length - hist.seq.length) > 1) continue;

                const histDayName = this.getArabicDayName(hist.date);

                // Case A: Current item is dated LATER than historical voucher, but current ref is SMALLER!
                if (hist.days < daysCurrent && hist.seq.val > seqCurrent.val) {
                    return {
                        hasAnomaly: true,
                        isRegression: true,
                        earlierDate: hist.date,
                        earlierDay: histDayName,
                        earlierRef: hist.ref,
                        laterDate: dateStr,
                        laterDay: currentDayName,
                        laterRef: cleanRef,
                        comparedBank: bankDisplayName,
                        comparedWith: hist.source || 'سند سابق بالنظام',
                        message: `⚠️ شذوذ تسلسل رقم العملية مع التاريخ: إشعار يوم ${currentDayName || 'الحالي'} (${dateStr}) برقم (${cleanRef}) أصغر من حركة سابقة مسجلة بالنظام في يوم ${histDayName || 'السابق'} (${hist.date}) برقم (${hist.ref}) لنفس البنك (${bankDisplayName})! (${hist.source})`
                    };
                }

                // Case B: Current item is dated EARLIER than historical voucher, but current ref is LARGER!
                if (daysCurrent < hist.days && seqCurrent.val > hist.seq.val) {
                    return {
                        hasAnomaly: true,
                        isPrecession: true,
                        earlierDate: dateStr,
                        earlierDay: currentDayName,
                        earlierRef: cleanRef,
                        laterDate: hist.date,
                        laterDay: histDayName,
                        laterRef: hist.ref,
                        comparedBank: bankDisplayName,
                        comparedWith: hist.source || 'سند سابق بالنظام',
                        message: `⚠️ شذوذ تسلسل رقم العملية مع التاريخ: إشعار يوم ${currentDayName || 'الحالي'} (${dateStr}) برقم (${cleanRef}) أكبر من حركة مسجلة لاحقاً بالنظام في يوم ${histDayName || 'التالي'} (${hist.date}) برقم (${hist.ref}) لنفس البنك (${bankDisplayName})! (${hist.source})`
                    };
                }
            }

            return { hasAnomaly: false, message: '' };
        },

        checkTransactionSequenceAnomalies(force = false) {
            if (!force) return;
            const items = this.batchItems;
            if (!items || items.length === 0) {
                if (this.lastExtractedData && this.lastExtractedData.fraud_checked) {
                    const d = this.lastExtractedData;
                    const r = (d.transaction_ref || d.cheque_number || '').trim();
                    const res = this.validateTransactionSequence(r, d.date, d.bank_name, d.app_name, 0);
                    d.sequence_anomaly = res;
                    if (res.hasAnomaly) {
                        d.is_suspicious = true;
                        d.tampering_score = Math.max(parseInt(d.tampering_score) || 0, 75);
                        if (!d.tampering_reasons || !d.tampering_reasons.includes('شذوذ تسلسل')) {
                            d.tampering_reasons = d.tampering_reasons ? `${d.tampering_reasons} | ${res.message}` : res.message;
                        }
                    }
                }
                return;
            }

            // Loop through all batch items that have been fraud-checked
            for (let i = 0; i < items.length; i++) {
                const item = items[i];
                if (!item || !item.data) continue;
                if (!item.fraudChecked && !item.data.fraud_checked) continue;
                const d = item.data;
                const r = (d.transaction_ref || d.cheque_number || '').trim();
                const res = this.validateTransactionSequence(r, d.date, d.bank_name, d.app_name, i);
                d.sequence_anomaly = res;

                if (res.hasAnomaly) {
                    d.is_suspicious = true;
                    d.tampering_score = Math.max(parseInt(d.tampering_score) || 0, 75);
                    if (!d.tampering_reasons || !d.tampering_reasons.includes('شذوذ تسلسل')) {
                        d.tampering_reasons = d.tampering_reasons ? `${d.tampering_reasons} | ${res.message}` : res.message;
                    }
                }
            }
        },

        updateReferenceSequenceUI(data) {
            const seqWarningBox = document.getElementById('ocr-sequence-warning-box');
            const seqWarningText = document.getElementById('ocr-sequence-warning-text');
            const refSequenceWarning = document.getElementById('ocr-ref-sequence-warning');
            const refSequenceText = document.getElementById('ocr-ref-sequence-text');
            const refNoInput = document.getElementById('ocr-field-ref-no');

            if (!data) return;
            const curItem = (this.batchItems && this.batchItems[this.currentBatchIndex]) ? this.batchItems[this.currentBatchIndex] : null;
            const hasFraudCheck = Boolean((curItem && curItem.fraudChecked) || data.fraud_checked);
            const anomaly = hasFraudCheck ? data.sequence_anomaly : null;

            if (anomaly && anomaly.hasAnomaly) {
                if (seqWarningBox) {
                    seqWarningBox.style.display = 'flex';
                    if (seqWarningText) seqWarningText.textContent = anomaly.message;
                }
                if (refSequenceWarning) {
                    refSequenceWarning.style.display = 'flex';
                    if (refSequenceText) {
                        const shortDesc = anomaly.isRegression
                            ? `⚠️ تراجع تسلسلي: إشعار ${anomaly.laterDay || ''} (${anomaly.laterRef}) أصغر من إشعار ${anomaly.earlierDay || ''} (${anomaly.earlierRef}) لنفس البنك!`
                            : `⚠️ شذوذ تسلسلي: إشعار ${anomaly.earlierDay || ''} (${anomaly.earlierRef}) أكبر من إشعار ${anomaly.laterDay || ''} (${anomaly.laterRef})!`;
                        refSequenceText.textContent = shortDesc;
                        refSequenceText.title = anomaly.message;
                    }
                }
                if (refNoInput) {
                    refNoInput.style.borderColor = '#d946ef';
                    refNoInput.style.backgroundColor = 'rgba(112, 26, 117, 0.25)';
                    refNoInput.style.boxShadow = '0 0 18px rgba(217, 70, 239, 0.7)';
                }
            } else {
                if (seqWarningBox) seqWarningBox.style.display = 'none';
                if (refSequenceWarning) refSequenceWarning.style.display = 'none';
                if (refNoInput && refNoInput.style.borderColor === 'rgb(217, 70, 239)') {
                    refNoInput.style.borderColor = '';
                    refNoInput.style.backgroundColor = '';
                    refNoInput.style.boxShadow = '';
                }
            }
        },

        // Render Batch Navigation Tabs / Pills
        setBatchSearch(q) {
            this.batchSearchQuery = (q || '').toString().trim().toLowerCase();
            this.renderBatchTabs();
        },

        setReviewFilter(mode) {
            this.batchReviewFilter = mode || 'all';
            const btns = {
                all: document.getElementById('btn-ocr-rev-all'),
                unreviewed: document.getElementById('btn-ocr-rev-pending'),
                reviewed: document.getElementById('btn-ocr-rev-done')
            };
            Object.entries(btns).forEach(([k, b]) => {
                if (!b) return;
                const active = (k === this.batchReviewFilter);
                b.style.boxShadow = active ? '0 0 8px rgba(250,204,21,0.55)' : 'none';
                b.style.opacity = active ? '1' : '0.68';
                b.style.borderWidth = active ? '1.5px' : '1px';
            });
            this.renderBatchTabs();
        },

        updateSmartAnalytics(displayItems) {
            const progEl = document.getElementById('ocr-analytics-progress');
            const statsEl = document.getElementById('ocr-analytics-stats');
            const anomEl = document.getElementById('ocr-analytics-anomaly');
            if (!progEl && !statsEl && !anomEl) return;

            const total = displayItems.length;
            let revCount = 0, revSum = 0, finCount = 0, finSum = 0, maxAmt = 0;
            const amtFreq = new Map();
            const validAmts = [];
            displayItems.forEach(it => {
                const a = parseFloat(it?.data?.amount) || 0;
                const nf = !!(it?.data?.is_non_financial || it?.data?.doc_type === 'non_financial');
                if (it.reviewed || it?.data?._reviewed) { revCount++; if (!nf) revSum += a; }
                if (!nf && a > 0) {
                    finCount++; finSum += a; validAmts.push(a);
                    if (a > maxAmt) maxAmt = a;
                    const k = Math.round(a);
                    amtFreq.set(k, (amtFreq.get(k) || 0) + 1);
                }
            });
            const avgAmt = finCount > 0 ? Math.round(finSum / finCount) : 0;
            const sameAmtClusters = [...amtFreq.values()].filter(v => v >= 2).length;
            const outlierCount = (finCount >= 3 && avgAmt > 0) ? validAmts.filter(a => a >= avgAmt * 2.5).length : 0;

            if (progEl) progEl.textContent = `✓ مراجعة: ${revCount}/${total} (${Math.round(revSum).toLocaleString('en-US')})`;
            if (statsEl) statsEl.textContent = `المتوسط: ${avgAmt.toLocaleString('en-US')} | الأعلى: ${Math.round(maxAmt).toLocaleString('en-US')}`;
            if (anomEl) {
                const alerts = [];
                if (sameAmtClusters > 0) alerts.push(`مبالغ متطابقة (${sameAmtClusters})`);
                if (outlierCount > 0) alerts.push(`مبالغ شاذة (${outlierCount})`);
                if (alerts.length > 0) {
                    anomEl.textContent = `⚠️ رصد: ${alerts.join(' • ')}`;
                    anomEl.style.color = '#fbbf24';
                } else {
                    anomEl.textContent = '🛡️ لا توجد انحرافات';
                    anomEl.style.color = '#34d399';
                }
            }
        },

        renderBatchTabs() {
            const container = document.getElementById('ocr-batch-container');
            const tabsList = document.getElementById('ocr-batch-tabs');
            const counterBadge = document.getElementById('ocr-batch-counter-badge');
            const sumBadge = document.getElementById('ocr-batch-sum-badge');
            const deleteBtn = document.getElementById('btn-delete-current-ocr-item');
            const applySingleBtn = document.getElementById('btn-apply-single-financial-ocr');
            const applyBtn = document.getElementById('btn-apply-financial-ocr');
            const applyText = document.getElementById('btn-apply-text');
            const indexBadge = document.getElementById('ocr-current-doc-index-badge');

            // Calculate total sum of all items (exclude non-financial images)
            let totalAmount = 0;
            if (this.batchItems && this.batchItems.length > 0) {
                this.batchItems.forEach(it => {
                    const isNonFin = !!(it.data.is_non_financial || it.data.doc_type === 'non_financial');
                    if (!isNonFin) {
                        totalAmount += (parseFloat(it.data.amount) || 0);
                    }
                });
            } else if (this.lastExtractedData) {
                const isNonFin = !!(this.lastExtractedData.is_non_financial || this.lastExtractedData.doc_type === 'non_financial');
                if (!isNonFin) {
                    totalAmount = parseFloat(this.lastExtractedData.amount) || 0;
                }
            }

            if (sumBadge) sumBadge.textContent = `${Math.round(totalAmount).toLocaleString('en-US')} SDG`;

            let itemsCount = (this.batchItems && this.batchItems.length > 0) ? this.batchItems.length : 1;

            if (indexBadge) {
                indexBadge.textContent = `${this.currentBatchIndex + 1} / ${itemsCount}`;
            }

            const singleActionsBar = document.getElementById('ocr-single-actions-bar');
            if (container) container.style.display = 'flex';
            if (deleteBtn) deleteBtn.style.display = 'none';
            if (applySingleBtn) applySingleBtn.style.display = 'flex';
            if (singleActionsBar) singleActionsBar.style.display = 'none';

            // Compute total clean documents in current batch
            let cleanCount = 0;
            if (this.batchItems && this.batchItems.length > 0) {
                this.batchItems.forEach((it, i) => {
                    const d = it.data;
                    const isNF = !!(d.is_non_financial || d.doc_type === 'non_financial');
                    const a = parseFloat(d.amount) || 0;
                    const r = (d.transaction_ref || d.cheque_number || '').trim();
                    const v = this.validateReference(r, i);
                    const itFc = Boolean(it.fraudChecked || d.fraud_checked);
                    const ts = itFc ? (parseInt(d.tampering_score) || 0) : 0;
                    const isSusp = itFc && (Boolean(d.is_suspicious) || ts >= 35);
                    if (!isNF && a > 0 && !v.isDuplicate && !isSusp) {
                        cleanCount++;
                    }
                });
            } else if (this.lastExtractedData) {
                const d = this.lastExtractedData;
                const isNF = !!(d.is_non_financial || d.doc_type === 'non_financial');
                const a = parseFloat(d.amount) || 0;
                const r = (d.transaction_ref || d.cheque_number || '').trim();
                const v = this.validateReference(r, 0);
                const itFc = Boolean(d.fraud_checked);
                const ts = itFc ? (parseInt(d.tampering_score) || 0) : 0;
                const isSusp = itFc && (Boolean(d.is_suspicious) || ts >= 35);
                if (!isNF && a > 0 && !v.isDuplicate && !isSusp) cleanCount = 1;
            }

            // -------------------------------------------------------------
            // Accounting Lock Enforcement (صمام الأمان المحاسبي لمنع الاعتماد الناقص)
            // -------------------------------------------------------------
            if (this.isStreamingInBackground) {
                if (counterBadge) {
                    counterBadge.innerHTML = `<span>⏳ إجمالي السند (${itemsCount} من ${this.totalFilesCount || itemsCount} سند):</span>`;
                }
                if (applyBtn) {
                    applyBtn.disabled = true;
                    applyBtn.style.background = 'linear-gradient(135deg, #334155, #1e293b)';
                    applyBtn.style.border = '1.5px solid #64748b';
                    applyBtn.style.boxShadow = 'none';
                    applyBtn.style.cursor = 'not-allowed';
                    applyBtn.style.opacity = '0.92';
                }
                if (applySingleBtn) {
                    applySingleBtn.disabled = true;
                    applySingleBtn.style.cursor = 'not-allowed';
                    applySingleBtn.style.opacity = '0.5';
                }
                if (applyText) {
                    applyText.innerHTML = `⏳ فحص (${itemsCount}/${this.totalFilesCount || itemsCount})`;
                }
            } else {
                if (counterBadge) {
                    counterBadge.textContent = `إجمالي (${itemsCount} سند):`;
                }
                if (cleanCount === 0) {
                    // All documents are unapproved, unclear/zero, or duplicate -> Block approval button completely!
                    if (applyBtn) {
                        applyBtn.disabled = true;
                        applyBtn.style.cursor = 'not-allowed';
                        applyBtn.style.opacity = '0.85';
                        applyBtn.style.border = '1.5px solid #d97706';
                        applyBtn.style.background = 'linear-gradient(135deg, #78350f, #451a03)';
                        applyBtn.style.boxShadow = 'none';
                    }
                    if (applyText) {
                        applyText.textContent = 'محظور';
                    }
                } else {
                    if (applyBtn) {
                        applyBtn.disabled = false;
                        applyBtn.style.cursor = 'pointer';
                        applyBtn.style.opacity = '1';
                        applyBtn.style.border = 'none';
                        applyBtn.style.background = 'linear-gradient(135deg, #10b981, #059669)';
                        applyBtn.style.boxShadow = '0 4px 18px rgba(16,185,129,0.4)';
                    }
                    if (applyText) {
                        applyText.textContent = (cleanCount > 0 && itemsCount > 1) ? `حفظ الكل (${cleanCount})` : 'حفظ الكل';
                    }
                }
            }

            const displayItems = (this.batchItems && this.batchItems.length > 0)
                ? this.batchItems
                : (this.lastExtractedData ? [{ base64: this.currentImageBase64, data: this.lastExtractedData }] : []);

            let totalCount = displayItems.length;
            let issueCount = 0;
            displayItems.forEach((item, idx) => {
                const isNonFin = !!(item.data.is_non_financial || item.data.doc_type === 'non_financial');
                const a = (parseFloat(item.data.amount) || 0);
                const r = (item.data.transaction_ref || item.data.cheque_number || '').trim();
                const v = this.validateReference(r, idx);
                const isDup = !isNonFin && (!v.valid && v.isDuplicate);
                const hasFc = Boolean(item.fraudChecked || item.data?.fraud_checked);
                const ts = hasFc ? (parseInt(item.data.tampering_score) || 0) : 0;
                const isSusp = !isDup && !isNonFin && hasFc && (Boolean(item.data.is_suspicious) || ts >= 35);
                const isGold = !isDup && !isSusp && (isNonFin || a <= 0 || Boolean(item.data.scan_error));
                const isRefMis = (!r || r === '---' || r.length < 7 || /^(null|none|n\/?a|غير\s*متوفر|لا\s*يوجد|-)$/i.test(r));
                const isCrp = !isDup && !isSusp && !isGold && (isRefMis || Boolean(item.data._manualCropped));
                if (isDup || isSusp || isGold || isCrp) issueCount++;
            });

            const countAllPills = document.getElementById('ocr-count-all-pills');
            if (countAllPills) countAllPills.textContent = totalCount;

            const countIssuesPills = document.getElementById('ocr-count-issues-pills');
            if (countIssuesPills) countIssuesPills.textContent = issueCount;

            // Auto-switch selection in Focus Mode if the currently selected card is clean
            if (this.isFocusMode && issueCount > 0) {
                const cur = displayItems[this.currentBatchIndex];
                if (cur) {
                    const curNonFin = !!(cur.data.is_non_financial || cur.data.doc_type === 'non_financial');
                    const curAmt = (parseFloat(cur.data.amount) || 0);
                    const curRef = (cur.data.transaction_ref || cur.data.cheque_number || '').trim();
                    const curVal = this.validateReference(curRef, this.currentBatchIndex);
                    const curDup = !curNonFin && (!curVal.valid && curVal.isDuplicate);
                    const curHasFc = Boolean(cur.fraudChecked || cur.data?.fraud_checked);
                    const curTs = curHasFc ? (parseInt(cur.data.tampering_score) || 0) : 0;
                    const curSusp = !curDup && !curNonFin && curHasFc && (Boolean(cur.data.is_suspicious) || curTs >= 35);
                    const curGold = !curDup && !curSusp && (curNonFin || curAmt <= 0 || Boolean(cur.data.scan_error));
                    const curRefMis = (!curRef || curRef === '---' || curRef.length < 7 || /^(null|none|n\/?a|غير\s*متوفر|لا\s*يوجد|-)$/i.test(curRef));
                    const curCrp = !curDup && !curSusp && !curGold && (curRefMis || Boolean(cur.data._manualCropped));
                    const curIsClean = !curDup && !curSusp && !curGold && !curCrp;
                    if (curIsClean) {
                        const firstIssueIdx = displayItems.findIndex((it, i) => {
                            const nF = !!(it.data.is_non_financial || it.data.doc_type === 'non_financial');
                            const a = (parseFloat(it.data.amount) || 0);
                            const r = (it.data.transaction_ref || it.data.cheque_number || '').trim();
                            const v = this.validateReference(r, i);
                            const d = !nF && (!v.valid && v.isDuplicate);
                            const itHasFc = Boolean(it.fraudChecked || it.data?.fraud_checked);
                            const t = itHasFc ? (parseInt(it.data.tampering_score) || 0) : 0;
                            const s = !d && !nF && itHasFc && (Boolean(it.data.is_suspicious) || t >= 35);
                            const g = !d && !s && (nF || a <= 0 || Boolean(it.data.scan_error));
                            const rm = (!r || r === '---' || r.length < 7 || /^(null|none|n\/?a|غير\s*متوفر|لا\s*يوجد|-)$/i.test(r));
                            const c = !d && !s && !g && (rm || Boolean(it.data._manualCropped));
                            return (d || s || g || c);
                        });
                        if (firstIssueIdx !== -1 && firstIssueIdx !== this.currentBatchIndex) {
                            this.currentBatchIndex = firstIssueIdx;
                            this.selectBatchItem(firstIssueIdx);
                            return;
                        }
                    }
                }
            }

            this.updateSmartAnalytics(displayItems);

            if (tabsList) {
                tabsList.innerHTML = '';
                const q = (this.batchSearchQuery || '').trim();
                const rFilter = this.batchReviewFilter || 'all';

                displayItems.forEach((item, idx) => {
                    const isRevItem = Boolean(item.reviewed || item.data?._reviewed);
                    if (rFilter === 'reviewed' && !isRevItem) return;
                    if (rFilter === 'unreviewed' && isRevItem) return;
                    if (q) {
                        const hay = `#${idx + 1} ${Math.round(parseFloat(item.data.amount) || 0)} ${(item.data.transaction_ref || item.data.cheque_number || '')} ${(item.data.bank_name || '')} ${(item.data.date || '')}`.toLowerCase();
                        if (!hay.includes(q)) return;
                    }
                    if (!item.data.bank_name || item.data.bank_name === 'غير محدد' || item.data.bank_name === 'غير متوفر') {
                        const ap = String(item.data.app_name || '');
                        item.data.bank_name = ap.includes('مصرفك') ? 'مصرف المزارع التجاري' : (ap.includes('فوري') ? 'بنك فيصل الإسلامي' : (ap.includes('أوكاش') || ap.includes('اوكاش') ? 'بنك أمدرمان الوطني' : (ap.includes('ساهل') ? 'بنك النيل' : 'بنك الخرطوم')));
                    }
                    const isSelected = (idx === this.currentBatchIndex);
                    const isCheque = (item.data.doc_type === 'cheque');
                    const amt = (parseFloat(item.data.amount) || 0);
                    const isAmtZero = (amt <= 0);
                    const isNonFinancial = !!(item.data.is_non_financial || item.data.doc_type === 'non_financial');

                    const refVal = (item.data.transaction_ref || item.data.cheque_number || '').trim();
                    const valRes = this.validateReference(refVal, idx);

                    // 1. Classification into distinct functional tiers:
                    const isDuplicate = !isNonFinancial && (!valRes.valid && valRes.isDuplicate);
                    const hasFraudCheck = Boolean(item.fraudChecked || item.data?.fraud_checked);
                    const tamperingScore = hasFraudCheck ? (parseInt(item.data.tampering_score) || 0) : 0;
                    const isSuspicious = !isDuplicate && !isNonFinancial && hasFraudCheck && (Boolean(item.data.is_suspicious) || tamperingScore >= 35);
                    const isGolden = !isDuplicate && !isSuspicious && (isNonFinancial || isAmtZero || Boolean(item.data.scan_error));
                    const isRefMissing = (!refVal || refVal === '---' || refVal.length < 7 || /^(null|none|n\/?a|غير\s*متوفر|لا\s*يوجد|-)$/i.test(refVal));
                    const isCroppedOrMissingRef = !isDuplicate && !isSuspicious && !isGolden && (isRefMissing || Boolean(item.data._manualCropped));
                    const isMovementDetails = !isDuplicate && !isSuspicious && !isGolden && !isCroppedOrMissingRef && Boolean(item.data.is_movement_details);
                    const isPaperReceipt = !isDuplicate && !isSuspicious && !isGolden && !isCroppedOrMissingRef && !isMovementDetails && Boolean(item.data.is_paper_receipt);
                    const isPaperTilted = isPaperReceipt && Boolean(item.data.is_paper_tilted);
                    const isClean = !isDuplicate && !isSuspicious && !isGolden && !isCroppedOrMissingRef;

                    // Status Indicator: Square hazard lamp / purple suspicion badge / golden warning button / cropped button / clean checkmark badge
                    // وضع علامة صح على العلامة الملونة وإنزالها إلى تحت قليلاً
                    let statusSquareBtnHtml = '';
                    if (isDuplicate) {
                        // Square Hazard Light Button (مربع لمبة الخطر المضيئة - بدون أي كلمة "مكرر")
                        statusSquareBtnHtml = `
                            <button type="button" 
                                    onclick="event.stopPropagation(); FinancialOCR.showDuplicateAlert(${idx})" 
                                    style="width:22px; height:22px; min-width:22px; border-radius:5px; 
                                           background:linear-gradient(135deg, #ef4444, #991b1b); 
                                           border:1.2px solid #fca5a5; 
                                           color:#ffffff; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; 
                                           font-size:0.90rem; padding:0; line-height:1; margin-top:2px; 
                                           box-shadow:0 0 10px rgba(239,68,68,0.95); animation:ocrEmergencyGlow 0.8s infinite alternate;" 
                                    title="⚠️ تنبيه خطر: رقم المعاملة موجود مسبقاً! انقر لعرض التفاصيل">
                                🚨
                            </button>
                        `;
                    } else if (isSuspicious) {
                        // Square Suspicion / Forgery Button (مربع اشتباه التزوير البنفسجي الفاقع مع نسبة الاشتباه)
                        statusSquareBtnHtml = `
                            <button type="button" 
                                    onclick="event.stopPropagation(); FinancialOCR.showSuspicionAlert(${idx})" 
                                    style="width:26px; height:22px; min-width:26px; border-radius:5px; 
                                           background:linear-gradient(135deg, #a855f7, #6b21a8); 
                                           border:1.2px solid #d8b4fe; 
                                           color:#ffffff; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; 
                                           font-size:0.68rem; font-weight:900; font-family:'Bahnschrift','Segoe UI','Tajawal',sans-serif; padding:0; line-height:1; margin-top:2px; 
                                           box-shadow:0 0 10px rgba(168,85,247,0.95); animation:ocrWarningPulse 1.2s infinite alternate;" 
                                    title="🕵️‍♂️ اشتباه تزوير بنسبة (${tamperingScore}%): انقر لدراسة الفحص الجنائي">
                                ${tamperingScore}%
                            </button>
                        `;
                    } else if (isGolden) {
                        const isApiIssue = Boolean(item.data?.is_api_error || item.data?.is_quota_exceeded || item.data?.scan_error);
                        if (isApiIssue) {
                            // Square Blue Retry Button for API/Rate Limit Issues
                            statusSquareBtnHtml = `
                                <button type="button" 
                                        onclick="event.stopPropagation(); FinancialOCR.rescanItemByIndex(${idx}, false)" 
                                        style="width:22px; height:22px; min-width:22px; border-radius:5px; 
                                               background:linear-gradient(135deg, #0284c7, #0369a1); 
                                               border:1.2px solid #7dd3fc; 
                                               color:#ffffff; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; 
                                               font-size:0.80rem; padding:0; line-height:1; margin-top:2px; 
                                               box-shadow:0 0 8px rgba(2,132,199,0.85);" 
                                        title="⚡ تعذر فحص المستند مؤقتاً بسبب ضغط الطلبات (Rate Limit). انقر هنا لإعادة الفحص فوراً">
                                    🔄
                                </button>
                            `;
                        } else {
                            // Square Golden Warning Button (مربع التنبيه الذهبي للمستندات غير المعتمدة أو غير الواضحة أو صور السيارات)
                            statusSquareBtnHtml = `
                                <button type="button" 
                                        onclick="event.stopPropagation(); FinancialOCR.showUnclearAlert(${idx})" 
                                        style="width:22px; height:22px; min-width:22px; border-radius:5px; 
                                               background:linear-gradient(135deg, #f59e0b, #b45309); 
                                               border:1.2px solid #fde68a; 
                                               color:#ffffff; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; 
                                               font-size:0.85rem; padding:0; line-height:1; margin-top:2px; 
                                               box-shadow:0 0 8px rgba(245,158,11,0.85); animation:ocrWarningPulse 1.1s infinite alternate;" 
                                               title="⚠️ تنبيه 🚫: مستند غير معتمد في النماذج أو غير واضح أو صورة سيارة (محظور من الاعتماد نهائياً)">
                                    ⚠️
                                </button>
                            `;
                        }
                    } else if (isCroppedOrMissingRef) {
                        // فصل الحالتين: ✂️ صورة مقطوعة فعلاً (حكم الذكاء الاصطناعي) / 🔢 صورة سليمة لكن رقم العملية غير ظاهر
                        const isTrulyCropped = Boolean(item.data.is_cropped);
                        statusSquareBtnHtml = `
                            <button type="button" 
                                    onclick="event.stopPropagation(); FinancialOCR.showCroppedAlert(${idx})" 
                                    style="width:22px; height:22px; min-width:22px; border-radius:5px; 
                                           background:linear-gradient(135deg, #06b6d4, #0891b2); 
                                           border:1.2px solid #67e8f9; 
                                           color:#ffffff; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; 
                                           font-size:0.85rem; padding:0; line-height:1; margin-top:2px; 
                                           box-shadow:0 0 8px rgba(6,182,212,0.85); animation:ocrWarningPulse 1.3s infinite alternate;" 
                                    title="${isTrulyCropped ? '✂️ الصورة مقطوعة في التصوير — انقر للتفاصيل' : '🔢 الصورة سليمة لكن رقم العملية غير ظاهر — أدخله يدوياً أو انقر للتفاصيل'}">
                                ${isTrulyCropped ? '✂️' : '🔢'}
                            </button>
                        `;
                    } else {
                        // Clean Document Square Badge (سليم ومكتمل 100% مار طوالي - علامة صح بيضاء واضحة جداً ومنزلة قليلاً)
                        statusSquareBtnHtml = `
                            <span style="width:22px; height:22px; min-width:22px; border-radius:5px; 
                                         background:linear-gradient(135deg, #10b981, #059669); border:1.2px solid #6ee7b7; 
                                         color:#ffffff; display:inline-flex; align-items:center; justify-content:center; 
                                         font-size:0.95rem; font-weight:900; line-height:1; margin-top:2px; 
                                         box-shadow:0 0 6px rgba(16,185,129,0.5);" 
                                  title="✓ مستند سليم ومكتمل 100% (مار طوالي)">
                                ✓
                            </span>
                        `;
                    }

                    // أيقونات مصغرة جداً (16px) لتوفير أقصى مساحة للمبلغ
                    const isCardAutoRefreshing = Boolean(item.isAutoRefreshing);
                    const refreshBtnHtml = `
                        <button type="button" onclick="event.stopPropagation(); FinancialOCR.rescanItemByIndex(${idx}, false)" id="card-refresh-btn-${idx}"
                                style="width:16px; height:16px; min-width:16px; padding:0; border-radius:4px; background:rgba(56,189,248,0.2); border:1px solid rgba(56,189,248,0.45); color:#7dd3fc; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; font-size:0.58rem; line-height:1;"
                                title="🔄 إعادة قراءة المستند">
                            <span style="${isCardAutoRefreshing ? 'display:inline-block; animation:ocrSpinRing 1s linear infinite;' : ''}">🔄</span>
                        </button>
                    `;
                    const deleteBtnHtml = (itemsCount > 1) ? `
                        <button type="button" onclick="event.stopPropagation(); FinancialOCR.deleteItemByIndex(${idx})"
                                style="width:16px; height:16px; min-width:16px; border-radius:4px; background:rgba(239,68,68,0.22); border:1px solid rgba(239,68,68,0.48); color:#fca5a5; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; font-size:0.58rem; font-weight:900; padding:0; line-height:1;"
                                title="استبعاد المستند">✕</button>
                    ` : '';

                    // Distinct Functional Color Themes for Cards:
                    // 1. Duplicate: Deep Crimson Red
                    // 2. Suspicious: Electric Violet / Royal Purple
                    // 3. Golden Warning: Amber Golden Theme (غير معتمد في النماذج / صورة سيارة / غير واضح / صفر)
                    // 4. Cropped / Missing Ref: Electric Cyan / Turquoise (مقطوع في التصوير أو ناقص رقم العملية)
                    // 5. Clean: Emerald Green (سليم مار طوالي)
                    let cardBg = '';
                    let cardBorderColor = '';
                    let baseShadow = '';
                    let statusStripeColor = '#10b981';

                    if (isDuplicate) {
                        cardBg = 'linear-gradient(135deg, rgba(185,28,28,0.55), rgba(127,29,29,0.72))';
                        cardBorderColor = '#fda4af';
                        statusStripeColor = '#ef4444';
                        baseShadow = '0 2px 8px rgba(0,0,0,0.45), inset 0 0 0 1px rgba(255,228,230,0.22)';
                    } else if (isSuspicious) {
                        cardBg = 'linear-gradient(135deg, rgba(88,28,135,0.75), rgba(59,7,100,0.88))';
                        cardBorderColor = '#e9d5ff';
                        statusStripeColor = '#a855f7';
                        baseShadow = '0 2px 8px rgba(0,0,0,0.45)';
                    } else if (isGolden) {
                        cardBg = 'linear-gradient(135deg, rgba(180,83,9,0.58), rgba(120,53,15,0.78))';
                        cardBorderColor = '#fde68a';
                        statusStripeColor = '#f59e0b';
                        baseShadow = '0 2px 8px rgba(0,0,0,0.45)';
                    } else if (isCroppedOrMissingRef) {
                        cardBg = 'linear-gradient(135deg, rgba(8,145,178,0.65), rgba(14,116,144,0.82))';
                        cardBorderColor = '#a5f3fc';
                        statusStripeColor = '#06b6d4';
                        baseShadow = '0 2px 8px rgba(0,0,0,0.45)';
                    } else if (isMovementDetails) {
                        cardBg = 'linear-gradient(135deg, rgba(190,24,93,0.72), rgba(131,24,67,0.88))';
                        cardBorderColor = '#f9a8d4';
                        statusStripeColor = '#ec4899';
                        baseShadow = '0 2px 8px rgba(190,24,93,0.45)';
                    } else if (isPaperTilted) {
                        cardBg = 'linear-gradient(135deg, rgba(154,52,18,0.88), rgba(124,45,18,0.96))';
                        cardBorderColor = '#fdba74';
                        statusStripeColor = '#ea580c';
                        baseShadow = '0 2px 8px rgba(154,52,18,0.55)';
                    } else if (isPaperReceipt) {
                        cardBg = 'linear-gradient(135deg, rgba(234,88,12,0.52), rgba(249,115,22,0.62))';
                        cardBorderColor = '#fed7aa';
                        statusStripeColor = '#fb923c';
                        baseShadow = '0 2px 8px rgba(234,88,12,0.40)';
                    } else {
                        cardBg = 'linear-gradient(135deg, rgba(6,78,59,0.58), rgba(4,120,87,0.48))';
                        cardBorderColor = '#6ee7b7';
                        statusStripeColor = '#10b981';
                        baseShadow = '0 2px 8px rgba(0,0,0,0.38)';
                    }

                    // Visual Optics Reviewed State (تمييز بصري عالي التباين للبطاقة التي تمت مراجعتها: أسود أوبسيديان + خط أصفر ذهبي + شريط حالة جانبي)
                    const isReviewed = Boolean(item.reviewed || item.data?._reviewed);
                    if (isReviewed) {
                        cardBg = 'linear-gradient(135deg, #02040a 0%, #0b1120 65%, #111827 100%)';
                        cardBorderColor = '#facc15';
                        baseShadow = '0 2px 10px rgba(0,0,0,0.85), inset 0 0 10px rgba(250,204,21,0.14)';
                    }

                    // Highlight Active/Selected Card: خطين أزرق وفي منتصفهما خط أصفر مشع/مضيء لتمييز فائق واستثنائي
                    let cardOutline = '';
                    let cardShadow = baseShadow;
                    if (isSelected) {
                        cardBorderColor = '#ffffff';
                        cardOutline = 'outline: 2.2px solid #ffffff; outline-offset: 0px; z-index: 6;';
                        cardShadow = `inset 0 0 0 1.4px #ffffff, 0 0 0 2px #ffffff, 0 0 18px rgba(255,255,255,0.95)`;
                    }

                    const card = document.createElement('div');
                    card.style.cssText = `
                        background: ${cardBg};
                        border: ${isSelected ? '3.5px' : '1.6px'} solid ${cardBorderColor};
                        ${isReviewed && !isSelected ? `border-right: 4px solid ${statusStripeColor};` : ''}
                        ${cardOutline}
                        border-radius: 7px;
                        padding: 2px 5px;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        height: 38px;
                        min-height: 36px;
                        max-height: 40px;
                        box-sizing: border-box;
                        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease, background 0.15s ease;
                        position: relative;
                        box-shadow: ${cardShadow};
                    `;

                    const cardDays = (() => {
                        const ds = item.data.date;
                        if (!ds) return 0;
                        const t0 = new Date(); t0.setHours(0,0,0,0);
                        const td = new Date(ds + 'T00:00:00');
                        return isNaN(td.getTime()) ? 0 : Math.round((t0 - td) / 86400000);
                    })();
                    const daysLbl = cardDays === 0 ? 'اليوم' : (cardDays > 0 ? `منذ ${cardDays} يوم` : `مستقبلي`);
                    const dateTag = item.data.date ? ` (${item.data.date})` : '';
                    let hoverStatusText = '✓ سليم ومكتمل';
                    if (isDuplicate) {
                        if (valRes.duplicateType === 'batch' || valRes.duplicateType === 'image_hash') {
                            const othIt = (typeof valRes.otherIndex === 'number' && this.batchItems) ? this.batchItems[valRes.otherIndex] : null;
                            const othDt = othIt?.data?.date ? ` — بتاريخ ${othIt.data.date}` : '';
                            hoverStatusText = `🚨 مكرر مع مستند #${(valRes.otherIndex ?? 0) + 1} في هذه الدفعة${othDt}`;
                        } else if (valRes.duplicateInfo) {
                            const di = valRes.duplicateInfo;
                            const dp = [`في ${di.source || di.source_label || 'النظام'} رقم (${di.voucher_no || '---'})`];
                            if (di.date) dp.push(`بتاريخ: ${di.date}`);
                            if (di.party_name) dp.push(`باسم: ${di.party_name}`);
                            hoverStatusText = `🚨 مكرر ${dp.join(' — ')}`;
                        } else if (valRes.message) {
                            const cleanDupMsg = String(valRes.message)
                                .replace(/^⚠️\s*تحذير(?:\s*وقائي|\s*حوكمة الصور)?:\s*رقم العملية\s*\([^)]*\)\s*/u, '')
                                .replace(/\s*—?\s*بمبلغ:\s*[0-9,.\s]+(?:SDG|ج\.س)?/giu, '')
                                .replace(/!+$/, '')
                                .trim();
                            hoverStatusText = `🚨 ${cleanDupMsg || 'مكرر ومسجل مسبقاً'}`;
                        } else {
                            hoverStatusText = '🚨 مكرر ومسجل مسبقاً في النظام';
                        }
                    } else if (isSuspicious) {
                        hoverStatusText = `🕵️ اشتباه تزوير (${tamperingScore}%)`;
                    } else if (isGolden) {
                        hoverStatusText = `⚠️ ${item.data.rejection_reason || 'غير واضح / غير مالي'}`;
                    } else if (isCroppedOrMissingRef) {
                        hoverStatusText = item.data.is_cropped ? '✂️ صورة مقطوعة' : '🔢 ناقص رقم العملية';
                    } else if (isMovementDetails) {
                        hoverStatusText = '📋 تفاصيل حركة (سليمة ومارة)';
                    } else if (isPaperTilted) {
                        hoverStatusText = '📐 إشعار ورقي مائل/مقوس (سليم — دقق الأرقام)';
                    } else if (isPaperReceipt) {
                        hoverStatusText = '📄 إشعار ورقي مستقيم (سليم ومار)';
                    }

                    card.onmouseenter = () => {
                        card.style.transform = 'translateY(-1px) scale(1.01)';
                        if (!isSelected && !isReviewed) {
                            card.style.borderColor = isDuplicate ? '#fca5a5' : (isSuspicious ? '#d8b4fe' : (isGolden ? '#fde68a' : (isCroppedOrMissingRef ? '#67e8f9' : (isMovementDetails ? '#f9a8d4' : (isPaperReceipt ? '#fdba74' : '#6ee7b7')))));
                        }
                        if (this._cardHoverTimer) clearTimeout(this._cardHoverTimer);
                        const pop = document.getElementById('ocr-card-hover-popover');
                        if (pop) pop.style.display = 'none';
                        this._cardHoverTimer = setTimeout(() => {
                            const p = document.getElementById('ocr-card-hover-popover');
                            if (!p || !card.isConnected) return;
                            const bdr = isDuplicate ? '#f87171' : (isReviewed ? '#facc15' : (isGolden ? '#fbbf24' : (isCroppedOrMissingRef ? '#22d3ee' : (isMovementDetails ? '#ec4899' : (isPaperReceipt ? '#fb923c' : '#34d399')))));
                            const diagNote = item.data?.ocr_diag ? ` • [${item.data.ocr_diag}]` : '';
                            const revHint = isReviewed ? '✓ تمت المراجعة • كليك يمين لإلغاء المراجعة' : '🖱️ كليك يمين للمراجعة';
                            p.style.borderColor = bdr;
                            p.innerHTML = `<div style="color:#7dd3fc;font-weight:900;margin-bottom:2px;">#${idx + 1} • 🔖 العملية رقم: <span style="color:#fff;font-family:Consolas,monospace;">${refVal || '---'}</span></div><div style="color:${bdr};font-weight:900;">📅 ${daysLbl}${dateTag} • ${hoverStatusText}${diagNote}</div><div style="color:#cbd5e1;font-size:0.63rem;margin-top:2px;border-top:1px solid rgba(255,255,255,0.12);padding-top:2px;">${revHint}</div>`;
                            p.style.display = 'block';
                            const r = card.getBoundingClientRect();
                            const pw = p.offsetWidth || 260, ph = p.offsetHeight || 68;
                            let top = r.bottom + 6;
                            if (top + ph > window.innerHeight - 8) top = Math.max(8, r.top - ph - 6);
                            let left = Math.min(window.innerWidth - pw - 8, Math.max(8, r.right - pw));
                            p.style.top = `${top}px`;
                            p.style.left = `${left}px`;
                        }, 2000);
                    };
                    card.onmouseleave = () => {
                        if (this._cardHoverTimer) { clearTimeout(this._cardHoverTimer); this._cardHoverTimer = null; }
                        const pop = document.getElementById('ocr-card-hover-popover');
                        if (pop) pop.style.display = 'none';
                        card.style.transform = 'none';
                        if (!isSelected) {
                            card.style.borderColor = cardBorderColor;
                        }
                    };

                    card.onclick = () => {
                        if (this._cardHoverTimer) { clearTimeout(this._cardHoverTimer); this._cardHoverTimer = null; }
                        const pop = document.getElementById('ocr-card-hover-popover');
                        if (pop) pop.style.display = 'none';
                        this.syncCurrentItemFromForm();
                        this.selectBatchItem(idx);
                    };
                    card.addEventListener('contextmenu', (e) => {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        e.stopPropagation();
                        const nextVal = !(item.reviewed || item.data?._reviewed);
                        item.reviewed = nextVal;
                        if (item.data) item.data._reviewed = nextVal;
                        this.renderBatchTabs();
                        this.showToast(nextVal ? `✓ تم تمييز الإشعار #${idx + 1} بلون المراجعة المميز` : `↺ تم إلغاء تمييز المراجعة للإشعار #${idx + 1}`, 'info', 1400);
                    });

                    const fiscalDateCheck = this.validateFiscalDate(item.data.date);
                    let fiscalBadgeHtml = '';
                    if (!fiscalDateCheck.valid) {
                        if (fiscalDateCheck.isClosed) {
                            fiscalBadgeHtml = `
                                <span style="background:rgba(220,38,38,0.35); border:1px solid #ef4444; color:#fca5a5; font-size:0.60rem; font-weight:900; padding:1px 3px; border-radius:3px; white-space:nowrap; line-height:1;" title="${fiscalDateCheck.msg}">
                                    ⛔ مغلقة
                                </span>
                            `;
                        } else if (fiscalDateCheck.isOld) {
                            fiscalBadgeHtml = `
                                <span style="background:rgba(217,119,6,0.35); border:1px solid #f59e0b; color:#fde047; font-size:0.60rem; font-weight:900; padding:1px 3px; border-radius:3px; white-space:nowrap; line-height:1;" title="${fiscalDateCheck.msg}">
                                    📅 ${fiscalDateCheck.daysDiff} يوم
                                </span>
                            `;
                        } else if (fiscalDateCheck.isFuture) {
                            fiscalBadgeHtml = `
                                <span style="background:rgba(220,38,38,0.35); border:1px solid #ef4444; color:#fca5a5; font-size:0.60rem; font-weight:900; padding:1px 3px; border-radius:3px; white-space:nowrap; line-height:1;" title="${fiscalDateCheck.msg}">
                                    🔮 مستقبلي
                                </span>
                            `;
                        }
                    }

                    const hasSeqAnomaly = Boolean(item.data.sequence_anomaly && item.data.sequence_anomaly.hasAnomaly);
                    card.className = isReviewed ? 'ocr-batch-card ocr-card-reviewed' : 'ocr-batch-card';
                    card.removeAttribute('title');

                    const idxBadgeHtml = isReviewed
                        ? `<span style="font-size:0.70rem; font-weight:900; color:#facc15; background:rgba(250,204,21,0.14); border:1px solid rgba(250,204,21,0.55); border-radius:4px; padding:1px 3px; font-family:'Bahnschrift','Segoe UI',sans-serif; line-height:1; flex-shrink:0; pointer-events:none; text-shadow:0 0 6px rgba(250,204,21,0.6);">✓#${idx + 1}</span>`
                        : `<span style="font-size:0.72rem; font-weight:900; color:#7dd3fc; font-family:'Bahnschrift','Segoe UI',sans-serif; line-height:1; flex-shrink:0; pointer-events:none;">#${idx + 1}</span>`;
                    const amtColor = isReviewed ? '#facc15' : '#fef08a';

                    card.innerHTML = `
                        ${idxBadgeHtml}
                        <div style="display:flex; align-items:center; justify-content:center; flex:1; min-width:0; padding:0 3px; overflow:hidden;">
                            ${ isNonFinancial ? `
                                <span style="color:${amtColor}; font-size:0.70rem; font-weight:900; white-space:nowrap;">غير مالي 🚫</span>
                            ` : (isAmtZero ? `
                                <span style="color:${isReviewed ? '#facc15' : '#fca5a5'}; font-size:1.10rem; font-weight:900; font-family:'Bahnschrift',sans-serif; line-height:1; white-space:nowrap;">0.00</span>
                            ` : `
                                <span class="ocr-card-amt-txt" style="color:${amtColor}; font-size:${(() => { const l = Math.round(amt).toLocaleString('en-US').length; return l > 12 ? '0.88rem' : l > 9 ? '1.00rem' : l > 7 ? '1.12rem' : '1.22rem'; })()}; font-weight:900; font-family:'Inter','Bahnschrift','Segoe UI','Tajawal',sans-serif; font-variant-numeric:tabular-nums; line-height:1; letter-spacing:-0.2px; text-shadow:${isReviewed ? '0 0 8px rgba(250,204,21,0.45), 0 1px 2px #000' : '0 1px 2px #000'}; white-space:nowrap;">
                                    ${Math.round(amt).toLocaleString('en-US')}
                                </span>
                            `)}
                        </div>
                        <div style="display:flex; align-items:center; gap:2px; flex-shrink:0;">
                            ${refreshBtnHtml}
                            ${deleteBtnHtml}
                        </div>
                    `;

                    tabsList.appendChild(card);
                });
                requestAnimationFrame(() => this.fitOcrDynamicFields());
            }
            this.updateReconciliationStatus();
        },

        toggleBatchFullHeight() {
            const col = document.getElementById('ocr-col-middle');
            const btn = document.getElementById('btn-ocr-expand-batch');
            if (!col) return;
            const expanded = col.classList.toggle('ocr-batch-fullheight');
            if (btn) {
                btn.textContent = expanded ? 'تفاصيل' : 'إخفاء ▲';
                btn.title = expanded ? 'إظهار التفاصيل ودلالات الألوان' : 'إخفاء التفاصيل والعودة للوضع الافتراضي';
            }
        },

        deleteItemByIndex(idx) {
            if (!this.batchItems || !this.batchItems[idx]) return;
            const removed = this.batchItems.splice(idx, 1);
            this._syncDismissInboundItems(removed);
            if (this.batchItems.length === 0) {
                // حفظ نسخة للرجوع الفوري إلى الشاشة الثلاثية عند الحاجة لأي تعديل
            try {
                this._lastAppliedBatch = {
                    items: JSON.parse(JSON.stringify(this.batchItems || [])),
                    index: this.currentBatchIndex || 0,
                    context: Object.assign({}, this.activeContext || {})
                };
            } catch (_) {}

            this.closeReviewModal();
                this.showToast('تم إفراغ قائمة المستندات الممسوحة', 'info');
                return;
            }
            this.currentBatchIndex = Math.max(0, Math.min(this.currentBatchIndex, this.batchItems.length - 1));
            this.selectBatchItem(this.currentBatchIndex);
        },

        fitOcrDynamicFields() {
            const fitPx = (id, maxPx, minPx) => {
                const el = document.getElementById(id);
                if (!el) return;
                const val = String(el.value || '');
                let px = maxPx;
                if (val.length > 10) px = Math.max(minPx, Math.round(maxPx * (11 / Math.max(11, val.length * 0.86))));
                el.style.setProperty('font-size', px + 'px', 'important');
                if (el.clientWidth > 20) {
                    while (el.scrollWidth > el.clientWidth + 2 && px > minPx) {
                        px -= 1;
                        el.style.setProperty('font-size', px + 'px', 'important');
                    }
                }
            };
            fitPx('ocr-field-date', 16, 11);
            fitPx('ocr-field-bank-name', 17, 11);
            fitPx('ocr-field-ref-no', 21, 11);
            fitPx('ocr-field-amount', 32, 13);
            fitPx('ocr-field-sender-acc', 22, 11);
            fitPx('ocr-field-receiver-acc', 22, 11);
            fitPx('ocr-field-receiver', 19, 11);
            fitPx('ocr-field-phone', 19, 11);
            ['ocr-field-ref-no', 'ocr-field-sender-acc', 'ocr-field-receiver-acc'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.style.setProperty('color', id === 'ocr-field-receiver-acc' ? '#6ee7b7' : '#ffffff', 'important');
            });
            document.querySelectorAll('.ocr-card-amt-txt').forEach(sp => {
                const p = sp.parentElement;
                if (!p || p.clientWidth < 20) return;
                let px = 20;
                sp.style.setProperty('font-size', px + 'px', 'important');
                while (sp.scrollWidth > p.clientWidth - 2 && px > 9) {
                    px -= 1;
                    sp.style.setProperty('font-size', px + 'px', 'important');
                }
            });
        },

        // 6. Show Review & Confirmation Modal
        showReviewModal(data) {
            const modal = document.getElementById('financial-ocr-review-modal');
            if (!modal) return;

            // Set preview image
            const previewImg = document.getElementById('ocr-preview-img');
            if (previewImg && this.currentImageBase64) {
                previewImg.src = this.currentImageBase64;
                this.updatePreviewTransform();
            }
            this.bindPreviewZoomEvents();

            // Populate form fields
            const docTypeSelect = document.getElementById('ocr-field-doc-type');
            if (docTypeSelect) {
                docTypeSelect.value = (data.doc_type === 'cheque') ? 'cheque' : 'bank_transfer';
            }
            const badgeDocType = document.getElementById('ocr-badge-doc-type');
            if (badgeDocType) {
                badgeDocType.textContent = (data.doc_type === 'cheque') ? 'الشيك:' : 'السند:';
            }

            const amountInput = document.getElementById('ocr-field-amount');
            const unclearBadge = document.getElementById('ocr-amount-unclear-badge');
            if (amountInput) {
                let amt = data.amount;
                if (typeof amt === 'string') {
                    amt = parseFloat(amt.replace(/[^0-9.]/g, ''));
                }
                const isZeroOrUnclear = (amt === undefined || amt === null || isNaN(amt) || amt <= 0 || data.is_unclear_amount);
                if (isZeroOrUnclear) {
                    amountInput.value = '';
                    amountInput.placeholder = 'المبلغ غير واضح - أدخله يدوياً';
                    amountInput.style.background = '#000000';
                    amountInput.style.borderColor = '#f59e0b';
                    amountInput.style.color = '#fca5a5';
                    amountInput.style.boxShadow = 'none';
                    amountInput.style.textShadow = 'none';
                    if (unclearBadge) {
                        unclearBadge.style.display = 'inline-flex';
                    }
                } else {
                    const amtProps = (this.savedFieldProps && this.savedFieldProps['amount']) ? this.savedFieldProps['amount'] : {};
                    const formattedAmt = this.formatFieldValue('amount', amt, amtProps);
                    amountInput.value = formattedAmt;
                    amountInput.placeholder = '0';
                    amountInput.style.background = '#000000';
                    amountInput.style.borderColor = (amtProps && amtProps.color) ? amtProps.color : '#fbbf24';
                    amountInput.style.color = (amtProps && amtProps.color) ? amtProps.color : '#fef08a';
                    amountInput.style.boxShadow = '0 0 16px rgba(251,191,36,0.35)';
                    amountInput.style.textShadow = '0 0 10px rgba(251,191,36,0.4)';
                    if (unclearBadge) {
                        unclearBadge.style.display = 'none';
                    }
                }
                this.adjustAmountFontSize(amountInput);
                this.updateAmountTafqeet(amountInput ? amountInput.value : 0);
            }

            const bankNameInput = document.getElementById('ocr-field-bank-name');
            if (bankNameInput) bankNameInput.value = data.bank_name || '';

            const refNoInput = document.getElementById('ocr-field-ref-no');
            if (refNoInput) {
                const rawRef = (data.doc_type === 'cheque' && data.cheque_number) ? data.cheque_number : (data.transaction_ref || '');
                const refProps = (this.savedFieldProps && this.savedFieldProps['ref-no']) ? this.savedFieldProps['ref-no'] : {};
                refNoInput.value = this.formatFieldValue('ref-no', rawRef, refProps);
            }

            const dateInput = document.getElementById('ocr-field-date');
            if (dateInput) {
                const rawDt = String(data.date || '').trim();
                const isoVal = rawDt ? this._toIsoYMD(rawDt) : '';
                dateInput.value = isoVal ? this._toDisplayDMY(isoVal) : '';
                if (isoVal) {
                    this.updateFiscalDateUI(isoVal);
                    this._updateDaysBadgeFromIso(isoVal);
                }
            }
            const timeEl = document.getElementById('ocr-field-time');
            if (timeEl) {
                const tv = (data.time && String(data.time).trim() && !/^--/.test(String(data.time).trim())) ? String(data.time).trim() : '';
                timeEl.textContent = tv;
                timeEl.style.display = tv ? 'inline-block' : 'none';
            }

            const dueDateInput = document.getElementById('ocr-field-due-date');
            if (dueDateInput) {
                dueDateInput.value = data.due_date || data.date || '';
            }

            const senderAccInput = document.getElementById('ocr-field-sender-acc');
            if (senderAccInput) {
                const rawSender = data.sender_account || '';
                const senderProps = (this.savedFieldProps && this.savedFieldProps['sender-acc']) ? this.savedFieldProps['sender-acc'] : {};
                senderAccInput.value = this.formatFieldValue('sender-acc', rawSender, senderProps);
            }

            const receiverAccInput = document.getElementById('ocr-field-receiver-acc');
            if (receiverAccInput) {
                const rawReceiver = data.receiver_account || '';
                const receiverProps = (this.savedFieldProps && this.savedFieldProps['receiver-acc']) ? this.savedFieldProps['receiver-acc'] : {};
                receiverAccInput.value = this.formatFieldValue('receiver-acc', rawReceiver, receiverProps);
            }

            const senderInput = document.getElementById('ocr-field-sender');
            if (senderInput) senderInput.value = data.sender_name || '';

            const receiverInput = document.getElementById('ocr-field-receiver');
            if (receiverInput) receiverInput.value = data.receiver_name || '';

            const phoneInput = document.getElementById('ocr-field-phone');
            if (phoneInput) {
                let p = (data.receiver_phone || data.phone || '').trim();
                if (/^(n\/?a|null|none|غير\s*متوفر|لا\s*يوجد|-)$/i.test(p)) {
                    p = '';
                }
                phoneInput.value = p;
                phoneInput.placeholder = '';
            }

            const notesInput = document.getElementById('ocr-field-notes');
            if (notesInput) {
                let noteText = (data.notes || '').trim();
                if (/^(n\/?a|null|none|-)$/i.test(noteText)) {
                    noteText = '';
                }
                notesInput.value = noteText;
                notesInput.placeholder = '';
            }
            this.fitOcrDynamicFields();

            // Summary text & Cheque Arabic Words Display
            const summaryElem = document.getElementById('ocr-doc-summary');
            if (summaryElem) {
                let sumText = data.summary || 'تم التعرف على المستند بنجاح بدقة عالية.';
                if (data.amount_in_words) {
                    sumText = '✍️ التفقيط: ' + data.amount_in_words + ' | ' + sumText;
                }
                summaryElem.textContent = sumText;
                summaryElem.title = sumText;
            }

            this.handleTypeChange(docTypeSelect ? docTypeSelect.value : data.doc_type);
            this.updateReferenceValidationUI(data);

            const savedSide = localStorage.getItem('erp_ocr_layout_side') || 'standard';
            this.applyLayoutSide(savedSide);

            // 1. Relocate all modal elements directly under document.body to guarantee they break free of any parent overflow/transform containers
            const modalIds = [
                'financial-ocr-file-input',
                'financial-ocr-loading',
                'financial-ocr-review-modal',
                'financial-ocr-zoom-modal',
                'financial-ocr-key-modal',
                'financial-ocr-trainer-modal'
            ];
            modalIds.forEach(id => {
                const el = document.getElementById(id);
                if (el && el.parentElement !== document.body) {
                    document.body.appendChild(el);
                }
            });

            // 2. Total Screen Domination: Hide all background page elements completely
            document.body.classList.add('ocr-modal-active');
            document.documentElement.classList.add('ocr-modal-active');
            document.body.style.overflow = 'hidden';
            // 3. Apply saved persistent field styles (خصائص الخط واللون المحفوظة مسبقاً)
            this.initFieldProps();
            this.applySavedFieldPreferences();

            // 4. Display modal
            modal.style.display = 'flex';
            requestAnimationFrame(() => {
                modal.style.opacity = '1';
                this.triggerGoldenAutoRefresh();
            });
        },

        // Fullscreen toggle: Take over entire computer monitor
        toggleFullscreen() {
            if (!document.fullscreenElement) {
                const elem = document.documentElement;
                if (elem.requestFullscreen) {
                    elem.requestFullscreen().catch(() => {});
                } else if (elem.webkitRequestFullscreen) {
                    elem.webkitRequestFullscreen();
                } else if (elem.msRequestFullscreen) {
                    elem.msRequestFullscreen();
                }
            } else {
                if (document.exitFullscreen) {
                    document.exitFullscreen().catch(() => {});
                } else if (document.webkitExitFullscreen) {
                    document.webkitExitFullscreen();
                }
            }
        },

        // Swap sender and receiver accounts if inverted (تبديل الحسابين فوراً بنقرة واحدة)
        swapAccounts() {
            const senderAcc = document.getElementById('ocr-field-sender-acc');
            const receiverAcc = document.getElementById('ocr-field-receiver-acc');
            if (senderAcc && receiverAcc) {
                const tmp = senderAcc.value;
                senderAcc.value = receiverAcc.value;
                receiverAcc.value = tmp;

                // Also update notes if they contain default bank transfer account text
                const notesInput = document.getElementById('ocr-field-notes');
                if (notesInput && notesInput.value && (notesInput.value.includes('إلى حساب') || notesInput.value.includes('تحويل بنكي'))) {
                    const item = this.batchItems ? this.batchItems[this.currentBatchIndex] : null;
                    const data = item ? item.data : {};
                    let accPart = receiverAcc.value ? ' إلى حساب ' + receiverAcc.value : '';
                    notesInput.value = 'تحويل بنكي عبر ' + (data.app_name || data.bank_name || 'البنك') + (data.sender_name ? ' من ' + data.sender_name : '') + accPart;
                }

                this.syncCurrentItemFromForm();
                this.showToast('⇄ تم عكس وتبديل رقمي الحسابين (من ⇆ إلى) بنجاح!', 'info');
                if (typeof this.playSuccessSound === 'function') {
                    this.playSuccessSound();
                }
            }
        },

        // Toggle layout sides: Image is ALWAYS in the center; side columns swap between Right and Left
        toggleLayoutSide() {
            const current = localStorage.getItem('erp_ocr_layout_side') || 'standard';
            const next = (current === 'standard') ? 'swapped' : 'standard';
            localStorage.setItem('erp_ocr_layout_side', next);
            this.applyLayoutSide(next);
            this.showToast(next === 'standard' ? 'الدفعة باليمين • الشيك بالوسط • التفاصيل باليسار' : 'التفاصيل باليمين • الشيك بالوسط • الدفعة باليسار', 'info');
        },

        applyLayoutSide(side) {
            const grid = document.querySelector('.ocr-responsive-grid');
            const imgCol = document.getElementById('ocr-col-image');
            const midCol = document.getElementById('ocr-col-middle');
            const formCol = document.getElementById('ocr-col-form');
            const indicator = document.getElementById('ocr-layout-side-indicator');
            if (!grid || !imgCol || !midCol || !formCol) return;

            grid.style.direction = 'rtl';
            imgCol.style.direction = 'rtl';
            midCol.style.direction = 'rtl';
            formCol.style.direction = 'rtl';

            // Image is ALWAYS strictly in the center (order: 2)
            imgCol.style.order = '2';

            if (side === 'swapped' || side === 'image-left') {
                formCol.style.order = '1'; // Details on Right
                midCol.style.order = '3';  // Batch on Left
                grid.style.setProperty('grid-template-columns', 'minmax(0, 0.965fr) minmax(0, 1.255fr) minmax(0, 1.78fr)', 'important');
                if (indicator) indicator.textContent = '📋 البيانات باليمين • 📷 الشيك بالوسط • 💳 الدفعة باليسار';
            } else {
                midCol.style.order = '1';  // Batch on Right
                formCol.style.order = '3'; // Details on Left
                grid.style.setProperty('grid-template-columns', 'minmax(0, 1.78fr) minmax(0, 1.255fr) minmax(0, 0.965fr)', 'important');
                if (indicator) indicator.textContent = '💳 الدفعة باليمين • 📷 الشيك بالوسط • 📋 البيانات باليسار';
            }
            requestAnimationFrame(() => this.fitOcrDynamicFields());
        },

        handleTypeChange(type) {
            const badge = document.getElementById('ocr-doc-badge');
            const badgeText = document.getElementById('ocr-doc-badge-text');
            const headerTitle = document.getElementById('ocr-header-title');
            const refLabel = document.getElementById('ocr-label-ref-no');
            const dueDateBox = document.getElementById('ocr-box-due-date');

            if (headerTitle) headerTitle.textContent = '';

            if (type === 'cheque') {
                if (badge) {
                    badge.style.background = 'rgba(168, 85, 247, 0.2)';
                    badge.style.borderColor = '#a855f7';
                    badge.style.color = '#d8b4fe';
                }
                if (badgeText) badgeText.textContent = 'شيك مصرفي';
                if (refLabel) refLabel.textContent = 'الرقم:';
                if (dueDateBox) dueDateBox.style.display = 'flex';
            } else {
                if (badge) {
                    badge.style.background = 'rgba(16, 185, 129, 0.2)';
                    badge.style.borderColor = '#10b981';
                    badge.style.color = '#34d399';
                }
                if (badgeText) badgeText.textContent = 'تحويل بنكي';
                if (refLabel) refLabel.textContent = 'الرقم:';
                if (dueDateBox) dueDateBox.style.display = 'none';
            }
            this.applySavedFieldPreferences();
        },

        // Dynamic Font Fitting for Amount (-2 degrees: 2.30rem) to fill the allocated space up to 8 digits with golden dominance
        adjustAmountFontSize(input) {
            if (!input) input = document.getElementById('ocr-field-amount');
            if (!input) return;

            // CRITICAL: When user saved a custom font size for amount, NEVER override it!
            if (this.savedFieldProps && this.savedFieldProps['amount'] && this.savedFieldProps['amount'].fontSize) {
                input.style.setProperty('font-size', this.savedFieldProps['amount'].fontSize, 'important');
                if (this.savedFieldProps['amount'].color) {
                    input.style.setProperty('color', this.savedFieldProps['amount'].color, 'important');
                    input.style.setProperty('border-color', this.savedFieldProps['amount'].color, 'important');
                }
                const remVal = parseFloat(this.savedFieldProps['amount'].fontSize);
                if (remVal >= 2.4) {
                    input.style.setProperty('height', Math.round(remVal * 16.5) + 'px', 'important');
                }
                return;
            }

            const len = (input.value || '').trim().length;
            let size = '2.30rem';
            if (len > 13) {
                size = '1.75rem';
            } else if (len > 11) {
                size = '1.95rem';
            } else if (len > 9) { // 8-9 digits with commas (e.g. 99,999,999)
                size = '2.15rem';
            } else { // up to 8 digits
                size = '2.30rem';
            }
            input.style.setProperty('font-size', size, 'important');
            input.style.setProperty('height', '44px', 'important');
        },

        // Handle Amount Direct Input & Live Sync
        handleAmountInput(input) {
            this.adjustAmountFontSize(input);
            this.syncCurrentItemFromForm();
            this.applySavedFieldPreferences();
        },

        // Format Amount Field with Thousand Separator on Blur (بخط واضح تظهر فيه الفاصلة الألفية)
        formatAmountField(input) {
            if (!input) return;
            const props = (this.tempPropState && this.activePropFieldKey === 'amount')
                ? this.tempPropState
                : ((this.savedFieldProps && this.savedFieldProps['amount']) ? this.savedFieldProps['amount'] : {});
            const raw = (input.value || '').replace(/[^0-9.]/g, '');
            if (!raw) return;
            const num = parseFloat(raw);
            if (!isNaN(num) && num > 0) {
                input.value = this.formatFieldValue('amount', num, props);
            }
            this.adjustAmountFontSize(input);
            this.syncCurrentItemFromForm();
            this.applySavedFieldPreferences();
        },

        // Restore Original AI Extracted Data (الرجوع للأصل)
        restoreOriginalItemData() {
            const item = (this.batchItems && this.batchItems[this.currentBatchIndex])
                ? this.batchItems[this.currentBatchIndex]
                : (this.lastExtractedData ? { data: this.lastExtractedData, originalData: this.originalExtractedData } : null);
            if (!item) return;

            const orig = item.originalData || item.rawExtractedData || this.originalExtractedData;
            if (orig) {
                item.data = JSON.parse(JSON.stringify(orig));
                this.lastExtractedData = item.data;
                this.showReviewModal(item.data);
                this.updateReferenceValidationUI(item.data);
                this.renderBatchTabs();
                this.showToast('↺ تم استعادة البيانات الأصلية المستخرجة بالذكاء الاصطناعي بنجاح!', 'info');
                if (typeof this.playSuccessSound === 'function') {
                    this.playSuccessSound();
                }
            } else {
                this.showToast('⚠️ لا توجد بيانات أصلية محفوظة لهذا المستند.', 'warning');
            }
        },

        // -----------------------------------------------------------------
        // Left Column Custom Field Properties & Context Menu Management
        // خصائص وتخصيص الخط واللون للحقول الأربعة مع الحفظ الدائم في قاعدة البيانات
        // -----------------------------------------------------------------
        fieldDefs: {
            'date': {
                elId: 'ocr-field-date',
                nameAr: 'التاريخ',
                defaultSize: '1.25rem',
                defaultColor: '#ffffff',
                defaultWeight: '900',
                minSize: 0.8,
                maxSize: 4.0,
                hasSeparators: false,
                hasDecimals: false
            },
            'amount': {
                elId: 'ocr-field-amount',
                nameAr: 'المبلغ',
                defaultSize: '2.30rem',
                defaultColor: '#fef08a',
                defaultWeight: '900',
                minSize: 1.2,
                maxSize: 8.5,
                hasSeparators: true,
                hasDecimals: true,
                defaultThousandsSep: true,
                defaultDecimals: 0
            },
            'ref-no': {
                elId: 'ocr-field-ref-no',
                nameAr: 'الرقم',
                defaultSize: '1.55rem',
                defaultColor: '#38bdf8',
                defaultWeight: '900',
                minSize: 0.8,
                maxSize: 5.0,
                hasSeparators: true,
                hasDecimals: false,
                defaultThousandsSep: false
            },
            'sender-acc': {
                elId: 'ocr-field-sender-acc',
                nameAr: 'حساب المرسل (من)',
                defaultSize: '1.06rem',
                defaultColor: '#bae6fd',
                defaultWeight: '900',
                minSize: 0.7,
                maxSize: 3.0,
                hasSeparators: true,
                hasDecimals: false,
                defaultThousandsSep: false
            },
            'receiver-acc': {
                elId: 'ocr-field-receiver-acc',
                nameAr: 'حساب المستلم (إلى)',
                defaultSize: '1.06rem',
                defaultColor: '#a7f3d0',
                defaultWeight: '900',
                minSize: 0.7,
                maxSize: 3.0,
                hasSeparators: true,
                hasDecimals: false,
                defaultThousandsSep: false
            },
            'receiver': {
                elId: 'ocr-field-receiver',
                nameAr: 'اسم المستلم (شركة الأسمنت)',
                defaultSize: '0.94rem',
                defaultColor: '#ffffff',
                defaultWeight: '800',
                minSize: 0.7,
                maxSize: 3.0,
                hasSeparators: false,
                hasDecimals: false
            },
            'bank': {
                elId: 'ocr-field-bank-name',
                nameAr: 'اسم البنك',
                defaultSize: '1.08rem',
                defaultColor: '#ffffff',
                defaultWeight: '800',
                minSize: 0.8,
                maxSize: 3.0,
                hasSeparators: false,
                hasDecimals: false
            }
        },

        savedFieldProps: null,
        activePropFieldKey: null,
        tempPropState: null,
        isPropsEventsBound: false,

        initFieldProps() {
            const TARGET_VERSION = 'v7_amount_no_decimals_calibrated';
            let dbProps = window.DB_OCR_PROPS || {};
            let localProps = {};
            try {
                localProps = JSON.parse(localStorage.getItem('ocr_field_preferences')) || {};
            } catch(e) {}

            const currentVer = localStorage.getItem('ocr_props_version');
            if (currentVer !== TARGET_VERSION) {
                const newDefaults = {
                    'date': { fontSize: '1.25rem', color: '#ffffff', fontWeight: '900', thousandsSep: false, decimals: 0 },
                    'ref-no': { fontSize: '1.55rem', color: '#38bdf8', fontWeight: '900', thousandsSep: false, decimals: 0 },
                    'amount': { fontSize: '2.30rem', color: '#fef08a', fontWeight: '900', thousandsSep: true, decimals: 0 },
                    'sender-acc': { fontSize: '1.06rem', color: '#bae6fd', fontWeight: '900', thousandsSep: false, decimals: 0 },
                    'receiver-acc': { fontSize: '1.06rem', color: '#a7f3d0', fontWeight: '900', thousandsSep: false, decimals: 0 },
                    'receiver': { fontSize: '0.94rem', color: '#ffffff', fontWeight: '800', thousandsSep: false, decimals: 0 }
                };
                localProps = Object.assign({}, localProps, newDefaults);
                try {
                    localStorage.setItem('ocr_field_preferences', JSON.stringify(localProps));
                    localStorage.setItem('ocr_props_version', TARGET_VERSION);
                } catch(e) {}
            }

            this.savedFieldProps = Object.assign({}, dbProps, localProps);

            if (!this.isPropsEventsBound) {
                this.bindPropsContextMenuEvents();
                this.isPropsEventsBound = true;
            }

            this.applySavedFieldPreferences();
        },

        bindPropsContextMenuEvents() {
            const handleContextMenu = (e, fieldKey) => {
                e.preventDefault();
                e.stopPropagation();
                if (e.stopImmediatePropagation) e.stopImmediatePropagation();
                this.openPropsMenuFor(fieldKey, e);
            };

            for (const [key, def] of Object.entries(this.fieldDefs)) {
                const el = document.getElementById(def.elId);
                if (el) {
                    el.addEventListener('contextmenu', (e) => handleContextMenu(e, key));
                    const box = el.closest('.ocr-field-box');
                    if (box) {
                        box.addEventListener('contextmenu', (e) => {
                            if (e.target && e.target !== el && e.target.tagName === 'INPUT' && e.target.id !== def.elId) {
                                return;
                            }
                            handleContextMenu(e, key);
                        });
                    }
                }
            }

            // Global delegation within left column
            const formCol = document.getElementById('ocr-col-form');
            if (formCol) {
                formCol.addEventListener('contextmenu', (e) => {
                    const t = e.target;
                    if (!t) return;
                    for (const [key, def] of Object.entries(this.fieldDefs)) {
                        if (t.id === def.elId || (t.closest && t.closest('#' + def.elId))) {
                            handleContextMenu(e, key);
                            return;
                        }
                    }
                });
            }

            // Click outside to dismiss menu
            document.addEventListener('click', (e) => {
                const menu = document.getElementById('ocr-custom-props-menu');
                if (menu && menu.style.display === 'block' && !menu.contains(e.target)) {
                    this.closePropsMenu();
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.closePropsMenu();
                }
            });
        },

        openPropsMenuFor(fieldKey, event) {
            const def = this.fieldDefs[fieldKey];
            if (!def) return;
            this.activePropFieldKey = fieldKey;

            const menu = document.getElementById('ocr-custom-props-menu');
            if (!menu) return;

            if (!this.savedFieldProps) this.initFieldProps();

            const curProps = (this.savedFieldProps && this.savedFieldProps[fieldKey])
                ? { ...this.savedFieldProps[fieldKey] }
                : {
                    fontSize: def.defaultSize,
                    color: def.defaultColor,
                    fontWeight: def.defaultWeight,
                    thousandsSep: def.defaultThousandsSep !== undefined ? def.defaultThousandsSep : (fieldKey === 'amount'),
                    decimals: def.defaultDecimals !== undefined ? def.defaultDecimals : 2
                  };

            this.tempPropState = { ...curProps };

            const nameBadge = document.getElementById('ocr-prop-field-name-badge');
            if (nameBadge) nameBadge.textContent = def.nameAr;

            const sizeBadge = document.getElementById('ocr-prop-size-badge');
            if (sizeBadge) sizeBadge.textContent = this.tempPropState.fontSize || def.defaultSize;

            const sizeRange = document.getElementById('ocr-prop-size-range');
            if (sizeRange) {
                const numericSize = parseFloat(this.tempPropState.fontSize) || parseFloat(def.defaultSize);
                sizeRange.min = def.minSize;
                sizeRange.max = def.maxSize;
                sizeRange.value = numericSize;
            }

            const colorCode = document.getElementById('ocr-prop-color-code');
            if (colorCode) colorCode.textContent = this.tempPropState.color || def.defaultColor;

            const colorPreview = document.getElementById('ocr-prop-color-preview-circle');
            if (colorPreview) colorPreview.style.background = this.tempPropState.color || def.defaultColor;

            const colorPicker = document.getElementById('ocr-prop-color-picker');
            if (colorPicker) colorPicker.value = this.tempPropState.color || def.defaultColor;

            // Section 3: Thousands separator setup
            const thousandsRow = document.getElementById('ocr-prop-thousands-row');
            if (thousandsRow) {
                if (def.hasSeparators !== false) {
                    thousandsRow.style.display = 'flex';
                    const isSep = (this.tempPropState.thousandsSep !== undefined)
                        ? this.tempPropState.thousandsSep
                        : (def.defaultThousandsSep !== undefined ? def.defaultThousandsSep : (fieldKey === 'amount'));
                    this.tempPropState.thousandsSep = isSep;

                    const sepIcon = document.getElementById('ocr-prop-sep-icon');
                    const sepText = document.getElementById('ocr-prop-sep-text');
                    const sepBtn = document.getElementById('ocr-prop-sep-btn');
                    if (sepIcon) sepIcon.textContent = isSep ? '✓' : '✕';
                    if (sepText) sepText.textContent = isSep ? 'مفعل (مثال: 20,000)' : 'معطل (مثال: 20000)';
                    if (sepBtn) {
                        sepBtn.style.background = isSep ? 'rgba(16,185,129,0.25)' : 'rgba(239,68,68,0.2)';
                        sepBtn.style.borderColor = isSep ? '#10b981' : '#ef4444';
                        sepBtn.style.color = isSep ? '#34d399' : '#fca5a5';
                    }
                } else {
                    thousandsRow.style.display = 'none';
                }
            }

            // Section 4: Decimals setup
            const decimalsRow = document.getElementById('ocr-prop-decimals-row');
            if (decimalsRow) {
                if (def.hasDecimals === true) {
                    decimalsRow.style.display = 'flex';
                    const dec = (this.tempPropState.decimals !== undefined)
                        ? this.tempPropState.decimals
                        : (def.defaultDecimals !== undefined ? def.defaultDecimals : 2);
                    this.tempPropState.decimals = dec;

                    const dec0 = document.getElementById('ocr-prop-dec-0-btn');
                    const dec2 = document.getElementById('ocr-prop-dec-2-btn');
                    if (dec0 && dec2) {
                        if (dec === 0) {
                            dec0.style.border = '1.8px solid #38bdf8';
                            dec0.style.color = '#7dd3fc';
                            dec0.style.background = 'rgba(56,189,248,0.25)';
                            dec2.style.border = '1px solid rgba(255,255,255,0.2)';
                            dec2.style.color = '#cbd5e1';
                            dec2.style.background = '#1e293b';
                        } else {
                            dec2.style.border = '1.8px solid #38bdf8';
                            dec2.style.color = '#7dd3fc';
                            dec2.style.background = 'rgba(56,189,248,0.25)';
                            dec0.style.border = '1px solid rgba(255,255,255,0.2)';
                            dec0.style.color = '#cbd5e1';
                            dec0.style.background = '#1e293b';
                        }
                    }
                } else {
                    decimalsRow.style.display = 'none';
                }
            }

            // Section 5: Font weight setup
            const curWeight = String(this.tempPropState.fontWeight || def.defaultWeight || '900');
            ['600', '800', '900'].forEach(w => {
                const btn = document.getElementById('ocr-prop-weight-' + w);
                if (btn) {
                    if (w === curWeight) {
                        btn.style.background = 'rgba(56,189,248,0.25)';
                        btn.style.border = '1.5px solid #38bdf8';
                        btn.style.color = '#7dd3fc';
                        btn.style.fontWeight = '900';
                    } else {
                        btn.style.background = '#1e293b';
                        btn.style.border = '1px solid rgba(255,255,255,0.2)';
                        btn.style.color = '#cbd5e1';
                        btn.style.fontWeight = 'normal';
                    }
                }
            });

            const saveBtnText = document.getElementById('ocr-prop-save-text');
            if (saveBtnText) saveBtnText.textContent = 'حفظ الخصائص وتثبيتها';
            const saveBtn = document.getElementById('ocr-prop-save-btn');
            if (saveBtn) {
                saveBtn.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
                saveBtn.style.borderColor = '#34d399';
            }

            menu.style.display = 'block';
            let x = event ? (event.clientX || event.pageX) : 250;
            let y = event ? (event.clientY || event.pageY) : 250;

            const menuWidth = 330;
            const menuHeight = 440;

            if (x + menuWidth > window.innerWidth) {
                x = Math.max(10, window.innerWidth - menuWidth - 20);
            }
            if (y + menuHeight > window.innerHeight) {
                y = Math.max(10, window.innerHeight - menuHeight - 20);
            }

            menu.style.left = x + 'px';
            menu.style.top = y + 'px';
        },

        onPropSizeSlider(val) {
            if (!this.activePropFieldKey || !this.tempPropState) return;
            const sizeStr = parseFloat(val).toFixed(2) + 'rem';
            this.tempPropState.fontSize = sizeStr;

            const sizeBadge = document.getElementById('ocr-prop-size-badge');
            if (sizeBadge) sizeBadge.textContent = sizeStr;

            const def = this.fieldDefs[this.activePropFieldKey];
            if (def) {
                const el = document.getElementById(def.elId);
                if (el) {
                    el.style.setProperty('font-size', sizeStr, 'important');
                    if (this.activePropFieldKey === 'amount') {
                        const remVal = parseFloat(val);
                        if (remVal > 5.2) {
                            el.style.setProperty('height', Math.round(remVal * 17.5) + 'px', 'important');
                        }
                    }
                }
            }
        },

        stepPropFontSize(step) {
            const sizeRange = document.getElementById('ocr-prop-size-range');
            if (!sizeRange) return;
            let cur = parseFloat(sizeRange.value) + step;
            cur = Math.max(parseFloat(sizeRange.min), Math.min(parseFloat(sizeRange.max), cur));
            sizeRange.value = cur.toFixed(2);
            this.onPropSizeSlider(sizeRange.value);
        },

        setPropColor(colorHex) {
            if (!this.activePropFieldKey || !this.tempPropState) return;
            this.tempPropState.color = colorHex;

            const colorCode = document.getElementById('ocr-prop-color-code');
            if (colorCode) colorCode.textContent = colorHex;

            const colorPreview = document.getElementById('ocr-prop-color-preview-circle');
            if (colorPreview) colorPreview.style.background = colorHex;

            const colorPicker = document.getElementById('ocr-prop-color-picker');
            if (colorPicker) colorPicker.value = colorHex;

            const def = this.fieldDefs[this.activePropFieldKey];
            if (def) {
                const el = document.getElementById(def.elId);
                if (el) {
                    el.style.setProperty('color', colorHex, 'important');
                    if (this.activePropFieldKey === 'amount') {
                        el.style.setProperty('border-color', colorHex, 'important');
                        el.style.setProperty('text-shadow', `0 0 14px ${colorHex}88`, 'important');
                    } else if (this.activePropFieldKey === 'ref-no') {
                        el.style.setProperty('border-color', colorHex, 'important');
                        el.style.setProperty('box-shadow', `0 0 14px ${colorHex}66`, 'important');
                    }
                }
            }
        },

        togglePropThousandsSep() {
            if (!this.activePropFieldKey || !this.tempPropState) return;
            this.tempPropState.thousandsSep = !this.tempPropState.thousandsSep;
            const isSep = this.tempPropState.thousandsSep;

            const sepIcon = document.getElementById('ocr-prop-sep-icon');
            const sepText = document.getElementById('ocr-prop-sep-text');
            const sepBtn = document.getElementById('ocr-prop-sep-btn');
            if (sepIcon) sepIcon.textContent = isSep ? '✓' : '✕';
            if (sepText) sepText.textContent = isSep ? 'مفعل (مثال: 20,000)' : 'معطل (مثال: 20000)';
            if (sepBtn) {
                sepBtn.style.background = isSep ? 'rgba(16,185,129,0.25)' : 'rgba(239,68,68,0.2)';
                sepBtn.style.borderColor = isSep ? '#10b981' : '#ef4444';
                sepBtn.style.color = isSep ? '#34d399' : '#fca5a5';
            }

            const def = this.fieldDefs[this.activePropFieldKey];
            if (def) {
                const el = document.getElementById(def.elId);
                if (el) {
                    this.formatElementValue(this.activePropFieldKey, el, this.tempPropState);
                }
            }
        },

        setPropDecimals(dec) {
            if (!this.activePropFieldKey || !this.tempPropState) return;
            this.tempPropState.decimals = parseInt(dec, 10);

            const dec0 = document.getElementById('ocr-prop-dec-0-btn');
            const dec2 = document.getElementById('ocr-prop-dec-2-btn');
            if (dec0 && dec2) {
                if (this.tempPropState.decimals === 0) {
                    dec0.style.border = '1.8px solid #38bdf8';
                    dec0.style.color = '#7dd3fc';
                    dec0.style.background = 'rgba(56,189,248,0.25)';
                    dec2.style.border = '1px solid rgba(255,255,255,0.2)';
                    dec2.style.color = '#cbd5e1';
                    dec2.style.background = '#1e293b';
                } else {
                    dec2.style.border = '1.8px solid #38bdf8';
                    dec2.style.color = '#7dd3fc';
                    dec2.style.background = 'rgba(56,189,248,0.25)';
                    dec0.style.border = '1px solid rgba(255,255,255,0.2)';
                    dec0.style.color = '#cbd5e1';
                    dec0.style.background = '#1e293b';
                }
            }

            const def = this.fieldDefs[this.activePropFieldKey];
            if (def) {
                const el = document.getElementById(def.elId);
                if (el) {
                    this.formatElementValue(this.activePropFieldKey, el, this.tempPropState);
                }
            }
        },

        setPropWeight(weight) {
            if (!this.activePropFieldKey || !this.tempPropState) return;
            this.tempPropState.fontWeight = weight;

            ['600', '800', '900'].forEach(w => {
                const btn = document.getElementById('ocr-prop-weight-' + w);
                if (btn) {
                    if (w === String(weight)) {
                        btn.style.background = 'rgba(56,189,248,0.25)';
                        btn.style.border = '1.5px solid #38bdf8';
                        btn.style.color = '#7dd3fc';
                        btn.style.fontWeight = '900';
                    } else {
                        btn.style.background = '#1e293b';
                        btn.style.border = '1px solid rgba(255,255,255,0.2)';
                        btn.style.color = '#cbd5e1';
                        btn.style.fontWeight = 'normal';
                    }
                }
            });

            const def = this.fieldDefs[this.activePropFieldKey];
            if (def) {
                const el = document.getElementById(def.elId);
                if (el) {
                    el.style.setProperty('font-weight', weight, 'important');
                }
            }
        },

        formatFieldValue(key, val, props) {
            if (val === undefined || val === null) return '';
            val = String(val);
            if (!val.trim()) return '';

            if (!props) {
                props = (this.savedFieldProps && this.savedFieldProps[key]) ? this.savedFieldProps[key] : {};
            }

            if (key === 'amount') {
                const clean = val.replace(/[^0-9.]/g, '');
                if (!clean) return val;
                const num = parseFloat(clean);
                if (isNaN(num)) return val;

                const isSep = (props.thousandsSep !== undefined) ? props.thousandsSep : true;
                const dec = (props.decimals !== undefined) ? parseInt(props.decimals, 10) : 0;

                if (isSep) {
                    return num.toLocaleString('en-US', {
                        minimumFractionDigits: dec,
                        maximumFractionDigits: dec
                    });
                } else {
                    return dec > 0 ? num.toFixed(dec) : Math.round(num).toString();
                }
            }

            // Numeric code fields: ref-no, sender-acc, receiver-acc
            if (key === 'ref-no' || key === 'sender-acc' || key === 'receiver-acc') {
                if (props.thousandsSep === undefined) return val;
                const isSep = Boolean(props.thousandsSep);
                const clean = val.replace(/,/g, '');
                if (isSep) {
                    if (/^\d+(\.\d+)?$/.test(clean)) {
                        const parts = clean.split('.');
                        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                        return parts.join('.');
                    } else {
                        return clean.replace(/\d{4,}/g, (match) => match.replace(/\B(?=(\d{3})+(?!\d))/g, ','));
                    }
                } else {
                    return clean;
                }
            }

            return val;
        },

        formatElementValue(key, el, props) {
            if (!el) return;
            if (!props) {
                props = (this.savedFieldProps && this.savedFieldProps[key]) ? this.savedFieldProps[key] : {};
            }
            const currentVal = el.value;
            if (currentVal !== undefined && currentVal !== null && String(currentVal).trim() !== '') {
                const newVal = this.formatFieldValue(key, currentVal, props);
                if (newVal !== undefined && newVal !== currentVal) {
                    el.value = newVal;
                }
            }
        },

        saveFieldPreferences() {
            if (!this.activePropFieldKey || !this.tempPropState) return;
            if (!this.savedFieldProps) this.savedFieldProps = {};

            this.savedFieldProps[this.activePropFieldKey] = { ...this.tempPropState };

            // 1. Permanent LocalStorage save
            try {
                localStorage.setItem('ocr_field_preferences', JSON.stringify(this.savedFieldProps));
            } catch(e) {}

            // 2. Permanent MySQL database save
            const fd = new FormData();
            fd.append('action', 'save_ocr_props');
            fd.append('ocr_props', JSON.stringify(this.savedFieldProps));

            fetch(window.location.href, {
                method: 'POST',
                body: fd
            }).catch(() => {});

            // Fallback to API endpoint
            fetch('api/ocr-financial.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'save_ocr_props', ocr_props: this.savedFieldProps })
            }).catch(() => {});

            // 3. Update Save Button with success badge
            const saveBtnText = document.getElementById('ocr-prop-save-text');
            const saveBtn = document.getElementById('ocr-prop-save-btn');
            if (saveBtnText) saveBtnText.textContent = 'تم الحفظ والتثبيت بنجاح ✅';
            if (saveBtn) {
                saveBtn.style.background = 'linear-gradient(135deg, #059669, #047857)';
                saveBtn.style.borderColor = '#10b981';
            }

            // 4. Force apply styles permanently
            this.applySavedFieldPreferences();

            if (typeof this.showToast === 'function') {
                this.showToast('✅ تم تثبيت خصائص الحقل بنجاح! لن تتغير مجدداً إلا عند تعديلها.', 'success');
            }

            // 5. Close menu smoothly after 550ms
            setTimeout(() => {
                this.closePropsMenu();
            }, 550);
        },

        resetCurrentFieldProp() {
            if (!this.activePropFieldKey || !this.savedFieldProps) return;
            const def = this.fieldDefs[this.activePropFieldKey];
            delete this.savedFieldProps[this.activePropFieldKey];

            try {
                localStorage.setItem('ocr_field_preferences', JSON.stringify(this.savedFieldProps));
            } catch(e) {}

            const fd = new FormData();
            fd.append('action', 'save_ocr_props');
            fd.append('ocr_props', JSON.stringify(this.savedFieldProps));
            fetch(window.location.href, { method: 'POST', body: fd }).catch(() => {});

            if (def) {
                const el = document.getElementById(def.elId);
                if (el) {
                    el.style.removeProperty('font-size');
                    el.style.removeProperty('color');
                    el.style.removeProperty('font-weight');
                }
            }

            this.applySavedFieldPreferences();
            this.closePropsMenu();
        },

        closePropsMenu() {
            const menu = document.getElementById('ocr-custom-props-menu');
            if (menu) menu.style.display = 'none';
            this.activePropFieldKey = null;
            this.tempPropState = null;
        },

        applySavedFieldPreferences() {
            if (!this.savedFieldProps) {
                let dbProps = window.DB_OCR_PROPS || {};
                let localProps = {};
                try {
                    localProps = JSON.parse(localStorage.getItem('ocr_field_preferences')) || {};
                } catch(e) {}
                this.savedFieldProps = Object.assign({}, dbProps, localProps);
            }

            for (const [key, def] of Object.entries(this.fieldDefs)) {
                const props = this.savedFieldProps[key];
                const el = document.getElementById(def.elId);
                if (!el) continue;

                if (props && props.fontSize) {
                    el.style.setProperty('font-size', props.fontSize, 'important');
                    if (key === 'amount') {
                        const remVal = parseFloat(props.fontSize);
                        if (remVal > 2.4) {
                            el.style.setProperty('height', Math.round(remVal * 16.5) + 'px', 'important');
                        } else {
                            el.style.setProperty('height', '44px', 'important');
                        }
                    } else if (key === 'date') {
                        el.style.setProperty('height', '40px', 'important');
                    } else if (key === 'ref-no') {
                        el.style.setProperty('height', '40px', 'important');
                    } else if (key === 'sender-acc' || key === 'receiver-acc' || key === 'receiver') {
                        el.style.setProperty('height', '36px', 'important');
                    }
                }

                if (props && props.color) {
                    el.style.setProperty('color', props.color, 'important');
                    if (key === 'amount') {
                        el.style.setProperty('border-color', props.color, 'important');
                        el.style.setProperty('text-shadow', `0 0 14px ${props.color}88`, 'important');
                    } else if (key === 'ref-no') {
                        el.style.setProperty('border-color', props.color, 'important');
                        el.style.setProperty('box-shadow', `0 0 14px ${props.color}66`, 'important');
                    }
                }

                if (props && props.fontWeight) {
                    el.style.setProperty('font-weight', props.fontWeight, 'important');
                }

                if (props && (props.thousandsSep !== undefined || props.decimals !== undefined)) {
                    this.formatElementValue(key, el, props);
                }
            }
            requestAnimationFrame(() => this.fitOcrDynamicFields());
        },

        closeReviewModal() {
            if (this._cardHoverTimer) { clearTimeout(this._cardHoverTimer); this._cardHoverTimer = null; }
            const hPop = document.getElementById('ocr-card-hover-popover');
            if (hPop) hPop.style.display = 'none';
            const modal = document.getElementById('financial-ocr-review-modal');
            if (modal) {
                modal.style.display = 'none';
            }
            const colMid = document.getElementById('ocr-col-middle');
            if (colMid) colMid.classList.add('ocr-batch-fullheight');
            const expBtn = document.getElementById('btn-ocr-expand-batch');
            if (expBtn) { expBtn.textContent = 'تفاصيل'; expBtn.title = 'إظهار التفاصيل ودلالات الألوان'; }
            // Restore background screen completely
            document.body.classList.remove('ocr-modal-active');
            document.documentElement.classList.remove('ocr-modal-active');
            document.body.style.overflow = '';
            document.documentElement.style.overflow = '';
            if (document.fullscreenElement && document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            }
            this.stopGoldenAutoRefresh();
            if (Array.isArray(this.batchItems) && this.batchItems.length > 0 && this.batchItems.some(it => it && !it.applied)) {
                try { this._lastAppliedBatch = { items: JSON.parse(JSON.stringify(this.batchItems)), index: this.currentBatchIndex || 0, context: Object.assign({}, this.activeContext || {}) }; } catch (_) {}
            }
            this._qrPollBusy = false;
            this._bridgeQueue = [];
            this._bridgeStreamActive = false;
            this.isStreamingInBackground = false;
            this.showLoading(false);
            this.showStreamingIndicator(false, 0, 0);
            this.batchItems = [];
            this.currentBatchIndex = 0;
            this.previewRotation = 0;
            this.resetPreviewZoom();
        },

        cancelAndExitLoading(alsoCloseReview = false) {
            this._bridgeQueue = [];
            this._bridgeStreamActive = false;
            this.isStreamingInBackground = false;
            if (this._bridgeCoalesceTimer) { clearTimeout(this._bridgeCoalesceTimer); this._bridgeCoalesceTimer = null; }
            if (this._bridgeAuditTimer) { clearTimeout(this._bridgeAuditTimer); this._bridgeAuditTimer = null; }
            this.stopGoldenAutoRefresh();
            this.showLoading(false);
            this.showStreamingIndicator(false, 0, 0);
            if (alsoCloseReview || document.getElementById('financial-ocr-review-modal')?.style.display !== 'flex') {
                // حفظ نسخة للرجوع الفوري إلى الشاشة الثلاثية عند الحاجة لأي تعديل
            try {
                this._lastAppliedBatch = {
                    items: JSON.parse(JSON.stringify(this.batchItems || [])),
                    index: this.currentBatchIndex || 0,
                    context: Object.assign({}, this.activeContext || {})
                };
            } catch (_) {}

            this.closeReviewModal();
            }
        },

        // Helper to get active form data
        getCurrentFormData() {
            const docType = document.getElementById('ocr-field-doc-type')?.value || 'bank_transfer';
            const rawAmt = document.getElementById('ocr-field-amount')?.value || '';
            const amount = parseFloat(String(rawAmt).replace(/[^0-9.]/g, '')) || 0;
            const bankName = (document.getElementById('ocr-field-bank-name')?.value || '').trim();
            const refNo = (document.getElementById('ocr-field-ref-no')?.value || '').trim();
            const date = document.getElementById('ocr-field-date')?.value || '';
            const dueDate = document.getElementById('ocr-field-due-date')?.value || date;
            const senderAcc = (document.getElementById('ocr-field-sender-acc')?.value || '').trim();
            const receiverAcc = (document.getElementById('ocr-field-receiver-acc')?.value || '').trim();
            const sender = (document.getElementById('ocr-field-sender')?.value || '').trim();
            const receiver = (document.getElementById('ocr-field-receiver')?.value || '').trim();
            const phone = (document.getElementById('ocr-field-phone')?.value || '').trim();
            const notes = (document.getElementById('ocr-field-notes')?.value || '').trim();
            return {
                doc_type: docType,
                amount: amount,
                bank_name: bankName,
                transaction_ref: refNo,
                cheque_number: refNo,
                date: date,
                due_date: dueDate,
                sender_account: senderAcc,
                receiver_account: receiverAcc,
                sender_name: sender,
                receiver_name: receiver,
                receiver_phone: phone,
                notes: notes
            };
        },

        // 7. Apply Extracted Data to Active Screen (Safe Clean-Only Batch Commit)
        showModernSafetyModal({ title, cleanCount = 0, dupCount = 0, badCount = 0, mode = 'confirm' }) {
            return new Promise(resolve => {
                let ov = document.getElementById('ocr-modern-safety-modal');
                if (ov) ov.remove();
                ov = document.createElement('div');
                ov.id = 'ocr-modern-safety-modal';
                ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.82);backdrop-filter:blur(8px);display:flex;align-items:center;justify-content:center;padding:14px;direction:rtl;font-family:Tajawal,Cairo,sans-serif;';
                const isBlock = (mode === 'block');
                const accent = isBlock ? '#ef4444' : '#10b981';
                ov.innerHTML = `<div style="width:min(94vw,460px);background:linear-gradient(155deg,#0f172a,#1e293b);border:2.2px solid ${accent};border-radius:20px;padding:18px 20px;color:#f8fafc;box-shadow:0 24px 60px rgba(0,0,0,0.85),0 0 30px ${isBlock?'rgba(239,68,68,0.35)':'rgba(16,185,129,0.3)'};">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid rgba(148,163,184,0.2);">
                        <div style="width:42px;height:42px;border-radius:12px;background:${isBlock?'rgba(239,68,68,0.2)':'rgba(16,185,129,0.2)'};border:1.5px solid ${accent};display:flex;align-items:center;justify-content:center;font-size:1.35rem;">${isBlock?'🚫':'🛡️'}</div>
                        <div><div style="font-size:1.08rem;font-weight:900;color:#fff;">${title}</div><div style="font-size:0.76rem;color:#94a3b8;font-weight:700;">فحص الاعتماد الذكي وحماية القيود المالية</div></div>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px;">
                        ${cleanCount > 0 ? `<div style="display:flex;justify-content:space-between;align-items:center;padding:9px 12px;border-radius:12px;background:rgba(16,185,129,0.16);border:1.5px solid #10b981;color:#a7f3d0;font-weight:900;font-size:0.9rem;"><span>✅ سندات سليمة جاهزة للاعتماد</span><span style="background:#059669;color:#fff;padding:2px 10px;border-radius:999px;font-size:0.86rem;">${cleanCount} سند</span></div>` : ''}
                        ${dupCount > 0 ? `<div style="display:flex;justify-content:space-between;align-items:center;padding:9px 12px;border-radius:12px;background:rgba(239,68,68,0.16);border:1.5px solid #ef4444;color:#fecaca;font-weight:900;font-size:0.88rem;"><span>🚨 إشعارات مكررة مستبعدة تلقائياً</span><span style="background:#dc2626;color:#fff;padding:2px 10px;border-radius:999px;font-size:0.84rem;">${dupCount} مكرر</span></div>` : ''}
                        ${badCount > 0 ? `<div style="display:flex;justify-content:space-between;align-items:center;padding:9px 12px;border-radius:12px;background:rgba(245,158,11,0.16);border:1.5px solid #f59e0b;color:#fde68a;font-weight:900;font-size:0.88rem;"><span>⚠️ مستندات غير واضحة / غير مالية مستبعدة</span><span style="background:#d97706;color:#fff;padding:2px 10px;border-radius:999px;font-size:0.84rem;">${badCount} مستند</span></div>` : ''}
                    </div>
                    <div style="display:flex;gap:8px;">
                        ${isBlock
                            ? `<button type="button" id="ocr-saf-ok" style="flex:1;height:42px;border:none;border-radius:12px;background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;font-weight:900;font-size:0.94rem;cursor:pointer;">حسناً، مراجعة وتصحيح</button>`
                            : `<button type="button" id="ocr-saf-ok" style="flex:1.5;height:42px;border:none;border-radius:12px;background:linear-gradient(135deg,#10b981,#059669);color:#fff;font-weight:900;font-size:0.94rem;cursor:pointer;box-shadow:0 6px 20px rgba(16,185,129,0.4);">✅ اعتماد السليمة (${cleanCount})</button><button type="button" id="ocr-saf-no" style="flex:1;height:42px;border:1.5px solid rgba(148,163,184,0.35);border-radius:12px;background:rgba(255,255,255,0.06);color:#e2e8f0;font-weight:800;font-size:0.9rem;cursor:pointer;">✕ تراجع</button>`}
                    </div>
                </div>`;
                document.body.appendChild(ov);
                const done = (v) => { ov.remove(); resolve(v); };
                ov.querySelector('#ocr-saf-ok').onclick = () => done(true);
                if (ov.querySelector('#ocr-saf-no')) ov.querySelector('#ocr-saf-no').onclick = () => done(false);
            });
        },

        async applyToActiveScreen() {
            this.syncCurrentItemFromForm();

            // Strict Accounting Safety Lock: Strictly block premature commits while background scan is in progress
            if (this.isStreamingInBackground) {
                this.playWarningBeep();
                this.showToast(`🛡️ صمام الأمان المحاسبي مفعل: لا يمكن اعتماد أو تفريغ السند حتى اكتمال فحص جميع المستندات في الخلفية (${this.batchItems.length} من ${this.totalFilesCount || this.batchItems.length}) لمنع أي إسقاط مالي!`, 'warning');
                return;
            }

            const allItems = (this.batchItems && this.batchItems.length > 0)
                ? this.batchItems
                : [{ data: this.getCurrentFormData() }];

            // Strict Accounting Safety Filter: Strictly segregate clean items from duplicates, unapproved, unclear, and non-financial docs
            const cleanItems = [];
            const duplicateItems = [];
            const unapprovedOrUnclearItems = [];
            const nonFinancialItems = unapprovedOrUnclearItems;

            allItems.forEach((it, idx) => {
                const doc = it.data;
                const isNonFin = !!(doc.is_non_financial || doc.doc_type === 'non_financial');
                const amt = parseFloat(doc.amount) || 0;
                const isAmtZero = (amt <= 0);
                const ref = (doc.transaction_ref || doc.cheque_number || '').trim();
                const res = this.validateReference(ref, idx);

                if (isNonFin || isAmtZero) {
                    unapprovedOrUnclearItems.push({
                        doc,
                        reason: doc.rejection_reason || (isAmtZero ? 'المستند غير واضح، المبلغ غير ظاهر (0.00 SDG)' : 'مستند غير معتمد أو صورة غير مالية')
                    });
                } else if (!res.valid && res.isDuplicate) {
                    duplicateItems.push({ doc, reason: res.message });
                } else {
                    cleanItems.push(doc);
                }
            });

            // Absolute Accounting Blocker: If NO clean items exist in batch, prevent save
            // "وزر اعتماد لا يعتمد، أي لا يعتمد في هذه الحالة نهائيا"
            if (cleanItems.length === 0) {
                this.playWarningBeep();
                await this.showModernSafetyModal({ title: 'لا توجد سندات مكتملة للاعتماد', cleanCount: 0, dupCount: duplicateItems.length, badCount: unapprovedOrUnclearItems.length, mode: 'block' });
                return;
            }

            if (duplicateItems.length > 0 || unapprovedOrUnclearItems.length > 0) {
                const ok = await this.showModernSafetyModal({ title: 'صمام الأمان المحاسبي الذكي', cleanCount: cleanItems.length, dupCount: duplicateItems.length, badCount: unapprovedOrUnclearItems.length, mode: 'confirm' });
                if (!ok) return;
            }

            const target = this.activeContext.target || 'purchase';

            if (target === 'purchase') {
                this.applyBatchToPurchase(cleanItems);
            } else if (target === 'sales') {
                this.applyBatchToDirectSales(cleanItems);
            } else if (target === 'multi') {
                this.applyBatchToMultiPayment(cleanItems);
            } else if (target === 'inbound_pending' || !document.getElementById('transfers-container')) {
                await this.applyBatchToInboundPending(cleanItems);
                return;
            } else {
                this.applyBatchToSinglePayment(cleanItems);
            }

            // حفظ نسخة للرجوع الفوري إلى الشاشة الثلاثية عند الحاجة لأي تعديل
            try {
                this._lastAppliedBatch = {
                    items: JSON.parse(JSON.stringify(this.batchItems || [])),
                    index: this.currentBatchIndex || 0,
                    context: Object.assign({}, this.activeContext || {})
                };
            } catch (_) {}

            this.closeReviewModal();
            this.playSuccessSound();
            let toastMsg = `✅ تم حفظ واعتماد (${cleanItems.length}) سنداً سليماً بنجاح!`;
            if (duplicateItems.length > 0) {
                toastMsg += ` (تم استبعاد وحظر ${duplicateItems.length} مكرر)`;
            }
            if (unapprovedOrUnclearItems.length > 0) {
                toastMsg += ` (تم استبعاد وحظر ${unapprovedOrUnclearItems.length} غير معتمد)`;
            }
            this.showToast(toastMsg, 'success');
        },

        // Apply only the currently viewed item in the batch
        applyCurrentItemOnly() {
            if (this.isStreamingInBackground) {
                this.playWarningBeep();
                this.showToast(`🛡️ يرجى الانتظار بضع ثوانٍ حتى اكتمال فحص الدفعة بالكامل قبل اعتماد وتفريغ أي مستند!`, 'warning');
                return;
            }

            this.syncCurrentItemFromForm();
            const currentItem = (this.batchItems && this.batchItems[this.currentBatchIndex])
                ? this.batchItems[this.currentBatchIndex].data
                : this.getCurrentFormData();

            const isNonFin = !!(currentItem.is_non_financial || currentItem.doc_type === 'non_financial');
            const amt = parseFloat(currentItem.amount) || 0;
            const isZeroAmt = (amt <= 0);

            // زر اعتماد لا يعتمد، أي لا يعتمد في هذه الحالة نهائياً
            if (isNonFin || isZeroAmt) {
                this.playWarningBeep();
                const reason = currentItem.rejection_reason || (isZeroAmt ? 'المستند غير واضح، المبلغ غير ظاهر (0.00 SDG)' : 'صورة سيارة أو مستند غير مالي');
                alert(`🚫 حظر محاسبي قطعي:\n\nزر الاعتماد لا يعتمد هذا المستند نهائياً (المبلغ غير ظاهر أو المستند غير مالي) لحماية الحسابات المالية!\n\nسبب الحظر:\n• ${reason}\n\nيجب استبعاد هذا المستند أو إدخال المبلغ وتصحيح البيانات يدوياً في النموذج قبل الاعتماد.`);
                return;
            }

            const ref = (currentItem.transaction_ref || currentItem.cheque_number || '').trim();
            const res = this.validateReference(ref, this.currentBatchIndex);
            if (!res.valid && res.isDuplicate) {
                this.playWarningBeep();
                const refEl = document.getElementById('ocr-field-ref');
                const dupMsg = (window.ElsajanaAccountingBrain && window.ElsajanaAccountingBrain.BANKAK_DUP_MSG)
                    ? window.ElsajanaAccountingBrain.BANKAK_DUP_MSG
                    : 'أمسك عندك! إشعار بنكك دا دخل الخزنة قبل كدا.. الموية ما بتمر من تحتنا مرتين!';
                if (window.ElsajanaAccountingBrain && typeof window.ElsajanaAccountingBrain.shakeAndFocus === 'function') {
                    window.ElsajanaAccountingBrain.shakeAndFocus(refEl, dupMsg, 'error', 5800);
                } else {
                    alert(dupMsg);
                }
                return;
            }

            if (!res.valid && res.isShort) {
                if (!confirm(`⚠️ تنبيه:\n${res.message}\n\nهل تريد اعتماد وتفريغ هذا المستند على أي حال؟`)) {
                    return;
                }
            }

            const target = this.activeContext.target || 'purchase';

            if (target === 'purchase') {
                this.applyBatchToPurchase([currentItem]);
            } else if (target === 'sales') {
                this.applyBatchToDirectSales([currentItem]);
            } else if (target === 'multi') {
                this.applyBatchToMultiPayment([currentItem]);
            } else if (target === 'inbound_pending' || !document.getElementById('transfers-container')) {
                this.applyBatchToInboundPending([currentItem]);
                return;
            } else {
                this.applyBatchToSinglePayment([currentItem]);
            }

            this.deleteCurrentItem();
            this.playSuccessSound();
        },

        // Reopen the last reviewed batch directly in the 3-Column Modal
        reopenLastBatch() {
            const snap = this._lastAppliedBatch;
            const list = (this.batchItems && this.batchItems.length) ? this.batchItems : (snap?.items || []);
            if (!list.length) {
                this.showToast('ℹ️ لا توجد دفعة إشعارات سابقة مفتوحة حالياً — امسح إشعاراً أولاً ثم يمكنك الرجوع إليه هنا.', 'info');
                return;
            }
            if (!this.batchItems || !this.batchItems.length) {
                this.batchItems = JSON.parse(JSON.stringify(list));
                if (snap?.context) this.activeContext = Object.assign({}, snap.context);
                this.currentBatchIndex = Math.min(snap?.index || 0, this.batchItems.length - 1);
            }
            const modal = document.getElementById('financial-ocr-review-modal');
            if (modal) { modal.style.display = 'flex'; modal.style.zIndex = '2147483640'; }
            this.renderBatchTabs();
            this.loadBatchItem(this.currentBatchIndex || 0);
            this.showToast('↩️ تم الرجوع إلى الشاشة الثلاثية بنجاح — يمكنك مراجعة أو تعديل أي إشعار.', 'info');
        },

        // Interactive Crop-and-Copy Text/Number Directly From the Receipt Image (نسخ من الصورة بالماوس)
        startImageTextCopySelection() {
            const col = document.getElementById('ocr-col-image');
            const img = document.getElementById('ocr-preview-img');
            if (!col || !img || !img.src || img.src.startsWith('data:image/gif;base64,R0lGODlhAQAB')) {
                this.showToast('⚠️ لا توجد صورة إشعار معروضة حالياً.', 'warning');
                return;
            }
            const oldOv = document.getElementById('ocr-crop-copy-overlay');
            if (oldOv) { oldOv.remove(); return; }
            const ov = document.createElement('div');
            ov.id = 'ocr-crop-copy-overlay';
            ov.style.cssText = 'position:absolute;inset:0;z-index:40;cursor:crosshair;background:rgba(2,6,23,0.22);user-select:none;';
            const hint = document.createElement('div');
            hint.style.cssText = 'position:absolute;bottom:10px;left:50%;transform:translateX(-50%);background:rgba(15,23,42,0.95);border:1.5px solid #fbbf24;color:#fef08a;padding:6px 14px;border-radius:10px;font-size:0.84rem;font-weight:900;pointer-events:none;white-space:nowrap;';
            hint.textContent = '✂️ اسحب بالماوس حول رقم العملية أو أي نص لنسخه فوراً (Esc للإلغاء)';
            const box = document.createElement('div');
            box.style.cssText = 'position:absolute;display:none;border:2px solid #34d399;background:rgba(16,185,129,0.2);box-shadow:0 0 12px rgba(16,185,129,0.7);pointer-events:none;';
            ov.appendChild(hint); ov.appendChild(box); col.appendChild(ov);
            let sx = 0, sy = 0, drawing = false;
            const onKey = (e) => { if (e.key === 'Escape') cleanup(); };
            const cleanup = () => { document.removeEventListener('keydown', onKey); ov.remove(); };
            document.addEventListener('keydown', onKey);
            ov.onmousedown = (e) => {
                const r = ov.getBoundingClientRect();
                sx = e.clientX - r.left; sy = e.clientY - r.top; drawing = true;
                box.style.left = sx + 'px'; box.style.top = sy + 'px'; box.style.width = '0px'; box.style.height = '0px'; box.style.display = 'block';
            };
            ov.onmousemove = (e) => {
                if (!drawing) return;
                const r = ov.getBoundingClientRect();
                const cx = e.clientX - r.left, cy = e.clientY - r.top;
                box.style.left = Math.min(sx, cx) + 'px'; box.style.top = Math.min(sy, cy) + 'px';
                box.style.width = Math.abs(cx - sx) + 'px'; box.style.height = Math.abs(cy - sy) + 'px';
            };
            ov.onmouseup = async (e) => {
                if (!drawing) return; drawing = false;
                const rOv = ov.getBoundingClientRect(), rImg = img.getBoundingClientRect();
                const x1 = Math.min(sx, e.clientX - rOv.left) + rOv.left, y1 = Math.min(sy, e.clientY - rOv.top) + rOv.top;
                const w = Math.abs((e.clientX - rOv.left) - sx), h = Math.abs((e.clientY - rOv.top) - sy);
                cleanup();
                if (w < 12 || h < 8 || !img.naturalWidth || !rImg.width) return;
                const scaleX = img.naturalWidth / rImg.width, scaleY = img.naturalHeight / rImg.height;
                const cx = Math.max(0, (x1 - rImg.left) * scaleX), cy = Math.max(0, (y1 - rImg.top) * scaleY);
                const cw = Math.min(img.naturalWidth - cx, w * scaleX), ch = Math.min(img.naturalHeight - cy, h * scaleY);
                if (cw < 8 || ch < 6) return;
                const cv = document.createElement('canvas'); cv.width = Math.max(240, Math.round(cw * 2)); cv.height = Math.max(60, Math.round(ch * 2));
                const ctx = cv.getContext('2d');
                ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, cv.width, cv.height);
                ctx.drawImage(img, cx, cy, cw, ch, 0, 0, cv.width, cv.height);
                const cropB64 = cv.toDataURL('image/jpeg', 0.94);
                this.showToast('⏳ جاري قراءة ونسخ الجزء المحدد من الصورة...', 'info', 2500);
                try {
                    const res = await fetch('api/ocr-financial.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ image: cropB64, copy_snippet: true }) });
                    const d = await res.json();
                    const txt = String(d?.snippet_text || '').trim();
                    if (!txt) { this.showToast('⚠️ لم يتم التقاط نص واضح في المربع المحدد — حاول تحديد مربع أوسع قليلاً.', 'warning'); return; }
                    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(txt).catch(() => {});
                    let bar = document.getElementById('ocr-copied-snippet-bar');
                    if (bar) bar.remove();
                    bar = document.createElement('div'); bar.id = 'ocr-copied-snippet-bar';
                    bar.style.cssText = 'position:absolute;bottom:10px;left:10px;right:10px;z-index:35;background:rgba(2,6,23,0.95);border:1.8px solid #34d399;border-radius:10px;padding:8px 12px;display:flex;align-items:center;justify-content:space-between;gap:8px;direction:rtl;box-shadow:0 8px 25px rgba(0,0,0,0.7);';
                    bar.innerHTML = `<span style="color:#a7f3d0;font-weight:900;font-size:0.86rem;">✅ تم النسخ: <b dir="ltr" style="color:#fde047;user-select:all;padding:2px 6px;background:rgba(255,255,255,0.08);border-radius:5px;">${txt.replace(/</g,'&lt;')}</b></span><div style="display:flex;gap:6px;"><button type="button" id="ocr-snip-paste-ref" style="padding:5px 10px;border-radius:7px;background:#059669;border:1px solid #34d399;color:#fff;font-weight:900;font-size:0.8rem;cursor:pointer;">📥 لصق في رقم العملية</button><button type="button" onclick="this.closest('#ocr-copied-snippet-bar').remove()" style="padding:5px 9px;border-radius:7px;background:#334155;border:none;color:#fff;font-weight:900;cursor:pointer;">✕</button></div>`;
                    col.appendChild(bar);
                    const pBtn = bar.querySelector('#ocr-snip-paste-ref');
                    if (pBtn) pBtn.onclick = () => {
                        const refEl = document.getElementById('ocr-field-ref');
                        if (refEl) { refEl.value = txt; refEl.dispatchEvent(new Event('input', { bubbles: true })); }
                        this.syncCurrentItemFromForm(); this.renderBatchTabs();
                        bar.remove();
                        this.showToast('✅ تم وضع الرقم المنسوخ في خانة رقم العملية!', 'success');
                    };
                } catch (_) { this.showToast('⚠️ تعذر استخراج النص من الجزء المحدد.', 'error'); }
            };
        },

        // Open WhatsApp Inbound Pending Receipts directly inside the 3-Column Review Modal (Max 20/batch)
        _resolveInboundCustomerByPhoneOrPin(r) {
            const getTK = window.getTenantKey || (k => k);
            let custs = [];
            try { custs = JSON.parse(localStorage.getItem(getTK('erp_customers_v1')) || '[]'); } catch (_) {}
            if (!Array.isArray(custs) || !custs.length) {
                try {
                    const accs = Array.isArray(window.ACCOUNTS) ? window.ACCOUNTS : [];
                    custs = accs.filter(a => a && (a.type === 'customer' || String(a.id || '').startsWith('cust-')));
                } catch (_) {}
            }
            const cleanDigits = s => String(s || '').replace(/\D+/g, '');
            const tail9 = s => { const d = cleanDigits(s); return d.length >= 9 ? d.slice(-9) : d; };
            const phoneT = tail9(r.customer_phone || '');
            let matched = null, matchVia = '';
            // 1) مطابقة تلقائية برقم الواتساب المسجل
            if (phoneT.length >= 8) {
                matched = custs.find(c => {
                    if (!c || c.deleted) return false;
                    const pool = [c.phone, c.whatsapp, c.mobile, c.phone2, c.altPhone, ...(Array.isArray(c.phones) ? c.phones : [])];
                    return pool.some(p => { const pt = tail9(p); return pt.length >= 8 && pt === phoneT; });
                });
                if (matched) matchVia = 'phone';
            }
            // 2) إذا الرقم غير مسجل: مطابقة تلقائية بالباسورد السري أو الكود في الملاحظات/الرسالة
            if (!matched) {
                const hay = [r.notes, r.caption, r.whatsapp_caption, r.customer_name, r.sender_name].filter(Boolean).join(' ');
                const tokens = Array.from(new Set((hay.match(/[A-Za-z0-9#]{2,18}/g) || []).map(x => x.replace(/^#/, '').toLowerCase())));
                if (tokens.length) {
                    matched = custs.find(c => {
                        if (!c || c.deleted) return false;
                        const pins = [c.secretPin, c.pin, c.whatsappPin, c.waPin, c.password, c.secretCode, c.code]
                            .map(v => String(v || '').trim().replace(/^#/, '').toLowerCase())
                            .filter(v => v.length >= 2);
                        return pins.some(p => tokens.includes(p));
                    });
                    if (matched) matchVia = 'pin';
                }
            }
            // 3) مطابقة بمعرف العميل المخزن مسبقاً من الخادم
            if (!matched && r.customer_id) {
                const cidClean = String(r.customer_id).replace(/^cust-/, '');
                matched = custs.find(c => c && !c.deleted && (String(c.id) === String(r.customer_id) || String(c.id).replace(/^cust-/, '') === cidClean));
                if (matched) matchVia = 'id';
            }
            const cleanFallbackName = String(r.customer_name || '').replace(/^[🏦🚚👥🗄️🏬💸👔👤]+\s*/, '').trim();
            return {
                id: matched ? String(matched.id) : String(r.customer_id || ''),
                name: matched ? String(matched.name || cleanFallbackName) : cleanFallbackName,
                via: matchVia
            };
        },

        openInboundPendingBatch(pendingList, opts = {}) {
            if (!Array.isArray(pendingList) || !pendingList.length) return;
            const capped = pendingList.slice(0, 100);
            this.activeContext = { target: 'inbound_pending', tenantId: opts.tenantId || '', customerId: opts.customerId || '', customerName: opts.customerName || '', uniformBankId: opts.uniformBankId || '', uniformBankName: opts.uniformBankName || '' };
            let autoMatchedCount = 0;
            this.batchItems = capped.map((r, idx) => {
                const imgUrl = r.receipt_image ? (String(r.receipt_image).startsWith('http') || String(r.receipt_image).startsWith('data:') ? r.receipt_image : String(r.receipt_image).replace(/^\/+/, '')) : '';
                const amt = parseFloat(r.amount) || 0;
                const ref = String(r.transfer_no || '').trim();
                const isDup = (r.status === 'duplicate_rejected' || r.issue_reason === 'duplicate');
                const fraudScore = parseInt(r.forgery_score || r.tampering_score || 0) || 0;
                const resolvedCust = this._resolveInboundCustomerByPhoneOrPin(r);
                if (resolvedCust.name) autoMatchedCount++;
                const rawRecDt = String(r.receipt_date || r.transfer_date || '').trim();
                const dtParts = rawRecDt.split(/\s+/);
                const exactDate = (dtParts[0] && /^20\d{2}-\d{2}-\d{2}$/.test(dtParts[0])) ? dtParts[0] : '';
                const exactTime = (dtParts[1] && /^\d{1,2}:\d{2}(:\d{2})?$/.test(dtParts[1])) ? dtParts[1] : '';
                const dObj = {
                    inbound_receipt_id: Number(r.id),
                    voucher_no: String(r.voucher_no || '').trim(),
                    doc_type: 'bank_transfer',
                    bank_name: r.bank_name || 'بنك الخرطوم',
                    app_name: r.bank_name || '',
                    bank_code: r.bank_code || opts.uniformBankId || '',
                    transaction_ref: ref,
                    amount: amt,
                    currency: r.currency || 'SDG',
                    date: exactDate,
                    time: exactTime,
                    customer_id: resolvedCust.id,
                    customer_name: resolvedCust.name,
                    customer_match_via: resolvedCust.via,
                    sender_name: resolvedCust.name || '',
                    receiver_name: resolvedCust.name || '',
                    receiver_phone: r.customer_phone || '',
                    notes: r.notes || '',
                    is_duplicate_in_db: isDup,
                    is_cropped: (!ref && amt > 0),
                    ref_missing: (!ref && amt > 0),
                    tampering_score: fraudScore,
                    is_suspicious: fraudScore >= 35,
                    fraud_checked: fraudScore > 0
                };
                const tabLbl = resolvedCust.name ? `${resolvedCust.name} (#${r.id})` : `إشعار واتساب #${r.id}`;
                return { id: 'inb_' + r.id + '_' + idx, fileName: tabLbl, base64: imgUrl, data: dObj, originalData: JSON.parse(JSON.stringify(dObj)), applied: false };
            });
            this.currentBatchIndex = 0;
            const modal = document.getElementById('financial-ocr-review-modal');
            if (modal) {
                modal.style.display = 'flex';
                modal.style.zIndex = '2147483640';
            }
            const firstMatched = this.batchItems.find(x => x?.data?.customer_name) || this.batchItems[0];
            const initFromId = opts.customerId || firstMatched?.data?.customer_id || '';
            const initFromName = opts.customerName || firstMatched?.data?.customer_name || '';
            const initToId = opts.uniformBankId || firstMatched?.data?.bank_code || '';
            const initToName = opts.uniformBankName || firstMatched?.data?.bank_name || 'بنك الخرطوم';
            this.sync3ColFromToBar(initFromId, initFromName, initToId, initToName);
            this.renderBatchTabs();
            this.selectBatchItem(0);
            this.showToast(`🔍 تم فتح (${capped.length}) إشعار للعميل (${initFromName || 'محدد'}) في الفحص الثلاثي.`, 'info', 3500);
        },

        sync3ColFromToBar(fromId = '', fromName = '', toId = '', toName = '') {
            const oldDd = document.getElementById('ocr-3col-acc-dd');
            if (oldDd) oldDd.remove();
            const fIdEl = document.getElementById('ocr-3col-from-id'), fNmEl = document.getElementById('ocr-3col-from-name');
            const tIdEl = document.getElementById('ocr-3col-to-id'), tNmEl = document.getElementById('ocr-3col-to-name');
            if (fIdEl) fIdEl.value = fromId || '';
            if (fNmEl) fNmEl.value = fromName || 'غير محدد';
            if (tIdEl) tIdEl.value = (toId && toId !== '170') ? toId : '';
            if (tNmEl) tNmEl.value = toName || 'بنك الخرطوم';
        },

        loadBatchItem(index) {
            return this.selectBatchItem(index);
        },

        async applyBatchToInboundPending(items) {
            if (!Array.isArray(items) || !items.length) return;
            const barFromId = (document.getElementById('ocr-3col-from-id')?.value || '').trim();
            const barFromName = (document.getElementById('ocr-3col-from-name')?.value || '').trim();
            const barToId = (document.getElementById('ocr-3col-to-id')?.value || '').trim();
            const barToName = (document.getElementById('ocr-3col-to-name')?.value || '').trim();
            const tId = this.activeContext?.tenantId || (window.InboundBankakManager && window.InboundBankakManager.getActiveTenantId ? window.InboundBankakManager.getActiveTenantId() : '');
            for (const it of items) {
                const rid = Number(it.inbound_receipt_id || 0);
                if (!rid) continue;
                const fullDt = (it.date || '') + (it.date && it.time ? (' ' + it.time) : '');
                try {
                    await fetch('api/inbound_receipts.php?action=update_receipt&tenant_id=' + encodeURIComponent(tId), {
                        method: 'POST', headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: rid, amount: parseFloat(it.amount) || 0, transfer_no: String(it.transaction_ref || '').trim(), bank_name: barToName || it.bank_name || '', receipt_date: fullDt, customer_id: barFromId || it.customer_id || '', customer_name: barFromName || it.sender_name || it.customer_name || '' })
                    });
                } catch (_) {}
            }
            const mapped = items.map(it => ({
                id: Number(it.inbound_receipt_id || 0),
                customer_id: barFromId || it.customer_id || this.activeContext?.customerId || (this.activeSessionBinding && this.activeSessionBinding.fromId) || '',
                customer_name: barFromName || it.customer_name || it.sender_name || this.activeContext?.customerName || (this.activeSessionBinding && this.activeSessionBinding.fromName) || '',
                bank_code: barToId || it.bank_code || this.activeContext?.uniformBankId || (this.activeSessionBinding && this.activeSessionBinding.toId) || '',
                bank_name: barToName || it.bank_name || this.activeContext?.uniformBankName || (this.activeSessionBinding && this.activeSessionBinding.toName) || 'بنك الخرطوم',
                amount: parseFloat(it.amount) || 0,
                transfer_no: String(it.transaction_ref || '').trim(),
                receipt_date: (it.date || '') + (it.date && it.time ? (' ' + it.time) : ''),
                notes: it.notes || '',
                receipt_image: it.receipt_image || ''
            }));
            this.closeReviewModal();
            if (window.InboundBankakManager && typeof window.InboundBankakManager.routeReceiptsToFinancialMovement === 'function') {
                window.InboundBankakManager.routeReceiptsToFinancialMovement(mapped);
                return;
            }
            const f0 = mapped[0] || {};
            sessionStorage.setItem('magaies_scp_inbound_queue_v1', JSON.stringify({ step: 0, total: 1, groups: [{ key: 'c0', customerId: f0.customer_id || '', customerName: f0.customer_name || '', displayName: f0.customer_name || 'عميل', bankId: f0.bank_code || '', bankName: f0.bank_name || 'بنك الخرطوم', items: mapped }], ts: Date.now() }));
            window.location.href = 'single-cash-payment.php?type=receipt&from_inbound=1';
        },

        // Purchase Invoice Handler (Creates N Separate Distinct Rows in Purchase Screen)
        applyBatchToPurchase(items) {
            if (!Array.isArray(items)) items = [items];
            let chequeCount = 0;
            let bankCount = 0;
            let totalAmount = 0;

            const activateSection = (secName) => {
                const btn = document.getElementById('toggle-' + secName);
                if (btn && !btn.classList.contains('active')) {
                    btn.click();
                }
            };

            const cheques = items.filter(d => d.doc_type === 'cheque');
            const transfers = items.filter(d => d.doc_type !== 'cheque');

            // 1. Discharge Bank Transfers into separate rows
            if (transfers.length > 0) {
                activateSection('bank');
                const btList = document.getElementById('bank-transfers-list');
                if (btList) {
                    // Remove any blank placeholder rows
                    const existingRows = Array.from(btList.querySelectorAll('.payment-row-item'));
                    existingRows.forEach(row => {
                        const amtIn = row.querySelector('.bt-amount-input');
                        const val = amtIn ? parseFloat(amtIn.value) : 0;
                        const refIn = row.querySelector('.bt-ref-input');
                        if ((!val || val <= 0) && (!refIn || !refIn.value.trim())) {
                            row.remove();
                        }
                    });

                    // Append each transfer into its own separate row
                    transfers.forEach(doc => {
                        bankCount++;
                        const amt = parseFloat(doc.amount) || 0;
                        totalAmount += amt;

                        if (typeof window.addBankTransferRow === 'function') {
                            window.addBankTransferRow({
                                amount: amt,
                                bankName: doc.bank_name || '',
                                reference: doc.transaction_ref || '',
                                notes: doc.notes || ''
                            });

                            const lastRow = btList.querySelector('.payment-row-item:last-child');
                            if (lastRow) {
                                const bSel = lastRow.querySelector('.bt-bank-select');
                                if (bSel && doc.bank_name) this.selectBankOptionByName(bSel, doc.bank_name);
                            }
                        }
                    });
                }
            }

            // 2. Discharge Cheques into separate rows
            if (cheques.length > 0) {
                activateSection('cheque');
                const chList = document.getElementById('cheques-list');
                if (chList) {
                    // Remove any blank placeholder rows
                    const existingRows = Array.from(chList.querySelectorAll('.payment-row-item'));
                    existingRows.forEach(row => {
                        const amtIn = row.querySelector('.ch-amount-input');
                        const val = amtIn ? parseFloat(amtIn.value) : 0;
                        const noIn = row.querySelector('.ch-no-input');
                        if ((!val || val <= 0) && (!noIn || !noIn.value.trim())) {
                            row.remove();
                        }
                    });

                    // Append each cheque into its own separate row
                    cheques.forEach(doc => {
                        chequeCount++;
                        const amt = parseFloat(doc.amount) || 0;
                        totalAmount += amt;

                        if (typeof window.addChequeRow === 'function') {
                            window.addChequeRow({
                                amount: amt,
                                bankName: doc.bank_name || '',
                                chequeNo: doc.cheque_number || doc.transaction_ref || '',
                                dueDate: doc.due_date || doc.date || '',
                                notes: doc.notes || ''
                            });

                            const lastRow = chList.querySelector('.payment-row-item:last-child');
                            if (lastRow) {
                                const bSel = lastRow.querySelector('.ch-bank-select');
                                if (bSel && doc.bank_name) this.selectBankOptionByName(bSel, doc.bank_name);
                            }
                        }
                    });
                }
            }

            if (typeof window.onPaymentAmountInput === 'function') {
                window.onPaymentAmountInput();
            }
            if (typeof window.autoResolveMyBanksHeader === 'function' && items.length > 0) {
                window.autoResolveMyBanksHeader(items.map(d => d.bank_name || d.app_name || ''));
            }
            if (typeof window.recalcPaymentSummary === 'function') {
                window.recalcPaymentSummary();
            }
            if (window.MagaiesSettlementEngine && typeof window.MagaiesSettlementEngine.scanAndBind === 'function') {
                setTimeout(() => window.MagaiesSettlementEngine.scanAndBind(), 60);
            }

            const summaryParts = [];
            if (chequeCount > 0) summaryParts.push(`${chequeCount} شيك`);
            if (bankCount > 0) summaryParts.push(`${bankCount} تحويل بنكي`);
            const summaryStr = summaryParts.join(' و ') || `${items.length} مستند`;

            this.showToast(`✅ تم تفريغ ${summaryStr} في ${items.length} أسطر منفصلة بنجاح (الإجمالي: ${Math.round(totalAmount).toLocaleString('en-US')} ج.س)`, 'success');
        },

        applyToPurchase(doc) {
            this.applyBatchToPurchase([doc]);
        },

        // Direct Sales Handler (Creates N Separate Distinct Rows in Direct Sales Screen)
        applyBatchToDirectSales(items) {
            if (!Array.isArray(items)) items = [items];
            let chequeCount = 0;
            let bankCount = 0;
            let totalAmount = 0;

            const activateSection = (secName) => {
                if (typeof window.togglePaymentSection === 'function') {
                    window.togglePaymentSection(secName);
                }
            };

            const cheques = items.filter(d => d.doc_type === 'cheque');
            const transfers = items.filter(d => d.doc_type !== 'cheque');

            // 1. Bank Transfers
            if (transfers.length > 0) {
                activateSection('bank');
                const btList = document.getElementById('bank-transfers-list');
                if (btList) {
                    const existingRows = Array.from(btList.querySelectorAll('.payment-row-item'));
                    existingRows.forEach(row => {
                        const amtIn = row.querySelector('.bt-amount-input');
                        const val = amtIn ? parseFloat(amtIn.value) : 0;
                        const refIn = row.querySelector('.bt-ref-input');
                        if ((!val || val <= 0) && (!refIn || !refIn.value.trim())) {
                            row.remove();
                        }
                    });

                    transfers.forEach(doc => {
                        bankCount++;
                        const amt = parseFloat(doc.amount) || 0;
                        totalAmount += amt;

                        if (typeof window.addBankTransferRow === 'function') {
                            window.addBankTransferRow({
                                amount: amt,
                                bankName: doc.bank_name || '',
                                reference: doc.transaction_ref || '',
                                notes: doc.notes || ''
                            });

                            const lastRow = btList.querySelector('.payment-row-item:last-child');
                            if (lastRow) {
                                const bSel = lastRow.querySelector('.bt-bank-select');
                                if (bSel && doc.bank_name) this.selectBankOptionByName(bSel, doc.bank_name);
                            }
                        }
                    });
                }
            }

            // 2. Cheques
            if (cheques.length > 0) {
                activateSection('cheque');
                const chList = document.getElementById('cheques-list');
                if (chList) {
                    const existingRows = Array.from(chList.querySelectorAll('.payment-row-item'));
                    existingRows.forEach(row => {
                        const amtIn = row.querySelector('.ch-amount-input');
                        const val = amtIn ? parseFloat(amtIn.value) : 0;
                        const noIn = row.querySelector('.ch-no-input');
                        if ((!val || val <= 0) && (!noIn || !noIn.value.trim())) {
                            row.remove();
                        }
                    });

                    cheques.forEach(doc => {
                        chequeCount++;
                        const amt = parseFloat(doc.amount) || 0;
                        totalAmount += amt;

                        if (typeof window.addChequeRow === 'function') {
                            window.addChequeRow({
                                amount: amt,
                                bankName: doc.bank_name || '',
                                chequeNo: doc.cheque_number || doc.transaction_ref || '',
                                dueDate: doc.due_date || doc.date || '',
                                notes: doc.notes || ''
                            });

                            const lastRow = chList.querySelector('.payment-row-item:last-child');
                            if (lastRow) {
                                const bSel = lastRow.querySelector('.ch-bank-select');
                                if (bSel && doc.bank_name) this.selectBankOptionByName(bSel, doc.bank_name);
                            }
                        }
                    });
                }
            }

            if (typeof window.onPaymentAmountInput === 'function') {
                window.onPaymentAmountInput();
            }
            if (typeof window.autoResolveMyBanksHeader === 'function' && items.length > 0) {
                window.autoResolveMyBanksHeader(items.map(d => d.bank_name || d.app_name || ''));
            }
            if (typeof window.recalcPaymentSummary === 'function') {
                window.recalcPaymentSummary();
            }
            if (window.MagaiesSettlementEngine && typeof window.MagaiesSettlementEngine.scanAndBind === 'function') {
                setTimeout(() => window.MagaiesSettlementEngine.scanAndBind(), 60);
            }

            const summaryParts = [];
            if (chequeCount > 0) summaryParts.push(`${chequeCount} شيك`);
            if (bankCount > 0) summaryParts.push(`${bankCount} تحويل بنكي`);
            const summaryStr = summaryParts.join(' و ') || `${items.length} مستند`;

            this.showToast(`✅ تم تفريغ ${summaryStr} في ${items.length} أسطر منفصلة بنجاح (الإجمالي: ${Math.round(totalAmount).toLocaleString('en-US')} ج.س)`, 'success');
        },

        applyToDirectSales(doc) {
            this.applyBatchToDirectSales([doc]);
        },

        // Single Cash Payment Handler (Creates N Separate Distinct Rows in Voucher)
        applyBatchToSinglePayment(items) {
            if (!Array.isArray(items)) items = [items];
            if (this.activeSessionBinding && (this.activeSessionBinding.fromId || this.activeSessionBinding.toId)) {
                const sb = this.activeSessionBinding;
                const fromIn = document.getElementById('from-account'), fromSrch = document.getElementById('from-account-search');
                const toIn = document.getElementById('to-account'), toSrch = document.getElementById('to-account-search');
                if (sb.fromId && fromIn) {
                    if (fromSrch && sb.fromName) fromSrch.value = sb.fromName;
                    fromIn.value = sb.fromId;
                    fromIn.dispatchEvent(new Event('change', { bubbles: true }));
                }
                if (sb.toId && toIn) {
                    if (toSrch && sb.toName) toSrch.value = sb.toName;
                    toIn.value = sb.toId;
                    toIn.dispatchEvent(new Event('change', { bubbles: true }));
                }
                if (sb.toName && String(sb.toId || '').startsWith('bank-')) {
                    items.forEach(d => { if (!d.bank_name) d.bank_name = sb.toName; });
                }
            }
            let count = 0;
            let totalAmount = 0;

            const cheques = items.filter(d => d.doc_type === 'cheque');
            const transfers = items.filter(d => d.doc_type !== 'cheque');

            // 1. Transfers — Ensure Bank Transfer section is explicitly OPEN (never toggled off!)
            if (transfers.length > 0) {
                const btnBank = document.getElementById('toggle-bank');
                const btnCash = document.getElementById('toggle-cash');
                if (btnBank && !btnBank.classList.contains('active') && typeof window.togglePaymentSection === 'function') {
                    window.togglePaymentSection('bank');
                } else {
                    if (btnCash) btnCash.classList.remove('active');
                    if (btnBank) btnBank.classList.add('active');
                    const rMob = document.getElementById('radio-mobile'); if (rMob) rMob.checked = true;
                    const cashSec = document.getElementById('pay-cash-section'); if (cashSec) cashSec.style.display = 'none';
                    const bankSec = document.getElementById('pay-bank-section'); if (bankSec) { bankSec.style.display = 'flex'; setTimeout(() => { try { bankSec.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch(_){} }, 80); }
                }
                const container = document.getElementById('transfers-container');
                if (container) {
                    const rows = Array.from(container.querySelectorAll('.transfer-row'));
                    rows.forEach(r => {
                        const amtIn = r.querySelector('.transfer-amount-input');
                        const val = amtIn ? parseFloat(amtIn.value) : 0;
                        const noIn = r.querySelector('.transfer-no-input');
                        if ((!val || val <= 0) && (!noIn || !noIn.value.trim())) {
                            r.remove();
                        }
                    });
                }

                // Apply actual receipt date to voucher date field (never leave today's date when receipt has its own date!)
                const datedDocs = items.map(d => String(d.date || '').trim()).filter(s => /^20\d{2}-\d{2}-\d{2}$/.test(s));
                if (datedDocs.length > 0) {
                    const vDateEl = document.getElementById('voucher-date') || document.getElementById('receipt-date') || document.getElementById('payment-date');
                    if (vDateEl) {
                        vDateEl.value = datedDocs[0];
                        vDateEl.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }
                transfers.forEach(doc => {
                    count++;
                    const amt = parseFloat(doc.amount) || 0;
                    totalAmount += amt;
                    const docDt = String(doc.date || '').trim();
                    const docTm = String(doc.time || '').trim();
                    const dtStamp = (docDt && /^20\d{2}-\d{2}-\d{2}$/.test(docDt)) ? (docTm ? `${docDt} ${docTm}` : docDt) : '';
                    let noteWithDt = String(doc.notes || '').trim();
                    if (dtStamp && !noteWithDt.includes(docDt)) noteWithDt = noteWithDt ? `${noteWithDt} | تاريخ الإشعار: ${dtStamp}` : `تاريخ الإشعار: ${dtStamp}`;
                    if (typeof window.addTransferRow === 'function') {
                        window.addTransferRow(doc.transaction_ref || '', doc.bank_name || '', amt, noteWithDt);
                        const lastTr = document.querySelector('#transfers-container .transfer-row:last-child');
                        if (lastTr && dtStamp) {
                            lastTr.dataset.receiptDate = docDt;
                            lastTr.dataset.receiptTime = docTm;
                        }
                    }
                });
            }

            // 2. Cheques
            if (cheques.length > 0) {
                if (typeof window.togglePaymentSection === 'function') {
                    window.togglePaymentSection('cheque');
                }
                const container = document.getElementById('cheques-container');
                if (container) {
                    const rows = Array.from(container.querySelectorAll('.cheque-row'));
                    rows.forEach(r => {
                        const amtIn = r.querySelector('.cheque-amount-input');
                        const val = amtIn ? parseFloat(amtIn.value) : 0;
                        const noIn = r.querySelector('.cheque-no-input');
                        if ((!val || val <= 0) && (!noIn || !noIn.value.trim())) {
                            r.remove();
                        }
                    });
                }

                cheques.forEach(doc => {
                    count++;
                    const amt = parseFloat(doc.amount) || 0;
                    totalAmount += amt;
                    if (typeof window.addChequeRow === 'function') {
                        window.addChequeRow(doc.bank_name || '', doc.cheque_number || doc.transaction_ref || '', doc.due_date || doc.date || '', amt, doc.notes || '');
                    }
                });
            }

            if (typeof window.autoResolveMyBanksHeader === 'function' && items.length > 0) {
                window.autoResolveMyBanksHeader(items.map(d => d.bank_name || d.app_name || ''));
            }
            if (typeof window.recalcPaymentSummary === 'function') {
                window.recalcPaymentSummary();
            }
            if (window.MagaiesSettlementEngine && typeof window.MagaiesSettlementEngine.scanAndBind === 'function') {
                setTimeout(() => window.MagaiesSettlementEngine.scanAndBind(), 60);
            }

            this.showToast(`✅ تم تفريغ ${count} أسطر في السند بنجاح (الإجمالي: ${Math.round(totalAmount).toLocaleString('en-US')} ج.س)`, 'success');
        },

        applyToSinglePayment(doc) {
            this.applyBatchToSinglePayment([doc]);
        },

        // Multi Cash Payment Handler (Creates N Separate Distinct Rows in Block)
        applyBatchToMultiPayment(items) {
            if (!Array.isArray(items)) items = [items];
            const container = document.getElementById('accounts-blocks-container');
            if (!container) return;

            let targetBlockId = this.activeContext.blockId;
            let targetBlockEl = targetBlockId ? container.querySelector(`.account-block[data-block-id="${targetBlockId}"]`) : null;
            if (!targetBlockEl) {
                const firstBlock = container.querySelector('.account-block');
                if (firstBlock) {
                    targetBlockId = firstBlock.getAttribute('data-block-id');
                    targetBlockEl = firstBlock;
                } else if (typeof window.addAccountBlock === 'function') {
                    window.addAccountBlock();
                    const newBlock = container.querySelector('.account-block:last-child');
                    if (newBlock) {
                        targetBlockId = newBlock.getAttribute('data-block-id');
                        targetBlockEl = newBlock;
                    }
                }
            }

            if (!targetBlockId) {
                this.showToast('تعذر العثور على كتلة حساب لإدراج البيانات فيها', 'error');
                return;
            }

            const getTenantKey = window.getTenantKey || ((k) => k);
            let totalAmount = 0;

            items.forEach(doc => {
                const amt = parseFloat(doc.amount) || 0;
                totalAmount += amt;
                const isCheque = (doc.doc_type === 'cheque');

                // Auto-match Main Bank Account if empty
                const mainAccInput = document.getElementById('main-account');
                const mainAccSearch = document.getElementById('main-account-search');
                if (doc.bank_name && mainAccInput && !mainAccInput.value) {
                    try {
                        const banks = JSON.parse(localStorage.getItem(getTenantKey('erp_banks_v1')) || localStorage.getItem('erp_banks_v1') || '[]');
                        const bClean = String(doc.bank_name).trim();
                        const matchedBank = banks.find(b => b && !b.deleted && ((b.name && b.name.includes(bClean)) || (b.bankName && b.bankName.includes(bClean)) || bClean.includes(b.name || '___')));
                        if (matchedBank) {
                            const bDisplay = matchedBank.bankName || matchedBank.name;
                            const bId = 'bank-' + matchedBank.id;
                            if (mainAccSearch) mainAccSearch.value = bDisplay;
                            mainAccInput.value = bId;
                            mainAccInput.setAttribute('data-id', bId);
                        }
                    } catch (e) {}
                }

                // Auto-match Sub-Account (Customer/Supplier) in Block if empty
                const accSearch = document.getElementById(`account-${targetBlockId}-search`);
                const accHidden = document.getElementById(`account-${targetBlockId}`);
                const accIdInput = document.getElementById(`account-${targetBlockId}-id`);
                const voucherType = document.getElementById('voucher-type')?.value || 'receipt';
                const partyName = (voucherType === 'receipt' ? (doc.sender_name || doc.drawer_name || doc.beneficiary_name) : (doc.beneficiary_name || doc.sender_name || doc.drawer_name)) || '';

                if (partyName && accSearch && !accSearch.value.trim()) {
                    let matchedId = '';
                    let matchedName = partyName.trim();
                    try {
                        const custs = JSON.parse(localStorage.getItem(getTenantKey('erp_customers_v1')) || localStorage.getItem('erp_customers_v1') || '[]');
                        const foundCust = custs.find(c => c && !c.deleted && c.name && (c.name.trim() === matchedName || c.name.includes(matchedName) || matchedName.includes(c.name.trim())));
                        if (foundCust) {
                            matchedId = 'cust-' + foundCust.id;
                            matchedName = foundCust.name;
                        } else {
                            const sups = JSON.parse(localStorage.getItem(getTenantKey('erp_suppliers_v1')) || localStorage.getItem('erp_suppliers_v1') || '[]');
                            const foundSup = sups.find(s => s && !s.deleted && s.name && (s.name.trim() === matchedName || s.name.includes(matchedName) || matchedName.includes(s.name.trim())));
                            if (foundSup) {
                                matchedId = 'supp-' + foundSup.id;
                                matchedName = foundSup.name;
                            }
                        }
                    } catch (e) {}
                    accSearch.value = matchedName;
                    if (accHidden) accHidden.value = matchedId || matchedName;
                    if (accIdInput) accIdInput.value = matchedId || matchedName;
                }

                if (isCheque) {
                    const chBtn = document.getElementById('pm-cheque-' + targetBlockId);
                    if (chBtn && !chBtn.classList.contains('active')) chBtn.click();

                    const chContainer = document.getElementById('cheque-rows-' + targetBlockId);
                    let targetRow = null;
                    if (chContainer) {
                        const existingRows = Array.from(chContainer.querySelectorAll('.cheque-row'));
                        targetRow = existingRows.find(r => {
                            const aVal = parseFloat((r.querySelector('.block-cheque-amount')?.value || '').replace(/,/g, '')) || 0;
                            const nVal = (r.querySelector('.block-cheque-no-input')?.value || '').trim();
                            return aVal <= 0 && !nVal;
                        });
                    }
                    if (!targetRow && typeof window.addChequeRow === 'function') {
                        window.addChequeRow(targetBlockId);
                        targetRow = chContainer?.querySelector('.cheque-row:last-child');
                    }
                    if (targetRow) {
                        const amtIn = targetRow.querySelector('.block-cheque-amount');
                        const bankIn = targetRow.querySelector('.block-cheque-bank-input');
                        const noIn = targetRow.querySelector('.block-cheque-no-input');
                        const dateIn = targetRow.querySelector('.block-cheque-date-input');

                        if (amtIn) amtIn.value = Math.round(amt).toLocaleString('en-US');
                        if (bankIn) bankIn.value = doc.bank_name || '';
                        if (noIn) noIn.value = doc.cheque_number || doc.transaction_ref || '';
                        if (dateIn) dateIn.value = doc.due_date || doc.date || '';
                    }
                } else {
                    const bBtn = document.getElementById('pm-bank-' + targetBlockId);
                    if (bBtn && !bBtn.classList.contains('active')) bBtn.click();

                    const bContainer = document.getElementById('bank-rows-' + targetBlockId);
                    let targetRow = null;
                    if (bContainer) {
                        const existingRows = Array.from(bContainer.querySelectorAll('.bank-row'));
                        targetRow = existingRows.find(r => {
                            const aVal = parseFloat((r.querySelector('.block-bank-amount')?.value || '').replace(/,/g, '')) || 0;
                            const nVal = (r.querySelector('.block-transfer-no-input')?.value || '').trim();
                            return aVal <= 0 && !nVal;
                        });
                    }
                    if (!targetRow && typeof window.addBankRow === 'function') {
                        window.addBankRow(targetBlockId);
                        targetRow = bContainer?.querySelector('.bank-row:last-child');
                    }
                    if (targetRow) {
                        const amtIn = targetRow.querySelector('.block-bank-amount');
                        const bankIn = targetRow.querySelector('.block-bank-name-input');
                        const noIn = targetRow.querySelector('.block-transfer-no-input');
                        const descIn = targetRow.querySelector('.block-bank-desc-input');

                        if (amtIn) amtIn.value = Math.round(amt).toLocaleString('en-US');
                        if (bankIn) bankIn.value = doc.bank_name || 'بنك الخرطوم (بنكك)';
                        if (noIn) noIn.value = doc.transaction_ref || '';
                        if (descIn) descIn.value = doc.notes || (partyName ? `إشعار تحويل - ${partyName}` : '');
                    }
                }

                // Populate block statement if empty
                const stmtInput = document.getElementById(`statement-${targetBlockId}`);
                if (stmtInput && !stmtInput.value.trim()) {
                    const refStr = doc.transaction_ref || doc.cheque_number || '';
                    stmtInput.value = doc.notes || `إشعار ${doc.bank_name || 'بنكك'}${refStr ? ' رقم ' + refStr : ''}${partyName ? ' - ' + partyName : ''}`;
                }
            });

            if (typeof window.recalcBlockTotal === 'function') {
                window.recalcBlockTotal(targetBlockId);
            }
            if (typeof window.updateBlockTafqeetAndTier === 'function') {
                window.updateBlockTafqeetAndTier(targetBlockId);
            }
            if (typeof window.calcTotal === 'function') {
                window.calcTotal();
            }

            this.showToast(`✅ تم تفريغ ${items.length} أسطر في كتلة الحساب بنجاح (الإجمالي: ${Math.round(totalAmount).toLocaleString('en-US')} ج.س)`, 'success');
        },

        applyToMultiPayment(doc) {
            this.applyBatchToMultiPayment([doc]);
        },

        // Helper to match bank in dropdown by name or partial text
        selectBankOptionByName(selectElem, bankName) {
            if (!selectElem || !bankName) return;
            const clean = bankName.replace(/(بنك|مصرف|اسلامي|الاسلامي|التجاري|الوطني)/g, '').trim().toLowerCase();
            for (let i = 0; i < selectElem.options.length; i++) {
                const opt = selectElem.options[i];
                const optText = opt.textContent.toLowerCase();
                if (optText.includes(bankName.toLowerCase()) || (clean.length >= 3 && optText.includes(clean))) {
                    selectElem.selectedIndex = i;
                    break;
                }
            }
        },

        // 6. AI Trainer Modal Methods
        trainerTemplates: [],

        async openTrainer() {
            const modal = document.getElementById('financial-ocr-trainer-modal');
            if (modal) {
                modal.style.display = 'flex';
                modal.style.opacity = '1';
            }
            this.switchTrainerTab('templates');
            await this.loadTrainerData();
        },

        closeTrainer() {
            const modal = document.getElementById('financial-ocr-trainer-modal');
            if (modal) {
                modal.style.display = 'none';
            }
        },

        switchTrainerTab(tabName) {
            const tabTemplates = document.getElementById('trainer-tab-templates');
            const tabAdd = document.getElementById('trainer-tab-add');
            const tabGuidelines = document.getElementById('trainer-tab-guidelines');

            const btnTemplates = document.getElementById('tab-btn-templates');
            const btnAdd = document.getElementById('tab-btn-add-template');
            const btnGuidelines = document.getElementById('tab-btn-guidelines');

            if (tabTemplates) tabTemplates.style.display = (tabName === 'templates') ? 'flex' : 'none';
            if (tabAdd) tabAdd.style.display = (tabName === 'add') ? 'flex' : 'none';
            if (tabGuidelines) tabGuidelines.style.display = (tabName === 'guidelines') ? 'flex' : 'none';

            // Active / Inactive Tab Button Styles
            const activeStyle = 'background:rgba(168,85,247,0.25); border:1px solid #c084fc; color:#fff; padding:8px 18px; border-radius:12px; font-weight:900; font-size:0.95rem; cursor:pointer; display:flex; align-items:center; gap:8px;';
            const inactiveStyle = 'background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.15); color:#94a3b8; padding:8px 18px; border-radius:12px; font-weight:800; font-size:0.95rem; cursor:pointer; display:flex; align-items:center; gap:8px;';

            if (btnTemplates) btnTemplates.style.cssText = (tabName === 'templates') ? activeStyle : inactiveStyle;
            if (btnAdd) btnAdd.style.cssText = (tabName === 'add') ? activeStyle : inactiveStyle;
            if (btnGuidelines) btnGuidelines.style.cssText = (tabName === 'guidelines') ? activeStyle : inactiveStyle;
        },

        async loadTrainerData() {
            try {
                const res = await fetch('api/manage-ocr-templates.php?action=get_all');
                const data = await res.json();
                if (data && data.success) {
                    this.trainerTemplates = data.templates || [];
                    this.renderTrainerTemplates();

                    const textarea = document.getElementById('financial-ocr-custom-guidelines');
                    if (textarea) {
                        textarea.value = data.guidelines || localStorage.getItem('erp_financial_ocr_guidelines') || '';
                    }
                }
            } catch (err) {
                console.error('Failed to load OCR templates:', err);
            }
        },

        renderTrainerTemplates() {
            const grid = document.getElementById('trainer-templates-grid');
            const countBadge = document.getElementById('trainer-templates-count');
            if (countBadge) {
                countBadge.textContent = this.trainerTemplates.length;
            }
            if (!grid) return;

            if (this.trainerTemplates.length === 0) {
                grid.innerHTML = '<div style="grid-column:1/-1; text-align:center; color:#94a3b8; padding:30px; background:rgba(255,255,255,0.02); border-radius:12px;">لا توجد نماذج مضافة بعد. اضغط على "شرح وإضافة نموذج بنك جديد" للبدء.</div>';
                return;
            }

            const escapeHtml = (str) => {
                if (!str) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            };

            let html = '';
            this.trainerTemplates.forEach(tmpl => {
                const isBankTransfer = tmpl.type === 'bank_transfer';
                const isCheque = tmpl.type === 'cheque';
                const typeLabel = isCheque ? '✍️ شيك مصرفي' : (isBankTransfer ? '🏦 تحويل بنكي' : '📄 إيداع نقدي');
                const badgeColor = isCheque ? '#c084fc' : (isBankTransfer ? '#38bdf8' : '#34d399');
                const badgeBg = isCheque ? 'rgba(168,85,247,0.15)' : (isBankTransfer ? 'rgba(56,189,248,0.15)' : 'rgba(52,211,153,0.15)');

                html += `
                <div style="background:rgba(30,41,59,0.7); border:1px solid rgba(255,255,255,0.1); border-radius:14px; padding:14px; display:flex; flex-direction:column; gap:10px; transition:border-color 0.2s;" onmouseenter="this.style.borderColor='#a855f7'" onmouseleave="this.style.borderColor='rgba(255,255,255,0.1)'">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                        <div style="font-weight:900; color:#fff; font-size:1rem;">
                            ${escapeHtml(tmpl.name)}
                        </div>
                        <div style="display:flex; gap:6px;">
                            <button type="button" onclick="FinancialOCR.editTemplate('${tmpl.id}')" style="background:rgba(56,189,248,0.1); border:1px solid rgba(56,189,248,0.3); color:#7dd3fc; border-radius:6px; padding:2px 8px; font-size:0.75rem; cursor:pointer; font-weight:700;" title="تعديل وشرح إضافي لهذا النموذج">✏️ تعديل</button>
                            <button type="button" onclick="FinancialOCR.deleteTemplate('${tmpl.id}')" style="background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.3); color:#f87171; border-radius:6px; padding:2px 8px; font-size:0.75rem; cursor:pointer; font-weight:700;" title="حذف هذا النموذج">🗑️ حذف</button>
                        </div>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <span style="background:${badgeBg}; color:${badgeColor}; padding:3px 10px; border-radius:20px; font-size:0.75rem; font-weight:800;">
                            ${typeLabel}
                        </span>
                        <span style="background:rgba(255,255,255,0.05); color:#cbd5e1; padding:3px 10px; border-radius:20px; font-size:0.75rem; font-weight:700;">
                            🏛️ ${escapeHtml(tmpl.bank)}
                        </span>
                    </div>
                    <div style="background:rgba(15,23,42,0.6); border-radius:8px; padding:10px; font-size:0.85rem; color:#cbd5e1; line-height:1.5; white-space:pre-wrap; max-height:110px; overflow-y:auto; border:1px solid rgba(255,255,255,0.05);">${escapeHtml(tmpl.rules)}</div>
                    <div style="display:flex; justify-content:flex-end; margin-top:2px;">
                        <button type="button" onclick="FinancialOCR.closeTrainer(); FinancialOCR.openScanner({ docHint: '${tmpl.type || 'auto'}' });" style="background:rgba(16,185,129,0.15); border:1px solid rgba(16,185,129,0.35); color:#34d399; font-size:0.8rem; font-weight:800; padding:4px 10px; border-radius:6px; cursor:pointer; display:flex; align-items:center; gap:4px;">
                            <span>📷</span> تجربة فحص إشعار بهذا النموذج
                        </button>
                    </div>
                </div>
                `;
            });

            grid.innerHTML = html;
        },

        applyBankSuggestion(bankName, docType, hintRules) {
            const nameInput = document.getElementById('new-template-name');
            const bankInput = document.getElementById('new-template-bank');
            const typeSelect = document.getElementById('new-template-type');
            const rulesTextarea = document.getElementById('new-template-rules');

            if (nameInput) nameInput.value = (docType === 'cheque' ? 'شيك ' : 'إشعار ') + bankName;
            if (bankInput) bankInput.value = bankName;
            if (typeSelect) typeSelect.value = docType;
            if (rulesTextarea) rulesTextarea.value = hintRules;
        },

        editTemplate(id) {
            const tmpl = this.trainerTemplates.find(t => t.id === id);
            if (!tmpl) return;

            const nameInput = document.getElementById('new-template-name');
            const bankInput = document.getElementById('new-template-bank');
            const typeSelect = document.getElementById('new-template-type');
            const rulesTextarea = document.getElementById('new-template-rules');
            const idInput = document.getElementById('edit-template-id');

            if (nameInput) nameInput.value = tmpl.name || '';
            if (bankInput) bankInput.value = tmpl.bank || '';
            if (typeSelect) typeSelect.value = tmpl.type || 'bank_transfer';
            if (rulesTextarea) rulesTextarea.value = tmpl.rules || '';
            if (idInput) idInput.value = tmpl.id;

            this.switchTrainerTab('add');
        },

        async submitNewTemplate() {
            const nameInput = document.getElementById('new-template-name');
            const bankInput = document.getElementById('new-template-bank');
            const typeSelect = document.getElementById('new-template-type');
            const rulesTextarea = document.getElementById('new-template-rules');
            const idInput = document.getElementById('edit-template-id');

            const name = nameInput ? nameInput.value.trim() : '';
            const bank = bankInput ? bankInput.value.trim() : '';
            const type = typeSelect ? typeSelect.value : 'bank_transfer';
            const rules = rulesTextarea ? rulesTextarea.value.trim() : '';
            const editId = idInput ? idInput.value.trim() : '';

            if (!name || !bank || !rules) {
                this.showToast('يرجى ملء جميع الحقول المطلوبة (اسم النموذج، اسم البنك، وقواعد الفحص)', 'warning');
                return;
            }

            try {
                this.showLoading(true, 'جاري تدريب وتثبيت النموذج في عقل الذكاء الاصطناعي...');
                const res = await fetch('api/manage-ocr-templates.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'save_template',
                        template: {
                            id: editId || ('tmpl_' + Date.now()),
                            name: name,
                            bank: bank,
                            type: type,
                            rules: rules
                        }
                    })
                });
                const data = await res.json();
                this.showLoading(false);

                if (data && data.success) {
                    this.trainerTemplates = data.templates || [];
                    this.renderTrainerTemplates();
                    this.playSuccessSound();
                    this.showToast('✅ تم تدريب وحفظ النموذج بنجاح في عقل الذكاء الاصطناعي!', 'success');

                    // Reset form
                    if (nameInput) nameInput.value = '';
                    if (bankInput) bankInput.value = '';
                    if (rulesTextarea) rulesTextarea.value = '';
                    if (idInput) idInput.value = '';

                    // Return to templates tab
                    this.switchTrainerTab('templates');
                } else {
                    this.showToast((data && data.error) || 'فشل حفظ النموذج', 'error');
                }
            } catch (err) {
                this.showLoading(false);
                this.showToast('حدث خطأ أثناء حفظ النموذج في السيرفر', 'error');
                console.error(err);
            }
        },

        async deleteTemplate(id) {
            if (!confirm('هل أنت متأكد من حذف هذا النموذج التدريبي؟ لن يتمكن الذكاء الاصطناعي من الاعتماد على معالمه بعد الآن.')) {
                return;
            }

            try {
                this.showLoading(true, 'جاري حذف النموذج...');
                const res = await fetch('api/manage-ocr-templates.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'delete_template',
                        id: id
                    })
                });
                const data = await res.json();
                this.showLoading(false);

                if (data && data.success) {
                    this.trainerTemplates = data.templates || [];
                    this.renderTrainerTemplates();
                    this.showToast('تم حذف النموذج التدريبي بنجاح', 'info');
                } else {
                    this.showToast((data && data.error) || 'تعذر حذف النموذج', 'error');
                }
            } catch (err) {
                this.showLoading(false);
                this.showToast('حدث خطأ أثناء حذف النموذج', 'error');
                console.error(err);
            }
        },

        async saveCustomGuidelines() {
            const textarea = document.getElementById('financial-ocr-custom-guidelines');
            const statusSpan = document.getElementById('financial-ocr-save-status');
            const guidelines = textarea ? textarea.value.trim() : '';

            localStorage.setItem('erp_financial_ocr_guidelines', guidelines);

            try {
                const res = await fetch('api/manage-ocr-templates.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'save_guidelines',
                        guidelines: guidelines
                    })
                });
                const data = await res.json();
                if (data && data.success) {
                    if (statusSpan) {
                        statusSpan.style.display = 'inline';
                        setTimeout(() => {
                            statusSpan.style.display = 'none';
                        }, 3500);
                    }
                    this.showToast('✅ تم حفظ القواعد العامة للذكاء الاصطناعي بنجاح!', 'success');
                }
            } catch (e) {
                this.showToast('تم الحفظ محلياً بنجاح', 'warning');
            }
        },

        // 7. Loading Overlay Helper with Timer & Progress
        showLoading(show, message = '', current = 0, total = 0, isFraud = false) {
            const loadingElem = document.getElementById('financial-ocr-loading');
            const msgElem = document.getElementById('financial-ocr-loading-msg');
            const countElem = document.getElementById('financial-ocr-loading-count');
            const bar = document.getElementById('financial-ocr-loading-progress-bar');
            const timerElem = document.getElementById('financial-ocr-loading-timer');
            const disclaimerElem = document.getElementById('financial-ocr-loading-disclaimer');
            const titleElem = document.getElementById('financial-ocr-loading-title');
            if (!loadingElem) return;

            if (show) {
                if (loadingElem.parentElement !== document.body) {
                    document.body.appendChild(loadingElem);
                }
                document.body.classList.add('ocr-modal-active');
                document.documentElement.classList.add('ocr-modal-active');

                if (msgElem && message) msgElem.textContent = message;
                if (countElem) countElem.textContent = total > 1 ? `${current} / ${total}` : '1 / 1';
                if (bar) bar.style.width = '10%';

                // Fraud disclaimer is displayed ONLY during explicit fraud inspection
                if (disclaimerElem) {
                    disclaimerElem.style.display = isFraud ? 'block' : 'none';
                }
                if (titleElem) {
                    titleElem.textContent = isFraud 
                        ? 'جاري الفحص الجنائي وكشف التزوير بالذكاء الاصطناعي... 🕵️‍♂️' 
                        : 'جاري فحص الإشعار بالذكاء الاصطناعي فائق السرعة... ⚡';
                }

                this.loadingStartTime = performance.now();
                if (this.loadingTimerInterval) clearInterval(this.loadingTimerInterval);
                this.loadingTimerInterval = setInterval(() => {
                    const elapsed = ((performance.now() - this.loadingStartTime) / 1000).toFixed(1);
                    if (timerElem) timerElem.textContent = elapsed + 's';
                }, 100);

                if (this.adsController) {
                    this.adsController.start();
                }

                loadingElem.style.display = 'flex';
            } else {
                if (this.adsController) {
                    this.adsController.stop();
                }
                if (this.loadingTimerInterval) {
                    clearInterval(this.loadingTimerInterval);
                    this.loadingTimerInterval = null;
                }
                loadingElem.style.display = 'none';
                if (disclaimerElem) {
                    disclaimerElem.style.display = 'none';
                }
                const reviewModal = document.getElementById('financial-ocr-review-modal');
                if (!reviewModal || reviewModal.style.display !== 'flex') {
                    document.body.classList.remove('ocr-modal-active');
                    document.documentElement.classList.remove('ocr-modal-active');
                }
            }
        },

        updateLoadingProgress(percent, current, total) {
            const bar = document.getElementById('financial-ocr-loading-progress-bar');
            const countElem = document.getElementById('financial-ocr-loading-count');
            const msgElem = document.getElementById('financial-ocr-loading-msg');
            if (bar) bar.style.width = Math.max(10, percent) + '%';
            if (countElem) countElem.textContent = `${current} / ${total}`;
            if (msgElem) msgElem.textContent = `تم فحص ${current} من ${total} بالرؤية الحاسوبية فائقة السرعة... ⚡`;
        },

        pauseAds(state) {
            if (this.adsController) {
                this.adsController.pause(state);
            }
        },

        // Modern Animated Ads Waiting Lounge Controller (عرض إعلانين معاً في نفس اللحظة بطريقة عصرية ومتحركة)
        adsController: {
            ads: [],
            currentIndex: 0,
            progressInterval: null,
            durationMs: 4200,
            isPaused: false,

            init() {
                let serverAds = [];
                try {
                    if (Array.isArray(window.SYSTEM_APPROVED_ADS) && window.SYSTEM_APPROVED_ADS.length > 0) {
                        serverAds = window.SYSTEM_APPROVED_ADS;
                    }
                } catch(e) {}

                const activeAds = serverAds.filter(a => a && a.active !== false && a.image);
                const defaultFallbackAds = [
                    { 
                        id: 1783415187, 
                        image: 'uploads/ads/ad_1783415187_8748.webp', 
                        logo: 'assets/logo_alasaad.png',
                        companyName: 'مصنع الأسعد لحديد التسليح',
                        subtitle: 'حديد تسليح عالي الجودة - فخر الصناعة الوطنية',
                        badge: 'حديد وتعدين 🏗️'
                    },
                    { 
                        id: 1781951845, 
                        image: 'uploads/ads/ad_1781951845_2666.jpg', 
                        logo: 'uploads/ads/ad_1781951845_2666.jpg',
                        companyName: 'زينا لايت للكهرباء والإنارة',
                        subtitle: 'حلول الإنارة الذكية والإشارة الحديثة - Zenalight',
                        badge: 'إنارة وكهرباء ⚡'
                    },
                    { 
                        id: 1783415174, 
                        image: 'uploads/ads/ad_1783415174_5096.webp', 
                        logo: 'uploads/ads/ad_1783415174_5096.webp',
                        companyName: 'سيتي كور للخدمات والمقاولات',
                        subtitle: 'خدمات هندسية وحلول عقارية متكاملة وموثوقة',
                        badge: 'مقاولات وهندسة 🏢'
                    },
                    { 
                        id: 1781954700, 
                        image: 'uploads/ads/ad_1781954700_1266.webp', 
                        logo: 'assets/logo_omega.png',
                        companyName: 'أوميغا للحلول الرقمية الذكية',
                        subtitle: 'أنظمة أتمتة الأعمال والتقنيات السحابية المتقدمة',
                        badge: 'حلول برمجية 💻'
                    },
                    { 
                        id: 1781956149, 
                        image: 'uploads/ads/ad_1781956149_2682.webp', 
                        logo: 'uploads/ads/ad_1781956149_2682.webp',
                        companyName: 'MBA للاستثمار والخدمات التجارية',
                        subtitle: 'شريكك الاستراتيجي في تنمية وتوسيع الأعمال',
                        badge: 'استثمار وتجارة 📈'
                    },
                    { 
                        id: 1781921598, 
                        image: 'uploads/ads/ad_1781921598_2260.jpg', 
                        logo: 'uploads/ads/ad_1781921598_2260.jpg',
                        companyName: 'دهانات وبوهيات أيوب',
                        subtitle: 'ألوان الحياة - طلاء عصري مقاوم بجودة عالمية',
                        badge: 'دهانات وطلاء 🎨'
                    }
                ];

                this.ads = activeAds.length > 0 ? activeAds : defaultFallbackAds;
                this.renderDots();
            },

            start() {
                this.init();
                this.currentIndex = 0;
                this.displayCurrentAd();
            },

            stop() {
                if (this.progressInterval) {
                    clearInterval(this.progressInterval);
                    this.progressInterval = null;
                }
            },

            pause(state) {
                this.isPaused = Boolean(state);
            },

            displayCurrentAd() {
                if (!this.ads || this.ads.length === 0) return;

                const ad0 = this.ads[this.currentIndex];
                const nextIdx = (this.currentIndex + 1) % this.ads.length;
                const ad1 = this.ads.length > 1 ? this.ads[nextIdx] : ad0;

                const populateSlot = (slotIdx, ad) => {
                    const card = document.getElementById('ocr-ad-card-' + slotIdx);
                    const logoImg = document.getElementById('ocr-ad-logo-' + slotIdx);
                    const compTitle = document.getElementById('ocr-ad-company-' + slotIdx);
                    const subTitle = document.getElementById('ocr-ad-subtitle-' + slotIdx);
                    const badgeElem = document.getElementById('ocr-ad-badge-' + slotIdx);
                    const stage = document.getElementById('ocr-ad-stage-' + slotIdx);

                    if (!ad) return;

                    if (logoImg) {
                        logoImg.src = ad.logo || ad.image;
                        logoImg.alt = ad.companyName || 'شعار الشريك';
                    }
                    if (compTitle) {
                        compTitle.textContent = ad.companyName || 'شريك معتمد';
                    }
                    if (subTitle) {
                        subTitle.textContent = ad.subtitle || 'شريك معتمد في السيطرة ERP';
                    }
                    if (badgeElem) {
                        badgeElem.textContent = ad.badge || 'إعلان معتمد ✨';
                    }
                    if (stage) {
                        stage.innerHTML = `
                            <img src="${ad.image}" alt="${ad.companyName || 'إعلان'}" 
                                 style="width:100%; height:100%; object-fit:contain; object-position:center; animation:ocrKenBurns 4s ease-out forwards; filter:drop-shadow(0 6px 16px rgba(0,0,0,0.7));"
                                 onerror="this.style.display='none'">
                        `;
                    }
                    if (card) {
                        card.onclick = () => {
                            if (ad.link && ad.link !== '#' && ad.link.startsWith('http')) {
                                window.open(ad.link, '_blank');
                            }
                        };
                    }
                };

                populateSlot(0, ad0);
                populateSlot(1, ad1);

                // Update Orbiting Bubbles with Next Partners
                if (this.ads.length > 2) {
                    const orb1Ad = this.ads[(this.currentIndex + 2) % this.ads.length];
                    const orb1Img = document.getElementById('ocr-ad-orbit-img-1');
                    const orb1Name = document.getElementById('ocr-ad-orbit-name-1');
                    if (orb1Img) orb1Img.src = orb1Ad.logo || orb1Ad.image;
                    if (orb1Name) orb1Name.textContent = (orb1Ad.companyName || 'شريك السيطرة').split(' - ')[0].substring(0, 24);

                    const orb2Ad = this.ads[(this.currentIndex + 3) % this.ads.length];
                    const orb2Img = document.getElementById('ocr-ad-orbit-img-2');
                    const orb2Name = document.getElementById('ocr-ad-orbit-name-2');
                    if (orb2Img) orb2Img.src = orb2Ad.logo || orb2Ad.image;
                    if (orb2Name) orb2Name.textContent = (orb2Ad.companyName || 'شريك السيطرة').split(' - ')[0].substring(0, 24);
                }

                this.updateDots();
                this.startProgressBar();
            },

            startProgressBar() {
                if (this.progressInterval) clearInterval(this.progressInterval);
                const timerBar0 = document.getElementById('ocr-loading-ad-timer-bar-0');
                const timerBar1 = document.getElementById('ocr-loading-ad-timer-bar-1');

                if (timerBar0) timerBar0.style.width = '0%';
                if (timerBar1) timerBar1.style.width = '0%';

                const step = 40;
                let elapsed = 0;

                this.progressInterval = setInterval(() => {
                    if (this.isPaused) return;
                    elapsed += step;
                    const pct = Math.min(100, (elapsed / this.durationMs) * 100);
                    if (timerBar0) timerBar0.style.width = pct + '%';
                    if (timerBar1) timerBar1.style.width = pct + '%';

                    if (elapsed >= this.durationMs) {
                        clearInterval(this.progressInterval);
                        this.next();
                    }
                }, step);
            },

            next() {
                if (!this.ads || this.ads.length === 0) return;
                // Move forward by 2 ads to present a brand-new pair each cycle
                const step = this.ads.length > 2 ? 2 : 1;
                this.currentIndex = (this.currentIndex + step) % this.ads.length;
                this.displayCurrentAd();
            },

            goTo(idx) {
                if (!this.ads || idx < 0 || idx >= this.ads.length) return;
                this.currentIndex = idx;
                this.displayCurrentAd();
            },

            renderDots() {
                const dotsContainer = document.getElementById('ocr-loading-ad-dots');
                if (!dotsContainer) return;
                dotsContainer.innerHTML = '';
                this.ads.forEach((_, i) => {
                    const dot = document.createElement('div');
                    dot.style.cssText = 'width:8px; height:8px; border-radius:4px; background:rgba(255,255,255,0.25); cursor:pointer; transition:all 0.25s ease;';
                    dot.onclick = () => this.goTo(i);
                    dot.id = 'ocr-loading-ad-dot-' + i;
                    dotsContainer.appendChild(dot);
                });
            },

            updateDots() {
                const active1 = this.currentIndex;
                const active2 = (this.currentIndex + 1) % this.ads.length;

                this.ads.forEach((_, i) => {
                    const dot = document.getElementById('ocr-loading-ad-dot-' + i);
                    if (dot) {
                        if (i === active1) {
                            dot.style.width = '24px';
                            dot.style.background = '#38bdf8';
                            dot.style.boxShadow = '0 0 10px #38bdf8';
                        } else if (i === active2 && this.ads.length > 1) {
                            dot.style.width = '20px';
                            dot.style.background = '#c084fc';
                            dot.style.boxShadow = '0 0 10px #c084fc';
                        } else {
                            dot.style.width = '8px';
                            dot.style.background = 'rgba(255,255,255,0.25)';
                            dot.style.boxShadow = 'none';
                        }
                    }
                });
            }
        },

        // 8. Interactive High-Resolution Image Zoom & Pan Lightbox
        zoomState: {
            scale: 1,
            translateX: 0,
            translateY: 0,
            rotation: 0,
            isContrast: false,
            isDragging: false,
            startX: 0,
            startY: 0
        },

        openZoomViewer() {
            const modal = document.getElementById('financial-ocr-zoom-modal');
            const img = document.getElementById('ocr-zoom-img');
            const titleElem = document.getElementById('ocr-zoom-title');
            const metaElem = document.getElementById('ocr-zoom-meta');
            if (!modal || !img) return;

            const currentSrc = (this.batchItems && this.batchItems[this.currentBatchIndex]?.base64) 
                || this.currentImageBase64;

            if (!currentSrc) {
                this.showToast('لا توجد صورة شيك لعرضها', 'warning');
                return;
            }

            img.src = currentSrc;

            if (this.batchItems && this.batchItems.length > 0) {
                const current = this.batchItems[this.currentBatchIndex];
                const isCheque = current.data.doc_type === 'cheque';
                const amt = parseFloat(current.data.amount) || 0;
                if (titleElem) titleElem.textContent = `تدقيق صورة ${isCheque ? 'الشيك المصرفي' : 'إشعار التحويل'} - ${current.data.bank_name || ''}`;
                if (metaElem) metaElem.textContent = `المستند ${this.currentBatchIndex + 1} من ${this.batchItems.length} • المبلغ: ${amt > 0 ? Math.round(amt).toLocaleString('en-US') + ' SDG' : 'غير محدد'}`;
            } else {
                if (titleElem) titleElem.textContent = 'تدقيق وتكبير صورة الشيك / الإشعار';
                if (metaElem) metaElem.textContent = 'المستند المالي الممسوح';
            }

            // Ensure modal is directly under document.body to ensure correct stacking context
            if (modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
            modal.style.zIndex = '2147483647';
            modal.style.display = 'flex';

            this.zoomState.scale = 1;
            this.zoomState.translateX = 0;
            this.zoomState.translateY = 0;
            this.zoomState.rotation = this.previewRotation || 0;
            this.zoomState.isContrast = false;
            this.zoomState.isDragging = false;
            this.updateZoomTransform();

            this.bindZoomEvents();
        },

        closeZoomViewer() {
            const modal = document.getElementById('financial-ocr-zoom-modal');
            if (modal) modal.style.display = 'none';
            this.unbindZoomEvents();
        },

        zoomIn() {
            this.zoomState.scale = Math.min(this.zoomState.scale * 1.3, 6);
            this.updateZoomTransform();
        },

        zoomOut() {
            this.zoomState.scale = Math.max(this.zoomState.scale / 1.3, 0.4);
            this.updateZoomTransform();
        },

        zoomReset() {
            this.zoomState.scale = 1;
            this.zoomState.translateX = 0;
            this.zoomState.translateY = 0;
            this.updateZoomTransform();
        },

        zoomFit() {
            this.zoomState.scale = 0.9;
            this.zoomState.translateX = 0;
            this.zoomState.translateY = 0;
            this.updateZoomTransform();
        },

        rotateImage() {
            this.zoomState.rotation = (this.zoomState.rotation + 90) % 360;
            this.updateZoomTransform();
        },

        toggleContrastFilter() {
            this.zoomState.isContrast = !this.zoomState.isContrast;
            const btn = document.getElementById('btn-toggle-contrast');
            if (btn) {
                if (this.zoomState.isContrast) {
                    btn.style.background = '#8b5cf6';
                    btn.style.color = '#fff';
                    btn.textContent = '✓ إيضاح نشط';
                } else {
                    btn.style.background = 'rgba(168,85,247,0.15)';
                    btn.style.color = '#d8b4fe';
                    btn.textContent = '🌓 تباين عالي';
                }
            }
            this.updateZoomTransform();
        },

        updateZoomTransform() {
            const img = document.getElementById('ocr-zoom-img');
            if (!img) return;
            const filter = this.zoomState.isContrast ? 'contrast(190%) brightness(95%) grayscale(25%) drop-shadow(0 15px 35px rgba(0,0,0,0.8))' : 'drop-shadow(0 15px 35px rgba(0,0,0,0.8))';
            img.style.filter = filter;
            img.style.transform = `translate(${this.zoomState.translateX}px, ${this.zoomState.translateY}px) scale(${this.zoomState.scale}) rotate(${this.zoomState.rotation}deg)`;
            
            const badge = document.getElementById('ocr-zoom-scale-badge');
            if (badge) {
                badge.textContent = `${Math.round(this.zoomState.scale * 100)}%`;
            }
        },

        _zoomHandlers: null,

        bindZoomEvents() {
            const viewport = document.getElementById('ocr-zoom-viewport');
            if (!viewport) return;

            this.unbindZoomEvents();

            const onWheel = (e) => {
                e.preventDefault();
                e.stopPropagation();
                const factor = (e.deltaY < 0) ? 1.18 : (1 / 1.18);
                const currentScale = this.zoomState.scale;
                const newScale = Math.min(Math.max(currentScale * factor, 0.4), 8.0);

                const rect = viewport.getBoundingClientRect();
                const mouseX = e.clientX - (rect.left + rect.width / 2);
                const mouseY = e.clientY - (rect.top + rect.height / 2);

                const scaleRatio = newScale / currentScale;
                this.zoomState.translateX = mouseX - (mouseX - this.zoomState.translateX) * scaleRatio;
                this.zoomState.translateY = mouseY - (mouseY - this.zoomState.translateY) * scaleRatio;
                this.zoomState.scale = newScale;

                this.updateZoomTransform();
            };

            const onMouseDown = (e) => {
                if (e.button !== 0) return;
                this.zoomState.isDragging = true;
                this.zoomState.startX = e.clientX - this.zoomState.translateX;
                this.zoomState.startY = e.clientY - this.zoomState.translateY;
                viewport.style.cursor = 'grabbing';
            };

            const onMouseMove = (e) => {
                if (!this.zoomState.isDragging) return;
                this.zoomState.translateX = e.clientX - this.zoomState.startX;
                this.zoomState.translateY = e.clientY - this.zoomState.startY;
                this.updateZoomTransform();
            };

            const onMouseUp = () => {
                this.zoomState.isDragging = false;
                viewport.style.cursor = 'grab';
            };

            const onDblClick = (e) => {
                e.preventDefault();
                if (this.zoomState.scale > 1.2) {
                    this.zoomReset();
                } else {
                    this.zoomState.scale = 2.5;
                    this.updateZoomTransform();
                }
            };

            const onKeyDown = (e) => {
                if (e.key === 'Escape') this.closeZoomViewer();
                if (e.key === '+' || e.key === '=') this.zoomIn();
                if (e.key === '-') this.zoomOut();
                if (e.key === 'r' || e.key === 'R') this.rotateImage();
            };

            viewport.addEventListener('wheel', onWheel, { passive: false });
            viewport.addEventListener('mousedown', onMouseDown);
            viewport.addEventListener('dblclick', onDblClick);
            window.addEventListener('mousemove', onMouseMove);
            window.addEventListener('mouseup', onMouseUp);
            window.addEventListener('keydown', onKeyDown);

            this._zoomHandlers = { onWheel, onMouseDown, onMouseMove, onMouseUp, onDblClick, onKeyDown };
        },

        unbindZoomEvents() {
            const viewport = document.getElementById('ocr-zoom-viewport');
            if (this._zoomHandlers) {
                if (viewport) {
                    viewport.removeEventListener('wheel', this._zoomHandlers.onWheel);
                    viewport.removeEventListener('mousedown', this._zoomHandlers.onMouseDown);
                    if (this._zoomHandlers.onDblClick) {
                        viewport.removeEventListener('dblclick', this._zoomHandlers.onDblClick);
                    }
                }
                window.removeEventListener('mousemove', this._zoomHandlers.onMouseMove);
                window.removeEventListener('mouseup', this._zoomHandlers.onMouseUp);
                window.removeEventListener('keydown', this._zoomHandlers.onKeyDown);
                this._zoomHandlers = null;
            }
        },

        zoomImage(src) {
            this.openZoomViewer();
        },

        // 9. Sound Feedback
        playSuccessSound() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
                osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.15); // A5
                gain.gain.setValueAtTime(0.2, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.3);
            } catch (e) {}
        },

        // 10. Universal Toast
        showToast(msg, type = 'info', duration = 4000) {
            if (typeof window.showToast === 'function') {
                window.showToast(msg, type);
                return;
            }
            // Fallback lightweight toast
            const toast = document.createElement('div');
            toast.className = 'ocr-toast';
            toast.textContent = msg;
            toast.style.cssText = `
                position: fixed; bottom: 30px; left: 50%; transform: translateX(-50%);
                background: ${type === 'error' ? '#ef4444' : type === 'warning' ? '#f59e0b' : '#10b981'};
                color: #fff; padding: 12px 24px; border-radius: 30px; font-weight: 800;
                font-family: 'Tajawal', sans-serif; font-size: 1rem; z-index: 10000000;
                box-shadow: 0 10px 25px rgba(0,0,0,0.5); direction: rtl;
                transition: opacity 0.3s ease;
            `;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 300);
            }, duration);
        }
    };

    // Global Keyboard Navigation for Review Modal (ArrowRight = Previous in RTL, ArrowLeft = Next in RTL)
    window.addEventListener('keydown', function(e) {
        const reviewModal = document.getElementById('financial-ocr-review-modal');
        if (!reviewModal || reviewModal.style.display !== 'flex') return;

        // Ignore when user is actively typing in inputs
        const activeTag = document.activeElement ? document.activeElement.tagName.toLowerCase() : '';
        if (activeTag === 'input' || activeTag === 'textarea' || activeTag === 'select') return;

        if (e.key === 'ArrowRight') {
            FinancialOCR.prevItem();
        } else if (e.key === 'ArrowLeft') {
            FinancialOCR.nextItem();
        } else if (e.key === 'Escape') {
            const zoomModal = document.getElementById('financial-ocr-zoom-modal');
            if (zoomModal && zoomModal.style.display === 'flex') {
                FinancialOCR.closeZoomViewer();
            } else {
                FinancialOCR.closeReviewModal();
            }
        }
    });

    window.FinancialOCR = FinancialOCR;

    // Initialize custom field properties, contextmenu bindings, and global paste listener on load
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof FinancialOCR.initFieldProps === 'function') {
            FinancialOCR.initFieldProps();
        }
        if (typeof FinancialOCR.initGlobalPasteListener === 'function') {
            FinancialOCR.initGlobalPasteListener();
        }
        if (localStorage.getItem('erp_fin_qr_channel')) FinancialOCR.startMobileQRPoll();
    });
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        if (typeof FinancialOCR.initFieldProps === 'function') {
            FinancialOCR.initFieldProps();
        }
        if (typeof FinancialOCR.initGlobalPasteListener === 'function') {
            FinancialOCR.initGlobalPasteListener();
        }
        if (localStorage.getItem('erp_fin_qr_channel')) FinancialOCR.startMobileQRPoll();
    }

})(window);
