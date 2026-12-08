const STORAGE_KEY = 'nadi-bayang-theme';

function resolveTheme() {
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved === 'dark' || saved === 'light') {
            return saved;
        }
    } catch (_) {
        // Ignore storage restrictions
    }

    return document.documentElement.dataset.defaultTheme === 'light' ? 'light' : 'dark';
}

function applyTheme(theme) {
    const isDark = theme === 'dark';
    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.dataset.theme = theme;

    try {
        localStorage.setItem(STORAGE_KEY, theme);
    } catch (_) {
        // Ignore storage restrictions
    }

    window.dispatchEvent(new CustomEvent('nadi-theme-changed', { detail: { theme } }));
}

window.nadiTheme = {
    current: resolveTheme,
    set: applyTheme,
    toggle() {
        const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
        applyTheme(next);
        return next;
    },
};

document.addEventListener('livewire:navigated', () => {
    applyTheme(resolveTheme());
});
