const STORAGE_KEY = 'medifin_theme';

/**
 * Determine active theme ('light' or 'dark').
 *
 * @returns {'light' | 'dark'}
 */
export function getActiveTheme() {
    const saved = window.localStorage.getItem(STORAGE_KEY);
    if (saved === 'light' || saved === 'dark') {
        return saved;
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

/**
 * Apply theme attribute to documentElement and persist choice.
 *
 * @param {'light' | 'dark'} theme
 */
export function applyTheme(theme) {
    document.documentElement.dataset.theme = theme;
    window.localStorage.setItem(STORAGE_KEY, theme);
}

/**
 * Toggle between light and dark theme.
 *
 * @returns {'light' | 'dark'}
 */
export function toggleTheme() {
    const next = getActiveTheme() === 'dark' ? 'light' : 'dark';
    applyTheme(next);
    return next;
}
