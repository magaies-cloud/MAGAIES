/* Magaies ERP 2027 — 2G Ultra-Low Bandwidth Lazy Asset Loader */
(function () {
    'use strict';
    const existing = window.MagaiesLazy || {};
    if (existing.__lazyAssets2027) return;

    const inflight = Object.create(null);
    const loaded = Object.create(null);

    function normalizeKey(src) {
        return String(src || '').split('?')[0].replace(/^\.\//, '');
    }

    function loadScript(src) {
        const key = normalizeKey(src);
        if (!key) return Promise.reject(new Error('Empty script src'));
        if (loaded[key]) return Promise.resolve(true);
        if (inflight[key]) return inflight[key];

        // Deduplicate if an identical script tag is already in DOM and loaded
        const tags = document.querySelectorAll('script[src]');
        for (let i = 0; i < tags.length; i++) {
            const tSrc = tags[i].getAttribute('src') || '';
            if (normalizeKey(tSrc) === key) {
                if (tags[i].dataset && tags[i].dataset.lazyLoaded === '1') {
                    loaded[key] = true;
                    return Promise.resolve(true);
                }
            }
        }

        inflight[key] = new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = () => {
                s.dataset.lazyLoaded = '1';
                loaded[key] = true;
                delete inflight[key];
                resolve(true);
            };
            s.onerror = (err) => {
                delete inflight[key];
                reject(err || new Error('Failed to load ' + src));
            };
            (document.body || document.head || document.documentElement).appendChild(s);
        });
        return inflight[key];
    }

    function loadSeq(list) {
        return (Array.isArray(list) ? list : [list]).reduce(
            (p, src) => p.then(() => loadScript(src)),
            Promise.resolve()
        );
    }

    function isFast4G() {
        try {
            const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
            if (!conn) return false;
            if (conn.saveData) return false;
            return conn.effectiveType === '4g';
        } catch (_) {
            return false;
        }
    }

    function ensureXlsx() {
        if (typeof window.XLSX !== 'undefined') return Promise.resolve(window.XLSX);
        return loadScript('js/xlsx.full.min.js?v=2027').then(() => window.XLSX);
    }

    function ensureHtml2Pdf() {
        if (typeof window.html2pdf !== 'undefined') return Promise.resolve(window.html2pdf);
        return loadScript('js/html2pdf.bundle.min.js?v=2027').then(() => window.html2pdf);
    }

    function ensureSmartGuide() {
        if (window.__MG_SMART_GUIDE_READY__ || typeof window.openSmartGuide === 'function') {
            return Promise.resolve(window.openSmartGuide || true);
        }
        return loadScript('js/magaies-smart-guide.js?v=2027_v2').then(() => {
            window.__MG_SMART_GUIDE_READY__ = true;
            return window.openSmartGuide || true;
        });
    }

    function stubFn(fnName, scripts) {
        const list = Array.isArray(scripts) ? scripts : [scripts];
        if (typeof window[fnName] === 'function') return;
        const stub = function () {
            const args = Array.prototype.slice.call(arguments);
            const ctx = this;
            return loadSeq(list).then(() => {
                if (typeof window[fnName] === 'function' && window[fnName] !== stub) {
                    return window[fnName].apply(ctx, args);
                }
            }).catch((err) => console.warn('[MagaiesLazy] Failed to load', fnName, err));
        };
        stub.__isLazyStub = true;
        window[fnName] = stub;
    }

    const api = Object.assign({}, existing, {
        __lazyAssets2027: true,
        loadScript,
        loadSeq,
        stubFn,
        isFast4G,
        ensureXlsx,
        ensureHtml2Pdf,
        ensureSmartGuide,
        ensureApexCharts: existing.ensureApexCharts || (() => window.ApexCharts ? Promise.resolve(window.ApexCharts) : loadScript('js/vendor/apexcharts.min.js').then(() => window.ApexCharts)),
        ensureAutoCharts: existing.ensureAutoCharts || (() => loadSeq(['js/auto-charts-domains-2027.js', 'js/hybrid-exchange-charts-2027.js', 'js/auto-charts.js'])),
        ensureUniversalExport: existing.ensureUniversalExport || (() => loadScript('js/universal-export-2027.js')),
        ensureEntitySmartRC: existing.ensureEntitySmartRC || (() => loadScript('js/entity-smart-ai-context.js').then(() => window.MagaiesEntitySmartRC))
    });

    window.MagaiesLazy = api;

    // Unified smart-guide bridge (never downloads eagerly on 2G/3G/saveData)
    window.loadMagaiesSmartGuide = function (cb) {
        return ensureSmartGuide().then(() => {
            if (typeof cb === 'function') {
                try { cb(); } catch (_) {}
            }
            return window.openSmartGuide || true;
        }).catch((err) => {
            console.warn('[MagaiesLazy] SmartGuide load failed:', err);
        });
    };

    // Bind F1 + help button click triggers once
    if (!window.__MG_LAZY_GUIDE_BOUND__) {
        window.__MG_LAZY_GUIDE_BOUND__ = true;
        document.addEventListener('click', (e) => {
            const btn = e.target && e.target.closest ? e.target.closest('#header-smart-guide-btn,[data-smart-guide-trigger]') : null;
            if (!btn) return;
            if (typeof window.openSmartGuide !== 'function') {
                e.preventDefault();
                ensureSmartGuide().then(() => {
                    if (typeof window.openSmartGuide === 'function') window.openSmartGuide();
                }).catch(() => {});
            }
        }, true);

        // Optional idle preload ONLY on confirmed fast 4G connections without Save-Data
        if (isFast4G() && typeof window.requestIdleCallback === 'function') {
            window.requestIdleCallback(() => {
                if (isFast4G()) ensureSmartGuide().catch(() => {});
            }, { timeout: 8000 });
        }
    }
})();
