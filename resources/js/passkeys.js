import {
    InvalidDomainError,
    NotSupportedError,
    PasskeyExistsError,
    Passkeys,
    ServerError,
    UnexpectedResponseError,
    UserCancelledError,
} from '@laravel/passkeys';

window.Passkeys = Passkeys;

const passkeyButtons = '[data-passkey-login], [data-passkey-register], [data-passkey-enroll], [data-passkey-authenticate]';

const setBusy = (button, busy, label = 'Memproses…') => {
    if (!button) {
        return;
    }

    if (busy) {
        if (!button.dataset.originalHtml) {
            button.dataset.originalHtml = button.innerHTML;
        }

        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>${label}`;

        return;
    }

    button.disabled = false;
    button.removeAttribute('aria-busy');

    if (button.dataset.originalHtml) {
        button.innerHTML = button.dataset.originalHtml;
    }
};

const setStatus = (message, tone = 'muted') => {
    const element = document.querySelector('[data-passkey-status]');

    if (!element) {
        return;
    }

    element.textContent = message;
    element.dataset.tone = tone;
};

const showMessage = (target, message, tone = 'danger') => {
    const element = typeof target === 'string' ? document.querySelector(target) : target;

    if (!element) {
        return;
    }

    element.className = `alert alert-${tone} border-0 mb-3`;
    element.textContent = message;
    element.classList.remove('d-none');
};

const clearMessage = (target) => {
    const element = typeof target === 'string' ? document.querySelector(target) : target;

    element?.classList.add('d-none');
};

const isLocalHost = () => ['localhost', '127.0.0.1', '[::1]'].includes(window.location.hostname);

const unsupportedMessage = () => {
    if (!window.isSecureContext && !isLocalHost()) {
        return `Passkey memerlukan koneksi aman. Buka aplikasi melalui https://${window.location.host}, atau gunakan http://localhost.`;
    }

    return 'Browser atau perangkat ini belum mendukung passkey. Gunakan Chrome, Edge, Safari, atau Firefox versi terbaru dengan Windows Hello, Touch ID, atau kunci keamanan.';
};

const isCancellation = (error) => error instanceof UserCancelledError
    || ['AbortError', 'NotAllowedError'].includes(error?.name);

const handleRedirectedResponse = (error) => {
    if (error instanceof UnexpectedResponseError && error.redirected) {
        window.location.assign(error.url);

        return true;
    }

    return false;
};

const completeLogin = (response) => {
    if (response?.redirect) {
        window.location.assign(response.redirect);

        return;
    }

    window.location.reload();
};

const friendlyError = (error) => {
    if (isCancellation(error)) {
        return 'Permintaan passkey dibatalkan atau terlalu lama. Anda tetap bisa masuk dengan password.';
    }

    if (error instanceof InvalidDomainError) {
        return `Passkey tidak cocok dengan alamat aplikasi (${window.location.hostname}). Pastikan domain HTTPS dan pengaturan passkey sudah sesuai.`;
    }

    if (error instanceof NotSupportedError) {
        return unsupportedMessage();
    }

    if (error instanceof PasskeyExistsError) {
        return 'Passkey untuk perangkat ini sudah terdaftar. Gunakan passkey lain atau masuk dengan password.';
    }

    if (error instanceof ServerError) {
        if (error.status === 419) {
            return 'Sesi keamanan sudah kedaluwarsa. Muat ulang halaman, lalu coba lagi.';
        }

        if (error.status === 429) {
            return 'Terlalu banyak percobaan passkey. Tunggu sebentar sebelum mencoba lagi.';
        }

        const message = String(error.message || '');

        if (/verification session expired|session expired/i.test(message)) {
            return 'Sesi verifikasi passkey sudah kedaluwarsa. Silakan coba lagi.';
        }

        if (/unable to sign in|not allowed to sign in/i.test(message)) {
            return 'Akun ini tidak dapat masuk menggunakan passkey. Hubungi administrator.';
        }

        if (error.status >= 500) {
            return 'Layanan passkey sedang tidak tersedia. Coba lagi beberapa saat lagi atau gunakan password.';
        }

        return 'Passkey tidak dapat diverifikasi. Coba lagi atau gunakan password.';
    }

    const message = String(error?.message ?? error);

    if (/not allowed|timed out|cancel/i.test(message)) {
        return 'Permintaan passkey dibatalkan atau terlalu lama. Anda tetap bisa masuk dengan password.';
    }

    if (/invalid domain|does not match the origin|relying party/i.test(message)) {
        return `Passkey tidak cocok dengan alamat aplikasi (${window.location.hostname}). Pastikan domain HTTPS dan pengaturan passkey sudah sesuai.`;
    }

    if (/already|exists/i.test(message)) {
        return 'Passkey untuk perangkat ini sudah terdaftar.';
    }

    return 'Passkey gagal diproses. Coba lagi atau gunakan password.';
};

const rememberValue = () => document.querySelector('#remember')?.checked ?? false;

const initAutofill = () => {
    const marker = document.querySelector('[data-passkey-autofill]');

    if (!marker) {
        return;
    }

    (async () => {
        let supported = false;

        try {
            supported = await Passkeys.isAutofillSupported();
        } catch {
            marker.dataset.state = 'unsupported';

            return;
        }

        marker.dataset.state = supported ? 'ready' : 'unsupported';

        if (!supported) {
            return;
        }

        try {
            const response = await Passkeys.autofill({ remember: rememberValue });

            if (response) {
                completeLogin(response);
            }
        } catch (error) {
            if (handleRedirectedResponse(error) || isCancellation(error)) {
                return;
            }

            showMessage('#passkey-error', friendlyError(error));
            setStatus('Autofill passkey tidak tersedia. Gunakan tombol passkey atau password.', 'warning');
        }
    })();
};

document.addEventListener('DOMContentLoaded', () => {
    if (!Passkeys.isSupported()) {
        const message = unsupportedMessage();

        document.querySelectorAll(passkeyButtons).forEach((button) => {
            button.disabled = true;
            button.setAttribute('aria-disabled', 'true');
            button.title = message;
        });

        setStatus(message, 'warning');
        showMessage('#passkey-error', message, 'warning');

        return;
    }

    setStatus('Passkey siap digunakan di perangkat ini.', 'ready');
    initAutofill();

    document.querySelectorAll('[data-passkey-login]').forEach((button) => {
        button.addEventListener('click', async () => {
            const target = button.dataset.errorTarget || '#passkey-error';

            clearMessage(target);
            setStatus('Menunggu verifikasi passkey…', 'busy');
            setBusy(button, true, 'Memverifikasi…');

            try {
                const response = await Passkeys.verify({ remember: rememberValue() });

                setStatus('Passkey terverifikasi. Mengalihkan ke dashboard…', 'ready');
                completeLogin(response);
            } catch (error) {
                if (handleRedirectedResponse(error)) {
                    return;
                }

                showMessage(target, friendlyError(error));
                setStatus('Passkey belum berhasil. Coba lagi atau gunakan password.', 'warning');
                setBusy(button, false);
            }
        });
    });

    document.querySelectorAll('[data-passkey-enroll]').forEach((button) => {
        button.addEventListener('click', async () => {
            const input = document.querySelector(button.dataset.nameInput || '#passkey-name');
            const name = input?.value?.trim();

            if (!name) {
                input?.focus();
                showMessage('#passkey-error', 'Beri nama perangkat terlebih dahulu, misalnya “Laptop Kantor”.');
                setStatus('Nama perangkat wajib diisi sebelum mendaftarkan passkey.', 'warning');

                return;
            }

            clearMessage('#passkey-error');
            setStatus('Membuka dialog pendaftaran passkey…', 'busy');
            setBusy(button, true, 'Mendaftarkan…');

            try {
                const response = await Passkeys.register({
                    name,
                    routes: {
                        options: button.dataset.optionsUrl,
                        submit: button.dataset.submitUrl,
                    },
                });

                if (response?.redirect) {
                    window.location.assign(response.redirect);

                    return;
                }

                window.location.reload();
            } catch (error) {
                if (handleRedirectedResponse(error)) {
                    return;
                }

                showMessage('#passkey-error', friendlyError(error));
                setStatus('Pendaftaran passkey belum berhasil. Silakan coba lagi.', 'warning');
                setBusy(button, false);
            }
        });
    });

    document.querySelectorAll('[data-passkey-register]').forEach((button) => {
        button.addEventListener('click', async () => {
            const input = document.querySelector(button.dataset.nameInput || '#passkey-name');
            const name = input?.value?.trim();

            if (!name) {
                input?.focus();
                showMessage('#passkey-error', 'Beri nama perangkat terlebih dahulu, misalnya “Laptop Kantor”.');
                setStatus('Nama perangkat wajib diisi sebelum mendaftarkan passkey.', 'warning');

                return;
            }

            clearMessage('#passkey-error');
            setStatus('Membuka dialog pendaftaran passkey…', 'busy');
            setBusy(button, true, 'Mendaftarkan…');

            try {
                await Passkeys.register({ name });
                window.location.reload();
            } catch (error) {
                if (handleRedirectedResponse(error)) {
                    return;
                }

                showMessage('#passkey-error', friendlyError(error));
                setStatus('Pendaftaran passkey belum berhasil. Silakan coba lagi.', 'warning');
                setBusy(button, false);
            }
        });
    });

    document.querySelectorAll('[data-passkey-authenticate]').forEach((button) => {
        button.addEventListener('click', async () => {
            const target = button.dataset.errorTarget || '#passkey-error';

            clearMessage(target);
            setStatus('Menunggu verifikasi passkey…', 'busy');
            setBusy(button, true, 'Memverifikasi…');

            try {
                await Passkeys.verify({ remember: false });
                window.location.reload();
            } catch (error) {
                if (handleRedirectedResponse(error)) {
                    return;
                }

                showMessage(target, friendlyError(error));
                setStatus('Verifikasi passkey belum berhasil. Silakan coba lagi.', 'warning');
                setBusy(button, false);
            }
        });
    });
});
