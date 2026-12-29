/**
 * ELSAJANA 2027 — Universal Purchase Theme Engine (13 Tones), Strict Daylight Guard (#0F172A),
 * Sidebar-Aware Laser Centering, 10x Telescopic Vector Zoom & Dual View (Compact/Full) + LIFO Back/Exit.
 * Shared across smart-logistics.php, Main Dashboard, Purchase & all Popups/Modals (0ms execution).
 */
(function () {
    'use strict';
    if (window.ElsajanaUniversalUI2027) return;

    const TONES = [
        { id: 'dark_midnight',   name: 'داكن كحلي ملكي (Dark)',         bg: '#0f172a', fg: '#1e293b', brd: '#38bdf8', isDark: true, themeKey: 'midnight_obsidian' },
        { id: 'pure_oled',       name: 'أسود ناصع للشاشات (OLED)',      bg: '#010308', fg: '#090d16', brd: '#0284c7', isDark: true, themeKey: 'pure_oled' },
        { id: 'mocha_brown',     name: 'بني قهوة فخم (Mocha Dark)',     bg: '#1f120d', fg: '#3e2723', brd: '#f59e0b', isDark: true, themeKey: 'mocha_brown' },
        { id: 'slate_twilight',  name: 'رمادي معدني داكن (Slate)',       bg: '#1e293b', fg: '#334155', brd: '#94a3b8', isDark: true, themeKey: 'slate_twilight' },
        { id: 'ivory_default',   name: 'عاجي دافئ (فاتح افتراضي)',       bg: '#d9c39e', fg: '#f3e5ab', brd: '#854d0e', themeKey: 'warm_cream' },
        { id: 'royal_bronze',    name: '👑 الذهبي الملكي (برونزي فاخر)', bg: '#b07239', fg: '#d9a066', brd: '#78350f', themeKey: 'warm_cream' },
        { id: 'platinum_gray',   name: 'رمادي بلاتيني احترافي',          bg: '#64748b', fg: '#94a3b8', brd: '#334155', themeKey: 'exec_gray' },
        { id: 'crystal_silver',  name: 'فضي جليدي ناصع',                 bg: '#cbd5e1', fg: '#e2e8f0', brd: '#64748b', themeKey: 'ultra_white' },
        { id: 'sage_pearl',      name: 'لؤلؤي زمردي هادئ',               bg: '#10b981', fg: '#6ee7b7', brd: '#047857', themeKey: 'warm_cream' },
        { id: 'sky_alabaster',   name: 'سماوي لازوردي فاتح',             bg: '#0284c7', fg: '#38bdf8', brd: '#0369a1', themeKey: 'ultra_white' },
        { id: 'rose_blossom',    name: 'زهري ملكي ناعم (Rose)',          bg: '#ec4899', fg: '#fbcfe8', brd: '#9d174d', themeKey: 'warm_cream' },
        { id: 'warm_mocha_dark', name: 'موكا صحراوي غامق',               bg: '#6b4226', fg: '#9c6b43', brd: '#451a03', themeKey: 'warm_cream' },
        { id: 'deep_slate_dark', name: 'رصاصي فحمي غامق',                bg: '#334155', fg: '#475569', brd: '#0f172a', themeKey: 'exec_gray' }
    ];

    const playToneClickBeep = () => {
        if (typeof window.playGlobalErpSystemSoundTone === 'function') {
            window.playGlobalErpSystemSoundTone();
            return;
        }
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = window._elsUiAudioCtx || (window._elsUiAudioCtx = new Ctx());
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(660, ctx.currentTime);
            gain.gain.setValueAtTime(0.04, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.07);
            osc.connect(gain); gain.connect(ctx.destination);
            osc.start(); osc.stop(ctx.currentTime + 0.07);
        } catch (_) {}
    };

    const getCk = (n) => {
        const m = document.cookie.match(new RegExp('(?:^|; )' + n + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    };

    const applyUnifiedSystemTone = (toneId, notify = false) => {
        const t = TONES.find(x => x.id === toneId) || ((!toneId || ['dark_midnight', 'midnight_obsidian', 'dark', 'pure_oled', 'mocha_brown', 'slate_twilight'].includes(toneId)) ? TONES[0] : TONES[4]);
        const targetTheme = t.themeKey || (t.isDark ? 'midnight_obsidian' : 'warm_cream');
        document.documentElement.setAttribute('data-light-tone', t.id);
        document.documentElement.setAttribute('data-theme', targetTheme);
        document.documentElement.classList.toggle('light-theme', !t.isDark);
        document.documentElement.classList.toggle('dark-theme', !!t.isDark);
        if (document.body) {
            document.body.setAttribute('data-light-tone', t.id);
            document.body.setAttribute('data-theme', targetTheme);
            document.body.classList.toggle('light-theme', !t.isDark);
            document.body.classList.toggle('dark-theme', !!t.isDark);
        }
        try {
            document.cookie = 'magaies_light_tone=' + encodeURIComponent(t.id) + '; path=/; max-age=315360000; SameSite=Lax';
            document.cookie = 'magaies_active_theme=' + encodeURIComponent(targetTheme) + '; path=/; max-age=315360000; SameSite=Lax';
        } catch (_) {}
        const _s = (k, v) => { try { localStorage.setItem(k, v); } catch (_) {} };
        _s('pur_light_tone_palette', t.id);
        _s('magaies_light_tone', t.id);
        ['magaies_active_theme', 'magaiees_global_theme', 'magaiees_mobile_theme', 'ui_theme'].forEach(k => _s(k, targetTheme));
        _s('erp_theme', t.isDark ? 'dark' : 'light');

        // Atomic Bidirectional Theme Contrast Governance:
        // Always restore previously governed inline colors FIRST so switching Light <-> Dark never leaves stale dark ink!
        restoreGovernedContrast(document.body);
        if (rootChangedTone(t.id) || notify) {
            document.querySelectorAll('[data-daylight-scanned]').forEach(el => el.removeAttribute('data-daylight-scanned'));
        }
        if (notify) {
            runStrictDaylightGuardScan();
        } else if (typeof window.requestIdleCallback === 'function') {
            window.requestIdleCallback(() => runStrictDaylightGuardScan(), { timeout: 450 });
        } else {
            setTimeout(() => runStrictDaylightGuardScan(), 120);
        }
        if (notify) {
            playToneClickBeep();
            window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: targetTheme, tone: t.id, isLight: !t.isDark } }));
            if (typeof window.showToast === 'function') window.showToast((t.isDark ? '🌙 ' : '🎨 ') + 'تم تعميم المظهر الموحد: ' + t.name, 'success', 2400);
        }
    };

    const openUniversalErpTonePopover = (anchorEl) => {
        let pop = document.getElementById('els-universal-tone-popover');
        if (!pop) {
            pop = document.createElement('div');
            pop.id = 'els-universal-tone-popover';
            document.body.appendChild(pop);
            document.addEventListener('click', (e) => {
                const isBtn = e.target && e.target.closest && e.target.closest('#sl-master-theme-btn, .msg-quartet-qtheme, .theme-toggle-btn, .msg-quartet-themes, #magaiees-master-themes-btn');
                if (pop.style.display !== 'none' && !pop.contains(e.target) && !isBtn) pop.style.display = 'none';
            });
        }
        if (pop.style.display === 'block') { pop.style.display = 'none'; return; }
        const isDarkNow = !document.documentElement.classList.contains('light-theme');
        const rawToneAttr = document.documentElement.getAttribute('data-light-tone') || localStorage.getItem('magaies_light_tone') || (isDarkNow ? 'dark_midnight' : 'ivory_default');
        const cur = TONES.some(x => x.id === rawToneAttr) ? rawToneAttr : (isDarkNow ? 'dark_midnight' : 'ivory_default');
        const hdrCol = isDarkNow ? '#fde047' : '#0F172A';
        pop.style.cssText = 'position:fixed;z-index:2147483644;background:' + (isDarkNow ? 'linear-gradient(145deg,#0f172a,#1e293b)' : 'linear-gradient(145deg,#fffbf2,#f3ead8)') + ';border:2.5px solid #fbbf24;border-radius:14px;padding:10px;box-shadow:0 18px 42px rgba(0,0,0,0.65);min-width:275px;max-height:86vh;overflow-y:auto;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
        pop.innerHTML = `<div style="color:${hdrCol}!important;-webkit-text-fill-color:${hdrCol}!important;font-weight:900;font-size:0.92rem;margin-bottom:8px;padding-bottom:6px;border-bottom:1px solid rgba(148,163,184,0.35);display:flex;justify-content:space-between;align-items:center;"><span>🎨 المظهر ونغمات النظام (${TONES.length} ثيماً)</span><span style="font-size:0.74rem;color:${isDarkNow ? '#94a3b8' : '#1E293B'}!important;">تطابق 100%</span></div>` +
            TONES.map(t => {
                const txtCol = t.isDark ? '#ffffff' : '#0F172A';
                const btnBg = t.isDark ? `linear-gradient(135deg,${t.fg} 0%,${t.bg} 100%)` : `linear-gradient(135deg,#ffffff 0%,${t.fg} 100%)`;
                return `<button type="button" onclick="window.ElsajanaUniversalUI2027.applyUnifiedSystemTone('${t.id}',true);document.getElementById('els-universal-tone-popover').style.display='none';" style="width:100%;display:flex;align-items:center;gap:10px;padding:7px 10px;margin-bottom:5px;border-radius:9px;cursor:pointer;background:${btnBg}!important;border:${cur === t.id ? '2.5px solid #d97706' : '1.5px solid ' + t.brd}!important;color:${txtCol}!important;-webkit-text-fill-color:${txtCol}!important;font-weight:900;font-size:0.88rem;text-align:right;"><span style="width:26px;height:26px;border-radius:7px;background:linear-gradient(135deg,${t.fg} 0%,${t.bg} 100%);border:2px solid ${t.brd};flex-shrink:0;"></span><span style="flex:1;color:${txtCol}!important;-webkit-text-fill-color:${txtCol}!important;">${t.name}</span>${cur === t.id ? `<span style="color:${t.isDark ? '#fde047' : '#047857'}!important;">✓</span>` : ''}</button>`;
            }).join('');
        const r = anchorEl ? anchorEl.getBoundingClientRect() : { bottom: 60, left: 20 };
        pop.style.top = Math.max(10, Math.min(window.innerHeight - 460, r.bottom + 8)) + 'px';
        pop.style.left = Math.max(12, Math.min(window.innerWidth - 290, r.left)) + 'px';
        pop.style.display = 'block';
    };

    window.openUniversalErpTonePopover = openUniversalErpTonePopover;
    if (typeof window.openPurchaseLightTonePopover !== 'function') window.openPurchaseLightTonePopover = openUniversalErpTonePopover;
    if (typeof window.applyPurchaseLightTone !== 'function') window.applyPurchaseLightTone = applyUnifiedSystemTone;

    // ── SOVEREIGN ATOMIC THEME CONTRAST GOVERNOR (Bidirectional WCAG 2.1 + Gradient-Aware) ──
    const isProtectedDarkBadge = (el) => {
        if (!el || !el.closest) return false;
        return !!el.closest(
            '.m7-solid-badge-guard, .hdr-crown-jewel, .header-flagship-identity-suite, #magaiees-royal-6pod, ' +
            '#dashboard-athkar-container, #mgDesktopOnMobileBar, #exec-sticky-command-bar, ' +
            '#magaiees-prayer-city-modal, #golden-governance-modal, #dash-omni-search-pop, #exec-extra-periods-pop, ' +
            '#header-ext-lang-pop, .dmr-btn, .sl-btn, .sl-fin-pill, .sl-grand-tot-box, .sl-btn-cnt, ' +
            '.grn-fin-cap, .grn-dark-surface-btn, .grn-tot-capsule-usd, .grn-btn-save-primary, #grn-3level-bar, ' +
            '.crystal-btn, .royal-crystal-btn, .bal-card, #wa-both-creditor-card, #wa-modal-live-balance, ' +
            '.header-nav-toggle-btn, .icon-box, #scp-fc1-smart-ai-command-bar, .magaiees-stack-btn, ' +
            '.elsajana-ftoast, .dmr-toast-item, .global-sidebar, .pa-dna-btn, .status-btn.active, ' +
            '.type-chip.active, .preset-ribbon-btn, .hub-tab-btn.active, [data-dark-capsule="1"]'
        );
    };

    const parseRgb = (str) => {
        const m = String(str || '').match(/rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?\)/i);
        if (!m) return null;
        const a = m[4] === undefined ? 1 : parseFloat(m[4]);
        return [parseInt(m[1], 10), parseInt(m[2], 10), parseInt(m[3], 10), isNaN(a) ? 1 : a];
    };

    const relLum = (rgb) => {
        const f = (v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); };
        return 0.2126 * f(rgb[0]) + 0.7152 * f(rgb[1]) + 0.0722 * f(rgb[2]);
    };

    const wcagRatio = (l1, l2) => (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);

    const resolveEffectiveSurfaceLum = (el, defaultLight) => {
        const base = defaultLight ? 248 : 10;
        const blend = (c) => [
            Math.round(c[0] * c[3] + base * (1 - c[3])),
            Math.round(c[1] * c[3] + base * (1 - c[3])),
            Math.round(c[2] * c[3] + base * (1 - c[3]))
        ];
        let p = el;
        while (p && p.nodeType === 1 && p !== document.documentElement) {
            const pcs = window.getComputedStyle(p);
            const bgImg = pcs.backgroundImage || '';
            if (bgImg && bgImg !== 'none' && bgImg.indexOf('gradient') !== -1) {
                const matches = bgImg.match(/rgba?\(\d+,\s*\d+,\s*\d+(?:,\s*[\d.]+)?\)/gi);
                if (matches && matches.length) {
                    let sum = 0, cnt = 0;
                    for (let k = 0; k < matches.length; k++) {
                        const c = parseRgb(matches[k]);
                        if (c && c[3] > 0.25) { sum += relLum(blend(c)); cnt++; }
                    }
                    if (cnt > 0) return sum / cnt;
                }
            }
            const bgc = pcs.backgroundColor;
            if (bgc && bgc !== 'rgba(0, 0, 0, 0)' && bgc !== 'transparent') {
                const brgb = parseRgb(bgc);
                if (brgb && brgb[3] > 0.35) return relLum(blend(brgb));
            }
            p = p.parentElement;
        }
        return defaultLight ? 0.92 : 0.02;
    };

    const restoreGovernedContrast = (root = document.body) => {
        if (!root || !root.querySelectorAll) return;
        const nodes = root.querySelectorAll('[data-daylight-guarded="1"], [data-sg-contrast-gov="1"]');
        for (let i = 0; i < nodes.length; i++) {
            const el = nodes[i];
            if (el.dataset.sgOrigColor !== undefined) {
                if (el.dataset.sgOrigColor) el.style.setProperty('color', el.dataset.sgOrigColor, el.dataset.sgOrigColorPrio || '');
                else el.style.removeProperty('color');
            } else {
                el.style.removeProperty('color');
            }
            if (el.dataset.sgOrigFill !== undefined) {
                if (el.dataset.sgOrigFill) el.style.setProperty('-webkit-text-fill-color', el.dataset.sgOrigFill, el.dataset.sgOrigFillPrio || '');
                else el.style.removeProperty('-webkit-text-fill-color');
            } else {
                el.style.removeProperty('-webkit-text-fill-color');
            }
            el.removeAttribute('data-daylight-guarded');
            el.removeAttribute('data-sg-contrast-gov');
            el.removeAttribute('data-daylight-scanned');
        }
    };

    let _lastScannedTone = '';
    const rootChangedTone = (tid) => { if (_lastScannedTone === tid) return false; _lastScannedTone = tid; return true; };

    const runStrictDaylightGuardScan = (root = document.body) => {
        if (!root || !root.querySelectorAll) return;
        const isLightTheme = document.documentElement.classList.contains('light-theme');
        const sel = 'h1,h2,h3,h4,p,a,button,span,label,strong,td,th,div[style*="color"]';
        const candidates = [];
        // Always prioritize modals, lock overlays & popups first so they are never truncated!
        if (root === document.body) {
            const overlays = document.body.querySelectorAll('[id*="modal"], [id*="lock"], [id*="pop"], .header-tv-popover, .modal-content, .modal-card');
            for (let oi = 0; oi < overlays.length; oi++) {
                const sub = overlays[oi].querySelectorAll(sel);
                for (let sj = 0; sj < sub.length; sj++) candidates.push(sub[sj]);
            }
        }
        const mainList = root.querySelectorAll(sel);
        const cap = Math.min(mainList.length, 2400);
        for (let mi = 0; mi < cap; mi++) candidates.push(mainList[mi]);
        if (!candidates.length) return;

        // Phase 1: Batch ALL style reads first (zero interleaved read/write layout thrashing!)
        const seen = new Set();
        const fixes = [];
        for (let i = 0; i < candidates.length; i++) {
            const el = candidates[i];
            if (seen.has(el)) continue;
            seen.add(el);
            const tag = el.tagName;
            const isKeyControlOrHeading = (tag === 'H1' || tag === 'H2' || tag === 'H3' || tag === 'BUTTON' || tag === 'LABEL' || tag === 'TH');
            if (el.children.length > 0 && !isKeyControlOrHeading) {
                let hasDirectText = false;
                for (let ci = 0; ci < el.childNodes.length; ci++) {
                    if (el.childNodes[ci].nodeType === 3 && el.childNodes[ci].nodeValue && el.childNodes[ci].nodeValue.trim().length > 0) {
                        hasDirectText = true;
                        break;
                    }
                }
                if (!hasDirectText) continue;
            }
            const txt = (el.textContent || '').trim();
            if (!txt || txt.length > 120) continue;
            if (el.closest('svg, script, style, .quran-seamless-track, .sb-holo-brand-lockup, #exec-golden-search-box .omni-inner-hd-btn')) continue;
            const cs = window.getComputedStyle(el);
            if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) < 0.25) continue;
            if (cs.webkitBackgroundClip === 'text' || cs.backgroundClip === 'text') continue;
            const fgRgb = parseRgb(cs.webkitTextFillColor) || parseRgb(cs.color);
            if (!fgRgb || fgRgb[3] < 0.25) continue;

            const fgLum = relLum(fgRgb);
            const bgLum = resolveEffectiveSurfaceLum(el, isLightTheme);
            const cr = wcagRatio(fgLum, bgLum);
            if (cr >= 4.2) continue;

            // Zero-Dead-Zone Mathematical WCAG Choice: pick dark (#0B1120) vs luminous (#FFFFFF/#FEF08A) with highest contrast (>= 4.58:1 always!)
            const darkInkRatio = wcagRatio(0.004, bgLum);
            const lightInkRatio = wcagRatio(0.96, bgLum);
            if (darkInkRatio >= lightInkRatio) {
                // Only protect genuine dark capsules whose real computed surface is dark (bgLum < 0.25)
                if (bgLum < 0.25 && isProtectedDarkBadge(el) && !el.closest('.header-tv-popover, #screens-dropdown-menu')) continue;
                fixes.push({ el, target: '#0B1120' });
            } else {
                const isBrownedGold = (fgRgb[0] >= 100 && fgRgb[0] <= 155 && fgRgb[1] >= 40 && fgRgb[1] <= 90 && fgRgb[2] <= 35);
                fixes.push({ el, target: isBrownedGold ? '#FEF08A' : '#FFFFFF' });
            }
        }

        // Phase 2: Batch ALL DOM/style writes together (1 single reflow!)
        for (let i = 0; i < fixes.length; i++) {
            const { el, target } = fixes[i];
            if (el.dataset.sgOrigColor === undefined) {
                el.dataset.sgOrigColor = el.style.getPropertyValue('color') || '';
                el.dataset.sgOrigColorPrio = el.style.getPropertyPriority('color') || '';
                el.dataset.sgOrigFill = el.style.getPropertyValue('-webkit-text-fill-color') || '';
                el.dataset.sgOrigFillPrio = el.style.getPropertyPriority('-webkit-text-fill-color') || '';
            }
            el.style.setProperty('color', target, 'important');
            el.style.setProperty('-webkit-text-fill-color', target, 'important');
            el.dataset.sgContrastGov = '1';
            el.dataset.daylightGuarded = '1';
            el.setAttribute('data-daylight-scanned', '1');
        }
    };

    window.runSovereignContrastSweep = (root) => {
        restoreGovernedContrast(root || document.body);
        runStrictDaylightGuardScan(root || document.body);
    };

    // Debounced Preventive Observer: automatically governs newly opened Modals, Popups, Dropdowns & Theme toggles!
    let _sgGovTimer = null;
    const scheduleAtomicContrastGovernance = (targetNode) => {
        if (_sgGovTimer) clearTimeout(_sgGovTimer);
        _sgGovTimer = setTimeout(() => {
            _sgGovTimer = null;
            runStrictDaylightGuardScan(targetNode && targetNode.querySelectorAll ? targetNode : document.body);
        }, 75);
    };

    try {
        const _htmlThemeObs = new MutationObserver(() => {
            restoreGovernedContrast(document.body);
            scheduleAtomicContrastGovernance(document.body);
        });
        _htmlThemeObs.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-theme', 'data-light-tone'] });

        const _attachBodyObs = () => {
            if (!document.body) return;
            const _bodyObs = new MutationObserver((muts) => {
                for (let i = 0; i < muts.length; i++) {
                    const m = muts[i];
                    if (m.addedNodes && m.addedNodes.length) {
                        for (let j = 0; j < m.addedNodes.length; j++) {
                            const nd = m.addedNodes[j];
                            if (nd && nd.nodeType === 1 && nd.id !== 'mgDeviceBridgeToast') {
                                scheduleAtomicContrastGovernance(nd);
                                return;
                            }
                        }
                    }
                }
            });
            _bodyObs.observe(document.body, { childList: true });
        };
        if (document.body) _attachBodyObs();
        else document.addEventListener('DOMContentLoaded', _attachBodyObs, { once: true });
    } catch (_) {}

    // ── SIDEBAR-AWARE LASER CENTERING + 10X TELESCOPIC VECTOR ZOOM ──
    let _zoomLevel = 1;
    const syncLaserSidebarGeometry = () => {
        const hasSb = window.innerWidth > 768 && document.body && document.body.classList.contains('has-sidebar') && !document.body.classList.contains('no-sidebar');
        document.documentElement.style.setProperty('--sb-live-w', hasSb ? '62px' : '0px');
    };

    const setTelescopicZoom = (val) => {
        _zoomLevel = Math.max(0.5, Math.min(10, Math.round(val * 100) / 100));
        const stage = document.getElementById('sl-zoom-stage')
            || document.getElementById('grn-zoom-stage')
            || document.getElementById('scp-zoom-stage')
            || document.getElementById('mcp-zoom-stage')
            || document.getElementById('pa-zoom-stage')
            || document.getElementById('mb-zoom-stage')
            || document.getElementById('dmr-zoom-stage')
            || (document.getElementById('purchase-editor-view') && document.getElementById('purchase-editor-view').style.display !== 'none' ? document.getElementById('purchase-editor-view') : null)
            || document.getElementById('purchase-hub-view');
        if (stage) {
            stage.style.zoom = Math.abs(_zoomLevel - 1) < 0.01 ? '' : String(_zoomLevel);
            const pctTxt = Math.round(_zoomLevel * 100) + '%';
            const badge = document.getElementById('sl-zoom-pct-lbl');
            if (badge) badge.textContent = pctTxt;
            const scpB = document.getElementById('scp-fc1-zoom-badge');
            if (scpB) scpB.textContent = '📐 مقاس (6:8): ' + pctTxt;
            const mcpB = document.getElementById('mcpC15ZoomHudVal');
            if (mcpB) mcpB.textContent = pctTxt + ' (6:8)';
            const paB = document.getElementById('pa-c1-zoom-badge');
            if (paB) paB.textContent = '📐 أبعاد (6:8) ' + pctTxt;
            try { localStorage.removeItem('magaies_telescopic_zoom_scale'); } catch (_) {}
        }
    };

    // ── DUAL VIEW (COMPACT / FULL) + SEQUENTIAL LIFO BACK & EXIT ──
    const toggleDualViewMode = () => {
        const isCompact = document.body.classList.toggle('els-compact-mode');
        try { localStorage.setItem('els_sl_compact_mode', isCompact ? '1' : '0'); } catch (_) {}
        const btn = document.getElementById('sl-dual-mode-btn');
        if (btn) btn.innerHTML = isCompact ? '🖥️ الوضع الكامل' : '⚡ الوضع المختصر';
        if (typeof window.showToast === 'function') {
            window.showToast(isCompact ? '⚡ تم التفعيل اللحظي للوضع المختصر السريع' : '🖥️ تم التفعيل اللحظي للوضع المحاسبي الكامل', 'success', 2000);
        }
    };

    const sequentialGoBack = () => {
        // Step 1: Close any open modal or popover first
        const openPop = document.getElementById('els-universal-tone-popover');
        if (openPop && openPop.style.display === 'block') { openPop.style.display = 'none'; return; }
        if (typeof window.handleGrnOneStepBack === 'function' && window.handleGrnOneStepBack()) return;
        const scpDynModals = document.querySelectorAll('.scp-fc1-modal-overlay, #mgC14GlobalReportModal[style*="flex"], .preview-modal[style*="flex"], .fc1-modal-open, .fc2-modal-open');
        if (scpDynModals.length > 0) {
            scpDynModals.forEach(m => {
                if (m.classList.contains('scp-fc1-modal-overlay')) m.remove();
                else if (m.classList.contains('fc1-modal-open') || m.classList.contains('fc2-modal-open')) m.classList.remove('fc1-modal-open', 'fc2-modal-open');
                else m.style.display = 'none';
            });
            return;
        }
        const mcpSplit = document.getElementById('mcpFc1SplitScreenOverlay');
        if (mcpSplit && mcpSplit.classList.contains('fc1-split-open')) { mcpSplit.classList.remove('fc1-split-open'); document.body.classList.remove('mcp-fc1-split-active'); return; }
        const paModal = document.getElementById('pa-c1-nested-modal-overlay');
        if (paModal && (paModal.classList.contains('show') || paModal.style.display === 'flex')) { if (typeof window.closePaC1Modal === 'function') window.closePaC1Modal(); else paModal.style.display = 'none'; return; }
        const mbCtx = document.querySelectorAll('#columnContextMenu[style*="block"], #partnerContextMenu[style*="block"]');
        if (mbCtx.length > 0) { mbCtx.forEach(m => { m.style.display = 'none'; }); return; }
        const mbSetSb = document.getElementById('settings-sidebar');
        if (mbSetSb && mbSetSb.classList.contains('open')) { if (typeof window.toggleSettingsSidebar === 'function') window.toggleSettingsSidebar(); else mbSetSb.classList.remove('open'); return; }
        const mbVisHub = document.getElementById('visual-intelligence-hub');
        if (mbVisHub && mbVisHub.style.display !== 'none' && mbVisHub.offsetParent !== null) { if (typeof window.toggleVisualHub === 'function') window.toggleVisualHub(); else mbVisHub.style.display = 'none'; return; }
        const dmrHud = document.getElementById('dmr-smart-guide-micro-hud');
        if (dmrHud && dmrHud.style.display !== 'none') { if (window.DailyMasterSupremeEngine && typeof window.DailyMasterSupremeEngine.closeSmartGuideHud === 'function') window.DailyMasterSupremeEngine.closeSmartGuideHud(); else dmrHud.style.display = 'none'; return; }
        const dmrModals = document.querySelectorAll('.dmr-modal-backdrop.active');
        if (dmrModals.length > 0) { dmrModals[dmrModals.length - 1].classList.remove('active'); return; }
        const openModals = document.querySelectorAll('.modal-overlay[style*="flex"], .modal-overlay.open, .modal-overlay.visible, .modal-overlay.show, #sl-cols-drawer[style*="block"]');
        if (openModals.length > 0) {
            openModals.forEach(m => { m.style.display = 'none'; m.classList.remove('open', 'visible', 'show'); });
            return;
        }
        const paDet = document.getElementById('detail-content');
        if (paDet && paDet.style.display !== 'none' && typeof window.resetSelection === 'function') { window.resetSelection(); return; }
        const editWarnBanner = document.getElementById('edit-warning-banner');
        if (editWarnBanner && editWarnBanner.style.display !== 'none' && typeof window.cancelEditOldVoucher === 'function') {
            window.cancelEditOldVoucher();
            return;
        }
        // Step 2: If in smart-logistics with an active loaded document, clear back to clean registry view
        const invInput = document.getElementById('sl-doc-no-display') || document.getElementById('sl-lbl-inv-no');
        if (invInput && invInput.textContent && invInput.textContent.trim() !== '---' && invInput.textContent.trim() !== '' && window._slCurrentLoadedDoc) {
            window._slCurrentLoadedDoc = null;
            const reg = document.getElementById('sl-registry-card');
            if (reg) reg.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        // Step 3: LIFO Back Stack
        if (typeof window.magaiesGoBackStepLIFO === 'function') { window.magaiesGoBackStepLIFO(); return; }
        if (window.history.length > 1) { window.history.back(); return; }
        window.location.href = 'magaiees_unified_dashboard.php';
    };

    const directExitToMain = () => {
        if (typeof window.magaiesExitToMainDashboard === 'function') { window.magaiesExitToMainDashboard(); return; }
        window.location.href = 'magaiees_unified_dashboard.php';
    };

    // ── INJECT UNIFIED CSS VARIABLES & STRICT DAYLIGHT RULES ──
    const injectUnifiedStyles = () => {
        if (document.getElementById('els-universal-constitution1-css')) return;
        const st = document.createElement('style');
        st.id = 'els-universal-constitution1-css';
        st.textContent = `
            /* All 13 System Themes & Tones Unified Variables (4 Dark + 9 Light) */
            :root:not(.light-theme), :root:not(.light-theme)[data-light-tone="dark_midnight"] { --dk-canvas:#010308; --dk-card-1:#1b3159; --dk-card-2:#132341; --dk-sub-1:#0b1120; --dk-border:#38bdf8; }
            :root:not(.light-theme)[data-light-tone="pure_oled"], :root[data-theme="pure_oled"] { --dk-canvas:#000000; --dk-card-1:#050811; --dk-card-2:#020409; --dk-sub-1:#000000; --dk-border:#0284c7; }
            :root:not(.light-theme)[data-light-tone="mocha_brown"], :root[data-theme="mocha_brown"] { --dk-canvas:#120906; --dk-card-1:#3b2318; --dk-card-2:#24140e; --dk-sub-1:#140b07; --dk-border:#f59e0b; }
            :root:not(.light-theme)[data-light-tone="slate_twilight"], :root[data-theme="slate_twilight"] { --dk-canvas:#0f172a; --dk-card-1:#334155; --dk-card-2:#1e293b; --dk-sub-1:#0f172a; --dk-border:#94a3b8; }
            :root.light-theme[data-light-tone="rose_blossom"] { --lt-canvas-1:#fce7f3; --lt-canvas-2:#fbcfe8; --lt-hdr-1:#fdf2f8; --lt-hdr-2:#fce7f3; --lt-hdr-3:#f9a8d4; --lt-card-1:#ffffff; --lt-card-2:#fdf2f8; --lt-sub-1:#ffffff; --lt-sub-2:#fce7f3; --lt-th-1:#fce7f3; --lt-th-2:#fbcfe8; --lt-row-odd:#ffffff; --lt-row-even:#fdf2f8; --lt-border:#9d174d; --lt-border-hover:#db2777; --lt-ink:#0F172A; }

            html:not(.light-theme) #sl-main-wrapper ~ style,
            html:not(.light-theme) body[data-logistics-mode] { background: var(--dk-canvas, #010308) !important; color: #ffffff !important; }
            html:not(.light-theme) body[data-logistics-mode] .sl-glass-card,
            html:not(.light-theme) body[data-logistics-mode] .sl-floating-summary {
                background: linear-gradient(145deg, var(--dk-card-1, #1b3159) 0%, var(--dk-card-2, #132341) 100%) !important;
                border: 2px solid var(--dk-border, #38bdf8) !important;
                animation: none !important;
            }
            :root.light-theme .sl-glass-card, :root.light-theme .sl-floating-summary { animation: none !important; }

            /* Strict Daylight Contrast Guard across Screen, Main Dashboard & All Modals */
            :root.light-theme #sl-top-cockpit-bar h1,
            :root.light-theme #sl-main-title-banner {
                background: linear-gradient(135deg, #ffffff 0%, var(--lt-sub-2, #fbf4e6) 100%) !important;
                color: #0F172A !important; -webkit-text-fill-color: #0F172A !important;
                border: 2px solid var(--lt-border, #5c2808) !important;
            }
            :root.light-theme #sl-reg-wh-filter,
            :root.light-theme #sl-reg-limit,
            :root.light-theme .modal-overlay .modal-card,
            :root.light-theme .modal-overlay .modal-card h3,
            :root.light-theme .modal-overlay .modal-card label,
            :root.light-theme .modal-overlay .modal-card div:not(.sl-btn),
            :root.light-theme #sl-mobile-bridge-modal div:not(.sl-btn) {
                color: #0F172A !important; -webkit-text-fill-color: #0F172A !important;
            }
            :root.light-theme .modal-overlay .modal-card {
                background: linear-gradient(145deg, #ffffff 0%, var(--lt-card-2, #fcf7ee) 100%) !important;
                border: 2.5px solid var(--lt-border, #5c2808) !important;
            }

            /* Purchase 13-Tone Unification & Sculpted Borders for Single, Multi Cash Payment, Posting Accounts, Main Balances & Child Modals */
            #mcp-proportional-root ~ .ambient-bg, body:has(#mcp-proportional-root) > .ambient-bg, body:has(#pa-proportional-root) > .ambient-bg, body:has(#mb-proportional-root) > .ambient-bg { display: none !important; animation: none !important; }
            :root.light-theme #mb-proportional-root .report-header, :root.light-theme #mb-proportional-root #analytics-dashboard, :root.light-theme #mb-proportional-root #analytics-dashboard > div > div, :root.light-theme #mb-proportional-root #print-container, :root.light-theme #mb-proportional-root .v-chart-card, :root.light-theme #mb-proportional-root .v-section-banner, :root.light-theme #columnContextMenu, :root.light-theme #partnerContextMenu, :root.light-theme #settings-sidebar { background: linear-gradient(145deg, var(--lt-card-1, #ffffff) 0%, var(--lt-card-2, #fcf7ee) 100%) !important; border: 2.5px solid var(--lt-border, #5c2808) !important; color: #0F172A !important; text-shadow: none !important; }
            html:not(.light-theme) #mb-proportional-root .report-header, html:not(.light-theme) #mb-proportional-root #analytics-dashboard, html:not(.light-theme) #mb-proportional-root #print-container, html:not(.light-theme) #mb-proportional-root .v-chart-card, html:not(.light-theme) #columnContextMenu, html:not(.light-theme) #partnerContextMenu, html:not(.light-theme) #settings-sidebar { background: linear-gradient(145deg, var(--dk-card-1, #1b3159) 0%, var(--dk-card-2, #132341) 100%) !important; border: 2px solid var(--dk-border, #38bdf8) !important; color: #ffffff !important; }
            :root.light-theme #mb-proportional-root input:not([type="checkbox"]):not([type="radio"]):not([type="color"]):not([type="range"]), :root.light-theme #mb-proportional-root select, :root.light-theme #settings-sidebar input:not([type="checkbox"]):not([type="color"]):not([type="range"]), :root.light-theme #settings-sidebar select { background-color: #FFFFFF !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; border: 2px solid var(--lt-border, #5c2808) !important; font-weight: 900 !important; }
            :root.light-theme #mb-proportional-root #kpi-dr, :root.light-theme #mb-proportional-root #kpi-dr-foreign { color: #047857 !important; -webkit-text-fill-color: #047857 !important; text-shadow: none !important; }
            :root.light-theme #mb-proportional-root #kpi-cr, :root.light-theme #mb-proportional-root #kpi-cr-foreign { color: #be123c !important; -webkit-text-fill-color: #be123c !important; text-shadow: none !important; }
            :root.light-theme #mb-proportional-root #kpi-bal, :root.light-theme #mb-proportional-root #kpi-bal-foreign { color: #0369a1 !important; -webkit-text-fill-color: #0369a1 !important; text-shadow: none !important; }
            :root.light-theme #mb-proportional-root #analytics-dashboard div, :root.light-theme #mb-proportional-root #analytics-dashboard span, :root.light-theme #mb-proportional-root .v-chart-card h4, :root.light-theme #mb-proportional-root .v-chart-card span, :root.light-theme #columnContextMenu div, :root.light-theme #partnerContextMenu div, :root.light-theme #settings-sidebar label, :root.light-theme #settings-sidebar h3, :root.light-theme #settings-sidebar p { text-shadow: none !important; }
            :root.light-theme #pa-proportional-root .filters-wrapper,
            :root.light-theme #pa-proportional-root .master-pane,
            :root.light-theme #pa-proportional-root .detail-pane,
            :root.light-theme #pa-proportional-root .pa-c1-card,
            :root.light-theme .pa-c1-modal-box,
            :root.light-theme #custom-confirm-modal .modal-box { background: linear-gradient(145deg, var(--lt-card-1, #ffffff) 0%, var(--lt-card-2, #fcf7ee) 100%) !important; border: 2.5px solid var(--lt-border, #5c2808) !important; color: #0F172A !important; }
            html:not(.light-theme) #pa-proportional-root .filters-wrapper,
            html:not(.light-theme) #pa-proportional-root .master-pane,
            html:not(.light-theme) #pa-proportional-root .detail-pane,
            html:not(.light-theme) #pa-proportional-root .pa-c1-card,
            html:not(.light-theme) .pa-c1-modal-box { background: linear-gradient(145deg, var(--dk-card-1, #1b3159) 0%, var(--dk-card-2, #132341) 100%) !important; border: 2px solid var(--dk-border, #38bdf8) !important; color: #ffffff !important; }
            :root.light-theme #pa-proportional-root input:not([type="checkbox"]):not([type="radio"]), :root.light-theme #pa-proportional-root select, :root.light-theme .pa-c1-modal-box input, :root.light-theme .pa-c1-modal-box select { background-color: #FFFFFF !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; border: 2px solid var(--lt-border, #5c2808) !important; font-weight: 900 !important; }
            :root.light-theme #pa-proportional-root .type-filters a, :root.light-theme #pa-proportional-root .type-chip:not(.active), :root.light-theme #pa-proportional-root #pa-c7-conn-led, :root.light-theme #pa-proportional-root #pa-kpi-unposted-tafqeet, :root.light-theme #pa-proportional-root #pa-kpi-balance-seal, :root.light-theme #pa-proportional-root #pa-kpi-crdt-sync { color: #0F172A !important; -webkit-text-fill-color: #0F172A !important; font-weight: 900 !important; }
            :root.light-theme #scp-proportional-root .single-unified-form,
            :root.light-theme #mcp-proportional-root #main-form-panel,
            :root.light-theme #mcp-proportional-root .account-block { background: linear-gradient(145deg, var(--lt-card-1, #ffffff) 0%, var(--lt-card-2, #fcf7ee) 100%) !important; border: 2.5px solid var(--lt-border, #5c2808) !important; color: #0F172A !important; }
            :root.light-theme #scp-proportional-root .sub-header-bar,
            :root.light-theme #mcp-proportional-root #payment-methods-row { background: linear-gradient(135deg, var(--lt-sub-1, #ffffff) 0%, var(--lt-sub-2, #fbf4e6) 100%) !important; border: 2px solid var(--lt-border, #5c2808) !important; color: #0F172A !important; }
            html:not(.light-theme) #scp-proportional-root .single-unified-form,
            html:not(.light-theme) #mcp-proportional-root #main-form-panel { background: linear-gradient(145deg, var(--dk-card-1, #1b3159) 0%, var(--dk-card-2, #132341) 100%) !important; border: 2px solid var(--dk-border, #38bdf8) !important; }
            :root.light-theme .scp-fc1-modal-card, :root.light-theme .mg-c14-modal-card, :root.light-theme .mcp-fc1-modal-card, :root.light-theme .mcp-fc2-modal-card { background: linear-gradient(145deg, #ffffff 0%, var(--lt-card-2, #fcf7ee) 100%) !important; border: 2.5px solid var(--lt-border, #5c2808) !important; color: #0F172A !important; }
            :root.light-theme #scp-proportional-root input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]):not([type="hidden"]),
            :root.light-theme #scp-proportional-root select, :root.light-theme #scp-proportional-root textarea,
            :root.light-theme #mcp-proportional-root input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]):not([type="hidden"]),
            :root.light-theme #mcp-proportional-root select, :root.light-theme #mcp-proportional-root textarea { background-color: #FFFFFF !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; border: 2px solid var(--lt-border, #5c2808) !important; font-weight: 900 !important; }
            html:not(.light-theme) #scp-proportional-root input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]):not([type="hidden"]),
            html:not(.light-theme) #scp-proportional-root select, html:not(.light-theme) #scp-proportional-root textarea,
            html:not(.light-theme) #mcp-proportional-root input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]):not([type="hidden"]),
            html:not(.light-theme) #mcp-proportional-root select, html:not(.light-theme) #mcp-proportional-root textarea { background-color: #000000 !important; color: #FFFFFF !important; -webkit-text-fill-color: #FFFFFF !important; border: 1.8px solid rgba(255,255,255,0.28) !important; font-weight: 900 !important; }

            /* Unified Screen Geometry & Harmonious Proportions across ALL Main Screens (100% Edge-to-Edge Zero Empty Margins) */
            #pur-proportional-root, #sales-proportional-root, #grn-proportional-root, #scp-proportional-root, #mcp-proportional-root, #pa-proportional-root, #mb-proportional-root, #dmr-proportional-root, #gl-proportional-root, #md-proportional-root, #sl-main-wrapper, .vouchers-container, .settings-container, .dashboard-container, .dashboard-wrapper, .hub-container, .analytics-container, .eng-container, .main-container, .page-container, .report-container, .transfer-container, .audit-container, .alarm-main, .md-content-area, .br-wrap, .bc-wrap, .ent-wrap, .pkg-shell, .sc-wrap, .gov-wrap, .bs-wrap, .crs-wrap, .dr-wrap, .sa-wrap {
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
                margin-left: 0 !important;
                margin-right: 0 !important;
                margin-inline: 0 !important;
                box-sizing: border-box !important;
            }
            /* Multi-column / dense 15-column screens always receive full 100% edge-to-edge width */
            #mcp-proportional-root, #pur-proportional-root, #sales-proportional-root, #grn-proportional-root, #mb-proportional-root, #gl-proportional-root {
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
            }
            .modal-overlay .modal-card, .md-child-modal, .pa-c1-modal-box, .scp-fc1-modal-card, .mcp-fc1-modal-card, .mg-c14-modal-card {
                font-family: var(--mg-lvl-modals-font, var(--magaiees-active-font, 'Cairo', 'Tajawal', sans-serif)) !important;
                font-size: calc(1rem * var(--mg-lvl-modals-scale, 1));
                box-sizing: border-box !important;
            }
            /* ربط الشريط الجانبي والنافذة المنبثقة الجانبية وبطاقات إجماليات دفتر الأستاذ بلون السمة المختارة تلقائياً */
            :root.light-theme .global-sidebar,
            :root.light-theme #magaiees-panoramic-flyout,
            :root.light-theme #magaies-panoramic-flyout,
            :root.light-theme .panoramic-flyout-panel,
            :root.light-theme #panoramic-flyout-overlay .flyout-card {
                background: linear-gradient(160deg, var(--lt-hdr-1, #fffbf2) 0%, var(--lt-card-2, #f5ebd6) 100%) !important;
                border-color: var(--lt-border, #78350f) !important;
                color: var(--lt-ink, #0F172A) !important;
            }
            :root.light-theme .global-sidebar *,
            :root.light-theme #magaiees-panoramic-flyout *:not(.badge),
            :root.light-theme #magaies-panoramic-flyout *:not(.badge) {
                color: var(--lt-ink, #0F172A) !important;
                text-shadow: none !important;
            }
            :root.light-theme .gl-summary-strip > div,
            :root.light-theme .gl-kpi-card,
            :root.light-theme #gl-proportional-root .summary-card {
                background: linear-gradient(145deg, var(--lt-card-1, #ffffff) 0%, var(--lt-sub-2, #fbf4e6) 100%) !important;
                border: 2.2px solid var(--lt-border, #78350f) !important;
                color: var(--lt-ink, #0F172A) !important;
                box-shadow: 0 4px 12px rgba(0,0,0,0.08) !important;
            }
            html:not(.light-theme) .global-sidebar,
            html:not(.light-theme) #magaiees-panoramic-flyout,
            html:not(.light-theme) #magaies-panoramic-flyout,
            html:not(.light-theme) .panoramic-flyout-panel {
                background: linear-gradient(160deg, var(--dk-card-1, #1b3159) 0%, var(--dk-canvas, #010308) 100%) !important;
                border-color: var(--dk-border, #38bdf8) !important;
            }
            #pa-proportional-root, #mb-proportional-root, #dmr-proportional-root { overflow-y: auto !important; overflow-x: auto !important; font-family: 'Cairo', 'Tajawal', 'Outfit', sans-serif !important; }
            :root.light-theme #dmr-proportional-root .no-print.bg-slate-900\/80 { background: linear-gradient(145deg, var(--lt-card-1, #ffffff) 0%, var(--lt-card-2, #fcf7ee) 100%) !important; border: 2.5px solid var(--lt-border, #5c2808) !important; color: #0F172A !important; }
            :root.light-theme #dmr-proportional-root .bg-slate-800\/80, :root.light-theme #dmr-proportional-root .bg-slate-800\/60 { background: var(--lt-sub-2, #fbf4e6) !important; border: 1.8px solid var(--lt-border, #5c2808) !important; color: #0F172A !important; }
            :root.light-theme #dmr-proportional-root input:not([type="checkbox"]):not([type="radio"]):not([type="color"]):not([type="range"]), :root.light-theme #dmr-proportional-root select, :root.light-theme .dmr-modal-box input:not([type="checkbox"]):not([type="radio"]), :root.light-theme .dmr-modal-box select { background-color: #FFFFFF !important; color: #000000 !important; -webkit-text-fill-color: #000000 !important; border: 2px solid var(--lt-border, #5c2808) !important; font-weight: 900 !important; }
            #mb-proportional-root th, #mb-proportional-root td, #mb-proportional-root label, #mb-proportional-root button:not(.preset-ribbon-btn) { white-space: normal !important; text-overflow: clip !important; }

            /* Dual View: Compact Mode */
            body.els-compact-mode #sl-qr-camera-card,
            body.els-compact-mode .sl-fin-strip-bar,
            body.els-compact-mode #grn-hub-fin-strip,
            body.els-compact-mode #grn-party-fin-strip,
            body.els-compact-mode #grn-hub-filters-bar,
            body.els-compact-mode #grn-c15-master-bar,
            body.els-compact-mode #scp-fc1-smart-ai-command-bar,
            body.els-compact-mode #scp-proportional-root .group-balances,
            body.els-compact-mode #scp-fc2-live-summary-strip,
            body.els-compact-mode #mcp-proportional-root #auto-send-control-wrapper,
            body.els-compact-mode #mcpFc1AiTopCommandBar,
            body.els-compact-mode #pa-c1-kpi-strip,
            body.els-compact-mode #pa-proportional-root #type-filters,
            body.els-compact-mode #mb-proportional-root .report-header .filter-row:first-child,
            body.els-compact-mode #mb-proportional-root #analytics-dashboard,
            body.els-compact-mode #dmr-peace-of-mind-banner,
            body.els-compact-mode #dmr-visual-analytics-suite,
            body.els-compact-mode #dmr-financial-position-hub { display: none !important; }
            body.els-compact-mode #sl-inspection-cockpit { grid-template-columns: 1fr !important; }
        `;
        document.head.appendChild(st);
        if (!document.getElementById('magaies-ophthalmic-ergo-css')) {
            const lk = document.createElement('link');
            lk.id = 'magaies-ophthalmic-ergo-css';
            lk.rel = 'stylesheet';
            lk.href = 'css/ophthalmic-ergonomics-2027.css?v=2027_zero_margins_v124';
            document.head.appendChild(lk);
        }
    };

    injectUnifiedStyles();
    const initTone = getCk('magaies_light_tone') || localStorage.getItem('magaies_light_tone') || localStorage.getItem('pur_light_tone_palette') || 'ivory_default';
    applyUnifiedSystemTone(initTone, false);

    document.addEventListener('DOMContentLoaded', () => {
        applyUnifiedSystemTone(getCk('magaies_light_tone') || localStorage.getItem('magaies_light_tone') || initTone, false);
        syncLaserSidebarGeometry();
        window.addEventListener('resize', syncLaserSidebarGeometry, { passive: true });

        // Overlay sidebar never shifts body width — keep zero-reflow geometry locked without ResizeObserver oscillation
        syncLaserSidebarGeometry();

        // Wrap Smart-Logistics or Purchase-Receipt content below top bar into zoom stage so top bar & sidebar stay rock-steady during 10x zoom
        const wrap = document.getElementById('sl-main-wrapper');
        const topBar = document.getElementById('sl-top-cockpit-bar');
        if (wrap && topBar && !document.getElementById('sl-zoom-stage')) {
            const stage = document.createElement('div');
            stage.id = 'sl-zoom-stage';
            stage.style.cssText = 'display:flex;flex-direction:column;gap:8px;width:100%;transform-origin:top center;';
            while (topBar.nextSibling) stage.appendChild(topBar.nextSibling);
            wrap.appendChild(stage);
        }
        /* zero-flicker: skip DOM rewrap on page load to prevent screen jump */

        // Universal Auto-Select on Focus + Inline Math Calculator (12*24) + Arabic Digit Normalization (0ms)
        const _arMap = {'٠':'0','١':'1','٢':'2','٣':'3','٤':'4','٥':'5','٦':'6','٧':'7','٨':'8','٩':'9','۰':'0','۱':'1','۲':'2','۳':'3','۴':'4','۵':'5','۶':'6','۷':'7','۸':'8','۹':'9'};
        const evalInlineMathField = (el) => {
            if (!el || el.tagName !== 'INPUT' || el.readOnly || el.disabled) return;
            const idOrCls = (el.id + ' ' + el.className).toLowerCase();
            if (!/(amount|rate|price|qty|total|discount|tax|cost|paid|cash|bank|cheque)/.test(idOrCls) && el.inputMode !== 'decimal') return;
            const norm = String(el.value || '').replace(/[٠-٩۰-۹]/g, d => _arMap[d] || d).replace(/,/g, '').trim();
            if (/^[\d.+\-*/()\s]+$/.test(norm) && /[+\-*/]/.test(norm)) {
                try {
                    const res = Function('"use strict"; return (' + norm + ')')();
                    if (typeof res === 'number' && isFinite(res) && res >= 0) {
                        el.value = String(Math.round(res * 100) / 100);
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                } catch (_) {}
            }
        };
        document.addEventListener('focusin', (ev) => {
            const t = ev.target;
            if (t && t.tagName === 'INPUT' && !t.readOnly && !['checkbox','radio','range','color','file','date'].includes(t.type)) {
                setTimeout(() => { try { if (document.activeElement === t) t.select(); } catch (_) {} }, 10);
            }
        }, true);
        document.addEventListener('keydown', (ev) => { if (ev.key === 'Enter') evalInlineMathField(ev.target); }, true);
        document.addEventListener('blur', (ev) => evalInlineMathField(ev.target), true);

        document.body.classList.remove('els-compact-mode');
        try { localStorage.removeItem('els_sl_compact_mode'); } catch (_) {}

        // Populate Sovereign Command Strip (13 Themes + LIFO Back + Exit — without Compact Mode or 100% Zoom Capsule)
        const slot = document.getElementById('magaies-quartet-header-slot');
        const hasGlobalHdrStack = !!document.getElementById('magaiees-master-themes-btn');
        const curPage = (window.location.pathname.split('/').pop() || '').toLowerCase();
        const isMainDash = (curPage === '' || curPage === 'index.php' || curPage === 'magaiees_unified_dashboard.php');
        const oldLawBar = document.getElementById('sl-sovereign-law1-bar'); if (oldLawBar) oldLawBar.remove();
        setTelescopicZoom(1);

        let _dlTimer = 0;
        const _dlPending = new Set();
        if (typeof MutationObserver !== 'undefined') {
            new MutationObserver((mutations) => {
                if (!document.documentElement.classList.contains('light-theme')) return;
                for (let i = 0; i < mutations.length; i++) {
                    const an = mutations[i].addedNodes;
                    for (let j = 0; j < an.length; j++) {
                        const n = an[j];
                        if (n.nodeType === 1 && (!n.closest || !n.closest('#pos-grid, #purchase-grid, #preview-table, .custom-dropdown-list'))) {
                            _dlPending.add(n);
                        }
                    }
                }
                if (!_dlPending.size || _dlTimer) return;
                _dlTimer = setTimeout(() => {
                    _dlTimer = 0;
                    const runBatch = () => {
                        _dlPending.forEach(n => { if (n.isConnected) runStrictDaylightGuardScan(n); });
                        _dlPending.clear();
                    };
                    if (typeof window.requestIdleCallback === 'function') window.requestIdleCallback(runBatch, { timeout: 500 });
                    else runBatch();
                }, 260);
            }).observe(document.body, { childList: true, subtree: true });
        }
        if (typeof window.requestIdleCallback === 'function') window.requestIdleCallback(() => runStrictDaylightGuardScan(), { timeout: 600 });
        else setTimeout(() => runStrictDaylightGuardScan(), 120);
        applyScreenErgonomics();
        const pinOphthLast = () => {
            const ophthLk = document.getElementById('magaies-ophthalmic-ergo-css');
            if (ophthLk && document.body) document.body.appendChild(ophthLk);
            if (window.MagaieesTypography && typeof window.MagaieesTypography.repinStyle === 'function') {
                window.MagaieesTypography.repinStyle();
            } else {
                const uniTypo = document.getElementById('magaiees-typography-universal-style');
                if (uniTypo && document.body) document.body.appendChild(uniTypo);
            }
        };
        pinOphthLast();
        setTimeout(pinOphthLast, 450);
    });

    // ── OPHTHALMIC & MULTI-DISPLAY ERGONOMICS ENGINE (7 Complete Profiles) ──
    const ERGO_PROFILES = [
        { id: 'auto',            icon: '🤖', name: 'تلقائي ذكي (موصى به)',             desc: 'امتداد كامل 100% بدون هوامش مع موازنة تلقائية للارتفاع والحواف حسب الشاشة' },
        { id: 'laptop',          icon: '💻', name: 'مقاس اللابتوب المتوازن (100% مدمج)', desc: 'عرض كامل بدون هوامش مع حواف مدمجة (8px) لإظهار أكبر عدد من الأعمدة' },
        { id: 'desktop_comfort', icon: '🖥️', name: 'كمبيوتر مكتبي مريح (+ارتفاع)',     desc: 'عرض كامل 100% بدون هوامش جانبية مع ارتفاع مريح للجداول والبطاقات' },
        { id: 'tablet_touch',    icon: '📲', name: 'تابلت وشاشات لمس الكاشير (POS)',   desc: 'مسافات لمس مريحة (44px) وعرض متكامل 100% بدون تمرير جانبي' },
        { id: 'portrait_tall',   icon: '📱', name: 'شاشة طولية (Portrait Vertical)',   desc: 'أقصى ارتفاع رأسي (74dvh) للجداول المحاسبية والتقارير الطويلة بعرض كامل' },
        { id: 'uhd_4k',          icon: '📺', name: 'شاشة كبيرة جداً / 4K (100% واسع)', desc: 'امتداد كامل بدون فراغات جانبية مع تنفس بصري رحب للحقول والجداول' },
        { id: 'ultrawide_full',  icon: '↔️', name: 'ملء العرض الأقصى (حواف 4px)',      desc: 'أقصى استغلال أفقي من الحافة للحافة بـ 4px حواف فقط لكثافة بيانات فائقة' }
    ];
    const pageErgoKey = () => 'magaies_ergo_page_' + (location.pathname.split('/').pop() || 'index.php');
    const detectHardwareMode = () => {
        const w = window.innerWidth || 1366, h = Math.max(window.innerHeight || 768, 320), ar = w / h;
        if (h > w * 1.02) return 'portrait_tall';
        if (w >= 2200) return 'uhd_4k';
        if (w <= 1100) return 'tablet_touch';
        if (w >= 1600 || ar >= 1.82) return 'desktop_comfort';
        return 'laptop';
    };
    const applyScreenErgonomics = (notify = false) => {
        const pgVal = localStorage.getItem(pageErgoKey()) || '';
        const glbVal = localStorage.getItem('magaies_ergo_global_mode') || 'auto';
        const vb = Math.max(0, Math.min(24, parseInt(localStorage.getItem('magaies_ergo_vboost_px') || '0', 10) || 0));
        const chosen = pgVal || glbVal || 'auto';
        const resolved = chosen === 'auto' ? detectHardwareMode() : chosen;
        const root = document.documentElement;
        root.setAttribute('data-ergo-mode', chosen);
        root.setAttribute('data-ergo-resolved', resolved);

        const isTouchMob = window.matchMedia && window.matchMedia('(max-width: 768px) and (pointer: coarse)').matches;
        // All 7 ergonomics profiles keep 100% edge-to-edge width (ZERO empty side margins at every zoom 70%-120%)
        // while differentiating horizontal edge padding, vertical grid height, spacing rhythm, and touch targets.
        const PROFILE_SPECS = {
            laptop:          { maxW: '100%', wideW: '100%', padX: '8px',  gap: '5px', gridH: '52dvh', ctrlH: '34px', btnH: '31px' },
            desktop_comfort: { maxW: '100%', wideW: '100%', padX: '12px', gap: '7px', gridH: '62dvh', ctrlH: '38px', btnH: '34px' },
            tablet_touch:    { maxW: '100%', wideW: '100%', padX: '10px', gap: '7px', gridH: '56dvh', ctrlH: '44px', btnH: '42px' },
            portrait_tall:   { maxW: '100%', wideW: '100%', padX: '8px',  gap: '6px', gridH: '74dvh', ctrlH: '40px', btnH: '38px' },
            uhd_4k:          { maxW: '100%', wideW: '100%', padX: '16px', gap: '8px', gridH: '66dvh', ctrlH: '40px', btnH: '36px' },
            ultrawide_full:  { maxW: '100%', wideW: '100%', padX: '4px',  gap: '4px', gridH: '58dvh', ctrlH: '36px', btnH: '32px' }
        };
        const spec = isTouchMob ? { maxW: '100%', wideW: '100%', padX: '8px', gap: '8px', gridH: 'auto', ctrlH: '44px', btnH: '44px' } : (PROFILE_SPECS[resolved] || PROFILE_SPECS.laptop);

        root.style.setProperty('--magaies-100w-px', '100%');
        root.style.setProperty('--ophth-unified-w', '100%');
        root.style.setProperty('--erp-ergo-max-w', '100%');
        root.style.setProperty('--erp-ergo-wide-w', '100%');
        root.style.setProperty('--erp-ergo-pad-x', spec.padX);
        root.style.setProperty('--erp-ergo-gap', spec.gap);
        root.style.setProperty('--erp-ergo-grid-min-h', spec.gridH);
        root.style.setProperty('--erp-ergo-vpad', vb + 'px');
        if (resolved === 'tablet_touch' || resolved === 'desktop_comfort' || resolved === 'uhd_4k' || resolved === 'portrait_tall' || isTouchMob) {
            root.style.setProperty('--ophth-ctrl-h', spec.ctrlH);
            root.style.setProperty('--ophth-btn-h', spec.btnH);
        } else {
            root.style.removeProperty('--ophth-ctrl-h');
            root.style.removeProperty('--ophth-btn-h');
        }

        root.removeAttribute('data-zoom-locked');
        document.querySelectorAll('#mcp-proportional-root, #dmr-proportional-root, .sgl-master-container, .report-master-container, .pos-wrapper, .settings-container, .br-wrap, .bc-wrap, .ent-wrap, .pkg-shell, .sc-wrap, .gov-wrap').forEach(el => {
            if (el && el.style) { el.style.width = '100%'; el.style.maxWidth = '100%'; }
        });
        const lbl = document.getElementById('magaies-ergo-hdr-lbl');
        const namesShort = { desktop_comfort: 'مكتبي متوازن', portrait_tall: 'طولي', laptop: 'لابتوب', tablet_touch: 'تابلت/لمس', uhd_4k: 'شاشة 4K', ultrawide_full: 'عريض كامل' };
        if (lbl) lbl.textContent = (pgVal ? '📌 ' : '') + (chosen === 'auto' ? ('تلقائي • ' + (namesShort[resolved] || 'متوازن')) : (namesShort[resolved] || 'مقاس الشاشة'));
        if (typeof window.renderSettingsErgoStudio === 'function') window.renderSettingsErgoStudio();
        if (notify && typeof window.showToast === 'function') window.showToast('🖥️ تم تفعيل وحفظ مقاس الشاشة: ' + (namesShort[resolved] || resolved), 'success', 2000);
    };

    const setErgoProfile = (mode, scope = 'global') => {
        if (scope === 'page') { if (mode === 'clear_page') localStorage.removeItem(pageErgoKey()); else localStorage.setItem(pageErgoKey(), mode); }
        else { localStorage.setItem('magaies_ergo_global_mode', mode); localStorage.removeItem(pageErgoKey()); }
        applyScreenErgonomics(true);
        if (scope !== 'page' && window.MagaieesDisplaySync && typeof window.MagaieesDisplaySync.scheduleCloudSave === 'function') {
            window.MagaieesDisplaySync.scheduleCloudSave(true);
        }
    };
    const setErgoVerticalBoost = (px) => {
        localStorage.setItem('magaies_ergo_vboost_px', String(Math.max(0, Math.min(24, parseInt(px, 10) || 0))));
        applyScreenErgonomics(false);
        if (window.MagaieesDisplaySync && typeof window.MagaieesDisplaySync.scheduleCloudSave === 'function') {
            window.MagaieesDisplaySync.scheduleCloudSave(false);
        }
    };
    const openErgoPopover = (anchorEl) => {
        let pop = document.getElementById('els-ergo-screen-popover');
        if (!pop) {
            pop = document.createElement('div'); pop.id = 'els-ergo-screen-popover'; document.body.appendChild(pop);
            document.addEventListener('click', (e) => { if (pop.style.display === 'block' && !pop.contains(e.target) && !(e.target.closest && e.target.closest('#magaiees-master-screen-ergo-btn'))) pop.style.display = 'none'; });
        }
        if (pop.style.display === 'block') { pop.style.display = 'none'; return; }
        const isDk = !document.documentElement.classList.contains('light-theme');
        const pgVal = localStorage.getItem(pageErgoKey()) || '', glbVal = localStorage.getItem('magaies_ergo_global_mode') || 'auto';
        const cur = pgVal || glbVal, scope = pgVal ? 'page' : 'global', vb = parseInt(localStorage.getItem('magaies_ergo_vboost_px') || '0', 10) || 0;
        const ink = isDk ? '#ffffff' : '#0F172A';
        pop.style.cssText = `position:fixed;z-index:2147483645;background:${isDk ? '#0f172a' : '#fffbf2'};border:2.5px solid #38bdf8;border-radius:14px;padding:11px;box-shadow:0 18px 42px rgba(0,0,0,0.65);width:315px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;color:${ink};`;
        pop.innerHTML = `<div style="font-weight:900;font-size:0.9rem;margin-bottom:7px;display:flex;justify-content:space-between;"><span>🖥️ هندسة الشاشات وراحة العين</span><span style="font-size:0.75rem;color:#0ea5e9;">${window.innerWidth}×${window.innerHeight}</span></div>
            <div style="display:flex;gap:5px;margin-bottom:8px;"><button type="button" id="ergo-sc-glb" style="flex:1;padding:5px;border-radius:8px;font-weight:900;font-size:0.76rem;cursor:pointer;border:2px solid ${scope==='global'?'#10b981':'#64748b'};background:${scope==='global'?'#059669':'transparent'};color:${scope==='global'?'#fff':ink};">🌐 للبرنامج كله</button><button type="button" id="ergo-sc-pg" style="flex:1;padding:5px;border-radius:8px;font-weight:900;font-size:0.76rem;cursor:pointer;border:2px solid ${scope==='page'?'#f59e0b':'#64748b'};background:${scope==='page'?'#d97706':'transparent'};color:${scope==='page'?'#fff':ink};">📌 لهذه الشاشة فقط</button></div>` +
            ERGO_PROFILES.map(p => `<button type="button" data-ep="${p.id}" style="width:100%;text-align:right;padding:7px 9px;margin-bottom:5px;border-radius:9px;cursor:pointer;background:${cur===p.id?(isDk?'#1e293b':'#fef3c7'):'transparent'};border:${cur===p.id?'2px solid #0ea5e9':'1px solid rgba(148,163,184,0.4)'};color:${ink}!important;font-weight:900;font-size:0.82rem;"><div>${p.icon} ${p.name} ${cur===p.id?'✓':''}</div><div style="font-size:0.71rem;opacity:0.8;font-weight:700;">${p.desc}</div></button>`).join('');
        let activeScope = scope;
        pop.querySelector('#ergo-sc-glb').onclick = () => { activeScope = 'global'; localStorage.removeItem(pageErgoKey()); applyScreenErgonomics(true); pop.style.display = 'none'; };
        pop.querySelector('#ergo-sc-pg').onclick = () => { activeScope = 'page'; localStorage.setItem(pageErgoKey(), cur); applyScreenErgonomics(true); pop.style.display = 'none'; };
        pop.querySelectorAll('[data-ep]').forEach(b => { b.onclick = () => { setErgoProfile(b.dataset.ep, activeScope); pop.style.display = 'none'; }; });
        const r = anchorEl ? anchorEl.getBoundingClientRect() : { bottom: 60, left: 20 };
        pop.style.top = Math.max(10, Math.min(window.innerHeight - 430, r.bottom + 8)) + 'px';
        pop.style.left = Math.max(12, Math.min(window.innerWidth - 330, r.left)) + 'px';
        pop.style.display = 'block';
    };
    applyScreenErgonomics();
    window.addEventListener('resize', () => applyScreenErgonomics(false));
    window.MagaiesScreenErgonomics = { ERGO_PROFILES, detectHardwareMode, applyScreenErgonomics, setProfile: setErgoProfile, setVerticalBoost: setErgoVerticalBoost, openPopover: openErgoPopover };

    // 7. Universal Clean UI Declutter across ALL screens (strips static explanatory badges & duplicate 13-color/exit pills while keeping real functional buttons)
    if (!document.getElementById('els-clean-ui-declutter-2027')) {
        const clSt = document.createElement('style');
        clSt.id = 'els-clean-ui-declutter-2027';
        clSt.textContent = `#grn-c11-cheque-radar-strip,#grn-c12-security-bar,#grn-c13-cyber-bar,#grn-c14-command-bar,#split-fc1-ai-cockpit-bar,#split-fc2-sovereign-row,#gl-c14-master-report-bar,#dmr-world-print-touch-top-btn,#grn-hub-export-print-bar,#scp-c11-bar,#scp-c12-bar,#scp-c13-bar,#scp-c14-bar,#mcp-c11-bar,#mcp-c12-bar,#mcp-c13-bar,#mcp-c14-bar,#mb-c14-bar,.constitution-explanatory-strip,.static-radar-pill,[onclick*="magaiesExitToMainDashboard"]{display:none!important;} #els-global-7charts-btn,#auto-charts-toggle-btn{display:inline-flex!important;}`;
        document.head.appendChild(clSt);
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('button, span.badge, div.pulse-badge').forEach(el => {
                const tx = (el.textContent || '').trim();
                if (/13\s*لون|دستور\s*\d/.test(tx) && el.id !== 'magaiees-master-themes-btn') {
                    if (el.tagName === 'BUTTON' && /13\s*لون/.test(tx)) el.textContent = '🎨 السمات';
                    else if (/دستور\s*\d/.test(tx)) el.style.display = 'none';
                }
            });
        });
    }

    // 8. Universal Live Master-Data 4-Pillar Sync (Warehouses, Customers, Suppliers, Items) across all open screens & reports
    const refreshLiveMasterDropdowns = (changedKey) => {
        try {
            if (!changedKey || changedKey === 'erp_warehouses_v1') {
                const whs = (JSON.parse(localStorage.getItem('erp_warehouses_v1') || '[]') || []).filter(w => w && !w.deleted && w.name);
                if (whs.length) {
                    document.querySelectorAll('select#hdr-warehouse, select#grn-warehouse, select#warehouse-filter, select[data-master-warehouses]').forEach(sel => {
                        const prev = sel.value;
                        const hasAll = Array.from(sel.options).some(o => o.value === '' || o.value === 'all');
                        sel.innerHTML = (hasAll ? '<option value="all">كل المخازن</option>' : '') + whs.map(w => `<option value="${w.id || w.name}">${w.name}</option>`).join('');
                        if (prev && Array.from(sel.options).some(o => String(o.value) === String(prev))) sel.value = prev;
                    });
                }
            }
            if (!changedKey || changedKey === 'erp_banks_v1') {
                const bnks = (JSON.parse(localStorage.getItem('erp_banks_v1') || '[]') || []).filter(b => b && !b.deleted && b.name);
                if (bnks.length) {
                    document.querySelectorAll('select#bank-select, select.pay-bank-select, select[data-master-banks]').forEach(sel => {
                        const prev = sel.value;
                        sel.innerHTML = bnks.map(b => `<option value="${b.id || b.name}">${b.name}</option>`).join('');
                        if (prev && Array.from(sel.options).some(o => String(o.value) === String(prev))) sel.value = prev;
                    });
                }
            }
            ['renderReport', 'loadReportData', 'refreshInventoryData', 'renderPendingInvoices', 'loadSplitInvoices', 'cycleExecutiveSummaryPeriod'].forEach(fn => { if (typeof window[fn] === 'function') { try { fn === 'cycleExecutiveSummaryPeriod' ? window[fn](window._execSumPeriodIdx || 0, true) : window[fn](); } catch (_) {} } });
            window.dispatchEvent(new CustomEvent('magaies:master-data-synced', { detail: { key: changedKey || 'all' } }));
        } catch (_) {}
    };
    window.addEventListener('storage', (ev) => {
        if (ev && ['erp_warehouses_v1', 'erp_customers_v1', 'erp_suppliers_v1', 'erp_items_v1', 'erp_safes_v1', 'erp_banks_v1'].includes(ev.key)) refreshLiveMasterDropdowns(ev.key);
    });
    if ('BroadcastChannel' in window) {
        try {
            const mdBc = new BroadcastChannel('erp_global_sync');
            mdBc.onmessage = (ev) => { if (ev && ev.data) refreshLiveMasterDropdowns(ev.data.key || ''); };
        } catch (_) {}
    }

    // 9. Negative-Stock Option: honors BOTH Warehouse Master-Data setting AND Manager Padlock (one-time or warehouse-permanent)
    const getAllowNegStock = (whKey) => {
        if (window._salesNegStockManagerUnlocked === true || window.ALLOW_NEGATIVE_STOCK_ADMIN === true) return true;
        try {
            const target = whKey || document.getElementById('hdr-warehouse')?.value || '';
            if (target) {
                const whs = JSON.parse(localStorage.getItem('erp_warehouses_v1') || '[]') || [];
                const found = Array.isArray(whs) ? whs.find(w => !w.deleted && (String(w.id) === String(target) || String(w.name).trim() === String(target).trim())) : null;
                if (found && typeof found.allowNegativeStock === 'boolean') return found.allowNegativeStock;
            }
            if (document.getElementById('btn-neg-sales-lock')) return false;
            const cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}') || {};
            if (typeof cfg.allowNegativeStock === 'boolean') return cfg.allowNegativeStock;
        } catch (_) {}
        return localStorage.getItem('magaies_allow_negative_stock') === '1';
    };
    window.relockNegSalesOneTimeIfNeeded = () => {
        if (!window._salesNegStockOneTimeOnly) return;
        window._salesNegStockOneTimeOnly = false;
        window._salesNegStockManagerUnlocked = false;
        window.ALLOW_NEGATIVE_STOCK_ADMIN = false;
        const btn = document.getElementById('btn-neg-sales-lock');
        if (btn) {
            btn.dataset.unlocked = '0';
            btn.textContent = '🔒';
            btn.style.background = 'linear-gradient(180deg, #ef4444 0%, #b91c1c 100%)';
            btn.style.borderColor = '#fca5a5';
            btn.title = 'صلاحية البيع بالسالب (مقفول — اضغط لإدخال كلمة مرور المدير للفتح)';
        }
    };
    window.handleNegSalesLockClick = () => {
        const btn = document.getElementById('btn-neg-sales-lock');
        if (!btn) return;
        if (window._salesNegStockManagerUnlocked) {
            window._salesNegStockManagerUnlocked = false;
            window.ALLOW_NEGATIVE_STOCK_ADMIN = false;
            window._salesNegStockOneTimeOnly = false;
            btn.dataset.unlocked = '0';
            btn.textContent = '🔒';
            btn.style.background = 'linear-gradient(180deg, #ef4444 0%, #b91c1c 100%)';
            btn.style.borderColor = '#fca5a5';
            btn.title = 'صلاحية البيع بالسالب (مقفول — اضغط لإدخال كلمة مرور المدير للفتح)';
            if (typeof window.showToast === 'function') window.showToast('🔒 تم قفل البيع بالسالب للمخزن مجدداً', 'warning', 2400);
            return;
        }
        const curWhSel = document.getElementById('hdr-warehouse');
        const curWhId = curWhSel ? curWhSel.value : '';
        const curWhName = (curWhSel && curWhSel.selectedOptions && curWhSel.selectedOptions[0]) ? curWhSel.selectedOptions[0].textContent.trim() : 'المخزن الحالي';
        let m = document.getElementById('neg-sales-mgr-pwd-modal');
        if (m) m.remove();
        m = document.createElement('div');
        m.id = 'neg-sales-mgr-pwd-modal';
        m.style.cssText = 'position:fixed;inset:0;background:rgba(2,6,23,0.82);z-index:2147483646;display:flex;align-items:center;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
        m.innerHTML = `<div style="background:#0f172a;border:2px solid #38bdf8;border-radius:16px;width:94%;max-width:440px;padding:20px;box-shadow:0 20px 50px rgba(0,0,0,0.8);color:#fff;">
            <div style="font-size:1.08rem;font-weight:900;margin-bottom:6px;display:flex;align-items:center;gap:8px;color:#fde047;"><span>🔐</span><span>صلاحية البيع بالسالب (${curWhName})</span></div>
            <div style="font-size:0.84rem;color:#cbd5e1;margin-bottom:10px;">أدخل كلمة مرور المدير واختر نطاق السماح بالبيع بالسالب:</div>
            <input type="password" id="neg-sales-mgr-pwd-inp" placeholder="كلمة مرور المدير..." autocomplete="current-password" style="width:100%;height:42px;border-radius:9px;border:1.8px solid #38bdf8;background:#020617;color:#fff;text-align:center;font-size:1.05rem;font-weight:900;box-sizing:border-box;margin-bottom:10px;">
            <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:10px;">
                <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:9px;border:1.5px solid #38bdf8;background:rgba(56,189,248,0.12);cursor:pointer;font-size:0.86rem;font-weight:900;"><input type="radio" name="neg-scope" value="once" checked><span>🔓 فتح لمرة واحدة (لهذه الفاتورة فقط ثم يُغلق تلقائياً)</span></label>
                <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:9px;border:1.5px solid #10b981;background:rgba(16,185,129,0.12);cursor:pointer;font-size:0.86rem;font-weight:900;"><input type="radio" name="neg-scope" value="warehouse"><span>✅ منح صلاحية البيع بالسالب لهذا المخزن دائماً</span></label>
            </div>
            <div id="neg-sales-mgr-pwd-err" style="display:none;color:#f87171;font-size:0.82rem;font-weight:800;text-align:center;margin-bottom:8px;"></div>
            <div style="display:flex;gap:8px;margin-top:6px;">
                <button type="button" id="neg-sales-mgr-ok" style="flex:1;height:40px;border-radius:9px;border:none;background:linear-gradient(135deg,#10b981,#059669);color:#fff;font-weight:900;font-size:0.94rem;cursor:pointer;">🔓 اعتماد وفتح الصلاحية</button>
                <button type="button" id="neg-sales-go-md" style="height:40px;padding:0 11px;border-radius:9px;border:1.5px solid #38bdf8;background:rgba(56,189,248,0.14);color:#7dd3fc;font-weight:900;font-size:0.8rem;cursor:pointer;">🏢 إعدادات المخزن</button>
                <button type="button" id="neg-sales-mgr-cancel" style="height:40px;padding:0 12px;border-radius:9px;border:1px solid #475569;background:transparent;color:#cbd5e1;font-weight:800;cursor:pointer;">إلغاء</button>
            </div>
        </div>`;
        document.body.appendChild(m);
        const inp = m.querySelector('#neg-sales-mgr-pwd-inp'), err = m.querySelector('#neg-sales-mgr-pwd-err');
        setTimeout(() => inp && inp.focus(), 40);
        m.querySelector('#neg-sales-mgr-cancel').onclick = () => m.remove();
        m.querySelector('#neg-sales-go-md').onclick = () => { m.remove(); window.open('master-data.php?tab=warehouses', '_blank'); };
        m.addEventListener('click', (ev) => { if (ev.target === m) m.remove(); });
        const verifyNow = async () => {
            const pwd = (inp.value || '').trim();
            if (!pwd) { err.textContent = 'يرجى إدخال كلمة مرور المدير'; err.style.display = 'block'; return; }
            let ok = false;
            try {
                const users = JSON.parse(localStorage.getItem('erp_users_v1') || '[]') || [];
                const curUser = JSON.parse(localStorage.getItem('user') || '{}') || {};
                const mgrs = users.filter(u => u && (u.role === 'admin' || u.userType === 'admin' || (parseInt(u.securityLevel) || 0) >= 8 || (u.permissions && u.permissions.allowNegativeStock)));
                if (mgrs.some(u => u.password === pwd || u.managerPin === pwd)) ok = true;
                if (!ok) {
                    const uname = curUser.username || (mgrs[0] && mgrs[0].username) || 'admin';
                    const res = await fetch('api_index.php/auth/login', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ username: uname, password: pwd }) });
                    const d = await res.json().catch(() => ({}));
                    if (res.ok && d && d.success !== false && d.token) ok = true;
                }
            } catch (_) {}
            if (ok) {
                const scopeVal = (m.querySelector('input[name="neg-scope"]:checked') || {}).value || 'once';
                window._salesNegStockManagerUnlocked = true;
                window.ALLOW_NEGATIVE_STOCK_ADMIN = true;
                window._salesNegStockOneTimeOnly = (scopeVal === 'once');
                if (scopeVal === 'warehouse' && curWhId) {
                    try {
                        const whs = JSON.parse(localStorage.getItem('erp_warehouses_v1') || '[]') || [];
                        const hit = Array.isArray(whs) ? whs.find(w => w && (String(w.id) === String(curWhId) || String(w.name).trim() === curWhName)) : null;
                        if (hit) {
                            hit.allowNegativeStock = true;
                            localStorage.setItem('erp_warehouses_v1', JSON.stringify(whs));
                            if (typeof window.pushToCloud === 'function') { try { const _p = window.pushToCloud(true); if (_p && _p.catch) _p.catch(() => {}); } catch (_) {} }
                        }
                    } catch (_) {}
                }
                btn.dataset.unlocked = '1';
                btn.textContent = '🔓';
                btn.style.background = 'linear-gradient(180deg, #10b981 0%, #047857 100%)';
                btn.style.borderColor = '#6ee7b7';
                btn.title = scopeVal === 'warehouse' ? 'صلاحية البيع بالسالب مفعلة دائماً لهذا المخزن' : 'صلاحية البيع بالسالب مفتوحة لهذه الفاتورة فقط (اضغط لإعادة القفل)';
                m.remove();
                if (typeof window.showToast === 'function') window.showToast(scopeVal === 'warehouse' ? '✅ تم تفعيل البيع بالسالب لهذا المخزن دائماً باعتماد المدير' : '🔓 تم فتح البيع بالسالب لهذه الفاتورة فقط (لمرة واحدة)', 'success', 3000);
            } else {
                err.textContent = '❌ كلمة مرور المدير غير صحيحة';
                err.style.display = 'block';
            }
        };
        m.querySelector('#neg-sales-mgr-ok').onclick = verifyNow;
        inp.addEventListener('keydown', (ev) => { if (ev.key === 'Enter') { ev.preventDefault(); verifyNow(); } });
    };
    const syncNegStockUi = () => {
        const allow = getAllowNegStock('');
        const staleSalesBtn = document.getElementById('sales-hdr-neg-stock-btn');
        if (staleSalesBtn) staleSalesBtn.remove();
        const b = document.getElementById('md-wh-allow-neg-btn');
        if (b) {
            b.innerHTML = allow ? '🚚 البيع بالسالب (عام): مسموح ✅' : '⛔ البيع بالسالب (عام): ممنوع';
            b.style.borderColor = allow ? '#10b981' : '#f43f5e';
            b.style.background = allow ? 'rgba(16,185,129,0.2)' : 'rgba(225,29,72,0.22)';
            b.style.color = allow ? '#6ee7b7' : '#fda4af';
        }
        const chk = document.getElementById('cfg-allow-negative-stock');
        if (chk) chk.checked = allow;
    };
    const toggleAllowNegativeStock = () => {
        const next = !getAllowNegStock('');
        localStorage.setItem('magaies_allow_negative_stock', next ? '1' : '0');
        try {
            const cfg = JSON.parse(localStorage.getItem('erp_settings_v1') || '{}') || {};
            cfg.allowNegativeStock = next;
            localStorage.setItem('erp_settings_v1', JSON.stringify(cfg));
        } catch (_) {}
        syncNegStockUi();
        if (typeof window.showToast === 'function') window.showToast(next ? '🚚 تم تفعيل السماح بالبيع بالسالب من إعدادات المخازن' : '⛔ تم إيقاف البيع بالسالب من إعدادات المخازن', next ? 'success' : 'warning', 2600);
    };
    document.addEventListener('DOMContentLoaded', () => {
        syncNegStockUi();
    });
    // Non-blocking Extra-Zeros Advisory Guard (warns elegantly without ever resetting or blocking save)
    document.addEventListener('change', (e) => {
        if (typeof window.checkMagaiesZeroGuardInput === 'function') window.checkMagaiesZeroGuardInput(e.target);
    }, true);
    window.MagaiesInventoryGuard2027 = { isNegativeAllowed: getAllowNegStock, toggleAllowNegativeStock, syncNegStockUi };

    window.ElsajanaUniversalUI2027 = {
        TONES,
        applyUnifiedSystemTone,
        openUniversalErpTonePopover,
        runStrictDaylightGuardScan,
        syncLaserSidebarGeometry,
        setTelescopicZoom,
        stepZoom: (delta) => setTelescopicZoom(_zoomLevel + delta),
        toggleDualViewMode,
        sequentialGoBack,
        directExitToMain
    };
})();

// Magaies 2027: Monthly Day-1 Payroll Accrual + Unified Statement Engine + Per-Employee Screen Checkboxes
(function () {
    'use strict';
    const parseJ = (k, fb = []) => { try { return JSON.parse(localStorage.getItem(k) || JSON.stringify(fb)) || fb; } catch (_e) { return fb; } };

    function runMonthlyAccrual() {
        const ym = new Date().toISOString().slice(0, 7);
        const dayFirst = ym + '-01';
        let jvs = parseJ('erp_journal_vouchers_v1', []);
        let changed = false;
        ['erp_users_v1', 'erp_employees_v1'].forEach(storeKey => {
            const arr = parseJ(storeKey, []);
            let storeChanged = false;
            arr.forEach(emp => {
                if (!emp || emp.deleted || emp.status === 'inactive' || emp.status === 'موقوف') return;
                const sal = parseFloat(emp.salary || 0) || 0;
                if (sal <= 0 || !emp.id) return;
                const jvId = 'JV-SAL-' + ym.replace('-', '') + '-' + emp.id;
                if (!jvs.some(v => v && String(v.id) === jvId)) {
                    jvs.push({
                        id: jvId, refNo: jvId, date: dayFirst, currency: 'SDG', currencyRate: 1,
                        notes: 'استحقاق راتب شهري تلقائي (يوم 1) - ' + (emp.name || emp.fullName || emp.id) + ' (' + ym + ')',
                        rows: [
                            { accountId: 'exp-salaries', description: 'مصروف راتب شهري ' + ym, debit: sal, credit: 0 },
                            { accountId: String(emp.id), description: 'استحقاق راتب شهري ' + ym, debit: 0, credit: sal }
                        ]
                    });
                    changed = true;
                }
                const accruedMap = emp._accruedMonths && typeof emp._accruedMonths === 'object' ? emp._accruedMonths : {};
                if (!accruedMap[ym]) {
                    const baseBal = parseFloat(emp.currentBalance ?? emp.balance ?? emp.openingBalance ?? 0) || 0;
                    emp.currentBalance = baseBal - sal;
                    emp.balance = emp.currentBalance;
                    accruedMap[ym] = sal;
                    emp._accruedMonths = accruedMap;
                    storeChanged = true;
                }
            });
            if (storeChanged) localStorage.setItem(storeKey, JSON.stringify(arr));
        });
        if (changed) localStorage.setItem('erp_journal_vouchers_v1', JSON.stringify(jvs));
    }
    window.MagaiesPayrollAccrual2027 = { runMonthlyAccrual };
    setTimeout(runMonthlyAccrual, 400);

    window.MagaiesBuildUnifiedStatementRows = function (accountId, getAccountNameFn) {
        if (!accountId || accountId === 'all_accounts') return [];
        runMonthlyAccrual();
        const getName = typeof getAccountNameFn === 'function' ? getAccountNameFn : (x => x);
        const custs = parseJ('erp_customers_v1'), sups = parseJ('erp_suppliers_v1'), banks = parseJ('erp_banks_v1'), safes = parseJ('erp_safes_v1');
        const emps = [...parseJ('erp_users_v1'), ...parseJ('erp_employees_v1')];
        const cleanId = String(accountId).replace(/^(cust-|supp-|sup-|bank-|safe-|exp-|sub-|sust-)+/i, '').trim();
        const stripId = (v) => String(v || '').replace(/^(cust-|supp-|sup-|bank-|safe-|exp-|sub-|sust-)+/i, '').trim();
        const matchEnt = (arr) => arr.find(x => x && !x.deleted && (String(x.id) === String(accountId) || String(x.id) === cleanId || (cleanId && stripId(x.id) === cleanId)));
        const cEnt = matchEnt(custs), sEnt = matchEnt(sups), bEnt = matchEnt(banks), sfEnt = matchEnt(safes), eEnt = matchEnt(emps);
        const ent = cEnt || sEnt || bEnt || sfEnt || eEnt;
        const accName = ent ? String(ent.name || ent.fullName || ent.bankName || ent.safeName || '').trim() : '';
        const isPartnerMatch = (idVal, nameVal) => {
            const s = String(idVal || '').trim(), cs = s.replace(/^(cust|supp|bank|safe|exp)-/i, '');
            if (s && (s === String(accountId) || s === cleanId || cs === cleanId)) return true;
            return !!(accName && nameVal && String(nameVal).trim() === accName);
        };

        const rawRows = [];
        const seenRefs = new Set();
        let opDr = 0, opCr = 0;
        if (ent) {
            const rawOp = parseFloat(ent.openingBalance ?? ent.opening_balance ?? 0) || 0;
            const dOp = parseFloat(ent.openingDebit || 0) || 0, cOp = parseFloat(ent.openingCredit || 0) || 0;
            if (sEnt) {
                const netSup = (cOp || dOp) ? (cOp - dOp) : rawOp;
                if (netSup >= 0) opCr = netSup; else opDr = Math.abs(netSup);
            } else {
                const netDr = (dOp || cOp) ? (dOp - cOp) : rawOp;
                if (netDr >= 0) opDr = netDr; else opCr = Math.abs(netDr);
            }
            if (opDr > 0 || opCr > 0) {
                rawRows.push({ sortTs: '0000-01-01', date: ent.date || ent.openingDate || '-', ref: 'OPEN-BAL', voucher: 'رصيد أول المدة', desc: 'رصيد افتتاحي مسجل', contraAccount: 'الأرصدة الافتتاحية', notes: ent.notes || '', costCenter: '-', dr: opDr, cr: opCr, curr: ent.currency || 'SDG', rate: parseFloat(ent.exRate || ent.exchangeRate || 1) || 1 });
            }
        }

        // Single Source of Truth: rebuild & read from unified erp_gl_v1 (100% identical to general-ledger.js & mainbalances-report.js)
        if (typeof window.rebuildGLFromAllTables === 'function') {
            try { window.rebuildGLFromAllTables(false); } catch (_) {}
        }
        const getTK = window.getTenantKey || ((k) => k);
        let glList = [];
        try { glList = JSON.parse(localStorage.getItem(getTK('erp_gl_v1')) || localStorage.getItem('erp_gl_v1') || '[]'); } catch (_) {}
        if (!Array.isArray(glList)) glList = Object.values(glList || {});
        const entPfx = cEnt ? 'cust-' : (sEnt ? 'supp-' : (bEnt ? 'bank-' : (sfEnt ? 'safe-' : '')));
        const isPartnerEnt = (entPfx === 'cust-' || entPfx === 'supp-');
        const normAr = (s) => String(s || '').trim().toLowerCase().replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/\s+/g, ' ');
        const normEntName = normAr(accName);
        const matchesGLRow = (t) => {
            if (!t || t.type === 'opening' || t.ref === 'OPENING' || t.ref === 'OPEN-BAL') return false;
            const tAcc = String(t.account || '').trim();
            if (!tAcc) return false;
            if (tAcc.toLowerCase() === String(accountId).toLowerCase()) return true;
            const tPfx = (tAcc.match(/^(cust|supp|bank|safe|exp)-/i) || [''])[0].toLowerCase();
            const isTxnPartnerPfx = (tPfx === 'cust-' || tPfx === 'supp-');
            if (entPfx && tPfx && tPfx !== entPfx && !(isPartnerEnt && isTxnPartnerPfx)) return false;
            const cleanT = tAcc.replace(/^(cust-|supp-|bank-|safe-|exp-|sub-|sust-)+/i, '').trim();
            if (cleanId && cleanT && cleanT.toLowerCase() === cleanId.toLowerCase()) return true;
            if (normEntName && (normAr(tAcc) === normEntName || normAr(getName(tAcc)) === normEntName || (t.accountName && normAr(t.accountName) === normEntName))) return true;
            return false;
        };
        glList.filter(matchesGLRow).forEach((t, idx) => {
            const dr = parseFloat(t.debit || t.dr || 0) || 0;
            const cr = parseFloat(t.credit || t.cr || 0) || 0;
            if (dr <= 0 && cr <= 0) return;
            const ref = String(t.ref || '-');
            const rt = parseFloat(t.exchangeRate || t.rate || 1) || 1;
            const dStr = t.date || '-';
            const tmStr = t.time || '00:00';
            rawRows.push({
                sortTs: `${dStr} ${tmStr} ${String(idx).padStart(6, '0')}`,
                date: dStr, ref, voucher: ref,
                desc: t.statement || t.typeLabel || 'حركة مالية',
                contraAccount: t.counterAccount ? getName(t.counterAccount) : '-',
                notes: t.additionalNote || (t.transferNo ? ('تحويلة: ' + t.transferNo) : (t.checkNo ? ('شيك: ' + t.checkNo) : '')),
                costCenter: t.costCenter || '-',
                dr, cr, curr: t.currency || 'SDG', rate: rt
            });
        });

        rawRows.sort((a, b) => String(a.sortTs).localeCompare(String(b.sortTs)));
        let runBal = 0;
        const out = rawRows.map(r => {
            runBal += (r.dr - r.cr);
            let dFmt = r.date;
            if (dFmt && dFmt !== '-' && /^\d{4}-\d{2}-\d{2}/.test(dFmt)) {
                const dt = new Date(dFmt);
                if (!isNaN(dt)) dFmt = dt.toLocaleDateString('en-GB');
            }
            const rt = r.rate || 1;
            return { date: dFmt, ref: r.ref, voucher: r.voucher, desc: r.desc, contraAccount: r.contraAccount, notes: r.notes, costCenter: r.costCenter, dr: r.dr, cr: r.cr, bal: runBal, curr: r.curr, rate: rt, dr_fc: r.dr / rt, cr_fc: r.cr / rt, bal_fc: runBal / rt };
        });

        const strip = document.getElementById('ent-credit-limit-strip');
        if (strip) {
            if (ent && (cEnt || sEnt || eEnt)) {
                const lim = parseFloat(ent.creditLimit || 0) || 0;
                const opNet = opDr - opCr;
                const usedDebt = cEnt ? Math.max(0, runBal) : (sEnt ? Math.max(0, -runBal) : 0);
                const rem = lim > 0 ? (lim - usedDebt) : 0;
                const salTxt = eEnt && parseFloat(ent.salary || 0) > 0 ? ` | 💰 الراتب الشهري: ${Number(ent.salary).toLocaleString('en-US')} SDG` : '';
                const limTxt = lim > 0 ? ` | 💳 السقف الائتماني: ${lim.toLocaleString('en-US')} | ${rem >= 0 ? '✅ المتاح: ' + rem.toLocaleString('en-US') : '🚫 تجاوز السقف بـ: ' + Math.abs(rem).toLocaleString('en-US')}` : ' | 💳 السقف: مفتوح';
                strip.style.display = 'inline-block';
                strip.style.background = (lim > 0 && rem < 0) ? '#fef2f2' : '#eff6ff';
                strip.style.borderColor = (lim > 0 && rem < 0) ? '#ef4444' : '#93c5fd';
                strip.style.color = (lim > 0 && rem < 0) ? '#991b1b' : '#0f172a';
                strip.textContent = `🏁 الرصيد الافتتاحي: ${opNet.toLocaleString('en-US')} | 📊 الرصيد الختامي: ${runBal.toLocaleString('en-US')} SDG${eEnt ? salTxt : limTxt}`;
            } else {
                strip.style.display = 'none';
            }
        }
        return out;
    };

    window.openEmployeeScreenBoxesModal = function (empId) {
        const users = parseJ('erp_users_v1', []), emps = parseJ('erp_employees_v1', []);
        const emp = users.find(u => u && String(u.id) === String(empId)) || emps.find(u => u && String(u.id) === String(empId));
        if (!emp) return;
        const old = document.getElementById('emp-screen-boxes-modal'); if (old) old.remove();
        const mp = window.MagaieesPermissions || {};
        const cats = Array.isArray(mp.SYSTEM_SCREENS_CATALOG) ? mp.SYSTEM_SCREENS_CATALOG : [];
        const repCats = Array.isArray(mp.SYSTEM_REPORTS_CATALOG) ? mp.SYSTEM_REPORTS_CATALOG : [];
        const dashComps = Array.isArray(mp.DASHBOARD_COMPONENTS) ? mp.DASHBOARD_COMPONENTS : [];
        const actLabels = { new: '➕ جديد', save: '💾 حفظ', edit: '✏️ تعديل', delete: '🗑️ حذف', print: '🖨️ طباعة', share: '📤 مشاركة', export: '📥 تصدير', preview: '🔎 معاينة', receive: '📦 استلام', return: '↩️ مرتجع', approve: '✅ اعتماد' };
        const alwScr = emp.allowedScreens || {}, scrBtns = emp.screenButtons || {}, voScr = emp.viewOnlyScreens || {}, alwRep = emp.allowedReports || {}, dshPerm = emp.dashboardPermissions || {};
        const fl = emp.financialLimits || {};
        const cp = (emp.customPermissions && typeof emp.customPermissions === 'object') ? emp.customPermissions : {};
        let seq = 0, cardsHtml = `<div style="margin-bottom:16px;padding:12px 14px;border-radius:12px;background:rgba(245,158,11,0.1);border:1.5px solid rgba(245,158,11,0.45);">
            <div style="font-weight:900;color:#fbbf24;margin-bottom:8px;font-size:0.9rem;">💰 سقوف الخصم والمبالغ المسموحة لهذا الموظف (يُطلب كلمة سر المالك عند التجاوز)</div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(195px,1fr));gap:10px;">
                <div><label style="font-size:0.77rem;color:#cbd5e1;font-weight:800;">أقصى نسبة خصم (%)</label><input id="emp-fl-disc-pct" type="number" step="0.1" value="${fl.maxDiscountPercent ?? ''}" placeholder="مثال: 5" style="width:100%;margin-top:3px;padding:6px 9px;border-radius:8px;border:1px solid #f59e0b;background:#020617;color:#fff;font-weight:900;"></div>
                <div><label style="font-size:0.77rem;color:#cbd5e1;font-weight:800;">أقصى مبلغ خصم (SDG)</label><input id="emp-fl-disc-amt" type="number" step="any" value="${fl.maxDiscountAmount ?? ''}" placeholder="مثال: 50000" style="width:100%;margin-top:3px;padding:6px 9px;border-radius:8px;border:1px solid #f59e0b;background:#020617;color:#fff;font-weight:900;"></div>
                <div><label style="font-size:0.77rem;color:#cbd5e1;font-weight:800;">أقصى مبلغ سند صرف (SDG)</label><input id="emp-fl-vch-amt" type="number" step="any" value="${fl.maxVoucherAmount ?? ''}" placeholder="مثال: 500000" style="width:100%;margin-top:3px;padding:6px 9px;border-radius:8px;border:1px solid #f59e0b;background:#020617;color:#fff;font-weight:900;"></div>
                <div><label style="font-size:0.77rem;color:#cbd5e1;font-weight:800;">أقصى مبلغ فاتورة (SDG)</label><input id="emp-fl-inv-amt" type="number" step="any" value="${fl.maxInvoiceAmount ?? ''}" placeholder="مفتوح إن تُرك فارغاً" style="width:100%;margin-top:3px;padding:6px 9px;border-radius:8px;border:1px solid #f59e0b;background:#020617;color:#fff;font-weight:900;"></div>
            </div>
        </div>`;

        cats.forEach(cat => {
            const items = (cat.screens || []).map(sc => {
                seq++;
                const f = sc.file, acts = (sc.supportedActions && sc.supportedActions.length) ? sc.supportedActions : ['new', 'save', 'edit', 'delete', 'print', 'preview'];
                const allowed = alwScr[f] !== undefined ? !!alwScr[f] : (cp.screens && cp.screens[sc.id] ? cp.screens[sc.id].access !== false : true);
                const btnMap = scrBtns[f] || (cp.screens && cp.screens[sc.id] && cp.screens[sc.id].actions) || {};
                const isVO = !!voScr[f] || (allowed && acts.filter(a => a !== 'preview').every(a => btnMap[a] === false));
                const actHtml = acts.map(a => {
                    const aOn = isVO ? (a === 'preview') : (btnMap[a] !== undefined ? !!btnMap[a] : true);
                    return `<label style="display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:6px;background:rgba(2,6,23,0.65);border:1px solid rgba(148,163,184,0.28);font-size:0.76rem;cursor:pointer;color:#e2e8f0;"><input type="checkbox" class="emp-act-chk" data-file="${f}" data-act="${a}" ${aOn ? 'checked' : ''} style="accent-color:#38bdf8;">${actLabels[a] || a}</label>`;
                }).join('');
                return `<div class="emp-scr-card" data-search="${(sc.title + ' ' + f + ' ' + cat.categoryName).toLowerCase()}" style="padding:10px 12px;border-radius:11px;background:rgba(15,23,42,0.85);border:1.5px solid ${allowed ? (isVO ? '#f59e0b' : 'rgba(16,185,129,0.5)') : 'rgba(239,68,68,0.45)'};display:flex;flex-direction:column;gap:8px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:900;font-size:0.86rem;color:#fff;"><input type="checkbox" class="emp-scr-chk" data-kind="screen" data-id="${sc.id}" data-file="${f}" ${allowed ? 'checked' : ''} style="width:18px;height:18px;accent-color:#10b981;cursor:pointer;"><span>${seq}. ${sc.title}</span></label>
                        <label title="يدخل الشاشة للرؤية والنظر بعينه فقط مع قفل الحفظ والتعديل والحذف والطباعة" style="display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:999px;background:rgba(245,158,11,0.16);border:1px solid #f59e0b;color:#fde047;font-size:0.75rem;font-weight:900;cursor:pointer;"><input type="checkbox" class="emp-vo-chk" data-file="${f}" ${isVO ? 'checked' : ''} style="accent-color:#f59e0b;">👁️ الرؤية والنظر فقط</label>
                    </div>
                    <div class="emp-acts-row" data-file="${f}" style="display:${allowed ? 'flex' : 'none'};flex-wrap:wrap;gap:6px;padding-top:6px;border-top:1px dashed rgba(255,255,255,0.1);">${actHtml}</div>
                </div>`;
            }).join('');
            if (items) cardsHtml += `<div class="emp-cat-blk" style="margin-bottom:16px;"><div style="font-weight:900;color:#38bdf8;margin-bottom:8px;font-size:0.92rem;">📂 ${cat.categoryName}</div><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:9px;">${items}</div></div>`;
        });
        if (dashComps.length) {
            const dItems = dashComps.map(dc => {
                const allowed = dshPerm[dc.id] !== undefined ? !!dshPerm[dc.id] : true;
                return `<label class="emp-scr-card" data-search="${(dc.title + ' مؤشر السيولة').toLowerCase()}" style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:9px;background:rgba(15,23,42,0.8);border:1px solid ${allowed ? 'rgba(16,185,129,0.45)' : 'rgba(239,68,68,0.4)'};cursor:pointer;font-weight:800;font-size:0.82rem;color:#f8fafc;"><input type="checkbox" class="emp-scr-chk" data-kind="dash" data-id="${dc.id}" ${allowed ? 'checked' : ''} style="width:17px;height:17px;accent-color:#10b981;"><span>🟢 ${dc.title}</span></label>`;
            }).join('');
            cardsHtml += `<div class="emp-cat-blk" style="margin-bottom:14px;"><div style="font-weight:900;color:#34d399;margin-bottom:7px;font-size:0.9rem;">🛡️ مؤشرات لوحة القيادة (بما فيها مؤشر السيولة المطمئنة)</div><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:8px;">${dItems}</div></div>`;
        }
        if (repCats.length) {
            const rItems = repCats.flatMap(rc => rc.reports || [rc]).filter(r => r && r.id).map(rp => {
                const allowed = alwRep[rp.id] !== undefined ? !!alwRep[rp.id] : (cp.reports && cp.reports[rp.id] !== undefined ? !!cp.reports[rp.id] : true);
                return `<label class="emp-scr-card" data-search="${(rp.title || rp.name || rp.id).toLowerCase()}" style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:9px;background:rgba(15,23,42,0.8);border:1px solid ${allowed ? 'rgba(56,189,248,0.45)' : 'rgba(239,68,68,0.4)'};cursor:pointer;font-weight:800;font-size:0.82rem;color:#f8fafc;"><input type="checkbox" class="emp-scr-chk" data-kind="report" data-id="${rp.id}" data-file="${rp.file || rp.url || ''}" ${allowed ? 'checked' : ''} style="width:17px;height:17px;accent-color:#0ea5e9;"><span>📊 ${rp.title || rp.name || rp.id}</span></label>`;
            }).join('');
            if (rItems) cardsHtml += `<div class="emp-cat-blk" style="margin-bottom:14px;"><div style="font-weight:900;color:#fbbf24;margin-bottom:7px;font-size:0.9rem;">📑 التقارير والكشوفات الرقابية</div><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:8px;">${rItems}</div></div>`;
        }

        const wrap = document.createElement('div');
        wrap.id = 'emp-screen-boxes-modal';
        wrap.style.cssText = 'position:fixed;inset:0;background:rgba(2,6,23,0.88);z-index:999999;display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;';
        wrap.innerHTML = `<div style="background:#0f172a;border:2px solid #38bdf8;border-radius:18px;width:100%;max-width:1080px;max-height:90vh;display:flex;flex-direction:column;box-shadow:0 25px 60px rgba(0,0,0,0.75);">
            <div style="padding:14px 20px;border-bottom:1px solid rgba(255,255,255,0.12);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <div>
                    <h3 style="margin:0;color:#fff;font-size:1.12rem;font-weight:900;">🛡️ مصفوفة الأمن السيبراني وصلاحيات الشاشات للموظف: <span style="color:#34d399;">${emp.name || emp.fullName || emp.username}</span></h3>
                    <div style="font-size:0.77rem;color:#94a3b8;margin-top:3px;">حدد دخول كل شاشة، واختر (👁️ الرؤية والنظر فقط) أو خصص أزرار (جديد • حفظ • تعديل • حذف • طباعة) لكل شاشة على حدة</div>
                </div>
                <div style="display:flex;gap:7px;align-items:center;flex-wrap:wrap;">
                    <input id="emp-scr-filter" type="text" placeholder="🔍 ابحث باسم الشاشة أو التقرير..." style="padding:6px 11px;border-radius:8px;border:1px solid #38bdf8;background:#020617;color:#fff;font-weight:800;font-size:0.8rem;width:210px;">
                    <button type="button" id="emp-scr-all-on" style="padding:6px 11px;border-radius:8px;background:rgba(16,185,129,0.2);color:#6ee7b7;border:1px solid #10b981;font-weight:900;cursor:pointer;">✅ فتح الكل</button>
                    <button type="button" id="emp-scr-all-vo" style="padding:6px 11px;border-radius:8px;background:rgba(245,158,11,0.2);color:#fde047;border:1px solid #f59e0b;font-weight:900;cursor:pointer;">👁️ الكل نظر فقط</button>
                    <button type="button" id="emp-scr-all-off" style="padding:6px 11px;border-radius:8px;background:rgba(239,68,68,0.2);color:#fca5a5;border:1px solid #ef4444;font-weight:900;cursor:pointer;">⛔ قفل الكل</button>
                </div>
            </div>
            <div style="padding:16px 20px;overflow-y:auto;flex:1;">${cardsHtml || '<div style="color:#94a3b8;">انتقل إلى استوديو الصلاحيات لتحميل القائمة الكاملة.</div>'}</div>
            <div style="padding:12px 20px;border-top:1px solid rgba(255,255,255,0.1);display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" id="emp-scr-cancel" style="padding:8px 18px;border-radius:10px;background:rgba(255,255,255,0.08);color:#cbd5e1;border:1px solid rgba(255,255,255,0.15);font-weight:800;cursor:pointer;">إلغاء</button>
                <button type="button" id="emp-scr-save" style="padding:8px 24px;border-radius:10px;background:linear-gradient(135deg,#10b981,#059669);color:#fff;border:2px solid #6ee7b7;font-weight:900;cursor:pointer;">💾 حفظ وتطبيق الصلاحيات فوراً</button>
            </div>
        </div>`;
        document.body.appendChild(wrap);
        wrap.querySelector('#emp-scr-cancel').onclick = () => wrap.remove();
        wrap.querySelector('#emp-scr-filter').oninput = (e) => {
            const q = e.target.value.trim().toLowerCase();
            wrap.querySelectorAll('.emp-scr-card').forEach(el => { el.style.display = (!q || (el.dataset.search || '').includes(q)) ? '' : 'none'; });
        };
        wrap.querySelectorAll('.emp-scr-chk[data-kind="screen"]').forEach(chk => {
            chk.onchange = () => {
                const row = wrap.querySelector(`.emp-acts-row[data-file="${chk.dataset.file}"]`);
                if (row) row.style.display = chk.checked ? 'flex' : 'none';
            };
        });
        wrap.querySelectorAll('.emp-vo-chk').forEach(vo => {
            vo.onchange = () => {
                const f = vo.dataset.file, sChk = wrap.querySelector(`.emp-scr-chk[data-file="${f}"]`);
                if (vo.checked && sChk) { sChk.checked = true; sChk.onchange(); }
                wrap.querySelectorAll(`.emp-act-chk[data-file="${f}"]`).forEach(ac => { ac.checked = vo.checked ? (ac.dataset.act === 'preview') : true; });
            };
        });
        wrap.querySelectorAll('.emp-act-chk').forEach(ac => {
            ac.onchange = () => {
                if (ac.checked && ac.dataset.act !== 'preview') {
                    const vo = wrap.querySelector(`.emp-vo-chk[data-file="${ac.dataset.file}"]`);
                    if (vo) vo.checked = false;
                }
            };
        });
        wrap.querySelector('#emp-scr-all-on').onclick = () => { wrap.querySelectorAll('.emp-scr-chk, .emp-act-chk').forEach(c => { c.checked = true; }); wrap.querySelectorAll('.emp-vo-chk').forEach(v => { v.checked = false; }); wrap.querySelectorAll('.emp-acts-row').forEach(r => { r.style.display = 'flex'; }); };
        wrap.querySelector('#emp-scr-all-vo').onclick = () => { wrap.querySelectorAll('.emp-scr-chk').forEach(c => { c.checked = true; }); wrap.querySelectorAll('.emp-vo-chk').forEach(v => { v.checked = true; v.onchange(); }); };
        wrap.querySelector('#emp-scr-all-off').onclick = () => { wrap.querySelectorAll('.emp-scr-chk, .emp-act-chk, .emp-vo-chk').forEach(c => { c.checked = false; }); wrap.querySelectorAll('.emp-acts-row').forEach(r => { r.style.display = 'none'; }); };
        wrap.querySelector('#emp-scr-save').onclick = () => {
            const nAllowed = Object.assign({}, alwScr), nBtns = Object.assign({}, scrBtns), nVO = {}, nReps = Object.assign({}, alwRep), nDash = Object.assign({}, dshPerm), nCpScr = {};
            wrap.querySelectorAll('.emp-scr-chk').forEach(chk => {
                const kind = chk.dataset.kind, id = chk.dataset.id, f = chk.dataset.file;
                if (kind === 'report') { nReps[id] = chk.checked; if (f) nAllowed[f] = chk.checked; }
                else if (kind === 'dash') { nDash[id] = chk.checked; }
                else if (f) {
                    nAllowed[f] = chk.checked;
                    const vo = wrap.querySelector(`.emp-vo-chk[data-file="${f}"]`);
                    nVO[f] = !!(chk.checked && vo && vo.checked);
                    const acts = {};
                    wrap.querySelectorAll(`.emp-act-chk[data-file="${f}"]`).forEach(ac => { acts[ac.dataset.act] = nVO[f] ? (ac.dataset.act === 'preview') : ac.checked; });
                    nBtns[f] = acts;
                    nCpScr[id] = { access: chk.checked, viewOnly: nVO[f], actions: acts };
                }
            });
            const vNum = id => { const v = wrap.querySelector('#' + id)?.value; return (v !== undefined && v !== '') ? parseFloat(v) : ''; };
            const nLimits = Object.assign({}, emp.financialLimits || {}, {
                maxDiscountPercent: vNum('emp-fl-disc-pct'), maxDiscountAmount: vNum('emp-fl-disc-amt'),
                maxVoucherAmount: vNum('emp-fl-vch-amt'), maxInvoiceAmount: vNum('emp-fl-inv-amt')
            });
            const applyToUser = (uObj) => {
                uObj.allowedScreens = nAllowed; uObj.screenButtons = nBtns; uObj.viewOnlyScreens = nVO;
                uObj.allowedReports = nReps; uObj.dashboardPermissions = nDash; uObj.financialLimits = nLimits;
                uObj.customPermissions = { enabled: true, useCustomMatrix: true, screens: nCpScr, reports: nReps };
                uObj.useCustomPermissions = true;
                if (uObj.role === 'admin' && Object.values(nAllowed).some(v => v === false)) uObj.role = 'accountant';
            };
            ['erp_users_v1', 'erp_employees_v1'].forEach(k => {
                const list = parseJ(k, []), idx = list.findIndex(x => x && String(x.id) === String(empId));
                if (idx > -1) { applyToUser(list[idx]); localStorage.setItem(k, JSON.stringify(list)); if (k === 'erp_users_v1' && typeof window.syncToBackend === 'function') window.syncToBackend('save_employee', list[idx]); }
            });
            const curU = parseJ('user', null);
            if (curU && String(curU.id) === String(empId)) { applyToUser(curU); localStorage.setItem('user', JSON.stringify(curU)); }
            if (mp.broadcastSecurityUpdate) mp.broadcastSecurityUpdate(empId);
            wrap.remove();
            if (typeof window.showToast === 'function') window.showToast('✅ تم اعتماد مصفوفة الشاشات والصلاحيات للموظف "' + (emp.name || empId) + '" فوراً', 'success', 3200);
        };
    };

    // 1️⃣ لوحة التوازن المحاسبي اللحظي (خفيفة 0% ذاكرة، بدون مؤقتات، تعمل بالطلب وعند حفظ القيود فقط)
    window.runAccountingHealthCheck = function (showModal) {
        const getTK = window.getTenantKey || ((k) => k);
        let gl = [];
        try { gl = JSON.parse(localStorage.getItem(getTK('erp_gl_v1')) || localStorage.getItem('erp_gl_v1') || '[]'); } catch (_) {}
        if (!Array.isArray(gl)) gl = Object.values(gl || {});
        let totDr = 0, totCr = 0, unbalRefs = [];
        const byRef = new Map();
        for (let i = 0; i < gl.length; i++) {
            const t = gl[i]; if (!t) continue;
            const d = parseFloat(t.debit || t.dr || 0) || 0, c = parseFloat(t.credit || t.cr || 0) || 0;
            totDr += d; totCr += c;
            const rk = String(t.ref || 'N/A');
            const prev = byRef.get(rk) || 0;
            byRef.set(rk, prev + d - c);
        }
        byRef.forEach((diff, ref) => { if (Math.abs(diff) > 1) unbalRefs.push({ ref, diff: Math.round(diff) }); });
        const diffAll = Math.abs(totDr - totCr);
        const dirtyCnt = (window.dirtyKeys && window.dirtyKeys.size) ? window.dirtyKeys.size : 0;
        const ok = diffAll <= 1 && unbalRefs.length === 0;
        const pill = document.getElementById('magaies-health-pill');
        if (pill) {
            pill.style.background = ok ? 'rgba(5,150,105,0.92)' : 'rgba(220,38,38,0.94)';
            pill.style.borderColor = ok ? '#34d399' : '#fca5a5';
            pill.innerHTML = ok
                ? `🟢 متزن 100%${dirtyCnt ? ' · ⏳' + dirtyCnt : ''}`
                : `🔴 فرق محاسبي: ${Math.round(diffAll).toLocaleString('en-US')}`;
        }
        if (showModal) {
            const old = document.getElementById('magaies-health-modal'); if (old) old.remove();
            const m = document.createElement('div');
            m.id = 'magaies-health-modal';
            m.style.cssText = 'position:fixed;inset:0;background:rgba(2,6,23,0.72);z-index:999999;display:flex;align-items:center;justify-content:center;direction:rtl;font-family:Tajawal,Cairo,sans-serif;padding:12px;';
            m.onclick = (e) => { if (e.target === m) m.remove(); };
            const rowsHtml = unbalRefs.slice(0, 12).map(u => `<div style="display:flex;justify-content:space-between;padding:5px 8px;border-bottom:1px solid rgba(255,255,255,0.08);"><b>${u.ref}</b><span style="color:#f87171;">${u.diff.toLocaleString('en-US')} SDG</span></div>`).join('');
            m.innerHTML = `<div style="background:#0f172a;color:#fff;border:2px solid ${ok ? '#10b981' : '#ef4444'};border-radius:16px;padding:18px 20px;width:min(440px,94vw);box-shadow:0 20px 50px rgba(0,0,0,0.6);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;"><h3 style="margin:0;font-size:1.1rem;font-weight:900;">${ok ? '🟢 صحة وتوازن النظام المحاسبي 100%' : '🔴 تنبيه فرق في ميزان القيود'}</h3><button onclick="document.getElementById('magaies-health-modal').remove()" style="background:none;border:none;color:#94a3b8;font-size:1.2rem;cursor:pointer;">✕</button></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px;font-size:0.9rem;">
                    <div style="background:rgba(255,255,255,0.06);padding:8px;border-radius:10px;">إجمالي المدين:<br><b style="color:#38bdf8;">${Math.round(totDr).toLocaleString('en-US')}</b></div>
                    <div style="background:rgba(255,255,255,0.06);padding:8px;border-radius:10px;">إجمالي الدائن:<br><b style="color:#34d399;">${Math.round(totCr).toLocaleString('en-US')}</b></div>
                </div>
                <div style="font-size:0.85rem;color:#cbd5e1;margin-bottom:10px;">عدد القيود المفحوصة: <b>${gl.length.toLocaleString('en-US')}</b> | الفرق: <b style="color:${ok ? '#34d399' : '#f87171'};">${Math.round(diffAll).toLocaleString('en-US')} SDG</b> | بانتظار المزامنة: <b>${dirtyCnt}</b></div>
                ${unbalRefs.length ? `<div style="max-height:160px;overflow:auto;background:rgba(0,0,0,0.3);border-radius:10px;padding:6px;margin-bottom:10px;font-size:0.82rem;">${rowsHtml}</div>` : ''}
                <div style="display:flex;gap:8px;"><button onclick="if(window.rebuildGLFromAllTables)window.rebuildGLFromAllTables(false);window.runAccountingHealthCheck(true);" style="flex:1;padding:9px;border-radius:10px;border:none;background:#0284c7;color:#fff;font-weight:900;cursor:pointer;">🔄 إعادة فحص وتطابق فوري</button><button onclick="document.getElementById('magaies-health-modal').remove()" style="padding:9px 14px;border-radius:10px;border:1px solid #475569;background:transparent;color:#fff;font-weight:800;cursor:pointer;">إغلاق</button></div>
            </div>`;
            document.body.appendChild(m);
        }
        return { ok, totDr, totCr, diffAll, unbalCount: unbalRefs.length };
    };
    const _isAcctScr = /(purchase|direct-sales|single-cash-payment|general-ledger|mainbalances-report|account-statement)\.php/i.test(window.location.pathname || '');
    if (_isAcctScr && window.innerWidth >= 900) {
        const mountHealthPill = () => {
            if (document.getElementById('magaies-health-pill') || !document.body) return;
            const b = document.createElement('button');
            b.id = 'magaies-health-pill';
            b.type = 'button';
            b.className = 'no-print';
            b.title = 'لوحة التوازن المحاسبي اللحظي — اضغط للتدقيق الفوري';
            b.style.cssText = 'position:fixed;bottom:10px;left:12px;z-index:9990;padding:5px 11px;border-radius:999px;border:1.5px solid #34d399;background:rgba(5,150,105,0.92);color:#fff;font:900 0.76rem Tajawal,Cairo,sans-serif;cursor:pointer;box-shadow:0 4px 14px rgba(0,0,0,0.28);backdrop-filter:blur(4px);';
            b.onclick = () => window.runAccountingHealthCheck(true);
            document.body.appendChild(b);
            (window.requestIdleCallback || ((fn) => setTimeout(fn, 700)))(() => window.runAccountingHealthCheck(false));
        };
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountHealthPill, { once: true });
        else mountHealthPill();
        window.addEventListener('magaiesDataUpdated', () => { if (document.getElementById('magaies-health-pill')) window.runAccountingHealthCheck(false); });
    }

    // التمدد الديناميكي لمستطيل المبالغ وأرقام المرجع/التحويلة/الشيك أثناء الكتابة مع عودته لحجمه الصغير الطبيعي فور خروج المؤشر
    const _fitAmtSel = '#pay-cash-amount,#pay-cash-ref,#pay-credit-amount,.bt-amount-input,.bt-ref-input,.bt-no-input,.ch-amount-input,.ch-no-input,.transfer-amount,.cheque-amount,.transfer-no,.cheque-no,.block-cash-amount,.block-bank-amount,.block-cheque-amount,.block-sub-amount,.block-total-amount,.block-transfer-no-input,.block-cheque-no-input';
    const _findPayRow = (el) => el.closest('.payment-row-item, .transfer-row, .cheque-row, .bank-row, #pay-credit-section, #pay-cash-section');
    const _autoFitPayInput = (el) => {
        if (!el || !el.matches || !el.matches(_fitAmtSel)) return;
        const txt = String(el.value || '').trim();
        const len = txt.length;
        // في الوضع الطبيعي (خارج التركيز): خط صغير متناسق يتأقلم مع المربع الصغير
        if (len <= 8) { el.style.removeProperty('--dyn-fit-fs'); el.style.removeProperty('--dyn-fit-hover-fs'); }
        else {
            const base = len <= 11 ? 1.45 : (len <= 14 ? 1.22 : (len <= 17 ? 1.05 : 0.92));
            el.style.setProperty('--dyn-fit-fs', base.toFixed(2) + 'rem');
            el.style.setProperty('--dyn-fit-hover-fs', Math.min(base + 0.2, 1.85).toFixed(2) + 'rem');
        }
        // أثناء الكتابة (التركيز): الخط يبقى كبيراً وواضحاً (3.25rem) والمستطيل هو الذي يتسع ديناميكياً ليظهر كل الأرقام
        if (document.activeElement === el) {
            const focRem = len <= 14 ? 2.22 : (len <= 18 ? 1.92 : 1.65);
            el.style.setProperty('--dyn-fit-focus-fs', focRem.toFixed(2) + 'rem');
            const rootPx = parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
            const fsPx = focRem * rootPx;
            const ctx = window._elsPayFitCtx || (window._elsPayFitCtx = document.createElement('canvas').getContext('2d'));
            ctx.font = '900 ' + fsPx + 'px ' + (getComputedStyle(el).fontFamily || 'Tajawal, sans-serif');
            const sample = txt || el.placeholder || '000000';
            const textPx = ctx.measureText(sample).width;
            const row = _findPayRow(el);
            const rowW = (row && row.clientWidth) ? row.clientWidth : (window.innerWidth * 0.85);
            const maxBoxPx = Math.max(210, Math.round(rowW * 0.36));
            const targetBoxPx = Math.min(maxBoxPx, Math.max(190, Math.ceil(textPx + 38)));
            el.style.setProperty('--dyn-box-w', targetBoxPx + 'px');
            if (row) row.style.setProperty('--dyn-box-w', targetBoxPx + 'px');
        }
    };
    const _resetPayBoxOnBlur = (el) => {
        if (!el || !el.matches || !el.matches(_fitAmtSel)) return;
        el.style.removeProperty('--dyn-box-w');
        el.style.removeProperty('--dyn-fit-focus-fs');
        const row = _findPayRow(el);
        if (row) row.style.removeProperty('--dyn-box-w');
        _autoFitPayInput(el);
    };
    document.addEventListener('input', (e) => _autoFitPayInput(e.target), true);
    document.addEventListener('focusin', (e) => _autoFitPayInput(e.target), true);
    document.addEventListener('focusout', (e) => _resetPayBoxOnBlur(e.target), true);

    // حظر تكرار الأسماء الموحد بالعربية المطبّعة (عملاء، موردين، مخازن، أصناف، بنوك، خزائن)
    window.normalizeArabicNameStrict = function (s) {
        return String(s || '').trim().toLowerCase().replace(/[أإآٱ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/[\u064B-\u065F\u0670\u0640]/g, '').replace(/\s+/g, ' ').trim();
    };
    window.isDuplicateMasterName = function (storeKey, name, excludeId) {
        const target = window.normalizeArabicNameStrict(name);
        if (!target) return false;
        const getTK = window.getTenantKey || ((k) => k);
        const list = [...parseJ(storeKey), ...parseJ(getTK(storeKey))];
        return list.some(x => x && !x.deleted && (!excludeId || String(x.id) !== String(excludeId)) && window.normalizeArabicNameStrict(x.name || x.bankName || x.safeName || x.warehouseName || x.fullName) === target);
    };

    // تكبير الرقم عند الضغط في كافة التقارير (الأرصدة، الأستاذ، المخازن، كشف الحساب، التجارية) مع الحفاظ التام على نفس الخلفية ونفس الألوان
    const _isAnyReportPage = /(report|ledger|statement|balance|inventory|warehouse|stock|commercial|trial)/i.test(window.location.pathname || '');
    if (_isAnyReportPage) {
        document.addEventListener('click', (e) => {
            const td = e.target && e.target.closest ? e.target.closest('tbody td') : null;
            if (!td || td.closest('#balances-tbody') || td.closest('#recent-tbody') || td.closest('#preview-table') || td.closest('#preview-tbody') || td.querySelector('button,a,input,select')) return;
            const txt = String(td.textContent || '').trim();
            if (!txt || txt === '-' || !/[\d٠-٩]/.test(txt)) return;
            const isMag = td.classList.contains('num-magnified');
            if (isMag) {
                td.classList.remove('num-magnified', 'focused-num');
                ['font-size', 'font-weight', 'box-shadow', 'border-radius', 'padding', 'line-height'].forEach(p => td.style.removeProperty(p));
            } else {
                const curPx = parseFloat(window.getComputedStyle(td).fontSize) || 15;
                const nextPx = Math.min(Math.max(curPx * 1.42, 22), 34);
                td.classList.add('num-magnified', 'focused-num');
                td.style.setProperty('font-size', nextPx.toFixed(1) + 'px', 'important');
                td.style.setProperty('font-weight', '900', 'important');
                td.style.setProperty('box-shadow', 'inset 0 0 0 1.5px currentColor', 'important');
                td.style.setProperty('border-radius', '5px', 'important');
                td.style.setProperty('padding', '4px 7px', 'important');
                td.style.setProperty('line-height', '1.18', 'important');
            }
        }, false);
    }
})();
