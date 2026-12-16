/* AL-SAYTARA 2027 — Silent Background User Behavior, Time-on-Device & Risk Telemetry (Desktop + Mobile) */
(function (w) {
    'use strict';
    if (w.__magaiesBehaviorTelemetryLoaded) return;
    w.__magaiesBehaviorTelemetryLoaded = true;

    const screenName = (location.pathname.split('/').pop() || 'index.php').split('?')[0].slice(0, 80);
    if (screenName === 'saas-admin.php' || screenName === 'login.php') return;
    const isMobile = /Mobi|Android|iPhone|iPad/i.test(navigator.userAgent) || screenName.startsWith('mobile');
    let activeSec = 0, errCnt = 0, lastErr = '', sentFirst = false, lastTick = Date.now();

    function getMeta() {
        let tid = 0, role = 'user';
        try {
            const u = JSON.parse(localStorage.getItem('user') || '{}');
            tid = Number(u.tenant_id || localStorage.getItem('currentTenantId') || 0);
            role = String(u.role || u.job_title || 'user').slice(0, 40);
        } catch (_) {}
        return { tid, role };
    }

    setInterval(() => {
        const now = Date.now();
        if (document.visibilityState === 'visible') activeSec += Math.min(15, Math.round((now - lastTick) / 1000));
        lastTick = now;
    }, 10000);

    w.addEventListener('error', (e) => {
        errCnt++;
        lastErr = String(e.message || 'runtime_error').slice(0, 140);
    });

    function flush(isExit) {
        const { tid, role } = getMeta();
        if (!tid || (activeSec < 5 && errCnt === 0 && sentFirst)) return;
        const payload = JSON.stringify({
            tenant_id: tid, screen_name: screenName, device_type: isMobile ? 'mobile' : 'desktop',
            user_role: role, delta_seconds: activeSec, visits: sentFirst ? 0 : 1,
            error_count: errCnt, last_error: lastErr
        });
        activeSec = 0; errCnt = 0; lastErr = ''; sentFirst = true;
        const url = 'api/permissions-ai-governance.php?action=log_behavior_telemetry';
        try {
            if (isExit && navigator.sendBeacon) {
                navigator.sendBeacon(url, new Blob([payload], { type: 'application/json' }));
            } else {
                fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload, keepalive: true }).catch(() => {});
            }
        } catch (_) {}
    }

    setTimeout(() => flush(false), 15000);
    setInterval(() => flush(false), 90000);
    w.addEventListener('pagehide', () => flush(true));
})(window);
