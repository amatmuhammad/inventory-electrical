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
});
