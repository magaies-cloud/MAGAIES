/* ELSAJANA / MAGAIEES ERP — Deferred Header Widgets & Turbo Navigation (2027) */
(function(){
                    function isForcedStars(){
                        try {
                            var u = JSON.parse(localStorage.getItem('user') || '{}');
                            if (u && u.userType !== 'admin' && u.role !== 'admin' && u.dataMasking && u.dataMasking.forcePrivacyStars) return true;
                        } catch(_) {}
                        return false;
                    }
                    var PRIV_LOCK_SVG = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><rect x="4" y="11" width="16" height="10" rx="2.2" fill="rgba(251,191,36,0.28)" stroke="#fde047" stroke-width="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4" stroke="#ffffff" stroke-width="2" stroke-linecap="round"/></svg>';
                    function syncPrivacyBadge(on){
                        document.documentElement.classList.toggle('privacy-stars-mode', !!on);
                        var ic = document.querySelector('#header-privacy-title-btn .header-page-title-icon');
                        if (ic) {
                            var origSvg = ic.getAttribute('data-orig-svg');
                            if (origSvg) ic.innerHTML = on ? PRIV_LOCK_SVG : origSvg;
                            else ic.textContent = on ? '🔒' : (ic.getAttribute('data-orig-icon') || '✨');
                        }
                    }
                    window.toggleGlobalPrivacyStars = function(force){
                        if (isForcedStars()) { syncPrivacyBadge(true); if (typeof window.showToast === 'function') window.showToast('🔒 الأرقام الحساسة محجوبة إجبارياً بصلاحيات الإدارة', 'warning', 2200); return; }
                        var next = (typeof force === 'boolean') ? force : !document.documentElement.classList.contains('privacy-stars-mode');
                        try { localStorage.setItem('magaies_privacy_stars', next ? '1' : '0'); } catch(_) {}
                        syncPrivacyBadge(next);
                        if (typeof window.showToast === 'function') window.showToast(next ? '🔒 تم إخفاء الأرقام المالية (*****)' : '👁️ تم إظهار الأرقام المالية', 'info', 2000);
                    };
                    try { if (isForcedStars() || localStorage.getItem('magaies_privacy_stars') === '1') syncPrivacyBadge(true); } catch(_) {}

                    /* 5-Second Crystal Flip: Language ⇄ Live Internet Speedometer */
                    var _netState = { mbps: 0, ping: 0, quality: 'جاري القياس...', color: '#34d399', face: 'lang', testing: false };
                    function renderNetCapsule(){
                        var vEl = document.getElementById('hdr-net-speed-val'), gEl = document.getElementById('hdr-net-gauge-ico');
                        if (!navigator.onLine) { _netState.mbps = 0; _netState.ping = 0; _netState.quality = 'غير متصل'; _netState.color = '#f87171'; }
                        if (vEl) { vEl.textContent = navigator.onLine ? (_netState.mbps > 0 ? _netState.mbps.toFixed(_netState.mbps >= 10 ? 0 : 1) + ' Mb/s' : '... Mb/s') : 'Offline'; vEl.style.setProperty('color', _netState.mbps === 0 && !navigator.onLine ? '#fca5a5' : '#ffffff', 'important'); }
                        if (gEl) gEl.style.setProperty('border-color', _netState.color, 'important');
                        var popVal = document.getElementById('hdr-net-pop-mbps'), popPing = document.getElementById('hdr-net-pop-ping'), popQual = document.getElementById('hdr-net-pop-qual');
                        if (popVal) { popVal.textContent = navigator.onLine ? _netState.mbps.toFixed(1) + ' Mbps' : '0.0 Mbps'; popVal.style.color = _netState.color; }
                        if (popPing) popPing.textContent = navigator.onLine && _netState.ping > 0 ? _netState.ping + ' ms' : '-- ms';
                        if (popQual) { popQual.textContent = _netState.quality; popQual.style.color = _netState.color; }
                    }
                    window.measureHeaderNetSpeed = function(manual){
                        if (_netState.testing) return;
                        if (!navigator.onLine) { renderNetCapsule(); return; }
                        _netState.testing = true;
                        var conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
                        var baseDl = (conn && conn.downlink > 0) ? Number(conn.downlink) : 0;
                        var baseRtt = (conn && conn.rtt > 0) ? Number(conn.rtt) : 0;
                        var isLocal = (location.hostname === 'localhost' || location.hostname === '127.0.0.1');
                        var probeUrl = isLocal ? 'https://www.cloudflare.com/cdn-cgi/trace?_t=' + Date.now() : ('assets/alsaytara-glow-192.png?_sp=' + Date.now());
                        var t0 = performance.now();
                        fetch(probeUrl, isLocal ? { mode: 'no-cors', cache: 'no-store' } : { cache: 'no-store' }).then(function(r){ return isLocal ? '' : r.blob(); }).then(function(b){
                            var dt = Math.max(8, performance.now() - t0);
                            var ping = Math.round(isLocal ? dt : Math.min(dt * 0.45, baseRtt || dt));
                            var calcMbps = (!isLocal && b && b.size) ? ((b.size * 8) / (dt / 1000) / 1e6) : 0;
                            var mbps = calcMbps > 0.1 ? (baseDl > 0 && !manual ? (calcMbps * 0.65 + baseDl * 0.35) : calcMbps) : (baseDl > 0 ? baseDl : Math.max(1.5, Math.min(85, 1800 / dt)));
                            _netState.mbps = Math.max(0.2, Math.min(999, mbps));
                            _netState.ping = Math.max(4, ping);
                            _netState.quality = _netState.mbps >= 15 ? 'ممتاز وفائق السرعة' : (_netState.mbps >= 4 ? 'جيد ومستقر' : 'ضعيف / بطيء');
                            _netState.color = _netState.mbps >= 15 ? '#34d399' : (_netState.mbps >= 4 ? '#fbbf24' : '#f87171');
                        }).catch(function(){
                            _netState.mbps = baseDl > 0 ? baseDl : 0;
                            _netState.ping = baseRtt || 0;
                            _netState.quality = _netState.mbps > 0 ? 'متصل' : 'تعذر القياس الخارجي';
                            _netState.color = _netState.mbps > 0 ? '#fbbf24' : '#f87171';
                        }).finally(function(){ _netState.testing = false; renderNetCapsule(); });
                    };
                    window.setHeaderLangNetFace = function(face){
                        var btn = document.getElementById('header-ext-lang-btn'), fL = document.getElementById('hdr-lang-face-lang'), fN = document.getElementById('hdr-lang-face-net');
                        if (!btn || !fL || !fN) return;
                        _netState.face = face;
                        btn.setAttribute('data-active-face', face);
                        if (face === 'net') { fL.style.display = 'none'; fN.style.display = 'inline-flex'; fN.classList.remove('is-flipping'); void fN.offsetWidth; fN.classList.add('is-flipping'); }
                        else { fN.style.display = 'none'; fL.style.display = 'inline-flex'; fL.classList.remove('is-flipping'); void fL.offsetWidth; fL.classList.add('is-flipping'); }
                    };
                    function anchorTopCrownPopover(popEl){
                        if (!popEl || !document.body) return;
                        if (popEl.parentElement !== document.body) document.body.appendChild(popEl);
                        var btn = document.getElementById('header-ext-lang-btn');
                        if (btn) {
                            var r = btn.getBoundingClientRect();
                            popEl.style.setProperty('position', 'fixed', 'important');
                            popEl.style.setProperty('z-index', '2147483647', 'important');
                            popEl.style.setProperty('top', Math.round(r.bottom + 6) + 'px', 'important');
                            popEl.style.setProperty('left', Math.max(10, Math.min(window.innerWidth - 215, Math.round(r.left))) + 'px', 'important');
                        }
                    }
                    window.openHeaderNetSpeedPopover = function(){
                        var lp = document.getElementById('header-ext-lang-pop'); if (lp) lp.style.display = 'none';
                        var np = document.getElementById('header-net-speed-pop');
                        if (!np) {
                            np = document.createElement('div'); np.id = 'header-net-speed-pop'; np.setAttribute('data-keep-arabic', '1');
                            np.onclick = function(ev){ ev.stopPropagation(); };
                            np.style.cssText = 'display:none;position:fixed;top:56px;left:175px;z-index:2147483647;background:linear-gradient(160deg,#03121e,#062c24);border:1.8px solid #34d399;border-radius:12px;padding:10px 12px;gap:6px;flex-direction:column;min-width:196px;box-shadow:0 16px 38px rgba(0,0,0,0.9);direction:rtl;font-family:Cairo,sans-serif;color:#fff;';
                            np.innerHTML = '<div style="font-size:11.5px;font-weight:900;color:#fde047;text-align:center;border-bottom:1px solid rgba(52,211,153,0.3);padding-bottom:4px;">⚡ عداد سرعة الإنترنت الحي</div>'
                                + '<div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;font-weight:800;"><span>السرعة:</span><strong id="hdr-net-pop-mbps" style="font-family:Outfit,sans-serif;font-size:15px;direction:ltr;color:#34d399;">-- Mbps</strong></div>'
                                + '<div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;font-weight:800;"><span>الاستجابة (Ping):</span><strong id="hdr-net-pop-ping" style="font-family:Outfit,sans-serif;direction:ltr;color:#fde047;">-- ms</strong></div>'
                                + '<div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;font-weight:800;"><span>الجودة:</span><strong id="hdr-net-pop-qual" style="color:#34d399;">--</strong></div>'
                                + '<div style="display:grid;grid-template-columns:1fr 1fr;gap:5px;margin-top:3px;"><button type="button" onclick="window.measureHeaderNetSpeed&&window.measureHeaderNetSpeed(true)" style="padding:5px 6px;border-radius:7px;background:linear-gradient(135deg,#059669,#047857);border:1px solid #6ee7b7;color:#fff;font-weight:900;font-size:11px;cursor:pointer;">🔄 فحص الآن</button><button type="button" id="hdr-net-switch-lang-btn" style="padding:5px 6px;border-radius:7px;background:linear-gradient(135deg,#1e3a8a,#1d4ed8);border:1px solid #60a5fa;color:#fff;font-weight:900;font-size:11px;cursor:pointer;">🌐 اللغة</button></div>';
                            document.body.appendChild(np);
                            var swBtn = document.getElementById('hdr-net-switch-lang-btn');
                            if (swBtn) swBtn.onclick = function(ev){ ev.stopPropagation(); np.style.display = 'none'; var p = document.getElementById('header-ext-lang-pop'); if (p) { anchorTopCrownPopover(p); p.style.display = 'flex'; } };
                        }
                        anchorTopCrownPopover(np);
                        np.style.display = (np.style.display === 'flex' ? 'none' : 'flex');
                        renderNetCapsule(); window.measureHeaderNetSpeed(true);
                    };
                    window.handleLangNetCapsuleClick = function(ev){
                        if (ev) ev.stopPropagation();
                        var lp = document.getElementById('header-ext-lang-pop'), np = document.getElementById('header-net-speed-pop');
                        if (_netState.face === 'net') { if (lp) lp.style.display = 'none'; window.openHeaderNetSpeedPopover(); }
                        else { if (np) np.style.display = 'none'; if (lp) { anchorTopCrownPopover(lp); lp.style.display = (lp.style.display === 'flex' ? 'none' : 'flex'); } }
                    };
                    setTimeout(function(){ window.measureHeaderNetSpeed(false); }, 600);
                    setInterval(function(){ if (!document.hidden) window.measureHeaderNetSpeed(false); }, 25000);
                    setInterval(function(){
                        if (document.hidden) return;
                        var lp = document.getElementById('header-ext-lang-pop'), np = document.getElementById('header-net-speed-pop');
                        if ((lp && lp.style.display === 'flex') || (np && np.style.display === 'flex')) return;
                        window.setHeaderLangNetFace(_netState.face === 'lang' ? 'net' : 'lang');
                    }, 5000);

                    /* Unified User-Password Anti-Impersonation Screen Lock (الدستور 13 — باسم المستخدم وكلمة مروره الخاصة + زمن خمول قابل للتحديد من الإعدادات) */
                    window.getErpIdleLockMinutes = function(){
                        try {
                            var u = JSON.parse(localStorage.getItem('user') || '{}') || {};
                            if (u.idleLockMinutes !== undefined && u.idleLockMinutes !== null && u.idleLockMinutes !== '') {
                                var um = parseInt(u.idleLockMinutes, 10);
                                if (!isNaN(um) && um >= 0) return um;
                            }
                            var tk = (typeof window.getTenantKey === 'function') ? window.getTenantKey('erp_settings_v1') : 'erp_settings_v1';
                            var st = JSON.parse(localStorage.getItem(tk) || localStorage.getItem('erp_settings_v1') || '{}') || {};
                            if (st.idleLockMinutes !== undefined && st.idleLockMinutes !== null && st.idleLockMinutes !== '') {
                                var sm = parseInt(st.idleLockMinutes, 10);
                                if (!isNaN(sm) && sm >= 0) return sm;
                            }
                        } catch (_) {}
                        return 3;
                    };
                    var _globalIdleLockTmr = null;
                    function getActiveUserObj(){ try { return JSON.parse(localStorage.getItem('user') || '{}') || {}; } catch (_) { return {}; } }
                    function showQuickLockCurtain(reasonText){
                        if (/\/(login|register|index|saas-admin)\.php$/i.test(location.pathname || '')) return;
                        if (!localStorage.getItem('authToken') && !localStorage.getItem('user')) return;
                        var old = document.getElementById('mg-quick-vault-lock-ov'); if (old) old.remove();
                        ['md-c13-idle-lock-overlay','grn-c13-idle-lock-overlay','dmr-cyber-pin-lock-overlay','split-idle-pin-lock-overlay','pa-c13-idle-lock-overlay'].forEach(function(id){ var e = document.getElementById(id); if (e) e.style.display = 'none'; });
                        sessionStorage.setItem('magaies_screen_locked', '1');
                        if (reasonText) sessionStorage.setItem('magaies_screen_lock_reason', String(reasonText));
                        var u = getActiveUserObj();
                        var curUname = String(u.username || u.email || u.name || '').trim();
                        var curFull = String(u.fullName || u.name || curUname || 'المستخدم الحالي').trim();
                        var rsn = reasonText || sessionStorage.getItem('magaies_screen_lock_reason') || 'تم تأمين الشاشة ضد انتحال الشخصية — أدخل اسم المستخدم وكلمة المرور الخاصة بك للمتابعة';
                        var ov = document.createElement('div'); ov.id = 'mg-quick-vault-lock-ov';
                        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:radial-gradient(circle at 50% 35%,#0f172a 0%,#020617 78%);backdrop-filter:blur(16px);display:flex;align-items:center;justify-content:center;padding:16px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;color:#fff;';
                        ov.innerHTML = '<div style="width:100%;max-width:395px;background:linear-gradient(160deg,#061024,#0f172a 60%,#04281f);border:2px solid #fde047;border-radius:18px;padding:22px 20px;text-align:center;box-shadow:0 26px 70px rgba(0,0,0,0.96),0 0 24px rgba(251,191,36,0.28);">'
                            + '<div style="width:52px;height:52px;margin:0 auto 10px;border-radius:14px;background:rgba(253,224,71,0.14);border:1.5px solid #fde047;display:flex;align-items:center;justify-content:center;font-size:24px;">🔒</div>'
                            + '<h3 style="margin:0 0 5px;font-size:16.5px;font-weight:900;color:#fde047;">قفل الحصانة ضد انتحال الشخصية (الدستور 13)</h3>'
                            + '<div style="font-size:12px;color:#cbd5e1;font-weight:700;margin-bottom:10px;line-height:1.55;">' + rsn + '</div>'
                            + '<div style="font-size:11.8px;color:#6ee7b7;font-weight:800;margin-bottom:12px;padding:6px 10px;border-radius:8px;background:rgba(16,185,129,0.12);border:1px solid rgba(52,211,153,0.35);">👤 الجلسة الحالية: <strong style="color:#fff;">' + curFull + '</strong></div>'
                            + '<form autocomplete="off" onsubmit="return false;" style="margin:0;">'
                            + '<input type="text" name="fake_u_trap" autocomplete="username" tabindex="-1" style="position:absolute;opacity:0;pointer-events:none;width:1px;height:1px;" />'
                            + '<input type="password" name="fake_p_trap" autocomplete="current-password" tabindex="-1" style="position:absolute;opacity:0;pointer-events:none;width:1px;height:1px;" />'
                            + '<div style="text-align:right;margin-bottom:8px;"><label style="display:block;font-size:11.5px;font-weight:900;color:#93c5fd;margin-bottom:4px;">👤 اسم المستخدم</label><input id="mg-quick-user-inp" name="c13_usr_' + Date.now() + '" type="text" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-form-type="other" value="' + curUname.replace(/"/g,'&quot;') + '" placeholder="اسم المستخدم..." style="width:100%;box-sizing:border-box;height:40px;padding:0 12px;font-size:14px;font-weight:800;border-radius:10px;background:#020617;border:1.8px solid #38bdf8;color:#ffffff;outline:none;direction:ltr;text-align:center;" /></div>'
                            + '<div style="text-align:right;margin-bottom:10px;"><label style="display:block;font-size:11.5px;font-weight:900;color:#fde047;margin-bottom:4px;">🔑 كلمة المرور الخاصة بالمستخدم</label><input id="mg-quick-pin-inp" name="c13_key_' + Date.now() + '" type="text" value="" autocomplete="new-password" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore="true" data-form-type="other" placeholder="اكتب كلمة المرور يدوياً..." style="width:100%;box-sizing:border-box;height:42px;padding:0 12px;text-align:center;font-size:16px;font-weight:900;border-radius:10px;background:#020617;border:2px solid #fde047;color:#fde047;outline:none;direction:ltr;-webkit-text-security:disc;text-security:disc;" /></div>'
                            + '</form>'
                            + '<div id="mg-quick-pin-err" style="min-height:18px;font-size:11.8px;font-weight:800;color:#f87171;margin-bottom:8px;"></div>'
                            + '<div style="display:flex;gap:8px;justify-content:center;">'
                            + '<button type="button" id="mg-quick-pin-ok" style="flex:1;height:41px;border-radius:10px;background:linear-gradient(135deg,#059669,#047857);border:1.5px solid #6ee7b7;color:#fff;font-weight:900;font-size:13.5px;cursor:pointer;">فتح الشاشة 🔓</button>'
                            + '<button type="button" id="mg-quick-pin-logout" style="padding:0 13px;height:41px;border-radius:10px;background:#7f1d1d;border:1px solid #fca5a5;color:#fff;font-weight:800;font-size:11.8px;cursor:pointer;">خروج كامل</button>'
                            + '</div></div>';
                        document.body.appendChild(ov);
                        var uInp = document.getElementById('mg-quick-user-inp'), pInp = document.getElementById('mg-quick-pin-inp'), err = document.getElementById('mg-quick-pin-err'), okBtn = document.getElementById('mg-quick-pin-ok');
                        var _c13TypedKeys = 0, _supportsDisc = (window.CSS && CSS.supports && (CSS.supports('-webkit-text-security','disc') || CSS.supports('text-security','disc')));
                        if (pInp) {
                            pInp.value = '';
                            if (!_supportsDisc) { pInp.readOnly = true; }
                            pInp.addEventListener('keydown', function(ev){
                                if (ev && ev.isTrusted && ev.key !== 'Enter' && ev.key !== 'Tab') {
                                    _c13TypedKeys++;
                                    if (!_supportsDisc && pInp.type !== 'password') { pInp.readOnly = false; pInp.type = 'password'; }
                                }
                            });
                            pInp.addEventListener('input', function(ev){
                                if (_c13TypedKeys === 0 && (!ev || !ev.inputType || ev.inputType === 'insertReplacementText')) { pInp.value = ''; }
                                else if (ev && ev.isTrusted && ev.inputType && ev.inputType.indexOf('insert') === 0) { _c13TypedKeys++; }
                            });
                            [40, 180, 450, 900].forEach(function(ms){ setTimeout(function(){ if (pInp && _c13TypedKeys === 0 && pInp.value) pInp.value = ''; }, ms); });
                        }
                        setTimeout(function(){ if (pInp) pInp.value = ''; if (curUname && pInp) pInp.focus(); else if (uInp) uInp.focus(); }, 55);
                        async function submitUnlock(){
                            var un = String(uInp.value || '').trim(), pw = String(pInp.value || '');
                            if (_c13TypedKeys === 0) { pInp.value = ''; err.textContent = '⚠️ يرجى كتابة كلمة المرور يدوياً للتحقق من الهوية'; pInp.focus(); return; }
                            if (!un || !pw) { err.textContent = '⚠️ يرجى إدخال اسم المستخدم وكلمة المرور'; return; }
                            okBtn.disabled = true; okBtn.textContent = '⏳ جاري التحقق...'; err.textContent = '';
                            var tid = parseInt(localStorage.getItem('currentTenantId') || u.tenant_id || '0', 10) || 0;
                            var verified = false, respUser = null;
                            try {
                                var r = await fetch('api/verify_unlock_password.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + (localStorage.getItem('authToken') || '') }, body: JSON.stringify({ username: un, password: pw, tenant_id: tid }) });
                                var j = await r.json();
                                if (j && j.success) { verified = true; respUser = j.user || null; }
                                else if (j && j.offline) { throw new Error('offline'); }
                                else { err.textContent = '❌ ' + ((j && j.error) || 'اسم المستخدم أو كلمة المرور غير صحيحة'); }
                            } catch (_) {
                                try {
                                    var uk = (typeof window.getTenantKey === 'function') ? window.getTenantKey('erp_users_v1') : 'erp_users_v1';
                                    var list = JSON.parse(localStorage.getItem(uk) || '[]') || [];
                                    var hit = list.find(function(x){ return x && (String(x.username||'').toLowerCase() === un.toLowerCase() || String(x.name||'') === un) && String(x.password||'') === pw; });
                                    if (hit) { verified = true; respUser = hit; }
                                    else err.textContent = '❌ اسم المستخدم أو كلمة المرور غير صحيحة';
                                } catch (_2) { err.textContent = '❌ تعذر التحقق من كلمة المرور'; }
                            }
                            okBtn.disabled = false; okBtn.textContent = 'فتح الشاشة 🔓';
                            if (!verified) { pInp.value = ''; pInp.focus(); return; }
                            sessionStorage.removeItem('magaies_screen_locked');
                            sessionStorage.removeItem('magaies_screen_lock_reason');
                            var switchedUser = respUser && curUname && String(respUser.username || '').toLowerCase() !== curUname.toLowerCase();
                            if (switchedUser) {
                                localStorage.setItem('user', JSON.stringify(Object.assign({}, u, respUser)));
                                location.reload();
                                return;
                            }
                            ov.remove();
                            window.resetGlobalIdleLockTimer();
                        }
                        okBtn.onclick = submitUnlock;
                        uInp.onkeydown = pInp.onkeydown = function(e){ if (e.key === 'Enter') submitUnlock(); };
                        var lB = document.getElementById('mg-quick-pin-logout'); if (lB) lB.onclick = function(){ sessionStorage.removeItem('magaies_screen_locked'); sessionStorage.removeItem('magaies_screen_lock_reason'); if (typeof window.logout === 'function') window.logout(); else { localStorage.removeItem('authToken'); localStorage.removeItem('user'); window.location.href = 'login.php'; } };
                    }
                    window.triggerMagaieesQuickLock = function(reason){ showQuickLockCurtain(typeof reason === 'string' ? reason : 'تم قفل الشاشة يدوياً لحماية حسابك — أدخل كلمة المرور الخاصة بك للمتابعة'); };
                    window.resetGlobalIdleLockTimer = function(){
                        if (_globalIdleLockTmr) { clearTimeout(_globalIdleLockTmr); _globalIdleLockTmr = null; }
                        var mins = window.getErpIdleLockMinutes();
                        if (!mins || mins <= 0) return;
                        _globalIdleLockTmr = setTimeout(function(){
                            if (!document.getElementById('mg-quick-vault-lock-ov')) {
                                showQuickLockCurtain('تم القفل التلقائي بعد مرور (' + mins + ') دقائق بدون حركة (الدستور 13) — أدخل كلمة المرور الخاصة بك للمتابعة');
                            }
                        }, mins * 60000);
                    };
                    ['mousemove','keydown','mousedown','touchstart','scroll'].forEach(function(evN){
                        window.addEventListener(evN, function(e){
                            if (evN === 'keydown' && e && e.key === 'F12') { e.preventDefault(); window.triggerMagaieesQuickLock('تم القفل الفوري بضغطة (F12) لحماية حسابك'); return; }
                            if (!document.getElementById('mg-quick-vault-lock-ov')) window.resetGlobalIdleLockTimer();
                        }, { passive: false });
                    });
                    if (sessionStorage.getItem('magaies_screen_locked') === '1') {
                        if (document.body) showQuickLockCurtain();
                        else document.addEventListener('DOMContentLoaded', function(){ showQuickLockCurtain(); });
                    } else {
                        window.resetGlobalIdleLockTimer();
                    }
                })();

window.setMagaieesBourseStripChoice = function(mode) {
    var showAny = (mode !== 'none'), showRow1 = (mode === 'both' || mode === 'row1'), showRow2 = (mode === 'both' || mode === 'row2');
    localStorage.setItem('magaiees_hide_broker_ticker', showAny ? '0' : '1');
    if (showAny && (localStorage.getItem('magaiees_bourse_display_mode') === 'off' || showRow2)) localStorage.setItem('magaiees_bourse_display_mode', 'both');
    try {
        var pr = JSON.parse(localStorage.getItem('magaiees_broker_prefs_v2') || '{}') || {};
        pr.offersLocked = !showRow1; pr.ordersLocked = !showRow2;
        var js = JSON.stringify(pr);
        localStorage.setItem('magaiees_broker_prefs_v2', js);
        document.cookie = 'magaiees_broker_prefs_v2=' + encodeURIComponent(js) + '; path=/; max-age=31536000; SameSite=Lax';
        fetch('api/market_broker_ticker.php?action=save_prefs', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: js }).catch(function(){});
        if (showAny && showRow2) fetch('api/market_broker_ticker.php?action=save_internal_cfg', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ display_mode: 'both', show_local: true }) }).catch(function(){});
    } catch(_) {}
    try { sessionStorage.removeItem('magaies_broker_ticker_cache_v1'); } catch(_) {}
    var dashWrap = document.getElementById('market-broker-ticker-wrap');
    if (dashWrap) {
        window._userManuallyClosedBroker = !showAny;
        dashWrap.classList.toggle('is-broker-hidden', !showAny);
        dashWrap.style.setProperty('display', showAny ? 'flex' : 'none', 'important');
        var r1 = document.getElementById('market-broker-offers-row'), r2 = document.getElementById('market-broker-orders-row');
        if (r1) { r1.classList.toggle('is-row-hidden', !showRow1); r1.style.setProperty('display', showRow1 ? 'flex' : 'none', 'important'); }
        if (r2) { r2.classList.toggle('is-row-hidden', !showRow2); r2.style.setProperty('display', showRow2 ? 'flex' : 'none', 'important'); }
        window._lastBrokerSig = '';
        if (showAny && typeof window.loadMarketBrokerTicker === 'function') window.loadMarketBrokerTicker();
    } else { window.toggleMagaieesBourseGlobal(showAny); }
    var m = document.getElementById('magaies-bourse-quick-choice-modal'); if (m) m.remove();
};
window.openMagaieesBourseQuickMenu = function() {
    var old = document.getElementById('magaies-bourse-quick-choice-modal'); if (old) { old.remove(); return; }
    var dashWrap = document.getElementById('market-broker-ticker-wrap');
    var allHidden = localStorage.getItem('magaiees_hide_broker_ticker') === '1' || (dashWrap && (dashWrap.classList.contains('is-broker-hidden') || window.getComputedStyle(dashWrap).display === 'none'));
    var pr = {}; try { pr = JSON.parse(localStorage.getItem('magaiees_broker_prefs_v2') || '{}') || {}; } catch(_) {}
    var r1On = !allHidden && !pr.offersLocked, r2On = !allHidden && !pr.ordersLocked;
    var curMode = allHidden ? 'none' : (r1On && r2On ? 'both' : (r1On ? 'row1' : (r2On ? 'row2' : 'none')));
    var ov = document.createElement('div'); ov.id = 'magaies-bourse-quick-choice-modal';
    ov.style.cssText = 'position:fixed;inset:0;z-index:2147483640;background:rgba(2,6,23,0.78);display:flex;align-items:center;justify-content:center;padding:14px;direction:rtl;font-family:Tajawal,Cairo,sans-serif;';
    ov.onclick = function(ev){ if (ev.target === ov) ov.remove(); };
    var mkBtn = function(k, ico, ttl, bg, brd) {
        var act = (curMode === k);
        return '<button type="button" onclick="window.setMagaieesBourseStripChoice(\'' + k + '\')" style="width:100%;padding:12px 14px;border-radius:12px;border:' + (act ? '2.5px solid #fde047' : '1.6px solid ' + brd) + ';background:' + bg + ';color:#fff;font-family:inherit;font-size:0.95rem;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:10px;box-shadow:0 6px 16px rgba(0,0,0,0.35);"><span style="display:inline-flex;align-items:center;gap:8px;"><span>' + ico + '</span><span>' + ttl + '</span></span><span style="font-size:0.8rem;padding:2px 9px;border-radius:999px;background:' + (act ? '#fde047;color:#0f172a' : 'rgba(255,255,255,0.14);color:#cbd5e1') + ';">' + (act ? '✓ نشط الآن' : 'اختيار') + '</span></button>';
    };
    var curBrsTheme = localStorage.getItem('magaiees_bourse_royal_theme_v1') || 'imperial_emerald_ruby';
    var brsOpts = [
        ['imperial_emerald_ruby', '1. الزمرد الملكي والياقوت'],
        ['swiss_sapphire_gold', '2. الكحلي السويسري والذهب'],
        ['obsidian_diamond', '3. السبج الأسود والألماس'],
        ['ivory_daylight', '4. الورق الملكي النهاري ☀️'],
        ['dubai_bronze_amber', '5. برونز دبي والقهوة'],
        ['wallstreet_slate_teal', '6. وول ستريت والفيروز'],
        ['ottoman_jade_crimson', '7. اليشم العثماني والعنابي'],
        ['london_platinum_navy', '8. بلاتينيوم لندن النهاري ☀️'],
        ['monaco_indigo_rose', '9. نيلي موناكو والنبيذي']
    ].map(function(o){ return '<option value="' + o[0] + '"' + (curBrsTheme === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('');
    ov.innerHTML = '<div style="width:100%;max-width:440px;background:linear-gradient(165deg,#0f172a,#070d1e);border:2px solid #38bdf8;border-radius:20px;padding:18px;color:#fff;box-shadow:0 26px 65px rgba(0,0,0,0.9);"><div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid rgba(56,189,248,0.25);"><div style="font-size:1.05rem;font-weight:900;color:#fde047;">🏛️ التحكم في شريطي بورصة السيطرة</div><button type="button" onclick="document.getElementById(\'magaies-bourse-quick-choice-modal\').remove()" style="width:30px;height:30px;border-radius:8px;border:1px solid #f87171;background:rgba(239,68,68,0.2);color:#fecaca;font-weight:900;cursor:pointer;">✕</button></div><div style="display:flex;flex-direction:column;gap:9px;"><div style="display:flex;align-items:center;gap:8px;padding:9px 12px;border-radius:12px;border:1.8px solid #fbbf24;background:rgba(15,23,42,0.9);"><span style="font-size:0.86rem;font-weight:900;color:#fde047;white-space:nowrap;">🎨 سمة الشريطين (9):</span><select onchange="document.documentElement.setAttribute(\'data-bourse-theme\',this.value);localStorage.setItem(\'magaiees_bourse_royal_theme_v1\',this.value);if(typeof window.applyBourseRoyalTheme===\'function\'){window.applyBourseRoyalTheme(this.value,true);}" style="flex:1;padding:6px 8px;border-radius:9px;border:1px solid #fbbf24;background:#020617;color:#fef08a;font-family:inherit;font-size:0.86rem;font-weight:900;cursor:pointer;">' + brsOpts + '</select></div>' + mkBtn('both', '🟢🟠', 'إظهار الشريطين معاً (الأول + الثاني)', 'linear-gradient(135deg,#065f46,#047857)', '#34d399') + mkBtn('row1', '🟢', 'إظهار الشريط الأول فقط (العروض والداخلية)', 'linear-gradient(135deg,#0369a1,#1e3a8a)', '#38bdf8') + mkBtn('row2', '🟠', 'إظهار الشريط الثاني فقط (طلبات الشراء)', 'linear-gradient(135deg,#b45309,#78350f)', '#fbbf24') + mkBtn('none', '🙈', 'إخفاء شريطي البورصة بالكامل', 'linear-gradient(135deg,#881337,#4c0519)', '#fb7185') + '<a href="bourse-control.php" style="margin-top:4px;width:100%;padding:10px 14px;border-radius:11px;border:1.5px solid rgba(56,189,248,0.45);background:rgba(15,23,42,0.9);color:#7dd3fc;text-decoration:none;font-size:0.88rem;font-weight:900;display:flex;align-items:center;justify-content:center;gap:7px;box-sizing:border-box;">⚙️ فتح مركز تحكم البورصة الشامل للمنشأة</a></div></div>';
    document.body.appendChild(ov);
};
window.toggleMagaieesBourseGlobal = function(forceState) {
                var dashWrap = document.getElementById('market-broker-ticker-wrap');
                if (dashWrap) {
                    var isHidden = dashWrap.classList.contains('is-broker-hidden') || dashWrap.style.display === 'none' || window.getComputedStyle(dashWrap).display === 'none';
                    var nextShow = (typeof forceState === 'boolean') ? forceState : isHidden;
                    window._userManuallyClosedBroker = !nextShow;
                    localStorage.setItem('magaiees_hide_broker_ticker', nextShow ? '0' : '1');
                    if (nextShow && localStorage.getItem('magaiees_bourse_display_mode') === 'off') localStorage.setItem('magaiees_bourse_display_mode', 'both');
                    dashWrap.classList.toggle('is-broker-hidden', !nextShow);
                    dashWrap.style.setProperty('display', nextShow ? 'flex' : 'none', 'important');
                    if (nextShow) {
                        ['market-broker-offers-row','market-broker-orders-row'].forEach(function(rid){
                            var r = document.getElementById(rid);
                            if (r) { r.classList.remove('is-row-hidden'); r.style.setProperty('display', 'flex', 'important'); }
                        });
                    }
                    return nextShow;
                }
                var gBar = document.getElementById('global-screens-broker-ticker');
                var wantShow = (typeof forceState === 'boolean') ? forceState : !gBar;
                if (!wantShow) {
                    localStorage.setItem('magaiees_hide_broker_ticker', '1');
                    if (gBar) gBar.remove();
                    return false;
                }
                localStorage.setItem('magaiees_hide_broker_ticker', '0');
                localStorage.setItem('magaiees_bourse_force_open', '1');
                if (localStorage.getItem('magaiees_bourse_display_mode') === 'off') localStorage.setItem('magaiees_bourse_display_mode', 'both');
                try { sessionStorage.removeItem('magaies_broker_ticker_cache_v1'); } catch(_) {}
                if (typeof window.renderGlobalScreensBrokerBar === 'function') window.renderGlobalScreensBrokerBar(true);
                return true;
            };

// ═══════════════════════════════════════════════════════════════════
// 🎨 MASTER 7 THEMES JAVASCRIPT CONTROLLER & CASCADE GUARD
// ═══════════════════════════════════════════════════════════════════
const MASTER_7_THEMES_INFO = {
    'warm_cream': { name: 'ورق سيبيا وبيج دافئ (Beige)', isLight: true },
    'ultra_white': { name: 'أبيض مكتبي ناصع (Ultra White)', isLight: true },
    'exec_gray': { name: 'رمادي تنفيذي بارد (Exec Gray)', isLight: true },
    'midnight_obsidian': { name: 'كحلي فاحم ملكي (Midnight Navy)', isLight: false },
    'mocha_brown': { name: 'بني ملكي دافئ (Mocha Brown)', isLight: false },
    'pure_oled': { name: 'سواد مطلق فاحم (Pure OLED Black)', isLight: false },
    'slate_twilight': { name: 'سليت فحمي مسائي (Twilight Slate)', isLight: false }
};

const MASTER_7_THEME_ALIASES = {
    "dark_midnight": "midnight_obsidian", "dark_mocha": "mocha_brown", "dark_oled": "pure_oled", "dark_slate": "slate_twilight",
    "ivory_default": "warm_cream", "royal_bronze": "warm_cream", "platinum_gray": "exec_gray", "crystal_silver": "ultra_white",
    "sage_pearl": "warm_cream", "sky_alabaster": "ultra_white", "rose_blossom": "warm_cream", "warm_mocha_dark": "warm_cream", "deep_slate_dark": "exec_gray",
    "warm_cream": "warm_cream", "beige": "warm_cream", "warm-alabaster": "warm_cream", "light": "warm_cream",
    "ultra_white": "ultra_white", "pure-platinum": "ultra_white", "white": "ultra_white",
    "exec_gray": "exec_gray", "pearl-platinum": "exec_gray",
    "midnight_obsidian": "midnight_obsidian", "midnight-executive": "midnight_obsidian", "navy-kohl": "midnight_obsidian", "navy": "midnight_obsidian", "dark": "midnight_obsidian",
    "mocha_brown": "mocha_brown", "sepia-brown": "mocha_brown", "desert-mocha": "mocha_brown", "brown": "mocha_brown",
    "pure_oled": "pure_oled", "obsidian-charcoal": "pure_oled", "midnight": "pure_oled", "black": "pure_oled",
    "slate_twilight": "slate_twilight", "twilight-indigo": "slate_twilight", "slate": "slate_twilight"
};

function normalizeMaster7ThemeKey(k) {
    if (!k) return 'warm_cream';
    return MASTER_7_THEME_ALIASES[k] || (MASTER_7_THEMES_INFO[k] ? k : 'warm_cream');
}

// Ensure inline style overrides stay last WITHOUT detaching <link rel="stylesheet"> (avoids Chrome FOUC flicker)
function ensureMaster7OverrideLast() {
    var moveStyle = function(id) {
        var el = document.getElementById(id);
        if (el && el.tagName === 'STYLE' && document.body && document.body.lastElementChild !== el) {
            document.body.appendChild(el);
        }
    };
    moveStyle('pur-clean-theme-style');
    moveStyle('global-zero-lag-css');
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        ensureMaster7OverrideLast();
        var ckT = (document.cookie.match(/(?:^|; )magaies_light_tone=([^;]*)/)||[])[1] || "";
        var cur = normalizeMaster7ThemeKey(decodeURIComponent(ckT) || document.documentElement.getAttribute("data-light-tone") || document.documentElement.getAttribute("data-theme") || localStorage.getItem("magaies_active_theme"));
        applyMasterTheme(cur, false);
    });
} else {
    ensureMaster7OverrideLast();
}

function openMaster7ThemesModal() {
    var modal = document.getElementById('master7ThemesModal');
    if (!modal) return;
    modal.style.display = 'flex';
    syncMaster7ThemeActiveUI();
}

function closeMaster7ThemesModal() {
    var modal = document.getElementById('master7ThemesModal');
    if (modal) modal.style.display = 'none';
}

function filterMaster7ThemeCategory(cat) {
    document.querySelectorAll('.m7-tab-btn').forEach(b => b.classList.remove('active'));
    var activeBtn = document.querySelector('.m7-tab-btn[data-cat="' + cat + '"]');
    if (activeBtn) activeBtn.classList.add('active');

    document.querySelectorAll('.m7-theme-card').forEach(card => {
        if (cat === 'all' || card.getAttribute('data-cat') === cat) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

function applyMasterTheme(themeKey, notify = true) {
    var rawInput = themeKey;
    themeKey = normalizeMaster7ThemeKey(themeKey);
    var isLight = MASTER_7_THEMES_INFO[themeKey].isLight;
    var validLightTones = ['ivory_default', 'royal_bronze', 'platinum_gray', 'crystal_silver', 'sage_pearl', 'sky_alabaster', 'rose_blossom', 'warm_mocha_dark', 'deep_slate_dark'];
    var directToneMap = {
        'exec_gray': 'platinum_gray', 'executive-gray': 'platinum_gray', 'gray': 'platinum_gray',
        'ultra_white': 'crystal_silver', 'ultra-white': 'crystal_silver', 'light': 'crystal_silver',
        'warm_cream': 'ivory_default', 'warm-cream': 'ivory_default', 'cream': 'ivory_default'
    };
    var ckTone = (document.cookie.match(/(?:^|; )magaies_light_tone=([^;]*)/)||[])[1] || "";
    var storedTone = decodeURIComponent(ckTone) || localStorage.getItem('magaies_light_tone') || localStorage.getItem('pur_light_tone_palette') || '';
    var activeTone = validLightTones.includes(rawInput)
        ? rawInput
        : (isLight
            ? ((notify && directToneMap[rawInput]) ? directToneMap[rawInput] : (validLightTones.includes(storedTone) ? storedTone : (directToneMap[themeKey] || 'ivory_default')))
            : 'dark_midnight');

    // Apply to DOM
    document.documentElement.setAttribute('data-theme', themeKey);
    document.documentElement.setAttribute('data-light-tone', activeTone);
    if (document.body) {
        document.body.setAttribute('data-theme', themeKey);
        document.body.setAttribute('data-light-tone', activeTone);
    }

    if (isLight) {
        document.documentElement.classList.add('light-theme');
        document.documentElement.classList.remove('dark-theme');
        if (document.body) {
            document.body.classList.add('light-theme');
            document.body.classList.remove('dark-theme');
        }
    } else {
        document.documentElement.classList.remove('light-theme');
        document.documentElement.classList.add('dark-theme');
        if (document.body) {
            document.body.classList.remove('light-theme');
            document.body.classList.add('dark-theme');
        }
    }

    ensureMaster7OverrideLast();

    // Save across all unified keys for complete ecosystem consistency (Cookie first + Quota-safe localStorage)
    try {
        document.cookie = 'magaies_light_tone=' + encodeURIComponent(activeTone) + '; path=/; max-age=315360000; SameSite=Lax';
        document.cookie = 'magaies_active_theme=' + encodeURIComponent(themeKey) + '; path=/; max-age=315360000; SameSite=Lax';
    } catch(e) {}
    var _saveKey = function(k, v) {
        try { localStorage.setItem(k, v); } catch(_e) {
            try { ['erp_items_v1','erp_global_units_v1','erp_auto_backups','erp_audit_logs'].forEach(function(rk){ localStorage.removeItem(rk); }); localStorage.setItem(k, v); } catch(_e2) {}
        }
    };
    _saveKey('magaies_light_tone', activeTone);
    _saveKey('pur_light_tone_palette', activeTone);
    _saveKey('magaies_active_theme', themeKey);
    _saveKey('magaiees_global_theme', themeKey);
    _saveKey('magaiees_mobile_theme', themeKey);
    _saveKey('ui_theme', themeKey);
    _saveKey('erp_theme', isLight ? 'light' : 'dark');

    syncMaster7ThemeActiveUI();

    // Broadcast event
    if (notify) {
        window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: themeKey, tone: activeTone, isLight: isLight } }));
    }
}

// 1-Step Return Pill when navigated from purchase-receipt.php (?from=purchase-receipt.php)
document.addEventListener('DOMContentLoaded', function() {
    try {
        var params = new URLSearchParams(window.location.search);
        var fromGrn = params.get('from') === 'purchase-receipt.php';
        if (fromGrn && !document.getElementById('magaies-grn-return-one-step-btn')) {
            var retBtn = document.createElement('button');
            retBtn.type = 'button';
            retBtn.id = 'magaies-grn-return-one-step-btn';
            retBtn.innerHTML = '↩️ رجوع خطوة واحدة إلى شاشة استلام البضائع';
            retBtn.style.cssText = 'position:fixed; bottom:20px; left:24px; z-index:999990; padding:10px 18px; border-radius:14px; font-family:Cairo,Tajawal,sans-serif; font-size:0.95rem; font-weight:900; cursor:pointer; display:inline-flex; align-items:center; gap:8px; background:linear-gradient(135deg,#f59e0b 0%,#d97706 100%); color:#000000; -webkit-text-fill-color:#000000; border:2.5px solid #78350f; box-shadow:0 10px 26px rgba(0,0,0,0.35), inset 0 2px 0 rgba(255,255,255,0.65); transition:transform 0.18s ease;';
            retBtn.onclick = function() {
                if (window.history.length > 1 && document.referrer && document.referrer.indexOf('purchase-receipt.php') !== -1) {
                    window.history.back();
                } else {
                    window.location.href = 'purchase-receipt.php';
                }
            };
            document.body.appendChild(retBtn);
        }
        var omniSearchQ = params.get('search');
        if (omniSearchQ) {
            setTimeout(function() {
                var sInp = document.querySelector('#searchInput, #search-input, #voucher-search, #check-search, #table-search, input[type="search"], input[placeholder*="بحث"]:not(#dash-golden-instant-search)');
                if (sInp && !sInp.value) {
                    sInp.value = omniSearchQ;
                    sInp.dispatchEvent(new Event('input', { bubbles: true }));
                    sInp.dispatchEvent(new Event('keyup', { bubbles: true }));
                }
            }, 320);
        }
    } catch (_e) {}
});

function syncMaster7ThemeActiveUI() {
    var cur = normalizeMaster7ThemeKey(
        document.documentElement.getAttribute('data-theme') || 
        localStorage.getItem('magaies_active_theme') || 
        'warm_cream'
    );

    var info = MASTER_7_THEMES_INFO[cur] || MASTER_7_THEMES_INFO['warm_cream'];
    var lbl = document.getElementById('m7CurrentThemeLabel');
    if (lbl) lbl.textContent = info.name;

    document.querySelectorAll('.m7-theme-card').forEach(card => {
        var k = card.getAttribute('data-key');
        var tag = card.querySelector('.m7-active-tag');
        if (k === cur) {
            card.classList.add('active-card');
            if (tag) tag.style.display = 'inline-block';
        } else {
            card.classList.remove('active-card');
            if (tag) tag.style.display = 'none';
        }
    });
}

// Global keyboard shortcut: Alt + T opens Themes Modal
window.addEventListener('keydown', function(e) {
    if (e.altKey && (e.key === 't' || e.key === 'T' || e.key === 'ف')) {
        e.preventDefault();
        openMaster7ThemesModal();
    }
});

(function() {
    var __mgBoot = window.__MG_HDR_SYNC_BOOT || {};
    var srvTenantId  = Number(__mgBoot.tenantId || 0);
    var srvSyncSig   = String(__mgBoot.syncSig || '0');
    var srvCustomers = Array.isArray(__mgBoot.customers) ? __mgBoot.customers : [];
    var srvBanks     = Array.isArray(__mgBoot.banks) ? __mgBoot.banks : [];
    var srvReceipts  = Array.isArray(__mgBoot.receipts) ? __mgBoot.receipts : [];

    function mergeArrayIntoLocal(baseKey, serverItems, idField, altIdField) {
        if (!Array.isArray(serverItems) || serverItems.length === 0) return;
        var tId = '';
        try {
            var u = JSON.parse(localStorage.getItem('user') || '{}');
            tId = String(u.tenant_id || localStorage.getItem('currentTenantId') || '').trim();
        } catch(e) {}
        if (!tId || !srvTenantId || tId !== String(srvTenantId)) return;

        var tenantKey = 'tenant_' + tId + '_' + baseKey;
        var localArr = [];
        try {
            localArr = JSON.parse(localStorage.getItem(tenantKey) || '[]');
            if (!Array.isArray(localArr)) localArr = [];
        } catch(e) { localArr = []; }

        var indexMap = {};
        for (var i = 0; i < localArr.length; i++) {
            var item = localArr[i];
            if (!item) continue;
            var k1 = item[idField] ? String(item[idField]) : '';
            var k2 = (altIdField && item[altIdField]) ? String(item[altIdField]) : '';
            if (k1) indexMap[k1] = i;
            if (k2) indexMap[k2] = i;
        }

        var changed = false;
        for (var j = 0; j < serverItems.length; j++) {
            var sItem = serverItems[j];
            if (!sItem) continue;
            var sk1 = sItem[idField] ? String(sItem[idField]) : '';
            var sk2 = (altIdField && sItem[altIdField]) ? String(sItem[altIdField]) : '';
            var existingIdx = (sk1 && indexMap[sk1] !== undefined) ? indexMap[sk1] : ((sk2 && indexMap[sk2] !== undefined) ? indexMap[sk2] : -1);
            if (existingIdx > -1) {
                localArr[existingIdx] = Object.assign({}, localArr[existingIdx], sItem);
                changed = true;
            } else {
                indexMap[sk1 || sk2] = localArr.length;
                localArr.push(sItem);
                changed = true;
            }
        }

        if (changed) {
            var jsonStr = JSON.stringify(localArr);
            try { localStorage.setItem(tenantKey, jsonStr); } catch(e) {}
        }
    }

    var lastSig = '';
    var hasLocalReceipts = false;
    try {
        lastSig = sessionStorage.getItem('erp_hdr_sync_sig') || '';
        hasLocalReceipts = !!localStorage.getItem('erp_receipts_v1');
    } catch(e) {}

    var needsSync = (lastSig !== srvSyncSig) || !hasLocalReceipts || /account-statement\.php/i.test(window.location.pathname);
    if (needsSync) {
        mergeArrayIntoLocal('erp_customers_v1', srvCustomers, 'id', 'name');
        mergeArrayIntoLocal('erp_banks_v1', srvBanks, 'id', 'name');
        mergeArrayIntoLocal('erp_receipts_v1', srvReceipts, 'voucherNo', 'id');
        try { sessionStorage.setItem('erp_hdr_sync_sig', srvSyncSig); } catch(e) {}
    }

    document.addEventListener('DOMContentLoaded', function() {
        var runRebuild = function() {
            if (typeof window.rebuildGLFromAllTables === 'function') {
                try { window.rebuildGLFromAllTables(false); } catch(e) {}
            }
            if (typeof window.buildAccountsList === 'function') {
                try { window.buildAccountsList(); } catch(e) {}
            }
            if (typeof window.extractFilters === 'function') {
                try { window.extractFilters(); } catch(e) {}
            }
        };
        if (!window.__elsajanaC15HeaderInheritanceBound) {
            window.__elsajanaC15HeaderInheritanceBound = true;
            try {
                // 1. حقن القالب الهندسي السيادي الموحد لتنصيف الشاشة بالليزر بعد الشريط الجانبي (الهامش الأيمن === الهامش الأيسر) وتوحيد الخطوط (+2)
                if (!document.getElementById('magaies-sovereign-edge-to-edge-css')) {
                    var sovStyle = document.createElement('style');
                    sovStyle.id = 'magaies-sovereign-edge-to-edge-css';
                    var rootSel = '#pur-proportional-root, #sales-proportional-root, #grn-proportional-root, #scp-proportional-root, #mcp-proportional-root, #pa-proportional-root, #mb-proportional-root, #dmr-proportional-root, #gl-proportional-root, #md-proportional-root, #sl-main-wrapper, #main-content, .dash-main, .pos-wrapper, .sgl-master-container, .report-master-container, .report-container, main.md-content-area, .md-content-area, .main-container, .page-container, .page-wrapper, .dashboard-container, .dashboard-wrapper, .alarm-master-wrapper, .alarm-main, .audit-page-wrap, .audit-container, .backup-container, .barcode-container, .bs-wrap, .br-wrap, .bc-wrap, .ent-wrap, .pkg-shell, .sc-wrap, .gov-wrap, .cashflow-container, .checks-wrapper, .crs-wrap, .dr-wrap, .goods-ai-shell, .money-ai-shell, .guardian-shell, .jobs-wrapper, .jv-master-wrap, .md-container, .next-gen-master-wrapper, .price-variance-wrapper, .profitability-container, .sa-wrap, .seasonal-master-wrapper, .split-layout-wrapper, .steel-master-wrapper, .tools-master-wrapper, .transfer-container, .ub-page-container, .verify-wrap, .view-container, .workspace, .vouchers-container, .hub-container, .analytics-container, .eng-container, .settings-container, .statement-container, .report-wrapper, .content-wrapper, .main-wrapper, body.has-sidebar > main, body.has-sidebar > .container';
                    sovStyle.textContent =
                        ':root { --global-master-scale: 1; --global-master-font-px: 16px; --sb-collapsed: 62px; --sb-expanded: 240px; --magaies-100w-px: 100%; --ophth-unified-w: 100%; --erp-ergo-max-w: 100%; --erp-ergo-wide-w: 100%; --erp-ergo-pad-x: 10px; --erp-ergo-gap: 5px; --erp-ergo-vpad: 2px; --erp-ergo-grid-min-h: auto; }\n' +
                        '#dash-fc1-smart-ai-command-bar, #curtain-drawer, #desktop-sync-shield-btn, #header-mobile-quick-btn, #magaiees-top-mobile-btn, .msg-quartet-shield, .msg-quartet-mobile { display: none !important; }\n' +
                        'html { box-sizing: border-box !important; width: 100% !important; max-width: 100% !important; min-width: 0 !important; margin: 0 !important; padding: 0 !important; overflow-x: clip !important; overflow-y: auto !important; height: auto !important; }\n' +
                        'body { box-sizing: border-box !important; width: auto !important; min-width: 100% !important; max-width: none !important; min-height: 100vh !important; height: auto !important; margin: 0 !important; padding: 0 !important; display: flex !important; flex-direction: column !important; align-items: stretch !important; justify-content: flex-start !important; overflow-x: hidden !important; overflow-y: visible !important; overscroll-behavior-y: auto !important; }\n' +
                        'html.has-sidebar body:not(.no-sidebar), body.has-sidebar:not(.no-sidebar), html.has-sidebar body.sidebar-open:not(.no-sidebar), body.has-sidebar.sidebar-open:not(.no-sidebar) { margin-right: var(--sb-collapsed, 62px) !important; margin-left: 0 !important; padding-inline: 0 !important; width: auto !important; min-width: calc(100% - var(--sb-collapsed, 62px)) !important; max-width: none !important; transition: none !important; }\n' +
                        rootSel + ' { box-sizing: border-box !important; width: 100% !important; min-width: 0 !important; max-width: 100% !important; margin-left: 0 !important; margin-right: 0 !important; margin-inline: 0 !important; left: 0 !important; right: 0 !important; transform-origin: top center !important; }\n' +
                        'html[data-ergo-resolved="desktop_comfort"] #purchase-editor-view, html[data-ergo-resolved="portrait_tall"] #purchase-editor-view { min-height: calc(100dvh - 38px) !important; height: auto !important; }\n' +
                        'html[data-ergo-resolved="desktop_comfort"] #items-grid-wrapper, html[data-ergo-resolved="desktop_comfort"] .table-responsive, html[data-ergo-resolved="desktop_comfort"] .master-pane, html[data-ergo-resolved="desktop_comfort"] #print-container { min-height: var(--erp-ergo-grid-min-h, 58dvh) !important; }\n' +
                        'html[data-ergo-resolved="portrait_tall"] #items-grid-wrapper, html[data-ergo-resolved="portrait_tall"] .table-responsive, html[data-ergo-resolved="portrait_tall"] .master-pane, html[data-ergo-resolved="portrait_tall"] #print-container { min-height: var(--erp-ergo-grid-min-h, 70dvh) !important; }\n' +
                        'html[data-ergo-resolved="desktop_comfort"] tr td, html[data-ergo-resolved="desktop_comfort"] .account-block, html[data-ergo-resolved="desktop_comfort"] .section-block-card { padding-top: calc(6px + var(--erp-ergo-vpad, 0px)); padding-bottom: calc(6px + var(--erp-ergo-vpad, 0px)); }\n' +
                        '#purchase-editor-view, #purchase-hub-view, #new-unified-dashboard-design { width: 100% !important; max-width: 100% !important; margin-inline: auto !important; }\n' +
                        '@media screen and (max-height: 500px) and (orientation: landscape) { body.landscape-clean-100dvh header.premium-header { display: none !important; height: 0 !important; } body.landscape-clean-100dvh .dash-main { min-height: 100dvh !important; padding-top: 2px !important; } }\n';
                    (document.body || document.head).appendChild(sovStyle);
                }

                var MASTER_SCALE_KEY = 'magaies_global_master_scale_v1';
                var c15Key = 'elsajana_global_screen_scale_v15';
                var mdScaleKey = 'magaies_erp_global_proportional_scale_v15';
                var grnScaleKey = 'elsajana_grn_zoom_scale';
                var slFc1Key = 'magaies_sl_fc1_scale_6_8';
                var GLOBAL_FONT_KEY = 'magaies_global_font_px';
                var viewportBc = ('BroadcastChannel' in window) ? new BroadcastChannel('magaies_global_viewport_font_singleton_v1') : null;
                var ALL_SCREEN_ROOTS_SEL = '#pur-proportional-root, #sales-proportional-root, #grn-proportional-root, #scp-proportional-root, #mcp-proportional-root, #pa-proportional-root, #mb-proportional-root, #dmr-proportional-root, #gl-proportional-root, #md-proportional-root, #sl-main-wrapper, #main-content, body > .dash-main, body > .pos-wrapper, body > .sgl-master-container, body > .report-master-container, body > .report-container, body > .hub-container, body > .vouchers-container, body > .main-container, body > .page-container, body > .page-wrapper, body > .dashboard-container, body > .dashboard-wrapper, body > .analytics-container, body > .eng-container, body > .settings-container, body > .settings-layout, body > .alarm-master-wrapper, body > .alarm-main, body > .audit-page-wrap, body > .audit-container, body > .backup-container, body > .barcode-container, body > .bs-wrap, body > .br-wrap, body > .bc-wrap, body > .ent-wrap, body > .pkg-shell, body > .sc-wrap, body > .gov-wrap, body > .md-content-area, body > .cashflow-container, body > .checks-wrapper, body > .crs-wrap, body > .dr-wrap, body > .goods-ai-shell, body > .money-ai-shell, body > .guardian-shell, body > .jobs-wrapper, body > .jv-master-wrap, body > .md-container, body > .next-gen-master-wrapper, body > .price-variance-wrapper, body > .profitability-container, body > .sa-wrap, body > .seasonal-master-wrapper, body > .split-layout-wrapper, body > .steel-master-wrapper, body > .tools-master-wrapper, body > .transfer-container, body > .ub-page-container, body > .verify-wrap, body > .view-container, body > .workspace, body > .statement-container, body > .report-wrapper, body > .content-wrapper, body > .main-wrapper, body > main, body > .container, .dash-main, #purchase-editor-view, .dashboard-container, .dashboard-wrapper, .alarm-master-wrapper, .vouchers-container, .hub-container, .analytics-container, .eng-container, .settings-container, .main-container, .page-container, .br-wrap, .bc-wrap, .ent-wrap, .pkg-shell, .sc-wrap, .gov-wrap, main';

                window.applyGlobalSovereignMasterScale = function(s, skipSave) {
                    var val = parseFloat(s);
                    if (isNaN(val) || val < 0.25 || val > 10.0) return;
                    val = Math.round(val * 100) / 100;
                    document.documentElement.style.setProperty('--global-master-scale', String(val));
                    document.documentElement.style.setProperty('--grn-zoom-scale', String(val));
                    document.documentElement.style.setProperty('--elsajana-global-scale', String(val));
                    document.documentElement.style.setProperty('--md-c1-zoom-scale', String(val));

                    if (!skipSave) {
                        try {
                            localStorage.setItem(MASTER_SCALE_KEY, String(val));
                            localStorage.setItem(c15Key, String(val));
                            localStorage.setItem(mdScaleKey, String(val));
                            localStorage.setItem(grnScaleKey, String(val));
                            localStorage.setItem(slFc1Key, String(val));
                            if (viewportBc) viewportBc.postMessage({ type: 'SCALE_SYNC', scale: val });
                        } catch (e) {}
                    }

                    if (document.body) {
                        if (val > 1.02) document.body.setAttribute('data-zoomed-high', '1');
                        else document.body.removeAttribute('data-zoomed-high');
                    }

                    var mainEl = document.querySelector(ALL_SCREEN_ROOTS_SEL);
                    if (mainEl) {
                        mainEl.style.boxSizing = 'border-box';
                        mainEl.style.setProperty('min-width', '0', 'important');
                        mainEl.style.setProperty('margin-inline', '0', 'important');
                        mainEl.style.setProperty('margin-left', '0', 'important');
                        mainEl.style.setProperty('margin-right', '0', 'important');
                        var supportsZoom = (typeof CSS !== 'undefined' && CSS.supports && CSS.supports('zoom', '0.9'));
                        if (Math.abs(val - 1) < 0.01) {
                            mainEl.style.setProperty('width', '100%', 'important');
                            mainEl.style.setProperty('max-width', '100%', 'important');
                            mainEl.style.transformOrigin = 'top center';
                            mainEl.style.removeProperty('transform');
                            mainEl.style.removeProperty('zoom');
                            mainEl.style.marginBottom = '';
                        } else if (supportsZoom) {
                            // Standard CSS zoom keeps width:100% + max-width:100% strictly flush edge-to-edge (0px empty margins) at every zoom 70%-120%
                            mainEl.style.setProperty('width', '100%', 'important');
                            mainEl.style.setProperty('max-width', '100%', 'important');
                            mainEl.style.transformOrigin = 'top center';
                            mainEl.style.removeProperty('transform');
                            mainEl.style.marginBottom = '';
                            mainEl.style.setProperty('zoom', String(val), 'important');
                        } else {
                            // Non-zoom fallback: compensate width by 100%/val so scaled box still fills 100% with 0px empty margins
                            mainEl.style.removeProperty('zoom');
                            mainEl.style.setProperty('width', (100 / val).toFixed(4) + '%', 'important');
                            mainEl.style.setProperty('max-width', 'none', 'important');
                            mainEl.style.transformOrigin = (document.documentElement.dir === 'ltr') ? 'top left' : 'top right';
                            mainEl.style.setProperty('transform', 'scale(' + val + ')', 'important');
                            var mh = mainEl.offsetHeight || window.innerHeight;
                            mainEl.style.marginBottom = val < 1 ? Math.round((val - 1) * mh) + 'px' : '';
                        }
                    }
                    if (typeof window.renderSettingsErgoStudio === 'function') {
                        try { window.renderSettingsErgoStudio(); } catch (_) {}
                    }
                    if (!skipSave && document.body) {
                        var zb = document.getElementById('magaies-telescopic-zoom-hud');
                        if (!zb) {
                            zb = document.createElement('button');
                            zb.id = 'magaies-telescopic-zoom-hud';
                            zb.type = 'button';
                            zb.title = 'انقر لإعادة مقاس الشاشة الطبيعي (100% = 0)';
                            zb.style.cssText = 'position:fixed;bottom:18px;right:82px;z-index:2147483000;padding:6px 14px;border-radius:999px;background:linear-gradient(135deg,#0f172a,#1e293b);color:#fde047;border:2px solid #38bdf8;font-family:Tajawal,Cairo,sans-serif;font-size:0.86rem;font-weight:900;cursor:pointer;box-shadow:0 8px 24px rgba(0,0,0,0.65);transition:opacity 0.25s;';
                            zb.onclick = function() { window.setMagaiesScreenZoomStep(0); zb.style.display = 'none'; };
                            document.body.appendChild(zb);
                        }
                        zb.textContent = '🖥️ مقاس الشاشة: ' + Math.round(val * 100) + '% ↺';
                        zb.style.display = Math.abs(val - 1) < 0.01 ? 'none' : 'inline-flex';
                    }
                };

                window.setMagaiesScreenZoomStep = function(stepInt, skipToast) {
                    var st = Math.max(-15, Math.min(10, parseInt(stepInt, 10) || 0));
                    try { localStorage.setItem('magaies_screen_zoom_step_v1', String(st)); } catch (_) {}
                    var scaleVal = Math.round((1 + (st * 0.02)) * 1000) / 1000;
                    window.applyGlobalSovereignMasterScale(scaleVal, false);
                    var badge = document.getElementById('cfg-screen-step-badge');
                    var rng = document.getElementById('cfg-screen-step-range');
                    if (rng && String(rng.value) !== String(st)) rng.value = String(st);
                    if (badge) badge.textContent = (st > 0 ? ('+' + st + ' تكبير') : (st < 0 ? (st + ' تصغير') : '0 (الوضع الطبيعي 100%)')) + ' — ' + Math.round(scaleVal * 100) + '%';
                    if (window.MagaieesDisplaySync && typeof window.MagaieesDisplaySync.scheduleCloudSave === 'function') {
                        window.MagaieesDisplaySync.scheduleCloudSave(!skipToast);
                    }
                    if (!skipToast && typeof window.showToast === 'function') window.showToast('🖥️ تم ضبط وحفظ مقاس الشاشة: ' + (st > 0 ? '+' + st : st) + ' (' + Math.round(scaleVal * 100) + '%)', 'success', 1800);
                };

                if (viewportBc) {
                    viewportBc.onmessage = function(ev) {
                        if (ev && ev.data && ev.data.type === 'SCALE_SYNC' && typeof ev.data.scale === 'number') {
                            window.applyGlobalSovereignMasterScale(ev.data.scale, true);
                        }
                    };
                }

                try {
                    if (!localStorage.getItem('magaies_ophthalmic_gold_v31_clean')) {
                        [MASTER_SCALE_KEY, c15Key, mdScaleKey, grnScaleKey, slFc1Key, GLOBAL_FONT_KEY, 'magaies_dim_global', 'magaies_telescopic_zoom_scale'].forEach(function(k) { localStorage.removeItem(k); });
                        Object.keys(localStorage).forEach(function(k) { if (k.indexOf('magaies_dim_page_') === 0 || /(_zoom_scale|_prop_zoom|_screen_scale|erp_zoom)/i.test(k)) localStorage.removeItem(k); });
                        localStorage.setItem('magaies_ophthalmic_gold_v31_clean', '1');
                        document.documentElement.style.zoom = '';
                        if (document.body) { document.body.style.zoom = ''; document.body.style.transform = ''; }
                        if ('caches' in window) caches.keys().then(function(ks) { ks.forEach(function(n) { caches.delete(n); }); });
                        if ('serviceWorker' in navigator) navigator.serviceWorker.getRegistrations().then(function(rs) { rs.forEach(function(r) { r.update(); }); });
                    }
                } catch (_) {}
                var savedZoomStep = 0;
                try { savedZoomStep = Math.max(-15, Math.min(10, parseInt(localStorage.getItem('magaies_screen_zoom_step_v1') || '0', 10) || 0)); } catch (_) {}
                window.applyGlobalSovereignMasterScale(Math.round((1 + (savedZoomStep * 0.02)) * 1000) / 1000, true);

                // Live Zoom Percentage HUD Indicator on Ctrl + Mouse Wheel / Ctrl + +/-/0 across all screens
                (function initLiveZoomHudBadge() {
                    if (window.__magaiesLiveZoomHudBound) return;
                    window.__magaiesLiveZoomHudBound = true;
                    var hudTimer = null, baseDpr = window.devicePixelRatio || 1;
                    try { var sDpr = parseFloat(sessionStorage.getItem('magaies_base_dpr') || '0'); if (sDpr > 0) baseDpr = sDpr; else sessionStorage.setItem('magaies_base_dpr', String(baseDpr)); } catch (_) {}
                    function calcZoomPct() {
                        var z = 100;
                        try {
                            if (window.outerWidth && window.innerWidth && window.innerWidth > 100) {
                                var r = Math.round((window.outerWidth / window.innerWidth) * 100);
                                if (r >= 25 && r <= 500) z = r;
                            } else if (window.devicePixelRatio && baseDpr > 0) {
                                z = Math.round((window.devicePixelRatio / baseDpr) * 100);
                            }
                        } catch (_) {}
                        return z;
                    }
                    function showZoomHud(pct) {
                        var el = document.getElementById('magaies-live-zoom-hud');
                        if (!el) {
                            el = document.createElement('div');
                            el.id = 'magaies-live-zoom-hud';
                            el.style.cssText = 'position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:2147483647;background:rgba(15,23,42,0.94);color:#fde047;border:2px solid #38bdf8;border-radius:999px;padding:7px 20px;font-family:Cairo,Tajawal,sans-serif;font-size:1.05rem;font-weight:900;box-shadow:0 12px 32px rgba(0,0,0,0.65);pointer-events:none;transition:opacity 0.22s ease;direction:rtl;display:flex;align-items:center;gap:8px;';
                            (document.body || document.documentElement).appendChild(el);
                        }
                        el.innerHTML = '<span>🔍</span><span>نسبة التكبير:</span><strong style="color:#ffffff;font-family:Inter,monospace;direction:ltr;">' + pct + '%</strong>';
                        el.style.opacity = '1';
                        clearTimeout(hudTimer);
                        hudTimer = setTimeout(function() { if (el) el.style.opacity = '0'; }, 1500);
                    }
                    var lastShownPct = calcZoomPct();
                    window.addEventListener('wheel', function(e) {
                        if (e.ctrlKey) {
                            setTimeout(function() { var p = calcZoomPct(); lastShownPct = p; showZoomHud(p); }, 45);
                            return;
                        }
                        var ae = document.activeElement;
                        if (ae && ae.tagName === 'INPUT' && ae.type === 'number') {
                            try { ae.blur(); } catch (_) {}
                        }
                    }, { passive: true });
                    window.addEventListener('keydown', function(e) {
                        if (e.ctrlKey && (e.key === '+' || e.key === '=' || e.key === '-' || e.key === '_' || e.key === '0')) {
                            setTimeout(function() { var p = calcZoomPct(); lastShownPct = p; showZoomHud(p); }, 55);
                        }
                    }, { passive: true });
                    window.addEventListener('resize', function() {
                        var p = calcZoomPct();
                        if (Math.abs(p - lastShownPct) >= 2) { lastShownPct = p; showZoomHud(p); }
                    }, { passive: true });
                })();

                if (!window.ElsajanaUniversalUI2027 && !document.querySelector('script[src*="elsajana-universal-ui-2027.js"]')) {
                    var _ergoScr = document.createElement('script');
                    _ergoScr.defer = true;
                    _ergoScr.src = (__mgBoot.universalUiSrc || 'js/elsajana-universal-ui-2027.js?v=2027');
                    (document.head || document.documentElement).appendChild(_ergoScr);
                }
            } catch (e) {}
        }
        if (/account-statement\.php/i.test(window.location.pathname)) {
            runRebuild();
        } else if (needsSync && /general-ledger|preview-ledger|mainbalances-report/i.test(window.location.pathname)) {
            if (typeof window.requestIdleCallback === 'function') {
                window.requestIdleCallback(runRebuild, { timeout: 600 });
            } else {
                setTimeout(runRebuild, 120);
            }
        }
                if (!window.__magaiesUniversalPermGuard) {
            window.__magaiesUniversalPermGuard = true;
            try {
                var _curPg = (window.location.pathname.split('/').pop() || '').trim();
                if (_curPg && _curPg !== 'login.php' && _curPg !== 'index.php' && _curPg !== 'magaiees_unified_dashboard.php' && window.MagaieesPermissions && typeof window.MagaieesPermissions.getCurrentUser === 'function') {
                    var _uPerm = window.MagaieesPermissions.getCurrentUser();
                    if (_uPerm && typeof window.MagaieesPermissions.canUserAccessScreen === 'function' && !window.MagaieesPermissions.canUserAccessScreen(_curPg, _uPerm)) {
                        alert('⛔ عفواً، ليس لديك صلاحية معتمدة للدخول إلى هذه الشاشة أو التقرير (' + _curPg + ').');
                        window.location.replace('magaiees_unified_dashboard.php');
                        return;
                    }
                    if (_uPerm && typeof window.MagaieesPermissions.enforceScreenSecurity === 'function') {
                        window.MagaieesPermissions.enforceScreenSecurity(_uPerm);
                    }
                }
            } catch (_ep) {}
        }
        // Global Magaiees Bourse Ticker across all screens — Instant Open/Close (فتح ⇄ قفل) + 3 Independent Layers + Ads
        window.renderGlobalScreensBrokerBar = function(forceRefresh) {
            var existing = document.getElementById('global-screens-broker-ticker');
            if (existing) existing.remove();
            var oldReopen = document.getElementById('global-screens-broker-reopen');
            if (oldReopen) oldReopen.remove();
            if (document.getElementById('market-broker-ticker-wrap')) return;
            var mountReopenBtn = function() {
                if (document.getElementById('global-screens-broker-reopen')) return;
                var rb = document.createElement('button');
                rb.id = 'global-screens-broker-reopen';
                rb.type = 'button';
                rb.title = 'إعادة فتح شريط بورصة السيطرة';
                rb.style.cssText = 'position:fixed;bottom:10px;left:14px;z-index:9991;padding:6px 13px;border-radius:999px;background:linear-gradient(135deg,#0c4a6e,#0284c7);border:1.8px solid #fde047;color:#fde047;font-weight:900;font-size:12px;cursor:pointer;box-shadow:0 4px 16px rgba(0,0,0,0.45);display:inline-flex;align-items:center;gap:6px;';
                rb.innerHTML = '🏛️ فتح البورصة';
                rb.onclick = function() { window.toggleMagaieesBourseGlobal(true); };
                document.body.appendChild(rb);
            };
            if (localStorage.getItem('magaiees_hide_broker_ticker') === '1') { mountReopenBtn(); return; }
            var renderItems = function(res) {
                var forceOpen = localStorage.getItem('magaiees_bourse_force_open') === '1';
                var bMode = forceOpen ? 'both' : ((res && res.bourse_mode) || localStorage.getItem('magaiees_bourse_display_mode') || 'both');
                var showLoc = forceOpen ? true : ((res && typeof res.show_local_bourse === 'boolean') ? res.show_local_bourse : (bMode === 'both' || bMode === 'external'));
                var showInt = forceOpen ? true : ((res && typeof res.show_internal_bourse === 'boolean') ? res.show_internal_bourse : (bMode === 'both' || bMode === 'internal'));
                var showGlb = forceOpen ? true : ((res && typeof res.show_global_bourse === 'boolean') ? res.show_global_bourse : (bMode !== 'off'));
                if (bMode === 'off' || (!showLoc && !showInt && !showGlb)) {
                    localStorage.setItem('magaiees_hide_broker_ticker', '1');
                    mountReopenBtn();
                    return;
                }
                var intClr = (res && res.internal_color) || localStorage.getItem('magaiees_bourse_internal_color') || '#38bdf8';
                var extArr = showLoc && res && Array.isArray(res.items) ? res.items : [];
                var intArr = showInt && res && Array.isArray(res.internal_items) ? res.internal_items : [];
                var glbArr = showGlb && res && Array.isArray(res.global_benchmarks) ? res.global_benchmarks : [];
                var adsArr = res && Array.isArray(res.sponsored_ads) ? res.sponsored_ads.map(function(a){ return Object.assign({ scope: 'ad', type: 'ad' }, a); }) : [];
                var combined = adsArr.slice();
                var maxL = Math.max(extArr.length, intArr.length, glbArr.length);
                for (var ci = 0; ci < maxL; ci++) {
                    if (intArr[ci]) combined.push(Object.assign({ scope: 'internal' }, intArr[ci]));
                    if (glbArr[ci]) combined.push(Object.assign({ scope: 'global', type: 'global' }, glbArr[ci]));
                    if (extArr[ci]) combined.push(extArr[ci]);
                }
                var listArr = combined.length ? combined : [{ type: showInt && !showLoc ? 'internal' : 'offer', scope: showInt && !showLoc ? 'internal' : 'external', text: showInt && !showLoc ? 'البورصة الداخلية جاهزة — أرسل تنويهات وتعليمات المنشأة من واتساب الداخلية أو لوحة التحكم' : 'أرسل عرضك أو طلبك عبر واتساب البورصة لينشر هنا تلقائياً', ts: Math.floor(Date.now() / 1000) }];
                var dock = localStorage.getItem('magaiees_broker_dock_mode') === 'bottom' ? 'bottom' : 'top';
                var bar = document.createElement('div');
                bar.id = 'global-screens-broker-ticker';
                bar.style.cssText = dock === 'bottom'
                    ? 'position:fixed;bottom:2px;left:10px;right:calc(var(--sb-collapsed, 62px) + 10px);z-index:9990;box-sizing:border-box;background:var(--mg-brk-o-bg,linear-gradient(90deg,#021c16 0%,#053d2e 50%,#021c16 100%));border:1.6px solid var(--mg-brk-o-bdr,#fbbf24);border-radius:8px;padding:3px 8px;display:flex;align-items:center;justify-content:space-between;gap:6px;direction:rtl;color:var(--mg-brk-o-txt1,#fde68a);font-family:\'Readex Pro\',\'IBM Plex Sans Arabic\',sans-serif;font-size:12.5px;font-weight:800;letter-spacing:0;word-spacing:0.14em;font-variant-numeric:tabular-nums;-webkit-font-smoothing:antialiased;line-height:1.15;box-shadow:0 2px 8px rgba(0,0,0,0.28);overflow:hidden;'
                    : 'margin:1px 76px 4px 14px;width:auto;max-width:calc(100% - 90px);box-sizing:border-box;background:var(--mg-brk-o-bg,linear-gradient(90deg,#021c16 0%,#053d2e 50%,#021c16 100%));border:1.6px solid var(--mg-brk-o-bdr,#fbbf24);border-radius:8px;padding:3px 8px;display:flex;align-items:center;justify-content:space-between;gap:6px;direction:rtl;color:var(--mg-brk-o-txt1,#fde68a);font-family:\'Readex Pro\',\'IBM Plex Sans Arabic\',sans-serif;font-size:12.5px;font-weight:800;letter-spacing:0;word-spacing:0.14em;font-variant-numeric:tabular-nums;-webkit-font-smoothing:antialiased;line-height:1.15;box-shadow:0 2px 8px rgba(0,0,0,0.24);overflow:hidden;';
                var sliceArr = listArr.slice(0, 14);
                if (sliceArr.length % 2 !== 0 && sliceArr.length > 0) sliceArr = sliceArr.concat(sliceArr);
                var isDomMobG = document.documentElement.classList.contains('mg-dom-enabled');
                var domCfgG = (isDomMobG && window.MgSovereignDeviceBridge && typeof window.MgSovereignDeviceBridge.resolveMobileVisualConfig === 'function')
                    ? window.MgSovereignDeviceBridge.resolveMobileVisualConfig(true)
                    : null;
                var txt = sliceArr.map(function(it, idx){
                    var isAd = (it.scope === 'ad' || it.type === 'ad');
                    var isInt = !isAd && (it.scope === 'internal' || it.type === 'internal');
                    var isGlb = !isAd && (it.scope === 'global' || it.type === 'global');
                    var isOrd = !isAd && !isInt && !isGlb && it.type === 'order';
                    var gCls = (idx % 2 === 0) ? 'brk-g-txt-0' : 'brk-g-txt-1';
                    var ageM = (!isGlb && !isAd && it.ts && Number(it.ts) > 1000000000) ? Math.max(0, (Date.now() - Number(it.ts) * 1000) / 60000) : 999;
                    var nBadgeStyle = ageM <= 90
                        ? 'background:#b91c1c!important;border:1px solid rgba(255,255,255,0.5)!important;'
                        : (ageM <= 180 ? 'background:#c2410c!important;border:1px solid rgba(255,255,255,0.5)!important;' : 'background:#15803d!important;border:1px solid rgba(255,255,255,0.5)!important;');
                    var nBadge = ageM <= 270 ? '<span style="' + nBadgeStyle + 'color:#fff!important;-webkit-text-fill-color:#fff!important;padding:0 6px;border-radius:999px;font-size:11px;font-weight:900;line-height:1.05;margin-left:5px;display:inline-flex;align-items:center;">جديد</span>' : '';
                    var lbl = isAd
                        ? (it.kind === 'news' ? '📺 خبر: ' : '📢 إعلان: ')
                        : (isInt ? '🏢 داخلي: ' : (isGlb ? '🌍 عالمي: ' : (isOrd ? '🔴 طلب: ' : '🟢 عرض: ')));
                    var safeTxt = String(it.text || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                    if (isDomMobG) {
                        var mFont = (domCfgG && domCfgG.fontStack) ? domCfgG.fontStack : "'Cairo','Tajawal',sans-serif";
                        var mPx = (16 * (((domCfgG && domCfgG.scalePct) || 100) / 100)).toFixed(1);
                        return '<span class="' + gCls + '" style="display:inline-flex;align-items:center;gap:5px;height:26px;padding:0 10px;border-radius:999px;background:var(--mg-brk-pill-bg,rgba(2,6,23,0.32));border:1.2px solid var(--mg-brk-pill-bdr,rgba(254,240,138,0.48));font-family:' + mFont + '!important;font-size:' + mPx + 'px!important;font-weight:900!important;word-spacing:normal!important;">' + nBadge + lbl + safeTxt + '</span>';
                    }
                    return '<span class="' + gCls + '">' + nBadge + lbl + safeTxt + '</span>';
                }).join(isDomMobG ? ' ' : ' <span class="brk-sep" style="color:var(--mg-brk-sep,rgba(251,191,36,0.55));">❖</span> ');
                if (!document.getElementById('mkt-global-marquee-kf')) {
                    var stKf = document.createElement('style'); stKf.id = 'mkt-global-marquee-kf';
                    stKf.textContent = '@keyframes mktGlobalMarquee{0%{transform:translate3d(0,0,0)}100%{transform:translate3d(50%,0,0)}}#global-screens-broker-ticker-track{display:inline-flex!important;width:max-content!important;gap:22px!important;white-space:nowrap!important;animation:mktGlobalMarquee var(--mkt-dur, 120s) linear infinite!important;}#global-screens-broker-ticker:hover #global-screens-broker-ticker-track,#global-screens-broker-ticker.is-paused #global-screens-broker-ticker-track{animation-play-state:paused!important;}';
                    document.head.appendChild(stKf);
                }
                window.applyGlobalBrokerTickerSpeed = function(pxPerSec) {
                    var spd = Number(pxPerSec || localStorage.getItem('magaiees_broker_speed_px') || 48);
                    if (!isFinite(spd) || spd < 15) spd = 15;
                    if (spd > 180) spd = 180;
                    localStorage.setItem('magaiees_broker_speed_px', String(Math.round(spd)));
                    var tr = document.getElementById('global-screens-broker-ticker-track');
                    if (tr) {
                        var halfW = Math.max(800, Math.round((tr.scrollWidth || 3000) / 2));
                        var dur = Math.max(20, Math.round(halfW / spd));
                        tr.style.setProperty('--mkt-dur', dur + 's');
                    }
                    var lblSpd = document.getElementById('global-broker-spd-lbl');
                    if (lblSpd) lblSpd.textContent = Math.round(spd);
                };
                var curSpd = Math.round(Number(localStorage.getItem('magaiees_broker_speed_px') || 48));
                bar.innerHTML = '<a href="bourse-control.php" style="color:#fde047;flex-shrink:0;text-decoration:none;" title="فتح لوحة تحكم ودستور البورصة">🏛️ بورصة السيطرة:</a><div style="overflow:hidden;white-space:nowrap;flex:1;direction:rtl;"><div id="global-screens-broker-ticker-track"><span>' + txt + '</span>' + (isDomMobG ? '' : '<span style="color:#fb923c;">❖</span>') + '<span>' + txt + '</span></div></div>'
                    + '<div style="display:flex;gap:3px;flex-shrink:0;align-items:center;">'
                    + '<button type="button" onclick="window.applyGlobalBrokerTickerSpeed(Math.max(18,(Number(localStorage.getItem(\'magaiees_broker_speed_px\')||48)-12)))" style="padding:1px 6px;border-radius:5px;background:#0f172a;color:#34d399;border:1px solid #10b981;font-size:10.5px;font-weight:900;cursor:pointer;" title="تبطيء سرعة الشريط">🐢−</button>'
                    + '<span id="global-broker-spd-lbl" style="font-size:10px;color:#cbd5e1;min-width:20px;text-align:center;" title="السرعة (بكسل/ثانية)">' + curSpd + '</span>'
                    + '<button type="button" onclick="window.applyGlobalBrokerTickerSpeed(Math.min(160,(Number(localStorage.getItem(\'magaiees_broker_speed_px\')||48)+12)))" style="padding:1px 6px;border-radius:5px;background:#0f172a;color:#38bdf8;border:1px solid #0284c7;font-size:10.5px;font-weight:900;cursor:pointer;" title="تسريع الشريط">🐇+</button>'
                    + '<button type="button" onclick="var b=document.getElementById(\'global-screens-broker-ticker\');if(b){b.classList.toggle(\'is-paused\');this.textContent=b.classList.contains(\'is-paused\')?\'▶️\':\'⏸️\';}" style="padding:1px 5px;border-radius:5px;background:#1e293b;color:#fde047;border:1px solid #64748b;font-size:10.5px;font-weight:900;cursor:pointer;" title="إيقاف مؤقت / تشغيل">⏸️</button>'
                    + '<a href="bourse-control.php" style="padding:1px 6px;border-radius:5px;background:#0369a1;color:#fff;border:1px solid #38bdf8;font-size:10.5px;font-weight:900;text-decoration:none;" title="إعدادات البورصة العامة والداخلية والدستور">⚙️ تحكم</a>'
                    + '<button type="button" onclick="var d=localStorage.getItem(\'magaiees_broker_dock_mode\')===\'bottom\'?\'top\':\'bottom\';localStorage.setItem(\'magaiees_broker_dock_mode\',d);window.renderGlobalScreensBrokerBar(false);" style="padding:1px 6px;border-radius:5px;background:#1e293b;color:#fde047;border:1px solid #f59e0b;font-size:10.5px;font-weight:900;cursor:pointer;" title="تبديل الموقع أعلى/أسفل">📍</button>'
                    + '<button type="button" onclick="window.toggleMagaieesBourseGlobal(false);" style="padding:1px 6px;border-radius:5px;background:#881337;color:#fecdd3;border:1px solid #f43f5e;font-size:10.5px;font-weight:900;cursor:pointer;" title="إغلاق مؤقت لشريط البورصة">🙈</button>'
                    + '</div>';
                var hdr = document.querySelector('.unified-header');
                if (dock === 'top' && hdr && hdr.parentNode) hdr.parentNode.insertBefore(bar, hdr.nextSibling);
                else document.body.appendChild(bar);
                if (isDomMobG && window.MgSovereignDeviceBridge && typeof window.MgSovereignDeviceBridge.applyMobileBourseDnaToTracks === 'function') {
                    window.MgSovereignDeviceBridge.applyMobileBourseDnaToTracks();
                }
                requestAnimationFrame(function(){ window.applyGlobalBrokerTickerSpeed(curSpd); });
            };
            try {
                var cRaw = !forceRefresh && sessionStorage.getItem('magaies_broker_ticker_cache_v1');
                if (cRaw) {
                    var cObj = JSON.parse(cRaw);
                    if (cObj && cObj.ts && (Date.now() - cObj.ts) < 60000 && cObj.res) { renderItems(cObj.res); return; }
                }
            } catch(_) {}
            var __runBrokerFetch = function() {
                fetch('api/market_broker_ticker.php?action=list&_t=' + Date.now(), { cache: 'no-store', priority: 'low' }).then(function(r){ return r.json(); }).then(function(res){
                    try { sessionStorage.setItem('magaies_broker_ticker_cache_v1', JSON.stringify({ ts: Date.now(), res: res })); } catch(_) {}
                    renderItems(res);
                }).catch(function(){});
            };
            if (forceRefresh) { __runBrokerFetch(); }
            else if (typeof window.requestIdleCallback === 'function') { window.requestIdleCallback(__runBrokerFetch, { timeout: 1400 }); }
            else { setTimeout(__runBrokerFetch, 850); }
        };
        window.toggleMagaieesBourseGlobal = function(forceOpen) {
            if (typeof forceOpen !== 'boolean' && typeof window.openMagaieesBourseQuickMenu === 'function') { window.openMagaieesBourseQuickMenu(); return true; }
            var dashWrap = document.getElementById('market-broker-ticker-wrap');
            if (dashWrap) { if (typeof window.setMagaieesBourseStripChoice === 'function') window.setMagaieesBourseStripChoice(forceOpen ? 'both' : 'none'); return !!forceOpen; }
            var gBar = document.getElementById('global-screens-broker-ticker');
            var shouldOpen = (typeof forceOpen === 'boolean') ? forceOpen : !gBar;
            sessionStorage.removeItem('magaies_broker_ticker_cache_v1');
            if (!shouldOpen) {
                localStorage.setItem('magaiees_hide_broker_ticker', '1');
                if (gBar) gBar.remove();
                window.renderGlobalScreensBrokerBar(false);
            } else {
                localStorage.setItem('magaiees_hide_broker_ticker', '0');
                localStorage.setItem('magaiees_broker_all_screens', '1');
                if (localStorage.getItem('magaiees_bourse_display_mode') === 'off') {
                    localStorage.setItem('magaiees_bourse_display_mode', 'both');
                    fetch('api/market_broker_ticker.php?action=save_internal_cfg', {
                        method: 'POST', headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ display_mode: 'both', show_global_bourse: true, show_local_bourse: true, show_internal_bourse: true })
                    }).finally(function(){ window.renderGlobalScreensBrokerBar(true); });
                } else {
                    window.renderGlobalScreensBrokerBar(true);
                }
            }
        };
        if (!document.getElementById('market-broker-ticker-wrap') && localStorage.getItem('magaiees_broker_all_screens') !== '0') {
            window.renderGlobalScreensBrokerBar();
        }
    });
})();
        // Legacy SW full-cache wipe removed to keep instant offline/desktop cache warm
        (function(){
            const resyncAllMainScreens = () => {
                try {
                    if (typeof window.applyGridSettings === 'function') window.applyGridSettings();
                    if (typeof window.autoFitGridCells === 'function') window.autoFitGridCells();
                    if (typeof window.recalcAll === 'function') window.recalcAll();
                    if (typeof window.formatGrandTotalsDualSdgUsd === 'function') window.formatGrandTotalsDualSdgUsd();
                    if (typeof window.alignGrandTotalUnderTotalColumn === 'function') window.alignGrandTotalUnderTotalColumn();
                    if (typeof window.syncTotalsVisibility === 'function') window.syncTotalsVisibility();
                } catch(_) {}
            };
            window.addEventListener('pageshow', (e) => {
                if (e && e.persisted) {
                    if (typeof window.loadData === 'function') { try { window.loadData(); } catch(_) {} }
                    if (typeof window.refreshBalances === 'function') { try { window.refreshBalances(); } catch(_) {} }
                }
                setTimeout(resyncAllMainScreens, 50);
            });
            window.addEventListener('load', () => setTimeout(resyncAllMainScreens, 100));
        })();

// ═══════════════════════════════════════════════════════════════════════════
// ⚡ ZERO-LAG SCREEN NAVIGATION ACCELERATOR (Hover/Touch Prefetch + Progress Bar)
// ═══════════════════════════════════════════════════════════════════════════
(function initMagaiesTurboNavigation() {
    if (window.__MAGAIES_TURBO_NAV_INIT) return;
    window.__MAGAIES_TURBO_NAV_INIT = true;

    var prefetchedAt = Object.create(null);
    var inFlight = 0;
    var hoverTimer = null;
    var PREFETCH_TTL_MS = 20000;
    var BLOCKED_RE = /(?:login\.php|logout|saas-admin\.php|deploy_webhook|auto_ssl|api\/|api_index|delete=|remove=|wipe=|reset=|action=(?:delete|save|post|export|print))/i;

    function isSaveDataOr2G() {
        try {
            var c = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
            if (!c) return false;
            return !!(c.saveData || /(?:^|slow-)2g/i.test(String(c.effectiveType || '')));
        } catch (_) { return false; }
    }

    function resolveEligibleUrl(el) {
        if (!el) return null;
        var a = el.closest ? el.closest('a[href], [data-href]') : null;
        if (!a) return null;
        if (a.target === '_blank' || a.hasAttribute('download')) return null;
        var rawHref = a.getAttribute('href') || a.getAttribute('data-href') || '';
        if (!rawHref || rawHref === '#' || rawHref.indexOf('javascript:') === 0 || rawHref.indexOf('mailto:') === 0 || rawHref.indexOf('tel:') === 0) return null;
        if (BLOCKED_RE.test(rawHref)) return null;
        try {
            var u = new URL(rawHref, window.location.href);
            if (u.origin !== window.location.origin) return null;
            if (!/\.php$/i.test(u.pathname)) return null;
            if (u.pathname === window.location.pathname && u.search === window.location.search) return null;
            if (BLOCKED_RE.test(u.pathname + u.search)) return null;
            return u.href;
        } catch (_) { return null; }
    }

    function warmPrefetchUrl(href) {
        if (!href || isSaveDataOr2G()) return;
        if (navigator.onLine === false) return;
        var now = Date.now();
        if (prefetchedAt[href] && (now - prefetchedAt[href]) < PREFETCH_TTL_MS) return;
        if (inFlight >= 2) return;
        prefetchedAt[href] = now;
        inFlight++;
        try {
            fetch(href, {
                method: 'GET',
                credentials: 'same-origin',
                priority: 'low',
                headers: { 'X-Magaies-Prefetch': '1', 'Accept': 'text/html' }
            }).catch(function(){ delete prefetchedAt[href]; }).finally(function(){ inFlight = Math.max(0, inFlight - 1); });
        } catch (_) {
            inFlight = Math.max(0, inFlight - 1);
        }
    }

    function showNavProgressBar() {
        try {
            var bar = document.getElementById('mg-nav-progress-bar');
            if (!bar && document.body) {
                bar = document.createElement('div');
                bar.id = 'mg-nav-progress-bar';
                document.body.appendChild(bar);
            }
            if (bar) {
                bar.classList.remove('is-done');
                void bar.offsetWidth;
                bar.classList.add('is-active');
                clearTimeout(bar._t);
                bar._t = setTimeout(function() { bar.classList.remove('is-active'); }, 9000);
            }
        } catch (_) {}
    }

    // Hover debounce (55ms) warms the screen in SW cache while pointer moves to click
    document.addEventListener('pointerenter', function(e) {
        var href = resolveEligibleUrl(e.target);
        if (!href) return;
        clearTimeout(hoverTimer);
        hoverTimer = setTimeout(function() { warmPrefetchUrl(href); }, 55);
    }, true);

    document.addEventListener('pointerleave', function(e) {
        if (hoverTimer && e.target && e.target.closest && e.target.closest('a[href], [data-href]')) {
            clearTimeout(hoverTimer);
            hoverTimer = null;
        }
    }, true);

    // Pointerdown / Touchstart starts warming ~100ms BEFORE click completes
    document.addEventListener('pointerdown', function(e) {
        if (e.button && e.button !== 0) return;
        var href = resolveEligibleUrl(e.target);
        if (href) warmPrefetchUrl(href);
    }, { capture: true, passive: true });

    // Instant tactile top progress bar on actual navigation click
    document.addEventListener('click', function(e) {
        if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (e.button && e.button !== 0)) return;
        var href = resolveEligibleUrl(e.target);
        if (href) showNavProgressBar();
    }, false);

    window.addEventListener('pageshow', function() {
        var bar = document.getElementById('mg-nav-progress-bar');
        if (bar) { bar.classList.remove('is-active'); bar.classList.add('is-done'); }
    });

    window.__magaiesClearPrefetchCache = function() {
        prefetchedAt = Object.create(null);
        try { if ('caches' in window) caches.delete('saytara-prefetch-warm-v1'); } catch (_) {}
    };
})();

/* 100% Authentic Qur'an & Sahih Sunnah Athkar Suite (أذكار الصباح • المساء • السوق • الكرب • قضاء الدين) */
(function () {
    var SAHIH_ATHKAR = {
        quran: { title: '📖 الآيات القرآنية المباركة (الوضع الأساسي)', items: [
            { txt: '﴿ اللَّهُ لَا إِلَٰهَ إِلَّا هُوَ الْحَيُّ الْقَيُّومُ ۚ لَا تَأْخُذُهُ سِنَةٌ وَلَا نَوْمٌ ۚ لَهُ مَا فِي السَّمَاوَاتِ وَمَا فِي الْأَرْضِ ۗ مَنْ ذَا الَّذِي يَشْفَعُ عِنْدَهُ إِلَّا بِإِذْنِهِ ۚ يَعْلَمُ مَا بَيْنَ أَيْدِيهِمْ وَمَا خَلْفَهُمْ وَلَا يُحِيطُونَ بِشَيْءٍ مِنْ عِلْمِهِ إِلَّا بِمَا شَاءَ ۚ وَسِعَ كُرْسِيُّهُ السَّمَاوَاتِ وَالْأَرْضَ وَلَا يَئُودُهُ حِفْظُهُمَا وَهُوَ الْعَلِيُّ الْعَظِيمُ ﴾', src: 'آية الكرسي — البقرة: 255' },
            { txt: '﴿ وَمَنْ يَتَّقِ اللَّهَ يَجْعَلْ لَهُ مَخْرَجاً • وَيَرْزُقْهُ مِنْ حَيْثُ لَا يَحْتَسِبُ وَمَنْ يَتَوَكَّلْ عَلَى اللَّهِ فَهُوَ حَسْبُهُ ﴾', src: 'سورة الطلاق: 2-3' },
            { txt: '﴿ إِنَّ اللَّهَ وَمَلَائِكَتَهُ يُصَلُّونَ عَلَى النَّبِيِّ ۚ يَا أَيُّهَا الَّذِينَ آمَنُوا صَلُّوا عَلَيْهِ وَسَلِّمُوا تَسْلِيماً ﴾', src: 'سورة الأحزاب: 56' },
            { txt: '﴿ رَبَّنَا آتِنَا فِي الدُّنْيَا حَسَنَةً وَفِي الْآخِرَةِ حَسَنَةً وَقِنَا عَذَابَ النَّارِ ﴾ • ﴿ لَئِنْ شَكَرْتُمْ لَأَزِيدَنَّكُمْ ﴾', src: 'البقرة: 201 | إبراهيم: 7' }
        ]},
        morning: { title: '🌅 أذكار الصباح الصحيحة', items: [
            { txt: '«أَصْبَحْنَا وَأَصْبَحَ الْمُلْكُ لِلَّهِ وَالْحَمْدُ لِلَّهِ، لَا إِلَهَ إِلَّا اللَّهُ وَحْدَهُ لَا شَرِيكَ لَهُ، لَهُ الْمُلْكُ وَلَهُ الْحَمْدُ وَهُوَ عَلَى كُلِّ شَيْءٍ قَدِيرٌ»', src: 'رواه مسلم (2723)' },
            { txt: 'سيد الاستغفار: «اللَّهُمَّ أَنْتَ رَبِّي لَا إِلَهَ إِلَّا أَنْتَ، خَلَقْتَنِي وَأَنَا عَبْدُكَ، وَأَنَا عَلَى عَهْدِكَ وَوَعْدِكَ مَا اسْتَطَعْتُ، أَعُوذُ بِكَ مِنْ شَرِّ مَا صَنَعْتُ، أَبُوءُ لَكَ بِنِعْمَتِكَ عَلَيَّ وَأَبُوءُ بِذَنْبِي فَاغْفِرْ لِي فَإِنَّهُ لَا يَغْفِرُ الذُّنُوبَ إِلَّا أَنْتَ»', src: 'صحيح البخاري (6306)' },
            { txt: '«بِسْمِ اللَّهِ الَّذِي لَا يَضُرُّ مَعَ اسْمِهِ شَيْءٌ فِي الْأَرْضِ وَلَا فِي السَّمَاءِ وَهُوَ السَّمِيعُ الْعَلِيمُ» (ثلاثاً)', src: 'صححه الترمذي (3388) وأبو داود' },
            { txt: '«اللَّهُمَّ بِكَ أَصْبَحْنَا، وَبِكَ أَمْسَيْنَا، وَبِكَ نَحْيَا، وَبِكَ نَمُوتُ وَإِلَيْكَ النُّشُورُ»', src: 'صححه الترمذي (3391)' }
        ]},
        evening: { title: '🌇 أذكار المساء الصحيحة', items: [
            { txt: '«أَمْسَيْنَا وَأَمْسَى الْمُلْكُ لِلَّهِ وَالْحَمْدُ لِلَّهِ، لَا إِلَهَ إِلَّا اللَّهُ وَحْدَهُ لَا شَرِيكَ لَهُ، لَهُ الْمُلْكُ وَلَهُ الْحَمْدُ وَهُوَ عَلَى كُلِّ شَيْءٍ قَدِيرٌ»', src: 'رواه مسلم (2723)' },
            { txt: '«أَعُوذُ بِكَلِمَاتِ اللَّهِ التَّامَّاتِ مِنْ شَرِّ مَا خَلَقَ» (ثلاثاً)', src: 'رواه مسلم (2709)' },
            { txt: '«اللَّهُمَّ بِكَ أَمْسَيْنَا، وَبِكَ أَصْبَحْنَا، وَبِكَ نَحْيَا، وَبِكَ نَمُوتُ وَإِلَيْكَ الْمَصِيرُ»', src: 'صححه الترمذي (3391)' },
            { txt: '«سُبْحَانَ اللَّهِ وَبِحَمْدِهِ» (مائة مرة) • «اللَّهُمَّ صَلِّ وَسَلِّمْ عَلَى نَبِيِّنَا مُحَمَّدٍ»', src: 'متفق عليه (البخاري 6405 ومسلم 2691)' }
        ]},
        market: { title: '🏪 دعاء دخول السوق والتجارة', items: [
            { txt: '«لَا إِلَهَ إِلَّا اللَّهُ وَحْدَهُ لَا شَرِيكَ لَهُ، لَهُ الْمُلْكُ وَلَهُ الْحَمْدُ، يُحْيِي وَيُمِيتُ وَهُوَ حَيٌّ لَا يَمُوتُ، بِيَدِهِ الْخَيْرُ وَهُوَ عَلَى كُلِّ شَيْءٍ قَدِيرٌ»', src: 'سنن الترمذي (3428) وابن ماجه وحسنه الألباني' },
            { txt: '«اللَّهُمَّ إِنِّي أَسْأَلُكَ عِلْماً نَافِعاً، وَرِزْقاً طَيِّباً، وَعَمَلاً مُتَقَبَّلاً»', src: 'سنن ابن ماجه (925) وصححه الألباني' }
        ]},
        distress: { title: '🤲 دعاء الكرب وتفريج الشدائد وتيسير الأمور', items: [
            { txt: '«لَا إِلَهَ إِلَّا اللَّهُ الْعَظِيمُ الْحَلِيمُ، لَا إِلَهَ إِلَّا اللَّهُ رَبُّ الْعَرْشِ الْعَظِيمِ، لَا إِلَهَ إِلَّا اللَّهُ رَبُّ السَّمَاوَاتِ وَرَبُّ الْأَرْضِ وَرَبُّ الْعَرْشِ الْكَرِيمِ»', src: 'متفق عليه (البخاري 6346 ومسلم 2730)' },
            { txt: '«لَا إِلَهَ إِلَّا أَنْتَ سُبْحَانَكَ إِنِّي كُنْتُ مِنَ الظَّالِمِينَ»', src: 'سورة الأنبياء: 87 | صححه الترمذي (3505)' },
            { txt: '«يَا حَيُّ يَا قَيُّومُ بِرَحْمَتِكَ أَسْتَغِيثُ، أَصْلِحْ لِي شَأْنِي كُلَّهُ وَلَا تَكِلْنِي إِلَى نَفْسِي طَرْفَةَ عَيْنٍ»', src: 'صححه الألباني في صحيح الجامع (5820)' },
            { txt: '«اللَّهُمَّ لَا سَهْلَ إِلَّا مَا جَعَلْتَهُ سَهْلاً، وَأَنْتَ تَجْعَلُ الْحَزْنَ إِذَا شِئْتَ سَهْلاً»', src: 'صحيح ابن حبان (974) وصححه الألباني' }
        ]},
        debt: { title: '💳 دعاء قضاء الدَّين والغنى عن الناس', items: [
            { txt: '«اللَّهُمَّ اكْفِنِي بِحَلَالِكَ عَنْ حَرَامِكَ، وَأَغْنِنِي بِفَضْلِكَ عَمَّنْ سِوَاكَ»', src: 'سنن الترمذي (3563) وحسنه' },
            { txt: '«اللَّهُمَّ إِنِّي أَعُوذُ بِكَ مِنَ الْهَمِّ وَالْحَزَنِ، وَالْعَجْزِ وَالْكَسَلِ، وَالْبُخْلِ وَالْجُبْنِ، وَضَلَعِ الدَّيْنِ وَغَلَبَةِ الرِّجَالِ»', src: 'صحيح البخاري (6369)' },
            { txt: '«اللَّهُمَّ رَبَّ السَّمَاوَاتِ وَرَبَّ الْأَرْضِ وَرَبَّ الْعَرْشِ الْعَظِيمِ، رَبَّنَا وَرَبَّ كُلِّ شَيْءٍ... اقْضِ عَنَّا الدَّيْنَ وَأَغْنِنَا مِنَ الْفَقْرِ»', src: 'صحيح مسلم (2713)' }
        ]}
    };

    var _athkarReturnTimer = null;
    function getSavedAthkarSpeedPx() {
        var raw = localStorage.getItem('magaies_athkar_speed_px');
        if (!raw) {
            var m = document.cookie.match(/(?:^|;\s*)magaies_athkar_speed_px=(\d+)/);
            if (m) raw = m[1];
        }
        var v = parseInt(raw || '26', 10);
        return (isFinite(v) && v >= 6 && v <= 180) ? v : 26;
    }
    function persistAthkarSpeedPx(v) {
        var clean = Math.max(6, Math.min(180, parseInt(v, 10) || 26));
        localStorage.setItem('magaies_athkar_speed_px', String(clean));
        document.cookie = 'magaies_athkar_speed_px=' + clean + ';path=/;max-age=31536000;SameSite=Lax';
        return clean;
    }

    function calibrateMarqueeConstantVelocity(pxPerSec, resetToStart) {
        var track = document.getElementById('sahih-athkar-seamless-track') || document.querySelector('.quran-seamless-track');
        if (!track) return;
        var seg = track.querySelector('.quran-seamless-segment');
        var spd = (isFinite(pxPerSec) && pxPerSec >= 6) ? pxPerSec : getSavedAthkarSpeedPx();
        var applyNow = function () {
            var w = (seg && seg.scrollWidth > 120) ? seg.scrollWidth : 2800;
            var durSec = Math.max(8, Math.round((w / spd) * 10) / 10);
            var anim = (track.getAnimations && track.getAnimations()[0]) || null;
            var prog = (!resetToStart && anim && anim.effect && anim.effect.getComputedTiming) ? (anim.effect.getComputedTiming().progress || 0) : 0;
            track.style.removeProperty('animation');
            track.style.setProperty('--athkar-scroll-dur', durSec + 's');
            track.style.setProperty('animation-delay', '0s', 'important');
            track.style.setProperty('animation-duration', durSec + 's', 'important');
            if (localStorage.getItem('magaiees_quran_bar_paused') === '1') {
                track.style.setProperty('animation-play-state', 'paused', 'important');
            } else {
                track.style.removeProperty('animation-play-state');
            }
            var anim2 = (track.getAnimations && track.getAnimations()[0]) || null;
            if (anim2) {
                try { anim2.currentTime = (resetToStart ? 0 : prog) * durSec * 1000; } catch (e) {}
            }
        };
        applyNow();
        requestAnimationFrame(applyNow);
    }
    window.calibrateAthkarMarqueeSpeed = calibrateMarqueeConstantVelocity;

    function applyAthkarCategoryToMarquee(catKey, isManualSwitch) {
        var track = document.getElementById('sahih-athkar-seamless-track') || document.querySelector('.quran-seamless-track');
        if (!track) return;
        if (!catKey || (!SAHIH_ATHKAR[catKey] && catKey !== 'auto')) catKey = 'quran';
        localStorage.setItem('magaies_athkar_cat', catKey);
        if (isManualSwitch) {
            if (catKey === 'quran') {
                localStorage.removeItem('magaies_athkar_expire_ts');
            } else {
                localStorage.setItem('magaies_athkar_expire_ts', String(Date.now() + 3600000)); // 1 full hour then return to Qur'an
            }
        }
        if (_athkarReturnTimer) { clearTimeout(_athkarReturnTimer); _athkarReturnTimer = null; }
        var exp = parseInt(localStorage.getItem('magaies_athkar_expire_ts') || '0', 10);
        if (catKey !== 'quran' && exp > Date.now()) {
            _athkarReturnTimer = setTimeout(function () { applyAthkarCategoryToMarquee('quran', true); }, exp - Date.now());
        }

        var list = [];
        if (catKey === 'auto') {
            var hr = new Date().getHours();
            var timeKey = (hr >= 4 && hr < 15) ? 'morning' : 'evening';
            list = [].concat(SAHIH_ATHKAR.quran.items, SAHIH_ATHKAR[timeKey].items, SAHIH_ATHKAR.market.items, SAHIH_ATHKAR.debt.items, SAHIH_ATHKAR.distress.items);
        } else {
            list = SAHIH_ATHKAR[catKey].items;
        }
        var segHtml = list.map(function (it, idx) {
            var cls = (idx % 2 === 1) ? ' class="quran-verse-highlight"' : '';
            return '<span' + cls + '>' + it.txt + '</span><span class="quran-ornament-star">۞</span>';
        }).join('');
        var segs = track.querySelectorAll('.quran-seamless-segment');
        segs.forEach(function (s) { s.innerHTML = segHtml; });
        var bdg = document.getElementById('athkar-mihrab-badge');
        if (bdg) {
            var lbl = (catKey === 'auto') ? 'الكتاب والسنة الصحيحة (لمدة ساعة ثم يعود للآيات)' : SAHIH_ATHKAR[catKey].title;
            bdg.textContent = '🕌 ﴿ بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ ﴾ • ' + lbl + ' 🕌';
        }
        calibrateMarqueeConstantVelocity(getSavedAthkarSpeedPx(), true);
    }

    function athkarSpeedLabelText(v) {
        return v + ' درجة (' + (v <= 18 ? 'بطيء جداً للقراءة المتأنية' : (v <= 32 ? 'بطيء هادئ ومريح' : (v <= 55 ? 'متوسط موزون' : 'سريع'))) + ')';
    }

    window.previewAthkarScrollSpeed = function (val) {
        var v = persistAthkarSpeedPx(val);
        localStorage.setItem('magaiees_quran_bar_paused', '0');
        var lbl = document.getElementById('athkar-spd-live-val');
        if (lbl) lbl.textContent = athkarSpeedLabelText(v);
        var rng = document.getElementById('athkar-spd-range');
        if (rng && parseInt(rng.value, 10) !== v) rng.value = v;
        calibrateMarqueeConstantVelocity(v, false);
    };

    window.saveAthkarScrollSpeedGlobal = function () {
        var rng = document.getElementById('athkar-spd-range');
        var v = persistAthkarSpeedPx(rng ? rng.value : getSavedAthkarSpeedPx());
        localStorage.setItem('magaiees_quran_bar_paused', '0');
        var lbl = document.getElementById('athkar-spd-live-val');
        if (lbl) lbl.textContent = athkarSpeedLabelText(v);
        calibrateMarqueeConstantVelocity(v, false);
        var btn = document.getElementById('athkar-spd-save-btn');
        if (btn) { btn.textContent = '✅ تم حفظ السرعة في كل الأوضاع'; setTimeout(function () { if (btn) btn.textContent = '💾 حفظ السرعة للكل'; }, 1800); }
    };

    window.setSahihAthkarCategory = function (catKey) {
        applyAthkarCategoryToMarquee(catKey, true);
        var m = document.getElementById('sahih-athkar-suite-modal');
        if (m) m.remove();
    };

    window.openSahihAthkarSuiteModal = function () {
        var old = document.getElementById('sahih-athkar-suite-modal');
        if (old) { old.remove(); return; }
        var cur = localStorage.getItem('magaies_athkar_cat') || 'quran';
        var spd = getSavedAthkarSpeedPx();
        var ov = document.createElement('div');
        ov.id = 'sahih-athkar-suite-modal';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.62);display:flex;align-items:flex-start;justify-content:center;padding:96px 14px 14px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;color:#fff;';
        var tabs = [
            { k: 'quran', t: '📖 الآيات القرآنية الأساسية (الوضع الدائم)' },
            { k: 'morning', t: '🌅 أذكار الصباح (ساعة ثم يعود)' },
            { k: 'evening', t: '🌇 أذكار المساء (ساعة ثم يعود)' },
            { k: 'market', t: '🏪 دعاء دخول السوق (ساعة ثم يعود)' },
            { k: 'distress', t: '🤲 دعاء الكرب والشدائد (ساعة ثم يعود)' },
            { k: 'debt', t: '💳 دعاء قضاء الدَّين (ساعة ثم يعود)' },
            { k: 'auto', t: '🔄 الشامل التلقائي (صباح/مساء + السوق + الدين + الكرب)' }
        ];
        var btns = tabs.map(function (tb) {
            var act = (cur === tb.k);
            return '<button type="button" onclick="window.setSahihAthkarCategory(\'' + tb.k + '\')" style="padding:7px 11px;border-radius:9px;border:1.5px solid ' + (act ? '#fde047' : 'rgba(52,211,153,0.45)') + ';background:' + (act ? 'linear-gradient(135deg,#065f46,#047857)' : 'rgba(15,23,42,0.85)') + ';color:#fff;font-family:inherit;font-size:12px;font-weight:900;cursor:pointer;">' + tb.t + (act ? ' ✓' : '') + '</button>';
        }).join('');
        var speedBox = '<div style="margin-bottom:12px;padding:10px 12px;border-radius:12px;background:rgba(15,23,42,0.95);border:1.5px solid #38bdf8;">'
            + '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">'
            + '<strong style="color:#7dd3fc;font-size:13px;">⚡ عداد سرعة شريط الآية والأذكار: <span id="athkar-spd-live-val" style="color:#fde047;">' + athkarSpeedLabelText(spd) + '</span></strong>'
            + '<div style="display:flex;gap:5px;flex-wrap:wrap;">'
            + '<button type="button" onclick="window.previewAthkarScrollSpeed(14)" style="padding:4px 9px;border-radius:7px;background:#0f172a;border:1px solid #6ee7b7;color:#6ee7b7;font-size:11.5px;font-weight:900;cursor:pointer;">🕊️ بطيء جداً</button>'
            + '<button type="button" onclick="window.previewAthkarScrollSpeed(24)" style="padding:4px 9px;border-radius:7px;background:#1e293b;border:1px solid #94a3b8;color:#fff;font-size:11.5px;font-weight:900;cursor:pointer;">🐢 بطيء هادئ</button>'
            + '<button type="button" onclick="window.previewAthkarScrollSpeed(42)" style="padding:4px 9px;border-radius:7px;background:#1e3a8a;border:1px solid #38bdf8;color:#fff;font-size:11.5px;font-weight:900;cursor:pointer;">⚖️ متوسط</button>'
            + '<button type="button" onclick="window.previewAthkarScrollSpeed(75)" style="padding:4px 9px;border-radius:7px;background:#7c2d12;border:1px solid #fb923c;color:#fff;font-size:11.5px;font-weight:900;cursor:pointer;">⚡ سريع</button>'
            + '<button type="button" id="athkar-spd-save-btn" onclick="window.saveAthkarScrollSpeedGlobal()" style="padding:4px 12px;border-radius:7px;background:linear-gradient(135deg,#059669,#10b981);border:1px solid #fde047;color:#fff;font-size:12px;font-weight:900;cursor:pointer;">💾 حفظ السرعة للكل</button>'
            + '</div></div>'
            + '<input id="athkar-spd-range" type="range" min="8" max="140" step="1" value="' + spd + '" oninput="window.previewAthkarScrollSpeed(this.value)" onchange="window.previewAthkarScrollSpeed(this.value)" style="width:100%;accent-color:#fde047;cursor:pointer;">'
            + '</div>';
        var allCards = Object.keys(SAHIH_ATHKAR).map(function (k) {
            var g = SAHIH_ATHKAR[k];
            return '<div style="margin-bottom:10px;padding:10px 12px;border-radius:11px;background:rgba(2,44,34,0.38);border:1px solid rgba(251,191,36,0.35);">'
                + '<div style="font-weight:900;color:#fde047;font-size:13.5px;margin-bottom:6px;">' + g.title + '</div>'
                + g.items.map(function (it) { return '<div style="padding:6px 0;border-bottom:1px dashed rgba(148,163,184,0.2);font-size:13px;line-height:1.7;">' + it.txt + ' <span style="font-size:11px;color:#6ee7b7;font-weight:800;">[' + it.src + ']</span></div>'; }).join('')
                + '</div>';
        }).join('');
        ov.innerHTML = '<div style="width:100%;max-width:750px;max-height:calc(100vh - 112px);display:flex;flex-direction:column;background:linear-gradient(160deg,#022c22,#0f172a 60%,#1e1b4b);border:2px solid #fbbf24;border-radius:18px;padding:16px;box-shadow:0 24px 60px rgba(0,0,0,0.95);">'
            + '<div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;border-bottom:1px solid rgba(251,191,36,0.3);margin-bottom:10px;"><h3 style="margin:0;font-size:16px;font-weight:900;color:#fde047;">🕌 محراب الآيات وأذكار الكتاب والسنة الصحيحة + عداد السرعة</h3><button type="button" onclick="document.getElementById(\'sahih-athkar-suite-modal\').remove()" style="width:30px;height:30px;border-radius:8px;background:#7f1d1d;border:1px solid #fca5a5;color:#fff;font-weight:900;cursor:pointer;">✕</button></div>'
            + speedBox
            + '<div style="font-size:12px;color:#cbd5e1;margin-bottom:6px;">الوضع الطبيعي هو الآيات القرآنية؛ وعند اختيار أي ذكر آخر يستمر ساعة كاملة ثم يعود للآيات تلقائياً:</div>'
            + '<div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px;">' + btns + '</div>'
            + '<div style="overflow-y:auto;padding-left:4px;">' + allCards + '</div>'
            + '</div>';
        document.body.appendChild(ov);
        ov.onclick = function (e) { if (e.target === ov) ov.remove(); };
    };

    function initAthkarBoot() {
        var savedCat = localStorage.getItem('magaies_athkar_cat') || 'quran';
        var exp = parseInt(localStorage.getItem('magaies_athkar_expire_ts') || '0', 10);
        if (savedCat !== 'quran' && (!exp || Date.now() >= exp)) {
            savedCat = 'quran';
            localStorage.removeItem('magaies_athkar_expire_ts');
        }
        applyAthkarCategoryToMarquee(savedCat, false);
    }
    if (typeof window.openGlobalExchangeRateModal !== 'function') {
        window.openGlobalExchangeRateModal = function (cb) {
            var cur = parseFloat(window.SYSTEM_USD_RATE) || parseFloat(localStorage.getItem('erp_rate_usd')) || 5999;
            var ov = document.getElementById('hw-fx-quick-modal');
            if (ov) ov.remove();
            ov = document.createElement('div');
            ov.id = 'hw-fx-quick-modal';
            ov.style.cssText = 'position:fixed;inset:0;z-index:999999;background:rgba(2,6,23,0.78);display:flex;align-items:center;justify-content:center;direction:rtl;font-family:Cairo,Tajawal,sans-serif;padding:14px;';
            ov.innerHTML = '<div style="background:#0f172a;border:2px solid #fbbf24;border-radius:16px;padding:22px 26px;width:100%;max-width:410px;text-align:center;box-shadow:0 24px 60px rgba(0,0,0,0.85);">'
                + '<h3 style="margin:0 0 12px;color:#fde047!important;-webkit-text-fill-color:#fde047!important;font-size:1.15rem;font-weight:900;">💱 تحديث سعر صرف الدولار المعتمد</h3>'
                + '<input id="hw-fx-inp" type="number" step="0.01" value="' + cur + '" style="width:100%;padding:10px;border-radius:11px;background:#020617!important;border:2px solid #f59e0b;color:#fde047!important;-webkit-text-fill-color:#fde047!important;font-family:Outfit,sans-serif;font-size:1.9rem;font-weight:900;text-align:center;box-sizing:border-box;margin-bottom:14px;">'
                + '<div style="display:flex;gap:10px;"><button type="button" id="hw-fx-save" style="flex:1;padding:10px;border-radius:10px;background:#059669;border:1px solid #34d399;color:#fff!important;-webkit-text-fill-color:#fff!important;font-weight:900;cursor:pointer;">💾 حفظ واعتماد</button><button type="button" id="hw-fx-close" style="flex:1;padding:10px;border-radius:10px;background:#be123c;border:1px solid #fda4af;color:#fff!important;-webkit-text-fill-color:#fff!important;font-weight:900;cursor:pointer;">✕ إلغاء</button></div></div>';
            document.body.appendChild(ov);
            var inp = document.getElementById('hw-fx-inp');
            setTimeout(function () { inp.focus(); inp.select(); }, 50);
            document.getElementById('hw-fx-close').onclick = function () { ov.remove(); };
            ov.onclick = function (e) { if (e.target === ov) ov.remove(); };
            var doSave = function () {
                var nr = parseFloat(inp.value);
                if (!nr || nr <= 0) return;
                window.SYSTEM_USD_RATE = nr; window._cachedGlobalRate = nr;
                ['erp_rate_usd', 'magaiees_system_usd_rate', 'magaies_custom_usd_rate', 'magaies_usd_rate', 'erp_cached_global_rate', 'erp_manual_rate_usd'].forEach(function (k) { localStorage.setItem(k, String(nr)); });
                var fmt = Number(nr).toLocaleString('en-US', { maximumFractionDigits: 2 });
                document.querySelectorAll('#global-exchange-rate-val,#header-exchange-rate-val,#hdr-usd').forEach(function (el) { el.textContent = fmt; });
                ['hdr-exchange-rate', 'exchange-rate', 'cur-usd'].forEach(function (id) { var e = document.getElementById(id); if (e) { e.value = nr; e.dispatchEvent(new Event('change', { bubbles: true })); } });
                if (typeof window.__applyGlobalDbUsdRate === 'function') window.__applyGlobalDbUsdRate(nr, true);
                try { window.dispatchEvent(new CustomEvent('magaies:fxRateUpdated', { detail: { rate: nr } })); } catch (_) {}
                var _hwTok = localStorage.getItem('saas_token') || localStorage.getItem('authToken') || localStorage.getItem('token') || '';
                var _hwTid = localStorage.getItem('currentTenantId') || '';
                var _hwHdrs = { 'Content-Type': 'application/json' };
                if (_hwTok) { _hwHdrs['Authorization'] = 'Bearer ' + _hwTok; _hwHdrs['X-Auth-Token'] = _hwTok; }
                if (_hwTid) _hwHdrs['X-Tenant-Id'] = _hwTid;
                fetch('api/mirror_sync.php?action=save_currency_rate', { method: 'POST', credentials: 'same-origin', headers: _hwHdrs, body: JSON.stringify({ action: 'save_currency_rate', rate: nr }) }).catch(function () {});
                fetch('api_index.php/tenant-exchange-rate', { method: 'POST', credentials: 'same-origin', headers: _hwHdrs, body: JSON.stringify({ payload: { exchangeMode: 'manual', rateUSD: nr, current: nr, rate: nr } }) }).catch(function () {});
                ov.remove();
                if (typeof cb === 'function') cb(nr);
            };
            document.getElementById('hw-fx-save').onclick = doSave;
            inp.onkeydown = function (e) { if (e.key === 'Enter') doSave(); else if (e.key === 'Escape') ov.remove(); };
        };
    }

    var __SAYTARA_9_OPTS = [
        ['s1', '1/9 • جوهرة الذهب المحورية (دوار 360°)'],
        ['s2', '2/9 • الكرة البلورية السوداء عيار 24 (دوار)'],
        ['s3', '3/9 • التاج الهولوغرافي الأسود (دوار)'],
        ['s4', '4/9 • الشعار الملكي الحر بدون دائرة (دوار)'],
        ['s5', '5/9 • الشعار الملكي الحر بدون دائرة (ثابت)'],
        ['s6', '6/9 • سبيكة الذهب 24 مربع أسود (ثابت)'],
        ['s7', '7/9 • الجوهرة السوداء بنبض الذهب (ثابت)'],
        ['s8', '8/9 • الكرة السوداء الملكية (ثابت)'],
        ['s9', '9/9 • وسام السيطرة الشعاعي الداكن (ثابت)']
    ];
    window.cycleSaytaraEmblem9 = function () {
        var cur = localStorage.getItem('magaiees_sb_emblem_style') || 's5';
        var idx = __SAYTARA_9_OPTS.findIndex(function (x) { return x[0] === cur; });
        var nxt = __SAYTARA_9_OPTS[(idx + 1) % __SAYTARA_9_OPTS.length];
        localStorage.setItem('magaiees_sb_emblem_style', nxt[0]);
        var live = document.getElementById('sb-saytara-active-stage');
        if (live) live.setAttribute('data-emblem-style', nxt[0]);
        var bd = document.getElementById('sb-emb-cycle-toast');
        if (!bd) {
            bd = document.createElement('div');
            bd.id = 'sb-emb-cycle-toast';
            bd.style.cssText = 'position:fixed;top:74px;right:72px;z-index:2147483646;background:#050811;color:#fde047;border:2px solid #fbbf24;border-radius:11px;padding:7px 14px;font-family:Cairo,Tajawal,sans-serif;font-size:13px;font-weight:900;box-shadow:0 10px 28px rgba(0,0,0,0.88);pointer-events:none;transition:opacity 0.25s;';
            document.body.appendChild(bd);
        }
        bd.textContent = '👑 ' + nxt[1];
        bd.style.opacity = '1';
        clearTimeout(bd._tm);
        bd._tm = setTimeout(function () { bd.style.opacity = '0'; }, 1900);
    };
    window.openSaytaraEmblemGalleryModal = function () {
        var cur = localStorage.getItem('magaiees_sb_emblem_style') || 's5';
        var opts = [
            ['s1', '1. جوهرة الذهب المحورية (مربع أسود)', 'دوران محوري 360°'],
            ['s2', '2. الكرة البلورية الدوارة عيار 24', 'دوران الكرة الأرضية'],
            ['s3', '3. التاج الهولوغرافي المحوري الأسود', 'دوران محوري + إطار ملكي'],
            ['s4', '4. الدرع الحر الدوار (بدون دائرة)', 'دوران محوري حر'],
            ['s5', '5. الشعار الملكي الحر (بدون دائرة)', 'ثابت • ذهب ملكي خالص'],
            ['s6', '6. سبيكة الذهب 24 الثابتة (مربع أسود)', 'ثابت • نجوم الأركان'],
            ['s7', '7. الجوهرة السوداء بنبض الذهب', 'ثابت • نبض ذهبي هادئ'],
            ['s8', '8. الكرة السوداء الملكية الثابتة', 'ثابت • كرة ذهب أسود'],
            ['s9', '9. وسام السيطرة الشعاعي الثابت', 'ثابت • هالة خلفية داكنة']
        ];
        var ov = document.getElementById('sb-emblem-9-gallery');
        if (ov) ov.remove();
        ov = document.createElement('div');
        ov.id = 'sb-emblem-9-gallery';
        ov.style.cssText = 'position:fixed;inset:0;z-index:2147483645;background:rgba(2,6,23,0.86);display:flex;align-items:center;justify-content:center;padding:14px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
        var cards = opts.map(function (o) {
            var act = o[0] === cur;
            return '<button type="button" data-pick="' + o[0] + '" style="background:#050811;border:' + (act ? '2.5px solid #fde047' : '1.5px solid rgba(251,191,36,0.35)') + ';border-radius:14px;padding:12px 10px;display:flex;flex-direction:column;align-items:center;gap:8px;cursor:pointer;color:#fff;box-shadow:' + (act ? '0 0 18px rgba(253,224,71,0.35)' : 'none') + ';">'
                + '<span class="sb-saytara-3d-stage" data-emblem-style="' + o[0] + '"><span class="sb-holo-ring-outer"></span><span class="sb-holo-core-coin"><span class="sb-gold-face front"><img src="assets/logo_obsidian_24k.png?v=24k_v6" alt="" class="sb-holo-logo-img"><span class="sb-gold-sheen"></span></span><span class="sb-gold-face back"><img src="assets/logo_obsidian_24k.png?v=24k_v6" alt="" class="sb-holo-logo-img"><span class="sb-gold-sheen"></span></span></span></span>'
                + '<strong style="font-size:12.5px;font-weight:900;color:#fef08a!important;-webkit-text-fill-color:#fef08a!important;text-align:center;">' + o[1] + '</strong>'
                + '<span style="font-size:11px;font-weight:800;color:#7dd3fc!important;-webkit-text-fill-color:#7dd3fc!important;">' + o[2] + (act ? ' ✓ مفعل' : '') + '</span></button>';
        }).join('');
        ov.innerHTML = '<div style="background:#090f1f;border:2.5px solid #fbbf24;border-radius:18px;padding:18px 20px;width:100%;max-width:780px;max-height:92vh;overflow-y:auto;box-shadow:0 28px 70px rgba(0,0,0,0.92);">'
            + '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;border-bottom:1.5px solid rgba(251,191,36,0.35);padding-bottom:10px;"><h3 style="margin:0;font-size:1.12rem;font-weight:900;color:#fde047!important;-webkit-text-fill-color:#fde047!important;">👑 استوديو اختيار جوهرة شعار السيطرة — ذهب ملكي عيار 24 (9 خيارات)</h3><button type="button" id="sb-emb-close" style="background:#e11d48;color:#fff!important;-webkit-text-fill-color:#fff!important;border:none;border-radius:9px;padding:6px 14px;font-weight:900;cursor:pointer;">✕ إغلاق</button></div>'
            + '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(215px,1fr));gap:10px;">' + cards + '</div></div>';
        document.body.appendChild(ov);
        document.getElementById('sb-emb-close').onclick = function () { ov.remove(); };
        ov.onclick = function (e) { if (e.target === ov) ov.remove(); };
        ov.querySelectorAll('[data-pick]').forEach(function (b) {
            b.onclick = function () {
                var st = b.getAttribute('data-pick');
                localStorage.setItem('magaiees_sb_emblem_style', st);
                var live = document.getElementById('sb-saytara-active-stage');
                if (live) live.setAttribute('data-emblem-style', st);
                ov.remove();
            };
        });
    };

    (function initLeftEdgeScrollbar() {
        function mount() {
            if (!document.body || document.getElementById('mg-left-edge-scrollbar')) return;
            var trk = document.createElement('div');
            trk.id = 'mg-left-edge-scrollbar';
            trk.style.cssText = 'position:fixed;left:2px;top:4px;bottom:4px;width:7px;z-index:99990;border-radius:99px;background:rgba(15,23,42,0.28);cursor:pointer;';
            var thm = document.createElement('div');
            thm.style.cssText = 'width:100%;height:48px;border-radius:99px;background:linear-gradient(180deg,#38bdf8,#0284c7);box-shadow:0 0 6px rgba(56,189,248,0.55);transform:translate3d(0,0,0);';
            trk.appendChild(thm);
            document.body.appendChild(trk);
            function sync() {
                var doc = document.documentElement;
                var sh = Math.max(doc.scrollHeight, document.body.scrollHeight);
                var vh = window.innerHeight;
                if (sh <= vh + 4) { trk.style.opacity = '0'; trk.style.pointerEvents = 'none'; return; }
                trk.style.opacity = '1'; trk.style.pointerEvents = 'auto';
                var th = Math.max(36, Math.round((vh / sh) * (vh - 8)));
                var maxY = (vh - 8) - th;
                var y = Math.round((window.scrollY / Math.max(1, sh - vh)) * maxY);
                thm.style.height = th + 'px';
                thm.style.transform = 'translate3d(0,' + Math.max(0, Math.min(maxY, y)) + 'px,0)';
            }
            window.addEventListener('scroll', sync, { passive: true });
            window.addEventListener('resize', sync, { passive: true });
            var drag = false, startY = 0, startSc = 0;
            thm.addEventListener('mousedown', function (e) { drag = true; startY = e.clientY; startSc = window.scrollY; e.preventDefault(); e.stopPropagation(); });
            window.addEventListener('mousemove', function (e) {
                if (!drag) return;
                var sh = Math.max(document.documentElement.scrollHeight, document.body.scrollHeight), vh = window.innerHeight;
                var ratio = (sh - vh) / Math.max(1, vh - thm.offsetHeight - 8);
                window.scrollTo(0, startSc + (e.clientY - startY) * ratio);
            });
            window.addEventListener('mouseup', function () { drag = false; });
            trk.addEventListener('mousedown', function (e) {
                if (e.target === thm) return;
                var rect = trk.getBoundingClientRect(), sh = Math.max(document.documentElement.scrollHeight, document.body.scrollHeight), vh = window.innerHeight;
                window.scrollTo({ top: ((e.clientY - rect.top) / Math.max(1, rect.height)) * (sh - vh), behavior: 'smooth' });
            });
            setTimeout(sync, 120);
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mount);
        else mount();
    })();

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initAthkarBoot);
    else initAthkarBoot();
})();
