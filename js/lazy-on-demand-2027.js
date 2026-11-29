/* ═══ MAGAIES STRICT ON-DEMAND LAZY LOADER 2027 (2G Featherweight Shield) ═══
   STRICT RULE: Zero heavy libraries (PDF, Excel, Charts, AI Chat, Tasks, Guardian, Export, Smart Guide)
   are EVER downloaded on page load or idle. Every module loads ONLY on explicit user click/request,
   then stays cached in browser + Service Worker forever. */
(function () {
    if (window.MagaiesLazy) return;
    const inflight = Object.create(null);
    const loaded = Object.create(null);

    function loadScript(src) {
        if (loaded[src]) return Promise.resolve();
        if (inflight[src]) return inflight[src];
        inflight[src] = new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = () => { loaded[src] = true; delete inflight[src]; resolve(); };
            s.onerror = (e) => { delete inflight[src]; reject(e); };
            (document.body || document.head || document.documentElement).appendChild(s);
        });
        return inflight[src];
    }

    function loadSeq(list) {
        return list.reduce((p, src) => p.then(() => loadScript(src)), Promise.resolve());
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

    window.MagaiesLazy = {
        loadScript,
        loadSeq,
        stubFn,
        ensureHtml2Pdf: () => window.html2pdf ? Promise.resolve(window.html2pdf) : loadScript('js/html2pdf.bundle.min.js').then(() => window.html2pdf),
        ensureXlsx: () => window.XLSX ? Promise.resolve(window.XLSX) : loadScript('js/xlsx.full.min.js').then(() => window.XLSX),
        ensureApexCharts: () => window.ApexCharts ? Promise.resolve(window.ApexCharts) : loadScript('js/vendor/apexcharts.min.js').then(() => window.ApexCharts),
        ensureAutoCharts: () => loadSeq(['js/auto-charts-domains-2027.js', 'js/hybrid-exchange-charts-2027.js', 'js/auto-charts.js']),
        ensureUniversalExport: () => loadScript('js/universal-export-2027.js'),
        ensureEntitySmartRC: () => loadScript('js/entity-smart-ai-context.js').then(() => window.MagaiesEntitySmartRC)
    };

    // Strict on-demand stubs for heavy header modules (0 KB until user clicks button!)
    stubFn('openMagaiesTasksBoard', 'js/magaies-live-tasks-board.js?v=20261126');
    stubFn('openMagaiesGuardianVault', 'js/magaies-guardian-vault.js?v=2027');
    stubFn('openGlobalProfessorAiChatModal', 'js/global-professor-ai-chat.js?v=2027.300');
    stubFn('toggleDirectLiveVoiceMic', 'js/global-professor-ai-chat.js?v=2027.300');

    // Bind lightweight click triggers for Tasks & Guardian header slots without downloading their full JS
    function bindHeaderOnDemandTriggers() {
        const gSlot = document.getElementById('header-guardian-vault-btn') || document.querySelector('[data-guardian-vault-trigger]');
        if (gSlot && !gSlot.__lazyBound) {
            gSlot.__lazyBound = true;
            gSlot.addEventListener('click', (e) => {
                if (window.openMagaiesGuardianVault && window.openMagaiesGuardianVault.__isLazyStub) {
                    e.preventDefault();
                    window.openMagaiesGuardianVault();
                }
            });
        }
        const tSlot = document.getElementById('header-tasks-board-btn') || document.querySelector('[data-tasks-board-trigger]');
        if (tSlot && !tSlot.__lazyBound) {
            tSlot.__lazyBound = true;
            tSlot.addEventListener('click', (e) => {
                if (window.openMagaiesTasksBoard && window.openMagaiesTasksBoard.__isLazyStub) {
                    e.preventDefault();
                    window.openMagaiesTasksBoard();
                }
            });
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bindHeaderOnDemandTriggers, { once: true });
    else bindHeaderOnDemandTriggers();
})();
