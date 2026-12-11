document.addEventListener('DOMContentLoaded', () => {
    const captchaImg = document.getElementById('captchaImage');
    const refreshBtn = document.getElementById('refreshCaptchaBtn');
    const modeInput = document.getElementById('captchaModeInput');
    const tokenLabel = document.getElementById('challengeTokenLabel');
    const modeHint = document.getElementById('modeHintText');
    const inputLabel = document.getElementById('captchaInputLabel');
    const answerInput = document.getElementById('captcha_answer');
    const ttlTimer = document.getElementById('ttlTimer');
    const modeButtons = document.querySelectorAll('.mode-tab[data-mode]');

    let remainingSeconds = Number(ttlTimer?.getAttribute('data-ttl') || 300);

    const formatMMSS = (sec) => {
        const s = Math.max(0, sec);
        const mins = String(Math.floor(s / 60)).padStart(2, '0');
        const secs = String(s % 60).padStart(2, '0');
        return `${mins}:${secs}`;
    };

    if (ttlTimer) {
        setInterval(() => {
            if (remainingSeconds > 0) {
                remainingSeconds -= 1;
                ttlTimer.textContent = formatMMSS(remainingSeconds);
            } else {
                ttlTimer.textContent = 'Expiré';
            }
        }, 1000);
    }

    const updateModeUI = (mode) => {
        if (modeInput) modeInput.value = mode;

        modeButtons.forEach((btn) => {
            btn.classList.toggle('is-active', btn.getAttribute('data-mode') === mode);
        });

        if (modeHint) {
            modeHint.textContent = mode === 'math'
                ? 'Saisissez le résultat exact du calcul affiché.'
                : 'Recopiez le code exact (sensible à la casse Aa).';
        }

        if (inputLabel) {
            inputLabel.textContent = mode === 'math'
                ? 'Résultat exact *'
                : 'Code affiché (majuscules & minuscules) *';
        }

        if (answerInput) {
            answerInput.placeholder = mode === 'math' ? 'Ex: 42' : 'Ex: Ab7Kx2';
            answerInput.value = '';
        }
    };

    const escapeHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = String(str ?? '');
        return div.innerHTML;
    };

    const syncTelemetry = (payload) => {
        if (payload.stats) {
            const p = document.getElementById('statPassed');
            const b = document.getElementById('statBlocked');
            const r = document.getElementById('statRefreshed');
            if (p) p.textContent = payload.stats.passed;
            if (b) b.textContent = payload.stats.blocked;
            if (r) r.textContent = payload.stats.refreshed;
        }

        const auditList = document.getElementById('auditList');
        if (auditList && Array.isArray(payload.audit) && payload.audit.length > 0) {
            auditList.innerHTML = payload.audit.map((ev) => `
                <li class="audit-row status-${escapeHtml(ev.status)}">
                    <span class="mono" style="font-size:.73rem; color:var(--text-muted);">${escapeHtml(ev.time)}</span>
                    <div>
                        <strong>${escapeHtml(ev.label)}</strong>
                        <p>${escapeHtml(ev.detail)}</p>
                    </div>
                </li>
            `).join('');
        }
    };

    const refreshChallenge = async (mode) => {
        if (!captchaImg) return;

        try {
            const res = await fetch(`captcha.php?action=refresh&mode=${encodeURIComponent(mode)}`, {
                cache: 'no-store',
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) throw new Error('HTTP error');

            const data = await res.json();
            if (data.ok) {
                captchaImg.src = data.imageUrl;
                if (tokenLabel) tokenLabel.textContent = `#${data.token}`;
                remainingSeconds = Number(data.ttl || 300);
                if (ttlTimer) ttlTimer.textContent = formatMMSS(remainingSeconds);
                updateModeUI(data.mode);
                syncTelemetry(data);
            }
        } catch {
            window.location.href = `?refresh=1&mode=${encodeURIComponent(mode)}`;
        }
    };

    refreshBtn?.addEventListener('click', (event) => {
        event.preventDefault();
        refreshChallenge(modeInput?.value || 'alnum');
    });

    modeButtons.forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            refreshChallenge(btn.getAttribute('data-mode') || 'alnum');
        });
    });
});
