import { Passkeys } from '@laravel/passkeys';

window.Passkeys = Passkeys;

const setBusy = (button, busy) => {
    if (!button) {
        return;
    }

    if (busy) {
        button.dataset.originalHtml = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses…';
        return;
    }

    button.disabled = false;

    if (button.dataset.originalHtml) {
        button.innerHTML = button.dataset.originalHtml;
    }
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

const friendlyError = (error) => {
    if (!error) {
        return 'Passkey gagal diproses. Silakan coba lagi.';
    }

    const message = String(error.message ?? error);

    if (/not allowed|timed out|cancel/i.test(message)) {
        return 'Permintaan passkey dibatalkan atau terlalu lama. Coba lagi.';
    }

    if (/already|exists/i.test(message)) {
        return 'Passkey untuk perangkat ini sudah terdaftar.';
    }

    return message;
};

document.addEventListener('DOMContentLoaded', () => {
    if (!Passkeys.isSupported()) {
        document.querySelectorAll('[data-passkey-login], [data-passkey-register]').forEach((button) => {
            button.disabled = true;
            button.title = 'Perangkat atau browser ini tidak mendukung passkey.';
        });

        return;
    }

    const rememberValue = () => {
        const checkbox = document.querySelector('#remember');

        return checkbox ? checkbox.checked : false;
    };

    if (document.querySelector('[data-passkey-autofill]')) {
        Passkeys.autofill({ remember: rememberValue }).catch(() => {
            // Autofill bersifat opsional; tombol manual tetap tersedia.
        });
    }

    document.querySelectorAll('[data-passkey-login]').forEach((button) => {
        button.addEventListener('click', async () => {
            const target = button.dataset.errorTarget || '#passkey-error';
            clearMessage(target);
            setBusy(button, true);

            try {
                const response = await Passkeys.verify({ remember: rememberValue() });

                if (response?.redirect) {
                    window.location.href = response.redirect;

                    return;
                }

                window.location.reload();
            } catch (error) {
                showMessage(target, friendlyError(error));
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

                return;
            }

            clearMessage('#passkey-error');
            setBusy(button, true);

            try {
                await Passkeys.register({ name });
                window.location.reload();
            } catch (error) {
                showMessage('#passkey-error', friendlyError(error));
                setBusy(button, false);
            }
        });
    });

    document.querySelectorAll('[data-passkey-authenticate]').forEach((button) => {
        button.addEventListener('click', async () => {
            const target = button.dataset.errorTarget || '#passkey-error';
            clearMessage(target);
            setBusy(button, true);

            try {
                await Passkeys.verify({ remember: false });
                window.location.reload();
            } catch (error) {
                showMessage(target, friendlyError(error));
                setBusy(button, false);
            }
        });
    });
});
