(() => {
    'use strict';

    const storageKey = 'theme';
    const root = document.documentElement;
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    const supportedThemes = ['light', 'dark'];

    const storedTheme = () => {
        try {
            return localStorage.getItem(storageKey);
        } catch (error) {
            return null;
        }
    };

    const saveTheme = (theme) => {
        try {
            localStorage.setItem(storageKey, theme);
        } catch (error) {
            // localStorage bisa diblokir oleh mode privasi; tema tetap berlaku di sesi ini.
        }
    };

    const preferredTheme = () => (media.matches ? 'dark' : 'light');

    const currentTheme = () => {
        const stored = storedTheme();

        return supportedThemes.includes(stored) ? stored : preferredTheme();
    };

    const updateMetaColor = (theme) => {
        const meta = document.querySelector('meta[name="theme-color"]');

        if (meta) {
            meta.setAttribute('content', theme === 'dark' ? '#0B1220' : '#ffffff');
        }
    };

    const syncButtons = (theme) => {
        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            const nextLabel = theme === 'dark' ? 'terang' : 'gelap';
            const icon = button.querySelector('[data-theme-icon]');

            button.setAttribute('aria-label', `Ganti ke mode ${nextLabel}`);
            button.setAttribute('title', `Ganti ke mode ${nextLabel}`);
            button.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');

            if (icon) {
                icon.className = `ti ${theme === 'dark' ? 'ti-sun' : 'ti-moon-stars'} fs-5`;
            }
        });

        updateMetaColor(theme);
    };

    const applyTheme = (theme) => {
        const resolved = theme === 'dark' ? 'dark' : 'light';

        root.setAttribute('data-bs-theme', resolved);
        root.style.colorScheme = resolved;
        syncButtons(resolved);

        return resolved;
    };

    let activeTheme = applyTheme(currentTheme());

    // Hapus nilai lama "auto" agar hanya light/dark yang tersimpan.
    if (storedTheme() === 'auto') {
        saveTheme(activeTheme);
    }

    document.addEventListener('DOMContentLoaded', () => {
        syncButtons(activeTheme);

        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                activeTheme = applyTheme(activeTheme === 'dark' ? 'light' : 'dark');
                saveTheme(activeTheme);
            });
        });
    });

    const handleSystemThemeChange = (event) => {
        if (!supportedThemes.includes(storedTheme())) {
            activeTheme = applyTheme(event.matches ? 'dark' : 'light');
        }
    };

    if (typeof media.addEventListener === 'function') {
        media.addEventListener('change', handleSystemThemeChange);
    } else if (typeof media.addListener === 'function') {
        media.addListener(handleSystemThemeChange);
    }
})();
