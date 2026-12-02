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

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const target = document.querySelector(button.dataset.target || '');

        if (!target || target.type !== 'password') {
            return;
        }

        button.addEventListener('click', () => {
            const reveal = target.type === 'password';

            target.type = reveal ? 'text' : 'password';
            button.setAttribute('aria-label', reveal ? 'Sembunyikan password' : 'Tampilkan password');
            button.setAttribute('aria-pressed', reveal ? 'true' : 'false');

            const icon = button.querySelector('i');

            if (icon) {
                icon.className = `ti ${reveal ? 'ti-eye-off' : 'ti-eye'}`;
            }

            target.focus({ preventScroll: true });
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    tickCountdowns();
    setInterval(tickCountdowns, 1000);

    initPasswordToggles();
    restoreScrollPosition();
    initNotificationPolling();
    initPushNotifications();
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
   Notifikasi in-app melalui polling ringan.
   - 10 detik saat tab terlihat, 60 detik saat tab disembunyikan.
   - Cek langsung ketika tab kembali fokus/terlihat.
   - Backoff eksponensial jika permintaan gagal.
   -------------------------------------------------------------------------- */
const NOTIFICATION_ICONS = {
    danger: 'alert-triangle',
    warning: 'clock-exclamation',
    success: 'circle-check',
    info: 'bell',
};
const NOTIFICATION_LEVELS = ['danger', 'warning', 'success', 'info'];
const NOTIFICATION_POLL_VISIBLE_MS = 10000;
const NOTIFICATION_POLL_HIDDEN_MS = 60000;

let notificationPollTimer = null;
let notificationPollInFlight = false;
let notificationPollBackoff = 0;
let notificationPollSignature = null;

function notificationConfig() {
    const data = document.body.dataset;

    return {
        pollUrl: data.notificationsPollUrl || '',
        pushSubscribeUrl: data.pushSubscribeUrl || '',
        pushUnsubscribeUrl: data.pushUnsubscribeUrl || '',
        serviceWorkerUrl: data.serviceWorkerUrl || '',
        vapidPublicKey: data.vapidPublicKey || '',
    };
}

function initNotificationPolling() {
    if (!notificationConfig().pollUrl) {
        return;
    }

    scheduleNotificationPoll(NOTIFICATION_POLL_VISIBLE_MS);

    document.addEventListener('visibilitychange', () => {
        scheduleNotificationPoll(document.hidden ? NOTIFICATION_POLL_HIDDEN_MS : 0);
    });

    window.addEventListener('focus', () => {
        if (!document.hidden) {
            scheduleNotificationPoll(0);
        }
    });

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', (event) => {
            if (event.data?.type === 'e-inventory:notification') {
                scheduleNotificationPoll(0);
            }
        });
    }
}

function currentNotificationPollDelay() {
    const base = document.hidden ? NOTIFICATION_POLL_HIDDEN_MS : NOTIFICATION_POLL_VISIBLE_MS;

    if (notificationPollBackoff === 0) {
        return base;
    }

    return Math.min(base * (2 ** notificationPollBackoff), NOTIFICATION_POLL_HIDDEN_MS * 4);
}

function scheduleNotificationPoll(delay = currentNotificationPollDelay()) {
    window.clearTimeout(notificationPollTimer);

    notificationPollTimer = window.setTimeout(async () => {
        await pollNotifications();
        scheduleNotificationPoll();
    }, Math.max(0, delay));
}

async function pollNotifications() {
    if (document.hidden || notificationPollInFlight) {
        return;
    }

    const { pollUrl } = notificationConfig();

    if (!pollUrl) {
        return;
    }

    notificationPollInFlight = true;

    try {
        const response = await fetch(pollUrl, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (response.status === 401) {
            notificationPollBackoff = 4;
            return;
        }

        if (!response.ok) {
            throw new Error(`Polling notifikasi gagal (${response.status}).`);
        }

        if (!(response.headers.get('content-type') || '').includes('application/json')) {
            return;
        }

        applyNotificationState(await response.json());
        notificationPollBackoff = 0;
    } catch (error) {
        notificationPollBackoff = Math.min(notificationPollBackoff + 1, 4);
    } finally {
        notificationPollInFlight = false;
    }
}

function applyNotificationState(data) {
    const unreadCount = Number.parseInt(data?.unread_count ?? 0, 10) || 0;
    const notifications = Array.isArray(data?.notifications) ? data.notifications : [];

    updateNotificationBadge(unreadCount);

    const signature = JSON.stringify([
        unreadCount,
        notifications.map((notification) => [
            notification.id,
            notification.read,
            notification.title,
            notification.message,
            notification.created_at,
        ]),
    ]);

    if (signature === notificationPollSignature) {
        return;
    }

    notificationPollSignature = signature;
    renderNotificationList(notifications);
}

function updateNotificationBadge(count) {
    const badge = document.getElementById('notificationBadge');

    if (badge) {
        badge.dataset.count = String(count);
        badge.textContent = count > 0 ? (count > 9 ? '9+' : String(count)) : '';
        badge.classList.toggle('d-none', count === 0);
    }

    const label = document.getElementById('notificationUnreadCount');

    if (label) {
        label.textContent = String(count);
    }

    document.getElementById('notificationActions')?.classList.toggle('d-none', count === 0);

    if ('setAppBadge' in navigator) {
        if (count > 0) {
            navigator.setAppBadge(count).catch(() => {});
        } else if ('clearAppBadge' in navigator) {
            navigator.clearAppBadge().catch(() => {});
        }
    }
}

function renderNotificationList(notifications) {
    const list = document.getElementById('notificationList');

    if (!list) {
        return;
    }

    list.replaceChildren();

    if (notifications.length === 0) {
        const empty = document.createElement('div');
        empty.id = 'notificationEmpty';
        empty.className = 'p-5 text-center text-secondary';
        empty.innerHTML = '<i class="ti ti-bell-off fs-1 d-block mb-2"></i><p class="mb-0 small">Belum ada notifikasi.</p>';
        list.append(empty);

        return;
    }

    notifications.forEach((notification) => {
        list.append(createNotificationItem(notification));
    });
}

function createNotificationItem(notification) {
    const level = NOTIFICATION_LEVELS.includes(notification?.level) ? notification.level : 'info';
    const url = typeof notification?.url === 'string' ? notification.url : '';
    const item = document.createElement(url ? 'a' : 'div');

    item.className = [
        'list-group-item',
        'list-group-item-action',
        'p-4',
        'border-bottom',
        'text-reset',
        'text-decoration-none',
        notification?.read ? '' : 'bg-primary-subtle bg-opacity-10',
    ].filter(Boolean).join(' ');
    item.dataset.notificationItem = '';

    if (url) {
        item.href = url;
    }

    const wrapper = document.createElement('div');
    wrapper.className = 'd-flex gap-3';

    const icon = document.createElement('span');
    icon.className = 'ei-stat-icon';
    icon.dataset.tone = level === 'info' ? 'teal' : level;
    icon.style.cssText = 'width:36px;height:36px;font-size:1rem';
    icon.innerHTML = `<i class="ti ti-${NOTIFICATION_ICONS[level]}"></i>`;

    const content = document.createElement('div');
    content.className = 'flex-grow-1';

    const title = document.createElement('div');
    title.className = 'fw-semibold small';
    title.textContent = notification?.title || 'Notifikasi';

    const message = document.createElement('p');
    message.className = 'mb-1 text-secondary small';
    message.textContent = notification?.message || '';

    const time = document.createElement('small');
    time.className = 'text-muted';
    time.textContent = notification?.created_at || 'Baru saja';

    content.append(title, message, time);
    wrapper.append(icon, content);
    item.append(wrapper);

    return item;
}

/* --------------------------------------------------------------------------
   Web Push: notifikasi browser tetap tampil saat aplikasi ditutup.
   Polling di atas tetap dipakai untuk memperbarui badge dan daftar in-app.
   -------------------------------------------------------------------------- */
function initPushNotifications() {
    const button = document.getElementById('enablePushButton');
    const status = document.getElementById('pushNotificationStatus');
    const config = notificationConfig();

    if (!button || !status || !config.pushSubscribeUrl) {
        return;
    }

    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        button.classList.add('d-none');
        status.textContent = 'Browser ini belum mendukung notifikasi push.';
        return;
    }

    let registration = null;
    let subscription = null;
    let lastError = '';

    button.disabled = true;
    status.textContent = 'Memeriksa dukungan notifikasi browser...';

    const updateUi = () => {
        if (Notification.permission === 'denied') {
            button.disabled = true;
            button.className = 'btn btn-white border btn-sm w-100';
            button.innerHTML = '<i class="ti ti-bell-off me-1"></i> Notifikasi Diblokir';
            status.textContent = 'Izin notifikasi diblokir. Aktifkan kembali dari pengaturan situs di browser.';
            return;
        }

        const active = Notification.permission === 'granted' && Boolean(subscription);

        button.disabled = false;
        button.className = active
            ? 'btn btn-white border btn-sm w-100'
            : 'btn btn-primary btn-sm w-100';
        button.innerHTML = active
            ? '<i class="ti ti-bell-off me-1"></i> Matikan Notifikasi Browser'
            : '<i class="ti ti-bell-plus me-1"></i> Aktifkan Notifikasi Browser';
        status.textContent = lastError || (active
            ? 'Aktif di perangkat ini. Notifikasi tetap muncul saat aplikasi ditutup.'
            : 'Aktifkan agar notifikasi tetap muncul saat aplikasi ditutup.');
        lastError = '';
    };

    const saveSubscription = async (target) => {
        const json = target.toJSON ? target.toJSON() : {};
        const response = await fetch(config.pushSubscribeUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                endpoint: target.endpoint,
                keys: {
                    p256dh: json.keys?.p256dh || '',
                    auth: json.keys?.auth || '',
                },
                content_encoding: json.contentEncoding || 'aes128gcm',
            }),
        });

        if (!response.ok) {
            throw new Error(`Gagal menyimpan langganan push (${response.status}).`);
        }
    };

    const removeSubscription = async (endpoint) => {
        const response = await fetch(config.pushUnsubscribeUrl, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ endpoint }),
        });

        if (!response.ok) {
            throw new Error(`Gagal menghapus langganan push (${response.status}).`);
        }
    };

    const load = async () => {
        try {
            registration = await navigator.serviceWorker.register(config.serviceWorkerUrl);
            subscription = await registration.pushManager.getSubscription();

            if (subscription && Notification.permission === 'granted') {
                await saveSubscription(subscription).catch(() => {});
            }

            updateUi();
        } catch (error) {
            button.disabled = true;
            button.className = 'btn btn-white border btn-sm w-100';
            button.innerHTML = '<i class="ti ti-alert-triangle me-1"></i> Notifikasi Tidak Tersedia';
            status.textContent = 'Notifikasi browser tidak dapat disiapkan. Pastikan situs diakses melalui HTTPS.';
        }
    };

    button.addEventListener('click', async () => {
        button.disabled = true;

        try {
            if (subscription) {
                const endpoint = subscription.endpoint;
                await subscription.unsubscribe();
                subscription = null;
                await removeSubscription(endpoint);
            } else {
                if (!config.vapidPublicKey) {
                    throw new Error('VAPID public key belum dikonfigurasi.');
                }

                const permission = await Notification.requestPermission();

                if (permission !== 'granted') {
                    updateUi();
                    return;
                }

                registration = registration || await navigator.serviceWorker.register(config.serviceWorkerUrl);
                await navigator.serviceWorker.ready;

                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(config.vapidPublicKey),
                });

                await saveSubscription(subscription);
            }
        } catch (error) {
            console.error(error);
            lastError = 'Gagal mengubah notifikasi browser. Silakan coba lagi.';
        } finally {
            updateUi();
        }
    });

    load();
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding)
        .replace(/-/g, '+')
        .replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);

    for (let index = 0; index < rawData.length; index += 1) {
        outputArray[index] = rawData.charCodeAt(index);
    }

    return outputArray;
}
