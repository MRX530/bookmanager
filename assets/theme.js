/* Aplicar antes del primer render y conservar la elección en el dispositivo. */
(function () {
    'use strict';
    const key = 'bookmanager.theme';
    let current = 'light';
    try {
        const saved = localStorage.getItem(key);
        if (saved === 'light' || saved === 'dark') current = saved;
        else if (window.matchMedia('(prefers-color-scheme: dark)').matches) current = 'dark';
    } catch (_) {}
    function apply(theme, persist) {
        current = theme;
        document.documentElement.setAttribute('data-bs-theme', theme);
        if (persist) { try { localStorage.setItem(key, theme); } catch (_) {} }
        document.querySelectorAll('[data-theme-choice]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.themeChoice === theme));
        });
    }
    apply(current, false);
    document.addEventListener('DOMContentLoaded', function () {
        apply(current, false);
        document.querySelectorAll('[data-theme-choice]').forEach(button => {
            button.addEventListener('click', () => apply(button.dataset.themeChoice, true));
        });
    });
})();
