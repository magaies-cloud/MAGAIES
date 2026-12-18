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

    function saveMap(map) {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(map));
        refreshBoundSocialBadges();
        if (lastVerifiedHash) {
            fetch('api/expert_public_store.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ auth_hash: lastVerifiedHash, config: map })
            }).catch(() => {});
        }
        fetch('api/save_grid_config.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ grid_id: 'expert_explanations_v1', config: map })
        }).catch(() => {});
    }

    fetch('api/expert_public_store.php').then(r => r.ok ? r.json() : null).then(j => {
        if (j && j.config && typeof j.config === 'object') {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(Object.assign({}, loadMap(), j.config)));
            refreshBoundSocialBadges();
        }
    }).catch(() => {});

    function speakStudioText(text, onDone) {
        if (typeof window.speakMdExplanationPanelText === 'function') {
            window.speakMdExplanationPanelText(text, onDone);
            return;
        }
        stopStudioAudio();
        fallbackAudio = new Audio('api/tts_male.php?rate=8&text=' + encodeURIComponent(text));
        fallbackAudio.onended = () => { fallbackAudio = null; if (onDone) onDone(); };
        fallbackAudio.onerror = () => { fallbackAudio = null; if (onDone) onDone(); };
        fallbackAudio.play().catch(() => { if (onDone) onDone(); });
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
        const cfg = Object.assign({ spotlight: true, laser: true, focusBox: true, lowerThird: true, zoomPulse: true }, opts || {});
        const root = document.createElement('div');
        root.id = 'mg-cinema-director-fx';
        root.style.cssText = 'position:fixed;inset:0;z-index:2147483640;pointer-events:none;overflow:hidden;font-family:Cairo,Tajawal,sans-serif;direction:rtl;';
        root.innerHTML = `
            <style>
                @keyframes mgCinRipple { 0% { transform:translate(-50%,-50%) scale(0.35); opacity:1; border-width:4px; } 100% { transform:translate(-50%,-50%) scale(2.8); opacity:0; border-width:1px; } }
                @keyframes mgCinLowerIn { 0% { transform:translateY(28px); opacity:0; } 100% { transform:translateY(0); opacity:1; } }
                @keyframes mgCinGlowPulse { 0%,100% { box-shadow:0 0 0 2px rgba(251,191,36,0.95), 0 0 28px rgba(56,189,248,0.65); } 50% { box-shadow:0 0 0 3.5px #38bdf8, 0 0 42px rgba(251,191,36,0.85); } }
                body.mg-cinema-cam-zoom { transition: transform 0.55s cubic-bezier(0.22,1,0.36,1) !important; }
            </style>
            <div id="mg-cin-vignette" style="position:fixed;inset:0;transition:background 0.08s linear;background:radial-gradient(circle 250px at 50% 50%, rgba(255,255,255,0.03) 0%, rgba(2,6,23,0.12) 48%, rgba(2,6,23,0.46) 100%);display:${cfg.spotlight ? 'block' : 'none'};"></div>
            <div id="mg-cin-focus-frame" style="position:fixed;top:-200px;left:-200px;width:0;height:0;border-radius:12px;transition:all 0.24s cubic-bezier(0.22,1,0.36,1);animation:mgCinGlowPulse 1.8s infinite;opacity:0;display:${cfg.focusBox ? 'block' : 'none'};"></div>
            <div id="mg-cin-cursor" style="position:fixed;top:-100px;left:-100px;width:36px;height:36px;border-radius:50%;border:2.5px solid #fbbf24;background:radial-gradient(circle,rgba(251,191,36,0.28) 0%,rgba(56,189,248,0.08) 70%,transparent 100%);box-shadow:0 0 18px rgba(251,191,36,0.85);transform:translate(-50%,-50%);transition:width 0.14s,height 0.14s;display:${cfg.laser ? 'block' : 'none'};"></div>
            ${cfg.lowerThird ? `<div id="mg-cin-lower3" style="position:fixed;top:16px;right:18px;display:inline-flex;align-items:center;gap:10px;padding:8px 16px;border-radius:14px;background:linear-gradient(135deg,rgba(15,23,42,0.92),rgba(2,6,23,0.88));border:1.8px solid rgba(251,191,36,0.8);box-shadow:0 14px 34px rgba(0,0,0,0.6);backdrop-filter:blur(10px);animation:mgCinLowerIn 0.55s ease forwards;">
                <span style="width:10px;height:10px;border-radius:50%;background:#10b981;box-shadow:0 0 12px #10b981;"></span>
                <div>
                    <div style="font-size:10.5px;font-weight:800;color:#38bdf8;letter-spacing:0.3px;">منظومة السيطرة السحابية • الإخراج الذكي 4K</div>
                    <div style="font-size:13.5px;font-weight:900;color:#fef08a;">${titleLabel}</div>
                </div>
            </div>` : ''}
            ${captionText ? `<div id="mg-cin-subtitles" style="position:fixed;bottom:22px;left:50%;transform:translateX(-50%);max-width:min(780px,86vw);padding:9px 18px;border-radius:14px;background:rgba(2,6,23,0.86);border:1.5px solid rgba(56,189,248,0.65);box-shadow:0 12px 32px rgba(0,0,0,0.75);backdrop-filter:blur(8px);color:#ffffff;font-size:14.5px;font-weight:900;text-align:center;line-height:1.65;">${captionText}</div>` : ''}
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
        const cands = ['video/mp4;codecs=avc1', 'video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm'];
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
        if (!saved || !saved.text) {
            showPoliteNoExplanationNotice(sc.titleLabel);
            return;
        }
        showCornerPlayingPill(sc.titleLabel, overrideScope, overrideLabel);
        speakStudioText(saved.text, () => hideCornerPlayingPill());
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
                        <div style="font-size:11.2px;font-weight:700;color:#cbd5e1;">إضاءة بؤرية ذكية • هالة تركيز حول الخانات • إيماءات ضوئية وحركية وزوم تلقائي 60fps كالكاميرات الاحترافية!</div>
                    </div>
                    <button type="button" id="exp-close-btn" style="width:30px;height:30px;border-radius:8px;border:1.5px solid #ef4444;background:rgba(239,68,68,0.2);color:#fca5a5;font-weight:900;font-size:14px;cursor:pointer;">✕</button>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:10px;padding:7px 10px;margin-bottom:9px;border-radius:10px;background:rgba(30,41,59,0.75);border:1px solid rgba(56,189,248,0.35);font-size:11.4px;font-weight:800;color:#e0f2fe;">
                    <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;"><input type="checkbox" id="cin-opt-spot" checked> 🔦 إضاءة بؤرية</label>
                    <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;"><input type="checkbox" id="cin-opt-focus" checked> 🎯 هالة تركيز تلقائية</label>
                    <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;"><input type="checkbox" id="cin-opt-laser" checked> ✨ مؤشر وموجات ضوئية</label>
                    <label style="display:inline-flex;align-items:center;gap:4px;cursor:pointer;"><input type="checkbox" id="cin-opt-zoom" checked> 🔍 زوم كاميرا ناعم</label>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px;margin-bottom:9px;">
                    <button type="button" id="exp-unified-vid-btn" style="padding:9px 10px;border-radius:10px;border:2px solid #f43f5e;background:linear-gradient(135deg,#e11d48,#9f1239);color:#fff;font-family:inherit;font-weight:900;font-size:12px;cursor:pointer;">🎬 تصوير سينمائي 4K بصوتك + استخلاص النص</button>
                    <button type="button" id="exp-ai-dub-vid-btn" style="padding:9px 10px;border-radius:10px;border:2px solid #fbbf24;background:linear-gradient(135deg,#d97706,#78350f);color:#fef08a;font-family:inherit;font-weight:900;font-size:12px;cursor:pointer;">🎥 إخراج سينمائي 4K بصوت الاستوديو + ترجمة حية</button>
                </div>
                <textarea id="exp-text-box" rows="4" placeholder="نص الشرح الصوتي (أملِ بصوتك ثم اضغط صياغة بالذكاء، ويمكنك إخراج فيديو كامل بصوت الاستوديو مع ترجمة سينمائية أسفل الشاشة!)..." style="width:100%;box-sizing:border-box;border-radius:10px;border:2px solid #38bdf8;background:#0b1120;color:#ffffff;padding:9px 11px;font-family:inherit;font-size:13.5px;font-weight:800;line-height:1.7;resize:vertical;">${saved ? (saved.text || '') : ''}</textarea>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:7px;margin-top:7px;">
                    <button type="button" id="exp-mic-btn" style="padding:8px 5px;border-radius:9px;border:1.6px solid #38bdf8;background:linear-gradient(135deg,#0284c7,#0369a1);color:#fff;font-family:inherit;font-weight:900;font-size:11.8px;cursor:pointer;">🎤 ١. إملاء صوتي</button>
                    <button type="button" id="exp-ai-refine-btn" style="padding:8px 5px;border-radius:9px;border:1.6px solid #c084fc;background:linear-gradient(135deg,#7c3aed,#5b21b6);color:#fff;font-family:inherit;font-weight:900;font-size:11.8px;cursor:pointer;">✨ ٢. صياغة البروفيسور</button>
                    <button type="button" id="exp-play-ai-btn" style="padding:8px 5px;border-radius:9px;border:1.6px solid #fbbf24;background:linear-gradient(135deg,#d97706,#92400e);color:#fff;font-family:inherit;font-weight:900;font-size:11.8px;cursor:pointer;">🔊 ٣. سماع بصوت الاستوديو</button>
                </div>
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
            lowerThird: true
        });
        const stopDict = () => { if (dictRec) { try { dictRec.stop(); } catch (_) {} dictRec = null; } };
        const startDict = (onEndMsg) => {
            const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SR) return false;
            stopDict();
            dictRec = new SR(); dictRec.lang = 'ar-SA'; dictRec.continuous = true; dictRec.interimResults = false;
            dictRec.onresult = (ev) => { for (let i = ev.resultIndex; i < ev.results.length; i++) if (ev.results[i].isFinal) txtBox.value = (txtBox.value + ' ' + ev.results[i][0].transcript).trim(); };
            dictRec.onend = () => { dictRec = null; if (onEndMsg) stLbl.textContent = onEndMsg; };
            try { dictRec.start(); return true; } catch (_) { dictRec = null; return false; }
        };

        modal.querySelector('#exp-close-btn').onclick = () => { stopDict(); stopStudioAudio(); modal.remove(); };
        modal.querySelector('#exp-mic-btn').onclick = function () {
            if (dictRec) { stopDict(); this.textContent = '🎤 ١. إملاء صوتي'; return; }
            if (startDict('✅ اكتمل الإملاء — اضغط صياغة البروفيسور')) {
                this.textContent = '⏹️ إيقاف الإملاء'; stLbl.textContent = '🎙️ تحدث الآن...';
            } else stLbl.textContent = '⚠️ اكتب النص أعلاه مباشرة';
        };

        async function launch4KCinemaRecording(useAiStudioVoice) {
            if (mediaRec && mediaRec.state === 'recording') { mediaRec.stop(); return; }
            const scriptTxt = txtBox.value.trim();
            if (useAiStudioVoice && !scriptTxt) {
                stLbl.textContent = '⚠️ أملِ أو اكتب النص وصِغه أولاً ليُخرجه الفيديو بصوت الاستوديو!';
                return;
            }
            try {
                const disp = await navigator.mediaDevices.getDisplayMedia({
                    video: { width: { ideal: 3840 }, height: { ideal: 2160 }, frameRate: { ideal: 60 }, cursor: 'always' },
                    audio: true
                });
                const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const mixDest = audioCtx.createMediaStreamDestination();
                if (disp.getAudioTracks().length) audioCtx.createMediaStreamSource(new MediaStream(disp.getAudioTracks())).connect(mixDest);

                let micStream = null, aiAudioEl = null;
                if (!useAiStudioVoice) {
                    try {
                        micStream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } });
                        audioCtx.createMediaStreamSource(micStream).connect(mixDest);
                    } catch (_) {}
                } else {
                    aiAudioEl = new Audio('api/tts_male.php?rate=8&text=' + encodeURIComponent(scriptTxt));
                    aiAudioEl.crossOrigin = 'anonymous';
                    const src = audioCtx.createMediaElementSource(aiAudioEl);
                    const gain = audioCtx.createGain(); gain.gain.value = 1.65;
                    src.connect(gain); gain.connect(mixDest); gain.connect(audioCtx.destination);
                }

                modal.style.display = 'none';
                await runCinemaCountdown();
                const unmountFX = mountCinemaDirectorFX(sc.titleLabel, useAiStudioVoice ? scriptTxt : '', getFxOpts());

                const finalTracks = [...disp.getVideoTracks(), ...mixDest.stream.getAudioTracks()];
                const mime = pickBestVideoMime();
                const ext = mime.includes('mp4') ? 'mp4' : 'webm';
                mediaChunks = [];
                mediaRec = new MediaRecorder(new MediaStream(finalTracks), { mimeType: mime, videoBitsPerSecond: 16000000 });
                mediaRec.ondataavailable = (e) => { if (e.data && e.data.size > 0) mediaChunks.push(e.data); };
                if (!useAiStudioVoice) startDict('');

                const recPill = document.createElement('button');
                recPill.id = 'mg-cin-rec-stop';
                recPill.type = 'button';
                recPill.textContent = '⏹️ إنهاء الإخراج السينمائي 4K';
                recPill.style.cssText = 'position:fixed;bottom:14px;left:14px;z-index:2147483647;padding:7px 13px;border-radius:999px;border:1.8px solid #fef08a;background:rgba(220,38,38,0.92);color:#fff;font-family:Cairo,sans-serif;font-weight:900;font-size:11.8px;cursor:pointer;box-shadow:0 8px 22px rgba(0,0,0,0.65);';
                recPill.onclick = () => { if (mediaRec && mediaRec.state === 'recording') mediaRec.stop(); };
                document.body.appendChild(recPill);

                mediaRec.onstop = () => {
                    recPill.remove(); unmountFX(); stopDict();
                    if (aiAudioEl) { try { aiAudioEl.pause(); } catch (_) {} }
                    disp.getTracks().forEach(tr => tr.stop());
                    if (micStream) micStream.getTracks().forEach(tr => tr.stop());
                    try { audioCtx.close(); } catch (_) {}
                    modal.style.display = 'flex';
                    const blob = new Blob(mediaChunks, { type: mime });
                    const dlUrl = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = dlUrl;
                    a.download = `Cinema4K_${sc.sectionKey.replace(/[^a-zA-Z0-9_-]/g, '_')}_${Date.now()}.${ext}`;
                    document.body.appendChild(a); a.click(); a.remove();
                    setTimeout(() => URL.revokeObjectURL(dlUrl), 20000);
                    stLbl.textContent = `🎥 تم إخراج وتنزيل فيديو 4K السينمائي (.${ext}) في جهازك بنجاح!`;
                };

                mediaRec.start();
                if (aiAudioEl) {
                    aiAudioEl.onended = () => { setTimeout(() => { if (mediaRec && mediaRec.state === 'recording') mediaRec.stop(); }, 900); };
                    aiAudioEl.play().catch(() => {});
                }
                disp.getVideoTracks()[0].onended = () => { if (mediaRec && mediaRec.state === 'recording') mediaRec.stop(); };
            } catch (_) { modal.style.display = 'flex'; stopDict(); stLbl.textContent = '⚠️ تم إلغاء التصوير السينمائي'; }
        }

        modal.querySelector('#exp-unified-vid-btn').onclick = () => launch4KCinemaRecording(false);
        modal.querySelector('#exp-ai-dub-vid-btn').onclick = () => launch4KCinemaRecording(true);

        modal.querySelector('#exp-ai-refine-btn').onclick = async function () {
            const raw = txtBox.value.trim();
            if (!raw) { stLbl.textContent = '⚠️ سجّل أو اكتب نقاط الشرح أولاً'; return; }
            stLbl.textContent = '⏳ جاري صياغة البروفيسور المبسطة والمركزة...';
            try {
                const r = await fetch('api/ai-assistant.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ prompt: `بصفتك بروفيسوراً خبيراً في تبسيط الشروحات والإخراج التعليمي، أعد صياغة الشرح التالي لـ (${sc.titleLabel}) بلغة عربية سلسة جداً، فخمة، مختصرة، ومركّزة توجه عين المستمع خطوة بخطوة بدون أي رموز ماركداون:\n${raw}` })
                });
                const j = await r.json();
                const out = (j && (j.reply || j.answer || j.text || (j.data && j.data.reply))) ? String(j.reply || j.answer || j.text || j.data.reply).replace(/[*#_`~]/g, '').trim() : '';
                if (out) { txtBox.value = out; stLbl.textContent = '✨ تمت صياغة البروفيسور — يمكنك الآن إخراج فيديو 4K بصوت الاستوديو!'; }
                else stLbl.textContent = '✅ النص جاهز للحفظ';
            } catch (_) { stLbl.textContent = '✅ النص جاهز للحفظ'; }
        };

        modal.querySelector('#exp-play-ai-btn').onclick = () => {
            const t = txtBox.value.trim();
            if (!t) { stLbl.textContent = '⚠️ لا يوجد نص لسماعه'; return; }
            stLbl.textContent = '🔊 جاري القراءة بصوت الاستوديو...';
            speakStudioText(t, () => { stLbl.textContent = '✅ اكتمل السماع'; });
        };

        const delBtn = modal.querySelector('#exp-del-btn');
        if (delBtn) delBtn.onclick = () => {
            const curMap = loadMap();
            delete curMap[sc.sectionKey];
            saveMap(curMap);
            modal.remove();
            if (typeof window.showToast === 'function') window.showToast('🗑️ تم حذف الشرح', 'info', 2200);
        };

        modal.querySelector('#exp-save-btn').onclick = () => {
            const curMap = loadMap();
            const txt = txtBox.value.trim();
            const yt = modal.querySelector('#exp-url-yt').value.trim();
            const fb = modal.querySelector('#exp-url-fb').value.trim();
            const tt = modal.querySelector('#exp-url-tt').value.trim();
            const ig = modal.querySelector('#exp-url-ig').value.trim();
            if (!txt && !yt && !fb && !tt && !ig) { delete curMap[sc.sectionKey]; }
            else { curMap[sc.sectionKey] = { title: sc.titleLabel, text: txt, yt, fb, tt, ig, videoUrl: yt, updatedAt: new Date().toISOString() }; }
            saveMap(curMap);
            modal.remove();
            if (typeof window.showToast === 'function') window.showToast('✅ تم حفظ الشرح والروابط بنجاح', 'success', 2400);
        };
    }

    // Silent 5-second hold (no visible countdown bar!) + 1-click play + direct big social buttons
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
                holdTmr = setTimeout(() => { holdTmr = null; btn.dataset.longFired = '1'; window.promptOwnerPasswordForExpertStudio(sk, lb); }, 5000);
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
