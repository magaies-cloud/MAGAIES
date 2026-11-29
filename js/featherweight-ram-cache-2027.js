/* ═══ MAGAIES FEATHERWEIGHT RAM CACHE & INCREMENTAL GL COALESCER 2027 (Phase 3) ═══
   1. Eliminates repeated synchronous JSON.parse(localStorage) stalls via fast in-memory snapshot cache
      keyed by exact string identity/version + automatic invalidation on setItem/removeItem/clear.
   2. Coalesces redundant back-to-back rebuildGLFromAllTables() bursts into a single idle execution,
      preventing UI freeze after saving invoices/vouchers or switching report filters. */
(function () {
    if (window.MagaiesRamCache) return;

    const parseCache = new Map();
    const MAX_CACHE_ENTRIES = 64;

    function getParsed(key, fallback) {
        try {
            const raw = localStorage.getItem(key);
            if (raw == null || raw === '') return fallback;
            const hit = parseCache.get(key);
            if (hit && hit.raw === raw) {
                return hit.val;
            }
            const parsed = JSON.parse(raw);
            if (parseCache.size >= MAX_CACHE_ENTRIES) {
                const firstKey = parseCache.keys().next().value;
                parseCache.delete(firstKey);
            }
            parseCache.set(key, { raw, val: parsed });
            return parsed;
        } catch (e) {
            return fallback;
        }
    }

    function invalidate(key) {
        if (key) parseCache.delete(key);
        else parseCache.clear();
    }

    // Wrap Storage mutations lightly so RAM cache is ALWAYS 100% consistent with localStorage
    try {
        const origSet = Storage.prototype.setItem;
        const origRemove = Storage.prototype.removeItem;
        const origClear = Storage.prototype.clear;
        Storage.prototype.setItem = function (k, v) {
            if (this === localStorage) parseCache.delete(String(k));
            return origSet.call(this, k, v);
        };
        Storage.prototype.removeItem = function (k) {
            if (this === localStorage) parseCache.delete(String(k));
            return origRemove.call(this, k);
        };
        Storage.prototype.clear = function () {
            if (this === localStorage) parseCache.clear();
            return origClear.call(this);
        };
    } catch (_) {}

    window.addEventListener('storage', (e) => {
        if (e && e.key) parseCache.delete(e.key);
        else parseCache.clear();
    }, { passive: true });

    window.addEventListener('magaiesDataUpdated', (e) => {
        if (e && e.detail && e.detail.key) parseCache.delete(e.detail.key);
        else parseCache.clear();
    }, { passive: true });

    // Coalesce rapid rebuildGLFromAllTables() storms without breaking explicit synchronous force calls
    let _glIdleTimer = null;
    let _lastGlRunTs = 0;
    function wrapGlRebuild() {
        const fn = window.rebuildGLFromAllTables;
        if (typeof fn !== 'function' || fn.__featherCoalesced) return;
        const orig = fn;
        const wrapped = function (force) {
            const now = Date.now();
            if (force === true) {
                clearTimeout(_glIdleTimer);
                _lastGlRunTs = now;
                return orig.apply(this, arguments);
            }
            // Skip duplicate non-forced rebuilds fired within 1.2s of the last completed rebuild
            if (now - _lastGlRunTs < 1200) {
                clearTimeout(_glIdleTimer);
                _glIdleTimer = setTimeout(() => {
                    _lastGlRunTs = Date.now();
                    try { orig.call(window, false); } catch (_) {}
                }, 400);
                return;
            }
            _lastGlRunTs = now;
            return orig.apply(this, arguments);
        };
        wrapped.__featherCoalesced = true;
        window.rebuildGLFromAllTables = wrapped;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => { wrapGlRebuild(); setTimeout(wrapGlRebuild, 800); }, { once: true });
    } else {
        wrapGlRebuild();
        setTimeout(wrapGlRebuild, 800);
    }

    window.MagaiesRamCache = {
        getParsed,
        invalidate,
        size: () => parseCache.size
    };
})();
