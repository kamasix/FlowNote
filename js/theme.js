const ThemeManager = (() => {
    const STORAGE_KEY = 'tn-theme';
    const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
    let listenerAttached = false;
    function detectSystem() {
        return mediaQuery.matches ? 'dark' : 'light';
    }
    function apply(theme) {
        const target = theme === 'light' || theme === 'dark' ? theme : detectSystem();
        document.documentElement.setAttribute('data-theme', target);
    }
    function stored() {
        return localStorage.getItem(STORAGE_KEY);
    }
    function persist(theme) {
        localStorage.setItem(STORAGE_KEY, theme);
    }
    function init(preferred = 'system') {
        const existing = stored();
        if (preferred === 'system') {
            if (!existing) {
                persist('system');
            }
        } else if (preferred === 'light' || preferred === 'dark') {
            persist(preferred);
        }
        const saved = stored();
        const source = (preferred && preferred !== 'system') ? preferred : (saved !== 'system' ? saved : null);
        const theme = source === 'light' || source === 'dark' ? source : detectSystem();
        apply(theme);
        if (!listenerAttached) {
            mediaQuery.addEventListener('change', () => {
                const latestSaved = stored();
                if (!latestSaved || latestSaved === 'system') {
                    apply(detectSystem());
                }
            });
            listenerAttached = true;
        }
    }
    function toggle() {
        const current = getCurrentTheme();
        const next = current === 'dark' ? 'light' : 'dark';
        persist(next);
        apply(next);
        return next;
    }
    function getCurrentTheme() {
        return document.documentElement.getAttribute('data-theme') || detectSystem();
    }
    return { init, toggle, getCurrentTheme };
})();
