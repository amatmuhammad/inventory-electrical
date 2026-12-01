import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

function formatCountdown(diffSeconds) {
    const overdue = diffSeconds < 0;
    const seconds = Math.abs(diffSeconds);
    const minutes = Math.floor(seconds / 60);
    const days = Math.floor(minutes / 1440);
    const hours = Math.floor((minutes % 1440) / 60);
    const restMinutes = minutes % 60;
    const parts = [];

    if (days > 0) parts.push(`${days} Hari`);
    if (hours > 0) parts.push(`${hours} Jam`);
    if (days === 0 && restMinutes > 0) parts.push(`${restMinutes} Menit`);
    if (parts.length === 0) parts.push('Kurang dari 1 Menit');

    return `${overdue ? 'Terlambat' : 'Sisa'} ${parts.join(' ')}`;
}

function toneForCountdown(diffSeconds) {
    if (diffSeconds < 0) return 'danger';
    if (diffSeconds <= 86400) return 'warning';
    return 'success';
}

function tickCountdowns() {
    document.querySelectorAll('[data-countdown]').forEach((element) => {
        const due = new Date(element.dataset.countdown);
        if (Number.isNaN(due.getTime())) return;

        const diff = Math.floor((due.getTime() - Date.now()) / 1000);
        element.textContent = formatCountdown(diff);
        element.dataset.tone = toneForCountdown(diff);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    tickCountdowns();
    setInterval(tickCountdowns, 1000);

    restoreScrollPosition();
    initRealtimeNotifications();
});

/* --------------------------------------------------------------------------
   Pertahankan posisi scroll saat halaman di-refresh atau pagination diklik.
   Hanya dipulihkan jika path halaman masih sama, sehingga pindah menu tetap
   mulai dari atas.
   -------------------------------------------------------------------------- */
const SCROLL_STORAGE_KEY = 'ei:scroll-position';

if ('scrollRestoration' in window.history) {
    window.history.scrollRestoration = 'manual';
}

function rememberScrollPosition() {
    try {
        window.sessionStorage.setItem(SCROLL_STORAGE_KEY, JSON.stringify({
            path: window.location.pathname,
            y: window.scrollY,
        }));
    } catch (error) {
        // sessionStorage bisa diblokir oleh mode privasi; abaikan.
    }
}

function restoreScrollPosition() {
    let saved = null;

    try {
        saved = JSON.parse(window.sessionStorage.getItem(SCROLL_STORAGE_KEY));
    } catch (error) {
        return;
    }

    if (!saved || saved.path !== window.location.pathname) {
        return;
    }

    requestAnimationFrame(() => {
        window.scrollTo(0, saved.y);

        try {
            window.sessionStorage.removeItem(SCROLL_STORAGE_KEY);
        } catch (error) {
            // abaikan
        }
    });
}

window.addEventListener('pagehide', rememberScrollPosition);
window.addEventListener('beforeunload', rememberScrollPosition);

/* --------------------------------------------------------------------------
   Notifikasi realtime melalui Laravel Reverb + Laravel Echo.
   Badge dan daftar notifikasi diperbarui tanpa reload halaman.
   -------------------------------------------------------------------------- */
const seenNotificationIds = new Set();
const notificationIcons = {
    danger: 'alert-triangle',
    warning: 'clock-exclamation',
    success: 'circle-check',
    info: 'bell',
};

function initRealtimeNotifications() {
    const userId = document.body.dataset.userId;

    if (!userId || !import.meta.env.VITE_REVERB_APP_KEY) {
        return;
    }

    const scheme = import.meta.env.VITE_REVERB_SCHEME ?? 'https';
    const port = import.meta.env.VITE_REVERB_PORT ?? (scheme === 'https' ? 443 : 80);

    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: port,
        wssPort: port,
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });

    window.Echo.private(`App.Models.User.${userId}`)
        .notification((notification) => handleRealtimeNotification(notification));
}

function handleRealtimeNotification(notification) {
    const id = notification?.id ? String(notification.id) : null;

    if (id) {
        if (seenNotificationIds.has(id)) {
            return;
        }

        seenNotificationIds.add(id);
    }

    incrementNotificationCount();
    prependRealtimeNotification(notification?.data ?? {});
}

function incrementNotificationCount() {
    const badge = document.getElementById('notificationBadge');
    const current = Number.parseInt(badge?.dataset.count ?? '0', 10) || 0;
    const next = current + 1;

    if (badge) {
        badge.dataset.count = String(next);
        badge.textContent = next > 9 ? '9+' : String(next);
        badge.classList.remove('d-none');
    }

    const label = document.getElementById('notificationUnreadCount');

    if (label) {
        label.textContent = String(next);
    }

    document.getElementById('notificationActions')?.classList.remove('d-none');
}

function prependRealtimeNotification(data) {
    const list = document.getElementById('notificationList');

    if (!list) {
        return;
    }

    list.querySelector('#notificationEmpty')?.remove();
    list.prepend(createNotificationItem(data));

    const items = list.querySelectorAll('[data-notification-item]');

    if (items.length > 8) {
        items[items.length - 1].remove();
    }
}

function createNotificationItem(data) {
    const level = ['danger', 'warning', 'success', 'info'].includes(data.level) ? data.level : 'info';
    const item = document.createElement('div');

    item.className = 'list-group-item p-4 border-bottom bg-primary-subtle bg-opacity-10';
    item.dataset.notificationItem = '';
    item.innerHTML = `
        <div class="d-flex gap-3">
            <span class="ei-stat-icon" style="width:36px;height:36px;font-size:1rem">
                <i class="ti ti-${notificationIcons[level]}"></i>
            </span>
            <div class="flex-grow-1">
                <div class="fw-semibold small" data-notification-title></div>
                <p class="mb-1 text-secondary small" data-notification-message></p>
                <small class="text-muted" data-notification-time>Baru saja</small>
            </div>
        </div>`;

    item.querySelector('.ei-stat-icon').dataset.tone = level === 'info' ? 'teal' : level;
    item.querySelector('[data-notification-title]').textContent = data.title ?? 'Notifikasi';
    item.querySelector('[data-notification-message]').textContent = data.message ?? '';

    return item;
}

