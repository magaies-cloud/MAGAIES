(function () {
    const STORAGE_KEY = 'erp_expert_explanations_v1';
    const OWNER_PASS_HASHES = [
        'f5221e06d99fa368adc9291ebf1ddcc470ba8cd2a93289bcbdce6a7f5273e803',
        '9d94e4c998c94397b895fc6e2855649555f7e2420d90712b97242f67bdd28c8f',
        'e897ea5eba228e15aca8a42680834f90cc551a45bd9a0cff80a6a230185b4036',
        'e82eb5a9957b2c58ef6a01a60fc3c05a368d2d0de467164b5126248be3cdf028',
        '17113e35c3018fe5a052d0f4e673c24c0afa6431bd0a969e809d992dd3c68080',
        '1225fa8cedc96eac31d3a07a82b3319ebd41794514066b4ca4796b39afdd2853'
    ];
    let dictRec = null, mediaRec = null, mediaChunks = [], lastVerifiedHash = '', fallbackAudio = null;

    async function sha256Hex(str) {
        const buf = new TextEncoder().encode(str);
        const hash = await crypto.subtle.digest('SHA-256', buf);
        return Array.from(new Uint8Array(hash)).map(b => b.toString(16).padStart(2, '0')).join('');
    }

    async function verifyOwnerPass(raw) {
        const clean = String(raw || '').trim().replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\s+/g, '');
        if (!clean) return false;
        const h = await sha256Hex('EXP_2027::' + clean);
        if (OWNER_PASS_HASHES.includes(h)) { lastVerifiedHash = h; return true; }
        return false;
    }

    function getScopeInfo(overrideScope, overrideLabel) {
        if (overrideScope) {
            return { page: overrideScope, pageTitle: overrideLabel || overrideScope, tabName: '', sectionKey: overrideScope, titleLabel: overrideLabel || overrideScope };
        }
        const page = (location.pathname.split('/').pop() || 'index.php').toLowerCase();
        if (page === 'register.php') {
            return { page, pageTitle: 'إنشاء حساب منشأة جديدة', tabName: '', sectionKey: 'register_account_guide', titleLabel: 'شرح إنشاء حساب جديد' };
        }
        const pageTitle = (document.title || page).replace(/منظومة السيطرة.*?-|السيطرة ERP.*?—/g, '').trim() || page;
        const activeTab = document.querySelector('.md-tab-btn.active, .tab-btn.active, [role="tab"][aria-selected="true"]');
        const tabName = activeTab ? (activeTab.innerText || '').replace(/\s+/g, ' ').trim() : '';
        const sectionKey = page + (tabName ? ('::' + tabName) : '');
        return { page, pageTitle, tabName, sectionKey, titleLabel: tabName ? `${pageTitle} — ${tabName}` : pageTitle };
    }

    function loadMap() {
        try { return JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}') || {}; } catch (_) { return {}; }
    }

    function refreshBoundSocialBadges() {
        document.querySelectorAll('[data-exp-soc-wrap]').forEach(wrap => {
            const sk = wrap.getAttribute('data-exp-soc-wrap') || '';
            const links = window.getExpertSocialLinksForCurrentScope(sk);
            wrap.querySelectorAll('button[data-exp-soc-plat]').forEach(b => {
                const k = b.getAttribute('data-exp-soc-plat');
                const has = !!(links[k]);
                b.style.opacity = has ? '1' : '0.45';
                b.style.borderColor = has ? '#fef08a' : 'rgba(148,163,184,0.38)';
            });
        });
    }

    function notifyStudioBanner(msg, isErr) {
        if (typeof window.showToast === 'function') { window.showToast(msg, isErr ? 'warning' : 'success', 2800); return; }
        let b = document.getElementById('mg-exp-toast-float'); if (b) b.remove();
        b = document.createElement('div'); b.id = 'mg-exp-toast-float';
        b.style.cssText = `position:fixed;top:20px;left:50%;transform:translateX(-50%);z-index:2147483647;padding:10px 20px;border-radius:12px;border:2px solid ${isErr ? '#f87171' : '#34d399'};background:#0f172a;color:#fff;font-family:Cairo,sans-serif;font-weight:900;font-size:13.5px;box-shadow:0 16px 40px rgba(0,0,0,0.85);direction:rtl;`;
        b.textContent = msg; document.body.appendChild(b);
        setTimeout(() => { if (b && b.parentNode) b.remove(); }, 3000);
    }

    async function saveMap(map, deletedKey) {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(map));
        refreshBoundSocialBadges();
        const tasks = [];
        if (lastVerifiedHash) {
            tasks.push(fetch('api/expert_public_store.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ auth_hash: lastVerifiedHash, config: map, delete_key: deletedKey || '' })
            }).catch(() => null));
        }
        tasks.push(fetch('api/save_grid_config.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ grid_id: 'expert_explanations_v1', config: map })
        }).catch(() => null));
        await Promise.all(tasks);
    }

    fetch('api/expert_public_store.php').then(r => r.ok ? r.json() : null).then(j => {
        if (j && j.config && typeof j.config === 'object') {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(Object.assign({}, loadMap(), j.config)));
            refreshBoundSocialBadges();
        }
    }).catch(() => {});

    function speakStudioText(text, onDone, directAudioUrl) {
        stopStudioAudio();
        const tryTts = () => {
            if (!text) { if (onDone) onDone(); return; }
            fallbackAudio = new Audio('api/tts_male.php?dialect=warm_professor&text=' + encodeURIComponent(text));
            fallbackAudio.onended = () => { fallbackAudio = null; if (onDone) onDone(); };
            fallbackAudio.onerror = () => { fallbackAudio = null; if (onDone) onDone(); };
            fallbackAudio.play().catch(() => { if (onDone) onDone(); });
        };
        if (directAudioUrl) {
            fallbackAudio = new Audio(directAudioUrl);
            fallbackAudio.onended = () => { fallbackAudio = null; if (onDone) onDone(); };
            fallbackAudio.onerror = () => { fallbackAudio = null; tryTts(); };
            fallbackAudio.play().catch(() => { fallbackAudio = null; tryTts(); });
            return;
        }
        tryTts();
    }

    function stopStudioAudio() {
        if (typeof window.stopMdExplanationPanelAudio === 'function') window.stopMdExplanationPanelAudio();
        if (fallbackAudio) { try { fallbackAudio.pause(); fallbackAudio.currentTime = 0; } catch (_) {} fallbackAudio = null; }
    }

    function getAdminContactPhone() {
        try {
            const tk = typeof window.getTenantKey === 'function' ? window.getTenantKey('erp_settings_v1') : 'erp_settings_v1';
            const st = JSON.parse(localStorage.getItem(tk) || localStorage.getItem('erp_settings_v1') || '{}') || {};
            return String(st.companyPhone || st.phone || st.whatsapp || '').trim();
        } catch (_) { return ''; }
    }

    window.getExpertSocialLinksForCurrentScope = function (overrideScope) {
        const sc = getScopeInfo(overrideScope);
        const s = loadMap()[sc.sectionKey] || {};
        return { yt: s.yt || s.videoUrl || '', fb: s.fb || '', tt: s.tt || '', ig: s.ig || '', hasAudio: !!(s.text) };
    };

    window.openExpertSocialLink = function (plat, overrideScope, overrideLabel) {
        const sc = getScopeInfo(overrideScope, overrideLabel);
        const links = window.getExpertSocialLinksForCurrentScope(overrideScope);
        const labels = { yt: 'YouTube', fb: 'Facebook', tt: 'TikTok', ig: 'Instagram' };
        const url = String(links[plat] || '').trim();
        if (url) {
            window.open(/^https?:\/\//i.test(url) ? url : ('https://' + url), '_blank', 'noopener');
        } else {
            showPoliteNoExplanationNotice(`${sc.titleLabel} — فيديو ${labels[plat] || plat}`);
        }
    };

    // ═══════════════════════════════════════════════════════════════════════════
    // 🎥 AI CINEMA DIRECTOR 4K 60FPS ENGINE (إضاءة بؤرية + إيماءات حركية وضوئية + زوم ذكي + شريط تلفزيوني)
    // ═══════════════════════════════════════════════════════════════════════════
    function mountCinemaDirectorFX(titleLabel, captionText, opts) {
        const cfg = Object.assign({ spotlight: true, laser: true, focusBox: true, lowerThird: true, zoomPulse: true, spectrum: true, hudFrame: true, privacyShield: true, school: 'hollywood' }, opts || {});
        const isDoc = cfg.school === 'documentary';
        const pri = isDoc ? '#38bdf8' : '#fbbf24';
        const sec = isDoc ? '#10b981' : '#38bdf8';
        let privStyle = document.getElementById('mg-cin-privacy-style');
        if (privStyle) privStyle.remove();
        if (cfg.privacyShield !== false) {
            privStyle = document.createElement('style');
            privStyle.id = 'mg-cin-privacy-style';
            privStyle.textContent = `input[type="password"],input[type="email"],input[type="tel"],input[id*="pass" i],input[name*="pass" i],input[id*="pin" i],input[id*="otp" i],input[id*="token" i],input[id*="email" i],input[name*="email" i],input[id*="phone" i],input[name*="phone" i],input[id*="mobile" i],input[id*="whatsapp" i],input[id*="username" i],input[name*="username" i],#login-identifier,#username,#reg-phone,#reg-email,#reg-username,#saas-pass{filter:blur(7px)!important;-webkit-text-security:disc!important;}`;
            document.head.appendChild(privStyle);
        }
        const root = document.createElement('div');
        root.id = 'mg-cinema-director-fx';
        root.style.cssText = 'position:fixed;inset:0;z-index:2147483640;pointer-events:none;overflow:hidden;font-family:Cairo,Tajawal,sans-serif;direction:rtl;';
        root.innerHTML = `
            <style>
                @keyframes mgCinRipple { 0% { transform:translate(-50%,-50%) scale(0.35); opacity:1; border-width:4px; } 100% { transform:translate(-50%,-50%) scale(2.8); opacity:0; border-width:1px; } }
                @keyframes mgCinLowerIn { 0% { transform:translateY(28px); opacity:0; } 100% { transform:translateY(0); opacity:1; } }
                @keyframes mgCinGlowPulse { 0%,100% { box-shadow:0 0 0 2.5px ${pri}, 0 0 26px rgba(56,189,248,0.65); } 50% { box-shadow:0 0 0 3.5px ${sec}, 0 0 38px rgba(251,191,36,0.85); } }
                @keyframes mgCinEq { 0%,100% { transform:scaleY(0.28); } 50% { transform:scaleY(1); } }
                body.mg-cinema-cam-zoom { transition: transform 0.55s cubic-bezier(0.22,1,0.36,1) !important; }
            </style>
            <div id="mg-cin-vignette" style="position:fixed;inset:0;transition:background 0.08s linear;background:radial-gradient(circle 320px at 50% 50%, rgba(255,255,255,0.03) 0%, rgba(2,6,23,0.04) 55%, rgba(2,6,23,0.22) 100%);display:${cfg.spotlight && !isDoc ? 'block' : 'none'};"></div>
            ${cfg.hudFrame ? `<div style="position:fixed;inset:10px;border:1.5px solid ${isDoc ? 'rgba(56,189,248,0.32)' : 'rgba(251,191,36,0.28)'};border-radius:16px;box-shadow:inset 0 0 24px rgba(2,6,23,0.25);"></div>` : ''}
            <div id="mg-cin-focus-frame" style="position:fixed;top:-200px;left:-200px;width:0;height:0;border-radius:${isDoc ? '6px' : '12px'};border:${isDoc ? '2px dashed #38bdf8' : 'none'};transition:all 0.22s cubic-bezier(0.22,1,0.36,1);animation:mgCinGlowPulse 1.8s infinite;opacity:0;display:${cfg.focusBox ? 'block' : 'none'};"></div>
            <div id="mg-cin-cursor" style="position:fixed;top:-100px;left:-100px;width:36px;height:36px;border-radius:50%;border:2.5px solid ${pri};background:radial-gradient(circle,rgba(251,191,36,0.22) 0%,transparent 75%);box-shadow:0 0 16px ${pri};transform:translate(-50%,-50%);display:${cfg.laser ? 'block' : 'none'};"></div>
            ${cfg.lowerThird ? `<div id="mg-cin-lower3" style="position:fixed;top:18px;right:20px;display:inline-flex;align-items:center;gap:10px;padding:8px 16px;border-radius:14px;background:linear-gradient(135deg,rgba(15,23,42,0.94),rgba(2,6,23,0.9));border:1.8px solid ${pri};box-shadow:0 14px 34px rgba(0,0,0,0.6);animation:mgCinLowerIn 0.55s ease forwards;">
                <span style="width:10px;height:10px;border-radius:50%;background:#10b981;box-shadow:0 0 12px #10b981;"></span>
                <div>
                    <div style="font-size:10.5px;font-weight:800;color:${sec};">${isDoc ? 'منظومة السيطرة • المدرسة الوثائقية الأكاديمية 4K' : 'منظومة السيطرة • مدرسة هوليوود السينمائية 4K'}</div>
                    <div style="font-size:13.5px;font-weight:900;color:#fef08a;">${titleLabel}</div>
                </div>
                ${cfg.spectrum ? `<div style="display:inline-flex;align-items:flex-end;gap:2.5px;height:18px;margin-right:6px;">
                    <span style="width:3px;height:16px;background:${pri};border-radius:2px;animation:mgCinEq 0.55s infinite;"></span>
                    <span style="width:3px;height:18px;background:${sec};border-radius:2px;animation:mgCinEq 0.42s 0.1s infinite;"></span>
                    <span style="width:3px;height:14px;background:${pri};border-radius:2px;animation:mgCinEq 0.65s 0.2s infinite;"></span>
                    <span style="width:3px;height:17px;background:#10b981;border-radius:2px;animation:mgCinEq 0.48s 0.15s infinite;"></span>
                </div>` : ''}
            </div>` : ''}
            ${captionText ? `<div id="mg-cin-subtitles" style="position:fixed;bottom:22px;left:50%;transform:translateX(-50%);max-width:min(800px,88vw);padding:10px 20px;border-radius:14px;background:rgba(2,6,23,0.9);border:1.8px solid ${pri};box-shadow:0 12px 32px rgba(0,0,0,0.8);color:#ffffff;font-size:15px;font-weight:900;text-align:center;line-height:1.65;">${captionText}</div>` : ''}
        `;
        document.body.appendChild(root);

        const vig = root.querySelector('#mg-cin-vignette');
        const cur = root.querySelector('#mg-cin-cursor');
        const frm = root.querySelector('#mg-cin-focus-frame');
        const sub = root.querySelector('#mg-cin-subtitles');
        const l3 = root.querySelector('#mg-cin-lower3');
        if (l3) setTimeout(() => { if (l3) { l3.style.transition = 'opacity 0.7s ease'; l3.style.opacity = '0.82'; } }, 5000);

        const sentences = captionText ? captionText.split(/(?<=[.،!؟\n])\s+/).filter(Boolean) : [];
        let subTimer = null;
        if (sub && sentences.length > 1) {
            let idx = 0;
            sub.textContent = sentences[0];
            subTimer = setInterval(() => {
                idx = (idx + 1) % sentences.length;
                sub.textContent = sentences[idx];
            }, 4200);
        }

        const onMove = (e) => {
            const x = e.clientX, y = e.clientY;
            if (cur) { cur.style.left = x + 'px'; cur.style.top = y + 'px'; }
            if (vig) vig.style.background = `radial-gradient(circle 260px at ${x}px ${y}px, rgba(255,255,255,0.04) 0%, rgba(2,6,23,0.10) 48%, rgba(2,6,23,0.44) 100%)`;
            if (frm) {
                const el = document.elementFromPoint(x, y);
                const focusTarget = el && el.closest ? el.closest('button, a, input, select, textarea, .stat-card, .card, .btn-primary, .btn-nav, th, tr') : null;
                if (focusTarget && !focusTarget.closest('#mg-cinema-director-fx, #mg-cin-rec-stop')) {
                    const r = focusTarget.getBoundingClientRect();
                    if (r.width > 24 && r.height > 18 && r.width < window.innerWidth * 0.92 && r.height < window.innerHeight * 0.65) {
                        frm.style.left = (r.left - 5) + 'px';
                        frm.style.top = (r.top - 5) + 'px';
                        frm.style.width = (r.width + 10) + 'px';
                        frm.style.height = (r.height + 10) + 'px';
                        frm.style.opacity = '1';
                    }
                } else {
                    frm.style.opacity = '0';
                }
            }
        };

        const onDown = (e) => {
            if (e.target && e.target.closest && e.target.closest('#mg-cin-rec-stop')) return;
            const rip = document.createElement('div');
            rip.style.cssText = `position:fixed;left:${e.clientX}px;top:${e.clientY}px;width:44px;height:44px;border-radius:50%;border:3px solid #fbbf24;box-shadow:0 0 22px #38bdf8;animation:mgCinRipple 0.65s cubic-bezier(0.16,1,0.3,1) forwards;`;
            root.appendChild(rip);
            setTimeout(() => rip.remove(), 700);
            if (cfg.zoomPulse) {
                const ox = Math.round((e.clientX / window.innerWidth) * 100);
                const oy = Math.round((e.clientY / window.innerHeight) * 100);
                document.body.classList.add('mg-cinema-cam-zoom');
                document.body.style.transformOrigin = `${ox}% ${oy}%`;
                document.body.style.transform = 'scale(1.045)';
                clearTimeout(root._zmT);
                root._zmT = setTimeout(() => { document.body.style.transform = 'scale(1)'; }, 1350);
            }
        };

        window.addEventListener('pointermove', onMove, { passive: true });
        window.addEventListener('pointerdown', onDown, { passive: true });

        return function unmount() {
            if (subTimer) clearInterval(subTimer);
            clearTimeout(root._zmT);
            const ps = document.getElementById('mg-cin-privacy-style'); if (ps) ps.remove();
            document.body.style.transform = '';
            document.body.classList.remove('mg-cinema-cam-zoom');
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerdown', onDown);
            root.remove();
        };
    }

    function runCinemaCountdown() {
        return new Promise(resolve => {
            const cd = document.createElement('div');
            cd.style.cssText = 'position:fixed;inset:0;z-index:2147483647;background:rgba(2,6,23,0.72);backdrop-filter:blur(8px);display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fef08a;font-family:Cairo,sans-serif;';
            document.body.appendChild(cd);
            let n = 3;
            const tick = () => {
                if (n <= 0) { cd.remove(); resolve(); return; }
                cd.innerHTML = `<div style="font-size:74px;font-weight:900;text-shadow:0 0 35px rgba(251,191,36,0.8);">${n}</div><div style="font-size:16px;font-weight:900;color:#fff;">🎥 يبدأ التصوير السينمائي 4K مع الإضاءة والتركيز الذكي...</div>`;
                n--;
                setTimeout(tick, 750);
            };
            tick();
        });
    }

    function pickBestVideoMime() {
        const cands = ['video/mp4;codecs=avc1.42E01E,mp4a.40.2', 'video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/mp4;codecs=avc1', 'video/webm'];
        for (const m of cands) { if (window.MediaRecorder && MediaRecorder.isTypeSupported(m)) return m; }
        return 'video/webm';
    }

    function showCornerPlayingPill(titleLabel, overrideScope, overrideLabel) {
        let pill = document.getElementById('mg-expert-corner-pill');
        if (pill) pill.remove();
        pill = document.createElement('div');
        pill.id = 'mg-expert-corner-pill';
        pill.style.cssText = 'position:fixed;bottom:18px;left:18px;z-index:2147483645;display:inline-flex;align-items:center;gap:9px;padding:8px 13px;border-radius:999px;background:linear-gradient(135deg,#0f172a,#1e293b);border:2px solid #fbbf24;box-shadow:0 12px 30px rgba(0,0,0,0.65),0 0 18px rgba(251,191,36,0.35);color:#fff;font-family:Cairo,Tajawal,sans-serif;direction:rtl;';
        pill.innerHTML = `
            <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#10b981;box-shadow:0 0 10px #10b981;animation:mgExpPulse 1.1s infinite;"></span>
            <span style="font-size:12.2px;font-weight:900;color:#fef08a;">🤖🎙️ الشرح يعمل: ${titleLabel}</span>
            <button type="button" id="mg-exp-pill-stop" style="padding:3px 10px;border-radius:99px;border:1.5px solid #fca5a5;background:#dc2626;color:#fff;font-family:inherit;font-size:11.2px;font-weight:900;cursor:pointer;">⏹️ إيقاف</button>
            <style>@keyframes mgExpPulse{0%,100%{transform:scale(1);opacity:1}50%{transform:scale(1.35);opacity:.55}}</style>`;
        document.body.appendChild(pill);
        pill.querySelector('#mg-exp-pill-stop').onclick = () => { stopStudioAudio(); pill.remove(); };
    }

    function hideCornerPlayingPill() {
        const pill = document.getElementById('mg-expert-corner-pill');
        if (pill) pill.remove();
    }

    function showPoliteNoExplanationNotice(titleLabel) {
        let box = document.getElementById('mg-exp-apology-pop');
        if (box) box.remove();
        const ph = getAdminContactPhone();
        const waDigits = ph.replace(/\D/g, '');
        box = document.createElement('div');
        box.id = 'mg-exp-apology-pop';
        box.style.cssText = 'position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);z-index:2147483645;width:min(370px,92vw);background:linear-gradient(165deg,#0f172a,#020617);border:2px solid #fbbf24;border-radius:16px;box-shadow:0 22px 55px rgba(0,0,0,0.82);padding:15px 17px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;color:#fff;text-align:center;';
        box.innerHTML = `
            <div style="font-size:26px;margin-bottom:4px;">🎙️</div>
            <div style="font-size:14.5px;font-weight:900;color:#fef08a;margin-bottom:5px;">نعتذر بلطف — لا يتوفر شرح مسجّل هنا بعد</div>
            <div style="font-size:12.5px;font-weight:700;color:#cbd5e1;line-height:1.65;margin-bottom:11px;">لم يُضَف شرح (${titleLabel}) حتى الآن. اطلب الشرح من الإدارة مباشرة وسوف يُوفَّر لك.${ph ? `<br>الإدارة: <b style="color:#34d399;direction:ltr;display:inline-block;">${ph}</b>` : ''}</div>
            <div style="display:flex;justify-content:center;gap:8px;">
                ${waDigits.length >= 8 ? `<a href="https://wa.me/${waDigits}" target="_blank" style="padding:6px 13px;border-radius:8px;background:#059669;border:1.5px solid #6ee7b7;color:#fff;font-size:11.8px;font-weight:900;text-decoration:none;">💬 واتساب الإدارة</a>` : ''}
                <button type="button" id="mg-exp-apol-ok" style="padding:6px 16px;border-radius:8px;background:#1e293b;border:1.5px solid #fbbf24;color:#fef08a;font-family:inherit;font-size:12px;font-weight:900;cursor:pointer;">حسناً</button>
            </div>`;
        document.body.appendChild(box);
        box.querySelector('#mg-exp-apol-ok').onclick = () => box.remove();
        setTimeout(() => { if (box && box.parentNode) box.remove(); }, 6500);
    }

    window.playExpertExplanationForUser = function (overrideScope, overrideLabel) {
        const sc = getScopeInfo(overrideScope, overrideLabel);
        const saved = loadMap()[sc.sectionKey] || null;
        if (!saved || (!saved.text && !saved.audioUrl)) {
            showPoliteNoExplanationNotice(sc.titleLabel);
            return;
        }
        showCornerPlayingPill(sc.titleLabel, overrideScope, overrideLabel);
        speakStudioText(saved.text || '', () => hideCornerPlayingPill(), saved.audioUrl || '');
    };

    window.promptOwnerPasswordForExpertStudio = function (overrideScope, overrideLabel) {
        let gate = document.getElementById('mg-exp-pass-gate');
        if (gate) gate.remove();
        const sc = getScopeInfo(overrideScope, overrideLabel);
        gate = document.createElement('div');
        gate.id = 'mg-exp-pass-gate';
        gate.style.cssText = 'position:fixed;inset:0;z-index:2147483646;background:rgba(2,6,23,0.78);backdrop-filter:blur(8px);display:flex;align-items:center;justify-content:center;padding:14px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
        gate.innerHTML = `
            <div style="width:100%;max-width:345px;background:linear-gradient(165deg,#0f172a,#020617);border:2.5px solid #fbbf24;border-radius:18px;box-shadow:0 24px 60px rgba(0,0,0,0.88);padding:17px;color:#fff;text-align:center;">
                <div style="font-size:25px;margin-bottom:4px;">🔐</div>
                <div style="font-size:15px;font-weight:900;color:#fef08a;margin-bottom:4px;">بوابة الخبير — ${sc.titleLabel}</div>
                <div style="font-size:11.8px;font-weight:700;color:#94a3b8;margin-bottom:11px;">أدخل الرقم السري للمالك لتسجيل الشرح أو وضع الروابط</div>
                <input type="password" id="mg-exp-pass-inp" placeholder="••••••••••" style="width:100%;box-sizing:border-box;text-align:center;letter-spacing:4px;font-size:18px;font-weight:900;padding:8px;border-radius:10px;border:2px solid #38bdf8;background:#0b1120;color:#fff;outline:none;margin-bottom:7px;" />
                <div id="mg-exp-pass-err" style="min-height:17px;font-size:11.5px;font-weight:800;color:#f87171;margin-bottom:7px;"></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <button type="button" id="mg-exp-pass-ok" style="padding:8px;border-radius:10px;border:1.5px solid #6ee7b7;background:linear-gradient(135deg,#10b981,#047857);color:#fff;font-family:inherit;font-weight:900;font-size:12.8px;cursor:pointer;">🔓 دخول</button>
                    <button type="button" id="mg-exp-pass-cancel" style="padding:8px;border-radius:10px;border:1.5px solid #475569;background:#1e293b;color:#cbd5e1;font-family:inherit;font-weight:900;font-size:12.8px;cursor:pointer;">إلغاء</button>
                </div>
            </div>`;
        document.body.appendChild(gate);
        const inp = gate.querySelector('#mg-exp-pass-inp'), err = gate.querySelector('#mg-exp-pass-err');
        setTimeout(() => inp.focus(), 40);
        const submit = async () => {
            if (await verifyOwnerPass(inp.value)) { gate.remove(); openOwnerExpertStudioModal(overrideScope, overrideLabel); }
            else { err.textContent = '❌ الرقم السري غير صحيح'; inp.select(); }
        };
        gate.querySelector('#mg-exp-pass-ok').onclick = submit;
        gate.querySelector('#mg-exp-pass-cancel').onclick = () => gate.remove();
        inp.onkeydown = (e) => { if (e.key === 'Enter') submit(); else if (e.key === 'Escape') gate.remove(); };
    };

    function openOwnerExpertStudioModal(overrideScope, overrideLabel) {
        const sc = getScopeInfo(overrideScope, overrideLabel);
        const saved = loadMap()[sc.sectionKey] || null;
        let modal = document.getElementById('mg-expert-studio-modal');
        if (modal) modal.remove();
        modal = document.createElement('div');
        modal.id = 'mg-expert-studio-modal';
        modal.style.cssText = 'position:fixed;inset:0;z-index:2147483646;background:rgba(2,6,23,0.84);backdrop-filter:blur(10px);display:flex;align-items:center;justify-content:center;padding:12px;direction:rtl;font-family:Cairo,Tajawal,sans-serif;';
        modal.innerHTML = `
            <div style="width:100%;max-width:705px;max-height:94vh;overflow-y:auto;background:linear-gradient(165deg,#0f172a,#020617);border:2.5px solid #fbbf24;border-radius:18px;box-shadow:0 24px 64px rgba(0,0,0,0.88);color:#fff;padding:15px 17px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;border-bottom:1.5px solid rgba(251,191,36,0.35);padding-bottom:9px;margin-bottom:10px;">
                    <div>
                        <div style="font-size:15.8px;font-weight:900;color:#fef08a;">🎥 استوديو الإخراج السينمائي 4K والخبير الذكي — (${sc.titleLabel})</div>
                        <div style="font-size:11.2px;font-weight:700;color:#cbd5e1;">زر واحد شامل: يعزل صوتك تلقائياً • يصيغ النص بأسلوب البروفيسور • يُخرج فيديوهين 4K بمدرستين عالميتين بصوت الاستوديو الرجالي الفخم!</div>
                    </div>
                    <button type="button" id="exp-close-btn" style="width:30px;height:30px;border-radius:8px;border:1.5px solid #ef4444;background:rgba(239,68,68,0.2);color:#fca5a5;font-weight:900;font-size:14px;cursor:pointer;">✕</button>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:9px;padding:8px 10px;margin-bottom:9px;border-radius:10px;background:rgba(30,41,59,0.75);border:1px solid rgba(56,189,248,0.35);font-size:11.3px;font-weight:800;color:#e0f2fe;">
                    <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;"><input type="checkbox" id="cin-opt-spot" checked> 🔦 إضاءة بؤرية صافية</label>
                    <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;"><input type="checkbox" id="cin-opt-focus" checked> 🎯 هالة تركيز تلقائية</label>
                    <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;"><input type="checkbox" id="cin-opt-laser" checked> ✨ مؤشر وموجات ضوئية</label>
                    <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;"><input type="checkbox" id="cin-opt-zoom" checked> 🔍 زوم كاميرا ناعم</label>
                    <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;"><input type="checkbox" id="cin-opt-spec" checked> 📊 موجات صوتية حية</label>
                    <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;"><input type="checkbox" id="cin-opt-ai" checked> 🧠 صياغة البروفيسور وصوت الاستوديو تلقائياً</label>
                    <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;"><input type="checkbox" id="cin-opt-dual" checked> 🎬🎬 إخراج نسختين بمدرستين عالميتين</label>
                </div>
                <div style="display:grid;grid-template-columns:1.35fr 1.1fr 0.95fr;gap:7px;margin-bottom:9px;">
                    <button type="button" id="exp-ai-dub-vid-btn" style="width:100%;padding:10px;border-radius:12px;border:2px solid #fbbf24;background:linear-gradient(135deg,#d97706 0%,#92400e 55%,#78350f 100%);color:#fef08a;font-family:inherit;font-weight:900;font-size:12.2px;cursor:pointer;box-shadow:0 10px 26px rgba(217,119,6,0.38);">🎥 تصوير وإخراج فيديوهين 4K (هوليوود + الوثائقية)</button>
                    <button type="button" id="exp-voice-mic-btn" style="width:100%;padding:10px;border-radius:12px;border:2px solid #34d399;background:linear-gradient(135deg,#059669,#064e3b);color:#ecfdf5;font-family:inherit;font-weight:900;font-size:12px;cursor:pointer;box-shadow:0 8px 20px rgba(5,150,105,0.35);">🎙️ تسجيل صوتي بالمايك + صياغة البروفيسور</button>
                    <button type="button" id="exp-instant-upgrade-btn" style="width:100%;padding:10px;border-radius:12px;border:2px solid #38bdf8;background:linear-gradient(135deg,#0284c7,#1e3a8a);color:#fff;font-family:inherit;font-weight:900;font-size:11.8px;cursor:pointer;box-shadow:0 8px 20px rgba(2,132,199,0.35);">✨ صياغة البروفيسور للنص وترقية الصوت</button>
                </div>
                <div id="exp-outputs-gallery" style="display:none;margin-bottom:9px;padding:10px;border-radius:12px;background:rgba(6,78,59,0.28);border:1.8px solid #34d399;"></div>
                <textarea id="exp-text-box" rows="4" placeholder="اتركه فارغاً وتحدث أثناء التصوير ليتم تحويل كلامك وصياغته وتبديله بصوت الاستوديو الرجالي الفخم تلقائياً في الخلفية، أو اكتب النص هنا مباشرة ثم اضغط الزر أعلاه..." style="width:100%;box-sizing:border-box;border-radius:10px;border:2px solid #38bdf8;background:#0b1120;color:#ffffff;padding:9px 11px;font-family:inherit;font-size:13.5px;font-weight:800;line-height:1.7;resize:vertical;">${saved ? (saved.text || '') : ''}</textarea>
                <div style="margin-top:9px;padding:9px;border-radius:11px;background:rgba(15,23,42,0.92);border:1.5px solid rgba(251,191,36,0.32);">
                    <div style="font-size:11.8px;font-weight:900;color:#fde047;margin-bottom:6px;">🔗 روابط الفيديو الخارجية (تظهر بأيقونات كبيرة بجانب زر الخبير):</div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;">
                        <input type="text" id="exp-url-yt" value="${saved ? (saved.yt || saved.videoUrl || '') : ''}" placeholder="▶ رابط YouTube..." style="padding:7px 9px;border-radius:8px;border:1.5px solid #ef4444;background:#0b1120;color:#fff;font-size:11.8px;font-weight:800;direction:ltr;" />
                        <input type="text" id="exp-url-fb" value="${saved ? (saved.fb || '') : ''}" placeholder="f رابط Facebook..." style="padding:7px 9px;border-radius:8px;border:1.5px solid #3b82f6;background:#0b1120;color:#fff;font-size:11.8px;font-weight:800;direction:ltr;" />
                        <input type="text" id="exp-url-tt" value="${saved ? (saved.tt || '') : ''}" placeholder="♪ رابط TikTok..." style="padding:7px 9px;border-radius:8px;border:1.5px solid #94a3b8;background:#0b1120;color:#fff;font-size:11.8px;font-weight:800;direction:ltr;" />
                        <input type="text" id="exp-url-ig" value="${saved ? (saved.ig || '') : ''}" placeholder="📷 رابط Instagram..." style="padding:7px 9px;border-radius:8px;border:1.5px solid #ec4899;background:#0b1120;color:#fff;font-size:11.8px;font-weight:800;direction:ltr;" />
                    </div>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-top:11px;padding-top:9px;border-top:1px solid rgba(148,163,184,0.25);">
                    <span id="exp-status-lbl" style="font-size:11.5px;font-weight:800;color:#34d399;">${saved ? '✅ جاهز لتعديل النص أو الإخراج السينمائي 4K' : 'جاهز للإخراج السينمائي 4K أو لصق الروابط'}</span>
                    <div style="display:flex;gap:8px;">
                        ${saved ? `<button type="button" id="exp-del-btn" style="padding:7px 12px;border-radius:8px;border:1.5px solid #f87171;background:rgba(220,38,38,0.22);color:#fca5a5;font-family:inherit;font-weight:900;font-size:11.8px;cursor:pointer;">🗑️ حذف</button>` : ''}
                        <button type="button" id="exp-save-btn" style="padding:7px 18px;border-radius:8px;border:2px solid #6ee7b7;background:linear-gradient(135deg,#10b981,#047857);color:#fff;font-family:inherit;font-weight:900;font-size:12.5px;cursor:pointer;">💾 حفظ واعتماد</button>
                    </div>
                </div>
            </div>`;
        document.body.appendChild(modal);

        const txtBox = modal.querySelector('#exp-text-box'), stLbl = modal.querySelector('#exp-status-lbl');
        const getFxOpts = () => ({
            spotlight: modal.querySelector('#cin-opt-spot').checked,
            focusBox: modal.querySelector('#cin-opt-focus').checked,
            laser: modal.querySelector('#cin-opt-laser').checked,
            zoomPulse: modal.querySelector('#cin-opt-zoom').checked,
            spectrum: modal.querySelector('#cin-opt-spec').checked,
            autoAi: modal.querySelector('#cin-opt-ai').checked,
            dualSchools: modal.querySelector('#cin-opt-dual').checked
        });
        const stopDict = () => { if (dictRec) { try { dictRec.stop(); } catch (_) {} dictRec = null; } };
        modal.querySelector('#exp-close-btn').onclick = () => { stopDict(); stopStudioAudio(); modal.remove(); };

        const galleryBox = modal.querySelector('#exp-outputs-gallery');
        function blobToBase64(blob) {
            return new Promise((res) => {
                if (!blob || !blob.size) { res(''); return; }
                const fr = new FileReader();
                fr.onloadend = () => res(String(fr.result || ''));
                fr.onerror = () => res('');
                fr.readAsDataURL(blob);
            });
        }

        async function refineWithProfessorAI(rawTxt, audioB64, audioMime) {
            if (!rawTxt && !audioB64) return '';
            try {
                const r = await fetch('api/expert_cinema_ai.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ title: sc.titleLabel, raw_text: rawTxt || '', audio_base64: audioB64 || '', audio_mime: audioMime || 'audio/webm' })
                });
                const j = await r.json();
                if (j && j.ok && j.script) return String(j.script).trim();
                return rawTxt;
            } catch (_) { return rawTxt; }
        }

        let _desktopDirHandle = window.__mgAlsaytaraDesktopHandle || null;
        let _lastSavedAudioServerUrl = (saved && saved.audioUrl) ? saved.audioUrl : '';
        async function saveOutputToAlsaytaraFolder(blob, filename) {
            const objUrl = URL.createObjectURL(blob);
            let savedToDesktop = false, savedPath = '', serverUrl = '';
            if (lastVerifiedHash && blob && blob.size > 0) {
                try {
                    const fd = new FormData();
                    fd.append('auth_hash', lastVerifiedHash);
                    fd.append('filename', filename);
                    fd.append('file', blob, filename);
                    const r = await fetch('api/expert_save_desktop.php', { method: 'POST', body: fd });
                    const j = await r.json();
                    if (j && j.url) serverUrl = j.url;
                    if (j && j.desktop_saved) { savedToDesktop = true; savedPath = j.desktop_path || 'سطح المكتب\\السيطرة\\' + filename; }
                } catch (_) {}
            }
            if (!savedToDesktop && window.showDirectoryPicker) {
                try {
                    if (!_desktopDirHandle) {
                        _desktopDirHandle = await window.showDirectoryPicker({ id: 'alsaytara_desktop_root', startIn: 'desktop', mode: 'readwrite' });
                        window.__mgAlsaytaraDesktopHandle = _desktopDirHandle;
                    }
                    if (_desktopDirHandle) {
                        const subDir = (_desktopDirHandle.name === 'السيطرة') ? _desktopDirHandle : await _desktopDirHandle.getDirectoryHandle('السيطرة', { create: true });
                        const fh = await subDir.getFileHandle(filename, { create: true });
                        const wr = await fh.createWritable();
                        await wr.write(blob); await wr.close();
                        savedToDesktop = true; savedPath = 'سطح المكتب\\السيطرة\\' + filename;
                    }
                } catch (_) {}
            }
            if (!savedToDesktop) {
                const a = document.createElement('a'); a.href = objUrl; a.download = filename;
                document.body.appendChild(a); a.click(); a.remove();
            }
            return { url: objUrl, savedToDesktop, savedPath, serverUrl };
        }

        function renderOutputsGallery(items) {
            if (!galleryBox) return;
            galleryBox.style.display = 'block';
            const folderNote = items.savedPath ? `📂 تم إنشاء وحفظ المخرجات مباشرة في مجلد سطح المكتب: (${items.savedPath})` : '🎬 المخرجات الجاهزة الآن أمامك (تشغيل فوري + تم حفظها باسم الشاشة):';
            galleryBox.innerHTML = `<div style="font-size:12.4px;font-weight:900;color:#6ee7b7;margin-bottom:8px;">${folderNote}</div>
                <div style="display:grid;grid-template-columns:${items.videos.length > 1 ? '1fr 1fr' : '1fr'};gap:8px;margin-bottom:8px;">
                    ${items.videos.map(v => `<div style="background:#020617;border:1.5px solid ${v.color};border-radius:10px;padding:7px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px;font-size:11.3px;font-weight:900;color:${v.color};">
                            <span>${v.label}</span>
                            <a href="${v.url}" download="${v.name}" style="padding:2px 8px;border-radius:6px;background:${v.color};color:#020617;text-decoration:none;font-weight:900;">⬇️ تحميل</a>
                        </div>
                        <video src="${v.url}" controls style="width:100%;max-height:155px;border-radius:7px;background:#000;"></video>
                    </div>`).join('')}
                </div>
                ${items.audio ? `<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;background:#0b1120;border:1.5px solid #fbbf24;border-radius:10px;padding:6px 10px;">
                    <span style="font-size:11.5px;font-weight:900;color:#fde047;">🔊 الصوت الرجالي الفخيم (Gemini 3.1 HD):</span>
                    <audio src="${items.audio.url}" controls style="height:30px;flex:1;min-width:160px;"></audio>
                    <a href="${items.audio.url}" download="${items.audio.name}" style="padding:4px 10px;border-radius:7px;background:#fbbf24;color:#0f172a;text-decoration:none;font-size:11.2px;font-weight:900;">⬇️ تحميل الصوت</a>
                </div>` : ''}`;
        }

        function drawSchoolOverlay(ctx, w, h, school, st, fx, titleLbl, subTxt, prog) {
            ctx.save();
            const px = st.rx * w, py = st.ry * h;
            if (school === 'hollywood') {
                if (fx.spotlight) {
                    const g = ctx.createRadialGradient(px, py, Math.min(w, h) * 0.14, px, py, Math.max(w, h) * 0.72);
                    g.addColorStop(0, 'rgba(255,255,255,0.03)');
                    g.addColorStop(0.5, 'rgba(2,6,23,0.08)');
                    g.addColorStop(1, 'rgba(2,6,23,0.36)');
                    ctx.fillStyle = g; ctx.fillRect(0, 0, w, h);
                }
                const barH = Math.round(h * 0.036);
                ctx.fillStyle = 'rgba(2,6,23,0.88)';
                ctx.fillRect(0, 0, w, barH); ctx.fillRect(0, h - barH, w, barH);
                ctx.fillStyle = '#fbbf24'; ctx.fillRect(0, barH - 2, w * prog, 2.5);
                if (fx.focusBox && st.box) {
                    const bx = st.box.x * w, by = st.box.y * h, bw = st.box.w * w, bh = st.box.h * h;
                    ctx.strokeStyle = '#fbbf24'; ctx.lineWidth = Math.max(3, w * 0.0022);
                    ctx.shadowColor = '#f59e0b'; ctx.shadowBlur = 22;
                    ctx.strokeRect(bx - 6, by - 6, bw + 12, bh + 12);
                    ctx.shadowBlur = 0;
                }
                if (fx.laser) {
                    ctx.beginPath(); ctx.arc(px, py, Math.max(16, w * 0.012), 0, Math.PI * 2);
                    ctx.strokeStyle = '#fbbf24'; ctx.lineWidth = 3.5; ctx.stroke();
                    if (st.clickAge < 650) {
                        const r = (st.clickAge / 650) * Math.max(48, w * 0.038);
                        ctx.beginPath(); ctx.arc(px, py, r, 0, Math.PI * 2);
                        ctx.strokeStyle = `rgba(251,191,36,${(1 - st.clickAge / 650).toFixed(2)})`; ctx.lineWidth = 3; ctx.stroke();
                    }
                }
                const bw = Math.min(w * 0.36, 540), bh = Math.max(54, h * 0.062), bx = w - bw - 26, by = barH + 16;
                ctx.fillStyle = 'rgba(15,23,42,0.92)'; ctx.strokeStyle = '#fbbf24'; ctx.lineWidth = 2.5;
                ctx.beginPath(); ctx.roundRect(bx, by, bw, bh, 14); ctx.fill(); ctx.stroke();
                ctx.direction = 'rtl'; ctx.textAlign = 'right';
                ctx.fillStyle = '#38bdf8'; ctx.font = `800 ${Math.round(bh * 0.25)}px Cairo, Tajawal, sans-serif`;
                ctx.fillText('🎬 مدرسة هوليوود السينمائية 4K • منظومة السيطرة', bx + bw - 16, by + bh * 0.38);
                ctx.fillStyle = '#fef08a'; ctx.font = `900 ${Math.round(bh * 0.36)}px Cairo, Tajawal, sans-serif`;
                ctx.fillText(titleLbl, bx + bw - 16, by + bh * 0.8);
                if (fx.spectrum) {
                    for (let i = 0; i < 6; i++) {
                        const eh = (0.3 + 0.7 * Math.abs(Math.sin(performance.now() / (130 + i * 25) + i))) * (bh * 0.55);
                        ctx.fillStyle = i % 2 ? '#38bdf8' : '#fbbf24';
                        ctx.fillRect(bx + 16 + i * 8, by + bh - 12 - eh, 5, eh);
                    }
                }
                if (subTxt) {
                    const sw = Math.min(w * 0.84, 1220), sh = Math.max(56, h * 0.068), sx = (w - sw) / 2, sy = h - barH - sh - 16;
                    ctx.fillStyle = 'rgba(2,6,23,0.92)'; ctx.strokeStyle = '#fbbf24'; ctx.lineWidth = 2.2;
                    ctx.beginPath(); ctx.roundRect(sx, sy, sw, sh, 16); ctx.fill(); ctx.stroke();
                    ctx.fillStyle = '#ffffff'; ctx.textAlign = 'center';
                    ctx.font = `900 ${Math.round(sh * 0.36)}px Cairo, Tajawal, sans-serif`;
                    ctx.fillText(subTxt, w / 2, sy + sh * 0.63, sw - 36);
                }
            } else {
                ctx.strokeStyle = 'rgba(56,189,248,0.45)'; ctx.lineWidth = 3;
                ctx.strokeRect(12, 12, w - 24, h - 24);
                const topH = Math.max(50, Math.round(h * 0.056));
                ctx.fillStyle = 'rgba(7,15,32,0.94)'; ctx.fillRect(12, 12, w - 24, topH);
                ctx.fillStyle = '#10b981'; ctx.fillRect(12, 12 + topH - 3, (w - 24) * prog, 3.5);
                ctx.direction = 'rtl'; ctx.textAlign = 'right';
                ctx.fillStyle = '#6ee7b7'; ctx.font = `900 ${Math.round(topH * 0.42)}px Cairo, Tajawal, sans-serif`;
                ctx.fillText(`🏛️ المدرسة الوثائقية الأكاديمية 4K • منظومة السيطرة  |  ${titleLbl}`, w - 30, 12 + topH * 0.66);
                if (fx.spectrum) {
                    for (let i = 0; i < 8; i++) {
                        const eh = (0.25 + 0.75 * Math.abs(Math.cos(performance.now() / (115 + i * 20) + i))) * (topH * 0.52);
                        ctx.fillStyle = i % 2 ? '#10b981' : '#38bdf8';
                        ctx.fillRect(30 + i * 8, 12 + topH - 10 - eh, 5, eh);
                    }
                }
                if (fx.focusBox && st.box) {
                    const bx = st.box.x * w - 6, by = st.box.y * h - 6, bw = st.box.w * w + 12, bh = st.box.h * h + 12, cl = 18;
                    ctx.strokeStyle = '#38bdf8'; ctx.lineWidth = 3.5;
                    ctx.beginPath();
                    ctx.moveTo(bx, by + cl); ctx.lineTo(bx, by); ctx.lineTo(bx + cl, by);
                    ctx.moveTo(bx + bw - cl, by); ctx.lineTo(bx + bw, by); ctx.lineTo(bx + bw, by + cl);
                    ctx.moveTo(bx, by + bh - cl); ctx.lineTo(bx, by + bh); ctx.lineTo(bx + cl, by + bh);
                    ctx.moveTo(bx + bw - cl, by + bh); ctx.lineTo(bx + bw, by + bh); ctx.lineTo(bx + bw, by + bh - cl);
                    ctx.stroke();
                }
                if (fx.laser) {
                    ctx.beginPath(); ctx.arc(px, py, Math.max(14, w * 0.01), 0, Math.PI * 2);
                    ctx.strokeStyle = '#38bdf8'; ctx.lineWidth = 3; ctx.stroke();
                    ctx.beginPath(); ctx.arc(px, py, 4, 0, Math.PI * 2); ctx.fillStyle = '#10b981'; ctx.fill();
                    if (st.clickAge < 650) {
                        const r = (st.clickAge / 650) * Math.max(44, w * 0.034);
                        ctx.strokeStyle = `rgba(16,185,129,${(1 - st.clickAge / 650).toFixed(2)})`; ctx.lineWidth = 2.5;
                        ctx.strokeRect(px - r, py - r, r * 2, r * 2);
                    }
                }
                if (subTxt) {
                    const sw = Math.min(w * 0.86, 1260), sh = Math.max(54, h * 0.064), sx = (w - sw) / 2, sy = h - sh - 24;
                    ctx.fillStyle = 'rgba(7,17,38,0.94)'; ctx.strokeStyle = '#38bdf8'; ctx.lineWidth = 2.2;
                    ctx.beginPath(); ctx.roundRect(sx, sy, sw, sh, 10); ctx.fill(); ctx.stroke();
                    ctx.fillStyle = '#10b981'; ctx.fillRect(sx + sw - 7, sy + 6, 4, sh - 12);
                    ctx.fillStyle = '#e0f2fe'; ctx.textAlign = 'center';
                    ctx.font = `900 ${Math.round(sh * 0.36)}px Cairo, Tajawal, sans-serif`;
                    ctx.fillText(subTxt, w / 2, sy + sh * 0.63, sw - 40);
                }
            }
            ctx.restore();
        }

        async function renderDualSchoolsFromRaw(rawBlob, mime, ext, events, finalScript, fx, rawRecMs) {
            let ttsBlob = new Blob([], { type: 'audio/wav' });
            try {
                const ttsResp = await fetch('api/tts_male.php?dialect=warm_professor&text=' + encodeURIComponent(finalScript));
                if (ttsResp.ok) ttsBlob = await ttsResp.blob();
            } catch (_) {}
            const screenClean = String(sc.titleLabel || sc.pageTitle || 'شاشة منظومة السيطرة').replace(/[<>:"\/\\\\|?*\x00-\x1F]+/g, '-').replace(/\s+/g, ' ').trim();
            const audExt = (ttsBlob.type && ttsBlob.type.includes('wav')) ? 'wav' : 'mp3';
            const audName = `${screenClean} - صوت الاستوديو HD.${audExt}`;
            const audSave = await saveOutputToAlsaytaraFolder(ttsBlob, audName);
            if (audSave.serverUrl) {
                _lastSavedAudioServerUrl = audSave.serverUrl;
                const mNow = loadMap();
                mNow[sc.sectionKey] = Object.assign({}, mNow[sc.sectionKey] || {}, { title: sc.titleLabel, text: finalScript, audioUrl: _lastSavedAudioServerUrl, updatedAt: new Date().toISOString() });
                saveMap(mNow);
            }

            const rawVid = document.createElement('video');
            rawVid.src = URL.createObjectURL(rawBlob);
            rawVid.muted = true; rawVid.playsInline = true; rawVid.loop = true;
            await new Promise((res) => { rawVid.onloadeddata = res; rawVid.onerror = res; setTimeout(res, 2500); });
            const vw = Math.min(3840, rawVid.videoWidth || 1920), vh = Math.min(2160, rawVid.videoHeight || 1080);

            const audioCtx = new (window.AudioContext || window.webkitAudioContext)({ sampleRate: 48000 });
            let decodedBuf = null;
            try {
                if (ttsBlob.size > 200) decodedBuf = await audioCtx.decodeAudioData(await ttsBlob.arrayBuffer());
            } catch (_) { decodedBuf = null; }
            const fallbackSec = Math.max(4, Math.round((rawRecMs || 8000) / 1000));
            if (!decodedBuf) decodedBuf = audioCtx.createBuffer(1, 48000 * fallbackSec, 48000);
            const audioDur = (decodedBuf && decodedBuf.duration > 0.5) ? decodedBuf.duration : fallbackSec;
            const rawDur = (isFinite(rawVid.duration) && rawVid.duration > 0.5) ? rawVid.duration : Math.max(2, (rawRecMs || 8000) / 1000);
            // Smart Dead-Air / Loading Silence Compression Map (fast-forwards idle/loading gaps > 1.8s by 4x)
            const totalRecMs = Math.max(1000, events.length ? Math.max(rawRecMs || 0, events[events.length - 1].t) : (rawRecMs || rawDur * 1000));
            const warpSegs = [];
            let prevRawT = 0, virtAcc = 0;
            const checkpoints = events.filter((e, idx) => idx === 0 || idx === events.length - 1 || e.clickT === e.t || (e.t - prevRawT >= 450)).map(e => e.t);
            if (!checkpoints.length || checkpoints[checkpoints.length - 1] < totalRecMs) checkpoints.push(totalRecMs);
            checkpoints.forEach(tNow => {
                const dt = Math.max(0, tNow - prevRawT);
                if (dt <= 0) return;
                const vDt = dt > 1800 ? (1800 + (dt - 1800) * 0.22) : dt;
                warpSegs.push({ r0: prevRawT, r1: tNow, v0: virtAcc, v1: virtAcc + vDt });
                virtAcc += vDt; prevRawT = tNow;
            });
            const totalVirtMs = Math.max(500, virtAcc);
            const mapProgToRawMs = (p) => {
                const targetV = p * totalVirtMs;
                for (let i = 0; i < warpSegs.length; i++) {
                    const sg = warpSegs[i];
                    if (targetV <= sg.v1 || i === warpSegs.length - 1) {
                        const f = sg.v1 > sg.v0 ? (targetV - sg.v0) / (sg.v1 - sg.v0) : 0;
                        return sg.r0 + Math.max(0, Math.min(1, f)) * (sg.r1 - sg.r0);
                    }
                }
                return p * totalRecMs;
            };
            rawVid.playbackRate = Math.max(0.35, Math.min(2.4, rawDur / audioDur));

            const mixDest = audioCtx.createMediaStreamDestination();
            const bufSrc = audioCtx.createBufferSource();
            bufSrc.buffer = decodedBuf;
            const gain = audioCtx.createGain(); gain.gain.value = 0.94;
            const lim = audioCtx.createDynamicsCompressor();
            lim.threshold.value = -3; lim.knee.value = 6; lim.ratio.value = 6; lim.attack.value = 0.003; lim.release.value = 0.15;
            bufSrc.connect(gain); gain.connect(lim); lim.connect(mixDest); lim.connect(audioCtx.destination);

            const schools = fx.dualSchools ? ['hollywood', 'documentary'] : ['hollywood'];
            const sentences = finalScript.split(/(?<=[.،!؟\n])\s+/).filter(Boolean);
            const rigs = schools.map(sch => {
                const cv = document.createElement('canvas'); cv.width = vw; cv.height = vh;
                const ctx = cv.getContext('2d');
                const strm = new MediaStream([...cv.captureStream(30).getVideoTracks(), ...mixDest.stream.getAudioTracks()]);
                const chunks = [];
                const rec = new MediaRecorder(strm, { mimeType: mime, videoBitsPerSecond: 14000000, audioBitsPerSecond: 192000 });
                rec.ondataavailable = e => { if (e.data && e.data.size > 0) chunks.push(e.data); };
                return { sch, cv, ctx, rec, chunks };
            });

            let animId = null, running = true;
            const t0 = performance.now();
            const renderTick = () => {
                if (!running) return;
                const elapsed = (performance.now() - t0) / 1000;
                const prog = Math.min(1, elapsed / audioDur);
                stLbl.textContent = `🎬 ٢/٣ جاري رندرة الفيديوهين 4K بصوت Gemini 3.1 HD: ${Math.min(99, Math.round(prog * 100))}%`;
                const mappedT = mapProgToRawMs(prog);
                const targetVidSec = Math.min(rawDur, (mappedT / totalRecMs) * rawDur);
                if (isFinite(targetVidSec) && Math.abs((rawVid.currentTime || 0) - targetVidSec) > 0.45) {
                    try { rawVid.currentTime = targetVidSec; } catch (_) {}
                }
                let curEv = { rx: 0.5, ry: 0.5, box: null, clickT: -9999 };
                for (let i = 0; i < events.length; i++) {
                    if (events[i].t <= mappedT) curEv = events[i]; else break;
                }
                const clickAge = Math.max(0, mappedT - (curEv.clickT || -9999));
                const sIdx = sentences.length ? Math.min(sentences.length - 1, Math.floor(prog * sentences.length)) : 0;
                const curSub = sentences[sIdx] || finalScript;
                rigs.forEach(rg => {
                    rg.ctx.save();
                    rg.ctx.clearRect(0, 0, vw, vh);
                    if (rg.sch === 'hollywood' && fx.zoomPulse && clickAge < 1200) {
                        const z = 1 + 0.048 * Math.sin((1 - clickAge / 1200) * Math.PI * 0.5);
                        rg.ctx.translate(curEv.rx * vw, curEv.ry * vh);
                        rg.ctx.scale(z, z);
                        rg.ctx.translate(-curEv.rx * vw, -curEv.ry * vh);
                    }
                    rg.ctx.drawImage(rawVid, 0, 0, vw, vh);
                    rg.ctx.restore();
                    drawSchoolOverlay(rg.ctx, vw, vh, rg.sch, { rx: curEv.rx, ry: curEv.ry, box: curEv.box, clickAge }, fx, sc.titleLabel, curSub, prog);
                });
                animId = requestAnimationFrame(renderTick);
            };

            const outVideos = [];
            let lastSavedPath = audSave.savedPath || '';
            const donePromises = rigs.map(rg => new Promise(res => {
                rg.rec.onstop = async () => {
                    const b = new Blob(rg.chunks, { type: mime });
                    const isHol = rg.sch === 'hollywood';
                    const name = `${screenClean} - ${isHol ? 'مدرسة هوليوود 4K' : 'المدرسة الوثائقية 4K'}.${ext}`;
                    const sv = await saveOutputToAlsaytaraFolder(b, name);
                    if (sv.savedPath) lastSavedPath = 'سطح المكتب \\ السيطرة';
                    outVideos.push({ label: isHol ? '🎬 ١. مدرسة هوليوود السينمائية 4K' : '🏛️ ٢. المدرسة الوثائقية الأكاديمية 4K', color: isHol ? '#fbbf24' : '#38bdf8', url: sv.url, name });
                    res();
                };
            }));

            rigs.forEach(rg => rg.rec.start(250));
            renderTick();
            await rawVid.play().catch(() => {});
            await audioCtx.resume().catch(() => {});
            bufSrc.start(0);
            await new Promise(res => {
                bufSrc.onended = () => setTimeout(res, 550);
                setTimeout(res, (audioDur + 2.0) * 1000);
            });
            running = false;
            if (animId) cancelAnimationFrame(animId);
            rigs.forEach(rg => { if (rg.rec.state === 'recording') rg.rec.stop(); });
            await Promise.all(donePromises);
            renderOutputsGallery({ videos: outVideos, audio: { url: audSave.url, name: audName }, savedPath: lastSavedPath });
            try { rawVid.pause(); URL.revokeObjectURL(rawVid.src); audioCtx.close(); } catch (_) {}
        }

        modal.querySelector('#exp-instant-upgrade-btn').onclick = async function () {
            const raw = txtBox.value.trim();
            if (!raw) { stLbl.textContent = '⚠️ اكتب نقاط الشرح أو صوّر الفيديو أولاً ليقوم البروفيسور بصياغته وترقية الصوت!'; return; }
            this.disabled = true;
            stLbl.textContent = '🧠 ١/٢ جاري إعادة صياغة السيناريو احترافياً عبر Gemini 3.1...';
            const refined = await refineWithProfessorAI(raw, '', '');
            txtBox.value = refined;
            const curMap = loadMap();
            const prev = curMap[sc.sectionKey] || {};
            curMap[sc.sectionKey] = Object.assign({}, prev, {
                title: sc.titleLabel, text: refined,
                yt: modal.querySelector('#exp-url-yt').value.trim(),
                fb: modal.querySelector('#exp-url-fb').value.trim(),
                tt: modal.querySelector('#exp-url-tt').value.trim(),
                ig: modal.querySelector('#exp-url-ig').value.trim(),
                updatedAt: new Date().toISOString()
            });
            saveMap(curMap);
            stLbl.textContent = '🎙️ ٢/٢ جاري توليد صوت الاستوديو الرجالي الفخم (Gemini 3.1 HD - Orus)...';
            try {
                const ttsResp = await fetch('api/tts_male.php?dialect=warm_professor&text=' + encodeURIComponent(refined));
                const ttsBlob = await ttsResp.blob();
                const screenClean = String(sc.titleLabel || sc.pageTitle || 'شاشة منظومة السيطرة').replace(/[<>:"\/\\\\|?*\x00-\x1F]+/g, '-').replace(/\s+/g, ' ').trim();
                const audName = `${screenClean} - صوت الاستوديو HD.${ttsBlob.type.includes('wav') ? 'wav' : 'mp3'}`;
                const sv = await saveOutputToAlsaytaraFolder(ttsBlob, audName);
                if (sv.serverUrl) {
                    _lastSavedAudioServerUrl = sv.serverUrl;
                    curMap[sc.sectionKey].audioUrl = _lastSavedAudioServerUrl;
                    await saveMap(curMap);
                }
                renderOutputsGallery({ videos: [], audio: { url: sv.url, name: audName }, savedPath: sv.savedPath ? 'سطح المكتب \\ السيطرة' : '' });
                const a = galleryBox.querySelector('audio');
                if (a) a.play().catch(() => {});
                stLbl.textContent = '✅ تمت صياغة البروفيسور وتوليد صوت الاستوديو الفخم وحفظه فوراً!';
            } catch (_) {
                stLbl.textContent = '✅ تمت صياغة السيناريو الاحترافي وحفظه!';
            }
            this.disabled = false;
        };

        let voiceMicRec = null, voiceMicStream = null, voiceMicChunks = [], voiceMicTimer = null, voiceMicTranscript = '';
        modal.querySelector('#exp-voice-mic-btn').onclick = async function () {
            const btn = this;
            if (voiceMicRec && voiceMicRec.state === 'recording') { voiceMicRec.stop(); return; }
            try {
                voiceMicChunks = []; voiceMicTranscript = '';
                voiceMicStream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } });
                const mMime = (window.MediaRecorder && MediaRecorder.isTypeSupported('audio/webm;codecs=opus')) ? 'audio/webm;codecs=opus' : 'audio/webm';
                voiceMicRec = new MediaRecorder(voiceMicStream, { mimeType: mMime });
                voiceMicRec.ondataavailable = e => { if (e.data && e.data.size > 0) voiceMicChunks.push(e.data); };
                const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
                if (SR) {
                    stopDict(); dictRec = new SR(); dictRec.lang = 'ar-SA'; dictRec.continuous = true; dictRec.interimResults = true;
                    dictRec.onresult = ev => { let f = ''; for (let i = 0; i < ev.results.length; i++) f += ' ' + ev.results[i][0].transcript; voiceMicTranscript = f.trim(); txtBox.value = voiceMicTranscript; };
                    try { dictRec.start(); } catch (_) {}
                }
                let sec = 0;
                btn.textContent = '⏹️ إيقاف وصياغة البروفيسور (00:00)';
                btn.style.background = 'linear-gradient(135deg,#dc2626,#991b1b)';
                stLbl.textContent = '🔴 تحدث بعفويتك الآن... سيقوم الذكاء الاصطناعي بإزالة أي تردد وصياغته بأسلوب البروفيسور!';
                voiceMicTimer = setInterval(() => { sec++; btn.textContent = `⏹️ إيقاف وصياغة البروفيسور (${String(Math.floor(sec/60)).padStart(2,'0')}:${String(sec%60).padStart(2,'0')})`; }, 1000);
                voiceMicRec.onstop = async () => {
                    clearInterval(voiceMicTimer); stopDict();
                    if (voiceMicStream) voiceMicStream.getTracks().forEach(t => t.stop());
                    btn.textContent = '🎙️ تسجيل صوتي بالمايك + صياغة البروفيسور';
                    btn.style.background = 'linear-gradient(135deg,#059669,#064e3b)';
                    btn.disabled = true;
                    stLbl.textContent = '🧠 ١/٢ جاري تحليل صوتك وإزالة التردد وصياغته بأسلوب البروفيسور...';
                    const blob = new Blob(voiceMicChunks, { type: mMime });
                    const b64 = blob.size > 800 ? await blobToBase64(blob) : '';
                    const refined = await refineWithProfessorAI(voiceMicTranscript || txtBox.value.trim(), b64, mMime);
                    if (refined) txtBox.value = refined;
                    btn.disabled = false;
                    if (txtBox.value.trim()) modal.querySelector('#exp-instant-upgrade-btn').click();
                };
                voiceMicRec.start(250);
            } catch (_) { stLbl.textContent = '⚠️ تعذر الوصول للمايكروفون — تأكد من سماح المتصفح للمايك.'; }
        };

        modal.querySelector('#exp-ai-dub-vid-btn').onclick = async function () {
            if (mediaRec && mediaRec.state === 'recording') { mediaRec.stop(); return; }
            const fx = getFxOpts();
            const preWritten = txtBox.value.trim();
            let liveTranscript = '';
            if (!/^(localhost|127\.0\.0\.1)$/i.test(location.hostname || '') && window.showDirectoryPicker && !_desktopDirHandle) {
                try {
                    stLbl.textContent = '📂 خطوة لمرة واحدة: اختر (سطح المكتب Desktop) لينشئ النظام مجلد «السيطرة» ويحفظ الفيديوهين فيه تلقائياً...';
                    _desktopDirHandle = await window.showDirectoryPicker({ id: 'alsaytara_desktop_root', startIn: 'desktop', mode: 'readwrite' });
                    window.__mgAlsaytaraDesktopHandle = _desktopDirHandle;
                } catch (_) {}
            }
            try {
                stLbl.textContent = '📺 اختر هذا التبويب من نافذة المتصفح ثم اضغط مشاركة (Share) ليبدأ التصوير السينمائي 4K فوراً...';
                const disp = await navigator.mediaDevices.getDisplayMedia({
                    video: { width: { ideal: 3840 }, height: { ideal: 2160 }, frameRate: { ideal: 60 }, cursor: 'always' },
                    audio: false,
                    preferCurrentTab: true,
                    selfBrowserSurface: 'include'
                });
                let micStream = null, micRec = null, micChunks = [];
                if (!preWritten) {
                    try {
                        micStream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } });
                        const mMime = MediaRecorder.isTypeSupported('audio/webm;codecs=opus') ? 'audio/webm;codecs=opus' : 'audio/webm';
                        micRec = new MediaRecorder(micStream, { mimeType: mMime });
                        micRec.ondataavailable = e => { if (e.data && e.data.size > 0) micChunks.push(e.data); };
                        micRec.start(250);
                    } catch (_) {}
                }

                modal.style.display = 'none';
                await runCinemaCountdown();
                const unmountLiveFX = mountCinemaDirectorFX(sc.titleLabel, preWritten || '', Object.assign({}, fx, { lowerThird: true, hudFrame: true }));

                const events = [];
                const tStart = performance.now();
                let lastClickT = -9999;
                const captureEv = (e, isClick) => {
                    if (e.target && e.target.closest && e.target.closest('#mg-cin-rec-stop')) return;
                    const nowT = performance.now() - tStart;
                    if (isClick) lastClickT = nowT;
                    const el = document.elementFromPoint(e.clientX, e.clientY);
                    const ft = el && el.closest ? el.closest('button, a, input, select, textarea, .stat-card, .card, .btn-primary, .btn-nav, th, tr') : null;
                    let box = null;
                    if (ft) {
                        const r = ft.getBoundingClientRect();
                        if (r.width > 22 && r.height > 16 && r.width < window.innerWidth * 0.92 && r.height < window.innerHeight * 0.68) {
                            box = { x: r.left / window.innerWidth, y: r.top / window.innerHeight, w: r.width / window.innerWidth, h: r.height / window.innerHeight };
                        }
                    }
                    events.push({ t: nowT, rx: e.clientX / window.innerWidth, ry: e.clientY / window.innerHeight, box, clickT: lastClickT });
                };
                const onMv = e => captureEv(e, false), onDn = e => captureEv(e, true);
                window.addEventListener('pointermove', onMv, { passive: true });
                window.addEventListener('pointerdown', onDn, { passive: true });

                const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
                if (!preWritten && SR) {
                    stopDict();
                    dictRec = new SR(); dictRec.lang = 'ar-SA'; dictRec.continuous = true; dictRec.interimResults = true;
                    dictRec.onresult = (ev) => {
                        let fin = '';
                        for (let i = 0; i < ev.results.length; i++) fin += ' ' + ev.results[i][0].transcript;
                        liveTranscript = fin.trim();
                    };
                    try { dictRec.start(); } catch (_) {}
                }

                const mime = pickBestVideoMime();
                const ext = mime.includes('mp4') ? 'mp4' : 'webm';
                mediaChunks = [];
                mediaRec = new MediaRecorder(new MediaStream(disp.getVideoTracks()), { mimeType: mime, videoBitsPerSecond: 16000000 });
                mediaRec.ondataavailable = (e) => { if (e.data && e.data.size > 0) mediaChunks.push(e.data); };

                const recPill = document.createElement('button');
                recPill.id = 'mg-cin-rec-stop';
                recPill.type = 'button';
                recPill.textContent = '⏹️ اضغط هنا لإنهاء التصوير وصياغة السيناريو وإخراج الفيديوهين 4K بصوت الاستوديو';
                recPill.style.cssText = 'position:fixed;bottom:14px;left:14px;z-index:2147483647;padding:9px 16px;border-radius:999px;border:2px solid #fef08a;background:rgba(220,38,38,0.95);color:#fff;font-family:Cairo,sans-serif;font-weight:900;font-size:12.2px;cursor:pointer;box-shadow:0 8px 24px rgba(0,0,0,0.75);';
                recPill.onclick = () => { if (mediaRec && mediaRec.state === 'recording') mediaRec.stop(); };
                document.body.appendChild(recPill);

                mediaRec.onstop = async () => {
                    const rawRecMs = performance.now() - tStart;
                    recPill.remove(); unmountLiveFX(); stopDict();
                    window.removeEventListener('pointermove', onMv);
                    window.removeEventListener('pointerdown', onDn);
                    disp.getTracks().forEach(tr => tr.stop());
                    let micBlob = null;
                    if (micRec && micRec.state !== 'inactive') {
                        await new Promise(res => { micRec.onstop = res; try { micRec.stop(); } catch (_) { res(); } });
                        micBlob = new Blob(micChunks, { type: micRec.mimeType || 'audio/webm' });
                    }
                    if (micStream) micStream.getTracks().forEach(tr => tr.stop());
                    modal.style.display = 'flex';

                    const rawBlob = new Blob(mediaChunks, { type: mime });
                    let baseScript = (preWritten || liveTranscript || txtBox.value || '').trim();
                    if (fx.autoAi) {
                        stLbl.textContent = '🧠 ١/٣ جاري تحليل صوتك وصياغة سيناريو احترافي فخم عبر Gemini 3.1...';
                        const audioB64 = (!preWritten && micBlob && micBlob.size > 1000) ? await blobToBase64(micBlob) : '';
                        baseScript = await refineWithProfessorAI(baseScript, audioB64, micBlob ? micBlob.type : 'audio/webm');
                    }
                    if (!baseScript) baseScript = `نستعرض الآن ${sc.titleLabel} في منظومة السيطرة، حيث الدقة المتناهية والحوكمة الذكية المتكاملة.`;
                    txtBox.value = baseScript;
                    const curMap = loadMap();
                    const prev = curMap[sc.sectionKey] || {};
                    curMap[sc.sectionKey] = Object.assign({}, prev, {
                        title: sc.titleLabel, text: baseScript,
                        yt: modal.querySelector('#exp-url-yt').value.trim(),
                        fb: modal.querySelector('#exp-url-fb').value.trim(),
                        tt: modal.querySelector('#exp-url-tt').value.trim(),
                        ig: modal.querySelector('#exp-url-ig').value.trim(),
                        updatedAt: new Date().toISOString()
                    });
                    saveMap(curMap);

                    stLbl.textContent = '🎙️🎬 ٢/٣ جاري توليد صوت الاستوديو الرجالي الفخم (Gemini 3.1 HD) ورندرة الفيديوهين 4K...';
                    await renderDualSchoolsFromRaw(rawBlob, mime, ext, events, baseScript, fx, rawRecMs);
                    stLbl.textContent = `✅ ٣/٣ اكتمل الإخراج! تم حفظ الفيديوهين باسم (${sc.titleLabel}) داخل مجلد (سطح المكتب \\ السيطرة)!`;
                };

                mediaRec.start(250);
                disp.getVideoTracks()[0].onended = () => { if (mediaRec && mediaRec.state === 'recording') mediaRec.stop(); };
            } catch (_) { modal.style.display = 'flex'; stopDict(); stLbl.textContent = '⚠️ تم إلغاء مشاركة الشاشة — يمكنك أيضاً استخدام زر (🎙️ تسجيل صوتي بالمايك) أعلاه'; }
        };
        const delBtn = modal.querySelector('#exp-del-btn');
        if (delBtn) delBtn.onclick = async () => {
            const curMap = loadMap();
            delete curMap[sc.sectionKey];
            await saveMap(curMap, sc.sectionKey);
            modal.remove();
            notifyStudioBanner('🗑️ تم حذف الشرح', false);
        };

        modal.querySelector('#exp-save-btn').onclick = async function () {
            const curMap = loadMap();
            const txt = txtBox.value.trim();
            const yt = modal.querySelector('#exp-url-yt').value.trim();
            const fb = modal.querySelector('#exp-url-fb').value.trim();
            const tt = modal.querySelector('#exp-url-tt').value.trim();
            const ig = modal.querySelector('#exp-url-ig').value.trim();
            if (!txt && !yt && !fb && !tt && !ig) {
                stLbl.style.color = '#fbbf24';
                stLbl.textContent = '⚠️ سجّل صوتك بالمايك أو صوّر الفيديو أو اكتب نص الشرح/الروابط أولاً قبل الحفظ والاعتماد!';
                txtBox.focus();
                return;
            }
            this.disabled = true;
            this.textContent = '⏳ جاري الحفظ...';
            curMap[sc.sectionKey] = Object.assign({}, curMap[sc.sectionKey] || {}, {
                title: sc.titleLabel, text: txt, yt, fb, tt, ig, videoUrl: yt,
                audioUrl: _lastSavedAudioServerUrl || (curMap[sc.sectionKey] && curMap[sc.sectionKey].audioUrl) || '',
                updatedAt: new Date().toISOString()
            });
            await saveMap(curMap);
            if (txt) fetch('api/tts_male.php?dialect=warm_professor&text=' + encodeURIComponent(txt)).catch(() => {});
            modal.remove();
            notifyStudioBanner('✅ تم حفظ واعتماد شرح الخبير بنجاح!', false);
        };
    }

    // Silent 2.2-second hold + 1-click play + direct big social buttons
    window.bindStandaloneExpertButtons = function () {
        document.querySelectorAll('[data-expert-scope]').forEach(btn => {
            if (btn.dataset.expWired === '1') return;
            btn.dataset.expWired = '1';
            const sk = btn.getAttribute('data-expert-scope');
            const lb = btn.getAttribute('data-expert-label') || 'شرح إنشاء الحساب';
            let holdTmr = null;
            const cancel = () => { if (holdTmr) { clearTimeout(holdTmr); holdTmr = null; } };
            btn.addEventListener('pointerdown', (ev) => {
                if (ev.button !== 0) return;
                btn.dataset.longFired = '0'; cancel();
                holdTmr = setTimeout(() => { holdTmr = null; btn.dataset.longFired = '1'; window.promptOwnerPasswordForExpertStudio(sk, lb); }, 2200);
            });
            ['pointerup', 'pointerleave', 'pointercancel'].forEach(e => btn.addEventListener(e, cancel));
            btn.addEventListener('click', (ev) => {
                ev.preventDefault();
                if (btn.dataset.longFired === '1') { btn.dataset.longFired = '0'; return; }
                window.playExpertExplanationForUser(sk, lb);
            });
            btn.addEventListener('contextmenu', (ev) => { ev.preventDefault(); ev.stopPropagation(); cancel(); });
        });
        document.querySelectorAll('button[data-exp-soc-plat]').forEach(sb => {
            if (sb.dataset.expSocWired === '1') return;
            sb.dataset.expSocWired = '1';
            sb.onclick = (ev) => {
                ev.preventDefault(); ev.stopPropagation();
                const wrap = sb.closest('[data-exp-soc-wrap]');
                window.openExpertSocialLink(sb.getAttribute('data-exp-soc-plat'), wrap ? wrap.getAttribute('data-exp-soc-wrap') : 'register_account_guide', 'شرح إنشاء الحساب');
            };
        });
        refreshBoundSocialBadges();
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.bindStandaloneExpertButtons);
    else window.bindStandaloneExpertButtons();

    window.openExpertExplanationStudio = window.playExpertExplanationForUser;
})();