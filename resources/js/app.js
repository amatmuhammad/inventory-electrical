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

