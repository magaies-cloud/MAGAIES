/**
 * MAGAIEES ERP — Universal "الرجوع للخلف" (Go Back) Master Component
 * 
 * Standardized, high-prestige Amber-Gold glowing Back button across ALL screens.
 * Features:
 * - Smart 1-step back navigation via history.back() & document.referrer
 * - Total suppression of "Leave site?" beforeunload warnings during back navigation
 * - Graceful fallback to magaiees_unified_dashboard.php if opened directly
 * - Dynamic scroll-docking: stays accessible at top-left even when scrolling long reports
 * - Self-injected responsive styling with zero dependencies
 */

(function () {
    'use strict';

    // 1. Identify current page
    const pathname = window.location.pathname.toLowerCase();
    const pageFile = pathname.split('/').pop().split('?')[0] || '';

    // Exclude background player popout
    const excludedPages = ['background_player.php'];
    if (excludedPages.includes(pageFile)) {
        return;
    }

    // 2. Global Engine-Level Neutralization of BeforeUnload Prompt
    const cleanBeforeUnload = function(e) {
        if (!e) return;
        try {
            delete e.returnValue;
            e.returnValue = undefined;
        } catch(err) {}
    };

    try {
        const origAEL = EventTarget.prototype.addEventListener;
        EventTarget.prototype.addEventListener = function(type, listener, options) {
            if (type === 'beforeunload') {
                const safeListener = function(e) {
                    try {
                        if (typeof listener === 'function') listener.call(this, e);
                        else if (listener && typeof listener.handleEvent === 'function') listener.handleEvent(e);
                    } catch(err) {}
                    cleanBeforeUnload(e);
                };
                return origAEL.call(this, type, safeListener, options);
            }
            return origAEL.call(this, type, listener, options);
        };
    } catch(e) {}

    try {
        Object.defineProperty(window, 'onbeforeunload', {
            get: function() { return null; },
            set: function() {},
            configurable: false
        });
    } catch(e) {}

    try {
        if (window.BeforeUnloadEvent && window.BeforeUnloadEvent.prototype) {
            window.BeforeUnloadEvent.prototype.preventDefault = function() {};
            Object.defineProperty(window.BeforeUnloadEvent.prototype, 'returnValue', {
                get: function() { return undefined; },
                set: function() {},
                configurable: true
            });
        }
    } catch(e) {}

    window.addEventListener('beforeunload', function (e) {
        if (typeof window.saveGlobalMediaPlaybackPosition === 'function') {
            try { window.saveGlobalMediaPlaybackPosition(); } catch(err) {}
        }
        e.stopImmediatePropagation();
        cleanBeforeUnload(e);
    }, true);

    window.isNavigatingBack = false;

    // 3. Global Go Back Navigation Function (Zero-Stutter Seamless Audio Navigation)
    window.magaieesGoBack = function () {
        if (typeof window.handleGrnOneStepBack === 'function' && window.handleGrnOneStepBack()) {
            return false;
        }
        if (typeof window.saveGlobalMediaPlaybackPosition === 'function') {
            try { window.saveGlobalMediaPlaybackPosition(); } catch(err) {}
        }
        window.isNavigatingBack = true;
        window.formDirty = false;
        window.isSettingsDirty = false;
        window.onbeforeunload = null;

        const isDashboard = pageFile.includes('magaiees_unified_dashboard.php') || pageFile === 'dashboard-pro.php';
        const isAuthPage = (pageFile === 'login.php' || pageFile === 'register.php');

        // Resolve smart fallback destination
        const getFallbackUrl = function() {
            try {
                const fp = new URLSearchParams(window.location.search).get('from');
                if (fp && !fp.includes('login.php')) return fp;
            } catch (_e) {}
            if (isAuthPage) {
                if (document.referrer && document.referrer !== window.location.href) {
                    try {
                        const r = new URL(document.referrer);
                        if (r.origin === window.location.origin && !r.pathname.toLowerCase().includes('login.php') && !r.pathname.toLowerCase().includes('register.php')) {
                            return document.referrer;
                        }
                    } catch(e) {}
                }
                return 'index.php';
            }
            if (document.referrer && document.referrer !== window.location.href) {
                try {
                    const r = new URL(document.referrer);
                    if (r.origin === window.location.origin && !r.pathname.toLowerCase().includes('login.php')) {
                        return document.referrer;
                    }
                } catch(e) {}
            }
            if (pageFile === 'purchase-receipt.php') return 'purchase.php';
            return isDashboard ? '' : 'magaiees_unified_dashboard.php';
        };

        // Check if persistent background media is actively playing
        let mediaState = null;
        try {
            if (typeof window.getStoredMediaState === 'function') {
                mediaState = window.getStoredMediaState();
            } else if (window.top && typeof window.top.getStoredMediaState === 'function') {
                mediaState = window.top.getStoredMediaState();
            } else {
                const raw = localStorage.getItem('elsajana_global_media_state');
                if (raw) mediaState = JSON.parse(raw);
            }
        } catch(e) {}

        const isMediaActive = (mediaState && mediaState.active);

        // ════════════════════════════════════════════════════════════════
        // Case A: Currently running INSIDE the Seamless Carrier iframe
        // ════════════════════════════════════════════════════════════════
        if (window !== window.top) {
            if (window.history.length > 1) {
                window.history.back();
                setTimeout(() => {
                    const dest = getFallbackUrl();
                    if (dest) window.location.href = dest;
                }, 350);
                return;
            } else {
                const dest = getFallbackUrl();
                if (dest) window.location.href = dest;
                return;
            }
        }

        // ════════════════════════════════════════════════════════════════
        // Case B: Currently in TOP WINDOW with existing Carrier active
        // ════════════════════════════════════════════════════════════════
        const carrier = document.getElementById('elsajana-seamless-carrier');
        if (carrier && carrier.contentWindow) {
            try {
                if (carrier.contentWindow.history.length > 1) {
                    carrier.contentWindow.history.back();
                    return;
                }
            } catch(e) {}
        }

        // ════════════════════════════════════════════════════════════════
        // Case C: In TOP WINDOW with Audio ACTIVE -> Seamless Transition
        // (Prevents destroying audio element, eliminates 100% of stutter)
        // ════════════════════════════════════════════════════════════════
        if (isMediaActive && typeof window.activateSeamlessCarrier === 'function') {
            const dest = getFallbackUrl();
            if (dest) {
                window.activateSeamlessCarrier(dest);
                return;
            }
        }

        // ════════════════════════════════════════════════════════════════
        // Case D: Standard clean navigation (media not active)
        // ════════════════════════════════════════════════════════════════
        if (window.history.length > 1) {
            let isExternal = false;
            if (document.referrer) {
                try {
                    const r = new URL(document.referrer);
                    if (r.origin !== window.location.origin) isExternal = true;
                } catch(err) {}
            }
            if (!isExternal) {
                window.history.back();
                setTimeout(() => {
                    const dest = getFallbackUrl();
                    if (dest) window.location.href = dest;
                }, 350);
                return;
            }
        }

        // Direct fallback when window.history.length <= 1 or external referrer
        const fallback = getFallbackUrl();
        if (fallback) {
            window.location.href = fallback;
        } else if (isDashboard) {
            const btn = document.getElementById('magaiees-master-back-btn');
            if (btn) {
                btn.style.transform = 'scale(0.92)';
                setTimeout(() => { btn.style.transform = ''; }, 200);
            }
        }
    };

    // 4. Inject Self-Contained Styles
    function injectStyles() {
        if (document.getElementById('magaiees-back-btn-styles')) return;

        const css = `
            /* ═══ Universal Master Back Button Styling (Amber-Gold Luxury with Glowing Edges) ═══ */
            .magaiees-back-btn {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 7px !important;
                background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important;
                color: #ffffff !important;
                font-family: 'Tajawal', sans-serif !important;
                font-size: 0.88rem !important;
                font-weight: 800 !important;
                padding: 7px 16px !important;
                border-radius: 12px !important;
                border: 2px solid #fef08a !important;
                box-shadow: 0 0 16px rgba(245, 158, 11, 0.65), 0 0 32px rgba(217, 119, 6, 0.4), inset 0 0 10px rgba(254, 240, 138, 0.45), inset 0 1px 2px rgba(255, 255, 255, 0.7) !important;
                cursor: pointer !important;
                text-decoration: none !important;
                user-select: none !important;
                -webkit-user-select: none !important;
                transition: all 0.28s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
                white-space: nowrap !important;
                direction: rtl !important;
                line-height: 1.2 !important;
                box-sizing: border-box !important;
                position: relative !important;
                overflow: hidden !important;
                flex-shrink: 0 !important;
                margin: 0 4px !important;
                animation: magaieesBorderPulse 3.5s infinite alternate !important;
            }

            @keyframes magaieesBorderPulse {
                0% {
                    border-color: #fef08a;
                    box-shadow: 0 0 14px rgba(245, 158, 11, 0.55), 0 0 28px rgba(217, 119, 6, 0.35), inset 0 0 8px rgba(254, 240, 138, 0.4), inset 0 1px 2px rgba(255, 255, 255, 0.6);
                }
                100% {
                    border-color: #ffffff;
                    box-shadow: 0 0 22px rgba(251, 191, 36, 0.85), 0 0 38px rgba(245, 158, 11, 0.55), inset 0 0 12px rgba(254, 240, 138, 0.65), inset 0 1px 3px rgba(255, 255, 255, 0.85);
                }
            }

            .magaiees-back-btn::after {
                content: '' !important;
                position: absolute !important;
                top: 0 !important; left: -100% !important;
                width: 60% !important; height: 100% !important;
                background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent) !important;
                transform: skewX(-20deg) !important;
                animation: magaieesBackShine 5s infinite !important;
                pointer-events: none !important;
            }

            @keyframes magaieesBackShine {
                0% { left: -100%; }
                20% { left: 200%; }
                100% { left: 200%; }
            }

            .magaiees-back-btn:hover {
                transform: translateY(-2px) scale(1.05) !important;
                background: linear-gradient(135deg, #fbbf24 0%, #ea580c 100%) !important;
                border-color: #ffffff !important;
                box-shadow: 0 0 25px rgba(251, 191, 36, 0.95), 0 0 45px rgba(245, 158, 11, 0.75), inset 0 0 14px rgba(255, 255, 255, 0.85) !important;
                color: #ffffff !important;
                filter: drop-shadow(0 0 10px rgba(245, 158, 11, 0.8)) !important;
            }

            .magaiees-back-btn:active {
                transform: scale(0.95) !important;
                box-shadow: 0 2px 10px rgba(245, 158, 11, 0.6) !important;
            }

            .magaiees-back-btn .back-icon-svg {
                width: 17px !important;
                height: 17px !important;
                flex-shrink: 0 !important;
                transition: transform 0.28s ease !important;
            }

            .magaiees-back-btn:hover .back-icon-svg {
                transform: translateX(3px) !important;
            }

            /* Floating Mode (when scrolled down or on headerless pages) */
            .magaiees-back-btn.floating-docked {
                position: fixed !important;
                top: 16px !important;
                left: 24px !important;
                z-index: 9999999 !important;
                border: 2px solid #fef08a !important;
                box-shadow: 0 8px 30px rgba(0, 0, 0, 0.75), 0 0 24px rgba(245, 158, 11, 0.75), inset 0 0 12px rgba(254, 240, 138, 0.5) !important;
                backdrop-filter: blur(12px) !important;
                animation: backBtnFloatIn 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
            }

            @keyframes backBtnFloatIn {
                from { opacity: 0; transform: translateY(-12px) scale(0.9); }
                to { opacity: 1; transform: translateY(0) scale(1); }
            }

            @media (max-width: 640px) {
                .magaiees-back-btn {
                    padding: 6px 10px !important;
                    font-size: 0.8rem !important;
                }
                .magaiees-back-btn.floating-docked {
                    top: 10px !important;
                    left: 10px !important;
                }
            }
        `;

        const style = document.createElement('style');
        style.id = 'magaiees-back-btn-styles';
        style.textContent = css;
        document.head.appendChild(style);
    }

    // 5. Generate Back Button HTML
    function createBackButtonElement() {
        const btn = document.createElement('button');
        btn.id = 'magaiees-master-back-btn';
        btn.className = 'magaiees-back-btn';
        btn.type = 'button';
        btn.onclick = window.magaieesGoBack;
        btn.setAttribute('title', 'الرجوع للخلف (الشاشة السابقة)');
        btn.setAttribute('aria-label', 'الرجوع للخلف');

        btn.innerHTML = `
            <svg class="back-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 19 12 12 5"></polyline>
            </svg>
            <span class="back-btn-text">الرجوع للخلف</span>
        `;
        return btn;
    }

    // 6. Mount or Ensure Button in DOM
    function ensureBackButton() {
        injectStyles();

        let existingBtn = document.getElementById('magaiees-master-back-btn');
        if (!existingBtn) {
            const slot = document.getElementById('magaies-quartet-header-slot');
            const header = document.querySelector('header.premium-header, .magical-glass-header');
            if (slot) {
                const btn = createBackButtonElement();
                slot.appendChild(btn);
                existingBtn = btn;
            } else if (header) {
                let controlsWrap = header.querySelector('.header-controls, div[style*="justify-content:flex-end"], div[style*="justify-content: flex-end"]');
                if (controlsWrap) {
                    const btn = createBackButtonElement();
                    controlsWrap.appendChild(btn);
                    existingBtn = btn;
                } else {
                    const btn = createBackButtonElement();
                    header.appendChild(btn);
                    existingBtn = btn;
                }
            } else {
                const btn = createBackButtonElement();
                btn.classList.add('floating-docked');
                document.body.appendChild(btn);
                existingBtn = btn;
            }
        }

        // Scroll listener: if page has scrolled past header, float the button (EXCEPT when docked in #magaiees-royal-6pod where it must stay in its exact slot)
        if (existingBtn && !existingBtn.closest('#magaiees-royal-6pod') && !existingBtn.classList.contains('floating-docked')) {
            const header = document.querySelector('header.premium-header, .magical-glass-header');
            if (header) {
                let isFloating = false;
                window.addEventListener('scroll', function () {
                    const scrollY = window.scrollY || window.pageYOffset || 0;
                    if (scrollY > 110 && !isFloating) {
                        isFloating = true;
                        existingBtn.classList.add('floating-docked');
                    } else if (scrollY <= 110 && isFloating) {
                        isFloating = false;
                        existingBtn.classList.remove('floating-docked');
                    }
                }, { passive: true });
            }
        }
    }

    // Initialize on DOM Ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ensureBackButton);
    } else {
        ensureBackButton();
    }
})();

// 🛡️ AUTO-BOOTSTRAP ENTERPRISE PERMISSIONS MANAGER ACROSS ALL UTILITY SCREENS
(function() {
    if (typeof window.MagaieesPermissions === 'undefined') {
        const existing = document.querySelector('script[src*="permissions-manager"]');
        if (!existing) {
            const ps = document.createElement('script');
            ps.src = 'js/permissions-manager.js?v=' + (window.MAGAIEES_VERSION || '2026_enterprise_v2');
            ps.defer = false;
            if (document.head) {
                document.head.appendChild(ps);
            } else {
                document.addEventListener('DOMContentLoaded', () => document.head.appendChild(ps));
            }
        }
    }
})();


// 👑 ROYAL QUARTET: global_background_media.js & magaies-smart-guide.js are lazy-loaded on demand by includes/header.php (0KB overhead on page load)

// 🧭 UNIVERSAL LIFO NAVIGATION STACK & STATE PRESERVATION ENGINE (تسلسل زر رجوع خطوة بخطوة + زر خروج للرئيسية + حفظ الحالة 0ms)
(function() {
    const STACK_KEY = 'magaies_lifo_nav_stack_v1';
    const STATE_KEY = 'magaies_lifo_screen_state_v1';
    const curPath = (window.location.pathname.split('/').pop() || 'index.php') + (window.location.search || '');
    const isMainDash = /magaiees_unified_dashboard\.php|dashboard-pro\.php|^index\.php/i.test(curPath);

    window.magaiesSaveCurrentScreenState = function() {
        try {
            const allStates = JSON.parse(sessionStorage.getItem(STATE_KEY) || '{}');
            const inputs = {};
            const els = document.querySelectorAll('input[id]:not([type="password"]):not([type="file"]):not([type="hidden"]), select[id], textarea[id], input[type="hidden"]#from-account, input[type="hidden"]#to-account, input[type="hidden"]#hdr-customer, input[type="hidden"]#hdr-warehouse, input[type="hidden"]#hdr-currency, input[type="hidden"]#currency');
            for (let i = 0; i < els.length && i < 160; i++) {
                const el = els[i];
                if (el.id) inputs[el.id] = (el.type === 'checkbox' || el.type === 'radio') ? el.checked : el.value;
            }
            const edView = document.getElementById('purchase-editor-view') || document.getElementById('invoice-editor-view') || document.getElementById('sales-editor-view');
            const draftRows = (Array.isArray(window.rows) && window.rows.length > 0 && window.rows.some(r => r && (r.itemId || r.name || parseFloat(r.qty || r.quantity) > 0))) ? window.rows.slice(0, 120) : null;
            allStates[curPath] = {
                ts: Date.now(),
                scrollY: window.scrollY || 0,
                inEditor: edView ? (edView.style.display === 'flex' || edView.style.display === 'block' || (edView.style.display !== 'none' && !edView.hidden)) : false,
                inputs: inputs,
                draftRows: draftRows
            };
            sessionStorage.setItem(STATE_KEY, JSON.stringify(allStates));
        } catch (_) {}
    };

    window.magaiesRestoreScreenState = function() {
        try {
            if (sessionStorage.getItem('magaies_lifo_returning') !== '1') return;
            sessionStorage.removeItem('magaies_lifo_returning');
            const allStates = JSON.parse(sessionStorage.getItem(STATE_KEY) || '{}');
            const st = allStates[curPath];
            if (!st) return;
            if (st.inEditor) {
                if (typeof window.openPurchaseEditor === 'function' && document.getElementById('purchase-editor-view')) window.openPurchaseEditor('direct');
                else if (typeof window.openSalesEditor === 'function' && document.getElementById('invoice-editor-view')) window.openSalesEditor('direct');
                else {
                    const ed = document.getElementById('invoice-editor-view') || document.getElementById('purchase-editor-view');
                    const hb = document.getElementById('sales-hub-view') || document.getElementById('purchase-hub-view');
                    if (ed) ed.style.display = 'flex';
                    if (hb) hb.style.display = 'none';
                }
            }
            const applyDraft = () => {
                if (st.inputs) {
                    Object.keys(st.inputs).forEach(id => {
                        const el = document.getElementById(id);
                        if (!el) return;
                        if (el.tagName === 'SELECT' && st.inputs[id] && !Array.from(el.options).some(o => o.value === String(st.inputs[id]))) {
                            el.add(new Option(String(st.inputs[id + '-search'] || st.inputs[id]), String(st.inputs[id])));
                        }
                        if (el.type === 'checkbox' || el.type === 'radio') el.checked = !!st.inputs[id];
                        else if (el.value !== st.inputs[id]) el.value = st.inputs[id];
                    });
                }
                if (Array.isArray(st.draftRows) && st.draftRows.length > 0 && Array.isArray(window.rows) && !new URLSearchParams(window.location.search).get('id')) {
                    window.rows = st.draftRows;
                    if (typeof window.renderGrid === 'function') window.renderGrid();
                    if (typeof window.recalcAll === 'function') window.recalcAll();
                }
                if (typeof window.updateLedgerButton === 'function') window.updateLedgerButton();
                if (typeof window.updateBalances === 'function') window.updateBalances();
                if (typeof window.updateLiveTafqeetAndBalances === 'function') window.updateLiveTafqeetAndBalances();
            };
            applyDraft();
            setTimeout(applyDraft, 160);
            if (st.scrollY) setTimeout(() => window.scrollTo(0, st.scrollY), 60);
        } catch (_) {}
    };

    const _isSeamlessCarrierFrame = (function(){
        try { return (window.self !== window.top) && !!(window.frameElement && window.frameElement.id === 'elsajana-seamless-carrier'); } catch (_) { return false; }
    })();
    const _navKeepRadio = function(destUrl) {
        if (!destUrl) return false;
        if (window.self === window.top && typeof window.trySeamlessNavigate === 'function' && window.trySeamlessNavigate(destUrl)) {
            return true;
        }
        window.location.href = destUrl;
        return true;
    };

    try {
        const isEmbeddedPreview = (window.self !== window.top && !_isSeamlessCarrierFrame) || window.location.search.includes('inModal=1') || curPath.includes('preview-balances-design.php') || curPath.includes('preview-ledger.php');
        if (!isEmbeddedPreview) {
            let stack = JSON.parse(sessionStorage.getItem(STACK_KEY) || '[]');
            if (!Array.isArray(stack)) stack = [];
            if (isMainDash) {
                stack = [curPath];
            } else if (stack[stack.length - 1] !== curPath) {
                stack.push(curPath);
                if (stack.length > 25) stack = stack.slice(-25);
            }
            sessionStorage.setItem(STACK_KEY, JSON.stringify(stack));
        }
    } catch (_) {}

    window.addEventListener('pagehide', window.magaiesSaveCurrentScreenState);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.magaiesRestoreScreenState);
    else setTimeout(window.magaiesRestoreScreenState, 20);

    // Universal Single-Window Navigation Interceptor (keeps all internal ERP drilldowns in the same tab + preserves draft state)
    const _origWinOpen = window.open;
    const _isInternalErpScreen = function(rawUrl, features) {
        if (!rawUrl || typeof rawUrl !== 'string') return false;
        const u = rawUrl.trim();
        if (!u || /^(about:|blob:|data:|javascript:|mailto:|tel:|whatsapp:)/i.test(u)) return false;
        if (features && /width\s*=|height\s*=/i.test(String(features))) return false;
        if (/preview-|print|export|pdf|barcode|qr|wa\.me|whatsapp\.com|youtube\.com/i.test(u)) return false;
        try {
            const parsed = new URL(u, window.location.href);
            if (parsed.origin !== window.location.origin) return false;
            return /\.php(\?|$|#)/i.test(parsed.pathname + parsed.search);
        } catch (_) { return false; }
    };
    window.magaiesNavigateSameWindow = function(targetUrl) {
        window.magaiesSaveCurrentScreenState();
        window.isNavigatingBack = true;
        window.formDirty = false;
        window.onbeforeunload = null;
        _navKeepRadio(targetUrl);
        return window;
    };
    window.open = function(url, target, features) {
        if (_isInternalErpScreen(url, features)) return window.magaiesNavigateSameWindow(url);
        return _origWinOpen.apply(window, arguments);
    };
    document.addEventListener('click', function(e) {
        const a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!a || e.ctrlKey || e.metaKey || e.shiftKey || a.hasAttribute('download')) return;
        const href = a.getAttribute('href') || '';
        if (a.getAttribute('target') === '_blank' && _isInternalErpScreen(href, '')) {
            e.preventDefault();
            window.magaiesNavigateSameWindow(href);
        } else if (_isInternalErpScreen(href, '')) {
            window.magaiesSaveCurrentScreenState();
        }
    }, true);

    // 1-Step Sequential Back (LIFO: Open Modal/Preview -> Direct Return if Drilled-In -> Editor-to-Hub -> Previous Screen in Stack)
    window.magaiesGoBackStepLIFO = function() {
        if (window.self !== window.top && !_isSeamlessCarrierFrame && window.parent && window.parent !== window) {
            const pModal = window.parent.document.getElementById('preset-preview-modal');
            if (pModal && window.parent.getComputedStyle(pModal).display !== 'none') {
                if (typeof window.parent.closeBalancesPresetModal === 'function') window.parent.closeBalancesPresetModal();
                else if (typeof window.parent.closeLedgerPresetModal === 'function') window.parent.closeLedgerPresetModal();
                else pModal.style.display = 'none';
                return false;
            }
        }
        const openModals = Array.from(document.querySelectorAll('#preset-preview-modal, #mgv-owner-modal, .modal-overlay, .modal, [id$="-modal"], [id$="-overlay"]')).filter(m => {
            const cs = window.getComputedStyle(m);
            return cs.display !== 'none' && cs.visibility !== 'hidden' && parseFloat(cs.opacity || '1') > 0 && m.offsetWidth > 0;
        });
        if (openModals.length > 0) {
            const topModal = openModals[openModals.length - 1];
            topModal.style.display = 'none';
            topModal.classList.remove('active', 'show', 'open');
            try { if (topModal.id === 'preset-preview-modal') sessionStorage.removeItem('gl_open_preset_idx'); } catch (_) {}
            return false;
        }
        const isDrilledInDoc = /[?&](id|edit|inv|invoice|voucher|accountId|item)=/i.test(window.location.search || '');
        if (!isDrilledInDoc) {
            const purEd = document.getElementById('purchase-editor-view');
            const purHub = document.getElementById('purchase-hub-view');
            if (purEd && purHub && window.getComputedStyle(purEd).display !== 'none') {
                window.magaiesSaveCurrentScreenState();
                if (typeof window.showPurchaseHub === 'function') window.showPurchaseHub();
                else { purEd.style.display = 'none'; purHub.style.display = 'flex'; }
                return false;
            }
            const salEd = document.getElementById('invoice-editor-view') || document.getElementById('sales-editor-view');
            const salHub = document.getElementById('sales-hub-view');
            if (salEd && salHub && window.getComputedStyle(salEd).display !== 'none') {
                window.magaiesSaveCurrentScreenState();
                if (typeof window.showSalesHub === 'function') window.showSalesHub();
                else { salEd.style.display = 'none'; salHub.style.display = 'block'; }
                return false;
            }
        }
        window.magaiesSaveCurrentScreenState();
        window.isNavigatingBack = true;
        window.formDirty = false;
        window.onbeforeunload = null;
        try {
            let stack = JSON.parse(sessionStorage.getItem(STACK_KEY) || '[]');
            if (stack.length > 1) {
                stack.pop();
                const prev = stack[stack.length - 1];
                sessionStorage.setItem(STACK_KEY, JSON.stringify(stack));
                sessionStorage.setItem('magaies_lifo_returning', '1');
                if (prev && prev !== curPath) {
                    _navKeepRadio(prev);
                    return false;
                }
            }
        } catch (_) {}
        if (window.self === window.top && typeof window.trySeamlessNavigate === 'function') {
            if (document.referrer && document.referrer.indexOf(window.location.origin) === 0 && !document.referrer.includes('login.php')) {
                if (window.trySeamlessNavigate(document.referrer)) return false;
            }
            if (window.trySeamlessNavigate('magaiees_unified_dashboard.php')) return false;
        }
        if (window.history.length > 1 && document.referrer && document.referrer.indexOf(window.location.origin) === 0 && !document.referrer.includes('login.php')) {
            window.history.back();
            return false;
        }
        if (typeof window.magaieesGoBack === 'function') return window.magaieesGoBack();
        _navKeepRadio('magaiees_unified_dashboard.php');
        return false;
    };

    // Direct Exit to Main Dashboard Screen
    window.magaiesExitToMainDashboard = function() {
        window.magaiesSaveCurrentScreenState();
        window.isNavigatingBack = true;
        window.formDirty = false;
        window.onbeforeunload = null;
        _navKeepRadio('magaiees_unified_dashboard.php');
        return false;
    };
})();
