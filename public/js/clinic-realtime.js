(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const bellBadge = document.getElementById('notif-unread-count');
    const wsPill = document.getElementById('ws-status-pill');
    const wsText = document.getElementById('ws-status-text');
    const muteBtn = document.getElementById('btn-mute-toggle');
    const toastContainer = document.getElementById('toast-container');

    let isMuted = false;
    let ws = null;
    let reconnectDelay = 1500;
    let audioCtx = null;
    let seenIds = new Set();

    function ensureAudioContext() {
        if (!audioCtx) {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (Ctx) audioCtx = new Ctx();
        }
        if (audioCtx && audioCtx.state === 'suspended') {
            audioCtx.resume().catch(() => {});
        }
    }

    document.addEventListener('click', ensureAudioContext, { once: true });

    // Distinct Web Audio tones for each clinic notification type (no external MP3 dependencies).
    function playNotificationSound(soundType) {
        if (isMuted) return;
        try {
            ensureAudioContext();
            if (!audioCtx) return;

            const patterns = {
                new_booking: [[587, 0.12], [880, 0.16]],
                patient_arrived: [[523, 0.1], [659, 0.12]],
                vitals_ready: [[659, 0.1], [784, 0.1], [988, 0.16]],
                rescheduled: [[523, 0.12], [587, 0.14]],
                urgent_cancel: [[440, 0.15], [349, 0.2]],
                call_next: [[784, 0.14], [988, 0.14], [1174, 0.22]],
                escalation_urgent: [[880, 0.14], [698, 0.14], [880, 0.14], [1046, 0.25]],
                patient_entered: [[659, 0.12], [988, 0.16]],
                queue_empty: [[493, 0.12], [440, 0.16]],
                default: [[660, 0.15]],
            };

            const notes = patterns[soundType] || patterns.default;
            let offset = audioCtx.currentTime;

            notes.forEach(([freq, dur]) => {
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, offset);
                gain.gain.setValueAtTime(0.001, offset);
                gain.gain.exponentialRampToValueAtTime(0.16, offset + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.001, offset + dur);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start(offset);
                osc.stop(offset + dur + 0.02);
                offset += dur + 0.04;
            });
        } catch (e) {
            // Audio autoplay may be blocked until first interaction.
        }
    }

    function updateUnreadBadge(count) {
        if (!bellBadge) return;
        if (typeof count === 'number' && count > 0) {
            bellBadge.textContent = count > 99 ? '99+' : String(count);
            bellBadge.style.display = 'inline-flex';
        } else {
            bellBadge.style.display = 'none';
        }
    }

    function setWsStatus(connected) {
        if (!wsPill) return;
        wsPill.classList.toggle('connected', connected);
        wsPill.classList.toggle('disconnected', !connected);
        if (wsText) {
            wsText.textContent = connected ? 'متصل لحظياً' : 'مزامنة تلقائية';
        }
    }

    function showToast(payload) {
        if (!toastContainer || !payload) return;
        if (payload.notification_id && seenIds.has(payload.notification_id)) return;
        if (payload.notification_id) seenIds.add(payload.notification_id);

        const div = document.createElement('div');
        div.className = `toast-item priority-${payload.priority || 'normal'}`;
        div.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:start; gap:8px;">
                <strong style="font-size:0.95rem;">${escapeHtml(payload.title || 'إشعار جديد')}</strong>
                <button type="button" style="background:transparent; border:none; color:#94a3b8; cursor:pointer; font-size:1rem;">&times;</button>
            </div>
            <div style="font-size:0.86rem; color:#e2e8f0; margin-top:4px;">${escapeHtml(payload.body || '')}</div>
            ${payload.action_url ? `<div style="margin-top:8px;"><a href="${payload.action_url}" class="btn btn-primary btn-sm" data-open-notif="${payload.notification_id || ''}">فتح</a></div>` : ''}
        `;

        div.querySelector('button').addEventListener('click', () => div.remove());
        const link = div.querySelector('a[data-open-notif]');
        if (link) {
            link.addEventListener('click', () => {
                if (payload.notification_id) {
                    fetch(`/api/v1/notifications/${payload.notification_id}/read`, {
                        method: 'PATCH',
                        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                    }).catch(() => {});
                }
            });
        }

        toastContainer.prepend(div);
        setTimeout(() => { if (div.parentNode) div.remove(); }, 10000);
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, s => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[s]));
    }

    async function syncUnreadNotifications(showToastForNewest = false) {
        try {
            const res = await fetch('/api/v1/notifications', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const json = await res.json();
            isMuted = !!json.muted;
            if (muteBtn) muteBtn.textContent = isMuted ? 'الصوت مكتوم' : 'الصوت مفعل';
            updateUnreadBadge(json.unread_count);

            if (showToastForNewest && Array.isArray(json.notifications)) {
                json.notifications
                    .filter(n => !n.read_at && !seenIds.has(n.id))
                    .slice(0, 2)
                    .forEach(n => {
                        showToast({
                            notification_id: n.id,
                            title: n.title,
                            body: n.body,
                            priority: n.priority,
                            action_url: n.action_url,
                        });
                    });
            } else if (Array.isArray(json.notifications)) {
                json.notifications.forEach(n => seenIds.add(n.id));
            }
        } catch (e) {}
    }

    async function connectWebSocket() {
        try {
            const res = await fetch('/api/v1/ws-token', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const cfg = await res.json();
            isMuted = !!cfg.muted;
            if (muteBtn) muteBtn.textContent = isMuted ? 'الصوت مكتوم' : 'الصوت مفعل';

            ws = new WebSocket(`${cfg.ws_url}?token=${encodeURIComponent(cfg.token)}`);
            ws.onopen = () => {
                setWsStatus(true);
                reconnectDelay = 1500;
            };
            ws.onmessage = (evt) => {
                let msg;
                try { msg = JSON.parse(evt.data); } catch (e) { return; }
                const event = msg.event;
                const payload = msg.payload || {};

                if (event === 'connected' || event === 'pong') return;

                if (event !== 'queue.updated') {
                    playNotificationSound(payload.sound || 'default');
                    showToast(payload);
                    if (typeof payload.unread_count === 'number') {
                        updateUnreadBadge(payload.unread_count);
                    } else {
                        syncUnreadNotifications(false);
                    }
                }

                window.dispatchEvent(new CustomEvent('clinic:realtime', {
                    detail: { event, payload }
                }));
            };
            ws.onclose = () => {
                setWsStatus(false);
                setTimeout(connectWebSocket, reconnectDelay);
                reconnectDelay = Math.min(reconnectDelay * 1.5, 15000);
            };
            ws.onerror = () => setWsStatus(false);
        } catch (e) {
            setWsStatus(false);
        }
    }

    if (muteBtn) {
        muteBtn.addEventListener('click', async () => {
            const res = await fetch('/api/v1/notifications/mute', {
                method: 'PATCH',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            if (res.ok) {
                const json = await res.json();
                isMuted = !!json.muted;
                muteBtn.textContent = isMuted ? 'الصوت مكتوم' : 'الصوت مفعل';
            }
        });
    }

    syncUnreadNotifications(false);
    connectWebSocket();

    // Fallback polling when WebSocket server is not running.
    setInterval(() => {
        if (!ws || ws.readyState !== WebSocket.OPEN) {
            syncUnreadNotifications(true);
            window.dispatchEvent(new CustomEvent('clinic:realtime', {
                detail: { event: 'queue.poll', payload: {} }
            }));
        }
    }, 10000);
})();
